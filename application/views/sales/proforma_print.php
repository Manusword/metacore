<?php defined('BASEPATH') OR exit('No direct script access allowed');
$comp = !empty($company) ? $company : array();
$comp_name  = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo  = !empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '';
$comp_gst   = trim((string)($comp['gst_no'] ?? ($comp['gstno'] ?? '')));
$comp_addr  = trim((string)($comp['full_address'] ?? ''));
if ($comp_addr === '') {
    $comp_addr = trim(implode(', ', array_filter(array($comp['address'] ?? '', $comp['address2'] ?? '', $comp['city'] ?? '', $comp['state'] ?? '', $comp['pincode'] ?? ''))));
}
$comp_mob   = trim((string)($comp['mob1'] ?? ($comp['phone'] ?? ($comp['mobile'] ?? ($comp['telphone'] ?? '')))));
$comp_mail  = trim((string)($comp['email'] ?? ''));
$bank_name  = trim((string)($comp['bank_name'] ?? ''));
$bank_ac    = trim((string)($comp['account_no'] ?? ($comp['bank_ac_no'] ?? '')));
$bank_ifsc  = trim((string)($comp['ifsc_code'] ?? ($comp['ifsc'] ?? '')));

$c_st = substr(preg_replace('/\s+/', '', $comp_gst), 0, 2);
$b_st = substr(preg_replace('/\s+/', '', (string)($pi['customer_gst'] ?? '')), 0, 2);
$is_igst = ($c_st !== '' && $b_st !== '' && $c_st !== $b_st);

