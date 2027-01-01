<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$pmap = (isset($parts_map) && is_array($parts_map)) ? $parts_map : array();

$kpi_open = 0; $kpi_done = 0; $kpi_mins = 0; $kpi_cost = 0.0; $kpi_loss = 0.0;
$now_ts = time();
foreach ($rows as $r) {
    if ($r['active'] === 'Canceled') continue;
    $is_open = in_array($r['active'], array('Pending', 'Under Process', 'Waiting for Spare'), true);
    if ($is_open) {
        $kpi_open++;
        $bd_d = (!empty($r['break_down_date']) && $r['break_down_date'] !== '0000-00-00') ? $r['break_down_date'] : $r['entry_date'];
        $bd_t = (!empty($r['break_down_time']) && $r['break_down_time'] !== '00:00:00') ? $r['break_down_time'] : '00:00:00';
        $ts = strtotime($bd_d . ' ' . $bd_t);
        if ($ts && $now_ts > $ts) $kpi_mins += (int)round(($now_ts - $ts) / 60);
    } else {
        $kpi_done++;
        $kpi_mins += intval($r['breakdown_total_time_in_min']);
    }
    $kpi_cost += floatval(isset($r['total_cost']) ? $r['total_cost'] : 0);
    $kpi_loss += floatval(isset($r['production_loss_kg']) ? $r['production_loss_kg'] : 0);
}
$kpi_hrs = round($kpi_mins / 60, 1);
$kpi_mttr = ($kpi_done > 0) ? round(($kpi_mins / max(1, $kpi_open + $kpi_done)) / 60, 1) : 0;

if (!function_exists('ml_fmt_mins')) {
    function ml_fmt_mins($m) {
        $m = intval($m);
        if ($m <= 0) return '0m';
        $h = floor($m / 60);
        $rm = $m % 60;
        return ($h > 0 ? ($h . 'h ') : '') . $rm . 'm';
    }
}
?>

