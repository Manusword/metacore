<?php
$comp = isset($company) && is_array($company) ? $company : array();
$inv  = (!empty($res2) && isset($res2[0])) ? $res2[0] : array();
$sup  = (!empty($supplier) && isset($supplier[0])) ? $supplier[0] : array();
$items  = isset($items) && is_array($items) ? $items : array();
$inv_qc = isset($inv_qc) && is_array($inv_qc) ? $inv_qc : null;
$det_qc = isset($det_qc) && is_array($det_qc) ? $det_qc : array();

$com_name  = isset($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr  = isset($comp['full_address']) ? $comp['full_address'] : '';
$com_gst   = isset($comp['gstno']) ? $comp['gstno'] : '';
$com_mob   = isset($comp['mob1']) ? $comp['mob1'] : '';
$com_email = isset($comp['email']) ? $comp['email'] : '';
$logo_rel  = isset($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url  = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$sname      = isset($sup['name']) ? $sup['name'] : '-';
$saddr      = isset($sup['address']) ? $sup['address'] : '';
$scity_bits = array_filter(array(isset($sup['city']) ? $sup['city'] : '', isset($sup['state']) ? $sup['state'] : '', isset($sup['zip']) ? $sup['zip'] : ''));
$scity      = implode(', ', $scity_bits);
$sgst       = isset($sup['gst_no']) ? $sup['gst_no'] : '';
$scontact   = isset($sup['con_name1']) ? $sup['con_name1'] : '';
$smob       = isset($sup['con_mob1']) ? $sup['con_mob1'] : (isset($sup['telphone']) ? $sup['telphone'] : '');
$semail     = isset($sup['con_email1']) && $sup['con_email1'] !== '' ? $sup['con_email1'] : (isset($sup['email']) ? $sup['email'] : '');

$fmt_dt = function($d) {
    return (!empty($d) && $d !== '0000-00-00') ? date('d-m-Y', strtotime($d)) : '-';
};

$invoice_no   = isset($inv['invoice_no']) ? $inv['invoice_no'] : '-';
$grn_no       = isset($inv['product_invoice_save_no']) ? $inv['product_invoice_save_no'] : ('GRN-' . intval($inv['product_invoice_entry_id']));
$inv_date     = $fmt_dt(isset($inv['invoice_date']) ? $inv['invoice_date'] : '');
$rec_date     = $fmt_dt(isset($inv['product_invoice_save_date']) ? $inv['product_invoice_save_date'] : '');
$due_date     = $fmt_dt(isset($inv['due_date']) ? $inv['due_date'] : '');
$po_ref_no    = isset($inv['po_ref_no']) ? $inv['po_ref_no'] : '';
$gate_pass_no = isset($inv['gate_pass_no']) ? $inv['gate_pass_no'] : '';
$vehicle_no   = isset($inv['vehicle_no']) ? $inv['vehicle_no'] : '';
$lr_no        = isset($inv['lr_no']) ? $inv['lr_no'] : '';
$eway_bill_no = isset($inv['eway_bill_no']) ? $inv['eway_bill_no'] : '';
$transport    = isset($inv['transport_mode']) ? $inv['transport_mode'] : '';
$inv_status   = isset($inv['status']) ? $inv['status'] : 'Active';
$remarks      = isset($inv['remarks']) ? trim((string)$inv['remarks']) : '';
$coil_notes   = isset($inv['coil_wise_details']) ? trim((string)$inv['coil_wise_details']) : '';

$total_old  = floatval(isset($inv['total_old']) ? $inv['total_old'] : 0);
$dis_per    = floatval(isset($inv['dis_per']) ? $inv['dis_per'] : 0);
$dis_amt    = floatval(isset($inv['dis_amt']) ? $inv['dis_amt'] : 0);
$taxable    = floatval(isset($inv['total']) ? $inv['total'] : 0);
$ffc_charge = floatval(isset($inv['ffc_charge']) ? $inv['ffc_charge'] : 0);
$ffc_gst    = floatval(isset($inv['ffc_gst_amt']) ? $inv['ffc_gst_amt'] : 0);
$sgst_tot   = floatval(isset($inv['sgst_total']) ? $inv['sgst_total'] : 0);
$cgst_tot   = floatval(isset($inv['cgst_total']) ? $inv['cgst_total'] : 0);
$igst_tot   = floatval(isset($inv['igst_total']) ? $inv['igst_total'] : 0);
$gst_tot    = floatval(isset($inv['gstcharge']) ? $inv['gstcharge'] : 0);
if (($sgst_tot + $cgst_tot + $igst_tot) > 0) $gst_tot = $sgst_tot + $cgst_tot + $igst_tot;
$roundoff   = floatval(isset($inv['roundoff']) ? $inv['roundoff'] : 0);
$grandtotal = floatval(isset($inv['grandtotal']) ? $inv['grandtotal'] : 0);

$ret_qty = !empty($inv_qc) ? floatval($inv_qc['returned_qty']) : 0.0;
$ret_amt = !empty($inv_qc) ? floatval($inv_qc['returned_amt']) : 0.0;
$ret_refs = !empty($inv_qc['return_refs']) ? $inv_qc['return_refs'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>GRN / Purchase Invoice Receipt — <?php echo htmlspecialchars($invoice_no); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #e5e7eb; color: #111827;
        font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.4;
    }
    .no-print-bar {
        background: #1f2937; color: #fff; padding: 10px 18px;
        display: flex; align-items: center; justify-content: space-between; gap: 10px;
        position: sticky; top: 0; z-index: 100;
    }
    .no-print-bar button {
        padding: 7px 16px; border-radius: 6px; border: 1px solid #4b5563;
        background: #374151; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer;
    }
    .no-print-bar button.primary { background: #e37209; border-color: #e37209; }
    .page {
        width: 210mm; min-height: 297mm; margin: 14px auto; padding: 12mm;
        background: #ffffff; box-shadow: 0 4px 18px rgba(0,0,0,0.12);
    }
    .hdr-table { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
    .hdr-table td { vertical-align: middle; padding: 2px 4px 8px; }
    .doc-badge {
        display: inline-block; border: 1.8px solid #111827; padding: 5px 12px;
        font-size: 12px; font-weight: 800; letter-spacing: 0.6px; text-transform: uppercase;
        background: #ffffff; color: #111827;
    }
    .box-grid { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    .box-grid > tbody > tr > td {
        width: 50%; vertical-align: top; border: 1px solid #111827; padding: 7px 9px;
    }
    .box-title {
        font-size: 10px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px;
        border-bottom: 1px solid #9ca3af; padding-bottom: 3px; margin-bottom: 5px; color: #111827;
    }
    .kv-tbl { width: 100%; border-collapse: collapse; }
    .kv-tbl td { border: none; padding: 1.5px 2px; font-size: 10.5px; vertical-align: top; }
    .kv-tbl td.k { width: 42%; font-weight: 700; color: #374151; }

    /* Ink-friendly White Header & White Grand Total Tables */
    .items-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10.5px; }
    .items-tbl th, .items-tbl td { border: 1px solid #111827; padding: 5px 5px; vertical-align: top; }
    .items-tbl th {
        background: #ffffff; color: #111827; font-weight: 800; text-transform: uppercase;
        font-size: 9.5px; border-bottom: 2px solid #111827; text-align: left;
    }
    .items-tbl tfoot td { font-weight: 800; border-top: 1.8px solid #111827; background: #ffffff; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }

    .sum-wrap { width: 100%; border-collapse: collapse; margin-top: 4px; }
    .sum-wrap > tbody > tr > td { vertical-align: top; }
    .fin-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    .fin-tbl td { border: 1px solid #111827; padding: 4px 7px; }
    .fin-tbl tr.grand td {
        font-size: 12px; font-weight: 900; border-top: 2px solid #111827; border-bottom: 2px solid #111827;
        background: #ffffff; color: #111827;
    }
    .note-box { border: 1px solid #9ca3af; padding: 6px 8px; margin-bottom: 7px; font-size: 10px; }
    .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 26px; }
    .sig-tbl td { width: 33.33%; text-align: center; padding: 26px 8px 4px; border: 1px solid #9ca3af; font-size: 10px; font-weight: 700; }
    .qc-tag { display: inline-block; border: 1px solid #4b5563; padding: 1px 4px; border-radius: 3px; font-size: 9px; font-weight: 700; margin: 1px; }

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
    <div><strong>Purchase Invoice / GRN Print</strong> &bull; Inv #<?php echo htmlspecialchars($invoice_no); ?> (<?php echo htmlspecialchars($sname); ?>)</div>
    <div style="display:flex;gap:8px;">
        <button type="button" class="primary" onclick="window.print()">Print GRN</button>
        <button type="button" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <!-- Company Header -->
    <table class="hdr-table">
        <tr>
            <?php if ($logo_url !== ''): ?>
            <td style="width: 15%;">
                <img src="<?php echo $logo_url; ?>" alt="Logo" style="max-height:58px;max-width:110px;">
            </td>
            <?php endif; ?>
            <td style="width: <?php echo $logo_url !== '' ? '55%' : '70%'; ?>;">
                <div style="font-size:17px;font-weight:900;letter-spacing:0.3px;"><?php echo htmlspecialchars($com_name); ?></div>
                <?php if ($com_addr !== ''): ?><div style="font-size:10px;color:#374151;"><?php echo nl2br(htmlspecialchars($com_addr)); ?></div><?php endif; ?>
                <div style="font-size:10px;margin-top:2px;">
                    <?php if ($com_gst !== ''): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($com_gst); ?> &nbsp;|&nbsp; <?php endif; ?>
                    <?php if ($com_mob !== ''): ?><strong>Ph:</strong> <?php echo htmlspecialchars($com_mob); ?> &nbsp;|&nbsp; <?php endif; ?>
                    <?php if ($com_email !== ''): ?><strong>Email:</strong> <?php echo htmlspecialchars($com_email); ?><?php endif; ?>
                </div>
            </td>
            <td style="width: 30%; text-align: right;">
                <div class="doc-badge">Goods Receipt Note</div>
                <div style="font-size:9.5px;margin-top:4px;color:#374151;">
                    Purchase Invoice Receipt (GRN)<br>
                    Status: <strong><?php echo htmlspecialchars($inv_status); ?></strong>
                    <?php if ($ret_qty > 0): ?> &bull; <strong>RM Returned: <?php echo number_format($ret_qty, 2); ?> Kg</strong><?php endif; ?>
                </div>
            </td>
        </tr>
    </table>

    <!-- Supplier & Invoice Details -->
    <table class="box-grid">
        <tr>
            <td>
                <div class="box-title">Supplier Details</div>
                <div style="font-size:12px;font-weight:800;margin-bottom:2px;"><?php echo htmlspecialchars($sname); ?></div>
                <?php if ($saddr !== ''): ?><div><?php echo nl2br(htmlspecialchars($saddr)); ?></div><?php endif; ?>
                <?php if ($scity !== ''): ?><div><?php echo htmlspecialchars($scity); ?></div><?php endif; ?>
                <div style="margin-top:4px;">
                    <?php if ($sgst !== ''): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($sgst); ?><br><?php endif; ?>
                    <?php if ($scontact !== ''): ?><strong>Contact:</strong> <?php echo htmlspecialchars($scontact); ?><?php if ($smob !== '') echo ' (' . htmlspecialchars($smob) . ')'; ?><br><?php endif; ?>
                    <?php if ($semail !== ''): ?><strong>Email:</strong> <?php echo htmlspecialchars($semail); ?><?php endif; ?>
                </div>
            </td>
            <td>
                <div class="box-title">Invoice, PO &amp; Gate Entry Details</div>
                <table class="kv-tbl">
                    <tr><td class="k">GRN / Entry No. &amp; Date:</td><td><strong><?php echo htmlspecialchars($grn_no); ?></strong> &nbsp; (<?php echo $rec_date; ?>)</td></tr>
                    <tr><td class="k">Supplier Invoice No.:</td><td><strong><?php echo htmlspecialchars($invoice_no); ?></strong> &nbsp; Dt: <?php echo $inv_date; ?></td></tr>
                    <tr><td class="k">PO Ref. No.:</td><td><strong><?php echo htmlspecialchars($po_ref_no ?: '-'); ?></strong><?php if ($due_date !== '-') echo ' &nbsp;|&nbsp; Due: ' . $due_date; ?></td></tr>
                    <tr><td class="k">Gate Pass / Vehicle No.:</td><td><?php echo htmlspecialchars($gate_pass_no ?: '-'); ?> &nbsp;/&nbsp; <strong><?php echo htmlspecialchars($vehicle_no ?: '-'); ?></strong></td></tr>
                    <tr><td class="k">Transport / LR / E-Way:</td><td><?php echo htmlspecialchars($transport ?: '-'); ?><?php if ($lr_no !== '') echo ' | LR: ' . htmlspecialchars($lr_no); ?><?php if ($eway_bill_no !== '') echo ' | EWB: ' . htmlspecialchars($eway_bill_no); ?></td></tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Items Table -->
    <table class="items-tbl">
        <thead>
            <tr>
                <th class="c" style="width:4%;">#</th>
                <th style="width:24%;">Item / Description of Goods</th>
                <th class="c" style="width:10%;">PO No.</th>
                <th class="c" style="width:7%;">HSN</th>
                <th class="c" style="width:5%;">Pkg</th>
                <th class="r" style="width:8%;">Qty</th>
                <th class="c" style="width:5%;">Unit</th>
                <th class="r" style="width:8%;">Rate (₹)</th>
                <th class="r" style="width:9%;">Taxable (₹)</th>
                <th class="c" style="width:6%;">GST%</th>
                <th class="r" style="width:14%;">QC / Store / Return</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $tot_qty = 0.0; $tot_pkg = 0; $tot_amt = 0.0;
            if (empty($items)):
            ?>
                <tr><td colspan="11" class="c" style="padding:14px;">No line items found for this invoice.</td></tr>
            <?php else:
                $sn = 1;
                foreach ($items as $it):
                    $qty = floatval($it['net']);
                    $pkg = intval($it['package']);
                    $amt = floatval($it['amount']);
                    $tot_qty += $qty; $tot_pkg += $pkg; $tot_amt += $amt;
                    $gst_pct = floatval($it['itemigst']) > 0 ? ('I ' . floatval($it['itemigst']) . '%') : ('S' . floatval($it['itemsgst']) . '+C' . floatval($it['itemcgst']) . '%');
                    $did = intval($it['details_id']);
                    $dq = isset($det_qc[$did]) ? $det_qc[$did] : null;
            ?>
                <tr>
                    <td class="c"><?php echo $sn++; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($it['product_name'] ?: ('Item #' . $it['product_id'])); ?></strong>
                        <?php if (!empty($it['lotno'])): ?><div style="font-size:9.5px;color:#374151;">Heat/Lot: <?php echo htmlspecialchars($it['lotno']); ?></div><?php endif; ?>
                    </td>
                    <td class="c"><?php echo htmlspecialchars(!empty($it['linked_po_no']) ? $it['linked_po_no'] : ($po_ref_no ?: '-')); ?></td>
                    <td class="c"><?php echo htmlspecialchars($it['hsn'] ?: '-'); ?></td>
                    <td class="c"><?php echo $pkg > 0 ? $pkg : '-'; ?></td>
                    <td class="r"><strong><?php echo number_format($qty, 2); ?></strong></td>
                    <td class="c"><?php echo htmlspecialchars($it['unit_name'] ?: 'Kgs.'); ?></td>
                    <td class="r"><?php echo number_format(floatval($it['price']), 2); ?></td>
                    <td class="r"><strong><?php echo number_format($amt, 2); ?></strong></td>
                    <td class="c"><?php echo $gst_pct; ?></td>
                    <td>
                        <?php if (!empty($dq)): ?>
                            <div style="font-size:9.5px;">
                                <?php if ($dq['pass_qty'] > 0): ?><span class="qc-tag">Pass: <?php echo number_format($dq['pass_qty'], 0); ?></span><?php endif; ?>
                                <?php if ($dq['dev_qty'] > 0): ?><span class="qc-tag">Dev: <?php echo number_format($dq['dev_qty'], 0); ?></span><?php endif; ?>
                                <?php if ($dq['returned_qty'] > 0): ?><span class="qc-tag">Ret: <?php echo number_format($dq['returned_qty'], 0); ?> Kg</span><?php endif; ?>
                                <?php if ($dq['pending_return_qty'] > 0): ?><span class="qc-tag">Fail: <?php echo number_format($dq['pending_return_qty'], 0); ?> Kg</span><?php endif; ?>
                                <?php if (!empty($dq['return_refs'])): ?><div style="font-size:9px;margin-top:2px;"><?php echo htmlspecialchars($dq['return_refs']); ?></div><?php endif; ?>
                            </div>
                        <?php elseif (intval($it['qc_check']) === 1): ?>
                            <span class="qc-tag">Pending RM QC</span>
                        <?php else: ?>
                            <span style="font-size:9.5px;">Direct to Store</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="4" class="r">Total:</td>
                <td class="c"><?php echo $tot_pkg > 0 ? $tot_pkg : '-'; ?></td>
                <td class="r"><?php echo number_format($tot_qty, 2); ?></td>
                <td colspan="2"></td>
                <td class="r">₹<?php echo number_format($tot_amt, 2); ?></td>
                <td colspan="2" class="r">
                    <?php if ($ret_qty > 0): ?>Returned: <?php echo number_format($ret_qty, 2); ?> Kg<?php endif; ?>
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Bottom Summary -->
    <table class="sum-wrap">
        <tr>
            <td style="width:57%; padding-right:10px;">
                <?php if (!empty($inv['ext_weight_bridge']) || !empty($inv['int_weight_bridge'])): ?>
                <div class="note-box">
                    <strong>Weighbridge Check:</strong>
                    Supplier Wt: <?php echo htmlspecialchars($inv['ext_weight_bridge'] ?: '-'); ?> Kg &nbsp;|&nbsp;
                    Factory Wt: <?php echo htmlspecialchars($inv['int_weight_bridge'] ?: '-'); ?> Kg &nbsp;|&nbsp;
                    Diff: <?php echo htmlspecialchars($inv['diff_weight_bridge'] ?: '0'); ?> Kg
                </div>
                <?php endif; ?>
                <?php if ($coil_notes !== ''): ?>
                <div class="note-box">
                    <strong>Coil / Package Details:</strong> <?php echo nl2br(htmlspecialchars($coil_notes)); ?>
                </div>
                <?php endif; ?>
                <?php if ($remarks !== ''): ?>
                <div class="note-box">
                    <strong>Remarks:</strong> <?php echo nl2br(htmlspecialchars($remarks)); ?>
                </div>
                <?php endif; ?>
                <?php if ($ret_qty > 0): ?>
                <div class="note-box" style="border:1.5px solid #111827;">
                    <strong>RM Rejection &amp; Material Return Summary:</strong><br>
                    Returned Qty: <strong><?php echo number_format($ret_qty, 2); ?> Kg</strong> &nbsp;|&nbsp;
                    Taxable Debit Value: <strong>₹<?php echo number_format($ret_amt, 2); ?></strong>
                    <?php if ($ret_refs !== ''): ?><br>Return Ref: <strong><?php echo htmlspecialchars($ret_refs); ?></strong><?php endif; ?>
                </div>
                <?php endif; ?>
            </td>
            <td style="width:43%;">
                <table class="fin-tbl">
                    <tr><td>Sub Total</td><td class="r">₹<?php echo number_format($total_old > 0 ? $total_old : $tot_amt, 2); ?></td></tr>
                    <?php if ($dis_amt > 0): ?>
                    <tr><td>Discount (<?php echo $dis_per; ?>%)</td><td class="r">-₹<?php echo number_format($dis_amt, 2); ?></td></tr>
                    <?php endif; ?>
                    <tr><td><strong>Taxable Value</strong></td><td class="r"><strong>₹<?php echo number_format($taxable > 0 ? $taxable : $tot_amt, 2); ?></strong></td></tr>
                    <?php if ($ffc_charge > 0): ?>
                    <tr><td>Freight / FFC Charges</td><td class="r">₹<?php echo number_format($ffc_charge + $ffc_gst, 2); ?></td></tr>
                    <?php endif; ?>
                    <?php if ($sgst_tot > 0 || $cgst_tot > 0): ?>
                    <tr><td>SGST</td><td class="r">₹<?php echo number_format($sgst_tot, 2); ?></td></tr>
                    <tr><td>CGST</td><td class="r">₹<?php echo number_format($cgst_tot, 2); ?></td></tr>
                    <?php elseif ($igst_tot > 0): ?>
                    <tr><td>IGST</td><td class="r">₹<?php echo number_format($igst_tot, 2); ?></td></tr>
                    <?php elseif ($gst_tot > 0): ?>
                    <tr><td>GST</td><td class="r">₹<?php echo number_format($gst_tot, 2); ?></td></tr>
                    <?php endif; ?>
                    <?php if (abs($roundoff) >= 0.01): ?>
                    <tr><td>Round Off</td><td class="r">₹<?php echo number_format($roundoff, 2); ?></td></tr>
                    <?php endif; ?>
                    <tr class="grand">
                        <td>Invoice Grand Total</td>
                        <td class="r">₹<?php echo number_format($grandtotal, 2); ?></td>
                    </tr>
                    <?php if ($ret_amt > 0): ?>
                    <tr>
                        <td><strong>Less: RM Return (Basic)</strong></td>
                        <td class="r"><strong>-₹<?php echo number_format($ret_amt, 2); ?></strong></td>
                    </tr>
                    <?php endif; ?>
                </table>
            </td>
        </tr>
    </table>

    <!-- Signatures -->
    <table class="sig-tbl">
        <tr>
            <td>Received By (Store / Gate)</td>
            <td>Checked By (Quality Control)</td>
            <td>Authorized Signatory (<?php echo htmlspecialchars($com_name); ?>)</td>
        </tr>
    </table>
</div>

<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
