<?php
$d = isset($dash) ? $dash : array();
$from_date   = $d['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date     = $d['to_date'] ?? date('Y-m-d');
$days_span   = (int)($d['days_span'] ?? 30);
$po_kpi      = $d['po_kpi'] ?? array();
$buckets     = $d['buckets'] ?? array();
$daily_trend = $d['daily_trend'] ?? array();
$top_sups    = $d['top_suppliers'] ?? array();
$pending_pos = $d['pending_pos'] ?? array();
$low_alerts  = $d['low_stock_alerts'] ?? array();
$recent_inv  = $d['recent_invoices'] ?? array();
$recent_iss  = $d['recent_issues'] ?? array();
$total_wip   = floatval($d['total_wip_kg'] ?? 0);

$rm_b  = $buckets['RM'] ?? array('count'=>0,'store_qty'=>0,'wip_qty'=>0,'low_count'=>0,'est_val'=>0,'items'=>array());
$con_b = $buckets['Consumable'] ?? array('count'=>0,'store_qty'=>0,'wip_qty'=>0,'low_count'=>0,'est_val'=>0,'items'=>array());
$oth_b = $buckets['Other'] ?? array('count'=>0,'store_qty'=>0,'wip_qty'=>0,'low_count'=>0,'est_val'=>0,'items'=>array());
$tot_store_val = floatval($rm_b['est_val']) + floatval($con_b['est_val']) + floatval($oth_b['est_val']);

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .psd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .psd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .psd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .psd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .psd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .psd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .psd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .psd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .psd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .psd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .psd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .psd-chip.active, .psd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .psd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .psd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .psd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .psd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .psd-kpi.green  { border-left-color: #10b981; }
    .psd-kpi.cyan   { border-left-color: #06b6d4; }
    .psd-kpi.amber  { border-left-color: #f59e0b; }
    .psd-kpi.purple { border-left-color: #8b5cf6; }
    .psd-kpi.red    { border-left-color: #ef4444; }
    .psd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .psd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .psd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .psd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .psd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .psd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .psd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .psd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .psd-tbl tr:hover td { background: var(--erp-row-hover); }
    .psd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .psd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .psd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .psd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .psd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .psd-tab {
        padding: 4px 11px; border-radius: 7px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .psd-tab.active { background: #e37209; border-color: #e37209; color: #fff; }
</style>

<div class="main-content psd-wrap">
    <!-- Hero Header -->
    <div class="psd-hero">
        <div>
            <h4><i class="i-Shopping-Cart text-warning"></i> PO, Store &amp; Inventory Analytics Dashboard</h4>
            <p>Last <?php echo $days_span; ?> Days procurement pipeline, GRN intake, RM / Consumable / Other store stock valuation, WIP wire &amp; reorder alerts</p>
        </div>
        <div class="psd-filter">
            <button type="button" class="psd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPsDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="psd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPsDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="psd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPsDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="psd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickPsDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="psd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="psd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="psd-btn primary" onclick="reloadPsDash()">Apply</button>
            <a class="psd-btn info" href="<?php echo base_url('index.php/Welcome/home?Po/add'); ?>">+ New PO</a>
            <a class="psd-btn" href="<?php echo base_url('index.php/Welcome/home?Store/issue_request'); ?>">Issue Material</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="psd-kpis">
        <div class="psd-kpi">
            <div class="kl">Total Store Valuation</div>
            <div class="kv" style="color:var(--erp-accent-text);">₹<?php echo number_format($tot_store_val, 0); ?></div>
            <div class="ks">RM: ₹<?php echo number_format(floatval($rm_b['est_val']), 0); ?> &bull; Cons: ₹<?php echo number_format(floatval($con_b['est_val']), 0); ?></div>
        </div>
        <div class="psd-kpi green">
            <div class="kl">RM Wire Stock (Store)</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo number_format(floatval($rm_b['store_qty']), 1); ?> Kg</div>
            <div class="ks"><?php echo intval($rm_b['count']); ?> RM SKUs &bull; WIP Floor: <b><?php echo number_format($total_wip, 1); ?> Kg</b></div>
        </div>
        <div class="psd-kpi cyan">
            <div class="kl">GRN / Invoices (Period)</div>
            <div class="kv" style="color:var(--erp-cyan);">₹<?php echo number_format(floatval($po_kpi['month_inv_amt'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo intval($po_kpi['month_inv_cnt'] ?? 0); ?> Invoices Received</div>
        </div>
        <div class="psd-kpi amber">
            <div class="kl">Open PO Exposure</div>
            <div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format(floatval($po_kpi['open_po_value'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo intval($po_kpi['approved_open'] ?? 0); ?> Open &bull; <?php echo intval($po_kpi['pending_approval'] ?? 0); ?> Pending Appr.</div>
        </div>
        <div class="psd-kpi purple">
            <div class="kl">Consumables &amp; Spares</div>
            <div class="kv"><?php echo intval($con_b['count'] + $oth_b['count']); ?> SKUs</div>
            <div class="ks">Val: ₹<?php echo number_format(floatval($con_b['est_val'] + $oth_b['est_val']), 0); ?></div>
        </div>
        <div class="psd-kpi red">
            <div class="kl">Low Stock / Reorder</div>
            <div class="kv" style="color:<?php echo count($low_alerts) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo count($low_alerts); ?> Items</div>
            <div class="ks">At or below reorder threshold</div>
        </div>
    </div>

    <!-- HERO CHART: Daily PO Value vs GRN Received vs Store Issue Trend -->
    <div class="psd-card">
        <div class="psd-sec">
            <span>📦 Last <?php echo $days_span; ?> Days — Daily PO Ordered (₹) vs GRN Received (₹) vs Store Material Issued (Kg)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Orange Bars = PO Value (₹) &bull; Green Bars = GRN Value (₹) &bull; Cyan Line = Issued Qty (Kg)</span>
        </div>
        <div id="psTrendChart" style="min-height:320px;"></div>
    </div>

    <!-- Row 2: 3 Visual Charts -->
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Store Stock Value by Type</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">RM / Consumable / Other</span>
                </div>
                <div id="psTypeDonut" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>PO Pipeline Stage Split</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"><?php echo intval($po_kpi['total_pos'] ?? 0); ?> Active POs</span>
                </div>
                <div id="psStageDonut" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Top Suppliers by PO Value (₹)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Active Spend</span>
                </div>
                <div id="psSupBar" style="min-height:255px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Pending POs & Low Stock Alerts -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Open &amp; Pending Purchase Orders (<?php echo count($pending_pos); ?>)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Po/po_product_status'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">All POs &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="psd-tbl">
                        <thead>
                            <tr><th>PO No &amp; Date</th><th>Supplier</th><th class="text-right">Value (₹)</th><th class="text-center">Recv %</th><th class="text-center">Stage</th></tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($pending_pos)): foreach ($pending_pos as $p): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($p['po_no']); ?></div>
                                    <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo date('d M Y', strtotime($p['po_date'])); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($p['supplier_name']); ?></td>
                                <td class="text-right" style="font-weight:800;">₹<?php echo number_format(floatval($p['grandtotal']), 0); ?></td>
                                <td class="text-center"><span class="psd-b <?php echo floatval($p['rec_pct']) >= 80 ? 'ok' : (floatval($p['rec_pct']) > 0 ? 'info' : 'warn'); ?>"><?php echo number_format(floatval($p['rec_pct']), 0); ?>%</span></td>
                                <td class="text-center"><span class="psd-b <?php echo intval($p['stage']) < 4 ? 'bad' : 'info'; ?>"><?php echo intval($p['stage']) < 4 ? 'Pending Appr' : 'Open'; ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-green);">No pending purchase orders.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Store Inventory by Category &amp; Reorder Watch</span>
                    <div style="display:flex; gap:5px;">
                        <button type="button" class="psd-tab active" onclick="switchPsTab(this,'rm')">RM (<?php echo intval($rm_b['count']); ?>)</button>
                        <button type="button" class="psd-tab" onclick="switchPsTab(this,'con')">Cons (<?php echo intval($con_b['count']); ?>)</button>
                        <button type="button" class="psd-tab" onclick="switchPsTab(this,'low')">Low (<?php echo count($low_alerts); ?>)</button>
                    </div>
                </div>
                <?php
                $tab_sets = array('rm' => $rm_b['items'], 'con' => $con_b['items'], 'low' => $low_alerts);
                foreach ($tab_sets as $tkey => $trows): ?>
                <div class="psd-pane table-responsive" id="psd_pane_<?php echo $tkey; ?>" style="<?php echo $tkey === 'rm' ? '' : 'display:none;'; ?> max-height:290px; overflow-y:auto;">
                    <table class="psd-tbl">
                        <thead><tr><th>Item Name</th><th class="text-right">Store Qty</th><th class="text-right">WIP Qty</th><th class="text-right">Value (₹)</th><th class="text-center">Health</th></tr></thead>
                        <tbody>
                            <?php if (!empty($trows)): foreach (array_slice($trows, 0, 15) as $it): ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($it['name']); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-cyan);"><?php echo number_format(floatval($it['store_qty']), 1); ?> <?php echo htmlspecialchars($it['unit_name']); ?></td>
                                <td class="text-right"><?php echo number_format(floatval($it['wip_qty']), 1); ?></td>
                                <td class="text-right">₹<?php echo number_format(floatval($it['est_val']), 0); ?></td>
                                <td class="text-center"><span class="psd-b <?php echo !empty($it['is_low']) ? 'bad' : 'ok'; ?>"><?php echo !empty($it['is_low']) ? 'Low' : 'Healthy'; ?></span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No items in this view.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<script>
function quickPsDash(f, t) { $('#psd_fdate').val(f); $('#psd_tdate').val(t); reloadPsDash(); }
function reloadPsDash() {
    var f = $('#psd_fdate').val(), t = $('#psd_tdate').val();
    if (typeof showPage === 'function') showPage('Welcome/po_store_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/po_store_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
}
function switchPsTab(btn, key) {
    $('.psd-tab').removeClass('active'); $(btn).addClass('active');
    $('.psd-pane').hide(); $('#psd_pane_' + key).show();
}

(function initPoStoreCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var trend   = <?php echo json_encode($daily_trend); ?>;
    var sups    = <?php echo json_encode($top_sups); ?>;

    // 1. Daily PO vs GRN vs Issue Combo (shared left Y-axis scale for PO & GRN)
    var el1 = document.querySelector('#psTrendChart');
    if (el1 && trend && trend.length) {
        var amtMax = Math.max(100, Math.max.apply(null, trend.map(function(r){ return Math.max(parseFloat(r.po_amt || 0), parseFloat(r.grn_amt || 0)); }))) * 1.15;
        amtMax = Math.ceil(amtMax / 100) * 100;
        new ApexCharts(el1, {
            chart: { type: 'line', height: 320, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'PO Ordered (₹)', type: 'column', data: trend.map(function(r){ return parseFloat(r.po_amt || 0); }) },
                { name: 'GRN Received (₹)', type: 'column', data: trend.map(function(r){ return parseFloat(r.grn_amt || 0); }) },
                { name: 'Store Issued (Kg)', type: 'line', data: trend.map(function(r){ return parseFloat(r.issue_qty || 0); }) }
            ],
            colors: ['#e37209', '#10b981', '#06b6d4'],
            stroke: { width: [0, 0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
            markers: { size: [0, 0, 3.5] },
            dataLabels: { enabled: false },
            xaxis: { categories: trend.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'PO / GRN Value (₹)' }, min: 0, max: amtMax },
                { show: false, min: 0, max: amtMax },
                { opposite: true, title: { text: 'Issued Qty (Kg)' }, min: 0 }
            ],
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // 2. Store Stock Value by Type Donut
    var el2 = document.querySelector('#psTypeDonut');
    if (el2) {
        var vals = [Math.round(<?php echo floatval($rm_b['est_val']); ?>), Math.round(<?php echo floatval($con_b['est_val']); ?>), Math.round(<?php echo floatval($oth_b['est_val']); ?>)];
        if (vals[0] + vals[1] + vals[2] > 0) {
            new ApexCharts(el2, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: vals,
                labels: ['Raw Material (RM)', 'Consumables', 'Other / Spares'],
                colors: ['#e37209', '#06b6d4', '#8b5cf6'],
                legend: { position: 'bottom' },
                tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No valued store stock yet.</div>';
        }
    }

    // 3. PO Pipeline Stage Donut
    var el3 = document.querySelector('#psStageDonut');
    if (el3) {
        var stVals = [<?php echo intval($po_kpi['pending_approval'] ?? 0); ?>, <?php echo intval($po_kpi['approved_open'] ?? 0); ?>, <?php echo intval($po_kpi['completed_pos'] ?? 0); ?>];
        if (stVals[0] + stVals[1] + stVals[2] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: stVals,
                labels: ['Pending Approval', 'Approved & Open', 'Completed'],
                colors: ['#ef4444', '#f59e0b', '#10b981'],
                legend: { position: 'bottom' }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No POs found.</div>';
        }
    }

    // 4. Top Suppliers Bar
    var el4 = document.querySelector('#psSupBar');
    if (el4) {
        if (sups && sups.length) {
            new ApexCharts(el4, {
                chart: { type: 'bar', height: 255, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'PO Value (₹)', data: sups.map(function(s){ return Math.round(parseFloat(s.po_amt || 0)); }) }],
                colors: ['#06b6d4'],
                plotOptions: { bar: { horizontal: true, borderRadius: 5, barHeight: '58%' } },
                dataLabels: { enabled: false },
                xaxis: { categories: sups.map(function(s){ return (s.supplier_name || 'Supplier').substring(0, 18); }) },
                tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el4.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No supplier PO data yet.</div>';
        }
    }
})();
</script>
