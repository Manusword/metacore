<?php
$cl    = isset($checklist) && is_array($checklist) ? $checklist : array();
$items = isset($cl['items']) && is_array($cl['items']) ? $cl['items'] : array();
$tasks = isset($all_tasks) && is_array($all_tasks) ? $all_tasks : array();

$done_cnt    = intval($cl['done_cnt'] ?? 0);
$pending_cnt = intval($cl['pending_cnt'] ?? 0);
$total_cnt   = intval($cl['total_cnt'] ?? count($items));
$pct         = $total_cnt > 0 ? round(($done_cnt / $total_cnt) * 100) : 100;

$carried_cnt = 0;
$groups = array('Daily' => array(), 'Weekly' => array(), 'Monthly' => array());
foreach ($items as $it) {
    if (!$it['is_done'] && (!empty($it['is_carried']) || !empty($it['carry_note']))) $carried_cnt++;
    $f = $it['frequency'] ?? 'Daily';
    if (!isset($groups[$f])) $f = 'Daily';
    $groups[$f][] = $it;
}
?>
<style>
.dwmc-wrap { padding: 12px 14px 32px; color: var(--erp-text); }
.dwmc-head {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 4px solid #e37209;
    border-radius: 12px; padding: 12px 16px; margin-bottom: 12px; box-shadow: var(--erp-shadow);
}
.dwmc-head h4 { margin: 0; font-size: 17px; font-weight: 800; color: var(--erp-text-strong); }
.dwmc-head p  { margin: 2px 0 0; font-size: 11.5px; color: var(--erp-text-muted); }

