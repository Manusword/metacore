<?php
$emp = !empty($res2[0]) ? $res2[0] : array();
$is_edit = !empty($emp['id']);

$val = function($k, $def = '') use ($emp) {
    return (isset($emp[$k]) && $emp[$k] !== null) ? $emp[$k] : $def;
};
$dmy = function($k) use ($emp) {
    if (empty($emp[$k]) || $emp[$k] === '0000-00-00') return '';
    try {
        $dt = new DateTime($emp[$k]);
        return $dt->format('d-m-Y');
    } catch (Exception $e) {
        return '';
    }
};

$doj                    = $dmy('doj');
$dob                    = $dmy('dob');
$dor                    = $dmy('dor');
$last_promotion_date    = $dmy('last_promotion_date');
$trainee_probation_date = $dmy('trainee_probation_date');
$due_conf_date          = $dmy('due_conf_date');
$actual_conf_date       = $dmy('actual_conf_date');
$increment_due_date     = $dmy('increment_due_date');
$date_of_transfer       = $dmy('date_of_transfer');
$date_of_leave          = $dmy('date_of_leave');
$fater_dob              = $dmy('fater_dob');
$mother_dob             = $dmy('mother_dob');
$spouse_no              = $dmy('spouse_no');
$date_of_marriage       = $dmy('date_of_marriage');
$child_dob1             = $dmy('child_dob1');
$child_dob2             = $dmy('child_dob2');
$child_dob3             = $dmy('child_dob3');
$child_dob4             = $dmy('child_dob4');
$doj_master_roll        = $dmy('doj_master_roll');
$dor_master_roll        = $dmy('dor_master_roll');

