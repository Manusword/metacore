<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$sel_date  = !empty($check_date) ? $check_date : date('Y-m-d');
$sel_month = substr($sel_date, 0, 7);
$day_num   = intval(date('j', strtotime($sel_date)));
$dow_num   = intval(date('N', strtotime($sel_date))); // 1=Mon .. 7=Sun
$is_tpm_due = ($day_num === 1 || $day_num === 15);
$sel_shift = ($shift === 'B') ? 'B' : 'A';
$prev_date = date('Y-m-d', strtotime('-1 day', strtotime($sel_date)));
$next_date = date('Y-m-d', strtotime('+1 day', strtotime($sel_date)));
$mcs       = (isset($machines) && is_array($machines)) ? $machines : array();
$emps      = (isset($employees) && is_array($employees)) ? $employees : array();
$cmap      = (isset($cell_map) && is_array($cell_map)) ? $cell_map : array();

// Check if TPM already has saved cells today so we auto-expand it if saved or due on 1st/15th
$has_tpm_saved = false;
foreach ($cmap as $ck => $cv) {
    if (strpos($ck, 'tpm|') === 0) { $has_tpm_saved = true; break; }
}
$expand_tpm = ($is_tpm_due || $has_tpm_saved);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Date-Wise All-Machine Daily Check Entry — <?php echo htmlspecialchars(date('d M Y', strtotime($sel_date)) . ' (Shift ' . $sel_shift . ')'); ?></title>
<style>
    :root {
        --bg: #f1f5f9;
        --surface: #ffffff;
        --surface-2: #f8fafc;
        --surface-3: #e2e8f0;
        --text: #0f172a;
        --muted: #475569;
        --border: #cbd5e1;
        --border-strong: #94a3b8;
        --ok-bg: #dcfce7;
        --ok-fg: #15803d;
        --ok-bd: #86efac;
        --ng-bg: #fee2e2;
        --ng-fg: #b91c1c;
        --ng-bd: #fca5a5;
        --off-bg: #e2e8f0;
        --off-fg: #475569;
        --off-bd: #cbd5e1;
        --empty-bg: #ffffff;
        --accent: #0284c7;
    }
    html[data-theme="dark"] {
        --bg: #0b1120;
        --surface: #111827;
        --surface-2: #1e293b;
        --surface-3: #334155;
        --text: #f1f5f9;
        --muted: #94a3b8;
        --border: #334155;
        --border-strong: #475569;
        --ok-bg: rgba(22, 163, 74, 0.24);
        --ok-fg: #4ade80;
        --ok-bd: rgba(74, 222, 128, 0.45);
        --ng-bg: rgba(220, 38, 38, 0.28);
        --ng-fg: #fca5a5;
        --ng-bd: rgba(248, 113, 113, 0.55);
        --off-bg: rgba(100, 116, 139, 0.24);
        --off-fg: #cbd5e1;
        --off-bd: rgba(148, 163, 184, 0.35);
        --empty-bg: #0f172a;
        --accent: #38bdf8;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: var(--bg); color: var(--text);
        font-family: 'Segoe UI', 'Nirmala UI', system-ui, -apple-system, sans-serif;
        font-size: 12.5px;
    }

    /* Sticky Top Control Header */
    .top-bar {
        position: sticky; top: 0; z-index: 60;
        background: #0f172a; color: #f8fafc;
        border-bottom: 2px solid #0284c7;
        padding: 10px 16px;
        box-shadow: 0 4px 16px rgba(0,0,0,0.25);
    }
    .top-row-1 {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;
    }
    .top-row-2 {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        margin-top: 8px; padding-top: 8px; border-top: 1px solid #1e293b;
    }
    .brand-title { font-size: 15px; font-weight: 800; letter-spacing: 0.2px; display: flex; align-items: center; gap: 8px; }
    .ctrl-group { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .ctrl-input, .ctrl-select {
        background: #1e293b; color: #fff; border: 1px solid #475569;
        border-radius: 6px; padding: 5px 9px; font-size: 12.5px; font-weight: 600;
    }
    .btn {
        border: none; border-radius: 6px; padding: 6px 12px; font-size: 12px; font-weight: 700;
        cursor: pointer; display: inline-flex; align-items: center; gap: 5px; text-decoration: none;
        transition: transform 0.08s ease, opacity 0.12s ease;
    }
    .btn:active { transform: scale(0.98); }
    .btn-nav { background: #1e293b; color: #e2e8f0; border: 1px solid #475569; padding: 5px 9px; }
    .btn-nav:hover { background: #334155; color: #fff; }
    .btn-shift { background: #1e293b; color: #cbd5e1; border: 1px solid #475569; padding: 5px 11px; }
    .btn-shift.active { background: #0284c7; color: #fff; border-color: #38bdf8; }
    .btn-all-ok { background: #16a34a; color: #fff; }
    .btn-all-ok:hover { background: #15803d; }
    .btn-save {
        background: linear-gradient(135deg, #ea580c, #d97706); color: #fff;
        padding: 7px 18px; font-size: 13px; font-weight: 800;
        box-shadow: 0 2px 10px rgba(234, 88, 12, 0.45);
    }
    .btn-save:hover { opacity: 0.94; }
    .btn-link-out {
        background: #1e293b; color: #93c5fd; border: 1px solid #334155;
        padding: 4px 9px; font-size: 11px; font-weight: 700; border-radius: 5px; text-decoration: none;
    }
    .btn-link-out:hover { background: #334155; color: #fff; }

    .container-wrap { padding: 12px 14px 36px; max-width: 100%; }

    /* Machine Quick Running/Off Strip */
    .mc-status-card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
        padding: 10px 12px; margin-bottom: 12px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    }
    .mc-pill-wrap { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 7px; }
    .mc-pill {
        border-radius: 7px; padding: 5px 10px; font-size: 11.5px; font-weight: 700;
        cursor: pointer; user-select: none; display: inline-flex; align-items: center; gap: 6px;
        border: 1px solid var(--border-strong); background: var(--surface-2); color: var(--text);
        transition: all 0.1s ease;
    }
    .mc-pill.is-ok {
        border-color: var(--ok-bd); background: var(--ok-bg); color: var(--ok-fg);
    }
    .mc-pill.is-ng {
        border-color: var(--ng-bd); background: var(--ng-bg); color: var(--ng-fg);
    }
    .mc-pill.is-off {
        border-color: var(--off-bd); background: var(--off-bg); color: var(--off-fg);
        text-decoration: line-through; opacity: 0.88;
    }
    .mc-mini-btn.st-ok { color: var(--ok-fg); border-color: var(--ok-bd); }
    .mc-mini-btn.st-ng { color: var(--ng-fg); border-color: var(--ng-bd); }
    .mc-mini-btn.st-off { color: var(--off-fg); }
    .mc-mini-btn.st-clr { color: var(--muted); }

    /* Section Cards & Matrix Tables */
    .sheet-card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 10px;
        margin-bottom: 14px; overflow: hidden;
        box-shadow: 0 1px 4px rgba(0,0,0,0.05);
    }
    .sheet-hdr {
        padding: 9px 14px; display: flex; align-items: center; justify-content: space-between;
        flex-wrap: wrap; gap: 8px; background: var(--surface-2);
        border-bottom: 1px solid var(--border);
    }
    .sheet-title { font-size: 13.5px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .sheet-sub { font-size: 11px; color: var(--muted); font-weight: 600; margin-top: 1px; }

    .matrix-scroll { overflow-x: auto; width: 100%; }
    table.matrix {
        width: 100%; border-collapse: collapse; font-size: 11.8px; min-width: 980px;
    }
    table.matrix th, table.matrix td {
        border: 1px solid var(--border); padding: 4px 5px; vertical-align: middle;
    }
    table.matrix thead th {
        background: var(--surface-2); color: var(--text); font-weight: 800; text-align: center;
        font-size: 11px; line-height: 1.25; position: sticky; top: 0;
    }
    table.matrix td.col-sno {
        width: 36px; text-align: center; font-weight: 800; cursor: pointer;
        background: var(--surface-2); user-select: none;
    }
    table.matrix td.col-work {
        min-width: 260px; max-width: 340px; font-weight: 600; line-height: 1.3;
        padding: 5px 8px; cursor: pointer;
    }
    table.matrix td.col-work:hover, table.matrix td.col-sno:hover {
        background: rgba(2, 132, 199, 0.08);
    }
    .mc-th-name { display: block; font-weight: 800; font-size: 11px; white-space: nowrap; }
    .mc-th-stage { display: block; font-size: 9.5px; color: var(--muted); font-weight: 600; white-space: nowrap; }
    .mc-col-actions { display: inline-flex; gap: 3px; margin-top: 3px; flex-wrap: wrap; justify-content: center; }
    .mc-mini-btn {
        border: 1px solid var(--border-strong); background: var(--surface); color: var(--text);
        border-radius: 4px; font-size: 9.5px; font-weight: 800; padding: 1px 5px; cursor: pointer; line-height: 1.25;
    }
    .mc-mini-btn:hover { border-color: var(--accent); color: var(--accent); }
    .mc-mini-btn.cp-btn { color: var(--accent); border-color: rgba(2, 132, 199, 0.45); }
    .mc-mini-btn.undo-btn {
        display: none; background: #e0f2fe; color: #0369a1; border-color: #38bdf8; font-weight: 900;
    }
    html[data-theme="dark"] .mc-mini-btn.undo-btn {
        background: rgba(56, 189, 248, 0.22); color: #7dd3fc; border-color: #38bdf8;
    }
    td.col-row-act {
        width: 74px; min-width: 72px; text-align: center; white-space: nowrap;
        background: var(--surface-2); padding: 3px 4px !important;
    }
    .pill-mini-act {
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 4px; padding: 0 5px; font-size: 10.5px; font-weight: 900;
        border: 1px solid rgba(2,132,199,0.45); background: var(--surface); color: var(--accent);
        margin-left: 2px; cursor: pointer; line-height: 1.35;
    }
    .pill-mini-act:hover { background: var(--accent); color: #fff; }
    .pill-mini-act.undo { display: none; background: #fef3c7; color: #b45309; border-color: #f59e0b; }
    html[data-theme="dark"] .pill-mini-act.undo { background: rgba(245,158,11,0.25); color: #fde68a; border-color: #fbbf24; }

    /* Ultra-Simple 1-Click Check Cell */
    td.chk-cell {
        width: 64px; min-width: 60px; height: 32px; text-align: center;
        cursor: pointer; user-select: none; font-weight: 900; font-size: 13.5px;
        background: var(--empty-bg); transition: background 0.08s ease;
    }
    td.chk-cell:hover { outline: 2px solid var(--accent); outline-offset: -2px; }
    td.chk-cell[data-st=""] { color: var(--muted); font-weight: 600; font-size: 12px; }
    td.chk-cell[data-st="OK"] { background: var(--ok-bg); color: var(--ok-fg); }
    td.chk-cell[data-st="NG"] { background: var(--ng-bg); color: var(--ng-fg); font-size: 14px; }
    td.chk-cell[data-st="OFF"] { background: var(--off-bg); color: var(--off-fg); font-size: 11.5px; }

    .tag-badge {
        display: inline-block; padding: 1px 5px; border-radius: 4px; font-size: 9.5px; font-weight: 800;
        margin-right: 4px; vertical-align: middle;
    }
    .tag-c { background: #dbeafe; color: #1d4ed8; }
    .tag-l { background: #fef3c7; color: #b45309; }
    .tag-i { background: #dcfce7; color: #15803d; }
    .tag-t { background: #fee2e2; color: #b91c1c; }
    .tag-wk { background: #ede9fe; color: #6d28d9; }
    .tag-15 { background: #ffe4e6; color: #be123c; }

    .stat-pill {
        display: inline-flex; align-items: center; gap: 4px; padding: 3px 9px;
        border-radius: 999px; font-size: 11.5px; font-weight: 800;
    }
    .toast-banner {
        position: fixed; bottom: 18px; right: 18px; z-index: 999;
        background: #0f172a; color: #fff; border-left: 4px solid #22c55e;
        padding: 11px 16px; border-radius: 8px; font-weight: 700; font-size: 12.5px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.35); display: none; max-width: 460px;
    }
</style>
<script>
(function(){
    try {
        var t = localStorage.getItem('erp_theme') || localStorage.getItem('theme') || '';
        if (t === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
    } catch(e){}
})();
</script>
</head>
<body>

<div class="top-bar">
    <div class="top-row-1">
        <div class="brand-title">
            <span>⚡ Date-Wise All-Machine Daily Shopfloor Check</span>
            <span style="font-size:11px; background:#1e293b; border:1px solid #334155; padding:2px 8px; border-radius:999px; color:#38bdf8;">
                <?php echo htmlspecialchars($comp_name); ?>
            </span>
        </div>

        <div class="ctrl-group">
            <a class="btn btn-nav" href="?date=<?php echo urlencode($prev_date); ?>&amp;shift=<?php echo urlencode($sel_shift); ?>" title="Previous Day">&#9664;</a>
            <input type="date" id="inp_date" class="ctrl-input" value="<?php echo htmlspecialchars($sel_date); ?>" onchange="goDateShift()">
            <a class="btn btn-nav" href="?date=<?php echo urlencode($next_date); ?>&amp;shift=<?php echo urlencode($sel_shift); ?>" title="Next Day">&#9654;</a>
            <?php if ($sel_date !== date('Y-m-d')): ?>
                <a class="btn btn-nav" style="color:#38bdf8;" href="?date=<?php echo date('Y-m-d'); ?>&amp;shift=<?php echo urlencode($sel_shift); ?>">Today</a>
            <?php endif; ?>

            <div style="display:inline-flex; gap:3px; margin-left:4px;">
                <button type="button" class="btn btn-shift <?php echo $sel_shift === 'A' ? 'active' : ''; ?>" onclick="switchShift('A')">
                    Shift A <?php if (!empty($shift_counts['A'])): ?><span style="color:#4ade80;">&#10003;</span><?php endif; ?>
                </button>
                <button type="button" class="btn btn-shift <?php echo $sel_shift === 'B' ? 'active' : ''; ?>" onclick="switchShift('B')">
                    Shift B <?php if (!empty($shift_counts['B'])): ?><span style="color:#4ade80;">&#10003;</span><?php endif; ?>
                </button>
            </div>

            <button type="button" class="btn btn-all-ok" onclick="markAllRunningOk()" title="Marks all running machines OK in 1 click!">
                &#9989; 1-Click: All Running M/Cs OK
            </button>
            <button type="button" class="btn btn-nav" id="btn_global_undo" onclick="undoLastAction()" style="display:none; border-color:#38bdf8; color:#38bdf8;" title="Undo last copy/change (Ctrl+Z)">
                &#8630; Undo
            </button>
            <button type="button" class="btn btn-nav" onclick="clearAllCells()" title="Reset unsaved marks">
                &#8634; Clear
            </button>
            <button type="button" class="btn btn-save" id="btn_save_all" onclick="saveAllChecks()">
                &#128190; Save / Update All Sheets
            </button>
            <button type="button" class="btn btn-nav" onclick="toggleTheme()" title="Toggle Light / Dark Theme">&#9788;</button>
        </div>
    </div>

    <div class="top-row-2">
        <div class="ctrl-group">
            <label style="font-size:11.5px; color:#94a3b8; font-weight:700;">Checked By (Operator):</label>
            <select id="inp_checked_by" class="ctrl-select">
                <option value="<?php echo htmlspecialchars($checked_by); ?>"><?php echo htmlspecialchars($checked_by); ?></option>
                <?php foreach ($emps as $en): if (strcasecmp($en, $checked_by) === 0) continue; ?>
                    <option value="<?php echo htmlspecialchars($en); ?>"><?php echo htmlspecialchars($en); ?></option>
                <?php endforeach; ?>
            </select>

            <label style="font-size:11.5px; color:#94a3b8; font-weight:700; margin-left:6px;">Verified By (Supervisor):</label>
            <select id="inp_verified_by" class="ctrl-select">
                <option value="<?php echo htmlspecialchars($verified_by); ?>"><?php echo htmlspecialchars($verified_by); ?></option>
                <?php foreach ($emps as $en): if (strcasecmp($en, $verified_by) === 0) continue; ?>
                    <option value="<?php echo htmlspecialchars($en); ?>"><?php echo htmlspecialchars($en); ?></option>
                <?php endforeach; ?>
            </select>

            <span id="live_counts" style="margin-left:8px; display:inline-flex; gap:6px; align-items:center;"></span>
            <span id="save_state_badge" style="font-size:11.5px; font-weight:800; margin-left:4px; color:<?php echo $saved_count > 0 ? '#4ade80' : '#fbbf24'; ?>;">
                <?php echo $saved_count > 0 ? ('✓ Saved (' . htmlspecialchars(date('d M h:i A', strtotime($last_saved))) . ')') : '● Not Saved Yet for Shift ' . htmlspecialchars($sel_shift); ?>
            </span>
        </div>

        <div class="ctrl-group">
            <span style="font-size:11px; color:#94a3b8; font-weight:700;">View Monthly Print Sheets:</span>
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/qms_machine_checksheet?month=' . urlencode($sel_month)); ?>">M/C Checksheet &#8599;</a>
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/qms_clit_sheet?month=' . urlencode($sel_month)); ?>">CLIT Sheet &#8599;</a>
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/qms_daily_line_audit?month=' . urlencode($sel_month)); ?>">Daily Line Audit &#8599;</a>
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/qms_tpm_sheet?month=' . urlencode($sel_month)); ?>">TPM Sheet &#8599;</a>
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/print_rewinding_check?month=' . urlencode($sel_month)); ?>">Rewinding &#8599;</a>
        </div>
    </div>
</div>

<div class="container-wrap">
    <?php if (empty($mcs)): ?>
        <div class="mc-status-card" style="color:#b91c1c; font-weight:700;">No active machines found in Machine Master (`machine_list`).</div>
    <?php else: ?>

    <!-- Quick Step-1 Bar: 4-State Cycle per Machine -->
    <div class="mc-status-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div style="font-size:12.5px; font-weight:800;">
                1&#65039;&#8419; Quick Machine 4-Step Status Switch
                <span style="font-weight:600; color:var(--muted); font-size:11.5px; margin-left:6px;">
                    (Machine par click karke badlein: <b>1st Click = ✓ OK</b> &rarr; <b>2nd = ✗ Not OK</b> &rarr; <b>3rd = — M/C Not Running</b> &rarr; <b>4th = ○ Default Blank</b>)
                </span>
            </div>
            <div style="font-size:11.5px; font-weight:700; color:var(--muted);">
                Legend:
                <span style="color:var(--ok-fg); font-weight:900;">&#10003; OK</span> &nbsp;|&nbsp;
                <span style="color:var(--ng-fg); font-weight:900;">&#10007; Not OK</span> &nbsp;|&nbsp;
                <span style="color:var(--off-fg); font-weight:900;">&mdash; M/C Off</span> &nbsp;|&nbsp;
                <span style="color:var(--muted); font-weight:900;">&#9675; Blank</span>
            </div>
        </div>
        <div class="mc-pill-wrap">
            <?php
            $mc_total = count($mcs);
            foreach ($mcs as $m_i => $mc):
                $mid = intval($mc['mc_id']);
                $nxt_mid = ($m_i + 1 < $mc_total) ? intval($mcs[$m_i + 1]['mc_id']) : 0;
                $nxt_mname = ($m_i + 1 < $mc_total) ? $mcs[$m_i + 1]['name'] : '';
            ?>
                <div class="mc-pill" id="mcpill_<?php echo $mid; ?>" data-mc="<?php echo $mid; ?>" data-pill-st=""
                     title="Click to cycle: ✓ OK → ✗ Not OK → — M/C Off → ○ Blank"
                     onclick="cycleMachineStatus(<?php echo $mid; ?>)">
                    <span class="mc-dot">&#9675;</span>
                    <span><?php echo htmlspecialchars($mc['name']); ?></span>
                    <?php if ($nxt_mid > 0): ?>
                        <span class="pill-mini-act" title="Copy ALL sheets of <?php echo htmlspecialchars($mc['name']); ?> ONLY to <?php echo htmlspecialchars($nxt_mname); ?> &rarr;"
                              onclick="event.stopPropagation(); copyAllSheetsColNext(<?php echo $mid; ?>, <?php echo $nxt_mid; ?>);">&rarr;</span>
                    <?php endif; ?>
                    <span class="pill-mini-act undo" id="mc_all_undo_<?php echo $mid; ?>"
                          title="Restore original values of <?php echo htmlspecialchars($mc['name']); ?> across all sheets"
                          onclick="event.stopPropagation(); restoreAllSheetsCol(<?php echo $mid; ?>);">&#8630;</span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- All Grouped Checksheet Sections -->
    <?php foreach ($sheets as $scode => $sec):
        $is_coll = !empty($sec['collapsible']);
        $show_body = (!$is_coll || $expand_tpm);
    ?>
    <div class="sheet-card" data-sheet="<?php echo htmlspecialchars($scode); ?>">
        <div class="sheet-hdr" style="border-left: 5px solid <?php echo htmlspecialchars($sec['color']); ?>;">
            <div>
                <div class="sheet-title">
                    <span><?php echo htmlspecialchars($sec['title']); ?></span>
                    <span style="font-size:11px; padding:2px 7px; border-radius:4px; background:var(--surface-3); font-weight:800;">
                        <?php echo htmlspecialchars($sec['doc_no']); ?>
                    </span>
                    <?php if ($scode === 'tpm' && $is_tpm_due): ?>
                        <span style="font-size:11px; padding:2px 8px; border-radius:999px; background:#fee2e2; color:#b91c1c; font-weight:800;">
                            &#128276; Due Today (<?php echo $day_num; ?>th of Month)
                        </span>
                    <?php endif; ?>
                </div>
                <div class="sheet-sub"><?php echo htmlspecialchars($sec['subtitle']); ?></div>
            </div>
            <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                <button type="button" class="btn" style="background:rgba(124,58,237,0.16); color:#7c3aed; border:1px solid rgba(124,58,237,0.45); padding:4px 10px; font-size:11.5px;"
                        onclick="openCheckPointsModal('<?php echo htmlspecialchars($scode); ?>')">
                    &#9881; Points / Photo (<?php echo count($sec['items']); ?>)
                </button>
                <button type="button" class="btn" style="background:var(--ok-bg); color:var(--ok-fg); border:1px solid var(--ok-bd); padding:4px 10px; font-size:11.5px;"
                        onclick="markSectionRunningOk('<?php echo htmlspecialchars($scode); ?>')">
                    &#10003; Mark This Sheet OK
                </button>
                <a class="btn" target="_blank" style="background:var(--surface); color:var(--text); border:1px solid var(--border-strong); padding:4px 10px; font-size:11.5px;"
                   href="<?php echo site_url($sec['route'] . '?month=' . urlencode($sel_month)); ?>">
                    Open Sheet &#8599;
                </a>
                <?php if ($is_coll): ?>
                    <button type="button" class="btn" id="btn_coll_<?php echo htmlspecialchars($scode); ?>"
                            style="background:var(--surface-3); color:var(--text); padding:4px 10px; font-size:11.5px;"
                            onclick="toggleSectionBody('<?php echo htmlspecialchars($scode); ?>')">
                        <?php echo $show_body ? 'Hide ▲' : 'Expand 15-Day TPM ▼'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="matrix-scroll" id="sec_body_<?php echo htmlspecialchars($scode); ?>" style="<?php echo $show_body ? '' : 'display:none;'; ?>">
            <table class="matrix">
                <thead>
                    <tr>
                        <th style="width:36px;">S.No</th>
                        <th style="text-align:left; padding-left:8px; min-width:250px;">
                            Work / Check Point <span style="font-weight:600; color:var(--muted);">(Click row = All OK)</span>
                        </th>
                        <th style="width:74px;" title="Row Copy (↓ next row / ⧉ from above) &amp; Restore Original Row (↶)">Row Copy</th>
                        <?php
                        $mc_cnt_sec = count($mcs);
                        foreach ($mcs as $m_idx => $mc):
                            $mid = intval($mc['mc_id']);
                            $nxt_mid_sec = ($m_idx + 1 < $mc_cnt_sec) ? intval($mcs[$m_idx + 1]['mc_id']) : 0;
                            $nxt_mn_sec  = ($m_idx + 1 < $mc_cnt_sec) ? $mcs[$m_idx + 1]['name'] : '';
                        ?>
                            <th>
                                <span class="mc-th-name"><?php echo htmlspecialchars($mc['name']); ?></span>
                                <?php if (!empty($mc['process_stage'])): ?>
                                    <span class="mc-th-stage"><?php echo htmlspecialchars($mc['process_stage']); ?></span>
                                <?php endif; ?>
                                <div class="mc-col-actions">
                                    <button type="button" class="mc-mini-btn st-ok" title="1. Mark column ✓ OK" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, 'OK')">&#10003;</button>
                                    <button type="button" class="mc-mini-btn st-ng" title="2. Mark column ✗ Not OK (NG)" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, 'NG')">&#10007;</button>
                                    <button type="button" class="mc-mini-btn st-off" title="3. Mark column — Machine Off / Not Running" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, 'OFF')">&mdash;</button>
                                    <button type="button" class="mc-mini-btn st-clr" title="4. Clear column to Default Blank" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, '')">&#9675;</button>
                                    <?php if ($nxt_mid_sec > 0): ?>
                                        <button type="button" class="mc-mini-btn cp-btn"
                                                title="Copy this column (<?php echo htmlspecialchars($mc['name']); ?>) ONLY to next column (<?php echo htmlspecialchars($nxt_mn_sec); ?>) &rarr;"
                                                onclick="copyColToNext('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, <?php echo $nxt_mid_sec; ?>)">&rarr;</button>
                                    <?php endif; ?>
                                    <button type="button" class="mc-mini-btn undo-btn"
                                            id="col_undo_<?php echo htmlspecialchars($scode) . '_' . $mid; ?>"
                                            title="Restore original values of <?php echo htmlspecialchars($mc['name']); ?> in this sheet"
                                            onclick="restoreColBackup('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>)">&#8630;</button>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $item_keys = array_keys($sec['items']);
                    $item_total = count($item_keys);
                    $vis_sno = 1;
                    foreach ($item_keys as $pos_i => $idx):
                        $it = $sec['items'][$idx];
                        $prev_idx = ($pos_i > 0) ? intval($item_keys[$pos_i - 1]) : 0;
                        $next_idx = ($pos_i + 1 < $item_total) ? intval($item_keys[$pos_i + 1]) : 0;
                        $cat = $it['cat'] ?? '';
                        $tag = $it['tag'] ?? 'Daily';
                        $phurl = trim((string)($it['photo_url'] ?? ''));
                        $cat_cls = ($cat === 'C') ? 'tag-c' : (($cat === 'L') ? 'tag-l' : (($cat === 'I') ? 'tag-i' : (($cat === 'T') ? 'tag-t' : '')));
                        $cur_sno = $vis_sno++;
                    ?>
                    <tr>
                        <td class="col-sno" title="Click to mark entire row OK" onclick="markRowRunningOk('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>)">
                            <?php echo $cur_sno; ?>
                        </td>
                        <td class="col-work" title="Click to mark entire row OK" onclick="markRowRunningOk('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>)">
                            <div class="cp-work-wrap">
                                <?php if ($phurl !== ''): ?>
                                    <img src="<?php echo htmlspecialchars($phurl); ?>" alt="Ref" class="cp-row-thumb lg"
                                         title="Click to enlarge reference photo"
                                         onclick="event.stopPropagation(); showCpPhotoZoom(this.src, <?php echo htmlspecialchars(json_encode($it['work']), ENT_QUOTES); ?>);">
                                <?php endif; ?>
                                <div>
                                    <?php if ($cat !== ''): ?><span class="tag-badge <?php echo $cat_cls; ?>"><?php echo htmlspecialchars($cat); ?></span><?php endif; ?>
                                    <?php if ($tag === 'Weekly'): ?><span class="tag-badge tag-wk">Weekly</span><?php endif; ?>
                                    <?php if ($tag === '15-Day' || $tag === '15 Days'): ?><span class="tag-badge tag-15">15-Day</span><?php endif; ?>
                                    <?php echo htmlspecialchars($it['work']); ?>
                                </div>
                            </div>
                        </td>
                        <td class="col-row-act">
                            <?php if ($next_idx > 0): ?>
                                <button type="button" class="mc-mini-btn cp-btn"
                                        title="Copy Row #<?php echo $cur_sno; ?> ONLY to next row below (&darr;)"
                                        onclick="copyRowToNext('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>, <?php echo $next_idx; ?>)">&darr;</button>
                            <?php endif; ?>
                            <?php if ($prev_idx > 0): ?>
                                <button type="button" class="mc-mini-btn cp-btn"
                                        title="Copy above row into this Row #<?php echo $cur_sno; ?>"
                                        onclick="copyRowToNext('<?php echo htmlspecialchars($scode); ?>', <?php echo $prev_idx; ?>, <?php echo intval($idx); ?>)">&#10697;</button>
                            <?php endif; ?>
                            <button type="button" class="mc-mini-btn undo-btn"
                                    id="row_undo_<?php echo htmlspecialchars($scode) . '_' . intval($idx); ?>"
                                    title="Restore Row #<?php echo $cur_sno; ?> back to its previous/original values"
                                    onclick="restoreRowBackup('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>)">&#8630;</button>
                        </td>
                        <?php foreach ($mcs as $mc):
                            $mid = intval($mc['mc_id']);
                            $ckey = $scode . '|' . intval($idx) . '|' . $mid;
                            $st = $cmap[$ckey] ?? '';
                            $disp = ($st === 'OK') ? '✓' : (($st === 'NG') ? '✗' : (($st === 'OFF') ? '—' : '·'));
                        ?>
                            <td class="chk-cell"
                                data-key="<?php echo htmlspecialchars($ckey); ?>"
                                data-sheet="<?php echo htmlspecialchars($scode); ?>"
                                data-idx="<?php echo intval($idx); ?>"
                                data-mc="<?php echo $mid; ?>"
                                data-tag="<?php echo htmlspecialchars($tag); ?>"
                                data-st="<?php echo htmlspecialchars($st); ?>"
                                onclick="cycleCell(this)"><?php echo $disp; ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Abnormality / Remarks & Bottom Save Bar -->
    <div class="mc-status-card" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
        <div style="flex:1; min-width:280px;">
            <label style="font-weight:800; font-size:12px; display:block; margin-bottom:4px;">
                &#128221; Abnormality / Breakdown / Action Taken Remarks (अगर किसी मशीन में &#10007; NG है तो कारण व एक्शन लिखें):
            </label>
            <input type="text" id="inp_remarks" value="<?php echo htmlspecialchars($remarks); ?>"
                   placeholder="Optional: e.g. TS-03 sensor adjusted, Air Compressor moisture drained..."
                   style="width:100%; padding:8px 11px; border-radius:7px; border:1px solid var(--border-strong); background:var(--surface-2); color:var(--text); font-size:12.5px;"
                    oninput="markDirty()">
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <button type="button" class="btn btn-all-ok" style="padding:9px 15px; font-size:12.5px;" onclick="markAllRunningOk()">
                &#9989; All Running M/Cs OK
            </button>
            <button type="button" class="btn btn-save" style="padding:9px 22px; font-size:13.5px;" onclick="saveAllChecks()">
                &#128190; Save / Update All Sheets
            </button>
        </div>
    </div>

    <?php endif; ?>
</div>

<div class="toast-banner" id="toast_box"></div>

<script>
var IS_DIRTY = false;
var IS_TPM_DUE = <?php echo $is_tpm_due ? 'true' : 'false'; ?>;
var IS_WEEKLY_DAY = <?php echo ($dow_num === 3 || $dow_num === 6) ? 'true' : 'false'; ?>; // Wed or Sat
var OFF_MACHINES = {};

// Per-row, per-column, per-machine-all-sheets, and global undo history stacks
var ROW_BACKUPS = {};
var COL_BACKUPS = {};
var ALL_COL_BACKUPS = {};
var UNDO_STACK = [];

function captureCellsSnapshot(cellList) {
    var snap = [];
    for (var i = 0; i < cellList.length; i++) {
        snap.push({
            el: cellList[i],
            st: cellList[i].getAttribute('data-st') || ''
        });
    }
    return snap;
}

function pushGlobalUndo(cellList, label) {
    if (!cellList || !cellList.length) return;
    UNDO_STACK.push({ label: label || 'Action', snap: captureCellsSnapshot(cellList) });
    if (UNDO_STACK.length > 40) UNDO_STACK.shift();
    var btn = document.getElementById('btn_global_undo');
    if (btn) {
        btn.style.display = 'inline-flex';
        btn.title = 'Undo: ' + (label || 'Last change') + ' (Ctrl+Z)';
    }
}

function applySnapshot(snap) {
    if (!snap) return;
    for (var i = 0; i < snap.length; i++) {
        renderCell(snap[i].el, snap[i].st);
    }
    syncMachinePillsFromCells();
    markDirty();
}

function undoLastAction() {
    if (!UNDO_STACK.length) return;
    var last = UNDO_STACK.pop();
    applySnapshot(last.snap);
    var btn = document.getElementById('btn_global_undo');
    if (btn) {
        if (UNDO_STACK.length > 0) {
            btn.title = 'Undo: ' + UNDO_STACK[UNDO_STACK.length - 1].label + ' (Ctrl+Z)';
        } else {
            btn.style.display = 'none';
        }
    }
    showToast('↶ Restored previous values (' + last.label + ')', false);
}

// ---- ROW COPY (Single step: srcIdx -> dstIdx) & ROW RESTORE ----
function saveRowBackup(scode, idx, cells) {
    var k = scode + '|' + idx;
    if (!ROW_BACKUPS[k]) ROW_BACKUPS[k] = [];
    ROW_BACKUPS[k].push(captureCellsSnapshot(cells));
    var ubtn = document.getElementById('row_undo_' + scode + '_' + idx);
    if (ubtn) ubtn.style.display = 'inline-block';
}

function copyRowToNext(scode, srcIdx, dstIdx) {
    var srcCells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-idx="' + srcIdx + '"]');
    var dstCells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-idx="' + dstIdx + '"]');
    if (!srcCells.length || srcCells.length !== dstCells.length) return;

    saveRowBackup(scode, dstIdx, dstCells);
    pushGlobalUndo(dstCells, 'Row #' + srcIdx + ' → Row #' + dstIdx);

    for (var i = 0; i < srcCells.length; i++) {
        renderCell(dstCells[i], srcCells[i].getAttribute('data-st') || '');
    }
    syncMachinePillsFromCells();
    markDirty();
    showToast('Copied Row #' + srcIdx + ' → Row #' + dstIdx + ' (Click ↶ on Row #' + dstIdx + ' to undo)', false);
}

function restoreRowBackup(scode, idx) {
    var k = scode + '|' + idx;
    if (!ROW_BACKUPS[k] || !ROW_BACKUPS[k].length) return;
    var snap = ROW_BACKUPS[k].pop();
    applySnapshot(snap);
    if (!ROW_BACKUPS[k].length) {
        var ubtn = document.getElementById('row_undo_' + scode + '_' + idx);
        if (ubtn) ubtn.style.display = 'none';
    }
    showToast('↶ Row #' + idx + ' restored to original values!', false);
}

// ---- COLUMN COPY (Single step: srcMc -> dstMc within sheet) & COLUMN RESTORE ----
function saveColBackup(scode, mcId, cells) {
    var k = scode + '|' + mcId;
    if (!COL_BACKUPS[k]) COL_BACKUPS[k] = [];
    COL_BACKUPS[k].push(captureCellsSnapshot(cells));
    var ubtn = document.getElementById('col_undo_' + scode + '_' + mcId);
    if (ubtn) ubtn.style.display = 'inline-block';
}

function copyColToNext(scode, srcMcId, dstMcId) {
    var srcCells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-mc="' + srcMcId + '"]');
    var dstCells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-mc="' + dstMcId + '"]');
    if (!srcCells.length || srcCells.length !== dstCells.length) return;

    saveColBackup(scode, dstMcId, dstCells);
    pushGlobalUndo(dstCells, 'Column copy in ' + scode);

    for (var i = 0; i < srcCells.length; i++) {
        renderCell(dstCells[i], srcCells[i].getAttribute('data-st') || '');
    }
    syncMachinePillsFromCells();
    markDirty();
    showToast('Copied machine column to next column (Click ↶ on column header to undo)', false);
}

function restoreColBackup(scode, mcId) {
    var k = scode + '|' + mcId;
    if (!COL_BACKUPS[k] || !COL_BACKUPS[k].length) return;
    var snap = COL_BACKUPS[k].pop();
    applySnapshot(snap);
    if (!COL_BACKUPS[k].length) {
        var ubtn = document.getElementById('col_undo_' + scode + '_' + mcId);
        if (ubtn) ubtn.style.display = 'none';
    }
    showToast('↶ Machine column restored to original values!', false);
}

// ---- ALL-SHEETS MACHINE COLUMN COPY & RESTORE (Top Strip) ----
function copyAllSheetsColNext(srcMcId, dstMcId) {
    var srcCells = document.querySelectorAll('td.chk-cell[data-mc="' + srcMcId + '"]');
    var dstCells = document.querySelectorAll('td.chk-cell[data-mc="' + dstMcId + '"]');
    if (!srcCells.length || srcCells.length !== dstCells.length) return;

    if (!ALL_COL_BACKUPS[dstMcId]) ALL_COL_BACKUPS[dstMcId] = [];
    ALL_COL_BACKUPS[dstMcId].push(captureCellsSnapshot(dstCells));
    var ubtn = document.getElementById('mc_all_undo_' + dstMcId);
    if (ubtn) ubtn.style.display = 'inline-flex';
    pushGlobalUndo(dstCells, 'All-sheets machine copy');

    for (var i = 0; i < srcCells.length; i++) {
        renderCell(dstCells[i], srcCells[i].getAttribute('data-st') || '');
    }
    syncMachinePillsFromCells();
    markDirty();
    showToast('Copied all sheets of machine to next machine! (Click ↶ on pill to undo)', false);
}

function restoreAllSheetsCol(mcId) {
    if (!ALL_COL_BACKUPS[mcId] || !ALL_COL_BACKUPS[mcId].length) return;
    var snap = ALL_COL_BACKUPS[mcId].pop();
    applySnapshot(snap);
    if (!ALL_COL_BACKUPS[mcId].length) {
        var ubtn = document.getElementById('mc_all_undo_' + mcId);
        if (ubtn) ubtn.style.display = 'none';
    }
    showToast('↶ Machine restored across all sheets!', false);
}

function renderCell(td, st) {
    td.setAttribute('data-st', st);
    td.textContent = (st === 'OK') ? '✓' : ((st === 'NG') ? '✗' : ((st === 'OFF') ? '—' : '·'));
}

function cycleCell(td) {
    pushGlobalUndo([td], 'Single cell');
    var cur = td.getAttribute('data-st') || '';
    var nxt = (cur === '') ? 'OK' : ((cur === 'OK') ? 'NG' : ((cur === 'NG') ? 'OFF' : ''));
    renderCell(td, nxt);
    syncMachinePillsFromCells();
    markDirty();
}

function isSheetVisible(scode) {
    var el = document.getElementById('sec_body_' + scode);
    return el && el.style.display !== 'none';
}

function cycleMachineStatus(mcId) {
    var pill = document.getElementById('mcpill_' + mcId);
    var cur = pill ? (pill.getAttribute('data-pill-st') || '') : '';
    var nxt = (cur === '') ? 'OK' : ((cur === 'OK') ? 'NG' : ((cur === 'NG') ? 'OFF' : ''));

    var cells = document.querySelectorAll('td.chk-cell[data-mc="' + mcId + '"]');
    var visCells = [];
    for (var i = 0; i < cells.length; i++) {
        var sc = cells[i].getAttribute('data-sheet');
        if (sc === 'tpm' && !isSheetVisible('tpm')) continue;
        visCells.push(cells[i]);
    }
    if (visCells.length) {
        if (!ALL_COL_BACKUPS[mcId]) ALL_COL_BACKUPS[mcId] = [];
        ALL_COL_BACKUPS[mcId].push(captureCellsSnapshot(visCells));
        var ubtn = document.getElementById('mc_all_undo_' + mcId);
        if (ubtn) ubtn.style.display = 'inline-flex';
        pushGlobalUndo(visCells, 'Machine status ' + (nxt || 'Blank'));
        for (var j = 0; j < visCells.length; j++) {
            renderCell(visCells[j], nxt);
        }
    }
    if (pill) pill.setAttribute('data-pill-st', nxt);
    OFF_MACHINES[mcId] = (nxt === 'OFF');
    syncMachinePillsFromCells();
    markDirty();
}

function markAllRunningOk() {
    var cells = document.querySelectorAll('td.chk-cell');
    for (var i = 0; i < cells.length; i++) {
        var td = cells[i];
        var sc = td.getAttribute('data-sheet');
        if (sc === 'tpm' && !isSheetVisible('tpm')) continue;
        var mc = td.getAttribute('data-mc');
        var cur = td.getAttribute('data-st') || '';
        if (OFF_MACHINES[mc] || cur === 'OFF') {
            renderCell(td, 'OFF');
        } else if (cur !== 'NG') {
            renderCell(td, 'OK');
        }
    }
    syncMachinePillsFromCells();
    markDirty();
}

function markSectionRunningOk(scode) {
    var body = document.getElementById('sec_body_' + scode);
    if (body && body.style.display === 'none') {
        toggleSectionBody(scode);
    }
    var cells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"]');
    for (var i = 0; i < cells.length; i++) {
        var td = cells[i];
        var mc = td.getAttribute('data-mc');
        var cur = td.getAttribute('data-st') || '';
        if (OFF_MACHINES[mc] || cur === 'OFF') renderCell(td, 'OFF');
        else renderCell(td, 'OK');
    }
    syncMachinePillsFromCells();
    markDirty();
}

function markRowRunningOk(scode, idx) {
    var cells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-idx="' + idx + '"]');
    saveRowBackup(scode, idx, cells);
    pushGlobalUndo(cells, 'Row #' + idx + ' quick toggle');
    var allAlreadyOk = true;
    for (var i = 0; i < cells.length; i++) {
        var mc = cells[i].getAttribute('data-mc');
        var st = cells[i].getAttribute('data-st') || '';
        if (!OFF_MACHINES[mc] && st !== 'OFF' && st !== 'OK') { allAlreadyOk = false; break; }
    }
    for (var j = 0; j < cells.length; j++) {
        var mc2 = cells[j].getAttribute('data-mc');
        var st2 = cells[j].getAttribute('data-st') || '';
        if (OFF_MACHINES[mc2] || st2 === 'OFF') continue;
        renderCell(cells[j], allAlreadyOk ? '' : 'OK');
    }
    syncMachinePillsFromCells();
    markDirty();
}

function setSectionMachine(scode, mcId, st) {
    var cells = document.querySelectorAll('td.chk-cell[data-sheet="' + scode + '"][data-mc="' + mcId + '"]');
    saveColBackup(scode, mcId, cells);
    pushGlobalUndo(cells, 'Machine column ' + st);
    for (var i = 0; i < cells.length; i++) {
        renderCell(cells[i], st);
    }
    syncMachinePillsFromCells();
    markDirty();
}

function clearAllCells() {
    if (!confirm('Clear all current marks on screen? (Database changes only when you click Save)')) return;
    OFF_MACHINES = {};
    var cells = document.querySelectorAll('td.chk-cell');
    for (var i = 0; i < cells.length; i++) renderCell(cells[i], '');
    syncMachinePillsFromCells();
    markDirty();
}

function toggleSectionBody(scode) {
    var el = document.getElementById('sec_body_' + scode);
    var btn = document.getElementById('btn_coll_' + scode);
    if (!el) return;
    var open = (el.style.display === 'none');
    el.style.display = open ? '' : 'none';
    if (btn) btn.textContent = open ? 'Hide ▲' : 'Expand 15-Day TPM ▼';
}

function syncMachinePillsFromCells() {
    var pills = document.querySelectorAll('.mc-pill');
    for (var i = 0; i < pills.length; i++) {
        var pill = pills[i];
        var mid = pill.getAttribute('data-mc');
        var cells = document.querySelectorAll('td.chk-cell[data-mc="' + mid + '"]');
        var totalVis = 0, filled = 0, okCnt = 0, ngCnt = 0, offCnt = 0;
        for (var j = 0; j < cells.length; j++) {
            var sc = cells[j].getAttribute('data-sheet');
            if (sc === 'tpm' && !isSheetVisible('tpm')) continue;
            totalVis++;
            var st = cells[j].getAttribute('data-st') || '';
            if (st !== '') {
                filled++;
                if (st === 'OK') okCnt++;
                else if (st === 'NG') ngCnt++;
                else if (st === 'OFF') offCnt++;
            }
        }
        pill.classList.remove('is-ok', 'is-ng', 'is-off');
        var dot = pill.querySelector('.mc-dot');
        var pst = '';
        if (filled === 0) {
            pst = '';
            if (dot) dot.textContent = '○';
        } else if (offCnt === filled) {
            pst = 'OFF';
            pill.classList.add('is-off');
            if (dot) dot.textContent = '—';
        } else if (ngCnt === filled) {
            pst = 'NG';
            pill.classList.add('is-ng');
            if (dot) dot.textContent = '✗';
        } else if (okCnt === filled) {
            pst = 'OK';
            pill.classList.add('is-ok');
            if (dot) dot.textContent = '✓';
        } else if (ngCnt > 0) {
            // Mixed with at least one NG: highlight red warning, next click moves to NG/OFF cleanly
            pst = 'OK';
            pill.classList.add('is-ng');
            if (dot) dot.textContent = '✗';
        } else {
            pst = 'OK';
            pill.classList.add('is-ok');
            if (dot) dot.textContent = '✓';
        }
        pill.setAttribute('data-pill-st', pst);
        OFF_MACHINES[mid] = (pst === 'OFF');
    }
    updateLiveCounts();
}

function updateLiveCounts() {
    var cells = document.querySelectorAll('td.chk-cell');
    var ok = 0, ng = 0, off = 0;
    for (var i = 0; i < cells.length; i++) {
        var st = cells[i].getAttribute('data-st') || '';
        if (st === 'OK') ok++;
        else if (st === 'NG') ng++;
        else if (st === 'OFF') off++;
    }
    var box = document.getElementById('live_counts');
    if (box) {
        box.innerHTML =
            '<span class="stat-pill" style="background:rgba(34,197,94,0.2);color:#4ade80;">✓ ' + ok + ' OK</span>' +
            '<span class="stat-pill" style="background:rgba(239,68,68,0.25);color:#fca5a5;">✗ ' + ng + ' NG</span>' +
            '<span class="stat-pill" style="background:rgba(148,163,184,0.2);color:#cbd5e1;">— ' + off + ' OFF</span>';
    }
}

function markDirty() {
    IS_DIRTY = true;
    var b = document.getElementById('save_state_badge');
    if (b) {
        b.style.color = '#fbbf24';
        b.textContent = '● Unsaved Changes — Click Save / Update';
    }
    updateLiveCounts();
}

function showToast(msg, isErr) {
    var t = document.getElementById('toast_box');
    if (!t) return;
    t.style.borderLeftColor = isErr ? '#ef4444' : '#22c55e';
    t.textContent = msg;
    t.style.display = 'block';
    clearTimeout(window._toastT);
    window._toastT = setTimeout(function(){ t.style.display = 'none'; }, 4200);
}

function saveAllChecks() {
    var cells = document.querySelectorAll('td.chk-cell');
    var payload = {};
    var ngCnt = 0;
    for (var i = 0; i < cells.length; i++) {
        var st = cells[i].getAttribute('data-st') || '';
        if (st !== '') {
            payload[cells[i].getAttribute('data-key')] = st;
            if (st === 'NG') ngCnt++;
        }
    }
    var rem = document.getElementById('inp_remarks').value.trim();
    if (ngCnt > 0 && rem === '') {
        if (!confirm('You marked ' + ngCnt + ' item(s) as ✗ NG without entering Abnormality Remarks. Save anyway?')) {
            document.getElementById('inp_remarks').focus();
            return;
        }
    }

    var btn = document.getElementById('btn_save_all');
    var origTxt = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ Saving...';

    var fd = new FormData();
    fd.append('check_date', document.getElementById('inp_date').value);
    fd.append('shift', '<?php echo htmlspecialchars($sel_shift); ?>');
    fd.append('checked_by', document.getElementById('inp_checked_by').value);
    fd.append('verified_by', document.getElementById('inp_verified_by').value);
    fd.append('remarks', rem);
    fd.append('cells_json', JSON.stringify(payload));

    fetch('<?php echo site_url('Iso/daily_shopfloor_save'); ?>', {
        method: 'POST',
        body: fd,
        credentials: 'same-origin'
    })
    .then(function(r){ return r.json(); })
    .then(function(res){
        btn.disabled = false;
        btn.innerHTML = origTxt;
        if (res && res.status === 'success') {
            IS_DIRTY = false;
            var b = document.getElementById('save_state_badge');
            if (b) {
                b.style.color = '#4ade80';
                b.textContent = '✓ Saved (' + (res.saved_at || 'Just now') + ')';
            }
            showToast(res.message || 'Saved & synced to all sheets!', false);
        } else {
            showToast((res && res.message) ? res.message : 'Error saving checksheets.', true);
        }
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = origTxt;
        showToast('Network error while saving checksheets.', true);
    });
}

function goDateShift() {
    var d = document.getElementById('inp_date').value;
    if (!d) return;
    if (IS_DIRTY && !confirm('You have unsaved changes. Switch date without saving?')) return;
    window.location.href = '?date=' + encodeURIComponent(d) + '&shift=<?php echo urlencode($sel_shift); ?>';
}

function switchShift(sh) {
    if (sh === '<?php echo htmlspecialchars($sel_shift); ?>') return;
    if (IS_DIRTY && !confirm('You have unsaved changes. Switch shift without saving?')) return;
    var d = document.getElementById('inp_date').value || '<?php echo htmlspecialchars($sel_date); ?>';
    window.location.href = '?date=' + encodeURIComponent(d) + '&shift=' + encodeURIComponent(sh);
}

function toggleTheme() {
    var cur = document.documentElement.getAttribute('data-theme');
    var nxt = (cur === 'dark') ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', nxt);
    try { localStorage.setItem('erp_theme', nxt); } catch(e){}
}

window.addEventListener('beforeunload', function(e){
    if (IS_DIRTY) { e.preventDefault(); e.returnValue = ''; }
});

document.addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key && e.key.toLowerCase() === 'z') {
        var tag = (document.activeElement && document.activeElement.tagName) ? document.activeElement.tagName.toUpperCase() : '';
        if (tag !== 'INPUT' && tag !== 'TEXTAREA') {
            e.preventDefault();
            undoLastAction();
        }
    }
});

document.addEventListener('DOMContentLoaded', function(){
    syncMachinePillsFromCells();
});
</script>
<?php $this->load->view('iso/checksheet_points_modal', array('default_sheet_code' => '')); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
