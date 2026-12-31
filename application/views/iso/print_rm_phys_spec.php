<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-RMS-02';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Physical Properties Spec'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 8mm 9mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    .sec { background: #e2e8f0; color: #0f172a; text-align: center; font-weight: 800; font-size: 11px; padding: 3px; letter-spacing: 0.4px; border: 1px solid #334155; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.6px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 2.5px 4px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; }
    table.tbl tr:nth-child(even) td { background: #f8fafc; }
    .sig-row { margin-top: 14px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; }
    .sig-box { width: 35%; border-top: 1px solid #111; padding-top: 3px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } .sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — RM Wire Specification (Physical Properties — Live from qc_spec1)</strong></span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">🖨 Print A4 Landscape</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%;text-align:center;">
                <div style="font-size:15px;font-weight:800;">RAW MATERIAL WIRE SPECIFICATION</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="sec">PHYSICAL PROPERTIES (<?php echo count($list); ?> Wire Sizes — 0.140 mm to 1.100 mm)</div>
    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="3" style="width:7%;">Wire Size<br>(mm)</th>
                <th rowspan="3" style="width:8%;">Wire Tol.<br>(mm)<br>(IS-4454-I)</th>
                <th colspan="2">BL (kgs.)</th>
                <th colspan="2">UTS (kg/mm²)</th>
                <th colspan="2">BL (kgs.)</th>
                <th colspan="2">UTS (kg/mm²)</th>
                <th rowspan="3" style="width:12%;">Zinc Coating Req.<br>in GI Material (g/m²)<br>(IS-4826)</th>
            </tr>
            <tr>
                <th colspan="2">Grade - 304 (IS-4454-IV)</th>
                <th colspan="2">Grade - 304 (IS-4454-IV)</th>
                <th colspan="2">Grade - GI (IS-1835)</th>
                <th colspan="2">Grade - GI (IS-1835)</th>
            </tr>
            <tr>
                <th>Min.</th><th>Max.</th>
                <th>Min.</th><th>Max.</th>
                <th>Min.</th><th>Max.</th>
                <th>Min.</th><th>Max.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($list as $rw):
            $ss = $rw['SS'] ?? array(); $gi = $rw['GI'] ?? array();
        ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($rw['size']); ?></strong></td>
                <td>±<?php echo number_format(floatval($rw['tol']), 3); ?></td>
                <td><?php echo isset($ss['bl_min_kgf']) ? number_format(floatval($ss['bl_min_kgf']), 2) . '*' : '—'; ?></td>
                <td><?php echo isset($ss['bl_max_kgf']) ? number_format(floatval($ss['bl_max_kgf']), 2) . '*' : '—'; ?></td>
                <td><?php echo isset($ss['uts_min']) ? number_format(floatval($ss['uts_min']), 0) : '—'; ?></td>
                <td><?php echo isset($ss['uts_max']) ? number_format(floatval($ss['uts_max']), 0) : '—'; ?></td>
                <td><?php echo isset($gi['bl_min_kgf']) ? number_format(floatval($gi['bl_min_kgf']), 2) . '*' : '—'; ?></td>
                <td><?php echo isset($gi['bl_max_kgf']) ? number_format(floatval($gi['bl_max_kgf']), 2) . '*' : '—'; ?></td>
                <td><?php echo isset($gi['uts_min']) ? number_format(floatval($gi['uts_min']), 0) : '—'; ?></td>
                <td><?php echo isset($gi['uts_max']) ? number_format(floatval($gi['uts_max']), 0) : '—'; ?></td>
                <td><strong><?php echo isset($gi['zinc_coating_min']) ? number_format(floatval($gi['zinc_coating_min']), 0) : '—'; ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. INCH.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