<style>
.ml-gap-pill {
    display: inline-flex; align-items: center; gap: 3px; padding: 2px 7px; border-radius: 999px;
    font-size: 10px; font-weight: 800; white-space: nowrap; margin-top: 3px; margin-right: 3px;
}
.ml-gap-pill.red   { background: rgba(239,68,68,0.20); color: #fecaca; border: 1px solid rgba(248,113,113,0.5); }
.ml-gap-pill.amber { background: rgba(245,158,11,0.20); color: #fde68a; border: 1px solid rgba(251,191,36,0.5); }
html[data-theme="light"] .ml-gap-pill.red   { background: #fee2e2; color: #991b1b; border-color: #f87171; }
html[data-theme="light"] .ml-gap-pill.amber { background: #fef3c7; color: #92400e; border-color: #fbbf24; }
.ml-tbl tbody tr.ml-row-open td { background: rgba(239,68,68,0.06); }
.ml-tbl tbody tr.ml-row-open td:first-child { border-left: 3px solid #ef4444; }
.ml-tbl tbody tr.ml-row-gap td { background: rgba(245,158,11,0.05); }
.ml-tbl tbody tr.ml-row-gap td:first-child { border-left: 3px solid #f59e0b; }
html[data-theme="light"] .ml-tbl tbody tr.ml-row-open td { background: #fef2f2; }
html[data-theme="light"] .ml-tbl tbody tr.ml-row-gap td  { background: #fffbeb; }
</style>

<!-- 5 Live KPI Cards -->
<div class="ml-kpi-grid">
    <div class="ml-kpi">
        <div class="ml-kpi-lbl">Open Breakdowns</div>
        <div class="ml-kpi-val" style="color:<?php echo ($kpi_open > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($kpi_open); ?></div>
        <div class="ml-kpi-sub"><?php echo ($kpi_open > 0) ? 'Action required on shop floor' : 'All machines healthy ✓'; ?></div>
    </div>
    <div class="ml-kpi green">
        <div class="ml-kpi-lbl">Resolved / Completed</div>
        <div class="ml-kpi-val" style="color:var(--erp-green);"><?php echo ind_num($kpi_done); ?></div>
        <div class="ml-kpi-sub">Total records: <?php echo ind_num(count($rows)); ?></div>
    </div>
    <div class="ml-kpi amber">
        <div class="ml-kpi-lbl">Total Downtime</div>
        <div class="ml-kpi-val" style="color:var(--erp-amber);"><?php echo ind_num($kpi_hrs, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Hrs</span></div>
        <div class="ml-kpi-sub"><?php echo ind_num($kpi_mins); ?> total mins</div>
    </div>
    <div class="ml-kpi cyan">
        <div class="ml-kpi-lbl">Spare &amp; Repair Cost</div>
        <div class="ml-kpi-val" style="color:var(--erp-cyan);">₹<?php echo ind_num($kpi_cost, 2); ?></div>
        <div class="ml-kpi-sub">Prod Loss: <?php echo ind_num($kpi_loss, 1); ?> Kg</div>
    </div>
    <div class="ml-kpi purple">
        <div class="ml-kpi-lbl">Avg MTTR</div>
        <div class="ml-kpi-val"><?php echo ind_num($kpi_mttr, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Hrs</span></div>
        <div class="ml-kpi-sub">Mean time to repair</div>
    </div>
</div>

<!-- Breakdown Register Table -->
<div class="ml-tbl-card">
    <div class="ml-tbl-bar">
        <div>
            <strong style="font-size:13px; color:var(--erp-text-strong);">Breakdown Log (<?php echo count($rows); ?>)</strong>
            <span style="font-size:11px; color:var(--erp-text-muted); margin-left:8px;">Click <b>Details &#9662;</b> to inspect Root Cause, Action Taken, Spare Parts Replaced &amp; QC Remarks</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="ml-tbl" id="printed_table">
            <thead>
                <tr>
                    <th style="width:36px;">#</th>
                    <th>Machine &amp; Impact</th>
                    <th>Breakdown Start &amp; Shift</th>
                    <th>Problem &amp; Category</th>
                    <th>Status &amp; Downtime</th>
                    <th>Parts &amp; Cost</th>
                    <th>Technician</th>
                    <th class="text-center" style="width:175px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)) { ?>
                    <tr><td colspan="8" class="text-center" style="padding:26px; color:var(--erp-text-muted);">No breakdown records found for this filter. Click <b>+ Report Breakdown</b> to log a machine fault.</td></tr>
                <?php } else { $i = 1; foreach ($rows as $r) {
                    $mpid = intval($r['maint_problem_id']);
                    $mc_id = intval($r['mc_no']);
                    $is_open = in_array($r['active'], array('Pending', 'Under Process', 'Waiting for Spare'), true);
                    $bd_d = (!empty($r['break_down_date']) && $r['break_down_date'] !== '0000-00-00') ? $r['break_down_date'] : $r['entry_date'];
                    $bd_t = (!empty($r['break_down_time']) && $r['break_down_time'] !== '00:00:00') ? $r['break_down_time'] : '00:00:00';
                    if ($is_open) {
                        $ts = strtotime($bd_d . ' ' . $bd_t);
                        $dmin = ($ts && $now_ts > $ts) ? (int)round(($now_ts - $ts) / 60) : 0;
                    } else {
                        $dmin = intval($r['breakdown_total_time_in_min']);
                    }
                    $parts = isset($pmap[$mpid]) ? $pmap[$mpid] : array();
                    $st_cls = ($r['active'] === 'Completed') ? 'done' : (($r['active'] === 'Pending') ? 'open' : (($r['active'] === 'Canceled') ? 'muted' : 'proc'));
                    $imp = !empty($r['machine_impact']) ? $r['machine_impact'] : 'Full Breakdown';
                    $tech = trim((isset($r['fname2']) ? $r['fname2'] : '') . ' ' . (isset($r['lname2']) ? $r['lname2'] : '')) ?: (isset($r['attend_by']) ? trim((string)$r['attend_by']) : '');

                    $gap_badges = array();
                    if ($r['active'] !== 'Canceled') {
                        if ($is_open && $dmin >= 1440) {
                            $gap_badges[] = array('cls' => 'red', 'txt' => '⚠ Overdue >24h');
                        }
                        if ($tech === '') {
                            $gap_badges[] = array('cls' => $is_open ? 'red' : 'amber', 'txt' => '⚠ Tech Unassigned');
                        }
                        if (trim((string)($r['root_cause'] ?? '')) === '') {
                            $gap_badges[] = array('cls' => 'amber', 'txt' => '⚠ Root Cause Blank');
                        }
                        if (trim((string)($r['action_taken'] ?? '')) === '') {
                            $gap_badges[] = array('cls' => 'amber', 'txt' => '⚠ Action Taken Blank');
                        }
                        if (empty($parts) && trim((string)($r['part_change'] ?? '')) === '' && ($r['active'] === 'Waiting for Spare' || $is_open)) {
                            $gap_badges[] = array('cls' => 'amber', 'txt' => '⚠ Spare Details Blank');
                        }
                        if (!$is_open && (empty($r['comp_date']) || $r['comp_date'] === '0000-00-00')) {
                            $gap_badges[] = array('cls' => 'red', 'txt' => '⚠ Comp. Time Missing');
                        }
                        if (!$is_open && trim((string)($r['qc_remarks'] ?? '')) === '') {
                            $gap_badges[] = array('cls' => 'amber', 'txt' => '⚠ Trial/QC Blank');
                        }
                    }
                    $row_cls = 'ml-main-row' . ($is_open ? ' ml-row-open' : (!empty($gap_badges) ? ' ml-row-gap' : ''));
                ?>
                <tr class="<?php echo $row_cls; ?>">
                    <td style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i++; ?></td>
                    <td>
                        <div style="font-weight:800; color:var(--erp-accent-text); font-size:13px;"><?php echo htmlspecialchars(!empty($r['mname']) ? $r['mname'] : ('M/C #' . $mc_id)); ?></div>
                        <div style="margin-top:3px; display:flex; flex-wrap:wrap; gap:4px;">
                            <span class="ml-badge <?php echo ($imp === 'Full Breakdown') ? 'open' : 'proc'; ?>"><?php echo htmlspecialchars($imp); ?></span>
                            <span class="ml-badge info"><?php echo htmlspecialchars($r['type_of_work'] ?: 'Breakdown'); ?></span>
                        </div>
                    </td>
                    <td style="white-space:nowrap;">
                        <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo $this->Base->change_date_dmy($bd_d); ?></div>
                        <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo date('h:i A', strtotime($bd_t)); ?> &bull; Shift <?php echo htmlspecialchars($r['shift'] ?: 'A'); ?></div>
                        <?php if (!$is_open && !empty($r['comp_date']) && $r['comp_date'] !== '0000-00-00') { ?>
                            <div style="font-size:10.5px; color:var(--erp-green);">Fixed: <?php echo $this->Base->change_date_dmy($r['comp_date']); ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['problem']); ?></div>
                        <div style="font-size:11px; color:var(--erp-cyan);">
                            <?php echo htmlspecialchars($r['type2'] ?: 'MBD'); ?>
                            <?php if (!empty($r['problem_name'])) echo ' &bull; ' . htmlspecialchars($r['problem_name']); ?>
                            <?php if (!empty($r['priority'])) echo ' &bull; ' . htmlspecialchars($r['priority']); ?>
                        </div>
                        <?php if (!empty($gap_badges)): ?>
                            <div>
                                <?php foreach ($gap_badges as $gb): ?>
                                    <span class="ml-gap-pill <?php echo $gb['cls']; ?>"><?php echo htmlspecialchars($gb['txt']); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space:nowrap;">
                        <span class="ml-badge <?php echo $st_cls; ?>"><?php echo htmlspecialchars($r['active']); ?></span>
                        <div style="font-size:12px; font-weight:800; color:<?php echo $is_open ? 'var(--erp-red)' : 'var(--erp-text-strong)'; ?>; margin-top:4px;">
                            <?php echo ml_fmt_mins($dmin); ?> <?php echo $is_open ? '<span style="font-size:10px;">(live)</span>' : ''; ?>
                        </div>
                    </td>
                    <td>
                        <button type="button" class="ml-act" style="padding:2px 8px; font-size:10.5px;" onclick="toggleMlDetails(<?php echo $mpid; ?>, this);">
                            <span><?php echo count($parts); ?> Part<?php echo count($parts) !== 1 ? 's' : ''; ?> / Details</span>
                            <span class="ml-ch">&#9662;</span>
                        </button>
                        <?php if (floatval($r['total_cost']) > 0) { ?>
                            <div style="font-size:11.5px; font-weight:700; color:var(--erp-green); margin-top:3px;">₹<?php echo ind_num(floatval($r['total_cost']), 2); ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <?php if ($tech !== ''): ?>
                            <div style="font-weight:600; color:var(--erp-text-strong);"><?php echo htmlspecialchars($tech); ?></div>
                        <?php else: ?>
                            <span class="ml-gap-pill <?php echo $is_open ? 'red' : 'amber'; ?>">⚠ Unassigned</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                        <div class="d-flex justify-content-center flex-wrap" style="gap:4px;">
                            <?php if ($is_open) { ?>
                                <button type="button" class="ml-act resolve" onclick='openQuickResolve(<?php echo $mpid; ?>, <?php echo json_encode(!empty($r["mname"]) ? $r["mname"] : "M/C #" . $mc_id); ?>, <?php echo json_encode($r["problem"]); ?>);'>&#10003; Resolve</button>
                            <?php } ?>
                            <button type="button" class="ml-act" style="background:rgba(245,158,11,0.16); color:#b45309; border-color:rgba(245,158,11,0.4);" onclick='openWhyWhyModal("breakdown", <?php echo $mpid; ?>, <?php echo json_encode($r["problem"] ?? ""); ?>, <?php echo json_encode(!empty($r["mname"]) ? $r["mname"] : "M/C #" . $mc_id); ?>)'>🔍 5-Why</button>
                            <a class="ml-act edit" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . $mpid; ?>">Edit</a>
                        </div>
                    </td>
                </tr>

                <!-- Expandable Repair & Spare Parts Drawer -->
                <tr class="ml-sub-row" id="ml_sub_<?php echo $mpid; ?>">
                    <td colspan="8" style="padding:0;">
                        <div class="ml-sub-box">
                            <div class="row mb-2" style="font-size:11.5px;">
                                <div class="col-md-4"><b>Root Cause:</b> <?php echo htmlspecialchars($r['root_cause'] ?: '-'); ?></div>
                                <div class="col-md-4"><b>Action Taken:</b> <?php echo htmlspecialchars($r['action_taken'] ?: '-'); ?></div>
                                <div class="col-md-4"><b>Post-Repair QC / Trial:</b> <?php echo htmlspecialchars($r['qc_remarks'] ?: 'Pending QC link'); ?></div>
                            </div>
                            <?php if (!empty($parts)) { ?>
                                <table class="table table-sm mb-0" style="font-size:11px; background:var(--erp-surface);">
                                    <thead>
                                        <tr><th>Part Name</th><th>Spec</th><th class="text-right">Qty</th><th class="text-right">Unit Cost</th><th class="text-right">Total</th><th>Remarks</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($parts as $pt) { ?>
                                        <tr>
                                            <td><b><?php echo htmlspecialchars($pt['part_name']); ?></b></td>
                                            <td><?php echo htmlspecialchars($pt['part_spec'] ?: '-'); ?></td>
                                            <td class="text-right"><?php echo floatval($pt['qty']) . ' ' . htmlspecialchars($pt['unit']); ?></td>
                                            <td class="text-right">₹<?php echo ind_num(floatval($pt['unit_cost']), 2); ?></td>
                                            <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo ind_num(floatval($pt['total_cost']), 2); ?></td>
                                            <td><?php echo htmlspecialchars($pt['remarks'] ?: '-'); ?></td>
                                        </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            <?php } elseif (!empty($r['part_change'])) { ?>
                                <div style="font-size:11.5px;"><b>Part Changed:</b> <?php echo htmlspecialchars($r['part_change']); ?></div>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php } } ?>
            </tbody>
            <?php if (!empty($rows)) { ?>
            <tfoot>
                <tr>
                    <td colspan="4">SUMMARY TOTAL</td>
                    <td><?php echo ml_fmt_mins($kpi_mins); ?> (<?php echo ind_num($kpi_hrs, 1); ?> Hrs)</td>
                    <td style="color:var(--erp-green);">₹<?php echo ind_num($kpi_cost, 2); ?></td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>
</div>
