<?php defined('BASEPATH') OR exit('No direct script access allowed');
$is_dc = ($mode === 'dc');
$doc_title = $is_dc ? 'DELIVERY CHALLAN (NON-FINANCIAL)' : 'PACKING LIST (WEIGHT & SPOOL DETAILS)';
$comp_name = !empty($company['full_name']) ? $company['full_name'] : 'MetalCore Industries';
$comp_addr = !empty($company['full_address'])
    ? trim((string)$company['full_address'])
    : trim(implode(', ', array_filter(array($company['address'] ?? '', $company['city'] ?? '', $company['state'] ?? ''))));
$comp_gst  = !empty($company['gstno']) ? $company['gstno'] : ($company['gst_no'] ?? '');
$inv_no    = !empty($hdr['dispatch_no']) ? $hdr['dispatch_no'] : ('#' . $hdr['dispatch_id']);
$inv_dt    = !empty($hdr['entry_date']) ? date('d-m-Y', strtotime($hdr['entry_date'])) : date('d-m-Y');
$c_addr    = trim(implode(', ', array_filter(array($hdr['customer_address'] ?? '', $hdr['customer_city'] ?? '', $hdr['customer_state'] ?? ''))));
$grand_amt = floatval($hdr['grandtotal2'] ?? ($hdr['grandtotal'] ?? 0));
$need_ewb  = ($grand_amt >= 50000 && (empty($hdr['isexport']) || $hdr['isexport'] !== 'Yes') && empty($hdr['eway_bill_no']));
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_title . ' - ' . $inv_no); ?></title>
<style>
body { font-family: Arial, Helvetica, sans-serif; color:#0f172a; margin:0; padding:18px; background:#f1f5f9; }
.sheet { max-width:840px; margin:0 auto; background:#fff; border:1px solid #cbd5e1; padding:22px 26px; }
.hdr { display:flex; justify-content:space-between; border-bottom:3px solid #e37209; padding-bottom:10px; margin-bottom:14px; }
.hdr h1 { margin:0; font-size:20px; }
.badge { background:#f1f5f9; color:#0f172a; border:1.5px solid #0f172a; padding:5px 12px; border-radius:4px; font-weight:800; font-size:12px; letter-spacing:0.5px; }
.meta { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px; font-size:12.5px; }
.box { border:1px solid #cbd5e1; border-radius:6px; padding:10px 12px; }
table { width:100%; border-collapse:collapse; font-size:12px; margin-bottom:14px; }
th { background:#e2e8f0; color:#0f172a; padding:7px 8px; text-align:left; border:1px solid #334155; font-weight:800; }
td { padding:7px 8px; border:1px solid #cbd5e1; }
.tr { text-align:right; }
.tc { text-align:center; }
.note { font-size:11.5px; color:#475569; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:8px 10px; margin-bottom:14px; }
.sigs { display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-top:26px; text-align:center; font-size:12px; }
.sig-line { border-top:1px solid #64748b; padding-top:5px; margin-top:34px; font-weight:700; }
.no-print { max-width:840px; margin:0 auto 12px; display:flex; justify-content:space-between; align-items:center; }
@media print { body { background:#fff; padding:0; } .sheet { border:0; padding:0; } .no-print { display:none !important; } }
</style>
</head>
<body>
<div class="no-print">
    <div style="font-size:13px;font-weight:700;color:#334155;">
        <?php if ($is_dc): ?>
            <a href="<?php echo base_url('index.php/Dispatch/print_packing/' . intval($hdr['dispatch_id'])); ?>" style="color:#e37209;font-weight:700;">Switch to Packing List &rarr;</a>
        <?php else: ?>
            <a href="<?php echo base_url('index.php/Dispatch/print_dc/' . intval($hdr['dispatch_id'])); ?>" style="color:#e37209;font-weight:700;">Switch to Delivery Challan (DC) &rarr;</a>
        <?php endif; ?>
    </div>
    <button onclick="window.print()" style="background:#e37209;color:#fff;border:none;padding:8px 18px;border-radius:6px;font-weight:700;cursor:pointer;">🖨 Print / Save PDF</button>
</div>

<div class="sheet">
    <div class="hdr">
        <div>
            <h1><?php echo htmlspecialchars($comp_name); ?></h1>
            <div style="font-size:11.5px;color:#475569;margin-top:3px;"><?php echo htmlspecialchars($comp_addr); ?></div>
            <div style="font-size:11.5px;color:#475569;">GSTIN: <b><?php echo htmlspecialchars($comp_gst ?: 'N/A'); ?></b></div>
        </div>
        <div style="text-align:right;">
            <span class="badge"><?php echo htmlspecialchars($doc_title); ?></span>
            <div style="margin-top:7px;font-size:12.5px;"><b>Ref / Invoice No:</b> <?php echo htmlspecialchars($inv_no); ?></div>
            <div style="font-size:12px;"><b>Date:</b> <?php echo htmlspecialchars($inv_dt); ?></div>
        </div>
    </div>

    <div class="meta">
        <div class="box">
            <div style="font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;">Consignee / Ship To</div>
            <div style="font-size:14px;font-weight:800;margin-top:3px;"><?php echo htmlspecialchars($hdr['customer_name'] ?? 'Customer'); ?></div>
            <?php if ($c_addr): ?><div style="margin-top:2px;color:#334155;"><?php echo htmlspecialchars($c_addr); ?></div><?php endif; ?>
            <?php if (!empty($hdr['customer_gst'])): ?><div style="margin-top:3px;"><b>GSTIN:</b> <?php echo htmlspecialchars($hdr['customer_gst']); ?></div><?php endif; ?>
        </div>
        <div class="box">
            <div style="font-size:10.5px;font-weight:700;color:#64748b;text-transform:uppercase;">Transport &amp; Dispatch Details</div>
            <div<?php echo empty($hdr['vehicle_no']) ? ' data-pv-sec="DC" data-pv-warn="Vehicle No is missing on this dispatch"' : ''; ?>><b>Vehicle No:</b> <?php echo !empty($hdr['vehicle_no']) ? htmlspecialchars(strtoupper($hdr['vehicle_no'])) : '<span style="color:#b45309;font-weight:700;">⚠ Vehicle Missing</span>'; ?></div>
            <div<?php echo empty($hdr['lr_no']) ? ' data-pv-sec="DC" data-pv-warn="LR / GR No is missing on this dispatch"' : ''; ?>><b>LR / GR No:</b> <?php echo !empty($hdr['lr_no']) ? htmlspecialchars($hdr['lr_no']) : '<span style="color:#b45309;font-weight:700;">⚠ LR Missing</span>'; ?></div>
            <div<?php echo $need_ewb ? ' data-pv-sec="DC" data-pv-err="E-Way Bill No pending (Invoice >= Rs 50,000)"' : ''; ?>><b>E-Way Bill No:</b> <?php echo !empty($hdr['eway_bill_no']) ? htmlspecialchars($hdr['eway_bill_no']) : ($need_ewb ? '<span style="color:#dc2626;font-weight:800;">⚠ E-Way Bill Pending (&ge; ₹50,000)</span>' : '—'); ?></div>
            <div><b>Document Type:</b> <?php echo $is_dc ? 'Without Rate (Delivery Copy)' : 'Detailed Weight & Packing Slip'; ?></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="tc" style="width:36px;">#</th>
                <th>Product / Wire Rope &amp; Strand Specification</th>
                <th class="tc">Grade</th>
                <th class="tc">HSN</th>
                <th class="tc">Packing / Reels</th>
                <th class="tr">Net Wt (Kg)</th>
                <th class="tr">Gross Wt (Kg)</th>
                <th>Lot / Spool Ref</th>
            </tr>
        </thead>
        <tbody>
            <?php $i=1; $tot_net=0; $tot_grs=0; $tot_pkg=0; foreach ($items as $it):
                $nw = floatval($it['qty']);
                $gw = floatval($it['gross_weight'] ?? 0);
                if ($gw <= 0) $gw = $nw;
                $pk = intval($it['package_no'] ?? 0);
                $tot_net += $nw; $tot_grs += $gw; $tot_pkg += $pk;
            ?>
            <tr>
                <td class="tc"><?php echo $i++; ?></td>
                <td><b><?php echo htmlspecialchars($it['product_name']); ?></b></td>
                <td class="tc"><?php echo htmlspecialchars($it['grade_name'] ?: '—'); ?></td>
                <td class="tc"><?php echo htmlspecialchars($it['hsn'] ?: '7312'); ?></td>
                <td class="tc"><?php echo ($pk > 0 ? $pk . ' ' : '') . htmlspecialchars($it['packing_type'] ?: 'Wooden Reel'); ?></td>
                <td class="tr"><b><?php echo ind_num($nw, 2); ?></b></td>
                <td class="tr"><?php echo ind_num($gw, 2); ?></td>
                <td<?php echo (empty($it['spool_nos']) && empty($it['spool_batch_no'])) ? ' data-pv-sec="DC" data-pv-warn="No QC Spool / Lot linked on item ' . htmlspecialchars($it['product_name']) . '"' : ''; ?>><small><?php echo (!empty($it['spool_nos']) || !empty($it['spool_batch_no'])) ? htmlspecialchars($it['spool_nos'] ?: $it['spool_batch_no']) : '<span style="color:#b45309;font-weight:700;">⚠ No Spool Linked</span>'; ?></small></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background:#f8fafc;font-weight:800;">
                <td colspan="4" class="tr">TOTAL</td>
                <td class="tc"><?php echo ind_num($tot_pkg); ?> Pkgs</td>
                <td class="tr"><?php echo ind_num($tot_net, 2); ?> Kg</td>
                <td class="tr"><?php echo ind_num($tot_grs, 2); ?> Kg</td>
                <td>Tare: <?php echo ind_num(max(0, $tot_grs - $tot_net), 2); ?> Kg</td>
            </tr>
        </tfoot>
    </table>

    <?php if (!$is_dc && !empty($spools)): ?>
    <div style="font-size:12.5px;font-weight:800;margin:8px 0 6px;">Spool / Reel-Wise Packing Breakdown (<?php echo count($spools); ?> Spools)</div>
    <table>
        <thead>
            <tr><th class="tc">#</th><th>Spool / Reel No.</th><th>Lot No.</th><th>Product &amp; Grade</th><th class="tr">Dia (mm)</th><th class="tr">Length (m)</th><th class="tr">Net Wt (Kg)</th><th class="tc">Joints</th></tr>
        </thead>
        <tbody>
            <?php $k=1; $sp_wt=0; $sp_len=0; foreach ($spools as $sp):
                $sp_wt += floatval($sp['coil_weight']); $sp_len += floatval($sp['length_mtr'] ?? 0);
            ?>
            <tr>
                <td class="tc"><?php echo $k++; ?></td>
                <td><b><?php echo htmlspecialchars($sp['coil_no']); ?></b></td>
                <td><?php echo htmlspecialchars($sp['lot_no']); ?></td>
                <td><?php echo htmlspecialchars($sp['product_name']); ?> <small>(<?php echo htmlspecialchars($sp['grade_name']); ?>)</small></td>
                <td class="tr"><?php echo number_format(floatval($sp['finish_size']), 3); ?></td>
                <td class="tr"><?php echo number_format(floatval($sp['length_mtr'] ?? 0), 0); ?></td>
                <td class="tr"><b><?php echo number_format(floatval($sp['coil_weight']), 2); ?></b></td>
                <td class="tc"><?php echo intval($sp['no_of_joints'] ?? 0); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr style="background:#f8fafc;font-weight:800;">
                <td colspan="5" class="tr">SPOOL TOTAL</td>
                <td class="tr"><?php echo number_format($sp_len, 0); ?> m</td>
                <td class="tr"><?php echo number_format($sp_wt, 2); ?> Kg</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
    <?php endif; ?>

    <div class="note">
        <b>Note:</b> Material dispatched in good condition &amp; inspected as per Quality Control standards. <?php echo $is_dc ? 'This is a non-financial Delivery Challan copy without commercial rates.' : 'Gross weight includes wooden/steel reel tare weight.'; ?>
    </div>

    <div class="sigs">
        <div><div class="sig-line">Prepared By (Dispatch)</div></div>
        <div><div class="sig-line">Receiver's Signature &amp; Stamp</div></div>
        <div><div class="sig-line">For <?php echo htmlspecialchars($comp_name); ?></div></div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
