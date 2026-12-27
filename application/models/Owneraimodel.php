<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Industries — First-Time Factory Owner AI Co-Pilot Model
 * Wire Rope & Strand Manufacturing ERP
 *
 * Rules:
 * - Always fetches company settings from `company` table filtered by session `company_id`.
 * - Page load (`get_owner_command_data`) runs ONLY fast SQL queries (< 200ms) — ZERO LLM API calls on page load.
 * - On-demand AI Advisor (`ask_owner_advisor`) uses `Aimodel::get_settings($cid)` & `Aimodel::call_llm_provider(...)`
 *   with a rich live factory JSON snapshot and a deterministic live-data fallback if API key is missing/offline.
 */
class Owneraimodel extends CI_Model
{
    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    public function get_company_info($company_id = 0)
    {
        $cid = $company_id > 0 ? intval($company_id) : $this->cid();
        $row = array();
        if ($this->db->table_exists('company')) {
            $q = $this->db->query(
                "SELECT company_id, full_name, short_name, city, state, gstno,
                        po_approval_limit_amt_for_gm, po_expire_after_days
                 FROM company
                 WHERE company_id = ?
                 LIMIT 1",
                array($cid)
            );
            $row = $q ? ($q->row_array() ?: array()) : array();
        }
        return array(
            'company_id' => $cid,
            'full_name'  => trim((string)($row['full_name'] ?? '')) ?: 'Metalcore Industries',
            'short_name' => trim((string)($row['short_name'] ?? '')) ?: 'Metalcore',
            'city'       => trim((string)($row['city'] ?? '')),
            'state'      => trim((string)($row['state'] ?? '')),
            'gstno'      => trim((string)($row['gstno'] ?? '')),
            'po_gm_limit' => floatval($row['po_approval_limit_amt_for_gm'] ?? 0),
        );
    }

    private function tone_from_score($score)
    {
        $s = intval($score);
        if ($s >= 75) {
            return array('tone' => 'green', 'label' => 'Sab Theek');
        }
        if ($s >= 50) {
            return array('tone' => 'amber', 'label' => 'Dhyan Dein');
        }
        return array('tone' => 'red', 'label' => 'Turant Action');
    }

    private function clamp_score($val)
    {
        return max(0, min(100, intval(round($val))));
    }

    /**
     * Fast live factory command center payload for Ownerai/index (ZERO LLM calls).
     */
    public function get_owner_command_data($company_id = 0)
    {
        $cid         = $company_id > 0 ? intval($company_id) : $this->cid();
        $today       = date('Y-m-d');
        $month_start = date('Y-m-01');
        $days7_start = date('Y-m-d', strtotime('-6 days'));
        $days30_start = date('Y-m-d', strtotime('-29 days'));

        $company = $this->get_company_info($cid);

        /* ===============================================================
         * 1. ORDERS & DISPATCH METRICS
         * =============================================================== */
        $ord = array(
            'pending_lines'    => 0,
            'pending_kg'       => 0.0,
            'pending_val'      => 0.0,
            'overdue_lines'    => 0,
            'overdue_kg'       => 0.0,
            'overdue_val'      => 0.0,
            'urgent_lines'     => 0,
            'unplanned_lines'  => 0,
            'unplanned_kg'     => 0.0,
            'unplanned_val'    => 0.0,
            'fg_stock_kg'      => 0.0,
            'fg_spools'        => 0,
            'month_disp_cnt'   => 0,
            'month_disp_kg'    => 0.0,
            'month_disp_amt'   => 0.0,
            'today_disp_cnt'   => 0,
            'today_disp_amt'   => 0.0,
            'top_pending'      => array(),
            'overdue_list'     => array(),
            'unplanned_list'   => array(),
        );

        // Active plans by out_product_id for checking unplanned orders
        $planned_by_prod = array();
        $active_plans_rows = array();
        if ($this->db->table_exists('production_plan')) {
            $pq = $this->db->query("
                SELECT P.plan_id, P.plan_code, P.out_product_id, P.spec_label, P.customer_name,
                       P.target_qty, P.produced_qty, P.status, P.priority, P.due_date, P.mc_id,
                       COALESCE(G.name, P.material_grade, '') AS grade_name
                FROM production_plan P
                LEFT JOIN product_grade G ON G.id = P.grade_id
                WHERE COALESCE(P.status, 'Planned') NOT IN ('Completed', 'Cancelled')
                ORDER BY FIELD(COALESCE(P.priority,'Normal'),'Urgent','High','Normal','Low'), P.due_date ASC, P.plan_id DESC
                LIMIT 40
            ");
            $active_plans_rows = $pq ? $pq->result_array() : array();
            foreach ($active_plans_rows as $pl) {
                $pid = intval($pl['out_product_id']);
                $rem_plan = max(0.0, floatval($pl['target_qty']) - floatval($pl['produced_qty']));
                if ($pid > 0) {
                    $planned_by_prod[$pid] = ($planned_by_prod[$pid] ?? 0.0) + $rem_plan;
                }
            }
        }

        // FG Ready stock by product_id
        $fg_by_prod = array();
        if ($this->db->table_exists('stock')) {
            $fgq = $this->db->query("
                SELECT product_id,
                       COALESCE(SUM(GREATEST(0, CAST(COALESCE(NULLIF(weight,''),'0') AS DECIMAL(12,2)))), 0) AS wt,
                       COALESCE(SUM(GREATEST(0, CAST(COALESCE(NULLIF(no_of_coils,''),'0') AS DECIMAL(12,2)))), 0) AS coils
                FROM stock
                WHERE stock_dept = 'FG'
                GROUP BY product_id
            ");
            foreach (($fgq ? $fgq->result_array() : array()) as $fr) {
                $wt = floatval($fr['wt']);
                $ord['fg_stock_kg'] += $wt;
                $ord['fg_spools']   += intval($fr['coils']);
                $fg_by_prod[intval($fr['product_id'])] = $wt;
            }
        }

        if ($this->db->table_exists('customer_schedule_details') && $this->db->table_exists('customer_schedule')) {
            $oq = $this->db->query("
                SELECT D.details_id, D.schedule_id, D.product_id, D.to_date, D.priority AS line_priority,
                       COALESCE(S.priority, 'Normal') AS sched_priority,
                       COALESCE(S.customer_po, '') AS customer_po,
                       COALESCE(C.name, 'Customer') AS customer_name,
                       COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
                       CAST(COALESCE(NULLIF(D.order_qty,''),'0') AS DECIMAL(12,2)) AS ord_qty,
                       CAST(COALESCE(NULLIF(D.send_qty,''),'0') AS DECIMAL(12,2)) AS sent_qty,
                       CAST(COALESCE(NULLIF(D.rate,''),'0') AS DECIMAL(12,2)) AS rate
                FROM customer_schedule_details D
                INNER JOIN customer_schedule S ON S.schedule_id = D.schedule_id
                LEFT JOIN customer C ON C.id = D.customer_id
                LEFT JOIN product P ON P.product_id = D.product_id
                WHERE COALESCE(S.status, 'Active') NOT IN ('Delete', 'Cancelled')
                  AND CAST(COALESCE(NULLIF(D.order_qty,''),'0') AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(D.send_qty,''),'0') AS DECIMAL(12,2))
                ORDER BY D.to_date ASC, D.details_id ASC
            ");
            $orows = $oq ? $oq->result_array() : array();

            // Aggregate demand by product to detect net unplanned shortage
            $rem_by_prod = array();
            foreach ($orows as $r) {
                $rem  = max(0.0, floatval($r['ord_qty']) - floatval($r['sent_qty']));
                $rate = floatval($r['rate']);
                $val  = $rem * $rate;
                $due  = (string)($r['to_date'] ?? '');
                $prio = trim((string)($r['line_priority'] ?: $r['sched_priority'] ?: 'Normal'));
                $is_overdue = ($due !== '' && $due !== '0000-00-00' && $due < $today);
                $is_urgent  = in_array(strtolower($prio), array('urgent', 'high'), true);

                $ord['pending_lines']++;
                $ord['pending_kg']  += $rem;
                $ord['pending_val'] += $val;
                if ($is_overdue) {
                    $ord['overdue_lines']++;
                    $ord['overdue_kg']  += $rem;
                    $ord['overdue_val'] += $val;
                    $ord['overdue_list'][] = array(
                        'customer' => $r['customer_name'],
                        'product'  => $r['product_name'],
                        'rem_kg'   => round($rem, 1),
                        'val'      => round($val, 0),
                        'due_date' => $due,
                    );
                }
                if ($is_urgent) {
                    $ord['urgent_lines']++;
                }

                $pid = intval($r['product_id']);
                $rem_by_prod[$pid] = ($rem_by_prod[$pid] ?? 0.0) + $rem;

                // Unplanned check: product has neither enough FG stock nor active plan covering this demand
                $cov = ($fg_by_prod[$pid] ?? 0.0) + ($planned_by_prod[$pid] ?? 0.0);
                if ($rem_by_prod[$pid] > $cov + 0.5) {
                    $short_here = min($rem, $rem_by_prod[$pid] - $cov);
                    $ord['unplanned_lines']++;
                    $ord['unplanned_kg']  += $short_here;
                    $ord['unplanned_val'] += ($short_here * $rate);
                    if (count($ord['unplanned_list']) < 6) {
                        $ord['unplanned_list'][] = array(
                            'customer' => $r['customer_name'],
                            'product'  => $r['product_name'],
                            'short_kg' => round($short_here, 1),
                            'due_date' => $due,
                            'priority' => $prio,
                        );
                    }
                }

                if (count($ord['top_pending']) < 10) {
                    $ord['top_pending'][] = array(
                        'customer' => $r['customer_name'],
                        'product'  => $r['product_name'],
                        'po'       => $r['customer_po'],
                        'rem_kg'   => round($rem, 1),
                        'rate'     => round($rate, 2),
                        'val'      => round($val, 0),
                        'due_date' => $due,
                        'priority' => $prio,
                        'overdue'  => $is_overdue,
                    );
                }
            }
        }

        if ($this->db->table_exists('dispatch')) {
            $dq = $this->db->query("
                SELECT COUNT(DISTINCT D.dispatch_id) AS cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.grandtotal2,''), NULLIF(D.grandtotal,''), '0') AS DECIMAL(15,2))), 0) AS amt
                FROM dispatch D
                WHERE D.entry_date BETWEEN ? AND ?
                  AND COALESCE(D.is_it_cancel, 0) = 0
            ", array($month_start, $today));
            $dr = $dq ? ($dq->row_array() ?: array()) : array();
            $ord['month_disp_cnt'] = intval($dr['cnt'] ?? 0);
            $ord['month_disp_amt'] = floatval($dr['amt'] ?? 0);

