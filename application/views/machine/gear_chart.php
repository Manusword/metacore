<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$mc = (isset($machine) && is_array($machine)) ? $machine : array();
$ch = (isset($chart) && is_array($chart)) ? $chart : array();
$teeth   = !empty($ch['teeth_json'])   ? json_decode($ch['teeth_json'], true)   : array();
$ratios  = !empty($ch['ratios_json'])  ? json_decode($ch['ratios_json'], true)  : array();
$damaged = !empty($ch['damaged_json']) ? json_decode($ch['damaged_json'], true) : array();
$reqd    = !empty($ch['required_json'])? json_decode($ch['required_json'], true): array();
$is250   = (($ch['chart_code'] ?? '') === 'GEAR-250');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars(($mc['name'] ?? 'Machine') . ' — Gear Ratio Chart'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 11px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .grid { display: grid; grid-template-columns: 32% 66%; gap: 2%; align-items: start; }
    h3.sec { font-size: 11.5px; font-weight: 800; background: #0f172a; color: #fff; padding: 4px 8px; margin: 8px 0 0; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.2px; margin-bottom: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 3.5px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; }
    table.tbl tr:nth-child(even) td { background: #f8fafc; }
    .note { background: #fef3c7; border: 1px solid #f59e0b; padding: 6px 10px; font-size: 10.5px; border-radius: 4px; margin-bottom: 8px; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } h3.sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>&#9881; <?php echo htmlspecialchars(($mc['name'] ?? 'Machine') . ' — ' . ($ch['chart_title'] ?? 'Gear Chart')); ?></strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">&#128424; Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:32%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:15px;font-weight:800;">TUBULAR MACHINE<br>GEAR RATIO CHART</div>
                <div style="font-size:9.5px;color:#475569;">Machine: <strong><?php echo htmlspecialchars($mc['name'] ?? '—'); ?></strong> (<?php echo htmlspecialchars($ch['bobbin_dia'] ?? ''); ?>)</div>
            </td>
            <td style="width:26%;font-size:9.5px;line-height:1.5;">
                <strong>Chart Code:</strong> <?php echo htmlspecialchars($ch['chart_code'] ?? '—'); ?><br>
                <strong>Constant:</strong> <?php echo htmlspecialchars($ch['gear_constant'] ?? '—'); ?><br>
                <strong>Total Sets:</strong> <?php echo intval($ch['total_sets'] ?? 0); ?>
            </td>
        </tr>
    </table>

    <div class="note">
        <strong>Formula:</strong> <?php echo htmlspecialchars($ch['formula_note'] ?? ''); ?>
    </div>

    <div class="grid">
        <div>
            <h3 class="sec">Gear Teeth Inventory</h3>
            <table class="tbl">
                <thead><tr><th>#</th><th>No. of Teeth</th><th>No. of Gears</th></tr></thead>
                <tbody>
                <?php $i = 1; foreach ($teeth as $t): ?>
                    <tr><td><?php echo $i++; ?></td><td><strong><?php echo intval($t[0]); ?></strong></td><td><?php echo intval($t[1]); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div>
            <h3 class="sec">Gear Ratio &amp; Calculated Pitch</h3>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?php echo $is250 ? 'Back' : 'Top'; ?></th>
                        <th><?php echo $is250 ? 'Front' : 'Bottom'; ?></th>
                        <th>Sum</th>
                        <th>Sets</th>
                        <th>Pitch</th>
                        <th>Size / Note</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($ratios as $r): ?>
                    <tr>
                        <td><?php echo $r[0]; ?></td>
                        <td><?php echo $r[1]; ?></td>
                        <td><?php echo $r[2]; ?></td>
                        <td><?php echo $r[3]; ?></td>
                        <td><strong><?php echo $r[4]; ?></strong></td>
                        <td><strong><?php echo number_format(floatval($r[5]), 2); ?></strong></td>
                        <td style="font-size:9px;text-align:left;"><?php echo htmlspecialchars($r[6]); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr style="background:#e2e8f0;font-weight:800;">
                    <td colspan="4" style="text-align:right;">Total Gear Sets</td>
                    <td><?php echo intval($ch['total_sets'] ?? 0); ?></td>
                    <td colspan="2"></td>
                </tr>
                </tbody>
            </table>

            <?php if (!empty($damaged)): ?>
            <h3 class="sec" style="background:#b91c1c;">Damaged Gear Sets</h3>
            <table class="tbl">
                <thead><tr><th>#</th><th>Top</th><th>Bottom</th><th>Sum</th><th>Sets</th><th>Pitch</th></tr></thead>
                <tbody>
                <?php foreach ($damaged as $d): ?>
                    <tr style="background:#fee2e2;"><td><?php echo $d[0]; ?></td><td><?php echo $d[1]; ?></td><td><?php echo $d[2]; ?></td><td><?php echo $d[3]; ?></td><td><strong><?php echo $d[4]; ?></strong></td><td><?php echo number_format(floatval($d[5]), 2); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>

            <?php if (!empty($reqd)): ?>
            <h3 class="sec" style="background:#0284c7;">Gear Sets Required</h3>
            <table class="tbl">
                <thead><tr><th>#</th><th>Top</th><th>Bottom</th><th>Sum</th><th>Sets</th><th>Pitch</th></tr></thead>
                <tbody>
                <?php foreach ($reqd as $q): ?>
                    <tr><td><?php echo $q[0]; ?></td><td><?php echo $q[1]; ?></td><td><?php echo $q[2]; ?></td><td><?php echo $q[3]; ?></td><td><strong><?php echo $q[4]; ?></strong></td><td><?php echo number_format(floatval($q[5]), 2); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
