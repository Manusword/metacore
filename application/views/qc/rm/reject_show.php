<style>
.rmrej-wrap { padding: 14px 16px 36px; }
.rmrej-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmrej-title { font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 10px; }
.rmrej-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.rmrej-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface, #fff); color: var(--erp-text-strong, #1e293b);
}
.rmrej-btn:hover { border-color: #e37209; color: #e37209; }
.rmrej-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.rmrej-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }

.rmrej-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; margin-bottom: 14px; }
.rmrej-kpi {
    padding: 12px 15px; border-radius: 11px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmrej-kpi .k { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rmrej-kpi .v { font-size: 21px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 3px; }
.rmrej-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.rmrej-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.rmrej-inp {
    width: 100%; height: 34px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}
.rmrej-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 3px; }

.rmrej-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.rmrej-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 9px 8px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.rmrej-tbl td { padding: 8px; border-bottom: 1px solid var(--erp-border, #e2e8f0); color: var(--erp-text-strong, #0f172a); vertical-align: middle; }
.rmrej-badge { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; }
.rmrej-b-pend { background: rgba(220,38,38,0.14); color: #b91c1c; }
.rmrej-b-ret  { background: rgba(22,163,74,0.14); color: #15803d; }
.rmrej-b-dev  { background: rgba(217,119,6,0.16); color: #b45309; }
html[data-theme="dark"] .rmrej-b-pend { color: #f87171; }
html[data-theme="dark"] .rmrej-b-ret  { color: #4ade80; }
html[data-theme="dark"] .rmrej-b-dev  { color: #fbbf24; }

.rmrej-modal-bg {
    display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.62); z-index: 9999;
    align-items: center; justify-content: center; padding: 16px;
}
.rmrej-modal-box {
    width: 100%; max-width: 480px; border-radius: 13px; padding: 18px 20px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    box-shadow: 0 20px 45px rgba(0,0,0,0.28);
}
</style>

<div class="main-content rmrej-wrap">
    <div class="rmrej-top">
        <div>
            <h2 class="rmrej-title">
                <i class="i-Remove-Basket" style="color:#dc2626;"></i>
                Rejected Raw Material (RM) &amp; Supplier Return Register
            </h2>
            <p class="rmrej-sub">Coils rejected at Incoming RM QC (or later failed from Deviation) are held out of Store Stock and tracked here for Supplier Return Challan &amp; Debit Note.</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <button type="button" class="rmrej-btn rmrej-btn-primary" onclick="showPage('Qc/rm_qc_add')">+ Incoming RM QC</button>
            <button type="button" class="rmrej-btn" onclick="showPage('Qc/rm_qc_list')">RM QC Report</button>
            <button type="button" class="rmrej-btn" onclick="showPage('Welcome/returns_dashboard')" style="border-color:#e37209;color:#e37209;">Returns Dashboard</button>
        </div>
    </div>

    <div class="rmrej-card">
        <form id="rmRejFilterForm" onsubmit="return loadRmRejectReport();">
            <div class="row align-items-end" style="row-gap:8px;">
                <div class="col-md-3">
                    <label class="rmrej-lbl">Supplier</label>
                    <select name="supplier_id" class="rmrej-inp">
                        <option value="0">All Suppliers</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo intval($s['id']); ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="rmrej-lbl">Return Status</label>
                    <select name="return_status" class="rmrej-inp">
                        <option value="All">All Rejected RM</option>
                        <option value="Pending Return">Pending Return (At Factory)</option>
                        <option value="In Transit">In Transit to Supplier</option>
                        <option value="Returned">Returned to Supplier</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="rmrej-lbl">Search (Coil / Invoice / QC No / Heat / Reason)</label>
                    <input type="text" name="q" class="rmrej-inp" placeholder="Type to search...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="rmrej-btn rmrej-btn-primary" style="width:100%;justify-content:center;height:34px;">Filter</button>
                </div>
            </div>
        </form>
    </div>

    <div id="rmRejContainer">
        <?php $this->load->view('qc/rm/reject_table', array('rows' => $rows)); ?>
    </div>
</div>

<!-- Material Return & Debit Note Modal -->
<div class="rmrej-modal-bg" id="rmReturnModal">
    <div class="rmrej-modal-box" style="max-width:560px;max-height:92vh;overflow-y:auto;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">Supplier Material Return &amp; Debit Note</h4>
            <button type="button" onclick="closeRmReturnModal()" style="border:none;background:none;font-size:20px;cursor:pointer;color:var(--erp-text-muted,#64748b);">&times;</button>
        </div>
        <div id="rmRetInfo" style="font-size:12px;padding:9px 11px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);border:1px solid var(--erp-border,#e2e8f0);margin-bottom:12px;color:var(--erp-text-strong,#0f172a);"></div>
        <form id="rmReturnForm" onsubmit="return submitRmReturn(event);">
            <input type="hidden" name="coil_id" id="ret_coil_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-6">
                    <label class="rmrej-lbl">Material Dispatch Status *</label>
                    <select name="return_status" id="ret_status" class="rmrej-inp">
                        <option value="Returned">Returned (Delivered to Supplier)</option>
                        <option value="In Transit">In Transit (Dispatched, Ack Pending)</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Return Date *</label>
                    <input type="date" name="return_date" id="ret_date" class="rmrej-inp" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Return Challan / RGP No. *</label>
                    <input type="text" name="return_challan_no" id="ret_challan" class="rmrej-inp" placeholder="e.g. RGP-2026-014" required>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Vehicle No.</label>
                    <input type="text" name="return_vehicle_no" id="ret_veh" class="rmrej-inp" placeholder="e.g. HR55AB1234">
                </div>

                <div class="col-6">
                    <label class="rmrej-lbl">Supplier Settlement Type *</label>
                    <select name="supplier_resolution" id="ret_resolution" class="rmrej-inp" onchange="toggleRmRetOptions()">
                        <option value="Debit Note / Adjust Payable">Debit Note / Adjust Payable</option>
                        <option value="Refund from Supplier">Refund from Supplier (Already Paid)</option>
                        <option value="Replacement from Supplier">Replacement Material from Supplier</option>
                    </select>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Invoice Payment Status *</label>
                    <select name="supplier_payment_status" id="ret_pay_status" class="rmrej-inp">
                        <option value="Unpaid">Unpaid (Payable Open)</option>
                        <option value="Partial Paid">Partial Paid</option>
                        <option value="Paid">Paid (Payment Already Done)</option>
                    </select>
                </div>

                <div class="col-6" id="wrap_ret_dn_no">
                    <label class="rmrej-lbl">Debit Note No. (Blank = Auto)</label>
                    <input type="text" name="debit_note_no" id="ret_dn" class="rmrej-inp" placeholder="Auto (DN-YYYYMM-001)">
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Return Remarks</label>
                    <input type="text" name="return_remarks" id="ret_rem" class="rmrej-inp" placeholder="Transporter / supplier note">
                </div>

                <div class="col-12" id="wrap_post_dn">
                    <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;padding:7px 10px;border-radius:7px;background:rgba(22,163,74,0.08);border:1px solid rgba(22,163,74,0.28);color:var(--erp-text-strong,#0f172a);">
                        <input type="checkbox" name="post_debit_note" id="ret_post_dn" value="1" checked style="width:15px;height:15px;accent-color:#16a34a;">
                        <span>Post / Update Debit Note Voucher in Accounts (Dr Supplier Ledger, Cr Purchase A/c incl. GST)</span>
                    </label>
                </div>
                <div class="col-12" id="wrap_reopen_po" style="display:none;">
                    <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;padding:7px 10px;border-radius:7px;background:rgba(37,99,235,0.08);border:1px solid rgba(37,99,235,0.28);color:var(--erp-text-strong,#0f172a);">
                        <input type="checkbox" name="reopen_po_qty" id="ret_reopen_po" value="1" style="width:15px;height:15px;accent-color:#2563eb;">
                        <span>Re-open PO Pending Qty (subtract returned weight from PO Received so Replacement stays tracked in PO Status)</span>
                    </label>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="rmrej-btn" onclick="closeRmReturnModal()">Cancel</button>
                <button type="submit" class="rmrej-btn rmrej-btn-green" id="rmRetSaveBtn">Save Material Return</button>
            </div>
        </form>
    </div>
</div>

<!-- Supplier Refund Received Modal -->
<div class="rmrej-modal-bg" id="rmRefundModal">
    <div class="rmrej-modal-box" style="max-width:460px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">Record Supplier Refund Received</h4>
            <button type="button" onclick="closeRmRefundModal()" style="border:none;background:none;font-size:20px;cursor:pointer;color:var(--erp-text-muted,#64748b);">&times;</button>
        </div>
        <div id="rmRefInfo" style="font-size:12px;padding:8px 10px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);margin-bottom:12px;color:var(--erp-text-strong,#0f172a);"></div>
        <form id="rmRefundForm" onsubmit="return submitRmRefund(event);">
            <input type="hidden" name="coil_id" id="ref_coil_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-6">
                    <label class="rmrej-lbl">Refund Amount (₹) *</label>
                    <input type="number" step="0.01" min="0.01" name="supplier_refund_amt" id="ref_amt" class="rmrej-inp" required>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Refund Date *</label>
                    <input type="date" name="supplier_refund_date" id="ref_date" class="rmrej-inp" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Received Into (Bank / Cash) *</label>
                    <select name="bank_ledger_id" id="ref_bank" class="rmrej-inp" required>
                        <?php foreach ($cash_bank_ledgers as $bl): ?>
                            <option value="<?php echo intval($bl['id']); ?>"><?php echo htmlspecialchars($bl['name'] . ' (' . $bl['group_name'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Payment Mode</label>
                    <select name="supplier_refund_mode" id="ref_mode" class="rmrej-inp">
                        <option value="NEFT / RTGS">NEFT / RTGS</option>
                        <option value="UPI">UPI</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Cash">Cash</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="rmrej-lbl">UTR / Cheque / Ref No.</label>
                    <input type="text" name="supplier_refund_ref" id="ref_no" class="rmrej-inp" placeholder="e.g. UTR40928374">
                </div>
            </div>
            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:8px;">
                Posts Accounts <strong>Receipt Voucher</strong>: Dr Cash/Bank, Cr Supplier Ledger.
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:12px;">
                <button type="button" class="rmrej-btn" onclick="closeRmRefundModal()">Cancel</button>
                <button type="submit" class="rmrej-btn rmrej-btn-green" id="rmRefSaveBtn">Post Refund Receipt</button>
            </div>
        </form>
    </div>
</div>

<!-- Replacement Material Received Modal -->
<div class="rmrej-modal-bg" id="rmReplaceModal">
    <div class="rmrej-modal-box" style="max-width:440px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">Mark Replacement Material Received</h4>
            <button type="button" onclick="closeRmReplaceModal()" style="border:none;background:none;font-size:20px;cursor:pointer;color:var(--erp-text-muted,#64748b);">&times;</button>
        </div>
        <div id="rmRepInfo" style="font-size:12px;padding:8px 10px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);margin-bottom:12px;color:var(--erp-text-strong,#0f172a);"></div>
        <form id="rmReplaceForm" onsubmit="return submitRmReplace(event);">
            <input type="hidden" name="coil_id" id="rep_coil_id" value="0">
            <div class="row" style="row-gap:10px;">
                <div class="col-6">
                    <label class="rmrej-lbl">Received Date *</label>
                    <input type="date" name="replacement_date" id="rep_date" class="rmrej-inp" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-6">
                    <label class="rmrej-lbl">Replacement Inv / Challan / GP *</label>
                    <input type="text" name="replacement_ref" id="rep_ref" class="rmrej-inp" placeholder="e.g. Inv #0188 / GP-42" required>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="rmrej-btn" onclick="closeRmReplaceModal()">Cancel</button>
                <button type="submit" class="rmrej-btn rmrej-btn-green" id="rmRepSaveBtn">Confirm Replacement Received</button>
            </div>
        </form>
    </div>
</div>

<script>
(function(){
    var URL_REJ_LIST = "<?php echo site_url('Qc/rm_reject_list'); ?>";
    var URL_RETURN   = "<?php echo site_url('Qc/rm_mark_return'); ?>";
    var URL_REFUND   = "<?php echo site_url('Qc/rm_record_supplier_refund'); ?>";
    var URL_REPLACE  = "<?php echo site_url('Qc/rm_mark_replacement_received'); ?>";

    window.loadRmRejectReport = function() {
        var qs = $('#rmRejFilterForm').serialize() + '&search1=1';
        $('#rmRejContainer').css('opacity', '0.5');
        $.post(URL_REJ_LIST, qs, function(html){
            $('#rmRejContainer').html(html).css('opacity', '1');
        });
        return false;
    };

    window.toggleRmRetOptions = function() {
        var res = document.getElementById('ret_resolution').value;
        var isRep = (res === 'Replacement from Supplier');
        document.getElementById('wrap_post_dn').style.display   = isRep ? 'none' : '';
        document.getElementById('wrap_ret_dn_no').style.display = isRep ? 'none' : '';
        document.getElementById('wrap_reopen_po').style.display = isRep ? '' : 'none';
        if (isRep) {
            document.getElementById('ret_post_dn').checked = false;
        }
    };

    window.openRmReturnModal = function(d) {
        document.getElementById('ret_coil_id').value = d.id;
        var payBadge = (parseFloat(d.supplier_payable || 0) > 1)
            ? ('<span style="color:#d97706;font-weight:800;">Payable Open: ₹' + parseFloat(d.supplier_payable).toLocaleString('en-IN', {minimumFractionDigits:2}) + '</span>')
            : ('<span style="color:#16a34a;font-weight:800;">Supplier Ledger Paid / Advance (₹' + Math.abs(parseFloat(d.supplier_payable || 0)).toLocaleString('en-IN', {minimumFractionDigits:2}) + ')</span>');
        document.getElementById('rmRetInfo').innerHTML =
            '<strong>Supplier:</strong> ' + d.supplier_name + ' &bull; ' + payBadge +
            '<br><strong>Rejected Coil:</strong> ' + d.label +
            '<br><strong>Debit Value:</strong> ₹' + parseFloat(d.taxable || 0).toLocaleString('en-IN', {minimumFractionDigits:2}) +
            ' + GST (' + parseFloat(d.gst_per || 0) + '%: ₹' + parseFloat(d.gst_amt || 0).toLocaleString('en-IN', {minimumFractionDigits:2}) + ')' +
            ' = <strong style="color:#dc2626;">₹' + parseFloat(d.total || 0).toLocaleString('en-IN', {minimumFractionDigits:2}) + '</strong>';

        document.getElementById('ret_status').value     = (d.return_status === 'In Transit') ? 'In Transit' : 'Returned';
        document.getElementById('ret_date').value       = d.return_date || '<?php echo date('Y-m-d'); ?>';
        document.getElementById('ret_challan').value    = d.return_challan_no || '';
        document.getElementById('ret_dn').value         = d.debit_note_no || '';
        document.getElementById('ret_veh').value        = d.return_vehicle_no || '';
        document.getElementById('ret_rem').value        = d.return_remarks || '';
        document.getElementById('ret_resolution').value = d.supplier_resolution || (parseFloat(d.supplier_payable || 0) <= 1 ? 'Refund from Supplier' : 'Debit Note / Adjust Payable');
        document.getElementById('ret_pay_status').value = d.supplier_payment_status || (parseFloat(d.supplier_payable || 0) <= 1 ? 'Paid' : 'Unpaid');
        document.getElementById('ret_post_dn').checked  = (document.getElementById('ret_resolution').value !== 'Replacement from Supplier');
        document.getElementById('ret_reopen_po').checked = (parseInt(d.po_reopened || 0) === 1);
        document.getElementById('ret_reopen_po').disabled = (parseInt(d.po_reopened || 0) === 1);
        toggleRmRetOptions();
        document.getElementById('rmReturnModal').style.display = 'flex';
    };

    window.closeRmReturnModal = function() {
        document.getElementById('rmReturnModal').style.display = 'none';
    };

    window.submitRmReturn = function(e) {
        e.preventDefault();
        var btn = document.getElementById('rmRetSaveBtn');
        btn.disabled = true;
        $.post(URL_RETURN, $('#rmReturnForm').serialize(), function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                closeRmReturnModal();
                alert(res.message);
                loadRmRejectReport();
            } else {
                alert((res && res.message) ? res.message : 'Unable to save return.');
            }
        }, 'json');
        return false;
    };

    window.openRmRefundModal = function(coilId, label, supName, amt) {
        document.getElementById('ref_coil_id').value = coilId;
        document.getElementById('ref_amt').value     = parseFloat(amt || 0).toFixed(2);
        document.getElementById('rmRefInfo').innerHTML = '<strong>Supplier:</strong> ' + supName + '<br><strong>Coil:</strong> ' + label;
        document.getElementById('rmRefundModal').style.display = 'flex';
    };
    window.closeRmRefundModal = function() { document.getElementById('rmRefundModal').style.display = 'none'; };
    window.submitRmRefund = function(e) {
        e.preventDefault();
        var btn = document.getElementById('rmRefSaveBtn');
        btn.disabled = true;
        $.post(URL_REFUND, $('#rmRefundForm').serialize(), function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                closeRmRefundModal();
                alert(res.message);
                loadRmRejectReport();
            } else {
                alert((res && res.message) ? res.message : 'Unable to record refund.');
            }
        }, 'json');
        return false;
    };

    window.openRmReplaceModal = function(coilId, label, supName) {
        document.getElementById('rep_coil_id').value = coilId;
        document.getElementById('rep_ref').value     = '';
        document.getElementById('rmRepInfo').innerHTML = '<strong>Supplier:</strong> ' + supName + '<br><strong>Coil:</strong> ' + label;
        document.getElementById('rmReplaceModal').style.display = 'flex';
    };
    window.closeRmReplaceModal = function() { document.getElementById('rmReplaceModal').style.display = 'none'; };
    window.submitRmReplace = function(e) {
        e.preventDefault();
        var btn = document.getElementById('rmRepSaveBtn');
        btn.disabled = true;
        $.post(URL_REPLACE, $('#rmReplaceForm').serialize(), function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                closeRmReplaceModal();
                alert(res.message);
                loadRmRejectReport();
            } else {
                alert((res && res.message) ? res.message : 'Unable to mark replacement received.');
            }
        }, 'json');
        return false;
    };
})();
</script>
