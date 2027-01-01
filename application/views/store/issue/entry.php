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
$cur_shift = ($is_edit && isset($res2[0]['shift']) && in_array($res2[0]['shift'], array('Shift A', 'Shift B'), true)) ? $res2[0]['shift'] : 'Shift A';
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
$shifts = array('Shift A', 'Shift B');
$units_list = isset($unit) && is_array($unit) ? $unit : array();
$emp_list = isset($active_employees) && is_array($active_employees) ? $active_employees : array();
$is_rm_initial = ($cur_issue_type === 'RM');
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
        grid-template-columns: minmax(185px, 2.1fr) minmax(175px, 1.6fr) 78px 92px 76px 82px 86px 78px minmax(125px, 1.2fr) 36px;
        gap: 8px; align-items: end;
    }
    #iss_items_container.iss-hide-lot .iss-lot-col { display: none !important; }
    #iss_items_container.iss-hide-lot .iss-item-grid {
        grid-template-columns: minmax(215px, 2.5fr) 82px 96px 82px 86px 90px 82px minmax(150px, 1.5fr) 36px;
    }
    @media (max-width: 1200px) {
        .iss-item-grid,
        #iss_items_container.iss-hide-lot .iss-item-grid { grid-template-columns: repeat(4, minmax(125px, 1fr)); }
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
    .iss-wrap input.reqqty {
        border: 1.5px solid #0284c7 !important;
        background-color: rgba(2, 132, 199, 0.06) !important;
        font-weight: 700;
    }
    .iss-wrap input.reqqty:focus {
        border-color: #0369a1 !important;
        box-shadow: 0 0 0 2.5px rgba(2, 132, 199, 0.24) !important;
    }
    html[data-theme="dark"] .iss-wrap input.reqqty {
        border-color: #38bdf8 !important;
        background-color: rgba(56, 189, 248, 0.1) !important;
    }

    /* Highlighted Issue Qty * (Primary Issue Field) */
    .iss-field-lbl.iss-lbl-issue {
        color: #15803d !important;
        font-weight: 800 !important;
    }
    html[data-theme="dark"] .iss-field-lbl.iss-lbl-issue {
        color: #4ade80 !important;
    }
    .iss-wrap input.issueqty {
        border: 2px solid #16a34a !important;
        background-color: rgba(22, 163, 74, 0.09) !important;
        color: #14532d !important;
        font-weight: 800 !important;
    }
    .iss-wrap input.issueqty:focus {
        border-color: #15803d !important;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.26) !important;
    }
    html[data-theme="dark"] .iss-wrap input.issueqty {
        border-color: #22c55e !important;
        background-color: rgba(34, 197, 94, 0.15) !important;
        color: #86efac !important;
    }
    html[data-theme="dark"] .iss-wrap input.issueqty:focus {
        border-color: #4ade80 !important;
        box-shadow: 0 0 0 3px rgba(74, 222, 128, 0.28) !important;
    }
    .iss-item-card.stock-exceed input.issueqty {
        border-color: #dc2626 !important;
        background-color: rgba(220, 38, 38, 0.12) !important;
        color: #b91c1c !important;
    }
    html[data-theme="dark"] .iss-item-card.stock-exceed input.issueqty {
        border-color: #f87171 !important;
        background-color: rgba(220, 38, 38, 0.22) !important;
        color: #fca5a5 !important;
    }

    /* Live Floor WIP/FG Stock & Package Type Info Bar under each item row */
    .iss-floor-bar {
        display: none; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        margin-top: 7px; padding: 5px 10px; border-radius: 7px; font-size: 11.5px;
        background: rgba(99, 102, 241, 0.08); border: 1px dashed rgba(99, 102, 241, 0.35);
        color: var(--erp-text-strong, #1e293b);
    }
    html[data-theme="dark"] .iss-floor-bar {
        background: rgba(99, 102, 241, 0.16); border-color: rgba(129, 140, 248, 0.42);
    }
    .iss-pkgtype-sel {
        height: 25px !important; padding: 1px 7px !important; font-size: 11.5px !important;
        font-weight: 700 !important; width: auto !important; display: inline-block !important;
    }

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

        <div id="iss_items_container" class="<?php echo $is_rm_initial ? '' : 'iss-hide-lot'; ?>">
            <?php
            if (isset($res3) && count($res3) > 0) {
                $k = 1000;
                foreach ($res3 as $w) {
                    $product_id2 = $w['product_id'];
                    $product2 = $this->Productmodel->get_product_column_data_with_id($product_id2, 'name');
                    $pname = isset($product2[0]['name']) ? $product2[0]['name'] : '';

                    $cpro = $this->Productmodel->get_product_column_data_with_id($product_id2, 'unit_id');
                    $current_unit_id = isset($cpro[0]['unit_id']) ? intval($cpro[0]['unit_id']) : 0;
                    $row_req_qty = isset($w['qunt']) ? $w['qunt'] : '';
                    $row_rem = isset($w['rowremrks']) ? $w['rowremrks'] : '';
                    $row_lot = isset($w['lotno']) ? trim((string)$w['lotno']) : '';
            ?>
                    <div id="readrootjr<?php echo $k; ?>" class="iss-item-card">
                        <input type="hidden" class="oldproductid" id="oldproductid_<?php echo $k; ?>" value="<?php echo htmlspecialchars($product_id2); ?>" />
                        <input type="hidden" class="oldlotno" id="oldlotno_<?php echo $k; ?>" value="<?php echo htmlspecialchars($row_lot); ?>" />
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
                                <input type="text" class="form-control goods2" id="goods2_<?php echo $k; ?>" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.370 62A..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" value="<?php echo htmlspecialchars($pname); ?>" />
                            </div>
                            <div class="iss-lot-col">
                                <label class="iss-field-lbl">Heat / Lot No.</label>
                                <select class="form-control lotno" name="lotno[]" id="lotno_<?php echo $k; ?>" data-saved-lot="<?php echo htmlspecialchars($row_lot); ?>" onchange="onIssueLotChange(this)">
                                    <option value="">-- Select Lot --</option>
                                    <?php if ($row_lot !== ''): ?>
                                        <option value="<?php echo htmlspecialchars($row_lot); ?>" selected><?php echo htmlspecialchars($row_lot); ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div>
                                <label class="iss-field-lbl">UOM</label>
                                <select class="form-control uom" name="uom[]" id="uom_<?php echo $k; ?>">
                                    <option value="">Unit</option>
                                    <?php foreach ($units_list as $u): ?>
                                        <option value="<?php echo intval($u['unit_id']); ?>" <?php if ($current_unit_id === intval($u['unit_id'])) echo 'selected'; ?>>
                                            <?php echo htmlspecialchars($u['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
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
                                <label class="iss-field-lbl iss-lbl-issue">Issue Qty *</label>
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
                                <button type="button" class="iss-rm-btn" title="Remove row (old stock &amp; WIP will reverse automatically on Update)" onclick="removeIssueRow(this);" id="closebutton_<?php echo $k; ?>">&times;</button>
                            </div>
                        </div>
                        <div class="iss-floor-bar" id="floorbar_<?php echo $k; ?>">
                            <span class="iss-floor-txt" id="floortxt_<?php echo $k; ?>"></span>
                            <span style="display:inline-flex;align-items:center;gap:5px;">
                                <small style="color:var(--erp-text-muted);font-weight:700;">Floor Packing Type:</small>
                                <select class="form-control pkgtype iss-pkgtype-sel" id="pkgtype_<?php echo $k; ?>" onchange="updateFloorBarPreview('<?php echo $k; ?>')">
                                    <option value="Coil">Coil</option>
                                    <option value="Bobbin">Bobbin</option>
                                    <option value="Spool">Spool</option>
                                    <option value="Wooden Reel">Wooden Reel</option>
                                </select>
                            </span>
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
                            <input type="text" class="form-control goods2" id="goods2_101" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.370 62A..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" />
                        </div>
                        <div class="iss-lot-col">
                            <label class="iss-field-lbl">Heat / Lot No.</label>
                            <select class="form-control lotno" name="lotno[]" id="lotno_101" onchange="onIssueLotChange(this)">
                                <option value="">-- Select Lot --</option>
                            </select>
                        </div>
                        <div>
                            <label class="iss-field-lbl">UOM</label>
                            <select class="form-control uom" name="uom[]" id="uom_101">
                                <option value="">Unit</option>
                                <?php foreach ($units_list as $u): ?>
                                    <option value="<?php echo intval($u['unit_id']); ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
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
                            <label class="iss-field-lbl iss-lbl-issue">Issue Qty *</label>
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
                    <div class="iss-floor-bar" id="floorbar_101">
                        <span class="iss-floor-txt" id="floortxt_101"></span>
                        <span style="display:inline-flex;align-items:center;gap:5px;">
                            <small style="color:var(--erp-text-muted);font-weight:700;">Floor Packing Type:</small>
                            <select class="form-control pkgtype iss-pkgtype-sel" id="pkgtype_101" onchange="updateFloorBarPreview('101')">
                                <option value="Coil">Coil</option>
                                <option value="Bobbin">Bobbin</option>
                                <option value="Spool">Spool</option>
                                <option value="Wooden Reel">Wooden Reel</option>
                            </select>
                        </span>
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
                    <input type="text" class="form-control goods2" id="goods2_" autocomplete="off" placeholder="e.g. SS 0.30, GI 0.370 62A..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_grade_lotno_list')" />
                </div>
                <div class="iss-lot-col">
                    <label class="iss-field-lbl">Heat / Lot No.</label>
                    <select class="form-control lotno" name="lotno[]" id="lotno_" onchange="onIssueLotChange(this)">
                        <option value="">-- Select Lot --</option>
                    </select>
                </div>
                <div>
                    <label class="iss-field-lbl">UOM</label>
                    <select class="form-control uom" name="uom[]" id="uom_">
                        <option value="">Unit</option>
                        <?php foreach ($units_list as $u): ?>
                            <option value="<?php echo intval($u['unit_id']); ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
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
                    <label class="iss-field-lbl iss-lbl-issue">Issue Qty *</label>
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
            <div class="iss-floor-bar" id="floorbar_">
                <span class="iss-floor-txt" id="floortxt_"></span>
                <span style="display:inline-flex;align-items:center;gap:5px;">
                    <small style="color:var(--erp-text-muted);font-weight:700;">Floor Packing Type:</small>
                    <select class="form-control pkgtype iss-pkgtype-sel" id="pkgtype_" onchange="updateFloorBarPreview(this.id.split('_')[1])">
                        <option value="Coil">Coil</option>
                        <option value="Bobbin">Bobbin</option>
                        <option value="Spool">Spool</option>
                        <option value="Wooden Reel">Wooden Reel</option>
                    </select>
                </span>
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
                <select class="form-control" id="received_by_global" name="received_by_global">
                    <option value="">-- Select Employee --</option>
                    <?php
                    $rec_found = false;
                    foreach ($emp_list as $em):
                        $ename = trim((string)($em['emp_name'] ?? ''));
                        $ecode = trim((string)($em['emp_code'] ?? ''));
                        if ($ename === '' && $ecode === '') continue;
                        $elbl = $ename . ($ecode !== '' ? ' (' . $ecode . ')' : '');
                        $sel = ($cur_received_by !== '' && ($cur_received_by === $elbl || $cur_received_by === $ename || $cur_received_by === $ecode)) ? 'selected' : '';
                        if ($sel) $rec_found = true;
                    ?>
                        <option value="<?php echo htmlspecialchars($elbl); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($elbl); ?></option>
                    <?php endforeach; ?>
                    <?php if ($cur_received_by !== '' && !$rec_found): ?>
                        <option value="<?php echo htmlspecialchars($cur_received_by); ?>" selected><?php echo htmlspecialchars($cur_received_by); ?></option>
                    <?php endif; ?>
                </select>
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
        var isRm = ($('#issue_type').val() === 'RM');
        $('#iss_items_container').toggleClass('iss-hide-lot', !isRm);
        if (!isRm) {
            $('#iss_items_container select.lotno').val('');
        }
        $('#iss_items_container [id^="goods2_"]').each(function() {
            var idAttr = $(this).attr('id');
            if (!idAttr) return;
            var id_no = idAttr.substring('goods2_'.length);
            if (id_no !== '' && $('#goods_' + id_no).val()) {
                fun_issue_product_get_qty('goods2_' + id_no);
            }
        });
    }

    function onIssueLotChange(sel) {
        var idAttr = $(sel).attr('id') || '';
        var id_no = idAttr.indexOf('_') !== -1 ? idAttr.substring(idAttr.indexOf('_') + 1) : '';
        if (!id_no) return;
        var opt = sel.options[sel.selectedIndex];
        var lotVal = $(sel).val() || '';
        if (lotVal && opt && opt.getAttribute('data-qty') !== null) {
            var q = parseFloat(opt.getAttribute('data-qty')) || 0;
            var p = parseFloat(opt.getAttribute('data-pkg')) || 0;
            var g = opt.getAttribute('data-grade') || '';
            if (g && parseInt(g, 10) > 0) {
                $('#grade_' + id_no).val(g);
            }
            $('#totalqty_' + id_no).val(q.toFixed(2));
            $('#availpkg_' + id_no).val(Number(p.toFixed(2)));
            checkRowStockState(id_no);
            return;
        }
        // If no lot selected, show overall product stock
        var product_id = $('#goods_' + id_no).val();
        if (!product_id) return;
        jQuery.post("<?php echo base_url() . 'index.php/Store/get_total_qty_with_product_id_grade_lotno'; ?>",
        { product_id: product_id, lotno_val: lotVal, grade_val: '' },
        function(data) {
            var raw = $.trim(String(data || ''));
            var qtyMatch = raw.match(/^-?\d+(?:\.\d+)?/);
            var pkgMatch = raw.match(/P:\s*(-?\d+(?:\.\d+)?)/i);
            $('#totalqty_' + id_no).val((qtyMatch ? parseFloat(qtyMatch[0]) : 0).toFixed(2));
            $('#availpkg_' + id_no).val(Number((pkgMatch ? parseFloat(pkgMatch[1]) : 0).toFixed(2)));
            checkRowStockState(id_no);
        });
    }

    function checkRowStockState(id_no) {
        if (!id_no) return;
        var card = $('#issueqty_' + id_no).closest('.iss-item-card');
        var totalStr = ($('#totalqty_' + id_no).val() || '0').toString();
        var avail = parseFloat(totalStr.split(' ')[0]) || 0;
        var curProd = String($('#goods_' + id_no).val() || '');
        var oldProd = String($('#oldproductid_' + id_no).val() || '');
        var curLot = String($('#lotno_' + id_no).val() || '');
        var oldLot = String($('#oldlotno_' + id_no).val() || '');
        var sameStockBucket = (oldProd !== '' && curProd === oldProd && (curLot === oldLot || $('#issue_type').val() !== 'RM'));
        var oldQty = sameStockBucket ? (parseFloat($('#oldqty_' + id_no).val()) || 0) : 0;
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
        updateFloorBarPreview(id_no);
    }

    var issFloorStockCache = {};
    function updateFloorBarPreview(id_no) {
        if (!id_no) return;
        var bar = $('#floorbar_' + id_no);
        var txt = $('#floortxt_' + id_no);
        if (!bar.length || !$('#goods_' + id_no).val()) {
            bar.hide();
            return;
        }
        var fs = issFloorStockCache[id_no] || null;
        if (!fs) { bar.hide(); return; }

        var wipQ = parseFloat(fs.wip_qty || 0);
        var wipP = parseInt(fs.wip_pkg || 0, 10) || 0;
        var fgQ  = parseFloat(fs.fg_qty || 0);
        var fgP  = parseInt(fs.fg_pkg || 0, 10) || 0;
        var curType = $('#pkgtype_' + id_no).val() || fs.default_type || 'Coil';
        var existTypes = (fs.wip_types && fs.wip_types.length) ? fs.wip_types.join(' / ') : curType;

        var html = '🏭 <b>Floor Stock (Store/stocklist):</b> ';
        if (wipQ > 0 || wipP > 0) {
            html += 'WIP में पहले से <b style="color:#16a34a;">' + wipQ.toFixed(2) + ' Kg</b> (<b>' + wipP + ' ' + $('<div>').text(existTypes).html() + '</b>) है';
        } else {
            html += 'WIP में अभी <b>0.00 Kg</b> है';
        }
        if (fgQ > 0) {
            html += ' &bull; FG में <b>' + fgQ.toFixed(2) + ' Kg</b> (' + fgP + ' ' + $('<div>').text((fs.fg_types || []).join('/') || 'Reel').html() + ')';
        }

        var isRm = ($('#issue_type').val() === 'RM');
        var issQ = parseFloat($('#issueqty_' + id_no).val()) || 0;
        var issP = parseInt($('#issuepkg_' + id_no).val(), 10) || 0;
        var isEdit = !!$('#id').val();
        var oldQ = isEdit ? (parseFloat($('#oldqty_' + id_no).val()) || 0) : 0;
        var oldP = isEdit ? (parseInt($('#oldpkg_' + id_no).val(), 10) || 0) : 0;
        if (isRm && issQ > 0) {
            var afterQ = Math.max(0, wipQ - oldQ + issQ);
            var afterP = Math.max(0, wipP - oldP + issP);
            html += ' &rarr; <span style="color:#0284c7;font-weight:800;">Issue के बाद कुल WIP: ' + afterQ.toFixed(2) + ' Kg (' + afterP + ' ' + $('<div>').text(curType).html() + ' — एक ही row में जुड़ेगा)</span>';
        }
        txt.html(html);
        bar.css('display', 'flex');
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
        // UOM select + Lot dropdown + Grade + Stock are all fetched together in fun_issue_product_get_qty
        fun_issue_product_get_qty('goods2_' + id_no);
        recalcIssueSummary();
    }

    // Override legacy home.php handlers so they never overwrite #lotno_ with legacy disabled options or #grade_ hidden input
    function fun_auto_issue_product_lotno(id_no, product_id) {
        // Handled cleanly inside fun_issue_product_get_qty via get_product_lotno_options_json
    }

    function fun_auto_issue_product_grade(id_no, product_id) {
        // Handled cleanly inside fun_issue_product_get_qty via get_product_lotno_options_json
    }

    // Fetch UOM (from invoice entry / product master), Lot dropdown (with qty & coil/pkg), and live Avail. Qty & Avail. Pkg
    function fun_issue_product_get_qty(id) {
        var id_no = id.substring(id.indexOf('_') + 1);
        var product_id = $('#goods_' + id_no).val();
        if (!product_id) return;

        var isRm = ($('#issue_type').val() === 'RM');
        var lotSel = $('#lotno_' + id_no);
        var uomSel = $('#uom_' + id_no);
        var grdInp = $('#grade_' + id_no);
        var prevLot = lotSel.val() || lotSel.attr('data-saved-lot') || '';

        $.getJSON("<?php echo base_url() . 'index.php/Store/get_product_lotno_options_json'; ?>", { product_id: product_id }, function(res) {
            if (!res) return;

            // 1. Auto-select UOM from unit table (invoice entry unit -> product unit) & default grade
            if (uomSel.length && res.unit_id && parseInt(res.unit_id, 10) > 0) {
                uomSel.val(String(res.unit_id));
            }
            if (grdInp.length && res.grade_id && parseInt(res.grade_id, 10) > 0 && !grdInp.val()) {
                grdInp.val(String(res.grade_id));
            }

            // 2. Populate Heat / Lot No. select box with qty & coil/pkg (ALL active lots enabled!)
            if (lotSel.length) {
                lotSel.empty();
                lotSel.append($('<option></option>').attr('value', '').text('-- Select Lot --'));
                var lots = res.lots || [];
                var matchedPrev = false;
                lots.forEach(function(it) {
                    var opt = $('<option></option>')
                        .attr('value', it.lotno)
                        .attr('data-qty', it.qty)
                        .attr('data-pkg', it.pkg || 0)
                        .attr('data-grade', it.grade_id || 0)
                        .prop('disabled', false)
                        .text(it.label || it.lotno);
                    if (prevLot && it.lotno === prevLot) {
                        opt.prop('selected', true);
                        matchedPrev = true;
                    }
                    lotSel.append(opt);
                });
                if (prevLot && !matchedPrev) {
                    lotSel.append($('<option></option>').attr('value', prevLot).prop('selected', true).text(prevLot));
                } else if (!prevLot && isRm && lots.length === 1) {
                    lotSel.val(lots[0].lotno);
                }
                lotSel.removeAttr('data-saved-lot');
            }

            // 4. Populate Live Floor Stock (Store/stocklist WIP/FG qty + Coil/Bobbin type) & auto-sync Floor Packing Type
            if (res.floor_stock) {
                issFloorStockCache[id_no] = res.floor_stock;
                if (res.floor_stock.default_type && $('#pkgtype_' + id_no).length) {
                    $('#pkgtype_' + id_no).val(res.floor_stock.default_type);
                }
                updateFloorBarPreview(id_no);
            }

            // 3. Set Avail. Qty & Avail. Pkg (lot-specific if RM & lot selected, else total product stock)
            var selLot = isRm && lotSel.length ? (lotSel.val() || '') : '';
            if (selLot && lotSel.length) {
                onIssueLotChange(lotSel[0]);
            } else {
                var tq = parseFloat(res.total_qty || 0) || 0;
                var tp = parseFloat(res.total_pkg || 0) || 0;
                $('#totalqty_' + id_no).val(tq.toFixed(2));
                $('#availpkg_' + id_no).val(Number(tp.toFixed(2)));
                checkRowStockState(id_no);
            }
        });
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
