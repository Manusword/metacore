<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo']) ? ((stripos($comp['logo'], 'http') === 0) ? $comp['logo'] : base_url(ltrim($comp['logo'], '/'))) : '';
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QC-RBA-01';
$rev_no  = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$logs_list = $logs ?? array();
$par_list  = $pareto ?? array();
$k = $kpi ?? array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Red Bin Analysis Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 6px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 7px; font-size: 9px; }
    table.meta td { border: 1px solid #222; padding: 4px 7px; background: #f8fafc; }
    h3.sec { font-size: 10px; font-weight: 800; background: #e2e8f0; color: #0f172a; border: 1px solid #222; border-bottom: none; padding: 4px 8px; margin: 8px 0 0; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.6px; margin-bottom: 6px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4px 5px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; text-align: center; }
    .sig-row { margin-top: auto; padding-top: 22px; display: flex; justify-content: space-between; font-size: 9.5px; font-weight: 700; }
    .sig-box { width: 30%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 200mm; padding: 2mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Red Bin Analysis Sheet (Internal Rejection &amp; Defect Review)</strong>
    <form method="get" style="display:flex; gap:6px; align-items:center; margin:0;">
        <input type="date" name="from_date" value="<?php echo htmlspecialchars($from_date); ?>">
        <input type="date" name="to_date" value="<?php echo htmlspecialchars($to_date); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px; max-width:68px; object-fit:contain; flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:800; font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.5px; color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:49%; text-align:center;">
                <div style="font-size:14.5px; font-weight:800;">RED BIN ANALYSIS SHEET (INTERNAL REJECTION LOG)</div>
                <div style="font-size:8.8px; color:#334155;">Daily / Periodical Review of Rejected Wire Rope / Strand Spools, Defects &amp; Root Cause</div>
            </td>
            <td style="width:24%; font-size:8.8px; line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><strong>Period:</strong> <?php echo date('d-m-Y', strtotime($from_date)); ?> to <?php echo date('d-m-Y', strtotime($to_date)); ?></td>
            <td><strong>Red Bin Qty:</strong> <?php echo ind_num($k['red_bin_kg'] ?? 0, 2); ?> Kg (<?php echo intval($k['red_bin_spools'] ?? 0); ?> Spools)</td>
            <td><strong>Rework Saved:</strong> <?php echo ind_num($k['rework_kg'] ?? 0, 2); ?> Kg</td>
            <td><strong>Top Defect:</strong> <?php echo htmlspecialchars($k['top_defect'] ?? 'None'); ?></td>
            <td><strong>Status:</strong> <?php echo intval($k['open_cnt'] ?? 0); ?> Open / <?php echo intval($k['closed_cnt'] ?? 0); ?> Closed</td>
        </tr>
    </table>

    <?php if (!empty($par_list)): ?>
    <h3 class="sec">1. DEFECT PARETO SUMMARY (TOP REJECTION REASONS)</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:32px;">#</th><th style="text-align:left;">Defect Category</th>
                <th style="width:85px;">Occurrences</th><th style="width:100px;">Total Qty (Kg)</th>
                <th style="width:80px;">Share %</th><th style="width:90px;">Cumulative %</th>
            </tr>
        </thead>
        <tbody>
            <?php $pi = 1; foreach (array_slice($par_list, 0, 6) as $pr): ?>
            <tr>
                <td style="text-align:center;"><?php echo $pi++; ?></td>
                <td><strong><?php echo htmlspecialchars($pr['defect']); ?></strong></td>
                <td style="text-align:center;"><?php echo intval($pr['cnt']); ?></td>
                <td style="text-align:right; font-weight:700;"><?php echo ind_num($pr['kg'], 2); ?></td>
                <td style="text-align:center;"><?php echo number_format(floatval($pr['pct']), 1); ?>%</td>
                <td style="text-align:center; font-weight:700;"><?php echo number_format(floatval($pr['cum_pct']), 1); ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h3 class="sec">2. RED BIN INSPECTION &amp; DISPOSITION REGISTER</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:26px;">#</th><th style="width:68px;">Date / Shift</th><th style="width:88px;">Machine</th>
                <th>Product &amp; Spool / Lot</th><th style="width:125px;">Defect Category</th><th style="width:62px;">Qty (Kg)</th>
                <th style="width:76px;">Disposition</th><th>Root Cause</th><th>Corrective Action</th><th style="width:52px;">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($logs_list)): ?>
                <?php for ($e = 1; $e <= 10; $e++): ?>
                <tr>
                    <td style="text-align:center; height:24px;"><?php echo $e; ?></td>
                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                </tr>
                <?php endfor; ?>
            <?php else: $ri = 1; foreach ($logs_list as $l): ?>
                <tr>
                    <td style="text-align:center;"><?php echo $ri++; ?></td>
                    <td style="text-align:center;"><?php echo date('d-m-y', strtotime($l['entry_date'])); ?> (<?php echo htmlspecialchars($l['shift']); ?>)</td>
                    <td><strong><?php echo htmlspecialchars($l['mc_name'] ?: '-'); ?></strong></td>
                    <td><?php echo htmlspecialchars($l['product_name'] ?: '-'); ?><?php if ($l['spool_lot_no'] !== '') echo ' • ' . htmlspecialchars($l['spool_lot_no']); ?></td>
                    <td><strong><?php echo htmlspecialchars($l['defect_category']); ?></strong></td>
                    <td style="text-align:right; font-weight:700;"><?php echo ind_num($l['qty_kg'], 2); ?></td>
                    <td style="text-align:center;"><?php echo htmlspecialchars($l['disposition']); ?></td>
                    <td><?php echo htmlspecialchars($l['root_cause'] ?: '-'); ?></td>
                    <td><?php echo htmlspecialchars($l['corrective_action'] ?: '-'); ?></td>
                    <td style="text-align:center; font-weight:700;"><?php echo htmlspecialchars($l['status']); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY (QC INSPECTOR)</div>
        <div class="sig-box">REVIEWED BY (PRODUCTION INCHARGE)</div>
        <div class="sig-box">APPROVED BY (QA / M.R.)</div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
