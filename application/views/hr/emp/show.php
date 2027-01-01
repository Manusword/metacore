<?php
$rows_init = isset($res2) && is_array($res2) ? $res2 : array();
$units_list = $this->Base->get_all_contractor_code();

$k_total = count($rows_init);
$k_active = 0; $k_mr = 0; $k_pf = 0; $k_esi = 0; $k_ctc = 0.0; $k_gaps = 0;
foreach ($rows_init as $er) {
    if (($er['active'] ?? '') === 'Active') $k_active++;
    if (($er['mater_roll'] ?? '') === 'Yes') $k_mr++;
    if (($er['pf_ded'] ?? '') === 'Yes') $k_pf++;
    if (($er['esic_ded'] ?? '') === 'Yes') $k_esi++;
    $k_ctc += floatval($er['current_total_ctc'] ?? 0);
    $sh_c = strtoupper(trim((string)($er['current_shift'] ?? '')));
    if (intval($er['draft_entry'] ?? 0) === 1
        || trim((string)($er['aadhar_no'] ?? '')) === ''
        || trim((string)($er['bank_account_no'] ?? '')) === ''
        || trim((string)($er['mob'] ?? '')) === ''
        || floatval($er['current_total_ctc'] ?? 0) <= 0
        || !in_array($sh_c, array('A', 'B'), true)) {
        $k_gaps++;
    }
}

