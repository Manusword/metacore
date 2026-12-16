<?php
$canEdit = $this->Company->checkPermission3("Hr/show_all_unit");
$defaultUnit = '';

if (!$canEdit) {
    $login_emp_code = $this->session->userdata('login_emp_code');
    $basicDetails   = $this->Hrmodel->get_emp_details_with_emp_code($login_emp_code);
    $defaultUnit    = $basicDetails[0]['company_role'] ?? '';
}

$menuaccess = $this->Base->get_menu_access_of_role() ?? [];
$visibleCompanies = [];

if ($canEdit) {
    $visibleCompanies = is_array($con) ? $con : [];
} elseif (!empty($menuaccess)) {
    foreach ((is_array($con) ? $con : []) as $c) {
        if (in_array($c['name'], $menuaccess, true)) {
            $visibleCompanies[] = $c;
        }
    }
} elseif ($defaultUnit) {
    $visibleCompanies[] = ['name' => $defaultUnit];
}

$todayYmd     = date('Y-m-d');
$yesterdayYmd = date('Y-m-d', strtotime('-1 day'));
$last7Ymd     = date('Y-m-d', strtotime('-6 days'));
$monthStart   = date('Y-m-01');
$d1Val        = !empty($search_date1) ? $search_date1 : $todayYmd;
$d2Val        = !empty($search_date2) ? $search_date2 : $todayYmd;
?>

