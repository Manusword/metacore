<?php
$k = is_array($kpis) ? $kpis : array();
$k_all   = intval($k['total_all'] ?? 0);
$k_open  = intval($k['total_open'] ?? 0);
$k_over  = intval($k['total_overdue'] ?? 0);
$k_today = intval($k['total_today'] ?? 0);
$k_wip   = intval($k['total_wip'] ?? 0);
$k_done  = intval($k['total_done'] ?? 0);
$c_meet  = intval($k['cnt_meeting'] ?? 0);
$c_audit = intval($k['cnt_audit'] ?? 0);
$c_work  = intval($k['cnt_work'] ?? 0);
$c_rem   = intval($k['cnt_reminder'] ?? 0);
$c_todo  = intval($k['cnt_todo'] ?? 0);
$today_ymd = date('Y-m-d');
$cur_user = (string)($this->session->userdata('login_username') ?: '');
?>

<style>
    .mh-wrap { color: var(--erp-text); }
    .mh-header {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--erp-border);
    }
    .mh-header h1 {
        margin: 0; font-size: 1.45rem; font-weight: 800; color: var(--erp-text-strong);
        display: flex; align-items: center; gap: 10px;
    }
    .mh-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }

    /* KPI Strip (Clickable Quick Filters) */
    .mh-kpis {
        display: grid; grid-template-columns: repeat(5, minmax(130px, 1fr)); gap: 10px; margin-bottom: 14px;
    }
    @media (max-width: 960px) { .mh-kpis { grid-template-columns: repeat(2, 1fr); } }
    .mh-kpi {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-left: 4px solid #e37209; border-radius: 9px; padding: 10px 14px;
        cursor: pointer; transition: transform 0.12s ease, border-color 0.15s ease;
    }
    .mh-kpi:hover { transform: translateY(-1px); border-color: #e37209; }
    .mh-kpi.red   { border-left-color: #ef4444; }
    .mh-kpi.amber { border-left-color: #f59e0b; }
    .mh-kpi.cyan  { border-left-color: #0ea5e9; }
    .mh-kpi.green { border-left-color: #22c55e; }
    .mh-kpi-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
    .mh-kpi-val { font-size: 22px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.2; margin-top: 2px; }

    /* 1-Line Quick Add Bar */
    .mh-quick-box {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-left: 4px solid #e37209; border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;
    }
    .mh-quick-lbl {
        font-size: 11px; font-weight: 800; color: #e37209; text-transform: uppercase;
        letter-spacing: 0.4px; margin-bottom: 8px;
    }

    /* Filter & Category Tabs */
    .mh-tabs-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin-bottom: 14px; padding: 10px 12px;
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); border-radius: 10px;
    }
    .mh-cat-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .mh-cat-btn {
        padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong);
        transition: all 0.14s ease;
    }
    .mh-cat-btn:hover { border-color: #e37209; color: #e37209; }
    .mh-cat-btn.active { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }

    /* Cards — Compact Responsive Grid (less scrolling, easy scan) */
    #mhListContainer {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 9px;
        align-items: start;
    }
    .mh-card {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-left: 4px solid #64748b; border-radius: 8px; padding: 8px 10px;
        transition: border-color 0.15s ease;
        display: flex; flex-direction: column; justify-content: space-between;
        min-width: 0;
    }
    .mh-card.has-points {
        grid-column: 1 / -1;
    }
    .mh-card:hover { border-color: #e37209; }
    .mh-card.type-Meeting  { border-left-color: #0284c7; }
    .mh-card.type-Audit    { border-left-color: #dc2626; }
    .mh-card.type-Work     { border-left-color: #e37209; }
    .mh-card.type-Reminder { border-left-color: #d97706; }
    .mh-card.type-Todo     { border-left-color: #16a34a; }
    .mh-card.is-done { opacity: 0.70; }
    .mh-card.is-done .mh-card-title { text-decoration: line-through; color: var(--erp-text-muted); }

    .mh-card-top {
        display: flex; align-items: flex-start; gap: 7px;
    }
    .mh-card-left { display: flex; align-items: flex-start; gap: 7px; flex: 1; min-width: 0; }
    .mh-main-chk {
        width: 16px; height: 16px; margin-top: 2px; accent-color: #16a34a; cursor: pointer; flex-shrink: 0;
    }
    .mh-card-title {
        font-size: 13px; font-weight: 800; color: var(--erp-text-strong); line-height: 1.25;
        word-break: break-word;
    }
    .mh-card-desc {
        font-size: 11.5px; color: var(--erp-text); margin-top: 3px; line-height: 1.35;
        word-break: break-word;
    }
    .mh-meta-row {
        display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 4px;
        font-size: 10.5px; color: var(--erp-text-muted);
    }
    .mh-card-bar {
        display: flex; align-items: center; justify-content: space-between; gap: 5px;
        margin-top: 7px; padding-top: 6px; border-top: 1px dashed var(--erp-border);
        flex-wrap: wrap;
    }
    .mh-status-sel {
        height: 24px !important; padding: 0 6px !important; font-size: 10.5px !important; font-weight: 700 !important;
        border-radius: 5px !important; width: auto !important; min-width: 104px;
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important; cursor: pointer;
    }
    .mh-status-sel.st-Completed { border-color: #16a34a !important; color: #16a34a !important; }
    .mh-status-sel.st-Process   { border-color: #0284c7 !important; color: #0284c7 !important; }
    .mh-status-sel.st-Pending   { border-color: #d97706 !important; color: #d97706 !important; }

    .mh-pill {
        display: inline-flex; align-items: center; gap: 3px; padding: 1px 6px; border-radius: 999px;
        font-size: 9.5px; font-weight: 700; white-space: nowrap;
    }
    .mh-pill-Meeting  { background: rgba(2,132,199,0.16); color: #0284c7; border: 1px solid rgba(2,132,199,0.4); }
    .mh-pill-Audit    { background: rgba(220,38,38,0.16); color: #dc2626; border: 1px solid rgba(220,38,38,0.4); }
    .mh-pill-Work     { background: rgba(227,114,9,0.16); color: #e37209; border: 1px solid rgba(227,114,9,0.4); }
    .mh-pill-Reminder { background: rgba(217,119,6,0.16); color: #d97706; border: 1px solid rgba(217,119,6,0.4); }
    .mh-pill-Todo     { background: rgba(22,163,74,0.16); color: #16a34a; border: 1px solid rgba(22,163,74,0.4); }

    .mh-prio-Urgent { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid #ef4444; }
    .mh-prio-High   { background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid #f59e0b; }
    .mh-prio-Normal { background: var(--erp-surface-2); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong); }
    .mh-prio-Low    { background: var(--erp-surface-2); color: var(--erp-text-muted); border: 1px solid var(--erp-border); }

    .mh-due-over  { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid #ef4444; }
    .mh-due-today { background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid #f59e0b; }
    .mh-due-ok    { background: var(--erp-surface-2); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong); }

    .mh-points-box {
        margin-top: 10px; padding-top: 9px; border-top: 1px dashed var(--erp-border-strong);
    }
    .mh-point-row {
        display: flex; align-items: flex-start; justify-content: space-between; gap: 10px;
        padding: 6px 9px; margin-bottom: 5px; border-radius: 6px;
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        font-size: 12px;
    }
    .mh-point-row.pt-done { opacity: 0.68; }
    .mh-point-row.pt-done .mh-pt-txt { text-decoration: line-through; color: var(--erp-text-muted); }

    .mh-act-btn {
        display: inline-flex; align-items: center; gap: 3px; padding: 2px 6px; border-radius: 5px;
        font-size: 10.5px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong) !important;
        line-height: 1.4;
    }
    .mh-act-btn:hover { border-color: #e37209; color: #e37209 !important; }
    .mh-act-btn.danger:hover { border-color: #ef4444; color: #ef4444 !important; }

    /* Modal Form */
    #mhEntryModal .modal-content {
        background: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);
    }
    #mhEntryModal .modal-header {
        background: var(--erp-surface-alt); border-bottom: 1px solid var(--erp-border-strong);
    }
    #mhEntryModal label { font-size: 0.78rem; font-weight: 700; color: var(--erp-text-label); margin-bottom: 3px; }
    .mh-type-selector { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 12px; }
    .mh-type-chip {
        padding: 7px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong);
    }
    .mh-type-chip.active { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .mh-pt-edit-row {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong);
        border-radius: 7px; padding: 9px 10px; margin-bottom: 8px;
    }

    /* Sticky Notes Board */
    .sn-board-wrap {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);
        border-radius: 10px; padding: 12px 14px; margin-bottom: 14px;
    }
    .sn-board-hdr {
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;
        gap: 8px; margin-bottom: 10px;
    }
    .sn-grid {
        display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px;
    }
    .sn-note {
        border-radius: 8px; padding: 10px 12px 8px; display: flex; flex-direction: column;
        box-shadow: 0 3px 10px rgba(0,0,0,0.16); position: relative; min-height: 155px;
        border: 1px solid rgba(0,0,0,0.12); transition: transform 0.14s ease, box-shadow 0.14s ease;
    }
    .sn-note:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.22); }
    .sn-note.sn-yellow { background: #fef08a; color: #1e293b; border-top: 4px solid #eab308; }
    .sn-note.sn-green  { background: #bbf7d0; color: #14532d; border-top: 4px solid #22c55e; }
    .sn-note.sn-blue   { background: #bae6fd; color: #0c4a6e; border-top: 4px solid #0284c7; }
    .sn-note.sn-orange { background: #fed7aa; color: #7c2d12; border-top: 4px solid #ea580c; }
    .sn-note.sn-pink   { background: #fbcfe8; color: #831843; border-top: 4px solid #db2777; }

    .sn-title-inp {
        width: 100%; border: none; background: transparent !important; outline: none;
        font-size: 13.5px; font-weight: 800; color: #0f172a !important;
        padding: 0 0 4px; margin-bottom: 4px; border-bottom: 1px dashed rgba(15,23,42,0.22);
    }
    .sn-title-inp::placeholder { color: rgba(15,23,42,0.45); font-weight: 600; }
    .sn-body-txt {
        width: 100%; flex: 1; min-height: 86px; border: none; background: transparent !important;
        outline: none; overflow-y: auto; font-size: 12.5px; line-height: 1.48;
        color: #1e293b !important; font-family: inherit; padding: 2px 0; word-break: break-word;
    }
    .sn-body-txt:empty::before { content: attr(data-placeholder); color: rgba(15,23,42,0.48); pointer-events: none; }
    .sn-fmt-bar { display: flex; align-items: center; gap: 4px; margin-bottom: 4px; }
    .sn-fmt-btn {
        width: 22px; height: 20px; border: 1px solid rgba(15,23,42,0.26); border-radius: 3px;
        background: rgba(255,255,255,0.55); color: #0f172a; font-size: 11px; font-weight: 800;
        cursor: pointer; line-height: 1; padding: 0; display: inline-flex; align-items: center; justify-content: center;
    }
    .sn-fmt-btn:hover { background: rgba(255,255,255,0.92); }
    .sn-foot {
        display: flex; justify-content: space-between; align-items: center; gap: 6px;
        margin-top: 6px; padding-top: 6px; border-top: 1px solid rgba(15,23,42,0.12);
    }
    .sn-dots { display: flex; align-items: center; gap: 5px; }
    .sn-dot {
        width: 14px; height: 14px; border-radius: 50%; cursor: pointer;
        border: 1.5px solid rgba(15,23,42,0.35); display: inline-block;
    }
    .sn-dot-yellow { background: #fde047; }
    .sn-dot-green  { background: #4ade80; }
    .sn-dot-blue   { background: #38bdf8; }
    .sn-dot-orange { background: #fb923c; }
    .sn-dot-pink   { background: #f472b6; }
    .sn-icon-btn {
        background: rgba(15,23,42,0.08); border: none; border-radius: 4px; padding: 2px 6px;
        font-size: 11px; font-weight: 700; color: #0f172a; cursor: pointer;
    }
    .sn-icon-btn:hover { background: rgba(15,23,42,0.18); }
    .sn-icon-btn.pinned { background: #0f172a; color: #fef08a; }
    .sn-status-lbl { font-size: 10px; font-weight: 700; color: rgba(15,23,42,0.62); }
</style>

<div class="main-content mh-wrap">
    <!-- Top Header -->
    <div class="mh-header">
        <div>
            <h1>
                <span>📋 Meetings, Audits, Tasks &amp; Reminders</span>
            </h1>
            <div class="mh-sub">Manage daily To-Do lists, Reminders, Factory Tasks, Multi-Topic Meetings (MOM) &amp; Audit Points in one place</div>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
            <button type="button" id="mhTgTodayBtn" class="btn btn-sm font-weight-bold" style="background:#0088cc;color:#fff;padding:7px 12px;border-radius:7px;" onclick="mhSendTodayTelegram(0)" title="Send all today's due reminders & pending work to Telegram now">
                📲 Send Today to Telegram
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#eab308;color:#111;padding:7px 13px;border-radius:7px;" onclick="snCreateNew()">
                📝 + New Sticky
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#0284c7;color:#fff;padding:7px 13px;border-radius:7px;" onclick="openMhModal('Meeting')">
                🤝 + New Meeting (MOM)
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#dc2626;color:#fff;padding:7px 13px;border-radius:7px;" onclick="openMhModal('Audit')">
                🔍 + New Audit
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#7c3aed;color:#fff;padding:7px 12px;border-radius:7px;" onclick="$('#mhIsoCalModal').modal('show')">
                📏 + Calibration
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#0f766e;color:#fff;padding:7px 12px;border-radius:7px;" onclick="$('#mhIsoAudModal').modal('show')">
                🕵 + ISO Audit / MRM
            </button>
            <button type="button" class="btn btn-sm font-weight-bold" style="background:#e37209;color:#fff;padding:7px 14px;border-radius:7px;" onclick="openMhModal('Work')">
                + New Work / Reminder / To-Do
            </button>
        </div>
    </div>

    <!-- Clickable KPI Strip -->
    <div class="mh-kpis">
        <div class="mh-kpi" onclick="mhFilterByStatus('OPEN')">
            <div class="mh-kpi-lbl">Open / Active</div>
            <div class="mh-kpi-val" id="mhKpiOpen"><?php echo $k_open; ?></div>
        </div>
        <div class="mh-kpi red" onclick="mhFilterByStatus('OVERDUE')">
            <div class="mh-kpi-lbl">🔴 Overdue</div>
            <div class="mh-kpi-val" id="mhKpiOverdue" style="color:var(--erp-red);"><?php echo $k_over; ?></div>
        </div>
        <div class="mh-kpi amber" onclick="mhFilterByStatus('TODAY')">
            <div class="mh-kpi-lbl">🔔 Due Today</div>
            <div class="mh-kpi-val" id="mhKpiToday" style="color:var(--erp-amber);"><?php echo $k_today; ?></div>
        </div>
        <div class="mh-kpi cyan" onclick="mhFilterByStatus('Under Process')">
            <div class="mh-kpi-lbl">⏳ In Progress</div>
            <div class="mh-kpi-val" id="mhKpiWip" style="color:var(--erp-cyan-bright);"><?php echo $k_wip; ?></div>
        </div>
        <div class="mh-kpi green" onclick="mhFilterByStatus('Completed')">
            <div class="mh-kpi-lbl">✅ Completed</div>
            <div class="mh-kpi-val" id="mhKpiDone" style="color:var(--erp-green);"><?php echo $k_done; ?></div>
        </div>
    </div>

    <!-- Sticky Notes Board (Just Type & Auto-Save!) -->
    <?php $sn_list = (isset($sticky_notes) && is_array($sticky_notes)) ? $sticky_notes : array(); ?>
    <div class="sn-board-wrap">
        <div class="sn-board-hdr">
            <div class="d-flex align-items-center" style="gap: 8px;">
                <strong style="font-size: 13px; color: var(--erp-text-strong);">📝 Sticky Notes</strong>
                <span class="badge badge-warning text-dark" id="snCountBadge"><?php echo count($sn_list); ?></span>
                <small style="color: var(--erp-text-muted);">Type anything — auto-saves instantly!</small>
            </div>
            <div class="d-flex align-items-center" style="gap: 6px;">
                <button type="button" class="btn btn-sm font-weight-bold" style="background:#eab308; color:#111111; padding:4px 11px; border-radius:6px;" onclick="snCreateNew()">
                    + New Sticky Note
                </button>
            </div>
        </div>
        <div class="sn-grid" id="snGrid">
            <?php if (empty($sn_list)): ?>
                <div id="snEmptyHint" style="grid-column:1/-1; text-align:center; padding:14px; color:var(--erp-text-muted); font-size:12px; border:1px dashed var(--erp-border-strong); border-radius:8px; cursor:pointer;" onclick="snCreateNew()">
                    📝 No sticky notes yet — click <strong>+ New Sticky Note</strong> to jot down a quick note on screen!
                </div>
            <?php else: ?>
                <?php foreach ($sn_list as $sn):
                    $sn_id = intval($sn['id']);
                    $sn_clr = !empty($sn['color']) ? $sn['color'] : 'yellow';
                    $sn_pin = !empty($sn['is_pinned']);
                ?>
                <div class="sn-note sn-<?php echo htmlspecialchars($sn_clr, ENT_QUOTES, 'UTF-8'); ?>" id="sn_card_<?php echo $sn_id; ?>" data-id="<?php echo $sn_id; ?>" data-color="<?php echo htmlspecialchars($sn_clr, ENT_QUOTES, 'UTF-8'); ?>" data-pinned="<?php echo $sn_pin ? '1' : '0'; ?>">
                    <div class="d-flex align-items-center" style="gap:5px; border-bottom:1px dashed rgba(15,23,42,0.22); padding-bottom:4px; margin-bottom:4px;">
                        <input type="text" class="sn-title-inp" style="border-bottom:none; padding:0; margin:0; flex:1; min-width:0;" placeholder="Title (optional)..." value="<?php echo htmlspecialchars((string)($sn['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>" oninput="snScheduleSave(<?php echo $sn_id; ?>)" onblur="snSaveNow(<?php echo $sn_id; ?>)">
                        <div class="sn-fmt-bar" style="margin:0; flex-shrink:0;">
                            <button type="button" class="sn-fmt-btn" title="Bold" onmousedown="event.preventDefault();snExecFmt(<?php echo $sn_id; ?>,'bold');">B</button>
                            <button type="button" class="sn-fmt-btn" title="Cut / Done (Strikethrough)" style="text-decoration:line-through;" onmousedown="event.preventDefault();snExecFmt(<?php echo $sn_id; ?>,'strikeThrough');">S</button>
                            <button type="button" class="sn-fmt-btn" title="Bullet List" onmousedown="event.preventDefault();snExecFmt(<?php echo $sn_id; ?>,'insertUnorderedList');">•</button>
                        </div>
                    </div>
                    <div class="sn-body-txt" contenteditable="true" data-placeholder="Write your note here... (auto-saves)" oninput="snScheduleSave(<?php echo $sn_id; ?>)" onblur="snSaveNow(<?php echo $sn_id; ?>)"><?php echo (string)($sn['content'] ?? ''); ?></div>
                    <div class="sn-foot">
                        <div class="sn-dots">
                            <span class="sn-dot sn-dot-yellow" onclick="snSetColor(<?php echo $sn_id; ?>, 'yellow')" title="Yellow"></span>
                            <span class="sn-dot sn-dot-green"  onclick="snSetColor(<?php echo $sn_id; ?>, 'green')"  title="Green"></span>
                            <span class="sn-dot sn-dot-blue"   onclick="snSetColor(<?php echo $sn_id; ?>, 'blue')"   title="Blue"></span>
                            <span class="sn-dot sn-dot-orange" onclick="snSetColor(<?php echo $sn_id; ?>, 'orange')" title="Orange"></span>
                            <span class="sn-dot sn-dot-pink"   onclick="snSetColor(<?php echo $sn_id; ?>, 'pink')"   title="Pink"></span>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 4px;">
                            <span class="sn-status-lbl" id="sn_st_<?php echo $sn_id; ?>">Saved ✓</span>
                            <button type="button" class="sn-icon-btn <?php echo $sn_pin ? 'pinned' : ''; ?>" onclick="snTogglePin(<?php echo $sn_id; ?>)" title="Pin / Unpin">📌</button>
                            <button type="button" class="sn-icon-btn" onclick="snDelete(<?php echo $sn_id; ?>)" title="Delete Sticky">×</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- 1-Line Super Fast Quick Add Bar (To-Do / Reminder / Work) -->
    <div class="mh-quick-box">
        <div class="mh-quick-lbl">⚡ Quick Add — To-Do / Reminder / Work (1 Click)</div>
        <div class="form-row align-items-center">
            <div class="col-md-2 col-sm-4 mb-1">
                <select id="mhQuickType" class="form-control form-control-sm">
                    <option value="Todo">✅ To-Do</option>
                    <option value="Reminder">🔔 Reminder</option>
                    <option value="Work">📋 Work / Task</option>
                </select>
            </div>
            <div class="col-md-4 col-sm-8 mb-1">
                <input type="text" id="mhQuickTitle" class="form-control form-control-sm" placeholder="Type reminder, task, or to-do item and press Enter..." onkeydown="if(event.key==='Enter'){ event.preventDefault(); mhQuickSave(); }">
            </div>
            <div class="col-md-2 col-sm-4 mb-1">
                <input type="date" id="mhQuickDate" class="form-control form-control-sm" value="<?php echo $today_ymd; ?>" title="Target / Reminder Date">
            </div>
            <div class="col-md-1 col-sm-4 mb-1">
                <select id="mhQuickPrio" class="form-control form-control-sm" title="Priority">
                    <option value="Normal">Normal</option>
                    <option value="High">High</option>
                    <option value="Urgent">Urgent</option>
                    <option value="Low">Low</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-4 mb-1">
                <input type="text" id="mhQuickResp" class="form-control form-control-sm" list="mhUsersList" placeholder="Owner / Resp" value="<?php echo htmlspecialchars($cur_user, ENT_QUOTES, 'UTF-8'); ?>">
            </div>
            <div class="col-md-1 col-sm-12 mb-1">
                <button type="button" id="mhQuickBtn" class="btn btn-sm btn-success btn-block font-weight-bold" onclick="mhQuickSave()">+ Add</button>
            </div>
        </div>
    </div>

    <!-- Category Tabs + Filter Controls -->
    <div class="mh-tabs-bar">
        <div class="mh-cat-tabs" id="mhCatTabs">
            <button type="button" class="mh-cat-btn active" data-type="ALL" onclick="mhFilterByType('ALL', this)">📋 All (<span id="mhCntAll"><?php echo $k_all; ?></span>)</button>
            <button type="button" class="mh-cat-btn" data-type="Meeting" onclick="mhFilterByType('Meeting', this)">🤝 Meetings (<span id="mhCntMeeting"><?php echo $c_meet; ?></span>)</button>
            <button type="button" class="mh-cat-btn" data-type="Audit" onclick="mhFilterByType('Audit', this)">🔍 Audits (<span id="mhCntAudit"><?php echo $c_audit; ?></span>)</button>
            <button type="button" class="mh-cat-btn" data-type="Work" onclick="mhFilterByType('Work', this)">📋 Work (<span id="mhCntWork"><?php echo $c_work; ?></span>)</button>
            <button type="button" class="mh-cat-btn" data-type="Reminder" onclick="mhFilterByType('Reminder', this)">🔔 Reminders (<span id="mhCntReminder"><?php echo $c_rem; ?></span>)</button>
            <button type="button" class="mh-cat-btn" data-type="Todo" onclick="mhFilterByType('Todo', this)">✅ To-Do (<span id="mhCntTodo"><?php echo $c_todo; ?></span>)</button>
        </div>
        <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
            <select id="mhFilterStatus" class="form-control form-control-sm" style="width:130px;" onchange="mhLoadList()">
                <option value="ALL">All Status</option>
                <option value="OPEN">Open Only</option>
                <option value="Pending">Pending</option>
                <option value="Under Process">In Progress</option>
                <option value="Completed">Completed</option>
                <option value="OVERDUE">Overdue</option>
                <option value="TODAY">Due Today</option>
            </select>
            <select id="mhFilterPrio" class="form-control form-control-sm" style="width:115px;" onchange="mhLoadList()">
                <option value="ALL">All Priority</option>
                <option value="Urgent">Urgent</option>
                <option value="High">High</option>
                <option value="Normal">Normal</option>
                <option value="Low">Low</option>
            </select>
            <input type="text" id="mhFilterQ" class="form-control form-control-sm" style="width:200px;" placeholder="🔍 Search topic, owner..." oninput="mhDebounceLoad()">
            <button type="button" class="btn btn-sm btn-secondary" onclick="mhResetFilters()" title="Reset Filters">Reset</button>
        </div>
    </div>

    <!-- Unified Entries List -->
    <div id="mhListContainer">
        <?php $this->load->view('meeting/hub_cards', array('entries' => $entries)); ?>
    </div>
</div>

<!-- Quick ISO Calibration Modal (Saves directly to Iso/calib_save + syncs into Tasks) -->
<div class="modal fade" id="mhIsoCalModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="background:var(--erp-surface-raised);color:var(--erp-text);border:1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background:var(--erp-surface-alt);border-bottom:1px solid var(--erp-border-strong);">
                <h5 class="modal-title font-weight-bold">📏 New Measuring Equipment Calibration (MC-QMS-F-09)</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong);">&times;</button>
            </div>
            <form id="mhIsoCalForm" onsubmit="return mhSaveIsoCal(event);">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Equip Code *</label><input name="equip_code" class="form-control form-control-sm" placeholder="INST-07" required></div>
                        <div class="col-md-5 mb-2"><label style="font-size:11px;font-weight:700;">Instrument Name *</label><input name="equip_name" class="form-control form-control-sm" placeholder="Digital Micrometer" required></div>
                        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Location / Dept</label><input name="location" class="form-control form-control-sm" value="QC Lab"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Calib Date</label><input type="date" name="calib_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Next Due Date</label><input type="date" name="next_due_date" class="form-control form-control-sm"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">NABL Agency</label><input name="agency" class="form-control form-control-sm" value="NABL Lab"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Certificate No.</label><input name="cert_no" class="form-control form-control-sm"></div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--erp-border-strong);">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm" style="background:#7c3aed;color:#fff;font-weight:700;">💾 Save Calibration &amp; Add Reminder</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Quick ISO Audit / MRM Modal (Saves directly to Iso/audit_save + syncs into Tasks) -->
<div class="modal fade" id="mhIsoAudModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" style="background:var(--erp-surface-raised);color:var(--erp-text);border:1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background:var(--erp-surface-alt);border-bottom:1px solid var(--erp-border-strong);">
                <h5 class="modal-title font-weight-bold">🕵 New Internal Audit / MRM Finding (MC-QMS-F-11 / F-12)</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong);">&times;</button>
            </div>
            <form id="mhIsoAudForm" onsubmit="return mhSaveIsoAud(event);">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Record Type</label>
                            <select name="record_type" class="form-control form-control-sm"><option>Internal Audit</option><option>Management Review (MRM)</option><option>External Surveillance</option></select>
                        </div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="audit_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Department</label><input name="department" class="form-control form-control-sm" placeholder="Production / QC"></div>
                        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Clause</label><input name="clause_ref" class="form-control form-control-sm" placeholder="8.5.1"></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Finding Type</label>
                            <select name="finding_type" class="form-control form-control-sm"><option>Conformity</option><option>Observation</option><option>OFI</option><option>Minor NC</option><option>Major NC</option></select>
                        </div>
                        <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:700;">Finding / Discussion Point *</label><input name="finding_text" class="form-control form-control-sm" required></div>
                        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Target Date</label><input type="date" name="target_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                        <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Corrective Action Plan</label><input name="corrective_action" class="form-control form-control-sm"></div>
                        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Auditor</label><input name="auditor" class="form-control form-control-sm"></div>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid var(--erp-border-strong);">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm" style="background:#0f766e;color:#fff;font-weight:700;">💾 Save Audit / MRM &amp; Add Task</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function mhSaveIsoCal(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/calib_save'); ?>', $('#mhIsoCalForm').serialize(), function(r){
        if(r && r.status==='success'){ $('#mhIsoCalModal').modal('hide'); $('#mhIsoCalForm')[0].reset(); if(typeof mhLoadList==='function') mhLoadList(); else location.reload(); }
        else { alert((r && r.message) || 'Error saving calibration'); }
    }, 'json');
    return false;
}
function mhSaveIsoAud(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/audit_save'); ?>', $('#mhIsoAudForm').serialize(), function(r){
        if(r && r.status==='success'){ $('#mhIsoAudModal').modal('hide'); $('#mhIsoAudForm')[0].reset(); if(typeof mhLoadList==='function') mhLoadList(); else location.reload(); }
        else { alert((r && r.message) || 'Error saving audit'); }
    }, 'json');
    return false;
}
</script>

<!-- Autocomplete Datalists -->
<datalist id="mhUsersList">
    <?php foreach ($users as $u): if (!empty($u['username'])): ?>
        <option value="<?php echo htmlspecialchars($u['username'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; endforeach; ?>
</datalist>
<datalist id="mhDeptsList">
    <option value="Production">
    <option value="Quality (QC)">
    <option value="Purchase">
    <option value="Store">
    <option value="Dispatch / Sales">
    <option value="Maintenance">
    <option value="HR / Admin">
    <option value="Accounts">
    <option value="Management">
    <?php foreach ($depts as $d): if (!empty($d['name'])): ?>
        <option value="<?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; endforeach; ?>
</datalist>

<!-- Full Create / Edit Modal (Supports Multi-Topic Meetings, Multi-Point Audits, Work, Reminders & To-Do) -->
<div class="modal fade" id="mhEntryModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 980px;">
        <div class="modal-content">
            <div class="modal-header py-2 px-3 d-flex justify-content-between align-items-center">
                <h5 class="modal-title font-weight-bold mb-0" id="mhModalTitle" style="color:var(--erp-text-strong);">+ New Entry</h5>
                <div class="d-flex align-items-center" style="gap:8px;">
                    <button type="button" id="mhSaveBtn" class="btn btn-sm btn-success px-4 font-weight-bold" onclick="mhSaveFullEntry()">💾 Save</button>
                    <button type="button" class="close ml-1" data-dismiss="modal" style="color:var(--erp-text-strong);"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="mhFormId" value="0">
                <input type="hidden" id="mhFormType" value="Meeting">

                <!-- Type Selector Chips -->
                <div class="mh-type-selector" id="mhModalTypeChips">
                    <button type="button" class="mh-type-chip active" data-type="Meeting" onclick="mhSelectModalType('Meeting')">🤝 Meeting (MOM)</button>
                    <button type="button" class="mh-type-chip" data-type="Audit" onclick="mhSelectModalType('Audit')">🔍 Audit Points</button>
                    <button type="button" class="mh-type-chip" data-type="Work" onclick="mhSelectModalType('Work')">📋 Work / Task</button>
                    <button type="button" class="mh-type-chip" data-type="Reminder" onclick="mhSelectModalType('Reminder')">🔔 Reminder</button>
                    <button type="button" class="mh-type-chip" data-type="Todo" onclick="mhSelectModalType('Todo')">✅ To-Do</button>
                </div>

                <div class="form-row">
                    <div class="col-md-6 form-group mb-2">
                        <label>Title / Subject <span style="color:red;">*</span></label>
                        <input type="text" id="mhTitle" class="form-control form-control-sm" placeholder="e.g. Weekly Production Review / ISO 9001 Internal Audit / Renew Factory License">
                    </div>
                    <div class="col-md-3 form-group mb-2">
                        <label>Department</label>
                        <input type="text" id="mhDept" class="form-control form-control-sm" list="mhDeptsList" placeholder="Production, QC, Store...">
                    </div>
                    <div class="col-md-3 form-group mb-2">
                        <label>Responsible / Owner</label>
                        <input type="text" id="mhResp" class="form-control form-control-sm" list="mhUsersList" placeholder="Person name">
                    </div>

                    <div class="col-md-3 form-group mb-2">
                        <label>Entry / Meeting Date</label>
                        <input type="date" id="mhEntryDate" class="form-control form-control-sm" value="<?php echo $today_ymd; ?>">
                    </div>
                    <div class="col-md-3 form-group mb-2">
                        <label>Target / Reminder Date</label>
                        <input type="date" id="mhTargetDate" class="form-control form-control-sm" value="<?php echo $today_ymd; ?>">
                    </div>
                    <div class="col-md-2 form-group mb-2" id="mhRemTimeWrap">
                        <label>Time (Optional)</label>
                        <input type="time" id="mhRemTime" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 form-group mb-2">
                        <label>Priority</label>
                        <select id="mhPriority" class="form-control form-control-sm">
                            <option value="Normal">Normal</option>
                            <option value="High">High</option>
                            <option value="Urgent">Urgent</option>
                            <option value="Low">Low</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group mb-2">
                        <label>Status</label>
                        <select id="mhStatus" class="form-control form-control-sm">
                            <option value="Pending">Pending</option>
                            <option value="Under Process">In Progress</option>
                            <option value="Completed">Completed</option>
                        </select>
                    </div>

                    <!-- Meeting / Audit Extra Header Fields -->
                    <div class="col-md-4 form-group mb-2 mh-meeting-only">
                        <label id="mhChairLbl">Chairperson / Auditor</label>
                        <input type="text" id="mhChair" class="form-control form-control-sm" list="mhUsersList" placeholder="Name of chair / auditor">
                    </div>
                    <div class="col-md-8 form-group mb-2 mh-meeting-only">
                        <label id="mhPartLbl">Participants / Attendees</label>
                        <input type="text" id="mhParticipants" class="form-control form-control-sm" placeholder="Comma separated names (e.g. Production Head, QC Incharge, Store Manager)">
                    </div>

                    <div class="col-md-6 form-group mb-2">
                        <label>Summary / Notes</label>
                        <textarea id="mhReview" class="form-control form-control-sm" rows="2" placeholder="Overall summary, agenda, or note..."></textarea>
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label>Action Taken / Management Remarks</label>
                        <textarea id="mhActionTaken" class="form-control form-control-sm" rows="2" placeholder="Action taken, decision, or closure note..."></textarea>
                    </div>
                </div>

                <!-- Dynamic Multi-Topic / Multi-Point Builder -->
                <div class="mt-2 pt-2" style="border-top: 1px solid var(--erp-border-strong);">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap" style="gap:8px;">
                        <div>
                            <strong id="mhPointsSecTitle" style="font-size:0.84rem; color:#e37209; text-transform:uppercase;">
                                📌 Topics / Action Points / Checklist Items
                            </strong>
                            <small style="color:var(--erp-text-muted); margin-left:6px;">(Add as many topics, audit points, or sub-tasks as needed)</small>
                        </div>
                        <button type="button" class="btn btn-sm font-weight-bold" style="background:#e37209;color:#fff;" onclick="mhAddPointRow()">
                            + Add Topic / Point
                        </button>
                    </div>
                    <div id="mhPointsContainer"></div>
                </div>

                <div id="mhFormErr" class="alert alert-danger py-2 mt-2 mb-0" style="display:none; font-size:0.83rem; font-weight:600;"></div>
            </div>
            <div class="modal-footer py-2 px-3" style="border-top:1px solid var(--erp-border-strong);">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm btn-success px-4 font-weight-bold" onclick="mhSaveFullEntry()">💾 Save Entry</button>
            </div>
        </div>
    </div>
</div>

<script>
var mhState = { entry_type: 'ALL', timer: null };

function mhEsc(str) {
    return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function mhRefreshKpis() {
    jQuery.get("<?php echo base_url('index.php/Meeting/get_kpis_ajax'); ?>", function(resp) {
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (!res || !res.kpis) return;
        var k = res.kpis;
        $('#mhKpiOpen').text(k.total_open || 0);
        $('#mhKpiOverdue').text(k.total_overdue || 0);
        $('#mhKpiToday').text(k.total_today || 0);
        $('#mhKpiWip').text(k.total_wip || 0);
        $('#mhKpiDone').text(k.total_done || 0);
        $('#mhCntAll').text(k.total_all || 0);
        $('#mhCntMeeting').text(k.cnt_meeting || 0);
        $('#mhCntAudit').text(k.cnt_audit || 0);
        $('#mhCntWork').text(k.cnt_work || 0);
        $('#mhCntReminder').text(k.cnt_reminder || 0);
        $('#mhCntTodo').text(k.cnt_todo || 0);
    });
}

function mhLoadList() {
    jQuery.post("<?php echo base_url('index.php/Meeting/list_ajax'); ?>", {
        entry_type: mhState.entry_type,
        status: $('#mhFilterStatus').val(),
        priority: $('#mhFilterPrio').val(),
        q: $.trim($('#mhFilterQ').val() || '')
    }, function(html) {
        $('#mhListContainer').html(html);
        mhRefreshKpis();
    });
}

function mhDebounceLoad() {
    clearTimeout(mhState.timer);
    mhState.timer = setTimeout(mhLoadList, 250);
}

function mhFilterByType(type, btn) {
    mhState.entry_type = type;
    $('#mhCatTabs .mh-cat-btn').removeClass('active');
    if (btn) $(btn).addClass('active');
    mhLoadList();
}

function mhFilterByStatus(st) {
    $('#mhFilterStatus').val(st);
    mhLoadList();
}

function mhResetFilters() {
    mhState.entry_type = 'ALL';
    $('#mhCatTabs .mh-cat-btn').removeClass('active');
    $('#mhCatTabs .mh-cat-btn[data-type="ALL"]').addClass('active');
    $('#mhFilterStatus').val('ALL');
    $('#mhFilterPrio').val('ALL');
    $('#mhFilterQ').val('');
    mhLoadList();
}

function mhQuickSave() {
    var title = $.trim($('#mhQuickTitle').val() || '');
    if (!title) {
        $('#mhQuickTitle').focus();
        return;
    }
    $('#mhQuickBtn').prop('disabled', true).text('...');
    jQuery.post("<?php echo base_url('index.php/Meeting/quick_add'); ?>", {
        entry_type: $('#mhQuickType').val(),
        title: title,
        target_date: $('#mhQuickDate').val(),
        priority: $('#mhQuickPrio').val(),
        resp: $.trim($('#mhQuickResp').val() || '')
    }, function(resp) {
        $('#mhQuickBtn').prop('disabled', false).text('+ Add');
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (res && res.status === 'success') {
            $('#mhQuickTitle').val('').focus();
            if (typeof fun_message === 'function') fun_message('success', 'Added', res.message, 'toast-bottom-right');
            mhLoadList();
        } else {
            alert((res && res.message) ? res.message : 'Unable to add item.');
        }
    }).fail(function() {
        $('#mhQuickBtn').prop('disabled', false).text('+ Add');
        alert('Server error while saving.');
    });
}

function mhSelectModalType(t) {
    $('#mhFormType').val(t);
    $('#mhModalTypeChips .mh-type-chip').removeClass('active');
    $('#mhModalTypeChips .mh-type-chip[data-type="' + t + '"]').addClass('active');
    var showMeet = (t === 'Meeting' || t === 'Audit');
    $('.mh-meeting-only').toggle(showMeet);
    if (t === 'Audit') {
        $('#mhChairLbl').text('Auditor / Lead Assessor');
        $('#mhPartLbl').text('Auditee / Department Team');
        $('#mhPointsSecTitle').text('🔍 Audit Findings / NC Points');
    } else if (t === 'Meeting') {
        $('#mhChairLbl').text('Chairperson');
        $('#mhPartLbl').text('Participants / Attendees');
        $('#mhPointsSecTitle').text('🤝 Meeting Topics & Action Points');
    } else {
        $('#mhPointsSecTitle').text('📌 Sub-Tasks / Checklist Points (Optional)');
    }
}

function mhAddPointRow(pt) {
    pt = pt || {};
    var idx = $('#mhPointsContainer .mh-pt-edit-row').length + 1;
    var st = pt.point_status || 'Pending';
    var tdate = (pt.target_date && pt.target_date !== '0000-00-00') ? pt.target_date : ($('#mhTargetDate').val() || '<?php echo $today_ymd; ?>');
    var html = '<div class="mh-pt-edit-row">'
        + '<div class="form-row align-items-center">'
        + '  <div class="col-md-4 mb-1"><input type="text" class="form-control form-control-sm mh-pt-topic" placeholder="Point #' + idx + ' — Topic / Audit Point / Sub-task *" value="' + mhEsc(pt.topic) + '"></div>'
        + '  <div class="col-md-3 mb-1"><input type="text" class="form-control form-control-sm mh-pt-action" placeholder="Action Plan / Resolution" value="' + mhEsc(pt.action_plan) + '"></div>'
        + '  <div class="col-md-2 mb-1"><input type="text" class="form-control form-control-sm mh-pt-resp" list="mhUsersList" placeholder="Owner" value="' + mhEsc(pt.resp_person || $('#mhResp').val()) + '"></div>'
        + '  <div class="col-md-1 mb-1"><input type="date" class="form-control form-control-sm mh-pt-date" value="' + mhEsc(tdate) + '"></div>'
        + '  <div class="col-md-1 mb-1"><select class="form-control form-control-sm mh-pt-status">'
        + '    <option value="Pending"' + (st === 'Pending' ? ' selected' : '') + '>Pending</option>'
        + '    <option value="Under Process"' + (st === 'Under Process' ? ' selected' : '') + '>WIP</option>'
        + '    <option value="Completed"' + (st === 'Completed' ? ' selected' : '') + '>Done</option>'
        + '  </select></div>'
        + '  <div class="col-md-1 mb-1 text-right"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="$(this).closest(\'.mh-pt-edit-row\').remove();" title="Remove Point">&times;</button></div>'
        + '</div></div>';
    $('#mhPointsContainer').append(html);
}

function openMhModal(defaultType) {
    $('#mhFormErr').hide().text('');
    $('#mhFormId').val('0');
    $('#mhModalTitle').text('+ New ' + (defaultType || 'Entry'));
    $('#mhTitle').val('');
    $('#mhDept').val('');
    $('#mhResp').val('<?php echo htmlspecialchars($cur_user, ENT_QUOTES, 'UTF-8'); ?>');
    $('#mhEntryDate').val('<?php echo $today_ymd; ?>');
    $('#mhTargetDate').val('<?php echo $today_ymd; ?>');
    $('#mhRemTime').val('');
    $('#mhPriority').val('Normal');
    $('#mhStatus').val('Pending');
    $('#mhChair').val('<?php echo htmlspecialchars($cur_user, ENT_QUOTES, 'UTF-8'); ?>');
    $('#mhParticipants').val('');
    $('#mhReview').val('');
    $('#mhActionTaken').val('');
    $('#mhPointsContainer').empty();

    var t = defaultType || 'Meeting';
    mhSelectModalType(t);
    if (t === 'Meeting' || t === 'Audit') {
        mhAddPointRow({});
        mhAddPointRow({});
    }
    $('#mhEntryModal').modal('show');
    setTimeout(function(){ $('#mhTitle').focus(); }, 250);
}

function mhEditEntry(id) {
    $('#mhFormErr').hide().text('');
    jQuery.get("<?php echo base_url('index.php/Meeting/get_entry/'); ?>" + id, function(resp) {
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (!res || res.status !== 'success' || !res.data) {
            alert('Unable to load record.');
            return;
        }
        var d = res.data;
        $('#mhFormId').val(d.mom_id);
        $('#mhModalTitle').text('✏ Edit ' + (d.entry_type || 'Entry') + ' #' + d.mom_id);
        mhSelectModalType(d.entry_type || 'Meeting');
        $('#mhTitle').val(d.title || '');
        $('#mhDept').val(d.department || '');
        $('#mhResp').val(d.resp || '');
        $('#mhEntryDate').val((d.entry_date && d.entry_date !== '0000-00-00') ? d.entry_date : '<?php echo $today_ymd; ?>');
        $('#mhTargetDate').val((d.target_date && d.target_date !== '0000-00-00') ? d.target_date : '<?php echo $today_ymd; ?>');
        $('#mhRemTime').val(d.reminder_time || '');
        $('#mhPriority').val(d.priority_label || 'Normal');
        $('#mhStatus').val(d.status || 'Pending');
        $('#mhChair').val(d.chair_person || '');
        $('#mhParticipants').val(d.participants || '');
        $('#mhReview').val(d.review || '');
        $('#mhActionTaken').val(d.action_taken || '');
        $('#mhPointsContainer').empty();
        if (d.points && d.points.length) {
            for (var i = 0; i < d.points.length; i++) {
                mhAddPointRow(d.points[i]);
            }
        }
        $('#mhEntryModal').modal('show');
    });
}

function mhSaveFullEntry() {
    var title = $.trim($('#mhTitle').val() || '');
    if (!title) {
        $('#mhFormErr').text('Please enter a Title / Subject.').show();
        $('#mhTitle').focus();
        return;
    }
    var points = [];
    $('#mhPointsContainer .mh-pt-edit-row').each(function() {
        var topic = $.trim($(this).find('.mh-pt-topic').val() || '');
        if (topic !== '') {
            points.push({
                topic: topic,
                action_plan: $.trim($(this).find('.mh-pt-action').val() || ''),
                resp_person: $.trim($(this).find('.mh-pt-resp').val() || ''),
                target_date: $(this).find('.mh-pt-date').val() || '',
                point_status: $(this).find('.mh-pt-status').val() || 'Pending'
            });
        }
    });

    $('#mhSaveBtn').prop('disabled', true).text('Saving...');
    jQuery.post("<?php echo base_url('index.php/Meeting/save_entry'); ?>", {
        mom_id: $('#mhFormId').val(),
        entry_type: $('#mhFormType').val(),
        title: title,
        department: $.trim($('#mhDept').val() || ''),
        resp: $.trim($('#mhResp').val() || ''),
        entry_date: $('#mhEntryDate').val(),
        target_date: $('#mhTargetDate').val(),
        reminder_time: $('#mhRemTime').val(),
        priority_label: $('#mhPriority').val(),
        status: $('#mhStatus').val(),
        chair_person: $.trim($('#mhChair').val() || ''),
        participants: $.trim($('#mhParticipants').val() || ''),
        review: $.trim($('#mhReview').val() || ''),
        action_taken: $.trim($('#mhActionTaken').val() || ''),
        points_json: JSON.stringify(points)
    }, function(resp) {
        $('#mhSaveBtn').prop('disabled', false).text('💾 Save');
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (res && res.status === 'success') {
            $('#mhEntryModal').modal('hide');
            if (typeof fun_message === 'function') fun_message('success', 'Saved', res.message, 'toast-bottom-right');
            mhLoadList();
        } else {
            $('#mhFormErr').text((res && res.message) ? res.message : 'Save failed.').show();
        }
    }).fail(function() {
        $('#mhSaveBtn').prop('disabled', false).text('💾 Save');
        $('#mhFormErr').text('Server error while saving.').show();
    });
}

function mhToggleMainStatus(momId, isChecked) {
    var newSt = isChecked ? 'Completed' : 'Pending';
    jQuery.post("<?php echo base_url('index.php/Meeting/toggle_status'); ?>", { mom_id: momId, status: newSt }, function() {
        mhLoadList();
    });
}

function mhChangeStatusSelect(momId, newSt) {
    jQuery.post("<?php echo base_url('index.php/Meeting/toggle_status'); ?>", { mom_id: momId, status: newSt }, function() {
        mhLoadList();
    });
}

function mhTogglePoint(pointId, isChecked) {
    var newSt = isChecked ? 'Completed' : 'Pending';
    jQuery.post("<?php echo base_url('index.php/Meeting/toggle_point_status'); ?>", { point_id: pointId, point_status: newSt }, function() {
        mhLoadList();
    });
}

function mhDeleteEntry(momId) {
    if (!window.confirm('Delete this entry and all its points permanently?')) return;
    jQuery.post("<?php echo base_url('index.php/Meeting/delete_entry'); ?>", { mom_id: momId }, function() {
        mhLoadList();
    });
}

function mhSendTodayTelegram(momId) {
    var $btn = momId ? null : $('#mhTgTodayBtn');
    if ($btn) $btn.prop('disabled', true).text('⏳ Sending...');
    jQuery.post("<?php echo base_url('index.php/Meeting/send_today_telegram'); ?>", { mom_id: momId || 0 }, function(resp) {
        if ($btn) $btn.prop('disabled', false).text('📲 Send Today to Telegram');
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (res && res.ok) {
            var msg = res.message || 'Sent to Telegram!';
            if (typeof fun_message === 'function') fun_message('success', 'Telegram', msg, 'toast-bottom-right');
            else alert(msg);
            if (res.sent_count > 0) mhLoadList();
        } else {
            alert((res && res.error) ? res.error : 'Unable to send Telegram notification.');
        }
    }).fail(function() {
        if ($btn) $btn.prop('disabled', false).text('📲 Send Today to Telegram');
        alert('Server error while sending Telegram message.');
    });
}

/* ---------------- STICKY NOTES (INSTANT AUTO-SAVE) ---------------- */
var snTimers = {};
var snPaletteCycle = ['yellow', 'blue', 'green', 'orange', 'pink'];

function snUpdateCount() {
    var cnt = $('#snGrid .sn-note').length;
    $('#snCountBadge').text(cnt);
    if (cnt === 0 && !$('#snEmptyHint').length) {
        $('#snGrid').html('<div id="snEmptyHint" style="grid-column:1/-1; text-align:center; padding:14px; color:var(--erp-text-muted); font-size:12px; border:1px dashed var(--erp-border-strong); border-radius:8px; cursor:pointer;" onclick="snCreateNew()">📝 No sticky notes yet — click <strong>+ New Sticky Note</strong> to jot down a quick note on screen!</div>');
    }
}

function snBuildCardHtml(note) {
    var id = parseInt(note.id, 10);
    var clr = note.color || 'yellow';
    var pin = parseInt(note.is_pinned || 0, 10) ? 1 : 0;
    return '<div class="sn-note sn-' + mhEsc(clr) + '" id="sn_card_' + id + '" data-id="' + id + '" data-color="' + mhEsc(clr) + '" data-pinned="' + pin + '">'
        + '<div class="d-flex align-items-center" style="gap:5px; border-bottom:1px dashed rgba(15,23,42,0.22); padding-bottom:4px; margin-bottom:4px;">'
        + '  <input type="text" class="sn-title-inp" style="border-bottom:none; padding:0; margin:0; flex:1; min-width:0;" placeholder="Title (optional)..." value="' + mhEsc(note.title || '') + '" oninput="snScheduleSave(' + id + ')" onblur="snSaveNow(' + id + ')">'
        + '  <div class="sn-fmt-bar" style="margin:0; flex-shrink:0;">'
        + '    <button type="button" class="sn-fmt-btn" title="Bold" onmousedown="event.preventDefault();snExecFmt(' + id + ',\'bold\');">B</button>'
        + '    <button type="button" class="sn-fmt-btn" title="Cut / Done (Strikethrough)" style="text-decoration:line-through;" onmousedown="event.preventDefault();snExecFmt(' + id + ',\'strikeThrough\');">S</button>'
        + '    <button type="button" class="sn-fmt-btn" title="Bullet List" onmousedown="event.preventDefault();snExecFmt(' + id + ',\'insertUnorderedList\');">•</button>'
        + '  </div>'
        + '</div>'
        + '<div class="sn-body-txt" contenteditable="true" data-placeholder="Write your note here... (auto-saves)" oninput="snScheduleSave(' + id + ')" onblur="snSaveNow(' + id + ')">' + (note.content || '') + '</div>'
        + '<div class="sn-foot">'
        + '  <div class="sn-dots">'
        + '    <span class="sn-dot sn-dot-yellow" onclick="snSetColor(' + id + ', \'yellow\')" title="Yellow"></span>'
        + '    <span class="sn-dot sn-dot-green"  onclick="snSetColor(' + id + ', \'green\')"  title="Green"></span>'
        + '    <span class="sn-dot sn-dot-blue"   onclick="snSetColor(' + id + ', \'blue\')"   title="Blue"></span>'
        + '    <span class="sn-dot sn-dot-orange" onclick="snSetColor(' + id + ', \'orange\')" title="Orange"></span>'
        + '    <span class="sn-dot sn-dot-pink"   onclick="snSetColor(' + id + ', \'pink\')"   title="Pink"></span>'
        + '  </div>'
        + '  <div class="d-flex align-items-center" style="gap:4px;">'
        + '    <span class="sn-status-lbl" id="sn_st_' + id + '">New</span>'
        + '    <button type="button" class="sn-icon-btn' + (pin ? ' pinned' : '') + '" onclick="snTogglePin(' + id + ')" title="Pin / Unpin">📌</button>'
        + '    <button type="button" class="sn-icon-btn" onclick="snDelete(' + id + ')" title="Delete Sticky">×</button>'
        + '  </div>'
        + '</div></div>';
}

function snCreateNew() {
    var nextClr = snPaletteCycle[$('#snGrid .sn-note').length % snPaletteCycle.length];
    jQuery.post("<?php echo base_url('index.php/Meeting/sticky_create'); ?>", { color: nextClr }, function(resp) {
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (res && res.status === 'success' && res.note) {
            $('#snEmptyHint').remove();
            var $card = $(snBuildCardHtml(res.note));
            $('#snGrid').prepend($card);
            snUpdateCount();
            $card.find('.sn-body-txt').focus();
        }
    });
}

function snScheduleSave(id) {
    $('#sn_st_' + id).text('Typing...');
    clearTimeout(snTimers[id]);
    snTimers[id] = setTimeout(function() { snSaveNow(id); }, 550);
}

function snExecFmt(id, cmd) {
    document.execCommand(cmd, false, null);
    snScheduleSave(id);
}

function snSaveNow(id) {
    clearTimeout(snTimers[id]);
    var $c = $('#sn_card_' + id);
    if (!$c.length) return;
    $('#sn_st_' + id).text('Saving...');
    jQuery.post("<?php echo base_url('index.php/Meeting/sticky_save'); ?>", {
        id: id,
        title: $c.find('.sn-title-inp').val(),
        content: $c.find('.sn-body-txt').html(),
        color: $c.attr('data-color') || 'yellow',
        is_pinned: $c.attr('data-pinned') || '0'
    }, function(resp) {
        var res = (typeof resp === 'string') ? JSON.parse(resp) : resp;
        if (res && res.status === 'success') {
            $('#sn_st_' + id).text('Saved ✓');
        } else {
            $('#sn_st_' + id).text('Error');
        }
    });
}

function snSetColor(id, clr) {
    var $c = $('#sn_card_' + id);
    if (!$c.length) return;
    $c.removeClass('sn-yellow sn-green sn-blue sn-orange sn-pink').addClass('sn-' + clr).attr('data-color', clr);
    snSaveNow(id);
}

function snTogglePin(id) {
    var $c = $('#sn_card_' + id);
    if (!$c.length) return;
    var nextPin = ($c.attr('data-pinned') === '1') ? 0 : 1;
    $c.attr('data-pinned', String(nextPin));
    $c.find('.sn-icon-btn').first().toggleClass('pinned', nextPin === 1);
    if (nextPin === 1) {
        $('#snGrid').prepend($c);
    }
    snSaveNow(id);
}

function snDelete(id) {
    if (!window.confirm('Delete this sticky note?')) return;
    clearTimeout(snTimers[id]);
    jQuery.post("<?php echo base_url('index.php/Meeting/sticky_delete'); ?>", { id: id }, function() {
        $('#sn_card_' + id).remove();
        snUpdateCount();
    });
}

<?php if (!empty($auto_edit_id)): ?>
setTimeout(function(){ mhEditEntry(<?php echo intval($auto_edit_id); ?>); }, 250);
<?php endif; ?>
</script>
