<?php
$isEdit = !empty($design) && !empty($design['id']);
$d = $isEdit ? $design : [];

$stageNo       = (int)($d['stage_no'] ?? 1);
$designCode    = $d['design_code'] ?? ($next_codes[$stageNo] ?? 'PD-S1-001');
$designName    = $d['design_name'] ?? '';
$isFgSellable  = $d['is_fg_sellable'] ?? 'Yes';
$fgProductId   = (int)($d['fg_product_id'] ?? ($prefill_fg_id ?? 0));
$materialType  = $d['material_type'] ?? 'SS';
$gradeId       = (int)($d['grade_id'] ?? 0);
$construction  = $d['construction'] ?? '';
$nominalDia    = $d['nominal_dia_mm'] ?? '';
$toleranceMm   = $d['tolerance_mm'] ?? '+/- 0.05 mm';
$layDirection  = $d['lay_direction'] ?? 'RHRL';
$layLengthMm   = $d['lay_length_mm'] ?? '';
$machineType   = $d['recommended_machine_type'] ?? '';
$scrapPct      = $d['scrap_allowance_pct'] ?? '2.00';
$revisionNo    = $d['revision_no'] ?? 'Rev 1.0';
$statusVal     = $d['status'] ?? 'Active';
$remarks       = $d['remarks'] ?? '';
$existingItems = $d['items'] ?? [];
?>

