<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-QCF-02';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? ''));
$to_dt   = trim((string)($to ?? ''));
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_cnt = max(0, 18 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Finish Rope / Core / Strand Testing Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 6px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 10mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.6px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 4px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    table.tbl tr:nth-child(even) td { background: #f8fafc; }
    .sig-row { margin-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Finish Rope / Core / Strand Testing Sheet (FG QC)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <label style="font-size:11px;color:#cbd5e1;">From:</label><input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">To:</label><input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%;text-align:center;">
                <div style="font-size:15px;font-weight:800;letter-spacing:0.4px;">FINISH ROPE / CORE / STRAND<br>TESTING SHEET</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:7.5%;">Date</th>
                <th style="width:4.5%;">Shift</th>
                <th style="width:7%;">Sample<br>No.</th>
                <th style="width:9%;">Lot No.</th>
                <th style="width:6%;">Size<br>(mm)</th>
                <th style="width:6.5%;">Cons.</th>
                <th style="width:6%;">Lay</th>
                <th style="width:7%;">B.L.<br>(kgs.)</th>
                <th style="width:6%;">No. of<br>Wires</th>
                <th style="width:6.5%;">Twisting</th>
                <th style="width:6.5%;">Opening</th>
                <th style="width:7.5%;">Smooth-<br>ness</th>
                <th style="width:11%;">Use for<br>(Core/Outer/Finish)</th>
                <th style="width:9%;">QA<br>Sig.</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($list as $rw):
            $ok_surf = (stripos((string)$rw['surface_chk'], 'OK') !== false || strtoupper((string)$rw['qc_decision']) === 'PASS');
        ?>
            <tr>
                <td><?php echo !empty($rw['entry_date']) ? date('d-m-Y', strtotime($rw['entry_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)$rw['shift']); ?></td>
                <td><strong><?php echo htmlspecialchars((string)$rw['sample_no']); ?></strong></td>
                <td><?php echo htmlspecialchars((string)$rw['lot_no']); ?></td>
                <td><?php echo floatval($rw['size_mm']) > 0 ? number_format(floatval($rw['size_mm']), 2) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)$rw['cons']); ?></td>
                <td><?php echo floatval($rw['lay_len']) > 0 ? number_format(floatval($rw['lay_len']), 1) : ''; ?></td>
                <td><strong><?php echo floatval($rw['bl_kg']) > 0 ? number_format(floatval($rw['bl_kg']), 1) : ''; ?></strong></td>
                <td><?php echo htmlspecialchars((string)$rw['no_wires']); ?></td>
                <td><?php echo $ok_surf ? 'OK' : ''; ?></td>
                <td><?php echo $ok_surf ? 'OK' : ''; ?></td>
                <td><?php echo htmlspecialchars((string)($rw['surface_chk'] ?: '')); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['use_for']); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['qa_sig']); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — QC INSPECTOR</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
