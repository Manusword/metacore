<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QC-SPT-04';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_dt  = trim((string)($test_date ?? date('Y-m-d')));
$sel_sh  = trim((string)($shift ?? ''));
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Spool QC Testing Entry Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 9.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar form { display: flex; align-items: center; gap: 7px; margin: 0; flex-wrap: wrap; }
    .toolbar input[type="date"], .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 13px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 8mm 9mm 9mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #1e293b; padding: 5px 8px; vertical-align: middle; }
    .meta-grid {
        display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px 10px;
        border: 1px solid #334155; background: #f8fafc; padding: 6px 9px; margin-bottom: 6px;
        font-size: 9.6px; font-weight: 700;
    }
    .meta-grid .mfield { display: flex; align-items: center; gap: 4px; white-space: nowrap; }
    .meta-grid .line { flex: 1; border-bottom: 1px dotted #475569; height: 12px; min-width: 60px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.6px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 3px 3px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; line-height: 1.22; font-size: 8.3px; }
    table.tbl tbody tr td { height: 27px; }
    table.tbl tbody tr:nth-child(even) td { background: #fcfcfd; }
    .res-cell { font-size: 7.8px; color: #475569; white-space: nowrap; }
    .note-box { margin-top: 6px; border: 1px solid #cbd5e1; background: #fffbeb; padding: 4px 8px; font-size: 8.8px; line-height: 1.35; color: #334155; }
    .sig-row { margin-top: auto; padding-top: 22px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; color: #0f172a; }
    .sig-box { width: 28%; border-top: 1px solid #334155; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 202mm; padding: 3mm 4mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Spool QC Testing Entry Sheet (Printable Form)</strong>
    <form method="get" action="">
        <label style="font-size:11px;color:#cbd5e1;">Test Date:</label>
        <input type="date" name="test_date" value="<?php echo htmlspecialchars($sel_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">Shift:</label>
        <select name="shift" onchange="this.form.submit()">
            <option value="" <?php if ($sel_sh === '') echo 'selected'; ?>>All / Blank</option>
            <option value="A" <?php if ($sel_sh === 'A') echo 'selected'; ?>>Shift A</option>
            <option value="B" <?php if ($sel_sh === 'B') echo 'selected'; ?>>Shift B</option>
        </select>
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;border-radius:5px;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.6px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:49%;text-align:center;">
                <div style="font-size:15px;font-weight:800;letter-spacing:0.3px;">SPOOL QC TESTING ENTRY SHEET</div>
                <div style="font-size:9px;color:#475569;">स्पूल / कॉइल गुणवत्ता जाँच प्रपत्र (ERP Entry: Qc/long_test_add)</div>
            </td>
            <td style="width:24%;font-size:8.8px;line-height:1.4;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="meta-grid">
        <div class="mfield">Test Date: <strong><?php echo $sel_dt !== '' ? date('d-m-Y', strtotime($sel_dt)) : '________'; ?></strong></div>
        <div class="mfield">Shift: <?php echo $sel_sh !== '' ? ('<strong>' . htmlspecialchars($sel_sh) . '</strong>') : '&#9744; A &nbsp; &#9744; B'; ?></div>
        <div class="mfield">M/C No.: <span class="line"></span></div>
        <div class="mfield">Batch / Lot No.: <span class="line"></span></div>
        <div class="mfield">Size (mm): <span class="line"></span></div>
        <div class="mfield">Grade (SS/GI): <span class="line"></span></div>
        <div class="mfield">Constr.: <span class="line"></span></div>
        <div class="mfield">QC Inspector: <span class="line"></span></div>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:3%;">#</th>
                <th style="width:9.5%;">Spool /<br>Coil No.</th>
                <th style="width:6%;">Weight<br>(Kg)</th>
                <th style="width:6.5%;">Length<br>(Mtr)</th>
                <th style="width:4.5%;">Joints<br>(Nos.)</th>
                <th style="width:7%;">Finish Size<br>(mm)</th>
                <th style="width:6.5%;">Lay Len.<br>(mm)</th>
                <th style="width:8%;">Break Load<br>(Kg / kN)</th>
                <th style="width:7%;">UTS /<br>Elong.</th>
                <th style="width:7%;">Torsion /<br>Bend</th>
                <th style="width:7.5%;">Zinc /<br>Surface</th>
                <th style="width:12%;">Decision<br>(निर्णय)</th>
                <th style="width:15.5%;">NC Reason / Remarks<br>(कमी / टिप्पणी)</th>
            </tr>
        </thead>
        <tbody>
        <?php for ($k = 1; $k <= 16; $k++): ?>
            <tr>
                <td><?php echo $k; ?></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="res-cell">&#9744; Pass &nbsp; &#9744; Dev &nbsp; &#9744; Fail</td>
                <td></td>
            </tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="note-box">
        <strong>निर्देश (Instructions):</strong> QC इंस्पेक्टर प्रत्येक टेस्ट किए गए स्पूल/कॉइल की माप व निर्णय (Pass / Dev / Fail) इसमें साफ-साफ लिखें। Fail या Deviation स्पूल का कारण <em>NC Reason</em> कॉलम में अवश्य लिखें और यह शीट ERP में एंट्री (<code>Qc/long_test_add</code>) के लिए QC ऑफिस में जमा करें।
    </div>

    <div class="sig-row">
        <div class="sig-box">QC INSPECTOR SIGNATURE<br><small style="font-weight:500;color:#64748b;">QC इंस्पेक्टर हस्ताक्षर</small></div>
        <div class="sig-box">QA HEAD / VERIFIED BY<br><small style="font-weight:500;color:#64748b;">सत्यापन (QA प्रमुख)</small></div>
        <div class="sig-box">ERP ENTERED BY &amp; DATE<br><small style="font-weight:500;color:#64748b;">ERP एंट्री कर्ता एवं दिनांक</small></div>
    </div>
</div>
</body>
</html>
