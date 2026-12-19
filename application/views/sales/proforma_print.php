<?php defined('BASEPATH') OR exit('No direct script access allowed');
$comp_name = !empty($company['full_name']) ? $company['full_name'] : 'MetalCore Industries';
$comp_addr = trim(implode(', ', array_filter(array($company['address'] ?? '', $company['city'] ?? '', $company['state'] ?? ''))));
$comp_gst  = $company['gst_no'] ?? '';
$comp_mob  = $company['mob1'] ?? '';
$comp_mail = $company['email'] ?? '';
$bank_name = $company['bank_name'] ?? '';
$bank_ac   = $company['account_no'] ?? ($company['bank_ac_no'] ?? '');
$bank_ifsc = $company['ifsc_code'] ?? ($company['ifsc'] ?? '');
$bal = max(0, floatval($pi['grand_total']) - floatval($pi['advance_received']));
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Proforma Invoice <?php echo htmlspecialchars($pi['pi_no']); ?></title>
<style>
body { font-family: Arial, Helvetica, sans-serif; color:#0f172a; margin:0; padding:18px; background:#f1f5f9; }
.sheet { max-width:820px; margin:0 auto; background:#fff; border:1px solid #cbd5e1; padding:24px 28px; }
.hdr { display:flex; justify-content:space-between; border-bottom:3px solid #e37209; padding-bottom:12px; margin-bottom:14px; }
.hdr h1 { margin:0; font-size:21px; color:#0f172a; }
.badge { background:#e37209; color:#fff; padding:5px 12px; border-radius:4px; font-weight:800; font-size:13px; letter-spacing:0.6px; }
.meta { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:16px; font-size:12.5px; }
.box { border:1px solid #cbd5e1; border-radius:6px; padding:10px 12px; }
table { width:100%; border-collapse:collapse; font-size:12.5px; margin-bottom:14px; }
th { background:#0f172a; color:#fff; padding:8px; text-align:left; }
td { padding:8px; border-bottom:1px solid #e2e8f0; }
.tr { text-align:right; }
.tot-box { width:320px; margin-left:auto; font-size:13px; }
.tot-box td { border:1px solid #cbd5e1; padding:6px 10px; }
.no-print { max-width:820px; margin:0 auto 12px; display:flex; justify-content:flex-end; gap:8px; }
@media print { body { background:#fff; padding:0; } .sheet { border:0; padding:0; } .no-print { display:none !important; } }
</style>
</head>
<body>
<div class="no-print">
    <button onclick="window.print()" style="background:#e37209;color:#fff;border:none;padding:8px 18px;border-radius:6px;font-weight:700;cursor:pointer;">🖨 Print / Save PDF</button>
</div>
<div class="sheet">
    <div class="hdr">
        <div>
            <h1><?php echo htmlspecialchars($comp_name); ?></h1>
            <div style="font-size:12px;color:#475569;margin-top:3px;"><?php echo htmlspecialchars($comp_addr); ?></div>
            <div style="font-size:12px;color:#475569;">GSTIN: <b><?php echo htmlspecialchars($comp_gst ?: 'N/A'); ?></b> | Ph: <?php echo htmlspecialchars($comp_mob); ?> | <?php echo htmlspecialchars($comp_mail); ?></div>
        </div>
        <div style="text-align:right;">
            <span class="badge">PROFORMA INVOICE</span>
            <div style="margin-top:8px;font-size:13px;"><b>PI No:</b> <?php echo htmlspecialchars($pi['pi_no']); ?></div>
            <div style="font-size:12px;"><b>Date:</b> <?php echo date('d-m-Y', strtotime($pi['pi_date'])); ?></div>
            <?php if (!empty($pi['valid_until'])): ?><div style="font-size:12px;"><b>Valid Upto:</b> <?php echo date('d-m-Y', strtotime($pi['valid_until'])); ?></div><?php endif; ?>
        </div>
    </div>

    <div class="meta">
        <div class="box">
            <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Bill To (Buyer)</div>
            <div style="font-size:14px;font-weight:800;margin-top:3px;"><?php echo htmlspecialchars($pi['customer_name']); ?></div>
            <?php if (!empty($pi['customer_address'])): ?><div style="margin-top:2px;color:#334155;"><?php echo htmlspecialchars($pi['customer_address']); ?></div><?php endif; ?>
            <?php if (!empty($pi['customer_gst'])): ?><div style="margin-top:3px;"><b>GSTIN:</b> <?php echo htmlspecialchars($pi['customer_gst']); ?></div><?php endif; ?>
        </div>
        <div class="box">
            <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Order &amp; Commercial Terms</div>
            <?php if (!empty($pi['quotation_no'])): ?><div><b>Quotation Ref:</b> <?php echo htmlspecialchars($pi['quotation_no']); ?></div><?php endif; ?>
            <?php if (!empty($pi['customer_po_ref'])): ?><div><b>Buyer Ref / PO:</b> <?php echo htmlspecialchars($pi['customer_po_ref']); ?></div><?php endif; ?>
            <div><b>Payment Terms:</b> <?php echo htmlspecialchars($pi['payment_terms']); ?></div>
            <div><b>Delivery Terms:</b> <?php echo htmlspecialchars($pi['delivery_terms']); ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr><th style="width:40px;">#</th><th>Description of Goods (Wire Rope / Strand)</th><th>Grade</th><th>HSN</th><th class="tr">Qty (Kg)</th><th class="tr">Rate (₹)</th><th class="tr">Taxable (₹)</th></tr>
        </thead>
        <tbody>
            <?php $i=1; foreach ($items as $it): ?>
            <tr>
                <td><?php echo $i++; ?></td>
                <td><b><?php echo htmlspecialchars($it['product_name']); ?></b></td>
                <td><?php echo htmlspecialchars($it['grade_name'] ?: '—'); ?></td>
                <td><?php echo htmlspecialchars($it['hsn_code'] ?: '7312'); ?></td>
                <td class="tr"><?php echo number_format($it['qty_kg'], 2); ?></td>
                <td class="tr"><?php echo number_format($it['rate_per_kg'], 2); ?></td>
                <td class="tr"><b><?php echo number_format($it['line_total'], 2); ?></b></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <table class="tot-box">
        <tr><td>Taxable Subtotal</td><td class="tr">₹ <?php echo number_format($pi['subtotal'], 2); ?></td></tr>
        <tr><td>GST @ <?php echo number_format($pi['gst_pct'], 1); ?>%</td><td class="tr">₹ <?php echo number_format($pi['gst_amount'], 2); ?></td></tr>
        <tr style="background:#f8fafc;font-weight:800;"><td>GRAND TOTAL</td><td class="tr">₹ <?php echo number_format($pi['grand_total'], 2); ?></td></tr>
        <?php if (floatval($pi['advance_received']) > 0): ?>
        <tr><td style="color:#16a34a;">Less: Advance Received</td><td class="tr" style="color:#16a34a;">- ₹ <?php echo number_format($pi['advance_received'], 2); ?></td></tr>
        <tr style="background:#fff7ed;font-weight:800;"><td>NET BALANCE PAYABLE</td><td class="tr">₹ <?php echo number_format($bal, 2); ?></td></tr>
        <?php endif; ?>
    </table>

    <div class="meta" style="margin-top:16px;">
        <div class="box">
            <div style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;">Bank Details for NEFT / RTGS</div>
            <div><b>Account Name:</b> <?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($bank_name): ?><div><b>Bank:</b> <?php echo htmlspecialchars($bank_name); ?></div><?php endif; ?>
            <?php if ($bank_ac): ?><div><b>A/C No:</b> <?php echo htmlspecialchars($bank_ac); ?></div><?php endif; ?>
            <?php if ($bank_ifsc): ?><div><b>IFSC:</b> <?php echo htmlspecialchars($bank_ifsc); ?></div><?php endif; ?>
        </div>
        <div class="box" style="text-align:right; display:flex; flex-direction:column; justify-content:space-between;">
            <div style="font-weight:700;">For <?php echo htmlspecialchars($comp_name); ?></div>
            <div style="margin-top:34px; border-top:1px solid #94a3b8; display:inline-block; padding-top:4px; font-size:12px;">Authorised Signatory</div>
        </div>
    </div>
</div>
</body>
</html>