$report_tabs = array(
    array('val' => '1',  'label' => 'Basic Directory'),
    array('val' => '2',  'label' => 'Payment / Salary'),
    array('val' => '6',  'label' => 'Assets'),
    array('val' => '3',  'label' => 'Documents & IDs'),
    array('val' => '8',  'label' => 'Letters'),
    array('val' => '4',  'label' => 'Address & Family'),
    array('val' => '7',  'label' => 'Login Status'),
    array('val' => '5',  'label' => 'Master Roll'),
    array('val' => '9',  'label' => 'EPF Members'),
    array('val' => '11', 'label' => 'Leave List'),
    array('val' => '10', 'label' => 'Draft List'),
);
?>
<style>
.el-wrap { padding: 14px 16px 38px; color: var(--erp-text, #1e293b); }
.el-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.el-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 9px; }
.el-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.el-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.el-btn:hover { border-color: #e37209; color: #e37209; }
.el-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.el-btn-primary:hover { background: #c25e00; }
.el-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }

.el-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
.el-kpi {
    padding: 11px 14px; border-radius: 11px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.el-kpi .k { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.el-kpi .v { font-size: 20px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }
.el-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.el-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.el-lbl { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 3px; }
.el-inp {
    width: 100%; height: 34px; padding: 4px 9px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
}
.el-inp:focus { border-color: #e37209 !important; outline: none; }

/* Clickable Report Tabs */
.el-rtabs {
    display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 12px; border-radius: 11px; margin-bottom: 12px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.el-rtab {
    padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 800; cursor: pointer;
    border: 1px solid var(--erp-border-strong, #cbd5e1); background: var(--erp-surface-2, #f8fafc);
    color: var(--erp-text-strong, #1e293b); transition: all 0.14s ease;
}
.el-rtab:hover { border-color: #e37209; color: #e37209; }
.el-rtab.active { background: #e37209; border-color: #e37209; color: #fff !important; }

/* Dual-theme unified table styles for all 11 sub-report views inside #table_show */
#table_show { overflow-x: auto; }
#table_show table {
    width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 0;
    background: var(--erp-surface, #fff) !important; color: var(--erp-text-strong, #0f172a) !important;
}
#table_show table thead,
#table_show table thead tr,
#table_show table thead th {
    background-color: var(--erp-surface-2, #f1f5f9) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 8px 7px !important;
    vertical-align: middle !important; white-space: nowrap;
}
#table_show table tbody td {
    border: 1px solid var(--erp-border, #e2e8f0) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    background: transparent !important;
    padding: 7px 7px !important; vertical-align: middle !important;
}
#table_show table tbody tr:nth-child(even) { background: var(--erp-surface-2, rgba(148,163,184,0.06)) !important; }
#table_show table tbody tr:hover { background: rgba(227,114,9,0.06) !important; }
#table_show a { color: #e37209; font-weight: 700; text-decoration: none; }
#table_show a:hover { text-decoration: underline; }

.el-pill { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 800; margin: 1px; white-space: nowrap; }
.el-p-green { background: rgba(22,163,74,0.14); color: #15803d; }
.el-p-red   { background: rgba(220,38,38,0.14); color: #b91c1c; }
.el-p-amber { background: rgba(217,119,6,0.16); color: #b45309; }
.el-p-blue  { background: rgba(37,99,235,0.14); color: #1d4ed8; }
.el-p-neu   { background: rgba(100,116,139,0.15); color: var(--erp-text-strong, #334155); }
html[data-theme="dark"] .el-p-green { color: #86efac; }
html[data-theme="dark"] .el-p-red   { color: #fca5a5; }
html[data-theme="dark"] .el-p-amber { color: #fde68a; }
html[data-theme="dark"] .el-p-blue  { color: #93c5fd; }
</style>

<div class="main-content el-wrap">
    <!-- TOP HEADER -->
    <div class="el-top">
        <div>
            <h2 class="el-title">
                <i class="i-Business-Mens" style="color:#e37209;"></i>
                Employee Master Directory &amp; HR Reports
            </h2>
            <p class="el-sub">Filter by Name, Code, Department, Designation, DOJ/DOR, Status or Unit &bull; Switch between 11 HR Report views in 1 click</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="el-btn el-btn-green" onclick="fun_export_xls()">Export Excel</button>
            <button type="button" class="el-btn el-btn-primary" onclick="showPage('Hr/add_emp')">+ Add New Employee</button>
        </div>
    </div>

    <!-- KPI SUMMARY STRIP -->
    <div class="el-kpis">
        <div class="el-kpi" style="border-left:4px solid #e37209;">
            <div class="k">Employees Listed</div>
            <div class="v"><?php echo $k_total; ?></div>
            <div class="s">Active: <?php echo $k_active; ?></div>
        </div>
        <div class="el-kpi" style="border-left:4px solid #2563eb;">
            <div class="k">Master Roll</div>
            <div class="v" style="color:#2563eb;"><?php echo $k_mr; ?></div>
            <div class="s">Compliance roll members</div>
        </div>
        <div class="el-kpi" style="border-left:4px solid #16a34a;">
            <div class="k">PF / ESIC Covered</div>
            <div class="v" style="color:#16a34a;"><?php echo $k_pf; ?> / <?php echo $k_esi; ?></div>
            <div class="s">EPF • ESIC active</div>
        </div>
        <div class="el-kpi" style="border-left:4px solid #d97706;">
            <div class="k">Monthly CTC Sum</div>
            <div class="v">₹<?php echo ind_num($k_ctc, 0); ?></div>
            <div class="s">Current listed employees</div>
        </div>
        <div class="el-kpi" style="border-left:4px solid <?php echo $k_gaps > 0 ? '#dc2626' : '#16a34a'; ?>;">
            <div class="k">Incomplete KYC / Profile</div>
            <div class="v" style="color:<?php echo $k_gaps > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo ind_num($k_gaps); ?></div>
            <div class="s"><?php echo $k_gaps > 0 ? '⚠ Highlighted in list' : 'All KYC & Shift A/B complete'; ?></div>
        </div>
    </div>

    <!-- FILTER CARD -->
    <div class="el-card">
        <input type="hidden" id="report_type1" value="1">
        <div class="row align-items-end" style="row-gap:9px;">
            <div class="col-md-3 col-6">
                <label class="el-lbl">Search (Name / Father / Spouse / Mob)</label>
                <input type="text" class="el-inp" id="name1" placeholder="Type name, father, mobile..." onkeydown="if(event.key==='Enter') $('#emp_search').click();">
            </div>
            <div class="col-md-1 col-6">
                <label class="el-lbl">Emp Code</label>
                <input type="text" class="el-inp" id="emp_id1" placeholder="Code" onkeydown="if(event.key==='Enter') $('#emp_search').click();">
            </div>
            <div class="col-md-1 col-6">
                <label class="el-lbl">Bio Code</label>
                <input type="text" class="el-inp" id="bio_id1" placeholder="Bio ID" onkeydown="if(event.key==='Enter') $('#emp_search').click();">
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">Department</label>
                <select class="el-inp" id="dept1" onchange="$('#emp_search').click();">
                    <option value="">All Departments</option>
                    <?php foreach ($dept as $d): ?>
                        <option value="<?php echo intval($d['department_id']); ?>" <?php echo (!empty($def_dept) && $d['department_id'] == $def_dept) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">Role / Designation</label>
                <select class="el-inp" id="role1" onchange="$('#emp_search').click();">
                    <option value="">All Roles</option>
                    <?php foreach ($role as $r): ?>
                        <option value="<?php echo intval($r['role_id']); ?>"><?php echo htmlspecialchars($r['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-1 col-6">
                <label class="el-lbl">Status</label>
                <select class="el-inp" id="active1" onchange="$('#emp_search').click();">
                    <option value="">All</option>
                    <option value="Active" selected>Active</option>
                    <option value="Deactive">Deactive</option>
                    <option value="Pending">Pending</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">Payroll Unit</label>
                <select class="el-inp" id="payroll_unit1" onchange="$('#emp_search').click();">
                    <option value="">All Units</option>
                    <?php if (!empty($units_list)): foreach ($units_list as $u): ?>
                        <option value="<?php echo htmlspecialchars($u['name']); ?>"><?php echo htmlspecialchars($u['name']); ?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="col-md-2 col-6">
                <label class="el-lbl">DOJ Month</label>
                <input type="month" class="el-inp" id="doj1" onchange="$('#emp_search').click();">
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">DOR Month</label>
                <input type="month" class="el-inp" id="dor1" onchange="$('#emp_search').click();">
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">Master Roll</label>
                <select class="el-inp" id="mater_roll1" onchange="$('#emp_search').click();">
                    <option value="">All</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="el-lbl">Staff / Tech</label>
                <select class="el-inp" id="staff1" onchange="$('#emp_search').click();">
                    <option value="">All</option>
                    <option value="Staff">Staff</option>
                    <option value="Tech">Tech / Worker</option>
                </select>
            </div>
            <div class="col-md-4 col-12" style="display:flex;gap:7px;">
                <button type="button" id="emp_search" class="el-btn el-btn-primary" style="flex:1;justify-content:center;height:34px;">Search</button>
                <button type="button" class="el-btn" style="height:34px;" onclick="resetEmpFilters()">Reset</button>
            </div>
        </div>
    </div>

    <!-- 11 CLICKABLE REPORT TABS -->
    <div class="el-rtabs" id="empReportTabs">
        <?php foreach ($report_tabs as $rt): ?>
            <button type="button"
                class="el-rtab <?php echo $rt['val'] === '1' ? 'active' : ''; ?>"
                data-rtype="<?php echo $rt['val']; ?>"
                onclick="selectEmpReportTab('<?php echo $rt['val']; ?>', this)">
                <?php echo htmlspecialchars($rt['label']); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- TABLE CONTAINER -->
    <div class="el-card" style="padding:10px 12px;">
        <div id="table_show"><?php $this->load->view('hr/emp/show_table', array('res2' => $rows_init)); ?></div>
    </div>
</div>

<script>
window.selectEmpReportTab = function(rtype, btn) {
    document.getElementById('report_type1').value = rtype;
    document.querySelectorAll('#empReportTabs .el-rtab').forEach(function(b){ b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    $('#emp_search').click();
};

window.resetEmpFilters = function() {
    $('#name1, #emp_id1, #bio_id1, #dept1, #role1, #payroll_unit1, #doj1, #dor1, #mater_roll1, #staff1').val('');
    $('#active1').val('Active');
    $('#emp_search').click();
};
</script>

<?php $this->load->view('js/hr_js'); ?>
