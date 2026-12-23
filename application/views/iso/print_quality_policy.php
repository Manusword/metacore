<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'Metalcore Industries')));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_upper = strtoupper($comp_name);
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-POL-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Quality Policy'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: Georgia, 'Noto Sans Devanagari', 'Segoe UI', Arial, sans-serif;
        color: #111111; line-height: 1.5;
    }
    .toolbar {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    }
    .toolbar button {
        background: #334155; color: #fff; border: 1px solid rgba(255,255,255,0.2); border-radius: 5px;
        padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 12px;
    }
    .toolbar button.active { background: #0284c7; border-color: #38bdf8; }
    .toolbar button.print-btn { background: #e37209; border-color: #c25a00; }
    .page {
        width: 297mm; min-height: 210mm; margin: 14px auto;
        background: #ffffff; padding: 14mm 18mm 16mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column; justify-content: space-between;
    }
    .doc-title {
        text-align: center;
        font-family: 'Segoe UI', 'Noto Sans Devanagari', Arial, sans-serif;
        font-size: 28px; font-weight: 600; letter-spacing: 0.6px;
        color: #000000; margin: 0 0 6px;
    }
    .title-rule {
        border: none; border-top: 2px solid #4a86b8; margin: 0 0 12px;
    }
    .comp-block {
        text-align: center; margin-bottom: 22px; font-size: 13px; line-height: 1.5;
    }
    .comp-block .cname { font-weight: 800; font-size: 16px; letter-spacing: 0.5px; }
    .lang-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
    .lang-grid.both { grid-template-columns: 1fr 1fr; gap: 28px; }
    .lang-box.hi { font-family: 'Noto Sans Devanagari', 'Nirmala UI', 'Mangal', 'Segoe UI', sans-serif; }
    .lang-grid.both .lang-box.hi { border-left: 1.5px solid #cbd5e1; padding-left: 24px; }
    .sec-head {
        font-family: 'Segoe UI', 'Noto Sans Devanagari', Arial, sans-serif;
        font-size: 18px; font-weight: 700; color: #000; margin: 0 0 12px;
    }
    .policy-txt { font-size: 13.5px; color: #111; margin: 0 0 12px; text-align: justify; }
    ul.policy-list { margin: 4px 0 0 20px; padding: 0; font-size: 13.5px; line-height: 1.62; }
    .sig-row {
        display: flex; justify-content: space-between; align-items: center;
        font-family: 'Segoe UI', 'Noto Sans Devanagari', Arial, sans-serif;
        font-size: 13.5px; font-weight: 700; padding-top: 24px;
    }
    @page { size: A4 landscape; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 297mm; height: 210mm; padding: 13mm 17mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Quality Policy / गुणवत्ता नीति</strong></span>
    <div style="display:flex; gap:6px; flex-wrap:wrap;">
        <button id="btnEn" onclick="setLang('en')">English</button>
        <button id="btnHi" onclick="setLang('hi')">हिंदी</button>
        <button id="btnBoth" class="active" onclick="setLang('both')">English + हिंदी</button>
        <button class="print-btn" onclick="window.print()">🖨 Print A4 Landscape</button>
        <button onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <div>
        <div class="comp-block" style="display:flex;align-items:center;justify-content:space-between;gap:16px;text-align:left;margin-bottom:14px;">
            <div style="display:flex;align-items:center;gap:14px;">
                <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:58px;max-width:100px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                <div>
                    <div class="cname" style="font-size:17px;"><?php echo htmlspecialchars($comp_upper); ?></div>
                    <?php if (!empty($comp['full_address'])): ?><div style="font-size:10.5px;color:#475569;"><?php echo htmlspecialchars($comp['full_address']); ?></div><?php endif; ?>
                </div>
            </div>
            <div style="text-align:right;font-size:11.5px;line-height:1.5;flex-shrink:0;">
                <div><strong>Document No.:</strong> <?php echo htmlspecialchars($doc_no); ?></div>
                <div><strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?> &nbsp;|&nbsp; <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?></div>
            </div>
        </div>
        <hr class="title-rule">
        <h1 class="doc-title" id="qpMainTitle" style="margin-bottom:16px;">QUALITY POLICY &nbsp;|&nbsp; गुणवत्ता नीति</h1>

        <div class="lang-grid both" id="qpGrid">
            <!-- ENGLISH -->
            <div class="lang-box en" id="qpEn">
                <div class="sec-head">Quality Policy</div>
                <p class="policy-txt">
                    <strong><?php echo htmlspecialchars($comp_name); ?></strong> is committed to manufacturing and supplying high-quality Galvanized (GI) and Stainless Steel (SS) Wire Strands and Wire Ropes that meet customer requirements and applicable standards.
                </p>
                <p class="policy-txt" style="margin-bottom:4px;">We are committed to:</p>
                <ul class="policy-list">
                    <li>Supplying quality products to our customers.</li>
                    <li>Delivering products on time.</li>
                    <li>Following the requirements of ISO 9001:2015.</li>
                    <li>Continually improving our Quality Management System.</li>
                    <li>Providing a safe and positive working environment for our employees.</li>
                    <li>Enhancing customer satisfaction through consistent quality and service.</li>
                </ul>
            </div>

            <!-- HINDI -->
            <div class="lang-box hi" id="qpHi">
                <div class="sec-head">गुणवत्ता नीति</div>
                <p class="policy-txt">
                    <strong><?php echo htmlspecialchars($comp_name); ?></strong> उच्च गुणवत्ता वाले गैल्वनाइज्ड (GI) और स्टेनलेस स्टील (SS) वायर स्ट्रैंड तथा वायर रोप के निर्माण और आपूर्ति के लिए प्रतिबद्ध है, जो ग्राहकों की आवश्यकताओं और लागू मानकों को पूरा करते हैं।
                </p>
                <p class="policy-txt" style="margin-bottom:4px;">हम निम्न के लिए प्रतिबद्ध हैं:</p>
                <ul class="policy-list">
                    <li>ग्राहकों को गुणवत्तापूर्ण उत्पाद उपलब्ध कराना।</li>
                    <li>उत्पादों की समय पर डिलीवरी सुनिश्चित करना।</li>
                    <li>ISO 9001:2015 की सभी आवश्यकताओं का पालन करना।</li>
                    <li>अपने गुणवत्ता प्रबंधन तंत्र (QMS) में निरंतर सुधार करना।</li>
                    <li>कर्मचारियों को सुरक्षित और सकारात्मक कार्य वातावरण देना।</li>
                    <li>निरंतर गुणवत्ता और सेवा द्वारा ग्राहक संतुष्टि बढ़ाना।</li>
                </ul>
            </div>
        </div>
    </div>

    <div class="sig-row">
        <span id="qpSigLeft">Authorized Signatory / Director &nbsp;|&nbsp; अधिकृत हस्ताक्षरकर्ता / निदेशक</span>
        <span style="padding-right:30px;" id="qpSigRight">Date / दिनांक: ________________</span>
    </div>
</div>

<script>
function setLang(mode) {
    var g = document.getElementById('qpGrid');
    var en = document.getElementById('qpEn');
    var hi = document.getElementById('qpHi');
    var t = document.getElementById('qpMainTitle');
    var sl = document.getElementById('qpSigLeft');
    var sr = document.getElementById('qpSigRight');
    ['btnEn','btnHi','btnBoth'].forEach(function(id){ document.getElementById(id).classList.remove('active'); });
    if (mode === 'en') {
        document.getElementById('btnEn').classList.add('active');
        g.className = 'lang-grid'; en.style.display = 'block'; hi.style.display = 'none';
        t.textContent = 'QUALITY POLICY';
        sl.textContent = 'Authorized Signatory / Director';
        sr.textContent = 'Date: ________________';
    } else if (mode === 'hi') {
        document.getElementById('btnHi').classList.add('active');
        g.className = 'lang-grid'; en.style.display = 'none'; hi.style.display = 'block';
        t.textContent = 'गुणवत्ता नीति';
        sl.textContent = 'अधिकृत हस्ताक्षरकर्ता / निदेशक';
        sr.textContent = 'दिनांक: ________________';
    } else {
        document.getElementById('btnBoth').classList.add('active');
        g.className = 'lang-grid both'; en.style.display = 'block'; hi.style.display = 'block';
        t.innerHTML = 'QUALITY POLICY &nbsp;|&nbsp; गुणवत्ता नीति';
        sl.innerHTML = 'Authorized Signatory / Director &nbsp;|&nbsp; अधिकृत हस्ताक्षरकर्ता / निदेशक';
        sr.innerHTML = 'Date / दिनांक: ________________';
    }
}
</script>
</body>
</html>
