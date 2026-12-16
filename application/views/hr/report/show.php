<?php
$months = [
    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
];
$currentYear  = (int)date('Y');
$currentMonth = (int)date('n');

$reportTabs = [
    ['id' => '1',  'label' => 'P & A',             'group' => 'Attendance'],
    ['id' => '2',  'label' => 'P/A & Time',        'group' => 'Attendance'],
    ['id' => '13', 'label' => 'P/A & Time 2',      'group' => 'Attendance'],
    ['id' => '9',  'label' => 'No Attendance',     'group' => 'Attendance'],
    ['id' => '12', 'label' => 'Leave Balance',     'group' => 'Attendance'],
    ['id' => '3',  'label' => 'Salary Sheet',      'group' => 'Payroll'],
    ['id' => '4',  'label' => 'Salary Transfer',   'group' => 'Payroll'],
    ['id' => '11', 'label' => 'Salary Dept. Wise', 'group' => 'Payroll'],
    ['id' => '10', 'label' => 'Salary Slip',       'group' => 'Payroll'],
    ['id' => '5',  'label' => 'Gratuity',          'group' => 'Statutory'],
    ['id' => '6',  'label' => 'Bonus',             'group' => 'Statutory'],
    ['id' => '7',  'label' => 'EPF Challan',       'group' => 'Statutory'],
    ['id' => '8',  'label' => 'ESI Challan',       'group' => 'Statutory'],
];

$allUnits = is_array($con2 ?? null) ? $con2 : (is_array($con ?? null) ? $con : []);
?>

