<?php
$period_label = isset($dash['period_label']) ? $dash['period_label'] : (date('01 M Y') . ' — ' . date('d M Y'));
$po_kpi   = isset($dash['po_store']['po_kpi']) ? $dash['po_store']['po_kpi'] : array();
$buckets  = isset($dash['po_store']['buckets']) ? $dash['po_store']['buckets'] : array();
$wip_kg   = isset($dash['po_store']['total_wip_kg']) ? floatval($dash['po_store']['total_wip_kg']) : 0;
$low_cnt  = isset($dash['po_store']['low_stock_alerts']) ? count($dash['po_store']['low_stock_alerts']) : 0;
$prod_kpi = isset($dash['prod']['kpi']) ? $dash['prod']['kpi'] : array();
$prod_day = isset($dash['prod']['by_day']) ? $dash['prod']['by_day'] : array();
$disp_kpi = isset($dash['disp']['kpi']) ? $dash['disp']['kpi'] : array();
$mach_kpi = isset($dash['mach']['kpi']) ? $dash['mach']['kpi'] : array();
$acc      = isset($dash['acc']) ? $dash['acc'] : array();
$emp_cnt  = isset($dash['active_employees']) ? intval($dash['active_employees']) : 0;
$open_bds = isset($dash['mach']['open_bds']) ? $dash['mach']['open_bds'] : array();
$urgent_q = isset($dash['disp']['customer_queue']) ? $dash['disp']['customer_queue'] : array();

$rm_qty  = isset($buckets['RM']['store_qty']) ? floatval($buckets['RM']['store_qty']) : 0;
$rm_cnt  = isset($buckets['RM']['count']) ? intval($buckets['RM']['count']) : 0;
$rm_val  = isset($buckets['RM']['est_val']) ? floatval($buckets['RM']['est_val']) : 0;
$con_qty = isset($buckets['Consumable']['store_qty']) ? floatval($buckets['Consumable']['store_qty']) : 0;
$con_val = isset($buckets['Consumable']['est_val']) ? floatval($buckets['Consumable']['est_val']) : 0;
$oth_qty = isset($buckets['Other']['store_qty']) ? floatval($buckets['Other']['store_qty']) : 0;
$oth_val = isset($buckets['Other']['est_val']) ? floatval($buckets['Other']['est_val']) : 0;
$tot_store_val = $rm_val + $con_val + $oth_val;

$open_pos_cnt  = intval(isset($po_kpi['pending_approval']) ? $po_kpi['pending_approval'] : 0) + intval(isset($po_kpi['approved_open']) ? $po_kpi['approved_open'] : 0);
$open_po_val   = floatval(isset($po_kpi['open_po_value']) ? $po_kpi['open_po_value'] : 0);
$month_inv_amt = floatval(isset($po_kpi['month_inv_amt']) ? $po_kpi['month_inv_amt'] : 0);

$prod_kg   = floatval(isset($prod_kpi['total_kg']) ? $prod_kpi['total_kg'] : 0);
$prod_mtr  = floatval(isset($prod_kpi['total_mtr']) ? $prod_kpi['total_mtr'] : 0);
$prod_eff  = floatval(isset($prod_kpi['avg_eff']) ? $prod_kpi['avg_eff'] : 0);
$prod_pln  = intval(isset($prod_kpi['active_plans_cnt']) ? $prod_kpi['active_plans_cnt'] : 0);
$prod_ppct = floatval(isset($prod_kpi['plan_pct']) ? $prod_kpi['plan_pct'] : 0);