.dwmc-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 820px) { .dwmc-kpis { grid-template-columns: repeat(2, 1fr); } }
.dwmc-kpi {
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
    border-radius: 10px; padding: 10px 13px; box-shadow: var(--erp-shadow);
}
.dwmc-kpi.green { border-left-color: #16a34a; }
.dwmc-kpi.amber { border-left-color: #f59e0b; }
.dwmc-kpi.red   { border-left-color: #ef4444; }
.dwmc-kpi .kl { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted); }
.dwmc-kpi .kv { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
.dwmc-kpi .ks { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 2px; }

.dwmc-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 12px; padding: 13px 15px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
}
.dwmc-row {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 8px 11px; border-radius: 8px; border: 1px solid var(--erp-border);
    background: var(--erp-surface-raised); margin-bottom: 6px; transition: all .15s;
}
.dwmc-row.is-done {
    background: rgba(22, 163, 74, 0.08); border-color: rgba(22, 163, 74, 0.32);
}
.dwmc-row.is-carried {
    background: rgba(239, 68, 68, 0.10); border-color: rgba(239, 68, 68, 0.45); border-left: 4px solid #ef4444;
}
.dwmc-row.is-missed {
    background: rgba(245, 158, 11, 0.10); border-color: rgba(245, 158, 11, 0.45); border-left: 4px solid #f59e0b;
}
html[data-theme="light"] .dwmc-row.is-done    { background: #f0fdf4; border-color: #86efac; }
html[data-theme="light"] .dwmc-row.is-carried { background: #fef2f2; border-color: #fca5a5; border-left: 4px solid #dc2626; }
html[data-theme="light"] .dwmc-row.is-missed  { background: #fffbeb; border-color: #fcd34d; border-left: 4px solid #d97706; }

.dwmc-pill {
    display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap;
}
.dwmc-pill.done    { background: rgba(22,163,74,0.18); color: #4ade80; }
.dwmc-pill.warn    { background: rgba(245,158,11,0.22); color: #fde68a; border: 1px solid rgba(251,191,36,0.45); }
.dwmc-pill.overdue { background: rgba(239,68,68,0.24); color: #fecaca; border: 1px solid rgba(248,113,113,0.5); }
.dwmc-pill.dept    { background: var(--erp-surface-2); color: var(--erp-text-muted); border: 1px solid var(--erp-border); }
html[data-theme="light"] .dwmc-pill.done    { background: #dcfce7; color: #15803d; }
html[data-theme="light"] .dwmc-pill.warn    { background: #fef3c7; color: #92400e; border-color: #fbbf24; }
html[data-theme="light"] .dwmc-pill.overdue { background: #fee2e2; color: #991b1b; border-color: #f87171; }
</style>

<div class="main-content dwmc-wrap">
    <div class="dwmc-head">
        <div>
            <h4>☑ Daily Work Management (DWM) — Wire Rope &amp; Strand Factory Checklist</h4>
            <p><?php echo htmlspecialchars($cl['today_label'] ?? date('D, d M Y')); ?> &bull; Uncompleted Weekly/Monthly &amp; missed Daily items are highlighted automatically</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="if(typeof showPage==='function'){showPage('Dwm/calendar');}else{window.location.href='<?php echo base_url('index.php/Welcome/home?Dwm/calendar'); ?>';}">📅 Factory Calendar</button>
            <button type="button" class="btn btn-sm btn-primary" onclick="$('#dwmcAddBox').slideToggle(150);">+ Add DWM Task</button>
        </div>
    </div>

    <div class="dwmc-kpis">
        <div class="dwmc-kpi">
            <div class="kl">Scheduled Today</div>
            <div class="kv"><?php echo ind_num($total_cnt); ?></div>
            <div class="ks">Daily + Active Weekly/Monthly</div>
        </div>
        <div class="dwmc-kpi green">
            <div class="kl">Completed</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo ind_num($done_cnt); ?> (<?php echo $pct; ?>%)</div>
            <div class="ks">Logged with timestamp</div>
        </div>
        <div class="dwmc-kpi amber">
            <div class="kl">Pending Today</div>
            <div class="kv" style="color:<?php echo $pending_cnt > 0 ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($pending_cnt); ?></div>
            <div class="ks"><?php echo $pending_cnt > 0 ? 'Remaining for shift' : 'All done ✓'; ?></div>
        </div>
        <div class="dwmc-kpi red">
            <div class="kl">Overdue / Missed Carry</div>
            <div class="kv" style="color:<?php echo $carried_cnt > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($carried_cnt); ?></div>
            <div class="ks"><?php echo $carried_cnt > 0 ? '⚠ Highlighted below' : 'Zero overdue items'; ?></div>
        </div>
    </div>

    <!-- Collapsible Quick Add Task Form -->
    <div id="dwmcAddBox" class="dwmc-card" style="display:none; border-top:3px solid #e37209;">
        <form onsubmit="return dwmcSaveNewTask(event);">
            <div class="form-row align-items-end">
                <div class="col-md-4 mb-2">
                    <label style="font-size:11px;font-weight:700;">Task Title *</label>
                    <input type="text" name="title" class="form-control form-control-sm" placeholder="e.g. Inspect 165/6 Tubular Strander cradle locks" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Department</label>
                    <input type="text" name="dept" class="form-control form-control-sm" value="Maintenance">
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Frequency</label>
                    <select name="frequency" class="form-control form-control-sm">
                        <option value="Daily">Daily</option>
                        <option value="Weekly">Weekly</option>
                        <option value="Monthly">Monthly</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11px;font-weight:700;">Time Slot</label>
                    <input type="text" name="time_slot" class="form-control form-control-sm" value="09:30 AM">
                </div>
                <div class="col-md-2 mb-2">
                    <button type="submit" class="btn btn-sm btn-primary w-100">💾 Save Task</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Progress Bar -->
    <div class="dwmc-card">
        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:800; margin-bottom:6px;">
            <span>Today's Completion Progress (<?php echo $done_cnt . ' / ' . $total_cnt; ?>)</span>
            <span style="color:#e37209;"><?php echo $pct; ?>%</span>
        </div>
        <div style="height:9px; background:var(--erp-surface-2); border-radius:999px; overflow:hidden; margin-bottom:14px;">
            <div style="height:100%; width:<?php echo $pct; ?>%; background:#16a34a; transition:width .25s;"></div>
        </div>

        <?php foreach (array('Daily' => '#e37209', 'Weekly' => '#0284c7', 'Monthly' => '#7c3aed') as $gName => $gCol):
            if (empty($groups[$gName])) continue;
        ?>
            <div style="margin-bottom:14px;">
                <div style="font-size:11.5px; font-weight:800; text-transform:uppercase; letter-spacing:.4px; color:<?php echo $gCol; ?>; margin-bottom:6px;">
                    <?php echo htmlspecialchars($gName); ?> Routine (<?php echo count($groups[$gName]); ?>)
                </div>
                <?php foreach ($groups[$gName] as $it):
                    $isDone = !empty($it['is_done']);
                    $isCarried = !$isDone && !empty($it['is_carried']);
                    $hasNote = !$isDone && !empty($it['carry_note']);
                    $rCls = $isDone ? 'is-done' : ($isCarried ? 'is-carried' : ($hasNote ? 'is-missed' : ''));
                ?>
                <div class="dwmc-row <?php echo $rCls; ?>">
                    <label style="display:flex; align-items:center; gap:9px; margin:0; cursor:pointer; flex:1; min-width:0;">
                        <input type="checkbox" <?php echo $isDone ? 'checked' : ''; ?>
                               onchange="dwmcToggleItem(<?php echo intval($it['task_id']); ?>, '<?php echo htmlspecialchars($it['period_key'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($it['scheduled_date'], ENT_QUOTES); ?>', this.checked)"
                               style="width:16px; height:16px; accent-color:#16a34a; cursor:pointer;">
                        <span style="font-size:12.5px; font-weight:<?php echo $isDone ? '600' : '700'; ?>; color:var(--erp-text-strong); <?php echo $isDone ? 'text-decoration:line-through; opacity:0.68;' : ''; ?>">
                            <?php echo htmlspecialchars($it['title']); ?>
                        </span>
                    </label>
                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; justify-content:flex-end;">
                        <?php if (!empty($it['time_slot'])): ?>
                            <span class="dwmc-pill dept"><?php echo htmlspecialchars($it['time_slot']); ?></span>
                        <?php endif; ?>
                        <span class="dwmc-pill dept"><?php echo htmlspecialchars($it['dept']); ?></span>
                        <?php if ($isDone): ?>
                            <span class="dwmc-pill done">✔ Done <?php echo htmlspecialchars($it['completed_at']); ?></span>
                        <?php elseif ($isCarried): ?>
                            <span class="dwmc-pill overdue">⚠ <?php echo htmlspecialchars($it['carry_note']); ?></span>
                        <?php elseif ($hasNote): ?>
                            <span class="dwmc-pill warn">⚠ <?php echo htmlspecialchars($it['carry_note']); ?></span>
                        <?php else: ?>
                            <span class="dwmc-pill warn">Pending</span>
                        <?php endif; ?>
                        <?php if (!empty($it['route'])): ?>
                            <a href="javascript:void(0)" onclick="if(typeof showPage==='function'){showPage('<?php echo htmlspecialchars($it['route'], ENT_QUOTES); ?>');}" style="font-size:11px; font-weight:800; color:#e37209; white-space:nowrap;">Open &rarr;</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
function dwmcToggleItem(taskId, periodKey, schedDate, isChecked) {
    jQuery.post("<?php echo base_url('index.php/Dwm/toggle'); ?>", {
        task_id: taskId,
        period_key: periodKey,
        scheduled_date: schedDate,
        checked: isChecked ? 1 : 0
    }, function(res) {
        if (res && res.ok) {
            if (typeof showPage === 'function') showPage('Dwm/checklist');
            else window.location.reload();
        }
    }, 'json');
}
function dwmcSaveNewTask(e) {
    e.preventDefault();
    jQuery.post("<?php echo base_url('index.php/Dwm/save_task'); ?>", jQuery(e.target).serialize(), function(res) {
        if (res && res.ok) {
            if (typeof showPage === 'function') showPage('Dwm/checklist');
            else window.location.reload();
        } else {
            alert((res && res.message) || 'Failed to save task');
        }
    }, 'json');
    return false;
}
</script>
