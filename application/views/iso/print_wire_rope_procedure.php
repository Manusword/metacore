<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-WI-06';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$steps = array(
    array('4.1', 'Plan wire rope manufacturing as per orders received from Marketing (Verbal / WhatsApp / Email).', 'मार्केटिंग टीम से प्राप्त ऑर्डर (Verbal/WhatsApp/Email) के अनुसार वायर रोप बनाने की प्लानिंग करना।'),
    array('4.2', 'Prepare Customer Order Wise Wire Planning (MCI-PUR-PLN-01) and send RM requirement to Purchase.', 'Customer Order के अनुसार प्लानिंग कर Purchase टीम को Wire Planning (MCI-PUR-PLN-01) द्वारा RM Requirement भेजना।'),
    array('4.3', 'Perform incoming QC testing upon receipt of raw wire.', 'वायर प्राप्त होने पर वायर की टेस्टिंग (MCI-QMS-FRM-08 / QCF-01) करना।'),
    array('4.4', 'Prepare separate bobbins/spools according to wire sizes and issue to production machines.', 'वायर की अलग-अलग साइज के अनुसार बॉबिन/स्पूल तैयार कर मशीन पर भेजना।'),
    array('4.5', 'Write program in Rope Machine Wise Planning Sheet (MCI-PROD-PLN-01) and hand over to Rope Incharge.', 'Rope Machine Wise Planning Sheet (MCI-PROD-PLN-01) में प्रोग्राम लिखकर रोप इंचार्ज को देना।'),
    array('4.6', 'Set machines according to Machine Setting Parameters & Gear Charts (165 / 250 Dia).', 'दिए गए प्रोग्राम के अनुसार मशीनों को सेटिंग पैरामीटर व गियर चार्ट से मिलान करते हुए चलाना।'),
    array('4.7', 'Fill Set-Up Approval Form (MCI-PROD-SUA-03) after machine setting and get Quality approval.', 'मशीन की सेटिंग होने के बाद Set-Up Approval Form (MCI-PROD-SUA-03) भरकर क्वालिटी टीम से पास कराना।'),
    array('4.8', 'Monitor running material periodically against standards. If suspect material is found, hold it in N.C. Area.', 'प्रत्येक शिफ्ट में इन-प्रोसेस जाँच करें; संदेहास्पद माल मिलने पर उसे रोककर N.C. Stock Area में रखें।'),
    array('4.9', 'After completion, inspect finished Core/Strand/Rope and record in Testing Sheet (MCI-QMS-QCF-02).', 'तैयार माल की QC जाँच कर Finish Rope/Core/Strand Testing Sheet (MCI-QMS-QCF-02) में भरना।'),
    array('4.10', 'Fill Daily Machine Check Sheets (Rewinding Check Sheet MCI-PROD-WR-02) in every shift.', 'हर शिफ्ट में सभी मशीनों पर Daily Machine Check Sheet भरना एवं जाँच करना।'),
    array('4.11', 'For any breakdown, inform Maintenance and log in Breakdown Complaint Sheet (MCI-MNT-BD-01).', 'मशीन में खराबी होने पर Maintenance को सूचित करें व MCI-MNT-BD-01 में दर्ज करें।'),
    array('4.12', 'Conduct Daily Line Audit and close observations immediately before continuing.', 'QC / Prod. Mgr. द्वारा Daily Line Audit कर कमियों को ठीक कराने के बाद ही मशीन चलाना।'),
    array('4.13', 'Follow 15-day TPM Check Sheet (MCI-MNT-TPM-02) on all machines.', 'सभी मशीनों पर TPM Check Sheet (MCI-MNT-TPM-02) के अनुसार मेंटेनेंस कार्य सुनिश्चित करें।'),
    array('4.14', 'Identify finished Core/Strand/Rope coils properly with lot tag and keep at designated location.', 'तैयार माल को पहचान टैग (Lot No., Size, Grade) के साथ सही लोकेशन पर रखें।'),
    array('4.15', 'Check finished material on rewinding machine for visual defects (MCI-QMS-QA-09).', 'रिवाइंडिंग के समय फिनिश माल के दोषों की जाँच Rope Defect Sheet (MCI-QMS-QA-09) से करें।'),
    array('4.16', 'Segregate non-conforming finished material in N.C. Zone and record in NC Record (MCI-QMS-NCR-01).', 'खराब/NC माल को अलग N.C. Stock Area में रखें और कारण सहित NC रिकॉर्ड में दर्ज करें।'),
);
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Wire Rope Procedure (SOP)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Nirmala UI', 'Mangal', 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.5px; line-height: 1.42; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 11mm 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); page-break-after: always; }
    .page:last-child { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    h3.sec { font-size: 11.5px; font-weight: 800; background: #e2e8f0; color: #0f172a; border: 1px solid #334155; padding: 3.5px 9px; margin: 10px 0 4px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; margin-bottom: 8px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 4px 6px; vertical-align: top; }
    table.tbl th { background: #e2e8f0; font-weight: 800; text-align: left; }
    .hi { color: #334155; display: block; font-size: 9.5px; margin-top: 1px; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 22px; }
    table.sig td { border: 1px solid #222; width: 50%; padding: 8px 10px; height: 54px; vertical-align: top; font-weight: 700; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } h3.sec { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Wire Rope Procedure (SOP / Work Instruction)</strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">&#128424; Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- PAGE 1 -->
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:14.5px;font-weight:800;">WORK INSTRUCTION<br>WIRE ROPE PROCEDURE</div>
            </td>
            <td style="width:28%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 1 of 2
            </td>
        </tr>
    </table>

    <table class="tbl">
        <tr><th style="width:20%;">1. Purpose / उद्देश्य</th><td>To manufacture wire rope &amp; strand according to customer orders and ISO 9001:2015 standards. <span class="hi">ग्राहक के ऑर्डर के अनुसार गुणवत्तापूर्ण वायर रोप व स्ट्रैंड बनाना।</span></td></tr>
        <tr><th>2. Scope / कार्यक्षेत्र</th><td>All GI &amp; SS wire strands and wire ropes manufactured at <?php echo htmlspecialchars($comp_name); ?>. <span class="hi">फैक्ट्री में निर्मित सभी GI व SS वायर रोप एवं स्ट्रैंड।</span></td></tr>
        <tr><th>3. Responsibility</th><td>1. Rope Incharge &nbsp;&nbsp;|&nbsp;&nbsp; 2. Production Incharge &nbsp;&nbsp;|&nbsp;&nbsp; 3. Quality Head / QMR</td></tr>
    </table>

    <h3 class="sec">4. Procedure / कार्य विधि (4.1 – 4.16)</h3>
    <table class="tbl">
        <tbody>
        <?php foreach ($steps as $st): ?>
            <tr>
                <td style="width:8%;font-weight:800;text-align:center;"><?php echo $st[0]; ?></td>
                <td><strong><?php echo htmlspecialchars($st[1]); ?></strong><span class="hi"><?php echo htmlspecialchars($st[2]); ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- PAGE 2 -->
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;"><div style="font-weight:800;font-size:10.8px;"><?php echo htmlspecialchars($comp_name); ?></div></div>
                </div>
            </td>
            <td style="width:42%;text-align:center;"><div style="font-size:14.5px;font-weight:800;">WIRE ROPE PROCEDURE</div><div style="font-size:9.5px;color:#475569;">Parameters, Instruments, Precautions &amp; Records</div></td>
            <td style="width:28%;font-size:9.5px;line-height:1.45;"><strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>Page:</strong> 2 of 2</td>
        </tr>
    </table>

    <h3 class="sec">5. Key Parameters / मुख्य मानक</h3>
    <table class="tbl"><tbody>
        <tr><td style="width:8%;text-align:center;">5.1</td><td>Wire Rope Diameter</td><td style="width:8%;text-align:center;">5.4</td><td>Length of Rope / Strand</td></tr>
        <tr><td style="text-align:center;">5.2</td><td>Pitch (Lay Length)</td><td style="text-align:center;">5.5</td><td>Breaking Load (kgf)</td></tr>
        <tr><td style="text-align:center;">5.3</td><td>Direction (S &amp; Z Lay)</td><td></td><td></td></tr>
    </tbody></table>

    <h3 class="sec">6. Measuring Instruments / मापक उपकरण</h3>
    <table class="tbl"><tbody>
        <tr><td style="width:8%;text-align:center;">6.1</td><td>Micrometer</td><td style="width:8%;text-align:center;">6.3</td><td>Length Counter</td></tr>
        <tr><td style="text-align:center;">6.2</td><td>Vernier Caliper / Scale</td><td style="text-align:center;">6.4</td><td>UTM Machine (Tensile / BL)</td></tr>
    </tbody></table>

    <h3 class="sec">7. Precautions / सावधानियाँ</h3>
    <table class="tbl"><tbody>
        <tr><td style="width:8%;text-align:center;">7.1</td><td>No scratches or damage on Core &amp; Strand surface. <span class="hi">कोर व स्ट्रैंड की सतह पर किसी प्रकार का निशान नहीं होना चाहिए।</span></td></tr>
        <tr><td style="text-align:center;">7.2</td><td>Core &amp; Strand surface must remain smooth. <span class="hi">कोर व स्ट्रैंड की सतह स्मूथ होनी चाहिए।</span></td></tr>
        <tr><td style="text-align:center;">7.3</td><td>Place finished reels cleanly on designated wooden pallets/racks. <span class="hi">तैयार रील को सही पहचान के साथ निर्धारित स्थान पर ही रखें।</span></td></tr>
        <tr><td style="text-align:center;">7.4</td><td>Avoid kinks, rust, or water exposure on finished Wire Rope / Strand. <span class="hi">फिनिश रोप/स्ट्रैंड को नमी व जंग से बचाकर रखें।</span></td></tr>
    </tbody></table>

    <h3 class="sec">8. Related Metalcore QMS Records / संबंधित रिकॉर्ड</h3>
    <table class="tbl">
        <thead><tr><th style="width:8%;">Sr.</th><th style="width:58%;">Record / Document Name</th><th style="width:34%;">Metalcore Doc No.</th></tr></thead>
        <tbody>
            <tr><td style="text-align:center;">8.1</td><td>Customer Order Wise Wire Planning Sheet</td><td style="text-align:center;">MCI-PUR-PLN-01</td></tr>
            <tr><td style="text-align:center;">8.2</td><td>Rope M/C Wise Planning Sheet</td><td style="text-align:center;">MCI-PROD-PLN-01</td></tr>
            <tr><td style="text-align:center;">8.3</td><td>Set-Up Approval Form (First-Off)</td><td style="text-align:center;">MCI-PROD-SUA-03</td></tr>
            <tr><td style="text-align:center;">8.4</td><td>Finish Rope/Core/Strand Testing Sheet</td><td style="text-align:center;">MCI-QMS-QCF-02</td></tr>
            <tr><td style="text-align:center;">8.5</td><td>Rewinding Machine Daily Check Sheet</td><td style="text-align:center;">MCI-PROD-WR-02</td></tr>
            <tr><td style="text-align:center;">8.6</td><td>Daily Rope Production Report (Tubular + Rewind)</td><td style="text-align:center;">MCI-PROD-DPR-01</td></tr>
            <tr><td style="text-align:center;">8.7</td><td>Machine Breakdown Complaint Sheet</td><td style="text-align:center;">MCI-MNT-BD-01</td></tr>
            <tr><td style="text-align:center;">8.8</td><td>Total Productive Maintenance (TPM) Sheet</td><td style="text-align:center;">MCI-MNT-TPM-02</td></tr>
            <tr><td style="text-align:center;">8.9</td><td>Rope Defect Sheet (Rewinding Inspection)</td><td style="text-align:center;">MCI-QMS-QA-09</td></tr>
            <tr><td style="text-align:center;">8.10</td><td>RM Physical Non-Conformance Record</td><td style="text-align:center;">MCI-QMS-NCR-01</td></tr>
        </tbody>
    </table>

    <table class="sig">
        <tr><td>Prepared By — Production / QMS</td><td>Approved By — M.R. / Managing Director</td></tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
