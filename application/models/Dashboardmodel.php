<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboardmodel extends CI_Model
{
    // 1. PO, STORE & STOCK DASHBOARD (RM, Consumable, Other + WIP Wire)
    public function get_po_store_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-01');
        if ($to_date === '') $to_date = date('Y-m-d');

        // PO Pipeline Summary
        $po_rows = $this->db->query("
            SELECT P.po_id, P.po_no, P.po_date, P.po_type, P.stage, P.grandtotal, P.expected_delivery_date,
                   COALESCE(NULLIF(S.name,''), P.s_name, 'Supplier') AS supplier_name,
                   COALESCE(S.con_mob1, P.s_person_mob, '') AS supplier_mob,
                   COALESCE(SUM(CAST(D.qunt AS DECIMAL(12,2))), 0) AS ord_qty,
                   COALESCE(SUM(CAST(COALESCE(NULLIF(D.rev_qunt,''),'0') AS DECIMAL(12,2))), 0) AS rec_qty,
                   DATEDIFF(CURDATE(), P.po_date) AS age_days
            FROM po_entry P
            LEFT JOIN po_entry_details D ON D.po_entry_id = P.po_id
            LEFT JOIN supplier S ON S.id = P.supplier_id
            WHERE P.status = 'Active'
            GROUP BY P.po_id
            ORDER BY P.po_date DESC, P.po_id DESC
        ")->result_array();

        $po_kpi = array(
            'total_pos' => count($po_rows),
            'pending_approval' => 0,
            'approved_open' => 0,
            'completed_pos' => 0,
            'open_po_value' => 0.0,
            'month_inv_amt' => 0.0,
            'month_inv_cnt' => 0
        );
        $pending_pos = array();
        foreach ($po_rows as $p) {
            $st = intval($p['stage']);
            $ord = floatval($p['ord_qty']);
            $rec = floatval($p['rec_qty']);
            $rem = max(0, round($ord - $rec, 2));
            $p['rem_qty'] = $rem;
            $p['rec_pct'] = ($ord > 0) ? min(100, round(($rec / $ord) * 100, 1)) : 0;

            if ($st < 4) {
                $po_kpi['pending_approval']++;
                $po_kpi['open_po_value'] += floatval($p['grandtotal']);
                $pending_pos[] = $p;
            } elseif ($rem > 0) {
                $po_kpi['approved_open']++;
                $po_kpi['open_po_value'] += floatval($p['grandtotal']);
                $pending_pos[] = $p;
            } else {
                $po_kpi['completed_pos']++;
            }
        }

        // Purchase Invoices in selected period
        $inv_row = $this->db->query("
            SELECT COUNT(*) AS cnt, COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))), 0) AS amt
            FROM product_invoice_entry
            WHERE invoice_date BETWEEN ? AND ?
        ", array($from_date, $to_date))->row_array();
        $po_kpi['month_inv_cnt'] = intval($inv_row['cnt']);
        $po_kpi['month_inv_amt'] = floatval($inv_row['amt']);

        $recent_invoices = $this->db->query("
            SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.po_ref_no, I.grandtotal, I.amount_weight_sum,
                   COALESCE(S.name, 'Supplier') AS supplier_name
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC
            LIMIT 10
        ")->result_array();

        // Store Stock grouped by product_type: RM, Consumable, Other (excluding FG)
        $prod_rows = $this->db->query("
            SELECT P.product_id, P.name, P.size, P.hsn_code, P.product_type, P.reorder, P.purchase_rate,
                   COALESCE(U.name, 'Kgs') AS unit_name,
                   COALESCE((SELECT SUM(PS.recive_stock_level) FROM product_stock PS WHERE PS.product_id = P.product_id), 0) AS store_qty,
                   COALESCE((SELECT SUM(S.weight) FROM stock S WHERE S.stock_dept = 'WIP' AND S.product_id = P.product_id), 0) AS wip_qty
            FROM product P
            LEFT JOIN unit U ON U.unit_id = P.unit_id
            WHERE P.status = 'Active'
              AND P.product_type NOT IN ('FG', 'Finished Goods')
            ORDER BY P.product_type ASC, P.name ASC
        ")->result_array();

        $cat_buckets = array(
            'RM' => array('items' => array(), 'count' => 0, 'store_qty' => 0.0, 'wip_qty' => 0.0, 'low_count' => 0, 'est_val' => 0.0),
            'Consumable' => array('items' => array(), 'count' => 0, 'store_qty' => 0.0, 'wip_qty' => 0.0, 'low_count' => 0, 'est_val' => 0.0),
            'Other' => array('items' => array(), 'count' => 0, 'store_qty' => 0.0, 'wip_qty' => 0.0, 'low_count' => 0, 'est_val' => 0.0)
        );
        $low_stock_alerts = array();

        foreach ($prod_rows as $pr) {
            $pt_raw = strtolower(trim((string)$pr['product_type']));
            if ($pt_raw === 'rm' || $pt_raw === 'raw material') $bucket = 'RM';
            elseif (strpos($pt_raw, 'consum') !== false) $bucket = 'Consumable';
            else $bucket = 'Other';

            $sq = floatval($pr['store_qty']);
            $wq = max(0, floatval($pr['wip_qty']));
            $re = floatval($pr['reorder']);
            $val = $sq * floatval($pr['purchase_rate']);
            $is_low = ($re > 0 && $sq <= $re) || ($sq <= 0);

            $pr['bucket'] = $bucket;
            $pr['store_qty'] = round($sq, 2);
            $pr['wip_qty'] = round($wq, 2);
            $pr['est_val'] = round($val, 2);
            $pr['is_low'] = $is_low;

            $cat_buckets[$bucket]['items'][] = $pr;
            $cat_buckets[$bucket]['count']++;
            $cat_buckets[$bucket]['store_qty'] += $sq;
            $cat_buckets[$bucket]['wip_qty'] += $wq;
            $cat_buckets[$bucket]['est_val'] += $val;
            if ($re > 0 && $sq <= $re) {
                $cat_buckets[$bucket]['low_count']++;
                $low_stock_alerts[] = $pr;
            }
        }

        // Total WIP Wire on shop floor (including legacy rows)
        $wip_tot = $this->db->query("SELECT COALESCE(SUM(GREATEST(0, weight)), 0) AS w FROM stock WHERE stock_dept = 'WIP'")->row_array();

        // Recent Store Material Issues
        $recent_issues = $this->db->query("
            SELECT R.indent_store_req_id, R.entry_date AS req_date,
                   COALESCE(NULLIF(D.receivedby,''), NULLIF(R.request_by,''), NULLIF(R.indentor,''), NULLIF(R.dept,''), '-') AS issue_to,
                   R.dept, R.issue_type,
                   COALESCE(P.name, NULLIF(D.new_product_name,''), CONCAT('Item #', D.product_id)) AS item_name,
                   CAST(COALESCE(NULLIF(D.issuequnt,''), NULLIF(D.qunt,''), '0') AS DECIMAL(12,2)) AS issue_qty,
                   COALESCE(U.name, 'Kgs') AS unit_name
            FROM indent_store_req_details D
            INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN unit U ON U.unit_id = P.unit_id
            ORDER BY R.entry_date DESC, D.details_id DESC
            LIMIT 10
        ")->result_array();

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'po_kpi' => $po_kpi,
            'pending_pos' => array_slice($pending_pos, 0, 15),
            'recent_invoices' => $recent_invoices,
            'buckets' => $cat_buckets,
            'low_stock_alerts' => array_slice($low_stock_alerts, 0, 15),
            'total_wip_kg' => round(floatval($wip_tot['w']), 2),
            'recent_issues' => $recent_issues
        );
    }

    // 2. PRODUCTION DASHBOARD (Wire Rope & Strand Output, Efficiency, Plans & Operators)
    public function get_production_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-01');
        if ($to_date === '') $to_date = date('Y-m-d');

        $this->load->model('Maintenancemodel');
        $bd_map = $this->Maintenancemodel->get_live_machine_breakdown_map();

        $entries = $this->db->query("
            SELECT A.*, M.name AS mc_name, M.process_stage AS mc_stage, M.status AS mc_status,
                   P.plan_code, P.customer_name,
                   TRIM(CONCAT(COALESCE(E.first_name,''), ' ', COALESCE(E.last_name,''))) AS op_name
            FROM production_entry A
            LEFT JOIN machine_list M ON M.mc_id = A.mc_id
            LEFT JOIN production_plan P ON P.plan_id = A.plan_id
            LEFT JOIN employee E ON E.emp_code = A.operator_id
            WHERE A.entry_date BETWEEN ? AND ?
            ORDER BY A.entry_date DESC, A.entry_id DESC
        ", array($from_date, $to_date))->result_array();

        $kpi = array(
            'total_kg' => 0.0, 'fg_kg' => 0.0, 'wip_kg' => 0.0,
            'total_mtr' => 0.0, 'total_spools' => 0, 'total_scrap' => 0.0,
            'run_hrs' => 0.0, 'down_hrs' => 0.0, 'avg_eff' => 0.0, 'entries_cnt' => count($entries),
            'shift_a_kg' => 0.0, 'shift_b_kg' => 0.0
        );
        $eff_sum = 0.0; $eff_cnt = 0;
        $by_mc = array();
        $by_op = array();
        $by_day = array();

        foreach ($entries as $e) {
            $kg = floatval($e['total_qty']);
            $mt = floatval($e['qty_in_meter']);
            $sc = floatval($e['scrap_qty']);
            $dn = floatval($e['down_time']);
            $rn = floatval($e['total_machine_runing_hrs']);
            $ef = floatval($e['eff_per']);

            $kpi['total_kg'] += $kg;
            if (($e['stock_target'] ?: 'FG') === 'FG') $kpi['fg_kg'] += $kg; else $kpi['wip_kg'] += $kg;
            $kpi['total_mtr'] += $mt;
            $kpi['total_spools'] += intval($e['no_of_spools']);
            $kpi['total_scrap'] += $sc;
            $kpi['run_hrs'] += $rn;
            $kpi['down_hrs'] += $dn;
            if (strtoupper($e['shift']) === 'A') $kpi['shift_a_kg'] += $kg; else $kpi['shift_b_kg'] += $kg;
            if ($ef > 0) { $eff_sum += $ef; $eff_cnt++; }

            $mid = intval($e['mc_id']);
            if (!isset($by_mc[$mid])) {
                $by_mc[$mid] = array(
                    'mc_id' => $mid,
                    'mc_name' => $e['mc_name'] ?: ('M/C #' . $mid),
                    'stage' => $e['mc_stage'] ?: '',
                    'kg' => 0.0, 'mtr' => 0.0, 'scrap' => 0.0, 'down' => 0.0,
                    'eff_sum' => 0.0, 'eff_cnt' => 0, 'runs' => 0
                );
            }
            $by_mc[$mid]['kg'] += $kg;
            $by_mc[$mid]['mtr'] += $mt;
            $by_mc[$mid]['scrap'] += $sc;
            $by_mc[$mid]['down'] += $dn;
            $by_mc[$mid]['runs']++;
            if ($ef > 0) { $by_mc[$mid]['eff_sum'] += $ef; $by_mc[$mid]['eff_cnt']++; }

            $op = trim($e['op_name']) ?: ($e['operator_id'] ?: 'Unassigned');
            if (!isset($by_op[$op])) {
                $by_op[$op] = array('name' => $op, 'runs' => 0, 'kg' => 0.0, 'mtr' => 0.0, 'scrap' => 0.0, 'eff_sum' => 0.0, 'eff_cnt' => 0);
            }
            $by_op[$op]['runs']++;
            $by_op[$op]['kg'] += $kg;
            $by_op[$op]['mtr'] += $mt;
            $by_op[$op]['scrap'] += $sc;
            if ($ef > 0) { $by_op[$op]['eff_sum'] += $ef; $by_op[$op]['eff_cnt']++; }

            $dk = $e['entry_date'];
            if (!isset($by_day[$dk])) $by_day[$dk] = array('date' => $dk, 'kg' => 0.0, 'mtr' => 0.0);
            $by_day[$dk]['kg'] += $kg;
            $by_day[$dk]['mtr'] += $mt;
        }
        $kpi['avg_eff'] = ($eff_cnt > 0) ? round($eff_sum / $eff_cnt, 1) : 0;
        $kpi['scrap_pct'] = (($kpi['total_kg'] + $kpi['total_scrap']) > 0) ? round(($kpi['total_scrap'] / ($kpi['total_kg'] + $kpi['total_scrap'])) * 100, 2) : 0;

        foreach ($by_mc as &$m) { $m['avg_eff'] = ($m['eff_cnt'] > 0) ? round($m['eff_sum'] / $m['eff_cnt'], 1) : 0; }
        unset($m);
        usort($by_mc, function($a, $b) { return ($b['kg'] > $a['kg']) ? 1 : -1; });

        foreach ($by_op as &$o) { $o['avg_eff'] = ($o['eff_cnt'] > 0) ? round($o['eff_sum'] / $o['eff_cnt'], 1) : 0; }
        unset($o);
        usort($by_op, function($a, $b) { return ($b['kg'] > $a['kg']) ? 1 : -1; });

        ksort($by_day);

        // Active Production Plans
        $active_plans = $this->db->query("
            SELECT P.*, G.name AS grade_name, PI.name AS in_name
            FROM production_plan P
            LEFT JOIN product_grade G ON G.id = P.grade_id
            LEFT JOIN product PI ON PI.product_id = P.in_product_id
            WHERE P.status NOT IN ('Completed', 'Cancelled')
            ORDER BY FIELD(P.priority, 'Urgent', 'High', 'Normal', 'Low'), P.due_date ASC, P.plan_id DESC
            LIMIT 15
        ")->result_array();

        $plan_target = 0.0; $plan_done = 0.0;
        foreach ($active_plans as $ap) {
            $plan_target += floatval($ap['target_qty']);
            $plan_done += floatval($ap['produced_qty']);
        }
        $kpi['active_plans_cnt'] = count($active_plans);
        $kpi['plan_target_kg'] = $plan_target;
        $kpi['plan_done_kg'] = $plan_done;
        $kpi['plan_pct'] = ($plan_target > 0) ? min(100, round(($plan_done / $plan_target) * 100, 1)) : 0;

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'kpi' => $kpi,
            'by_mc' => $by_mc,
            'by_op' => $by_op,
            'by_day' => array_values($by_day),
            'active_plans' => $active_plans,
            'bd_map' => $bd_map
        );
    }

    // 3. DISPATCH & FG STOCK DASHBOARD
    public function get_dispatch_fg_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-01');
        if ($to_date === '') $to_date = date('Y-m-d');

        $this->load->model('Dispatchmodel');
        $demand = $this->Dispatchmodel->get_order_demand_dashboard(true);

        // Dispatched KPIs in selected period
        $d_sum = $this->db->query("
            SELECT COUNT(DISTINCT D.dispatch_id) AS bills_cnt,
                   COALESCE(SUM(CAST(D.grandtotal2 AS DECIMAL(15,2))), 0) AS grand_amt,
                   COALESCE(SUM(CAST(D.total AS DECIMAL(15,2))), 0) AS taxable_amt
            FROM dispatch D
            WHERE D.entry_date BETWEEN ? AND ?
              AND D.is_it_cancel = '0'
        ", array($from_date, $to_date))->row_array();

        $d_wt = $this->db->query("
            SELECT COALESCE(SUM(CAST(DD.qty AS DECIMAL(12,2))), 0) AS net_kg,
                   COALESCE(SUM(DD.gross_weight), 0) AS gross_kg,
                   COALESCE(SUM(CAST(COALESCE(NULLIF(DD.package_no,''),'0') AS UNSIGNED)), 0) AS reels
            FROM dispatch_details DD
            INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id
            WHERE D.entry_date BETWEEN ? AND ?
              AND D.is_it_cancel = '0'
        ", array($from_date, $to_date))->row_array();

        // Total FG Ready Stock across warehouse
        $fg_rows = $this->db->query("
            SELECT S.product_id, S.grade_id,
                   COALESCE(P.name, S.spec_label, CONCAT('FG #', S.product_id)) AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(SUM(GREATEST(0, S.weight)), 0) AS fg_kg,
                   COALESCE(SUM(GREATEST(0, S.no_of_coils)), 0) AS reels
            FROM stock S
            LEFT JOIN product P ON P.product_id = S.product_id
            LEFT JOIN product_grade G ON G.id = S.grade_id
            WHERE S.stock_dept = 'FG' AND S.weight > 0
            GROUP BY S.product_id, S.grade_id, S.spec_label
            ORDER BY fg_kg DESC
        ")->result_array();

        $total_fg_kg = 0.0;
        foreach ($fg_rows as $fr) $total_fg_kg += floatval($fr['fg_kg']);

        $total_pending_kg = 0.0; $total_shortage_kg = 0.0; $urgent_cnt = 0;
        foreach ($demand['product_summary'] as $ps) {
            $total_pending_kg += floatval($ps['total_pending_qty']);
            $total_shortage_kg += floatval($ps['net_shortage_kg']);
        }
        foreach ($demand['customer_queue'] as $cq) {
            if ($cq['priority'] === 'Urgent' || (!empty($cq['to_date']) && $cq['to_date'] < date('Y-m-d'))) {
                $urgent_cnt++;
            }
        }

        // Top Customers Dispatched in period
        $top_customers = $this->db->query("
            SELECT C.name AS cname, COUNT(DISTINCT D.dispatch_id) AS bills,
                   COALESCE(SUM(CAST(D.grandtotal2 AS DECIMAL(15,2))), 0) AS amt,
                   COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2))) FROM dispatch_details DD INNER JOIN dispatch D2 ON D2.dispatch_id = DD.dispatch_id WHERE D2.customer_id = D.customer_id AND D2.is_it_cancel='0' AND D2.entry_date BETWEEN ? AND ?), 0) AS kg
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            WHERE D.entry_date BETWEEN ? AND ? AND D.is_it_cancel = '0'
            GROUP BY D.customer_id
            ORDER BY amt DESC
            LIMIT 8
        ", array($from_date, $to_date, $from_date, $to_date))->result_array();

        // Recent Dispatch Invoices
        $recent_dispatches = $this->db->query("
            SELECT D.dispatch_id, D.dispatch_no, D.entry_date, D.vehicle_no, D.transporter_name, D.grandtotal2, D.is_it_cancel,
                   C.name AS cname,
                   COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2))) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id), 0) AS net_kg
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            ORDER BY D.entry_date DESC, D.dispatch_id DESC
            LIMIT 10
        ")->result_array();

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'kpi' => array(
                'bills_cnt' => intval($d_sum['bills_cnt']),
                'grand_amt' => floatval($d_sum['grand_amt']),
                'taxable_amt' => floatval($d_sum['taxable_amt']),
                'net_kg' => floatval($d_wt['net_kg']),
                'gross_kg' => floatval($d_wt['gross_kg']),
                'reels' => intval($d_wt['reels']),
                'total_fg_kg' => round($total_fg_kg, 2),
                'total_pending_kg' => round($total_pending_kg, 2),
                'total_shortage_kg' => round($total_shortage_kg, 2),
                'urgent_cnt' => $urgent_cnt
            ),
            'fg_stock_rows' => $fg_rows,
            'product_demand' => $demand['product_summary'],
            'customer_queue' => array_slice($demand['customer_queue'], 0, 10),
            'top_customers' => $top_customers,
            'recent_dispatches' => $recent_dispatches
        );
    }

    // 4. MACHINE & MAINTENANCE HEALTH DASHBOARD
    public function get_machine_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-01');
        if ($to_date === '') $to_date = date('Y-m-d');

        $this->load->model('Maintenancemodel');
        $bd_map = $this->Maintenancemodel->get_live_machine_breakdown_map();

        $machines = $this->db->query("
            SELECT A.mc_id, A.name, A.type, A.process_stage, A.status, A.no_of_bobbins, A.supported_constructions,
                   COALESCE((SELECT SUM(E.total_qty) FROM production_entry E WHERE E.mc_id = A.mc_id AND E.entry_date BETWEEN ? AND ?), 0) AS month_kg,
                   COALESCE((SELECT AVG(NULLIF(E.eff_per, 0)) FROM production_entry E WHERE E.mc_id = A.mc_id AND E.entry_date BETWEEN ? AND ?), 0) AS month_eff
            FROM machine_list A
            WHERE A.status != 'Rejected'
            ORDER BY FIELD(A.process_stage, 'Stranding', 'Rope Closing', 'Bobbin Winding', 'Rewinding / Packing', 'Testing / QC', 'Utility / Auxiliary'), A.name ASC
        ", array($from_date, $to_date, $from_date, $to_date))->result_array();

        $open_bds = $this->db->query("
            SELECT A.*, M.name AS mname, M.process_stage
            FROM maint_problem A
            LEFT JOIN machine_list M ON M.mc_id = CAST(A.mc_no AS UNSIGNED)
            WHERE A.active IN ('Pending', 'Under Process', 'Waiting for Spare')
            ORDER BY FIELD(A.priority, 'Urgent', 'High', 'Medium', 'Low'), A.break_down_date ASC
        ")->result_array();

        $period_bds = $this->db->query("
            SELECT A.maint_problem_id, A.type2, A.active, A.breakdown_total_time_in_min, A.total_cost, A.parts_cost, A.break_down_date, A.break_down_time
            FROM maint_problem A
            WHERE A.active != 'Canceled'
              AND (A.active IN ('Pending', 'Under Process', 'Waiting for Spare') OR A.break_down_date BETWEEN ? AND ?)
        ", array($from_date, $to_date))->result_array();

        $recent_parts = $this->db->query("
            SELECT P.*, M.name AS mname, B.break_down_date, B.problem
            FROM maint_breakdown_parts P
            INNER JOIN maint_problem B ON B.maint_problem_id = P.maint_problem_id
            LEFT JOIN machine_list M ON M.mc_id = CAST(B.mc_no AS UNSIGNED)
            ORDER BY P.id DESC
            LIMIT 12
        ")->result_array();

        $total_mc = count($machines);
        $down_mc = 0; $working_mc = 0;
        foreach ($machines as $m) {
            $mid = intval($m['mc_id']);
            $bi = isset($bd_map[$mid]) ? $bd_map[$mid] : null;
            if (($bi && $bi['has_full_stop']) || $m['status'] === 'Under Maintenance') $down_mc++;
            else $working_mc++;
        }

        $now_ts = time();
        $tot_mins = 0; $tot_cost = 0.0; $cat_split = array('MBD' => 0, 'EBD' => 0, 'Other' => 0);
        foreach ($period_bds as $b) {
            $is_o = in_array($b['active'], array('Pending', 'Under Process', 'Waiting for Spare'), true);
            if ($is_o) {
                $ts = strtotime($b['break_down_date'] . ' ' . ($b['break_down_time'] ?: '00:00:00'));
                if ($ts && $now_ts > $ts) $tot_mins += (int)round(($now_ts - $ts) / 60);
            } else {
                $tot_mins += intval($b['breakdown_total_time_in_min']);
            }
            $tot_cost += floatval($b['total_cost']);
            $c = strtoupper(trim($b['type2']));
            if ($c === 'MBD') $cat_split['MBD']++;
            elseif ($c === 'EBD') $cat_split['EBD']++;
            else $cat_split['Other']++;
        }
        $avail_pct = ($total_mc > 0) ? round(($working_mc / $total_mc) * 100, 1) : 100;
        $mttr_hrs = (count($period_bds) > 0) ? round(($tot_mins / count($period_bds)) / 60, 1) : 0;

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'kpi' => array(
                'total_mc' => $total_mc,
                'working_mc' => $working_mc,
                'down_mc' => $down_mc,
                'avail_pct' => $avail_pct,
                'open_bds_cnt' => count($open_bds),
                'period_bds_cnt' => count($period_bds),
                'downtime_hrs' => round($tot_mins / 60, 1),
                'total_cost' => round($tot_cost, 2),
                'mttr_hrs' => $mttr_hrs
            ),
            'machines' => $machines,
            'bd_map' => $bd_map,
            'open_bds' => $open_bds,
            'cat_split' => $cat_split,
            'recent_parts' => $recent_parts
        );
    }

    // 5. EXECUTIVE MASTER FACTORY OVERVIEW (All Modules in 1 Screen)
    public function get_factory_master_dashboard()
    {
        $fdate = date('Y-m-01');
        $tdate = date('Y-m-d');

        $po_store = $this->get_po_store_dashboard($fdate, $tdate);
        $prod     = $this->get_production_dashboard($fdate, $tdate);
        $disp     = $this->get_dispatch_fg_dashboard($fdate, $tdate);
        $mach     = $this->get_machine_dashboard($fdate, $tdate);

        $this->load->model('account/Account_model', 'Acc');
        $cb = $this->Acc->get_cash_bank_balances();
        $net_cash = 0.0;
        foreach ($cb as $r) $net_cash += floatval($r['balance']);
        $pl = $this->Acc->get_profit_loss();
        $fin_m = $this->Acc->get_financial_metrics();

        $emp_row = $this->db->query("SELECT COUNT(*) AS cnt FROM employee WHERE status = 'Active'")->row_array();

        return array(
            'period_label' => date('01 M Y') . ' — ' . date('d M Y'),
            'po_store' => $po_store,
            'prod' => $prod,
            'disp' => $disp,
            'mach' => $mach,
            'acc' => array(
                'net_cash' => $net_cash,
                'net_profit' => floatval($pl['net_profit']),
                'receivables' => floatval(isset($fin_m['total_receivables']) ? $fin_m['total_receivables'] : 0),
                'payables' => floatval(isset($fin_m['total_payables']) ? $fin_m['total_payables'] : 0)
            ),
            'active_employees' => intval($emp_row['cnt'])
        );
    }
}
