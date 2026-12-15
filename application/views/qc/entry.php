<?php
$r = (!empty($res2) && isset($res2[0])) ? $res2[0] : array();
$customer_specs = isset($customer_specs) ? $customer_specs : array();
$is_edit = !empty($r['id']);

$v_id             = $is_edit ? intval($r['id']) : '';
$v_spec_code      = isset($r['spec_code']) ? $r['spec_code'] : '';
$v_product_id     = isset($r['product_id']) ? intval($r['product_id']) : 0;
$v_product_name   = isset($r['product_name']) ? $r['product_name'] : '';
$v_material_type  = isset($r['material_type']) ? $r['material_type'] : 'GI';
$v_grade          = isset($r['product_grade']) ? intval($r['product_grade']) : 0;
$v_category       = isset($r['item_category']) ? $r['item_category'] : 'Strand';
$v_construction   = isset($r['construction']) ? $r['construction'] : '1x19';
$v_wire_count     = isset($r['wire_count']) ? intval($r['wire_count']) : 19;
$v_input_wire_dia = isset($r['input_wire_dia']) ? $r['input_wire_dia'] : '';
$v_fill_factor    = isset($r['fill_factor']) ? $r['fill_factor'] : '0.7600';
$v_metallic_area  = isset($r['metallic_area']) ? $r['metallic_area'] : '';
$v_ref_standard   = isset($r['ref_standard']) ? $r['ref_standard'] : 'IS 1835 / Internal Factory Std';

$v_size           = isset($r['size']) ? $r['size'] : '';
$v_min_tole       = isset($r['min_tole']) ? $r['min_tole'] : '0.030';
$v_min_size       = isset($r['min_size']) ? $r['min_size'] : '';
$v_max_tole       = isset($r['max_tole']) ? $r['max_tole'] : '0.060';
$v_max_size       = isset($r['max_size']) ? $r['max_size'] : '';
$v_ovality_max    = isset($r['ovality_max']) ? $r['ovality_max'] : '0.040';
$v_ovality_smax   = isset($r['ovality_size_max']) ? $r['ovality_size_max'] : '';

$v_lay_min        = isset($r['lay_length_min']) ? $r['lay_length_min'] : '';
$v_lay_max        = isset($r['lay_length_max']) ? $r['lay_length_max'] : '';
$v_lay_dir        = isset($r['lay_direction']) ? $r['lay_direction'] : 'RH (Z)';
$v_wt_mtr         = isset($r['wt_per_mtr']) ? $r['wt_per_mtr'] : '';
$v_wt_tol         = isset($r['wt_tol_pct']) ? $r['wt_tol_pct'] : '5.00';

$v_uts_min        = isset($r['uts_min']) ? $r['uts_min'] : '';
$v_uts_max        = isset($r['uts_max']) ? $r['uts_max'] : '';
$v_bl_min_kn      = isset($r['bl_min_kn']) ? $r['bl_min_kn'] : '';
$v_bl_max_kn      = isset($r['bl_max_kn']) ? $r['bl_max_kn'] : '';
$v_bl_min_kgf     = isset($r['bl_min_kgf']) ? $r['bl_min_kgf'] : '';
$v_bl_max_kgf     = isset($r['bl_max_kgf']) ? $r['bl_max_kgf'] : '';

