<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-STR-03';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? ''));
$to_dt   = trim((string)($to ?? ''));
$sel_sid = intval($supplier_id ?? 0);
$sup_list = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$first   = !empty($list[0]) ? $list[0] : array();

$unique_sups = array();
$tot_gross = 0; $tot_net = 0; $tot_coils = 0;
foreach ($list as $rw) {
    $tot_gross += floatval($rw['gross_wt'] ?? 0);
    $tot_net += floatval($rw['net_wt'] ?? 0);
    $tot_coils += intval($rw['coils'] ?? 0);
    $snm = trim((string)($rw['supplier_name'] ?? ''));
    if ($snm !== '') $unique_sups[$snm] = true;
}
$sup_summary = '';
if ($sel_sid > 0) {
    foreach ($sup_list as $sp) { if (intval($sp['id']) === $sel_sid) { $sup_summary = $sp['name']; break; } }
} elseif (!empty($unique_sups)) {
    $keys = array_keys($unique_sups);
    $sup_summary = count($keys) === 1 ? $keys[0] : ($keys[0] . ' (+' . (count($keys) - 1) . ' more)');
}
$blank_cnt = max(0, 12 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Wire Receipt Record'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"], .toolbar select { padding: 4px 7px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 210mm; min-height: 297mm; margin: 10px auto; background: #fff; padding: 12mm 11mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.6px; margin-bottom: 10px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; }
    .lbl { background: #f8fafc; font-weight: 700; text-align: left !important; width: 32%; }
    .sig-row { margin-top: 28px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 38%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Wire Receipt Record (Store — RM Only)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
        <label style="font-size:11px;color:#cbd5e1;">Supplier:</label>
        <select name="supplier_id" onchange="this.form.submit()">
            <option value="0">— All RM Suppliers —</option>
            <?php foreach ($sup_list as $sp): ?>
                <option value="<?php echo intval($sp['id']); ?>" <?php echo (intval($sp['id']) === $sel_sid) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($sp['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label style="font-size:11px;color:#cbd5e1;">From:</label><input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">To:</label><input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:15.5px;font-weight:800;">WIRE RECEIPT RECORD</div>
            </td>
            <td style="width:28%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev. No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <tr><td class="lbl">SUPPLIER NAME</td><td style="text-align:left;font-weight:700;"><?php echo htmlspecialchars($sup_summary); ?></td></tr>
        <tr><td class="lbl">BILL GROSS WEIGHT (kg)</td><td style="text-align:left;"><?php echo $tot_gross > 0 ? number_format($tot_gross, 2) : ''; ?></td></tr>
        <tr><td class="lbl">BILL NET WEIGHT (kg)</td><td style="text-align:left;"><?php echo $tot_net > 0 ? number_format($tot_net, 2) : ''; ?></td></tr>
        <tr><td class="lbl">ACTUAL GROSS WEIGHT (kg)</td><td></td></tr>
        <tr><td class="lbl">ACTUAL NET WEIGHT (kg)</td><td></td></tr>
        <tr><td class="lbl">SHORT / EXCESS WEIGHT (kg)</td><td></td></tr>
        <tr><td class="lbl">RECEIVED DATE</td><td style="text-align:left;"><?php echo ($from_dt || $to_dt) ? (($from_dt ? date('d-m-Y', strtotime($from_dt)) : 'Start') . ' to ' . ($to_dt ? date('d-m-Y', strtotime($to_dt)) : 'Today')) : (!empty($first['invoice_date']) ? 'Latest: ' . date('d-m-Y', strtotime($first['invoice_date'])) : ''); ?></td></tr>
        <tr><td class="lbl">BILL DATE / BILL NO.</td><td style="text-align:left;"><?php echo !empty($first['invoice_no']) ? date('d-m-Y', strtotime($first['invoice_date'])) . ' / ' . htmlspecialchars($first['invoice_no']) : ''; ?></td></tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:5%;">S.NO.</th>
                <th style="width:20%;">SUPPLIER NAME</th>
                <th style="width:11%;">DATE</th>
                <th style="width:11%;">SIZE (mm)</th>
                <th style="width:9%;">GRADE</th>
                <th style="width:8%;">COILS</th>
                <th style="width:12%;">LOT NO.</th>
                <th style="width:10%;">Net Wt.</th>
                <th style="width:14%;">REMARKS</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($list as $rw): ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td style="text-align:left;font-weight:600;"><?php echo htmlspecialchars((string)($rw['supplier_name'] ?? '')); ?></td>
                <td><?php echo !empty($rw['invoice_date']) ? date('d-m-y', strtotime($rw['invoice_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)($rw['size_mm'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['grade_name'] ?? '')); ?></td>
                <td><?php echo intval($rw['coils'] ?? 0); ?></td>
                <td><?php echo htmlspecialchars((string)($rw['lot_no'] ?? '')); ?></td>
                <td><?php echo number_format(floatval($rw['net_wt'] ?? 0), 2); ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)($rw['remarks'] ?? '')); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">Checked By (Store In-charge)</div>
        <div class="sig-box">Approved By (M.R. / GM)</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
