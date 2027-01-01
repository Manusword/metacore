<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();

// Aggregate KPIs & group by slip
$slips = array();
$total_line_items = count($rows);
$unique_products = array();
$grand_req_qty = 0;
$grand_issue_qty = 0;
$grand_pkg = 0;
$grand_amt = 0;
$approved_slips = 0;
$pending_slips = 0;
$rejected_slips = 0;
$incomplete_slips = 0;
$incomplete_items = 0;

if (!function_exists('iss_eval_row_warnings')) {
    function iss_eval_row_warnings($r) {
        $warns = array();
        $st = isset($r['stage']) ? (int)$r['stage'] : 2;
        if ($st === 9) return $warns;
        $itype = strtoupper(trim((string)($r['issue_type'] ?? 'RM')));
        $purp  = strtolower(trim((string)($r['purpose'] ?? '')));
        $lot   = trim((string)($r['lotno'] ?? ''));
        $wo    = trim((string)($r['work_order_no'] ?? ''));
        $rec   = trim((string)(!empty($r['receivedby_name']) ? $r['receivedby_name'] : ($r['receivedby'] ?? '')));
        $mc    = intval($r['mc_no'] ?? 0);

        if ($st === 1) {
            $warns[] = array('key' => 'stage1', 'sev' => 'amber', 'lbl' => '⏳ Pending Issue (Stock Not Deducted)');
        }
        if ($itype === 'RM' && $lot === '') {
            $warns[] = array('key' => 'lot', 'sev' => 'red', 'lbl' => '⚠ Lot No. Missing');
        }
        if ($itype === 'RM' && $purp === 'production' && $wo === '') {
            $warns[] = array('key' => 'wo', 'sev' => 'amber', 'lbl' => '⚠ WO Ref Missing');
        }
        if ($st === 2 && $rec === '') {
            $warns[] = array('key' => 'rec', 'sev' => 'amber', 'lbl' => '⚠ Receiver Missing');
        }
        if (in_array($purp, array('production', 'maintenance'), true) && $mc <= 0) {
            $warns[] = array('key' => 'mc', 'sev' => 'amber', 'lbl' => '⚠ M/C Missing');
        }
        return $warns;
    }
}

foreach ($rows as $idx_r => $r) {
    $sid = isset($r['indent_store_req_id']) ? (int)$r['indent_store_req_id'] : 0;
    $pid = isset($r['product_id']) ? (int)$r['product_id'] : 0;
    if ($pid > 0) {
        $unique_products[$pid] = true;
    }

    $iqty = floatval(isset($r['issuequnt']) ? $r['issuequnt'] : 0);
    $rqty = (isset($r['req_qty']) && $r['req_qty'] !== '') ? floatval($r['req_qty']) : 0;
    $ipkg = floatval(isset($r['pkg']) ? $r['pkg'] : 0);
    $iamt = floatval(isset($r['amt']) ? $r['amt'] : 0);

    $grand_req_qty += $rqty;
    $grand_issue_qty += $iqty;
    $grand_pkg += $ipkg;
    $grand_amt += $iamt;

    $row_warns = iss_eval_row_warnings($r);
    $rows[$idx_r]['_warnings'] = $row_warns;
    $r['_warnings'] = $row_warns;
    if (!empty($row_warns)) {
        $incomplete_items++;
    }

    if (!isset($slips[$sid])) {
        $st = isset($r['stage']) ? (int)$r['stage'] : 2;
        if ($st === 2) $approved_slips++;
        elseif ($st === 9) $rejected_slips++;
        else $pending_slips++;

        $slips[$sid] = array(
            'id' => $sid,
            'indent_no' => isset($r['indent_no']) ? $r['indent_no'] : '',
            'entry_date' => isset($r['entry_date']) ? $r['entry_date'] : '',
            'dept_name' => isset($r['dept_name']) ? $r['dept_name'] : '',
            'mc_no' => isset($r['mc_no']) ? (int)$r['mc_no'] : 0,
            'mc_name' => isset($r['mc_name']) ? $r['mc_name'] : '',
            'issue_type' => !empty($r['issue_type']) ? $r['issue_type'] : 'RM',
            'purpose' => isset($r['purpose']) ? $r['purpose'] : '',
            'shift' => isset($r['shift']) ? $r['shift'] : '',
            'work_order_no' => isset($r['work_order_no']) ? $r['work_order_no'] : '',
            'comment' => isset($r['comment']) ? $r['comment'] : '',
            'indentor' => isset($r['indentor']) ? $r['indentor'] : '',
            'indentor_name' => isset($r['indentor_name']) ? $r['indentor_name'] : '',
            'request_by' => isset($r['request_by']) ? $r['request_by'] : '',
            'request_by_name' => isset($r['request_by_name']) ? $r['request_by_name'] : '',
            'stage' => $st,
            'total_qty' => 0,
            'total_pkg' => 0,
            'total_amt' => 0,
            'warnings_map' => array(),
            'has_red_warn' => false,
            'items' => array(),
        );
    }

    foreach ($row_warns as $rw) {
        $slips[$sid]['warnings_map'][$rw['key']] = $rw;
        if ($rw['sev'] === 'red') {
            $slips[$sid]['has_red_warn'] = true;
        }
    }

    $slips[$sid]['total_qty'] += $iqty;
    $slips[$sid]['total_pkg'] += $ipkg;
    $slips[$sid]['total_amt'] += $iamt;
    $slips[$sid]['items'][] = $r;
}

