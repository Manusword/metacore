<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.sp-wrap { padding: 14px; color: var(--erp-text); }
.sp-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.sp-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; border-left:4px solid #ef4444; }
.sp-kpi .kl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.sp-kpi .kv { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:3px; }
.sp-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.sp-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.sp-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
</style>

<div class="sp-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">♻️ Scrap Root-Cause Pareto &amp; Recovery Value</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">80/20 Pareto analysis of rejection reasons, SS G304 vs GI grade breakdown &amp; actual scrap sale recovery</div>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="sp_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($from_date); ?>" style="width:140px;" />
            <input type="date" id="sp_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($to_date); ?>" style="width:140px;" />
            <button type="button" class="btn btn-sm btn-primary" onclick="spReload()">Filter</button>
            <button type="button" class="btn btn-sm btn-success" onclick="$('#sp_rec_box').slideToggle(150)">+ Log Scrap Sale / Recovery</button>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="sp-kpi"><div class="kl">Total Scrap Generated</div><div class="kv" style="color:var(--erp-red);"><?php echo number_format($tot_scrap_kg, 1); ?> Kg</div></div></div>
        <div class="col-md-3 mb-2"><div class="sp-kpi" style="border-left-color:#f59e0b;"><div class="kl">Est. Scrap Loss Value</div><div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format($tot_est_loss, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="sp-kpi" style="border-left-color:#22c55e;"><div class="kl">Actual Recovery (Sold)</div><div class="kv" style="color:var(--erp-green);">₹<?php echo number_format($rec_amt, 0); ?> <small style="font-size:12px;">(<?php echo number_format($rec_kg, 1); ?> Kg)</small></div></div></div>
        <div class="col-md-3 mb-2"><div class="sp-kpi" style="border-left-color:#38bdf8;"><div class="kl">Net Unsold Scrap Yard</div><div class="kv" style="color:var(--erp-cyan);"><?php echo number_format($net_scrap_kg, 1); ?> Kg</div></div></div>
    </div>

    <div class="sp-card" id="sp_rec_box" style="display:none;">
        <h6 style="font-weight:800; margin-bottom:10px;">+ Record Scrap Sale / Recovery Entry</h6>
        <form id="sp_rec_form" onsubmit="return spSaveRec(event)">
            <div class="row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Sale Date</label><input type="date" name="sale_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Scrap Buyer Name *</label><input type="text" name="buyer_name" class="form-control form-control-sm" placeholder="e.g. Bharat Metal Traders" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Material</label><select name="material_type" class="form-control form-control-sm"><option>GI</option><option>SS</option></select></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Grade</label><input type="text" name="grade_name" class="form-control form-control-sm" placeholder="G304"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Qty (Kg) *</label><input type="number" step="0.01" name="qty_kg" class="form-control form-control-sm" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Rate ₹/Kg *</label><input type="number" step="0.01" name="rate_per_kg" class="form-control form-control-sm" required></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Invoice / Slip No</label><input type="text" name="invoice_no" class="form-control form-control-sm" placeholder="SCR-001"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Payment Mode</label><select name="payment_mode" class="form-control form-control-sm"><option>Bank / RTGS</option><option>Cash</option><option>UPI</option><option>Credit</option></select></div>
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
                <div class="col-md-2 mb-2 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-success w-100">💾 Save Sale</button></div>
            </div>
        </form>
    </div>

    <div class="row">
        <div class="col-md-8 mb-3">
            <div class="sp-card" style="height:100%;">
                <h6 style="font-weight:800; margin-bottom:8px;">📊 Scrap Root-Cause Pareto Chart (Kg &amp; Cumulative %)</h6>
                <div id="spParetoChart" style="width:100%; height:290px;"></div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="sp-card" style="height:100%;">
                <h6 style="font-weight:800; margin-bottom:8px;">🧱 Grade-Wise Scrap Split (Kg)</h6>
                <div id="spGradeChart" style="width:100%; height:290px;"></div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="sp-card">
                <h6 style="font-weight:800; margin-bottom:8px;">Reason Breakdown (Top Causes)</h6>
                <table class="sp-tbl">
                    <thead><tr><th>Root Cause / Category</th><th class="text-right">Qty (Kg)</th><th class="text-right">Share %</th><th class="text-right">Cum %</th></tr></thead>
                    <tbody>
                        <?php if (empty($reasons)): ?>
                            <tr><td colspan="4" class="text-center" style="padding:16px;color:var(--erp-text-muted);">No scrap entries in selected period.</td></tr>
                        <?php else: foreach ($reasons as $rs): ?>
                            <tr><td><b><?php echo htmlspecialchars($rs['reason']); ?></b></td><td class="text-right"><?php echo number_format($rs['kg'], 2); ?></td><td class="text-right"><?php echo $rs['pct']; ?>%</td><td class="text-right"><b><?php echo $rs['cum_pct']; ?>%</b></td></tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="sp-card">
                <h6 style="font-weight:800; margin-bottom:8px;">Scrap Sale / Recovery History</h6>
                <table class="sp-tbl">
                    <thead><tr><th>Date / Buyer</th><th>Mat / Grade</th><th class="text-right">Qty (Kg)</th><th class="text-right">Rate</th><th class="text-right">Recovered ₹</th></tr></thead>
                    <tbody>
                        <?php if (empty($recoveries)): ?>
                            <tr><td colspan="5" class="text-center" style="padding:16px;color:var(--erp-text-muted);">No scrap recovery sales recorded yet.</td></tr>
                        <?php else: foreach ($recoveries as $rc): ?>
                            <tr><td><b><?php echo htmlspecialchars($rc['buyer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($rc['sale_date'] . ' ' . $rc['invoice_no']); ?></small></td><td><?php echo htmlspecialchars($rc['material_type'] . ' ' . $rc['grade_name']); ?></td><td class="text-right"><?php echo number_format($rc['qty_kg'], 1); ?></td><td class="text-right">₹<?php echo number_format($rc['rate_per_kg'], 1); ?></td><td class="text-right" style="color:var(--erp-green);font-weight:800;">₹<?php echo number_format($rc['total_amount'], 0); ?></td></tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function spReload() {
    showPage('Insights/scrap_pareto?from_date=' + encodeURIComponent($('#sp_from').val()) + '&to_date=' + encodeURIComponent($('#sp_to').val()));
}
function spSaveRec(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Insights/scrap_recovery_save"); ?>', $('#sp_rec_form').serialize(), function(r) {
        if (r && r.status === 'success') spReload(); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
(function() {
    if (typeof echarts === 'undefined') return;
    var reasons = <?php echo json_encode(array_slice($reasons, 0, 10)); ?>;
    var grades  = <?php echo json_encode($grades); ?>;
    var ch1 = echarts.init(document.getElementById('spParetoChart'));
    ch1.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 48, right: 48, bottom: 52, top: 28 },
        xAxis: { type: 'category', data: reasons.map(function(x){ return x.reason; }), axisLabel: { rotate: 18, color: '#94a3b8', fontSize: 10.5 } },
        yAxis: [
            { type: 'value', name: 'Kg', axisLabel: { color: '#94a3b8' } },
            { type: 'value', name: 'Cum %', max: 100, axisLabel: { color: '#e37209', formatter: '{value}%' } }
        ],
        series: [
            { name: 'Scrap (Kg)', type: 'bar', data: reasons.map(function(x){ return x.kg; }), itemStyle: { color: '#ef4444', borderRadius: [4,4,0,0] } },
            { name: 'Cumulative %', type: 'line', yAxisIndex: 1, data: reasons.map(function(x){ return x.cum_pct; }), smooth: true, itemStyle: { color: '#e37209' }, lineStyle: { width: 3 } }
        ]
    });
    var ch2 = echarts.init(document.getElementById('spGradeChart'));
    ch2.setOption({
        tooltip: { trigger: 'item', formatter: '{b}: {c} Kg ({d}%)' },
        series: [{ type: 'pie', radius: ['42%', '72%'], data: grades.length ? grades.map(function(g){ return { name: g.grade, value: g.kg }; }) : [{ name: 'No Data', value: 1 }], label: { fontSize: 11 } }]
    });
})();
</script>
