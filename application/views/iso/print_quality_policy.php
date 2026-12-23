<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'Metalcore Industries')));
$comp_upper = strtoupper($comp_name);
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MC-QMS-POL-01';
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
        font-family: Georgia, 'Times New Roman', serif;
        color: #111111; line-height: 1.55;
    }
    .toolbar {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; align-items: center; justify-content: space-between;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px;
    }
    .page {
        width: 297mm; min-height: 210mm; margin: 14px auto;
        background: #ffffff; padding: 16mm 18mm 18mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column; justify-content: space-between;
    }
    .doc-title {
        text-align: center;
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 32px; font-weight: 500; letter-spacing: 0.8px;
        color: #000000; margin: 0 0 8px;
    }
    .title-rule {
        border: none; border-top: 2px solid #4a86b8; margin: 0 0 16px;
    }
    .comp-block {
        text-align: center; margin-bottom: 34px; font-size: 14px; line-height: 1.55;
    }
    .comp-block .cname { font-weight: 800; font-size: 17px; letter-spacing: 0.5px; }
    .sec-head {
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 20px; font-weight: 700; color: #000; margin: 0 0 18px;
    }
    .policy-txt { font-size: 14.5px; color: #111; margin: 0 0 16px; }
    ul.policy-list { margin: 4px 0 0 22px; padding: 0; font-size: 14.5px; line-height: 1.65; }
    .sig-row {
        display: flex; justify-content: space-between; align-items: center;
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 14px; font-weight: 700; padding-top: 30px;
    }
    @page { size: A4 landscape; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 297mm; height: 210mm; padding: 15mm 18mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Quality Policy</strong> (A4 Landscape Wall Display)</span>
    <div style="display:flex; gap:8px;">
        <button onclick="window.print()">🖨 Print A4 Landscape</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <div>
        <h1 class="doc-title">QUALITY POLICY</h1>
        <hr class="title-rule">

        <div class="comp-block">
            <div class="cname"><?php echo htmlspecialchars($comp_upper); ?></div>
            <div>Document No.: <?php echo htmlspecialchars($doc_no); ?></div>
            <div>Revision No.: <?php echo htmlspecialchars($rev_no); ?></div>
            <div>Effective Date: <?php echo htmlspecialchars($eff_dt); ?></div>
        </div>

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

    <div class="sig-row">
        <span>Authorized Signatory / Director</span>
        <span style="padding-right:40px;">Date: ________________</span>
    </div>
</div>
</body>
</html>
