<?php
$po   = !empty($res2[0]) ? $res2[0] : array();
$s    = !empty($sup[0]) ? $sup[0] : array();
$rows = (isset($res3) && is_array($res3)) ? $res3 : array();

// Always read active company strictly from company table (never company_profile)
if (!empty($company_row) && is_array($company_row)) {
    $comp = $company_row;
} else {
    $prof = $this->Company->profile();
    $comp = !empty($prof[0]) ? $prof[0] : array();
}

$com_name    = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_gst     = !empty($comp['gstno']) ? $comp['gstno'] : '-';
$com_udyam   = !empty($comp['udyam_no']) ? $comp['udyam_no'] : '';
$com_addr    = !empty($comp['full_address']) ? $comp['full_address'] : '';
$com_email   = !empty($comp['email']) ? $comp['email'] : '';
$com_mob     = !empty($comp['mob1']) ? $comp['mob1'] : '';
$com_state   = !empty($comp['state']) ? $comp['state'] : 'Rajasthan';
$com_scode   = !empty($comp['state_code']) ? $comp['state_code'] : '08';
$logo_url    = !empty($comp['logo']) ? (base_url() . $comp['logo']) : '';

// Supplier details (fallback to snapshot saved on po_entry)
$sname        = !empty($s['name']) ? $s['name'] : (isset($po['s_name']) ? $po['s_name'] : '-');
$saddress     = !empty($s['address']) ? $s['address'] : (isset($po['s_address']) ? $po['s_address'] : '');
$scity_parts  = array_filter(array(
    !empty($s['city']) ? $s['city'] : (isset($po['s_city']) ? $po['s_city'] : ''),
    !empty($s['state']) ? $s['state'] : '',
    !empty($s['zip']) ? $s['zip'] : ''
));
$scity        = implode(', ', $scity_parts);
$sper_name    = !empty($s['con_name1']) ? $s['con_name1'] : (isset($po['s_person_name']) ? $po['s_person_name'] : '');
$sper_mob     = !empty($s['con_mob1']) ? $s['con_mob1'] : (isset($po['s_person_mob']) ? $po['s_person_mob'] : '');
$semail       = !empty($s['con_email1']) ? $s['con_email1'] : (isset($po['s_email']) ? $po['s_email'] : '');
$supplier_gst = !empty($s['gst_no']) ? $s['gst_no'] : '';
$vendor_code  = !empty($s['approved_no']) ? $s['approved_no'] : '';

