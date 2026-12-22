<?php
$emp = array();
if (!empty($res2)) {
    $emp = is_array($res2[0] ?? null) ? $res2[0] : (array)$res2[0];
}
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = !empty($comp['full_name']) ? $comp['full_name'] : (!empty($comp['short_name']) ? $comp['short_name'] : 'Metalcore Industries');
$comp_addr = !empty($comp['address']) ? $comp['address'] : (!empty($comp['full_address']) ? $comp['full_address'] : '');
$comp_logo = !empty($comp['logo']) ? base_url($comp['logo']) : '';

$full_name = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? ''));
$dob = (!empty($emp['dob']) && $emp['dob'] !== '0000-00-00') ? date('d-m-Y', strtotime($emp['dob'])) : '';
$doj = (!empty($emp['doj']) && $emp['doj'] !== '0000-00-00') ? date('d-m-Y', strtotime($emp['doj'])) : '';
$ctc_mo = floatval($emp['current_ctc'] ?? 0) > 0 ? number_format(floatval($emp['current_ctc']) / 12, 0) : '';
$gross_mo = (floatval($emp['basic_salary'] ?? 0) + floatval($emp['hra'] ?? 0) + floatval($emp['conv'] ?? 0) + floatval($emp['other_allow'] ?? 0));
$sal_disp = $gross_mo > 0 ? ('₹' . number_format($gross_mo, 0) . '/mo') : ($ctc_mo ? ('₹' . $ctc_mo . '/mo') : '');
$cid = intval($emp['company_id'] ?? ($this->session->userdata('company_id') ?: 1));
$pic = '';
if (!empty($emp['profile_pic'])) {
    $fn = trim((string)$emp['profile_pic']);
    if (file_exists(FCPATH . "pic/{$cid}/employee/dp/{$fn}")) $pic = base_url("pic/{$cid}/employee/dp/{$fn}");
    elseif (file_exists(FCPATH . "pic/employee/dp/{$fn}")) $pic = base_url("pic/employee/dp/{$fn}");
    else $pic = base_url("pic/{$cid}/employee/dp/{$fn}");
}

