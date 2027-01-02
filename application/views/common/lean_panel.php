<?php
$ln     = (isset($lean_data) && is_array($lean_data)) ? $lean_data : array();
$mode   = isset($lean_mode) ? $lean_mode : 'plan'; // 'plan' or 'schedule'
$k      = $ln['kpis'] ?? array();
$plans  = $ln['plan_rows'] ?? array();
$orders = $ln['order_rows'] ?? array();
$mcs    = $ln['machines'] ?? array();
$tips   = $ln['ai_tips'] ?? array();

$bal_eff = floatval($k['balance_eff'] ?? 0);
$bal_col = ($bal_eff >= 75) ? '#16a34a' : (($bal_eff >= 50) ? '#d97706' : '#dc2626');
?>
<style>
.ln-wrap { color: var(--erp-text); }
.ln-kpis { display: grid; grid-template-columns: repeat(6, minmax(120px, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1180px) { .ln-kpis { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 650px)  { .ln-kpis { grid-template-columns: repeat(2, 1fr); } }
.ln-kpi {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-left: 4px solid #0284c7; border-radius: 9px; padding: 10px 12px;
}
.ln-kpi .kl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
.ln-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.2; margin-top: 2px; }
.ln-kpi .ks { font-size: 10px; color: var(--erp-text-muted); margin-top: 2px; }
.ln-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 12px; margin-bottom: 14px; }
@media (max-width: 1080px) { .ln-grid { grid-template-columns: 1fr; } }
.ln-card {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 10px; padding: 12px 14px; margin-bottom: 12px;
}
.ln-card-hdr {
    display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px;
    font-size: 12.5px; font-weight: 800; color: var(--erp-text-strong);
    margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid var(--erp-border);
}
.ln-tip {
    border: 1px solid var(--erp-border); border-left: 4px solid #0284c7;
    border-radius: 7px; padding: 8px 10px; margin-bottom: 7px; background: var(--erp-surface-2);
    font-size: 11.5px; line-height: 1.35;
}
.ln-tip.critical { border-left-color: #dc2626; }
.ln-tip.warning  { border-left-color: #d97706; }
.ln-tip.ok       { border-left-color: #16a34a; }
.ln-tip-t { font-weight: 800; color: var(--erp-text-strong); display: flex; justify-content: space-between; gap: 6px; }
.ln-badge { display: inline-block; padding: 1px 7px; border-radius: 99px; font-size: 9.8px; font-weight: 800; white-space: nowrap; }
.ln-b-ok   { background: #dcfce7; color: #166534; }
.ln-b-warn { background: #fef3c7; color: #92400e; }
.ln-b-bad  { background: #fee2e2; color: #991b1b; }
.ln-b-info { background: #e0f2fe; color: #075985; }
.ln-mc-row { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; font-size: 11px; }
.ln-bar-bg { flex: 1; height: 9px; border-radius: 99px; background: var(--erp-surface-2); overflow: hidden; border: 1px solid var(--erp-border); }
.ln-bar-fg { height: 100%; border-radius: 99px; }
</style>

<div class="ln-wrap">
    <!-- Lean KPI Strip -->
    <div class="ln-kpis">
        <div class="ln-kpi" style="border-left-color:#0284c7;">
            <div class="kl">Avg Takt Time</div>
            <div class="kv"><?php echo number_format(floatval($k['avg_takt'] ?? 0), 2); ?> <small style="font-size:10px;">min/Kg</small></div>
            <div class="ks">Avail: <?php echo floatval($k['avail_hrs_day'] ?? 23); ?> hrs/day</div>
        </div>
        <div class="ln-kpi" style="border-left-color:#7c3aed;">
            <div class="kl">Avg Cycle Time</div>
            <div class="kv"><?php echo number_format(floatval($k['avg_ct'] ?? 0), 2); ?> <small style="font-size:10px;">min/Kg</small></div>
            <div class="ks">From past prod. data</div>
        </div>
        <div class="ln-kpi" style="border-left-color:#e37209;">
            <div class="kl">Avg Lead Time</div>
            <div class="kv"><?php echo number_format(floatval($k['avg_lead_days'] ?? 0), 1); ?> <small style="font-size:10px;">Days</small></div>
            <div class="ks">+<?php echo floatval($k['buffer_days'] ?? 1); ?>d setup/QC buffer</div>
        </div>
        <div class="ln-kpi" style="border-left-color:<?php echo $bal_col; ?>;">
            <div class="kl">Line Balance Eff.</div>
            <div class="kv" style="color:<?php echo $bal_col; ?>;"><?php echo number_format($bal_eff, 1); ?>%</div>
            <div class="ks"><?php echo intval($k['idle_mc_count'] ?? 0); ?> idle/free M/C(s)</div>
        </div>
        <div class="ln-kpi" style="border-left-color:#dc2626;">
            <div class="kl">Bottleneck Plans</div>
            <div class="kv" style="color:<?php echo intval($k['bottlenecks'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo intval($k['bottlenecks'] ?? 0); ?></div>
            <div class="ks">CT &gt; 1.25× Takt Time</div>
        </div>
        <div class="ln-kpi" style="border-left-color:#d97706;">
            <div class="kl"><?php echo ($mode === 'schedule') ? 'At-Risk Orders' : 'At-Risk Plans'; ?></div>
            <div class="kv" style="color:<?php echo intval($mode === 'schedule' ? ($k['at_risk_orders'] ?? 0) : ($k['at_risk_plans'] ?? 0)) > 0 ? '#d97706' : '#16a34a'; ?>;">
                <?php echo intval($mode === 'schedule' ? ($k['at_risk_orders'] ?? 0) : ($k['at_risk_plans'] ?? 0)); ?>
            </div>
            <div class="ks">Est. finish &gt; due date</div>
        </div>
    </div>

    <!-- AI Line Balancing + Machine Load Bars -->
    <div class="ln-grid">
        <div class="ln-card" style="margin-bottom:0;">
            <div class="ln-card-hdr">
                <span>🤖 AI Line Balancing Suggestions (Past Data Analysis)</span>
                <button type="button" class="btn btn-sm" id="lnAiBtn_<?php echo $mode; ?>" onclick="toggleLeanAi('<?php echo $mode; ?>')" style="background:#0284c7;color:#fff;font-weight:700;font-size:11px;padding:3px 10px;border-radius:5px;">
                    🤖 Load AI Suggestions (<?php echo count($tips); ?>)
                </button>
            </div>
            <div id="lnAiPlaceholder_<?php echo $mode; ?>" style="padding:18px 12px;text-align:center;color:var(--erp-text-muted);font-size:11.5px;border:1px dashed var(--erp-border-strong);border-radius:7px;background:var(--erp-surface-2);">
                Click <strong>"Load AI Suggestions"</strong> button above to analyze past production data &amp; view line balancing recommendations.
            </div>
            <div id="lnAiBox_<?php echo $mode; ?>" style="display:none;">
            <?php foreach ($tips as $tp): ?>
                <div class="ln-tip <?php echo htmlspecialchars($tp['level']); ?>">
                    <div class="ln-tip-t">
                        <span><?php echo $tp['icon'] . ' ' . htmlspecialchars($tp['title']); ?></span>
                        <span class="ln-badge ln-b-<?php echo ($tp['level'] === 'critical' ? 'bad' : ($tp['level'] === 'warning' ? 'warn' : ($tp['level'] === 'ok' ? 'ok' : 'info'))); ?>"><?php echo htmlspecialchars($tp['metric']); ?></span>
                    </div>
                    <div style="color:var(--erp-text-muted); margin-top:2px;"><?php echo $tp['detail']; ?></div>
                </div>
            <?php endforeach; ?>
            </div>
        </div>

        <div class="ln-card" style="margin-bottom:0;">
            <div class="ln-card-hdr">
                <span>⚖ Machine Load vs Historical Speed</span>
                <span style="font-size:10.5px; color:var(--erp-text-muted);">Kg Assigned / Est. Days</span>
            </div>
            <?php foreach (array_slice($mcs, 0, 10) as $mc):
                $pct = min(100, floatval($mc['load_pct']));
                $bclr = ($pct >= 80) ? '#dc2626' : (($pct >= 40) ? '#e37209' : ($pct > 0 ? '#0284c7' : '#94a3b8'));
            ?>
                <div class="ln-mc-row">
                    <div style="width:98px; font-weight:700; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?php echo htmlspecialchars($mc['name']); ?>">
                        <?php echo htmlspecialchars($mc['name']); ?>
                    </div>
                    <div class="ln-bar-bg">
                        <div class="ln-bar-fg" style="width:<?php echo $pct; ?>%; background:<?php echo $bclr; ?>;"></div>
                    </div>
                    <div style="width:128px; text-align:right; white-space:nowrap; color:var(--erp-text-muted);">
                        <strong><?php echo number_format($mc['load_kg'], 0); ?></strong> Kg &bull; <?php echo $mc['kg_per_hr']; ?>/hr
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Formula Guide + Data Table -->
    <div class="ln-card">
        <div class="ln-card-hdr">
            <span><?php echo ($mode === 'schedule') ? '📋 Customer Order-Wise Takt, Cycle & Lead Time (Schedule View)' : '📋 Plan-Wise Takt, Cycle & Lead Time Matrix'; ?></span>
            <span style="font-size:10.5px; color:var(--erp-text-muted); font-weight:600;">
                Takt = Avail Min ÷ Daily Demand &nbsp;|&nbsp; Cycle = Past Min/Kg &nbsp;|&nbsp; Lead = Process Days + Buffer
            </span>
        </div>
        <div class="table-responsive">
            <?php if ($mode === 'schedule'): ?>
            <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr>
                        <th class="text-center" style="width:40px;">S.No.</th>
                        <th>Customer / PO</th>
                        <th>Product</th>
                        <th class="text-right">Pend (Kg)</th>
                        <th class="text-center">Due Date</th>
                        <th class="text-right">Demand/d</th>
                        <th class="text-right">Takt (m/Kg)</th>
                        <th class="text-right">Cycle (m/Kg)</th>
                        <th class="text-center">Lead (Days)</th>
                        <th class="text-center">Est. Dispatch</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="11" class="text-center text-muted" style="padding:14px;">No pending customer orders found.</td></tr>
                <?php else: $o_sno = 1; foreach ($orders as $or):
                    $pcls = ($or['pace'] === 'BOTTLENECK') ? 'ln-b-bad' : (($or['pace'] === 'TIGHT') ? 'ln-b-warn' : 'ln-b-ok');
                    $rcls = ($or['due_risk'] === 'OVERDUE' || $or['due_risk'] === 'AT RISK') ? 'ln-b-bad' : 'ln-b-ok';
                ?>
                    <tr>
                        <td class="text-center" style="color:var(--erp-text-muted); font-weight:700;"><?php echo $o_sno++; ?></td>
                        <td><strong><?php echo htmlspecialchars($or['customer_name']); ?></strong><br><small class="text-muted">PO: <?php echo htmlspecialchars($or['customer_po']); ?></small></td>
                        <td><?php echo htmlspecialchars($or['product_name']); ?></td>
                        <td class="text-right"><strong><?php echo number_format($or['rem_kg'], 1); ?></strong></td>
                        <td class="text-center"><?php echo $or['due_date'] ? date('d-m-y', strtotime($or['due_date'])) : '—'; ?><br><small class="text-muted"><?php echo $or['days_left']; ?>d left</small></td>
                        <td class="text-right"><?php echo number_format($or['daily_demand_kg'], 1); ?> Kg</td>
                        <td class="text-right"><strong><?php echo number_format($or['takt_min_kg'], 2); ?></strong></td>
                        <td class="text-right"><?php echo number_format($or['ct_min_kg'], 2); ?><br><small class="text-muted"><?php echo htmlspecialchars($or['ct_source']); ?></small></td>
                        <td class="text-center"><strong><?php echo number_format($or['lead_days'], 1); ?> d</strong></td>
                        <td class="text-center"><?php echo date('d-m-y', strtotime($or['est_dispatch'])); ?></td>
                        <td class="text-center"><span class="ln-badge <?php echo $pcls; ?>"><?php echo $or['pace']; ?></span><br><span class="ln-badge <?php echo $rcls; ?>" style="margin-top:2px;"><?php echo $or['due_risk']; ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?php else: ?>
            <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr>
                        <th class="text-center" style="width:40px;">S.No.</th>
                        <th>Plan / Spec</th>
                        <th>Machine(s)</th>
                        <th class="text-right">Bal (Kg)</th>
                        <th class="text-center">Due Date</th>
                        <th class="text-right">Demand/d</th>
                        <th class="text-right">Takt (m/Kg)</th>
                        <th class="text-right">Cycle (m/Kg)</th>
                        <th class="text-center">Lead (Days)</th>
                        <th class="text-center">Est. Done</th>
                        <th class="text-center">Pace / Risk</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($plans)): ?>
                    <tr><td colspan="11" class="text-center text-muted" style="padding:14px;">No active production plans found.</td></tr>
                <?php else: $p_sno = 1; foreach ($plans as $pr):
                    $pcls = ($pr['pace'] === 'BOTTLENECK') ? 'ln-b-bad' : (($pr['pace'] === 'TIGHT') ? 'ln-b-warn' : 'ln-b-ok');
                    $rcls = ($pr['due_risk'] === 'OVERDUE' || $pr['due_risk'] === 'AT RISK') ? 'ln-b-bad' : 'ln-b-ok';
                ?>
                    <tr>
                        <td class="text-center" style="color:var(--erp-text-muted); font-weight:700;"><?php echo $p_sno++; ?></td>
                        <td><strong><?php echo htmlspecialchars($pr['plan_code']); ?></strong> &bull; <?php echo htmlspecialchars($pr['spec_label']); ?><br><small class="text-muted"><?php echo htmlspecialchars($pr['status'] . ' • ' . $pr['priority']); ?></small></td>
                        <td><?php echo htmlspecialchars($pr['mc_label']); ?><?php if ($pr['rec_machines'] > 1): ?><br><small style="color:#d97706;font-weight:700;">Rec: <?php echo $pr['rec_machines']; ?> M/Cs</small><?php endif; ?></td>
                        <td class="text-right"><strong><?php echo number_format($pr['rem_kg'], 1); ?></strong></td>
                        <td class="text-center"><?php echo $pr['due_date'] ? date('d-m-y', strtotime($pr['due_date'])) : '—'; ?><br><small class="text-muted"><?php echo $pr['days_left']; ?>d left</small></td>
                        <td class="text-right"><?php echo number_format($pr['daily_demand_kg'], 1); ?> Kg</td>
                        <td class="text-right"><strong><?php echo number_format($pr['takt_min_kg'], 2); ?></strong></td>
                        <td class="text-right"><?php echo number_format($pr['ct_min_kg'], 2); ?><br><small class="text-muted"><?php echo $pr['kg_per_hr']; ?> Kg/h • <?php echo htmlspecialchars($pr['ct_source']); ?></small></td>
                        <td class="text-center"><strong><?php echo number_format($pr['lead_days'], 1); ?> d</strong><br><small class="text-muted">Proc: <?php echo $pr['proc_days']; ?>d</small></td>
                        <td class="text-center"><?php echo date('d-m-y', strtotime($pr['est_done_date'])); ?></td>
                        <td class="text-center"><span class="ln-badge <?php echo $pcls; ?>"><?php echo $pr['pace']; ?></span><br><span class="ln-badge <?php echo $rcls; ?>" style="margin-top:2px;"><?php echo $pr['due_risk']; ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
if (typeof window.toggleLeanAi !== 'function') {
    window.toggleLeanAi = function(mode) {
        var box = document.getElementById('lnAiBox_' + mode);
        var ph  = document.getElementById('lnAiPlaceholder_' + mode);
        var btn = document.getElementById('lnAiBtn_' + mode);
        if (!box) return;
        var open = (box.style.display === 'none' || box.style.display === '');
        box.style.display = open ? 'block' : 'none';
        if (ph) ph.style.display = open ? 'none' : 'block';
        if (!btn) return;
        if (!btn.getAttribute('data-orig')) btn.setAttribute('data-orig', btn.textContent.trim());
        btn.textContent = open ? 'Hide AI Suggestions' : btn.getAttribute('data-orig');
    };
}
</script>