<style>
.hr-sal-page {
    padding: 4px 2px 24px;
    color: var(--erp-text);
}
.hr-sal-hero {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 15px 20px;
    margin-bottom: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    box-shadow: var(--erp-shadow, 0 4px 14px rgba(0,0,0,0.06));
}
.hr-sal-hero h3 {
    margin: 0;
    font-size: 19px;
    font-weight: 800;
    color: var(--erp-text);
    display: flex;
    align-items: center;
    gap: 9px;
}
.hr-sal-hero .sub {
    font-size: 12.5px;
    color: var(--erp-muted);
    margin-top: 3px;
}
.hr-sal-toolbar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 7px;
}
.hr-s-btn {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all .15s ease;
}
.hr-s-btn:hover {
    border-color: var(--erp-accent, #e37209);
    color: var(--erp-accent, #e37209);
}
.hr-s-btn.primary {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #fff;
}
.hr-s-btn.primary:hover { filter: brightness(1.06); color: #fff; }
.hr-s-btn.success {
    background: rgba(16, 185, 129, 0.14);
    border-color: rgba(16, 185, 129, 0.45);
    color: #10b981;
}
.hr-s-btn.success:hover { background: #10b981; color: #fff; }
.hr-s-btn.info {
    background: rgba(59, 130, 246, 0.14);
    border-color: rgba(59, 130, 246, 0.45);
    color: #3b82f6;
}
.hr-s-btn.info:hover { background: #3b82f6; color: #fff; }
.hr-s-btn.danger {
    background: rgba(239, 68, 68, 0.14);
    border-color: rgba(239, 68, 68, 0.45);
    color: #ef4444;
}
.hr-s-btn.danger:hover { background: #ef4444; color: #fff; }

/* Report Tabs Bar */
.hr-tabs-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 14px;
}
.hr-tabs-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 9px;
}
.hr-tabs-title {
    font-size: 11.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.45px;
    color: var(--erp-muted);
}
.hr-tabs-active-pill {
    font-size: 11.5px;
    font-weight: 700;
    padding: 2px 10px;
    border-radius: 999px;
    background: rgba(227, 114, 9, 0.15);
    color: var(--erp-accent, #e37209);
    border: 1px solid rgba(227, 114, 9, 0.35);
}
.hr-report-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
}
.hr-rtab {
    border: 1px solid var(--erp-border);
    background: var(--erp-input-bg, var(--erp-bg));
    color: var(--erp-text);
    border-radius: 9px;
    padding: 7px 13px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all .15s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.hr-rtab .tab-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: var(--erp-muted);
    opacity: 0.5;
}
.hr-rtab[data-group="Attendance"] .tab-dot { background: #10b981; opacity: 0.85; }
.hr-rtab[data-group="Payroll"] .tab-dot    { background: #3b82f6; opacity: 0.85; }
.hr-rtab[data-group="Statutory"] .tab-dot  { background: #8b5cf6; opacity: 0.85; }
.hr-rtab:hover {
    border-color: var(--erp-accent, #e37209);
    color: var(--erp-accent, #e37209);
}
.hr-rtab.active {
    background: var(--erp-accent, #e37209);
    border-color: var(--erp-accent, #e37209);
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(227, 114, 9, 0.28);
}
.hr-rtab.active .tab-dot {
    background: #ffffff;
    opacity: 1;
}

/* Filters Card */
.hr-sal-filters {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 14px 16px;
    margin-bottom: 14px;
}
.hr-sal-fgrid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(145px, 1fr));
    gap: 10px 12px;
    align-items: end;
}
.hr-sal-fgrid .fg label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.35px;
    color: var(--erp-muted);
    margin-bottom: 4px;
}
.hr-sal-fgrid .fg .form-control {
    height: 36px;
    font-size: 12.5px;
    background: var(--erp-input-bg, var(--erp-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    border-radius: 8px;
    padding: 4px 9px;
}
.hr-sal-fgrid .fg .form-control:focus {
    border-color: var(--erp-accent, #e37209) !important;
    box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}

/* Report Output Card */
.hr-sal-output-card {
    background: var(--erp-card-bg);
    border: 1px solid var(--erp-border);
    border-radius: 14px;
    padding: 16px 18px;
    overflow: hidden;
}
.hr-sal-output-scroll {
    overflow-x: auto;
    padding-bottom: 6px;
}

/* Dual-Theme Safe Overrides for All 13 Legacy Sub-Reports */
#table_show {
    color: var(--erp-text) !important;
}
#table_show h2,
#table_show h3,
#table_show h4,
#table_show h5,
#table_show p {
    color: var(--erp-text) !important;
    margin: 4px 0;
}
#table_show h5 {
    border-color: var(--erp-border) !important;
    font-size: 12px;
    padding: 4px 0;
}
#table_show table {
    width: 100%;
    border-collapse: collapse;
    font-size: 11.5px;
    color: var(--erp-text) !important;
    background: transparent !important;
    margin-top: 8px;
}
#table_show th {
    background: var(--erp-table-head, var(--erp-input-bg)) !important;
    color: var(--erp-text) !important;
    border: 1px solid var(--erp-border) !important;
    padding: 7px 5px !important;
    font-weight: 800 !important;
    text-align: center;
    white-space: nowrap;
}
#table_show td {
    border: 1px solid var(--erp-border) !important;
    padding: 5px 5px !important;
    color: var(--erp-text) !important;
    background: transparent !important;
    vertical-align: middle;
}
#table_show tbody tr:nth-child(even) td {
    background: rgba(148, 163, 184, 0.04) !important;
}
#table_show tbody tr:hover td {
    background: rgba(227, 114, 9, 0.07) !important;
}
#table_show tfoot td,
#table_show tfoot th {
    background: var(--erp-table-head, var(--erp-input-bg)) !important;
    font-weight: 800 !important;
    color: var(--erp-text) !important;
}
#table_show .text-left  { text-align: left !important; }
#table_show .text-right { text-align: right !important; }

/* Attendance Status Cells (Readable in Both Light & Dark Themes) */
#table_show td.att-P {
    background: rgba(16, 185, 129, 0.22) !important;
    color: #059669 !important;
    font-weight: 800 !important;
}
#table_show td.att-A,
#table_show td.att-L {
    background: rgba(239, 68, 68, 0.22) !important;
    color: #dc2626 !important;
    font-weight: 800 !important;
}
#table_show td.att-HA,
#table_show td.att-H {
    background: rgba(245, 158, 11, 0.24) !important;
    color: #d97706 !important;
    font-weight: 800 !important;
}
#table_show td.att-HL {
    background: rgba(236, 72, 153, 0.20) !important;
    color: #db2777 !important;
    font-weight: 800 !important;
}
#table_show td.att-S {
    background: rgba(6, 182, 212, 0.20) !important;
    color: #0891b2 !important;
    font-weight: 800 !important;
}
#table_show td.att-R,
#table_show td.att-SL,
#table_show td.att-CL,
#table_show td.att-EL,
#table_show td.att-OL,
#table_show td.att-T {
    background: rgba(139, 92, 246, 0.20) !important;
    color: #7c3aed !important;
    font-weight: 800 !important;
}
#table_show td.att-empty {
    background: transparent !important;
    color: var(--erp-muted) !important;
}
#table_show td.att-wrong {
    background: rgba(239, 68, 68, 0.85) !important;
    color: #ffffff !important;
    font-weight: 800 !important;
}
#table_show td.early {
    background: rgba(16, 185, 129, 0.16) !important;
}
#table_show td.late {
    background: rgba(245, 158, 11, 0.22) !important;
}
[data-theme="dark"] #table_show td.att-P  { color: #34d399 !important; }
[data-theme="dark"] #table_show td.att-A,
[data-theme="dark"] #table_show td.att-L  { color: #f87171 !important; }
[data-theme="dark"] #table_show td.att-HA,
[data-theme="dark"] #table_show td.att-H  { color: #fbbf24 !important; }
[data-theme="dark"] #table_show td.att-R,
[data-theme="dark"] #table_show td.att-T  { color: #c4b5fd !important; }
[data-theme="dark"] #table_show td.att-S  { color: #22d3ee !important; }

