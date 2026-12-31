<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-STR-01';
$rev_no = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list   = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_rows = max(0, 18 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Material Issue Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .toolbar input { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 12px auto; background: #fff; padding: 10mm 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 0; }
    table.hdr td { border: 1.5px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.dt { width: 100%; border-collapse: collapse; }
    table.dt th { border: 1px solid #111; background: #f1f5f9; padding: 6px 4px; font-size: 10px; text-align: center; line-height: 1.25; }
    table.dt td { border: 1px solid #333; padding: 5px 5px; height: 22px; font-size: 10.5px; text-align: center; }
    table.dt td.l { text-align: left; }
    .sig-row { border: 1.5px solid #111; border-top: none; padding: 26px 16px 8px; display: flex; justify-content: space-between; font-weight: 700; font-size: 11.5px; }
    @page { size: A4 landscape; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 297mm; padding: 8mm 10mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Material Issue Sheet</strong></span>
    <form method="get" style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
        <label style="font-size:11px;">From:</label><input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>">
        <label style="font-size:11px;">To:</label><input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>">
        <button type="submit" style="background:#0284c7;">Apply</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                    <?php if ($comp_logo): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:40px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <strong style="font-size:11.5px;"><?php echo htmlspecialchars($comp_name); ?></strong>
                        <?php if (!empty($comp['full_address'])): ?><div style="font-size:8px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp['full_address']); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%; text-align:center; font-size:19px; font-weight:800; letter-spacing:0.6px;">
                MATERIAL ISSUE SHEET
            </td>
            <td style="width:24%; font-size:10px; line-height:1.55;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="dt">
        <thead>
            <tr>
                <th style="width:9%;">DATE</th>
                <th style="width:6%;">SHIFT</th>
                <th style="width:12%;">MATERIAL<br>(GI / SS / BLK)</th>
                <th style="width:9%;">SIZE<br>(MM)</th>
                <th style="width:9%;">NO OF SPOOL /<br>COILS</th>
                <th style="width:10%;">GROSS WT<br>(KGS)</th>
                <th style="width:10%;">EMPTY SPOOL<br>WT. (KGS.)</th>
                <th style="width:10%;">NET WT.<br>(KGS.)</th>
                <th style="width:12%;">SUPERVISOR<br>NAME</th>
                <th style="width:13%;">REMARKS</th>
            </tr>
        </thead>
        <tbody>
        <?php $tot_net = 0; $tot_coils = 0; foreach ($list as $r):
            $net = floatval($r['net_wt']);
            $cl  = intval($r['coils']);
            $tot_net += $net; $tot_coils += $cl;
            $mat = (stripos($r['product_name'], 'SS') !== false) ? 'SS' : ((stripos($r['product_name'], 'BLK') !== false || stripos($r['product_name'], 'Black') !== false) ? 'BLK' : 'GI');
            if (!empty($r['grade_name'])) $mat .= ' ' . $r['grade_name'];
        ?>
            <tr>
                <td><?php echo $r['entry_date'] ? date('d-m-Y', strtotime($r['entry_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars($r['shift']); ?></td>
                <td><?php echo htmlspecialchars($mat); ?></td>
                <td><?php echo htmlspecialchars($r['size_mm'] ?: $r['product_name']); ?></td>
                <td><?php echo $cl ?: ''; ?></td>
                <td></td>
                <td></td>
                <td><strong><?php echo $net > 0 ? number_format($net, 2) : ''; ?></strong></td>
                <td class="l"><?php echo htmlspecialchars($r['supervisor']); ?></td>
                <td class="l"><?php echo htmlspecialchars(trim((string)$r['remarks'])); ?></td>
            </tr>
        <?php endforeach; for ($b = 0; $b < $blank_rows; $b++): ?>
            <tr><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        <?php if ($tot_net > 0): ?>
            <tr style="background:#f8fafc; font-weight:800;">
                <td colspan="4" style="text-align:right;">TOTAL :</td>
                <td><?php echo $tot_coils; ?></td>
                <td></td><td></td>
                <td><?php echo number_format($tot_net, 2); ?></td>
                <td colspan="2"></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <span>PREPARED BY: ___________________________</span>
        <span>APPROVED BY: ___________________________</span>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
