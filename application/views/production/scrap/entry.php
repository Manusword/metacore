<?php
$is_edit = !empty($res2[0]['scrap_id']);
$r = $is_edit ? $res2[0] : array();

$v = function($k, $def = '') use ($r) {
    return (isset($r[$k]) && $r[$k] !== null) ? $r[$k] : $def;
};

$scrap_id       = $v('scrap_id', '');
$scrap_no       = $v('scrap_no', '');
$entry_date     = !empty($r['entry_date']) ? date('Y-m-d', strtotime($r['entry_date'])) : date('Y-m-d');
$mc_no          = (int)$v('mc_no', 0);
$plan_id        = (int)$v('plan_id', 0);
$product_id     = (int)$v('product_id', 0);
$material_type  = $v('material_type', 'GI');
$grade_id       = (int)$v('grade', 0);
$wire_dia       = $v('wire_dia', '');
$process_stage  = $v('process_stage', 'Stranding');
$scrap_category = $v('scrap_category', 'Wire Breakage');
$scrap_cond     = $v('scrap_condition', 'Recyclable Scrap');
$disposition    = $v('disposition', 'In Scrap Yard');
$qty1           = $v('qty1', '');
$person1        = $v('person1', '');
$unit1          = (int)$v('unit1', 1);
$inch1          = $v('shift_inchage1', '');
$qty2           = $v('qty2', '');
$person2        = $v('person2', '');
$unit2          = (int)$v('unit2', 1);
$inch2          = $v('shift_inchage2', '');
$est_rate       = $v('est_rate', ($material_type === 'SS' ? '115' : '38'));
$remarks        = $v('remarks', '');

$stages = ['Bobbin Winding', 'Stranding', 'Rope Closing', 'Rewinding / Spooling', 'QC Testing / Cutting', 'Other'];
$reasons = ['Wire Breakage', 'Bobbin Tail / End Piece', 'Setup / Size Changeover', 'Loose Lay / Birdcaging', 'Surface / Rust / Zinc Defect', 'Tensile / QC Reject', 'Tangled / Overrun', 'Other'];
$conds   = ['Recyclable Scrap', 'Reworkable / Short Length', 'Mixed Scrap'];
$disps   = ['In Scrap Yard', 'Sent for Sale', 'Reworked'];
?>

