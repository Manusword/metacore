<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$queue_by_det = array();
if (!empty($demand_data['customer_queue'])) {
    foreach ($demand_data['customer_queue'] as $q) {
        $queue_by_det[intval($q['details_id'])] = $q;
    }
}

// Pre-fetch Ready FG Stock & Active Planned Remaining Qty by (product_id_grade_id)
$fg_by_key = array();
$fg_rows = $this->db->query("
    SELECT product_id, grade_id, COALESCE(SUM(weight), 0) AS fg_kg
    FROM stock
    WHERE stock_dept = 'FG' AND weight > 0
    GROUP BY product_id, grade_id
")->result_array();
foreach ($fg_rows as $fr) {
    $fg_by_key[intval($fr['product_id']) . '_' . intval($fr['grade_id'])] = floatval($fr['fg_kg']);
}

$plan_rem_by_key = array();
$plan_codes_by_key = array();
$pl_rows = $this->db->query("
    SELECT plan_id, plan_code, out_product_id, grade_id, target_qty, produced_qty, status
    FROM production_plan
    WHERE status NOT IN ('Completed', 'Cancelled')
")->result_array();
foreach ($pl_rows as $pr) {
    $k = intval($pr['out_product_id']) . '_' . intval($pr['grade_id']);
    $rem_p = max(0, floatval($pr['target_qty']) - floatval($pr['produced_qty']));
    if (!isset($plan_rem_by_key[$k])) {
        $plan_rem_by_key[$k] = 0.0;
        $plan_codes_by_key[$k] = array();
    }
    $plan_rem_by_key[$k] += $rem_p;
    $plan_codes_by_key[$k][] = ($pr['plan_code'] ?: ('P' . $pr['plan_id'])) . ' [' . $pr['status'] . ']';
}

// Pre-fetch Product Designs map for FG products
$design_by_key = array();
$design_by_prod = array();
if ($this->db->table_exists('product_design')) {
    $pd_rows = $this->db->query("
        SELECT id, design_code, stage_no, fg_product_id, grade_id, construction, total_wires, calc_wt_per_mtr_gm
        FROM product_design WHERE status = 'Active' AND fg_product_id > 0
        ORDER BY stage_no DESC, id DESC
    ")->result_array();
    foreach ($pd_rows as $pdr) {
        $dk = intval($pdr['fg_product_id']) . '_' . intval($pdr['grade_id']);
        if (!isset($design_by_key[$dk])) $design_by_key[$dk] = $pdr;
        $dp = intval($pdr['fg_product_id']);
        if (!isset($design_by_prod[$dp])) $design_by_prod[$dp] = $pdr;
    }
}

// Aggregations across filtered rows
$kpi_orders = count($rows);
$kpi_urgent = 0;
$kpi_planned_lines = 0;
$kpi_unplanned_lines = 0;
$kpi_order_kg = 0.0;
$kpi_sent_kg = 0.0;
$kpi_pending_kg = 0.0;
$kpi_unplanned_kg = 0.0;
$kpi_ready_kg = 0.0;
$kpi_total_amt = 0.0;
$today_ymd = date('Y-m-d');

$prod_grade_summary = array();
$customer_summary = array();
$grade_summary = array();
$priority_summary = array(
    'Urgent' => array('cnt' => 0, 'order_qty' => 0.0, 'send_qty' => 0.0, 'rem_qty' => 0.0, 'amt' => 0.0),
    'High'   => array('cnt' => 0, 'order_qty' => 0.0, 'send_qty' => 0.0, 'rem_qty' => 0.0, 'amt' => 0.0),
    'Normal' => array('cnt' => 0, 'order_qty' => 0.0, 'send_qty' => 0.0, 'rem_qty' => 0.0, 'amt' => 0.0),
    'Low'    => array('cnt' => 0, 'order_qty' => 0.0, 'send_qty' => 0.0, 'rem_qty' => 0.0, 'amt' => 0.0),
);
$prio_rank = array('Urgent' => 1, 'High' => 2, 'Normal' => 3, 'Low' => 4);

foreach ($rows as $r) {
    $did = intval($r['details_id']);
    $pid = intval($r['product_id']);
    $gid = intval($r['product_grade']);
    $cid = intval($r['customer_id']);
    $pg_key = $pid . '_' . $gid;

    $ord = floatval($r['order_qty']);
    $sent = floatval($r['send_qty']);
    $pend = max(0, round($ord - $sent, 2));
    $amt = floatval($r['amt']);
    $sent_amt = floatval($r['send_amt']);
    if ($amt <= 0 && $ord > 0 && floatval($r['rate']) > 0) $amt = round($ord * floatval($r['rate']), 2);
    $pend_amt = max(0, round($amt - $sent_amt, 2));

    $prio = !empty($r['priority']) ? $r['priority'] : 'Normal';
    if (!isset($priority_summary[$prio])) $prio = 'Normal';

    $kpi_order_kg += $ord;
    $kpi_sent_kg += $sent;
    $kpi_pending_kg += $pend;
    $kpi_total_amt += $amt;
    if ($pend > 0 && $prio === 'Urgent') $kpi_urgent++;

    $qinfo = isset($queue_by_det[$did]) ? $queue_by_det[$did] : array();
    $fstat = isset($qinfo['flow_status']) ? $qinfo['flow_status'] : ($pend <= 0 ? 'Dispatched' : 'Unplanned');
    if ($pend > 0) {
        if (!empty($qinfo['is_explicitly_linked'])) $kpi_planned_lines++;
        elseif ($fstat === 'Unplanned') $kpi_unplanned_lines++;
    }
    if ($fstat === 'Unplanned') $kpi_unplanned_kg += $pend;
    $kpi_ready_kg += isset($qinfo['fg_alloc_ready_kg']) ? floatval($qinfo['fg_alloc_ready_kg']) : 0.0;

    // 1. Product & Grade-Wise Summary
    if (!isset($prod_grade_summary[$pg_key])) {
        $gname = !empty($r['grade_name']) ? trim($r['grade_name']) : 'Unspecified';
        $gu = strtoupper($gname);
        $mat_tag = (strpos($gu, 'G3') === 0 || strpos($gu, 'SS') !== false || stripos((string)$r['pname'], 'SS') !== false) ? 'SS' : 'GI';
        $prod_grade_summary[$pg_key] = array(
            'product_id' => $pid,
            'grade_id' => $gid,
            'pname' => !empty($r['pname']) ? $r['pname'] : ('Product #' . $pid),
            'grade_name' => $gname,
            'mat_tag' => $mat_tag,
            'order_lines' => 0,
            'customers' => array(),
            'po_nos' => array(),
            'order_qty' => 0.0,
            'send_qty' => 0.0,
            'rem_qty' => 0.0,
            'amt' => 0.0,
            'fg_stock' => isset($fg_by_key[$pg_key]) ? $fg_by_key[$pg_key] : 0.0,
            'plan_rem' => isset($plan_rem_by_key[$pg_key]) ? $plan_rem_by_key[$pg_key] : 0.0,
            'plan_codes' => isset($plan_codes_by_key[$pg_key]) ? $plan_codes_by_key[$pg_key] : array(),
            'earliest_due' => $r['to_date'],
            'top_prio' => $prio,
            'top_rank' => isset($prio_rank[$prio]) ? $prio_rank[$prio] : 3,
        );
    }
    $prod_grade_summary[$pg_key]['order_lines']++;
    if (!empty($r['cname']) && !in_array($r['cname'], $prod_grade_summary[$pg_key]['customers'])) {
        $prod_grade_summary[$pg_key]['customers'][] = $r['cname'];
    }
    if (!empty($r['customer_po']) && !in_array($r['customer_po'], $prod_grade_summary[$pg_key]['po_nos'])) {
        $prod_grade_summary[$pg_key]['po_nos'][] = $r['customer_po'];
    }
    $prod_grade_summary[$pg_key]['order_qty'] += $ord;
    $prod_grade_summary[$pg_key]['send_qty'] += $sent;
    $prod_grade_summary[$pg_key]['rem_qty'] += $pend;
    $prod_grade_summary[$pg_key]['amt'] += $amt;
    if ($pend > 0 && !empty($r['to_date']) && (empty($prod_grade_summary[$pg_key]['earliest_due']) || $r['to_date'] < $prod_grade_summary[$pg_key]['earliest_due'])) {
        $prod_grade_summary[$pg_key]['earliest_due'] = $r['to_date'];
    }
    $crk = isset($prio_rank[$prio]) ? $prio_rank[$prio] : 3;
    if ($pend > 0 && $crk < $prod_grade_summary[$pg_key]['top_rank']) {
        $prod_grade_summary[$pg_key]['top_rank'] = $crk;
        $prod_grade_summary[$pg_key]['top_prio'] = $prio;
    }

    // 2. Customer-Wise Summary
    if (!isset($customer_summary[$cid])) {
        $customer_summary[$cid] = array(
            'customer_id' => $cid,
            'cname' => !empty($r['cname']) ? $r['cname'] : ('Customer #' . $cid),
            'phone' => isset($r['telphone']) ? $r['telphone'] : '',
            'area' => isset($r['area_location']) ? $r['area_location'] : '',
            'po_set' => array(),
            'item_cnt' => 0,
            'urgent_cnt' => 0,
            'order_qty' => 0.0,
            'send_qty' => 0.0,
            'rem_qty' => 0.0,
            'amt' => 0.0,
            'send_amt' => 0.0,
            'pend_amt' => 0.0,
            'earliest_due' => '',
        );
    }
    $customer_summary[$cid]['item_cnt']++;
    if (!empty($r['customer_po'])) $customer_summary[$cid]['po_set'][$r['customer_po']] = true;
    if ($pend > 0 && $prio === 'Urgent') $customer_summary[$cid]['urgent_cnt']++;
    $customer_summary[$cid]['order_qty'] += $ord;
    $customer_summary[$cid]['send_qty'] += $sent;
    $customer_summary[$cid]['rem_qty'] += $pend;
    $customer_summary[$cid]['amt'] += $amt;
    $customer_summary[$cid]['send_amt'] += $sent_amt;
    $customer_summary[$cid]['pend_amt'] += $pend_amt;
    if ($pend > 0 && !empty($r['to_date']) && (empty($customer_summary[$cid]['earliest_due']) || $r['to_date'] < $customer_summary[$cid]['earliest_due'])) {
        $customer_summary[$cid]['earliest_due'] = $r['to_date'];
    }

    // 3. Grade-Wise Summary
    $gr_lbl = !empty($r['grade_name']) ? trim($r['grade_name']) : 'Unspecified';
    if (!isset($grade_summary[$gr_lbl])) {
        $gu = strtoupper($gr_lbl);
        $grade_summary[$gr_lbl] = array(
            'grade_name' => $gr_lbl,
            'mat_tag' => (strpos($gu, 'G3') === 0 || strpos($gu, 'SS') !== false) ? 'SS' : 'GI',
            'items' => 0,
            'order_qty' => 0.0,
            'send_qty' => 0.0,
            'rem_qty' => 0.0,
            'amt' => 0.0,
        );
    }
    $grade_summary[$gr_lbl]['items']++;
    $grade_summary[$gr_lbl]['order_qty'] += $ord;
    $grade_summary[$gr_lbl]['send_qty'] += $sent;
    $grade_summary[$gr_lbl]['rem_qty'] += $pend;
    $grade_summary[$gr_lbl]['amt'] += $amt;

    // 4. Priority Summary
    $priority_summary[$prio]['cnt']++;
    $priority_summary[$prio]['order_qty'] += $ord;
    $priority_summary[$prio]['send_qty'] += $sent;
    $priority_summary[$prio]['rem_qty'] += $pend;
    $priority_summary[$prio]['amt'] += $amt;
}

// Compute net shortage & sort Product+Grade summary by Priority -> Pending Qty desc
foreach ($prod_grade_summary as &$pg) {
    $raw_sh = round($pg['rem_qty'] - $pg['fg_stock'] - $pg['plan_rem'], 2);
    $pg['net_shortage'] = ($raw_sh < 0.1) ? 0.0 : $raw_sh;
}
unset($pg);
uasort($prod_grade_summary, function($a, $b) {
    if ($a['top_rank'] != $b['top_rank']) return $a['top_rank'] - $b['top_rank'];
    if ($a['rem_qty'] != $b['rem_qty']) return ($b['rem_qty'] > $a['rem_qty']) ? 1 : -1;
    return strcmp($a['pname'], $b['pname']);
});

uasort($customer_summary, function($a, $b) {
    if ($a['urgent_cnt'] != $b['urgent_cnt']) return $b['urgent_cnt'] - $a['urgent_cnt'];
    if ($a['rem_qty'] != $b['rem_qty']) return ($b['rem_qty'] > $a['rem_qty']) ? 1 : -1;
    return strcmp($a['cname'], $b['cname']);
});
ksort($grade_summary);
?>

<style>
    .scht-kpis { display: grid; grid-template-columns: repeat(5, minmax(145px, 1fr)); gap: 10px; margin-bottom: 14px; }
    @media (max-width: 1000px) { .scht-kpis { grid-template-columns: repeat(2, 1fr); } }
    .scht-kpi {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 8px; padding: 10px 12px;
    }
    .scht-kpi.red { border-left-color: #ef4444; }
    .scht-kpi.green { border-left-color: #22c55e; }
    .scht-kpi.cyan { border-left-color: #0284c7; }
    .scht-kpi.amber { border-left-color: #f59e0b; }
    .scht-kpi-lbl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
    .scht-kpi-val { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .scht-kpi-sub { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 2px; }

    /* Sub-Report Tabs */
    .scht-tabs {
        display: flex; flex-wrap: wrap; gap: 6px; padding: 8px 10px; margin-bottom: 12px;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px;
    }
    .scht-tab-btn {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong); color: var(--erp-text);
        padding: 6px 13px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .scht-tab-btn:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .scht-tab-btn.active { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }

    .scht-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .scht-tbl th {
        background: var(--erp-thead-bg) !important; color: var(--erp-text-strong) !important;
        padding: 9px 8px; border: 1px solid var(--erp-border) !important; font-size: 10.5px; text-transform: uppercase; white-space: nowrap;
    }
    .scht-tbl td {
        padding: 8px 8px; border: 1px solid var(--erp-border) !important; color: var(--erp-text) !important; vertical-align: middle;
    }
    .scht-tbl tbody tr:nth-child(even) td { background: var(--erp-row-even); }
    .scht-tbl tbody tr:nth-child(odd) td { background: var(--erp-row-odd); }
    .scht-tbl tbody tr:hover td { background: var(--erp-row-hover); }
    .scht-tbl tfoot td {
        background: var(--erp-thead-bg) !important; color: var(--erp-text-strong) !important;
        font-weight: 800; padding: 9px 8px; border: 1px solid var(--erp-border-strong) !important;
    }

    .scht-st { display: inline-block; padding: 3px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .scht-st-unplanned { background: var(--erp-red-soft); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
    .scht-st-planned { background: var(--erp-cyan-soft); color: var(--erp-cyan); border: 1px solid rgba(2,132,199,0.4); }
    .scht-st-running { background: var(--erp-amber-soft); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }
    .scht-st-ready { background: var(--erp-green-soft); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45); }
    .scht-st-done { background: var(--erp-surface-3); color: var(--erp-text-muted); border: 1px solid var(--erp-border-strong); }

    .scht-mat-ss { display:inline-block; padding:2px 7px; border-radius:999px; font-size:10.5px; font-weight:700; background:var(--erp-cyan-soft); color:var(--erp-cyan); }
    .scht-mat-gi { display:inline-block; padding:2px 7px; border-radius:999px; font-size:10.5px; font-weight:700; background:var(--erp-accent-soft); color:var(--erp-accent-text); }

    .scht-prio-sel {
        font-size: 11px !important; font-weight: 700 !important; padding: 2px 6px !important;
        height: 26px !important; border-radius: 5px !important; width: 88px;
    }
    .scht-prio-Urgent { border-color: #ef4444 !important; color: var(--erp-red) !important; }
    .scht-prio-High { border-color: #f59e0b !important; color: var(--erp-amber) !important; }

    .scht-bar-bg { width: 80px; height: 6px; background: var(--erp-surface-3); border-radius: 999px; overflow: hidden; display: inline-block; vertical-align: middle; }
    .scht-bar-fill { height: 100%; background: linear-gradient(90deg, #e37209, #22c55e); border-radius: 999px; }

    /* High-contrast Action Buttons readable in BOTH Light (White) & Dark themes */
    .scht-act-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700;
        text-decoration: none !important; cursor: pointer; white-space: nowrap;
        border: 1px solid transparent; transition: filter 0.14s ease;
    }
    .scht-act-btn:hover { filter: brightness(1.08); }
    .scht-act-plan     { background: #e37209 !important; border-color: #c25e05 !important; color: #ffffff !important; }
    .scht-act-merge    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }
    .scht-act-view     { background: #1d4ed8 !important; border-color: #1e40af !important; color: #ffffff !important; }
    .scht-act-edit     { background: #475569 !important; border-color: #334155 !important; color: #ffffff !important; }
    .scht-act-dispatch { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
    .scht-des-pill {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 7px; border-radius: 5px; font-size: 10.5px; font-weight: 700;
        background: rgba(2, 132, 199, 0.13); color: #0284c7 !important;
        border: 1px solid rgba(2, 132, 199, 0.35); cursor: pointer; text-decoration: none !important;
    }
    .scht-des-pill:hover { background: #0284c7; color: #ffffff !important; }
</style>

<!-- KPI Summary Strip -->
<div class="scht-kpis">
    <div class="scht-kpi cyan">
        <div class="scht-kpi-lbl">Total Order Qty</div>
        <div class="scht-kpi-val"><?php echo number_format($kpi_order_kg, 1); ?> <small>Kg</small></div>
        <div class="scht-kpi-sub"><?php echo $kpi_orders; ?> Order Lines &bull; <?php echo count($customer_summary); ?> Customers</div>
    </div>
    <div class="scht-kpi">
        <div class="scht-kpi-lbl">Pending Balance</div>
        <div class="scht-kpi-val" style="color:var(--erp-accent-text);"><?php echo number_format($kpi_pending_kg, 1); ?> <small>Kg</small></div>
        <div class="scht-kpi-sub">Dispatched: <b style="color:var(--erp-green);"><?php echo number_format($kpi_sent_kg, 1); ?> Kg</b></div>
    </div>
    <div class="scht-kpi red">
        <div class="scht-kpi-lbl">Plan Status (Lines)</div>
        <div class="scht-kpi-val" style="font-size:16px;">
            <span style="color:var(--erp-green);"><?php echo $kpi_planned_lines; ?> Planned</span> /
            <span style="color:var(--erp-red);"><?php echo $kpi_unplanned_lines; ?> Unplanned</span>
        </div>
        <div class="scht-kpi-sub">Unplanned Qty: <b><?php echo number_format($kpi_unplanned_kg, 1); ?> Kg</b> &bull; <?php echo $kpi_urgent; ?> Urgent</div>
    </div>
    <div class="scht-kpi green">
        <div class="scht-kpi-lbl">FG Stock Ready</div>
        <div class="scht-kpi-val" style="color:var(--erp-green);"><?php echo number_format($kpi_ready_kg, 1); ?> <small>Kg</small></div>
        <div class="scht-kpi-sub">Allocated to pending orders</div>
    </div>
    <div class="scht-kpi amber">
        <div class="scht-kpi-lbl">Total Order Value</div>
        <div class="scht-kpi-val">₹<?php echo number_format($kpi_total_amt, 0); ?></div>
        <div class="scht-kpi-sub"><?php echo count($prod_grade_summary); ?> Product+Grade combos</div>
    </div>
</div>

<!-- Multi-Report View Switcher -->
<div class="scht-tabs">
    <button type="button" class="scht-tab-btn active" id="scht_tab_prodgrade" onclick="switchSchReportTab('prodgrade')">
        1. Product &amp; Grade-Wise Summary (<?php echo count($prod_grade_summary); ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_customer" onclick="switchSchReportTab('customer')">
        2. Customer-Wise Summary (<?php echo count($customer_summary); ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_orders" onclick="switchSchReportTab('orders')">
        3. All Order Lines Detail (<?php echo $kpi_orders; ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_grade" onclick="switchSchReportTab('grade')">
        4. Grade &amp; Priority Analysis (<?php echo count($grade_summary); ?>)
    </button>
</div>

<!-- ================================================================== -->
<!-- TAB 1: PRODUCT & GRADE-WISE CONSOLIDATED ORDER REPORT              -->
<!-- ================================================================== -->
<div id="scht_pane_prodgrade" class="scht-pane">
    <div class="table-responsive">
        <table class="scht-tbl" id="printed_table_prodgrade">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Rope / Strand Product (FG)</th>
                    <th class="text-center">Grade</th>
                    <th>Customers &amp; Orders</th>
                    <th class="text-right">Total Order (Kg)</th>
                    <th class="text-right">Dispatched (Kg)</th>
                    <th class="text-right">Pending (Kg)</th>
                    <th class="text-right">Ready FG Stock</th>
                    <th class="text-right">Already Planned</th>
                    <th class="text-right">Net Shortage</th>
                    <th class="text-right">Order Value (₹)</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($prod_grade_summary)) { ?>
                    <tr><td colspan="12" class="text-center" style="padding:24px; color:var(--erp-text-muted);">No orders found for selected filters.</td></tr>
                <?php } else {
                    $i = 1;
                    $pg_t_ord = 0; $pg_t_snd = 0; $pg_t_rem = 0; $pg_t_fg = 0; $pg_t_pl = 0; $pg_t_sh = 0; $pg_t_amt = 0;
                    foreach ($prod_grade_summary as $pg) {
                        $pg_t_ord += $pg['order_qty'];
                        $pg_t_snd += $pg['send_qty'];
                        $pg_t_rem += $pg['rem_qty'];
                        $pg_t_fg  += $pg['fg_stock'];
                        $pg_t_pl  += $pg['plan_rem'];
                        $pg_t_sh  += $pg['net_shortage'];
                        $pg_t_amt += $pg['amt'];
                ?>
                    <tr>
                        <td class="text-center" style="color:var(--erp-text-muted);"><?php echo $i; ?></td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($pg['pname']); ?></div>
                            <?php
                            $pg_des = isset($design_by_key[$pg['product_id'] . '_' . $pg['grade_id']])
                                ? $design_by_key[$pg['product_id'] . '_' . $pg['grade_id']]
                                : (isset($design_by_prod[$pg['product_id']]) ? $design_by_prod[$pg['product_id']] : null);
                            if (!empty($pg_des)) { ?>
                                <div style="margin-top:3px;">
                                    <button type="button" class="scht-des-pill"
                                            onclick="openProductDesignModal(<?php echo intval($pg_des['id']); ?>, '<?php echo htmlspecialchars(addslashes($pg_des['design_code'] . ' • ' . $pg['pname'])); ?>')">
                                        🌳 <?php echo htmlspecialchars($pg_des['design_code']); ?> (Stage <?php echo intval($pg_des['stage_no']); ?> • <?php echo intval($pg_des['total_wires']); ?>w • <?php echo number_format((float)$pg_des['calc_wt_per_mtr_gm'], 2); ?> g/m)
                                    </button>
                                </div>
                            <?php } ?>
                            <?php if (!empty($pg['earliest_due'])) { ?>
                                <div style="font-size:10.5px; color:var(--erp-text-muted);">Earliest Due: <b><?php echo date('d M Y', strtotime($pg['earliest_due'])); ?></b> &bull; Top: <b><?php echo htmlspecialchars($pg['top_prio']); ?></b></div>
                            <?php } ?>
                        </td>
                        <td class="text-center">
                            <span class="<?php echo ($pg['mat_tag'] === 'SS') ? 'scht-mat-ss' : 'scht-mat-gi'; ?>">
                                <?php echo htmlspecialchars($pg['grade_name'] . ' (' . $pg['mat_tag'] . ')'); ?>
                            </span>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-accent-text); font-size:11.5px;">
                                <?php echo count($pg['customers']); ?> Customer(s) &bull; <?php echo intval($pg['order_lines']); ?> Line(s)
                            </div>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars(implode(', ', $pg['customers'])); ?></div>
                        </td>
                        <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo number_format($pg['order_qty'], 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:600;"><?php echo number_format($pg['send_qty'], 2); ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($pg['rem_qty'] > 0) ? 'var(--erp-accent-text)' : 'var(--erp-green)'; ?>;">
                            <?php echo number_format($pg['rem_qty'], 2); ?>
                        </td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:700;"><?php echo number_format($pg['fg_stock'], 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan); font-weight:700;">
                            <?php echo number_format($pg['plan_rem'], 2); ?>
                            <?php if (!empty($pg['plan_codes'])) { ?>
                                <div style="font-size:10px; color:var(--erp-text-muted); font-weight:500;"><?php echo htmlspecialchars(implode(', ', $pg['plan_codes'])); ?></div>
                            <?php } ?>
                        </td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($pg['net_shortage'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                            <?php echo ($pg['net_shortage'] > 0) ? (number_format($pg['net_shortage'], 2) . ' Kg') : 'Covered ✓'; ?>
                        </td>
                        <td class="text-right" style="font-weight:600;">₹<?php echo number_format($pg['amt'], 0); ?></td>
                        <td class="text-center">
                            <?php if ($pg['net_shortage'] <= 0 && !empty($pg['plan_codes'])) { ?>
                                <span class="scht-st scht-st-ready">✓ Planned</span>
                            <?php } else { ?>
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
                                   class="scht-act-btn <?php echo !empty($pg['plan_codes']) ? 'scht-act-merge' : 'scht-act-plan'; ?>">
                                    <?php echo !empty($pg['plan_codes']) ? '+ Add to Open Plan' : '+ Plan'; ?>
                                </a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php $i++; } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right" style="color:var(--erp-accent-text) !important;">GRAND TOTAL:</td>
                        <td class="text-right"><?php echo number_format($pg_t_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo number_format($pg_t_snd, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-accent-text) !important;"><?php echo number_format($pg_t_rem, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo number_format($pg_t_fg, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan) !important;"><?php echo number_format($pg_t_pl, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-red) !important;"><?php echo number_format($pg_t_sh, 2); ?> Kg</td>
                        <td class="text-right">₹<?php echo number_format($pg_t_amt, 0); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
                <?php } ?>
        </table>
    </div>
</div>

<!-- ================================================================== -->
<!-- TAB 2: CUSTOMER-WISE CONSOLIDATED ORDER REPORT                     -->
<!-- ================================================================== -->
<div id="scht_pane_customer" class="scht-pane" style="display:none;">
    <div class="table-responsive">
        <table class="scht-tbl" id="printed_table_customer">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Customer Name</th>
                    <th class="text-center">POs / Items</th>
                    <th class="text-center">Urgent</th>
                    <th class="text-right">Order Qty (Kg)</th>
                    <th class="text-right">Dispatched (Kg)</th>
                    <th class="text-right">Pending (Kg)</th>
                    <th class="text-center">Fulfillment</th>
                    <th class="text-right">Total Value (₹)</th>
                    <th class="text-right">Pending Value (₹)</th>
                    <th>Earliest Due</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customer_summary)) { ?>
                    <tr><td colspan="12" class="text-center" style="padding:24px; color:var(--erp-text-muted);">No customer orders found.</td></tr>
                <?php } else {
                    $i = 1;
                    $cs_ord = 0; $cs_snd = 0; $cs_rem = 0; $cs_amt = 0; $cs_pamt = 0;
                    foreach ($customer_summary as $cs) {
                        $cs_ord += $cs['order_qty'];
                        $cs_snd += $cs['send_qty'];
                        $cs_rem += $cs['rem_qty'];
                        $cs_amt += $cs['amt'];
                        $cs_pamt += $cs['pend_amt'];
                        $pct = ($cs['order_qty'] > 0) ? min(100, round(($cs['send_qty'] / $cs['order_qty']) * 100)) : 0;
                ?>
                    <tr>
                        <td class="text-center" style="color:var(--erp-text-muted);"><?php echo $i; ?></td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($cs['cname']); ?></div>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);">
                                <?php echo htmlspecialchars(trim($cs['area'] . ($cs['phone'] ? ' • ' . $cs['phone'] : ''))); ?>
                            </div>
                        </td>
                        <td class="text-center">
                            <b><?php echo count($cs['po_set']); ?> PO</b>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo intval($cs['item_cnt']); ?> line(s)</div>
                        </td>
                        <td class="text-center">
                            <?php if ($cs['urgent_cnt'] > 0) { ?>
                                <span class="scht-st scht-st-unplanned"><?php echo intval($cs['urgent_cnt']); ?> Urgent</span>
                            <?php } else { ?>
                                <span style="color:var(--erp-text-muted);">-</span>
                            <?php } ?>
                        </td>
                        <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo number_format($cs['order_qty'], 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:600;"><?php echo number_format($cs['send_qty'], 2); ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($cs['rem_qty'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                            <?php echo number_format($cs['rem_qty'], 2); ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <div class="scht-bar-bg"><div class="scht-bar-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                            <span style="font-size:11px; font-weight:700; margin-left:4px;"><?php echo $pct; ?>%</span>
                        </td>
                        <td class="text-right" style="font-weight:600;">₹<?php echo number_format($cs['amt'], 0); ?></td>
                        <td class="text-right" style="font-weight:700; color:var(--erp-accent-text);">₹<?php echo number_format($cs['pend_amt'], 0); ?></td>
                        <td style="white-space:nowrap;">
                            <?php echo !empty($cs['earliest_due']) ? date('d M Y', strtotime($cs['earliest_due'])) : '-'; ?>
                        </td>
                        <td class="text-center">
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>"
                               class="scht-act-btn scht-act-dispatch">
                                Dispatch
                            </a>
                        </td>
                    </tr>
                <?php $i++; } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right" style="color:var(--erp-accent-text) !important;">GRAND TOTAL:</td>
                        <td class="text-right"><?php echo number_format($cs_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo number_format($cs_snd, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-red) !important;"><?php echo number_format($cs_rem, 2); ?></td>
                        <td></td>
                        <td class="text-right">₹<?php echo number_format($cs_amt, 0); ?></td>
                        <td class="text-right" style="color:var(--erp-accent-text) !important;">₹<?php echo number_format($cs_pamt, 0); ?></td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                <?php } ?>
        </table>
    </div>
</div>

<!-- ================================================================== -->
<!-- TAB 3: DETAILED ORDER LINES (URGENT -> DUE DATE -> FIFO)           -->
<!-- ================================================================== -->
<div id="scht_pane_orders" class="scht-pane" style="display:none;">
    <div class="table-responsive">
        <table class="scht-tbl" id="printed_table_orders">
            <thead>
                <tr>
                    <th class="text-center">#</th>
                    <th>Priority (1-Click)</th>
                    <th>Customer &amp; PO (FIFO)</th>
                    <th>Rope / Strand Product &amp; Grade</th>
                    <th>Delivery Due</th>
                    <th class="text-right">Order / Sent / Pending (Kg)</th>
                    <th>Production Plan Link</th>
                    <th>FG Ready Allocation</th>
                    <th class="text-center">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)) { ?>
                    <tr>
                        <td colspan="9" class="text-center" style="padding:26px; color:var(--erp-text-muted);">
                            No customer orders yet. Click <b>+ New Customer Order</b> to add your first Wire Rope / Strand order.
                        </td>
                    </tr>
                <?php } else {
                    $i = 1;
                    foreach ($rows as $r) {
                        $did = intval($r['details_id']);
                        $ord = floatval($r['order_qty']);
                        $sent = floatval($r['send_qty']);
                        $pend = max(0, round($ord - $sent, 2));
                        $qinfo = isset($queue_by_det[$did]) ? $queue_by_det[$did] : array();
                        $fstat = isset($qinfo['flow_status']) ? $qinfo['flow_status'] : ($pend <= 0 ? 'Dispatched' : 'Unplanned');
                        $ready_alloc = isset($qinfo['fg_alloc_ready_kg']) ? floatval($qinfo['fg_alloc_ready_kg']) : 0.0;
                        $lplans = isset($qinfo['explicit_plans']) ? $qinfo['explicit_plans'] : array();
                        $open_pool = isset($qinfo['open_pool_plans']) ? $qinfo['open_pool_plans'] : array();
                        $is_exp_planned = !empty($qinfo['is_explicitly_linked']);
                        $is_full_planned = !empty($qinfo['is_fully_planned']);
                        $exp_alloc_qty = isset($qinfo['explicit_planned_qty']) ? floatval($qinfo['explicit_planned_qty']) : 0.0;
                        $row_des = isset($qinfo['design_info']) ? $qinfo['design_info'] : (isset($design_by_prod[intval($r['product_id'])]) ? $design_by_prod[intval($r['product_id'])] : null);
                        $prio = !empty($r['priority']) ? $r['priority'] : 'Normal';

                        $st_cls = 'scht-st-unplanned';
                        if ($fstat === 'Dispatched') $st_cls = 'scht-st-done';
                        elseif ($fstat === 'FG Ready') $st_cls = 'scht-st-ready';
                        elseif ($fstat === 'In Production') $st_cls = 'scht-st-running';
                        elseif ($fstat === 'Planned') $st_cls = 'scht-st-planned';
                        elseif ($fstat === 'Partial Planned') $st_cls = 'scht-st-running';

                        $due_str = !empty($r['to_date']) ? date('d M Y', strtotime($r['to_date'])) : '-';
                        $is_over = ($pend > 0 && !empty($r['to_date']) && $r['to_date'] < $today_ymd);
                ?>
                    <tr>
                        <td class="text-center" style="color:var(--erp-text-muted);"><?php echo $i; ?></td>
                        <td>
                            <select class="form-control scht-prio-sel scht-prio-<?php echo htmlspecialchars($prio); ?>"
                                    onchange="quickChangeOrderPriority(<?php echo $did; ?>, this.value);">
                                <?php foreach (array('Urgent', 'High', 'Normal', 'Low') as $pv) { ?>
                                    <option value="<?php echo $pv; ?>" <?php if ($prio === $pv) echo 'selected'; ?>><?php echo $pv; ?></option>
                                <?php } ?>
                            </select>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['cname']); ?></div>
                            <div style="font-size:11px; color:var(--erp-text-muted);">
                                PO: <b style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($r['customer_po']); ?></b>
                                &bull; <?php echo !empty($r['customer_po_date']) ? date('d M', strtotime($r['customer_po_date'])) : '-'; ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['pname']); ?></div>
                            <div style="font-size:11px; color:var(--erp-cyan); font-weight:600;">
                                Grade: <?php echo htmlspecialchars($r['grade_name'] ?: '-'); ?>
                                <span style="color:var(--erp-text-muted); font-weight:400;"> &bull; <?php echo htmlspecialchars($r['packing_type']); ?></span>
                            </div>
                            <?php if (!empty($row_des)) { ?>
                                <div style="margin-top:3px;">
                                    <button type="button" class="scht-des-pill"
                                            onclick="openProductDesignModal(<?php echo intval($row_des['id']); ?>, '<?php echo htmlspecialchars(addslashes($row_des['design_code'] . ' • ' . $r['pname'])); ?>')">
                                        🌳 <?php echo htmlspecialchars($row_des['design_code']); ?> (Stage <?php echo intval($row_des['stage_no']); ?> • <?php echo intval($row_des['total_wires']); ?>w)
                                    </button>
                                </div>
                            <?php } ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <span style="font-weight:700; color:<?php echo $is_over ? 'var(--erp-red)' : 'var(--erp-text-strong)'; ?>;">
                                <?php echo $due_str; ?>
                            </span>
                            <?php if ($is_over) { ?><div style="font-size:10px; color:var(--erp-red); font-weight:700;">OVERDUE</div><?php } ?>
                        </td>
                        <td class="text-right" style="white-space:nowrap;">
                            <b><?php echo number_format($ord, 1); ?></b> /
                            <span style="color:var(--erp-green);"><?php echo number_format($sent, 1); ?></span> /
                            <b style="color:<?php echo ($pend > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo number_format($pend, 1); ?></b>
                        </td>
                        <td>
                            <?php if ($is_exp_planned) { ?>
                                <span class="scht-st <?php echo $st_cls; ?>">✓ <?php echo htmlspecialchars($fstat); ?></span>
                                <?php
                                $pcodes = array();
                                foreach ($lplans as $lp) {
                                    $pcodes[] = ($lp['plan_code'] ?: ('P' . $lp['plan_id'])) . ' [' . $lp['status'] . '] (' . round(floatval($lp['produced_qty']), 0) . '/' . round(floatval($lp['target_qty']), 0) . ' Kg)';
                                }
                                ?>
                                <div style="font-size:10.5px; color:var(--erp-cyan); font-weight:700; margin-top:3px;"><?php echo htmlspecialchars(implode(', ', $pcodes)); ?></div>
                                <div style="font-size:10px; color:var(--erp-text-muted);">Order Allocated: <b><?php echo number_format($exp_alloc_qty, 1); ?> Kg</b></div>
                            <?php } else { ?>
                                <span class="scht-st <?php echo $st_cls; ?>"><?php echo htmlspecialchars($fstat); ?></span>
                                <?php if ($pend > 0 && !empty($open_pool)) {
                                    $op0 = $open_pool[0];
                                ?>
                                    <div style="font-size:10.5px; color:var(--erp-amber); font-weight:700; margin-top:3px;">
                                        Open Plan: <?php echo htmlspecialchars($op0['plan_code']); ?> [<?php echo htmlspecialchars($op0['status']); ?>] — Merge ready
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </td>
                        <td>
                            <?php if ($pend <= 0) { ?>
                                <span style="color:var(--erp-green); font-weight:700;">Done</span>
                            <?php } elseif ($ready_alloc >= $pend) { ?>
                                <span style="color:var(--erp-green); font-weight:700;">Ready: <?php echo number_format($ready_alloc, 1); ?> Kg</span>
                            <?php } elseif ($ready_alloc > 0) { ?>
                                <span style="color:var(--erp-amber); font-weight:700;">Partial: <?php echo number_format($ready_alloc, 1); ?> Kg</span>
                            <?php } else { ?>
                                <span style="color:var(--erp-text-muted);">Waiting Prod.</span>
                            <?php } ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule/' . intval($r['schedule_id']); ?>"
                               class="scht-act-btn scht-act-edit">✏ Edit</a>
                            <?php if ($pend > 0 && !$is_full_planned) { ?>
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
                                   class="scht-act-btn <?php echo !empty($open_pool) ? 'scht-act-merge' : 'scht-act-plan'; ?>">
                                    <?php echo !empty($open_pool) ? '+ Add to Plan' : '+ Plan'; ?>
                                </a>
                            <?php } elseif ($is_full_planned && $pend > 0) { ?>
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
                                   class="scht-act-btn scht-act-view">👁 View Plan</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php $i++; } } ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ================================================================== -->
<!-- TAB 4: GRADE-WISE & PRIORITY-WISE ANALYSIS                         -->
<!-- ================================================================== -->
<div id="scht_pane_grade" class="scht-pane" style="display:none;">
    <div class="row">
        <div class="col-md-7 mb-3">
            <h6 style="font-weight:700; color:var(--erp-accent-text); margin-bottom:8px;">Grade-Wise Order Breakdown (SS &amp; GI)</h6>
            <div class="table-responsive">
                <table class="scht-tbl" id="printed_table_grade">
                    <thead>
                        <tr>
                            <th>Grade</th>
                            <th class="text-center">Material</th>
                            <th class="text-center">Order Lines</th>
                            <th class="text-right">Order (Kg)</th>
                            <th class="text-right">Dispatched (Kg)</th>
                            <th class="text-right">Pending (Kg)</th>
                            <th class="text-right">Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($grade_summary)) { ?>
                            <tr><td colspan="7" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No grade data.</td></tr>
                        <?php } else {
                            $g_ord = 0; $g_snd = 0; $g_rem = 0; $g_amt = 0;
                            foreach ($grade_summary as $gs) {
                                $g_ord += $gs['order_qty']; $g_snd += $gs['send_qty']; $g_rem += $gs['rem_qty']; $g_amt += $gs['amt'];
                        ?>
                            <tr>
                                <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($gs['grade_name']); ?></td>
                                <td class="text-center"><span class="<?php echo ($gs['mat_tag'] === 'SS') ? 'scht-mat-ss' : 'scht-mat-gi'; ?>"><?php echo $gs['mat_tag']; ?></span></td>
                                <td class="text-center"><?php echo intval($gs['items']); ?></td>
                                <td class="text-right" style="font-weight:700;"><?php echo number_format($gs['order_qty'], 2); ?></td>
                                <td class="text-right" style="color:var(--erp-green);"><?php echo number_format($gs['send_qty'], 2); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format($gs['rem_qty'], 2); ?></td>
                                <td class="text-right">₹<?php echo number_format($gs['amt'], 0); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right">TOTAL:</td>
                                <td class="text-right"><?php echo number_format($g_ord, 2); ?></td>
                                <td class="text-right" style="color:var(--erp-green) !important;"><?php echo number_format($g_snd, 2); ?></td>
                                <td class="text-right" style="color:var(--erp-accent-text) !important;"><?php echo number_format($g_rem, 2); ?></td>
                                <td class="text-right">₹<?php echo number_format($g_amt, 0); ?></td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                </table>
            </div>
        </div>
        <div class="col-md-5 mb-3">
            <h6 style="font-weight:700; color:var(--erp-accent-text); margin-bottom:8px;">Priority-Wise Order Breakdown</h6>
            <div class="table-responsive">
                <table class="scht-tbl">
                    <thead>
                        <tr>
                            <th>Priority</th>
                            <th class="text-center">Lines</th>
                            <th class="text-right">Order (Kg)</th>
                            <th class="text-right">Pending (Kg)</th>
                            <th class="text-right">Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($priority_summary as $pname_k => $ps_v) {
                            $pcol = ($pname_k === 'Urgent') ? 'var(--erp-red)' : (($pname_k === 'High') ? 'var(--erp-amber)' : 'var(--erp-text-strong)');
                        ?>
                            <tr>
                                <td style="font-weight:800; color:<?php echo $pcol; ?>;"><?php echo $pname_k; ?></td>
                                <td class="text-center"><?php echo intval($ps_v['cnt']); ?></td>
                                <td class="text-right"><?php echo number_format($ps_v['order_qty'], 2); ?></td>
                                <td class="text-right" style="font-weight:700; color:<?php echo $pcol; ?>;"><?php echo number_format($ps_v['rem_qty'], 2); ?></td>
                                <td class="text-right">₹<?php echo number_format($ps_v['amt'], 0); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    window.activeSchReportTab = window.activeSchReportTab || 'prodgrade';
    function switchSchReportTab(tab) {
        window.activeSchReportTab = tab;
        $('.scht-pane').hide();
        $('.scht-tab-btn').removeClass('active');
        $('#scht_pane_' + tab).show();
        $('#scht_tab_' + tab).addClass('active');
    }
    $(document).ready(function() {
        switchSchReportTab(window.activeSchReportTab || 'prodgrade');
    });
</script>
