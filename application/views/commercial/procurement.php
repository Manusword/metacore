<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.mc-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🛒 Purchase Indent, RFQ Rate Comparison & Supplier Scorecard</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Raise Requisitions → Compare Multi-Supplier Landed Rates (Auto L1) → Live QC-Based Supplier Rating</div>
        </div>
        <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Po/add')">+ Create Direct PO</button>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="prTab('indent', this)">📋 Purchase Indents (<?php echo count($indents); ?>)</button>
        <button type="button" class="mc-tab" onclick="prTab('rfq', this)">⚖️ Multi-Supplier RFQ Comparison (<?php echo count($rfqs); ?>)</button>
        <button type="button" class="mc-tab" onclick="prTab('score', this)">⭐ Live Supplier Scorecard (<?php echo count($scorecard); ?>)</button>
    </div>

    <?php if (!empty($low_stock)): ?>
    <div class="mc-card" style="border-left:4px solid #ef4444; background:rgba(239,68,68,0.06);">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:8px;">
            <strong style="color:var(--erp-red); font-size:13.5px;">&#128680; Low-Stock RM Wire Reorder Alerts (<?php echo count($low_stock); ?> item<?php echo count($low_stock) > 1 ? 's' : ''; ?> at or below Reorder Level)</strong>
            <small style="color:var(--erp-text-muted);">Click <b>+ Quick Indent</b> to raise a Purchase Indent immediately</small>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <?php foreach ($low_stock as $ls):
                $cur_q = floatval($ls['current_qty']);
                $reo_q = floatval($ls['reorder']);
                $sug_q = max(100, round(max(floatval($ls['max_level']), $reo_q * 2) - $cur_q, 0));
            ?>
                <div style="background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:8px; padding:7px 10px; display:flex; align-items:center; gap:10px; font-size:12px;">
                    <div>
                        <b><?php echo htmlspecialchars($ls['name']); ?></b>
                        <div style="font-size:11px; color:var(--erp-text-muted);">
                            Stock: <b style="color:var(--erp-red);"><?php echo number_format($cur_q, 1); ?></b> / Reorder: <?php echo number_format($reo_q, 0); ?> <?php echo htmlspecialchars($ls['unit_name']); ?>
                        </div>
                    </div>
                    <button type="button" class="btn btn-xs btn-primary" onclick="quickLowStockIndent(<?php echo intval($ls['product_id']); ?>, <?php echo $cur_q; ?>, <?php echo $sug_q; ?>, '<?php echo htmlspecialchars(addslashes($ls['name'])); ?>')">+ Quick Indent</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- TAB 1: PURCHASE INDENTS -->
    <div id="pr_tab_indent">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Raise Purchase Indent (Material Requisition)</h5>
            <form id="ind_form" onsubmit="return saveIndent(event)">
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Department</label>
                        <select name="department" class="mc-inp"><option>Store</option><option>Production</option><option>Maintenance</option><option>QC Lab</option><option>Packing</option></select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="mc-lbl">Material / RM Wire / Spare *</label>
                        <select name="product_id" class="mc-inp" onchange="$(this).next().val($(this).find('option:selected').data('name')||'')" required>
                            <option value="0">-- Select Product --</option>
                            <?php foreach ($products as $p): ?><option value="<?php echo $p['product_id']; ?>" data-name="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars('[' . $p['product_type'] . '] ' . $p['name']); ?></option><?php endforeach; ?>
                        </select>
                        <input type="hidden" name="product_name" value="">
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Grade</label>
                        <select name="grade_name" class="mc-inp"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select>
                    </div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Qty Required *</label><input type="number" step="0.01" name="req_qty" class="mc-inp" value="1000" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Needed By</label><input type="date" name="needed_by" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>"></div>
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Priority</label>
                        <select name="priority" class="mc-inp"><option>Normal</option><option>High</option><option>Urgent</option></select>
                    </div>
                    <div class="col-md-8 mb-2"><label class="mc-lbl">Remarks / Justification</label><input type="text" name="remarks" class="mc-inp" placeholder="e.g. Required for urgent 7x7 GI 62A rope plan"></div>
                    <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">+ Raise Indent</button></div>
                </div>
            </form>
        </div>

        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Indent No</th><th>Date / Dept</th><th>Material & Grade</th><th>Qty</th><th>Needed By</th><th>Priority</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($indents)): ?>
                            <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No purchase indents yet.</td></tr>
                        <?php else: foreach ($indents as $in):
                            $cls = ($in['status'] === 'Approved' || $in['status'] === 'PO Created') ? 'green' : (($in['status'] === 'Rejected') ? 'red' : 'amber');
                        ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($in['indent_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($in['indent_date']); ?><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($in['department'] . ' • ' . $in['requested_by']); ?></small></td>
                                <td><b><?php echo htmlspecialchars($in['product_name']); ?></b> <?php echo htmlspecialchars($in['grade_name']); ?><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($in['remarks']); ?></small></td>
                                <td><b><?php echo number_format($in['req_qty'], 2); ?> <?php echo htmlspecialchars($in['unit_name']); ?></b></td>
                                <td><?php echo htmlspecialchars($in['needed_by']); ?></td>
                                <td><span class="mc-badge <?php echo $in['priority'] === 'Urgent' ? 'red' : ($in['priority'] === 'High' ? 'amber' : 'cyan'); ?>"><?php echo htmlspecialchars($in['priority']); ?></span></td>
                                <td>
                                    <span class="mc-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($in['status']); ?></span>
                                    <?php if (!empty($in['linked_po_no'])): ?>
                                        <br><small style="color:var(--erp-green); font-weight:700;">PO #<?php echo htmlspecialchars($in['linked_po_no']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td style="white-space:nowrap;">
                                    <?php if (!empty($in['linked_po_no'])): ?>
                                        <?php if (!empty($in['linked_po_id'])): ?>
                                            <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Welcome/print_po/' . intval($in['linked_po_id'])); ?>">🖨 PO #<?php echo htmlspecialchars($in['linked_po_no']); ?></a>
                                        <?php endif; ?>
                                        <button type="button" class="btn btn-xs btn-outline-success" onclick="showPage('Po/new_po_list')">📋 PO List</button>
                                    <?php elseif ($in['status'] === 'Pending'): ?>
                                        <button type="button" class="btn btn-xs btn-success" onclick="setIndStatus(<?php echo $in['id']; ?>, 'Approved')">Approve</button>
                                        <button type="button" class="btn btn-xs btn-outline-info" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_preview/indent/' . intval($in['id'])); ?>', sendUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_send'); ?>', onSuccess: function(){ showPage('Commercial/procurement'); } })">✉ Mail RFQ</button>
                                        <button type="button" class="btn btn-xs btn-outline-danger" onclick="setIndStatus(<?php echo $in['id']; ?>, 'Rejected')">Reject</button>
                                    <?php elseif ($in['status'] === 'Approved' || $in['status'] === 'RFQ Sent'): ?>
                                        <button type="button" class="btn btn-xs btn-outline-info" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_preview/indent/' . intval($in['id'])); ?>', sendUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_send'); ?>' })">✉ Mail</button>
                                        <button type="button" class="btn btn-xs btn-primary" onclick="showPage('Po/add/indent/<?php echo intval($in['id']); ?>')">📝 Create PO (Pre-Filled)</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: RFQ COMPARISON -->
    <div id="pr_tab_rfq" style="display:none;">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">⚖️ New Multi-Supplier RFQ Comparison (Auto-Selects Lowest Landed L1)</h5>
            <form id="rfq_form" onsubmit="return saveRfq(event)">
                <div class="row mb-2">
                    <div class="col-md-5 mb-2">
                        <label class="mc-lbl">Product / RM Wire *</label>
                        <select name="product_id" class="mc-inp" onchange="$(this).next().val($(this).find('option:selected').data('name')||'')" required>
                            <option value="0">-- Select Product --</option>
                            <?php foreach ($products as $p): ?><option value="<?php echo $p['product_id']; ?>" data-name="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars($p['name']); ?></option><?php endforeach; ?>
                        </select>
                        <input type="hidden" name="product_name" value="">
                    </div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Grade</label><select name="grade_name" class="mc-inp"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Qty (Kg) *</label><input type="number" step="0.01" name="qty_kg" class="mc-inp" value="2000" required></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Remarks</label><input type="text" name="remarks" class="mc-inp" placeholder="TC required / immediate"></div>
                </div>
                <div style="overflow-x:auto;">
                    <table class="mc-tbl">
                        <thead><tr><th>Quote #</th><th>Supplier</th><th>Basic Rate (₹/Kg)</th><th>Freight (₹/Kg)</th><th>Delivery Days</th><th>Credit Days</th></tr></thead>
                        <tbody>
                            <?php for ($k = 1; $k <= 3; $k++): ?>
                                <tr>
                                    <td><b>Supplier <?php echo $k; ?></b></td>
                                    <td>
                                        <select name="q_supplier_id[]" class="mc-inp" onchange="$(this).next().val($(this).find('option:selected').text())">
                                            <option value="0">-- Select Supplier --</option>
                                            <?php foreach ($suppliers as $s): ?><option value="<?php echo $s['id']; ?>"><?php echo htmlspecialchars($s['name']); ?></option><?php endforeach; ?>
                                        </select>
                                        <input type="hidden" name="q_supplier_name[]" value="">
                                    </td>
                                    <td><input type="number" step="0.01" name="q_rate[]" class="mc-inp" placeholder="0.00"></td>
                                    <td><input type="number" step="0.01" name="q_freight[]" class="mc-inp" value="0.00"></td>
                                    <td><input type="number" name="q_delivery_days[]" class="mc-inp" value="5"></td>
                                    <td><input type="number" name="q_credit_days[]" class="mc-inp" value="30"></td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
                <button type="submit" class="btn btn-primary mt-2">⚖️ Compare & Lock L1 Supplier</button>
            </form>
        </div>

        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>RFQ No</th><th>Date</th><th>Product & Qty</th><th>Quotes Received</th><th>L1 Winner</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($rfqs)): ?>
                            <tr><td colspan="6" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No RFQ comparisons saved yet.</td></tr>
                        <?php else: foreach ($rfqs as $r): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($r['rfq_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($r['rfq_date']); ?></td>
                                <td><b><?php echo htmlspecialchars($r['product_name']); ?></b> <?php echo htmlspecialchars($r['grade_name']); ?><br><small><?php echo number_format($r['qty_kg'], 1); ?> Kg</small></td>
                                <td>
                                    <?php foreach ($r['quotes'] as $qt): ?>
                                        <div style="font-size:12px;"><?php echo htmlspecialchars($qt['supplier_name']); ?>: <b>₹<?php echo number_format($qt['landed_rate'], 2); ?></b> <small>(<?php echo $qt['delivery_days']; ?>d / <?php echo $qt['credit_days']; ?>d cr)</small></div>
                                    <?php endforeach; ?>
                                </td>
                                <td><span class="mc-badge green">🏆 <?php echo htmlspecialchars($r['selected_supplier_name']); ?> @ ₹<?php echo number_format($r['selected_rate'], 2); ?></span></td>
                                <td style="white-space:nowrap;">
                                    <?php if (!empty($r['linked_po_no'])): ?>
                                        <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Welcome/print_po/' . intval($r['linked_po_id'])); ?>">🖨 PO #<?php echo htmlspecialchars($r['linked_po_no']); ?></a>
                                        <button type="button" class="btn btn-xs btn-outline-success" onclick="showPage('Po/new_po_list')">📋 PO List</button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-xs btn-outline-info" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_preview/rfq/' . intval($r['id'])); ?>', sendUrl: '<?php echo base_url('index.php/Commercial/procurement_mail_send'); ?>' })">✉ Mail</button>
                                        <button type="button" class="btn btn-xs btn-primary" onclick="showPage('Po/add/rfq/<?php echo intval($r['id']); ?>')">📝 Create PO (Pre-Filled)</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: SUPPLIER SCORECARD -->
    <div id="pr_tab_score" style="display:none;">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">⭐ Live Supplier Quality & Volume Scorecard (Auto-Calculated from Incoming RM QC)</h5>
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Supplier</th><th>Invoices</th><th>Total Purchase Value</th><th>RM QC Coils</th><th>Pass / Dev / Fail</th><th>Quality Score</th><th>Rating</th></tr></thead>
                    <tbody>
                        <?php foreach ($scorecard as $sc):
                            $cls = ($sc['pass_pct'] >= 95) ? 'green' : (($sc['pass_pct'] >= 85) ? 'cyan' : (($sc['pass_pct'] >= 70) ? 'amber' : 'red'));
                        ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($sc['name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($sc['city'] . ' • ' . $sc['gst_no']); ?></small></td>
                                <td><?php echo $sc['inv_cnt']; ?></td>
                                <td><b>₹<?php echo number_format($sc['total_val'], 0); ?></b></td>
                                <td><?php echo $sc['qc_coils']; ?></td>
                                <td><span style="color:var(--erp-green);"><?php echo $sc['qc_pass']; ?>P</span> / <span style="color:var(--erp-amber);"><?php echo $sc['qc_dev']; ?>D</span> / <span style="color:var(--erp-red);"><?php echo $sc['qc_fail']; ?>F</span></td>
                                <td><b><?php echo $sc['pass_pct']; ?>%</b></td>
                                <td><span class="mc-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($sc['rating']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function prTab(t, btn) {
    $('#pr_tab_indent,#pr_tab_rfq,#pr_tab_score').hide();
    $('#pr_tab_' + t).show();
    $('.mc-tab').removeClass('active'); $(btn).addClass('active');
}
function saveIndent(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Commercial/indent_save"); ?>', $('#ind_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Commercial/procurement'); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function setIndStatus(id, st) {
    $.post('<?php echo base_url("index.php/Commercial/indent_status"); ?>', { id: id, status: st }, function() { showPage('Commercial/procurement'); }, 'json');
}
function quickLowStockIndent(pid, curQty, sugQty, name) {
    var qty = prompt('Create Purchase Indent for ' + name + '\nEnter Required Qty (Kg):', sugQty);
    if (qty === null || parseFloat(qty) <= 0) return;
    $.post('<?php echo base_url("index.php/Commercial/quick_indent_from_lowstock"); ?>', { product_id: pid, current_qty: curQty, req_qty: qty }, function(r) {
        if (r && r.status === 'success') { alert('✅ ' + r.message); showPage('Commercial/procurement'); }
        else alert('⚠️ ' + (r ? r.message : 'Failed'));
    }, 'json');
}
function saveRfq(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Commercial/rfq_save"); ?>', $('#rfq_form').serialize(), function(r) {
        if (r && r.status === 'success') { alert('🏆 L1 Winner: ' + r.l1 + ' @ ₹' + r.rate + '/Kg'); showPage('Commercial/procurement'); }
        else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
</script>
<?php $this->load->view('include/erp_mail_modal'); ?>
