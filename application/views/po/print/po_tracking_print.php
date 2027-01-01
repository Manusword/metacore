<?php
$comp = isset($company) && is_array($company) ? $company : array();
$po   = isset($po) && is_array($po) ? $po : array();
$items = isset($items) && is_array($items) ? $items : array();
$inv_lines = isset($inv_lines) && is_array($inv_lines) ? $inv_lines : array();
$qc_coils_map = isset($qc_coils_map) && is_array($qc_coils_map) ? $qc_coils_map : array();
$qc_by_po = isset($qc_by_po) && is_array($qc_by_po) ? $qc_by_po : array();
$qc_by_item = isset($qc_by_item) && is_array($qc_by_item) ? $qc_by_item : array();

$po_id = intval($po['po_id'] ?? 0);
$po_no = (string)($po['po_no'] ?? ('PO-' . $po_id));
$po_stage = intval($po['stage'] ?? 1);
$stage_lbl = ($po_stage >= 5) ? 'Sent to Supplier' : (($po_stage === 4) ? 'Approved' : (($po_stage === 3) ? 'Rejected' : 'Pending Approval'));

$tot_ordered = 0.0;
foreach ($items as $it) $tot_ordered += floatval($it['qunt'] ?? 0);
$tot_invoiced   = floatval($qc_by_po['invoiced_qty'] ?? 0);
$tot_approved   = floatval($qc_by_po['approved_qty'] ?? 0);
$tot_pend_qc    = floatval($qc_by_po['pending_qc_qty'] ?? 0);
$tot_rejected   = floatval($qc_by_po['rejected_qty'] ?? 0);
$tot_bal_order  = max(0.0, $tot_ordered - $tot_invoiced);
$inv_cnt        = intval($qc_by_po['inv_count'] ?? 0);
$pend_qc_cnt    = intval($qc_by_po['pending_qc_inv_count'] ?? 0);

