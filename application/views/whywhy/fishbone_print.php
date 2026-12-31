<?php
$comp      = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo']) ? ((stripos($comp['logo'], 'http') === 0) ? $comp['logo'] : base_url(ltrim($comp['logo'], '/'))) : '';
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no    = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-CE-01';
$rev_no    = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt    = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$f          = $fb ?? array();
$saved_list = $saved_list ?? array();
$search_q   = $search_q ?? '';
$pick_id    = intval($pick_id ?? 0);

$split_lines = function($txt) {
    $arr = preg_split('/\r\n|\r|\n/', trim((string)$txt));
    $out = array();
    foreach ($arr as $line) {
        $line = trim($line, " \t-•*");
        if ($line !== '') $out[] = mb_strimwidth($line, 0, 34, '...');
        if (count($out) >= 4) break;
    }
    return $out;
};
$c_man = $split_lines($f['man_causes'] ?? '');
$c_mac = $split_lines($f['machine_causes'] ?? '');
$c_mat = $split_lines($f['material_causes'] ?? '');
$c_met = $split_lines($f['method_causes'] ?? '');
$c_mea = $split_lines($f['measurement_causes'] ?? '');
$c_env = $split_lines($f['env_causes'] ?? '');
$eff_short = mb_strimwidth((string)($f['effect_title'] ?? 'Effect / Defect'), 0, 62, '...');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Cause & Effect (Fishbone) Diagram'); ?></title>
<style>
    @page { size: A4 landscape; margin: 6mm; }
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111827; font-size: 10.5px; }
    .toolbar {
        background: #0f172a; color: #fff; padding: 8px 14px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
    }
    .toolbar select, .toolbar input[type="text"] {
        padding: 4px 7px; border-radius: 5px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 11.5px;
    }
    .toolbar button, .toolbar a.tbtn {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; text-decoration: none;
    }
    .toolbar a.tbtn.sec, .toolbar button.sec { background: #475569; }
    .page {
        width: 297mm; min-height: 202mm; margin: 8px auto; background: #fff;
        padding: 7mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1.2px solid #111; padding: 5px 8px; vertical-align: middle; }
    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 10px; }
    table.meta td { border: 1px solid #334155; padding: 4px 7px; background: #f8fafc; }
    .svg-box { border: 1.2px solid #334155; border-radius: 6px; padding: 4px; background: #fff; margin-bottom: 6px; }
    .root-bar { border: 1.5px solid #16a34a; background: #f0fdf4; border-radius: 5px; padding: 5px 9px; font-size: 10.5px; margin-bottom: 6px; }
    .signs { margin-top: auto; padding-top: 16px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; text-align: center; }
    .sign-line { border-top: 1px solid #111; padding-top: 3px; font-size: 10px; font-weight: 700; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 198mm; padding: 2mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong style="font-size:12.5px;"><?php echo htmlspecialchars($doc_no); ?> — 6M Cause &amp; Effect (Fishbone) Diagram</strong>
    <form method="get" action="<?php echo base_url('index.php/Whywhy/fishbone_print/0'); ?>" style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin:0;">
        <input type="text" name="q" value="<?php echo htmlspecialchars($search_q); ?>" placeholder="Search complaint / root..." style="width:170px;">
        <select name="fb_id" onchange="this.form.submit()" style="max-width:270px;">
            <option value="0">— Blank Fishbone Sheet —</option>
            <?php foreach ($saved_list as $sl):
                $dt_s = !empty($sl['entry_date']) ? date('d-m-y', strtotime($sl['entry_date'])) : '';
                $lbl = 'CAPA #' . intval($sl['capa_id']) . ' — ' . mb_strimwidth((string)$sl['effect_title'], 0, 42, '...') . ($dt_s ? " ({$dt_s})" : '');
            ?>
                <option value="<?php echo intval($sl['id']); ?>" <?php echo ($pick_id === intval($sl['id'])) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($lbl); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Search</button>
        <a href="<?php echo base_url('index.php/Whywhy/fishbone_print/0'); ?>" class="tbtn sec">Blank</a>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" class="sec" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px; max-width:68px; object-fit:contain; flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:800; font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.5px; color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%; text-align:center;">
                <div style="font-size:14.5px; font-weight:800;">CAUSE &amp; EFFECT (6M FISHBONE / ISHIKAWA) DIAGRAM</div>
                <div style="font-size:8.8px; color:#334155;">Customer Complaint &amp; Quality Defect Root Cause Analysis (ISO 9001:2015)</div>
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
            <td><strong>Date:</strong> <?php echo !empty($f['entry_date']) ? date('d-m-Y', strtotime($f['entry_date'])) : '____/____/202__'; ?></td>
            <td><strong>CAPA Ref:</strong> <?php echo intval($capa_id ?? 0) > 0 ? ('CAPA #' . intval($capa_id)) : 'General'; ?></td>
            <td><strong>Product / Machine:</strong> <?php echo htmlspecialchars($f['mc_or_item'] ?? '—'); ?></td>
            <td><strong>Effect / Problem:</strong> <strong style="color:#b91c1c;"><?php echo htmlspecialchars($f['effect_title'] ?? '—'); ?></strong></td>
        </tr>
    </table>

    <!-- Visual 6M SVG Fishbone Diagram -->
    <div class="svg-box">
        <svg viewBox="0 0 1000 410" width="100%" style="display:block; max-height:122mm;">
            <defs>
                <marker id="fbArrow" markerWidth="10" markerHeight="10" refX="8" refY="3" orient="auto">
                    <path d="M0,0 L0,6 L9,3 z" fill="#0f172a"/>
                </marker>
            </defs>
            <!-- Central Spine -->
            <line x1="30" y1="205" x2="775" y2="205" stroke="#0f172a" stroke-width="4" marker-end="url(#fbArrow)"/>

            <!-- Effect Head Box -->
            <rect x="785" y="155" width="200" height="100" rx="10" fill="#fef2f2" stroke="#dc2626" stroke-width="2.5"/>
            <text x="885" y="177" text-anchor="middle" font-size="11" font-weight="800" fill="#b91c1c">EFFECT (PROBLEM)</text>
            <foreignObject x="793" y="183" width="184" height="66">
                <div xmlns="http://www.w3.org/1999/xhtml" style="font-size:11px;font-weight:700;color:#111827;text-align:center;line-height:1.25;overflow:hidden;">
                    <?php echo htmlspecialchars($eff_short); ?>
                </div>
            </foreignObject>

            <!-- TOP 3 BONES: MAN, MACHINE, MATERIAL -->
            <?php
            $top_bones = array(
                array('x1' => 145, 'x2' => 235, 'lbl' => 'MAN',      'col' => '#2563eb', 'items' => $c_man),
                array('x1' => 385, 'x2' => 475, 'lbl' => 'MACHINE',  'col' => '#e37209', 'items' => $c_mac),
                array('x1' => 625, 'x2' => 715, 'lbl' => 'MATERIAL', 'col' => '#7c3aed', 'items' => $c_mat),
            );
            foreach ($top_bones as $b):
            ?>
                <rect x="<?php echo $b['x1'] - 58; ?>" y="10" width="116" height="24" rx="5" fill="<?php echo $b['col']; ?>"/>
                <text x="<?php echo $b['x1']; ?>" y="26" text-anchor="middle" font-size="11.5" font-weight="800" fill="#ffffff"><?php echo $b['lbl']; ?></text>
                <line x1="<?php echo $b['x1']; ?>" y1="34" x2="<?php echo $b['x2']; ?>" y2="205" stroke="<?php echo $b['col']; ?>" stroke-width="2.6"/>
                <?php for ($i = 0; $i < 4; $i++):
                    $y = 62 + ($i * 34);
                    $bx = $b['x1'] + (($y - 34) / 171.0) * ($b['x2'] - $b['x1']);
                    $txt = $b['items'][$i] ?? '';
                ?>
                    <line x1="<?php echo round($bx - 120); ?>" y1="<?php echo $y; ?>" x2="<?php echo round($bx); ?>" y2="<?php echo $y; ?>" stroke="#94a3b8" stroke-width="1.2"/>
                    <?php if ($txt !== ''): ?>
                        <text x="<?php echo round($bx - 6); ?>" y="<?php echo $y - 4; ?>" text-anchor="end" font-size="9.5" font-weight="600" fill="#1e293b"><?php echo htmlspecialchars($txt); ?></text>
                    <?php endif; ?>
                <?php endfor; ?>
            <?php endforeach; ?>

            <!-- BOTTOM 3 BONES: METHOD, MEASUREMENT, ENVIRONMENT -->
            <?php
            $bot_bones = array(
                array('x1' => 145, 'x2' => 235, 'lbl' => 'METHOD',      'col' => '#059669', 'items' => $c_met),
                array('x1' => 385, 'x2' => 475, 'lbl' => 'MEASUREMENT', 'col' => '#db2777', 'items' => $c_mea),
                array('x1' => 625, 'x2' => 715, 'lbl' => 'ENVIRONMENT', 'col' => '#0891b2', 'items' => $c_env),
            );
            foreach ($bot_bones as $b):
            ?>
                <rect x="<?php echo $b['x1'] - 58; ?>" y="376" width="116" height="24" rx="5" fill="<?php echo $b['col']; ?>"/>
                <text x="<?php echo $b['x1']; ?>" y="392" text-anchor="middle" font-size="11.5" font-weight="800" fill="#ffffff"><?php echo $b['lbl']; ?></text>
                <line x1="<?php echo $b['x1']; ?>" y1="376" x2="<?php echo $b['x2']; ?>" y2="205" stroke="<?php echo $b['col']; ?>" stroke-width="2.6"/>
                <?php for ($i = 0; $i < 4; $i++):
                    $y = 240 + ($i * 34);
                    $bx = $b['x2'] - (($y - 205) / 171.0) * ($b['x2'] - $b['x1']);
                    $txt = $b['items'][$i] ?? '';
                ?>
                    <line x1="<?php echo round($bx - 120); ?>" y1="<?php echo $y; ?>" x2="<?php echo round($bx); ?>" y2="<?php echo $y; ?>" stroke="#94a3b8" stroke-width="1.2"/>
                    <?php if ($txt !== ''): ?>
                        <text x="<?php echo round($bx - 6); ?>" y="<?php echo $y - 4; ?>" text-anchor="end" font-size="9.5" font-weight="600" fill="#1e293b"><?php echo htmlspecialchars($txt); ?></text>
                    <?php endif; ?>
                <?php endfor; ?>
            <?php endforeach; ?>
        </svg>
    </div>

    <div class="root-bar">
        <strong style="color:#15803d;">Most Probable / Suspected Root Cause (for 5-Why Verification):</strong>
        <?php echo htmlspecialchars($f['suspected_root'] ?? '________________________________________________________________________'); ?>
    </div>

    <div class="signs">
        <div><div style="height:20px;"></div><div class="sign-line">Prepared By (<?php echo htmlspecialchars($f['updated_by'] ?? 'QA / QC'); ?>)</div></div>
        <div><div style="height:20px;"></div><div class="sign-line">Reviewed By (Production / Maint.)</div></div>
        <div><div style="height:20px;"></div><div class="sign-line">Approved By (For <?php echo htmlspecialchars($comp_name); ?>)</div></div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
