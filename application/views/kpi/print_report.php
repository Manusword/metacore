<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$k = (isset($kpi) && is_array($kpi)) ? $kpi : array();
$pg = $k['plant_grade'] ?? array('grade' => 'B', 'color' => '#0284c7', 'label' => 'Good');
$depts = $k['depts'] ?? array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>MCI-QMS-KPI-01 — Executive KPI Scorecard</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 9.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #0f172a; padding: 5px 8px; vertical-align: middle; }
    .dept-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.8px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 3.5px 5px; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .sec { background: #e2e8f0; color: #0f172a; border: 1px solid #334155; border-bottom: none; padding: 3px 8px; font-weight: 800; font-size: 9.5px; display: flex; justify-content: space-between; }
    .num { text-align: right; } .ctr { text-align: center; }
    .sig-row { margin-top: 20px; display: flex; justify-content: space-between; font-weight: 700; font-size: 9.5px; }
    .sig-box { width: 30%; border-top: 1px solid #0f172a; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 1mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>MCI-QMS-KPI-01 — Monthly Executive KPI Scorecard (<?php echo date('M Y', strtotime(($k['month'] ?? date('Y-m')) . '-01')); ?>)</strong>
    <div>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:32%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.6px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:44%;text-align:center;">
                <div style="font-size:14px;font-weight:800;">DEPARTMENT-WISE KPI SCORECARD</div>
                <div style="font-size:9px;color:#475569;">Measure → Review → Improve &nbsp;|&nbsp; Period: <strong><?php echo date('M Y', strtotime(($k['month'] ?? date('Y-m')) . '-01')); ?></strong></div>
            </td>
            <td style="width:24%;font-size:8.6px;line-height:1.45;">
                <strong>Doc No.:</strong> MCI-QMS-KPI-01<br>
                <strong>Overall Score:</strong> <strong style="color:<?php echo $pg['color']; ?>;"><?php echo number_format(floatval($k['plant_score'] ?? 0), 1); ?>% (Grade <?php echo $pg['grade']; ?>)</strong><br>
                <strong>Date:</strong> <?php echo date('d-m-Y'); ?>
            </td>
        </tr>
    </table>

    <div class="dept-grid">
        <?php foreach ($depts as $d): ?>
        <div>
            <div class="sec">
                <span><?php echo htmlspecialchars(strtoupper($d['name'])); ?></span>
                <span><?php echo number_format($d['score'], 1); ?>% (Grade <?php echo $d['grade']['grade']; ?>)</span>
            </div>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>KPI Metric</th>
                        <th class="num">Target</th>
                        <th class="num">Actual</th>
                        <th class="ctr">Ach %</th>
                        <th class="ctr">Grd</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($d['items'] as $it): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($it['kpi_name']); ?></strong></td>
                        <td class="num"><?php echo ($it['direction'] === 'lower' ? '≤' : '≥') . ' ' . number_format($it['target_val'], 1) . ' ' . htmlspecialchars($it['unit']); ?></td>
                        <td class="num"><?php echo number_format($it['actual_val'], 1) . ' ' . htmlspecialchars($it['unit']); ?></td>
                        <td class="ctr"><strong><?php echo number_format($it['ach_pct'], 0); ?>%</strong></td>
                        <td class="ctr" style="font-weight:900;color:<?php echo $it['grade_color']; ?>;"><?php echo $it['grade']; ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="sig-row">
        <div class="sig-box">Prepared By (QMR / MIS)</div>
        <div class="sig-box">Reviewed By (Department Heads)</div>
        <div class="sig-box">Approved By (GM / Director)</div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
