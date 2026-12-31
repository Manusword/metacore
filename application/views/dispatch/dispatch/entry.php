<?php
$is_edit = (!empty($res2[0]['dispatch_id']) && intval($res2[0]['dispatch_id']) > 0);
$hdr = $is_edit ? $res2[0] : array();

$entry_date = !empty($hdr['entry_date']) ? $this->Base->change_date_dmy($hdr['entry_date']) : date('d-m-Y');
$cur_bill_type = !empty($hdr['type_of_bill']) ? $hdr['type_of_bill'] : 'Tax Invoice';
$cur_inv_no = !empty($hdr['dispatch_no']) ? $hdr['dispatch_no'] : (isset($next_invoice_no) ? $next_invoice_no : '');
$cur_customer = !empty($hdr['customer_id']) ? intval($hdr['customer_id']) : 0;
$cur_transport = !empty($hdr['transport_mode']) ? $hdr['transport_mode'] : 'Road';
$cur_transport_id = !empty($hdr['transport_id']) ? intval($hdr['transport_id']) : 0;
$cur_vehicle = isset($hdr['vehicle_no']) ? $hdr['vehicle_no'] : '';
$cur_place = isset($hdr['place_of_supply']) ? $hdr['place_of_supply'] : '';
$cur_export = !empty($hdr['isexport']) ? $hdr['isexport'] : 'No';
$cur_cancel = isset($hdr['is_it_cancel']) ? $hdr['is_it_cancel'] : '0';
$cur_transporter = isset($hdr['transporter_name']) ? $hdr['transporter_name'] : '';
$cur_lr_no = isset($hdr['lr_no']) ? $hdr['lr_no'] : '';
$cur_lr_date = (!empty($hdr['lr_date']) && $hdr['lr_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($hdr['lr_date']) : '';
$cur_eway = isset($hdr['eway_bill_no']) ? $hdr['eway_bill_no'] : '';
$cur_driver = isset($hdr['driver_name']) ? $hdr['driver_name'] : '';
$cur_dphone = isset($hdr['driver_phone']) ? $hdr['driver_phone'] : '';
$cur_ftype = !empty($hdr['freight_type']) ? $hdr['freight_type'] : 'To Pay';
$cur_pterms = isset($hdr['payment_terms']) ? $hdr['payment_terms'] : '';
$cur_tc_no = isset($hdr['tc_no']) ? $hdr['tc_no'] : '';
$cur_remarks = isset($hdr['remarks']) ? $hdr['remarks'] : '';

$show_tod = ($this->Company->dispatch_entry_charge_apply_tds() == "TRUE");
$show_amort = ($this->Company->dispatch_entry_charge_apply_amortisation() == "TRUE");
$show_tcs = ($this->Company->dispatch_entry_charge_apply_tcs() == "TRUE");
$tcs_def = $show_tcs ? $this->Company->dispatch_entry_charge_apply_tcs_val() : '0';

$existing_rows = (isset($res3) && is_array($res3) && count($res3) > 0) ? $res3 : array(array());

// Pre-build order dropdown HTML for Edit mode
$edit_order_options = array();
if ($is_edit && $cur_customer > 0) {
    $sch_list = $this->db->select('schedule_id, customer_po, customer_po_date')
        ->where('customer_id', $cur_customer)
        ->order_by('schedule_id', 'DESC')->get('customer_schedule')->result_array();
    foreach ($sch_list as $s) {
        $dets = $this->Dispatchmodel->get_customer_schedule_details_data_with_id($s['schedule_id']);
        foreach ($dets as $o) {
            $pro = $this->Productmodel->get_product_data_with_id($o['product_id']);
            $pname = !empty($pro[0]['name']) ? $pro[0]['name'] : ('Product #' . $o['product_id']);
            $gname = $this->Base->get_grade_name_from_id($o['product_grade']);
            $edit_order_options[intval($o['details_id'])] = 'PO: ' . $s['customer_po'] . ' | ' . $pname . ($gname ? ' (' . $gname . ')' : '') . ' [Ord: ' . $o['order_qty'] . ' Kg, Rate: ' . $o['rate'] . ']';
        }
    }
}
?>

<style>
    .dsp-wrap { color: var(--erp-text); }
    .dsp-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .dsp-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .dsp-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .dsp-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .dsp-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .dsp-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .dsp-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .dsp-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .dsp-btn.primary:hover { background: #cf6506; }

    .dsp-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 15px 17px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .dsp-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .dsp-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .dsp-lbl .req { color: var(--erp-red); }
    .dsp-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 35px; font-size: 12.5px;
    }
    .dsp-wrap textarea.form-control { height: auto !important; }
    .dsp-wrap .form-control[readonly] {
        background-color: var(--erp-input-ro) !important; color: var(--erp-cyan) !important; font-weight: 700;
    }

    /* Customer Live Profile Banner */
    .dsp-cust-banner {
        display: none; margin-top: 10px; padding: 9px 13px; border-radius: 7px;
        background: var(--erp-cyan-soft); border: 1px solid rgba(2,132,199,0.35);
        font-size: 11.5px; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between;
    }
    .dsp-cust-banner.show { display: flex; }

    /* Item Row Cards */
    .dsp-item-card {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px;
        padding: 11px 13px; margin-bottom: 10px;
    }
    .dsp-item-top {
        display: grid; grid-template-columns: minmax(260px, 3fr) 85px 85px 85px 95px 34px; gap: 8px; align-items: end;
    }
    .dsp-item-bot {
        display: grid; grid-template-columns: 105px 100px 90px 115px 135px 72px 86px 96px 115px; gap: 8px; align-items: end;
        margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--erp-border);
    }
    @media (max-width: 1200px) {
        .dsp-item-top { grid-template-columns: repeat(3, 1fr); }
        .dsp-item-bot { grid-template-columns: repeat(3, 1fr); }
    }
    .dsp-flbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); margin-bottom: 3px; }
    .dsp-rm-btn {
        width: 34px; height: 35px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: var(--erp-red-soft); color: var(--erp-red); font-size: 16px; font-weight: 700; cursor: pointer;
    }
    .dsp-rm-btn:hover { background: #dc2626; color: #ffffff; border-color: #dc2626; }

    .dsp-summary-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; padding: 11px 14px; background: var(--erp-surface-3); border: 1px solid var(--erp-border); border-radius: 8px; margin-top: 8px;
    }
    .dsp-add-btn {
        background: var(--erp-accent-soft); border: 1px dashed #e37209; color: var(--erp-accent-text);
        padding: 7px 15px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .dsp-add-btn:hover { background: #e37209; color: #ffffff; border-style: solid; }

    /* Tax Breakdown Panel */
    .dsp-tax-row {
        display: grid; grid-template-columns: 1.5fr 90px 125px; gap: 8px; align-items: center;
        padding: 5px 0; border-bottom: 1px dashed var(--erp-border-soft); font-size: 12px;
    }
    .dsp-tax-row.no-pct { grid-template-columns: 1.5fr 125px; }
    .dsp-tax-lbl { font-weight: 600; color: var(--erp-text-label); }
    .dsp-grand-box {
        margin-top: 10px; padding: 12px 14px; border-radius: 8px;
        background: var(--erp-accent-soft); border: 1px solid rgba(227,114,9,0.45);
        display: flex; align-items: center; justify-content: space-between;
    }
    .dsp-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none; color: #ffffff !important;
        padding: 11px 30px; border-radius: 7px; font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3);
    }
    .dsp-save-btn:hover { transform: translateY(-1px); }

    /* Customer Smart Queue & Transport Helpers */
    .dsp-q-chk { width: 16px; height: 16px; cursor: pointer; accent-color: #e37209; vertical-align: middle; }
    .dsp-q-row-picked { background: var(--erp-accent-soft) !important; }
    .dsp-tr-info {
        display: none; padding: 6px 10px; border-radius: 6px; font-size: 11px; margin-bottom: 8px;
        background: var(--erp-cyan-soft); border: 1px solid rgba(2,132,199,0.3); color: var(--erp-text-strong);
    }
    .dsp-tr-info.show { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
    .dsp-mini-link {
        font-size: 10.5px; font-weight: 700; color: var(--erp-accent-text); cursor: pointer;
        text-decoration: underline; float: right; background: none; border: none; padding: 0;
    }
    .dsp-modal-backdrop {
        display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); z-index: 9998;
        align-items: center; justify-content: center; padding: 16px;
    }
    .dsp-modal-backdrop.open { display: flex; }
    .dsp-modal-box {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong); border-radius: 10px;
        width: 100%; max-width: 540px; padding: 16px 18px; box-shadow: 0 18px 40px rgba(0,0,0,0.45);
    }
    .dsp-spool-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        margin-top: 8px; padding-top: 8px; border-top: 1px dashed var(--erp-border);
    }
    .dsp-spool-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 6px;
        font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid rgba(227,114,9,0.5); background: var(--erp-accent-soft); color: var(--erp-accent-text);
    }
    .dsp-spool-btn:hover { background: #e37209; color: #fff; }
    .dsp-spool-disp {
        font-size: 12px; font-weight: 800; color: var(--erp-text-strong);
        background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-radius: 6px; padding: 4px 10px; flex: 1; min-width: 180px;
    }
    .dsp-spool-disp.empty { font-weight: 500; color: var(--erp-text-muted); font-size: 11px; }
    .sp-modal-box { max-width: 980px; max-height: 90vh; display: flex; flex-direction: column; }
    .sp-filter-pill {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .sp-filter-pill.active { background: #e37209; border-color: #e37209; color: #fff; }
    .sp-row-green  td:first-child { border-left: 4px solid #16a34a !important; }
    .sp-row-orange td:first-child { border-left: 4px solid #f59e0b !important; }
    .sp-row-red    td:first-child { border-left: 4px solid #dc2626 !important; }
    .sp-badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; }
    .sp-badge.green  { background: var(--erp-green-soft); color: var(--erp-green); }
    .sp-badge.orange { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .sp-badge.red    { background: var(--erp-red-soft);   color: var(--erp-red); }
</style>

<div class="main-content dsp-wrap">
    <div class="dsp-head">
        <div>
            <h1 class="dsp-title">
                <span><?php echo $is_edit ? 'Edit Dispatch &amp; Tax Invoice #' . htmlspecialchars($cur_inv_no) : 'Wire Rope &amp; Strand Dispatch / Tax Invoice'; ?></span>
                <span class="dsp-pill">LIVE FG STOCK + ORDER + ACCOUNTS SYNC</span>
            </h1>
            <div class="dsp-sub">
                Select Customer &rarr; Tick Multiple Orders from Queue &rarr; Enter Net/Gross Wt, Reels &amp; Batch &rarr; Auto-updates Order Sent Qty, FG Stock &amp; GST Voucher
            </div>
        </div>
        <div class="dsp-btns">
            <a class="dsp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/schedule_list'; ?>"><i class="i-Receipt-4"></i> Customer Orders</a>
            <a class="dsp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Transport/index'; ?>"><i class="i-Truck"></i> Transport Master</a>
            <a class="dsp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/stocklist'; ?>"><i class="i-Box-Full"></i> FG Stock</a>
            <a class="dsp-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/dispatch_list'; ?>"><i class="i-File-Clipboard-File--Text"></i> Dispatch Register</a>
        </div>
    </div>

    <input type="hidden" id="dsp_url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">
    <input type="hidden" id="dsp_id" value="<?php echo $is_edit ? intval($hdr['dispatch_id']) : ''; ?>">
    <input type="hidden" id="dsp_old_grand_total" value="<?php echo isset($hdr['grandtotal']) ? htmlspecialchars($hdr['grandtotal']) : ''; ?>">
    <input type="hidden" id="dsp_discount_offer" value="<?php echo isset($hdr['discount_offer']) ? htmlspecialchars($hdr['discount_offer']) : ''; ?>">

    <!-- SECTION 1: Invoice & Customer Details -->
    <div class="dsp-card">
        <div class="dsp-sec-title">
            <span>1. Invoice Header &amp; Customer</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:500;">Selecting Customer auto-fills Pending Orders, Place of Supply, Transporter &amp; GST Type</span>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dsp-lbl">Bill Type <span class="req">*</span></label>
                <select class="form-control" id="dsp_type_of_bill">
                    <option value="Tax Invoice" <?php if ($cur_bill_type === 'Tax Invoice') echo 'selected'; ?>>Tax Invoice</option>
                    <option value="Rejection Invoice" <?php if ($cur_bill_type === 'Rejection Invoice') echo 'selected'; ?>>Rejection Invoice</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dsp-lbl">Dispatch Date <span class="req">*</span></label>
                <input type="text" class="form-control" id="dsp_entry_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($entry_date); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dsp-lbl">Invoice No. <span class="req">*</span></label>
                <input type="number" class="form-control" id="dsp_invoice_no" autocomplete="off" style="font-weight:700; color:var(--erp-accent-text) !important;" value="<?php echo htmlspecialchars($cur_inv_no); ?>">
            </div>
            <div class="col-md-4 col-sm-6 mb-2">
                <label class="dsp-lbl">Customer <span class="req">*</span></label>
                <select class="form-control" id="dsp_customer_id" onchange="onDspCustomerChange();">
                    <option value="">-- Select Customer --</option>
                    <?php foreach ($customer as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>" <?php if ($cur_customer === intval($c['id'])) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($c['name'] . (!empty($c['city']) ? ' (' . $c['city'] . ')' : '')); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dsp-lbl">Export Bill?</label>
                <select class="form-control" id="dsp_isexport" onchange="recalcDspTotals();">
                    <option value="No" <?php if ($cur_export === 'No') echo 'selected'; ?>>No (Domestic)</option>
                    <option value="Yes" <?php if ($cur_export === 'Yes') echo 'selected'; ?>>Yes (Export / 0% GST)</option>
                </select>
            </div>

            <div class="col-md-4 col-sm-6 mb-1">
                <label class="dsp-lbl">Place of Supply (Destination) <span class="req">*</span></label>
                <input type="text" class="form-control" id="dsp_place_of_supply" placeholder="e.g. Jaipur, Rajasthan" value="<?php echo htmlspecialchars($cur_place); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-1">
                <label class="dsp-lbl">TC / QC Test Certificate No.</label>
                <input type="text" class="form-control" id="dsp_tc_no" placeholder="e.g. MTC-2026-045 (optional)" value="<?php echo htmlspecialchars($cur_tc_no); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-1">
                <label class="dsp-lbl">Payment Terms</label>
                <input type="text" class="form-control" id="dsp_payment_terms" placeholder="e.g. 30 Days Credit / Advance" value="<?php echo htmlspecialchars($cur_pterms); ?>">
            </div>
            <?php if ($is_edit) { ?>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="dsp-lbl">Bill Status</label>
                <select class="form-control" id="dsp_is_it_cancel">
                    <option value="0" <?php if ($cur_cancel == '0') echo 'selected'; ?>>Active</option>
                    <option value="1" <?php if ($cur_cancel == '1') echo 'selected'; ?>>Cancelled (Reverts Stock)</option>
                    <option value="2" <?php if ($cur_cancel == '2') echo 'selected'; ?>>Material Returned</option>
                </select>
            </div>
            <?php } else { ?>
                <input type="hidden" id="dsp_is_it_cancel" value="0">
            <?php } ?>
        </div>

        <!-- Live Customer Info Strip -->
        <div class="dsp-cust-banner" id="dsp_cust_banner">
            <div>
                <b style="color:var(--erp-text-strong);" id="dsp_cb_name"></b>
                <span style="margin-left:10px; color:var(--erp-text-muted);">GSTIN: <b style="color:var(--erp-cyan);" id="dsp_cb_gst">-</b></span>
                <span style="margin-left:10px; color:var(--erp-text-muted);">State: <b style="color:var(--erp-text-strong);" id="dsp_cb_state">-</b></span>
            </div>
            <div>
                <span id="dsp_cb_gst_mode" style="padding:2px 9px; border-radius:999px; font-weight:700; font-size:11px; background:var(--erp-green-soft); color:var(--erp-green);">Intra-State (CGST + SGST)</span>
            </div>
        </div>
    </div>

    <!-- CUSTOMER SMART DISPATCH QUEUE (Appears after selecting Customer — Multi-Checkbox Pick) -->
    <div class="dsp-card" id="dsp_queue_card" style="border-left: 4px solid #e37209 !important; padding: 12px 15px; display:none;">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
            <div>
                <span style="font-weight:800; font-size:13px; color:var(--erp-accent-text);">
                    Smart Dispatch Queue (Urgent &rarr; Due Date &rarr; FIFO)
                </span>
                <span id="dsp_q_count_badge" class="dsp-pill" style="margin-left:6px;">0 Pending</span>
                <span id="dsp_q_selected_badge" style="display:none; margin-left:6px; padding:2px 9px; border-radius:999px; font-size:11px; font-weight:700; background:var(--erp-green-soft); color:var(--erp-green);">0 Selected</span>
                <span style="font-size:11px; color:var(--erp-text-muted); margin-left:8px;">
                    Tick multiple items to add rows below &mdash; enter Dispatch Net (Kg) manually
                </span>
            </div>
            <button type="button" class="dsp-btn" style="padding:3px 10px; font-size:11px;" onclick="$('#dsp_queue_body_wrap').slideToggle(140);">Show / Hide &#9662;</button>
        </div>
        <div id="dsp_queue_body_wrap" class="table-responsive mt-2" style="max-height:220px; overflow-y:auto;">
            <table class="table table-sm mb-0" style="font-size:11.5px !important;">
                <thead>
                    <tr>
                        <th class="text-center" style="width:36px;">
                            <input type="checkbox" class="dsp-q-chk" id="dsp_q_check_all" title="Select / Deselect All" onchange="toggleAllQueueItems(this);">
                        </th>
                        <th>Priority</th>
                        <th>Customer PO (FIFO)</th>
                        <th>Rope / Strand Product &amp; Grade</th>
                        <th>Due Date</th>
                        <th class="text-right">Order</th>
                        <th class="text-right">Sent</th>
                        <th class="text-right">Balance</th>
                        <th class="text-right">FG Ready</th>
                        <th class="text-right">Rate (₹)</th>
                    </tr>
                </thead>
                <tbody id="dsp_queue_tbody">
                    <tr><td colspan="10" class="text-center" style="color:var(--erp-text-muted); padding:12px;">Select a customer to view pending orders.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECTION 2: Wire Rope & Strand Dispatch Items -->
    <div class="dsp-card">
        <div class="dsp-sec-title">
            <span>2. Dispatch Items (Net Wt, Gross Wt, Reels &amp; Batch Traceability)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:500;">Shows live Balance &amp; Ready FG Stock for each Customer Order line</span>
        </div>

        <div id="dsp_rows_wrap">
            <?php
            foreach ($existing_rows as $idx => $w) {
                $r_ddid = !empty($w['dispatch_details_id']) ? intval($w['dispatch_details_id']) : '';
                $r_sdid = !empty($w['customer_schedule_details_id']) ? intval($w['customer_schedule_details_id']) : '';
                $r_qty = isset($w['qty']) ? $w['qty'] : '';
                $r_gw = isset($w['gross_weight']) && floatval($w['gross_weight']) > 0 ? $w['gross_weight'] : '';
                $r_pkg = isset($w['package_no']) ? $w['package_no'] : '';
                $r_pack = !empty($w['packing_type']) ? $w['packing_type'] : 'Wooden Reel';
                $r_batch = isset($w['spool_batch_no']) ? $w['spool_batch_no'] : '';
                $r_sp_ids = isset($w['spool_ids']) ? trim((string)$w['spool_ids']) : '';
                $r_sp_nos = isset($w['spool_nos']) ? trim((string)$w['spool_nos']) : '';
                $r_unit = !empty($w['unit_name']) ? $w['unit_name'] : 'Kgs';
                $r_hsn = !empty($w['hsn']) ? $w['hsn'] : '7312';
                $r_rate = isset($w['rate']) ? $w['rate'] : '';
                $r_amt = isset($w['total_amt']) ? $w['total_amt'] : '';
                $r_pid = !empty($w['product_id']) ? intval($w['product_id']) : 0;
                $r_mfg_cost = ($r_pid > 0 && isset($fg_cost_map[$r_pid])) ? floatval($fg_cost_map[$r_pid]['mfg_cost_kg']) : 0;
            ?>
            <div class="dsp-item-card">
                <input type="hidden" class="dsp-ddid" value="<?php echo $r_ddid; ?>">
                <input type="hidden" class="dsp-old-sdid" value="<?php echo $r_sdid; ?>">
                <input type="hidden" class="dsp-old-qty" value="<?php echo htmlspecialchars($r_qty); ?>">
                <input type="hidden" class="dsp-old-amt" value="<?php echo htmlspecialchars($r_amt); ?>">
                <input type="hidden" class="dsp-spool-ids" value="<?php echo htmlspecialchars($r_sp_ids); ?>">
                <input type="hidden" class="dsp-spool-nos" value="<?php echo htmlspecialchars($r_sp_nos); ?>">
                <input type="hidden" class="dsp-mfg-cost" value="<?php echo $r_mfg_cost > 0 ? round($r_mfg_cost, 2) : '0'; ?>">

                <div class="dsp-item-top">
                    <div>
                        <label class="dsp-flbl">Pending Customer Order Item *</label>
                        <select class="form-control dsp-goods" onchange="onDspItemSelect(this);">
                            <option value="">-- Select Customer First --</option>
                            <?php foreach ($edit_order_options as $oid => $olbl) { ?>
                                <option value="<?php echo $oid; ?>" <?php if ($r_sdid === $oid) echo 'selected'; ?>><?php echo htmlspecialchars($olbl); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="dsp-flbl">Order Qty</label>
                        <input type="text" readonly class="form-control dsp-ord-qty" placeholder="0">
                    </div>
                    <div>
                        <label class="dsp-flbl">Sent</label>
                        <input type="text" readonly class="form-control dsp-sent-qty" placeholder="0">
                    </div>
                    <div>
                        <label class="dsp-flbl">Balance</label>
                        <input type="text" readonly class="form-control dsp-bal-qty" style="color:var(--erp-accent-text) !important;" placeholder="0">
                    </div>
                    <div>
                        <label class="dsp-flbl">FG Ready</label>
                        <input type="text" readonly class="form-control dsp-fg-qty" style="color:var(--erp-green) !important;" placeholder="0 Kg">
                    </div>
                    <div>
                        <button type="button" class="dsp-rm-btn" onclick="removeDspRow(this);" title="Remove row">&times;</button>
                    </div>
                </div>

                <div class="dsp-item-bot">
                    <div>
                        <label class="dsp-flbl">Dispatch Net (Kg) *</label>
                        <input type="number" step="any" min="0" class="form-control dsp-net" style="border-color:#e37209 !important; font-weight:700;" placeholder="Enter Net Kg" value="<?php echo htmlspecialchars($r_qty); ?>" oninput="recalcDspRow(this);">
                    </div>
                    <div>
                        <label class="dsp-flbl">Gross Wt (Kg)</label>
                        <input type="number" step="any" min="0" class="form-control dsp-gross" placeholder="Incl. Reel" value="<?php echo htmlspecialchars($r_gw); ?>" oninput="recalcDspTotals();">
                    </div>
                    <div>
                        <label class="dsp-flbl">Reels / Pkgs</label>
                        <input type="number" min="0" class="form-control dsp-pkg" placeholder="e.g. 5" value="<?php echo htmlspecialchars($r_pkg); ?>" oninput="recalcDspTotals();">
                    </div>
                    <div>
                        <label class="dsp-flbl">Packing Type</label>
                        <select class="form-control dsp-pack">
                            <?php foreach (array('Wooden Reel', 'Reel', 'Spool', 'Coil', 'Bundle') as $pk) { ?>
                                <option value="<?php echo $pk; ?>" <?php if ($r_pack === $pk) echo 'selected'; ?>><?php echo $pk; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div>
                        <label class="dsp-flbl">Reel / Batch / Heat No.</label>
                        <input type="text" class="form-control dsp-batch" placeholder="e.g. R-101..105" value="<?php echo htmlspecialchars($r_batch); ?>">
                    </div>
                    <div>
                        <label class="dsp-flbl">Unit</label>
                        <input type="text" class="form-control dsp-unit" value="<?php echo htmlspecialchars($r_unit); ?>">
                    </div>
                    <div>
                        <label class="dsp-flbl">HSN</label>
                        <input type="text" class="form-control dsp-hsn" value="<?php echo htmlspecialchars($r_hsn); ?>">
                    </div>
                    <div>
                        <label class="dsp-flbl">Rate (₹/Kg) *</label>
                        <input type="number" step="any" min="0" class="form-control dsp-rate" value="<?php echo htmlspecialchars($r_rate); ?>" oninput="recalcDspRow(this);">
                    </div>
                    <div>
                        <label class="dsp-flbl">Amount (₹)</label>
                        <input type="text" readonly class="form-control dsp-amt" style="color:var(--erp-green) !important; font-weight:800;" value="<?php echo htmlspecialchars($r_amt); ?>">
                    </div>
                </div>

                <!-- QC Spool Picker Strip & Live Margin Guard -->
                <div class="dsp-spool-bar">
                    <button type="button" class="dsp-spool-btn" onclick="openDspSpoolPicker(this);">
                        <i class="i-Check"></i> Pick QC Spools
                    </button>
                    <div class="dsp-spool-disp <?php echo ($r_sp_nos === '') ? 'empty' : ''; ?>">
                        <?php echo ($r_sp_nos !== '') ? ('Spools: ' . htmlspecialchars($r_sp_nos)) : 'No QC spools selected yet (Click "Pick QC Spools" to compare & select)'; ?>
                    </div>
                    <button type="button" class="dsp-btn" style="padding:3px 8px; font-size:10.5px; <?php echo ($r_sp_nos === '') ? 'display:none;' : ''; ?>" onclick="clearRowSpools(this);" title="Clear Selected Spools">Clear</button>
                    <div class="dsp-mg-pill" style="font-size:11px; font-weight:800; white-space:nowrap;"></div>
                </div>
            </div>
            <?php } ?>
        </div>

        <div class="dsp-summary-bar">
            <button type="button" class="dsp-add-btn" onclick="addDspRow();">+ Add Dispatch Item Row</button>
            <div style="display:flex; flex-wrap:wrap; gap:18px; align-items:center;">
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Net Wt</div>
                    <div style="font-size:15px; font-weight:800; color:var(--erp-accent-text);" id="dsp_sum_net">0.00 Kg</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Gross Wt</div>
                    <div style="font-size:15px; font-weight:800; color:var(--erp-cyan);" id="dsp_sum_gross">0.00 Kg</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Total Reels / Pkgs</div>
                    <div style="font-size:15px; font-weight:800; color:var(--erp-text-strong);" id="dsp_sum_pkg">0</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Items Sub-Total</div>
                    <div style="font-size:15px; font-weight:800; color:var(--erp-green);" id="dsp_sum_amt">₹0.00</div>
                </div>
                <div>
                    <div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase;">Est. Profit (Net Realiz.)</div>
                    <div style="font-size:15px; font-weight:800; color:var(--erp-green);" id="dsp_sum_profit">₹0.00</div>
                </div>
            </div>
        </div>
    </div>

    <!-- SECTION 3: 2-Column Logistics/E-Way + Tax & Invoice Total -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="dsp-card h-100 mb-0">
                <div class="dsp-sec-title">
                    <span>3. Transport, E-Way Bill &amp; Logistics</span>
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <button type="button" class="dsp-btn" style="padding:2px 8px; font-size:11px;" title="Reload Transporters without refreshing page" onclick="refreshDspTransports();">&#8635; Refresh</button>
                        <button type="button" class="dsp-btn" style="padding:2px 9px; font-size:11px;" onclick="openQuickTransportModal();">+ Quick Add Transport</button>
                    </div>
                </div>

                <!-- Live Selected Transporter Info Strip -->
                <div class="dsp-tr-info" id="dsp_tr_info">
                    <span><b id="dsp_tr_info_name"></b> <span id="dsp_tr_info_phone" style="color:var(--erp-text-muted);"></span></span>
                    <span id="dsp_tr_info_gst" style="color:var(--erp-cyan); font-weight:700;"></span>
                </div>

                <div class="form-row">
                    <div class="col-md-6 col-sm-6 mb-2">
                        <label class="dsp-lbl">Select Transporter (Transport Master)</label>
                        <select class="form-control" id="dsp_transport_id" onchange="onDspTransportChange();">
                            <option value="0">-- Select Registered Transporter --</option>
                            <?php if (!empty($transports)) { foreach ($transports as $tr) { ?>
                                <option value="<?php echo intval($tr['id']); ?>" <?php if ($cur_transport_id === intval($tr['id'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($tr['transporter_name'] . (!empty($tr['city']) ? ' (' . $tr['city'] . ')' : '')); ?>
                                </option>
                            <?php } } ?>
                        </select>
                        <input type="hidden" id="dsp_transporter_name" value="<?php echo htmlspecialchars($cur_transporter); ?>">
                    </div>
                    <div class="col-md-6 col-sm-6 mb-2">
                        <label class="dsp-lbl">Registered Vehicle (Auto-fills Vehicle &amp; Driver)</label>
                        <select class="form-control" id="dsp_vehicle_select" onchange="onDspVehicleSelect();">
                            <option value="">-- Select Transporter First / Enter Manually --</option>
                        </select>
                    </div>

                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">Transport Mode <span class="req">*</span></label>
                        <select class="form-control" id="dsp_transport_mode">
                            <?php foreach (array('Road', 'Tempo / Mini Truck', 'Courier / Parcel', 'Rail', 'Air', 'Self Pickup') as $tm) { ?>
                                <option value="<?php echo $tm; ?>" <?php if ($cur_transport === $tm) echo 'selected'; ?>><?php echo $tm; ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">Vehicle No. <span class="req">*</span></label>
                        <input type="text" class="form-control" id="dsp_vehicle_no" placeholder="e.g. RJ-14-GA-4521" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($cur_vehicle); ?>">
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">Freight Terms</label>
                        <select class="form-control" id="dsp_freight_type">
                            <?php foreach (array('To Pay', 'Paid', 'Included in Rate') as $ft) { ?>
                                <option value="<?php echo $ft; ?>" <?php if ($cur_ftype === $ft) echo 'selected'; ?>><?php echo $ft; ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-6 col-sm-6 mb-2">
                        <label class="dsp-lbl">Driver Name</label>
                        <input type="text" class="form-control" id="dsp_driver_name" placeholder="Auto-filled from Vehicle / Manual" value="<?php echo htmlspecialchars($cur_driver); ?>">
                    </div>
                    <div class="col-md-6 col-sm-6 mb-2">
                        <label class="dsp-lbl">Driver Mobile No.</label>
                        <input type="text" class="form-control" id="dsp_driver_phone" placeholder="10-digit mobile" value="<?php echo htmlspecialchars($cur_dphone); ?>">
                    </div>

                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">LR / GR / Bilty No.</label>
                        <input type="text" class="form-control" id="dsp_lr_no" placeholder="LR No." value="<?php echo htmlspecialchars($cur_lr_no); ?>">
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">LR Date</label>
                        <input type="text" class="form-control" id="dsp_lr_date" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($cur_lr_date); ?>">
                    </div>
                    <div class="col-md-4 col-sm-6 mb-2">
                        <label class="dsp-lbl">E-Way Bill No. (12-Digit)</label>
                        <input type="text" class="form-control" id="dsp_eway_bill_no" placeholder="If Bill > ₹50,000" value="<?php echo htmlspecialchars($cur_eway); ?>">
                    </div>

                    <!-- Returnable Bobbins / Reels Sent (Auto-Synced to Plantops/reels) -->
                    <div class="col-md-12 mb-2 mt-1">
                        <div style="background:var(--erp-surface-2); border:1px dashed var(--erp-accent); border-radius:8px; padding:10px 12px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                                <span style="font-size:11.5px; font-weight:800; color:var(--erp-accent-text); text-transform:uppercase;">🛞 Returnable Bobbins / Reels Sent (Auto-Syncs with Reels Ledger)</span>
                                <a href="javascript:void(0)" onclick="showPage('Plantops/reels')" style="font-size:11px; color:var(--erp-cyan); font-weight:700;">Manage Reels Ledger ↗</a>
                            </div>
                            <div class="form-row">
                                <div class="col-md-6 mb-1">
                                    <label class="dsp-lbl">Reel / Bobbin Type (Returnable / Non-Returnable)</label>
                                    <select class="form-control" id="dsp_reel_id">
                                        <option value="0">-- Non-Returnable Packing (No Return Tracking) --</option>
                                        <?php if (!empty($reels_master)) { ?>
                                            <optgroup label="♻️ Returnable Steel Bobbins &amp; Wooden/Steel Drums">
                                            <?php foreach ($reels_master as $rm) {
                                                $sel_r = (!empty($linked_reel['reel_id']) && intval($linked_reel['reel_id']) === intval($rm['id'])) ? 'selected' : '';
                                            ?>
                                                <option value="<?php echo intval($rm['id']); ?>" <?php echo $sel_r; ?>>
                                                    ♻️ [Returnable] <?php echo htmlspecialchars($rm['reel_code'] . ' — ' . $rm['reel_name'] . ' (In-Plant: ' . intval($rm['in_plant_qty']) . ')'); ?>
                                                </option>
                                            <?php } ?>
                                            </optgroup>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-1">
                                    <label class="dsp-lbl">Bobbins / Reels Qty</label>
                                    <input type="number" min="0" class="form-control" id="dsp_reel_qty" placeholder="0" value="<?php echo !empty($linked_reel['qty']) ? intval($linked_reel['qty']) : '0'; ?>">
                                </div>
                                <div class="col-md-3 mb-1">
                                    <label class="dsp-lbl">Return Due Date</label>
                                    <input type="date" class="form-control" id="dsp_reel_due_date" value="<?php echo !empty($linked_reel['due_return_date']) ? htmlspecialchars($linked_reel['due_return_date']) : date('Y-m-d', strtotime('+30 days')); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12 mb-1">
                        <label class="dsp-lbl">Dispatch Remarks / Special Instructions</label>
                        <textarea class="form-control" rows="3" id="dsp_remarks" placeholder="Test certificate attached, wooden reel returnable, weighbridge slip no..."><?php echo htmlspecialchars($cur_remarks); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="dsp-card h-100 mb-0">
                <div class="dsp-sec-title">
                    <span>4. Tax Calculation &amp; Invoice Total</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:500;">Auto-calculates GST, Round-Off &amp; Grand Total</span>
                </div>

                <div class="dsp-tax-row no-pct">
                    <span class="dsp-tax-lbl">Items Sub-Total</span>
                    <input type="number" step="any" class="form-control text-right" id="dsp_total_old" readonly value="<?php echo !empty($hdr['total_before_dis']) ? htmlspecialchars($hdr['total_before_dis']) : (isset($hdr['total']) ? htmlspecialchars($hdr['total']) : '0.00'); ?>">
                </div>

                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">Cash / Extra Discount (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_other_discount_per" placeholder="%" value="<?php echo isset($hdr['other_discount_per']) ? htmlspecialchars($hdr['other_discount_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_discount" readonly value="<?php echo isset($hdr['discount']) ? htmlspecialchars($hdr['discount']) : '0.00'; ?>">
                </div>

                <?php if ($show_tod) { ?>
                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">TOD Charge (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_tod_per" value="<?php echo isset($hdr['tod_per']) ? htmlspecialchars($hdr['tod_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_tod_cost_val" readonly value="<?php echo isset($hdr['tod_cost_val']) ? htmlspecialchars($hdr['tod_cost_val']) : '0.00'; ?>">
                </div>
                <?php } else { ?>
                    <input type="hidden" id="dsp_tod_per" value="0">
                    <input type="hidden" id="dsp_tod_cost_val" value="0.00">
                <?php } ?>

                <?php if ($show_amort) { ?>
                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">Amortisation Cost (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_amort_per" value="<?php echo isset($hdr['amortisation_cost_per']) ? htmlspecialchars($hdr['amortisation_cost_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_amort_val" readonly value="<?php echo isset($hdr['amortisation_cost_val']) ? htmlspecialchars($hdr['amortisation_cost_val']) : '0.00'; ?>">
                </div>
                <?php } else { ?>
                    <input type="hidden" id="dsp_amort_per" value="0">
                    <input type="hidden" id="dsp_amort_val" value="0.00">
                <?php } ?>

                <div class="dsp-tax-row no-pct">
                    <span class="dsp-tax-lbl">Freight Charges (₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_ffc_amt" value="<?php echo isset($hdr['ffc_amt']) ? htmlspecialchars($hdr['ffc_amt']) : '0.00'; ?>" oninput="recalcDspTotals();">
                </div>

                <div class="dsp-tax-row no-pct">
                    <span class="dsp-tax-lbl">Packing / Labour Charges (₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_laber_charge" value="<?php echo isset($hdr['laber_charge']) ? htmlspecialchars($hdr['laber_charge']) : '0.00'; ?>" oninput="recalcDspTotals();">
                </div>

                <div class="dsp-tax-row no-pct" style="background:var(--erp-surface-2); padding:6px 8px; border-radius:6px; margin:4px 0;">
                    <span class="dsp-tax-lbl" style="font-weight:800; color:var(--erp-text-strong);">Total Taxable Value</span>
                    <input type="number" step="any" class="form-control text-right" id="dsp_taxable_amt" readonly value="<?php echo isset($hdr['total']) ? htmlspecialchars($hdr['total']) : '0.00'; ?>">
                </div>

                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">CGST (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_cgst_per" value="<?php echo isset($hdr['cgst_per']) ? htmlspecialchars($hdr['cgst_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_cgst_val" readonly value="<?php echo isset($hdr['cgst_val']) ? htmlspecialchars($hdr['cgst_val']) : '0.00'; ?>">
                </div>

                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">SGST (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_sgst_per" value="<?php echo isset($hdr['sgst_per']) ? htmlspecialchars($hdr['sgst_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_sgst_val" readonly value="<?php echo isset($hdr['sgst_val']) ? htmlspecialchars($hdr['sgst_val']) : '0.00'; ?>">
                </div>

                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">IGST (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_igst_per" value="<?php echo isset($hdr['igst_per']) ? htmlspecialchars($hdr['igst_per']) : '0'; ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_igst_val" readonly value="<?php echo isset($hdr['igst_val']) ? htmlspecialchars($hdr['igst_val']) : '0.00'; ?>">
                </div>

                <div class="dsp-tax-row no-pct">
                    <span class="dsp-tax-lbl">Round Off (± ₹)</span>
                    <input type="number" step="any" class="form-control text-right" id="dsp_roundoff" value="<?php echo isset($hdr['roundoff']) ? htmlspecialchars($hdr['roundoff']) : '0.00'; ?>" oninput="recalcDspTotals(true);">
                </div>

                <?php if ($show_tcs) { ?>
                <div class="dsp-tax-row">
                    <span class="dsp-tax-lbl">TCS (% | ₹)</span>
                    <input type="number" step="any" min="0" class="form-control text-right" id="dsp_tds_per" value="<?php echo isset($hdr['tds_per']) ? htmlspecialchars($hdr['tds_per']) : htmlspecialchars($tcs_def); ?>" oninput="recalcDspTotals();">
                    <input type="number" step="any" class="form-control text-right" id="dsp_tds_val" readonly value="<?php echo isset($hdr['tds_val']) ? htmlspecialchars($hdr['tds_val']) : '0.00'; ?>">
                </div>
                <?php } else { ?>
                    <input type="hidden" id="dsp_tds_per" value="0">
                    <input type="hidden" id="dsp_tds_val" value="0.00">
                <?php } ?>

                <input type="hidden" id="dsp_grandtotal" value="<?php echo isset($hdr['grandtotal']) ? htmlspecialchars($hdr['grandtotal']) : '0.00'; ?>">

                <div class="dsp-grand-box">
                    <div>
                        <div style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--erp-accent-text);">Grand Invoice Total</div>
                        <div style="font-size:11px; color:var(--erp-text-muted);">Auto-syncs Customer Ledger &amp; FG Stock</div>
                    </div>
                    <div style="font-size:24px; font-weight:800; color:var(--erp-text-strong);" id="dsp_grand_disp">
                        ₹<?php echo !empty($hdr['grandtotal2']) ? number_format(floatval($hdr['grandtotal2']), 2) : '0.00'; ?>
                    </div>
                    <input type="hidden" id="dsp_grandtotal2" value="<?php echo isset($hdr['grandtotal2']) ? htmlspecialchars($hdr['grandtotal2']) : '0.00'; ?>">
                </div>

                <div class="d-flex justify-content-end align-items-center mt-3" style="gap:10px;">
                    <span id="dsp_wait" style="display:none; color:var(--erp-accent-text); font-size:12px; font-weight:700;">Saving invoice...</span>
                    <a class="dsp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/dispatch_list'; ?>">Cancel</a>
                    <button type="button" class="dsp-save-btn" id="dsp_save_btn" onclick="saveDispatchInvoice();">
                        <?php echo $is_edit ? 'Update Dispatch Invoice' : 'Save Dispatch &amp; Tax Invoice'; ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Row Template -->
<script type="text/template" id="dsp_row_tpl">
    <div class="dsp-item-card">
        <input type="hidden" class="dsp-ddid" value="">
        <input type="hidden" class="dsp-old-sdid" value="">
        <input type="hidden" class="dsp-old-qty" value="">
        <input type="hidden" class="dsp-old-amt" value="">
        <input type="hidden" class="dsp-spool-ids" value="">
        <input type="hidden" class="dsp-spool-nos" value="">
        <input type="hidden" class="dsp-mfg-cost" value="0">

        <div class="dsp-item-top">
            <div>
                <label class="dsp-flbl">Pending Customer Order Item *</label>
                <select class="form-control dsp-goods" onchange="onDspItemSelect(this);">
                    <option value="">-- Select Customer First --</option>
                </select>
            </div>
            <div>
                <label class="dsp-flbl">Order Qty</label>
                <input type="text" readonly class="form-control dsp-ord-qty" placeholder="0">
            </div>
            <div>
                <label class="dsp-flbl">Sent</label>
                <input type="text" readonly class="form-control dsp-sent-qty" placeholder="0">
            </div>
            <div>
                <label class="dsp-flbl">Balance</label>
                <input type="text" readonly class="form-control dsp-bal-qty" style="color:var(--erp-accent-text) !important;" placeholder="0">
            </div>
            <div>
                <label class="dsp-flbl">FG Ready</label>
                <input type="text" readonly class="form-control dsp-fg-qty" style="color:var(--erp-green) !important;" placeholder="0 Kg">
            </div>
            <div>
                <button type="button" class="dsp-rm-btn" onclick="removeDspRow(this);" title="Remove row">&times;</button>
            </div>
        </div>

        <div class="dsp-item-bot">
            <div>
                <label class="dsp-flbl">Dispatch Net (Kg) *</label>
                <input type="number" step="any" min="0" class="form-control dsp-net" style="border-color:#e37209 !important; font-weight:700;" placeholder="Enter Net Kg" oninput="recalcDspRow(this);">
            </div>
            <div>
                <label class="dsp-flbl">Gross Wt (Kg)</label>
                <input type="number" step="any" min="0" class="form-control dsp-gross" placeholder="Incl. Reel" oninput="recalcDspTotals();">
            </div>
            <div>
                <label class="dsp-flbl">Reels / Pkgs</label>
                <input type="number" min="0" class="form-control dsp-pkg" placeholder="e.g. 5" oninput="recalcDspTotals();">
            </div>
            <div>
                <label class="dsp-flbl">Packing Type</label>
                <select class="form-control dsp-pack">
                    <option value="Wooden Reel">Wooden Reel</option>
                    <option value="Reel">Reel</option>
                    <option value="Spool">Spool</option>
                    <option value="Coil">Coil</option>
                    <option value="Bundle">Bundle</option>
                </select>
            </div>
            <div>
                <label class="dsp-flbl">Reel / Batch / Heat No.</label>
                <input type="text" class="form-control dsp-batch" placeholder="e.g. R-101..105">
            </div>
            <div>
                <label class="dsp-flbl">Unit</label>
                <input type="text" class="form-control dsp-unit" value="Kgs">
            </div>
            <div>
                <label class="dsp-flbl">HSN</label>
                <input type="text" class="form-control dsp-hsn" value="7312">
            </div>
            <div>
                <label class="dsp-flbl">Rate (₹/Kg) *</label>
                <input type="number" step="any" min="0" class="form-control dsp-rate" oninput="recalcDspRow(this);">
            </div>
            <div>
                <label class="dsp-flbl">Amount (₹)</label>
                <input type="text" readonly class="form-control dsp-amt" style="color:var(--erp-green) !important; font-weight:800;" value="">
            </div>
        </div>

        <div class="dsp-spool-bar">
            <button type="button" class="dsp-spool-btn" onclick="openDspSpoolPicker(this);">
                <i class="i-Check"></i> Pick QC Spools
            </button>
            <div class="dsp-spool-disp empty">No QC spools selected yet (Click "Pick QC Spools" to compare &amp; select)</div>
            <button type="button" class="dsp-btn" style="padding:3px 8px; font-size:10.5px; display:none;" onclick="clearRowSpools(this);" title="Clear Selected Spools">Clear</button>
            <div class="dsp-mg-pill" style="font-size:11px; font-weight:800; white-space:nowrap;"></div>
        </div>
    </div>
</script>

<!-- QC Spool Picker Modal (Ascending Order + Customer Red / Orange / Green Spec Comparison) -->
<div class="dsp-modal-backdrop" id="dsp_spool_modal">
    <div class="dsp-modal-box sp-modal-box">
        <div class="dsp-sec-title" style="margin-bottom:8px;">
            <span id="sp_modal_title">Select QC Spools</span>
            <button type="button" class="dsp-btn" style="padding:2px 9px; font-size:13px;" onclick="closeDspSpoolModal();">&times;</button>
        </div>

        <!-- Customer & Internal Spec Target Strip -->
        <div id="sp_spec_banner" style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:8px 12px; margin-bottom:10px; font-size:11.5px; display:flex; flex-wrap:wrap; gap:14px; justify-content:space-between;">
            Loading specification targets...
        </div>

        <!-- Color Filter Pills + Search -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:8px;">
            <div class="d-flex flex-wrap" style="gap:6px;">
                <button type="button" class="sp-filter-pill active" id="spf_all" onclick="filterSpoolModal('all')">All (<span id="spc_all">0</span>)</button>
                <button type="button" class="sp-filter-pill" id="spf_green" onclick="filterSpoolModal('green')" style="color:var(--erp-green);">Green OK (<span id="spc_green">0</span>)</button>
                <button type="button" class="sp-filter-pill" id="spf_orange" onclick="filterSpoolModal('orange')" style="color:var(--erp-amber);">Orange Dev (<span id="spc_orange">0</span>)</button>
                <button type="button" class="sp-filter-pill" id="spf_red" onclick="filterSpoolModal('red')" style="color:var(--erp-red);">Red Fail (<span id="spc_red">0</span>)</button>
            </div>
            <div class="d-flex align-items-center" style="gap:8px;">
                <input type="text" id="sp_modal_search" class="form-control" style="width:185px; height:30px; font-size:11.5px;" placeholder="Search spool no / batch..." oninput="applySpoolModalFilters()">
                <button type="button" class="dsp-btn" style="padding:4px 9px; font-size:11px;" onclick="selectAllGreenSpools()">Select All Green</button>
            </div>
        </div>

        <div class="table-responsive" style="overflow-y:auto; max-height:46vh; border:1px solid var(--erp-border); border-radius:8px;">
            <table class="table table-sm mb-0" style="font-size:11.5px !important;">
                <thead>
                    <tr>
                        <th class="text-center" style="width:34px;">Pick</th>
                        <th>Spool No. (Asc)</th>
                        <th>Status vs Customer Spec</th>
                        <th class="text-right">Wt (Kg)</th>
                        <th class="text-right">Length (m)</th>
                        <th class="text-center">Joints</th>
                        <th class="text-right">Obs. Dia</th>
                        <th class="text-right">BL (kN)</th>
                        <th class="text-right">UTS (MPa)</th>
                        <th>Comparison / QC Notes</th>
                        <th>Date / M/C</th>
                    </tr>
                </thead>
                <tbody id="sp_modal_tbody">
                    <tr><td colspan="11" class="text-center p-3">Loading available QC spools...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap align-items-center justify-content-between mt-3" style="gap:10px; padding-top:10px; border-top:1px solid var(--erp-border);">
            <div style="font-size:12px;">
                <strong style="color:var(--erp-text-strong);">Selected: <span id="sp_sel_cnt">0</span> Spool(s)</strong>
                <span style="color:var(--erp-text-muted); margin-left:8px;">Wt: <b style="color:var(--erp-green);" id="sp_sel_wt">0.00 Kg</b></span>
                <span style="color:var(--erp-text-muted); margin-left:8px;">Len: <b style="color:var(--erp-text-strong);" id="sp_sel_len">0 m</b></span>
                <label style="display:inline-flex; align-items:center; gap:5px; margin:0 0 0 12px; font-size:11.5px; cursor:pointer; color:var(--erp-text-label);">
                    <input type="checkbox" id="sp_fill_net_chk" style="accent-color:#e37209;"> Auto-fill Dispatch Net (Kg)
                </label>
            </div>
            <div class="d-flex" style="gap:8px;">
                <button type="button" class="dsp-btn" onclick="closeDspSpoolModal()">Cancel</button>
                <button type="button" class="dsp-btn primary" onclick="applySelectedSpools()">Apply Selected Spools</button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Add Transport Modal (No Page Reload) -->
<div class="dsp-modal-backdrop" id="dsp_quick_tr_modal">
    <div class="dsp-modal-box">
        <div class="dsp-sec-title" style="margin-bottom:10px;">
            <span>Quick Add Transporter &amp; Vehicle</span>
            <button type="button" class="dsp-btn" style="padding:2px 8px; font-size:12px;" onclick="closeQuickTransportModal();">&times;</button>
        </div>
        <div class="form-row">
            <div class="col-md-8 mb-2">
                <label class="dsp-lbl">Transporter Name <span class="req">*</span></label>
                <input type="text" class="form-control" id="qt_name" placeholder="e.g. Shree Shyam Transport">
            </div>
            <div class="col-md-4 mb-2">
                <label class="dsp-lbl">Freight Terms</label>
                <select class="form-control" id="qt_freight">
                    <option value="To Pay">To Pay</option>
                    <option value="Paid">Paid</option>
                    <option value="Included in Rate">Included in Rate</option>
                </select>
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">Office Phone</label>
                <input type="text" class="form-control" id="qt_phone" placeholder="Mobile / Office">
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">GSTIN</label>
                <input type="text" class="form-control" id="qt_gst" style="text-transform:uppercase;" placeholder="Optional">
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">Vehicle No. <span class="req">*</span></label>
                <input type="text" class="form-control" id="qt_vno" style="text-transform:uppercase;" placeholder="e.g. RJ14GA4521">
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">Vehicle Type</label>
                <input type="text" class="form-control" id="qt_vtype" placeholder="e.g. 14ft Truck / Pickup">
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">Driver Name</label>
                <input type="text" class="form-control" id="qt_dname" placeholder="Driver Name">
            </div>
            <div class="col-md-6 mb-2">
                <label class="dsp-lbl">Driver Mobile</label>
                <input type="text" class="form-control" id="qt_dphone" placeholder="10-digit mobile">
            </div>
        </div>
        <div class="d-flex justify-content-end mt-2" style="gap:8px;">
            <button type="button" class="dsp-btn" onclick="closeQuickTransportModal();">Cancel</button>
            <button type="button" class="dsp-btn primary" id="qt_save_btn" onclick="saveQuickTransport();">Save &amp; Select</button>
        </div>
    </div>
</div>

<script>
    var dspOrderOptionsHtml = '';
    var dspIsIntraState = true;
    var dspRegisteredVehicles = [];
    var dspFgCostMap = <?php echo json_encode(isset($fg_cost_map) && is_array($fg_cost_map) ? $fg_cost_map : new stdClass()); ?>;

    function dspEsc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function onDspCustomerChange() {
        var cid = $('#dsp_customer_id').val();
        if (!cid) {
            $('#dsp_cust_banner').removeClass('show');
            $('#dsp_queue_card').hide();
            $('#dsp_queue_tbody').empty();
            dspOrderOptionsHtml = '<option value="">-- Select Customer First --</option>';
            $('#dsp_rows_wrap .dsp-goods').html(dspOrderOptionsHtml);
            return;
        }

        // Reset item rows to 1 fresh blank row when switching customer on new entry
        if (!$('#dsp_id').val()) {
            $('#dsp_rows_wrap').html($('#dsp_row_tpl').html());
            recalcDspTotals();
        }

        // 1. Fetch Customer Profile (GSTIN, State, Transporter, Payment Terms)
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/get_customer_dispatch_profile'; ?>", { customer_id: cid }, function(res) {
            if (res && res.status === 'success') {
                $('#dsp_cb_name').text(res.name || '');
                $('#dsp_cb_gst').text(res.gst_no || 'Unregistered');
                $('#dsp_cb_state').text(res.state || '-');
                dspIsIntraState = (parseInt(res.is_intra_state, 10) === 1);
                if (dspIsIntraState) {
                    $('#dsp_cb_gst_mode').text('Intra-State (CGST + SGST)').css({ background: 'var(--erp-green-soft)', color: 'var(--erp-green)' });
                } else {
                    $('#dsp_cb_gst_mode').text('Inter-State (IGST)').css({ background: 'var(--erp-accent-soft)', color: 'var(--erp-accent-text)' });
                }
                $('#dsp_cust_banner').addClass('show');

                if (res.place_of_supply) $('#dsp_place_of_supply').val(res.place_of_supply);
                if (res.payment_terms && !$('#dsp_payment_terms').val()) $('#dsp_payment_terms').val(res.payment_terms);
                if ($('#dsp_tds_per').length && res.tcs_per !== undefined) $('#dsp_tds_per').val(res.tcs_per);

                // Match customer's default transporter in Transport Master dropdown if none selected
                if (res.transporter_name && parseInt($('#dsp_transport_id').val(), 10) === 0) {
                    var targetTr = $.trim(res.transporter_name).toLowerCase();
                    $('#dsp_transport_id option').each(function() {
                        if ($(this).val() !== '0' && $(this).text().toLowerCase().indexOf(targetTr) !== -1) {
                            $('#dsp_transport_id').val($(this).val());
                            onDspTransportChange();
                            return false;
                        }
                    });
                    if (parseInt($('#dsp_transport_id').val(), 10) === 0) {
                        $('#dsp_transporter_name').val(res.transporter_name);
                    }
                }
            }
        }, 'json');

        // 2. Fetch Pending Customer Orders Dropdown (sorted Urgent -> Due Date -> FIFO)
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/dispatch_get_product2'; ?>", { customer_id: cid }, function(html) {
            dspOrderOptionsHtml = html || '<option value="">No Pending Orders Found</option>';
            $('#dsp_rows_wrap .dsp-goods').each(function() {
                var prev = $(this).val();
                $(this).html(dspOrderOptionsHtml);
                if (prev) $(this).val(prev);
            });
            // 3. Load Customer-Filtered Smart Dispatch Queue (with Multi-Select Checkboxes)
            loadCustomerDispatchQueue(cid);
        });
    }

    function loadCustomerDispatchQueue(cid) {
        $('#dsp_queue_card').show();
        $('#dsp_q_check_all').prop('checked', false);
        $('#dsp_queue_tbody').html('<tr><td colspan="10" class="text-center" style="color:var(--erp-text-muted); padding:10px;">Loading customer orders...</td></tr>');

        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/get_customer_dispatch_queue'; ?>", { customer_id: cid }, function(res) {
            var q = (res && res.status === 'success' && res.queue) ? res.queue : [];
            $('#dsp_q_count_badge').text(q.length + ' Pending');
            if (q.length === 0) {
                $('#dsp_queue_tbody').html('<tr><td colspan="10" class="text-center" style="color:var(--erp-text-muted); padding:12px;">No pending orders found for this customer.</td></tr>');
                updateQueueSelectedBadge();
                return;
            }
            var html = '';
            for (var i = 0; i < q.length; i++) {
                var it = q[i];
                var prColor = (it.priority === 'Urgent') ? 'var(--erp-red)' : ((it.priority === 'High') ? 'var(--erp-amber)' : 'var(--erp-cyan)');
                var dueStyle = it.is_overdue ? 'color:var(--erp-red); font-weight:700;' : '';
                var fgColor = (parseFloat(it.fg_stock) > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)';
                html += '<tr data-detail-id="' + it.details_id + '">'
                    + '<td class="text-center"><input type="checkbox" class="dsp-q-chk" data-detail-id="' + it.details_id + '" onchange="onQueueCheckToggle(this);"></td>'
                    + '<td><b style="color:' + prColor + ';">' + dspEsc(it.priority) + '</b></td>'
                    + '<td><b>' + dspEsc(it.customer_po) + '</b>' + (it.po_date_fmt ? ' <span style="color:var(--erp-text-muted);">(' + dspEsc(it.po_date_fmt) + ')</span>' : '') + '</td>'
                    + '<td><b>' + dspEsc(it.product_name) + '</b>' + (it.grade_name ? ' <span style="color:var(--erp-cyan);">(' + dspEsc(it.grade_name) + ')</span>' : '') + '</td>'
                    + '<td style="' + dueStyle + '">' + dspEsc(it.due_date_fmt) + (it.is_overdue ? ' !' : '') + '</td>'
                    + '<td class="text-right">' + parseFloat(it.order_qty || 0).toFixed(2) + '</td>'
                    + '<td class="text-right">' + parseFloat(it.send_qty || 0).toFixed(2) + '</td>'
                    + '<td class="text-right"><b style="color:var(--erp-accent-text);">' + parseFloat(it.balance_qty || 0).toFixed(2) + ' Kg</b></td>'
                    + '<td class="text-right"><b style="color:' + fgColor + ';">' + parseFloat(it.fg_stock || 0).toFixed(2) + ' Kg</b></td>'
                    + '<td class="text-right">₹' + parseFloat(it.rate || 0).toFixed(2) + '</td>'
                    + '</tr>';
            }
            $('#dsp_queue_tbody').html(html);
            syncQueueCheckboxesFromRows();
        }, 'json');
    }

    function onQueueCheckToggle(chk) {
        var $chk = $(chk);
        var detId = String($chk.attr('data-detail-id') || '');
        if (!detId) return;

        if ($chk.is(':checked')) {
            $chk.closest('tr').addClass('dsp-q-row-picked');
            // Check if already present in rows
            var exists = false;
            $('#dsp_rows_wrap .dsp-goods').each(function() {
                if (String($(this).val()) === detId) { exists = true; return false; }
            });
            if (!exists) {
                var $targetCard = null;
                $('#dsp_rows_wrap .dsp-item-card').each(function() {
                    if (!$(this).find('.dsp-goods').val()) {
                        $targetCard = $(this);
                        return false;
                    }
                });
                if (!$targetCard) {
                    addDspRow();
                    $targetCard = $('#dsp_rows_wrap .dsp-item-card:last');
                }
                var $sel = $targetCard.find('.dsp-goods');
                $sel.val(detId);
                onDspItemSelect($sel[0]);
            }
        } else {
            $chk.closest('tr').removeClass('dsp-q-row-picked');
            var $matchCard = null;
            $('#dsp_rows_wrap .dsp-item-card').each(function() {
                if (String($(this).find('.dsp-goods').val()) === detId) {
                    $matchCard = $(this);
                    return false;
                }
            });
            if ($matchCard) {
                if ($('#dsp_rows_wrap .dsp-item-card').length > 1) {
                    $matchCard.remove();
                } else {
                    $matchCard.find('.dsp-goods').val('');
                    $matchCard.find('.dsp-ord-qty, .dsp-sent-qty, .dsp-bal-qty, .dsp-fg-qty, .dsp-net, .dsp-gross, .dsp-pkg, .dsp-batch, .dsp-rate, .dsp-amt').val('');
                }
                recalcDspTotals();
            }
        }
        updateQueueSelectedBadge();
    }

    function toggleAllQueueItems(masterChk) {
        var isChecked = $(masterChk).is(':checked');
        $('#dsp_queue_tbody .dsp-q-chk').each(function() {
            if ($(this).is(':checked') !== isChecked) {
                $(this).prop('checked', isChecked);
                onQueueCheckToggle(this);
            }
        });
    }

    function syncQueueCheckboxesFromRows() {
        var pickedMap = {};
        $('#dsp_rows_wrap .dsp-goods').each(function() {
            var v = String($(this).val() || '');
            if (v) pickedMap[v] = true;
        });
        $('#dsp_queue_tbody .dsp-q-chk').each(function() {
            var d = String($(this).attr('data-detail-id') || '');
            var isP = !!pickedMap[d];
            $(this).prop('checked', isP);
            $(this).closest('tr').toggleClass('dsp-q-row-picked', isP);
        });
        updateQueueSelectedBadge();
    }

    function updateQueueSelectedBadge() {
        var total = $('#dsp_queue_tbody .dsp-q-chk').length;
        var checked = $('#dsp_queue_tbody .dsp-q-chk:checked').length;
        $('#dsp_q_check_all').prop('checked', total > 0 && checked === total);
        if (checked > 0) {
            $('#dsp_q_selected_badge').text(checked + ' Selected').show();
        } else {
            $('#dsp_q_selected_badge').hide();
        }
    }

    // Transport Master Selection (Zero Page Reload via AJAX)
    function onDspTransportChange(preserveVehicleNo) {
        var tid = parseInt($('#dsp_transport_id').val(), 10) || 0;
        var $vsel = $('#dsp_vehicle_select');
        dspRegisteredVehicles = [];

        if (tid <= 0) {
            $('#dsp_tr_info').removeClass('show');
            $vsel.html('<option value="">-- Select Transporter First / Enter Manually --</option>');
            return;
        }

        jQuery.post("<?php echo base_url() . 'index.php/Transport/get_transport'; ?>", { id: tid, active_only: 1 }, function(res) {
            if (!res || res.status !== 'success') return;
            var t = res.transport;
            var vehs = res.vehicles || [];
            dspRegisteredVehicles = vehs;

            $('#dsp_transporter_name').val(t.transporter_name || '');
            $('#dsp_tr_info_name').text(t.transporter_name || '');
            $('#dsp_tr_info_phone').text(t.phone ? (' • ' + t.phone) : '');
            $('#dsp_tr_info_gst').text(t.gst_no ? ('GST: ' + t.gst_no) : '');
            $('#dsp_tr_info').addClass('show');

            if (t.default_freight_type && !preserveVehicleNo) {
                var ft = t.default_freight_type === 'Included' ? 'Included in Rate' : t.default_freight_type;
                if ($('#dsp_freight_type option[value="' + ft + '"]').length) {
                    $('#dsp_freight_type').val(ft);
                }
            }

            var opts = '<option value="">-- Select Registered Vehicle (' + vehs.length + ') --</option>';
            for (var i = 0; i < vehs.length; i++) {
                var v = vehs[i];
                var lbl = v.vehicle_no
                    + (v.vehicle_type ? ' (' + v.vehicle_type + ')' : '')
                    + (v.driver_name ? ' — ' + v.driver_name : '')
                    + (v.driver_phone ? ' [' + v.driver_phone + ']' : '');
                opts += '<option value="' + v.id + '">' + dspEsc(lbl) + '</option>';
            }
            opts += '<option value="__manual__">+ Manual / Other Vehicle</option>';
            $vsel.html(opts);

            if (preserveVehicleNo) {
                var curV = $.trim(preserveVehicleNo).toUpperCase();
                for (var j = 0; j < vehs.length; j++) {
                    if ($.trim(vehs[j].vehicle_no).toUpperCase() === curV) {
                        $vsel.val(String(vehs[j].id));
                        break;
                    }
                }
            } else if (vehs.length > 0) {
                // Auto-select first registered vehicle & populate Vehicle No. + Driver Name + Driver Phone
                $vsel.val(String(vehs[0].id));
                onDspVehicleSelect();
            } else {
                $('#dsp_vehicle_no').val('');
                $('#dsp_driver_name').val('');
                $('#dsp_driver_phone').val('');
            }
        }, 'json');
    }

    function onDspVehicleSelect() {
        var vid = $('#dsp_vehicle_select').val();
        if (!vid || vid === '__manual__') {
            if (vid === '__manual__') {
                $('#dsp_vehicle_no').val('').focus();
                $('#dsp_driver_name').val('');
                $('#dsp_driver_phone').val('');
            }
            return;
        }
        var idNum = parseInt(vid, 10);
        for (var i = 0; i < dspRegisteredVehicles.length; i++) {
            var v = dspRegisteredVehicles[i];
            if (parseInt(v.id, 10) === idNum) {
                $('#dsp_vehicle_no').val(v.vehicle_no || '');
                $('#dsp_driver_name').val(v.driver_name || '');
                $('#dsp_driver_phone').val(v.driver_phone || '');
                return;
            }
        }
    }

    function refreshDspTransports() {
        var curTid = $('#dsp_transport_id').val() || '0';
        jQuery.getJSON("<?php echo base_url() . 'index.php/Transport/list_active_json'; ?>", function(res) {
            if (!res || res.status !== 'success') return;
            var list = res.transports || [];
            var opts = '<option value="0">-- Select Registered Transporter --</option>';
            for (var i = 0; i < list.length; i++) {
                var tr = list[i];
                opts += '<option value="' + tr.id + '">' + dspEsc(tr.transporter_name + (tr.city ? ' (' + tr.city + ')' : '')) + '</option>';
            }
            $('#dsp_transport_id').html(opts).val(curTid);
            if (parseInt(curTid, 10) > 0) {
                onDspTransportChange($('#dsp_vehicle_no').val());
            }
            if (typeof fun_message === 'function') {
                fun_message('info', 'Refreshed', list.length + ' active transporter(s) loaded', 'toast-bottom-right');
            }
        });
    }

    function openQuickTransportModal() {
        $('#qt_name, #qt_phone, #qt_gst, #qt_vno, #qt_vtype, #qt_dname, #qt_dphone').val('');
        $('#qt_freight').val('To Pay');
        $('#dsp_quick_tr_modal').addClass('open');
        setTimeout(function() { $('#qt_name').focus(); }, 60);
    }

    function closeQuickTransportModal() {
        $('#dsp_quick_tr_modal').removeClass('open');
    }

    function saveQuickTransport() {
        var name = $.trim($('#qt_name').val() || '');
        var vno = $.trim($('#qt_vno').val() || '');
        if (!name) { alert('Enter Transporter Name'); $('#qt_name').focus(); return; }
        if (!vno) { alert('Enter Vehicle No.'); $('#qt_vno').focus(); return; }

        var vehs = [{
            id: 0,
            vehicle_no: vno.toUpperCase(),
            vehicle_type: $.trim($('#qt_vtype').val() || ''),
            driver_name: $.trim($('#qt_dname').val() || ''),
            driver_phone: $.trim($('#qt_dphone').val() || ''),
            status: 'Active'
        }];

        $('#qt_save_btn').prop('disabled', true).text('Saving...');
        jQuery.post("<?php echo base_url() . 'index.php/Transport/save'; ?>", {
            id: 0,
            transporter_name: name,
            status: 'Active',
            phone: $.trim($('#qt_phone').val() || ''),
            gst_no: $.trim($('#qt_gst').val() || ''),
            default_freight_type: $('#qt_freight').val(),
            vehicles_json: JSON.stringify(vehs)
        }, function(res) {
            $('#qt_save_btn').prop('disabled', false).text('Save & Select');
            if (res && res.status === 'success') {
                var t = res.transport;
                var newOpt = '<option value="' + t.id + '">' + dspEsc(t.transporter_name) + '</option>';
                $('#dsp_transport_id').append(newOpt).val(String(t.id));
                closeQuickTransportModal();
                onDspTransportChange();
                if (typeof fun_message === 'function') {
                    fun_message('success', 'Transport Added', t.transporter_name + ' added & selected!', 'toast-bottom-right');
                }
            } else {
                alert((res && res.message) ? res.message : 'Unable to save transporter');
            }
        }, 'json');
    }

    function onDspItemSelect(sel) {
        var $sel = $(sel);
        var $card = $sel.closest('.dsp-item-card');
        var detId = $sel.val();
        var cid = $('#dsp_customer_id').val();
        syncQueueCheckboxesFromRows();
        if (!detId || !cid) return;

        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/dispatch_get_product_details'; ?>", {
            cust_sech_details_id: detId,
            customer_id: cid,
            po_no: '',
            bill_type: 1,
            discount_offer: $('#dsp_discount_offer').val() || ''
        }, function(data) {
            var p = (data || '').split('~');
            if (p.length < 5) return;
            var ordQty = parseFloat(p[0]) || 0;
            var sentQty = parseFloat(p[1]) || 0;
            var bal = Math.max(0, ordQty - sentQty);
            var rate = parseFloat(p[2]) || 0;
            var hsn = p[3] || '7312';
            var unit = p[4] || 'Kgs';
            var sgst = parseFloat(p[5]) || 9;
            var cgst = parseFloat(p[6]) || 9;
            var igst = parseFloat(p[7]) || 18;
            var isIntra = (p[8] === 'Yes') || dspIsIntraState;
            var packType = p[9] || 'Wooden Reel';
            var fgAvail = parseFloat(p[10]) || 0;
            var mfgCost = parseFloat(p[11]) || 0;
            var prodId = parseInt(p[12] || 0, 10) || 0;
            if (mfgCost <= 0 && prodId > 0 && dspFgCostMap[prodId]) {
                mfgCost = parseFloat(dspFgCostMap[prodId].mfg_cost_kg) || 0;
            }

            $card.find('.dsp-ord-qty').val(ordQty.toFixed(2));
            $card.find('.dsp-sent-qty').val(sentQty.toFixed(2));
            $card.find('.dsp-bal-qty').val(bal.toFixed(2));
            $card.find('.dsp-fg-qty').val(fgAvail.toFixed(2) + ' Kg');
            $card.find('.dsp-rate').val(rate > 0 ? rate : '');
            $card.find('.dsp-hsn').val(hsn);
            $card.find('.dsp-unit').val(unit);
            $card.find('.dsp-mfg-cost').val(mfgCost > 0 ? mfgCost.toFixed(2) : '0');
            if ($card.find('.dsp-pack option[value="' + packType + '"]').length) {
                $card.find('.dsp-pack').val(packType);
            }

            // Dispatch Net (Kg) intentionally left blank for manual entry

            if ($('#dsp_isexport').val() === 'Yes') {
                $('#dsp_cgst_per').val(0); $('#dsp_sgst_per').val(0); $('#dsp_igst_per').val(0);
            } else if (isIntra) {
                $('#dsp_cgst_per').val(cgst); $('#dsp_sgst_per').val(sgst); $('#dsp_igst_per').val(0);
            } else {
                $('#dsp_cgst_per').val(0); $('#dsp_sgst_per').val(0); $('#dsp_igst_per').val(igst);
            }
            recalcDspRow(sel);
        });
    }

    function addDspRow() {
        var $row = $($('#dsp_row_tpl').html());
        if (dspOrderOptionsHtml) {
            $row.find('.dsp-goods').html(dspOrderOptionsHtml);
        }
        $('#dsp_rows_wrap').append($row);
    }

    function removeDspRow(btn) {
        var $card = $(btn).closest('.dsp-item-card');
        if ($('#dsp_rows_wrap .dsp-item-card').length <= 1) {
            $card.find('.dsp-goods').val('');
            $card.find('.dsp-ord-qty, .dsp-sent-qty, .dsp-bal-qty, .dsp-fg-qty, .dsp-net, .dsp-gross, .dsp-pkg, .dsp-batch, .dsp-rate, .dsp-amt, .dsp-spool-ids, .dsp-spool-nos').val('');
            $card.find('.dsp-mfg-cost').val('0');
            $card.find('.dsp-mg-pill').empty();
            $card.find('.dsp-spool-disp').addClass('empty').text('No QC spools selected yet (Click "Pick QC Spools" to compare & select)');
            $card.find('.dsp-spool-bar .dsp-btn').hide();
            syncQueueCheckboxesFromRows();
            recalcDspTotals();
            return;
        }
        $card.remove();
        syncQueueCheckboxesFromRows();
        recalcDspTotals();
    }

    function recalcDspRow(el) {
        var $card = $(el).closest('.dsp-item-card');
        var net = parseFloat($card.find('.dsp-net').val()) || 0;
        var rate = parseFloat($card.find('.dsp-rate').val()) || 0;
        var amt = (net > 0 && rate > 0) ? (net * rate) : 0;
        $card.find('.dsp-amt').val(amt.toFixed(2));
        recalcDspTotals();
    }

    function recalcDspTotals(manualRound) {
        var totNet = 0, totGross = 0, totPkg = 0, subAmt = 0;
        $('#dsp_rows_wrap .dsp-item-card').each(function() {
            totNet += parseFloat($(this).find('.dsp-net').val()) || 0;
            totGross += parseFloat($(this).find('.dsp-gross').val()) || 0;
            totPkg += parseInt($(this).find('.dsp-pkg').val(), 10) || 0;
            subAmt += parseFloat($(this).find('.dsp-amt').val()) || 0;
        });

        $('#dsp_sum_net').text(totNet.toFixed(2) + ' Kg');
        $('#dsp_sum_gross').text(totGross.toFixed(2) + ' Kg');
        $('#dsp_sum_pkg').text(totPkg);
        $('#dsp_sum_amt').text('₹' + subAmt.toFixed(2));
        $('#dsp_total_old').val(subAmt.toFixed(2));

        var discPer = parseFloat($('#dsp_other_discount_per').val()) || 0;
        var discVal = (subAmt * discPer) / 100;
        $('#dsp_discount').val(discVal.toFixed(2));

        var todPer = parseFloat($('#dsp_tod_per').val()) || 0;
        var todVal = (totNet * todPer);
        $('#dsp_tod_cost_val').val(todVal.toFixed(2));

        // Live Effective Net Realization Margin Guard (after Cash Discount % & TOD)
        var estProfit = 0;
        var hasCostRow = false;
        $('#dsp_rows_wrap .dsp-item-card').each(function() {
            var $c = $(this);
            var netKg = parseFloat($c.find('.dsp-net').val()) || 0;
            var rt = parseFloat($c.find('.dsp-rate').val()) || 0;
            var mfg = parseFloat($c.find('.dsp-mfg-cost').val()) || 0;
            var $mg = $c.find('.dsp-mg-pill');
            if (mfg > 0 && rt > 0) {
                var effRate = (rt * (1 - discPer / 100.0)) - todPer;
                var diffKg = effRate - mfg;
                var mpct = effRate > 0 ? ((diffKg / effRate) * 100.0) : -100.0;
                if (netKg > 0) {
                    hasCostRow = true;
                    estProfit += (netKg * diffKg);
                }
                if (effRate < mfg) {
                    $mg.html('<span style="padding:2px 8px; border-radius:999px; background:var(--erp-red-soft); color:var(--erp-red);">🔴 LOSS -₹' + Math.abs(diffKg).toFixed(2) + '/Kg (Net ₹' + effRate.toFixed(2) + ' vs Cost ₹' + mfg.toFixed(2) + ')</span>');
                } else if (mpct < 10) {
                    $mg.html('<span style="padding:2px 8px; border-radius:999px; background:var(--erp-amber-soft); color:var(--erp-amber);">🟠 Low +' + mpct.toFixed(1) + '% (Net ₹' + effRate.toFixed(2) + ' vs Cost ₹' + mfg.toFixed(2) + ')</span>');
                } else {
                    $mg.html('<span style="padding:2px 8px; border-radius:999px; background:var(--erp-green-soft); color:var(--erp-green);">🟢 +' + mpct.toFixed(1) + '% (+₹' + diffKg.toFixed(2) + '/Kg)</span>');
                }
            } else {
                $mg.empty();
            }
        });
        if (hasCostRow) {
            var pSign = estProfit >= 0 ? '+' : '-';
            $('#dsp_sum_profit').text(pSign + '₹' + Math.abs(estProfit).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
                .css('color', estProfit >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
        } else {
            $('#dsp_sum_profit').text('₹0.00').css('color', 'var(--erp-text-muted)');
        }

        var amortPer = parseFloat($('#dsp_amort_per').val()) || 0;
        var amortVal = (totNet * amortPer);
        $('#dsp_amort_val').val(amortVal.toFixed(2));

        var ffc = parseFloat($('#dsp_ffc_amt').val()) || 0;
        var lab = parseFloat($('#dsp_laber_charge').val()) || 0;
        var taxable = Math.max(0, subAmt - discVal - todVal + amortVal + ffc + lab);
        $('#dsp_taxable_amt').val(taxable.toFixed(2));

        var isExp = ($('#dsp_isexport').val() === 'Yes');
        var cgstP = isExp ? 0 : (parseFloat($('#dsp_cgst_per').val()) || 0);
        var sgstP = isExp ? 0 : (parseFloat($('#dsp_sgst_per').val()) || 0);
        var igstP = isExp ? 0 : (parseFloat($('#dsp_igst_per').val()) || 0);
        if (isExp) { $('#dsp_cgst_per').val(0); $('#dsp_sgst_per').val(0); $('#dsp_igst_per').val(0); }

        var cgstV = (taxable * cgstP) / 100;
        var sgstV = (taxable * sgstP) / 100;
        var igstV = (taxable * igstP) / 100;
        $('#dsp_cgst_val').val(cgstV.toFixed(2));
        $('#dsp_sgst_val').val(sgstV.toFixed(2));
        $('#dsp_igst_val').val(igstV.toFixed(2));

        var rawTotal = taxable + cgstV + sgstV + igstV;
        var roundOff = 0;
        if (manualRound) {
            roundOff = parseFloat($('#dsp_roundoff').val()) || 0;
        } else {
            roundOff = Math.round(rawTotal) - rawTotal;
            $('#dsp_roundoff').val(roundOff.toFixed(2));
        }

        var grand1 = rawTotal + roundOff;
        $('#dsp_grandtotal').val(grand1.toFixed(2));

        var tcsP = parseFloat($('#dsp_tds_per').val()) || 0;
        var tcsV = (grand1 * tcsP) / 100;
        $('#dsp_tds_val').val(tcsV.toFixed(2));

        var grand2 = grand1 + tcsV;
        $('#dsp_grandtotal2').val(grand2.toFixed(2));
        $('#dsp_grand_disp').text('₹' + grand2.toFixed(2));
    }

    function saveDispatchInvoice() {
        var entry_date = $.trim($('#dsp_entry_date').val() || '');
        var invoice_no = $.trim($('#dsp_invoice_no').val() || '');
        var customer_id = $('#dsp_customer_id').val();
        var transport_mode = $.trim($('#dsp_transport_mode').val() || '');
        var vehicle_no = $.trim($('#dsp_vehicle_no').val() || '');
        var place_of_supply = $.trim($('#dsp_place_of_supply').val() || '');
        var isexport = $('#dsp_isexport').val() || 'No';

        if (!entry_date) { alert('Select Dispatch Date'); $('#dsp_entry_date').focus(); return; }
        if (!invoice_no) { alert('Enter Invoice No.'); $('#dsp_invoice_no').focus(); return; }
        if (!customer_id) { alert('Select Customer'); $('#dsp_customer_id').focus(); return; }
        if (!vehicle_no) { alert('Enter Vehicle No.'); $('#dsp_vehicle_no').focus(); return; }
        if (!place_of_supply) { alert('Enter Place of Supply'); $('#dsp_place_of_supply').focus(); return; }

        var ddids = [''], oldg = [''], oldq = [''], olda = [''], goods = [''], nets = [''], units = [''], hsns = [''], pkgs = [''], packs = [''], gross = [''], batches = [''], spIds = [''], spNos = [''], prices = [''], amts = [''];
        var validLines = 0;
        $('#dsp_rows_wrap .dsp-item-card').each(function() {
            var g = $(this).find('.dsp-goods').val();
            var n = parseFloat($(this).find('.dsp-net').val()) || 0;
            var a = parseFloat($(this).find('.dsp-amt').val()) || 0;
            if (g && n > 0) {
                validLines++;
                ddids.push($(this).find('.dsp-ddid').val() || '');
                oldg.push($(this).find('.dsp-old-sdid').val() || '');
                oldq.push($(this).find('.dsp-old-qty').val() || '0');
                olda.push($(this).find('.dsp-old-amt').val() || '0');
                goods.push(g);
                nets.push(n);
                units.push($(this).find('.dsp-unit').val() || 'Kgs');
                hsns.push($(this).find('.dsp-hsn').val() || '7312');
                pkgs.push($(this).find('.dsp-pkg').val() || '0');
                packs.push($(this).find('.dsp-pack').val() || 'Wooden Reel');
                gross.push($(this).find('.dsp-gross').val() || '0');
                batches.push(($(this).find('.dsp-batch').val() || '').replace(/~/g, ' '));
                spIds.push(($(this).find('.dsp-spool-ids').val() || '').replace(/~/g, ''));
                spNos.push(($(this).find('.dsp-spool-nos').val() || '').replace(/~/g, ' '));
                prices.push($(this).find('.dsp-rate').val() || '0');
                amts.push(a.toFixed(2));
            }
        });

        if (validLines === 0) {
            alert('Please select at least one Pending Order Item and enter Dispatch Net (Kg).');
            return;
        }

        var billType = $('#dsp_type_of_bill').val() || 'Tax Invoice';
        var taxableAmt = parseFloat($('#dsp_taxable_amt').val()) || 0;
        var totGst = (parseFloat($('#dsp_cgst_val').val()) || 0) + (parseFloat($('#dsp_sgst_val').val()) || 0) + (parseFloat($('#dsp_igst_val').val()) || 0);
        if (taxableAmt > 0 && isexport === 'No' && billType === 'Tax Invoice' && totGst <= 0) {
            alert('Please enter CGST/SGST or IGST % for domestic Tax Invoice.');
            return;
        }

        // Effective Net Realization Margin Guard before billing at a loss
        if (($('#dsp_is_it_cancel').val() || '0') === '0' && billType === 'Tax Invoice') {
            var discPerChk = parseFloat($('#dsp_other_discount_per').val()) || 0;
            var todPerChk = parseFloat($('#dsp_tod_per').val()) || 0;
            var lossRows = [];
            var totBillLoss = 0;
            $('#dsp_rows_wrap .dsp-item-card').each(function() {
                var g = $(this).find('.dsp-goods').val();
                var n = parseFloat($(this).find('.dsp-net').val()) || 0;
                var rt = parseFloat($(this).find('.dsp-rate').val()) || 0;
                var mfg = parseFloat($(this).find('.dsp-mfg-cost').val()) || 0;
                if (g && n > 0 && mfg > 0) {
                    var effRt = (rt * (1 - discPerChk / 100.0)) - todPerChk;
                    if (effRt < mfg) {
                        var lbl = $.trim($(this).find('.dsp-goods option:selected').text() || ('Item #' + g)).split('|')[0];
                        var lkg = mfg - effRt;
                        totBillLoss += (n * lkg);
                        lossRows.push('• ' + $.trim(lbl) + ': Net Realiz. ₹' + effRt.toFixed(2) + '/Kg vs Floor Cost ₹' + mfg.toFixed(2) + '/Kg (-₹' + lkg.toFixed(2) + '/Kg)');
                    }
                }
            });
            if (lossRows.length > 0) {
                var okLoss = confirm(
                    '🛡️ MARGIN GUARD ALERT — BILLING BELOW FLOOR MFG COST!\n' +
                    '(Effective Net Realization after Cash Discount ' + discPerChk + '% & TOD)\n\n' +
                    lossRows.join('\n') +
                    '\n\nEstimated Invoice Loss: -₹' + Math.round(totBillLoss).toLocaleString('en-IN') +
                    '\n\nDo you still want to generate this dispatch invoice at a loss?'
                );
                if (!okLoss) return;
            }
        }

        $('#dsp_wait').show();
        $('#dsp_save_btn').prop('disabled', true);

        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/add_dispatch_save'; ?>", {
            id: $('#dsp_id').val(),
            old_grand_total_amt: $('#dsp_old_grand_total').val(),
            entry_date: entry_date,
            type_of_bill: $('#dsp_type_of_bill').val(),
            invoice_no: invoice_no,
            customer_id: customer_id,
            po_no: '',
            transport_mode: transport_mode,
            transport_id: $('#dsp_transport_id').val() || 0,
            vehicle_no: vehicle_no,
            place_of_supply: place_of_supply,
            transporter_name: $('#dsp_transporter_name').val(),
            lr_no: $('#dsp_lr_no').val(),
            lr_date: $('#dsp_lr_date').val(),
            eway_bill_no: $('#dsp_eway_bill_no').val(),
            driver_name: $('#dsp_driver_name').val(),
            driver_phone: $('#dsp_driver_phone').val(),
            freight_type: $('#dsp_freight_type').val(),
            payment_terms: $('#dsp_payment_terms').val(),
            tc_no: $('#dsp_tc_no').val(),
            discount_offer: $('#dsp_discount_offer').val(),
            isexport: isexport,
            is_it_cancel: $('#dsp_is_it_cancel').val() || '0',

            dispatch_details_id: ddids.join('~'),
            oldgoodsid: oldg.join('~'),
            oldqty: oldq.join('~'),
            oldamt: olda.join('~'),
            goods: goods.join('~'),
            amount_weight: nets.join('~'),
            unitname: units.join('~'),
            hsn: hsns.join('~'),
            package: pkgs.join('~'),
            packing_type: packs.join('~'),
            gross_weight: gross.join('~'),
            spool_batch_no: batches.join('~'),
            spool_ids: spIds.join('~'),
            spool_nos: spNos.join('~'),
            price: prices.join('~'),
            total_amount: amts.join('~'),

            total_old: $('#dsp_total_old').val(),
            other_discount_per: $('#dsp_other_discount_per').val() || 0,
            discount: $('#dsp_discount').val() || 0,
            tod_per: $('#dsp_tod_per').val() || 0,
            tod_cost_val: $('#dsp_tod_cost_val').val() || 0,
            amortisation_cost_per: $('#dsp_amort_per').val() || 0,
            amortisation_cost_val: $('#dsp_amort_val').val() || 0,
            taxable_amt: $('#dsp_taxable_amt').val() || 0,
            ffc_amt: $('#dsp_ffc_amt').val() || 0,
            laber_charge: $('#dsp_laber_charge').val() || 0,
            sgst_per: $('#dsp_sgst_per').val() || 0,
            cgst_per: $('#dsp_cgst_per').val() || 0,
            igst_per: $('#dsp_igst_per').val() || 0,
            sgst_val: $('#dsp_sgst_val').val() || 0,
            cgst_val: $('#dsp_cgst_val').val() || 0,
            igst_val: $('#dsp_igst_val').val() || 0,
            tds_per: $('#dsp_tds_per').val() || 0,
            tds_val: $('#dsp_tds_val').val() || 0,
            roundoff: $('#dsp_roundoff').val() || 0,
            grandtotal: $('#dsp_grandtotal').val() || 0,
            grandtotal2: $('#dsp_grandtotal2').val() || 0,
            reel_id: $('#dsp_reel_id').val() || 0,
            reel_qty: $('#dsp_reel_qty').val() || 0,
            reel_due_date: $('#dsp_reel_due_date').val() || '',
            remarks: $('#dsp_remarks').val()
        }, function(resp) {
            var r = $.trim(resp);
            $('#dsp_wait').hide();
            if (r === 'Save' || r === 'Update') {
                if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                if (typeof fun_message === 'function') fun_message('success', r, 'Dispatch Invoice Saved Successfully', 'toast-bottom-right');
                showPage('Dispatch/dispatch_list');
            } else {
                alert('Error: ' + r);
                $('#dsp_save_btn').prop('disabled', false);
            }
        });
    }

    // =========================================================================
    // QC SPOOL PICKER POPUP (Ascending Order + Red / Orange / Green Spec Compare)
    // =========================================================================
    var dspActiveSpoolCard = null;
    var dspSpoolCache = [];
    var dspSpoolColorFilter = 'all';

    function openDspSpoolPicker(btn) {
        var $card = $(btn).closest('.dsp-item-card');
        var sdid = parseInt($card.find('.dsp-goods').val(), 10) || 0;
        var cid = parseInt($('#dsp_customer_id').val(), 10) || 0;
        var did = parseInt($('#dsp_id').val(), 10) || 0;
        if (cid <= 0) { alert('Please select a Customer first.'); return; }
        if (sdid <= 0) { alert('Please select a Pending Customer Order Item in this row first.'); return; }

        dspActiveSpoolCard = $card;
        dspSpoolColorFilter = 'all';
        $('#sp_modal_search').val('');
        $('.sp-filter-pill').removeClass('active');
        $('#spf_all').addClass('active');
        $('#sp_modal_title').text('Loading Available QC Spools...');
        $('#sp_spec_banner').text('Loading specification targets...');
        $('#sp_modal_tbody').html('<tr><td colspan="11" class="text-center p-3">Loading available QC spools...</td></tr>');
        $('#dsp_spool_modal').addClass('open');

        // Collect spool IDs already picked in OTHER item rows of this same dispatch (prevent double-pick)
        var otherUsedMap = {};
        $('#dsp_rows_wrap .dsp-item-card').each(function() {
            if (this === $card[0]) return;
            var csv = ($(this).find('.dsp-spool-ids').val() || '').split(',');
            for (var i = 0; i < csv.length; i++) {
                var idn = parseInt(csv[i], 10) || 0;
                if (idn > 0) otherUsedMap[idn] = true;
            }
        });

        // Currently selected IDs on THIS row
        var curSelMap = {};
        var curCsv = ($card.find('.dsp-spool-ids').val() || '').split(',');
        for (var k = 0; k < curCsv.length; k++) {
            var cidn = parseInt(curCsv[k], 10) || 0;
            if (cidn > 0) curSelMap[cidn] = true;
        }

        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/get_available_spools'; ?>", {
            schedule_details_id: sdid,
            customer_id: cid,
            dispatch_id: did
        }, function(res) {
            if (!res || res.status !== 'success') {
                $('#sp_modal_tbody').html('<tr><td colspan="11" class="text-center text-danger p-3">' + dspEsc((res && res.message) ? res.message : 'Could not load spools') + '</td></tr>');
                return;
            }
            dspSpoolCache = res.spools || [];
            var ttl = (res.product_name || 'Item') + (res.grade_name ? ' (' + res.grade_name + ')' : '') + ' — Spools for ' + (res.customer_name || 'Customer');
            $('#sp_modal_title').text(ttl);

            // Render spec comparison banner
            var sb = '';
            if (res.int_spec) {
                sb += '<div><b>Internal Spec (' + dspEsc(res.int_spec.spec_code) + '):</b> Dia ' + parseFloat(res.int_spec.min_size).toFixed(3) + '–' + parseFloat(res.int_spec.max_size).toFixed(3) + ' mm | Min BL <b>' + parseFloat(res.int_spec.bl_min_kn).toFixed(3) + ' kN</b> (' + parseFloat(res.int_spec.uts_min).toFixed(0) + ' MPa)</div>';
            } else {
                sb += '<div style="color:var(--erp-text-muted);">No Internal Spec configured</div>';
            }
            if (res.ext_spec) {
                sb += '<div style="color:var(--erp-accent-text);"><b>' + dspEsc(res.customer_name) + ' External Spec:</b> Dia ' + parseFloat(res.ext_spec.min_size).toFixed(3) + '–' + parseFloat(res.ext_spec.max_size).toFixed(3) + ' mm | Min BL <b>' + parseFloat(res.ext_spec.bl_min_kn).toFixed(3) + ' kN</b> (' + parseFloat(res.ext_spec.uts_min).toFixed(0) + ' MPa)</div>';
            } else {
                sb += '<div style="color:var(--erp-text-muted);">No custom External Spec for ' + dspEsc(res.customer_name || 'this customer') + ' (using Internal Spec)</div>';
            }
            $('#sp_spec_banner').html(sb);

            var cntG = 0, cntO = 0, cntR = 0;
            var html = '';
            if (!dspSpoolCache.length) {
                html = '<tr><td colspan="11" class="text-center p-4" style="color:var(--erp-text-muted);">No available QC-tested spools found for this Product &amp; Grade. (Already dispatched spools are automatically hidden.)</td></tr>';
            } else {
                for (var i = 0; i < dspSpoolCache.length; i++) {
                    var s = dspSpoolCache[i];
                    if (s.color === 'green') cntG++;
                    else if (s.color === 'orange') cntO++;
                    else cntR++;

                    var isUsedOther = !!otherUsedMap[s.id];
                    var isChecked = !!curSelMap[s.id];
                    html += '<tr class="sp-pick-row sp-row-' + s.color + '" data-color="' + s.color + '" data-search="' + dspEsc((s.coil_no + ' ' + s.qc_batch_no + ' ' + s.mc_name + ' ' + s.compare_notes).toLowerCase()) + '">' +
                        '<td class="text-center">' +
                            '<input type="checkbox" class="dsp-q-chk sp-pick-chk" data-id="' + s.id + '" data-no="' + dspEsc(s.coil_no) + '" data-wt="' + s.coil_weight + '" data-len="' + (s.length_mtr || 0) + '" data-color="' + s.color + '"' +
                            (isChecked ? ' checked' : '') + (isUsedOther ? ' disabled title="Already selected in another row"' : '') + ' onchange="updateSpoolSelStats()">' +
                        '</td>' +
                        '<td style="font-weight:800; color:var(--erp-text-strong); white-space:nowrap;">' + dspEsc(s.coil_no) + (isUsedOther ? ' <small style="color:var(--erp-text-muted);">(Other row)</small>' : '') + '</td>' +
                        '<td><span class="sp-badge ' + s.color + '">' + dspEsc(s.color_label) + '</span></td>' +
                        '<td class="text-right" style="font-weight:700;">' + parseFloat(s.coil_weight || 0).toFixed(2) + '</td>' +
                        '<td class="text-right">' + (parseFloat(s.length_mtr || 0) > 0 ? parseFloat(s.length_mtr).toFixed(0) + ' m' : '-') + '</td>' +
                        '<td class="text-center" style="font-weight:700;">' + parseInt(s.no_of_joints || 0, 10) + '</td>' +
                        '<td class="text-right">' + dspEsc(s.finish_size) + ' mm</td>' +
                        '<td class="text-right" style="white-space:nowrap;"><b>' + dspEsc(s.breaking_load_kn) + ' kN</b></td>' +
                        '<td class="text-right">' + parseFloat(s.uts || 0).toFixed(0) + '</td>' +
                        '<td style="font-size:11px; color:' + (s.color === 'red' ? 'var(--erp-red)' : (s.color === 'orange' ? 'var(--erp-amber)' : 'var(--erp-green)')) + ';">' + dspEsc(s.compare_notes || 'All parameters within spec') + '</td>' +
                        '<td style="white-space:nowrap; font-size:10.5px; color:var(--erp-text-muted);">' + dspEsc(s.entry_date) + '<div>' + dspEsc(s.mc_name) + '</div></td>' +
                    '</tr>';
                }
            }
            $('#spc_all').text(dspSpoolCache.length);
            $('#spc_green').text(cntG);
            $('#spc_orange').text(cntO);
            $('#spc_red').text(cntR);
            $('#sp_modal_tbody').html(html);
            updateSpoolSelStats();
        }, 'json');
    }

    function closeDspSpoolModal() {
        $('#dsp_spool_modal').removeClass('open');
    }

    function filterSpoolModal(col) {
        dspSpoolColorFilter = col;
        $('.sp-filter-pill').removeClass('active');
        $('#spf_' + col).addClass('active');
        applySpoolModalFilters();
    }

    function applySpoolModalFilters() {
        var q = $.trim($('#sp_modal_search').val() || '').toLowerCase();
        $('#sp_modal_tbody .sp-pick-row').each(function() {
            var c = $(this).attr('data-color');
            var s = $(this).attr('data-search') || '';
            var okC = (dspSpoolColorFilter === 'all' || c === dspSpoolColorFilter);
            var okQ = (!q || s.indexOf(q) !== -1);
            $(this).toggle(okC && okQ);
        });
    }

    function selectAllGreenSpools() {
        $('#sp_modal_tbody .sp-pick-chk:not(:disabled)').each(function() {
            if ($(this).attr('data-color') === 'green') $(this).prop('checked', true);
        });
        updateSpoolSelStats();
    }

    function updateSpoolSelStats() {
        var cnt = 0, wt = 0, len = 0;
        $('#sp_modal_tbody .sp-pick-chk:checked').each(function() {
            cnt++;
            wt += parseFloat($(this).attr('data-wt')) || 0;
            len += parseFloat($(this).attr('data-len')) || 0;
        });
        $('#sp_sel_cnt').text(cnt);
        $('#sp_sel_wt').text(wt.toFixed(2) + ' Kg');
        $('#sp_sel_len').text(Math.round(len) + ' m');
    }

    function applySelectedSpools() {
        if (!dspActiveSpoolCard) return;
        var ids = [], nos = [], totWt = 0;
        $('#sp_modal_tbody .sp-pick-chk:checked').each(function() {
            ids.push($(this).attr('data-id'));
            nos.push($(this).attr('data-no'));
            totWt += parseFloat($(this).attr('data-wt')) || 0;
        });

        var idCsv = ids.join(',');
        var noCsv = nos.join(', ');
        dspActiveSpoolCard.find('.dsp-spool-ids').val(idCsv);
        dspActiveSpoolCard.find('.dsp-spool-nos').val(noCsv);

        var $disp = dspActiveSpoolCard.find('.dsp-spool-disp');
        var $clr = dspActiveSpoolCard.find('.dsp-spool-bar .dsp-btn');
        if (nos.length > 0) {
            $disp.removeClass('empty').text('Spools (' + nos.length + '): ' + noCsv);
            $clr.show();
            dspActiveSpoolCard.find('.dsp-pkg').val(nos.length);
            dspActiveSpoolCard.find('.dsp-batch').val(noCsv);
            if ($('#sp_fill_net_chk').is(':checked') && totWt > 0) {
                dspActiveSpoolCard.find('.dsp-net').val(totWt.toFixed(2));
                recalcDspRow(dspActiveSpoolCard.find('.dsp-net')[0]);
            } else {
                recalcDspTotals();
            }
        } else {
            $disp.addClass('empty').text('No QC spools selected yet (Click "Pick QC Spools" to compare & select)');
            $clr.hide();
        }
        closeDspSpoolModal();
    }

    function clearRowSpools(btn) {
        var $card = $(btn).closest('.dsp-item-card');
        $card.find('.dsp-spool-ids, .dsp-spool-nos').val('');
        $card.find('.dsp-spool-disp').addClass('empty').text('No QC spools selected yet (Click "Pick QC Spools" to compare & select)');
        $(btn).hide();
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#dsp_entry_date, #dsp_lr_date').datepicker({ dateFormat: 'dd-mm-yy' });
        }
        <?php if ($is_edit && $cur_customer > 0) { ?>
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/get_customer_dispatch_profile'; ?>", { customer_id: <?php echo intval($cur_customer); ?> }, function(res) {
            if (res && res.status === 'success') {
                $('#dsp_cb_name').text(res.name || '');
                $('#dsp_cb_gst').text(res.gst_no || 'Unregistered');
                $('#dsp_cb_state').text(res.state || '-');
                dspIsIntraState = (parseInt(res.is_intra_state, 10) === 1);
                if (dspIsIntraState) {
                    $('#dsp_cb_gst_mode').text('Intra-State (CGST + SGST)').css({ background: 'var(--erp-green-soft)', color: 'var(--erp-green)' });
                } else {
                    $('#dsp_cb_gst_mode').text('Inter-State (IGST)').css({ background: 'var(--erp-accent-soft)', color: 'var(--erp-accent-text)' });
                }
                $('#dsp_cust_banner').addClass('show');
            }
        }, 'json');
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/dispatch_get_product2'; ?>", { customer_id: <?php echo intval($cur_customer); ?> }, function(html) {
            dspOrderOptionsHtml = html || '<option value="">No Pending Orders Found</option>';
            loadCustomerDispatchQueue(<?php echo intval($cur_customer); ?>);
        });
        <?php if ($cur_transport_id > 0) { ?>
        onDspTransportChange(<?php echo json_encode($cur_vehicle); ?>);
        <?php } ?>
        <?php } ?>
        recalcDspTotals(<?php echo $is_edit ? 'true' : 'false'; ?>);
    });
</script>
