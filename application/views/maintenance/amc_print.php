<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$comp_gst  = trim((string)($comp['gstno'] ?? ($comp['gst_no'] ?? '')));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$all = isset($all) && is_array($all) ? $all : array();
$a = isset($amc) && is_array($amc) ? $amc : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars(($a['amc_no'] ?? 'MCI-AMC') . ' — Annual Maintenance Contract'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11.5px; line-height: 1.45; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 12px; min-width: 240px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 13px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 13mm 14mm; box-shadow: 0 4px 20px rgba(0,0,0,0.22); display: flex; flex-direction: column; }
    .top-hdr { display: flex; align-items: center; gap: 14px; border-bottom: 2.5px solid #e37209; padding-bottom: 10px; margin-bottom: 12px; }
    .title-bar { text-align: center; background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; border-left: 4px solid #e37209; padding: 8px 10px; border-radius: 5px; margin-bottom: 12px; }
    .title-bar h1 { margin: 0; font-size: 15.5px; letter-spacing: 0.6px; color: #0f172a; }
    .title-bar div { font-size: 10.2px; color: #475569; margin-top: 2px; }
    .sec-h { font-size: 11.5px; font-weight: 800; color: #0f172a; text-transform: uppercase; border-bottom: 1.5px solid #e37209; padding-bottom: 2px; margin: 11px 0 6px; letter-spacing: 0.3px; }
    table.info { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 11px; }
    table.info td { border: 1px solid #cbd5e1; padding: 5px 8px; }
    table.info td.lbl { background: #f1f5f9; font-weight: 700; width: 28%; color: #1e293b; }
    .scope-box { border: 1px solid #e2e8f0; border-left: 3.5px solid #0284c7; border-radius: 4px; padding: 6px 10px; margin-bottom: 7px; background: #f8fafc; }
    .scope-box h4 { margin: 0 0 3px; font-size: 11px; color: #0f172a; }
    .scope-box ul { margin: 0; padding-left: 16px; font-size: 10.5px; }
    ul.terms { margin: 4px 0 0; padding-left: 16px; font-size: 10.8px; }
    .sig-row { margin-top: auto; padding-top: 38px; display: flex; justify-content: space-between; font-size: 11px; }
    .sig-box { width: 42%; border-top: 1.5px solid #334155; padding-top: 5px; text-align: center; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; padding: 11mm 12mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <form method="get" style="display:flex;align-items:center;gap:8px;margin:0;">
        <strong>Select AMC Contract:</strong>
        <select name="id" onchange="this.form.submit()">
            <?php if (empty($all)): ?>
                <option>No saved AMC contracts yet</option>
            <?php else: foreach ($all as $r): ?>
                <option value="<?php echo intval($r['id']); ?>" <?php echo ($a && intval($a['id'])===intval($r['id']))?'selected':''; ?>>
                    <?php echo htmlspecialchars($r['amc_no'] . ' — ' . $r['vendor_name'] . ' (' . date('d/m/y', strtotime($r['end_date'])) . ')'); ?>
                </option>
            <?php endforeach; endif; ?>
        </select>
    </form>
    <div>
        <button type="button" onclick="window.print()">&#128424; Print A4 Contract</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <!-- Logo LEFT + Company Details RIGHT -->
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:54px;max-width:96px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:900;color:#0f172a;"><?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($comp_addr !== ''): ?><div style="font-size:10px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
            <?php if ($comp_gst !== ''): ?><div style="font-size:9.8px;color:#334155;"><strong>GSTIN:</strong> <?php echo htmlspecialchars($comp_gst); ?></div><?php endif; ?>
        </div>
        <div style="text-align:right;font-size:9.8px;line-height:1.45;">
            <strong>Doc No.:</strong> MCI-MNT-AMC-01<br>
            <strong>AMC Ref:</strong> <?php echo htmlspecialchars($a['amc_no'] ?? '—'); ?><br>
            <strong>Date:</strong> <?php echo date('d-m-Y'); ?>
        </div>
    </div>

    <div class="title-bar">
        <h1>ANNUAL MAINTENANCE CONTRACT (AMC)</h1>
        <div>Mechanical, Electrical &amp; Utility Maintenance Services</div>
    </div>

    <?php if (!$a): ?>
        <div style="text-align:center;padding:40px;color:#64748b;">No AMC contract found. Please add a contract in <strong>Maintenance → AMC Contracts</strong>.</div>
    <?php else: ?>
        <div class="sec-h">1. Contract Schedule &amp; Validity</div>
        <table class="info">
            <tr><td class="lbl">Vendor / Contractor</td><td><strong><?php echo htmlspecialchars($a['vendor_name']); ?></strong><?php if (!empty($a['contact_person'])) echo ' (' . htmlspecialchars($a['contact_person']) . ')'; ?><?php if (!empty($a['vendor_phone'])) echo ' &bull; ' . htmlspecialchars($a['vendor_phone']); ?></td></tr>
            <tr><td class="lbl">Contract Period</td><td><strong><?php echo date('d-m-Y', strtotime($a['start_date'])); ?></strong> to <strong><?php echo date('d-m-Y', strtotime($a['end_date'])); ?></strong> (<?php echo intval($a['total_months']); ?> Months)</td></tr>
            <tr><td class="lbl">Machines Covered</td><td><?php echo htmlspecialchars($a['machines_covered'] ?: 'All Plant Machinery'); ?></td></tr>
        </table>

        <div class="sec-h">2. Commercial Terms</div>
        <table class="info">
            <tr><td class="lbl">Total Annual Charges</td><td><strong>Rs. <?php echo ind_num(floatval($a['annual_amount']), 2); ?>/-</strong> (Excl. GST if applicable)</td></tr>
            <tr><td class="lbl">Monthly Installment</td><td><strong>Rs. <?php echo ind_num(floatval($a['monthly_amount']), 2); ?>/-</strong> per month &nbsp;|&nbsp; Mode: <strong><?php echo htmlspecialchars($a['payment_mode']); ?></strong></td></tr>
        </table>

        <div class="sec-h">3. Scope of Maintenance (Karya ka Dayra)</div>
        <?php if (!empty($a['scope_mechanical'])): ?>
        <div class="scope-box">
            <h4>A. Mechanical Maintenance</h4>
            <ul>
                <li><strong>Lubrication:</strong> Moving parts, bearings aur gears ki regular greasing / oiling.</li>
                <li><strong>Alignment &amp; Transmission:</strong> Main shaft, pulleys, rollers alignment &amp; V-belt / chain tension check.</li>
                <li><strong>Gear Box &amp; Audit:</strong> Oil level, leakage monitoring &amp; abnormal bearing noise inspection.</li>
            </ul>
        </div>
        <?php endif; ?>
        <?php if (!empty($a['scope_electrical'])): ?>
        <div class="scope-box" style="border-left-color:#e37209;">
            <h4>B. Electrical Maintenance</h4>
            <ul>
                <li><strong>Cleaning &amp; Tightening:</strong> Control panel weekly air-blowing (VFD/Motors) &amp; wire terminal tightening.</li>
                <li><strong>Health &amp; Safety Check:</strong> Motor Amps, temperature, megger test, cooling fans, E-Stop &amp; limit switch test.</li>
            </ul>
        </div>
        <?php endif; ?>
        <?php if (!empty($a['scope_compressor'])): ?>
        <div class="scope-box" style="border-left-color:#16a34a;">
            <h4>C. Air Compressor Maintenance</h4>
            <ul>
                <li><strong>Oil, Filter &amp; Drainage:</strong> Oil level check, air filter cleaning &amp; tank water/moisture drainage.</li>
                <li><strong>Pressure &amp; Leakage:</strong> Pressure switch, safety valve testing &amp; air pipe/joint leakage repair.</li>
            </ul>
        </div>
        <?php endif; ?>

        <div class="sec-h">4. Terms &amp; Conditions</div>
        <ul class="terms">
            <li><strong>Visits:</strong> <?php echo htmlspecialchars($a['visits_terms']); ?></li>
            <li><strong>Response Time:</strong> <?php echo htmlspecialchars($a['response_terms']); ?></li>
            <li><strong>Exclusion:</strong> <?php echo htmlspecialchars($a['exclusion_terms']); ?></li>
            <li><strong>Reporting:</strong> Har visit ke baad Service Report aur machine health status di jayegi.</li>
            <li><strong>Termination:</strong> <?php echo htmlspecialchars($comp_name); ?> reserves the right to terminate this contract in case services are found unsatisfactory.</li>
        </ul>

        <div class="sig-row">
            <div class="sig-box"><strong>Authorized Signatory</strong><br><?php echo htmlspecialchars($comp_name); ?></div>
            <div class="sig-box"><strong>Authorized Signatory</strong><br><?php echo htmlspecialchars(strtoupper($a['vendor_name'])); ?></div>
        </div>
    <?php endif; ?>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