$selectedAssets = array();
if (!empty($emp['asset_issue'])) {
    $selectedAssets = array_map('trim', explode(',', $emp['asset_issue']));
}
$assetList = $this->Base->get_all_hr_asset_list();
?>
<style>
.emp-wrap { padding: 14px 16px 40px; color: var(--erp-text, #1e293b); }
.emp-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.emp-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; flex-wrap: wrap; gap: 9px; }
.emp-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.emp-badge-edit {
    font-size: 11.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px;
    background: rgba(227,114,9,0.15); color: #e37209; border: 1px solid rgba(227,114,9,0.35);
}
.emp-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.emp-btn:hover { border-color: #e37209; color: #e37209; }
.emp-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.emp-btn-primary:hover { background: #c25e00; }
.emp-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }
.emp-btn-green:hover { background: #15803d; }

.emp-tabs {
    display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px;
    padding: 8px; border-radius: 11px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.emp-tab {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px;
    font-size: 12px; font-weight: 800; cursor: pointer; border: 1px solid transparent;
    background: transparent; color: var(--erp-text-muted, #64748b); transition: all 0.14s ease;
}
.emp-tab:hover { background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #0f172a); }
.emp-tab.active { background: #e37209; color: #fff !important; border-color: #e37209; }
.emp-tab .num {
    width: 19px; height: 19px; border-radius: 50%; font-size: 10.5px; font-weight: 900;
    display: inline-flex; align-items: center; justify-content: center;
    background: rgba(100,116,139,0.18); color: inherit;
}
.emp-tab.active .num { background: rgba(255,255,255,0.25); color: #fff; }

.emp-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 16px 18px; margin-bottom: 14px;
}
.emp-sec-hd {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    padding-bottom: 9px; margin-bottom: 13px; border-bottom: 1px solid var(--erp-border, #e2e8f0);
}
.emp-sec-hd h4 { margin: 0; font-size: 14.5px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 8px; }
.emp-sec-dot { width: 9px; height: 9px; border-radius: 50%; background: #e37209; display: inline-block; }
.emp-sub-hd {
    font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.45px;
    color: #e37209; margin: 14px 0 8px; padding-bottom: 4px; border-bottom: 1px dashed var(--erp-border-strong, #cbd5e1);
}
.emp-lbl {
    font-size: 11px; font-weight: 700; color: var(--erp-text-muted, #475569);
    display: flex; align-items: center; justify-content: space-between; gap: 4px; margin-bottom: 4px;
}
.emp-req { color: #dc2626; font-weight: 900; }
.emp-inp {
    width: 100%; height: 35px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
}
.emp-inp:focus { border-color: #e37209 !important; outline: none; box-shadow: 0 0 0 2px rgba(227,114,9,0.15); }
.emp-inp[readonly], .emp-inp:disabled { opacity: 0.78; background: var(--erp-surface-2, #f1f5f9) !important; }
textarea.emp-inp { height: 64px; padding: 7px 10px; resize: vertical; }

.emp-sal-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; margin-bottom: 14px; }
.emp-sal-box {
    padding: 11px 14px; border-radius: 10px;
    background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0);
}
.emp-sal-box .k { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.emp-sal-box .v { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }
.emp-sal-box .s { font-size: 10.5px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.emp-asset-chip {
    display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 8px;
    border: 1px solid var(--erp-border-strong, #cbd5e1); background: var(--erp-surface-2, #f8fafc);
    font-size: 12px; font-weight: 700; color: var(--erp-text-strong, #0f172a); cursor: pointer; margin: 0;
}
.emp-asset-chip input { width: 15px; height: 15px; accent-color: #e37209; cursor: pointer; }

.emp-child-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.emp-child-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 7px 8px;
    border: 1px solid var(--erp-border, #e2e8f0); text-align: left;
}
.emp-child-tbl td { padding: 6px; border: 1px solid var(--erp-border, #e2e8f0); }

.emp-footer-bar {
    position: sticky; bottom: 0; z-index: 50;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    padding: 12px 18px; border-radius: 12px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    box-shadow: 0 -4px 18px rgba(0,0,0,0.08);
}
.emp-warn-bar {
    display: none; padding: 8px 12px; border-radius: 8px; margin-bottom: 12px; font-size: 12px; font-weight: 700;
    background: rgba(220,38,38,0.12); color: #b91c1c; border: 1px solid rgba(220,38,38,0.3);
}
html[data-theme="dark"] .emp-warn-bar { color: #fca5a5; }
.emp-live-msg { font-size: 10.5px; font-weight: 800; color: #dc2626; }
</style>

<div class="main-content emp-wrap">
    <!-- Hidden Fields Required by hr_js.php -->
    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars($val('id')); ?>">
    <input type="hidden" id="last_name" value="<?php echo htmlspecialchars($val('last_name')); ?>">
    <input type="hidden" id="ctc_on_probation" value="<?php echo htmlspecialchars($val('ctc_on_probation')); ?>">
    <input type="hidden" id="trainee_probn_ctc" value="<?php echo htmlspecialchars($val('trainee_probn_ctc')); ?>">
    <input type="hidden" id="old_ex_gratia" value="<?php echo htmlspecialchars($val('old_ex_gratia')); ?>">

    <!-- TOP HEADER -->
    <div class="emp-top">
        <div>
            <h2 class="emp-title">
                <i class="i-Add-User" style="color:#e37209;"></i>
                <?php echo $is_edit ? 'Edit Employee Profile' : 'Add New Employee'; ?>
                <?php if ($is_edit): ?>
                    <span class="emp-badge-edit"><?php echo htmlspecialchars($val('emp_code') . ' • ' . $val('first_name')); ?></span>
                <?php endif; ?>
            </h2>
            <p class="emp-sub">Organized Employee Onboarding &amp; Master Record &bull; Auto Emp Code, Auto Age &amp; Experience, Live Salary/CTC &amp; Statutory (PF/ESIC) Calculator</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="emp-btn" id="empToggleAllBtn" onclick="toggleAllEmpSections()">Show All Sections</button>
            <button type="button" class="emp-btn emp-btn-primary" onclick="showPage('Hr/emp_list')">Employee List</button>
        </div>
    </div>

    <div id="warningMsg" class="emp-warn-bar"></div>

    <!-- 6-TAB NAVIGATION -->
    <div class="emp-tabs" id="empTabBar">
        <button type="button" class="emp-tab active" data-etab="basic" onclick="switchEmpTab('basic')"><span class="num">1</span> Basic &amp; Identity</button>
        <button type="button" class="emp-tab" data-etab="job" onclick="switchEmpTab('job')"><span class="num">2</span> Job, Shift &amp; Exp.</button>
        <button type="button" class="emp-tab" data-etab="salary" onclick="switchEmpTab('salary')"><span class="num">3</span> Salary, CTC &amp; Master Roll</button>
        <button type="button" class="emp-tab" data-etab="kyc" onclick="switchEmpTab('kyc')"><span class="num">4</span> Bank, KYC &amp; Nominee</button>
        <button type="button" class="emp-tab" data-etab="family" onclick="switchEmpTab('family')"><span class="num">5</span> Address &amp; Family</button>
        <button type="button" class="emp-tab" data-etab="status" onclick="switchEmpTab('status')"><span class="num">6</span> Status, Assets &amp; Login</button>
    </div>

    <!-- ==================== TAB 1: BASIC & IDENTITY ==================== -->
    <div class="emp-card emp-pane" data-epane="basic">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 1. Basic Details &amp; Employee Identification</h4>
            <span style="font-size:11px;color:var(--erp-text-muted);">Fields marked <span class="emp-req">*</span> are required to save</span>
        </div>
        <div class="row" style="row-gap:12px;">
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Payroll Unit</label>
                <select class="emp-inp" id="company_role" onchange="onPayrollUnitChange(this.value)">
                    <?php if (!$is_edit): ?><option value="">-- Select Payroll Unit --</option><?php endif; ?>
                    <?php foreach ($company_role as $c):
                        if ($is_edit && $val('company_role') !== '' && $val('company_role') != $c['name']) continue;
                    ?>
                        <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo ($val('company_role') == $c['name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Working Unit / Plant</label>
                <select class="emp-inp" id="plant">
                    <option value="">-- Select Working Unit --</option>
                    <?php foreach ($company_role as $c): ?>
                        <option value="<?php echo htmlspecialchars($c['name']); ?>" <?php echo ($val('plant') == $c['name']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl"><span>Employee Code <span class="emp-req">*</span></span> <span id="emp_dis" class="emp-live-msg"></span></label>
                <input type="text" class="emp-inp" id="emp_code" autocomplete="off" placeholder="Auto or type code" value="<?php echo htmlspecialchars($val('emp_code')); ?>" <?php echo ($is_edit && $val('emp_code') !== '') ? 'disabled' : ''; ?> onkeyup="fun_check_emp_code(this.value)">
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl"><span>Biometric / Punch ID</span> <span id="bio_dis" class="emp-live-msg"></span></label>
                <input type="text" class="emp-inp" id="bio_code" autocomplete="off" placeholder="Biometric machine ID" value="<?php echo htmlspecialchars($val('bio_code')); ?>" onkeyup="fun_check_bio_code(this.value)">
            </div>

            <div class="col-md-4 col-12">
                <label class="emp-lbl"><span>Employee Full Name <span class="emp-req">*</span></span></label>
                <input type="text" class="emp-inp" id="first_name" autocomplete="off" placeholder="Enter full name" value="<?php echo htmlspecialchars($val('first_name')); ?>">
            </div>
            <div class="col-md-4 col-6">
                <label class="emp-lbl">Father's Name</label>
                <input type="text" class="emp-inp" id="father_name" autocomplete="off" placeholder="Enter father's name" value="<?php echo htmlspecialchars($val('father_name')); ?>">
            </div>
            <div class="col-md-4 col-6">
                <label class="emp-lbl">Husband / Wife Name</label>
                <input type="text" class="emp-inp" id="spouse_name" autocomplete="off" placeholder="Enter husband / wife name" value="<?php echo htmlspecialchars($val('spouse_name')); ?>">
            </div>

            <div class="col-md-2 col-6">
                <label class="emp-lbl">Gender</label>
                <select class="emp-inp" id="gender">
                    <option value="Male" <?php echo ($val('gender', 'Male') === 'Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($val('gender') === 'Female') ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo ($val('gender') === 'Other') ? 'selected' : ''; ?>>Other</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl"><span>Mobile No. <span class="emp-req">*</span></span></label>
                <input type="text" class="emp-inp" id="telphone" autocomplete="off" maxlength="15" placeholder="10-digit mobile" value="<?php echo htmlspecialchars($val('mob')); ?>">
            </div>
            <div class="col-md-3 col-12">
                <label class="emp-lbl"><span>Email Address</span> <span id="email_dis" class="emp-live-msg"></span></label>
                <input type="email" class="emp-inp" id="email" autocomplete="off" placeholder="name@company.com" value="<?php echo htmlspecialchars($val('email')); ?>" onkeyup="fun_check_email(this.value)">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Marital Status</label>
                <select class="emp-inp" id="emp_marrige_status">
                    <option value="">Select</option>
                    <?php foreach (array('Married','Unmarried','Divorced','Widowed','Separated','NA','Other') as $ms): ?>
                        <option value="<?php echo $ms; ?>" <?php echo ($val('emp_marrige_status') === $ms) ? 'selected' : ''; ?>><?php echo $ms; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Caste Category</label>
                <select class="emp-inp" id="emp_cast_category">
                    <option value="">Select</option>
                    <?php foreach (array('General','OBC','SC','ST','Other','NA') as $cc): ?>
                        <option value="<?php echo $cc; ?>" <?php echo ($val('emp_cast_category') === $cc) ? 'selected' : ''; ?>><?php echo $cc; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-6">
                <label class="emp-lbl">Date of Joining (DOJ)</label>
                <input type="text" class="emp-inp" id="doj" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($doj); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Date of Birth (DOB)</label>
                <input type="text" class="emp-inp" id="dob" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($dob); ?>" onchange="autoCalcEmpAge()" onkeyup="autoCalcEmpAge()">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Age (Years)</label>
                <input type="text" class="emp-inp" id="age" autocomplete="off" placeholder="Auto" value="<?php echo htmlspecialchars($val('age')); ?>">
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Date of Resign (DOR)</label>
                <input type="text" class="emp-inp" id="dor" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($dor); ?>">
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Blood Group</label>
                <?php $bg_v = $val('blood_group'); ?>
                <select class="emp-inp" id="blood_group">
                    <option value="">Select</option>
                    <?php foreach (array('A+','A-','B+','B-','O+','O-','AB+','AB-') as $bg): ?>
                        <option value="<?php echo $bg; ?>" <?php echo ($bg_v === $bg) ? 'selected' : ''; ?>><?php echo $bg; ?></option>
                    <?php endforeach; ?>
                    <?php if ($bg_v !== '' && !in_array($bg_v, array('A+','A-','B+','B-','O+','O-','AB+','AB-'), true)): ?>
                        <option value="<?php echo htmlspecialchars($bg_v); ?>" selected><?php echo htmlspecialchars($bg_v); ?></option>
                    <?php endif; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 2: JOB, SHIFT & QUALIFICATION ==================== -->
    <div class="emp-card emp-pane" data-epane="job" style="display:none;">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 2. Company Profile, Shift, Attendance &amp; Qualification</h4>
        </div>

        <div class="emp-sub-hd" style="margin-top:0;">Department &amp; Designation</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Main Department</label>
                <select class="emp-inp" id="dept">
                    <option value="">-- Select Department --</option>
                    <?php foreach ($dept as $c): ?>
                        <option value="<?php echo intval($c['department_id']); ?>" <?php echo ($val('department_id') == $c['department_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Sub Department</label>
                <select class="emp-inp" id="sub_dept">
                    <option value="">-- Optional --</option>
                    <?php foreach ($dept as $c): ?>
                        <option value="<?php echo intval($c['department_id']); ?>" <?php echo ($val('sub_department_id') == $c['department_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Joining Designation</label>
                <select class="emp-inp" id="join_desig" onchange="if(!$('#current_desig').val()) $('#current_desig').val(this.value);">
                    <option value="">-- Select --</option>
                    <?php foreach ($role as $c): ?>
                        <option value="<?php echo intval($c['role_id']); ?>" <?php echo ($val('join_desig') == $c['role_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Current Designation</label>
                <select class="emp-inp" id="current_desig">
                    <option value="">-- Select --</option>
                    <?php foreach ($role as $c): ?>
                        <option value="<?php echo intval($c['role_id']); ?>" <?php echo ($val('role_in_department') == $c['role_id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 col-6">
                <label class="emp-lbl">Team</label>
                <input type="text" class="emp-inp" id="emp_team" autocomplete="off" placeholder="e.g. A / Stranding" value="<?php echo htmlspecialchars($val('emp_team')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">HOD / Other</label>
                <select class="emp-inp" id="hod_status">
                    <option value="">Select</option>
                    <option value="HOD" <?php echo ($val('hod_status') === 'HOD') ? 'selected' : ''; ?>>HOD</option>
                    <option value="OTHER" <?php echo ($val('hod_status') === 'OTHER') ? 'selected' : ''; ?>>OTHER</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Category (Staff / Tech)</label>
                <select class="emp-inp" id="staff_tech">
                    <option value="">Select</option>
                    <option value="Staff" <?php echo ($val('staff_tech') === 'Staff') ? 'selected' : ''; ?>>Staff</option>
                    <option value="Tech" <?php echo ($val('staff_tech') === 'Tech') ? 'selected' : ''; ?>>Tech / Worker</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Job Responsibility</label>
                <input type="text" class="emp-inp" id="job_respons" autocomplete="off" placeholder="e.g. 165/6 Strander Operator" value="<?php echo htmlspecialchars($val('job_respons')); ?>">
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Payroll Area</label>
                <input type="text" class="emp-inp" id="payroll_area" autocomplete="off" value="<?php echo htmlspecialchars($val('payroll_area')); ?>">
            </div>
        </div>

        <div class="emp-sub-hd">Shift, Working Hours, Overtime &amp; Daily Wages</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Working Hrs / Day</label>
                <input type="text" class="emp-inp" id="working_hr" autocomplete="off" placeholder="8" value="<?php echo htmlspecialchars($val('working_hr', $is_edit ? '' : '8')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Shift Status</label>
                <select class="emp-inp" id="shift_status">
                    <option value="">Select</option>
                    <option value="In Shift" <?php echo ($val('shift_status') === 'In Shift') ? 'selected' : ''; ?>>In Shift</option>
                    <option value="General" <?php echo ($val('shift_status') === 'General') ? 'selected' : ''; ?>>General</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Current Shift</label>
                <select class="emp-inp" id="current_shift">
                    <option value="">-- Select Shift --</option>
                    <?php foreach ($shifts as $s): ?>
                        <option value="<?php echo htmlspecialchars($s['shift_code']); ?>" <?php echo ($val('current_shift') == $s['shift_code']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($s['shift_code'] . ' (' . $s['in_time'] . ' - ' . $s['out_time_ot'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Rest Day</label>
                <select id="restday" class="emp-inp">
                    <option value="">Select</option>
                    <?php foreach (array('Sun','Mon','Tue','Wed','Thu','Fri','Sat') as $rd): ?>
                        <option value="<?php echo $rd; ?>" <?php echo ($val('restday', $is_edit ? '' : 'Sun') === $rd) ? 'selected' : ''; ?>><?php echo $rd; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Overtime Eligible?</label>
                <select class="emp-inp" id="get_overtime">
                    <option value="">Select</option>
                    <option value="Yes" <?php echo ($val('get_overtime') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($val('get_overtime') === 'No') ? 'selected' : ''; ?>>No</option>
                </select>
            </div>

            <div class="col-md-2 col-6">
                <label class="emp-lbl">Late Punch Add</label>
                <select class="emp-inp" id="late_punch_add">
                    <option value="">Select</option>
                    <option value="No" <?php echo ($val('late_punch_add') === 'No') ? 'selected' : ''; ?>>No</option>
                    <option value="Yes" <?php echo ($val('late_punch_add') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">On Daily Wages?</label>
                <select class="emp-inp" id="on_daily_wages">
                    <option value="">Select</option>
                    <option value="No" <?php echo ($val('on_daily_wages', $is_edit ? '' : 'No') === 'No') ? 'selected' : ''; ?>>No (Monthly)</option>
                    <option value="Yes" <?php echo ($val('on_daily_wages') === 'Yes') ? 'selected' : ''; ?>>Yes (Daily Wage)</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Daily Wages (₹/Day)</label>
                <input type="number" class="emp-inp" id="daily_wages_rs" autocomplete="off" placeholder="0" value="<?php echo htmlspecialchars($val('daily_wages_rs')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Join Grade</label>
                <input type="text" class="emp-inp" id="join_grade" autocomplete="off" value="<?php echo htmlspecialchars($val('join_grade')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Current Grade</label>
                <input type="text" class="emp-inp" id="current_grade" autocomplete="off" value="<?php echo htmlspecialchars($val('current_grade')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Last Promotion Date</label>
                <input type="text" class="emp-inp" id="last_promotion_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($last_promotion_date); ?>">
            </div>
        </div>

        <div class="emp-sub-hd">Qualification, Experience &amp; Milestones</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-4">
                <label class="emp-lbl">Qualification</label>
                <textarea class="emp-inp" id="quli" placeholder="e.g. ITI / 12th / Diploma Mechanical"><?php echo htmlspecialchars($val('quli')); ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="emp-lbl">Additional Qualification</label>
                <textarea class="emp-inp" id="add_quli" placeholder="Certifications / Technical Training"><?php echo htmlspecialchars($val('add_quli')); ?></textarea>
            </div>
            <div class="col-md-4">
                <label class="emp-lbl">Last Organization &amp; Location</label>
                <textarea class="emp-inp" id="last_org" placeholder="Previous factory / company name"><?php echo htmlspecialchars($val('last_org')); ?></textarea>
            </div>

            <div class="col-md-2 col-4">
                <label class="emp-lbl">Past Exp (Yrs)</label>
                <input type="number" step="0.5" class="emp-inp" id="past_exp" autocomplete="off" value="<?php echo htmlspecialchars($val('past_exp')); ?>" oninput="autoCalcEmpExp()">
            </div>
            <div class="col-md-2 col-4">
                <label class="emp-lbl">Present Exp (Yrs)</label>
                <input type="number" step="0.5" class="emp-inp" id="pres_exp" autocomplete="off" value="<?php echo htmlspecialchars($val('pres_exp')); ?>" oninput="autoCalcEmpExp()">
            </div>
            <div class="col-md-2 col-4">
                <label class="emp-lbl">Total Exp (Yrs)</label>
                <input type="number" step="0.5" class="emp-inp" id="total_exp" autocomplete="off" value="<?php echo htmlspecialchars($val('total_exp')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Probation Date</label>
                <input type="text" class="emp-inp" id="trainee_probation_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($trainee_probation_date); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Due Conf. Date</label>
                <input type="text" class="emp-inp" id="due_conf_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($due_conf_date); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Actual Conf. Date</label>
                <input type="text" class="emp-inp" id="actual_conf_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($actual_conf_date); ?>">
            </div>

            <div class="col-md-2 col-6">
                <label class="emp-lbl">Increment Due Date</label>
                <input type="text" class="emp-inp" id="increment_due_date" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($increment_due_date); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Increment Amount (₹)</label>
                <input type="number" class="emp-inp" id="increment_due_month" autocomplete="off" value="<?php echo htmlspecialchars($val('increment_due_month')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Transfer Date</label>
                <input type="text" class="emp-inp" id="date_of_transfer" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($date_of_transfer); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Transferred From Plant</label>
                <input type="text" class="emp-inp" id="plan_name_tranfer" autocomplete="off" value="<?php echo htmlspecialchars($val('plan_name_tranfer')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Last Year Rating</label>
                <input type="text" class="emp-inp" id="perfor_ranking" readonly value="<?php echo htmlspecialchars($val('perfor_ranking')); ?>">
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Last Inc. (₹)</label>
                <input type="text" class="emp-inp" id="inc_rs" readonly value="<?php echo htmlspecialchars($val('inc_rs')); ?>">
            </div>
        </div>
    </div>

    <!-- ==================== TAB 3: SALARY, CTC & MASTER ROLL ==================== -->
    <div class="emp-card emp-pane" data-epane="salary" style="display:none;">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 3. Salary Structure, Deductions, CTC &amp; Master Roll</h4>
        </div>

        <!-- Live Salary KPI Strip -->
        <div class="emp-sal-grid">
            <div class="emp-sal-box" style="border-left:4px solid #16a34a;">
                <div class="k">Current Monthly Gross (B)</div>
                <div class="v" id="live_gross_lbl" style="color:#16a34a;">₹<?php echo number_format(floatval($val('current_ctc', 0)), 0); ?></div>
                <div class="s">Sum of all earnings</div>
            </div>
            <div class="emp-sal-box" style="border-left:4px solid #dc2626;">
                <div class="k">Total Monthly Deductions</div>
                <div class="v" id="live_ded_lbl" style="color:#dc2626;">₹0</div>
                <div class="s">Canteen, Bus, Advance, etc.</div>
            </div>
            <div class="emp-sal-box" style="border-left:4px solid #e37209;">
                <div class="k">Net CTC</div>
                <div class="v" id="live_ctc_lbl" style="color:#e37209;">₹<?php echo number_format(floatval($val('current_total_ctc', 0)), 0); ?></div>
                <div class="s">Gross minus deductions</div>
            </div>
            <div class="emp-sal-box" style="border-left:4px solid #2563eb;">
                <div class="k">Statutory Auto-Check</div>
                <div class="v" id="live_stat_lbl" style="font-size:14px;color:#2563eb;">EPF / ESIC</div>
                <div class="s">PF ≤ ₹15k • ESIC ≤ ₹21k</div>
            </div>
        </div>

        <div class="emp-sub-hd" style="margin-top:0;">Earnings / Allowances</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-2 col-6"><label class="emp-lbl">Basic Salary</label><input type="number" class="emp-inp" id="basic_salary" autocomplete="off" value="<?php echo htmlspecialchars($val('basic_salary')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">HRA</label><input type="number" class="emp-inp" id="hra" autocomplete="off" value="<?php echo htmlspecialchars($val('hra')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Conveyance</label><input type="number" class="emp-inp" id="conv" autocomplete="off" value="<?php echo htmlspecialchars($val('conv')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">City Comp. Allow</label><input type="number" class="emp-inp" id="city_comp" autocomplete="off" value="<?php echo htmlspecialchars($val('city_comp')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Other Allowance</label><input type="number" class="emp-inp" id="other_allow" autocomplete="off" value="<?php echo htmlspecialchars($val('other_allow')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Special Pay</label><input type="number" class="emp-inp" id="spl_pay" autocomplete="off" value="<?php echo htmlspecialchars($val('spl_pay')); ?>" oninput="fun_cal_salary()"></div>

            <div class="col-md-2 col-6"><label class="emp-lbl">Medical Reimb.</label><input type="number" class="emp-inp" id="medi_rem" autocomplete="off" value="<?php echo htmlspecialchars($val('medi_rem')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Arrear</label><input type="number" class="emp-inp" id="fuel_reimb" autocomplete="off" value="<?php echo htmlspecialchars($val('fuel_reimb')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Full Attendance Allow</label><input type="number" class="emp-inp" id="get_attendance_all" autocomplete="off" value="<?php echo htmlspecialchars($val('get_attendance_all')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">EL Encashment</label><input type="number" class="emp-inp" id="get_el_encashment" autocomplete="off" value="<?php echo htmlspecialchars($val('get_el_encashment')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">CL Encashment</label><input type="number" class="emp-inp" id="get_cl_encashment" autocomplete="off" value="<?php echo htmlspecialchars($val('get_cl_encashment')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Other Earning 1</label><input type="number" class="emp-inp" id="get_other1" autocomplete="off" value="<?php echo htmlspecialchars($val('get_other1')); ?>" oninput="fun_cal_salary()"></div>

            <div class="col-md-2 col-6"><label class="emp-lbl">Other Earning 2</label><input type="number" class="emp-inp" id="get_other2" autocomplete="off" value="<?php echo htmlspecialchars($val('get_other2')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Other Earning 3</label><input type="number" class="emp-inp" id="get_other3" autocomplete="off" value="<?php echo htmlspecialchars($val('get_other3')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Other Earning 4</label><input type="number" class="emp-inp" id="get_other4" autocomplete="off" value="<?php echo htmlspecialchars($val('get_other4')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Gross At Joining (A)</label><input type="number" class="emp-inp" id="ctc_at_join" autocomplete="off" value="<?php echo htmlspecialchars($val('ctc_at_join')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Current Gross (B)</label><input type="number" class="emp-inp" id="current_ctc" autocomplete="off" value="<?php echo htmlspecialchars($val('current_ctc')); ?>" style="font-weight:800;"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Total Rise (B - A)</label><input type="number" class="emp-inp" id="total_rise_rs" autocomplete="off" value="<?php echo htmlspecialchars($val('total_rise_rs')); ?>"></div>
        </div>

        <div class="emp-sub-hd">Statutory (ESIC / EPF) &amp; Deductions</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-2 col-6">
                <label class="emp-lbl">ESIC Deduction</label>
                <select class="emp-inp" id="esic_ded" onchange="fun_esi(this.value)">
                    <option value="">Select</option>
                    <option value="Yes" <?php echo ($val('esic_ded') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($val('esic_ded') === 'No') ? 'selected' : ''; ?>>No</option>
                </select>
            </div>
            <div class="col-md-2 col-6"><label class="emp-lbl">ESIC (%)</label><input type="number" step="0.01" class="emp-inp" id="esic" autocomplete="off" value="<?php echo htmlspecialchars($val('esic')); ?>"></div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">EPF Deduction</label>
                <select class="emp-inp" id="pf_ded" onchange="fun_pf(this.value)">
                    <option value="">Select</option>
                    <option value="Yes" <?php echo ($val('pf_ded') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($val('pf_ded') === 'No') ? 'selected' : ''; ?>>No</option>
                </select>
            </div>
            <div class="col-md-2 col-6"><label class="emp-lbl">EPF (%)</label><input type="number" step="0.01" class="emp-inp" id="epf" autocomplete="off" value="<?php echo htmlspecialchars($val('epf')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Canteen</label><input type="number" class="emp-inp" id="lost_canteen" autocomplete="off" value="<?php echo htmlspecialchars($val('lost_canteen')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Breakfast</label><input type="number" class="emp-inp" id="lost_breakfast" autocomplete="off" value="<?php echo htmlspecialchars($val('lost_breakfast')); ?>" oninput="fun_cal_salary()"></div>

            <div class="col-md-2 col-6"><label class="emp-lbl">Bus</label><input type="number" class="emp-inp" id="lost_bus" autocomplete="off" value="<?php echo htmlspecialchars($val('lost_bus')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Advance (Auto)</label><input type="number" class="emp-inp" id="lost_advance" readonly value="<?php echo htmlspecialchars($val('lost_advance')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Bonus</label><input type="number" class="emp-inp" id="bonus" autocomplete="off" value="<?php echo htmlspecialchars($val('bonus')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Ex-Gratia</label><input type="number" class="emp-inp" id="ex_gratia" autocomplete="off" value="<?php echo htmlspecialchars($val('ex_gratia')); ?>" oninput="fun_cal_salary()"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Deduction Other 1</label><input type="number" class="emp-inp" id="lost_1" readonly value="<?php echo htmlspecialchars($val('lost_1')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Deduction Other 2</label><input type="number" class="emp-inp" id="lost_2" readonly value="<?php echo htmlspecialchars($val('lost_2')); ?>"></div>

            <div class="col-md-2 col-6"><label class="emp-lbl">Deduction Other 3</label><input type="number" class="emp-inp" id="lost_3" readonly value="<?php echo htmlspecialchars($val('lost_3')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Deduction Other 4</label><input type="number" class="emp-inp" id="lost_4" readonly value="<?php echo htmlspecialchars($val('lost_4')); ?>"></div>
            <div class="col-md-3 col-12"><label class="emp-lbl">Net CTC (₹)</label><input type="number" class="emp-inp" id="current_total_ctc" autocomplete="off" value="<?php echo htmlspecialchars($val('current_total_ctc')); ?>" style="font-weight:900;color:#e37209 !important;"></div>
        </div>

        <div class="emp-sub-hd">Master Roll Details (Compliance Register)</div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Display in Master Roll</label>
                <select class="emp-inp" id="mater_roll">
                    <option value="">Select</option>
                    <option value="Yes" <?php echo ($val('mater_roll') === 'Yes') ? 'selected' : ''; ?>>Yes</option>
                    <option value="No" <?php echo ($val('mater_roll') === 'No') ? 'selected' : ''; ?>>No</option>
                </select>
            </div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Basic (Master Roll)</label><input type="number" class="emp-inp" id="basic_salary_master_roll" autocomplete="off" value="<?php echo htmlspecialchars($val('basic_salary_master_roll')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">HRA (Master Roll)</label><input type="number" class="emp-inp" id="hra_master_roll" autocomplete="off" value="<?php echo htmlspecialchars($val('hra_master_roll')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Conv. (Master Roll)</label><input type="number" class="emp-inp" id="conv_master_roll" autocomplete="off" value="<?php echo htmlspecialchars($val('conv_master_roll')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Advance Ded. (MR)</label><input type="number" class="emp-inp" id="lost_advance_master_roll" readonly value="<?php echo htmlspecialchars($val('lost_advance_master_roll')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Other Ded. (MR)</label><input type="number" class="emp-inp" id="other_advance_master_roll" readonly value="<?php echo htmlspecialchars($val('other_advance_master_roll')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">DOJ (Master Roll)</label><input type="text" class="emp-inp" id="doj_master_roll" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($doj_master_roll); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">DOR (Master Roll)</label><input type="text" class="emp-inp" id="dor_master_roll" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($dor_master_roll); ?>"></div>
        </div>
    </div>

    <!-- ==================== TAB 4: BANK, KYC & NOMINEE ==================== -->
    <div class="emp-card emp-pane" data-epane="kyc" style="display:none;">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 4. Statutory IDs, Bank Details &amp; Nominee</h4>
        </div>
        <div class="row" style="row-gap:12px;">
            <div class="col-md-3 col-6"><label class="emp-lbl">UAN Number</label><input type="text" class="emp-inp" id="emp_uan" autocomplete="off" placeholder="12-digit UAN" value="<?php echo htmlspecialchars($val('emp_uan')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">EPF Code</label><input type="text" class="emp-inp" id="epf_code" autocomplete="off" value="<?php echo htmlspecialchars($val('epf_code')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">ESI Code</label><input type="text" class="emp-inp" id="esi_code" autocomplete="off" value="<?php echo htmlspecialchars($val('esi_code')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">PAN Number</label><input type="text" class="emp-inp" id="pan_no" autocomplete="off" maxlength="10" style="text-transform:uppercase;" placeholder="ABCDE1234F" value="<?php echo htmlspecialchars($val('pan_no')); ?>" oninput="this.value=this.value.toUpperCase();"></div>

            <div class="col-md-3 col-6"><label class="emp-lbl">Aadhaar Number (12 digits)</label><input type="text" class="emp-inp" id="aadhar_no" autocomplete="off" maxlength="14" placeholder="1234 5678 9012" value="<?php echo htmlspecialchars($val('aadhar_no')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Voter ID Number</label><input type="text" class="emp-inp" id="voter_id" autocomplete="off" value="<?php echo htmlspecialchars($val('voter_id')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Personal Contact No. 2</label><input type="text" class="emp-inp" id="personal_no2" autocomplete="off" placeholder="Alternate / Emergency" value="<?php echo htmlspecialchars($val('personal_no2')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Home Town Contact No.</label><input type="text" class="emp-inp" id="home_town_no" autocomplete="off" placeholder="Family contact" value="<?php echo htmlspecialchars($val('home_town_no')); ?>"></div>

            <div class="col-12"><div class="emp-sub-hd" style="margin:4px 0 0;">Bank Account &amp; Nominee Details</div></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Bank Name</label><input type="text" class="emp-inp" id="bank_name" autocomplete="off" placeholder="e.g. State Bank of India" value="<?php echo htmlspecialchars($val('bank_name')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Bank Account Number</label><input type="text" class="emp-inp" id="bank_account_no" autocomplete="off" placeholder="Account No." value="<?php echo htmlspecialchars($val('bank_account_no')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">IFSC Code</label><input type="text" class="emp-inp" id="co_mob_no" autocomplete="off" maxlength="11" style="text-transform:uppercase;" placeholder="SBIN0001234" value="<?php echo htmlspecialchars($val('co_mob_no')); ?>" oninput="this.value=this.value.toUpperCase();"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Nominee Name</label><input type="text" class="emp-inp" id="nominee_name" autocomplete="off" placeholder="Nominee full name" value="<?php echo htmlspecialchars($val('nominee_name')); ?>"></div>
            <div class="col-md-2 col-6"><label class="emp-lbl">Nominee Relation</label><input type="text" class="emp-inp" id="nominee_rel" autocomplete="off" placeholder="Father / Spouse / Mother" value="<?php echo htmlspecialchars($val('nominee_rel')); ?>"></div>
        </div>
    </div>

    <!-- ==================== TAB 5: ADDRESS & FAMILY ==================== -->
    <div class="emp-card emp-pane" data-epane="family" style="display:none;">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 5. Address &amp; Family Details</h4>
            <button type="button" class="emp-btn" onclick="copyPresentToPermanent()">Copy Present &rarr; Permanent Address</button>
        </div>
        <div class="row" style="row-gap:11px;">
            <div class="col-md-6">
                <label class="emp-lbl">Present Address</label>
                <textarea class="emp-inp" id="present_address" placeholder="Current local address"><?php echo htmlspecialchars($val('present_address')); ?></textarea>
            </div>
            <div class="col-md-6">
                <label class="emp-lbl">Permanent Address</label>
                <textarea class="emp-inp" id="permanent_address" placeholder="Permanent home address"><?php echo htmlspecialchars($val('permanent_address')); ?></textarea>
            </div>
            <div class="col-md-4 col-6">
                <label class="emp-lbl">PIN Code (Permanent)</label>
                <input type="text" class="emp-inp" id="pin_code_permanet" autocomplete="off" maxlength="10" value="<?php echo htmlspecialchars($val('pin_code_permanet')); ?>">
            </div>
            <div class="col-md-4 col-6">
                <label class="emp-lbl">State (Permanent)</label>
                <input type="text" class="emp-inp" id="state_par_address" list="emp_states_dl" autocomplete="off" placeholder="State name" value="<?php echo htmlspecialchars($val('state_par_address')); ?>">
                <datalist id="emp_states_dl">
                    <?php if (!empty($state)): foreach ($state as $st):
                        $sname = isset($st['name']) ? $st['name'] : (isset($st['state_name']) ? $st['state_name'] : '');
                        if ($sname !== ''): ?><option value="<?php echo htmlspecialchars($sname); ?>"></option><?php endif;
                    endforeach; endif; ?>
                </datalist>
            </div>
            <div class="col-md-4 col-6">
                <label class="emp-lbl">Date of Marriage</label>
                <input type="text" class="emp-inp" id="date_of_marriage" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($date_of_marriage); ?>">
            </div>

            <div class="col-12"><div class="emp-sub-hd" style="margin:4px 0 0;">Parents &amp; Spouse DOB (Father's &amp; Husband/Wife Name in Basic Details)</div></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Father's DOB</label><input type="text" class="emp-inp" id="fater_dob" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($fater_dob); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Mother's Name</label><input type="text" class="emp-inp" id="mother_name" autocomplete="off" value="<?php echo htmlspecialchars($val('mother_name')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Mother's DOB</label><input type="text" class="emp-inp" id="mother_dob" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($mother_dob); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Husband / Wife DOB</label><input type="text" class="emp-inp" id="spouse_no" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($spouse_no); ?>"></div>

            <div class="col-12"><div class="emp-sub-hd" style="margin:6px 0 6px;">Children Details (Optional)</div></div>
            <div class="col-12">
                <div style="overflow-x:auto;">
                    <table class="emp-child-tbl">
                        <thead>
                            <tr><th style="width:70px;">Child</th><th>Child Name</th><th style="width:140px;">Gender</th><th style="width:160px;">DOB (DD-MM-YYYY)</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $cdobs = array(1 => $child_dob1, 2 => $child_dob2, 3 => $child_dob3, 4 => $child_dob4);
                            for ($ci = 1; $ci <= 4; $ci++):
                                $cg = $val('child_gender' . $ci);
                            ?>
                            <tr>
                                <td style="font-weight:800;">Child <?php echo $ci; ?></td>
                                <td><input type="text" class="emp-inp" style="height:31px;" id="child_name<?php echo $ci; ?>" autocomplete="off" value="<?php echo htmlspecialchars($val('child_name' . $ci)); ?>"></td>
                                <td>
                                    <select class="emp-inp" style="height:31px;" id="child_gender<?php echo $ci; ?>">
                                        <option value="Male" <?php echo ($cg === 'Male') ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo ($cg === 'Female') ? 'selected' : ''; ?>>Female</option>
                                    </select>
                                </td>
                                <td><input type="text" class="emp-inp" style="height:31px;" id="child_dob<?php echo $ci; ?>" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($cdobs[$ci]); ?>"></td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== TAB 6: STATUS, ASSETS, EXIT & LOGIN ==================== -->
    <div class="emp-card emp-pane" data-epane="status" style="display:none;">
        <div class="emp-sec-hd">
            <h4><span class="emp-sec-dot"></span> 6. Employment Status, Assets, Compliance &amp; ERP Login</h4>
        </div>
        <div class="row" style="row-gap:12px;">
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Active Status</label>
                <select class="emp-inp" id="active">
                    <option value="Active" <?php echo ($val('active', 'Active') === 'Active') ? 'selected' : ''; ?>>Active</option>
                    <option value="Deactive" <?php echo ($val('active') === 'Deactive') ? 'selected' : ''; ?>>Deactive</option>
                    <option value="Pending" <?php echo ($val('active') === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="Banned" <?php echo ($val('active') === 'Banned') ? 'selected' : ''; ?>>Banned</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Draft Entry</label>
                <select class="emp-inp" id="draft_entry">
                    <option value="0" <?php echo ($val('draft_entry', '0') == '0') ? 'selected' : ''; ?>>No (Final)</option>
                    <option value="1" <?php echo ($val('draft_entry') == '1') ? 'selected' : ''; ?>>Yes (Draft)</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="emp-lbl">Attendance Entry</label>
                <select class="emp-inp" id="attendance_entry">
                    <option value="0" <?php echo ($val('attendance_entry', '0') == '0') ? 'selected' : ''; ?>>Yes</option>
                    <option value="1" <?php echo ($val('attendance_entry') == '1') ? 'selected' : ''; ?>>No</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">ERP Login Status</label>
                <select class="emp-inp" id="status">
                    <option value="Deactive" <?php echo ($val('status', 'Deactive') === 'Deactive') ? 'selected' : ''; ?>>Deactive (No ERP Login)</option>
                    <option value="Active" <?php echo ($val('status') === 'Active') ? 'selected' : ''; ?>>Active (Allow ERP Login)</option>
                </select>
            </div>
            <div class="col-md-3 col-6">
                <label class="emp-lbl">Login Location</label>
                <select class="emp-inp" id="login_from_other_ip">
                    <option value="0" <?php echo ($val('login_from_other_ip', '0') == '0') ? 'selected' : ''; ?>>Only From Company IP</option>
                    <option value="1" <?php echo ($val('login_from_other_ip') == '1') ? 'selected' : ''; ?>>Everywhere</option>
                </select>
            </div>

            <div class="col-12">
                <div class="emp-sub-hd" style="margin:4px 0 8px;">Company Assets Issued</div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                    <?php if (!empty($assetList)):
                        foreach ($assetList as $key => $asset):
                            $asset = trim($asset);
                            if ($asset === '') continue;
                            $checked = in_array($asset, $selectedAssets, true) ? 'checked' : '';
                    ?>
                        <label class="emp-asset-chip" for="asset_<?php echo $key; ?>">
                            <input type="checkbox" name="asset_issue[]" id="asset_<?php echo $key; ?>" value="<?php echo htmlspecialchars($asset); ?>" <?php echo $checked; ?>>
                            <span><?php echo htmlspecialchars($asset); ?></span>
                        </label>
                    <?php endforeach; else: ?>
                        <span style="font-size:12px;color:var(--erp-text-muted);">No company asset list configured in Settings.</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-12"><div class="emp-sub-hd" style="margin:6px 0 0;">HR Compliance &amp; Exit Notes (Optional)</div></div>
            <div class="col-md-4"><label class="emp-lbl">Company Assets Notes</label><input type="text" class="emp-inp" id="owner_comp_assets" value="<?php echo htmlspecialchars($val('owner_comp_assets')); ?>"></div>
            <div class="col-md-4"><label class="emp-lbl">Confidentiality Undertaking</label><input type="text" class="emp-inp" id="conf_undertaking" value="<?php echo htmlspecialchars($val('conf_undertaking')); ?>"></div>
            <div class="col-md-4"><label class="emp-lbl">Warning Letter Notes</label><input type="text" class="emp-inp" id="warning_letter" value="<?php echo htmlspecialchars($val('warning_letter')); ?>"></div>
            <div class="col-md-3 col-6"><label class="emp-lbl">Date of Leaving</label><input type="text" class="emp-inp" id="date_of_leave" placeholder="DD-MM-YYYY" autocomplete="off" value="<?php echo htmlspecialchars($date_of_leave); ?>"></div>
            <div class="col-md-4 col-6"><label class="emp-lbl">Reason for Leaving 1</label><input type="text" class="emp-inp" id="reason_leaving1" value="<?php echo htmlspecialchars($val('reason_leaving1')); ?>"></div>
            <div class="col-md-5 col-12"><label class="emp-lbl">Reason for Leaving 2</label><input type="text" class="emp-inp" id="reason_leaving2" value="<?php echo htmlspecialchars($val('reason_leaving2')); ?>"></div>
        </div>
    </div>

    <!-- STICKY FOOTER ACTION BAR -->
    <div class="emp-footer-bar">
        <div style="display:flex;gap:8px;align-items:center;">
            <button type="button" class="emp-btn" id="empPrevBtn" onclick="stepEmpTab(-1)">&larr; Previous</button>
            <button type="button" class="emp-btn" id="empNextBtn" onclick="stepEmpTab(1)">Next &rarr;</button>
        </div>
        <div style="display:flex;gap:10px;align-items:center;">
            <span id="wait" style="color:#e37209;display:none;font-weight:700;font-size:12.5px;">Saving Employee...</span>
            <button type="button" class="emp-btn emp-btn-green" id="new_emp_save" style="height:38px;padding:0 24px;font-size:13px;">
                <i class="i-Yes"></i> <?php echo $is_edit ? 'Update Employee' : 'Save Employee'; ?>
            </button>
        </div>
    </div>
</div>

<script>
var EMP_TAB_ORDER = ['basic', 'job', 'salary', 'kyc', 'family', 'status'];
var EMP_CUR_TAB   = 'basic';
var EMP_SHOW_ALL  = false;

window.switchEmpTab = function(tabKey) {
    EMP_SHOW_ALL = false;
    EMP_CUR_TAB = tabKey;
    document.getElementById('empToggleAllBtn').textContent = 'Show All Sections';
    document.querySelectorAll('.emp-tab').forEach(function(b){
        b.classList.toggle('active', b.getAttribute('data-etab') === tabKey);
    });
    document.querySelectorAll('.emp-pane').forEach(function(p){
        p.style.display = (p.getAttribute('data-epane') === tabKey) ? '' : 'none';
    });
    var idx = EMP_TAB_ORDER.indexOf(tabKey);
    document.getElementById('empPrevBtn').style.display = (idx > 0) ? '' : 'none';
    document.getElementById('empNextBtn').style.display = (idx < EMP_TAB_ORDER.length - 1) ? '' : 'none';
};

window.stepEmpTab = function(delta) {
    var idx = EMP_TAB_ORDER.indexOf(EMP_CUR_TAB);
    var nxt = idx + delta;
    if (nxt >= 0 && nxt < EMP_TAB_ORDER.length) {
        switchEmpTab(EMP_TAB_ORDER[nxt]);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
};

window.toggleAllEmpSections = function() {
    EMP_SHOW_ALL = !EMP_SHOW_ALL;
    if (EMP_SHOW_ALL) {
        document.getElementById('empToggleAllBtn').textContent = 'Tabbed View';
        document.querySelectorAll('.emp-pane').forEach(function(p){ p.style.display = ''; });
        document.querySelectorAll('.emp-tab').forEach(function(b){ b.classList.remove('active'); });
        document.getElementById('empPrevBtn').style.display = 'none';
        document.getElementById('empNextBtn').style.display = 'none';
    } else {
        switchEmpTab(EMP_CUR_TAB || 'basic');
    }
};

window.onPayrollUnitChange = function(val) {
    if (val && !$('#plant').val()) {
        $('#plant').val(val);
    }
    getNextEmpcode(val);
};

window.autoCalcEmpAge = function() {
    var s = String($('#dob').val() || '').trim();
    var m = s.match(/^(\d{2})-(\d{2})-(\d{4})$/);
    if (!m) return;
    var dob = new Date(parseInt(m[3]), parseInt(m[2]) - 1, parseInt(m[1]));
    if (isNaN(dob.getTime())) return;
    var today = new Date();
    var age = today.getFullYear() - dob.getFullYear();
    var md = today.getMonth() - dob.getMonth();
    if (md < 0 || (md === 0 && today.getDate() < dob.getDate())) age--;
    if (age >= 14 && age <= 90) $('#age').val(age);
};

window.autoCalcEmpExp = function() {
    var p1 = parseFloat($('#past_exp').val() || 0) || 0;
    var p2 = parseFloat($('#pres_exp').val() || 0) || 0;
    if (p1 > 0 || p2 > 0) $('#total_exp').val((p1 + p2).toFixed(1).replace(/\.0$/, ''));
};

window.copyPresentToPermanent = function() {
    $('#permanent_address').val($('#present_address').val());
};

function getNextEmpcode(company_role) {
    if (!company_role) return;
    $.post(
        "<?= base_url('index.php/Hr/get_next_emp_code') ?>",
        { company_role: company_role },
        function (res) {
            if (typeof res === 'string') {
                try { res = JSON.parse(res); } catch (e) { return; }
            }
            if (res.emp_code !== undefined) {
                $('#emp_code').val(res.emp_code);
                fun_check_emp_code(res.emp_code);
            }
            if (res.warning) {
                $('#warningMsg').text('Warning: ' + res.warning).show();
            } else if (res.error) {
                $('#warningMsg').text(res.error).show();
                $('#emp_code').val('');
            } else {
                $('#warningMsg').text('').hide();
            }
        }
    );
}

function fun_esi(val) {
    document.getElementById('esic').value = (val === 'Yes') ? '0.75' : '';
    updateLiveStatLabel();
}
function fun_pf(val) {
    document.getElementById('epf').value = (val === 'Yes') ? '12' : '';
    updateLiveStatLabel();
}
function updateLiveStatLabel() {
    var pf = $('#pf_ded').val() === 'Yes' ? ('PF ' + ($('#epf').val() || '12') + '%') : 'No PF';
    var es = $('#esic_ded').val() === 'Yes' ? ('ESIC ' + ($('#esic').val() || '0.75') + '%') : 'No ESIC';
    $('#live_stat_lbl').text(pf + ' • ' + es);
}

function fun_cal_salary() {
    var n = function(id) { return parseFloat((document.getElementById(id) || {}).value || 0) || 0; };
    var total_ctc = n('basic_salary') + n('hra') + n('conv') + n('city_comp') + n('other_allow') +
                    n('spl_pay') + n('medi_rem') + n('fuel_reimb') + n('get_attendance_all') +
                    n('get_el_encashment') + n('get_cl_encashment') + n('get_other1') + n('get_other2') +
                    n('get_other3') + n('get_other4');

    document.getElementById('current_ctc').value = total_ctc.toFixed(0);
    if (total_ctc > 0) {
        if (total_ctc <= 15000) { document.getElementById('pf_ded').value = 'Yes'; fun_pf('Yes'); }
        else { document.getElementById('pf_ded').value = 'No'; fun_pf('No'); }
    }

    var ctc_at_join = n('ctc_at_join');
    document.getElementById('total_rise_rs').value = (total_ctc - ctc_at_join).toFixed(0);

    var total_ded = n('ctc_on_probation') + n('trainee_probn_ctc') + n('lost_canteen') +
                    n('lost_breakfast') + n('lost_bus') + n('lost_advance') + n('bonus') +
                    n('ex_gratia') + n('lost_1') + n('lost_2') + n('lost_3') + n('lost_4');
    var net_ctc = total_ctc - total_ded;
    document.getElementById('current_total_ctc').value = net_ctc.toFixed(0);

    if (total_ctc > 0) {
        if (net_ctc <= 21000) { document.getElementById('esic_ded').value = 'Yes'; fun_esi('Yes'); }
        else { document.getElementById('esic_ded').value = 'No'; fun_esi('No'); }
    }

    $('#live_gross_lbl').text('₹' + Math.round(total_ctc).toLocaleString('en-IN'));
    $('#live_ded_lbl').text('₹' + Math.round(total_ded).toLocaleString('en-IN'));
    $('#live_ctc_lbl').text('₹' + Math.round(net_ctc).toLocaleString('en-IN'));
    updateLiveStatLabel();
}

(function(){
    switchEmpTab('basic');
    updateLiveStatLabel();
})();
</script>

<?php $this->load->view('js/hr_js'); ?>
