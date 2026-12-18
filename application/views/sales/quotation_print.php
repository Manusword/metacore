<?php defined('BASEPATH') OR exit('No direct script access allowed');
$h = $q['header'];
$items = $q['items'];
$comp = !empty($company) ? $company : array();
$cust = !empty($customer) ? $customer : array();

$comp_name = !empty($comp['full_name']) ? $comp['full_name'] : 'METALCORE INDUSTRIES';
$comp_logo = !empty($comp['logo']) ? base_url($comp['logo']) : '';
$comp_gst  = !empty($comp['gstno']) ? $comp['gstno'] : '';
$comp_addr = trim(implode(', ', array_filter(array(
    $comp['address'] ?? '',
    $comp['address2'] ?? '',
    $comp['city'] ?? '',
    $comp['state'] ?? '',
    $comp['pincode'] ?? ''
))));
$comp_phone = !empty($comp['phone']) ? $comp['phone'] : (!empty($comp['mobile']) ? $comp['mobile'] : ($comp['telphone'] ?? ''));
$comp_email = !empty($comp['email']) ? $comp['email'] : '';

$cust_addr = trim(implode(', ', array_filter(array(
    $cust['address'] ?? '',
    $cust['city'] ?? '',
    $cust['state'] ?? '',
    $cust['pin_code'] ?? ($cust['pincode'] ?? '')
))));

// Intra-state (CGST+SGST) vs Inter-state (IGST) detection by GSTIN state prefix
$c_st = substr(preg_replace('/\s+/', '', (string)$comp_gst), 0, 2);
$b_st = substr(preg_replace('/\s+/', '', (string)($h['customer_gst'] ?? '')), 0, 2);
$is_igst = ($c_st !== '' && $b_st !== '' && $c_st !== $b_st);

$gst_pct = floatval($h['gst_pct'] ?? 18);
$subtotal = floatval($h['subtotal'] ?? 0);
$gst_amt  = floatval($h['gst_amount'] ?? 0);
$grand    = floatval($h['grand_total'] ?? 0);
$tot_kg   = 0.0;
foreach ($items as $it) { $tot_kg += floatval($it['qty_kg'] ?? 0); }

