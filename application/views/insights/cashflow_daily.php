<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.cf-wrap { padding: 14px; color: var(--erp-text); }
.cf-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.cf-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; border-left:4px solid #e37209; }
.cf-kpi .kl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.cf-kpi .kv { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:3px; }
.cf-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.cf-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.cf-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
</style>

<div class="cf-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">💰 Cash Flow Forecast (30 Days) &amp; Daily Karcha / Kamai</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Track daily factory income (Kamai) &amp; expenses (Karcha) + next 30 days AR vs AP cash projection</div>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="cf_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($from_date); ?>" style="width:140px;" />
            <input type="date" id="cf_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($to_date); ?>" style="width:140px;" />
            <button type="button" class="btn btn-sm btn-primary" onclick="cfReload()">Filter</button>
        </div>
    </div>

    <!-- Today & Period KPIs -->
    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="cf-kpi" style="border-left-color:#22c55e;"><div class="kl">Aaj ki Kamai (Income)</div><div class="kv" style="color:var(--erp-green);">₹<?php echo number_format($today_kamai, 0); ?></div><small style="color:var(--erp-text-muted);">Period: ₹<?php echo number_format($kamai_tot, 0); ?></small></div></div>
        <div class="col-md-3 mb-2"><div class="cf-kpi" style="border-left-color:#ef4444;"><div class="kl">Aaj ka Karcha (Expense)</div><div class="kv" style="color:var(--erp-red);">₹<?php echo number_format($today_karcha, 0); ?></div><small style="color:var(--erp-text-muted);">Period: ₹<?php echo number_format($karcha_tot, 0); ?></small></div></div>
        <div class="col-md-3 mb-2"><div class="cf-kpi" style="border-left-color:#38bdf8;"><div class="kl">Net Cash (Period)</div><div class="kv" style="color:<?php echo $net_tot >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;">₹<?php echo number_format($net_tot, 0); ?></div><small style="color:var(--erp-text-muted);">Kamai − Karcha</small></div></div>
        <div class="col-md-3 mb-2"><div class="cf-kpi" style="border-left-color:#e37209;"><div class="kl">Next 30d Forecast Net</div><div class="kv" style="color:<?php echo $net_30_est >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;">₹<?php echo number_format($net_30_est, 0); ?></div><small style="color:var(--erp-text-muted);">AR ₹<?php echo number_format($ar_30, 0); ?> − AP+Exp</small></div></div>
    </div>

    <!-- Quick Daily Entry Form -->
    <div class="cf-card">
        <h6 style="font-weight:800; margin-bottom:10px;">+ Quick Daily Karcha / Kamai Entry</h6>
        <form id="cf_form" onsubmit="return cfSave(event)">
            <div class="row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="entry_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Type *</label>
                    <select name="entry_type" class="form-control form-control-sm" style="font-weight:700;">
                        <option value="Expense">🔴 Karcha (Expense)</option>
                        <option value="Income">🟢 Kamai (Income)</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Category</label>
                    <select name="category" class="form-control form-control-sm">
                        <option>Chai / Staff Welfare</option><option>Transport / Diesel</option><option>Packing / Reels</option>
                        <option>Maintenance / Spares</option><option>Electricity / DG</option><option>Salary / Advance</option>
                        <option>Raw Material Cash</option><option>Sales Receipt</option><option>Scrap Sale</option><option>Other</option>
                    </select>
                </div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Title / Party *</label><input type="text" name="party_or_title" class="form-control form-control-sm" placeholder="e.g. Diesel for Generator / ABC Payment" required></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Amt ₹ *</label><input type="number" step="0.01" name="amount" class="form-control form-control-sm" required></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Mode</label><select name="payment_mode" class="form-control form-control-sm"><option>Cash</option><option>UPI</option><option>Bank</option></select></div>
                <div class="col-md-1 mb-2 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-primary w-100">Save</button></div>
            </div>
        </form>
    </div>

    <!-- Charts -->
    <div class="row">
        <div class="col-md-8 mb-3">
            <div class="cf-card">
                <h6 style="font-weight:800; margin-bottom:8px;">📈 30-Day Cash Flow Projection (AR Est: ₹<?php echo number_format($ar_30, 0); ?> | AP+Salary+Power Est: ₹<?php echo number_format($ap_30 + $sal_est + $energy_est, 0); ?>)</h6>
                <div id="cfForecastChart" style="width:100%; height:260px;"></div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="cf-card">
                <h6 style="font-weight:800; margin-bottom:8px;">🧾 Expense Breakdown by Category</h6>
                <div id="cfCatChart" style="width:100%; height:260px;"></div>
            </div>
        </div>
    </div>

    <!-- Entries Table -->
    <div class="cf-card">
        <h6 style="font-weight:800; margin-bottom:8px;">Daily Karcha &amp; Kamai Register (<?php echo count($entries); ?> Entries)</h6>
        <div style="overflow-x:auto;">
            <table class="cf-tbl">
                <thead><tr><th>Date</th><th>Type</th><th>Category</th><th>Title / Party</th><th>Mode</th><th class="text-right">Amount ₹</th><th class="text-center">Action</th></tr></thead>
                <tbody>
                    <?php if (empty($entries)): ?>
                        <tr><td colspan="7" class="text-center" style="padding:18px;color:var(--erp-text-muted);">No daily cashbook entries yet. Add your first Karcha or Kamai above!</td></tr>
                    <?php else: foreach ($entries as $e): $is_in = (strcasecmp($e['entry_type'], 'Income') === 0); ?>
                        <tr>
                            <td><?php echo date('d-m-Y', strtotime($e['entry_date'])); ?></td>
                            <td><span class="badge <?php echo $is_in ? 'badge-success' : 'badge-danger'; ?>"><?php echo $is_in ? 'Kamai (+)' : 'Karcha (-)'; ?></span></td>
                            <td><?php echo htmlspecialchars($e['category']); ?></td>
                            <td><b><?php echo htmlspecialchars($e['party_or_title']); ?></b><?php if (!empty($e['remarks'])) echo '<br><small style="color:var(--erp-text-muted);">' . htmlspecialchars($e['remarks']) . '</small>'; ?></td>
                            <td><?php echo htmlspecialchars($e['payment_mode']); ?></td>
                            <td class="text-right" style="font-weight:800; color:<?php echo $is_in ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo ($is_in ? '+' : '-') . '₹' . number_format($e['amount'], 2); ?></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger" onclick="cfDel(<?php echo intval($e['id']); ?>)">Del</button></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function cfReload() { showPage('Insights/cashflow_daily?from_date=' + encodeURIComponent($('#cf_from').val()) + '&to_date=' + encodeURIComponent($('#cf_to').val())); }
