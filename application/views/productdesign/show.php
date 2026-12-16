<?php
$kpis = $kpis ?? [];
$totalDesigns = (int)($kpis['total_designs'] ?? 0);
$fgDesigns    = (int)($kpis['fg_designs'] ?? 0);
$semiDesigns  = (int)($kpis['semi_designs'] ?? 0);
$s1Count      = (int)($kpis['stage1_count'] ?? 0);
$s2Count      = (int)($kpis['stage2_count'] ?? 0);
$s3Count      = (int)($kpis['stage3_count'] ?? 0);
$fgCatalog    = (int)($kpis['total_fg_catalog'] ?? 0);
$fgCovered    = (int)($kpis['covered_fg_catalog'] ?? 0);
$missingFg    = $kpis['missing_fg'] ?? [];
$activeTab    = $filters['tab'] ?? 'all';
?>

<style>
.pd-list-page {
    padding: 4px 2px 26px;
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

.pd-kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.pd-kpi {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 12px;
    padding: 12px 15px;
}
.pd-kpi .k-lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--erp-muted);
}
.pd-kpi .k-val {
    font-size: 22px;
    font-weight: 800;
    color: var(--erp-text);
    margin-top: 2px;
}
.pd-kpi.green .k-val  { color: #10b981; }
.pd-kpi.blue .k-val   { color: #3b82f6; }
.pd-kpi.purple .k-val { color: #8b5cf6; }
.pd-kpi.amber .k-val  { color: #f59e0b; }

.pd-cov-banner {
    border-radius: 12px;
    padding: 11px 16px;
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    font-size: 12.5px;
}
.pd-cov-banner.ok {
    background: rgba(16, 185, 129, 0.12);
    border: 1px solid rgba(16, 185, 129, 0.35);
    color: var(--erp-text);
}
.pd-cov-banner.warn {
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.40);
    color: var(--erp-text);
}

.pd-tabs-wrap {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 14px;
}
.pd-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px dashed var(--erp-border);
}
.pd-tab {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 9px;
    padding: 6px 13px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
}
.pd-tab:hover { border-color: var(--erp-accent, #e37209); color: var(--erp-accent, #e37209); }
.pd-tab.active {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #fff;
}
.pd-fgrid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(170px, 1fr));
    gap: 10px;
    align-items: end;
}
.pd-fgrid .fg label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--erp-muted);
    margin-bottom: 4px;
}
.pd-fgrid .fg .form-control {
    height: 35px;
    font-size: 12.5px;
    background: var(--erp-input-bg, var(--erp-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    border-radius: 8px;
}

.pd-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 16px;
}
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
    padding: 8px 7px;
    vertical-align: middle;
}
.pd-tbl tbody tr:nth-child(even) td { background: rgba(148, 163, 184, 0.04); }
.pd-tbl tbody tr:hover td { background: rgba(227, 114, 9, 0.07); }

