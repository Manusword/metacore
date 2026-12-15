<?php
$hdr        = !empty($srn['header']) ? $srn['header'] : array();
$edit_items = !empty($srn['items']) ? $srn['items'] : array();
$is_edit    = !empty($hdr['id']);
$sel_disp   = $is_edit ? intval($hdr['dispatch_id']) : intval($prefill_disp_id);
$v_res      = $is_edit && !empty($hdr['resolution_type']) ? $hdr['resolution_type'] : 'Credit Note / Refund';
$v_pay      = $is_edit && !empty($hdr['payment_status']) ? $hdr['payment_status'] : 'Unpaid';
$v_mat      = $is_edit && !empty($hdr['material_status']) ? $hdr['material_status'] : 'At Customer End';
$has_cn     = $is_edit && (!empty($hdr['credit_note_no']) || intval($hdr['credit_note_voucher_id'] ?? 0) > 0);
$has_rp     = $is_edit && !empty($hdr['replacement_schedule_ids']);
$v_pick_dt  = ($is_edit && !empty($hdr['pickup_requested_date']) && $hdr['pickup_requested_date'] !== '0000-00-00') ? $hdr['pickup_requested_date'] : date('Y-m-d');
$v_rec_dt   = ($is_edit && !empty($hdr['received_date']) && $hdr['received_date'] !== '0000-00-00') ? $hdr['received_date'] : date('Y-m-d');
$v_rec_wt   = ($is_edit && floatval($hdr['received_net_wt'] ?? 0) > 0) ? floatval($hdr['received_net_wt']) : '';
?>
<style>
.srn-wrap { padding: 14px 16px 36px; }
.srn-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.srn-title { font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 10px; }
.srn-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.srn-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.srn-btn:hover { border-color: #e37209; color: #e37209; }
.srn-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.srn-btn-primary:hover { background: #c25e00; }

.srn-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 16px 18px; margin-bottom: 14px;
}
.srn-hd {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    padding-bottom: 9px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border, #e2e8f0);
}
.srn-hd h4 { margin: 0; font-size: 14px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 8px; }
.srn-step { width: 22px; height: 22px; border-radius: 6px; background: #e37209; color: #fff; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }

.srn-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #475569); display: block; margin-bottom: 4px; }
.srn-inp {
    width: 100%; height: 35px; padding: 4px 10px; font-size: 13px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}
.srn-inp:focus { border-color: #e37209; outline: none; }

.srn-ctx {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 10px;
    padding: 12px 14px; border-radius: 10px; margin-top: 12px;
    background: var(--erp-surface-2, #f8fafc); border: 1px dashed var(--erp-border-strong, #cbd5e1);
}
.srn-ctx .k { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.srn-ctx .v { font-size: 13px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }

.srn-tbl-wrap { overflow-x: auto; border: 1px solid var(--erp-border, #e2e8f0); border-radius: 9px; }
.srn-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.srn-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 8px 7px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.srn-tbl td { padding: 7px 6px; border-bottom: 1px solid var(--erp-border, #e2e8f0); vertical-align: top; color: var(--erp-text-strong, #0f172a); }
.srn-spool-chip {
    display: inline-flex; align-items: center; gap: 4px; padding: 3px 7px; margin: 2px;
    border-radius: 6px; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface, #fff); font-size: 11px; font-weight: 700; cursor: pointer;
}
.srn-spool-chip.checked { border-color: #dc2626; background: rgba(220,38,38,0.10); color: #b91c1c; }
html[data-theme="dark"] .srn-spool-chip.checked { color: #fca5a5; }
.srn-spool-chip.disabled { opacity: 0.45; cursor: not-allowed; text-decoration: line-through; }

.srn-guide-box {
    padding: 10px 13px; border-radius: 8px; font-size: 12px; margin-top: 10px;
    background: var(--erp-surface-2, #f8fafc); border-left: 4px solid #e37209; color: var(--erp-text-strong, #0f172a);
}
.srn-sum-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
.srn-sum-box { padding: 11px 14px; border-radius: 10px; background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0); }
.srn-sum-box .k { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.srn-sum-box .v { font-size: 19px; font-weight: 900; margin-top: 2px; color: var(--erp-text-strong, #0f172a); }
</style>

<div class="main-content srn-wrap">
    <div class="srn-top">
        <div>
            <h2 class="srn-title">
                <i class="i-Repeat-2" style="color:#e37209;"></i>
                Customer Sales Return &amp; Rejection Entry (SRN)
                <?php if ($is_edit): ?>
                    <span style="font-size:12px;font-weight:800;padding:3px 10px;border-radius:99px;background:rgba(227,114,9,0.14);color:#e37209;border:1px solid rgba(227,114,9,0.35);">
                        Editing: <?php echo htmlspecialchars($hdr['srn_no']); ?>
                    </span>
                <?php endif; ?>
            </h2>
            <p class="srn-sub">Full Invoice, Specific Item, or Spool-Wise Return &bull; Track Pickup from Customer vs Factory Receipt &bull; Credit Note / Refund / Replacement &bull; Separate Returned FG Quarantine</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="srn-btn" onclick="showPage('Dispatch/dispatch_list')">Dispatch Invoices</button>
            <button type="button" class="srn-btn srn-btn-primary" onclick="showPage('Dispatch/sales_return_list')">Sales Return &amp; FG Quarantine</button>
        </div>
    </div>

    <form id="srnForm" onsubmit="return saveSrnForm(event);">
        <input type="hidden" name="id" id="srn_id" value="<?php echo $is_edit ? intval($hdr['id']) : 0; ?>">

        <!-- SECTION 1: Select Sales Invoice -->
        <div class="srn-card">
            <div class="srn-hd">
                <h4><span class="srn-step">1</span> Select Customer Sales Invoice</h4>
                <span style="font-size:11.5px;color:var(--erp-text-muted,#64748b);">Auto-loads all items, dispatched spools, GST rates &amp; live customer ledger balance</span>
            </div>
            <div class="row" style="row-gap:10px;">
                <div class="col-md-7">
                    <label class="srn-lbl">Sales Dispatch Invoice *</label>
                    <select name="dispatch_id" id="srn_dispatch_id" class="srn-inp" onchange="loadDispatchForReturn(this.value)" required>
                        <option value="">-- Select Sales Invoice to Record Return --</option>
                        <?php foreach ($dispatches as $d):
                            $dt = (!empty($d['entry_date']) && $d['entry_date'] !== '0000-00-00') ? date('d M Y', strtotime($d['entry_date'])) : '';
                            $sel = (intval($d['dispatch_id']) === $sel_disp) ? 'selected' : '';
                            $lbl = 'Inv #' . $d['dispatch_no'] . ($dt ? ' (' . $dt . ')' : '') . ' • ' . $d['customer_name'] . ' — ' . number_format(floatval($d['total_qty']), 2) . ' Kg | ₹' . number_format(floatval($d['grandtotal2']), 0);
                            if (floatval($d['returned_qty']) > 0) $lbl .= ' [Already Returned: ' . number_format(floatval($d['returned_qty']), 1) . ' Kg]';
                        ?>
                            <option value="<?php echo intval($d['dispatch_id']); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($lbl); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="srn-lbl">SRN No.</label>
                    <input type="text" name="srn_no" id="srn_no" class="srn-inp" placeholder="Auto (SRN-...)" value="<?php echo $is_edit ? htmlspecialchars($hdr['srn_no']) : ''; ?>">
                </div>
                <div class="col-md-3">
                    <label class="srn-lbl">Return Reported Date *</label>
                    <input type="date" name="return_date" id="srn_return_date" class="srn-inp" value="<?php echo $is_edit ? htmlspecialchars($hdr['return_date']) : date('Y-m-d'); ?>" required>
                </div>
            </div>

            <div class="srn-ctx" id="srn_ctx_bar" style="display:none;">
                <div><div class="k">Customer</div><div class="v" id="sctx_cust">-</div></div>
                <div><div class="k">Invoice No. &amp; Date</div><div class="v" id="sctx_inv">-</div></div>
                <div><div class="k">Invoice Grand Total</div><div class="v" id="sctx_total" style="color:#e37209;">₹0.00</div></div>
                <div><div class="k">Tax Rates on Invoice</div><div class="v" id="sctx_gst">-</div></div>
                <div><div class="k">Customer Ledger Balance</div><div class="v" id="sctx_led">₹0.00</div></div>
                <div><div class="k">Suggested Payment Status</div><div class="v" id="sctx_pay">-</div></div>
            </div>
        </div>

        <!-- SECTION 2: Select Returned Items / Spools & Defects -->
        <div class="srn-card">
            <div class="srn-hd">
                <h4><span class="srn-step">2</span> Select Returned Items / Spools &amp; Defect (Kami)</h4>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button type="button" class="srn-btn srn-btn-primary" onclick="selectFullInvoiceReturn()">Select Full Invoice Return</button>
                    <button type="button" class="srn-btn" onclick="clearAllReturnQtys()">Clear All</button>
                </div>
            </div>

            <div class="srn-tbl-wrap">
                <table class="srn-tbl">
                    <thead>
                        <tr>
                            <th style="width:28px;">#</th>
                            <th>FG Wire Rope / Strand &amp; Grade</th>
                            <th>Dispatched / Rem.</th>
                            <th style="min-width:190px;">Pick Returned Spools (Optional)</th>
                            <th style="width:118px;">Return Qty (Kg) *</th>
                            <th style="width:85px;">Rate / Amt</th>
                            <th style="min-width:155px;">Defect / Kami Category</th>
                            <th style="min-width:165px;">Exact Defect Details</th>
                        </tr>
                    </thead>
                    <tbody id="srnItemsBody">
                        <tr><td colspan="8" style="text-align:center;padding:20px;color:var(--erp-text-muted,#64748b);">Select a Customer Sales Invoice above to load its items &amp; spools.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 3: Customer Resolution (Replacement vs Credit Note/Refund) + Material Pickup Status -->
        <div class="row">
            <div class="col-md-6">
                <div class="srn-card" style="height:calc(100% - 14px);">
                    <div class="srn-hd">
                        <h4><span class="srn-step">3</span> Customer Settlement (Replacement vs Rs Return)</h4>
                    </div>
                    <div class="row" style="row-gap:10px;">
                        <div class="col-sm-6">
                            <label class="srn-lbl">Customer Wants *</label>
                            <select name="resolution_type" id="srn_resolution" class="srn-inp" onchange="updateSettlementGuide()">
                                <option value="Credit Note / Refund" <?php echo ($v_res === 'Credit Note / Refund') ? 'selected' : ''; ?>>Credit Note / Rs Return</option>
                                <option value="Replacement" <?php echo ($v_res === 'Replacement') ? 'selected' : ''; ?>>Material Replacement</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="srn-lbl">Invoice Payment Status *</label>
                            <select name="payment_status" id="srn_pay_status" class="srn-inp" onchange="updateSettlementGuide()">
                                <option value="Unpaid" <?php echo ($v_pay === 'Unpaid') ? 'selected' : ''; ?>>Unpaid (Payment Not Received)</option>
                                <option value="Partial Paid" <?php echo ($v_pay === 'Partial Paid') ? 'selected' : ''; ?>>Partial Paid</option>
                                <option value="Paid" <?php echo ($v_pay === 'Paid') ? 'selected' : ''; ?>>Paid (Payment Already Received)</option>
                            </select>
                        </div>
                    </div>

                    <div class="srn-guide-box" id="srn_settle_guide"></div>

                    <div style="margin-top:10px;">
                        <?php if ($has_cn): ?>
                            <div id="wrap_auto_cn" style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;color:#16a34a;padding:6px 9px;border-radius:7px;background:rgba(22,163,74,0.09);border:1px solid rgba(22,163,74,0.28);">
                                Credit Note <strong><?php echo htmlspecialchars($hdr['credit_note_no']); ?></strong> already issued &mdash; saving will automatically update its voucher amount.
                            </div>
                        <?php else: ?>
                            <label id="wrap_auto_cn" style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" name="auto_issue_cn" id="chk_auto_cn" value="1" <?php echo !$is_edit ? 'checked' : ''; ?> style="width:15px;height:15px;accent-color:#e37209;">
                                Issue Credit Note &amp; credit Customer Ledger immediately on Save
                            </label>
                        <?php endif; ?>

                        <?php if ($has_rp): ?>
                            <div id="wrap_auto_repl" style="display:none;align-items:center;gap:7px;font-size:12px;font-weight:700;color:#2563eb;padding:6px 9px;border-radius:7px;background:rgba(37,99,235,0.09);border:1px solid rgba(37,99,235,0.28);">
                                Urgent Replacement Order already created (Schedule IDs: <?php echo htmlspecialchars($hdr['replacement_schedule_ids']); ?>).
                            </div>
                        <?php else: ?>
                            <label id="wrap_auto_repl" style="display:none;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;">
                                <input type="checkbox" name="auto_create_replacement" id="chk_auto_repl" value="1" <?php echo !$is_edit ? 'checked' : ''; ?> style="width:15px;height:15px;accent-color:#e37209;">
                                Auto-create Urgent Replacement Order in Production Plan &amp; Dispatch Queue
                            </label>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="srn-card" style="height:calc(100% - 14px);">
                    <div class="srn-hd">
                        <h4><span class="srn-step">4</span> Material Location &amp; Factory Receipt</h4>
                    </div>
                    <div class="row" style="row-gap:10px;">
                        <div class="col-sm-6">
                            <label class="srn-lbl">Current Material Location *</label>
                            <select name="material_status" id="srn_mat_status" class="srn-inp" onchange="toggleMatFields()">
                                <option value="At Customer End" <?php echo ($v_mat === 'At Customer End') ? 'selected' : ''; ?>>At Customer End (Pickup Pending)</option>
                                <option value="In Transit" <?php echo ($v_mat === 'In Transit') ? 'selected' : ''; ?>>In Transit (Picked Up)</option>
                                <option value="Received at Factory" <?php echo ($v_mat === 'Received at Factory') ? 'selected' : ''; ?>>Received at Factory (Into FG Quarantine)</option>
                            </select>
                        </div>
                        <div class="col-sm-6" id="fld_pick_dt">
                            <label class="srn-lbl">Pickup Request Date</label>
                            <input type="date" name="pickup_requested_date" class="srn-inp" value="<?php echo htmlspecialchars($v_pick_dt); ?>">
                        </div>
                        <div class="col-sm-4">
                            <label class="srn-lbl">Pickup Vehicle No.</label>
                            <input type="text" name="pickup_vehicle_no" class="srn-inp" placeholder="HR55AB1234" value="<?php echo $is_edit ? htmlspecialchars($hdr['pickup_vehicle_no'] ?? '') : ''; ?>">
                        </div>
                        <div class="col-sm-4">
                            <label class="srn-lbl">Transporter</label>
                            <input type="text" name="pickup_transporter" class="srn-inp" placeholder="Own / Transport" value="<?php echo $is_edit ? htmlspecialchars($hdr['pickup_transporter'] ?? '') : ''; ?>">
                        </div>
                        <div class="col-sm-4">
                            <label class="srn-lbl">LR / Return Challan</label>
                            <input type="text" name="pickup_lr_no" class="srn-inp" placeholder="LR / Challan No." value="<?php echo $is_edit ? htmlspecialchars($hdr['pickup_lr_no'] ?? '') : ''; ?>">
                        </div>

                        <div class="col-sm-4 srn-rec-fld" style="display:none;">
                            <label class="srn-lbl">Factory Received Date</label>
                            <input type="date" name="received_date" class="srn-inp" value="<?php echo htmlspecialchars($v_rec_dt); ?>">
                        </div>
                        <div class="col-sm-4 srn-rec-fld" style="display:none;">
                            <label class="srn-lbl">Inward Gate Pass No.</label>
                            <input type="text" name="received_gate_pass" class="srn-inp" placeholder="GP-RET-001" value="<?php echo $is_edit ? htmlspecialchars($hdr['received_gate_pass'] ?? '') : ''; ?>">
                        </div>
                        <div class="col-sm-4 srn-rec-fld" style="display:none;">
                            <label class="srn-lbl">Received Net Wt (Kg)</label>
                            <input type="number" step="0.01" name="received_net_wt" id="srn_rec_wt" class="srn-inp" placeholder="Auto = Return Wt" value="<?php echo htmlspecialchars($v_rec_wt); ?>">
                        </div>
                    </div>
                    <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:8px;" id="srn_mat_hint">
                        Material abhi customer ke paas hai — factory stock me add nahi hoga jab tak aap <strong>Received at Factory</strong> mark nahi karte.
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 5: Live Totals & Save -->
        <div class="srn-card">
            <div class="srn-sum-grid">
                <div class="srn-sum-box" style="border-left:4px solid #dc2626;">
                    <div class="k">Total Return Qty</div>
                    <div class="v" id="sum_ret_qty" style="color:#dc2626;">0.00 Kg</div>
                </div>
                <div class="srn-sum-box" style="border-left:4px solid #475569;">
                    <div class="k">Taxable Return Value</div>
                    <div class="v" id="sum_ret_taxable">₹0.00</div>
                </div>
                <div class="srn-sum-box" style="border-left:4px solid #d97706;">
                    <div class="k">Proportional GST</div>
                    <div class="v" id="sum_ret_gst">₹0.00</div>
                </div>
                <div class="srn-sum-box" style="border-left:4px solid #e37209;">
                    <div class="k">Total Credit / Return Value</div>
                    <div class="v" id="sum_ret_grand" style="color:#e37209;">₹0.00</div>
                </div>
            </div>

            <div class="row align-items-end" style="row-gap:10px;">
                <div class="col-md-8">
                    <label class="srn-lbl">Overall Remarks / Customer Complaint Summary</label>
                    <input type="text" name="remarks" class="srn-inp" placeholder="e.g. Customer reported rust / low BL on 1 reel; asked for pickup & credit note..." value="<?php echo $is_edit ? htmlspecialchars($hdr['remarks'] ?? '') : ''; ?>">
                </div>
                <div class="col-md-4 text-right">
                    <button type="submit" class="srn-btn srn-btn-primary" id="srnSaveBtn" style="height:38px;padding:0 22px;font-size:13px;">
                        <i class="i-Yes"></i> <?php echo $is_edit ? 'Update Customer Sales Return' : 'Save Customer Sales Return'; ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
    var URL_CTX      = "<?php echo site_url('Dispatch/get_dispatch_return_context'); ?>";
    var URL_SAVE     = "<?php echo site_url('Dispatch/sales_return_save'); ?>";
    var PREFILL_DISP = <?php echo intval($sel_disp); ?>;
    var IS_EDIT_MODE = <?php echo $is_edit ? 'true' : 'false'; ?>;
    var EDIT_ITEMS   = <?php echo json_encode($edit_items); ?>;
    var EDIT_APPLIED = false;
    var CUR_GST      = { cgst: 0, sgst: 0, igst: 0 };
    var DEFECT_OPTS = [
        'Low Breaking Load / UTS',
        'Oversize / Undersize Dia',
        'Surface Rust / Corrosion',
        'Lay / Stranding Defect',
        'Wrong Grade / Size Supplied',
        'Joint / Breakage Issue',
        'Transit / Packing Damage',
        'Customer Excess / Order Cancelled',
        'Other'
    ];

    window.loadDispatchForReturn = function(dispId) {
        var tbody = document.getElementById('srnItemsBody');
        if (!dispId) {
            document.getElementById('srn_ctx_bar').style.display = 'none';
            tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:20px;color:var(--erp-text-muted,#64748b);">Select a Customer Sales Invoice above to load its items &amp; spools.</td></tr>';
            recalcSrnTotals();
            return;
        }
        tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:18px;">Loading invoice items &amp; spools...</td></tr>';
        $.getJSON(URL_CTX, { dispatch_id: dispId, exclude_srn_id: $('#srn_id').val() || 0 }, function(res) {
            if (!res || res.status !== 'success' || !res.data) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;color:#dc2626;padding:18px;">Unable to load invoice details.</td></tr>';
                return;
            }
            var d = res.data.dispatch;
            var items = res.data.items || [];
            var led = res.data.customer_ledger || { balance: 0 };
            var sugPay = res.data.suggested_payment_stat || 'Unpaid';

            CUR_GST.cgst = parseFloat(d.cgst_per || 0);
            CUR_GST.sgst = parseFloat(d.sgst_per || 0);
            CUR_GST.igst = parseFloat(d.igst_per || 0);

            document.getElementById('srn_ctx_bar').style.display = '';
            document.getElementById('sctx_cust').textContent  = d.customer_name + (d.customer_city ? (' (' + d.customer_city + ')') : '');
            document.getElementById('sctx_inv').textContent   = '#' + (d.bill_no_display || d.dispatch_no) + ' (' + (d.entry_date || '') + ')';
            document.getElementById('sctx_total').textContent = '₹' + parseFloat(d.grandtotal2 || d.grandtotal || 0).toLocaleString('en-IN', {minimumFractionDigits:2});
            document.getElementById('sctx_gst').textContent   = CUR_GST.igst > 0 ? ('IGST ' + CUR_GST.igst + '%') : ('CGST ' + CUR_GST.cgst + '% + SGST ' + CUR_GST.sgst + '%');
            var bal = parseFloat(led.balance || 0);
            document.getElementById('sctx_led').innerHTML     = (bal > 0.5)
                ? ('<span style="color:#d97706;">₹' + bal.toLocaleString('en-IN', {minimumFractionDigits:2}) + ' Dr (Receivable)</span>')
                : ('<span style="color:#16a34a;">₹' + Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:2}) + (bal < -0.5 ? ' Cr (Advance)' : ' Settled') + '</span>');
            document.getElementById('sctx_pay').textContent   = sugPay;
            var applyEditNow = (IS_EDIT_MODE && !EDIT_APPLIED);
            if (!applyEditNow) {
                document.getElementById('srn_pay_status').value = sugPay;
            }
            updateSettlementGuide();

            if (!items.length) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:18px;">No line items found on this invoice.</td></tr>';
                return;
            }

            var editMap = {};
            if (applyEditNow && Array.isArray(EDIT_ITEMS)) {
                EDIT_ITEMS.forEach(function(ei) {
                    editMap[String(ei.dispatch_details_id || 0)] = ei;
                });
            }

            var html = '';
            items.forEach(function(it, idx) {
                var rem = parseFloat(it.remaining_qty || 0);
                var saved = applyEditNow ? (editMap[String(it.dispatch_details_id || 0)] || null) : null;
                var savedSpIds = [];
                if (saved && saved.returned_spool_ids) {
                    String(saved.returned_spool_ids).split(',').forEach(function(x){
                        var s = $.trim(x);
                        if (s) savedSpIds.push(s);
                    });
                }
                var savedSpNos = (saved && saved.returned_spool_nos) ? String(saved.returned_spool_nos) : '';
                var savedQty   = (saved && parseFloat(saved.return_qty || 0) > 0) ? parseFloat(saved.return_qty).toFixed(2) : '';
                var savedDefCat = (saved && saved.defect_category) ? String(saved.defect_category) : '';
                var savedDefDet = (saved && saved.defect_details) ? String(saved.defect_details) : '';
                var disposedMin = saved ? (parseFloat(saved.restocked_qty || 0) + parseFloat(saved.rework_qty || 0) + parseFloat(saved.scrap_qty || 0)) : 0;

                var spHtml = '';
                if (it.spools && it.spools.length) {
                    it.spools.forEach(function(sp) {
                        var dis = sp.already_returned ? 'disabled' : '';
                        var isChk = (!sp.already_returned && savedSpIds.indexOf(String(sp.id)) !== -1);
                        var chipCls = dis ? 'disabled' : (isChk ? 'checked' : '');
                        spHtml += '<label class="srn-spool-chip ' + chipCls + '" data-row="' + idx + '">' +
                            '<input type="checkbox" class="srn-sp-chk" data-row="' + idx + '" data-spid="' + sp.id + '" data-spno="' + sp.coil_no + '" data-wt="' + parseFloat(sp.coil_weight || 0) + '" onchange="onSpoolTick(' + idx + ')" ' + dis + (isChk ? ' checked' : '') + '>' +
                            sp.coil_no + ' (' + parseFloat(sp.coil_weight || 0).toFixed(1) + 'Kg)' +
                            (sp.already_returned ? ' [Ret]' : '') +
                        '</label>';
                    });
                } else {
                    spHtml = '<span style="font-size:11px;color:var(--erp-text-muted,#64748b);">No individual spools linked — enter Return Qty directly</span>';
                }

                var defOptsArr = DEFECT_OPTS.slice();
                if (savedDefCat && defOptsArr.indexOf(savedDefCat) === -1) {
                    defOptsArr.unshift(savedDefCat);
                }
                var defSel = defOptsArr.map(function(o){
                    var selAttr = (savedDefCat && o === savedDefCat) ? ' selected' : '';
                    return '<option value="' + $('<div>').text(o).html() + '"' + selAttr + '>' + $('<div>').text(o).html() + '</option>';
                }).join('');

                html += '<tr class="srn-item-row" data-row="' + idx + '" data-rem="' + rem + '" data-rate="' + parseFloat(it.rate || 0) + '">' +
                    '<td style="font-weight:700;">' + (idx + 1) +
                        '<input type="hidden" name="item_dd_id[]" value="' + it.dispatch_details_id + '">' +
                        '<input type="hidden" name="item_product_id[]" value="' + it.product_id + '">' +
                        '<input type="hidden" name="item_grade_id[]" value="' + (it.grade_id || 0) + '">' +
                        '<input type="hidden" name="item_product_name[]" value="' + $('<div>').text(it.product_name).html() + '">' +
                        '<input type="hidden" name="item_grade_name[]" value="' + $('<div>').text(it.grade_name || '').html() + '">' +
                        '<input type="hidden" name="item_hsn[]" value="' + $('<div>').text(it.hsn || '7312').html() + '">' +
                        '<input type="hidden" name="item_dispatched_qty[]" value="' + parseFloat(it.qty || 0) + '">' +
                        '<input type="hidden" name="item_unit[]" value="' + $('<div>').text(it.unit_name || 'Kgs').html() + '">' +
                        '<input type="hidden" name="item_rate[]" value="' + parseFloat(it.rate || 0) + '">' +
                        '<input type="hidden" name="item_spool_ids[]" id="sp_ids_' + idx + '" value="' + $('<div>').text(savedSpIds.join(',')).html() + '">' +
                        '<input type="hidden" name="item_spool_nos[]" id="sp_nos_' + idx + '" value="' + $('<div>').text(savedSpNos).html() + '">' +
                    '</td>' +
                    '<td><strong>' + $('<div>').text(it.product_name).html() + '</strong>' +
                        (it.grade_name ? '<div style="font-size:11px;color:#e37209;font-weight:700;">Grade: ' + $('<div>').text(it.grade_name).html() + '</div>' : '') +
                        (it.customer_po ? '<div style="font-size:10.5px;color:var(--erp-text-muted,#64748b);">PO: ' + $('<div>').text(it.customer_po).html() + '</div>' : '') +
                    '</td>' +
                    '<td style="white-space:nowrap;">' +
                        '<div>Disp: <strong>' + parseFloat(it.qty || 0).toFixed(2) + ' Kg</strong></div>' +
                        (parseFloat(it.already_returned_qty || 0) > 0 ? '<div style="font-size:10.5px;color:#dc2626;">Prev Ret: ' + parseFloat(it.already_returned_qty).toFixed(2) + '</div>' : '') +
                        '<div style="font-size:11px;color:#16a34a;font-weight:700;">Rem: ' + rem.toFixed(2) + ' Kg</div>' +
                    '</td>' +
                    '<td>' + spHtml + '</td>' +
                    '<td>' +
                        '<input type="number" step="0.01" min="' + (disposedMin > 0 ? disposedMin.toFixed(2) : '0') + '" max="' + rem + '" name="item_return_qty[]" id="ret_qty_' + idx + '" class="srn-inp" style="height:31px;font-weight:800;" placeholder="0.00" value="' + savedQty + '" oninput="recalcSrnTotals()">' +
                        (disposedMin > 0 ? '<div style="font-size:10px;color:#d97706;font-weight:700;margin-top:2px;">Min ' + disposedMin.toFixed(2) + ' Kg (Quarantine disposed)</div>' : '') +
                        (rem > 0 ? '<button type="button" onclick="setFullRowQty(' + idx + ',' + rem + ')" style="margin-top:3px;font-size:10px;padding:1px 6px;border-radius:4px;border:1px solid var(--erp-border-strong,#cbd5e1);background:var(--erp-surface-2,#f8fafc);color:var(--erp-text-strong,#0f172a);cursor:pointer;">Full (' + rem.toFixed(0) + ' Kg)</button>' : '<span style="font-size:10px;color:#dc2626;">Fully Returned</span>') +
                    '</td>' +
                    '<td style="white-space:nowrap;">' +
                        '<div style="font-size:11px;">₹' + parseFloat(it.rate || 0).toFixed(2) + '/Kg</div>' +
                        '<div style="font-weight:800;color:#e37209;" id="ret_amt_' + idx + '">₹0.00</div>' +
                    '</td>' +
                    '<td><select name="item_defect_category[]" class="srn-inp" style="height:31px;font-size:11.5px;">' + defSel + '</select></td>' +
                    '<td><input type="text" name="item_defect_details[]" class="srn-inp" style="height:31px;font-size:11.5px;" placeholder="Exact kami / customer note" value="' + $('<div>').text(savedDefDet).html().replace(/"/g, '&quot;') + '"></td>' +
                '</tr>';
            });
            tbody.innerHTML = html;
            if (applyEditNow) EDIT_APPLIED = true;
            recalcSrnTotals();
        });
    };

    window.onSpoolTick = function(rowIdx) {
        var ids = [], nos = [], wt = 0;
        document.querySelectorAll('.srn-sp-chk[data-row="' + rowIdx + '"]').forEach(function(cb){
            var lbl = cb.closest('.srn-spool-chip');
            if (cb.checked) {
                if (lbl) lbl.classList.add('checked');
                ids.push(cb.getAttribute('data-spid'));
                nos.push(cb.getAttribute('data-spno'));
                wt += parseFloat(cb.getAttribute('data-wt') || 0);
            } else {
                if (lbl) lbl.classList.remove('checked');
            }
        });
        document.getElementById('sp_ids_' + rowIdx).value = ids.join(',');
        document.getElementById('sp_nos_' + rowIdx).value = nos.join(', ');
        if (wt > 0) {
            document.getElementById('ret_qty_' + rowIdx).value = wt.toFixed(2);
        } else {
            document.getElementById('ret_qty_' + rowIdx).value = '';
        }
        recalcSrnTotals();
    };

    window.setFullRowQty = function(rowIdx, rem) {
        document.querySelectorAll('.srn-sp-chk[data-row="' + rowIdx + '"]:not(:disabled)').forEach(function(cb){
            cb.checked = true;
            var lbl = cb.closest('.srn-spool-chip');
            if (lbl) lbl.classList.add('checked');
        });
        // Collect all enabled spool ids if present, and set full remaining qty
        var ids = [], nos = [];
        document.querySelectorAll('.srn-sp-chk[data-row="' + rowIdx + '"]:checked').forEach(function(cb){
            ids.push(cb.getAttribute('data-spid'));
            nos.push(cb.getAttribute('data-spno'));
        });
        document.getElementById('sp_ids_' + rowIdx).value = ids.join(',');
        document.getElementById('sp_nos_' + rowIdx).value = nos.join(', ');
        document.getElementById('ret_qty_' + rowIdx).value = parseFloat(rem).toFixed(2);
        recalcSrnTotals();
    };

    window.selectFullInvoiceReturn = function() {
        document.querySelectorAll('#srnItemsBody tr.srn-item-row').forEach(function(tr){
            var idx = tr.getAttribute('data-row');
            var rem = parseFloat(tr.getAttribute('data-rem') || 0);
            if (rem > 0) setFullRowQty(idx, rem);
        });
    };

    window.clearAllReturnQtys = function() {
        document.querySelectorAll('.srn-sp-chk').forEach(function(cb){
            cb.checked = false;
            var lbl = cb.closest('.srn-spool-chip');
            if (lbl) lbl.classList.remove('checked');
        });
        document.querySelectorAll('#srnItemsBody tr.srn-item-row').forEach(function(tr){
            var idx = tr.getAttribute('data-row');
            document.getElementById('sp_ids_' + idx).value = '';
            document.getElementById('sp_nos_' + idx).value = '';
            document.getElementById('ret_qty_' + idx).value = '';
        });
        recalcSrnTotals();
    };

    window.recalcSrnTotals = function() {
        var totQty = 0, taxable = 0;
        document.querySelectorAll('#srnItemsBody tr.srn-item-row').forEach(function(tr){
            var idx = tr.getAttribute('data-row');
            var rate = parseFloat(tr.getAttribute('data-rate') || 0);
            var q = parseFloat((document.getElementById('ret_qty_' + idx) || {}).value || 0) || 0;
            var a = q * rate;
            totQty += q;
            taxable += a;
            var aEl = document.getElementById('ret_amt_' + idx);
            if (aEl) aEl.textContent = '₹' + a.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
        });
        var gst = taxable * ((CUR_GST.cgst + CUR_GST.sgst + CUR_GST.igst) / 100);
        var grand = taxable + gst;
        document.getElementById('sum_ret_qty').textContent     = totQty.toFixed(2) + ' Kg';
        document.getElementById('sum_ret_taxable').textContent = '₹' + taxable.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
        document.getElementById('sum_ret_gst').textContent     = '₹' + gst.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
        document.getElementById('sum_ret_grand').textContent   = '₹' + grand.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
    };

    window.updateSettlementGuide = function() {
        var res = document.getElementById('srn_resolution').value;
        var pay = document.getElementById('srn_pay_status').value;
        var g = document.getElementById('srn_settle_guide');
        document.getElementById('wrap_auto_cn').style.display   = (res === 'Credit Note / Refund') ? 'flex' : 'none';
        document.getElementById('wrap_auto_repl').style.display = (res === 'Replacement') ? 'flex' : 'none';

        if (res === 'Replacement') {
            g.innerHTML = '<strong>Replacement Flow:</strong> Customer ko fresh material bheja jayega. Save karte hi <strong>Urgent Replacement Order</strong> Production Plan &amp; Dispatch Queue me top par aa jayega (no cash refund needed).';
        } else if (pay === 'Paid') {
            g.innerHTML = '<strong>Paid Invoice Flow:</strong> Payment already mil chuka hai. Pehle <strong>Credit Note</strong> banega (Customer Ledger Credit hoga), phir Register se aap ya to <strong>Next Bill me Adjust</strong> rakh sakte hain ya <strong>Record Bank/Cash Refund</strong> se paisa wapas post kar sakte hain.';
        } else {
            g.innerHTML = '<strong>Unpaid / Partial Paid Flow:</strong> Customer se payment abhi baki hai. <strong>Credit Note</strong> issue hote hi Customer ka <strong>Outstanding Receivable automatically kam</strong> ho jayega (koi cash/bank refund nahi dena padega).';
        }
    };

    window.toggleMatFields = function() {
        var st = document.getElementById('srn_mat_status').value;
        var isRec = (st === 'Received at Factory');
        document.querySelectorAll('.srn-rec-fld').forEach(function(el){ el.style.display = isRec ? '' : 'none'; });
        var h = document.getElementById('srn_mat_hint');
        if (isRec) {
            h.innerHTML = '<strong style="color:#16a34a;">Factory Received:</strong> Save hote hi ye item <strong>Returned FG Quarantine</strong> (Good FG se alag, kami ke sath) me show hoga — baad me aap ise Restock / Rework / Scrap kar sakte hain.';
        } else if (st === 'In Transit') {
            h.innerHTML = 'Material pickup ho gaya hai (In Transit). Factory gate par pahuchne par Register se <strong>Mark Received at Factory</strong> click kar dijiyega.';
        } else {
            h.innerHTML = 'Material abhi customer ke paas hai (Pickup Pending) — factory stock me add nahi hoga jab tak aap <strong>Mark Received at Factory</strong> nahi karte.';
        }
    };

    window.saveSrnForm = function(e) {
        e.preventDefault();
        var btn = document.getElementById('srnSaveBtn');
        var orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Saving Sales Return...';
        $.ajax({
            url: URL_SAVE,
            type: 'POST',
            data: $('#srnForm').serialize(),
            dataType: 'json',
            success: function(res) {
                btn.disabled = false;
                btn.innerHTML = orig;
                if (res && res.status === 'success') {
                    alert(res.message);
                    showPage('Dispatch/sales_return_list');
                } else {
                    alert((res && res.message) ? res.message : 'Unable to save Sales Return.');
                }
            },
            error: function() {
                btn.disabled = false;
                btn.innerHTML = orig;
                alert('Server error while saving Sales Return.');
            }
        });
        return false;
    };

    updateSettlementGuide();
    toggleMatFields();
    if (PREFILL_DISP > 0) loadDispatchForReturn(PREFILL_DISP);
})();
</script>
