<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>8D CAPA Report — <?php echo htmlspecialchars($c['capa_no']); ?></title>
<style>
body { font-family:'Segoe UI', Arial, sans-serif; color:#111; background:#fff; padding:20px; font-size:13px; }
.sheet { max-width:860px; margin:0 auto; border:1px solid #222; padding:20px; }
.hdr { display:flex; justify-content:space-between; border-bottom:2px solid #111; padding-bottom:10px; margin-bottom:12px; }
.box { border:1px solid #333; padding:10px; margin-bottom:10px; }
.box h4 { margin:0 0 6px; font-size:13px; text-transform:uppercase; border-bottom:1px solid #ccc; padding-bottom:4px; }
.no-print { text-align:right; max-width:860px; margin:0 auto 10px; }
@media print { .no-print { display:none; } .sheet { border:none; } }
</style>
</head>
<body>
<div class="no-print"><button onclick="window.print()" style="padding:8px 16px; font-weight:700;">🖨 Print / Save 8D Report</button></div>
<div class="sheet">
    <div class="hdr">
        <div>
            <h2 style="margin:0 0 4px;"><?php echo htmlspecialchars($company['full_name'] ?? 'METALCORE INDUSTRIES'); ?></h2>
            <div><?php echo htmlspecialchars($company['full_address'] ?? ($company['address'] ?? '')); ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:16px; font-weight:800;">8D CORRECTIVE &amp; PREVENTIVE ACTION (CAPA)</div>
            <div style="font-size:11px; color:#0284c7; font-weight:700; margin-bottom:2px;">ISO 9001:2015 • Doc No: MC-QMS-F-07 | Rev: 00 | Clause 10.2</div>
            <div><b>CAPA No:</b> <?php echo htmlspecialchars($c['capa_no']); ?> | <b>Date:</b> <?php echo htmlspecialchars($c['complaint_date']); ?></div>
            <div><b>Status:</b> <?php echo htmlspecialchars($c['status']); ?> (Severity: <?php echo htmlspecialchars($c['severity']); ?>)</div>
        </div>
    </div>
    <div class="box">
        <h4>D1: Customer & Affected Material Details</h4>
        <b>Customer:</b> <?php echo htmlspecialchars($c['customer_name']); ?> | <b>Invoice/Spool:</b> <?php echo htmlspecialchars($c['invoice_no']); ?><br>
        <b>Product:</b> <?php echo htmlspecialchars($c['product_name']); ?> (Grade: <?php echo htmlspecialchars($c['grade_name']); ?>) | <b>Qty:</b> <?php echo $c['affected_qty_kg']; ?> Kg | <b>Category:</b> <?php echo htmlspecialchars($c['defect_category']); ?>
    </div>
    <div class="box"><h4>D2: Problem Description</h4><?php echo nl2br(htmlspecialchars($c['d2_problem_desc'] ?: '—')); ?></div>
    <div class="box"><h4>D3: Immediate Containment Action</h4><?php echo nl2br(htmlspecialchars($c['d3_containment'] ?: '—')); ?></div>
    <div class="box"><h4>D4: Root Cause Analysis (5-Why)</h4><?php echo nl2br(htmlspecialchars($c['d4_root_cause'] ?: '—')); ?></div>
    <div class="box"><h4>D5: Permanent Corrective Action</h4><?php echo nl2br(htmlspecialchars($c['d5_corrective_action'] ?: '—')); ?></div>
    <div class="box"><h4>D6/D7: Preventive Action & System Update</h4><?php echo nl2br(htmlspecialchars($c['d6_preventive_action'] ?: '—')); ?></div>
    <div style="margin-top:30px; display:flex; justify-content:space-between;">
        <div><b>CAPA Owner:</b> <?php echo htmlspecialchars($c['owner_name']); ?><br><b>Target Date:</b> <?php echo htmlspecialchars($c['target_close_date']); ?></div>
        <div style="text-align:right;"><b>Verified & Closed Date:</b> <?php echo htmlspecialchars($c['actual_close_date'] ?: 'Open'); ?><br><br>Quality Assurance Head</div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
