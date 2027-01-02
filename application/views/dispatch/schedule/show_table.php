<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$fg_cost_map = (isset($fg_cost_map) && is_array($fg_cost_map)) ? $fg_cost_map : array();
if (empty($fg_cost_map)) {
    $CI_sch =& get_instance();
    $CI_sch->load->model('Salesmodel');
    $fg_cost_map = $CI_sch->Salesmodel->get_fg_margin_guard_map(intval($CI_sch->session->userdata('company_id')) ?: 1);
}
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
$gap_po_blank_set = array();
$gap_low_margin_cnt = 0;
$gap_loss_rate_cnt = 0;
$gap_rate_blank_cnt = 0;

$prod_grade_summary = array();
$customer_summary = array();
$customer_po_tree = array(); // Customer -> PO-wise grouping (for multiple POs per customer)
$po_flat_summary  = array(); // All POs flat for PO-wise supply % chart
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

    $raw_po_chk = trim((string)($r['customer_po'] ?? ''));
    if ($raw_po_chk === '' || preg_match('/^SO-\d{8}/i', $raw_po_chk)) {
        $gap_po_blank_set[intval($r['schedule_id'])] = true;
    }
    $r_rate_v = floatval($r['rate'] ?? 0);
    $r_mfg_v  = isset($fg_cost_map[$pid]['mfg_cost_kg']) ? floatval($fg_cost_map[$pid]['mfg_cost_kg']) : 0.0;
    if ($r_rate_v <= 0) {
        $gap_rate_blank_cnt++;
    } elseif ($r_mfg_v > 0) {
        if ($r_rate_v < $r_mfg_v) $gap_loss_rate_cnt++;
        elseif ((($r_rate_v - $r_mfg_v) / $r_rate_v) * 100.0 < 10.0) $gap_low_margin_cnt++;
    }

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

    // 5. Customer -> PO-Wise Tree (handles 2-3+ separate POs per customer cleanly)
    $po_no_lbl = trim((string)($r['customer_po'] ?? ''));
    $sch_id_v  = intval($r['schedule_id']);
    $po_uid    = $cid . '::' . ($po_no_lbl !== '' ? $po_no_lbl : ('SCH-' . $sch_id_v));
    if (!isset($customer_po_tree[$cid])) {
        $customer_po_tree[$cid] = array(
            'customer_id' => $cid,
            'cname'       => !empty($r['cname']) ? $r['cname'] : ('Customer #' . $cid),
            'phone'       => isset($r['telphone']) ? $r['telphone'] : '',
            'area'        => isset($r['area_location']) ? $r['area_location'] : '',
            'order_qty'   => 0.0,
            'send_qty'    => 0.0,
            'rem_qty'     => 0.0,
            'amt'         => 0.0,
            'pos'         => array(),
        );
    }
    $customer_po_tree[$cid]['order_qty'] += $ord;
    $customer_po_tree[$cid]['send_qty']  += $sent;
    $customer_po_tree[$cid]['rem_qty']   += $pend;
    $customer_po_tree[$cid]['amt']       += $amt;

    if (!isset($customer_po_tree[$cid]['pos'][$po_uid])) {
        $customer_po_tree[$cid]['pos'][$po_uid] = array(
            'schedule_id'      => $sch_id_v,
            'raw_po_no'        => $po_no_lbl,
            'po_no'            => $po_no_lbl !== '' ? $po_no_lbl : ('SCH-' . $sch_id_v),
            'po_date'          => !empty($r['customer_po_date']) ? $r['customer_po_date'] : '',
            'earliest_due'     => !empty($r['to_date']) ? $r['to_date'] : '',
            'cname'            => $customer_po_tree[$cid]['cname'],
            'order_qty'        => 0.0,
            'send_qty'         => 0.0,
            'rem_qty'          => 0.0,
            'amt'              => 0.0,
            'items'            => array(),
        );
    }
    $customer_po_tree[$cid]['pos'][$po_uid]['order_qty'] += $ord;
    $customer_po_tree[$cid]['pos'][$po_uid]['send_qty']  += $sent;
    $customer_po_tree[$cid]['pos'][$po_uid]['rem_qty']   += $pend;
    $customer_po_tree[$cid]['pos'][$po_uid]['amt']       += $amt;
    if ($pend > 0 && !empty($r['to_date']) && (empty($customer_po_tree[$cid]['pos'][$po_uid]['earliest_due']) || $r['to_date'] < $customer_po_tree[$cid]['pos'][$po_uid]['earliest_due'])) {
        $customer_po_tree[$cid]['pos'][$po_uid]['earliest_due'] = $r['to_date'];
    }
    $customer_po_tree[$cid]['pos'][$po_uid]['items'][] = $r;
}

