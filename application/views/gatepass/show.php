<style>
.gpr-wrap { padding: 14px 16px 38px; color: var(--erp-text, #1e293b); }
.gpr-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.gpr-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 9px; }
.gpr-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.gpr-btn {
    display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.gpr-btn:hover { border-color: #e37209; color: #e37209; }
.gpr-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.gpr-btn-blue    { background: #2563eb; border-color: #2563eb; color: #fff !important; }
.gpr-btn-green   { background: #16a34a; border-color: #16a34a; color: #fff !important; }
.gpr-btn-red     { background: #dc2626; border-color: #dc2626; color: #fff !important; }

.gpr-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; margin-bottom: 14px; }
.gpr-kpi {
    padding: 12px 15px; border-radius: 11px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.gpr-kpi .k { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.gpr-kpi .v { font-size: 21px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 3px; }
.gpr-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.gpr-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.gpr-lbl { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 3px; }
.gpr-inp {
    width: 100%; height: 34px; padding: 4px 9px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}

.gpr-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.gpr-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 9px 8px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.gpr-tbl td { padding: 8px; border-bottom: 1px solid var(--erp-border, #e2e8f0); color: var(--erp-text-strong, #0f172a); vertical-align: top; }
.gpr-badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 800; white-space: nowrap; }
.gpr-b-rgp  { background: rgba(227,114,9,0.16); color: #c25e00; }
.gpr-b-nrgp { background: rgba(37,99,235,0.15); color: #1d4ed8; }
.gpr-b-out  { background: rgba(217,119,6,0.16); color: #b45309; }
.gpr-b-over { background: rgba(220,38,38,0.16); color: #b91c1c; }
.gpr-b-ret  { background: rgba(22,163,74,0.15); color: #15803d; }
.gpr-b-canc { background: rgba(100,116,139,0.18); color: #475569; }
html[data-theme="dark"] .gpr-b-rgp  { color: #fdba74; }
html[data-theme="dark"] .gpr-b-nrgp { color: #93c5fd; }
html[data-theme="dark"] .gpr-b-out  { color: #fde68a; }
html[data-theme="dark"] .gpr-b-over { color: #fca5a5; }
html[data-theme="dark"] .gpr-b-ret  { color: #86efac; }

.gpr-modal-bg {
    display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.65); z-index: 9999;
    align-items: center; justify-content: center; padding: 14px;
}
.gpr-modal-box {
    width: 100%; max-width: 720px; max-height: 92vh; overflow-y: auto; border-radius: 13px; padding: 18px 20px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    box-shadow: 0 22px 50px rgba(0,0,0,0.32);
}
</style>

<div class="main-content gpr-wrap">
    <div class="gpr-top">
        <div>
            <h2 class="gpr-title">
                <i class="i-Receipt-4" style="color:#e37209;"></i>
                RGP &amp; NRGP Gate Pass Register &amp; Return Tracker
            </h2>
            <p class="gpr-sub">Track Returnable (RGP) items sent for Repair / Calibration / Job Work, Non-Returnable (NRGP) dispatches, Parts Changed, Warranty &amp; Linked Repair Invoices</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:7px;">
            <button type="button" class="gpr-btn gpr-btn-primary" onclick="showPage('Gatepass/add')">+ New RGP (Returnable)</button>
            <button type="button" class="gpr-btn gpr-btn-blue" onclick="showPage('Gatepass/nrgp_add')">+ New NRGP (Non-Returnable)</button>
            <button type="button" class="gpr-btn" onclick="showPage('Welcome/returns_dashboard')" style="border-color:#e37209;color:#e37209;">Returns Dashboard</button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="gpr-card">
        <form id="gpFilterForm" onsubmit="return reloadGatepassList();">
            <div class="row align-items-end" style="row-gap:8px;">
                <div class="col-md-2 col-6">
                    <label class="gpr-lbl">Pass Type</label>
                    <select name="pass_type" class="gpr-inp">
                        <option value="">All (RGP + NRGP)</option>
                        <option value="RGP">RGP (Returnable)</option>
                        <option value="NRGP">NRGP (Non-Returnable)</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gpr-lbl">Return Status</label>
                    <select name="return_status" class="gpr-inp">
                        <option value="All">All Statuses</option>
                        <option value="Open RGP">Open RGP (Outside Factory)</option>
                        <option value="Overdue">Overdue RGP Only</option>
                        <option value="Due Today">Due Today RGP Only</option>
                        <option value="Incomplete">&#9888; Incomplete Details (Veh / Req / EWB)</option>
                        <option value="Out - Pending Return">Out - Pending Return</option>
                        <option value="Partial Returned">Partial Returned</option>
                        <option value="Returned">Returned ✓</option>
                        <option value="Not Applicable">NRGP (Non-Returnable)</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gpr-lbl">Party Type</label>
                    <select name="party_type" class="gpr-inp">
                        <option value="All">All Parties</option>
                        <option value="Supplier">Supplier</option>
                        <option value="Customer">Customer</option>
                        <option value="Vendor / Other">Vendor / Other</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gpr-lbl">Machine</label>
                    <select name="machine_id" class="gpr-inp">
                        <option value="0">All Machines</option>
                        <?php foreach ($machines as $m): ?>
                            <option value="<?php echo intval($m['mc_id']); ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-8">
                    <label class="gpr-lbl">Search (Pass / Party / Item / Inv / Parts)</label>
                    <input type="text" name="q" class="gpr-inp" placeholder="Type to search...">
                </div>
                <div class="col-md-1 col-4">
                    <button type="submit" class="gpr-btn gpr-btn-primary" style="width:100%;justify-content:center;height:34px;">Go</button>
                </div>
            </div>
        </form>
    </div>

    <div id="gpListContainer">
        <?php $this->load->view('gatepass/show_table', array('rows' => $rows, 'summary' => $summary)); ?>
    </div>
</div>

<!-- RECEIVE RGP RETURN MODAL -->
<div class="gpr-modal-bg" id="gpReturnModal">
    <div class="gpr-modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15.5px;font-weight:900;color:var(--erp-text-strong,#0f172a);">Receive RGP Material Return (Work Done, Parts Changed &amp; Invoice)</h4>
            <button type="button" onclick="closeGpReturnModal()" style="border:none;background:none;font-size:22px;cursor:pointer;color:var(--erp-text-muted);">&times;</button>
        </div>
        <div id="gpRetHeaderBox" style="font-size:12px;padding:9px 11px;border-radius:8px;background:var(--erp-surface-2,#f8fafc);border:1px solid var(--erp-border,#e2e8f0);margin-bottom:12px;"></div>

        <form id="gpReceiveForm" onsubmit="return submitGpReturn(event);">
            <input type="hidden" name="gate_pass_id" id="ret_gp_id" value="0">

            <div style="margin-bottom:12px;">
                <label class="gpr-lbl">1. Pending RGP Items — Enter Qty Returning Now *</label>
                <div style="overflow-x:auto;border:1px solid var(--erp-border,#e2e8f0);border-radius:8px;">
                    <table class="gpr-tbl" style="font-size:11.5px;">
                        <thead>
                            <tr><th>Item &amp; Fault</th><th>Out Qty</th><th>Prev Ret</th><th>Pending</th><th style="width:110px;">Return Now *</th></tr>
                        </thead>
                        <tbody id="gpRetItemsBody"></tbody>
                    </table>
                </div>
            </div>

            <div class="row" style="row-gap:10px;">
                <div class="col-md-3 col-6">
                    <label class="gpr-lbl">Return Date *</label>
                    <input type="date" name="return_date" id="gpr_ret_date" class="gpr-inp" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-3 col-6">
                    <label class="gpr-lbl">Inward Gate Pass No.</label>
                    <input type="text" name="inward_gate_no" id="gpr_in_gp" class="gpr-inp" placeholder="IGP-001">
                </div>
                <div class="col-md-3 col-6">
                    <label class="gpr-lbl">Return Vehicle No.</label>
                    <input type="text" name="vehicle_no" id="gpr_ret_veh" class="gpr-inp" placeholder="Vehicle No.">
                </div>
                <div class="col-md-3 col-6">
                    <label class="gpr-lbl">Received By</label>
                    <input type="text" name="received_by" id="gpr_rec_by" class="gpr-inp" placeholder="Store / Maint.">
                </div>

                <div class="col-md-4 col-12">
                    <label class="gpr-lbl">Condition on Return *</label>
                    <select name="return_condition" id="gpr_cond" class="gpr-inp">
                        <option value="Repaired & Working OK">Repaired &amp; Working OK</option>
                        <option value="Part Replaced & OK">Part Replaced &amp; Working OK</option>
                        <option value="Calibrated OK">Calibrated / Tested OK</option>
                        <option value="New Replacement (Warranty)">New Replacement (Under Warranty)</option>
                        <option value="Returned Unrepaired / As-Is">Returned Unrepaired / As-Is</option>
                        <option value="Condemned / Scrap">Condemned / Scrap</option>
                    </select>
                </div>
                <div class="col-md-4 col-12">
                    <label class="gpr-lbl">Kya Work Hokar Aaya (Actual Work Done)</label>
                    <input type="text" name="actual_work_done" id="gpr_work_done" class="gpr-inp" placeholder="e.g. Copper rewinding & balancing done">
                </div>
                <div class="col-md-4 col-12">
                    <label class="gpr-lbl">Kya-Kya Part Change Hua (Parts Changed)</label>
                    <input type="text" name="parts_changed" id="gpr_parts_chg" class="gpr-inp" placeholder="e.g. 6208 Bearing x2, Oil Seal">
                </div>

                <!-- Invoice vs Direct Warranty Return -->
                <div class="col-12">
                    <div style="padding:10px 12px;border-radius:9px;background:var(--erp-surface-2,#f8fafc);border:1px solid var(--erp-border-strong,#cbd5e1);">
                        <div class="row align-items-end" style="row-gap:9px;">
                            <div class="col-md-5">
                                <label class="gpr-lbl">Repair / Service Invoice Aaya Hai?</label>
                                <select name="billing_type" id="gpr_billing_type" class="gpr-inp" onchange="toggleGpInvoiceFields()">
                                    <option value="Direct / No Invoice">No — Direct Return (Warranty / Free / Calibration)</option>
                                    <option value="With Repair Invoice">Yes — Return With Repair / Service Invoice</option>
                                </select>
                            </div>
                            <div class="col-md-7" id="gpr_no_inv_wrap">
                                <label class="gpr-lbl">Direct Return Reason (Bina Invoice)</label>
                                <select name="no_invoice_reason" id="gpr_no_inv_reason" class="gpr-inp">
                                    <option value="Under Warranty / Guarantee">Under Warranty / Guarantee (Free)</option>
                                    <option value="Free Re-work / FOC">Free Re-work / FOC</option>
                                    <option value="Calibration / Testing Only">Calibration / Sample Return</option>
                                    <option value="Returned Unrepaired / As-Is">Returned Unrepaired / As-Is</option>
                                    <option value="Returnable Spools / Packaging">Returnable Spools / Drums</option>
                                </select>
                            </div>
                        </div>

                        <div id="gpr_inv_wrap" style="display:none;margin-top:10px;padding-top:10px;border-top:1px dashed var(--erp-border-strong,#cbd5e1);">
                            <div class="row align-items-end" style="row-gap:8px;">
                                <div class="col-md-12">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:3px;">
                                        <label class="gpr-lbl" style="margin:0;">Link Existing Purchase Invoice (Auto-fills No., Date &amp; Amt)</label>
                                        <a href="<?php echo base_url('index.php/Welcome/home?Po/add_invoice'); ?>" target="_blank" style="font-size:11px;font-weight:800;color:#e37209;text-decoration:none;">+ Enter New Purchase Invoice &nearr;</a>
                                    </div>
                                    <select name="linked_invoice_id" id="gpr_linked_inv" class="gpr-inp" onchange="onLinkedInvSelect(this.value)">
                                        <option value="0">-- Or type Invoice No. &amp; Date manually below --</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="gpr-lbl">Repair Invoice No. *</label>
                                    <input type="text" name="invoice_no" id="gpr_inv_no" class="gpr-inp" placeholder="e.g. INV/26-27/045">
                                </div>
                                <div class="col-md-4">
                                    <label class="gpr-lbl">Invoice Date *</label>
                                    <input type="date" name="invoice_date" id="gpr_inv_date" class="gpr-inp" value="<?php echo date('Y-m-d'); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="gpr-lbl">Repair Invoice Amount (₹)</label>
                                    <input type="number" step="0.01" min="0" name="invoice_amount" id="gpr_inv_amt" class="gpr-inp" placeholder="0.00">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-12" id="gpr_sync_bd_wrap" style="display:none;">
                    <label style="display:flex;align-items:center;gap:7px;font-size:12px;font-weight:700;cursor:pointer;padding:6px 10px;border-radius:7px;background:rgba(227,114,9,0.09);border:1px solid rgba(227,114,9,0.3);">
                        <input type="checkbox" name="sync_to_breakdown" id="gpr_sync_bd" value="1" checked style="width:15px;height:15px;accent-color:#e37209;">
                        <span id="gpr_sync_bd_lbl">Also append repair work &amp; parts changed into linked Machine Breakdown record</span>
                    </label>
                </div>

                <div class="col-12">
                    <label class="gpr-lbl">Return Remarks</label>
                    <input type="text" name="remarks" id="gpr_ret_rem" class="gpr-inp" placeholder="Trial run OK / installed back on machine...">
                </div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                <button type="button" class="gpr-btn" onclick="closeGpReturnModal()">Cancel</button>
                <button type="submit" class="gpr-btn gpr-btn-green" id="gprSaveRetBtn">Confirm RGP Return Received</button>
            </div>
        </form>
    </div>
</div>

<!-- NEXT RETURN DATE (RESCHEDULE) MODAL -->
<div class="gpr-modal-bg" id="gpRescheduleModal">
    <div class="gpr-modal-box" style="max-width:480px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15px;font-weight:900;color:var(--erp-text-strong,#0f172a);">📅 Update Next Expected Return Date</h4>
            <button type="button" onclick="closeGpRescheduleModal()" style="border:none;background:none;font-size:22px;cursor:pointer;color:var(--erp-text-muted);">&times;</button>
        </div>
        <div id="gpReschInfo" style="padding:8px 11px;border-radius:8px;background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.4);font-size:12px;margin-bottom:12px;"></div>
        <form id="gpRescheduleForm" onsubmit="return submitGpReschedule(event);">
            <input type="hidden" name="gate_pass_id" id="resch_gp_id" value="0">
            <div style="margin-bottom:10px;">
                <label class="gpr-lbl">Quick Pick Date</label>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <button type="button" class="gpr-btn" style="padding:3px 9px;font-size:11px;" onclick="pickReschQuick(1)">Tomorrow</button>
                    <button type="button" class="gpr-btn" style="padding:3px 9px;font-size:11px;" onclick="pickReschQuick(3)">+3 Days</button>
                    <button type="button" class="gpr-btn" style="padding:3px 9px;font-size:11px;border-color:#e37209;color:#e37209;" onclick="pickReschNextMonday()">Next Monday</button>
                    <button type="button" class="gpr-btn" style="padding:3px 9px;font-size:11px;" onclick="pickReschQuick(7)">+7 Days</button>
                </div>
            </div>
            <div style="margin-bottom:10px;">
                <label class="gpr-lbl">New Expected Return Date <span style="color:#dc2626;">*</span></label>
                <input type="date" name="new_return_date" id="resch_new_date" class="gpr-inp" required>
            </div>
            <div style="margin-bottom:12px;">
                <label class="gpr-lbl">Follow-up / Call Note</label>
                <input type="text" name="followup_note" id="resch_note" class="gpr-inp" placeholder="e.g. Called party, promised delivery on Next Monday">
            </div>
            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-bottom:12px;">
                🔔 Save karte hi naye date par <strong>Notification, Reminder, Calendar &amp; Telegram</strong> alert automatically set ho jayega.
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;">
                <button type="button" class="gpr-btn" onclick="closeGpRescheduleModal()">Cancel</button>
                <button type="submit" class="gpr-btn gpr-btn-primary" id="gpReschSaveBtn">Save Next Return Date</button>
            </div>
        </form>
    </div>
</div>

<!-- RETURN HISTORY MODAL -->
<div class="gpr-modal-bg" id="gpHistoryModal">
    <div class="gpr-modal-box">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;border-bottom:1px solid var(--erp-border,#e2e8f0);padding-bottom:8px;">
            <h4 style="margin:0;font-size:15px;font-weight:900;color:var(--erp-text-strong,#0f172a);">RGP Return Receipts &amp; Invoice Links</h4>
            <button type="button" onclick="document.getElementById('gpHistoryModal').style.display='none'" style="border:none;background:none;font-size:22px;cursor:pointer;color:var(--erp-text-muted);">&times;</button>
        </div>
        <div id="gpHistBody"></div>
    </div>
</div>
<?php $this->load->view('include/erp_mail_modal'); ?>
<?php $this->load->view('include/erp_media_proof_modal'); ?>

<script>
(function(){
    var URL_LIST   = "<?php echo site_url('Gatepass/list_all'); ?>";
    var URL_CTX    = "<?php echo site_url('Gatepass/get_return_context'); ?>";
    var URL_RECSAV = "<?php echo site_url('Gatepass/receive_return_save'); ?>";
    var URL_DELRET = "<?php echo site_url('Gatepass/delete_return_log'); ?>";
    var URL_CANCEL = "<?php echo site_url('Gatepass/cancel_pass'); ?>";
    var URL_RESCH  = "<?php echo site_url('Gatepass/update_return_date'); ?>";
    var CUR_INVS   = {};

    window.reloadGatepassList = function() {
        var qs = $('#gpFilterForm').serialize() + '&search1=1';
        $('#gpListContainer').css('opacity', '0.5');
        $.post(URL_LIST, qs, function(html){
            $('#gpListContainer').html(html).css('opacity', '1');
        });
        return false;
    };

    window.toggleGpInvoiceFields = function() {
        var bt = document.getElementById('gpr_billing_type').value;
        var isInv = (bt === 'With Repair Invoice');
        document.getElementById('gpr_inv_wrap').style.display    = isInv ? '' : 'none';
        document.getElementById('gpr_no_inv_wrap').style.display = isInv ? 'none' : '';
    };

    window.onLinkedInvSelect = function(invId) {
        var inv = CUR_INVS[String(invId)];
        if (!inv) return;
        document.getElementById('gpr_inv_no').value   = inv.invoice_no || '';
        document.getElementById('gpr_inv_date').value = inv.invoice_date || '';
        document.getElementById('gpr_inv_amt').value  = parseFloat(inv.grandtotal || 0).toFixed(2);
    };

    window.openGpReturnModal = function(gpId) {
        document.getElementById('ret_gp_id').value = gpId;
        document.getElementById('gpRetHeaderBox').innerHTML = 'Loading RGP details...';
        document.getElementById('gpRetItemsBody').innerHTML = '<tr><td colspan="5" style="text-align:center;">Loading...</td></tr>';
        document.getElementById('gpReturnModal').style.display = 'flex';

        $.getJSON(URL_CTX, { gate_pass_id: gpId }, function(res) {
            if (!res || res.status !== 'success') {
                alert((res && res.message) ? res.message : 'Unable to load RGP details.');
                closeGpReturnModal();
                return;
            }
            var h = res.header;
            var items = res.items || [];
            var invs = res.invoices || [];

            var mcTxt = h.machine_name ? (' &bull; <strong>Machine:</strong> ' + $('<div>').text(h.machine_name).html()) : '';
            var bdTxt = h.breakdown_ref ? ('<br><strong>Breakdown:</strong> ' + $('<div>').text(h.breakdown_ref).html()) : '';
            document.getElementById('gpRetHeaderBox').innerHTML =
                '<strong>' + h.pass_no + '</strong> (Out: ' + h.pass_date + ') &bull; <strong>Party:</strong> ' + $('<div>').text(h.party_name).html() + mcTxt + bdTxt;

            var rowsHtml = '';
            items.forEach(function(it) {
                var outQ = parseFloat(it.qty || 0);
                var prevQ = parseFloat(it.returned_qty || 0);
                var rem = Math.max(0, Math.round((outQ - prevQ) * 100) / 100);
                rowsHtml += '<tr>' +
                    '<td><strong>' + $('<div>').text(it.item_name).html() + '</strong>' +
                        (it.fault_description ? '<div style="font-size:10.5px;color:#dc2626;">Fault: ' + $('<div>').text(it.fault_description).html() + '</div>' : '') +
                        (it.work_to_be_done ? '<div style="font-size:10.5px;color:var(--erp-text-muted);">Work: ' + $('<div>').text(it.work_to_be_done).html() + '</div>' : '') +
                    '</td>' +
                    '<td>' + outQ.toFixed(2) + ' ' + $('<div>').text(it.unit).html() + '</td>' +
                    '<td>' + prevQ.toFixed(2) + '</td>' +
                    '<td style="font-weight:800;color:' + (rem > 0 ? '#e37209' : '#16a34a') + ';">' + rem.toFixed(2) + '</td>' +
                    '<td>' +
                        '<input type="hidden" name="ret_item_id[]" value="' + it.id + '">' +
                        (rem > 0
                            ? '<input type="number" step="0.01" min="0" max="' + rem + '" name="ret_item_qty[]" class="gpr-inp" style="height:30px;font-weight:800;" value="' + rem.toFixed(2) + '">'
                            : '<input type="hidden" name="ret_item_qty[]" value="0"><span style="color:#16a34a;font-weight:800;">Done ✓</span>') +
                    '</td></tr>';
            });
            document.getElementById('gpRetItemsBody').innerHTML = rowsHtml;

            CUR_INVS = {};
            var invHtml = '<option value="0">-- Or type Invoice No. & Date manually below --</option>';
            invs.forEach(function(iv) {
                CUR_INVS[String(iv.id)] = iv;
                invHtml += '<option value="' + iv.id + '">Inv #' + $('<div>').text(iv.invoice_no).html() + ' (' + iv.invoice_date + ') • ' + $('<div>').text(iv.supplier_name).html() + ' — ₹' + parseFloat(iv.grandtotal || 0).toLocaleString('en-IN') + '</option>';
            });
            document.getElementById('gpr_linked_inv').innerHTML = invHtml;

            var hasBd = parseInt(h.breakdown_id || 0) > 0;
            document.getElementById('gpr_sync_bd_wrap').style.display = hasBd ? '' : 'none';
            if (hasBd) {
                document.getElementById('gpr_sync_bd_lbl').textContent = 'Also update repair work & parts changed into linked Breakdown #' + h.breakdown_id;
            }
            document.getElementById('gpr_billing_type').value = 'Direct / No Invoice';
            document.getElementById('gpr_inv_no').value = '';
            document.getElementById('gpr_inv_amt').value = '';
            document.getElementById('gpr_work_done').value = '';
            document.getElementById('gpr_parts_chg').value = '';
            toggleGpInvoiceFields();
        });
    };

    window.closeGpReturnModal = function() {
        document.getElementById('gpReturnModal').style.display = 'none';
    };

    function fmtIsoDate(dt) {
        var y = dt.getFullYear();
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        var d = String(dt.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    window.pickReschQuick = function(days) {
        var dt = new Date();
        dt.setDate(dt.getDate() + days);
        document.getElementById('resch_new_date').value = fmtIsoDate(dt);
    };

    window.pickReschNextMonday = function() {
        var dt = new Date();
        var day = dt.getDay(); // 0=Sun, 1=Mon
        var diff = (day === 0) ? 1 : (8 - day);
        dt.setDate(dt.getDate() + diff);
        document.getElementById('resch_new_date').value = fmtIsoDate(dt);
    };

    window.openGpRescheduleModal = function(gpId, passNo, partyName, curDue) {
        document.getElementById('resch_gp_id').value = gpId;
        document.getElementById('resch_note').value = '';
        document.getElementById('gpReschInfo').innerHTML =
            '<strong>' + $('<div>').text(passNo).html() + '</strong> &bull; ' + $('<div>').text(partyName).html() +
            (curDue ? ('<br><span style="opacity:0.85;">Current Due Date: <strong>' + $('<div>').text(curDue).html() + '</strong></span>') : '');
        pickReschNextMonday();
        document.getElementById('gpRescheduleModal').style.display = 'flex';
    };

    window.closeGpRescheduleModal = function() {
        document.getElementById('gpRescheduleModal').style.display = 'none';
    };

    window.submitGpReschedule = function(e) {
        e.preventDefault();
        var btn = document.getElementById('gpReschSaveBtn');
        btn.disabled = true;
        $.post(URL_RESCH, $('#gpRescheduleForm').serialize(), function(res) {
            btn.disabled = false;
            if (res && res.status === 'success') {
                closeGpRescheduleModal();
                if (typeof fun_message === 'function') fun_message('success', 'Return Date Updated', res.message, 'toast-bottom-right');
                else alert(res.message);
                reloadGatepassList();
                if (typeof window.refreshHeaderNotifs === 'function') window.refreshHeaderNotifs();
            } else {
                alert((res && res.message) ? res.message : 'Unable to update Next Return Date.');
            }
        }, 'json').fail(function() {
            btn.disabled = false;
            alert('Server error while updating Next Return Date.');
        });
        return false;
    };

    window.submitGpReturn = function(e) {
        e.preventDefault();
        var btn = document.getElementById('gprSaveRetBtn');
        btn.disabled = true;
        $.post(URL_RECSAV, $('#gpReceiveForm').serialize(), function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                closeGpReturnModal();
                alert(res.message);
                reloadGatepassList();
            } else {
                alert((res && res.message) ? res.message : 'Unable to save return.');
            }
        }, 'json');
        return false;
    };

    window.openGpHistoryModal = function(gpId) {
        document.getElementById('gpHistBody').innerHTML = '<div style="padding:16px;text-align:center;">Loading return history...</div>';
        document.getElementById('gpHistoryModal').style.display = 'flex';
        $.getJSON(URL_CTX, { gate_pass_id: gpId }, function(res) {
            if (!res || res.status !== 'success') return;
            var rets = res.returns || [];
            if (!rets.length) {
                document.getElementById('gpHistBody').innerHTML = '<div style="padding:18px;text-align:center;color:var(--erp-text-muted);">No return entries recorded yet.</div>';
                return;
            }
            var html = '<table class="gpr-tbl"><thead><tr><th>Date / IGP</th><th>Item &amp; Qty</th><th>Work Done &amp; Parts Changed</th><th>Invoice / Warranty</th><th></th></tr></thead><tbody>';
            rets.forEach(function(r){
                var billHtml = (r.billing_type === 'With Repair Invoice')
                    ? ('<strong>Inv: ' + $('<div>').text(r.invoice_no).html() + '</strong><br><span style="font-size:10.5px;">' + (r.invoice_date || '') + (parseFloat(r.invoice_amount) > 0 ? (' • ₹' + parseFloat(r.invoice_amount).toLocaleString('en-IN')) : '') + (parseInt(r.linked_invoice_id) > 0 ? ' <span style="color:#16a34a;font-weight:800;">[Linked ✓]</span>' : '') + '</span>')
                    : ('<span style="color:#16a34a;font-weight:700;">Direct / No Invoice</span><br><span style="font-size:10.5px;">' + $('<div>').text(r.no_invoice_reason || 'Warranty/Free').html() + '</span>');
                html += '<tr>' +
                    '<td style="white-space:nowrap;"><strong>' + r.return_date + '</strong>' + (r.inward_gate_no ? '<div style="font-size:10.5px;">IGP: ' + $('<div>').text(r.inward_gate_no).html() + '</div>' : '') + '</td>' +
                    '<td><strong>' + $('<div>').text(r.item_name).html() + '</strong><div style="font-weight:800;color:#16a34a;">' + parseFloat(r.returned_qty).toFixed(2) + ' ' + $('<div>').text(r.unit || '').html() + '</div></td>' +
                    '<td><div style="font-weight:700;">' + $('<div>').text(r.return_condition).html() + '</div>' +
                        (r.actual_work_done ? '<div style="font-size:11px;">Work: ' + $('<div>').text(r.actual_work_done).html() + '</div>' : '') +
                        (r.parts_changed ? '<div style="font-size:11px;color:#e37209;font-weight:700;">Parts: ' + $('<div>').text(r.parts_changed).html() + '</div>' : '') +
                    '</td>' +
                    '<td>' + billHtml + '</td>' +
                    '<td><button type="button" class="gpr-btn" style="padding:3px 7px;color:#dc2626;" onclick="deleteGpReturnLog(' + r.id + ',' + gpId + ')">Del</button></td>' +
                '</tr>';
            });
            html += '</tbody></table>';
            document.getElementById('gpHistBody').innerHTML = html;
        });
    };

    window.deleteGpReturnLog = function(retId, gpId) {
        if (!confirm('Remove this return receipt entry and reopen pending RGP quantity?')) return;
        $.post(URL_DELRET, { return_id: retId }, function(res){
            alert((res && res.message) ? res.message : 'Updated.');
            openGpHistoryModal(gpId);
            reloadGatepassList();
        }, 'json');
    };

    window.cancelGatePass = function(gpId, passNo) {
        if (!confirm('Cancel Gate Pass ' + passNo + '?')) return;
        $.post(URL_CANCEL, { id: gpId }, function(res){
            alert((res && res.message) ? res.message : 'Updated.');
            reloadGatepassList();
        }, 'json');
    };
})();
</script>
