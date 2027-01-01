<?php
$rows = isset($res2) && is_array($res2) ? $res2 : [];
$isPrint = !empty($is_print);

$totRows   = count($rows);
$totPres   = 0;
$totAbs    = 0;
$totRest   = 0;
$totLate   = 0;
$totGaps   = 0;
$totOtHrs  = 0.0;

foreach ($rows as $r) {
    $d = strtoupper(trim((string)($r['duty_type'] ?? '')));
    if (in_array($d, ['P', 'HA', 'HL'], true)) $totPres++;
    elseif (in_array($d, ['A', 'L'], true)) $totAbs++;
    elseif (in_array($d, ['R', 'H', 'CL', 'SL', 'EL', 'OL'], true)) $totRest++;

    if (($r['in_status'] ?? '') === 'L' && (int)($r['in_min_late_early'] ?? 0) > 5) {
        $totLate++;
    }
    $hasIn  = (!empty($r['in_time']) && strpos((string)$r['in_time'], '0000-00-00') !== 0);
    $hasOut = (!empty($r['out_time']) && strpos((string)$r['out_time'], '0000-00-00') !== 0);
    if (($hasIn && !$hasOut) || (in_array($d, ['P', 'HA'], true) && (!$hasIn || !$hasOut))) {
        $totGaps++;
    }
    $totOtHrs += (float)($r['ot_hours'] ?? 0);
}

$fmtTime = function($dt) {
    $dt = trim((string)$dt);
    if ($dt === '' || strpos($dt, '0000-00-00') === 0) return '';
    $ts = strtotime($dt);
    return $ts ? date('h:i A', $ts) : $dt;
};
$fmtDate = function($dt) {
    $dt = trim((string)$dt);
    if ($dt === '' || strpos($dt, '0000-00-00') === 0) return '';
    $ts = strtotime($dt);
    return $ts ? date('d-m-Y', $ts) : '';
};

$rangeText = !empty($date_range_label)
    ? $date_range_label
    : (!empty($rows[0]['entry_date']) ? $fmtDate($rows[0]['entry_date']) : date('d-m-Y'));
?>

<?php if (!$isPrint): ?>
<div class="hr-punch-kpis">
    <div class="hr-kpi-box">
        <span class="k-lbl">Total Records</span>
        <span class="k-val"><?= $totRows ?></span>
    </div>
    <div class="hr-kpi-box green">
        <span class="k-lbl">Present / Half Day</span>
        <span class="k-val"><?= $totPres ?></span>
    </div>
    <div class="hr-kpi-box red">
        <span class="k-lbl">Absent / Leave</span>
        <span class="k-val"><?= $totAbs ?></span>
    </div>
    <div class="hr-kpi-box purple">
        <span class="k-lbl">Rest / Holiday</span>
        <span class="k-val"><?= $totRest ?></span>
    </div>
    <div class="hr-kpi-box amber">
        <span class="k-lbl">Late Arrivals (&gt;5m)</span>
        <span class="k-val"><?= $totLate ?></span>
    </div>
    <div class="hr-kpi-box blue">
        <span class="k-lbl">Total OT Hours</span>
        <span class="k-val"><?= number_format($totOtHrs, 1) ?> h</span>
    </div>
    <div class="hr-kpi-box <?= $totGaps > 0 ? 'red' : 'green' ?>">
        <span class="k-lbl">Incomplete Punches</span>
        <span class="k-val"><?= $totGaps ?></span>
    </div>
</div>

<div class="hr-range-banner">
    <div>Showing <strong><?= $totRows ?></strong> attendance punch record(s) for <strong><?= htmlspecialchars($rangeText) ?></strong></div>
    <div>Tip: Click <strong>This Month</strong> or <strong>Last 7 Days</strong> above to inspect multi-day punching history.</div>
</div>
<?php else: ?>
<div style="margin-bottom:8px; font-size:11px; display:flex; gap:18px; flex-wrap:wrap; border:1px solid #111; padding:6px 10px;">
    <span><strong>Total:</strong> <?= $totRows ?></span>
    <span><strong>Present:</strong> <?= $totPres ?></span>
    <span><strong>Absent/Leave:</strong> <?= $totAbs ?></span>
    <span><strong>Rest/Holiday:</strong> <?= $totRest ?></span>
    <span><strong>Late (&gt;5m):</strong> <?= $totLate ?></span>
    <span><strong>Total OT:</strong> <?= number_format($totOtHrs, 1) ?> hrs</span>
</div>
<?php endif; ?>

