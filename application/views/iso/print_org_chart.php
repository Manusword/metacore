<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-ORG-01';
$emps = isset($employees) && is_array($employees) ? $employees : array();

// Group live employees by department (exclude Admin / Manu Sharma from child branches since Manu Sharma is MD at top)
$dept_buckets = array(
    'Production' => array('title' => 'PRODUCTION',        'color' => '#e37209', 'resp' => 'Planning, Stranding, Closing & OEE',     'people' => array()),
    'Quality'    => array('title' => 'QUALITY (QC)',      'color' => '#0284c7', 'resp' => 'RM QC, Spool Test, TC & PDIR',           'people' => array()),
    'Store'      => array('title' => 'STORE & PURCHASE',  'color' => '#0d9488', 'resp' => 'RM Receipt, FIFO Stock & POs',           'people' => array()),
    'Dispatch'   => array('title' => 'SALES & DISPATCH',  'color' => '#16a34a', 'resp' => 'Orders, Packing & On-Time Dispatch',     'people' => array()),
    'Maint'      => array('title' => 'MAINTENANCE',       'color' => '#d97706', 'resp' => 'Breakdowns, TPM, PM & Utilities',        'people' => array()),
    'Admin'      => array('title' => 'HR & ACCOUNTS',     'color' => '#7c3aed', 'resp' => 'Attendance, Payroll, GST & Billing',     'people' => array()),
);
foreach ($emps as $em) {
    $nm = trim((string)($em['full_name'] ?? ''));
    if ($nm === '' || strcasecmp($nm, 'Admin') === 0 || stripos($nm, 'Manu Sharma') !== false) continue;
    $d = strtolower(trim(($em['dept'] ?? '') . ' ' . ($em['role'] ?? '')));
    if (strpos($d, 'qc') !== false || strpos($d, 'qual') !== false) $dept_buckets['Quality']['people'][] = $em;
    elseif (strpos($d, 'store') !== false || strpos($d, 'purch') !== false) $dept_buckets['Store']['people'][] = $em;
    elseif (strpos($d, 'disp') !== false || strpos($d, 'sale') !== false || strpos($d, 'pack') !== false) $dept_buckets['Dispatch']['people'][] = $em;
    elseif (strpos($d, 'maint') !== false || strpos($d, 'elect') !== false) $dept_buckets['Maint']['people'][] = $em;
    elseif (strpos($d, 'hr') !== false || strpos($d, 'acc') !== false || strpos($d, 'office') !== false) $dept_buckets['Admin']['people'][] = $em;
    else $dept_buckets['Production']['people'][] = $em;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Organization Chart (A4 Landscape)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page {
        width: 297mm; min-height: 200mm; margin: 12px auto; background: #fff; padding: 9mm 10mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
        page-break-after: always;
    }
    .page:last-of-type { page-break-after: auto; }
    .top-hdr { display: flex; align-items: center; gap: 12px; border-bottom: 2.5px solid #0f172a; padding-bottom: 7px; margin-bottom: 14px; }

    /* True Drawn Org Chart with Connector Lines */
    .org-canvas { text-align: center; padding: 4px 0 10px; flex: 1; }
    .md-box {
        display: inline-block; background: #fff7ed; color: #0f172a;
        border: 2.5px solid #e37209; border-radius: 8px;
        padding: 10px 30px; min-width: 260px;
        box-shadow: 0 3px 10px rgba(227,114,9,0.14);
    }
    .md-box .role { font-size: 10px; letter-spacing: 1px; color: #c2410c; font-weight: 800; text-transform: uppercase; }
    .md-box .name { font-size: 18px; font-weight: 900; margin: 2px 0; color: #0f172a; }
    .md-box .sub  { font-size: 9.5px; color: #475569; }

    .stem-down { width: 2.5px; height: 22px; background: #334155; margin: 0 auto; }

    .branches-wrap { position: relative; padding-top: 20px; }
    .branches-wrap::before {
        content: ''; position: absolute; top: 0; left: 8.33%; right: 8.33%;
        height: 2.5px; background: #334155;
    }
    .branches-grid { display: grid; grid-template-columns: repeat(6, 1fr); gap: 10px; align-items: start; }
    .branch { position: relative; padding-top: 0; }
    .branch::before {
        content: ''; position: absolute; top: -20px; left: 50%; transform: translateX(-50%);
        width: 2.5px; height: 20px; background: #334155;
    }
    .dept-box {
        border: 2px solid #334155; border-radius: 7px; overflow: hidden;
        background: #ffffff; text-align: center;
    }
    .dept-hdr {
        color: #fff; font-size: 10px; font-weight: 800; padding: 6px 5px;
        letter-spacing: 0.4px;
    }
    .dept-resp {
        font-size: 8.5px; color: #475569; padding: 4px 6px;
        background: #f8fafc; border-bottom: 1px solid #cbd5e1; line-height: 1.25;
    }
    .emp-stack { padding: 6px 5px; display: flex; flex-direction: column; gap: 5px; }
    .emp-box {
        border: 1.2px solid #94a3b8; border-radius: 4px; padding: 4px 5px;
        background: #fff; font-size: 9.2px; line-height: 1.25;
        position: relative;
    }
    .emp-box strong { display: block; color: #0f172a; font-size: 9.5px; }
    .emp-box small { color: #0369a1; font-weight: 700; font-size: 8.2px; }
    .emp-empty { font-size: 8.5px; color: #94a3b8; font-style: italic; padding: 6px 2px; }

    .sig-row { margin-top: auto; padding-top: 26px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; }
    .sig-box { width: 28%; border-top: 1.2px solid #0f172a; padding-top: 4px; text-align: center; }
    table.roles-tbl { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 6px; }
    table.roles-tbl th, table.roles-tbl td { border: 1px solid #334155; padding: 8px 10px; vertical-align: top; }
    table.roles-tbl th { background: #e2e8f0; text-align: left; font-weight: 800; }

    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 3mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Organization Chart (A4 Landscape Drawing)</strong>
    <div>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div>
            <div style="font-size:9.5px;color:#475569;">ORGANIZATION CHART &amp; REPORTING STRUCTURE (ISO 9001:2015 Clause 5.3)</div>
        </div>
        <div style="text-align:right;font-size:9.2px;line-height:1.4;">
            <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
            <strong>Rev. No.:</strong> 00 &nbsp;|&nbsp; <strong>Date:</strong> <?php echo date('d-m-Y'); ?>
        </div>
    </div>

    <!-- Drawn Org Chart -->
    <div class="org-canvas">
        <!-- Top Level: MD / Director (Admin = Manu Sharma) -->
        <div class="md-box">
            <div class="role">Managing Director (MD) / Admin</div>
            <div class="name">MANU SHARMA</div>
            <div class="sub">Top Management • Policy, Strategy &amp; QMS Authority</div>
        </div>

        <div class="stem-down"></div>

        <!-- Horizontal Connector Bar -> 6 Departments -->
        <div class="branches-wrap">
            <div class="branches-grid">
                <?php foreach ($dept_buckets as $bk): ?>
                <div class="branch">
                    <div class="dept-box">
                        <div class="dept-hdr" style="background:<?php echo $bk['color']; ?>;"><?php echo htmlspecialchars($bk['title']); ?></div>
                        <div class="dept-resp"><?php echo htmlspecialchars($bk['resp']); ?></div>
                        <div class="emp-stack">
                            <?php if (empty($bk['people'])): ?>
                                <div class="emp-empty">Managed by MD / Dept Head</div>
                            <?php else: foreach (array_slice($bk['people'], 0, 6) as $ep): ?>
                                <div class="emp-box">
                                    <strong><?php echo htmlspecialchars($ep['full_name']); ?></strong>
                                    <small><?php echo htmlspecialchars($ep['role'] ?: 'Staff'); ?></small>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="sig-row">
        <div class="sig-box">Prepared By<br>(QMS Coordinator)</div>
        <div class="sig-box">Reviewed By<br>(Operations Head)</div>
        <div class="sig-box">Approved By<br>Manu Sharma (MD / Director)</div>
    </div>
</div>

<!-- PAGE 2: ROLES & RESPONSIBILITIES MATRIX -->
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div>
            <div style="font-size:9.5px;color:#475569;">ROLES, RESPONSIBILITIES &amp; AUTHORITIES MATRIX (Page 2 of 2)</div>
        </div>
        <div style="text-align:right;font-size:9.2px;line-height:1.4;">
            <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
            <strong>Rev. No.:</strong> 00 &nbsp;|&nbsp; <strong>Date:</strong> <?php echo date('d-m-Y'); ?>
        </div>
    </div>

    <table class="roles-tbl">
        <thead>
            <tr>
                <th style="width:6%;">S.No.</th>
                <th style="width:24%;">Position / Department</th>
                <th style="width:20%;">Reports To</th>
                <th style="width:50%;">Key Responsibilities &amp; Authorities</th>
            </tr>
        </thead>
        <tbody>
            <tr><td style="text-align:center;">1</td><td><strong>Managing Director / Admin</strong><br><small>Manu Sharma</small></td><td>— (Top Mgmt)</td><td>Overall business management, Quality Policy &amp; Objectives approval, Management Review Meetings (MRM), major PO approval, resource allocation &amp; QMS authority.</td></tr>
            <tr><td style="text-align:center;">2</td><td><strong>Production / QMS Manager</strong></td><td>MD / Director</td><td>Production planning, machine allocation, OEE / Takt / Cycle / Lead Time monitoring, scrap control, rewinding check sheets &amp; ISO 9001 QMS implementation.</td></tr>
            <tr><td style="text-align:center;">3</td><td><strong>Quality Inspector (QC)</strong></td><td>MD / QMS Mgr</td><td>Incoming RM QC inspection (SS/GI wire), in-process checks, final spool testing (UTM / Micrometer / Zinc), Test Certificate (TC), PDIR release, NC &amp; calibration tracking.</td></tr>
            <tr><td style="text-align:center;">4</td><td><strong>Store &amp; Purchase In-Charge</strong></td><td>MD / Director</td><td>Raw material receipt &amp; weighment, FIFO stock management, daily wire issue to stranding, RGP/NRGP gate pass register, PO indents &amp; supplier evaluation.</td></tr>
            <tr><td style="text-align:center;">5</td><td><strong>Sales &amp; Dispatch In-Charge</strong></td><td>MD / Director</td><td>Customer order schedule coordination, quotations &amp; PI, packing/reel labeling, on-time dispatch (OTD), invoice/e-way bill &amp; customer feedback collection.</td></tr>
            <tr><td style="text-align:center;">6</td><td><strong>Maintenance &amp; Electrical</strong></td><td>MD / Prod Mgr</td><td>Machine breakdown repair, TPM &amp; preventive maintenance (PM), daily meter / EB bill reading, AMC vendor coordination &amp; plant safety/utility upkeep.</td></tr>
            <tr><td style="text-align:center;">7</td><td><strong>Operators &amp; Helpers</strong></td><td>Prod Supervisor</td><td>Safe machine operation per Work Instructions (WI), daily machine check sheets (Shift A &amp; B), spool/die changeovers, housekeeping (5S) &amp; PPE compliance.</td></tr>
            <tr><td style="text-align:center;">8</td><td><strong>HR &amp; Accounts</strong></td><td>MD / Director</td><td>Employee onboarding, attendance &amp; payroll, training records, GST/accounting vouchers, AR/AP ageing, bank reconciliation &amp; audit trail.</td></tr>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">Prepared By<br>(QMS Coordinator)</div>
        <div class="sig-box">Reviewed By<br>(Operations Head)</div>
        <div class="sig-box">Approved By<br>Manu Sharma (MD / Director)</div>
    </div>
</div>
</body>
</html>