            $tdq = $this->db->query("
                SELECT COUNT(DISTINCT D.dispatch_id) AS cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.grandtotal2,''), NULLIF(D.grandtotal,''), '0') AS DECIMAL(15,2))), 0) AS amt
                FROM dispatch D
                WHERE D.entry_date = ? AND COALESCE(D.is_it_cancel, 0) = 0
            ", array($today));
            $tdr = $tdq ? ($tdq->row_array() ?: array()) : array();
            $ord['today_disp_cnt'] = intval($tdr['cnt'] ?? 0);
            $ord['today_disp_amt'] = floatval($tdr['amt'] ?? 0);

            if ($this->db->table_exists('dispatch_details')) {
                $dkq = $this->db->query("
                    SELECT COALESCE(SUM(CAST(COALESCE(NULLIF(DD.qty,''),'0') AS DECIMAL(12,2))), 0) AS kg
                    FROM dispatch_details DD
                    INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id
                    WHERE D.entry_date BETWEEN ? AND ? AND COALESCE(D.is_it_cancel, 0) = 0
                ", array($month_start, $today));
                $ord['month_disp_kg'] = floatval(($dkq ? ($dkq->row_array()['kg'] ?? 0) : 0));
            }
        }

        /* ===============================================================
         * 2. PRODUCTION & OEE METRICS
         * =============================================================== */
        $prod = array(
            'today_entries'   => 0,
            'today_kg'        => 0.0,
            'month_entries'   => 0,
            'month_kg'        => 0.0,
            'month_mtr'       => 0.0,
            'month_spools'    => 0,
            'month_scrap_kg'  => 0.0,
            'avg_eff'         => 0.0,
            'down_hrs'        => 0.0,
            'run_hrs'         => 0.0,
            'active_plans'    => count($active_plans_rows),
            'plan_target_kg'  => 0.0,
            'plan_prod_kg'    => 0.0,
            'plan_pct'        => 0.0,
            'high_scrap_runs' => 0,
            'high_scrap_kg'   => 0.0,
            'machines_active_7d' => 0,
            'plans_sample'    => array(),
            'by_machine_7d'   => array(),
        );
        foreach ($active_plans_rows as $pl) {
            $t = floatval($pl['target_qty']);
            $p = floatval($pl['produced_qty']);
            $prod['plan_target_kg'] += $t;
            $prod['plan_prod_kg']   += $p;
            if (count($prod['plans_sample']) < 8) {
                $prod['plans_sample'][] = array(
                    'plan_code'  => $pl['plan_code'],
                    'spec'       => $pl['spec_label'],
                    'customer'   => $pl['customer_name'],
                    'target_kg'  => round($t, 1),
                    'prod_kg'    => round($p, 1),
                    'rem_kg'     => round(max(0, $t - $p), 1),
                    'status'     => $pl['status'],
                    'due_date'   => $pl['due_date'],
                );
            }
        }
        if ($prod['plan_target_kg'] > 0) {
            $prod['plan_pct'] = round(min(100, ($prod['plan_prod_kg'] / $prod['plan_target_kg']) * 100), 1);
        }

        if ($this->db->table_exists('production_entry')) {
            $tpe = $this->db->query("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(total_qty),0) AS kg
                FROM production_entry WHERE entry_date = ?
            ", array($today))->row_array();
            $prod['today_entries'] = intval($tpe['cnt'] ?? 0);
            $prod['today_kg']      = floatval($tpe['kg'] ?? 0);

            $mpe = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(total_qty),0) AS kg,
                       COALESCE(SUM(qty_in_meter),0) AS mtr,
                       COALESCE(SUM(no_of_spools),0) AS spools,
                       COALESCE(SUM(scrap_qty),0) AS scrap_kg,
                       COALESCE(SUM(down_time),0) AS down_hrs,
                       COALESCE(SUM(total_machine_runing_hrs),0) AS run_hrs,
                       COALESCE(AVG(NULLIF(eff_per, 0)), 0) AS avg_eff
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ?
            ", array($month_start, $today))->row_array();
            $prod['month_entries']  = intval($mpe['cnt'] ?? 0);
            $prod['month_kg']       = floatval($mpe['kg'] ?? 0);
            $prod['month_mtr']      = floatval($mpe['mtr'] ?? 0);
            $prod['month_spools']   = intval($mpe['spools'] ?? 0);
            $prod['month_scrap_kg'] = floatval($mpe['scrap_kg'] ?? 0);
            $prod['down_hrs']       = floatval($mpe['down_hrs'] ?? 0);
            $prod['run_hrs']        = floatval($mpe['run_hrs'] ?? 0);
            $prod['avg_eff']        = round(floatval($mpe['avg_eff'] ?? 0), 1);

            $hs = $this->db->query("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(scrap_qty),0) AS kg
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ?
                  AND scrap_qty > 0
                  AND (total_qty <= 0 OR (scrap_qty / (total_qty + scrap_qty)) * 100 >= 5.0)
            ", array($days30_start, $today))->row_array();
            $prod['high_scrap_runs'] = intval($hs['cnt'] ?? 0);
            $prod['high_scrap_kg']   = floatval($hs['kg'] ?? 0);

            $mc7 = $this->db->query("
                SELECT PE.mc_id, COALESCE(M.name, CONCAT('M/C #', PE.mc_id)) AS mc_name,
                       COALESCE(M.process_stage, '') AS stage,
                       COUNT(*) AS runs,
                       COALESCE(SUM(PE.total_qty),0) AS kg,
                       COALESCE(SUM(PE.scrap_qty),0) AS scrap_kg,
                       COALESCE(AVG(NULLIF(PE.eff_per,0)),0) AS avg_eff
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE PE.entry_date BETWEEN ? AND ?
                GROUP BY PE.mc_id, M.name, M.process_stage
                ORDER BY kg DESC
                LIMIT 12
            ", array($days7_start, $today));
            $prod['by_machine_7d'] = $mc7 ? $mc7->result_array() : array();
            $prod['machines_active_7d'] = count($prod['by_machine_7d']);
        }

        /* ===============================================================
         * 3. RM & STORE + PO PIPELINE
         * =============================================================== */
        $rm = array(
            'store_rm_kg'       => 0.0,
            'store_rm_val'      => 0.0,
            'wip_kg'            => 0.0,
            'low_stock_cnt'     => 0,
            'low_stock_deficit' => 0.0,
            'low_stock_est_val' => 0.0,
            'low_stock_list'    => array(),
            'in_stock_rm_list'  => array(),
            'pending_po_cnt'    => 0,
            'pending_po_val'    => 0.0,
            'pending_po_list'   => array(),
            'open_po_cnt'       => 0,
            'open_po_val'       => 0.0,
            'month_grn_cnt'     => 0,
            'month_grn_amt'     => 0.0,
        );

        if ($this->db->table_exists('product') && $this->db->table_exists('product_stock')) {
            $has_inv_det = $this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry');
            $has_po_det  = $this->db->table_exists('po_entry_details') && $this->db->table_exists('po_entry');

            $rate_expr = "NULLIF(P.purchase_rate, 0)";
            if ($has_inv_det) {
                $rate_expr .= ", (SELECT CAST(NULLIF(D.price,'') AS DECIMAL(12,2)) FROM product_invoice_entry_details D INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id WHERE D.product_id = P.product_id AND I.status = 'Active' AND CAST(COALESCE(NULLIF(D.price,''),'0') AS DECIMAL(12,2)) > 0 ORDER BY I.invoice_date DESC, D.details_id DESC LIMIT 1)";
            }
            if ($has_po_det) {
                $rate_expr .= ", (SELECT CAST(NULLIF(PD.rate,'') AS DECIMAL(12,2)) FROM po_entry_details PD INNER JOIN po_entry PE ON PE.po_id = PD.po_entry_id WHERE PD.product_id = P.product_id AND PE.status = 'Active' AND CAST(COALESCE(NULLIF(PD.rate,''),'0') AS DECIMAL(12,2)) > 0 ORDER BY PE.po_date DESC, PD.po_entry_details_id DESC LIMIT 1)";
            }

            $active_rm_cond = "0";
            if ($has_inv_det) {
                $active_rm_cond = "EXISTS (SELECT 1 FROM product_invoice_entry_details D2 WHERE D2.product_id = P.product_id)";
            }
            if ($has_po_det) {
                $active_rm_cond .= " OR EXISTS (SELECT 1 FROM po_entry_details PD2 WHERE PD2.product_id = P.product_id)";
            }
            if ($this->db->table_exists('stock')) {
                $active_rm_cond .= " OR EXISTS (SELECT 1 FROM stock ST2 WHERE ST2.product_id = P.product_id)";
            }

            $rmq = $this->db->query("
                SELECT P.product_id, P.name, P.size, P.product_type,
                       CAST(COALESCE(P.reorder, 0) AS DECIMAL(12,2)) AS reorder,
                       COALESCE({$rate_expr}, 0) AS est_rate,
                       COALESCE(SUM(CAST(PS.recive_stock_level AS DECIMAL(12,2))), 0) AS store_qty,
                       (CASE WHEN ({$active_rm_cond}) THEN 1 ELSE 0 END) AS is_active_rm
                FROM product P
                LEFT JOIN product_stock PS ON PS.product_id = P.product_id
                WHERE P.status = 'Active'
                  AND P.product_type IN ('RM', 'Raw Material')
                GROUP BY P.product_id, P.name, P.size, P.product_type, P.reorder, P.purchase_rate
                ORDER BY is_active_rm DESC, store_qty DESC, P.name ASC
            ");
            $rm_rows = $rmq ? $rmq->result_array() : array();
            foreach ($rm_rows as $r) {
                $sq        = max(0.0, floatval($r['store_qty']));
                $re        = floatval($r['reorder']);
                $is_active = intval($r['is_active_rm'] ?? 0) === 1 || $sq > 0;
                $rate      = floatval($r['est_rate']) > 0 ? floatval($r['est_rate']) : 115.0; // Wire RM fallback est rate for impact calc
                $rm['store_rm_kg']  += $sq;
                $rm['store_rm_val'] += ($sq * floatval($r['est_rate']));

                if ($sq > 0 && count($rm['in_stock_rm_list']) < 12) {
                    $rm['in_stock_rm_list'][] = array(
                        'name'     => $r['name'],
                        'store_kg' => round($sq, 1),
                        'reorder'  => round($re, 0),
                        'rate'     => round(floatval($r['est_rate']), 2),
                    );
                }
                if ($is_active && $re > 0 && $sq <= $re) {
                    $def = max(0.0, $re - $sq);
                    $rm['low_stock_cnt']++;
                    $rm['low_stock_deficit'] += $def;
                    $rm['low_stock_est_val'] += ($def * $rate);
                    if (count($rm['low_stock_list']) < 10) {
                        $rm['low_stock_list'][] = array(
                            'name'      => $r['name'],
                            'store_kg'  => round($sq, 1),
                            'reorder'   => round($re, 0),
                            'deficit'   => round($def, 1),
                            'est_rate'  => round($rate, 2),
                        );
                    }
                }
            }
        }

        if ($this->db->table_exists('stock')) {
            $wq = $this->db->query("SELECT COALESCE(SUM(GREATEST(0, CAST(COALESCE(NULLIF(weight,''),'0') AS DECIMAL(12,2)))), 0) AS w FROM stock WHERE stock_dept = 'WIP'");
            $rm['wip_kg'] = floatval(($wq ? ($wq->row_array()['w'] ?? 0) : 0));
        }

        if ($this->db->table_exists('po_entry')) {
            // Note: Stage 2 (GM Approval) goes straight to Stage 4 (Approved) per company rule
            $poq = $this->db->query("
                SELECT P.po_id, P.po_no, P.po_date, P.po_type, P.stage,
                       CAST(COALESCE(NULLIF(P.grandtotal,''),'0') AS DECIMAL(15,2)) AS grandtotal,
                       COALESCE(NULLIF(S.name,''), P.s_name, 'Supplier') AS supplier_name,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.qunt,''),'0') AS DECIMAL(12,2))), 0) AS ord_qty,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.rev_qunt,''),'0') AS DECIMAL(12,2))), 0) AS rec_qty
                FROM po_entry P
                LEFT JOIN po_entry_details D ON D.po_entry_id = P.po_id
                LEFT JOIN supplier S ON S.id = P.supplier_id
                WHERE P.status = 'Active'
                GROUP BY P.po_id, P.po_no, P.po_date, P.po_type, P.stage, P.grandtotal, P.s_name, S.name
                ORDER BY P.po_date DESC, P.po_id DESC
                LIMIT 50
            ");
            foreach (($poq ? $poq->result_array() : array()) as $p) {
                $st  = intval($p['stage']);
                $gt  = floatval($p['grandtotal']);
                $rem = max(0.0, floatval($p['ord_qty']) - floatval($p['rec_qty']));
                if ($st === 1 || $st === 2) {
                    $rm['pending_po_cnt']++;
                    $rm['pending_po_val'] += $gt;
                    if (count($rm['pending_po_list']) < 6) {
                        $rm['pending_po_list'][] = array(
                            'po_no'    => $p['po_no'],
                            'supplier' => $p['supplier_name'],
                            'stage'    => $st,
                            'val'      => round($gt, 0),
                            'po_date'  => $p['po_date'],
                        );
                    }
                } elseif ($st >= 4 && $rem > 0.5) {
                    $rm['open_po_cnt']++;
                    $rm['open_po_val'] += $gt;
                }
            }
        }

        if ($this->db->table_exists('product_invoice_entry')) {
            $gq = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))), 0) AS amt
                FROM product_invoice_entry
                WHERE status = 'Active' AND invoice_date BETWEEN ? AND ?
            ", array($month_start, $today))->row_array();
            $rm['month_grn_cnt'] = intval($gq['cnt'] ?? 0);
            $rm['month_grn_amt'] = floatval($gq['amt'] ?? 0);
        }

        /* ===============================================================
         * 4. QUALITY & SCRAP METRICS
         * =============================================================== */
        $qc = array(
            'pending_rm_qc_inv'   => 0,
            'pending_rm_qc_items' => 0,
            'pending_rm_qc_kg'    => 0.0,
            'pending_rm_qc_val'   => 0.0,
            'pending_rm_qc_list'  => array(),
            'rm_qc_pass_kg'       => 0.0,
            'rm_qc_reject_kg'     => 0.0,
            'fg_qc_batches'       => 0,
            'fg_coils_total'      => 0,
            'fg_coils_pass'       => 0,
            'fg_coils_dev'        => 0,
            'fg_coils_fail'       => 0,
            'fg_yield_pct'        => 100.0,
            'scrap_month_kg'      => 0.0,
            'scrap_month_val'     => 0.0,
            'scrap_pct'           => 0.0,
            'scrap_by_cat'        => array(),
            'open_capa'           => 0,
            'open_returns_cnt'    => 0,
            'open_returns_val'    => 0.0,
        );

        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry') && $this->db->table_exists('qc_rm_inspection')) {
            $rmq_p = $this->db->query("
                SELECT I.product_invoice_entry_id AS invoice_id,
                       COALESCE(NULLIF(I.invoice_no,''), CONCAT('INV #', I.product_invoice_entry_id)) AS invoice_no,
                       I.invoice_date,
                       COALESCE(S.name, 'Supplier') AS supplier_name,
                       COUNT(D.details_id) AS item_cnt,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.net,''),'0') AS DECIMAL(12,2))), 0) AS qty_kg,
                       COALESCE(SUM(CAST(COALESCE(NULLIF(D.amount,''),'0') AS DECIMAL(14,2))), 0) AS amt
                FROM product_invoice_entry_details D
                INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                INNER JOIN product P ON P.product_id = D.product_id
                LEFT JOIN supplier S ON S.id = I.supplier_id
                LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
                WHERE I.status = 'Active'
                  AND P.product_type IN ('RM', 'Raw Material')
                  AND Q.id IS NULL
                GROUP BY I.product_invoice_entry_id, I.invoice_no, I.invoice_date, S.name
                ORDER BY I.invoice_date DESC
            ");
            $plist = $rmq_p ? $rmq_p->result_array() : array();
            $qc['pending_rm_qc_inv'] = count($plist);
            foreach ($plist as $pr) {
                $qc['pending_rm_qc_items'] += intval($pr['item_cnt']);
                $qc['pending_rm_qc_kg']    += floatval($pr['qty_kg']);
                $qc['pending_rm_qc_val']   += floatval($pr['amt']);
                if (count($qc['pending_rm_qc_list']) < 6) {
                    $qc['pending_rm_qc_list'][] = $pr;
                }
            }

            $rm_stat = $this->db->query("
                SELECT COALESCE(SUM(pass_qty),0) AS p_kg, COALESCE(SUM(reject_qty),0) AS r_kg
                FROM qc_rm_inspection
                WHERE status = 'Active' AND inspection_date BETWEEN ? AND ?
            ", array($days30_start, $today))->row_array();
            $qc['rm_qc_pass_kg']   = floatval($rm_stat['p_kg'] ?? 0);
            $qc['rm_qc_reject_kg'] = floatval($rm_stat['r_kg'] ?? 0);
        }

        if ($this->db->table_exists('qc_log_test')) {
            $fgq_s = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(total_coils),0) AS tot,
                       COALESCE(SUM(total_pass_coils),0) AS pass_c,
                       COALESCE(SUM(total_deviation_coils),0) AS dev_c,
                       COALESCE(SUM(total_fail_coils),0) AS fail_c
                FROM qc_log_test
                WHERE status = 'Active' AND entry_date BETWEEN ? AND ?
            ", array($days30_start, $today))->row_array();
            $qc['fg_qc_batches']  = intval($fgq_s['cnt'] ?? 0);
            $qc['fg_coils_total'] = intval($fgq_s['tot'] ?? 0);
            $qc['fg_coils_pass']  = intval($fgq_s['pass_c'] ?? 0);
            $qc['fg_coils_dev']   = intval($fgq_s['dev_c'] ?? 0);
            $qc['fg_coils_fail']  = intval($fgq_s['fail_c'] ?? 0);
            if ($qc['fg_coils_total'] > 0) {
                $qc['fg_yield_pct'] = round(($qc['fg_coils_pass'] / $qc['fg_coils_total']) * 100, 1);
            }
        }

        if ($this->db->table_exists('scrap_entry')) {
            $scq = $this->db->query("
                SELECT COALESCE(SUM(total_scrap),0) AS kg, COALESCE(SUM(est_value),0) AS val
                FROM scrap_entry
                WHERE entry_date BETWEEN ? AND ?
            ", array($month_start, $today))->row_array();
            $qc['scrap_month_kg']  = floatval($scq['kg'] ?? 0);
            $qc['scrap_month_val'] = floatval($scq['val'] ?? 0);

            $scc = $this->db->query("
                SELECT COALESCE(NULLIF(scrap_category,''), 'General') AS cat,
                       COALESCE(SUM(total_scrap),0) AS kg,
                       COALESCE(SUM(est_value),0) AS val
                FROM scrap_entry
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY scrap_category
                ORDER BY kg DESC
                LIMIT 6
            ", array($days30_start, $today));
            $qc['scrap_by_cat'] = $scc ? $scc->result_array() : array();
        }
        // Include production_entry scrap if scrap_entry is smaller (avoid double-counting, take max)
        $effective_scrap_kg = max($qc['scrap_month_kg'], $prod['month_scrap_kg']);
        $qc['effective_scrap_kg'] = round($effective_scrap_kg, 2);
        // Estimate loss value (RM wire avg ~₹115/kg minus scrap recovery ~₹38/kg = ₹77/kg net loss if est_value is 0)
        $qc['effective_scrap_val'] = ($qc['scrap_month_val'] > 0 && $qc['scrap_month_kg'] >= $prod['month_scrap_kg'])
            ? $qc['scrap_month_val']
            : round($effective_scrap_kg * 77.0, 0);
        if (($prod['month_kg'] + $effective_scrap_kg) > 0) {
            $qc['scrap_pct'] = round(($effective_scrap_kg / ($prod['month_kg'] + $effective_scrap_kg)) * 100, 2);
        }

        if ($this->db->table_exists('erp_capa_complaints')) {
            $cq = $this->db->query("SELECT COUNT(*) AS cnt FROM erp_capa_complaints WHERE company_id = ? AND COALESCE(status,'Open') NOT IN ('Closed','Resolved','Cancelled')", array($cid))->row_array();
            $qc['open_capa'] = intval($cq['cnt'] ?? 0);
        }

        if ($this->db->table_exists('sales_return')) {
            $srq = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(grand_total),0) AS val FROM sales_return WHERE status = 'Active' AND payment_status != 'Paid'")->row_array();
            $qc['open_returns_cnt'] = intval($srq['cnt'] ?? 0);
            $qc['open_returns_val'] = floatval($srq['val'] ?? 0);
        }

        /* ===============================================================
         * 5. MACHINES & ENERGY METRICS
         * =============================================================== */
        $mc = array(
            'total_machines'    => 0,
            'open_breakdowns'   => 0,
            'bd_list'           => array(),
            'month_bd_cnt'      => 0,
            'month_bd_hrs'      => 0.0,
            'month_bd_cost'     => 0.0,
            'month_bd_loss_kg'  => 0.0,
            'month_kwh'         => 0.0,
            'month_energy_cost' => 0.0,
            'avg_pf'            => 0.0,
            'kwh_per_kg'        => 0.0,
            'energy_today_logged' => false,
            'overdue_rgp'       => 0,
            'overdue_rgp_val'   => 0.0,
        );

        if ($this->db->table_exists('machine_list')) {
            $mq = $this->db->query("SELECT COUNT(*) AS cnt FROM machine_list WHERE COALESCE(status,'Active') != 'Rejected' AND COALESCE(hide_status, 0) = 0")->row_array();
            $mc['total_machines'] = intval($mq['cnt'] ?? 0);
        }

        if ($this->db->table_exists('maint_problem')) {
            $obq = $this->db->query("
                SELECT maint_problem_id, mc_no, type2, priority, problem, break_down_date, break_down_time, production_loss_kg
                FROM maint_problem
                WHERE COALESCE(active,'') NOT IN ('Close','Closed','Completed','Resolved','Delete')
                  AND (comp_date IS NULL OR comp_date = '0000-00-00')
                ORDER BY break_down_date DESC, maint_problem_id DESC
                LIMIT 10
            ");
            $mc['bd_list'] = $obq ? $obq->result_array() : array();
            $mc['open_breakdowns'] = count($mc['bd_list']);

            $mbq = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(breakdown_total_time_in_min),0) AS mins,
                       COALESCE(SUM(total_cost),0) AS cost,
                       COALESCE(SUM(production_loss_kg),0) AS loss_kg
                FROM maint_problem
                WHERE entry_date BETWEEN ? AND ?
                  AND COALESCE(active,'') != 'Delete'
            ", array($month_start, $today))->row_array();
            $mc['month_bd_cnt']     = intval($mbq['cnt'] ?? 0);
            $mc['month_bd_hrs']     = round(floatval($mbq['mins'] ?? 0) / 60.0, 1);
            $mc['month_bd_cost']    = floatval($mbq['cost'] ?? 0);
            $mc['month_bd_loss_kg'] = floatval($mbq['loss_kg'] ?? 0);
        }

        if ($this->db->table_exists('energy_gate_reading')) {
            $eq = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(units_kwh),0) AS kwh,
                       COALESCE(SUM(total_cost),0) AS cost,
                       COALESCE(AVG(NULLIF(power_factor,0)),0) AS pf,
                       MAX(CASE WHEN reading_date = ? THEN 1 ELSE 0 END) AS has_today
                FROM energy_gate_reading
                WHERE reading_date BETWEEN ? AND ?
            ", array($today, $month_start, $today))->row_array();
            $mc['month_kwh']           = floatval($eq['kwh'] ?? 0);
            $mc['month_energy_cost']   = floatval($eq['cost'] ?? 0);
            $mc['avg_pf']              = round(floatval($eq['pf'] ?? 0), 3);
            $mc['energy_today_logged'] = intval($eq['has_today'] ?? 0) === 1;
            if ($prod['month_kg'] > 0 && $mc['month_kwh'] > 0) {
                $mc['kwh_per_kg'] = round($mc['month_kwh'] / $prod['month_kg'], 2);
            }
        }

        if ($this->db->table_exists('gate_pass')) {
            $rgq = $this->db->query("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(total_approx_value),0) AS val
                FROM gate_pass
                WHERE pass_type = 'RGP' AND status = 'Active'
                  AND return_status NOT IN ('Returned','Cancelled')
                  AND expected_return_date IS NOT NULL
                  AND expected_return_date < ?
            ", array($today))->row_array();
            $mc['overdue_rgp']     = intval($rgq['cnt'] ?? 0);
            $mc['overdue_rgp_val'] = floatval($rgq['val'] ?? 0);
        }

        /* ===============================================================
         * 6. CASHFLOW & MARGIN METRICS
         * =============================================================== */
        $fin = array(
            'month_sales'     => $ord['month_disp_amt'],
            'month_purchase'  => $rm['month_grn_amt'],
            'gross_spread'    => $ord['month_disp_amt'] - $rm['month_grn_amt'],
            'cash_bank'       => 0.0,
            'receivables'     => 0.0,
            'payables'        => 0.0,
            'net_profit'      => 0.0,
            'cashbook_in'     => 0.0,
            'cashbook_out'    => 0.0,
            'has_acc_data'    => false,
        );

        if ($this->db->table_exists('acc_ledgers') && $this->db->table_exists('acc_vouchers')) {
            try {
                $this->load->model('account/Account_model', 'OwnerAcc');
                $cb = $this->OwnerAcc->get_cash_bank_balances();
                if (is_array($cb)) {
                    foreach ($cb as $c) {
                        $fin['cash_bank'] += floatval($c['balance'] ?? 0);
                    }
                }
                $fm = $this->OwnerAcc->get_financial_metrics();
                if (is_array($fm)) {
                    $fin['receivables'] = floatval($fm['total_receivables'] ?? 0);
                    $fin['payables']    = floatval($fm['total_payables'] ?? 0);
                }
                $pl = $this->OwnerAcc->get_profit_loss();
                if (is_array($pl)) {
                    $fin['net_profit'] = floatval($pl['net_profit'] ?? 0);
                }
                $fin['has_acc_data'] = true;
            } catch (Throwable $e) {
                $fin['has_acc_data'] = false;
            }
        }

        if ($this->db->table_exists('erp_daily_cashbook')) {
            $cbq = $this->db->query("
                SELECT COALESCE(SUM(CASE WHEN LOWER(entry_type)='income' THEN amount ELSE 0 END),0) AS inc,
                       COALESCE(SUM(CASE WHEN LOWER(entry_type)!='income' THEN amount ELSE 0 END),0) AS exp
                FROM erp_daily_cashbook
                WHERE company_id = ? AND entry_date BETWEEN ? AND ?
            ", array($cid, $month_start, $today))->row_array();
            $fin['cashbook_in']  = floatval($cbq['inc'] ?? 0);
            $fin['cashbook_out'] = floatval($cbq['exp'] ?? 0);
        }

        /* ===============================================================
         * 7. COMPUTE 6 TRAFFIC-LIGHT PILLAR SCORES + COMPOSITE HEALTH SCORE
         * =============================================================== */
        // Pillar 1: Orders & Dispatch
        $s_ord = 100;
        $s_ord -= min(35, $ord['overdue_lines'] * 18);
        $s_ord -= min(30, $ord['unplanned_lines'] * 12);
        if ($ord['pending_kg'] > 0 && $ord['fg_stock_kg'] <= 0 && $prod['active_plans'] === 0) $s_ord -= 20;
        if ($ord['month_disp_cnt'] === 0 && $ord['pending_lines'] > 0) $s_ord -= 10;
        $s_ord = $this->clamp_score($s_ord);
        $t_ord = $this->tone_from_score($s_ord);

        // Pillar 2: Production & OEE
        $s_prod = 95;
        if ($prod['month_entries'] === 0) {
            $s_prod = 45;
        } else {
            if ($prod['avg_eff'] > 0 && $prod['avg_eff'] < 75) {
                $s_prod -= min(30, round((75 - $prod['avg_eff']) * 0.9));
            }
            if ($prod['today_entries'] === 0) $s_prod -= 12;
            if ($prod['high_scrap_runs'] > 0) $s_prod -= min(20, $prod['high_scrap_runs'] * 8);
            if ($prod['down_hrs'] > 4) $s_prod -= min(15, round($prod['down_hrs'] * 1.5));
        }
        $s_prod = $this->clamp_score($s_prod);
        $t_prod = $this->tone_from_score($s_prod);

        // Pillar 3: RM & Store
        $s_rm = 100;
        if ($rm['store_rm_kg'] <= 0 && $rm['wip_kg'] <= 0) $s_rm -= 35;
        $s_rm -= min(30, $rm['low_stock_cnt'] * 3);
        $s_rm -= min(20, $rm['pending_po_cnt'] * 10);
        if ($qc['pending_rm_qc_inv'] > 0) $s_rm -= min(25, $qc['pending_rm_qc_inv'] * 15);
        $s_rm = $this->clamp_score($s_rm);
        $t_rm = $this->tone_from_score($s_rm);

        // Pillar 4: Quality & Scrap
        $s_qc = 100;
        $s_qc -= min(30, $qc['pending_rm_qc_inv'] * 18);
        if ($qc['scrap_pct'] > 2.0) $s_qc -= min(30, round(($qc['scrap_pct'] - 2.0) * 6));
        if ($qc['fg_coils_fail'] > 0) $s_qc -= min(20, $qc['fg_coils_fail'] * 8);
        if ($qc['open_capa'] > 0) $s_qc -= min(20, $qc['open_capa'] * 12);
        if ($qc['open_returns_cnt'] > 0) $s_qc -= min(15, $qc['open_returns_cnt'] * 10);
        $s_qc = $this->clamp_score($s_qc);
        $t_qc = $this->tone_from_score($s_qc);

        // Pillar 5: Machines & Energy
        $s_mc = 100;
        $s_mc -= min(45, $mc['open_breakdowns'] * 22);
        $s_mc -= min(15, $mc['overdue_rgp'] * 8);
        if (!$mc['energy_today_logged']) $s_mc -= 10;
        if ($mc['avg_pf'] > 0 && $mc['avg_pf'] < 0.95) $s_mc -= 15;
        $s_mc = $this->clamp_score($s_mc);
        $t_mc = $this->tone_from_score($s_mc);

        // Pillar 6: Cashflow & Margin
        $s_fin = 90;
        if ($fin['month_sales'] <= 0 && $fin['month_purchase'] > 0) $s_fin -= 25;
        elseif ($fin['gross_spread'] < 0) $s_fin -= 18;
        if ($fin['payables'] > ($fin['receivables'] + max(0, $fin['cash_bank']) + 50000)) $s_fin -= 20;
        if ($qc['effective_scrap_val'] > 5000) $s_fin -= 10;
        $s_fin = $this->clamp_score($s_fin);
        $t_fin = $this->tone_from_score($s_fin);

        $health_score = $this->clamp_score(
            ($s_ord * 0.20) + ($s_prod * 0.20) + ($s_rm * 0.16) +
            ($s_qc * 0.18) + ($s_mc * 0.13) + ($s_fin * 0.13)
        );
        $health_meta = $this->tone_from_score($health_score);

        $pillars = array(
            array(
                'key'           => 'orders_dispatch',
                'title'         => 'Orders & Dispatch',
                'subtitle'      => 'Customer Demand vs FG Delivery',
                'icon'          => '🚚',
                'score'         => $s_ord,
                'tone'          => $t_ord['tone'],
                'status_label'  => $t_ord['label'],
                'headline'      => ind_num($ord['pending_kg'], 0) . ' Kg Pending',
                'sub_metrics'   => array(
                    'Orders: ' . ind_num($ord['pending_lines']) . ' lines (₹' . ind_num($ord['pending_val'], 0) . ')',
                    'Month Sales: ₹' . ind_num($ord['month_disp_amt'], 0) . ' (' . ind_num($ord['month_disp_cnt']) . ' inv)',
                    'FG Ready: ' . ind_num($ord['fg_stock_kg'], 0) . ' Kg | Overdue: ' . ind_num($ord['overdue_lines']),
                ),
                'plain_summary' => $ord['overdue_lines'] > 0
                    ? $ord['overdue_lines'] . ' order due date paar ho chuki hai — turant dispatch/plan check karein.'
                    : ($ord['unplanned_lines'] > 0
                        ? $ord['unplanned_lines'] . ' pending order lines ke liye production plan/shortage check karein.'
                        : 'Customer orders aur dispatch pipeline control me hai.'),
                'route'         => 'Welcome/dispatch_dashboard',
                'cta_label'     => 'Dispatch Board',
            ),
            array(
                'key'           => 'production_oee',
                'title'         => 'Production & OEE',
                'subtitle'      => 'Stranding, Rope Closing & Output',
                'icon'          => '⚙️',
                'score'         => $s_prod,
                'tone'          => $t_prod['tone'],
                'status_label'  => $t_prod['label'],
                'headline'      => ind_num($prod['month_kg'], 0) . ' Kg (Month)',
                'sub_metrics'   => array(
                    'Avg Efficiency: ' . ind_num($prod['avg_eff'], 1) . '% | Runs: ' . ind_num($prod['month_entries']),
                    'Today Output: ' . ind_num($prod['today_kg'], 0) . ' Kg (' . ind_num($prod['today_entries']) . ' entries)',
                    'Active Plans: ' . ind_num($prod['active_plans']) . ' (' . ind_num($prod['plan_pct'], 1) . '% done)',
                ),
                'plain_summary' => $prod['today_entries'] === 0
                    ? 'Aaj ki production entry abhi tak register nahi hui — shift supervisor se update lein.'
                    : ($prod['avg_eff'] > 0 && $prod['avg_eff'] < 70
                        ? 'Machine efficiency ' . $prod['avg_eff'] . '% hai (target 75%+). Idle time aur bobbin changeover check karein.'
                        : 'Production floor steady chal raha hai — ' . ind_num($prod['month_spools']) . ' spools bana chuke hain.'),
                'route'         => 'Welcome/production_dashboard',
                'cta_label'     => 'Production Board',
            ),
            array(
                'key'           => 'rm_store',
                'title'         => 'RM & Store',
                'subtitle'      => 'SS/GI Fine Wire Stock & PO Pipeline',
                'icon'          => '📦',
                'score'         => $s_rm,
                'tone'          => $t_rm['tone'],
                'status_label'  => $t_rm['label'],
                'headline'      => ind_num($rm['store_rm_kg'] + $rm['wip_kg'], 0) . ' Kg RM+WIP',
                'sub_metrics'   => array(
                    'Store RM: ' . ind_num($rm['store_rm_kg'], 0) . ' Kg | WIP Floor: ' . ind_num($rm['wip_kg'], 0) . ' Kg',
                    'Low Stock RM: ' . ind_num($rm['low_stock_cnt']) . ' SKUs | Open POs: ' . ind_num($rm['open_po_cnt']),
                    'PO Approval Pending: ' . ind_num($rm['pending_po_cnt']) . ' (₹' . ind_num($rm['pending_po_val'], 0) . ')',
                ),
                'plain_summary' => $rm['pending_po_cnt'] > 0
                    ? $rm['pending_po_cnt'] . ' PO approval ke liye ruka hua hai — approve karke RM delivery fast karein.'
                    : ($rm['low_stock_cnt'] > 0
                        ? $rm['low_stock_cnt'] . ' RM wire sizes reorder level par/neeche hain — running sizes ka PO check karein.'
                        : 'Store aur WIP wire stock running production ke liye available hai.'),
                'route'         => 'Welcome/po_store_dashboard',
                'cta_label'     => 'Store & PO',
            ),
            array(
                'key'           => 'quality_scrap',
                'title'         => 'Quality & Scrap',
                'subtitle'      => 'RM QC, Spool QC & Scrap Loss',
                'icon'          => '🧪',
                'score'         => $s_qc,
                'tone'          => $t_qc['tone'],
                'status_label'  => $t_qc['label'],
                'headline'      => ind_num($qc['scrap_pct'], 2) . '% Scrap Rate',
                'sub_metrics'   => array(
                    'Pending RM QC: ' . ind_num($qc['pending_rm_qc_inv']) . ' inv (' . ind_num($qc['pending_rm_qc_kg'], 0) . ' Kg)',
                    'FG Spool Pass: ' . ind_num($qc['fg_yield_pct'], 1) . '% (' . ind_num($qc['fg_coils_pass']) . '/' . ind_num($qc['fg_coils_total']) . ')',
                    'Month Scrap: ' . ind_num($qc['effective_scrap_kg'], 1) . ' Kg (~₹' . ind_num($qc['effective_scrap_val'], 0) . ')',
                ),
                'plain_summary' => $qc['pending_rm_qc_inv'] > 0
                    ? $qc['pending_rm_qc_inv'] . ' RM bill QC Hold par hai — QC pass hone tak Store me stock nahi dikhega.'
                    : ($qc['scrap_pct'] > 3.0
                        ? 'Scrap ' . $qc['scrap_pct'] . '% hai (ideal < 2.5%). Wire breakage aur tension check karwayein.'
                        : 'RM QC aur FG Spool quality parameters clean chal rahe hain.'),
                'route'         => 'Qc/rm_qc_list',
                'cta_label'     => 'QC Reports',
            ),
            array(
                'key'           => 'machines_energy',
                'title'         => 'Machines & Energy',
                'subtitle'      => 'Tubular Stranders, Closers & EB Meter',
                'icon'          => '⚡',
                'score'         => $s_mc,
                'tone'          => $t_mc['tone'],
                'status_label'  => $t_mc['label'],
                'headline'      => ind_num($mc['open_breakdowns']) . ' Open Breakdowns',
                'sub_metrics'   => array(
                    'Active Machines: ' . ind_num($mc['total_machines']) . ' | 7d Running: ' . ind_num($prod['machines_active_7d']),
                    'Month Energy: ' . ind_num($mc['month_kwh'], 0) . ' kWh (₹' . ind_num($mc['month_energy_cost'], 0) . ')',
                    'Today Meter: ' . ($mc['energy_today_logged'] ? 'Logged ✅' : 'Pending ⏳') . ' | Overdue RGP: ' . ind_num($mc['overdue_rgp']),
                ),
                'plain_summary' => $mc['open_breakdowns'] > 0
                    ? $mc['open_breakdowns'] . ' machine breakdown me band hai — maintenance team ko priority dein.'
                    : (!$mc['energy_today_logged']
                        ? 'Sab machines running hain, sirf aaj ki morning Energy Meter reading entry baaki hai.'
                        : 'Zero open breakdowns aur daily energy tracking up-to-date hai.'),
                'route'         => 'Welcome/machine_dashboard',
                'cta_label'     => 'Machine Health',
            ),
            array(
                'key'           => 'cashflow_margin',
                'title'         => 'Cashflow & Margin',
                'subtitle'      => 'Sales vs Purchase, Cash & Leakage',
                'icon'          => '💰',
                'score'         => $s_fin,
                'tone'          => $t_fin['tone'],
                'status_label'  => $t_fin['label'],
                'headline'      => '₹' . ind_num($fin['month_sales'], 0) . ' Sales',
                'sub_metrics'   => array(
                    'Purchase (GRN): ₹' . ind_num($fin['month_purchase'], 0) . ' | Spread: ₹' . ind_num($fin['gross_spread'], 0),
                    'Cash+Bank: ₹' . ind_num($fin['cash_bank'], 0) . ' | AR: ₹' . ind_num($fin['receivables'], 0),
                    'Daily Karcha: ₹' . ind_num($fin['cashbook_out'], 0) . ' | Scrap Loss: ₹' . ind_num($qc['effective_scrap_val'], 0),
                ),
                'plain_summary' => $fin['gross_spread'] >= 0
                    ? 'Is mahine Sales, Purchase se ₹' . ind_num($fin['gross_spread'], 0) . ' aage hai — receivables collection track karein.'
                    : 'Is mahine Purchase billing Sales se zyada hai — WIP/FG dispatch fast karke cash rotate karein.',
                'route'         => 'Insights/cashflow_daily',
                'cta_label'     => 'Cashflow Desk',
            ),
        );

        /* ===============================================================
         * 8. AUTO-RANKED "AAJ SABSE PEHLE KYA KAREIN?" ACTION CARDS
         * =============================================================== */
        $actions = array();

        // Trigger 1: Pending Incoming RM QC
        if ($qc['pending_rm_qc_inv'] > 0) {
            $first_inv = $qc['pending_rm_qc_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 95,
                'priority'     => 'critical',
                'badge'        => 'TURANT ACTION',
                'icon'         => '🧪',
                'title'        => 'Incoming RM Wire QC Pending (' . ind_num($qc['pending_rm_qc_inv']) . ' Invoice)',
                'detail'       => 'Supplier bill (' . ($first_inv['invoice_no'] ?? 'GRN') . ' — ' . ($first_inv['supplier_name'] ?? 'Supplier') . ') QC Hold me ruka hai. Jab tak RM QC pass nahi hoga, wire Store stock me nahi aayega.',
                'impact_label' => ind_num($qc['pending_rm_qc_kg'], 0) . ' Kg Held | ₹' . ind_num($qc['pending_rm_qc_val'], 0),
                'route'        => 'Qc/rm_qc_add',
                'btn_text'     => 'Inspect RM QC →',
            );
        }

        // Trigger 2: Open Machine Breakdowns
        if ($mc['open_breakdowns'] > 0) {
            $bd_names = array();
            foreach (array_slice($mc['bd_list'], 0, 3) as $b) {
                $bd_names[] = trim((string)($b['mc_no'] ?: 'Machine'));
            }
            $actions[] = array(
                'rank'         => 92,
                'priority'     => 'critical',
                'badge'        => 'TURANT ACTION',
                'icon'         => '🔧',
                'title'        => ind_num($mc['open_breakdowns']) . ' Machine Breakdown Open Hai',
                'detail'       => 'Band machines: ' . implode(', ', $bd_names) . '. Har ghante ke breakdown se stranding/closing output aur delivery dono delay hote hain.',
                'impact_label' => ind_num($mc['month_bd_hrs'], 1) . ' Hrs Downtime | ₹' . ind_num($mc['month_bd_cost'], 0),
                'route'        => 'Maintenance/list_breakdown',
                'btn_text'     => 'Open Breakdowns →',
            );
        }

        // Trigger 3: Overdue Customer Orders
        if ($ord['overdue_lines'] > 0) {
            $ov = $ord['overdue_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 90,
                'priority'     => 'critical',
                'badge'        => 'TURANT ACTION',
                'icon'         => '🚨',
                'title'        => ind_num($ord['overdue_lines']) . ' Customer Order Overdue Hai',
                'detail'       => ($ov['customer'] ?? 'Customer') . ' ka ' . ($ov['product'] ?? 'Wire Rope/Strand') . ' due date (' . ($ov['due_date'] ?? '') . ') se late chal raha hai. Dispatch ya priority production turant schedule karein.',
                'impact_label' => ind_num($ord['overdue_kg'], 0) . ' Kg | ₹' . ind_num($ord['overdue_val'], 0) . ' At Risk',
                'route'        => 'Dispatch/schedule_list',
                'btn_text'     => 'Open Orders →',
            );
        }

        // Trigger 4: Pending PO Approvals (Stage 1 / 2 -> Direct Stage 4)
        if ($rm['pending_po_cnt'] > 0) {
            $pp = $rm['pending_po_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 84,
                'priority'     => 'high',
                'badge'        => 'AAJ KAREIN',
                'icon'         => '🛒',
                'title'        => ind_num($rm['pending_po_cnt']) . ' Purchase Order Approval Pending',
                'detail'       => 'PO #' . ($pp['po_no'] ?? '') . ' (' . ($pp['supplier'] ?? 'Supplier') . ') approval ke liye pending hai. GM Stage 2 approve hote hi seedha Final Approved (Stage 4) ho jayega.',
                'impact_label' => '₹' . ind_num($rm['pending_po_val'], 0) . ' Value Waiting',
                'route'        => 'Po/new_po_list',
                'btn_text'     => 'Approve PO →',
            );
        }

        // Trigger 5: Unplanned Customer Orders / Net Shortage
        if ($ord['unplanned_lines'] > 0) {
            $up = $ord['unplanned_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 82,
                'priority'     => 'high',
                'badge'        => 'AAJ KAREIN',
                'icon'         => '📋',
                'title'        => ind_num($ord['unplanned_lines']) . ' Pending Order ka Production Plan Short Hai',
                'detail'       => ($up['customer'] ?? 'Customer') . ' ke liye ' . ($up['product'] ?? 'Strand/Rope') . ' me FG stock + active plan demand se kam hai. Naya Production Plan banakar machine assign karein.',
                'impact_label' => ind_num($ord['unplanned_kg'], 0) . ' Kg Short | ₹' . ind_num($ord['unplanned_val'], 0),
                'route'        => 'Production/plan',
                'btn_text'     => 'Create Plan →',
            );
        }

        // Trigger 6: High Scrap Entries / Scrap Loss
        if ($qc['scrap_pct'] >= 3.0 || $prod['high_scrap_runs'] > 0 || $qc['effective_scrap_kg'] >= 20) {
            $actions[] = array(
                'rank'         => 78,
                'priority'     => ($qc['scrap_pct'] >= 5.0 ? 'critical' : 'high'),
                'badge'        => ($qc['scrap_pct'] >= 5.0 ? 'TURANT ACTION' : 'AAJ KAREIN'),
                'icon'         => '💸',
                'title'        => 'Scrap Leakage Alert (' . ind_num($qc['scrap_pct'], 1) . '% Scrap Rate)',
                'detail'       => 'Is mahine ' . ind_num($qc['effective_scrap_kg'], 1) . ' Kg wire scrap record hua hai (' . ind_num($prod['high_scrap_runs']) . ' high-scrap runs >=5%). Wire breakage, bobbin tension aur die/guide check karwayein.',
                'impact_label' => ind_num($qc['effective_scrap_kg'], 1) . ' Kg | ~₹' . ind_num($qc['effective_scrap_val'], 0) . ' Loss',
                'route'        => 'Insights/scrap_pareto',
                'btn_text'     => 'Inspect Scrap →',
            );
        }

        // Trigger 7: Low RM Wire Stock Below Reorder
        if ($rm['low_stock_cnt'] > 0) {
            $top_low = array();
            foreach (array_slice($rm['low_stock_list'], 0, 3) as $ls) {
                $top_low[] = $ls['name'] . ' (' . ind_num($ls['store_kg'], 0) . '/' . ind_num($ls['reorder'], 0) . ' Kg)';
            }
            $actions[] = array(
                'rank'         => 72,
                'priority'     => 'high',
                'badge'        => 'AAJ KAREIN',
                'icon'         => '📉',
                'title'        => ind_num($rm['low_stock_cnt']) . ' RM Wire Sizes Reorder Level Se Neeche Hain',
                'detail'       => 'Examples: ' . implode(', ', $top_low) . '. Jo sizes current orders ke BOM me lag rahe hain unka Supplier PO time se daal dein.',
                'impact_label' => ind_num($rm['low_stock_deficit'], 0) . ' Kg Deficit | ~₹' . ind_num($rm['low_stock_est_val'], 0),
                'route'        => 'Store/raw_material_stock',
                'btn_text'     => 'Check RM Stock →',
            );
        }

        // Trigger 8: Low Efficiency / Active Production Monitoring
        if ($prod['month_entries'] > 0 && $prod['avg_eff'] > 0 && $prod['avg_eff'] < 70) {
            $actions[] = array(
                'rank'         => 66,
                'priority'     => 'medium',
                'badge'        => 'DHYAN DEIN',
                'icon'         => '⚙️',
                'title'        => 'Machine Efficiency Low Hai (' . ind_num($prod['avg_eff'], 1) . '% Avg)',
                'detail'       => 'Target efficiency 75–85% honi chahiye. Shift-wise speed, bobbin loading time aur operator log check karein taaki per-Kg conversion cost kam ho.',
                'impact_label' => ind_num($prod['month_kg'], 0) . ' Kg Output | ' . ind_num($prod['active_plans']) . ' Active Plan(s)',
                'route'        => 'Production/list4',
                'btn_text'     => 'Check M/C Eff →',
            );
        }

        // Trigger 9: Today's Missing Production / Energy Meter Entry
        if ($prod['today_entries'] === 0 || !$mc['energy_today_logged']) {
            $missing_parts = array();
            if ($prod['today_entries'] === 0) $missing_parts[] = 'Aaj ki Production Entry';
            if (!$mc['energy_today_logged'])  $missing_parts[] = 'Morning Energy Meter Reading';
            $actions[] = array(
                'rank'         => 60,
                'priority'     => 'medium',
                'badge'        => 'DAILY HABIT',
                'icon'         => '📝',
                'title'        => 'Aaj Ki Daily Entry Pending: ' . implode(' & ', $missing_parts),
                'detail'       => 'Roz ki entry time par hone se aapka profit, electricity cost/Kg aur stock balance 100% accurate rehta hai.',
                'impact_label' => count($missing_parts) . ' Daily Log(s) Missing',
                'route'        => ($prod['today_entries'] === 0 ? 'Production/rope_pro_add' : 'Maintenance/add_meter_reading'),
                'btn_text'     => ($prod['today_entries'] === 0 ? 'Add Production →' : 'Log Meter →'),
            );
        }

        // Trigger 10: Customer Complaints / Sales Returns / Overdue RGP
        if ($qc['open_capa'] > 0 || $qc['open_returns_cnt'] > 0 || $mc['overdue_rgp'] > 0) {
            $parts = array();
            if ($qc['open_capa'] > 0)        $parts[] = $qc['open_capa'] . ' Open CAPA';
            if ($qc['open_returns_cnt'] > 0) $parts[] = $qc['open_returns_cnt'] . ' Sales Return (₹' . ind_num($qc['open_returns_val'], 0) . ')';
            if ($mc['overdue_rgp'] > 0)      $parts[] = $mc['overdue_rgp'] . ' Overdue RGP (₹' . ind_num($mc['overdue_rgp_val'], 0) . ')';
            $actions[] = array(
                'rank'         => 68,
                'priority'     => 'high',
                'badge'        => 'DHYAN DEIN',
                'icon'         => '🛡️',
                'title'        => 'Customer Risk / Gate Return Follow-up',
                'detail'       => implode(' • ', $parts) . '. Inko close karne se customer trust aur bahar gaya maal dono safe rehte hain.',
                'impact_label' => '₹' . ind_num($qc['open_returns_val'] + $mc['overdue_rgp_val'], 0) . ' Exposure',
                'route'        => ($qc['open_capa'] > 0 ? 'Governance/capa' : ($qc['open_returns_cnt'] > 0 ? 'Dispatch/sales_return_list' : 'Gatepass/list_all')),
                'btn_text'     => 'Review Now →',
            );
        }

        usort($actions, function ($a, $b) {
            return intval($b['rank']) - intval($a['rank']);
        });

        /* ===============================================================
         * 9. NEW OWNER DAILY ROUTINE CHECKLIST (9 AM / 2 PM / 7 PM)
         * =============================================================== */
        $routine = array(
            array(
                'slot_key' => 'morning',
                'time'     => 'Morning 9:00 AM',
                'title'    => 'Factory Opening & Health Check',
                'icon'     => '🌅',
                'goal'     => '10 minute me dekhein kaunsi machine chal rahi hai, kya urgent order hai, aur koi data/stock gap toh nahi.',
                'steps'    => array(
                    array(
                        'id'    => 'm1',
                        'title' => 'Master Factory Dashboard par kal ka Output & Dispatch dekhein',
                        'hint'  => 'Month Output: ' . ind_num($prod['month_kg'], 0) . ' Kg | Sales: ₹' . ind_num($ord['month_disp_amt'], 0),
                        'route' => 'Welcome/factory_dashboard',
                        'label' => 'Factory Dashboard',
                    ),
                    array(
                        'id'    => 'm2',
                        'title' => 'Data Health check karein — koi missing entry ya zero rate toh nahi',
                        'hint'  => 'Missing logs, QC gaps aur rate mismatch 1 click me pakdein',
                        'route' => 'Datahealth/index',
                        'label' => 'Data Health',
                    ),
                    array(
                        'id'    => 'm3',
                        'title' => 'Morning Gate Energy Meter Reading aur Open Breakdowns check karein',
                        'hint'  => 'Today Meter: ' . ($mc['energy_today_logged'] ? 'Logged' : 'Pending') . ' | Breakdowns: ' . ind_num($mc['open_breakdowns']),
                        'route' => 'Maintenance/add_meter_reading',
                        'label' => 'Energy Meter',
                    ),
                ),
            ),
            array(
                'slot_key' => 'afternoon',
                'time'     => 'Afternoon 2:00 PM',
                'title'    => 'Production, RM QC & Order Push',
                'icon'     => '☀️',
                'goal'     => 'Dopahar me confirm karein ki bobbins/strands time par chal rahe hain aur RM QC ya PO approval ruka nahi hai.',
                'steps'    => array(
                    array(
                        'id'    => 'a1',
                        'title' => 'Running Production Plans aur Machine Loading verify karein',
                        'hint'  => ind_num($prod['active_plans']) . ' Active Plan(s) | ' . ind_num($ord['pending_kg'], 0) . ' Kg Pending Orders',
                        'route' => 'Production/plan',
                        'label' => 'Production Plan',
                    ),
                    array(
                        'id'    => 'a2',
                        'title' => 'Incoming RM Wire QC & FG Spool QC pending items clear karein',
                        'hint'  => 'Pending RM QC: ' . ind_num($qc['pending_rm_qc_inv']) . ' inv | FG Yield: ' . ind_num($qc['fg_yield_pct'], 1) . '%',
                        'route' => 'Qc/rm_qc_add',
                        'label' => 'Incoming RM QC',
                    ),
                    array(
                        'id'    => 'a3',
                        'title' => 'End-to-End Traceability se urgent order ki Heat-to-Spool chain dekhein',
                        'hint'  => 'Order -> Plan -> RM Heat No -> Spool QC -> Dispatch ek screen par',
                        'route' => 'Traceability/index',
                        'label' => 'Traceability',
                    ),
                ),
            ),
            array(
                'slot_key' => 'evening',
                'time'     => 'Evening 7:00 PM',
                'title'    => 'Dispatch, Scrap & Cash Closing',
                'icon'     => '🌇',
                'goal'     => 'Shaam ko confirm karein ki gaadi dispatch ho gayi, scrap weigh ho gaya, aur din ka karcha-kamai likh diya gaya.',
                'steps'    => array(
                    array(
                        'id'    => 'e1',
                        'title' => 'Ready FG Spools ka Dispatch Invoice aur LR/E-Way Bill verify karein',
                        'hint'  => 'Today Dispatches: ' . ind_num($ord['today_disp_cnt']) . ' | FG Ready: ' . ind_num($ord['fg_stock_kg'], 0) . ' Kg',
                        'route' => 'Dispatch/add_dispatch',
                        'label' => 'Dispatch Invoice',
                    ),
                    array(
                        'id'    => 'e2',
                        'title' => 'Shift Scrap Weight & Reason review karein (target < 2.5%)',
                        'hint'  => 'Month Scrap: ' . ind_num($qc['effective_scrap_kg'], 1) . ' Kg (' . ind_num($qc['scrap_pct'], 1) . '%)',
                        'route' => 'Insights/scrap_pareto',
                        'label' => 'Scrap Pareto',
                    ),
                    array(
                        'id'    => 'e3',
                        'title' => 'Daily Karcha / Kamai & Cashflow close karein',
                        'hint'  => 'Month Sales: ₹' . ind_num($fin['month_sales'], 0) . ' | Karcha: ₹' . ind_num($fin['cashbook_out'], 0),
                        'route' => 'Insights/cashflow_daily',
                        'label' => 'Cashflow Desk',
                    ),
                ),
            ),
        );

        /* ===============================================================
         * 10. AI SETTINGS STATUS (DB READ ONLY — NO API CALL!)
         * =============================================================== */
        $ai_status = array('configured' => false, 'provider' => 'gemini', 'model' => 'gemini-3.1-flash-lite');
        if ($this->db->table_exists('ai_settings')) {
            $this->load->model('Aimodel');
            $cfg = $this->Aimodel->get_settings($cid);
            $ai_status = array(
                'configured' => trim((string)($cfg['llm_api_key'] ?? '')) !== '',
                'provider'   => (string)($cfg['llm_provider'] ?? 'gemini'),
                'model'      => (string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'),
            );
        }

        return array(
            'company'          => $company,
            'today'            => $today,
            'as_of'            => date('d M Y, h:i A'),
            'health_score'     => $health_score,
            'health_tone'      => $health_meta['tone'],
            'health_label'     => $health_meta['label'],
            'pillars'          => $pillars,
            'priority_actions' => $actions,
            'routine'          => $routine,
            'ai_status'        => $ai_status,
            'raw'              => array(
                'orders'     => $ord,
                'production' => $prod,
                'rm_store'   => $rm,
                'quality'    => $qc,
                'machines'   => $mc,
                'finance'    => $fin,
            ),
        );
    }

    /**
     * Compact, rich live factory JSON snapshot sent ONLY on button click to `Ownerai/ask_ai`.
     */
    public function build_live_ai_snapshot($company_id = 0)
    {
        $d = $this->get_owner_command_data($company_id);
        $r = $d['raw'];

        // Add machine roster summary for "Kaunsi Machine par Kya Chalau?"
        $machines_roster = array();
        if ($this->db->table_exists('machine_list')) {
            $mq = $this->db->query("
                SELECT mc_id, name, type, process_stage, no_of_bobbins, supported_constructions, status
                FROM machine_list
                WHERE COALESCE(status,'Active') != 'Rejected' AND COALESCE(hide_status, 0) = 0
                ORDER BY process_stage, name
                LIMIT 25
            ");
            $machines_roster = $mq ? $mq->result_array() : array();
        }

        return array(
            'date'          => $d['today'],
            'company'       => $d['company']['full_name'] . ($d['company']['city'] ? ' (' . $d['company']['city'] . ')' : ''),
            'factory_type'  => 'Wire Rope & Strand Manufacturing (RM: SS 0.30-0.60 G304, GI 0.30-0.60 38B/51A/52B/62A/62B; FG: 1.20-3.10mm Strands & 7x7 Ropes)',
            'health_score'  => $d['health_score'] . '/100 (' . $d['health_label'] . ')',
            'pillar_scores' => array_map(function ($p) {
                return array('pillar' => $p['title'], 'score' => $p['score'], 'status' => $p['status_label'], 'headline' => $p['headline']);
            }, $d['pillars']),
            'top_priority_actions' => array_map(function ($a) {
                return array('badge' => $a['badge'], 'title' => $a['title'], 'impact' => $a['impact_label']);
            }, array_slice($d['priority_actions'], 0, 8)),
            'orders_dispatch' => array(
                'pending_lines'    => $r['orders']['pending_lines'],
                'pending_kg'       => round($r['orders']['pending_kg'], 1),
                'pending_value_rs' => round($r['orders']['pending_val'], 0),
                'overdue_lines'    => $r['orders']['overdue_lines'],
                'unplanned_kg'     => round($r['orders']['unplanned_kg'], 1),
                'fg_ready_kg'      => round($r['orders']['fg_stock_kg'], 1),
                'month_sales_rs'   => round($r['orders']['month_disp_amt'], 0),
                'month_disp_kg'    => round($r['orders']['month_disp_kg'], 1),
                'top_pending_orders' => $r['orders']['top_pending'],
            ),
            'production_plans' => array(
                'today_kg'        => round($r['production']['today_kg'], 1),
                'today_entries'   => $r['production']['today_entries'],
                'month_kg'        => round($r['production']['month_kg'], 1),
                'month_mtr'       => round($r['production']['month_mtr'], 0),
                'avg_eff_pct'     => $r['production']['avg_eff'],
                'down_hrs'        => round($r['production']['down_hrs'], 1),
                'active_plans'    => $r['production']['plans_sample'],
                'machine_7d_perf' => $r['production']['by_machine_7d'],
                'machines_roster' => $machines_roster,
            ),
            'rm_store_po' => array(
                'store_rm_kg'       => round($r['rm_store']['store_rm_kg'], 1),
                'wip_floor_kg'      => round($r['rm_store']['wip_kg'], 1),
                'in_stock_rm'       => $r['rm_store']['in_stock_rm_list'],
                'low_stock_rm_cnt'  => $r['rm_store']['low_stock_cnt'],
                'low_stock_top'     => $r['rm_store']['low_stock_list'],
                'pending_po_cnt'    => $r['rm_store']['pending_po_cnt'],
                'pending_po_val_rs' => round($r['rm_store']['pending_po_val'], 0),
                'pending_pos'       => $r['rm_store']['pending_po_list'],
                'open_po_cnt'       => $r['rm_store']['open_po_cnt'],
                'month_purchase_rs' => round($r['rm_store']['month_grn_amt'], 0),
            ),
            'quality_scrap' => array(
                'pending_rm_qc_inv'  => $r['quality']['pending_rm_qc_inv'],
                'pending_rm_qc_kg'   => round($r['quality']['pending_rm_qc_kg'], 1),
                'fg_yield_pct'       => $r['quality']['fg_yield_pct'],
                'fg_coils_fail'      => $r['quality']['fg_coils_fail'],
                'fg_coils_dev'       => $r['quality']['fg_coils_dev'],
                'month_scrap_kg'     => round($r['quality']['effective_scrap_kg'], 1),
                'month_scrap_pct'    => $r['quality']['scrap_pct'],
                'month_scrap_val_rs' => round($r['quality']['effective_scrap_val'], 0),
                'scrap_by_category'  => $r['quality']['scrap_by_cat'],
                'open_capa'          => $r['quality']['open_capa'],
                'open_sales_returns' => $r['quality']['open_returns_cnt'],
            ),
            'machines_energy' => array(
                'total_machines'    => $r['machines']['total_machines'],
                'open_breakdowns'   => $r['machines']['open_breakdowns'],
                'open_bd_details'   => $r['machines']['bd_list'],
                'month_kwh'         => round($r['machines']['month_kwh'], 0),
                'month_energy_rs'   => round($r['machines']['month_energy_cost'], 0),
                'kwh_per_kg'        => $r['machines']['kwh_per_kg'],
                'energy_today_done' => $r['machines']['energy_today_logged'],
                'overdue_rgp'       => $r['machines']['overdue_rgp'],
            ),
            'cashflow_finance' => array(
                'month_sales_rs'    => round($r['finance']['month_sales'], 0),
                'month_purchase_rs' => round($r['finance']['month_purchase'], 0),
                'gross_spread_rs'   => round($r['finance']['gross_spread'], 0),
                'cash_bank_rs'      => round($r['finance']['cash_bank'], 0),
                'receivables_rs'    => round($r['finance']['receivables'], 0),
                'payables_rs'       => round($r['finance']['payables'], 0),
                'net_profit_rs'     => round($r['finance']['net_profit'], 0),
                'cashbook_in_rs'    => round($r['finance']['cashbook_in'], 0),
                'cashbook_out_rs'   => round($r['finance']['cashbook_out'], 0),
            ),
        );
    }

    public function get_preset_questions()
    {
        return array(
            'action_plan' => array(
                'label'  => '📋 Aaj ka Full Owner Action Plan',
                'prompt' => 'Mujhe aaj ke liye step-by-step Owner Action Plan do (Morning, Afternoon, Evening) — sabse urgent kaam, exact Kg/₹ impact aur kis department ko kya bolna hai, bilkul simple Hinglish me.',
            ),
            'machine_plan' => array(
                'label'  => '⚙️ Kaunsi Machine par Kya Chalau?',
                'prompt' => 'Pending customer orders, active production plans, aur machine list/efficiency dekh kar batao aaj kaunsi machine (Bobbin Winding, Tubular Strander, Rope Closer) par kya chalana chahiye aur efficiency kaise sudharein.',
            ),
            'rm_purchase' => array(
                'label'  => '🛒 Kaunsa RM Turant Mangwana Hai?',
                'prompt' => 'Store RM wire stock, WIP wire, pending orders, aur open/pending POs dekh kar batao kaunsa SS (G304) ya GI (38B/51A/52B/62A/62B) wire size turant mangwana hai, kitna Kg aur kis PO ko approve karna hai.',
            ),
            'money_scrap_leak' => array(
                'label'  => '💸 Kaha Paisa / Scrap Loss Ho Raha Hai?',
                'prompt' => 'Scrap data, low machine efficiency, downtime, energy cost, receivables/payables aur cashflow dekh kar batao factory me paisa aur wire kaha leak ho raha hai aur turant kaise rokein.',
            ),
            'quality_risk' => array(
                'label'  => '🧪 Quality & Customer Risk Check',
                'prompt' => 'Pending Incoming RM QC, FG Spool QC pass/fail/deviation, open CAPA complaints, sales returns aur overdue customer orders dekh kar batao sabse bada quality ya customer risk kya hai aur kya action lein.',
            ),
            'profit_boost' => array(
                'label'  => '📈 Is Mahine Profit Kaise Badhayein?',
                'prompt' => 'Is mahine ke sales, purchase, scrap %, OEE efficiency, pending orders aur cashflow dekh kar ek first-time Wire Rope & Strand factory owner ko 5 practical tarike batao jisse is mahine net profit badhe.',
            ),
        );
    }

    /**
     * On-demand AI Advisor triggered ONLY via AJAX POST (`Ownerai/ask_ai`).
     */
    public function ask_owner_advisor($preset_key = '', $custom_question = '', $company_id = 0)
    {
        $cid      = $company_id > 0 ? intval($company_id) : $this->cid();
        $presets  = $this->get_preset_questions();
        $pkey     = trim((string)$preset_key);
        $q_custom = trim((string)$custom_question);

        if ($pkey !== '' && isset($presets[$pkey])) {
            $question_title = $presets[$pkey]['label'];
            $user_question  = $presets[$pkey]['prompt'];
        } elseif ($q_custom !== '') {
            $question_title = '💬 Owner Question';
            $user_question  = $q_custom;
            $pkey           = 'custom';
        } else {
            return array('ok' => false, 'error' => 'Kripya koi button dabayein ya apna sawaal likhein.');
        }

        $cmd_data = $this->get_owner_command_data($cid);
        $snapshot = $this->build_live_ai_snapshot($cid);

        $this->load->model('Aimodel');
        $cfg      = $this->Aimodel->get_settings($cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));
        $base_url = trim((string)($cfg['llm_base_url'] ?? ''));

        // Graceful offline fallback if API key is not configured
        if ($api_key === '') {
            $fb = $this->build_offline_fallback_markdown($pkey, $user_question, $cmd_data);
            return array(
                'ok'            => true,
                'mode'          => 'offline_fallback',
                'mode_badge'    => '⚡ Live-Data Smart Brief (API Key Not Set)',
                'question'      => $question_title,
                'provider'      => 'offline',
                'model'         => 'rule-engine',
                'markdown'      => $fb,
                'fallback_note' => 'AI API Key abhi set nahi hai, isliye live ERP data se instant smart summary bana di gayi hai. Full AI advice ke liye AI Hub me Gemini/OpenAI/Claude key save karein.',
            );
        }

        // System prompt explicitly asks for JSON object so Gemini (application/json) & OpenAI (json_object) succeed cleanly!
        $sys_prompt = "You are the dedicated AI Co-Pilot & Chief Operating Advisor for a FIRST-TIME FACTORY OWNER running a Wire Rope & Strand Manufacturing Factory (" . $snapshot['company'] . ").\n"
            . "Domain context: Purchased RM is fine wire 0.30-0.60 mm (SS G304 HSN 7223, GI grades 38B/51A/52B/62A/62B HSN 7217). Production stages: Bobbin Winding -> Stranding (1x7/1x19/3x9) -> Rope Closing (7x7) -> Rewinding/Spooling -> QC (Dia, Lay Length, Breaking Load/UTS) -> FG Dispatch.\n"
            . "Tone & Language: Clear, encouraging, practical Hinglish (Hindi written in English script + clear English business/factory terms). Avoid jargon; explain WHY each action matters to profit, cash, or customer trust.\n"
            . "Use ONLY numbers from the provided Live Factory JSON Snapshot — NEVER invent fake orders, machines, or rupees. Use Indian number formatting (e.g. ₹1,10,000 or 1,250 Kg).\n"
            . "IMPORTANT OUTPUT FORMAT: Return ONLY a valid JSON object with this exact structure (no code fences around JSON):\n"
            . "{\"title\":\"Short Hinglish headline\",\"markdown\":\"Clean Markdown response with ### headings, bullet points, **bold** numbers/names, and a numbered 'Next 3 Steps' checklist at the end.\"}";

        $user_text = "Owner Question: {$user_question}\n\n"
            . "Live Factory JSON Snapshot (Real-Time DB Data):\n"
            . json_encode($snapshot, JSON_UNESCAPED_UNICODE);

        $ai_res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys_prompt, $user_text, '', '', $base_url);

        if (!empty($ai_res['ok']) && trim((string)($ai_res['text'] ?? '')) !== '') {
            $raw = trim((string)$ai_res['text']);
            $clean = preg_replace('/^```(?:json|markdown|md)?\s*/i', '', $raw);
            $clean = preg_replace('/\s*```$/', '', (string)$clean);

            $md = '';
            $parsed = json_decode((string)$clean, true);
            if (!is_array($parsed) && preg_match('/\{[\s\S]*\}/', (string)$clean, $m)) {
                $parsed = json_decode($m[0], true);
            }
            if (is_array($parsed) && !empty($parsed['markdown'])) {
                $md = (string)$parsed['markdown'];
                if (!empty($parsed['title']) && stripos(ltrim($md), '#') !== 0) {
                    $md = "### " . trim((string)$parsed['title']) . "\n\n" . $md;
                }
            } elseif (is_array($parsed)) {
                // Convert structured JSON gracefully if LLM used different keys
                $lines = array();
                foreach ($parsed as $k => $v) {
                    $heading = ucwords(str_replace('_', ' ', (string)$k));
                    if (is_string($v)) {
                        $lines[] = "### {$heading}\n{$v}";
                    } elseif (is_array($v)) {
                        $lines[] = "### {$heading}";
                        foreach ($v as $item) {
                            $lines[] = '- ' . (is_scalar($item) ? (string)$item : json_encode($item, JSON_UNESCAPED_UNICODE));
                        }
                    }
                }
                $md = implode("\n\n", $lines);
            } else {
                // Plain markdown text (e.g. Claude)
                $md = (string)$clean;
            }

            if (trim($md) !== '') {
                return array(
                    'ok'         => true,
                    'mode'       => 'live_llm',
                    'mode_badge' => '✨ Live AI Advisor (' . strtoupper($provider) . ' • ' . $model . ')',
                    'question'   => $question_title,
                    'provider'   => $provider,
                    'model'      => $model,
                    'markdown'   => $md,
                );
            }
        }

        // Graceful fallback if API key failed / quota exceeded / offline
        $err_msg = (string)($ai_res['error'] ?? 'AI service temporarily unreachable');
        $fb = $this->build_offline_fallback_markdown($pkey, $user_question, $cmd_data);
        return array(
            'ok'            => true,
            'mode'          => 'offline_fallback',
            'mode_badge'    => '⚡ Instant Live-Data Fallback (AI Offline)',
            'question'      => $question_title,
            'provider'      => $provider,
            'model'         => $model,
            'markdown'      => $fb,
            'fallback_note' => 'Live AI provider se connect nahi ho paya (' . $err_msg . '), isliye aapke live ERP database se instant decision brief generate kar diya gaya hai.',
        );
    }

    /**
     * Deterministic live-data Hinglish brief generator used when LLM key is absent or offline.
     */
    private function build_offline_fallback_markdown($pkey, $user_question, $d)
    {
        $r    = $d['raw'];
        $ord  = $r['orders'];
        $prod = $r['production'];
        $rm   = $r['rm_store'];
        $qc   = $r['quality'];
        $mc   = $r['machines'];
        $fin  = $r['finance'];
        $comp = $d['company']['full_name'];

        $lines = array();

        switch ($pkey) {
            case 'machine_plan':
                $lines[] = "### ⚙️ Aaj Ka Machine & Production Loading Guide ({$comp})";
                $lines[] = "- **Active Production Plans:** **" . ind_num($prod['active_plans']) . "** (Total Target: **" . ind_num($prod['plan_target_kg'], 0) . " Kg**, Produced: **" . ind_num($prod['plan_prod_kg'], 0) . " Kg** — **" . ind_num($prod['plan_pct'], 1) . "%** complete).";
                $lines[] = "- **Pending Customer Demand:** **" . ind_num($ord['pending_kg'], 0) . " Kg** (Value: **₹" . ind_num($ord['pending_val'], 0) . "**) vs FG Ready Stock: **" . ind_num($ord['fg_stock_kg'], 0) . " Kg**.";
                $lines[] = "- **Active Machines:** **" . ind_num($mc['total_machines']) . "** total, **" . ind_num($prod['machines_active_7d']) . "** running in last 7 days, **" . ind_num($mc['open_breakdowns']) . "** open breakdowns.";
                if (!empty($prod['plans_sample'])) {
                    $lines[] = "\n### 📌 Priority Plans To Run First";
                    foreach (array_slice($prod['plans_sample'], 0, 5) as $pl) {
                        $lines[] = "- **{$pl['plan_code']}** — {$pl['spec']} (" . ($pl['customer'] ?: 'Stock') . "): Remaining **" . ind_num($pl['rem_kg'], 0) . " Kg** | Status: {$pl['status']} | Due: " . ($pl['due_date'] ?: 'TBD');
                    }
                }
                $lines[] = "\n### ✅ Next 3 Steps";
                $lines[] = "1. Average efficiency abhi **" . ind_num($prod['avg_eff'], 1) . "%** hai — Tubular Strander aur Rope Closer par bobbin changeover time kam karein (target 75%+).";
                $lines[] = "2. Pehle **overdue/nearest due date** customer orders ke liye Stranding → Closing sequence lock karein.";
                $lines[] = "3. Har shift end par **Production Entry** me exact Kg, Meter aur Scrap record karwayein.";
                break;

            case 'rm_purchase':
                $lines[] = "### 🛒 RM Wire Purchase & Store Stock Action Brief";
                $lines[] = "- **Store RM Wire Stock:** **" . ind_num($rm['store_rm_kg'], 0) . " Kg** | **Shop Floor WIP Wire:** **" . ind_num($rm['wip_kg'], 0) . " Kg**.";
                $lines[] = "- **Pending PO Approvals:** **" . ind_num($rm['pending_po_cnt']) . "** POs (**₹" . ind_num($rm['pending_po_val'], 0) . "**) | **Open Approved POs:** **" . ind_num($rm['open_po_cnt']) . "**.";
                $lines[] = "- **Low-Stock RM Sizes (<= Reorder):** **" . ind_num($rm['low_stock_cnt']) . " SKUs** (Total Deficit: **" . ind_num($rm['low_stock_deficit'], 0) . " Kg**).";
                if (!empty($rm['in_stock_rm_list'])) {
                    $lines[] = "\n### 📦 Available RM Wire in Store Right Now";
                    foreach (array_slice($rm['in_stock_rm_list'], 0, 5) as $st) {
                        $lines[] = "- **{$st['name']}**: **" . ind_num($st['store_kg'], 0) . " Kg** available (Reorder: " . ind_num($st['reorder'], 0) . " Kg)";
                    }
                }
                if (!empty($rm['low_stock_list'])) {
                    $lines[] = "\n### 🚨 Top Low-Stock RM Wires to Review";
                    foreach (array_slice($rm['low_stock_list'], 0, 6) as $ls) {
                        $lines[] = "- **{$ls['name']}**: Current **" . ind_num($ls['store_kg'], 0) . " Kg** vs Reorder **" . ind_num($ls['reorder'], 0) . " Kg** (Short: " . ind_num($ls['deficit'], 0) . " Kg)";
                    }
                }
                $lines[] = "\n### ✅ Next 3 Steps";
                $lines[] = "1. Pehle **Running Orders ke BOM** me lagne wale GI (38B/51A/52B/62A/62B) aur SS (G304) wire sizes ka hi PO raise karein — dead stock mat badhayein.";
                $lines[] = "2. Agar koi RM bill **Incoming RM QC Hold** (" . ind_num($qc['pending_rm_qc_inv']) . " inv) me hai, use aaj pass karke Store stock me laayein.";
                $lines[] = "3. Pending POs (" . ind_num($rm['pending_po_cnt']) . ") approve karein taaki supplier dispatch delay na ho.";
                break;

            case 'money_scrap_leak':
                $lines[] = "### 💸 Factory Money & Scrap Leakage Check";
                $lines[] = "- **Month Scrap Loss:** **" . ind_num($qc['effective_scrap_kg'], 1) . " Kg** (**" . ind_num($qc['scrap_pct'], 2) . "%** of output) — Approx Net Loss **₹" . ind_num($qc['effective_scrap_val'], 0) . "**.";
                $lines[] = "- **Machine Efficiency:** **" . ind_num($prod['avg_eff'], 1) . "%** | **Downtime:** **" . ind_num($prod['down_hrs'], 1) . " Hrs** | **High-Scrap Runs (>=5%):** **" . ind_num($prod['high_scrap_runs']) . "**.";
                $lines[] = "- **Energy Cost (Month):** **₹" . ind_num($mc['month_energy_cost'], 0) . "** (**" . ind_num($mc['month_kwh'], 0) . " kWh**" . ($mc['kwh_per_kg'] > 0 ? ", **{$mc['kwh_per_kg']} kWh/Kg**" : "") . ").";
                $lines[] = "- **Sales vs Purchase:** Sales **₹" . ind_num($fin['month_sales'], 0) . "** vs Purchase **₹" . ind_num($fin['month_purchase'], 0) . "** | Receivables: **₹" . ind_num($fin['receivables'], 0) . "** | Payables: **₹" . ind_num($fin['payables'], 0) . "**.";
                if (!empty($qc['scrap_by_cat'])) {
                    $lines[] = "\n### 🔍 Top Scrap Categories";
                    foreach ($qc['scrap_by_cat'] as $sc) {
                        $lines[] = "- **{$sc['cat']}**: **" . ind_num($sc['kg'], 1) . " Kg** (Est. Scrap Val: ₹" . ind_num($sc['val'], 0) . ")";
                    }
                }
                $lines[] = "\n### ✅ Next 3 Steps";
                $lines[] = "1. Wire Rope/Strand me ideal scrap **< 2.5%** hona chahiye. Har **Wire Breakage** par RM coil tension aur supplier TC check karein.";
                $lines[] = "2. Roz **Gate Energy Meter** log karein taaki idle machine power wastage aur low Power Factor penalty se bach sakein.";
                $lines[] = "3. Scrap yard me jama wire ko regularly **Scrap Recovery Sale** karke cash wapas laayein.";
                break;

            case 'quality_risk':
                $lines[] = "### 🧪 Quality & Customer Risk Audit";
                $lines[] = "- **Incoming RM QC Hold:** **" . ind_num($qc['pending_rm_qc_inv']) . " Invoice(s)** (**" . ind_num($qc['pending_rm_qc_kg'], 0) . " Kg** waiting inspection).";
                $lines[] = "- **FG Spool QC (30 Days):** **" . ind_num($qc['fg_coils_pass']) . "/" . ind_num($qc['fg_coils_total']) . "** spools Passed (**" . ind_num($qc['fg_yield_pct'], 1) . "%** First-Pass Yield), Deviation: **" . ind_num($qc['fg_coils_dev']) . "**, Fail: **" . ind_num($qc['fg_coils_fail']) . "**.";
                $lines[] = "- **Customer Risk:** Overdue Order Lines: **" . ind_num($ord['overdue_lines']) . "** | Open CAPA Complaints: **" . ind_num($qc['open_capa']) . "** | Open Sales Returns: **" . ind_num($qc['open_returns_cnt']) . "**.";
                $lines[] = "\n### ✅ Next 3 Steps";
                $lines[] = "1. Bina **RM QC Pass** aur **Mill TC verify** kiye koi bhi wire coil stranding machine par load mat hone dein.";
                $lines[] = "2. Dispatch se pehle har spool par **Dia, Lay Length, Breaking Load/UTS** test report aur QC Sticker confirm karein.";
                $lines[] = "3. Traceability screen se customer dispatch ka **Heat No -> Spool No -> TC** link verify kar lein.";
                break;

            case 'profit_boost':
                $lines[] = "### 📈 Is Mahine Profit Badhane Ke 5 Practical Tarike";
                $lines[] = "1. **Pending Orders Convert Karein:** Abhi **₹" . ind_num($ord['pending_val'], 0) . "** (**" . ind_num($ord['pending_kg'], 0) . " Kg**) ke confirmed orders pending hain — inko fastest dispatch karke cash & margin book karein.";
                $lines[] = "2. **Scrap 2% Ke Neeche Laayein:** Abhi scrap **" . ind_num($qc['scrap_pct'], 1) . "%** (~**₹" . ind_num($qc['effective_scrap_val'], 0) . "** loss) hai. Har 1% scrap kam hone par seedha net profit badhta hai.";
                $lines[] = "3. **Machine OEE 75%+ Le Jaayein:** Current avg efficiency **" . ind_num($prod['avg_eff'], 1) . "%** hai. Fixed bijli aur salary wahi rehti hai, extra output pura profit deta hai.";
                $lines[] = "4. **RM Wire Landed Cost Track Karein:** SS G304 aur GI wire ki purchase rate compare karein aur Freight/Unloading add karke selling margin protect karein.";
                $lines[] = "5. **Daily Karcha & Receivables Control:** Daily Cashbook me chhote kharche track karein aur **₹" . ind_num($fin['receivables'], 0) . "** receivables par weekly payment follow-up karein.";
                break;

            default:
                $lines[] = "### 📋 Aaj Ka Full Owner Command Brief — {$comp}";
                $lines[] = "**Factory Health Score:** **" . $d['health_score'] . "/100 ({$d['health_label']})** — " . $d['as_of'];
                if ($pkey === 'custom' && $user_question !== '') {
                    $lines[] = "\n> **Aapka Sawaal:** " . $user_question;
                }
                $lines[] = "\n### 🎯 Live Factory Snapshot";
                $lines[] = "- **Orders & Sales:** Pending **" . ind_num($ord['pending_kg'], 0) . " Kg** (₹" . ind_num($ord['pending_val'], 0) . ") | Month Sales: **₹" . ind_num($ord['month_disp_amt'], 0) . "** | FG Ready: **" . ind_num($ord['fg_stock_kg'], 0) . " Kg**.";
                $lines[] = "- **Production:** Month Output **" . ind_num($prod['month_kg'], 0) . " Kg** | Avg Efficiency: **" . ind_num($prod['avg_eff'], 1) . "%** | Active Plans: **" . ind_num($prod['active_plans']) . "**.";
                $lines[] = "- **RM & Store:** Store RM **" . ind_num($rm['store_rm_kg'], 0) . " Kg** + WIP **" . ind_num($rm['wip_kg'], 0) . " Kg** | Pending PO Approvals: **" . ind_num($rm['pending_po_cnt']) . "**.";
                $lines[] = "- **Quality & Machines:** Pending RM QC: **" . ind_num($qc['pending_rm_qc_inv']) . " inv** | Scrap: **" . ind_num($qc['scrap_pct'], 1) . "%** | Open Breakdowns: **" . ind_num($mc['open_breakdowns']) . "**.";

                if (!empty($d['priority_actions'])) {
                    $lines[] = "\n### ⚡ Aaj Sabse Pehle Kya Karein (Top Priorities)";
                    $idx = 1;
                    foreach (array_slice($d['priority_actions'], 0, 5) as $act) {
                        $lines[] = "{$idx}. **[{$act['badge']}] {$act['title']}** — {$act['impact_label']}";
                        $idx++;
                    }
                }
                $lines[] = "\n### ✅ Simple Owner Discipline";
                $lines[] = "1. **Morning:** Data Health aur Energy Meter check karein.";
                $lines[] = "2. **Afternoon:** RM QC clear karwayein aur active Production Plan progress dekhein.";
                $lines[] = "3. **Evening:** Ready spools dispatch + scrap weight + daily karcha-kamai close karein.";
                break;
        }

        return implode("\n", $lines);
    }
}
