<?php
$hdr   = (!empty($batch) && !empty($batch['header'])) ? $batch['header'] : array();
$coils = (!empty($batch) && !empty($batch['coils'])) ? $batch['coils'] : array();
$init_spec = (!empty($batch) && !empty($batch['spec'])) ? $batch['spec'] : array('internal' => null, 'customers' => array());
$init_plan_custs = (!empty($batch) && !empty($batch['plan_customers'])) ? $batch['plan_customers'] : array();
$is_edit = !empty($hdr['id']);

$v_id          = $is_edit ? intval($hdr['id']) : '';
$v_batch_no    = isset($hdr['qc_batch_no']) ? $hdr['qc_batch_no'] : '';
$v_prod_id     = $is_edit ? intval($hdr['prod_entry_id']) : intval(isset($prefill_prod_id) ? $prefill_prod_id : 0);
$v_plan_id     = isset($hdr['plan_id']) ? intval($hdr['plan_id']) : 0;
$v_spec_id     = isset($hdr['spec_id']) ? intval($hdr['spec_id']) : 0;
$v_cust_id     = isset($hdr['customer_id']) ? intval($hdr['customer_id']) : 0;
$v_date        = isset($hdr['entry_date']) ? $hdr['entry_date'] : date('Y-m-d');
$v_shift       = isset($hdr['shift']) ? $hdr['shift'] : 'A';
$v_mc_no       = isset($hdr['mc_no']) ? intval($hdr['mc_no']) : 0;
$v_product_id  = isset($hdr['product_id']) ? intval($hdr['product_id']) : 0;
$v_grade_id    = isset($hdr['product_grade']) ? intval($hdr['product_grade']) : 0;
$v_mat_type    = isset($hdr['material_type']) ? $hdr['material_type'] : 'GI';
$v_cons        = isset($hdr['construction']) ? $hdr['construction'] : '';
$v_size        = isset($hdr['finish_size']) ? $hdr['finish_size'] : '';
$v_area        = isset($hdr['metallic_area']) ? $hdr['metallic_area'] : '';
$def_insp_name = trim(preg_replace('/\([^)]*\)/', '', (string)$this->session->userdata('login_emp_name')));
if ($def_insp_name === '') $def_insp_name = trim(preg_replace('/\([^)]*\)/', '', (string)$this->session->userdata('login_username')));
if ($def_insp_name === '') $def_insp_name = trim(preg_replace('/\([^)]*\)/', '', (string)$this->session->userdata('user_name')));
$emp_names_clean = array();
if (!empty($employees) && is_array($employees)) {
    foreach ($employees as $em) {
        $fn = trim((string)($em['full_name'] ?? ''));
        if ($fn !== '') $emp_names_clean[] = $fn;
    }
}
$v_operator    = trim(preg_replace('/\([^)]*\)/', '', isset($hdr['operator1']) ? (string)$hdr['operator1'] : ''));
$v_inspector   = trim(preg_replace('/\([^)]*\)/', '', ($is_edit && isset($hdr['inspector_name'])) ? (string)$hdr['inspector_name'] : $def_insp_name));
$v_remarks     = isset($hdr['remarks']) ? $hdr['remarks'] : '';
$pend_run_cnt  = is_array($prod_entries) ? count($prod_entries) : 0;
?>
<style>
    .qct-wrap { color: var(--erp-text); padding-bottom: 28px; }
    .qct-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 13px;
        padding: 15px 20px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        border-left: 4px solid #e37209;
    }
    .qct-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .qct-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .qct-pill { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.35); }

    .qct-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
        font-size: 12px; font-weight: 700; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer;
    }
    .qct-btn:hover { border-color: #e37209; color: var(--erp-accent-text); background: var(--erp-row-hover); }
    .qct-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff; }
    .qct-btn.primary:hover { background: #c96205; color: #ffffff; }
    .qct-btn.green { background: var(--erp-green-soft); border-color: rgba(34,197,94,.35); color: var(--erp-green); }
    .qct-btn.danger { background: var(--erp-red-soft); border-color: rgba(239,68,68,.35); color: var(--erp-red); }

    .qct-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .qct-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
        color: var(--erp-text-strong); padding-bottom: 8px; margin-bottom: 12px;
        border-bottom: 1px solid var(--erp-border);
    }
    .qct-sec.accent { color: var(--erp-accent-text); }
    .qct-wrap label { font-size: 11px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 3px; display: block; }
    .qct-wrap .form-control {
        height: 34px; font-size: 12px; border-radius: 7px;
        background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
    }
    .qct-wrap .form-control:focus { border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.16); }

    /* Spec Reference Banner */
    .spec-ref-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 10px; }
    .spec-ref-box {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 9px;
        padding: 10px 12px; border-left: 3px solid var(--erp-border-strong); font-size: 11.5px;
    }
    .spec-ref-box.ext { border-left-color: #e37209; }
    .spec-ref-box.ext.active { background: var(--erp-accent-soft); border-color: rgba(227,114,9,.45); }
    .spec-ref-hd { font-weight: 800; color: var(--erp-text-strong); margin-bottom: 4px; display: flex; justify-content: space-between; align-items: center; gap: 6px; }
    .spec-ref-vals { display: flex; flex-wrap: wrap; gap: 10px; color: var(--erp-text-muted); }
    .spec-ref-vals b { color: var(--erp-text-strong); }

    /* Spool Inspection Table */
    .qct-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; color: var(--erp-text); }
    .qct-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10px;
        font-weight: 700; text-transform: uppercase; letter-spacing: 0.35px;
        padding: 8px 6px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .qct-tbl tbody td { padding: 6px 5px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .qct-tbl input.form-control, .qct-tbl select.form-control {
        height: 30px; padding: 3px 6px; font-size: 11.5px; min-width: 64px;
    }
    .inp-pass { border-color: #16a34a !important; background: var(--erp-green-soft) !important; }
    .inp-fail { border-color: #dc2626 !important; background: var(--erp-red-soft) !important; }

    .qct-b { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; }
    .qct-b.pass { background: var(--erp-green-soft); color: var(--erp-green); }
    .qct-b.dev  { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .qct-b.fail { background: var(--erp-red-soft);   color: var(--erp-red); }
    .qct-b.na   { background: var(--erp-surface-2);  color: var(--erp-text-muted); border: 1px solid var(--erp-border); }

    .live-stat-bar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    .live-stat {
        padding: 4px 10px; border-radius: 8px; font-size: 11.5px; font-weight: 800;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); color: var(--erp-text-strong);
    }
    .live-stat.pass { background: var(--erp-green-soft); color: var(--erp-green); border-color: rgba(34,197,94,.3); }
    .live-stat.dev  { background: var(--erp-amber-soft); color: var(--erp-amber); border-color: rgba(245,158,11,.3); }
    .live-stat.fail { background: var(--erp-red-soft);   color: var(--erp-red);   border-color: rgba(239,68,68,.3); }
    .qct-pend-red {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 800; background: #fee2e2; color: #b91c1c; border: 1px solid #ef4444;
    }
    html[data-theme="dark"] .qct-pend-red {
        background: rgba(239, 68, 68, 0.24); color: #fecaca; border-color: #f87171;
    }
    .qct-pend-ok {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 800; background: var(--erp-green-soft); color: var(--erp-green); border: 1px solid rgba(34,197,94,.4);
    }
    .th-spec-lim {
        display: block; font-size: 9.5px; font-weight: 800; color: #0284c7;
        text-transform: none; letter-spacing: 0; margin-top: 2px;
    }
    html[data-theme="dark"] .th-spec-lim { color: #38bdf8; }
    .cell-cp-wrap { display: flex; align-items: center; gap: 2px; }
    .cp-mini {
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-muted);
        border-radius: 4px; font-size: 10px; font-weight: 800; padding: 1px 4px; cursor: pointer; line-height: 1.2;
    }
    .cp-mini:hover { border-color: #e37209; color: #e37209; }
    .cp-mini.undo { color: #0284c7; border-color: rgba(2,132,199,0.5); display: none; }
</style>

<div class="main-content qct-wrap">
    <!-- Top Banner -->
    <div class="qct-hero">
        <div>
            <h3>
                <i class="i-Check text-primary"></i>
                <span><?php echo $is_edit ? 'Edit Spool / Coil QC Inspection' : 'Wire Rope &amp; Strand — Unified Spool / Coil QC Inspection'; ?></span>
                <?php if ($v_batch_no !== '') { ?><span class="qct-pill"><?php echo htmlspecialchars($v_batch_no); ?></span><?php } ?>
                <?php if ($pend_run_cnt > 0): ?>
                    <span class="qct-pend-red">&#128308; <?php echo $pend_run_cnt; ?> Pending Production Run(s)</span>
                <?php else: ?>
                    <span class="qct-pend-ok">&#10003; 0 Pending Runs</span>
                <?php endif; ?>
            </h3>
            <p>Directly linked to Production Runs (`No. of Spools / Reels`) &mdash; Enter spool-wise Dia, Lay, Breaking Load (TTM kgf / kN) &amp; UTS with live Internal &amp; External Customer Spec comparison</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <button type="button" class="qct-btn" onclick="qctGo('Qc/list_test1')"><i class="i-Bullet-List"></i> QC Test Report</button>
            <button type="button" class="qct-btn" onclick="qctGo('Qc/list_spec1')"><i class="i-File-Clipboard-File--Text"></i> Spec Standards</button>
            <button type="button" class="qct-btn" onclick="qctGo('Production/list')"><i class="i-Gear"></i> Production List</button>
        </div>
    </div>

    <form id="qctForm" onsubmit="return saveQcBatch(event);">
        <input type="hidden" id="qct_id" name="id" value="<?php echo $v_id; ?>">
        <input type="hidden" id="qct_plan_id" name="plan_id" value="<?php echo $v_plan_id; ?>">
        <input type="hidden" id="qct_spec_id" name="spec_id" value="<?php echo $v_spec_id; ?>">
        <input type="hidden" id="qct_batch_no" name="qc_batch_no" value="<?php echo htmlspecialchars($v_batch_no); ?>">

        <!-- SECTION 1: Link Production Entry & Batch Details -->
        <div class="qct-card">
            <div class="qct-sec accent">
                <span>1. Select Production Entry (Auto-Loads Machine, Spools, Plan &amp; Customer Spec)</span>
                <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Or enter manually without Production link</span>
            </div>

            <div class="row mb-2">
                <div class="col-lg-8 col-md-12 mb-2">
                    <div class="d-flex align-items-center justify-content-between mb-1" style="gap:8px; flex-wrap:wrap;">
                        <label class="mb-0">
                            Pending QC Production Runs
                            <?php if ($pend_run_cnt > 0): ?>
                                <span class="qct-pend-red" style="padding:1px 8px; font-size:10px;"><span id="qct_pend_cnt"><?php echo $pend_run_cnt; ?></span> Pending</span>
                            <?php else: ?>
                                <span class="qct-pend-ok" style="padding:1px 8px; font-size:10px;"><span id="qct_pend_cnt">0</span> Pending</span>
                            <?php endif; ?>
                        </label>
                        <input type="text" id="qct_prod_filter" class="form-control" style="width:210px; height:26px; font-size:11px; padding:2px 8px;" placeholder="Filter by Date / Machine / Plan..." oninput="filterPendingProdRuns(this.value)">
                    </div>
                    <select class="form-control" name="prod_entry_id" id="qct_prod_entry_id" onchange="onSelectProductionEntry(this.value)">
                        <option value="0">-- <?php echo empty($prod_entries) ? 'All Production Runs QC Completed (or enter manually below)' : 'Select Pending Production Run (' . count($prod_entries) . ' Pending)'; ?> --</option>
                        <?php foreach ($prod_entries as $pe) {
                            $pdate = date('d M Y', strtotime($pe['entry_date']));
                            $sp_cnt = max(0, intval($pe['no_of_spools']));
                            $lbl = '#' . $pe['entry_id'] . ' | ' . $pdate . ' (Shift ' . $pe['shift'] . ') | ' . $pe['mc_name'] . ' | ' . ($pe['product_name'] ?: ($pe['size'] . 'mm ' . $pe['construction']));
                            if (!empty($pe['grade_name'])) $lbl .= ' (' . $pe['grade_name'] . ')';
                            $lbl .= ' | ' . $sp_cnt . ' Spools (' . number_format(floatval($pe['total_qty']), 1) . ' Kg)';
                            if (!empty($pe['plan_code'])) $lbl .= ' | Plan: ' . $pe['plan_code'] . ' [' . $pe['plan_customers_label'] . ']';
                            if (!empty($pe['qc_log_id'])) $lbl .= ' [EDITING SAVED QC]';
                        ?>
                            <option value="<?php echo intval($pe['entry_id']); ?>" <?php echo ($v_prod_id == intval($pe['entry_id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($lbl); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-lg-4 col-md-12 mb-2">
                    <label>Primary External Customer (Auto from Plan — for Spec Comparison)</label>
                    <select class="form-control" name="customer_id" id="qct_customer_id" onchange="onActiveCustomerChange()">
                        <option value="0">-- Internal Standard Only / All Plan Customers --</option>
                        <?php foreach ($customers as $c) { ?>
                            <option value="<?php echo intval($c['id']); ?>" <?php echo ($v_cust_id == intval($c['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Inspection Date *</label>
                    <input type="date" class="form-control" name="entry_date" id="qct_entry_date" value="<?php echo htmlspecialchars($v_date); ?>">
                </div>
                <div class="col-lg-1 col-md-2 mb-2">
                    <label>Shift</label>
                    <select class="form-control" name="shift" id="qct_shift">
                        <option value="A" <?php echo ($v_shift === 'A') ? 'selected' : ''; ?>>A</option>
                        <option value="B" <?php echo ($v_shift === 'B') ? 'selected' : ''; ?>>B</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-6 mb-2">
                    <label>Machine *</label>
                    <select class="form-control" name="mc_no" id="qct_mc_no">
                        <option value="0">-- Select Machine --</option>
                        <?php foreach ($machines as $m) { ?>
                            <option value="<?php echo intval($m['mc_id']); ?>" <?php echo ($v_mc_no == intval($m['mc_id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <label>Product (FG Wire Rope / Strand) *</label>
                    <select class="form-control" name="product_id" id="qct_product_id" onchange="fetchSpecForSelection()">
                        <option value="0">-- Select Product --</option>
                        <?php foreach ($fg_products as $p) { ?>
                            <option value="<?php echo intval($p['product_id']); ?>" data-size="<?php echo htmlspecialchars($p['size']); ?>" data-name="<?php echo htmlspecialchars($p['name']); ?>" <?php echo ($v_product_id == intval($p['product_id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($p['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Grade *</label>
                    <select class="form-control" name="product_grade" id="qct_grade_id" onchange="fetchSpecForSelection()">
                        <option value="0">-- Grade --</option>
                        <?php foreach ($grade as $g) { ?>
                            <option value="<?php echo intval($g['id']); ?>" <?php echo ($v_grade_id == intval($g['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Construction / Mat.</label>
                    <div class="d-flex" style="gap:4px;">
                        <input type="text" class="form-control" name="construction" id="qct_construction" value="<?php echo htmlspecialchars($v_cons); ?>" placeholder="1x19" onchange="fetchSpecForSelection()" style="width:58%;">
                        <select class="form-control" name="material_type" id="qct_material_type" style="width:42%;">
                            <option value="GI" <?php echo ($v_mat_type === 'GI') ? 'selected' : ''; ?>>GI</option>
                            <option value="SS" <?php echo ($v_mat_type === 'SS') ? 'selected' : ''; ?>>SS</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row mt-1">
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Nominal Dia (mm)</label>
                    <input type="number" step="0.001" class="form-control" name="finish_size" id="qct_finish_size" value="<?php echo htmlspecialchars($v_size); ?>">
                </div>
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Metallic Area A (mm&sup2;)</label>
                    <input type="number" step="0.0001" class="form-control" name="metallic_area" id="qct_metallic_area" value="<?php echo htmlspecialchars($v_area); ?>" oninput="recalcAllRowsArea()" style="font-weight:800;">
                </div>
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Operator</label>
                    <input type="text" list="qct_emp_datalist" class="form-control" name="operator1" id="qct_operator1" value="<?php echo htmlspecialchars($v_operator); ?>" placeholder="Select / Type Operator">
                </div>
                <div class="col-lg-2 col-md-3 mb-2">
                    <label>QC Inspector</label>
                    <select class="form-control" name="inspector_name" id="qct_inspector">
                        <?php if ($v_inspector !== ''): ?>
                            <option value="<?php echo htmlspecialchars($v_inspector); ?>" selected><?php echo htmlspecialchars($v_inspector); ?></option>
                        <?php else: ?>
                            <option value="">-- Select Inspector --</option>
                        <?php endif; ?>
                        <?php foreach ($emp_names_clean as $emn): if (strcasecmp($emn, $v_inspector) === 0) continue; ?>
                            <option value="<?php echo htmlspecialchars($emn); ?>"><?php echo htmlspecialchars($emn); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <datalist id="qct_emp_datalist">
                        <?php foreach ($emp_names_clean as $emn): ?>
                            <option value="<?php echo htmlspecialchars($emn); ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div class="col-lg-4 col-md-12 mb-2">
                    <label>Batch QC Remarks</label>
                    <input type="text" class="form-control" name="remarks" id="qct_remarks" value="<?php echo htmlspecialchars($v_remarks); ?>" placeholder="Overall batch observation / TTM calibration note">
                </div>
            </div>
        </div>

        <!-- LIVE SPEC BENCHMARK CARD (Internal vs External Customer Standards from qc_spec1) -->
        <div class="qct-card" id="qct_spec_card">
            <div class="qct-sec">
                <span>Active QC Specification Targets (Auto-Loaded from Spec Master)</span>
                <span id="qct_plan_custs_badge" style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"></span>
            </div>
            <div class="spec-ref-grid" id="qct_spec_ref_grid">
                <div style="color:var(--erp-text-muted); font-size:12px;">Select a Production Entry or Product + Grade + Construction above to load Internal &amp; Customer Spec Standards for live Pass/Fail validation.</div>
            </div>
        </div>

        <!-- SECTION 2: SPOOL / COIL-WISE QC TEST ENTRY GRID -->
        <div class="qct-card">
            <div class="qct-sec accent">
                <span>2. Spool / Coil-Wise Test Readings &amp; QC Decision (Pass / Deviation / Fail)</span>
                <div class="live-stat-bar">
                    <span class="live-stat">Spools: <span id="st_tot">0</span></span>
                    <span class="live-stat pass">Pass: <span id="st_pass">0</span></span>
                    <span class="live-stat dev">Deviation: <span id="st_dev">0</span></span>
                    <span class="live-stat fail">Fail: <span id="st_fail">0</span></span>
                </div>
            </div>

            <!-- Spool Generator Toolbar -->
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:8px;">
                <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                    <button type="button" class="qct-btn green" onclick="addSpoolRow(null)"><i class="i-Add"></i> + Add Spool Row</button>
                    <button type="button" class="qct-btn" onclick="copyFirstSpoolReadingsToAll()" title="Auto-detects whichever sample spool has TTM Breaking Load / Lay entered (e.g. SP-01 or SP-02) and copies to all other rows"><i class="i-Duplicate-Layer"></i> ⚡ Apply Sample TTM / Lay to All Spools</button>
                    <span style="font-size:11px; color:var(--erp-text-muted); margin-left:6px;">Quick Range:</span>
                    <input type="number" id="rng_from" class="form-control" style="width:68px; height:30px;" value="1" placeholder="From">
                    <span style="font-size:11px;">to</span>
                    <input type="number" id="rng_to" class="form-control" style="width:68px; height:30px;" value="5" placeholder="To">
                    <button type="button" class="qct-btn" style="padding:5px 10px;" onclick="generateSpoolRange()">Generate Spools</button>
                </div>
                <div style="font-size:11px; color:var(--erp-text-muted);">
                    Tip: Enter TTM reading in <b>BL (kgf)</b> or <b>BL (kN)</b> &rarr; <b>UTS (MPa)</b> &amp; Pass/Fail auto-calculates!
                </div>
            </div>

            <div class="table-responsive">
                <table class="qct-tbl">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Spool / Coil No.*</th>
                            <th>Wt (Kg)</th>
                            <th>Length (m)</th>
                            <th>Joints</th>
                            <th>Obs. Dia (mm)*<span class="th-spec-lim" id="th_lim_dia"></span></th>
                            <th>Lay (mm)<span class="th-spec-lim" id="th_lim_lay"></span></th>
                            <th>BL (kgf) TTM<span class="th-spec-lim" id="th_lim_kgf"></span></th>
                            <th>BL (kN)<span class="th-spec-lim" id="th_lim_kn"></span></th>
                            <th>UTS (MPa)<span class="th-spec-lim" id="th_lim_uts"></span></th>
                            <th>Elong %<span class="th-spec-lim" id="th_lim_elong"></span></th>
                            <th>Zinc (g/m&sup2;)<span class="th-spec-lim" id="th_lim_zn"></span></th>
                            <th>Surface</th>
                            <th>Spec Match (Live)</th>
                            <th>QC Decision*</th>
                            <th>NC / Deviation Reason</th>
                            <th>Act</th>
                        </tr>
                    </thead>
                    <tbody id="qct_spool_tbody"></tbody>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-end mt-3" style="gap:10px; padding-top:12px; border-top:1px solid var(--erp-border);">
                <button type="button" class="qct-btn" onclick="qctGo('Qc/list_test1')">Cancel</button>
                <button type="submit" id="qct_save_btn" class="qct-btn primary" style="padding:9px 24px; font-size:13px;">
                    <i class="i-Yes"></i> <?php echo $is_edit ? 'Update QC Inspection Batch' : 'Save Spool-Wise QC Inspection'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    var qctSpec = <?php echo json_encode($init_spec); ?>;
    var qctPlanCusts = <?php echo json_encode($init_plan_custs); ?>;
    var qctInitCoils = <?php echo json_encode($coils); ?>;
    var qctPrefillProdId = <?php echo intval(!$is_edit && $v_prod_id > 0 ? $v_prod_id : 0); ?>;
    var qctRowSeq = 0;

    function qctGo(route) {
        if (typeof showPage === 'function') showPage(route);
        else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?' + route;
    }

    function getActiveExtSpec() {
        var cid = parseInt($('#qct_customer_id').val(), 10) || 0;
        var list = (qctSpec && qctSpec.customers) ? qctSpec.customers : [];
        if (cid > 0) {
            for (var i = 0; i < list.length; i++) {
                if (parseInt(list[i].customer_id, 10) === cid) return list[i];
            }
        }
        return null;
    }

    function renderSpecBenchmarks() {
        var box = $('#qct_spec_ref_grid');
        var intS = (qctSpec && qctSpec.internal) ? qctSpec.internal : null;
        var custS = (qctSpec && qctSpec.customers) ? qctSpec.customers : [];
        var activeCid = parseInt($('#qct_customer_id').val(), 10) || 0;

        if (qctPlanCusts && qctPlanCusts.length) {
            var names = qctPlanCusts.map(function(c){ return c.customer_name; }).join(', ');
            $('#qct_plan_custs_badge').html('Plan Customer(s): <b style="color:var(--erp-accent-text);">' + names + '</b>');
        } else {
            $('#qct_plan_custs_badge').text('');
        }

        if (!intS) {
            $('#th_lim_dia, #th_lim_lay, #th_lim_kgf, #th_lim_kn, #th_lim_uts, #th_lim_elong, #th_lim_zn').text('');
            box.html('<div style="color:var(--erp-amber); font-size:12px; font-weight:700;">No Specification Standard found in Spec Master for this Product + Grade + Construction yet. Readings will still save normally.</div>');
            return;
        }

        // Populate inline spec limits directly under each column header
        var refHeaderS = getActiveExtSpec() || intS;
        $('#th_lim_dia').text((parseFloat(refHeaderS.min_size) > 0 || parseFloat(refHeaderS.max_size) > 0) ? (parseFloat(refHeaderS.min_size).toFixed(3) + '–' + parseFloat(refHeaderS.max_size).toFixed(3)) : '');
        $('#th_lim_lay').text((parseFloat(refHeaderS.lay_length_min) > 0 || parseFloat(refHeaderS.lay_length_max) > 0) ? (parseFloat(refHeaderS.lay_length_min).toFixed(1) + '–' + parseFloat(refHeaderS.lay_length_max).toFixed(1)) : '');
        $('#th_lim_kgf').text(parseFloat(refHeaderS.bl_min_kgf) > 0 ? ('≥ ' + parseFloat(refHeaderS.bl_min_kgf).toFixed(1)) : '');
        $('#th_lim_kn').text(parseFloat(refHeaderS.bl_min_kn) > 0 ? ('≥ ' + parseFloat(refHeaderS.bl_min_kn).toFixed(3)) : '');
        $('#th_lim_uts').text(parseFloat(refHeaderS.uts_min) > 0 ? ('≥ ' + parseFloat(refHeaderS.uts_min).toFixed(0)) : '');
        $('#th_lim_zn').text(parseFloat(refHeaderS.zinc_coating_min) > 0 ? ('≥ ' + parseFloat(refHeaderS.zinc_coating_min).toFixed(0)) : '');

        $('#qct_spec_id').val(intS.id);
        if (parseFloat(intS.metallic_area) > 0 && (!parseFloat($('#qct_metallic_area').val()) || parseFloat($('#qct_metallic_area').val()) <= 0)) {
            $('#qct_metallic_area').val(parseFloat(intS.metallic_area).toFixed(4));
        }

        var html = '<div class="spec-ref-box">' +
            '<div class="spec-ref-hd"><span>INTERNAL STANDARD (' + intS.spec_code + ')</span><span class="qct-b na">Factory Default</span></div>' +
            '<div class="spec-ref-vals">' +
                '<span>Dia: <b>' + parseFloat(intS.min_size).toFixed(3) + '–' + parseFloat(intS.max_size).toFixed(3) + ' mm</b></span>' +
                '<span>Lay: <b>' + parseFloat(intS.lay_length_min).toFixed(1) + '–' + parseFloat(intS.lay_length_max).toFixed(1) + ' mm</b></span>' +
                '<span>Min BL: <b>' + parseFloat(intS.bl_min_kn).toFixed(3) + ' kN (' + parseFloat(intS.bl_min_kgf).toFixed(1) + ' kgf)</b></span>' +
                '<span>Min UTS: <b>' + parseFloat(intS.uts_min).toFixed(0) + ' MPa</b></span>' +
                (intS.material_type === 'GI' && parseFloat(intS.zinc_coating_min) > 0 ? '<span>Zn&ge;<b>' + parseFloat(intS.zinc_coating_min).toFixed(0) + '</b></span>' : '') +
            '</div>' +
        '</div>';

        var planCidMap = {};
        if (qctPlanCusts) {
            for (var p = 0; p < qctPlanCusts.length; p++) planCidMap[parseInt(qctPlanCusts[p].customer_id, 10)] = true;
        }

        for (var i = 0; i < custS.length; i++) {
            var cs = custS[i];
            var cid = parseInt(cs.customer_id, 10);
            var isPlanCust = !!planCidMap[cid];
            var isAct = (cid === activeCid);
            html += '<div class="spec-ref-box ext ' + (isAct ? 'active' : '') + '" style="cursor:pointer;" onclick="selectExternalCustomer(' + cid + ')">' +
                '<div class="spec-ref-hd">' +
                    '<span>EXTERNAL: ' + (cs.customer_name || ('Cust #' + cid)) + '</span>' +
                    (isAct ? '<span class="qct-b pass">ACTIVE COMPARE</span>' : (isPlanCust ? '<span class="qct-b dev">ON PLAN (Click)</span>' : '<span class="qct-b na">Click to Compare</span>')) +
                '</div>' +
                '<div class="spec-ref-vals">' +
                    '<span>Dia: <b>' + parseFloat(cs.min_size).toFixed(3) + '–' + parseFloat(cs.max_size).toFixed(3) + ' mm</b></span>' +
                    '<span>Lay: <b>' + parseFloat(cs.lay_length_min).toFixed(1) + '–' + parseFloat(cs.lay_length_max).toFixed(1) + ' (' + (cs.lay_direction || 'RH') + ')</b></span>' +
                    '<span>Min BL: <b style="color:var(--erp-accent-text);">' + parseFloat(cs.bl_min_kn).toFixed(3) + ' kN (' + parseFloat(cs.bl_min_kgf).toFixed(1) + ' kgf)</b></span>' +
                    '<span>Min UTS: <b>' + parseFloat(cs.uts_min).toFixed(0) + ' MPa</b></span>' +
                '</div>' +
            '</div>';
        }
        box.html(html);
        reevalAllRows();
    }

    function selectExternalCustomer(cid) {
        $('#qct_customer_id').val(cid);
        renderSpecBenchmarks();
    }

    function onActiveCustomerChange() {
        renderSpecBenchmarks();
    }

    function filterPendingProdRuns(q) {
        var term = $.trim(q || '').toLowerCase();
        var vis = 0;
        $('#qct_prod_entry_id option').each(function(idx) {
            if (idx === 0) return;
            var ok = !term || $(this).text().toLowerCase().indexOf(term) !== -1;
            $(this).toggle(ok);
            if (ok) vis++;
        });
        $('#qct_pend_cnt').text(vis);
    }

    function resetQcFormToBlank() {
        $('#qct_id').val('');
        $('#qct_batch_no').val('');
        $('#qct_plan_id').val(0);
        $('#qct_spec_id').val(0);
        $('#qct_customer_id').val(0);
        $('#qct_entry_date').val('<?php echo date("Y-m-d"); ?>');
        $('#qct_shift').val('A');
        $('#qct_mc_no').val(0);
        $('#qct_product_id').val(0);
        $('#qct_grade_id').val(0);
        $('#qct_construction').val('');
        $('#qct_material_type').val('GI');
        $('#qct_finish_size').val('');
        $('#qct_metallic_area').val('');
        $('#qct_operator1').val('');
        $('#qct_inspector').val('');
        $('#qct_remarks').val('');
        $('#rng_from').val(1);
        $('#rng_to').val(5);

        qctPlanCusts = [];
        qctSpec = { internal: null, customers: [] };
        $('#qct_plan_custs_badge').text('');
        $('#qct_spec_ref_grid').html('<div style="color:var(--erp-text-muted); font-size:12px;">Select a Production Entry or Product + Grade + Construction above to load Internal &amp; Customer Spec Standards for live Pass/Fail validation.</div>');

        $('#qct_spool_tbody').empty();
        qctRowSeq = 0;
        addSpoolRow({ coil_no: 'SP-01', surface_check: 'OK', qc_decision: 'Pass' });
        updateLiveStats();
    }

    function onSelectProductionEntry(entryId) {
        entryId = parseInt(entryId, 10) || 0;
        if (entryId <= 0) {
            resetQcFormToBlank();
            return;
        }
        $.getJSON('<?php echo base_url() . "index.php/Qc/get_prod_qc_context"; ?>', { prod_entry_id: entryId }, function(res) {
            if (!res || res.status !== 'success') {
                resetQcFormToBlank();
                return;
            }
            var d = res.data;
            var e = d.entry;

            // Reset stale values first before applying new run
            $('#qct_spec_id').val(0);
            $('#qct_metallic_area').val('');

            // If this production run already has a QC batch saved, load it!
            if (d.existing_batch && parseInt(d.existing_batch.id, 10) > 0 && parseInt($('#qct_id').val(), 10) !== parseInt(d.existing_batch.id, 10)) {
                $('#qct_id').val(d.existing_batch.id);
                $('#qct_batch_no').val(d.existing_batch.qc_batch_no || '');
                $('#qct_inspector').val(d.existing_batch.inspector_name || '');
                $('#qct_remarks').val(d.existing_batch.remarks || '');
            } else {
                $('#qct_id').val('');
                $('#qct_batch_no').val('');
                $('#qct_inspector').val('');
                $('#qct_remarks').val('');
            }

            $('#qct_plan_id').val(e.plan_id || 0);
            $('#qct_entry_date').val(e.entry_date || '');
            $('#qct_shift').val(e.shift || 'A');
            $('#qct_mc_no').val(e.mc_id || 0);
            $('#qct_product_id').val(e.product_id || 0);
            $('#qct_grade_id').val(e.grade_id || 0);
            $('#qct_construction').val(e.construction || '');
            $('#qct_material_type').val(e.material_type || 'GI');
            $('#qct_finish_size').val(e.size ? parseFloat(e.size).toFixed(3) : '');
            $('#qct_operator1').val(e.operator_name || '');

            qctPlanCusts = d.plan_customers || [];
            qctSpec = d.spec || { internal: null, customers: [] };

            if (qctSpec.internal && parseFloat(qctSpec.internal.metallic_area) > 0) {
                $('#qct_metallic_area').val(parseFloat(qctSpec.internal.metallic_area).toFixed(4));
            }

            // Pick first plan customer if available (or saved batch customer)
            if (d.existing_batch && parseInt(d.existing_batch.customer_id, 10) > 0) {
                $('#qct_customer_id').val(d.existing_batch.customer_id);
            } else if (qctPlanCusts.length > 0) {
                $('#qct_customer_id').val(qctPlanCusts[0].customer_id);
            } else {
                $('#qct_customer_id').val(0);
            }

            renderSpecBenchmarks();

            // Populate spool rows
            $('#qct_spool_tbody').empty();
            qctRowSeq = 0;
            if (d.existing_coils && d.existing_coils.length > 0) {
                for (var i = 0; i < d.existing_coils.length; i++) {
                    addSpoolRow(d.existing_coils[i]);
                }
            } else {
                var nSpools = Math.max(1, parseInt(e.no_of_spools, 10) || 1);
                var avgWt = (e.total_qty > 0 && nSpools > 0) ? (e.total_qty / nSpools).toFixed(2) : '';
                var avgLen = (parseFloat(e.qty_in_meter) > 0 && nSpools > 0) ? Math.round((parseFloat(e.qty_in_meter) / nSpools) * 10) / 10 : '';
                $('#rng_from').val(1);
                $('#rng_to').val(nSpools);
                for (var s = 1; s <= nSpools; s++) {
                    addSpoolRow({
                        coil_no: 'SP-' + (s < 10 ? '0' + s : s),
                        coil_weight: avgWt,
                        length_mtr: avgLen,
                        finish_size: e.size ? parseFloat(e.size).toFixed(3) : '',
                        surface_check: 'OK',
                        qc_decision: 'Pass'
                    });
                }
            }
            updateLiveStats();
        });
    }

    function fetchSpecForSelection() {
        var pid = parseInt($('#qct_product_id').val(), 10) || 0;
        var gid = parseInt($('#qct_grade_id').val(), 10) || 0;
        var cons = $.trim($('#qct_construction').val() || '');
        var opt = $('#qct_product_id option:selected');
        if (!cons && opt.data('name')) {
            var m = opt.data('name').toString().match(/\(([^)]+)\)/);
            if (m) { cons = m[1].replace('*', 'x'); $('#qct_construction').val(cons); }
        }
        if (opt.data('size') && !parseFloat($('#qct_finish_size').val())) {
            $('#qct_finish_size').val(parseFloat(opt.data('size')).toFixed(3));
        }
        var sz = parseFloat($('#qct_finish_size').val()) || 0;
        if (pid <= 0 && sz <= 0) return;

        $.getJSON('<?php echo base_url() . "index.php/Qc/get_spec_for_qc"; ?>', {
            product_id: pid, product_grade: gid, construction: cons, size: sz
        }, function(res) {
            if (res && res.status === 'success') {
                qctSpec = res.spec || { internal: null, customers: [] };
                if (qctSpec.internal && parseFloat(qctSpec.internal.metallic_area) > 0) {
                    $('#qct_metallic_area').val(parseFloat(qctSpec.internal.metallic_area).toFixed(4));
                }
                renderSpecBenchmarks();
            }
        });
    }

    function addSpoolRow(d) {
        qctRowSeq++;
        var r = qctRowSeq;
        d = d || {};
        var dbId = parseInt(d.id, 10) || 0;
        var dispId = parseInt(d.dispatch_id, 10) || 0;
        var cno  = d.coil_no || ('SP-' + (r < 10 ? '0' + r : r));
        var surf = d.surface_check || 'OK';
        var dec  = d.qc_decision || 'Pass';

        var delBtnHtml = '<div style="display:flex;align-items:center;gap:3px;">' +
            '<button type="button" class="cp-mini" title="Copy all readings from row above (except Spool No.)" onclick="copySpoolRowFromAbove(' + r + ')">&#10697;</button>' +
            (dispId > 0
                ? '<span class="qct-b pass" title="Dispatched on Invoice #' + dispId + ' — ID &amp; QR Protected">DISP</span>'
                : '<button type="button" class="qct-btn danger" style="padding:2px 6px;" onclick="removeSpoolRow(' + r + ')">&times;</button>') +
            '</div>';

        function cpBtn(colName) {
            return '<button type="button" class="cp-mini" title="Copy this value ONLY to the next row below" onclick="copySpoolCellNext(this,\'' + colName + '\')">&#8595;</button>' +
                   '<button type="button" class="cp-mini undo" title="Undo copied value (restore original)" onclick="undoSpoolCellCopy(this,\'' + colName + '\')">&#8679;</button>';
        }

        var tr = '' +
        '<tr id="sp_row_' + r + '" data-ridx="' + r + '" data-dispid="' + dispId + '">' +
            '<td style="color:var(--erp-text-muted); font-weight:700;">' + r + '</td>' +
            '<td><input type="hidden" name="coil_db_id[]" value="' + dbId + '"><input type="text" class="form-control" name="coil_no[]" value="' + $('<div>').text(cno).html() + '" style="width:74px; font-weight:700;"></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.01" class="form-control" id="sp_wt_' + r + '" name="coil_weight[]" value="' + (d.coil_weight || '') + '" style="width:62px;" oninput="autoEstSpoolLen(' + r + ')">' + cpBtn('coil_weight[]') + '</div></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.1" class="form-control" id="sp_len_' + r + '" name="coil_length[]" value="' + (d.length_mtr && parseFloat(d.length_mtr) > 0 ? parseFloat(d.length_mtr) : '') + '" style="width:68px;" placeholder="Mtrs">' + cpBtn('coil_length[]') + '</div></td>' +
            '<td><input type="number" step="1" min="0" class="form-control" name="coil_joints[]" value="' + (d.no_of_joints !== undefined && d.no_of_joints !== null ? parseInt(d.no_of_joints, 10) : 0) + '" style="width:50px;" placeholder="0"></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.001" class="form-control" id="sp_dia_' + r + '" name="coil_dia[]" value="' + (d.finish_size || '') + '" style="width:70px;" oninput="evalSpoolRow(' + r + ',true)">' + cpBtn('coil_dia[]') + '</div></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.1" class="form-control" id="sp_lay_' + r + '" name="coil_lay[]" value="' + (d.lay_length || '') + '" style="width:62px;" oninput="evalSpoolRow(' + r + ',true)">' + cpBtn('coil_lay[]') + '</div></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.1" class="form-control" id="sp_kgf_' + r + '" name="coil_bl_kgf[]" value="' + (d.breaking_load || '') + '" style="width:72px; font-weight:700;" placeholder="kgf" oninput="syncSpoolForce(' + r + ',\'kgf\')">' + cpBtn('coil_bl_kgf[]') + '</div></td>' +
            '<td><input type="number" step="0.001" class="form-control" id="sp_kn_' + r + '" name="coil_bl_kn[]" value="' + (d.breaking_load_kn || '') + '" style="width:70px;" placeholder="kN" oninput="syncSpoolForce(' + r + ',\'kn\')"></td>' +
            '<td><input type="number" step="0.1" class="form-control" id="sp_uts_' + r + '" name="coil_uts[]" value="' + (d.uts || '') + '" style="width:70px;" placeholder="MPa" oninput="syncSpoolForce(' + r + ',\'uts\')"></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.1" class="form-control" name="coil_elong[]" value="' + (d.elongation_pct || '') + '" style="width:56px;" placeholder="%">' + cpBtn('coil_elong[]') + '</div></td>' +
            '<td><div class="cell-cp-wrap"><input type="number" step="0.5" class="form-control" id="sp_zn_' + r + '" name="coil_zinc[]" value="' + (d.zinc_coating || '') + '" style="width:60px;" placeholder="g/m2" oninput="evalSpoolRow(' + r + ',true)">' + cpBtn('coil_zinc[]') + '</div></td>' +
            '<td>' +
                '<select class="form-control" id="sp_surf_' + r + '" name="coil_surface[]" style="width:86px;" onchange="evalSpoolRow(' + r + ',true)">' +
                    '<option value="OK"' + (surf === 'OK' ? ' selected' : '') + '>OK</option>' +
                    '<option value="Scratch"' + (surf === 'Scratch' ? ' selected' : '') + '>Scratch</option>' +
                    '<option value="Loose Wire"' + (surf === 'Loose Wire' ? ' selected' : '') + '>Loose Wire</option>' +
                    '<option value="Kink"' + (surf === 'Kink' ? ' selected' : '') + '>Kink</option>' +
                    '<option value="Rust"' + (surf === 'Rust' ? ' selected' : '') + '>Rust</option>' +
                    '<option value="Oil Stain"' + (surf === 'Oil Stain' ? ' selected' : '') + '>Oil Stain</option>' +
                '</select>' +
            '</td>' +
            '<td id="sp_badge_' + r + '" style="white-space:nowrap;"><span class="qct-b na">Enter Data</span></td>' +
            '<td>' +
                '<select class="form-control" id="sp_dec_' + r + '" name="coil_decision[]" style="width:94px; font-weight:800;" onchange="updateLiveStats()">' +
                    '<option value="Pass"' + (dec === 'Pass' ? ' selected' : '') + '>Pass</option>' +
                    '<option value="Deviation"' + (dec === 'Deviation' ? ' selected' : '') + '>Deviation</option>' +
                    '<option value="Fail"' + (dec === 'Fail' ? ' selected' : '') + '>Fail</option>' +
                '</select>' +
                '<input type="hidden" name="coil_torsion[]" value="' + (d.torsion_test || 0) + '">' +
                '<input type="hidden" name="coil_bend[]" value="' + (d.bend_test || 0) + '">' +
                '<input type="hidden" name="coil_dev_customer_id[]" value="' + (d.deviation_customer_id || 0) + '">' +
                '<input type="hidden" name="coil_remarks[]" value="' + $('<div>').text(d.remarks || '').html() + '">' +
            '</td>' +
            '<td><input type="text" class="form-control" id="sp_ncr_' + r + '" name="coil_nc_reason[]" value="' + $('<div>').text(d.nc_reason || '').html() + '" style="min-width:120px;" placeholder="Reason if Dev/Fail"></td>' +
            '<td>' + delBtnHtml + '</td>' +
        '</tr>';
        $('#qct_spool_tbody').append(tr);
        evalSpoolRow(r, false);
        updateLiveStats();
    }

    function copySpoolCellNext(btn, colName) {
        var $curTr = $(btn).closest('tr');
        var $nxtTr = $curTr.next('tr');
        if (!$nxtTr.length) return;
        var $src = $curTr.find('[name="' + colName + '"]');
        var $dst = $nxtTr.find('[name="' + colName + '"]');
        if (!$src.length || !$dst.length) return;
        if ($dst.attr('data-orig-val') === undefined) {
            $dst.attr('data-orig-val', $dst.val() || '');
        }
        $dst.val($src.val());
        $nxtTr.find('.cp-mini.undo').filter(function(){ return $(this).prev('.cp-mini').attr('onclick').indexOf(colName) !== -1; }).show();
        var nr = $nxtTr.data('ridx');
        if (colName === 'coil_bl_kgf[]') syncSpoolForce(nr, 'kgf');
        else if (colName === 'coil_weight[]') autoEstSpoolLen(nr);
        else evalSpoolRow(nr, true);
        updateLiveStats();
    }

    function undoSpoolCellCopy(btn, colName) {
        var $tr = $(btn).closest('tr');
        var $dst = $tr.find('[name="' + colName + '"]');
        if ($dst.length && $dst.attr('data-orig-val') !== undefined) {
            $dst.val($dst.attr('data-orig-val'));
            $dst.removeAttr('data-orig-val');
        }
        $(btn).hide();
        var r = $tr.data('ridx');
        if (colName === 'coil_bl_kgf[]') syncSpoolForce(r, 'kgf');
        else evalSpoolRow(r, true);
        updateLiveStats();
    }

    function copySpoolRowFromAbove(r) {
        var $cur = $('#sp_row_' + r);
        var $prev = $cur.prev('tr');
        if (!$prev.length) return;
        var cols = ['coil_weight[]','coil_length[]','coil_joints[]','coil_dia[]','coil_lay[]','coil_bl_kgf[]','coil_bl_kn[]','coil_uts[]','coil_elong[]','coil_zinc[]','coil_surface[]','coil_decision[]'];
        for (var i = 0; i < cols.length; i++) {
            var v = $prev.find('[name="' + cols[i] + '"]').val();
            if (v !== undefined) $cur.find('[name="' + cols[i] + '"]').val(v);
        }
        evalSpoolRow(r, false);
        updateLiveStats();
    }

    function copyFirstSpoolReadingsToAll() {
        var rows = $('#qct_spool_tbody tr');
        if (rows.length < 2) {
            if (typeof fun_message === 'function') fun_message('info', 'Single Row', 'Add at least 2 spool rows to copy readings.', 'toast-bottom-right');
            return;
        }
        // Smart Sample Detection: pick the first row that actually has TTM Breaking Load / Lay entered (e.g. SP-02!), falling back to Row #1
        var srcTr = $(rows[0]);
        rows.each(function() {
            var rx = $(this).data('ridx');
            if ((parseFloat($('#sp_kgf_' + rx).val()) || 0) > 0 || (parseFloat($('#sp_kn_' + rx).val()) || 0) > 0 || (parseFloat($('#sp_lay_' + rx).val()) || 0) > 0) {
                srcTr = $(this);
                return false;
            }
        });
        var r1 = srcTr.data('ridx');
        var vWt   = $('#sp_wt_' + r1).val();
        var vLen  = $('#sp_len_' + r1).val();
        var vDia  = $('#sp_dia_' + r1).val();
        var vLay  = $('#sp_lay_' + r1).val();
        var vKgf  = $('#sp_kgf_' + r1).val();
        var vKn   = $('#sp_kn_' + r1).val();
        var vUts  = $('#sp_uts_' + r1).val();
        var vEl   = srcTr.find('input[name="coil_elong[]"]').val();
        var vZn   = $('#sp_zn_' + r1).val();
        var vSurf = $('#sp_surf_' + r1).val();

        rows.each(function() {
            var tr = $(this);
            var r = tr.data('ridx');
            if (r === r1) return;
            if (vWt && !$('#sp_wt_' + r).val()) $('#sp_wt_' + r).val(vWt);
            if (vLen && !(parseFloat($('#sp_len_' + r).val()) > 0)) $('#sp_len_' + r).val(vLen);
            if (vDia !== '' && !(parseFloat($('#sp_dia_' + r).val()) > 0)) $('#sp_dia_' + r).val(vDia);
            if (vLay !== '' && !(parseFloat($('#sp_lay_' + r).val()) > 0)) $('#sp_lay_' + r).val(vLay);
            if (vKgf !== '' && !(parseFloat($('#sp_kgf_' + r).val()) > 0)) $('#sp_kgf_' + r).val(vKgf);
            if (vKn !== ''  && !(parseFloat($('#sp_kn_' + r).val()) > 0))  $('#sp_kn_' + r).val(vKn);
            if (vUts !== '' && !(parseFloat($('#sp_uts_' + r).val()) > 0)) $('#sp_uts_' + r).val(vUts);
            if (vEl !== ''  && !tr.find('input[name="coil_elong[]"]').val()) tr.find('input[name="coil_elong[]"]').val(vEl);
            if (vZn !== ''  && !(parseFloat($('#sp_zn_' + r).val()) > 0))  $('#sp_zn_' + r).val(vZn);
            if (vSurf)       $('#sp_surf_' + r).val(vSurf);
            evalSpoolRow(r, true);
        });
        updateLiveStats();
        if (typeof fun_message === 'function') fun_message('success', 'Copied', 'Row #1 test readings copied to all ' + rows.length + ' spools.', 'toast-bottom-right');
    }

    function generateSpoolRange() {
        var f = parseInt($('#rng_from').val(), 10) || 1;
        var t = parseInt($('#rng_to').val(), 10) || f;
        if (t < f || (t - f) > 100) { alert('Please enter a valid spool range (max 100 spools).'); return; }
        var nomD = $('#qct_finish_size').val() || '';
        for (var s = f; s <= t; s++) {
            addSpoolRow({ coil_no: 'SP-' + (s < 10 ? '0' + s : s), finish_size: nomD, surface_check: 'OK', qc_decision: 'Pass' });
        }
    }

    function removeSpoolRow(r) {
        var tr = $('#sp_row_' + r);
        if (parseInt(tr.data('dispid'), 10) > 0) {
            alert('Cannot remove this spool row because it has already been dispatched!');
            return;
        }
        tr.remove();
        updateLiveStats();
    }

    function autoEstSpoolLen(r) {
        var wt = parseFloat($('#sp_wt_' + r).val()) || 0;
        var lenEl = $('#sp_len_' + r);
        var wtMtr = (qctSpec && qctSpec.internal) ? (parseFloat(qctSpec.internal.wt_per_mtr) || 0) : 0;
        if (wt > 0 && wtMtr > 0 && (!lenEl.val() || parseFloat(lenEl.val()) <= 0)) {
            lenEl.val(((wt * 1000) / wtMtr).toFixed(1));
        }
    }

    function syncSpoolForce(r, src) {
        var A = parseFloat($('#qct_metallic_area').val()) || 0;
        var kgfEl = $('#sp_kgf_' + r);
        var knEl  = $('#sp_kn_' + r);
        var utsEl = $('#sp_uts_' + r);
        if (src === 'kgf') {
            var kgf = parseFloat(kgfEl.val());
            if (!isNaN(kgf) && kgf > 0) {
                var kn = kgf / 101.97162;
                knEl.val(kn.toFixed(3));
                if (A > 0) utsEl.val(((kn * 1000) / A).toFixed(1));
            }
        } else if (src === 'kn') {
            var kn = parseFloat(knEl.val());
            if (!isNaN(kn) && kn > 0) {
                kgfEl.val((kn * 101.97162).toFixed(1));
                if (A > 0) utsEl.val(((kn * 1000) / A).toFixed(1));
            }
        } else if (src === 'uts') {
            var uts = parseFloat(utsEl.val());
            if (!isNaN(uts) && uts > 0 && A > 0) {
                var kn = (uts * A) / 1000;
                knEl.val(kn.toFixed(3));
                kgfEl.val((kn * 101.97162).toFixed(1));
            }
        }
        evalSpoolRow(r, true);
    }

    function recalcAllRowsArea() {
        $('#qct_spool_tbody tr').each(function() {
            var r = $(this).data('ridx');
            if (parseFloat($('#sp_kgf_' + r).val()) > 0) syncSpoolForce(r, 'kgf');
            else if (parseFloat($('#sp_kn_' + r).val()) > 0) syncSpoolForce(r, 'kn');
        });
    }

    function checkAgainstSpec(dia, lay, kn, uts, zn, surf, spec) {
        if (!spec) return { status: 'N/A', reasons: [] };
        var reasons = [];
        var minD = parseFloat(spec.min_size) || 0, maxD = parseFloat(spec.max_size) || 0;
        if (dia > 0) {
            if (minD > 0 && dia < minD) reasons.push('Dia<' + minD.toFixed(3));
            if (maxD > 0 && dia > maxD) reasons.push('Dia>' + maxD.toFixed(3));
        }
        var minBL = parseFloat(spec.bl_min_kn) || 0, minUTS = parseFloat(spec.uts_min) || 0;
        if (kn > 0 && minBL > 0 && kn < minBL) reasons.push('BL<' + minBL.toFixed(3) + 'kN');
        else if (uts > 0 && minUTS > 0 && uts < minUTS) reasons.push('UTS<' + minUTS.toFixed(0));

        var lMin = parseFloat(spec.lay_length_min) || 0, lMax = parseFloat(spec.lay_length_max) || 0;
        if (lay > 0) {
            if (lMin > 0 && lay < lMin) reasons.push('Lay<' + lMin.toFixed(1));
            if (lMax > 0 && lay > lMax) reasons.push('Lay>' + lMax.toFixed(1));
        }
        var zMin = parseFloat(spec.zinc_coating_min) || 0;
        if (zn > 0 && zMin > 0 && zn < zMin) reasons.push('Zn<' + zMin.toFixed(0));
        if (surf && surf.toUpperCase() !== 'OK') reasons.push('Surf:' + surf);
        return { status: reasons.length ? 'Fail' : 'Pass', reasons: reasons };
    }

    function evalSpoolRow(r, autoSuggestDecision) {
        var dia = parseFloat($('#sp_dia_' + r).val()) || 0;
        var lay = parseFloat($('#sp_lay_' + r).val()) || 0;
        var kn  = parseFloat($('#sp_kn_' + r).val()) || 0;
        var uts = parseFloat($('#sp_uts_' + r).val()) || 0;
        var zn  = parseFloat($('#sp_zn_' + r).val()) || 0;
        var surf = $('#sp_surf_' + r).val() || 'OK';

        var intS = (qctSpec && qctSpec.internal) ? qctSpec.internal : null;
        var extS = getActiveExtSpec();
        var refS = extS || intS;

        // Visual input highlighting
        $('#sp_dia_' + r).removeClass('inp-pass inp-fail');
        if (dia > 0 && refS && parseFloat(refS.min_size) > 0) {
            var dOk = (dia >= parseFloat(refS.min_size) && dia <= parseFloat(refS.max_size));
            $('#sp_dia_' + r).addClass(dOk ? 'inp-pass' : 'inp-fail');
        }
        $('#sp_kn_' + r + ', #sp_kgf_' + r).removeClass('inp-pass inp-fail');
        if (kn > 0 && refS && parseFloat(refS.bl_min_kn) > 0) {
            var bOk = (kn >= parseFloat(refS.bl_min_kn));
            $('#sp_kn_' + r + ', #sp_kgf_' + r).addClass(bOk ? 'inp-pass' : 'inp-fail');
        }

        if (dia <= 0 && kn <= 0 && uts <= 0) {
            $('#sp_badge_' + r).html('<span class="qct-b na">Enter Data</span>');
            return;
        }

        var intRes = checkAgainstSpec(dia, lay, kn, uts, zn, surf, intS);
        var extRes = checkAgainstSpec(dia, lay, kn, uts, zn, surf, extS);

        var bHtml = '';
        if (intRes.status !== 'N/A') {
            bHtml += '<span class="qct-b ' + (intRes.status === 'Pass' ? 'pass' : 'fail') + '" title="' + intRes.reasons.join(', ') + '">INT: ' + intRes.status.toUpperCase() + '</span> ';
        }
        if (extRes.status !== 'N/A') {
            bHtml += '<span class="qct-b ' + (extRes.status === 'Pass' ? 'pass' : 'fail') + '" title="' + extRes.reasons.join(', ') + '">EXT: ' + extRes.status.toUpperCase() + '</span>';
        }
        if (!bHtml) bHtml = '<span class="qct-b na">No Spec</span>';
        $('#sp_badge_' + r).html(bHtml);

        if (autoSuggestDecision) {
            if (intRes.status === 'Fail') {
                $('#sp_dec_' + r).val('Fail');
                if (!$('#sp_ncr_' + r).val() && intRes.reasons.length) $('#sp_ncr_' + r).val(intRes.reasons.join(', '));
            } else if (extRes.status === 'Fail') {
                $('#sp_dec_' + r).val('Deviation');
                if (!$('#sp_ncr_' + r).val() && extRes.reasons.length) $('#sp_ncr_' + r).val('Ext Spec: ' + extRes.reasons.join(', '));
            } else if (intRes.status === 'Pass') {
                $('#sp_dec_' + r).val('Pass');
            }
            updateLiveStats();
        }
    }

    function reevalAllRows() {
        $('#qct_spool_tbody tr').each(function() {
            evalSpoolRow($(this).data('ridx'), false);
        });
    }

    function updateLiveStats() {
        var tot = 0, p = 0, d = 0, f = 0;
        $('#qct_spool_tbody tr').each(function() {
            tot++;
            var v = $(this).find('select[name="coil_decision[]"]').val();
            if (v === 'Pass') p++;
            else if (v === 'Deviation') d++;
            else f++;
        });
        $('#st_tot').text(tot);
        $('#st_pass').text(p);
        $('#st_dev').text(d);
        $('#st_fail').text(f);
    }

    function saveQcBatch(e) {
        e.preventDefault();
        var btn = $('#qct_save_btn');
        btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: '<?php echo base_url() . "index.php/Qc/log_test_save"; ?>',
            type: 'POST',
            data: $('#qctForm').serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="i-Yes"></i> <?php echo $is_edit ? "Update QC Inspection Batch" : "Save Spool-Wise QC Inspection"; ?>');
                if (res && res.status === 'success') {
                    if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                    if (typeof fun_message === 'function') fun_message('success', 'QC Saved', res.message, 'toast-bottom-right');
                    else alert(res.message);
                    setTimeout(function() { qctGo('Qc/list_test1'); }, 650);
                } else {
                    var msg = (res && res.message) ? res.message : 'Unable to save QC inspection.';
                    if (typeof fun_message === 'function') fun_message('error', 'Error', msg, 'toast-bottom-right');
                    else alert(msg);
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="i-Yes"></i> Save Spool-Wise QC Inspection');
                alert('Server error while saving QC inspection.');
            }
        });
        return false;
    }

    $(function() {
        var isEditBatch = <?php echo $is_edit ? 'true' : 'false'; ?>;
        var pendOpts = $('#qct_prod_entry_id option[value!="0"]');
        if (qctPrefillProdId > 0) {
            onSelectProductionEntry(qctPrefillProdId);
        } else if (qctInitCoils && qctInitCoils.length > 0) {
            renderSpecBenchmarks();
            for (var i = 0; i < qctInitCoils.length; i++) addSpoolRow(qctInitCoils[i]);
        } else if (!isEditBatch && pendOpts.length === 1) {
            var onlyProdId = parseInt(pendOpts.first().val(), 10) || 0;
            if (onlyProdId > 0) {
                $('#qct_prod_entry_id').val(onlyProdId);
                onSelectProductionEntry(onlyProdId);
            } else {
                addSpoolRow({ coil_no: 'SP-01', surface_check: 'OK', qc_decision: 'Pass' });
            }
        } else {
            addSpoolRow({ coil_no: 'SP-01', surface_check: 'OK', qc_decision: 'Pass' });
        }
    });
</script>