$c_name = trim((string)($comp['full_name'] ?? 'Metalcore Industries'));
$c_addr = trim((string)($comp['full_address'] ?? ''));
$c_gst  = trim((string)($comp['gstno'] ?? ''));
$c_mob  = trim((string)($comp['mob1'] ?? ''));
$c_mail = trim((string)($comp['email'] ?? ''));
$c_logo = !empty($comp['logo']) ? base_url($comp['logo']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>PO Receipt &amp; QC Status — <?php echo htmlspecialchars($po_no); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.4; }
    .toolbar {
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
        position: sticky; top: 0; z-index: 100;
    }
    .toolbar button, .toolbar a {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 6px 13px; font-weight: 700; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 5px;
    }
    .toolbar a.sec-btn { background: #334155; }
    .sheet {
        width: 210mm; min-height: 297mm; margin: 14px auto; background: #fff;
        padding: 12mm 12mm 14mm 12mm; box-shadow: 0 8px 28px rgba(15,23,42,0.22);
    }
    .hdr-box {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        border-bottom: 2.5px solid #e37209; padding-bottom: 9px; margin-bottom: 11px;
    }
    .hdr-logo img { max-height: 50px; max-width: 140px; object-fit: contain; }
    .hdr-comp h2 { margin: 0; font-size: 16px; font-weight: 900; color: #0f172a; }
    .hdr-comp div { font-size: 10px; color: #475569; }
    .hdr-title { text-align: right; }
    .hdr-title .doc-badge {
        display: inline-block; background: #fff7ed; color: #c2410c; border: 1.5px solid #e37209; padding: 3px 9px;
        border-radius: 4px; font-size: 10px; font-weight: 800; letter-spacing: 0.4px;
    }
    .hdr-title h3 { margin: 4px 0 1px; font-size: 14px; font-weight: 900; color: #e37209; }

    .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 11px; }
    .meta-card { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; }
    .meta-card h4 { margin: 0 0 5px; font-size: 10.5px; text-transform: uppercase; color: #e37209; letter-spacing: 0.4px; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; }
    .meta-row { display: flex; justify-content: space-between; gap: 8px; font-size: 10.5px; margin-bottom: 2px; }
    .meta-row span { color: #64748b; }
    .meta-row strong { color: #0f172a; text-align: right; }

    .kpi-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 7px; margin-bottom: 12px; }
    .kpi-box { border: 1px solid #cbd5e1; border-left: 3.5px solid #334155; border-radius: 6px; padding: 7px 9px; background: #fff; }
    .kpi-box.green { border-left-color: #16a34a; background: #f0fdf4; }
    .kpi-box.amber { border-left-color: #d97706; background: #fffbeb; }
    .kpi-box.red   { border-left-color: #dc2626; background: #fef2f2; }
    .kpi-box.blue  { border-left-color: #0284c7; background: #f0f9ff; }
    .kpi-lbl { font-size: 9px; font-weight: 800; text-transform: uppercase; color: #64748b; }
    .kpi-val { font-size: 14px; font-weight: 900; color: #0f172a; margin-top: 2px; }
    .kpi-sub { font-size: 9.5px; color: #475569; margin-top: 1px; }

    .sec-title {
        font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.4px;
        color: #0f172a; background: #f1f5f9; border-left: 4px solid #e37209;
        padding: 5px 9px; margin: 12px 0 6px; border-radius: 0 4px 4px 0;
        display: flex; justify-content: space-between; align-items: center;
    }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 10px; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: middle; }
    th { background: #f1f5f9; color: #0f172a; font-weight: 800; text-align: left; font-size: 9.5px; border-bottom: 1.5px solid #94a3b8; }
    .num { text-align: right; white-space: nowrap; }
    .ctr { text-align: center; }
    tr.row-pend td { background: #fffbeb; }
    tfoot td { background: #f1f5f9; font-weight: 800; border-top: 2px solid #0f172a; }

    .pill { display: inline-block; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 800; white-space: nowrap; }
    .pill-pass { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .pill-pend { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    .pill-rej  { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
    .pill-dir  { background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc; }

    .qc-card { border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 9px; overflow: hidden; page-break-inside: avoid; }
    .qc-card-hd { background: #f8fafc; padding: 6px 9px; border-bottom: 1px solid #cbd5e1; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; font-size: 10px; }
    .qc-card-pend { border: 1.5px solid #f59e0b; background: #fffbeb; padding: 8px 10px; border-radius: 6px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }

    .sig-row { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-top: 22px; page-break-inside: avoid; }
    .sig-box { border-top: 1px solid #64748b; padding-top: 5px; text-align: center; font-size: 10px; color: #475569; font-weight: 700; }

    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .sheet { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 8mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div>
        <strong>📋 PO Material Receipt &amp; Incoming RM QC Status Sheet</strong>
        <span style="opacity:0.75; margin-left:8px;">PO #<?php echo htmlspecialchars($po_no); ?> &bull; <?php echo htmlspecialchars((string)($po['supplier_name'] ?? '')); ?></span>
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <?php if ($pend_qc_cnt > 0 && !empty($qc_by_po['first_pending_det_id'])): ?>
            <a href="<?php echo base_url('index.php/Welcome/home?Qc/rm_qc_add/0/' . intval($qc_by_po['first_pending_det_id'])); ?>" target="_blank" style="background:#d97706;">🔬 Do Pending RM QC</a>
        <?php endif; ?>
        <a href="<?php echo base_url('index.php/Welcome/print_po/' . $po_id); ?>" target="_blank" class="sec-btn">📄 Original PO Print</a>
        <button type="button" onclick="window.print()">🖨 Print / Save PDF</button>
    </div>
</div>

<div class="sheet">
    <!-- Company Header -->
    <div class="hdr-box">
        <div style="display:flex; align-items:center; gap:10px;">
            <?php if ($c_logo): ?>
                <div class="hdr-logo"><img src="<?php echo htmlspecialchars($c_logo); ?>" alt="Logo"></div>
            <?php endif; ?>
            <div class="hdr-comp">
                <h2><?php echo htmlspecialchars($c_name); ?></h2>
                <?php if ($c_addr): ?><div><?php echo htmlspecialchars(preg_replace('/\s+/', ' ', $c_addr)); ?></div><?php endif; ?>
                <div>
                    <?php if ($c_gst) echo 'GSTIN: <strong>' . htmlspecialchars($c_gst) . '</strong>'; ?>
                    <?php if ($c_mob) echo ' &bull; Mob: ' . htmlspecialchars($c_mob); ?>
                    <?php if ($c_mail) echo ' &bull; ' . htmlspecialchars($c_mail); ?>
                </div>
            </div>
        </div>
        <div class="hdr-title">
            <span class="doc-badge">PO RECEIPT &amp; QC TRACKER</span>
            <h3>PO #<?php echo htmlspecialchars($po_no); ?></h3>
            <div style="font-size:10px; color:#475569;">Printed: <?php echo date('d-m-Y h:i A'); ?></div>
        </div>
    </div>

    <!-- PO & Supplier Info -->
    <div class="meta-grid">
        <div class="meta-card">
            <h4>Purchase Order Summary</h4>
            <div class="meta-row"><span>PO Number &amp; Type:</span><strong><?php echo htmlspecialchars($po_no . ' (' . ($po['po_type'] ?: 'Standard') . ')'); ?></strong></div>
            <div class="meta-row"><span>PO Date / Validity:</span><strong><?php echo (!empty($po['po_date']) ? date('d-m-Y', strtotime($po['po_date'])) : '-') . ' / ' . (!empty($po['po_validity']) && $po['po_validity'] !== '0000-00-00' ? date('d-m-Y', strtotime($po['po_validity'])) : '-'); ?></strong></div>
            <div class="meta-row">
                <span>Expected Delivery:</span>
                <strong>
                    <?php if (!empty($po['expected_delivery_date']) && $po['expected_delivery_date'] !== '0000-00-00'): ?>
                        <?php echo date('d-m-Y', strtotime($po['expected_delivery_date'])); ?>
                    <?php else: ?>
                        <span class="pill pill-pend">⚠ Delivery Date Missing</span>
                    <?php endif; ?>
                </strong>
            </div>
            <div class="meta-row">
                <span>PO Status:</span>
                <strong>
                    <?php echo htmlspecialchars($stage_lbl); ?>
                    <?php if ($po_stage === 4): ?>
                        <span class="pill pill-pend" style="margin-left:4px;">⚠ Unsent to Supplier</span>
                    <?php endif; ?>
                </strong>
            </div>
            <div class="meta-row"><span>PO Grand Value:</span><strong style="color:#15803d;">₹<?php echo ind_num(floatval($po['grandtotal'] ?? 0), 2); ?></strong></div>
        </div>
        <div class="meta-card">
            <h4>Supplier Details</h4>
            <div class="meta-row"><span>Supplier Name:</span><strong><?php echo htmlspecialchars((string)($po['supplier_name'] ?? '-')); ?></strong></div>
            <div class="meta-row"><span>City / GST:</span><strong><?php echo htmlspecialchars(trim(($po['supplier_city'] ?? '') . (!empty($po['supplier_gst']) ? ' • ' . $po['supplier_gst'] : '')) ?: '-'); ?></strong></div>
            <div class="meta-row"><span>Contact / Mobile:</span><strong><?php echo htmlspecialchars((string)($po['supplier_mob'] ?? '-')); ?></strong></div>
            <div class="meta-row"><span>GRN Bills Received:</span><strong><?php echo $inv_cnt; ?> Invoice(s)</strong></div>
        </div>
    </div>

    <!-- Live KPI Strip -->
    <div class="kpi-grid">
        <div class="kpi-box">
            <div class="kpi-lbl">Total Ordered</div>
            <div class="kpi-val"><?php echo ind_num($tot_ordered, 2); ?></div>
            <div class="kpi-sub"><?php echo count($items); ?> PO Item(s)</div>
        </div>
        <div class="kpi-box green">
            <div class="kpi-lbl">QC Approved / Store</div>
            <div class="kpi-val" style="color:#15803d;"><?php echo ind_num($tot_approved, 2); ?></div>
            <div class="kpi-sub">Posted into Store Stock</div>
        </div>
        <div class="kpi-box amber">
            <div class="kpi-lbl">Pending Incoming QC</div>
            <div class="kpi-val" style="color:#b45309;"><?php echo ind_num($tot_pend_qc, 2); ?></div>
            <div class="kpi-sub"><?php echo $pend_qc_cnt; ?> Invoice line(s) awaiting QC</div>
        </div>
        <div class="kpi-box red">
            <div class="kpi-lbl">QC Rejected Qty</div>
            <div class="kpi-val" style="color:#b91c1c;"><?php echo ind_num($tot_rejected, 2); ?></div>
            <div class="kpi-sub">Held out of Store</div>
        </div>
        <div class="kpi-box blue">
            <div class="kpi-lbl">Balance To Receive</div>
            <div class="kpi-val" style="color:#0369a1;"><?php echo ind_num($tot_bal_order, 2); ?></div>
            <div class="kpi-sub">Invoiced: <?php echo ind_num($tot_invoiced, 2); ?></div>
        </div>
    </div>

    <!-- SECTION 1: PO ITEM-WISE BREAKDOWN -->
    <div class="sec-title">
        <span>1. PO Item-Wise Ordered vs Approved vs Pending QC vs Balance</span>
        <span style="font-size:9.5px; font-weight:700; color:#475569;"><?php echo count($items); ?> Item(s)</span>
    </div>
    <table>
        <thead>
            <tr>
                <th class="ctr" style="width:26px;">#</th>
                <th>Item / Specification</th>
                <th class="ctr">Type / HSN</th>
                <th class="num">Ordered</th>
                <th class="num">Invoiced (GRN)</th>
                <th class="num">QC Approved (Store)</th>
                <th class="num">Pending RM QC</th>
                <th class="num">QC Rejected</th>
                <th class="num">Balance PO</th>
                <th class="num">Rate (₹)</th>
                <th class="ctr">Status</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $s_ord = 0; $s_inv = 0; $s_app = 0; $s_pqc = 0; $s_rej = 0; $s_bal = 0;
            foreach ($items as $idx => $it):
                $pid_i = intval($it['product_id']);
                $ord_q = floatval($it['qunt'] ?? 0);
                $qinfo = $qc_by_item[$po_id . ':' . $pid_i] ?? null;
                $inv_q = $qinfo ? floatval($qinfo['invoiced_qty']) : floatval($it['rev_qunt'] ?? 0);
                $app_q = $qinfo ? floatval($qinfo['approved_qty']) : floatval($it['rev_qunt'] ?? 0);
                $pqc_q = $qinfo ? floatval($qinfo['pending_qc_qty']) : 0.0;
                $rej_q = $qinfo ? floatval($qinfo['rejected_qty']) : 0.0;
                $bal_q = max(0.0, $ord_q - $inv_q);

                $s_ord += $ord_q; $s_inv += $inv_q; $s_app += $app_q; $s_pqc += $pqc_q; $s_rej += $rej_q; $s_bal += $bal_q;
            ?>
            <tr class="<?php echo ($pqc_q > 0) ? 'row-pend' : ''; ?>">
                <td class="ctr"><?php echo $idx + 1; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($it['pname']); ?></strong>
                    <?php if (!empty($it['goodsdetails'])): ?><div style="font-size:9px; color:#64748b;"><?php echo htmlspecialchars($it['goodsdetails']); ?></div><?php endif; ?>
                </td>
                <td class="ctr"><?php echo htmlspecialchars(($it['product_type'] ?: '-') . ($it['hsn'] ? ' / ' . $it['hsn'] : '')); ?></td>
                <td class="num"><strong><?php echo ind_num($ord_q, 2); ?></strong> <?php echo htmlspecialchars($it['uname']); ?></td>
                <td class="num"><?php echo ind_num($inv_q, 2); ?></td>
                <td class="num" style="color:#15803d; font-weight:800;"><?php echo ind_num($app_q, 2); ?></td>
                <td class="num" style="color:<?php echo $pqc_q > 0 ? '#b45309' : '#64748b'; ?>; font-weight:<?php echo $pqc_q > 0 ? '800' : '400'; ?>;"><?php echo ind_num($pqc_q, 2); ?></td>
                <td class="num" style="color:<?php echo $rej_q > 0 ? '#b91c1c' : '#64748b'; ?>; font-weight:<?php echo $rej_q > 0 ? '800' : '400'; ?>;"><?php echo ind_num($rej_q, 2); ?></td>
                <td class="num" style="color:<?php echo $bal_q > 0 ? '#0369a1' : '#15803d'; ?>; font-weight:800;"><?php echo ind_num($bal_q, 2); ?></td>
                <td class="num">₹<?php echo ind_num(floatval($it['rate'] ?? 0), 2); ?></td>
                <td class="ctr">
                    <?php if ($pqc_q > 0): ?>
                        <span class="pill pill-pend">⏳ QC Pending</span>
                    <?php elseif ($bal_q <= 0.01 && $ord_q > 0): ?>
                        <span class="pill pill-pass">✓ Complete</span>
                    <?php elseif ($inv_q > 0): ?>
                        <span class="pill pill-dir">Partial</span>
                    <?php else: ?>
                        <span class="pill" style="background:#f1f5f9; color:#475569;">Pending</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="num">TOTAL:</td>
                <td class="num"><?php echo ind_num($s_ord, 2); ?></td>
                <td class="num"><?php echo ind_num($s_inv, 2); ?></td>
                <td class="num" style="color:#15803d;"><?php echo ind_num($s_app, 2); ?></td>
                <td class="num" style="color:#b45309;"><?php echo ind_num($s_pqc, 2); ?></td>
                <td class="num" style="color:#b91c1c;"><?php echo ind_num($s_rej, 2); ?></td>
                <td class="num" style="color:#0369a1;"><?php echo ind_num($s_bal, 2); ?></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <!-- SECTION 2: INVOICE / GRN-WISE RECEIPT BREAKDOWN -->
    <div class="sec-title">
        <span>2. Invoice / GRN-Wise Material Received Against This PO</span>
        <span style="font-size:9.5px; font-weight:700; color:#475569;"><?php echo count($inv_lines); ?> Receipt Line(s)</span>
    </div>
    <?php if (empty($inv_lines)): ?>
        <div style="border:1px dashed #cbd5e1; padding:14px; text-align:center; color:#64748b; border-radius:6px; margin-bottom:10px;">
            No Purchase Invoice / GRN has been received against PO #<?php echo htmlspecialchars($po_no); ?> yet.
        </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th class="ctr" style="width:24px;">#</th>
                <th>GRN No. &amp; Date</th>
                <th>Supplier Invoice &amp; Date</th>
                <th>Vehicle / Gate / EWB</th>
                <th>Item &amp; Lot / Heat No.</th>
                <th class="num">Invoiced Qty</th>
                <th class="num">Store Posted</th>
                <th class="num">Amount (₹)</th>
                <th class="ctr">Incoming QC Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($inv_lines as $k => $il):
                $pt_up = strtoupper(trim((string)($il['product_type'] ?? '')));
                $is_rm_line = (intval($il['qc_check'] ?? 0) === 1 || in_array($pt_up, array('RM', 'RAW MATERIAL'), true) || intval($il['category_id'] ?? 0) === 111);
                $has_qc = !empty($il['rm_qc_id']);
                $is_pend_qc = ($is_rm_line && !$has_qc);
                $lot_show = trim((string)(!empty($il['qc_heat_no']) ? $il['qc_heat_no'] : ($il['lotno'] ?? '')));
                $posted_show = $is_rm_line ? ($has_qc ? floatval($il['posted_store_qty']) : 0.0) : floatval($il['net']);
            ?>
            <tr class="<?php echo $is_pend_qc ? 'row-pend' : ''; ?>">
                <td class="ctr"><?php echo $k + 1; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars((string)($il['product_invoice_save_no'] ?: ('GRN-' . $il['product_invoice_entry_id']))); ?></strong>
                    <div style="font-size:9px; color:#64748b;"><?php echo !empty($il['product_invoice_save_date']) ? date('d-m-Y', strtotime($il['product_invoice_save_date'])) : '-'; ?></div>
                </td>
                <td>
                    <strong><?php echo htmlspecialchars((string)($il['hdr_inv_no'] ?: $il['invoice_no'])); ?></strong>
                    <div style="font-size:9px; color:#64748b;"><?php echo !empty($il['hdr_inv_date']) ? date('d-m-Y', strtotime($il['hdr_inv_date'])) : '-'; ?></div>
                </td>
                <td style="font-size:9px;">
                    <?php
                    $vm = array();
                    if (!empty($il['vehicle_no'])) $vm[] = 'Veh: ' . $il['vehicle_no'];
                    if (!empty($il['lr_no'])) $vm[] = 'LR: ' . $il['lr_no'];
                    if (!empty($il['gate_pass_no'])) $vm[] = 'Gate: ' . $il['gate_pass_no'];
                    if (!empty($il['eway_bill_no'])) $vm[] = 'EWB: ' . $il['eway_bill_no'];
                    if (!empty($il['int_weight_bridge'])) $vm[] = 'WB: ' . $il['int_weight_bridge'] . ' Kg';
                    if (!empty($vm)) echo htmlspecialchars(implode(' | ', $vm));
                    $vw = array();
                    if (trim((string)($il['vehicle_no'] ?? '')) === '') $vw[] = '<span class="pill pill-pend">⚠ Veh Missing</span>';
                    if (trim((string)($il['lr_no'] ?? '')) === '') $vw[] = '<span class="pill pill-pend">⚠ LR Missing</span>';
                    if (!empty($vw)) echo '<div style="margin-top:2px;">' . implode(' ', $vw) . '</div>';
                    elseif (empty($vm)) echo '-';
                    ?>
                </td>
                <td>
                    <strong><?php echo htmlspecialchars($il['pname']); ?></strong>
                    <?php if ($lot_show !== '' && $lot_show !== '0'): ?>
                        <div style="font-size:9px; color:#0369a1; font-weight:700;">Heat/Lot: <?php echo htmlspecialchars($lot_show); ?></div>
                    <?php elseif ($is_rm_line): ?>
                        <div style="margin-top:2px;"><span class="pill pill-rej">⚠ Lot/Heat Missing</span></div>
                    <?php endif; ?>
                </td>
                <td class="num"><strong><?php echo ind_num(floatval($il['net']), 2); ?></strong> <?php echo htmlspecialchars($il['uname']); ?></td>
                <td class="num" style="color:<?php echo $posted_show > 0 ? '#15803d' : '#b45309'; ?>; font-weight:800;"><?php echo ind_num($posted_show, 2); ?></td>
                <td class="num">₹<?php echo ind_num(floatval($il['amount']), 2); ?></td>
                <td class="ctr">
                    <?php if (!$is_rm_line): ?>
                        <span class="pill pill-dir">Direct Store (Non-RM)</span>
                    <?php elseif ($has_qc):
                        $st_q = (string)($il['rm_qc_status'] ?? 'Pass');
                        $p_cls = ($st_q === 'Pass') ? 'pill-pass' : (($st_q === 'Reject') ? 'pill-rej' : 'pill-pend');
                    ?>
                        <span class="pill <?php echo $p_cls; ?>"><?php echo htmlspecialchars($il['rm_qc_no'] . ' • ' . $st_q); ?></span>
                        <div style="font-size:8.5px; color:#475569; margin-top:2px;">
                            P: <?php echo ind_num(floatval($il['pass_qty']), 2); ?> | D: <?php echo ind_num(floatval($il['deviation_qty']), 2); ?> | R: <?php echo ind_num(floatval($il['reject_qty']), 2); ?>
                        </div>
                    <?php else: ?>
                        <span class="pill pill-pend">⏳ PENDING RM QC</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- SECTION 3: DETAILED INCOMING RM QC STATUS (FOR RM INVOICES) -->
    <?php
    $rm_lines = array();
    foreach ($inv_lines as $il) {
        $pt_up = strtoupper(trim((string)($il['product_type'] ?? '')));
        if (intval($il['qc_check'] ?? 0) === 1 || in_array($pt_up, array('RM', 'RAW MATERIAL'), true) || intval($il['category_id'] ?? 0) === 111) {
            $rm_lines[] = $il;
        }
    }
    if (!empty($rm_lines)):
    ?>
    <div class="sec-title">
        <span>3. Incoming RM QC Inspection Details (Invoice &amp; Coil-Wise)</span>
        <span style="font-size:9.5px; font-weight:700; color:#475569;"><?php echo count($rm_lines); ?> RM Invoice Line(s)</span>
    </div>
    <?php foreach ($rm_lines as $rl):
        $qid = intval($rl['rm_qc_id'] ?? 0);
        if ($qid <= 0):
    ?>
        <div class="qc-card-pend">
            <div>
                <strong style="color:#b45309; font-size:11px;">⏳ PENDING INCOMING RM QC — Invoice #<?php echo htmlspecialchars((string)($rl['hdr_inv_no'] ?: $rl['invoice_no'])); ?></strong>
                <div style="font-size:10px; color:#78350f;">
                    Item: <strong><?php echo htmlspecialchars($rl['pname']); ?></strong> &bull;
                    Invoiced Qty: <strong><?php echo ind_num(floatval($rl['net']), 2); ?> <?php echo htmlspecialchars($rl['uname']); ?></strong> &bull;
                    GRN: <?php echo htmlspecialchars((string)$rl['product_invoice_save_no']); ?> (<?php echo !empty($rl['product_invoice_save_date']) ? date('d-m-Y', strtotime($rl['product_invoice_save_date'])) : '-'; ?>)
                </div>
            </div>
            <span class="pill pill-pend">Awaiting Lab QC Approval (Not Added to Store Stock Yet)</span>
        </div>
    <?php else:
        $coils = $qc_coils_map[$qid] ?? array();
    ?>
        <div class="qc-card">
            <div class="qc-card-hd">
                <div>
                    <strong style="color:#0f172a; font-size:11px;"><?php echo htmlspecialchars($rl['rm_qc_no']); ?></strong>
                    &bull; Inv #<strong><?php echo htmlspecialchars((string)($rl['hdr_inv_no'] ?: $rl['invoice_no'])); ?></strong>
                    &bull; Item: <strong style="color:#e37209;"><?php echo htmlspecialchars($rl['pname']); ?></strong>
                    &bull; Heat: <strong><?php echo htmlspecialchars($rl['qc_heat_no'] ?: '-'); ?></strong>
                    <?php if (!empty($rl['tc_no'])) echo ' &bull; Mill TC: <strong>' . htmlspecialchars($rl['tc_no']) . '</strong>'; ?>
                </div>
                <div>
                    <span class="pill <?php echo ($rl['rm_qc_status'] === 'Pass') ? 'pill-pass' : (($rl['rm_qc_status'] === 'Reject') ? 'pill-rej' : 'pill-pend'); ?>">
                        <?php echo htmlspecialchars($rl['rm_qc_status']); ?>
                    </span>
                    <span style="margin-left:6px; font-weight:700; color:#15803d;">Store Posted: <?php echo ind_num(floatval($rl['posted_store_qty']), 2); ?> Kg</span>
                    &bull; Chem: <strong><?php echo htmlspecialchars($rl['chem_status'] ?: 'Pass'); ?></strong>
                    &bull; Insp: <?php echo htmlspecialchars($rl['inspector_name'] ?: '-'); ?> (<?php echo !empty($rl['inspection_date']) ? date('d-m-Y', strtotime($rl['inspection_date'])) : '-'; ?>)
                </div>
            </div>
            <?php if (!empty($coils)): ?>
            <table style="margin:0; border:none;">
                <thead>
                    <tr>
                        <th>Coil No.</th>
                        <th>Heat No.</th>
                        <th class="num">Wt (Kg)</th>
                        <th class="num">Dia (mm)</th>
                        <th class="num">Ovality</th>
                        <th class="num">BL (kgf)</th>
                        <th class="num">UTS (kgf/mm²)</th>
                        <th class="num">Zinc (g/m²)</th>
                        <th>Surface / Wrap</th>
                        <th class="ctr">Decision</th>
                        <th>Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($coils as $c):
                        $dc = (string)($c['qc_decision'] ?? 'Pass');
                        $dcls = ($dc === 'Pass') ? 'pill-pass' : (($dc === 'Reject') ? 'pill-rej' : 'pill-pend');
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($c['coil_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($c['heat_no'] ?: '-'); ?></td>
                        <td class="num"><strong><?php echo ind_num(floatval($c['coil_weight']), 2); ?></strong></td>
                        <td class="num"><?php echo floatval($c['obs_dia']) > 0 ? number_format(floatval($c['obs_dia']), 3) : '-'; ?></td>
                        <td class="num"><?php echo floatval($c['ovality']) > 0 ? number_format(floatval($c['ovality']), 3) : '-'; ?></td>
                        <td class="num"><?php echo floatval($c['breaking_load_kgf']) > 0 ? number_format(floatval($c['breaking_load_kgf']), 2) : '-'; ?></td>
                        <td class="num"><?php echo floatval($c['uts_kgf_mm2']) > 0 ? number_format(floatval($c['uts_kgf_mm2']), 1) : '-'; ?></td>
                        <td class="num"><?php echo floatval($c['zinc_coating']) > 0 ? number_format(floatval($c['zinc_coating']), 1) : '-'; ?></td>
                        <td><?php echo htmlspecialchars(($c['surface'] ?: '-') . ($c['wrap_test'] ? ' / ' . $c['wrap_test'] : '')); ?></td>
                        <td class="ctr"><span class="pill <?php echo $dcls; ?>"><?php echo htmlspecialchars($dc); ?></span></td>
                        <td><?php echo htmlspecialchars($dc === 'Reject' ? ($c['reject_reason'] ?: $c['remarks']) : $c['remarks']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    <?php endif; endforeach; endif; ?>

    <!-- Sign-off Strip -->
    <div class="sig-row">
        <div class="sig-box">Prepared By (Purchase / Store)</div>
        <div class="sig-box">Verified By (QC Incharge)</div>
        <div class="sig-box">Approved By (Factory Owner / MD)</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
