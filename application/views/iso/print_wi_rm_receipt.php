<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-WI-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Work Instruction (Raw Material Receipt)'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: 'Nirmala UI', 'Mangal', 'Segoe UI', Arial, sans-serif;
        color: #111; font-size: 11px; line-height: 1.45;
    }
    .toolbar {
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; align-items: center; justify-content: space-between;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px;
    }
    .page {
        width: 210mm; min-height: 297mm; margin: 12px auto;
        background: #fff; padding: 13mm 13mm 14mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .hdr-title { font-size: 14.5px; font-weight: 800; text-align: center; }
    .hdr-hi { font-size: 12px; font-weight: 700; text-align: center; color: #334155; margin-top: 2px; }
    h3.sec {
        font-size: 11.5px; font-weight: 800; margin: 9px 0 4px;
        background: #f1f5f9; border-left: 4px solid #0f172a; padding: 3px 8px;
    }
    .bi { margin: 2px 0 5px 8px; }
    .hi { color: #1e293b; font-size: 10.6px; display: block; margin-top: 1px; }
    ol.steps { margin: 3px 0 6px 20px; padding: 0; }
    ol.steps li { margin-bottom: 5px; }
    .fifo-badge {
        display: inline-block; background: #fef08a; border: 1.5px solid #ca8a04;
        color: #854d0e; font-weight: 800; padding: 1px 7px; border-radius: 3px; font-size: 10px;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.2px; margin-top: 4px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4px 7px; }
    table.tbl th { background: #e2e8f0; text-align: center; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 10.5px; }
    table.sig td { border: 1px solid #222; width: 33.33%; padding: 5px 8px; }
    table.sig .slbl { font-weight: 700; background: #f1f5f9; }
    table.sig .spc { height: 40px; vertical-align: bottom; font-size: 9.8px; color: #475569; }
    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Work Instruction: Raw Material Receipt (Hindi + English)</strong></span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:40px;max-width:70px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:10.8px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:46%;">
                <div class="hdr-title">WORK INSTRUCTION — RAW MATERIAL RECEIPT</div>
                <div class="hdr-hi">कार्य निर्देश — कच्चे माल (RM) की प्राप्ति एवं भंडारण</div>
            </td>
            <td style="width:27%;font-size:9.5px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Dept:</strong> Store &amp; QC
            </td>
        </tr>
    </table>

    <h3 class="sec">1. Purpose / उद्देश्य</h3>
    <div class="bi">
        To define a standard method for receiving, weighing, inspecting, tagging, and storing incoming SS &amp; GI fine wire raw material safely with FIFO traceability.
        <span class="hi">आने वाले SS एवं GI फाइन वायर कच्चे माल की सही तौल, जाँच, टैगिंग और FIFO पद्धति से सुरक्षित भंडारण की मानक प्रक्रिया निर्धारित करना।</span>
    </div>

    <h3 class="sec">2. Scope / कार्यक्षेत्र</h3>
    <div class="bi">
        Applicable to all incoming raw material wire coils/spools (0.30 mm to 0.60 mm — SS G304 &amp; GI 38B/51A/52B/62A/62B) received at Store.
        <span class="hi">स्टोर में प्राप्त होने वाले सभी कच्चे माल कॉयल/स्पूल (0.30 mm से 0.60 mm — SS G304 व GI 38B/51A/52B/62A/62B) पर लागू।</span>
    </div>

    <h3 class="sec">3. Responsibility / उत्तरदायित्व</h3>
    <div class="bi">
        <strong>Store In-charge:</strong> Unloading, weighing, GRN entry, lot tagging, FIFO storage &amp; issue.<br>
        <strong>QC Inspector:</strong> Incoming inspection (Dia, surface, grade, MTC) and OK/Hold/Reject tagging.
        <span class="hi"><strong>स्टोर इंचार्ज:</strong> माल उतारना, तौलना, GRN एंट्री, लॉट टैगिंग व FIFO भंडारण। <strong>QC इंस्पेक्टर:</strong> आवक गुणवत्ता जाँच एवं OK/Hold/Reject टैग लगाना।</span>
    </div>

    <h3 class="sec">4. Procedure / कार्य विधि</h3>
    <ol class="steps">
        <li><strong>4.1 Verification &amp; Unloading / दस्तावेज़ मिलान एवं उतराई:</strong> Check Purchase Order, Supplier Invoice/Challan, E-Way Bill, and Mill Test Certificate (MTC). Unload carefully avoiding moisture or floor drag.
            <span class="hi">PO, इनवॉइस/चालान, ई-वे बिल और MTC का मिलान करें। माल को नमी व क्षति से बचाते हुए सुरक्षित स्थान पर उतारें।</span>
        </li>
        <li><strong>4.2 Weighing Scale Verification / तौल एवं काँटा जाँच:</strong> Check calibration sticker on the weighing scale before weighing. Record gross &amp; net weight of each coil/bundle against the invoice quantity.
            <span class="hi">तौलने से पहले काँटे का कैलिब्रेशन स्टिकर जाँचें। प्रत्येक कॉयल/बंडल का कुल व शुद्ध वजन बिल के अनुसार दर्ज करें।</span>
        </li>
        <li><strong>4.3 Incoming QC &amp; Lot-wise Tagging / गुणवत्ता जाँच एवं लॉट टैगिंग:</strong> Inform QC for inspection as per <strong>MCI-QMS-FRM-08</strong>. Attach Lot/ID tag showing Supplier, Grade, Wire Size (mm), Net Wt., Receipt Date, and QC Status (OK / HOLD / REJECT).
            <span class="hi"><strong>MCI-QMS-FRM-08</strong> के अनुसार QC जाँच कराएं। प्रत्येक लॉट पर सप्लायर, ग्रेड, साइज (mm), वजन, प्राप्ति तिथि और OK/HOLD/REJECT टैग लगाएं।</span>
        </li>
        <li><strong>4.4 FIFO Storage &amp; Issue / FIFO भंडारण एवं निर्गम:</strong> Store approved material grade-wise and size-wise on wooden pallets/racks. Place <span class="fifo-badge">PICK ME FIRST</span> card on the oldest stock lot. Follow <strong>FIFO (First-In, First-Out)</strong> strictly while issuing to Bobbin Winding.
            <span class="hi">स्वीकृत माल को ग्रेड व साइज के अनुसार पैलेट/रैक पर रखें। सबसे पुराने लॉट पर <strong>“PICK ME FIRST”</strong> कार्ड लगाएं और उत्पादन हेतु केवल FIFO के अनुसार माल जारी करें।</span>
        </li>
    </ol>

    <h3 class="sec">5. Precautions / सावधानियाँ</h3>
    <ol class="steps">
        <li><strong>5.1</strong> Do not store wire directly on damp floor; keep away from rain, oil, and chemicals. <span class="hi">तार को सीधे गीले फर्श पर न रखें; बारिश, तेल और केमिकल से दूर रखें।</span></li>
        <li><strong>5.2</strong> Keep <strong>HOLD / REJECTED</strong> material strictly inside the marked Red Quarantine Zone. <span class="hi">HOLD / REJECTED माल को केवल लाल क्वारंटाइन क्षेत्र में ही रखें।</span></li>
        <li><strong>5.3</strong> Use PPE (safety gloves, shoes) while handling heavy coils and steel strapping. <span class="hi">भारी कॉयल व पट्टी खोलते समय सेफ्टी ग्लव्स और शूज अवश्य पहनें।</span></li>
        <li><strong>5.4</strong> Never mix SS and GI wire lots or different tensile grades (38B/51A/52B/62A/62B). <span class="hi">SS और GI वायर या अलग-अलग ग्रेड के लॉट कभी आपस में न मिलाएं।</span></li>
    </ol>

    <h3 class="sec">6. Related Records / संबंधित रिकॉर्ड</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:24%;">Document No.</th>
                <th style="width:52%;">Record Name</th>
                <th style="width:24%;">Retention Period</th>
            </tr>
        </thead>
        <tbody>
            <tr><td style="text-align:center;">MCI-QMS-PUR-01</td><td>Raw Material Purchase Details Register</td><td style="text-align:center;">3 Years</td></tr>
            <tr><td style="text-align:center;">MCI-QMS-FRM-08</td><td>Incoming Material Inspection Report</td><td style="text-align:center;">3 Years</td></tr>
            <tr><td style="text-align:center;">MCI-QMS-STR-01</td><td>Material Issue Sheet</td><td style="text-align:center;">3 Years</td></tr>
            <tr><td style="text-align:center;">MCI-QMS-STR-02</td><td>Monthly RM Issue &amp; Receive Register</td><td style="text-align:center;">3 Years</td></tr>
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td class="slbl">Prepared By (Store / QMS)</td>
            <td class="slbl">Reviewed By (Quality / QMR)</td>
            <td class="slbl">Approved By (GM / MD)</td>
        </tr>
        <tr>
            <td class="spc">Sign &amp; Date: _______________</td>
            <td class="spc">Sign &amp; Date: _______________</td>
            <td class="spc">Sign &amp; Date: _______________</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