// Family rows from employee table
$family = array();
if (!empty($emp['father_name'])) $family[] = array('name' => $emp['father_name'], 'rel' => 'Father', 'age' => '', 'occ' => '');
if (!empty($emp['mother_name'])) $family[] = array('name' => $emp['mother_name'], 'rel' => 'Mother', 'age' => '', 'occ' => '');
if (!empty($emp['spouse_name'])) $family[] = array('name' => $emp['spouse_name'], 'rel' => 'Spouse', 'age' => '', 'occ' => '');
for ($i = 1; $i <= 4; $i++) {
    if (!empty($emp["child_name{$i}"])) $family[] = array('name' => $emp["child_name{$i}"], 'rel' => 'Child', 'age' => '', 'occ' => '');
}
while (count($family) < 4) $family[] = array('name' => '', 'rel' => '', 'age' => '', 'occ' => '');
$family = array_slice($family, 0, 5);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Employment Form — <?php echo htmlspecialchars($emp['emp_code'] ?? 'Employee'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: Calibri, 'Segoe UI', Arial, sans-serif;
        font-size: 11.5px; color: #111; line-height: 1.38;
    }
    .toolbar {
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; align-items: center; justify-content: space-between;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px;
    }
    .page {
        width: 210mm; min-height: 297mm; margin: 12px auto;
        background: #fff; padding: 12mm 14mm 10mm;
        box-shadow: 0 4px 16px rgba(0,0,0,0.22); position: relative;
    }
    .page-break { page-break-after: always; }
    .hdr {
        display: flex; justify-content: space-between; align-items: flex-start;
        margin-bottom: 10px;
    }
    .comp-name { font-size: 18px; font-weight: 800; color: #b91c1c; margin: 0 0 2px; }
    .comp-addr { font-size: 11px; color: #1f2937; white-space: pre-line; max-width: 340px; }
    .form-title {
        text-align: center; font-size: 13.5px; font-weight: 800;
        text-decoration: underline; letter-spacing: 0.5px; margin: 6px 0 14px;
    }
    .top-grid { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; }
    .top-fields { flex: 1; }
    .photo-box {
        width: 32mm; height: 39mm; border: 1px solid #222;
        display: flex; align-items: center; justify-content: center;
        text-align: center; font-size: 10.5px; color: #333; flex-shrink: 0; overflow: hidden;
    }
    .photo-box img { width: 100%; height: 100%; object-fit: cover; }
    .f-row { display: flex; align-items: baseline; margin-bottom: 9px; gap: 6px; }
    .f-lbl { width: 158px; font-weight: 600; flex-shrink: 0; }
    .f-colon { font-weight: 700; }
    .f-val {
        flex: 1; border-bottom: 1px dotted #333; min-height: 15px;
        padding: 0 3px 1px; font-weight: 600; color: #0f172a;
    }
    .f-half { display: flex; gap: 18px; margin-bottom: 9px; }
    .f-half .f-col { flex: 1; display: flex; align-items: baseline; gap: 5px; }
    .f-half .f-lbl-s { font-weight: 600; white-space: nowrap; }
    .sec-title { font-weight: 700; margin: 12px 0 5px; font-size: 11.5px; }
    table.ef-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.ef-tbl th {
        border: 1px solid #111; padding: 5px 5px; font-size: 10.5px;
        font-weight: 700; text-align: left; vertical-align: top; background: #f8fafc;
    }
    table.ef-tbl td {
        border: 1px solid #111; padding: 4px 5px; font-size: 10.5px;
        height: 21px; vertical-align: middle;
    }
    .interview-box {
        border: 1px solid #111; min-height: 92px; padding: 8px 10px; margin: 10px 0 12px;
    }
    .iso-foot {
        position: absolute; bottom: 6mm; left: 14mm; right: 14mm;
        display: flex; justify-content: space-between; font-size: 9px; color: #64748b;
        border-top: 1px solid #cbd5e1; padding-top: 3px;
    }
    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; height: 297mm; padding: 11mm 13mm 10mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong>Employment Form (2-Page A4)</strong> — <?php echo htmlspecialchars($full_name . ' (' . ($emp['emp_code'] ?? '') . ')'); ?></span>
    <div style="display:flex; gap:8px;">
        <button onclick="window.print()">🖨 Print 2-Page Form</button>
        <button style="background:#334155;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- ======================= PAGE 1 ======================= -->
<div class="page page-break">
    <div class="hdr">
        <div>
            <div class="comp-name"><?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($comp_addr !== ''): ?><div class="comp-addr"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
        </div>
        <?php if ($comp_logo !== ''): ?>
            <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:48px; max-width:130px; object-fit:contain;" onerror="this.style.display='none'">
        <?php else: ?>
            <div style="font-size:16px; font-weight:900; color:#b91c1c; letter-spacing:1px;">MC</div>
        <?php endif; ?>
    </div>

    <div class="form-title">EMPLOYMENT FORM</div>

    <div class="top-grid">
        <div class="top-fields">
            <div class="f-row"><span class="f-lbl">POSITION APPLIED FOR</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($emp['join_desig'] ?? ''); ?></span></div>
            <div class="f-row"><span class="f-lbl">1) Name</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($full_name); ?></span></div>
            <div class="f-row"><span class="f-lbl">2) Father's / Husband's Name</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($emp['father_name'] ?: ($emp['spouse_name'] ?? '')); ?></span></div>
            <div class="f-row"><span class="f-lbl">3) Present Address</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($emp['present_address'] ?? ''); ?></span></div>
            <div class="f-row"><span class="f-lbl">4) Permanent Address</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($emp['permanent_address'] ?? ''); ?></span></div>
            <div class="f-row"><span class="f-lbl"></span><span class="f-colon">&nbsp;</span><span class="f-val"><?php echo htmlspecialchars(trim(($emp['state_par_address'] ?? '') . ' ' . ($emp['pin_code_permanet'] ?? ''))); ?></span></div>
        </div>
        <div class="photo-box">
            <?php if ($pic !== ''): ?>
                <img src="<?php echo htmlspecialchars($pic); ?>" alt="Photo" onerror="this.parentElement.innerHTML='Passport size<br>Photograph'">
            <?php else: ?>
                Passport size<br>Photograph
            <?php endif; ?>
        </div>
    </div>

    <div class="f-half" style="margin-top:6px;">
        <div class="f-col"><span class="f-lbl-s" style="width:158px;">5) Phone / Mobile</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars($emp['mob'] ?? ''); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">6) Email:</span><span class="f-val"><?php echo htmlspecialchars($emp['email'] ?? ''); ?></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s" style="width:158px;">7) Nationality</span><span class="f-colon">:</span><span class="f-val">Indian</span></div>
        <div class="f-col"><span class="f-lbl-s">8) Birth place:</span><span class="f-val"></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s" style="width:158px;">9) Mother Tongue</span><span class="f-colon">:</span><span class="f-val"></span></div>
        <div class="f-col"><span class="f-lbl-s">10) Date of birth:</span><span class="f-val"><?php echo htmlspecialchars($dob); ?></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s" style="width:158px;">11) Gender</span><span class="f-colon">:</span><span class="f-val"><?php echo htmlspecialchars(($emp['gender'] ?? '') !== '' ? $emp['gender'] : 'Male / Female'); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">12) Marital Status:</span><span class="f-val"><?php echo htmlspecialchars($emp['emp_marrige_status'] ?? ''); ?></span></div>
    </div>

    <div class="sec-title">13) Family Background:</div>
    <table class="ef-tbl">
        <thead>
            <tr>
                <th style="width:32%; text-align:center;">Name</th>
                <th style="width:28%; text-align:center;">Nature of relationship</th>
                <th style="width:14%; text-align:center;">Age</th>
                <th style="width:26%; text-align:center;">Occupation</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($family as $fm): ?>
            <tr>
                <td><?php echo htmlspecialchars($fm['name']); ?></td>
                <td style="text-align:center;"><?php echo htmlspecialchars($fm['rel']); ?></td>
                <td style="text-align:center;"><?php echo htmlspecialchars($fm['age']); ?></td>
                <td><?php echo htmlspecialchars($fm['occ']); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="sec-title">14) Educational Qualifications:</div>
    <table class="ef-tbl">
        <thead>
            <tr>
                <th style="width:17%;">Qualification</th>
                <th style="width:11%;">Year of passing</th>
                <th style="width:18%;">Specialization or Subjects</th>
                <th style="width:20%;">School / College / University</th>
                <th style="width:13%;">Total marks % / CGPA</th>
                <th style="width:21%;">Any other relevant information</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><strong>SSC / 10th</strong></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td><strong>HSC / 12th</strong></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td><strong>Graduation</strong></td><td></td><td></td><td></td><td></td><td><?php echo htmlspecialchars($emp['quli'] ?? ''); ?></td></tr>
            <tr><td><strong>Post-Graduation</strong></td><td></td><td></td><td></td><td></td><td><?php echo htmlspecialchars($emp['add_quli'] ?? ''); ?></td></tr>
            <tr><td>&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
        </tbody>
    </table>

    <div style="margin-top:16px; font-style:italic;">
        Please explain gaps, if any <span style="display:inline-block; border-bottom:1px dotted #333; width:72%;">&nbsp;</span>
    </div>

    <div style="margin-top:22px; line-height:1.8;">
        A major achievement in your work life preferably in the last 2-3 years. Mention the challenge, your role, the process you followed, roles of other key people if any, the result, and why you consider this an achievement:
        <div style="border-bottom:1px dotted #333; height:22px;"></div>
        <div style="border-bottom:1px dotted #333; height:22px;"></div>
        <div style="border-bottom:1px dotted #333; height:22px;"></div>
    </div>

    <div class="iso-foot">
        <span>ISO 9001:2015 • Doc No: MC-QMS-HR-01 | Rev: 00</span>
        <span><?php echo htmlspecialchars($comp_name); ?></span>
        <span>Page 1 of 2</span>
    </div>
