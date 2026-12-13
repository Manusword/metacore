<?php
$is_edit = !empty($res2[0]['entry_id']);
$r = $is_edit ? $res2[0] : array();

$v = function($k, $def = '') use ($r) {
    return (isset($r[$k]) && $r[$k] !== null) ? $r[$k] : $def;
};

$entry_id = $v('entry_id', '');
$entry_date = !empty($r['entry_date']) ? $this->Base->change_date_dmy($r['entry_date']) : date('d-m-Y');
$cur_shift = $v('shift', 'A');
$cur_mc = $v('mc_id', '');
$cur_plan = $v('plan_id', '0');
$cur_op = $v('operation', 'Finish');
$cur_cat = $v('item_category', 'Strand');
$cur_size = $v('size', '');
$cur_const = $v('construction', '');
$cur_mat = $v('material_grade', 'SS');
$cur_spec = $v('spec_label', '');
$cur_wire = $v('input_wire_dia', '');
$cur_wt = $v('wt_mt', '');
$cur_rpm = $v('mc_speed', '');
$cur_pitch = $v('pitch', '');
$cur_ls = $v('line_speed', '');
$cur_cap = $v('mc_capacity', '');
$cur_shrs = $v('shift_hours', '11.5');
$cur_down = $v('down_time', '0');
$cur_run = $v('total_machine_runing_hrs', '11.5');
$cur_dtype = $v('down_type', '');
$cur_dreason = $v('down_reason', '');
$cur_tmtrs = $v('target_mtrs', '');
$cur_qmtrs = $v('qty_in_meter', '');
$cur_qkg = $v('total_qty', '');
$cur_spools = $v('no_of_spools', '');
$cur_scrap = $v('scrap_qty', '0');
$cur_eff = $v('eff_per', '');
$cur_oper = $v('operator_id', '');
$cur_help = $v('helper_id', '');
$cur_stgt = $v('stock_target', 'FG');
$cur_rem = $v('remarks', '');

$plans_json_map = array();
if (!empty($active_plans)) {
    foreach ($active_plans as $ap) {
        $plans_json_map[$ap['plan_id']] = $ap;
    }
}
?>

