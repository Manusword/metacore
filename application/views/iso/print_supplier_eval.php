<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-FRM-07';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sup_list = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$sel_sid  = intval($supplier_id ?? 0);
$ev       = (isset($eval) && is_array($eval)) ? $eval : array();
$sup      = !empty($ev['supplier']) ? $ev['supplier'] : array();

$q_marks   = isset($ev['q_marks']) ? floatval($ev['q_marks']) : 0;
$d_marks   = isset($ev['d_marks']) ? floatval($ev['d_marks']) : 0;
$p_marks   = isset($ev['p_marks']) ? floatval($ev['p_marks']) : 0;
$r_marks   = isset($ev['r_marks']) ? floatval($ev['r_marks']) : 0;
$doc_marks = isset($ev['doc_marks']) ? floatval($ev['doc_marks']) : 0;
$total     = isset($ev['total']) ? floatval($ev['total']) : 0;

$has_sup   = !empty($sup);
$is_app    = $has_sup && $total >= 75;
$is_cond   = $has_sup && $total >= 60 && $total < 75;
$is_rej    = $has_sup && $total < 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Supplier Evaluation Form'); ?></title>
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
        flex-wrap: wrap; gap: 10px;
    }
    .toolbar form { display: flex; align-items: center; gap: 8px; margin: 0; flex-wrap: wrap; }
    .toolbar select {
        padding: 5px 10px; border-radius: 4px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 12px; min-width: 240px;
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
        font-size: 12px; font-weight: 800; margin: 12px 0 5px;
        border-bottom: 1.5px solid #1e293b; padding-bottom: 2px; text-transform: uppercase;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.8px; margin-bottom: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 6px 8px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; text-align: center; }
    .ctr { text-align: center; }
    .chk-row { display: flex; gap: 26px; margin: 10px 0 14px; font-weight: 700; font-size: 12px; }
    .box {
        display: inline-block; width: 15px; height: 15px; border: 1.5px solid #111;
        text-align: center; line-height: 12px; margin-right: 6px; font-size: 12px;
    }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 24px; font-size: 11px; }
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
    <strong><?php echo htmlspecialchars($doc_no); ?> — Supplier Evaluation Form</strong>
    <form method="get" action="">
        <label style="font-size:11.5px;color:#cbd5e1;">Select Supplier:</label>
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
                <div class="hdr-title">SUPPLIER EVALUATION FORM</div>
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

    <h3 class="sec">1. Supplier Information</h3>
    <table class="tbl">
        <tr>
            <td style="width:22%;font-weight:700;background:#f8fafc;">Supplier Name</td>
            <td style="width:28%;"><?php echo htmlspecialchars((string)($sup['name'] ?? '')); ?></td>
            <td style="width:22%;font-weight:700;background:#f8fafc;">Evaluation Date</td>
            <td style="width:28%;"><?php echo date('d-m-Y'); ?></td>
        </tr>
        <tr>
            <td style="font-weight:700;background:#f8fafc;">Contact Person</td>
            <td><?php echo htmlspecialchars((string)($sup['con_name1'] ?? '')); ?></td>
            <td style="font-weight:700;background:#f8fafc;">Phone / Email</td>
            <td><?php echo htmlspecialchars(trim((string)($sup['con_mob1'] ?? ($sup['telphone'] ?? '')) . (!empty($sup['email']) ? ' / ' . $sup['email'] : ''))); ?></td>
        </tr>
        <tr>
            <td style="font-weight:700;background:#f8fafc;">Material Supplied</td>
            <td><?php echo htmlspecialchars((string)($sup['product_type'] ?? '')); ?></td>
            <td style="font-weight:700;background:#f8fafc;">City / Approval No.</td>
            <td><?php echo htmlspecialchars(trim((string)($sup['city'] ?? '') . (!empty($sup['approved_no']) ? ' (' . $sup['approved_no'] . ')' : ''))); ?></td>
        </tr>
    </table>

    <h3 class="sec">2. Live ERP Performance Snapshot</h3>
    <table class="tbl">
        <tr>
            <th style="width:25%;">Total POs Issued</th>
            <th style="width:25%;">Invoices Received</th>
            <th style="width:25%;">QC Coils / Lots Tested</th>
            <th style="width:25%;">QC Rejections</th>
        </tr>
        <tr>
            <td class="ctr"><strong><?php echo $has_sup ? intval($ev['po_cnt'] ?? 0) : '—'; ?></strong></td>
            <td class="ctr"><strong><?php echo $has_sup ? intval($ev['inv_cnt'] ?? 0) : '—'; ?></strong></td>
            <td class="ctr"><strong><?php echo $has_sup ? intval($ev['lot_tot'] ?? 0) : '—'; ?></strong></td>
            <td class="ctr"><strong><?php echo $has_sup ? intval($ev['lot_fail'] ?? 0) : '—'; ?></strong></td>
        </tr>
    </table>

    <h3 class="sec">3. Evaluation Criteria &amp; Scoring</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:7%;">Sr.</th>
                <th style="width:45%;">Evaluation Parameter</th>
                <th style="width:16%;">Max Marks</th>
                <th style="width:16%;">Marks Scored</th>
                <th style="width:16%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="ctr">1</td>
                <td><strong>Product Quality</strong> (Dia, Finish, Grade, MTC &amp; QC Pass Rate)</td>
                <td class="ctr">40</td>
                <td class="ctr"><strong><?php echo $has_sup ? $q_marks : ''; ?></strong></td>
                <td class="ctr"><?php echo $has_sup ? (intval($ev['lot_fail'] ?? 0) === 0 ? 'Good' : 'Monitor') : ''; ?></td>
            </tr>
            <tr>
                <td class="ctr">2</td>
                <td><strong>Delivery Performance</strong> (On-time &amp; Complete against PO)</td>
                <td class="ctr">25</td>
                <td class="ctr"><strong><?php echo $has_sup ? $d_marks : ''; ?></strong></td>
                <td class="ctr"><?php echo $has_sup ? ($d_marks >= 20 ? 'On Time' : 'Delayed') : ''; ?></td>
            </tr>
            <tr>
                <td class="ctr">3</td>
                <td><strong>Price &amp; Commercial Terms</strong> (Competitiveness &amp; Credit)</td>
                <td class="ctr">15</td>
                <td class="ctr"><strong><?php echo $has_sup ? $p_marks : ''; ?></strong></td>
                <td class="ctr"><?php echo $has_sup ? 'Competitive' : ''; ?></td>
            </tr>
            <tr>
                <td class="ctr">4</td>
                <td><strong>Responsiveness</strong> (Communication &amp; Issue Resolution)</td>
                <td class="ctr">10</td>
                <td class="ctr"><strong><?php echo $has_sup ? $r_marks : ''; ?></strong></td>
                <td class="ctr"><?php echo $has_sup ? 'Prompt' : ''; ?></td>
            </tr>
            <tr>
                <td class="ctr">5</td>
                <td><strong>Documentation &amp; Compliance</strong> (GST, Invoice, Test Certs)</td>
                <td class="ctr">10</td>
                <td class="ctr"><strong><?php echo $has_sup ? $doc_marks : ''; ?></strong></td>
                <td class="ctr"><?php echo $has_sup ? 'Complete' : ''; ?></td>
            </tr>
            <tr style="background:#f1f5f9;font-weight:800;">
                <td colspan="2" style="text-align:right;">TOTAL SCORE</td>
                <td class="ctr">100</td>
                <td class="ctr" style="font-size:13px;"><?php echo $has_sup ? $total : ''; ?></td>
                <td class="ctr"><?php echo $has_sup ? ($is_app ? 'APPROVED' : ($is_cond ? 'CONDITIONAL' : 'REJECTED')) : ''; ?></td>
            </tr>
        </tbody>
    </table>

    <div style="font-size:10px;color:#475569;margin-top:4px;">
        <strong>Rating Scale:</strong> 75 – 100: Approved Supplier &nbsp;|&nbsp; 60 – 74: Conditionally Approved (Improvement Plan Required) &nbsp;|&nbsp; Below 60: Rejected / Disqualified
    </div>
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
                <div class="hdr-title">SUPPLIER EVALUATION FORM</div>
                <div class="hdr-sub">Approval Decision &amp; Corrective Action Plan</div>
            </td>
            <td style="width:28%;font-size:9.8px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Page:</strong> 2 of 2
            </td>
        </tr>
    </table>

    <h3 class="sec">4. Overall Evaluation Status</h3>
    <div class="chk-row">
        <span><span class="box"><?php echo $is_app ? '✓' : ''; ?></span>Approved</span>
        <span><span class="box"><?php echo $is_cond ? '✓' : ''; ?></span>Conditionally Approved</span>
        <span><span class="box"><?php echo $is_rej ? '✓' : ''; ?></span>Rejected</span>
    </div>

    <h3 class="sec">5. Observations / Non-Conformities</h3>
    <div style="border:1px solid #222;min-height:95px;padding:8px;font-size:10.5px;margin-bottom:14px;">
        <?php if ($has_sup && intval($ev['lot_fail'] ?? 0) > 0): ?>
            <?php echo intval($ev['lot_fail']); ?> raw material coil/lot rejection(s) recorded during incoming QC inspection. Supplier advised to tighten diameter/surface inspection prior to dispatch.
        <?php endif; ?>
    </div>

    <h3 class="sec">6. Corrective Action Plan (If Required)</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:8%;">Sr.</th>
                <th style="width:40%;">Issue / Gap Identified</th>
                <th style="width:28%;">Action Required</th>
                <th style="width:12%;">Target Date</th>
                <th style="width:12%;">Status</th>
            </tr>
        </thead>
        <tbody>
            <tr><td class="ctr" style="height:36px;">1</td><td></td><td></td><td></td><td></td></tr>
            <tr><td class="ctr" style="height:36px;">2</td><td></td><td></td><td></td><td></td></tr>
            <tr><td class="ctr" style="height:36px;">3</td><td></td><td></td><td></td><td></td></tr>
        </tbody>
    </table>

    <h3 class="sec">7. Next Review Date</h3>
    <p style="margin:6px 0 18px;font-size:11.5px;">Scheduled Re-evaluation Date: <strong><?php echo date('d-m-Y', strtotime('+6 months')); ?></strong> (Half-Yearly Review)</p>

    <table class="sig">
        <tr>
            <td class="lbl">Evaluated By (Purchase)</td>
            <td class="lbl">Reviewed By (Quality / QMR)</td>
            <td class="lbl">Approved By (GM / MD)</td>
        </tr>
        <tr>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
