<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$mcs = isset($machines) && is_array($machines) ? $machines : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>MCI-MNT-LBL-01 — Machine Identification Placards</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #000; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; }
    .page { width: 210mm; margin: 12px auto; background: #fff; padding: 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    .placard {
        border: 3px solid #000; border-radius: 8px; padding: 16px 14px; margin-bottom: 14px;
        text-align: center; page-break-inside: avoid;
    }
    .placard .comp { font-size: 11px; font-weight: 800; letter-spacing: 1px; color: #475569; margin-bottom: 4px; }
    .placard .mname { font-size: 46px; font-weight: 900; line-height: 1.05; letter-spacing: 0.5px; }
    .placard .meta { font-size: 13px; font-weight: 700; color: #334155; margin-top: 6px; }
    @page { size: A4 portrait; margin: 6mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>MCI-MNT-LBL-01 — Printable Machine Number Placards (<?php echo count($mcs); ?> Machines)</strong>
    <div>
        <button type="button" onclick="window.print()">&#128424; Print Labels</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <?php foreach ($mcs as $mc): ?>
    <div class="placard">
        <div class="comp"><?php echo htmlspecialchars($comp_name); ?></div>
        <div class="mname"><?php echo htmlspecialchars(strtoupper($mc['name'])); ?></div>
        <div class="meta">
            <?php echo htmlspecialchars($mc['process_stage'] ?: ($mc['type'] ?: 'Production Machine')); ?>
            <?php if (!empty($mc['machine_code'])): ?> &nbsp;|&nbsp; Code: <?php echo htmlspecialchars($mc['machine_code']); ?><?php endif; ?>
            <?php if (!empty($mc['gear_chart_code'])): ?> &nbsp;|&nbsp; Gear: <?php echo htmlspecialchars($mc['gear_chart_code']); ?><?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
</body>
</html>
