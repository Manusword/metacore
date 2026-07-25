<?php 
$design = $this->Company->design();
$company = $this->Company->profile();

// Company Details
$com_name = isset($company[0]['full_name']) ? $company[0]['full_name'] : '';
$com_gst = isset($company[0]['gstno']) ? $company[0]['gstno'] : '';
$com_address1 = isset($company[0]['full_address']) ? $company[0]['full_address'] : '';
$com_email = isset($company[0]['email']) ? $company[0]['email'] : '';
$logo = isset($company[0]['logo']) ? base_url().$company[0]['logo'] : ''; 

// Supplier Details
$sname = isset($supplier[0]['name']) ? $supplier[0]['name'] : '';
$saddress = isset($supplier[0]['address']) ? $supplier[0]['address'] : '';
$scity = isset($supplier[0]['city']) ? ($supplier[0]['city'].' '.($supplier[0]['state'] ?? '').' '.($supplier[0]['zip'] ?? '')) : '';
$sper_name = isset($supplier[0]['con_name1']) ? $supplier[0]['con_name1'] : '';
$sper_mob = isset($supplier[0]['con_mob1']) ? $supplier[0]['con_mob1'] : '';
$semail = isset($supplier[0]['con_email1']) ? $supplier[0]['con_email1'] : '';
$supplier_gst = isset($supplier[0]['gst_no']) ? $supplier[0]['gst_no'] : '';

// Invoice Header Details
$invoice_no = isset($res2[0]['invoice_no']) ? $res2[0]['invoice_no'] : '';
$invoice_date = isset($res2[0]['invoice_date']) ? $this->Base->change_date_dmy($res2[0]['invoice_date']) : '';
$transport_mode = isset($res2[0]['transport_mode']) ? $res2[0]['transport_mode'] : '';
$vehicle_no = isset($res2[0]['vehicle_no']) ? $res2[0]['vehicle_no'] : '';
$gate_pass_no = isset($res2[0]['gate_pass_no']) ? $res2[0]['gate_pass_no'] : '';
$raw_material_from = isset($res2[0]['raw_material_from']) ? $res2[0]['raw_material_from'] : '';
$remarks = isset($res2[0]['remarks']) ? $res2[0]['remarks'] : '';

// Financial Totals
$total_old = isset($res2[0]['total_old']) ? floatval($res2[0]['total_old']) : 0.00;
$dis_per = isset($res2[0]['dis_per']) ? floatval($res2[0]['dis_per']) : 0.00;
$dis_amt = isset($res2[0]['dis_amt']) ? floatval($res2[0]['dis_amt']) : 0.00;
$total = isset($res2[0]['total']) ? floatval($res2[0]['total']) : 0.00;
$ffc_charge = isset($res2[0]['ffc_charge']) ? floatval($res2[0]['ffc_charge']) : 0.00;
$ffc_gst_per = isset($res2[0]['ffc_gst_per']) ? floatval($res2[0]['ffc_gst_per']) : 0.00;
$ffc_gst_amt = isset($res2[0]['ffc_gst_amt']) ? floatval($res2[0]['ffc_gst_amt']) : 0.00;
$ffc_amt = isset($res2[0]['ffc_amt']) ? floatval($res2[0]['ffc_amt']) : 0.00;
$gstval = isset($res2[0]['gstval']) ? $res2[0]['gstval'] : '';
$gstcharge = isset($res2[0]['gstcharge']) ? floatval($res2[0]['gstcharge']) : 0.00;
$roundoff = isset($res2[0]['roundoff']) ? floatval($res2[0]['roundoff']) : 0.00;
$grandtotal = isset($res2[0]['grandtotal']) ? floatval($res2[0]['grandtotal']) : 0.00;
$gst_type = isset($res2[0]['gst_type']) ? $res2[0]['gst_type'] : '';

