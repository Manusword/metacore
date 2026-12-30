<?php
$is_edit = (isset($res2[0]['indent_store_req_id']) && !empty($res2[0]['indent_store_req_id']));
if ($is_edit && !empty($res2[0]['entry_date'])) {
    $entry_date = $this->Base->change_date_dmy($res2[0]['entry_date']);
} else {
    $entry_date = date('d-m-Y');
}

$next_issue_no = $this->Storemodel->get_next_issue_slip_no();
$cur_issue_no = ($is_edit && !empty($res2[0]['indent_no'])) ? $res2[0]['indent_no'] : $next_issue_no;
$cur_issue_type = ($is_edit && !empty($res2[0]['issue_type'])) ? $res2[0]['issue_type'] : 'RM';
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
$cur_stage = ($is_edit && isset($res2[0]['stage'])) ? (int)$res2[0]['stage'] : 2;

$default_grade = '';
if (isset($res3) && count($res3) > 0 && !empty($res3[0]['grade'])) {
    $default_grade = $res3[0]['grade'];
}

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
    .iss-form-wrap { color: var(--erp-text); }
    .iss-page-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .iss-page-title {
        display: flex; align-items: center; gap: 10px; margin: 0;
        font-size: 20px; font-weight: 700; color: var(--erp-text-strong);
    }
    .iss-mode-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 700; letter-spacing: 0.4px;
        background: rgba(227,114,9,0.18); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .iss-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .iss-head-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .iss-head-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .iss-head-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .iss-head-btn.primary:hover { background: #cf6506; }

    .iss-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.25);
    }
    .iss-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;
        color: var(--erp-accent-text); padding-bottom: 10px; margin-bottom: 14px; border-bottom: 1px solid var(--erp-border);
    }
    .iss-sec-sub { font-size: 11px; font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--erp-text-muted); }

    .iss-label {
        display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label);
        margin-bottom: 5px; letter-spacing: 0.2px;
    }
    .iss-label .req { color: var(--erp-red); margin-left: 2px; }
    .iss-form-wrap .form-control,
    .iss-form-wrap select.form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 36px; font-size: 13px; padding: 5px 10px;
    }
    .iss-form-wrap .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.22) !important;
    }
    .iss-form-wrap .form-control[readonly] {
        background-color: var(--erp-surface-raised) !important; color: var(--erp-text-label) !important; cursor: default;
    }

    /* Issue Type Pills */
    .iss-type-group { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
    .iss-type-pill { position: relative; margin: 0; cursor: pointer; }
    .iss-type-pill input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
    .iss-type-pill span {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 7px; font-size: 12px; font-weight: 600;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label); transition: all 0.15s ease;
    }
    .iss-type-pill input[type="radio"]:checked + span {
        background: rgba(227,114,9,0.2); border-color: #e37209; color: var(--erp-accent-text);
        box-shadow: 0 0 0 1px rgba(227,114,9,0.4);
    }

    /* Item Rows */
    .iss-item-card {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px;
        padding: 12px 14px; margin-bottom: 10px; transition: border-color 0.15s ease;
    }
    .iss-item-card:hover { border-color: var(--erp-border-strong); }
    .iss-item-card.stock-exceed { border-color: #ef4444 !important; background: rgba(239,68,68,0.06); }
    .iss-item-grid {
        display: grid;
        grid-template-columns: minmax(185px, 2.1fr) minmax(125px, 1.15fr) 64px 122px 82px 88px 80px minmax(110px, 1fr) minmax(125px, 1.2fr) 36px;
        gap: 8px; align-items: end;
    }
    @media (max-width: 1200px) {
        .iss-item-grid { grid-template-columns: repeat(4, minmax(120px, 1fr)); }
    }
    .iss-field-lbl {
        display: block; font-size: 10px; font-weight: 600; text-transform: uppercase;
        letter-spacing: 0.3px; color: var(--erp-text-muted); margin-bottom: 4px;
    }
    .iss-rm-btn {
        width: 34px; height: 36px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: rgba(239,68,68,0.12); color: var(--erp-red) !important;
        display: inline-flex; align-items: center; justify-content: center;
        cursor: pointer; font-size: 15px; font-weight: 700; transition: all 0.15s ease;
    }
    .iss-rm-btn:hover { background: #dc2626; color: #ffffff !important; border-color: #dc2626; }
    .iss-rm-btn.locked {
        opacity: 0.45; cursor: not-allowed; border-color: var(--erp-border-strong);
        background: var(--erp-row-odd); color: var(--erp-text-muted) !important;
    }
    .iss-stock-warn {
        display: none; margin-top: 6px; font-size: 11px; color: var(--erp-red-light);
        background: rgba(239,68,68,0.12); border-left: 3px solid #ef4444;
        padding: 4px 10px; border-radius: 4px;
    }
    .iss-item-card.stock-exceed .iss-stock-warn { display: block; }
    .iss-stock-ok { color: var(--erp-green) !important; font-weight: 700; }
    .iss-stock-zero { color: var(--erp-red) !important; font-weight: 700; }

    /* Summary Bar */
    .iss-summary-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-top: 12px; padding: 12px 16px; border-radius: 8px;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border);
    }
    .iss-sum-metrics { display: flex; flex-wrap: wrap; gap: 18px; align-items: center; }
    .iss-sum-box { display: flex; flex-direction: column; }
    .iss-sum-lbl { font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); }
    .iss-sum-val { font-size: 15px; font-weight: 700; color: var(--erp-text-strong); }
    .iss-sum-val.accent { color: var(--erp-accent-text); }
    .iss-sum-val.green { color: var(--erp-green); }

    .iss-add-btn {
        background: rgba(227,114,9,0.15); border: 1px dashed #e37209; color: var(--erp-accent-text) !important;
        padding: 7px 16px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer;
        transition: all 0.15s ease;
    }
    .iss-add-btn:hover { background: #e37209; color: #ffffff !important; border-style: solid; }

    .iss-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none;
        color: #ffffff !important; padding: 10px 30px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3); transition: all 0.15s ease;
    }
    .iss-save-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(227,114,9,0.45); }
    .iss-info-note {
        font-size: 11px; color: var(--erp-text-muted); background: rgba(56,189,248,0.08);
        border: 1px solid rgba(56,189,248,0.22); border-radius: 6px; padding: 7px 12px;
        display: inline-flex; align-items: center; gap: 6px;
    }