function cfSave(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Insights/cashbook_save"); ?>', $('#cf_form').serialize(), function(r) {
        if (r && r.status === 'success') cfReload(); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function cfDel(id) {
    if (!confirm('Delete this entry?')) return;
    $.post('<?php echo base_url("index.php/Insights/cashbook_delete"); ?>', { id: id }, function() { cfReload(); }, 'json');
}
(function() {
    if (typeof echarts === 'undefined') return;
    var fc = <?php echo json_encode($forecast); ?>;
    var ch1 = echarts.init(document.getElementById('cfForecastChart'));
    ch1.setOption({
        tooltip: { trigger: 'axis' },
        grid: { left: 55, right: 20, bottom: 32, top: 26 },
        xAxis: { type: 'category', data: fc.map(function(x){ return x.day; }), axisLabel: { color: '#94a3b8', fontSize: 10 } },
        yAxis: { type: 'value', axisLabel: { color: '#94a3b8' } },
        series: [{ name: 'Projected Balance (₹)', type: 'line', smooth: true, data: fc.map(function(x){ return x.balance; }), areaStyle: { opacity: 0.16 }, itemStyle: { color: '#e37209' }, lineStyle: { width: 3 } }]
    });
    var cats = <?php echo json_encode($by_cat); ?>;
    var cdata = Object.keys(cats).map(function(k){ return { name: k, value: cats[k] }; });
    var ch2 = echarts.init(document.getElementById('cfCatChart'));
    ch2.setOption({
        tooltip: { trigger: 'item', formatter: '{b}: ₹{c} ({d}%)' },
        series: [{ type: 'pie', radius: ['40%', '72%'], data: cdata.length ? cdata : [{ name: 'No Expenses Yet', value: 1 }], label: { fontSize: 10.5 } }]
    });
})();
</script>
