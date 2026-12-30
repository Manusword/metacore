<?php
class Dispatchmodel extends CI_Model
{
	//get all data form customer_schedule with id
	public function get_customer_schedule_data_with_id($id)
	{
        $sql = "SELECT * FROM customer_schedule where schedule_id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get all data form customer_schedule details with id
	public function get_customer_schedule_details_data_with_id($id)
	{
        $sql = "SELECT * FROM customer_schedule_details where schedule_id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get all data form customer_schedule details with  details-id
	public function get_customer_schedule_details_data_with_details_id($details_id)
	{
        $sql = "SELECT * FROM customer_schedule_details where details_id = '$details_id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get customer PO no from   details-id
	public function get_customer_po_no_details_id($details_id)
	{
        $sql = "SELECT A.customer_po FROM customer_schedule as A 
        LEFT JOIN customer_schedule_details as B ON B.schedule_id = A.schedule_id
        WHERE  B.details_id = '$details_id'";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get all data form customer_schedule details with customer id (all active orders with pending qty)
	public function get_customer_schedule_list($customer_id,$today_date1='',$today_date2='')
	{
        $cid = (int)$customer_id;
        $sql = "SELECT A.schedule_id, A.customer_po, A.priority, A.customer_po_date
                FROM customer_schedule as A 
                INNER JOIN customer_schedule_details as B ON B.schedule_id = A.schedule_id
                WHERE A.customer_id = $cid
                  AND A.status = 'Active'
                  AND B.stage = '0'
                  AND CAST(B.order_qty AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(B.send_qty,''), '0') AS DECIMAL(12,2))
                GROUP BY A.schedule_id
                ORDER BY FIELD(COALESCE(NULLIF(A.priority,''),'Normal'), 'Urgent','High','Normal','Low'), A.customer_po_date ASC, A.schedule_id ASC";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //get all data form customer_schedule details with schedule id (pending lines sorted by Priority -> Due Date -> FIFO)
	public function get_customer_schedule_list_with_schedule_id($schedule_id,$today_date1='',$today_date2='')
	{
        $sid = (int)$schedule_id;
        $sql = "SELECT * FROM customer_schedule_details
                WHERE schedule_id = $sid
                  AND stage = '0'
                  AND CAST(order_qty AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(send_qty,''), '0') AS DECIMAL(12,2))
                ORDER BY FIELD(COALESCE(NULLIF(priority,''),'Normal'), 'Urgent','High','Normal','Low'), to_date ASC, details_id ASC";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close
    



    //Schedule search
    public function schedule_serach_query($search)
    {
        $sql="
                SELECT 
                            
                A.schedule_id,A.customer_po,A.customer_po_date,A.customer_po,A.plan_remarks,A.customer_id,A.actual_month,
                B.stage,B.from_date,B.to_date,
                C.name as cname
                
                FROM customer_schedule as A 
                
                LEFT JOIN customer_schedule_details as B ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                
                WHERE 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //Schedule search
    public function schedule_serach_query2($search)
    {
        $sql="
                SELECT 
                            
                A.details_id,A.product_id,A.product_grade,A.rate,A.order_qty,A.order_mtr,A.unit,A.forecast_qty,A.amt,A.send_qty,A.send_amt,A.plan_remarks as detail_plan_remarks,A.stage,A.from_date,A.to_date,A.oil,A.proremarks,
                COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')) AS priority,
                COALESCE(NULLIF(A.packing_type,''), COALESCE(NULLIF(A.oil,''), 'Wooden Reel')) AS packing_type,
                B.schedule_id,B.customer_po,B.customer_po_date,B.plan_remarks as header_plan_remarks,B.customer_id,B.schedule_save_date,B.actual_month,B.type_of_bill,
                C.name as cname,C.area_location,C.sales_person,C.telphone,C.email,
                P.name as pname,P.size as psize,P.hsn_code,
                G.name as grade_name
                    
                FROM customer_schedule_details  as A 
                
                LEFT JOIN customer_schedule as B ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id = B.customer_id
                LEFT JOIN product P ON P.product_id = A.product_id
                LEFT JOIN product_grade G ON G.id = A.product_grade
                
                WHERE 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    // Order Demand vs Production Plan vs Ready FG Stock Command Center (Product-wise + Customer FIFO/Urgent Queue)
    public function get_order_demand_dashboard($only_pending = true)
    {
        $pending_cond = $only_pending
            ? " AND CAST(A.order_qty AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.send_qty,''), '0') AS DECIMAL(12,2)) "
            : "";

        $rows = $this->db->query("
            SELECT A.details_id, A.schedule_id, A.product_id, A.product_grade,
                   CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2)) AS order_qty,
                   CAST(COALESCE(A.order_mtr, 0) AS DECIMAL(14,2)) AS order_mtr,
                   CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2)) AS send_qty,
                   A.rate, A.unit, A.from_date, A.to_date, A.proremarks, A.stage,
                   COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')) AS priority,
                   COALESCE(NULLIF(A.packing_type,''), COALESCE(NULLIF(A.oil,''), 'Wooden Reel')) AS packing_type,
                   B.customer_id, B.customer_po, B.customer_po_date, B.schedule_save_date,
                   C.name AS customer_name, C.telphone AS customer_phone,
                   P.name AS product_name, P.size AS product_size,
                   G.name AS grade_name
            FROM customer_schedule_details A
            INNER JOIN customer_schedule B ON B.schedule_id = A.schedule_id
            LEFT JOIN customer C ON C.id = B.customer_id
            LEFT JOIN product P ON P.product_id = A.product_id
            LEFT JOIN product_grade G ON G.id = A.product_grade
            WHERE B.status = 'Active'
            $pending_cond
            ORDER BY FIELD(COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')), 'Urgent', 'High', 'Normal', 'Low'),
                     A.to_date ASC, B.customer_po_date ASC, A.details_id ASC
        ")->result_array();

        // 1. Live Ready FG Stock map by (product_id + grade_id) and product-level fallback
        $fg_by_key = array();
        $fg_rows = $this->db->query("
            SELECT product_id, grade_id, COALESCE(SUM(weight), 0) AS fg_kg
            FROM stock
            WHERE stock_dept = 'FG' AND weight > 0
            GROUP BY product_id, grade_id
        ")->result_array();
        foreach ($fg_rows as $fr) {
            $k = intval($fr['product_id']) . '_' . intval($fr['grade_id']);
            $fg_by_key[$k] = floatval($fr['fg_kg']);
        }

        // 2. Active Production Plans map by (out_product_id + grade_id)
        $active_plan_rem_by_key = array();
        $active_plan_codes_by_key = array();
        $p_rows = $this->db->query("
            SELECT plan_id, plan_code, out_product_id, grade_id, target_qty, produced_qty, status
            FROM production_plan
            WHERE status NOT IN ('Completed', 'Cancelled')
            ORDER BY plan_id DESC
        ")->result_array();
        foreach ($p_rows as $pr) {
            $k = intval($pr['out_product_id']) . '_' . intval($pr['grade_id']);
            $rem_p = max(0, floatval($pr['target_qty']) - floatval($pr['produced_qty']));
            if (!isset($active_plan_rem_by_key[$k])) {
                $active_plan_rem_by_key[$k] = 0.0;
                $active_plan_codes_by_key[$k] = array();
            }
            $active_plan_rem_by_key[$k] += $rem_p;
            $active_plan_codes_by_key[$k][] = array(
                'plan_id' => intval($pr['plan_id']),
                'plan_code' => $pr['plan_code'] ?: ('P' . $pr['plan_id']),
                'status' => $pr['status'],
                'target_qty' => floatval($pr['target_qty']),
                'produced_qty' => floatval($pr['produced_qty'])
            );
        }

        // 3. Explicit Plan <-> Order Map links (plan_order_map)
        $linked_plans_by_detail = array();
        $map_rows = $this->db->query("
            SELECT M.schedule_details_id, M.plan_id, M.allocated_qty,
                   P.plan_code, P.status, P.target_qty, P.produced_qty
            FROM plan_order_map M
            INNER JOIN production_plan P ON P.plan_id = M.plan_id
            WHERE P.status != 'Cancelled'
            ORDER BY M.map_id DESC
        ")->result_array();
        foreach ($map_rows as $mr) {
            $did = intval($mr['schedule_details_id']);
            if (!isset($linked_plans_by_detail[$did])) $linked_plans_by_detail[$did] = array();
            $linked_plans_by_detail[$did][] = $mr;
        }

        // 3b. Active Product Designs map by (fg_product_id + grade_id) and fg_product_id fallback
        $design_by_key = array();
        $design_by_prod = array();
        if ($this->db->table_exists('product_design')) {
            $d_rows = $this->db->query("
                SELECT id, design_code, design_name, stage_no, fg_product_id, grade_id,
                       construction, nominal_dia_mm, total_wires, calc_wt_per_mtr_gm
                FROM product_design
                WHERE status = 'Active' AND fg_product_id > 0
                ORDER BY stage_no DESC, id DESC
            ")->result_array();
            foreach ($d_rows as $dr) {
                $dk = intval($dr['fg_product_id']) . '_' . intval($dr['grade_id']);
                if (!isset($design_by_key[$dk])) $design_by_key[$dk] = $dr;
                $dp = intval($dr['fg_product_id']);
                if (!isset($design_by_prod[$dp])) $design_by_prod[$dp] = $dr;
            }
        }

        // 4. Build Product-Wise Consolidated Summary & Customer-Wise FIFO/Urgent Queue with virtual FG allocation
        $product_groups = array();
        $fg_pool = $fg_by_key; // mutable copy for virtual FIFO/Urgent FG stock allocation
        $customer_queue = array();

        $prio_rank = array('Urgent' => 1, 'High' => 2, 'Normal' => 3, 'Low' => 4);

        foreach ($rows as $r) {
            $did = intval($r['details_id']);
            $pid = intval($r['product_id']);
            $gid = intval($r['product_grade']);
            $k = $pid . '_' . $gid;

            $ord = floatval($r['order_qty']);
            $sent = floatval($r['send_qty']);
            $pend = max(0, round($ord - $sent, 2));

            // Virtual FG allocation in Urgent -> Due Date -> FIFO order
            $avail_fg_now = isset($fg_pool[$k]) ? $fg_pool[$k] : 0.0;
            $alloc_ready = min($pend, max(0, $avail_fg_now));
            if (isset($fg_pool[$k])) {
                $fg_pool[$k] = max(0, round($fg_pool[$k] - $alloc_ready, 2));
            }
            $waiting_prod = max(0, round($pend - $alloc_ready, 2));

            $explicit_plans = isset($linked_plans_by_detail[$did]) ? $linked_plans_by_detail[$did] : array();
            $explicit_planned_qty = 0.0;
            $has_active_explicit = false;
            foreach ($explicit_plans as $ep) {
                $explicit_planned_qty += floatval($ep['allocated_qty']);
                if (isset($ep['status']) && !in_array($ep['status'], array('Cancelled'), true)) {
                    $has_active_explicit = true;
                }
            }
            $pool_plans = isset($active_plan_codes_by_key[$k]) ? $active_plan_codes_by_key[$k] : array();
            $unplanned_qty = max(0, round($waiting_prod - $explicit_planned_qty, 2));
            $is_fully_planned = ($has_active_explicit && ($explicit_planned_qty >= $waiting_prod || $waiting_prod <= 0));

            if ($pend <= 0) {
                $flow_status = 'Dispatched';
            } elseif ($alloc_ready >= $pend && $pend > 0) {
                $flow_status = 'FG Ready';
            } elseif ($has_active_explicit) {
                $any_run = false;
                foreach ($explicit_plans as $pl) {
                    if (isset($pl['status']) && $pl['status'] === 'Running') { $any_run = true; break; }
                }
                if ($unplanned_qty > 0.5 && $explicit_planned_qty > 0) {
                    $flow_status = 'Partial Planned';
                } else {
                    $flow_status = $any_run ? 'In Production' : 'Planned';
                }
            } else {
                $flow_status = 'Unplanned';
            }

            $design_info = isset($design_by_key[$k]) ? $design_by_key[$k] : (isset($design_by_prod[$pid]) ? $design_by_prod[$pid] : null);

            $r['pending_qty'] = $pend;
            $r['fg_total_kg'] = isset($fg_by_key[$k]) ? $fg_by_key[$k] : 0.0;
            $r['fg_alloc_ready_kg'] = round($alloc_ready, 2);
            $r['waiting_prod_kg'] = round($waiting_prod, 2);
            $r['explicit_plans'] = $explicit_plans;
            $r['open_pool_plans'] = $pool_plans;
            $r['linked_plans'] = $explicit_plans;
            $r['is_explicitly_linked'] = $has_active_explicit;
            $r['is_fully_planned'] = $is_fully_planned;
            $r['explicit_planned_qty'] = round($explicit_planned_qty, 2);
            $r['unplanned_qty'] = $unplanned_qty;
            $r['design_info'] = $design_info;
            $r['flow_status'] = $flow_status;
            $customer_queue[] = $r;

            // Aggregate Product-Wise Demand
            if (!isset($product_groups[$k])) {
                $product_groups[$k] = array(
                    'key' => $k,
                    'product_id' => $pid,
                    'grade_id' => $gid,
                    'product_name' => $r['product_name'] ?: ('Product #' . $pid),
                    'product_size' => $r['product_size'] ?: '',
                    'grade_name' => $r['grade_name'] ?: '',
                    'packing_type' => $r['packing_type'] ?: 'Wooden Reel',
                    'design_info' => $design_info,
                    'order_count' => 0,
                    'customer_names' => array(),
                    'customer_breakdown' => array(),
                    'detail_ids' => array(),
                    'unplanned_detail_ids' => array(),
                    'total_order_qty' => 0.0,
                    'total_sent_qty' => 0.0,
                    'total_pending_qty' => 0.0,
                    'fg_stock_kg' => isset($fg_by_key[$k]) ? round($fg_by_key[$k], 2) : 0.0,
                    'active_plan_rem_kg' => isset($active_plan_rem_by_key[$k]) ? round($active_plan_rem_by_key[$k], 2) : 0.0,
                    'active_plans' => isset($active_plan_codes_by_key[$k]) ? $active_plan_codes_by_key[$k] : array(),
                    'earliest_due' => $r['to_date'],
                    'top_priority' => $r['priority'],
                    'top_prio_rank' => isset($prio_rank[$r['priority']]) ? $prio_rank[$r['priority']] : 3,
                );
            }
            $product_groups[$k]['order_count']++;
            if (!empty($r['customer_name']) && !in_array($r['customer_name'], $product_groups[$k]['customer_names'])) {
                $product_groups[$k]['customer_names'][] = $r['customer_name'];
            }
            $cname_key = !empty($r['customer_name']) ? $r['customer_name'] : 'Customer';
            if (!isset($product_groups[$k]['customer_breakdown'][$cname_key])) {
                $product_groups[$k]['customer_breakdown'][$cname_key] = 0.0;
            }
            $product_groups[$k]['customer_breakdown'][$cname_key] = round($product_groups[$k]['customer_breakdown'][$cname_key] + $pend, 2);
            $product_groups[$k]['detail_ids'][] = $did;
            if (!$is_fully_planned && $pend > 0) {
                $product_groups[$k]['unplanned_detail_ids'][] = $did;
            }
            // Merge explicitly mapped plans (plan_order_map) even if grade_id differs from schedule detail
            if (!empty($explicit_plans)) {
                $seen_pids = array();
                foreach ($product_groups[$k]['active_plans'] as $ap_ex) {
                    $seen_pids[intval($ap_ex['plan_id'] ?? 0)] = true;
                }
                foreach ($explicit_plans as $ep_m) {
                    $ep_id = intval($ep_m['plan_id'] ?? 0);
                    if ($ep_id <= 0 || isset($seen_pids[$ep_id])) continue;
                    $seen_pids[$ep_id] = true;
                    $product_groups[$k]['active_plans'][] = array(
                        'plan_id'   => $ep_id,
                        'plan_code' => $ep_m['plan_code'] ?? ('P' . $ep_id),
                        'status'    => $ep_m['status'] ?? 'Planned',
                    );
                    $ep_rem = max(0, floatval($ep_m['target_qty'] ?? 0) - floatval($ep_m['produced_qty'] ?? 0));
                    $product_groups[$k]['active_plan_rem_kg'] = round($product_groups[$k]['active_plan_rem_kg'] + $ep_rem, 2);
                }
            }
            $product_groups[$k]['total_order_qty'] += $ord;
            $product_groups[$k]['total_sent_qty'] += $sent;
            $product_groups[$k]['total_pending_qty'] += $pend;
            if (!empty($r['to_date']) && (empty($product_groups[$k]['earliest_due']) || $r['to_date'] < $product_groups[$k]['earliest_due'])) {
                $product_groups[$k]['earliest_due'] = $r['to_date'];
            }
            $crank = isset($prio_rank[$r['priority']]) ? $prio_rank[$r['priority']] : 3;
            if ($crank < $product_groups[$k]['top_prio_rank']) {
                $product_groups[$k]['top_prio_rank'] = $crank;
                $product_groups[$k]['top_priority'] = $r['priority'];
            }
        }

        foreach ($product_groups as &$pg) {
            $pg['total_need_to_make_kg'] = max(0, round($pg['total_pending_qty'] - $pg['fg_stock_kg'], 2));
            $raw_shortage = round($pg['total_need_to_make_kg'] - $pg['active_plan_rem_kg'], 2);
            // Ignore sub-0.1 Kg rounding dust (e.g. 0.02 Kg from Kg<->Meter conversion) so fully covered plans show "Covered"
            $pg['net_shortage_kg'] = ($raw_shortage < 0.1) ? 0.0 : $raw_shortage;
        }
        unset($pg);

        usort($product_groups, function($a, $b) {
            if ($a['top_prio_rank'] != $b['top_prio_rank']) return $a['top_prio_rank'] - $b['top_prio_rank'];
            if ($a['net_shortage_kg'] != $b['net_shortage_kg']) return ($b['net_shortage_kg'] > $a['net_shortage_kg']) ? 1 : -1;
            return strcmp((string)$a['earliest_due'], (string)$b['earliest_due']);
        });

        return array(
            'product_summary' => array_values($product_groups),
            'customer_queue' => $customer_queue
        );
    }



    //total sch vs supply qty
    public function get_sch_vs_sup_qty($data,$from_date,$to_date)
	{
        $sql="  SELECT 
                sum(A.order_qty) as order_qty, sum(A.send_qty) as send_qty,
                sum(A.amt) as order_amt, sum(A.send_amt) as send_amt
                FROM customer_schedule_details  as A 
                LEFT JOIN customer_schedule as B ON B.schedule_id = A.schedule_id
                WHERE  A.from_date between '$from_date' and '$to_date' and  B.type_of_bill='Tax Invoice'
                  ";
        $query = $this->db->query($sql); //cancel bill amt also inclue
        return $res = $query->result_array();
    }//function close



    //total sch vs supply qty
    public function get_sch_vs_sup_grade($from_date,$to_date)
    {
        $sql="  SELECT 
                P.name as product_name,G.name as grade_name,sum(A.forecast_qty) as forecast_qty, sum(A.order_qty) as order_qty, sum(A.send_qty) as send_qty,
                sum(A.amt) as order_amt, sum(A.send_amt) as send_amt,A.product_id,A.unit,C.sales_person
                FROM customer_schedule_details  as A 
                LEFT JOIN customer_schedule as B ON B.schedule_id = A.schedule_id
                LEFT JOIN product as P ON P.product_id = A.product_id
                LEFT JOIN product_grade as G ON G.id = A.product_grade
                LEFT JOIN customer as C ON C.id = B.customer_id
                WHERE  A.from_date between '$from_date' and '$to_date' and  B.type_of_bill='Tax Invoice'
                GROUP BY  P.product_id,A.product_grade ORDER BY sales_person,P.name,G.name
                ";
        $query = $this->db->query($sql); //cancel bill amt also inclue
        $res = $query->result_array();
        // print_r($res);
        ?>
            <div class="table-responsive">
                <table border=0 style="width:100%" id="printed_table">
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Grade</th>
                            <th>Forecast Qty</th>
                            <th>Order Qty</th>
                            <th>Dispatch Qty</th>
                            <th>Rem Qty (Order - Dispatch)</th>
                            <th>Unit</th>
                        </tr>
                        
                        <?php
                            $i=1;
                            $total_nos = count($res);
                            $forecast_qty3 = array();$order_qty3 = array(); $send_qty3 = array(); $rem3 = array();
                            foreach($res as $r)
                            {
                                ?>
                                    <tr>
                                        <td><?php echo $i;?></td>
                                        <td><?php echo $r['product_name'];?></td>
                                        <td><?php echo $r['grade_name'];?></td>
                                        <td><?php echo $forecast_qty = round($r['forecast_qty'],2); $forecast_qty2[] = $forecast_qty; $forecast_qty3[] = $forecast_qty;?></td>
                                        <td><?php echo $order_qty = round($r['order_qty'],2); $order_qty2[] = $order_qty; $order_qty3[] = $order_qty;?></td>
                                        <td><?php echo $send_qty = round($r['send_qty'],2); $send_qty2[] = $send_qty; $send_qty3[] = $send_qty;?></td>
                                        <td><?php echo $rem = round($order_qty-$send_qty,2);  $rem2[] = $rem; $rem3[] = $rem; ?></td>
                                        <td><?php echo $r['unit'];?></td>
                                    </tr>
                                <?php
                                
                                
                                if($i<$total_nos  and $r['product_id'] != $res[$i]['product_id'])
                                {
                                    ?>
                                        <tr style="border-top: 1px solid black;font-weight:bold">
                                            <td>Total</td>
                                            <td></td>
                                            <td></td>
                                            <td><?php if(!empty($forecast_qty2)){ echo round(array_sum($forecast_qty2),2);}?></td>
                                            <td><?php if(!empty($order_qty2)){ echo round(array_sum($order_qty2),2);}?></td>
                                            <td><?php if(!empty($send_qty2)){ echo round(array_sum($send_qty2),2);}?></td>
                                            <td><?php if(!empty($rem2)){ echo round(array_sum($rem2),2);}?></td>
                                            <td></td>
                                        </tr>
                                        <tr style="height:60px;">
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                        </tr>
                                    <?php
                                    $forecast_qty2 = array();
                                    $order_qty2 = array();
                                    $send_qty2 = array();
                                    $rem2 = array();
                                }
                                $i++;
                            }
                        ?>
                        <tr style="height:60px;">
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                        </tr>
                            <tr style="border-top: 1px solid red;font-weight:bold">
                            <td>Grand Total</td>
                            <td></td>
                            <td></td>
                            <td><?php if(!empty($forecast_qty3)){ echo round(array_sum($forecast_qty3),2);}?></td>
                            <td><?php if(!empty($order_qty3)){ echo round(array_sum($order_qty3),2);}?></td>
                            <td><?php if(!empty($send_qty3)){ echo round(array_sum($send_qty3),2);}?></td>
                            <td><?php if(!empty($rem3)){ echo round(array_sum($rem3),2);}?></td>
                            <td></td>
                        </tr>
            </table>
        </div> 
        <?php
      }//function close




    //total sch vs supply qty
    public function get_sch_vs_sup_grade_sales_person($from_date,$to_date)
    {
            $sql="  SELECT sales_person from customer GROUP BY sales_person ";
            $query = $this->db->query($sql); //cancel bill amt also inclue
            $sales_person_list = $query->result_array();
            
            foreach($sales_person_list as $s)
            {
                ?>
                <div style="height:100px; width:100%;"></div>
                <h2 align="left" style="background-color:pink;"><?php echo $sales_person = $s['sales_person'];?></h2>
                <?php 
                    $sql="  SELECT 
                            P.name as product_name,G.name as grade_name,sum(A.forecast_qty) as forecast_qty, sum(A.order_qty) as order_qty, sum(A.send_qty) as send_qty,
                            sum(A.amt) as order_amt, sum(A.send_amt) as send_amt,A.product_id,A.unit,C.sales_person
                            FROM customer_schedule_details  as A 
                            LEFT JOIN customer_schedule as B ON B.schedule_id = A.schedule_id
                            LEFT JOIN product as P ON P.product_id = A.product_id
                            LEFT JOIN product_grade as G ON G.id = A.product_grade
                            LEFT JOIN customer as C ON C.id = B.customer_id
                            WHERE  A.from_date between '$from_date' and '$to_date' and  B.type_of_bill='Tax Invoice' and C.sales_person ='$sales_person'
                            GROUP BY  P.product_id,A.product_grade ORDER BY P.name,G.name
                            ";
                    $query = $this->db->query($sql); //cancel bill amt also inclue
                    $res = $query->result_array();
                ?>
                    <div class="table-responsive">
                        <table border=0 style="width:100%" id="printed_table">
                                <tr>
                                    <th>#</th>
                                    <th>Product Name</th>
                                    <th>Grade</th>
                                    <th>Forecast Qty</th>
                                    <th>Order Qty</th>
                                    <th>Dispatch Qty</th>
                                    <th>Rem Qty</th>
                                    <th>Unit</th>
                                </tr>
                                
                                <?php
                                    $i=1;
                                    $total_nos = count($res);
                                    $forecast_qty3 = array();$order_qty3 = array(); $send_qty3 = array(); $rem3 = array();
                                    foreach($res as $r)
                                    {
                                        ?>
                                            <tr>
                                                <td><?php echo $i;?></td>
                                                <td><?php echo $r['product_name'];?></td>
                                                <td><?php echo $r['grade_name'];?></td>
                                                <td><?php echo $forecast_qty = round($r['forecast_qty'],2); $forecast_qty2[] = $forecast_qty; $forecast_qty3[] = $forecast_qty;?></td>
                                                <td><?php echo $order_qty = round($r['order_qty'],2); $order_qty2[] = $order_qty; $order_qty3[] = $order_qty;?></td>
                                                <td><?php echo $send_qty = round($r['send_qty'],2); $send_qty2[] = $send_qty; $send_qty3[] = $send_qty;?></td>
                                                <td><?php echo $rem = round($order_qty-$send_qty,2);  $rem2[] = $rem; $rem3[] = $rem; ?></td>
                                                <td><?php echo $r['unit'];?></td>
                                            </tr>
                                        <?php
                                        
                                        
                                        if($i<$total_nos  and $r['product_id'] != $res[$i]['product_id'])
                                        {
                                            ?>
                                                <tr style="border-top: 1px solid black;font-weight:bold">
                                                    <td>Total</td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><?php if(!empty($forecast_qty2)){ echo round(array_sum($forecast_qty2),2);}?></td>
                                                    <td><?php if(!empty($order_qty2)){ echo round(array_sum($order_qty2),2);}?></td>
                                                    <td><?php if(!empty($send_qty2)){ echo round(array_sum($send_qty2),2);}?></td>
                                                    <td><?php if(!empty($rem2)){ echo round(array_sum($rem2),2);}?></td>
                                                    <td></td>
                                                </tr>
                                                <tr style="height:60px;">
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                </tr>
                                            <?php
                                            $forecast_qty2 = array();
                                            $order_qty2 = array();
                                            $send_qty2 = array();
                                            $rem2 = array();
                                        }
                                        $i++;
                                    }
                                ?>
                                <tr style="height:60px;">
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr>
                                <tr style="border-top: 1px solid red;font-weight:bold">
                                    <td>Grand Total</td>
                                    <td></td>
                                    <td></td>
                                    <td><?php if(!empty($forecast_qty3)){ echo round(array_sum($forecast_qty3),2);}?></td>
                                    <td><?php if(!empty($order_qty3)){ echo round(array_sum($order_qty3),2);}?></td>
                                    <td><?php if(!empty($send_qty3)){ echo round(array_sum($send_qty3),2);}?></td>
                                    <td><?php if(!empty($rem3)){ echo round(array_sum($rem3),2);}?></td>
                                    <td></td>
                                </tr>
                    </table>
                </div> 
                <?php
            }//sales_person_list


            
    }//function close

    
































    //---------------------------------------------------------------Dispatch
    //get all data form customer_dispatch with id
	public function get_customer_dispatch_data_with_id($id)
	{
        $sql = "SELECT * FROM dispatch where dispatch_id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get all data form customer_dispatch details with id
	public function get_customer_dispatch_details_data_with_id($id)
	{
        $sql = "SELECT * FROM dispatch_details where dispatch_id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //get all data form customer_dispatch details with  details-id
	public function get_customer_dispatch_details_data_with_details_id($details_id)
	{
        $sql = "SELECT * FROM customer_schedule_details where dispatch_details_id = '$details_id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get last bill gst per with customer id
	public function get_customer_last_gst_per_with_id($customer_id)
	{
        $sql = "SELECT sgst_per,cgst_per,igst_per,place_of_supply FROM dispatch WHERE customer_id='$customer_id' ORDER BY entry_date DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get last bill hsn per with customer id
	public function get_last_dispatch_from_product_hsn($product_id)
	{
        $sql = "SELECT hsn FROM dispatch_details WHERE product_id='$product_id' and hsn!='' ORDER BY dispatch_details_id DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get last bill unit per with customer id
	public function get_last_dispatch_from_product_unit($customer_id,$product_id)
	{
        $sql = "SELECT A.unit_name FROM dispatch_details as A 
                LEFT JOIN dispatch as B ON B.dispatch_id = A.dispatch_id
                WHERE A.unit_name!='' and A.product_id='$product_id' and B.customer_id='$customer_id' ORDER BY A.dispatch_details_id DESC LIMIT 1 ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //next bill no for save
	public function get_next_bill_no($date)
	{
        $fin_year = $this->Company->get_fin_year();
	    $sql1=" SELECT max(dispatch_no) as dispatch_no FROM dispatch WHERE fin_year='$fin_year' ";
        $query1 = $this->db->query($sql1);
        $out1=$query1->result_array();
        if(!empty($out1))
        {
            $max_dispatch_no1 = $out1[0]['dispatch_no'];
            $max_dispatch_no1 = $max_dispatch_no1+1;
        }
        else
        {
            $max_dispatch_no1 = 1;
        }//if(!empty($res1))
        return $max_dispatch_no1;
    }//function close


    //next bill no for display
	public function get_next_bill_no_display($id)
	{
        $fin_year = $this->Company->get_fin_year();
	    $sql1=" SELECT dispatch_no,fin_year FROM dispatch WHERE dispatch_id='$id' ";
        $query1 = $this->db->query($sql1);
        $out1=$query1->result_array();
        if(!empty($out1))
        {
            $dispatch_no = $out1[0]['dispatch_no'];
            
            //fin year details
            $fin_year = $out1[0]['fin_year'];
            $sql1=" SELECT * FROM company_fin_year_code WHERE fin_year='$fin_year' ";
            $query1 = $this->db->query($sql1);
            $out2 = $query1->result_array();
            if(!empty($out2))
            {
                $start = $out2[0]['invoice_id_start_name'];
                $digit = $out2[0]['invoice_id_total_digit'];
                $end = $out2[0]['invoice_id_last_name'];
                $dispatch_no_full = $this->Base->convert_no_to_max_digit($dispatch_no,$digit); 
                return $start.$dispatch_no_full.$end;
            }// if(!empty($out2))
        }//if(!empty($out1))
        
    }//function close




    //Dispatch search
    public function dispatch_serach_query($search)
    {
        $sql="
                SELECT 
                A.dispatch_id,A.customer_id,A.customer_schedule_id,A.entry_date,A.dispatch_no,A.type_of_bill,
                A.transport_mode,A.transport_id,A.vehicle_no,A.place_of_supply,A.transporter_name,
                A.lr_no,A.lr_date,A.eway_bill_no,A.driver_name,A.driver_phone,A.freight_type,
                A.payment_terms,A.tc_no,A.isexport,A.remarks,
                A.total,A.grandtotal,A.is_it_cancel,A.discount_offer,A.other_discount_per,A.discount,
                A.sgst_val,A.cgst_val,A.igst_val,A.roundoff,A.tds_per,A.tds_val,A.grandtotal2,
                C.name as cname, C.city as ccity, C.state as cstate, C.gst_no as cgst,
                C.telphone as cphone, C.whatsapp_no as cwa, C.email as cemail,
                C.con_name1 as ccon_name1, C.con_mob1 as ccon_mob1, C.con_email1 as ccon_email1,
                C.sales_person as csales_person

                FROM dispatch as A
                
                LEFT JOIN dispatch_details as B ON B.dispatch_id = A.dispatch_id
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                
                WHERE 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //Dispatch search
    public function dispatch_serach_group_customer_query($search)
    {
        $sql="
                SELECT 
                            
                sum(B.qty) as qty,
                C.name as cname,
                P.name as pname

                FROM  dispatch_details as B
                
                LEFT JOIN dispatch as A ON B.dispatch_id = A.dispatch_id
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                
                WHERE 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close








    ///------------------------------------------------------------------dispatch table
    //state wise sales
    public function state_wise_sales($from_date,$to_date)
    {
        $sql="  SELECT  C.state,sum(B.qty) as qty
                FROM  dispatch_details as B
                LEFT JOIN dispatch as A ON B.dispatch_id = A.dispatch_id
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE A.entry_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' and A.is_it_cancel=0  
                GROUP BY C.state  ORDER by C.state
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //company type sales
    public function company_type_wise_sales($from_date,$to_date)
    {
        $sql="  SELECT  C.type,sum(B.qty) as qty
                FROM  dispatch_details as B
                LEFT JOIN dispatch as A ON B.dispatch_id = A.dispatch_id
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE A.entry_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' and A.is_it_cancel=0  
                GROUP BY C.type  ORDER by C.type
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close





    ///------------------------------------------------------------------schedule table
    //state wise sales
    public function state_wise_sales_schedule($from_date,$to_date)
    {
        $sql="  SELECT  C.state,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty, sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
               
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY C.state  ORDER by C.state
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //company type sales
    public function company_type_wise_sales_schedule($from_date,$to_date)
    {
        $sql="  SELECT  C.type,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty,sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY C.type  ORDER by C.type
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //sales_person sales 
    public function sales_person_wise_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT  C.sales_person,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty,sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
        
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY C.sales_person  ORDER by C.sales_person
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //product sales 
    public function product_wise_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT  P.name as pname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty, sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY B.product_id  ORDER by P.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //all customers sales summary (regardless of customer type)
    public function all_customers_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT C.name as cname, COALESCE(NULLIF(C.type,''), '-') as ctype, COALESCE(NULLIF(C.state,''), '-') as state,
                sum(B.forecast_qty) as forecast_qty, sum(B.order_qty) as order_qty,
                sum(B.send_qty) as send_qty, sum(B.send_amt) as send_amt
                FROM customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id = B.customer_id
                WHERE B.from_date between '$from_date' and '$to_date' AND A.status='Active'
                GROUP BY B.customer_id ORDER BY sum(B.send_amt) DESC, sum(B.order_qty) DESC, C.name ASC
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //custmer sales 
    public function customer_wise_sales_from_schedule($from_date,$to_date,$type)
    {
        $sql="  SELECT  C.name as cname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty, sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice'  and C.type='$type'
                GROUP BY B.customer_id  ORDER by C.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

   

    


    //grade sales 
    public function grade_wise_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT  G.name as gname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty, sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                LEFT JOIN product_grade G ON G.id=B.product_grade
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY B.product_grade  ORDER by G.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //product_grade sales 
    public function product_grade_wise_sales_from_schedule_with_grade_id($grade_id,$from_date,$to_date)
    {
        $sql="  SELECT  P.name as pname,G.name as gname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty, sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                LEFT JOIN product_grade G ON G.id=B.product_grade
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice'  and B.product_grade='$grade_id'
                GROUP BY B.product_id,B.product_grade  ORDER by P.name,G.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


     //product_grade sales 
     public function product_grade_wise_sales_from_schedule($from_date,$to_date)
     {
         $sql="  SELECT  P.name as pname,G.name as gname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                
                 FROM  customer_schedule_details as B
                 LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                 LEFT JOIN customer C ON C.id=B.customer_id
                 LEFT JOIN product P ON P.product_id=B.product_id
                 LEFT JOIN product_grade G ON G.id=B.product_grade
                 WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                 GROUP BY B.product_id,B.product_grade  ORDER by P.name,G.name
             ";
         $query = $this->db->query($sql);
         return $query->result_array();
     }//function close


    //product_grade sales 
    public function grade_product_wise_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT  P.name as pname,G.name as gname,sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty,sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                LEFT JOIN product_grade G ON G.id=B.product_grade
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY B.product_grade,B.product_id  ORDER by G.name,P.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    //product_grade sales 
    public function sscp_wise_sales_from_schedule($from_date,$to_date)
    {
        $sql="  SELECT C.sales_person,C.state,C.name as cname,P.name as pname,G.name as gname,
                sum(B.forecast_qty) as forecast_qty,sum(B.order_qty) as order_qty,sum(B.send_qty) as send_qty,sum(B.send_qty) as send_qty,sum(B.send_amt) as send_amt,P.size
                FROM  customer_schedule_details as B
                LEFT JOIN customer_schedule as A ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id=B.customer_id
                LEFT JOIN product P ON P.product_id=B.product_id
                LEFT JOIN product_grade G ON G.id=B.product_grade
                WHERE B.from_date between '$from_date' and '$to_date'  and  A.type_of_bill='Tax Invoice' 
                GROUP BY C.sales_person,C.state,B.customer_id,B.product_id,B.product_grade  ORDER by C.sales_person,C.state,C.name,P.name,G.name
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close




























    
    public function get_total_product_sale_in_rs($data,$from_date,$to_date)
	{
        $sql="  SELECT sum(total) as total_rs,sum(grandtotal2) as grand_total_rs
                FROM dispatch 
                WHERE  entry_date between '$from_date' and '$to_date' and  type_of_bill='Tax Invoice' and is_it_cancel = '0' ";
        $query = $this->db->query($sql);
        return $res = $query->result_array();
    }//function close



































   


    //----------------------------------------------------DISPATCH print
    public function get_customer_month_schedule_vs_supply($customer_id, $ref_date = '')
    {
        $cid = intval($customer_id);
        if ($cid <= 0) {
            return array('month_label' => '', 'rows' => array());
        }
        $ts = ($ref_date !== '' && $ref_date !== '0000-00-00') ? strtotime($ref_date) : time();
        if (!$ts) $ts = time();
        $m_start = date('Y-m-01', $ts);
        $m_end   = date('Y-m-t', $ts);
        $m_label = date('F Y', $ts);

        $where = " AND B.status = 'Active' AND B.customer_id = {$cid} AND (B.customer_po_date BETWEEN '{$m_start}' AND '{$m_end}' OR A.to_date BETWEEN '{$m_start}' AND '{$m_end}') ORDER BY B.customer_po_date ASC, B.schedule_id ASC, A.details_id ASC ";
        $rows = $this->schedule_serach_query2($where);
        if (empty($rows)) {
            $m_label = 'Active Orders';
            $where_fb = " AND B.status = 'Active' AND B.customer_id = {$cid} ORDER BY B.customer_po_date DESC, B.schedule_id DESC, A.details_id ASC ";
            $rows = $this->schedule_serach_query2($where_fb);
        }
        return array('month_label' => $m_label, 'rows' => $rows);
    }

    public function render_dispatch_print_html($id, $opts = array())
    {
        $id = intval($id);
        if ($id <= 0) return '';

        $result['res2'] = $this->Dispatchmodel->get_customer_dispatch_data_with_id($id);
        if (empty($result['res2'])) return '';

        $customer_id = intval($result['res2'][0]['customer_id']);
        $result['cust'] = $this->Customermodel->get_customer_with_id($customer_id);

        // Enriched dispatch items with Product, Grade, Customer PO & Customer-specific item alias
        $result['res3'] = $this->db->query("
            SELECT D.*,
                   COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
                   COALESCE(P.details, '') AS product_details,
                   P.size AS product_size,
                   CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED) AS grade_id,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(S.customer_po, '') AS customer_po,
                   S.customer_po_date
            FROM dispatch_details D
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN customer_schedule_details SD ON SD.details_id = D.customer_schedule_details_id
            LEFT JOIN customer_schedule S ON S.schedule_id = D.customer_schedule_id
            LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
            WHERE D.dispatch_id = ?
            ORDER BY D.dispatch_details_id ASC
        ", array($id))->result_array();

        // Active company strictly from company table matching session company_id
        $company_id = intval($this->session->userdata('company_id'));
        $comp = ($company_id > 0) ? $this->db->get_where('company', array('company_id' => $company_id))->row_array() : array();
        if (empty($comp)) {
            $comp = $this->db->get_where('company', array('prime_company' => 1))->row_array();
        }
        $result['company'] = !empty($comp) ? $comp : array();

        // Auto-build Mill Test Certificate (TC) dataset per dispatched FG item
        $result['tc_items'] = $this->build_dispatch_tc_items($id, $customer_id, $result['res3']);

        $email_mode = !empty($opts['email_mode']);
        $result['email_mode']       = $email_mode;
        $result['email_intro_note'] = isset($opts['intro_note']) ? (string)$opts['intro_note'] : '';
        $result['inc_invoice']      = isset($opts['inc_invoice']) ? (bool)$opts['inc_invoice'] : true;
        $result['inc_schedule']     = isset($opts['inc_schedule']) ? (bool)$opts['inc_schedule'] : false;
        $result['inc_bobbins']      = isset($opts['inc_bobbins']) ? (bool)$opts['inc_bobbins'] : false;
        $result['inc_tc']           = isset($opts['inc_tc']) ? (bool)$opts['inc_tc'] : false;
        $result['inc_packing']      = isset($opts['inc_packing']) ? (bool)$opts['inc_packing'] : false;

        if ($email_mode && $result['inc_schedule']) {
            $sch = $this->get_customer_month_schedule_vs_supply($customer_id, (string)($result['res2'][0]['entry_date'] ?? ''));
            $result['schedule_vs_supply_rows']  = $sch['rows'];
            $result['schedule_month_label']     = $sch['month_label'];
        } else {
            $result['schedule_vs_supply_rows']  = array();
            $result['schedule_month_label']     = '';
        }

        return $this->load->view('dispatch/dispatch/print', $result, true);
    }

    public function print_dispatch($id)
	{
		$id = intval($id);
		if ($id > 0) {
            $html = $this->render_dispatch_print_html($id, array('email_mode' => false));
            if ($html === '') {
                echo '<h3 style="font-family:sans-serif;padding:24px;color:#dc2626;">Dispatch Invoice #' . $id . ' not found.</h3>';
                return;
            }
            echo $html;
        }
    }//function close

    private function build_dispatch_tc_items($dispatch_id, $customer_id, $dispatch_rows)
    {
        $this->load->model('Qcmodel');
        $presets = $this->Qcmodel->get_rm_grade_presets();
        $tc_items = array();

        // Pre-fetch all QC spools linked to this dispatch
        $all_sp_ids = array();
        foreach ($dispatch_rows as $dr) {
            if (!empty($dr['spool_ids'])) {
                foreach (explode(',', (string)$dr['spool_ids']) as $sid_r) {
                    $si = intval(trim($sid_r));
                    if ($si > 0) $all_sp_ids[$si] = $si;
                }
            }
        }
        $conds = array("T.dispatch_id = " . intval($dispatch_id));
        if (!empty($all_sp_ids)) $conds[] = "T.id IN (" . implode(',', $all_sp_ids) . ")";
        $spools_all = $this->db->query("
            SELECT T.*, L.qc_batch_no, L.entry_date AS qc_date, L.construction, L.material_type, L.finish_size AS nom_size,
                   L.product_id AS log_product_id, L.product_grade AS log_grade_id, L.qc_batch_no AS log_heat_no
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            WHERE (" . implode(' OR ', $conds) . ")
            ORDER BY T.id ASC
        ")->result_array();

        $spools_by_id = array();
        foreach ($spools_all as $sp) {
            $spools_by_id[intval($sp['id'])] = $sp;
        }

        foreach ($dispatch_rows as $dr) {
            $pid   = intval($dr['product_id']);
            $gid   = intval(isset($dr['grade_id']) ? $dr['grade_id'] : 0);
            $pname = trim((string)$dr['product_name']);
            $gname = trim((string)$dr['grade_name']);
            $mat   = (stripos($pname, 'SS') !== false || strtoupper($gname) === 'G304') ? 'SS' : 'GI';

            // Match construction from product name e.g. "(1x19)", "(3x9)", "(7x7)"
            $cons = '';
            if (preg_match('/\(([^)]+)\)/', $pname, $cm)) {
                $cons = str_replace(array(' ', '*'), array('', 'x'), trim($cm[1]));
            }
            $nom_dia = floatval(isset($dr['product_size']) ? $dr['product_size'] : 0);
            if ($nom_dia <= 0 && preg_match('/(\d+\.\d+)/', $pname, $dm)) {
                $nom_dia = floatval($dm[1]);
            }

            // Collect spools for this specific dispatch line
            $item_spools = array();
            $seen_sp = array();
            if (!empty($dr['spool_ids'])) {
                foreach (explode(',', (string)$dr['spool_ids']) as $sid_r) {
                    $si = intval(trim($sid_r));
                    if ($si > 0 && isset($spools_by_id[$si]) && !isset($seen_sp[$si])) {
                        $item_spools[] = $spools_by_id[$si];
                        $seen_sp[$si] = true;
                    }
                }
            }
            if (empty($item_spools)) {
                foreach ($spools_all as $sp) {
                    $sid_i = intval($sp['id']);
                    if (intval($sp['dispatch_details_id']) === intval($dr['dispatch_details_id']) && !isset($seen_sp[$sid_i])) {
                        $item_spools[] = $sp;
                        $seen_sp[$sid_i] = true;
                    }
                }
            }
            usort($item_spools, function($a, $b) {
                $c = strnatcasecmp((string)$a['coil_no'], (string)$b['coil_no']);
                return ($c !== 0) ? $c : (intval($a['id']) - intval($b['id']));
            });
            if ($cons === '' && !empty($item_spools[0]['construction'])) $cons = $item_spools[0]['construction'];
            if ($gid <= 0 && !empty($item_spools[0]['log_grade_id'])) {
                $gid = intval($item_spools[0]['log_grade_id']);
                if ($gname === '' && $gid > 0) {
                    $gr_fb = $this->db->select('name')->get_where('product_grade', array('id' => $gid))->row_array();
                    if (!empty($gr_fb['name'])) $gname = trim((string)$gr_fb['name']);
                }
                if (strtoupper($gname) === 'G304') $mat = 'SS';
            }

            // 1. Applicable FG Spec (Customer External Override > Internal Factory Standard)
            $spec = null;
            if ($pid > 0 && $gid > 0) {
                $spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_id = ? AND product_grade = ? AND status = 'Active' LIMIT 1", array($pid, $gid))->row_array();
            }
            if (empty($spec) && $pid > 0) {
                $spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_id = ? AND status = 'Active' LIMIT 1", array($pid))->row_array();
            }
            $spec_source = 'Internal Factory Standard';
            $spec_ref    = !empty($spec['ref_standard']) ? $spec['ref_standard'] : ($mat === 'SS' ? 'ASTM A1023 / IS Standard' : 'IS 1835 / IS 2266');
            $use_spec    = $spec;
            if (!empty($spec) && $customer_id > 0) {
                $cext = $this->db->query("SELECT * FROM qc_spec1_customer WHERE spec_id = ? AND party_type = 'Customer' AND customer_id = ? AND status = 'Active' LIMIT 1", array(intval($spec['id']), $customer_id))->row_array();
                if (!empty($cext)) {
                    $use_spec = array_merge($spec, $cext);
                    $spec_source = 'Customer Specific Standard';
                    if (!empty($cext['ref_standard'])) $spec_ref = $cext['ref_standard'];
                }
            }

            // 2. RM Chemical Composition — True Spool -> Production Entry -> RM Heat / BOM RM Wire -> Incoming RM QC Traceability!
            $rm_chem = null;
            $traced_heats = array();
            $traced_rm_pids = array();
            $sp_prod_ids = array();
            foreach ($item_spools as $isp) {
                $pe_id = intval($isp['prod_entry_id'] ?? 0);
                if ($pe_id > 0) $sp_prod_ids[$pe_id] = $pe_id;
            }
            if (!empty($sp_prod_ids) && $this->db->table_exists('production_entry')) {
                $pe_rows = $this->db->query("
                    SELECT entry_id, plan_id, design_id, rm_heat_nos, bom_consumption_json
                    FROM production_entry
                    WHERE entry_id IN (" . implode(',', $sp_prod_ids) . ")
                ")->result_array();
                $fb_design_ids = array();
                $fb_plan_ids = array();
                foreach ($pe_rows as $per) {
                    foreach (explode(',', (string)($per['rm_heat_nos'] ?? '')) as $ht_tok) {
                        $ht_tok = trim($ht_tok);
                        if ($ht_tok !== '') $traced_heats[$ht_tok] = $ht_tok;
                    }
                    if (!empty($per['bom_consumption_json'])) {
                        $bom_arr = json_decode((string)$per['bom_consumption_json'], true);
                        if (is_array($bom_arr)) {
                            foreach ($bom_arr as $bmv) {
                                if (strtoupper((string)($bmv['action'] ?? '')) === 'SUB') {
                                    $b_pid = intval($bmv['product_id'] ?? 0);
                                    if ($b_pid > 0) $traced_rm_pids[$b_pid] = $b_pid;
                                    foreach (explode(',', (string)($bmv['heat_no'] ?? '')) as $b_ht) {
                                        $b_ht = trim($b_ht);
                                        if ($b_ht !== '') $traced_heats[$b_ht] = $b_ht;
                                    }
                                }
                            }
                        }
                    }
                    if (intval($per['design_id'] ?? 0) > 0) $fb_design_ids[intval($per['design_id'])] = intval($per['design_id']);
                    if (intval($per['plan_id'] ?? 0) > 0) $fb_plan_ids[intval($per['plan_id'])] = intval($per['plan_id']);
                }
                if (empty($traced_rm_pids) && !empty($fb_plan_ids) && $this->db->table_exists('production_plan')) {
                    $pl_rm = $this->db->query("SELECT in_product_id, design_id FROM production_plan WHERE plan_id IN (" . implode(',', $fb_plan_ids) . ")")->result_array();
                    foreach ($pl_rm as $plr) {
                        if (intval($plr['in_product_id'] ?? 0) > 0) $traced_rm_pids[intval($plr['in_product_id'])] = intval($plr['in_product_id']);
                        if (intval($plr['design_id'] ?? 0) > 0) $fb_design_ids[intval($plr['design_id'])] = intval($plr['design_id']);
                    }
                }
                if (empty($traced_rm_pids) && !empty($fb_design_ids)) {
                    $this->load->model('Productdesignmodel');
                    foreach ($fb_design_ids as $fdid) {
                        $exp_d = $this->Productdesignmodel->explode_design($fdid);
                        foreach (($exp_d['rm_breakdown'] ?? array()) as $rm_b) {
                            $res_b = $this->Productdesignmodel->resolve_rm_product(intval($rm_b['rm_product_id']), $mat, $rm_b['wire_dia_mm'], $gname, $rm_b['rm_name'], $gid);
                            $r_pid_b = !empty($res_b['product_id']) ? intval($res_b['product_id']) : intval($rm_b['rm_product_id']);
                            if ($r_pid_b > 0) $traced_rm_pids[$r_pid_b] = $r_pid_b;
                        }
                    }
                }
            }

            $chem_cols = "id, rm_qc_no, tc_no, tc_date, heat_no, chem_status, inspection_date,
                          c_min, c_max, c_obs, mn_min, mn_max, mn_obs, si_min, si_max, si_obs,
                          p_min, p_max, p_obs, s_min, s_max, s_obs, cr_min, cr_max, cr_obs, ni_min, ni_max, ni_obs";
            $has_rm_coils = $this->db->table_exists('qc_rm_inspection_coils');

            // Priority A: Exact RM Heat No. from Dispatched Spool's Production Run
            if (!empty($traced_heats) && $this->db->table_exists('qc_rm_inspection')) {
                $esc_h = array();
                foreach ($traced_heats as $th) $esc_h[] = $this->db->escape($th);
                $in_h_sql = implode(',', $esc_h);
                $c_match_sql = $has_rm_coils
                    ? " OR EXISTS (SELECT 1 FROM qc_rm_inspection_coils RC WHERE RC.rm_qc_id = qc_rm_inspection.id AND TRIM(RC.heat_no) IN ({$in_h_sql}))"
                    : "";
                $pid_pref_order = !empty($traced_rm_pids) ? "(CASE WHEN product_id IN (" . implode(',', $traced_rm_pids) . ") THEN 1 ELSE 0 END) DESC, " : "";
                $rm_chem = $this->db->query("
                    SELECT {$chem_cols}
                    FROM qc_rm_inspection
                    WHERE status = 'Active' AND overall_status != 'Reject'
                      AND (TRIM(heat_no) IN ({$in_h_sql}) {$c_match_sql})
                    ORDER BY {$pid_pref_order} inspection_date DESC, id DESC
                    LIMIT 1
                ")->row_array();
            }

            // Priority B: Exact BOM RM Wire product_id from Dispatched Spool's Production Run
            if (empty($rm_chem) && !empty($traced_rm_pids) && $this->db->table_exists('qc_rm_inspection')) {
                $rm_chem = $this->db->query("
                    SELECT {$chem_cols}
                    FROM qc_rm_inspection
                    WHERE status = 'Active' AND overall_status != 'Reject'
                      AND product_id IN (" . implode(',', $traced_rm_pids) . ")
                    ORDER BY inspection_date DESC, id DESC
                    LIMIT 1
                ")->row_array();
            }

            // Priority C: Fallback to Grade + Material
            if (empty($rm_chem) && $gid > 0 && $this->db->table_exists('qc_rm_inspection')) {
                $rm_chem = $this->db->query("
                    SELECT {$chem_cols}
                    FROM qc_rm_inspection
                    WHERE status = 'Active' AND grade_id = ? AND material_type = ? AND overall_status != 'Reject'
                    ORDER BY inspection_date DESC, id DESC
                    LIMIT 1
                ", array($gid, $mat))->row_array();
            }
            $chem_source = 'Incoming RM QC Lab Verified';
            $chem_data = array();
            if (!empty($rm_chem)) {
                if (trim((string)$rm_chem['heat_no']) === '' && $this->db->table_exists('qc_rm_inspection_coils')) {
                    $ch_rows = $this->db->query("
                        SELECT DISTINCT TRIM(heat_no) AS heat_no
                        FROM qc_rm_inspection_coils
                        WHERE rm_qc_id = ? AND heat_no IS NOT NULL AND TRIM(heat_no) != ''
                        ORDER BY id ASC
                        LIMIT 4
                    ", array(intval($rm_chem['id'])))->result_array();
                    $ch_list = array();
                    foreach ($ch_rows as $cr) $ch_list[] = $cr['heat_no'];
                    if (!empty($ch_list)) $rm_chem['heat_no'] = implode(', ', $ch_list);
                }
                $chem_data = $rm_chem;
                $chem_source = 'Verified via RM QC ' . $rm_chem['rm_qc_no'] . (!empty($rm_chem['heat_no']) ? (' • Heat: ' . $rm_chem['heat_no']) : '');
            } else {
                // Fallback to RM Spec in qc_spec1 or Grade preset
                $rm_spec = ($gid > 0) ? $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND product_grade = ? AND status = 'Active' LIMIT 1", array($gid))->row_array() : null;
                $gk = strtoupper($gname);
                $pr = isset($presets[$gk]) ? $presets[$gk] : ($mat === 'SS' ? $presets['G304'] : $presets['62A']);
                $chem_source = !empty($rm_spec) ? ('RM Grade Standard (' . $rm_spec['spec_code'] . ')') : ('Grade ' . ($gname ?: $mat) . ' Standard');
                $chem_data = array(
                    'rm_qc_no' => '', 'tc_no' => '', 'heat_no' => '', 'chem_status' => 'Conforms',
                    'c_min'  => !empty($rm_spec) && $rm_spec['c_min'] !== null ? $rm_spec['c_min'] : $pr['c_min'],
                    'c_max'  => !empty($rm_spec) && $rm_spec['c_max'] !== null ? $rm_spec['c_max'] : $pr['c_max'],
                    'c_obs'  => null,
                    'mn_min' => !empty($rm_spec) && $rm_spec['mn_min'] !== null ? $rm_spec['mn_min'] : $pr['mn_min'],
                    'mn_max' => !empty($rm_spec) && $rm_spec['mn_max'] !== null ? $rm_spec['mn_max'] : $pr['mn_max'],
                    'mn_obs' => null,
                    'si_min' => !empty($rm_spec) && $rm_spec['si_min'] !== null ? $rm_spec['si_min'] : $pr['si_min'],
                    'si_max' => !empty($rm_spec) && $rm_spec['si_max'] !== null ? $rm_spec['si_max'] : $pr['si_max'],
                    'si_obs' => null,
                    'p_min'  => !empty($rm_spec) && $rm_spec['p_min'] !== null ? $rm_spec['p_min'] : $pr['p_min'],
                    'p_max'  => !empty($rm_spec) && $rm_spec['p_max'] !== null ? $rm_spec['p_max'] : $pr['p_max'],
                    'p_obs'  => null,
                    's_min'  => !empty($rm_spec) && $rm_spec['s_min'] !== null ? $rm_spec['s_min'] : $pr['s_min'],
                    's_max'  => !empty($rm_spec) && $rm_spec['s_max'] !== null ? $rm_spec['s_max'] : $pr['s_max'],
                    's_obs'  => null,
                    'cr_min' => ($mat === 'SS') ? (!empty($rm_spec) && $rm_spec['cr_min'] !== null ? $rm_spec['cr_min'] : $pr['cr_min']) : null,
                    'cr_max' => ($mat === 'SS') ? (!empty($rm_spec) && $rm_spec['cr_max'] !== null ? $rm_spec['cr_max'] : $pr['cr_max']) : null,
                    'cr_obs' => null,
                    'ni_min' => ($mat === 'SS') ? (!empty($rm_spec) && $rm_spec['ni_min'] !== null ? $rm_spec['ni_min'] : $pr['ni_min']) : null,
                    'ni_max' => ($mat === 'SS') ? (!empty($rm_spec) && $rm_spec['ni_max'] !== null ? $rm_spec['ni_max'] : $pr['ni_max']) : null,
                    'ni_obs' => null,
                );
            }

            $tc_items[] = array(
                'row'         => $dr,
                'product_name'=> $pname,
                'grade_name'  => $gname,
                'material'    => $mat,
                'construction'=> $cons,
                'nominal_dia' => $nom_dia,
                'spec'        => $use_spec,
                'spec_source' => $spec_source,
                'spec_ref'    => $spec_ref,
                'chem'        => $chem_data,
                'chem_source' => $chem_source,
                'spools'      => $item_spools,
            );
        }
        return $tc_items;
    }



    public function mail_dispatch($id,$msg)
	{
        
        if($id>0)
		{
            $result['cust'] = $this->Customermodel->get_customer_with_id($id);
            $result['res2'] = $this->Dispatchmodel->get_customer_dispatch_data_with_id($id);
            $result['res3'] = $this->Dispatchmodel->get_customer_dispatch_details_data_with_id($id);
            //customer details
            $customer_id = $result['res2'][0]['customer_id'];
            $result['cust'] = $this->Customermodel->get_customer_with_id($customer_id);
            $customer_name = $result['cust'][0]['name'];
            $invoice_no =  $this->Dispatchmodel->get_next_bill_no_display($id);

            $body = $this->load->view('dispatch/dispatch/print',$result,true);
            
            if($msg == "New"){
                $subject ="$invoice_no : $customer_name";
                $body_top = " Dear Sir, <br> New Invoice Is created.<br><br> ";
            }
            elseif($msg == "Update"){
                $subject ="$invoice_no* Updated : $customer_name";
                $body_top = " Dear Sir, <br> This Invoice is updaed.<br><br> ";
            }
            else{
                $subject ="$invoice_no : $customer_name"; 
                $body_top = " Dear Sir, <br> New Invoice Is created.<br><br> ";
            }
            


            //schedule vs supply data
            $sch_vs_supp = 1; //data must come form company profile in future
            if($sch_vs_supp == 1)
            {
                $search_date1= date('Y-m-01');
                $search_date2= date('Y-m-t');
                $where ="  and B.customer_id='$customer_id' and A.from_date between '$search_date1' and '$search_date2'  GROUP BY A.details_id   ORDER by B.schedule_id DESC ";
                $result['res2'] = $this->Dispatchmodel->schedule_serach_query($where);
                $sch_vs_supp_data = $this->load->view('dispatch/schedule/show_table',$result,true);
            }
            else{
                $sch_vs_supp_data = "";
            }// if($sch_vs_supp == 1)


            $body_bottom = "<br><br> <h4>Thank You.</h4> <span style='color:red;'>This is system generated email. No need to reply.</span>";
            $body2 = $body_top.$body.'<br><br><h4>Schedule VS Supply Details</h4>'.$sch_vs_supp_data.$body_bottom;

            $tolist = explode(",",$this->Company->dispatch_email_list());
            if(!empty($tolist))
            {
                foreach($tolist as $to)
                {
                   $this->Base->send_mail($to,$subject,$body2);
                }
            }
            
		}
    }//function close
    

    
    




    //----------------------------------------------------DISPATCH DASHBOARD
    public function get_sch_vs_sup_chart($year,$month,$div_length)
	{
        $from_date = date("$year-$month-01");
        $to_date = $this->Base->get_last_full_date_of_month_ymd($month,$year);

        $out = $this->get_sch_vs_sup_qty('All',$from_date,$to_date);
        if(!empty($out[0]['order_qty'])){$order_qty = round($out[0]['order_qty'],2);}else{$order_qty =0;}
        if(!empty($out[0]['send_qty'])){$send_qty = round($out[0]['send_qty'],2);}else{$send_qty =0;}
        $per = $this->Base->get_per($order_qty,$send_qty);

        $from_date_last_month = $this->Base->get_last_full_date_of_lastmonth_fd_ymd($month,$year);
        $to_date_last_month = $this->Base->get_last_full_date_of_lastmonth_td_ymd($month,$year);
        $out = $this->get_sch_vs_sup_qty('All',$from_date_last_month,$to_date_last_month);
        if(!empty($out[0]['order_qty'])){$order_qty2 = round($out[0]['order_qty'],2);}else{$order_qty2 =0;}
        if(!empty($out[0]['send_qty'])){$send_qty2 = round($out[0]['send_qty'],2);}else{$send_qty2 =0;}

        ?>
            <div class="row mt-2">
                <div class="col-md-<?php echo $div_length;?> col-lg-12">
                    <div class="card mb-2 o-hidden">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <h5 class="t-font-bolder">Schedule VS Supply </h5><small class="text-muted">Current Month</small>
                                </div>
                                <div class="col-6 text-right">
                                    <h3 class="t-font-boldest"><?php echo $send_qty;?> / <?php echo $order_qty;?></h3><small class="text-muted">Last Month : <?php echo $send_qty2;?> / <?php echo $order_qty2;?></small>
                                </div>
                                <div class="col-12">
                                    <div class="progress mb-3">
                                        <div class="progress-bar progress-bar-striped bg-success" role="progressbar" style="width:<?php echo $per;?>%"  aria-valuenow="<?php echo $per;?>" aria-valuemin="0" aria-valuemax="100"><?php echo $per;?>%</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php
    }//function close

    //date wise sale chart
    public function date_wise_sale_chart_display($year,$month,$div_length)
    {
        $from_date = date("$year-$month-01");
        $to_date = $this->Base->get_last_full_date_of_month_ymd($month,$year);
        $label = $this->Base->get_day_no_on_month($month,$year);
        
        $name = "Sale";
        $data = array();
        foreach($label as $d)
        {
            $current_date = $this->Base->get_date_form_dayno_ymd($d,$month,$year);
            $sale_rs_array = $this->Dispatchmodel->get_total_product_sale_in_rs('',$current_date,$current_date);
            if(!empty($sale_rs_array[0]['grand_total_rs'])){$data[] = $sale_rs_array[0]['grand_total_rs'];}else{$data[] =0;}
        }
        
        //chart details
        $div_name = 'chart_k'.'1';
        $color_list = "#03A9F4";
        $this->Chartmodel->print_line_chart($div_name,'250',$color_list,$label,$data);
        ?>
            <div class="col-md-<?php echo $div_length;?>">
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="card-title" style="color:#03A9F4;">Invoice entry From Dispatch (Rs.)</div>
                            <div class="row">
                                <div class="col-md-2" style="height:300px; overflow:auto;">
                                    <table class="table">
                                        <thead class="thead-light">
                                            <tr>
                                                <th scope="col">Date</th>
                                                <th scope="col">Sales</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                                $i=0;$total = array();
                                                foreach($data as $d)
                                                {
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $label[$i].'-'.$month.'-'.$year;?></td>
                                                        <td class=" font-weight-bold" style="color:#03A9F4;"><?php echo $total[] = $d;?></td>
                                                    </tr>
                                                    <?php
                                                $i++;
                                                }
                                            ?>
                                        </tbody>
                                        <tfooter class="thead-light">
                                            <tr>
                                                <th scope="col">Total</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total));}?></th>
                                            </tr>
                                            <tr>
                                                <th scope="col">Avg</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total)/count($total));}?></th>
                                            </tr>
                                        </tfooter>
                                    </table>
                                </div>
                                <div class="col-md-10">
                                    <div id="<?php echo $div_name;?>" style="height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <?php
    }//function close


    //date wise sale chart
    public function date_wise_sale_chart_display_via_account($year,$month,$div_length)
    {
        $from_date = date("$year-$month-01");
        $to_date = $this->Base->get_last_full_date_of_month_ymd($month,$year);
        $label = $this->Base->get_day_no_on_month($month,$year);
        
        $name = "Sale";
        $data = array();
        foreach($label as $d)
        {
            $current_date = $this->Base->get_date_form_dayno_ymd($d,$month,$year);
            $sale_rs_array = $this->Customermodel->get_total_debit_amount_in_rs_datewise('',$current_date,$current_date);
            if(!empty($sale_rs_array[0]['total_rs'])){$data[] = round($sale_rs_array[0]['total_rs']);}else{$data[] =0;}
        }
        
        //chart details
        $div_name = 'chart_k1'.'1';
        $color_list = "green";
        $this->Chartmodel->print_line_chart($div_name,'250',$color_list,$label,$data);
        ?>
            <div class="col-md-<?php echo $div_length;?>">
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="card-title" style="color:#03A9F4;">Invoice entry From Account (Rs.)</div>
                            <div class="row">
                                <div class="col-md-2" style="height:300px; overflow:auto;">
                                    <table class="table">
                                        <thead class="thead-light">
                                            <tr>
                                                <th scope="col">Date</th>
                                                <th scope="col">Sales</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                                $i=0;$total = array();
                                                foreach($data as $d)
                                                {
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $label[$i].'-'.$month.'-'.$year;?></td>
                                                        <td class=" font-weight-bold" style="color:#03A9F4;"><?php echo $total[] = $d;?></td>
                                                    </tr>
                                                    <?php
                                                $i++;
                                                }
                                            ?>
                                        </tbody>
                                        <tfooter class="thead-light">
                                            <tr>
                                                <th scope="col">Total</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total));}?></th>
                                            </tr>
                                            <tr>
                                                <th scope="col">Avg</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total)/count($total));}?></th>
                                            </tr>
                                        </tfooter>
                                    </table>
                                </div>
                                <div class="col-md-10">
                                    <div id="<?php echo $div_name;?>" style="height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <?php
    }//function close


    //date wise amt rec
    public function date_wise_amt_rec_chart_display_via_account($year,$month,$div_length)
    {
        $from_date = date("$year-$month-01");
        $to_date = $this->Base->get_last_full_date_of_month_ymd($month,$year);
        $label = $this->Base->get_day_no_on_month($month,$year);
        
        $name = "Sale";
        $data = array();
        foreach($label as $d)
        {
            $current_date = $this->Base->get_date_form_dayno_ymd($d,$month,$year);
            $sale_rs_array = $this->Customermodel->get_total_credit_amount_in_rs_datewise('',$current_date,$current_date);
            if(!empty($sale_rs_array[0]['total_rs'])){$data[] = round($sale_rs_array[0]['total_rs']);}else{$data[] =0;}
        }
        
        //chart details
        $div_name = 'chart_k2'.'1';
        $color_list = "red";
        $this->Chartmodel->print_line_chart($div_name,'250',$color_list,$label,$data);
        ?>
            <div class="col-md-<?php echo $div_length;?>">
                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="card-title" style="color:#03A9F4;">Payment Receive date wise (Rs.) (Testing)</div>
                            <div class="row">
                                <div class="col-md-2" style="height:300px; overflow:auto;">
                                    <table class="table">
                                        <thead class="thead-light">
                                            <tr>
                                                <th scope="col">Date</th>
                                                <th scope="col">Sales</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                                $i=0;$total = array();
                                                foreach($data as $d)
                                                {
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $label[$i].'-'.$month.'-'.$year;?></td>
                                                        <td class=" font-weight-bold" style="color:#03A9F4;"><?php echo $total[] = $d;?></td>
                                                    </tr>
                                                    <?php
                                                $i++;
                                                }
                                            ?>
                                        </tbody>
                                        <tfooter class="thead-light">
                                            <tr>
                                                <th scope="col">Total</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total));}?></th>
                                            </tr>
                                            <tr>
                                                <th scope="col">Avg</th>
                                                <th scope="col"><?php if(!empty($total)){ echo round(array_sum($total)/count($total));}?></th>
                                            </tr>
                                        </tfooter>
                                    </table>
                                </div>
                                <div class="col-md-10">
                                    <div id="<?php echo $div_name;?>" style="height: 200px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
        <?php
    }//function close




}//class close



