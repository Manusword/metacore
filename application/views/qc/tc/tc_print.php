<?php
$r2 = (!empty($res2[0]) && is_array($res2[0])) ? $res2[0] : array();
$r3 = (!empty($res3) && is_array($res3)) ? $res3 : array();
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));

$entry_date   = !empty($r2['entry_date'])   ? $this->Base->change_date_dmy($r2['entry_date'])   : '';
$invoice_date = !empty($r2['invoice_date']) ? $this->Base->change_date_dmy($r2['invoice_date']) : '';

$cs = (isset($chem_std) && is_array($chem_std)) ? $chem_std : array();
$mtype = !empty($mat_type) ? strtoupper($mat_type) : 'GI';
$std_label = ($mtype === 'SS') ? 'Grade 304 (IS-4454-IV)' : 'Grade GI (IS-1835)';
$gov_spec  = ($mtype === 'SS') ? 'IS-4454-IV / IS-4454-I (Chemical & Physical)' : 'IS-1835 / IS-4826 / IS-4454-I';

// Helper to display chemical standard min/max with fallback to $r2 values
$c_min  = isset($r2['c_min'])  && floatval($r2['c_min'])  > 0 ? $r2['c_min']  : ($cs['c_min']  ?? '');
$c_max  = isset($r2['c_max'])  && floatval($r2['c_max'])  > 0 ? $r2['c_max']  : ($cs['c_max']  ?? '');
$si_min = isset($r2['si_min']) && floatval($r2['si_min']) > 0 ? $r2['si_min'] : ($cs['si_min'] ?? '');
$si_max = isset($r2['si_max']) && floatval($r2['si_max']) > 0 ? $r2['si_max'] : ($cs['si_max'] ?? '');
$mn_min = isset($r2['mn_min']) && floatval($r2['mn_min']) > 0 ? $r2['mn_min'] : ($cs['mn_min'] ?? '');
$mn_max = isset($r2['mn_max']) && floatval($r2['mn_max']) > 0 ? $r2['mn_max'] : ($cs['mn_max'] ?? '');
$p_min  = isset($r2['p_min'])  && floatval($r2['p_min'])  > 0 ? $r2['p_min']  : ($cs['p_min']  ?? '');
$p_max  = isset($r2['p_max'])  && floatval($r2['p_max'])  > 0 ? $r2['p_max']  : ($cs['p_max']  ?? '');
$s_min  = isset($r2['s_min'])  && floatval($r2['s_min'])  > 0 ? $r2['s_min']  : ($cs['s_min']  ?? '');
$s_max  = isset($r2['s_max'])  && floatval($r2['s_max'])  > 0 ? $r2['s_max']  : ($cs['s_max']  ?? '');
$ni_min = isset($r2['ni_min']) && floatval($r2['ni_min']) > 0 ? $r2['ni_min'] : ($cs['ni_min'] ?? '');
$ni_max = isset($r2['ni_max']) && floatval($r2['ni_max']) > 0 ? $r2['ni_max'] : ($cs['ni_max'] ?? '');
$cr_min = isset($r2['cr_min']) && floatval($r2['cr_min']) > 0 ? $r2['cr_min'] : ($cs['cr_min'] ?? '');
$cr_max = isset($r2['cr_max']) && floatval($r2['cr_max']) > 0 ? $r2['cr_max'] : ($cs['cr_max'] ?? '');