$disp_amt   = floatval(isset($disp_kpi['grand_amt']) ? $disp_kpi['grand_amt'] : 0);
$disp_kg    = floatval(isset($disp_kpi['net_kg']) ? $disp_kpi['net_kg'] : 0);
$disp_bills = intval(isset($disp_kpi['bills_cnt']) ? $disp_kpi['bills_cnt'] : 0);
$fg_kg      = floatval(isset($disp_kpi['total_fg_kg']) ? $disp_kpi['total_fg_kg'] : 0);
$pend_ord   = floatval(isset($disp_kpi['total_pending_kg']) ? $disp_kpi['total_pending_kg'] : 0);
$short_kg   = floatval(isset($disp_kpi['total_shortage_kg']) ? $disp_kpi['total_shortage_kg'] : 0);
$urgent_cnt = intval(isset($disp_kpi['urgent_cnt']) ? $disp_kpi['urgent_cnt'] : 0);

$mc_total   = intval(isset($mach_kpi['total_mc']) ? $mach_kpi['total_mc'] : 0);
$mc_work    = intval(isset($mach_kpi['working_mc']) ? $mach_kpi['working_mc'] : 0);
$mc_down    = intval(isset($mach_kpi['down_mc']) ? $mach_kpi['down_mc'] : 0);
$mc_avail   = floatval(isset($mach_kpi['avail_pct']) ? $mach_kpi['avail_pct'] : 100);
$mc_dnhrs   = floatval(isset($mach_kpi['downtime_hrs']) ? $mach_kpi['downtime_hrs'] : 0);
$mc_cost    = floatval(isset($mach_kpi['total_cost']) ? $mach_kpi['total_cost'] : 0);

$net_cash   = floatval(isset($acc['net_cash']) ? $acc['net_cash'] : 0);
$net_profit = floatval(isset($acc['net_profit']) ? $acc['net_profit'] : 0);
$rec_amt    = floatval(isset($acc['receivables']) ? $acc['receivables'] : 0);
$pay_amt    = floatval(isset($acc['payables']) ? $acc['payables'] : 0);

