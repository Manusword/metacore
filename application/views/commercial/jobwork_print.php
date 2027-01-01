<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Job Work Delivery Challan <?php echo htmlspecialchars($jw['challan_no']); ?></title>
<style>
body { font-family:'Segoe UI', Arial, sans-serif; color:#111; background:#fff; padding:20px; font-size:13px; }
.sheet { max-width:850px; margin:0 auto; border:1px solid #222; padding:20px; }
.hdr { display:flex; justify-content:space-between; border-bottom:2px solid #111; padding-bottom:10px; margin-bottom:14px; }
table { width:100%; border-collapse:collapse; margin-top:12px; }
th, td { border:1px solid #333; padding:8px; text-align:left; }
th { background:#fff; font-weight:700; }
.no-print { text-align:right; max-width:850px; margin:0 auto 10px; }
@media print { .no-print { display:none; } .sheet { border:none; } }
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()" style="padding:8px 16px; font-weight:700;">🖨 Print Challan (57F4 / ITC-04)</button></div>
<div class="sheet">
    <div class="hdr">
        <div>
            <h2 style="margin:0 0 4px;"><?php echo htmlspecialchars($company['full_name'] ?? 'METALCORE INDUSTRIES'); ?></h2>
            <div><?php echo nl2br(htmlspecialchars(!empty($company['full_address']) ? $company['full_address'] : ($company['address'] ?? ''))); ?></div>
            <div><b>GSTIN:</b> <?php echo htmlspecialchars(!empty($company['gstno']) ? $company['gstno'] : ($company['gst_no'] ?? '')); ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:16px; font-weight:800;">DELIVERY CHALLAN (JOB WORK - RULE 55 / ITC-04)</div>
            <div><b>Challan No:</b> <?php echo htmlspecialchars($jw['challan_no']); ?></div>
            <div><b>Date:</b> <?php echo htmlspecialchars($jw['challan_date']); ?></div>
            <div><b>Vehicle No:</b> <?php echo htmlspecialchars($jw['vehicle_no'] ?: '—'); ?></div>
        </div>
    </div>
    <p><b>To Job Worker:</b> <?php echo htmlspecialchars($jw['vendor_name']); ?> <?php if (!empty($jw['vendor_gstin'])): ?> | <b>GSTIN:</b> <?php echo htmlspecialchars($jw['vendor_gstin']); ?><?php endif; ?></p>
    <p><b>Nature of Processing:</b> <?php echo htmlspecialchars($jw['process_type']); ?> | <b>Expected Return:</b> <?php echo htmlspecialchars($jw['expected_return_date']); ?></p>
    <table>
        <thead><tr><th>Material Description</th><th>Grade</th><th>Issued Qty (Kg)</th><th>Allowed Loss %</th><th>Job Rate (₹/Kg)</th><th>Remarks</th></tr></thead>
        <tbody>
            <tr>
                <td><b><?php echo htmlspecialchars($jw['material_desc']); ?></b></td>
                <td><?php echo htmlspecialchars($jw['grade_name']); ?></td>
                <td><b><?php echo ind_num($jw['issued_qty_kg'], 2); ?></b></td>
                <td><?php echo $jw['allowed_loss_pct']; ?>%</td>
                <td>₹<?php echo ind_num($jw['rate_per_kg'], 2); ?></td>
                <td><?php echo htmlspecialchars($jw['remarks']); ?></td>
            </tr>
        </tbody>
    </table>
    <p style="margin-top:16px; font-size:12px;"><i>Declaration: Goods sent for Job Work under Section 143 of CGST Act — NOT FOR SALE.</i></p>
    <div style="margin-top:45px; display:flex; justify-content:space-between;">
        <div>Receiver / Job Worker Signature</div>
        <div><b>For <?php echo htmlspecialchars($company['full_name'] ?? 'METALCORE INDUSTRIES'); ?></b><br><br>Authorised Signatory</div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
