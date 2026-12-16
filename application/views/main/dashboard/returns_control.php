<?php
$queue   = $dash['action_queue'] ?? array();
$p       = $dash['purchase'] ?? array();
$s       = $dash['sales'] ?? array();
$rgp     = $dash['rgp'] ?? array();
$charts  = $dash['charts'] ?? array();
$rm_qc   = $charts['rm_qc_split'] ?? array('Pass'=>0,'Deviation'=>0,'Fail'=>0);
$sr_res  = $charts['sr_res_split'] ?? array('Credit Note / Refund'=>0,'Replacement'=>0,'Other'=>0);

$crit_cnt = 0; $high_cnt = 0;
foreach ($queue as $q) {
    if (($q['severity'] ?? '') === 'critical') $crit_cnt++;
    elseif (($q['severity'] ?? '') === 'high') $high_cnt++;
}
$p_stuck_kg = floatval($p['pending_qc_kg'] ?? 0) + floatval($p['at_factory_kg'] ?? 0) + floatval($p['in_transit_kg'] ?? 0);
$s_stuck_kg = floatval($s['at_customer_kg'] ?? 0) + floatval($s['in_transit_kg'] ?? 0) + floatval($s['quarantine_pend_kg'] ?? 0);
$s_pend_fin = floatval($s['cn_pending_val'] ?? 0) + floatval($s['refund_pending_val'] ?? 0);
$rgp_open   = intval($rgp['open_cnt'] ?? 0);
$rgp_over   = intval($rgp['overdue_cnt'] ?? 0);
$rgp_on_tm  = max(0, $rgp_open - $rgp_over);
?>
<style>
    .rcd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .rcd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .rcd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .rcd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .rcd-btns { display: flex; flex-wrap: wrap; gap: 7px; }
    .rcd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .rcd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .rcd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .rcd-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

    .rcd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .rcd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .rcd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .rcd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .rcd-kpi.green  { border-left-color: #10b981; }
    .rcd-kpi.cyan   { border-left-color: #06b6d4; }
    .rcd-kpi.amber  { border-left-color: #f59e0b; }
    .rcd-kpi.purple { border-left-color: #8b5cf6; }
    .rcd-kpi.red    { border-left-color: #ef4444; }
    .rcd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .rcd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .rcd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .rcd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .rcd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .rcd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .rcd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .rcd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .rcd-tbl tr:hover td { background: var(--erp-row-hover); }
    .rcd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .rcd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .rcd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .rcd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .rcd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .rcd-tab {
        padding: 4px 11px; border-radius: 7px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .rcd-tab.active { background: #e37209; border-color: #e37209; color: #fff; }
</style>

<div class="main-content rcd-wrap">
    <!-- Hero Header -->
    <div class="rcd-hero">
        <div>
            <h4><i class="i-Repeat-2 text-warning"></i> Purchase Returns, Sales Returns &amp; RGP Control Dashboard</h4>
            <p>Live Stuck-Material Radar across Incoming RM Rejects, Customer Sales Returns &amp; Outside Returnable Gate Passes &bull; Updated <?php echo htmlspecialchars($dash['generated_at'] ?? ''); ?></p>
        </div>
        <div class="rcd-btns">
            <a class="rcd-btn" href="<?php echo base_url('index.php/Welcome/home?Qc/rm_reject_list'); ?>">RM Rejects</a>
            <a class="rcd-btn" href="<?php echo base_url('index.php/Welcome/home?Dispatch/sales_return_list'); ?>">Sales Returns</a>
            <a class="rcd-btn info" href="<?php echo base_url('index.php/Welcome/home?Gatepass/list_all'); ?>">RGP / NRGP Register</a>
            <a class="rcd-btn primary" href="<?php echo base_url('index.php/Welcome/home?Gatepass/add'); ?>">+ New Gate Pass</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="rcd-kpis">
        <div class="rcd-kpi red">
            <div class="kl">Action Radar Queue</div>
            <div class="kv" style="color:<?php echo count($queue) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo count($queue); ?> Open</div>
            <div class="ks"><?php echo $crit_cnt; ?> Critical &bull; <?php echo $high_cnt; ?> High Priority</div>
        </div>
        <div class="rcd-kpi">
            <div class="kl">Purchase RM Stuck</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format($p_stuck_kg, 1); ?> Kg</div>
            <div class="ks">QC Hold: <?php echo intval($p['pending_qc_cnt'] ?? 0); ?> &bull; Reject Quarantine: <?php echo intval($p['at_factory_cnt'] ?? 0); ?></div>
        </div>
        <div class="rcd-kpi amber">
            <div class="kl">Supplier DN Pending</div>
            <div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format(floatval($p['pending_settle_val'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo intval($p['pending_settle_cnt'] ?? 0); ?> Coils &bull; Settled: ₹<?php echo number_format(floatval($p['settled_val'] ?? 0), 0); ?></div>
        </div>
        <div class="rcd-kpi cyan">
            <div class="kl">Sales Return Stuck FG</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo number_format($s_stuck_kg, 1); ?> Kg</div>
            <div class="ks">At Cust: <?php echo intval($s['at_customer_cnt'] ?? 0); ?> &bull; FG Quarantine: <?php echo intval($s['quarantine_pend_cnt'] ?? 0); ?></div>
        </div>
        <div class="rcd-kpi purple">
            <div class="kl">Sales CN / Refund Due</div>
            <div class="kv">₹<?php echo number_format($s_pend_fin, 0); ?></div>
            <div class="ks">CN Pend: <?php echo intval($s['cn_pending_cnt'] ?? 0); ?> &bull; Repl Pend: <?php echo intval($s['repl_pending_cnt'] ?? 0); ?></div>
        </div>
        <div class="rcd-kpi green">
            <div class="kl">Open RGP Outside</div>
            <div class="kv" style="color:<?php echo $rgp_over > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo $rgp_open; ?> Passes</div>
            <div class="ks">Overdue: <b><?php echo $rgp_over; ?></b> &bull; Val: ₹<?php echo number_format(floatval($rgp['outside_val'] ?? 0), 0); ?></div>
        </div>
    </div>

    <!-- Row 1: 4 Visual ApexCharts Graphs -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="rcd-card h-100 mb-0">
                <div class="rcd-sec">
                    <span>Financial Exposure Comparison (₹) — Purchase vs Sales vs RGP</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Value At Risk / Pending</span>
                </div>
                <div id="rcExpBar" style="min-height:260px;"></div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="rcd-card h-100 mb-0">
                <div class="rcd-sec">
                    <span>Incoming RM QC Outcome (Kg)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Pass vs Deviation vs Reject</span>
                </div>
                <div id="rcRmQcDonut" style="min-height:260px;"></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="rcd-card h-100 mb-0">
                <div class="rcd-sec">
                    <span>Sales Return Resolution Mix</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;"><?php echo intval($s['total_srns'] ?? 0); ?> Total SRNs</span>
                </div>
                <div id="rcSrDonut" style="min-height:245px;"></div>
            </div>
        </div>
        <div class="col-lg-6 mb-3">
            <div class="rcd-card h-100 mb-0">
                <div class="rcd-sec">
                    <span>Gate Pass (RGP &amp; NRGP) Status</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Outside vs Returned</span>
                </div>
                <div id="rcRgpDonut" style="min-height:245px;"></div>
            </div>
        </div>
    </div>

    <!-- Unified Action Radar Queue -->
    <div class="rcd-card">
        <div class="rcd-sec">
            <span>🚨 Unified Stuck-Item Action Radar (<?php echo count($queue); ?> Pending Actions)</span>
            <div style="display:flex; gap:5px; flex-wrap:wrap;">
                <button type="button" class="rcd-tab active" onclick="filterRcQueue(this,'ALL')">All (<?php echo count($queue); ?>)</button>
                <button type="button" class="rcd-tab" onclick="filterRcQueue(this,'Purchase')">Purchase</button>
                <button type="button" class="rcd-tab" onclick="filterRcQueue(this,'Sales')">Sales</button>
                <button type="button" class="rcd-tab" onclick="filterRcQueue(this,'RGP')">RGP Outside</button>
            </div>
        </div>
        <div class="table-responsive" style="max-height:380px; overflow-y:auto;">
            <table class="rcd-tbl" id="rcQueueTbl">
                <thead>
                    <tr>
                        <th>Side</th>
                        <th>Pending Stage</th>
                        <th>Reference &amp; Party</th>
                        <th>Material</th>
                        <th class="text-right">Qty / Value</th>
                        <th>Location &amp; Finance Note</th>
                        <th class="text-center">Age</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($queue)): foreach ($queue as $q):
                        $sev = $q['severity'] ?? 'medium';
                        $bCls = ($sev === 'critical') ? 'bad' : (($sev === 'high') ? 'warn' : 'info');
                    ?>
                    <tr data-side="<?php echo htmlspecialchars($q['side'] ?? ''); ?>">
                        <td><span class="rcd-b <?php echo ($q['side'] === 'Purchase') ? 'warn' : (($q['side'] === 'Sales') ? 'info' : 'bad'); ?>"><?php echo htmlspecialchars($q['side']); ?></span></td>
                        <td><span class="rcd-b <?php echo $bCls; ?>"><?php echo htmlspecialchars($q['stage_label']); ?></span></td>
                        <td>
                            <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($q['ref_no']); ?></div>
                            <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($q['party_name']); ?></div>
                        </td>
                        <td style="font-size:11.5px;"><?php echo htmlspecialchars($q['item_summary']); ?></td>
                        <td class="text-right" style="white-space:nowrap;">
                            <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo number_format(floatval($q['qty_kg']), 1); ?> Kg</div>
                            <div style="font-size:11px; color:var(--erp-amber);">₹<?php echo number_format(floatval($q['amount']), 0); ?></div>
                        </td>
                        <td style="font-size:11px;">
                            <div><?php echo htmlspecialchars($q['location_text']); ?></div>
                            <div style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($q['payment_text']); ?></div>
                        </td>
                        <td class="text-center" style="font-weight:800;"><?php echo intval($q['age_days']); ?>d</td>
                        <td class="text-center">
                            <a class="rcd-btn primary" style="padding:4px 9px; font-size:11px;" href="<?php echo base_url('index.php/Welcome/home?' . $q['action_route']); ?>"><?php echo htmlspecialchars($q['action_label']); ?></a>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr><td colspan="8" class="text-center" style="padding:26px; color:var(--erp-green); font-weight:800;">All clear! No stuck returns, uninspected RM holds, or overdue RGPs.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function filterRcQueue(btn, side) {
    $('.rcd-tab').removeClass('active'); $(btn).addClass('active');
    $('#rcQueueTbl tbody tr').each(function(){
        var s = $(this).data('side');
        if (!s || side === 'ALL' || s === side) $(this).show();
        else $(this).hide();
    });
}

(function initReturnsCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';

    // 1. Financial Exposure Bar
    var el1 = document.querySelector('#rcExpBar');
    if (el1) {
        new ApexCharts(el1, {
            chart: { type: 'bar', height: 260, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [{ name: 'Amount (₹)', data: [
                Math.round(<?php echo floatval($p['pending_qc_val'] ?? 0); ?>),
                Math.round(<?php echo floatval($p['pending_settle_val'] ?? 0); ?>),
                Math.round(<?php echo floatval($s['total_ret_val'] ?? 0); ?>),
                Math.round(<?php echo floatval($s_pend_fin); ?>),
                Math.round(<?php echo floatval($rgp['outside_val'] ?? 0); ?>)
            ] }],
            colors: ['#f59e0b', '#e37209', '#06b6d4', '#8b5cf6', '#ef4444'],
            plotOptions: { bar: { horizontal: true, distributed: true, borderRadius: 5, barHeight: '55%' } },
            legend: { show: false },
            dataLabels: { enabled: false },
            xaxis: { categories: ['RM QC Hold', 'Supplier DN Pend', 'Sales Return Val', 'Sales CN/Ref Pend', 'RGP Outside Val'] },
            tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } },
            grid: { borderColor: gridClr }
        }).render();
    }

    // 2. RM QC Outcome Donut
    var el2 = document.querySelector('#rcRmQcDonut');
    if (el2) {
        var rmVals = [<?php echo floatval($rm_qc['Pass'] ?? 0); ?>, <?php echo floatval($rm_qc['Deviation'] ?? 0); ?>, <?php echo floatval($rm_qc['Fail'] ?? 0); ?>];
        if (rmVals[0] + rmVals[1] + rmVals[2] > 0) {
            new ApexCharts(el2, {
                chart: { type: 'donut', height: 260, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: rmVals,
                labels: ['QC Pass (Kg)', 'Deviation Watch (Kg)', 'Rejected / Fail (Kg)'],
                colors: ['#10b981', '#f59e0b', '#ef4444'],
                legend: { position: 'bottom' },
                tooltip: { y: { formatter: function(v){ return v.toLocaleString('en-IN') + ' Kg'; } } }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No RM QC inspections logged yet.</div>';
        }
    }

    // 3. Sales Return Resolution Donut
    var el3 = document.querySelector('#rcSrDonut');
    if (el3) {
        var srVals = [<?php echo intval($sr_res['Credit Note / Refund'] ?? 0); ?>, <?php echo intval($sr_res['Replacement'] ?? 0); ?>, <?php echo intval($sr_res['Other'] ?? 0); ?>];
        if (srVals[0] + srVals[1] + srVals[2] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 245, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: srVals,
                labels: ['Credit Note / Refund', 'Replacement Order', 'Other'],
                colors: ['#06b6d4', '#8b5cf6', '#f59e0b'],
                legend: { position: 'bottom' }
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:65px 10px; color:var(--erp-text-muted); font-size:12px;">No customer sales returns recorded.</div>';
        }
    }

    // 4. RGP & NRGP Status Donut
    var el4 = document.querySelector('#rcRgpDonut');
    if (el4) {
        var rgVals = [<?php echo $rgp_on_tm; ?>, <?php echo $rgp_over; ?>, <?php echo intval($rgp['returned_cnt'] ?? 0); ?>, <?php echo intval($rgp['nrgp_cnt'] ?? 0); ?>];
        if (rgVals[0] + rgVals[1] + rgVals[2] + rgVals[3] > 0) {
            new ApexCharts(el4, {
                chart: { type: 'donut', height: 245, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: rgVals,
                labels: ['RGP Open (On Time)', 'RGP Overdue', 'RGP Returned', 'NRGP Issued'],
                colors: ['#06b6d4', '#ef4444', '#10b981', '#8b5cf6'],
                legend: { position: 'bottom' }
            }).render();
        } else {
            el4.innerHTML = '<div style="text-align:center; padding:65px 10px; color:var(--erp-text-muted); font-size:12px;">No gate passes issued yet.</div>';
        }
    }
})();
</script>
