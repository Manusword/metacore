<?php
$is_edit = (!empty($res2[0]['maint_problem_id']) && intval($res2[0]['maint_problem_id']) > 0);
$r = $is_edit ? $res2[0] : array();

$entry_date = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($r['entry_date']) : date('d-m-Y');
$bd_date = (!empty($r['break_down_date']) && $r['break_down_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($r['break_down_date']) : date('d-m-Y');
$bd_time = (!empty($r['break_down_time']) && $r['break_down_time'] !== '00:00:00') ? date('H:i', strtotime($r['break_down_time'])) : date('H:i');

$rs_date = (!empty($r['repair_start_date']) && $r['repair_start_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($r['repair_start_date']) : '';
$rs_time = (!empty($r['repair_start_time']) && $r['repair_start_time'] !== '00:00:00') ? date('H:i', strtotime($r['repair_start_time'])) : '';

$comp_date = (!empty($r['comp_date']) && $r['comp_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($r['comp_date']) : '';
$comp_time = (!empty($r['comp_time']) && $r['comp_time'] !== '00:00:00') ? date('H:i', strtotime($r['comp_time'])) : '';
$next_pm = (!empty($r['next_pm_date']) && $r['next_pm_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($r['next_pm_date']) : '';

$cur_mc = !empty($r['mc_no']) ? intval($r['mc_no']) : (isset($prefill_mc_id) ? intval($prefill_mc_id) : 0);
$cur_dept = !empty($r['dept']) ? intval($r['dept']) : 0;
$cur_shift = !empty($r['shift']) ? $r['shift'] : ((intval(date('H')) >= 20 || intval(date('H')) < 8) ? 'B' : 'A');
$cur_work = !empty($r['type_of_work']) ? $r['type_of_work'] : 'Breakdown';
$cur_cat = !empty($r['type2']) ? $r['type2'] : 'MBD';
$cur_crit = !empty($r['type']) ? $r['type'] : 'CRITICAL';
$cur_impact = !empty($r['machine_impact']) ? $r['machine_impact'] : 'Full Breakdown';
$cur_prio = !empty($r['priority']) ? $r['priority'] : 'High';
$cur_prob_id = !empty($r['problem_type_id']) ? intval($r['problem_type_id']) : 0;
$cur_status = !empty($r['active']) ? $r['active'] : 'Pending';
$cur_person = isset($r['person']) ? $r['person'] : '';
$cur_si1 = isset($r['shift_incharge1']) ? $r['shift_incharge1'] : '';
$cur_attend = isset($r['attend_by']) ? $r['attend_by'] : '';
$cur_chk = isset($r['checked_by']) ? $r['checked_by'] : '';
$cur_si2 = isset($r['shift_incharge2']) ? $r['shift_incharge2'] : '';
$cur_rating = isset($r['rating']) ? intval($r['rating']) : 0;
$cur_labour = isset($r['labour_cost']) ? floatval($r['labour_cost']) : 0;
$cur_loss = isset($r['production_loss_kg']) ? floatval($r['production_loss_kg']) : 0;

$existing_parts = (isset($parts_rows) && is_array($parts_rows)) ? $parts_rows : array();
?>

<style>
    .mbd-wrap { color: var(--erp-text); }
    .mbd-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mbd-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .mbd-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-red-soft); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4);
    }
    .mbd-pill.ok { background: var(--erp-green-soft); color: var(--erp-green); border-color: rgba(34,197,94,0.4); }
    .mbd-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .mbd-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .mbd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .mbd-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .mbd-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .mbd-btn.primary:hover { background: #cf6506; }

    .mbd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 15px 17px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .mbd-sec-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        padding-bottom: 9px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mbd-sec-title {
        font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.45px;
        color: var(--erp-accent-text); display: flex; align-items: center; gap: 8px;
    }
    .mbd-step-num {
        display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px;
        border-radius: 999px; background: #e37209; color: #ffffff; font-size: 11px; font-weight: 800;
    }
    .mbd-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .mbd-lbl .req { color: var(--erp-red); }
    .mbd-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 35px; font-size: 12.5px;
    }
    .mbd-wrap textarea.form-control { height: auto !important; }

    .mbd-impact-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 9px 13px; border-radius: 8px; margin-top: 8px;
        background: var(--erp-red-soft); border: 1px solid rgba(239,68,68,0.4); font-size: 12px;
    }
    .mbd-impact-bar.partial { background: var(--erp-amber-soft); border-color: rgba(245,158,11,0.45); }
    .mbd-impact-bar.done { background: var(--erp-green-soft); border-color: rgba(34,197,94,0.45); }

    .mbd-part-row {
        display: grid; grid-template-columns: 2fr 1.1fr 76px 76px 96px 96px 1.2fr 32px; gap: 6px; align-items: end;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 7px;
        padding: 8px 9px; margin-bottom: 7px;
    }
    @media (max-width: 1050px) { .mbd-part-row { grid-template-columns: repeat(3, 1fr); } }
    .mbd-flbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); margin-bottom: 2px; }
    .mbd-rm-btn {
        width: 32px; height: 35px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: var(--erp-red-soft); color: var(--erp-red); font-size: 16px; font-weight: 700; cursor: pointer;
    }
    .mbd-cost-strip {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        padding: 10px 14px; background: var(--erp-surface-3); border: 1px solid var(--erp-border); border-radius: 8px; margin-top: 8px;
    }
    .mbd-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none; color: #ffffff !important;
        padding: 10px 28px; border-radius: 7px; font-size: 13.5px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3);
    }
    .mp-ac-wrap { position: relative; }
    .mp-ac-list {
        display: none; position: absolute; left: 0; right: 0; top: 100%; z-index: 999;
        background: var(--erp-surface); border: 1px solid #e37209; border-radius: 7px;
        max-height: 210px; overflow-y: auto; box-shadow: 0 10px 24px rgba(0,0,0,0.35); margin-top: 2px;
    }
    .mp-ac-item {
        padding: 7px 10px; font-size: 12px; cursor: pointer; border-bottom: 1px solid var(--erp-border-soft);
        display: flex; justify-content: space-between; align-items: center; gap: 8px;
    }
    .mp-ac-item:hover { background: var(--erp-accent-soft); }
    .mbd-status-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 11px 15px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .mbd-st-btn {
        padding: 6px 13px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
        transition: all 0.15s ease;
    }
    .mbd-st-btn:hover { border-color: #e37209; color: var(--erp-text-strong); }
    .mbd-st-btn.act-open { background: #dc2626; border-color: #dc2626; color: #ffffff !important; }
    .mbd-st-btn.act-run { background: #d97706; border-color: #d97706; color: #ffffff !important; }
    .mbd-st-btn.act-wait { background: #0284c7; border-color: #0284c7; color: #ffffff !important; }
    .mbd-st-btn.act-done { background: #16a34a; border-color: #16a34a; color: #ffffff !important; }
    .mbd-st-btn.act-cancel { background: #64748b; border-color: #64748b; color: #ffffff !important; }
    .mbd-star-btn {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-muted);
        padding: 4px 9px; border-radius: 6px; font-size: 13px; font-weight: 800; cursor: pointer;
    }
    .mbd-star-btn.on { background: var(--erp-amber-soft); border-color: #f59e0b; color: #f59e0b; }
</style>

<div class="main-content mbd-wrap">
    <div class="mbd-head">
        <div>
            <h1 class="mbd-title">
                <span><?php echo $is_edit ? 'Update Machine Breakdown #' . intval($r['maint_problem_id']) : 'Machine Breakdown & Maintenance Log'; ?></span>
                <span class="mbd-pill <?php echo ($cur_status === 'Completed') ? 'ok' : ''; ?>" id="mbd_head_status_pill">
                    <?php echo htmlspecialchars($cur_status); ?>
                </span>
            </h1>
            <div class="mbd-sub">
                Structured 3-step workflow: Report Breakdown &rarr; Repair &amp; Spare Parts Replaced &rarr; Handover &amp; QC Verification (auto-syncs Machine List &amp; Production Plans)
            </div>
        </div>
        <div class="mbd-btns">
            <a class="mbd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>"><i class="i-Gear"></i> Machine List</a>
            <a class="mbd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Production Plan</a>
            <a class="mbd-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>"><i class="i-File-Clipboard-File--Text"></i> Breakdown Register</a>
        </div>
    </div>

    <input type="hidden" id="mbd_id" value="<?php echo $is_edit ? intval($r['maint_problem_id']) : ''; ?>">
    <input type="hidden" id="mbd_dept" value="<?php echo $cur_dept; ?>">

    <!-- PROMINENT BREAKDOWN STATUS BAR (1-Click Open / Running / Resolved / Cancel) -->
    <div class="mbd-status-bar">
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
            <span style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-text-muted); margin-right:4px;">Breakdown Status:</span>
            <button type="button" class="mbd-st-btn" data-st="Pending" onclick="setMbdStatus('Pending');">Open / Pending</button>
            <button type="button" class="mbd-st-btn" data-st="Under Process" onclick="setMbdStatus('Under Process');">Running / Repairing</button>
            <button type="button" class="mbd-st-btn" data-st="Waiting for Spare" onclick="setMbdStatus('Waiting for Spare');">Waiting for Spare</button>
            <button type="button" class="mbd-st-btn" data-st="Completed" onclick="setMbdStatus('Completed');">&#10003; Resolved / Completed</button>
            <button type="button" class="mbd-st-btn" data-st="Canceled" onclick="setMbdStatus('Canceled');">&times; Canceled</button>
        </div>
        <span style="font-size:11.5px; font-weight:800; color:var(--erp-accent-text);" id="mbd_downtime_top">Downtime: --</span>
    </div>

    <!-- ========================================================= -->
    <!-- STEP 1: BREAKDOWN REPORTING (ALWAYS VISIBLE & FAST)       -->
    <!-- ========================================================= -->
    <div class="mbd-card" style="border-left: 4px solid #ef4444 !important;">
        <div class="mbd-sec-head">
            <div class="mbd-sec-title">
                <span class="mbd-step-num">1</span>
                <span>Breakdown Reporting &amp; Machine Impact</span>
            </div>
            <span style="font-size:11px; color:var(--erp-text-muted);">Report immediately when machine stops or shows fault — repair details can be filled later</span>
        </div>

        <div class="form-row">
            <div class="col-md-4 col-sm-6 mb-2">
                <label class="mbd-lbl">Machine (Wire Rope / Plant) <span class="req">*</span></label>
                <select class="form-control" id="mbd_mc_no" onchange="onMbdMachineChange();">
                    <option value="">-- Select Machine --</option>
                    <?php if (!empty($machines)) { foreach ($machines as $m) {
                        $mlbl = $m['name'] . ' [' . ($m['process_stage'] ?: $m['type']) . ']' . ($m['status'] === 'Under Maintenance' ? ' (UNDER MAINT)' : '');
                    ?>
                        <option value="<?php echo intval($m['mc_id']); ?>" data-dept="<?php echo intval($m['dept']); ?>" <?php if ($cur_mc === intval($m['mc_id'])) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($mlbl); ?>
                        </option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Breakdown Date <span class="req">*</span></label>
                <input type="text" class="form-control" id="mbd_bd_date" value="<?php echo htmlspecialchars($bd_date); ?>" autocomplete="off" onchange="recalcMbdDowntime();">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Breakdown Time <span class="req">*</span></label>
                <input type="time" class="form-control" id="mbd_bd_time" value="<?php echo htmlspecialchars($bd_time); ?>" onchange="recalcMbdDowntime();">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Shift</label>
                <select class="form-control" id="mbd_shift">
                    <option value="A" <?php if ($cur_shift === 'A') echo 'selected'; ?>>Shift A (Day)</option>
                    <option value="B" <?php if ($cur_shift === 'B') echo 'selected'; ?>>Shift B (Night)</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Work Type</label>
                <select class="form-control" id="mbd_work_type">
                    <?php foreach (array('Breakdown', 'Preventive', 'Predictive', 'Overhaul', 'Installation', 'Improvement') as $wt) { ?>
                        <option value="<?php echo $wt; ?>" <?php if ($cur_work === $wt) echo 'selected'; ?>><?php echo $wt; ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mbd-lbl">Machine Impact <span class="req">*</span></label>
                <select class="form-control" id="mbd_impact" onchange="updateMbdImpactBanner();">
                    <option value="Full Breakdown" <?php if ($cur_impact === 'Full Breakdown') echo 'selected'; ?>>Full Breakdown (Machine Stopped)</option>
                    <option value="Partial / Running Slow" <?php if ($cur_impact === 'Partial / Running Slow') echo 'selected'; ?>>Partial Fault (Running Slow)</option>
                    <option value="Preventive / Planned" <?php if ($cur_impact === 'Preventive / Planned') echo 'selected'; ?>>Preventive / Scheduled Stop</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Category</label>
                <select class="form-control" id="mbd_type2">
                    <?php foreach (array('MBD' => 'Mechanical (MBD)', 'EBD' => 'Electrical (EBD)', 'Both' => 'Mech + Elec', 'Utility' => 'Pneumatic / Utility', 'Instrumentation' => 'VFD / Sensor / PLC', 'Other' => 'Other') as $ck => $cl) { ?>
                        <option value="<?php echo $ck; ?>" <?php if ($cur_cat === $ck) echo 'selected'; ?>><?php echo $cl; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Criticality</label>
                <select class="form-control" id="mbd_type">
                    <option value="CRITICAL" <?php if ($cur_crit === 'CRITICAL') echo 'selected'; ?>>CRITICAL</option>
                    <option value="NON CRITICAL" <?php if ($cur_crit === 'NON CRITICAL') echo 'selected'; ?>>NON CRITICAL</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="mbd-lbl">Priority</label>
                <select class="form-control" id="mbd_priority">
                    <?php foreach (array('Urgent', 'High', 'Medium', 'Low') as $pr) { ?>
                        <option value="<?php echo $pr; ?>" <?php if ($cur_prio === $pr) echo 'selected'; ?>><?php echo $pr; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mbd-lbl">Problem / Fault Type</label>
                <select class="form-control" id="mbd_prob_type" onchange="$('#mbd_other_prob_wrap').toggle(this.value === 'Other');">
                    <option value="">-- Select Fault Type --</option>
                    <?php if (!empty($pl)) { foreach ($pl as $p) { ?>
                        <option value="<?php echo intval($p['id']); ?>" <?php if ($cur_prob_id === intval($p['id'])) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($p['name']); ?>
                        </option>
                    <?php } } ?>
                    <option value="Other">+ Add New Fault Type...</option>
                </select>
            </div>

            <div class="col-md-4 col-sm-6 mb-2" id="mbd_other_prob_wrap" style="display:none;">
                <label class="mbd-lbl" style="color:var(--erp-cyan);">New Fault Type Name</label>
                <input type="text" class="form-control" id="mbd_other_prob" placeholder="e.g. Strander Bearing Seized">
            </div>

            <div class="col-md-6 col-sm-12 mb-2">
                <label class="mbd-lbl">Problem / Symptom Description <span class="req">*</span></label>
                <input type="text" class="form-control" id="mbd_problem" placeholder="Describe exact fault observed on machine (e.g. 165/6 Cradle #3 bearing noise & heating)" value="<?php echo htmlspecialchars(isset($r['problem']) ? $r['problem'] : ''); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mbd-lbl">Reported By (Operator)</label>
                <select class="form-control" id="mbd_person">
                    <option value="">-- Select Employee --</option>
                    <?php if (!empty($employees)) { foreach ($employees as $e) {
                        $ec = $e['emp_code'];
                        $en = trim($e['full_name']) ? ($e['full_name'] . ' (' . $ec . ')') : $ec;
                    ?>
                        <option value="<?php echo htmlspecialchars($ec); ?>" <?php if ($cur_person === $ec) echo 'selected'; ?>><?php echo htmlspecialchars($en); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mbd-lbl">Shift Incharge</label>
                <select class="form-control" id="mbd_si1">
                    <option value="">-- Select Incharge --</option>
                    <?php if (!empty($employees)) { foreach ($employees as $e) {
                        $ec = $e['emp_code'];
                        $en = trim($e['full_name']) ? ($e['full_name'] . ' (' . $ec . ')') : $ec;
                    ?>
                        <option value="<?php echo htmlspecialchars($ec); ?>" <?php if ($cur_si1 === $ec) echo 'selected'; ?>><?php echo htmlspecialchars($en); ?></option>
                    <?php } } ?>
                </select>
            </div>
        </div>

        <div class="mbd-impact-bar" id="mbd_impact_bar">
            <span id="mbd_impact_text" style="font-weight:700; color:var(--erp-red);">
                Machine will be marked <b>UNDER BREAKDOWN</b> in Machine List, Production Plan &amp; Production Report until status is set to Completed.
            </span>
            <span style="font-weight:800; color:var(--erp-text-strong);" id="mbd_downtime_badge">Downtime: Ongoing</span>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- STEP 2: DIAGNOSIS, REPAIR & SPARE PARTS REPLACED          -->
    <!-- ========================================================= -->
    <div class="mbd-card" style="border-left: 4px solid #38bdf8 !important;">
        <div class="mbd-sec-head">
            <div class="mbd-sec-title" style="color:var(--erp-cyan);">
                <span class="mbd-step-num" style="background:#0284c7;">2</span>
                <span>Repair Action, Root Cause &amp; Spare Parts Replaced</span>
            </div>
            <span style="font-size:11px; color:var(--erp-text-muted);">Set Status to <b>Completed (Resolved)</b> once machine is ready to run</span>
        </div>

        <div id="mbd_step2_body">
            <div class="form-row">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="mbd-lbl">Breakdown Status <span class="req">*</span></label>
                    <select class="form-control" id="mbd_status" style="font-weight:700;" onchange="onMbdStatusChange();">
                        <option value="Pending" <?php if ($cur_status === 'Pending') echo 'selected'; ?>>Pending (Open)</option>
                        <option value="Under Process" <?php if ($cur_status === 'Under Process') echo 'selected'; ?>>Under Process (Running / Repairing)</option>
                        <option value="Waiting for Spare" <?php if ($cur_status === 'Waiting for Spare') echo 'selected'; ?>>Waiting for Spare</option>
                        <option value="Completed" <?php if ($cur_status === 'Completed') echo 'selected'; ?>>Completed (Resolved / Machine Ready)</option>
                        <option value="Canceled" <?php if ($cur_status === 'Canceled') echo 'selected'; ?>>Canceled</option>
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="mbd-lbl">Attended By (Technician)</label>
                    <select class="form-control" id="mbd_attend_by">
                        <option value="">-- Select Mechanic / Tech --</option>
                        <?php if (!empty($employees)) { foreach ($employees as $e) {
                            $ec = $e['emp_code'];
                            $en = trim($e['full_name']) ? ($e['full_name'] . ' (' . $ec . ')') : $ec;
                        ?>
                            <option value="<?php echo htmlspecialchars($ec); ?>" <?php if ($cur_attend === $ec) echo 'selected'; ?>><?php echo htmlspecialchars($en); ?></option>
                        <?php } } ?>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="mbd-lbl">Repair Start Date</label>
                    <input type="text" class="form-control" id="mbd_rs_date" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($rs_date); ?>" autocomplete="off">
                </div>
                <div class="col-md-1 col-sm-6 mb-2">
                    <label class="mbd-lbl">Start Time</label>
                    <input type="time" class="form-control" id="mbd_rs_time" value="<?php echo htmlspecialchars($rs_time); ?>">
                </div>
                <div class="col-md-2 col-sm-6 mb-2 mbd-comp-field"<?php echo ($cur_status === 'Completed') ? '' : ' style="display:none;"'; ?>>
                    <label class="mbd-lbl">Resolved / Comp. Date</label>
                    <input type="text" class="form-control" id="mbd_comp_date" placeholder="DD-MM-YYYY" value="<?php echo ($cur_status === 'Completed') ? htmlspecialchars($comp_date) : ''; ?>" autocomplete="off" onchange="recalcMbdDowntime();">
                </div>
                <div class="col-md-1 col-sm-6 mb-2 mbd-comp-field"<?php echo ($cur_status === 'Completed') ? '' : ' style="display:none;"'; ?>>
                    <label class="mbd-lbl">Comp. Time</label>
                    <input type="time" class="form-control" id="mbd_comp_time" value="<?php echo ($cur_status === 'Completed') ? htmlspecialchars($comp_time) : ''; ?>" onchange="recalcMbdDowntime();">
                </div>

                <div class="col-md-6 col-sm-12 mb-2">
                    <label class="mbd-lbl">Root Cause Analysis</label>
                    <input type="text" class="form-control" id="mbd_root_cause" placeholder="Why did this breakdown happen? (e.g. Grease dried out / Over-tension / Bearing wear)" value="<?php echo htmlspecialchars(isset($r['root_cause']) ? $r['root_cause'] : ''); ?>">
                </div>
                <div class="col-md-6 col-sm-12 mb-2">
                    <label class="mbd-lbl">Observation &amp; Action Taken</label>
                    <input type="text" class="form-control" id="mbd_action_taken" placeholder="Exact repair work carried out to bring machine back to production" value="<?php echo htmlspecialchars(isset($r['action_taken']) ? $r['action_taken'] : ''); ?>">
                </div>
            </div>

            <!-- Structured Spare Parts Replaced -->
            <div class="d-flex justify-content-between align-items-center mt-2 mb-2 flex-wrap" style="gap:8px;">
                <span style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-accent-text);">Spare Parts Replaced (Tracked in Machine History Timeline)</span>
                <button type="button" class="mbd-btn primary" style="padding:4px 11px; font-size:11px;" onclick="addMbdPartRow();">+ Add Spare Part</button>
            </div>
            <div id="mbd_parts_wrap"></div>

            <div class="mbd-cost-strip">
                <div class="d-flex flex-wrap align-items-center" style="gap:14px;">
                    <div>
                        <label class="mbd-flbl">Est. Production Loss (Kg)</label>
                        <input type="number" step="any" min="0" class="form-control" id="mbd_loss_kg" style="width:125px; height:31px;" value="<?php echo $cur_loss > 0 ? $cur_loss : ''; ?>" placeholder="0.00 Kg">
                    </div>
                    <div>
                        <label class="mbd-flbl">External / Labour Cost (₹)</label>
                        <input type="number" step="any" min="0" class="form-control" id="mbd_labour_cost" style="width:125px; height:31px;" value="<?php echo $cur_labour > 0 ? $cur_labour : ''; ?>" placeholder="0.00" oninput="recalcMbdCosts();">
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center" style="gap:18px;">
                    <div>
                        <div class="mbd-flbl">Spare Parts Cost</div>
                        <div style="font-size:15px; font-weight:800; color:var(--erp-cyan);" id="mbd_parts_tot_disp">₹0.00</div>
                    </div>
                    <div>
                        <div class="mbd-flbl">Total Breakdown Cost</div>
                        <div style="font-size:16px; font-weight:800; color:var(--erp-accent-text);" id="mbd_grand_cost_disp">₹0.00</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- STEP 3: HANDOVER, POST-REPAIR QC & MANAGEMENT REVIEW      -->
    <!-- ========================================================= -->
    <div class="mbd-card" style="border-left: 4px solid #22c55e !important;">
        <div class="mbd-sec-head">
            <div class="mbd-sec-title" style="color:var(--erp-green);">
                <span class="mbd-step-num" style="background:#16a34a;">3</span>
                <span>Handover, Post-Repair Quality Check &amp; Repair Rating</span>
            </div>
            <span id="mbd_rating_hint" style="font-size:11px; color:var(--erp-text-muted); font-weight:600;">Fill handover &amp; give 1–5 Star Rating when breakdown is Resolved / Completed</span>
        </div>

        <div id="mbd_step3_body">
            <div class="form-row">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="mbd-lbl">Checked / Handed Over To</label>
                    <input type="text" class="form-control" id="mbd_checked_by" placeholder="Supervisor / Production Head" value="<?php echo htmlspecialchars($cur_chk); ?>">
                </div>
                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="mbd-lbl">Next Preventive Maint. Date</label>
                    <input type="text" class="form-control" id="mbd_next_pm" placeholder="DD-MM-YYYY" value="<?php echo htmlspecialchars($next_pm); ?>" autocomplete="off">
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="mbd-lbl">Repair Rating (1–5 Stars)</label>
                    <input type="hidden" id="mbd_rating" value="<?php echo intval($cur_rating); ?>">
                    <div class="d-flex align-items-center" style="gap:5px; height:35px;">
                        <?php for ($rt = 1; $rt <= 5; $rt++) { ?>
                            <button type="button" class="mbd-star-btn <?php echo ($cur_rating >= $rt) ? 'on' : ''; ?>" data-star="<?php echo $rt; ?>" onclick="setMbdRating(<?php echo $rt; ?>);"><?php echo $rt; ?> &#9733;</button>
                        <?php } ?>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6 mb-2">
                    <label class="mbd-lbl">Post-Repair Trial / QC Remarks</label>
                    <input type="text" class="form-control" id="mbd_qc_remarks" placeholder="First coil dia, lay length, surface check OK?" value="<?php echo htmlspecialchars(isset($r['qc_remarks']) ? $r['qc_remarks'] : ''); ?>">
                </div>
                <div class="col-md-12 mb-1">
                    <label class="mbd-lbl">Management / MD Review Notes</label>
                    <input type="text" class="form-control" id="mbd_md_review" placeholder="Optional review comments" value="<?php echo htmlspecialchars(isset($r['md_review']) ? $r['md_review'] : ''); ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Save Bar -->
    <div class="d-flex justify-content-end align-items-center mb-4" style="gap:10px;">
        <span id="mbd_saving" style="display:none; color:var(--erp-accent-text); font-size:12px; font-weight:700;">Saving breakdown log...</span>
        <a class="mbd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>">Cancel</a>
        <button type="button" class="mbd-save-btn" id="mbd_save_btn" onclick="saveMbdForm();">
            <?php echo $is_edit ? 'Update Breakdown &amp; Sync Machine Status' : 'Save Breakdown &amp; Sync Machine Status'; ?>
        </button>
    </div>
</div>

<script>
    var mbdInitParts = <?php echo json_encode($existing_parts); ?>;
    var mbdPartSearchTimer = null;

    function mbdEsc(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function onMbdMachineChange() {
        var dept = $('#mbd_mc_no option:selected').attr('data-dept') || 0;
        $('#mbd_dept').val(dept);
    }

    function addMbdPartRow(p) {
        p = p || {};
        var qty = (p.qty !== undefined && p.qty !== '') ? p.qty : 1;
        var uc = (p.unit_cost !== undefined && p.unit_cost !== '') ? p.unit_cost : '';
        var tot = (parseFloat(qty) || 0) * (parseFloat(uc) || 0);
        var html = '<div class="mbd-part-row">'
            + '<div class="mp-ac-wrap">'
                + '<input type="hidden" class="mp-pid" value="' + (p.product_id ? parseInt(p.product_id,10) : 0) + '">'
                + '<label class="mbd-flbl">Spare Part Name * (Type to Search)</label>'
                + '<input type="text" class="form-control mp-name" autocomplete="off" placeholder="Type 2+ chars to search store / custom..." value="' + mbdEsc(p.part_name) + '" oninput="onMbdPartType(this);">'
                + '<div class="mp-ac-list"></div>'
            + '</div>'
            + '<div><label class="mbd-flbl">Size / Spec</label><input type="text" class="form-control mp-spec" placeholder="SKF / 25mm" value="' + mbdEsc(p.part_spec) + '"></div>'
            + '<div><label class="mbd-flbl">Qty</label><input type="number" step="any" min="0" class="form-control mp-qty" value="' + mbdEsc(qty) + '" oninput="recalcMbdCosts();"></div>'
            + '<div><label class="mbd-flbl">Unit</label><input type="text" class="form-control mp-unit" value="' + mbdEsc(p.unit || 'Nos') + '"></div>'
            + '<div><label class="mbd-flbl">Unit Cost (₹)</label><input type="number" step="any" min="0" class="form-control mp-ucost" placeholder="0.00" value="' + mbdEsc(uc) + '" oninput="recalcMbdCosts();"></div>'
            + '<div><label class="mbd-flbl">Total (₹)</label><input type="text" readonly class="form-control mp-tot" style="color:var(--erp-green) !important; font-weight:700;" value="' + tot.toFixed(2) + '"></div>'
            + '<div><label class="mbd-flbl">Remarks</label><input type="text" class="form-control mp-rem" placeholder="Old worn out" value="' + mbdEsc(p.remarks) + '"></div>'
            + '<div><button type="button" class="mbd-rm-btn" onclick="$(this).closest(\'.mbd-part-row\').remove(); recalcMbdCosts();" title="Remove">&times;</button></div>'
            + '</div>';
        $('#mbd_parts_wrap').append(html);
        recalcMbdCosts();
    }

    function onMbdPartType(inp) {
        var $inp = $(inp);
        var $wrap = $inp.closest('.mp-ac-wrap');
        var $list = $wrap.find('.mp-ac-list');
        var term = $.trim($inp.val() || '');
        $wrap.find('.mp-pid').val(0);

        if (mbdPartSearchTimer) clearTimeout(mbdPartSearchTimer);
        if (term.length < 2) {
            $list.hide().empty();
            return;
        }
        mbdPartSearchTimer = setTimeout(function() {
            jQuery.getJSON("<?php echo base_url() . 'index.php/Maintenance/search_spare_parts'; ?>", { term: term }, function(items) {
                if (!items || items.length === 0) {
                    $list.html('<div style="padding:7px 10px; font-size:11px; color:var(--erp-text-muted);">No store item match — custom part name will be saved.</div>').show();
                    return;
                }
                var html = '';
                for (var i = 0; i < items.length; i++) {
                    var it = items[i];
                    html += '<div class="mp-ac-item" data-pid="' + it.product_id + '" data-name="' + mbdEsc(it.name) + '" data-size="' + mbdEsc(it.size) + '" data-unit="' + mbdEsc(it.unit_name || 'Nos') + '" data-rate="' + (parseFloat(it.sales_rate) || 0) + '" onclick="pickMbdSpareItem(this);">'
                        + '<div><strong style="color:var(--erp-text-strong);">' + mbdEsc(it.name) + '</strong>' + (it.size ? ' <span style="color:var(--erp-text-muted); font-size:11px;">(' + mbdEsc(it.size) + ')</span>' : '') + '</div>'
                        + '<span style="font-size:11px; color:var(--erp-cyan); font-weight:700;">' + mbdEsc(it.unit_name || 'Nos') + '</span>'
                        + '</div>';
                }
                $list.html(html).show();
            });
        }, 200);
    }

    function pickMbdSpareItem(el) {
        var $el = $(el);
        var $row = $el.closest('.mbd-part-row');
        $row.find('.mp-pid').val($el.attr('data-pid') || 0);
        $row.find('.mp-name').val($el.attr('data-name') || '');
        if ($el.attr('data-size')) $row.find('.mp-spec').val($el.attr('data-size'));
        if ($el.attr('data-unit')) $row.find('.mp-unit').val($el.attr('data-unit'));
        var rate = parseFloat($el.attr('data-rate')) || 0;
        if (rate > 0 && !$row.find('.mp-ucost').val()) $row.find('.mp-ucost').val(rate);
        $row.find('.mp-ac-list').hide().empty();
        recalcMbdCosts();
    }

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.mp-ac-wrap').length) {
            $('.mp-ac-list').hide();
        }
    });

    function recalcMbdCosts() {
        var partsTot = 0;
        $('#mbd_parts_wrap .mbd-part-row').each(function() {
            var q = parseFloat($(this).find('.mp-qty').val()) || 0;
            var u = parseFloat($(this).find('.mp-ucost').val()) || 0;
            var t = q * u;
            $(this).find('.mp-tot').val(t.toFixed(2));
            partsTot += t;
        });
        var labour = parseFloat($('#mbd_labour_cost').val()) || 0;
        $('#mbd_parts_tot_disp').text('₹' + partsTot.toFixed(2));
        $('#mbd_grand_cost_disp').text('₹' + (partsTot + labour).toFixed(2));
    }

    function setMbdStatus(st) {
        $('#mbd_status').val(st);
        onMbdStatusChange();
    }

    function setMbdRating(val) {
        var cur = parseInt($('#mbd_rating').val(), 10) || 0;
        var next = (cur === val) ? 0 : val;
        $('#mbd_rating').val(next);
        $('.mbd-star-btn').each(function() {
            var s = parseInt($(this).attr('data-star'), 10);
            $(this).toggleClass('on', s <= next);
        });
    }

    function syncMbdStatusPills() {
        var st = $('#mbd_status').val();
        var clsMap = {
            'Pending': 'act-open',
            'Under Process': 'act-run',
            'Waiting for Spare': 'act-wait',
            'Completed': 'act-done',
            'Canceled': 'act-cancel'
        };
        $('.mbd-st-btn').removeClass('act-open act-run act-wait act-done act-cancel');
        $('.mbd-st-btn[data-st="' + st + '"]').addClass(clsMap[st] || 'act-open');

        if (st === 'Completed') {
            $('.mbd-comp-field').show();
            $('#mbd_rating_hint').css('color', 'var(--erp-green)').html('&#10003; Breakdown Resolved — Please enter Handover &amp; Repair Rating (1–5 Stars)');
        } else {
            $('.mbd-comp-field').hide();
            $('#mbd_comp_date').val('');
            $('#mbd_comp_time').val('');
            $('#mbd_rating_hint').css('color', 'var(--erp-text-muted)').html('Fill handover &amp; give 1–5 Star Rating once Breakdown Status is set to <b>Resolved / Completed</b>');
        }
    }

    function onMbdStatusChange() {
        var st = $('#mbd_status').val();
        var dispLbl = (st === 'Completed') ? 'Resolved / Completed' : ((st === 'Under Process') ? 'Running / Repairing' : st);
        $('#mbd_head_status_pill').text(dispLbl).toggleClass('ok', st === 'Completed');
        if (st === 'Completed') {
            $('.mbd-comp-field').show();
            var now = new Date();
            if (!$('#mbd_comp_date').val()) {
                $('#mbd_comp_date').val(String(now.getDate()).padStart(2,'0') + '-' + String(now.getMonth()+1).padStart(2,'0') + '-' + now.getFullYear());
            }
            if (!$('#mbd_comp_time').val()) {
                $('#mbd_comp_time').val(String(now.getHours()).padStart(2,'0') + ':' + String(now.getMinutes()).padStart(2,'0'));
            }
        } else {
            $('.mbd-comp-field').hide();
            $('#mbd_comp_date').val('');
            $('#mbd_comp_time').val('');
        }
        syncMbdStatusPills();
        updateMbdImpactBanner();
        recalcMbdDowntime();
    }

    function updateMbdImpactBanner() {
        var st = $('#mbd_status').val();
        var imp = $('#mbd_impact').val();
        var $bar = $('#mbd_impact_bar');
        $bar.removeClass('partial done');
        if (st === 'Completed' || st === 'Canceled') {
            $bar.addClass('done');
            $('#mbd_impact_text').css('color', 'var(--erp-green)').html('Machine status will automatically restore to <b>WORKING / READY</b> across Machine List &amp; Production Plans.');
        } else if (imp === 'Full Breakdown') {
            $('#mbd_impact_text').css('color', 'var(--erp-red)').html('Machine will be flagged <b>UNDER BREAKDOWN (STOPPED)</b> in Machine List, Production Plan &amp; Production Report.');
        } else {
            $bar.addClass('partial');
            $('#mbd_impact_text').css('color', 'var(--erp-amber)').html('Machine will show a <b>PARTIAL / MAINTENANCE ALERT</b> badge in Machine List &amp; Production Plans while staying runnable.');
        }
    }

    function parseDmyTime(dmy, hm) {
        if (!dmy) return null;
        var p = dmy.split('-');
        if (p.length !== 3) return null;
        var t = (hm || '00:00').split(':');
        return new Date(parseInt(p[2],10), parseInt(p[1],10)-1, parseInt(p[0],10), parseInt(t[0]||0,10), parseInt(t[1]||0,10));
    }

    function recalcMbdDowntime() {
        var d1 = parseDmyTime($('#mbd_bd_date').val(), $('#mbd_bd_time').val());
        var st = $('#mbd_status').val();
        var d2 = (st === 'Completed') ? parseDmyTime($('#mbd_comp_date').val(), $('#mbd_comp_time').val()) : new Date();
        if (!d1 || !d2 || isNaN(d1.getTime()) || isNaN(d2.getTime())) {
            $('#mbd_downtime_badge').text('Downtime: --');
            return;
        }
        var mins = Math.max(0, Math.round((d2 - d1) / 60000));
        var h = Math.floor(mins / 60);
        var m = mins % 60;
        var prefix = (st === 'Completed') ? 'Total Downtime: ' : 'Ongoing Downtime: ';
        var txt = prefix + h + 'h ' + m + 'm (' + mins + ' min)';
        $('#mbd_downtime_badge, #mbd_downtime_top').text(txt);
    }

    function saveMbdForm() {
        var mc = $('#mbd_mc_no').val();
        var prob = $.trim($('#mbd_problem').val() || '');
        if (!mc) { alert('Please select a Machine.'); $('#mbd_mc_no').focus(); return; }
        if (!prob) { alert('Please enter Problem / Symptom Description.'); $('#mbd_problem').focus(); return; }

        var parts = [];
        $('#mbd_parts_wrap .mbd-part-row').each(function() {
            var pn = $.trim($(this).find('.mp-name').val() || '');
            if (pn !== '') {
                parts.push({
                    product_id: parseInt($(this).find('.mp-pid').val(), 10) || 0,
                    part_name: pn,
                    part_spec: $.trim($(this).find('.mp-spec').val() || ''),
                    qty: parseFloat($(this).find('.mp-qty').val()) || 1,
                    unit: $.trim($(this).find('.mp-unit').val() || 'Nos'),
                    unit_cost: parseFloat($(this).find('.mp-ucost').val()) || 0,
                    remarks: $.trim($(this).find('.mp-rem').val() || '')
                });
            }
        });

        $('#mbd_saving').show();
        $('#mbd_save_btn').prop('disabled', true);

        jQuery.post("<?php echo base_url() . 'index.php/Maintenance/breakdown_save'; ?>", {
            id: $('#mbd_id').val(),
            entry_date: $('#mbd_bd_date').val(),
            dept: $('#mbd_dept').val(),
            mc_no: mc,
            shift: $('#mbd_shift').val(),
            type_of_work: $('#mbd_work_type').val(),
            type2: $('#mbd_type2').val(),
            type: $('#mbd_type').val(),
            machine_impact: $('#mbd_impact').val(),
            priority: $('#mbd_priority').val(),
            type_of_problem: $('#mbd_prob_type').val(),
            other_problem_type: $('#mbd_other_prob').val(),
            problem: prob,
            break_down_date: $('#mbd_bd_date').val(),
            break_down_time: $('#mbd_bd_time').val(),
            repair_start_date: $('#mbd_rs_date').val(),
            repair_start_time: $('#mbd_rs_time').val(),
            person: $('#mbd_person').val(),
            shift_incharge1: $('#mbd_si1').val(),
            active: $('#mbd_status').val(),
            attend_by: $('#mbd_attend_by').val(),
            comp_date: $('#mbd_comp_date').val(),
            comp_time: $('#mbd_comp_time').val(),
            root_cause: $('#mbd_root_cause').val(),
            action_taken: $('#mbd_action_taken').val(),
            labour_cost: $('#mbd_labour_cost').val() || 0,
            production_loss_kg: $('#mbd_loss_kg').val() || 0,
            parts_json: JSON.stringify(parts),
            checked_by: $('#mbd_checked_by').val(),
            next_pm_date: $('#mbd_next_pm').val(),
            rating: $('#mbd_rating').val(),
            qc_remarks: $('#mbd_qc_remarks').val(),
            md_review: $('#mbd_md_review').val()
        }, function(resp) {
            var r = $.trim(resp);
            $('#mbd_saving').hide();
            if (r === 'Save' || r === 'Update') {
                if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                if (typeof fun_message === 'function') {
                    fun_message('success', r, 'Breakdown Saved & Machine Status Synced', 'toast-bottom-right');
                }
                showPage('Maintenance/list_breakdown');
            } else {
                alert('Error: ' + r);
                $('#mbd_save_btn').prop('disabled', false);
            }
        });
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#mbd_bd_date, #mbd_rs_date, #mbd_comp_date, #mbd_next_pm').datepicker({ dateFormat: 'dd-mm-yy' });
        }
        onMbdMachineChange();
        if (mbdInitParts && mbdInitParts.length > 0) {
            for (var i = 0; i < mbdInitParts.length; i++) addMbdPartRow(mbdInitParts[i]);
        } else {
            addMbdPartRow();
        }
        syncMbdStatusPills();
        updateMbdImpactBanner();
        recalcMbdDowntime();
    });
</script>
