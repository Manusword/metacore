<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-DPR-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? '')); $to_dt = trim((string)($to ?? ''));
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$rw_list = (isset($rw_rows) && is_array($rw_rows)) ? $rw_rows : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Daily Rope Production Report'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 6px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .zoom-box { display: inline-flex; align-items: center; gap: 4px; background: #1e293b; border: 1px solid #475569; border-radius: 5px; padding: 2px 5px; }
    .zoom-box button { background: #334155; padding: 2px 8px; font-size: 12px; line-height: 1.2; }
    .zoom-box span { min-width: 38px; text-align: center; font-weight: 700; font-size: 11px; color: #fb923c; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); zoom: 1.4; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    h3.sec { font-size: 10.5px; font-weight: 800; background: #e2e8f0; color: #0f172a; border: 1px solid #222; border-bottom: none; padding: 4px 8px; margin: 8px 0 0; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.5px; margin-bottom: 8px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 3px 3px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .sig-row { margin-top: 18px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; zoom: 1 !important; transform: none !important; } h3.sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Daily Rope Production Report (Tubular + Rewinding)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <div class="zoom-box" title="Screen Zoom (print always stays 100% A4)">
            <button type="button" onclick="chgDprZoom(-10)">&minus;</button>
            <span id="dpr_zoom_val">140%</span>
            <button type="button" onclick="chgDprZoom(10)">+</button>
        </div>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;"><div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.5px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:49%;text-align:center;"><div style="font-size:14.5px;font-weight:800;">DAILY ROPE PRODUCTION REPORT</div><div style="font-size:9px;color:#475569;">Tubular Stranding / Rope Closing &amp; Rewinding Section</div></td>
            <td style="width:24%;font-size:9px;line-height:1.45;"><strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?></td>
        </tr>
    </table>

    <h3 class="sec">1. TUBULAR / ROPE MACHINE PRODUCTION</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th>M/C No.</th><th>Date</th><th>Shift</th><th>Size</th><th>Operation</th><th>Cons.</th><th>Grade</th>
                <th>Wt/Mtr</th><th>RPM</th><th>Pitch</th><th>Line Spd</th><th>Target 100%</th><th>Qty (Mtr)</th>
                <th>Qty (kg)</th><th>Eff %</th><th>Scrap (kg)</th><th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($list)): ?>
            <tr><td colspan="17" style="padding:10px;color:#64748b;">No tubular production entries for selected range.</td></tr>
        <?php else: foreach ($list as $r): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars((string)($r['mc_name'] ?? '')); ?></strong></td>
                <td><?php echo !empty($r['entry_date']) ? date('d-m-y', strtotime($r['entry_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)($r['shift'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['size'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['operation'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['construction'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['material_grade'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['wt_mt'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['mc_speed'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['pitch'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['line_speed'] ?? '')); ?></td>
                <td><?php echo number_format(floatval($r['target_mtrs'] ?? 0)); ?></td>
                <td><strong><?php echo number_format(floatval($r['qty_in_meter'] ?? 0)); ?></strong></td>
                <td><strong><?php echo number_format(floatval($r['total_qty'] ?? 0), 2); ?></strong></td>
                <td><?php echo number_format(floatval($r['eff_per'] ?? 0), 1); ?>%</td>
                <td><?php echo number_format(floatval($r['scrap_qty'] ?? 0), 2); ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)($r['remarks'] ?? '')); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <h3 class="sec">2. REWINDING MACHINE PRODUCTION</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th>M/C No.</th><th>Date</th><th>Shift</th><th>Operator</th><th>Size</th><th>Cons.</th><th>Grade</th>
                <th>Wt/Mtr</th><th>Target 12H</th><th>Qty (Mtr)</th><th>Consumed (kg)</th><th>Eff %</th>
                <th>Bobbins</th><th>Scrap GI</th><th>Scrap SS</th><th>Scrap BLK</th><th>Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rw_list)): ?>
            <tr><td colspan="17" style="padding:10px;color:#64748b;">No rewinding production entries yet — add entries in ISO 9001 &rarr; Rewinding Production Entry.</td></tr>
        <?php else: foreach ($rw_list as $r): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($r['mc_no']); ?></strong></td>
                <td><?php echo !empty($r['prod_date']) ? date('d-m-y', strtotime($r['prod_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars($r['shift']); ?></td>
                <td><?php echo htmlspecialchars($r['operator_name']); ?></td>
                <td><?php echo htmlspecialchars($r['size_mm']); ?></td>
                <td><?php echo htmlspecialchars($r['construction']); ?></td>
                <td><?php echo htmlspecialchars($r['grade']); ?></td>
                <td><?php echo number_format(floatval($r['wt_per_mtr']), 1); ?></td>
                <td><?php echo number_format(floatval($r['target_12hr'])); ?></td>
                <td><strong><?php echo number_format(floatval($r['qty_mtr'])); ?></strong></td>
                <td><strong><?php echo number_format(floatval($r['consumed_kg']), 2); ?></strong></td>
                <td><?php echo number_format(floatval($r['eff_pct']), 1); ?>%</td>
                <td><?php echo intval($r['bobbins']); ?></td>
                <td><?php echo number_format(floatval($r['scrap_gi']), 2); ?></td>
                <td><?php echo number_format(floatval($r['scrap_ss']), 2); ?></td>
                <td><?php echo number_format(floatval($r['scrap_blk']), 2); ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars($r['remarks']); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">SUPERVISOR SIGNATURE</div>
        <div class="sig-box">PRODUCTION INCHARGE</div>
        <div class="sig-box">APPROVED BY — M.R. / GM</div>
    </div>
</div>
<script>
var dprZoom = 140;
function chgDprZoom(delta) {
    dprZoom = Math.min(200, Math.max(60, dprZoom + delta));
    var pg = document.querySelector('.page');
    if (pg) pg.style.zoom = (dprZoom / 100).toFixed(2);
    var lbl = document.getElementById('dpr_zoom_val');
    if (lbl) lbl.textContent = dprZoom + '%';
}
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
