<?php
$is_edit = (isset($res2[0]['mc_id']) && !empty($res2[0]['mc_id']));
$m = $is_edit ? $res2[0] : array();

$val = function($key, $default = '') use ($m) {
    return (isset($m[$key]) && $m[$key] !== null) ? $m[$key] : $default;
};

$default_dept = $val('dept', '');
if (!$is_edit && $default_dept === '' && !empty($dept) && count($dept) === 1) {
    $default_dept = $dept[0]['department_id'];
}

$cur_type = $val('type', 'Tubular Strander');
$cur_stage = $val('process_stage', 'Stranding');
$cur_mat = $val('material_supported', 'SS / GI');
$cur_lay_dir = $val('lay_direction', 'Both (RH/LH)');
$cur_preform = $val('preforming_unit', 'Yes');
$cur_status = $val('status', 'Working');
$cur_hide = $is_edit ? (int)$val('hide_status', 0) : 0;
$cur_constructions = $val('supported_constructions', '');

$machine_types = array(
    'Tubular Strander',
    'Double Twist Buncher',
    'Wire Rope Closer',
    'Planetary Strander',
    'Bobbin Winder',
    'Rewinding / Spooler',
    'Testing / QC Machine',
    'Utility / Compressor',
    'Pre-forming / Auxiliary',
    'Other'
);

$process_stages = array(
    'Bobbin Winding',
    'Stranding',
    'Rope Closing',
    'Rewinding / Packing',
    'Testing / QC',
    'Utility / Auxiliary'
);

$material_options = array('SS / GI', 'SS Only', 'GI Only', 'MS / Carbon Steel', 'All');
$lay_dir_options = array('Both (RH/LH)', 'Right Hand (RH / Z)', 'Left Hand (LH / S)');
$construction_presets = array('1x7', '1x19', '3x9', '6x7', '7x7', '7x19', '6x19');
$selected_constructions = array_map('trim', array_filter(explode(',', $cur_constructions)));
?>

