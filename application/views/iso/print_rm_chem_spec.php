<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-RMS-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$ss = !empty($chem['SS']) ? $chem['SS'] : array();
$gi = !empty($chem['GI']) ? $chem['GI'] : array();

$fmt_range = function($min, $max, $max_only = false) {
    if ($min === null && $max === null) return '—';
    $mn = floatval($min); $mx = floatval($max);
    if ($mx == 0 && $mn == 0) return '—';
    if ($max_only || $mn == 0) return number_format($mx, 3);
    return number_format($mn, 2) . ' - ' . number_format($mx, 2);
};
$rows = array(
    array('C % Max.',  $fmt_range($ss['c_min'] ?? 0, $ss['c_max'] ?? 0.080, true),   $fmt_range($gi['c_min'] ?? 0.35, $gi['c_max'] ?? 1.00)),
    array('Si % Max.', $fmt_range($ss['si_min'] ?? 0, $ss['si_max'] ?? 1.000, true), $fmt_range($gi['si_min'] ?? 0.10, $gi['si_max'] ?? 0.30)),
    array('Mn % Max.', $fmt_range($ss['mn_min'] ?? 0, $ss['mn_max'] ?? 2.000, true), $fmt_range($gi['mn_min'] ?? 0.30, $gi['mn_max'] ?? 0.90)),
    array('P % Max.',  $fmt_range($ss['p_min'] ?? 0, $ss['p_max'] ?? 0.045, true),   $fmt_range($gi['p_min'] ?? 0, $gi['p_max'] ?? 0.030, true)),
    array('S % Max.',  $fmt_range($ss['s_min'] ?? 0, $ss['s_max'] ?? 0.030, true),   $fmt_range($gi['s_min'] ?? 0, $gi['s_max'] ?? 0.030, true)),
    array('Ni %',      $fmt_range($ss['ni_min'] ?? 8.0, $ss['ni_max'] ?? 10.0),      '—'),
    array('Cr %',      $fmt_range($ss['cr_min'] ?? 17.0, $ss['cr_max'] ?? 20.0),     '—'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Chemical Properties Spec'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 12px; }
    .toolbar { background: #0f172a; color: #fff; padding: 9px 18px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 15mm 14mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
    table.hdr td { border: 1px solid #111; padding: 7px 9px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 12px; margin-bottom: 18px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 9px 10px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .sec { background: #e2e8f0; color: #0f172a; text-align: center; font-weight: 800; font-size: 13px; padding: 6px; letter-spacing: 0.5px; border: 1px solid #222; border-bottom: none; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 34px; }
    table.sig td { border: 1px solid #222; width: 50%; padding: 8px 10px; height: 64px; vertical-align: top; font-weight: 700; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } .sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — RM Wire Specification (Chemical Properties)</strong></span>
    <div style="display:flex;gap:8px;">
        <a href="<?php echo base_url('index.php/Welcome/home?Qc/list_spec1'); ?>" target="_blank" style="background:#0284c7;color:#fff;text-decoration:none;border-radius:5px;padding:6px 12px;font-weight:700;font-size:12px;">&#9998; Edit Specs</a>
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:32%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:44px;max-width:74px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:40%;text-align:center;">
                <div style="font-size:16px;font-weight:800;">RAW MATERIAL<br>WIRE SPECIFICATION</div>
            </td>
            <td style="width:28%;font-size:10px;line-height:1.55;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="sec">CHEMICAL PROPERTIES</div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:26%;">DESCRIPTION</th>
                <th style="width:28%;">Grade - 304 (Grade 2nd)<br>(IS-4454-IV)</th>
                <th style="width:28%;">Grade - GI<br>(IS-1835)</th>
                <th style="width:18%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $rw): ?>
            <tr>
                <td style="font-weight:700;text-align:left;padding-left:14px;"><?php echo htmlspecialchars($rw[0]); ?></td>
                <td><strong><?php echo htmlspecialchars($rw[1]); ?></strong></td>
                <td><strong><?php echo htmlspecialchars($rw[2]); ?></strong></td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td>PREPARED BY — PROD. INCH.</td>
            <td>APPROVED BY — M.R. / QMR</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