<style>
.scr-page { padding: 4px 2px 26px; color: var(--erp-text); }
.scr-hero {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 20px;
    margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    box-shadow: var(--erp-shadow);
}
.scr-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
.scr-hero .sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
.scr-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700;
    cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    transition: all 0.15s ease;
}
.scr-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
.scr-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.scr-btn.success { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
.scr-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

.scr-card {
    background: var(--erp-surface);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.scr-sec-title {
    font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.45px;
    color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px;
    border-bottom: 1px dashed var(--erp-border);
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;
}
.scr-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 12px 14px;
}
.scr-grid .fg.span-2 { grid-column: span 2; }
@media (max-width: 768px) { .scr-grid .fg.span-2 { grid-column: span 1; } }
.scr-grid label {
    display: block; font-size: 11px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.35px; color: var(--erp-text-label); margin-bottom: 4px;
}
.scr-grid .form-control {
    height: 36px; font-size: 12.5px; border-radius: 8px;
    background: var(--erp-input-bg) !important;
    color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important;
}
.scr-grid .form-control:focus {
    border-color: #e37209 !important;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}
.scr-shift-box {
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border);
    border-radius: 10px;
    padding: 12px 14px;
    margin-bottom: 12px;
}
.scr-shift-hdr {
    font-size: 12px; font-weight: 800; color: var(--erp-text-strong);
    margin-bottom: 10px; display: flex; align-items: center; gap: 7px;
}
.scr-summary {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px;
    background: var(--erp-surface-2); border: 1px solid var(--erp-border);
    border-radius: 11px; padding: 12px 15px; margin-top: 12px;
}
.scr-sum-item .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
.scr-sum-item .v { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
</style>

<div class="main-content scr-page">
    <div class="scr-hero">
        <div>
            <h3>
                <i class="i-Trash-with-Men text-danger"></i>
                <?php echo $is_edit ? ('Edit Scrap Entry — ' . htmlspecialchars($scrap_no ?: ('#' . $scrap_id))) : 'Wire Rope & Strand — Scrap Entry'; ?>
            </h3>
            <div class="sub">Log daily shift-wise wire breakage, bobbin tail, changeover &amp; QC reject scrap by machine, plan, material (SS/GI) &amp; grade.</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?php echo base_url('index.php/Welcome/home?Production/scrap_list'); ?>" class="scr-btn info">📋 Scrap Report</a>
            <a href="<?php echo base_url('index.php/Welcome/home?Welcome/production_dashboard'); ?>" class="scr-btn">📊 Production Dashboard</a>
        </div>
    </div>

    <form id="scrapEntryForm">
        <input type="hidden" name="id" id="scr_id" value="<?php echo htmlspecialchars($scrap_id); ?>">

        <!-- 1. Machine, Plan, Product & Material -->
        <div class="scr-card">
            <div class="scr-sec-title">
                <span>1. Date, Machine, Production Plan &amp; Material Details</span>
                <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none; font-weight:600;">Selecting a Plan or Product auto-fills Material, Grade &amp; Wire Dia</span>
            </div>
            <div class="scr-grid">
                <div class="fg">
                    <label>Date *</label>
                    <input type="date" class="form-control" name="entry_date" id="scr_date" value="<?php echo htmlspecialchars($entry_date); ?>" required>
                </div>
                <div class="fg">
                    <label>Machine *</label>
                    <select class="form-control" name="mc_no" id="scr_mc_no" onchange="onScrMachineChange()" required>
                        <option value="0">-- Select Machine --</option>
                        <?php foreach (($machines ?? []) as $m): ?>
                            <option value="<?php echo (int)$m['mc_id']; ?>"
                                    data-stage="<?php echo htmlspecialchars($m['process_stage']); ?>"
                                    <?php echo ($mc_no === (int)$m['mc_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($m['name'] . ' (' . $m['process_stage'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Process Stage</label>
                    <select class="form-control" name="process_stage" id="scr_stage">
                        <?php foreach ($stages as $st): ?>
                            <option value="<?php echo htmlspecialchars($st); ?>" <?php echo ($process_stage === $st) ? 'selected' : ''; ?>><?php echo htmlspecialchars($st); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg span-2">
                    <label>Linked Production Plan (Optional)</label>
                    <select class="form-control" name="plan_id" id="scr_plan_id" onchange="onScrPlanChange()">
                        <option value="0">-- General / No Plan Linked --</option>
                        <?php foreach (($active_plans ?? []) as $ap): ?>
                            <option value="<?php echo (int)$ap['plan_id']; ?>"
                                    data-gid="<?php echo (int)$ap['grade_id']; ?>"
                                    data-mat="<?php echo (stripos((string)$ap['material_grade'], 'SS') !== false) ? 'SS' : 'GI'; ?>"
                                    data-dia="<?php echo htmlspecialchars($ap['size']); ?>"
                                    data-pid="<?php echo (int)$ap['out_product_id']; ?>"
                                    <?php echo ($plan_id === (int)$ap['plan_id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(($ap['plan_code'] ?: ('P' . $ap['plan_id'])) . ' | ' . $ap['spec_label'] . ($ap['gname'] ? ' (' . $ap['gname'] . ')' : '')); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg span-2">
                    <label>RM Wire / FG Product (Optional)</label>
                    <select class="form-control" name="product_id" id="scr_product_id" onchange="onScrProductChange()">
                        <option value="0">-- Select RM Wire / FG Product --</option>
                        <?php foreach (($products ?? []) as $pr): ?>
                            <option value="<?php echo (int)$pr['product_id']; ?>"
                                    data-mat="<?php echo (stripos($pr['name'], 'SS') !== false) ? 'SS' : 'GI'; ?>"
                                    data-dia="<?php echo htmlspecialchars($pr['size']); ?>"
                                    <?php echo ($product_id === (int)$pr['product_id']) ? 'selected' : ''; ?>>
                                [<?php echo htmlspecialchars($pr['product_type']); ?>] <?php echo htmlspecialchars($pr['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Material (SS / GI) *</label>
                    <select class="form-control" name="material_type" id="scr_material" onchange="onScrMatChange()">
                        <option value="GI" <?php echo ($material_type === 'GI') ? 'selected' : ''; ?>>GI (Galvanized Iron)</option>
                        <option value="SS" <?php echo ($material_type === 'SS') ? 'selected' : ''; ?>>SS (Stainless Steel)</option>
                    </select>
                </div>
                <div class="fg">
                    <label>Wire Grade</label>
                    <select class="form-control" name="grade" id="scr_grade">
                        <option value="0">-- Select Grade --</option>
                        <?php foreach (($grade ?? []) as $g): ?>
                            <option value="<?php echo (int)$g['id']; ?>" data-name="<?php echo htmlspecialchars($g['name']); ?>" <?php echo ($grade_id === (int)$g['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($g['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Wire / Rope Dia (mm)</label>
                    <input type="text" class="form-control" name="wire_dia" id="scr_dia" value="<?php echo htmlspecialchars($wire_dia); ?>" placeholder="e.g. 0.30 mm / 1.50 mm">
                </div>
            </div>
        </div>

        <!-- 2. Scrap Reason, Condition & Recovery Rate -->
        <div class="scr-card">
            <div class="scr-sec-title"><span>2. Scrap Reason, Classification &amp; Recovery Value</span></div>
            <div class="scr-grid">
                <div class="fg">
                    <label>Scrap Reason / Category *</label>
                    <select class="form-control" name="scrap_category" id="scr_category">
                        <?php foreach ($reasons as $rs): ?>
                            <option value="<?php echo htmlspecialchars($rs); ?>" <?php echo ($scrap_category === $rs) ? 'selected' : ''; ?>><?php echo htmlspecialchars($rs); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Scrap Condition</label>
                    <select class="form-control" name="scrap_condition" id="scr_cond">
                        <?php foreach ($conds as $cn): ?>
                            <option value="<?php echo htmlspecialchars($cn); ?>" <?php echo ($scrap_cond === $cn) ? 'selected' : ''; ?>><?php echo htmlspecialchars($cn); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Disposition Status</label>
                    <select class="form-control" name="disposition" id="scr_disp">
                        <?php foreach ($disps as $dp): ?>
                            <option value="<?php echo htmlspecialchars($dp); ?>" <?php echo ($disposition === $dp) ? 'selected' : ''; ?>><?php echo htmlspecialchars($dp); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Est. Scrap Rate (₹ / Kg)</label>
                    <input type="number" step="0.5" min="0" class="form-control" name="est_rate" id="scr_rate" value="<?php echo htmlspecialchars($est_rate); ?>" oninput="recalcScrapTotal()">
                </div>
                <div class="fg span-2">
                    <label>Root Cause / Remarks</label>
                    <input type="text" class="form-control" name="remarks" id="scr_remarks" value="<?php echo htmlspecialchars($remarks); ?>" placeholder="Brief note on wire breakage, bobbin end, tension issue...">
                </div>
            </div>
        </div>

        <!-- 3. Shift A & Shift B Quantities -->
        <div class="scr-card">
            <div class="scr-sec-title"><span>3. Shift-Wise Scrap Weight (Shift A &amp; Shift B)</span></div>

            <div class="scr-shift-box">
                <div class="scr-shift-hdr">☀️ Shift A (Day Shift)</div>
                <div class="scr-grid">
                    <div class="fg">
                        <label>Shift A Qty (Kg)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="qty1" id="scr_qty1" value="<?php echo htmlspecialchars($qty1); ?>" placeholder="0.00" oninput="recalcScrapTotal()">
                    </div>
                    <div class="fg">
                        <label>Unit</label>
                        <select class="form-control" name="unit1" id="scr_unit1">
                            <?php foreach (($unit ?? []) as $u): ?>
                                <option value="<?php echo (int)$u['unit_id']; ?>" <?php echo ($unit1 === (int)$u['unit_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Operator / Person</label>
                        <select class="form-control" name="person1" id="scr_person1">
                            <option value="">-- Select Operator --</option>
                            <?php foreach (($employees ?? []) as $e): ?>
                                <option value="<?php echo htmlspecialchars($e['emp_code']); ?>" <?php echo ($person1 === $e['emp_code']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Shift Incharge</label>
                        <select class="form-control" name="shift_inchage1" id="scr_inch1">
                            <option value="">-- Select Incharge --</option>
                            <?php foreach (($employees ?? []) as $e): ?>
                                <option value="<?php echo htmlspecialchars($e['emp_code']); ?>" <?php echo ($inch1 === $e['emp_code']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="scr-shift-box">
                <div class="scr-shift-hdr">🌙 Shift B (Night Shift — Optional)</div>
                <div class="scr-grid">
                    <div class="fg">
                        <label>Shift B Qty (Kg)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="qty2" id="scr_qty2" value="<?php echo htmlspecialchars($qty2); ?>" placeholder="0.00" oninput="recalcScrapTotal()">
                    </div>
                    <div class="fg">
                        <label>Unit</label>
                        <select class="form-control" name="unit2" id="scr_unit2">
                            <?php foreach (($unit ?? []) as $u): ?>
                                <option value="<?php echo (int)$u['unit_id']; ?>" <?php echo ($unit2 === (int)$u['unit_id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($u['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Operator / Person</label>
                        <select class="form-control" name="person2" id="scr_person2">
                            <option value="">-- Select Operator --</option>
                            <?php foreach (($employees ?? []) as $e): ?>
                                <option value="<?php echo htmlspecialchars($e['emp_code']); ?>" <?php echo ($person2 === $e['emp_code']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="fg">
                        <label>Shift Incharge</label>
                        <select class="form-control" name="shift_inchage2" id="scr_inch2">
                            <option value="">-- Select Incharge --</option>
                            <?php foreach (($employees ?? []) as $e): ?>
                                <option value="<?php echo htmlspecialchars($e['emp_code']); ?>" <?php echo ($inch2 === $e['emp_code']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="scr-summary">
                <div class="scr-sum-item">
                    <div class="l">Shift A Scrap</div>
                    <div class="v" id="sumA">0.00 Kg</div>
                </div>
                <div class="scr-sum-item">
                    <div class="l">Shift B Scrap</div>
                    <div class="v" id="sumB">0.00 Kg</div>
                </div>
                <div class="scr-sum-item">
                    <div class="l">Total Scrap Weight</div>
                    <div class="v" style="color:var(--erp-red);" id="sumTot">0.00 Kg</div>
                </div>
                <div class="scr-sum-item">
                    <div class="l">Est. Scrap Recovery Value</div>
                    <div class="v" style="color:var(--erp-green);" id="sumVal">₹0.00</div>
                </div>
            </div>

            <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
                <a href="<?php echo base_url('index.php/Welcome/home?Production/scrap_list'); ?>" class="scr-btn">Cancel</a>
                <?php if (!$is_edit): ?>
                    <button type="button" class="scr-btn success" onclick="submitScrapEntry(true)">💾 Save &amp; Add Another</button>
                <?php endif; ?>
                <button type="button" class="scr-btn primary" id="btnScrapSave" onclick="submitScrapEntry(false)">
                    💾 <?php echo $is_edit ? 'Update Scrap Entry' : 'Save Scrap Entry'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function onScrMachineChange() {
    var st = $('#scr_mc_no option:selected').data('stage') || '';
    if (st && $('#scr_stage option[value="' + st + '"]').length) {
        $('#scr_stage').val(st);
    }
}
function onScrPlanChange() {
    var opt = $('#scr_plan_id option:selected');
    if (!parseInt(opt.val(), 10)) return;
    var mat = opt.data('mat') || 'GI';
    var gid = parseInt(opt.data('gid'), 10) || 0;
    var dia = opt.data('dia') || '';
    var pid = parseInt(opt.data('pid'), 10) || 0;
    $('#scr_material').val(mat);
    if (gid) $('#scr_grade').val(gid);
    if (dia) $('#scr_dia').val(dia + (String(dia).indexOf('mm') === -1 ? ' mm' : ''));
    if (pid && $('#scr_product_id option[value="' + pid + '"]').length) $('#scr_product_id').val(pid);
    onScrMatChange();
}
function onScrProductChange() {
    var opt = $('#scr_product_id option:selected');
    if (!parseInt(opt.val(), 10)) return;
    var mat = opt.data('mat') || 'GI';
    var dia = opt.data('dia') || '';
    $('#scr_material').val(mat);
    if (dia) $('#scr_dia').val(dia + (String(dia).indexOf('mm') === -1 ? ' mm' : ''));
    onScrMatChange();
}
function onScrMatChange() {
    var mat = $('#scr_material').val();
    if (!$('#scr_id').val()) {
        $('#scr_rate').val(mat === 'SS' ? '115' : '38');
    }
    if (mat === 'SS') {
        $('#scr_grade option').each(function() { if ($(this).data('name') === 'G304') $('#scr_grade').val($(this).val()); });
    }
    recalcScrapTotal();
}
function recalcScrapTotal() {
    var q1 = parseFloat($('#scr_qty1').val()) || 0;
    var q2 = parseFloat($('#scr_qty2').val()) || 0;
    var tot = q1 + q2;
    var rate = parseFloat($('#scr_rate').val()) || 0;
    $('#sumA').text(q1.toFixed(2) + ' Kg');
    $('#sumB').text(q2.toFixed(2) + ' Kg');
    $('#sumTot').text(tot.toFixed(2) + ' Kg');
    $('#sumVal').text('₹' + (tot * rate).toFixed(2));
}
function submitScrapEntry(stayNext) {
    var q1 = parseFloat($('#scr_qty1').val()) || 0;
    var q2 = parseFloat($('#scr_qty2').val()) || 0;
    if ((q1 + q2) <= 0) {
        if (typeof fun_message === 'function') fun_message('warning', 'Warning', 'Enter Shift A or Shift B Scrap Qty (Kg).', 'toast-bottom-right');
        else alert('Enter Shift A or Shift B Scrap Qty (Kg).');
        $('#scr_qty1').focus();
        return;
    }
    $('#btnScrapSave').prop('disabled', true);
    $.post("<?php echo base_url('index.php/Production/scrap_save'); ?>", $('#scrapEntryForm').serialize(), function(res) {
        $('#btnScrapSave').prop('disabled', false);
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Saved', res.message, 'toast-bottom-right');
            if (stayNext) {
                $('#scr_qty1, #scr_qty2, #scr_remarks').val('');
                recalcScrapTotal();
                $('#scr_qty1').focus();
            } else {
                window.location.href = "<?php echo base_url('index.php/Welcome/home?Production/scrap_list'); ?>";
            }
        } else {
            var msg = (res && res.message) ? res.message : 'Could not save scrap entry.';
            if (typeof fun_message === 'function') fun_message('error', 'Error', msg, 'toast-bottom-right');
            else alert(msg);
        }
    }, 'json').fail(function() {
        $('#btnScrapSave').prop('disabled', false);
        alert('Network error while saving scrap entry.');
    });
}
recalcScrapTotal();
</script>
