<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Lean Manufacturing Engine
 * Computes real-data Takt Time, Cycle Time, Lead Time & AI Line Balancing Suggestions
 * from production_entry (historical actuals), production_plan, machine_list & customer_schedule.
 */
class Leanmodel extends CI_Model
{
    public function get_lean_analysis($avail_hrs_day = 23.0, $buffer_days = 1.0)
    {
        $avail_hrs_day = max(1.0, min(24.0, floatval($avail_hrs_day)));
        $avail_min_day = $avail_hrs_day * 60.0;
        $buffer_days   = max(0.0, floatval($buffer_days));
        $today_ymd     = date('Y-m-d');

        // 1. Load production machines (Stranding / Closing)
        $machines = array();
        $mc_map   = array();
        if ($this->db->table_exists('machine_list')) {
            $machines = $this->db->query("
                SELECT mc_id, name, machine_code, type, process_stage, no_of_bobbins,
                       min_finish_size, max_finish_size, status
                FROM machine_list
                WHERE COALESCE(status,'Working') NOT IN ('Delete','Rejected','Scrap')
                  AND LOWER(COALESCE(process_stage,'')) NOT IN ('testing / qc','utility / auxiliary')
                  AND LOWER(COALESCE(type,'')) NOT IN ('testing / qc machine','utility / compressor')
                  AND LOWER(name) NOT LIKE '%compressor%'
                  AND LOWER(name) NOT LIKE '%ttm%'
                ORDER BY order_list ASC, mc_id ASC
            ")->result_array();
            foreach ($machines as $m) {
                $mc_map[intval($m['mc_id'])] = $m;
            }
        }

        // 2. Historical Machine & Spec Performance from production_entry (last 180 days)
        $mc_hist   = array(); // mc_id => stats
        $spec_hist = array(); // "size|const" => stats
        $hist_all_ct = array();
        if ($this->db->table_exists('production_entry')) {
            $since = date('Y-m-d', strtotime('-180 days'));
            $erows = $this->db->query("
                SELECT entry_id, entry_date, mc_id, size, construction, material_grade,
                       COALESCE(total_qty, 0) AS qty_kg,
                       COALESCE(qty_in_meter, 0) AS qty_mtr,
                       COALESCE(scrap_qty, 0) AS scrap_kg,
                       COALESCE(shift_hours, 11.5) AS shift_hrs,
                       COALESCE(down_time, 0) AS down_min,
                       COALESCE(eff_per, 0) AS eff_pct
                FROM production_entry
                WHERE entry_date >= ? AND COALESCE(total_qty, 0) > 0
                ORDER BY entry_date DESC
            ", array($since))->result_array();

            foreach ($erows as $e) {
                $mid = intval($e['mc_id']);
                $qty = floatval($e['qty_kg']);
                $scr = floatval($e['scrap_kg']);
                $sh  = floatval($e['shift_hrs']) > 0 ? floatval($e['shift_hrs']) : 11.5;
                $dm  = max(0.0, floatval($e['down_min']));
                $run_hr = max(0.5, $sh - ($dm / 60.0));
                $eff = floatval($e['eff_pct']);

                if ($mid > 0) {
                    if (!isset($mc_hist[$mid])) {
                        $mc_hist[$mid] = array(
                            'entries' => 0, 'kg' => 0.0, 'scrap' => 0.0,
                            'run_hrs' => 0.0, 'shift_hrs' => 0.0, 'down_hrs' => 0.0,
                            'eff_sum' => 0.0, 'eff_cnt' => 0, 'last_date' => $e['entry_date']
                        );
                    }
                    $mc_hist[$mid]['entries']++;
                    $mc_hist[$mid]['kg']        += $qty;
                    $mc_hist[$mid]['scrap']     += $scr;
                    $mc_hist[$mid]['run_hrs']   += $run_hr;
                    $mc_hist[$mid]['shift_hrs'] += $sh;
                    $mc_hist[$mid]['down_hrs']  += ($dm / 60.0);
                    if ($eff > 0) { $mc_hist[$mid]['eff_sum'] += $eff; $mc_hist[$mid]['eff_cnt']++; }
                }

                $sz_key = number_format(floatval($e['size']), 2, '.', '');
                $cn_key = strtolower(preg_replace('/\s+/', '', (string)$e['construction']));
                if ($sz_key !== '0.00') {
                    $sk = $sz_key . '|' . $cn_key;
                    if (!isset($spec_hist[$sk])) {
                        $spec_hist[$sk] = array('kg' => 0.0, 'run_hrs' => 0.0, 'entries' => 0);
                    }
                    $spec_hist[$sk]['kg']      += $qty;
                    $spec_hist[$sk]['run_hrs'] += $run_hr;
                    $spec_hist[$sk]['entries']++;
                }

                if ($qty > 0 && $run_hr > 0) {
                    $hist_all_ct[] = ($run_hr * 60.0) / $qty;
                }
            }
        }

        // Plant fallback average cycle time (min/Kg)
        $plant_avg_ct = !empty($hist_all_ct) ? (array_sum($hist_all_ct) / count($hist_all_ct)) : 3.2; // ~18.75 Kg/hr safe wire-rope default

        // Build machine stats & current load map
        $mc_stats = array();
        foreach ($mc_map as $mid => $m) {
            $h = isset($mc_hist[$mid]) ? $mc_hist[$mid] : null;
            $kg_hr    = ($h && $h['run_hrs'] > 0) ? round($h['kg'] / $h['run_hrs'], 2) : round(60.0 / $plant_avg_ct, 2);
            $ct_min   = ($kg_hr > 0) ? round(60.0 / $kg_hr, 2) : round($plant_avg_ct, 2);
            $avg_eff  = ($h && $h['eff_cnt'] > 0) ? round($h['eff_sum'] / $h['eff_cnt'], 1) : 0.0;
            $scr_pct  = ($h && ($h['kg'] + $h['scrap']) > 0) ? round(($h['scrap'] / ($h['kg'] + $h['scrap'])) * 100, 2) : 0.0;
            $down_pct = ($h && $h['shift_hrs'] > 0) ? round(($h['down_hrs'] / $h['shift_hrs']) * 100, 1) : 0.0;

            $mc_stats[$mid] = array(
                'mc_id'      => $mid,
                'name'       => $m['name'],
                'stage'      => $m['process_stage'] ?: $m['type'],
                'min_sz'     => floatval($m['min_finish_size'] ?? 0),
                'max_sz'     => floatval($m['max_finish_size'] ?? 99),
                'has_hist'   => !empty($h),
                'hist_kg'    => $h ? round($h['kg'], 1) : 0,
                'entries'    => $h ? $h['entries'] : 0,
                'kg_per_hr'  => $kg_hr,
                'ct_min_kg'  => $ct_min,
                'avg_eff'    => $avg_eff,
                'scrap_pct'  => $scr_pct,
                'down_pct'   => $down_pct,
                'load_kg'    => 0.0,
                'load_days'  => 0.0,
                'plan_cnt'   => 0,
                'load_pct'   => 0.0,
                'plans'      => array(),
            );
        }

        // 3. Plan-Wise Takt Time, Cycle Time & Lead Time (active production_plan)
        $plan_rows = array();
        $tt_sum = 0; $ct_sum = 0; $lt_sum = 0; $bottleneck_cnt = 0; $at_risk_plans = 0;
        if ($this->db->table_exists('production_plan')) {
            $active_plans = $this->db->query("
                SELECT plan_id, plan_code, order_ref, mc_id, mc_start_times,
                       size, construction, material_grade, spec_label,
                       target_qty, produced_qty, target_mtrs, produced_mtrs,
                       wt_mt, line_speed, target_speed, mc_speed, pitch,
                       shift_hours, plan_shift, due_date, priority, status
                FROM production_plan
                WHERE status NOT IN ('Completed', 'Cancelled')
                ORDER BY FIELD(priority, 'Urgent', 'High', 'Normal', 'Low'), due_date ASC, plan_id DESC
            ")->result_array();

            foreach ($active_plans as $pl) {
                $pid = intval($pl['plan_id']);
                $rem_kg = max(0.0, floatval($pl['target_qty']) - floatval($pl['produced_qty']));
                $due_dt = (!empty($pl['due_date']) && $pl['due_date'] !== '0000-00-00') ? $pl['due_date'] : '';
                $is_overdue = false;
                if ($due_dt !== '') {
                    $diff = (int)ceil((strtotime($due_dt) - strtotime($today_ymd)) / 86400);
                    if ($diff < 0) $is_overdue = true;
                    $days_left = max(1, $diff);
                } else {
                    $days_left = 7;
                }

                // Shift basis for this plan
                $sh_hrs = floatval($pl['shift_hours']) > 0 ? floatval($pl['shift_hours']) : 11.5;
                $sh_cnt = (strtolower(trim((string)$pl['plan_shift'])) === 'both') ? 2 : 1;
                $plan_avail_min = $sh_hrs * $sh_cnt * 60.0;

                // Assigned machines (from mc_id or mc_start_times JSON)
                $assigned_ids = array();
                if (!empty($pl['mc_id'])) {
                    foreach (array_filter(array_map('intval', explode(',', (string)$pl['mc_id']))) as $mid) {
                        if (isset($mc_stats[$mid])) $assigned_ids[] = $mid;
                    }
                }
                if (empty($assigned_ids) && !empty($pl['mc_start_times'])) {
                    $mst = json_decode((string)$pl['mc_start_times'], true);
                    if (is_array($mst)) {
                        foreach (array_keys($mst) as $mk) {
                            $mid = intval($mk);
                            if (isset($mc_stats[$mid])) $assigned_ids[] = $mid;
                        }
                    }
                }
                $assigned_names = array();
                foreach ($assigned_ids as $mid) $assigned_names[] = $mc_stats[$mid]['name'];
                $mc_cnt = max(1, count($assigned_ids));

                // Daily Demand & Takt Time (min / Kg)
                $daily_demand_kg = $rem_kg / $days_left;
                $takt_min_kg = ($daily_demand_kg > 0) ? round($plan_avail_min / $daily_demand_kg, 2) : 0.0;

                // Cycle Time (min / Kg): priority = spec history -> assigned machine history -> line speed -> plant avg
                $sz_key = number_format(floatval($pl['size']), 2, '.', '');
                $cn_key = strtolower(preg_replace('/\s+/', '', (string)$pl['construction']));
                $sk = $sz_key . '|' . $cn_key;
                $ct_source = 'Plant Avg';
                $ct_min_kg = $plant_avg_ct;

                if (isset($spec_hist[$sk]) && $spec_hist[$sk]['kg'] > 0 && $spec_hist[$sk]['run_hrs'] > 0) {
                    $ct_min_kg = ($spec_hist[$sk]['run_hrs'] * 60.0) / $spec_hist[$sk]['kg'];
                    $ct_source = 'Past Data (' . $spec_hist[$sk]['entries'] . ')';
                } elseif (!empty($assigned_ids) && $mc_stats[$assigned_ids[0]]['has_hist']) {
                    $ct_min_kg = $mc_stats[$assigned_ids[0]]['ct_min_kg'];
                    $ct_source = 'M/C Hist';
                } else {
                    $ls = floatval($pl['line_speed']) > 0 ? floatval($pl['line_speed']) : (floatval($pl['mc_speed']) > 0 && floatval($pl['pitch']) > 0 ? (floatval($pl['mc_speed']) * floatval($pl['pitch'])) / 1000.0 : 0);
                    $wt_gm = floatval($pl['wt_mt']);
                    if ($ls > 0 && $wt_gm > 0) {
                        $kg_min = ($ls * $wt_gm) / 1000.0;
                        if ($kg_min > 0) {
                            $ct_min_kg = 1.0 / $kg_min;
                            $ct_source = 'Speed Calc';
                        }
                    }
                }
                $ct_eff = $ct_min_kg / $mc_cnt; // effective CT across parallel machines

                // Lead Time (days) = Process time on assigned M/C(s) + buffer
                $proc_days = ($plan_avail_min > 0 && $rem_kg > 0) ? (($rem_kg * $ct_eff) / $plan_avail_min) : 0.0;
                $lead_days = round($proc_days + $buffer_days, 1);
                $est_done  = date('Y-m-d', strtotime($today_ymd . ' +' . (int)ceil($lead_days) . ' days'));

                // Pace Status
                if ($takt_min_kg > 0 && $ct_eff > ($takt_min_kg * 1.25)) {
                    $pace = 'BOTTLENECK';
                    $bottleneck_cnt++;
                } elseif ($takt_min_kg > 0 && $ct_eff > $takt_min_kg) {
                    $pace = 'TIGHT';
                } else {
                    $pace = 'OK';
                }

                $due_risk = 'ON TIME';
                if ($is_overdue) {
                    $due_risk = 'OVERDUE';
                    $at_risk_plans++;
                } elseif ($due_dt !== '' && $est_done > $due_dt) {
                    $due_risk = 'AT RISK';
                    $at_risk_plans++;
                }

                // Distribute load to assigned machine(s)
                if (!empty($assigned_ids) && $rem_kg > 0) {
                    $per_mc_kg = $rem_kg / count($assigned_ids);
                    foreach ($assigned_ids as $mid) {
                        $mc_stats[$mid]['load_kg']   += $per_mc_kg;
                        $mc_stats[$mid]['load_days'] += ($per_mc_kg * $ct_min_kg) / $plan_avail_min;
                        $mc_stats[$mid]['plan_cnt']++;
                        $mc_stats[$mid]['plans'][] = $pl['plan_code'] ?: ('RP-' . $pid);
                    }
                }

                $plan_rows[] = array(
                    'plan_id'         => $pid,
                    'plan_code'       => $pl['plan_code'] ?: ('RP-' . $pid),
                    'spec_label'      => $pl['spec_label'] ?: trim($pl['size'] . ' mm ' . $pl['construction'] . ' ' . $pl['material_grade']),
                    'size_mm'         => floatval($pl['size']),
                    'status'          => $pl['status'],
                    'priority'        => $pl['priority'],
                    'mc_label'        => !empty($assigned_names) ? implode(', ', $assigned_names) : 'Unassigned',
                    'mc_ids'          => $assigned_ids,
                    'rem_kg'          => round($rem_kg, 1),
                    'due_date'        => $due_dt,
                    'days_left'       => $days_left,
                    'daily_demand_kg' => round($daily_demand_kg, 1),
                    'takt_min_kg'     => round($takt_min_kg, 2),
                    'ct_min_kg'       => round($ct_eff, 2),
                    'kg_per_hr'       => ($ct_eff > 0) ? round(60.0 / $ct_eff, 1) : 0,
                    'ct_source'       => $ct_source,
                    'proc_days'       => round($proc_days, 1),
                    'lead_days'       => $lead_days,
                    'est_done_date'   => $est_done,
                    'pace'            => $pace,
                    'due_risk'        => $due_risk,
                    'rec_machines'    => ($takt_min_kg > 0) ? max(1, (int)ceil($ct_min_kg / $takt_min_kg)) : 1,
                );

                $tt_sum += $takt_min_kg;
                $ct_sum += $ct_eff;
                $lt_sum += $lead_days;
            }
        }

        // 4. Customer Order Schedule Takt / CT / Lead Time (pending customer_schedule_details)
        $order_rows = array();
        $at_risk_orders = 0;
        if ($this->db->table_exists('customer_schedule_details') && $this->db->table_exists('customer_schedule')) {
            $srows = $this->db->query("
                SELECT A.details_id, A.product_id, A.order_qty, A.send_qty, A.to_date,
                       COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')) AS priority,
                       B.customer_po, C.name AS customer_name,
                       P.name AS product_name, P.size AS product_size
                FROM customer_schedule_details A
                INNER JOIN customer_schedule B ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id = B.customer_id
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE B.status = 'Active'
                  AND CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2))
                ORDER BY FIELD(COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')), 'Urgent','High','Normal','Low'), A.to_date ASC
                LIMIT 60
            ")->result_array();

            foreach ($srows as $sr) {
                $ord = floatval($sr['order_qty']);
                $snt = floatval($sr['send_qty']);
                $rem = max(0.0, $ord - $snt);
                $due = (!empty($sr['to_date']) && $sr['to_date'] !== '0000-00-00') ? $sr['to_date'] : '';
                $is_ov = false;
                if ($due !== '') {
                    $df = (int)ceil((strtotime($due) - strtotime($today_ymd)) / 86400);
                    if ($df < 0) $is_ov = true;
                    $d_left = max(1, $df);
                } else {
                    $d_left = 10;
                }
                $d_dem = $rem / $d_left;
                $tt = ($d_dem > 0) ? round($avail_min_day / $d_dem, 2) : 0.0;

                // Match spec history CT by product size
                $ps = number_format(floatval($sr['product_size']), 2, '.', '');
                $ct = $plant_avg_ct;
                $ct_src = 'Plant Avg';
                foreach ($spec_hist as $sk => $sv) {
                    if ($ps !== '0.00' && strpos($sk, $ps . '|') === 0 && $sv['kg'] > 0 && $sv['run_hrs'] > 0) {
                        $ct = ($sv['run_hrs'] * 60.0) / $sv['kg'];
                        $ct_src = 'Past Data';
                        break;
                    }
                }
                $proc_d = ($rem * $ct) / $avail_min_day;
                $lt_d   = round($proc_d + $buffer_days, 1);
                $est_dp = date('Y-m-d', strtotime($today_ymd . ' +' . (int)ceil($lt_d) . ' days'));
                $risk   = $is_ov ? 'OVERDUE' : (($due !== '' && $est_dp > $due) ? 'AT RISK' : 'ON TIME');
                if ($risk !== 'ON TIME') $at_risk_orders++;
                $pace   = ($tt > 0 && $ct > $tt * 1.25) ? 'BOTTLENECK' : (($tt > 0 && $ct > $tt) ? 'TIGHT' : 'OK');

                $order_rows[] = array(
                    'details_id'      => intval($sr['details_id']),
                    'customer_name'   => $sr['customer_name'] ?: 'Customer',
                    'customer_po'     => $sr['customer_po'] ?: '-',
                    'product_name'    => $sr['product_name'] ?: ($sr['product_size'] . ' mm'),
                    'priority'        => $sr['priority'],
                    'rem_kg'          => round($rem, 1),
                    'due_date'        => $due,
                    'days_left'       => $d_left,
                    'daily_demand_kg' => round($d_dem, 1),
                    'takt_min_kg'     => $tt,
                    'ct_min_kg'       => round($ct, 2),
                    'ct_source'       => $ct_src,
                    'lead_days'       => $lt_d,
                    'est_dispatch'    => $est_dp,
                    'pace'            => $pace,
                    'due_risk'        => $risk,
                );
            }
        }

        // 5. Machine Load % & AI Line Balancing Suggestions
        $max_load = 0.0; $sum_load = 0.0; $mc_cnt_all = max(1, count($mc_stats));
        foreach ($mc_stats as $ms) {
            $sum_load += $ms['load_kg'];
            if ($ms['load_kg'] > $max_load) $max_load = $ms['load_kg'];
        }
        $avg_load = $sum_load / $mc_cnt_all;
        $balance_eff = ($max_load > 0) ? round(($avg_load / $max_load) * 100, 1) : 100.0;

        $overloaded = array();
        $idle_mcs   = array();
        foreach ($mc_stats as &$ms) {
            $ms['load_kg']   = round($ms['load_kg'], 1);
            $ms['load_days'] = round($ms['load_days'], 1);
            $ms['load_pct']  = ($max_load > 0) ? round(($ms['load_kg'] / $max_load) * 100, 1) : 0.0;
            if ($ms['load_kg'] > 0 && ($ms['load_days'] >= 4 || ($avg_load > 0 && $ms['load_kg'] > $avg_load * 1.25))) {
                $overloaded[] = $ms;
            } elseif ($ms['load_kg'] <= 0 || ($avg_load > 0 && $ms['load_kg'] < $avg_load * 0.4)) {
                $idle_mcs[] = $ms;
            }
        }
        unset($ms);
        usort($overloaded, function($a, $b) { return $b['load_kg'] <=> $a['load_kg']; });
        usort($idle_mcs, function($a, $b) { return $b['kg_per_hr'] <=> $a['kg_per_hr']; });

        $ai_tips = array();
        // Tip A: Load split suggestions for overloaded or bottleneck plans
        foreach ($plan_rows as $pr) {
            if (($pr['pace'] === 'BOTTLENECK' || $pr['due_risk'] !== 'ON TIME') && !empty($idle_mcs)) {
                $target_mc = $idle_mcs[0];
                $compatible = array();
                foreach ($idle_mcs as $im) {
                    if ($pr['size_mm'] <= 0 || ($im['min_sz'] <= $pr['size_mm'] && $im['max_sz'] >= $pr['size_mm'])) {
                        $compatible[] = $im;
                    }
                }
                if (!empty($compatible)) $target_mc = $compatible[0];
                $shift_kg = round($pr['rem_kg'] / max(2, $pr['rec_machines']), 0);
                $saved_days = round($pr['proc_days'] * 0.45, 1);
                $ai_tips[] = array(
                    'level'   => 'critical',
                    'icon'    => '⚡',
                    'title'   => "Split {$pr['plan_code']} ({$pr['spec_label']}) → Save ~{$saved_days}d",
                    'detail'  => "Current pace {$pr['ct_min_kg']} min/Kg vs Takt {$pr['takt_min_kg']} min/Kg ({$pr['pace']}). Move ~{$shift_kg} Kg from {$pr['mc_label']} to idle compatible machine <b>{$target_mc['name']}</b> (Est. {$target_mc['kg_per_hr']} Kg/hr) to meet due date.",
                    'metric'  => "Rec: {$pr['rec_machines']} M/Cs",
                );
            }
        }

        // Tip B: Unassigned plans
        $unassigned = array_filter($plan_rows, function($p) { return $p['mc_label'] === 'Unassigned'; });
        if (!empty($unassigned) && !empty($idle_mcs)) {
            $best = $idle_mcs[0];
            $codes = array_slice(array_column($unassigned, 'plan_code'), 0, 3);
            $ai_tips[] = array(
                'level'  => 'warning',
                'icon'   => '🤖',
                'title'  => count($unassigned) . ' Unassigned Plan(s) — Assign Idle Machines',
                'detail' => "Plans (" . implode(', ', $codes) . ") have no machine assigned. Based on past throughput, start with <b>{$best['name']}</b> ({$best['kg_per_hr']} Kg/hr, {$best['ct_min_kg']} min/Kg) to maximize line utilization.",
                'metric' => count($idle_mcs) . ' Free M/Cs',
            );
        }

        // Tip C: Downtime / Scrap coaching from past production_entry
        foreach ($mc_stats as $ms) {
            if ($ms['has_hist'] && $ms['down_pct'] >= 10) {
                $ai_tips[] = array(
                    'level'  => 'warning',
                    'icon'   => '🛠',
                    'title'  => "Reduce Downtime on {$ms['name']} ({$ms['down_pct']}% loss)",
                    'detail' => "Past {$ms['entries']} entries show {$ms['down_pct']}% downtime loss. Fixing changeover/bobbin loading could cut Cycle Time from {$ms['ct_min_kg']} → " . round($ms['ct_min_kg'] * 0.88, 2) . " min/Kg.",
                    'metric' => "-12% CT Potential",
                );
            }
            if ($ms['has_hist'] && $ms['scrap_pct'] >= 3.5) {
                $ai_tips[] = array(
                    'level'  => 'info',
                    'icon'   => '♻',
                    'title'  => "Scrap Alert: {$ms['name']} ({$ms['scrap_pct']}% scrap)",
                    'detail' => "Scrap exceeds 3% BOM allowance. Check wire tension, die/lay setting & operator skill sheet to recover good output.",
                    'metric' => "Target ≤ 3%",
                );
            }
        }

        if (empty($ai_tips)) {
            $ai_tips[] = array(
                'level'  => 'ok',
                'icon'   => '✅',
                'title'  => 'Line Balanced & On Takt',
                'detail' => 'Active machine load is balanced relative to available shift hours and historical Cycle Time. Keep monitoring daily OEE & downtime entries.',
                'metric' => "Balance {$balance_eff}%",
            );
        }

        $p_cnt = count($plan_rows);
        return array(
            'kpis' => array(
                'avail_hrs_day'   => $avail_hrs_day,
                'buffer_days'     => $buffer_days,
                'avg_takt'        => $p_cnt > 0 ? round($tt_sum / $p_cnt, 2) : 0,
                'avg_ct'          => $p_cnt > 0 ? round($ct_sum / $p_cnt, 2) : round($plant_avg_ct, 2),
                'avg_lead_days'   => $p_cnt > 0 ? round($lt_sum / $p_cnt, 1) : $buffer_days,
                'balance_eff'     => $balance_eff,
                'bottlenecks'     => $bottleneck_cnt,
                'at_risk_plans'   => $at_risk_plans,
                'at_risk_orders'  => $at_risk_orders,
                'idle_mc_count'   => count($idle_mcs),
            ),
            'plan_rows'  => $plan_rows,
            'order_rows' => $order_rows,
            'machines'   => array_values($mc_stats),
            'ai_tips'    => array_slice($ai_tips, 0, 8),
        );
    }
}
