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
            return array('tone' => 'green', 'label' => 'सब ठीक है');
        }
        if ($s >= 50) {
            return array('tone' => 'amber', 'label' => 'ध्यान दें');
        }
        return array('tone' => 'red', 'label' => 'तुरंत एक्शन लें');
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
            'pending_lines'       => 0,
            'pending_kg'          => 0.0,
            'pending_val'         => 0.0,
            'overdue_lines'       => 0,
            'overdue_kg'          => 0.0,
            'overdue_val'         => 0.0,
            'urgent_lines'        => 0,
            'unplanned_lines'     => 0,
            'unplanned_kg'        => 0.0,
            'unplanned_val'       => 0.0,
            'ready_to_bill_lines' => 0,
            'ready_to_bill_kg'    => 0.0,
            'ready_to_bill_val'   => 0.0,
            'ready_to_bill_list'  => array(),
            'below_cost_lines'    => 0,
            'below_cost_loss_rs'  => 0.0,
            'thin_margin_lines'   => 0,
            'margin_risk_list'    => array(),
            'fg_stock_kg'         => 0.0,
            'fg_spools'           => 0,
            'month_disp_cnt'      => 0,
            'month_disp_kg'       => 0.0,
            'month_disp_amt'      => 0.0,
            'today_disp_cnt'      => 0,
            'today_disp_amt'      => 0.0,
            'top_pending'         => array(),
            'overdue_list'        => array(),
            'unplanned_list'      => array(),
        );

        $fg_guard_map = array();
        try {
            $this->load->model('Salesmodel');
            $fg_guard_map = $this->Salesmodel->get_fg_margin_guard_map($cid);
        } catch (Throwable $e) {
            $fg_guard_map = array();
        }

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

            // Aggregate demand by product to detect net unplanned shortage, ready-to-bill FG & below-cost/thin-margin orders
            $rem_by_prod    = array();
            $avail_fg_track = $fg_by_prod;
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

                // 1) Unbilled Ready FG Stock = Instant Cash check
                $ready_fg_here = min($rem, floatval($avail_fg_track[$pid] ?? 0.0));
                if ($ready_fg_here >= 1.0) {
                    $avail_fg_track[$pid] = max(0.0, floatval($avail_fg_track[$pid]) - $ready_fg_here);
                    $ready_val = $ready_fg_here * ($rate > 0 ? $rate : floatval($fg_guard_map[$pid]['min_rate_10pct'] ?? 150.0));
                    $ord['ready_to_bill_lines']++;
                    $ord['ready_to_bill_kg']  += $ready_fg_here;
                    $ord['ready_to_bill_val'] += $ready_val;
                    if (count($ord['ready_to_bill_list']) < 6) {
                        $ord['ready_to_bill_list'][] = array(
                            'customer' => $r['customer_name'],
                            'product'  => $r['product_name'],
                            'po'       => $r['customer_po'],
                            'ready_kg' => round($ready_fg_here, 1),
                            'val'      => round($ready_val, 0),
                        );
                    }
                }

                // 2) Live Floor-Cost Margin Guard check against Salesmodel::get_fg_margin_guard_map()
                if ($pid > 0 && isset($fg_guard_map[$pid])) {
                    $mfg_kg = floatval($fg_guard_map[$pid]['mfg_cost_kg'] ?? 0);
                    if ($mfg_kg > 0 && $rate > 0) {
                        $mpct = (($rate - $mfg_kg) / $rate) * 100.0;
                        if ($rate < $mfg_kg) {
                            $loss_rs = $rem * ($mfg_kg - $rate);
                            $ord['below_cost_lines']++;
                            $ord['below_cost_loss_rs'] += $loss_rs;
                            if (count($ord['margin_risk_list']) < 6) {
                                $ord['margin_risk_list'][] = array(
                                    'type'     => 'LOSS',
                                    'customer' => $r['customer_name'],
                                    'product'  => $r['product_name'],
                                    'rem_kg'   => round($rem, 1),
                                    'rate'     => round($rate, 2),
                                    'cost_kg'  => round($mfg_kg, 2),
                                    'margin_pct' => round($mpct, 1),
                                    'loss_rs'  => round($loss_rs, 0),
                                );
                            }
                        } elseif ($mpct < 10.0) {
                            $ord['thin_margin_lines']++;
                            if (count($ord['margin_risk_list']) < 6) {
                                $ord['margin_risk_list'][] = array(
                                    'type'     => 'THIN',
                                    'customer' => $r['customer_name'],
                                    'product'  => $r['product_name'],
                                    'rem_kg'   => round($rem, 1),
                                    'rate'     => round($rate, 2),
                                    'cost_kg'  => round($mfg_kg, 2),
                                    'margin_pct' => round($mpct, 1),
                                    'loss_rs'  => 0,
                                );
                            }
                        }
                    }
                }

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

        // Top high-scrap culprit machine over last 30 days (with scrap % + estimated ₹ loss)
        $qc['culprit_machine'] = null;
        if ($this->db->table_exists('production_entry')) {
            $cmq = $this->db->query("
                SELECT PE.mc_id,
                       COALESCE(NULLIF(M.name,''), CONCAT('Machine #', PE.mc_id)) AS mc_name,
                       COALESCE(SUM(CAST(PE.total_qty AS DECIMAL(12,2))), 0) AS good_kg,
                       COALESCE(SUM(CAST(PE.scrap_qty AS DECIMAL(12,2))), 0) AS scrap_kg
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE PE.entry_date BETWEEN ? AND ?
                  AND COALESCE(PE.scrap_qty, 0) > 0
                GROUP BY PE.mc_id, M.name
                ORDER BY scrap_kg DESC
                LIMIT 1
            ", array($days30_start, $today));
            $cmr = $cmq ? $cmq->row_array() : null;
            if (!empty($cmr) && floatval($cmr['scrap_kg']) > 0) {
                $c_scr = floatval($cmr['scrap_kg']);
                $c_gd  = floatval($cmr['good_kg']);
                $c_pct = ($c_gd + $c_scr) > 0 ? round(($c_scr / ($c_gd + $c_scr)) * 100.0, 2) : 100.0;
                $qc['culprit_machine'] = array(
                    'mc_id'     => intval($cmr['mc_id']),
                    'mc_name'   => (string)$cmr['mc_name'],
                    'good_kg'   => round($c_gd, 1),
                    'scrap_kg'  => round($c_scr, 1),
                    'scrap_pct' => $c_pct,
                    'loss_rs'   => round($c_scr * 77.0, 0),
                );
            }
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
            $mp_co_sql = $this->db->field_exists('company_id', 'maint_problem') ? "company_id = " . intval($cid) . " AND " : "";
            $obq = $this->db->query("
                SELECT maint_problem_id, mc_no, type2, priority, problem, break_down_date, break_down_time, production_loss_kg
                FROM maint_problem
                WHERE {$mp_co_sql} COALESCE(active,'') NOT IN ('Close','Closed','Completed','Resolved','Delete')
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
                WHERE {$mp_co_sql} entry_date BETWEEN ? AND ?
                  AND COALESCE(active,'') != 'Delete'
            ", array($month_start, $today))->row_array();
            $mc['month_bd_cnt']     = intval($mbq['cnt'] ?? 0);
            $mc['month_bd_hrs']     = round(floatval($mbq['mins'] ?? 0) / 60.0, 1);
            $mc['month_bd_cost']    = floatval($mbq['cost'] ?? 0);
            $mc['month_bd_loss_kg'] = floatval($mbq['loss_kg'] ?? 0);
        }

        if ($this->db->table_exists('energy_gate_reading')) {
            $eg_co_sql = $this->db->field_exists('company_id', 'energy_gate_reading') ? "company_id = " . intval($cid) . " AND " : "";
            $eq = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(units_kwh),0) AS kwh,
                       COALESCE(SUM(total_cost),0) AS cost,
                       COALESCE(AVG(NULLIF(power_factor,0)),0) AS pf,
                       MAX(CASE WHEN reading_date = ? THEN 1 ELSE 0 END) AS has_today
                FROM energy_gate_reading
                WHERE {$eg_co_sql} reading_date BETWEEN ? AND ?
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
            $gp_co_sql = $this->db->field_exists('company_id', 'gate_pass') ? "company_id = " . intval($cid) . " AND " : "";
            $rgq = $this->db->query("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(total_approx_value),0) AS val
                FROM gate_pass
                WHERE {$gp_co_sql} pass_type = 'RGP' AND status = 'Active'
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
                    ? $ord['overdue_lines'] . ' ऑर्डर की ड्यू डेट निकल चुकी है — तुरंत डिस्पैच/प्लान चेक करें।'
                    : ($ord['unplanned_lines'] > 0
                        ? $ord['unplanned_lines'] . ' पेंडिंग ऑर्डर लाइन के लिए प्रोडक्शन प्लान और शॉर्टेज चेक करें।'
                        : 'कस्टमर ऑर्डर और डिस्पैच पाइपलाइन नियंत्रण में हैं।'),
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
                    ? 'आज की प्रोडक्शन एंट्री अभी तक दर्ज नहीं हुई है — शिफ्ट सुपरवाइज़र से अपडेट लें।'
                    : ($prod['avg_eff'] > 0 && $prod['avg_eff'] < 70
                        ? 'मशीन एफिशिएंसी ' . $prod['avg_eff'] . '% है (टारगेट 75%+)। आइडल टाइम और बॉबिन चेंजओवर चेक करें।'
                        : 'प्रोडक्शन फ्लोर सुचारू चल रहा है — अब तक ' . ind_num($prod['month_spools']) . ' स्पूल बन चुके हैं।'),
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
                    ? $rm['pending_po_cnt'] . ' PO अप्रूवल के लिए रुका हुआ है — अप्रूव करके RM डिलीवरी तेज़ करें।'
                    : ($rm['low_stock_cnt'] > 0
                        ? $rm['low_stock_cnt'] . ' RM वायर साइज़ रीऑर्डर लेवल पर/नीचे हैं — रनिंग साइज़ का PO चेक करें।'
                        : 'स्टोर और WIP वायर स्टॉक मौजूदा प्रोडक्शन के लिए उपलब्ध है।'),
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
                    ? $qc['pending_rm_qc_inv'] . ' RM बिल QC होल्ड पर है — QC पास होने तक स्टोर में स्टॉक नहीं दिखेगा।'
                    : ($qc['scrap_pct'] > 3.0
                        ? 'स्क्रैप ' . $qc['scrap_pct'] . '% है (आदर्श < 2.5%)। वायर ब्रेकेज और टेंशन की जाँच करवाएँ।'
                        : 'RM QC और FG स्पूल क्वालिटी पैरामीटर सही चल रहे हैं।'),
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
                    ? $mc['open_breakdowns'] . ' मशीन ब्रेकडाउन के कारण बंद है — मेंटेनेंस टीम को प्राथमिकता दें।'
                    : (!$mc['energy_today_logged']
                        ? 'सभी मशीनें चल रही हैं, केवल आज सुबह की एनर्जी मीटर रीडिंग एंट्री बाकी है।'
                        : 'कोई ओपन ब्रेकडाउन नहीं है और डेली एनर्जी ट्रैकिंग अप-टू-डेट है।'),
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
                    'दैनिक खर्च: ₹' . ind_num($fin['cashbook_out'], 0) . ' | स्क्रैप लॉस: ₹' . ind_num($qc['effective_scrap_val'], 0),
                ),
                'plain_summary' => $fin['gross_spread'] >= 0
                    ? 'इस महीने सेल्स, परचेज़ से ₹' . ind_num($fin['gross_spread'], 0) . ' आगे है — रिसीवेबल्स कलेक्शन ट्रैक करें।'
                    : 'इस महीने परचेज़ बिलिंग सेल्स से ज़्यादा है — WIP/FG डिस्पैच तेज़ करके कैश रोटेट करें।',
                'route'         => 'Insights/cashflow_daily',
                'cta_label'     => 'Cashflow Desk',
            ),
        );

        /* ===============================================================
         * 8. AUTO-RANKED "आज सबसे पहले क्या करें?" ACTION CARDS
         * =============================================================== */
        $actions = array();

        // Trigger 1: Pending Incoming RM QC
        if ($qc['pending_rm_qc_inv'] > 0) {
            $first_inv = $qc['pending_rm_qc_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 95,
                'priority'     => 'critical',
                'badge'        => 'तुरंत एक्शन',
                'icon'         => '🧪',
                'title'        => 'इनकमिंग RM वायर QC पेंडिंग (' . ind_num($qc['pending_rm_qc_inv']) . ' इनवॉइस)',
                'detail'       => 'सप्लायर बिल (' . ($first_inv['invoice_no'] ?? 'GRN') . ' — ' . ($first_inv['supplier_name'] ?? 'Supplier') . ') QC होल्ड पर रुका है। जब तक RM QC पास नहीं होगा, वायर स्टोर स्टॉक में नहीं आएगा।',
                'impact_label' => ind_num($qc['pending_rm_qc_kg'], 0) . ' Kg होल्ड | ₹' . ind_num($qc['pending_rm_qc_val'], 0),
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
                'badge'        => 'तुरंत एक्शन',
                'icon'         => '🔧',
                'title'        => ind_num($mc['open_breakdowns']) . ' मशीन ब्रेकडाउन ओपन है',
                'detail'       => 'बंद मशीनें: ' . implode(', ', $bd_names) . '। हर घंटे के ब्रेकडाउन से स्ट्रैंडिंग/क्लोज़िंग आउटपुट और डिलीवरी दोनों में देरी होती है।',
                'impact_label' => ind_num($mc['month_bd_hrs'], 1) . ' Hrs डाउनटाइम | ₹' . ind_num($mc['month_bd_cost'], 0),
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
                'badge'        => 'तुरंत एक्शन',
                'icon'         => '🚨',
                'title'        => ind_num($ord['overdue_lines']) . ' कस्टमर ऑर्डर ओवरड्यू है',
                'detail'       => ($ov['customer'] ?? 'Customer') . ' का ' . ($ov['product'] ?? 'Wire Rope/Strand') . ' ड्यू डेट (' . ($ov['due_date'] ?? '') . ') से लेट चल रहा है। डिस्पैच या प्रायोरिटी प्रोडक्शन तुरंत शेड्यूल करें।',
                'impact_label' => ind_num($ord['overdue_kg'], 0) . ' Kg | ₹' . ind_num($ord['overdue_val'], 0) . ' जोखिम पर',
                'route'        => 'Dispatch/schedule_list',
                'btn_text'     => 'Open Orders →',
            );
        }

        // Profit Trigger A: Unbilled Ready FG Stock = Instant Cash (-> Dispatch/add_dispatch)
        if ($ord['ready_to_bill_kg'] > 0) {
            $rb0 = $ord['ready_to_bill_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 89,
                'priority'     => ($ord['ready_to_bill_val'] >= 50000 ? 'critical' : 'high'),
                'badge'        => 'तुरंत कैश / बिलिंग',
                'icon'         => '💵',
                'title'        => 'तैयार FG स्टॉक बिलिंग के लिए रेडी — तुरंत कैश बनाएँ (' . ind_num($ord['ready_to_bill_kg'], 0) . ' Kg)',
                'detail'       => ($rb0['customer'] ?? 'कस्टमर') . ' (' . ($rb0['product'] ?? 'Wire Rope/Strand') . ') सहित ' . ind_num($ord['ready_to_bill_lines']) . ' ओपन कस्टमर ऑर्डर का तैयार FG माल फ्लोर पर रखा है। आज ही टैक्स इनवॉइस काटकर डिस्पैच करें और तुरंत कैश रोटेट करें।',
                'impact_label' => ind_num($ord['ready_to_bill_kg'], 0) . ' Kg रेडी | ₹' . ind_num($ord['ready_to_bill_val'], 0) . ' तुरंत बिलिंग',
                'route'        => 'Dispatch/add_dispatch',
                'btn_text'     => 'Bill & Dispatch →',
            );
        }

        // Profit Trigger B: Below-Cost / Thin-Margin Open Orders (-> Sales/costing?tab=profit)
        if ($ord['below_cost_lines'] > 0 || $ord['thin_margin_lines'] > 0) {
            $mr0 = $ord['margin_risk_list'][0] ?? array();
            $is_loss_ord = ($ord['below_cost_lines'] > 0);
            $mr_sample_txt = !empty($mr0)
                ? (($mr0['customer'] ?? 'कस्टमर') . ' का ' . ($mr0['product'] ?? 'FG') . ' रेट ₹' . ind_num($mr0['rate'] ?? 0, 2) . '/Kg बनाम फ्लोर लागत ₹' . ind_num($mr0['cost_kg'] ?? 0, 2) . '/Kg (' . ($mr0['margin_pct'] ?? 0) . '%)। ')
                : '';
            $actions[] = array(
                'rank'         => ($is_loss_ord ? 88 : 77),
                'priority'     => ($is_loss_ord ? 'critical' : 'high'),
                'badge'        => ($is_loss_ord ? 'घाटे का अलर्ट' : 'पतला मार्जिन'),
                'icon'         => '🛡️',
                'title'        => ($is_loss_ord
                    ? (ind_num($ord['below_cost_lines']) . ' ओपन ऑर्डर फ्लोर लागत (Mfg Cost) से कम रेट पर हैं!')
                    : (ind_num($ord['thin_margin_lines']) . ' ओपन ऑर्डर में 10% से कम पतला मार्जिन है')),
                'detail'       => $mr_sample_txt . 'अगली बुकिंग/डिस्पैच से पहले Costing & Margin Guard में लाइव RM वायर + स्क्रैप लागत चेक करें और रेट रिवाइज़ करें।',
                'impact_label' => ($is_loss_ord
                    ? ('~₹' . ind_num($ord['below_cost_loss_rs'], 0) . ' घाटा जोखिम | ' . ind_num($ord['below_cost_lines'] + $ord['thin_margin_lines']) . ' ऑर्डर')
                    : (ind_num($ord['thin_margin_lines']) . ' लो-मार्जिन ऑर्डर (<10%)')),
                'route'        => 'Sales/costing?tab=profit',
                'btn_text'     => 'Margin Guard →',
            );
        }

        // Profit Trigger C: High-Scrap Culprit Machine ₹ Loss (-> Insights/scrap_pareto)
        if (!empty($qc['culprit_machine']) && ($qc['culprit_machine']['scrap_pct'] >= 2.5 || $qc['culprit_machine']['loss_rs'] >= 1000)) {
            $cm = $qc['culprit_machine'];
            $actions[] = array(
                'rank'         => ($cm['scrap_pct'] >= 5.0 ? 86 : 79),
                'priority'     => ($cm['scrap_pct'] >= 5.0 ? 'critical' : 'high'),
                'badge'        => 'स्क्रैप मशीन लॉस',
                'icon'         => '⚠️',
                'title'        => 'हाई-स्क्रैप मशीन: ' . $cm['mc_name'] . ' (' . ind_num($cm['scrap_pct'], 1) . '% स्क्रैप • ~₹' . ind_num($cm['loss_rs'], 0) . ' लॉस)',
                'detail'       => 'पिछले 30 दिनों में सबसे ज़्यादा वायर नुकसान ' . $cm['mc_name'] . ' पर हुआ है (' . ind_num($cm['scrap_kg'], 1) . ' Kg स्क्रैप बनाम ' . ind_num($cm['good_kg'], 0) . ' Kg आउटपुट)। इस मशीन की बॉबिन टेंशन, गाइड डाई और वायर ब्रेकेज तुरंत चेक करवाएँ।',
                'impact_label' => ind_num($cm['scrap_kg'], 1) . ' Kg स्क्रैप | ~₹' . ind_num($cm['loss_rs'], 0) . ' नुकसान',
                'route'        => 'Insights/scrap_pareto',
                'btn_text'     => 'Check Machine Scrap →',
            );
        }

        // Trigger 4: Pending PO Approvals (Stage 1 / 2 -> Direct Stage 4)
        if ($rm['pending_po_cnt'] > 0) {
            $pp = $rm['pending_po_list'][0] ?? array();
            $actions[] = array(
                'rank'         => 84,
                'priority'     => 'high',
                'badge'        => 'आज करें',
                'icon'         => '🛒',
                'title'        => ind_num($rm['pending_po_cnt']) . ' PO अप्रूवल पेंडिंग है',
                'detail'       => 'PO #' . ($pp['po_no'] ?? '') . ' (' . ($pp['supplier'] ?? 'Supplier') . ') अप्रूवल के लिए पेंडिंग है। GM Stage 2 अप्रूव होते ही सीधा फाइनल अप्रूव्ड (Stage 4) हो जाएगा।',
                'impact_label' => '₹' . ind_num($rm['pending_po_val'], 0) . ' वैल्यू प्रतीक्षारत',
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
                'badge'        => 'आज करें',
                'icon'         => '📋',
                'title'        => ind_num($ord['unplanned_lines']) . ' पेंडिंग ऑर्डर का प्रोडक्शन प्लान कम है',
                'detail'       => ($up['customer'] ?? 'Customer') . ' के लिए ' . ($up['product'] ?? 'Strand/Rope') . ' में FG स्टॉक + एक्टिव प्लान डिमांड से कम है। नया प्रोडक्शन प्लान बनाकर मशीन असाइन करें।',
                'impact_label' => ind_num($ord['unplanned_kg'], 0) . ' Kg कम | ₹' . ind_num($ord['unplanned_val'], 0),
                'route'        => 'Production/plan',
                'btn_text'     => 'Create Plan →',
            );
        }

        // Trigger 6: High Scrap Entries / Scrap Loss
        if ($qc['scrap_pct'] >= 3.0 || $prod['high_scrap_runs'] > 0 || $qc['effective_scrap_kg'] >= 20) {
            $actions[] = array(
                'rank'         => 78,
                'priority'     => ($qc['scrap_pct'] >= 5.0 ? 'critical' : 'high'),
                'badge'        => ($qc['scrap_pct'] >= 5.0 ? 'तुरंत एक्शन' : 'आज करें'),
                'icon'         => '💸',
                'title'        => 'स्क्रैप लीकेज अलर्ट (' . ind_num($qc['scrap_pct'], 1) . '% स्क्रैप रेट)',
                'detail'       => 'इस महीने ' . ind_num($qc['effective_scrap_kg'], 1) . ' Kg वायर स्क्रैप दर्ज हुआ है (' . ind_num($prod['high_scrap_runs']) . ' हाई-स्क्रैप रन >=5%)। वायर ब्रेकेज, बॉबिन टेंशन और डाई/गाइड की जाँच करवाएँ।',
                'impact_label' => ind_num($qc['effective_scrap_kg'], 1) . ' Kg | ~₹' . ind_num($qc['effective_scrap_val'], 0) . ' लॉस',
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
                'badge'        => 'आज करें',
                'icon'         => '📉',
                'title'        => ind_num($rm['low_stock_cnt']) . ' RM वायर साइज़ रीऑर्डर लेवल से नीचे हैं',
                'detail'       => 'उदाहरण: ' . implode(', ', $top_low) . '। जो साइज़ मौजूदा ऑर्डर के BOM में लग रहे हैं, उनका सप्लायर PO समय से डाल दें।',
                'impact_label' => ind_num($rm['low_stock_deficit'], 0) . ' Kg कमी | ~₹' . ind_num($rm['low_stock_est_val'], 0),
                'route'        => 'Store/raw_material_stock',
                'btn_text'     => 'Check RM Stock →',
            );
        }

        // Trigger 8: Low Efficiency / Active Production Monitoring
        if ($prod['month_entries'] > 0 && $prod['avg_eff'] > 0 && $prod['avg_eff'] < 70) {
            $actions[] = array(
                'rank'         => 66,
                'priority'     => 'medium',
                'badge'        => 'ध्यान दें',
                'icon'         => '⚙️',
                'title'        => 'मशीन एफिशिएंसी कम है (' . ind_num($prod['avg_eff'], 1) . '% औसत)',
                'detail'       => 'टारगेट एफिशिएंसी 75–85% होनी चाहिए। शिफ्ट-वाइज़ स्पीड, बॉबिन लोडिंग टाइम और ऑपरेटर लॉग चेक करें ताकि प्रति Kg कन्वर्ज़न कॉस्ट कम हो।',
                'impact_label' => ind_num($prod['month_kg'], 0) . ' Kg आउटपुट | ' . ind_num($prod['active_plans']) . ' एक्टिव प्लान',
                'route'        => 'Production/list4',
                'btn_text'     => 'Check M/C Eff →',
            );
        }

        // Trigger 9: Today's Missing Production / Energy Meter Entry
        if ($prod['today_entries'] === 0 || !$mc['energy_today_logged']) {
            $missing_parts = array();
            if ($prod['today_entries'] === 0) $missing_parts[] = 'आज की प्रोडक्शन एंट्री';
            if (!$mc['energy_today_logged'])  $missing_parts[] = 'सुबह की एनर्जी मीटर रीडिंग';
            $actions[] = array(
                'rank'         => 60,
                'priority'     => 'medium',
                'badge'        => 'दैनिक नियम',
                'icon'         => '📝',
                'title'        => 'आज की डेली एंट्री पेंडिंग: ' . implode(' और ', $missing_parts),
                'detail'       => 'रोज़ की एंट्री समय पर होने से आपका प्रॉफिट, बिजली खर्च/Kg और स्टॉक बैलेंस 100% सटीक रहता है।',
                'impact_label' => count($missing_parts) . ' डेली लॉग बाकी',
                'route'        => ($prod['today_entries'] === 0 ? 'Production/rope_pro_add' : 'Maintenance/add_meter_reading'),
                'btn_text'     => ($prod['today_entries'] === 0 ? 'Add Production →' : 'Log Meter →'),
            );
        }

        // Trigger 10: Customer Complaints / Sales Returns / Overdue RGP
        if ($qc['open_capa'] > 0 || $qc['open_returns_cnt'] > 0 || $mc['overdue_rgp'] > 0) {
            $parts = array();
            if ($qc['open_capa'] > 0)        $parts[] = $qc['open_capa'] . ' ओपन CAPA';
            if ($qc['open_returns_cnt'] > 0) $parts[] = $qc['open_returns_cnt'] . ' सेल्स रिटर्न (₹' . ind_num($qc['open_returns_val'], 0) . ')';
            if ($mc['overdue_rgp'] > 0)      $parts[] = $mc['overdue_rgp'] . ' ओवरड्यू RGP (₹' . ind_num($mc['overdue_rgp_val'], 0) . ')';
            $actions[] = array(
                'rank'         => 68,
                'priority'     => 'high',
                'badge'        => 'ध्यान दें',
                'icon'         => '🛡️',
                'title'        => 'कस्टमर रिस्क / गेट रिटर्न फॉलो-अप',
                'detail'       => implode(' • ', $parts) . '। इन्हें समय पर क्लोज़ करने से कस्टमर का भरोसा और बाहर गया माल दोनों सुरक्षित रहते हैं।',
                'impact_label' => '₹' . ind_num($qc['open_returns_val'] + $mc['overdue_rgp_val'], 0) . ' एक्सपोज़र',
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
                'goal'     => '10 मिनट में देखें कि कौन-सी मशीन चल रही है, कौन-सा अर्जेंट ऑर्डर है, और कोई डेटा/स्टॉक गैप तो नहीं है।',
                'steps'    => array(
                    array(
                        'id'    => 'm1',
                        'title' => 'मास्टर फैक्ट्री डैशबोर्ड पर कल का आउटपुट और डिस्पैच देखें',
                        'hint'  => 'मासिक आउटपुट: ' . ind_num($prod['month_kg'], 0) . ' Kg | सेल्स: ₹' . ind_num($ord['month_disp_amt'], 0),
                        'route' => 'Welcome/factory_dashboard',
                        'label' => 'Factory Dashboard',
                    ),
                    array(
                        'id'    => 'm2',
                        'title' => 'डेटा हेल्थ चेक करें — कोई मिसिंग एंट्री या ज़ीरो रेट तो नहीं है',
                        'hint'  => 'मिसिंग लॉग, QC गैप और रेट मिसमैच 1 क्लिक में पकड़ें',
                        'route' => 'Datahealth/index',
                        'label' => 'Data Health',
                    ),
                    array(
                        'id'    => 'm3',
                        'title' => 'सुबह की गेट एनर्जी मीटर रीडिंग और ओपन ब्रेकडाउन चेक करें',
                        'hint'  => 'आज का मीटर: ' . ($mc['energy_today_logged'] ? 'दर्ज' : 'पेंडिंग') . ' | ब्रेकडाउन: ' . ind_num($mc['open_breakdowns']),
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
                'goal'     => 'दोपहर में कन्फर्म करें कि बॉबिन/स्ट्रैंड समय पर चल रहे हैं और कोई RM QC या PO अप्रूवल रुका नहीं है।',
                'steps'    => array(
                    array(
                        'id'    => 'a1',
                        'title' => 'रनिंग प्रोडक्शन प्लान और मशीन लोडिंग वेरिफाई करें',
                        'hint'  => ind_num($prod['active_plans']) . ' एक्टिव प्लान | ' . ind_num($ord['pending_kg'], 0) . ' Kg पेंडिंग ऑर्डर',
                        'route' => 'Production/plan',
                        'label' => 'Production Plan',
                    ),
                    array(
                        'id'    => 'a2',
                        'title' => 'इनकमिंग RM वायर QC और FG स्पूल QC के पेंडिंग आइटम क्लियर करें',
                        'hint'  => 'पेंडिंग RM QC: ' . ind_num($qc['pending_rm_qc_inv']) . ' इनवॉइस | FG यील्ड: ' . ind_num($qc['fg_yield_pct'], 1) . '%',
                        'route' => 'Qc/rm_qc_add',
                        'label' => 'Incoming RM QC',
                    ),
                    array(
                        'id'    => 'a3',
                        'title' => 'एंड-टू-एंड ट्रेसेबिलिटी से अर्जेंट ऑर्डर की Heat-to-Spool चेन देखें',
                        'hint'  => 'ऑर्डर -> प्लान -> RM Heat No -> स्पूल QC -> डिस्पैच एक ही स्क्रीन पर',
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
                'goal'     => 'शाम को कन्फर्म करें कि गाड़ी डिस्पैच हो गई, स्क्रैप का वज़न हो गया, और दिन का खर्च-कमाई दर्ज हो गया।',
                'steps'    => array(
                    array(
                        'id'    => 'e1',
                        'title' => 'रेडी FG स्पूल का डिस्पैच इनवॉइस और LR/E-Way Bill वेरिफाई करें',
                        'hint'  => 'आज के डिस्पैच: ' . ind_num($ord['today_disp_cnt']) . ' | FG रेडी: ' . ind_num($ord['fg_stock_kg'], 0) . ' Kg',
                        'route' => 'Dispatch/add_dispatch',
                        'label' => 'Dispatch Invoice',
                    ),
                    array(
                        'id'    => 'e2',
                        'title' => 'शिफ्ट स्क्रैप वज़न और कारण रिव्यू करें (टारगेट < 2.5%)',
                        'hint'  => 'मासिक स्क्रैप: ' . ind_num($qc['effective_scrap_kg'], 1) . ' Kg (' . ind_num($qc['scrap_pct'], 1) . '%)',
                        'route' => 'Insights/scrap_pareto',
                        'label' => 'Scrap Pareto',
                    ),
                    array(
                        'id'    => 'e3',
                        'title' => 'दैनिक खर्च / कमाई और कैशफ्लो क्लोज़ करें',
                        'hint'  => 'मासिक सेल्स: ₹' . ind_num($fin['month_sales'], 0) . ' | खर्च: ₹' . ind_num($fin['cashbook_out'], 0),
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
     * Accepts precomputed `$cmd_data` so `get_owner_command_data()` runs only ONCE.
     */
    public function build_live_ai_snapshot($company_id = 0, $cmd_data = null)
    {
        $d = (is_array($cmd_data) && isset($cmd_data['raw'])) ? $cmd_data : $this->get_owner_command_data($company_id);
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
                'pending_lines'       => $r['orders']['pending_lines'],
                'pending_kg'          => round($r['orders']['pending_kg'], 1),
                'pending_value_rs'    => round($r['orders']['pending_val'], 0),
                'overdue_lines'       => $r['orders']['overdue_lines'],
                'unplanned_kg'        => round($r['orders']['unplanned_kg'], 1),
                'fg_ready_kg'         => round($r['orders']['fg_stock_kg'], 1),
                'ready_to_bill_kg'    => round($r['orders']['ready_to_bill_kg'] ?? 0, 1),
                'ready_to_bill_rs'    => round($r['orders']['ready_to_bill_val'] ?? 0, 0),
                'ready_to_bill_orders'=> $r['orders']['ready_to_bill_list'] ?? array(),
                'below_cost_orders'   => $r['orders']['below_cost_lines'] ?? 0,
                'thin_margin_orders'  => $r['orders']['thin_margin_lines'] ?? 0,
                'margin_risk_sample'  => $r['orders']['margin_risk_list'] ?? array(),
                'month_sales_rs'      => round($r['orders']['month_disp_amt'], 0),
                'month_disp_kg'       => round($r['orders']['month_disp_kg'], 1),
                'top_pending_orders'  => $r['orders']['top_pending'],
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
                'top_culprit_machine'=> $r['quality']['culprit_machine'] ?? null,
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
                'label'  => '📋 आज का पूरा ओनर एक्शन प्लान',
                'prompt' => 'मुझे आज के लिए स्टेप-बाय-स्टेप ओनर एक्शन प्लान दें (सुबह, दोपहर, शाम) — सबसे अर्जेंट काम, सटीक Kg/₹ इम्पैक्ट और किस डिपार्टमेंट को क्या निर्देश देना है, सरल देवनागरी हिंदी में बताएँ।',
            ),
            'machine_plan' => array(
                'label'  => '⚙️ कौन-सी मशीन पर क्या चलाऊँ?',
                'prompt' => 'पेंडिंग कस्टमर ऑर्डर, एक्टिव प्रोडक्शन प्लान और मशीन लिस्ट/एफिशिएंसी देखकर बताएँ कि आज कौन-सी मशीन (Bobbin Winding, Tubular Strander, Rope Closer) पर क्या चलाना चाहिए और OEE एफिशिएंसी कैसे सुधारें।',
            ),
            'rm_purchase' => array(
                'label'  => '🛒 कौन-सा RM तुरंत मँगवाना है?',
                'prompt' => 'स्टोर RM वायर स्टॉक, WIP वायर, पेंडिंग ऑर्डर और ओपन/पेंडिंग PO देखकर बताएँ कि कौन-सा SS (G304) या GI (38B/51A/52B/62A/62B) वायर साइज़ तुरंत मँगवाना है, कितना Kg मँगवाना है और किस PO को अप्रूव करना है।',
            ),
            'money_scrap_leak' => array(
                'label'  => '💸 कहाँ पैसा / स्क्रैप लॉस हो रहा है?',
                'prompt' => 'स्क्रैप डेटा, कम मशीन एफिशिएंसी, डाउनटाइम, एनर्जी कॉस्ट, रिसीवेबल्स/पेएबल्स और कैशफ्लो देखकर बताएँ कि फैक्ट्री में पैसा और वायर कहाँ लीक हो रहा है और इसे तुरंत कैसे रोकें।',
            ),
            'quality_risk' => array(
                'label'  => '🧪 क्वालिटी और कस्टमर रिस्क चेक',
                'prompt' => 'पेंडिंग इनकमिंग RM QC, FG स्पूल QC पास/फेल/डेविएशन, ओपन CAPA कम्प्लेंट्स, सेल्स रिटर्न और ओवरड्यू कस्टमर ऑर्डर देखकर बताएँ कि सबसे बड़ा क्वालिटी या कस्टमर रिस्क क्या है और क्या एक्शन लें।',
            ),
            'profit_boost' => array(
                'label'  => '📈 इस महीने प्रॉफिट कैसे बढ़ाएँ?',
                'prompt' => 'इस महीने की सेल्स, परचेज़, स्क्रैप %, OEE एफिशिएंसी, पेंडिंग ऑर्डर और कैशफ्लो देखकर एक फर्स्ट-टाइम Wire Rope & Strand फैक्ट्री ओनर को 5 व्यावहारिक तरीके बताएँ जिनसे इस महीने नेट प्रॉफिट बढ़े।',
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
            $question_title = '💬 ओनर का सवाल';
            $user_question  = $q_custom;
            $pkey           = 'custom';
        } else {
            return array('ok' => false, 'error' => 'कृपया कोई बटन दबाएँ या अपना सवाल लिखें।');
        }

        $cmd_data = $this->get_owner_command_data($cid);
        $snapshot = $this->build_live_ai_snapshot($cid, $cmd_data);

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
                'mode_badge'    => '⚡ लाइव-डेटा स्मार्ट ब्रीफ (API Key सेट नहीं)',
                'question'      => $question_title,
                'provider'      => 'offline',
                'model'         => 'rule-engine',
                'markdown'      => $fb,
                'fallback_note' => 'AI API Key अभी सेट नहीं है, इसलिए लाइव ERP डेटा से तुरंत स्मार्ट सारांश बना दिया गया है। पूरी AI सलाह के लिए AI Hub में Gemini/OpenAI/Claude Key सेव करें।',
            );
        }

        // System prompt explicitly asks for JSON object so Gemini (application/json) & OpenAI (json_object) succeed cleanly!
        $sys_prompt = "You are the dedicated AI Co-Pilot & Chief Operating Advisor for a FIRST-TIME FACTORY OWNER running a Wire Rope & Strand Manufacturing Factory (" . $snapshot['company'] . ").\n"
            . "Domain context: Purchased RM is fine wire 0.30-0.60 mm (SS G304 HSN 7223, GI grades 38B/51A/52B/62A/62B HSN 7217). Production stages: Bobbin Winding -> Stranding (1x7/1x19/3x9) -> Rope Closing (7x7) -> Rewinding/Spooling -> QC (Dia, Lay Length, Breaking Load/UTS) -> FG Dispatch.\n"
            . "Tone & Language: Respond ONLY in clean, natural, encouraging Hindi written in Devanagari script (देवनागरी हिंदी). NEVER write Romanized Hindi/Hinglish. Keep standard English ERP/technical words, units, and codes intact where natural (PO, RM, FG, WIP, QC, BOM, OEE, TC, PDIR, Kg, Mtr, ₹, AI, ERP, Shift A/B, HSN, GST, RPM, kWh, SS G304, GI 38B/51A/52B/62A/62B). Avoid unnecessary jargon; clearly explain WHY each action matters to profit, cashflow, or customer trust.\n"
            . "Use ONLY numbers from the provided Live Factory JSON Snapshot — NEVER invent fake orders, machines, or rupees. Use Indian number formatting (e.g. ₹1,10,000 or 1,250 Kg).\n"
            . "IMPORTANT OUTPUT FORMAT: Return ONLY a valid JSON object with this exact structure (no code fences around JSON):\n"
            . "{\"title\":\"Short Devanagari Hindi headline\",\"markdown\":\"Clean Markdown response in Devanagari Hindi with ### headings, bullet points, **bold** numbers/names, and a numbered 'अगले 3 कदम' checklist at the end.\"}";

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
            'mode_badge'    => '⚡ तुरंत लाइव-डेटा फ़ॉलबैक (AI ऑफलाइन)',
            'question'      => $question_title,
            'provider'      => $provider,
            'model'         => $model,
            'markdown'      => $fb,
            'fallback_note' => 'लाइव AI प्रोवाइडर से कनेक्ट नहीं हो पाया (' . $err_msg . '), इसलिए आपके लाइव ERP डेटाबेस से तुरंत डिसिज़न ब्रीफ तैयार कर दिया गया है।',
        );
    }

    /**
     * Deterministic live-data Devanagari Hindi brief generator used when LLM key is absent or offline.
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
                $lines[] = "### ⚙️ आज का मशीन और प्रोडक्शन लोडिंग गाइड ({$comp})";
                $lines[] = "- **एक्टिव प्रोडक्शन प्लान:** **" . ind_num($prod['active_plans']) . "** (कुल टारगेट: **" . ind_num($prod['plan_target_kg'], 0) . " Kg**, प्रोडक्शन पूर्ण: **" . ind_num($prod['plan_prod_kg'], 0) . " Kg** — **" . ind_num($prod['plan_pct'], 1) . "%** पूरा)।";
                $lines[] = "- **पेंडिंग कस्टमर डिमांड:** **" . ind_num($ord['pending_kg'], 0) . " Kg** (वैल्यू: **₹" . ind_num($ord['pending_val'], 0) . "**) बनाम FG रेडी स्टॉक: **" . ind_num($ord['fg_stock_kg'], 0) . " Kg**।";
                $lines[] = "- **एक्टिव मशीनें:** कुल **" . ind_num($mc['total_machines']) . "**, पिछले 7 दिनों में चलीं: **" . ind_num($prod['machines_active_7d']) . "**, ओपन ब्रेकडाउन: **" . ind_num($mc['open_breakdowns']) . "**।";
                if (!empty($prod['plans_sample'])) {
                    $lines[] = "\n### 📌 पहले चलाने वाले प्रायोरिटी प्लान";
                    foreach (array_slice($prod['plans_sample'], 0, 5) as $pl) {
                        $lines[] = "- **{$pl['plan_code']}** — {$pl['spec']} (" . ($pl['customer'] ?: 'स्टॉक') . "): शेष **" . ind_num($pl['rem_kg'], 0) . " Kg** | स्टेटस: {$pl['status']} | ड्यू डेट: " . ($pl['due_date'] ?: 'TBD');
                    }
                }
                $lines[] = "\n### ✅ अगले 3 कदम";
                $lines[] = "1. औसत एफिशिएंसी अभी **" . ind_num($prod['avg_eff'], 1) . "%** है — Tubular Strander और Rope Closer पर बॉबिन चेंजओवर टाइम कम करें (टारगेट 75%+)।";
                $lines[] = "2. पहले **ओवरड्यू / नज़दीकी ड्यू डेट** वाले कस्टमर ऑर्डर के लिए Stranding → Closing सीक्वेंस लॉक करें।";
                $lines[] = "3. हर शिफ्ट के अंत में **Production Entry** में सटीक Kg, Mtr और स्क्रैप दर्ज करवाएँ।";
                break;

            case 'rm_purchase':
                $lines[] = "### 🛒 RM वायर परचेज़ और स्टोर स्टॉक एक्शन ब्रीफ";
                $lines[] = "- **स्टोर RM वायर स्टॉक:** **" . ind_num($rm['store_rm_kg'], 0) . " Kg** | **शॉप फ्लोर WIP वायर:** **" . ind_num($rm['wip_kg'], 0) . " Kg**।";
                $lines[] = "- **पेंडिंग PO अप्रूवल:** **" . ind_num($rm['pending_po_cnt']) . "** PO (**₹" . ind_num($rm['pending_po_val'], 0) . "**) | **ओपन अप्रूव्ड PO:** **" . ind_num($rm['open_po_cnt']) . "**।";
                $lines[] = "- **लो-स्टॉक RM साइज़ (<= रीऑर्डर):** **" . ind_num($rm['low_stock_cnt']) . " SKUs** (कुल कमी: **" . ind_num($rm['low_stock_deficit'], 0) . " Kg**)।";
                if (!empty($rm['in_stock_rm_list'])) {
                    $lines[] = "\n### 📦 अभी स्टोर में उपलब्ध RM वायर";
                    foreach (array_slice($rm['in_stock_rm_list'], 0, 5) as $st) {
                        $lines[] = "- **{$st['name']}**: **" . ind_num($st['store_kg'], 0) . " Kg** उपलब्ध (रीऑर्डर: " . ind_num($st['reorder'], 0) . " Kg)";
                    }
                }
                if (!empty($rm['low_stock_list'])) {
                    $lines[] = "\n### 🚨 रिव्यू के लिए प्रमुख लो-स्टॉक RM वायर";
                    foreach (array_slice($rm['low_stock_list'], 0, 6) as $ls) {
                        $lines[] = "- **{$ls['name']}**: मौजूदा **" . ind_num($ls['store_kg'], 0) . " Kg** बनाम रीऑर्डर **" . ind_num($ls['reorder'], 0) . " Kg** (कमी: " . ind_num($ls['deficit'], 0) . " Kg)";
                    }
                }
                $lines[] = "\n### ✅ अगले 3 कदम";
                $lines[] = "1. पहले **रनिंग ऑर्डर के BOM** में लगने वाले GI (38B/51A/52B/62A/62B) और SS (G304) वायर साइज़ का ही PO जारी करें — डेड स्टॉक न बढ़ाएँ।";
                $lines[] = "2. यदि कोई RM बिल **इनकमिंग RM QC होल्ड** (" . ind_num($qc['pending_rm_qc_inv']) . " इनवॉइस) में है, तो उसे आज पास करके स्टोर स्टॉक में लाएँ।";
                $lines[] = "3. पेंडिंग PO (" . ind_num($rm['pending_po_cnt']) . ") अप्रूव करें ताकि सप्लायर डिस्पैच में देरी न हो।";
                break;

            case 'money_scrap_leak':
                $lines[] = "### 💸 फैक्ट्री पैसा और स्क्रैप लीकेज चेक";
                $lines[] = "- **मासिक स्क्रैप लॉस:** **" . ind_num($qc['effective_scrap_kg'], 1) . " Kg** (आउटपुट का **" . ind_num($qc['scrap_pct'], 2) . "%**) — अनुमानित नेट लॉस **₹" . ind_num($qc['effective_scrap_val'], 0) . "**।";
                $lines[] = "- **मशीन एफिशिएंसी:** **" . ind_num($prod['avg_eff'], 1) . "%** | **डाउनटाइम:** **" . ind_num($prod['down_hrs'], 1) . " घंटे** | **हाई-स्क्रैप रन (>=5%):** **" . ind_num($prod['high_scrap_runs']) . "**।";
                $lines[] = "- **एनर्जी कॉस्ट (मासिक):** **₹" . ind_num($mc['month_energy_cost'], 0) . "** (**" . ind_num($mc['month_kwh'], 0) . " kWh**" . ($mc['kwh_per_kg'] > 0 ? ", **{$mc['kwh_per_kg']} kWh/Kg**" : "") . ")।";
                $lines[] = "- **सेल्स बनाम परचेज़:** सेल्स **₹" . ind_num($fin['month_sales'], 0) . "** बनाम परचेज़ **₹" . ind_num($fin['month_purchase'], 0) . "** | रिसीवेबल्स: **₹" . ind_num($fin['receivables'], 0) . "** | पेएबल्स: **₹" . ind_num($fin['payables'], 0) . "**।";
                if (!empty($qc['scrap_by_cat'])) {
                    $lines[] = "\n### 🔍 प्रमुख स्क्रैप कैटेगरी";
                    foreach ($qc['scrap_by_cat'] as $sc) {
                        $lines[] = "- **{$sc['cat']}**: **" . ind_num($sc['kg'], 1) . " Kg** (अनुमानित स्क्रैप वैल्यू: ₹" . ind_num($sc['val'], 0) . ")";
                    }
                }
                $lines[] = "\n### ✅ अगले 3 कदम";
                $lines[] = "1. Wire Rope/Strand में आदर्श स्क्रैप **< 2.5%** होना चाहिए। हर **वायर ब्रेकेज** पर RM कॉइल टेंशन और सप्लायर TC की जाँच करें।";
                $lines[] = "2. रोज़ **गेट एनर्जी मीटर** लॉग करें ताकि आइडल मशीन की बिजली बर्बादी और कम Power Factor पेनल्टी से बच सकें।";
                $lines[] = "3. स्क्रैप यार्ड में जमा वायर की नियमित **स्क्रैप रिकवरी सेल** करके कैश वापस लाएँ।";
                break;

            case 'quality_risk':
                $lines[] = "### 🧪 क्वालिटी और कस्टमर रिस्क ऑडिट";
                $lines[] = "- **इनकमिंग RM QC होल्ड:** **" . ind_num($qc['pending_rm_qc_inv']) . " इनवॉइस** (**" . ind_num($qc['pending_rm_qc_kg'], 0) . " Kg** जाँच के लिए प्रतीक्षारत)।";
                $lines[] = "- **FG स्पूल QC (30 दिन):** **" . ind_num($qc['fg_coils_pass']) . "/" . ind_num($qc['fg_coils_total']) . "** स्पूल पास (**" . ind_num($qc['fg_yield_pct'], 1) . "%** फर्स्ट-पास यील्ड), डेविएशन: **" . ind_num($qc['fg_coils_dev']) . "**, फेल: **" . ind_num($qc['fg_coils_fail']) . "**।";
                $lines[] = "- **कस्टमर रिस्क:** ओवरड्यू ऑर्डर लाइन: **" . ind_num($ord['overdue_lines']) . "** | ओपन CAPA कम्प्लेंट्स: **" . ind_num($qc['open_capa']) . "** | ओपन सेल्स रिटर्न: **" . ind_num($qc['open_returns_cnt']) . "**।";
                $lines[] = "\n### ✅ अगले 3 कदम";
                $lines[] = "1. बिना **RM QC पास** और **Mill TC वेरिफाई** किए कोई भी वायर कॉइल स्ट्रैंडिंग मशीन पर लोड न होने दें।";
                $lines[] = "2. डिस्पैच से पहले हर स्पूल पर **Dia, Lay Length, Breaking Load/UTS** टेस्ट रिपोर्ट और QC स्टिकर कन्फर्म करें।";
                $lines[] = "3. ट्रेसेबिलिटी स्क्रीन से कस्टमर डिस्पैच की **Heat No -> Spool No -> TC** लिंक वेरिफाई कर लें।";
                break;

            case 'profit_boost':
                $lines[] = "### 📈 इस महीने प्रॉफिट बढ़ाने के 5 व्यावहारिक तरीके";
                if (($ord['ready_to_bill_kg'] ?? 0) > 0) {
                    $lines[] = "1. **तैयार FG स्टॉक से तुरंत कैश बनाएँ:** अभी फ्लोर पर **" . ind_num($ord['ready_to_bill_kg'], 0) . " Kg** तैयार माल ओपन ऑर्डर के लिए रेडी रखा है — आज ही बिल काटकर **₹" . ind_num($ord['ready_to_bill_val'], 0) . "** तुरंत बिलिंग करें।";
                } else {
                    $lines[] = "1. **पेंडिंग ऑर्डर कन्वर्ट करें:** अभी **₹" . ind_num($ord['pending_val'], 0) . "** (**" . ind_num($ord['pending_kg'], 0) . " Kg**) के कन्फर्म ऑर्डर पेंडिंग हैं — इन्हें सबसे तेज़ डिस्पैच करके कैश और मार्जिन बुक करें।";
                }
                if (!empty($qc['culprit_machine'])) {
                    $cm = $qc['culprit_machine'];
                    $lines[] = "2. **हाई-स्क्रैप मशीन (" . $cm['mc_name'] . ") का नुकसान रोकें:** इस मशीन पर **" . ind_num($cm['scrap_pct'], 1) . "% स्क्रैप** (**" . ind_num($cm['scrap_kg'], 1) . " Kg**, ~**₹" . ind_num($cm['loss_rs'], 0) . "** लॉस) हो रहा है। टेंशन और गाइड डाई सुधारकर स्क्रैप 2% से नीचे लाएँ।";
                } else {
                    $lines[] = "2. **स्क्रैप 2% से नीचे लाएँ:** अभी स्क्रैप **" . ind_num($qc['scrap_pct'], 1) . "%** (लगभग **₹" . ind_num($qc['effective_scrap_val'], 0) . "** लॉस) है। हर 1% स्क्रैप कम होने पर सीधा नेट प्रॉफिट बढ़ता है।";
                }
                if (($ord['below_cost_lines'] ?? 0) > 0 || ($ord['thin_margin_lines'] ?? 0) > 0) {
                    $lines[] = "3. **कम मार्जिन / घाटे वाले ऑर्डर सुधारें:** **" . ind_num(($ord['below_cost_lines'] ?? 0) + ($ord['thin_margin_lines'] ?? 0)) . " ओपन ऑर्डर** में रेट कम या मार्जिन <10% है। नई कोटेशन और ऑर्डर में Live Margin Guard के बिना रेट फाइनल न करें।";
                } else {
                    $lines[] = "3. **मशीन OEE 75%+ ले जाएँ:** मौजूदा औसत एफिशिएंसी **" . ind_num($prod['avg_eff'], 1) . "%** है। फिक्स्ड बिजली और सैलरी वही रहती है, अतिरिक्त आउटपुट सीधा प्रॉफिट देता है।";
                }
                $lines[] = "4. **RM वायर लैंडेड कॉस्ट ट्रैक करें:** SS G304 और GI वायर की परचेज़ रेट की तुलना करें और फ्रेट/अनलोडिंग जोड़कर सेलिंग मार्जिन सुरक्षित रखें।";
                $lines[] = "5. **दैनिक खर्च और रिसीवेबल्स नियंत्रण:** डेली कैशबुक में छोटे खर्च ट्रैक करें और **₹" . ind_num($fin['receivables'], 0) . "** रिसीवेबल्स पर साप्ताहिक पेमेंट फॉलो-अप करें।";
                break;

            default:
                $lines[] = "### 📋 आज का पूरा ओनर कमांड ब्रीफ — {$comp}";
                $lines[] = "**फैक्ट्री हेल्थ स्कोर:** **" . $d['health_score'] . "/100 ({$d['health_label']})** — " . $d['as_of'];
                if ($pkey === 'custom' && $user_question !== '') {
                    $lines[] = "\n> **आपका सवाल:** " . $user_question;
                }
                $lines[] = "\n### 🎯 लाइव फैक्ट्री स्नैपशॉट";
                $lines[] = "- **ऑर्डर और सेल्स:** पेंडिंग **" . ind_num($ord['pending_kg'], 0) . " Kg** (₹" . ind_num($ord['pending_val'], 0) . ") | मासिक सेल्स: **₹" . ind_num($ord['month_disp_amt'], 0) . "** | FG रेडी: **" . ind_num($ord['fg_stock_kg'], 0) . " Kg**।";
                $lines[] = "- **प्रोडक्शन:** मासिक आउटपुट **" . ind_num($prod['month_kg'], 0) . " Kg** | औसत एफिशिएंसी: **" . ind_num($prod['avg_eff'], 1) . "%** | एक्टिव प्लान: **" . ind_num($prod['active_plans']) . "**।";
                $lines[] = "- **RM और स्टोर:** स्टोर RM **" . ind_num($rm['store_rm_kg'], 0) . " Kg** + WIP **" . ind_num($rm['wip_kg'], 0) . " Kg** | पेंडिंग PO अप्रूवल: **" . ind_num($rm['pending_po_cnt']) . "**।";
                $lines[] = "- **क्वालिटी और मशीनें:** पेंडिंग RM QC: **" . ind_num($qc['pending_rm_qc_inv']) . " इनवॉइस** | स्क्रैप: **" . ind_num($qc['scrap_pct'], 1) . "%** | ओपन ब्रेकडाउन: **" . ind_num($mc['open_breakdowns']) . "**।";

                if (!empty($d['priority_actions'])) {
                    $lines[] = "\n### ⚡ आज सबसे पहले क्या करें (शीर्ष प्राथमिकताएँ)";
                    $idx = 1;
                    foreach (array_slice($d['priority_actions'], 0, 5) as $act) {
                        $lines[] = "{$idx}. **[{$act['badge']}] {$act['title']}** — {$act['impact_label']}";
                        $idx++;
                    }
                }
                $lines[] = "\n### ✅ सरल ओनर अनुशासन";
                $lines[] = "1. **सुबह:** डेटा हेल्थ और एनर्जी मीटर चेक करें।";
                $lines[] = "2. **दोपहर:** RM QC क्लियर करवाएँ और एक्टिव प्रोडक्शन प्लान की प्रगति देखें।";
                $lines[] = "3. **शाम:** रेडी स्पूल डिस्पैच + स्क्रैप वज़न + दैनिक खर्च-कमाई क्लोज़ करें।";
                break;
        }

        return implode("\n", $lines);
    }
}
