<?php
$d1Val      = !empty($search_date1) ? $search_date1 : date('Y-m-d', strtotime('-29 days'));
$d2Val      = !empty($search_date2) ? $search_date2 : date('Y-m-d');
$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$monthStart = date('Y-m-01');
?>
<style>
.el-page { padding: 4px 2px 26px; color: var(--erp-text); }
.el-hero {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 15px 20px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    box-shadow: var(--erp-shadow);
}
.el-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
.el-hero .sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
.el-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12px; font-weight: 700;
    cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
}
.el-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
.el-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.el-btn.success { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
.el-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

.el-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 14px 16px; margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.el-presets {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    padding-bottom: 10px; margin-bottom: 11px; border-bottom: 1px dashed var(--erp-border);
}
.el-chip {
    border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    border-radius: 20px; padding: 4px 11px; font-size: 11.5px; font-weight: 700; cursor: pointer;
}
.el-chip.active, .el-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }
.el-fgrid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr));
    gap: 10px 12px; align-items: end;
}
.el-fgrid label {
    display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase;
    color: var(--erp-text-label); margin-bottom: 4px;
}
.el-fgrid .form-control {
    height: 35px; font-size: 12px; border-radius: 8px;
    background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important;
}
</style>

<div class="main-content el-page">
    <div class="el-hero">
        <div>
            <h3><i class="i-Flash text-warning"></i> Daily Gate Energy Meter Reading Report</h3>
            <div class="sub">Daily electricity consumption (kWh), Power Factor, Peak Demand, DG Backup &amp; Specific Energy comparison vs Wire Production (kWh/Kg).</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?php echo base_url('index.php/Welcome/home?Welcome/energy_dashboard'); ?>" class="el-btn info">📊 Energy Dashboard (30-Day Graph)</a>
            <button type="button" onclick="fun_export_xls()" class="el-btn success">📥 Export Excel</button>
            <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_meter_reading'); ?>" class="el-btn primary">＋ Add Gate Reading</a>
        </div>
    </div>

    <div class="el-card">
        <div class="el-presets">
            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
                <span style="font-size:11px; font-weight:700; text-transform:uppercase; color:var(--erp-text-muted);">Quick Range:</span>
                <button type="button" class="el-chip" onclick="setEngRange('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>', this)">Last 7 Days</button>
                <button type="button" class="el-chip active" onclick="setEngRange('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>', this)">Last 30 Days</button>
                <button type="button" class="el-chip" onclick="setEngRange('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>', this)">This Month</button>
            </div>
            <button type="button" class="el-btn" style="padding:4px 10px; font-size:11.5px;" onclick="resetEngFilters()">↺ Reset</button>
        </div>

        <div class="el-fgrid">
            <div class="fg">
                <label>From Date</label>
                <input type="date" class="form-control el-auto" id="el_date1" value="<?php echo htmlspecialchars($d1Val); ?>">
            </div>
            <div class="fg">
                <label>To Date</label>
                <input type="date" class="form-control el-auto" id="el_date2" value="<?php echo htmlspecialchars($d2Val); ?>">
            </div>
            <div class="fg">
                <label>Meter</label>
                <select class="form-control el-auto" id="el_meter">
                    <option value="">All Meters</option>
                    <?php foreach (($meters ?? []) as $m): ?>
                        <option value="<?php echo htmlspecialchars($m); ?>"><?php echo htmlspecialchars($m); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Search Remarks / Recorded By</label>
                <input type="text" class="form-control el-enter" id="el_search" placeholder="Search...">
            </div>
            <div class="fg">
                <button type="button" class="el-btn primary w-100" style="height:35px;" onclick="loadEnergyReport()">🔍 Filter</button>
            </div>
        </div>
    </div>

    <div class="el-card">
        <div id="table_show">
            <?php $this->load->view('maintenance/reading/show_table', array('res2' => $res2 ?? array())); ?>
        </div>
    </div>
</div>

<script>
function setEngRange(d1, d2, btn) {
    $('#el_date1').val(d1);
    $('#el_date2').val(d2);
    $('.el-chip').removeClass('active');
    if (btn) $(btn).addClass('active');
    loadEnergyReport();
}
function resetEngFilters() {
    $('#el_date1').val('<?php echo $last30Ymd; ?>');
    $('#el_date2').val('<?php echo $todayYmd; ?>');
    $('#el_meter, #el_search').val('');
    loadEnergyReport();
}
function loadEnergyReport() {
    $('#table_show').css('opacity', '0.5');
    $.post("<?php echo base_url('index.php/Maintenance/list_meter_reading'); ?>", {
        search_date1: $('#el_date1').val(),
        search_date2: $('#el_date2').val(),
        meter_name:   $('#el_meter').val(),
        search_text:  $('#el_search').val(),
        search1:      1
    }, function(html) {
        $('#table_show').html(html).css('opacity', '1');
    });
}
function deleteEnergyRow(id, dt) {
    if (!confirm('Delete energy reading for ' + dt + '?')) return;
    $.post("<?php echo base_url('index.php/Maintenance/meter_reading_delete'); ?>", { id: id }, function(res) {
        if (res && res.success) {
            if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
            loadEnergyReport();
        }
    }, 'json');
}
$(document).off('change.elAuto').on('change.elAuto', '.el-auto', loadEnergyReport);
$(document).off('keypress.elEnt').on('keypress.elEnt', '.el-enter', function(e) {
    if (e.which === 13) { e.preventDefault(); loadEnergyReport(); }
});
</script>
