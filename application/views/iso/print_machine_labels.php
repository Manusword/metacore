<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$mcs    = isset($machines) && is_array($machines) ? $machines : array();
$sel_mc = isset($mc_name) ? trim((string)$mc_name) : 'ALL';

$render_list = array();
if ($sel_mc === '__blank__') {
    for ($k = 0; $k < 3; $k++) {
        $render_list[] = array('name' => '________________', 'process_stage' => '________________', 'machine_code' => '', 'gear_chart_code' => '');
    }
} elseif (strcasecmp($sel_mc, 'ALL') === 0) {
    $render_list = $mcs;
} else {
    foreach ($mcs as $m) {
        if (strcasecmp(trim((string)$m['name']), $sel_mc) === 0) {
            $render_list[] = $m;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>MCI-MNT-LBL-01 — Machine Identification Placards</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #000; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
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
    <strong>MCI-MNT-LBL-01 — Printable Machine Number Placards</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
        <select name="mc_name" onchange="this.form.submit()">
            <option value="__blank__" <?php echo ($sel_mc === '__blank__') ? 'selected' : ''; ?>>-- Blank Placards (Handwrite) --</option>
            <option value="ALL" <?php echo (strcasecmp($sel_mc, 'ALL') === 0) ? 'selected' : ''; ?>>-- All Machines (<?php echo count($mcs); ?>) --</option>
            <?php foreach ($mcs as $m): ?>
                <option value="<?php echo htmlspecialchars($m['name']); ?>" <?php echo ($sel_mc === $m['name']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($m['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="window.print()">&#128424; Print Labels</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <?php foreach ($render_list as $mc): ?>
    <div class="placard">
        <div class="comp"><?php echo htmlspecialchars($comp_name); ?></div>
        <div class="mname"><?php echo htmlspecialchars(strtoupper($mc['name'])); ?></div>
        <div class="meta">
            <?php echo htmlspecialchars($mc['process_stage'] ?: ($mc['type'] ?? 'Production Machine')); ?>
            <?php if (!empty($mc['machine_code'])): ?> &nbsp;|&nbsp; Code: <?php echo htmlspecialchars($mc['machine_code']); ?><?php endif; ?>
            <?php if (!empty($mc['gear_chart_code'])): ?> &nbsp;|&nbsp; Gear: <?php echo htmlspecialchars($mc['gear_chart_code']); ?><?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