<style>
.pd-page {
    padding: 4px 2px 28px;
    color: var(--erp-text);
}
.pd-hero {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 20px;
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: var(--erp-shadow, 0 4px 14px rgba(0,0,0,0.06));
}
.pd-hero h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
    color: var(--erp-text);
    display: flex;
    align-items: center;
    gap: 9px;
}
.pd-hero .sub {
    font-size: 12.5px;
    color: var(--erp-muted);
    margin-top: 3px;
}
.pd-btn {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 9px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    transition: all .15s ease;
}
.pd-btn:hover { border-color: var(--erp-accent, #e37209); color: var(--erp-accent, #e37209); }
.pd-btn.primary {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #fff;
}
.pd-btn.primary:hover { filter: brightness(1.06); color: #fff; }
.pd-btn.success {
    background: rgba(16, 185, 129, 0.14);
    border-color: rgba(16, 185, 129, 0.45);
    color: #10b981;
}
.pd-btn.success:hover { background: #10b981; color: #fff; }
.pd-btn.danger-sm {
    padding: 5px 9px;
    font-size: 11.5px;
    background: rgba(239, 68, 68, 0.14);
    border-color: rgba(239, 68, 68, 0.4);
    color: #ef4444;
}
.pd-btn.danger-sm:hover { background: #ef4444; color: #fff; }

.pd-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
    margin-bottom: 14px;
}
.pd-sec-title {
    font-size: 13px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    color: var(--erp-text);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 8px;
    border-bottom: 1px dashed var(--erp-border);
}

/* 3-Stage Selector Cards */
.pd-stage-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 12px;
}
.pd-stage-opt {
    border: 2px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    border-radius: 12px;
    padding: 13px 15px;
    cursor: pointer;
    transition: all .15s ease;
    position: relative;
}
.pd-stage-opt:hover {
    border-color: var(--erp-accent, #e37209);
}
.pd-stage-opt.active {
    border-color: var(--erp-accent, #e37209);
    background: rgba(227, 114, 9, 0.10);
    box-shadow: 0 4px 14px rgba(227, 114, 9, 0.16);
}
.pd-stage-opt .st-badge {
    display: inline-block;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 800;
    margin-bottom: 6px;
}
.pd-stage-opt[data-stage="1"] .st-badge { background: rgba(16, 185, 129, 0.18); color: #10b981; }
.pd-stage-opt[data-stage="2"] .st-badge { background: rgba(59, 130, 246, 0.18); color: #3b82f6; }
.pd-stage-opt[data-stage="3"] .st-badge { background: rgba(139, 92, 246, 0.18); color: #8b5cf6; }
.pd-stage-opt .st-title {
    font-size: 14px;
    font-weight: 800;
    color: var(--erp-text);
    margin-bottom: 3px;
}
.pd-stage-opt .st-desc {
    font-size: 11.5px;
    color: var(--erp-muted);
    line-height: 1.4;
}

/* Form Grid */
.pd-fgrid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
    gap: 12px 14px;
}
.pd-fgrid .fg label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: var(--erp-muted);
    margin-bottom: 4px;
}
.pd-fgrid .fg .form-control,
.pd-tbl .form-control {
    height: 36px;
    font-size: 12.5px;
    background: var(--erp-input-bg, var(--erp-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    border-radius: 8px;
    padding: 4px 9px;
}
.pd-fgrid .fg .form-control:focus,
.pd-tbl .form-control:focus {
    border-color: var(--erp-accent, #e37209) !important;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}
.pd-fgrid .fg.span-2 { grid-column: span 2; }

/* Layer Builder Table */
.pd-tbl-wrap {
    overflow-x: auto;
    border: 1px solid var(--erp-border);
    border-radius: 10px;
}
.pd-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    color: var(--erp-text);
}
.pd-tbl thead th {
    background: var(--erp-table-head, var(--erp-input-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    padding: 8px 7px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    white-space: nowrap;
}
.pd-tbl tbody td {
    border: 1px solid var(--erp-border) !important;
    padding: 7px 6px;
    vertical-align: middle;
}
.pd-tbl .form-control {
    height: 33px;
    font-size: 12px;
    padding: 3px 7px;
}
.pd-calc-pill {
    display: inline-block;
    padding: 3px 8px;
    border-radius: 6px;
    background: rgba(59, 130, 246, 0.13);
    color: #3b82f6;
    font-weight: 800;
    font-size: 11.5px;
    white-space: nowrap;
}
.pd-summary-bar {
    margin-top: 14px;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 10px;
    background: var(--erp-input-bg, var(--erp-bg));
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 13px 16px;
}
.pd-sum-item .s-lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--erp-muted);
}
.pd-sum-item .s-val {
    font-size: 19px;
    font-weight: 800;
    color: var(--erp-text);
}
.pd-sum-item.accent .s-val { color: var(--erp-accent, #e37209); }
.pd-sum-item.green .s-val  { color: #10b981; }
.pd-sum-item.blue .s-val   { color: #3b82f6; }

.pd-hint-banner {
    background: rgba(59, 130, 246, 0.10);
    border: 1px solid rgba(59, 130, 246, 0.30);
    border-radius: 10px;
    padding: 9px 13px;
    font-size: 12px;
    color: var(--erp-text);
    margin-bottom: 12px;
}
@media (max-width: 768px) {
    .pd-fgrid .fg.span-2 { grid-column: span 1; }
}
</style>

<div class="main-content pd-page">
    <div class="pd-hero">
        <div>
            <h3>
                <i class="i-Structure text-warning"></i>
                <?= $isEdit ? 'Edit Product Design — ' . htmlspecialchars($designCode) : 'New Product Design (3-Stage Wire Rope & Strand BOM)' ?>
            </h3>
            <div class="sub">Define exact Core + Outer wire layers across Stage 1 (Primary Strand), Stage 2 (Compound Strand), and Stage 3 (Final Wire Rope).</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <?php if ($isEdit): ?>
                <a href="<?= site_url('Welcome/home?Productdesign/view/' . $d['id']) ?>" class="pd-btn">🌳 View Tree &amp; Calc</a>
                <a href="<?= base_url('index.php/Productdesign/print_design/' . $d['id']) ?>" target="_blank" class="pd-btn">🖨 Print Sheet</a>
            <?php endif; ?>
            <a href="<?= site_url('Welcome/home?Productdesign/list_all') ?>" class="pd-btn">📋 Design List</a>
        </div>
    </div>

    <form id="productDesignForm">
        <input type="hidden" name="edit_id" id="edit_id" value="<?= (int)$edit_id ?>">
        <input type="hidden" name="stage_no" id="stage_no" value="<?= $stageNo ?>">

        <!-- STEP 1: SELECT STAGE -->
        <div class="pd-card">
            <div class="pd-sec-title">
                <span>1. Select Production Stage</span>
                <span style="font-size:11.5px; color:var(--erp-muted); font-weight:600; text-transform:none;">Controls which wire / sub-strand components can be combined</span>
            </div>
            <div class="pd-stage-grid">
                <div class="pd-stage-opt <?= $stageNo === 1 ? 'active' : '' ?>" data-stage="1" onclick="selectDesignStage(1)">
                    <span class="st-badge">STAGE 1 • PRIMARY STRAND</span>
                    <div class="st-title">Single RM Wire(s) Only</div>
                    <div class="st-desc">1 or 2+ types of single RM wire twisted into a primary strand (e.g., 1×0.30 Core + 6×0.35 Outer = 1×7 Strand, sellable or reusable as core/outer strand).</div>
                </div>
                <div class="pd-stage-opt <?= $stageNo === 2 ? 'active' : '' ?>" data-stage="2" onclick="selectDesignStage(2)">
                    <span class="st-badge">STAGE 2 • COMPOUND STRAND</span>
                    <div class="st-title">Single RM Wire + Stage-1 Strand</div>
                    <div class="st-desc">Combine single RM wires with Stage-1 strand(s) (e.g., 1× Stage-1 Core [1×7] + 12× Single RM Wire = 1×19 Strand, or 3× Stage-1 = 3×9 Strand).</div>
                </div>
                <div class="pd-stage-opt <?= $stageNo === 3 ? 'active' : '' ?>" data-stage="3" onclick="selectDesignStage(3)">
                    <span class="st-badge">STAGE 3 • FINAL WIRE ROPE</span>
                    <div class="st-title">Single RM + Stage-1 + Stage-2 Mix</div>
                    <div class="st-desc">Full flexibility: combine Stage-1 + Stage-1 (e.g., 7×7 Rope), Stage-2 + Stage-2, Stage-1 + Stage-2, or Single RM + Stage-1/2 multi-layer ropes.</div>
                </div>
            </div>
        </div>

        <!-- STEP 2: PRODUCT & ENGINEERING SPECIFICATION -->
        <div class="pd-card">
            <div class="pd-sec-title">
                <span>2. Product &amp; Technical Specification</span>
                <span style="font-size:11.5px; color:var(--erp-muted); font-weight:600; text-transform:none;">Link directly to an FG Product or save as Intermediate Semi-FG Strand</span>
            </div>

            <div class="pd-fgrid">
                <div class="fg">
                    <label>Design Code *</label>
                    <input type="text" class="form-control" name="design_code" id="design_code" value="<?= htmlspecialchars($designCode) ?>" required>
                </div>

                <div class="fg">
                    <label>Usage Type *</label>
                    <select class="form-control" name="is_fg_sellable" id="is_fg_sellable" onchange="toggleFgSelector()">
                        <option value="Yes" <?= $isFgSellable === 'Yes' ? 'selected' : '' ?>>Sellable FG Product</option>
                        <option value="No" <?= $isFgSellable === 'No' ? 'selected' : '' ?>>Intermediate / Semi-FG Strand</option>
                    </select>
                </div>

                <div class="fg span-2" id="fgProductWrap">
                    <label>Linked FG Product (from Product Master)</label>
                    <select class="form-control" name="fg_product_id" id="fg_product_id" onchange="onFgProductPick()">
                        <option value="0">-- Select FG Product --</option>
                        <?php foreach ($fg_products as $fg): ?>
                            <option value="<?= (int)$fg['product_id'] ?>"
                                    data-name="<?= htmlspecialchars($fg['name']) ?>"
                                    data-mat="<?= htmlspecialchars($fg['material_type']) ?>"
                                    data-con="<?= htmlspecialchars($fg['construction']) ?>"
                                    data-dia="<?= htmlspecialchars($fg['dia_mm']) ?>"
                                    <?= $fgProductId === (int)$fg['product_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($fg['name']) ?> (<?= htmlspecialchars($fg['size']) ?> mm)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fg span-2">
                    <label>Design Name *</label>
                    <input type="text" class="form-control" name="design_name" id="design_name" value="<?= htmlspecialchars($designName) ?>" placeholder="e.g. 1.50 mm Strand (1x19) SS or S1: 1x7 Core Strand 0.90 mm SS" required>
                </div>

                <div class="fg">
                    <label>Material (SS / GI) *</label>
                    <select class="form-control" name="material_type" id="material_type" onchange="onMaterialChange()">
                        <option value="SS" <?= $materialType === 'SS' ? 'selected' : '' ?>>SS (Stainless Steel)</option>
                        <option value="GI" <?= $materialType === 'GI' ? 'selected' : '' ?>>GI (Galvanized Iron)</option>
                    </select>
                </div>

                <div class="fg">
                    <label>Wire Grade *</label>
                    <select class="form-control" name="grade_id" id="grade_id">
                        <option value="0">-- Select Grade --</option>
                        <?php foreach ($grades as $g): ?>
                            <option value="<?= (int)$g['id'] ?>" data-name="<?= htmlspecialchars($g['name']) ?>" <?= $gradeId === (int)$g['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($g['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="grade_name" id="grade_name" value="<?= htmlspecialchars($d['grade_name'] ?? '') ?>">
                </div>

                <div class="fg">
                    <label>Construction *</label>
                    <input type="text" class="form-control" name="construction" id="construction" value="<?= htmlspecialchars($construction) ?>" placeholder="e.g. 1x7, 1x19, 3x9, 7x7" required>
                </div>

                <div class="fg">
                    <label>Nominal Dia (mm) *</label>
                    <input type="number" step="0.01" class="form-control" name="nominal_dia_mm" id="nominal_dia_mm" value="<?= htmlspecialchars($nominalDia) ?>" placeholder="e.g. 1.50" required>
                </div>

                <div class="fg">
                    <label>Dia Tolerance</label>
                    <input type="text" class="form-control" name="tolerance_mm" id="tolerance_mm" value="<?= htmlspecialchars($toleranceMm) ?>" placeholder="+/- 0.05 mm">
                </div>

                <div class="fg">
                    <label>Lay Direction</label>
                    <select class="form-control" name="lay_direction" id="lay_direction">
                        <?php foreach (['RHRL' => 'RHRL (Right Hand Regular)', 'LHRL' => 'LHRL (Left Hand Regular)', 'RHLL' => 'RHLL (Right Hand Lang)', 'LHLL' => 'LHLL (Left Hand Lang)', 'RH' => 'RH (Right Hand Strand)', 'LH' => 'LH (Left Hand Strand)'] as $k => $lbl): ?>
                            <option value="<?= $k ?>" <?= $layDirection === $k ? 'selected' : '' ?>><?= $lbl ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fg">
                    <label>Lay Length / Pitch (mm)</label>
                    <input type="number" step="0.1" class="form-control" name="lay_length_mm" id="lay_length_mm" value="<?= htmlspecialchars($layLengthMm) ?>" placeholder="e.g. 14.5">
                </div>

                <div class="fg span-2">
                    <label>Recommended Machine Type</label>
                    <select class="form-control" name="recommended_machine_type" id="recommended_machine_type">
                        <option value="">-- Select Machine --</option>
                        <?php foreach ($machine_types as $mt): ?>
                            <option value="<?= htmlspecialchars($mt) ?>" <?= $machineType === $mt ? 'selected' : '' ?>><?= htmlspecialchars($mt) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="fg">
                    <label>Process Scrap Allowance (%)</label>
                    <input type="number" step="0.1" min="0" max="20" class="form-control" name="scrap_allowance_pct" id="scrap_allowance_pct" value="<?= htmlspecialchars($scrapPct) ?>" oninput="recalcTotals()">
                </div>

                <div class="fg">
                    <label>Revision</label>
                    <input type="text" class="form-control" name="revision_no" id="revision_no" value="<?= htmlspecialchars($revisionNo) ?>">
                </div>

                <div class="fg">
                    <label>Status</label>
                    <select class="form-control" name="status" id="status">
                        <option value="Active" <?= $statusVal === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Draft" <?= $statusVal === 'Draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="Inactive" <?= $statusVal === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <div class="fg span-2">
                    <label>Engineering / Process Notes</label>
                    <input type="text" class="form-control" name="remarks" id="remarks" value="<?= htmlspecialchars($remarks) ?>" placeholder="Bobbin tension, preforming, lubrication, or customer note...">
                </div>
            </div>
        </div>

        <!-- STEP 3: MULTI-LAYER COMPOSITION BUILDER -->
        <div class="pd-card">
            <div class="pd-sec-title">
                <span>3. Wire &amp; Strand Layer Composition (BOM)</span>
                <button type="button" class="pd-btn success" onclick="addLayerRow()">＋ Add Wire / Strand Layer</button>
            </div>

            <div class="pd-hint-banner" id="stageRuleHint"></div>

            <div class="pd-tbl-wrap">
                <table class="pd-tbl" id="layerTable">
                    <thead>
                        <tr>
                            <th style="width:40px;">#</th>
                            <th style="width:125px;">Layer Role</th>
                            <th style="width:140px;">Component Source</th>
                            <th style="min-width:250px;">Select RM Wire / Sub-Stage Design</th>
                            <th style="width:85px;">Qty (Wires/Strands)</th>
                            <th style="width:88px;">Lay Factor</th>
                            <th style="width:95px;">Layer Lay</th>
                            <th style="width:80px;">Wires</th>
                            <th style="width:105px;">Wt (gm/m)</th>
                            <th style="min-width:130px;">Layer Note</th>
                            <th style="width:45px;">Del</th>
                        </tr>
                    </thead>
                    <tbody id="layerTbody"></tbody>
                </table>
            </div>

            <!-- Live Engineering Rollup -->
            <div class="pd-summary-bar">
                <div class="pd-sum-item">
                    <div class="s-lbl">Total Layers</div>
                    <div class="s-val" id="sumLayers">0</div>
                </div>
                <div class="pd-sum-item blue">
                    <div class="s-lbl">Total Individual Wires</div>
                    <div class="s-val" id="sumWires">0</div>
                </div>
                <div class="pd-sum-item accent">
                    <div class="s-lbl">Net Wt / Meter</div>
                    <div class="s-val" id="sumWtGm">0.00 gm/m</div>
                </div>
                <div class="pd-sum-item green">
                    <div class="s-lbl">Kg per 1,000 m (Net)</div>
                    <div class="s-val" id="sumKg1000">0.00 Kg</div>
                </div>
                <div class="pd-sum-item">
                    <div class="s-lbl">RM Required / 1,000 m (incl. Scrap)</div>
                    <div class="s-val" id="sumKgScrap">0.00 Kg</div>
                </div>
            </div>

            <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
                <a href="<?= site_url('Welcome/home?Productdesign/list_all') ?>" class="pd-btn">Cancel</a>
                <button type="submit" class="pd-btn primary" id="btnSaveDesign">
                    💾 <?= $isEdit ? 'Update Product Design' : 'Save Product Design' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
const PD_RM_WIRES    = <?= json_encode($rm_wires) ?>;
const PD_SUB_DESIGNS = <?= json_encode($sub_designs) ?>;
const PD_NEXT_CODES  = <?= json_encode($next_codes) ?>;
const PD_IS_EDIT     = <?= $isEdit ? 'true' : 'false' ?>;
const PD_INIT_ITEMS  = <?= json_encode($existingItems) ?>;

const STAGE_HINTS = {
    1: '<strong>Stage 1 Rule:</strong> Add 1 or more <strong>Single RM Wires</strong> (e.g., Core wire 0.30 mm × 1 + Outer wire 0.35 mm × 6). Once saved, this Stage-1 strand can be sold directly OR reused inside Stage 2 & Stage 3 designs.',
    2: '<strong>Stage 2 Rule:</strong> Combine <strong>Single RM Wires</strong> with <strong>Stage-1 Strand Designs</strong> (e.g., 1× Stage-1 Core [1x7] + 12× Single RM Outer Wire = 1x19, OR 3× Stage-1 Sub-Strand = 3x9).',
    3: '<strong>Stage 3 Rule:</strong> Combine ANY mix of <strong>Single RM Wires</strong>, <strong>Stage-1 Designs</strong>, and <strong>Stage-2 Designs</strong> (e.g., Stage-1 Core + 6× Stage-1 Outer = 7x7 Rope, or Stage-2 + Stage-2, or Single + Stage-1 + Stage-2).'
};

function getCurrentStage() {
    return parseInt($('#stage_no').val(), 10) || 1;
}

function selectDesignStage(stage) {
    $('#stage_no').val(stage);
    $('.pd-stage-opt').removeClass('active');
    $('.pd-stage-opt[data-stage="' + stage + '"]').addClass('active');
    $('#stageRuleHint').html(STAGE_HINTS[stage] || '');

    if (!PD_IS_EDIT && PD_NEXT_CODES[stage]) {
        $('#design_code').val(PD_NEXT_CODES[stage]);
    }

    // Refresh source dropdowns in all existing rows
    $('#layerTbody tr').each(function() {
        refreshRowSourceOptions($(this));
    });
    recalcTotals();
}

function toggleFgSelector() {
    const isFg = $('#is_fg_sellable').val() === 'Yes';
    if (isFg) {
        $('#fgProductWrap').show();
    } else {
        $('#fgProductWrap').hide();
        $('#fg_product_id').val('0');
    }
}

function onFgProductPick() {
    const opt = $('#fg_product_id option:selected');
    const val = parseInt(opt.val(), 10) || 0;
    if (!val) return;
    const name = opt.data('name') || '';
    const mat  = opt.data('mat') || 'SS';
    const con  = opt.data('con') || '';
    const dia  = opt.data('dia') || '';

    if (name) $('#design_name').val(name);
    $('#material_type').val(mat);
    if (con) $('#construction').val(con);
    if (dia) $('#nominal_dia_mm').val(dia);
    onMaterialChange();
}

function onMaterialChange() {
    const mat = $('#material_type').val();
    // Auto-select G304 for SS if grade not selected
    if (mat === 'SS') {
        $('#grade_id option').each(function() {
            if ($(this).data('name') === 'G304') {
                $('#grade_id').val($(this).val());
            }
        });
    } else if ($('#grade_id option:selected').data('name') === 'G304') {
        $('#grade_id option').each(function() {
            if ($(this).data('name') === '62A') {
                $('#grade_id').val($(this).val());
            }
        });
    }
    syncGradeName();
}

function syncGradeName() {
    const gName = $('#grade_id option:selected').data('name') || '';
    $('#grade_name').val(gName);
}
$('#grade_id').on('change', syncGradeName);

function buildSourceOptionsHtml(stage, selectedSrc) {
    let opts = `<option value="RM" ${selectedSrc === 'RM' ? 'selected' : ''}>Single Wire (RM)</option>`;
    if (stage >= 2) {
        opts += `<option value="STAGE1" ${selectedSrc === 'STAGE1' ? 'selected' : ''}>Stage 1 Strand</option>`;
    }
    if (stage >= 3) {
        opts += `<option value="STAGE2" ${selectedSrc === 'STAGE2' ? 'selected' : ''}>Stage 2 Strand</option>`;
    }
    return opts;
}

function buildComponentOptionsHtml(src, selectedId) {
    const mat = $('#material_type').val();
    if (src === 'RM') {
        let html = '<option value="0">-- Select RM Single Wire --</option>';
        const sorted = [...PD_RM_WIRES].sort((a, b) => {
            const am = a.material_type === mat ? 0 : 1;
            const bm = b.material_type === mat ? 0 : 1;
            if (am !== bm) return am - bm;
            return a.name.localeCompare(b.name);
        });
        sorted.forEach(w => {
            const sel = (parseInt(selectedId, 10) === parseInt(w.product_id, 10)) ? 'selected' : '';
            html += `<option value="${w.product_id}" data-wt="${w.unit_wt_gm}" data-wires="1" data-dia="${w.dia_mm}" ${sel}>${w.name} (${w.dia_mm} mm • ${parseFloat(w.unit_wt_gm).toFixed(2)} gm/m)</option>`;
        });
        return html;
    } else {
        const wantStage = (src === 'STAGE2') ? 2 : 1;
        let html = `<option value="0">-- Select Stage ${wantStage} Design --</option>`;
        const list = PD_SUB_DESIGNS.filter(sd => parseInt(sd.stage_no, 10) === wantStage);
        const sorted = [...list].sort((a, b) => {
            const am = a.material_type === mat ? 0 : 1;
            const bm = b.material_type === mat ? 0 : 1;
            if (am !== bm) return am - bm;
            return a.design_code.localeCompare(b.design_code);
        });
        sorted.forEach(sd => {
            const sel = (parseInt(selectedId, 10) === parseInt(sd.id, 10)) ? 'selected' : '';
            html += `<option value="${sd.id}" data-wt="${sd.calc_wt_per_mtr_gm}" data-wires="${sd.total_wires}" data-dia="${sd.nominal_dia_mm}" ${sel}>[${sd.design_code}] ${sd.design_name} (${sd.construction}, ${sd.total_wires}w, ${parseFloat(sd.calc_wt_per_mtr_gm).toFixed(2)} gm/m)</option>`;
        });
        return html;
    }
}

function addLayerRow(prefill = null) {
    const stage = getCurrentStage();
    const rowIdx = $('#layerTbody tr').length + 1;
    const role   = prefill ? prefill.layer_role : (rowIdx === 1 ? 'Core' : (stage === 3 ? 'Outer Strands' : 'Outer Layer'));
    let src      = prefill ? prefill.component_source : (stage === 3 ? 'STAGE1' : (stage === 2 && rowIdx === 1 ? 'STAGE1' : 'RM'));
    if (stage === 1) src = 'RM';
    if (stage === 2 && src === 'STAGE2') src = 'STAGE1';

    const compId = prefill ? (src === 'RM' ? prefill.rm_product_id : prefill.sub_design_id) : 0;
    const qty    = prefill ? prefill.wire_qty : (rowIdx === 1 ? 1 : (stage === 2 ? 12 : 6));
    const lf     = prefill ? prefill.lay_factor : (rowIdx === 1 ? '1.000' : (stage === 3 ? '1.050' : '1.030'));
    const ldir   = prefill ? prefill.lay_dir : (rowIdx === 1 ? 'Straight' : 'RH');
    const note   = prefill ? (prefill.notes || '') : '';

    const roleOpts = ['Core', 'Inner Layer', 'Outer Layer', 'Outer Strands', 'Filler', 'Binder'].map(r =>
        `<option value="${r}" ${role === r ? 'selected' : ''}>${r}</option>`
    ).join('');

    const dirOpts = ['Straight', 'RH', 'LH', 'RHRL', 'LHRL'].map(d =>
        `<option value="${d}" ${ldir === d ? 'selected' : ''}>${d}</option>`
    ).join('');

    const tr = $(`
        <tr>
            <td class="row-num" style="text-align:center; font-weight:800;">${rowIdx}</td>
            <td>
                <select class="form-control layer-role-sel" name="layer_role[]">${roleOpts}</select>
            </td>
            <td>
                <select class="form-control src-sel" name="component_source[]">${buildSourceOptionsHtml(stage, src)}</select>
            </td>
            <td>
                <select class="form-control comp-sel">${buildComponentOptionsHtml(src, compId)}</select>
                <input type="hidden" class="rm-id-hid" name="rm_product_id[]" value="${src === 'RM' ? compId : 0}">
                <input type="hidden" class="sub-id-hid" name="sub_design_id[]" value="${src !== 'RM' ? compId : 0}">
            </td>
            <td>
                <input type="number" min="1" step="1" class="form-control qty-inp" name="wire_qty[]" value="${qty}">
            </td>
            <td>
                <input type="number" min="1" max="1.3" step="0.005" class="form-control lf-inp" name="lay_factor[]" value="${lf}">
            </td>
            <td>
                <select class="form-control" name="lay_dir[]">${dirOpts}</select>
            </td>
            <td style="text-align:center;"><span class="pd-calc-pill line-wires-lbl">0</span></td>
            <td style="text-align:right;"><span class="pd-calc-pill line-wt-lbl">0.00</span></td>
            <td>
                <input type="text" class="form-control" name="item_notes[]" value="${note.replace(/"/g, '&quot;')}" placeholder="Optional note">
            </td>
            <td style="text-align:center;">
                <button type="button" class="pd-btn danger-sm" onclick="removeLayerRow(this)" title="Remove Layer">✕</button>
            </td>
        </tr>
    `);

    $('#layerTbody').append(tr);
    bindRowEvents(tr);
    recalcRow(tr);
    recalcTotals();
}

function bindRowEvents(tr) {
    tr.find('.src-sel').on('change', function() {
        const src = $(this).val();
        tr.find('.comp-sel').html(buildComponentOptionsHtml(src, 0));
        tr.find('.rm-id-hid').val(0);
        tr.find('.sub-id-hid').val(0);
        recalcRow(tr);
        recalcTotals();
    });
    tr.find('.comp-sel').on('change', function() {
        const src = tr.find('.src-sel').val();
        const val = parseInt($(this).val(), 10) || 0;
        tr.find('.rm-id-hid').val(src === 'RM' ? val : 0);
        tr.find('.sub-id-hid').val(src !== 'RM' ? val : 0);
        recalcRow(tr);
        recalcTotals();
    });
    tr.find('.layer-role-sel').on('change', function() {
        if ($(this).val() === 'Core') {
            tr.find('.lf-inp').val('1.000');
        } else if (parseFloat(tr.find('.lf-inp').val()) <= 1.0) {
            tr.find('.lf-inp').val(getCurrentStage() === 3 ? '1.050' : '1.030');
        }
        recalcRow(tr);
        recalcTotals();
    });
    tr.find('.qty-inp, .lf-inp').on('input change', function() {
        recalcRow(tr);
        recalcTotals();
    });
}

function refreshRowSourceOptions(tr) {
    const stage = getCurrentStage();
    let curSrc = tr.find('.src-sel').val();
    if (stage === 1 && curSrc !== 'RM') curSrc = 'RM';
    if (stage === 2 && curSrc === 'STAGE2') curSrc = 'STAGE1';

    const curCompId = (curSrc === 'RM') ? tr.find('.rm-id-hid').val() : tr.find('.sub-id-hid').val();
    tr.find('.src-sel').html(buildSourceOptionsHtml(stage, curSrc));
    tr.find('.comp-sel').html(buildComponentOptionsHtml(curSrc, curCompId));
    tr.find('.rm-id-hid').val(curSrc === 'RM' ? curCompId : 0);
    tr.find('.sub-id-hid').val(curSrc !== 'RM' ? curCompId : 0);
    recalcRow(tr);
}

function removeLayerRow(btn) {
    $(btn).closest('tr').remove();
    $('#layerTbody tr').each(function(i) {
        $(this).find('.row-num').text(i + 1);
    });
    recalcTotals();
}

function recalcRow(tr) {
    const opt   = tr.find('.comp-sel option:selected');
    const uWt   = parseFloat(opt.data('wt')) || 0;
    const uWire = parseInt(opt.data('wires'), 10) || 0;
    const qty   = Math.max(0, parseInt(tr.find('.qty-inp').val(), 10) || 0);
    const lf    = parseFloat(tr.find('.lf-inp').val()) || 1;

    const lineWires = uWire * qty;
    const lineWt    = uWt * qty * lf;

    tr.data('lineWires', lineWires);
    tr.data('lineWt', lineWt);
    tr.find('.line-wires-lbl').text(lineWires);
    tr.find('.line-wt-lbl').text(lineWt.toFixed(2));
}

function recalcTotals() {
    let layers = 0, totalWires = 0, totalWt = 0;
    $('#layerTbody tr').each(function() {
        layers++;
        totalWires += (parseInt($(this).data('lineWires'), 10) || 0);
        totalWt    += (parseFloat($(this).data('lineWt')) || 0);
    });
    const scrapPct = parseFloat($('#scrap_allowance_pct').val()) || 0;
    const kg1000   = totalWt; // 1 gm/m == 1 kg/1000m
    const kgScrap  = kg1000 * (1 + scrapPct / 100);

    $('#sumLayers').text(layers);
    $('#sumWires').text(totalWires);
    $('#sumWtGm').text(totalWt.toFixed(2) + ' gm/m');
    $('#sumKg1000').text(kg1000.toFixed(2) + ' Kg');
    $('#sumKgScrap').text(kgScrap.toFixed(2) + ' Kg');
}

$('#productDesignForm').on('submit', function(e) {
    e.preventDefault();
    syncGradeName();
    const btn = $('#btnSaveDesign');
    const origText = btn.html();
    btn.prop('disabled', true).html('Saving...');

    $.ajax({
        url: "<?= base_url('index.php/Productdesign/save') ?>",
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false).html(origText);
            if (res && res.success) {
                if (typeof fun_message === 'function') {
                    fun_message('success', 'Saved', res.message, 'toast-bottom-right');
                } else {
                    alert(res.message);
                }
                setTimeout(function() {
                    window.location.href = "<?= site_url('Welcome/home?Productdesign/view/') ?>" + res.id;
                }, 450);
            } else {
                const msg = (res && res.message) ? res.message : 'Failed to save design.';
                if (typeof fun_message === 'function') {
                    fun_message('error', 'Error', msg, 'toast-bottom-right');
                } else {
                    alert(msg);
                }
            }
        },
        error: function() {
            btn.prop('disabled', false).html(origText);
            alert('Network error while saving Product Design.');
        }
    });
});

// Initialize Form
(function initPdBuilder() {
    $('#stageRuleHint').html(STAGE_HINTS[getCurrentStage()] || '');
    toggleFgSelector();
    syncGradeName();

    if (!PD_IS_EDIT && <?= (int)($prefill_fg_id ?? 0) ?> > 0) {
        onFgProductPick();
    }

    if (PD_INIT_ITEMS && PD_INIT_ITEMS.length > 0) {
        PD_INIT_ITEMS.forEach(item => addLayerRow(item));
    } else {
        addLayerRow();
        addLayerRow();
    }
})();
</script>
