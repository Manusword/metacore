<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QC-SPT-04';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_dt  = trim((string)($test_date ?? date('Y-m-d')));
$sel_sh  = trim((string)($shift ?? ''));
$row_cnt = intval($this->input->get('rows'));
if ($row_cnt < 10 || $row_cnt > 40) $row_cnt = 26;
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Daily Spool QC Log (Paper-Saver)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 8.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 7px 14px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar form { display: flex; align-items: center; gap: 6px; margin: 0; flex-wrap: wrap; }
    .toolbar input[type="date"], .toolbar select { padding: 3px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11px; }
    .page {
        width: 297mm; height: 210mm; margin: 8px auto; background: #fff;
        padding: 4.5mm 5.5mm 4.5mm; box-shadow: 0 4px 16px rgba(0,0,0,0.22);
        display: flex; flex-direction: column; overflow: hidden;
    }
    .hdr { display: flex; align-items: center; justify-content: space-between; border: 1px solid #1e293b; padding: 3px 7px; margin-bottom: 3px; gap: 10px; }
    .hdr-left { display: flex; align-items: center; gap: 7px; }
    .hdr-mid { text-align: center; flex: 1; }
    .hdr-mid h1 { margin: 0; font-size: 12.5px; font-weight: 800; letter-spacing: 0.3px; }
    .hdr-mid div { font-size: 7.8px; color: #475569; }
    .hdr-right { font-size: 7.8px; line-height: 1.3; text-align: right; white-space: nowrap; }
    .meta-bar {
        display: flex; justify-content: space-between; align-items: center; gap: 10px;
        border: 1px solid #334155; background: #f8fafc; padding: 3px 8px; margin-bottom: 3px;
        font-size: 8.6px; font-weight: 700;
    }
    .meta-bar .ln { display: inline-block; min-width: 95px; border-bottom: 1px dotted #475569; height: 10px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 7.8px; flex: 1; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 1px 2px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; line-height: 1.12; font-size: 7.4px; height: 22px; }
    table.tbl tbody tr td { height: 19px; }
    table.tbl tbody tr:nth-child(even) td { background: #f8fafc; }
    .pdf-cell { font-size: 7px; color: #64748b; letter-spacing: 0.4px; font-weight: 700; white-space: nowrap; }
    .ftr { margin-top: 4px; display: flex; justify-content: space-between; align-items: flex-end; font-size: 8.4px; font-weight: 700; color: #0f172a; gap: 12px; }
    .ftr-note { font-weight: 500; font-size: 7.4px; color: #475569; flex: 1.5; }
    .sig-box { width: 19%; border-top: 1px solid #334155; padding-top: 2px; text-align: center; }
    @page { size: A4 landscape; margin: 2.5mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 292mm; height: 204mm; padding: 1mm 1.5mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Paper-Saver Spool QC Sheet (All M/C &amp; Sizes on 1 Page · <?php echo $row_cnt; ?> Rows)</strong>
    <form method="get" action="">
        <label style="font-size:11px;color:#cbd5e1;">Date:</label>
        <input type="date" name="test_date" value="<?php echo htmlspecialchars($sel_dt); ?>">
        <select name="shift" onchange="this.form.submit()">
            <option value="" <?php if ($sel_sh === '') echo 'selected'; ?>>Shift: A / B</option>
            <option value="A" <?php if ($sel_sh === 'A') echo 'selected'; ?>>Shift A</option>
            <option value="B" <?php if ($sel_sh === 'B') echo 'selected'; ?>>Shift B</option>
        </select>
        <select name="rows" onchange="this.form.submit()" title="Rows per page">
            <option value="22" <?php if ($row_cnt === 22) echo 'selected'; ?>>22 Rows (Big Writing)</option>
            <option value="26" <?php if ($row_cnt === 26) echo 'selected'; ?>>26 Rows (Standard)</option>
            <option value="30" <?php if ($row_cnt === 30) echo 'selected'; ?>>30 Rows (Max Saver)</option>
        </select>
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 (1 Page)</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <div class="hdr">
        <div class="hdr-left">
            <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:28px;max-width:52px;object-fit:contain;border-radius:4px;" onerror="this.style.display='none'"><?php endif; ?>
            <strong style="font-size:9.8px;"><?php echo htmlspecialchars($comp_name); ?></strong>
        </div>
        <div class="hdr-mid">
            <h1>DAILY SPOOL QC TESTING LOG (ALL MACHINES &amp; SIZES)</h1>
            <div>1-Page Compact Sheet — Direct ERP Entry: <code>Qc/long_test_add</code> &bull; Mark <strong>P</strong>=Pass, <strong>D</strong>=Deviation, <strong>F</strong>=Fail</div>
        </div>
        <div class="hdr-right">
            <strong>Doc:</strong> <?php echo htmlspecialchars($doc_no); ?> | <strong>Rev:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
            <strong>Eff:</strong> <?php echo htmlspecialchars($eff_dt); ?>
        </div>
    </div>

    <div class="meta-bar">
        <div>Date: <strong><?php echo $sel_dt !== '' ? date('d-m-Y', strtotime($sel_dt)) : '________'; ?></strong></div>
        <div>Shift: <?php echo $sel_sh !== '' ? ('<strong>' . htmlspecialchars($sel_sh) . '</strong>') : '&#9744; A &nbsp; &#9744; B'; ?></div>
        <div>QC Inspector: <span class="ln"></span></div>
        <div>Sheet No.: <span class="ln" style="min-width:45px;"></span></div>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:2.3%;">#</th>
                <th style="width:6.2%;">M/C<br>No.</th>
                <th style="width:7.5%;">Spool /<br>Lot No.</th>
                <th style="width:8%;">Size &amp;<br>Cons.</th>
                <th style="width:5.2%;">Grade<br>SS/GI</th>
                <th style="width:4.8%;">Wt.<br>(Kg)</th>
                <th style="width:5.2%;">Len.<br>(Mtr)</th>
                <th style="width:3.2%;">Jnt</th>
                <th style="width:5.2%;">Fin.<br>Dia</th>
                <th style="width:4.6%;">Lay<br>mm</th>
                <th style="width:6.2%;">Break<br>Load</th>
                <th style="width:5.5%;">UTS /<br>Elong</th>
                <th style="width:5.2%;">Tor /<br>Bend</th>
                <th style="width:5.8%;">Zinc /<br>Surf</th>
                <th style="width:5.6%;">Result<br>(P/D/F)</th>
                <th style="width:19.5%;">NC Reason / Remarks (ERP Note)</th>
            </tr>
        </thead>
        <tbody>
        <?php for ($k = 1; $k <= $row_cnt; $k++): ?>
            <tr>
                <td style="color:#64748b;font-weight:700;"><?php echo $k; ?></td>
                <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                <td></td><td></td><td></td><td></td><td></td><td></td>
                <td class="pdf-cell">P &nbsp; D &nbsp; F</td>
                <td></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="ftr">
        <div class="ftr-note"><strong>Note:</strong> Ek hi page par sabhi machines &amp; sizes likhein (circle P / D / F). Both side print karke 1 paper me <strong><?php echo $row_cnt * 2; ?> spools</strong> record ho jayenge!</div>
        <div class="sig-box">QC Inspector Sign.</div>
        <div class="sig-box">QA Head / Verified</div>
        <div class="sig-box">ERP Entry By &amp; Date</div>
    </div>
</div>
</body>
</html>
