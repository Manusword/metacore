<?php
$mc = $machine;
$k = $kpi;
$events = $timeline;

if (!function_exists('mht_fmt_min')) {
    function mht_fmt_min($m) {
        $m = intval($m);
        if ($m <= 0) return '0m';
        $h = floor($m / 60);
        $rm = $m % 60;
        return ($h > 0 ? ($h . 'h ') : '') . $rm . 'm';
    }
}
?>

<style>
    .mht-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mht-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(115px, 1fr)); gap: 8px; margin-bottom: 14px; }
    @media (max-width: 850px) { .mht-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .mht-kpi {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px; padding: 9px 11px;
    }
    .mht-kpi-l { font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
    .mht-kpi-v { font-size: 16px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }

    .mht-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .mht-tab {
        padding: 4px 12px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .mht-tab.active { background: #e37209; border-color: #e37209; color: #ffffff; }

    .mht-timeline { position: relative; padding-left: 22px; max-height: 520px; overflow-y: auto; padding-right: 4px; }
    .mht-timeline::before {
        content: ''; position: absolute; left: 7px; top: 6px; bottom: 6px; width: 2px; background: var(--erp-border-strong);
    }
    .mht-item {
        position: relative; background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-left: 4px solid #38bdf8; border-radius: 8px; padding: 11px 13px; margin-bottom: 11px;
    }
    .mht-item.bd-open { border-left-color: #ef4444; }
    .mht-item.bd-done { border-left-color: #f59e0b; }
    .mht-item.prod { border-left-color: #22c55e; }
    .mht-dot {
        position: absolute; left: -21px; top: 14px; width: 12px; height: 12px; border-radius: 999px;
        border: 2px solid var(--erp-surface); background: #38bdf8;
    }
    .mht-item.bd-open .mht-dot { background: #ef4444; }
    .mht-item.bd-done .mht-dot { background: #f59e0b; }
    .mht-item.prod .mht-dot { background: #22c55e; }

    .mht-chip {
        display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700;
    }
    .mht-chip.red { background: var(--erp-red-soft); color: var(--erp-red); }
    .mht-chip.amber { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .mht-chip.green { background: var(--erp-green-soft); color: var(--erp-green); }
    .mht-chip.cyan { background: var(--erp-cyan-soft); color: var(--erp-cyan); }

    .mht-post-box {
        margin-top: 8px; padding: 8px 10px; border-radius: 6px;
        background: var(--erp-surface); border: 1px dashed var(--erp-border-strong); font-size: 11px;
    }
</style>

<div class="mht-head">
    <div>
        <div style="font-size:17px; font-weight:800; color:var(--erp-text-strong); display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <span><?php echo htmlspecialchars($mc['name']); ?></span>
            <span class="mht-chip cyan"><?php echo htmlspecialchars($mc['process_stage'] ?: $mc['type']); ?></span>
            <?php if ($k['open_breakdowns'] > 0) { ?>
                <span class="mht-chip red">UNDER BREAKDOWN (<?php echo $k['open_breakdowns']; ?> Open)</span>
            <?php } else { ?>
                <span class="mht-chip green"><?php echo htmlspecialchars($mc['status'] ?: 'Working'); ?></span>
            <?php } ?>
        </div>
        <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">
            <?php echo htmlspecialchars(($mc['dname'] ?: '') . ($mc['supported_constructions'] ? ' • Constructions: ' . $mc['supported_constructions'] : '') . ($mc['material_supported'] ? ' • ' . $mc['material_supported'] : '')); ?>
        </div>
    </div>
    <div class="d-flex align-items-center" style="gap:6px;">
        <a class="mc-act-btn primary" style="padding:5px 11px; font-size:11.5px;" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/0/' . intval($mc['mc_id']); ?>">+ Report Breakdown</a>
        <button type="button" class="mc-act-btn" style="padding:5px 10px; font-size:12px;" onclick="closeMcHistoryModal();">&times; Close</button>
    </div>
</div>

<!-- Machine Lifecycle KPI Strip -->
<div class="mht-kpi-grid">
    <div class="mht-kpi">
        <div class="mht-kpi-l">Total Breakdowns</div>
        <div class="mht-kpi-v" style="color:<?php echo ($k['open_breakdowns'] > 0) ? 'var(--erp-red)' : 'var(--erp-text-strong)'; ?>;">
            <?php echo $k['total_breakdowns']; ?>
            <?php if ($k['open_breakdowns'] > 0) echo '<span style="font-size:11px; color:var(--erp-red);"> (' . $k['open_breakdowns'] . ' open)</span>'; ?>
        </div>
    </div>
    <div class="mht-kpi">
        <div class="mht-kpi-l">Total Downtime</div>
        <div class="mht-kpi-v" style="color:var(--erp-amber);"><?php echo round($k['total_downtime_min'] / 60, 1); ?> Hrs</div>
    </div>
    <div class="mht-kpi">
        <div class="mht-kpi-l">Spare &amp; Maint Cost</div>
        <div class="mht-kpi-v" style="color:var(--erp-cyan);">₹<?php echo number_format($k['total_cost'], 0); ?></div>
    </div>
    <div class="mht-kpi">
        <div class="mht-kpi-l">Production Output</div>
        <div class="mht-kpi-v" style="color:var(--erp-green);"><?php echo number_format($k['total_prod_kg'], 1); ?> Kg</div>
    </div>
    <div class="mht-kpi">
        <div class="mht-kpi-l">Avg Eff &amp; QC</div>
        <div class="mht-kpi-v">
            <?php echo number_format($k['avg_eff'], 1); ?>%
            <span style="font-size:10.5px; color:var(--erp-text-muted); font-weight:600;">
                <?php echo ($k['qc_total'] > 0) ? (' | QC ' . $k['qc_pass'] . '/' . $k['qc_total']) : ' | QC Ready'; ?>
            </span>
        </div>
    </div>
</div>

<!-- Filter Tabs -->
<div class="mht-tabs">
    <button type="button" class="mht-tab active" onclick="filterMhtEvents('all', this);">All Timeline (<?php echo count($events); ?>)</button>
    <button type="button" class="mht-tab" onclick="filterMhtEvents('breakdown', this);">Breakdowns &amp; Parts (<?php echo $k['total_breakdowns']; ?>)</button>
    <button type="button" class="mht-tab" onclick="filterMhtEvents('production', this);">Production &amp; QC Runs (<?php echo $k['prod_runs']; ?>)</button>
</div>

<!-- Chronological Timeline -->
<div class="mht-timeline" id="mht_timeline_list">
    <?php if (empty($events)) { ?>
        <div class="text-center p-4" style="color:var(--erp-text-muted);">
            No breakdown or production history recorded on <b><?php echo htmlspecialchars($mc['name']); ?></b> yet.
        </div>
    <?php } else { foreach ($events as $ev) {
        if ($ev['event_type'] === 'breakdown') {
            $b = $ev['data'];
            $is_open = $ev['is_open'];
            $parts = $ev['parts'];
            $post_runs = $ev['post_runs'];
            $bd_d = (!empty($b['break_down_date']) && $b['break_down_date'] !== '0000-00-00') ? date('d M Y', strtotime($b['break_down_date'])) : date('d M Y', strtotime($b['entry_date']));
            $bd_t = (!empty($b['break_down_time']) && $b['break_down_time'] !== '00:00:00') ? date('h:i A', strtotime($b['break_down_time'])) : '';
            $cp_d = (!empty($b['comp_date']) && $b['comp_date'] !== '0000-00-00') ? date('d M Y', strtotime($b['comp_date'])) : '';
            $cp_t = (!empty($b['comp_time']) && $b['comp_time'] !== '00:00:00') ? date('h:i A', strtotime($b['comp_time'])) : '';
    ?>
        <div class="mht-item <?php echo $is_open ? 'bd-open' : 'bd-done'; ?>" data-ev-type="breakdown">
            <span class="mht-dot"></span>
            <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:6px;">
                <div>
                    <span class="mht-chip <?php echo $is_open ? 'red' : 'amber'; ?>">
                        <?php echo $is_open ? ('OPEN BREAKDOWN: ' . htmlspecialchars($b['active'])) : 'REPAIRED / RESOLVED'; ?>
                    </span>
                    <span class="mht-chip cyan" style="margin-left:4px;"><?php echo htmlspecialchars($b['type2'] ?: 'MBD'); ?></span>
                    <strong style="color:var(--erp-text-strong); font-size:13px; margin-left:6px;"><?php echo htmlspecialchars($b['problem']); ?></strong>
                </div>
                <div style="font-size:11px; text-align:right;">
                    <b style="color:var(--erp-text-strong);"><?php echo $bd_d . ($bd_t ? ' • ' . $bd_t : ''); ?></b>
                    <div style="color:<?php echo $is_open ? 'var(--erp-red)' : 'var(--erp-amber)'; ?>; font-weight:700;">
                        Downtime: <?php echo mht_fmt_min($ev['downtime_min']); ?>
                        <?php if (!$is_open && $cp_d !== '') echo ' (Fixed: ' . $cp_d . ($cp_t ? ' ' . $cp_t : '') . ')'; ?>
                    </div>
                </div>
            </div>

            <div class="row mt-2" style="font-size:11.5px;">
                <div class="col-md-4"><span style="color:var(--erp-text-muted);">Root Cause:</span> <b><?php echo htmlspecialchars($b['root_cause'] ?: '-'); ?></b></div>
                <div class="col-md-4"><span style="color:var(--erp-text-muted);">Action Taken:</span> <b><?php echo htmlspecialchars($b['action_taken'] ?: '-'); ?></b></div>
                <div class="col-md-4"><span style="color:var(--erp-text-muted);">Technician:</span> <b><?php echo htmlspecialchars($b['attend_name'] ?: ($b['attend_by'] ?: '-')); ?></b></div>
            </div>

            <!-- Spare Parts Replaced -->
            <?php if (!empty($parts) || !empty($b['part_change'])) { ?>
                <div class="mt-2" style="font-size:11.5px;">
                    <span style="color:var(--erp-accent-text); font-weight:700;">New Parts Replaced:</span>
                    <?php if (!empty($parts)) { foreach ($parts as $pt) { ?>
                        <span class="mht-chip cyan" style="margin:2px 4px 2px 0;">
                            <?php echo htmlspecialchars($pt['part_name'] . ($pt['part_spec'] ? ' (' . $pt['part_spec'] . ')' : '') . ' × ' . floatval($pt['qty']) . ' ' . $pt['unit'] . (floatval($pt['total_cost']) > 0 ? ' — ₹' . number_format($pt['total_cost'], 0) : '')); ?>
                        </span>
                    <?php } } else { ?>
                        <span><?php echo htmlspecialchars($b['part_change']); ?></span>
                    <?php } ?>
                </div>
            <?php } ?>

            <!-- Post-Repair Production & Quality Block -->
            <?php if (!$is_open) { ?>
                <div class="mht-post-box">
                    <div style="font-weight:700; color:var(--erp-green); margin-bottom:4px;">
                        Post-Repair Production &amp; Quality Performance
                        <?php if (!empty($b['qc_remarks'])) { ?>
                            <span style="color:var(--erp-cyan); font-weight:600; margin-left:8px;">Trial QC: <?php echo htmlspecialchars($b['qc_remarks']); ?></span>
                        <?php } ?>
                    </div>
                    <?php if (empty($post_runs)) { ?>
                        <div style="color:var(--erp-text-muted);">No production logged after this repair yet. (Quality records from QC module will auto-appear here once logged.)</div>
                    <?php } else { foreach ($post_runs as $pr) { ?>
                        <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px; padding:3px 0; border-bottom:1px solid var(--erp-border-soft);">
                            <span>
                                <b><?php echo date('d M', strtotime($pr['entry_date'])); ?> (Shift <?php echo htmlspecialchars($pr['shift']); ?>)</b>
                                &mdash; <?php echo htmlspecialchars($pr['spec_label'] ?: ($pr['construction'] . ' ' . $pr['material_grade'])); ?>
                                <?php if (!empty($pr['plan_code'])) echo ' [' . htmlspecialchars($pr['plan_code']) . ']'; ?>
                            </span>
                            <span>
                                <b style="color:var(--erp-green);"><?php echo number_format(floatval($pr['total_qty']), 1); ?> Kg</b>
                                (<?php echo number_format(floatval($pr['qty_in_meter']), 0); ?> m) &bull;
                                Eff: <b style="color:var(--erp-cyan);"><?php echo number_format(floatval($pr['eff_per']), 1); ?>%</b> &bull;
                                <?php if (intval($pr['qc_total']) > 0) { ?>
                                    <span style="color:<?php echo intval($pr['qc_fail']) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>; font-weight:700;">
                                        QC: <?php echo intval($pr['qc_pass']) . '/' . intval($pr['qc_total']); ?> Pass
                                    </span>
                                <?php } else { ?>
                                    <span style="color:var(--erp-text-muted);">QC: Pending</span>
                                <?php } ?>
                            </span>
                        </div>
                    <?php } } ?>
                </div>
            <?php } else { ?>
                <div class="mt-2 text-right">
                    <a class="mc-act-btn primary" style="padding:3px 10px; font-size:11px;" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . intval($b['maint_problem_id']); ?>">Update / Resolve Breakdown &rarr;</a>
                </div>
            <?php } ?>
        </div>
    <?php } else {
        $pr = $ev['data'];
    ?>
        <div class="mht-item prod" data-ev-type="production">
            <span class="mht-dot"></span>
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:6px;">
                <div>
                    <span class="mht-chip green">PRODUCTION RUN</span>
                    <strong style="color:var(--erp-text-strong); font-size:12.5px; margin-left:6px;">
                        <?php echo htmlspecialchars($pr['spec_label'] ?: ($pr['construction'] . ' ' . $pr['material_grade'])); ?>
                    </strong>
                    <?php if (!empty($pr['plan_code'])) { ?>
                        <span class="mht-chip cyan" style="margin-left:4px;"><?php echo htmlspecialchars($pr['plan_code']); ?></span>
                    <?php } ?>
                </div>
                <div style="font-size:11px; color:var(--erp-text-muted);">
                    <b><?php echo date('d M Y', strtotime($pr['entry_date'])); ?></b> &bull; Shift <?php echo htmlspecialchars($pr['shift']); ?> &bull; Op: <?php echo htmlspecialchars($pr['operator_name'] ?: '-'); ?>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center mt-2" style="gap:14px; font-size:11.5px;">
                <span>Output: <b style="color:var(--erp-green);"><?php echo number_format(floatval($pr['total_qty']), 2); ?> Kg</b> (<?php echo number_format(floatval($pr['qty_in_meter']), 0); ?> m)</span>
                <span>Efficiency: <b style="color:var(--erp-cyan);"><?php echo number_format(floatval($pr['eff_per']), 1); ?>%</b></span>
                <?php if (floatval($pr['scrap_qty']) > 0) { ?><span>Scrap: <b style="color:var(--erp-amber);"><?php echo number_format(floatval($pr['scrap_qty']), 2); ?> Kg</b></span><?php } ?>
                <span>
                    Quality (QC):
                    <?php if (intval($pr['qc_total']) > 0) { ?>
                        <b style="color:<?php echo intval($pr['qc_fail']) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                            <?php echo intval($pr['qc_pass']) . '/' . intval($pr['qc_total']); ?> Pass
                        </b>
                        <?php if (!empty($pr['qc_summary'])) echo ' <span style="color:var(--erp-text-muted);">(' . htmlspecialchars($pr['qc_summary']) . ')</span>'; ?>
                    <?php } else { ?>
                        <span style="color:var(--erp-text-muted);">Awaiting QC Entry</span>
                    <?php } ?>
                </span>
            </div>
        </div>
    <?php } } } ?>
</div>

<script>
    function filterMhtEvents(type, btn) {
        $('.mht-tab').removeClass('active');
        if (btn) $(btn).addClass('active');
        $('#mht_timeline_list .mht-item').each(function() {
            var et = $(this).attr('data-ev-type');
            $(this).toggle(type === 'all' || et === type);
        });
    }
</script>
