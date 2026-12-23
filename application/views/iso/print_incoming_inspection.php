<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-FRM-08';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sup_list = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$sel_sup  = (isset($sup) && is_array($sup)) ? $sup : array();
$sel_sid  = intval($sel_sup['id'] ?? 0);

$checks = array(
    array('Wire Diameter', '0.30 – 0.60 mm (Micrometer check ±0.01 mm)'),
    array('Surface Finish', 'Smooth, uniform, free from scratches/pits/die marks'),
    array('Rust / Corrosion', 'Zero rust, oxidation, or oil/moisture staining'),
    array('Coil Condition', 'Proper winding, no kinks, tangles, or bent spools'),
    array('Quantity Verification', 'Net weight matches Invoice / Challan / Weighbridge slip'),
    array('Identification', 'Grade tag (SS G304 / GI 38B/51A/52B/62A/62B) & Lot No.'),
    array('Visual Condition', 'Clean packing, undamaged wrapping, dry condition'),
    array('Customer Specification', 'Meets PO spec & Mill Test Certificate (MTC) verified'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Incoming Material Inspection Report'); ?></title>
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
        flex-wrap: wrap; gap: 10px;
    }
    .toolbar form { display: flex; align-items: center; gap: 8px; margin: 0; }
    .toolbar select {
        padding: 5px 10px; border-radius: 4px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 12px; min-width: 220px;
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
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 11px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .hdr-title { font-size: 15px; font-weight: 800; text-align: center; }
    .hdr-sub { font-size: 9.8px; text-align: center; color: #475569; margin-top: 2px; }
    h3.sec {
        font-size: 11.5px; font-weight: 800; margin: 11px 0 5px;
        border-bottom: 1.5px solid #1e293b; padding-bottom: 2px; text-transform: uppercase;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 6px 7px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; text-align: center; }
    .lbl { background: #f8fafc; font-weight: 700; }
    .ctr { text-align: center; }
    .chk-row { display: flex; gap: 22px; margin: 10px 0 12px; font-weight: 700; font-size: 11.5px; }
    .box { display: inline-block; width: 14px; height: 14px; border: 1.5px solid #111; margin-right: 6px; vertical-align: middle; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 10.5px; }
    table.sig td { border: 1px solid #222; width: 33.33%; padding: 6px 8px; vertical-align: top; }
    table.sig .slbl { font-weight: 700; background: #f1f5f9; }
    table.sig .spc { height: 48px; vertical-align: bottom; font-size: 9.8px; color: #475569; }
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
    <strong><?php echo htmlspecialchars($doc_no); ?> — Incoming Material Inspection Report</strong>
    <form method="get" action="">
        <label style="font-size:11.5px;color:#cbd5e1;">Supplier:</label>
        <select name="supplier_id" onchange="this.form.submit()">
            <option value="0">— Blank Printable Form —</option>
            <?php foreach ($sup_list as $sp): ?>
                <option value="<?php echo intval($sp['id']); ?>" <?php echo (intval($sp['id']) === $sel_sid) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($sp['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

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
                <div class="hdr-title">INCOMING MATERIAL INSPECTION REPORT</div>
                <div class="hdr-sub">Quality Management System (ISO 9001:2015 — Clause 8.4.2 / 8.6)</div>
            </td>
            <td style="width:28%;font-size:9.6px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Report No.:</strong> ____________
            </td>
        </tr>
    </table>

    <h3 class="sec">1. Material Receipt Details</h3>
    <table class="tbl">
        <tr>
            <td class="lbl" style="width:22%;">Supplier Name</td>
            <td style="width:28%;"><?php echo htmlspecialchars((string)($sel_sup['name'] ?? '')); ?></td>
            <td class="lbl" style="width:22%;">Inspection Date</td>
            <td style="width:28%;"><?php echo date('d-m-Y'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Invoice / Challan No.</td>
            <td></td>
            <td class="lbl">Invoice Date</td>
            <td></td>
        </tr>
        <tr>
            <td class="lbl">PO No. &amp; Date</td>
            <td></td>
            <td class="lbl">GRN / Gate Entry No.</td>
            <td></td>
        </tr>
        <tr>
            <td class="lbl">Material Grade</td>
            <td></td>
            <td class="lbl">Wire Size (mm)</td>
            <td></td>
        </tr>
        <tr>
            <td class="lbl">Lot / Coil Batch No.</td>
            <td></td>
            <td class="lbl">Received Qty (kg) / Pkgs</td>
            <td></td>
        </tr>
    </table>

    <h3 class="sec">2. Inspection Checklist</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:6%;">Sr.</th>
                <th style="width:25%;">Parameter</th>
                <th style="width:33%;">Acceptance Criteria</th>
                <th style="width:14%;">Observation</th>
                <th style="width:10%;">OK / Not OK</th>
                <th style="width:12%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php $i = 1; foreach ($checks as $ck): ?>
            <tr>
                <td class="ctr" style="height:36px;"><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($ck[0]); ?></strong></td>
                <td><?php echo htmlspecialchars($ck[1]); ?></td>
                <td></td>
                <td class="ctr">☐ OK<br>☐ NG</td>
                <td></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="sec">3. Final Inspection Decision</h3>
    <div class="chk-row">
        <span><span class="box"></span>Accepted (Release to RM Store)</span>
        <span><span class="box"></span>Hold / Under Deviation</span>
        <span><span class="box"></span>Rejected (Quarantine Area)</span>
    </div>

    <h3 class="sec">4. Remarks / Non-Conformance Action (If Any)</h3>
    <div style="border:1px solid #222;min-height:68px;padding:8px;margin-bottom:10px;"></div>

    <table class="sig">
        <tr>
            <td class="slbl">Inspected By (QC Inspector)</td>
            <td class="slbl">Received By (Store In-charge)</td>
            <td class="slbl">Verified By (Quality Head / QMR)</td>
        </tr>
        <tr>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
        </tr>
    </table>
</div>
</body>
</html>
