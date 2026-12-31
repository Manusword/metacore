<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$comp_gst  = trim((string)($comp['gst_no'] ?? ''));
$doc_no    = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-RMR-01';
$rev_no    = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt    = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');

$rep      = isset($report) && is_array($report) ? $report : array();
$plans    = $rep['plans'] ?? array();
$sizes    = $rep['size_summary'] ?? array();
$recent   = $rep['recent_prod'] ?? array();
$machines = $rep['machines'] ?? array();
$tot      = $rep['totals'] ?? array();
$opts     = $rep['plan_options'] ?? array();

$month_label = ($month === '' || strtolower($month) === 'all') ? 'ALL ACTIVE MONTHS' : strtoupper(date('M-Y', strtotime($month . '-01')));
$bal_val = floatval($tot['balance_kg'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Daily Wise RM Requirement Plan'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 9px; }
    .toolbar {
        background: #0f172a; color: #fff; padding: 8px 14px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        position: sticky; top: 0; z-index: 20;
    }
    .toolbar select, .toolbar input {
        padding: 4px 7px; border-radius: 4px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 11px;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11px;
    }
    .toolbar .btn-sec { background: #475569; }
    .zoom-wrap {
        display: inline-flex; align-items: center; gap: 3px;
        background: #1e293b; border: 1px solid #475569; border-radius: 5px; padding: 2px 4px;
    }
    .zoom-wrap button {
        background: #334155; color: #fff; border: none; border-radius: 3px;
        padding: 3px 8px; font-size: 12px; font-weight: 800; cursor: pointer; line-height: 1.2;
    }
    .zoom-wrap button:hover { background: #e37209; }
    .zoom-val {
        min-width: 40px; text-align: center; font-size: 11px; font-weight: 700; color: #f8fafc;
        font-variant-numeric: tabular-nums; cursor: pointer;
    }
    .page-stage { overflow-x: auto; padding-bottom: 12px; }
    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 7mm 7mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        transform-origin: top center;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #1e293b; padding: 5px 8px; vertical-align: middle; }
    .kpi-grid {
        display: grid; grid-template-columns: repeat(6, 1fr); gap: 6px; margin-bottom: 8px;
    }
    .kpi {
        border: 1px solid #cbd5e1; border-left: 3.5px solid #0284c7;
        border-radius: 4px; padding: 5px 7px; background: #f8fafc;
    }
    .kpi-lbl { font-size: 7.5px; text-transform: uppercase; font-weight: 700; color: #475569; }
    .kpi-val { font-size: 13px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .sec-title {
        font-size: 9.5px; font-weight: 800; color: #0f172a; background: #e2e8f0;
        border: 1px solid #334155; border-bottom: none;
        padding: 3.5px 8px; margin: 8px 0 0; letter-spacing: 0.3px;
        display: flex; justify-content: space-between; align-items: center;
    }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 7.8px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 3px 3.5px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; text-align: center; line-height: 1.15; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .ctr { text-align: center; }
    .bg-blue { background: #dbeafe !important; }
    .bg-orange { background: #ffedd5 !important; }
    .bg-green { background: #dcfce7 !important; }
    .bg-red { background: #fee2e2 !important; color: #991b1b !important; font-weight: 800; }
    .bg-amber { background: #fef3c7 !important; color: #92400e !important; font-weight: 700; }
    .bg-purple { background: #f3e8ff !important; }
    .tot-row td { background: #f1f5f9 !important; color: #0f172a !important; font-weight: 800; border-top: 2px solid #334155 !important; }
    .badge-ok { background: #16a34a; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 7px; font-weight: 800; }
    .badge-warn { background: #d97706; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 7px; font-weight: 800; }
    .badge-short { background: #dc2626; color: #fff; padding: 1px 5px; border-radius: 3px; font-size: 7px; font-weight: 800; }
    .badge-src { background: #0284c7; color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 6.5px; font-weight: 700; }
    .badge-fb { background: #64748b; color: #fff; padding: 1px 4px; border-radius: 3px; font-size: 6.5px; font-weight: 700; }
    .two-col { display: grid; grid-template-columns: 1.35fr 1fr; gap: 8px; margin-top: 8px; }
    .sig-row { margin-top: 18px; display: flex; justify-content: space-between; font-size: 9.2px; font-weight: 700; }
    .sig-box { width: 30%; border-top: 1px solid #0f172a; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print {
        body { background: #fff; }
        .toolbar, .no-print-btn { display: none !important; }
        .page-stage { overflow: visible !important; padding: 0 !important; }
        .page { margin: 0 !important; box-shadow: none !important; width: 100% !important; min-height: auto !important; padding: 1mm !important; zoom: 1 !important; transform: none !important; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Month Wise &amp; Daily Wise RM Requirement Plan</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:0;">
        <label style="font-size:10.5px;">Month:</label>
        <select name="month">
            <option value="all" <?php echo ($month === 'all' ? 'selected' : ''); ?>>All Months</option>
            <option value="<?php echo date('Y-m'); ?>" <?php echo ($month === date('Y-m') ? 'selected' : ''); ?>><?php echo date('M-Y'); ?></option>
            <option value="<?php echo date('Y-m', strtotime('-1 month')); ?>" <?php echo ($month === date('Y-m', strtotime('-1 month')) ? 'selected' : ''); ?>><?php echo date('M-Y', strtotime('-1 month')); ?></option>
            <option value="<?php echo date('Y-m', strtotime('+1 month')); ?>" <?php echo ($month === date('Y-m', strtotime('+1 month')) ? 'selected' : ''); ?>><?php echo date('M-Y', strtotime('+1 month')); ?></option>
        </select>
        <label style="font-size:10.5px;">Status:</label>
        <select name="status">
            <option value="active" <?php echo ($status === 'active' ? 'selected' : ''); ?>>Active Plans</option>
            <option value="all" <?php echo ($status === 'all' ? 'selected' : ''); ?>>All Plans</option>
        </select>
        <label style="font-size:10.5px;">Plan:</label>
        <select name="plan_id">
            <option value="0">All Plans</option>
            <?php foreach ($opts as $po): ?>
                <option value="<?php echo intval($po['plan_id']); ?>" <?php echo ($plan_id === intval($po['plan_id']) ? 'selected' : ''); ?>>
                    <?php echo htmlspecialchars(($po['plan_code'] ?: ('RP-' . $po['plan_id'])) . ' — ' . ($po['spec_label'] ?: ($po['size'] . ' mm'))); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Apply Filter</button>
        <div class="zoom-wrap" title="Zoom In / Out (click % to reset)">
            <button type="button" onclick="rmrZoom(-10)" title="Zoom Out">−</button>
            <span class="zoom-val" id="rmrZoomVal" onclick="rmrZoomSet(140)" title="Reset to 140%">140%</span>
            <button type="button" onclick="rmrZoom(10)" title="Zoom In">+</button>
        </div>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" class="btn-sec" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page-stage">
<div class="page" id="rmrPage">
    <!-- Standard Metalcore Print Header: Logo LEFT + Company Details RIGHT -->
    <table class="hdr">
        <tr>
            <td style="width:31%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?>
                        <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.6px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                        <?php if ($comp_gst !== ''): ?><div style="font-size:7.5px;color:#334155;"><strong>GSTIN:</strong> <?php echo htmlspecialchars($comp_gst); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:45%;text-align:center;">
                <div style="font-size:13.5px;font-weight:800;letter-spacing:0.3px;">MONTH WISE &amp; DAILY WISE RM REQUIREMENT PLAN</div>
                <div style="font-size:8.5px;color:#475569;margin-top:2px;">Live ERP Sync: <strong>BOM</strong> + <strong>Production Plan</strong> + <strong>Actual Production</strong> + <strong>Store RM Stock</strong> | Period: <strong><?php echo htmlspecialchars($month_label); ?></strong></div>
            </td>
            <td style="width:24%;font-size:8.4px;line-height:1.45;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?> &nbsp;|&nbsp; <strong>Eff.:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Generated:</strong> <?php echo date('d-m-Y h:i A'); ?>
            </td>
        </tr>
    </table>

    <!-- KPI Strip -->
    <div class="kpi-grid">
        <div class="kpi" style="border-left-color:#4f46e5;">
            <div class="kpi-lbl">Active Plans</div>
            <div class="kpi-val"><?php echo intval($tot['plan_count'] ?? 0); ?></div>
        </div>
        <div class="kpi" style="border-left-color:#0284c7;">
            <div class="kpi-lbl">Pending Order Qty</div>
            <div class="kpi-val"><?php echo number_format(floatval($tot['pending_mtr'] ?? 0), 0); ?> <small style="font-size:8px;font-weight:600;">mtr</small></div>
        </div>
        <div class="kpi" style="border-left-color:#7c3aed;">
            <div class="kpi-lbl">Total RM Req (Pend.)</div>
            <div class="kpi-val"><?php echo number_format(floatval($tot['rem_req_kg'] ?? 0), 2); ?> <small style="font-size:8px;font-weight:600;">kg</small></div>
        </div>
        <div class="kpi" style="border-left-color:#d97706;">
            <div class="kpi-lbl">Daily RM Req / Day</div>
            <div class="kpi-val"><?php echo number_format(floatval($tot['per_day_kg'] ?? 0), 2); ?> <small style="font-size:8px;font-weight:600;">kg/day</small></div>
        </div>
        <div class="kpi" style="border-left-color:#0d9488;">
            <div class="kpi-lbl">Available RM Stock</div>
            <div class="kpi-val"><?php echo number_format(floatval($tot['stock_kg'] ?? 0), 2); ?> <small style="font-size:8px;font-weight:600;">kg</small></div>
        </div>
        <div class="kpi" style="border-left-color:<?php echo ($bal_val < 0 ? '#dc2626' : '#16a34a'); ?>;">
            <div class="kpi-lbl"><?php echo ($bal_val < 0 ? 'Net RM Shortage' : 'Net RM Surplus'); ?></div>
            <div class="kpi-val" style="color:<?php echo ($bal_val < 0 ? '#dc2626' : '#16a34a'); ?>;"><?php echo number_format($bal_val, 2); ?> <small style="font-size:8px;font-weight:600;">kg</small></div>
        </div>
    </div>

    <!-- SECTION 1: Plan-Wise & BOM Layer-Wise Daily RM Requirement Matrix -->
    <div class="sec-title">
        <span>1. PLAN-WISE &amp; BOM LAYER-WISE DAILY RAW MATERIAL REQUIREMENT MATRIX</span>
        <span>1-Week Stock = Per Day Req × 7 Days | Includes BOM Scrap % Allowance</span>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:12%;">Part / Rope Spec<br>(Plan Code)</th>
                <th rowspan="2" style="width:7%;">Layer / Role</th>
                <th rowspan="2" style="width:4.5%;">Wire<br>Dia<br>(mm)</th>
                <th rowspan="2" style="width:3.8%;">No.<br>Wire<br>(Spl)</th>
                <th rowspan="2" style="width:5.5%;">Order Qty<br>(Mtr)</th>
                <th rowspan="2" style="width:5%;">Prod.<br>(Mtr)</th>
                <th rowspan="2" style="width:5.5%;">Pend.<br>(Mtr)</th>
                <th rowspan="2" style="width:7.5%;">Machine No. /<br>Type</th>
                <th colspan="3" style="width:9%;">Speed / Line Params</th>
                <th rowspan="2" style="width:4.8%;">Est. Prod<br>12 Hr<br>(Mtr)</th>
                <th rowspan="2" style="width:4.8%;">Est. Prod<br>24 Hr<br>(Mtr)</th>
                <th rowspan="2" style="width:3.5%;">Days<br>Comp.</th>
                <th rowspan="2" style="width:4.5%;">Wt/Mtr<br>(g/m)</th>
                <th rowspan="2" style="width:5.2%;" class="bg-blue">Total Req<br>Order<br>(Kg)</th>
                <th rowspan="2" style="width:5.2%;" class="bg-blue">Rem. Req<br>Pend.<br>(Kg)</th>
                <th rowspan="2" style="width:5%;" class="bg-orange">Per Day<br>Req<br>(Kg)</th>
                <th rowspan="2" style="width:5.2%;" class="bg-green">1-Week<br>Stock Req<br>(Kg)</th>
                <th rowspan="2" style="width:4.2%;">Reels<br>Ord /<br>Pend</th>
            </tr>
            <tr>
                <th style="width:3%;">RPM</th>
                <th style="width:2.8%;">Pitch</th>
                <th style="width:3.2%;">m/min</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($plans)): ?>
            <tr><td colspan="20" class="ctr" style="padding:14px;color:#64748b;">No matching production plans found for the selected filter.</td></tr>
        <?php else: ?>
            <?php foreach ($plans as $p):
                $rc = max(1, count($p['layers']));
                $src_badge = ($p['bom_source'] === 'fallback')
                    ? '<span class="badge-fb">Plan Wt</span>'
                    : '<span class="badge-src">' . htmlspecialchars($p['bom_code'] ?: 'BOM') . '</span>';
            ?>
                <?php foreach ($p['layers'] as $idx => $ly): ?>
                <tr>
                    <?php if ($idx === 0): ?>
                        <td rowspan="<?php echo $rc; ?>" style="font-weight:700;background:#f8fafc;">
                            <?php echo htmlspecialchars($p['spec_label']); ?><br>
                            <span style="font-weight:600;color:#475569;font-size:7px;"><?php echo htmlspecialchars($p['plan_code']); ?> • <?php echo htmlspecialchars($p['status']); ?></span><br>
                            <?php echo $src_badge; ?> <span style="font-size:6.5px;color:#64748b;">Scrap <?php echo number_format($p['scrap_pct'], 1); ?>%</span>
                        </td>
                    <?php endif; ?>
                    <td><?php echo htmlspecialchars($ly['role']); ?> <span style="color:#64748b;">(<?php echo htmlspecialchars($ly['mat']); ?>)</span></td>
                    <td class="ctr"><strong><?php echo htmlspecialchars($ly['wire_dia']); ?></strong></td>
                    <td class="ctr"><?php echo intval($ly['wire_qty']); ?></td>
                    <?php if ($idx === 0): ?>
                        <td rowspan="<?php echo $rc; ?>" class="num"><?php echo number_format($p['order_mtr'], 0); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="num" style="color:#0369a1;"><?php echo number_format($p['produced_mtr'], 0); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="num" style="font-weight:800;"><?php echo number_format($p['pending_mtr'], 0); ?></td>
                        <td rowspan="<?php echo $rc; ?>" style="font-size:7px;line-height:1.2;">
                            <strong><?php echo htmlspecialchars($p['mc_label']); ?></strong><br>
                            <span style="color:#475569;"><?php echo htmlspecialchars($p['mc_type']); ?></span>
                        </td>
                        <td rowspan="<?php echo $rc; ?>" class="ctr"><?php echo ($p['mc_rpm'] > 0 ? number_format($p['mc_rpm'], 0) : '-'); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="ctr"><?php echo ($p['pitch'] > 0 ? number_format($p['pitch'], 1) : '-'); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="ctr"><?php echo number_format($p['line_speed'], 1); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="num"><?php echo number_format($p['est_12hr'], 0); ?></td>
                        <td rowspan="<?php echo $rc; ?>" class="num"><strong><?php echo number_format($p['est_24hr'], 0); ?></strong></td>
                        <td rowspan="<?php echo $rc; ?>" class="ctr"><strong><?php echo number_format($p['days_complete'], 1); ?></strong></td>
                    <?php endif; ?>
                    <td class="num"><?php echo number_format($ly['wt_gm_mtr'], 2); ?></td>
                    <td class="num bg-blue"><?php echo number_format($ly['total_kg'], 2); ?></td>
                    <td class="num bg-blue"><strong><?php echo number_format($ly['rem_kg'], 2); ?></strong></td>
                    <td class="num bg-orange"><strong><?php echo number_format($ly['per_day_kg'], 2); ?></strong></td>
                    <td class="num bg-green"><?php echo number_format($ly['week_kg'], 2); ?></td>
                    <?php if ($idx === 0): ?>
                        <td rowspan="<?php echo $rc; ?>" class="ctr"><?php echo intval($p['bob_order']); ?> / <strong><?php echo intval($p['bob_pend']); ?></strong></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <tr class="tot-row">
                <td colspan="4" class="num">GRAND TOTAL</td>
                <td class="num"><?php echo number_format(floatval($tot['order_mtr'] ?? 0), 0); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['produced_mtr'] ?? 0), 0); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['pending_mtr'] ?? 0), 0); ?></td>
                <td colspan="8" class="ctr">Active Plans: <?php echo intval($tot['plan_count'] ?? 0); ?> &nbsp;|&nbsp; Total Spools: <?php echo intval($tot['total_spools'] ?? 0); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['total_req_kg'] ?? 0), 2); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['rem_req_kg'] ?? 0), 2); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['per_day_kg'] ?? 0), 2); ?></td>
                <td class="num"><?php echo number_format(floatval($tot['week_req_kg'] ?? 0), 2); ?></td>
                <td class="ctr"><?php echo intval($tot['bobbins_order'] ?? 0); ?> / <?php echo intval($tot['bobbins_pend'] ?? 0); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- SECTION 2: Wire Size-Wise Raw Material Requirement vs Store Stock -->
    <div class="sec-title">
        <span>2. WIRE SIZE-WISE RAW MATERIAL REQUIREMENT vs AVAILABLE STORE STOCK (ACTIONABLE PURCHASE SHEET)</span>
        <span>Balance = Available Stock (Store + WIP) − Remaining Plan Req</span>
    </div>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:4%;">Sr.</th>
                <th style="width:12%;">RM Wire Size &amp; Mat.</th>
                <th style="width:12%;">Used In Base Rope Size(s)</th>
                <th style="width:5.5%;">Spools<br>Req</th>
                <th style="width:8.5%;" class="bg-blue">Total Plan<br>Req (Kg)</th>
                <th style="width:8%;" class="bg-purple">Consumed<br>Prod. (Kg)</th>
                <th style="width:8.5%;" class="bg-blue">Remaining<br>Req (Kg)</th>
                <th style="width:8%;" class="bg-orange">Per Day<br>Req (Kg)</th>
                <th style="width:8%;" class="bg-green">1-Week<br>Req (Kg)</th>
                <th style="width:7.5%;">Store Stock<br>(Kg)</th>
                <th style="width:6.5%;">WIP Stock<br>(Kg)</th>
                <th style="width:7.5%;">Avail. Stock<br>(Kg)</th>
                <th style="width:6.5%;">Days Stock<br>Available</th>
                <th style="width:8.5%;">Balance /<br>Shortage (Kg)</th>
                <th style="width:6.5%;">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($sizes)): ?>
            <tr><td colspan="15" class="ctr" style="padding:10px;color:#64748b;">No RM wire requirements or stock entries found.</td></tr>
        <?php else:
            $sr = 1; $s_tot = 0; $s_con = 0; $s_rem = 0; $s_day = 0; $s_wk = 0; $s_st = 0; $s_wip = 0; $s_av = 0; $s_bal = 0;
            foreach ($sizes as $sz):
                $s_tot += $sz['total_kg']; $s_con += $sz['consumed_kg']; $s_rem += $sz['rem_kg'];
                $s_day += $sz['per_day_kg']; $s_wk += $sz['week_kg'];
                $s_st  += $sz['store_kg']; $s_wip += $sz['wip_kg']; $s_av += $sz['avail_kg'];
                $s_bal += $sz['balance_kg'];

                $is_short = ($sz['balance_kg'] < 0);
                $is_low   = (!$is_short && $sz['per_day_kg'] > 0 && $sz['days_stock'] < 7);
                $bal_cls  = $is_short ? 'bg-red' : ($is_low ? 'bg-amber' : 'bg-green');
                $badge    = $is_short
                    ? '<span class="badge-short">BUY NOW</span>'
                    : ($is_low ? '<span class="badge-warn">LOW (&lt;7d)</span>' : '<span class="badge-ok">OK</span>');
                $days_txt = ($sz['per_day_kg'] <= 0) ? '—' : (number_format($sz['days_stock'], 1) . ' d');
        ?>
            <tr>
                <td class="ctr"><?php echo $sr++; ?></td>
                <td><strong><?php echo htmlspecialchars($sz['mat'] . ' ' . $sz['dia'] . ' mm'); ?></strong></td>
                <td><?php echo htmlspecialchars($sz['base_size_str']); ?></td>
                <td class="ctr"><?php echo intval($sz['spools']); ?></td>
                <td class="num bg-blue"><?php echo number_format($sz['total_kg'], 2); ?></td>
                <td class="num bg-purple"><?php echo number_format($sz['consumed_kg'], 2); ?></td>
                <td class="num bg-blue"><strong><?php echo number_format($sz['rem_kg'], 2); ?></strong></td>
                <td class="num bg-orange"><strong><?php echo number_format($sz['per_day_kg'], 2); ?></strong></td>
                <td class="num bg-green"><?php echo number_format($sz['week_kg'], 2); ?></td>
                <td class="num"><?php echo number_format($sz['store_kg'], 2); ?></td>
                <td class="num"><?php echo number_format($sz['wip_kg'], 2); ?></td>
                <td class="num"><strong><?php echo number_format($sz['avail_kg'], 2); ?></strong></td>
                <td class="ctr"><strong><?php echo $days_txt; ?></strong></td>
                <td class="num <?php echo $bal_cls; ?>"><?php echo ($sz['balance_kg'] > 0 ? '+' : '') . number_format($sz['balance_kg'], 2); ?></td>
                <td class="ctr">
                    <?php echo $badge; ?>
                    <?php if ($is_short): ?>
                        <br><button type="button" class="no-print-btn" onclick="createRmIndent('<?php echo htmlspecialchars($sz['mat']); ?>','<?php echo htmlspecialchars($sz['dia']); ?>',<?php echo abs(floatval($sz['balance_kg'])); ?>, this)" style="margin-top:2px;background:#0f172a;color:#fff;border:none;border-radius:3px;padding:1px 5px;font-size:6.5px;font-weight:700;cursor:pointer;">+ Indent</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
            <tr class="tot-row">
                <td colspan="4" class="num">TOTAL RM (KG)</td>
                <td class="num"><?php echo number_format($s_tot, 2); ?></td>
                <td class="num"><?php echo number_format($s_con, 2); ?></td>
                <td class="num"><?php echo number_format($s_rem, 2); ?></td>
                <td class="num"><?php echo number_format($s_day, 2); ?></td>
                <td class="num"><?php echo number_format($s_wk, 2); ?></td>
                <td class="num"><?php echo number_format($s_st, 2); ?></td>
                <td class="num"><?php echo number_format($s_wip, 2); ?></td>
                <td class="num"><?php echo number_format($s_av, 2); ?></td>
                <td class="ctr">—</td>
                <td class="num"><?php echo ($s_bal > 0 ? '+' : '') . number_format($s_bal, 2); ?></td>
                <td class="ctr"><?php echo ($s_bal < 0 ? 'SHORT' : 'OK'); ?></td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>

    <!-- SECTION 3 & 4: Recent Actual Production + Machine Pool Summary -->
    <div class="two-col">
        <div>
            <div class="sec-title" style="margin-top:0;">
                <span>3. RECENT ACTUAL PRODUCTION LOG (LIVE)</span>
                <span>Last 10 Entries</span>
            </div>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Shift</th>
                        <th>Machine</th>
                        <th>Spec / Grade</th>
                        <th>Input Wire</th>
                        <th>Prod (Kg)</th>
                        <th>Prod (Mtr)</th>
                        <th>Scrap (Kg)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($recent)): ?>
                    <tr><td colspan="8" class="ctr" style="padding:8px;color:#64748b;">No production entries recorded yet.</td></tr>
                <?php else:
                    $r_shown = array_slice($recent, 0, 10);
                    foreach ($r_shown as $rp): ?>
                    <tr>
                        <td class="ctr"><?php echo !empty($rp['entry_date']) ? date('d-m-y', strtotime($rp['entry_date'])) : '-'; ?></td>
                        <td class="ctr"><?php echo htmlspecialchars($rp['shift'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($rp['mc_name'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($rp['spec_label'] ?: trim($rp['size'] . ' ' . $rp['construction'] . ' ' . $rp['material_grade'])); ?></td>
                        <td class="ctr"><?php echo htmlspecialchars($rp['input_wire_dia'] ?: '-'); ?></td>
                        <td class="num"><?php echo number_format(floatval($rp['total_qty']), 2); ?></td>
                        <td class="num"><?php echo number_format(floatval($rp['qty_in_meter']), 0); ?></td>
                        <td class="num"><?php echo number_format(floatval($rp['scrap_qty']), 2); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div>
            <div class="sec-title" style="margin-top:0;">
                <span>4. PLANT MACHINE ALLOCATION SUMMARY</span>
                <span>Total: <?php echo count($machines); ?> M/Cs</span>
            </div>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Machine</th>
                        <th>Stage / Type</th>
                        <th>Bobbins</th>
                        <th>Size Range</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach (array_slice($machines, 0, 10) as $mc): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($mc['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($mc['process_stage'] ?: $mc['type']); ?></td>
                        <td class="ctr"><?php echo intval($mc['no_of_bobbins']) > 0 ? intval($mc['no_of_bobbins']) : '—'; ?></td>
                        <td class="ctr"><?php echo htmlspecialchars(trim(($mc['min_finish_size'] ?: '-') . '–' . ($mc['max_finish_size'] ?: '-'))); ?></td>
                        <td class="ctr"><?php echo htmlspecialchars($mc['status'] ?: 'Working'); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="sig-row">
        <div class="sig-box">Prepared By (PPC / Planner)</div>
        <div class="sig-box">Checked By (Store &amp; Production)</div>
        <div class="sig-box">Approved By (GM / Director)</div>
    </div>
</div>
</div>
<script>
(function(){
    var KEY = 'rmr_report_zoom_v2';
    var z = parseInt(localStorage.getItem(KEY) || '140', 10);
    if (isNaN(z) || z < 50 || z > 200) z = 140;
    function applyZoom(val) {
        z = Math.max(50, Math.min(200, val));
        var el = document.getElementById('rmrPage');
        var lbl = document.getElementById('rmrZoomVal');
        if (el) el.style.zoom = (z / 100);
        if (lbl) lbl.textContent = z + '%';
        try { localStorage.setItem(KEY, String(z)); } catch (e) {}
    }
    window.rmrZoom = function(step) { applyZoom(z + step); };
    window.rmrZoomSet = function(val) { applyZoom(val); };
    applyZoom(z);
})();
function createRmIndent(mat, dia, qty, btn) {
    if (!confirm('Generate PO Indent for ' + mat + ' ' + dia + ' mm (' + qty.toFixed(2) + ' Kg)?')) return;
    btn.disabled = true;
    btn.textContent = '...';
    var fd = new FormData();
    fd.append('material', mat); fd.append('wire_dia', dia); fd.append('qty_kg', qty);
    fetch('<?php echo base_url('index.php/Iso/create_rm_indent'); ?>', { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(d){
            if (d && d.status === 'success') {
                btn.textContent = d.indent_no;
                btn.style.background = '#16a34a';
                alert(d.message);
            } else {
                btn.disabled = false; btn.textContent = '+ Indent';
                alert((d && d.message) || 'Failed');
            }
        }).catch(function(){ btn.disabled = false; btn.textContent = '+ Indent'; alert('Network error'); });
}
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