// Indian Rupees in words helper
if (!function_exists('mc_inr_words')) {
    function mc_inr_words($num) {
        $no = (int)floor($num);
        if ($no === 0) return 'Zero Rupees Only';
        $words = array(0=>'',1=>'One',2=>'Two',3=>'Three',4=>'Four',5=>'Five',6=>'Six',7=>'Seven',8=>'Eight',9=>'Nine',
            10=>'Ten',11=>'Eleven',12=>'Twelve',13=>'Thirteen',14=>'Fourteen',15=>'Fifteen',16=>'Sixteen',17=>'Seventeen',18=>'Eighteen',19=>'Nineteen',
            20=>'Twenty',30=>'Thirty',40=>'Forty',50=>'Fifty',60=>'Sixty',70=>'Seventy',80=>'Eighty',90=>'Ninety');
        $digits = array('', 'Hundred', 'Thousand', 'Lakh', 'Crore');
        $str = array(); $i = 0; $len = strlen((string)$no);
        while ($i < $len) {
            $divider = ($i == 2) ? 10 : 100;
            $n = $no % $divider; $no = (int)floor($no / $divider); $i += ($divider == 10 ? 1 : 2);
            if ($n) {
                $c = count($str);
                $pl = ($c && $n > 9) ? '' : '';
                $hu = ($c == 1 && !empty($str[0])) ? ' and ' : '';
                $str[] = ($n < 21) ? ($words[$n] . ' ' . $digits[$c] . $pl . ' ' . $hu)
                                   : ($words[(int)floor($n / 10) * 10] . ' ' . $words[$n % 10] . ' ' . $digits[$c] . $pl . ' ' . $hu);
            } else { $str[] = null; }
        }
        return trim(preg_replace('/\s+/', ' ', implode('', array_reverse($str)))) . ' Rupees Only';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Quotation — <?php echo htmlspecialchars($h['quote_no']); ?></title>
<style>
* { box-sizing: border-box; }
body { font-family: 'Segoe UI', Arial, Helvetica, sans-serif; color: #111827; background: #f3f4f6; margin: 0; padding: 18px; font-size: 12.5px; line-height: 1.45; }
.toolbar { max-width: 880px; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; }
.btn-pr { background: #111827; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 700; cursor: pointer; font-size: 13px; }
.btn-pr:hover { background: #e37209; }
.sheet { max-width: 880px; margin: 0 auto; background: #fff; border: 1.5px solid #111; padding: 22px 24px; }
.top-hdr { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 14px; }
.brand-box { display: flex; align-items: flex-start; gap: 12px; }
.brand-box img { max-height: 58px; max-width: 120px; object-fit: contain; }
.brand-name { font-size: 20px; font-weight: 800; letter-spacing: 0.4px; margin: 0 0 3px; color: #111; }
.brand-sub { font-size: 11.5px; color: #374151; max-width: 440px; }
.doc-tag { text-align: right; }
.doc-title { font-size: 20px; font-weight: 900; letter-spacing: 1.5px; color: #111; border: 2px solid #111; padding: 4px 14px; display: inline-block; margin-bottom: 6px; }
.meta-grid { display: flex; gap: 14px; margin-bottom: 14px; }
.meta-box { flex: 1; border: 1px solid #374151; padding: 10px 12px; }
.meta-box h4 { margin: 0 0 6px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: #374151; border-bottom: 1px solid #d1d5db; padding-bottom: 4px; }
.meta-row { display: flex; justify-content: space-between; font-size: 12px; margin-bottom: 3px; }
table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
table.items th, table.items td { border: 1px solid #374151; padding: 7px 8px; vertical-align: top; }
table.items th { background: #fff; color: #111; font-weight: 800; font-size: 11.5px; text-transform: uppercase; border-bottom: 2px solid #111; }
.num { text-align: right; white-space: nowrap; }
.ctr { text-align: center; }
.summary-wrap { display: flex; justify-content: space-between; gap: 16px; margin-top: 12px; align-items: flex-start; }
.words-box { flex: 1.3; border: 1px solid #374151; padding: 10px 12px; font-size: 12px; }
.totals-box { flex: 1; border-collapse: collapse; width: 100%; }
.totals-box td { border: 1px solid #374151; padding: 6px 9px; font-size: 12.5px; }
.totals-box tr.grand td { font-size: 14px; font-weight: 900; border-top: 2px solid #111; border-bottom: 2px solid #111; background: #fff; }
.terms-box { margin-top: 14px; border: 1px solid #374151; padding: 10px 12px; font-size: 11.5px; }
.terms-box h4 { margin: 0 0 5px; font-size: 11.5px; text-transform: uppercase; }
.terms-box ul { margin: 4px 0 0 18px; padding: 0; }
.terms-box li { margin-bottom: 2px; }
.sign-row { margin-top: 34px; display: flex; justify-content: space-between; align-items: flex-end; }
.sign-col { width: 44%; }
.sign-col.right { text-align: right; }
.sign-line { margin-top: 42px; border-top: 1px solid #374151; padding-top: 4px; font-weight: 700; font-size: 12px; }
@media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none !important; }
    .sheet { border: 1px solid #111; max-width: 100%; padding: 14px 16px; }
}
</style>
</head>
<body>
<div class="toolbar">
    <div style="font-size:13px; color:#374151;"><b>Commercial Quotation Preview</b> — Ink-Saving Print Format</div>
    <div style="display:flex; gap:8px;">
        <button class="btn-pr" onclick="window.print()">🖨 Print / Save PDF</button>
    </div>
</div>

<div class="sheet">
    <!-- COMPANY HEADER -->
    <div class="top-hdr">
        <div class="brand-box">
            <?php if ($comp_logo): ?>
                <img src="<?php echo $comp_logo; ?>" alt="Logo">
            <?php endif; ?>
            <div>
                <h1 class="brand-name"><?php echo htmlspecialchars($comp_name); ?></h1>
                <div class="brand-sub">
                    <?php if ($comp_addr): ?><?php echo htmlspecialchars($comp_addr); ?><br><?php endif; ?>
                    <?php if ($comp_gst): ?><b>GSTIN:</b> <?php echo htmlspecialchars($comp_gst); ?><?php endif; ?>
                    <?php if ($comp_phone): ?> &nbsp;|&nbsp; <b>Ph:</b> <?php echo htmlspecialchars($comp_phone); ?><?php endif; ?>
                    <?php if ($comp_email): ?> &nbsp;|&nbsp; <b>Email:</b> <?php echo htmlspecialchars($comp_email); ?><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="doc-tag">
            <div class="doc-title">QUOTATION</div>
            <div style="font-size:12px;"><b>Quote No:</b> <?php echo htmlspecialchars($h['quote_no']); ?></div>
            <div style="font-size:12px;"><b>Date:</b> <?php echo date('d-m-Y', strtotime($h['quote_date'])); ?></div>
            <?php if (!empty($h['valid_until'])): ?>
                <div style="font-size:12px;"><b>Valid Till:</b> <?php echo date('d-m-Y', strtotime($h['valid_until'])); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- BUYER & COMMERCIAL TERMS GRID -->
    <div class="meta-grid">
        <div class="meta-box">
            <h4>Customer / Buyer Details</h4>
            <div style="font-size:14px; font-weight:800; margin-bottom:3px;"><?php echo htmlspecialchars($h['customer_name']); ?></div>
            <?php if ($cust_addr): ?><div style="font-size:11.5px; color:#374151; margin-bottom:3px;"><?php echo htmlspecialchars($cust_addr); ?></div><?php endif; ?>
            <?php if (!empty($h['contact_person'])): ?><div><b>Kind Attn:</b> <?php echo htmlspecialchars($h['contact_person']); ?></div><?php endif; ?>
            <?php if (!empty($h['contact_phone'])): ?><div><b>Phone:</b> <?php echo htmlspecialchars($h['contact_phone']); ?></div><?php endif; ?>
            <?php if (!empty($h['customer_gst'])): ?><div><b>GSTIN:</b> <?php echo htmlspecialchars($h['customer_gst']); ?></div><?php endif; ?>
        </div>
        <div class="meta-box">
            <h4>Commercial &amp; Delivery Terms</h4>
            <div class="meta-row"><span><b>Enquiry Ref:</b></span><span><?php echo htmlspecialchars($h['enquiry_ref'] ?: 'Direct Enquiry'); ?></span></div>
            <div class="meta-row"><span><b>Payment Terms:</b></span><span><?php echo htmlspecialchars($h['payment_terms'] ?: '30 Days Credit'); ?></span></div>
            <div class="meta-row"><span><b>Delivery Schedule:</b></span><span><?php echo htmlspecialchars($h['delivery_terms'] ?: 'Within 7-10 Days'); ?></span></div>
            <div class="meta-row"><span><b>Freight / Packing:</b></span><span><?php echo htmlspecialchars($h['freight_terms'] ?: 'Extra as actual'); ?></span></div>
            <div class="meta-row"><span><b>Tax Type:</b></span><span><?php echo $is_igst ? ('IGST @ ' . $gst_pct . '%') : ('CGST ' . ($gst_pct/2) . '% + SGST ' . ($gst_pct/2) . '%'); ?></span></div>
        </div>
    </div>

    <!-- LINE ITEMS TABLE -->
    <table class="items">
        <thead>
            <tr>
                <th class="ctr" style="width:4%;">#</th>
                <th style="width:36%;">Wire Rope / Strand Description</th>
                <th class="ctr" style="width:9%;">HSN</th>
                <th class="ctr" style="width:9%;">Grade</th>
                <th class="ctr" style="width:10%;">Constr.</th>
                <th class="num" style="width:10%;">Qty (Kg)</th>
                <th class="num" style="width:10%;">Rate (₹/Kg)</th>
                <th class="num" style="width:12%;">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($items as $it):
                $hsn = !empty($it['hsn_code']) ? $it['hsn_code'] : '7312';
                $alias = trim((string)($it['item_notes'] ?? ''));
            ?>
                <tr>
                    <td class="ctr"><?php echo $i++; ?></td>
                    <td>
                        <b><?php echo htmlspecialchars($it['product_name']); ?></b>
                        <?php if ($alias !== '' && strcasecmp($alias, trim((string)$it['product_name'])) !== 0): ?>
                            <br><span style="font-size:11px; color:#374151;">Buyer Desc: <?php echo htmlspecialchars($alias); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="ctr"><?php echo htmlspecialchars($hsn); ?></td>
                    <td class="ctr"><b><?php echo htmlspecialchars($it['grade_name'] ?: '—'); ?></b></td>
                    <td class="ctr"><?php echo htmlspecialchars($it['construction'] ?: '—'); ?></td>
                    <td class="num"><?php echo number_format(floatval($it['qty_kg']), 2); ?></td>
                    <td class="num"><?php echo number_format(floatval($it['rate_per_kg']), 2); ?></td>
                    <td class="num"><b><?php echo number_format(floatval($it['line_total']), 2); ?></b></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" class="num"><b>TOTAL QUANTITY</b></td>
                <td class="num"><b><?php echo number_format($tot_kg, 2); ?> Kg</b></td>
                <td class="num"><b>Taxable</b></td>
                <td class="num"><b>₹<?php echo number_format($subtotal, 2); ?></b></td>
            </tr>
        </tbody>
    </table>

    <!-- AMOUNT IN WORDS & TAX TOTALS -->
    <div class="summary-wrap">
        <div class="words-box">
            <b>Grand Total (In Words):</b><br>
            <div style="font-weight:700; margin:4px 0 8px;"><?php echo htmlspecialchars(mc_inr_words($grand)); ?></div>
            <?php if (!empty($comp['bank_name']) || !empty($comp['account_no'])): ?>
                <div style="border-top:1px solid #d1d5db; padding-top:6px; font-size:11.5px;">
                    <b>Bank Details:</b> <?php echo htmlspecialchars($comp['bank_name'] ?? ''); ?>
                    <?php if (!empty($comp['account_no'])): ?> | A/c: <b><?php echo htmlspecialchars($comp['account_no']); ?></b><?php endif; ?>
                    <?php if (!empty($comp['ifsc_code'])): ?> | IFSC: <b><?php echo htmlspecialchars($comp['ifsc_code']); ?></b><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div style="flex:1;">
            <table class="totals-box">
                <tr><td>Taxable Value</td><td class="num">₹<?php echo number_format($subtotal, 2); ?></td></tr>
                <?php if ($is_igst): ?>
                    <tr><td>IGST @ <?php echo $gst_pct; ?>%</td><td class="num">₹<?php echo number_format($gst_amt, 2); ?></td></tr>
                <?php else: ?>
                    <tr><td>CGST @ <?php echo ($gst_pct / 2); ?>%</td><td class="num">₹<?php echo number_format($gst_amt / 2, 2); ?></td></tr>
                    <tr><td>SGST @ <?php echo ($gst_pct / 2); ?>%</td><td class="num">₹<?php echo number_format($gst_amt / 2, 2); ?></td></tr>
                <?php endif; ?>
                <tr class="grand"><td>GRAND TOTAL</td><td class="num">₹<?php echo number_format($grand, 2); ?></td></tr>
            </table>
        </div>
    </div>

    <!-- TERMS & SIGNATURES -->
    <div class="terms-box">
        <h4>Terms &amp; Conditions</h4>
        <ul>
            <li>Quality &amp; Test Certificate (MTC + Spool-wise QC Report) will accompany every dispatch.</li>
            <li>Prices are valid up to <b><?php echo !empty($h['valid_until']) ? date('d-m-Y', strtotime($h['valid_until'])) : '15 days from quotation date'; ?></b>; subject to raw wire market variation thereafter.</li>
            <li>Returnable metallic bobbins / wooden drums (if supplied) must be returned within 30 days.</li>
            <?php if (!empty($h['remarks'])): ?><li><?php echo htmlspecialchars($h['remarks']); ?></li><?php endif; ?>
        </ul>
    </div>

    <div class="sign-row">
        <div class="sign-col">
            <div style="font-size:11.5px; color:#374151;">Thanking you and looking forward to your valued Purchase Order.</div>
            <div class="sign-line">Customer Acceptance / PO Confirmation</div>
        </div>
        <div class="sign-col right">
            <div style="font-weight:800;">For <?php echo htmlspecialchars($comp_name); ?></div>
            <div class="sign-line">Authorised Signatory</div>
        </div>
    </div>
</div>
</body>
</html>