/* PDF mode */
.pdf-mode { zoom: 1 !important; background: #fff !important; color: #000 !important; }
.pdf-mode table {
    table-layout: fixed !important;
    width: 297mm !important;
    font-size: 8px !important;
    border-collapse: collapse;
    color: #000 !important;
}
.pdf-mode th,
.pdf-mode td {
    padding: 1px 2px !important;
    line-height: 1.15 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    border: 1px solid #000 !important;
    color: #000 !important;
    background: #fff !important;
}

.hr-loading-box {
    text-align: center;
    padding: 40px 16px;
    color: var(--erp-muted);
    font-weight: 600;
}
</style>

<div class="main-content hr-sal-page">
    <!-- Hero Header & Action Toolbar -->
    <div class="hr-sal-hero">
        <div>
            <h3><i class="i-Bar-Chart text-warning"></i> HR Attendance, Payroll &amp; Compliance Reports</h3>
            <div class="sub">Switch report tabs instantly, filter by month/department/employee, export to Excel/PDF, or print cleanly in a new tab.</div>
        </div>
        <div class="hr-sal-toolbar no-print">
            <button type="button" class="hr-s-btn" onclick="zoomOut()" title="Zoom Out">➖</button>
            <button type="button" class="hr-s-btn" onclick="zoomReset()" id="zoomLbl" title="Reset Zoom">100%</button>
            <button type="button" class="hr-s-btn" onclick="zoomIn()" title="Zoom In">➕</button>
            <button type="button" class="hr-s-btn info" onclick="savePDF()">📄 PDF</button>
            <button type="button" class="hr-s-btn success" onclick="fun_export_old_xls()">📥 Excel (.xls)</button>
            <button type="button" class="hr-s-btn success" onclick="fun_export_xls()">📥 Excel (.xlsx)</button>
            <button type="button" class="hr-s-btn primary" onclick="openSalaryPrintNewTab()">🖨 Print (New Tab)</button>
        </div>
    </div>

    <!-- Clickable Report Type Tabs -->
    <div class="hr-tabs-card">
        <div class="hr-tabs-header">
            <span class="hr-tabs-title">Select HR Report Type</span>
            <span class="hr-tabs-active-pill" id="activeReportBadge">Active: P &amp; A</span>
        </div>
        <input type="hidden" id="report_type" value="1">
        <div class="hr-report-tabs" id="hrReportTabs">
            <?php foreach ($reportTabs as $idx => $tab): ?>
                <button type="button"
                        class="hr-rtab <?= $idx === 0 ? 'active' : '' ?>"
                        data-report-id="<?= $tab['id'] ?>"
                        data-report-label="<?= htmlspecialchars($tab['label']) ?>"
                        data-group="<?= $tab['group'] ?>"
                        onclick="selectHrReportTab(this)">
                    <span class="tab-dot"></span>
                    <?= htmlspecialchars($tab['label']) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Filters Bar -->
    <div class="hr-sal-filters">
        <div class="hr-sal-fgrid">
            <div class="fg">
                <label>Year</label>
                <select class="form-control sal-auto" id="search_year">
                    <?php for ($y = 2025; $y <= 2030; $y++): ?>
                        <option value="<?= $y ?>" <?= ($y == $currentYear) ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="fg">
                <label>Month</label>
                <select class="form-control sal-auto" id="search_month">
                    <?php foreach ($months as $k => $v): ?>
                        <option value="<?= $k ?>" <?= ($k == $currentMonth) ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Department</label>
                <select class="form-control sal-auto" id="dept1">
                    <option value="">All Departments</option>
                    <?php foreach ((is_array($dept) ? $dept : []) as $d): ?>
                        <option value="<?= htmlspecialchars($d['department_id']) ?>"
                            <?= (!empty($def_dept) && $d['department_id'] == $def_dept) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($d['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Emp Code</label>
                <input type="text" class="form-control sal-enter" id="emp_id1" placeholder="e.g. EMP1001">
            </div>
            <div class="fg">
                <label>Bio Code</label>
                <input type="text" class="form-control sal-enter" id="bio_id1" placeholder="e.g. 1001">
            </div>
            <div class="fg">
                <label>Employee Name</label>
                <input type="text" class="form-control sal-enter" id="name1" placeholder="Type name...">
            </div>
            <div class="fg">
                <label>Status</label>
                <select class="form-control sal-auto" id="active1">
                    <option value="" selected>All</option>
                    <option value="Active">Active</option>
                    <option value="Deactive">Deactive</option>
                </select>
            </div>
            <div class="fg">
                <label>Payroll Unit</label>
                <select class="form-control sal-auto" id="company_role_sal">
                    <option value="">All Payroll Units</option>
                    <?php foreach ($allUnits as $u): ?>
                        <option value="<?= htmlspecialchars($u['name']) ?>"><?= htmlspecialchars($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg">
                <label>Working Unit</label>
                <select class="form-control sal-auto" id="working_unit_sal">
                    <option value="">All Working Units</option>
                    <?php foreach ($allUnits as $u): ?>
                        <option value="<?= htmlspecialchars($u['name']) ?>"><?= htmlspecialchars($u['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="fg" style="display:flex; gap:6px;">
                <button type="button" id="salary_search" class="hr-s-btn primary flex-fill justify-content-center" style="height:36px;">
                    <i class="i-Magnifi-Glass1"></i> Load
                </button>
                <button type="button" class="hr-s-btn justify-content-center" style="height:36px;" onclick="resetSalaryFilters()" title="Reset Filters">
                    ↺
                </button>
            </div>
        </div>
    </div>

    <!-- Report Content Area -->
    <div class="hr-sal-output-card">
        <div class="hr-sal-output-scroll">
            <div id="table_show">
                <div class="hr-loading-box">Loading report...</div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script>
let zoomLevel = 1;
const MIN_ZOOM = 0.5;
const MAX_ZOOM = 1.5;

function getPrintArea() {
    return document.querySelector('#table_show #print-area') || document.getElementById('table_show');
}

function applyZoom() {
    const el = getPrintArea();
    if (!el) return;
    zoomLevel = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, zoomLevel));
    el.style.transform = `scale(${zoomLevel})`;
    el.style.transformOrigin = 'top left';
    const lbl = document.getElementById('zoomLbl');
    if (lbl) lbl.textContent = Math.round(zoomLevel * 100) + '%';
}

function zoomIn()    { zoomLevel += 0.1; applyZoom(); }
function zoomOut()   { zoomLevel -= 0.1; applyZoom(); }
function zoomReset() { zoomLevel = 1;    applyZoom(); }

function selectHrReportTab(btn) {
    const id    = btn.getAttribute('data-report-id');
    const label = btn.getAttribute('data-report-label');
    $('#hrReportTabs .hr-rtab').removeClass('active');
    $(btn).addClass('active');
    $('#report_type').val(id);
    $('#activeReportBadge').text('Active: ' + label);
    zoomLevel = 1;
    $('#salary_search').trigger('click');
}

function resetSalaryFilters() {
    $('#search_year').val('<?= $currentYear ?>');
    $('#search_month').val('<?= $currentMonth ?>');
    $('#dept1, #active1, #company_role_sal, #working_unit_sal').val('');
    $('#emp_id1, #bio_id1, #name1').val('');
    $('#salary_search').trigger('click');
}

function openSalaryPrintNewTab() {
    const params = new URLSearchParams({
        search_year:  $('#search_year').val() || '',
        search_month: $('#search_month').val() || '',
        report_type:  $('#report_type').val() || '1',
        dept:         $('#dept1').val() || '',
        emp_id:       $('#emp_id1').val() || '',
        bio_id:       $('#bio_id1').val() || '',
        name:         $('#name1').val() || '',
        active:       $('#active1').val() || '',
        company_role: $('#company_role_sal').val() || '',
        search_plant: $('#working_unit_sal').val() || '',
        search1:      '1'
    });
    window.open("<?= base_url('index.php/Hr/salary_reports_print') ?>?" + params.toString(), '_blank');
}

function savePDF() {
    const el = getPrintArea();
    if (!el) return;
    const prevTransform = el.style.transform;
    el.style.transform = 'scale(1)';
    el.classList.add('pdf-mode');
    const reportName = ($('#activeReportBadge').text() || 'HR_Report').replace(/[^a-z0-9]+/gi, '_');

    html2pdf().set({
        margin: 5,
        filename: reportName + '.pdf',
        html2canvas: { scale: 3, useCORS: true, letterRendering: true },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' }
    }).from(el).save().then(() => {
        el.classList.remove('pdf-mode');
        el.style.transform = prevTransform;
    });
}

$(document).off('keypress.salEnter').on('keypress.salEnter', '.sal-enter', function(e) {
    if (e.which === 13) {
        e.preventDefault();
        $('#salary_search').trigger('click');
    }
});
$(document).off('change.salAuto').on('change.salAuto', '.sal-auto', function() {
    $('#salary_search').trigger('click');
});

// Auto-load initial report (Tab 1: P & A) once hr_js binds #salary_search
setTimeout(function() {
    $('#salary_search').trigger('click');
}, 120);
</script>

<?php $this->load->view('js/hr_js'); ?>
