<?php
$active_plans = (isset($plans) && is_array($plans)) ? $plans : array();
$history_plans = (isset($all_plans) && is_array($all_plans)) ? $all_plans : array();
$prod_machines = (isset($machines) && is_array($machines)) ? $machines : array();
$mc_bd_map = (isset($bd_map) && is_array($bd_map)) ? $bd_map : array();
$down_mc_alerts = array();
foreach ($prod_machines as $pm_chk) {
    $pmid = intval($pm_chk['mc_id']);
    if (!empty($mc_bd_map[$pmid]) && $mc_bd_map[$pmid]['open_count'] > 0) {
        $down_mc_alerts[] = array('machine' => $pm_chk, 'bd' => $mc_bd_map[$pmid]);
    }
}
$ord_prod_summary = (isset($order_dashboard['product_summary']) && is_array($order_dashboard['product_summary'])) ? $order_dashboard['product_summary'] : array();
$ord_cust_queue = (isset($order_dashboard['customer_queue']) && is_array($order_dashboard['customer_queue'])) ? $order_dashboard['customer_queue'] : array();
$plan_links_map = (isset($plan_order_links) && is_array($plan_order_links)) ? $plan_order_links : array();
$shortage_items_cnt = 0;
foreach ($ord_prod_summary as $ops) { if (floatval($ops['net_shortage_kg']) > 0) $shortage_items_cnt++; }

// KPI Calculations
$kpi_active = count($active_plans);
$kpi_running = 0;
$kpi_urgent = 0;
$kpi_overdue = 0;
$kpi_target = 0;
$kpi_produced = 0;
$kpi_rem = 0;
$loaded_mc_map = array();
$today_ymd = date('Y-m-d');

$stage_counts = array('All' => count($prod_machines));
foreach ($prod_machines as $pm) {
    $st = !empty($pm['process_stage']) ? $pm['process_stage'] : 'Other';
    if (!isset($stage_counts[$st])) $stage_counts[$st] = 0;
    $stage_counts[$st]++;
}

$mc_name_map = array();
foreach ($prod_machines as $pm) {
    $mc_name_map[$pm['mc_id']] = $pm['mname'];
}

// Raw Wire MRP grouping by (input_wire_dia + material_grade)
$wire_mrp = array();

foreach ($active_plans as $p) {
    if ($p['status'] === 'Running') $kpi_running++;
    if ($p['priority'] === 'Urgent') $kpi_urgent++;
    if (!empty($p['due_date']) && $p['due_date'] < $today_ymd) $kpi_overdue++;

    $t = floatval($p['target_qty']);
    $pr = floatval($p['produced_qty']);
    $rem = max(0, $t - $pr);
    $kpi_target += $t;
    $kpi_produced += $pr;
    $kpi_rem += $rem;

    $m_ids = array_filter(explode(',', (string)$p['mc_id']));
    foreach ($m_ids as $mid) {
        if (isset($mc_name_map[$mid])) $loaded_mc_map[$mid] = true;
    }

    // Group Wire Requirement (Always shows exact RM Product Name + Material/Grade)
    $in_pname = !empty($p['in_name']) ? trim((string)$p['in_name']) : '';
    $wdia_raw = trim((string)$p['input_wire_dia']);
    $wmat = !empty($p['material_grade']) ? trim((string)$p['material_grade']) : (!empty($p['gname']) ? trim((string)$p['gname']) : 'SS/GI');
    if ($in_pname !== '') {
        $wdia = $in_pname;
    } elseif ($wdia_raw !== '') {
        $wdia = is_numeric($wdia_raw) ? ($wmat . ' ' . $wdia_raw . ' mm') : $wdia_raw;
    } else {
        $wdia = 'Unspecified Wire (' . $wmat . ')';
    }
    $wkey = strtoupper($wdia) . '||' . strtoupper($wmat);
    if (!isset($wire_mrp[$wkey])) {
        $wire_mrp[$wkey] = array(
            'wire_dia' => $wdia,
            'material' => $wmat,
            'plan_count' => 0,
            'rem_fg_qty' => 0,
            'rm_needed' => 0,
            'in_product_ids' => array(),
        );
    }
    $wire_mrp[$wkey]['plan_count']++;
    $wire_mrp[$wkey]['rem_fg_qty'] += $rem;
    $wire_mrp[$wkey]['rm_needed'] += ($rem * 1.03); // +3% scrap allowance
    if (!empty($p['in_product_id'])) {
        $wire_mrp[$wkey]['in_product_ids'][(int)$p['in_product_id']] = true;
    }
}

$overall_pct = ($kpi_target > 0) ? min(100, round(($kpi_produced / $kpi_target) * 100, 1)) : 0;
$loaded_mc_cnt = count($loaded_mc_map);
$total_mc_cnt = count($prod_machines);

if (!function_exists('rp_plan_title')) {
    function rp_plan_title($p) {
        if (!empty($p['spec_label'])) return $p['spec_label'];
        if (!empty($p['in_name']) || !empty($p['out_name'])) {
            return trim($p['in_name'] . ' -> ' . $p['out_name']);
        }
        return 'Job #' . $p['plan_id'];
    }
}

if (!function_exists('rp_rm_label')) {
    function rp_rm_label($p) {
        if (!empty($p['in_name'])) return $p['in_name'];
        $raw = trim((string)$p['input_wire_dia']);
        $mg = !empty($p['material_grade']) ? trim((string)$p['material_grade']) : (!empty($p['gname']) ? trim((string)$p['gname']) : '');
        if ($raw === '') return $mg !== '' ? ('Wire (' . $mg . ')') : '-';
        if (is_numeric($raw)) return trim($mg . ' ' . $raw . ' mm');
        if ($mg !== '' && stripos($raw, $mg) === false) return $raw . ' (' . $mg . ')';
        return $raw;
    }
}

if (!function_exists('rp_stage_dot')) {
    function rp_stage_dot($label, $state) {
        $s = trim((string)$state);
        if ($s === 'N/A') return '';
        $cls = 'rp-st-pend';
        if ($s === 'Done' || $s === 'Passed') $cls = 'rp-st-done';
        elseif ($s === 'In Progress') $cls = 'rp-st-run';
        elseif ($s === 'Hold') $cls = 'rp-st-hold';
        return '<span class="rp-st-pill ' . $cls . '" title="' . htmlspecialchars($label . ': ' . $s) . '">' . htmlspecialchars($label) . '</span>';
    }
}

if (!function_exists('rp_due_badge')) {
    function rp_due_badge($due_date) {
        if (empty($due_date)) return '<span class="rp-muted">No due date</span>';
        $d = date('Y-m-d', strtotime($due_date));
        $today = date('Y-m-d');
        $diff = (int)round((strtotime($d) - strtotime($today)) / 86400);
        if ($diff < 0) return '<span class="rp-due rp-due-over">Overdue ' . abs($diff) . 'd (' . date('d M', strtotime($d)) . ')</span>';
        if ($diff === 0) return '<span class="rp-due rp-due-today">Due Today</span>';
        if ($diff <= 3) return '<span class="rp-due rp-due-soon">Due in ' . $diff . 'd (' . date('d M', strtotime($d)) . ')</span>';
        return '<span class="rp-due rp-due-ok">' . date('d M', strtotime($d)) . ' (' . $diff . 'd)</span>';
    }
}

if (!function_exists('rp_grade_badge')) {
    function rp_grade_badge($grade_name) {
        $g = trim((string)$grade_name);
        if ($g === '' || $g === '-') return '<span style="font-size:10.5px; color:var(--erp-text-muted);">Grade: -</span>';
        $u = strtoupper($g);
        $map = array(
            '62A'  => array('bg' => 'rgba(37,99,235,0.11)',  'bd' => 'rgba(37,99,235,0.30)',  'fg' => 'var(--erp-cyan, #1d4ed8)'),
            '62B'  => array('bg' => 'rgba(99,102,241,0.12)', 'bd' => 'rgba(99,102,241,0.32)', 'fg' => '#6366f1'),
            '52B'  => array('bg' => 'rgba(217,119,6,0.12)',  'bd' => 'rgba(217,119,6,0.32)',  'fg' => 'var(--erp-amber, #b45309)'),
            '51A'  => array('bg' => 'rgba(16,185,129,0.12)', 'bd' => 'rgba(16,185,129,0.32)', 'fg' => 'var(--erp-green, #047857)'),
            '38B'  => array('bg' => 'rgba(147,51,234,0.11)', 'bd' => 'rgba(147,51,234,0.30)', 'fg' => 'var(--erp-purple, #7e22ce)'),
            'G304' => array('bg' => 'rgba(13,148,136,0.12)', 'bd' => 'rgba(13,148,136,0.32)', 'fg' => '#0d9488'),
        );
        if (isset($map[$u])) {
            $c = $map[$u];
        } else {
            $pal = array_values($map);
            $c = $pal[abs(crc32($u)) % count($pal)];
        }
        return '<span style="display:inline-block; padding:1px 6px; border-radius:4px; font-size:10.5px; font-weight:700; background:' . $c['bg'] . '; border:1px solid ' . $c['bd'] . '; color:' . $c['fg'] . ';">Grade: ' . htmlspecialchars($g) . '</span>';
    }
}

if (!function_exists('rp_packing_badge')) {
    function rp_packing_badge($packing) {
        $p = trim((string)$packing);
        if ($p === '' || $p === '-') return '';
        $u = strtoupper($p);
        if (strpos($u, 'WOOD') !== false || strpos($u, 'REEL') !== false) {
            $c = array('bg' => 'rgba(180,83,9,0.10)', 'bd' => 'rgba(180,83,9,0.28)', 'fg' => 'var(--erp-accent-text, #92400e)');
        } elseif (strpos($u, 'SPOOL') !== false) {
            $c = array('bg' => 'rgba(2,132,199,0.10)', 'bd' => 'rgba(2,132,199,0.28)', 'fg' => 'var(--erp-cyan, #0369a1)');
        } elseif (strpos($u, 'COIL') !== false) {
            $c = array('bg' => 'rgba(22,163,74,0.10)', 'bd' => 'rgba(22,163,74,0.28)', 'fg' => 'var(--erp-green, #15803d)');
        } elseif (strpos($u, 'BOBBIN') !== false) {
            $c = array('bg' => 'rgba(124,58,237,0.10)', 'bd' => 'rgba(124,58,237,0.28)', 'fg' => 'var(--erp-purple, #6d28d9)');
        } else {
            $c = array('bg' => 'rgba(100,116,139,0.12)', 'bd' => 'rgba(100,116,139,0.30)', 'fg' => 'var(--erp-text-label)');
        }
        return '<span style="display:inline-block; padding:1px 6px; border-radius:4px; font-size:10.5px; font-weight:600; background:' . $c['bg'] . '; border:1px solid ' . $c['bd'] . '; color:' . $c['fg'] . ';">' . htmlspecialchars($p) . '</span>';
    }
}
?>

