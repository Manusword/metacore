<?php
$is_edit = (isset($res2[0]['indent_store_req_id']) && !empty($res2[0]['indent_store_req_id']));
if ($is_edit && !empty($res2[0]['entry_date'])) {
    $entry_date = $this->Base->change_date_dmy($res2[0]['entry_date']);
} else {
    $entry_date = date('d-m-Y');
}

$next_issue_no = $this->Storemodel->get_next_issue_slip_no();
$cur_issue_no = ($is_edit && !empty($res2[0]['indent_no'])) ? $res2[0]['indent_no'] : $next_issue_no;
$cur_issue_type = ($is_edit && !empty($res2[0]['issue_type'])) ? $res2[0]['issue_type'] : '';
$cur_purpose = ($is_edit && isset($res2[0]['purpose'])) ? $res2[0]['purpose'] : 'Production';
$cur_shift = ($is_edit && isset($res2[0]['shift'])) ? $res2[0]['shift'] : 'General';
$cur_wo = ($is_edit && isset($res2[0]['work_order_no'])) ? $res2[0]['work_order_no'] : '';
$cur_comment = ($is_edit && isset($res2[0]['comment'])) ? $res2[0]['comment'] : '';
$default_actor_name = trim((string)$this->session->userdata('login_emp_name'));
if ($default_actor_name === '') $default_actor_name = trim((string)$this->session->userdata('user_name'));
if ($default_actor_name === '') {
    $sess_emp = trim((string)$this->session->userdata('login_emp_id'));
    if ($sess_emp !== '' && $this->db->table_exists('employee')) {
        $erow = $this->db->query("SELECT TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS fn, emp_code FROM employee WHERE emp_code = ? OR CAST(id AS CHAR) = ? LIMIT 1", array($sess_emp, $sess_emp))->row_array();
        if (!empty($erow['fn'])) {
            $default_actor_name = $erow['fn'] . (!empty($erow['emp_code']) ? ' (' . $erow['emp_code'] . ')' : '');
        } else {
            $default_actor_name = $sess_emp;
        }
    }
    if ($default_actor_name === '') $default_actor_name = 'Owner';
}
$cur_indentor = ($is_edit && isset($res2[0]['indentor']) && trim($res2[0]['indentor']) !== '') ? $res2[0]['indentor'] : $default_actor_name;
$cur_request_by = ($is_edit && isset($res2[0]['request_by']) && trim($res2[0]['request_by']) !== '') ? $res2[0]['request_by'] : $default_actor_name;
$cur_received_by = '';
if ($is_edit && isset($res3) && count($res3) > 0) {
    foreach ($res3 as $_r3) {
        if (!empty($_r3['receivedby']) && trim($_r3['receivedby']) !== '') {
            $cur_received_by = trim($_r3['receivedby']);
            break;
        }
    }
}
$cur_stage = ($is_edit && isset($res2[0]['stage'])) ? (int)$res2[0]['stage'] : 2;

$issue_types = array(
    'RM' => 'Raw Material (RM)',
    'Consumable' => 'Consumable',
    'FG' => 'Finished Goods (FG)',
    'Other' => 'Other / General'
);

$purposes = array('Production', 'Maintenance', 'General / Office', 'Tool Room', 'R&D / Sample', 'Packing / Dispatch', 'Other');
$shifts = array('General', 'Shift A', 'Shift B', 'Shift C');
?>

