<?php
$emp = array();
if (!empty($res2)) {
    $emp = is_array($res2[0] ?? null) ? $res2[0] : (array)$res2[0];
}
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = !empty($comp['full_name']) ? $comp['full_name'] : (!empty($comp['short_name']) ? $comp['short_name'] : 'Metalcore Industries');
$comp_addr = !empty($comp['address']) ? $comp['address'] : (!empty($comp['full_address']) ? $comp['full_address'] : '');
$comp_logo = !empty($comp['logo']) ? base_url($comp['logo']) : '';

$full_name = trim(($emp['first_name'] ?? '') . ' ' . ($emp['last_name'] ?? '')) ?: ($emp['emp_code'] ?? '');
$father    = trim((string)($emp['father_name'] ?? ''));
$addr      = trim((string)($emp['present_address'] ?: ($emp['permanent_address'] ?? '')));
$doj       = (!empty($emp['doj']) && $emp['doj'] !== '0000-00-00') ? date('d F Y', strtotime($emp['doj'])) : date('d F Y');
$desig     = trim((string)($emp['join_desig'] ?? '')) ?: 'Staff / Operator';
$dept      = trim((string)($dept_name ?? '')) ?: 'Operations';
$ecode     = $emp['emp_code'] ?? '';

$basic = floatval($emp['basic_salary'] ?? 0);
$hra   = floatval($emp['hra'] ?? 0);
$conv  = floatval($emp['conv'] ?? 0);
$other = floatval($emp['other_allow'] ?? 0) + floatval($emp['city_comp'] ?? 0) + floatval($emp['spl_pay'] ?? 0);
$gross_mo = $basic + $hra + $conv + $other;
$ctc_yr   = floatval($emp['current_ctc'] ?? 0) > 0 ? floatval($emp['current_ctc']) : ($gross_mo * 12);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Appointment Letter — <?php echo htmlspecialchars($ecode); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: Calibri, 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #111; line-height: 1.5; }
    .toolbar { background: #0f172a; color: #fff; padding: 9px 18px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 14mm 15mm 14mm; box-shadow: 0 4px 16px rgba(0,0,0,0.22); position: relative; }
    .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #b91c1c; padding-bottom: 8px; margin-bottom: 14px; }
    .comp-name { font-size: 19px; font-weight: 800; color: #b91c1c; margin: 0 0 2px; }
    .comp-addr { font-size: 11px; color: #334155; max-width: 380px; white-space: pre-line; }
    .title { text-align: center; font-size: 15px; font-weight: 800; text-decoration: underline; letter-spacing: 0.6px; margin: 10px 0 16px; }
    .meta { display: flex; justify-content: space-between; font-size: 11.5px; margin-bottom: 12px; }
    table.sal { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 11.5px; }
    table.sal th { background: #f1f5f9; border: 1px solid #111; padding: 6px 8px; text-align: left; }
    table.sal td { border: 1px solid #111; padding: 5px 8px; }
    ol.terms { padding-left: 18px; margin: 8px 0 16px; }
    ol.terms li { margin-bottom: 6px; text-align: justify; }
    .sigs { display: flex; justify-content: space-between; margin-top: 44px; font-size: 11.5px; }
    .sig-col { width: 42%; }
    .sig-line { border-top: 1px solid #111; margin-top: 38px; padding-top: 4px; font-weight: 700; }
    .iso-foot { position: absolute; bottom: 7mm; left: 15mm; right: 15mm; display: flex; justify-content: space-between; font-size: 9px; color: #64748b; border-top: 1px solid #cbd5e1; padding-top: 3px; }
    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; padding: 13mm 15mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong>Appointment Letter (A4)</strong> — <?php echo htmlspecialchars($full_name . ' (' . $ecode . ')'); ?></span>
    <div style="display:flex; gap:8px;">
        <button onclick="window.print()">🖨 Print Appointment Letter</button>
        <button style="background:#334155;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <div class="hdr">
        <div>
            <div class="comp-name"><?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($comp_addr !== ''): ?><div class="comp-addr"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
        </div>
        <?php if ($comp_logo !== ''): ?>
            <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:50px; max-width:130px; object-fit:contain;" onerror="this.style.display='none'">
        <?php endif; ?>
    </div>

    <div class="meta">
        <span><strong>Ref No.:</strong> <?php echo htmlspecialchars('HR/APPT/' . date('Y') . '/' . $ecode); ?></span>
        <span><strong>Date:</strong> <?php echo date('d-m-Y'); ?></span>
    </div>

    <div class="title">LETTER OF APPOINTMENT</div>

    <p style="margin:0 0 10px;">
        To,<br>
        <strong><?php echo htmlspecialchars($full_name); ?></strong><?php if ($father !== ''): ?><br>S/o / W/o: <?php echo htmlspecialchars($father); ?><?php endif; ?>
        <?php if ($addr !== ''): ?><br><?php echo htmlspecialchars($addr); ?><?php endif; ?>
        <?php if (!empty($emp['mob'])): ?><br>Mobile: <?php echo htmlspecialchars($emp['mob']); ?><?php endif; ?>
    </p>

    <p>Dear <strong><?php echo htmlspecialchars($full_name); ?></strong>,</p>
    <p style="text-align:justify;">
        With reference to your application and subsequent interview with us, we are pleased to offer you appointment in <strong><?php echo htmlspecialchars($comp_name); ?></strong> as <strong><?php echo htmlspecialchars($desig); ?></strong> in the <strong><?php echo htmlspecialchars($dept); ?></strong> department (Employee Code: <strong><?php echo htmlspecialchars($ecode); ?></strong>) with effect from <strong><?php echo $doj; ?></strong>, on the following terms and conditions:
    </p>

    <table class="sal">
        <thead>
            <tr><th style="width:55%;">Salary Component</th><th style="width:22.5%; text-align:right;">Monthly (₹)</th><th style="width:22.5%; text-align:right;">Annual (₹)</th></tr>
        </thead>
        <tbody>
            <tr><td>Basic Salary</td><td style="text-align:right;"><?php echo number_format($basic, 2); ?></td><td style="text-align:right;"><?php echo number_format($basic * 12, 2); ?></td></tr>
            <tr><td>House Rent Allowance (HRA)</td><td style="text-align:right;"><?php echo number_format($hra, 2); ?></td><td style="text-align:right;"><?php echo number_format($hra * 12, 2); ?></td></tr>
            <tr><td>Conveyance Allowance</td><td style="text-align:right;"><?php echo number_format($conv, 2); ?></td><td style="text-align:right;"><?php echo number_format($conv * 12, 2); ?></td></tr>
            <tr><td>Other / Special Allowances</td><td style="text-align:right;"><?php echo number_format($other, 2); ?></td><td style="text-align:right;"><?php echo number_format($other * 12, 2); ?></td></tr>
            <tr style="background:#f8fafc; font-weight:800;">
                <td>Total Gross / CTC</td>
                <td style="text-align:right;">₹<?php echo number_format($gross_mo > 0 ? $gross_mo : ($ctc_yr / 12), 2); ?></td>
                <td style="text-align:right;">₹<?php echo number_format($ctc_yr, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <ol class="terms">
        <li><strong>Probation:</strong> You will be on probation for a period of six (6) months from the date of joining, which may be extended or confirmed based on your performance.</li>
        <li><strong>Working Hours &amp; Shift:</strong> You shall abide by the company's shift timings, attendance rules, and safety guidelines applicable to your department.</li>
        <li><strong>Statutory Deductions:</strong> EPF, ESIC, TDS, and other statutory deductions shall be made as applicable under prevailing laws.</li>
        <li><strong>Confidentiality &amp; Conduct:</strong> During and after employment, you shall maintain strict confidentiality regarding company processes, quality specifications, customers, and pricing.</li>
        <li><strong>Notice Period:</strong> Either party may terminate this appointment by giving one (1) month's written notice or salary in lieu thereof (post confirmation).</li>
        <li><strong>General:</strong> This appointment is subject to verification of your submitted documents (Aadhaar, PAN, educational &amp; experience certificates).</li>
    </ol>

    <p>Please sign and return the duplicate copy of this letter as a token of your acceptance. We welcome you to <strong><?php echo htmlspecialchars($comp_name); ?></strong> and wish you a successful career with us.</p>

    <div class="sigs">
        <div class="sig-col">
            For <strong><?php echo htmlspecialchars($comp_name); ?></strong>
            <div class="sig-line">Authorized Signatory / HR Head</div>
        </div>
        <div class="sig-col">
            Accepted By (Employee)
            <div class="sig-line"><?php echo htmlspecialchars($full_name); ?> &nbsp; (Date: ____________)</div>
        </div>
    </div>

    <div class="iso-foot">
        <span>ISO 9001:2015 • Doc No: MC-QMS-HR-02 | Rev: 00</span>
        <span><?php echo htmlspecialchars($comp_name); ?></span>
        <span>Page 1 of 1</span>
    </div>
</div>
</body>
</html>
