<?php
$is_edit = !empty($res2[0]['plan_id']);
$r = $is_edit ? $res2[0] : array();

$v = function($k, $def = '') use ($r) {
    return (isset($r[$k]) && $r[$k] !== null) ? $r[$k] : $def;
};

$plan_id = $v('plan_id', '');
$design_id = $v('design_id', '0');
$order_ref = $v('order_ref', '');
$mc_id_csv = $v('mc_id', '');
$selected_mcs = array_filter(explode(',', $mc_id_csv));
$in_product_id = $v('in_product_id', '');
$out_product_id = $v('out_product_id', '');
$size = $v('size', '');
$tolerance = $v('tolerance', '0.05');
$min_size = $v('min_size', '');
$max_size = $v('max_size', '');
$grade_id = $v('grade_id', '');
$target_qty = $v('target_qty', '');
$target_mtrs = $v('target_mtrs', '');
$target_speed = $v('target_speed', '');
$customer_id = $v('customer_id', '');
$customer_name = $v('customer_name', '');
$due_date = !empty($r['due_date']) ? date('Y-m-d', strtotime($r['due_date'])) : date('Y-m-d', strtotime('+7 days'));
$plan_shift = $v('plan_shift', 'Both');
$priority = $v('priority', 'Normal');
$item_category = $v('item_category', 'Strand');
$operation = $v('operation', 'Finish');
$material_grade = $v('material_grade', 'SS');
$construction = $v('construction', '');
$spec_label = $v('spec_label', '');
$input_wire_dia = $v('input_wire_dia', '0.40');
$wire_count = $v('wire_count', '');
$wt_mt = $v('wt_mt', '');
$mc_speed = $v('mc_speed', '');
$pitch = $v('pitch', '');
$line_speed = $v('line_speed', '');
$mc_capacity = $v('mc_capacity', '');
$shift_hours = $v('shift_hours', '11.5');
$shift_target_100 = $v('shift_target_100', '');
$lay_length = $v('lay_length', '');
$lay_direction = $v('lay_direction', 'RH (Z)');
$uts_req = $v('uts_req', '');
$breaking_load_req = $v('breaking_load_req', '');
$spool_coil = $v('spool_coil', 'Wooden Reel');
$spool_length = $v('spool_length', '');
$process_stage = $v('process_stage', 'Stranding');
$other_demand = $v('other_demand', '');
$start_date_time = !empty($r['start_date_time']) ? date('Y-m-d\TH:i', strtotime($r['start_date_time'])) : date('Y-m-d\TH:i');
$status = $v('status', 'Planned');

$stage_spooling = $v('stage_spooling', 'Pending');
$stage_stranding = $v('stage_stranding', 'Pending');
$stage_closing = $v('stage_closing', ($item_category === 'Rope' ? 'Pending' : 'N/A'));
$stage_rewinding = $v('stage_rewinding', 'Pending');
$stage_qc = $v('stage_qc', 'Pending');

// Build dynamic 1-click presets directly from product table (product_type = 'FG')
$fg_list = (isset($fg_products) && is_array($fg_products)) ? $fg_products : array();
$rm_list = (isset($rm_products) && is_array($rm_products)) ? $rm_products : array();
$pend_ord_list = (isset($pending_orders) && is_array($pending_orders)) ? $pending_orders : array();
$linked_dids = (isset($linked_detail_ids) && is_array($linked_detail_ids)) ? $linked_detail_ids : array();
$pf_data = (isset($prefill) && is_array($prefill)) ? $prefill : array();
$plan_source = $v('plan_source', !empty($linked_dids) ? 'Customer Order' : 'Customer Order');
if (!$is_edit && !empty($pf_data)) {
    if (!empty($pf_data['product_id'])) $out_product_id = $pf_data['product_id'];
    if (!empty($pf_data['grade_id'])) $grade_id = $pf_data['grade_id'];
    if (!empty($pf_data['qty'])) $target_qty = $pf_data['qty'];
    if (!empty($pf_data['priority'])) $priority = $pf_data['priority'];
    if (!empty($pf_data['due_date'])) $due_date = date('Y-m-d', strtotime($pf_data['due_date']));
    if (!empty($pf_data['customer_id'])) $customer_id = $pf_data['customer_id'];
    if (!empty($pf_data['po_ref'])) $order_ref = $pf_data['po_ref'];
    if (!empty($pf_data['packing'])) $spool_coil = $pf_data['packing'];
    $plan_source = 'Customer Order';
}
?>

