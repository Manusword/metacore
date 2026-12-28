<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboardmodel extends CI_Model
{
    // 1. PO, STORE & STOCK DASHBOARD (RM, Consumable, Other + WIP Wire)
    public function get_po_store_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '') $to_date = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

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
        // Use product.purchase_rate if > 0, else fallback to latest Purchase Invoice price, else latest PO price
        $prod_rows = $this->db->query("
            SELECT P.product_id, P.name, P.size, P.hsn_code, P.product_type, P.reorder,
                   COALESCE(
                       NULLIF(P.purchase_rate, 0),
                       (SELECT CAST(NULLIF(D.price,'') AS DECIMAL(12,2)) FROM product_invoice_entry_details D INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id WHERE D.product_id = P.product_id AND I.status = 'Active' AND CAST(COALESCE(NULLIF(D.price,''),'0') AS DECIMAL(12,2)) > 0 ORDER BY I.invoice_date DESC, D.details_id DESC LIMIT 1),
                       (SELECT CAST(NULLIF(PD.rate,'') AS DECIMAL(12,2)) FROM po_entry_details PD INNER JOIN po_entry PE ON PE.po_id = PD.po_entry_id WHERE PD.product_id = P.product_id AND PE.status = 'Active' AND CAST(COALESCE(NULLIF(PD.rate,''),'0') AS DECIMAL(12,2)) > 0 ORDER BY PE.po_date DESC, PD.po_entry_details_id DESC LIMIT 1),
                       0
                   ) AS purchase_rate,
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

        // Daily PO Value vs GRN Received vs Store Issue Trend (for ApexCharts)
        $po_by_dt = array();
        $pdt_rows = $this->db->query("
            SELECT po_date AS dt, COUNT(*) AS cnt, COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))), 0) AS amt
            FROM po_entry
            WHERE status = 'Active' AND po_date BETWEEN ? AND ?
            GROUP BY po_date
        ", array($from_date, $to_date))->result_array();
        foreach ($pdt_rows as $r) $po_by_dt[$r['dt']] = $r;

        $grn_by_dt = array();
        $gdt_rows = $this->db->query("
            SELECT invoice_date AS dt, COUNT(*) AS cnt, COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))), 0) AS amt
            FROM product_invoice_entry
            WHERE status = 'Active' AND invoice_date BETWEEN ? AND ?
            GROUP BY invoice_date
        ", array($from_date, $to_date))->result_array();
        foreach ($gdt_rows as $r) $grn_by_dt[$r['dt']] = $r;

        $iss_by_dt = array();
        $idt_rows = $this->db->query("
            SELECT R.entry_date AS dt,
                   COALESCE(SUM(CAST(COALESCE(NULLIF(D.issuequnt,''), NULLIF(D.qunt,''), '0') AS DECIMAL(12,2))), 0) AS qty
            FROM indent_store_req_details D
            INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
            WHERE R.entry_date BETWEEN ? AND ?
            GROUP BY R.entry_date
        ", array($from_date, $to_date))->result_array();
        foreach ($idt_rows as $r) $iss_by_dt[$r['dt']] = floatval($r['qty']);

        $daily_trend = array();
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $daily_trend[] = array(
                'date'      => $dt,
                'label'     => date('d M', $cur_ts),
                'po_amt'    => isset($po_by_dt[$dt]) ? round(floatval($po_by_dt[$dt]['amt']), 0) : 0,
                'po_cnt'    => isset($po_by_dt[$dt]) ? intval($po_by_dt[$dt]['cnt']) : 0,
                'grn_amt'   => isset($grn_by_dt[$dt]) ? round(floatval($grn_by_dt[$dt]['amt']), 0) : 0,
                'grn_cnt'   => isset($grn_by_dt[$dt]) ? intval($grn_by_dt[$dt]['cnt']) : 0,
                'issue_qty' => isset($iss_by_dt[$dt]) ? round(floatval($iss_by_dt[$dt]), 1) : 0,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }

        // Top Suppliers by PO / Purchase Value
        $top_suppliers = $this->db->query("
            SELECT COALESCE(NULLIF(S.name,''), P.s_name, 'Supplier') AS supplier_name,
                   COUNT(DISTINCT P.po_id) AS po_cnt,
                   COALESCE(SUM(CAST(COALESCE(NULLIF(P.grandtotal,''),'0') AS DECIMAL(15,2))), 0) AS po_amt
            FROM po_entry P
            LEFT JOIN supplier S ON S.id = P.supplier_id
            WHERE P.status = 'Active'
            GROUP BY supplier_name
            ORDER BY po_amt DESC
            LIMIT 8
        ")->result_array();

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'days_span' => count($daily_trend),
            'po_kpi' => $po_kpi,
            'pending_pos' => array_slice($pending_pos, 0, 15),
            'recent_invoices' => $recent_invoices,
            'buckets' => $cat_buckets,
            'low_stock_alerts' => array_slice($low_stock_alerts, 0, 15),
            'total_wip_kg' => round(floatval($wip_tot['w']), 2),
            'recent_issues' => $recent_issues,
            'daily_trend' => $daily_trend,
            'top_suppliers' => $top_suppliers
        );
    }

    // 2. PRODUCTION DASHBOARD (Wire Rope & Strand Output, Efficiency, Plans & Operators)
    public function get_production_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '') $to_date = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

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
        $run_scrap_kg = round($kpi['total_scrap'], 2);

        // Fetch dedicated Scrap Yard Entries (scrap_entry) in same date range
        $yard_scrap_kg = 0.0;
        $ss_scrap_kg   = 0.0;
        $gi_scrap_kg   = 0.0;
        $scrap_est_val = 0.0;
        $scrap_by_reason = array();
        $recent_scrap    = array();

        // Count SS/GI from production_entry scrap too
        foreach ($entries as $e) {
            $sc = floatval($e['scrap_qty']);
            if ($sc > 0) {
                if (stripos((string)($e['material_grade'] ?? ''), 'SS') !== false) $ss_scrap_kg += $sc;
                else $gi_scrap_kg += $sc;
            }
        }

        if ($this->db->table_exists('scrap_entry')) {
            $srows = $this->db->query("
                SELECT S.*, M.name AS mc_name, G.name AS grade_name, P.plan_code
                FROM scrap_entry S
                LEFT JOIN machine_list M ON M.mc_id = S.mc_no
                LEFT JOIN product_grade G ON G.id = S.grade
                LEFT JOIN production_plan P ON P.plan_id = S.plan_id
                WHERE S.entry_date BETWEEN ? AND ?
                ORDER BY S.entry_date DESC, S.scrap_id DESC
            ", array($from_date, $to_date))->result_array();

            foreach ($srows as $sr) {
                $tk = floatval($sr['total_scrap']);
                $yard_scrap_kg += $tk;
                $scrap_est_val += floatval($sr['est_value']);
                if (strtoupper((string)$sr['material_type']) === 'SS') $ss_scrap_kg += $tk;
                else $gi_scrap_kg += $tk;

                $rcat = !empty($sr['scrap_category']) ? $sr['scrap_category'] : 'Other';
                if (!isset($scrap_by_reason[$rcat])) $scrap_by_reason[$rcat] = 0.0;
                $scrap_by_reason[$rcat] = round($scrap_by_reason[$rcat] + $tk, 2);

                // Also add yard scrap into machine-wise map if machine exists
                $smid = intval($sr['mc_no']);
                if ($smid > 0 && isset($by_mc[$smid])) {
                    $by_mc[$smid]['scrap'] += $tk;
                }
            }
            arsort($scrap_by_reason);
            $recent_scrap = array_slice($srows, 0, 8);
        }

        $kpi['run_scrap_kg']      = $run_scrap_kg;
        $kpi['yard_scrap_kg']     = round($yard_scrap_kg, 2);
        $kpi['total_scrap']       = round($run_scrap_kg + $yard_scrap_kg, 2);
        $kpi['ss_scrap_kg']       = round($ss_scrap_kg, 2);
        $kpi['gi_scrap_kg']       = round($gi_scrap_kg, 2);
        $kpi['scrap_est_val']     = round($scrap_est_val, 2);
        $kpi['scrap_entries_cnt'] = count($recent_scrap);
        $kpi['scrap_pct']         = (($kpi['total_kg'] + $kpi['total_scrap']) > 0) ? round(($kpi['total_scrap'] / ($kpi['total_kg'] + $kpi['total_scrap'])) * 100, 2) : 0;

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

        // Build continuous daily series (FG vs WIP vs Scrap + Avg Eff) + Material Split (SS vs GI) + Top Products
        $day_map = array();
        $mat_split = array('SS' => 0.0, 'GI' => 0.0);
        $prod_mix = array();
        foreach ($entries as $e) {
            $dk = $e['entry_date'];
            if (!isset($day_map[$dk])) {
                $day_map[$dk] = array('fg_kg' => 0.0, 'wip_kg' => 0.0, 'scrap_kg' => 0.0, 'mtr' => 0.0, 'eff_sum' => 0.0, 'eff_cnt' => 0);
            }
            $kg = floatval($e['total_qty']);
            if (($e['stock_target'] ?: 'FG') === 'FG') $day_map[$dk]['fg_kg'] += $kg;
            else $day_map[$dk]['wip_kg'] += $kg;
            $day_map[$dk]['scrap_kg'] += floatval($e['scrap_qty']);
            $day_map[$dk]['mtr'] += floatval($e['qty_in_meter']);
            if (floatval($e['eff_per']) > 0) {
                $day_map[$dk]['eff_sum'] += floatval($e['eff_per']);
                $day_map[$dk]['eff_cnt']++;
            }
            $mg = strtoupper((string)($e['material_grade'] ?? ''));
            if (strpos($mg, 'SS') !== false || strpos($mg, '304') !== false) $mat_split['SS'] += $kg;
            else $mat_split['GI'] += $kg;

            $pname = trim((string)($e['spec_label'] ?? ''));
            if ($pname === '') {
                $pname = trim(($e['size'] ?? '') . ' ' . ($e['construction'] ?? '') . ' ' . ($e['material_grade'] ?? ''));
            }
            if ($pname === '') $pname = 'Wire Rope / Strand';
            if (!isset($prod_mix[$pname])) $prod_mix[$pname] = array('name' => $pname, 'kg' => 0.0, 'mtr' => 0.0, 'spools' => 0);
            $prod_mix[$pname]['kg'] += $kg;
            $prod_mix[$pname]['mtr'] += floatval($e['qty_in_meter']);
            $prod_mix[$pname]['spools'] += intval($e['no_of_spools']);
        }
        // Include scrap_entry daily totals in daily_series
        if (!empty($srows)) {
            foreach ($srows as $sr) {
                $dk = $sr['entry_date'];
                if (!isset($day_map[$dk])) {
                    $day_map[$dk] = array('fg_kg' => 0.0, 'wip_kg' => 0.0, 'scrap_kg' => 0.0, 'mtr' => 0.0, 'eff_sum' => 0.0, 'eff_cnt' => 0);
                }
                $day_map[$dk]['scrap_kg'] += floatval($sr['total_scrap']);
            }
        }
        $daily_series = array();
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $dm = $day_map[$dt] ?? null;
            $fg = $dm ? round($dm['fg_kg'], 1) : 0.0;
            $wp = $dm ? round($dm['wip_kg'], 1) : 0.0;
            $sc_d = $dm ? round($dm['scrap_kg'], 2) : 0.0;
            $eff_d = ($dm && $dm['eff_cnt'] > 0) ? round($dm['eff_sum'] / $dm['eff_cnt'], 1) : 0.0;
            $qual_d = ($fg + $wp + $sc_d) > 0 ? round((($fg + $wp) / ($fg + $wp + $sc_d)) * 100, 1) : 100.0;
            $oee_d = (($fg + $wp) > 0) ? round((($eff_d > 0 ? min(100, $eff_d) : 80.0) * $qual_d) / 100.0, 1) : 0.0;
            $daily_series[] = array(
                'date'     => $dt,
                'label'    => date('d M', $cur_ts),
                'fg_kg'    => $fg,
                'wip_kg'   => $wp,
                'total_kg' => round($fg + $wp, 1),
                'scrap_kg' => $sc_d,
                'mtr'      => $dm ? round($dm['mtr'], 0) : 0,
                'avg_eff'  => $eff_d,
                'oee_pct'  => $oee_d,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }
        usort($prod_mix, function($a, $b) { return ($b['kg'] <=> $a['kg']); });

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'days_span' => count($daily_series),
            'kpi' => $kpi,
            'by_mc' => $by_mc,
            'by_op' => $by_op,
            'by_day' => array_values($by_day),
            'daily_series' => $daily_series,
            'mat_split' => array('SS' => round($mat_split['SS'], 1), 'GI' => round($mat_split['GI'], 1)),
            'prod_mix' => array_slice($prod_mix, 0, 8),
            'scrap_by_reason' => $scrap_by_reason,
            'recent_scrap' => $recent_scrap,
            'active_plans' => $active_plans,
            'bd_map' => $bd_map
        );
    }

    // 3. DISPATCH & FG STOCK DASHBOARD
    public function get_dispatch_fg_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '') $to_date = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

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

        // Daily Dispatch Trend (Net Kg & Revenue) for ApexCharts
        $disp_dt_rows = $this->db->query("
            SELECT D.entry_date AS dt,
                   COUNT(DISTINCT D.dispatch_id) AS bills_cnt,
                   COALESCE(SUM(CAST(D.grandtotal2 AS DECIMAL(15,2))), 0) AS grand_amt,
                   COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2))) FROM dispatch_details DD INNER JOIN dispatch D2 ON D2.dispatch_id = DD.dispatch_id WHERE D2.entry_date = D.entry_date AND D2.is_it_cancel = '0'), 0) AS net_kg
            FROM dispatch D
            WHERE D.entry_date BETWEEN ? AND ? AND D.is_it_cancel = '0'
            GROUP BY D.entry_date
        ", array($from_date, $to_date))->result_array();
        $ddt_map = array();
        foreach ($disp_dt_rows as $r) $ddt_map[$r['dt']] = $r;

        $daily_series = array();
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $r  = $ddt_map[$dt] ?? null;
            $daily_series[] = array(
                'date'      => $dt,
                'label'     => date('d M', $cur_ts),
                'bills_cnt' => $r ? intval($r['bills_cnt']) : 0,
                'net_kg'    => $r ? round(floatval($r['net_kg']), 1) : 0.0,
                'grand_amt' => $r ? round(floatval($r['grand_amt']), 0) : 0,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }

        // Order Fulfillment coverage split
        $cov_fg = 0.0; $cov_plan = 0.0; $cov_short = 0.0;
        foreach ($demand['product_summary'] as $ps) {
            $pend = floatval($ps['total_pending_qty'] ?? 0);
            $fg   = min($pend, floatval($ps['fg_stock_kg'] ?? ($ps['fg_ready_kg'] ?? 0)));
            $rem1 = max(0, $pend - $fg);
            $pl   = min($rem1, floatval($ps['active_plan_rem_kg'] ?? ($ps['planned_remaining_kg'] ?? 0)));
            $sh   = max(0, floatval($ps['net_shortage_kg'] ?? 0));
            $cov_fg    += $fg;
            $cov_plan  += $pl;
            $cov_short += $sh;
        }

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'days_span' => count($daily_series),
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
            'daily_series' => $daily_series,
            'fulfillment_split' => array(
                'fg_ready'    => round($cov_fg, 1),
                'in_plan'     => round($cov_plan, 1),
                'net_shortage'=> round($cov_short, 1)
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
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '') $to_date = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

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
            SELECT A.maint_problem_id, A.mc_no, A.type2, A.active, A.breakdown_total_time_in_min, A.total_cost, A.parts_cost, A.break_down_date, A.break_down_time,
                   COALESCE(M.name, CONCAT('M/C #', A.mc_no)) AS mname
            FROM maint_problem A
            LEFT JOIN machine_list M ON M.mc_id = CAST(A.mc_no AS UNSIGNED)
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
        $bd_by_dt = array();
        $mc_bd_map = array();
        foreach ($period_bds as $b) {
            $is_o = in_array($b['active'], array('Pending', 'Under Process', 'Waiting for Spare'), true);
            $bmins = 0;
            if ($is_o) {
                $ts = strtotime($b['break_down_date'] . ' ' . ($b['break_down_time'] ?: '00:00:00'));
                if ($ts && $now_ts > $ts) $bmins = (int)round(($now_ts - $ts) / 60);
            } else {
                $bmins = intval($b['breakdown_total_time_in_min']);
            }
            $tot_mins += $bmins;
            $bcost = floatval($b['total_cost']);
            $tot_cost += $bcost;
            $c = strtoupper(trim($b['type2']));
            if ($c === 'MBD') $cat_split['MBD']++;
            elseif ($c === 'EBD') $cat_split['EBD']++;
            else $cat_split['Other']++;

            $bdt = $b['break_down_date'];
            if (!isset($bd_by_dt[$bdt])) $bd_by_dt[$bdt] = array('cnt' => 0, 'mins' => 0, 'cost' => 0.0);
            $bd_by_dt[$bdt]['cnt']++;
            $bd_by_dt[$bdt]['mins'] += $bmins;
            $bd_by_dt[$bdt]['cost'] += $bcost;

            $mname = $b['mname'] ?: ('M/C #' . $b['mc_no']);
            if (!isset($mc_bd_map[$mname])) $mc_bd_map[$mname] = array('name' => $mname, 'cnt' => 0, 'hrs' => 0.0, 'cost' => 0.0);
            $mc_bd_map[$mname]['cnt']++;
            $mc_bd_map[$mname]['hrs'] = round($mc_bd_map[$mname]['hrs'] + ($bmins / 60), 1);
            $mc_bd_map[$mname]['cost'] = round($mc_bd_map[$mname]['cost'] + $bcost, 0);
        }
        $avail_pct = ($total_mc > 0) ? round(($working_mc / $total_mc) * 100, 1) : 100;
        $mttr_hrs = (count($period_bds) > 0) ? round(($tot_mins / count($period_bds)) / 60, 1) : 0;

        $daily_series = array();
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $r  = $bd_by_dt[$dt] ?? null;
            $daily_series[] = array(
                'date'     => $dt,
                'label'    => date('d M', $cur_ts),
                'bd_cnt'   => $r ? intval($r['cnt']) : 0,
                'down_hrs' => $r ? round($r['mins'] / 60, 1) : 0.0,
                'cost'     => $r ? round($r['cost'], 0) : 0,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }
        $mc_downtime = array_values($mc_bd_map);
        usort($mc_downtime, function($a, $b) { return $b['hrs'] <=> $a['hrs']; });

        $stage_counts = array();
        foreach ($machines as $m) {
            $st = $m['process_stage'] ?: 'Other';
            if (!isset($stage_counts[$st])) $stage_counts[$st] = 0;
            $stage_counts[$st]++;
        }

        return array(
            'from_date' => $from_date,
            'to_date' => $to_date,
            'days_span' => count($daily_series),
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
            'daily_series' => $daily_series,
            'mc_downtime' => array_slice($mc_downtime, 0, 10),
            'stage_counts' => $stage_counts,
            'machines' => $machines,
            'bd_map' => $bd_map,
            'open_bds' => $open_bds,
            'cat_split' => $cat_split,
            'recent_parts' => $recent_parts
        );
    }

    // 5. EXECUTIVE MASTER FACTORY OVERVIEW (All Modules in 1 Screen)
    public function get_factory_master_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '') $to_date = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

        $po_store = $this->get_po_store_dashboard($from_date, $to_date);
        $prod     = $this->get_production_dashboard($from_date, $to_date);
        $disp     = $this->get_dispatch_fg_dashboard($from_date, $to_date);
        $mach     = $this->get_machine_dashboard($from_date, $to_date);
        $energy   = $this->get_energy_dashboard($from_date, $to_date);
        $returns  = $this->get_returns_control_dashboard();

        $this->load->model('account/Account_model', 'Acc');
        $cb = $this->Acc->get_cash_bank_balances();
        $net_cash = 0.0;
        foreach ($cb as $r) $net_cash += floatval($r['balance']);
        $pl = $this->Acc->get_profit_loss();
        $fin_m = $this->Acc->get_financial_metrics();

        $emp_row = $this->db->query("SELECT COUNT(*) AS cnt FROM employee WHERE status = 'Active'")->row_array();

        // Build unified Daily Factory Pulse (Production Kg vs Dispatch Kg vs Gate Energy kWh vs Scrap Kg)
        $e_map = array();
        foreach (($energy['daily_series'] ?? array()) as $er) $e_map[$er['date']] = $er;
        $p_map = array();
        foreach (($prod['daily_series'] ?? array()) as $pr) $p_map[$pr['date']] = $pr;
        $d_map = array();
        foreach (($disp['daily_series'] ?? array()) as $dr) $d_map[$dr['date']] = $dr;
        $m_map = array();
        foreach (($mach['daily_series'] ?? array()) as $mr) $m_map[$mr['date']] = $mr;

        $daily_pulse = array();
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $daily_pulse[] = array(
                'date'        => $dt,
                'label'       => date('d M', $cur_ts),
                'prod_kg'     => isset($p_map[$dt]) ? floatval($p_map[$dt]['total_kg']) : 0.0,
                'scrap_kg'    => isset($p_map[$dt]) ? floatval($p_map[$dt]['scrap_kg']) : 0.0,
                'dispatch_kg' => isset($d_map[$dt]) ? floatval($d_map[$dt]['net_kg']) : 0.0,
                'dispatch_rs' => isset($d_map[$dt]) ? floatval($d_map[$dt]['grand_amt']) : 0.0,
                'energy_kwh'  => isset($e_map[$dt]) ? floatval($e_map[$dt]['kwh']) : 0.0,
                'bd_cnt'      => isset($m_map[$dt]) ? intval($m_map[$dt]['bd_cnt']) : 0,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }

        // ISO 9001:2015 Risks, Opportunities & Quality Objectives Snapshot
        $iso_summary = array(
            'obj_on_track' => 0, 'obj_achieved' => 0, 'obj_at_risk' => 0,
            'risk_high' => 0, 'risk_med' => 0, 'risk_low' => 0,
            'top_risks' => array(),
        );
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        if ($this->db->table_exists('iso_objectives')) {
            $ores = $this->db->query("SELECT status, COUNT(*) AS c FROM iso_objectives WHERE company_id = ? GROUP BY status", array($cid))->result_array();
            foreach ($ores as $or) {
                $st = strtolower(trim((string)$or['status']));
                if ($st === 'achieved') $iso_summary['obj_achieved'] += intval($or['c']);
                elseif ($st === 'at risk') $iso_summary['obj_at_risk'] += intval($or['c']);
                else $iso_summary['obj_on_track'] += intval($or['c']);
            }
        }
        if ($this->db->table_exists('iso_risks')) {
            $rres = $this->db->query("SELECT risk_no, process_area, impact_type, rpn_score FROM iso_risks WHERE company_id = ? AND status = 'Active' ORDER BY rpn_score DESC LIMIT 6", array($cid))->result_array();
            foreach ($rres as $rr) {
                $sc = intval($rr['rpn_score']);
                if ($sc >= 15) $iso_summary['risk_high']++;
                elseif ($sc >= 8) $iso_summary['risk_med']++;
                else $iso_summary['risk_low']++;
                $iso_summary['top_risks'][] = $rr;
            }
        }

        return array(
            'from_date'    => $from_date,
            'to_date'      => $to_date,
            'days_span'    => count($daily_pulse),
            'period_label' => date('d M Y', strtotime($from_date)) . ' — ' . date('d M Y', strtotime($to_date)),
            'po_store'     => $po_store,
            'prod'         => $prod,
            'disp'         => $disp,
            'mach'         => $mach,
            'energy'       => $energy,
            'returns_cnt'  => count($returns['action_queue'] ?? array()),
            'rgp_open_cnt' => intval($returns['rgp']['open_cnt'] ?? 0),
            'daily_pulse'  => $daily_pulse,
            'iso'          => $iso_summary,
            'acc' => array(
                'net_cash' => $net_cash,
                'net_profit' => floatval($pl['net_profit']),
                'receivables' => floatval(isset($fin_m['total_receivables']) ? $fin_m['total_receivables'] : 0),
                'payables' => floatval(isset($fin_m['total_payables']) ? $fin_m['total_payables'] : 0)
            ),
            'active_employees' => intval($emp_row['cnt'])
        );
    }

    // 6. UNIFIED PURCHASE RETURN & SALES RETURN COMMAND DASHBOARD (Stuck Items & Action Radar)
    public function get_returns_control_dashboard()
    {
        $today_ts = strtotime(date('Y-m-d'));
        $days_since = function($dt) use ($today_ts) {
            if (empty($dt) || $dt === '0000-00-00') return 0;
            $t = strtotime($dt);
            if (!$t) return 0;
            return max(0, (int)floor(($today_ts - $t) / 86400));
        };

        $action_queue = array();

        // ---------------- A. PURCHASE SIDE ----------------
        // A1. RM Invoices stuck in Incoming QC Hold (received at gate, not inspected yet)
        $pending_qc_rm = $this->db->query("
            SELECT D.details_id, D.product_invoice_entry_id AS invoice_id, D.product_id, D.net AS qty, D.price AS rate, D.amount,
                   I.invoice_no, I.invoice_date, I.product_invoice_save_date AS gate_date, I.gate_pass_no, I.supplier_id,
                   COALESCE(S.name, CONCAT('Supplier #', I.supplier_id)) AS supplier_name,
                   COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            LEFT JOIN supplier S ON S.id = I.supplier_id
            LEFT JOIN product P ON P.product_id = D.product_id
            WHERE I.status = 'Active'
              AND D.qc_check = 1
              AND NOT EXISTS (
                  SELECT 1 FROM qc_rm_inspection Q
                  WHERE Q.invoice_details_id = D.details_id AND Q.status = 'Active'
              )
            ORDER BY I.invoice_date ASC, D.details_id ASC
        ")->result_array();

        $p_qc_kg = 0.0; $p_qc_val = 0.0;
        foreach ($pending_qc_rm as &$pq) {
            $pq['age_days'] = $days_since($pq['gate_date'] ?: $pq['invoice_date']);
            $p_qc_kg  += floatval($pq['qty']);
            $p_qc_val += floatval($pq['amount']);
            $action_queue[] = array(
                'side'          => 'Purchase',
                'severity'      => $pq['age_days'] >= 3 ? 'critical' : 'high',
                'stage_label'   => 'RM QC Hold (Not in Store)',
                'ref_no'        => 'Inv ' . $pq['invoice_no'],
                'party_name'    => $pq['supplier_name'],
                'item_summary'  => $pq['product_name'],
                'qty_kg'        => floatval($pq['qty']),
                'amount'        => floatval($pq['amount']),
                'location_text' => 'Incoming QC Hold Gate' . ($pq['gate_pass_no'] ? (' • GP: ' . $pq['gate_pass_no']) : ''),
                'payment_text'  => 'Invoice Active (Store Blocked until QC)',
                'pending_since' => $pq['gate_date'] ?: $pq['invoice_date'],
                'age_days'      => $pq['age_days'],
                'action_label'  => 'Inspect RM QC',
                'action_route'  => 'Qc/rm_qc_add/0/' . intval($pq['details_id']),
            );
        }
        unset($pq);

        // A2. Rejected RM Coils (At Factory Quarantine, In Transit, Returned, Pending Settlement)
        $this->load->model('Qcmodel');
        $rej_coils = $this->Qcmodel->get_rejected_rm_list(array('return_status' => 'All'));

        $p_at_fac_cnt = 0; $p_at_fac_kg = 0.0; $p_at_fac_val = 0.0;
        $p_trans_cnt  = 0; $p_trans_kg  = 0.0;
        $p_ret_cnt    = 0; $p_ret_kg    = 0.0; $p_ret_val    = 0.0;
        $p_pend_set_cnt = 0; $p_pend_set_val = 0.0; $p_settled_val = 0.0;
        $sup_map = array();

        foreach ($rej_coils as &$rc) {
            $w   = floatval($rc['coil_weight']);
            $val = floatval($rc['calc_total']);
            $rs  = $rc['return_status'];
            $st  = !empty($rc['settlement_status']) ? $rc['settlement_status'] : 'Pending';
            $res = !empty($rc['supplier_resolution']) ? $rc['supplier_resolution'] : 'Debit Note / Adjust Payable';
            $age = $days_since(($rs === 'Returned' || $rs === 'In Transit') ? ($rc['return_date'] ?: $rc['inspection_date']) : $rc['inspection_date']);
            $rc['age_days'] = $age;

            $sn = $rc['supplier_name'];
            if (!isset($sup_map[$sn])) $sup_map[$sn] = array('name' => $sn, 'coils' => 0, 'kg' => 0.0, 'val' => 0.0, 'pending_kg' => 0.0, 'pending_val' => 0.0);
            $sup_map[$sn]['coils']++;
            $sup_map[$sn]['kg']  += $w;
            $sup_map[$sn]['val'] += $val;

            if ($rs === 'Returned') {
                $p_ret_cnt++; $p_ret_kg += $w; $p_ret_val += $val;
            } elseif ($rs === 'In Transit') {
                $p_trans_cnt++; $p_trans_kg += $w;
                $sup_map[$sn]['pending_kg'] += $w;
            } else {
                $p_at_fac_cnt++; $p_at_fac_kg += $w; $p_at_fac_val += $val;
                $sup_map[$sn]['pending_kg'] += $w;
            }

            if ($st === 'Pending') {
                $p_pend_set_cnt++; $p_pend_set_val += $val;
                $sup_map[$sn]['pending_val'] += $val;
            } else {
                $p_settled_val += $val;
            }

            // Add stuck items to Action Radar
            if ($rs !== 'Returned' && $rs !== 'In Transit') {
                $action_queue[] = array(
                    'side'          => 'Purchase',
                    'severity'      => 'critical',
                    'stage_label'   => 'Rejected RM At Factory (Return Pending)',
                    'ref_no'        => $rc['rm_qc_no'] . ' • ' . $rc['coil_no'],
                    'party_name'    => $rc['supplier_name'],
                    'item_summary'  => $rc['product_name'] . ($rc['grade_name'] ? ' (' . $rc['grade_name'] . ')' : ''),
                    'qty_kg'        => $w,
                    'amount'        => $val,
                    'location_text' => 'Factory Reject Quarantine (Held out of Store)',
                    'payment_text'  => 'No Debit Note posted yet',
                    'pending_since' => $rc['inspection_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Dispatch Return & DN',
                    'action_route'  => 'Qc/rm_reject_list',
                );
            } elseif ($rs === 'In Transit') {
                $action_queue[] = array(
                    'side'          => 'Purchase',
                    'severity'      => 'high',
                    'stage_label'   => 'RM Return In Transit to Supplier',
                    'ref_no'        => $rc['rm_qc_no'] . ' • ' . $rc['coil_no'],
                    'party_name'    => $rc['supplier_name'],
                    'item_summary'  => $rc['product_name'],
                    'qty_kg'        => $w,
                    'amount'        => $val,
                    'location_text' => 'In Transit • RGP: ' . ($rc['return_challan_no'] ?: '-'),
                    'payment_text'  => $st . ($rc['dn_voucher_no'] ? (' • ' . $rc['dn_voucher_no']) : ' • Acc DN Pending'),
                    'pending_since' => $rc['return_date'] ?: $rc['inspection_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Confirm Delivery / Settle',
                    'action_route'  => 'Qc/rm_reject_list',
                );
            } elseif ($st === 'Pending') {
                $need_lbl = ($res === 'Replacement from Supplier')
                    ? 'Replacement Material Pending'
                    : (($res === 'Refund from Supplier') ? 'Supplier Refund Pending' : 'Debit Note Voucher Pending');
                $action_queue[] = array(
                    'side'          => 'Purchase',
                    'severity'      => 'high',
                    'stage_label'   => 'Purchase Return: ' . $need_lbl,
                    'ref_no'        => $rc['rm_qc_no'] . ' • ' . $rc['coil_no'],
                    'party_name'    => $rc['supplier_name'],
                    'item_summary'  => $rc['product_name'],
                    'qty_kg'        => $w,
                    'amount'        => $val,
                    'location_text' => 'Returned to Supplier (RGP: ' . ($rc['return_challan_no'] ?: '-') . ')',
                    'payment_text'  => $res . ($rc['dn_voucher_no'] ? (' • ' . $rc['dn_voucher_no']) : ' • No Acc Voucher'),
                    'pending_since' => $rc['return_date'] ?: $rc['inspection_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Settle / Post DN',
                    'action_route'  => 'Qc/rm_reject_list',
                );
            }
        }
        unset($rc);

        // A3. Active Deviation RM Coils (On Watch)
        $dev_coils = $this->db->query("
            SELECT C.id, C.coil_no, C.coil_weight, C.deviation_note, Q.rm_qc_no, Q.invoice_no, Q.inspection_date,
                   COALESCE(S.name,'Supplier') AS supplier_name,
                   COALESCE(P.name, CONCAT('RM #', Q.product_id)) AS product_name
            FROM qc_rm_inspection_coils C
            INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            LEFT JOIN product P ON P.product_id = Q.product_id
            WHERE Q.status = 'Active' AND C.qc_decision = 'Deviation'
            ORDER BY Q.inspection_date DESC
        ")->result_array();
        $dev_kg = 0.0;
        foreach ($dev_coils as $dc) $dev_kg += floatval($dc['coil_weight']);

        // A4. Cancelled / Returned Purchase Invoices + Active invoices missing Purchase Voucher
        $cancelled_invs = $this->db->query("
            SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.grandtotal, I.status, I.voucher_id, I.update_date,
                   COALESCE(S.name,'Supplier') AS supplier_name
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            WHERE I.status IN ('Cancelled', 'Returned')
            ORDER BY I.product_invoice_entry_id DESC
            LIMIT 25
        ")->result_array();
        $canc_inv_val = 0.0;
        foreach ($cancelled_invs as $ci) $canc_inv_val += floatval($ci['grandtotal']);

        $missing_v_invs = $this->db->query("
            SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.grandtotal,
                   COALESCE(S.name,'Supplier') AS supplier_name
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            WHERE I.status = 'Active' AND (I.voucher_id IS NULL OR I.voucher_id = 0) AND CAST(I.grandtotal AS DECIMAL(14,2)) > 0
        ")->result_array();
        foreach ($missing_v_invs as $mv) {
            $action_queue[] = array(
                'side'          => 'Purchase',
                'severity'      => 'medium',
                'stage_label'   => 'Purchase Invoice Missing Acc Voucher',
                'ref_no'        => 'Inv ' . $mv['invoice_no'],
                'party_name'    => $mv['supplier_name'],
                'item_summary'  => 'Supplier Payable not posted in Accounts',
                'qty_kg'        => 0,
                'amount'        => floatval($mv['grandtotal']),
                'location_text' => 'Invoice Active in PO Register',
                'payment_text'  => 'Ledger Sync Pending',
                'pending_since' => $mv['invoice_date'],
                'age_days'      => $days_since($mv['invoice_date']),
                'action_label'  => 'Open Invoice List',
                'action_route'  => 'Po/invoice_list',
            );
        }

        // ---------------- B. SALES SIDE ----------------
        $this->load->model('Salesreturnmodel');
        $sr_data = $this->Salesreturnmodel->get_sales_return_list(array());
        $srns = isset($sr_data['rows']) ? $sr_data['rows'] : array();
        $sr_sum = isset($sr_data['summary']) ? $sr_data['summary'] : array();

        $s_at_cust_cnt = 0; $s_at_cust_kg = 0.0;
        $s_trans_cnt   = 0; $s_trans_kg   = 0.0;
        $s_quar_cnt    = 0; $s_quar_kg    = 0.0;
        $s_cn_pend_cnt = 0; $s_cn_pend_val = 0.0;
        $s_ref_pend_cnt = 0; $s_ref_pend_val = 0.0;
        $s_repl_pend_cnt = 0;
        $s_total_kg = 0.0; $s_total_val = 0.0;
        $cust_map = array();
        $quarantine_items = array();

        foreach ($srns as &$sr) {
            $q   = floatval($sr['total_return_qty']);
            $val = floatval($sr['grand_total']);
            $ms  = $sr['material_status'];
            $rt  = $sr['resolution_type'];
            $ps  = $sr['payment_status'];
            $age = $days_since($sr['return_date']);
            $sr['age_days'] = $age;
            $s_total_kg  += $q;
            $s_total_val += $val;

            $cn = $sr['customer_name'];
            if (!isset($cust_map[$cn])) $cust_map[$cn] = array('name' => $cn, 'srns' => 0, 'kg' => 0.0, 'val' => 0.0, 'open_kg' => 0.0);
            $cust_map[$cn]['srns']++;
            $cust_map[$cn]['kg']  += $q;
            $cust_map[$cn]['val'] += $val;

            // Compute Quarantine pending qty for this SRN
            $sr_q_pend = 0.0;
            $items_lbl = array();
            if (!empty($sr['items'])) {
                foreach ($sr['items'] as $it) {
                    $items_lbl[] = $it['product_name'] . ($it['grade_name'] ? ' (' . $it['grade_name'] . ')' : '');
                    $rem_q = max(0, round(floatval($it['return_qty']) - floatval($it['restocked_qty']) - floatval($it['rework_qty']) - floatval($it['scrap_qty']), 2));
                    if ($ms === 'Received at Factory' && $rem_q > 0.01) {
                        $sr_q_pend += $rem_q;
                        $quarantine_items[] = array(
                            'srn_id'       => intval($sr['id']),
                            'srn_no'       => $sr['srn_no'],
                            'customer'     => $sr['customer_name'],
                            'received_dt'  => $sr['received_date'] ?: $sr['return_date'],
                            'age_days'     => $days_since($sr['received_date'] ?: $sr['return_date']),
                            'product_name' => $it['product_name'],
                            'grade_name'   => $it['grade_name'],
                            'spool_nos'    => $it['returned_spool_nos'],
                            'defect'       => trim($it['defect_category'] . ($it['defect_details'] ? ': ' . $it['defect_details'] : '')),
                            'pending_qty'  => $rem_q,
                        );
                    }
                }
            }
            $sr['quarantine_pending_qty'] = $sr_q_pend;
            $item_str = !empty($items_lbl) ? implode(', ', array_slice(array_unique($items_lbl), 0, 2)) : 'Wire Rope / Strand';

            if ($ms === 'At Customer End') {
                $s_at_cust_cnt++; $s_at_cust_kg += $q;
                $cust_map[$cn]['open_kg'] += $q;
                $action_queue[] = array(
                    'side'          => 'Sales',
                    'severity'      => 'critical',
                    'stage_label'   => 'Rejected FG At Customer (Pickup Pending)',
                    'ref_no'        => $sr['srn_no'] . ' (Inv #' . $sr['dispatch_no'] . ')',
                    'party_name'    => $sr['customer_name'],
                    'item_summary'  => $item_str,
                    'qty_kg'        => $q,
                    'amount'        => $val,
                    'location_text' => 'Still at Customer Site' . ($sr['pickup_vehicle_no'] ? (' • Veh: ' . $sr['pickup_vehicle_no']) : ''),
                    'payment_text'  => $rt . ' • ' . $ps . ($sr['credit_note_no'] ? (' • ' . $sr['credit_note_no']) : ''),
                    'pending_since' => $sr['pickup_requested_date'] ?: $sr['return_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Arrange Pickup / Receive',
                    'action_route'  => 'Dispatch/sales_return_list',
                );
            } elseif ($ms === 'In Transit') {
                $s_trans_cnt++; $s_trans_kg += $q;
                $cust_map[$cn]['open_kg'] += $q;
                $action_queue[] = array(
                    'side'          => 'Sales',
                    'severity'      => 'high',
                    'stage_label'   => 'Returned FG In Transit (Factory Receipt Pending)',
                    'ref_no'        => $sr['srn_no'],
                    'party_name'    => $sr['customer_name'],
                    'item_summary'  => $item_str,
                    'qty_kg'        => $q,
                    'amount'        => $val,
                    'location_text' => 'In Transit' . ($sr['pickup_vehicle_no'] ? (' • ' . $sr['pickup_vehicle_no']) : ''),
                    'payment_text'  => $rt . ' • ' . $ps,
                    'pending_since' => $sr['return_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Mark Factory Received',
                    'action_route'  => 'Dispatch/sales_return_list',
                );
            } elseif ($sr_q_pend > 0.01) {
                $s_quar_cnt++; $s_quar_kg += $sr_q_pend;
                $cust_map[$cn]['open_kg'] += $sr_q_pend;
                $action_queue[] = array(
                    'side'          => 'Sales',
                    'severity'      => 'high',
                    'stage_label'   => 'FG Quarantine (Restock / Rework / Scrap Pending)',
                    'ref_no'        => $sr['srn_no'],
                    'party_name'    => $sr['customer_name'],
                    'item_summary'  => $item_str,
                    'qty_kg'        => $sr_q_pend,
                    'amount'        => $val,
                    'location_text' => 'Factory Returned FG Quarantine (Separate from Good FG)',
                    'payment_text'  => $sr['credit_note_no'] ? ('CN: ' . $sr['credit_note_no']) : $rt,
                    'pending_since' => $sr['received_date'] ?: $sr['return_date'],
                    'age_days'      => $days_since($sr['received_date'] ?: $sr['return_date']),
                    'action_label'  => 'Decide Restock/Rework/Scrap',
                    'action_route'  => 'Dispatch/sales_return_list',
                );
            }

            // Settlement checks on Sales Return
            if ($rt === 'Credit Note / Refund') {
                if (empty($sr['credit_note_no']) && intval($sr['credit_note_voucher_id']) === 0) {
                    $s_cn_pend_cnt++; $s_cn_pend_val += $val;
                    $action_queue[] = array(
                        'side'          => 'Sales',
                        'severity'      => 'high',
                        'stage_label'   => 'Sales Return: Credit Note Not Issued',
                        'ref_no'        => $sr['srn_no'],
                        'party_name'    => $sr['customer_name'],
                        'item_summary'  => $item_str,
                        'qty_kg'        => $q,
                        'amount'        => $val,
                        'location_text' => $ms,
                        'payment_text'  => 'Invoice ' . $ps . ' • Customer Ledger Not Credited Yet',
                        'pending_since' => $sr['return_date'],
                        'age_days'      => $age,
                        'action_label'  => 'Issue Credit Note',
                        'action_route'  => 'Dispatch/sales_return_list',
                    );
                } elseif ($ps === 'Paid' && floatval($sr['refund_amount']) <= 0 && stripos((string)$sr['settlement_mode'], 'Adjust') === false) {
                    $s_ref_pend_cnt++; $s_ref_pend_val += $val;
                    $action_queue[] = array(
                        'side'          => 'Sales',
                        'severity'      => 'medium',
                        'stage_label'   => 'Paid Invoice: Customer Refund / Adjustment Pending',
                        'ref_no'        => $sr['srn_no'] . ' • ' . $sr['credit_note_no'],
                        'party_name'    => $sr['customer_name'],
                        'item_summary'  => $item_str,
                        'qty_kg'        => $q,
                        'amount'        => $val,
                        'location_text' => $ms,
                        'payment_text'  => 'CN Issued • Paid Invoice awaiting Bank Refund or Next-Bill Adjustment',
                        'pending_since' => $sr['credit_note_date'] ?: $sr['return_date'],
                        'age_days'      => $age,
                        'action_label'  => 'Record Refund',
                        'action_route'  => 'Dispatch/sales_return_list',
                    );
                }
            } elseif ($rt === 'Replacement' && intval($sr['replacement_schedule_id']) === 0) {
                $s_repl_pend_cnt++;
                $action_queue[] = array(
                    'side'          => 'Sales',
                    'severity'      => 'high',
                    'stage_label'   => 'Sales Return: Replacement Order Not Created',
                    'ref_no'        => $sr['srn_no'],
                    'party_name'    => $sr['customer_name'],
                    'item_summary'  => $item_str,
                    'qty_kg'        => $q,
                    'amount'        => $val,
                    'location_text' => $ms,
                    'payment_text'  => 'Replacement requested • No Urgent Order queued yet',
                    'pending_since' => $sr['return_date'],
                    'age_days'      => $age,
                    'action_label'  => 'Create Replacement Order',
                    'action_route'  => 'Dispatch/sales_return_list',
                );
            }
        }
        unset($sr);

        // ---------------- C. RGP (RETURNABLE GATE PASS OUTSIDE FACTORY) ----------------
        $rgp_dash = array(
            'open_rows' => array(), 'open_cnt' => 0, 'overdue_cnt' => 0, 'machine_cnt' => 0,
            'outside_qty' => 0.0, 'outside_val' => 0.0, 'returned_cnt' => 0, 'nrgp_cnt' => 0
        );
        if ($this->db->table_exists('gate_pass')) {
            $this->load->model('Gatepassmodel');
            $rgp_dash = $this->Gatepassmodel->get_open_rgps_for_dashboard();
            foreach ($rgp_dash['open_rows'] as $rg) {
                $it_names = array();
                foreach ($rg['items'] as $gi) {
                    $it_names[] = $gi['item_name'] . ' (' . number_format(max(0, floatval($gi['qty']) - floatval($gi['returned_qty'])), 1) . ' ' . $gi['unit'] . ')';
                }
                $it_txt = !empty($it_names) ? implode(', ', array_slice($it_names, 0, 2)) : $rg['purpose_category'];
                $loc_txt = 'At ' . $rg['party_type'] . ': ' . $rg['party_name'] . ' (' . $rg['purpose_category'] . ')';
                if (!empty($rg['machine_name'])) {
                    $loc_txt .= ' • M/C: ' . $rg['machine_name'];
                }
                $due_txt = !empty($rg['expected_return_date'])
                    ? ('Due: ' . date('d M Y', strtotime($rg['expected_return_date'])) . ($rg['is_overdue'] ? (' (Overdue ' . intval($rg['overdue_days']) . 'd!)') : ''))
                    : 'No Expected Date Set';
                $action_queue[] = array(
                    'side'          => 'RGP',
                    'severity'      => $rg['is_overdue'] ? 'critical' : 'high',
                    'stage_label'   => $rg['is_overdue']
                        ? ('RGP OVERDUE (' . intval($rg['overdue_days']) . 'd) — Return Pending')
                        : ($rg['return_status'] === 'Partial Returned' ? 'RGP Partial Returned (Balance Out)' : 'RGP Out — Return Pending'),
                    'ref_no'        => $rg['pass_no'] . (intval($rg['breakdown_id']) > 0 ? (' • BD #' . intval($rg['breakdown_id'])) : ''),
                    'party_name'    => $rg['party_name'],
                    'item_summary'  => $it_txt,
                    'qty_kg'        => floatval($rg['pending_qty']),
                    'amount'        => floatval($rg['total_approx_value']),
                    'location_text' => $loc_txt,
                    'payment_text'  => $due_txt,
                    'pending_since' => $rg['pass_date'],
                    'age_days'      => intval($rg['days_out']),
                    'action_label'  => 'Receive RGP Return',
                    'action_route'  => 'Gatepass/list_all',
                );
            }
        }

        // Sort Action Queue by severity (critical -> high -> medium) then age DESC
        $sev_rank = array('critical' => 1, 'high' => 2, 'medium' => 3);
        usort($action_queue, function($a, $b) use ($sev_rank) {
            $ra = isset($sev_rank[$a['severity']]) ? $sev_rank[$a['severity']] : 9;
            $rb = isset($sev_rank[$b['severity']]) ? $sev_rank[$b['severity']] : 9;
            if ($ra !== $rb) return $ra - $rb;
            return intval($b['age_days']) - intval($a['age_days']);
        });

        $sup_list = array_values($sup_map);
        usort($sup_list, function($a, $b) { return $b['val'] <=> $a['val']; });
        $cust_list = array_values($cust_map);
        usort($cust_list, function($a, $b) { return $b['val'] <=> $a['val']; });

        // RM QC Outcome Split (Pass vs Deviation vs Fail) for Returns Dashboard Charts
        $rm_qc_split = array('Pass' => 0.0, 'Deviation' => 0.0, 'Fail' => 0.0);
        if ($this->db->table_exists('qc_rm_inspection_coils')) {
            $qc_rows = $this->db->query("
                SELECT C.qc_decision, COALESCE(SUM(C.coil_weight), 0) AS kg
                FROM qc_rm_inspection_coils C
                INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
                WHERE Q.status = 'Active'
                GROUP BY C.qc_decision
            ")->result_array();
            foreach ($qc_rows as $qr) {
                $dec = trim((string)$qr['qc_decision']);
                if ($dec === 'Reject' || $dec === 'Rejected') $dec = 'Fail';
                if (isset($rm_qc_split[$dec])) $rm_qc_split[$dec] = round($rm_qc_split[$dec] + floatval($qr['kg']), 1);
            }
        }

        // Sales Return Resolution Split
        $sr_res_split = array('Credit Note / Refund' => 0, 'Replacement' => 0, 'Other' => 0);
        foreach ($srns as $sr_item) {
            $rt = $sr_item['resolution_type'] ?: 'Other';
            if (isset($sr_res_split[$rt])) $sr_res_split[$rt]++;
            else $sr_res_split['Other']++;
        }

        return array(
            'generated_at' => date('d M Y, h:i A'),
            'action_queue' => $action_queue,
            'charts'       => array(
                'rm_qc_split'  => $rm_qc_split,
                'sr_res_split' => $sr_res_split,
            ),
            'purchase'     => array(
                'pending_qc_rm'        => $pending_qc_rm,
                'pending_qc_cnt'       => count($pending_qc_rm),
                'pending_qc_kg'        => round($p_qc_kg, 2),
                'pending_qc_val'       => round($p_qc_val, 2),
                'rejected_coils'       => $rej_coils,
                'at_factory_cnt'       => $p_at_fac_cnt,
                'at_factory_kg'        => round($p_at_fac_kg, 2),
                'at_factory_val'       => round($p_at_fac_val, 2),
                'in_transit_cnt'       => $p_trans_cnt,
                'in_transit_kg'        => round($p_trans_kg, 2),
                'returned_cnt'         => $p_ret_cnt,
                'returned_kg'          => round($p_ret_kg, 2),
                'returned_val'         => round($p_ret_val, 2),
                'pending_settle_cnt'   => $p_pend_set_cnt,
                'pending_settle_val'   => round($p_pend_set_val, 2),
                'settled_val'          => round($p_settled_val, 2),
                'deviation_coils'      => $dev_coils,
                'deviation_cnt'        => count($dev_coils),
                'deviation_kg'         => round($dev_kg, 2),
                'cancelled_invoices'   => $cancelled_invs,
                'cancelled_inv_cnt'    => count($cancelled_invs),
                'cancelled_inv_val'    => round($canc_inv_val, 2),
                'missing_voucher_cnt'  => count($missing_v_invs),
                'by_supplier'          => $sup_list,
            ),
            'sales'        => array(
                'srns'                 => $srns,
                'summary'              => $sr_sum,
                'total_srns'           => count($srns),
                'total_ret_kg'         => round($s_total_kg, 2),
                'total_ret_val'        => round($s_total_val, 2),
                'at_customer_cnt'      => $s_at_cust_cnt,
                'at_customer_kg'       => round($s_at_cust_kg, 2),
                'in_transit_cnt'       => $s_trans_cnt,
                'in_transit_kg'        => round($s_trans_kg, 2),
                'quarantine_items'     => $quarantine_items,
                'quarantine_pend_cnt'  => $s_quar_cnt,
                'quarantine_pend_kg'   => round($s_quar_kg, 2),
                'restocked_kg'         => floatval(isset($sr_sum['restocked_kg']) ? $sr_sum['restocked_kg'] : 0),
                'rework_kg'            => floatval(isset($sr_sum['rework_kg']) ? $sr_sum['rework_kg'] : 0),
                'scrap_kg'             => floatval(isset($sr_sum['scrap_kg']) ? $sr_sum['scrap_kg'] : 0),
                'cn_pending_cnt'       => $s_cn_pend_cnt,
                'cn_pending_val'       => round($s_cn_pend_val, 2),
                'refund_pending_cnt'   => $s_ref_pend_cnt,
                'refund_pending_val'   => round($s_ref_pend_val, 2),
                'repl_pending_cnt'     => $s_repl_pend_cnt,
                'total_cn_val'         => floatval(isset($sr_sum['credit_note_val']) ? $sr_sum['credit_note_val'] : 0),
                'total_refund_val'     => floatval(isset($sr_sum['refund_val']) ? $sr_sum['refund_val'] : 0),
                'by_customer'          => $cust_list,
            ),
            'rgp'          => $rgp_dash,
        );
    }

    /**
     * ------------------------------------------------------------------------
     * 6. ENERGY DASHBOARD — Last 30 Days Gate Energy vs Daily Wire Production
     * ------------------------------------------------------------------------
     */
    public function get_energy_dashboard($from_date = '', $to_date = '')
    {
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-29 days'));
        if ($to_date === '')   $to_date   = date('Y-m-d');
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

        $cid = intval($this->session->userdata('company_id')) ?: 1;

        // 1. Fetch Daily Gate Energy Readings aggregated by date
        $energy_by_date = array();
        if ($this->db->table_exists('energy_gate_reading')) {
            $erows = $this->db->query("
                SELECT reading_date,
                       COALESCE(SUM(units_kwh), 0) AS units_kwh,
                       COALESCE(SUM(total_cost), 0) AS total_cost,
                       COALESCE(AVG(NULLIF(power_factor, 0)), 0) AS avg_pf,
                       COALESCE(MAX(max_demand_kva), 0) AS max_md,
                       COALESCE(SUM(dg_hours), 0) AS dg_hours,
                       COALESCE(SUM(dg_units_kwh), 0) AS dg_units,
                       COALESCE(SUM(dg_diesel_ltr), 0) AS dg_diesel,
                       MAX(curr_kwh) AS closing_kwh,
                       MIN(prev_kwh) AS opening_kwh,
                       COUNT(*) AS meter_cnt
                FROM energy_gate_reading
                WHERE company_id = ? AND reading_date BETWEEN ? AND ?
                GROUP BY reading_date
                ORDER BY reading_date ASC
            ", array($cid, $from_date, $to_date))->result_array();
            foreach ($erows as $er) {
                $energy_by_date[$er['reading_date']] = $er;
            }
        }

        // 2. Fetch Daily Wire Rope & Strand Production aggregated by date
        $prod_by_date = array();
        $prows = $this->db->query("
            SELECT entry_date,
                   COALESCE(SUM(total_qty), 0) AS prod_kg,
                   COALESCE(SUM(qty_in_meter), 0) AS prod_mtr,
                   COUNT(*) AS runs
            FROM production_entry
            WHERE entry_date BETWEEN ? AND ?
            GROUP BY entry_date
            ORDER BY entry_date ASC
        ", array($from_date, $to_date))->result_array();
        foreach ($prows as $pr) {
            $prod_by_date[$pr['entry_date']] = $pr;
        }

        // 3. Build continuous calendar day-by-day series for clean 30-day chart comparison
        $daily_series = array();
        $kpi = array(
            'total_kwh'         => 0.0,
            'total_cost'        => 0.0,
            'total_prod_kg'     => 0.0,
            'total_prod_mtr'    => 0.0,
            'reading_days'      => 0,
            'active_prod_days'  => 0,
            'avg_daily_kwh'     => 0.0,
            'spec_kwh_per_kg'   => 0.0,
            'cost_per_kg'       => 0.0,
            'avg_pf'            => 0.0,
            'peak_md_kva'       => 0.0,
            'dg_hours'          => 0.0,
            'dg_units'          => 0.0,
            'dg_diesel'         => 0.0,
            'avg_tariff'        => 0.0,
        );

        $pf_sum = 0.0; $pf_cnt = 0;
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;

        while ($cur_ts <= $end_ts && $guard < 180) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $e  = $energy_by_date[$dt] ?? null;
            $p  = $prod_by_date[$dt] ?? null;

            $kwh     = $e ? round(floatval($e['units_kwh']), 2) : 0.0;
            $cost    = $e ? round(floatval($e['total_cost']), 2) : 0.0;
            $pf      = $e ? round(floatval($e['avg_pf']), 3) : 0.0;
            $md      = $e ? round(floatval($e['max_md']), 1) : 0.0;
            $dg_h    = $e ? round(floatval($e['dg_hours']), 2) : 0.0;
            $dg_u    = $e ? round(floatval($e['dg_units']), 1) : 0.0;
            $dg_d    = $e ? round(floatval($e['dg_diesel']), 1) : 0.0;
            $prod_kg = $p ? round(floatval($p['prod_kg']), 2) : 0.0;
            $prod_mt = $p ? round(floatval($p['prod_mtr']), 0) : 0.0;
            $runs    = $p ? intval($p['runs']) : 0;

            $kwh_kg  = ($prod_kg > 0 && $kwh > 0) ? round($kwh / $prod_kg, 2) : 0.0;
            $cost_kg = ($prod_kg > 0 && $cost > 0) ? round($cost / $prod_kg, 2) : 0.0;

            $kpi['total_kwh']      += $kwh;
            $kpi['total_cost']     += $cost;
            $kpi['total_prod_kg']  += $prod_kg;
            $kpi['total_prod_mtr'] += $prod_mt;
            $kpi['dg_hours']       += $dg_h;
            $kpi['dg_units']       += $dg_u;
            $kpi['dg_diesel']      += $dg_d;
            if ($e) $kpi['reading_days']++;
            if ($prod_kg > 0) $kpi['active_prod_days']++;
            if ($pf > 0) { $pf_sum += $pf; $pf_cnt++; }
            if ($md > $kpi['peak_md_kva']) $kpi['peak_md_kva'] = $md;

            $daily_series[] = array(
                'date'        => $dt,
                'label'       => date('d M', $cur_ts),
                'has_reading' => !empty($e),
                'opening_kwh' => $e ? round(floatval($e['opening_kwh']), 1) : 0.0,
                'closing_kwh' => $e ? round(floatval($e['closing_kwh']), 1) : 0.0,
                'kwh'         => $kwh,
                'cost'        => $cost,
                'pf'          => $pf,
                'md_kva'      => $md,
                'dg_hours'    => $dg_h,
                'dg_units'    => $dg_u,
                'prod_kg'     => $prod_kg,
                'prod_mtr'    => $prod_mt,
                'runs'        => $runs,
                'kwh_per_kg'  => $kwh_kg,
                'cost_per_kg' => $cost_kg,
            );

            $cur_ts = strtotime('+1 day', $cur_ts);
        }

        $kpi['total_kwh']       = round($kpi['total_kwh'], 1);
        $kpi['total_cost']      = round($kpi['total_cost'], 0);
        $kpi['total_prod_kg']   = round($kpi['total_prod_kg'], 1);
        $kpi['avg_daily_kwh']   = ($kpi['reading_days'] > 0) ? round($kpi['total_kwh'] / $kpi['reading_days'], 1) : 0.0;
        $kpi['spec_kwh_per_kg'] = ($kpi['total_prod_kg'] > 0) ? round($kpi['total_kwh'] / $kpi['total_prod_kg'], 2) : 0.0;
        $kpi['cost_per_kg']     = ($kpi['total_prod_kg'] > 0) ? round($kpi['total_cost'] / $kpi['total_prod_kg'], 2) : 0.0;
        $kpi['avg_pf']          = ($pf_cnt > 0) ? round($pf_sum / $pf_cnt, 3) : 0.0;
        $kpi['avg_tariff']      = ($kpi['total_kwh'] > 0) ? round($kpi['total_cost'] / $kpi['total_kwh'], 2) : 0.0;

        return array(
            'from_date'    => $from_date,
            'to_date'      => $to_date,
            'days_span'    => count($daily_series),
            'kpi'          => $kpi,
            'daily_series' => $daily_series,
        );
    }

    /**
     * ------------------------------------------------------------------------
     * 7. HR EXTRA VISUAL ANALYTICS (Appended cleanly to HR Dashboards without altering existing widgets)
     * ------------------------------------------------------------------------
     */
    public function get_hr_extra_analytics($days = 30)
    {
        $days = max(7, min(60, intval($days)));
        $from_date = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $to_date   = date('Y-m-d');

        // 1. Department-wise Active Headcount
        $dept_rows = $this->db->query("
            SELECT COALESCE(NULLIF(D.name,''), 'Unassigned') AS dept_name, COUNT(*) AS cnt
            FROM employee E
            LEFT JOIN department D ON D.department_id = E.department_id
            WHERE E.status = 'Active'
            GROUP BY dept_name
            ORDER BY cnt DESC
        ")->result_array();

        // 2. Shift & Category Distribution
        $shift_rows = $this->db->query("
            SELECT CASE
                     WHEN UPPER(TRIM(COALESCE(current_shift,''))) IN ('A','B','C','G') THEN CONCAT('Shift ', UPPER(TRIM(current_shift)))
                     ELSE 'General / Unassigned'
                   END AS shift_lbl,
                   COUNT(*) AS cnt
            FROM employee
            WHERE status = 'Active'
            GROUP BY shift_lbl
            ORDER BY cnt DESC
        ")->result_array();

        $cat_rows = $this->db->query("
            SELECT COALESCE(NULLIF(TRIM(staff_tech),''), 'Unspecified') AS cat_lbl, COUNT(*) AS cnt
            FROM employee
            WHERE status = 'Active'
            GROUP BY cat_lbl
            ORDER BY cnt DESC
        ")->result_array();

        // 3. Daily Attendance Trend (Last N days) — Present, Absent, Half Day, Leave, Rest & OT Hrs
        $att_rows = $this->db->query("
            SELECT entry_date AS dt,
                   SUM(CASE WHEN UPPER(duty_type) = 'P' THEN 1 ELSE 0 END) AS p_cnt,
                   SUM(CASE WHEN UPPER(duty_type) = 'A' THEN 1 ELSE 0 END) AS a_cnt,
                   SUM(CASE WHEN UPPER(duty_type) IN ('HA','HL') THEN 1 ELSE 0 END) AS h_cnt,
                   SUM(CASE WHEN UPPER(duty_type) IN ('CL','SL','EL','L','OL') THEN 1 ELSE 0 END) AS l_cnt,
                   SUM(CASE WHEN UPPER(duty_type) IN ('R','S','H') THEN 1 ELSE 0 END) AS r_cnt,
                   SUM(CASE WHEN in_status = 'Late' OR CAST(COALESCE(NULLIF(in_min_late_early,''),'0') AS SIGNED) > 10 THEN 1 ELSE 0 END) AS late_cnt,
                   COALESCE(SUM(CAST(COALESCE(NULLIF(ot_hours,''),'0') AS DECIMAL(8,2))), 0) AS ot_hrs
            FROM daily_attendance
            WHERE entry_date BETWEEN ? AND ?
            GROUP BY entry_date
            ORDER BY entry_date ASC
        ", array($from_date, $to_date))->result_array();
        $att_map = array();
        foreach ($att_rows as $ar) $att_map[$ar['dt']] = $ar;

        $daily_att = array();
        $tot_p = 0; $tot_a = 0; $tot_l = 0; $tot_ot = 0.0; $tot_late = 0;
        $cur_ts = strtotime($from_date);
        $end_ts = strtotime($to_date);
        $guard  = 0;
        while ($cur_ts <= $end_ts && $guard < 90) {
            $guard++;
            $dt = date('Y-m-d', $cur_ts);
            $r  = $att_map[$dt] ?? null;
            $p  = $r ? intval($r['p_cnt']) : 0;
            $a  = $r ? intval($r['a_cnt']) : 0;
            $h  = $r ? intval($r['h_cnt']) : 0;
            $l  = $r ? intval($r['l_cnt']) : 0;
            $rs = $r ? intval($r['r_cnt']) : 0;
            $lt = $r ? intval($r['late_cnt']) : 0;
            $ot = $r ? round(floatval($r['ot_hrs']), 1) : 0.0;
            $tot_p += $p; $tot_a += $a; $tot_l += $l; $tot_ot += $ot; $tot_late += $lt;
            $daily_att[] = array(
                'date'  => $dt,
                'label' => date('d M', $cur_ts),
                'P'     => $p,
                'A'     => $a,
                'H'     => $h,
                'L'     => $l,
                'R'     => $rs,
                'late'  => $lt,
                'ot'    => $ot,
            );
            $cur_ts = strtotime('+1 day', $cur_ts);
        }

        // 4. Department-wise Monthly CTC / Basic Payroll Distribution
        $dept_ctc = $this->db->query("
            SELECT COALESCE(NULLIF(D.name,''), 'Unassigned') AS dept_name,
                   COUNT(*) AS emp_cnt,
                   COALESCE(SUM(
                       CASE
                         WHEN CAST(COALESCE(NULLIF(E.current_total_ctc,''),'0') AS DECIMAL(12,2)) > 0
                           THEN CAST(E.current_total_ctc AS DECIMAL(12,2))
                         ELSE CAST(COALESCE(NULLIF(E.basic_salary,''),'0') AS DECIMAL(12,2))
                              + CAST(COALESCE(NULLIF(E.hra,''),'0') AS DECIMAL(12,2))
                              + CAST(COALESCE(NULLIF(E.conv,''),'0') AS DECIMAL(12,2))
                       END
                   ), 0) AS monthly_cost
            FROM employee E
            LEFT JOIN department D ON D.department_id = E.department_id
            WHERE E.status = 'Active'
            GROUP BY dept_name
            ORDER BY monthly_cost DESC
            LIMIT 10
        ")->result_array();

        $total_att_marks = $tot_p + $tot_a + $tot_l;
        $att_rate = ($total_att_marks > 0) ? round(($tot_p / $total_att_marks) * 100, 1) : 0.0;

        return array(
            'from_date'     => $from_date,
            'to_date'       => $to_date,
            'days'          => $days,
            'kpi'           => array(
                'present_marks' => $tot_p,
                'absent_marks'  => $tot_a,
                'leave_marks'   => $tot_l,
                'late_marks'    => $tot_late,
                'ot_hours'      => round($tot_ot, 1),
                'att_rate_pct'  => $att_rate,
            ),
            'dept_headcount'=> $dept_rows,
            'shift_split'   => $shift_rows,
            'cat_split'     => $cat_rows,
            'daily_att'     => $daily_att,
            'dept_ctc'      => $dept_ctc,
        );
    }

    /**
     * ------------------------------------------------------------------------
     * 8. LIVE FACTORY ACTIVITY TIMELINE (ALL DEPARTMENTS + INFINITE SCROLL)
     * ------------------------------------------------------------------------
     */
    public function get_timeline_earliest_date()
    {
        $candidates = array();
        $checks = array(
            array('production_entry', 'entry_date'),
            array('dispatch', 'entry_date'),
            array('po_entry', 'po_date'),
            array('product_invoice_entry', 'invoice_date'),
            array('maint_problem', 'break_down_date'),
            array('energy_gate_reading', 'reading_date'),
            array('daily_attendance', 'entry_date'),
            array('acc_vouchers', 'date'),
            array('gate_pass', 'pass_date'),
        );
        foreach ($checks as $chk) {
            if ($this->db->table_exists($chk[0])) {
                $row = $this->db->query("SELECT MIN(`{$chk[1]}`) AS dt FROM `{$chk[0]}` WHERE `{$chk[1]}` > '2020-01-01'")->row_array();
                if (!empty($row['dt'])) $candidates[] = $row['dt'];
            }
        }
        if (empty($candidates)) return date('Y-m-d', strtotime('-90 days'));
        sort($candidates);
        return $candidates[0];
    }

    public function get_factory_timeline($from_date = '', $to_date = '', $dept = 'ALL', $search = '')
    {
        if ($to_date === '')   $to_date   = date('Y-m-d');
        if ($from_date === '') $from_date = date('Y-m-d', strtotime('-1 day')); // Default: Kal + Aaj
        if ($from_date > $to_date) { $tmp = $from_date; $from_date = $to_date; $to_date = $tmp; }

        $dept   = strtoupper(trim((string)$dept));
        if ($dept === '') $dept = 'ALL';
        $search = trim((string)$search);
        $cid    = intval($this->session->userdata('company_id')) ?: 1;

        $events = array();
        $want = function($d) use ($dept) { return ($dept === 'ALL' || $dept === $d); };

        // Helper to push uniform event row
        $push = function($ev) use (&$events, $search) {
            if ($search !== '') {
                $hay = strtolower(
                    ($ev['dept'] ?? '') . ' ' . ($ev['category'] ?? '') . ' ' . ($ev['title'] ?? '') . ' ' .
                    ($ev['subtitle'] ?? '') . ' ' . ($ev['meta'] ?? '') . ' ' . ($ev['ref_no'] ?? '')
                );
                if (strpos($hay, strtolower($search)) === false) return;
            }
            $events[] = $ev;
        };

        // 1. PRODUCTION (Runs, Plans, Scrap)
        if ($want('PRODUCTION')) {
            $prows = $this->db->query("
                SELECT A.entry_id, A.entry_date, A.save_date, A.shift, A.spec_label, A.size, A.construction,
                       A.material_grade, A.total_qty, A.qty_in_meter, A.no_of_spools, A.eff_per, A.scrap_qty,
                       A.stock_target, A.down_time, M.name AS mc_name, P.plan_code,
                       TRIM(CONCAT(COALESCE(E.first_name,''), ' ', COALESCE(E.last_name,''))) AS op_name
                FROM production_entry A
                LEFT JOIN machine_list M ON M.mc_id = A.mc_id
                LEFT JOIN production_plan P ON P.plan_id = A.plan_id
                LEFT JOIN employee E ON E.emp_code = A.operator_id
                WHERE A.entry_date BETWEEN ? AND ?
                ORDER BY A.entry_date DESC, A.entry_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($prows as $r) {
                $spec = trim((string)($r['spec_label'] ?: ($r['size'] . ' ' . $r['construction'] . ' ' . $r['material_grade'])));
                $ts   = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['entry_date']) ? $r['save_date'] : ($r['entry_date'] . ' 18:00:00');
                $push(array(
                    'id'         => 'prod_' . $r['entry_id'],
                    'date'       => $r['entry_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'PRODUCTION',
                    'dept_label' => 'Production',
                    'color'      => '#10b981',
                    'icon'       => '⚙',
                    'category'   => 'Production Run',
                    'ref_no'     => ($r['plan_code'] ? $r['plan_code'] . ' • ' : '') . 'Run #' . $r['entry_id'],
                    'title'      => ($r['mc_name'] ?: 'Machine') . ' produced ' . number_format(floatval($r['total_qty']), 1) . ' Kg (' . ($r['stock_target'] ?: 'FG') . ')',
                    'subtitle'   => ($spec ?: 'Wire Rope / Strand') . ' • Shift ' . ($r['shift'] ?: 'A') . ' • ' . intval($r['no_of_spools']) . ' Spools • ' . number_format(floatval($r['qty_in_meter']), 0) . ' m',
                    'meta'       => 'Eff: ' . number_format(floatval($r['eff_per']), 1) . '%' . (trim($r['op_name']) ? (' • Op: ' . trim($r['op_name'])) : '') . (floatval($r['scrap_qty']) > 0 ? (' • Scrap: ' . number_format(floatval($r['scrap_qty']), 1) . ' Kg') : ''),
                    'badge_text' => number_format(floatval($r['total_qty']), 1) . ' Kg',
                    'badge_tone' => 'ok',
                    'route'      => 'Production/list',
                ));
            }

            $plrows = $this->db->query("
                SELECT P.plan_id, P.plan_code, P.spec_label, P.size, P.target_qty, P.customer_name, P.priority,
                       P.status, P.save_date, DATE(P.save_date) AS dt, G.name AS grade_name
                FROM production_plan P
                LEFT JOIN product_grade G ON G.id = P.grade_id
                WHERE DATE(P.save_date) BETWEEN ? AND ?
                ORDER BY P.plan_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($plrows as $r) {
                $dt = $r['dt'];
                $ts = $r['save_date'] ?: ($dt . ' 10:00:00');
                $push(array(
                    'id'         => 'plan_' . $r['plan_id'],
                    'date'       => $dt,
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'PRODUCTION',
                    'dept_label' => 'Production',
                    'color'      => '#059669',
                    'icon'       => '📋',
                    'category'   => 'Production Plan',
                    'ref_no'     => $r['plan_code'] ?: ('Plan #' . $r['plan_id']),
                    'title'      => 'New Plan ' . ($r['plan_code'] ?: ('#' . $r['plan_id'])) . ' — Target ' . number_format(floatval($r['target_qty']), 1) . ' Kg',
                    'subtitle'   => trim(($r['spec_label'] ?: $r['size']) . ($r['grade_name'] ? ' (' . $r['grade_name'] . ')' : '')) . ($r['customer_name'] ? (' • ' . $r['customer_name']) : ''),
                    'meta'       => 'Priority: ' . ($r['priority'] ?: 'Normal') . ' • Status: ' . ($r['status'] ?: 'Planned'),
                    'badge_text' => $r['status'] ?: 'Planned',
                    'badge_tone' => 'info',
                    'route'      => 'Production/plan',
                ));
            }

            if ($this->db->table_exists('scrap_entry')) {
                $scrows = $this->db->query("
                    SELECT S.scrap_id, S.scrap_no, S.entry_date, S.save_date, S.material_type, S.scrap_category,
                           S.total_scrap, S.est_value, S.process_stage, M.name AS mc_name
                    FROM scrap_entry S
                    LEFT JOIN machine_list M ON M.mc_id = S.mc_no
                    WHERE S.entry_date BETWEEN ? AND ?
                    ORDER BY S.entry_date DESC, S.scrap_id DESC
                ", array($from_date, $to_date))->result_array();
                foreach ($scrows as $r) {
                    $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['entry_date']) ? $r['save_date'] : ($r['entry_date'] . ' 17:30:00');
                    $push(array(
                        'id'         => 'scrap_' . $r['scrap_id'],
                        'date'       => $r['entry_date'],
                        'time'       => date('h:i A', strtotime($ts)),
                        'sort_ts'    => $ts,
                        'dept'       => 'PRODUCTION',
                        'dept_label' => 'Production',
                        'color'      => '#ef4444',
                        'icon'       => '♻',
                        'category'   => 'Scrap Logged',
                        'ref_no'     => $r['scrap_no'] ?: ('Scrap #' . $r['scrap_id']),
                        'title'      => 'Scrap Entry: ' . number_format(floatval($r['total_scrap']), 2) . ' Kg (' . ($r['material_type'] ?: 'GI') . ')',
                        'subtitle'   => ($r['mc_name'] ?: 'Shop Floor') . ' • Cause: ' . ($r['scrap_category'] ?: 'Process') . ' • ' . ($r['process_stage'] ?: ''),
                        'meta'       => 'Est. Scrap Value: ₹' . number_format(floatval($r['est_value']), 0),
                        'badge_text' => number_format(floatval($r['total_scrap']), 1) . ' Kg',
                        'badge_tone' => 'bad',
                        'route'      => 'Production/scrap_list',
                    ));
                }
            }
        }

        // 2. QUALITY / QC (FG Spool QC + Incoming RM QC)
        if ($want('QC')) {
            if ($this->db->table_exists('qc_log_test')) {
                $qrows = $this->db->query("
                    SELECT Q.id, Q.qc_batch_no, Q.entry_date, Q.save_date, Q.shift, Q.material_type, Q.construction,
                           Q.finish_size, Q.total_coils, Q.total_pass_coils, Q.total_deviation_coils, Q.total_fail_coils,
                           Q.total_weight_kg, Q.inspector_name, P.name AS prod_name, M.name AS mc_name
                    FROM qc_log_test Q
                    LEFT JOIN product P ON P.product_id = Q.product_id
                    LEFT JOIN machine_list M ON M.mc_id = Q.mc_no
                    WHERE Q.status = 'Active' AND Q.entry_date BETWEEN ? AND ?
                    ORDER BY Q.entry_date DESC, Q.id DESC
                ", array($from_date, $to_date))->result_array();
                foreach ($qrows as $r) {
                    $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['entry_date']) ? $r['save_date'] : ($r['entry_date'] . ' 16:30:00');
                    $fail = intval($r['total_fail_coils']);
                    $dev  = intval($r['total_deviation_coils']);
                    $push(array(
                        'id'         => 'qcfg_' . $r['id'],
                        'date'       => $r['entry_date'],
                        'time'       => date('h:i A', strtotime($ts)),
                        'sort_ts'    => $ts,
                        'dept'       => 'QC',
                        'dept_label' => 'Quality / QC',
                        'color'      => '#8b5cf6',
                        'icon'       => '🔬',
                        'category'   => 'FG Spool QC',
                        'ref_no'     => $r['qc_batch_no'] ?: ('QC #' . $r['id']),
                        'title'      => 'FG QC Tested ' . intval($r['total_coils']) . ' Spools (' . number_format(floatval($r['total_weight_kg']), 1) . ' Kg)',
                        'subtitle'   => ($r['prod_name'] ?: ($r['finish_size'] . 'mm ' . $r['construction'])) . ($r['mc_name'] ? (' • ' . $r['mc_name']) : ''),
                        'meta'       => 'Pass: ' . intval($r['total_pass_coils']) . ' • Dev: ' . $dev . ' • Fail: ' . $fail . ($r['inspector_name'] ? (' • By: ' . $r['inspector_name']) : ''),
                        'badge_text' => ($fail > 0 ? ($fail . ' Fail') : ($dev > 0 ? ($dev . ' Dev') : 'All Pass')),
                        'badge_tone' => ($fail > 0 ? 'bad' : ($dev > 0 ? 'warn' : 'ok')),
                        'route'      => 'Qc/list_test1',
                    ));
                }
            }

            if ($this->db->table_exists('qc_rm_inspection')) {
                $rmq = $this->db->query("
                    SELECT R.id, R.rm_qc_no, R.inspection_date, R.save_date, R.invoice_no, R.overall_status,
                           R.invoiced_qty, R.pass_qty, R.deviation_qty, R.reject_qty, R.posted_store_qty, R.inspector_name,
                           COALESCE(S.name, 'Supplier') AS sup_name, COALESCE(P.name, 'RM Wire') AS prod_name
                    FROM qc_rm_inspection R
                    LEFT JOIN supplier S ON S.id = R.supplier_id
                    LEFT JOIN product P ON P.product_id = R.product_id
                    WHERE R.status = 'Active' AND R.inspection_date BETWEEN ? AND ?
                    ORDER BY R.inspection_date DESC, R.id DESC
                ", array($from_date, $to_date))->result_array();
                foreach ($rmq as $r) {
                    $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['inspection_date']) ? $r['save_date'] : ($r['inspection_date'] . ' 14:00:00');
                    $st = $r['overall_status'] ?: 'Pass';
                    $push(array(
                        'id'         => 'qcrm_' . $r['id'],
                        'date'       => $r['inspection_date'],
                        'time'       => date('h:i A', strtotime($ts)),
                        'sort_ts'    => $ts,
                        'dept'       => 'QC',
                        'dept_label' => 'Quality / QC',
                        'color'      => '#7c3aed',
                        'icon'       => '🧪',
                        'category'   => 'Incoming RM QC',
                        'ref_no'     => $r['rm_qc_no'] . ' • Inv ' . $r['invoice_no'],
                        'title'      => 'Incoming RM QC: ' . $r['prod_name'] . ' — ' . $st,
                        'subtitle'   => $r['sup_name'] . ' • Store Posted: ' . number_format(floatval($r['posted_store_qty']), 1) . ' / ' . number_format(floatval($r['invoiced_qty']), 1) . ' Kg',
                        'meta'       => 'Pass: ' . number_format(floatval($r['pass_qty']), 1) . ' Kg • Dev: ' . number_format(floatval($r['deviation_qty']), 1) . ' Kg • Reject: ' . number_format(floatval($r['reject_qty']), 1) . ' Kg',
                        'badge_text' => $st,
                        'badge_tone' => ($st === 'Pass' ? 'ok' : ($st === 'Reject' ? 'bad' : 'warn')),
                        'route'      => 'Qc/rm_qc_list',
                    ));
                }
            }
        }

        // 3. DISPATCH & SALES ORDERS & SALES RETURNS
        if ($want('DISPATCH')) {
            $drows = $this->db->query("
                SELECT D.dispatch_id, D.dispatch_no, D.entry_date, D.save_date, D.vehicle_no, D.transporter_name,
                       D.grandtotal2, D.is_it_cancel, COALESCE(C.name, 'Customer') AS cname,
                       COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2))) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id), 0) AS net_kg
                FROM dispatch D
                LEFT JOIN customer C ON C.id = D.customer_id
                WHERE D.entry_date BETWEEN ? AND ?
                ORDER BY D.entry_date DESC, D.dispatch_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($drows as $r) {
                $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['entry_date']) ? $r['save_date'] : ($r['entry_date'] . ' 16:00:00');
                $canc = ($r['is_it_cancel'] == '1');
                $push(array(
                    'id'         => 'disp_' . $r['dispatch_id'],
                    'date'       => $r['entry_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'DISPATCH',
                    'dept_label' => 'Dispatch & Sales',
                    'color'      => '#06b6d4',
                    'icon'       => '🚚',
                    'category'   => $canc ? 'Dispatch Cancelled' : 'FG Dispatched',
                    'ref_no'     => 'Inv #' . $r['dispatch_no'],
                    'title'      => ($canc ? '[Cancelled] ' : '') . 'Dispatched ' . number_format(floatval($r['net_kg']), 1) . ' Kg to ' . $r['cname'],
                    'subtitle'   => 'Bill Value: ₹' . number_format(floatval($r['grandtotal2']), 0) . ($r['vehicle_no'] ? (' • Vehicle: ' . $r['vehicle_no']) : '') . ($r['transporter_name'] ? (' • ' . $r['transporter_name']) : ''),
                    'meta'       => 'Sales Invoice #' . $r['dispatch_no'],
                    'badge_text' => '₹' . number_format(floatval($r['grandtotal2']), 0),
                    'badge_tone' => $canc ? 'bad' : 'info',
                    'route'      => 'Dispatch/dispatch_list',
                ));
            }

            $schs = $this->db->query("
                SELECT S.schedule_id, S.schedule_save_date, S.save_date, S.customer_po, S.priority,
                       COALESCE(C.name, 'Customer') AS cname,
                       COALESCE((SELECT SUM(CAST(COALESCE(NULLIF(D.order_qty,''),'0') AS DECIMAL(12,2))) FROM customer_schedule_details D WHERE D.schedule_id = S.schedule_id), 0) AS ord_kg,
                       COALESCE((SELECT COUNT(*) FROM customer_schedule_details D WHERE D.schedule_id = S.schedule_id), 0) AS item_cnt
                FROM customer_schedule S
                LEFT JOIN customer C ON C.id = S.customer_id
                WHERE S.status = 'Active' AND S.schedule_save_date BETWEEN ? AND ?
                ORDER BY S.schedule_save_date DESC, S.schedule_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($schs as $r) {
                $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['schedule_save_date']) ? $r['save_date'] : ($r['schedule_save_date'] . ' 11:30:00');
                $push(array(
                    'id'         => 'ord_' . $r['schedule_id'],
                    'date'       => $r['schedule_save_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'DISPATCH',
                    'dept_label' => 'Dispatch & Sales',
                    'color'      => '#0284c7',
                    'icon'       => '📝',
                    'category'   => 'Customer Order',
                    'ref_no'     => 'PO: ' . ($r['customer_po'] ?: ('#' . $r['schedule_id'])),
                    'title'      => 'New Order from ' . $r['cname'] . ' — ' . number_format(floatval($r['ord_kg']), 1) . ' Kg',
                    'subtitle'   => intval($r['item_cnt']) . ' product line(s) • Priority: ' . ($r['priority'] ?: 'Normal'),
                    'meta'       => 'Queued for FIFO Production / Dispatch',
                    'badge_text' => number_format(floatval($r['ord_kg']), 0) . ' Kg',
                    'badge_tone' => ($r['priority'] === 'Urgent' ? 'bad' : 'info'),
                    'route'      => 'Dispatch/schedule_list',
                ));
            }

            if ($this->db->table_exists('sales_return')) {
                $srns = $this->db->query("
                    SELECT R.id, R.srn_no, R.return_date, R.save_date, R.dispatch_no, R.total_return_qty,
                           R.grand_total, R.material_status, R.resolution_type, COALESCE(C.name, 'Customer') AS cname
                    FROM sales_return R
                    LEFT JOIN customer C ON C.id = R.customer_id
                    WHERE R.status = 'Active' AND R.return_date BETWEEN ? AND ?
                    ORDER BY R.return_date DESC, R.id DESC
                ", array($from_date, $to_date))->result_array();
                foreach ($srns as $r) {
                    $ts = (!empty($r['save_date']) && substr($r['save_date'], 0, 10) === $r['return_date']) ? $r['save_date'] : ($r['return_date'] . ' 15:00:00');
                    $push(array(
                        'id'         => 'srn_' . $r['id'],
                        'date'       => $r['return_date'],
                        'time'       => date('h:i A', strtotime($ts)),
                        'sort_ts'    => $ts,
                        'dept'       => 'DISPATCH',
                        'dept_label' => 'Dispatch & Sales',
                        'color'      => '#e11d48',
                        'icon'       => '↩',
                        'category'   => 'Sales Return',
                        'ref_no'     => $r['srn_no'] . ' (Inv #' . $r['dispatch_no'] . ')',
                        'title'      => 'Sales Return ' . number_format(floatval($r['total_return_qty']), 1) . ' Kg from ' . $r['cname'],
                        'subtitle'   => 'Value: ₹' . number_format(floatval($r['grand_total']), 0) . ' • ' . $r['resolution_type'] . ' • ' . $r['material_status'],
                        'meta'       => 'Tracked in Returns Control Dashboard',
                        'badge_text' => '₹' . number_format(floatval($r['grand_total']), 0),
                        'badge_tone' => 'bad',
                        'route'      => 'Dispatch/sales_return_list',
                    ));
                }
            }
        }

        // 4. PURCHASE (PO & GRN Invoices)
        if ($want('PURCHASE')) {
            $pos = $this->db->query("
                SELECT P.po_id, P.po_no, P.po_date, P.po_type, P.stage, P.grandtotal,
                       COALESCE(NULLIF(S.name,''), P.s_name, 'Supplier') AS sup_name
                FROM po_entry P
                LEFT JOIN supplier S ON S.id = P.supplier_id
                WHERE P.status = 'Active' AND P.po_date BETWEEN ? AND ?
                ORDER BY P.po_date DESC, P.po_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($pos as $r) {
                $ts = $r['po_date'] . ' 12:00:00';
                $st = intval($r['stage']) >= 4 ? 'Approved' : 'Pending Approval';
                $push(array(
                    'id'         => 'po_' . $r['po_id'],
                    'date'       => $r['po_date'],
                    'time'       => '12:00 PM',
                    'sort_ts'    => $ts,
                    'dept'       => 'PURCHASE',
                    'dept_label' => 'Purchase / PO',
                    'color'      => '#e37209',
                    'icon'       => '🛒',
                    'category'   => 'Purchase Order',
                    'ref_no'     => $r['po_no'],
                    'title'      => 'PO ' . $r['po_no'] . ' raised to ' . $r['sup_name'] . ' — ₹' . number_format(floatval($r['grandtotal']), 0),
                    'subtitle'   => 'Type: ' . ($r['po_type'] ?: 'Standard') . ' • Stage: ' . $st,
                    'meta'       => 'Procurement Pipeline',
                    'badge_text' => $st,
                    'badge_tone' => intval($r['stage']) >= 4 ? 'ok' : 'warn',
                    'route'      => 'Po/po_product_status',
                ));
            }

            // PO Emails Sent to Supplier (from erp_email_log)
            if ($this->db->table_exists('erp_email_log')) {
                $po_mails = $this->db->query("
                    SELECT E.id, E.ref_no, E.to_email, E.cc_email, E.subject, E.status, E.sent_by, E.sent_at,
                           P.po_id, P.grandtotal, P.po_type,
                           COALESCE(NULLIF(S.name,''), P.s_name, 'Supplier') AS sup_name,
                           COALESCE(NULLIF(P.s_person_name,''), S.con_name1, '') AS sup_contact,
                           COALESCE(NULLIF(P.s_person_mob,''), S.con_mob1, '') AS sup_mob,
                           COALESCE(S.city, '') AS sup_city
                    FROM erp_email_log E
                    LEFT JOIN po_entry P ON P.po_no = E.ref_no
                    LEFT JOIN supplier S ON S.id = P.supplier_id
                    WHERE E.module_key = 'send_po' AND DATE(E.sent_at) BETWEEN ? AND ?
                    ORDER BY E.sent_at DESC, E.id DESC
                ", array($from_date, $to_date))->result_array();
                foreach ($po_mails as $em) {
                    $dt_only = substr((string)$em['sent_at'], 0, 10);
                    $tm_fmt  = date('h:i A', strtotime((string)$em['sent_at']));
                    $sup_parts = array();
                    if (!empty($em['sup_contact'])) $sup_parts[] = 'Attn: ' . $em['sup_contact'];
                    if (!empty($em['sup_mob']))     $sup_parts[] = 'Mob: ' . $em['sup_mob'];
                    if (!empty($em['sup_city']))    $sup_parts[] = $em['sup_city'];
                    if (!empty($em['grandtotal']))  $sup_parts[] = 'PO Amt: ₹' . number_format(floatval($em['grandtotal']), 2);
                    $is_ok = (strtolower((string)$em['status']) === 'sent');
                    $push(array(
                        'id'         => 'po_mail_' . $em['id'],
                        'date'       => $dt_only,
                        'time'       => $tm_fmt,
                        'sort_ts'    => (string)$em['sent_at'],
                        'dept'       => 'PURCHASE',
                        'dept_label' => 'Purchase / PO',
                        'color'      => '#0284c7',
                        'icon'       => '📧',
                        'category'   => 'PO Email Sent',
                        'ref_no'     => 'PO ' . $em['ref_no'],
                        'title'      => 'PO #' . $em['ref_no'] . ' emailed to ' . $em['sup_name'] . ' (' . $em['to_email'] . ')',
                        'subtitle'   => (!empty($sup_parts) ? (implode(' • ', $sup_parts) . ' • ') : '') . 'Subject: ' . $em['subject'],
                        'meta'       => 'Sent by: ' . ($em['sent_by'] ?: 'System') . (!empty($em['cc_email']) ? (' • CC: ' . $em['cc_email']) : ''),
                        'badge_text' => $is_ok ? 'Mail Sent' : 'Mail Failed',
                        'badge_tone' => $is_ok ? 'ok' : 'bad',
                        'route'      => 'Po/new_po_list',
                    ));
                }
            }

            $invs = $this->db->query("
                SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.po_ref_no, I.grandtotal,
                       I.amount_weight_sum, I.status, COALESCE(S.name, 'Supplier') AS sup_name
                FROM product_invoice_entry I
                LEFT JOIN supplier S ON S.id = I.supplier_id
                WHERE I.invoice_date BETWEEN ? AND ?
                ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($invs as $r) {
                $ts = $r['invoice_date'] . ' 13:30:00';
                $push(array(
                    'id'         => 'grn_' . $r['product_invoice_entry_id'],
                    'date'       => $r['invoice_date'],
                    'time'       => '01:30 PM',
                    'sort_ts'    => $ts,
                    'dept'       => 'PURCHASE',
                    'dept_label' => 'Purchase / PO',
                    'color'      => '#d97706',
                    'icon'       => '📥',
                    'category'   => 'Purchase GRN',
                    'ref_no'     => 'Inv ' . $r['invoice_no'],
                    'title'      => 'Material Received from ' . $r['sup_name'] . ' — ₹' . number_format(floatval($r['grandtotal']), 0),
                    'subtitle'   => ($r['po_ref_no'] ? ('PO Ref: ' . $r['po_ref_no'] . ' • ') : '') . 'Status: ' . ($r['status'] ?: 'Active'),
                    'meta'       => 'Supplier Invoice / Gate Receipt',
                    'badge_text' => '₹' . number_format(floatval($r['grandtotal']), 0),
                    'badge_tone' => ($r['status'] === 'Active' ? 'ok' : 'bad'),
                    'route'      => 'Po/invoice_list',
                ));
            }
        }

        // 4B. DISPATCH INVOICE EMAILS SENT TO CUSTOMER
        if ($want('DISPATCH') && $this->db->table_exists('erp_email_log')) {
            $disp_mails = $this->db->query("
                SELECT E.id, E.ref_no, E.to_email, E.cc_email, E.subject, E.status, E.error_msg, E.sent_by, E.sent_at,
                       D.dispatch_id, D.grandtotal2, D.vehicle_no,
                       COALESCE(C.name, 'Customer') AS cust_name,
                       COALESCE(C.con_mob1, C.telphone, '') AS cust_mob,
                       COALESCE(C.city, '') AS cust_city
                FROM erp_email_log E
                LEFT JOIN dispatch D ON D.dispatch_no = E.ref_no
                LEFT JOIN customer C ON C.id = D.customer_id
                WHERE E.module_key = 'send_dispatch_invoice' AND DATE(E.sent_at) BETWEEN ? AND ?
                ORDER BY E.sent_at DESC, E.id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($disp_mails as $dm) {
                $dt_only = substr((string)$dm['sent_at'], 0, 10);
                $tm_fmt  = date('h:i A', strtotime((string)$dm['sent_at']));
                $parts = array();
                if (!empty($dm['error_msg'])) $parts[] = $dm['error_msg'];
                if (!empty($dm['cust_mob']))  $parts[] = 'Mob: ' . $dm['cust_mob'];
                if (!empty($dm['cust_city'])) $parts[] = $dm['cust_city'];
                if (!empty($dm['grandtotal2'])) $parts[] = 'Bill: ₹' . number_format(floatval($dm['grandtotal2']), 2);
                $is_ok = (strtolower((string)$dm['status']) === 'sent');
                $push(array(
                    'id'         => 'disp_mail_' . $dm['id'],
                    'date'       => $dt_only,
                    'time'       => $tm_fmt,
                    'sort_ts'    => (string)$dm['sent_at'],
                    'dept'       => 'DISPATCH',
                    'dept_label' => 'Sales / Dispatch',
                    'color'      => '#0ea5e9',
                    'icon'       => '📧',
                    'category'   => 'Dispatch Email Sent',
                    'ref_no'     => 'Inv ' . $dm['ref_no'],
                    'title'      => 'Invoice #' . $dm['ref_no'] . ' emailed to ' . $dm['cust_name'] . ' (' . $dm['to_email'] . ')',
                    'subtitle'   => (!empty($parts) ? (implode(' • ', $parts) . ' • ') : '') . 'Subject: ' . $dm['subject'],
                    'meta'       => 'Sent by: ' . ($dm['sent_by'] ?: 'System') . (!empty($dm['cc_email']) ? (' • CC: ' . $dm['cc_email']) : ''),
                    'badge_text' => $is_ok ? 'Mail Sent' : 'Mail Failed',
                    'badge_tone' => $is_ok ? 'ok' : 'bad',
                    'route'      => 'Dispatch/dispatch_list',
                ));
            }
        }

        // 5. STORE MATERIAL ISSUES
        if ($want('STORE')) {
            $siss = $this->db->query("
                SELECT R.indent_store_req_id, R.entry_date, R.dept, R.issue_type,
                       COALESCE(NULLIF(R.request_by,''), NULLIF(R.indentor,''), '-') AS req_by,
                       COUNT(D.details_id) AS item_cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.issuequnt,''), NULLIF(D.qunt,''), '0') AS DECIMAL(12,2))), 0) AS tot_qty,
                       GROUP_CONCAT(DISTINCT COALESCE(P.name, NULLIF(D.new_product_name,''), 'Item') SEPARATOR ', ') AS items_txt
                FROM indent_store_req R
                LEFT JOIN indent_store_req_details D ON D.indent_store_req_id = R.indent_store_req_id
                LEFT JOIN product P ON P.product_id = D.product_id
                WHERE R.entry_date BETWEEN ? AND ?
                GROUP BY R.indent_store_req_id
                ORDER BY R.entry_date DESC, R.indent_store_req_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($siss as $r) {
                $ts = $r['entry_date'] . ' 11:00:00';
                $push(array(
                    'id'         => 'iss_' . $r['indent_store_req_id'],
                    'date'       => $r['entry_date'],
                    'time'       => '11:00 AM',
                    'sort_ts'    => $ts,
                    'dept'       => 'STORE',
                    'dept_label' => 'Store & Stock',
                    'color'      => '#14b8a6',
                    'icon'       => '📦',
                    'category'   => 'Store Issue',
                    'ref_no'     => 'Issue #' . $r['indent_store_req_id'],
                    'title'      => 'Issued ' . number_format(floatval($r['tot_qty']), 1) . ' Qty (' . intval($r['item_cnt']) . ' items) to ' . ($r['dept'] ?: 'Shop Floor'),
                    'subtitle'   => mb_strimwidth((string)($r['items_txt'] ?: 'Store Material'), 0, 95, '...'),
                    'meta'       => 'Requested By: ' . $r['req_by'] . ($r['issue_type'] ? (' • ' . $r['issue_type']) : ''),
                    'badge_text' => number_format(floatval($r['tot_qty']), 1) . ' Issued',
                    'badge_tone' => 'info',
                    'route'      => 'Store/issue_list',
                ));
            }
        }

        // 6. MAINTENANCE & BREAKDOWNS
        if ($want('MAINTENANCE')) {
            $bds = $this->db->query("
                SELECT A.maint_problem_id, A.mc_no, A.break_down_date, A.break_down_time, A.type2, A.problem,
                       A.active, A.priority, A.breakdown_total_time_in_min, A.total_cost, M.name AS mname
                FROM maint_problem A
                LEFT JOIN machine_list M ON M.mc_id = CAST(A.mc_no AS UNSIGNED)
                WHERE A.break_down_date BETWEEN ? AND ?
                ORDER BY A.break_down_date DESC, A.maint_problem_id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($bds as $r) {
                $tm = $r['break_down_time'] ?: '10:00:00';
                $ts = $r['break_down_date'] . ' ' . $tm;
                $st = $r['active'] ?: 'Pending';
                $push(array(
                    'id'         => 'bd_' . $r['maint_problem_id'],
                    'date'       => $r['break_down_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'MAINTENANCE',
                    'dept_label' => 'Maintenance',
                    'color'      => '#ef4444',
                    'icon'       => '🔧',
                    'category'   => 'Machine Breakdown',
                    'ref_no'     => 'BD #' . $r['maint_problem_id'] . ' • ' . ($r['type2'] ?: 'BD'),
                    'title'      => ($r['mname'] ?: ('M/C #' . $r['mc_no'])) . ' — ' . mb_strimwidth((string)$r['problem'], 0, 65, '...'),
                    'subtitle'   => 'Priority: ' . ($r['priority'] ?: 'Medium') . ' • Downtime: ' . intval($r['breakdown_total_time_in_min']) . ' min' . (floatval($r['total_cost']) > 0 ? (' • Cost: ₹' . number_format(floatval($r['total_cost']), 0)) : ''),
                    'meta'       => 'Status: ' . $st,
                    'badge_text' => $st,
                    'badge_tone' => ($st === 'Complete' || $st === 'Completed') ? 'ok' : 'bad',
                    'route'      => 'Maintenance/list_breakdown',
                ));
            }
        }

        // 7. ENERGY / GATE METER READING
        if ($want('ENERGY') && $this->db->table_exists('energy_gate_reading')) {
            $erows = $this->db->query("
                SELECT id, reading_date, reading_time, meter_name, units_kwh, total_cost, power_factor,
                       max_demand_kva, dg_hours, recorded_by
                FROM energy_gate_reading
                WHERE company_id = ? AND reading_date BETWEEN ? AND ?
                ORDER BY reading_date DESC, id DESC
            ", array($cid, $from_date, $to_date))->result_array();
            foreach ($erows as $r) {
                $tm = ($r['reading_time'] && strlen($r['reading_time']) <= 5) ? ($r['reading_time'] . ':00') : ($r['reading_time'] ?: '08:00:00');
                $ts = $r['reading_date'] . ' ' . $tm;
                $push(array(
                    'id'         => 'eng_' . $r['id'],
                    'date'       => $r['reading_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'ENERGY',
                    'dept_label' => 'Energy / Utility',
                    'color'      => '#f59e0b',
                    'icon'       => '⚡',
                    'category'   => 'Gate Energy Meter',
                    'ref_no'     => $r['meter_name'] ?: 'Main Gate Meter',
                    'title'      => 'Electricity Consumed: ' . number_format(floatval($r['units_kwh']), 1) . ' kWh (₹' . number_format(floatval($r['total_cost']), 0) . ')',
                    'subtitle'   => 'PF: ' . number_format(floatval($r['power_factor']), 3) . ' • Peak MD: ' . number_format(floatval($r['max_demand_kva']), 1) . ' kVA' . (floatval($r['dg_hours']) > 0 ? (' • DG: ' . number_format(floatval($r['dg_hours']), 1) . ' Hrs') : ''),
                    'meta'       => $r['recorded_by'] ? ('Recorded By: ' . $r['recorded_by']) : 'Daily Gate Reading',
                    'badge_text' => number_format(floatval($r['units_kwh']), 0) . ' kWh',
                    'badge_tone' => 'warn',
                    'route'      => 'Welcome/energy_dashboard',
                ));
            }
        }

        // 8. GATE PASS (RGP & NRGP)
        if ($want('GATEPASS') && $this->db->table_exists('gate_pass')) {
            $grows = $this->db->query("
                SELECT id, pass_type, pass_no, pass_date, out_time, party_name, purpose_category,
                       machine_name, total_items, total_qty, total_approx_value, return_status
                FROM gate_pass
                WHERE status = 'Active' AND pass_date BETWEEN ? AND ?
                ORDER BY pass_date DESC, id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($grows as $r) {
                $tm = ($r['out_time'] && strlen($r['out_time']) <= 5) ? ($r['out_time'] . ':00') : '14:30:00';
                $ts = $r['pass_date'] . ' ' . $tm;
                $push(array(
                    'id'         => 'gp_' . $r['id'],
                    'date'       => $r['pass_date'],
                    'time'       => date('h:i A', strtotime($ts)),
                    'sort_ts'    => $ts,
                    'dept'       => 'GATEPASS',
                    'dept_label' => 'Gate Pass',
                    'color'      => '#ec4899',
                    'icon'       => '🚧',
                    'category'   => $r['pass_type'] . ' Gate Pass',
                    'ref_no'     => $r['pass_no'],
                    'title'      => $r['pass_type'] . ' ' . $r['pass_no'] . ' to ' . $r['party_name'] . ' (' . $r['purpose_category'] . ')',
                    'subtitle'   => intval($r['total_items']) . ' item(s) • Qty: ' . number_format(floatval($r['total_qty']), 1) . ($r['machine_name'] ? (' • M/C: ' . $r['machine_name']) : ''),
                    'meta'       => 'Approx Val: ₹' . number_format(floatval($r['total_approx_value']), 0) . ' • ' . $r['return_status'],
                    'badge_text' => $r['pass_type'],
                    'badge_tone' => ($r['return_status'] === 'Returned' || $r['pass_type'] === 'NRGP') ? 'ok' : 'warn',
                    'route'      => 'Gatepass/list_all',
                ));
            }
        }

        // 9. ACCOUNTS VOUCHERS
        if ($want('ACCOUNTS') && $this->db->table_exists('acc_vouchers')) {
            $vrows = $this->db->query("
                SELECT id, voucher_no, date, type, narration, total_amount
                FROM acc_vouchers
                WHERE status = 'Active' AND date BETWEEN ? AND ?
                ORDER BY date DESC, id DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($vrows as $r) {
                $ts = $r['date'] . ' 17:00:00';
                $push(array(
                    'id'         => 'acc_' . $r['id'],
                    'date'       => $r['date'],
                    'time'       => '05:00 PM',
                    'sort_ts'    => $ts,
                    'dept'       => 'ACCOUNTS',
                    'dept_label' => 'Accounts',
                    'color'      => '#22c55e',
                    'icon'       => '💰',
                    'category'   => $r['type'] . ' Voucher',
                    'ref_no'     => $r['voucher_no'],
                    'title'      => $r['type'] . ' Voucher ' . $r['voucher_no'] . ' — ₹' . number_format(floatval($r['total_amount']), 0),
                    'subtitle'   => mb_strimwidth((string)($r['narration'] ?: 'Accounting journal posted'), 0, 100, '...'),
                    'meta'       => 'Double-Entry Ledger Entry',
                    'badge_text' => '₹' . number_format(floatval($r['total_amount']), 0),
                    'badge_tone' => in_array($r['type'], array('Receipt', 'Sales'), true) ? 'ok' : 'info',
                    'route'      => 'account/daybook',
                ));
            }
        }

        // 10. HR & ATTENDANCE (Daily Attendance Summary + Leaves + New Joinings)
        if ($want('HR')) {
            $att_days = $this->db->query("
                SELECT entry_date AS dt, COUNT(*) AS total_marks,
                       SUM(CASE WHEN UPPER(duty_type) = 'P' THEN 1 ELSE 0 END) AS p_cnt,
                       SUM(CASE WHEN UPPER(duty_type) = 'A' THEN 1 ELSE 0 END) AS a_cnt,
                       SUM(CASE WHEN UPPER(duty_type) IN ('HA','HL') THEN 1 ELSE 0 END) AS h_cnt,
                       SUM(CASE WHEN UPPER(duty_type) IN ('CL','SL','EL','L','OL') THEN 1 ELSE 0 END) AS l_cnt,
                       SUM(CASE WHEN UPPER(duty_type) IN ('R','S','H') THEN 1 ELSE 0 END) AS r_cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(ot_hours,''),'0') AS DECIMAL(8,2))), 0) AS ot_hrs
                FROM daily_attendance
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY entry_date
                ORDER BY entry_date DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($att_days as $r) {
                $ts = $r['dt'] . ' 09:30:00';
                $push(array(
                    'id'         => 'hratt_' . $r['dt'],
                    'date'       => $r['dt'],
                    'time'       => '09:30 AM',
                    'sort_ts'    => $ts,
                    'dept'       => 'HR',
                    'dept_label' => 'HR & Attendance',
                    'color'      => '#38bdf8',
                    'icon'       => '👥',
                    'category'   => 'Daily Attendance',
                    'ref_no'     => date('d M', strtotime($r['dt'])),
                    'title'      => 'Attendance Summary: ' . intval($r['p_cnt']) . ' Present, ' . intval($r['a_cnt']) . ' Absent, ' . intval($r['l_cnt']) . ' Leave',
                    'subtitle'   => 'Total Punches: ' . intval($r['total_marks']) . ' • Half Day: ' . intval($r['h_cnt']) . ' • Rest: ' . intval($r['r_cnt']) . ' • OT: ' . number_format(floatval($r['ot_hrs']), 1) . ' Hrs',
                    'meta'       => 'Workforce Daily Roll Call',
                    'badge_text' => intval($r['p_cnt']) . ' Present',
                    'badge_tone' => 'ok',
                    'route'      => 'Hr/punch_reports2',
                ));
            }

            if ($this->db->table_exists('emp_leave')) {
                $lrows = $this->db->query("
                    SELECT L.id, L.emp_code, L.reason_for, L.reason, L.ask_from_date, L.ask_to_date,
                           L.ask_total_days, L.save_date, DATE(L.save_date) AS dt,
                           TRIM(CONCAT(COALESCE(E.first_name,''), ' ', COALESCE(E.last_name,''))) AS emp_name
                    FROM emp_leave L
                    LEFT JOIN employee E ON E.emp_code = L.emp_code
                    WHERE (DATE(L.save_date) BETWEEN ? AND ? OR L.ask_from_date BETWEEN ? AND ?)
                    ORDER BY L.id DESC
                    LIMIT 25
                ", array($from_date, $to_date, $from_date, $to_date))->result_array();
                foreach ($lrows as $r) {
                    $dt = ($r['dt'] >= $from_date && $r['dt'] <= $to_date) ? $r['dt'] : $r['ask_from_date'];
                    $ts = $r['save_date'] ?: ($dt . ' 10:30:00');
                    $push(array(
                        'id'         => 'hrlv_' . $r['id'],
                        'date'       => $dt,
                        'time'       => date('h:i A', strtotime($ts)),
                        'sort_ts'    => $ts,
                        'dept'       => 'HR',
                        'dept_label' => 'HR & Attendance',
                        'color'      => '#0ea5e9',
                        'icon'       => '🗓',
                        'category'   => 'Leave Request',
                        'ref_no'     => $r['emp_code'],
                        'title'      => (trim($r['emp_name']) ?: $r['emp_code']) . ' applied for ' . intval($r['ask_total_days']) . 'd Leave (' . ($r['reason_for'] ?: 'Leave') . ')',
                        'subtitle'   => $r['ask_from_date'] . ' to ' . $r['ask_to_date'] . ($r['reason'] ? (' • ' . mb_strimwidth((string)$r['reason'], 0, 70, '...')) : ''),
                        'meta'       => 'HR Leave Management',
                        'badge_text' => intval($r['ask_total_days']) . ' Day(s)',
                        'badge_tone' => 'warn',
                        'route'      => 'Welcome/hr2',
                    ));
                }
            }
        }

        // 11. EXTENDED 12 FACTORY MODULES (Sales, PlantOps, Commercial, Governance)
        if ($want('DISPATCH') && $this->db->table_exists('erp_product_costing')) {
            $rows = $this->db->query("SELECT * FROM erp_product_costing WHERE company_id = ? AND costing_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['costing_date'] . ' 12:00:00');
                $push(array(
                    'id' => 'cst_' . $r['id'], 'date' => $r['costing_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'DISPATCH', 'dept_label' => 'Sales & Costing', 'color' => '#f97316', 'icon' => '💰',
                    'category' => 'Product Costing', 'ref_no' => $r['costing_no'],
                    'title' => 'Costing ' . $r['costing_no'] . ' — ' . $r['product_name'] . ' (Mfg ₹' . number_format($r['total_mfg_cost_per_kg'], 2) . '/Kg)',
                    'subtitle' => 'RM ₹' . number_format($r['rm_cost_per_kg'], 2) . ' • Suggested Sale ₹' . number_format($r['suggested_sale_rate'], 2) . '/Kg (' . $r['margin_pct'] . '% margin)',
                    'meta' => 'By: ' . ($r['created_by'] ?: 'Admin'), 'badge_text' => '₹' . number_format($r['suggested_sale_rate'], 0) . '/Kg', 'badge_tone' => 'info', 'route' => 'Sales/costing',
                ));
            }
        }
        if ($want('DISPATCH') && $this->db->table_exists('erp_quotations')) {
            $rows = $this->db->query("SELECT * FROM erp_quotations WHERE company_id = ? AND quote_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['quote_date'] . ' 12:30:00');
                $push(array(
                    'id' => 'qtn_' . $r['id'], 'date' => $r['quote_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'DISPATCH', 'dept_label' => 'Sales CRM', 'color' => '#3b82f6', 'icon' => '📝',
                    'category' => 'Sales Quotation', 'ref_no' => $r['quote_no'],
                    'title' => 'Quotation ' . $r['quote_no'] . ' for ' . $r['customer_name'] . ' — ₹' . number_format($r['grand_total'], 0),
                    'subtitle' => 'Status: ' . $r['status'] . ($r['converted_schedule_ids'] ? (' • Converted to Order #' . $r['converted_schedule_ids']) : '') . ' • Valid till ' . ($r['valid_until'] ?: '-'),
                    'meta' => 'By: ' . ($r['created_by'] ?: 'Sales'), 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Won' ? 'ok' : 'info'), 'route' => 'Sales/quotation_list',
                ));
            }
        }
        if ($want('DISPATCH') && $this->db->table_exists('erp_reel_movements')) {
            $rows = $this->db->query("SELECT M.*, COALESCE(R.reel_name,'Reel') AS rname FROM erp_reel_movements M LEFT JOIN erp_reel_master R ON R.id = M.reel_id WHERE M.company_id = ? AND M.move_date BETWEEN ? AND ? ORDER BY M.id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['move_date'] . ' 15:00:00');
                $push(array(
                    'id' => 'rl_' . $r['id'], 'date' => $r['move_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'DISPATCH', 'dept_label' => 'Reels Ledger', 'color' => '#a855f7', 'icon' => '🛞',
                    'category' => $r['move_type'], 'ref_no' => $r['ref_invoice_no'] ?: ('Reel #' . $r['id']),
                    'title' => $r['move_type'] . ': ' . intval($r['qty']) . ' × ' . $r['rname'] . ($r['customer_name'] ? (' — ' . $r['customer_name']) : ''),
                    'subtitle' => ($r['remarks'] ?: 'Returnable reel tracking') . ($r['due_return_date'] ? (' • Return Due: ' . $r['due_return_date']) : ''),
                    'meta' => 'By: ' . ($r['created_by'] ?: 'Admin'), 'badge_text' => intval($r['qty']) . ' Reels', 'badge_tone' => ($r['move_type'] === 'Return from Customer' ? 'ok' : 'warn'), 'route' => 'Plantops/reels',
                ));
            }
        }
        if ($want('MAINTENANCE') && $this->db->table_exists('erp_pm_logs')) {
            $rows = $this->db->query("SELECT L.*, COALESCE(S.machine_name,'Machine') AS mname, COALESCE(S.task_title,'PM Task') AS ttitle FROM erp_pm_logs L LEFT JOIN erp_pm_schedules S ON S.id = L.schedule_id WHERE L.company_id = ? AND L.done_date BETWEEN ? AND ? ORDER BY L.id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['done_date'] . ' 14:00:00');
                $push(array(
                    'id' => 'pm_' . $r['id'], 'date' => $r['done_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'MAINTENANCE', 'dept_label' => 'Preventive Maint.', 'color' => '#10b981', 'icon' => '🛠️',
                    'category' => 'PM Completed', 'ref_no' => 'PM #' . $r['id'],
                    'title' => $r['mname'] . ' — ' . $r['ttitle'],
                    'subtitle' => ($r['findings'] ?: 'Checklist OK') . ' • Next Due: ' . ($r['next_due_date'] ?: '-'),
                    'meta' => 'Tech: ' . ($r['done_by'] ?: 'Maintenance'), 'badge_text' => 'PM Done', 'badge_tone' => 'ok', 'route' => 'Plantops/pm_calibration',
                ));
            }
        }
        if ($want('QC') && $this->db->table_exists('erp_calibrations')) {
            $rows = $this->db->query("SELECT * FROM erp_calibrations WHERE company_id = ? AND last_cal_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['last_cal_date'] . ' 11:30:00');
                $push(array(
                    'id' => 'cal_' . $r['id'], 'date' => $r['last_cal_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'QC', 'dept_label' => 'QC Calibration', 'color' => '#06b6d4', 'icon' => '🎯',
                    'category' => 'Instrument Calibration', 'ref_no' => $r['instrument_code'],
                    'title' => 'Calibrated ' . $r['instrument_name'] . ' (' . $r['instrument_code'] . ')',
                    'subtitle' => 'Agency: ' . ($r['cal_agency'] ?: 'NABL Lab') . ' • Cert: ' . ($r['cert_no'] ?: '-') . ' • Valid Till: ' . $r['due_date'],
                    'meta' => $r['department'], 'badge_text' => $r['status'], 'badge_tone' => 'ok', 'route' => 'Plantops/pm_calibration',
                ));
            }
        }
        if ($want('STORE') && $this->db->table_exists('erp_stock_audits')) {
            $rows = $this->db->query("SELECT * FROM erp_stock_audits WHERE company_id = ? AND audit_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['audit_date'] . ' 16:00:00');
                $push(array(
                    'id' => 'aud_' . $r['id'], 'date' => $r['audit_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'STORE', 'dept_label' => 'Stock Audit', 'color' => '#14b8a6', 'icon' => '📊',
                    'category' => 'Physical Stock Audit', 'ref_no' => $r['audit_no'],
                    'title' => 'Stock Audit ' . $r['audit_no'] . ' (' . $r['category'] . ' • ' . intval($r['total_items']) . ' items)',
                    'subtitle' => 'Net Variance: ' . number_format($r['total_variance_kg'], 2) . ' Kg (₹' . number_format($r['total_variance_val'], 0) . ')',
                    'meta' => 'By: ' . ($r['conducted_by'] ?: 'Store'), 'badge_text' => $r['status'], 'badge_tone' => 'info', 'route' => 'Plantops/qr_audit',
                ));
            }
        }
        if ($want('PURCHASE') && $this->db->table_exists('erp_purchase_indents')) {
            $rows = $this->db->query("SELECT * FROM erp_purchase_indents WHERE company_id = ? AND indent_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['indent_date'] . ' 10:30:00');
                $push(array(
                    'id' => 'ind_' . $r['id'], 'date' => $r['indent_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'PURCHASE', 'dept_label' => 'Procurement', 'color' => '#8b5cf6', 'icon' => '🛒',
                    'category' => 'Purchase Indent', 'ref_no' => $r['indent_no'],
                    'title' => 'Indent ' . $r['indent_no'] . ': ' . number_format($r['req_qty'], 1) . ' ' . $r['unit_name'] . ' ' . $r['product_name'],
                    'subtitle' => 'Dept: ' . $r['department'] . ' • Priority: ' . $r['priority'] . ' • Needed: ' . ($r['needed_by'] ?: '-'),
                    'meta' => 'By: ' . ($r['requested_by'] ?: 'Store'), 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Approved' ? 'ok' : 'warn'), 'route' => 'Commercial/procurement',
                ));
            }
        }
        if ($want('PURCHASE') && $this->db->table_exists('erp_rfq_comparisons')) {
            $rows = $this->db->query("SELECT * FROM erp_rfq_comparisons WHERE company_id = ? AND rfq_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['rfq_date'] . ' 11:45:00');
                $push(array(
                    'id' => 'rfq_' . $r['id'], 'date' => $r['rfq_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'PURCHASE', 'dept_label' => 'Procurement', 'color' => '#6366f1', 'icon' => '⚖️',
                    'category' => 'RFQ Comparison', 'ref_no' => $r['rfq_no'],
                    'title' => 'RFQ ' . $r['rfq_no'] . ' — L1 Winner: ' . $r['selected_supplier_name'] . ' @ ₹' . number_format($r['selected_rate'], 2) . '/Kg',
                    'subtitle' => $r['product_name'] . ' • Qty: ' . number_format($r['qty_kg'], 1) . ' Kg',
                    'meta' => 'By: ' . ($r['created_by'] ?: 'Purchase'), 'badge_text' => 'L1 Locked', 'badge_tone' => 'ok', 'route' => 'Commercial/procurement',
                ));
            }
        }
        if ($want('PURCHASE') && $this->db->table_exists('erp_jobwork_challans')) {
            $rows = $this->db->query("SELECT * FROM erp_jobwork_challans WHERE company_id = ? AND challan_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['challan_date'] . ' 13:00:00');
                $push(array(
                    'id' => 'jw_' . $r['id'], 'date' => $r['challan_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'PURCHASE', 'dept_label' => 'Job Work 57F4', 'color' => '#d97706', 'icon' => '🏭',
                    'category' => 'Job Work (' . $r['process_type'] . ')', 'ref_no' => $r['challan_no'],
                    'title' => 'Job Work ' . $r['challan_no'] . ' to ' . $r['vendor_name'] . ' (' . number_format($r['issued_qty_kg'], 1) . ' Kg)',
                    'subtitle' => $r['material_desc'] . ' • Received: ' . number_format($r['received_qty_kg'], 1) . ' Kg',
                    'meta' => 'Status: ' . $r['status'], 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Closed' ? 'ok' : 'warn'), 'route' => 'Commercial/jobwork',
                ));
            }
        }
        if ($want('GATEPASS') && $this->db->table_exists('erp_gate_vehicles')) {
            $rows = $this->db->query("SELECT * FROM erp_gate_vehicles WHERE company_id = ? AND entry_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['in_time'] ?: ($r['entry_date'] . ' 09:00:00');
                $push(array(
                    'id' => 'gveh_' . $r['id'], 'date' => $r['entry_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'GATEPASS', 'dept_label' => 'Main Gate', 'color' => '#ec4899', 'icon' => '🚛',
                    'category' => 'Gate Vehicle (' . $r['direction'] . ')', 'ref_no' => $r['gate_entry_no'],
                    'title' => 'Vehicle ' . $r['vehicle_no'] . ' — ' . ($r['party_name'] ?: $r['direction']) . ' (Net ' . number_format($r['net_wt_kg'], 1) . ' Kg)',
                    'subtitle' => ($r['material_summary'] ?: 'Gate weighment') . ' • Driver: ' . ($r['driver_name'] ?: '-'),
                    'meta' => 'Status: ' . $r['status'], 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Exited' ? 'ok' : 'warn'), 'route' => 'Governance/gate_register',
                ));
            }
        }
        if ($want('GATEPASS') && $this->db->table_exists('erp_gate_visitors')) {
            $rows = $this->db->query("SELECT * FROM erp_gate_visitors WHERE company_id = ? AND visit_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['in_time'] ?: ($r['visit_date'] . ' 10:00:00');
                $push(array(
                    'id' => 'gvis_' . $r['id'], 'date' => $r['visit_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'GATEPASS', 'dept_label' => 'Main Gate', 'color' => '#f472b6', 'icon' => '🪪',
                    'category' => 'Visitor Pass', 'ref_no' => $r['pass_no'],
                    'title' => 'Visitor ' . $r['visitor_name'] . ($r['visitor_company'] ? (' (' . $r['visitor_company'] . ')') : '') . ' to meet ' . ($r['whom_to_meet'] ?: 'Office'),
                    'subtitle' => $r['purpose'] ?: 'Factory visit',
                    'meta' => 'Badge: ' . ($r['badge_no'] ?: '-'), 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Checked Out' ? 'ok' : 'info'), 'route' => 'Governance/gate_register',
                ));
            }
        }
        if ($want('QC') && $this->db->table_exists('erp_capa_complaints')) {
            $rows = $this->db->query("SELECT * FROM erp_capa_complaints WHERE company_id = ? AND complaint_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['complaint_date'] . ' 15:30:00');
                $push(array(
                    'id' => 'capa_' . $r['id'], 'date' => $r['complaint_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'QC', 'dept_label' => 'QC / ISO CAPA', 'color' => '#ef4444', 'icon' => '🎯',
                    'category' => '8D CAPA (' . $r['severity'] . ')', 'ref_no' => $r['capa_no'],
                    'title' => 'CAPA ' . $r['capa_no'] . ' — ' . $r['customer_name'] . ' (' . $r['defect_category'] . ')',
                    'subtitle' => $r['product_name'] . ($r['spool_batch_no'] ? (' • Spool ' . $r['spool_batch_no']) : '') . ' • Owner: ' . $r['owner_name'],
                    'meta' => 'Status: ' . $r['status'], 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Closed' ? 'ok' : 'bad'), 'route' => 'Governance/capa',
                ));
            }
        }
        if ($want('ACCOUNTS') && $this->db->table_exists('erp_db_backups')) {
            $rows = $this->db->query("SELECT * FROM erp_db_backups WHERE company_id = ? AND DATE(created_at) BETWEEN ? AND ? ORDER BY id DESC LIMIT 15", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $dt = substr((string)$r['created_at'], 0, 10);
                $push(array(
                    'id' => 'bkp_' . $r['id'], 'date' => $dt, 'time' => date('h:i A', strtotime($r['created_at'])), 'sort_ts' => $r['created_at'],
                    'dept' => 'ACCOUNTS', 'dept_label' => 'System Safety', 'color' => '#22c55e', 'icon' => '💾',
                    'category' => 'DB Backup', 'ref_no' => $r['file_name'],
                    'title' => 'Full Database Backup Taken (' . number_format($r['size_kb'], 1) . ' KB • ' . intval($r['tables_count']) . ' tables)',
                    'subtitle' => $r['file_name'], 'meta' => 'By: ' . ($r['created_by'] ?: 'Admin'),
                    'badge_text' => 'Backed Up', 'badge_tone' => 'ok', 'route' => 'Governance/system_hub',
                ));
            }
        }
        if ($want('HR') && $this->db->table_exists('mom')) {
            $m_rows = $this->db->query("
                SELECT M.*,
                       (SELECT COUNT(*) FROM mom_points P WHERE P.mom_id = M.mom_id) AS pt_tot,
                       (SELECT COUNT(*) FROM mom_points P WHERE P.mom_id = M.mom_id AND P.point_status = 'Completed') AS pt_done
                FROM mom M
                WHERE (M.entry_date BETWEEN ? AND ?)
                   OR (M.target_date IS NOT NULL AND M.target_date != '0000-00-00' AND M.target_date BETWEEN ? AND ?)
                ORDER BY M.mom_id DESC
                LIMIT 50
            ", array($from_date, $to_date, $from_date, $to_date))->result_array();

            $m_icons = array('Meeting' => '🤝', 'Audit' => '🔍', 'Work' => '📋', 'Reminder' => '🔔', 'Todo' => '✅');
            $today_d = date('Y-m-d');
            foreach ($m_rows as $mr) {
                $et    = !empty($mr['entry_type']) ? $mr['entry_type'] : 'Meeting';
                $ic    = isset($m_icons[$et]) ? $m_icons[$et] : '📋';
                $ttl   = !empty($mr['title']) ? $mr['title'] : mb_strimwidth((string)($mr['review'] ?? ''), 0, 80, '...');
                $tdate = (!empty($mr['target_date']) && $mr['target_date'] !== '0000-00-00') ? $mr['target_date'] : '';
                $edate = (!empty($mr['entry_date']) && $mr['entry_date'] !== '0000-00-00') ? $mr['entry_date'] : '';
                $rtime = trim((string)($mr['reminder_time'] ?? ''));
                $prio  = !empty($mr['priority_label']) ? $mr['priority_label'] : 'Normal';
                $pt_tot  = intval($mr['pt_tot'] ?? 0);
                $pt_done = intval($mr['pt_done'] ?? 0);
                $pt_info = ($pt_tot > 0) ? (" • Points: {$pt_done}/{$pt_tot}") : '';

                // 1) Show Due / Reminder event on target_date (highlighted when due today!)
                $has_due_in_range = ($tdate !== '' && $tdate >= $from_date && $tdate <= $to_date);
                if ($has_due_in_range) {
                    $tm_sql = ($rtime !== '') ? (substr($rtime, 0, 5) . ':00') : '09:00:00';
                    $tm_disp = ($rtime !== '') ? date('h:i A', strtotime($rtime)) : '09:00 AM';
                    $is_done = ($mr['status'] === 'Completed');
                    $is_today_due = ($tdate === $today_d && !$is_done);
                    $push(array(
                        'id'         => 'mom_due_' . $mr['mom_id'],
                        'date'       => $tdate,
                        'time'       => $tm_disp,
                        'sort_ts'    => $tdate . ' ' . $tm_sql,
                        'dept'       => 'HR',
                        'dept_label' => 'Reminders & Tasks',
                        'color'      => $is_today_due ? '#ef4444' : '#e37209',
                        'icon'       => $is_today_due ? '🔔' : $ic,
                        'category'   => ($is_today_due ? ('Due Today • ' . $et) : ($et . ' Target')),
                        'ref_no'     => '#' . $mr['mom_id'],
                        'title'      => ($is_today_due ? '[TODAY] ' : '') . $et . ': ' . $ttl,
                        'subtitle'   => (!empty($mr['resp']) ? ('Owner: ' . $mr['resp'] . ' • ') : '')
                                        . (!empty($mr['department']) ? ('Dept: ' . $mr['department'] . ' • ') : '')
                                        . 'Priority: ' . $prio . $pt_info,
                        'meta'       => (!empty($mr['reminder_notified_date']) && $mr['reminder_notified_date'] === $today_d) ? '📲 Telegram Notified' : 'Meetings & Reminders Hub',
                        'badge_text' => $is_done ? 'Completed' : ($is_today_due ? 'Due Today' : ($mr['status'] ?: 'Pending')),
                        'badge_tone' => $is_done ? 'ok' : ($is_today_due ? 'bad' : 'warn'),
                        'route'      => 'Meeting/list_mom',
                    ));
                }

                // 2) Show creation entry on entry_date if different from target_date (avoids duplicate same-day card)
                if ($edate !== '' && $edate >= $from_date && $edate <= $to_date && $edate !== $tdate) {
                    $ts = $edate . ' 11:00:00';
                    $push(array(
                        'id'         => 'mom_' . $mr['mom_id'],
                        'date'       => $edate,
                        'time'       => '11:00 AM',
                        'sort_ts'    => $ts,
                        'dept'       => 'HR',
                        'dept_label' => 'Reminders & Tasks',
                        'color'      => '#0284c7',
                        'icon'       => $ic,
                        'category'   => $et . ' Created',
                        'ref_no'     => '#' . $mr['mom_id'],
                        'title'      => $et . ': ' . $ttl,
                        'subtitle'   => (!empty($mr['resp']) ? ('Owner: ' . $mr['resp'] . ' • ') : '') . ($tdate ? ('Target: ' . date('d M', strtotime($tdate))) : '') . $pt_info,
                        'meta'       => 'Priority: ' . $prio,
                        'badge_text' => $mr['status'] ?: 'Pending',
                        'badge_tone' => ($mr['status'] === 'Completed' ? 'ok' : ($mr['status'] === 'Under Process' ? 'info' : 'warn')),
                        'route'      => 'Meeting/list_mom',
                    ));
                }
            }
        }

        // ---- Today's New Modules: Daily Karcha/Kamai, Scrap Recovery, Landed Cost, Proforma Invoice, Photo Proofs ----
        if ($want('ACCOUNTS') && $this->db->table_exists('erp_daily_cashbook')) {
            $rows = $this->db->query("SELECT * FROM erp_daily_cashbook WHERE company_id = ? AND entry_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 40", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $is_in = (strcasecmp($r['entry_type'], 'Income') === 0);
                $ts = $r['created_at'] ?: ($r['entry_date'] . ' 16:00:00');
                $push(array(
                    'id' => 'dcb_' . $r['id'], 'date' => $r['entry_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'ACCOUNTS', 'dept_label' => 'Daily Cashbook', 'color' => $is_in ? '#22c55e' : '#ef4444', 'icon' => $is_in ? '💵' : '💸',
                    'category' => $is_in ? 'Kamai (Income)' : 'Karcha (Expense)', 'ref_no' => '#' . $r['id'],
                    'title' => ($is_in ? 'Kamai: ' : 'Karcha: ') . $r['party_or_title'] . ' (₹' . number_format(floatval($r['amount']), 2) . ')',
                    'subtitle' => ($r['category'] ?: 'General') . ' • Mode: ' . ($r['payment_mode'] ?: 'Cash'),
                    'meta' => 'By: ' . ($r['created_by'] ?: 'Admin'),
                    'badge_text' => $is_in ? '+₹' . number_format(floatval($r['amount']), 0) : '-₹' . number_format(floatval($r['amount']), 0),
                    'badge_tone' => $is_in ? 'ok' : 'bad', 'route' => 'Insights/cashflow_daily',
                ));
            }
        }
        if ($want('PRODUCTION') && $this->db->table_exists('erp_scrap_recoveries')) {
            $rows = $this->db->query("SELECT * FROM erp_scrap_recoveries WHERE company_id = ? AND sale_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['sale_date'] . ' 15:00:00');
                $push(array(
                    'id' => 'scrr_' . $r['id'], 'date' => $r['sale_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'PRODUCTION', 'dept_label' => 'Scrap Recovery', 'color' => '#16a34a', 'icon' => '♻️',
                    'category' => 'Scrap Sale', 'ref_no' => $r['invoice_no'] ?: ('SCR-' . $r['id']),
                    'title' => 'Scrap Sold to ' . $r['buyer_name'] . ' — ' . number_format(floatval($r['qty_kg']), 1) . ' Kg (₹' . number_format(floatval($r['total_amount']), 0) . ')',
                    'subtitle' => trim($r['material_type'] . ' ' . $r['grade_name']) . ' @ ₹' . number_format(floatval($r['rate_per_kg']), 2) . '/Kg',
                    'meta' => 'Mode: ' . ($r['payment_mode'] ?: 'Bank'), 'badge_text' => 'Recovered', 'badge_tone' => 'ok', 'route' => 'Insights/scrap_pareto',
                ));
            }
        }
        if ($want('PO') && $this->db->table_exists('erp_landed_cost_log')) {
            $rows = $this->db->query("SELECT * FROM erp_landed_cost_log WHERE company_id = ? AND calc_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['calc_date'] . ' 14:00:00');
                $push(array(
                    'id' => 'lcl_' . $r['id'], 'date' => $r['calc_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'PO', 'dept_label' => 'Landed Cost', 'color' => '#0ea5e9', 'icon' => '🚚',
                    'category' => 'TDS / Landed Cost', 'ref_no' => $r['invoice_no'] ?: ('LC-' . $r['id']),
                    'title' => 'Landed Cost Calculated: ' . ($r['supplier_name'] ?: 'Purchase Bill') . ' @ ₹' . number_format(floatval($r['landed_rate_per_kg']), 2) . '/Kg',
                    'subtitle' => 'Basic: ₹' . number_format(floatval($r['basic_rate_per_kg']), 2) . '/Kg • Overhead: ₹' . number_format(floatval($r['overhead_per_kg']), 2) . '/Kg • TDS: ₹' . number_format(floatval($r['tds_amount']), 0),
                    'meta' => number_format(floatval($r['total_qty_kg']), 1) . ' Kg', 'badge_text' => 'Verified', 'badge_tone' => 'info', 'route' => 'Insights/wire_price_trend',
                ));
            }
        }
        if ($want('DISPATCH') && $this->db->table_exists('erp_proforma_invoices')) {
            $rows = $this->db->query("SELECT * FROM erp_proforma_invoices WHERE company_id = ? AND pi_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $ts = $r['created_at'] ?: ($r['pi_date'] . ' 12:30:00');
                $push(array(
                    'id' => 'pi_' . $r['id'], 'date' => $r['pi_date'], 'time' => date('h:i A', strtotime($ts)), 'sort_ts' => $ts,
                    'dept' => 'DISPATCH', 'dept_label' => 'Proforma Invoice', 'color' => '#8b5cf6', 'icon' => '🧾',
                    'category' => 'Proforma (PI)', 'ref_no' => $r['pi_no'],
                    'title' => 'PI ' . $r['pi_no'] . ' — ' . $r['customer_name'] . ' (₹' . number_format(floatval($r['grand_total']), 2) . ')',
                    'subtitle' => 'Advance Rec: ₹' . number_format(floatval($r['advance_received']), 2) . ($r['quotation_no'] ? (' • From ' . $r['quotation_no']) : ''),
                    'meta' => 'Status: ' . $r['status'], 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Full Advance' ? 'ok' : 'info'), 'route' => 'Sales/proforma_list',
                ));
            }
        }
        if ($want('DISPATCH') && $this->db->table_exists('erp_media_proofs')) {
            $rows = $this->db->query("SELECT * FROM erp_media_proofs WHERE company_id = ? AND DATE(uploaded_at) BETWEEN ? AND ? ORDER BY id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $dt = substr((string)$r['uploaded_at'], 0, 10);
                $push(array(
                    'id' => 'mp_' . $r['id'], 'date' => $dt, 'time' => date('h:i A', strtotime($r['uploaded_at'])), 'sort_ts' => $r['uploaded_at'],
                    'dept' => 'DISPATCH', 'dept_label' => 'Gate / Dispatch Proof', 'color' => '#9333ea', 'icon' => '📷',
                    'category' => 'Photo Proof', 'ref_no' => strtoupper($r['module_type']) . ' #' . $r['ref_id'],
                    'title' => ($r['photo_label'] ?: 'Loading Photo') . ' uploaded for ' . ucfirst($r['module_type']) . ' #' . $r['ref_id'],
                    'subtitle' => 'By: ' . ($r['uploaded_by'] ?: 'Gate'),
                    'meta' => 'Proof Attached', 'badge_text' => 'Photo Saved', 'badge_tone' => 'info',
                    'route' => ($r['module_type'] === 'gatepass' ? 'Gatepass/list_all' : 'Dispatch/dispatch_list'),
                ));
            }
        }

        // ISO 9001:2015 Live Events on Timeline (Calibration, Audits/MRM, Customer Feedback, Training, Risks)
        if ($this->db->table_exists('iso_calibration')) {
            $rows = $this->db->query("SELECT * FROM iso_calibration WHERE company_id = ? AND (calib_date BETWEEN ? AND ? OR next_due_date BETWEEN ? AND ?) ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $dt = ($r['calib_date'] >= $from_date && $r['calib_date'] <= $to_date) ? $r['calib_date'] : $r['next_due_date'];
                $is_due = ($r['next_due_date'] && $r['next_due_date'] <= date('Y-m-d', strtotime('+30 days')));
                $push(array(
                    'id' => 'isocal_' . $r['id'], 'date' => $dt, 'time' => '09:00 AM', 'sort_ts' => $dt . ' 09:00:00',
                    'dept' => 'QC', 'dept_label' => 'ISO Calibration', 'color' => '#0284c7', 'icon' => '📏',
                    'category' => 'ISO Calibration', 'ref_no' => $r['equip_code'] . ' (MC-QMS-F-09)',
                    'title' => $r['equip_name'] . ' — Due: ' . ($r['next_due_date'] ? date('d M Y', strtotime($r['next_due_date'])) : '-'),
                    'subtitle' => 'Location: ' . ($r['location'] ?: 'QC Lab') . ' • Cert: ' . ($r['cert_no'] ?: '-'),
                    'meta' => 'Result: ' . $r['result_status'], 'badge_text' => $is_due ? 'DUE SOON' : 'VALID', 'badge_tone' => $is_due ? 'warn' : 'ok',
                    'route' => 'Iso/calibration',
                ));
            }
        }
        if ($this->db->table_exists('iso_audits')) {
            $rows = $this->db->query("SELECT * FROM iso_audits WHERE company_id = ? AND audit_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $push(array(
                    'id' => 'isoaud_' . $r['id'], 'date' => $r['audit_date'], 'time' => '10:30 AM', 'sort_ts' => $r['audit_date'] . ' 10:30:00',
                    'dept' => 'QC', 'dept_label' => 'ISO Audit / MRM', 'color' => '#7c3aed', 'icon' => '🕵',
                    'category' => $r['record_type'], 'ref_no' => $r['audit_no'] . ' (MC-QMS-F-11)',
                    'title' => $r['finding_type'] . ': ' . mb_strimwidth((string)$r['finding_text'], 0, 90, '...'),
                    'subtitle' => 'Dept: ' . ($r['department'] ?: '-') . ' • Auditor: ' . ($r['auditor'] ?: '-'),
                    'meta' => 'Clause ' . ($r['clause_ref'] ?: '-'), 'badge_text' => $r['status'], 'badge_tone' => ($r['status'] === 'Closed' ? 'ok' : 'warn'),
                    'route' => 'Iso/audits',
                ));
            }
        }
        if ($this->db->table_exists('iso_feedback')) {
            $rows = $this->db->query("SELECT * FROM iso_feedback WHERE company_id = ? AND feedback_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $push(array(
                    'id' => 'isofb_' . $r['id'], 'date' => $r['feedback_date'], 'time' => '12:00 PM', 'sort_ts' => $r['feedback_date'] . ' 12:00:00',
                    'dept' => 'DISPATCH', 'dept_label' => 'Customer Feedback', 'color' => '#0ea5e9', 'icon' => '😊',
                    'category' => 'ISO Feedback', 'ref_no' => 'MC-QMS-F-15',
                    'title' => $r['customer_name'] . ' — Rating: ' . $r['overall_pct'] . '%',
                    'subtitle' => 'Q:' . $r['quality_score'] . ' D:' . $r['delivery_score'] . ' P:' . $r['packing_score'] . ' S:' . $r['service_score'] . ($r['comments'] ? ' • ' . $r['comments'] : ''),
                    'meta' => 'Clause 9.1.2', 'badge_text' => $r['overall_pct'] >= 80 ? 'Happy' : ($r['overall_pct'] >= 60 ? 'Average' : 'Low CSAT'), 'badge_tone' => ($r['overall_pct'] >= 80 ? 'ok' : 'warn'),
                    'route' => 'Iso/customer_feedback',
                ));
            }
        }
        if ($this->db->table_exists('iso_training')) {
            $rows = $this->db->query("SELECT * FROM iso_training WHERE company_id = ? AND training_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 20", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $push(array(
                    'id' => 'isotr_' . $r['id'], 'date' => $r['training_date'], 'time' => '03:00 PM', 'sort_ts' => $r['training_date'] . ' 15:00:00',
                    'dept' => 'HR', 'dept_label' => 'Employee Training', 'color' => '#16a34a', 'icon' => '🎓',
                    'category' => 'ISO Training', 'ref_no' => 'MC-QMS-F-16',
                    'title' => $r['topic'] . ' (' . intval($r['attendee_count']) . ' Staff)',
                    'subtitle' => $r['training_type'] . ' • Trainer: ' . ($r['trainer_name'] ?: '-'),
                    'meta' => 'Clause 7.2', 'badge_text' => $r['effectiveness'], 'badge_tone' => 'ok',
                    'route' => 'Iso/employee_training',
                ));
            }
        }
        if ($this->db->table_exists('iso_5s_audits')) {
            $rows = $this->db->query("SELECT * FROM iso_5s_audits WHERE company_id = ? AND audit_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 15", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $push(array(
                    'id' => 'iso5s_' . $r['id'], 'date' => $r['audit_date'], 'time' => '11:00 AM', 'sort_ts' => $r['audit_date'] . ' 11:00:00',
                    'dept' => 'QC', 'dept_label' => '5S Audit', 'color' => '#0f766e', 'icon' => '🧹',
                    'category' => '5S Weekly Audit', 'ref_no' => 'MC-QMS-F-17',
                    'title' => $r['area_name'] . ' — Score: ' . $r['total_score'] . '/25 (' . $r['score_pct'] . '%)',
                    'subtitle' => 'Auditor: ' . ($r['auditor_name'] ?: '-') . ($r['remarks'] ? ' • ' . $r['remarks'] : ''),
                    'meta' => 'Shop-Floor 5S', 'badge_text' => $r['score_pct'] . '%', 'badge_tone' => ($r['score_pct'] >= 80 ? 'ok' : 'warn'),
                    'route' => 'Iso/shopfloor_5s',
                ));
            }
        }
        if ($this->db->table_exists('iso_kaizen')) {
            $rows = $this->db->query("SELECT * FROM iso_kaizen WHERE company_id = ? AND kaizen_date BETWEEN ? AND ? ORDER BY id DESC LIMIT 15", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $push(array(
                    'id' => 'isokz_' . $r['id'], 'date' => $r['kaizen_date'], 'time' => '04:00 PM', 'sort_ts' => $r['kaizen_date'] . ' 16:00:00',
                    'dept' => 'PRODUCTION', 'dept_label' => 'Kaizen Idea', 'color' => '#eab308', 'icon' => '💡',
                    'category' => 'Kaizen', 'ref_no' => $r['benefit_type'],
                    'title' => $r['idea_title'],
                    'subtitle' => 'By: ' . ($r['submitted_by'] ?: '-') . ' • Est. Saving: ₹' . number_format(floatval($r['est_saving_rs']), 0),
                    'meta' => $r['status'], 'badge_text' => 'Kaizen', 'badge_tone' => 'info',
                    'route' => 'Iso/shopfloor_5s',
                ));
            }
        }

        // Red Bin Analysis Entries (Internal Rejection & Defect Review — MCI-QC-RBA-01)
        if ($this->db->table_exists('erp_red_bin_logs')) {
            $rows = $this->db->query("SELECT * FROM erp_red_bin_logs WHERE company_id = ? AND entry_date BETWEEN ? AND ? ORDER BY entry_date DESC, id DESC LIMIT 25", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $tm = !empty($r['created_at']) ? date('h:i A', strtotime($r['created_at'])) : '05:00 PM';
                $st = !empty($r['created_at']) ? $r['created_at'] : ($r['entry_date'] . ' 17:00:00');
                $push(array(
                    'id' => 'redbin_' . $r['id'], 'date' => $r['entry_date'], 'time' => $tm, 'sort_ts' => $st,
                    'dept' => 'QC', 'dept_label' => 'Red Bin Analysis', 'color' => '#dc2626', 'icon' => '🗑️',
                    'category' => 'Red Bin Rejection', 'ref_no' => 'MCI-QC-RBA-01' . ($r['spool_lot_no'] ? ' • ' . $r['spool_lot_no'] : ''),
                    'title' => ($r['defect_category'] ?: 'Defect') . ' — ' . ($r['product_name'] ?: 'Item') . ' (' . number_format(floatval($r['qty_kg']), 1) . ' Kg)',
                    'subtitle' => 'M/C: ' . ($r['mc_name'] ?: '-') . ' • Disposition: ' . ($r['disposition'] ?: 'Scrap') . ($r['root_cause'] ? ' • RC: ' . mb_strimwidth((string)$r['root_cause'], 0, 70, '...') : ''),
                    'meta' => 'Shift ' . ($r['shift'] ?: 'A') . ' • ' . intval($r['spool_count'] ?: 1) . ' Spool(s)',
                    'badge_text' => ($r['status'] ?: 'Open'), 'badge_tone' => (strcasecmp((string)$r['status'], 'Closed') === 0 ? 'ok' : 'bad'),
                    'route' => 'Redbin/index',
                ));
            }
        }

        // MSA & Calibration Checks Logged (erp_msa_history)
        if ($this->db->table_exists('erp_msa_history') && $this->db->table_exists('erp_calibrations')) {
            $rows = $this->db->query("
                SELECT H.*, C.instrument_code, C.instrument_name
                FROM erp_msa_history H
                LEFT JOIN erp_calibrations C ON C.id = H.instrument_id
                WHERE H.company_id = ? AND H.test_date BETWEEN ? AND ?
                ORDER BY H.test_date DESC, H.id DESC LIMIT 25
            ", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $tm = !empty($r['created_at']) ? date('h:i A', strtotime($r['created_at'])) : '11:00 AM';
                $st = !empty($r['created_at']) ? $r['created_at'] : ($r['test_date'] . ' 11:00:00');
                $metric = ($r['grr_pct'] !== null && $r['grr_pct'] !== '') ? ('%GRR: ' . $r['grr_pct'] . '%')
                        : (($r['kappa_val'] !== null && $r['kappa_val'] !== '') ? ('Kappa: ' . $r['kappa_val']) : ($r['reading_type'] ?: 'MSA'));
                $push(array(
                    'id' => 'msah_' . $r['id'], 'date' => $r['test_date'], 'time' => $tm, 'sort_ts' => $st,
                    'dept' => 'QC', 'dept_label' => 'MSA / Calibration', 'color' => '#7c3aed', 'icon' => '📐',
                    'category' => $r['test_type'] ?: 'MSA Check', 'ref_no' => ($r['instrument_code'] ?: 'INST') . ($r['cert_report_no'] ? ' • ' . $r['cert_report_no'] : ''),
                    'title' => ($r['instrument_name'] ?: 'Instrument') . ' — ' . $metric . ' (' . ($r['result_status'] ?: 'Pass') . ')',
                    'subtitle' => 'By: ' . ($r['tested_by'] ?: '-') . ($r['next_due_date'] ? ' • Next Due: ' . date('d M Y', strtotime($r['next_due_date'])) : ''),
                    'meta' => $r['reading_type'] ?: 'Variable',
                    'badge_text' => ($r['result_status'] ?: 'Pass'), 'badge_tone' => (strcasecmp((string)$r['result_status'], 'Fail') === 0 ? 'bad' : 'ok'),
                    'route' => 'Iso/calibration',
                ));
            }
        }

        // DWM Checklist Completions (erp_dwm_logs)
        if ($this->db->table_exists('erp_dwm_logs') && $this->db->table_exists('erp_dwm_tasks')) {
            $rows = $this->db->query("
                SELECT L.id, L.completed_at, L.completed_by, L.period_key, T.title, T.dept, T.frequency, T.route
                FROM erp_dwm_logs L
                INNER JOIN erp_dwm_tasks T ON T.id = L.task_id
                WHERE L.company_id = ? AND L.completed_at IS NOT NULL
                  AND DATE(L.completed_at) BETWEEN ? AND ?
                ORDER BY L.completed_at DESC LIMIT 30
            ", array($cid, $from_date, $to_date))->result_array();
            foreach ($rows as $r) {
                $dt = substr((string)$r['completed_at'], 0, 10);
                $tm = date('h:i A', strtotime($r['completed_at']));
                $push(array(
                    'id' => 'dwm_' . $r['id'], 'date' => $dt, 'time' => $tm, 'sort_ts' => $r['completed_at'],
                    'dept' => 'PRODUCTION', 'dept_label' => 'DWM Checklist', 'color' => '#16a34a', 'icon' => '☑️',
                    'category' => ($r['frequency'] ?: 'Daily') . ' DWM', 'ref_no' => $r['dept'] ?: 'DWM',
                    'title' => $r['title'],
                    'subtitle' => 'Completed by: ' . ($r['completed_by'] ?: 'Owner') . ' • Period: ' . $r['period_key'],
                    'meta' => $r['frequency'] . ' Checklist', 'badge_text' => 'DONE', 'badge_tone' => 'ok',
                    'route' => $r['route'] ?: 'Dwm/calendar',
                ));
            }
        }

        // Sort newest first by date + timestamp
        usort($events, function($a, $b) {
            $c = strcmp((string)$b['date'], (string)$a['date']);
            if ($c !== 0) return $c;
            return strcmp((string)$b['sort_ts'], (string)$a['sort_ts']);
        });

        $dept_counts = array();
        foreach ($events as $ev) {
            $dk = $ev['dept'];
            if (!isset($dept_counts[$dk])) $dept_counts[$dk] = 0;
            $dept_counts[$dk]++;
        }

        return array(
            'from_date'    => $from_date,
            'to_date'      => $to_date,
            'next_to_date' => date('Y-m-d', strtotime($from_date . ' -1 day')),
            'dept'         => $dept,
            'search'       => $search,
            'count'        => count($events),
            'dept_counts'  => $dept_counts,
            'events'       => $events,
        );
    }
}
