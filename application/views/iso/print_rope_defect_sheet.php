<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-QA-09';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? ''));
$to_dt   = trim((string)($to ?? ''));
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_cnt = max(0, 12 - count($list));

$has_defect = function ($txt, $patterns) {
    $t = mb_strtolower((string)$txt, 'UTF-8');
    foreach ($patterns as $p) {
        if (mb_strpos($t, mb_strtolower($p, 'UTF-8')) !== false) return true;
    }
    return false;
};
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Rope Defect Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Nirmala UI', 'Mangal', 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9.8px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 9mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); display: flex; flex-direction: column; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.2px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4px 3px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; }
    .def-ok { font-weight: 900; color: #b91c1c; font-size: 11px; }
    .badge-fail { background: #fee2e2; color: #b91c1c; padding: 1px 5px; border-radius: 4px; font-weight: 800; font-size: 8.5px; }
    .badge-dev  { background: #fef3c7; color: #b45309; padding: 1px 5px; border-radius: 4px; font-weight: 800; font-size: 8.5px; }
    .note-box { margin-top: 8px; border: 1px solid #334155; background: #fefce8; padding: 5px 9px; font-size: 9.6px; line-height: 1.45; }
    .sig-row { margin-top: auto; padding-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 35%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Rope Defect Sheet (Live Defect Spools: <?php echo count($list); ?>)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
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
                <div style="font-size:16px;font-weight:800;letter-spacing:0.5px;">ROPE DEFECT SHEET</div>
                <div style="font-size:9.5px;color:#475569;">Rewinding / Final Quality Defect Spool Tracking</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:7%;">Date</th>
                <th rowspan="2" style="width:6%;">Grade</th>
                <th rowspan="2" style="width:5.5%;">Size<br>(mm)</th>
                <th rowspan="2" style="width:7.5%;">Cons /<br>Lay</th>
                <th rowspan="2" style="width:7%;">Spool /<br>Bobbin No.</th>
                <th rowspan="2" style="width:8.5%;">M/C /<br>Status</th>
                <th colspan="6">Defects / दोष विवरण</th>
                <th rowspan="2" style="width:12%;">Reason /<br>Remarks</th>
                <th rowspan="2" style="width:5.5%;">Opr. /<br>QA</th>
                <th rowspan="2" style="width:5.5%;">Q.A.<br>Sig.</th>
                <th rowspan="2" style="width:5.5%;">Inch.<br>Sig.</th>
            </tr>
            <tr>
                <th style="width:5.2%;">काँटा<br>(Burr)</th>
                <th style="width:5.2%;">खुलना<br>(Open)</th>
                <th style="width:5.2%;">टेढ़ापन<br>(Bend)</th>
                <th style="width:5.2%;">गाँठ<br>(Knot)</th>
                <th style="width:5.2%;">स्मूथ<br>(Smooth)</th>
                <th style="width:5.2%;">वायर टूटा<br>(Break)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($list as $rw):
            $txt = trim((string)($rw['nc_reason'] ?? '') . ' ' . (string)($rw['surface_check'] ?? '') . ' ' . (string)($rw['remarks'] ?? ''));
            $dec = strtoupper(trim((string)($rw['qc_decision'] ?? '')));
            $d_burr   = $has_defect($txt, array('burr', 'kanta', 'काँटा', 'कांटा'));
            $d_open   = $has_defect($txt, array('open', 'loose', 'khulna', 'खुल'));
            $d_bend   = $has_defect($txt, array('bend', 'kink', 'wave', 'waviness', 'टेढ़ा'));
            $d_knot   = $has_defect($txt, array('knot', 'joint', 'ganth', 'गाँठ'));
            $d_smooth = $has_defect($txt, array('smooth', 'rough', 'surface', 'rust', 'scratch', 'स्मूथ'));
            $d_break  = $has_defect($txt, array('break', 'broken', 'cut', 'snap', 'load', 'bl', 'टूटा'));
            $is_dev   = ($dec === 'DEVIATION' || $dec === 'HOLD');
            $cons_lay = trim((string)($rw['construction'] ?? ''));
            if (floatval($rw['lay_length'] ?? 0) > 0) $cons_lay .= ($cons_lay !== '' ? ' / ' : '') . number_format(floatval($rw['lay_length']), 1);
            $opr_disp = trim((string)($rw['inspector_name'] ?: ($rw['save_by'] ?? '')));
        ?>
            <tr>
                <td><?php echo !empty($rw['entry_date']) ? date('d-m-y', strtotime($rw['entry_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)($rw['grade_name'] ?? '')); ?></td>
                <td><?php echo floatval($rw['size_mm'] ?? 0) > 0 ? number_format(floatval($rw['size_mm']), 2) : ''; ?></td>
                <td><?php echo htmlspecialchars($cons_lay); ?></td>
                <td><strong><?php echo htmlspecialchars((string)($rw['coil_no'] ?? '')); ?></strong><?php if (floatval($rw['coil_weight'] ?? 0) > 0) echo '<br><small>' . number_format(floatval($rw['coil_weight']), 1) . ' kg</small>'; ?></td>
                <td>
                    <?php echo htmlspecialchars((string)($rw['mc_name'] ?? '')); ?>
                    <?php if ($dec !== ''): ?><br><span class="<?php echo $is_dev ? 'badge-dev' : 'badge-fail'; ?>"><?php echo htmlspecialchars($dec); ?></span><?php endif; ?>
                </td>
                <td class="def-ok"><?php echo $d_burr ? '&#10003;' : ''; ?></td>
                <td class="def-ok"><?php echo $d_open ? '&#10003;' : ''; ?></td>
                <td class="def-ok"><?php echo $d_bend ? '&#10003;' : ''; ?></td>
                <td class="def-ok"><?php echo $d_knot ? '&#10003;' : ''; ?></td>
                <td class="def-ok"><?php echo $d_smooth ? '&#10003;' : ''; ?></td>
                <td class="def-ok"><?php echo $d_break ? '&#10003;' : ''; ?></td>
                <td style="text-align:left;font-size:8.6px;"><?php echo htmlspecialchars(trim((string)($rw['nc_reason'] ?: $rw['remarks'] ?: $rw['surface_check']))); ?></td>
                <td style="font-size:8.4px;"><?php echo htmlspecialchars($opr_disp); ?></td>
                <td></td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="note-box">
        <strong>नोट (Note):</strong> रिवाइंडिंग मशीन पर किसी भी प्रकार का खराब माल निकलता है तो रिवाइंडिंग ऑपरेटर द्वारा उसे इस फॉर्मेट में भरकर उसका सैंपल अपने पास रखना है व दिए गए व्यक्तियों के हस्ताक्षर करवाने हैं।
        (If any defective material is found on the rewinding machine, the operator must record it here, retain the defect sample, and obtain all listed signatures.)
    </div>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — Q.A. / PROD.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
