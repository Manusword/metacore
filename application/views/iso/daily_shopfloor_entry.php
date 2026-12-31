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
        border: 1px solid var(--ok-bd); background: var(--ok-bg); color: var(--ok-fg);
    }
    .mc-pill.is-off {
        border-color: var(--off-bd); background: var(--off-bg); color: var(--off-fg);
        text-decoration: line-through; opacity: 0.85;
    }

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
    .mc-col-actions { display: inline-flex; gap: 3px; margin-top: 3px; }
    .mc-mini-btn {
        border: 1px solid var(--border-strong); background: var(--surface); color: var(--text);
        border-radius: 4px; font-size: 9.5px; font-weight: 800; padding: 1px 5px; cursor: pointer;
    }
    .mc-mini-btn:hover { border-color: var(--accent); color: var(--accent); }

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
            <a class="btn-link-out" target="_blank" href="<?php echo site_url('Iso/print_rewinding_check'); ?>">Rewinding &#8599;</a>
        </div>
    </div>
</div>

<div class="container-wrap">
    <?php if (empty($mcs)): ?>
        <div class="mc-status-card" style="color:#b91c1c; font-weight:700;">No active machines found in Machine Master (`machine_list`).</div>
    <?php else: ?>

    <!-- Quick Step-1 Bar: Toggle Which Machines Ran Today -->
    <div class="mc-status-card">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
            <div style="font-size:12.5px; font-weight:800;">
                1&#65039;&#8419; Quick Machine Running / Off Switch
                <span style="font-weight:600; color:var(--muted); font-size:11.5px; margin-left:6px;">
                    (Jo machine aaj band hai us par click karke <b>OFF (—)</b> kar dein, phir upar <b>"1-Click: All Running M/Cs OK"</b> dabayein! Kisi cell par click karke <b>✓ OK → ✗ NG → — OFF</b> badal sakte hain.)
                </span>
            </div>
            <div style="font-size:11.5px; font-weight:700; color:var(--muted);">
                Legend:
                <span style="color:var(--ok-fg); font-weight:900;">&#10003; OK</span> &nbsp;|&nbsp;
                <span style="color:var(--ng-fg); font-weight:900;">&#10007; NG (Problem)</span> &nbsp;|&nbsp;
                <span style="color:var(--off-fg); font-weight:900;">&mdash; M/C Off</span>
            </div>
        </div>
        <div class="mc-pill-wrap">
            <?php foreach ($mcs as $mc): $mid = intval($mc['mc_id']); ?>
                <div class="mc-pill" id="mcpill_<?php echo $mid; ?>" data-mc="<?php echo $mid; ?>" onclick="toggleMachineOff(<?php echo $mid; ?>)">
                    <span class="mc-dot">&#9679;</span>
                    <span><?php echo htmlspecialchars($mc['name']); ?></span>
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
            <div style="display:flex; align-items:center; gap:6px;">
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
                        <th style="text-align:left; padding-left:8px; min-width:260px;">
                            Work / Check Point <span style="font-weight:600; color:var(--muted);">(Click row to mark all running M/Cs OK)</span>
                        </th>
                        <?php foreach ($mcs as $mc): $mid = intval($mc['mc_id']); ?>
                            <th>
                                <span class="mc-th-name"><?php echo htmlspecialchars($mc['name']); ?></span>
                                <?php if (!empty($mc['process_stage'])): ?>
                                    <span class="mc-th-stage"><?php echo htmlspecialchars($mc['process_stage']); ?></span>
                                <?php endif; ?>
                                <div class="mc-col-actions">
                                    <button type="button" class="mc-mini-btn" title="Mark machine OK in this sheet" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, 'OK')">&#10003;</button>
                                    <button type="button" class="mc-mini-btn" title="Mark machine OFF in this sheet" onclick="setSectionMachine('<?php echo htmlspecialchars($scode); ?>', <?php echo $mid; ?>, 'OFF')">&mdash;</button>
                                </div>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sec['items'] as $idx => $it):
                        $cat = $it['cat'] ?? '';
                        $tag = $it['tag'] ?? 'Daily';
                        $cat_cls = ($cat === 'C') ? 'tag-c' : (($cat === 'L') ? 'tag-l' : (($cat === 'I') ? 'tag-i' : (($cat === 'T') ? 'tag-t' : '')));
                    ?>
                    <tr>
                        <td class="col-sno" title="Click to mark entire row OK" onclick="markRowRunningOk('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>)">
                            <?php echo intval($idx); ?>
                        </td>
                        <td class="col-work" title="Click to mark entire row OK" onclick="markRowRunningOk('<?php echo htmlspecialchars($scode); ?>', <?php echo intval($idx); ?>)">
                            <?php if ($cat !== ''): ?><span class="tag-badge <?php echo $cat_cls; ?>"><?php echo htmlspecialchars($cat); ?></span><?php endif; ?>
                            <?php if ($tag === 'Weekly'): ?><span class="tag-badge tag-wk">Weekly</span><?php endif; ?>
                            <?php if ($tag === '15-Day'): ?><span class="tag-badge tag-15">15-Day</span><?php endif; ?>
                            <?php echo htmlspecialchars($it['work']); ?>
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

function renderCell(td, st) {
    td.setAttribute('data-st', st);
    td.textContent = (st === 'OK') ? '✓' : ((st === 'NG') ? '✗' : ((st === 'OFF') ? '—' : '·'));
}

function cycleCell(td) {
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

function toggleMachineOff(mcId) {
    var makeOff = !OFF_MACHINES[mcId];
    OFF_MACHINES[mcId] = makeOff;
    var cells = document.querySelectorAll('td.chk-cell[data-mc="' + mcId + '"]');
    for (var i = 0; i < cells.length; i++) {
        var sc = cells[i].getAttribute('data-sheet');
        if (sc === 'tpm' && !isSheetVisible('tpm')) continue;
        renderCell(cells[i], makeOff ? 'OFF' : 'OK');
    }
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
        var mid = pills[i].getAttribute('data-mc');
        var cells = document.querySelectorAll('td.chk-cell[data-mc="' + mid + '"]');
        var total = 0, offCnt = 0;
        for (var j = 0; j < cells.length; j++) {
            var st = cells[j].getAttribute('data-st') || '';
            if (st !== '') {
                total++;
                if (st === 'OFF') offCnt++;
            }
        }
        var isOff = (total > 0 && total === offCnt);
        OFF_MACHINES[mid] = isOff;
        if (isOff) {
            pills[i].classList.add('is-off');
            pills[i].querySelector('.mc-dot').textContent = '—';
        } else {
            pills[i].classList.remove('is-off');
            pills[i].querySelector('.mc-dot').textContent = '●';
        }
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

document.addEventListener('DOMContentLoaded', function(){
    syncMachinePillsFromCells();
});
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
