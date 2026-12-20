<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tot_out = 0; $tot_inc = 0; $tot_pen = 0; $tot_bon = 0;
foreach ($rows as $r) { $tot_out += $r['output_kg']; $tot_inc += $r['net_incentive']; $tot_pen += $r['scrap_penalty']; $tot_bon += $r['qc_bonus']; }
?>
<style>
.oi-wrap { padding: 14px; color: var(--erp-text); }
.oi-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.oi-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; border-left:4px solid #e37209; }
.oi-kpi .kl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.oi-kpi .kv { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:3px; }
.oi-tbl { width:100%; border-collapse:collapse; font-size:12px; }
.oi-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:7px 8px; border-bottom:1px solid var(--erp-border); text-align:left; white-space:nowrap; }
.oi-tbl td { padding:7px 8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.oi-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:800; }
.oi-badge.A { background:var(--erp-green-soft); color:var(--erp-green); }
.oi-badge.B { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
.oi-badge.C { background:var(--erp-amber-soft); color:var(--erp-amber); }
</style>

<div class="oi-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">👷 Operator Skill Matrix &amp; Incentive Calculator</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Auto-calculates monthly incentive from Shift Output (Kg) − Excess Scrap Penalty + QC Pass Bonus</div>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="oi_from" class="form-control form-control-sm" value="<?php echo htmlspecialchars($from_date); ?>" style="width:140px;" />
            <input type="date" id="oi_to" class="form-control form-control-sm" value="<?php echo htmlspecialchars($to_date); ?>" style="width:140px;" />
            <button type="button" class="btn btn-sm btn-primary" onclick="oiReload()">Filter</button>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="$('#oi_rules_box').slideToggle(150)">⚙ Incentive Rules</button>
        </div>
    </div>

    <div class="oi-card" id="oi_rules_box" style="display:none;">
        <h6 style="font-weight:800; margin-bottom:10px;">⚙ Configure Monthly Incentive Formula</h6>
        <form id="oi_rules_form" onsubmit="return oiSaveRules(event)">
            <div class="row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Rate / Kg (₹)</label><input type="number" step="0.01" name="rate_per_kg" class="form-control form-control-sm" value="<?php echo floatval($rules['rate_per_kg']); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Min Output (Kg)</label><input type="number" step="1" name="min_monthly_kg" class="form-control form-control-sm" value="<?php echo floatval($rules['min_monthly_kg']); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Free Scrap %</label><input type="number" step="0.1" name="scrap_free_pct" class="form-control form-control-sm" value="<?php echo floatval($rules['scrap_free_pct']); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Scrap Penalty ₹/Kg</label><input type="number" step="0.1" name="scrap_penalty_per_kg" class="form-control form-control-sm" value="<?php echo floatval($rules['scrap_penalty_per_kg']); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">QC Pass Bonus %</label><input type="number" step="0.5" name="qc_pass_bonus_pct" class="form-control form-control-sm" value="<?php echo floatval($rules['qc_pass_bonus_pct']); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">QC Bonus (₹)</label><input type="number" step="10" name="qc_bonus_amt" class="form-control form-control-sm" value="<?php echo floatval($rules['qc_bonus_amt']); ?>"></div>
            </div>
            <button type="submit" class="btn btn-sm btn-success">💾 Save Rules &amp; Recalculate</button>
        </form>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="oi-kpi"><div class="kl">Total Output</div><div class="kv"><?php echo number_format($tot_out, 1); ?> Kg</div></div></div>
        <div class="col-md-3 mb-2"><div class="oi-kpi" style="border-left-color:#22c55e;"><div class="kl">Total Incentive Payable</div><div class="kv" style="color:var(--erp-green);">₹<?php echo number_format($tot_inc, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="oi-kpi" style="border-left-color:#38bdf8;"><div class="kl">QC Quality Bonus</div><div class="kv" style="color:var(--erp-cyan);">₹<?php echo number_format($tot_bon, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="oi-kpi" style="border-left-color:#ef4444;"><div class="kl">Scrap Penalties</div><div class="kv" style="color:var(--erp-red);">-₹<?php echo number_format($tot_pen, 0); ?></div></div></div>
    </div>

    <div class="oi-card">
        <div style="overflow-x:auto;">
            <table class="oi-tbl">
                <thead>
                    <tr>
                        <th>Operator</th>
                        <th class="text-center">Skill Grade</th>
                        <th class="text-center">W / S / C / QC (★)</th>
                        <th class="text-right">Shifts</th>
                        <th class="text-right">Output (Kg)</th>
                        <th class="text-right">Scrap %</th>
                        <th class="text-center">QC Pass %</th>
                        <th class="text-right">Base Inc.</th>
                        <th class="text-right">Bonus / Pen.</th>
                        <th class="text-right">Net Incentive ₹</th>
                        <th class="text-center">Skill</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="11" class="text-center" style="padding:20px;color:var(--erp-text-muted);">No employees found.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $cls = ($r['skill_level'] === 'A') ? 'A' : (($r['skill_level'] === 'C') ? 'C' : 'B');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['pay_code'] ?: ('ID #' . $r['emp_id'])); ?><?php if ($r['machine_types']) echo ' • ' . htmlspecialchars($r['machine_types']); ?></small></td>
                            <td class="text-center"><span class="oi-badge <?php echo $cls; ?>">Grade <?php echo htmlspecialchars($r['skill_level']); ?></span></td>
                            <td class="text-center"><small><?php echo "{$r['winding_rating']} / {$r['stranding_rating']} / {$r['closing_rating']} / {$r['qc_awareness']}"; ?> <b>(<?php echo $r['avg_skill']; ?>★)</b></small></td>
                            <td class="text-right"><?php echo $r['shifts']; ?></td>
                            <td class="text-right"><b><?php echo number_format($r['output_kg'], 1); ?></b></td>
                            <td class="text-right" style="color:<?php echo $r['scrap_pct'] > floatval($rules['scrap_free_pct']) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo $r['scrap_pct']; ?>%<br><small><?php echo number_format($r['scrap_kg'], 1); ?> Kg</small></td>
                            <td class="text-center"><?php echo $r['qc_total'] > 0 ? ($r['qc_pass_pct'] . '% (' . $r['qc_total'] . ')') : '—'; ?></td>
                            <td class="text-right">₹<?php echo number_format($r['base_inc'], 0); ?></td>
                            <td class="text-right"><span style="color:var(--erp-green);">+₹<?php echo number_format($r['qc_bonus'], 0); ?></span> / <span style="color:var(--erp-red);">-₹<?php echo number_format($r['scrap_penalty'], 0); ?></span></td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-green); font-size:13px;">₹<?php echo number_format($r['net_incentive'], 0); ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-outline-primary" onclick='oiEditSkill(<?php echo json_encode($r, JSON_HEX_APOS); ?>)'>✎ Rate</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function oiReload() {
    showPage('Insights/operator_incentive?from_date=' + encodeURIComponent($('#oi_from').val()) + '&to_date=' + encodeURIComponent($('#oi_to').val()));
}
function oiSaveRules(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Insights/incentive_rules_save"); ?>', $('#oi_rules_form').serialize(), function(r) {
        if (r && r.status === 'success') oiReload();
    }, 'json');
    return false;
}
function oiEditSkill(r) {
    var lvl = prompt('Skill Grade for ' + r.name + ' (A / B / C):', r.skill_level || 'B');
    if (lvl === null) return;
    var mc = prompt('Certified Machine Types (e.g. 165/6 TS, 250/6 Closer):', r.machine_types || '') || '';
    var w = prompt('Bobbin Winding Rating (1-5):', r.winding_rating || 3) || 3;
    var s = prompt('Stranding Rating (1-5):', r.stranding_rating || 3) || 3;
    var c = prompt('Rope Closing Rating (1-5):', r.closing_rating || 3) || 3;
    var q = prompt('QC Awareness Rating (1-5):', r.qc_awareness || 3) || 3;
    $.post('<?php echo base_url("index.php/Insights/operator_skill_save"); ?>', {
        emp_id: r.emp_id, skill_level: lvl.toUpperCase(), machine_types: mc,
        winding_rating: w, stranding_rating: s, closing_rating: c, qc_awareness: q
    }, function(res) { if (res && res.status === 'success') oiReload(); }, 'json');
}
</script>
