<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.mc-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">📋 Sales Quotations & Enquiries (CRM Pipeline)</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Track leads, print formal PDF quotations, and convert Won quotes directly into Customer Order Schedule</div>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Sales/quotation_add')">+ New Quotation</button>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="showPage('Sales/costing')">💰 Costing Calculator</button>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Quotations</div><div class="k-val"><?php echo $kpi['total']; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Open Pipeline Value</div><div class="k-val" style="color:var(--erp-cyan);">₹<?php echo number_format($kpi['open_val'], 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Won Orders (<?php echo $kpi['won_cnt']; ?>)</div><div class="k-val" style="color:var(--erp-green);">₹<?php echo number_format($kpi['won_val'], 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Follow-ups Due</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $kpi['followup_due']; ?></div></div></div>
    </div>

    <div class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead>
                    <tr><th>Quote No</th><th>Date / Validity</th><th>Customer / Lead</th><th>Items & Qty</th><th>Grand Total</th><th>Follow-up</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--erp-text-muted);">No quotations yet. Click <b>+ New Quotation</b> to create your first Wire Rope / Strand quote.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $qid = intval($r['id']);
                        $q_its = isset($items_map[$qid]) ? $items_map[$qid] : array();
                        $cls = ($r['status'] === 'Won') ? 'green' : (($r['status'] === 'Lost' || $r['status'] === 'Cancelled') ? 'red' : (($r['status'] === 'Negotiation') ? 'amber' : 'cyan'));
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['quote_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['enquiry_ref']); ?></small></td>
                            <td><?php echo htmlspecialchars($r['quote_date']); ?><br><small style="color:var(--erp-text-muted);">Valid: <?php echo htmlspecialchars($r['valid_until']); ?></small></td>
                            <td><b><?php echo htmlspecialchars($r['customer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['contact_person'] . ' ' . $r['contact_phone']); ?></small></td>
                            <td>
                                <button type="button" class="btn btn-xs btn-outline-info" onclick="toggleQtnItems(<?php echo $qid; ?>, this)" style="font-weight:700;">
                                    📦 <?php echo count($q_its); ?> Item<?php echo count($q_its) !== 1 ? 's' : ''; ?> ▾
                                </button>
                                <div style="font-size:11.5px; font-weight:700; margin-top:3px;"><?php echo number_format($r['total_kg'], 1); ?> Kg</div>
                            </td>
                            <td><b>₹<?php echo number_format($r['grand_total'], 2); ?></b></td>
                            <td><?php echo htmlspecialchars($r['followup_date'] ?: '—'); ?></td>
                            <td>
                                <span class="mc-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($r['status']); ?></span>
                                <?php if (!empty($r['converted_schedule_ids'])): ?>
                                    <br><a href="javascript:void(0)" onclick="showPage('Dispatch/schedule_list')" style="font-size:11px; color:var(--erp-green); font-weight:700;">Order #<?php echo htmlspecialchars($r['converted_schedule_ids']); ?> ↗</a>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Sales/quotation_print/' . $qid); ?>">🖨 Print</a>
                                <button type="button" class="btn btn-xs btn-primary" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Sales/quotation_mail_preview/' . $qid); ?>', sendUrl: '<?php echo base_url('index.php/Sales/quotation_mail_send'); ?>', onSuccess: function(){ showPage('Sales/quotation_list'); } })">✉ Mail</button>
                                <?php $qwa_ph = preg_replace('/\D/', '', (string)($r['contact_phone'] ?? '')); if (strlen($qwa_ph) === 10) $qwa_ph = '91' . $qwa_ph; ?>
                                <a class="btn btn-xs btn-outline-success" target="_blank" href="https://wa.me/<?php echo $qwa_ph; ?>?text=<?php echo rawurlencode('Namaste ' . $r['customer_name'] . ', please find Quotation #' . $r['quote_no'] . ' (Total: Rs. ' . number_format($r['grand_total'], 2) . ') from MetalCore Industries: ' . base_url('index.php/Sales/quotation_print/' . $qid)); ?>">💬 WA</a>
                                <button type="button" class="btn btn-xs btn-outline-warning" onclick="createPiFromQtn(<?php echo $qid; ?>, '<?php echo htmlspecialchars($r['quote_no']); ?>')">🧾 Create PI</button>
                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="showPage('Sales/quotation_add/<?php echo $qid; ?>')">Edit</button>
                                <?php if (empty($r['converted_schedule_ids']) && $r['status'] !== 'Lost'): ?>
                                    <button type="button" class="btn btn-xs btn-success" onclick="convertQtnOrder(<?php echo $qid; ?>, '<?php echo htmlspecialchars($r['quote_no']); ?>')">✅ Convert to Order</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr id="qtn_items_row_<?php echo $qid; ?>" style="display:none; background:var(--erp-surface-2);">
                            <td colspan="8" style="padding:10px 14px;">
                                <?php if (empty($q_its)): ?>
                                    <div style="color:var(--erp-text-muted); font-size:12px;">No items in this quotation.</div>
                                <?php else: ?>
                                    <table class="mc-tbl" style="font-size:12px; background:var(--erp-surface-card); border:1px solid var(--erp-border);">
                                        <thead>
                                            <tr><th>#</th><th>Wire Rope / Strand Product</th><th>Grade</th><th>Constr.</th><th>Qty (Kg)</th><th>Est. Cost ₹</th><th>Quote Rate ₹</th><th>Margin</th><th>Line Total</th><th>Buyer Invoice Name</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php $k = 1; foreach ($q_its as $it): ?>
                                                <tr>
                                                    <td><?php echo $k++; ?></td>
                                                    <td><b><?php echo htmlspecialchars($it['product_name']); ?></b></td>
                                                    <td><span class="mc-badge cyan"><?php echo htmlspecialchars($it['grade_name'] ?: '—'); ?></span></td>
                                                    <td><?php echo htmlspecialchars($it['construction'] ?: '—'); ?></td>
                                                    <td><b><?php echo number_format($it['qty_kg'], 2); ?></b></td>
                                                    <td>₹<?php echo number_format($it['cost_per_kg'], 2); ?></td>
                                                    <td><b>₹<?php echo number_format($it['rate_per_kg'], 2); ?></b></td>
                                                    <td><?php echo floatval($it['margin_pct']) != 0 ? (number_format($it['margin_pct'], 1) . '%') : '—'; ?></td>
                                                    <td><b>₹<?php echo number_format($it['line_total'], 2); ?></b></td>
                                                    <td><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($it['item_notes'] ?: '—'); ?></small></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleQtnItems(qid, btn) {
    var row = $('#qtn_items_row_' + qid);
    row.toggle();
    var vis = row.is(':visible');
    $(btn).text($(btn).text().replace(vis ? '▾' : '▴', vis ? '▴' : '▾'));
}
function convertQtnOrder(id, qno) {
    var po = prompt('Enter Customer PO No for Quotation ' + qno + ' (or leave blank to use ' + qno + '):', qno);
    if (po === null) return;
    $.post('<?php echo base_url("index.php/Sales/quotation_convert_order"); ?>', { id: id, customer_po_no: po }, function(res) {
        if (res && res.status === 'success') {
            alert('✅ ' + res.message);
            showPage('Sales/quotation_list');
        } else {
            alert('⚠️ ' + (res ? res.message : 'Conversion failed'));
        }
    }, 'json');
}
function createPiFromQtn(id, qno) {
    if (!confirm('Generate Proforma Invoice (PI) from Quotation ' + qno + '?')) return;
    $.post('<?php echo base_url("index.php/Sales/proforma_from_quote/"); ?>' + id, {}, function(res) {
        if (res && res.status === 'success') {
            alert('✅ ' + res.message);
            showPage('Sales/proforma_list');
        } else {
            alert('⚠️ ' + (res ? res.message : 'Failed to create PI'));
        }
    }, 'json');
}
</script>
<?php $this->load->view('include/erp_mail_modal'); ?>