<style>
    .rpe-wrap { color: var(--erp-text); }
    .rpe-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .rpe-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .rpe-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 700; background: rgba(227,114,9,0.18);
        color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .rpe-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
        border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
        text-decoration: none !important; transition: all 0.15s ease;
    }
    .rpe-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .rpe-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }

    .rpe-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 16px 18px; margin-bottom: 14px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .rpe-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.55px;
        color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .rpe-sub { font-size: 11px; font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--erp-text-muted); }

    .rpe-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .rpe-lbl .req { color: var(--erp-red); }
    .rpe-wrap .form-control,
    .rpe-wrap select.form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 36px; font-size: 13px; padding: 5px 10px;
    }
    .rpe-wrap .form-control[readonly] {
        background-color: var(--erp-input-ro) !important; color: var(--erp-cyan) !important; font-weight: 700;
    }
    .rpe-wrap .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.22) !important;
    }

    /* Shift Toggle Pills */
    .rpe-shift-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
    .rpe-shift-btn {
        height: 36px; border-radius: 6px; border: 1px solid var(--erp-border-strong); background: var(--erp-input-bg);
        color: var(--erp-text-label); font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .rpe-shift-btn.active { background: rgba(227,114,9,0.22); border-color: #e37209; color: var(--erp-accent-text); }

    /* Plan Banner */
    .rpe-plan-banner {
        display: none; background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.35);
        border-radius: 8px; padding: 10px 14px; margin-top: 10px;
    }
    .rpe-plan-banner.show { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; }

    /* Live Efficiency & Stock Dashboard Strip */
    .rpe-live-grid {
        display: grid; grid-template-columns: repeat(4, minmax(150px, 1fr));
        gap: 10px; margin-top: 12px;
    }
    @media (max-width: 900px) { .rpe-live-grid { grid-template-columns: repeat(2, 1fr); } }
    .rpe-live-box {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px; padding: 10px 12px;
    }
    .rpe-live-lbl { font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 600; }
    .rpe-live-val { font-size: 18px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .rpe-eff-good { color: var(--erp-green) !important; }
    .rpe-eff-mid { color: var(--erp-amber) !important; }
    .rpe-eff-low { color: var(--erp-red) !important; }

    .rpe-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none;
        color: #ffffff !important; padding: 10px 28px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3);
    }
    .rpe-save-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(227,114,9,0.45); }
    .rpe-save-next-btn {
        background: #15803d; border: none; color: #ffffff !important;
        padding: 10px 22px; border-radius: 7px; font-size: 13px; font-weight: 700; cursor: pointer;
    }
    .rpe-save-next-btn:hover { background: #166534; }
</style>

<div class="main-content rpe-wrap">
    <div class="rpe-head">
        <div>
            <h1 class="rpe-title">
                <span><?php echo $is_edit ? 'Edit Rope Production Entry' : 'Rope &amp; Strand Shift Production Entry'; ?></span>
                <span class="rpe-pill"><?php echo $is_edit ? 'ENTRY #' . htmlspecialchars($entry_id) : 'LIVE PLAN + STOCK SYNC'; ?></span>
            </h1>
            <div style="font-size:12px; color: var(--erp-text-muted); margin-top:2px;">
                Select Machine &rarr; Pick Active Plan (1-click auto-fill) &rarr; Enter Output &rarr; Auto-updates Plan, Efficiency &amp; WIP/FG Stock
            </div>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <a class="rpe-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Production Plan Board</a>
            <a class="rpe-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Production/list'; ?>"><i class="i-Receipt-4"></i> Production Report</a>
        </div>
    </div>

    <input type="hidden" id="rpe_id" value="<?php echo htmlspecialchars($entry_id); ?>">

    <!-- STEP 1: Date, Shift, Machine, Plan & Crew -->
    <div class="rpe-card">
        <div class="rpe-sec-title">
            <span>1. Shift, Machine, Production Plan &amp; Crew</span>
            <span class="rpe-sub">Selecting a Plan auto-fills Size, Operation, Construction, WT/Mtr, RPM &amp; Pitch</span>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Date <span class="req">*</span></label>
                <input type="text" class="form-control" id="rpe_entry_date" autocomplete="off" value="<?php echo htmlspecialchars($entry_date); ?>">
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Shift <span class="req">*</span></label>
                <input type="hidden" id="rpe_shift" value="<?php echo htmlspecialchars($cur_shift); ?>">
                <div class="rpe-shift-wrap">
                    <button type="button" class="rpe-shift-btn <?php if ($cur_shift === 'A') echo 'active'; ?>" onclick="setRpeShift('A', this)">Shift A</button>
                    <button type="button" class="rpe-shift-btn <?php if ($cur_shift === 'B') echo 'active'; ?>" onclick="setRpeShift('B', this)">Shift B</button>
                </div>
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Machine <span class="req">*</span></label>
                <select class="form-control" id="rpe_mc_no" onchange="onRpeMachineChange();">
                    <option value="">-- Select M/C --</option>
                    <?php foreach ($machine as $m) {
                        $is_bd_mc = (isset($m['status']) && $m['status'] === 'Under Maintenance');
                    ?>
                        <option value="<?php echo $m['mc_id']; ?>"
                                data-stage="<?php echo htmlspecialchars($m['process_stage']); ?>"
                                data-rpm="<?php echo htmlspecialchars($m['max_speed']); ?>"
                                <?php if ($cur_mc == $m['mc_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($m['name']); ?> (<?php echo htmlspecialchars($m['process_stage']); ?>)<?php echo $is_bd_mc ? ' [UNDER BREAKDOWN]' : ''; ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-6 col-sm-12 mb-3">
                <label class="rpe-lbl">Connected Production Plan (Auto-fills Spec &amp; Updates Plan Progress)</label>
                <select class="form-control" id="rpe_plan_id" onchange="onRpePlanSelect();">
                    <option value="0">-- Direct Entry (No Plan Linked) --</option>
                    <?php if (!empty($active_plans)) { foreach ($active_plans as $ap) {
                        $rem_kg = max(0, floatval($ap['target_qty']) - floatval($ap['produced_qty']));
                        $lbl = ($ap['plan_code'] ? $ap['plan_code'] : 'P' . $ap['plan_id']) . ' | ' . $ap['spec_label']
                             . ($ap['customer_name'] ? ' — ' . $ap['customer_name'] : '')
                             . ' (Rem: ' . number_format($rem_kg, 1) . ' Kg)';
                    ?>
                        <option value="<?php echo $ap['plan_id']; ?>" <?php if ($cur_plan == $ap['plan_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($lbl); ?>
                        </option>
                    <?php } } ?>
                </select>
            </div>
        </div>

        <!-- Connected Plan Live Progress Banner -->
        <div class="rpe-plan-banner" id="rpe_plan_banner">
            <div>
                <span style="background: var(--erp-surface-3); border: 1px solid var(--erp-border-strong); color: var(--erp-accent-text); padding:2px 8px; border-radius:4px; font-weight:700; font-size:11px;" id="rpe_pb_code"></span>
                <strong style="color: var(--erp-text-strong); margin-left:6px; font-size:13px;" id="rpe_pb_spec"></strong>
                <span style="color: var(--erp-cyan); font-size:11.5px; font-weight:700; margin-left:8px;" id="rpe_pb_rm"></span>
                <span style="color: var(--erp-text-muted); font-size:11.5px; margin-left:6px;" id="rpe_pb_client"></span>
            </div>
            <div style="display:flex; gap:14px; font-size:12px;">
                <span>Target: <b style="color: var(--erp-text-strong);" id="rpe_pb_target">0</b> Kg</span>
                <span>Done: <b style="color: var(--erp-green);" id="rpe_pb_done">0</b> Kg</span>
                <span>Balance: <b style="color: var(--erp-red-light);" id="rpe_pb_rem">0</b> Kg</span>
            </div>
        </div>

        <div class="form-row mt-3">
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="rpe-lbl">Operator <span class="req">*</span></label>
                <select class="form-control" id="rpe_operator">
                    <option value="">-- Select Operator --</option>
                    <?php if (!empty($employees)) { foreach ($employees as $emp) { ?>
                        <option value="<?php echo htmlspecialchars($emp['emp_code']); ?>" <?php if ($cur_oper == $emp['emp_code']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($emp['full_name'] . ' (' . $emp['emp_code'] . ')'); ?>
                        </option>
                    <?php } } ?>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <label class="rpe-lbl">Helper</label>
                <select class="form-control" id="rpe_helper">
                    <option value="">-- Select Helper (Optional) --</option>
                    <?php if (!empty($employees)) { foreach ($employees as $emp) { ?>
                        <option value="<?php echo htmlspecialchars($emp['emp_code']); ?>" <?php if ($cur_help == $emp['emp_code']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($emp['full_name'] . ' (' . $emp['emp_code'] . ')'); ?>
                        </option>
                    <?php } } ?>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Operation <span class="req">*</span></label>
                <select class="form-control" id="rpe_operation" onchange="onRpeOpChange();">
                    <option value="Finish" <?php if ($cur_op === 'Finish') echo 'selected'; ?>>Finish (FG)</option>
                    <option value="Outer Core" <?php if ($cur_op === 'Outer Core') echo 'selected'; ?>>Outer Core (WIP)</option>
                    <option value="Center Core" <?php if ($cur_op === 'Center Core') echo 'selected'; ?>>Center Core (WIP)</option>
                    <option value="Rewinding" <?php if ($cur_op === 'Rewinding') echo 'selected'; ?>>Rewinding (FG)</option>
                    <option value="Spooling" <?php if ($cur_op === 'Spooling') echo 'selected'; ?>>Spooling (WIP)</option>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Stock Destination</label>
                <select class="form-control" id="rpe_stock_target" onchange="recalcRpeAll('stock');">
                    <option value="FG" <?php if ($cur_stgt === 'FG') echo 'selected'; ?>>FG (Finished Goods)</option>
                    <option value="WIP" <?php if ($cur_stgt === 'WIP') echo 'selected'; ?>>WIP (On Machines / Floor)</option>
                </select>
            </div>

            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Type</label>
                <select class="form-control" id="rpe_item_category" onchange="buildRpeSpec();">
                    <option value="Strand" <?php if ($cur_cat === 'Strand') echo 'selected'; ?>>Strand</option>
                    <option value="Rope" <?php if ($cur_cat === 'Rope') echo 'selected'; ?>>Rope</option>
                </select>
            </div>
        </div>
    </div>

    <!-- STEP 2: Technical Specs & Machine Parameters -->
    <div class="rpe-card">
        <div class="rpe-sec-title">
            <span>2. Rope / Strand Technical Parameters (Auto-Filled From Plan)</span>
            <span class="rpe-sub">Editable if actual machine RPM or pitch differed during shift</span>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Size (mm)</label>
                <input type="number" step="0.01" class="form-control" id="rpe_size" placeholder="1.50" value="<?php echo htmlspecialchars($cur_size); ?>" oninput="buildRpeSpec();">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Construction</label>
                <input type="text" class="form-control" id="rpe_construction" list="rpe_const_list" placeholder="1x19 / 3x9 / 7x7" value="<?php echo htmlspecialchars($cur_const); ?>" oninput="buildRpeSpec();">
                <datalist id="rpe_const_list">
                    <option value="1+6"></option>
                    <option value="3x9"></option>
                    <option value="1x19"></option>
                    <option value="7x7"></option>
                    <option value="7x19"></option>
                </datalist>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Material / Grade</label>
                <?php
                $rpe_ss_grades = array();
                $rpe_gi_grades = array();
                if (!empty($grade) && is_array($grade)) {
                    foreach ($grade as $gr) {
                        $gn = trim((string)$gr['name']);
                        if ($gn === '') continue;
                        $up = strtoupper($gn);
                        if (strpos($up, 'G3') === 0 || strpos($up, 'SS') !== false) {
                            $rpe_ss_grades[] = $gr;
                        } else {
                            $rpe_gi_grades[] = $gr;
                        }
                    }
                }
                ?>
                <select class="form-control" id="rpe_material_grade" onchange="buildRpeSpec();">
                    <?php if (!empty($rpe_ss_grades)) { ?>
                    <optgroup label="Stainless Steel (SS)">
                        <?php foreach ($rpe_ss_grades as $sg) {
                            $val_s = 'SS ' . trim($sg['name']);
                            $is_s = ($cur_mat === $val_s || ($cur_mat === 'SS' && strtoupper(trim($sg['name'])) === 'G304'));
                        ?>
                            <option value="<?php echo htmlspecialchars($val_s); ?>" <?php if ($is_s) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($val_s); ?>
                            </option>
                        <?php } ?>
                    </optgroup>
                    <?php } ?>
                    <?php if (!empty($rpe_gi_grades)) { ?>
                    <optgroup label="Galvanized Iron (GI)">
                        <?php foreach ($rpe_gi_grades as $gg) {
                            $val_g = 'GI ' . trim($gg['name']);
                            $is_g = ($cur_mat === $val_g);
                        ?>
                            <option value="<?php echo htmlspecialchars($val_g); ?>" <?php if ($is_g) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($val_g); ?>
                            </option>
                        <?php } ?>
                    </optgroup>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Input Wire (RM + Grade)</label>
                <input type="text" class="form-control" id="rpe_input_wire_dia" placeholder="e.g. SS 0.30 G304 / GI 0.30 38B" value="<?php echo htmlspecialchars($cur_wire); ?>">
            </div>
            <div class="col-md-4 col-sm-12 mb-3">
                <label class="rpe-lbl">Spec Label (Saved in Report &amp; Stock)</label>
                <input type="text" class="form-control" id="rpe_spec_label" placeholder="e.g. 1.50 mm Strand (1x19) SS" value="<?php echo htmlspecialchars($cur_spec); ?>">
            </div>

            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">WT / Mtr (g/m)</label>
                <input type="number" step="0.01" class="form-control" id="rpe_wt_mt" placeholder="11.2" value="<?php echo htmlspecialchars($cur_wt); ?>" oninput="recalcRpeAll('wt');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">M/C Speed (RPM)</label>
                <input type="number" step="any" class="form-control" id="rpe_mc_speed" placeholder="1200" value="<?php echo htmlspecialchars($cur_rpm); ?>" oninput="recalcRpeAll('rpm');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Pitch (mm)</label>
                <input type="number" step="0.1" class="form-control" id="rpe_pitch" placeholder="16" value="<?php echo htmlspecialchars($cur_pitch); ?>" oninput="recalcRpeAll('pitch');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Line Speed (m/min)</label>
                <input type="number" step="0.01" class="form-control" id="rpe_line_speed" readonly value="<?php echo htmlspecialchars($cur_ls); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">M/C Capacity (m/hr)</label>
                <input type="number" step="0.1" class="form-control" id="rpe_mc_capacity" readonly value="<?php echo htmlspecialchars($cur_cap); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">100% Target (Mtrs)</label>
                <input type="number" step="1" class="form-control" id="rpe_target_mtrs" readonly value="<?php echo htmlspecialchars($cur_tmtrs); ?>">
            </div>
        </div>
    </div>

    <!-- STEP 3: Shift Hours, Downtime, Output & Live Efficiency -->
    <div class="rpe-card">
        <div class="rpe-sec-title">
            <span>3. Shift Output, Downtime &amp; Live Efficiency</span>
            <span class="rpe-sub">Enter Meters OR Kgs — auto-converts &amp; calculates Efficiency %</span>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Shift Hours</label>
                <input type="number" step="0.5" class="form-control" id="rpe_shift_hours" value="<?php echo htmlspecialchars($cur_shrs ?: '11.5'); ?>" oninput="recalcRpeAll('hrs');">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Down Time (Hrs)</label>
                <input type="number" step="0.25" min="0" class="form-control" id="rpe_down_time" value="<?php echo htmlspecialchars($cur_down ?: '0'); ?>" oninput="recalcRpeAll('hrs');">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="rpe-lbl">Running Hours</label>
                <input type="number" step="0.25" class="form-control" id="rpe_run_hours" readonly value="<?php echo htmlspecialchars($cur_run ?: '11.5'); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="rpe-lbl">Down Type</label>
                <select class="form-control" id="rpe_down_type">
                    <option value="">None</option>
                    <?php foreach (array('Wire Break', 'Bobbin Change', 'MBD', 'EBD', 'Die', 'Size Change Over', 'Program Change', 'No Material', 'Bobbin Short', 'Operator', 'Other') as $dt) { ?>
                        <option value="<?php echo htmlspecialchars($dt); ?>" <?php if ($cur_dtype === $dt) echo 'selected'; ?>><?php echo htmlspecialchars($dt); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="rpe-lbl">Down Reason / Notes</label>
                <input type="text" class="form-control" id="rpe_down_reason" placeholder="Optional detail..." value="<?php echo htmlspecialchars($cur_dreason); ?>">
            </div>

            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Qty in Meter <span class="req">*</span></label>
                <input type="number" step="any" min="0" class="form-control" id="rpe_qty_meter" placeholder="Enter Mtrs" style="border-color:#e37209 !important; font-weight:700;" value="<?php echo htmlspecialchars($cur_qmtrs); ?>" oninput="recalcRpeAll('mtrs');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Qty in Kgs <span class="req">*</span></label>
                <input type="number" step="any" min="0" class="form-control" id="rpe_qty_kg" placeholder="Enter Kgs" style="border-color:#4ade80 !important; font-weight:700;" value="<?php echo htmlspecialchars($cur_qkg); ?>" oninput="recalcRpeAll('kgs');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">No. of Spools / Reels</label>
                <input type="number" min="0" class="form-control" id="rpe_spools" placeholder="e.g. 2" value="<?php echo htmlspecialchars($cur_spools); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="rpe-lbl">Scrap (Kg)</label>
                <input type="number" step="0.1" min="0" class="form-control" id="rpe_scrap" value="<?php echo htmlspecialchars($cur_scrap ?: '0'); ?>" oninput="recalcRpeAll('scrap');">
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="rpe-lbl">Eff %</label>
                <input type="number" step="0.1" class="form-control" id="rpe_eff" readonly value="<?php echo htmlspecialchars($cur_eff); ?>">
            </div>
            <div class="col-md-3 col-sm-12 mb-2">
                <label class="rpe-lbl">Shift Remarks</label>
                <input type="text" class="form-control" id="rpe_remarks" placeholder="Quality / spool note..." value="<?php echo htmlspecialchars($cur_rem); ?>">
            </div>
        </div>

        <!-- Live Efficiency & Stock Impact Strip -->
        <div class="rpe-live-grid">
            <div class="rpe-live-box">
                <div class="rpe-live-lbl">Live Shift Efficiency</div>
                <div class="rpe-live-val" id="rpe_eff_disp">0.0%</div>
            </div>
            <div class="rpe-live-box">
                <div class="rpe-live-lbl">WIP Wire Consumed (Stock Out)</div>
                <div class="rpe-live-val" style="color: var(--erp-amber);" id="rpe_wip_out_disp">0.00 Kg</div>
            </div>
            <div class="rpe-live-box">
                <div class="rpe-live-lbl" id="rpe_stk_in_lbl">Added to FG Stock (Stock In)</div>
                <div class="rpe-live-val" style="color: var(--erp-green);" id="rpe_stk_in_disp">0.00 Kg</div>
            </div>
            <div class="rpe-live-box">
                <div class="rpe-live-lbl">Plan Sync</div>
                <div class="rpe-live-val" style="font-size:13px; color: var(--erp-cyan); margin-top:6px;" id="rpe_plan_sync_disp">Direct Entry</div>
            </div>
        </div>

        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-top:16px; padding-top:14px; border-top: 1px solid var(--erp-border);">
            <div style="font-size:12px; color: var(--erp-text-muted);">
                Saving automatically updates <b>Production Report</b>, <b>Plan Progress</b>, <b>WIP / FG Stock</b>, and <b>Breakdown Log</b> (when Down Time &gt; 0).
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span id="rpe_wait" style="color: var(--erp-accent-text); display:none;"><div class="spinner spinner-info mr-2"></div></span>
                <a class="rpe-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/list'; ?>">Cancel</a>
                <?php if (!$is_edit) { ?>
                    <button type="button" class="rpe-save-next-btn" onclick="saveRopeEntry(true);">Save &amp; Next Machine</button>
                <?php } ?>
                <button type="button" class="rpe-save-btn" id="rope_pro_save" onclick="saveRopeEntry(false);">
                    <?php echo $is_edit ? 'Update Production Entry' : 'Save Production Entry'; ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    var rpePlansMap = <?php echo json_encode($plans_json_map); ?>;

    function setRpeShift(sh, btn) {
        $('#rpe_shift').val(sh);
        $('.rpe-shift-btn').removeClass('active');
        $(btn).addClass('active');
    }

    function onRpeOpChange() {
        var op = $('#rpe_operation').val();
        if (op === 'Finish' || op === 'Rewinding') {
            $('#rpe_stock_target').val('FG');
        } else {
            $('#rpe_stock_target').val('WIP');
        }
        recalcRpeAll('stock');
    }

    function buildRpeSpec() {
        var dia = $.trim($('#rpe_size').val() || '');
        var cat = $('#rpe_item_category').val() || 'Strand';
        var con = $.trim($('#rpe_construction').val() || '');
        var mat = $('#rpe_material_grade').val() || 'SS';
        var parts = [];
        if (dia) parts.push(dia + ' mm');
        parts.push(cat);
        if (con) parts.push('(' + con + ')');
        if (mat) parts.push(mat);
        $('#rpe_spec_label').val(parts.join(' '));
    }

    function onRpeMachineChange() {
        var mcId = $('#rpe_mc_no').val();
        if (!mcId) return;

        jQuery.post("<?php echo base_url() . 'index.php/Production/get_plans_for_rope_machine'; ?>",
        { mc_id: mcId },
        function(resp) {
            if (!resp) return;
            var sel = $('#rpe_plan_id');
            var prevVal = sel.val();
            sel.empty();
            sel.append('<option value="0">-- Direct Entry (No Plan Linked) --</option>');

            if (resp.assigned && resp.assigned.length > 0) {
                var og1 = $('<optgroup label="Assigned to This Machine"></optgroup>');
                resp.assigned.forEach(function(p) {
                    rpePlansMap[p.plan_id] = p;
                    var rem = Math.max(0, (parseFloat(p.target_qty) || 0) - (parseFloat(p.produced_qty) || 0));
                    var txt = (p.plan_code || ('P' + p.plan_id)) + ' | ' + (p.spec_label || '') + (p.customer_name ? ' — ' + p.customer_name : '') + ' (Rem: ' + rem.toFixed(1) + ' Kg)';
                    og1.append($('<option></option>').val(p.plan_id).text(txt));
                });
                sel.append(og1);
            }

            if (resp.others && resp.others.length > 0) {
                var og2 = $('<optgroup label="Other Active Plans"></optgroup>');
                resp.others.forEach(function(p) {
                    rpePlansMap[p.plan_id] = p;
                    var rem = Math.max(0, (parseFloat(p.target_qty) || 0) - (parseFloat(p.produced_qty) || 0));
                    var txt = (p.plan_code || ('P' + p.plan_id)) + ' | ' + (p.spec_label || '') + ' (Rem: ' + rem.toFixed(1) + ' Kg)';
                    og2.append($('<option></option>').val(p.plan_id).text(txt));
                });
                sel.append(og2);
            }

            // Auto-select the first assigned plan on new entry for 1-click speed!
            if (!$('#rpe_id').val() && resp.assigned && resp.assigned.length > 0) {
                sel.val(resp.assigned[0].plan_id);
                onRpePlanSelect();
            } else if (prevVal && sel.find('option[value="' + prevVal + '"]').length) {
                sel.val(prevVal);
            }
        }, 'json');
    }

    function onRpePlanSelect() {
        var pid = $('#rpe_plan_id').val();
        var p = rpePlansMap[pid];
        if (!pid || pid == '0' || !p) {
            $('#rpe_plan_banner').removeClass('show');
            $('#rpe_plan_sync_disp').text('Direct Entry (No Plan)');
            return;
        }

        var t = parseFloat(p.target_qty) || 0;
        var d = parseFloat(p.produced_qty) || 0;
        var rem = Math.max(0, t - d);

        var rmDisp = p.in_name || p.input_wire_dia || '';
        var wipAvail = parseFloat(p.wip_rm_kg) || 0;
        $('#rpe_pb_code').text(p.plan_code || ('P' + p.plan_id));
        $('#rpe_pb_spec').text(p.spec_label || '');
        $('#rpe_pb_rm').text(rmDisp ? ('RM: ' + rmDisp + ' (WIP: ' + wipAvail.toFixed(1) + ' Kg)') : '');
        $('#rpe_pb_client').text(p.customer_name ? ('Client: ' + p.customer_name + (p.order_ref ? ' | PO: ' + p.order_ref : '')) : '');
        $('#rpe_pb_target').text(t.toFixed(1));
        $('#rpe_pb_done').text(d.toFixed(1));
        $('#rpe_pb_rem').text(rem.toFixed(1));
        $('#rpe_plan_banner').addClass('show');
        $('#rpe_plan_sync_disp').text('Auto-syncs ' + (p.plan_code || ('P' + p.plan_id)));

        // Auto-fill technical specs from plan
        if (p.operation) $('#rpe_operation').val(p.operation);
        if (p.item_category) $('#rpe_item_category').val(p.item_category);
        if (p.size) $('#rpe_size').val(p.size);
        if (p.construction) $('#rpe_construction').val(p.construction);
        if (p.material_grade) $('#rpe_material_grade').val(p.material_grade);
        if (rmDisp) $('#rpe_input_wire_dia').val(rmDisp);
        if (p.spec_label) $('#rpe_spec_label').val(p.spec_label);
        if (parseFloat(p.wt_mt) > 0) $('#rpe_wt_mt').val(p.wt_mt);
        if (parseFloat(p.mc_speed) > 0) $('#rpe_mc_speed').val(p.mc_speed);
        if (parseFloat(p.pitch) > 0) $('#rpe_pitch').val(p.pitch);
        if (parseFloat(p.shift_hours) > 0) $('#rpe_shift_hours').val(p.shift_hours);

        onRpeOpChange();
        recalcRpeAll('plan');
    }

    function recalcRpeAll(source) {
        var sh = parseFloat($('#rpe_shift_hours').val()) || 0;
        var dn = parseFloat($('#rpe_down_time').val()) || 0;
        var run = Math.max(0, sh - dn);
        $('#rpe_run_hours').val(run.toFixed(2).replace(/\.00$/, ''));

        var rpm = parseFloat($('#rpe_mc_speed').val()) || 0;
        var pitch = parseFloat($('#rpe_pitch').val()) || 0;
        var wt = parseFloat($('#rpe_wt_mt').val()) || 0;

        var ls = (rpm > 0 && pitch > 0) ? ((rpm * pitch) / 1000) : 0;
        $('#rpe_line_speed').val(ls > 0 ? ls.toFixed(2) : '');

        var cap = (ls > 0) ? (ls * 60) : 0;
        $('#rpe_mc_capacity').val(cap > 0 ? cap.toFixed(1) : '');

        var tgt_m = (cap > 0 && run > 0) ? (cap * run) : 0;
        $('#rpe_target_mtrs').val(tgt_m > 0 ? Math.round(tgt_m) : '');

        if (wt > 0) {
            if (source === 'mtrs') {
                var qm = parseFloat($('#rpe_qty_meter').val()) || 0;
                $('#rpe_qty_kg').val(qm > 0 ? ((wt * qm) / 1000).toFixed(2) : '');
            } else if (source === 'kgs') {
                var qk = parseFloat($('#rpe_qty_kg').val()) || 0;
                $('#rpe_qty_meter').val(qk > 0 ? Math.round((qk * 1000) / wt) : '');
            } else if (source === 'wt' || source === 'plan') {
                var qm0 = parseFloat($('#rpe_qty_meter').val()) || 0;
                var qk0 = parseFloat($('#rpe_qty_kg').val()) || 0;
                if (qm0 > 0) $('#rpe_qty_kg').val(((wt * qm0) / 1000).toFixed(2));
                else if (qk0 > 0) $('#rpe_qty_meter').val(Math.round((qk0 * 1000) / wt));
            }
        }

        var prod_m = parseFloat($('#rpe_qty_meter').val()) || 0;
        var prod_kg = parseFloat($('#rpe_qty_kg').val()) || 0;
        var scrap = parseFloat($('#rpe_scrap').val()) || 0;

        var eff = (tgt_m > 0 && prod_m > 0) ? ((prod_m * 100) / tgt_m) : 0;
        $('#rpe_eff').val(eff > 0 ? eff.toFixed(1) : '');

        var effEl = $('#rpe_eff_disp');
        effEl.removeClass('rpe-eff-good rpe-eff-mid rpe-eff-low');
        effEl.text(eff > 0 ? eff.toFixed(1) + '%' : '0.0%');
        if (eff >= 85) effEl.addClass('rpe-eff-good');
        else if (eff >= 70) effEl.addClass('rpe-eff-mid');
        else if (eff > 0) effEl.addClass('rpe-eff-low');

        var stgt = $('#rpe_stock_target').val() || 'FG';
        $('#rpe_wip_out_disp').text((prod_kg + scrap).toFixed(2) + ' Kg');
        $('#rpe_stk_in_lbl').text(stgt === 'FG' ? 'Added to FG Stock (Stock In)' : 'Added to WIP Stock (On Floor)');
        $('#rpe_stk_in_disp').text(prod_kg.toFixed(2) + ' Kg');
    }

    function saveRopeEntry(stayForNext) {
        var entry_date = $.trim($('#rpe_entry_date').val() || '');
        var shift1 = $('#rpe_shift').val();
        var mc_no = $('#rpe_mc_no').val();
        var operator1 = $('#rpe_operator').val();
        var qty_m = parseFloat($('#rpe_qty_meter').val()) || 0;
        var qty_kg = parseFloat($('#rpe_qty_kg').val()) || 0;

        if (!entry_date) { $('#rpe_entry_date').focus(); fun_message('warning','Warning','Select Entry Date','toast-bottom-right'); return false; }
        if (!mc_no) { $('#rpe_mc_no').focus(); fun_message('warning','Warning','Select Machine','toast-bottom-right'); return false; }
        if (!operator1) { $('#rpe_operator').focus(); fun_message('warning','Warning','Select Operator','toast-bottom-right'); return false; }
        if (qty_m <= 0 && qty_kg <= 0) { $('#rpe_qty_meter').focus(); fun_message('warning','Warning','Enter Produced Qty in Meters or Kgs','toast-bottom-right'); return false; }

        $('#rpe_wait').show();
        $('#rope_pro_save, .rpe-save-next-btn').prop('disabled', true);

        jQuery.post("<?php echo base_url() . 'index.php/Production/rope_save'; ?>",
        {
            id: $('#rpe_id').val(),
            plan_id: $('#rpe_plan_id').val() || 0,
            entry_date: entry_date,
            shift1: shift1,
            mc_no: mc_no,
            operation: $('#rpe_operation').val(),
            item_category: $('#rpe_item_category').val(),
            size: $('#rpe_size').val(),
            construction: $('#rpe_construction').val(),
            material_grade: $('#rpe_material_grade').val(),
            spec_label: $('#rpe_spec_label').val(),
            input_wire_dia: $('#rpe_input_wire_dia').val(),
            wt_mt: $('#rpe_wt_mt').val() || 0,
            mc_speed: $('#rpe_mc_speed').val() || 0,
            pitch: $('#rpe_pitch').val() || 0,
            line_speed: $('#rpe_line_speed').val() || 0,
            mc_capacity: $('#rpe_mc_capacity').val() || 0,
            shift_hours1: $('#rpe_shift_hours').val() || 11.5,
            down_total_time1: $('#rpe_down_time').val() || 0,
            running_hours_1: $('#rpe_run_hours').val() || 11.5,
            down_type1: $('#rpe_down_type').val(),
            down_reason1: $('#rpe_down_reason').val(),
            target: $('#rpe_target_mtrs').val() || 0,
            qty_in_meter: qty_m,
            qty_in_kg: qty_kg,
            no_of_spools: $('#rpe_spools').val() || 0,
            scrap: $('#rpe_scrap').val() || 0,
            eff1: $('#rpe_eff').val() || 0,
            operator1: operator1,
            helper1: $('#rpe_helper').val() || '',
            stock_target: $('#rpe_stock_target').val() || 'FG',
            remarks: $('#rpe_remarks').val() || ''
        },
        function(data) {
            var resp = $.trim(data);
            $('#rpe_wait').hide();
            $('#rope_pro_save, .rpe-save-next-btn').prop('disabled', false);

            if (resp === 'Save' || resp === 'Update') {
                fun_message('success', resp, 'Production Entry ' + (resp === 'Save' ? 'Saved' : 'Updated') + ' & Stock Synced!', 'toast-bottom-right');
                if (stayForNext) {
                    // Keep Date & Shift, clear machine/output for ultra-fast next machine entry
                    $('#rpe_mc_no, #rpe_operator, #rpe_helper, #rpe_down_type').val('');
                    $('#rpe_plan_id').val('0');
                    $('#rpe_plan_banner').removeClass('show');
                    $('#rpe_qty_meter, #rpe_qty_kg, #rpe_spools, #rpe_down_reason, #rpe_remarks, #rpe_eff').val('');
                    $('#rpe_down_time, #rpe_scrap').val('0');
                    recalcRpeAll('reset');
                    $('#rpe_mc_no').focus();
                } else {
                    window.location.href = "<?php echo base_url() . 'index.php/Welcome/home?Production/list'; ?>";
                }
            } else {
                fun_message('error', 'Error', resp, 'toast-bottom-right');
            }
        });
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#rpe_entry_date').datepicker({ format: 'dd-mm-yyyy', autoclose: true, todayHighlight: true });
        }
        if ($('#rpe_plan_id').val() && $('#rpe_plan_id').val() !== '0') {
            var pid = $('#rpe_plan_id').val();
            var p = rpePlansMap[pid];
            if (p) {
                var t = parseFloat(p.target_qty) || 0, d = parseFloat(p.produced_qty) || 0;
                $('#rpe_pb_code').text(p.plan_code || ('P' + p.plan_id));
                $('#rpe_pb_spec').text(p.spec_label || '');
                $('#rpe_pb_client').text(p.customer_name ? ('Client: ' + p.customer_name) : '');
                $('#rpe_pb_target').text(t.toFixed(1));
                $('#rpe_pb_done').text(d.toFixed(1));
                $('#rpe_pb_rem').text(Math.max(0, t - d).toFixed(1));
                $('#rpe_plan_banner').addClass('show');
                $('#rpe_plan_sync_disp').text('Auto-syncs ' + (p.plan_code || ('P' + p.plan_id)));
            }
        }
        recalcRpeAll('init');
    });
</script>
