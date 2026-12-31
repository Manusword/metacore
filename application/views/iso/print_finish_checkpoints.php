<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-CHK-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$pts = array(
    array('1', 'SIZE TOL. (±)', 'Matches Metalcore FG Spec (`qc_spec1`) within tolerance.', 'Outside tolerance limits — hold as NOT OK / N.C.',
          'निर्धारित FG स्पेसिफिकेशन के अनुसार सही साइज मिलान।', 'स्पेसिफिकेशन से बाहर होने पर माल NOT OK माना जाएगा।'),
    array('2', 'OPENING', 'Cut wire 8 times — strand/rope end must NOT open or unravel.', 'If the cut end opens/flares out, material is NOT OK.',
          '8 बार काटकर जाँचें — आगे से तार का मुँह नहीं खुलना चाहिए।', 'अगर आगे से मुँह खुलता है तो मटेरियल NOT OK है।'),
    array('3', 'STRAIGHTNESS', 'Check on standard jig; bend ≤ 5 inch from bottom is acceptable.', 'Bend > 5 inch: inform management; release only on approved deviation.',
          'स्टैंडर्ड जिग में लगाकर जाँचें; 5 इंच तक मुड़ना स्वीकार्य है।', '5 इंच से अधिक मुड़ने पर प्रबंधन से डेविएशन अनुमति लें।'),
    array('4', 'SMOOTHNESS', 'Wipe spool with cotton — cotton must slide cleanly without snagging.', 'If cotton snags/sticks, tag N.C. reason and shift to N.C. Stock Area.',
          'प्रत्येक स्पूल पर रुई लगाकर देखें; रुई अटकनी नहीं चाहिए।', 'रुई अटकने/चिपकने पर N.C. टैग लगाकर N.C. लोकेशन में रखें।'),
    array('5', 'FLATNESS', 'Drop 4 rounds from spool on floor — rounds must stay flat without springing.', 'If rounds spring/open up, shift bobbin to N.C. Stock Area with tag.',
          'स्पूल से 4 राउंड खोलकर जमीन पर डालें; सिरा फैलना नहीं चाहिए।', 'राउंड फैलने पर N.C. टैग लगाकर अलग N.C. लोकेशन में रखें।'),
    array('6', 'WAVINESS', 'Align 1 mtr sample on standard jig line — must stay straight (no S-wave).', 'If wavy / S-shaped beyond limit, tag and segregate in N.C. Area.',
          '1 मीटर सैंपल को स्टैंडर्ड लाइन पर रखें; लहर/S-आकार नहीं होना चाहिए।', 'वेवीनेस मिलने पर N.C. टैग लगाकर अलग रखें।'),
    array('7', 'TWISTING', 'Press fingernail between strands — nail must NOT penetrate (tight lay).', 'If nail enters easily (loose twisting), tag & shift to N.C. Stock Area.',
          'फिनिश रोप/स्ट्रैंड में नाखून डालकर देखें; नाखून नहीं जाना चाहिए।', 'नाखून जाने पर ट्विस्टिंग लूज़ है — N.C. टैग लगाकर अलग रखें।'),
);
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Finish Material Check Points'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Nirmala UI', 'Mangal', 'Segoe UI', Arial, sans-serif; color: #111; font-size: 11px; line-height: 1.45; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 11mm 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 8px 9px; vertical-align: top; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; text-align: center; }
    .hi { display: block; color: #334155; font-size: 10px; margin-top: 3px; }
    .ok-col { background: #f0fdf4; }
    .ng-col { background: #fef2f2; }
    .sig-row { margin-top: 24px; display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; }
    .sig-box { width: 38%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 3mm; } table.tbl th { background: #e2e8f0 !important; color: #000 !important; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Finish Material Check Points (Hindi + English)</strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;"><div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:48%;text-align:center;"><div style="font-size:16px;font-weight:800;">FINISH MATERIAL CHECK POINTS</div><div style="font-size:10px;color:#475569;">Acceptance Criteria: OK vs NOT OK (ISO 9001:2015 — Clause 8.6)</div></td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;"><strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?></td>
        </tr>
    </table>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:6%;">S.NO.</th>
                <th style="width:16%;">CHECK POINTS</th>
                <th style="width:39%;">OK MATERIAL / स्वीकृत मटेरियल</th>
                <th style="width:39%;">NOT OK MATERIAL / अस्वीकृत (N.C.) मटेरियल</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pts as $p): ?>
            <tr>
                <td style="text-align:center;font-weight:800;"><?php echo $p[0]; ?></td>
                <td style="font-weight:800;text-align:center;"><?php echo htmlspecialchars($p[1]); ?></td>
                <td class="ok-col"><strong><?php echo htmlspecialchars($p[2]); ?></strong><span class="hi"><?php echo htmlspecialchars($p[4]); ?></span></td>
                <td class="ng-col"><strong><?php echo htmlspecialchars($p[3]); ?></strong><span class="hi"><?php echo htmlspecialchars($p[5]); ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. INCH.</div>
        <div class="sig-box">APPROVED BY — M.D. / QMR</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
