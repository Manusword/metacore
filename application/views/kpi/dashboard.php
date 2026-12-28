<?php
$k      = (isset($kpi) && is_array($kpi)) ? $kpi : array();
$month  = $k['month'] ?? date('Y-m');
$pg     = $k['plant_grade'] ?? array('grade' => 'B', 'cls' => 'kpi-g-b', 'color' => '#0284c7', 'label' => 'Good');
$depts  = $k['depts'] ?? array();
$weak   = $k['weak_items'] ?? array();
$trend  = $k['trend'] ?? array();
$cmp    = $k['compare'] ?? array();

$dept_meta = array(
    'Production'       => array('icon' => '⚙',  'color' => '#e37209'),
    'Quality'          => array('icon' => '🔬', 'color' => '#0284c7'),
    'Purchase & Store' => array('icon' => '📦', 'color' => '#0d9488'),
    'HR'               => array('icon' => '👥', 'color' => '#7c3aed'),
    'Maintenance'      => array('icon' => '🛠', 'color' => '#d97706'),
    'Dispatch'         => array('icon' => '🚚', 'color' => '#16a34a'),
);
?>
<style>
.kpi-wrap { color: var(--erp-text); padding-bottom: 24px; }
.kpi-hero {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
}
.kpi-tag-pill {
    display: inline-block; background: #fef08a; color: #0f172a;
    font-size: 10.5px; font-weight: 800; padding: 3px 10px; border-radius: 99px;
    letter-spacing: 0.3px; border: 1px solid #eab308;
}
.kpi-top-grid {
    display: grid; grid-template-columns: repeat(5, minmax(140px, 1fr)); gap: 10px; margin-bottom: 14px;
}
@media (max-width: 1120px) { .kpi-top-grid { grid-template-columns: repeat(2, 1fr); } }
.kpi-stat {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-left: 4px solid #0284c7; border-radius: 10px; padding: 11px 14px;
}
.kpi-stat .kl { font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
.kpi-stat .kv { font-size: 22px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.2; margin-top: 2px; }
.kpi-stat .ks { font-size: 10.5px; color: var(--erp-text-muted); }

/* Simple Data vs KPI View (Slide 2) */
.kpi-cmp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
@media (max-width: 900px) { .kpi-cmp-grid { grid-template-columns: 1fr; } }
.kpi-cmp-card {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 10px; overflow: hidden;
}
.kpi-cmp-hdr {
    padding: 7px 12px; font-size: 12px; font-weight: 800; color: #fff;
    display: flex; justify-content: space-between; align-items: center;
}
.kpi-cmp-body { padding: 10px 14px; font-size: 12.5px; line-height: 1.85; }

/* Charts */
.kpi-chart-grid { display: grid; grid-template-columns: 1.15fr 1fr; gap: 12px; margin-bottom: 14px; }
@media (max-width: 1050px) { .kpi-chart-grid { grid-template-columns: 1fr; } }
.kpi-card {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;
}
.kpi-card-title {
    font-size: 12.5px; font-weight: 800; color: var(--erp-text-strong);
    margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid var(--erp-border);
    display: flex; justify-content: space-between; align-items: center;
}

/* 6 Dept Cards (Slide 3) */
.kpi-dept-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 14px; }
@media (max-width: 1120px) { .kpi-dept-grid { grid-template-columns: 1fr; } }
.kpi-dept-card {
    background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
    border-radius: 10px; overflow: hidden;
}
.kpi-dept-hdr {
    display: flex; justify-content: space-between; align-items: center;
    padding: 8px 13px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border-strong);
}
.kpi-grade {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 24px; height: 22px; padding: 0 7px; border-radius: 5px;
    font-size: 11px; font-weight: 900; color: #fff;
}
.kpi-g-a { background: #16a34a; }
.kpi-g-b { background: #0284c7; }
.kpi-g-c { background: #d97706; }
.kpi-g-d { background: #dc2626; }
.kpi-prog { height: 6px; border-radius: 99px; background: var(--erp-surface-2); overflow: hidden; margin-top: 3px; border: 1px solid var(--erp-border); }
.kpi-prog > div { height: 100%; border-radius: 99px; }
.kpi-edit-btn {
    border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong);
    border-radius: 4px; padding: 2px 7px; font-size: 10.5px; font-weight: 700; cursor: pointer;
}
.kpi-edit-btn:hover { border-color: #e37209; color: #e37209; }
</style>

<div class="main-content kpi-wrap">
    <!-- Hero Header -->
    <div class="kpi-hero">
        <div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <h3 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">📊 Executive KPI Dashboard &amp; Dept Scorecard</h3>
                <span class="kpi-tag-pill">Measure → Review → Improve</span>
                <span class="kpi-tag-pill" style="background:#fee2e2;color:#991b1b;border-color:#fca5a5;">No KPI = No Control</span>
            </div>
            <div style="font-size:12px; color:var(--erp-text-muted); margin-top:3px;">
                <?php echo htmlspecialchars($company['full_name'] ?? ($company['name'] ?? 'Metalcore Industries')); ?> — Target vs Actual, Department Accountability, Monthly Trend, Grading (A/B/C/D) &amp; Action Plan Tracking
            </div>
        </div>
        <div style="display:flex;gap:7px;align-items:center;flex-wrap:wrap;">
            <input type="month" id="kpiMonth" class="form-control form-control-sm" value="<?php echo htmlspecialchars($month); ?>" style="width:145px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Kpi/dashboard?month=' + encodeURIComponent($('#kpiMonth').val()))">Apply</button>
            <button type="button" class="btn btn-sm btn-success" onclick="showPage('Kpi/coq?month=' + encodeURIComponent($('#kpiMonth').val()))">💰 COQ &amp; Cost of Prod</button>
            <a href="<?php echo base_url('index.php/Kpi/print_report?month=' . urlencode($month)); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-dark">🖨 Print A4 Scorecard</a>
        </div>
    </div>

    <!-- Top Summary KPIs -->
    <div class="kpi-top-grid">
        <div class="kpi-stat" style="border-left-color:<?php echo $pg['color']; ?>;">
            <div class="kl">Plant Overall Score</div>
            <div class="kv" style="display:flex;align-items:center;gap:8px;">
                <span style="color:<?php echo $pg['color']; ?>;"><?php echo number_format(floatval($k['plant_score'] ?? 0), 1); ?>%</span>
                <span class="kpi-grade <?php echo $pg['cls']; ?>"><?php echo $pg['grade']; ?></span>
            </div>
            <div class="ks"><?php echo htmlspecialchars($pg['label']); ?> • <?php echo date('M Y', strtotime($month . '-01')); ?></div>
        </div>
        <div class="kpi-stat" style="border-left-color:#16a34a;">
            <div class="kl">On-Target KPIs (Grade A)</div>
            <div class="kv" style="color:#16a34a;"><?php echo intval($k['on_target'] ?? 0); ?> <small style="font-size:12px;color:var(--erp-text-muted);">/ <?php echo intval($k['total_kpis'] ?? 18); ?></small></div>
            <div class="ks">Achievement ≥ 95%</div>
        </div>
        <div class="kpi-stat" style="border-left-color:#dc2626;">
            <div class="kl">Weak Areas (Needs Focus)</div>
            <div class="kv" style="color:<?php echo intval($k['weak_count'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo intval($k['weak_count'] ?? 0); ?></div>
            <div class="ks">Grade C/D (&lt;80% ach.)</div>
        </div>
        <div class="kpi-stat" style="border-left-color:#d97706;">
            <div class="kl">Open Action Plans</div>
            <div class="kv" style="color:#d97706;"><?php echo intval($k['open_actions'] ?? 0); ?></div>
            <div class="ks">Active follow-up items</div>
        </div>
        <div class="kpi-stat" style="border-left-color:#7c3aed;">
            <div class="kl">Departments Tracked</div>
            <div class="kv"><?php echo count($depts); ?></div>
            <div class="ks">18 Core Factory KPIs</div>
        </div>
    </div>

    <!-- Simple Data vs KPI View Comparison (Reference Slide 2) -->
    <div class="kpi-cmp-grid">
        <div class="kpi-cmp-card">
            <div class="kpi-cmp-hdr" style="background:#334155;">
                <span>📄 Simple Data (Raw Numbers)</span>
                <span style="font-size:10px;opacity:0.85;">Without Context</span>
            </div>
            <div class="kpi-cmp-body">
                <div>&#10148; Production Output = <strong><?php echo number_format(floatval($cmp['prod_actual_kg'] ?? 0), 1); ?> Kg</strong></div>
                <div>&#10148; Scrap / Rejection = <strong><?php echo number_format(floatval($cmp['scrap_kg'] ?? 0), 1); ?> Kg</strong> (<?php echo intval($cmp['qc_rej_cnt'] ?? 0); ?> QC fails)</div>
                <div>&#10148; Breakdown Count = <strong><?php echo intval($cmp['bd_cnt'] ?? 0); ?> times</strong></div>
                <div>&#10148; Late Dispatch = <strong><?php echo intval($cmp['late_cases'] ?? 0); ?> cases</strong></div>
            </div>
        </div>
        <div class="kpi-cmp-card">
            <div class="kpi-cmp-hdr" style="background:#0f172a;border-bottom:2px solid #e37209;">
                <span>🎯 KPI View (Actionable Control)</span>
                <span style="font-size:10px;color:#fef08a;">Target vs Actual</span>
            </div>
            <div class="kpi-cmp-body">
                <div>&#10148; Target <strong><?php echo number_format(floatval($cmp['plan_target_kg'] ?? 0), 0); ?></strong> vs Actual <strong><?php echo number_format(floatval($cmp['prod_actual_kg'] ?? 0), 0); ?> Kg</strong> = <strong style="color:#0284c7;"><?php echo number_format(floatval($cmp['plan_ach_pct'] ?? 0), 1); ?>%</strong></div>
                <div>&#10148; Rejection <strong><?php echo number_format(floatval($cmp['rej_pct'] ?? 0), 2); ?>%</strong> vs Limit <strong>≤ <?php echo number_format(floatval($cmp['rej_limit'] ?? 3), 1); ?>%</strong></div>
                <div>&#10148; Breakdown <strong><?php echo floatval($cmp['bd_hrs'] ?? 0); ?> hrs</strong> &bull; MTTR <strong><?php echo floatval($cmp['mttr_hrs'] ?? 0); ?>h</strong> &bull; MTBF <strong><?php echo floatval($cmp['mtbf_hrs'] ?? 0); ?>h</strong></div>
                <div>&#10148; On-Time Delivery (OTD) = <strong style="color:#16a34a;"><?php echo number_format(floatval($cmp['otd_pct'] ?? 100), 1); ?>%</strong></div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="kpi-chart-grid">
        <div class="kpi-card" style="margin-bottom:0;">
            <div class="kpi-card-title">
                <span>🏢 Department-Wise KPI Achievement Score (%)</span>
                <span style="font-size:10.5px;color:var(--erp-text-muted);">A ≥95% | B ≥80% | C ≥65% | D &lt;65%</span>
            </div>
            <div id="kpiDeptChart" style="height:245px;"></div>
        </div>
        <div class="kpi-card" style="margin-bottom:0;">
            <div class="kpi-card-title">
                <span>📈 6-Month Production (Kg) &amp; Rejection (%) Trend</span>
                <span style="font-size:10.5px;color:var(--erp-text-muted);">Live Trend</span>
            </div>
            <div id="kpiTrendChart" style="height:245px;"></div>
        </div>
    </div>

    <!-- 6 Department-Wise KPI Cards (Reference Slide 3) -->
    <div style="font-size:13px;font-weight:800;color:var(--erp-text-strong);margin:14px 0 8px;">🏢 Department-Wise KPI Scorecard (Click ✏ to Edit Target &amp; Action Plan)</div>
    <div class="kpi-dept-grid">
        <?php foreach ($depts as $d):
            $dm = $dept_meta[$d['name']] ?? array('icon' => '📌', 'color' => '#475569');
            $dg = $d['grade'];
        ?>
        <div class="kpi-dept-card" style="border-top:4px solid <?php echo $dm['color']; ?>;">
            <div class="kpi-dept-hdr">
                <div style="font-size:13px;font-weight:800;color:var(--erp-text-strong);">
                    <?php echo $dm['icon'] . ' ' . htmlspecialchars($d['name']); ?>
                </div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <strong style="font-size:13px;color:<?php echo $dg['color']; ?>;"><?php echo number_format($d['score'], 1); ?>%</strong>
                    <span class="kpi-grade <?php echo $dg['cls']; ?>"><?php echo $dg['grade']; ?></span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                    <thead style="background:var(--erp-surface-2);">
                        <tr>
                            <th>KPI Metric</th>
                            <th class="text-right" style="width:72px;">Target</th>
                            <th class="text-right" style="width:72px;">Actual</th>
                            <th class="text-center" style="width:86px;">Score</th>
                            <th class="text-center" style="width:48px;">Grd</th>
                            <th class="text-center" style="width:42px;">Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($d['items'] as $it):
                        $sym = ($it['direction'] === 'lower') ? '≤' : '≥';
                    ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($it['kpi_name']); ?></strong>
                                <div style="font-size:9.8px;color:var(--erp-text-muted);"><?php echo htmlspecialchars($it['kpi_code'] . ' • ' . ($it['owner_name'] ?: 'Owner')); ?></div>
                            </td>
                            <td class="text-right"><?php echo $sym . ' ' . number_format($it['target_val'], 1); ?> <small><?php echo htmlspecialchars($it['unit']); ?></small></td>
                            <td class="text-right"><strong><?php echo number_format($it['actual_val'], 1); ?></strong> <small><?php echo htmlspecialchars($it['unit']); ?></small></td>
                            <td class="text-center">
                                <strong style="color:<?php echo $it['grade_color']; ?>;"><?php echo number_format($it['ach_pct'], 0); ?>%</strong>
                                <div class="kpi-prog"><div style="width:<?php echo min(100, $it['ach_pct']); ?>%;background:<?php echo $it['grade_color']; ?>;"></div></div>
                            </td>
                            <td class="text-center"><span class="kpi-grade <?php echo $it['grade_cls']; ?>"><?php echo $it['grade']; ?></span></td>
                            <td class="text-center">
                                <button type="button" class="kpi-edit-btn" onclick='kpiOpenEdit(<?php echo json_encode($it); ?>)'>✏</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Weak Areas & Action Plan Follow-Up -->
    <!-- Quality Rejection PPM (Parts Per Million) Tracker -->
    <?php $ppm = $dash['ppm'] ?? array(); ?>
    <div class="kpi-card">
        <div class="kpi-card-title">
            <span>🎯 Quality Rejection PPM (Parts Per Million — Internal • Customer • Supplier)</span>
            <a href="javascript:void(0)" onclick="showPage('Redbin/index')" style="font-size:11px;font-weight:700;color:#e37209;text-decoration:none;">Open Red Bin Analysis &rarr;</a>
        </div>
        <div class="row" style="row-gap:10px;">
            <div class="col-md-4">
                <?php $ip = intval($ppm['internal_ppm'] ?? 0); $it = intval($ppm['internal_target'] ?? 25000); $ic = ($ip <= $it) ? '#16a34a' : '#dc2626'; ?>
                <div onclick="kpiOpenPpm('internal')" title="Click to view Part / Item-Wise Internal PPM" style="cursor:pointer;border:1px solid var(--erp-border);border-left:4px solid <?php echo $ic; ?>;border-radius:10px;padding:11px 14px;background:var(--erp-surface-2);">
                    <div style="display:flex;justify-content:space-between;align-items:center;"><span style="font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--erp-text-muted);">Internal Rejection PPM</span><span style="font-size:10px;color:#e37209;font-weight:700;">Item-Wise &#8599;</span></div>
                    <div style="font-size:22px;font-weight:900;color:<?php echo $ic; ?>;margin:3px 0;"><?php echo ind_num($ip); ?> <span style="font-size:11px;font-weight:700;">PPM</span></div>
                    <div style="font-size:11px;color:var(--erp-text-muted);">Target: &le; <?php echo ind_num($it); ?> PPM &bull; Rej/Scrap: <?php echo ind_num($ppm['int_rej_kg'] ?? 0, 1); ?> / <?php echo ind_num($ppm['int_tot_kg'] ?? 0, 1); ?> Kg</div>
                </div>
            </div>
            <div class="col-md-4">
                <?php $cp = intval($ppm['customer_ppm'] ?? 0); $ct = intval($ppm['customer_target'] ?? 500); $cc = ($cp <= $ct) ? '#16a34a' : '#dc2626'; ?>
                <div onclick="kpiOpenPpm('customer')" title="Click to view Part / Item-Wise Customer PPM" style="cursor:pointer;border:1px solid var(--erp-border);border-left:4px solid <?php echo $cc; ?>;border-radius:10px;padding:11px 14px;background:var(--erp-surface-2);">
                    <div style="display:flex;justify-content:space-between;align-items:center;"><span style="font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--erp-text-muted);">Customer Rejection PPM</span><span style="font-size:10px;color:#e37209;font-weight:700;">Item-Wise &#8599;</span></div>
                    <div style="font-size:22px;font-weight:900;color:<?php echo $cc; ?>;margin:3px 0;"><?php echo ind_num($cp); ?> <span style="font-size:11px;font-weight:700;">PPM</span></div>
                    <div style="font-size:11px;color:var(--erp-text-muted);">Target: &le; <?php echo ind_num($ct); ?> PPM &bull; Return: <?php echo ind_num($ppm['cust_ret_kg'] ?? 0, 1); ?> / <?php echo ind_num($ppm['cust_disp_kg'] ?? 0, 1); ?> Kg</div>
                </div>
            </div>
            <div class="col-md-4">
                <?php $sp = intval($ppm['supplier_ppm'] ?? 0); $st = intval($ppm['supplier_target'] ?? 5000); $sc = ($sp <= $st) ? '#16a34a' : '#dc2626'; ?>
                <div onclick="kpiOpenPpm('supplier')" title="Click to view RM Item-Wise Supplier PPM" style="cursor:pointer;border:1px solid var(--erp-border);border-left:4px solid <?php echo $sc; ?>;border-radius:10px;padding:11px 14px;background:var(--erp-surface-2);">
                    <div style="display:flex;justify-content:space-between;align-items:center;"><span style="font-size:10.5px;font-weight:700;text-transform:uppercase;color:var(--erp-text-muted);">Supplier Incoming RM PPM</span><span style="font-size:10px;color:#e37209;font-weight:700;">Item-Wise &#8599;</span></div>
                    <div style="font-size:22px;font-weight:900;color:<?php echo $sc; ?>;margin:3px 0;"><?php echo ind_num($sp); ?> <span style="font-size:11px;font-weight:700;">PPM</span></div>
                    <div style="font-size:11px;color:var(--erp-text-muted);">Target: &le; <?php echo ind_num($st); ?> PPM &bull; RM Rej: <?php echo ind_num($ppm['sup_rej_kg'] ?? 0, 1); ?> / <?php echo ind_num($ppm['sup_rec_kg'] ?? 0, 1); ?> Kg</div>
                </div>
            </div>
        </div>
        <div id="kpiPpmTrendChart" style="min-height:220px;margin-top:10px;"></div>
    </div>

    <div class="kpi-card">
        <div class="kpi-card-title">
            <span>🚨 Weak Areas &amp; Action Plan Follow-Up (Grade C / D — Target vs Actual Gap)</span>
            <span style="font-size:10.5px;color:var(--erp-text-muted);"><?php echo count($weak); ?> Item(s) Below 80%</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:11.8px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr>
                        <th>Code</th>
                        <th>Department</th>
                        <th>KPI Name</th>
                        <th class="text-right">Target / Actual</th>
                        <th class="text-center">Ach. / Grade</th>
                        <th>Owner</th>
                        <th>Action Plan</th>
                        <th class="text-center">Due Date</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($weak)): ?>
                    <tr><td colspan="10" class="text-center" style="padding:16px;color:#16a34a;font-weight:700;">✅ All KPIs are performing at Grade A/B (≥80%). Great job!</td></tr>
                <?php else: foreach ($weak as $w): ?>
                    <tr>
                        <td><code><?php echo htmlspecialchars($w['kpi_code']); ?></code></td>
                        <td><strong><?php echo htmlspecialchars($w['dept']); ?></strong></td>
                        <td><?php echo htmlspecialchars($w['kpi_name']); ?></td>
                        <td class="text-right"><?php echo number_format($w['target_val'], 1); ?> / <strong><?php echo number_format($w['actual_val'], 1); ?></strong> <?php echo htmlspecialchars($w['unit']); ?></td>
                        <td class="text-center"><span class="kpi-grade <?php echo $w['grade_cls']; ?>"><?php echo number_format($w['ach_pct'], 0); ?>% (<?php echo $w['grade']; ?>)</span></td>
                        <td><?php echo htmlspecialchars($w['owner_name'] ?: '-'); ?></td>
                        <td><?php echo !empty($w['action_plan']) ? htmlspecialchars($w['action_plan']) : '<span class="text-muted">Click Edit to add action plan</span>'; ?></td>
                        <td class="text-center"><?php echo !empty($w['due_date']) ? date('d-m-Y', strtotime($w['due_date'])) : '-'; ?></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($w['action_status']); ?></strong></td>
                        <td class="text-center"><button type="button" class="kpi-edit-btn" onclick='kpiOpenEdit(<?php echo json_encode($w); ?>)'>✏ Action</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Part / Item-Wise PPM Breakdown Modal -->
<div class="modal fade" id="kpiPpmModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised, var(--erp-surface));color:var(--erp-text);">
      <div class="modal-header">
        <h5 class="modal-title" id="kpiPpmTitle" style="font-weight:800;font-size:15px;">Part / Item-Wise PPM Breakdown</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="kpiPpmBody" style="max-height:65vh;overflow-y:auto;">
        <div class="text-center py-4 text-muted">Loading...</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Edit KPI Target & Action Plan Modal -->
<div class="modal fade" id="kpiEditModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised);color:var(--erp-text);">
      <form onsubmit="return kpiSaveTarget(event);">
        <div class="modal-header">
          <h5 class="modal-title" style="font-weight:800;font-size:15px;">✏ Update KPI Target &amp; Action Plan</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" id="ke_code" name="kpi_code">
          <div style="font-weight:800;margin-bottom:10px;color:#0284c7;" id="ke_title"></div>
          <div class="form-row">
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Target Value</label>
              <input type="number" step="0.01" class="form-control form-control-sm" id="ke_target" name="target_val" required>
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Responsible Owner</label>
              <input type="text" class="form-control form-control-sm" id="ke_owner" name="owner_name">
            </div>
          </div>
          <div class="form-group mb-2">
            <label style="font-size:11px;font-weight:700;">Corrective Action Plan</label>
            <textarea class="form-control form-control-sm" id="ke_action" name="action_plan" rows="3" placeholder="e.g. Shift idle machine, train operator, reduce changeover time..."></textarea>
          </div>
          <div class="form-row">
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Target Due Date</label>
              <input type="date" class="form-control form-control-sm" id="ke_due" name="due_date">
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Status</label>
              <select class="form-control form-control-sm" id="ke_status" name="action_status">
                <option>Open</option><option>In Progress</option><option>Closed</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">💾 Save KPI</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function kpiOpenEdit(it) {
    $('#ke_code').val(it.kpi_code);
    $('#ke_title').text(it.kpi_code + ' — ' + it.kpi_name + ' (' + it.dept + ')');
    $('#ke_target').val(it.target_val);
    $('#ke_owner').val(it.owner_name || '');
    $('#ke_action').val(it.action_plan || '');
    $('#ke_due').val(it.due_date || '');
    $('#ke_status').val(it.action_status || 'Open');
    $('#kpiEditModal').modal('show');
}
function kpiSaveTarget(e) {
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Kpi/save_target'); ?>', $(e.target).serialize(), function(r) {
        if (r && r.status === 'success') {
            $('#kpiEditModal').modal('hide');
            setTimeoutfunction kpiOpenPpm(type) {
    var m = $('#kpi_month').val() || '<?php echo htmlspecialchars($dash['month'] ?? date('Y-m')); ?>';
    $('#kpiPpmTitle').text('Loading Part / Item-Wise PPM...');
    $('#kpiPpmBody').html('<div class="text-center py-4 text-muted">Loading item-wise PPM data...</div>');
    $('#kpiPpmModal').modal('show');
    $.getJSON('<?php echo base_url("index.php/Kpi/ppm_breakdown"); ?>?type=' + encodeURIComponent(type) + '&month=' + encodeURIComponent(m), function(res) {
        if (!res || !res.ok) {
            $('#kpiPpmBody').html('<div class="text-danger text-center py-3">Could not load PPM breakdown.</div>');
            return;
        }
        $('#kpiPpmTitle').text(res.title + '  (Target ≤ ' + Number(res.target).toLocaleString('en-IN') + ' PPM)');
        var rows = res.rows || [];
        if (!rows.length) {
            $('#kpiPpmBody').html('<div class="text-center py-4 text-muted">No item transactions found for this month.</div>');
            return;
        }
        var html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">'
                 + '<thead style="background:var(--erp-surface-2);"><tr>'
                 + '<th style="width:36px;">#</th><th>Part / Item</th>'
                 + '<th class="text-right">' + $('<div>').text(res.total_label).html() + '</th>'
                 + '<th class="text-right">' + $('<div>').text(res.rej_label).html() + '</th>'
                 + '<th class="text-right">Rej %</th><th class="text-right">PPM</th>'
                 + '</tr></thead><tbody>';
        for (var i = 0; i < rows.length; i++) {
            var r = rows[i];
            var over = (r.ppm > res.target);
            var clr = over ? '#dc2626' : '#16a34a';
            html += '<tr>'
                  + '<td>' + (i + 1) + '</td>'
                  + '<td><strong>' + $('<div>').text(r.item).html() + '</strong></td>'
                  + '<td class="text-right">' + Number(r.total_kg).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) + '</td>'
                  + '<td class="text-right" style="color:' + (r.rej_kg > 0 ? '#dc2626' : 'inherit') + ';font-weight:700;">' + Number(r.rej_kg).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) + '</td>'
                  + '<td class="text-right">' + Number(r.rej_pct).toFixed(2) + '%</td>'
                  + '<td class="text-right" style="font-weight:800;color:' + clr + ';">' + Number(r.ppm).toLocaleString('en-IN') + ' PPM</td>'
                  + '</tr>';
        }
        html += '</tbody></table></div>';
        $('#kpiPpmBody').html(html);
    }).fail(function() {
        $('#kpiPpmBody').html('<div class="text-danger text-center py-3">Network error while loading PPM breakdown.</div>');
    });
}

(function() { showPage('Kpi/dashboard?month=' + encodeURIComponent($('#kpiMonth').val())); }, 250);
        } else {
            alert((r && r.message) || 'Save failed');
        }
    }, 'json');
    return false;
}
(function initKpiCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var depts = <?php echo json_encode(array_map(function($d){ return array('name' => $d['name'], 'score' => $d['score'], 'color' => $d['grade']['color']); }, $depts)); ?>;
    var trend = <?php echo json_encode($trend); ?>;

    var el1 = document.querySelector('#kpiDeptChart');
    if (el1 && depts.length) {
        new ApexCharts(el1, {
            chart: { type: 'bar', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [{ name: 'Score %', data: depts.map(function(d){ return d.score; }) }],
            colors: depts.map(function(d){ return d.color; }),
            plotOptions: { bar: { distributed: true, borderRadius: 5, columnWidth: '52%' } },
            dataLabels: { enabled: true, formatter: function(v){ return v + '%'; }, style: { fontSize: '10.5px' } },
            legend: { show: false },
            xaxis: { categories: depts.map(function(d){ return d.name; }), labels: { style: { fontSize: '10.5px' } } },
            yaxis: { max: 100, min: 0 }
        }).render();
    }

    var el2 = document.querySelector('#kpiTrendChart');
    if (el2 && trend.length) {
        new ApexCharts(el2, {
            chart: { type: 'line', height: 245, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Output (Kg)', type: 'column', data: trend.map(function(t){ return t.kg; }) },
                { name: 'Rejection (%)', type: 'line', data: trend.map(function(t){ return t.rej_pct; }) }
            ],
            colors: ['#0284c7', '#dc2626'],
            stroke: { width: [0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '48%' } },
            xaxis: { categories: trend.map(function(t){ return t.label; }) },
            yaxis: [
                { title: { text: 'Kg' }, min: 0 },
                { opposite: true, title: { text: 'Rej %' }, min: 0 }
            ],
            legend: { position: 'top' }
        }).render();
    }

    var elPpm = document.querySelector('#kpiPpmTrendChart');
    var ppmTrend = <?php echo json_encode($dash['ppm']['trend'] ?? array()); ?>;
    if (elPpm && ppmTrend.length) {
        new ApexCharts(elPpm, {
            chart: { type: 'line', height: 220, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Internal PPM', data: ppmTrend.map(function(r){ return r.internal_ppm; }) },
                { name: 'Customer PPM', data: ppmTrend.map(function(r){ return r.customer_ppm; }) },
                { name: 'Supplier PPM', data: ppmTrend.map(function(r){ return r.supplier_ppm; }) }
            ],
            colors: ['#e37209', '#dc2626', '#8b5cf6'],
            stroke: { width: [3, 3, 2.5], curve: 'smooth' },
            markers: { size: 4 },
            xaxis: { categories: ppmTrend.map(function(r){ return r.label; }) },
            yaxis: { title: { text: 'PPM' }, min: 0 },
            legend: { position: 'top' }
        }).render();
    }
})();
</script>
