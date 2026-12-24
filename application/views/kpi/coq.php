<?php
$c    = (isset($coq) && is_array($coq)) ? $coq : array();
$m    = $c['month'] ?? date('Y-m');
$cfg  = $c['cfg'] ?? array();
$prod = $c['prod'] ?? array();
$cop  = $c['cop'] ?? array();
$cogq = $c['cogq'] ?? array();
$copq = $c['copq'] ?? array();
?>
<style>
.coq-wrap { color: var(--erp-text); padding-bottom: 24px; }
.coq-hero {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 12px; padding: 13px 16px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
}
.coq-kpis { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1120px) { .coq-kpis { grid-template-columns: repeat(2, 1fr); } }
.coq-kpi {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-left: 4px solid #0284c7; border-radius: 10px; padding: 11px 14px;
}
.coq-kpi .kl { font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
.coq-kpi .kv { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
.coq-kpi .ks { font-size: 10.5px; color: var(--erp-text-muted); }
.coq-grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
.coq-grid2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
@media (max-width: 1080px) { .coq-grid3, .coq-grid2 { grid-template-columns: 1fr; } }
.coq-card {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 10px; padding: 12px 14px;
}
.coq-hdr {
    font-size: 12.5px; font-weight: 800; color: var(--erp-text-strong);
    padding-bottom: 6px; margin-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    display: flex; justify-content: space-between; align-items: center;
}
</style>

<div class="main-content coq-wrap">
    <div class="coq-hero">
        <div>
            <h3 style="margin:0;font-size:1.35rem;font-weight:800;color:var(--erp-text-strong);">💰 Cost of Quality (COQ: COGQ vs COPQ) &amp; Cost of Production</h3>
            <div style="font-size:12px;color:var(--erp-text-muted);">
                Live ERP Costing • <strong>COQ = COGQ (Prevention + Appraisal) + COPQ (Internal + External Failure)</strong> &bull; Default RM rates synced from actual Excel bills (GI ₹100.70, SS ₹235, BLK ₹91.31)
            </div>
        </div>
        <div style="display:flex;gap:7px;align-items:center;flex-wrap:wrap;">
            <input type="month" id="coqMonth" class="form-control form-control-sm" value="<?php echo htmlspecialchars($m); ?>" style="width:145px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="loadPage('Kpi/coq?month=' + encodeURIComponent($('#coqMonth').val()))">Apply</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="$('#coqCfgModal').modal('show')">⚙ Edit Cost Rates</button>
            <button type="button" class="btn btn-sm btn-dark" onclick="loadPage('Kpi/dashboard?month=' + encodeURIComponent($('#coqMonth').val()))">← KPI Dashboard</button>
        </div>
    </div>

    <!-- 5 Top KPI Cards -->
    <div class="coq-kpis">
        <div class="coq-kpi" style="border-left-color:#16a34a;">
            <div class="kl">COGQ (Good Quality)</div>
            <div class="kv" style="color:#16a34a;">₹<?php echo number_format(floatval($cogq['total'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo floatval($cogq['share_pct'] ?? 0); ?>% of COQ • Prevention + Appraisal</div>
        </div>
        <div class="coq-kpi" style="border-left-color:#dc2626;">
            <div class="kl">COPQ (Poor Quality)</div>
            <div class="kv" style="color:#dc2626;">₹<?php echo number_format(floatval($copq['total'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo floatval($copq['share_pct'] ?? 0); ?>% of COQ • Scrap, BD &amp; Claims</div>
        </div>
        <div class="coq-kpi" style="border-left-color:#7c3aed;">
            <div class="kl">Total COQ</div>
            <div class="kv">₹<?php echo number_format(floatval($c['total_coq'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo floatval($c['coq_pct_of_cop'] ?? 0); ?>% of Production Cost</div>
        </div>
        <div class="coq-kpi" style="border-left-color:#e37209;">
            <div class="kl">Total Cost of Production</div>
            <div class="kv" style="color:#e37209;">₹<?php echo number_format(floatval($cop['total'] ?? 0), 0); ?></div>
            <div class="ks">Output: <?php echo number_format(floatval($prod['total_kg'] ?? 0), 1); ?> Kg</div>
        </div>
        <div class="coq-kpi" style="border-left-color:#0284c7;">
            <div class="kl">Cost Per Kg (CoP / Kg)</div>
            <div class="kv" style="color:#0284c7;">₹<?php echo number_format(floatval($cop['per_kg'] ?? 0), 2); ?> <small style="font-size:11px;">/Kg</small></div>
            <div class="ks">RM + Labor + Power + Pack + OVH</div>
        </div>
    </div>

    <!-- 3 Visual Charts -->
    <div class="coq-grid3">
        <div class="coq-card">
            <div class="coq-hdr"><span>⚖ COGQ vs COPQ Split</span><small class="text-muted">Target: COGQ &gt; COPQ</small></div>
            <div id="coqSplitChart" style="height:230px;"></div>
        </div>
        <div class="coq-card">
            <div class="coq-hdr"><span>📊 COQ 4-Pillar Breakdown (₹)</span></div>
            <div id="coqPillarChart" style="height:230px;"></div>
        </div>
        <div class="coq-card">
            <div class="coq-hdr"><span>🏭 Cost of Production Breakdown (₹)</span></div>
            <div id="copChart" style="height:230px;"></div>
        </div>
    </div>

    <!-- Detail Tables: COGQ vs COPQ -->
    <div class="coq-grid2">
        <div class="coq-card" style="border-top:4px solid #16a34a;">
            <div class="coq-hdr"><span>✅ Cost of Good Quality (COGQ)</span><strong style="color:#16a34a;">₹<?php echo number_format(floatval($cogq['total'] ?? 0), 0); ?></strong></div>
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Category</th><th>Activity</th><th class="text-center">Count</th><th class="text-right">Est. Cost (₹)</th></tr></thead>
                <tbody>
                <?php foreach (($cogq['items'] ?? array()) as $it): ?>
                    <tr>
                        <td><span class="badge badge-success"><?php echo htmlspecialchars($it['cat']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($it['name']); ?></strong></td>
                        <td class="text-center"><?php echo htmlspecialchars($it['qty']); ?></td>
                        <td class="text-right"><strong>₹<?php echo number_format($it['amt'], 0); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="coq-card" style="border-top:4px solid #dc2626;">
            <div class="coq-hdr"><span>❌ Cost of Poor Quality (COPQ)</span><strong style="color:#dc2626;">₹<?php echo number_format(floatval($copq['total'] ?? 0), 0); ?></strong></div>
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Category</th><th>Loss Head</th><th class="text-center">Volume</th><th class="text-right">Est. Loss (₹)</th></tr></thead>
                <tbody>
                <?php foreach (($copq['items'] ?? array()) as $it): ?>
                    <tr>
                        <td><span class="badge badge-danger"><?php echo htmlspecialchars($it['cat']); ?></span></td>
                        <td><strong><?php echo htmlspecialchars($it['name']); ?></strong></td>
                        <td class="text-center"><?php echo htmlspecialchars($it['qty']); ?></td>
                        <td class="text-right"><strong style="color:#dc2626;">₹<?php echo number_format($it['amt'], 0); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Cost of Production Summary -->
    <div class="coq-card" style="border-top:4px solid #e37209;">
        <div class="coq-hdr">
            <span>🏭 Cost of Production (CoP) Summary — <?php echo date('M Y', strtotime($m . '-01')); ?></span>
            <strong>GI: <?php echo number_format(floatval($prod['gi_kg'] ?? 0), 1); ?> Kg &bull; SS: <?php echo number_format(floatval($prod['ss_kg'] ?? 0), 1); ?> Kg &bull; BLK: <?php echo number_format(floatval($prod['blk_kg'] ?? 0), 1); ?> Kg</strong>
        </div>
        <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);">
                <tr><th>Cost Component</th><th class="text-right">Rate Basis</th><th class="text-right">Total Cost (₹)</th><th class="text-right">% Share</th></tr>
            </thead>
            <tbody>
                <?php
                $tot_c = max(1, floatval($cop['total'] ?? 0));
                $cop_rows = array(
                    array('Direct Raw Material (RM)', 'GI ₹' . $cfg['rm_gi_rate'] . ' / SS ₹' . $cfg['rm_ss_rate'] . ' / BLK ₹' . $cfg['rm_blk_rate'] . ' per Kg', floatval($cop['rm'] ?? 0)),
                    array('Labor / Manpower Cost', '₹' . $cfg['labor_per_kg'] . ' / Kg', floatval($cop['labor'] ?? 0)),
                    array('Power / Electricity Cost', '₹' . $cfg['power_per_kg'] . ' / Kg', floatval($cop['power'] ?? 0)),
                    array('Packing (Reel + Film)', '₹' . $cfg['packing_per_kg'] . ' / Kg', floatval($cop['packing'] ?? 0)),
                    array('Factory Overhead', '₹' . $cfg['overhead_per_kg'] . ' / Kg', floatval($cop['overhead'] ?? 0)),
                );
                foreach ($cop_rows as $cr): ?>
                <tr>
                    <td><strong><?php echo $cr[0]; ?></strong></td>
                    <td class="text-right text-muted"><?php echo $cr[1]; ?></td>
                    <td class="text-right"><strong>₹<?php echo number_format($cr[2], 0); ?></strong></td>
                    <td class="text-right"><?php echo floatval($cop['total'] ?? 0) > 0 ? round(($cr[2] / $tot_c) * 100, 1) . '%' : '0%'; ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background:var(--erp-surface-2);font-weight:800;">
                    <td colspan="2" class="text-right">TOTAL COST OF PRODUCTION (CoP)</td>
                    <td class="text-right" style="color:#e37209;">₹<?php echo number_format(floatval($cop['total'] ?? 0), 0); ?></td>
                    <td class="text-right">₹<?php echo number_format(floatval($cop['per_kg'] ?? 0), 2); ?>/Kg</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Editable Cost Rates Modal -->
<div class="modal fade" id="coqCfgModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised);color:var(--erp-text);">
      <form onsubmit="return saveCoqRates(event);">
        <div class="modal-header">
          <h5 class="modal-title" style="font-weight:800;">⚙ Configure COQ &amp; Cost of Production Rates</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-row">
            <?php
            $inputs = array(
                'rm_gi_rate' => 'GI Wire Rate (₹/Kg)', 'rm_ss_rate' => 'SS Wire Rate (₹/Kg)', 'rm_blk_rate' => 'Black Wire Rate (₹/Kg)',
                'labor_per_kg' => 'Labor Cost (₹/Kg)', 'power_per_kg' => 'Power Cost (₹/Kg)', 'packing_per_kg' => 'Packing Cost (₹/Kg)',
                'overhead_per_kg' => 'Overhead (₹/Kg)', 'bd_loss_per_hr' => 'Breakdown Loss (₹/Hr)', 'cost_per_qc_test' => 'QC Test Cost (₹/Test)',
                'cost_per_training' => 'Training Cost (₹/Sess)', 'cost_per_pm' => 'PM Cost (₹/Log)', 'cost_per_calib' => 'Calibration (₹/Equip)',
                'cost_per_audit' => 'Audit Cost (₹/Audit)', 'cost_per_capa' => 'CAPA/Claim Cost (₹/Case)',
            );
            foreach ($inputs as $nm => $lbl): ?>
              <div class="col-md-4 mb-2">
                <label style="font-size:11px;font-weight:700;"><?php echo $lbl; ?></label>
                <input type="number" step="0.01" class="form-control form-control-sm" name="<?php echo $nm; ?>" value="<?php echo htmlspecialchars($cfg[$nm] ?? 0); ?>">
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">💾 Save Rates</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function saveCoqRates(e) {
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Kpi/save_coq_settings'); ?>', $(e.target).serialize(), function(r) {
        if (r && r.status === 'success') {
            $('#coqCfgModal').modal('hide');
            setTimeout(function() { loadPage('Kpi/coq?month=' + encodeURIComponent($('#coqMonth').val())); }, 250);
        }
    }, 'json');
    return false;
}
(function initCoqCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var cogqTot = <?php echo floatval($cogq['total'] ?? 0); ?>;
    var copqTot = <?php echo floatval($copq['total'] ?? 0); ?>;
    var el1 = document.querySelector('#coqSplitChart');
    if (el1) {
        new ApexCharts(el1, {
            chart: { type: 'donut', height: 230, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [cogqTot || 0.01, copqTot || 0.01],
            labels: ['COGQ (Good)', 'COPQ (Poor)'],
            colors: ['#16a34a', '#dc2626'],
            legend: { position: 'bottom' }
        }).render();
    }
    var el2 = document.querySelector('#coqPillarChart');
    if (el2) {
        new ApexCharts(el2, {
            chart: { type: 'bar', height: 230, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [{ name: '₹', data: [<?php echo floatval($cogq['prevention'] ?? 0); ?>, <?php echo floatval($cogq['appraisal'] ?? 0); ?>, <?php echo floatval($copq['internal'] ?? 0); ?>, <?php echo floatval($copq['external'] ?? 0); ?>] }],
            colors: ['#16a34a', '#0284c7', '#f59e0b', '#dc2626'],
            plotOptions: { bar: { distributed: true, borderRadius: 4, columnWidth: '55%' } },
            legend: { show: false },
            xaxis: { categories: ['Prevention', 'Appraisal', 'Int. Fail', 'Ext. Fail'] }
        }).render();
    }
    var el3 = document.querySelector('#copChart');
    if (el3) {
        new ApexCharts(el3, {
            chart: { type: 'donut', height: 230, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [<?php echo floatval($cop['rm'] ?? 0); ?>, <?php echo floatval($cop['labor'] ?? 0); ?>, <?php echo floatval($cop['power'] ?? 0); ?>, <?php echo floatval($cop['packing'] ?? 0); ?>, <?php echo floatval($cop['overhead'] ?? 0); ?>],
            labels: ['RM', 'Labor', 'Power', 'Packing', 'Overhead'],
            colors: ['#e37209', '#0284c7', '#7c3aed', '#0d9488', '#64748b'],
            legend: { position: 'bottom' }
        }).render();
    }
})();
</script>
