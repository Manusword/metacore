<?php
$d = (isset($p360) && is_array($p360) && !empty($p360['emp'])) ? $p360 : array();
$emp = $d['emp'] ?? array();
if (empty($emp) && !empty($res2)) {
    $emp = is_array($res2[0] ?? null) ? $res2[0] : (array)$res2[0];
}
if (empty($emp)) {
    echo '<div class="alert alert-danger m-3">Employee record not found.</div>';
    return;
}
$ecode = $d['emp_code'] ?? ($emp['emp_code'] ?? ($emp['username'] ?? ''));
$fname = $d['full_name'] ?? trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? '')) ?: $ecode;
$dept  = $d['dept_name'] ?? '';
$desig = $d['desig_name'] ?? ($emp['join_desig'] ?? '');
$yr    = $d['year'] ?? date('Y');
$years = $d['years'] ?? array(date('Y'));
$ak    = $d['att_kpi'] ?? array('days'=>0,'full_days'=>0,'duty_hrs'=>0,'ot_hrs'=>0);
$pk    = $d['prod_kpi'] ?? array('entries'=>0,'total_kg'=>0,'scrap_kg'=>0,'spools'=>0,'avg_eff'=>0,'down_min'=>0);
$sk    = $d['skill'] ?? array();
$cid   = intval($emp['company_id'] ?? ($this->session->userdata('company_id') ?: 1));
$resolve_emp_file = function($col, $folder) use ($emp, $cid) {
    $fn = trim((string)($emp[$col] ?? ''));
    if ($fn === '') return '';
    if (strpos($fn, '/') !== false && file_exists(FCPATH . ltrim($fn, '/'))) return base_url(ltrim($fn, '/'));
    $p1 = "pic/{$cid}/employee/{$folder}/{$fn}";
    if (file_exists(FCPATH . $p1)) return base_url($p1);
    $p2 = "pic/employee/{$folder}/{$fn}";
    if (file_exists(FCPATH . $p2)) return base_url($p2);
    return base_url($p1);
};
$pic   = $resolve_emp_file('profile_pic', 'dp');
$doc_map = array(
    'resume_photo'      => array('label' => 'Resume',       'folder' => 'resume'),
    'adhar_photo'       => array('label' => 'Aadhaar Card', 'folder' => 'adhar'),
    'other_id_photo'    => array('label' => 'PAN Card',     'folder' => 'pan'),
    'bank_photo'        => array('label' => 'Bank Passbook','folder' => 'bank'),
    'epf_photo'         => array('label' => 'EPF Doc',      'folder' => 'epf'),
    'esi_photo'         => array('label' => 'ESI Doc',      'folder' => 'esi'),
    'other_docs_photo'  => array('label' => 'Other Doc 1',  'folder' => 'other_docs1'),
    'other_docs2_photo' => array('label' => 'Other Doc 2',  'folder' => 'other_docs2'),
    'other_docs3_photo' => array('label' => 'Other Doc 3',  'folder' => 'other_docs3'),
    'other_docs4_photo' => array('label' => 'Other Doc 4',  'folder' => 'other_docs4'),
);
$url_base = base_url('index.php/Welcome/home?Hr/profile/' . urlencode($ecode) . '/');
?>
<style>
    .e360-wrap { color: var(--erp-text); font-size: 12.5px; }
    .e360-hero {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-left: 5px solid #e37209; border-radius: 12px; padding: 14px 18px; margin-bottom: 12px;
    }
    .e360-avatar {
        width: 128px; height: 152px; border-radius: 10px; object-fit: cover;
        border: 3px solid #e37209; background: var(--erp-surface-2);
        box-shadow: 0 4px 12px rgba(0,0,0,0.18);
        display: flex; align-items: center; justify-content: center; font-size: 46px; font-weight: 800; color: #e37209; flex-shrink: 0;
    }
    .e360-doc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: 9px; }
    .e360-doc-card {
        display: flex; flex-direction: column; align-items: center; text-align: center;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); border-radius: 8px;
        padding: 6px; text-decoration: none !important; color: var(--erp-text-strong) !important;
        transition: border-color 0.14s ease, transform 0.14s ease;
    }
    .e360-doc-card:hover { border-color: #e37209; transform: translateY(-2px); }
    .e360-doc-thumb { width: 100%; height: 68px; object-fit: cover; border-radius: 5px; background: var(--erp-surface-raised); display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 4px; }
    .e360-yrbar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 12px; }
    .e360-yrbtn {
        padding: 4px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 700; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
    }
    .e360-yrbtn.active { background: #e37209 !important; border-color: #e37209 !important; color: #fff !important; }
    .e360-kpis {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 9px; margin-bottom: 14px;
    }
    .e360-kpi {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-top: 3px solid #e37209; border-radius: 9px; padding: 9px 12px;
    }
    .e360-kpi.blue   { border-top-color: #0284c7; }
    .e360-kpi.green  { border-top-color: #16a34a; }
    .e360-kpi.red    { border-top-color: #dc2626; }
    .e360-kpi.purple { border-top-color: #7c3aed; }
    .e360-kpi.amber  { border-top-color: #d97706; }
    .e360-kl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
    .e360-kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.25; }
    .e360-ks { font-size: 10.5px; color: var(--erp-text-muted); }
    .e360-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .e360-tbtn {
        padding: 6px 12px; border-radius: 7px; font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong);
    }
    .e360-tbtn.active { background: #0f172a !important; color: #fff !important; border-color: #e37209 !important; }
    .e360-card {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-radius: 10px; padding: 12px 14px; margin-bottom: 12px;
    }
    .e360-sec { font-size: 13px; font-weight: 800; color: #e37209; margin-bottom: 8px; }
    .e360-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; }
    .e360-tbl th { background: var(--erp-surface-2); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong); padding: 5px 7px; text-align: left; white-space: nowrap; }
    .e360-tbl td { border: 1px solid var(--erp-border); padding: 5px 7px; vertical-align: top; }
    .e360-kv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 8px; }
    .e360-kv-box { background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 7px; padding: 7px 10px; }
    .e360-kv-box small { display: block; font-size: 10px; font-weight: 700; color: var(--erp-text-muted); text-transform: uppercase; }
    .e360-kv-box b { color: var(--erp-text-strong); font-size: 12px; }
    .e360-pill { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap; }
    .e360-ok { background: #dcfce7; color: #166534; }
    .e360-warn { background: #fef3c7; color: #92400e; }
    .e360-bad { background: #fee2e2; color: #991b1b; }
    .e360-info { background: #e0f2fe; color: #075985; }
    .e360-pane { display: none; }
    .e360-pane.active { display: block; }
    @media print {
        .e360-noprint, .main-header, .side-content-wrap, .sidebar-left, .sidebar-left-secondary, .layout-sidebar-large .main-content-wrap::before, nav, header, aside { display: none !important; }
        body, html, .app-admin-wrap, .main-content-wrap, .main-content {
            background: #fff !important; color: #111 !important;
            margin: 0 !important; padding: 0 !important; width: 100% !important;
            height: auto !important; overflow: visible !important; position: static !important;
        }
        .e360-wrap { visibility: visible !important; display: block !important; width: 100% !important; padding: 4mm !important; }
        .e360-wrap * { visibility: visible !important; color: #111 !important; }
        .e360-pane { display: block !important; page-break-inside: avoid; }
        .e360-card { border: 1px solid #bbb !important; background: #fff !important; box-shadow: none !important; }
    }
</style>

<div class="main-content e360-wrap">
    <!-- Hero Profile Card -->
    <div class="e360-hero" style="align-items:stretch;">
        <?php if ($pic): ?>
            <img src="<?php echo htmlspecialchars($pic); ?>" class="e360-avatar" alt="Photo" style="cursor:zoom-in;" title="Click to view full size DP" onclick="e360OpenDp('<?php echo htmlspecialchars($pic); ?>')" onerror="this.style.display='none'">
        <?php else: ?>
            <div class="e360-avatar"><?php echo strtoupper(substr($fname, 0, 1)); ?></div>
        <?php endif; ?>

        <div style="flex:1; min-width:260px; display:flex; flex-direction:column; justify-content:space-between; gap:9px;">
            <!-- Row 1: Name/Badges + Compact 2x2 Action Buttons -->
            <div class="d-flex flex-wrap justify-content-between align-items-start" style="gap:10px;">
                <div class="d-flex flex-wrap align-items-center" style="gap:7px;">
                    <h2 style="margin:0; font-size:1.45rem; font-weight:800; color:var(--erp-text-strong); line-height:1.15;"><?php echo htmlspecialchars($fname); ?></h2>
                    <span class="e360-pill e360-info"><?php echo htmlspecialchars($ecode); ?></span>
                    <span class="e360-pill <?php echo (($emp['status'] ?? '') === 'Active') ? 'e360-ok' : 'e360-bad'; ?>"><?php echo htmlspecialchars($emp['status'] ?? 'Active'); ?></span>
                    <?php if (!empty($sk['skill_level'])): ?>
                        <span class="e360-pill e360-warn">⭐ <?php echo htmlspecialchars($sk['skill_level']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="e360-noprint" style="display:grid; grid-template-columns:repeat(2, auto); gap:5px;">
                    <a href="<?php echo base_url('index.php/Welcome/home?Hr/emp_dp_save'); ?>" class="btn btn-sm btn-primary font-weight-bold" style="font-size:11px; padding:4px 9px;">📷 Upload DP / Docs</a>
                    <button type="button" class="btn btn-sm" style="background:#e37209;color:#fff;font-weight:700;font-size:11px;padding:4px 9px;" onclick="window.print()">🖨 Print 360° Profile</button>
                    <a href="<?php echo base_url('index.php/Hr/profile2/' . urlencode($ecode)); ?>" target="_blank" class="btn btn-sm btn-info font-weight-bold" style="font-size:11px; padding:4px 9px;">📝 Employment Form</a>
                    <a href="<?php echo base_url('index.php/Hr/appointment_latter/' . urlencode($ecode)); ?>" target="_blank" class="btn btn-sm btn-secondary font-weight-bold" style="font-size:11px; padding:4px 9px;">📄 Appointment Letter</a>
                </div>
            </div>

            <!-- Row 2: Clean 4-Column Mini Info Cards -->
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:7px;">
                <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:7px; padding:5px 9px;">
                    <small style="display:block; font-size:9.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Dept / Designation</small>
                    <b style="font-size:12px; color:var(--erp-text-strong);">🏭 <?php echo htmlspecialchars($dept ?: '-'); ?><?php echo $desig ? (' • ' . htmlspecialchars($desig)) : ''; ?></b>
                </div>
                <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:7px; padding:5px 9px;">
                    <small style="display:block; font-size:9.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Date of Joining</small>
                    <b style="font-size:12px; color:var(--erp-text-strong);">📅 <?php echo (!empty($emp['doj']) && $emp['doj'] !== '0000-00-00') ? date('d M Y', strtotime($emp['doj'])) : '-'; ?></b>
                </div>
                <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:7px; padding:5px 9px;">
                    <small style="display:block; font-size:9.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Mobile</small>
                    <b style="font-size:12px; color:var(--erp-text-strong);">📞 <?php echo htmlspecialchars($emp['mob'] ?: '-'); ?></b>
                </div>
                <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:7px; padding:5px 9px;">
                    <small style="display:block; font-size:9.5px; font-weight:700; color:var(--erp-text-muted); text-transform:uppercase;">Email</small>
                    <b style="font-size:12px; color:var(--erp-text-strong); word-break:break-all;">✉ <?php echo htmlspecialchars($emp['email'] ?: '-'); ?></b>
                </div>
            </div>

            <!-- Row 3: Highlighted Tenure / Days / Present Pills -->
            <?php $ten = $d['tenure'] ?? array(); if (!empty($ten['valid'])): ?>
            <div class="d-flex flex-wrap align-items-center" style="gap:7px;">
                <span style="display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:999px; font-size:11px; font-weight:800; background:rgba(227,114,9,0.16); color:#c25a00; border:1px solid rgba(227,114,9,0.45);">
                    ⏳ Tenure: <?php echo htmlspecialchars($ten['label']); ?>
                </span>
                <span style="display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:999px; font-size:11px; font-weight:800; background:#e0f2fe; color:#075985; border:1px solid #7dd3fc;">
                    📆 Total Days Since DOJ: <?php echo number_format(intval($ten['total_days'])); ?> Days
                </span>
                <span style="display:inline-flex; align-items:center; gap:4px; padding:4px 11px; border-radius:999px; font-size:11px; font-weight:800; background:#dcfce7; color:#166534; border:1px solid #86efac;">
                    ✅ Total Present: <?php echo number_format(intval($ten['lifetime_present'])); ?> Days (<?php echo $ten['present_pct']; ?>%)
                </span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Year-Wise Selector Bar -->
    <div class="e360-yrbar e360-noprint">
        <span style="font-size:11.5px; font-weight:800; color:var(--erp-text-muted);">📅 YEAR:</span>
        <?php foreach ($years as $y): ?>
            <a href="<?php echo $url_base . $y; ?>" class="e360-yrbtn <?php echo ($yr === $y) ? 'active' : ''; ?>"><?php echo $y; ?></a>
        <?php endforeach; ?>
        <a href="<?php echo $url_base . 'ALL'; ?>" class="e360-yrbtn <?php echo ($yr === 'ALL') ? 'active' : ''; ?>">ALL YEARS</a>
        <span style="margin-left:auto; font-size:11px; color:var(--erp-text-muted);">Showing data for: <b style="color:#e37209;"><?php echo htmlspecialchars($yr); ?></b></span>
    </div>

    <!-- 8 High-Impact KPI Cards -->
    <div class="e360-kpis">
        <div class="e360-kpi blue"><div class="e360-kl">Attendance</div><div class="e360-kv"><?php echo intval($ak['days']); ?> Days</div><div class="e360-ks">Full: <?php echo intval($ak['full_days']); ?> • OT: <?php echo number_format($ak['ot_hrs'], 1); ?>h</div></div>
        <div class="e360-kpi green"><div class="e360-kl">Salary Paid</div><div class="e360-kv">₹<?php echo number_format($d['sal_total'] ?? 0, 0); ?></div><div class="e360-ks"><?php echo count($d['salaries'] ?? array()); ?> Sheets</div></div>
        <div class="e360-kpi amber"><div class="e360-kl">Advances</div><div class="e360-kv">₹<?php echo number_format($d['adv_total'] ?? 0, 0); ?></div><div class="e360-ks"><?php echo count($d['advances'] ?? array()); ?> Adv • <?php echo count($d['loans'] ?? array()); ?> Loans</div></div>
        <div class="e360-kpi"><div class="e360-kl">Production</div><div class="e360-kv"><?php echo number_format($pk['total_kg'], 0); ?> Kg</div><div class="e360-ks">Avg Eff: <b><?php echo $pk['avg_eff']; ?>%</b> • <?php echo intval($pk['spools']); ?> Spools</div></div>
        <div class="e360-kpi red"><div class="e360-kl">Scrap</div><div class="e360-kv"><?php echo number_format($pk['scrap_kg'], 1); ?> Kg</div><div class="e360-ks"><?php echo count($d['scraps'] ?? array()); ?> Scrap Logs</div></div>
        <div class="e360-kpi blue"><div class="e360-kl">QC Batches</div><div class="e360-kv"><?php echo count($d['qc_logs'] ?? array()); ?></div><div class="e360-ks">Complaints: <?php echo count($d['capas'] ?? array()); ?></div></div>
        <div class="e360-kpi purple"><div class="e360-kl">Breakdowns</div><div class="e360-kv"><?php echo count($d['breakdowns'] ?? array()); ?></div><div class="e360-ks">Store: <?php echo count($d['store_issues'] ?? array()); ?> • GP: <?php echo count($d['gate_passes'] ?? array()); ?></div></div>
        <div class="e360-kpi green"><div class="e360-kl">ISO Training</div><div class="e360-kv"><?php echo count($d['trainings'] ?? array()); ?></div><div class="e360-ks">Skill: <?php echo htmlspecialchars($sk['skill_level'] ?? 'Unrated'); ?></div></div>
    </div>

    <!-- ALWAYS-VISIBLE OVERVIEW & UPLOADED DOCUMENTS (Above Tabs) -->
    <div class="e360-card">
        <div class="e360-sec">👤 Personal, Job &amp; Statutory Details</div>
        <div class="e360-kv-grid">
            <?php
            $kv = array(
                'Employee Code' => $ecode, 'Bio / Pay Code' => trim(($emp['bio_code'] ?? '') . ' / ' . ($emp['pay_code'] ?? '')),
                'Gender / Blood' => trim(($emp['gender'] ?? '-') . ' / ' . ($emp['blood_group'] ?? '-')),
                'DOB' => ($emp['dob'] ?? '') && $emp['dob'] !== '0000-00-00' ? date('d M Y', strtotime($emp['dob'])) : '-',
                'Father / Spouse' => trim(($emp['father_name'] ?? '-') . ($emp['spouse_name'] ? ' / ' . $emp['spouse_name'] : '')),
                'Qualification' => $emp['quli'] ?? '-',
                'Current Shift' => $emp['current_shift'] ?? '-', 'Grade / Level' => trim(($emp['current_grade'] ?? '-') . ' / ' . ($emp['current_level'] ?? '-')),
                'PAN / Aadhaar' => trim(($emp['pan_no'] ?? '-') . ' / ' . ($emp['aadhar_no'] ?? '-')),
                'Bank / Account' => trim(($emp['bank_name'] ?? '-') . ' / ' . ($emp['bank_account_no'] ?? '-')),
                'UAN / EPF / ESI' => trim(($emp['emp_uan'] ?? '-') . ' / ' . ($emp['epf_code'] ?? '-') . ' / ' . ($emp['esi_code'] ?? '-')),
                'Current CTC / Gross' => '₹' . number_format(floatval($emp['current_ctc'] ?? 0), 0) . ' / ₹' . number_format(floatval($emp['basic_salary'] ?? 0) + floatval($emp['hra'] ?? 0) + floatval($emp['conv'] ?? 0) + floatval($emp['other_allow'] ?? 0), 0),
                'Increment Due' => ($emp['increment_due_date'] ?? '') && $emp['increment_due_date'] !== '0000-00-00' ? date('d M Y', strtotime($emp['increment_due_date'])) : ($emp['increment_due_month'] ?? '-'),
                'Last Promotion' => ($emp['last_promotion_date'] ?? '') && $emp['last_promotion_date'] !== '0000-00-00' ? date('d M Y', strtotime($emp['last_promotion_date'])) : '-',
                'Leave Quota (CL/SL/EL)' => intval($emp['leave_cl'] ?? 0) . ' / ' . intval($emp['leave_sl'] ?? 0) . ' / ' . intval($emp['leave_el'] ?? 0),
                'Present Address' => $emp['present_address'] ?? '-',
            );
            foreach ($kv as $k => $v): ?>
                <div class="e360-kv-box"><small><?php echo $k; ?></small><b><?php echo htmlspecialchars((string)$v ?: '-'); ?></b></div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Year-Wise Activity Tabs (Documents moved to its own dedicated tab!) -->
    <div class="e360-tabs e360-noprint">
        <button class="e360-tbtn active" onclick="e360Tab('att', this)">🕒 Attendance (<?php echo count($d['attendance'] ?? array()); ?>)</button>
        <button class="e360-tbtn" onclick="e360Tab('docs', this)">📎 Documents</button>
        <button class="e360-tbtn" onclick="e360Tab('pay', this)">💰 Payroll / Adv / Loan</button>
        <button class="e360-tbtn" onclick="e360Tab('leave', this)">🗓 Leave &amp; Apps (<?php echo count($d['leaves'] ?? array()) + count($d['apps'] ?? array()); ?>)</button>
        <button class="e360-tbtn" onclick="e360Tab('prod', this)">⚙️ Production &amp; Scrap (<?php echo count($d['production'] ?? array()); ?>)</button>
        <button class="e360-tbtn" onclick="e360Tab('qc', this)">🔬 QC &amp; Complaints (<?php echo count($d['qc_logs'] ?? array()) + count($d['capas'] ?? array()); ?>)</button>
        <button class="e360-tbtn" onclick="e360Tab('maint', this)">🔧 Breakdown / Store / RGP</button>
        <button class="e360-tbtn" onclick="e360Tab('skill', this)">🎓 Training &amp; Skill (<?php echo count($d['trainings'] ?? array()); ?>)</button>
    </div>

    <!-- DEDICATED DOCUMENTS TAB -->
    <div id="e360_docs" class="e360-pane">
        <div class="e360-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div class="e360-sec mb-0">📎 Uploaded KYC &amp; Employee Documents</div>
                <a href="<?php echo base_url('index.php/Welcome/home?Hr/emp_dp_save'); ?>" class="e360-noprint" style="font-size:11px; font-weight:700; color:#e37209; text-decoration:none;">+ Upload / Update Docs &rarr;</a>
            </div>
            <div class="e360-doc-grid">
                <?php if ($pic): ?>
                <a href="javascript:void(0)" onclick="e360OpenDp('<?php echo htmlspecialchars($pic); ?>')" class="e360-doc-card" title="Click to zoom DP">
                    <img src="<?php echo htmlspecialchars($pic); ?>" class="e360-doc-thumb" alt="DP">
                    <span style="font-size:10.5px; font-weight:700;">Profile DP</span>
                </a>
                <?php endif; ?>
                <?php $any_doc = !empty($pic); foreach ($doc_map as $col => $meta):
                    if (empty($emp[$col])) continue;
                    $any_doc = true;
                    $durl = $resolve_emp_file($col, $meta['folder']);
                    $ext = strtolower(pathinfo((string)$emp[$col], PATHINFO_EXTENSION));
                    $is_img = in_array($ext, array('jpg','jpeg','png','webp','gif'), true);
                ?>
                    <a href="<?php echo htmlspecialchars($durl); ?>" target="_blank" class="e360-doc-card" title="Open <?php echo htmlspecialchars($meta['label']); ?>">
                        <?php if ($is_img): ?>
                            <img src="<?php echo htmlspecialchars($durl); ?>" class="e360-doc-thumb" alt="<?php echo htmlspecialchars($meta['label']); ?>" onerror="this.outerHTML='<div class=&quot;e360-doc-thumb&quot;>📄</div>'">
                        <?php else: ?>
                            <div class="e360-doc-thumb">📕</div>
                        <?php endif; ?>
                        <span style="font-size:10.5px; font-weight:700;"><?php echo htmlspecialchars($meta['label']); ?></span>
                    </a>
                <?php endforeach; if (!$any_doc): ?>
                    <div style="grid-column:1/-1; color:var(--erp-text-muted); font-size:11.5px;">No documents uploaded yet. Upload DP, Aadhaar, PAN, Bank, EPF, ESI &amp; Resume from <b>Hr/emp_dp_save</b>.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TAB 1: ATTENDANCE & MONTHLY SALARY (Exact Original Year-Wise Matrix!) -->
    <div id="e360_att" class="e360-pane active">
        <?php
        $this->load->model('Hrmodel');
        $att_years = ($yr === 'ALL') ? $years : array(intval($yr) ?: intval(date('Y')));
        foreach ($att_years as $ay):
        ?>
        <div class="e360-card">
            <div class="e360-sec">🕒 <?php echo $ay; ?> Month-Wise Attendance Matrix (Date 01–31 • Total P / A / L)</div>
            <div class="table-responsive">
                <?php $this->Hrmodel->date_wise_attendance($ay, $ecode); ?>
            </div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">💰 <?php echo $ay; ?> Month-Wise Salary Details (Kitna Bana / Kitna Mila)</div>
            <div class="table-responsive">
                <?php $this->Hrmodel->emp_month_wise_salary($ay, intval($emp['id'])); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- TAB 3: PAYROLL / ADVANCES / LOANS / REIMB / TDS -->
    <div id="e360_pay" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">💰 Payroll / Salary Sheets (<?php echo $yr; ?>)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Ref / Month</th><th>Days</th><th>Gross Earn</th><th>EPF</th><th>ESI</th><th>Advance</th><th>Deduction</th><th>Net Pay</th></tr></thead>
                <tbody><?php if (empty($d['salaries'])): ?><tr><td colspan="8" class="text-center text-muted py-2">No salary sheets for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['salaries'] as $s): ?>
                    <tr><td><b><?php echo htmlspecialchars($s['reff']); ?></b></td><td><?php echo $s['days_final'] ?: $s['working_days']; ?></td><td>₹<?php echo number_format(floatval($s['gross_salary_net']), 0); ?></td><td>₹<?php echo number_format(floatval($s['epf']), 0); ?></td><td>₹<?php echo number_format(floatval($s['esi']), 0); ?></td><td>₹<?php echo number_format(floatval($s['adv']), 0); ?></td><td>₹<?php echo number_format(floatval($s['total_salary_deduction']), 0); ?></td><td><b>₹<?php echo number_format(floatval($s['net_pay_salary']), 0); ?></b></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">💵 Advances, Loans, Reimbursements &amp; TDS</div>
            <div class="table-responsive mb-2"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Reason</th><th>Ask Amt</th><th>Approved</th><th>Mode</th><th>Status</th></tr></thead>
                <tbody><?php if (empty($d['advances'])): ?><tr><td colspan="6" class="text-center text-muted py-2">No advances for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['advances'] as $a): ?>
                    <tr><td><?php echo htmlspecialchars($a['ask_date']); ?></td><td><?php echo htmlspecialchars($a['reason_for']); ?></td><td>₹<?php echo number_format(floatval($a['ask_amount']), 0); ?></td><td><b>₹<?php echo number_format(floatval($a['approve_amount']), 0); ?></b></td><td><?php echo htmlspecialchars($a['payment_type']); ?></td><td><span class="e360-pill e360-info"><?php echo htmlspecialchars($a['status']); ?></span></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
            <?php if (!empty($d['loans']) || !empty($d['reimb']) || !empty($d['tds'])): ?>
            <div style="font-size:11.5px; color:var(--erp-text-muted);">
                Active/Past Loans: <b><?php echo count($d['loans']); ?></b> • Reimbursements (<?php echo $yr; ?>): <b><?php echo count($d['reimb']); ?></b> • TDS Entries (<?php echo $yr; ?>): <b><?php echo count($d['tds']); ?></b>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 4: LEAVES & OTHER APPLICATIONS (Gatepass / Fine / Medical / MEMO / Others) -->
    <div id="e360_leave" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">🗓 Advance, Leave &amp; HR Application Summary (<?php echo $yr; ?>)</div>
            <div class="table-responsive">
                <?php
                $ay_l = ($yr === 'ALL') ? intval(date('Y')) : (intval($yr) ?: intval(date('Y')));
                $this->Hrmodel->date_wise_advance($ay_l, $ecode);
                $this->Hrmodel->date_wise_leave($ay_l, $ecode);
                $this->Hrmodel->date_wise_other_application_details($ay_l, $ecode, 'Gatepass');
                $this->Hrmodel->date_wise_other_application_details($ay_l, $ecode, 'Fine');
                $this->Hrmodel->date_wise_other_application_details($ay_l, $ecode, 'Medical');
                $this->Hrmodel->date_wise_other_application_details($ay_l, $ecode, 'MEMO');
                $this->Hrmodel->date_wise_other_application_details($ay_l, $ecode, 'Others');
                ?>
            </div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">📝 Detailed Leave Records (<?php echo $yr; ?>)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>From</th><th>To</th><th>Ask Days</th><th>Approved</th><th>CL/SL/EL/PL</th><th>Reason</th></tr></thead>
                <tbody><?php if (empty($d['leaves'])): ?><tr><td colspan="6" class="text-center text-muted py-2">No leave records for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['leaves'] as $l): ?>
                    <tr><td><?php echo htmlspecialchars($l['ask_from_date']); ?></td><td><?php echo htmlspecialchars($l['ask_to_date']); ?></td><td><?php echo $l['ask_total_days']; ?></td><td><b><?php echo $l['approve_total_days']; ?></b></td><td><?php echo intval($l['no_of_cl']).'/'.intval($l['no_of_sl']).'/'.intval($l['no_of_el']).'/'.intval($l['no_of_pl']); ?></td><td><?php echo htmlspecialchars($l['reason_for'] ?: $l['reason']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">📝 Other HR Applications (Gatepass / OD / Bonus / Notice)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Type</th><th>Subject</th><th>Amount</th><th>Status / Action</th></tr></thead>
                <tbody><?php if (empty($d['apps'])): ?><tr><td colspan="5" class="text-center text-muted py-2">No applications for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['apps'] as $ap): ?>
                    <tr><td><?php echo htmlspecialchars($ap['entry_date']); ?></td><td><?php echo htmlspecialchars($ap['type']); ?></td><td><?php echo htmlspecialchars($ap['subject'] ?: $ap['description']); ?></td><td><?php echo $ap['amount'] ? ('₹'.number_format(floatval($ap['amount']),0)) : '-'; ?></td><td><?php echo htmlspecialchars($ap['action']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
    </div>

    <!-- TAB 5: PRODUCTION & SCRAP -->
    <div id="e360_prod" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">⚙️ Production &amp; Efficiency (<?php echo $yr; ?>) — Total: <?php echo number_format($pk['total_kg'], 1); ?> Kg | Avg Eff: <?php echo $pk['avg_eff']; ?>% | Downtime: <?php echo number_format($pk['down_min'], 0); ?> min</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Shift</th><th>M/C</th><th>Spec / Size</th><th>Qty (Kg)</th><th>Spools</th><th>Scrap (Kg)</th><th>Eff %</th><th>Downtime</th></tr></thead>
                <tbody><?php if (empty($d['production'])): ?><tr><td colspan="9" class="text-center text-muted py-2">No production entries linked to this employee for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['production'] as $p): ?>
                    <tr><td><?php echo htmlspecialchars($p['entry_date']); ?></td><td><?php echo htmlspecialchars($p['shift']); ?></td><td><?php echo htmlspecialchars($p['mc_id']); ?></td><td><b><?php echo htmlspecialchars($p['spec_label'] ?: ($p['size'] . ' ' . $p['material_grade'])); ?></b></td><td><b><?php echo number_format(floatval($p['total_qty']), 1); ?></b></td><td><?php echo intval($p['no_of_spools']); ?></td><td><?php echo number_format(floatval($p['scrap_qty']), 1); ?></td><td><span class="e360-pill <?php echo floatval($p['eff_per'])>=80?'e360-ok':(floatval($p['eff_per'])>=60?'e360-warn':'e360-bad'); ?>"><?php echo floatval($p['eff_per']); ?>%</span></td><td><?php echo floatval($p['down_time']); ?>m</td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">♻ Scrap Entries (<?php echo $yr; ?>)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Scrap No</th><th>M/C</th><th>Material / Grade</th><th>Category</th><th>Qty</th><th>Disposition</th></tr></thead>
                <tbody><?php if (empty($d['scraps'])): ?><tr><td colspan="7" class="text-center text-muted py-2">No scrap entries for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['scraps'] as $sc): ?>
                    <tr><td><?php echo htmlspecialchars($sc['entry_date']); ?></td><td><?php echo htmlspecialchars($sc['scrap_no']); ?></td><td><?php echo htmlspecialchars($sc['mc_no']); ?></td><td><?php echo htmlspecialchars($sc['material_type'] . ' ' . $sc['grade']); ?></td><td><?php echo htmlspecialchars($sc['scrap_category']); ?></td><td><b><?php echo $sc['qty1'] . ' ' . $sc['unit1']; ?></b></td><td><?php echo htmlspecialchars($sc['disposition']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
    </div>

    <!-- TAB 6: QC & CUSTOMER COMPLAINTS -->
    <div id="e360_qc" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">🔬 QC Spool Testing Logs (<?php echo $yr; ?>)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Batch</th><th>M/C</th><th>Material / Size</th><th>Coils</th><th>Operator</th><th>Inspector</th></tr></thead>
                <tbody><?php if (empty($d['qc_logs'])): ?><tr><td colspan="7" class="text-center text-muted py-2">No QC logs linked to this employee for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['qc_logs'] as $q): ?>
                    <tr><td><?php echo htmlspecialchars($q['entry_date']); ?></td><td><b><?php echo htmlspecialchars($q['qc_batch_no']); ?></b></td><td><?php echo htmlspecialchars($q['mc_no']); ?></td><td><?php echo htmlspecialchars($q['finish_size'] . ' ' . $q['construction'] . ' ' . $q['material_type']); ?></td><td><?php echo intval($q['total_coils']); ?></td><td><?php echo htmlspecialchars($q['operator1']); ?></td><td><?php echo htmlspecialchars($q['inspector_name']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">⚠️ Customer Complaints &amp; CAPA (MC-QMS-F-07)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>CAPA No</th><th>Customer</th><th>Product</th><th>Qty (Kg)</th><th>Severity</th><th>Status</th></tr></thead>
                <tbody><?php if (empty($d['capas'])): ?><tr><td colspan="7" class="text-center text-muted py-2">Zero customer complaints linked — great!</td></tr>
                <?php else: foreach ($d['capas'] as $cp): ?>
                    <tr><td><?php echo htmlspecialchars($cp['complaint_date']); ?></td><td><b><?php echo htmlspecialchars($cp['capa_no']); ?></b></td><td><?php echo htmlspecialchars($cp['customer_name']); ?></td><td><?php echo htmlspecialchars($cp['product_name']); ?></td><td><?php echo $cp['affected_qty_kg']; ?></td><td><span class="e360-pill e360-bad"><?php echo htmlspecialchars($cp['severity']); ?></span></td><td><?php echo htmlspecialchars($cp['status']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
    </div>

    <!-- TAB 7: BREAKDOWNS / STORE ISSUE / RGP-NRGP -->
    <div id="e360_maint" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">🔧 Machine Breakdowns (<?php echo $yr; ?>)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>M/C</th><th>Problem</th><th>Action Taken</th><th>Min</th><th>Loss (Kg)</th><th>Status</th></tr></thead>
                <tbody><?php if (empty($d['breakdowns'])): ?><tr><td colspan="7" class="text-center text-muted py-2">No breakdowns linked for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['breakdowns'] as $b): ?>
                    <tr><td><?php echo htmlspecialchars($b['entry_date']); ?></td><td><b><?php echo htmlspecialchars($b['mc_no']); ?></b></td><td><?php echo htmlspecialchars($b['problem']); ?></td><td><?php echo htmlspecialchars($b['action_taken']); ?></td><td><?php echo intval($b['breakdown_total_time_in_min']); ?></td><td><?php echo floatval($b['production_loss_kg']); ?></td><td><?php echo htmlspecialchars($b['active']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
        <div class="e360-card">
            <div class="e360-sec">📦 Store Issue Requests &amp; 🚪 RGP / NRGP Gate Passes</div>
            <div class="table-responsive mb-3"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Indent No</th><th>Dept / M/C</th><th>Type</th><th>Purpose / Comment</th><th>Stage</th></tr></thead>
                <tbody><?php if (empty($d['store_issues'])): ?><tr><td colspan="6" class="text-center text-muted py-2">No store issues for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['store_issues'] as $st): ?>
                    <tr><td><?php echo htmlspecialchars($st['entry_date']); ?></td><td><b><?php echo htmlspecialchars($st['indent_no']); ?></b></td><td><?php echo htmlspecialchars($st['dept'] . ' ' . $st['mc_no']); ?></td><td><?php echo htmlspecialchars($st['issue_type']); ?></td><td><?php echo htmlspecialchars($st['purpose'] ?: $st['comment']); ?></td><td><?php echo htmlspecialchars($st['stage']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Type</th><th>Pass No</th><th>Party</th><th>Purpose</th><th>Qty</th><th>Return Status</th></tr></thead>
                <tbody><?php if (empty($d['gate_passes'])): ?><tr><td colspan="7" class="text-center text-muted py-2">No RGP / NRGP gate passes for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['gate_passes'] as $gp): ?>
                    <tr><td><?php echo htmlspecialchars($gp['pass_date']); ?></td><td><span class="e360-pill e360-info"><?php echo htmlspecialchars($gp['pass_type']); ?></span></td><td><b><?php echo htmlspecialchars($gp['pass_no']); ?></b></td><td><?php echo htmlspecialchars($gp['party_name']); ?></td><td><?php echo htmlspecialchars($gp['purpose_category']); ?></td><td><?php echo $gp['total_qty']; ?></td><td><?php echo htmlspecialchars($gp['return_status'] ?: $gp['status']); ?></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
    </div>

    <!-- TAB 8: ISO TRAINING & OPERATOR SKILL MATRIX -->
    <div id="e360_skill" class="e360-pane">
        <div class="e360-card">
            <div class="e360-sec">⭐ Operator Skill Matrix</div>
            <?php if (empty($sk)): ?>
                <div style="color:var(--erp-text-muted);">No skill rating saved yet. Rate this employee under <b>Production → Operator Skill &amp; Incentive</b>.</div>
            <?php else: ?>
                <div class="e360-kv-grid">
                    <div class="e360-kv-box"><small>Skill Level</small><b><?php echo htmlspecialchars($sk['skill_level']); ?></b></div>
                    <div class="e360-kv-box"><small>Machine Types</small><b><?php echo htmlspecialchars($sk['machine_types'] ?: '-'); ?></b></div>
                    <div class="e360-kv-box"><small>Bobbin Winding</small><b><?php echo intval($sk['winding_rating']); ?> / 5</b></div>
                    <div class="e360-kv-box"><small>Stranding</small><b><?php echo intval($sk['stranding_rating']); ?> / 5</b></div>
                    <div class="e360-kv-box"><small>Rope Closing</small><b><?php echo intval($sk['closing_rating']); ?> / 5</b></div>
                    <div class="e360-kv-box"><small>QC Awareness</small><b><?php echo intval($sk['qc_awareness']); ?> / 5</b></div>
                </div>
            <?php endif; ?>
        </div>
        <div class="e360-card">
            <div class="e360-sec">🎓 ISO 9001 Employee Training Records (MC-QMS-F-16)</div>
            <div class="table-responsive"><table class="e360-tbl">
                <thead><tr><th>Date</th><th>Topic</th><th>Type</th><th>Trainer</th><th>Duration</th><th>Effectiveness</th></tr></thead>
                <tbody><?php if (empty($d['trainings'])): ?><tr><td colspan="6" class="text-center text-muted py-2">No training records linked for <?php echo $yr; ?>.</td></tr>
                <?php else: foreach ($d['trainings'] as $tr): ?>
                    <tr><td><?php echo htmlspecialchars($tr['training_date']); ?></td><td><b><?php echo htmlspecialchars($tr['topic']); ?></b></td><td><?php echo htmlspecialchars($tr['training_type']); ?></td><td><?php echo htmlspecialchars($tr['trainer_name']); ?></td><td><?php echo $tr['duration_hrs']; ?>h</td><td><span class="e360-pill e360-ok"><?php echo htmlspecialchars($tr['effectiveness']); ?></span></td></tr>
                <?php endforeach; endif; ?></tbody>
            </table></div>
        </div>
    </div>
</div>

<!-- DP Zoom Lightbox Modal -->
<div id="e360DpModal" onclick="this.style.display='none'" style="display:none; position:fixed; inset:0; z-index:99999; background:rgba(0,0,0,0.82); align-items:center; justify-content:center; padding:20px; cursor:zoom-out;">
    <img id="e360DpFull" src="" alt="Full DP" style="max-width:92vw; max-height:90vh; border-radius:10px; border:3px solid #fff; box-shadow:0 12px 40px rgba(0,0,0,0.5);">
</div>

<script>
function e360Tab(key, btn) {
    document.querySelectorAll('.e360-pane').forEach(function(p){ p.classList.remove('active'); });
    document.querySelectorAll('.e360-tbtn').forEach(function(b){ b.classList.remove('active'); });
    var pane = document.getElementById('e360_' + key);
    if (pane) pane.classList.add('active');
    if (btn) btn.classList.add('active');
}
function e360OpenDp(url) {
    var m = document.getElementById('e360DpModal');
    var img = document.getElementById('e360DpFull');
    if (m && img) { img.src = url; m.style.display = 'flex'; }
}
</script>
