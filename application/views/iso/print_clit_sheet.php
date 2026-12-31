<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-MNT-CLIT-01';
$rev_no  = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$sel_month = !empty($month) && preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
$days_in_month = (int)date('t', strtotime($sel_month . '-01'));
$month_label = date('F Y', strtotime($sel_month . '-01'));

$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$sel_mc  = trim((string)($mc_name ?? ''));
$is_blank_mc = ($sel_mc === '__blank__');
$disp_mc = $is_blank_mc ? '' : ($sel_mc === 'ALL' ? 'ALL RUNNING MACHINES (SUMMARY)' : $sel_mc);
$sel_stage = '';
foreach ($mc_list as $m) {
    if ($disp_mc !== '' && strcasecmp(trim((string)$m['name']), $disp_mc) === 0) {
        $sel_stage = trim((string)($m['process_stage'] ?? ''));
        break;
    }
}
$sd_marks = (isset($sheet_data['marks']) && is_array($sheet_data['marks'])) ? $sheet_data['marks'] : array();
$sd_op    = (isset($sheet_data['op_init']) && is_array($sheet_data['op_init'])) ? $sheet_data['op_init'] : array();
$sd_sup   = (isset($sheet_data['sup_init']) && is_array($sheet_data['sup_init'])) ? $sheet_data['sup_init'] : array();
$sd_rem   = (isset($sheet_data['remarks_arr']) && is_array($sheet_data['remarks_arr'])) ? $sheet_data['remarks_arr'] : array();
$fmt_cell = function($st) {
    if ($st === 'OK')  return '<span style="color:#15803d;font-weight:900;font-size:10px;">&#10003;</span>';
    if ($st === 'NG')  return '<span style="color:#b91c1c;font-weight:900;font-size:10.5px;">&#10007;</span>';
    if ($st === 'OFF') return '<span style="color:#64748b;font-weight:700;">&mdash;</span>';
    return '';
};