</style>

<div class="main-content iss-form-wrap">
    <div class="iss-page-head">
        <div>
            <h1 class="iss-page-title">
                <span><?php echo $is_edit ? 'Edit Store Issue Slip' : 'Store Material Issue Slip'; ?></span>
                <span class="iss-mode-pill"><?php echo $is_edit ? 'SLIP #' . htmlspecialchars($cur_issue_no) : 'NEW SLIP #' . htmlspecialchars($cur_issue_no); ?></span>
            </h1>
            <div style="font-size:12px; color: var(--erp-text-muted); margin-top:3px;">
                Issue materials from store to department / machine with automatic live stock deduction &amp; validation
            </div>
        </div>
        <div class="iss-head-actions">
            <a class="iss-head-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/list_stock'; ?>">
                <i class="i-Box-Full"></i> Store Stock
            </a>
            <a class="iss-head-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_list'; ?>">
                <i class="i-Receipt-4"></i> View Issue Report
            </a>
        </div>
    </div>

    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php echo $is_edit ? htmlspecialchars($res2[0]['indent_store_req_id']) : ''; ?>">

    <!-- Section 1: Slip & Department Details -->
    <div class="iss-card">
        <div class="iss-sec-title">
            <span>1. Slip &amp; Department Details</span>
            <span class="iss-sec-sub">Select issue type, target department, machine, shift &amp; purpose</span>
        </div>

        <label class="iss-label">Issue Type <span class="req">*</span></label>
        <div class="iss-type-group">
            <?php foreach ($issue_types as $tval => $tlabel) {
                $tid = 'issue_type_' . strtolower($tval);
                $checked = ($cur_issue_type == $tval) ? 'checked' : '';
            ?>
                <label class="iss-type-pill" for="<?php echo $tid; ?>">
                    <input type="radio" name="issue_type" id="<?php echo $tid; ?>" value="<?php echo $tval; ?>" <?php echo $checked; ?> onChange="applyIssueTypeFields();">
                    <span><?php echo $tlabel; ?></span>
                </label>
            <?php } ?>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label">Issue Slip No.</label>
                <input type="text" class="form-control" readonly id="issue_no" value="<?php echo htmlspecialchars($cur_issue_no); ?>" style="font-weight:700; color: var(--erp-accent-text) !important;">
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label">Issue Date <span class="req">*</span></label>
                <input type="text" class="form-control" id="entry_date" required autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo htmlspecialchars($entry_date); ?>">
            </div>

            <div class="col-md-4 col-sm-6 mb-3">
                <label class="iss-label">Department <span class="req">*</span></label>
                <select class="form-control" id="dept" onChange="fun_get_machine_form_dept_id(this.value,'mc_no','diff_id')">
                    <option value="">-- Select Department --</option>
                    <?php foreach ($dept as $d) { ?>
                        <option <?php if ($is_edit && $res2[0]['dept'] == $d['department_id']) { echo 'selected'; } ?> value="<?php echo $d['department_id']; ?>">
                            <?php echo htmlspecialchars($d['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-4 col-sm-6 mb-3">
                <label class="iss-label">Machine No.</label>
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
                <label class="iss-label">Issue Purpose</label>
                <select class="form-control" id="purpose">
                    <option value="">-- Select Purpose --</option>
                    <?php foreach ($purposes as $p) { ?>
                        <option value="<?php echo htmlspecialchars($p); ?>" <?php if ($cur_purpose == $p) { echo 'selected'; } ?>><?php echo htmlspecialchars($p); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <label class="iss-label">Shift</label>
                <select class="form-control" id="shift">
                    <option value="">-- Select Shift --</option>
                    <?php foreach ($shifts as $s) { ?>
                        <option value="<?php echo htmlspecialchars($s); ?>" <?php if ($cur_shift == $s) { echo 'selected'; } ?>><?php echo htmlspecialchars($s); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-5 col-sm-6 mb-2">
                <label class="iss-label">Work Order / Job Ref No.</label>
                <input type="text" class="form-control" id="work_order_no" placeholder="e.g. WO-2026-014 (optional)" value="<?php echo htmlspecialchars($cur_wo); ?>">
            </div>
        </div>
    </div>

    <!-- Section 2: Items to Issue -->
    <div class="iss-card">
        <div class="iss-sec-title">
            <span>2. Items to Issue</span>
            <span class="iss-sec-sub">Type product name to auto-fetch UOM &amp; live available store stock</span>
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
                                <label class="iss-field-lbl">Available Stock</label>
                                <input type="text" readonly class="form-control totalqty" id="totalqty_<?php echo $k; ?>" placeholder="0.00" />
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
                                <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_<?php echo $k; ?>" placeholder="0" value="<?php echo htmlspecialchars($w['pkg']); ?>" />
                            </div>
                            <div>
                                <label class="iss-field-lbl">Received By</label>
                                <input type="text" class="form-control receivedby" id="receivedby_<?php echo $k; ?>" placeholder="Emp code / name" onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($w['receivedby']); ?>" />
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
                            <label class="iss-field-lbl">Available Stock</label>
                            <input type="text" readonly class="form-control totalqty" id="totalqty_101" placeholder="0.00" />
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
                            <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_101" placeholder="0" />
                        </div>
                        <div>
                            <label class="iss-field-lbl">Received By</label>
                            <input type="text" class="form-control receivedby" id="receivedby_101" placeholder="Emp code / name" onKeyUp="op_search(this.id)" />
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
                    <label class="iss-field-lbl">Available Stock</label>
                    <input type="text" readonly class="form-control totalqty" id="totalqty_" placeholder="0.00" />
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
                    <input type="number" step="any" min="0" class="form-control issuepkg" id="issuepkg_" placeholder="0" />
                </div>
                <div>
                    <label class="iss-field-lbl">Received By</label>
                    <input type="text" class="form-control receivedby" id="receivedby_" placeholder="Emp code / name" onKeyUp="op_search(this.id)" />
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

        <!-- Summary & Add Row Bar -->
        <div class="iss-summary-bar">
            <button type="button" id="moreFields" class="iss-add-btn" onclick="moreFields1('readrootjr','writerootjr'); applyIssueTypeFields(); recalcIssueSummary();">
                + Add Item Row
            </button>
            <div class="iss-sum-metrics">
                <div class="iss-sum-box">
                    <span class="iss-sum-lbl">Line Items</span>
                    <span class="iss-sum-val" id="iss_sum_items">1</span>
                </div>
                <div class="iss-sum-box">
                    <span class="iss-sum-lbl">Total Req. Qty</span>
                    <span class="iss-sum-val" id="iss_sum_req">0</span>
                </div>
                <div class="iss-sum-box">
                    <span class="iss-sum-lbl">Total Issue Qty</span>
                    <span class="iss-sum-val accent" id="iss_sum_qty">0</span>
                </div>
                <div class="iss-sum-box">
                    <span class="iss-sum-lbl">Total Packages</span>
                    <span class="iss-sum-val green" id="iss_sum_pkg">0</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 3: Authorization & Remarks -->
    <div class="iss-card">
        <div class="iss-sec-title">
            <span>3. Authorization &amp; Remarks</span>
            <span class="iss-sec-sub">Indentor, requester, status &amp; general slip comments</span>
        </div>

        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label">Indentor <span class="req">*</span></label>
                <input type="text" class="form-control" id="indentor" placeholder="Type emp name / code..." onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($cur_indentor); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="iss-label">Requested By <span class="req">*</span></label>
                <input type="text" class="form-control" id="request_by" placeholder="Type emp name / code..." onKeyUp="op_search(this.id)" value="<?php echo htmlspecialchars($cur_request_by); ?>">
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="iss-label">Status / Stage</label>
                <select class="form-control" id="current_stage">
                    <option value="2" <?php if ($cur_stage == 2) { echo 'selected'; } ?>>Approved (Direct Issue)</option>
                    <option value="1" <?php if ($cur_stage == 1) { echo 'selected'; } ?>>Send to Store</option>
                    <option value="9" <?php if ($cur_stage == 9) { echo 'selected'; } ?>>Rejected</option>
                </select>
            </div>

            <div class="col-md-4 col-sm-12 mb-3">
                <label class="iss-label">General Remarks / Comment</label>
                <input type="text" class="form-control" id="comment" placeholder="Slip notes, batch ref, machine breakdown note..." value="<?php echo htmlspecialchars($cur_comment); ?>">
            </div>
        </div>

        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-top:10px; padding-top:14px; border-top: 1px solid var(--erp-border);">
            <div class="iss-info-note">
                <i class="i-Information" style="color: var(--erp-cyan-bright);"></i>
                <span>Saving immediately deducts issued quantity from Store Stock (and moves RM issues to WIP).</span>
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span id="wait" style="color: var(--erp-accent-text); display:none;"><div class="spinner spinner-info mr-2"></div></span>
                <a class="iss-head-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_list'; ?>">Cancel</a>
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
        // Grade is now embedded in Product Name (e.g. SS 0.30 G304, GI 0.30 38B) and auto-resolved on save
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

    // Override global fun_auto_issue_product_uom to trigger quantity fetch immediately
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

    // Override global fun_issue_product_get_qty to fetch stock & Heat/Lot No. datalist options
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
            $('#totalqty_' + id_no).val(data);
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
