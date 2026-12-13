<?php
$mc = $machine;
$k = $kpi;
$events = $timeline;

if (!function_exists('mhp_fmt_min')) {
    function mhp_fmt_min($m) {
        $m = intval($m);
        if ($m <= 0) return '0m';
        $h = floor($m / 60);
        $rm = $m % 60;
        return ($h > 0 ? ($h . 'h ') : '') . $rm . 'm';
    }
}
?>

<style>
    .mhp-wrap { color: var(--erp-text); }
    .mhp-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .mhp-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .mhp-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
    .mhp-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .mhp-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .mhp-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .mhp-btn.primary:hover { background: #cf6506; }

    .mhp-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1100px) { .mhp-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .mhp-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 12px 14px; box-shadow: var(--erp-shadow);
    }
    .mhp-kpi.amber { border-left-color: #f59e0b; }
    .mhp-kpi.cyan { border-left-color: #38bdf8; }
    .mhp-kpi.green { border-left-color: #4ade80; }
    .mhp-kpi.purple { border-left-color: #c084fc; }
    .mhp-kpi-l { font-size: 10.5px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
    .mhp-kpi-v { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .mhp-kpi-s { font-size: 11px; color: var(--erp-text-muted); margin-top: 3px; }

    .mhp-toolbar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 10px 14px; margin-bottom: 16px;
    }
    .mhp-tab {
        padding: 5px 13px; border-radius: 999px; font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .mhp-tab.active { background: #e37209; border-color: #e37209; color: #ffffff; }

    .mhp-timeline { position: relative; padding-left: 26px; }
    .mhp-timeline::before {
        content: ''; position: absolute; left: 9px; top: 8px; bottom: 8px; width: 2px; background: var(--erp-border-strong);
    }
    .mhp-item {
        position: relative; background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-left: 4px solid #38bdf8; border-radius: 10px; padding: 14px 16px; margin-bottom: 14px;
        box-shadow: var(--erp-shadow);
    }
    .mhp-item.bd-open { border-left-color: #ef4444; }
    .mhp-item.bd-done { border-left-color: #f59e0b; }
    .mhp-item.prod { border-left-color: #22c55e; }
    .mhp-dot {
        position: absolute; left: -24px; top: 18px; width: 14px; height: 14px; border-radius: 999px;
        border: 3px solid var(--erp-bg); background: #38bdf8;
    }
    .mhp-item.bd-open .mhp-dot { background: #ef4444; }
    .mhp-item.bd-done .mhp-dot { background: #f59e0b; }
    .mhp-item.prod .mhp-dot { background: #22c55e; }

    .mhp-chip { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
    .mhp-chip.red { background: var(--erp-red-soft); color: var(--erp-red); }
    .mhp-chip.amber { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .mhp-chip.green { background: var(--erp-green-soft); color: var(--erp-green); }
    .mhp-chip.cyan { background: var(--erp-cyan-soft); color: var(--erp-cyan); }

    .mhp-post-box {
        margin-top: 10px; padding: 10px 12px; border-radius: 8px;
        background: var(--erp-surface-2); border: 1px dashed var(--erp-border-strong); font-size: 12px;
    }
</style>

<div class="main-content mhp-wrap">
    <!-- Top Page Header -->
    <div class="mhp-head">
        <div>
            <h1 class="mhp-title">
                <span><?php echo htmlspecialchars($mc['name']); ?> &mdash; Machine Lifecycle Timeline</span>
                <span class="mhp-chip cyan"><?php echo htmlspecialchars($mc['process_stage'] ?: $mc['type']); ?></span>
                <?php if ($k['open_breakdowns'] > 0) { ?>
                    <span class="mhp-chip red">UNDER BREAKDOWN (<?php echo $k['open_breakdowns']; ?> Open)</span>
                <?php } else { ?>
                    <span class="mhp-chip green"><?php echo htmlspecialchars($mc['status'] ?: 'Working'); ?></span>
                <?php } ?>
            </h1>
            <div class="mhp-sub">
                <?php echo htmlspecialchars(($mc['dname'] ?: '') . ($mc['supported_constructions'] ? ' • Constructions: ' . $mc['supported_constructions'] : '') . ($mc['material_supported'] ? ' • Material: ' . $mc['material_supported'] : '')); ?>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
            <select class="form-control" style="width:210px; height:34px; font-size:12px; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border-strong);"
                    onchange="if(this.value) showPage('Machine/history/' + this.value);">
                <?php if (!empty($all_machines)) { foreach ($all_machines as $am) { ?>
                    <option value="<?php echo intval($am['mc_id']); ?>" <?php if (intval($am['mc_id']) === intval($mc['mc_id'])) echo 'selected'; ?>>
                        <?php echo htmlspecialchars($am['name'] . ($am['status'] === 'Under Maintenance' ? ' [DOWN]' : '')); ?>
                    </option>
                <?php } } ?>
            </select>
            <a class="mhp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>">&larr; Back to Machine List</a>
            <a class="mhp-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/0/' . intval($mc['mc_id']); ?>">+ Report Breakdown</a>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="mhp-kpi-grid">
        <div class="mhp-kpi">
            <div class="mhp-kpi-l">Total Breakdowns</div>
            <div class="mhp-kpi-v" style="color:<?php echo ($k['open_breakdowns'] > 0) ? 'var(--erp-red)' : 'var(--erp-text-strong)'; ?>;">
                <?php echo $k['total_breakdowns']; ?>
            </div>
            <div class="mhp-kpi-s"><?php echo $k['open_breakdowns'] > 0 ? ($k['open_breakdowns'] . ' open right now') : 'All resolved ✓'; ?></div>
        </div>
        <div class="mhp-kpi amber">
            <div class="mhp-kpi-l">Total Downtime</div>
            <div class="mhp-kpi-v" style="color:var(--erp-amber);"><?php echo round($k['total_downtime_min'] / 60, 1); ?> Hrs</div>
            <div class="mhp-kpi-s"><?php echo number_format($k['total_downtime_min']); ?> total mins</div>
        </div>
        <div class="mhp-kpi cyan">
            <div class="mhp-kpi-l">Spare Parts &amp; Repair Cost</div>
            <div class="mhp-kpi-v" style="color:var(--erp-cyan);">₹<?php echo number_format($k['total_cost'], 2); ?></div>
            <div class="mhp-kpi-s">Parts: ₹<?php echo number_format($k['total_parts_cost'], 0); ?></div>
        </div>
        <div class="mhp-kpi green">
            <div class="mhp-kpi-l">Total Production Output</div>
            <div class="mhp-kpi-v" style="color:var(--erp-green);"><?php echo number_format($k['total_prod_kg'], 1); ?> Kg</div>
            <div class="mhp-kpi-s"><?php echo number_format($k['total_prod_mtr'], 0); ?> Mtrs (<?php echo $k['prod_runs']; ?> runs)</div>
        </div>
        <div class="mhp-kpi purple">
            <div class="mhp-kpi-l">Avg Efficiency &amp; Quality</div>
            <div class="mhp-kpi-v"><?php echo number_format($k['avg_eff'], 1); ?>%</div>
            <div class="mhp-kpi-s">
                <?php echo ($k['qc_total'] > 0) ? ('QC Pass: ' . $k['qc_pass'] . '/' . $k['qc_total'] . ' spools') : 'QC Module hook ready'; ?>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="mhp-toolbar">
        <div class="d-flex flex-wrap" style="gap:6px;">
            <button type="button" class="mhp-tab active" onclick="filterMhpEvents('all', this);">All Events (<?php echo count($events); ?>)</button>
            <button type="button" class="mhp-tab" onclick="filterMhpEvents('breakdown', this);">Breakdowns &amp; Spare Parts (<?php echo $k['total_breakdowns']; ?>)</button>
            <button type="button" class="mhp-tab" onclick="filterMhpEvents('production', this);">Production &amp; QC Runs (<?php echo $k['prod_runs']; ?>)</button>
        </div>
        <input type="text" class="form-control" style="width:230px; height:32px; font-size:12px; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border-strong);" placeholder="Search issue, part, spec, operator..." oninput="searchMhpTimeline(this.value);">
    </div>

    <!-- Full-Page Chronological Timeline -->
    <div class="mhp-timeline" id="mhp_timeline_list">
        <?php if (empty($events)) { ?>
            <div class="mhp-item" style="text-align:center; padding:36px; color:var(--erp-text-muted);">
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
                $from_prod = (!empty($b['prod_entry_id']) && intval($b['prod_entry_id']) > 0);
        ?>
            <div class="mhp-item <?php echo $is_open ? 'bd-open' : 'bd-done'; ?>" data-ev-type="breakdown">
                <span class="mhp-dot"></span>
                <div class="d-flex justify-content-between align-items-start flex-wrap" style="gap:8px;">
                    <div>
                        <span class="mhp-chip <?php echo $is_open ? 'red' : 'amber'; ?>">
                            <?php echo $is_open ? ('OPEN BREAKDOWN: ' . htmlspecialchars($b['active'])) : ($from_prod ? 'SHIFT DOWNTIME LOG' : 'REPAIRED / RESOLVED'); ?>
                        </span>
                        <span class="mhp-chip cyan" style="margin-left:4px;"><?php echo htmlspecialchars($b['type2'] ?: 'MBD'); ?></span>
                        <strong style="color:var(--erp-text-strong); font-size:14px; margin-left:6px;"><?php echo htmlspecialchars($b['problem']); ?></strong>
                    </div>
                    <div style="font-size:11.5px; text-align:right;">
                        <b style="color:var(--erp-text-strong);"><?php echo $bd_d . ($bd_t ? ' • ' . $bd_t : ''); ?></b>
                        <div style="color:<?php echo $is_open ? 'var(--erp-red)' : 'var(--erp-amber)'; ?>; font-weight:800;">
                            Downtime: <?php echo mhp_fmt_min($ev['downtime_min']); ?>
                            <?php if (!$is_open && $cp_d !== '') echo ' (Fixed: ' . $cp_d . ($cp_t ? ' ' . $cp_t : '') . ')'; ?>
                        </div>
                    </div>
                </div>

                <div class="row mt-2" style="font-size:12px;">
                    <div class="col-md-4"><span style="color:var(--erp-text-muted);">Root Cause:</span> <b><?php echo htmlspecialchars($b['root_cause'] ?: '-'); ?></b></div>
                    <div class="col-md-4"><span style="color:var(--erp-text-muted);">Action Taken:</span> <b><?php echo htmlspecialchars($b['action_taken'] ?: '-'); ?></b></div>
                    <div class="col-md-4"><span style="color:var(--erp-text-muted);">Technician / Operator:</span> <b><?php echo htmlspecialchars($b['attend_name'] ?: ($b['reported_name'] ?: ($b['attend_by'] ?: '-'))); ?></b></div>
                </div>

                <?php if (!empty($parts) || !empty($b['part_change'])) { ?>
                    <div class="mt-2" style="font-size:12px;">
                        <span style="color:var(--erp-accent-text); font-weight:800;">New Parts Replaced:</span>
                        <?php if (!empty($parts)) { foreach ($parts as $pt) { ?>
                            <span class="mhp-chip cyan" style="margin:2px 4px 2px 0;">
                                <?php echo htmlspecialchars($pt['part_name'] . ($pt['part_spec'] ? ' (' . $pt['part_spec'] . ')' : '') . ' × ' . floatval($pt['qty']) . ' ' . $pt['unit'] . (floatval($pt['total_cost']) > 0 ? ' — ₹' . number_format($pt['total_cost'], 0) : '')); ?>
                            </span>
                        <?php } } else { ?>
                            <span><?php echo htmlspecialchars($b['part_change']); ?></span>
                        <?php } ?>
                    </div>
                <?php } ?>

                <?php if (!$is_open) { ?>
                    <div class="mhp-post-box">
                        <div style="font-weight:800; color:var(--erp-green); margin-bottom:5px;">
                            Post-Repair Production Output &amp; Quality (QC)
                            <?php if (!empty($b['qc_remarks'])) { ?>
                                <span style="color:var(--erp-cyan); font-weight:600; margin-left:8px;">Trial QC: <?php echo htmlspecialchars($b['qc_remarks']); ?></span>
                            <?php } ?>
                        </div>
                        <?php if (empty($post_runs)) { ?>
                            <div style="color:var(--erp-text-muted); font-size:11.5px;">No production run recorded after this repair yet. (Quality test results from QC table will display here automatically.)</div>
                        <?php } else { foreach ($post_runs as $pr) { ?>
                            <div style="display:flex; flex-wrap:wrap; justify-content:space-between; gap:8px; padding:4px 0; border-bottom:1px solid var(--erp-border-soft);">
                                <span>
                                    <b><?php echo date('d M Y', strtotime($pr['entry_date'])); ?> (Shift <?php echo htmlspecialchars($pr['shift']); ?>)</b>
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
                        <a class="mhp-btn primary" style="padding:4px 12px; font-size:11.5px;" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . intval($b['maint_problem_id']); ?>">Update / Resolve Breakdown &rarr;</a>
                    </div>
                <?php } ?>
            </div>
        <?php } else {
            $pr = $ev['data'];
        ?>
            <div class="mhp-item prod" data-ev-type="production">
                <span class="mhp-dot"></span>
                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                    <div>
                        <span class="mhp-chip green">PRODUCTION RUN</span>
                        <strong style="color:var(--erp-text-strong); font-size:13.5px; margin-left:6px;">
                            <?php echo htmlspecialchars($pr['spec_label'] ?: ($pr['construction'] . ' ' . $pr['material_grade'])); ?>
                        </strong>
                        <?php if (!empty($pr['plan_code'])) { ?>
                            <span class="mhp-chip cyan" style="margin-left:4px;"><?php echo htmlspecialchars($pr['plan_code']); ?></span>
                        <?php } ?>
                    </div>
                    <div style="font-size:11.5px; color:var(--erp-text-muted);">
                        <b><?php echo date('d M Y', strtotime($pr['entry_date'])); ?></b> &bull; Shift <?php echo htmlspecialchars($pr['shift']); ?> &bull; Operator: <b><?php echo htmlspecialchars($pr['operator_name'] ?: '-'); ?></b>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center mt-2" style="gap:16px; font-size:12px;">
                    <span>Output: <b style="color:var(--erp-green);"><?php echo number_format(floatval($pr['total_qty']), 2); ?> Kg</b> (<?php echo number_format(floatval($pr['qty_in_meter']), 0); ?> m)</span>
                    <span>Efficiency: <b style="color:var(--erp-cyan);"><?php echo number_format(floatval($pr['eff_per']), 1); ?>%</b></span>
                    <?php if (floatval($pr['down_time']) > 0) { ?>
                        <span style="color:var(--erp-red);">Downtime: <b><?php echo number_format(floatval($pr['down_time']), 2); ?>h</b><?php if (!empty($pr['down_reason'])) echo ' (' . htmlspecialchars($pr['down_reason']) . ')'; ?></span>
                    <?php } ?>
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
</div>

<script>
    var mhpCurFilter = 'all';
    function filterMhpEvents(type, btn) {
        mhpCurFilter = type;
        $('.mhp-tab').removeClass('active');
        if (btn) $(btn).addClass('active');
        searchMhpTimeline($('.mhp-toolbar input').val());
    }
    function searchMhpTimeline(q) {
        var term = $.trim(q || '').toLowerCase();
        $('#mhp_timeline_list .mhp-item').each(function() {
            var et = $(this).attr('data-ev-type');
            if (!et) return;
            var matchType = (mhpCurFilter === 'all' || et === mhpCurFilter);
            var matchQ = (!term || $(this).text().toLowerCase().indexOf(term) !== -1);
            $(this).toggle(matchType && matchQ);
        });
    }
</script>