<style>
    .rp-wrap { color: var(--erp-text); }
    .rp-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .rp-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .rp-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .rp-head-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .rp-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
        border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
        text-decoration: none !important; transition: all 0.15s ease;
    }
    .rp-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .rp-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .rp-btn.primary:hover { background: #cf6506; }

    /* KPI Strip */
    .rp-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1100px) { .rp-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .rp-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 12px 15px;
    }
    .rp-kpi.cyan { border-left-color: #38bdf8; }
    .rp-kpi.green { border-left-color: #4ade80; }
    .rp-kpi.red { border-left-color: #f87171; }
    .rp-kpi.purple { border-left-color: #c084fc; }
    .rp-kpi-lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 600; }
    .rp-kpi-val { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .rp-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 4px; }

    /* Main Tabs */
    .rp-main-tabs {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin-bottom: 14px; background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-radius: 9px; padding: 8px 12px;
    }
    .rp-tab-group { display: inline-flex; flex-wrap: wrap; gap: 6px; }
    .rp-tab-btn {
        background: var(--erp-row-odd); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label);
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .rp-tab-btn.active { background: #e37209; border-color: #e37209; color: #ffffff !important; }

    /* Stage filter chips for Kanban */
    .rp-stage-bar { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; align-items: center; }
    .rp-stage-chip {
        background: var(--erp-surface-alt); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label);
        padding: 4px 12px; border-radius: 999px; font-size: 11.5px; font-weight: 600; cursor: pointer;
    }
    .rp-stage-chip.active { background: rgba(56,189,248,0.2); border-color: #38bdf8; color: var(--erp-cyan); }

    /* Kanban Board — Horizontal Swimlanes (Compact Height) */
    .rp-board-shell { display: flex; flex-direction: column; gap: 8px; }
    .rp-pool-col { width: 100%; }
    .rp-machines-scroll {
        display: flex; flex-direction: column; gap: 7px; width: 100%;
    }
    .rp-mc-col { width: 100%; }

    .kanban-col-card {
        background: var(--erp-surface) !important; border: 1px solid var(--erp-border) !important;
        border-radius: 9px !important; overflow: visible;
        display: flex !important; flex-direction: row !important; align-items: stretch;
        box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    }
    .kanban-col-header {
        flex: 0 0 215px; width: 215px;
        background: var(--erp-surface-2) !important;
        border-bottom: none !important;
        border-right: 1px solid var(--erp-border) !important;
        padding: 8px 10px !important;
        border-radius: 9px 0 0 9px !important;
        display: flex; flex-direction: column; justify-content: center;
    }
    .machine-column, #unassigned-pool {
        flex: 1 1 auto; min-width: 0;
        min-height: 68px !important;
        background: var(--erp-surface-2) !important;
        padding: 6px 8px !important;
        border-radius: 0 9px 9px 0;
        display: flex; flex-direction: row; flex-wrap: nowrap;
        gap: 8px; overflow-x: auto; overflow-y: visible;
        align-items: stretch;
        scrollbar-width: thin;
    }
    .machine-column .empty-msg, #unassigned-pool .empty-msg {
        display: flex; align-items: center; gap: 8px;
        padding: 6px 12px !important; font-size: 11px;
        white-space: nowrap; opacity: 0.85;
    }

    /* Compact Horizontal Plan Card */
    .plan-card {
        flex: 0 0 295px; width: 295px; min-width: 280px;
        background: var(--erp-row-odd) !important; border: 1px solid var(--erp-border-strong) !important;
        border-radius: 7px !important; margin-bottom: 0 !important; color: var(--erp-text) !important;
        position: relative !important; z-index: 1; transition: transform 0.15s, border-color 0.15s;
    }
    .plan-card .card-body { padding: 6px 8px !important; }
    .plan-card:hover { transform: translateY(-1px); border-color: #e37209 !important; z-index: 30; }
    .plan-card:focus-within { z-index: 100 !important; }
    .plan-card.multi-machine-plan { background: var(--erp-accent-soft) !important; border-color: #d97706 !important; }
    .rp-card-ellipsis { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .cursor-grab { cursor: grab; }
    .cursor-grab:active { cursor: grabbing; }
    .ui-state-highlight {
        flex: 0 0 260px; min-width: 240px; min-height: 92px;
        border: 2px dashed #e37209; background: rgba(227,114,9,0.08);
        margin: 0; border-radius: 7px;
    }
    @media (max-width: 768px) {
        .kanban-col-card { flex-direction: column !important; }
        .kanban-col-header { flex: none; width: 100%; border-right: none !important; border-bottom: 1px solid var(--erp-border) !important; border-radius: 9px 9px 0 0 !important; }
        .machine-column, #unassigned-pool { border-radius: 0 0 9px 9px; }
    }

    /* Badges & Progress */
    .rp-code { background: var(--erp-surface-3); border: 1px solid var(--erp-border-strong); color: var(--erp-accent-text); padding: 2px 7px; border-radius: 4px; font-size: 10.5px; font-weight: 700; }
    .rp-prio-Urgent { background: rgba(239,68,68,0.22); color: var(--erp-red-light); border: 1px solid rgba(239,68,68,0.5); padding: 1px 6px; border-radius: 999px; font-size: 9.5px; font-weight: 700; }
    .rp-prio-High { background: rgba(251,146,60,0.22); color: var(--erp-orange-light); border: 1px solid rgba(251,146,60,0.45); padding: 1px 6px; border-radius: 999px; font-size: 9.5px; font-weight: 700; }
    .rp-prio-Normal { background: rgba(148,163,184,0.16); color: var(--erp-text-label); border: 1px solid rgba(148,163,184,0.35); padding: 1px 6px; border-radius: 999px; font-size: 9.5px; font-weight: 700; }
    .rp-prio-Low { background: rgba(100,116,139,0.15); color: var(--erp-text-muted); padding: 1px 6px; border-radius: 999px; font-size: 9.5px; font-weight: 600; }

    .rp-prog-track { height: 6px; background: var(--erp-input-bg); border-radius: 999px; overflow: hidden; margin: 5px 0; border: 1px solid var(--erp-border); }
    .rp-prog-fill { height: 100%; background: linear-gradient(90deg, #e37209, #4ade80); border-radius: 999px; }

    .rp-st-row { display: flex; flex-wrap: wrap; gap: 3px; margin-top: 5px; }
    .rp-st-pill { padding: 1px 5px; border-radius: 4px; font-size: 9.5px; font-weight: 700; }
    .rp-st-done { background: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45); }
    .rp-st-run { background: rgba(56,189,248,0.2); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.45); }
    .rp-st-pend { background: var(--erp-surface-2); color: var(--erp-text-muted); border: 1px solid var(--erp-border); }
    .rp-st-hold { background: rgba(239,68,68,0.2); color: var(--erp-red-light); border: 1px solid rgba(239,68,68,0.45); }

    .rp-due { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 4px; display: inline-block; }
    .rp-due-over { background: var(--erp-red-soft, rgba(239,68,68,0.18)); color: var(--erp-red, #dc2626); border: 1px solid rgba(239,68,68,0.4); }
    .rp-due-today { background: rgba(234,88,12,0.16); color: var(--erp-accent-text, #c2410c); border: 1px solid rgba(234,88,12,0.4); }
    .rp-due-soon { background: var(--erp-amber-soft, rgba(245,158,11,0.18)); color: var(--erp-amber, #b45309); border: 1px solid rgba(217,119,6,0.45); }
    .rp-due-ok { background: var(--erp-green-soft, rgba(34,197,94,0.14)); color: var(--erp-green, #15803d); border: 1px solid rgba(22,163,74,0.35); }
    .rp-muted { color: var(--erp-text-muted); font-size: 10.5px; }
    .rp-bom-link {
        display: inline-block; padding: 0; font-size: 10.5px; font-weight: 600;
        background: transparent !important; color: var(--erp-text-strong) !important;
        border: none !important; cursor: pointer; text-decoration: underline dotted !important;
    }
    .rp-bom-link:hover { color: var(--erp-accent-text) !important; text-decoration: underline !important; }
    .rp-item-click {
        cursor: pointer; border-bottom: 1px dotted currentColor; transition: color 0.15s;
    }
    .rp-item-click:hover { color: var(--erp-accent-text) !important; }

    .rp-mini-act {
        padding: 3px 7px; border-radius: 4px; font-size: 10.5px; font-weight: 700;
        border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 3px;
    }
    .rp-act-prog { background: #166534; color: #dcfce7 !important; }
    .rp-act-prog:hover { background: #15803d; }
    .rp-act-mc { background: #0369a1; color: #ffffff !important; }
    .rp-act-edit { background: rgba(227,114,9,0.22); color: var(--erp-accent-text) !important; border: 1px solid rgba(227,114,9,0.45); }
    .rp-act-del { background: rgba(239,68,68,0.2); color: var(--erp-red) !important; border: 1px solid rgba(239,68,68,0.4); }

    /* Tables */
    .rp-tbl-card { background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px; overflow: hidden; margin-bottom: 16px; }
    .rp-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .rp-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 11px; font-weight: 700;
        text-transform: uppercase; padding: 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .rp-tbl tbody td { padding: 9px 10px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .rp-tbl tbody tr:hover { background: var(--erp-input-ro); }
    .rp-tbl tfoot td { background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important; font-weight: 700; padding: 10px; border-top: 2px solid #e37209; }
</style>

<div class="main-content rp-wrap">
    <!-- Page Header -->
    <div class="rp-head">
        <div>
            <h1 class="rp-title">Production Plan</h1>
            <div class="rp-sub">Order scheduling &amp; machine tracker</div>
        </div>
        <div class="rp-head-btns">
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_order_wire_planning'; ?>" target="_blank" title="Open Printable Order-Wise Wire Planning Sheet">&#128424; Order Wire Plan</a>
            <a class="rp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>">
                <i class="i-Wrench"></i> Breakdowns<?php if (!empty($down_mc_alerts)) echo ' (' . count($down_mc_alerts) . ' Down)'; ?>
            </a>
            <a class="rp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>">
                <i class="i-Gear"></i> Machine Master (<?php echo $total_mc_cnt; ?>)
            </a>
            <button type="button" onclick="loadPlanModal('')" class="rp-btn primary" data-toggle="modal" data-target=".plan-modal-lg">
                <i class="i-Add"></i> + New Client Order Plan
            </button>
        </div>
    </div>

    <?php if (!empty($down_mc_alerts)) { ?>
    <!-- Live Machine Breakdown Alert Strip -->
    <div style="background:var(--erp-red-soft); border:1px solid rgba(239,68,68,0.45); border-left:4px solid #ef4444; border-radius:9px; padding:10px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
            <strong style="color:var(--erp-red); font-size:12.5px;">
                LIVE MACHINE BREAKDOWN ALERT (<?php echo count($down_mc_alerts); ?> Production Machine<?php echo count($down_mc_alerts) > 1 ? 's' : ''; ?> Affected)
            </strong>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-accent-text);">Open Breakdown Register &rarr;</a>
        </div>
        <div class="d-flex flex-wrap mt-2" style="gap:8px;">
            <?php foreach ($down_mc_alerts as $al) {
                $lo = $al['bd']['latest_open'];
                $oh = floor(intval($lo['ongoing_min']) / 60);
                $om = intval($lo['ongoing_min']) % 60;
                $is_stop = !empty($al['bd']['has_full_stop']);
            ?>
                <div style="background:var(--erp-surface); border:1px solid <?php echo $is_stop ? 'rgba(239,68,68,0.5)' : 'rgba(245,158,11,0.5)'; ?>; border-radius:7px; padding:5px 10px; font-size:11.5px; display:inline-flex; align-items:center; gap:8px;">
                    <span style="padding:1px 6px; border-radius:999px; font-size:10px; font-weight:800; background:<?php echo $is_stop ? 'var(--erp-red-soft)' : 'var(--erp-amber-soft)'; ?>; color:<?php echo $is_stop ? 'var(--erp-red)' : 'var(--erp-amber)'; ?>;">
                        <?php echo $is_stop ? 'STOPPED' : 'PARTIAL'; ?>
                    </span>
                    <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($al['machine']['mname']); ?></strong>
                    <span style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($lo['problem']); ?> (<?php echo $oh . 'h ' . $om . 'm'; ?>)</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown/' . intval($lo['maint_problem_id']); ?>" style="font-size:10.5px; font-weight:700; color:var(--erp-cyan);">Update</a>
                </div>
            <?php } ?>
        </div>
    </div>
    <?php } ?>

    <!-- KPI Strip -->
    <div class="rp-kpi-grid">
        <div class="rp-kpi">
            <div class="rp-kpi-lbl">Active Order Plans</div>
            <div class="rp-kpi-val"><?php echo number_format($kpi_active); ?></div>
            <div class="rp-kpi-sub">
                <span style="color: var(--erp-cyan);"><?php echo $kpi_running; ?> Running</span>
                <?php if ($kpi_urgent > 0) { ?> &bull; <span style="color: var(--erp-red-light);"><?php echo $kpi_urgent; ?> Urgent</span><?php } ?>
                <?php if ($kpi_overdue > 0) { ?> &bull; <span style="color: var(--erp-red);"><?php echo $kpi_overdue; ?> Overdue</span><?php } ?>
            </div>
        </div>
        <div class="rp-kpi cyan">
            <div class="rp-kpi-lbl">Total Planned Qty</div>
            <div class="rp-kpi-val"><?php echo number_format($kpi_target, 1); ?> <span style="font-size:12px; color: var(--erp-text-muted);">Kg</span></div>
            <div class="rp-kpi-sub">Active orders combined</div>
        </div>
        <div class="rp-kpi green">
            <div class="rp-kpi-lbl">Produced So Far</div>
            <div class="rp-kpi-val"><?php echo number_format($kpi_produced, 1); ?> <span style="font-size:12px; color: var(--erp-green);">(<?php echo $overall_pct; ?>%)</span></div>
            <div class="rp-prog-track"><div class="rp-prog-fill" style="width:<?php echo $overall_pct; ?>%;"></div></div>
        </div>
        <div class="rp-kpi red">
            <div class="rp-kpi-lbl">Balance Remaining</div>
            <div class="rp-kpi-val"><?php echo number_format($kpi_rem, 1); ?> <span style="font-size:12px; color: var(--erp-text-muted);">Kg</span></div>
            <div class="rp-kpi-sub">Est. Wire Need: <?php echo number_format($kpi_rem * 1.03, 1); ?> Kg</div>
        </div>
        <div class="rp-kpi purple">
            <div class="rp-kpi-lbl">Machines Loaded</div>
            <div class="rp-kpi-val"><?php echo $loaded_mc_cnt; ?> / <?php echo $total_mc_cnt; ?></div>
            <div class="rp-kpi-sub"><?php echo max(0, $total_mc_cnt - $loaded_mc_cnt); ?> machine(s) free</div>
        </div>
    </div>

    <?php
        $is_fg_plan_fn = function($p) {
            if (intval($p['design_stage'] ?? 0) === 3) return true;
            $op = strtolower(trim((string)($p['operation'] ?? '')));
            if ($op === 'finish') return true;
            $cat = strtolower(trim((string)($p['item_category'] ?? '')));
            if ($cat === 'rope' || $cat === 'fg') return true;
            if (!empty($p['customer_id']) && intval($p['customer_id']) > 0) return true;
            return false;
        };
        $fg_plans_only = array();
        foreach ($active_plans as $ap_fg) {
            if ($is_fg_plan_fn($ap_fg)) $fg_plans_only[] = $ap_fg;
        }
    ?>
    <!-- Mode Tabs -->
    <div class="rp-main-tabs">
        <div class="rp-tab-group">
            <button type="button" class="rp-tab-btn active" id="rp_tab_orders" onclick="switchRpTab('orders')">
                1. Customer Orders (<?php echo count($ord_cust_queue); ?>)
                <?php if ($shortage_items_cnt > 0) { ?>
                    <span style="background:#dc2626; color:#fff; padding:1px 6px; border-radius:999px; font-size:10px; margin-left:4px;"><?php echo $shortage_items_cnt; ?> Need Plan</span>
                <?php } ?>
            </button>
            <button type="button" class="rp-tab-btn" id="rp_tab_tracker" onclick="switchRpTab('tracker')">
                2. All Plans Tracker (<?php echo $kpi_active; ?>)
            </button>
            <button type="button" class="rp-tab-btn" id="rp_tab_fg" onclick="switchRpTab('fg')" style="border-color:rgba(22,163,74,0.45);">
                &#9733; FG Plans (<?php echo count($fg_plans_only); ?>)
            </button>
            <button type="button" class="rp-tab-btn" id="rp_tab_kanban" onclick="switchRpTab('kanban')">
                3. Assign Machines (Kanban)
            </button>
            <button type="button" class="rp-tab-btn" id="rp_tab_mrp" onclick="switchRpTab('mrp')">
                4. RM MRP &amp; History (<?php echo count($history_plans); ?>)
            </button>
            <button type="button" class="rp-tab-btn" id="rp_tab_lean" onclick="switchRpTab('lean')">
                5. Takt / CT / LT &amp; AI
                <?php if (!empty($lean_data['kpis']['bottlenecks']) && intval($lean_data['kpis']['bottlenecks']) > 0) { ?>
                    <span style="background:#dc2626; color:#fff; padding:1px 6px; border-radius:999px; font-size:10px; margin-left:4px;"><?php echo intval($lean_data['kpis']['bottlenecks']); ?> BN</span>
                <?php } ?>
            </button>
        </div>
        <div style="display:flex; gap:8px; align-items:center;">
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule'; ?>" class="rp-mini-act" style="background:var(--erp-cyan-soft); color:var(--erp-cyan) !important; border:1px solid rgba(2,132,199,0.4); text-decoration:none !important; padding:5px 10px;">+ New Customer Order</a>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>" class="rp-mini-act" style="background:var(--erp-green-soft); color:var(--erp-green) !important; border:1px solid rgba(34,197,94,0.4); text-decoration:none !important; padding:5px 10px;">Dispatch Entry</a>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- DEDICATED TAB: FG PLANS ONLY                              -->
    <!-- ========================================================= -->
    <div id="rp_pane_fg" style="display:none;">
        <div class="rp-tbl-card">
            <div style="padding:12px 16px; background:rgba(22,163,74,0.08); border-bottom:1px solid rgba(22,163,74,0.3); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                <div style="font-weight:800; color:var(--erp-green); font-size:13px;">&#9733; Finish Goods (FG) Production Plans (<?php echo count($fg_plans_only); ?>)</div>
                <span style="font-size:11px; color:var(--erp-text-muted);">Customer / Final FG Rope &amp; Strand plans — assign machines anytime from Edit</span>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl" style="width:100%;">
                    <thead>
                        <tr>
                            <th>Plan / PO</th>
                            <th>Customer &amp; Due</th>
                            <th>FG Product / Spec</th>
                            <th class="text-right">Target (Kg / Mtr)</th>
                            <th class="text-right">Done (Kg)</th>
                            <th class="text-right">Balance (Kg)</th>
                            <th>Machine</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($fg_plans_only)): ?>
                        <tr><td colspan="9" class="text-center rp-muted py-4">No active FG plans yet.</td></tr>
                    <?php else: foreach ($fg_plans_only as $fp):
                        $ft = floatval($fp['target_qty']); $fd = floatval($fp['produced_qty']); $fr = max(0, $ft - $fd);
                        $fm_ids = array_filter(explode(',', (string)$fp['mc_id']));
                        $fm_names = array();
                        foreach ($fm_ids as $fmid) { if (isset($mc_name_map[$fmid])) $fm_names[] = $mc_name_map[$fmid]; }
                    ?>
                        <tr style="border-left:3.5px solid #16a34a; background:rgba(22,163,74,0.04);">
                            <td>
                                <span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:9.5px;font-weight:800;background:rgba(22,163,74,0.16);color:#15803d;margin-right:4px;">&#9733; FG</span>
                                <span class="rp-code"><?php echo htmlspecialchars($fp['plan_code'] ?: ('P' . $fp['plan_id'])); ?></span>
                                <?php if (!empty($fp['order_ref'])): ?><div class="rp-muted mt-1">PO: <?php echo htmlspecialchars($fp['order_ref']); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <div style="font-weight:700;color:var(--erp-text-strong);"><?php echo htmlspecialchars($fp['customer_name'] ?: 'Stock / General'); ?></div>
                                <div class="mt-1"><?php echo rp_due_badge($fp['due_date']); ?></div>
                            </td>
                            <td>
                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars(rp_plan_title($fp)); ?></strong>
                                <?php if (!empty($fp['spool_coil'])): ?><div class="rp-muted"><?php echo htmlspecialchars($fp['spool_coil']); ?></div><?php endif; ?>
                            </td>
                            <td class="text-right font-weight-bold">
                                <?php echo number_format($ft, 1); ?> Kg
                                <?php if (floatval($fp['target_mtrs'] ?? 0) > 0): ?><div style="font-size:10px;color:var(--erp-text-muted);"><?php echo number_format(floatval($fp['target_mtrs'])); ?> mtr</div><?php endif; ?>
                            </td>
                            <td class="text-right" style="color:var(--erp-green);font-weight:700;"><?php echo number_format($fd, 1); ?></td>
                            <td class="text-right" style="color:<?php echo $fr > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;font-weight:700;"><?php echo number_format($fr, 1); ?></td>
                            <td>
                                <?php if (!empty($fm_names)): ?>
                                    <span style="font-weight:700;color:var(--erp-cyan);"><?php echo htmlspecialchars(implode(', ', $fm_names)); ?></span>
                                <?php else: ?>
                                    <span style="font-size:10.5px;color:var(--erp-amber);font-weight:700;">Not Assigned</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center"><span class="rp-code"><?php echo htmlspecialchars($fp['status']); ?></span></td>
                            <td class="text-center">
                                <button type="button" class="rp-mini-act" data-toggle="modal" data-target=".plan-modal-lg" onclick="loadPlanModal(<?php echo intval($fp['plan_id']); ?>);">Edit / M/C</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 5: TAKT / CYCLE / LEAD TIME & AI LINE BALANCING       -->
    <!-- ========================================================= -->
    <div id="rp_pane_lean" style="display:none;">
        <?php $this->load->view('common/lean_panel', array('lean_data' => $lean_data ?? array(), 'lean_mode' => 'plan')); ?>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 1: CUSTOMER ORDERS COMMAND CENTER (CONSOLIDATED+FIFO) -->
    <!-- ========================================================= -->
    <div id="rp_pane_orders">
        <div class="rp-tbl-card">
            <div style="padding:12px 16px; background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
                <div>
                    <div style="font-weight:700; color:var(--erp-accent-text); font-size:13.5px;">Customer Order Demand vs Ready FG Stock vs Machine Plans</div>
                    <div class="rp-muted">Same product ordered by multiple customers is consolidated automatically — click <b>+ Create Plan</b> to plan exact shortage</div>
                </div>
                <div style="display:flex; gap:6px;">
                    <button type="button" class="rp-stage-chip active" id="ord_sub_btn_prod" onclick="switchOrdSubView('prod')">
                        Product-Wise Shortage (<?php echo count($ord_prod_summary); ?>)
                    </button>
                    <button type="button" class="rp-stage-chip" id="ord_sub_btn_cust" onclick="switchOrdSubView('cust')">
                        Customer Urgent / FIFO Queue (<?php echo count($ord_cust_queue); ?>)
                    </button>
                </div>
            </div>

            <!-- SUB-VIEW A: Product-Wise Consolidated Shortage -->
            <div id="ord_sub_prod" class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th>Rope / Strand FG Product &amp; Grade</th>
                            <th>Customers &amp; Orders (Combined)</th>
                            <th class="text-right">Total Pending (Kg)</th>
                            <th class="text-right">Common FG Ready (Kg)</th>
                            <th class="text-right">Need to Make (Kg)</th>
                            <th class="text-right">Already Planned (Kg)</th>
                            <th class="text-right">Net Balance to Plan</th>
                            <th>Earliest Due</th>
                            <th class="text-center">1-Click Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sum_p_pend = 0; $sum_p_fg = 0; $sum_p_need = 0; $sum_p_plan = 0; $sum_p_short = 0;
                        if (empty($ord_prod_summary)) { ?>
                            <tr>
                                <td colspan="10" class="text-center rp-muted py-4">
                                    No pending customer orders right now. Click <b>+ New Customer Order</b> to add an order, or create a Make-to-Stock plan from <b>+ New Client Order Plan</b>.
                                </td>
                            </tr>
                        <?php } else {
                            foreach ($ord_prod_summary as $ps) {
                                $need_make = isset($ps['total_need_to_make_kg']) ? floatval($ps['total_need_to_make_kg']) : max(0, floatval($ps['total_pending_qty']) - floatval($ps['fg_stock_kg']));
                                $shortage = floatval($ps['net_shortage_kg']);
                                $sum_p_pend += floatval($ps['total_pending_qty']);
                                $sum_p_fg += floatval($ps['fg_stock_kg']);
                                $sum_p_need += $need_make;
                                $sum_p_plan += floatval($ps['active_plan_rem_kg']);
                                $sum_p_short += $shortage;

                                $cb_parts = array();
                                if (!empty($ps['customer_breakdown']) && is_array($ps['customer_breakdown'])) {
                                    foreach ($ps['customer_breakdown'] as $cn => $cq_v) {
                                        $cb_parts[] = $cn . ' (' . number_format($cq_v, 1) . ' Kg)';
                                    }
                                } else {
                                    $cb_parts = $ps['customer_names'];
                                }

                                $unp_dids = !empty($ps['unplanned_detail_ids']) ? $ps['unplanned_detail_ids'] : $ps['detail_ids'];
                                $prefill_payload = array(
                                    'product_id' => $ps['product_id'],
                                    'grade_id' => $ps['grade_id'],
                                    'grade_name' => $ps['grade_name'],
                                    'qty' => ($shortage > 0) ? $shortage : $need_make,
                                    'priority' => $ps['top_priority'],
                                    'due_date' => $ps['earliest_due'],
                                    'packing' => $ps['packing_type'],
                                    'detail_ids' => implode(',', $unp_dids),
                                    'po_ref' => count($ps['customer_names']) > 1 ? ('Multi-Customer (' . count($ps['customer_names']) . ')') : (!empty($ps['customer_names'][0]) ? $ps['customer_names'][0] : '')
                                );
                                $has_open_p = !empty($ps['active_plans']);
                        ?>
                            <tr>
                                <td><span class="rp-prio-<?php echo htmlspecialchars($ps['top_priority']); ?>"><?php echo htmlspecialchars($ps['top_priority']); ?></span></td>
                                <td>
                                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:5px; line-height:1.35;">
                                        <span class="rp-item-click" style="font-weight:700; color:var(--erp-text-strong);"
                                              onclick="openPlanItemLedgerModal(<?php echo intval($ps['product_id']); ?>, 0, '<?php echo htmlspecialchars(addslashes($ps['product_name'])); ?>')"
                                              title="Click for Day 1 to Last Day Production & Dispatch Ledger"><?php echo htmlspecialchars($ps['product_name']); ?></span>
                                        <span style="color:var(--erp-text-muted);">&bull;</span>
                                        <?php echo rp_grade_badge($ps['grade_name'] ?? ''); ?>
                                        <?php if (!empty($ps['packing_type'])) { ?>
                                            <span style="color:var(--erp-text-muted);">&bull;</span>
                                            <?php echo rp_packing_badge($ps['packing_type']); ?>
                                        <?php } ?>
                                    </div>
                                    <?php if (!empty($ps['design_info'])) { ?>
                                        <div style="margin-top:2px;">
                                            <a href="javascript:void(0)" class="rp-bom-link"
                                               onclick="openProductDesignModal(<?php echo intval($ps['design_info']['id']); ?>, '<?php echo htmlspecialchars(addslashes($ps['design_info']['design_code'] . ' • ' . $ps['product_name'])); ?>')"
                                               title="Click to view Product Design / BOM">
                                                <?php echo htmlspecialchars($ps['design_info']['design_code']); ?> (Stage <?php echo intval($ps['design_info']['stage_no']); ?> &bull; <?php echo intval($ps['design_info']['total_wires']); ?>w)
                                            </a>
                                        </div>
                                    <?php } else { ?>
                                        <div style="margin-top:2px;">
                                            <span style="font-size:10.5px; font-weight:700; color:var(--erp-red);">⚠ BOM Missing</span>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <span class="rp-code"><?php echo intval($ps['order_count']); ?> Order(s)</span>
                                    <div class="rp-muted mt-1"><?php echo htmlspecialchars(implode(' + ', $cb_parts)); ?></div>
                                </td>
                                <?php
                                    $wt_gm_ps = floatval($ps['design_info']['calc_wt_per_mtr_gm'] ?? 0);
                                    $to_mtr_html = function($kg) use ($wt_gm_ps) {
                                        if ($wt_gm_ps <= 0 || floatval($kg) <= 0) return '';
                                        return '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . number_format((floatval($kg) * 1000.0) / $wt_gm_ps) . ' mtr</div>';
                                    };
                                ?>
                                <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo number_format($ps['total_pending_qty'], 1); ?><?php echo $to_mtr_html($ps['total_pending_qty']); ?></td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format($ps['fg_stock_kg'], 1); ?><?php echo $to_mtr_html($ps['fg_stock_kg']); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format($need_make, 1); ?><?php echo $to_mtr_html($need_make); ?></td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-cyan);">
                                    <?php echo number_format($ps['active_plan_rem_kg'], 1); ?><?php echo $to_mtr_html($ps['active_plan_rem_kg']); ?>
                                    <?php if (!empty($ps['active_plans'])) {
                                        $pc_l = array();
                                        foreach ($ps['active_plans'] as $apl) $pc_l[] = $apl['plan_code'] . ' [' . $apl['status'] . ']';
                                        echo '<div style="font-size:10px; color:var(--erp-text-muted);">' . htmlspecialchars(implode(', ', $pc_l)) . '</div>';
                                    } ?>
                                </td>
                                <td class="text-right" style="font-weight:800; font-size:13px; color:<?php echo ($shortage > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                                    <?php echo ($shortage > 0) ? (number_format($shortage, 1) . ' Kg' . $to_mtr_html($shortage)) : 'Covered ✓'; ?>
                                </td>
                                <td><?php echo rp_due_badge($ps['earliest_due']); ?></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <?php if ($shortage <= 0 && $has_open_p) { ?>
                                        <span style="color:var(--erp-green); font-weight:800; font-size:11px;">✓ Covered</span>
                                    <?php } else { ?>
                                        <button type="button" class="rp-mini-act"
                                                style="background:<?php echo $has_open_p ? '#0284c7' : '#e37209'; ?>; color:#ffffff !important; padding:5px 10px;"
                                                data-toggle="modal" data-target=".plan-modal-lg"
                                                onclick='loadPlanModalWithPrefill(<?php echo json_encode($prefill_payload); ?>)'>
                                            <?php echo $has_open_p ? '+ Add to Open Plan' : '+ Create Plan'; ?>
                                        </button>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                    <?php if (!empty($ord_prod_summary)) { ?>
                    <tfoot>
                        <tr>
                            <td colspan="3">TOTAL (Combined Product &amp; Grade Demand)</td>
                            <td class="text-right"><?php echo number_format($sum_p_pend, 1); ?> Kg</td>
                            <td class="text-right" style="color:var(--erp-green);"><?php echo number_format($sum_p_fg, 1); ?> Kg</td>
                            <td class="text-right" style="color:var(--erp-accent-text);"><?php echo number_format($sum_p_need, 1); ?> Kg</td>
                            <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($sum_p_plan, 1); ?> Kg</td>
                            <td class="text-right" style="color:<?php echo ($sum_p_short > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo number_format($sum_p_short, 1); ?> Kg</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    <?php } ?>
                </table>
            </div>

            <!-- SUB-VIEW B: Customer-Wise Urgent -> Due Date -> FIFO Queue + Combined Summary Below -->
            <div id="ord_sub_cust" style="display:none;">
                <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th class="text-center">Queue #</th>
                            <th>Priority (Override)</th>
                            <th>Customer &amp; PO (FIFO Date)</th>
                            <th>Rope / Strand &amp; Grade</th>
                            <th>Due Date</th>
                            <th class="text-right">Pending (Kg)</th>
                            <th class="text-right">FG Ready (FIFO Alloc)</th>
                            <th>Production Plan Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $cq_tot_pend = 0; $cq_tot_alloc = 0; $cq_tot_need = 0;
                        if (empty($ord_cust_queue)) { ?>
                            <tr><td colspan="9" class="text-center rp-muted py-4">No pending customer orders in dispatch queue.</td></tr>
                        <?php } else {
                            $qidx = 1;
                            foreach ($ord_cust_queue as $cq) {
                                $did = intval($cq['details_id']);
                                $pend = floatval($cq['pending_qty']);
                                $ready = floatval($cq['fg_alloc_ready_kg']);
                                $fg_tot_item = isset($cq['fg_total_kg']) ? floatval($cq['fg_total_kg']) : $ready;
                                $wait_p = floatval($cq['waiting_prod_kg']);
                                $cq_tot_pend += $pend;
                                $cq_tot_alloc += $ready;
                                $cq_tot_need += $wait_p;
                                $prio = $cq['priority'];
                                $cq_is_planned = !empty($cq['is_fully_planned']);
                                $cq_exp_plans  = !empty($cq['explicit_plans']) ? $cq['explicit_plans'] : array();
                                $cq_open_pool  = !empty($cq['open_pool_plans']) ? $cq['open_pool_plans'] : array();
                                $cq_unp_qty    = isset($cq['unplanned_qty']) ? floatval($cq['unplanned_qty']) : $wait_p;
                                $one_prefill = array(
                                    'product_id' => $cq['product_id'],
                                    'grade_id' => $cq['product_grade'],
                                    'grade_name' => $cq['grade_name'],
                                    'qty' => ($cq_unp_qty > 0) ? $cq_unp_qty : (($wait_p > 0) ? $wait_p : $pend),
                                    'priority' => $prio,
                                    'due_date' => $cq['to_date'],
                                    'customer_id' => $cq['customer_id'],
                                    'po_ref' => $cq['customer_po'],
                                    'packing' => $cq['packing_type'],
                                    'detail_ids' => (string)$did
                                );
                        ?>
                            <tr>
                                <td class="text-center"><span class="rp-code">#<?php echo $qidx; ?></span></td>
                                <td>
                                    <select class="form-control form-control-sm" style="height:26px; font-size:11px; font-weight:700; width:92px;"
                                            onchange="changePlanOrderPriority(<?php echo $did; ?>, this.value);">
                                        <?php foreach (array('Urgent', 'High', 'Normal', 'Low') as $pv) { ?>
                                            <option value="<?php echo $pv; ?>" <?php if ($prio === $pv) echo 'selected'; ?>><?php echo $pv; ?></option>
                                        <?php } ?>
                                    </select>
                                </td>
                                <td>
                                    <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($cq['customer_name']); ?></div>
                                    <div class="rp-muted">PO: <b><?php echo htmlspecialchars($cq['customer_po']); ?></b> &bull; <?php echo !empty($cq['customer_po_date']) ? date('d M Y', strtotime($cq['customer_po_date'])) : '-'; ?></div>
                                </td>
                                <td>
                                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:5px; line-height:1.35;">
                                        <span class="rp-item-click" style="font-weight:700; color:var(--erp-text-strong);"
                                              onclick="openPlanItemLedgerModal(<?php echo intval($cq['product_id']); ?>, <?php echo intval($cq['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($cq['product_name'])); ?>')"
                                              title="Click for Day 1 to Last Day Production & Dispatch Ledger"><?php echo htmlspecialchars($cq['product_name']); ?></span>
                                        <span style="color:var(--erp-text-muted);">&bull;</span>
                                        <?php echo rp_grade_badge($cq['grade_name'] ?? ''); ?>
                                        <?php if (!empty($cq['packing_type'])) { ?>
                                            <span style="color:var(--erp-text-muted);">&bull;</span>
                                            <?php echo rp_packing_badge($cq['packing_type']); ?>
                                        <?php } ?>
                                    </div>
                                </td>
                                <td><?php echo rp_due_badge($cq['to_date']); ?></td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo number_format($pend, 1); ?> Kg</td>
                                <td class="text-right">
                                    <?php if ($ready >= $pend) { ?>
                                        <span style="color:var(--erp-green); font-weight:800;">Ready: <?php echo number_format($ready, 1); ?> Kg ✓</span>
                                    <?php } elseif ($ready > 0) { ?>
                                        <span style="color:var(--erp-amber); font-weight:700;">Alloc: <?php echo number_format($ready, 1); ?> Kg</span>
                                        <div style="font-size:10.5px; color:var(--erp-red); font-weight:700;">Need: <?php echo number_format($wait_p, 1); ?> Kg</div>
                                    <?php } elseif ($fg_tot_item > 0) { ?>
                                        <span style="color:var(--erp-text-muted); font-size:11px;">0 Kg (<?php echo number_format($fg_tot_item, 1); ?> Kg &rarr; higher #)</span>
                                        <div style="font-size:10.5px; color:var(--erp-red); font-weight:700;">Need: <?php echo number_format($wait_p, 1); ?> Kg</div>
                                    <?php } else { ?>
                                        <span style="color:var(--erp-text-muted); font-size:11px;">0 Kg Ready</span>
                                        <div style="font-size:10.5px; color:var(--erp-red); font-weight:700;">Need: <?php echo number_format($wait_p, 1); ?> Kg</div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (!empty($cq_exp_plans)) {
                                        $pl_txt = array();
                                        foreach ($cq_exp_plans as $lp) $pl_txt[] = ($lp['plan_code'] ?: ('P' . $lp['plan_id'])) . ' [' . $lp['status'] . ']';
                                    ?>
                                        <span style="color:var(--erp-green); font-weight:800; font-size:11px;">✓ Planned: <?php echo htmlspecialchars(implode(', ', $pl_txt)); ?></span>
                                    <?php } else { ?>
                                        <span style="color:var(--erp-red); font-weight:700; font-size:11px;">Not Planned Yet</span>
                                        <?php if (!empty($cq_open_pool)) { ?>
                                            <div style="font-size:10px; color:var(--erp-amber); font-weight:700;">Open: <?php echo htmlspecialchars($cq_open_pool[0]['plan_code']); ?> [<?php echo htmlspecialchars($cq_open_pool[0]['status']); ?>]</div>
                                        <?php } ?>
                                    <?php } ?>
                                </td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <?php if ($ready > 0) { ?>
                                        <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>" class="rp-mini-act rp-act-prog" style="text-decoration:none !important;">Dispatch</a>
                                    <?php } ?>
                                    <?php if ($cq_is_planned && !empty($cq_exp_plans)) { ?>
                                        <button type="button" class="rp-mini-act rp-act-edit"
                                                data-toggle="modal" data-target=".plan-modal-lg"
                                                onclick="loadPlanModal(<?php echo intval($cq_exp_plans[0]['plan_id']); ?>)">View / Edit Plan</button>
                                    <?php } elseif ($wait_p > 0) { ?>
                                        <button type="button" class="rp-mini-act"
                                                style="background:<?php echo !empty($cq_open_pool) ? '#0284c7' : '#e37209'; ?>; color:#fff !important;"
                                                data-toggle="modal" data-target=".plan-modal-lg"
                                                onclick='loadPlanModalWithPrefill(<?php echo json_encode($one_prefill); ?>)'>
                                            <?php echo !empty($cq_open_pool) ? ('+ Add to ' . htmlspecialchars($cq_open_pool[0]['plan_code'])) : '+ Plan'; ?>
                                        </button>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php $qidx++; } } ?>
                    </tbody>
                    <?php if (!empty($ord_cust_queue)) { ?>
                    <tfoot>
                        <tr>
                            <td colspan="5">QUEUE TOTAL (Common FG is allocated once in Priority &rarr; FIFO order — never double-counted)</td>
                            <td class="text-right"><?php echo number_format($cq_tot_pend, 1); ?> Kg</td>
                            <td class="text-right">
                                <span style="color:var(--erp-green);">FG: <?php echo number_format($cq_tot_alloc, 1); ?> Kg</span>
                                &nbsp;|&nbsp;
                                <span style="color:var(--erp-red);">Need: <?php echo number_format($cq_tot_need, 1); ?> Kg</span>
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                    <?php } ?>
                </table>
                </div>

                <!-- COMBINED PRODUCT & GRADE SUMMARY TABLE (Right Below Customer Queue) -->
                <?php if (!empty($ord_prod_summary)) { ?>
                <div style="border-top:2px solid #e37209; background:var(--erp-surface-2); padding:10px 15px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
                    <div>
                        <strong style="color:var(--erp-accent-text); font-size:13px;">Combined Production Summary (Product &amp; Grade Wise — Multi-Customer Merged)</strong>
                        <span class="rp-muted" style="margin-left:8px;">Formula: <b>Total Pending &minus; Common FG Ready = Total Need to Make</b> &rarr; minus Active Plan = Net Balance to Plan</span>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="rp-tbl">
                        <thead>
                            <tr>
                                <th>Rope / Strand &amp; Grade</th>
                                <th>Combined Customers</th>
                                <th class="text-right">Total Pending (Kg)</th>
                                <th class="text-right">Common FG Stock (Kg)</th>
                                <th class="text-right">Total Need to Make (Kg)</th>
                                <th class="text-right">Active Plan Rem (Kg)</th>
                                <th class="text-right">Net Balance to Plan</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ord_prod_summary as $ps) {
                                $need_make = isset($ps['total_need_to_make_kg']) ? floatval($ps['total_need_to_make_kg']) : max(0, floatval($ps['total_pending_qty']) - floatval($ps['fg_stock_kg']));
                                $shortage = floatval($ps['net_shortage_kg']);
                                $cb_parts = array();
                                if (!empty($ps['customer_breakdown']) && is_array($ps['customer_breakdown'])) {
                                    foreach ($ps['customer_breakdown'] as $cn => $cq_v) {
                                        $cb_parts[] = $cn . ': ' . number_format($cq_v, 1) . ' Kg';
                                    }
                                } else {
                                    $cb_parts = $ps['customer_names'];
                                }
                                $comb_unp_dids = !empty($ps['unplanned_detail_ids']) ? $ps['unplanned_detail_ids'] : $ps['detail_ids'];
                                $comb_has_open = !empty($ps['active_plans']);
                                $comb_prefill = array(
                                    'product_id' => $ps['product_id'],
                                    'grade_id' => $ps['grade_id'],
                                    'grade_name' => $ps['grade_name'],
                                    'qty' => ($shortage > 0) ? $shortage : $need_make,
                                    'priority' => $ps['top_priority'],
                                    'due_date' => $ps['earliest_due'],
                                    'packing' => $ps['packing_type'],
                                    'detail_ids' => implode(',', $comb_unp_dids),
                                    'po_ref' => count($ps['customer_names']) > 1 ? ('Multi-Customer (' . count($ps['customer_names']) . ')') : (!empty($ps['customer_names'][0]) ? $ps['customer_names'][0] : '')
                                );
                            ?>
                            <tr>
                                <td>
                                    <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($ps['product_name']); ?></strong>
                                    <span style="font-size:11px; color:var(--erp-cyan); font-weight:700; margin-left:6px;">(<?php echo htmlspecialchars($ps['grade_name'] ?: '-'); ?>)</span>
                                </td>
                                <td style="font-size:11.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars(implode(' + ', $cb_parts)); ?></td>
                                <td class="text-right" style="font-weight:700;"><?php echo number_format($ps['total_pending_qty'], 1); ?> Kg</td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format($ps['fg_stock_kg'], 1); ?> Kg</td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format($need_make, 1); ?> Kg</td>
                                <td class="text-right" style="font-weight:700; color:var(--erp-cyan);">
                                    <?php echo number_format($ps['active_plan_rem_kg'], 1); ?> Kg
                                    <?php if (!empty($ps['active_plans'])) {
                                        $pc_l = array();
                                        foreach ($ps['active_plans'] as $apl) $pc_l[] = $apl['plan_code'] . ' [' . $apl['status'] . ']';
                                        echo '<div style="font-size:10px; color:var(--erp-text-muted);">' . htmlspecialchars(implode(', ', $pc_l)) . '</div>';
                                    } ?>
                                </td>
                                <td class="text-right" style="font-weight:800; color:<?php echo ($shortage > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                                    <?php echo ($shortage > 0) ? (number_format($shortage, 1) . ' Kg') : 'Covered ✓'; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($shortage <= 0 && $comb_has_open) { ?>
                                        <span style="color:var(--erp-green); font-weight:800; font-size:11px;">✓ Covered</span>
                                    <?php } else { ?>
                                        <button type="button" class="rp-mini-act"
                                                style="background:<?php echo $comb_has_open ? '#0284c7' : '#e37209'; ?>; color:#ffffff !important; padding:4px 9px;"
                                                data-toggle="modal" data-target=".plan-modal-lg"
                                                onclick='loadPlanModalWithPrefill(<?php echo json_encode($comb_prefill); ?>)'>
                                            <?php echo $comb_has_open ? '+ Add to Open Plan' : '+ Combined Plan'; ?>
                                        </button>
                                    <?php } ?>
                                </td>
                            </tr>
                            <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">GRAND TOTAL</td>
                                <td class="text-right"><?php echo number_format($sum_p_pend, 1); ?> Kg</td>
                                <td class="text-right" style="color:var(--erp-green);"><?php echo number_format($sum_p_fg, 1); ?> Kg</td>
                                <td class="text-right" style="color:var(--erp-accent-text);"><?php echo number_format($sum_p_need, 1); ?> Kg</td>
                                <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($sum_p_plan, 1); ?> Kg</td>
                                <td class="text-right" style="color:<?php echo ($sum_p_short > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo number_format($sum_p_short, 1); ?> Kg</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 2: MACHINE SCHEDULING KANBAN BOARD                    -->
    <!-- ========================================================= -->
    <div id="rp_pane_kanban" style="display:none;">
        <!-- Stage Filter Bar -->
        <div class="rp-stage-bar">
            <span style="font-size:11px; font-weight:700; color: var(--erp-text-muted); margin-right:4px;">SHOW MACHINES:</span>
            <button type="button" class="rp-stage-chip active" onclick="filterKanbanStage('ALL', this)">All Stranding &amp; Closing (<?php echo $total_mc_cnt; ?>)</button>
            <?php foreach (array('Stranding', 'Rope Closing') as $stName) {
                $sc = isset($stage_counts[$stName]) ? $stage_counts[$stName] : 0;
                if ($sc > 0) {
            ?>
                <button type="button" class="rp-stage-chip" onclick="filterKanbanStage('<?php echo htmlspecialchars($stName); ?>', this)">
                    <?php echo htmlspecialchars($stName); ?> (<?php echo $sc; ?>)
                </button>
            <?php } } ?>
        </div>

        <div class="rp-board-shell">
            <!-- Unassigned Client Order Pool (Compact Horizontal Lane) -->
            <div class="rp-pool-col">
                <div class="card kanban-col-card" style="border-left: 4px solid #f59e0b !important;">
                    <div class="kanban-col-header">
                        <div class="d-flex justify-content-between align-items-center">
                            <div style="font-weight:800; color: var(--erp-amber); font-size:12.5px;">📦 Order Pool</div>
                            <?php
                            $unassigned_plans = array_filter($active_plans, function($p) {
                                return empty($p['mc_id']);
                            });
                            ?>
                            <span class="rp-code"><?php echo count($unassigned_plans); ?></span>
                        </div>
                        <div class="rp-muted mt-1" style="font-size:10px;">Unassigned &bull; Drag to machine lane ↓</div>
                    </div>
                    <div id="unassigned-pool">
                        <?php if (empty($unassigned_plans)) { ?>
                            <div class="rp-muted empty-msg">✓ No unassigned orders — Click <b>+ New Client Order Plan</b> to add one.</div>
                        <?php } else {
                            foreach ($unassigned_plans as $p) {
                                $t = floatval($p['target_qty']);
                                $pr = floatval($p['produced_qty']);
                                $rem = max(0, $t - $pr);
                                $pct = ($t > 0) ? min(100, round(($pr / $t) * 100)) : 0;
                        ?>
                            <div class="card plan-card cursor-grab" data-plan-id="<?php echo $p['plan_id']; ?>" id="plan-<?php echo $p['plan_id']; ?>" style="border-left: 4px solid #f59e0b !important;">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center" style="gap:4px;">
                                        <div class="d-flex align-items-center" style="gap:4px;">
                                            <span class="rp-code"><?php echo htmlspecialchars($p['plan_code'] ? $p['plan_code'] : 'P' . $p['plan_id']); ?></span>
                                            <span class="rp-prio-<?php echo htmlspecialchars($p['priority']); ?>"><?php echo htmlspecialchars($p['priority']); ?></span>
                                        </div>
                                        <?php echo rp_due_badge($p['due_date']); ?>
                                    </div>
                                    <div class="rp-card-ellipsis mt-1" style="font-weight:700; color: var(--erp-text-strong); font-size:12px;" title="<?php echo htmlspecialchars(rp_plan_title($p)); ?>">
                                        <?php echo htmlspecialchars(rp_plan_title($p)); ?>
                                    </div>
                                    <div class="rp-muted rp-card-ellipsis" style="font-size:10px;">
                                        <?php if (!empty($p['customer_name'])) echo '<b>' . htmlspecialchars($p['customer_name']) . '</b>'; ?>
                                        <?php if (!empty($p['order_ref'])) echo ' | ' . htmlspecialchars($p['order_ref']); ?>
                                        &bull; RM: <b style="color: var(--erp-cyan);"><?php echo htmlspecialchars(rp_rm_label($p)); ?></b>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:10.5px;">
                                        <span>Tgt: <b><?php echo number_format($t, 1); ?></b></span>
                                        <span>Rem: <b style="color: var(--erp-red);"><?php echo number_format($rem, 1); ?> Kg</b></span>
                                        <span style="color: var(--erp-accent-text); font-weight:700; font-size:10px;"><?php echo htmlspecialchars($p['process_stage']); ?></span>
                                    </div>
                                    <div class="rp-prog-track" style="height:4px; margin:3px 0;"><div class="rp-prog-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                                    <div class="d-flex justify-content-between align-items-center pt-1" style="border-top: 1px solid var(--erp-border);">
                                        <button type="button" class="rp-mini-act rp-act-prog" style="padding:1px 6px; font-size:10px;" onclick='openQuickProgressModal(<?php echo json_encode($p); ?>)'>+ Progress</button>
                                        <div style="display:flex; gap:4px;">
                                            <button type="button" onclick="loadPlanModal(<?php echo $p['plan_id']; ?>)" class="rp-mini-act rp-act-edit" style="padding:1px 6px; font-size:10px;" data-toggle="modal" data-target=".plan-modal-lg">Edit</button>
                                            <button type="button" onclick="deletePlan(<?php echo $p['plan_id']; ?>)" class="rp-mini-act rp-act-del" style="padding:1px 6px; font-size:10px;">&times;</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } } ?>
                    </div>
                </div>
            </div>

            <!-- Production Machine Swimlanes (Compact Horizontal Rows) -->
            <div class="rp-machines-scroll">
                <?php foreach ($prod_machines as $m) {
                    $machine_plans = array_filter($active_plans, function($p) use ($m) {
                        if (empty($p['mc_id'])) return false;
                        return in_array($m['mc_id'], explode(',', $p['mc_id']));
                    });

                    usort($machine_plans, function($a, $b) use ($m) {
                        $mc_id = $m['mc_id'];
                        $orders_a = !empty($a['mc_orders']) ? json_decode($a['mc_orders'], true) : array();
                        $order_a = isset($orders_a[$mc_id]) ? intval($orders_a[$mc_id]) : intval($a['plan_order']);
                        $orders_b = !empty($b['mc_orders']) ? json_decode($b['mc_orders'], true) : array();
                        $order_b = isset($orders_b[$mc_id]) ? intval($orders_b[$mc_id]) : intval($b['plan_order']);
                        if ($order_a == $order_b) return intval($a['plan_id']) - intval($b['plan_id']);
                        return $order_a - $order_b;
                    });
                ?>
                <?php
                    $m_bd = isset($mc_bd_map[intval($m['mc_id'])]) ? $mc_bd_map[intval($m['mc_id'])] : null;
                    $m_is_down = ($m_bd && $m_bd['has_full_stop']);
                    $m_is_part = ($m_bd && !$m_is_down && $m_bd['has_partial_issue']);
                ?>
                    <div class="rp-mc-col" data-mc-stage="<?php echo htmlspecialchars($m['process_stage']); ?>">
                        <div class="card kanban-col-card" style="<?php echo $m_is_down ? 'border:2px solid #ef4444 !important;' : ($m_is_part ? 'border:2px solid #f59e0b !important;' : ''); ?>">
                            <div class="kanban-col-header" style="<?php echo $m_is_down ? 'background:var(--erp-red-soft) !important;' : ''; ?>">
                                <div class="d-flex justify-content-between align-items-center" style="gap:4px;">
                                    <span class="rp-card-ellipsis" style="font-weight:800; color: var(--erp-text-strong); font-size:12.5px;" title="<?php echo htmlspecialchars($m['mname']); ?>"><?php echo htmlspecialchars($m['mname']); ?></span>
                                    <div style="display:flex; align-items:center; gap:4px; flex-shrink:0;">
                                        <span class="rp-code"><?php echo count($machine_plans); ?></span>
                                        <a href="<?php echo base_url() . 'index.php/Production/print_operator_plan/' . $m['mc_id']; ?>" target="_blank" class="rp-mini-act" style="background:#e37209; color:#ffffff !important; text-decoration:none !important; padding:1px 6px; font-size:10px;">Print</a>
                                    </div>
                                </div>
                                <div class="rp-muted mt-1" style="font-size:10px; line-height:1.3;">
                                    <?php echo htmlspecialchars($m['process_stage']); ?>
                                    <?php if (!empty($m['no_of_bobbins'])) echo ' &bull; ' . (int)$m['no_of_bobbins'] . ' Bob'; ?>
                                    <?php if (!empty($m['payoff_bobbin_size'])) echo ' (' . htmlspecialchars($m['payoff_bobbin_size']) . ')'; ?>
                                </div>
                                <?php if ($m_is_down || $m_is_part) {
                                    $lo = $m_bd['latest_open'];
                                    $oh = floor(intval($lo['ongoing_min']) / 60);
                                    $om = intval($lo['ongoing_min']) % 60;
                                ?>
                                    <div style="margin-top:4px; padding:2px 6px; border-radius:4px; background:<?php echo $m_is_down ? 'rgba(239,68,68,0.18)' : 'rgba(245,158,11,0.18)'; ?>; font-size:9.5px; line-height:1.25;">
                                        <b style="color:<?php echo $m_is_down ? 'var(--erp-red)' : 'var(--erp-amber)'; ?>;">
                                            <?php echo $m_is_down ? 'BREAKDOWN' : 'FAULT'; ?> (<?php echo $oh . 'h ' . $om . 'm'; ?>)
                                        </b>
                                        <div class="rp-card-ellipsis" style="color:var(--erp-text-strong);" title="<?php echo htmlspecialchars($lo['problem']); ?>"><?php echo htmlspecialchars($lo['problem']); ?></div>
                                    </div>
                                <?php } ?>
                            </div>
                            <div class="machine-column" id="mc-<?php echo $m['mc_id']; ?>" data-mc-id="<?php echo $m['mc_id']; ?>">
                                <?php if (empty($machine_plans)) { ?>
                                    <div class="rp-muted empty-msg">Free / Idle <span style="opacity:0.75;">&bull; Drag order card here →</span></div>
                                <?php } else {
                                    $idx = 1;
                                    foreach ($machine_plans as $p) {
                                        $t = floatval($p['target_qty']);
                                        $pr = floatval($p['produced_qty']);
                                        $rem = max(0, $t - $pr);
                                        $pct = ($t > 0) ? min(100, round(($pr / $t) * 100)) : 0;
                                        $m_ids = array_filter(explode(',', (string)$p['mc_id']));
                                        $is_multi = count($m_ids) > 1;
                                        $border_style = $is_multi ? 'border-left: 4px solid #c084fc !important;' : ($p['status'] === 'Running' ? 'border-left: 4px solid #4ade80 !important;' : 'border-left: 4px solid #38bdf8 !important;');

                                        $start_times = !empty($p['mc_start_times']) ? json_decode($p['mc_start_times'], true) : array();
                                        $finish_times = !empty($p['mc_finish_times']) ? json_decode($p['mc_finish_times'], true) : array();
                                        $mc_start = isset($start_times[$m['mc_id']]) ? $start_times[$m['mc_id']] : $p['start_date_time'];
                                        $mc_finish = isset($finish_times[$m['mc_id']]) ? $finish_times[$m['mc_id']] : $p['finish_date_time'];
                                        $p_links = isset($plan_links_map[intval($p['plan_id'])]) ? $plan_links_map[intval($p['plan_id'])] : array();
                                        $order_sub_txt = '';
                                        if (!empty($p_links)) {
                                            $lk_parts = array();
                                            foreach ($p_links as $lk) $lk_parts[] = ($lk['customer_po'] ?: 'Order') . ' (' . ($lk['customer_name'] ?: 'Client') . ')';
                                            $order_sub_txt = implode(', ', $lk_parts);
                                        } elseif (!empty($p['customer_name']) || !empty($p['order_ref'])) {
                                            $order_sub_txt = trim($p['customer_name'] . ($p['order_ref'] ? ' | ' . $p['order_ref'] : ''));
                                        }
                                ?>
                                    <div class="card plan-card cursor-grab <?php echo $is_multi ? 'multi-machine-plan' : ''; ?>" data-plan-id="<?php echo $p['plan_id']; ?>" id="plan-mc-<?php echo $m['mc_id']; ?>-<?php echo $p['plan_id']; ?>" style="<?php echo $border_style; ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center" style="gap:4px;">
                                                <div class="d-flex align-items-center" style="gap:3px;">
                                                    <span class="rp-code"><?php echo htmlspecialchars($p['plan_code'] ? $p['plan_code'] : 'P' . $p['plan_id']); ?></span>
                                                    <span style="background:rgba(34,197,94,0.18); color: var(--erp-green); border:1px solid rgba(34,197,94,0.4); padding:0 5px; border-radius:4px; font-size:9.5px; font-weight:800;">Q<?php echo $idx; ?></span>
                                                    <span class="rp-prio-<?php echo htmlspecialchars($p['priority']); ?>"><?php echo htmlspecialchars($p['priority']); ?></span>
                                                </div>
                                                <?php echo rp_due_badge($p['due_date']); ?>
                                            </div>

                                            <div class="rp-card-ellipsis mt-1" style="font-weight:700; color: var(--erp-text-strong); font-size:12px;" title="<?php echo htmlspecialchars(rp_plan_title($p)); ?>">
                                                <?php echo htmlspecialchars(rp_plan_title($p)); ?>
                                            </div>

                                            <div class="rp-card-ellipsis" style="font-size:10px; color:<?php echo !empty($p_links) ? 'var(--erp-green)' : ($order_sub_txt !== '' ? 'var(--erp-text-muted)' : 'var(--erp-amber)'); ?>; font-weight:<?php echo !empty($p_links) ? '700' : '600'; ?>;" title="<?php echo htmlspecialchars($order_sub_txt ?: 'Stock Plan (No Customer Order)'); ?>">
                                                <?php echo htmlspecialchars($order_sub_txt ?: 'Stock Plan'); ?> &bull; RM: <b style="color: var(--erp-cyan);"><?php echo htmlspecialchars(rp_rm_label($p)); ?></b>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center mt-1" style="font-size:10.5px; color: var(--erp-text-label);">
                                                <span>Tgt: <b><?php echo number_format($t, 1); ?></b></span>
                                                <span>Done: <b style="color: var(--erp-green);"><?php echo number_format($pr, 1); ?></b></span>
                                                <span>Rem: <b style="color: var(--erp-red);"><?php echo number_format($rem, 1); ?> Kg</b></span>
                                                <span style="font-weight:800; color: var(--erp-accent-text);"><?php echo $pct; ?>%</span>
                                            </div>
                                            <div class="rp-prog-track" style="height:4px; margin:3px 0;"><div class="rp-prog-fill" style="width:<?php echo $pct; ?>%;"></div></div>

                                            <div class="d-flex justify-content-between align-items-center" style="font-size:9.5px; gap:4px;">
                                                <div class="rp-st-row" style="margin:0;">
                                                    <?php
                                                    echo rp_stage_dot('Sp', $p['stage_spooling']);
                                                    echo rp_stage_dot('St', $p['stage_stranding']);
                                                    echo rp_stage_dot('Cl', $p['stage_closing']);
                                                    echo rp_stage_dot('Rw', $p['stage_rewinding']);
                                                    echo rp_stage_dot('QC', $p['stage_qc']);
                                                    ?>
                                                </div>
                                                <span class="rp-muted" style="font-size:9.5px; white-space:nowrap;">Est: <b style="color: var(--erp-cyan);"><?php echo !empty($mc_finish) ? date('d M H:i', strtotime($mc_finish)) : '-'; ?></b></span>
                                            </div>

                                            <?php if ($is_multi) {
                                                $mnames = array();
                                                foreach ($m_ids as $mid) { if (isset($mc_name_map[$mid])) $mnames[] = $mc_name_map[$mid]; }
                                            ?>
                                                <div class="rp-card-ellipsis" style="font-size:9.5px; color: var(--erp-purple-light); margin-top:2px; font-weight:600;" title="<?php echo htmlspecialchars(implode(', ', $mnames)); ?>">
                                                    ∥ <?php echo htmlspecialchars(implode(', ', $mnames)); ?>
                                                </div>
                                            <?php } ?>

                                            <div class="d-flex justify-content-between align-items-center mt-1 pt-1" style="border-top: 1px solid var(--erp-border);">
                                                <div style="display:flex; gap:3px; align-items:center;">
                                                    <button type="button" class="rp-mini-act rp-act-prog" style="padding:1px 6px; font-size:10px;" onclick='openQuickProgressModal(<?php echo json_encode($p); ?>)'>+ Prog</button>
                                                    <div class="dropdown">
                                                        <button type="button" class="rp-mini-act rp-act-mc dropdown-toggle" style="padding:1px 6px; font-size:10px;" data-toggle="dropdown">+ M/C</button>
                                                        <div class="dropdown-menu p-2 dropdown-menu-keep-open" style="z-index:1060; min-width:190px; background: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;">
                                                            <div style="font-size:10px; font-weight:700; color: var(--erp-accent-text); padding:2px 4px 6px; border-bottom: 1px solid var(--erp-border); margin-bottom:4px;">Run Also On Machine:</div>
                                                            <?php foreach ($prod_machines as $mac) {
                                                                $is_chk = in_array($mac['mc_id'], $m_ids);
                                                            ?>
                                                                <div class="p-1 d-flex align-items-center mc-row" style="cursor:pointer; font-size:11px; color: var(--erp-text-strong);" onclick="var cb=$(this).find('input'); cb.prop('checked',!cb.prop('checked')).trigger('change');">
                                                                    <input type="checkbox" class="mr-2" <?php if ($is_chk) echo 'checked'; ?> onclick="event.stopPropagation();" onChange="saveMachineToggle(<?php echo $p['plan_id']; ?>, <?php echo $mac['mc_id']; ?>, this.checked ? '1' : '0')">
                                                                    <span><?php echo htmlspecialchars($mac['mname']); ?></span>
                                                                </div>
                                                            <?php } ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div style="display:flex; gap:3px;">
                                                    <button type="button" onclick="loadPlanModal(<?php echo $p['plan_id']; ?>)" class="rp-mini-act rp-act-edit" style="padding:1px 6px; font-size:10px;" data-toggle="modal" data-target=".plan-modal-lg">Edit</button>
                                                    <button type="button" onclick="deletePlan(<?php echo $p['plan_id']; ?>)" class="rp-mini-act rp-act-del" style="padding:1px 6px; font-size:10px;">&times;</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php $idx++; } } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 2: ORDER & STAGE PIPELINE TRACKER                     -->
    <!-- ========================================================= -->
    <div id="rp_pane_tracker" style="display:none;">
        <div class="rp-tbl-card">
            <div style="padding:12px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between;">
                <div style="font-weight:700; color: var(--erp-accent-text); font-size:13px;">Active Client Orders &amp; Stage-Wise Progress Tracker</div>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <input type="text" id="tr_search" class="form-control form-control-sm" placeholder="Search client, PO, spec..." style="width:200px; background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;" oninput="filterOrderTracker();">
                    <select id="tr_mat" class="form-control form-control-sm" style="width:120px; background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;" onchange="filterOrderTracker();">
                        <option value="">All Materials</option>
                        <option value="SS">SS</option>
                        <option value="GI">GI</option>
                    </select>
                    <select id="tr_prio" class="form-control form-control-sm" style="width:120px; background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;" onchange="filterOrderTracker();">
                        <option value="">All Priorities</option>
                        <option value="Urgent">Urgent</option>
                        <option value="High">High</option>
                        <option value="Normal">Normal</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th>Plan / PO</th>
                            <th>Client &amp; Due Date</th>
                            <th>Strand / Rope Spec</th>
                            <th>Input Wire &amp; QC</th>
                            <th>Stage Pipeline</th>
                            <th>Assigned M/Cs</th>
                            <th class="text-right">Target / Done / Rem</th>
                            <th>Status</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($active_plans)) { ?>
                            <tr><td colspan="9" class="text-center rp-muted py-4">No active production orders. Click <b>+ New Client Order Plan</b> to create one.</td></tr>
                        <?php } else {
                            foreach ($active_plans as $p) {
                                $t = floatval($p['target_qty']);
                                $pr = floatval($p['produced_qty']);
                                $rem = max(0, $t - $pr);
                                $pct = ($t > 0) ? min(100, round(($pr / $t) * 100)) : 0;
                                $m_ids = array_filter(explode(',', (string)$p['mc_id']));
                                $mnames = array();
                                foreach ($m_ids as $mid) { if (isset($mc_name_map[$mid])) $mnames[] = $mc_name_map[$mid]; }
                                $is_fg_row = $is_fg_plan_fn($p);
                                $search_blob = strtolower($p['plan_code'] . ' ' . $p['order_ref'] . ' ' . $p['customer_name'] . ' ' . rp_plan_title($p) . ' ' . $p['construction']);
                        ?>
                            <tr class="tr-order-row"
                                <?php if ($is_fg_row): ?>style="border-left:3.5px solid #16a34a; background:rgba(22,163,74,0.045);"<?php endif; ?>
                                data-search="<?php echo htmlspecialchars($search_blob); ?>"
                                data-mat="<?php echo htmlspecialchars($p['material_grade']); ?>"
                                data-prio="<?php echo htmlspecialchars($p['priority']); ?>">
                                <td>
                                    <?php if ($is_fg_row): ?><span style="display:inline-block;padding:1px 5px;border-radius:4px;font-size:9px;font-weight:800;background:rgba(22,163,74,0.16);color:#15803d;margin-right:3px;">&#9733; FG</span><?php endif; ?>
                                    <span class="rp-code"><?php echo htmlspecialchars($p['plan_code'] ? $p['plan_code'] : 'P' . $p['plan_id']); ?></span>
                                    <?php if (!empty($p['order_ref'])) { ?><div class="rp-muted mt-1">PO: <?php echo htmlspecialchars($p['order_ref']); ?></div><?php } ?>
                                    <div class="mt-1"><span class="rp-prio-<?php echo htmlspecialchars($p['priority']); ?>"><?php echo htmlspecialchars($p['priority']); ?></span></div>
                                </td>
                                <td>
                                    <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($p['customer_name'] ? $p['customer_name'] : 'Stock / General'); ?></div>
                                    <div class="mt-1"><?php echo rp_due_badge($p['due_date']); ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:700; color: var(--erp-text-strong);"><?php echo htmlspecialchars(rp_plan_title($p)); ?></div>
                                    <div class="rp-muted">
                                        <?php echo htmlspecialchars($p['spool_coil']); ?>
                                        <?php if (!empty($p['spool_length'])) echo ' (' . htmlspecialchars($p['spool_length']) . ')'; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="color: var(--erp-cyan); font-weight:700;">
                                        <?php echo htmlspecialchars(rp_rm_label($p)); ?>
                                        <?php if (!empty($p['wire_count'])) echo ' &times; ' . (int)$p['wire_count'] . 'W'; ?>
                                    </div>
                                    <div class="rp-muted">
                                        <?php
                                        $qc_b = array();
                                        if (!empty($p['lay_length'])) $qc_b[] = 'Lay: ' . $p['lay_length'];
                                        if (!empty($p['breaking_load_req'])) $qc_b[] = 'BL: ' . $p['breaking_load_req'];
                                        echo htmlspecialchars(!empty($qc_b) ? implode(' | ', $qc_b) : '-');
                                        ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="rp-st-row">
                                        <?php
                                        echo rp_stage_dot('Spooling', $p['stage_spooling']);
                                        echo rp_stage_dot('Stranding', $p['stage_stranding']);
                                        echo rp_stage_dot('Closing', $p['stage_closing']);
                                        echo rp_stage_dot('Rewind', $p['stage_rewinding']);
                                        echo rp_stage_dot('QC', $p['stage_qc']);
                                        ?>
                                    </div>
                                    <div class="rp-muted mt-1">Active: <b style="color: var(--erp-accent-text);"><?php echo htmlspecialchars($p['process_stage']); ?></b></div>
                                </td>
                                <td>
                                    <?php if (!empty($m_ids)) {
                                        foreach ($m_ids as $mid_i) {
                                            $mid_int = intval($mid_i);
                                            if (!isset($mc_name_map[$mid_int])) continue;
                                            $mbd_t = isset($mc_bd_map[$mid_int]) ? $mc_bd_map[$mid_int] : null;
                                    ?>
                                        <div style="margin-bottom:2px;">
                                            <span style="font-weight:600; color: var(--erp-text);"><?php echo htmlspecialchars($mc_name_map[$mid_int]); ?></span>
                                            <?php if ($mbd_t && $mbd_t['has_full_stop']) { ?>
                                                <span style="background:var(--erp-red-soft); color:var(--erp-red); padding:1px 5px; border-radius:4px; font-size:9.5px; font-weight:800; margin-left:4px;" title="<?php echo htmlspecialchars($mbd_t['latest_open']['problem']); ?>">BREAKDOWN</span>
                                            <?php } elseif ($mbd_t && $mbd_t['has_partial_issue']) { ?>
                                                <span style="background:var(--erp-amber-soft); color:var(--erp-amber); padding:1px 5px; border-radius:4px; font-size:9.5px; font-weight:800; margin-left:4px;" title="<?php echo htmlspecialchars($mbd_t['latest_open']['problem']); ?>">ISSUE</span>
                                            <?php } ?>
                                        </div>
                                    <?php } } else { ?>
                                        <span class="rp-muted">Unassigned</span>
                                    <?php } ?>
                                </td>
                                <td class="text-right" style="min-width:140px;">
                                    <div>
                                        <b><?php echo number_format($t, 1); ?></b> /
                                        <b style="color: var(--erp-green);"><?php echo number_format($pr, 1); ?></b> /
                                        <b style="color: var(--erp-red-light);"><?php echo number_format($rem, 1); ?></b> Kg
                                    </div>
                                    <div class="rp-prog-track"><div class="rp-prog-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                                    <div class="rp-muted"><?php echo $pct; ?>% Complete</div>
                                </td>
                                <td><span class="rp-code" style="color: var(--erp-cyan);"><?php echo htmlspecialchars($p['status']); ?></span></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <button type="button" class="rp-mini-act rp-act-prog" onclick='openQuickProgressModal(<?php echo json_encode($p); ?>)'>+ Progress</button>
                                    <button type="button" onclick="loadPlanModal(<?php echo $p['plan_id']; ?>)" class="rp-mini-act rp-act-edit" data-toggle="modal" data-target=".plan-modal-lg">Edit</button>
                                </td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 4: STAGE-BY-STAGE PRODUCT DESIGN MRP & PLAN HISTORY   -->
    <!-- ========================================================= -->
    <div id="rp_pane_mrp" style="display:none;">
        <?php
        $mrp_plans   = isset($bom_mrp['plan_breakdowns']) ? $bom_mrp['plan_breakdowns'] : array();
        $mrp_subs    = isset($bom_mrp['sub_strand_summary']) ? $bom_mrp['sub_strand_summary'] : array();
        $mrp_rm_list = isset($bom_mrp['rm_purchase_list']) ? $bom_mrp['rm_purchase_list'] : array();
        ?>

        <!-- A. CONSOLIDATED BASE RM WIRE PURCHASE PLANNER (EXACT QTY TO BUY) -->
        <div class="rp-tbl-card">
            <div style="padding:11px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:8px;">
                <div>
                    <div style="font-weight:800; color: var(--erp-accent-text); font-size:13.5px;">
                        🛒 RM Purchase Requirement
                    </div>
                    <div class="rp-muted">Consolidated base wires across all active plans</div>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span id="mrp_sel_info" style="font-size:11px;color:var(--erp-text-muted);font-weight:600;">Select RM rows below</span>
                    <button type="button" id="mrp_create_po_btn" class="rp-btn primary" style="padding:5px 13px; font-size:11.5px;" onclick="createPoFromSelectedMrp();">+ Create PO (0)</button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:36px;"><input type="checkbox" id="mrp_chk_all" title="Select All BUY Rows" onchange="toggleAllMrpChecks(this.checked);"></th>
                            <th>Base RM Wire</th>
                            <th>Plans</th>
                            <th class="text-right">Net Req (Kg)</th>
                            <th class="text-right">Gross (+Scrap)</th>
                            <th class="text-right">Store (Kg)</th>
                            <th class="text-right">WIP (Kg)</th>
                            <th class="text-right">QC Pending</th>
                            <th class="text-right">Open PO</th>
                            <th class="text-right">Buy Qty (Kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mrp_rm_list)) { ?>
                            <tr><td colspan="10" class="text-center rp-muted py-4">No active production plans requiring raw material right now.</td></tr>
                        <?php } else {
                            $tot_net = 0; $tot_gr = 0; $tot_st = 0; $tot_wp = 0; $tot_qcp = 0; $tot_po = 0; $tot_buy = 0;
                            foreach ($mrp_rm_list as $rmp) {
                                $qcp_kg = floatval($rmp['qc_pending_kg'] ?? 0);
                                $tot_net += $rmp['net_kg'];
                                $tot_gr  += $rmp['gross_kg'];
                                $tot_st  += $rmp['store_kg'];
                                $tot_wp  += $rmp['wip_kg'];
                                $tot_qcp += $qcp_kg;
                                $tot_po  += $rmp['open_po_kg'];
                                $tot_buy += $rmp['to_buy_kg'];
                                $is_missing_rm = (intval($rmp['rm_product_id'] ?? 0) <= 0 && stripos((string)$rmp['rm_name'], 'Not in RM Master') !== false);
                                $clean_rm_nm = trim(preg_replace('/\s*\(Not in RM Master\)\s*$/i', '', (string)$rmp['rm_name']));
                        ?>
                            <tr>
                                <td class="text-center">
                                    <?php if ($rmp['to_buy_kg'] > 0) { ?>
                                        <input type="checkbox" class="mrp-rm-chk"
                                               data-pid="<?php echo intval($rmp['rm_product_id'] ?? 0); ?>"
                                               data-name="<?php echo htmlspecialchars($clean_rm_nm); ?>"
                                               data-qty="<?php echo round(floatval($rmp['to_buy_kg']), 2); ?>"
                                               onchange="updateMrpSelectedCount();">
                                    <?php } else { ?>
                                        <span style="color:var(--erp-green);font-weight:800;">✓</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <div style="font-weight:800; color: var(--erp-cyan); display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                                        <span><?php echo htmlspecialchars($rmp['rm_name']); ?></span>
                                        <?php if ($is_missing_rm): ?>
                                            <button type="button"
                                                    class="rp-mini-act"
                                                    style="background:rgba(2,132,199,0.14); color:#0284c7 !important; border:1px solid rgba(2,132,199,0.45); padding:2px 7px; font-size:10px; font-weight:700;"
                                                    onclick="quickAddRmMaster(this, '<?php echo htmlspecialchars(addslashes($clean_rm_nm)); ?>', <?php echo floatval($rmp['dia_mm']); ?>, '<?php echo htmlspecialchars(addslashes($rmp['material'])); ?>');">
                                                + Add RM
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                    <div class="rp-muted"><?php echo htmlspecialchars($rmp['material']); ?><?php echo $rmp['dia_mm'] > 0 ? (' • ' . number_format($rmp['dia_mm'], 3) . ' mm') : ''; ?></div>
                                </td>
                                <td style="font-size:11px; color:var(--erp-text-muted); max-width:260px;">
                                    <?php echo htmlspecialchars(implode(', ', $rmp['plan_tags'])); ?>
                                </td>
                                <td class="text-right" style="font-weight:600;"><?php echo number_format($rmp['net_kg'], 2); ?></td>
                                <td class="text-right" style="font-weight:800; color: var(--erp-amber);"><?php echo number_format($rmp['gross_kg'], 2); ?></td>
                                <td class="text-right" style="font-weight:700; color: var(--erp-green);"><?php echo number_format($rmp['store_kg'], 2); ?></td>
                                <td class="text-right" style="font-weight:700; color: var(--erp-cyan);"><?php echo number_format($rmp['wip_kg'], 2); ?></td>
                                <td class="text-right" style="font-weight:700; color: #d97706;">
                                    <?php if ($qcp_kg > 0): ?>
                                        <a href="javascript:void(0)" onclick="showPage('Qc/rm_qc_add')" title="Invoiced &amp; arrived — click to enter Incoming RM QC" style="color:#d97706; text-decoration:underline;"><?php echo number_format($qcp_kg, 2); ?></a>
                                    <?php else: ?>
                                        0.00
                                    <?php endif; ?>
                                </td>
                                <td class="text-right" style="font-weight:700; color: #8b5cf6;"><?php echo number_format($rmp['open_po_kg'], 2); ?></td>
                                <td class="text-right" style="font-weight:800; font-size:13px; color:<?php echo ($rmp['to_buy_kg'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                                    <?php echo ($rmp['to_buy_kg'] > 0) ? (number_format($rmp['to_buy_kg'], 2) . ' Kg BUY') : 'Sufficient ✓'; ?>
                                </td>
                            </tr>
                        <?php } ?>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right">TOTAL RM REQUIREMENT:</td>
                                    <td class="text-right"><?php echo number_format($tot_net, 2); ?></td>
                                    <td class="text-right" style="color: var(--erp-amber) !important;"><?php echo number_format($tot_gr, 2); ?></td>
                                    <td class="text-right" style="color: var(--erp-green) !important;"><?php echo number_format($tot_st, 2); ?></td>
                                    <td class="text-right" style="color: var(--erp-cyan) !important;"><?php echo number_format($tot_wp, 2); ?></td>
                                    <td class="text-right" style="color: #d97706 !important;"><?php echo number_format($tot_qcp, 2); ?></td>
                                    <td class="text-right" style="color: #8b5cf6 !important;"><?php echo number_format($tot_po, 2); ?></td>
                                    <td class="text-right" style="color: var(--erp-red) !important; font-size:13px;"><?php echo number_format($tot_buy, 2); ?> Kg</td>
                                </tr>
                            </tfoot>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- B. INTERMEDIATE STAGE 1 / STAGE 2 SUB-STRAND REQUIREMENT -->
        <?php if (!empty($mrp_subs)) { ?>
        <div class="rp-tbl-card">
            <div style="padding:11px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);">
                <div style="font-weight:800; color: var(--erp-cyan); font-size:13px;">⚙ Stage 1 / Stage 2 Intermediate Sub-Strands Needed Before Final Closing</div>
                <div class="rp-muted">In-house strands that must be produced on Stranding machines (Stage 1 &rarr; Stage 2) to feed the final FG plans</div>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th>Stage</th>
                            <th>Sub-Strand Design</th>
                            <th>Machine Type</th>
                            <th>Used In Plans</th>
                            <th class="text-right">Total Required (Kg)</th>
                            <th class="text-right">Ready in WIP Semi-FG (Kg)</th>
                            <th class="text-right">Net Balance to Make (Kg)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mrp_subs as $ms) {
                            $net_make_sub = max(0, round($ms['req_kg'] - $ms['wip_kg'], 2));
                        ?>
                        <tr>
                            <td><span class="rp-code">Stage <?php echo intval($ms['stage_no']); ?></span></td>
                            <td>
                                <a href="javascript:void(0)"
                                   onclick="openProductDesignModal(<?php echo intval($ms['design_id']); ?>, '<?php echo htmlspecialchars(addslashes($ms['design_code'] . ' • ' . $ms['design_name'])); ?>')"
                                   style="display:inline-block; font-size:10.5px; font-weight:600; color:var(--erp-text-strong) !important; text-decoration:underline dotted; cursor:pointer;"
                                   title="Click to view Product Design / BOM">
                                    <?php echo htmlspecialchars($ms['design_code'] . ' — ' . $ms['design_name']); ?>
                                </a>
                                <div class="rp-muted">Construction: <?php echo htmlspecialchars($ms['construction']); ?></div>
                            </td>
                            <td style="font-size:11.5px;"><?php echo htmlspecialchars($ms['machine'] ?: '-'); ?></td>
                            <td style="font-size:11.5px; font-weight:700;"><?php echo htmlspecialchars(implode(', ', $ms['plans'])); ?></td>
                            <td class="text-right" style="font-weight:700;"><?php echo number_format($ms['req_kg'], 2); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format($ms['wip_kg'], 2); ?></td>
                            <td class="text-right" style="font-weight:800; color:<?php echo ($net_make_sub > 0) ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;">
                                <?php echo ($net_make_sub > 0) ? (number_format($net_make_sub, 2) . ' Kg') : 'Ready ✓'; ?>
                            </td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } ?>

        <!-- C. PLAN-WISE STAGE-BY-STAGE BREAKDOWN -->
        <div class="rp-tbl-card">
            <div style="padding:11px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);">
                <div style="font-weight:800; color: var(--erp-text-strong); font-size:13px;">🌳 Plan-Wise Stage-by-Stage BOM Calculation (Stage 3 &rarr; Stage 2 &rarr; Stage 1 &rarr; Base RM)</div>
                <div class="rp-muted">Click any Product Design badge to open its complete 3-Stage Construction Tree in a modal</div>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th>Plan &amp; FG Product</th>
                            <th>Product Design</th>
                            <th class="text-right">Remaining FG (Kg)</th>
                            <th>Stage 1 / Stage 2 Sub-Strands Needed</th>
                            <th>Exploded Base RM Wires Needed (+Scrap)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mrp_plans)) { ?>
                            <tr><td colspan="5" class="text-center rp-muted py-4">No active plans with remaining production balance.</td></tr>
                        <?php } else { foreach ($mrp_plans as $mp) { ?>
                        <tr>
                            <td>
                                <span class="rp-code"><?php echo htmlspecialchars($mp['plan_code']); ?></span>
                                <span style="font-size:10.5px; font-weight:700; color:var(--erp-cyan); margin-left:4px;">[<?php echo htmlspecialchars($mp['status']); ?>]</span>
                                <div style="font-weight:700; margin-top:3px;"><?php echo htmlspecialchars($mp['spec_label']); ?></div>
                                <div class="rp-muted">Grade: <?php echo htmlspecialchars($mp['grade_name']); ?> • Scrap: <?php echo number_format($mp['scrap_pct'], 1); ?>%</div>
                            </td>
                            <td>
                                <?php if (!empty($mp['design'])) { ?>
                                    <a href="javascript:void(0)"
                                       onclick="openProductDesignModal(<?php echo intval($mp['design']['id']); ?>, '<?php echo htmlspecialchars(addslashes($mp['design']['design_code'] . ' • ' . $mp['spec_label'])); ?>')"
                                       style="display:inline-block; font-size:10.5px; font-weight:600; color:var(--erp-text-strong) !important; text-decoration:underline dotted; cursor:pointer;"
                                       title="Click to view Product Design / BOM">
                                        <?php echo htmlspecialchars($mp['design']['design_code']); ?> (Stage <?php echo intval($mp['design']['stage_no']); ?> &bull; <?php echo intval($mp['design']['total_wires']); ?>w)
                                    </a>
                                <?php } else { ?>
                                    <span class="rp-muted">No Design Linked</span>
                                <?php } ?>
                            </td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format($mp['rem_fg_kg'], 2); ?> Kg</td>
                            <td>
                                <?php if (empty($mp['sub_stages'])) { ?>
                                    <span class="rp-muted">Direct Stage-1 (Single Wires Only)</span>
                                <?php } else { foreach ($mp['sub_stages'] as $psub) { ?>
                                    <div style="font-size:11px; margin-bottom:3px;">
                                        <b>[S<?php echo intval($psub['stage_no']); ?>] <?php echo htmlspecialchars($psub['design_code']); ?></b>
                                        (<?php echo intval($psub['qty_per_u']); ?>×):
                                        <b style="color:var(--erp-cyan);"><?php echo number_format($psub['req_kg'], 2); ?> Kg</b>
                                        <span class="rp-muted">(WIP: <?php echo number_format($psub['wip_kg'], 1); ?> Kg)</span>
                                    </div>
                                <?php } } ?>
                            </td>
                            <td>
                                <?php foreach ($mp['rm_wires'] as $prmw) { ?>
                                    <div style="font-size:11px; margin-bottom:3px;">
                                        <b><?php echo htmlspecialchars($prmw['rm_name']); ?></b>
                                        <span class="rp-muted">(<?php echo intval($prmw['wires']); ?>w, <?php echo number_format($prmw['pct_share'], 1); ?>%)</span>:
                                        <b style="color:var(--erp-amber);"><?php echo number_format($prmw['gross_kg'], 2); ?> Kg</b>
                                    </div>
                                <?php } ?>
                            </td>
                        </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Complete Plan History -->
        <div class="rp-tbl-card">
            <div style="padding:12px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                <div style="font-weight:700; color: var(--erp-accent-text); font-size:13px;">Complete Plan History (All Statuses)</div>
                <select id="hist_status_filter" class="form-control form-control-sm" style="width:150px; background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;" onchange="filterHistTable();">
                    <option value="">All Statuses</option>
                    <option value="Planned">Planned</option>
                    <option value="Running">Running</option>
                    <option value="QC Pending">QC Pending</option>
                    <option value="Completed">Completed</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="rp-tbl">
                    <thead>
                        <tr>
                            <th>Plan Code</th>
                            <th>Created</th>
                            <th>Client / PO</th>
                            <th>Specification</th>
                            <th>Wire Dia</th>
                            <th class="text-right">Target (Kg)</th>
                            <th class="text-right">Produced (Kg)</th>
                            <th class="text-right">Remaining (Kg)</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($history_plans)) { ?>
                            <tr><td colspan="9" class="text-center rp-muted py-4">No plans found.</td></tr>
                        <?php } else {
                            foreach ($history_plans as $ap) {
                                $t = floatval($ap['target_qty']);
                                $pr = floatval($ap['produced_qty']);
                                $rem = max(0, $t - $pr);
                        ?>
                            <tr class="hist-plan-row" data-status="<?php echo htmlspecialchars($ap['status']); ?>">
                                <td style="font-weight:700; color: var(--erp-accent-text);"><?php echo htmlspecialchars($ap['plan_code'] ? $ap['plan_code'] : 'P' . $ap['plan_id']); ?></td>
                                <td class="rp-muted"><?php echo !empty($ap['save_date']) ? date('d-m-Y', strtotime($ap['save_date'])) : '-'; ?></td>
                                <td><?php echo htmlspecialchars($ap['customer_name'] ? $ap['customer_name'] : '-'); ?></td>
                                <td style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars(rp_plan_title($ap)); ?></td>
                                <td class="rp-muted"><?php echo htmlspecialchars(!empty($ap['input_wire_dia']) ? (is_numeric($ap['input_wire_dia']) ? $ap['input_wire_dia'] . ' mm' : $ap['input_wire_dia']) : '-'); ?></td>
                                <td class="text-right"><?php echo number_format($t, 2); ?></td>
                                <td class="text-right" style="color: var(--erp-green);"><?php echo number_format($pr, 2); ?></td>
                                <td class="text-right" style="color: var(--erp-red-light);"><?php echo number_format($rem, 2); ?></td>
                                <td class="text-center"><span class="rp-code" style="color: var(--erp-cyan);"><?php echo htmlspecialchars($ap['status']); ?></span></td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create / Edit Plan Modal -->
<div class="modal fade plan-modal-lg" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 920px;">
        <div class="modal-content" style="background-color: var(--erp-input-bg) !important; color: var(--erp-text) !important; border: 1px solid var(--erp-border-strong) !important;">
            <div class="modal-header" style="background-color: var(--erp-surface-2) !important; border-bottom: 1px solid var(--erp-border) !important; padding: 12px 16px;">
                <h5 class="modal-title font-weight-bold" style="color: var(--erp-text-strong) !important; font-size:15px;">Rope &amp; Strand Production Plan</h5>
                <button type="button" class="close" data-dismiss="modal" style="color: #ffffff !important; opacity: 1;"><span>&times;</span></button>
            </div>
            <div id="modelDis"></div>
        </div>
    </div>
</div>

<!-- Quick Progress & Stage Update Modal -->
<div class="modal fade" id="quickProgressModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document" style="max-width: 560px;">
        <div class="modal-content" style="background: var(--erp-surface-2); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border); padding:12px 16px;">
                <div>
                    <h5 class="modal-title font-weight-bold" style="color: var(--erp-accent-text); font-size:15px; margin:0;" id="qp_title">Log Production Progress</h5>
                    <div style="font-size:11px; color: var(--erp-text-muted);" id="qp_sub"></div>
                </div>
                <button type="button" class="close" data-dismiss="modal" style="color:#ffffff !important; opacity:1;"><span>&times;</span></button>
            </div>
            <div class="modal-body" style="padding:14px 16px; font-size:12px;">
                <input type="hidden" id="qp_plan_id">
                <div style="background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius:7px; padding:10px 12px; margin-bottom:12px; display:flex; justify-content:space-between;">
                    <div>Target: <b style="color: var(--erp-text-strong);" id="qp_target_disp">0</b> Kg</div>
                    <div>Produced: <b style="color: var(--erp-green);" id="qp_prod_disp">0</b> Kg</div>
                    <div>Remaining: <b style="color: var(--erp-red-light);" id="qp_rem_disp">0</b> Kg</div>
                </div>

                <div class="form-row">
                    <div class="col-md-5 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px; font-weight:600;">Update Mode</label>
                        <select class="form-control form-control-sm" id="qp_qty_mode" onchange="onQpModeChange();" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="add">+ Add Shift Output</option>
                            <option value="set">= Set Exact Total (Fix Mistake)</option>
                            <option value="sub">- Subtract Wrong Entry</option>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px; font-weight:600;">Quantity (Kg)</label>
                        <input type="number" step="any" min="0" class="form-control form-control-sm" id="qp_qty_val" placeholder="0" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px; font-weight:600;">Length (Mtrs, Opt.)</label>
                        <input type="number" step="any" min="0" class="form-control form-control-sm" id="qp_mtrs_val" placeholder="0" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                    </div>
                </div>
                <div class="mb-2 d-flex justify-content-between align-items-center" style="font-size:11px; color: var(--erp-text-muted);">
                    <span id="qp_mode_hint">Adds entered Kg/Mtrs to current produced total.</span>
                    <button type="button" class="btn btn-xs" style="background:rgba(239,68,68,0.2); color: var(--erp-red-light); border:1px solid rgba(239,68,68,0.45); padding:2px 8px; font-size:10.5px; font-weight:700;" onclick="resetPlanProducedZero();">Reset Produced to 0</button>
                </div>

                <div style="font-size:11px; font-weight:700; color: var(--erp-accent-text); text-transform:uppercase; margin:10px 0 6px; padding-top:8px; border-top: 1px solid var(--erp-border-soft);">Stage Pipeline Status</div>
                <div class="form-row">
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">1. Spooling</label>
                        <select class="form-control form-control-sm" id="qp_st_spool" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Done">Done</option>
                            <option value="N/A">N/A</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">2. Stranding</label>
                        <select class="form-control form-control-sm" id="qp_st_strand" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Done">Done</option>
                            <option value="N/A">N/A</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">3. Rope Closing</label>
                        <select class="form-control form-control-sm" id="qp_st_close" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="N/A">N/A (Strand)</option>
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Done">Done</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">4. Rewinding</label>
                        <select class="form-control form-control-sm" id="qp_st_rewind" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Done">Done</option>
                            <option value="N/A">N/A</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">5. QC (TTM)</label>
                        <select class="form-control form-control-sm" id="qp_st_qc" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Pending">Pending</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Passed">Passed</option>
                            <option value="Hold">Hold</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label style="color: var(--erp-text-label); font-size:11px;">Overall Status</label>
                        <select class="form-control form-control-sm" id="qp_status" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Planned">Planned</option>
                            <option value="Running">Running</option>
                            <option value="QC Pending">QC Pending</option>
                            <option value="On Hold">On Hold</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="form-row mt-1">
                    <div class="col-md-12">
                        <label style="color: var(--erp-text-label); font-size:11px;">Active Machine Stage</label>
                        <select class="form-control form-control-sm" id="qp_proc_stage" style="background: var(--erp-surface-3) !important; border: 1px solid var(--erp-border-strong) !important; color: var(--erp-text-strong) !important;">
                            <option value="Bobbin Winding">Bobbin Winding</option>
                            <option value="Stranding">Stranding</option>
                            <option value="Rope Closing">Rope Closing</option>
                            <option value="Rewinding / Packing">Rewinding / Packing</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: var(--erp-surface-2); border-top: 1px solid var(--erp-border); padding:10px 16px;">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-sm font-weight-bold px-4" id="btn_qp_save" style="background:#16a34a; color:#ffffff; border:none;" onclick="saveQuickProgress();">Update Progress</button>
            </div>
        </div>
    </div>
</div>

<script>
    function switchRpTab(tab) {
        $('#rp_pane_orders, #rp_pane_fg, #rp_pane_kanban, #rp_pane_tracker, #rp_pane_mrp, #rp_pane_lean').hide();
        $('#rp_tab_orders, #rp_tab_fg, #rp_tab_kanban, #rp_tab_tracker, #rp_tab_mrp, #rp_tab_lean').removeClass('active');
        $('#rp_pane_' + tab).show();
        $('#rp_tab_' + tab).addClass('active');
    }

    function quickAddRmMaster(btn, rmName, diaMm, material) {
        if (!confirm('Add "' + rmName + '" to RM Master using existing RM settings (category, unit, GST, HSN)?')) return;
        var $b = $(btn);
        $b.prop('disabled', true).text('Adding...');
        jQuery.post("<?php echo base_url('index.php/Product/quick_add_rm'); ?>", {
            name: rmName, dia_mm: diaMm, material: material
        }, function(res) {
            if (res && (res.status === 'success' || res.status === 'exists')) {
                if (typeof fun_message === 'function') fun_message('success', 'RM Master', res.message || 'Added!', 'toast-bottom-right');
                else alert(res.message || 'Added!');
                showPage('Production/plan');
            } else {
                alert((res && res.message) ? res.message : 'Failed to add RM');
                $b.prop('disabled', false).text('+ Add RM');
            }
        }, 'json').fail(function() {
            alert('Network error adding RM product.');
            $b.prop('disabled', false).text('+ Add RM');
        });
    }

    function toggleAllMrpChecks(checked) {
        $('.mrp-rm-chk').prop('checked', !!checked);
        updateMrpSelectedCount();
    }

    function updateMrpSelectedCount() {
        var cnt = 0, kg = 0;
        $('.mrp-rm-chk:checked').each(function() {
            cnt++;
            kg += parseFloat($(this).attr('data-qty') || 0) || 0;
        });
        $('#mrp_create_po_btn').text('+ Create PO (' + cnt + ')');
        $('#mrp_sel_info').text(cnt > 0 ? (cnt + ' RM selected • ' + kg.toFixed(2) + ' Kg') : 'Select RM rows below');
    }

    function createPoFromSelectedMrp() {
        var items = [];
        $('.mrp-rm-chk:checked').each(function() {
            var $c = $(this);
            items.push({
                product_id: parseInt($c.attr('data-pid') || '0', 10) || 0,
                name: $c.attr('data-name') || '',
                qty: parseFloat($c.attr('data-qty') || '0') || 0
            });
        });
        if (items.length === 0) {
            alert('Please select at least one RM row using the checkbox first.');
            return;
        }
        var $btn = $('#mrp_create_po_btn');
        $btn.prop('disabled', true).text('Opening PO...');
        jQuery.post("<?php echo base_url('index.php/Po/set_prefill_rm'); ?>", {
            items: JSON.stringify(items)
        }, function(res) {
            $btn.prop('disabled', false);
            updateMrpSelectedCount();
            if (res && res.status === 'success') {
                window.open("<?php echo base_url('index.php/Welcome/home?Po/add'); ?>", '_blank');
            } else {
                alert((res && res.message) ? res.message : 'Could not prepare PO items.');
            }
        }, 'json').fail(function() {
            $btn.prop('disabled', false);
            updateMrpSelectedCount();
            alert('Network error preparing PO.');
        });
    }

    function switchOrdSubView(sub) {
        $('#ord_sub_prod, #ord_sub_cust').hide();
        $('#ord_sub_btn_prod, #ord_sub_btn_cust').removeClass('active');
        $('#ord_sub_' + sub).show();
        $('#ord_sub_btn_' + sub).addClass('active');
    }

    function changePlanOrderPriority(detailsId, newPrio) {
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/update_order_priority'; ?>", {
            details_id: detailsId,
            priority: newPrio
        }, function() {
            location.reload();
        });
    }

    function loadPlanModalWithPrefill(pf) {
        $('#modelDis').html('<div class="p-4 text-center" style="color: var(--erp-text-muted);">Preparing Production Plan from Customer Order(s)...</div>');
        jQuery.post("<?php echo base_url() . 'index.php/Production/plan_entry'; ?>", {
            plan_id: 0,
            prefill_product_id: pf.product_id || 0,
            prefill_grade_id: pf.grade_id || 0,
            prefill_grade_name: pf.grade_name || '',
            prefill_qty: pf.qty || 0,
            prefill_priority: pf.priority || 'Normal',
            prefill_due_date: pf.due_date || '',
            prefill_customer_id: pf.customer_id || 0,
            prefill_po_ref: pf.po_ref || '',
            prefill_packing: pf.packing || 'Wooden Reel',
            prefill_detail_ids: pf.detail_ids || ''
        }, function(data) {
            $('#modelDis').html(data);
        });
    }

    function filterKanbanStage(stage, btn) {
        $('.rp-stage-chip').removeClass('active');
        $(btn).addClass('active');
        $('.rp-mc-col').each(function() {
            if (stage === 'ALL' || $(this).attr('data-mc-stage') === stage) $(this).show();
            else $(this).hide();
        });
    }

    function filterOrderTracker() {
        var q = ($('#tr_search').val() || '').toLowerCase();
        var mat = $('#tr_mat').val();
        var prio = $('#tr_prio').val();
        $('.tr-order-row').each(function() {
            var row = $(this);
            var ok = true;
            if (q && (row.attr('data-search') || '').indexOf(q) === -1) ok = false;
            if (mat && (row.attr('data-mat') || '').indexOf(mat) === -1) ok = false;
            if (prio && row.attr('data-prio') !== prio) ok = false;
            row.toggle(ok);
        });
    }

    function filterHistTable() {
        var st = $('#hist_status_filter').val();
        $('.hist-plan-row').each(function() {
            if (!st || $(this).attr('data-status') === st) $(this).show();
            else $(this).hide();
        });
    }

    var qpCurProdKg = 0;
    var qpCurProdMtrs = 0;

    function onQpModeChange() {
        var mode = $('#qp_qty_mode').val();
        if (mode === 'set') {
            $('#qp_qty_val').val(qpCurProdKg);
            $('#qp_mtrs_val').val(qpCurProdMtrs);
            $('#qp_mode_hint').text('Replaces produced total directly with the exact Kg/Mtrs you type.');
        } else if (mode === 'sub') {
            $('#qp_qty_val').val('');
            $('#qp_mtrs_val').val('');
            $('#qp_mode_hint').text('Subtracts the entered wrong Kg/Mtrs from current produced total.');
        } else {
            $('#qp_qty_val').val('');
            $('#qp_mtrs_val').val('');
            $('#qp_mode_hint').text('Adds entered Kg/Mtrs to current produced total.');
        }
    }

    function resetPlanProducedZero() {
        if (!confirm('Reset Produced Qty & Meters to 0 for this plan?')) return;
        $('#qp_qty_mode').val('set');
        $('#qp_qty_val').val('0');
        $('#qp_mtrs_val').val('0');
        $('#qp_status').val('Planned');
        saveQuickProgress();
    }

    function openQuickProgressModal(p) {
        var t = parseFloat(p.target_qty) || 0;
        var pr = parseFloat(p.produced_qty) || 0;
        var pm = parseFloat(p.produced_mtrs) || 0;
        var rem = Math.max(0, t - pr);
        qpCurProdKg = pr;
        qpCurProdMtrs = pm;
        $('#qp_plan_id').val(p.plan_id);
        $('#qp_title').text('Log / Correct Progress: ' + (p.plan_code || ('P' + p.plan_id)));
        $('#qp_sub').text((p.spec_label || '') + (p.customer_name ? ' | ' + p.customer_name : ''));
        $('#qp_target_disp').text(t.toFixed(1));
        $('#qp_prod_disp').text(pr.toFixed(1));
        $('#qp_rem_disp').text(rem.toFixed(1));
        $('#qp_qty_mode').val('add');
        $('#qp_qty_val').val('');
        $('#qp_mtrs_val').val('');
        $('#qp_mode_hint').text('Adds entered Kg/Mtrs to current produced total.');
        $('#qp_st_spool').val(p.stage_spooling || 'Pending');
        $('#qp_st_strand').val(p.stage_stranding || 'Pending');
        $('#qp_st_close').val(p.stage_closing || (p.item_category === 'Rope' ? 'Pending' : 'N/A'));
        $('#qp_st_rewind').val(p.stage_rewinding || 'Pending');
        $('#qp_st_qc').val(p.stage_qc || 'Pending');
        $('#qp_status').val(p.status || 'Running');
        $('#qp_proc_stage').val(p.process_stage || 'Stranding');
        $('#quickProgressModal').modal('show');
    }

    function saveQuickProgress() {
        $('#btn_qp_save').prop('disabled', true).text('Updating...');
        jQuery.post("<?php echo base_url() . 'index.php/Production/plan_quick_update'; ?>",
        {
            plan_id: $('#qp_plan_id').val(),
            qty_mode: $('#qp_qty_mode').val(),
            qty_val: $('#qp_qty_val').val() || 0,
            mtrs_val: $('#qp_mtrs_val').val() || 0,
            stage_spooling: $('#qp_st_spool').val(),
            stage_stranding: $('#qp_st_strand').val(),
            stage_closing: $('#qp_st_close').val(),
            stage_rewinding: $('#qp_st_rewind').val(),
            stage_qc: $('#qp_st_qc').val(),
            status: $('#qp_status').val(),
            process_stage: $('#qp_proc_stage').val()
        },
        function(resp) {
            if ($.trim(resp) === 'Success') {
                $('#quickProgressModal').modal('hide');
                location.reload();
            } else {
                alert('Error: ' + resp);
                $('#btn_qp_save').prop('disabled', false).text('Update Progress');
            }
        });
    }

    $(document).ready(function() {
        $(".machine-column, #unassigned-pool").sortable({
            connectWith: ".machine-column, #unassigned-pool",
            items: "> .plan-card",
            placeholder: "ui-state-highlight",
            tolerance: "pointer",
            cursor: "grabbing",
            stop: function() {
                saveAllColumnOrders();
            }
        }).disableSelection();
    });

    function saveAllColumnOrders() {
        var data = {};
        var unassigned = [];
        $('#unassigned-pool .plan-card').each(function() {
            var pid = $(this).attr('data-plan-id');
            if (pid) unassigned.push(pid);
        });
        data['unassigned'] = unassigned;

        $('.machine-column').each(function() {
            var mc_id = $(this).attr('data-mc-id');
            var plans = [];
            $(this).find('.plan-card').each(function() {
                var pid = $(this).attr('data-plan-id');
                if (pid) plans.push(pid);
            });
            data['mc_' + mc_id] = plans;
        });

        jQuery.post("<?php echo base_url() . 'index.php/Production/plan_bulk_reorder'; ?>",
        { orders: JSON.stringify(data) },
        function(response) {
            if ($.trim(response) === "Success") location.reload();
            else alert(response);
        });
    }

    $(document).on('click', '.dropdown-menu-keep-open', function(e) { e.stopPropagation(); });

    function saveMachineToggle(plan_id, mc_id, checked) {
        jQuery.post("<?php echo base_url() . 'index.php/Production/plan_toggle_machine'; ?>",
        { plan_id: plan_id, mc_id: mc_id, checked: checked },
        function(data) {
            if ($.trim(data) === "Success") location.reload();
            else alert("Server Response: " + data);
        });
    }

    function loadPlanModal(plan_id) {
        $('#modelDis').html('<div class="p-4 text-center" style="color: var(--erp-text-muted);">Loading Rope &amp; Strand Plan Form...</div>');
        jQuery.post("<?php echo base_url() . 'index.php/Production/plan_entry'; ?>",
        { plan_id: plan_id },
        function(data) { $('#modelDis').html(data); });
    }

    function deletePlan(plan_id) {
        if (confirm("Are you sure you want to delete this production plan?")) {
            jQuery.post("<?php echo base_url() . 'index.php/Production/plan_delete'; ?>",
            { plan_id: plan_id },
            function(data) {
                if ($.trim(data) === "Success") location.reload();
                else alert(data);
            });
        }
    }

    function openProductDesignModal(designId, titleLabel) {
        if (!designId) return;
        $('#pdViewModalTitle').text('Product Design — ' + (titleLabel || ('#' + designId)));
        $('#pdViewModalBody').html('<div style="text-align:center; padding:30px; color:var(--erp-text-muted); font-weight:600;">Loading 3-Stage Wire BOM...</div>');
        $('#pdViewModal').modal('show');
        $.get("<?php echo base_url() . 'index.php/Productdesign/modal_view/'; ?>" + designId, function(html) {
            $('#pdViewModalBody').html(html);
        }).fail(function() {
            $('#pdViewModalBody').html('<div style="padding:20px; color:#ef4444; text-align:center;">Failed to load Product Design.</div>');
        });
    }

    window._schItemLedgerState = { pid: 0, cid: 0, pname: '' };

    function openPlanItemLedgerModal(productId, customerId, productName) {
        if (!productId) return;
        window._schItemLedgerState = { pid: productId, cid: customerId || 0, pname: productName || ('Product #' + productId) };
        var $m = $('#planItemLedgerModal');
        if ($m.length && !$m.parent().is('body')) $m.appendTo('body');
        $('#planItemLedgerModalTitle').text('📊 Monthly Production & Dispatch — ' + window._schItemLedgerState.pname);
        $('#planItemLedgerModalBody').html('<div class="text-center py-4" style="color:var(--erp-text-muted);">Loading Day 1 to Last Day production &amp; dispatch ledger...</div>');
        $m.modal('show');
        jQuery.get("<?php echo base_url('index.php/Dispatch/item_monthly_ledger'); ?>", {
            product_id: productId,
            customer_id: customerId || 0,
            month: '<?php echo date('Y-m'); ?>'
        }, function(html) {
            $('#planItemLedgerModalBody').html(html);
        }).fail(function() {
            $('#planItemLedgerModalBody').html('<div class="text-danger p-3">Failed to load monthly item ledger.</div>');
        });
    }

    function reloadSchItemLedger() {
        var st = window._schItemLedgerState || {};
        if (!st.pid) return;
        var m = $('#il_month_inp').val() || '<?php echo date('Y-m'); ?>';
        var c = $('#il_cust_sel').val() || 0;
        $('#planItemLedgerModalBody').html('<div class="text-center py-4" style="color:var(--erp-text-muted);">Refreshing ledger for ' + m + '...</div>');
        jQuery.get("<?php echo base_url('index.php/Dispatch/item_monthly_ledger'); ?>", {
            product_id: st.pid,
            customer_id: c,
            month: m
        }, function(html) {
            $('#planItemLedgerModalBody').html(html);
        });
    }
</script>

<!-- Monthly Item Production & Dispatch Ledger Modal (Day 1 to Last Day) -->
<div class="modal fade" id="planItemLedgerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width:1050px; width:95vw;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:10px;">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
                <h5 class="modal-title" id="planItemLedgerModalTitle" style="font-size:14.5px; font-weight:800; color:var(--erp-text-strong); margin:0;">📊 Monthly Production &amp; Dispatch Ledger</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong); opacity:0.8;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="planItemLedgerModalBody" style="padding:12px 16px;"></div>
            <div class="modal-footer" style="background:var(--erp-surface-2); border-top:1px solid var(--erp-border); padding:8px 16px;">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Reusable Product Design BOM Modal -->
<div class="modal fade" id="pdViewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="max-width:940px;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:11px 16px;">
                <h5 class="modal-title" id="pdViewModalTitle" style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin:0;">🌳 Product Design (3-Stage Wire BOM)</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:var(--erp-text-strong); opacity:0.85;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="pdViewModalBody" style="max-height:78vh; overflow-y:auto; padding:14px 16px;">
                <div style="text-align:center; padding:28px; color:var(--erp-text-muted);">Loading Product Design...</div>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/production_js'); ?>
