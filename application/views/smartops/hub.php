<?php
$h   = (isset($hub) && is_array($hub)) ? $hub : array();
$m   = $h['month'] ?? date('Y-m');
$tab = isset($tab) ? $tab : 'profit';
$spc = $h['spc'] ?? array('points' => array(), 'mean' => 0, 'ucl' => 0, 'lcl' => 0, 'ooc' => 0);
?>
<style>
.so-wrap { color: var(--erp-text); padding-bottom: 24px; }
.so-hero { background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); border-radius: 12px; padding: 13px 16px; margin-bottom: 12px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; }
.so-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
.so-tab { padding: 6px 12px; border-radius: 7px; font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text); }
.so-tab.active { background: #e37209; border-color: #e37209; color: #fff; }
.so-card { background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); border-radius: 10px; padding: 14px; margin-bottom: 14px; }
.so-hdr { font-size: 13px; font-weight: 800; color: var(--erp-text-strong); margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid var(--erp-border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px; }
.so-prog { height: 8px; border-radius: 99px; background: var(--erp-surface-2); overflow: hidden; border: 1px solid var(--erp-border); }
.so-prog > div { height: 100%; border-radius: 99px; }
</style>

<div class="main-content so-wrap">
    <div class="so-hero">
        <div>
            <h3 style="margin:0;font-size:1.35rem;font-weight:800;color:var(--erp-text-strong);">🚀 Smart Factory Operations Hub</h3>
            <div style="font-size:12px;color:var(--erp-text-muted);">Profitability &amp; Margin &bull; SPC Control Chart &bull; Energy→COQ Sync &bull; Tooling Life &bull; Poka-Yoke &amp; Traceability &bull; Telegram MIS Digest</div>
        </div>
        <div style="display:flex;gap:7px;align-items:center;">
            <input type="month" id="soMonth" class="form-control form-control-sm" value="<?php echo htmlspecialchars($m); ?>" style="width:140px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Smartops/hub?month=' + encodeURIComponent($('#soMonth').val()))">Apply</button>
        </div>
    </div>

    <div class="so-tabs">
        <button type="button" class="so-tab <?php echo $tab==='profit'?'active':''; ?>" onclick="soSwitch('profit', this)">💹 Profitability &amp; Margin</button>
        <button type="button" class="so-tab <?php echo $tab==='spc'?'active':''; ?>" onclick="soSwitch('spc', this)">📈 SPC Control Chart (<?php echo intval($spc['ooc']); ?> OOC)</button>
        <button type="button" class="so-tab <?php echo $tab==='energy'?'active':''; ?>" onclick="soSwitch('energy', this)">⚡ Energy → COQ Sync</button>
        <button type="button" class="so-tab <?php echo $tab==='tooling'?'active':''; ?>" onclick="soSwitch('tooling', this)">🔩 Die / Tooling Life</button>
        <button type="button" class="so-tab <?php echo $tab==='poka'?'active':''; ?>" onclick="soSwitch('poka', this)">🛡 Poka-Yoke &amp; Traceability</button>
        <button type="button" class="so-tab <?php echo $tab==='mis'?'active':''; ?>" onclick="soSwitch('mis', this)">📲 Telegram MIS &amp; Indents</button>
    </div>

    <!-- 1. PROFITABILITY & MARGIN -->
    <div id="so_pane_profit" class="so-pane" style="<?php echo $tab==='profit'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr"><span>💹 Customer-Wise Order Profitability &amp; Real Margin (Sale Rate vs Est. CoP/Kg)</span><small class="text-muted">Linked to live COQ RM &amp; Conversion Rates</small></div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                    <thead style="background:var(--erp-surface-2);"><tr><th>Customer</th><th>Product</th><th class="text-center">Mat</th><th class="text-right">Qty (Kg)</th><th class="text-right">Sale Rate</th><th class="text-right">Est. CoP/Kg</th><th class="text-right">Margin/Kg</th><th class="text-right">Margin %</th><th class="text-right">Est. Profit (₹)</th></tr></thead>
                    <tbody>
                    <?php if (empty($h['profit_rows'])): ?>
                        <tr><td colspan="9" class="text-center text-muted" style="padding:14px;">No active customer orders with rates found.</td></tr>
                    <?php else: foreach ($h['profit_rows'] as $pr):
                        $neg = ($pr['margin_kg'] < 0);
                    ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($pr['customer']); ?></strong></td>
                            <td><?php echo htmlspecialchars($pr['product']); ?></td>
                            <td class="text-center"><span class="badge badge-<?php echo $pr['mat']==='SS'?'info':'secondary'; ?>"><?php echo $pr['mat']; ?></span></td>
                            <td class="text-right"><?php echo number_format($pr['qty_kg'], 1); ?></td>
                            <td class="text-right"><?php echo $pr['sale_rate'] > 0 ? '₹'.number_format($pr['sale_rate'],2) : '<span class="text-muted">Not Set</span>'; ?></td>
                            <td class="text-right">₹<?php echo number_format($pr['est_cost'], 2); ?></td>
                            <td class="text-right" style="font-weight:800;color:<?php echo $neg?'#dc2626':'#16a34a'; ?>;"><?php echo $pr['sale_rate'] > 0 ? '₹'.number_format($pr['margin_kg'],2) : '—'; ?></td>
                            <td class="text-right" style="font-weight:700;color:<?php echo $neg?'#dc2626':'#16a34a'; ?>;"><?php echo $pr['sale_rate'] > 0 ? $pr['margin_pct'].'%' : '—'; ?></td>
                            <td class="text-right"><strong><?php echo $pr['sale_rate'] > 0 ? '₹'.number_format($pr['total_pl'],0) : '—'; ?></strong></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 2. SPC CONTROL CHART -->
    <div id="so_pane_spc" class="so-pane" style="<?php echo $tab==='spc'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr">
                <span>📈 SPC X-Bar Control Chart — Breaking Load (Last 25 QC Tests)</span>
                <span>Mean: <strong><?php echo $spc['mean']; ?></strong> | UCL (+3σ): <strong style="color:#dc2626;"><?php echo $spc['ucl']; ?></strong> | LCL (−3σ): <strong style="color:#0284c7;"><?php echo $spc['lcl']; ?></strong></span>
            </div>
            <div id="soSpcChart" style="height:290px;"></div>
        </div>
    </div>

    <!-- 3. ENERGY -> COQ SYNC -->
    <div id="so_pane_energy" class="so-pane" style="<?php echo $tab==='energy'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr"><span>⚡ Monthly Energy / Power Cost → Auto-Sync to COQ Dashboard</span><small class="text-muted">Current Month Output: <strong><?php echo number_format(floatval($h['month_prod_kg'] ?? 0), 1); ?> Kg</strong></small></div>
            <form onsubmit="return soSaveEnergy(event);" class="form-row mb-3">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Month</label><input type="month" name="log_month" class="form-control form-control-sm" value="<?php echo htmlspecialchars($m); ?>" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">EB Units (kWh)</label><input type="number" step="0.01" name="units_kwh" class="form-control form-control-sm" placeholder="e.g. 4200" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Rate (₹/kWh)</label><input type="number" step="0.01" name="rate_per_kwh" class="form-control form-control-sm" value="8.50" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Prod Qty (Kg)</label><input type="number" step="0.1" name="prod_kg" class="form-control form-control-sm" value="<?php echo max(1, floatval($h['month_prod_kg'] ?? 0)); ?>" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Notes</label><input type="text" name="notes" class="form-control form-control-sm" placeholder="EB Meter"></div>
                <div class="col-md-2 mb-2 d-flex align-items-end"><button type="submit" class="btn btn-sm btn-primary btn-block">💾 Save &amp; Sync</button></div>
            </form>
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Month</th><th class="text-right">Units (kWh)</th><th class="text-right">Rate</th><th class="text-right">Total Bill (₹)</th><th class="text-right">Output (Kg)</th><th class="text-right">Power ₹/Kg (Synced)</th></tr></thead>
                <tbody>
                <?php if (empty($h['energy_logs'])): ?><tr><td colspan="6" class="text-center text-muted" style="padding:12px;">No energy logs yet. Add your first EB reading above!</td></tr>
                <?php else: foreach ($h['energy_logs'] as $el): ?>
                    <tr><td><strong><?php echo htmlspecialchars($el['log_month']); ?></strong></td><td class="text-right"><?php echo number_format($el['units_kwh'],0); ?></td><td class="text-right">₹<?php echo $el['rate_per_kwh']; ?></td><td class="text-right">₹<?php echo number_format($el['total_bill'],0); ?></td><td class="text-right"><?php echo number_format($el['prod_kg'],1); ?></td><td class="text-right" style="color:#e37209;font-weight:800;">₹<?php echo $el['cost_per_kg']; ?>/Kg</td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 4. DIE / TOOLING LIFE TRACKER -->
    <div id="so_pane_tooling" class="so-pane" style="<?php echo $tab==='tooling'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr"><span>🔩 Die, Killing Plate &amp; Tooling Life Tracker</span><small class="text-muted">Red alert when ≥85% life used</small></div>
            <form onsubmit="return soSaveTool(event);" class="form-row mb-3">
                <div class="col-md-2 mb-2"><input name="tool_code" class="form-control form-control-sm" placeholder="Code (DIE-01)" required></div>
                <div class="col-md-3 mb-2"><input name="tool_name" class="form-control form-control-sm" placeholder="Tool / Die Name" required></div>
                <div class="col-md-2 mb-2"><input name="machine_name" class="form-control form-control-sm" placeholder="Machine"></div>
                <div class="col-md-2 mb-2"><input type="number" name="rated_life_mtr" class="form-control form-control-sm" placeholder="Rated Life (Mtr)" required></div>
                <div class="col-md-1 mb-2"><input type="number" name="used_mtr" class="form-control form-control-sm" placeholder="Used"></div>
                <div class="col-md-2 mb-2"><button type="submit" class="btn btn-sm btn-primary btn-block">+ Add Tool</button></div>
            </form>
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Code</th><th>Tool / Die</th><th>Machine</th><th class="text-right">Used / Rated (Mtr)</th><th style="width:160px;">Life Used %</th><th class="text-center">Status</th></tr></thead>
                <tbody>
                <?php foreach (($h['tooling'] ?? array()) as $tl):
                    $pct = ($tl['rated_life_mtr'] > 0) ? round(($tl['used_mtr'] / $tl['rated_life_mtr']) * 100, 1) : 0;
                    $clr = ($pct >= 85) ? '#dc2626' : (($pct >= 65) ? '#d97706' : '#16a34a');
                ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($tl['tool_code']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($tl['tool_name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($tl['machine_name'] ?: '-'); ?></td>
                        <td class="text-right"><?php echo number_format($tl['used_mtr'],0); ?> / <?php echo number_format($tl['rated_life_mtr'],0); ?></td>
                        <td><strong style="color:<?php echo $clr; ?>;"><?php echo $pct; ?>%</strong><div class="so-prog"><div style="width:<?php echo min(100,$pct); ?>%;background:<?php echo $clr; ?>;"></div></div></td>
                        <td class="text-center"><span class="badge badge-<?php echo $pct>=85?'danger':($pct>=65?'warning':'success'); ?>"><?php echo $pct>=85?'REPLACE SOON':($pct>=65?'MONITOR':'OK'); ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- 5. POKA-YOKE & 1-CLICK TRACEABILITY -->
    <div id="so_pane_poka" class="so-pane" style="<?php echo $tab==='poka'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr"><span>🛡 Poka-Yoke (Mistake Proofing) Live Alerts</span><span class="badge badge-<?php echo count($h['poka_alerts'])>0?'danger':'success'; ?>"><?php echo count($h['poka_alerts']); ?> Active</span></div>
            <?php if (empty($h['poka_alerts'])): ?>
                <div style="color:#16a34a;font-weight:700;padding:8px;">✅ Zero Poka-Yoke blocks — all gauges calibrated &amp; no blocked RM lots!</div>
            <?php else: foreach ($h['poka_alerts'] as $pa): ?>
                <div class="alert alert-<?php echo $pa['level']==='bad'?'danger':'warning'; ?> py-2 px-3 mb-2" style="font-size:12px;">
                    <strong><?php echo htmlspecialchars($pa['type']); ?>:</strong> <?php echo htmlspecialchars($pa['msg']); ?>
                </div>
            <?php endforeach; endif; ?>
        </div>
        <div class="so-card">
            <div class="so-hdr"><span>🔍 1-Click Lot / Coil / Invoice Traceability (RM → Production → QC)</span></div>
            <div class="input-group input-group-sm mb-3" style="max-width:460px;">
                <input type="text" id="soTraceQ" class="form-control" placeholder="Enter Lot No., Invoice No., Coil No. or Size (e.g. 1.50)">
                <div class="input-group-append"><button class="btn btn-primary" onclick="soRunTrace()">Trace Now</button></div>
            </div>
            <div id="soTraceOut" style="font-size:12px;color:var(--erp-text-muted);">Type any lot/coil/invoice number and click <strong>Trace Now</strong>.</div>
        </div>
    </div>

    <!-- 6. TELEGRAM MIS & AUTO RM INDENTS -->
    <div id="so_pane_mis" class="so-pane" style="<?php echo $tab==='mis'?'':'display:none;'; ?>">
        <div class="so-card">
            <div class="so-hdr"><span>📲 Daily Telegram MIS Digest (MD / GM Morning Report)</span><button type="button" class="btn btn-sm btn-primary" onclick="soSendMis()">Send on Telegram Now</button></div>
            <div style="background:var(--erp-surface-2);border:1px solid var(--erp-border);border-radius:8px;padding:12px;font-size:13px;line-height:1.7;white-space:pre-line;"><?php echo $h['mis_text'] ?? ''; ?></div>
        </div>
        <div class="so-card">
            <div class="so-hdr"><span>🛒 Auto-Generated RM PO Indents (from MCI-PROD-RMR-01)</span><span class="badge badge-info"><?php echo count($h['indents']); ?></span></div>
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Indent No.</th><th>Date</th><th>Material / Wire</th><th class="text-right">Qty (Kg)</th><th>Reason</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (empty($h['indents'])): ?><tr><td colspan="6" class="text-center text-muted" style="padding:12px;">No auto-indents yet. Use <strong>+ Indent</strong> button inside <code>Iso/qms_daily_rm_req</code>.</td></tr>
                <?php else: foreach ($h['indents'] as $in): ?>
                    <tr><td><strong><?php echo htmlspecialchars($in['indent_no']); ?></strong></td><td><?php echo date('d-m-Y', strtotime($in['indent_date'])); ?></td><td><?php echo htmlspecialchars($in['material'].' '.$in['wire_dia'].' mm'); ?></td><td class="text-right"><strong><?php echo number_format($in['qty_kg'],2); ?></strong></td><td><?php echo htmlspecialchars($in['reason']); ?></td><td><span class="badge badge-warning"><?php echo htmlspecialchars($in['status']); ?></span></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function soSwitch(t, btn) {
    $('.so-pane').hide(); $('.so-tab').removeClass('active');
    $('#so_pane_' + t).show(); $(btn).addClass('active');
    if (t === 'spc') soDrawSpc();
}
function soSaveEnergy(e) {
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Smartops/save_energy'); ?>', $(e.target).serialize(), function(r){
        alert((r && r.message) || 'Saved');
        if (r && r.status==='success') showPage('Smartops/hub?tab=energy&month=' + encodeURIComponent($('#soMonth').val()));
    }, 'json');
    return false;
}
function soSaveTool(e) {
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Smartops/save_tooling'); ?>', $(e.target).serialize(), function(r){
        alert((r && r.message) || 'Saved');
        if (r && r.status==='success') showPage('Smartops/hub?tab=tooling');
    }, 'json');
    return false;
}
function soSendMis() {
    $.post('<?php echo base_url('index.php/Smartops/send_mis_telegram'); ?>', {}, function(r){
        alert((r && r.message) || 'Done');
    }, 'json');
}
function soRunTrace() {
    var q = $('#soTraceQ').val();
    $.post('<?php echo base_url('index.php/Smartops/trace_ajax'); ?>', {q:q}, function(d){
        var h = '<strong>RM Receipts ('+(d.rm||[]).length+'):</strong> ';
        h += (d.rm||[]).map(function(x){ return 'Inv '+x.invoice_no+' Lot '+(x.lotno||'-')+' ('+x.net+'kg)'; }).join(', ') || 'None';
        h += '<br><strong>Production ('+(d.prod||[]).length+'):</strong> ';
        h += (d.prod||[]).map(function(x){ return '#'+x.entry_id+' '+x.entry_date+' '+x.spec_label+' ('+x.total_qty+'kg)'; }).join(', ') || 'None';
        h += '<br><strong>QC Tests ('+(d.qc||[]).length+'):</strong> ';
        h += (d.qc||[]).map(function(x){ return 'Coil '+(x.coil_no||x.id)+' BL:'+x.breaking_load+' ['+(x.qc_decision||'OK')+']'; }).join(', ') || 'None';
        $('#soTraceOut').html(h);
    }, 'json');
}
function soDrawSpc() {
    var el = document.querySelector('#soSpcChart');
    if (!el || typeof ApexCharts === 'undefined' || el.getAttribute('data-done')) return;
    el.setAttribute('data-done', '1');
    var spc = <?php echo json_encode($spc); ?>;
    if (!spc.points || !spc.points.length) { el.innerHTML = '<div style="text-align:center;padding:90px;color:#94a3b8;">No Breaking Load QC records yet.</div>'; return; }
    new ApexCharts(el, {
        chart: { type: 'line', height: 290, toolbar: { show: false }, background: 'transparent' },
        theme: { mode: document.documentElement.getAttribute('data-theme')==='light' ? 'light' : 'dark' },
        series: [
            { name: 'Breaking Load', data: spc.points.map(function(p){ return p.bl; }) },
            { name: 'UCL (+3σ)', data: spc.points.map(function(){ return spc.ucl; }) },
            { name: 'Mean', data: spc.points.map(function(){ return spc.mean; }) },
            { name: 'LCL (−3σ)', data: spc.points.map(function(){ return spc.lcl; }) }
        ],
        colors: ['#0284c7', '#dc2626', '#16a34a', '#d97706'],
        stroke: { width: [3, 2, 2, 2], dashArray: [0, 5, 3, 5] },
        xaxis: { categories: spc.points.map(function(p){ return p.label; }) }
    }).render();
}
<?php if ($tab === 'spc'): ?>soDrawSpc();<?php endif; ?>
</script>