<style>
    .iss-wrap { padding: 14px 16px 34px; color: var(--erp-text, #1e293b); }

    /* Top Header */
    .iss-top {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding: 14px 18px; border-radius: 12px;
        background: var(--erp-surface, #ffffff); border: 1px solid var(--erp-border, #e2e8f0);
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
    }
    html[data-theme="dark"] .iss-top { box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25); }
    .iss-title {
        display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0;
        font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a);
    }
    .iss-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
    .iss-pill {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 800; letter-spacing: 0.3px;
        background: rgba(227, 114, 9, 0.14); color: #c25e00; border: 1px solid rgba(227, 114, 9, 0.35);
    }
    html[data-theme="dark"] .iss-pill { color: #fb923c; background: rgba(227, 114, 9, 0.22); }
    .iss-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .iss-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; cursor: pointer;
        border: 1px solid var(--erp-border-strong, #cbd5e1);
        background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
        transition: all 0.15s ease;
    }
    .iss-btn:hover { border-color: #e37209; color: #e37209 !important; }
    .iss-btn-primary {
        background: #e37209; border-color: #e37209; color: #ffffff !important;
    }
    .iss-btn-primary:hover { background: #c85f04; border-color: #c85f04; color: #ffffff !important; }

    /* Cards */
    .iss-card {
        background: var(--erp-surface, #ffffff); border: 1px solid var(--erp-border, #e2e8f0);
        border-radius: 12px; padding: 16px 18px; margin-bottom: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
    }
    html[data-theme="dark"] .iss-card { box-shadow: 0 4px 16px rgba(0, 0, 0, 0.22); }
    .iss-card-hd {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; padding-bottom: 10px; margin-bottom: 14px;
        border-bottom: 1px solid var(--erp-border, #e2e8f0);
    }
    .iss-card-hd h4 {
        margin: 0; font-size: 14px; font-weight: 800; color: var(--erp-text-strong, #0f172a);
        display: flex; align-items: center; gap: 8px;
    }
    .iss-step {
        width: 22px; height: 22px; border-radius: 6px; background: #e37209; color: #fff;
        font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;
    }
    .iss-card-sub { font-size: 11.5px; color: var(--erp-text-muted, #64748b); font-weight: 500; }

    /* Form Controls */
    .iss-label {
        display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px;
        color: var(--erp-text-muted, #475569); margin-bottom: 4px;
    }
    .iss-label .req { color: #dc2626; margin-left: 2px; }
    .iss-wrap .form-control,
    .iss-wrap select.form-control {
        background-color: var(--erp-input-bg, #f8fafc) !important;
        border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
        color: var(--erp-text-strong, #0f172a) !important;
        border-radius: 7px !important; height: 35px; font-size: 13px; padding: 4px 10px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    html[data-theme="dark"] .iss-wrap .form-control,
    html[data-theme="dark"] .iss-wrap select.form-control {
        background-color: var(--erp-surface-2, #1e293b) !important;
        color: var(--erp-text-strong, #f8fafc) !important;
    }
    .iss-wrap .form-control:focus,
    .iss-wrap select.form-control:focus {
        border-color: #e37209 !important;
        box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
    }
    .iss-wrap .form-control[readonly] {
        background-color: var(--erp-surface-2, #f1f5f9) !important;
        color: var(--erp-text-muted, #475569) !important;
        font-weight: 700; cursor: default;
    }
    html[data-theme="dark"] .iss-wrap .form-control[readonly] {
        background-color: rgba(15, 23, 42, 0.55) !important;
        color: #cbd5e1 !important;
    }

    /* Item Rows */
    .iss-item-card {
        background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0);
        border-radius: 9px; padding: 11px 12px; margin-bottom: 10px;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    html[data-theme="dark"] .iss-item-card { background: rgba(15, 23, 42, 0.45); }
    .iss-item-card:hover { border-color: rgba(227, 114, 9, 0.55); }
    .iss-item-card.stock-exceed {
        border-color: #dc2626 !important;
        background: rgba(220, 38, 38, 0.06) !important;
    }
    .iss-item-grid {
        display: grid;
        grid-template-columns: minmax(195px, 2.2fr) minmax(120px, 1.15fr) 62px 92px 76px 84px 88px 80px minmax(135px, 1.3fr) 36px;
        gap: 8px; align-items: end;
    }
    @media (max-width: 1200px) {
        .iss-item-grid { grid-template-columns: repeat(5, minmax(115px, 1fr)); }
    }
    @media (max-width: 768px) {
        .iss-item-grid { grid-template-columns: repeat(2, minmax(120px, 1fr)); }
    }
    .iss-field-lbl {
        display: block; font-size: 10px; font-weight: 700; text-transform: uppercase;
        letter-spacing: 0.25px; color: var(--erp-text-muted, #64748b); margin-bottom: 3px; white-space: nowrap;
    }
    .iss-rm-btn {
        width: 34px; height: 35px; border-radius: 7px; border: 1px solid rgba(220, 38, 38, 0.4);
        background: rgba(220, 38, 38, 0.1); color: #dc2626 !important;
        display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 16px; font-weight: 800; transition: all 0.15s ease;
    }
    html[data-theme="dark"] .iss-rm-btn { color: #f87171 !important; }
    .iss-rm-btn:hover { background: #dc2626; color: #ffffff !important; border-color: #dc2626; }
    .iss-rm-btn.locked {
        opacity: 0.45; cursor: not-allowed; border-color: var(--erp-border-strong, #cbd5e1);
        background: var(--erp-surface, #fff); color: var(--erp-text-muted, #64748b) !important;
    }
    .iss-stock-warn {
        display: none; margin-top: 7px; font-size: 11.5px; font-weight: 700; color: #b91c1c;
        background: rgba(220, 38, 38, 0.1); border-left: 3px solid #dc2626;
        padding: 5px 10px; border-radius: 5px;
    }
    html[data-theme="dark"] .iss-stock-warn { color: #fca5a5; background: rgba(220, 38, 38, 0.2); }
    .iss-item-card.stock-exceed .iss-stock-warn { display: block; }
    .iss-stock-ok { color: #15803d !important; font-weight: 800 !important; }
    html[data-theme="dark"] .iss-stock-ok { color: #4ade80 !important; }
    .iss-stock-zero { color: #dc2626 !important; font-weight: 800 !important; }
    html[data-theme="dark"] .iss-stock-zero { color: #f87171 !important; }
    .iss-pkg-ok { color: #0284c7 !important; font-weight: 800 !important; text-align: center; }
    html[data-theme="dark"] .iss-pkg-ok { color: #38bdf8 !important; }

    /* Redesigned KPI Summary Grid */
    .iss-kpi-grid {
        display: grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap: 10px; margin-top: 12px;
    }
    @media (max-width: 768px) {
        .iss-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    .iss-kpi-card {
        padding: 11px 14px; border-radius: 10px;
        background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0);
        border-left: 4px solid #64748b;
        display: flex; flex-direction: column; justify-content: center;
    }
    html[data-theme="dark"] .iss-kpi-card { background: rgba(15, 23, 42, 0.55); }
    .iss-kpi-card.k-items { border-left-color: #6366f1; }
    .iss-kpi-card.k-req   { border-left-color: #0284c7; }
    .iss-kpi-card.k-iss   { border-left-color: #e37209; }
    .iss-kpi-card.k-pkg   { border-left-color: #16a34a; }
    .iss-kpi-lbl {
        font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.35px;
        color: var(--erp-text-muted, #64748b);
    }
    .iss-kpi-val {
        font-size: 20px; font-weight: 900; line-height: 1.25; margin-top: 2px;
        font-variant-numeric: tabular-nums; color: var(--erp-text-strong, #0f172a);
    }
    .iss-kpi-card.k-items .iss-kpi-val { color: #4f46e5; }
    .iss-kpi-card.k-req   .iss-kpi-val { color: #0284c7; }
    .iss-kpi-card.k-iss   .iss-kpi-val { color: #e37209; }
    .iss-kpi-card.k-pkg   .iss-kpi-val { color: #16a34a; }
    html[data-theme="dark"] .iss-kpi-card.k-items .iss-kpi-val { color: #818cf8; }
    html[data-theme="dark"] .iss-kpi-card.k-req   .iss-kpi-val { color: #38bdf8; }
    html[data-theme="dark"] .iss-kpi-card.k-iss   .iss-kpi-val { color: #fb923c; }
    html[data-theme="dark"] .iss-kpi-card.k-pkg   .iss-kpi-val { color: #4ade80; }

    /* Footer Actions */
    .iss-add-btn {
        display: inline-flex; align-items: center; gap: 6px;
        background: rgba(227, 114, 9, 0.12); border: 1.5px dashed #e37209; color: #c25e00 !important;
        padding: 6px 14px; border-radius: 8px; font-size: 12px; font-weight: 800; cursor: pointer;
        transition: all 0.15s ease;
    }
    html[data-theme="dark"] .iss-add-btn { color: #fb923c !important; background: rgba(227, 114, 9, 0.18); }
    .iss-add-btn:hover { background: #e37209; color: #ffffff !important; border-style: solid; }

    .iss-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none;
        color: #ffffff !important; padding: 9px 26px; border-radius: 8px;
        font-size: 13.5px; font-weight: 800; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227, 114, 9, 0.28); transition: all 0.15s ease;
    }
    .iss-save-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(227, 114, 9, 0.42); }
    .iss-info-note {
        font-size: 11.5px; color: var(--erp-text-muted, #475569);
        background: rgba(14, 165, 233, 0.08); border: 1px solid rgba(14, 165, 233, 0.25);
        border-radius: 7px; padding: 7px 12px; display: inline-flex; align-items: center; gap: 7px;
    }
</style>

<div class="main-content iss-wrap">
    <!-- Top Header Bar -->
    <div class="iss-top">
        <div>
            <h1 class="iss-title">
                <i class="i-Checkout-Basket" style="color:#e37209;"></i>
                <span><?php echo $is_edit ? 'Edit Store Material Issue Slip' : 'Store Material Issue Slip'; ?></span>
                <span class="iss-pill"><?php echo ($is_edit ? 'EDITING SLIP #' : 'NEW SLIP #') . htmlspecialchars($cur_issue_no); ?></span>
            </h1>
            <div class="iss-sub">Issue RM, Consumables, or FG from Store to Department / Machine with live stock &amp; coil/spool validation</div>
        </div>
        <div class="iss-head-actions">
            <a class="iss-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/list_stock'; ?>">
                <i class="i-Box-Full"></i> Store Stock
            </a>
            <a class="iss-btn iss-btn-primary" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_list'; ?>">
                <i class="i-Receipt-4"></i> View Issue Report
            </a>
        </div>
    </div>

    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php echo $is_edit ? htmlspecialchars($res2[0]['indent_store_req_id']) : ''; ?>">

    <!-- Section 1: Slip & Department Details -->
    <div class="iss-card">
        <div class="iss-card-hd">
            <h4><span class="iss-step">1</span> Slip &amp; Department Details</h4>
            <span class="iss-card-sub">Select issue type, target department, machine, shift &amp; purpose</span>
        </div>

        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="issue_type">Issue Type <span class="req">*</span></label>
                <select class="form-control" name="issue_type" id="issue_type" onchange="applyIssueTypeFields();" required>
                    <option value="">-- Select Issue Type --</option>
                    <?php foreach ($issue_types as $tval => $tlabel): ?>
                        <option value="<?php echo htmlspecialchars($tval); ?>" <?php if ($cur_issue_type === $tval) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($tlabel); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label" for="issue_no">Issue Slip No.</label>
                <input type="text" class="form-control" readonly id="issue_no" value="<?php echo htmlspecialchars($cur_issue_no); ?>" style="color:#e37209 !important;">
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label" for="entry_date">Issue Date <span class="req">*</span></label>
                <input type="text" class="form-control" id="entry_date" required autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo htmlspecialchars($entry_date); ?>">
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label" for="dept">Department <span class="req">*</span></label>
                <select class="form-control" id="dept" onchange="fun_get_machine_form_dept_id(this.value,'mc_no','diff_id')">
                    <option value="">-- Select Dept --</option>
                    <?php foreach ($dept as $d): ?>
                        <option <?php if ($is_edit && $res2[0]['dept'] == $d['department_id']) echo 'selected'; ?> value="<?php echo $d['department_id']; ?>">
                            <?php echo htmlspecialchars($d['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="mc_no">Machine No.</label>
                <select class="form-control" id="mc_no">
                    <option value="">-- Optional --</option>
                    <?php
                    if ($is_edit && !empty($res2[0]['dept'])) {
                        $machine = $this->Machinemodel->fun_get_machine_form_dept_id($res2[0]['dept']);
                        if (!empty($machine)) {
                            foreach ($machine as $m) {
                                $sel = (!empty($res2[0]['mc_no']) && $m['mc_id'] == $res2[0]['mc_no']) ? 'selected' : '';
                                echo '<option ' . $sel . ' value="' . $m['mc_id'] . '">' . htmlspecialchars($m['name']) . '</option>';
                            }
                        }
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-4 col-sm-6 mb-2">
                <label class="iss-label" for="purpose">Issue Purpose</label>
                <select class="form-control" id="purpose">
                    <option value="">-- Select Purpose --</option>
                    <?php foreach ($purposes as $p): ?>
                        <option value="<?php echo htmlspecialchars($p); ?>" <?php if ($cur_purpose == $p) echo 'selected'; ?>><?php echo htmlspecialchars($p); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <label class="iss-label" for="shift">Shift</label>
                <select class="form-control" id="shift">
                    <option value="">-- Select Shift --</option>
                    <?php foreach ($shifts as $s): ?>
                        <option value="<?php echo htmlspecialchars($s); ?>" <?php if ($cur_shift == $s) echo 'selected'; ?>><?php echo htmlspecialchars($s); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-5 col-sm-6 mb-2">
                <label class="iss-label" for="work_order_no">Work Order / Job Ref No.</label>
                <input type="text" class="form-control" id="work_order_no" placeholder="e.g. WO-2026-014 (optional)" value="<?php echo htmlspecialchars($cur_wo); ?>">
            </div>
        </div>
    </div>

    <!-- Section 2: Items to Issue -->
    <div class="iss-card">
        <div class="iss-card-hd">
            <h4><span class="iss-step">2</span> Items to Issue</h4>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span class="iss-card-sub">Type product name to auto-fetch UOM, Available Qty &amp; Available Coils/Pkgs</span>
                <button type="button" id="moreFields" class="iss-add-btn" onclick="moreFields1('readrootjr','writerootjr'); applyIssueTypeFields(); recalcIssueSummary();">
                    + Add Item Row
                </button>
            </div>
        </div>

        <div id="iss_items_container">
            <?php
            if (isset($res3) && count($res3) > 0) {
                $k = 1000;
                foreach ($res3 as $w) {
                    $product_id2 = $w['product_id'];
                    $product2 = $this->Productmodel->get_product_column_data_with_id($product_id2, 'name');
                    $pname = isset($product2[0]['name']) ? $product2[0]['name'] : '';

                    $cpro = $this->Productmodel->get_product_column_data_with_id($product_id2, 'unit_id');
                    $current_unit_name = isset($cpro[0]['unit_id']) ? $this->Base->get_unit_name_from_id($cpro[0]['unit_id']) : '';
                    $row_req_qty = isset($w['qunt']) ? $w['qunt'] : '';
                    $row_rem = isset($w['rowremrks']) ? $w['rowremrks'] : '';
            ?>
                    <div id="readrootjr<?php echo $k; ?>" class="iss-item-card">
                        <input type="hidden" class="oldproductid" id="oldproductid_<?php echo $k; ?>" value="<?php echo htmlspecialchars($product_id2); ?>" />
                        <input type="hidden" class="oldlotno" id="oldlotno_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['lotno']); ?>" />
                        <input type="hidden" class="oldgrade" id="oldgrade_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['grade']); ?>" />
                        <input type="hidden" class="oldqty" id="oldqty_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['issuequnt']); ?>" />
                        <input type="hidden" class="oldamt" id="oldamt_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['amt']); ?>" />
                        <input type="hidden" class="oldpkg" id="oldpkg_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['pkg']); ?>" />
                        <input type="hidden" class="detailsid" id="detailsid_<?php echo $k; ?>" value="<?php echo htmlspecialchars($w['details_id']); ?>" />
                        <input type="hidden" class="goods" id="goods_<?php echo $k; ?>" value="<?php echo htmlspecialchars($product_id2); ?>" />
                        <input type="hidden" class="grade" name="grade[]" id="grade_<?php echo $k; ?>" value="<?php echo isset($w['grade']) ? htmlspecialchars($w['grade']) : ''; ?>" />
                        <input type="hidden" class="totalreceive" id="totalreceive_<?php echo $k; ?>" />

                        <div class="iss-item-grid">
                            <div>
                                <label class="iss-field-lbl">Product / Item *</label>
                                <input type="text" class="form-control goods2" id="goods2_<?php echo $k; ?>" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.40 38B..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" value="<?php echo htmlspecialchars($pname); ?>" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Heat / Lot No.</label>
                                <input type="text" class="form-control lotno" name="lotno[]" id="lotno_<?php echo $k; ?>" list="lotlist_<?php echo $k; ?>" autocomplete="off" placeholder="Auto / Heat No." value="<?php echo isset($w['lotno']) ? htmlspecialchars($w['lotno']) : ''; ?>" />
                                <datalist id="lotlist_<?php echo $k; ?>"></datalist>
                            </div>
                            <div>
                                <label class="iss-field-lbl">UOM</label>
                                <input type="text" readonly class="form-control uom" id="uom_<?php echo $k; ?>" value="<?php echo htmlspecialchars($current_unit_name); ?>" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Avail. Qty</label>
                                <input type="text" readonly class="form-control totalqty" id="totalqty_<?php echo $k; ?>" placeholder="0.00" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Avail. Pkg</label>
                                <input type="text" readonly class="form-control availpkg iss-pkg-ok" id="availpkg_<?php echo $k; ?>" placeholder="0" title="Available Coils / Spools / Packages" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Req. Qty</label>
                                <input type="number" step="any" min="0" class="form-control reqqty" id="reqqty_<?php echo $k; ?>" placeholder="0" value="<?php echo htmlspecialchars($row_req_qty); ?>" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Issue Qty *</label>
                                <input type="number" step="any" min="0" class="form-control issueqty" id="issueqty_<?php echo $k; ?>" placeholder="0" value="<?php echo htmlspecialchars($w['issuequnt']); ?>" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Issue Pkg</label>
                                <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_<?php echo $k; ?>" placeholder="0" value="<?php echo htmlspecialchars($w['pkg']); ?>" title="Issued Coils / Spools / Packages" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Item Remarks</label>
                                <input type="text" class="form-control rowremrks" id="rowremrks_<?php echo $k; ?>" placeholder="Optional note..." value="<?php echo htmlspecialchars($row_rem); ?>" />
                            </div>
                            <div>
                                <button type="button" class="iss-rm-btn locked" title="Saved item cannot be deleted directly; set qty or edit" id="closebutton_<?php echo $k; ?>">&times;</button>
                            </div>
                        </div>
                        <div class="iss-stock-warn" id="stockwarn_<?php echo $k; ?>">Issue qty exceeds available store stock!</div>
                    </div>
            <?php
                    $k++;
                }
            } else {
            ?>
                <div id="readrootjr101" class="iss-item-card">
                    <input type="hidden" class="oldproductid" id="oldproductid_101" value="" />
                    <input type="hidden" class="oldlotno" id="oldlotno_101" value="" />
                    <input type="hidden" class="oldgrade" id="oldgrade_101" value="" />
                    <input type="hidden" class="oldqty" id="oldqty_101" value="0" />
                    <input type="hidden" class="oldamt" id="oldamt_101" value="0" />
                    <input type="hidden" class="oldpkg" id="oldpkg_101" value="0" />
                    <input type="hidden" class="detailsid" id="detailsid_101" value="" />
                    <input type="hidden" class="goods" id="goods_101" value="" />
                    <input type="hidden" class="grade" name="grade[]" id="grade_101" value="" />
                    <input type="hidden" class="totalreceive" id="totalreceive_101" value="" />

                    <div class="iss-item-grid">
                        <div>
                            <label class="iss-field-lbl">Product / Item *</label>
                            <input type="text" class="form-control goods2" id="goods2_101" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.40 38B..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Heat / Lot No.</label>
                            <input type="text" class="form-control lotno" name="lotno[]" id="lotno_101" list="lotlist_101" autocomplete="off" placeholder="Auto / Heat No." value="" />
                            <datalist id="lotlist_101"></datalist>
                        </div>
                        <div>
                            <label class="iss-field-lbl">UOM</label>
                            <input type="text" readonly class="form-control uom" id="uom_101" placeholder="-" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Avail. Qty</label>
                            <input type="text" readonly class="form-control totalqty" id="totalqty_101" placeholder="0.00" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Avail. Pkg</label>
                            <input type="text" readonly class="form-control availpkg iss-pkg-ok" id="availpkg_101" placeholder="0" title="Available Coils / Spools / Packages" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Req. Qty</label>
                            <input type="number" step="any" min="0" class="form-control reqqty" id="reqqty_101" placeholder="0" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Issue Qty *</label>
                            <input type="number" step="any" min="0" class="form-control issueqty" id="issueqty_101" placeholder="0" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Issue Pkg</label>
                            <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_101" placeholder="0" title="Issued Coils / Spools / Packages" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Item Remarks</label>
                            <input type="text" class="form-control rowremrks" id="rowremrks_101" placeholder="Optional note..." />
                        </div>
                        <div>
                            <button type="button" class="iss-rm-btn" title="Remove row" onclick="removeIssueRow(this);" id="closebutton_101">&times;</button>
                        </div>
                    </div>
                    <div class="iss-stock-warn" id="stockwarn_101">Issue qty exceeds available store stock!</div>
                </div>
            <?php } ?>

            <span id="writerootjr"></span>
        </div>

        <!-- Hidden clone template for moreFields1 -->
        <div id="readrootjr" class="iss-item-card" style="display:none;">
            <input type="hidden" class="oldproductid" id="oldproductid_" value="" />
            <input type="hidden" class="oldlotno" id="oldlotno_" value="" />
            <input type="hidden" class="oldgrade" id="oldgrade_" value="" />
            <input type="hidden" class="oldqty" id="oldqty_" value="0" />
            <input type="hidden" class="oldamt" id="oldamt_" value="0" />
            <input type="hidden" class="oldpkg" id="oldpkg_" value="0" />
            <input type="hidden" class="detailsid" id="detailsid_" value="" />
            <input type="hidden" class="goods" id="goods_" value="" />
            <input type="hidden" class="grade" name="grade[]" id="grade_" value="" />
            <input type="hidden" class="totalreceive" id="totalreceive_" value="" />

            <div class="iss-item-grid">
                <div>
                    <label class="iss-field-lbl">Product / Item *</label>
                    <input type="text" class="form-control goods2" id="goods2_" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.40 38B..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" />
                </div>
                <div>
                    <label class="iss-field-lbl">Heat / Lot No.</label>
                    <input type="text" class="form-control lotno" name="lotno[]" id="lotno_" autocomplete="off" placeholder="Auto / Heat No." value="" />
                    <datalist id="lotlist_"></datalist>
                </div>
                <div>
                    <label class="iss-field-lbl">UOM</label>
                    <input type="text" readonly class="form-control uom" id="uom_" placeholder="-" />
                </div>
                <div>
                    <label class="iss-field-lbl">Avail. Qty</label>
                    <input type="text" readonly class="form-control totalqty" id="totalqty_" placeholder="0.00" />
                </div>
                <div>
                    <label class="iss-field-lbl">Avail. Pkg</label>
                    <input type="text" readonly class="form-control availpkg iss-pkg-ok" id="availpkg_" placeholder="0" title="Available Coils / Spools / Packages" />
                </div>
                <div>
                    <label class="iss-field-lbl">Req. Qty</label>
                    <input type="number" step="any" min="0" class="form-control reqqty" id="reqqty_" placeholder="0" />
                </div>
                <div>
                    <label class="iss-field-lbl">Issue Qty *</label>
                    <input type="number" step="any" min="0" class="form-control issueqty" id="issueqty_" placeholder="0" />
                </div>
                <div>
                    <label class="iss-field-lbl">Issue Pkg</label>
                    <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_" placeholder="0" title="Issued Coils / Spools / Packages" />
                </div>
                <div>
                    <label class="iss-field-lbl">Item Remarks</label>
                    <input type="text" class="form-control rowremrks" id="rowremrks_" placeholder="Optional note..." />
                </div>
                <div>
                    <button type="button" class="iss-rm-btn" title="Remove row" onclick="removeIssueRow(this);" id="closebutton_">&times;</button>
                </div>
            </div>
            <div class="iss-stock-warn" id="stockwarn_">Issue qty exceeds available store stock!</div>
        </div>

        <!-- Redesigned Live KPI Summary Cards -->
        <div class="iss-kpi-grid">
            <div class="iss-kpi-card k-items">
                <span class="iss-kpi-lbl">Line Items</span>
                <span class="iss-kpi-val" id="iss_sum_items">1</span>
            </div>
            <div class="iss-kpi-card k-req">
                <span class="iss-kpi-lbl">Total Req. Qty</span>
                <span class="iss-kpi-val" id="iss_sum_req">0</span>
            </div>
            <div class="iss-kpi-card k-iss">
                <span class="iss-kpi-lbl">Total Issue Qty</span>
                <span class="iss-kpi-val" id="iss_sum_qty">0</span>
            </div>
            <div class="iss-kpi-card k-pkg">
                <span class="iss-kpi-lbl">Total Packages / Coils</span>
                <span class="iss-kpi-val" id="iss_sum_pkg">0</span>
            </div>
        </div>
    </div>

    <!-- Section 3: Authorization & Remarks -->
    <div class="iss-card">
        <div class="iss-card-hd">
            <h4><span class="iss-step">3</span> Authorization &amp; Remarks</h4>
            <span class="iss-card-sub">Indentor, requester, receiver, status &amp; slip notes</span>
        </div>

        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="indentor">Indentor <span class="req">*</span></label>
                <input type="text" class="form-control" id="indentor" placeholder="Type emp name / code..." onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($cur_indentor); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="request_by">Requested By <span class="req">*</span></label>
                <input type="text" class="form-control" id="request_by" placeholder="Type emp name / code..." onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($cur_request_by); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="received_by_global">Received By</label>
                <input type="text" class="form-control" id="received_by_global" placeholder="Operator / receiver name..." onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($cur_received_by); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label" for="current_stage">Status / Stage</label>
                <select class="form-control" id="current_stage">
                    <option value="2" <?php if ($cur_stage == 2) echo 'selected'; ?>>Approved (Direct Issue)</option>
                    <option value="1" <?php if ($cur_stage == 1) echo 'selected'; ?>>Send to Store</option>
                    <option value="9" <?php if ($cur_stage == 9) echo 'selected'; ?>>Rejected</option>
                </select>
            </div>

            <div class="col-md-12 mb-2">
                <label class="iss-label" for="comment">General Remarks / Comment</label>
                <input type="text" class="form-control" id="comment" placeholder="Slip notes, batch ref, machine breakdown note..." value="<?php echo htmlspecialchars($cur_comment); ?>">
            </div>
        </div>

        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-top:12px; padding-top:14px; border-top: 1px solid var(--erp-border, #e2e8f0);">
            <div class="iss-info-note">
                <i class="i-Information" style="color:#0284c7; font-size:15px;"></i>
                <span>Saving immediately deducts issued quantity from Store Stock (and moves <strong>RM</strong> issues into WIP stock).</span>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span id="wait" style="color:#e37209; display:none;"><div class="spinner spinner-info mr-2"></div></span>
                <a class="iss-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_list'; ?>">Cancel</a>
                <button type="button" class="iss-save-btn" id="stock_issue_save">
                    <?php echo $is_edit ? 'Update Issue Slip' : 'Save Issue Slip'; ?>
                </button>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/product_js'); ?>

<script type="text/javascript">
    function removeIssueRow(btn) {
        var visibleRows = $('#iss_items_container .iss-item-card').length;
        if (visibleRows <= 1) {
            fun_message('warning', 'Warning', 'At least one item row is required', 'toast-bottom-right');
            return;
        }
        $(btn).closest('.iss-item-card').remove();
        recalcIssueSummary();
    }

    function applyIssueTypeFields() {
        $('#iss_items_container [id^="goods2_"]').each(function() {
            var idAttr = $(this).attr('id');
            if (!idAttr) return;
            var id_no = idAttr.substring('goods2_'.length);
            if (id_no !== '' && $('#goods_' + id_no).val()) {
                fun_issue_product_get_qty('goods2_' + id_no);
            }
        });
    }

    function checkRowStockState(id_no) {
        if (!id_no) return;
        var card = $('#issueqty_' + id_no).closest('.iss-item-card');
        var totalStr = ($('#totalqty_' + id_no).val() || '0').toString();
        var avail = parseFloat(totalStr.split(' ')[0]) || 0;
        var oldQty = parseFloat($('#oldqty_' + id_no).val()) || 0;
        var maxAllow = avail + oldQty;
        var issueVal = parseFloat($('#issueqty_' + id_no).val()) || 0;

        var totalInput = $('#totalqty_' + id_no);
        totalInput.removeClass('iss-stock-ok iss-stock-zero');
        if ($('#goods_' + id_no).val()) {
            if (maxAllow > 0) totalInput.addClass('iss-stock-ok');
            else totalInput.addClass('iss-stock-zero');
        }

        if (issueVal > 0 && $('#goods_' + id_no).val() && issueVal > maxAllow) {
            card.addClass('stock-exceed');
            $('#stockwarn_' + id_no).text('Issue qty (' + issueVal + ') exceeds available stock (' + maxAllow.toFixed(2) + ')!');
        } else {
            card.removeClass('stock-exceed');
        }
    }

    function recalcIssueSummary() {
        var itemCount = 0;
        var totalReq = 0;
        var totalQty = 0;
        var totalPkg = 0;

        $('#iss_items_container .iss-item-card').each(function() {
            var q = parseFloat($(this).find('.issueqty').val()) || 0;
            var r = parseFloat($(this).find('.reqqty').val()) || 0;
            var p = parseFloat($(this).find('.issuepkg').val()) || 0;
            var g = $(this).find('.goods').val();
            if (g || q > 0) itemCount++;
            totalReq += r;
            totalQty += q;
            totalPkg += p;
        });

        $('#iss_sum_items').text(itemCount);
        $('#iss_sum_req').text(Number(totalReq.toFixed(2)));
        $('#iss_sum_qty').text(Number(totalQty.toFixed(2)));
        $('#iss_sum_pkg').text(Number(totalPkg.toFixed(2)));
    }

    function fun_auto_issue_product_uom(id_no, product_id) {
        var uom_id = '#uom_' + id_no;
        jQuery.post("<?php echo base_url() . 'index.php/Product/get_unit_name_from_id'; ?>",
        {
            product_id: product_id,
        },
        function(data) {
            $(uom_id).val(data);
            fun_issue_product_get_qty('goods2_' + id_no);
            recalcIssueSummary();
        });
    }

    // Fetch stock split cleanly into Avail. Qty (#totalqty_) and Avail. Pkg (#availpkg_) + Heat/Lot datalist
    function fun_issue_product_get_qty(id) {
        var id_no = id.substring(id.indexOf('_') + 1);
        var product_id = $('#goods_' + id_no).val();
        if (!product_id) return;

        jQuery.post("<?php echo base_url() . 'index.php/Store/get_total_qty_with_product_id_grade_lotno'; ?>",
        {
            product_id: product_id,
            lotno_val: '',
            grade_val: '',
        },
        function(data) {
            var raw = $.trim(String(data || ''));
            var qtyMatch = raw.match(/^-?\d+(?:\.\d+)?/);
            var pkgMatch = raw.match(/P:\s*(-?\d+(?:\.\d+)?)/i);
            var qNum = qtyMatch ? parseFloat(qtyMatch[0]) : 0;
            var pNum = pkgMatch ? parseFloat(pkgMatch[1]) : 0;
            $('#totalqty_' + id_no).val(qNum.toFixed(2));
            $('#availpkg_' + id_no).val(Number(pNum.toFixed(2)));
            checkRowStockState(id_no);
        });

        var lotInp = $('#lotno_' + id_no);
        var dlId = 'lotlist_' + id_no;
        if (lotInp.length) {
            lotInp.attr('list', dlId);
            if (!$('#' + dlId).length) {
                lotInp.after('<datalist id="' + dlId + '"></datalist>');
            }
            $.getJSON("<?php echo base_url() . 'index.php/Store/get_product_lotno_options_json'; ?>", { product_id: product_id }, function(res) {
                var dl = $('#' + dlId);
                dl.empty();
                if (res && res.lots && res.lots.length > 0) {
                    res.lots.forEach(function(it) {
                        dl.append($('<option></option>').attr('value', it.lotno).text(it.label || it.lotno));
                    });
                    if (!$.trim(lotInp.val()) && res.default_lot) {
                        lotInp.val(res.default_lot);
                    }
                }
            });
        }
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#entry_date').datepicker({ format: 'dd-mm-yyyy', autoclose: true, todayHighlight: true });
        }

        $(document).off('input.issLive').on('input.issLive', '#iss_items_container .issueqty, #iss_items_container .reqqty, #iss_items_container .issuepkg', function() {
            var idAttr = $(this).attr('id') || '';
            if (idAttr.indexOf('issueqty_') === 0) {
                checkRowStockState(idAttr.substring('issueqty_'.length));
            }
            recalcIssueSummary();
        });

        setTimeout(function() {
            applyIssueTypeFields();
            recalcIssueSummary();
        }, 250);
    });
</script>
