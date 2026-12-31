<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PUR-PLN-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? '')); $to_dt = trim((string)($to ?? ''));
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_cnt = max(0, 14 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Customer Order Wise Wire Planning'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 9.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 6px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 8mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 5px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.6px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4px 3px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .sig-row { margin-top: 20px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Customer Order Wise Wire Planning</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;"><div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.5px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:49%;text-align:center;"><div style="font-size:14.5px;font-weight:800;">CUSTOMER ORDER WISE WIRE PLANNING</div></td>
            <td style="width:24%;font-size:9px;line-height:1.45;"><strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?></td>
        </tr>
    </table>
    <table class="tbl">
        <thead>
            <tr>
                <th colspan="10">Customer Order Details</th>
                <th colspan="7">Raw Material Details</th>
                <th rowspan="2">Remarks</th>
            </tr>
            <tr>
                <th>#</th><th>Order No /<br>Date</th><th>Customer Name &amp;<br>Address</th><th>Grade /<br>Coating</th><th>Length /<br>Reel (Mtr)</th>
                <th>Finish Rope<br>Size (mm)</th><th>Cons. &amp;<br>Lay</th><th>Rope Wt.<br>Per Mtr</th><th>Order Qty<br>(Mtr)</th><th>Order Qty<br>(kgs)</th>
                <th>Wire Size<br>(mm)</th><th>Wire<br>Tol. ±</th><th>Wire UTS<br>(kg/mm²)</th><th>Zinc<br>(g/m²)</th>
                <th>RM Req.<br>(kgs)</th><th>RM Stock<br>(kgs)</th><th>RM Bal.<br>(kgs)</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($list as $rw):
            $req_kg = floatval($rw['target_qty'] ?? 0);
            $stk_kg = floatval($rw['rm_stock_kg'] ?? 0);
            $bal_kg = max(0, $req_kg - $stk_kg);
        ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td><?php echo htmlspecialchars((string)($rw['order_ref'] ?: $rw['plan_code'])); ?><br><?php echo !empty($rw['due_date']) ? date('d-m-y', strtotime($rw['due_date'])) : ''; ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars(trim(($rw['cust_name'] ?? '').' '.($rw['cust_city'] ?? ''))); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['material_grade'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['spool_length'] ?? '')); ?></td>
                <td><strong><?php echo htmlspecialchars((string)($rw['size'] ?? '')); ?></strong></td>
                <td><?php echo htmlspecialchars(trim(($rw['construction'] ?? '').' '.($rw['lay_direction'] ?? ''))); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['wt_mt'] ?? '')); ?></td>
                <td><?php echo number_format(floatval($rw['target_mtrs'] ?? 0)); ?></td>
                <td><strong><?php echo number_format($req_kg, 2); ?></strong></td>
                <td><?php echo htmlspecialchars((string)($rw['input_wire_dia'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['tolerance'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['uts_req'] ?? '')); ?></td>
                <td><?php echo floatval($rw['zinc_req'] ?? 0) > 0 ? floatval($rw['zinc_req']) : ''; ?></td>
                <td><?php echo number_format($req_kg, 2); ?></td>
                <td><?php echo $stk_kg > 0 ? number_format($stk_kg, 2) : ''; ?></td>
                <td><?php echo number_format($bal_kg, 2); ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)($rw['other_demand'] ?? '')); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>
    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PLANNING / PURCHASE</div>
        <div class="sig-box">APPROVED BY — M.R. / GM</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
