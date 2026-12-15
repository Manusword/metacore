<style>
.srl-wrap { padding: 14px 16px 36px; }
.srl-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.srl-title { font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 10px; }
.srl-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.srl-btn {
    display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 7px;
    font-size: 11.5px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b); text-decoration: none !important;
}
.srl-btn:hover { border-color: #e37209; color: #e37209 !important; }
.srl-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.srl-btn-primary:hover { background: #c25e00; color: #fff !important; }
.srl-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }
.srl-btn-danger { background: rgba(220,38,38,0.10); border-color: rgba(220,38,38,0.35); color: #b91c1c !important; }
html[data-theme="dark"] .srl-btn-danger { color: #f87171 !important; }

.srl-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px; }
.srl-tab {
    padding: 8px 16px; border-radius: 9px; font-size: 12.5px; font-weight: 800; cursor: pointer;
    border: 1px solid var(--erp-border-strong, #cbd5e1); background: var(--erp-surface, #fff);
    color: var(--erp-text-strong, #1e293b);
}
.srl-tab.active { background: #e37209; border-color: #e37209; color: #fff; }

.srl-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 14px; }
.srl-kpi { padding: 11px 14px; border-radius: 11px; background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0); }
.srl-kpi .k { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.srl-kpi .v { font-size: 20px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }
.srl-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); }

.srl-card { background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0); border-radius: 12px; padding: 13px 16px; margin-bottom: 14px; }
.srl-inp { width: 100%; height: 34px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px; background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a); border: 1px solid var(--erp-border-strong, #cbd5e1); }
.srl-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 3px; }

.srl-badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 800; white-space: nowrap; }
.srl-b-red  { background: rgba(220,38,38,0.14); color: #b91c1c; }
.srl-b-amb  { background: rgba(217,119,6,0.16); color: #b45309; }
.srl-b-grn  { background: rgba(22,163,74,0.14); color: #15803d; }
.srl-b-org  { background: rgba(227,114,9,0.15); color: #c25e00; }
.srl-b-neu  { background: rgba(100,116,139,0.15); color: var(--erp-text-strong, #334155); }
html[data-theme="dark"] .srl-b-red { color: #f87171; }
html[data-theme="dark"] .srl-b-amb { color: #fbbf24; }
html[data-theme="dark"] .srl-b-grn { color: #4ade80; }
html[data-theme="dark"] .srl-b-org { color: #fb923c; }

.srl-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.srl-tbl th { background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b); font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 8px 8px; border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap; }
.srl-tbl td { padding: 8px; border-bottom: 1px solid var(--erp-border, #e2e8f0); color: var(--erp-text-strong, #0f172a); vertical-align: middle; }

.srl-modal-bg { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.62); z-index: 9999; align-items: center; justify-content: center; padding: 16px; }
.srl-modal-box { width: 100%; max-width: 500px; border-radius: 13px; padding: 18px 20px; background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1); box-shadow: 0 20px 45px rgba(0,0,0,0.28); }
</style>

<div class="main-content srl-wrap">
    <div class="srl-top">
        <div>
            <h2 class="srl-title">
                <i class="i-Repeat-2" style="color:#e37209;"></i>
                Customer Sales Return &amp; Returned FG Quarantine
            </h2>
            <p class="srl-sub">Track Material Pickup (Customer End &rarr; Factory) &bull; Credit Note / Refund / Urgent Replacement &bull; Separate Returned FG Quarantine (Restock to FG / Rework / Scrap)</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="srl-btn srl-btn-primary" onclick="showPage('Dispatch/sales_return_add')">+ New Customer Return</button>
            <button type="button" class="srl-btn" onclick="showPage('Dispatch/dispatch_list')">Dispatch Invoices</button>
            <button type="button" class="srl-btn" onclick="showPage('Store/stocklist')">FG Stock &amp; Quarantine</button>
            <button type="button" class="srl-btn" onclick="showPage('Welcome/returns_dashboard')" style="border-color:#e37209;color:#e37209;">Returns Dashboard</button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="srl-card">
        <form id="srnFilterForm" onsubmit="return reloadSalesReturns();">
            <div class="row align-items-end" style="row-gap:8px;">
                <div class="col-md-3">
                    <label class="srl-lbl">Customer</label>
                    <select name="customer_id" class="srl-inp">
                        <option value="0">All Customers</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="srl-lbl">Material Location</label>
                    <select name="material_status" class="srl-inp">
                        <option value="All">All Locations</option>
                        <option value="At Customer End">At Customer End (Pickup Pending)</option>
                        <option value="In Transit">In Transit</option>
                        <option value="Received at Factory">Received at Factory (Quarantine)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="srl-lbl">Resolution</label>
                    <select name="resolution_type" class="srl-inp">
                        <option value="All">All</option>
                        <option value="Credit Note / Refund">Credit Note / Refund</option>
                        <option value="Replacement">Replacement</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="srl-lbl">Search (SRN / Invoice / CN / Product / Defect)</label>
                    <div style="display:flex;gap:6px;">
                        <input type="text" name="q" class="srl-inp" placeholder="Search...">
                        <button type="submit" class="srl-btn srl-btn-primary" style="height:34px;padding:0 14px;">Filter</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div id="srnReportContainer">
        <?php $this->load->view('dispatch/sales_return/show_table', array('returns' => $returns, 'summary' => $summary, 'quarantine' => $quarantine)); ?>
    </div>
</div>

<!-- MODAL 1: Update Material Pickup / Receive at Factory -->
<div class="srl-modal-bg" id="srnReceiptModal">
    <div class="srl-modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;margin-bottom:12px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;">Material Pickup &amp; Factory Gate Receipt</h4>
            <button type="button" onclick="closeSrnModal('srnReceiptModal')" style="border:none;background:none;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div id="recModalInfo" style="font-size:12px;padding:8px 10px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);margin-bottom:12px;"></div>
        <form id="srnReceiptForm" onsubmit="return submitSrnReceipt(event);">
            <input type="hidden" name="srn_id" id="rec_srn_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-12">
                    <label class="srl-lbl">Update Material Status *</label>
                    <select name="material_status" id="rec_mat_status" class="srl-inp" onchange="toggleRecModalFlds()">
                        <option value="At Customer End">At Customer End (Pickup Pending)</option>
                        <option value="In Transit">In Transit (Picked Up from Customer)</option>
                        <option value="Received at Factory">Received at Factory (Move to Returned FG Quarantine)</option>
                    </select>
                </div>
                <div class="col-6"><label class="srl-lbl">Vehicle No.</label><input type="text" name="pickup_vehicle_no" id="rec_veh" class="srl-inp" placeholder="HR55AB1234"></div>
                <div class="col-6"><label class="srl-lbl">Transporter / LR No.</label><input type="text" name="pickup_transporter" id="rec_tr" class="srl-inp" placeholder="Transporter"><input type="hidden" name="pickup_lr_no" id="rec_lr"></div>
                <div class="col-4 rec-only-fld"><label class="srl-lbl">Received Date *</label><input type="date" name="received_date" id="rec_dt" class="srl-inp" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-4 rec-only-fld"><label class="srl-lbl">Gate Pass No.</label><input type="text" name="received_gate_pass" id="rec_gp" class="srl-inp" placeholder="GP-RET-01"></div>
                <div class="col-4 rec-only-fld"><label class="srl-lbl">Received Wt (Kg)</label><input type="number" step="0.01" name="received_net_wt" id="rec_wt" class="srl-inp"></div>
                <div class="col-12 rec-only-fld"><label class="srl-lbl">Factory Gate / QC Remarks</label><input type="text" name="received_remarks" id="rec_rem" class="srl-inp" placeholder="Material unloaded in Rejected FG Quarantine bay"></div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="srl-btn" onclick="closeSrnModal('srnReceiptModal')">Cancel</button>
                <button type="submit" class="srl-btn srl-btn-green">Save Material Status</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 2: Record Bank / Cash Refund Paid (For Paid Invoices) -->
<div class="srl-modal-bg" id="srnRefundModal">
    <div class="srl-modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;margin-bottom:12px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;">Record Refund Paid to Customer</h4>
            <button type="button" onclick="closeSrnModal('srnRefundModal')" style="border:none;background:none;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div id="refModalInfo" style="font-size:12px;padding:8px 10px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);margin-bottom:12px;"></div>
        <form id="srnRefundForm" onsubmit="return submitSrnRefund(event);">
            <input type="hidden" name="srn_id" id="ref_srn_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-6"><label class="srl-lbl">Refund Amount (₹) *</label><input type="number" step="0.01" name="refund_amount" id="ref_amt" class="srl-inp" required></div>
                <div class="col-6"><label class="srl-lbl">Refund Date *</label><input type="date" name="refund_date" class="srl-inp" value="<?php echo date('Y-m-d'); ?>" required></div>
                <div class="col-6">
                    <label class="srl-lbl">Payment Mode *</label>
                    <select name="refund_mode" class="srl-inp">
                        <option value="NEFT/RTGS">NEFT / RTGS</option>
                        <option value="UPI">UPI</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="srl-lbl">Paid From (Bank / Cash Ledger) *</label>
                    <select name="refund_ledger_id" class="srl-inp">
                        <?php foreach ($bank_ledgers as $bl): ?>
                            <option value="<?php echo intval($bl['id']); ?>"><?php echo htmlspecialchars($bl['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12"><label class="srl-lbl">UTR / Cheque / Reference No.</label><input type="text" name="refund_ref_no" class="srl-inp" placeholder="e.g. UTR8945120041"></div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="srl-btn" onclick="closeSrnModal('srnRefundModal')">Cancel</button>
                <button type="submit" class="srl-btn srl-btn-green">Post Refund &amp; Payment Voucher</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL 3: Returned FG Quarantine Disposition (Restock to FG / Rework / Scrap) -->
<div class="srl-modal-bg" id="srnDispModal">
    <div class="srl-modal-box">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;margin-bottom:12px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;">Returned FG Quarantine — Take Action</h4>
            <button type="button" onclick="closeSrnModal('srnDispModal')" style="border:none;background:none;font-size:20px;cursor:pointer;">&times;</button>
        </div>
        <div id="dispModalInfo" style="font-size:12px;padding:8px 10px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);margin-bottom:12px;"></div>
        <form id="srnDispForm" onsubmit="return submitSrnDisposition(event);">
            <input type="hidden" name="item_id" id="disp_item_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-12">
                    <label class="srl-lbl">Disposition Action *</label>
                    <select name="action" id="disp_action" class="srl-inp" onchange="toggleDispFlds()">
                        <option value="restock">1. Add Back to Saleable FG Stock (Re-Accepted after QC)</option>
                        <option value="rework">2. Send for Rework / Convert to Another Item (Moves to WIP)</option>
                        <option value="scrap">3. Move to Scrap (Unusable / Damaged Wire)</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="srl-lbl">Action Quantity (Kg) *</label>
                    <input type="number" step="0.01" name="qty" id="disp_qty" class="srl-inp" required>
                </div>
                <div class="col-6 disp-rework-fld" style="display:none;">
                    <label class="srl-lbl">Convert To Product (Optional)</label>
                    <select name="target_product_id" class="srl-inp">
                        <option value="0">Same Product (Re-Spool / Rework)</option>
                        <?php foreach ($fg_products as $fp): ?>
                            <option value="<?php echo intval($fp['product_id']); ?>"><?php echo htmlspecialchars($fp['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 disp-scrap-fld" style="display:none;">
                    <label class="srl-lbl">Est. Scrap Rate (₹/Kg)</label>
                    <input type="number" step="0.5" name="scrap_rate" class="srl-inp" value="45">
                </div>
                <div class="col-12">
                    <label class="srl-lbl">QC / Store Disposition Remarks</label>
                    <input type="text" name="remarks" class="srl-inp" placeholder="e.g. Re-tested BL OK & re-spooled / Re-draw to smaller strand / Rusted scrapped">
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="srl-btn" onclick="closeSrnModal('srnDispModal')">Cancel</button>
                <button type="submit" class="srl-btn srl-btn-primary">Confirm Action</button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    var URL_LIST   = "<?php echo site_url('Dispatch/sales_return_list'); ?>";
    var URL_REC    = "<?php echo site_url('Dispatch/sales_return_update_receipt'); ?>";
    var URL_CN     = "<?php echo site_url('Dispatch/sales_return_issue_cn'); ?>";
    var URL_REF    = "<?php echo site_url('Dispatch/sales_return_record_refund'); ?>";
    var URL_REPL   = "<?php echo site_url('Dispatch/sales_return_create_replacement'); ?>";
    var URL_DISP   = "<?php echo site_url('Dispatch/sales_return_disposition'); ?>";
    var URL_DEL    = "<?php echo site_url('Dispatch/sales_return_delete'); ?>";
    window._srnActiveTab = 'returns';

    window.switchSrnTab = function(tab) {
        window._srnActiveTab = tab;
        document.querySelectorAll('.srl-tab').forEach(function(b){ b.classList.toggle('active', b.getAttribute('data-tab') === tab); });
        var p1 = document.getElementById('srn_panel_returns');
        var p2 = document.getElementById('srn_panel_quarantine');
        if (p1) p1.style.display = (tab === 'returns') ? '' : 'none';
        if (p2) p2.style.display = (tab === 'quarantine') ? '' : 'none';
    };

    window.reloadSalesReturns = function() {
        var qs = $('#srnFilterForm').serialize() + '&search1=1';
        $('#srnReportContainer').css('opacity', '0.5');
        $.post(URL_LIST, qs, function(html){
            $('#srnReportContainer').html(html).css('opacity', '1');
            switchSrnTab(window._srnActiveTab || 'returns');
        });
        return false;
    };

    window.closeSrnModal = function(id) { document.getElementById(id).style.display = 'none'; };

    window.openSrnReceiptModal = function(srnId, srnNo, curStatus, retQty, veh, tr) {
        document.getElementById('rec_srn_id').value = srnId;
        document.getElementById('recModalInfo').innerHTML = '<strong>SRN:</strong> ' + srnNo + ' &bull; <strong>Expected Return Wt:</strong> ' + retQty + ' Kg';
        document.getElementById('rec_mat_status').value = (curStatus === 'At Customer End') ? 'Received at Factory' : curStatus;
        document.getElementById('rec_veh').value = veh || '';
        document.getElementById('rec_tr').value = tr || '';
        document.getElementById('rec_wt').value = retQty;
        toggleRecModalFlds();
        document.getElementById('srnReceiptModal').style.display = 'flex';
    };
    window.toggleRecModalFlds = function() {
        var isRec = (document.getElementById('rec_mat_status').value === 'Received at Factory');
        document.querySelectorAll('.rec-only-fld').forEach(function(el){ el.style.display = isRec ? '' : 'none'; });
    };
    window.submitSrnReceipt = function(e) {
        e.preventDefault();
        $.post(URL_REC, $('#srnReceiptForm').serialize(), function(res){
            if (res && res.status === 'success') { closeSrnModal('srnReceiptModal'); alert(res.message); reloadSalesReturns(); }
            else alert((res && res.message) ? res.message : 'Update failed.');
        }, 'json');
        return false;
    };

    window.issueSrnCreditNote = function(srnId, srnNo, amt) {
        if (!confirm('Issue Sales Return Credit Note for ' + srnNo + ' (₹' + amt + ')?\nThis will post a Credit Note Voucher to Accounts & credit the Customer Ledger.')) return;
        $.post(URL_CN, { srn_id: srnId }, function(res){
            alert((res && res.message) ? res.message : 'Done');
            reloadSalesReturns();
        }, 'json');
    };

    window.openSrnRefundModal = function(srnId, srnNo, custName, grandAmt) {
        document.getElementById('ref_srn_id').value = srnId;
        document.getElementById('ref_amt').value = grandAmt;
        document.getElementById('refModalInfo').innerHTML = '<strong>SRN:</strong> ' + srnNo + ' &bull; <strong>Customer:</strong> ' + custName + '<br><strong>Refundable Return Value:</strong> ₹' + parseFloat(grandAmt).toFixed(2);
        document.getElementById('srnRefundModal').style.display = 'flex';
    };
    window.submitSrnRefund = function(e) {
        e.preventDefault();
        $.post(URL_REF, $('#srnRefundForm').serialize(), function(res){
            if (res && res.status === 'success') { closeSrnModal('srnRefundModal'); alert(res.message); reloadSalesReturns(); }
            else alert((res && res.message) ? res.message : 'Refund failed.');
        }, 'json');
        return false;
    };

    window.createSrnReplacement = function(srnId, srnNo) {
        if (!confirm('Create an URGENT Replacement Order for ' + srnNo + '?\nIt will appear immediately at the top of Production Plan & Dispatch Queue.')) return;
        $.post(URL_REPL, { srn_id: srnId }, function(res){
            alert((res && res.message) ? res.message : 'Done');
            reloadSalesReturns();
        }, 'json');
    };

    window.openSrnDispModal = function(itemId, prodLbl, defectTxt, remQty) {
        document.getElementById('disp_item_id').value = itemId;
        document.getElementById('disp_qty').value = remQty;
        document.getElementById('disp_qty').max = remQty;
        document.getElementById('dispModalInfo').innerHTML = '<strong>Item:</strong> ' + prodLbl + '<br><strong>Reported Kami / Defect:</strong> <span style="color:#dc2626;font-weight:700;">' + defectTxt + '</span><br><strong>Quarantine Qty Pending Action:</strong> ' + remQty + ' Kg';
        document.getElementById('disp_action').value = 'restock';
        toggleDispFlds();
        document.getElementById('srnDispModal').style.display = 'flex';
    };
    window.toggleDispFlds = function() {
        var act = document.getElementById('disp_action').value;
        document.querySelectorAll('.disp-rework-fld').forEach(function(el){ el.style.display = (act === 'rework') ? '' : 'none'; });
        document.querySelectorAll('.disp-scrap-fld').forEach(function(el){ el.style.display = (act === 'scrap') ? '' : 'none'; });
    };
    window.submitSrnDisposition = function(e) {
        e.preventDefault();
        $.post(URL_DISP, $('#srnDispForm').serialize(), function(res){
            if (res && res.status === 'success') { closeSrnModal('srnDispModal'); alert(res.message); reloadSalesReturns(); }
            else alert((res && res.message) ? res.message : 'Action failed.');
        }, 'json');
        return false;
    };

    window.deleteSalesReturn = function(id, srnNo) {
        if (!confirm('Delete Sales Return ' + srnNo + '? Linked Credit Note / Refund vouchers will also be removed.')) return;
        $.post(URL_DEL, { id: id }, function(res){
            alert((res && res.message) ? res.message : 'Done');
            reloadSalesReturns();
        }, 'json');
    };
})();
</script>