</div>

<!-- ======================= PAGE 2 ======================= -->
<div class="page">
    <div style="font-weight:700; margin-bottom:5px;">15) Work experience, if any:</div>
    <div class="f-row" style="margin-bottom:10px;">
        <span class="f-lbl" style="width:155px;">Total years of Experience</span>
        <span class="f-colon">:</span>
        <span class="f-val"><?php echo htmlspecialchars(trim(($emp['total_exp'] ?? '') . (!empty($emp['past_exp']) && empty($emp['total_exp']) ? $emp['past_exp'] : ''))); ?></span>
    </div>

    <table class="ef-tbl">
        <thead>
            <tr>
                <th style="width:23%;">Organisation (Name, Address &amp; Contact No.)</th>
                <th style="width:11%;">Designation</th>
                <th style="width:12%;">Period<br>From – To</th>
                <th style="width:16%;">Name &amp; Contact no. of HOD / Supervisor</th>
                <th style="width:10%;">Monthly CTC</th>
                <th style="width:15%;">Responsibility / Job description</th>
                <th style="width:13%;">Reason for leaving</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><?php echo htmlspecialchars($emp['last_org'] ?? ''); ?></td>
                <td></td><td></td><td></td><td></td><td></td><td></td>
            </tr>
            <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        </tbody>
    </table>

    <div style="margin-top:14px; font-weight:600;">Two references of your current company with phone number (One must be a senior):</div>
    <div class="f-half" style="margin-top:10px;">
        <div class="f-col"><span class="f-lbl-s">I -</span><span class="f-val"></span></div>
        <div class="f-col"><span class="f-lbl-s">II -</span><span class="f-val"></span></div>
    </div>

    <div class="f-half" style="margin-top:10px;">
        <div class="f-col"><span class="f-lbl-s">16) Your Strengths:</span><span class="f-val"></span></div>
        <div class="f-col"><span class="f-lbl-s">17) Your development areas:</span><span class="f-val"></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s">18) Hobbies / interests:</span><span class="f-val"></span></div>
        <div class="f-col"><span class="f-lbl-s">19) Languages known:</span><span class="f-val"></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s">20) Current CTC / month:</span><span class="f-val"><?php echo htmlspecialchars($ctc_mo ? ('₹' . $ctc_mo) : ''); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">21) Expected CTC / month:</span><span class="f-val"></span></div>
    </div>
    <div class="f-row">
        <span class="f-lbl" style="width:120px;">22) Notice Period</span><span class="f-colon">:</span><span class="f-val" style="max-width:210px;"></span>
    </div>

    <div class="sec-title">23) Bank Details</div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s">Bank Name:</span><span class="f-val"><?php echo htmlspecialchars($emp['bank_name'] ?? ''); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">Your Name as in Bank:</span><span class="f-val"><?php echo htmlspecialchars($full_name); ?></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s">Account No:</span><span class="f-val"><?php echo htmlspecialchars($emp['bank_account_no'] ?? ''); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">24) PAN Number:</span><span class="f-val"><?php echo htmlspecialchars($emp['pan_no'] ?? ''); ?></span></div>
    </div>

    <div style="margin-top:12px; font-size:11px; text-align:justify;">
        <strong>25) Declaration:</strong> I hereby declare that all statements made in this application are true, complete and correct to the best of my knowledge and belief. I understand that in the event of any information being found false or incorrect, my candidature for the post is liable to be rejected or cancelled and the management has every right to terminate my service at any time.
    </div>

    <div style="display:flex; gap:18px; margin-top:20px; align-items:baseline;">
        <strong style="white-space:nowrap;">Signatures specimens:</strong>
        <span style="flex:1; display:flex; align-items:baseline; gap:4px;">1- <span class="f-val"></span></span>
        <span style="flex:1; display:flex; align-items:baseline; gap:4px;">2- <span class="f-val"></span></span>
        <span style="flex:1; display:flex; align-items:baseline; gap:4px;">3- <span class="f-val"></span></span>
    </div>
    <div class="f-row" style="margin-top:14px;">
        <span class="f-lbl" style="width:48px;">Date</span><span class="f-colon">:</span><span class="f-val" style="max-width:200px;"><?php echo date('d-m-Y'); ?></span>
    </div>

    <div class="interview-box">
        <div style="display:flex; justify-content:space-between; font-weight:700; margin-bottom:10px;">
            <span>Interview By —</span>
            <span style="margin-right:110px;">Date of Interview —</span>
        </div>
        <div style="font-weight:700;">Remarks —</div>
    </div>

    <div class="sec-title" style="text-transform:uppercase; margin-top:10px;">FOR OFFICE USE ONLY</div>
    <div class="f-half" style="margin-top:8px;">
        <div class="f-col"><span class="f-lbl-s">Date of Joining:</span><span class="f-val"><?php echo htmlspecialchars($doj); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">Pay Code:</span><span class="f-val"><?php echo htmlspecialchars($emp['pay_code'] ?: ($emp['emp_code'] ?? '')); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">Department:</span><span class="f-val"><?php echo htmlspecialchars($dept_name ?? ''); ?></span></div>
    </div>
    <div class="f-half">
        <div class="f-col"><span class="f-lbl-s">Designation:</span><span class="f-val"><?php echo htmlspecialchars($emp['join_desig'] ?? ''); ?></span></div>
        <div class="f-col"><span class="f-lbl-s">Salary:</span><span class="f-val"><?php echo htmlspecialchars($sal_disp); ?></span></div>
    </div>
    <div class="f-half" style="margin-top:26px;">
        <div class="f-col"><span class="f-lbl-s">Recommended by:</span><span class="f-val"></span></div>
        <div class="f-col"><span class="f-lbl-s">Approved by Competent Auth.:</span><span class="f-val"></span></div>
    </div>

    <div class="iso-foot">
        <span>ISO 9001:2015 • Doc No: MC-QMS-HR-01 | Rev: 00</span>
        <span><?php echo htmlspecialchars($comp_name); ?></span>
        <span>Page 2 of 2</span>
    </div>
</div>
</body>
</html>