<div class="hr-punch-tbl-wrap">
    <table class="hr-punch-tbl table-sm" id="printed_table">
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Employee</th>
                <th>Emp / Bio Code</th>
                <th>Payroll / Unit</th>
                <th>Shift &amp; Hrs</th>
                <th>Duty</th>
                <th>OT</th>
                <th>Shift In</th>
                <th>Punch In</th>
                <th>In Status</th>
                <th>Shift Out</th>
                <th>Punch Out</th>
                <th>Out Status</th>
                <th>Extra Min</th>
                <th>Location</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="16" style="text-align:center; padding:28px 12px !important; color:var(--erp-muted);">
                    <div style="font-size:14px; font-weight:700; margin-bottom:4px;">No attendance punch records found for <?= htmlspecialchars($rangeText) ?></div>
                    <div style="font-size:12px;">Try changing the date range (e.g. <strong>This Month</strong>) or clearing active filters.</div>
                </td>
            </tr>
        <?php else: ?>
            <?php $i = 1; foreach ($rows as $r):
                $entryDate = $fmtDate($r['entry_date'] ?? ($r['shift_in_time'] ?? ''));
                $shiftIn   = $fmtTime($r['shift_in_time'] ?? '');
                $inTimeMc  = $fmtTime($r['in_time_mc'] ?? '');
                $inTime    = $fmtTime($r['in_time'] ?? '');
                $shiftOut  = $fmtTime($r['shift_out_time2'] ?? '');
                $outTimeMc = $fmtTime($r['out_time_mc'] ?? '');
                $outTime   = $fmtTime($r['out_time'] ?? '');

                $fullName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                $initials = '';
                foreach (explode(' ', $fullName) as $part) {
                    if ($part !== '') $initials .= strtoupper(substr($part, 0, 1));
                    if (strlen($initials) >= 2) break;
                }
                if ($initials === '') $initials = 'EM';

                $duty = strtoupper(trim((string)($r['duty_type'] ?? '')));
                $dutyCls = 'blue';
                if ($duty === 'P') $dutyCls = 'green';
                elseif ($duty === 'A' || $duty === 'L') $dutyCls = 'red';
                elseif ($duty === 'HA' || $duty === 'HL') $dutyCls = 'amber';
                elseif (in_array($duty, ['R', 'H', 'CL', 'SL', 'EL', 'OL'], true)) $dutyCls = 'purple';

                $missingOut = ($inTime !== '' && $outTime === '');
                $missingInOut = (in_array($duty, ['P', 'HA'], true) && $inTime === '' && $outTime === '');
                $shCodeU = strtoupper(trim((string)($r['shift'] ?? '')));
                $nonStdShift = ($shCodeU !== '' && !in_array($shCodeU, ['A', 'B'], true));
                $isSevere = ((int)($r['in_min_late_early'] ?? 0) > 180 || (int)($r['out_min_late_early'] ?? 0) > 180 || $missingOut || $missingInOut);

                $inSrc = $inTime !== ''
                    ? ($inTimeMc !== '' ? '<span class="hr-pill blue">Machine</span>' : '<span class="hr-pill muted">Manual</span>')
                    : ($missingInOut ? '<span class="hr-pill amber">⚠ Time Blank</span>' : '<span class="hr-sub-txt">—</span>');

                $outSrc = $outTime !== ''
                    ? ($outTimeMc !== '' ? '<span class="hr-pill blue">Machine</span>' : '<span class="hr-pill muted">Manual</span>')
                    : ($missingOut ? '<span class="hr-pill red">⚠ Out Missing</span>' : '<span class="hr-sub-txt">—</span>');

                $inMin = (int)($r['in_min_late_early'] ?? 0);
                $inSt  = $r['in_status'] ?? '';
                if ($inTime === '') {
                    $inBadge = $missingInOut ? '<span class="hr-pill amber">⚠ In Blank</span>' : '<span class="hr-sub-txt">—</span>';
                } elseif ($inSt === 'L' && $inMin > 5) {
                    $inBadge = '<span class="hr-pill red">' . $inMin . 'm Late</span>';
                } elseif ($inSt === 'E' && $inMin > 0) {
                    $inBadge = '<span class="hr-pill green">' . $inMin . 'm Early</span>';
                } else {
                    $inBadge = '<span class="hr-pill green">On Time</span>';
                }

                $outMin = (int)($r['out_min_late_early'] ?? 0);
                $outSt  = $r['out_status'] ?? '';
                if ($outTime === '') {
                    $outBadge = $missingOut
                        ? '<span class="hr-pill red">⚠ Out Punch Missing</span>'
                        : ($missingInOut ? '<span class="hr-pill amber">⚠ Out Blank</span>' : '<span class="hr-sub-txt">—</span>');
                } elseif ($outSt === 'E' && $outMin > 5) {
                    $outBadge = '<span class="hr-pill red">' . $outMin . 'm Early</span>';
                } elseif ($outSt === 'L' && $outMin > 0) {
                    $outBadge = '<span class="hr-pill blue">+' . $outMin . 'm Late</span>';
                } else {
                    $outBadge = '<span class="hr-pill green">On Time</span>';
                }

                $otVal = (float)($r['ot_hours'] ?? 0);
            ?>
            <tr class="<?= $isSevere ? 'row-alert' : '' ?>">
                <td style="text-align:center; font-weight:700;"><?= $i++ ?></td>
                <td style="white-space:nowrap; font-weight:700;"><?= htmlspecialchars($entryDate) ?></td>
                <td>
                    <div style="display:flex; align-items:center; gap:8px; min-width:155px;">
                        <?php if (!$isPrint): ?>
                            <div class="hr-emp-av"><?= htmlspecialchars($initials) ?></div>
                        <?php endif; ?>
                        <div>
                            <div style="font-weight:700; line-height:1.25;">
                                <?= htmlspecialchars($fullName ?: 'Unknown') ?>
                                <?php if (($r['mater_roll'] ?? '') === 'Yes'): ?>
                                    <span class="hr-pill red" title="Muster Roll">M</span>
                                <?php endif; ?>
                            </div>
                            <span class="hr-sub-txt"><?= htmlspecialchars($r['dname'] ?? '—') ?></span>
                        </div>
                    </div>
                </td>
                <td style="white-space:nowrap;">
                    <strong><?= htmlspecialchars($r['emp_code'] ?? '—') ?></strong>
                    <span class="hr-sub-txt">Bio: <?= htmlspecialchars($r['bio_code'] ?? '—') ?></span>
                </td>
                <td style="white-space:nowrap;">
                    <?= htmlspecialchars($r['company_role'] ?? '—') ?>
                    <span class="hr-sub-txt"><?= htmlspecialchars($r['plant'] ?? '—') ?></span>
                </td>
                <td style="white-space:nowrap;">
                    <strong>Shift <?= htmlspecialchars($r['shift'] ?? '—') ?></strong>
                    <?php if ($nonStdShift): ?><span class="hr-pill amber">⚠ Non-A/B</span><?php endif; ?>
                    <?php if (!empty($r['shift_name'])): ?>
                        <span class="hr-sub-txt"><?= htmlspecialchars($r['shift_name']) ?> • <?= htmlspecialchars($r['working_hr'] ?? '') ?>h</span>
                    <?php else: ?>
                        <span class="hr-sub-txt"><?= htmlspecialchars($r['working_hr'] ?? '') ?>h</span>
                    <?php endif; ?>
                </td>
                <td style="text-align:center;">
                    <span class="hr-pill <?= $dutyCls ?>"><?= htmlspecialchars($duty ?: '—') ?></span>
                </td>
                <td style="text-align:center; white-space:nowrap;">
                    <?php if ($otVal > 0): ?>
                        <span class="hr-pill amber"><?= number_format($otVal, 1) ?> h</span>
                    <?php else: ?>
                        <span class="hr-sub-txt">—</span>
                    <?php endif; ?>
                </td>
                <td style="white-space:nowrap;"><span class="hr-time-main"><?= htmlspecialchars($shiftIn ?: '—') ?></span></td>
                <td style="white-space:nowrap;">
                    <span class="hr-time-main"><?= htmlspecialchars($inTime ?: '—') ?></span>
                    <div style="margin-top:2px;"><?= $inSrc ?></div>
                </td>
                <td style="text-align:center;"><?= $inBadge ?></td>
                <td style="white-space:nowrap;"><span class="hr-time-main"><?= htmlspecialchars($shiftOut ?: '—') ?></span></td>
                <td style="white-space:nowrap;">
                    <span class="hr-time-main"><?= htmlspecialchars($outTime ?: '—') ?></span>
                    <div style="margin-top:2px;"><?= $outSrc ?></div>
                </td>
                <td style="text-align:center;"><?= $outBadge ?></td>
                <td style="text-align:center;">
                    <?= (($r['late_punch_add'] ?? '') === 'Yes' && !empty($r['extra_min'])) ? htmlspecialchars($r['extra_min']) . 'm' : '<span class="hr-sub-txt">—</span>' ?>
                </td>
                <td><?= htmlspecialchars($r['location'] ?? '—') ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
