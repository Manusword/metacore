<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-WR-02';
$rev_no  = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$sel_month     = (!empty($month) && preg_match('/^\d{4}-\d{2}$/', $month)) ? $month : date('Y-m');
$days_in_month = (int)date('t', strtotime($sel_month . '-01'));
$month_label   = date('F Y', strtotime($sel_month . '-01'));

$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$sel_mc  = trim((string)($mc_name ?? '__blank__'));
$pages   = (isset($sheet_pages) && is_array($sheet_pages) && !empty($sheet_pages))
    ? $sheet_pages
    : array(array('mc_name' => '', 'process_stage' => 'Rewinding / Packing', 'data' => array()));

$fmt_cell = function($st) {
    if ($st === 'OK')  return '<span style="color:#15803d;font-weight:900;font-size:10.5px;">&#10003;</span>';
    if ($st === 'NG')  return '<span style="color:#b91c1c;font-weight:900;font-size:11px;">&#10007;</span>';
    if ($st === 'OFF') return '<span style="color:#64748b;font-weight:700;">&mdash;</span>';
    return '';
};

$rw_items = array(
    array('Traverse Mechanism & Spool Layer Winding Smoothness (ट्रैवर्स मैकेनिज्म व स्पूल लेयर वाइंडिंग जाँच)', 'Smooth pitch, uniform layer winding', 'Daily'),
    array('Killing Plate / Preformer Rollers Alignment & Surface (किलिंग प्लेट व प्रीफ़ॉर्मर रोलर स्थिति)', 'No groove cut, proper wire killing', 'Daily'),
    array('Machine Bed Cleaning & 5S Scrap Wire Bin (मशीन की सफ़ाई व 5S स्क्रैप वायर बिन)', 'Clean machine & segregated scrap bin', 'Daily'),
    array('Killing Roll & Guide Rollers Greasing / Rotation (किलिंग रोल व गाइड रोलर ग्रीसिंग)', 'Proper grease, free smooth rotation', 'Daily'),
    array('Digital Length Counter & Micrometer Zero-Error Check (डिजिटल लेंथ काउंटर व माइक्रोमीटर ज़ीरो जाँच)', 'Zero reset verified before run', 'Daily'),
    array('Safety Guard, Tension Brake & Emergency Stop Switch (सेफ़्टी गार्ड, ब्रेक व इमरजेंसी स्टॉप जाँच)', 'Intact guard & instant brake stop', 'Daily'),
);
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Rewinding Machine Monthly Check Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 9.2px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar select, .toolbar input[type="month"] { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }

    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 8mm 9mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
        page-break-after: always;
    }
    .page:last-of-type { page-break-after: auto; }

    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1.5px solid #0f172a; padding: 5px 8px; vertical-align: middle; }

    table.meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 9.5px; }
    table.meta td { border: 1px solid #0f172a; padding: 4px 8px; background: #f8fafc; }

    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.6px; }
    table.tbl th, table.tbl td { border: 1px solid #0f172a; padding: 5px 2px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; }
    table.tbl td.left { text-align: left; padding: 5px 6px; }
    table.tbl td.day-cell { width: 18px; height: 28px; }

    .abn-box { margin-top: 8px; border: 1px solid #0f172a; padding: 6px 8px; font-size: 9px; min-height: 36px; background: #fffbeb; }
    .sig-row { margin-top: auto; padding-top: 22px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 800; }
    .sig-box { width: 23%; border-top: 1px solid #0f172a; padding-top: 4px; text-align: center; }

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
    <strong><?php echo htmlspecialchars($doc_no); ?> — Rewinding Machine Daily Check Sheet<?php echo count($pages) > 1 ? (' (' . count($pages) . ' Machine Sheets)') : ''; ?></strong>
    <form method="get" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap; margin:0;">
        <a href="<?php echo site_url('Iso/daily_shopfloor_entry?date=' . urlencode($sel_month === date('Y-m') ? date('Y-m-d') : ($sel_month . '-01'))); ?>" target="_blank" rel="noopener"
           style="background:#16a34a; color:#fff; text-decoration:none; border-radius:5px; padding:5px 11px; font-weight:800; font-size:11.5px;">
            &#9889; Date-Wise All-Machine Entry &#8599;
        </a>
        <input type="month" name="month" value="<?php echo htmlspecialchars($sel_month); ?>" onchange="this.form.submit()">
        <select name="mc_name" onchange="this.form.submit()">
            <option value="__blank__" <?php echo ($sel_mc === '__blank__' || $sel_mc === '') ? 'selected' : ''; ?>>-- Blank Sheet (Handwrite) --</option>
            <option value="ALL" <?php echo (strcasecmp($sel_mc, 'ALL') === 0) ? 'selected' : ''; ?>>-- All Rewinding / Spooling M/Cs (<?php echo count($mc_list); ?>) --</option>
            <?php foreach ($mc_list as $m): $mn = trim((string)$m['name']); ?>
                <option value="<?php echo htmlspecialchars($mn); ?>" <?php echo (strcasecmp($sel_mc, $mn) === 0) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($mn); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<?php foreach ($pages as $pg):
    $disp_mc   = trim((string)($pg['mc_name'] ?? ''));
    $sel_stage = trim((string)($pg['process_stage'] ?? ''));
    $p_data    = (isset($pg['data']) && is_array($pg['data'])) ? $pg['data'] : array();
    $sd_marks  = (isset($p_data['marks']) && is_array($p_data['marks'])) ? $p_data['marks'] : array();
    $sd_op     = (isset($p_data['op_init']) && is_array($p_data['op_init'])) ? $p_data['op_init'] : array();
    $sd_sup    = (isset($p_data['sup_init']) && is_array($p_data['sup_init'])) ? $p_data['sup_init'] : array();
    $sd_rem    = (isset($p_data['remarks_arr']) && is_array($p_data['remarks_arr'])) ? $p_data['remarks_arr'] : array();
?>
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
                <div style="font-size:14.5px; font-weight:900; letter-spacing:0.4px;">REWINDING MACHINE DAILY CHECK SHEET</div>
                <div style="font-size:9px; color:#334155; margin-top:2px;">रिवाइंडिंग मशीन दैनिक चेक शीट (Traverse &bull; Killing Plate &bull; Cleaning &bull; Greasing &bull; Safety)</div>
            </td>
            <td style="width:24%; font-size:9px; line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td style="width:25%;"><strong>Machine No. / Name:</strong> <?php echo $disp_mc !== '' ? htmlspecialchars($disp_mc) : '_____________________'; ?></td>
            <td style="width:19%;"><strong>Section:</strong> <?php echo $sel_stage !== '' ? htmlspecialchars($sel_stage) : 'Rewinding / Packing'; ?></td>
            <td style="width:16%;"><strong>Month:</strong> <?php echo htmlspecialchars(strtoupper($month_label)); ?></td>
            <td style="width:18%;"><strong>Operator:</strong> _______________</td>
            <td style="width:22%; font-size:8.4px;"><strong>Legend:</strong> <b>&#10003;</b> = OK &nbsp;|&nbsp; <b>&#10007;</b> = Not OK &nbsp;|&nbsp; <b>&mdash;</b> = Off/Holiday</td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:24px;">S.No.</th>
                <th style="text-align:left; padding-left:6px;">Work / Check Point (जाँच बिंदु)</th>
                <th style="width:130px;">Standard / Method</th>
                <th style="width:42px;">Freq.</th>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <th style="width:18px;"><?php echo $d; ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php $sr = 1; foreach ($rw_items as $it): $idx_num = $sr; ?>
            <tr>
                <td><strong><?php echo $sr++; ?></strong></td>
                <td class="left" style="font-weight:600;"><?php echo htmlspecialchars($it[0]); ?></td>
                <td class="left" style="font-size:8px; color:#334155;"><?php echo htmlspecialchars($it[1]); ?></td>
                <td style="font-weight:700; font-size:7.8px;"><?php echo htmlspecialchars($it[2]); ?></td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <td class="day-cell"><?php echo $fmt_cell($sd_marks[$idx_num . '|' . $d] ?? ''); ?></td>
                <?php endfor; ?>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc; font-weight:800;">
                <td colspan="4" class="left">Operator Daily Initial (ऑपरेटर हस्ताक्षर)</td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <td class="day-cell" style="font-size:7.2px;"><?php echo htmlspecialchars($sd_op[(string)$d] ?? ''); ?></td>
                <?php endfor; ?>
            </tr>
            <tr style="background:#f1f5f9; font-weight:800;">
                <td colspan="4" class="left">Supervisor Verification Initial (सुपरवाइज़र जाँच)</td>
                <?php for ($d = 1; $d <= $days_in_month; $d++): ?>
                    <td class="day-cell" style="font-size:7.2px;"><?php echo htmlspecialchars($sd_sup[(string)$d] ?? ''); ?></td>
                <?php endfor; ?>
            </tr>
        </tbody>
    </table>

    <div class="abn-box">
        <strong>Abnormality / Adjustment Remarks (अगर किसी दिन &#10007; Not OK हो तो कारण व एक्शन लिखें):</strong>
        <?php if (!empty($sd_rem)): ?>
            <span style="margin-left:6px; color:#0f172a; font-weight:600;"><?php echo htmlspecialchars(implode('  |  ', $sd_rem)); ?></span>
        <?php endif; ?>
    </div>

    <div class="sig-row">
        <div class="sig-box">OPERATOR SIGNATURE</div>
        <div class="sig-box">PRODUCTION SUPERVISOR</div>
        <div class="sig-box">PREPARED BY — M.R. / QMR</div>
        <div class="sig-box">APPROVED BY — M.D.</div>
    </div>
</div>
<?php endforeach; ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