// PO metadata
$po_no       = isset($po['po_no']) ? $po['po_no'] : '';
$po_type     = !empty($po['po_type']) ? $po['po_type'] : '';
$po_date     = (!empty($po['po_date']) && $po['po_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['po_date']) : '-';
$po_validity = (!empty($po['po_validity']) && $po['po_validity'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['po_validity']) : '-';
$quot_ref    = isset($po['quotation_ref']) ? trim($po['quotation_ref']) : '';
$quot_date   = (!empty($po['quotation_date']) && $po['quotation_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['quotation_date']) : '';
$indent_ref  = isset($po['indent_ref']) ? trim($po['indent_ref']) : '';
$exp_del     = (!empty($po['expected_delivery_date']) && $po['expected_delivery_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['expected_delivery_date']) : '';
$del_sched   = isset($po['del_schedule']) ? trim($po['del_schedule']) : '';
$payment_t   = isset($po['payment_terms']) ? trim($po['payment_terms']) : '';
$del_place   = isset($po['del_place']) ? trim($po['del_place']) : '';
$mod_of_dis  = isset($po['mod_of_dis']) ? trim($po['mod_of_dis']) : '';
$loading_ch  = isset($po['loading_charge']) ? trim($po['loading_charge']) : '';
$mtc_req     = !empty($po['mtc_required']) ? trim($po['mtc_required']) : '';
$order_by    = !empty($po['order_by']) ? trim($po['order_by']) : '';
$dept_name   = !empty($po['department']) ? trim($po['department']) : '';
$remarks     = isset($po['remarks']) ? trim($po['remarks']) : '';
$po_terms    = isset($po['terms_conditions']) ? trim($po['terms_conditions']) : '';
$text_edited = isset($po['text_edited']) ? intval($po['text_edited']) : 0;
$stage       = isset($po['stage']) ? intval($po['stage']) : 0;

// Financial figures
$total_old   = floatval(isset($po['total_old']) ? $po['total_old'] : 0);
$dis_per     = floatval(isset($po['dis_per']) ? $po['dis_per'] : 0);
$dis_amt     = floatval(isset($po['dis_amt']) ? $po['dis_amt'] : 0);
$taxable     = floatval(isset($po['total']) ? $po['total'] : $total_old);
$ffc_charge  = floatval(isset($po['ffc_charge']) ? $po['ffc_charge'] : 0);
$ffc_gst_amt = floatval(isset($po['ffc_gst_amt']) ? $po['ffc_gst_amt'] : 0);
$sgst_total  = floatval(isset($po['sgst_total']) ? $po['sgst_total'] : 0);
$cgst_total  = floatval(isset($po['cgst_total']) ? $po['cgst_total'] : 0);
$igst_total  = floatval(isset($po['igst_total']) ? $po['igst_total'] : 0);
$gstcharge   = floatval(isset($po['gstcharge']) ? $po['gstcharge'] : 0) + $ffc_gst_amt;
$roundoff    = floatval(isset($po['roundoff']) ? $po['roundoff'] : 0);
$grandtotal  = floatval(isset($po['grandtotal']) ? $po['grandtotal'] : 0);
$gst_type    = !empty($po['gst_type']) ? trim($po['gst_type']) : ($igst_total > 0 ? 'IGST' : 'SGST & CGST');

// Amount in words (use saved or compute cleanly)
$amount_word = !empty($po['amount_word']) ? trim($po['amount_word']) : '';
if ($amount_word === '' && $grandtotal > 0) {
    $r_int = (int)floor($grandtotal);
    $amount_word = 'Rupees ' . ucwords(trim((string)$this->Mymodel->convert_number_to_words($r_int))) . ' Only';
}

// Check if any row has discount > 0 to keep table crisp
$has_item_disc = false;
foreach ($rows as $rchk) {
    if (floatval(isset($rchk['disc']) ? $rchk['disc'] : 0) > 0) { $has_item_disc = true; break; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Purchase Order - <?php echo htmlspecialchars($po_no); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; padding: 0;
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            font-size: 11px; color: #0f172a; background: <?php echo !empty($email_mode) ? '#ffffff' : '#e2e8f0'; ?>;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }

        /* Screen-only Toolbar */
        .po-toolbar {
            position: sticky; top: 0; z-index: 100;
            background: #0f172a; color: #f8fafc;
            padding: 10px 18px; display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.25);
        }
        .pt-btn {
            display: inline-block; padding: 6px 14px; border-radius: 5px; font-size: 12px; font-weight: 700;
            text-decoration: none; cursor: pointer; border: 1px solid #334155; background: #1e293b; color: #e2e8f0;
        }
        .pt-btn.print-now { background: #16a34a; border-color: #16a34a; color: #ffffff; }
        .pt-btn.print-now:hover { background: #15803d; }

        /* A4 Sheet */
        .po-sheet {
            width: 210mm; min-height: 282mm; margin: 14px auto; background: #ffffff;
            padding: 9mm 10mm; box-shadow: 0 8px 28px rgba(15,23,42,0.18); position: relative;
        }
        .po-box { border: 1.4px solid #0f172a; width: 100%; }

        /* Header */
        .po-top-bar {
            display: flex; align-items: center; justify-content: space-between; margin-bottom: 5px;
        }
        .po-top-title { font-size: 17px; font-weight: 800; letter-spacing: 0.8px; color: #0f172a; }
        .po-badge {
            display: inline-block; padding: 2px 9px; border-radius: 3px; font-size: 10px; font-weight: 700;
            border: 1px solid #0f172a; background: #f8fafc; letter-spacing: 0.4px;
        }
        .po-badge.rev { background: #fee2e2; color: #dc2626; border-color: #dc2626; }
        .po-badge.ok { background: #dcfce7; color: #166534; border-color: #16a34a; }

        .po-header {
            display: flex; align-items: center; gap: 14px; padding: 9px 12px;
            border-bottom: 1.2px solid #0f172a;
        }
        .po-logo { width: 118px; text-align: center; flex-shrink: 0; }
        .po-logo img { max-height: 68px; max-width: 116px; object-fit: contain; }
        .po-comp { flex: 1; text-align: center; }
        .po-comp-name { font-size: 20px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #0f172a; line-height: 1.15; }
        .po-comp-addr { font-size: 10.5px; color: #334155; margin-top: 3px; line-height: 1.35; }
        .po-comp-meta {
            display: inline-block; margin-top: 5px; padding: 3px 10px; border-radius: 3px;
            background: #ffffff; border: 1px solid #0f172a; font-size: 10.5px; font-weight: 700; color: #0f172a;
        }

        /* 2-Col Grid */
        .grid-2 { display: table; width: 100%; table-layout: fixed; border-collapse: collapse; }
        .grid-2 > .col-half {
            display: table-cell; width: 50%; vertical-align: top; padding: 7px 10px;
            border-bottom: 1px solid #0f172a;
        }
        .grid-2 > .col-half:first-child { border-right: 1px solid #0f172a; }
        .sec-bar {
            background: #ffffff; font-size: 10px; font-weight: 800; text-transform: uppercase;
            letter-spacing: 0.5px; padding: 4px 10px; border-bottom: 1px solid #0f172a; color: #0f172a;
        }

        .kv-tbl { width: 100%; border-collapse: collapse; }
        .kv-tbl td { padding: 2px 2px; font-size: 10.5px; vertical-align: top; }
        .kv-tbl td.k { width: 41%; color: #475569; font-weight: 600; }
        .kv-tbl td.v { color: #0f172a; font-weight: 700; }

        /* Items Table (Ink-friendly white headers) */
        .items-tbl { width: 100%; border-collapse: collapse; }
        .items-tbl th {
            background: #ffffff; color: #0f172a; font-size: 9.8px; font-weight: 800;
            text-transform: uppercase; padding: 6px 5px; border-right: 1px solid #0f172a;
            border-bottom: 1.4px solid #0f172a; text-align: left;
        }
        .items-tbl th:last-child { border-right: none; }
        .items-tbl th.r, .items-tbl td.r { text-align: right; font-variant-numeric: tabular-nums; }
        .items-tbl th.c, .items-tbl td.c { text-align: center; }
        .items-tbl td {
            padding: 6px 5px; font-size: 10.6px; vertical-align: top;
            border-right: 1px solid #cbd5e1; border-bottom: 1px solid #e2e8f0;
        }
        .items-tbl td:last-child { border-right: none; }
        .items-tbl tbody tr:nth-child(even) td { background: #ffffff; }
        .items-tbl tr.tot-row td {
            background: #ffffff !important; font-weight: 800; font-size: 10.8px;
            border-top: 1.2px solid #0f172a; border-bottom: 1.2px solid #0f172a; padding: 6px 5px;
        }

        /* Bottom Grid */
        .bot-grid { display: table; width: 100%; table-layout: fixed; border-collapse: collapse; }
        .bot-left { display: table-cell; width: 55%; vertical-align: top; padding: 8px 10px; border-right: 1px solid #0f172a; border-bottom: 1px solid #0f172a; }
        .bot-right { display: table-cell; width: 45%; vertical-align: top; padding: 0; border-bottom: 1px solid #0f172a; }

        .sum-tbl { width: 100%; border-collapse: collapse; }
        .sum-tbl td { padding: 4.5px 9px; font-size: 10.8px; border-bottom: 1px solid #e2e8f0; }
        .sum-tbl td.r { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        .sum-tbl tr.sub-row td { background: #ffffff; font-weight: 800; border-top: 1px solid #0f172a; border-bottom: 1px solid #0f172a; }
        .sum-tbl tr.grand-row td {
            background: #ffffff; color: #0f172a; font-size: 13px; font-weight: 800; padding: 7px 9px;
            border-top: 1.6px solid #0f172a; border-bottom: none;
        }

        .words-box {
            background: #ffffff; border: 1px solid #0f172a; border-radius: 3px;
            padding: 6px 8px; margin-top: 7px; font-size: 10.5px;
        }

        /* Notes & Signatures */
        .notes-sec { padding: 7px 10px; border-bottom: 1px solid #0f172a; font-size: 10px; line-height: 1.45; color: #334155; }
        .notes-sec h6 { font-size: 10px; font-weight: 500; margin: 2px 0; color: #334155; }
        .sig-grid { display: table; width: 100%; table-layout: fixed; }
        .sig-cell { display: table-cell; width: 50%; padding: 8px 10px; vertical-align: bottom; font-size: 10.5px; }
        .sig-cell:not(:last-child) { border-right: 1px dashed #cbd5e1; }
        .sig-line { border-top: 1px solid #64748b; display: inline-block; padding-top: 3px; min-width: 120px; font-weight: 700; color: #0f172a; }

        @media print {
            body { background: #ffffff !important; }
            .po-toolbar { display: none !important; }
            .po-sheet { width: 100%; min-height: auto; margin: 0; padding: 5mm 6mm; box-shadow: none; }
        }
    </style>
</head>
<body>

<?php if (empty($email_mode)): ?>
<!-- Screen-Only Print Bar -->
<div class="po-toolbar">
    <div style="display:flex; align-items:center; gap:10px;">
        <strong style="font-size:13px; color:#fb923c;">Purchase Order #<?php echo htmlspecialchars($po_no); ?></strong>
        <span style="font-size:11.5px; color:#94a3b8;"><?php echo htmlspecialchars($sname); ?> &bull; ₹<?php echo number_format($grandtotal, 2); ?></span>
    </div>
    <div style="display:flex; gap:8px;">
        <button type="button" class="pt-btn print-now" onclick="window.print();">Print / Save PDF</button>
        <button type="button" class="pt-btn" onclick="window.close();">Close</button>
    </div>
</div>
<?php elseif (!empty($email_intro_note)): ?>
<div style="width:210mm; max-width:100%; margin:0 auto 12px; padding:12px 14px; background:#f8fafc; border:1px solid #cbd5e1; border-left:4px solid #e37209; font-family:'Segoe UI',Arial,sans-serif; font-size:12.5px; color:#0f172a; line-height:1.55;">
    <?php echo nl2br(htmlspecialchars((string)$email_intro_note, ENT_QUOTES, 'UTF-8')); ?>
</div>
<?php endif; ?>

<div class="po-sheet"<?php if (!empty($email_mode)) echo ' style="margin:0 auto; box-shadow:none; min-height:auto;"'; ?>>
    <div class="po-top-bar">
        <span style="font-size:10px; color:#475569; font-weight:600;">
            <?php echo $po_type !== '' ? ('PO Category: ' . htmlspecialchars($po_type)) : 'Standard Purchase Order'; ?>
        </span>
        <span class="po-top-title">PURCHASE ORDER</span>
        <div>
            <?php if ($text_edited === 2) { ?>
                <span class="po-badge rev">REVISED PO</span>
            <?php } elseif ($stage >= 4) { ?>
                <span class="po-badge ok">APPROVED</span>
            <?php } else { ?>
                <span class="po-badge">DRAFT / PENDING</span>
            <?php } ?>
        </div>
    </div>

    <div class="po-box">
        <!-- Company Header -->
        <div class="po-header">
            <?php if ($logo_url !== '') { ?>
            <div class="po-logo">
                <img src="<?php echo $logo_url; ?>" alt="Logo">
            </div>
            <?php } ?>
            <div class="po-comp">
                <div class="po-comp-name"><?php echo htmlspecialchars($com_name); ?></div>
                <div class="po-comp-addr"><?php echo nl2br(htmlspecialchars($com_addr)); ?></div>
                <div class="po-comp-addr">
                    <?php
                    $cc = array();
                    if ($com_mob !== '') $cc[] = 'Phone: ' . $com_mob;
                    if ($com_email !== '') $cc[] = 'Email: ' . $com_email;
                    echo htmlspecialchars(implode('  |  ', $cc));
                    ?>
                </div>
                <div class="po-comp-meta">
                    GSTIN: <?php echo htmlspecialchars($com_gst); ?>
                    <?php if ($com_udyam !== '') echo ' &nbsp;|&nbsp; Udyam: ' . htmlspecialchars($com_udyam); ?>
                    &nbsp;|&nbsp; State: <?php echo htmlspecialchars($com_state); ?> (Code: <?php echo htmlspecialchars($com_scode); ?>)
                </div>
            </div>
        </div>

        <!-- Supplier & PO Metadata Headers -->
        <div class="grid-2">
            <div class="col-half" style="padding:0;"><div class="sec-bar" style="border-bottom:none;">To (Supplier Details)</div></div>
            <div class="col-half" style="padding:0;"><div class="sec-bar" style="border-bottom:none;">Purchase Order Details</div></div>
        </div>
        <div class="grid-2">
            <div class="col-half">
                <div style="font-size:12.5px; font-weight:800; color:#0f172a; margin-bottom:2px;"><?php echo htmlspecialchars($sname); ?></div>
                <div style="font-size:10.5px; color:#334155; line-height:1.4;">
                    <?php echo htmlspecialchars($saddress); ?><?php if ($scity !== '') echo '<br>' . htmlspecialchars($scity); ?>
                </div>
                <div style="margin-top:5px; padding-top:5px; border-top:1px dashed #cbd5e1; font-size:10.5px; line-height:1.45;">
                    <?php if ($sper_name !== '') { ?><div><b>Kind Attn:</b> <?php echo htmlspecialchars($sper_name); ?></div><?php } ?>
                    <div>
                        <?php if ($sper_mob !== '') echo '<b>Mobile:</b> ' . htmlspecialchars($sper_mob); ?>
                        <?php if ($sper_mob !== '' && $semail !== '') echo ' &nbsp;|&nbsp; '; ?>
                        <?php if ($semail !== '') echo '<b>Email:</b> ' . htmlspecialchars($semail); ?>
                    </div>
                    <div><b>Supplier GSTIN:</b> <?php echo htmlspecialchars($supplier_gst ?: 'Unregistered'); ?></div>
                </div>
            </div>
            <div class="col-half">
                <table class="kv-tbl">
                    <tr><td class="k">P.O. Number</td><td class="v" style="font-size:12px;">: <?php echo htmlspecialchars($po_no); ?></td></tr>
                    <tr><td class="k">P.O. Date</td><td class="v">: <?php echo htmlspecialchars($po_date); ?></td></tr>
                    <tr><td class="k">P.O. Validity</td><td class="v">: <?php echo htmlspecialchars($po_validity); ?></td></tr>
                    <?php if ($quot_ref !== '' || $quot_date !== '') { ?>
                    <tr><td class="k">Quotation Ref &amp; Date</td><td class="v">: <?php echo htmlspecialchars(trim($quot_ref . ($quot_date ? ' (' . $quot_date . ')' : ''))); ?></td></tr>
                    <?php } ?>
                    <?php if ($indent_ref !== '') { ?>
                    <tr><td class="k">Indent / PR Ref</td><td class="v">: <?php echo htmlspecialchars($indent_ref); ?></td></tr>
                    <?php } ?>
                    <?php if ($vendor_code !== '') { ?>
                    <tr><td class="k">Vendor Code</td><td class="v">: <?php echo htmlspecialchars($vendor_code); ?></td></tr>
                    <?php } ?>
                    <?php if ($order_by !== '' || $dept_name !== '') { ?>
                    <tr><td class="k">Ordered By / Dept</td><td class="v">: <?php echo htmlspecialchars(trim($order_by . ($dept_name ? ' (' . $dept_name . ')' : ''))); ?></td></tr>
                    <?php } ?>
                </table>
            </div>
        </div>

        <?php if ($remarks !== '') { ?>
        <div style="padding:5px 10px; background:#fffbeb; border-bottom:1px solid #0f172a; font-size:10.5px; color:#78350f;">
            <b>Special Instructions / Remarks:</b> <?php echo htmlspecialchars($remarks); ?>
        </div>
        <?php } ?>

        <!-- Items Table (Properly Aligned Columns!) -->
        <table class="items-tbl">
            <thead>
                <tr>
                    <th class="c" style="width:32px;">S.No</th>
                    <th>Description of Goods / Material Specification</th>
                    <th class="c" style="width:58px;">HSN</th>
                    <th class="c" style="width:44px;">UOM</th>
                    <th class="r" style="width:62px;">Qty</th>
                    <th class="r" style="width:72px;">Rate (₹)</th>
                    <?php if ($has_item_disc) { ?>
                    <th class="r" style="width:48px;">Dis %</th>
                    <th class="r" style="width:70px;">Net Rate</th>
                    <?php } ?>
                    <th class="r" style="width:82px;">Taxable (₹)</th>
                    <th class="c" style="width:68px;">GST %</th>
                    <th class="r" style="width:76px;">GST Amt (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                $tot_qty = 0.0;
                $tot_taxable_lines = 0.0;
                $tot_gst_lines = 0.0;
                foreach ($rows as $in) {
                    $pid = intval($in['product_id']);
                    $out = $this->Productmodel->get_product_column_data_with_id($pid, 'name,details');
                    $pro_name = !empty($out[0]['name']) ? $out[0]['name'] : ('Item #' . $pid);
                    $pro_det  = !empty($out[0]['details']) ? trim($out[0]['details']) : '';
                    $unit_name = $this->Base->get_unit_name_from_id($in['unitname_id']) ?: 'Nos';
                    $hsn  = isset($in['hsn']) ? trim($in['hsn']) : '';
                    $qunt = floatval($in['qunt']);
                    $rate = floatval($in['rate']);
                    $disc = floatval($in['disc']);
                    $net  = floatval($in['net']);
                    $amt  = floatval($in['amount']);
                    $igst_p = floatval(isset($in['itemigst']) ? $in['itemigst'] : 0);
                    $sgst_p = floatval(isset($in['itemsgst']) ? $in['itemsgst'] : 0);
                    $cgst_p = floatval(isset($in['itemcgst']) ? $in['itemcgst'] : 0);
                    $gst_rs = floatval(isset($in['itemgstrs']) ? $in['itemgstrs'] : 0);
                    $gdet   = isset($in['goodsdetails']) ? trim($in['goodsdetails']) : '';

                    $gst_lbl = ($igst_p > 0) ? (rtrim(rtrim(number_format($igst_p, 2), '0'), '.') . '% IGST')
                             : (($cgst_p > 0 || $sgst_p > 0) ? (rtrim(rtrim(number_format($cgst_p, 2), '0'), '.') . '+' . rtrim(rtrim(number_format($sgst_p, 2), '0'), '.') . '%') : '0%');

                    $tot_qty += $qunt;
                    $tot_taxable_lines += $amt;
                    $tot_gst_lines += $gst_rs;
                ?>
                <tr>
                    <td class="c"><?php echo $i++; ?></td>
                    <td>
                        <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($pro_name); ?></div>
                        <?php if (strlen($pro_det) > 1) { ?>
                            <div style="font-size:9.5px; color:#475569;"><?php echo htmlspecialchars($pro_det); ?></div>
                        <?php } ?>
                        <?php if ($gdet !== '' && strcasecmp($gdet, $pro_det) !== 0 && strcasecmp($gdet, trim($pro_name)) !== 0) { ?>
                            <div style="font-size:9.5px; color:#0369a1;"><?php echo htmlspecialchars($gdet); ?></div>
                        <?php } ?>
                    </td>
                    <td class="c"><?php echo htmlspecialchars($hsn ?: '-'); ?></td>
                    <td class="c"><?php echo htmlspecialchars($unit_name); ?></td>
                    <td class="r" style="font-weight:700;"><?php echo number_format($qunt, 2); ?></td>
                    <td class="r"><?php echo number_format($rate, 2); ?></td>
                    <?php if ($has_item_disc) { ?>
                    <td class="r"><?php echo number_format($disc, 2); ?>%</td>
                    <td class="r"><?php echo number_format($net, 2); ?></td>
                    <?php } ?>
                    <td class="r" style="font-weight:700;"><?php echo number_format($amt, 2); ?></td>
                    <td class="c" style="font-size:9.8px;"><?php echo htmlspecialchars($gst_lbl); ?></td>
                    <td class="r"><?php echo number_format($gst_rs, 2); ?></td>
                </tr>
                <?php } ?>

                <tr class="tot-row">
                    <td colspan="4" class="r">Total</td>
                    <td class="r"><?php echo number_format($tot_qty, 2); ?></td>
                    <td></td>
                    <?php if ($has_item_disc) echo '<td></td><td></td>'; ?>
                    <td class="r">₹<?php echo number_format($tot_taxable_lines, 2); ?></td>
                    <td></td>
                    <td class="r">₹<?php echo number_format($tot_gst_lines, 2); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Commercial Terms (Left) & Totals Breakdown (Right) -->
        <div class="bot-grid">
            <div class="bot-left">
                <div style="font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:0.4px; color:#0f172a; margin-bottom:5px; border-bottom:1px solid #cbd5e1; padding-bottom:3px;">
                    Commercial Terms &amp; Delivery Schedule
                </div>
                <table class="kv-tbl">
                    <tr><td class="k">Payment Terms</td><td class="v">: <?php echo htmlspecialchars($payment_t ?: '-'); ?></td></tr>
                    <tr><td class="k">Delivery Schedule</td><td class="v">: <?php echo htmlspecialchars(trim($del_sched . ($exp_del ? ' (Expected by ' . $exp_del . ')' : '')) ?: '-'); ?></td></tr>
                    <tr><td class="k">Place of Delivery</td><td class="v">: <?php echo htmlspecialchars($del_place ?: '-'); ?></td></tr>
                    <tr><td class="k">Mode of Dispatch</td><td class="v">: <?php echo htmlspecialchars($mod_of_dis ?: '-'); ?></td></tr>
                    <?php if ($loading_ch !== '') { ?>
                    <tr><td class="k">Loading / Packing</td><td class="v">: <?php echo htmlspecialchars($loading_ch); ?></td></tr>
                    <?php } ?>
                    <?php if ($mtc_req !== '') { ?>
                    <tr><td class="k">MTC / Test Cert.</td><td class="v">: <?php echo htmlspecialchars($mtc_req); ?></td></tr>
                    <?php } ?>
                    <?php if ($po_terms !== '') { ?>
                    <tr><td class="k">Warranty / Other Terms</td><td class="v">: <?php echo htmlspecialchars($po_terms); ?></td></tr>
                    <?php } ?>
                </table>

                <div class="words-box">
                    <div style="font-size:9.5px; text-transform:uppercase; color:#475569; font-weight:700;">Total PO Value (In Words)</div>
                    <div style="font-weight:800; color:#0f172a; margin-top:2px;"><?php echo htmlspecialchars($amount_word); ?></div>
                </div>
            </div>

            <div class="bot-right">
                <table class="sum-tbl">
                    <tr>
                        <td>Basic Amount</td>
                        <td class="r">₹<?php echo number_format($total_old > 0 ? $total_old : $taxable, 2); ?></td>
                    </tr>
                    <?php if ($dis_amt > 0 || $dis_per > 0) { ?>
                    <tr>
                        <td>Discount <?php echo $dis_per > 0 ? '(' . $dis_per . '%)' : ''; ?></td>
                        <td class="r">- ₹<?php echo number_format($dis_amt, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <?php if ($ffc_charge > 0) { ?>
                    <tr>
                        <td>Freight &amp; Forwarding (FFC)</td>
                        <td class="r">+ ₹<?php echo number_format($ffc_charge, 2); ?></td>
                    </tr>
                    <?php } ?>
                    <tr class="sub-row">
                        <td>Taxable Value</td>
                        <td class="r">₹<?php echo number_format($taxable + $ffc_charge, 2); ?></td>
                    </tr>

                    <?php if ($igst_total > 0) { ?>
                    <tr>
                        <td>IGST</td>
                        <td class="r">₹<?php echo number_format($igst_total + $ffc_gst_amt, 2); ?></td>
                    </tr>
                    <?php } elseif ($cgst_total > 0 || $sgst_total > 0) { ?>
                    <tr>
                        <td>CGST</td>
                        <td class="r">₹<?php echo number_format($cgst_total + ($ffc_gst_amt / 2), 2); ?></td>
                    </tr>
                    <tr>
                        <td>SGST</td>
                        <td class="r">₹<?php echo number_format($sgst_total + ($ffc_gst_amt / 2), 2); ?></td>
                    </tr>
                    <?php } else { ?>
                    <tr>
                        <td>Total GST (<?php echo htmlspecialchars($gst_type); ?>)</td>
                        <td class="r">₹<?php echo number_format($gstcharge, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <?php if ($roundoff != 0) { ?>
                    <tr>
                        <td>Round Off</td>
                        <td class="r"><?php echo ($roundoff > 0 ? '+' : '') . number_format($roundoff, 2); ?></td>
                    </tr>
                    <?php } ?>

                    <tr class="grand-row">
                        <td>GRAND TOTAL</td>
                        <td class="r">₹<?php echo number_format($grandtotal, 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Notes & General Conditions -->
        <div class="notes-sec">
            <div style="font-weight:800; color:#0f172a; text-transform:uppercase; font-size:9.8px; margin-bottom:3px;">General Terms &amp; Notes:</div>
            <?php if (!empty($comp['po_print_notes_status']) && $comp['po_print_notes_status'] === 'Yes' && !empty($comp['po_print_notes'])) { ?>
                <div><?php echo $comp['po_print_notes']; ?></div>
            <?php } else { ?>
                <ol style="margin:0; padding-left:16px;">
                    <li>Please mention the P.O. number and date on all your invoices and future correspondence.</li>
                    <li>Material will be checked as per our quality standards at our works.</li>
                    <li>Attach Material Test Certificate (MTC) / Inspection Report with every dispatch where applicable.</li>
                    <li>Please ensure safe packing so there is no transit damage to the material.</li>
                </ol>
            <?php } ?>
        </div>

        <!-- Signatures -->
        <div class="sig-grid">
            <div class="sig-cell">
                <div style="color:#475569; font-size:9.8px;">Supplier Acceptance</div>
                <div style="height:38px;"></div>
                <div class="sig-line">Sign &amp; Stamp</div>
            </div>
            <div class="sig-cell" style="text-align:right;">
                <div style="font-weight:800; color:#0f172a; font-size:10.5px;">For <?php echo htmlspecialchars($com_name); ?></div>
                <div style="height:38px;"></div>
                <div class="sig-line" style="text-align:center;">Authorised Signatory</div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($email_mode)): ?>
<script src="<?php echo base_url('assets/js/html2pdf.bundle.min.js'); ?>"></script>
<script>
window.generatePoPdfBase64 = function(filename) {
    return new Promise(function(resolve, reject) {
        if (typeof window.html2pdf !== 'function') {
            reject(new Error('PDF engine not loaded yet. Please wait 1 second and try again.'));
            return;
        }
        var el = document.querySelector('.po-sheet') || document.body;
        var opt = {
            margin: [4, 4, 4, 4],
            filename: filename || 'Purchase_Order.pdf',
            image: { type: 'jpeg', quality: 0.96 },
            html2canvas: { scale: 2, useCORS: true, logging: false, backgroundColor: '#ffffff', scrollY: 0, scrollX: 0 },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
            pagebreak: { mode: ['css', 'legacy'] }
        };
        window.html2pdf().set(opt).from(el).outputPdf('datauristring').then(resolve).catch(reject);
    });
};
</script>
<?php endif; ?>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