$clit_items = array(
    // C - Cleaning
    array('C', 'Machine body, frame, bobbin cradle & floor cleaning (मशीन बॉडी व फर्श सफ़ाई)', 'Clean, no dust / wire scrap', 'Daily'),
    array('C', 'Die box, ceramic/carbide guides & wire path cleaning (डाई बॉक्स व गाइड सफ़ाई)', 'Free of zinc dust / burr', 'Daily'),
    array('C', 'Motor cooling fins, fan mesh & control panel exterior (मोटर फिन व पैनल सफ़ाई)', 'Clean, unobstructed airflow', 'Weekly'),
    array('C', 'Safety guard glass, door tracks & sensor lens cleaning (सेफ़्टी गार्ड व सेंसर)', 'Clear visibility & smooth slide', 'Daily'),
    // L - Lubrication
    array('L', 'Main gearbox oil level & oil condition check (गियरबॉक्स ऑयल लेवल जाँच)', 'Within sight-glass mark', 'Daily'),
    array('L', 'Cradle / rotor bearings & trunnion greasing (बियरिंग ग्रीसिंग)', 'Proper grease, no dry run', 'Weekly'),
    array('L', 'Take-up traverse screw, lead screw & guide rods oiling (ट्रैवर्स स्क्रू ऑयलिंग)', 'Smooth movement, light oil film', 'Daily'),
    array('L', 'Chain / drive & pneumatic FRL lubricator oil level (चेन व FRL ऑयल लेवल)', 'FRL oil > 50%, chain lubricated', 'Daily'),
    // I - Inspection
    array('I', 'Emergency stop button, safety door interlock & brake (इमरजेंसी स्टॉप व ब्रेक)', 'Immediate stop on trigger', 'Daily'),
    array('I', 'Abnormal noise, vibration or bearing/motor heating (शोर, वाइब्रेशन व हीटिंग)', 'Normal sound & temp (< 65°C)', 'Daily'),
    array('I', 'Wire tensioner, pay-off brake pads & pulley grooves (टेंशनर व पुली ग्रूव)', 'No groove cut / wire slip', 'Daily'),
    array('I', 'V-belts / timing belts tension, air pressure & oil leak (बेल्ट, एयर व लीकेज)', 'No crack, leak or belt slip', 'Weekly'),
    // T - Tightening
    array('T', 'Bobbin lock pins, pintles & spindle clamping nuts (बॉबिन लॉक पिन व नट)', 'Fully locked, zero play', 'Daily'),
    array('T', 'Die holder bolts, closing die clamp & capstan bolts (डाई होल्डर व कैपस्टन बोल्ट)', 'Tight & properly aligned', 'Daily'),
    array('T', 'Motor foundation bolts, gearbox base & guard bolts (फाउंडेशन व गार्ड बोल्ट)', 'No loose nut / bolt', 'Weekly'),
    array('T', 'Electrical terminal box cover, earthing & cable glands (अर्थिंग व केबल ग्लैंड)', 'Secure & intact', 'Weekly'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — CLIT Check Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 8.8px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar select, .toolbar input[type="month"] { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .zoom-box { display: inline-flex; align-items: center; gap: 4px; background: #1e293b; border: 1px solid #475569; border-radius: 5px; padding: 2px 5px; }
    .zoom-box button { background: #334155; padding: 2px 8px; font-size: 12px; line-height: 1.2; }
    .zoom-box span { min-width: 38px; text-align: center; font-weight: 700; font-size: 11px; color: #fb923c; }

    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 7mm 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 9px; }
    table.meta td { border: 1px solid #222; padding: 4px 7px; background: #f8fafc; }

    table.clit { width: 100%; border-collapse: collapse; font-size: 8.2px; }
    table.clit th, table.clit td { border: 1px solid #222; padding: 3px 2px; text-align: center; vertical-align: middle; }
    table.clit th { background: #e2e8f0; color: #0f172a; font-weight: 800; }
    table.clit td.left { text-align: left; padding: 3px 5px; }
    table.clit td.day-cell { width: 18px; height: 22px; }
    .tag-c { display: inline-block; padding: 1px 5px; border-radius: 3px; font-weight: 800; font-size: 8.5px; background: #dbeafe; color: #1d4ed8; border: 1px solid #93c5fd; }
    .tag-l { display: inline-block; padding: 1px 5px; border-radius: 3px; font-weight: 800; font-size: 8.5px; background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    .tag-i { display: inline-block; padding: 1px 5px; border-radius: 3px; font-weight: 800; font-size: 8.5px; background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .tag-t { display: inline-block; padding: 1px 5px; border-radius: 3px; font-weight: 800; font-size: 8.5px; background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }

    .abn-box { margin-top: 6px; border: 1px solid #222; padding: 4px 7px; font-size: 8.5px; min-height: 28px; }
    .sig-row { margin-top: auto; padding-top: 18px; display: flex; justify-content: space-between; font-size: 9.5px; font-weight: 700; }
    .sig-box { width: 23%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }

    @page { size: A4 landscape; margin: 4mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 200mm; padding: 2mm; zoom: 1 !important; transform: none !important; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — CLIT Check Sheet (Cleaning • Lubrication • Inspection • Tightening)</strong>
    <form method="get" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin:0;">
        <a href="<?php echo site_url('Iso/daily_shopfloor_entry?date=' . urlencode($sel_month === date('Y-m') ? date('Y-m-d') : ($sel_month . '-01'))); ?>" target="_blank" rel="noopener"
           style="background:#16a34a; color:#fff; text-decoration:none; border-radius:5px; padding:5px 11px; font-weight:800; font-size:11.5px;">
            &#9889; Date-Wise All-Machine Entry &#8599;
        </a>
        <select name="mc_name">
            <option value="ALL" <?php if (strcasecmp($sel_mc, 'ALL') === 0) echo 'selected'; ?>>-- All Machines (Combined) --</option>
            <option value="__blank__" <?php if ($sel_mc === '__blank__' || $sel_mc === '') echo 'selected'; ?>>-- Blank Machine (Handwrite) --</option>
            <?php foreach ($mc_list as $m): $mn = trim((string)$m['name']); ?>
                <option value="<?php echo htmlspecialchars($mn); ?>" <?php if (strcasecmp($sel_mc, $mn) === 0) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($mn); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="month" name="month" value="<?php echo htmlspecialchars($sel_month); ?>">
        <button type="submit">Apply</button>
        <div class="zoom-box" title="Screen Zoom (Print stays 100% A4)">
            <button type="button" onclick="chgClitZoom(-10)">&minus;</button>
            <span id="clit_zoom_val">100%</span>
            <button type="button" onclick="chgClitZoom(10)">+</button>
        </div>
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
                <div style="font-size:14px; font-weight:800; letter-spacing:0.4px;">CLIT CHECK SHEET (AUTONOMOUS MAINTENANCE)</div>
                <div style="font-size:8.8px; color:#334155; margin-top:2px;"><b>C</b>leaning (सफ़ाई) &bull; <b>L</b>ubrication (चिकनाई) &bull; <b>I</b>nspection (जाँच) &bull; <b>T</b>ightening (कसाव)</div>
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
            <td style="width:24%;"><strong>Machine No. / Name:</strong> <?php echo $disp_mc !== '' ? htmlspecialchars($disp_mc) : '_____________________'; ?></td>
            <td style="width:18%;"><strong>Section:</strong> <?php echo $sel_stage !== '' ? htmlspecialchars($sel_stage) : '_______________'; ?></td>
            <td style="width:16%;"><strong>Month:</strong> <?php echo htmlspecialchars($month_label); ?></td>
            <td style="width:20%;"><strong>Operator:</strong> _________________</td>
            <td style="width:22%; font-size:8.2px;"><strong>Legend:</strong> <b>&#10003;</b> = OK &nbsp;|&nbsp; <b>&#10007;</b> = Abnormal &nbsp;|&nbsp; <b>&mdash;</b> = Off/Holiday</td>
        </tr>
    </table>

    <table class="clit">
        <thead>
            <tr>
                <th style="width:20px;">#</th>
                <th style="width:26px;">CLIT</th>
                <th style="text-align:left; padding-left:5px;">Check Point / Activity (जाँच बिंदु)</th>
                <th style="width:118px;">Standard / Method</th>
                <th style="width:40px;">Freq.</th>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <th style="width:18px;"><?php echo $d; ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php $sr = 1; foreach ($clit_items as $it):
                $idx_num = $sr;
                $cat = $it[0];
                $cls = ($cat === 'C') ? 'tag-c' : (($cat === 'L') ? 'tag-l' : (($cat === 'I') ? 'tag-i' : 'tag-t'));
            ?>
            <tr>
                <td><strong><?php echo $sr++; ?></strong></td>
                <td><span class="<?php echo $cls; ?>"><?php echo $cat; ?></span></td>
                <td class="left"><?php echo htmlspecialchars($it[1]); ?></td>
                <td class="left" style="font-size:7.8px; color:#334155;"><?php echo htmlspecialchars($it[2]); ?></td>
                <td style="font-weight:700; font-size:7.6px;"><?php echo htmlspecialchars($it[3]); ?></td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <td class="day-cell"><?php echo $fmt_cell($sd_marks[$idx_num . '|' . $d] ?? ''); ?></td>
                <?php endfor; ?>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc; font-weight:700;">
                <td colspan="5" class="left"><strong>Operator Daily Initial (ऑपरेटर हस्ताक्षर)</strong></td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?><td class="day-cell" style="font-size:7px;"><?php echo htmlspecialchars($sd_op[(string)$d] ?? ''); ?></td><?php endfor; ?>
            </tr>
            <tr style="background:#f8fafc; font-weight:700;">
                <td colspan="5" class="left"><strong>Supervisor Verification Initial (सुपरवाइज़र जाँच)</strong></td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?><td class="day-cell" style="font-size:7px;"><?php echo htmlspecialchars($sd_sup[(string)$d] ?? ''); ?></td><?php endfor; ?>
            </tr>
        </tbody>
    </table>

    <div class="abn-box">
        <strong>Abnormality / Breakdown Remarks (अगर किसी दिन &#10007; हो तो कारण व एक्शन लिखें):</strong>
        <?php if (!empty($sd_rem)): ?>
            <span style="margin-left:6px; color:#0f172a; font-weight:600;"><?php echo htmlspecialchars(implode('  |  ', $sd_rem)); ?></span>
        <?php endif; ?>
    </div>

    <div class="sig-row">
        <div class="sig-box">OPERATOR SIGNATURE</div>
        <div class="sig-box">PRODUCTION SUPERVISOR</div>
        <div class="sig-box">MAINTENANCE INCHARGE</div>
        <div class="sig-box">APPROVED BY — QA / M.R.</div>
    </div>
</div>

<script>
var clitZoom = 100;
function chgClitZoom(delta) {
    clitZoom = Math.min(180, Math.max(60, clitZoom + delta));
    var pg = document.querySelector('.page');
    if (pg) pg.style.zoom = (clitZoom / 100).toFixed(2);
    var lbl = document.getElementById('clit_zoom_val');
    if (lbl) lbl.textContent = clitZoom + '%';
}
</script>
</body>
</html>