<style>
    #ajax_plan_form { font-size: 12px !important; color: var(--erp-text); }
    .pf-sec {
        background: var(--erp-surface-alt); border: 1px solid var(--erp-border); border-radius: 8px;
        padding: 12px 14px; margin-bottom: 12px;
    }
    .pf-sec-title {
        font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        color: var(--erp-accent-text); margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid var(--erp-border-soft);
        display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;
    }
    #ajax_plan_form label {
        color: var(--erp-text-label) !important; font-weight: 600 !important;
        font-size: 11px !important; margin-bottom: 3px !important; display: block;
    }
    #ajax_plan_form .form-control {
        background-color: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important; font-size: 12px !important;
        height: 33px !important; padding: 4px 8px !important; border-radius: 5px !important;
    }
    #ajax_plan_form .form-control[readonly] {
        background-color: var(--erp-row-odd) !important; color: var(--erp-cyan) !important; font-weight: 700;
    }
    #ajax_plan_form textarea.form-control { height: auto !important; }
    #ajax_plan_form .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.22) !important;
    }
    .pf-presets { display: flex; flex-wrap: wrap; gap: 6px; }
    .pf-preset-btn {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text);
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; cursor: pointer;
    }
    .pf-preset-btn:hover, .pf-preset-btn.active {
        background: rgba(227,114,9,0.22); border-color: #e37209; color: var(--erp-accent-text);
    }
    .pf-mc-grid {
        display: grid; grid-template-columns: repeat(3, minmax(140px, 1fr));
        gap: 6px; max-height: 155px; overflow-y: auto; padding: 4px 2px;
    }
    @media (max-width: 768px) { .pf-mc-grid { grid-template-columns: repeat(2, 1fr); } }
    .pf-mc-chip {
        display: flex; align-items: center; gap: 6px; padding: 6px 8px;
        background: var(--erp-surface-3); border: 1px solid var(--erp-border); border-radius: 6px; cursor: pointer;
        font-size: 11px; transition: all 0.12s ease;
    }
    .pf-mc-chip:hover { border-color: #e37209; }
    .pf-mc-chip.mc-match { border-color: rgba(56,189,248,0.55); background: rgba(56,189,248,0.08); }
    .pf-mc-chip input { margin: 0; cursor: pointer; }
    .pf-calc-strip {
        display: flex; flex-wrap: wrap; gap: 16px; padding: 8px 12px;
        background: rgba(56,189,248,0.09); border: 1px solid rgba(56,189,248,0.3);
        border-radius: 6px; margin-top: 8px; font-size: 11.5px;
    }
</style>

<div class="modal-body text-left" style="background-color: var(--erp-input-bg) !important; max-height: 78vh; overflow-y: auto; padding: 14px 16px;">
    <form id="ajax_plan_form">
        <input type="hidden" id="form_plan_id" value="<?php echo htmlspecialchars($plan_id); ?>">
        <input type="hidden" id="form_design_id" value="<?php echo htmlspecialchars($design_id); ?>">
        <input type="hidden" id="form_merge_plan_id" value="0">
        <input type="hidden" id="form_stage_spooling" value="<?php echo htmlspecialchars($stage_spooling); ?>">
        <input type="hidden" id="form_stage_stranding" value="<?php echo htmlspecialchars($stage_stranding); ?>">
        <input type="hidden" id="form_stage_closing" value="<?php echo htmlspecialchars($stage_closing); ?>">
        <input type="hidden" id="form_stage_rewinding" value="<?php echo htmlspecialchars($stage_rewinding); ?>">
        <input type="hidden" id="form_stage_qc" value="<?php echo htmlspecialchars($stage_qc); ?>">

        <!-- SMART OPEN-PLAN MERGE BANNER (Auto-appears when an open/running plan exists for the same Product + Grade) -->
        <div id="pf_open_merge_box" style="display:none; margin-bottom:12px; padding:11px 14px; border-radius:9px; background:rgba(2,132,199,0.14); border:1.5px solid rgba(56,189,248,0.65);">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                <div>
                    <div style="font-size:12px; font-weight:800; color:var(--erp-cyan);">
                        ⚡ Open / Running Plan Already Exists for Same Product &amp; Grade!
                    </div>
                    <div id="pf_open_merge_meta" style="font-size:11.5px; color:var(--erp-text); margin-top:2px;"></div>
                </div>
                <label style="display:inline-flex !important; align-items:center; gap:7px; margin:0 !important; padding:6px 11px; border-radius:7px; background:var(--erp-surface); border:1px solid rgba(56,189,248,0.5); cursor:pointer; font-size:11.5px !important; font-weight:800 !important; color:var(--erp-text-strong) !important;">
                    <input type="checkbox" id="pf_merge_chk" checked onchange="toggleMergeCheckbox()" style="margin:0; width:15px; height:15px;">
                    <span id="pf_merge_chk_lbl">Add / Merge this new order into Open Plan</span>
                </label>
            </div>
        </div>

        <!-- Quick FG Product Presets (Loaded dynamically from product table where product_type = 'FG') -->
        <div class="pf-sec" style="padding: 10px 14px;">
            <div class="pf-sec-title" style="margin-bottom:8px;">
                <span>Quick FG Rope / Strand Presets (From Product Master — FG)</span>
                <div style="display:flex; align-items:center; gap:6px; text-transform:none;">
                    <button type="button" class="pf-preset-btn active" style="padding:2px 8px; font-size:10px;" onclick="filterFgPresets('ALL', this)">All (<?php echo count($fg_list); ?>)</button>
                    <button type="button" class="pf-preset-btn" style="padding:2px 8px; font-size:10px;" onclick="filterFgPresets('SS', this)">SS</button>
                    <button type="button" class="pf-preset-btn" style="padding:2px 8px; font-size:10px;" onclick="filterFgPresets('GI', this)">GI</button>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Product/add'; ?>" target="_blank" style="font-size:10.5px; color: var(--erp-cyan-bright) !important; font-weight:600; text-decoration:none; margin-left:4px;">+ Add FG</a>
                </div>
            </div>
            <div class="pf-presets" id="pf_fg_presets_wrap">
                <?php if (empty($fg_list)) { ?>
                    <span style="font-size:11px; color: var(--erp-text-muted);">No Finished Goods (FG) products found in Product Master. Click <b>+ Add FG</b> to create one.</span>
                <?php } else {
                    foreach ($fg_list as $fp) {
                        $fname = $fp['name'];
                        $fmat = (stripos($fname, 'GI') !== false) ? 'GI' : 'SS';
                        $is_sel_fg = ((int)$out_product_id === (int)$fp['product_id']) ? 'active' : '';
                ?>
                    <button type="button" class="pf-preset-btn pf-fg-item <?php echo $is_sel_fg; ?>"
                        data-fg-mat="<?php echo $fmat; ?>"
                        onclick='applyFgProductPreset(<?php echo json_encode($fp); ?>, this)'>
                        <?php echo htmlspecialchars($fname); ?>
                    </button>
                <?php } } ?>
            </div>
        </div>

        <!-- 1. Client Order, Date & Shift -->
        <div class="pf-sec">
            <div class="pf-sec-title">
                <span>1. Plan Source, Linked Customer Orders, Date &amp; Priority</span>
                <select id="form_plan_source" class="form-control" style="width:185px; height:26px !important; font-size:11px !important; padding:2px 6px !important;" onchange="toggleLinkedOrdersBox();">
                    <option value="Customer Order" <?php if ($plan_source !== 'Make-to-Stock') echo 'selected'; ?>>Customer Order Linked</option>
                    <option value="Make-to-Stock" <?php if ($plan_source === 'Make-to-Stock') echo 'selected'; ?>>Make-to-Stock (No Order)</option>
                </select>
            </div>
            <?php $hidden_cnt = isset($hidden_planned_count) ? intval($hidden_planned_count) : 0; ?>
            <div id="pf_linked_orders_box" style="margin-bottom:10px; padding:8px 10px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:6px; <?php if ($plan_source === 'Make-to-Stock') echo 'display:none;'; ?>">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:5px;">
                    <span style="font-size:10.5px; font-weight:700; color:var(--erp-cyan);">
                        Unplanned Customer Orders Available to Link (Already-planned orders are hidden automatically):
                    </span>
                    <?php if ($hidden_cnt > 0) { ?>
                        <span style="font-size:10px; font-weight:700; color:var(--erp-green); background:rgba(34,197,94,0.14); padding:2px 7px; border-radius:999px;">
                            ✓ <?php echo $hidden_cnt; ?> already-planned order(s) hidden
                        </span>
                    <?php } ?>
                </div>
                <?php if (empty($pend_ord_list)) { ?>
                    <div style="font-size:11px; color:var(--erp-text-muted); padding:4px 0;">
                        All pending customer orders are already linked to active production plans (no unplanned orders pending).
                    </div>
                <?php } else { ?>
                <div style="max-height:105px; overflow-y:auto; display:grid; grid-template-columns:repeat(2, minmax(220px, 1fr)); gap:5px;">
                    <?php foreach ($pend_ord_list as $po_line) {
                        $did_i = intval($po_line['details_id']);
                        $chk_o = in_array($did_i, $linked_dids) ? 'checked' : '';
                        $unp_k = isset($po_line['unplanned_qty']) && floatval($po_line['unplanned_qty']) > 0 ? floatval($po_line['unplanned_qty']) : floatval($po_line['pending_qty']);
                    ?>
                        <label style="display:flex; align-items:center; gap:6px; margin:0 !important; padding:4px 7px; background:var(--erp-surface); border:1px solid var(--erp-border); border-radius:5px; cursor:pointer; font-size:11px !important;">
                            <input type="checkbox" class="pf-ord-cb" value="<?php echo $did_i; ?>"
                                   data-qty="<?php echo $unp_k; ?>"
                                   data-pid="<?php echo intval($po_line['product_id']); ?>"
                                   data-gid="<?php echo intval($po_line['product_grade']); ?>"
                                   <?php echo $chk_o; ?> style="margin:0;">
                            <span>
                                <b style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($po_line['customer_po']); ?></b>
                                <?php echo htmlspecialchars(' — ' . $po_line['customer_name'] . ' | ' . $po_line['product_name'] . ($po_line['grade_name'] ? ' (' . $po_line['grade_name'] . ')' : '') . ' • ' . number_format($unp_k, 0) . ' Kg'); ?>
                            </span>
                        </label>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>
            <div class="form-row">
                <div class="col-md-3 mb-2">
                    <label style="display:flex; justify-content:space-between; align-items:center;">
                        <span>Client / Customer</span>
                        <a href="<?php echo base_url() . 'index.php/Welcome/home?Customer/add'; ?>" target="_blank" style="font-size:10px; color: var(--erp-cyan-bright) !important; font-weight:600; text-decoration:none;">+ Add New</a>
                    </label>
                    <select class="form-control" id="form_customer_id">
                        <option value="0" data-name="">-- Select Customer (Stock / General) --</option>
                        <?php if (!empty($customer)) { foreach ($customer as $c) {
                            $sel = ((int)$customer_id === (int)$c['id'] || ($customer_id == '' && $customer_name !== '' && $customer_name === $c['name'])) ? 'selected' : '';
                            $disp = $c['name'] . (!empty($c['city']) ? ' (' . $c['city'] . ')' : '');
                        ?>
                            <option value="<?php echo (int)$c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" <?php echo $sel; ?>>
                                <?php echo htmlspecialchars($disp); ?>
                            </option>
                        <?php } } ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Client PO / Ref</label>
                    <input type="text" class="form-control" id="form_order_ref" list="form_po_ref_list" placeholder="e.g. Dec-01" value="<?php echo htmlspecialchars($order_ref); ?>">
                    <datalist id="form_po_ref_list"></datalist>
                </div>
                <script>
                (function(){
                    var cPoMap = <?php echo json_encode(isset($customer_pos_map) && is_array($customer_pos_map) ? $customer_pos_map : new stdClass()); ?>;
                    function syncClientPos(autoFill) {
                        var cid = String($('#form_customer_id').val() || '0');
                        var list = cPoMap[cid] || [];
                        var dl = document.getElementById('form_po_ref_list');
                        if (dl) {
                            dl.innerHTML = '';
                            list.forEach(function(po){
                                var o = document.createElement('option');
                                o.value = po;
                                dl.appendChild(o);
                            });
                        }
                        if (autoFill && list.length > 0) {
                            $('#form_order_ref').val(list[0]);
                        }
                    }
                    $('#form_customer_id').off('change.poSync').on('change.poSync', function(){ syncClientPos(true); });
                    syncClientPos(false);
                })();
                </script>
                <div class="col-md-3 mb-2">
                    <label>Start Date &amp; Time *</label>
                    <input type="datetime-local" class="form-control" id="form_start_date_time" value="<?php echo htmlspecialchars($start_date_time); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Delivery Due Date</label>
                    <input type="date" class="form-control" id="form_due_date" value="<?php echo htmlspecialchars($due_date); ?>">
                </div>
                <div class="col-md-1 mb-2">
                    <label>Shift</label>
                    <select class="form-control" id="form_plan_shift">
                        <option value="Both" <?php if ($plan_shift === 'Both') echo 'selected'; ?>>A+B</option>
                        <option value="A" <?php if ($plan_shift === 'A') echo 'selected'; ?>>A</option>
                        <option value="B" <?php if ($plan_shift === 'B') echo 'selected'; ?>>B</option>
                    </select>
                </div>
                <div class="col-md-1 mb-2">
                    <label>Priority</label>
                    <select class="form-control" id="form_priority">
                        <option value="Urgent" <?php if ($priority === 'Urgent') echo 'selected'; ?>>Urgent</option>
                        <option value="High" <?php if ($priority === 'High') echo 'selected'; ?>>High</option>
                        <option value="Normal" <?php if ($priority === 'Normal') echo 'selected'; ?>>Normal</option>
                        <option value="Low" <?php if ($priority === 'Low') echo 'selected'; ?>>Low</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- 2. Finished Rope / Strand Specification -->
        <div class="pf-sec">
            <div class="pf-sec-title"><span>2. Strand / Rope Specification (Operation, Size, Construction &amp; Grade)</span></div>
            <div class="form-row">
                <div class="col-md-2 mb-2">
                    <label>Type *</label>
                    <select class="form-control" id="form_item_category" onchange="onCategoryOrSpecChange();">
                        <option value="Strand" <?php if ($item_category === 'Strand') echo 'selected'; ?>>Strand</option>
                        <option value="Rope" <?php if ($item_category === 'Rope') echo 'selected'; ?>>Rope</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Operation *</label>
                    <select class="form-control" id="form_operation" onchange="buildSpecLabel();">
                        <option value="Finish" <?php if ($operation === 'Finish') echo 'selected'; ?>>Finish</option>
                        <option value="Outer Core" <?php if ($operation === 'Outer Core') echo 'selected'; ?>>Outer Core</option>
                        <option value="Center Core" <?php if ($operation === 'Center Core') echo 'selected'; ?>>Center Core</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Size (mm) *</label>
                    <input type="number" step="0.01" class="form-control" id="form_out_size" placeholder="1.50" value="<?php echo htmlspecialchars($size); ?>" oninput="calculateMinMaxSizes(); buildSpecLabel();">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Construction *</label>
                    <input type="text" class="form-control" id="form_construction" list="pf_const_list" placeholder="1x19 / 3x9 / 7x7" value="<?php echo htmlspecialchars($construction); ?>" oninput="autoCalcWireCount(); buildSpecLabel();">
                    <datalist id="pf_const_list">
                        <option value="1+6"></option>
                        <option value="3x9"></option>
                        <option value="1x19"></option>
                        <option value="7x7"></option>
                        <option value="7x19"></option>
                        <option value="6x7"></option>
                    </datalist>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Material / Grade *</label>
                    <?php
                    $pf_ss_grades = array();
                    $pf_gi_grades = array();
                    if (!empty($grade) && is_array($grade)) {
                        foreach ($grade as $gr) {
                            $gn = trim((string)$gr['name']);
                            if ($gn === '') continue;
                            $up = strtoupper($gn);
                            if (strpos($up, 'G3') === 0 || strpos($up, 'SS') !== false) {
                                $pf_ss_grades[] = $gr;
                            } else {
                                $pf_gi_grades[] = $gr;
                            }
                        }
                    }
                    ?>
                    <select class="form-control" id="form_material_grade" onchange="onMatGradeChange();">
                        <?php if (!empty($pf_ss_grades)) { ?>
                        <optgroup label="Stainless Steel (SS)">
                            <?php foreach ($pf_ss_grades as $sg) {
                                $val_s = 'SS ' . trim($sg['name']);
                                $is_s = ($material_grade === $val_s || (intval($grade_id) > 0 && intval($grade_id) === intval($sg['id'])) || ($material_grade === 'SS' && strtoupper(trim($sg['name'])) === 'G304'));
                            ?>
                                <option value="<?php echo htmlspecialchars($val_s); ?>" data-grade-id="<?php echo intval($sg['id']); ?>" <?php if ($is_s) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($val_s); ?>
                                </option>
                            <?php } ?>
                        </optgroup>
                        <?php } ?>
                        <?php if (!empty($pf_gi_grades)) { ?>
                        <optgroup label="Galvanized Iron (GI)">
                            <?php foreach ($pf_gi_grades as $gg) {
                                $val_g = 'GI ' . trim($gg['name']);
                                $is_g = ($material_grade === $val_g || (intval($grade_id) > 0 && intval($grade_id) === intval($gg['id'])));
                            ?>
                                <option value="<?php echo htmlspecialchars($val_g); ?>" data-grade-id="<?php echo intval($gg['id']); ?>" <?php if ($is_g) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($val_g); ?>
                                </option>
                            <?php } ?>
                        </optgroup>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="display:flex; justify-content:space-between; align-items:center;">
                        <span>Input Wire (RM) *</span>
                        <a href="<?php echo base_url() . 'index.php/Welcome/home?Product/add'; ?>" target="_blank" style="font-size:9.5px; color: var(--erp-cyan-bright) !important; text-decoration:none;">+ RM</a>
                    </label>
                    <select class="form-control" id="ingoods_" onchange="onRmWireSelect();">
                        <option value="0" data-name="" data-size="">-- Select Graded RM Wire --</option>
                        <?php foreach ($rm_list as $rp) {
                            $rm_sel = ((int)$in_product_id === (int)$rp['product_id'] || ($in_product_id == '' && $input_wire_dia !== '' && $input_wire_dia === $rp['name'])) ? 'selected' : '';
                            $st_kg = isset($rp['store_stock_kg']) ? floatval($rp['store_stock_kg']) : 0;
                            $wip_kg = isset($rp['wip_stock_kg']) ? floatval($rp['wip_stock_kg']) : 0;
                            $stk_hint = ($st_kg > 0 || $wip_kg > 0)
                                ? ' [Store: ' . number_format($st_kg, 0) . ' | WIP: ' . number_format($wip_kg, 0) . ' Kg]'
                                : '';
                        ?>
                            <option value="<?php echo (int)$rp['product_id']; ?>"
                                    data-name="<?php echo htmlspecialchars($rp['name']); ?>"
                                    data-size="<?php echo htmlspecialchars($rp['size']); ?>"
                                    <?php echo $rm_sel; ?>>
                                <?php echo htmlspecialchars($rp['name'] . $stk_hint); ?>
                            </option>
                        <?php } ?>
                    </select>
                    <input type="hidden" id="form_input_wire_dia" value="<?php echo htmlspecialchars($input_wire_dia); ?>">
                </div>

                <div class="col-md-4 mb-2">
                    <label>Job Spec Title (FG Product) *</label>
                    <input type="text" class="form-control" id="form_spec_label" placeholder="e.g. 1.50 mm Strand (1x19) SS" value="<?php echo htmlspecialchars($spec_label); ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label>FG Product (From Product Master)</label>
                    <select class="form-control" id="outgoods_" onchange="onFgDropdownChange();">
                        <option value="0">-- Select FG Product --</option>
                        <?php foreach ($fg_list as $fp) { ?>
                            <option value="<?php echo (int)$fp['product_id']; ?>"
                                    data-name="<?php echo htmlspecialchars($fp['name']); ?>"
                                    data-size="<?php echo htmlspecialchars($fp['size']); ?>"
                                    <?php if ((int)$out_product_id === (int)$fp['product_id']) echo 'selected'; ?>>
                                <?php echo htmlspecialchars($fp['name']); ?>
                            </option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Tol. (&plusmn; mm)</label>
                    <input type="number" step="0.01" class="form-control" id="form_tolerance" placeholder="0.05" value="<?php echo htmlspecialchars($tolerance); ?>" oninput="calculateMinMaxSizes();">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Min – Max Dia</label>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px;">
                        <input type="text" class="form-control" id="form_min_size" readonly value="<?php echo htmlspecialchars($min_size); ?>">
                        <input type="text" class="form-control" id="form_max_size" readonly value="<?php echo htmlspecialchars($max_size); ?>">
                    </div>
                </div>
                <div class="col-md-1 mb-2">
                    <label>Wires</label>
                    <input type="number" class="form-control" id="form_wire_count" placeholder="19" value="<?php echo htmlspecialchars($wire_count); ?>">
                </div>
                <input type="hidden" id="form_grade_id" value="<?php echo htmlspecialchars($grade_id ?: 0); ?>">
            </div>

            <!-- PRODUCT DESIGN BOM BLUEPRINT (Auto-loaded from Product Design Master on product select) -->
            <div id="pf_design_bom_box" style="display:none; margin-top:10px; padding:10px 12px; border-radius:8px; background:var(--erp-surface-2); border:1px solid rgba(16,185,129,0.45);">
                <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:6px; margin-bottom:7px; padding-bottom:6px; border-bottom:1px dashed var(--erp-border);">
                    <div id="pf_design_hdr" style="font-size:11.5px; font-weight:800; color:var(--erp-green);"></div>
                    <a id="pf_design_link" href="#" target="_blank" style="font-size:11px; font-weight:700; color:var(--erp-cyan); text-decoration:none;">🌳 Open Full 3-Stage Tree &rarr;</a>
                </div>
                <div id="pf_design_stages" style="margin-bottom:7px; font-size:11px;"></div>
                <div id="pf_design_rm_tbl" style="overflow-x:auto;"></div>
            </div>
        </div>

        <!-- 3. Machine Speed, Pitch, Capacity & Quantity Calculator -->
        <div class="pf-sec">
            <div class="pf-sec-title">
                <span>3. Speed, Pitch, Capacity &amp; Order Quantity Calculator</span>
                <span style="font-size:10px; color: var(--erp-cyan); text-transform:none;">Line Speed = (RPM &times; Pitch)/1000 &bull; Capacity = Line Speed &times; 60 &bull; Kgs = (WT/Mtr &times; Mtrs)/1000</span>
            </div>
            <div class="form-row">
                <div class="col-md-2 mb-2">
                    <label>WT / Mtr (g/m)</label>
                    <input type="number" step="0.01" class="form-control" id="form_wt_mt" placeholder="e.g. 11.2" value="<?php echo htmlspecialchars($wt_mt); ?>" oninput="recalcRopePhysics('wt');">
                </div>
                <div class="col-md-2 mb-2">
                    <label>M/C Speed (RPM)</label>
                    <input type="number" step="any" class="form-control" id="form_mc_speed" placeholder="e.g. 1200" value="<?php echo htmlspecialchars($mc_speed); ?>" oninput="recalcRopePhysics('rpm');">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Pitch / Lay (mm)</label>
                    <input type="number" step="0.1" class="form-control" id="form_pitch" placeholder="e.g. 16" value="<?php echo htmlspecialchars($pitch); ?>" oninput="recalcRopePhysics('pitch');">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Line Speed (m/min)</label>
                    <input type="number" step="0.01" class="form-control" id="form_line_speed" readonly placeholder="Auto" value="<?php echo htmlspecialchars($line_speed); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label>M/C Capacity (m/hr)</label>
                    <input type="number" step="0.1" class="form-control" id="form_mc_capacity" readonly placeholder="Auto" value="<?php echo htmlspecialchars($mc_capacity); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Target 100% (m/shift)</label>
                    <input type="number" step="1" class="form-control" id="form_shift_target_100" readonly placeholder="Auto (11.5h)" value="<?php echo htmlspecialchars($shift_target_100); ?>">
                </div>

                <div class="col-md-2 mb-2">
                    <label>Shift Hours</label>
                    <input type="number" step="0.5" class="form-control" id="form_shift_hours" value="<?php echo htmlspecialchars($shift_hours ?: '11.5'); ?>" oninput="recalcRopePhysics('shift');">
                </div>
                <div class="col-md-3 mb-2">
                    <label>Qty in Meter (Mtrs)</label>
                    <input type="number" step="any" class="form-control" id="form_target_mtrs" placeholder="Enter Mtrs -> Auto Kgs" value="<?php echo htmlspecialchars($target_mtrs); ?>" oninput="recalcRopePhysics('mtrs');">
                </div>
                <div class="col-md-3 mb-2">
                    <label>Qty in Kgs (Kg) *</label>
                    <input type="number" step="any" class="form-control" id="form_target_qty" placeholder="Enter Kgs -> Auto Mtrs" value="<?php echo htmlspecialchars($target_qty); ?>" oninput="recalcRopePhysics('kgs');">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Output Speed (Kg/Hr)</label>
                    <input type="number" step="0.01" class="form-control" id="form_target_speed" placeholder="Auto / Manual" value="<?php echo htmlspecialchars($target_speed); ?>" oninput="recalcPlanSummary();">
                </div>
                <div class="col-md-2 mb-2">
                    <label>Status</label>
                    <select class="form-control" id="form_status">
                        <option value="Planned" <?php if ($status === 'Planned') echo 'selected'; ?>>Planned</option>
                        <option value="Running" <?php if ($status === 'Running') echo 'selected'; ?>>Running</option>
                        <option value="QC Pending" <?php if ($status === 'QC Pending') echo 'selected'; ?>>QC Pending</option>
                        <option value="On Hold" <?php if ($status === 'On Hold') echo 'selected'; ?>>On Hold</option>
                        <option value="Completed" <?php if ($status === 'Completed') echo 'selected'; ?>>Completed</option>
                        <option value="Cancelled" <?php if ($status === 'Cancelled') echo 'selected'; ?>>Cancelled</option>
                    </select>
                </div>
            </div>

            <div class="pf-calc-strip">
                <div><span style="color: var(--erp-text-muted);">Est. Raw Wire (+3% scrap):</span> <strong style="color: var(--erp-amber);" id="pf_est_rm">0.00 Kg</strong></div>
                <div><span style="color: var(--erp-text-muted);">Est. Shifts (100%):</span> <strong style="color: var(--erp-purple);" id="pf_est_shifts">-</strong></div>
                <div><span style="color: var(--erp-text-muted);">Est. Machine Run Time:</span> <strong style="color: var(--erp-cyan-bright);" id="pf_est_hrs">0.0 Hrs</strong></div>
            </div>
        </div>

        <!-- 4. Assign Stranding / Closing Machines (Optional — can be assigned later after planning) -->
        <details class="pf-sec" <?php echo !empty($selected_mcs) ? 'open' : ''; ?>>
            <summary class="pf-sec-title" style="cursor:pointer;list-style:none;">
                <span>4. Assign Machine(s) <small style="font-weight:600;color:var(--erp-text-muted);text-transform:none;">(Optional — assign later after planning)</small></span>
                <span style="font-size:10.5px;color:var(--erp-accent-text);text-transform:none;"><?php echo !empty($selected_mcs) ? (count($selected_mcs) . ' selected') : 'Click to expand &#9662;'; ?></span>
            </summary>
            <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; margin-bottom:8px;">
                <span style="font-size:10px; color: var(--erp-text-muted);">Machine Stage:</span>
                <select class="form-control" id="form_process_stage" style="width:160px; height:26px !important; font-size:11px !important;" onchange="highlightMatchingMachines();">
                    <option value="Stranding" <?php if ($process_stage === 'Stranding') echo 'selected'; ?>>Stranding (165/6, 165/12)</option>
                    <option value="Rope Closing" <?php if ($process_stage === 'Rope Closing') echo 'selected'; ?>>Rope Closing (250/6)</option>
                </select>
            </div>
            <div class="pf-mc-grid" id="pf_mc_grid">
                <?php foreach ($machines as $mac) {
                    $chk = in_array($mac['mc_id'], $selected_mcs) ? 'checked' : '';
                ?>
                    <label class="pf-mc-chip" data-stage="<?php echo htmlspecialchars($mac['process_stage']); ?>">
                        <input type="checkbox" class="pf-mc-cb" value="<?php echo $mac['mc_id']; ?>" <?php echo $chk; ?> onchange="recalcPlanSummary();">
                        <div>
                            <div style="font-weight:700; color: var(--erp-text-strong);"><?php echo htmlspecialchars($mac['mname']); ?></div>
                            <div style="font-size:9.5px; color: var(--erp-text-muted);">
                                <?php echo htmlspecialchars($mac['process_stage']); ?>
                                <?php if (!empty($mac['no_of_bobbins'])) echo ' &bull; ' . (int)$mac['no_of_bobbins'] . 'B (' . htmlspecialchars($mac['payoff_bobbin_size']) . ')'; ?>
                            </div>
                        </div>
                    </label>
                <?php } ?>
            </div>
        </details>

        <!-- 5. QC & Packing -->
        <div class="pf-sec" style="margin-bottom:0;">
            <div class="pf-sec-title"><span>5. QC Specifications (TTM) &amp; Packing</span></div>
            <div class="form-row">
                <div class="col-md-2 mb-2">
                    <label>Lay Direction</label>
                    <select class="form-control" id="form_lay_direction">
                        <option value="RH (Z)" <?php if ($lay_direction === 'RH (Z)') echo 'selected'; ?>>RH (Z - Regular)</option>
                        <option value="LH (S)" <?php if ($lay_direction === 'LH (S)') echo 'selected'; ?>>LH (S - Left)</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label>Min Breaking Load</label>
                    <input type="text" class="form-control" id="form_breaking_load_req" placeholder="e.g. 1.80 kN" value="<?php echo htmlspecialchars($breaking_load_req); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label>UTS / Tensile</label>
                    <input type="text" class="form-control" id="form_uts_req" placeholder="e.g. 1570 N/mm2" value="<?php echo htmlspecialchars($uts_req); ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label>Packing Type</label>
                    <select class="form-control" id="form_spool_coil">
                        <option value="Wooden Reel" <?php if ($spool_coil === 'Wooden Reel') echo 'selected'; ?>>Wooden Reel</option>
                        <option value="Plastic Spool" <?php if ($spool_coil === 'Plastic Spool') echo 'selected'; ?>>Plastic Spool</option>
                        <option value="Coil" <?php if ($spool_coil === 'Coil') echo 'selected'; ?>>Coil</option>
                        <option value="Master Drum" <?php if ($spool_coil === 'Master Drum') echo 'selected'; ?>>Master Drum</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label>Packing Length / Weight</label>
                    <input type="text" class="form-control" id="form_spool_length" placeholder="e.g. 1000 Mtr / Reel" value="<?php echo htmlspecialchars($spool_length); ?>">
                </div>
                <div class="col-md-12 mb-1">
                    <label>Operator / QC Instructions</label>
                    <textarea class="form-control" id="form_other_demand" rows="2" placeholder="Pre-forming, lubrication, spool tag marking notes..."><?php echo htmlspecialchars($other_demand); ?></textarea>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="modal-footer" style="background-color: var(--erp-surface-3) !important; border-top: 1px solid var(--erp-border) !important; padding: 10px 16px;">
    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
    <button type="button" class="btn btn-sm px-4 font-weight-bold" id="btn_save_plan" style="background:#e37209; color:#ffffff; border:none;">
        <?php echo $is_edit ? 'Update Job Plan' : 'Save Job Plan'; ?>
    </button>
</div>

<script>
    function filterFgPresets(mat, btn) {
        $(btn).siblings('button').removeClass('active');
        $(btn).addClass('active');
        $('#pf_fg_presets_wrap .pf-fg-item').each(function() {
            if (mat === 'ALL' || $(this).attr('data-fg-mat') === mat) $(this).show();
            else $(this).hide();
        });
    }

    function autoSelectMatchingRmWire(matGrade, targetDia) {
        var mg = (matGrade || $('#form_material_grade').val() || 'SS G304').toUpperCase().trim();
        var prefix = (mg.indexOf('GI') === 0) ? 'GI' : 'SS';
        var parts = mg.split(/\s+/);
        var gradeCode = parts.length > 1 ? parts[1] : (prefix === 'SS' ? 'G304' : '38B');

        var exactMatch = '0';
        var fallbackMatch = '0';
        $('#ingoods_ option').each(function() {
            var nm = ($(this).attr('data-name') || '').toUpperCase().trim();
            var sz = ($(this).attr('data-size') || '').trim();
            if (!nm) return;
            var diaOk = (!targetDia || sz === targetDia || nm.indexOf(targetDia) !== -1);
            if (nm.indexOf(prefix) === 0 && diaOk) {
                if (fallbackMatch === '0') fallbackMatch = $(this).val();
                if (gradeCode && nm.indexOf(gradeCode) !== -1) {
                    exactMatch = $(this).val();
                    return false;
                }
            }
        });
        var pick = (exactMatch !== '0') ? exactMatch : fallbackMatch;
        if (pick !== '0') {
            $('#ingoods_').val(pick);
            var opt = $('#ingoods_ option:selected');
            $('#form_input_wire_dia').val(opt.attr('data-name') || '');
        }
    }

    var pfGradeIdMap = <?php
        $gmap = array();
        if (!empty($grade)) {
            foreach ($grade as $gr) {
                $gmap[strtoupper(trim($gr['name']))] = (int)$gr['id'];
            }
        }
        echo json_encode($gmap);
    ?>;

    function syncGradeIdFromMat(matVal) {
        var m = (matVal || '').toUpperCase().trim();
        var parts = m.split(/\s+/);
        var code = parts.length > 1 ? parts[1] : m;
        if (pfGradeIdMap[code]) {
            $('#form_grade_id').val(pfGradeIdMap[code]);
        } else {
            $('#form_grade_id').val(0);
        }
    }

    function onMatGradeChange() {
        var mg = $('#form_material_grade').val() || 'SS G304';
        syncGradeIdFromMat(mg);
        var curOpt = $('#ingoods_ option:selected');
        var curDia = curOpt.attr('data-size') || '';
        if (curDia) {
            autoSelectMatchingRmWire(mg, curDia);
        }
        buildSpecLabel();
        fetchPlanDesignAndOpenPlan();
    }

    function onRmWireSelect() {
        var opt = $('#ingoods_ option:selected');
        var rmName = (opt.attr('data-name') || '').trim();
        $('#form_input_wire_dia').val(rmName);
        if (rmName) {
            var up = rmName.toUpperCase();
            var matchedMat = '';
            var gKeys = Object.keys(pfGradeIdMap);
            for (var i = 0; i < gKeys.length; i++) {
                var code = gKeys[i];
                if (code && up.indexOf(code) !== -1) {
                    var pref = (up.indexOf('GI') === 0) ? 'GI ' : 'SS ';
                    if ($('#form_material_grade option[value="' + pref + code + '"]').length) {
                        matchedMat = pref + code;
                        break;
                    }
                }
            }
            if (!matchedMat) {
                matchedMat = (up.indexOf('GI') === 0)
                    ? ($('#form_material_grade optgroup[label*="GI"] option:first').val() || '')
                    : ($('#form_material_grade optgroup[label*="SS"] option:first').val() || '');
            }
            if (matchedMat) {
                $('#form_material_grade').val(matchedMat);
                syncGradeIdFromMat(matchedMat);
                buildSpecLabel();
            }
        }
    }

    function onFgDropdownChange() {
        var opt = $('#outgoods_ option:selected');
        var pid = opt.val();
        if (!pid || pid === '0') return;
        applyFgProductPreset({
            product_id: pid,
            name: opt.attr('data-name') || opt.text(),
            size: opt.attr('data-size') || ''
        }, null);
    }

    function applyFgProductPreset(fp, btn) {
        if (btn) {
            $('#pf_fg_presets_wrap .pf-fg-item').removeClass('active');
            $(btn).addClass('active');
        }
        var name = (fp.name || '').trim();
        $('#outgoods_').val(fp.product_id || 0);
        $('#form_spec_label').val(name);

        // Parse Category (Rope vs Strand)
        var isRope = /rope/i.test(name);
        $('#form_item_category').val(isRope ? 'Rope' : 'Strand');
        $('#form_operation').val('Finish');
        $('#form_process_stage').val(isRope ? 'Rope Closing' : 'Stranding');

        // Parse Material (GI vs SS)
        var isGi = /\bGI\b/i.test(name);
        var mat = isGi ? 'GI' : 'SS';
        if (isGi) {
            var curM = $('#form_material_grade').val() || '';
            if (curM.indexOf('GI') !== 0) $('#form_material_grade').val('GI 38B');
        } else {
            $('#form_material_grade').val('SS G304');
        }
        syncGradeIdFromMat($('#form_material_grade').val());

        // Parse Dia (mm)
        var dia = (fp.size || '').trim();
        if (!dia) {
            var dm = name.match(/(\d+(?:\.\d+)?)\s*mm/i);
            if (dm) dia = dm[1];
        }
        $('#form_out_size').val(dia);

        // Parse Construction e.g. (3x9), (1x19), (7x7)
        var conMatch = name.match(/\(([^)]+)\)/);
        var con = conMatch ? conMatch[1].replace(/\*/g, 'x').trim() : '';
        $('#form_construction').val(con);
        autoCalcWireCount();

        // Standard factory defaults for WT/Mtr, Pitch & recommended RM input wire
        var defaultsByDia = {
            '1.20': { wt: '7.5',  pitch: '14', rm: '0.30' },
            '1.50': { wt: '11.2', pitch: '16', rm: '0.30' },
            '2.00': { wt: '19.8', pitch: '20', rm: '0.40' },
            '2.50': { wt: '31.0', pitch: '24', rm: '0.50' },
            '3.00': { wt: '36.5', pitch: '22', rm: '0.35' },
            '3.10': { wt: '39.0', pitch: '23', rm: '0.35' }
        };
        var dKey = dia ? parseFloat(dia).toFixed(2) : '';
        var def = defaultsByDia[dKey];
        if (def) {
            $('#form_wt_mt').val(def.wt);
            $('#form_pitch').val(def.pitch);
            autoSelectMatchingRmWire($('#form_material_grade').val(), def.rm);
        }

        onCategoryOrSpecChange();
        calculateMinMaxSizes();
        $('#form_spec_label').val(name);
        recalcRopePhysics('preset');
        fetchPlanDesignAndOpenPlan();
    }

    var pfLoadedDesign = null;
    var pfLoadedOpenPlan = null;

    function fetchPlanDesignAndOpenPlan() {
        var pid = parseInt($('#outgoods_').val(), 10) || 0;
        var gid = parseInt($('#form_grade_id').val(), 10) || 0;
        var mg  = $('#form_material_grade').val() || '';
        var curPlanId = parseInt($('#form_plan_id').val(), 10) || 0;
        if (!pid) {
            $('#pf_design_bom_box').hide();
            $('#pf_open_merge_box').hide();
            $('#form_merge_plan_id').val('0');
            return;
        }

        jQuery.post("<?php echo base_url() . 'index.php/Production/check_open_plan_and_design'; ?>", {
            out_product_id: pid,
            grade_id: gid,
            material_grade: mg,
            exclude_plan_id: curPlanId
        }, function(resp) {
            if (!resp) return;

            // 1. Handle Open / Running Plan Merge Detection (only when creating a NEW plan)
            pfLoadedOpenPlan = resp.open_plan || null;
            if (!curPlanId && pfLoadedOpenPlan && pfLoadedOpenPlan.plan_id) {
                $('#pf_open_merge_box').show();
                $('#pf_merge_chk').prop('checked', true);
                $('#form_merge_plan_id').val(pfLoadedOpenPlan.plan_id);
                updateMergeBannerText();
            } else {
                $('#pf_open_merge_box').hide();
                $('#form_merge_plan_id').val('0');
                $('#btn_save_plan').text(curPlanId ? 'Update Job Plan' : 'Save Job Plan');
            }

            // 2. Handle Product Design BOM Display & Auto-Fill
            pfLoadedDesign = resp.design || null;
            if (pfLoadedDesign && pfLoadedDesign.design) {
                var dh = pfLoadedDesign.design;
                $('#form_design_id').val(dh.id);
                // Auto-fill exact engineering WT/Mtr, Pitch, Wire Count from Product Design if creating new or blank
                if (!curPlanId || !parseFloat($('#form_wt_mt').val())) {
                    if (parseFloat(dh.calc_wt_per_mtr_gm) > 0) $('#form_wt_mt').val(parseFloat(dh.calc_wt_per_mtr_gm).toFixed(2));
                }
                if (!curPlanId || !parseFloat($('#form_pitch').val())) {
                    if (parseFloat(dh.lay_length_mm) > 0) $('#form_pitch').val(parseFloat(dh.lay_length_mm).toFixed(1));
                }
                if (parseInt(dh.total_wires, 10) > 0) {
                    $('#form_wire_count').val(dh.total_wires);
                }
                if (pfLoadedDesign.primary_rm_id && $('#ingoods_ option[value="' + pfLoadedDesign.primary_rm_id + '"]').length) {
                    $('#ingoods_').val(pfLoadedDesign.primary_rm_id);
                    $('#form_input_wire_dia').val($('#ingoods_ option:selected').attr('data-name') || '');
                }
                renderDesignBomInPlan();
                recalcRopePhysics('wt');
            } else {
                $('#form_design_id').val('0');
                $('#pf_design_bom_box').hide();
            }
        }, 'json');
    }

    function toggleMergeCheckbox() {
        var curPlanId = parseInt($('#form_plan_id').val(), 10) || 0;
        if ($('#pf_merge_chk').is(':checked') && pfLoadedOpenPlan) {
            $('#form_merge_plan_id').val(pfLoadedOpenPlan.plan_id);
        } else {
            $('#form_merge_plan_id').val('0');
        }
        updateMergeBannerText();
    }

    function updateMergeBannerText() {
        if (!pfLoadedOpenPlan) return;
        var curTgt = parseFloat(pfLoadedOpenPlan.target_qty) || 0;
        var curDon = parseFloat(pfLoadedOpenPlan.produced_qty) || 0;
        var addQty = parseFloat($('#form_target_qty').val()) || 0;
        var newTot = curTgt + addQty;
        var pcode  = pfLoadedOpenPlan.plan_code || ('P' + pfLoadedOpenPlan.plan_id);

        $('#pf_open_merge_meta').html(
            'Plan <b>' + pcode + '</b> [<b>' + pfLoadedOpenPlan.status + '</b>] — Current Target: <b>' + curTgt.toFixed(1) + ' Kg</b>, Produced: <b>' + curDon.toFixed(1) + ' Kg</b>' +
            (pfLoadedOpenPlan.customer_name ? (' • Client: ' + pfLoadedOpenPlan.customer_name) : '') +
            '<br>Merging adds <b>+' + addQty.toFixed(1) + ' Kg</b> &rarr; New Combined Target: <b style="color:var(--erp-green);">' + newTot.toFixed(1) + ' Kg</b>'
        );
        $('#pf_merge_chk_lbl').text('Merge into ' + pcode + ' (+' + addQty.toFixed(0) + ' Kg)');
        if ($('#pf_merge_chk').is(':checked')) {
            $('#btn_save_plan').text('Merge +' + addQty.toFixed(0) + ' Kg into ' + pcode);
        } else {
            $('#btn_save_plan').text('Create Separate New Plan');
        }
    }

    function renderDesignBomInPlan() {
        if (!pfLoadedDesign || !pfLoadedDesign.design) {
            $('#pf_design_bom_box').hide();
            return;
        }
        var dh = pfLoadedDesign.design;
        var qtyKg = parseFloat($('#form_target_qty').val()) || 0;
        var scrap = parseFloat(dh.scrap_allowance_pct) || 2.0;
        var mult  = 1 + (scrap / 100);

        $('#pf_design_hdr').html(
            '🌳 Product Design Blueprint: <b>' + dh.design_code + '</b> (Stage ' + dh.stage_no + ' • ' + dh.construction + ' • ' + dh.total_wires + ' wires • ' + parseFloat(dh.calc_wt_per_mtr_gm).toFixed(2) + ' gm/m • M/C: ' + (dh.recommended_machine_type || '-') + ')'
        );
        $('#pf_design_link').attr('href', "<?php echo base_url() . 'index.php/Welcome/home?Productdesign/view/'; ?>" + dh.id);

        // Show Stage-1 / Stage-2 intermediate strands if present
        var subs = pfLoadedDesign.sub_stages || [];
        if (subs.length > 0) {
            var sHtml = '<div style="font-weight:700; color:var(--erp-accent-text); margin-bottom:3px;">Intermediate Sub-Strands Needed (Stage 1 / Stage 2):</div><div style="display:flex; flex-wrap:wrap; gap:5px;">';
            var dTotWt = parseFloat(dh.calc_wt_per_mtr_gm) || 1;
            subs.forEach(function(ss) {
                var share = (parseFloat(ss.wt_per_mtr_gm) || 0) / dTotWt;
                var reqS  = qtyKg * share * mult;
                sHtml += '<span style="padding:3px 8px; border-radius:5px; background:var(--erp-surface); border:1px solid var(--erp-border); font-size:10.5px;">' +
                         '<b>[S' + ss.stage_no + '] ' + ss.design_code + '</b> ' + ss.design_name + ' (' + ss.qty_per_unit + 'x)' +
                         (qtyKg > 0 ? (' &rarr; <b style="color:var(--erp-cyan);">' + reqS.toFixed(1) + ' Kg</b>') : '') + '</span>';
            });
            sHtml += '</div>';
            $('#pf_design_stages').html(sHtml).show();
        } else {
            $('#pf_design_stages').hide();
        }

        // Show Exploded Base RM Single Wires Table
        var rms = pfLoadedDesign.rm_breakdown || [];
        var tHtml = '<table style="width:100%; border-collapse:collapse; font-size:11px;">' +
                    '<thead><tr style="background:var(--erp-surface-3);">' +
                    '<th style="padding:4px 6px; border:1px solid var(--erp-border);">Base RM Single Wire</th>' +
                    '<th style="padding:4px 6px; border:1px solid var(--erp-border); text-align:center;">Wires</th>' +
                    '<th style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right;">Share %</th>' +
                    '<th style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right;">Req RM (+' + scrap + '% Scrap)</th>' +
                    '<th style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right;">Store / WIP Stock</th>' +
                    '</tr></thead><tbody>';
        rms.forEach(function(rm) {
            var reqKg = qtyKg * (parseFloat(rm.pct_share) / 100) * mult;
            var stKg  = parseFloat(rm.store_stock) || 0;
            var wipKg = parseFloat(rm.wip_stock) || 0;
            var okClr = (stKg + wipKg >= reqKg && reqKg > 0) ? 'var(--erp-green)' : 'var(--erp-amber)';
            tHtml += '<tr>' +
                     '<td style="padding:4px 6px; border:1px solid var(--erp-border); font-weight:700;">' + rm.rm_name + '</td>' +
                     '<td style="padding:4px 6px; border:1px solid var(--erp-border); text-align:center;">' + rm.total_wire_count + '</td>' +
                     '<td style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right;">' + parseFloat(rm.pct_share).toFixed(1) + '%</td>' +
                     '<td style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right; font-weight:800; color:var(--erp-accent-text);">' + reqKg.toFixed(2) + ' Kg</td>' +
                     '<td style="padding:4px 6px; border:1px solid var(--erp-border); text-align:right; color:' + okClr + '; font-weight:700;">Store: ' + stKg.toFixed(1) + ' | WIP: ' + wipKg.toFixed(1) + ' Kg</td>' +
                     '</tr>';
        });
        tHtml += '</tbody></table>';
        $('#pf_design_rm_tbl').html(tHtml);
        $('#pf_design_bom_box').show();
    }

    function autoCalcWireCount() {
        var c = ($('#form_construction').val() || '').toLowerCase().replace(/\s+/g, '');
        var m = c.match(/^(\d+)[x\*](\d+)$/);
        if (m) $('#form_wire_count').val(parseInt(m[1], 10) * parseInt(m[2], 10));
        else if (c === '1+6') $('#form_wire_count').val(7);
    }

    function onCategoryOrSpecChange() {
        var cat = $('#form_item_category').val();
        if (cat === 'Rope') {
            if ($('#form_stage_closing').val() === 'N/A') $('#form_stage_closing').val('Pending');
        } else {
            $('#form_stage_closing').val('N/A');
        }
        highlightMatchingMachines();
        buildSpecLabel();
        fetchPlanDesignAndOpenPlan();
    }

    function highlightMatchingMachines() {
        var stage = $('#form_process_stage').val();
        $('#pf_mc_grid .pf-mc-chip').each(function() {
            if ($(this).attr('data-stage') === stage) $(this).addClass('mc-match');
            else $(this).removeClass('mc-match');
        });
    }

    function calculateMinMaxSizes() {
        var size = parseFloat($('#form_out_size').val());
        var tol = parseFloat($('#form_tolerance').val());
        if (!isNaN(size)) {
            if (!isNaN(tol)) {
                $('#form_min_size').val((size - tol).toFixed(3).replace(/\.?0+$/, ""));
                $('#form_max_size').val((size + tol).toFixed(3).replace(/\.?0+$/, ""));
            } else {
                $('#form_min_size').val(size);
                $('#form_max_size').val(size);
            }
        } else {
            $('#form_min_size').val('');
            $('#form_max_size').val('');
        }
    }

    function buildSpecLabel() {
        var dia = $.trim($('#form_out_size').val() || '');
        var cat = $('#form_item_category').val() || 'Strand';
        var op = $('#form_operation').val() || 'Finish';
        var con = $.trim($('#form_construction').val() || '');
        var mat = $('#form_material_grade').val() || 'SS';
        var parts = [];
        if (dia) parts.push(dia + ' mm');
        parts.push(cat);
        if (con) parts.push('(' + con + ')');
        if (mat) parts.push(mat);
        if (op && op !== 'Finish') parts.push('[' + op + ']');
        $('#form_spec_label').val(parts.join(' '));
    }

    function recalcRopePhysics(source) {
        var rpm = parseFloat($('#form_mc_speed').val()) || 0;
        var pitch = parseFloat($('#form_pitch').val()) || 0;
        var wt_mt = parseFloat($('#form_wt_mt').val()) || 0;
        var shift_hrs = parseFloat($('#form_shift_hours').val()) || 11.5;

        // 1. Line Speed (m/min) = (RPM * Pitch) / 1000
        var line_speed = (rpm > 0 && pitch > 0) ? ((rpm * pitch) / 1000) : 0;
        $('#form_line_speed').val(line_speed > 0 ? line_speed.toFixed(2) : '');

        // 2. Machine Capacity (m/hr) = Line Speed * 60
        var mc_cap = (line_speed > 0) ? (line_speed * 60) : 0;
        $('#form_mc_capacity').val(mc_cap > 0 ? mc_cap.toFixed(1) : '');

        // 3. Target 100% (m/shift) = Machine Capacity * Shift Hours
        var shift_target = (mc_cap > 0) ? (mc_cap * shift_hrs) : 0;
        $('#form_shift_target_100').val(shift_target > 0 ? Math.round(shift_target) : '');

        // 4. Auto Kg/Hr speed = (Machine Capacity * WT/Mtr) / 1000
        if (mc_cap > 0 && wt_mt > 0) {
            var kg_per_hr = (mc_cap * wt_mt) / 1000;
            $('#form_target_speed').val(kg_per_hr.toFixed(2));
        }

        // 5. Two-way Meter <-> Kg conversion via WT/Mtr
        if (wt_mt > 0) {
            if (source === 'mtrs') {
                var mtrs = parseFloat($('#form_target_mtrs').val()) || 0;
                $('#form_target_qty').val(mtrs > 0 ? ((wt_mt * mtrs) / 1000).toFixed(2) : '');
            } else if (source === 'kgs') {
                var kgs = parseFloat($('#form_target_qty').val()) || 0;
                $('#form_target_mtrs').val(kgs > 0 ? ((kgs * 1000) / wt_mt).toFixed(0) : '');
            } else if (source === 'wt' || source === 'preset') {
                var m_cur = parseFloat($('#form_target_mtrs').val()) || 0;
                var k_cur = parseFloat($('#form_target_qty').val()) || 0;
                // Prefer exact Kgs when already entered/prefilled so Kg doesn't drift by 0.02 Kg through integer meters
                if (k_cur > 0) {
                    $('#form_target_mtrs').val(((k_cur * 1000) / wt_mt).toFixed(0));
                } else if (m_cur > 0) {
                    $('#form_target_qty').val(((wt_mt * m_cur) / 1000).toFixed(2));
                }
            }
        }

        recalcPlanSummary();
    }

    function recalcPlanSummary() {
        var qty = parseFloat($('#form_target_qty').val()) || 0;
        var mtrs = parseFloat($('#form_target_mtrs').val()) || 0;
        var spd = parseFloat($('#form_target_speed').val()) || 0;
        var shift_target = parseFloat($('#form_shift_target_100').val()) || 0;
        var mcCount = $('.pf-mc-cb:checked').length || 1;

        $('#pf_est_rm').text((qty * 1.03).toFixed(2) + ' Kg');

        if (mtrs > 0 && shift_target > 0) {
            var shifts = mtrs / (shift_target * mcCount);
            $('#pf_est_shifts').text(shifts.toFixed(1) + ' Shifts (' + mcCount + ' M/C)');
        } else {
            $('#pf_est_shifts').text('-');
        }

        if (qty > 0 && spd > 0) {
            var hrs = qty / (spd * mcCount);
            $('#pf_est_hrs').text(hrs.toFixed(1) + ' Hrs (~' + (hrs / 24).toFixed(1) + ' days on ' + mcCount + ' M/C)');
        } else {
            $('#pf_est_hrs').text('0.0 Hrs');
        }
        if (pfLoadedDesign) renderDesignBomInPlan();
        if (pfLoadedOpenPlan) updateMergeBannerText();
    }

    function toggleLinkedOrdersBox() {
        var src = $('#form_plan_source').val();
        if (src === 'Make-to-Stock') $('#pf_linked_orders_box').slideUp(120);
        else $('#pf_linked_orders_box').slideDown(120);
    }

    $(document).ready(function() {
        <?php if (!$is_edit && !empty($pf_data['product_id'])) { ?>
        // Auto-apply 1-click FG preset & exact Grade from Customer Order Command Center
        (function() {
            var pfPid = "<?php echo intval($pf_data['product_id']); ?>";
            var pfGrade = "<?php echo htmlspecialchars(strtoupper(trim($pf_data['grade_name']))); ?>";
            if (pfPid && $('#outgoods_ option[value="' + pfPid + '"]').length) {
                $('#outgoods_').val(pfPid);
                onFgDropdownChange();
                if (pfGrade) {
                    var matPref = (pfGrade.indexOf('G3') === 0) ? ('SS ' + pfGrade) : ('GI ' + pfGrade);
                    if ($('#form_material_grade option[value="' + matPref + '"]').length) {
                        $('#form_material_grade').val(matPref);
                        onMatGradeChange();
                    }
                }
                $('#form_target_qty').val("<?php echo floatval($pf_data['qty']); ?>");
                recalcRopePhysics('kgs');
            }
        })();
        <?php } ?>

        onCategoryOrSpecChange();
        calculateMinMaxSizes();
        recalcRopePhysics('init');
        if (parseInt($('#outgoods_').val(), 10) > 0) {
            fetchPlanDesignAndOpenPlan();
        }

        $('#btn_save_plan').off('click.savePlan').on('click.savePlan', function() {
            var selectedMcs = [];
            $('.pf-mc-cb:checked').each(function() { selectedMcs.push($(this).val()); });
            var linkedOrds = [];
            $('.pf-ord-cb:checked').each(function() { linkedOrds.push($(this).val()); });

            var spec_label = $.trim($('#form_spec_label').val() || '');
            var target_qty = parseFloat($('#form_target_qty').val()) || 0;
            var target_mtrs = parseFloat($('#form_target_mtrs').val()) || 0;

            if (!spec_label) {
                alert("Please enter or select a Rope / Strand specification.");
                $('#form_spec_label').focus();
                return false;
            }
            if (target_qty <= 0 && target_mtrs <= 0) {
                alert("Please enter Qty in Kgs or Qty in Meter.");
                $('#form_target_qty').focus();
                return false;
            }

            $('#btn_save_plan').prop('disabled', true).text('Saving...');

            var pitchVal = $.trim($('#form_pitch').val() || '');
            jQuery.post("<?php echo base_url() . 'index.php/Production/plan_save'; ?>",
            {
                plan_id: $('#form_plan_id').val(),
                design_id: $('#form_design_id').val() || 0,
                merge_into_plan_id: $('#form_merge_plan_id').val() || 0,
                auto_merge_open: ($('#pf_merge_chk').length && $('#pf_merge_chk').is(':checked')) ? 1 : 0,
                plan_source: $('#form_plan_source').val() || 'Customer Order',
                schedule_detail_ids: linkedOrds.join(','),
                order_ref: $('#form_order_ref').val(),
                mc_id: selectedMcs.join(','),
                in_product_id: $('#ingoods_').val() || 0,
                out_product_id: $('#outgoods_').val() || 0,
                size: $('#form_out_size').val(),
                tolerance: $('#form_tolerance').val(),
                min_size: $('#form_min_size').val(),
                max_size: $('#form_max_size').val(),
                grade_id: $('#form_grade_id').val() || 0,
                target_qty: target_qty,
                qty_unit: 'Kg',
                target_mtrs: target_mtrs,
                target_speed: $('#form_target_speed').val() || 0,
                customer_id: $('#form_customer_id').val() || 0,
                customer_name: $('#form_customer_id option:selected').attr('data-name') || '',
                due_date: $('#form_due_date').val(),
                plan_shift: $('#form_plan_shift').val(),
                priority: $('#form_priority').val(),
                item_category: $('#form_item_category').val(),
                operation: $('#form_operation').val(),
                material_grade: $('#form_material_grade').val(),
                construction: $('#form_construction').val(),
                spec_label: spec_label,
                input_wire_dia: $('#form_input_wire_dia').val(),
                wire_count: $('#form_wire_count').val() || 0,
                wt_mt: $('#form_wt_mt').val() || 0,
                mc_speed: $('#form_mc_speed').val() || 0,
                pitch: pitchVal || 0,
                line_speed: $('#form_line_speed').val() || 0,
                mc_capacity: $('#form_mc_capacity').val() || 0,
                shift_hours: $('#form_shift_hours').val() || 11.5,
                shift_target_100: $('#form_shift_target_100').val() || 0,
                lay_length: pitchVal ? (pitchVal + ' mm') : '',
                lay_direction: $('#form_lay_direction').val(),
                uts_req: $('#form_uts_req').val(),
                breaking_load_req: $('#form_breaking_load_req').val(),
                dia: $('#form_out_size').val() ? ($('#form_out_size').val() + ' mm') : '',
                spool_coil: $('#form_spool_coil').val(),
                spool_length: $('#form_spool_length').val(),
                process_stage: $('#form_process_stage').val(),
                stage_spooling: $('#form_stage_spooling').val(),
                stage_stranding: $('#form_stage_stranding').val(),
                stage_closing: $('#form_stage_closing').val(),
                stage_rewinding: $('#form_stage_rewinding').val(),
                stage_qc: $('#form_stage_qc').val(),
                other_demand: $('#form_other_demand').val(),
                start_date_time: $('#form_start_date_time').val(),
                status: $('#form_status').val()
            },
            function(data) {
                var resp = $.trim(data);
                if (resp === "Save" || resp === "Update" || resp.indexOf("Merged:") === 0) {
                    if (resp.indexOf("Merged:") === 0 && typeof fun_message === 'function') {
                        fun_message('success', 'Merged into Open Plan', 'New order added into ' + resp.replace('Merged:', '') + '!', 'toast-bottom-right');
                    }
                    $('.plan-modal-lg').modal('hide');
                    location.reload();
                } else {
                    alert("Error: " + resp);
                    $('#btn_save_plan').prop('disabled', false).text('Save Job Plan');
                }
            });
        });
    });
</script>
