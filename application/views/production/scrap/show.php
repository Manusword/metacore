<?php
$d1Val      = !empty($search_date1) ? $search_date1 : date('Y-m-01');
$d2Val      = !empty($search_date2) ? $search_date2 : date('Y-m-d');
$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$monthStart = date('Y-m-01');
$prevStart  = date('Y-m-01', strtotime('first day of last month'));
$prevEnd    = date('Y-m-t', strtotime('last day of last month'));

$stages  = ['Bobbin Winding', 'Stranding', 'Rope Closing', 'Rewinding / Spooling', 'QC Testing / Cutting', 'Other'];
$reasons = ['Wire Breakage', 'Bobbin Tail / End Piece', 'Setup / Size Changeover', 'Loose Lay / Birdcaging', 'Surface / Rust / Zinc Defect', 'Tensile / QC Reject', 'Tangled / Overrun', 'Other'];
$disps   = ['In Scrap Yard', 'Sent for Sale', 'Reworked'];
?>

<style>
.scl-page { padding: 4px 2px 26px; color: var(--erp-text); }
.scl-hero {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 15px 20px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    box-shadow: var(--erp-shadow);
}
.scl-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
.scl-hero .sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
.scl-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
    cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    transition: all 0.15s ease;
}
.scl-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
.scl-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.scl-btn.success { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
.scl-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

.scl-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 14px 16px; margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.scl-presets {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    padding-bottom: 10px; margin-bottom: 11px; border-bottom: 1px dashed var(--erp-border);
}
.scl-chip {
    border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    border-radius: 20px; padding: 4px 11px; font-size: 11.5px; font-weight: 700; cursor: pointer;
}
.scl-chip.active, .scl-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }
.scl-fgrid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 10px 12px; align-items: end;
}
.scl-fgrid label {
    display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase;
    color: var(--erp-text-label); margin-bottom: 4px;
}
.scl-fgrid .form-control {
    height: 35px; font-size: 12px; border-radius: 8px;
    background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important;
}
</style>

