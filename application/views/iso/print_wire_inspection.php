<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-WI-02';
$rev_no = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — WI: Wire Inspection & Testing'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 11.5px; line-height: 1.5; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm 14mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.hdr td { border: 1.5px solid #0f172a; padding: 6px 8px; vertical-align: middle; }
    h2 { text-align: center; text-decoration: underline; margin: 6px 0 12px; font-size: 15px; }
    h3 { margin: 12px 0 4px; font-size: 12.5px; color: #0f172a; }
    table.tbl { width: 100%; border-collapse: collapse; margin: 6px 0 8px; font-size: 11px; }
    table.tbl th, table.tbl td { border: 1px solid #0f172a; padding: 6px 8px; text-align: center; }
    table.tbl th { background: #e2e8f0; }
    .sig-row { margin-top: 38px; display: flex; justify-content: space-between; font-weight: 800; font-size: 11px; }
    @page { size: A4 portrait; margin: 8mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 4mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Work Instruction: Wire Inspection &amp; Testing</strong>
    <div><button type="button" onclick="window.print()">&#128424; Print A4</button><button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button></div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;"><div style="display:flex;align-items:center;gap:8px;"><?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:70px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?><div style="font-weight:900;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div></div></td>
            <td style="width:42%;text-align:center;font-weight:900;font-size:14px;">WORK INSTRUCTION<br><small style="font-weight:600;">कार्य निर्देश</small></td>
            <td style="width:30%;font-size:9.8px;"><strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?></td>
        </tr>
    </table>
    <h2>WIRE INSPECTION &amp; TESTING (वायर निरीक्षण एवं परीक्षण)</h2>
    <h3>1. Scope (दायरा)</h3>
    <p>आए हुए सभी कंसाइनमेंट्स के वायर की <strong>Physical Properties (GI &amp; SS Wire)</strong> और <strong>Zinc Coating (GI Wire)</strong> की जांच करना।</p>
    <h3>2. Responsibility (जिम्मेदारी)</h3>
    <ol><li>Testing / QC In-Charge</li><li>Production In-Charge</li></ol>
    <h3>3. Sample Testing Plan (सैंपल टेस्टिंग प्लान)</h3>
    <table class="tbl">
        <thead><tr><th>Receipt Wire Coil / Spools</th><th>No. of Samples for Testing</th><th>No. of Samples for Zinc Coating</th><th>Acceptance Criteria (Both)</th></tr></thead>
        <tbody>
            <tr><td>01 – 20</td><td>5</td><td>5</td><td>0</td></tr>
            <tr><td>21 – 50</td><td>8</td><td>8</td><td>1</td></tr>
            <tr><td>51 – 100</td><td>12</td><td>12</td><td>2</td></tr>
            <tr><td>100 &amp; above</td><td>15</td><td>15</td><td>3</td></tr>
        </tbody>
    </table>
    <p><em>यदि Acceptance Criteria पूरा न हो तो 100% कॉइल्स/स्पूल्स की जांच करें और कम से कम 90% OK सुनिश्चित करें।</em></p>
    <h3>4. Procedure (कार्यविधि)</h3>
    <ol>
        <li>Sample Testing Plan के अनुसार UTM मशीन पर Breaking Load और Tensile Strength की जांच करें।</li>
        <li>GI वायर के मैटेरियल पर Sample Testing Plan के अनुसार Zinc Coating की जांच करें।</li>
        <li>B.L., T.S. और Zinc Coating परिणामों को <strong>Raw Material Test Record (`MCI-QMS-QCF-01`)</strong> में रिकॉर्ड करें।</li>
        <li>परिणामों की तुलना <strong>Chemical Spec (`MCI-QMS-RMS-01`)</strong> और <strong>Physical Spec (`MCI-QMS-RMS-02`)</strong> से करें।</li>
        <li>N.C. आने पर <strong>Raw Material N.C. Record (`MCI-QMS-NCR-01`)</strong> में दर्ज करें, Production In-Charge को सूचित करें और लॉट को सप्लायर को वापस भेजें।</li>
    </ol>
    <h3>5. Instruments (उपकरण)</h3>
    <ol><li>Micrometer (Calibrated)</li><li>Ultimate Tensile Testing Machine (UTM)</li></ol>
    <h3>6. Records (अभिलेख)</h3>
    <ol><li>Raw Material Test Record — <strong>MCI-QMS-QCF-01</strong></li><li>Raw Material N.C. Record — <strong>MCI-QMS-NCR-01</strong></li></ol>
    <div class="sig-row">
        <div>Prepared By: Prod. / QC In-Charge</div>
        <div>Approved By: M.R. / Admin</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
