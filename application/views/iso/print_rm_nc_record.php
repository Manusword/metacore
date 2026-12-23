<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-NCR-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_cnt = max(0, 14 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Physical Non-Conformance Record'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 10mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 6px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; }
    .sig-row { margin-top: 24px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 6mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — RM Physical Properties Non-Conformance Record</strong></span>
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
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:40px;max-width:70px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%;text-align:center;">
                <div style="font-size:14.5px;font-weight:800;">RAW MATERIAL PHYSICAL PROPERTIES<br>NON-CONFORMANCE RECORD</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:8%;">DATE</th>
                <th style="width:16%;">SUPPLIER</th>
                <th style="width:9%;">BILL NO.</th>
                <th style="width:8%;">BILL DATE</th>
                <th style="width:9%;">Available TS<br>(kg/mm²)</th>
                <th style="width:10%;">Available Zinc<br>Coating (g/m²)</th>
                <th style="width:12%;">NC REASON</th>
                <th style="width:12%;">CORRECTIVE ACTION</th>
                <th style="width:8%;">DISPOSAL</th>
                <th style="width:8%;">AUTH. SIG.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($list as $rw): ?>
            <tr>
                <td><?php echo !empty($rw['entry_date']) ? date('d-m-Y', strtotime($rw['entry_date'])) : ''; ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)($rw['supplier_name'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['invoice_no'] ?? '')); ?></td>
                <td><?php echo !empty($rw['invoice_date']) ? date('d-m-Y', strtotime($rw['invoice_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)($rw['obs_uts'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['obs_zinc'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['remarks'] ?? $rw['qc_decision'] ?? '')); ?></td>
                <td></td>
                <td><?php echo htmlspecialchars((string)($rw['qc_decision'] ?? '')); ?></td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:26px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. INCH.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
</body>
</html>