$total_mat_kg = max(1, $rm_qty + $wip_kg + $fg_kg);
$rm_bar_pct   = min(100, round(($rm_qty / $total_mat_kg) * 100));
$wip_bar_pct  = min(100, round(($wip_kg / $total_mat_kg) * 100));
$fg_bar_pct   = min(100, round(($fg_kg / $total_mat_kg) * 100));
?>
<style>
    .fmd-page { color: var(--erp-text); padding-bottom: 24px; }

    /* Top Command Banner */
    .fmd-banner {
        background: var(--erp-surface);
        border: 1px solid var(--erp-border);
        border-radius: 14px;
        padding: 18px 22px;
        margin-bottom: 18px;
        box-shadow: var(--erp-shadow);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        position: relative;
        overflow: hidden;
    }
    .fmd-banner::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        background: linear-gradient(180deg, #e37209, #f59e0b);
    }
    .fmd-b-left h2 {
        margin: 0;
        font-size: 20px;
        font-weight: 800;
        color: var(--erp-text-strong);
        letter-spacing: -0.2px;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .fmd-b-badge {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 10px;
        border-radius: 999px;
        background: var(--erp-accent-soft);
        color: var(--erp-accent-text);
        border: 1px solid rgba(227, 114, 9, 0.3);
    }
    .fmd-b-left p {
        margin: 4px 0 0;
        font-size: 12.5px;
        color: var(--erp-text-muted);
    }
    .fmd-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }
    .fmd-qbtn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2);
        color: var(--erp-text-strong);
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .fmd-qbtn:hover {
        border-color: var(--erp-accent);
        background: var(--erp-row-hover);
        color: var(--erp-accent-text);
        transform: translateY(-1px);
    }
    .fmd-qbtn.primary {
        background: #e37209;
        border-color: #e37209;
        color: #ffffff;
    }
    .fmd-qbtn.primary:hover {
        background: #c96205;
        border-color: #c96205;
        color: #ffffff;
    }

    /* Executive 5-KPI Strip */
    .fmd-kpis {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 14px;
        margin-bottom: 18px;
    }
    @media (max-width: 1350px) { .fmd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 760px)  { .fmd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px)  { .fmd-kpis { grid-template-columns: 1fr; } }

    .fmd-kpi {
        background: var(--erp-surface);
        border: 1px solid var(--erp-border);
        border-radius: 12px;
        padding: 15px 16px;
        box-shadow: var(--erp-shadow);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
        cursor: pointer;
        transition: transform 0.15s ease, border-color 0.15s ease;
    }
    .fmd-kpi:hover {
        transform: translateY(-2px);
        border-color: var(--erp-accent);
    }
    .fmd-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fmd-kpi-lbl {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.45px;
        color: var(--erp-text-muted);
    }
    .fmd-kpi-ico {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }
    .fmd-kpi-ico.green  { background: var(--erp-green-soft);  color: var(--erp-green); }
    .fmd-kpi-ico.cyan   { background: var(--erp-cyan-soft);   color: var(--erp-cyan); }
    .fmd-kpi-ico.amber  { background: var(--erp-amber-soft);  color: var(--erp-amber); }
    .fmd-kpi-ico.red    { background: var(--erp-red-soft);    color: var(--erp-red); }
    .fmd-kpi-ico.accent { background: var(--erp-accent-soft); color: var(--erp-accent-text); }
    .fmd-kpi-ico.purple { background: var(--erp-purple-soft); color: var(--erp-purple); }

    .fmd-kpi-val {
        font-size: 22px;
        font-weight: 800;
        color: var(--erp-text-strong);
        line-height: 1.15;
    }
    .fmd-kpi-sub {
        font-size: 11.5px;
        color: var(--erp-text-muted);
        line-height: 1.35;
    }
    .fmd-kpi-sub b { color: var(--erp-text-label); font-weight: 700; }

    /* Cards & Section Headers */
    .fmd-card {
        background: var(--erp-surface);
        border: 1px solid var(--erp-border);
        border-radius: 13px;
        padding: 16px 18px;
        margin-bottom: 18px;
        box-shadow: var(--erp-shadow);
    }
    .fmd-sec {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding-bottom: 10px;
        margin-bottom: 13px;
        border-bottom: 1px solid var(--erp-border);
    }
    .fmd-sec-title {
        font-size: 12.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--erp-text-strong);
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .fmd-sec-link {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--erp-cyan);
        cursor: pointer;
    }
    .fmd-sec-link:hover { text-decoration: underline; }

    /* Progress Bars */
    .fmd-stat-row { margin-bottom: 12px; }
    .fmd-stat-row:last-child { margin-bottom: 0; }
    .fmd-stat-hd {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        margin-bottom: 5px;
    }
    .fmd-stat-hd span { color: var(--erp-text-label); font-weight: 600; }
    .fmd-stat-hd strong { color: var(--erp-text-strong); font-weight: 800; }
    .fmd-track {
        height: 8px;
        border-radius: 999px;
        background: var(--erp-surface-2);
        border: 1px solid var(--erp-border-soft);
        overflow: hidden;
    }
    .fmd-fill { height: 100%; border-radius: 999px; }
    .fmd-fill.green  { background: linear-gradient(90deg, #16a34a, #4ade80); }
    .fmd-fill.cyan   { background: linear-gradient(90deg, #0284c7, #38bdf8); }
    .fmd-fill.amber  { background: linear-gradient(90deg, #d97706, #fbbf24); }
    .fmd-fill.accent { background: linear-gradient(90deg, #e37209, #fb923c); }
    .fmd-fill.red    { background: linear-gradient(90deg, #dc2626, #f87171); }

    /* Module Switcher Grid (DIV cards - immune to global <a> color override!) */
    .fmd-mod-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 13px;
    }
    @media (max-width: 1280px) { .fmd-mod-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 600px)  { .fmd-mod-grid { grid-template-columns: 1fr; } }

    .fmd-mod {
        background: var(--erp-surface-2);
        border: 1px solid var(--erp-border);
        border-radius: 11px;
        padding: 14px 15px;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 10px;
        transition: all 0.16s ease;
    }
    .fmd-mod:hover {
        background: var(--erp-row-hover);
        border-color: var(--erp-accent);
        transform: translateY(-2px);
        box-shadow: var(--erp-shadow);
    }
    .fmd-mod-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .fmd-mod-name {
        display: flex;
        align-items: center;
        gap: 9px;
        font-size: 13px;
        font-weight: 800;
        color: var(--erp-text-strong);
    }
    .fmd-mod-metrics {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding-top: 8px;
        border-top: 1px solid var(--erp-border-soft);
    }
    .fmd-mm-lbl { font-size: 10.5px; color: var(--erp-text-muted); text-transform: uppercase; font-weight: 700; }
    .fmd-mm-val { font-size: 14px; font-weight: 800; color: var(--erp-text-strong); margin-top: 1px; }

    /* Clean Badges & Tables */
    .fmd-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 10.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .fmd-pill.ok   { background: var(--erp-green-soft);  color: var(--erp-green); }
    .fmd-pill.warn { background: var(--erp-amber-soft);  color: var(--erp-amber); }
    .fmd-pill.bad  { background: var(--erp-red-soft);    color: var(--erp-red); }
    .fmd-pill.info { background: var(--erp-cyan-soft);   color: var(--erp-cyan); }
    .fmd-pill.acc  { background: var(--erp-accent-soft); color: var(--erp-accent-text); }

    .fmd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .fmd-tbl thead th {
        background: var(--erp-thead-bg);
        color: var(--erp-text-muted);
        font-size: 10.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 8px 10px;
        border-bottom: 1px solid var(--erp-border);
        white-space: nowrap;
    }
    .fmd-tbl tbody td {
        padding: 9px 10px;
        border-bottom: 1px solid var(--erp-border-soft);
        vertical-align: middle;
        color: var(--erp-text);
    }
    .fmd-tbl tbody tr:last-child td { border-bottom: none; }
    .fmd-tbl tbody tr:hover td { background: var(--erp-row-hover); }
</style>

<div class="main-content fmd-page">
    <!-- Top Executive Command Banner -->
    <div class="fmd-banner">
        <div class="fmd-b-left">
            <h2>
                <span>Wire Rope &amp; Strand — Factory Command Center</span>
                <span class="fmd-b-badge"><?php echo htmlspecialchars($period_label); ?></span>
            </h2>
            <p>Live plant pulse across Production, Dispatch &amp; FG Stock, Machine Health, PO / Store Inventory, Accounts &amp; HR</p>
        </div>
        <div class="fmd-actions">
            <button type="button" class="fmd-qbtn primary" onclick="fmdGo('Production/rope_pro_add')"><i class="i-Add"></i> Log Production</button>
            <button type="button" class="fmd-qbtn" onclick="fmdGo('Dispatch/add_dispatch')"><i class="i-Truck"></i> New Dispatch</button>
            <button type="button" class="fmd-qbtn" onclick="fmdGo('Dispatch/add_schedule')"><i class="i-File-Clipboard-File--Text"></i> Customer Order</button>
            <button type="button" class="fmd-qbtn" onclick="fmdGo('Po/add')"><i class="i-Shopping-Cart"></i> Create PO</button>
            <button type="button" class="fmd-qbtn" onclick="fmdGo('Maintenance/add_breakdown')"><i class="i-Wrench"></i> Breakdown</button>
        </div>
    </div>

    <!-- Top 5 Executive KPI Cards -->
    <div class="fmd-kpis">
        <div class="fmd-kpi" onclick="fmdGo('Welcome/dispatch_dashboard')">
            <div class="fmd-kpi-top">
                <span class="fmd-kpi-lbl">MTD Dispatch Sales</span>
                <span class="fmd-kpi-ico green"><i class="i-Truck"></i></span>
            </div>
            <div class="fmd-kpi-val">₹<?php echo number_format($disp_amt, 0); ?></div>
            <div class="fmd-kpi-sub"><b><?php echo number_format($disp_kg, 1); ?> Kg</b> dispatched &bull; <b><?php echo $disp_bills; ?></b> Bills</div>
        </div>

        <div class="fmd-kpi" onclick="fmdGo('Welcome/production_dashboard')">
            <div class="fmd-kpi-top">
                <span class="fmd-kpi-lbl">MTD Production</span>
                <span class="fmd-kpi-ico cyan"><i class="i-Gear"></i></span>
            </div>
            <div class="fmd-kpi-val"><?php echo number_format($prod_kg, 1); ?> <span style="font-size:12px; font-weight:700; color:var(--erp-text-muted);">Kg</span></div>
            <div class="fmd-kpi-sub"><b><?php echo number_format($prod_mtr, 0); ?> m</b> &bull; Eff <b><?php echo number_format($prod_eff, 1); ?>%</b> &bull; <?php echo $prod_pln; ?> Plans</div>
        </div>

        <div class="fmd-kpi" onclick="fmdGo('Welcome/dispatch_dashboard')">
            <div class="fmd-kpi-top">
                <span class="fmd-kpi-lbl">Ready FG vs Demand</span>
                <span class="fmd-kpi-ico <?php echo ($short_kg > 0 ? 'amber' : 'green'); ?>"><i class="i-Box-Full"></i></span>
            </div>
            <div class="fmd-kpi-val"><?php echo number_format($fg_kg, 1); ?> <span style="font-size:12px; font-weight:700; color:var(--erp-text-muted);">Kg FG</span></div>
            <div class="fmd-kpi-sub">Orders: <b><?php echo number_format($pend_ord, 1); ?> Kg</b> &bull; Short: <b style="color:<?php echo ($short_kg > 0 ? 'var(--erp-red)' : 'var(--erp-green)'); ?>;"><?php echo number_format($short_kg, 1); ?> Kg</b></div>
        </div>

        <div class="fmd-kpi" onclick="fmdGo('Welcome/po_store_dashboard')">
            <div class="fmd-kpi-top">
                <span class="fmd-kpi-lbl">RM Wire &amp; Store</span>
                <span class="fmd-kpi-ico accent"><i class="i-Shop-2"></i></span>
            </div>
            <div class="fmd-kpi-val"><?php echo number_format($rm_qty, 1); ?> <span style="font-size:12px; font-weight:700; color:var(--erp-text-muted);">Kg RM</span></div>
            <div class="fmd-kpi-sub">WIP: <b><?php echo number_format($wip_kg, 1); ?> Kg</b> &bull; Open POs: <b><?php echo $open_pos_cnt; ?></b></div>
        </div>

        <div class="fmd-kpi" onclick="fmdGo('Welcome/machine_dashboard')">
            <div class="fmd-kpi-top">
                <span class="fmd-kpi-lbl">Plant Availability</span>
                <span class="fmd-kpi-ico <?php echo ($mc_down > 0 ? 'red' : 'green'); ?>"><i class="i-Wrench"></i></span>
            </div>
            <div class="fmd-kpi-val" style="color:<?php echo ($mc_down > 0 ? 'var(--erp-amber)' : 'var(--erp-green)'); ?>;"><?php echo number_format($mc_avail, 1); ?>%</div>
            <div class="fmd-kpi-sub"><b><?php echo $mc_work; ?> / <?php echo $mc_total; ?></b> Running &bull; <b style="color:<?php echo ($mc_down > 0 ? 'var(--erp-red)' : 'var(--erp-green)'); ?>;"><?php echo $mc_down; ?> Down</b></div>
        </div>
    </div>

    <!-- Middle Row: Daily Production Trend Chart + Live Material & Plant Health Snapshot -->
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span class="fmd-sec-title"><i class="i-Line-Chart" style="color:var(--erp-cyan);"></i> Daily Wire Rope &amp; Strand Output (MTD)</span>
                    <span class="fmd-sec-link" onclick="fmdGo('Welcome/production_dashboard')">Production Analytics &rarr;</span>
                </div>
                <div id="fmdProdChart" style="min-height:245px;"></div>
            </div>
        </div>

        <div class="col-lg-5 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span class="fmd-sec-title"><i class="i-Pie-Chart-2" style="color:var(--erp-accent-text);"></i> Material Pipeline &amp; Plant Pulse</span>
                    <span class="fmd-sec-link" onclick="fmdGo('Welcome/po_store_dashboard')">Store Stock &rarr;</span>
                </div>

                <div class="fmd-stat-row">
                    <div class="fmd-stat-hd">
                        <span>Raw Material Wire (SS / GI Store)</span>
                        <strong><?php echo number_format($rm_qty, 1); ?> Kg <small style="color:var(--erp-text-muted); font-weight:600;">(<?php echo $rm_cnt; ?> SKUs)</small></strong>
                    </div>
                    <div class="fmd-track"><div class="fmd-fill cyan" style="width:<?php echo max(4, $rm_bar_pct); ?>%;"></div></div>
                </div>

                <div class="fmd-stat-row">
                    <div class="fmd-stat-hd">
                        <span>WIP Wire (Issued on Machines)</span>
                        <strong><?php echo number_format($wip_kg, 1); ?> Kg</strong>
                    </div>
                    <div class="fmd-track"><div class="fmd-fill amber" style="width:<?php echo max(4, $wip_bar_pct); ?>%;"></div></div>
                </div>

                <div class="fmd-stat-row">
                    <div class="fmd-stat-hd">
                        <span>Finished Goods Ready (Warehouse FG)</span>
                        <strong style="color:var(--erp-green);"><?php echo number_format($fg_kg, 1); ?> Kg</strong>
                    </div>
                    <div class="fmd-track"><div class="fmd-fill green" style="width:<?php echo max(4, $fg_bar_pct); ?>%;"></div></div>
                </div>

                <div class="fmd-stat-row">
                    <div class="fmd-stat-hd">
                        <span>Active Production Plans Completion</span>
                        <strong><?php echo number_format($prod_ppct, 1); ?>% <small style="color:var(--erp-text-muted); font-weight:600;">(<?php echo $prod_pln; ?> open)</small></strong>
                    </div>
                    <div class="fmd-track"><div class="fmd-fill accent" style="width:<?php echo max(4, min(100, round($prod_ppct))); ?>%;"></div></div>
                </div>

                <div class="fmd-stat-row">
                    <div class="fmd-stat-hd">
                        <span>Machine Uptime Health</span>
                        <strong><?php echo $mc_work; ?> Working / <?php echo $mc_down; ?> Down</strong>
                    </div>
                    <div class="fmd-track"><div class="fmd-fill <?php echo ($mc_avail >= 85 ? 'green' : ($mc_avail >= 65 ? 'amber' : 'red')); ?>" style="width:<?php echo max(4, round($mc_avail)); ?>%;"></div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Department Dashboards Hub -->
    <div class="fmd-card">
        <div class="fmd-sec">
            <span class="fmd-sec-title"><i class="i-Dashboard" style="color:var(--erp-accent-text);"></i> Department Dashboards (Click to Open)</span>
            <span style="font-size:11.5px; color:var(--erp-text-muted);">8 Live Factory Modules</span>
        </div>

        <div class="fmd-mod-grid">
            <div class="fmd-mod" onclick="fmdGo('Welcome/po_store_dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico accent"><i class="i-Shop-2"></i></span> PO, Store &amp; Stock</div>
                    <span class="fmd-pill <?php echo ($low_cnt > 0 ? 'bad' : 'ok'); ?>"><?php echo $low_cnt; ?> Low</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">RM / Store Val</div><div class="fmd-mm-val">₹<?php echo number_format($tot_store_val, 0); ?></div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">MTD Purchase</div><div class="fmd-mm-val">₹<?php echo number_format($month_inv_amt, 0); ?></div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/production_dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico cyan"><i class="i-Gear"></i></span> Production</div>
                    <span class="fmd-pill ok"><?php echo number_format($prod_eff, 1); ?>% Eff</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Output (MTD)</div><div class="fmd-mm-val"><?php echo number_format($prod_kg, 1); ?> Kg</div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Active Plans</div><div class="fmd-mm-val"><?php echo $prod_pln; ?> Plans</div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/dispatch_dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico green"><i class="i-Truck"></i></span> Dispatch &amp; FG</div>
                    <span class="fmd-pill <?php echo ($urgent_cnt > 0 ? 'bad' : 'info'); ?>"><?php echo $urgent_cnt; ?> Urgent</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Dispatched</div><div class="fmd-mm-val">₹<?php echo number_format($disp_amt, 0); ?></div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">FG Ready</div><div class="fmd-mm-val"><?php echo number_format($fg_kg, 1); ?> Kg</div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/machine_dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico <?php echo ($mc_down > 0 ? 'red' : 'green'); ?>"><i class="i-Wrench"></i></span> Machine Health</div>
                    <span class="fmd-pill <?php echo ($mc_down > 0 ? 'bad' : 'ok'); ?>"><?php echo $mc_down; ?> Down</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Downtime</div><div class="fmd-mm-val"><?php echo number_format($mc_dnhrs, 1); ?> hrs</div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Maint. Cost</div><div class="fmd-mm-val">₹<?php echo number_format($mc_cost, 0); ?></div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('account/dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico purple"><i class="i-Financial"></i></span> Accounts</div>
                    <span class="fmd-pill <?php echo ($net_profit >= 0 ? 'ok' : 'bad'); ?>"><?php echo ($net_profit >= 0 ? 'Profit' : 'Loss'); ?></span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Cash &amp; Bank</div><div class="fmd-mm-val">₹<?php echo number_format($net_cash, 0); ?></div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Receivables</div><div class="fmd-mm-val">₹<?php echo number_format($rec_amt, 0); ?></div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/hr2')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico cyan"><i class="i-Business-Mens"></i></span> HR Dashboard 1</div>
                    <span class="fmd-pill info"><?php echo $emp_cnt; ?> Active</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Workforce</div><div class="fmd-mm-val">Staff Overview</div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Open</div><div class="fmd-mm-val" style="color:var(--erp-cyan);">&rarr;</div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/hr3')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico green"><i class="i-Calendar-4"></i></span> HR Dashboard 2</div>
                    <span class="fmd-pill ok">Live</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Daily Attendance</div><div class="fmd-mm-val">Shift &amp; Roster</div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Open</div><div class="fmd-mm-val" style="color:var(--erp-cyan);">&rarr;</div></div>
                </div>
            </div>

            <div class="fmd-mod" onclick="fmdGo('Welcome/energy_dashboard')">
                <div class="fmd-mod-head">
                    <div class="fmd-mod-name"><span class="fmd-kpi-ico amber"><i class="i-Flash"></i></span> Energy &amp; Power</div>
                    <span class="fmd-pill warn">Utility</span>
                </div>
                <div class="fmd-mod-metrics">
                    <div><div class="fmd-mm-lbl">Monitoring</div><div class="fmd-mm-val">Power &amp; DG</div></div>
                    <div class="text-right"><div class="fmd-mm-lbl">Open</div><div class="fmd-mm-val" style="color:var(--erp-cyan);">&rarr;</div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Live Action Tables -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span class="fmd-sec-title"><i class="i-Danger" style="color:var(--erp-red);"></i> Active Breakdowns &amp; Plant Alerts (<?php echo count($open_bds); ?>)</span>
                    <span class="fmd-sec-link" onclick="fmdGo('Welcome/machine_dashboard')">All Machines &rarr;</span>
                </div>
                <div class="table-responsive">
                    <table class="fmd-tbl">
                        <thead><tr><th>Machine</th><th>Fault / Issue</th><th>Priority</th><th class="text-right">Action</th></tr></thead>
                        <tbody>
                            <?php if (empty($open_bds)) { ?>
                                <tr><td colspan="4" class="text-center" style="padding:22px; color:var(--erp-green); font-weight:700;">All machines are healthy — zero open breakdowns.</td></tr>
                            <?php } else { foreach (array_slice($open_bds, 0, 6) as $b) {
                                $p = $b['priority'] ?: 'Medium';
                                $pc = ($p === 'Urgent') ? 'bad' : (($p === 'High') ? 'warn' : 'info');
                            ?>
                                <tr>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($b['mname'] ?: ('M/C #' . $b['mc_no'])); ?></td>
                                    <td><?php echo htmlspecialchars($b['problem'] ?: '-'); ?></td>
                                    <td><span class="fmd-pill <?php echo $pc; ?>"><?php echo htmlspecialchars($p); ?></span></td>
                                    <td class="text-right">
                                        <span class="fmd-sec-link" onclick="fmdGo('Maintenance/add_breakdown/<?php echo intval($b['maint_problem_id']); ?>')">Resolve &rarr;</span>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span class="fmd-sec-title"><i class="i-File-Clipboard-File--Text" style="color:var(--erp-amber);"></i> Priority Pending Customer Orders</span>
                    <span class="fmd-sec-link" onclick="fmdGo('Welcome/dispatch_dashboard')">Dispatch Queue &rarr;</span>
                </div>
                <div class="table-responsive">
                    <table class="fmd-tbl">
                        <thead><tr><th>Customer</th><th>Rope / Strand &amp; Grade</th><th class="text-right">Pending</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($urgent_q)) { ?>
                                <tr><td colspan="4" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No pending customer orders right now.</td></tr>
                            <?php } else { foreach (array_slice($urgent_q, 0, 6) as $q) {
                                $fs = $q['flow_status'] ?: 'Unplanned';
                                $fc = ($fs === 'FG Ready') ? 'ok' : (($fs === 'In Production' || $fs === 'Planned') ? 'info' : 'warn');
                            ?>
                                <tr>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($q['customer_name'] ?: '-'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($q['product_name'] ?: '-'); ?>
                                        <?php if (!empty($q['grade_name'])) echo ' <span class="fmd-pill acc">' . htmlspecialchars($q['grade_name']) . '</span>'; ?>
                                    </td>
                                    <td class="text-right" style="font-weight:800; color:var(--erp-amber);"><?php echo number_format(floatval($q['pending_qty']), 1); ?> Kg</td>
                                    <td><span class="fmd-pill <?php echo $fc; ?>"><?php echo htmlspecialchars($fs); ?></span></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function fmdGo(route) {
        if (typeof showPage === 'function') {
            showPage(route);
        } else {
            window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?' + route;
        }
    }
    (function() {
        var el = document.querySelector('#fmdProdChart');
        if (!el || typeof ApexCharts === 'undefined') return;
        var raw = <?php echo json_encode($prod_day); ?>;
        if (!raw || !raw.length) {
            el.innerHTML = '<div style="padding:75px 12px; text-align:center; color:var(--erp-text-muted); font-size:12.5px;">No production runs logged in this month yet. Click <b>+ Log Production</b> above to record shift output.</div>';
            return;
        }
        var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
        var labels = raw.map(function(r){ return r.date; });
        var kgs    = raw.map(function(r){ return parseFloat(r.kg || 0).toFixed(1); });
        var mtrs   = raw.map(function(r){ return Math.round(parseFloat(r.mtr || 0)); });
        var chart = new ApexCharts(el, {
            chart: { type: 'area', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Output (Kg)', data: kgs },
                { name: 'Length (m)',  data: mtrs }
            ],
            colors: ['#e37209', '#38bdf8'],
            stroke: { width: [2.5, 2], curve: 'smooth' },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.04 } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels },
            yaxis: [
                { title: { text: 'Kg' } },
                { opposite: true, title: { text: 'Meters' } }
            ],
            grid: { borderColor: isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)' },
            legend: { position: 'top' }
        });
        chart.render();
    })();
</script>