// Build flat PO list for chart & overall KPI %
$overall_supply_pct = ($kpi_order_kg > 0) ? min(100, round(($kpi_sent_kg / $kpi_order_kg) * 100, 1)) : 0.0;
foreach ($customer_po_tree as $cnode) {
    foreach ($cnode['pos'] as $pnode) {
        $p_pct = ($pnode['order_qty'] > 0) ? min(100, round(($pnode['send_qty'] / $pnode['order_qty']) * 100, 1)) : 0.0;
        $po_flat_summary[] = array(
            'label'     => mb_strimwidth($pnode['cname'], 0, 14, '..') . ' • ' . $pnode['po_no'],
            'po_no'     => $pnode['po_no'],
            'cname'     => $pnode['cname'],
            'order_qty' => round($pnode['order_qty'], 2),
            'send_qty'  => round($pnode['send_qty'], 2),
            'rem_qty'   => round($pnode['rem_qty'], 2),
            'pct'       => $p_pct,
        );
    }
}
$total_po_count = count($po_flat_summary);
uasort($customer_po_tree, function($a, $b) {
    if ($a['rem_qty'] != $b['rem_qty']) return ($b['rem_qty'] > $a['rem_qty']) ? 1 : -1;
    return strcmp($a['cname'], $b['cname']);
});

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
        display: inline-block; padding: 0; font-size: 10.5px; font-weight: 600;
        background: transparent !important; color: var(--erp-text-strong) !important;
        border: none !important; cursor: pointer; text-decoration: underline dotted !important;
    }
    .scht-des-pill:hover { color: var(--erp-accent-text) !important; text-decoration: underline !important; }
    .scht-des-miss { font-size: 10.5px; font-weight: 700; color: var(--erp-red); }
    .scht-click-link {
        cursor: pointer; text-decoration: none;
        border-bottom: 1px dotted currentColor;
        transition: color 0.15s;
    }
    .scht-click-link:hover { color: var(--erp-accent-text) !important; }

    /* Charts & PO-Wise Order Cards */
    .scht-charts-grid {
        display: grid; grid-template-columns: 340px 1fr; gap: 12px; margin-bottom: 14px;
    }
    @media (max-width: 960px) { .scht-charts-grid { grid-template-columns: 1fr; } }
    .scht-chart-card {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-radius: 9px; padding: 12px 14px;
    }
    .scht-chart-head {
        display: flex; justify-content: space-between; align-items: center; gap: 8px;
        margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid var(--erp-border);
    }
    .scht-chart-title { font-size: 12px; font-weight: 800; color: var(--erp-text-strong); text-transform: uppercase; letter-spacing: 0.3px; }
    .scht-cust-group {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong);
        border-radius: 10px; margin-bottom: 14px; overflow: hidden;
    }
    .scht-cust-hdr {
        background: var(--erp-thead-bg); padding: 10px 14px;
        border-bottom: 2px solid #e37209;
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
    }
    .scht-po-card {
        margin: 10px 12px; border: 1px solid var(--erp-border-strong);
        border-radius: 8px; overflow: hidden; background: var(--erp-surface-2);
    }
    .scht-po-hdr {
        padding: 9px 12px; background: var(--erp-surface-raised);
        border-bottom: 1px solid var(--erp-border);
        display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
    }
    .scht-pct-pill {
        display: inline-block; padding: 2px 8px; border-radius: 999px;
        font-size: 11px; font-weight: 800; white-space: nowrap;
    }
    .scht-pct-high { background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45); }
    .scht-pct-mid  { background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.45); }
    .scht-pct-low  { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.45); }
    .scht-warn-badge {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 800;
        line-height: 1.3; white-space: nowrap;
    }
    .scht-warn-red {
        background: rgba(239, 68, 68, 0.15); color: var(--erp-red, #dc2626);
        border: 1px solid rgba(239, 68, 68, 0.48);
    }
    .scht-warn-amber {
        background: rgba(245, 158, 11, 0.16); color: var(--erp-amber, #d97706);
        border: 1px solid rgba(245, 158, 11, 0.50);
    }
    .scht-warn-green {
        background: rgba(34, 197, 94, 0.14); color: var(--erp-green, #16a34a);
        border: 1px solid rgba(34, 197, 94, 0.42);
    }
    .scht-gap-banner {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 9px 14px; margin-bottom: 12px; border-radius: 9px;
        background: rgba(245, 158, 11, 0.11); border: 1px solid rgba(245, 158, 11, 0.42);
        border-left: 4px solid #e37209; font-size: 12px; color: var(--erp-text-strong);
    }
</style>

<!-- KPI Summary Strip -->
<div class="scht-kpis">
    <div class="scht-kpi cyan">
        <div class="scht-kpi-lbl">Total Order Qty</div>
        <div class="scht-kpi-val"><?php echo ind_num($kpi_order_kg, 1); ?> <small>Kg</small></div>
        <div class="scht-kpi-sub"><?php echo $total_po_count; ?> POs &bull; <?php echo $kpi_orders; ?> Lines &bull; <?php echo count($customer_summary); ?> Customers</div>
    </div>
    <div class="scht-kpi green">
        <div class="scht-kpi-lbl">Total Supplied (%)</div>
        <div class="scht-kpi-val" style="color:var(--erp-green);"><?php echo $overall_supply_pct; ?>% <small style="font-size:12px; color:var(--erp-text-muted);">(<?php echo ind_num($kpi_sent_kg, 1); ?> Kg)</small></div>
        <div style="margin-top:5px;">
            <div style="width:100%; height:7px; background:var(--erp-surface-3); border-radius:999px; overflow:hidden;">
                <div style="width:<?php echo $overall_supply_pct; ?>%; height:100%; background:linear-gradient(90deg, #e37209, #22c55e); border-radius:999px;"></div>
            </div>
        </div>
    </div>
    <div class="scht-kpi">
        <div class="scht-kpi-lbl">Pending Balance</div>
        <div class="scht-kpi-val" style="color:var(--erp-accent-text);"><?php echo ind_num($kpi_pending_kg, 1); ?> <small>Kg</small></div>
        <div class="scht-kpi-sub">Remaining: <b><?php echo round(max(0, 100 - $overall_supply_pct), 1); ?>%</b> &bull; <?php echo $kpi_urgent; ?> Urgent</div>
    </div>
    <div class="scht-kpi red">
        <div class="scht-kpi-lbl">Plan Status (Lines)</div>
        <div class="scht-kpi-val" style="font-size:16px;">
            <span style="color:var(--erp-green);"><?php echo $kpi_planned_lines; ?> Planned</span> /
            <span style="color:var(--erp-red);"><?php echo $kpi_unplanned_lines; ?> Unplanned</span>
        </div>
        <div class="scht-kpi-sub">FG Ready: <b style="color:var(--erp-green);"><?php echo ind_num($kpi_ready_kg, 1); ?> Kg</b></div>
    </div>
    <div class="scht-kpi amber">
        <div class="scht-kpi-lbl">Total Order Value</div>
        <div class="scht-kpi-val">₹<?php echo ind_num($kpi_total_amt, 0); ?></div>
        <div class="scht-kpi-sub"><?php echo count($prod_grade_summary); ?> Product+Grade combos</div>
    </div>
</div>

<?php $gap_po_blank_cnt = count($gap_po_blank_set); if ($gap_po_blank_cnt > 0 || $gap_loss_rate_cnt > 0 || $gap_low_margin_cnt > 0 || $gap_rate_blank_cnt > 0) { ?>
<div class="scht-gap-banner">
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
        <strong>⚠ Order Book Completeness &amp; Margin Guard Alert:</strong>
        <?php if ($gap_po_blank_cnt > 0) { ?><span class="scht-warn-badge scht-warn-red">⚠ PO No Blank / Pending: <?php echo $gap_po_blank_cnt; ?> Order(s)</span><?php } ?>
        <?php if ($gap_loss_rate_cnt > 0) { ?><span class="scht-warn-badge scht-warn-red">⚠ Below Mfg Cost (LOSS): <?php echo $gap_loss_rate_cnt; ?> Line(s)</span><?php } ?>
        <?php if ($gap_low_margin_cnt > 0) { ?><span class="scht-warn-badge scht-warn-amber">⚠ Low Margin (&lt;10%): <?php echo $gap_low_margin_cnt; ?> Line(s)</span><?php } ?>
        <?php if ($gap_rate_blank_cnt > 0) { ?><span class="scht-warn-badge scht-warn-red">⚠ Rate Blank (₹0): <?php echo $gap_rate_blank_cnt; ?> Line(s)</span><?php } ?>
    </div>
    <span style="font-size:11px; color:var(--erp-text-muted);">Click <b>✏ Edit PO</b> on flagged orders to update Customer PO No. or review commercial rate.</span>
</div>
<?php } ?>

<!-- Visual Supply Analytics Charts (Total PO % Donut + PO-Wise Supply Bar Chart) -->
<?php if (!empty($rows)) { ?>
<div class="scht-charts-grid">
    <div class="scht-chart-card">
        <div class="scht-chart-head">
            <span class="scht-chart-title">🎯 Total PO Supply Completion</span>
            <span class="scht-pct-pill <?php echo ($overall_supply_pct >= 80) ? 'scht-pct-high' : (($overall_supply_pct >= 40) ? 'scht-pct-mid' : 'scht-pct-low'); ?>">
                <?php echo $overall_supply_pct; ?>% Sent
            </span>
        </div>
        <div id="schtTotalDonutChart" style="width:100%; height:220px;"></div>
    </div>
    <div class="scht-chart-card">
        <div class="scht-chart-head">
            <span class="scht-chart-title" id="schtBarChartTitle">📊 PO / Order-Wise Supply Progress (Sent vs Pending &amp; %)</span>
            <span id="schtBarChartBadge" style="font-size:11px; color:var(--erp-text-muted); font-weight:700;"><?php echo $total_po_count; ?> Active PO<?php echo ($total_po_count > 1 ? 's' : ''); ?></span>
        </div>
        <div id="schtPoBarChart" style="width:100%; height:220px;"></div>
    </div>
</div>
<?php } ?>

<!-- Multi-Report View Switcher -->
<div class="scht-tabs">
    <button type="button" class="scht-tab-btn active" id="scht_tab_powise" onclick="switchSchReportTab('powise')">
        1. PO / Order-Wise View (<?php echo $total_po_count; ?> POs)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_orders" onclick="switchSchReportTab('orders')">
        2. All Order Lines (<?php echo $kpi_orders; ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_prodgrade" onclick="switchSchReportTab('prodgrade')">
        3. Product &amp; Grade Summary (<?php echo count($prod_grade_summary); ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_customer" onclick="switchSchReportTab('customer')">
        4. Customer-Wise Summary (<?php echo count($customer_summary); ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_grade" onclick="switchSchReportTab('grade')">
        5. Grade &amp; Priority (<?php echo count($grade_summary); ?>)
    </button>
    <button type="button" class="scht-tab-btn" id="scht_tab_lean" onclick="switchSchReportTab('lean')">
        6. Takt / CT / LT &amp; AI Balancing
    </button>
</div>
<div class="scht-pane" id="scht_pane_lean" style="display:none; margin-top:10px;">
    <?php $this->load->view('common/lean_panel', array('lean_data' => $lean_data ?? array(), 'lean_mode' => 'schedule')); ?>
</div>

<!-- ================================================================== -->
<!-- TAB 1: CUSTOMER -> PO / ORDER-WISE VIEW (WITH ITEM % & PO PROGRESS)-->
<!-- ================================================================== -->
<div id="scht_pane_powise" class="scht-pane">
    <?php if (empty($customer_po_tree)) { ?>
        <div class="text-center py-4" style="color:var(--erp-text-muted);">No orders found for selected filters.</div>
    <?php } else {
        foreach ($customer_po_tree as $cnode) {
            $c_pct = ($cnode['order_qty'] > 0) ? min(100, round(($cnode['send_qty'] / $cnode['order_qty']) * 100, 1)) : 0.0;
            $c_pcls = ($c_pct >= 80) ? 'scht-pct-high' : (($c_pct >= 40) ? 'scht-pct-mid' : 'scht-pct-low');
            $po_cnt_c = count($cnode['pos']);
    ?>
        <div class="scht-cust-group">
            <div class="scht-cust-hdr">
                <div>
                    <span class="scht-click-link" style="font-size:15px; font-weight:800; color:var(--erp-text-strong);"
                          onclick="openSchCustomerModal(<?php echo intval($cnode['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($cnode['cname'])); ?>')"
                          title="Click to view Customer Contact Details & Call / WhatsApp">🏢 <?php echo htmlspecialchars($cnode['cname']); ?></span>
                    <span class="scht-pct-pill" style="margin-left:8px; background:var(--erp-accent-soft); color:var(--erp-accent-text); border:1px solid rgba(227,114,9,0.4);">
                        <?php echo $po_cnt_c; ?> PO<?php echo ($po_cnt_c > 1 ? 's' : ''); ?>
                    </span>
                    <?php if (!empty($cnode['area']) || !empty($cnode['phone'])) { ?>
                        <div style="font-size:11px; color:var(--erp-text-muted); margin-top:2px;">
                            <?php echo htmlspecialchars(trim($cnode['area'] . ($cnode['phone'] ? ' • ' . $cnode['phone'] : ''))); ?>
                        </div>
                    <?php } ?>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap:14px; font-size:12px;">
                    <div>Order: <b style="color:var(--erp-text-strong);"><?php echo ind_num($cnode['order_qty'], 2); ?> Kg</b></div>
                    <div>Sent: <b style="color:var(--erp-green);"><?php echo ind_num($cnode['send_qty'], 2); ?> Kg</b></div>
                    <div>Pending: <b style="color:<?php echo ($cnode['rem_qty'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($cnode['rem_qty'], 2); ?> Kg</b></div>
                    <div class="d-flex align-items-center" style="gap:6px;">
                        <div class="scht-bar-bg" style="width:90px; height:8px;"><div class="scht-bar-fill" style="width:<?php echo $c_pct; ?>%;"></div></div>
                        <span class="scht-pct-pill <?php echo $c_pcls; ?>"><?php echo $c_pct; ?>%</span>
                    </div>
                </div>
            </div>

            <?php foreach ($cnode['pos'] as $pnode) {
                $po_pct = ($pnode['order_qty'] > 0) ? min(100, round(($pnode['send_qty'] / $pnode['order_qty']) * 100, 1)) : 0.0;
                $po_pcls = ($po_pct >= 80) ? 'scht-pct-high' : (($po_pct >= 40) ? 'scht-pct-mid' : 'scht-pct-low');
                $po_dt_s = (!empty($pnode['po_date']) && $pnode['po_date'] !== '0000-00-00') ? date('d M Y', strtotime($pnode['po_date'])) : '-';
                $po_due_s = (!empty($pnode['earliest_due']) && $pnode['earliest_due'] !== '0000-00-00') ? date('d M Y', strtotime($pnode['earliest_due'])) : '-';
            ?>
            <div class="scht-po-card" style="<?php echo ($pnode['raw_po_no'] === '') ? 'border-left:3.5px solid #ef4444;' : ''; ?>">
                <div class="scht-po-hdr">
                    <div>
                        <span style="font-family:monospace; font-size:13.5px; font-weight:800; color:#e37209;">📄 <?php echo ($pnode['raw_po_no'] !== '') ? ('PO #' . htmlspecialchars($pnode['po_no'])) : ('Order #' . intval($pnode['schedule_id'])); ?></span>
                        <span onclick="openSchCustomerModal(<?php echo intval($cnode['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($pnode['cname'])); ?>')"
                              title="Click to view Customer Contact Details & Call / WhatsApp"
                              style="display:inline-flex; align-items:center; gap:4px; margin-left:6px; padding:1px 8px; border-radius:999px; font-size:11px; font-weight:700; background:var(--erp-accent-soft); color:var(--erp-text-strong); border:1px solid var(--erp-border); cursor:pointer;">🏢 <?php echo htmlspecialchars($pnode['cname']); ?></span>
                        <?php if ($pnode['raw_po_no'] === '') { ?>
                            <span class="scht-warn-badge scht-warn-red" style="margin-left:6px;" title="Customer PO No. was left blank — click Edit PO to attach Customer PO">⚠ PO No Blank</span>
                        <?php } elseif (preg_match('/^SO-\d{8}/i', $pnode['raw_po_no'])) { ?>
                            <span class="scht-warn-badge scht-warn-amber" style="margin-left:6px;" title="Booked on temporary internal SO number — attach formal Customer PO when received">⚠ Temp SO (PO Pending)</span>
                        <?php } ?>
                        <span style="font-size:11.5px; color:var(--erp-text-muted); margin-left:8px;">
                            Date: <b><?php echo $po_dt_s; ?></b> &bull; Due: <b><?php echo $po_due_s; ?></b> &bull; <?php echo count($pnode['items']); ?> Item<?php echo (count($pnode['items']) > 1 ? 's' : ''); ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-center flex-wrap" style="gap:10px; font-size:11.5px;">
                        <span>Ord: <b><?php echo ind_num($pnode['order_qty'], 1); ?></b></span>
                        <span style="color:var(--erp-green);">Sent: <b><?php echo ind_num($pnode['send_qty'], 1); ?></b></span>
                        <span style="color:<?php echo ($pnode['rem_qty'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">Rem: <b><?php echo ind_num($pnode['rem_qty'], 1); ?></b></span>
                        <div class="d-flex align-items-center" style="gap:5px;">
                            <div class="scht-bar-bg" style="width:100px; height:8px;"><div class="scht-bar-fill" style="width:<?php echo $po_pct; ?>%;"></div></div>
                            <span class="scht-pct-pill <?php echo $po_pcls; ?>"><?php echo $po_pct; ?>%</span>
                        </div>
                        <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule/' . intval($pnode['schedule_id']); ?>" class="scht-act-btn scht-act-edit" style="padding:3px 8px;">✏ Edit PO</a>
                        <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode($pnode['po_no'])); ?>" class="scht-act-btn" style="padding:3px 8px; border:1px solid rgba(99,102,241,0.45); color:#6366f1;" title="End-to-End Order-to-RM Traceability">🔗 Trace</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="scht-tbl" style="margin:0;">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:36px;">#</th>
                                <th>Rope / Strand Product</th>
                                <th class="text-center">Grade</th>
                                <th class="text-right">Rate &amp; Margin</th>
                                <th class="text-center">Due Date</th>
                                <th class="text-right">Order (Kg)</th>
                                <th class="text-right">Dispatched (Kg)</th>
                                <th class="text-right">Remaining (Kg)</th>
                                <th class="text-center" style="width:155px;">Supply % &amp; Bar</th>
                                <th class="text-center">Plan / Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php
                            $pi = 1;
                            $po_ord_mtr = 0.0; $po_snd_mtr = 0.0; $po_rem_mtr = 0.0;
                            foreach ($pnode['items'] as $it) {
                                $id_det = intval($it['details_id']);
                                $io = floatval($it['order_qty']);
                                $is = floatval($it['send_qty']);
                                $ir = max(0, round($io - $is, 2));
                                $ipct = ($io > 0) ? min(100, round(($is / $io) * 100, 1)) : 0.0;
                                $ipcls = ($ipct >= 80) ? 'scht-pct-high' : (($ipct >= 40) ? 'scht-pct-mid' : 'scht-pct-low');
                                $qinf = isset($queue_by_det[$id_det]) ? $queue_by_det[$id_det] : array();
                                $fst = isset($qinf['flow_status']) ? $qinf['flow_status'] : ($ir <= 0 ? 'Dispatched' : 'Unplanned');
                                $fst_cls = ($fst === 'Dispatched') ? 'scht-st-done' : (($fst === 'FG Ready') ? 'scht-st-ready' : (($fst === 'In Production' || $fst === 'Partial Planned') ? 'scht-st-running' : (($fst === 'Planned') ? 'scht-st-planned' : 'scht-st-unplanned')));
                                $i_due = (!empty($it['to_date']) && $it['to_date'] !== '0000-00-00') ? date('d M Y', strtotime($it['to_date'])) : '-';
                                $i_over = ($ir > 0 && !empty($it['to_date']) && $it['to_date'] < $today_ymd);
                                $i_des = isset($qinf['design_info']) ? $qinf['design_info'] : (isset($design_by_prod[intval($it['product_id'])]) ? $design_by_prod[intval($it['product_id'])] : null);
                                // Prefer EXACT saved order_mtr from schedule entry (proportional for sent/rem)
                                $saved_mtr = floatval($it['order_mtr'] ?? 0);
                                $io_m = $saved_mtr;
                                $is_m = ($saved_mtr > 0 && $io > 0) ? ($saved_mtr * ($is / $io)) : 0;
                                $ir_m = ($saved_mtr > 0) ? max(0, $saved_mtr - $is_m) : 0;
                                $po_ord_mtr += $io_m; $po_snd_mtr += $is_m; $po_rem_mtr += $ir_m;
                        ?>
                            <tr>
                                <td class="text-center" style="color:var(--erp-text-muted);"><?php echo $pi++; ?></td>
                                <td>
                                    <strong class="scht-click-link" style="color:var(--erp-text-strong);"
                                            onclick="openSchItemLedgerModal(<?php echo intval($it['product_id']); ?>, <?php echo intval($cnode['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($it['pname'] ?: ('Product #' . $it['product_id']))); ?>')"
                                            title="Click for Day 1 to Last Day Production & Dispatch Ledger"><?php echo htmlspecialchars($it['pname'] ?: ('Product #' . $it['product_id'])); ?></strong>
                                    <?php if (!empty($i_des)) { ?>
                                        <div style="margin-top:2px;">
                                            <a href="javascript:void(0)" class="scht-des-pill"
                                               onclick="openProductDesignModal(<?php echo intval($i_des['id']); ?>, '<?php echo htmlspecialchars(addslashes($i_des['design_code'] . ' • ' . $it['pname'])); ?>')"
                                               title="Click to view Product Design / BOM">
                                                <?php echo htmlspecialchars($i_des['design_code']); ?> (Stage <?php echo intval($i_des['stage_no']); ?> &bull; <?php echo intval($i_des['total_wires']); ?>w)
                                            </a>
                                        </div>
                                    <?php } else { ?>
                                        <div style="margin-top:2px;"><span class="scht-des-miss">⚠ BOM Missing</span></div>
                                    <?php } ?>
                                </td>
                                <td class="text-center"><span class="scht-mat-ss"><?php echo htmlspecialchars($it['grade_name'] ?: '-'); ?></span></td>
                                <?php
                                    $it_pid_m = intval($it['product_id']);
                                    $it_rt_m  = floatval($it['rate'] ?? 0);
                                    $it_mfg_m = isset($fg_cost_map[$it_pid_m]['mfg_cost_kg']) ? floatval($fg_cost_map[$it_pid_m]['mfg_cost_kg']) : 0.0;
                                    $it_mg_html = '';
                                    if ($it_rt_m <= 0) {
                                        $it_mg_html = '<span class="scht-warn-badge scht-warn-red">⚠ Rate Blank</span>';
                                    } elseif ($it_mfg_m > 0) {
                                        $it_mpct = round((($it_rt_m - $it_mfg_m) / $it_rt_m) * 100.0, 1);
                                        if ($it_rt_m < $it_mfg_m) {
                                            $it_mg_html = '<span class="scht-warn-badge scht-warn-red" title="Mfg Cost: ₹' . ind_num($it_mfg_m, 2) . '/Kg">⚠ LOSS ' . $it_mpct . '%</span>';
                                        } elseif ($it_mpct < 10.0) {
                                            $it_mg_html = '<span class="scht-warn-badge scht-warn-amber" title="Mfg Cost: ₹' . ind_num($it_mfg_m, 2) . '/Kg">⚠ Low Margin +' . $it_mpct . '%</span>';
                                        } else {
                                            $it_mg_html = '<span class="scht-warn-badge scht-warn-green" title="Mfg Cost: ₹' . ind_num($it_mfg_m, 2) . '/Kg">+' . $it_mpct . '%</span>';
                                        }
                                    }
                                ?>
                                <td class="text-right" style="white-space:nowrap;">
                                    <div style="font-weight:700; color:var(--erp-text-strong);">₹<?php echo ind_num($it_rt_m, 2); ?></div>
                                    <?php if ($it_mg_html !== '') echo '<div style="margin-top:2px;">' . $it_mg_html . '</div>'; ?>
                                </td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <span style="font-weight:700; color:<?php echo $i_over ? 'var(--erp-red)' : 'var(--erp-text-strong)'; ?>;"><?php echo $i_due; ?></span>
                                    <?php if ($i_over) echo '<div style="font-size:9.5px;color:var(--erp-red);font-weight:800;">OVERDUE</div>'; ?>
                                </td>
                                <td class="text-right font-weight-bold"><?php echo ind_num($io, 2); ?><?php if ($io_m > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($io_m) . ' mtr</div>'; ?></td>
                                <td class="text-right font-weight-bold" style="color:var(--erp-green) !important;"><?php echo ind_num($is, 2); ?><?php if ($is_m > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($is_m) . ' mtr</div>'; ?></td>
                                <td class="text-right font-weight-bold" style="color:<?php echo ($ir > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?> !important;"><?php echo ind_num($ir, 2); ?><?php if ($ir_m > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($ir_m) . ' mtr</div>'; ?></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <div class="scht-bar-bg" style="width:76px; height:7px;"><div class="scht-bar-fill" style="width:<?php echo $ipct; ?>%;"></div></div>
                                    <span class="scht-pct-pill <?php echo $ipcls; ?>" style="margin-left:4px; padding:1px 6px; font-size:10.5px;"><?php echo $ipct; ?>%</span>
                                </td>
                                <td class="text-center">
                                    <span class="scht-st <?php echo $fst_cls; ?>"><?php echo htmlspecialchars($fst); ?></span>
                                </td>
                            </tr>
                        <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right">Total:</td>
                                <td class="text-right"><?php echo ind_num($pnode['order_qty'], 2); ?><?php if ($po_ord_mtr > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($po_ord_mtr) . ' mtr</div>'; ?></td>
                                <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($pnode['send_qty'], 2); ?><?php if ($po_snd_mtr > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($po_snd_mtr) . ' mtr</div>'; ?></td>
                                <td class="text-right" style="color:<?php echo ($pnode['rem_qty'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?> !important;"><?php echo ind_num($pnode['rem_qty'], 2); ?><?php if ($po_rem_mtr > 0) echo '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num($po_rem_mtr) . ' mtr</div>'; ?></td>
                                <td class="text-center"><span class="scht-pct-pill <?php echo $po_pcls; ?>"><?php echo $po_pct; ?>% Supplied</span></td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php } ?>
        </div>
    <?php } } ?>
</div>

<!-- ================================================================== -->
<!-- TAB 2: PRODUCT & GRADE-WISE CONSOLIDATED ORDER REPORT              -->
<!-- ================================================================== -->
<div id="scht_pane_prodgrade" class="scht-pane" style="display:none;">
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
                            <div style="font-weight:700; color:var(--erp-text-strong);">
                                <span class="scht-click-link"
                                      onclick="openSchItemLedgerModal(<?php echo intval($pg['product_id']); ?>, 0, '<?php echo htmlspecialchars(addslashes($pg['pname'])); ?>')"
                                      title="Click for Day 1 to Last Day Production & Dispatch Ledger"><?php echo htmlspecialchars($pg['pname']); ?></span>
                            </div>
                            <?php
                            $pg_prio = $pg['top_prio'] ?: 'Normal';
                            $pg_prio_st = 'background:rgba(148,163,184,0.16); color:var(--erp-text-label); border:1px solid rgba(148,163,184,0.38);';
                            if ($pg_prio === 'Urgent') {
                                $pg_prio_st = 'background:var(--erp-red-soft,rgba(239,68,68,0.16)); color:var(--erp-red,#dc2626); border:1px solid rgba(239,68,68,0.45);';
                            } elseif ($pg_prio === 'High') {
                                $pg_prio_st = 'background:var(--erp-amber-soft,rgba(245,158,11,0.16)); color:var(--erp-amber,#b45309); border:1px solid rgba(217,119,6,0.45);';
                            } elseif ($pg_prio === 'Normal') {
                                $pg_prio_st = 'background:rgba(2,132,199,0.12); color:var(--erp-cyan,#0369a1); border:1px solid rgba(2,132,199,0.35);';
                            }
                            $pg_due_html = '';
                            if (!empty($pg['earliest_due']) && $pg['earliest_due'] !== '0000-00-00') {
                                $ed_ymd = date('Y-m-d', strtotime($pg['earliest_due']));
                                $ed_diff = (int)round((strtotime($ed_ymd) - strtotime($today_ymd)) / 86400);
                                $ed_lbl = date('d M Y', strtotime($ed_ymd));
                                if ($ed_diff < 0) {
                                    $ed_st = 'background:var(--erp-red-soft,rgba(239,68,68,0.16)); color:var(--erp-red,#dc2626); border:1px solid rgba(239,68,68,0.42);';
                                    $ed_txt = 'Overdue ' . abs($ed_diff) . 'd (' . $ed_lbl . ')';
                                } elseif ($ed_diff === 0) {
                                    $ed_st = 'background:rgba(234,88,12,0.16); color:var(--erp-accent-text,#c2410c); border:1px solid rgba(234,88,12,0.42);';
                                    $ed_txt = 'Due Today (' . $ed_lbl . ')';
                                } elseif ($ed_diff <= 3) {
                                    $ed_st = 'background:var(--erp-amber-soft,rgba(245,158,11,0.18)); color:var(--erp-amber,#b45309); border:1px solid rgba(217,119,6,0.45);';
                                    $ed_txt = 'Due in ' . $ed_diff . 'd (' . $ed_lbl . ')';
                                } else {
                                    $ed_st = 'background:var(--erp-green-soft,rgba(34,197,94,0.13)); color:var(--erp-green,#15803d); border:1px solid rgba(22,163,74,0.35);';
                                    $ed_txt = 'Due: ' . $ed_lbl . ' (' . $ed_diff . 'd)';
                                }
                                $pg_due_html = '<span style="display:inline-block; padding:1px 6px; border-radius:4px; font-size:10px; font-weight:700; ' . $ed_st . '">' . $ed_txt . '</span>';
                            }
                            ?>
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:5px; margin-top:3px;">
                                <?php echo $pg_due_html; ?>
                                <span style="display:inline-block; padding:1px 7px; border-radius:999px; font-size:10px; font-weight:800; <?php echo $pg_prio_st; ?>"><?php echo htmlspecialchars($pg_prio); ?></span>
                            </div>
                            <?php
                            $pg_des = isset($design_by_key[$pg['product_id'] . '_' . $pg['grade_id']])
                                ? $design_by_key[$pg['product_id'] . '_' . $pg['grade_id']]
                                : (isset($design_by_prod[$pg['product_id']]) ? $design_by_prod[$pg['product_id']] : null);
                            if (!empty($pg_des)) { ?>
                                <div style="margin-top:3px;">
                                    <a href="javascript:void(0)" class="scht-des-pill"
                                       onclick="openProductDesignModal(<?php echo intval($pg_des['id']); ?>, '<?php echo htmlspecialchars(addslashes($pg_des['design_code'] . ' • ' . $pg['pname'])); ?>')"
                                       title="Click to view Product Design / BOM">
                                        <?php echo htmlspecialchars($pg_des['design_code']); ?> (Stage <?php echo intval($pg_des['stage_no']); ?> &bull; <?php echo intval($pg_des['total_wires']); ?>w)
                                    </a>
                                </div>
                            <?php } else { ?>
                                <div style="margin-top:3px;"><span class="scht-des-miss">⚠ BOM Missing</span></div>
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
                        <?php
                            $pg_wt_gm = !empty($pg_des) ? floatval($pg_des['calc_wt_per_mtr_gm'] ?? 0) : 0;
                            $pg_mtr = function($kg) use ($pg_wt_gm) {
                                if ($pg_wt_gm <= 0 || floatval($kg) <= 0) return '';
                                return '<div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">' . ind_num((floatval($kg) * 1000.0) / $pg_wt_gm) . ' mtr</div>';
                            };
                        ?>
                        <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo ind_num($pg['order_qty'], 2); ?><?php echo $pg_mtr($pg['order_qty']); ?></td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:600;"><?php echo ind_num($pg['send_qty'], 2); ?><?php echo $pg_mtr($pg['send_qty']); ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($pg['rem_qty'] > 0) ? 'var(--erp-accent-text)' : 'var(--erp-green)'; ?>;">
                            <?php echo ind_num($pg['rem_qty'], 2); ?><?php echo $pg_mtr($pg['rem_qty']); ?>
                        </td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:700;"><?php echo ind_num($pg['fg_stock'], 2); ?><?php echo $pg_mtr($pg['fg_stock']); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan); font-weight:700;">
                            <?php echo ind_num($pg['plan_rem'], 2); ?><?php echo $pg_mtr($pg['plan_rem']); ?>
                            <?php if (!empty($pg['plan_codes'])) { ?>
                                <div style="font-size:10px; color:var(--erp-text-muted); font-weight:500;"><?php echo htmlspecialchars(implode(', ', $pg['plan_codes'])); ?></div>
                            <?php } ?>
                        </td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($pg['net_shortage'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                            <?php echo ($pg['net_shortage'] > 0) ? (ind_num($pg['net_shortage'], 2) . ' Kg' . $pg_mtr($pg['net_shortage'])) : 'Covered ✓'; ?>
                        </td>
                        <td class="text-right" style="font-weight:600;">₹<?php echo ind_num($pg['amt'], 0); ?></td>
                        <td class="text-center">
                            <?php if ($pg['net_shortage'] <= 0 && !empty($pg['plan_codes'])) { ?>
                                <span class="scht-st scht-st-ready">✓ Planned</span>
                            <?php } else { ?>
                                <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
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
                        <td class="text-right"><?php echo ind_num($pg_t_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($pg_t_snd, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-accent-text) !important;"><?php echo ind_num($pg_t_rem, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($pg_t_fg, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan) !important;"><?php echo ind_num($pg_t_pl, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-red) !important;"><?php echo ind_num($pg_t_sh, 2); ?> Kg</td>
                        <td class="text-right">₹<?php echo ind_num($pg_t_amt, 0); ?></td>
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
                            <div style="font-weight:700; color:var(--erp-text-strong);">
                                <span class="scht-click-link"
                                      onclick="openSchCustomerModal(<?php echo intval($cs['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($cs['cname'])); ?>')"
                                      title="Click to view Customer Contact Details & Call / WhatsApp">🏢 <?php echo htmlspecialchars($cs['cname']); ?></span>
                            </div>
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
                        <td class="text-right" style="font-weight:700; color:var(--erp-text-strong);"><?php echo ind_num($cs['order_qty'], 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:600;"><?php echo ind_num($cs['send_qty'], 2); ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo ($cs['rem_qty'] > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;">
                            <?php echo ind_num($cs['rem_qty'], 2); ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <div class="scht-bar-bg"><div class="scht-bar-fill" style="width:<?php echo $pct; ?>%;"></div></div>
                            <span style="font-size:11px; font-weight:700; margin-left:4px;"><?php echo $pct; ?>%</span>
                        </td>
                        <td class="text-right" style="font-weight:600;">₹<?php echo ind_num($cs['amt'], 0); ?></td>
                        <td class="text-right" style="font-weight:700; color:var(--erp-accent-text);">₹<?php echo ind_num($cs['pend_amt'], 0); ?></td>
                        <td style="white-space:nowrap;">
                            <?php echo !empty($cs['earliest_due']) ? date('d M Y', strtotime($cs['earliest_due'])) : '-'; ?>
                        </td>
                        <td class="text-center">
                            <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>"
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
                        <td class="text-right"><?php echo ind_num($cs_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($cs_snd, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-red) !important;"><?php echo ind_num($cs_rem, 2); ?></td>
                        <td></td>
                        <td class="text-right">₹<?php echo ind_num($cs_amt, 0); ?></td>
                        <td class="text-right" style="color:var(--erp-accent-text) !important;">₹<?php echo ind_num($cs_pamt, 0); ?></td>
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
                    $ol_tot_ord = 0.0; $ol_tot_sent = 0.0; $ol_tot_pend = 0.0;
                    $scht_grade_pill = function($gn) {
                        $g = trim((string)$gn);
                        if ($g === '' || $g === '-') return '<span style="font-size:10.5px; color:var(--erp-text-muted);">Grade: -</span>';
                        $u = strtoupper($g);
                        $map = array(
                            '62A'  => 'background:rgba(37,99,235,0.11); border:1px solid rgba(37,99,235,0.30); color:var(--erp-cyan,#1d4ed8);',
                            '62B'  => 'background:rgba(99,102,241,0.12); border:1px solid rgba(99,102,241,0.32); color:#6366f1;',
                            '52B'  => 'background:rgba(217,119,6,0.12); border:1px solid rgba(217,119,6,0.32); color:var(--erp-amber,#b45309);',
                            '51A'  => 'background:rgba(16,185,129,0.12); border:1px solid rgba(16,185,129,0.32); color:var(--erp-green,#047857);',
                            '38B'  => 'background:rgba(147,51,234,0.11); border:1px solid rgba(147,51,234,0.30); color:var(--erp-purple,#7e22ce);',
                            'G304' => 'background:rgba(13,148,136,0.12); border:1px solid rgba(13,148,136,0.32); color:#0d9488;',
                        );
                        $st = isset($map[$u]) ? $map[$u] : array_values($map)[abs(crc32($u)) % count($map)];
                        return '<span style="display:inline-block; padding:1px 6px; border-radius:4px; font-size:10px; font-weight:700; ' . $st . '">Grade: ' . htmlspecialchars($g) . '</span>';
                    };
                    $scht_pack_pill = function($pk) {
                        $p = trim((string)$pk);
                        if ($p === '' || $p === '-') return '';
                        $u = strtoupper($p);
                        if (strpos($u, 'WOOD') !== false || strpos($u, 'REEL') !== false) $st = 'background:rgba(180,83,9,0.10); border:1px solid rgba(180,83,9,0.28); color:var(--erp-accent-text,#92400e);';
                        elseif (strpos($u, 'SPOOL') !== false) $st = 'background:rgba(2,132,199,0.10); border:1px solid rgba(2,132,199,0.28); color:var(--erp-cyan,#0369a1);';
                        elseif (strpos($u, 'COIL') !== false) $st = 'background:rgba(22,163,74,0.10); border:1px solid rgba(22,163,74,0.28); color:var(--erp-green,#15803d);';
                        else $st = 'background:rgba(100,116,139,0.12); border:1px solid rgba(100,116,139,0.30); color:var(--erp-text-label);';
                        return '<span style="display:inline-block; padding:1px 6px; border-radius:4px; font-size:10px; font-weight:600; ' . $st . '">' . htmlspecialchars($p) . '</span>';
                    };
                    foreach ($rows as $r) {
                        $did = intval($r['details_id']);
                        $ord = floatval($r['order_qty']);
                        $sent = floatval($r['send_qty']);
                        $pend = max(0, round($ord - $sent, 2));
                        $ol_tot_ord += $ord; $ol_tot_sent += $sent; $ol_tot_pend += $pend;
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

                        $due_raw = (!empty($r['to_date']) && $r['to_date'] !== '0000-00-00') ? date('Y-m-d', strtotime($r['to_date'])) : '';
                        $due_diff = $due_raw !== '' ? (int)round((strtotime($due_raw) - strtotime($today_ymd)) / 86400) : null;
                        $due_str = $due_raw !== '' ? date('d M Y', strtotime($due_raw)) : '-';
                        $is_over = ($pend > 0 && $due_diff !== null && $due_diff < 0);
                        $row_hl_st = '';
                        if ($is_over) $row_hl_st = 'border-left:3.5px solid #ef4444; background:rgba(239,68,68,0.04);';
                        elseif ($pend > 0 && $prio === 'Urgent') $row_hl_st = 'border-left:3.5px solid #f59e0b; background:rgba(245,158,11,0.04);';
                        elseif ($pend <= 0) $row_hl_st = 'border-left:3.5px solid #22c55e; opacity:0.86;';
                ?>
                    <tr style="<?php echo $row_hl_st; ?>">
                        <td class="text-center" style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i; ?></td>
                        <td>
                            <select class="form-control scht-prio-sel scht-prio-<?php echo htmlspecialchars($prio); ?>"
                                    onchange="quickChangeOrderPriority(<?php echo $did; ?>, this.value);">
                                <?php foreach (array('Urgent', 'High', 'Normal', 'Low') as $pv) { ?>
                                    <option value="<?php echo $pv; ?>" <?php if ($prio === $pv) echo 'selected'; ?>><?php echo $pv; ?></option>
                                <?php } ?>
                            </select>
                        </td>
                        <td>
                            <div style="font-weight:700; color:var(--erp-text-strong);">
                                <span class="scht-click-link"
                                      onclick="openSchCustomerModal(<?php echo intval($r['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($r['cname'])); ?>')"
                                      title="Click to view Customer Contact Details & Call / WhatsApp">🏢 <?php echo htmlspecialchars($r['cname']); ?></span>
                            </div>
                            <div style="font-size:11px; color:var(--erp-text-muted);">
                                <?php $r_po_trim = trim((string)($r['customer_po'] ?? '')); ?>
                                <?php if ($r_po_trim !== '') { ?>
                                    PO: <b style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($r_po_trim); ?></b>
                                    <?php if (preg_match('/^SO-\d{8}/i', $r_po_trim)) { ?>
                                        <span class="scht-warn-badge scht-warn-amber" style="margin-left:3px;">⚠ PO Pending</span>
                                    <?php } ?>
                                <?php } else { ?>
                                    <span class="scht-warn-badge scht-warn-red">⚠ PO No Blank</span>
                                <?php } ?>
                                &bull; <?php echo !empty($r['customer_po_date']) ? date('d M', strtotime($r['customer_po_date'])) : '-'; ?>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex; flex-wrap:wrap; align-items:center; gap:5px; line-height:1.35;">
                                <span class="scht-click-link" style="font-weight:700; color:var(--erp-text-strong);"
                                      onclick="openSchItemLedgerModal(<?php echo intval($r['product_id']); ?>, <?php echo intval($r['customer_id']); ?>, '<?php echo htmlspecialchars(addslashes($r['pname'])); ?>')"
                                      title="Click for Day 1 to Last Day Production & Dispatch Ledger"><?php echo htmlspecialchars($r['pname']); ?></span>
                                <?php echo $scht_grade_pill($r['grade_name'] ?? ''); ?>
                                <?php echo $scht_pack_pill($r['packing_type'] ?? ''); ?>
                                <span style="font-size:10.5px; color:var(--erp-text-muted);">Rate: <b style="color:var(--erp-text-strong);">₹<?php echo ind_num(floatval($r['rate'] ?? 0), 2); ?>/Kg</b></span>
                            </div>
                            <?php
                                $ln_pid_m = intval($r['product_id']);
                                $ln_rt_m  = floatval($r['rate'] ?? 0);
                                $ln_mfg_m = isset($fg_cost_map[$ln_pid_m]['mfg_cost_kg']) ? floatval($fg_cost_map[$ln_pid_m]['mfg_cost_kg']) : 0.0;
                                if ($ln_rt_m <= 0) {
                                    echo '<div style="margin-top:3px;"><span class="scht-warn-badge scht-warn-red">⚠ Rate Blank</span></div>';
                                } elseif ($ln_mfg_m > 0) {
                                    $ln_mpct = round((($ln_rt_m - $ln_mfg_m) / $ln_rt_m) * 100.0, 1);
                                    if ($ln_rt_m < $ln_mfg_m) {
                                        echo '<div style="margin-top:3px;"><span class="scht-warn-badge scht-warn-red">⚠ LOSS Rate (' . $ln_mpct . '% vs Mfg ₹' . ind_num($ln_mfg_m, 2) . ')</span></div>';
                                    } elseif ($ln_mpct < 10.0) {
                                        echo '<div style="margin-top:3px;"><span class="scht-warn-badge scht-warn-amber">⚠ Low Margin (+' . $ln_mpct . '% vs Mfg ₹' . ind_num($ln_mfg_m, 2) . ')</span></div>';
                                    }
                                }
                            ?>
                            <?php if (!empty($row_des)) { ?>
                                <div style="margin-top:2px;">
                                    <a href="javascript:void(0)" class="scht-des-pill"
                                       onclick="openProductDesignModal(<?php echo intval($row_des['id']); ?>, '<?php echo htmlspecialchars(addslashes($row_des['design_code'] . ' • ' . $r['pname'])); ?>')"
                                       title="Click to view Product Design / BOM">
                                        <?php echo htmlspecialchars($row_des['design_code']); ?> (Stage <?php echo intval($row_des['stage_no']); ?> &bull; <?php echo intval($row_des['total_wires']); ?>w)
                                    </a>
                                </div>
                            <?php } else { ?>
                                <div style="margin-top:2px;"><span class="scht-des-miss">⚠ BOM Missing</span></div>
                            <?php } ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <?php if ($pend <= 0) { ?>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:var(--erp-green-soft,rgba(34,197,94,0.14)); color:var(--erp-green,#15803d); border:1px solid rgba(22,163,74,0.35);">✓ Done (<?php echo $due_str; ?>)</span>
                            <?php } elseif ($due_diff === null) { ?>
                                <span style="color:var(--erp-text-muted);">-</span>
                            <?php } elseif ($due_diff < 0) { ?>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:var(--erp-red-soft,rgba(239,68,68,0.16)); color:var(--erp-red,#dc2626); border:1px solid rgba(239,68,68,0.42);">Overdue <?php echo abs($due_diff); ?>d (<?php echo $due_str; ?>)</span>
                            <?php } elseif ($due_diff === 0) { ?>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:rgba(234,88,12,0.16); color:var(--erp-accent-text,#c2410c); border:1px solid rgba(234,88,12,0.42);">Due Today</span>
                            <?php } elseif ($due_diff <= 3) { ?>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:var(--erp-amber-soft,rgba(245,158,11,0.18)); color:var(--erp-amber,#b45309); border:1px solid rgba(217,119,6,0.45);">Due in <?php echo $due_diff; ?>d (<?php echo $due_str; ?>)</span>
                            <?php } else { ?>
                                <span style="display:inline-block; padding:2px 7px; border-radius:4px; font-size:10.5px; font-weight:700; background:var(--erp-green-soft,rgba(34,197,94,0.13)); color:var(--erp-green,#15803d); border:1px solid rgba(22,163,74,0.35);"><?php echo $due_str; ?> (<?php echo $due_diff; ?>d)</span>
                            <?php } ?>
                        </td>
                        <td class="text-right" style="white-space:nowrap;">
                            <?php
                                $line_pct = ($ord > 0) ? min(100, round(($sent / $ord) * 100, 1)) : 0;
                                $line_mtr = floatval($r['order_mtr'] ?? 0);
                                $line_sm = ($line_mtr > 0 && $ord > 0) ? ($line_mtr * ($sent / $ord)) : 0;
                                $line_rm = ($line_mtr > 0) ? max(0, $line_mtr - $line_sm) : 0;
                            ?>
                            <b><?php echo ind_num($ord, 1); ?></b> /
                            <span style="color:var(--erp-green);"><?php echo ind_num($sent, 1); ?></span> /
                            <b style="color:<?php echo ($pend > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($pend, 1); ?></b>
                            <?php if ($line_mtr > 0): ?>
                                <div style="font-size:10px;color:var(--erp-text-muted);font-weight:600;">
                                    <?php echo ind_num($line_mtr); ?> / <?php echo ind_num($line_sm); ?> / <?php echo ind_num($line_rm); ?> mtr
                                </div>
                            <?php endif; ?>
                            <div style="margin-top:3px;">
                                <div class="scht-bar-bg" style="width:65px; height:5px;"><div class="scht-bar-fill" style="width:<?php echo $line_pct; ?>%;"></div></div>
                                <span style="font-size:10.5px; font-weight:800; margin-left:3px; color:<?php echo ($line_pct >= 80) ? 'var(--erp-green)' : (($line_pct >= 40) ? 'var(--erp-amber)' : 'var(--erp-red)'); ?>;"><?php echo $line_pct; ?>%</span>
                            </div>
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
                                <div style="font-size:10px; color:var(--erp-text-muted);">Order Allocated: <b><?php echo ind_num($exp_alloc_qty, 1); ?> Kg</b></div>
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
                                <span style="color:var(--erp-green); font-weight:700;">Ready: <?php echo ind_num($ready_alloc, 1); ?> Kg</span>
                            <?php } elseif ($ready_alloc > 0) { ?>
                                <span style="color:var(--erp-amber); font-weight:700;">Partial: <?php echo ind_num($ready_alloc, 1); ?> Kg</span>
                            <?php } else { ?>
                                <span style="color:var(--erp-text-muted);">Waiting Prod.</span>
                            <?php } ?>
                        </td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule/' . intval($r['schedule_id']); ?>"
                               class="scht-act-btn scht-act-edit">✏ Edit</a>
                            <?php if ($pend > 0 && !$is_full_planned) { ?>
                                <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
                                   class="scht-act-btn <?php echo !empty($open_pool) ? 'scht-act-merge' : 'scht-act-plan'; ?>">
                                    <?php echo !empty($open_pool) ? '+ Add to Plan' : '+ Plan'; ?>
                                </a>
                            <?php } elseif ($is_full_planned && $pend > 0) { ?>
                                <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"
                                   class="scht-act-btn scht-act-view">👁 View Plan</a>
                            <?php } ?>
                        </td>
                    </tr>
                <?php $i++; } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right" style="color:var(--erp-accent-text) !important;">TOTAL (<?php echo count($rows); ?> Lines):</td>
                        <td class="text-right" style="white-space:nowrap;">
                            <b><?php echo ind_num($ol_tot_ord, 1); ?></b> /
                            <span style="color:var(--erp-green) !important;"><?php echo ind_num($ol_tot_sent, 1); ?></span> /
                            <b style="color:var(--erp-red) !important;"><?php echo ind_num($ol_tot_pend, 1); ?> Kg</b>
                        </td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
                <?php } ?>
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
                                <td class="text-right" style="font-weight:700;"><?php echo ind_num($gs['order_qty'], 2); ?></td>
                                <td class="text-right" style="color:var(--erp-green);"><?php echo ind_num($gs['send_qty'], 2); ?></td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo ind_num($gs['rem_qty'], 2); ?></td>
                                <td class="text-right">₹<?php echo ind_num($gs['amt'], 0); ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right">TOTAL:</td>
                                <td class="text-right"><?php echo ind_num($g_ord, 2); ?></td>
                                <td class="text-right" style="color:var(--erp-green) !important;"><?php echo ind_num($g_snd, 2); ?></td>
                                <td class="text-right" style="color:var(--erp-accent-text) !important;"><?php echo ind_num($g_rem, 2); ?></td>
                                <td class="text-right">₹<?php echo ind_num($g_amt, 0); ?></td>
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
                                <td class="text-right"><?php echo ind_num($ps_v['order_qty'], 2); ?></td>
                                <td class="text-right" style="font-weight:700; color:<?php echo $pcol; ?>;"><?php echo ind_num($ps_v['rem_qty'], 2); ?></td>
                                <td class="text-right">₹<?php echo ind_num($ps_v['amt'], 0); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare Tab-Specific Chart Datasets for Dynamic Bar Chart
$chart_prodgrade = array();
foreach (array_slice($prod_grade_summary, 0, 12) as $pgc) {
    $pct = ($pgc['order_qty'] > 0) ? min(100, round(($pgc['send_qty'] / $pgc['order_qty']) * 100, 1)) : 0.0;
    $chart_prodgrade[] = array(
        'label'     => mb_strimwidth($pgc['pname'], 0, 16, '..') . ' (' . $pgc['grade_name'] . ')',
        'title'     => $pgc['pname'] . ' • Grade: ' . $pgc['grade_name'],
        'order_qty' => round($pgc['order_qty'], 2),
        'send_qty'  => round($pgc['send_qty'], 2),
        'rem_qty'   => round($pgc['rem_qty'], 2),
        'pct'       => $pct,
    );
}
$chart_customer = array();
foreach (array_slice($customer_summary, 0, 12) as $csc) {
    $pct = ($csc['order_qty'] > 0) ? min(100, round(($csc['send_qty'] / $csc['order_qty']) * 100, 1)) : 0.0;
    $chart_customer[] = array(
        'label'     => mb_strimwidth($csc['cname'], 0, 18, '..'),
        'title'     => $csc['cname'] . ' (' . count($csc['po_set']) . ' POs)',
        'order_qty' => round($csc['order_qty'], 2),
        'send_qty'  => round($csc['send_qty'], 2),
        'rem_qty'   => round($csc['rem_qty'], 2),
        'pct'       => $pct,
    );
}
$chart_orders = array();
foreach (array_slice($rows, 0, 14) as $rc) {
    $oq = floatval($rc['order_qty']); $sq = floatval($rc['send_qty']); $rq = max(0, round($oq - $sq, 2));
    $pct = ($oq > 0) ? min(100, round(($sq / $oq) * 100, 1)) : 0.0;
    $po_s = trim((string)($rc['customer_po'] ?? '')) ?: ('SCH-' . intval($rc['schedule_id']));
    $chart_orders[] = array(
        'label'     => mb_strimwidth($rc['pname'], 0, 14, '..') . ' #' . mb_strimwidth($po_s, 0, 8, ''),
        'title'     => $rc['cname'] . ' — PO #' . $po_s . ' (' . $rc['pname'] . ')',
        'order_qty' => round($oq, 2),
        'send_qty'  => round($sq, 2),
        'rem_qty'   => round($rq, 2),
        'pct'       => $pct,
    );
}
$chart_grade = array();
foreach ($grade_summary as $gsc) {
    $pct = ($gsc['order_qty'] > 0) ? min(100, round(($gsc['send_qty'] / $gsc['order_qty']) * 100, 1)) : 0.0;
    $chart_grade[] = array(
        'label'     => $gsc['grade_name'] . ' (' . $gsc['mat_tag'] . ')',
        'title'     => 'Grade ' . $gsc['grade_name'] . ' (' . $gsc['mat_tag'] . ') — ' . $gsc['items'] . ' line(s)',
        'order_qty' => round($gsc['order_qty'], 2),
        'send_qty'  => round($gsc['send_qty'], 2),
        'rem_qty'   => round($gsc['rem_qty'], 2),
        'pct'       => $pct,
    );
}
$chart_lean = array();
if (!empty($lean_data['orders']) && is_array($lean_data['orders'])) {
    foreach (array_slice($lean_data['orders'], 0, 12) as $lo) {
        $chart_lean[] = array(
            'label'    => mb_strimwidth($lo['customer_name'] ?? '', 0, 10, '..') . ' • ' . mb_strimwidth($lo['product_name'] ?? '', 0, 12, '..'),
            'title'    => ($lo['customer_name'] ?? '') . ' — ' . ($lo['product_name'] ?? '') . ' (PO: ' . ($lo['customer_po'] ?? '') . ')',
            'takt'     => round(floatval($lo['takt_min_kg'] ?? 0), 2),
            'cycle'    => round(floatval($lo['ct_min_kg'] ?? 0), 2),
            'lead'     => round(floatval($lo['lead_days'] ?? 0), 1),
            'pace'     => (string)($lo['pace'] ?? 'OK'),
            'due_risk' => (string)($lo['due_risk'] ?? 'ON TIME'),
        );
    }
}
?>
<script>
    window.activeSchReportTab = window.activeSchReportTab || 'powise';
    window._schTabChartDatasets = {
        powise: {
            title: '📊 PO / Order-Wise Supply Progress (Sent vs Pending & %)',
            badge: '<?php echo $total_po_count; ?> Active PO<?php echo ($total_po_count > 1 ? "s" : ""); ?>',
            mode: 'supply',
            items: <?php echo json_encode(array_map(function($x){ $x['title'] = ($x['cname'] ?? '') . ' — PO #' . ($x['po_no'] ?? ''); return $x; }, array_slice($po_flat_summary, 0, 12))); ?>
        },
        prodgrade: {
            title: '📊 Product & Grade-Wise Supply Progress (Sent vs Pending & %)',
            badge: '<?php echo count($prod_grade_summary); ?> Product+Grade Combos',
            mode: 'supply',
            items: <?php echo json_encode($chart_prodgrade); ?>
        },
        customer: {
            title: '📊 Customer-Wise Supply Progress (Sent vs Pending & %)',
            badge: '<?php echo count($customer_summary); ?> Customer<?php echo (count($customer_summary) > 1 ? "s" : ""); ?>',
            mode: 'supply',
            items: <?php echo json_encode($chart_customer); ?>
        },
        orders: {
            title: '📊 Order Line-Wise Supply Progress (Sent vs Pending & %)',
            badge: '<?php echo $kpi_orders; ?> Order Line<?php echo ($kpi_orders > 1 ? "s" : ""); ?>',
            mode: 'supply',
            items: <?php echo json_encode($chart_orders); ?>
        },
        grade: {
            title: '📊 Grade-Wise Supply Progress (Sent vs Pending & %)',
            badge: '<?php echo count($grade_summary); ?> Grade<?php echo (count($grade_summary) > 1 ? "s" : ""); ?>',
            mode: 'supply',
            items: <?php echo json_encode($chart_grade); ?>
        },
        lean: {
            title: '📊 Takt Time vs Cycle Time (min/Kg) — Bottleneck Watch',
            badge: '<?php echo count($chart_lean); ?> Pending Order<?php echo (count($chart_lean) > 1 ? "s" : ""); ?>',
            mode: 'lean',
            items: <?php echo json_encode($chart_lean); ?>
        }
    };

    function switchSchReportTab(tab) {
        window.activeSchReportTab = tab;
        $('.scht-pane').hide();
        $('.scht-tab-btn').removeClass('active');
        $('#scht_pane_' + tab).show();
        $('#scht_tab_' + tab).addClass('active');
        renderScheduleBarChart(tab);
    }

    function renderScheduleBarChart(tabKey) {
        if (typeof echarts === 'undefined') return;
        var barEl = document.getElementById('schtPoBarChart');
        if (!barEl) return;
        var isLight = document.body.classList.contains('erp-light') || document.documentElement.getAttribute('data-theme') === 'light';
        var txtColor = isLight ? '#334155' : '#cbd5e1';
        var gridColor = isLight ? '#e2e8f0' : '#334155';

        var ds = (window._schTabChartDatasets && window._schTabChartDatasets[tabKey]) ? window._schTabChartDatasets[tabKey] : window._schTabChartDatasets.powise;
        $('#schtBarChartTitle').text(ds.title);
        $('#schtBarChartBadge').text(ds.badge);

        var oldB = echarts.getInstanceByDom(barEl);
        if (oldB) oldB.dispose();
        var bChart = echarts.init(barEl);
        var items = ds.items || [];

        if (ds.mode === 'lean') {
            var labels = items.map(function(x) { return x.label; });
            var taktArr = items.map(function(x) { return x.takt; });
            var ctArr   = items.map(function(x) { return x.cycle; });
            bChart.setOption({
                tooltip: {
                    trigger: 'axis',
                    axisPointer: { type: 'shadow' },
                    formatter: function(params) {
                        var idx = params[0].dataIndex;
                        var it = items[idx] || {};
                        return '<b>' + (it.title || '') + '</b><br/>'
                             + 'Takt Time: <b style="color:#38bdf8;">' + it.takt + ' min/Kg</b><br/>'
                             + 'Cycle Time: <b style="color:#e37209;">' + it.cycle + ' min/Kg</b><br/>'
                             + 'Lead Time: <b>' + it.lead + ' days</b><br/>'
                             + 'Status: <b>' + it.pace + ' / ' + it.due_risk + '</b>';
                    }
                },
                legend: { top: 0, textStyle: { color: txtColor, fontSize: 11 } },
                grid: { left: 10, right: 20, top: 30, bottom: 25, containLabel: true },
                xAxis: { type: 'category', data: labels, axisLabel: { color: txtColor, fontSize: 10, interval: 0, rotate: labels.length > 5 ? 18 : 0 }, axisLine: { lineStyle: { color: gridColor } } },
                yAxis: { type: 'value', name: 'min/Kg', nameTextStyle: { color: txtColor, fontSize: 10 }, axisLabel: { color: txtColor, fontSize: 10 }, splitLine: { lineStyle: { color: gridColor, type: 'dashed' } } },
                series: [
                    { name: 'Takt (min/Kg)',  type: 'bar', data: taktArr, itemStyle: { color: '#38bdf8', borderRadius: [4,4,0,0] }, barMaxWidth: 24 },
                    { name: 'Cycle (min/Kg)', type: 'bar', data: ctArr,   itemStyle: { color: '#e37209', borderRadius: [4,4,0,0] }, barMaxWidth: 24 }
                ]
            });
            return;
        }

        var labels = items.map(function(x) { return x.label + ' (' + x.pct + '%)'; });
        var sentArr = items.map(function(x) { return x.send_qty; });
        var remArr  = items.map(function(x) { return x.rem_qty; });

        bChart.setOption({
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' },
                formatter: function(params) {
                    var idx = params[0].dataIndex;
                    var item = items[idx] || {};
                    return '<b>' + (item.title || item.label || '') + '</b><br/>'
                         + 'Ordered: <b>' + item.order_qty + ' Kg</b><br/>'
                         + 'Dispatched: <b style="color:#22c55e;">' + item.send_qty + ' Kg</b><br/>'
                         + 'Remaining: <b style="color:#e37209;">' + item.rem_qty + ' Kg</b><br/>'
                         + 'Supply %: <b style="color:#38bdf8;">' + item.pct + '%</b>';
                }
            },
            legend: { top: 0, textStyle: { color: txtColor, fontSize: 11 } },
            grid: { left: 10, right: 20, top: 30, bottom: 25, containLabel: true },
            xAxis: { type: 'category', data: labels, axisLabel: { color: txtColor, fontSize: 10, interval: 0, rotate: labels.length > 5 ? 18 : 0 }, axisLine: { lineStyle: { color: gridColor } } },
            yAxis: { type: 'value', name: 'Kg', nameTextStyle: { color: txtColor, fontSize: 10 }, axisLabel: { color: txtColor, fontSize: 10 }, splitLine: { lineStyle: { color: gridColor, type: 'dashed' } } },
            series: [
                { name: 'Dispatched (Kg)', type: 'bar', stack: 'po', data: sentArr, itemStyle: { color: '#22c55e', borderRadius: [0,0,0,0] }, barMaxWidth: 36 },
                { name: 'Pending (Kg)',    type: 'bar', stack: 'po', data: remArr,  itemStyle: { color: '#e37209', borderRadius: [4,4,0,0] }, barMaxWidth: 36 }
            ]
        });
    }

    function renderScheduleCharts() {
        if (typeof echarts === 'undefined') return;
        var isLight = document.body.classList.contains('erp-light') || document.documentElement.getAttribute('data-theme') === 'light';
        var txtColor = isLight ? '#334155' : '#cbd5e1';

        // 1. Total PO Supply Donut Chart
        var donutEl = document.getElementById('schtTotalDonutChart');
        if (donutEl) {
            var oldD = echarts.getInstanceByDom(donutEl);
            if (oldD) oldD.dispose();
            var dChart = echarts.init(donutEl);
            var sentKg = <?php echo round($kpi_sent_kg, 2); ?>;
            var remKg  = <?php echo round($kpi_pending_kg, 2); ?>;
            var pctVal = <?php echo $overall_supply_pct; ?>;
            dChart.setOption({
                tooltip: { trigger: 'item', formatter: '{b}: {c} Kg ({d}%)' },
                legend: { bottom: 0, textStyle: { color: txtColor, fontSize: 11 } },
                series: [{
                    name: 'Supply Status',
                    type: 'pie',
                    radius: ['52%', '74%'],
                    center: ['50%', '44%'],
                    avoidLabelOverlap: true,
                    label: {
                        show: true,
                        position: 'center',
                        formatter: pctVal + '%\nSupplied',
                        fontSize: 16,
                        fontWeight: 800,
                        color: pctVal >= 80 ? '#22c55e' : (pctVal >= 40 ? '#e37209' : '#ef4444')
                    },
                    data: [
                        { value: sentKg, name: 'Dispatched (' + sentKg + ' Kg)', itemStyle: { color: '#22c55e' } },
                        { value: remKg,  name: 'Pending (' + remKg + ' Kg)',     itemStyle: { color: '#e37209' } }
                    ]
                }]
            });
        }

        // 2. Active Tab-Specific Bar Chart
        renderScheduleBarChart(window.activeSchReportTab || 'powise');
    }

    $(document).ready(function() {
        switchSchReportTab(window.activeSchReportTab || 'powise');
        setTimeout(renderScheduleCharts, 120);
    });

    window._schItemLedgerState = { pid: 0, cid: 0, pname: '' };

    function openSchCustomerModal(customerId, customerName) {
        if (!customerId) return;
        var $m = $('#schCustomerModal');
        if ($m.length && !$m.parent().is('body')) $m.appendTo('body');
        $('#schCustomerModalTitle').text('🏢 Customer Details — ' + (customerName || ('#' + customerId)));
        $('#schCustomerModalBody').html('<div class="text-center py-4" style="color:var(--erp-text-muted);">Loading customer contact details...</div>');
        $m.modal('show');
        jQuery.get("<?php echo base_url('index.php/Dispatch/customer_quick_info'); ?>", { customer_id: customerId }, function(html) {
            $('#schCustomerModalBody').html(html);
        }).fail(function() {
            $('#schCustomerModalBody').html('<div class="text-danger p-3">Failed to load customer details.</div>');
        });
    }

    function openSchItemLedgerModal(productId, customerId, productName) {
        if (!productId) return;
        window._schItemLedgerState = { pid: productId, cid: customerId || 0, pname: productName || ('Product #' + productId) };
        var $m = $('#schItemLedgerModal');
        if ($m.length && !$m.parent().is('body')) $m.appendTo('body');
        $('#schItemLedgerModalTitle').text('📊 Monthly Production & Dispatch — ' + window._schItemLedgerState.pname);
        $('#schItemLedgerModalBody').html('<div class="text-center py-4" style="color:var(--erp-text-muted);">Loading Day 1 to Last Day production &amp; dispatch ledger...</div>');
        $m.modal('show');
        jQuery.get("<?php echo base_url('index.php/Dispatch/item_monthly_ledger'); ?>", {
            product_id: productId,
            customer_id: customerId || 0,
            month: '<?php echo date('Y-m'); ?>'
        }, function(html) {
            $('#schItemLedgerModalBody').html(html);
        }).fail(function() {
            $('#schItemLedgerModalBody').html('<div class="text-danger p-3">Failed to load monthly item ledger.</div>');
        });
    }

    function reloadSchItemLedger() {
        var st = window._schItemLedgerState || {};
        if (!st.pid) return;
        var m = $('#il_month_inp').val() || '<?php echo date('Y-m'); ?>';
        var c = $('#il_cust_sel').val() || 0;
        $('#schItemLedgerModalBody').html('<div class="text-center py-4" style="color:var(--erp-text-muted);">Refreshing ledger for ' + m + '...</div>');
        jQuery.get("<?php echo base_url('index.php/Dispatch/item_monthly_ledger'); ?>", {
            product_id: st.pid,
            customer_id: c,
            month: m
        }, function(html) {
            $('#schItemLedgerModalBody').html(html);
        });
    }
</script>

<!-- Customer Quick Contact Modal -->
<div class="modal fade" id="schCustomerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document" style="max-width:960px; width:95vw;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:10px;">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
                <h5 class="modal-title" id="schCustomerModalTitle" style="font-size:14.5px; font-weight:800; color:var(--erp-text-strong); margin:0;">🏢 Customer Details</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong); opacity:0.8;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="schCustomerModalBody" style="padding:14px 16px; max-height:76vh; overflow-y:auto;"></div>
            <div class="modal-footer" style="background:var(--erp-surface-2); border-top:1px solid var(--erp-border); padding:8px 16px;">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Monthly Item Production & Dispatch Ledger Modal (Day 1 to Last Day) -->
<div class="modal fade" id="schItemLedgerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document" style="max-width:1050px; width:95vw;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:10px;">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
                <h5 class="modal-title" id="schItemLedgerModalTitle" style="font-size:14.5px; font-weight:800; color:var(--erp-text-strong); margin:0;">📊 Monthly Production &amp; Dispatch Ledger</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text-strong); opacity:0.8;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="schItemLedgerModalBody" style="padding:12px 16px;"></div>
            <div class="modal-footer" style="background:var(--erp-surface-2); border-top:1px solid var(--erp-border); padding:8px 16px;">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