$v_elong_min      = isset($r['elongation_min']) ? $r['elongation_min'] : '1.50';
$v_elong_max      = isset($r['elongation_max']) ? $r['elongation_max'] : '4.50';
$v_torsion_min    = isset($r['torsion_min']) ? $r['torsion_min'] : '20';
$v_bend_min       = isset($r['bend_min']) ? $r['bend_min'] : '10';
$v_ra_min         = isset($r['ra_min']) ? $r['ra_min'] : '40.00';
$v_zinc_min       = isset($r['zinc_coating_min']) ? $r['zinc_coating_min'] : '40.00';
$v_surface        = isset($r['surface_finish']) ? $r['surface_finish'] : 'Bright / Clean';
$v_lube           = isset($r['lubrication']) ? $r['lubrication'] : 'Dry / Light Oil';
$v_remarks        = isset($r['remarks']) ? $r['remarks'] : '';
$v_status         = isset($r['status']) ? $r['status'] : 'Active';
$v_prod_type      = isset($r['product_type']) ? strtoupper($r['product_type']) : 'FG';
$is_rm_spec       = in_array($v_prod_type, array('RM', 'RAW MATERIAL'), true);
$suppliers        = isset($suppliers) ? $suppliers : array();
$rm_grade_presets = isset($rm_grade_presets) ? $rm_grade_presets : array();
?>
<style>
    .qcs-wrap { color: var(--erp-text); padding-bottom: 28px; }
    .qcs-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 13px;
        padding: 15px 20px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        border-left: 4px solid #e37209;
    }
    .qcs-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .qcs-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .qcs-pill { display: inline-flex; align-items: center; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.35); }
    .qcs-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px;
        font-size: 12px; font-weight: 700; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer;
    }
    .qcs-btn:hover { border-color: #e37209; color: var(--erp-accent-text); background: var(--erp-row-hover); }
    .qcs-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff; }
    .qcs-btn.primary:hover { background: #c96205; color: #ffffff; }
    .qcs-btn.cyan { background: var(--erp-surface-2); border-color: var(--erp-border-strong); color: var(--erp-text-strong); }
    .qcs-btn.green { background: var(--erp-green-soft); border-color: rgba(34,197,94,.35); color: var(--erp-green); }
    .qcs-btn.danger { background: var(--erp-red-soft); border-color: rgba(239,68,68,.35); color: var(--erp-red); }

    .qcs-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 16px 18px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .qcs-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.55px;
        color: var(--erp-text-strong); padding-bottom: 8px; margin-bottom: 14px;
        border-bottom: 1px solid var(--erp-border);
    }
    .qcs-sec.accent { color: var(--erp-accent-text); }
    .qcs-sec.neutral { color: var(--erp-text-strong); }
    .qcs-wrap label {
        font-size: 11px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 3px; display: block;
    }
    .qcs-wrap .form-control {
        height: 35px; font-size: 12.5px; border-radius: 7px;
        background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
    }
    .qcs-wrap .form-control:focus { border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.18); }
    .qcs-ro { background: var(--erp-input-ro) !important; font-weight: 700; }

    .dup-alert {
        display: none; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        background: var(--erp-amber-soft); border: 1px solid rgba(245,158,11,.45); color: var(--erp-amber);
        border-radius: 10px; padding: 10px 14px; margin-bottom: 14px; font-size: 12.5px; font-weight: 700;
    }

    /* Live UTS <-> BL Converter Box (Clean Neutral Dual-Theme) */
    .conv-box {
        background: var(--erp-surface-2); border: 1px dashed var(--erp-border-strong);
        border-radius: 10px; padding: 13px 15px; margin-bottom: 14px;
    }
    .conv-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 9px;
    }
    .conv-title { font-size: 12px; font-weight: 800; color: var(--erp-text-strong); text-transform: uppercase; letter-spacing: 0.4px; }
    .conv-title i { color: var(--erp-accent-text); margin-right: 4px; }
    .conv-formula { font-size: 11px; color: var(--erp-text-muted); font-family: monospace; }
    .area-mode-pills { display: inline-flex; gap: 5px; }
    .area-pill {
        padding: 3px 9px; border-radius: 6px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface); color: var(--erp-text-muted);
    }
    .area-pill.active { background: #e37209; border-color: #e37209; color: #fff; }

    .spec-sync-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 900px) { .spec-sync-grid { grid-template-columns: 1fr; } }
    .sync-col {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 11px 13px; border-top: 3px solid var(--erp-border-strong);
    }
    .sync-col.bl-kn  { border-top-color: #e37209; }
    .sync-col.bl-kgf { border-top-color: #16a34a; }
    .sync-col h6 { margin: 0 0 9px; font-size: 12px; font-weight: 800; color: var(--erp-text-strong); display: flex; justify-content: space-between; }
    .sync-hint { font-size: 10.5px; color: var(--erp-text-muted); font-weight: 600; }

    /* Multi-Customer Cards inside Section 3 */
    .cust-spec-row {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-left: 4px solid #e37209; border-radius: 10px;
        padding: 13px 14px; margin-bottom: 12px;
    }
    .cust-row-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px dashed var(--erp-border);
    }
    .cust-row-badge { font-size: 11.5px; font-weight: 800; color: var(--erp-accent-text); text-transform: uppercase; letter-spacing: 0.4px; }
    .cust-empty-box {
        text-align: center; padding: 20px 14px; border: 1.5px dashed var(--erp-border-strong);
        border-radius: 10px; color: var(--erp-text-muted); font-size: 12.5px;
    }
</style>

<div class="main-content qcs-wrap">
    <!-- Top Header -->
    <div class="qcs-hero">
        <div>
            <h3>
                <i class="i-Check text-primary"></i>
                <span><?php echo $is_edit ? 'Edit Product &amp; Grade Specification Standard' : 'Wire Rope &amp; Strand — QC Specification Standard'; ?></span>
                <?php if ($v_spec_code !== '') { ?><span class="qcs-pill"><?php echo htmlspecialchars($v_spec_code); ?></span><?php } ?>
            </h3>
            <p>1 Unified Entry per <b>Product + Grade + Construction</b> &mdash; Save Internal Factory Standard + Multiple Customer-Specific External Standards together</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <button type="button" class="qcs-btn" onclick="qcsGo('Qc/list_spec1')"><i class="i-Bullet-List"></i> Specification List</button>
            <?php if ($is_edit) { ?>
                <button type="button" class="qcs-btn cyan" onclick="qcsGo('Qc/spec1_add')"><i class="i-Add"></i> + New Product Spec</button>
            <?php } ?>
        </div>
    </div>

    <!-- Existing Product+Grade Duplicate Warning Banner -->
    <div class="dup-alert" id="qcs_dup_banner">
        <span id="qcs_dup_text">A specification already exists for this Product &amp; Grade.</span>
        <button type="button" class="qcs-btn primary" id="qcs_dup_open_btn">Open Existing Spec to Edit / Add Customers &rarr;</button>
    </div>

    <form id="qcsForm" onsubmit="return saveQcSpec1(event);">
        <input type="hidden" id="qcs_id" name="id" value="<?php echo $v_id; ?>">
        <input type="hidden" id="qcs_product_name" name="product_name" value="<?php echo htmlspecialchars($v_product_name); ?>">

        <!-- SECTION 1: Product, Grade & Wire Rope Geometry (Shared across Internal + All Customers) -->
        <div class="qcs-card">
            <div class="qcs-sec accent">
                <span>1. Product, Grade &amp; Construction (1 Unique Entry per Product + Grade + Construction)</span>
                <div class="area-mode-pills">
                    <span style="font-size:11px; color:var(--erp-text-muted); margin-right:4px; align-self:center;">Area Calc:</span>
                    <button type="button" class="area-pill active" id="mode_nom" onclick="setAreaMode('nominal')">Nom Dia &times; Fill Factor</button>
                    <button type="button" class="area-pill" id="mode_wire" onclick="setAreaMode('wire')">Exact Wires &times; Wire Dia</button>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-4 col-md-6 mb-2">
                    <label>Product (FG Wire Rope / Strand or RM Wire) *</label>
                    <select class="form-control" name="product_id" id="qcs_product_id" onchange="onSpecProductChange()">
                        <option value="0">-- Select Product --</option>
                        <optgroup label="Finished Goods (Wire Strands &amp; Ropes)">
                            <?php foreach ($fg_products as $p) { ?>
                                <option value="<?php echo intval($p['product_id']); ?>"
                                    data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                    data-size="<?php echo htmlspecialchars($p['size']); ?>"
                                    data-ptype="FG"
                                    <?php echo ($v_product_id == intval($p['product_id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['name']); ?>
                                </option>
                            <?php } ?>
                        </optgroup>
                        <?php if (!empty($rm_products)) { ?>
                        <optgroup label="Raw Material (Purchased Fine Wire 0.30–0.60 mm)">
                            <?php foreach ($rm_products as $p) { ?>
                                <option value="<?php echo intval($p['product_id']); ?>"
                                    data-name="<?php echo htmlspecialchars($p['name']); ?>"
                                    data-size="<?php echo htmlspecialchars($p['size']); ?>"
                                    data-ptype="RM"
                                    <?php echo ($v_product_id == intval($p['product_id'])) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['name']); ?>
                                </option>
                            <?php } ?>
                        </optgroup>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Material *</label>
                    <select class="form-control" name="material_type" id="qcs_material_type" onchange="onMaterialToggle()">
                        <option value="GI" <?php echo ($v_material_type === 'GI') ? 'selected' : ''; ?>>GI (Galvanized)</option>
                        <option value="SS" <?php echo ($v_material_type === 'SS') ? 'selected' : ''; ?>>SS (Stainless)</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-3 mb-2">
                    <label>Grade (from Grade Master) *</label>
                    <select class="form-control" name="product_grade" id="qcs_product_grade" onchange="checkProductGradeExists()">
                        <option value="0">-- Select Grade --</option>
                        <?php foreach ($grade as $g) { ?>
                            <option value="<?php echo intval($g['id']); ?>" data-gname="<?php echo htmlspecialchars($g['name']); ?>" <?php echo ($v_grade == intval($g['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Construction *</label>
                    <select class="form-control" name="construction" id="qcs_construction" onchange="onConstructionChange()">
                        <option value="3x9" <?php echo ($v_construction === '3x9') ? 'selected' : ''; ?>>3x9 (27 wires)</option>
                        <option value="1x19" <?php echo ($v_construction === '1x19') ? 'selected' : ''; ?>>1x19 (19 wires)</option>
                        <option value="7x7" <?php echo ($v_construction === '7x7') ? 'selected' : ''; ?>>7x7 (49 wires)</option>
                        <option value="1x7" <?php echo ($v_construction === '1x7') ? 'selected' : ''; ?>>1x7 (7 wires)</option>
                        <option value="7x19" <?php echo ($v_construction === '7x19') ? 'selected' : ''; ?>>7x19 (133 wires)</option>
                        <option value="6x19+IWRC" <?php echo ($v_construction === '6x19+IWRC') ? 'selected' : ''; ?>>6x19+IWRC</option>
                        <option value="1x1" <?php echo ($v_construction === '1x1') ? 'selected' : ''; ?>>1x1 (Single Wire)</option>
                    </select>
                </div>

                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Spec Code / Status</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="text" class="form-control" name="spec_code" id="qcs_spec_code" value="<?php echo htmlspecialchars($v_spec_code); ?>" placeholder="Auto" style="width:55%;">
                        <select class="form-control" name="status" style="width:45%;">
                            <option value="Active" <?php echo ($v_status === 'Active') ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($v_status === 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Nominal Dia (mm) *</label>
                    <input type="number" step="0.001" class="form-control" name="size" id="qcs_size" value="<?php echo htmlspecialchars($v_size); ?>" oninput="recalcDimAndArea()">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Wire Count (N)</label>
                    <input type="number" step="1" class="form-control" name="wire_count" id="qcs_wire_count" value="<?php echo htmlspecialchars($v_wire_count); ?>" oninput="recalcArea()">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Single Wire Dia (mm)</label>
                    <input type="number" step="0.001" class="form-control" name="input_wire_dia" id="qcs_input_wire_dia" value="<?php echo htmlspecialchars($v_input_wire_dia); ?>" placeholder="0.30–0.60" oninput="recalcArea()">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Fill Factor (f)</label>
                    <input type="number" step="0.0001" class="form-control" name="fill_factor" id="qcs_fill_factor" value="<?php echo htmlspecialchars($v_fill_factor); ?>" oninput="recalcArea()">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Metallic Area A (mm&sup2;) *</label>
                    <input type="number" step="0.0001" class="form-control" style="border-color:#e37209 !important; font-weight:800;" name="metallic_area" id="qcs_metallic_area" value="<?php echo htmlspecialchars($v_metallic_area); ?>" oninput="onManualAreaChange()">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Category &amp; Wt (g/m)</label>
                    <div class="d-flex" style="gap:5px;">
                        <select class="form-control" name="item_category" id="qcs_item_category" style="width:54%;">
                            <option value="Strand" <?php echo ($v_category === 'Strand') ? 'selected' : ''; ?>>Strand</option>
                            <option value="Rope" <?php echo ($v_category === 'Rope') ? 'selected' : ''; ?>>Rope</option>
                            <option value="Single Wire" <?php echo ($v_category === 'Single Wire') ? 'selected' : ''; ?>>Wire</option>
                        </select>
                        <input type="number" step="0.01" class="form-control" name="wt_per_mtr" id="qcs_wt_per_mtr" value="<?php echo htmlspecialchars($v_wt_mtr); ?>" placeholder="g/m" style="width:46%;">
                        <input type="hidden" name="wt_tol_pct" value="<?php echo htmlspecialchars($v_wt_tol); ?>">
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 2: INTERNAL FACTORY STANDARD + Quick UTS <-> BL Converter -->
        <div class="qcs-card" style="border-top: 3px solid var(--erp-border-strong);">
            <div class="qcs-sec neutral">
                <span>2. Internal Factory Standard (Default Production &amp; QC Benchmark)</span>
                <span style="font-size:11px; color:var(--erp-green); text-transform:none;">UTS (MPa) &harr; BL (kN) &harr; BL (kgf) auto-syncs live</span>
            </div>

            <!-- Interactive Quick 5-Unit Converter -->
            <div class="conv-box">
                <div class="conv-head">
                    <span class="conv-title"><i class="i-Calculator-2"></i> Quick UTS &harr; Breaking Load Converter (Metallic Area A = <span id="conv_area_lbl">0.0000</span> mm&sup2;)</span>
                    <span class="conv-formula">BL(kN) = UTS(MPa) &times; A / 1000 &nbsp;|&nbsp; 1 kN = 101.9716 kgf</span>
                </div>
                <div class="row align-items-end">
                    <div class="col-lg-2 col-md-4 mb-2">
                        <label>UTS (MPa / N/mm&sup2;)</label>
                        <input type="number" step="0.1" class="form-control" id="conv_uts_mpa" placeholder="e.g. 1770" oninput="runQuickConv('mpa')">
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2">
                        <label>UTS (kg/mm&sup2;)</label>
                        <input type="number" step="0.1" class="form-control" id="conv_uts_kgmm" placeholder="e.g. 180.5" oninput="runQuickConv('kgmm')">
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2">
                        <label>Breaking Load (kN)</label>
                        <input type="number" step="0.001" class="form-control" id="conv_bl_kn" placeholder="e.g. 2.377" oninput="runQuickConv('kn')">
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2">
                        <label>Breaking Load (kgf)</label>
                        <input type="number" step="0.1" class="form-control" id="conv_bl_kgf" placeholder="e.g. 242.4" oninput="runQuickConv('kgf')">
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2">
                        <label>Breaking Load (Ton)</label>
                        <input type="number" step="0.001" class="form-control" id="conv_bl_ton" placeholder="e.g. 0.242" oninput="runQuickConv('ton')">
                    </div>
                    <div class="col-lg-2 col-md-4 mb-2 d-flex" style="gap:5px;">
                        <button type="button" class="qcs-btn primary" style="flex:1; justify-content:center; padding:6px 5px;" onclick="applyConvTo('min')">Int. Min</button>
                        <button type="button" class="qcs-btn" style="flex:1; justify-content:center; padding:6px 5px;" onclick="applyConvTo('max')">Int. Max</button>
                    </div>
                </div>
            </div>

            <!-- Internal UTS <-> BL Sync Grid -->
            <div class="spec-sync-grid mb-3">
                <div class="sync-col">
                    <h6><span>Internal UTS (MPa)</span><span class="sync-hint">N/mm&sup2;</span></h6>
                    <div class="row">
                        <div class="col-6">
                            <label>Min UTS *</label>
                            <input type="number" step="0.1" class="form-control" name="uts_min" id="qcs_uts_min" value="<?php echo htmlspecialchars($v_uts_min); ?>" placeholder="1770" oninput="syncFromUts('min')">
                        </div>
                        <div class="col-6">
                            <label>Max UTS</label>
                            <input type="number" step="0.1" class="form-control" name="uts_max" id="qcs_uts_max" value="<?php echo htmlspecialchars($v_uts_max); ?>" placeholder="2060" oninput="syncFromUts('max')">
                        </div>
                    </div>
                </div>
                <div class="sync-col bl-kn">
                    <h6><span>Internal BL (kN)</span><span class="sync-hint">KiloNewton</span></h6>
                    <div class="row">
                        <div class="col-6">
                            <label>Min BL (kN) *</label>
                            <input type="number" step="0.001" class="form-control" name="bl_min_kn" id="qcs_bl_min_kn" value="<?php echo htmlspecialchars($v_bl_min_kn); ?>" oninput="syncFromKn('min')">
                        </div>
                        <div class="col-6">
                            <label>Max BL (kN)</label>
                            <input type="number" step="0.001" class="form-control" name="bl_max_kn" id="qcs_bl_max_kn" value="<?php echo htmlspecialchars($v_bl_max_kn); ?>" oninput="syncFromKn('max')">
                        </div>
                    </div>
                </div>
                <div class="sync-col bl-kgf">
                    <h6><span>Internal BL (kgf)</span><span class="sync-hint">TTM Machine</span></h6>
                    <div class="row">
                        <div class="col-6">
                            <label>Min BL (kgf)</label>
                            <input type="number" step="0.1" class="form-control" name="bl_min_kgf" id="qcs_bl_min_kgf" value="<?php echo htmlspecialchars($v_bl_min_kgf); ?>" oninput="syncFromKgf('min')">
                        </div>
                        <div class="col-6">
                            <label>Max BL (kgf)</label>
                            <input type="number" step="0.1" class="form-control" name="bl_max_kgf" id="qcs_bl_max_kgf" value="<?php echo htmlspecialchars($v_bl_max_kgf); ?>" oninput="syncFromKgf('max')">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Internal Dia, Lay, Coating & Tests -->
            <div class="row">
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Min / Max Tol (mm)</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="number" step="0.001" class="form-control" name="min_tole" id="qcs_min_tole" value="<?php echo htmlspecialchars($v_min_tole); ?>" placeholder="-" oninput="recalcDimOnly()">
                        <input type="number" step="0.001" class="form-control" name="max_tole" id="qcs_max_tole" value="<?php echo htmlspecialchars($v_max_tole); ?>" placeholder="+" oninput="recalcDimOnly()">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Dia Range Min–Max (mm)</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="number" step="0.001" class="form-control qcs-ro" name="min_size" id="qcs_min_size" value="<?php echo htmlspecialchars($v_min_size); ?>">
                        <input type="number" step="0.001" class="form-control qcs-ro" name="max_size" id="qcs_max_size" value="<?php echo htmlspecialchars($v_max_size); ?>">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Ovality Max (mm)</label>
                    <input type="number" step="0.001" class="form-control" name="ovality_max" id="qcs_ovality_max" value="<?php echo htmlspecialchars($v_ovality_max); ?>" oninput="recalcDimOnly()">
                    <input type="hidden" name="ovality_size_max" id="qcs_ovality_size_max" value="<?php echo htmlspecialchars($v_ovality_smax); ?>">
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Lay Length Min–Max (mm)</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="number" step="0.1" class="form-control" name="lay_length_min" id="qcs_lay_min" value="<?php echo htmlspecialchars($v_lay_min); ?>" placeholder="Min">
                        <input type="number" step="0.1" class="form-control" name="lay_length_max" id="qcs_lay_max" value="<?php echo htmlspecialchars($v_lay_max); ?>" placeholder="Max">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Lay Direction</label>
                    <select class="form-control" name="lay_direction" id="qcs_lay_direction">
                        <option value="RH (Z)" <?php echo ($v_lay_dir === 'RH (Z)') ? 'selected' : ''; ?>>RH (Z)</option>
                        <option value="LH (S)" <?php echo ($v_lay_dir === 'LH (S)') ? 'selected' : ''; ?>>LH (S)</option>
                        <option value="RHL" <?php echo ($v_lay_dir === 'RHL') ? 'selected' : ''; ?>>RHL</option>
                        <option value="LHL" <?php echo ($v_lay_dir === 'LHL') ? 'selected' : ''; ?>>LHL</option>
                    </select>
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>GI Zinc Min (g/m&sup2;)</label>
                    <input type="number" step="0.5" class="form-control" name="zinc_coating_min" id="qcs_zinc_min" value="<?php echo htmlspecialchars($v_zinc_min); ?>">
                </div>
            </div>

            <div class="row mt-2">
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Elongation Min–Max (%)</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="number" step="0.1" class="form-control" name="elongation_min" id="qcs_elong_min" value="<?php echo htmlspecialchars($v_elong_min); ?>">
                        <input type="number" step="0.1" class="form-control" name="elongation_max" id="qcs_elong_max" value="<?php echo htmlspecialchars($v_elong_max); ?>">
                    </div>
                </div>
                <div class="col-lg-3 col-md-4 mb-2">
                    <label>Torsion / Bend / %RA Min</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="number" step="1" class="form-control" name="torsion_min" id="qcs_torsion_min" value="<?php echo htmlspecialchars($v_torsion_min); ?>" title="Torsion Turns">
                        <input type="number" step="1" class="form-control" name="bend_min" id="qcs_bend_min" value="<?php echo htmlspecialchars($v_bend_min); ?>" title="Reverse Bends">
                        <input type="number" step="0.5" class="form-control" name="ra_min" id="qcs_ra_min" value="<?php echo htmlspecialchars($v_ra_min); ?>" placeholder="%RA" title="% Reduction of Area Min (RM)">
                    </div>
                </div>
                <div class="col-lg-2 col-md-4 mb-2">
                    <label>Surface / Lubrication</label>
                    <div class="d-flex" style="gap:5px;">
                        <input type="text" class="form-control" name="surface_finish" value="<?php echo htmlspecialchars($v_surface); ?>" placeholder="Finish">
                        <input type="text" class="form-control" name="lubrication" value="<?php echo htmlspecialchars($v_lube); ?>" placeholder="Lube">
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-2">
                    <label>Internal Ref. Standard</label>
                    <input type="text" class="form-control" name="ref_standard" id="qcs_ref_standard" value="<?php echo htmlspecialchars($v_ref_standard); ?>" placeholder="IS 1835 / ASTM">
                </div>
                <div class="col-lg-3 col-md-6 mb-2">
                    <label>Internal Remarks</label>
                    <input type="text" class="form-control" name="remarks" id="qcs_remarks" value="<?php echo htmlspecialchars($v_remarks); ?>" placeholder="Factory QC notes">
                </div>
            </div>

            <!-- RM Chemical Composition Spec (Auto-shown for RM Wire, toggleable anytime) -->
            <div id="qcs_chem_wrap" style="margin-top:12px; padding:12px 14px; border-radius:10px; background:var(--erp-surface-2); border:1px solid var(--erp-border); <?php echo $is_rm_spec ? '' : 'display:none;'; ?>">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2" style="gap:8px;">
                    <span style="font-size:11.5px; font-weight:800; text-transform:uppercase; color:var(--erp-text-strong);">
                        RM Chemical Composition Limits (TC Grade Min–Max %)
                    </span>
                    <button type="button" class="qcs-btn" style="padding:3px 10px; font-size:11px;" onclick="fillRmChemFromGrade()">Auto-Fill Grade TC Preset</button>
                </div>
                <div class="table-responsive">
                    <table style="width:100%; border-collapse:collapse; font-size:12px;">
                        <thead>
                            <tr style="color:var(--erp-text-muted); font-size:10.5px; text-transform:uppercase;">
                                <th style="padding:4px 6px; text-align:left;">Limit</th>
                                <th style="padding:4px; text-align:center;">C %</th>
                                <th style="padding:4px; text-align:center;">Mn %</th>
                                <th style="padding:4px; text-align:center;">Si %</th>
                                <th style="padding:4px; text-align:center;">P %</th>
                                <th style="padding:4px; text-align:center;">S %</th>
                                <th style="padding:4px; text-align:center;">Cr % (SS)</th>
                                <th style="padding:4px; text-align:center;">Ni % (SS)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="font-weight:700; padding:4px 6px;">Grade Min</td>
                                <?php foreach (array('c','mn','si','p','s','cr','ni') as $el): ?>
                                    <td style="padding:3px;"><input type="number" step="0.001" class="form-control text-center" style="height:30px;padding:2px 4px;" name="<?php echo $el; ?>_min" id="qcs_<?php echo $el; ?>_min" value="<?php echo (isset($r[$el.'_min']) && $r[$el.'_min'] !== null) ? htmlspecialchars($r[$el.'_min']) : ''; ?>"></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td style="font-weight:700; padding:4px 6px;">Grade Max</td>
                                <?php foreach (array('c','mn','si','p','s','cr','ni') as $el): ?>
                                    <td style="padding:3px;"><input type="number" step="0.001" class="form-control text-center" style="height:30px;padding:2px 4px;" name="<?php echo $el; ?>_max" id="qcs_<?php echo $el; ?>_max" value="<?php echo (isset($r[$el.'_max']) && $r[$el.'_max'] !== null) ? htmlspecialchars($r[$el.'_max']) : ''; ?>"></td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- SECTION 3: MULTIPLE EXTERNAL CUSTOMER / SUPPLIER STANDARDS (Same Product & Grade) -->
        <div class="qcs-card" style="border-top: 3px solid #e37209;">
            <div class="qcs-sec accent">
                <span>3. External Standards — Customer &amp; Supplier Overrides (<span id="cust_rows_cnt"><?php echo count($customer_specs); ?></span> Added)</span>
                <div class="d-flex flex-wrap" style="gap:6px;">
                    <button type="button" class="qcs-btn green" onclick="addCustomerSpecRow(null, true, 'Customer')">
                        <i class="i-Add"></i> + Customer Standard
                    </button>
                    <button type="button" class="qcs-btn primary" onclick="addCustomerSpecRow(null, true, 'Supplier')">
                        <i class="i-Add"></i> + Supplier Standard (RM)
                    </button>
                </div>
            </div>

            <div id="qcs_cust_container"></div>

            <div class="cust-empty-box" id="qcs_cust_empty" style="<?php echo !empty($customer_specs) ? 'display:none;' : ''; ?>">
                No external Customer or Supplier standards added for this Product &amp; Grade yet. Click <b>+ Customer Standard</b> (for FG / customer-mandated RM) or <b>+ Supplier Standard (RM)</b> (for incoming wire mill overrides) above.
            </div>

            <div class="d-flex flex-wrap justify-content-end mt-3" style="gap:10px; padding-top:12px; border-top:1px solid var(--erp-border);">
                <button type="button" class="qcs-btn" onclick="qcsGo('Qc/list_spec1')">Cancel</button>
                <button type="submit" id="qcs_save_btn" class="qcs-btn primary" style="padding:9px 24px; font-size:13px;">
                    <i class="i-Yes"></i> <?php echo $is_edit ? 'Update Product &amp; Customer Standards' : 'Save Product &amp; Customer Standards'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
    var qcsAreaMode = 'nominal';
    var qcsCustomersList = <?php echo json_encode($customers); ?>;
    var qcsSuppliersList = <?php echo json_encode($suppliers); ?>;
    var qcsRmPresets = <?php echo json_encode($rm_grade_presets); ?>;
    var qcsInitialCustSpecs = <?php echo json_encode($customer_specs); ?>;
    var qcsCustRowIdx = 0;

    var qcsConstructionMap = {
        '3x9':       { wires: 27,  ff: 0.6200, cat: 'Strand', layMult: [8, 12] },
        '1x19':      { wires: 19,  ff: 0.7600, cat: 'Strand', layMult: [9, 13] },
        '7x7':       { wires: 49,  ff: 0.5400, cat: 'Rope',   layMult: [6.5, 8.5] },
        '1x7':       { wires: 7,   ff: 0.7780, cat: 'Strand', layMult: [9, 13] },
        '7x19':      { wires: 133, ff: 0.5300, cat: 'Rope',   layMult: [6.5, 8.5] },
        '6x19+IWRC': { wires: 114, ff: 0.5000, cat: 'Rope',   layMult: [6.5, 8.0] },
        '1x1':       { wires: 1,   ff: 1.0000, cat: 'Single Wire', layMult: [0, 0] }
    };

    function qcsGo(route) {
        if (typeof showPage === 'function') showPage(route);
        else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?' + route;
    }

    function setAreaMode(mode) {
        qcsAreaMode = mode;
        $('#mode_nom').toggleClass('active', mode === 'nominal');
        $('#mode_wire').toggleClass('active', mode === 'wire');
        recalcArea();
    }

    function checkProductGradeExists() {
        var pid = parseInt($('#qcs_product_id').val(), 10) || 0;
        var gid = parseInt($('#qcs_product_grade').val(), 10) || 0;
        var con = $.trim($('#qcs_construction').val() || '');
        var eid = parseInt($('#qcs_id').val(), 10) || 0;
        if (pid <= 0 || gid <= 0 || !con) {
            $('#qcs_dup_banner').hide();
            return;
        }
        $.getJSON('<?php echo base_url() . "index.php/Qc/check_spec1_exists"; ?>', {
            product_id: pid, product_grade: gid, construction: con, exclude_id: eid
        }, function(res) {
            if (res && res.exists) {
                $('#qcs_dup_text').html('Specification <u>' + res.spec_code + '</u> already exists for this Product + Grade + Construction (' + con + ')! Only 1 entry is allowed when all three match.');
                $('#qcs_dup_open_btn').off('click').on('click', function() { qcsGo('Qc/spec1_add/' + res.id); });
                $('#qcs_dup_banner').css('display', 'flex');
            } else {
                $('#qcs_dup_banner').hide();
            }
        });
    }

    function onMaterialToggle() {
        var m = $('#qcs_material_type').val();
        if (m === 'SS') {
            $('#qcs_zinc_min').val('0');
            var cur = parseInt($('#qcs_product_grade').val(), 10) || 0;
            if (cur === 0) {
                $('#qcs_product_grade option').each(function() {
                    if (($(this).data('gname') || '').toString().toUpperCase() === 'G304') {
                        $('#qcs_product_grade').val($(this).val());
                    }
                });
            }
        }
        checkProductGradeExists();
    }

    function onSpecProductChange() {
        var opt = $('#qcs_product_id option:selected');
        var pname = (opt.data('name') || '').toString();
        var psize = parseFloat(opt.data('size') || 0);
        var ptype = (opt.data('ptype') || 'FG').toString();
        $('#qcs_product_name').val(pname);
        if (!pname) return;

        if (/\bSS\b/i.test(pname)) {
            $('#qcs_material_type').val('SS');
            onMaterialToggle();
        } else if (/\bGI\b/i.test(pname)) {
            $('#qcs_material_type').val('GI');
        }

        if (psize <= 0) {
            var dm = pname.match(/(\d+\.\d+)/);
            if (dm) psize = parseFloat(dm[1]);
        }
        if (psize > 0) $('#qcs_size').val(psize.toFixed(3));

        var cm = pname.match(/\(([^)]+)\)/);
        var cons = (ptype === 'RM') ? '1x1' : (cm ? cm[1].replace(/\s+/g, '').replace('*', 'x') : '');
        if (cons && qcsConstructionMap[cons]) {
            $('#qcs_construction').val(cons);
            onConstructionChange(true);
        } else if (ptype === 'RM') {
            $('#qcs_construction').val('1x1');
            onConstructionChange(true);
        }

        // Toggle RM Chemical Panel & auto-select grade + RM tolerance/presets
        if (ptype === 'RM') {
            $('#qcs_chem_wrap').show();
            $('#qcs_min_tole').val('0.015');
            $('#qcs_max_tole').val('0.015');
            $('#qcs_ovality_max').val('0.010');
            // Auto-match grade token from RM product name (G304, 38B, 51A, 52A, 52B, 62A, 62B)
            var matchedG = false;
            $('#qcs_product_grade option').each(function(){
                var gn = ($(this).data('gname') || '').toString().toUpperCase();
                if (gn.length >= 2 && new RegExp('\\b' + gn.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\b', 'i').test(pname)) {
                    $('#qcs_product_grade').val($(this).val());
                    matchedG = true;
                }
            });
            recalcDimAndArea();
            fillRmChemFromGrade(true);
        } else {
            $('#qcs_chem_wrap').hide();
            recalcDimAndArea();
        }
        checkProductGradeExists();
    }

    function fillRmChemFromGrade(alsoMech) {
        var gname = ($('#qcs_product_grade option:selected').data('gname') || '').toString().toUpperCase();
        var mat = $('#qcs_material_type').val();
        var p = qcsRmPresets[gname] || (mat === 'SS' ? qcsRmPresets['G304'] : qcsRmPresets['62A']);
        if (!p) return;
        ['c','mn','si','p','s'].forEach(function(k){
            $('#qcs_' + k + '_min').val(p[k + '_min']);
            $('#qcs_' + k + '_max').val(p[k + '_max']);
        });
        if (mat === 'SS') {
            $('#qcs_cr_min').val(p.cr_min); $('#qcs_cr_max').val(p.cr_max);
            $('#qcs_ni_min').val(p.ni_min); $('#qcs_ni_max').val(p.ni_max);
        } else {
            $('#qcs_cr_min').val(''); $('#qcs_cr_max').val('');
            $('#qcs_ni_min').val(''); $('#qcs_ni_max').val('');
        }
        if (alsoMech) {
            if (p.uts_min) { $('#qcs_uts_min').val((p.uts_min * 9.80665).toFixed(0)); syncFromUts('min'); }
            if (p.uts_max) { $('#qcs_uts_max').val((p.uts_max * 9.80665).toFixed(0)); syncFromUts('max'); }
            $('#qcs_torsion_min').val(p.torsion || 20);
            $('#qcs_bend_min').val(p.bend || 10);
            $('#qcs_ra_min').val(p.ra || 40);
            $('#qcs_zinc_min').val(mat === 'SS' ? 0 : (p.zinc || 45));
            $('#qcs_elong_min').val(p.elong || 1.5);
            $('#qcs_ref_standard').val(mat === 'SS' ? 'ASTM A580 / Internal RM Std' : 'IS 1835 / Internal RM Std');
        }
    }

    function onConstructionChange(fromProduct) {
        var cons = $('#qcs_construction').val();
        var cfg = qcsConstructionMap[cons];
        if (!cfg) return;
        $('#qcs_wire_count').val(cfg.wires);
        $('#qcs_fill_factor').val(cfg.ff.toFixed(4));
        $('#qcs_item_category').val(cfg.cat);

        var d = parseFloat($('#qcs_size').val()) || 0;
        if (d > 0) {
            if (cfg.layMult[0] > 0) {
                $('#qcs_lay_min').val((d * cfg.layMult[0]).toFixed(1));
                $('#qcs_lay_max').val((d * cfg.layMult[1]).toFixed(1));
            }
            if (cfg.wires > 1) {
                var estWd = Math.sqrt((cfg.ff * d * d) / cfg.wires);
                $('#qcs_input_wire_dia').val(estWd.toFixed(3));
            } else {
                $('#qcs_input_wire_dia').val(d.toFixed(3));
            }
        }
        if (!fromProduct) {
            recalcArea();
            checkProductGradeExists();
        }
    }

    function recalcDimOnly() {
        var d = parseFloat($('#qcs_size').val()) || 0;
        var minT = parseFloat($('#qcs_min_tole').val()) || 0;
        var maxT = parseFloat($('#qcs_max_tole').val()) || 0;
        var ov = parseFloat($('#qcs_ovality_max').val()) || 0;
        if (d > 0) {
            $('#qcs_min_size').val(Math.max(0, d - minT).toFixed(3));
            $('#qcs_max_size').val((d + maxT).toFixed(3));
            $('#qcs_ovality_size_max').val((d + ov).toFixed(3));
        }
    }

    function recalcArea() {
        var d = parseFloat($('#qcs_size').val()) || 0;
        var ff = parseFloat($('#qcs_fill_factor').val()) || 0.76;
        var n = parseInt($('#qcs_wire_count').val(), 10) || 1;
        var wd = parseFloat($('#qcs_input_wire_dia').val()) || 0;
        var area = 0;

        if (qcsAreaMode === 'wire' && wd > 0 && n > 0) {
            area = n * (Math.PI / 4) * wd * wd;
        } else if (d > 0) {
            area = ff * (Math.PI / 4) * d * d;
        }
        if (area > 0) {
            $('#qcs_metallic_area').val(area.toFixed(4));
            $('#conv_area_lbl').text(area.toFixed(4));
            if (!$('#qcs_wt_per_mtr').val() || parseFloat($('#qcs_wt_per_mtr').val()) <= 0) {
                $('#qcs_wt_per_mtr').val((area * 7.85 * 1.03).toFixed(2));
            }
            resyncAllRowsFromArea();
        }
    }

    function recalcDimAndArea() {
        recalcDimOnly();
        recalcArea();
    }

    function onManualAreaChange() {
        var a = parseFloat($('#qcs_metallic_area').val()) || 0;
        $('#conv_area_lbl').text(a.toFixed(4));
        if (a > 0) resyncAllRowsFromArea();
    }

    function resyncAllRowsFromArea() {
        if (parseFloat($('#qcs_uts_min').val()) > 0) syncFromUts('min');
        if (parseFloat($('#qcs_uts_max').val()) > 0) syncFromUts('max');
        $('#qcs_cust_container .cust-spec-row').each(function() {
            var ridx = $(this).data('ridx');
            if (parseFloat($('#c_uts_min_' + ridx).val()) > 0) syncCustRow(ridx, 'uts', 'min');
            if (parseFloat($('#c_uts_max_' + ridx).val()) > 0) syncCustRow(ridx, 'uts', 'max');
        });
    }

    function getArea() { return parseFloat($('#qcs_metallic_area').val()) || 0; }

    // Internal 2-Way Live Sync
    function syncFromUts(which) {
        var A = getArea();
        var uts = parseFloat($('#qcs_uts_' + which).val());
        if (isNaN(uts) || uts <= 0 || A <= 0) return;
        var kn = (uts * A) / 1000;
        $('#qcs_bl_' + which + '_kn').val(kn.toFixed(3));
        $('#qcs_bl_' + which + '_kgf').val((kn * 101.97162).toFixed(2));
    }
    function syncFromKn(which) {
        var A = getArea();
        var kn = parseFloat($('#qcs_bl_' + which + '_kn').val());
        if (isNaN(kn) || kn <= 0) return;
        $('#qcs_bl_' + which + '_kgf').val((kn * 101.97162).toFixed(2));
        if (A > 0) $('#qcs_uts_' + which).val(((kn * 1000) / A).toFixed(1));
    }
    function syncFromKgf(which) {
        var A = getArea();
        var kgf = parseFloat($('#qcs_bl_' + which + '_kgf').val());
        if (isNaN(kgf) || kgf <= 0) return;
        var kn = kgf / 101.97162;
        $('#qcs_bl_' + which + '_kn').val(kn.toFixed(3));
        if (A > 0) $('#qcs_uts_' + which).val(((kn * 1000) / A).toFixed(1));
    }

    // Per-Customer Row 2-Way Live Sync (UTS MPa <-> BL kN <-> BL kgf)
    function syncCustRow(ridx, src, which) {
        var A = getArea();
        var uEl = $('#c_uts_' + which + '_' + ridx);
        var kEl = $('#c_bl_' + which + '_kn_' + ridx);
        var gEl = $('#c_bl_' + which + '_kgf_' + ridx);
        if (src === 'uts') {
            var uts = parseFloat(uEl.val());
            if (isNaN(uts) || uts <= 0 || A <= 0) return;
            var kn = (uts * A) / 1000;
            kEl.val(kn.toFixed(3));
            gEl.val((kn * 101.97162).toFixed(2));
        } else if (src === 'kn') {
            var kn = parseFloat(kEl.val());
            if (isNaN(kn) || kn <= 0) return;
            gEl.val((kn * 101.97162).toFixed(2));
            if (A > 0) uEl.val(((kn * 1000) / A).toFixed(1));
        } else if (src === 'kgf') {
            var kgf = parseFloat(gEl.val());
            if (isNaN(kgf) || kgf <= 0) return;
            var kn = kgf / 101.97162;
            kEl.val(kn.toFixed(3));
            if (A > 0) uEl.val(((kn * 1000) / A).toFixed(1));
        }
    }

    // Quick 5-Unit Converter
    function runQuickConv(src) {
        var A = getArea();
        if (A <= 0) {
            if (typeof fun_message === 'function') fun_message('warning', 'Diameter Required', 'Enter Nominal Dia / Metallic Area first', 'toast-bottom-right');
            return;
        }
        var mpa = 0, kn = 0;
        if (src === 'mpa')  { mpa = parseFloat($('#conv_uts_mpa').val()) || 0; kn = (mpa * A) / 1000; }
        else if (src === 'kgmm') { mpa = (parseFloat($('#conv_uts_kgmm').val()) || 0) * 9.80665; kn = (mpa * A) / 1000; }
        else if (src === 'kn')   { kn = parseFloat($('#conv_bl_kn').val()) || 0; mpa = (kn * 1000) / A; }
        else if (src === 'kgf')  { kn = (parseFloat($('#conv_bl_kgf').val()) || 0) / 101.97162; mpa = (kn * 1000) / A; }
        else if (src === 'ton')  { kn = ((parseFloat($('#conv_bl_ton').val()) || 0) * 1000) / 101.97162; mpa = (kn * 1000) / A; }
        if (src !== 'mpa')  $('#conv_uts_mpa').val(mpa > 0 ? mpa.toFixed(1) : '');
        if (src !== 'kgmm') $('#conv_uts_kgmm').val(mpa > 0 ? (mpa / 9.80665).toFixed(1) : '');
        if (src !== 'kn')   $('#conv_bl_kn').val(kn > 0 ? kn.toFixed(3) : '');
        if (src !== 'kgf')  $('#conv_bl_kgf').val(kn > 0 ? (kn * 101.97162).toFixed(1) : '');
        if (src !== 'ton')  $('#conv_bl_ton').val(kn > 0 ? ((kn * 101.97162) / 1000).toFixed(4) : '');
    }

    function applyConvTo(which) {
        var mpa = parseFloat($('#conv_uts_mpa').val()) || 0;
        var kn  = parseFloat($('#conv_bl_kn').val()) || 0;
        var kgf = parseFloat($('#conv_bl_kgf').val()) || 0;
        if (mpa <= 0 && kn <= 0) return;
        $('#qcs_uts_' + which).val(mpa.toFixed(1));
        $('#qcs_bl_' + which + '_kn').val(kn.toFixed(3));
        $('#qcs_bl_' + which + '_kgf').val(kgf.toFixed(2));
    }

    function buildCustOptionsHtml(selectedId) {
        var html = '<option value="0">-- Select Customer --</option>';
        for (var i = 0; i < qcsCustomersList.length; i++) {
            var c = qcsCustomersList[i];
            var sel = (parseInt(selectedId, 10) === parseInt(c.id, 10)) ? ' selected' : '';
            var lbl = c.name + (c.city ? ' (' + c.city + ')' : '');
            html += '<option value="' + c.id + '"' + sel + '>' + $('<div>').text(lbl).html() + '</option>';
        }
        return html;
    }

    function buildSupOptionsHtml(selectedId) {
        var html = '<option value="0">-- Select Supplier --</option>';
        for (var i = 0; i < qcsSuppliersList.length; i++) {
            var s = qcsSuppliersList[i];
            var sel = (parseInt(selectedId, 10) === parseInt(s.id, 10)) ? ' selected' : '';
            var lbl = s.name + (s.city ? ' (' + s.city + ')' : '');
            html += '<option value="' + s.id + '"' + sel + '>' + $('<div>').text(lbl).html() + '</option>';
        }
        return html;
    }

    function toggleExtPartyType(r, ptype) {
        $('#c_cust_wrap_' + r).toggle(ptype !== 'Supplier');
        $('#c_sup_wrap_' + r).toggle(ptype === 'Supplier');
        $('#c_badge_' + r).text((ptype === 'Supplier' ? 'Supplier External RM Standard #' : 'Customer External Standard #') + r);
    }

    function addCustomerSpecRow(data, copyInternal, defaultPartyType) {
        qcsCustRowIdx++;
        var r = qcsCustRowIdx;
        var d = data || {};
        var ptype = d.party_type || defaultPartyType || (($('#qcs_product_id option:selected').data('ptype') === 'RM') ? 'Supplier' : 'Customer');
        if (!data && copyInternal) {
            d = {
                party_type: ptype,
                customer_id: 0,
                supplier_id: 0,
                ref_standard: '',
                min_size: $('#qcs_min_size').val() || '',
                max_size: $('#qcs_max_size').val() || '',
                ovality_max: $('#qcs_ovality_max').val() || '',
                lay_length_min: $('#qcs_lay_min').val() || '',
                lay_length_max: $('#qcs_lay_max').val() || '',
                lay_direction: $('#qcs_lay_direction').val() || 'RH (Z)',
                uts_min: $('#qcs_uts_min').val() || '',
                uts_max: $('#qcs_uts_max').val() || '',
                bl_min_kn: $('#qcs_bl_min_kn').val() || '',
                bl_max_kn: $('#qcs_bl_max_kn').val() || '',
                bl_min_kgf: $('#qcs_bl_min_kgf').val() || '',
                bl_max_kgf: $('#qcs_bl_max_kgf').val() || '',
                zinc_coating_min: $('#qcs_zinc_min').val() || '',
                torsion_min: $('#qcs_torsion_min').val() || '',
                bend_min: $('#qcs_bend_min').val() || '',
                ra_min: $('#qcs_ra_min').val() || '',
                remarks: ''
            };
        }
        var ldir = d.lay_direction || 'RH (Z)';
        var isSup = (ptype === 'Supplier');
        var html = '' +
        '<div class="cust-spec-row" id="cust_row_' + r + '" data-ridx="' + r + '" style="border-left-color:' + (isSup ? '#16a34a' : '#e37209') + ';">' +
            '<div class="cust-row-head">' +
                '<span class="cust-row-badge" id="c_badge_' + r + '">' + (isSup ? 'Supplier External RM Standard #' : 'Customer External Standard #') + r + '</span>' +
                '<div class="d-flex" style="gap:6px;">' +
                    '<button type="button" class="qcs-btn cyan" style="padding:4px 10px; font-size:11px;" onclick="copyInternalToRow(' + r + ')">Copy Internal Values</button>' +
                    '<button type="button" class="qcs-btn danger" style="padding:4px 10px; font-size:11px;" onclick="removeCustRow(' + r + ')">Remove</button>' +
                '</div>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-lg-2 col-md-4 mb-2">' +
                    '<label>Party Type *</label>' +
                    '<select class="form-control" name="cust_party_type[]" onchange="toggleExtPartyType(' + r + ', this.value)">' +
                        '<option value="Customer"' + (!isSup ? ' selected' : '') + '>Customer</option>' +
                        '<option value="Supplier"' + (isSup ? ' selected' : '') + '>Supplier (RM)</option>' +
                    '</select>' +
                '</div>' +
                '<div class="col-lg-3 col-md-8 mb-2">' +
                    '<div id="c_cust_wrap_' + r + '" style="' + (isSup ? 'display:none;' : '') + '">' +
                        '<label>Customer *</label>' +
                        '<select class="form-control" name="cust_customer_id[]">' + buildCustOptionsHtml(d.customer_id || 0) + '</select>' +
                    '</div>' +
                    '<div id="c_sup_wrap_' + r + '" style="' + (isSup ? '' : 'display:none;') + '">' +
                        '<label>RM Supplier *</label>' +
                        '<select class="form-control" name="cust_supplier_id[]">' + buildSupOptionsHtml(d.supplier_id || 0) + '</select>' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-2 col-md-4 mb-2">' +
                    '<label>Spec / TC Ref</label>' +
                    '<input type="text" class="form-control" name="cust_ref_standard[]" value="' + $('<div>').text(d.ref_standard || '').html() + '" placeholder="Spec / Mill Std">' +
                '</div>' +
                '<div class="col-lg-2 col-md-4 mb-2">' +
                    '<label>Dia Min–Max (mm)</label>' +
                    '<div class="d-flex" style="gap:4px;">' +
                        '<input type="number" step="0.001" class="form-control" id="c_min_sz_' + r + '" name="cust_min_size[]" value="' + (d.min_size || '') + '" placeholder="Min">' +
                        '<input type="number" step="0.001" class="form-control" id="c_max_sz_' + r + '" name="cust_max_size[]" value="' + (d.max_size || '') + '" placeholder="Max">' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-3 col-md-4 mb-2">' +
                    '<label>Torsion / Bend / %RA / Zinc</label>' +
                    '<div class="d-flex" style="gap:4px;">' +
                        '<input type="number" step="1" class="form-control" id="c_tor_' + r + '" name="cust_torsion_min[]" value="' + (d.torsion_min || '') + '" placeholder="Tor" title="Torsion Min">' +
                        '<input type="number" step="1" class="form-control" id="c_bend_' + r + '" name="cust_bend_min[]" value="' + (d.bend_min || '') + '" placeholder="Bnd" title="Bend Min">' +
                        '<input type="number" step="0.5" class="form-control" id="c_ra_' + r + '" name="cust_ra_min[]" value="' + (d.ra_min || '') + '" placeholder="RA%" title="%RA Min">' +
                        '<input type="number" step="0.5" class="form-control" id="c_zinc_' + r + '" name="cust_zinc_min[]" value="' + (d.zinc_coating_min || '') + '" placeholder="Zn" title="Zinc Min g/m2">' +
                        '<input type="hidden" id="c_oval_' + r + '" name="cust_ovality_max[]" value="' + (d.ovality_max || '') + '">' +
                        '<input type="hidden" id="c_lay_min_' + r + '" name="cust_lay_min[]" value="' + (d.lay_length_min || '') + '">' +
                        '<input type="hidden" id="c_lay_max_' + r + '" name="cust_lay_max[]" value="' + (d.lay_length_max || '') + '">' +
                        '<input type="hidden" id="c_lay_dir_' + r + '" name="cust_lay_direction[]" value="' + ldir + '">' +
                    '</div>' +
                '</div>' +
            '</div>' +
            '<div class="row mt-1">' +
                '<div class="col-lg-3 col-md-4 mb-2">' +
                    '<label style="color:var(--erp-text-strong);">UTS Min–Max (MPa)</label>' +
                    '<div class="d-flex" style="gap:4px;">' +
                        '<input type="number" step="0.1" class="form-control" id="c_uts_min_' + r + '" name="cust_uts_min[]" value="' + (d.uts_min || '') + '" placeholder="Min MPa" oninput="syncCustRow(' + r + ',\'uts\',\'min\')">' +
                        '<input type="number" step="0.1" class="form-control" id="c_uts_max_' + r + '" name="cust_uts_max[]" value="' + (d.uts_max || '') + '" placeholder="Max MPa" oninput="syncCustRow(' + r + ',\'uts\',\'max\')">' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-3 col-md-4 mb-2">' +
                    '<label style="color:var(--erp-accent-text);">BL Min–Max (kN)</label>' +
                    '<div class="d-flex" style="gap:4px;">' +
                        '<input type="number" step="0.001" class="form-control" id="c_bl_min_kn_' + r + '" name="cust_bl_min_kn[]" value="' + (d.bl_min_kn || '') + '" placeholder="Min kN" oninput="syncCustRow(' + r + ',\'kn\',\'min\')">' +
                        '<input type="number" step="0.001" class="form-control" id="c_bl_max_kn_' + r + '" name="cust_bl_max_kn[]" value="' + (d.bl_max_kn || '') + '" placeholder="Max kN" oninput="syncCustRow(' + r + ',\'kn\',\'max\')">' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-3 col-md-4 mb-2">' +
                    '<label style="color:var(--erp-green);">BL Min–Max (kgf)</label>' +
                    '<div class="d-flex" style="gap:4px;">' +
                        '<input type="number" step="0.1" class="form-control" id="c_bl_min_kgf_' + r + '" name="cust_bl_min_kgf[]" value="' + (d.bl_min_kgf || '') + '" placeholder="Min kgf" oninput="syncCustRow(' + r + ',\'kgf\',\'min\')">' +
                        '<input type="number" step="0.1" class="form-control" id="c_bl_max_kgf_' + r + '" name="cust_bl_max_kgf[]" value="' + (d.bl_max_kgf || '') + '" placeholder="Max kgf" oninput="syncCustRow(' + r + ',\'kgf\',\'max\')">' +
                    '</div>' +
                '</div>' +
                '<div class="col-lg-3 col-md-12 mb-2">' +
                    '<label>External Specific Remarks</label>' +
                    '<input type="text" class="form-control" name="cust_remarks[]" value="' + $('<div>').text(d.remarks || '').html() + '" placeholder="Special test / MTC / agreement notes">' +
                '</div>' +
            '</div>' +
        '</div>';
        $('#qcs_cust_container').append(html);
        updateCustCount();
    }

    function copyInternalToRow(r) {
        $('#c_min_sz_' + r).val($('#qcs_min_size').val());
        $('#c_max_sz_' + r).val($('#qcs_max_size').val());
        $('#c_oval_' + r).val($('#qcs_ovality_max').val());
        $('#c_lay_min_' + r).val($('#qcs_lay_min').val());
        $('#c_lay_max_' + r).val($('#qcs_lay_max').val());
        $('#c_lay_dir_' + r).val($('#qcs_lay_direction').val());
        $('#c_zinc_' + r).val($('#qcs_zinc_min').val());
        $('#c_tor_' + r).val($('#qcs_torsion_min').val());
        $('#c_bend_' + r).val($('#qcs_bend_min').val());
        $('#c_ra_' + r).val($('#qcs_ra_min').val());
        $('#c_uts_min_' + r).val($('#qcs_uts_min').val());
        $('#c_uts_max_' + r).val($('#qcs_uts_max').val());
        $('#c_bl_min_kn_' + r).val($('#qcs_bl_min_kn').val());
        $('#c_bl_max_kn_' + r).val($('#qcs_bl_max_kn').val());
        $('#c_bl_min_kgf_' + r).val($('#qcs_bl_min_kgf').val());
        $('#c_bl_max_kgf_' + r).val($('#qcs_bl_max_kgf').val());
    }

    function removeCustRow(r) {
        $('#cust_row_' + r).remove();
        updateCustCount();
    }

    function updateCustCount() {
        var n = $('#qcs_cust_container .cust-spec-row').length;
        $('#cust_rows_cnt').text(n);
        $('#qcs_cust_empty').toggle(n === 0);
    }

    function saveQcSpec1(e) {
        e.preventDefault();
        var btn = $('#qcs_save_btn');
        btn.prop('disabled', true).text('Saving...');
        $.ajax({
            url: '<?php echo base_url() . "index.php/Qc/spec1_save"; ?>',
            type: 'POST',
            data: $('#qcsForm').serialize(),
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="i-Yes"></i> <?php echo $is_edit ? "Update Product &amp; Customer Standards" : "Save Product &amp; Customer Standards"; ?>');
                if (res && res.status === 'success') {
                    if (typeof fun_message === 'function') fun_message('success', res.action || 'Saved', res.message, 'toast-bottom-right');
                    else alert(res.message);
                    setTimeout(function() { qcsGo('Qc/list_spec1'); }, 600);
                } else {
                    var msg = (res && res.message) ? res.message : 'Unable to save specification.';
                    if (res && res.existing_id) {
                        $('#qcs_dup_text').text(msg);
                        $('#qcs_dup_open_btn').off('click').on('click', function() { qcsGo('Qc/spec1_add/' + res.existing_id); });
                        $('#qcs_dup_banner').css('display', 'flex');
                    }
                    if (typeof fun_message === 'function') fun_message('error', 'Validation Error', msg, 'toast-bottom-right');
                    else alert(msg);
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="i-Yes"></i> Save Product &amp; Customer Standards');
                alert('Server error while saving specification.');
            }
        });
        return false;
    }

    $(function() {
        var initArea = parseFloat($('#qcs_metallic_area').val()) || 0;
        if (initArea > 0) {
            $('#conv_area_lbl').text(initArea.toFixed(4));
        } else if (parseFloat($('#qcs_size').val()) > 0) {
            recalcDimAndArea();
        }
        if (parseFloat($('#qcs_min_size').val()) <= 0 && parseFloat($('#qcs_size').val()) > 0) {
            recalcDimOnly();
        }
        if (qcsInitialCustSpecs && qcsInitialCustSpecs.length > 0) {
            for (var i = 0; i < qcsInitialCustSpecs.length; i++) {
                addCustomerSpecRow(qcsInitialCustSpecs[i], false);
            }
        }
    });
</script>