<style>
.hr-punch-page {
    padding: 4px 2px 24px;
    color: var(--erp-text);
}
.hr-punch-hero {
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
.hr-punch-hero h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
    color: var(--erp-text);
    display: flex;
    align-items: center;
    gap: 9px;
}
.hr-punch-hero .sub {
    font-size: 12.5px;
    color: var(--erp-muted);
    margin-top: 3px;
}
.hr-punch-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
}
.hr-p-btn {
    border: 1px solid var(--erp-border);
    background: var(--erp-surface, var(--erp-card-bg));
    color: var(--erp-text);
    border-radius: 9px;
    padding: 7px 13px;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all .15s ease;
    text-decoration: none;
}
.hr-p-btn:hover {
    border-color: var(--erp-accent, #e37209);
    color: var(--erp-accent, #e37209);
}
.hr-p-btn.primary {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #fff;
}
.hr-p-btn.primary:hover { filter: brightness(1.06); color: #fff; }
.hr-p-btn.success {
    background: rgba(16, 185, 129, 0.14);
    border-color: rgba(16, 185, 129, 0.45);
    color: #10b981;
}
.hr-p-btn.success:hover { background: #10b981; color: #fff; }
.hr-p-btn.info {
    background: rgba(59, 130, 246, 0.14);
    border-color: rgba(59, 130, 246, 0.45);
    color: #3b82f6;
}
.hr-p-btn.info:hover { background: #3b82f6; color: #fff; }

.hr-punch-filter-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 18px 14px;
    margin-bottom: 14px;
}
.hr-punch-presets {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 12px;
    padding-bottom: 10px;
    border-bottom: 1px dashed var(--erp-border);
}
.hr-preset-group {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
}
.hr-preset-lbl {
    font-size: 11.5px;
    font-weight: 700;
    color: var(--erp-muted);
    text-transform: uppercase;
    letter-spacing: 0.4px;
    margin-right: 4px;
}
.hr-preset-chip {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 20px;
    padding: 4px 11px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
}
.hr-preset-chip:hover,
.hr-preset-chip.active {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #fff;
}
.hr-punch-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
    gap: 10px 12px;
    align-items: end;
}
.hr-punch-grid .fg label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: var(--erp-muted);
    margin-bottom: 4px;
}
.hr-punch-grid .fg .form-control {
    height: 36px;
    font-size: 12.5px;
    background: var(--erp-input-bg, var(--erp-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    border-radius: 8px;
    padding: 4px 9px;
}
.hr-punch-grid .fg .form-control:focus {
    border-color: var(--erp-accent, #e37209) !important;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}

.hr-punch-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
}

/* KPI Strip */
.hr-punch-kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.hr-kpi-box {
    background: var(--erp-input-bg, var(--erp-bg));
    border: 1px solid var(--erp-border);
    border-radius: 11px;
    padding: 11px 14px;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.hr-kpi-box .k-lbl {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    color: var(--erp-muted);
}
.hr-kpi-box .k-val {
    font-size: 21px;
    font-weight: 800;
    color: var(--erp-text);
    line-height: 1.15;
}
.hr-kpi-box.green .k-val  { color: #10b981; }
.hr-kpi-box.red .k-val    { color: #ef4444; }
.hr-kpi-box.amber .k-val  { color: #f59e0b; }
.hr-kpi-box.blue .k-val   { color: #3b82f6; }
.hr-kpi-box.purple .k-val { color: #8b5cf6; }

/* Punch Table */
.hr-punch-tbl-wrap {
    overflow-x: auto;
    border: 1px solid var(--erp-border);
    border-radius: 10px;
}
.hr-punch-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    margin: 0 !important;
    color: var(--erp-text);
}
.hr-punch-tbl thead th {
    background: var(--erp-table-head, var(--erp-input-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    padding: 8px 7px !important;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    white-space: nowrap;
    vertical-align: middle;
}
.hr-punch-tbl tbody td {
    border: 1px solid var(--erp-border) !important;
    padding: 7px 7px !important;
    vertical-align: middle;
    color: var(--erp-text);
    background: transparent !important;
}
.hr-punch-tbl tbody tr:nth-child(even) td {
    background: rgba(148, 163, 184, 0.04) !important;
}
.hr-punch-tbl tbody tr:hover td {
    background: rgba(227, 114, 9, 0.07) !important;
}
.hr-punch-tbl tbody tr.row-alert td {
    background: rgba(239, 68, 68, 0.09) !important;
}
.hr-emp-av {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(227, 114, 9, 0.16);
    color: var(--erp-accent, #e37209);
    font-weight: 800;
    font-size: 12.5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(227, 114, 9, 0.35);
    overflow: hidden;
    flex-shrink: 0;
}
.hr-emp-av img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.hr-pill {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10.5px;
    font-weight: 800;
    white-space: nowrap;
}
.hr-pill.green  { background: rgba(16, 185, 129, 0.16); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.35); }
.hr-pill.red    { background: rgba(239, 68, 68, 0.16);  color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.35); }
.hr-pill.amber  { background: rgba(245, 158, 11, 0.16); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.35); }
.hr-pill.blue   { background: rgba(59, 130, 246, 0.15); color: #3b82f6; border: 1px solid rgba(59, 130, 246, 0.35); }
.hr-pill.purple { background: rgba(139, 92, 246, 0.16); color: #8b5cf6; border: 1px solid rgba(139, 92, 246, 0.35); }
.hr-pill.muted  { background: rgba(148, 163, 184, 0.15); color: var(--erp-muted); border: 1px solid var(--erp-border); }
.hr-sub-txt {
    font-size: 11px;
    color: var(--erp-muted);
    display: block;
    line-height: 1.3;
}
.hr-time-main {
    font-weight: 700;
    font-size: 12px;
    color: var(--erp-text);
    white-space: nowrap;
}
.hr-range-banner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
    font-size: 12.5px;
    color: var(--erp-muted);
}
.hr-range-banner strong {
    color: var(--erp-text);
}
</style>

<div class="main-content hr-punch-page">
    <!-- Hero Header -->
    <div class="hr-punch-hero">
        <div>
            <h3><i class="i-Clock text-warning"></i> Attendance Punching Details Report</h3>
            <div class="sub">Track biometric &amp; manual in/out punches, late arrivals, early outs, shift timings, and overtime hours.</div>
        </div>
        <div class="hr-punch-actions">
            <a href="<?= site_url('Welcome/home?Hr/att_entry') ?>" class="hr-p-btn">
                <i class="i-Add-User"></i> Attendance Entry
            </a>
            <button type="button" class="hr-p-btn success" onclick="fun_export_xls()">
                <i class="i-File-Excel"></i> Export Excel
            </button>
            <button type="button" class="hr-p-btn info" onclick="openPunchPrintNewTab()">
                <i class="i-Billing"></i> Print (New Tab)
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="hr-punch-filter-card">
        <div class="hr-punch-presets">
            <div class="hr-preset-group">
                <span class="hr-preset-lbl">Quick Range:</span>
                <button type="button" class="hr-preset-chip active" data-range="today" onclick="setPunchRange('<?= $todayYmd ?>','<?= $todayYmd ?>', this)">Today</button>
                <button type="button" class="hr-preset-chip" data-range="yesterday" onclick="setPunchRange('<?= $yesterdayYmd ?>','<?= $yesterdayYmd ?>', this)">Yesterday</button>
                <button type="button" class="hr-preset-chip" data-range="last7" onclick="setPunchRange('<?= $last7Ymd ?>','<?= $todayYmd ?>', this)">Last 7 Days</button>
                <button type="button" class="hr-preset-chip" data-range="month" onclick="setPunchRange('<?= $monthStart ?>','<?= $todayYmd ?>', this)">This Month</button>
            </div>
            <button type="button" class="hr-p-btn" style="padding:4px 10px;font-size:11.5px;" onclick="resetPunchFilters()">
                ↺ Reset Filters
            </button>
        </div>

        <div class="hr-punch-grid">
            <div class="fg">
                <label>From Date</label>
                <input type="date" class="form-control punch-enter" id="search_date1" name="search_date1" value="<?= htmlspecialchars($d1Val) ?>" required>
            </div>
            <div class="fg">
                <label>To Date</label>
                <input type="date" class="form-control punch-enter" id="search_date2" name="search_date2" value="<?= htmlspecialchars($d2Val) ?>" required>
            </div>
            <div class="fg">
                <label>Employee Name</label>
                <input type="text" class="form-control punch-enter" id="name1" placeholder="Type name...">
            </div>
            <div class="fg">
                <label>Emp Code</label>
                <input type="text" class="form-control punch-enter" id="emp_code" name="emp_code" placeholder="e.g. EMP1001">
            </div>
            <div class="fg">
                <label>Bio Code</label>
                <input type="text" class="form-control punch-enter" id="bio_id1" placeholder="e.g. 1001">
            </div>
            <div class="fg">
                <label>Department</label>
                <select class="form-control" id="dept">
                    <option value="">All Departments</option>
                    <?php foreach ((is_array($dept) ? $dept : []) as $d): ?>
                        <option <?= (!empty($def_dept) && $d['department_id'] == $def_dept) ? 'selected' : '' ?> value="<?= htmlspecialchars($d['department_id']) ?>">
                            <?= htmlspecialchars($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Shift</label>
                <select class="form-control" id="shift">
                    <option value="">All Shifts</option>
                    <?php foreach ((is_array($shifts) ? $shifts : []) as $s): ?>
                        <option value="<?= htmlspecialchars($s['shift_code']) ?>">
                            <?= htmlspecialchars($s['shift_code'] . ' (' . $s['in_time'] . '-' . $s['out_time_ot'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Status / Filter</label>
                <select class="form-control" id="duty_type_filter">
                    <option value="">All Punches</option>
                    <option value="P">Present (P)</option>
                    <option value="HA">Half Day (HA)</option>
                    <option value="A">Absent (A)</option>
                    <option value="R">Rest / Weekly Off (R)</option>
                    <option value="L">Leave (L)</option>
                    <option value="LATE">Late Arrivals (&gt;5m)</option>
                    <option value="OT">With Overtime (OT)</option>
                </select>
            </div>
            <div class="fg">
                <label>Payroll Unit</label>
                <select class="form-control" name="company_role1" id="company_role1">
                    <?php if ($canEdit): ?>
                        <option value="">All Payroll Units</option>
                        <?php foreach ($visibleCompanies as $d): ?>
                            <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php if (!empty($visibleCompanies)): ?>
                            <?php foreach ($visibleCompanies as $d): ?>
                                <option value="<?= htmlspecialchars($d['name']) ?>" selected><?= htmlspecialchars($d['name']) ?></option>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <option value="<?= htmlspecialchars($defaultUnit) ?>" selected><?= htmlspecialchars($defaultUnit) ?></option>
                        <?php endif; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="fg">
                <label>Working Unit</label>
                <select class="form-control" id="search_plant">
                    <option value="">All Working Units</option>
                    <?php foreach ((is_array($con) ? $con : []) as $d): ?>
                        <option value="<?= htmlspecialchars($d['name']) ?>"><?= htmlspecialchars($d['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <button type="button" id="att_punch_search2" class="hr-p-btn primary w-100 justify-content-center" style="height:36px;">
                    <i class="i-Magnifi-Glass1"></i> Search Punches
                </button>
            </div>
        </div>
    </div>

    <!-- Results Card -->
    <div class="hr-punch-card">
        <div id="table_show">
            <?php $this->load->view('hr/punch/show_table', [
                'res2'             => $res2 ?? [],
                'date_range_label' => $date_range_label ?? date('d-m-Y'),
            ]); ?>
        </div>
    </div>
</div>

<script>
function setPunchRange(d1, d2, btn) {
    $('#search_date1').val(d1);
    $('#search_date2').val(d2);
    $('.hr-preset-chip').removeClass('active');
    if (btn) $(btn).addClass('active');
    $('#att_punch_search2').trigger('click');
}

function resetPunchFilters() {
    $('#search_date1').val('<?= $todayYmd ?>');
    $('#search_date2').val('<?= $todayYmd ?>');
    $('#name1, #emp_code, #bio_id1').val('');
    $('#dept, #shift, #duty_type_filter, #search_plant').val('');
    if ($('#company_role1 option[value=""]').length) {
        $('#company_role1').val('');
    }
    $('.hr-preset-chip').removeClass('active');
    $('.hr-preset-chip[data-range="today"]').addClass('active');
    $('#att_punch_search2').trigger('click');
}

function openPunchPrintNewTab() {
    const params = new URLSearchParams({
        search_date1:  $('#search_date1').val() || '',
        search_date2:  $('#search_date2').val() || '',
        shift:         $('#shift').val() || '',
        dept:          $('#dept').val() || '',
        emp_code:      $('#emp_code').val() || '',
        company_role1: $('#company_role1').val() || '',
        search_plant:  $('#search_plant').val() || '',
        bio_id1:       $('#bio_id1').val() || '',
        name1:         $('#name1').val() || '',
        duty_type:     $('#duty_type_filter').val() || '',
        search1:       '1'
    });
    window.open("<?= base_url('index.php/Hr/punch_reports2_print') ?>?" + params.toString(), '_blank');
}

$(document).off('keypress.punchEnter').on('keypress.punchEnter', '.punch-enter', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        $('#att_punch_search2').trigger('click');
    }
});
$(document).off('change.punchAuto').on('change.punchAuto', '#duty_type_filter, #shift, #dept', function() {
    $('#att_punch_search2').trigger('click');
});
</script>

<?php $this->load->view('js/hr_js'); ?>
