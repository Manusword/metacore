<?php defined('BASEPATH') OR exit('No direct script access allowed');
$h = $q['header'];
$items = $q['items'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Quotation <?php echo htmlspecialchars($h['quote_no']); ?></title>
<style>
body { font-family: 'Segoe UI', Arial, sans-serif; color:#111; background:#fff; margin:0; padding:20px; font-size:13px; }
.sheet { max-width:900px; margin:0 auto; border:1px solid #222; padding:20px; }
.hdr { display:flex; justify-content:space-between; border-bottom:2px solid #111; padding-bottom:10px; margin-bottom:14px; }
.hdr h2 { margin:0 0 4px; font-size:20px; }
table { width:100%; border-collapse:collapse; margin-top:12px; }
th, td { border:1px solid #333; padding:7px 8px; text-align:left; }
th { background:#fff; color:#111; font-weight:700; }
.num { text-align:right; }
.no-print { text-align:right; max-width:900px; margin:0 auto 10px; }
@media print { .no-print { display:none; } body { padding:0; } .sheet { border:none; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()" style="padding:8px 16px; font-weight:700; cursor:pointer;">🖨 Print / Save PDF</button>
</div>
<div class="sheet">
    <div class="hdr">
        <div>
            <h2><?php echo htmlspecialchars($company['full_name'] ?? 'METALCORE INDUSTRIES'); ?></h2>
            <div><?php echo htmlspecialchars($company['address'] ?? ''); ?></div>
            <div><b>GSTIN:</b> <?php echo htmlspecialchars($company['gstno'] ?? ''); ?> | <b>Phone:</b> <?php echo htmlspecialchars($company['phone'] ?? ($company['mobile'] ?? '')); ?></div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:18px; font-weight:800; letter-spacing:1px;">QUOTATION</div>
            <div><b>No:</b> <?php echo htmlspecialchars($h['quote_no']); ?></div>
            <div><b>Date:</b> <?php echo htmlspecialchars($h['quote_date']); ?></div>
            <div><b>Valid Until:</b> <?php echo htmlspecialchars($h['valid_until']); ?></div>
        </div>
    </div>

    <div style="display:flex; justify-content:space-between; gap:20px; margin-bottom:12px;">
        <div style="flex:1;">
            <b>To:</b><br>
            <b><?php echo htmlspecialchars($h['customer_name']); ?></b><br>
            <?php if (!empty($h['contact_person'])): ?>Attn: <?php echo htmlspecialchars($h['contact_person']); ?><br><?php endif; ?>
            <?php if (!empty($h['contact_phone'])): ?>Phone: <?php echo htmlspecialchars($h['contact_phone']); ?><br><?php endif; ?>
            <?php if (!empty($h['customer_gst'])): ?>GSTIN: <?php echo htmlspecialchars($h['customer_gst']); ?><?php endif; ?>
        </div>
        <div style="flex:1; text-align:right;">
            <?php if (!empty($h['enquiry_ref'])): ?><div><b>Enquiry Ref:</b> <?php echo htmlspecialchars($h['enquiry_ref']); ?></div><?php endif; ?>
            <div><b>Payment:</b> <?php echo htmlspecialchars($h['payment_terms']); ?></div>
            <div><b>Delivery:</b> <?php echo htmlspecialchars($h['delivery_terms']); ?></div>
            <div><b>Freight:</b> <?php echo htmlspecialchars($h['freight_terms']); ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr><th>#</th><th>Wire Rope / Strand Specification</th><th>Grade</th><th>Construction</th><th class="num">Qty (Kg)</th><th class="num">Rate (₹/Kg)</th><th class="num">Amount (₹)</th></tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($items as $it): ?>
                <tr>
                    <td><?php echo $i++; ?></td>
                    <td><b><?php echo htmlspecialchars($it['product_name']); ?></b><?php if (!empty($it['item_notes'])): ?><br><small><?php echo htmlspecialchars($it['item_notes']); ?></small><?php endif; ?></td>
                    <td><?php echo htmlspecialchars($it['grade_name']); ?></td>
                    <td><?php echo htmlspecialchars($it['construction']); ?></td>
                    <td class="num"><?php echo number_format($it['qty_kg'], 2); ?></td>
                    <td class="num"><?php echo number_format($it['rate_per_kg'], 2); ?></td>
                    <td class="num"><?php echo number_format($it['line_total'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr><td colspan="6" class="num"><b>Subtotal</b></td><td class="num"><b>₹<?php echo number_format($h['subtotal'], 2); ?></b></td></tr>
            <tr><td colspan="6" class="num">GST @ <?php echo $h['gst_pct']; ?>%</td><td class="num">₹<?php echo number_format($h['gst_amount'], 2); ?></td></tr>
            <tr><td colspan="6" class="num" style="font-size:15px;"><b>GRAND TOTAL</b></td><td class="num" style="font-size:15px;"><b>₹<?php echo number_format($h['grand_total'], 2); ?></b></td></tr>
        </tbody>
    </table>

    <div style="margin-top:16px;">
        <b>Terms & Remarks:</b><br>
        <?php echo nl2br(htmlspecialchars($h['remarks'])); ?>
    </div>

    <div style="margin-top:40px; display:flex; justify-content:space-between;">
        <div>Prepared By: <?php echo htmlspecialchars($h['created_by']); ?></div>
        <div style="text-align:right;"><b>For <?php echo htmlspecialchars($company['full_name'] ?? 'METALCORE INDUSTRIES'); ?></b><br><br><br>Authorised Signatory</div>
    </div>
</div>
</body>
</html>