.pd-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 8px;
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 800;
    white-space: nowrap;
}
.pd-pill.s1     { background: rgba(16, 185, 129, 0.16); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.35); }
.pd-pill.s2     { background: rgba(59, 130, 246, 0.16); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.35); }
.pd-pill.s3     { background: rgba(139, 92, 246, 0.16); color: #8b5cf6; border: 1px solid rgba(139, 92, 246, 0.35); }
.pd-pill.fg     { background: rgba(227, 114, 9, 0.16);  color: #e37209; border: 1px solid rgba(227, 114, 9, 0.35); }
.pd-pill.semi   { background: rgba(148, 163, 184, 0.16); color: var(--erp-muted); border: 1px solid var(--erp-border); }
.pd-pill.ss     { background: rgba(6, 182, 212, 0.16); color: #06b6d4; border: 1px solid rgba(6, 182, 212, 0.35); }
.pd-pill.gi     { background: rgba(245, 158, 11, 0.16); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.35); }
.pd-pill.active { background: rgba(16, 185, 129, 0.16); color: #10b981; }
.pd-pill.inact  { background: rgba(239, 68, 68, 0.16); color: #ef4444; }

.pd-recipe-chip {
    display: inline-block;
    font-size: 11px;
    padding: 2px 7px;
    margin: 2px 3px 2px 0;
    border-radius: 5px;
    background: var(--erp-input-bg, var(--erp-bg));
    border: 1px solid var(--erp-border);
    color: var(--erp-text);
}
.pd-act-btn {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 6px;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}
.pd-act-btn:hover { border-color: var(--erp-accent, #e37209); color: var(--erp-accent, #e37209); }
.pd-act-btn.del:hover { border-color: #ef4444; color: #ef4444; }
</style>

<div class="main-content pd-list-page">
    <div class="pd-hero">
        <div>
            <h3><i class="i-Structure text-warning"></i> Product Design &amp; Multi-Stage Wire Rope BOM</h3>
            <div class="sub">Complete 3-stage wire construction master — Stage 1 Primary Strands, Stage 2 Compound Strands, and Stage 3 Final Wire Ropes.</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?= site_url('Welcome/home?Productdesign/add') ?>" class="pd-btn primary">＋ New Product Design</a>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="pd-kpis">
        <div class="pd-kpi">
            <div class="k-lbl">Total Designs</div>
            <div class="k-val"><?= $totalDesigns ?></div>
        </div>
        <div class="pd-kpi green">
            <div class="k-lbl">FG Catalog Coverage</div>
            <div class="k-val"><?= $fgCovered ?> / <?= $fgCatalog ?></div>
        </div>
        <div class="pd-kpi amber">
            <div class="k-lbl">Sellable FG Designs</div>
            <div class="k-val"><?= $fgDesigns ?></div>
        </div>
        <div class="pd-kpi green">
            <div class="k-lbl">Stage 1 (Primary)</div>
            <div class="k-val"><?= $s1Count ?></div>
        </div>
        <div class="pd-kpi blue">
            <div class="k-lbl">Stage 2 (Compound)</div>
            <div class="k-val"><?= $s2Count ?></div>
        </div>
        <div class="pd-kpi purple">
            <div class="k-lbl">Stage 3 (Final Rope)</div>
            <div class="k-val"><?= $s3Count ?></div>
        </div>
    </div>

    <!-- FG Coverage Banner -->
    <?php if (empty($missingFg)): ?>
        <div class="pd-cov-banner ok">
            <div>✅ <strong>100% FG Coverage!</strong> All <strong><?= $fgCatalog ?></strong> sellable FG products in Product Master have active wire designs ready for production.</div>
        </div>
    <?php else: ?>
        <div class="pd-cov-banner warn">
            <div>
                ⚠️ <strong><?= count($missingFg) ?> FG Product(s) pending design:</strong>
                <?php foreach ($missingFg as $mf): ?>
                    <a href="<?= site_url('Welcome/home?Productdesign/add?fg_id=' . (int)$mf['product_id']) ?>" class="pd-recipe-chip" style="text-decoration:none; font-weight:700;">
                        ＋ <?= htmlspecialchars($mf['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Tabs & Filter Bar -->
    <div class="pd-tabs-wrap">
        <input type="hidden" id="pd_tab" value="<?= htmlspecialchars($activeTab) ?>">
        <div class="pd-tabs" id="pdTabs">
            <button type="button" class="pd-tab <?= $activeTab === 'all' ? 'active' : '' ?>" data-tab="all" onclick="switchPdTab(this)">All Designs (<?= $totalDesigns ?>)</button>
            <button type="button" class="pd-tab <?= $activeTab === 'fg' ? 'active' : '' ?>" data-tab="fg" onclick="switchPdTab(this)">🏷 Sellable FG Only (<?= $fgDesigns ?>)</button>
            <button type="button" class="pd-tab <?= $activeTab === 'stage1' ? 'active' : '' ?>" data-tab="stage1" onclick="switchPdTab(this)">🟢 Stage 1: Primary Strand (<?= $s1Count ?>)</button>
            <button type="button" class="pd-tab <?= $activeTab === 'stage2' ? 'active' : '' ?>" data-tab="stage2" onclick="switchPdTab(this)">🔵 Stage 2: Compound Strand (<?= $s2Count ?>)</button>
            <button type="button" class="pd-tab <?= $activeTab === 'stage3' ? 'active' : '' ?>" data-tab="stage3" onclick="switchPdTab(this)">🟣 Stage 3: Final Rope (<?= $s3Count ?>)</button>
            <button type="button" class="pd-tab <?= $activeTab === 'semi' ? 'active' : '' ?>" data-tab="semi" onclick="switchPdTab(this)">⚙ Intermediate Strands (<?= $semiDesigns ?>)</button>
        </div>

        <div class="pd-fgrid">
            <div class="fg">
                <label>Search Code / Product / Construction</label>
                <input type="text" class="form-control pd-enter" id="pd_search" placeholder="e.g. 1x19, 7x7, 3.10, PD-S2...">
            </div>
            <div class="fg">
                <label>Material</label>
                <select class="form-control pd-auto" id="pd_material">
                    <option value="">All (SS &amp; GI)</option>
                    <option value="SS">SS (Stainless Steel)</option>
                    <option value="GI">GI (Galvanized Iron)</option>
                </select>
            </div>
            <div class="fg">
                <label>Grade</label>
                <select class="form-control pd-auto" id="pd_grade">
                    <option value="">All Grades</option>
                    <?php foreach ($grades as $g): ?>
                        <option value="<?= (int)$g['id'] ?>"><?= htmlspecialchars($g['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Status</label>
                <select class="form-control pd-auto" id="pd_status">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Draft">Draft</option>
                    <option value="Inactive">Inactive</option>
                </select>
            </div>
            <div class="fg" style="display:flex; gap:6px;">
                <button type="button" class="pd-btn primary flex-fill justify-content-center" style="height:35px;" onclick="loadPdList()">🔍 Filter</button>
                <button type="button" class="pd-btn justify-content-center" style="height:35px;" onclick="resetPdFilters()">↺</button>
            </div>
        </div>
    </div>

    <!-- Table Card -->
    <div class="pd-card">
        <div id="pdTableContainer">
            <?php $this->load->view('productdesign/show_table', ['designs' => $designs]); ?>
        </div>
    </div>
</div>

<script>
function switchPdTab(btn) {
    $('#pdTabs .pd-tab').removeClass('active');
    $(btn).addClass('active');
    $('#pd_tab').val(btn.getAttribute('data-tab'));
    loadPdList();
}

function resetPdFilters() {
    $('#pd_search').val('');
    $('#pd_material, #pd_grade, #pd_status').val('');
    loadPdList();
}

function loadPdList() {
    $('#pdTableContainer').css('opacity', '0.5');
    $.post("<?= base_url('index.php/Productdesign/list_ajax') ?>", {
        tab:           $('#pd_tab').val(),
        search:        $('#pd_search').val(),
        material_type: $('#pd_material').val(),
        grade_id:      $('#pd_grade').val(),
        status:        $('#pd_status').val()
    }, function(html) {
        $('#pdTableContainer').html(html).css('opacity', '1');
    });
}

function deletePd(id, code) {
    if (!confirm('Delete Product Design ' + code + '?')) return;
    $.post("<?= base_url('index.php/Productdesign/delete/') ?>" + id, {}, function(res) {
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
            loadPdList();
        } else {
            const msg = (res && res.message) ? res.message : 'Unable to delete.';
            if (typeof fun_message === 'function') fun_message('warning', 'Blocked', msg, 'toast-bottom-right');
            else alert(msg);
        }
    }, 'json');
}

function togglePdStatus(id) {
    $.post("<?= base_url('index.php/Productdesign/toggle_status/') ?>" + id, {}, function(res) {
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Updated', res.message, 'toast-bottom-right');
            loadPdList();
        }
    }, 'json');
}

$(document).off('keypress.pdEnter').on('keypress.pdEnter', '.pd-enter', function(e) {
    if (e.which === 13) { e.preventDefault(); loadPdList(); }
});
$(document).off('change.pdAuto').on('change.pdAuto', '.pd-auto', function() {
    loadPdList();
});
</script>
