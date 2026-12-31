<?php
$comp = isset($company) && is_array($company) ? $company : array();
$r    = isset($r) && is_array($r) ? $r : array();

$com_name  = isset($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr  = isset($comp['full_address']) ? $comp['full_address'] : '';
$com_gst   = isset($comp['gstno']) ? $comp['gstno'] : '';
$com_mob   = isset($comp['mob1']) ? $comp['mob1'] : '';
$com_email = isset($comp['email']) ? $comp['email'] : '';
$logo_rel  = isset($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url  = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$fmt_dt = function($d) {
    return (!empty($d) && $d !== '0000-00-00') ? date('d-m-Y', strtotime($d)) : '-';
};

$ret_qty   = floatval($r['coil_weight']);
$rate      = floatval($r['unit_rate']);
$taxable   = round($ret_qty * $rate, 2);
$sgst_p    = floatval($r['itemsgst']);
$cgst_p    = floatval($r['itemcgst']);
$igst_p    = floatval($r['itemigst']);
$sgst_amt  = round($taxable * $sgst_p / 100, 2);
$cgst_amt  = round($taxable * $cgst_p / 100, 2);
$igst_amt  = round($taxable * $igst_p / 100, 2);
$gst_tot   = $sgst_amt + $cgst_amt + $igst_amt;
$grand_dn  = round($taxable + $gst_tot, 2);

$po_no     = !empty($r['linked_po_no']) ? $r['linked_po_no'] : (!empty($r['po_ref_no']) ? $r['po_ref_no'] : '-');
$po_dt     = $fmt_dt(isset($r['linked_po_date']) ? $r['linked_po_date'] : '');
$hsn       = !empty($r['inv_hsn']) ? $r['inv_hsn'] : (!empty($r['prod_hsn']) ? $r['prod_hsn'] : '-');
$heat_no   = !empty($r['heat_no']) ? $r['heat_no'] : (!empty($r['hdr_heat_no']) ? $r['hdr_heat_no'] : '-');
$scity     = implode(', ', array_filter(array($r['supplier_city'], $r['supplier_state'], $r['supplier_zip'])));
$is_ss     = (strtoupper((string)$r['material_type']) === 'SS');

// Helper to check observed vs min/max
$eval_param = function($obs, $min, $max = null) {
    if ($obs === null || $obs === '' || floatval($obs) == 0) return '-';
    $v = floatval($obs);
    if ($min !== null && $min !== '' && floatval($min) > 0 && $v < floatval($min)) return 'FAIL';
    if ($max !== null && $max !== '' && floatval($max) > 0 && $v > floatval($max)) return 'FAIL';
    return 'OK';
};

// Build mechanical check rows
$mech_rows = array(
    array('Diameter (mm)',
          ($r['dia_min'] > 0 || $r['dia_max'] > 0) ? (number_format(floatval($r['dia_min']), 3) . ' – ' . number_format(floatval($r['dia_max']), 3)) : '-',
          floatval($r['obs_dia']) > 0 ? number_format(floatval($r['obs_dia']), 3) : '-',
          $eval_param($r['obs_dia'], $r['dia_min'], $r['dia_max'])),
    array('Ovality (mm)', '≤ 0.015', floatval($r['ovality']) > 0 ? number_format(floatval($r['ovality']), 3) : '-', (floatval($r['ovality']) > 0.015 ? 'FAIL' : (floatval($r['ovality']) > 0 ? 'OK' : '-'))),
    array('Breaking Load (kgf)', '-', floatval($r['breaking_load_kgf']) > 0 ? number_format(floatval($r['breaking_load_kgf']), 2) : '-', '-'),
    array('UTS (kgf/mm² / MPa)',
          ($r['uts_min_kgf'] > 0 || $r['uts_max_kgf'] > 0) ? (number_format(floatval($r['uts_min_kgf']), 1) . ' – ' . number_format(floatval($r['uts_max_kgf']), 1) . ' kgf/mm²') : '-',
          floatval($r['uts_kgf_mm2']) > 0 ? (number_format(floatval($r['uts_kgf_mm2']), 1) . ' kgf/mm² (' . number_format(floatval($r['uts_mpa']), 0) . ' MPa)') : '-',
          $eval_param($r['uts_kgf_mm2'], $r['uts_min_kgf'], $r['uts_max_kgf'])),
    array('Torsion (Turns)', $r['torsion_min'] > 0 ? ('≥ ' . intval($r['torsion_min'])) : '-', intval($r['torsion_turns']) > 0 ? intval($r['torsion_turns']) : '-', $eval_param($r['torsion_turns'], $r['torsion_min'])),
    array('% Reduction of Area (%RA)', $r['ra_min'] > 0 ? ('≥ ' . number_format(floatval($r['ra_min']), 1) . '%') : '-', floatval($r['ra_per']) > 0 ? (number_format(floatval($r['ra_per']), 1) . '%') : '-', $eval_param($r['ra_per'], $r['ra_min'])),
    array('Zinc Coating (g/m²)', $is_ss ? 'N/A (SS)' : ($r['zinc_min'] > 0 ? ('≥ ' . number_format(floatval($r['zinc_min']), 1)) : '-'), $is_ss ? 'N/A' : (floatval($r['zinc_coating']) > 0 ? number_format(floatval($r['zinc_coating']), 1) : '-'), $is_ss ? 'N/A' : $eval_param($r['zinc_coating'], $r['zinc_min'])),
    array('Bend Test (Bends)', $r['bend_min'] > 0 ? ('≥ ' . intval($r['bend_min'])) : '-', intval($r['bend_test']) > 0 ? intval($r['bend_test']) : '-', $eval_param($r['bend_test'], $r['bend_min'])),
    array('Elongation (%)', $r['elong_min'] > 0 ? ('≥ ' . number_format(floatval($r['elong_min']), 1) . '%') : '-', floatval($r['elongation_pct']) > 0 ? (number_format(floatval($r['elongation_pct']), 1) . '%') : '-', $eval_param($r['elongation_pct'], $r['elong_min'])),
    array('Wrap / Adhesion Test', 'OK (No Crack/Peel)', $r['wrap_test'] ?: '-', ($r['wrap_test'] === 'Crack/Peel' ? 'FAIL' : ($r['wrap_test'] === 'OK' ? 'OK' : '-'))),
    array('Surface Condition', $is_ss ? 'Bright OK' : 'Smooth GI OK', $r['surface'] ?: '-', (in_array($r['surface'], array('Minor Rust', 'Scratches', 'Flaking/Dull'), true) ? 'FAIL' : 'OK')),
);

$has_chem = ($r['c_obs'] !== null || $r['mn_obs'] !== null || $r['si_obs'] !== null || $r['p_obs'] !== null || $r['s_obs'] !== null || $r['cr_obs'] !== null || $r['ni_obs'] !== null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Rejected Material Return Challan — <?php echo htmlspecialchars($r['return_challan_no'] ?: $r['coil_no']); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #e5e7eb; color: #111827;
        font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.38;
    }
    .no-print-bar {
        background: #1f2937; color: #fff; padding: 10px 18px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        position: sticky; top: 0; z-index: 100;
    }
    .no-print-bar button, .no-print-bar select {
        padding: 6px 13px; border-radius: 6px; border: 1px solid #4b5563;
        background: #374151; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer;
    }
    .no-print-bar button.primary { background: #e37209; border-color: #e37209; }
    .page {
        width: 210mm; min-height: 297mm; margin: 14px auto; padding: 11mm;
        background: #ffffff; box-shadow: 0 4px 18px rgba(0,0,0,0.12);
    }
    .hdr-tbl { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111827; margin-bottom: 9px; }
    .hdr-tbl td { vertical-align: middle; padding: 2px 4px 7px; }
    .doc-box {
        display: inline-block; border: 2px solid #111827; padding: 4px 10px;
        font-size: 11.5px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.4px;
        background: #ffffff; color: #111827;
    }
    .grid-2 { width: 100%; border-collapse: collapse; margin-bottom: 9px; }
    .grid-2 > tbody > tr > td { width: 50%; vertical-align: top; border: 1px solid #111827; padding: 6px 8px; }
    .sec-hd {
        font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
        border-bottom: 1px solid #9ca3af; padding-bottom: 2px; margin-bottom: 4px; color: #111827;
    }
    .kv { width: 100%; border-collapse: collapse; }
    .kv td { border: none; padding: 1.5px 2px; font-size: 10px; vertical-align: top; }
    .kv td.k { width: 44%; font-weight: 700; color: #374151; }

    /* Ink-saving White Headers & White Totals */
    .tbl { width: 100%; border-collapse: collapse; margin-bottom: 9px; font-size: 10px; }
    .tbl th, .tbl td { border: 1px solid #111827; padding: 4px 5px; vertical-align: middle; }
    .tbl th {
        background: #ffffff; color: #111827; font-weight: 800; text-transform: uppercase;
        font-size: 9px; border-bottom: 1.8px solid #111827; text-align: left;
    }
    .tbl tfoot td { font-weight: 800; border-top: 1.8px solid #111827; background: #ffffff; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }

    .fail-badge {
        display: inline-block; border: 1.5px solid #111827; padding: 0 5px; font-weight: 900;
        font-size: 9px; letter-spacing: 0.4px; background: #ffffff; color: #111827;
    }
    .reason-box {
        border: 1.5px solid #111827; padding: 6px 8px; margin-bottom: 9px; font-size: 10.5px;
    }
    .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 18px; }
    .sig-tbl td {
        width: 25%; text-align: center; padding: 26px 6px 4px;
        border: 1px solid #9ca3af; font-size: 9.5px; font-weight: 700;
    }
    .sub-hd {
        font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px;
        margin: 8px 0 4px; padding-bottom: 2px; border-bottom: 1.5px solid #111827;
    }

    @media print {
        body { background: #ffffff; }
        .no-print-bar { display: none !important; }
        .page { width: auto; min-height: auto; margin: 0; padding: 6mm; box-shadow: none; }
        @page { size: A4 portrait; margin: 6mm; }
    }
</style>
</head>
<body>

<div class="no-print-bar">
    <div><strong>Rejected RM Material Return Challan &amp; QC Report</strong> &bull; Coil <?php echo htmlspecialchars($r['coil_no']); ?> (<?php echo number_format($ret_qty, 2); ?> Kg)</div>
    <div style="display:flex;gap:8px;align-items:center;">
        <select id="copySel" onchange="document.getElementById('copyLbl').textContent=this.value;">
            <option value="ORIGINAL FOR SUPPLIER">Original for Supplier</option>
            <option value="DUPLICATE FOR TRANSPORTER">Duplicate for Transporter</option>
            <option value="TRIPLICATE FOR OFFICE / GATE">Triplicate for Office / Gate</option>
        </select>
        <button type="button" class="primary" onclick="window.print()">Print Return Challan</button>
        <button type="button" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <!-- Company Header -->
    <table class="hdr-tbl">
        <tr>
            <?php if ($logo_url !== ''): ?>
            <td style="width:14%;"><img src="<?php echo $logo_url; ?>" alt="Logo" style="max-height:54px;max-width:105px;"></td>
            <?php endif; ?>
            <td style="width:<?php echo $logo_url !== '' ? '52%' : '66%'; ?>;">
                <div style="font-size:16px;font-weight:900;"><?php echo htmlspecialchars($com_name); ?></div>
                <?php if ($com_addr !== ''): ?><div style="font-size:9.5px;color:#374151;"><?php echo nl2br(htmlspecialchars($com_addr)); ?></div><?php endif; ?>
                <div style="font-size:9.5px;margin-top:2px;">
                    <?php if ($com_gst !== ''): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($com_gst); ?> &nbsp;|&nbsp; <?php endif; ?>
                    <?php if ($com_mob !== ''): ?><strong>Ph:</strong> <?php echo htmlspecialchars($com_mob); ?> &nbsp;|&nbsp; <?php endif; ?>
                    <?php if ($com_email !== ''): ?><strong>Email:</strong> <?php echo htmlspecialchars($com_email); ?><?php endif; ?>
                </div>
            </td>
            <td style="width:34%;text-align:right;">
                <div class="doc-box">Material Return Challan</div>
                <div style="font-size:9.5px;font-weight:800;margin-top:3px;">REJECTED RM &amp; DEBIT NOTE ADVICE</div>
                <div id="copyLbl" style="font-size:9px;margin-top:2px;color:#374151;font-weight:700;">ORIGINAL FOR SUPPLIER</div>
            </td>
        </tr>
    </table>

    <!-- Supplier & Return/PO/Invoice Traceability -->
    <table class="grid-2">
        <tr>
            <td>
                <div class="sec-hd">Return To (Supplier Details)</div>
                <div style="font-size:11.5px;font-weight:800;margin-bottom:2px;"><?php echo htmlspecialchars($r['supplier_name'] ?: '-'); ?></div>
                <?php if (!empty($r['supplier_addr'])): ?><div><?php echo nl2br(htmlspecialchars($r['supplier_addr'])); ?></div><?php endif; ?>
                <?php if ($scity !== ''): ?><div><?php echo htmlspecialchars($scity); ?></div><?php endif; ?>
                <div style="margin-top:3px;">
                    <?php if (!empty($r['supplier_gst'])): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($r['supplier_gst']); ?><br><?php endif; ?>
                    <?php if (!empty($r['supplier_contact'])): ?><strong>Contact:</strong> <?php echo htmlspecialchars($r['supplier_contact']); ?><?php if (!empty($r['supplier_mob'])) echo ' (' . htmlspecialchars($r['supplier_mob']) . ')'; ?><br><?php endif; ?>
                    <?php if (!empty($r['supplier_email'])): ?><strong>Email:</strong> <?php echo htmlspecialchars($r['supplier_email']); ?><?php endif; ?>
                </div>
            </td>
            <td>
                <div class="sec-hd">Return Dispatch, PO, Invoice &amp; QC Reference</div>
                <table class="kv">
                    <tr><td class="k">Return Challan / RGP No.:</td><td><strong><?php echo htmlspecialchars($r['return_challan_no'] ?: '-'); ?></strong> &nbsp; Dt: <strong><?php echo $fmt_dt($r['return_date']); ?></strong></td></tr>
                    <tr><td class="k">Debit Note No.:</td><td><strong><?php echo htmlspecialchars($r['debit_note_no'] ?: '-'); ?></strong> &nbsp;|&nbsp; Veh: <strong><?php echo htmlspecialchars($r['return_vehicle_no'] ?: '-'); ?></strong></td></tr>
                    <tr><td class="k">Purchase Order (PO):</td><td><strong><?php echo htmlspecialchars($po_no); ?></strong><?php if ($po_dt !== '-') echo ' (Dt: ' . $po_dt . ')'; ?></td></tr>
                    <tr><td class="k">Purchase Invoice No.:</td><td><strong><?php echo htmlspecialchars($r['invoice_no'] ?: '-'); ?></strong> (Dt: <?php echo $fmt_dt($r['invoice_date']); ?>)</td></tr>
                    <tr><td class="k">Incoming RM QC No.:</td><td><strong><?php echo htmlspecialchars($r['rm_qc_no'] ?: '-'); ?></strong> (Dt: <?php echo $fmt_dt($r['inspection_date']); ?>)</td></tr>
                    <tr><td class="k">Supplier TC &amp; Heat No.:</td><td>TC: <strong><?php echo htmlspecialchars($r['tc_no'] ?: '-'); ?></strong> &nbsp;|&nbsp; Heat: <strong><?php echo htmlspecialchars($heat_no); ?></strong></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Returned Material & Debit Value Table -->
    <div class="sub-hd">1. Returned Raw Material Details &amp; Debit Note Calculation</div>
    <table class="tbl">
        <thead>
            <tr>
                <th class="c" style="width:4%;">#</th>
                <th style="width:23%;">RM Material / Grade</th>
                <th class="c" style="width:8%;">HSN</th>
                <th class="c" style="width:10%;">Coil No.</th>
                <th class="c" style="width:11%;">Heat No.</th>
                <th class="r" style="width:9%;">Invoiced Wt</th>
                <th class="r" style="width:10%;">Return Wt</th>
                <th class="r" style="width:8%;">Rate (₹)</th>
                <th class="r" style="width:9%;">Basic (₹)</th>
                <th class="r" style="width:8%;">GST (₹)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="c">1</td>
                <td>
                    <strong><?php echo htmlspecialchars($r['product_name']); ?></strong>
                    <div style="font-size:9px;color:#374151;"><?php echo htmlspecialchars($r['material_type'] . ($r['grade_name'] ? ' • Grade ' . $r['grade_name'] : '') . ($r['nominal_dia'] > 0 ? ' • ' . number_format(floatval($r['nominal_dia']), 2) . ' mm' : '')); ?></div>
                </td>
                <td class="c"><?php echo htmlspecialchars($hsn); ?></td>
                <td class="c"><strong><?php echo htmlspecialchars($r['coil_no']); ?></strong></td>
                <td class="c"><?php echo htmlspecialchars($heat_no); ?></td>
                <td class="r"><?php echo number_format(floatval($r['invoiced_qty']), 2); ?> Kg</td>
                <td class="r"><strong style="font-size:11px;"><?php echo number_format($ret_qty, 2); ?> Kg</strong></td>
                <td class="r"><?php echo number_format($rate, 2); ?></td>
                <td class="r"><strong><?php echo number_format($taxable, 2); ?></strong></td>
                <td class="r">
                    <?php echo number_format($gst_tot, 2); ?>
                    <div style="font-size:8.5px;color:#374151;"><?php echo ($igst_p > 0) ? ('IGST ' . $igst_p . '%') : (($sgst_p + $cgst_p) > 0 ? ('S' . $sgst_p . '+C' . $cgst_p . '%') : '0%'); ?></div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="6" class="r">Total Rejected Material Returned:</td>
                <td class="r"><?php echo number_format($ret_qty, 2); ?> Kg</td>
                <td class="r">Total Debit:</td>
                <td colspan="2" class="r" style="font-size:11.5px;">₹<?php echo number_format($grand_dn, 2); ?></td>
            </tr>
        </tfoot>
    </table>

    <!-- Rejection Reason Box -->
    <div class="reason-box">
        <strong>Rejection Reason / QC Disposition:</strong>
        <?php echo htmlspecialchars($r['reject_reason'] ?: $r['remarks'] ?: 'Failed Incoming RM QC Inspection'); ?>
        <?php if (intval($r['was_deviation']) === 1): ?>
            &nbsp;<span class="fail-badge">ORIGINALLY DEVIATION — FAILED ON SHOP FLOOR</span>
        <?php endif; ?>
        <?php if (!empty($r['return_remarks'])): ?>
            <div style="margin-top:3px;font-size:10px;color:#374151;"><strong>Return / Dispatch Note:</strong> <?php echo htmlspecialchars($r['return_remarks']); ?></div>
        <?php endif; ?>
    </div>

    <!-- Incoming QC Test Report -->
    <div class="sub-hd">2. Incoming QC Test Report (Inspection Proof — <?php echo htmlspecialchars($r['rm_qc_no']); ?> | Inspector: <?php echo htmlspecialchars($r['inspector_name'] ?: 'QC Dept'); ?>)</div>

    <?php if ($has_chem): ?>
    <table class="tbl" style="margin-bottom:7px;">
        <thead>
            <tr>
                <th style="width:18%;">TC Chemical (%)</th>
                <th class="c">C %</th>
                <th class="c">Mn %</th>
                <th class="c">Si %</th>
                <th class="c">P %</th>
                <th class="c">S %</th>
                <?php if ($is_ss): ?><th class="c">Cr %</th><th class="c">Ni %</th><?php endif; ?>
                <th class="c">Chem Result</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Grade Spec (Min–Max)</strong></td>
                <td class="c"><?php echo ($r['c_min'] !== null ? $r['c_min'] : '0') . '–' . ($r['c_max'] !== null ? $r['c_max'] : '-'); ?></td>
                <td class="c"><?php echo ($r['mn_min'] !== null ? $r['mn_min'] : '0') . '–' . ($r['mn_max'] !== null ? $r['mn_max'] : '-'); ?></td>
                <td class="c"><?php echo ($r['si_min'] !== null ? $r['si_min'] : '0') . '–' . ($r['si_max'] !== null ? $r['si_max'] : '-'); ?></td>
                <td class="c"><?php echo ($r['p_min'] !== null ? $r['p_min'] : '0') . '–' . ($r['p_max'] !== null ? $r['p_max'] : '-'); ?></td>
                <td class="c"><?php echo ($r['s_min'] !== null ? $r['s_min'] : '0') . '–' . ($r['s_max'] !== null ? $r['s_max'] : '-'); ?></td>
                <?php if ($is_ss): ?>
                <td class="c"><?php echo ($r['cr_min'] !== null ? $r['cr_min'] : '-') . '–' . ($r['cr_max'] !== null ? $r['cr_max'] : '-'); ?></td>
                <td class="c"><?php echo ($r['ni_min'] !== null ? $r['ni_min'] : '-') . '–' . ($r['ni_max'] !== null ? $r['ni_max'] : '-'); ?></td>
                <?php endif; ?>
                <td class="c" rowspan="2"><strong><?php echo htmlspecialchars($r['chem_status'] ?: 'Pass'); ?></strong></td>
            </tr>
            <tr>
                <td><strong>TC Observed</strong></td>
                <td class="c"><?php echo $r['c_obs'] !== null ? $r['c_obs'] : '-'; ?></td>
                <td class="c"><?php echo $r['mn_obs'] !== null ? $r['mn_obs'] : '-'; ?></td>
                <td class="c"><?php echo $r['si_obs'] !== null ? $r['si_obs'] : '-'; ?></td>
                <td class="c"><?php echo $r['p_obs'] !== null ? $r['p_obs'] : '-'; ?></td>
                <td class="c"><?php echo $r['s_obs'] !== null ? $r['s_obs'] : '-'; ?></td>
                <?php if ($is_ss): ?>
                <td class="c"><?php echo $r['cr_obs'] !== null ? $r['cr_obs'] : '-'; ?></td>
                <td class="c"><?php echo $r['ni_obs'] !== null ? $r['ni_obs'] : '-'; ?></td>
                <?php endif; ?>
            </tr>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Physical & Mechanical Test Table -->
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:32%;">Physical / Mechanical Parameter</th>
                <th style="width:28%;">Required Spec Limit</th>
                <th style="width:28%;">Observed Value (Coil <?php echo htmlspecialchars($r['coil_no']); ?>)</th>
                <th class="c" style="width:12%;">Result</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($mech_rows as $mr): ?>
            <tr>
                <td><strong><?php echo $mr[0]; ?></strong></td>
                <td><?php echo htmlspecialchars((string)$mr[1]); ?></td>
                <td><strong><?php echo htmlspecialchars((string)$mr[2]); ?></strong></td>
                <td class="c">
                    <?php if ($mr[3] === 'FAIL'): ?>
                        <span class="fail-badge">FAIL</span>
                    <?php else: ?>
                        <?php echo htmlspecialchars((string)$mr[3]); ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="font-size:9.5px;color:#374151;margin-top:4px;">
        <strong>Note to Supplier:</strong> The above rejected raw material coil has been held out of Store Stock and is being returned herewith against Invoice <strong><?php echo htmlspecialchars($r['invoice_no']); ?></strong> (PO <strong><?php echo htmlspecialchars($po_no); ?></strong>). Kindly issue Credit Note / Replacement material at the earliest.
    </div>

    <!-- Signatures -->
    <table class="sig-tbl">
        <tr>
            <td>Prepared By<br>(QC Department)</td>
            <td>Dispatched By<br>(Store / Security Gate)</td>
            <td>Transporter / Driver Sign<br>(Veh: <?php echo htmlspecialchars($r['return_vehicle_no'] ?: '________'); ?>)</td>
            <td>Received By Supplier<br>(Sign &amp; Stamp)</td>
        </tr>
    </table>
</div>

<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
