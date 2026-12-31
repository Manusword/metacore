<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-LAC-01';
$rev_no = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_mo = $month ?? date('Y-m');
$mcs    = isset($machines) && is_array($machines) ? $machines : array();
$sel_mc = trim((string)($mc_name ?? '__blank__'));
$pages  = (isset($sheet_pages) && is_array($sheet_pages) && !empty($sheet_pages))
    ? $sheet_pages
    : array(array('mc_name' => '', 'process_stage' => '', 'data' => array()));

$fmt_cell = function($st) {
    if ($st === 'OK')  return '<span style="color:#15803d;font-weight:900;font-size:11px;">&#10003;</span>';
    if ($st === 'NG')  return '<span style="color:#b91c1c;font-weight:900;font-size:11px;">&#10007;</span>';
    if ($st === 'OFF') return '<span style="color:#64748b;font-weight:700;">&mdash;</span>';
    return '';
};
$points = array(
    'कार्य करने की विधि मशीन पर है? (Work instruction available at machine?)',
    'ऑपरेटर कार्यविधि अनुसार कार्य करता है? (Operator follows work instruction?)',
    'चेक शीट मशीन पर उपलब्ध है? (Check sheet available on machine?)',
    'ऑपरेटर चेक शीट में दिए गए कार्य करता है? (Operator fills & follows check sheet?)',
    'आवश्यकतानुसार बिन्स कार्य स्थल पर उपलब्ध हैं? (Required bins available at workstation?)',
    'ऑपरेटर द्वारा बिन्स का इस्तेमाल किया जाता है? (Operator uses bins properly?)',
    'ऑपरेटर द्वारा व्यक्तिगत सुरक्षा उपकरणों (PPE) का इस्तेमाल होता है? (Operator wears PPE?)',
    'मशीनों पर जरूरत के अनुसार पैरामीटर सेट किया जाता है? (Machine parameters set as required?)',
    'ऑपरेटर द्वारा मशीनों की सफाई की जाती है? (Operator keeps machine clean?)',
    'ऑपरेटर द्वारा मशीनों पर लगी शीटों को फॉलो किया जाता है? (Operator follows displayed sheets?)',
);
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Daily Line Audit Check Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 9.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar input, .toolbar select { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); page-break-after: always; }
    .page:last-of-type { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; }
    table.hdr td { border: 1.5px solid #0f172a; padding: 5px 8px; vertical-align: middle; }
    .meta { display: flex; justify-content: space-between; border: 1.5px solid #0f172a; border-top: none; padding: 5px 10px; font-weight: 800; font-size: 10.5px; background: #f8fafc; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.8px; }
    table.tbl th, table.tbl td { border: 1px solid #0f172a; padding: 5px 2px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; text-align: center; font-weight: 800; }
    .day { width: 2.15%; text-align: center; height: 30px; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Daily Line Audit Check Sheet<?php echo count($pages) > 1 ? (' (' . count($pages) . ' Machine Sheets)') : ''; ?></strong>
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
    $sd_sup   = (isset($p_data['sup_init']) && is_array($p_data['sup_init'])) ? $p_data['sup_init'] : array();
    $sd_rem   = (isset($p_data['remarks_arr']) && is_array($p_data['remarks_arr'])) ? $p_data['remarks_arr'] : array();
?>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:26%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:40px;max-width:70px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="font-weight:900;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                </div>
            </td>
            <td style="width:50%;text-align:center;">
                <div style="font-size:16px;font-weight:900;">DAILY LINE AUDIT CHECK SHEET</div>
                <div style="font-size:9.5px;color:#475569;">दैनिक लाइन ऑडिट चेक शीट (5S • SOP • Safety • Parameters)</div>
            </td>
            <td style="width:24%;font-size:9.2px;line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>
    <div class="meta">
        <span>MONTH : <?php echo strtoupper(date('M Y', strtotime($sel_mo . '-01'))); ?></span>
        <span>SECTION : <?php echo htmlspecialchars($p_stage !== '' ? $p_stage : '______________________'); ?></span>
        <span>M/C NO. : <?php echo htmlspecialchars($disp_mc !== '' ? $disp_mc : '________________'); ?></span>
        <span>AUDITOR : ______________________</span>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:3.5%;">S.No.</th>
                <th style="width:29.8%;text-align:left;padding-left:6px;">Parameter / जांच बिंदु</th>
                <?php for ($d = 1; $d <= 31; $d++): ?><th class="day"><?php echo $d; ?></th><?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($points as $i => $pt): $pidx = $i + 1; ?>
            <tr>
                <td style="text-align:center;font-weight:800;"><?php echo $pidx; ?></td>
                <td style="padding-left:6px;font-weight:600;"><?php echo htmlspecialchars($pt); ?></td>
                <?php for ($d = 1; $d <= 31; $d++): ?><td class="day"><?php echo $fmt_cell($sd_marks[$pidx . '|' . $d] ?? ''); ?></td><?php endfor; ?>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc;font-weight:800;">
                <td colspan="2" style="padding-left:6px;height:28px;">Supervisor Sign.</td>
                <?php for ($d = 1; $d <= 31; $d++): ?><td class="day" style="font-size:7.5px;"><?php echo htmlspecialchars($sd_sup[(string)$d] ?? ''); ?></td><?php endfor; ?>
            </tr>
            <tr>
                <td colspan="2" style="padding-left:6px;height:54px;vertical-align:top;font-weight:800;">Remarks :</td>
                <td colspan="31" style="text-align:left; padding:5px 8px; vertical-align:top; font-weight:600;">
                    <?php echo !empty($sd_rem) ? htmlspecialchars(implode('  |  ', $sd_rem)) : ''; ?>
                </td>
            </tr>
        </tbody>
    </table>
    <div style="margin-top:8px;font-size:9px;color:#475569;display:flex;justify-content:space-between;">
        <span>Legend: <strong>✓ = OK</strong> &nbsp;|&nbsp; <strong>✗ = Not OK</strong> &nbsp;|&nbsp; <strong>— = Machine Off / Holiday</strong></span>
        <span>Note: Highlight any repeated '✗' in Monthly MRM / 5S Review.</span>
    </div>
</div>
<?php endforeach; ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
