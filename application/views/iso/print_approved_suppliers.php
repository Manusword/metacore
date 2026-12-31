<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-FRM-06';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list    = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$next_rev_dt = date('d-m-Y', strtotime('+1 year'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Approved Supplier List'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #111; font-size: 11.5px; line-height: 1.45;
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
        background: #fff; padding: 14mm 14mm 16mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        page-break-after: always;
    }
    .page:last-child { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .hdr-title { font-size: 16px; font-weight: 800; text-align: center; }
    .hdr-sub { font-size: 10px; text-align: center; color: #475569; margin-top: 2px; }
    h3.sec {
        font-size: 12.5px; font-weight: 800; margin: 12px 0 5px;
        border-bottom: 1.5px solid #1e293b; padding-bottom: 2px; text-transform: uppercase;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 6px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; text-align: center; }
    .ctr { text-align: center; }
    ul.clean { margin: 4px 0 10px 18px; padding: 0; font-size: 11px; }
    ul.clean li { margin-bottom: 4px; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 26px; font-size: 11px; }
    table.sig td { border: 1px solid #222; width: 33.33%; padding: 6px 8px; vertical-align: top; }
    table.sig .lbl { font-weight: 700; background: #f1f5f9; }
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
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Approved Supplier List</strong> (ISO 9001:2015 Clause 8.4)</span>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- PAGE 1 -->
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
                <div class="hdr-title">APPROVED SUPPLIER LIST</div>
                <div class="hdr-sub">Quality Management System (ISO 9001:2015 — Clause 8.4)</div>
            </td>
            <td style="width:28%;font-size:9.8px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 1 of 2
            </td>
        </tr>
    </table>

    <h3 class="sec">1. Purpose</h3>
    <p style="margin:0 0 8px;">To maintain a controlled list of approved suppliers capable of consistently supplying fine wire raw materials (SS G304 &amp; GI 38B/51A/52B/62A/62B), spools, packing items, and services meeting <?php echo htmlspecialchars($comp_name); ?> quality and delivery requirements.</p>

    <h3 class="sec">2. Scope</h3>
    <p style="margin:0 0 8px;">Applicable to all external providers supplying raw material, consumables, calibration services, and subcontracted processes used in wire rope and strand manufacturing.</p>

    <h3 class="sec">3. Approved Supplier Register (Live ERP Master)</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:5%;">Sr.</th>
                <th style="width:24%;">Supplier Name</th>
                <th style="width:15%;">Material Supplied</th>
                <th style="width:16%;">Contact Person</th>
                <th style="width:10%;">Status</th>
                <th style="width:10%;">Approval Date</th>
                <th style="width:10%;">Next Review</th>
                <th style="width:10%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($list)): ?>
            <tr><td colspan="8" class="ctr" style="padding:14px;">No active suppliers found in ERP master.</td></tr>
        <?php else: $i = 1; foreach ($list as $sp):
            $cp = trim((string)($sp['con_name1'] ?? ''));
            $ph = trim((string)($sp['con_mob1'] ?? ($sp['telphone'] ?? '')));
            $contact = trim($cp . ($cp && $ph ? ' / ' : '') . $ph);
        ?>
            <tr>
                <td class="ctr"><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars((string)($sp['name'] ?? '')); ?></strong><?php if (!empty($sp['city'])): ?><br><span style="color:#475569;font-size:9px;"><?php echo htmlspecialchars($sp['city']); ?></span><?php endif; ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($sp['product_type'] ?? 'RM Wire')); ?></td>
                <td><?php echo htmlspecialchars($contact ?: '—'); ?></td>
                <td class="ctr"><strong><?php echo htmlspecialchars((string)($sp['status'] ?? 'Active')); ?></strong></td>
                <td class="ctr"><?php echo htmlspecialchars($eff_dt); ?></td>
                <td class="ctr"><?php echo htmlspecialchars($next_rev_dt); ?></td>
                <td class="ctr"><?php echo htmlspecialchars(!empty($sp['approved_no']) ? $sp['approved_no'] : 'Satisfactory'); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<!-- PAGE 2 -->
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
                <div class="hdr-title">APPROVED SUPPLIER LIST</div>
                <div class="hdr-sub">Evaluation Criteria &amp; Controlled Approvals</div>
            </td>
            <td style="width:28%;font-size:9.8px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 2 of 2
            </td>
        </tr>
    </table>

    <h3 class="sec">4. Responsibility</h3>
    <ul class="clean">
        <li><strong>Purchase Department:</strong> Updating supplier records, collecting MTC/test certificates, and procuring only from approved suppliers.</li>
        <li><strong>Quality Department (QC):</strong> Monitoring incoming inspection performance and conducting periodic supplier evaluation.</li>
        <li><strong>Management / GM:</strong> Reviewing and approving additions, removals, or conditional approvals on the list.</li>
    </ul>

    <h3 class="sec">5. Criteria for Supplier Approval</h3>
    <ul class="clean">
        <li><strong>Product Quality (40%):</strong> Compliance with dimensional tolerance (0.30–0.60 mm), surface finish, zinc/SS grade, and mill test certificate (MTC).</li>
        <li><strong>Delivery Performance (25%):</strong> On-time delivery and completeness against purchase orders.</li>
        <li><strong>Pricing &amp; Commercial Terms (15%):</strong> Competitiveness, transparency, and credit support.</li>
        <li><strong>Responsiveness (10%):</strong> Prompt communication and corrective action on quality or quantity issues.</li>
        <li><strong>Documentation &amp; Statutory Compliance (10%):</strong> Proper GST invoice, packing list, lot traceability, and test reports.</li>
    </ul>

    <h3 class="sec">6. Related Documents</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:24%;">Document No.</th>
                <th style="width:52%;">Document Title</th>
                <th style="width:24%;">Retention / Review</th>
            </tr>
        </thead>
        <tbody>
            <tr><td class="ctr">MCI-QMS-PUR-01</td><td>Raw Material Purchase Details Register</td><td class="ctr">3 Years / Continuous</td></tr>
            <tr><td class="ctr">MCI-QMS-FRM-07</td><td>Supplier Evaluation Form</td><td class="ctr">3 Years / Half-Yearly</td></tr>
            <tr><td class="ctr">MCI-QMS-FRM-08</td><td>Incoming Material Inspection Report</td><td class="ctr">3 Years / Per Receipt</td></tr>
            <tr><td class="ctr">MCI-QMS-WI-01</td><td>Work Instruction — Raw Material Receipt</td><td class="ctr">Controlled Copy</td></tr>
            <tr><td class="ctr">MCI-QMS-PFD-01</td><td>Process Flow Chart</td><td class="ctr">Controlled Copy</td></tr>
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td class="lbl">Prepared By</td>
            <td class="lbl">Reviewed By</td>
            <td class="lbl">Approved By</td>
        </tr>
        <tr>
            <td class="spc">Purchase / QMS Coordinator<br>Sign &amp; Date: _______________</td>
            <td class="spc">Quality Head / QMR<br>Sign &amp; Date: _______________</td>
            <td class="spc">Managing Director / GM<br>Sign &amp; Date: _______________</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