foreach ($slips as $sid_k => $sl_v) {
    if (!empty($sl_v['warnings_map'])) {
        $incomplete_slips++;
    }
}

$total_slips = count($slips);
$unique_prod_count = count($unique_products);

if (!function_exists('iss_type_pill')) {
    function iss_type_pill($type) {
        $t = strtoupper(trim((string)$type));
        if ($t === 'RM') return '<span class="iss-pill iss-pill-rm">RM</span>';
        if ($t === 'CONSUMABLE') return '<span class="iss-pill iss-pill-con">Consumable</span>';
        if ($t === 'FG') return '<span class="iss-pill iss-pill-fg">FG</span>';
        return '<span class="iss-pill iss-pill-oth">' . htmlspecialchars($type ? $type : 'Other') . '</span>';
    }
}
if (!function_exists('iss_stage_pill')) {
    function iss_stage_pill($stage) {
        $s = (int)$stage;
        if ($s === 2) return '<span class="iss-pill iss-pill-ok">Approved</span>';
        if ($s === 9) return '<span class="iss-pill iss-pill-rej">Rejected</span>';
        return '<span class="iss-pill iss-pill-pend">Pending</span>';
    }
}
?>

<style>
    .iss-kpi-grid {
        display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr));
        gap: 12px; margin-bottom: 16px;
    }
    @media (max-width: 1100px) { .iss-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .iss-kpi-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 13px 15px; box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    }
    .iss-kpi-card.cyan { border-left-color: #38bdf8; }
    .iss-kpi-card.green { border-left-color: #4ade80; }
    .iss-kpi-card.purple { border-left-color: #c084fc; }
    .iss-kpi-card.amber { border-left-color: #f59e0b; }
    .iss-kpi-lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 600; }
    .iss-kpi-val { font-size: 22px; font-weight: 800; color: var(--erp-text-strong); margin-top: 3px; line-height: 1.15; }
    .iss-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 4px; }

    .iss-table-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        overflow: hidden; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .iss-toolbar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; padding: 12px 16px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);
    }
    .iss-view-tabs { display: inline-flex; background: var(--erp-surface-3); border: 1px solid var(--erp-border); border-radius: 7px; padding: 2px; }
    .iss-view-tab {
        padding: 5px 14px; font-size: 12px; font-weight: 600; color: var(--erp-text-muted);
        background: transparent; border: none; border-radius: 5px; cursor: pointer;
    }
    .iss-view-tab.active { background: #e37209; color: #ffffff !important; }
    .iss-expand-all-btn {
        background: var(--erp-input-ro); border: 1px solid var(--erp-border-strong); color: var(--erp-text);
        padding: 5px 12px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer;
    }
    .iss-expand-all-btn:hover { border-color: #e37209; color: var(--erp-accent-text); }

    .iss-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .iss-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 11px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.35px; padding: 10px 10px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .iss-tbl tbody td {
        padding: 9px 10px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle;
    }
    .iss-tbl tbody tr.iss-main-row:hover { background: var(--erp-input-ro); }
    .iss-tbl tfoot td {
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        font-weight: 700; padding: 10px; border-top: 2px solid #e37209; font-size: 12px;
    }

    .iss-pill {
        display: inline-block; padding: 2px 8px; border-radius: 999px;
        font-size: 10px; font-weight: 700; letter-spacing: 0.3px; white-space: nowrap;
    }
    .iss-pill-rm { background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }
    .iss-pill-con { background: rgba(56,189,248,0.16); color: var(--erp-cyan-bright); border: 1px solid rgba(56,189,248,0.38); }
    .iss-pill-fg { background: rgba(168,85,247,0.18); color: var(--erp-purple); border: 1px solid rgba(168,85,247,0.4); }
    .iss-pill-oth { background: rgba(148,163,184,0.18); color: var(--erp-text-label); border: 1px solid rgba(148,163,184,0.35); }
    .iss-pill-ok { background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .iss-pill-pend { background: rgba(251,146,60,0.18); color: var(--erp-accent-text); border: 1px solid rgba(251,146,60,0.4); }
    .iss-pill-rej { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }

    .iss-items-btn {
        display: inline-flex; align-items: center; gap: 5px;
        background: rgba(56,189,248,0.14); border: 1px solid rgba(56,189,248,0.38);
        color: var(--erp-cyan) !important; padding: 3px 9px; border-radius: 6px;
        font-size: 11px; font-weight: 700; cursor: pointer; white-space: nowrap;
    }
    .iss-items-btn:hover { background: rgba(56,189,248,0.26); color: #ffffff !important; }
    .iss-edit-btn {
        display: inline-flex; align-items: center; gap: 4px;
        background: rgba(227,114,9,0.18); border: 1px solid rgba(227,114,9,0.45);
        color: var(--erp-accent-text) !important; padding: 4px 10px; border-radius: 5px;
        font-size: 11px; font-weight: 700; text-decoration: none !important; white-space: nowrap;
    }
    .iss-edit-btn:hover { background: #e37209; color: #ffffff !important; }

    .iss-sub-row td { background: var(--erp-input-bg) !important; padding: 10px 14px !important; border-bottom: 1px solid var(--erp-border); }
    .iss-sub-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 6px; }
    .iss-sub-tbl th {
        background: var(--erp-surface-card); color: var(--erp-text-muted); font-size: 10px; font-weight: 700;
        text-transform: uppercase; padding: 6px 8px; border-bottom: 1px solid var(--erp-border);
    }
    .iss-sub-tbl td { padding: 6px 8px; border-bottom: 1px solid var(--erp-border-soft, #e2e8f0); color: var(--erp-text); }
    .iss-sub-tbl tr:last-child td { border-bottom: none; }

    /* Light & Dark Theme Incomplete / Pending Issue Row Highlights & Warning Badges */
    .iss-tbl tbody tr.iss-row-pending > td { background: rgba(245, 158, 11, 0.10) !important; }
    .iss-tbl tbody tr.iss-row-pending > td:first-child { border-left: 4px solid #f59e0b !important; }
    .iss-tbl tbody tr.iss-row-warn-amber > td { background: rgba(217, 119, 6, 0.08) !important; }
    .iss-tbl tbody tr.iss-row-warn-amber > td:first-child { border-left: 4px solid #d97706 !important; }
    .iss-tbl tbody tr.iss-row-warn-red > td { background: rgba(220, 38, 38, 0.08) !important; }
    .iss-tbl tbody tr.iss-row-warn-red > td:first-child { border-left: 4px solid #dc2626 !important; }
    html[data-theme="dark"] .iss-tbl tbody tr.iss-row-pending > td { background: rgba(245, 158, 11, 0.17) !important; }
    html[data-theme="dark"] .iss-tbl tbody tr.iss-row-warn-amber > td { background: rgba(245, 158, 11, 0.14) !important; }
    html[data-theme="dark"] .iss-tbl tbody tr.iss-row-warn-red > td { background: rgba(220, 38, 38, 0.16) !important; }

    .iss-warn-wrap { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 3px; }
    .iss-warn-chip {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 800;
        line-height: 1.25; white-space: nowrap;
    }
    .iss-warn-chip.red {
        background: #fee2e2; color: #b91c1c; border: 1px solid #ef4444;
    }
    .iss-warn-chip.amber {
        background: #fef3c7; color: #b45309; border: 1px solid #f59e0b;
    }
    html[data-theme="dark"] .iss-warn-chip.red {
        background: rgba(220, 38, 38, 0.28); color: #fca5a5; border-color: rgba(248, 113, 113, 0.6);
    }
    html[data-theme="dark"] .iss-warn-chip.amber {
        background: rgba(245, 158, 11, 0.26); color: #fde68a; border-color: rgba(251, 191, 36, 0.55);
    }
    .iss-gap-banner {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 9px 14px; margin-bottom: 12px; border-radius: 9px; font-size: 12px; font-weight: 700;
        background: #fffbeb; color: #92400e; border: 1px solid #f59e0b; border-left: 4px solid #d97706;
    }
    html[data-theme="dark"] .iss-gap-banner {
        background: rgba(245, 158, 11, 0.16); color: #fde68a; border-color: rgba(245, 158, 11, 0.48); border-left-color: #fbbf24;
    }
    .iss-gap-filter-btn {
        background: rgba(217, 119, 6, 0.15); border: 1px solid #d97706; color: #b45309;
        padding: 5px 11px; border-radius: 6px; font-size: 11px; font-weight: 800; cursor: pointer;
    }
    html[data-theme="dark"] .iss-gap-filter-btn {
        background: rgba(245, 158, 11, 0.22); border-color: #fbbf24; color: #fde68a;
    }
    .iss-gap-filter-btn.active {
        background: #dc2626 !important; border-color: #dc2626 !important; color: #ffffff !important;
    }

    .iss-muted { color: var(--erp-text-muted); font-size: 11px; }
    .iss-empty {
        text-align: center; padding: 40px 20px; color: var(--erp-text-muted);
    }
    .iss-empty strong { display: block; font-size: 15px; color: var(--erp-text); margin-bottom: 6px; }
</style>

<!-- KPI Summary Strip -->
<div class="iss-kpi-grid">
    <div class="iss-kpi-card">
        <div class="iss-kpi-lbl">Issue Slips</div>
        <div class="iss-kpi-val"><?php echo number_format($total_slips); ?></div>
        <div class="iss-kpi-sub">
            <span style="color: var(--erp-green);"><?php echo $approved_slips; ?> Approved</span>
            <?php if ($pending_slips > 0) { ?> &bull; <span style="color: var(--erp-accent-text); font-weight:700;"><?php echo $pending_slips; ?> Pending</span><?php } ?>
            <?php if ($incomplete_slips > 0) { ?> &bull; <span style="color: #dc2626; font-weight:700;">&#9888; <?php echo $incomplete_slips; ?> Incomplete</span><?php } ?>
            <?php if ($rejected_slips > 0) { ?> &bull; <span style="color: var(--erp-red);"><?php echo $rejected_slips; ?> Rejected</span><?php } ?>
        </div>
    </div>
    <div class="iss-kpi-card cyan">
        <div class="iss-kpi-lbl">Line Items Issued</div>
        <div class="iss-kpi-val"><?php echo number_format($total_line_items); ?></div>
        <div class="iss-kpi-sub"><?php echo number_format($unique_prod_count); ?> unique product(s)</div>
    </div>
    <div class="iss-kpi-card amber">
        <div class="iss-kpi-lbl">Total Issued Qty</div>
        <div class="iss-kpi-val"><?php echo number_format($grand_issue_qty, 2); ?></div>
        <div class="iss-kpi-sub">Requested: <?php echo number_format($grand_req_qty, 2); ?></div>
    </div>
    <div class="iss-kpi-card purple">
        <div class="iss-kpi-lbl">Total Packages</div>
        <div class="iss-kpi-val"><?php echo number_format($grand_pkg, 2); ?></div>
        <div class="iss-kpi-sub">Total coils / boxes / bags</div>
    </div>
    <div class="iss-kpi-card green">
        <div class="iss-kpi-lbl">Total Issue Value</div>
        <div class="iss-kpi-val">&#8377;<?php echo number_format($grand_amt, 2); ?></div>
        <div class="iss-kpi-sub">Based on last purchase rate</div>
    </div>
</div>

<?php if ($incomplete_slips > 0) { ?>
<div class="iss-gap-banner">
    <div>
        &#9888; <strong><?php echo $incomplete_slips; ?> Store Issue Slip(s)</strong> (<?php echo $incomplete_items; ?> item row<?php echo $incomplete_items === 1 ? '' : 's'; ?>) have incomplete details or pending Stage 1 approval (missing Heat/Lot No., Work Order Ref, Receiver, Machine, or not yet issued). Click <strong>Edit</strong> on highlighted rows to complete them.
    </div>
    <button type="button" class="iss-gap-filter-btn" id="iss_gap_only_btn" onclick="toggleIncompleteIssueFilter()">
        &#9888; Show Incomplete / Pending Only (<?php echo $incomplete_slips; ?>)
    </button>
</div>
<?php } ?>

<!-- Main Table Card -->
<div class="iss-table-card">
    <div class="iss-toolbar">
        <div class="iss-view-tabs">
            <button type="button" class="iss-view-tab active" id="iss_tab_slip" onclick="switchIssView('slip')">
                Slip-wise (<?php echo $total_slips; ?>)
            </button>
            <button type="button" class="iss-view-tab" id="iss_tab_item" onclick="switchIssView('item')">
                Item-wise (<?php echo $total_line_items; ?>)
            </button>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <?php if ($incomplete_slips > 0) { ?>
                <button type="button" class="iss-gap-filter-btn" id="iss_gap_only_btn_tb" onclick="toggleIncompleteIssueFilter()">
                    &#9888; Incomplete / Pending (<?php echo $incomplete_slips; ?>)
                </button>
            <?php } ?>
            <button type="button" class="iss-expand-all-btn" id="iss_toggle_all_items" onclick="toggleAllIssueSlips();">
                Expand All Items
            </button>
        </div>
    </div>

    <?php if (empty($rows)) { ?>
        <div class="iss-empty">
            <strong>No store issue records found for the selected filters.</strong>
            <div>Try clicking <b>"All Dates"</b> above or create a new material issue slip.</div>
        </div>
    <?php } else { ?>

        <!-- VIEW 1: Slip-wise Expandable View -->
        <div id="iss_view_slip" class="table-responsive">
            <table class="iss-tbl">
                <thead>
                    <tr>
                        <th style="width:42px;">#</th>
                        <th>Slip No. &amp; Date</th>
                        <th>Type</th>
                        <th>Department / Machine</th>
                        <th>Purpose / Shift / WO</th>
                        <th>Items</th>
                        <th class="text-right">Issued Qty</th>
                        <th class="text-right">Pkg</th>
                        <th class="text-right">Value (&#8377;)</th>
                        <th>Indentor / Req. By</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $sn = 1;
                    foreach ($slips as $sid => $slip) {
                        $date_disp = !empty($slip['entry_date']) ? $this->Base->change_date_dmy($slip['entry_date']) : '-';
                        $item_cnt = count($slip['items']);
                        $ind_lbl = !empty($slip['indentor_name']) ? $slip['indentor_name'] : $slip['indentor'];
                        $req_lbl = !empty($slip['request_by_name']) ? $slip['request_by_name'] : $slip['request_by'];
                        $slip_warns = array_values($slip['warnings_map']);
                        $has_warn = !empty($slip_warns);
                        $row_hl_cls = ((int)$slip['stage'] === 1) ? ' iss-row-pending' : ($slip['has_red_warn'] ? ' iss-row-warn-red' : ($has_warn ? ' iss-row-warn-amber' : ''));
                    ?>
                        <tr class="iss-main-row<?php echo $row_hl_cls; ?>" data-has-warn="<?php echo $has_warn ? '1' : '0'; ?>" data-slip-id="<?php echo $sid; ?>">
                            <td class="iss-muted"><?php echo $sn++; ?></td>
                            <td>
                                <div style="font-weight:700; color: var(--erp-accent-text);">#<?php echo htmlspecialchars($slip['indent_no']); ?></div>
                                <div class="iss-muted"><?php echo htmlspecialchars($date_disp); ?></div>
                            </td>
                            <td><?php echo iss_type_pill($slip['issue_type']); ?></td>
                            <td>
                                <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($slip['dept_name'] ? $slip['dept_name'] : '-'); ?></div>
                                <?php if (!empty($slip['mc_name'])) { ?>
                                    <div class="iss-muted">M/C: <?php echo htmlspecialchars($slip['mc_name']); ?></div>
                                <?php } elseif (isset($slip['warnings_map']['mc'])) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip amber">&#9888; M/C Missing</span></div>
                                <?php } ?>
                            </td>
                            <td>
                                <div style="color: var(--erp-text);"><?php echo htmlspecialchars($slip['purpose'] ? $slip['purpose'] : '-'); ?></div>
                                <div class="iss-muted">
                                    <?php
                                    $meta = array();
                                    if (!empty($slip['shift'])) $meta[] = $slip['shift'];
                                    if (!empty($slip['work_order_no'])) $meta[] = 'WO: ' . $slip['work_order_no'];
                                    echo htmlspecialchars(!empty($meta) ? implode(' | ', $meta) : ($slip['comment'] ? $slip['comment'] : ''));
                                    ?>
                                </div>
                                <?php if (isset($slip['warnings_map']['wo']) || isset($slip['warnings_map']['lot'])) { ?>
                                    <div class="iss-warn-wrap">
                                        <?php if (isset($slip['warnings_map']['wo'])) { ?><span class="iss-warn-chip amber">&#9888; WO Ref Missing</span><?php } ?>
                                        <?php if (isset($slip['warnings_map']['lot'])) { ?><span class="iss-warn-chip red">&#9888; Lot No. Missing</span><?php } ?>
                                    </div>
                                <?php } ?>
                            </td>
                            <td>
                                <button type="button" class="iss-items-btn" id="iss_btn_<?php echo $sid; ?>" onclick="toggleIssueSlipItemsRow(<?php echo $sid; ?>)">
                                    <span>Items (<?php echo $item_cnt; ?>)</span>
                                    <span class="iss-caret">&#9662;</span>
                                </button>
                            </td>
                            <td class="text-right" style="font-weight:700; color: var(--erp-amber);"><?php echo number_format($slip['total_qty'], 2); ?></td>
                            <td class="text-right"><?php echo number_format($slip['total_pkg'], 2); ?></td>
                            <td class="text-right" style="font-weight:700; color: var(--erp-green);">&#8377;<?php echo number_format($slip['total_amt'], 2); ?></td>
                            <td>
                                <div><?php echo htmlspecialchars($ind_lbl ? $ind_lbl : '-'); ?></div>
                                <?php if (!empty($req_lbl) && $req_lbl !== $ind_lbl) { ?>
                                    <div class="iss-muted">Req: <?php echo htmlspecialchars($req_lbl); ?></div>
                                <?php } ?>
                                <?php if (isset($slip['warnings_map']['rec'])) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip amber">&#9888; Receiver Missing</span></div>
                                <?php } ?>
                            </td>
                            <td>
                                <?php echo iss_stage_pill($slip['stage']); ?>
                                <?php if ((int)$slip['stage'] === 1) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip amber">&#9203; Stock Not Deducted</span></div>
                                <?php } ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <a class="iss-edit-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request/' . $sid; ?>">
                                    Edit
                                </a>
                                <a class="iss-edit-btn" style="margin-left:3px; border-color:rgba(56,189,248,0.45); color:#0284c7 !important;" href="javascript:void(0)" onclick="showPage('Production/list')" title="Open Connected Production Register">
                                    ⚙ Prod
                                </a>
                            </td>
                        </tr>
                        <tr class="iss-sub-row" id="iss_sub_<?php echo $sid; ?>" data-has-warn="<?php echo $has_warn ? '1' : '0'; ?>" style="display:none;">
                            <td colspan="12">
                                <table class="iss-sub-tbl">
                                    <thead>
                                        <tr>
                                            <th style="width:36px;">#</th>
                                            <th>Product</th>
                                            <th>Category</th>
                                            <th>Grade / Lot</th>
                                            <th class="text-right">Req. Qty</th>
                                            <th class="text-right">Issued Qty</th>
                                            <th class="text-right">Pkg</th>
                                            <th class="text-right">Value (&#8377;)</th>
                                            <th>Received By</th>
                                            <th>Item Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $j = 1;
                                        foreach ($slip['items'] as $it) {
                                            $rec_lbl = !empty($it['receivedby_name']) ? $it['receivedby_name'] : $it['receivedby'];
                                            $gl = array();
                                            if (!empty($it['grade_name'])) $gl[] = $it['grade_name'];
                                            if (!empty($it['lotno'])) $gl[] = 'Lot: ' . $it['lotno'];
                                        ?>
                                            <tr>
                                                <td class="iss-muted"><?php echo $j++; ?></td>
                                                <td>
                                                    <span style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($it['pname'] ? $it['pname'] : 'Unknown'); ?></span>
                                                    <?php if (!empty($it['hsn_code'])) { ?>
                                                        <span class="iss-muted"> (HSN: <?php echo htmlspecialchars($it['hsn_code']); ?>)</span>
                                                    <?php } ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($it['cname'] ? $it['cname'] : '-'); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars(!empty($gl) ? implode(' / ', $gl) : '-'); ?>
                                                    <?php if (strtoupper(trim((string)$slip['issue_type'])) === 'RM' && trim((string)($it['lotno'] ?? '')) === '') { ?>
                                                        <span class="iss-warn-chip red" style="margin-left:4px;">&#9888; Lot Missing</span>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-right"><?php echo ($it['req_qty'] !== '' && $it['req_qty'] !== null) ? number_format(floatval($it['req_qty']), 2) : '-'; ?></td>
                                                <td class="text-right" style="font-weight:700; color: var(--erp-amber);">
                                                    <?php echo number_format(floatval($it['issuequnt']), 2); ?>
                                                    <span class="iss-muted"><?php echo htmlspecialchars($it['unit_name']); ?></span>
                                                </td>
                                                <td class="text-right"><?php echo number_format(floatval($it['pkg']), 2); ?></td>
                                                <td class="text-right" style="color: var(--erp-green);">&#8377;<?php echo number_format(floatval($it['amt']), 2); ?></td>
                                                <td>
                                                    <?php if (!empty($rec_lbl)) {
                                                        echo htmlspecialchars($rec_lbl);
                                                    } elseif ((int)$slip['stage'] === 2) {
                                                        echo '<span class="iss-warn-chip amber">&#9888; Receiver Missing</span>';
                                                    } else {
                                                        echo '-';
                                                    } ?>
                                                </td>
                                                <td class="iss-muted"><?php echo htmlspecialchars(!empty($it['rowremrks']) ? $it['rowremrks'] : '-'); ?></td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                                <?php if (!empty($slip['comment'])) { ?>
                                    <div style="margin-top:6px; font-size:11px; color: var(--erp-text-muted);">
                                        <strong style="color: var(--erp-text-label);">Slip Comment:</strong> <?php echo htmlspecialchars($slip['comment']); ?>
                                    </div>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">Grand Total (<?php echo $total_slips; ?> Slips / <?php echo $total_line_items; ?> Items)</td>
                        <td class="text-right" style="color: var(--erp-amber) !important;"><?php echo number_format($grand_issue_qty, 2); ?></td>
                        <td class="text-right"><?php echo number_format($grand_pkg, 2); ?></td>
                        <td class="text-right" style="color: var(--erp-green) !important;">&#8377;<?php echo number_format($grand_amt, 2); ?></td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- VIEW 2: Item-wise Flat Table (also used by Export Excel #printed_table) -->
        <div id="iss_view_item" class="table-responsive" style="display:none;">
            <table class="iss-tbl" id="printed_table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Slip No.</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Department</th>
                        <th>Machine</th>
                        <th>Purpose / Shift</th>
                        <th>Category</th>
                        <th>Product</th>
                        <th>Grade / Lot</th>
                        <th class="text-right">Req. Qty</th>
                        <th class="text-right">Issue Qty</th>
                        <th>Unit</th>
                        <th class="text-right">Pkg</th>
                        <th class="text-right">Value (&#8377;)</th>
                        <th>Received By</th>
                        <th>Indentor</th>
                        <th>Remarks</th>
                        <th>Status</th>
                        <th>Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    foreach ($rows as $row) {
                        $edate = !empty($row['entry_date']) ? $this->Base->change_date_dmy($row['entry_date']) : '-';
                        $rec_name = !empty($row['receivedby_name']) ? $row['receivedby_name'] : $row['receivedby'];
                        $ind_name = !empty($row['indentor_name']) ? $row['indentor_name'] : $row['indentor'];
                        $ps = array();
                        if (!empty($row['purpose'])) $ps[] = $row['purpose'];
                        if (!empty($row['shift'])) $ps[] = $row['shift'];
                        $gl = array();
                        if (!empty($row['grade_name'])) $gl[] = $row['grade_name'];
                        if (!empty($row['lotno'])) $gl[] = $row['lotno'];
                        $rw_list = isset($row['_warnings']) ? $row['_warnings'] : array();
                        $rw_has  = !empty($rw_list);
                        $rw_red  = false;
                        $rw_keys = array();
                        foreach ($rw_list as $_rw) {
                            $rw_keys[$_rw['key']] = true;
                            if ($_rw['sev'] === 'red') $rw_red = true;
                        }
                        $it_row_cls = ((int)$row['stage'] === 1) ? ' iss-row-pending' : ($rw_red ? ' iss-row-warn-red' : ($rw_has ? ' iss-row-warn-amber' : ''));
                    ?>
                        <tr class="iss-main-row<?php echo $it_row_cls; ?>" data-has-warn="<?php echo $rw_has ? '1' : '0'; ?>">
                            <td class="iss-muted"><?php echo $i++; ?></td>
                            <td style="font-weight:700; color: var(--erp-accent-text);">#<?php echo htmlspecialchars($row['indent_no']); ?></td>
                            <td style="white-space:nowrap;"><?php echo htmlspecialchars($edate); ?></td>
                            <td><?php echo iss_type_pill($row['issue_type']); ?></td>
                            <td><?php echo htmlspecialchars($row['dept_name'] ? $row['dept_name'] : '-'); ?></td>
                            <td>
                                <?php if (!empty($row['mc_name'])) {
                                    echo htmlspecialchars($row['mc_name']);
                                } elseif (!empty($rw_keys['mc'])) {
                                    echo '<span class="iss-warn-chip amber">&#9888; M/C Missing</span>';
                                } else {
                                    echo '-';
                                } ?>
                            </td>
                            <td>
                                <?php echo htmlspecialchars(!empty($ps) ? implode(' / ', $ps) : '-'); ?>
                                <?php if (!empty($row['work_order_no'])) { ?>
                                    <div class="iss-muted">WO: <?php echo htmlspecialchars($row['work_order_no']); ?></div>
                                <?php } elseif (!empty($rw_keys['wo'])) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip amber">&#9888; WO Missing</span></div>
                                <?php } ?>
                            </td>
                            <td><?php echo htmlspecialchars($row['cname'] ? $row['cname'] : '-'); ?></td>
                            <td style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($row['pname'] ? $row['pname'] : '-'); ?></td>
                            <td>
                                <?php echo htmlspecialchars(!empty($gl) ? implode(' / ', $gl) : '-'); ?>
                                <?php if (!empty($rw_keys['lot'])) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip red">&#9888; Lot Missing</span></div>
                                <?php } ?>
                            </td>
                            <td class="text-right"><?php echo ($row['req_qty'] !== '' && $row['req_qty'] !== null) ? number_format(floatval($row['req_qty']), 2) : '-'; ?></td>
                            <td class="text-right" style="font-weight:700; color: var(--erp-amber);"><?php echo number_format(floatval($row['issuequnt']), 2); ?></td>
                            <td class="iss-muted"><?php echo htmlspecialchars($row['unit_name']); ?></td>
                            <td class="text-right"><?php echo number_format(floatval($row['pkg']), 2); ?></td>
                            <td class="text-right" style="font-weight:700; color: var(--erp-green);">&#8377;<?php echo number_format(floatval($row['amt']), 2); ?></td>
                            <td>
                                <?php if (!empty($rec_name)) {
                                    echo htmlspecialchars($rec_name);
                                } elseif (!empty($rw_keys['rec'])) {
                                    echo '<span class="iss-warn-chip amber">&#9888; Receiver Missing</span>';
                                } else {
                                    echo '-';
                                } ?>
                            </td>
                            <td><?php echo htmlspecialchars($ind_name ? $ind_name : '-'); ?></td>
                            <td class="iss-muted"><?php echo htmlspecialchars(!empty($row['rowremrks']) ? $row['rowremrks'] : (!empty($row['comment']) ? $row['comment'] : '-')); ?></td>
                            <td>
                                <?php echo iss_stage_pill($row['stage']); ?>
                                <?php if (!empty($rw_keys['stage1'])) { ?>
                                    <div class="iss-warn-wrap"><span class="iss-warn-chip amber">&#9203; Not Deducted</span></div>
                                <?php } ?>
                            </td>
                            <td>
                                <a class="iss-edit-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request/' . $row['indent_store_req_id']; ?>">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="10" class="text-right">Grand Total (<?php echo $total_line_items; ?> Items)</td>
                        <td class="text-right"><?php echo number_format($grand_req_qty, 2); ?></td>
                        <td class="text-right" style="color: var(--erp-amber) !important;"><?php echo number_format($grand_issue_qty, 2); ?></td>
                        <td></td>
                        <td class="text-right"><?php echo number_format($grand_pkg, 2); ?></td>
                        <td class="text-right" style="color: var(--erp-green) !important;">&#8377;<?php echo number_format($grand_amt, 2); ?></td>
                        <td colspan="5"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php } ?>
</div>

<script type="text/javascript">
    function switchIssView(mode) {
        if (mode === 'item') {
            $('#iss_view_slip').hide();
            $('#iss_view_item').show();
            $('#iss_tab_slip').removeClass('active');
            $('#iss_tab_item').addClass('active');
            $('#iss_toggle_all_items').hide();
        } else {
            $('#iss_view_item').hide();
            $('#iss_view_slip').show();
            $('#iss_tab_item').removeClass('active');
            $('#iss_tab_slip').addClass('active');
            $('#iss_toggle_all_items').show();
        }
    }

    function toggleIssueSlipItemsRow(sid) {
        var subRow = $('#iss_sub_' + sid);
        var btn = $('#iss_btn_' + sid);
        if (subRow.is(':visible')) {
            subRow.hide();
            btn.find('.iss-caret').html('&#9662;');
        } else {
            subRow.show();
            btn.find('.iss-caret').html('&#9652;');
        }
    }

    var issIncompleteOnly = false;
    function toggleIncompleteIssueFilter() {
        issIncompleteOnly = !issIncompleteOnly;
        $('#iss_gap_only_btn, #iss_gap_only_btn_tb').toggleClass('active', issIncompleteOnly);
        $('#iss_view_slip tr.iss-main-row').each(function() {
            var $tr = $(this);
            var hasW = $tr.attr('data-has-warn') === '1';
            var sid = $tr.attr('data-slip-id');
            if (issIncompleteOnly && !hasW) {
                $tr.hide();
                if (sid) $('#iss_sub_' + sid).hide();
            } else {
                $tr.show();
            }
        });
        $('#iss_view_item tr.iss-main-row').each(function() {
            var $tr = $(this);
            var hasW = $tr.attr('data-has-warn') === '1';
            $tr.toggle(!issIncompleteOnly || hasW);
        });
    }

    function toggleAllIssueSlips() {
        var anyHidden = $('.iss-sub-row:hidden').length > 0;
        if (anyHidden) {
            $('.iss-sub-row').show();
            $('.iss-items-btn .iss-caret').html('&#9652;');
            $('#iss_toggle_all_items').text('Collapse All Items');
        } else {
            $('.iss-sub-row').hide();
            $('.iss-items-btn .iss-caret').html('&#9662;');
            $('#iss_toggle_all_items').text('Expand All Items');
        }
    }
</script>
