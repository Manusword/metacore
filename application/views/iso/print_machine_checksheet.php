<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-MC-04';
$rev_no = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_mo = $month ?? date('Y-m');
$mcs    = isset($machines) && is_array($machines) ? $machines : array();
$sel_mc = trim((string)($mc_name ?? '__blank__'));
$pages  = (isset($sheet_pages) && is_array($sheet_pages) && !empty($sheet_pages))
    ? $sheet_pages
    : array(array('mc_name' => '', 'process_stage' => '', 'data' => array()));

$fmt_cell = function($st) {
    if ($st === 'OK')  return '<span style="color:#15803d;font-weight:900;font-size:9.8px;">&#10003;</span>';
    if ($st === 'NG')  return '<span style="color:#b91c1c;font-weight:900;font-size:10px;">&#10007;</span>';
    if ($st === 'OFF') return '<span style="color:#64748b;font-weight:700;">&mdash;</span>';
    return '';
};
$pts_list = (isset($active_points) && is_array($active_points) && !empty($active_points)) ? $active_points : array();
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Machine Daily Check Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 8.8px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar input, .toolbar select { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 7mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); page-break-after: always; }
    .page:last-of-type { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; }
    table.hdr td { border: 1.5px solid #0f172a; padding: 4px 8px; vertical-align: middle; }
    .meta { display: flex; justify-content: space-between; border: 1.5px solid #0f172a; border-top: none; padding: 4px 10px; font-weight: 800; font-size: 10px; background: #f8fafc; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.1px; }
    table.tbl th, table.tbl td { border: 1px solid #0f172a; padding: 3px 2px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; text-align: center; font-weight: 800; }
    .day { width: 2.08%; text-align: center; height: 22px; }
    .note { border: 1.5px solid #0f172a; border-top: none; padding: 5px 8px; font-size: 9px; background: #fffbeb; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 1mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Machine Daily Check Sheet (<?php echo count($pages) > 1 ? (count($pages) . ' Machine Sheets') : 'Shift A & B'; ?>)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
        <a href="<?php echo site_url('Iso/daily_shopfloor_entry?date=' . urlencode($sel_mo === date('Y-m') ? date('Y-m-d') : ($sel_mo . '-01'))); ?>" target="_blank" rel="noopener"
           style="background:#16a34a; color:#fff; text-decoration:none; border-radius:5px; padding:5px 11px; font-weight:800; font-size:11.5px;">
            &#9889; Date-Wise All-Machine Entry &#8599;
        </a>
        <input type="month" name="month" value="<?php echo htmlspecialchars($sel_mo); ?>" onchange="this.form.submit()">
        <select name="mc_name" onchange="this.form.submit()">
            <option value="__blank__" <?php echo ($sel_mc === '__blank__' || $sel_mc === '') ? 'selected' : ''; ?>>-- Blank Sheet (Handwrite) --</option>
            <option value="ALL" <?php echo (strcasecmp($sel_mc, 'ALL') === 0) ? 'selected' : ''; ?>>-- All Machines (<?php echo count($mcs); ?> Sheets) --</option>
            <?php foreach ($mcs as $mc): ?>
                <option value="<?php echo htmlspecialchars($mc['name']); ?>" <?php echo ($sel_mc === $mc['name']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($mc['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<?php foreach ($pages as $pg):
    $disp_mc  = trim((string)($pg['mc_name'] ?? ''));
    $p_stage  = trim((string)($pg['process_stage'] ?? ''));
    $p_data   = (isset($pg['data']) && is_array($pg['data'])) ? $pg['data'] : array();
    $sd_marks = (isset($p_data['marks']) && is_array($p_data['marks'])) ? $p_data['marks'] : array();
    $sd_op    = (isset($p_data['op_init']) && is_array($p_data['op_init'])) ? $p_data['op_init'] : array();
    $sd_sup   = (isset($p_data['sup_init']) && is_array($p_data['sup_init'])) ? $p_data['sup_init'] : array();
?>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="font-weight:900;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                </div>
            </td>
            <td style="width:46%;text-align:center;">
                <div style="font-size:15px;font-weight:900;">मशीन दैनिक चेक शीट / MACHINE DAILY CHECK SHEET</div>
            </td>
            <td style="width:26%;font-size:8.8px;line-height:1.4;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO. / DATE:</strong> <?php echo htmlspecialchars($rev_no . ' / ' . $eff_dt); ?>
            </td>
        </tr>
    </table>
    <div class="meta">
        <span>मशीन का नाम / Name : <?php echo htmlspecialchars($disp_mc !== '' ? $disp_mc : '________________'); ?></span>
        <span>सेक्शन / Section : <?php echo htmlspecialchars($p_stage !== '' ? $p_stage : '____________'); ?></span>
        <span>महीना / Month : <?php echo strtoupper(date('M Y', strtotime($sel_mo . '-01'))); ?></span>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:3%;">क्र.</th>
                <th style="width:29.5%;text-align:left;padding-left:5px;">पैरामीटर / Check Parameter</th>
                <th style="width:3%;">Shift</th>
                <?php for ($d = 1; $d <= 31; $d++): ?><th class="day"><?php echo $d; ?></th><?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php $sno = 1; foreach ($pts_list as $pt):
                $pidx  = intval($pt['item_idx']);
                $wtxt  = (string)($pt['work_text'] ?? ($pt['work'] ?? ''));
                $phurl = trim((string)($pt['photo_url'] ?? ''));
            ?>
            <tr>
                <td rowspan="2" style="text-align:center;font-weight:800;"><?php echo $sno++; ?></td>
                <td rowspan="2" style="padding-left:5px;font-weight:600;line-height:1.3;">
                    <div class="cp-work-wrap">
                        <?php if ($phurl !== ''): ?>
                            <img src="<?php echo htmlspecialchars($phurl); ?>" alt="Ref" class="cp-row-thumb" onclick="showCpPhotoZoom(this.src, <?php echo htmlspecialchars(json_encode($wtxt), ENT_QUOTES); ?>)">
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($wtxt); ?></span>
                    </div>
                </td>
                <td style="text-align:center;font-weight:800;background:#f8fafc;">A</td>
                <?php for ($d = 1; $d <= 31; $d++): ?><td class="day"><?php echo $fmt_cell($sd_marks[$pidx . '|A|' . $d] ?? ''); ?></td><?php endfor; ?>
            </tr>
            <tr>
                <td style="text-align:center;font-weight:800;background:#f1f5f9;">B</td>
                <?php for ($d = 1; $d <= 31; $d++): ?><td class="day"><?php echo $fmt_cell($sd_marks[$pidx . '|B|' . $d] ?? ''); ?></td><?php endfor; ?>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc;font-weight:800;"><td colspan="2" style="padding-left:5px;">ऑपरेटर हस्ताक्षर / Operator Sign</td><td style="text-align:center;">A</td><?php for ($d=1;$d<=31;$d++) echo '<td class="day" style="font-size:7px;">' . htmlspecialchars($sd_op['A|' . $d] ?? '') . '</td>'; ?></tr>
            <tr style="background:#f1f5f9;font-weight:800;"><td colspan="2" style="padding-left:5px;">ऑपरेटर हस्ताक्षर / Operator Sign</td><td style="text-align:center;">B</td><?php for ($d=1;$d<=31;$d++) echo '<td class="day" style="font-size:7px;">' . htmlspecialchars($sd_op['B|' . $d] ?? '') . '</td>'; ?></tr>
            <tr style="background:#f8fafc;font-weight:800;"><td colspan="2" style="padding-left:5px;">सुपरवाइजर हस्ताक्षर / Verified By</td><td style="text-align:center;">A</td><?php for ($d=1;$d<=31;$d++) echo '<td class="day" style="font-size:7px;">' . htmlspecialchars($sd_sup['A|' . $d] ?? '') . '</td>'; ?></tr>
            <tr style="background:#f1f5f9;font-weight:800;"><td colspan="2" style="padding-left:5px;">सुपरवाइजर हस्ताक्षर / Verified By</td><td style="text-align:center;">B</td><?php for ($d=1;$d<=31;$d++) echo '<td class="day" style="font-size:7px;">' . htmlspecialchars($sd_sup['B|' . $d] ?? '') . '</td>'; ?></tr>
        </tbody>
    </table>
    <div class="note">
        <strong>नोट:</strong> उपरोक्त किसी भी स्थिति के सही न मिलने पर तुरंत संपर्क करें और मशीन ठीक होने पर ही चलाएं —
        <strong>1. फोरमैन &nbsp;|&nbsp; 2. सुपरवाइजर &nbsp;|&nbsp; 3. इलेक्ट्रीशियन &nbsp;|&nbsp; 4. मेंटेनेंस</strong>
        &nbsp;&nbsp;(Mark: <strong>✓ OK</strong>, <strong>✗ Not OK</strong>, <strong>— Off</strong>)
    </div>
</div>
<?php endforeach; ?>
<?php $this->load->view('iso/checksheet_points_modal', array('default_sheet_code' => $sheet_code ?? 'mc_check')); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
