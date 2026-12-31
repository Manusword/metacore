<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-PFD-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$steps = array(
    array('1', 'RAW MATERIAL RECEIPT',        'Store / Purchase',     'PO, Invoice, MTC & Weighment',           'MCI-QMS-WI-01 / PUR-01'),
    array('2', 'INCOMING INSPECTION (QC)',    'Quality Dept.',        'Dia (0.30–0.60mm), Grade, Surface, Rust','MCI-QMS-FRM-08'),
    array('3', 'SPOOLING / BOBBIN WINDING',   'Bobbin Winding M/C',   'Uniform tension, neat traverse, lot tag','MCI-QMS-STR-01'),
    array('4', 'STRANDING',                   'Tubular / Buncher',    '1x7, 1x19, 3x9 strand construction & lay','Production Register'),
    array('5', 'ROPE CLOSING',                'Rope Closer M/C',      '7x7 wire rope (3.00 / 3.10 mm), lay dir','Production Register'),
    array('6', 'REWINDING & SPOOLING',        'Rewinding / Spooling', 'Customer reel length, wt. & finish',     'Packing Sheet'),
    array('7', 'FINAL INSPECTION (QC)',       'Quality Dept.',        'Dia, Tensile / Breaking Load, Zinc/SS',  'Final QC / MTC'),
    array('8', 'PACKING & DISPATCH',          'Store / Dispatch',     'Spool label, Packing list, Invoice, Gate','Dispatch Record'),
    array('9', 'CUSTOMER',                    'Sales / Support',      'On-time delivery & satisfaction feedback','MCI-QMS-F-15'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Process Flow Chart'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #111; font-size: 11px; line-height: 1.4;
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
        background: #fff; padding: 13mm 14mm 14mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        page-break-after: always;
    }
    .page:last-child { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .hdr-title { font-size: 16px; font-weight: 800; text-align: center; }
    .hdr-sub { font-size: 9.8px; text-align: center; color: #475569; margin-top: 2px; }
    .flow-wrap {
        display: flex; flex-direction: column; align-items: center;
        margin-top: 10px;
    }
    .fbox {
        width: 78%; border: 2px solid #0f172a; border-radius: 6px;
        padding: 9px 14px; text-align: center; background: #f8fafc;
        font-weight: 800; font-size: 12.5px; letter-spacing: 0.4px;
    }
    .fbox.start, .fbox.end { background: #e0f2fe; color: #0c4a6e; border-color: #0284c7; border-radius: 26px; }
    .fbox.qc { background: #fef3c7; border-color: #b45309; color: #78350f; }
    .fbox small { display: block; font-weight: 600; font-size: 9.6px; margin-top: 2px; opacity: 0.85; }
    .arrow { font-size: 18px; line-height: 18px; color: #0f172a; font-weight: 900; margin: 2px 0; }
    h3.sec {
        font-size: 12px; font-weight: 800; margin: 12px 0 6px;
        border-bottom: 1.5px solid #1e293b; padding-bottom: 2px; text-transform: uppercase;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.2px; margin-bottom: 12px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 6px 7px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; text-align: center; }
    .ctr { text-align: center; }
    .note-box {
        border: 1px solid #94a3b8; background: #f8fafc; padding: 8px 11px;
        font-size: 10.2px; border-radius: 4px; margin-top: 10px;
    }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 26px; font-size: 11px; }
    table.sig td { border: 1px solid #222; width: 33.33%; padding: 6px 8px; }
    table.sig .slbl { font-weight: 700; background: #f1f5f9; }
    table.sig .spc { height: 48px; vertical-align: bottom; font-size: 10px; color: #475569; }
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
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Process Flow Chart (Wire Rope &amp; Strand)</strong></span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- PAGE 1: VISUAL FLOW CHART -->
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:44%;">
                <div class="hdr-title">PROCESS FLOW CHART</div>
                <div class="hdr-sub">Wire Rope &amp; Strand Manufacturing (ISO 9001:2015 — Clause 4.4 / 8.5)</div>
            </td>
            <td style="width:28%;font-size:9.6px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 1 of 2
            </td>
        </tr>
    </table>

    <div class="flow-wrap">
        <?php foreach ($steps as $idx => $st):
            $cls = 'fbox';
            if ($idx === 0) $cls .= ' start';
            elseif ($idx === count($steps) - 1) $cls .= ' end';
            elseif ($idx === 1 || $idx === 6) $cls .= ' qc';
        ?>
            <div class="<?php echo $cls; ?>">
                <?php echo htmlspecialchars($st[0] . '. ' . $st[1]); ?>
                <small><?php echo htmlspecialchars($st[2] . ' — ' . $st[3]); ?></small>
            </div>
            <?php if ($idx < count($steps) - 1): ?>
                <div class="arrow">↓</div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<!-- PAGE 2: PROCESS DESCRIPTION TABLE -->
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;margin-top:1px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:44%;">
                <div class="hdr-title">PROCESS FLOW CHART</div>
                <div class="hdr-sub">Process Description &amp; Control Reference</div>
            </td>
            <td style="width:28%;font-size:9.6px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 2 of 2
            </td>
        </tr>
    </table>

    <h3 class="sec">1. Process Stage Description &amp; Control Documents</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:6%;">Step</th>
                <th style="width:25%;">Process Stage</th>
                <th style="width:19%;">Machine / Dept.</th>
                <th style="width:28%;">Key Control Parameters</th>
                <th style="width:22%;">Record / Reference</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($steps as $st): ?>
            <tr>
                <td class="ctr"><strong><?php echo $st[0]; ?></strong></td>
                <td><strong><?php echo htmlspecialchars($st[1]); ?></strong></td>
                <td><?php echo htmlspecialchars($st[2]); ?></td>
                <td><?php echo htmlspecialchars($st[3]); ?></td>
                <td class="ctr"><?php echo htmlspecialchars($st[4]); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="note-box">
        <strong>Controlled Document Notice:</strong> This Process Flow Chart applies to SS (G304) and GI (38B, 51A, 52B, 62A, 62B) wire strands (1x7, 1x19, 3x9) and wire ropes (7x7) manufactured at <?php echo htmlspecialchars($comp_name); ?>. Any process change must be approved by the QMR / Managing Director and revised in this chart.
    </div>

    <table class="sig">
        <tr>
            <td class="slbl">Prepared By</td>
            <td class="slbl">Reviewed By</td>
            <td class="slbl">Approved By</td>
        </tr>
        <tr>
            <td class="spc">Production / QMS Coordinator<br>Sign &amp; Date: _______________</td>
            <td class="spc">Quality Head / QMR<br>Sign &amp; Date: _______________</td>
            <td class="spc">Managing Director / GM<br>Sign &amp; Date: _______________</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
