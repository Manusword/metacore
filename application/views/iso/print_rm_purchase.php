<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-PUR-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sup_list = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$sel_sid  = intval($supplier_id ?? 0);
$from_dt  = trim((string)($from ?? ''));
$to_dt    = trim((string)($to ?? ''));
$list     = (isset($rows) && is_array($rows)) ? $rows : array();

$sel_sup_name = 'All Active Suppliers';
foreach ($sup_list as $sp) {
    if (intval($sp['id']) === $sel_sid) {
        $sel_sup_name = $sp['name'];
        break;
    }
}

$tot_pkg = 0;
$tot_qty = 0.0;
$tot_amt = 0.0;
foreach ($list as $r) {
    $tot_pkg += intval($r['pkg_cnt'] ?? 0);
    $tot_qty += floatval($r['qty_kg'] ?? 0);
    $tot_amt += floatval($r['amount'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Purchase Details'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: #0f172a; font-size: 11px;
    }
    .toolbar {
        background: #0f172a; color: #fff; padding: 9px 16px;
        display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 10px;
    }
    .toolbar form { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin: 0; }
    .toolbar select, .toolbar input[type="date"] {
        padding: 4px 8px; border-radius: 4px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 11.5px;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 4px;
        padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px;
    }
    .toolbar .btn-sec { background: #334155; }
    .page {
        width: 297mm; min-height: 210mm; margin: 12px auto;
        background: #fff; padding: 12mm 10mm 12mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
    }
    table.hdr {
        width: 100%; border-collapse: collapse; margin-bottom: 10px;
    }
    table.hdr td {
        border: 1px solid #1e293b; padding: 5px 8px; vertical-align: middle;
    }
    .hdr-title { font-size: 16px; font-weight: 800; text-align: center; letter-spacing: 0.4px; }
    .hdr-sub { font-size: 10px; text-align: center; color: #475569; margin-top: 2px; }
    .meta-bar {
        display: flex; justify-content: space-between; align-items: center;
        background: #f8fafc; border: 1px solid #cbd5e1; padding: 5px 9px;
        margin-bottom: 8px; font-size: 10.5px;
    }
    table.data {
        width: 100%; border-collapse: collapse; font-size: 10.2px;
    }
    table.data th, table.data td {
        border: 1px solid #334155; padding: 4px 6px; vertical-align: middle;
    }
    table.data th {
        background: #e2e8f0; color: #0f172a; font-weight: 800; text-align: center;
    }
    table.data tr:nth-child(even) td { background: #f8fafc; }
    .num { text-align: right; white-space: nowrap; }
    .ctr { text-align: center; }
    table.data tfoot td {
        background: #e2e8f0 !important; font-weight: 800; border-top: 2px solid #0f172a;
    }
    .sig-row {
        margin-top: 24px; display: flex; justify-content: space-between; font-size: 10.5px;
    }
    .sig-box { width: 28%; border-top: 1px solid #334155; padding-top: 4px; text-align: center; font-weight: 600; }
    @page { size: A4 landscape; margin: 6mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; }
        table.data th { background: #e2e8f0 !important; color: #000 !important; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — RM Purchase Details (Raw Material Only)</strong>
    <form method="get" action="">
        <label style="font-size:11px;color:#cbd5e1;">Supplier:</label>
        <select name="supplier_id" onchange="this.form.submit()">
            <option value="0">— All Suppliers —</option>
            <?php foreach ($sup_list as $sp): ?>
                <option value="<?php echo intval($sp['id']); ?>" <?php echo (intval($sp['id']) === $sel_sid) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($sp['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label style="font-size:11px;color:#cbd5e1;">From:</label>
        <input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">To:</label>
        <input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" class="btn-sec" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:75px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8.2px;color:#475569;margin-top:2px;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:52%;">
                <div class="hdr-title">RAW MATERIAL PURCHASE DETAILS REGISTER</div>
                <div class="hdr-sub">Wire Rope &amp; Strand Manufacturing — SS (G304) &amp; GI (38B/51A/52B/62A/62B) Fine Wire</div>
            </td>
            <td style="width:24%;font-size:9.8px;line-height:1.5;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="meta-bar">
        <div><strong>Supplier:</strong> <?php echo htmlspecialchars($sel_sup_name); ?></div>
        <div><strong>Period:</strong> <?php echo ($from_dt !== '' ? date('d-m-Y', strtotime($from_dt)) : 'Start') . ' to ' . ($to_dt !== '' ? date('d-m-Y', strtotime($to_dt)) : 'Today'); ?></div>
        <div><strong>Entries:</strong> <?php echo count($list); ?> | <strong>Total Qty:</strong> <?php echo number_format($tot_qty, 2); ?> kg</div>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width:3.5%;">#</th>
                <th style="width:8.5%;">Bill Date</th>
                <th style="width:11%;">Bill No.</th>
                <th style="width:21%;">Supplier Name</th>
                <th style="width:10%;">Grade</th>
                <th style="width:13.5%;">Size (mm) / Item</th>
                <th style="width:8%;">Bundle / Spool</th>
                <th style="width:7%;">No. of Pkg</th>
                <th style="width:8.5%;">Qty (kgs)</th>
                <th style="width:9%;">Rate / kg (₹)</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($list)): ?>
            <tr><td colspan="10" class="ctr" style="padding:18px;color:#64748b;">No Raw Material (RM) purchase entries found for the selected filter.</td></tr>
        <?php else: $i = 1; foreach ($list as $r):
            $pkg = intval($r['pkg_cnt'] ?? 0);
            $qty = floatval($r['qty_kg'] ?? 0);
            $rate = floatval($r['rate_kg'] ?? 0);
            $item_disp = trim((string)($r['size_mm'] ?? ''));
            if ($item_disp === '') $item_disp = trim((string)($r['product_name'] ?? 'RM Wire'));
            $grade_disp = trim((string)($r['grade_name'] ?? ''));
            if ($grade_disp === '' && stripos((string)($r['product_name'] ?? ''), 'SS') !== false) $grade_disp = 'G304 (SS)';
        ?>
            <tr>
                <td class="ctr"><?php echo $i++; ?></td>
                <td class="ctr"><?php echo !empty($r['invoice_date']) ? date('d-m-Y', strtotime($r['invoice_date'])) : ''; ?></td>
                <td class="ctr"><?php echo htmlspecialchars((string)($r['invoice_no'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($r['supplier_name'] ?? '')); ?></td>
                <td class="ctr"><?php echo htmlspecialchars($grade_disp ?: '—'); ?></td>
                <td><?php echo htmlspecialchars($item_disp); ?></td>
                <td class="ctr">Spool / Coil</td>
                <td class="num"><?php echo $pkg; ?></td>
                <td class="num"><?php echo number_format($qty, 2); ?></td>
                <td class="num"><?php echo number_format($rate, 2); ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
        <?php if (!empty($list)): ?>
        <tfoot>
            <tr>
                <td colspan="7" class="num">TOTAL</td>
                <td class="num"><?php echo number_format($tot_pkg); ?></td>
                <td class="num"><?php echo number_format($tot_qty, 2); ?></td>
                <td class="num">₹<?php echo $tot_qty > 0 ? number_format($tot_amt / $tot_qty, 2) : '0.00'; ?> avg</td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>

    <div class="sig-row">
        <div class="sig-box">Prepared By (Store / Purchase)</div>
        <div class="sig-box">Checked By (Quality / Accounts)</div>
        <div class="sig-box">Approved By (GM / MD)</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