<style>
    .mc-wrap { color: var(--erp-text); }
    .mc-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mc-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .mc-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 700; letter-spacing: 0.4px;
        background: rgba(227,114,9,0.18); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .mc-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .mc-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .mc-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .mc-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .mc-btn.primary:hover { background: #cf6506; }

    .mc-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .mc-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;
        color: var(--erp-accent-text); padding-bottom: 10px; margin-bottom: 14px; border-bottom: 1px solid var(--erp-border);
    }
    .mc-sec-sub { font-size: 11px; font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--erp-text-muted); }

    .mc-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .mc-lbl .req { color: var(--erp-red); margin-left: 2px; }
    .mc-wrap .form-control,
    .mc-wrap select.form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 36px; font-size: 13px; padding: 5px 10px;
    }
    .mc-wrap textarea.form-control { height: auto; min-height: 62px; }
    .mc-wrap .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.22) !important;
    }

    /* Preset chips */
    .mc-chip-group { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .mc-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label); cursor: pointer;
        user-select: none; transition: all 0.15s ease;
    }
    .mc-chip:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .mc-chip.active { background: rgba(227,114,9,0.22); border-color: #e37209; color: var(--erp-accent-text); }

    /* Target rows */
    .mc-target-row {
        display: grid; grid-template-columns: 2.2fr 105px 150px 150px 38px;
        gap: 8px; align-items: end; background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-radius: 7px; padding: 10px 12px; margin-bottom: 8px;
    }
    @media (max-width: 900px) { .mc-target-row { grid-template-columns: repeat(2, 1fr); } }
    .mc-rm-btn {
        width: 34px; height: 36px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: rgba(239,68,68,0.12); color: var(--erp-red) !important;
        font-size: 16px; font-weight: 700; cursor: pointer;
    }
    .mc-rm-btn:hover { background: #dc2626; color: #ffffff !important; }
    .mc-add-btn {
        background: rgba(227,114,9,0.15); border: 1px dashed #e37209; color: var(--erp-accent-text) !important;
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .mc-add-btn:hover { background: #e37209; color: #ffffff !important; border-style: solid; }

    .mc-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none;
        color: #ffffff !important; padding: 10px 32px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3); transition: all 0.15s ease;
    }
    .mc-save-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(227,114,9,0.45); }
    .mc-hint { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 3px; }
</style>

<div class="main-content mc-wrap">
    <div class="mc-head">
        <div>
            <h1 class="mc-title">
                <span><?php echo $is_edit ? 'Edit Rope / Strand Machine' : 'Add Rope / Strand Machine'; ?></span>
                <span class="mc-pill"><?php echo $is_edit ? 'M/C #' . htmlspecialchars($val('name')) : 'WIRE ROPE & STRAND'; ?></span>
            </h1>
            <div style="font-size:12px; color: var(--erp-text-muted); margin-top:2px;">
                Configure Winding, Stranding (1x19 / 3x9), Rope Closing (7x7) &amp; Spooling machines for 0.30–0.60 mm SS/GI wire
            </div>
        </div>
        <div class="mc-head-actions">
            <a class="mc-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>">
                <i class="i-Receipt-4"></i> View Machine List
            </a>
        </div>
    </div>

    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars($val('mc_id')); ?>">

    <!-- Hidden tool target placeholders for backward compatibility -->
    <input type="hidden" class="rope_mc_details_id" value="0">
    <input type="hidden" class="tool_id" value="0">
    <input type="hidden" class="lenght" value="0">

    <!-- 1. Machine Identity & Process Stage -->
    <div class="mc-card">
        <div class="mc-sec-title">
            <span>1. Machine Identity &amp; Process Stage</span>
            <span class="mc-sec-sub">Select department, machine type, process stage &amp; material compatibility</span>
        </div>
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Department <span class="req">*</span></label>
                <select class="form-control" id="dept">
                    <option value="">-- Select --</option>
                    <?php foreach ($dept as $d) { ?>
                        <option value="<?php echo $d['department_id']; ?>" <?php if ($default_dept == $d['department_id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($d['name']); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Machine Type <span class="req">*</span></label>
                <select class="form-control" id="type" onchange="autoMatchProcessStage(this.value);">
                    <?php foreach ($machine_types as $mt) { ?>
                        <option value="<?php echo htmlspecialchars($mt); ?>" <?php if ($cur_type == $mt) echo 'selected'; ?>><?php echo htmlspecialchars($mt); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Process Stage <span class="req">*</span></label>
                <select class="form-control" id="process_stage">
                    <?php foreach ($process_stages as $ps) { ?>
                        <option value="<?php echo htmlspecialchars($ps); ?>" <?php if ($cur_stage == $ps) echo 'selected'; ?>><?php echo htmlspecialchars($ps); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Machine Name / No. <span class="req">*</span></label>
                <input type="text" class="form-control" id="name" autocomplete="off" placeholder="e.g. STR-01 / CLS-01" value="<?php echo htmlspecialchars($val('name')); ?>">
            </div>
            <div class="col-md-1 col-sm-6 mb-3">
                <label class="mc-lbl">Asset Code</label>
                <input type="text" class="form-control" id="machine_code" autocomplete="off" placeholder="Optional" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($val('machine_code')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Material Supported</label>
                <select class="form-control" id="material_supported">
                    <?php foreach ($material_options as $mo) { ?>
                        <option value="<?php echo htmlspecialchars($mo); ?>" <?php if ($cur_mat == $mo) echo 'selected'; ?>><?php echo htmlspecialchars($mo); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>
    </div>

    <!-- 2. Wire, Bobbin, Construction & Lay Specifications -->
    <div class="mc-card">
        <div class="mc-sec-title">
            <span>2. Rope &amp; Strand Technical Specifications</span>
            <span class="mc-sec-sub">Input wire range (0.30–0.60 mm), output strand/rope dia (1.20–3.10 mm), bobbins &amp; lay specs</span>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">No. of Bobbins / Cradles</label>
                <input type="number" min="0" class="form-control" id="no_of_bobbins" placeholder="e.g. 7 / 19" value="<?php echo htmlspecialchars($val('no_of_bobbins', '')); ?>">
                <div class="mc-hint">Quick: <a href="javascript:void(0)" onclick="$('#no_of_bobbins').val(6)">6</a> &middot; <a href="javascript:void(0)" onclick="$('#no_of_bobbins').val(7)">7</a> &middot; <a href="javascript:void(0)" onclick="$('#no_of_bobbins').val(12)">12</a> &middot; <a href="javascript:void(0)" onclick="$('#no_of_bobbins').val(19)">19</a></div>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Pay-off Bobbin Size</label>
                <input type="text" class="form-control" id="payoff_bobbin_size" placeholder="e.g. DIN 200 / 250mm" value="<?php echo htmlspecialchars($val('payoff_bobbin_size')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Take-up Spool / Drum</label>
                <input type="text" class="form-control" id="takeup_bobbin_size" placeholder="e.g. DIN 500 / 630mm" value="<?php echo htmlspecialchars($val('takeup_bobbin_size')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Input Wire Dia Range (mm)</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                    <input type="number" step="0.01" min="0" class="form-control" id="min_base_size" placeholder="Min (0.30)" value="<?php echo htmlspecialchars($val('min_base_size')); ?>">
                    <input type="number" step="0.01" min="0" class="form-control" id="max_base_size" placeholder="Max (0.60)" value="<?php echo htmlspecialchars($val('max_base_size')); ?>">
                </div>
                <div class="mc-hint">Raw wire dia in mm (e.g. 0.30 – 0.60)</div>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Output Strand / Rope Dia (mm)</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                    <input type="number" step="0.01" min="0" class="form-control" id="min_finish_size" placeholder="Min (1.20)" value="<?php echo htmlspecialchars($val('min_finish_size')); ?>">
                    <input type="number" step="0.01" min="0" class="form-control" id="max_finish_size" placeholder="Max (3.10)" value="<?php echo htmlspecialchars($val('max_finish_size')); ?>">
                </div>
                <div class="mc-hint">Finished strand/rope dia (e.g. 1.20 – 3.10)</div>
            </div>
        </div>

        <div class="form-row mt-1">
            <div class="col-md-6 col-sm-12 mb-3">
                <label class="mc-lbl">Supported Constructions (Click chips or type custom)</label>
                <div class="mc-chip-group" id="mc_const_chips">
                    <?php foreach ($construction_presets as $cp) {
                        $is_on = in_array($cp, $selected_constructions) ? 'active' : '';
                    ?>
                        <span class="mc-chip <?php echo $is_on; ?>" data-const="<?php echo htmlspecialchars($cp); ?>" onclick="toggleConstructionChip(this);"><?php echo htmlspecialchars($cp); ?></span>
                    <?php } ?>
                </div>
                <input type="text" class="form-control" id="supported_constructions" placeholder="e.g. 1x19, 3x9, 7x7" value="<?php echo htmlspecialchars($cur_constructions); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Lay Length Range (mm)</label>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:6px;">
                    <input type="number" step="0.1" min="0" class="form-control" id="lay_length_min" placeholder="Min (mm)" value="<?php echo htmlspecialchars($val('lay_length_min')); ?>">
                    <input type="number" step="0.1" min="0" class="form-control" id="lay_length_max" placeholder="Max (mm)" value="<?php echo htmlspecialchars($val('lay_length_max')); ?>">
                </div>
                <div class="mc-hint">Pitch / lay length range for QC</div>
            </div>

            <div class="col-md-2 col-sm-6 mb-3">
                <label class="mc-lbl">Lay Direction</label>
                <select class="form-control" id="lay_direction">
                    <?php foreach ($lay_dir_options as $ld) { ?>
                        <option value="<?php echo htmlspecialchars($ld); ?>" <?php if ($cur_lay_dir == $ld) echo 'selected'; ?>><?php echo htmlspecialchars($ld); ?></option>
                    <?php } ?>
                </select>
            </div>

            <div class="col-md-1 col-sm-6 mb-3">
                <label class="mc-lbl">Pre-forming</label>
                <select class="form-control" id="preforming_unit">
                    <option value="Yes" <?php if ($cur_preform == 'Yes') echo 'selected'; ?>>Yes</option>
                    <option value="No" <?php if ($cur_preform == 'No') echo 'selected'; ?>>No</option>
                </select>
            </div>
        </div>
    </div>

    <!-- 3. Speed, Capstan & Power -->
    <div class="mc-card">
        <div class="mc-sec-title">
            <span>3. Speed, Capstan &amp; Drive Power</span>
            <span class="mc-sec-sub">Machine speed &amp; haul-off specs for output planning</span>
        </div>
        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mc-lbl">Max Rotor / Flyer Speed (RPM)</label>
                <input type="number" step="any" min="0" class="form-control" id="max_speed" placeholder="e.g. 1500" value="<?php echo htmlspecialchars($val('max_speed')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mc-lbl">Max Line Speed (m/min)</label>
                <input type="number" step="any" min="0" class="form-control" id="line_speed_mpm" placeholder="e.g. 60" value="<?php echo htmlspecialchars($val('line_speed_mpm')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mc-lbl">Capstan Dia (mm)</label>
                <input type="number" step="any" min="0" class="form-control" id="capstan" placeholder="e.g. 300" value="<?php echo htmlspecialchars($val('capstan')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="mc-lbl">Main Motor Power (HP / kW)</label>
                <input type="text" class="form-control" id="motor_hp" placeholder="e.g. 15 HP / 11 kW" value="<?php echo htmlspecialchars($val('motor_hp')); ?>">
            </div>
        </div>
    </div>

    <!-- 4. Product-wise Production Capacity Targets -->
    <div class="mc-card">
        <div class="mc-sec-title">
            <span>4. Product-Wise Production Capacity Targets (Optional)</span>
            <span class="mc-sec-sub">Set expected 100% output per shift/day for finished strand or rope products (80% target auto-calculates)</span>
        </div>

        <div id="mc_target_container">
            <?php if (isset($res3) && count($res3) > 0) {
                $k = 1000;
                foreach ($res3 as $w) {
                    $product_id2 = $w['product_id'];
                    $product2 = $this->Mymodel->select_where('product', " product_id='$product_id2' ");
                    $pname = isset($product2[0]['name']) ? $product2[0]['name'] : '';
            ?>
                <div id="readrootjr<?php echo $k; ?>" class="mc-target-row">
                    <div>
                        <label class="mc-lbl">Finished Strand / Rope Product</label>
                        <input type="hidden" name="details_id[]" class="details_id" value="<?php echo $w['mc_eff_id']; ?>" id="detailsid_<?php echo $k; ?>">
                        <input type="text" class="form-control goods2" id="goods2_<?php echo $k; ?>" placeholder="Type product name..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" value="<?php echo htmlspecialchars($pname); ?>" />
                        <input type="hidden" id="goods_<?php echo $k; ?>" name="goods[]" class="goods" value="<?php echo $w['product_id']; ?>" />
                    </div>
                    <div>
                        <label class="mc-lbl">Run Hours</label>
                        <input type="number" step="any" class="form-control hours" id="hours_<?php echo $k; ?>" name="hours[]" value="<?php echo htmlspecialchars($w['total_hour']); ?>" onKeyUp="fun_get_weight(this.id)" />
                    </div>
                    <div>
                        <label class="mc-lbl">100% Output (Mtrs/Kg)</label>
                        <input type="number" step="any" class="form-control qunt" id="qunt_<?php echo $k; ?>" name="qunt[]" value="<?php echo htmlspecialchars($w['total_pro']); ?>" onKeyUp="fun_get_weight(this.id)" />
                    </div>
                    <div>
                        <label class="mc-lbl">80% Standard Target</label>
                        <input type="number" step="any" class="form-control eff" id="eff_<?php echo $k; ?>" name="eff[]" value="<?php echo htmlspecialchars($w['pro_eff']); ?>" />
                    </div>
                    <div>
                        <button type="button" class="mc-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_<?php echo $k; ?>">&times;</button>
                    </div>
                </div>
            <?php $k++; }
            } else { ?>
                <div id="readrootjr101" class="mc-target-row">
                    <div>
                        <label class="mc-lbl">Finished Strand / Rope Product</label>
                        <input type="hidden" name="details_id[]" class="details_id" value="0" id="detailsid_101">
                        <input type="text" class="form-control goods2" id="goods2_101" placeholder="e.g. 1.50 mm strand (1x19) SS..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" />
                        <input type="hidden" id="goods_101" name="goods[]" class="goods" />
                    </div>
                    <div>
                        <label class="mc-lbl">Run Hours</label>
                        <input type="number" step="any" value="24" class="form-control hours" id="hours_101" name="hours[]" onKeyUp="fun_get_weight(this.id)" />
                    </div>
                    <div>
                        <label class="mc-lbl">100% Output (Mtrs/Kg)</label>
                        <input type="number" step="any" class="form-control qunt" id="qunt_101" name="qunt[]" placeholder="0" onKeyUp="fun_get_weight(this.id)" />
                    </div>
                    <div>
                        <label class="mc-lbl">80% Standard Target</label>
                        <input type="number" step="any" class="form-control eff" id="eff_101" name="eff[]" placeholder="Auto 80%" />
                    </div>
                    <div>
                        <button type="button" class="mc-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_101">&times;</button>
                    </div>
                </div>
            <?php } ?>
            <span id="writerootjr2"></span>
        </div>

        <div id="readrootjr2" class="mc-target-row" style="display:none;">
            <div>
                <label class="mc-lbl">Finished Strand / Rope Product</label>
                <input type="hidden" name="details_id[]" class="details_id" value="0" id="detailsid_">
                <input type="text" class="form-control goods2" id="goods2_" placeholder="Type product name..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" />
                <input type="hidden" id="goods_" name="goods[]" class="goods" />
            </div>
            <div>
                <label class="mc-lbl">Run Hours</label>
                <input type="number" step="any" value="24" class="form-control hours" id="hours_" name="hours[]" onKeyUp="fun_get_weight(this.id)" />
            </div>
            <div>
                <label class="mc-lbl">100% Output (Mtrs/Kg)</label>
                <input type="number" step="any" class="form-control qunt" id="qunt_" name="qunt[]" placeholder="0" onKeyUp="fun_get_weight(this.id)" />
            </div>
            <div>
                <label class="mc-lbl">80% Standard Target</label>
                <input type="number" step="any" class="form-control eff" id="eff_" name="eff[]" placeholder="Auto 80%" />
            </div>
            <div>
                <button type="button" class="mc-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_">&times;</button>
            </div>
        </div>

        <button type="button" id="moreFields" class="mc-add-btn mt-2" onclick="moreFields1('readrootjr2','writerootjr2');">+ Add Product Capacity Row</button>
    </div>

    <!-- 5. Status, Visibility & Remarks -->
    <div class="mc-card">
        <div class="mc-sec-title">
            <span>5. Status, Visibility &amp; Notes</span>
        </div>
        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Machine Status <span class="req">*</span></label>
                <select class="form-control" name="status" id="status">
                    <option value="Working" <?php if ($cur_status == 'Working') echo 'selected'; ?>>Working</option>
                    <option value="Under Maintenance" <?php if ($cur_status == 'Under Maintenance') echo 'selected'; ?>>Under Maintenance</option>
                    <option value="Idle / Standby" <?php if ($cur_status == 'Idle / Standby') echo 'selected'; ?>>Idle / Standby</option>
                    <option value="Rejected" <?php if ($cur_status == 'Rejected') echo 'selected'; ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="mc-lbl">Show in Production Entry List</label>
                <select class="form-control" name="hide_status" id="hide_status">
                    <option value="0" <?php if ($cur_hide === 0) echo 'selected'; ?>>Yes (Show)</option>
                    <option value="1" <?php if ($cur_hide === 1) echo 'selected'; ?>>No (Hide)</option>
                </select>
            </div>
            <div class="col-md-6 col-sm-12 mb-3">
                <label class="mc-lbl">Technical / Maintenance Remarks</label>
                <input type="text" class="form-control" id="remarks" placeholder="Die/roller notes, manufacturer, year of install..." value="<?php echo htmlspecialchars($val('remarks')); ?>">
            </div>
        </div>

        <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-top:10px; padding-top:14px; border-top: 1px solid var(--erp-border);">
            <div style="font-size:12px; color: var(--erp-text-muted);">
                Fields marked <span style="color: var(--erp-red); font-weight:700;">*</span> are required. These machine specs will be used in Production &amp; QC modules.
            </div>
            <div style="display:flex; align-items:center; gap:10px;">
                <span id="wait" style="color: var(--erp-accent-text); display:none;"><div class="spinner spinner-info mr-2"></div></span>
                <a class="mc-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>">Cancel</a>
                <button type="button" class="mc-save-btn" id="machine_save">
                    <?php echo $is_edit ? 'Update Machine' : 'Save Machine'; ?>
                </button>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/machine_js'); ?>

<script type="text/javascript">
    function autoMatchProcessStage(mcType) {
        var map = {
            'Tubular Strander': 'Stranding',
            'Double Twist Buncher': 'Stranding',
            'Planetary Strander': 'Stranding',
            'Wire Rope Closer': 'Rope Closing',
            'Bobbin Winder': 'Bobbin Winding',
            'Rewinding / Spooler': 'Rewinding / Packing'
        };
        if (map[mcType]) {
            $('#process_stage').val(map[mcType]);
        }
    }

    function toggleConstructionChip(el) {
        $(el).toggleClass('active');
        var list = [];
        $('#mc_const_chips .mc-chip.active').each(function() {
            list.push($(this).data('const'));
        });
        $('#supported_constructions').val(list.join(', '));
    }

    function fun_get_weight(id) {
        var id_no = id.substring(id.indexOf('_') + 1);
        var qunt_val = parseFloat($('#qunt_' + id_no).val()) || 0;
        var eff_val = Math.round(0.8 * qunt_val);
        $('#eff_' + id_no).val(eff_val > 0 ? eff_val : '');
    }
</script>