$subtotal = floatval($pi['subtotal'] ?? 0);
$gst_pct  = floatval($pi['gst_pct'] ?? 18);
$gst_amt  = floatval($pi['gst_amount'] ?? 0);
$grand    = floatval($pi['grand_total'] ?? 0);
$adv      = floatval($pi['advance_received'] ?? 0);
$bal      = max(0, $grand - $adv);
$tot_kg   = 0.0;
foreach ($items as $it) { $tot_kg += floatval($it['qty_kg'] ?? 0); }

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
                $hu = ($c == 1 && !empty($str[0])) ? ' and ' : '';
                $str[] = ($n < 21) ? ($words[$n] . ' ' . $digits[$c] . ' ' . $hu)
                                   : ($words[(int)floor($n / 10) * 10] . ' ' . $words[$n % 10] . ' ' . $digits[$c] . ' ' . $hu);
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
<title>Proforma Invoice — <?php echo htmlspecialchars($pi['pi_no']); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.42; }
    .toolbar { background: #0f172a; color: #fff; padding: 9px 18px; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page {
        width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff;
        padding: 12mm 12mm 13mm; box-shadow: 0 4px 18px rgba(0,0,0,0.20);
        display: flex; flex-direction: column;
    }
    .hdr { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; border-bottom: 2.5px solid #e37209; padding-bottom: 10px; margin-bottom: 12px; }
    .brand { display: flex; align-items: center; gap: 11px; flex: 1; }
    .logo-wrap { background: #fff; border: 1px solid #e2e8f0; border-radius: 9px; padding: 4px 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .logo-wrap img { max-height: 50px; max-width: 118px; object-fit: contain; border-radius: 6px; }
    .comp-name { font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 2px; letter-spacing: 0.2px; }
    .comp-meta { font-size: 9.8px; color: #475569; line-height: 1.38; }
    .doc-box { text-align: right; min-width: 190px; }
    .doc-pill { display: inline-block; background: #fff7ed; color: #c25e00; border: 1.5px solid #e37209; border-radius: 6px; padding: 4px 12px; font-size: 13px; font-weight: 800; letter-spacing: 0.8px; margin-bottom: 5px; }
    .doc-meta { font-size: 10.5px; color: #334155; line-height: 1.5; }
    .grid-2 { display: grid; grid-template-columns: 1.12fr 0.88fr; gap: 10px; margin-bottom: 12px; }
    .info-card { border: 1px solid #cbd5e1; border-radius: 6px; overflow: hidden; }
    .info-card-hd { background: #f1f5f9; border-bottom: 1px solid #cbd5e1; padding: 4px 10px; font-size: 9.6px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; color: #334155; }
    .info-card-bd { padding: 8px 10px; font-size: 10.5px; line-height: 1.48; }
    .kv { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 2px; }
    .kv span:first-child { color: #64748b; font-weight: 600; }
    .kv span:last-child { font-weight: 700; text-align: right; }
    table.items { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 10.3px; }
    table.items th { background: #e2e8f0; color: #0f172a; border: 1px solid #94a3b8; padding: 6px 6px; font-weight: 800; font-size: 9.5px; text-transform: uppercase; }
    table.items td { border: 1px solid #cbd5e1; padding: 6px 6px; vertical-align: top; }
    table.items tbody tr:nth-child(even) td { background: #f8fafc; }
    table.items tr.tot-row td { background: #f1f5f9 !important; border-top: 2px solid #64748b; font-weight: 800; }
    .num { text-align: right; white-space: nowrap; }
    .ctr { text-align: center; }
    .sum-grid { display: grid; grid-template-columns: 1.25fr 0.75fr; gap: 10px; align-items: start; margin-bottom: 12px; }
    .box-plain { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; font-size: 10.2px; }
    table.tots { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.tots td { border: 1px solid #cbd5e1; padding: 5px 8px; }
    table.tots tr.grand td { background: #f8fafc; border-top: 2px solid #64748b; font-size: 12px; font-weight: 800; }
    table.tots tr.bal td { background: #fff7ed; border-top: 2px solid #e37209; border-bottom: 2px solid #e37209; font-size: 12.2px; font-weight: 800; color: #0f172a; }
    .terms { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 11px; font-size: 10px; margin-bottom: 14px; background: #fcfcfd; }
    .terms h4 { margin: 0 0 4px; font-size: 10px; text-transform: uppercase; letter-spacing: 0.4px; color: #334155; }
    .terms ul { margin: 3px 0 0 16px; padding: 0; }
    .terms li { margin-bottom: 2px; }
    .sig-row { margin-top: auto; padding-top: 26px; display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; }
    .sig-col { width: 42%; font-size: 10.5px; }
    .sig-col.right { text-align: right; }
    .sig-line { margin-top: 38px; border-top: 1px solid #334155; padding-top: 4px; font-weight: 700; color: #334155; }
    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; padding: 10mm 11mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong>Proforma Invoice — <?php echo htmlspecialchars($pi['pi_no']); ?></strong>
    <div style="display:flex;gap:8px;">
        <button onclick="window.print()">&#128424; Print / Save PDF</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <div class="hdr">
        <div class="brand">
            <?php if ($comp_logo !== ''): ?>
                <div class="logo-wrap"><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" onerror="this.parentNode.style.display='none'"></div>
            <?php endif; ?>
            <div>
                <h1 class="comp-name"><?php echo htmlspecialchars($comp_name); ?></h1>
                <div class="comp-meta">
                    <?php if ($comp_addr !== ''): ?><?php echo htmlspecialchars($comp_addr); ?><br><?php endif; ?>
                    <?php if ($comp_gst !== ''): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($comp_gst); ?><?php endif; ?>
                    <?php if ($comp_mob !== ''): ?> &nbsp;|&nbsp; <strong>Ph:</strong> <?php echo htmlspecialchars($comp_mob); ?><?php endif; ?>
                    <?php if ($comp_mail !== ''): ?> &nbsp;|&nbsp; <strong>Email:</strong> <?php echo htmlspecialchars($comp_mail); ?><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="doc-box">
            <div class="doc-pill">PROFORMA INVOICE</div>
            <div class="doc-meta">
                <strong>PI No.:</strong> <?php echo htmlspecialchars($pi['pi_no']); ?><br>
                <strong>Date:</strong> <?php echo date('d-m-Y', strtotime($pi['pi_date'])); ?><br>
                <?php if (!empty($pi['valid_until'])): ?><strong>Valid Upto:</strong> <?php echo date('d-m-Y', strtotime($pi['valid_until'])); ?><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="info-card">
            <div class="info-card-hd">Bill To (Buyer Details)</div>
            <div class="info-card-bd">
                <div style="font-size:12.5px;font-weight:800;margin-bottom:2px;color:#0f172a;"><?php echo htmlspecialchars($pi['customer_name']); ?></div>
                <?php if (!empty($pi['customer_address'])): ?><div style="color:#475569;margin-bottom:3px;"><?php echo htmlspecialchars($pi['customer_address']); ?></div><?php endif; ?>
                <?php if (!empty($pi['customer_gst'])): ?><div><strong>GSTIN:</strong> <?php echo htmlspecialchars($pi['customer_gst']); ?></div><?php endif; ?>
            </div>
        </div>
        <div class="info-card">
            <div class="info-card-hd">Order &amp; Commercial Terms</div>
            <div class="info-card-bd">
                <?php if (!empty($pi['quotation_no'])): ?><div class="kv"><span>Quotation Ref:</span><span><?php echo htmlspecialchars($pi['quotation_no']); ?></span></div><?php endif; ?>
                <?php if (!empty($pi['customer_po_ref'])): ?><div class="kv"><span>Buyer PO Ref:</span><span><?php echo htmlspecialchars($pi['customer_po_ref']); ?></span></div><?php endif; ?>
                <div class="kv"><span>Payment:</span><span><?php echo htmlspecialchars($pi['payment_terms'] ?: '—'); ?></span></div>
                <div class="kv"><span>Delivery:</span><span><?php echo htmlspecialchars($pi['delivery_terms'] ?: '—'); ?></span></div>
                <div class="kv"><span>Tax Type:</span><span><?php echo $is_igst ? ('IGST @ ' . $gst_pct . '%') : ('CGST ' . ($gst_pct/2) . '% + SGST ' . ($gst_pct/2) . '%'); ?></span></div>
            </div>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th class="ctr" style="width:5%;">#</th>
                <th style="width:40%;">Description of Goods (Wire Rope / Strand)</th>
                <th class="ctr" style="width:11%;">Grade</th>
                <th class="ctr" style="width:10%;">HSN</th>
                <th class="num" style="width:11%;">Qty (Kg)</th>
                <th class="num" style="width:11%;">Rate (₹)</th>
                <th class="num" style="width:12%;">Taxable (₹)</th>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; foreach ($items as $it): ?>
            <tr>
                <td class="ctr"><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($it['product_name']); ?></strong></td>
                <td class="ctr"><?php echo htmlspecialchars($it['grade_name'] ?: '—'); ?></td>
                <td class="ctr"><?php echo htmlspecialchars($it['hsn_code'] ?: '7312'); ?></td>
                <td class="num"><?php echo number_format(floatval($it['qty_kg']), 2); ?></td>
                <td class="num"><?php echo number_format(floatval($it['rate_per_kg']), 2); ?></td>
                <td class="num"><strong><?php echo number_format(floatval($it['line_total']), 2); ?></strong></td>
            </tr>
            <?php endforeach; ?>
            <tr class="tot-row">
                <td colspan="4" class="num">TOTAL QUANTITY</td>
                <td class="num"><?php echo number_format($tot_kg, 2); ?> Kg</td>
                <td class="num">Taxable</td>
                <td class="num">₹<?php echo number_format($subtotal, 2); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="sum-grid">
        <div class="box-plain">
            <div style="font-size:9.5px;font-weight:700;color:#64748b;text-transform:uppercase;">Amount in Words</div>
            <div style="font-weight:800;margin:3px 0 8px;color:#0f172a;"><?php echo htmlspecialchars(mc_inr_words($adv > 0 ? $bal : $grand)); ?></div>
            <div style="border-top:1px solid #e2e8f0;padding-top:6px;font-size:9.8px;color:#334155;">
                <div style="font-size:9.2px;font-weight:700;color:#64748b;text-transform:uppercase;margin-bottom:2px;">Bank Details for NEFT / RTGS</div>
                <strong>Account Name:</strong> <?php echo htmlspecialchars($comp_name); ?><br>
                <?php if ($bank_name !== ''): ?><strong>Bank:</strong> <?php echo htmlspecialchars($bank_name); ?><?php endif; ?>
                <?php if ($bank_ac !== ''): ?><br><strong>A/c No.:</strong> <?php echo htmlspecialchars($bank_ac); ?><?php endif; ?>
                <?php if ($bank_ifsc !== ''): ?> &nbsp;|&nbsp; <strong>IFSC:</strong> <?php echo htmlspecialchars($bank_ifsc); ?><?php endif; ?>
            </div>
        </div>
        <table class="tots">
            <tr><td>Taxable Subtotal</td><td class="num">₹<?php echo number_format($subtotal, 2); ?></td></tr>
            <?php if ($is_igst): ?>
                <tr><td>IGST @ <?php echo number_format($gst_pct, 1); ?>%</td><td class="num">₹<?php echo number_format($gst_amt, 2); ?></td></tr>
            <?php else: ?>
                <tr><td>CGST @ <?php echo number_format($gst_pct / 2, 1); ?>%</td><td class="num">₹<?php echo number_format($gst_amt / 2, 2); ?></td></tr>
                <tr><td>SGST @ <?php echo number_format($gst_pct / 2, 1); ?>%</td><td class="num">₹<?php echo number_format($gst_amt / 2, 2); ?></td></tr>
            <?php endif; ?>
            <tr class="<?php echo $adv > 0 ? 'grand' : 'bal'; ?>"><td>GRAND TOTAL</td><td class="num">₹<?php echo number_format($grand, 2); ?></td></tr>
            <?php if ($adv > 0): ?>
                <tr><td style="color:#15803d;font-weight:700;">Less: Advance Received</td><td class="num" style="color:#15803d;font-weight:700;">- ₹<?php echo number_format($adv, 2); ?></td></tr>
                <tr class="bal"><td>NET BALANCE PAYABLE</td><td class="num">₹<?php echo number_format($bal, 2); ?></td></tr>
            <?php endif; ?>
        </table>
    </div>

    <div class="terms">
        <h4>Declaration / Terms</h4>
        <ul>
            <li>This is a Proforma Invoice issued for advance payment / order confirmation purpose only and not a Tax Invoice.</li>
            <li>Final Tax Invoice &amp; Quality Test Certificate (MTC) will be issued at the time of dispatch.</li>
            <li>Goods once manufactured as per order specification are subject to standard company terms.</li>
        </ul>
    </div>

    <div class="sig-row">
        <div class="sig-col">
            <div style="font-size:9.8px;color:#475569;">Please share payment UTR / reference after NEFT/RTGS transfer.</div>
            <div class="sig-line">Buyer Acknowledgement</div>
        </div>
        <div class="sig-col right">
            <div style="font-weight:800;color:#0f172a;">For <?php echo htmlspecialchars($comp_name); ?></div>
            <div class="sig-line">Authorised Signatory</div>
        </div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
