<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.wp-wrap { padding: 14px; color: var(--erp-text); }
.wp-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.wp-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.wp-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text-strong); font-weight:700; font-size:13px; cursor:pointer; }
.wp-tab.active { background:#e37209; color:#fff; border-color:#e37209; }
.wp-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.wp-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.wp-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
</style>

<div class="wp-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">📈 Raw Wire Price Trend, Variance Alert &amp; Landed Cost</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Track 0.30–0.60 mm SS/GI wire rates month-wise, flag price spikes &amp; calculate true landed ₹/Kg with Freight, Unloading &amp; TDS</div>
        </div>
    </div>

    <div class="wp-tabs">
        <button type="button" class="wp-tab active" onclick="wpTab('trend', this)">📈 Wire Price Trend &amp; Variance Alerts</button>
        <button type="button" class="wp-tab" onclick="wpTab('landed', this)">🚚 Auto TDS / Freight / Landed Cost Calculator</button>
    </div>

    <div id="wp_pane_trend">
        <div class="wp-card">
            <h6 style="font-weight:800; margin-bottom:8px;">Monthly Average RM Wire Purchase Rate (₹/Kg — Last 12 Months)</h6>
            <div id="wpTrendChart" style="width:100%; height:290px;"></div>
        </div>

        <div class="wp-card">
            <h6 style="font-weight:800; margin-bottom:8px;">Purchase Price Variance Alerts (Latest Rate vs Historical Avg)</h6>
            <div style="overflow-x:auto;">
                <table class="wp-tbl">
                    <thead><tr><th>Wire / Product</th><th class="text-right">Avg Rate (₹/Kg)</th><th class="text-right">Latest Rate (₹/Kg)</th><th class="text-right">Variance</th><th>Latest Bill Date</th><th>Status</th><th>Alert</th></tr></thead>
                    <tbody>
                        <?php if (empty($alerts)): ?>
                            <tr><td colspan="7" class="text-center" style="padding:18px;color:var(--erp-text-muted);">No purchase rate history found yet.</td></tr>
                        <?php else: foreach ($alerts as $a): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($a['product_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo $a['bill_cnt']; ?> purchase entries</small></td>
                                <td class="text-right">₹<?php echo number_format($a['avg_rate'], 2); ?></td>
                                <td class="text-right"><b>₹<?php echo number_format($a['latest_rate'], 2); ?></b></td>
                                <td class="text-right" style="font-weight:800; color:<?php echo $a['diff'] > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ($a['diff'] > 0 ? '+' : '') . '₹' . number_format($a['diff'], 2) . ' (' . ($a['diff_pct'] > 0 ? '+' : '') . $a['diff_pct'] . '%)'; ?></td>
                                <td><?php echo htmlspecialchars($a['latest_date']); ?></td>
                                <td><?php if ($a['is_spike']): ?><span class="badge badge-danger">⚠ PRICE SPIKE</span><?php else: ?><span class="badge badge-success">Normal</span><?php endif; ?></td>
                                <td><button type="button" class="btn btn-xs btn-outline-primary" onclick="wpSendTgAlert('<?php echo htmlspecialchars(addslashes($a['product_name'])); ?>', <?php echo $a['avg_rate']; ?>, <?php echo $a['latest_rate']; ?>, <?php echo $a['diff_pct']; ?>)">📲 TG Alert</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div id="wp_pane_landed" style="display:none;">
        <div class="wp-card">
            <h6 style="font-weight:800; margin-bottom:10px;">🚚 Calculate True RM Landed Cost (Basic + Freight + Unloading − TDS)</h6>
            <form id="lc_form" onsubmit="return lcSave(event)">
                <div class="row">
                    <div class="col-md-4 mb-2">
                        <label style="font-size:11px;font-weight:700;">Load from Purchase Bill (Optional)</label>
                        <select class="form-control form-control-sm" id="lc_bill_sel" onchange="lcPickBill()">
                            <option value="">-- Manual Entry --</option>
                            <?php foreach ($bills as $b): ?>
                                <option value="<?php echo $b['id']; ?>" data-no="<?php echo htmlspecialchars($b['invoice_no']); ?>" data-sup="<?php echo htmlspecialchars($b['supplier_name']); ?>" data-basic="<?php echo floatval($b['basic_amt']); ?>" data-frt="<?php echo floatval($b['freight_amt']); ?>" data-kg="<?php echo floatval($b['total_kg']); ?>">
                                    <?php echo htmlspecialchars($b['invoice_no'] . ' — ' . $b['supplier_name'] . ' (₹' . number_format($b['basic_amt'], 0) . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="invoice_entry_id" id="lc_inv_id" value="0">
                    </div>
                    <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Invoice No</label><input type="text" name="invoice_no" id="lc_inv_no" class="form-control form-control-sm"></div>
                    <div class="col-md-5 mb-2"><label style="font-size:11px;font-weight:700;">Supplier Name</label><input type="text" name="supplier_name" id="lc_sup_name" class="form-control form-control-sm"></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Total Qty (Kg) *</label><input type="number" step="0.01" name="total_qty_kg" id="lc_qty" class="form-control form-control-sm" oninput="lcCalc()" required></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Basic Amount (₹) *</label><input type="number" step="0.01" name="basic_amount" id="lc_basic" class="form-control form-control-sm" oninput="lcCalc()" required></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Freight (₹)</label><input type="number" step="0.01" name="freight_amt" id="lc_frt" class="form-control form-control-sm" value="0" oninput="lcCalc()"></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Unloading (₹)</label><input type="number" step="0.01" name="unloading_amt" id="lc_unl" class="form-control form-control-sm" value="0" oninput="lcCalc()"></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Other Charges (₹)</label><input type="number" step="0.01" name="other_charges" id="lc_oth" class="form-control form-control-sm" value="0" oninput="lcCalc()"></div>
                    <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">TDS % (194Q: 0.1%)</label><input type="number" step="0.01" name="tds_pct" id="lc_tds" class="form-control form-control-sm" value="0.10" oninput="lcCalc()"></div>
                </div>
                <div id="lc_live_bar" style="padding:10px 14px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; margin:8px 0 10px; font-size:13px; display:flex; gap:18px; flex-wrap:wrap;">
                    <span>Basic Rate: <b id="lc_r_basic">₹0.00/Kg</b></span>
                    <span>Overhead (Frt+Unl): <b id="lc_r_ovh">₹0.00/Kg</b></span>
                    <span style="color:var(--erp-green);">True Landed Rate: <b id="lc_r_landed">₹0.00/Kg</b></span>
                    <span style="color:var(--erp-amber);">TDS Deduct: <b id="lc_r_tds">₹0.00</b></span>
                    <span style="color:var(--erp-cyan);">Net Payable: <b id="lc_r_net">₹0.00</b></span>
                </div>
                <button type="submit" class="btn btn-sm btn-primary">💾 Save Landed Cost Sheet</button>
            </form>
        </div>

        <div class="wp-card">
            <h6 style="font-weight:800; margin-bottom:8px;">Saved Landed Cost History</h6>
            <table class="wp-tbl">
                <thead><tr><th>Date / Invoice</th><th>Supplier</th><th class="text-right">Qty (Kg)</th><th class="text-right">Basic / Kg</th><th class="text-right">Frt+Unl / Kg</th><th class="text-right">Landed ₹/Kg</th><th class="text-right">TDS</th><th class="text-right">Net Payable</th></tr></thead>
                <tbody>
                    <?php if (empty($landed_logs)): ?>
                        <tr><td colspan="8" class="text-center" style="padding:16px;color:var(--erp-text-muted);">No landed cost logs saved yet.</td></tr>
                    <?php else: foreach ($landed_logs as $l): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($l['invoice_no'] ?: '-'); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($l['calc_date']); ?></small></td>
                            <td><?php echo htmlspecialchars($l['supplier_name']); ?></td>
                            <td class="text-right"><?php echo number_format($l['total_qty_kg'], 1); ?></td>
                            <td class="text-right">₹<?php echo number_format($l['basic_rate_per_kg'], 2); ?></td>
                            <td class="text-right">₹<?php echo number_format($l['overhead_per_kg'], 2); ?></td>
                            <td class="text-right" style="color:var(--erp-green);font-weight:800;">₹<?php echo number_format($l['landed_rate_per_kg'], 2); ?></td>
                            <td class="text-right" style="color:var(--erp-amber);">₹<?php echo number_format($l['tds_amount'], 0); ?></td>
                            <td class="text-right"><b>₹<?php echo number_format($l['net_payable'], 0); ?></b></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function wpTab(t, btn) {
    $('#wp_pane_trend,#wp_pane_landed').hide();
    $('#wp_pane_' + t).show();
    $('.wp-tab').removeClass('active'); $(btn).addClass('active');
}
function wpSendTgAlert(nm, avg, lat, pct) {
    $.post('<?php echo base_url("index.php/Insights/send_price_alert_tg"); ?>', { product_name: nm, avg_rate: avg, latest_rate: lat, diff_pct: pct }, function(r) {
        alert(r && r.sent > 0 ? '✅ Price spike alert sent to Telegram!' : 'Check Telegram bot settings.');
    }, 'json');
}
function lcPickBill() {
    var $o = $('#lc_bill_sel option:selected');
    $('#lc_inv_id').val($o.val() || 0);
    $('#lc_inv_no').val($o.data('no') || '');
    $('#lc_sup_name').val($o.data('sup') || '');
    $('#lc_basic').val($o.data('basic') || '');
    $('#lc_frt').val($o.data('frt') || 0);
    $('#lc_qty').val($o.data('kg') || '');
    lcCalc();
}
function lcCalc() {
    var q = parseFloat($('#lc_qty').val()) || 0;
    var b = parseFloat($('#lc_basic').val()) || 0;
    var f = parseFloat($('#lc_frt').val()) || 0;
    var u = parseFloat($('#lc_unl').val()) || 0;
    var o = parseFloat($('#lc_oth').val()) || 0;
    var t = parseFloat($('#lc_tds').val()) || 0;
    var ov = f + u + o, tds = b * (t / 100);
    $('#lc_r_basic').text('₹' + (q > 0 ? (b / q).toFixed(2) : '0.00') + '/Kg');
    $('#lc_r_ovh').text('₹' + (q > 0 ? (ov / q).toFixed(2) : '0.00') + '/Kg');
    $('#lc_r_landed').text('₹' + (q > 0 ? ((b + ov) / q).toFixed(2) : '0.00') + '/Kg');
    $('#lc_r_tds').text('₹' + tds.toFixed(2));
    $('#lc_r_net').text('₹' + (b + ov - tds).toFixed(2));
}
function lcSave(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Insights/landed_cost_save"); ?>', $('#lc_form').serialize(), function(r) {
        if (r && r.status === 'success') { alert('✅ Saved! True Landed Rate: ₹' + r.landed_rate_per_kg + '/Kg'); showPage('Insights/wire_price_trend'); }
        else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
(function() {
    if (typeof echarts === 'undefined') return;
    var rows = <?php echo json_encode($monthly_rows); ?>;
    var monthsMap = {}, prodMap = {};
    rows.forEach(function(r) {
        monthsMap[r.ym] = true;
        if (!prodMap[r.product_name]) prodMap[r.product_name] = {};
        prodMap[r.product_name][r.ym] = parseFloat(r.avg_rate).toFixed(2);
    });
    var months = Object.keys(monthsMap).sort();
    var pnames = Object.keys(prodMap).slice(0, 6);
    var series = pnames.map(function(nm) {
        return { name: nm, type: 'line', smooth: true, connectNulls: true, data: months.map(function(m){ return prodMap[nm][m] || null; }) };
    });
    var ch = echarts.init(document.getElementById('wpTrendChart'));
    ch.setOption({
        tooltip: { trigger: 'axis' },
        legend: { type: 'scroll', textStyle: { color: '#94a3b8' } },
        grid: { left: 48, right: 24, bottom: 38, top: 44 },
        xAxis: { type: 'category', data: months, axisLabel: { color: '#94a3b8' } },
        yAxis: { type: 'value', name: '₹/Kg', axisLabel: { color: '#94a3b8' } },
        series: series
    });
})();
</script>
