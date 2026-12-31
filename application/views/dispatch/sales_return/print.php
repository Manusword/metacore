<?php
$comp = isset($company) && is_array($company) ? $company : array();
$h    = isset($hdr) && is_array($hdr) ? $hdr : array();
$its  = isset($items) && is_array($items) ? $items : array();

$com_name  = isset($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr  = isset($comp['full_address']) ? $comp['full_address'] : '';
$com_gst   = isset($comp['gstno']) ? $comp['gstno'] : '';
$com_mob   = isset($comp['mob1']) ? $comp['mob1'] : '';
$com_email = isset($comp['email']) ? $comp['email'] : '';
$logo_rel  = isset($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url  = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$fmt_dt = function($d) { return (!empty($d) && $d !== '0000-00-00') ? date('d-m-Y', strtotime($d)) : '-'; };
$is_cn = !empty($h['credit_note_no']);
$doc_title = $is_cn ? 'SALES RETURN / GST CREDIT NOTE' : 'CUSTOMER SALES RETURN NOTE (SRN)';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($h['srn_no']); ?> — Sales Return / Credit Note</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #e5e7eb; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.4; }
    .no-print { background: #1f2937; color: #fff; padding: 10px 18px; display: flex; justify-content: space-between; align-items: center; position: sticky; top: 0; z-index: 99; }
    .no-print button { padding: 6px 14px; border-radius: 6px; border: 1px solid #4b5563; background: #374151; color: #fff; font-weight: 700; cursor: pointer; }
    .no-print button.primary { background: #e37209; border-color: #e37209; }
    .page { width: 210mm; min-height: 297mm; margin: 14px auto; padding: 11mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,0.12); }
    .hdr-tbl { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111827; margin-bottom: 10px; }
    .hdr-tbl td { vertical-align: middle; padding: 2px 4px 7px; }
    .doc-box { display: inline-block; border: 2px solid #111827; padding: 5px 10px; font-size: 11.5px; font-weight: 900; text-transform: uppercase; background: #fff; }
    .grid-2 { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .grid-2 > tbody > tr > td { width: 50%; vertical-align: top; border: 1px solid #111827; padding: 6px 8px; }
    .sec-hd { font-size: 9.5px; font-weight: 800; text-transform: uppercase; border-bottom: 1px solid #9ca3af; padding-bottom: 2px; margin-bottom: 4px; }
    .kv { width: 100%; border-collapse: collapse; }
    .kv td { border: none; padding: 1.5px 2px; font-size: 10px; }
    .kv td.k { width: 44%; font-weight: 700; color: #374151; }
    .tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10px; }
    .tbl th, .tbl td { border: 1px solid #111827; padding: 5px; vertical-align: top; }
    .tbl th { background: #ffffff; color: #111827; font-weight: 800; text-transform: uppercase; font-size: 9px; border-bottom: 1.8px solid #111827; text-align: left; }
    .tbl tfoot td { font-weight: 800; border-top: 1.8px solid #111827; background: #ffffff; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }
    .fin-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    .fin-tbl td { border: 1px solid #111827; padding: 4px 7px; }
    .fin-tbl tr.grand td { font-size: 12px; font-weight: 900; border-top: 2px solid #111827; background: #ffffff; }
    .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 26px; }
    .sig-tbl td { width: 33.33%; text-align: center; padding: 28px 8px 4px; border: 1px solid #9ca3af; font-size: 9.5px; font-weight: 700; }
    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .page { width: auto; min-height: auto; margin: 0; padding: 6mm; box-shadow: none; }
        @page { size: A4 portrait; margin: 6mm; }
    }
</style>
</head>
<body>
<div class="no-print">
    <div><strong><?php echo $doc_title; ?></strong> &bull; <?php echo htmlspecialchars($h['srn_no']); ?> <?php if ($is_cn) echo '/ ' . htmlspecialchars($h['credit_note_no']); ?></div>
    <div style="display:flex;gap:8px;">
        <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
        <button type="button" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <table class="hdr-tbl">
        <tr>
            <?php if ($logo_url !== ''): ?><td style="width:14%;"><img src="<?php echo $logo_url; ?>" style="max-height:54px;max-width:105px;"></td><?php endif; ?>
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
                <div class="doc-box"><?php echo $is_cn ? 'Credit Note / SRN' : 'Sales Return Note'; ?></div>
                <div style="font-size:9.5px;margin-top:4px;font-weight:700;">
                    Scope: <?php echo htmlspecialchars($h['return_scope']); ?><br>
                    Status: <?php echo htmlspecialchars($h['material_status']); ?>
                </div>
            </td>
        </tr>
    </table>

    <table class="grid-2">
        <tr>
            <td>
                <div class="sec-hd">Customer Details</div>
                <div style="font-size:11.5px;font-weight:800;"><?php echo htmlspecialchars($h['customer_name']); ?></div>
                <?php if (!empty($h['customer_address'])): ?><div><?php echo nl2br(htmlspecialchars($h['customer_address'])); ?></div><?php endif; ?>
                <?php if (!empty($h['customer_city'])): ?><div><?php echo htmlspecialchars(trim($h['customer_city'] . (!empty($h['customer_state']) ? ', ' . $h['customer_state'] : ''))); ?></div><?php endif; ?>
                <div style="margin-top:3px;">
                    <?php if (!empty($h['customer_gst'])): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($h['customer_gst']); ?><br><?php endif; ?>
                    <?php if (!empty($h['customer_phone'])): ?><strong>Phone:</strong> <?php echo htmlspecialchars($h['customer_phone']); ?><?php endif; ?>
                </div>
            </td>
            <td>
                <div class="sec-hd">Return, Credit Note &amp; Pickup Reference</div>
                <table class="kv">
                    <tr><td class="k">Sales Return No. &amp; Date:</td><td><strong><?php echo htmlspecialchars($h['srn_no']); ?></strong> (<?php echo $fmt_dt($h['return_date']); ?>)</td></tr>
                    <?php if ($is_cn): ?>
                    <tr><td class="k">Credit Note No. &amp; Date:</td><td><strong><?php echo htmlspecialchars($h['credit_note_no']); ?></strong> (<?php echo $fmt_dt($h['credit_note_date']); ?>)</td></tr>
                    <?php endif; ?>
                    <tr><td class="k">Original Sales Invoice:</td><td><strong>#<?php echo htmlspecialchars($h['dispatch_no']); ?></strong> (Dt: <?php echo $fmt_dt($h['invoice_date']); ?>)</td></tr>
                    <tr><td class="k">Resolution / Payment:</td><td><strong><?php echo htmlspecialchars($h['resolution_type']); ?></strong> &bull; <?php echo htmlspecialchars($h['payment_status']); ?></td></tr>
                    <tr><td class="k">Settlement Status:</td><td><strong><?php echo htmlspecialchars($h['settlement_mode']); ?></strong></td></tr>
                    <tr><td class="k">Pickup Veh / Gate Pass:</td><td><?php echo htmlspecialchars($h['pickup_vehicle_no'] ?: '-'); ?><?php if (!empty($h['received_gate_pass'])) echo ' | GP: ' . htmlspecialchars($h['received_gate_pass']); ?></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th class="c" style="width:4%;">#</th>
                <th style="width:24%;">Returned FG Product &amp; Grade</th>
                <th class="c" style="width:8%;">HSN</th>
                <th style="width:12%;">Spools</th>
                <th class="r" style="width:9%;">Orig Qty</th>
                <th class="r" style="width:9%;">Return Qty</th>
                <th class="r" style="width:8%;">Rate (₹)</th>
                <th class="r" style="width:10%;">Amount (₹)</th>
                <th style="width:16%;">Reported Kami / Defect</th>
            </tr>
        </thead>
        <tbody>
            <?php $sn = 1; foreach ($its as $it): ?>
            <tr>
                <td class="c"><?php echo $sn++; ?></td>
                <td><strong><?php echo htmlspecialchars($it['product_name']); ?></strong><?php if (!empty($it['grade_name'])) echo ' &mdash; ' . htmlspecialchars($it['grade_name']); ?></td>
                <td class="c"><?php echo htmlspecialchars($it['hsn'] ?: '7312'); ?></td>
                <td><?php echo htmlspecialchars($it['returned_spool_nos'] ?: '-'); ?></td>
                <td class="r"><?php echo number_format(floatval($it['dispatched_qty']), 2); ?></td>
                <td class="r"><strong><?php echo number_format(floatval($it['return_qty']), 2); ?></strong></td>
                <td class="r"><?php echo number_format(floatval($it['rate']), 2); ?></td>
                <td class="r"><strong><?php echo number_format(floatval($it['amount']), 2); ?></strong></td>
                <td><strong><?php echo htmlspecialchars($it['defect_category']); ?></strong><?php if (!empty($it['defect_details'])) echo '<div style="font-size:9px;">' . htmlspecialchars($it['defect_details']) . '</div>'; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="r">Total Returned Quantity:</td>
                <td class="r"><?php echo number_format(floatval($h['total_return_qty']), 2); ?> Kg</td>
                <td class="r">Taxable:</td>
                <td class="r">₹<?php echo number_format(floatval($h['taxable_amount']), 2); ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <table style="width:100%;border-collapse:collapse;">
        <tr>
            <td style="width:58%;vertical-align:top;padding-right:10px;">
                <div style="border:1px solid #9ca3af;padding:6px 8px;margin-bottom:7px;font-size:10px;">
                    <strong>Material Location &amp; Quarantine Status:</strong> <?php echo htmlspecialchars($h['material_status']); ?><br>
                    <?php if ($h['material_status'] === 'Received at Factory'): ?>
                        Received Date: <strong><?php echo $fmt_dt($h['received_date']); ?></strong> | Net Wt: <strong><?php echo number_format(floatval($h['received_net_wt']), 2); ?> Kg</strong>
                        <?php if (!empty($h['received_remarks'])) echo '<br>' . htmlspecialchars($h['received_remarks']); ?>
                    <?php else: ?>
                        Pickup Requested: <strong><?php echo $fmt_dt($h['pickup_requested_date']); ?></strong> | Transporter: <?php echo htmlspecialchars($h['pickup_transporter'] ?: '-'); ?>
                    <?php endif; ?>
                </div>
                <?php if (floatval($h['refund_amount']) > 0): ?>
                <div style="border:1.5px solid #111827;padding:6px 8px;margin-bottom:7px;font-size:10px;">
                    <strong>Refund Paid Details:</strong> ₹<?php echo number_format(floatval($h['refund_amount']), 2); ?> on <?php echo $fmt_dt($h['refund_date']); ?> via <?php echo htmlspecialchars($h['refund_mode']); ?>
                    <?php if (!empty($h['refund_ref_no'])) echo ' (Ref: ' . htmlspecialchars($h['refund_ref_no']) . ')'; ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($h['remarks'])): ?>
                <div style="border:1px solid #9ca3af;padding:6px 8px;font-size:10px;"><strong>Remarks:</strong> <?php echo nl2br(htmlspecialchars($h['remarks'])); ?></div>
                <?php endif; ?>
            </td>
            <td style="width:42%;vertical-align:top;">
                <table class="fin-tbl">
                    <tr><td>Taxable Value</td><td class="r">₹<?php echo number_format(floatval($h['taxable_amount']), 2); ?></td></tr>
                    <?php if (floatval($h['igst_val']) > 0): ?>
                    <tr><td>IGST @ <?php echo floatval($h['igst_per']); ?>%</td><td class="r">₹<?php echo number_format(floatval($h['igst_val']), 2); ?></td></tr>
                    <?php else: ?>
                    <tr><td>CGST @ <?php echo floatval($h['cgst_per']); ?>%</td><td class="r">₹<?php echo number_format(floatval($h['cgst_val']), 2); ?></td></tr>
                    <tr><td>SGST @ <?php echo floatval($h['sgst_per']); ?>%</td><td class="r">₹<?php echo number_format(floatval($h['sgst_val']), 2); ?></td></tr>
                    <?php endif; ?>
                    <tr class="grand">
                        <td><?php echo $is_cn ? 'Total Credit Note Value' : 'Total Return Value'; ?></td>
                        <td class="r">₹<?php echo number_format(floatval($h['grand_total']), 2); ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="sig-tbl">
        <tr>
            <td>Customer / Driver Sign<br>(Handover Confirmation)</td>
            <td>Store / QC Sign<br>(Quarantine Receipt)</td>
            <td>Authorised Signatory<br>For <?php echo htmlspecialchars($com_name); ?></td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