<div class="main-content scl-page">
    <div class="scl-hero">
        <div>
            <h3><i class="i-Trash-with-Men text-danger"></i> Wire Rope &amp; Strand — Scrap Register &amp; Loss Report</h3>
            <div class="sub">Complete tracking of Scrap Yard entries + Shift Production Run scrap, SS vs GI recovery value, machine &amp; root-cause analysis.</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?php echo base_url('index.php/Welcome/home?Welcome/production_dashboard'); ?>" class="scl-btn info">📊 Production Dashboard</a>
            <button type="button" onclick="fun_export_xls()" class="scl-btn success">📥 Export Excel</button>
            <a href="<?php echo base_url('index.php/Welcome/home?Production/add_scrap'); ?>" class="scl-btn primary">＋ Add Scrap Entry</a>
        </div>
    </div>

    <div class="scl-card">
        <div class="scl-presets">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                <span style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">Quick Range:</span>
                <button type="button" class="scl-chip" onclick="setScrapRange('<?php echo $todayYmd; ?>','<?php echo $todayYmd; ?>', this)">Today</button>
                <button type="button" class="scl-chip" onclick="setScrapRange('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>', this)">Last 7 Days</button>
                <button type="button" class="scl-chip active" onclick="setScrapRange('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>', this)">This Month</button>
                <button type="button" class="scl-chip" onclick="setScrapRange('<?php echo $prevStart; ?>','<?php echo $prevEnd; ?>', this)">Last Month</button>
            </div>
            <button type="button" class="scl-btn" style="padding:4px 10px; font-size:11.5px;" onclick="resetScrapFilters()">↺ Reset</button>
        </div>

        <div class="scl-fgrid">
            <div class="fg">
                <label>From Date</label>
                <input type="date" class="form-control scl-auto" id="scl_date1" value="<?php echo htmlspecialchars($d1Val); ?>">
            </div>
            <div class="fg">
                <label>To Date</label>
                <input type="date" class="form-control scl-auto" id="scl_date2" value="<?php echo htmlspecialchars($d2Val); ?>">
            </div>
            <div class="fg">
                <label>Machine</label>
                <select class="form-control scl-auto" id="scl_mc_no">
                    <option value="">All Machines</option>
                    <?php foreach (($machines ?? []) as $m): ?>
                        <option value="<?php echo (int)$m['mc_id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Material (SS / GI)</label>
                <select class="form-control scl-auto" id="scl_material">
                    <option value="">All (SS &amp; GI)</option>
                    <option value="SS">SS (Stainless Steel)</option>
                    <option value="GI">GI (Galvanized Iron)</option>
                </select>
            </div>
            <div class="fg">
                <label>Grade</label>
                <select class="form-control scl-auto" id="scl_grade">
                    <option value="">All Grades</option>
                    <?php foreach (($grade ?? []) as $g): ?>
                        <option value="<?php echo (int)$g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Process Stage</label>
                <select class="form-control scl-auto" id="scl_stage">
                    <option value="">All Stages</option>
                    <?php foreach ($stages as $st): ?>
                        <option value="<?php echo htmlspecialchars($st); ?>"><?php echo htmlspecialchars($st); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Scrap Reason</label>
                <select class="form-control scl-auto" id="scl_reason">
                    <option value="">All Reasons</option>
                    <?php foreach ($reasons as $rs): ?>
                        <option value="<?php echo htmlspecialchars($rs); ?>"><?php echo htmlspecialchars($rs); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Disposition</label>
                <select class="form-control scl-auto" id="scl_disp">
                    <option value="">All</option>
                    <?php foreach ($disps as $dp): ?>
                        <option value="<?php echo htmlspecialchars($dp); ?>"><?php echo htmlspecialchars($dp); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Search</label>
                <input type="text" class="form-control scl-enter" id="scl_search" placeholder="Scrap #, Plan, Dia...">
            </div>
            <div class="fg">
                <button type="button" class="scl-btn primary w-100" style="height:35px;" onclick="loadScrapReport()">🔍 Filter</button>
            </div>
        </div>
    </div>

    <div class="scl-card">
        <div id="table_show">
            <?php $this->load->view('production/scrap/show_table', array(
                'res2'           => $res2 ?? array(),
                'prod_run_scrap' => $prod_run_scrap ?? array(),
            )); ?>
        </div>
    </div>
</div>

<script>
function setScrapRange(d1, d2, btn) {
    $('#scl_date1').val(d1);
    $('#scl_date2').val(d2);
    $('.scl-chip').removeClass('active');
    if (btn) $(btn).addClass('active');
    loadScrapReport();
}
function resetScrapFilters() {
    $('#scl_date1').val('<?php echo $monthStart; ?>');
    $('#scl_date2').val('<?php echo $todayYmd; ?>');
    $('#scl_mc_no, #scl_material, #scl_grade, #scl_stage, #scl_reason, #scl_disp, #scl_search').val('');
    loadScrapReport();
}
function loadScrapReport() {
    $('#table_show').css('opacity', '0.5');
    $.post("<?php echo base_url('index.php/Production/scrap_list'); ?>", {
        search_date1:   $('#scl_date1').val(),
        search_date2:   $('#scl_date2').val(),
        mc_no:          $('#scl_mc_no').val(),
        material_type:  $('#scl_material').val(),
        grade:          $('#scl_grade').val(),
        process_stage:  $('#scl_stage').val(),
        scrap_category: $('#scl_reason').val(),
        disposition:    $('#scl_disp').val(),
        search_text:    $('#scl_search').val(),
        search1:        1
    }, function(html) {
        $('#table_show').html(html).css('opacity', '1');
    });
}
function deleteScrapRow(id, code) {
    if (!confirm('Delete scrap entry ' + (code || ('#' + id)) + '?')) return;
    $.post("<?php echo base_url('index.php/Production/scrap_delete'); ?>", { scrap_id: id }, function(res) {
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
            loadScrapReport();
        }
    }, 'json');
}
$(document).off('change.sclAuto').on('change.sclAuto', '.scl-auto', loadScrapReport);
$(document).off('keypress.sclEnt').on('keypress.sclEnt', '.scl-enter', function(e) {
    if (e.which === 13) { e.preventDefault(); loadScrapReport(); }
});
</script>