$fmt_c = function($v) {
    if ($v === '' || $v === null) return '—';
    return (floatval($v) == 0.0) ? '—' : number_format(floatval($v), 3);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Material Test Certificate — <?php echo htmlspecialchars((string)($r2['certificate_no'] ?? 'TC')); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 11px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 4px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm 12mm 14mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.tc { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.tc td, table.tc th { border: 1px solid #1e293b; padding: 5px 6px; vertical-align: middle; font-size: 10.5px; }
    table.tc th { background: #e2e8f0; font-weight: 700; text-align: center; }
    .sec-bar { background: #e2e8f0; color: #0f172a; text-align: center; font-weight: 800; font-size: 11.5px; padding: 4px; letter-spacing: 0.4px; border: 1px solid #1e293b; }
    .ctr { text-align: center; }
    .lbl { background: #f8fafc; font-weight: 700; }
    .obs-row td { background: #fefce8; font-weight: 700; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } .sec-bar { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>MATERIAL TEST CERTIFICATE (MTC) — <?php echo htmlspecialchars($std_label); ?></strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <table class="tc">
        <tr>
            <td style="width:32%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:44px;max-width:76px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8.2px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:16px;font-weight:800;letter-spacing:0.4px;">MATERIAL TEST CERTIFICATE</div>
                <div style="font-size:9.5px;color:#475569;margin-top:2px;">Governing Std: <?php echo htmlspecialchars($gov_spec); ?></div>
            </td>
            <td style="width:26%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> MCI-QMS-TC-01<br>
                <strong>Cert. No.:</strong> <?php echo htmlspecialchars((string)($r2['certificate_no'] ?? '')); ?><br>
                <strong>Date:</strong> <?php echo htmlspecialchars($entry_date); ?>
            </td>
        </tr>
    </table>

    <table class="tc">
        <tr>
            <td class="lbl" style="width:18%;">Party Name</td>
            <td style="width:32%;"><strong><?php echo htmlspecialchars((string)($r2['cname'] ?? '')); ?></strong></td>
            <td class="lbl" style="width:18%;">Product</td>
            <td style="width:32%;"><strong><?php echo htmlspecialchars((string)($r2['product_name'] ?? '')); ?></strong></td>
        </tr>
        <tr>
            <td class="lbl">Invoice No.</td>
            <td><?php echo htmlspecialchars((string)($r2['invoice_no'] ?? '')); ?></td>
            <td class="lbl">Invoice Date</td>
            <td><?php echo htmlspecialchars($invoice_date); ?></td>
        </tr>
        <tr>
            <td class="lbl">Size (mm)</td>
            <td><?php echo htmlspecialchars((string)($r2['size'] ?? '')); ?></td>
            <td class="lbl">No. of Coils / Spools</td>
            <td><?php echo htmlspecialchars((string)($r2['no_coil'] ?? '')); ?></td>
        </tr>
        <tr>
            <td class="lbl">Weight (kg)</td>
            <td><?php echo htmlspecialchars((string)($r2['weight'] ?? '')); ?></td>
            <td class="lbl">RM Spec Standard</td>
            <td><?php echo htmlspecialchars($std_label); ?></td>
        </tr>
    </table>

    <!-- CHEMICAL COMPOSITION (RM Standard vs Observed Comparison) -->
    <div class="sec-bar">CHEMICAL COMPOSITION (%) — RM STANDARD vs OBSERVED</div>
    <table class="tc" style="margin-top:0;">
        <thead>
            <tr>
                <th style="width:18%;"><?php echo htmlspecialchars($std_label); ?></th>
                <th style="width:9%;">C %</th>
                <th style="width:9%;">Si %</th>
                <th style="width:9%;">Mn %</th>
                <th style="width:9%;">P %</th>
                <th style="width:9%;">S %</th>
                <th style="width:10%;">Ni %</th>
                <th style="width:10%;">Cr %</th>
                <th style="width:17%;">Lot No.</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="lbl ctr">RM Spec — Min</td>
                <td class="ctr"><?php echo $fmt_c($c_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($si_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($mn_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($p_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($s_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($ni_min); ?></td>
                <td class="ctr"><?php echo $fmt_c($cr_min); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['heatno_1'] ?? '')); ?></td>
            </tr>
            <tr>
                <td class="lbl ctr">RM Spec — Max</td>
                <td class="ctr"><?php echo $fmt_c($c_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($si_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($mn_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($p_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($s_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($ni_max); ?></td>
                <td class="ctr"><?php echo $fmt_c($cr_max); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['heatno_2'] ?? '')); ?></td>
            </tr>
            <tr class="obs-row">
                <td class="ctr">Observed (RM Test)</td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['c_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['si_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['mn_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['p_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['s_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['ni_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['cr_obs'] ?? '—')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r2['heatno_3'] ?? '')); ?></td>
            </tr>
        </tbody>
    </table>

    <!-- PHYSICAL & MECHANICAL PROPERTIES -->
    <div class="sec-bar">PHYSICAL &amp; MECHANICAL PROPERTIES</div>
    <table class="tc" style="margin-top:0;">
        <thead>
            <tr>
                <th style="width:8%;">Sr.</th>
                <th style="width:12%;">Coil No.</th>
                <th style="width:10%;">Dia (mm)</th>
                <th style="width:12%;">UTS (kg/mm²)</th>
                <th style="width:10%;">Torsion</th>
                <th style="width:8%;">% R.A.</th>
                <th style="width:12%;">Zinc (g/m²)</th>
                <th style="width:9%;">Bend</th>
                <th style="width:9%;">Surface</th>
                <th style="width:10%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($r3)): ?>
            <tr><td colspan="10" class="ctr" style="padding:14px;color:#64748b;">No coil test readings recorded.</td></tr>
        <?php else: $j = 1; foreach ($r3 as $s): ?>
            <tr>
                <td class="ctr"><?php echo $j++; ?></td>
                <td class="ctr"><strong><?php echo htmlspecialchars((string)($s['coilno'] ?? '')); ?></strong></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['diameter'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['uts'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['torsiontest'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['raper'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['zinc'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['bend'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['surface'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($s['remarks'] ?? '')); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <table class="tc" style="margin-top:20px;">
        <tr>
            <td style="width:65%;vertical-align:top;padding:8px 10px;">
                <strong>Declaration:</strong> Certified that the material conforms to the ordered specification &amp; applicable RM Chemical / Physical standards (<?php echo htmlspecialchars($gov_spec); ?>).
            </td>
            <td style="width:35%;text-align:center;padding:8px 10px;">
                <div style="font-weight:800;margin-bottom:36px;">For <?php echo htmlspecialchars($comp_name); ?></div>
                <div style="border-top:1px solid #1e293b;padding-top:3px;font-weight:700;">Authorised Signatory (QA / QC)</div>
            </td>
        </tr>
    </table>
    <div style="font-size:9px;color:#64748b;text-align:center;margin-top:4px;">
        <?php echo htmlspecialchars($comp_name); ?> • Format No.: MCI-QMS-TC-01 • Rev: 00 • System Generated Quality Test Certificate
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
