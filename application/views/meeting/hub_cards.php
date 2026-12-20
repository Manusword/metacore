<?php
$rows = (isset($entries) && is_array($entries)) ? $entries : array();
$today_ymd = date('Y-m-d');
$type_icons = array(
    'Meeting'  => '🤝',
    'Audit'    => '🔍',
    'Work'     => '📋',
    'Reminder' => '🔔',
    'Todo'     => '✅',
);
?>

<?php if (empty($rows)): ?>
    <div class="text-center py-4" style="grid-column:1 / -1; background:var(--erp-surface-raised); border:1px dashed var(--erp-border-strong); border-radius:10px; color:var(--erp-text-muted);">
        <div style="font-size:1.8rem; margin-bottom:4px;">📋</div>
        <div style="font-size:13.5px; font-weight:700; color:var(--erp-text-strong);">No Meetings, Audits, Tasks or Reminders found</div>
        <div style="font-size:11.5px; margin-top:3px;">Use the <strong>Quick Add</strong> bar above for instant To-Do / Reminders, or click <strong>+ New Meeting / Audit</strong> to record multi-point MOMs!</div>
    </div>
<?php else: ?>
    <?php foreach ($rows as $r):
        $mid    = intval($r['mom_id']);
        $etype  = !empty($r['entry_type']) ? $r['entry_type'] : 'Meeting';
        $eicon  = isset($type_icons[$etype]) ? $type_icons[$etype] : '📋';
        $title  = !empty($r['title']) ? $r['title'] : mb_strimwidth((string)($r['review'] ?? ''), 0, 100, '...');
        $status = !empty($r['status']) ? $r['status'] : 'Pending';
        $is_done = ($status === 'Completed');
        $st_cls = ($status === 'Completed') ? 'st-Completed' : (($status === 'Under Process') ? 'st-Process' : 'st-Pending');
        $prio   = !empty($r['priority_label']) ? $r['priority_label'] : 'Normal';
        $tdate  = (!empty($r['target_date']) && $r['target_date'] !== '0000-00-00') ? $r['target_date'] : '';
        $edate  = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? $r['entry_date'] : '';
        $rtime  = trim((string)($r['reminder_time'] ?? ''));
        $pts    = (isset($r['points']) && is_array($r['points'])) ? $r['points'] : array();
        $pt_tot = count($pts);
        $pt_done = 0;
        foreach ($pts as $ptc) {
            if (($ptc['point_status'] ?? '') === 'Completed') $pt_done++;
        }
        $pt_pct = ($pt_tot > 0) ? round(($pt_done / $pt_tot) * 100) : ($is_done ? 100 : 0);

        $due_cls = 'mh-due-ok';
        $due_lbl = $tdate ? date('d M', strtotime($tdate)) : '';
        if ($tdate && !$is_done) {
            if ($tdate < $today_ymd) {
                $due_cls = 'mh-due-over';
                $due_lbl = 'OVER • ' . date('d M', strtotime($tdate));
            } elseif ($tdate === $today_ymd) {
                $due_cls = 'mh-due-today';
                $due_lbl = 'TODAY' . ($rtime ? (' ' . date('h:i A', strtotime($rtime))) : '');
            } elseif ($rtime) {
                $due_lbl .= ' ' . date('h:i A', strtotime($rtime));
            }
        } elseif ($is_done && !empty($r['comp_date']) && $r['comp_date'] !== '0000-00-00') {
            $due_lbl = 'Done ' . date('d M', strtotime($r['comp_date']));
        }
    ?>
    <div class="mh-card type-<?php echo htmlspecialchars($etype, ENT_QUOTES, 'UTF-8'); ?> <?php echo $is_done ? 'is-done' : ''; ?> <?php echo $pt_tot > 0 ? 'has-points' : ''; ?>">
        <div class="mh-card-top">
            <div class="mh-card-left">
                <input type="checkbox" class="mh-main-chk" <?php echo $is_done ? 'checked' : ''; ?> onchange="mhToggleMainStatus(<?php echo $mid; ?>, this.checked)" title="Mark Completed / Pending">
                <div style="flex:1; min-width:0;">
                    <div class="d-flex align-items-center flex-wrap" style="gap:4px;">
                        <span class="mh-pill mh-pill-<?php echo htmlspecialchars($etype, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $eicon . ' ' . htmlspecialchars($etype, ENT_QUOTES, 'UTF-8'); ?></span>
                        <span class="mh-pill mh-prio-<?php echo htmlspecialchars($prio, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($prio, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if ($due_lbl !== ''): ?>
                            <span class="mh-pill <?php echo $due_cls; ?>">📅 <?php echo htmlspecialchars($due_lbl, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                        <?php if ($pt_tot > 0): ?>
                            <span class="mh-pill" style="background:rgba(14,165,233,0.16);color:var(--erp-cyan-bright);border:1px solid rgba(14,165,233,0.4);">
                                ☑ <?php echo $pt_done; ?>/<?php echo $pt_tot; ?> (<?php echo $pt_pct; ?>%)
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($r['reminder_notified_date']) && $r['reminder_notified_date'] === $today_ymd): ?>
                            <span class="mh-pill" style="background:rgba(0,136,204,0.16);color:#0088cc;border:1px solid rgba(0,136,204,0.4);">📲 TG</span>
                        <?php endif; ?>
                    </div>

                    <div class="mh-card-title mt-1"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></div>

                    <?php if (!empty($r['review']) && trim($r['review']) !== trim($title)): ?>
                        <div class="mh-card-desc">
                            <?php echo nl2br(htmlspecialchars($r['review'], ENT_QUOTES, 'UTF-8')); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($r['action_taken'])): ?>
                        <div style="font-size:11px; color:var(--erp-green); margin-top:2px;">
                            <strong>Action:</strong> <?php echo htmlspecialchars($r['action_taken'], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="mh-meta-row">
                        <?php if (!empty($r['resp'])): ?>
                            <span>👤 <strong><?php echo htmlspecialchars($r['resp'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        <?php endif; ?>
                        <?php if (!empty($r['department'])): ?>
                            <span>🏭 <?php echo htmlspecialchars($r['department'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($r['chair_person']) && in_array($etype, array('Meeting', 'Audit'), true)): ?>
                            <span>🎙 <?php echo ($etype === 'Audit' ? 'Auditor' : 'Chair'); ?>: <strong><?php echo htmlspecialchars($r['chair_person'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        <?php endif; ?>
                        <?php if (!empty($r['participants']) && in_array($etype, array('Meeting', 'Audit'), true)): ?>
                            <span>👥 <?php echo htmlspecialchars($r['participants'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                        <?php if ($edate !== ''): ?>
                            <span>🗓 <?php echo date('d M', strtotime($edate)); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Direct Visible Status Select Box + Compact Action Buttons -->
        <div class="mh-card-bar">
            <select class="form-control form-control-sm mh-status-sel <?php echo $st_cls; ?>" onchange="mhChangeStatusSelect(<?php echo $mid; ?>, this.value)" title="Quickly update status">
                <option value="Pending" <?php if ($status === 'Pending') echo 'selected'; ?>>⏳ Pending</option>
                <option value="Under Process" <?php if ($status === 'Under Process') echo 'selected'; ?>>🔄 Process</option>
                <option value="Completed" <?php if ($status === 'Completed') echo 'selected'; ?>>✅ Done</option>
            </select>
            <div class="d-flex align-items-center" style="gap:3px;">
                <button type="button" class="mh-act-btn" onclick="mhSendTodayTelegram(<?php echo $mid; ?>)" title="Send to Telegram" style="color:#0088cc !important; border-color:rgba(0,136,204,0.45);">📲</button>
                <button type="button" class="mh-act-btn" onclick="mhEditEntry(<?php echo $mid; ?>)" title="Edit / Add Points">✏</button>
                <a target="_blank" href="<?php echo base_url('index.php/Meeting/print_mom/' . $mid); ?>" class="mh-act-btn" title="Print">🖨</a>
                <button type="button" class="mh-act-btn danger" onclick="mhDeleteEntry(<?php echo $mid; ?>)" title="Delete">🗑</button>
            </div>
        </div>

        <!-- Multi-Topic / Multi-Point Checklist (Meetings, Audits, or Sub-tasks) -->
        <?php if ($pt_tot > 0): ?>
        <div class="mh-points-box">
            <div class="d-flex align-items-center justify-content-between mb-2" style="gap: 10px;">
                <span style="font-size:11px; font-weight:800; color:#e37209; text-transform:uppercase;">
                    <?php echo ($etype === 'Audit') ? 'Audit Findings / Action Points' : 'Topics / Action Points'; ?>
                </span>
                <div class="d-flex align-items-center" style="gap:8px; width:180px;">
                    <div style="flex:1; height:6px; background:var(--erp-surface-3); border-radius:999px; overflow:hidden;">
                        <div style="width:<?php echo $pt_pct; ?>%; height:100%; background:linear-gradient(90deg, #e37209, #22c55e);"></div>
                    </div>
                    <span style="font-size:11px; font-weight:800; color:var(--erp-text-strong);"><?php echo $pt_pct; ?>%</span>
                </div>
            </div>
            <?php foreach ($pts as $pt):
                $pt_id = intval($pt['id']);
                $pt_is_done = (($pt['point_status'] ?? '') === 'Completed');
                $pt_due = (!empty($pt['target_date']) && $pt['target_date'] !== '0000-00-00') ? date('d M', strtotime($pt['target_date'])) : '';
                $pt_over = (!$pt_is_done && !empty($pt['target_date']) && $pt['target_date'] !== '0000-00-00' && $pt['target_date'] < $today_ymd);
            ?>
            <div class="mh-point-row <?php echo $pt_is_done ? 'pt-done' : ''; ?>">
                <label class="d-flex align-items-start mb-0" style="gap:8px; cursor:pointer; flex:1;">
                    <input type="checkbox" <?php echo $pt_is_done ? 'checked' : ''; ?> onchange="mhTogglePoint(<?php echo $pt_id; ?>, this.checked)" style="width:15px; height:15px; margin-top:2px; accent-color:#16a34a; cursor:pointer;">
                    <div>
                        <span class="mh-pt-txt" style="font-weight:700; color:var(--erp-text-strong);"><?php echo intval($pt['point_no']); ?>. <?php echo htmlspecialchars($pt['topic'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if (!empty($pt['action_plan'])): ?>
                            <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:1px;">→ <?php echo htmlspecialchars($pt['action_plan'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                    </div>
                </label>
                <div class="d-flex align-items-center flex-wrap" style="gap:6px; white-space:nowrap; font-size:11px;">
                    <?php if (!empty($pt['resp_person'])): ?>
                        <span style="color:var(--erp-text-strong); font-weight:600;">👤 <?php echo htmlspecialchars($pt['resp_person'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <?php endif; ?>
                    <?php if ($pt_due !== ''): ?>
                        <span class="mh-pill <?php echo $pt_over ? 'mh-due-over' : 'mh-due-ok'; ?>" style="font-size:10px; padding:1px 6px;"><?php echo $pt_over ? 'Overdue ' : ''; ?><?php echo $pt_due; ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