// Colors from company design
$primary_color = !empty($company[0]['design1_bg_color']) ? $company[0]['design1_bg_color'] : '#1e293b';
$font_color = !empty($company[0]['design1_ft_color']) ? $company[0]['design1_ft_color'] : '#ffffff';
?> 

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Invoice - <?php echo $invoice_no; ?></title>
    <style>
        body {
            color: #1e293b;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            background: #ffffff;
            margin: 0;
            padding: 10px;
        }
        .maindiv {
            width: 100%;
            background: #fff;
            padding: 0;
        }
        h1, h2, h3, h4, h5, h6 {
            margin: 0;
        }
        .inventory-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 11px;
        }
        .inventory-table th, .inventory-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: left;
        }
        .inventory-table th {
            background: <?php echo $primary_color; ?> !important;
            color: <?php echo $font_color; ?> !important;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            border: 1px solid <?php echo $primary_color; ?>;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .inventory-table td {
            color: #334155;
        }
        .header-table {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
        }
        .header-table td {
            padding: 5px;
            vertical-align: top;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-weight-bold {
            font-weight: bold;
        }
        .details-grid {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .details-grid td {
            border: 1px solid #e2e8f0;
            padding: 8px;
            vertical-align: top;
            width: 50%;
        }
        .summary-table {
            width: 300px;
            margin-left: auto;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .summary-table td {
            padding: 5px 8px;
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
<div class="maindiv">
    <!-- Header Block -->
    <table class="header-table">
        <tr>
            <td style="width: 15%;">
                <?php if(!empty($logo)) { ?>
                    <img src="<?php echo $logo; ?>" style="max-height: 80px; max-width: 120px;">
                <?php } ?>
            </td>
            <td style="width: 55%;">
                <h2 style="color: <?php echo $primary_color; ?>; font-weight: bold; margin-bottom: 5px;"><?php echo $com_name; ?></h2>
                <p style="margin: 0; color: #64748b;">
                    <?php echo $com_address1; ?><br>
                    <strong>GSTIN:</strong> <?php echo $com_gst; ?><br>
                    <strong>Email:</strong> <?php echo $com_email; ?>
                </p>
            </td>
            <td style="width: 30%; text-align: right; vertical-align: middle;">
                <h3 style="text-transform: uppercase; letter-spacing: 1px; color: <?php echo $primary_color; ?>; border: 2px solid <?php echo $primary_color; ?>; padding: 8px; display: inline-block;">Goods Receipt Note</h3>
            </td>
        </tr>
    </table>

    <hr style="border: 0; border-top: 1px solid #cbd5e1; margin: 15px 0;">

    <!-- Info Grid Side-by-Side -->
    <table class="details-grid">
        <tr>
            <td>
                <h4 style="color: <?php echo $primary_color; ?>; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; margin-bottom: 8px;">Supplier Details</h4>
                <strong><?php echo $sname; ?></strong><br>
                <?php echo $saddress; ?><br>
                <?php echo $scity; ?><br>
                <?php if(!empty($supplier_gst)) { ?>
                    <strong>GSTIN:</strong> <?php echo $supplier_gst; ?><br>
                <?php } ?>
                <strong>Contact Name:</strong> <?php echo $sper_name; ?><br>
                <strong>Mobile:</strong> <?php echo $sper_mob; ?>
            </td>
            <td>
                <h4 style="color: <?php echo $primary_color; ?>; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px; margin-bottom: 8px;">Invoice & Transport Details</h4>
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        <td style="border: 0; padding: 3px 0; width: 40%;"><strong>Invoice No:</strong></td>
                        <td style="border: 0; padding: 3px 0;"><?php echo $invoice_no; ?></td>
                    </tr>
                    <tr>
                        <td style="border: 0; padding: 3px 0;"><strong>Invoice Date:</strong></td>
                        <td style="border: 0; padding: 3px 0;"><?php echo $invoice_date; ?></td>
                    </tr>
                    <tr>
                        <td style="border: 0; padding: 3px 0;"><strong>Transport Mode:</strong></td>
                        <td style="border: 0; padding: 3px 0;"><?php echo $transport_mode; ?></td>
                    </tr>
                    <tr>
                        <td style="border: 0; padding: 3px 0;"><strong>Vehicle No:</strong></td>
                        <td style="border: 0; padding: 3px 0;"><?php echo $vehicle_no; ?></td>
                    </tr>
                    <tr>
                        <td style="border: 0; padding: 3px 0;"><strong>Gate Pass No:</strong></td>
                        <td style="border: 0; padding: 3px 0;"><?php echo $gate_pass_no; ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <!-- Line Items Table -->
    <table class="inventory-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 45%;">Description of Goods</th>
                <th style="width: 10%;" class="text-center">HSN</th>
                <th style="width: 10%;" class="text-right">Qty</th>
                <th style="width: 8%;" class="text-center">UOM</th>
                <th style="width: 10%;" class="text-right">Rate</th>
                <th style="width: 12%;" class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $i = 1;
            $total_qty = 0;
            if (!empty($res3)) {
                foreach ($res3 as $row) {
                    $pname = isset($row['pname']) ? $row['pname'] : '';
                    $hsn = isset($row['hsn']) ? $row['hsn'] : '';
                    $qty = isset($row['total_qty_list']) ? floatval($row['total_qty_list']) : 0;
                    $unit = isset($row['uname']) ? $row['uname'] : '';
                    $rate = isset($row['price']) ? floatval($row['price']) : 0;
                    $amount = isset($row['total_amount_list']) ? floatval($row['total_amount_list']) : 0;
                    
                    $total_qty += $qty;
                    ?>
                    <tr>
                        <td class="text-center"><?php echo $i++; ?></td>
                        <td><strong><?php echo $pname; ?></strong></td>
                        <td class="text-center"><?php echo $hsn; ?></td>
                        <td class="text-right"><?php echo number_format($qty, 2); ?></td>
                        <td class="text-center"><?php echo $unit; ?></td>
                        <td class="text-right">₹<?php echo number_format($rate, 2); ?></td>
                        <td class="text-right">₹<?php echo number_format($amount, 2); ?></td>
                    </tr>
                    <?php 
                }
            } else {
                ?>
                <tr>
                    <td colspan="7" class="text-center">No items found for this invoice.</td>
                </tr>
                <?php 
            }
            ?>
            <tr style="background: #f8fafc; font-weight: bold;">
                <td colspan="3" class="text-right">Total Quantity:</td>
                <td class="text-right"><?php echo number_format($total_qty, 2); ?></td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>

    <!-- Financial summary block -->
    <table style="width: 100%;">
        <tr>
            <td style="width: 60%; vertical-align: top;">
                <?php if(!empty($remarks)) { ?>
                    <div style="background-color: #f8fafc; border: 1px dashed #cbd5e1; padding: 10px; border-radius: 4px; margin-top: 15px;">
                        <strong>Remarks/Notes:</strong><br>
                        <?php echo nl2br($remarks); ?>
                    </div>
                <?php } ?>
            </td>
            <td style="width: 40%; vertical-align: top;">
                <table class="summary-table">
                    <tr>
                        <td><strong>Sub Total</strong></td>
                        <td class="text-right">₹<?php echo number_format($total_old, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Discount (<?php echo $dis_per; ?>%)</td>
                        <td class="text-right">-₹<?php echo number_format($dis_amt, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Taxable Value</td>
                        <td class="text-right">₹<?php echo number_format($total, 2); ?></td>
                    </tr>
                    <tr>
                        <td>FFC Charges (with GST)</td>
                        <td class="text-right">₹<?php echo number_format($ffc_amt, 2); ?></td>
                    </tr>
                    <tr>
                        <td>GST (<?php echo !empty($gst_type) ? $gst_type : 'CGST/SGST/IGST'; ?>)</td>
                        <td class="text-right">₹<?php echo number_format($gstcharge, 2); ?></td>
                    </tr>
                    <tr>
                        <td>Round Off</td>
                        <td class="text-right">₹<?php echo number_format($roundoff, 2); ?></td>
                    </tr>
                    <tr style="background: <?php echo $primary_color; ?> !important; color: <?php echo $font_color; ?> !important; font-weight: bold; font-size: 12px;">
                        <td><strong>Grand Total</strong></td>
                        <td class="text-right"><strong>₹<?php echo number_format($grandtotal, 2); ?></strong></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
