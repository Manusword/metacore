<?php 
    // Get difference of days
    $today_date = date('Y-m-d');
    $last_day_month = date("Y-m-t", strtotime($today_date));
    $date1 = new DateTime($today_date);
    $date2 = new DateTime($last_day_month);
    $interval = $date1->diff($date2);
    $dateDifference = $interval->days;

    // Group details by schedule_id and build Customer / Product summaries
    $schedules = [];
    $customer_summary = [];
    $product_summary = [];

    if (!empty($res2)) {
        foreach ($res2 as $row) {
            $sch_id = $row['schedule_id'];
            if (!isset($schedules[$sch_id])) {
                $schedules[$sch_id] = [
                    'schedule_id' => $sch_id,
                    'customer_po' => $row['customer_po'],
                    'customer_po_date' => $row['customer_po_date'],
                    'customer_id' => $row['customer_id'],
                    'cname' => $row['cname'],
                    'actual_month' => $row['actual_month'],
                    'from_date' => $row['from_date'],
                    'to_date' => $row['to_date'],
                    'header_plan_remarks' => $row['header_plan_remarks'],
                    'details' => []
                ];
            }
            $schedules[$sch_id]['details'][] = $row;

            // Customer Wise aggregation
            $c_id = $row['customer_id'];
            if (!isset($customer_summary[$c_id])) {
                $customer_summary[$c_id] = [
                    'cname' => $row['cname'],
                    'order_qty' => 0.0,
                    'amt' => 0.0,
                    'send_qty' => 0.0,
                    'rem_qty' => 0.0
                ];
            }
            $qty_val = (float)$row['order_qty'];
            $send_qty_val = (float)$row['send_qty'];
            $rem_qty_val = $qty_val - $send_qty_val;
            if ($rem_qty_val < 0) $rem_qty_val = 0.0;

            $customer_summary[$c_id]['order_qty'] += $qty_val;
            $customer_summary[$c_id]['amt'] += (float)$row['amt'];
            $customer_summary[$c_id]['send_qty'] += $send_qty_val;
            $customer_summary[$c_id]['rem_qty'] += $rem_qty_val;

            // Product & Grade Wise aggregation
            $p_g_key = $row['product_id'] . '_' . $row['product_grade'];
            if (!isset($product_summary[$p_g_key])) {
                $product_summary[$p_g_key] = [
                    'product_id' => $row['product_id'],
                    'grade_id' => $row['product_grade'],
                    'pname' => $row['pname'],
                    'grade_name' => $row['grade_name'],
                    'order_qty' => 0.0,
                    'amt' => 0.0,
                    'send_qty' => 0.0,
                    'rem_qty' => 0.0
                ];
            }
            $product_summary[$p_g_key]['order_qty'] += $qty_val;
            $product_summary[$p_g_key]['amt'] += (float)$row['amt'];
            $product_summary[$p_g_key]['send_qty'] += $send_qty_val;
            $product_summary[$p_g_key]['rem_qty'] += $rem_qty_val;
        }
    }

    // Cache customer limit checks to minimize DB requests
    $limit_cache = [];

    // Pre-fetch all production plans, entries, and FG stocks to avoid loops of queries
    $plan_map = [];
    $plans_data = $this->db->select('out_product_id, grade_id, SUM(target_qty) as total_qty')
                           ->group_by('out_product_id, grade_id')
                           ->get('production_plan')
                           ->result_array();
    foreach ($plans_data as $p_row) {
        $plan_map[$p_row['out_product_id'] . '_' . $p_row['grade_id']] = (float)$p_row['total_qty'];
    }

    $prod_map = [];
    $prods_raw = $this->db->query("
        SELECT P.out_product_id, P.grade_id, SUM(E.total_qty) as total_qty
        FROM production_entry AS E
        LEFT JOIN production_plan AS P ON P.plan_id = E.plan_id
        WHERE P.out_product_id IS NOT NULL AND P.grade_id IS NOT NULL
        GROUP BY P.out_product_id, P.grade_id
    ")->result_array();
    foreach ($prods_raw as $p_row) {
        $prod_map[$p_row['out_product_id'] . '_' . $p_row['grade_id']] = (float)$p_row['total_qty'];
    }

    $fg_map = [];
    $fg_data = $this->db->select('product_id, grade_id, SUM(weight) as total_weight')
                        ->where('stock_dept', 'FG')
                        ->group_by('product_id, grade_id')
                        ->get('stock')
                        ->result_array();
    foreach ($fg_data as $f_row) {
        $fg_map[$f_row['product_id'] . '_' . $f_row['grade_id']] = (float)$f_row['total_weight'];
    }

    // Pre-fetch: out_product+grade → ALL in_products (RMs) mapping from production_plan
    // Key = out_product_id_grade_id, Value = array of RMs (each with plan_qty, produced_qty)
    $rm_product_map = []; // [key] => [ [in_product_id, rm_name, plan_qty, produced_qty], ... ]
    $rm_plan_rows = $this->db->query("
        SELECT
            PP.out_product_id,
            PP.grade_id,
            PP.in_product_id,
            B.name   AS rm_name,
            B.size   AS rm_size,
            SUM(PP.target_qty)   AS plan_qty,
            SUM(PP.produced_qty) AS produced_qty
        FROM production_plan PP
        LEFT JOIN product B ON B.product_id = PP.in_product_id
        WHERE PP.out_product_id IS NOT NULL
          AND PP.grade_id IS NOT NULL
          AND PP.in_product_id IS NOT NULL
        GROUP BY PP.out_product_id, PP.grade_id, PP.in_product_id
        ORDER BY produced_qty DESC
    ")->result_array();
    foreach ($rm_plan_rows as $r) {
        $key = $r['out_product_id'] . '_' . $r['grade_id'];
        if (!isset($rm_product_map[$key])) {
            $rm_product_map[$key] = [];
        }
        $rm_product_map[$key][] = [
            'in_product_id' => $r['in_product_id'],
            'rm_name'       => $r['rm_name'] . ($r['rm_size'] ? ' (' . $r['rm_size'] . ')' : ''),
            'plan_qty'      => (float)$r['plan_qty'],
            'produced_qty'  => (float)$r['produced_qty'],
        ];
    }

    // RM quality history: out_product+grade+in_product → avg actual_size, avg UTS, avg breaking_load, total produced
    // From production_spool_details → production_entry → production_plan (last 12 months)
    $rm_quality_map = []; // [out_pid_gid_in_pid] => [avg_size, avg_uts, avg_bl, total_qty, run_count]
    $rm_quality_rows = $this->db->query("
        SELECT
            PP.out_product_id,
            PP.grade_id,
            PP.in_product_id,
            COUNT(DISTINCT E.entry_id)            AS run_count,
            SUM(E.total_qty)                      AS total_produced,
            AVG(NULLIF(SD.actual_size, ''))        AS avg_actual_size,
            AVG(NULLIF(CAST(SD.uts AS DECIMAL(10,2)), 0)) AS avg_uts,
            AVG(NULLIF(CAST(SD.breaking_load AS DECIMAL(10,2)), 0)) AS avg_bl
        FROM production_spool_details SD
        INNER JOIN production_entry E ON E.entry_id = SD.entry_id
        INNER JOIN production_plan PP ON PP.plan_id = E.plan_id
        WHERE E.entry_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
          AND PP.out_product_id IS NOT NULL
        GROUP BY PP.out_product_id, PP.grade_id, PP.in_product_id
    ")->result_array();
    foreach ($rm_quality_rows as $r) {
        $qkey = $r['out_product_id'] . '_' . $r['grade_id'] . '_' . $r['in_product_id'];
        $rm_quality_map[$qkey] = [
            'run_count'       => (int)$r['run_count'],
            'total_produced'  => (float)$r['total_produced'],
            'avg_actual_size' => $r['avg_actual_size'] !== null ? round((float)$r['avg_actual_size'], 4) : null,
            'avg_uts'         => $r['avg_uts']  !== null ? round((float)$r['avg_uts'], 2)  : null,
            'avg_bl'          => $r['avg_bl']   !== null ? round((float)$r['avg_bl'], 2)   : null,
        ];
    }

    // Pre-fetch: RM stock (product_stock table) and WIP stock (stock table, dept=WIP)
    $rm_stock_map = []; // product_id → qty from product_stock
    $rm_stock_rows = $this->db->query("
        SELECT product_id, SUM(recive_stock_level) as qty FROM product_stock GROUP BY product_id
    ")->result_array();
    foreach ($rm_stock_rows as $r) {
        $rm_stock_map[$r['product_id']] = (float)$r['qty'];
    }

    $wip_stock_map = []; // product_id → qty from stock where dept=WIP
    $wip_stock_rows = $this->db->select('product_id, SUM(weight) as qty')
                               ->where('stock_dept', 'WIP')
                               ->group_by('product_id')
                               ->get('stock')
                               ->result_array();
    foreach ($wip_stock_rows as $r) {
        $wip_stock_map[$r['product_id']] = (float)$r['qty'];
    }

    // Pre-fetch: PO status map — product_id → list of open POs with rem qty > 0
    // Key = product_id, Value = array of PO rows
    $po_status_map = []; // [product_id] => [ {po_no, po_date, supplier, po_qty, recv_qty, rem_qty}, ... ]
    $po_rows = $this->db->query("
        SELECT
            PED.product_id,
            PE.po_no,
            PE.po_date,
            PE.s_name       AS supplier_name,
            CAST(PED.qunt    AS DECIMAL(12,2)) AS po_qty,
            CAST(COALESCE(NULLIF(PED.rev_qunt,''), '0') AS DECIMAL(12,2)) AS recv_qty,
            (CAST(PED.qunt AS DECIMAL(12,2)) - CAST(COALESCE(NULLIF(PED.rev_qunt,''), '0') AS DECIMAL(12,2))) AS rem_qty,
            PE.stage
        FROM po_entry_details PED
        INNER JOIN po_entry PE ON PE.po_id = PED.po_entry_id
        WHERE PE.stage IN ('4', '5', '6', '7')
          AND PED.product_id IS NOT NULL
        ORDER BY PE.po_date DESC
    ")->result_array();
    foreach ($po_rows as $r) {
        $pid = $r['product_id'];
        if (!isset($po_status_map[$pid])) {
            $po_status_map[$pid] = [];
        }
        $po_status_map[$pid][] = [
            'po_no'         => $r['po_no'],
            'po_date'       => $r['po_date'],
            'supplier_name' => $r['supplier_name'],
            'po_qty'        => (float)$r['po_qty'],
            'recv_qty'      => (float)$r['recv_qty'],
            'rem_qty'       => (float)$r['rem_qty'],
            'stage'         => $r['stage'],
        ];
    }

    // Pre-fetch: Store Issue (indent_store_req) — product_id → total issued qty
    // issuequnt = actual qty issued from store
    $store_issue_map = []; // [product_id] => total_issued
    $issue_rows = $this->db->query("
        SELECT ISD.product_id, SUM(CAST(COALESCE(NULLIF(ISD.issuequnt,''), '0') AS DECIMAL(12,2))) AS total_issued
        FROM indent_store_req_details ISD
        INNER JOIN indent_store_req ISR ON ISR.indent_store_req_id = ISD.indent_store_req_id
        WHERE ISR.stage >= 2
          AND (ISR.issue_type IS NULL OR ISR.issue_type = 'RM')
        GROUP BY ISD.product_id
    ")->result_array();
    foreach ($issue_rows as $r) {
        $store_issue_map[$r['product_id']] = (float)$r['total_issued'];
    }
?>




<style>
    /* Table Responsive & Layout Style overrides */
    .table-responsive {
        border: 1px solid #444444 !important;
        background-color: #1e1e1e !important;
        border-radius: 8px !important;
        padding: 10px !important;
        margin-top: 15px !important;
    }
    #printed_table {
        background-color: #222222 !important;
        color: #cbd5e1 !important;
        border-collapse: collapse !important;
        width: 100% !important;
    }
    #printed_table th {
        background-color: #303030 !important;
        color: #ffffff !important;
        border: 1px solid #444444 !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        font-size: 11px !important;
        padding: 10px !important;
    }
    #printed_table td {
        border: 1px solid #334155 !important;
        padding: 8px !important;
        font-size: 12px !important;
        vertical-align: middle !important;
    }
    
    /* Nesting Table Style */
    .nested-table th {
        background-color: #2a2a2a !important;
        color: #f8fafc !important;
        border: 1px solid #444444 !important;
        font-size: 11px !important;
        padding: 6px !important;
    }
    .nested-table td {
        background-color: #262626 !important;
        color: #cbd5e1 !important;
        border: 1px solid #3a3a3a !important;
        padding: 6px !important;
        font-size: 11px !important;
    }

    /* Badge & Text Styles */
    .badge-f {
        background-color: #10b981 !important;
        color: #ffffff !important;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-weight: bold !important;
        font-size: 10px !important;
    }
    .badge-r {
        background-color: #ef4444 !important;
        color: #ffffff !important;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-weight: bold !important;
        font-size: 10px !important;
    }
    
    .btn-edit {
        background-color: #d97706 !important;
        color: #ffffff !important;
        border: none !important;
        padding: 4px 8px !important;
        border-radius: 4px !important;
        font-size: 11px !important;
        margin-left: 5px !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .btn-edit:hover {
        background-color: #b45309 !important;
    }
    
    .progress-container {
        width: 100% !important;
        background-color: #475569 !important;
        border-radius: 4px !important;
        overflow: hidden !important;
        height: 8px !important;
    }
    .progress-bar-fill {
        background-color: #10b981 !important;
        height: 100% !important;
    }

    .remarks-textarea {
        background-color: #111827 !important;
        color: #cbd5e1 !important;
        border: 1px solid #4b5563 !important;
        border-radius: 4px !important;
        padding: 4px !important;
        font-size: 11px !important;
        resize: vertical !important;
    }
    .remarks-textarea:focus {
        border-color: #3b82f6 !important;
        outline: none !important;
    }

    .summary-title {
        color: #ffffff !important;
        font-weight: bold !important;
        font-size: 14px !important;
        margin-top: 25px !important;
        margin-bottom: 8px !important;
        text-transform: uppercase !important;
        border-bottom: 2px solid #059669 !important;
        padding-bottom: 4px !important;
    }
</style>

<div class="table-responsive">
    <table class="table" id="printed_table">
        <thead>
            <tr>
                <th style="width: 80px;">Action</th>
                <th style="width: 200px;">Work Order</th>
                <th style="width: 250px;">Customer</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
            <?php 
                $i = 1;
                $grand_forecast = [];
                $grand_qty = [];
                $grand_total_amt = [];
                $grand_send_qty = [];
                $grand_send_amt = [];
                $grand_rem_qty = [];

                foreach($schedules as $sch) {
                    $customer_id = $sch['customer_id'];
                    $sch_id = $sch['schedule_id'];

                    // Cache check for customer limit status to speed up page load
                    if (!isset($limit_cache[$customer_id])) {
                        $limit_cache[$customer_id] = $this->Customermodel->get_customer_amt_limtit_status($customer_id);
                    }
                    $limit_status = $limit_cache[$customer_id];

                    // Check if all details have been fully sent
                    $is_full_sent = true;
                    foreach ($sch['details'] as $det) {
                        if ($det['stage'] != '1') {
                            $is_full_sent = false;
                            break;
                        }
                    }
            ?>
                <tr>
                    <td class="text-center">
                        <span class="d-block mb-1"><?php echo $i; ?>.</span>
                        <?php if ($is_full_sent) { ?>
                            <span class="badge-f" title="Full quantity sent">F</span>
                        <?php } else { ?>
                            <span class="badge-r" title="Remaining quantity left to send">R</span>
                        <?php } ?>
                        <br/><br/>
                        <a href="<?php echo base_url(); ?>index.php/Welcome/home?Dispatch/add_schedule/<?php echo $sch_id; ?>" target="_blank" class="btn-edit" title="Edit Schedule">
                            <i class="nav-icon i-Pen-2"></i>
                        </a>
                    </td>

                    <td>
                        <div style="font-size: 11px; line-height: 1.5;">
                            <strong style="color: #94a3b8;">Work Order No:</strong> <span style="color: #ffffff; font-weight: bold;"><?php echo htmlspecialchars($sch['customer_po']); ?></span>
                            <br/>
                            <strong style="color: #94a3b8;">Actual Month:</strong> <span style="color: #60a5fa; font-weight: bold;"><?php echo htmlspecialchars($sch['actual_month']); ?></span>
                        </div>
                        <br/>
                        <div style="font-size: 11px; color: #94a3b8; line-height: 1.4;">
                            <strong>From:</strong> <?php echo $this->Base->change_date_dmy($sch['from_date']); ?><br/>
                            <strong>To:</strong> <?php echo $this->Base->change_date_dmy($sch['to_date']); ?>
                        </div>
                    </td>

                    <td>
                        <div style="font-weight: 600; color: #ffffff; font-size: 13px;"><?php echo htmlspecialchars($sch['cname']); ?></div>
                        <?php 
                            $first_detail = $sch['details'][0] ?? [];
                            $mobile = $first_detail['telphone'] ?? '';
                            $email = $first_detail['email'] ?? '';
                            if (!empty($mobile) || !empty($email)) {
                                echo '<div style="font-size: 11px; margin-top: 5px; color: #cbd5e1; line-height: 1.4;">';
                                if (!empty($mobile)) echo '<strong>Mob:</strong> ' . htmlspecialchars($mobile) . '<br/>';
                                if (!empty($email)) echo '<strong>Email:</strong> ' . htmlspecialchars($email);
                                echo '</div>';
                            }
                        ?>
                    </td>

                    <td>
                        <table class="table nested-table" style="width: 100%; margin: 0;">
                            <thead>
                                <tr>
                                    <th style="width: 30px;">#</th>
                                    <th>Product</th>
                                    <th>Grade</th>
                                    <th style="color: #60a5fa;">Qty</th>
                                    <th>Unit</th>
                                    <th>Rate</th>
                                    <th>Amt.</th>
                                    <th style="color: #34d399;">Send Qty</th>
                                    <th>Send Amt</th>
                                    <th style="width: 100px;">Progress</th>
                                    <th style="color: #f87171;">Remaining</th>
                                    <th style="color: #fbbf24;">Unit/Day</th>
                                    <th>Dispatch Plan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                    $j = 1;
                                    $sch_qty = [];
                                    $sch_total_amt = [];
                                    $sch_send_qty = [];
                                    $sch_send_amt = [];
                                    $sch_rem_qty = [];

                                    foreach ($sch['details'] as $o) {
                                        $qty_val = (float)$o['order_qty'];
                                        $send_qty_val = (float)$o['send_qty'];
                                        $rem_qty_val = $qty_val - $send_qty_val;
                                        if ($rem_qty_val < 0) $rem_qty_val = 0;

                                        $sch_qty[] = $qty_val;
                                        $sch_total_amt[] = (float)$o['amt'];
                                        $sch_send_qty[] = $send_qty_val;
                                        $sch_send_amt[] = (float)$o['send_amt'];
                                        $sch_rem_qty[] = $rem_qty_val;

                                        // Progress percentage
                                        $progress_pct = 0;
                                        if ($qty_val > 0) {
                                            $progress_pct = round(($send_qty_val / $qty_val) * 100);
                                        }
                                ?>
                                    <tr>
                                        <td><?php echo $j; ?></td>
                                        <td>
                                            <a style="text-decoration: underline; color: #3b82f6; font-weight: 600;" href="#" id="id_<?php echo $o['details_id']; ?>" onClick="popup_product_his_fun(this.id)" data-toggle="modal" data-target=".popup_product_his" title="Check History">
                                                <?php echo htmlspecialchars($o['pname']); ?>
                                            </a>
                                            <br/>
                                            <span style="font-size: 10px; color: #94a3b8; font-weight: 600;"><?php echo htmlspecialchars($o['oil']); ?></span>
                                        </td>
                                        <td><?php echo htmlspecialchars($o['grade_name']); ?></td>
                                        <td style="font-weight: 700; color: #60a5fa;"><?php echo $qty_val; ?></td>
                                        <td><?php echo htmlspecialchars($o['unit']); ?></td>
                                        <td style="<?php echo empty($o['rate']) ? 'background-color: #78350f !important;' : ''; ?>"><?php echo $o['rate']; ?></td>
                                        <td><?php echo number_format((float)$o['amt'], 2); ?></td>
                                        <td style="font-weight: 700; color: #34d399;"><?php echo $send_qty_val; ?></td>
                                        <td><?php echo number_format((float)$o['send_amt'], 2); ?></td>
                                        <td>
                                            <div style="font-size: 10px; color: #34d399; font-weight: bold; margin-bottom: 2px;"><?php echo $progress_pct; ?>%</div>
                                            <div class="progress-container">
                                                <div class="progress-bar-fill" style="width: <?php echo $progress_pct; ?>%;"></div>
                                            </div>
                                        </td>
                                        <td style="color: #f87171; font-weight: 600;"><?php echo $rem_qty_val; ?></td>
                                        <td style="color: #fbbf24; font-weight: 600;">
                                            <?php 
                                                if ($rem_qty_val > 0 && $dateDifference > 0) {
                                                    echo round($rem_qty_val / $dateDifference);
                                                } else {
                                                    echo '0';
                                                }
                                            ?>
                                        </td>
                                        <td>
                                            <textarea class="remarks-textarea" style="height: 38px; width: 140px;" id="remarks_<?php echo $o['details_id']; ?>" onKeyUp="fun_save_schedule_remarks2(this.id,this.value)"><?php echo htmlspecialchars($o['detail_plan_remarks'] ?? ''); ?></textarea>
                                            <?php if (!empty($o['proremarks'])) { ?>
                                                <br/><span style="font-size: 10px; color: #fbbf24; font-style: italic;"><?php echo htmlspecialchars($o['proremarks']); ?></span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php 
                                        $j++;
                                    }

                                    // Add to grand totals
                                    $grand_qty[] = array_sum($sch_qty);
                                    $grand_total_amt[] = array_sum($sch_total_amt);
                                    $grand_send_qty[] = array_sum($sch_send_qty);
                                    $grand_send_amt[] = array_sum($sch_send_amt);
                                    $grand_rem_qty[] = array_sum($sch_rem_qty);
                                ?>
                                <!-- Subtotal row for each schedule -->
                                <tr style="background-color: #1f1f1f !important; font-weight: bold;">
                                    <td colspan="2" class="text-right" style="color: #ffffff;">Schedule Total:</td>
                                    <td style="color: #60a5fa;"><?php echo array_sum($sch_qty); ?></td>
                                    <td></td>
                                    <td></td>
                                    <td style="color: #ffffff;">
                                        <?php echo number_format((float)array_sum($sch_total_amt), 2); ?>
                                        <?php if (!empty($limit_status[1])) { ?>
                                            <div style="font-size: 10px; color: <?php echo $limit_status[2] == 'red' ? '#f87171' : '#34d399'; ?>; margin-top: 4px;">
                                                Limit Balc: <?php echo $limit_status[1]; ?>
                                            </div>
                                        <?php } ?>
                                    </td>
                                    <td style="color: #34d399;"><?php echo array_sum($sch_send_qty); ?></td>
                                    <td style="color: #ffffff;"><?php echo number_format((float)array_sum($sch_send_amt), 2); ?></td>
                                    <td></td>
                                    <td style="color: #f87171;"><?php echo array_sum($sch_rem_qty); ?></td>
                                    <td style="color: #fbbf24;">
                                        <?php 
                                            $tot_rem = array_sum($sch_rem_qty);
                                            if ($tot_rem > 0 && $dateDifference > 0) {
                                                echo round($tot_rem / $dateDifference);
                                            } else {
                                                echo '0';
                                            }
                                        ?>
                                    </td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            <?php 
                    $i++;
                }
            ?>
        </tbody>
    </table>
</div>

<?php
    $q_total  = array_sum($grand_qty);
    $a_total  = array_sum($grand_total_amt);
    $s_total  = array_sum($grand_send_qty);
    $sa_total = array_sum($grand_send_amt);
    $rem_total= array_sum($grand_rem_qty);
    $pct_total= $q_total > 0 ? round(($s_total/$q_total)*100) : 0;
    $avg_day  = ($rem_total > 0 && $dateDifference > 0) ? round($rem_total/$dateDifference) : 0;
?>

<!-- ===== Grand Total Summary Bar ===== -->
<div style="margin-top:18px; background:#2a2a2a; border:1px solid #444; border-radius:8px; padding:12px 16px;">
    <div style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.08em; margin-bottom:10px; border-bottom:1px solid #3d3d3d; padding-bottom:6px;">
        ⬇ Schedule vs Supply — Grand Total
    </div>
    <div style="display:flex; flex-wrap:wrap; gap:10px;">
        <?php
            $stat_items = [
                ['Ordered Qty', $q_total,                          '#60a5fa'],
                ['Order Amt',   number_format((float)$a_total,0),  '#e2e8f0'],
                ['Supplied',    $s_total,                          '#34d399'],
                ['Supply Amt',  number_format((float)$sa_total,0), '#e2e8f0'],
                ['% Sent',      $pct_total.'%',                    '#a78bfa'],
                ['Remaining',   $rem_total,                        '#f87171'],
                ['Avg/Day Req', $avg_day,                          '#fbbf24'],
            ];
            foreach ($stat_items as $si) { ?>
        <div style="background:#363636; border:1px solid #4a4a4a; border-radius:6px; padding:8px 14px; min-width:110px; text-align:center; flex:1;">
            <div style="font-size:10px; color:#94a3b8; margin-bottom:4px; font-weight:600;"><?php echo $si[0]; ?></div>
            <div style="font-size:16px; font-weight:800; color:<?php echo $si[2]; ?>;"><?php echo $si[1]; ?></div>
        </div>
        <?php } ?>
    </div>
</div>

<!-- ===== Customer-Wise Summary ===== -->
<div style="margin-top:14px; background:#2a2a2a; border:1px solid #444; border-radius:8px; padding:12px 16px;">
    <div style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.08em; margin-bottom:10px; border-bottom:1px solid #3d3d3d; padding-bottom:6px;">
        👤 Customer-Wise Summary
    </div>
    <table style="width:100%; border-collapse:collapse; font-size:12px;">
        <thead>
            <tr style="background:#303030; border-bottom:2px solid #444;">
                <th style="padding:7px 10px; text-align:left; color:#94a3b8; font-weight:700;">Customer</th>
                <th style="padding:7px 10px; text-align:right; color:#60a5fa; font-weight:700;">Order Qty</th>
                <th style="padding:7px 10px; text-align:right; color:#e2e8f0; font-weight:700;">Amt (₹)</th>
                <th style="padding:7px 10px; text-align:right; color:#34d399; font-weight:700;">Supplied</th>
                <th style="padding:7px 10px; text-align:right; color:#f87171; font-weight:700;">Remaining</th>
                <th style="padding:7px 10px; text-align:right; color:#a78bfa; font-weight:700;">% Done</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($customer_summary)) {
                foreach ($customer_summary as $c_data) {
                    $c_pct = $c_data['order_qty'] > 0 ? round(($c_data['send_qty']/$c_data['order_qty'])*100) : 0; ?>
            <tr style="border-bottom:1px solid #3a3a3a;">
                <td style="padding:7px 10px; color:#ffffff; font-weight:600;"><?php echo htmlspecialchars($c_data['cname']); ?></td>
                <td style="padding:7px 10px; text-align:right; color:#60a5fa; font-weight:700;"><?php echo number_format($c_data['order_qty'],2); ?></td>
                <td style="padding:7px 10px; text-align:right; color:#e2e8f0;"><?php echo number_format($c_data['amt'],0); ?></td>
                <td style="padding:7px 10px; text-align:right; color:#34d399; font-weight:700;"><?php echo number_format($c_data['send_qty'],2); ?></td>
                <td style="padding:7px 10px; text-align:right; color:#f87171; font-weight:700;"><?php echo number_format($c_data['rem_qty'],2); ?></td>
                <td style="padding:7px 10px; text-align:right; color:#a78bfa; font-weight:700;"><?php echo $c_pct; ?>%</td>
            </tr>
            <?php } } else { ?>
            <tr><td colspan="6" style="padding:10px; text-align:center; color:#6b7280;">No data available.</td></tr>
            <?php } ?>
        </tbody>
    </table>
</div>

<!-- ===== Product & Grade-Wise Summary + Full Reconciliation in ONE table ===== -->
<div style="margin-top:14px; background:#2a2a2a; border:1px solid #444; border-radius:8px; padding:12px 16px;">
    <div style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.08em; margin-bottom:10px; border-bottom:1px solid #3d3d3d; padding-bottom:6px;">
        📦 Product & Grade-Wise — Schedule vs Production vs Supply Reconciliation
    </div>
    <div style="overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; font-size:11px; min-width:900px;">
        <thead>
            <tr style="background:#303030; border-bottom:2px solid #444;">
                <th style="padding:8px 8px; text-align:left; color:#94a3b8; font-weight:700; white-space:nowrap;">Product</th>
                <th style="padding:8px 8px; text-align:left; color:#94a3b8; font-weight:700;">Grade</th>
                <!-- Schedule -->
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; border-left:2px solid #3d5a80; white-space:nowrap;" title="Total customer order qty">📋 Sched. Qty</th>
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; white-space:nowrap;" title="Total order amount">Sched. Amt</th>
                <!-- Production Plan -->
                <th style="padding:8px 6px; text-align:right; color:#fb923c; font-weight:700; border-left:2px solid #5a3d1a; white-space:nowrap;" title="Total qty in production_plan">🗓 Planned Qty</th>
                <th style="padding:8px 6px; text-align:right; color:#f87171; font-weight:700; white-space:nowrap;" title="Schedule qty - Supplied - FG Stock - Plan in Progress = New plan to create">Plan to Make</th>
                <!-- Production Done -->
                <th style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700; border-left:2px solid #3d2a5a; white-space:nowrap;" title="Total qty produced (production_entry)">⚙ Produced</th>
                <th style="padding:8px 6px; text-align:right; color:#fbbf24; font-weight:700; white-space:nowrap;" title="Planned qty - Produced qty = pending production">Prod. Pending</th>
                <!-- FG Stock -->
                <th style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700; border-left:2px solid #1a4a3a; white-space:nowrap;" title="Current FG stock">🏭 FG Stock</th>
                <!-- Supply -->
                <th style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700; border-left:2px solid #1a3a1a; white-space:nowrap;" title="Total qty dispatched/supplied">🚚 Supplied</th>
                <th style="padding:8px 6px; text-align:right; color:#f87171; font-weight:700; white-space:nowrap;" title="Schedule qty - Supplied = balance to dispatch">Supply Bal.</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Totals row accumulators
            $gt_sched=0; $gt_sched_amt=0; $gt_plan=0; $gt_plan_make=0;
            $gt_prod=0;  $gt_prod_pend=0; $gt_fg=0;
            $gt_supply=0; $gt_supply_bal=0;

            if (!empty($product_summary)) {
                foreach ($product_summary as $p_g_key => $p_data) {
                    $pid   = $p_data['product_id'];
                    $gid   = $p_data['grade_id'];
                    $key   = $pid . '_' . $gid;

                    $scheduled_qty = $p_data['order_qty'];
                    $sched_amt     = $p_data['amt'];
                    $supplied_qty  = $p_data['send_qty'];
                    $planned_qty   = $plan_map[$key]  ?? 0.0;
                    $produced_qty  = $prod_map[$key]  ?? 0.0;
                    $fg_stock      = $fg_map[$key]    ?? 0.0;

                    $has_plan      = $planned_qty > 0;

                    // Plan still to create = Scheduled - Supplied - FG in hand - Active plan not yet produced
                    $plan_in_prog  = max(0.0, $planned_qty - $produced_qty);
                    $plan_to_make  = max(0.0, $scheduled_qty - $supplied_qty - $fg_stock - $plan_in_prog);
                    $prod_pending  = max(0.0, $planned_qty  - $produced_qty);
                    $supply_bal    = max(0.0, $scheduled_qty - $supplied_qty);

                    // Grand totals
                    $gt_sched      += $scheduled_qty;
                    $gt_sched_amt  += $sched_amt;
                    $gt_plan       += $planned_qty;
                    $gt_plan_make  += $plan_to_make;
                    $gt_prod       += $produced_qty;
                    $gt_prod_pend  += $prod_pending;
                    $gt_fg         += $fg_stock;
                    $gt_supply     += $supplied_qty;
                    $gt_supply_bal += $supply_bal;

                    // Row highlight: no plan = warning background
                    $row_style = !$has_plan
                        ? 'border-bottom:1px solid #5a3a1a; background:linear-gradient(to right, #2d1f0a, #1f1f1f);'
                        : 'border-bottom:1px solid #3a3a3a;';
            ?>
            <tr style="<?php echo $row_style; ?>" id="recon_row_<?php echo $pid.'_'.$gid; ?>">
                <td style="padding:7px 8px; color:#ffffff; font-weight:600; white-space:nowrap;">
                    <?php if (!$has_plan) { ?>
                    <span style="display:inline-block; background:#7c2d12; color:#fca5a5; font-size:9px; font-weight:700; padding:1px 5px; border-radius:3px; margin-right:4px;">⚠ NO PLAN</span>
                    <?php } ?>
                    <?php echo htmlspecialchars($p_data['pname']); ?>
                </td>
                <td style="padding:7px 8px; color:#cbd5e1; font-size:10px;"><?php echo htmlspecialchars($p_data['grade_name']); ?></td>

                <td style="padding:7px 6px; text-align:right; color:#60a5fa; font-weight:700; border-left:1px solid #3d5a80;"><?php echo number_format($scheduled_qty,2); ?></td>
                <td style="padding:7px 6px; text-align:right; color:#94a3b8;"><?php echo number_format($sched_amt,0); ?></td>

                <!-- Planned Qty: highlighted with same orange as RM table -->
                <td id="planned_<?php echo $pid.'_'.$gid; ?>" style="padding:7px 6px; text-align:right; border-left:1px solid #5a3d1a;
                    <?php echo $has_plan
                        ? 'color:#fb923c; font-weight:800; background:rgba(251,146,60,0.12); outline:1px solid rgba(251,146,60,0.4);'
                        : 'color:#4a3a2a; font-style:italic;'; ?>">
                    <?php echo $has_plan ? number_format($planned_qty,2) : '—'; ?>
                </td>
                <td style="padding:7px 6px; text-align:right; <?php echo $plan_to_make>0?'color:#f87171;font-weight:700;background:rgba(248,113,113,0.07);':'color:#6b7280;'; ?>">
                    <?php echo number_format($plan_to_make,2); ?>
                </td>

                <td style="padding:7px 6px; text-align:right; color:#a78bfa; font-weight:700; border-left:1px solid #3d2a5a;"><?php echo number_format($produced_qty,2); ?></td>
                <td style="padding:7px 6px; text-align:right; <?php echo $prod_pending>0?'color:#fbbf24;font-weight:700;':'color:#6b7280;'; ?>"><?php echo number_format($prod_pending,2); ?></td>

                <td style="padding:7px 6px; text-align:right; color:#34d399; font-weight:700; border-left:1px solid #1a4a3a;"><?php echo number_format($fg_stock,2); ?></td>

                <td style="padding:7px 6px; text-align:right; color:#34d399; font-weight:700; border-left:1px solid #1a3a1a;"><?php echo number_format($supplied_qty,2); ?></td>
                <td style="padding:7px 6px; text-align:right; <?php echo $supply_bal>0?'color:#f87171;font-weight:700;':'color:#6b7280;'; ?>"><?php echo number_format($supply_bal,2); ?></td>
            </tr>
            <?php } ?>
            <!-- GRAND TOTAL ROW -->
            <tr style="background:#303030; border-top:2px solid #555; font-size:12px; font-weight:800;">
                <td colspan="2" style="padding:9px 8px; color:#ffffff; text-transform:uppercase; letter-spacing:.05em;">TOTAL</td>
                <td style="padding:9px 6px; text-align:right; color:#60a5fa; border-left:1px solid #3d5a80;"><?php echo number_format($gt_sched,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#94a3b8;"><?php echo number_format($gt_sched_amt,0); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#fb923c; border-left:1px solid #5a3d1a;"><?php echo number_format($gt_plan,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#f87171;"><?php echo number_format($gt_plan_make,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#a78bfa; border-left:1px solid #3d2a5a;"><?php echo number_format($gt_prod,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#fbbf24;"><?php echo number_format($gt_prod_pend,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#34d399; border-left:1px solid #1a4a3a;"><?php echo number_format($gt_fg,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#34d399; border-left:1px solid #1a3a1a;"><?php echo number_format($gt_supply,2); ?></td>
                <td style="padding:9px 6px; text-align:right; color:#f87171;"><?php echo number_format($gt_supply_bal,2); ?></td>
            </tr>
            <?php } else { ?>
            <tr><td colspan="11" style="padding:12px; text-align:center; color:#6b7280;">No data available.</td></tr>
            <?php } ?>
        </tbody>
    </table>
    </div>
    <!-- Legend -->
    <div style="margin-top:10px; display:flex; flex-wrap:wrap; gap:12px; font-size:10px; color:#6b7280;">
        <span><span style="color:#60a5fa;">■</span> Scheduled = Total customer order qty</span>
        <span><span style="color:#fb923c; border:1px solid #fb923c55; padding:0 3px; background:rgba(251,146,60,0.12);">■</span> Planned Qty = Qty in production plan (same highlight shown in RM Purchase table below)</span>
        <span><span style="color:#f87171;">■</span> Plan to Make = New plan still to be created (Sched − Supplied − FG − Active Plan)</span>
        <span><span style="color:#a78bfa;">■</span> Produced = Actual production done</span>
        <span><span style="color:#fbbf24;">■</span> Prod. Pending = Planned but not yet produced</span>
        <span><span style="color:#34d399;">■</span> FG Stock = Ready stock in FG store</span>
        <span><span style="background:#7c2d12; color:#fca5a5; padding:1px 4px; border-radius:3px; font-weight:700;">⚠ NO PLAN</span> = No production plan exists — needs immediate attention</span>
    </div>
</div>

<!-- ===== RM Purchase Requirement (Schedule-Based) ===== -->
<div style="margin-top:14px; background:#2a2a2a; border:1px solid #444; border-radius:8px; padding:12px 16px;" id="rm_purchase_section">

    <!-- Header + Radio Toggle -->
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; margin-bottom:10px; border-bottom:1px solid #3d3d3d; padding-bottom:8px;">
        <div style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.08em;">
            🛒 RM Purchase Requirement
        </div>
        <!-- Radio Button Toggle -->
        <div style="display:flex; gap:6px; align-items:center;">
            <span style="font-size:11px; color:#94a3b8; font-weight:600; margin-right:4px;">Calculate with:</span>
            <label id="rm_mode_label_rmwip" style="display:flex; align-items:center; gap:5px; cursor:pointer; background:#1f4e3a; border:1px solid #34d399; border-radius:20px; padding:5px 12px; font-size:11px; font-weight:700; color:#34d399; transition:all 0.2s;">
                <input type="radio" name="rm_calc_mode" id="rm_mode_rmwip" value="rmwip" checked style="accent-color:#34d399; width:13px; height:13px;">
                RM + WIP Stock
            </label>
            <label id="rm_mode_label_rmonly" style="display:flex; align-items:center; gap:5px; cursor:pointer; background:#2a2a2a; border:1px solid #555; border-radius:20px; padding:5px 12px; font-size:11px; font-weight:700; color:#94a3b8; transition:all 0.2s;">
                <input type="radio" name="rm_calc_mode" id="rm_mode_rmonly" value="rmonly" style="accent-color:#fb923c; width:13px; height:13px;">
                RM Stock Only
            </label>
        </div>
    </div>

    <!-- Logic Description (English) -->
    <div style="font-size:11px; color:#6b7280; margin-bottom:12px; line-height:1.7; background:#222; border-radius:6px; padding:10px 14px; border-left:3px solid #fbbf24;">
        <strong style="color:#fbbf24;">How it works:</strong><br>
        1. For each product-grade combination, the <strong style="color:#f87171;">Supply Balance</strong> = total scheduled qty − already dispatched qty. This is how much Finished Goods (FG) still needs to be produced and delivered to the customer.<br>
        2. From that Supply Balance, we subtract what is <strong style="color:#34d399;">already covered</strong>: FG in stock + production plans currently in progress (planned but not yet produced).<br>
        3. The remaining <em>FG still needed</em> requires fresh Raw Material (RM). We then check available RM / WIP stock.<br>
        4. <strong style="color:#f87171;">RM to Purchase = FG Still Needed − Available Stock</strong>. If existing stock is sufficient, no new purchase is required.<br>
        <span style="color:#a78bfa;">★ Toggle above to see calculation with <strong>RM + WIP</strong> (conservative) or <strong>RM Only</strong> (strict) as available stock.</span>
    </div>

    <div style="overflow-x:auto;">
    <table style="width:100%; border-collapse:collapse; font-size:11px; min-width:1000px;" id="rm_purchase_table">
        <thead>
            <tr style="background:#303030; border-bottom:2px solid #444;">
                <th style="padding:8px 6px; text-align:center; color:#94a3b8; font-weight:700; white-space:nowrap; width:32px;" title="Check rows to include in RM Purchase Order">
                    <input type="checkbox" id="rm_chk_all" title="Select / Deselect All" style="accent-color:#34d399; width:14px; height:14px; cursor:pointer;">
                </th>
                <th style="padding:8px; text-align:left; color:#94a3b8; font-weight:700; white-space:nowrap;">FG Product</th>
                <th style="padding:8px; text-align:left; color:#94a3b8; font-weight:700;">Grade</th>
                <th style="padding:8px 6px; text-align:right; color:#f87171; font-weight:700; white-space:nowrap;" title="Supply Balance = remaining qty to deliver to customer. This is the FG we must have.">FG Needed<br><span style="font-size:9px;font-weight:400;">(Supply Bal.)</span></th>
                <th style="padding:8px 6px; text-align:left; color:#fbbf24; font-weight:700; border-left:2px solid #4a3a1a; white-space:nowrap;">RM Used (Input)</th>
                <th style="padding:8px 6px; text-align:right; color:#fb923c; font-weight:700; white-space:nowrap;" title="Total planned qty for this RM in production_plan (same as Planned Qty above)">Planned Qty<br><span style="font-size:9px;font-weight:400;color:#94a3b8;">(all plans)</span></th>
                <th style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700; white-space:nowrap;">Produced</th>
                <!-- Quality -->
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; border-left:2px solid #1a2a5a; white-space:nowrap;" title="Avg actual size (spool tests, last 12 months)">Avg Size</th>
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; white-space:nowrap;">Avg UTS</th>
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; white-space:nowrap;">Avg BL</th>
                <th style="padding:8px 6px; text-align:right; color:#94a3b8; font-weight:700; white-space:nowrap;">Runs<br><span style="font-size:9px;font-weight:400;">(12m)</span></th>
                <!-- Stock -->
                <th style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700; border-left:2px solid #1a4a3a; white-space:nowrap;">RM Stock</th>
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700; white-space:nowrap;">WIP Stock</th>
                <th id="rm_avail_header" style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700; white-space:nowrap;">Available<br><span style="font-size:9px;font-weight:400;">(RM+WIP)</span></th>
                <th style="padding:8px 6px; text-align:right; color:#f87171; font-weight:700; border-left:2px solid #4a1a1a; white-space:nowrap;">🛒 To Purchase</th>
                <th style="padding:8px 6px; text-align:left; color:#fbbf24; font-weight:700; white-space:nowrap;">💡 Recommend</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $gt_rm_stock    = 0;
            $gt_wip_stock   = 0;
            $gt_rm_avail    = 0;
            $gt_rm_purchase = 0;
            $gt_supply_need = 0;

            if (!empty($product_summary)) {
                foreach ($product_summary as $p_g_key => $p_data) {
                    $pid        = $p_data['product_id'];
                    $gid        = $p_data['grade_id'];
                    $key        = $pid . '_' . $gid;

                    $supplied_qty  = $p_data['send_qty'];
                    $scheduled_qty = $p_data['order_qty'];

                    // FG Needed = Supply Balance (how much still to be dispatched to customer)
                    // This is what we need to produce or have in stock
                    $fg_needed = max(0.0, $scheduled_qty - $supplied_qty); // = supply_bal

                    $rm_list = $rm_product_map[$key] ?? [];

                    $gt_supply_need += $fg_needed;

                    if (empty($rm_list)) {
                        // No RM plan found
            ?>
            <tr style="border-bottom:1px solid #3a3a3a; background:linear-gradient(to right, #2d1f0a, #1f1f1f);">
                <td style="padding:7px 8px; color:#fff; font-weight:600;">
                    <span style="display:inline-block; background:#7c2d12; color:#fca5a5; font-size:9px; font-weight:700; padding:1px 5px; border-radius:3px; margin-right:4px;">⚠ NO PLAN</span>
                    <?php echo htmlspecialchars($p_data['pname']); ?>
                </td>
                <td style="padding:7px 8px; color:#cbd5e1; font-size:10px;"><?php echo htmlspecialchars($p_data['grade_name']); ?></td>
                <td style="padding:7px 6px; text-align:right; color:#f87171; font-weight:700;"><?php echo number_format($fg_needed,2); ?></td>
                <td colspan="12" style="padding:7px 8px; color:#6b7280; font-style:italic; border-left:1px solid #4a3a1a;">— No production plan found. Cannot determine which RM to use.</td>
            </tr>
            <?php
                        continue;
                    }

                    // Determine best RM: most produced OR best quality (if quality data exists)
                    $best_rm_pid = null;
                    $best_score  = -1;
                    foreach ($rm_list as $rm) {
                        $score = $rm['produced_qty']; // primary: most production experience
                        if ($score > $best_score) {
                            $best_score  = $score;
                            $best_rm_pid = $rm['in_product_id'];
                        }
                    }

                    $rm_count = count($rm_list);
                    $row_class_first = true;

                    // Subtotal accumulators for multi-RM products
                    $sub_plan_qty   = 0;
                    $sub_produced   = 0;
                    $sub_rm_stock   = 0;
                    $sub_wip_stock  = 0;

                    foreach ($rm_list as $rm_idx => $rm) {
                        $rm_pid     = $rm['in_product_id'];
                        $rm_stock   = $rm_stock_map[$rm_pid]  ?? 0.0;
                        $wip_stock  = $wip_stock_map[$rm_pid] ?? 0.0;
                        $rm_avail   = $rm_stock + $wip_stock;
                        // FG Needed = supply_bal (corrected)
                        $rm_purch   = max(0.0, $fg_needed - $rm_avail);
                        $is_best    = ($rm_pid == $best_rm_pid);

                        // Accumulate subtotals
                        $sub_plan_qty  += $rm['plan_qty'];
                        $sub_produced  += $rm['produced_qty'];
                        $sub_rm_stock  += $rm_stock;
                        $sub_wip_stock += $wip_stock;

                        // Quality data (last 12 months)
                        $qkey       = $pid . '_' . $gid . '_' . $rm_pid;
                        $qdata      = $rm_quality_map[$qkey] ?? null;
                        $avg_size   = $qdata ? ($qdata['avg_actual_size'] ?? '—') : '—';
                        $avg_uts    = $qdata ? ($qdata['avg_uts']         ?? '—') : '—';
                        $avg_bl     = $qdata ? ($qdata['avg_bl']          ?? '—') : '—';
                        $run_count  = $qdata ? $qdata['run_count']  : 0;

                        // Grand totals: only count FIRST rm per product to avoid duplication
                        if ($rm_idx === 0) {
                            $gt_rm_stock    += $rm_stock;
                            $gt_wip_stock   += $wip_stock;
                            $gt_rm_avail    += $rm_avail;
                            $gt_rm_purchase += $rm_purch;
                        }

                        // Recommendation logic
                        $recommend_txt   = '';
                        $recommend_color = '#6b7280';
                        if ($is_best && $run_count > 0) {
                            $recommend_txt   = '⭐ Best (Most Used)';
                            $recommend_color = '#fbbf24';
                        } elseif ($rm_stock >= $fg_needed && $fg_needed > 0) {
                            $recommend_txt   = '✓ Stock Sufficient';
                            $recommend_color = '#34d399';
                        } elseif ($run_count > 0) {
                            $recommend_txt   = 'Used Before';
                            $recommend_color = '#94a3b8';
                        } else {
                            $recommend_txt   = 'New / No History';
                            $recommend_color = '#6b7280';
                        }

                        $row_bg = $is_best ? 'background:#1e2a1a;' : 'background:#1f1f1f;';
            ?>
            <tr class="rm-data-row" style="border-bottom:1px solid #3a3a3a; <?php echo $row_bg; ?>"
                id="rmrow_<?php echo $pid.'_'.$gid.'_'.$rm_pid; ?>"
                data-chk-id="<?php echo $pid.'_'.$gid.'_'.$rm_pid; ?>"
                data-rm-id="<?php echo $rm_pid; ?>"
                data-rm-name="<?php echo htmlspecialchars($rm['rm_name'], ENT_QUOTES); ?>"
                data-fg-product="<?php echo htmlspecialchars($p_data['pname'], ENT_QUOTES); ?>"
                data-fg-grade="<?php echo htmlspecialchars($p_data['grade_name'], ENT_QUOTES); ?>"
                data-rm-stock="<?php echo $rm_stock; ?>"
                data-wip-stock="<?php echo $wip_stock; ?>"
                data-fg-needed="<?php echo $fg_needed; ?>"
                data-is-best="<?php echo $is_best ? '1' : '0'; ?>">
                <?php if ($row_class_first) { ?>
                <td rowspan="<?php echo $rm_count; ?>" style="padding:7px 8px; color:#ffffff; font-weight:700; vertical-align:middle; border-right:1px solid #3a3a3a;">
                    <?php echo htmlspecialchars($p_data['pname']); ?>
                    <?php if ($fg_needed > 0) { ?><div style="font-size:10px; color:#94a3b8; margin-top:2px;">FG needed: <span style="color:#f87171;"><?php echo number_format($fg_needed,2); ?></span></div><?php } ?>
                </td>
                <td rowspan="<?php echo $rm_count; ?>" style="padding:7px 8px; color:#cbd5e1; font-size:10px; vertical-align:middle; border-right:1px solid #3a3a3a;"><?php echo htmlspecialchars($p_data['grade_name']); ?></td>
                <td rowspan="<?php echo $rm_count; ?>" style="padding:7px 6px; text-align:right; color:#f87171; font-weight:700; vertical-align:middle; border-right:1px solid #3a3a3a;"><?php echo number_format($fg_needed,2); ?></td>
                <?php $row_class_first = false; } ?>
                <!-- ── per-RM checkbox ── -->
                <td style="padding:7px 8px; text-align:center; vertical-align:middle;">
                    <input type="checkbox"
                        class="rm-row-chk"
                        id="chk_<?php echo $pid.'_'.$gid.'_'.$rm_pid; ?>"
                        data-chk-id="<?php echo $pid.'_'.$gid.'_'.$rm_pid; ?>"
                        data-rm-id="<?php echo $rm_pid; ?>"
                        data-rm-name="<?php echo htmlspecialchars($rm['rm_name'], ENT_QUOTES); ?>"
                        data-fg-product="<?php echo htmlspecialchars($p_data['pname'], ENT_QUOTES); ?>"
                        data-fg-grade="<?php echo htmlspecialchars($p_data['grade_name'], ENT_QUOTES); ?>"
                        data-fg-needed="<?php echo $fg_needed; ?>"
                        data-rm-stock="<?php echo $rm_stock; ?>"
                        data-wip-stock="<?php echo $wip_stock; ?>"
                        data-purchase="<?php echo $rm_purch; ?>"
                        data-issued="<?php echo $store_issue_map[$rm_pid] ?? 0; ?>"
                        data-po="<?php
                            $po_list = $po_status_map[$rm_pid] ?? [];
                            echo htmlspecialchars(json_encode($po_list), ENT_QUOTES);
                        ?>"
                        checked
                        style="accent-color:#34d399; width:14px; height:14px; cursor:pointer;">
                </td>
                <!-- RM name + border -->
                <td style="padding:7px 8px; color:<?php echo $is_best?'#fbbf24':'#e2c97e'; ?>; font-weight:<?php echo $is_best?'800':'600'; ?>; border-left:1px solid #4a3a1a; white-space:nowrap;">
                    <?php echo htmlspecialchars($rm['rm_name']); ?>
                    <?php if ($is_best && $rm_count > 1) { ?><span style="font-size:9px; margin-left:4px; background:#3a2a05; padding:1px 5px; border-radius:3px; color:#fbbf24;">Primary</span><?php } ?>
                </td>
                <td style="padding:7px 6px; text-align:right; color:#fb923c;"><?php echo number_format($rm['plan_qty'],2); ?></td>
                <td style="padding:7px 6px; text-align:right; color:#a78bfa;"><?php echo number_format($rm['produced_qty'],2); ?></td>
                <!-- Quality -->
                <td style="padding:7px 6px; text-align:right; color:#60a5fa; border-left:1px solid #1a2a5a;">
                    <?php echo ($avg_size !== '—') ? $avg_size : '<span style="color:#444;">—</span>'; ?>
                </td>
                <td style="padding:7px 6px; text-align:right; color:#60a5fa;">
                    <?php echo ($avg_uts !== '—') ? $avg_uts : '<span style="color:#444;">—</span>'; ?>
                </td>
                <td style="padding:7px 6px; text-align:right; color:#60a5fa;">
                    <?php echo ($avg_bl !== '—') ? $avg_bl : '<span style="color:#444;">—</span>'; ?>
                </td>
                <td style="padding:7px 6px; text-align:right; color:#94a3b8;"><?php echo $run_count > 0 ? $run_count : '<span style="color:#444;">0</span>'; ?></td>
                <!-- Stock -->
                <td class="rm-stock-cell" style="padding:7px 6px; text-align:right; color:#34d399; font-weight:700; border-left:1px solid #1a4a3a;"><?php echo number_format($rm_stock,2); ?></td>
                <td class="wip-stock-cell" style="padding:7px 6px; text-align:right; color:#60a5fa; font-weight:700;"><?php echo number_format($wip_stock,2); ?></td>
                <td class="rm-avail-cell" style="padding:7px 6px; text-align:right; color:#a78bfa; font-weight:700;"><?php echo number_format($rm_avail,2); ?></td>
                <td class="rm-purchase-cell" data-purchase="<?php echo $rm_purch; ?>" style="padding:7px 6px; text-align:right; font-weight:800; border-left:1px solid #4a1a1a; font-size:12px; color:<?php echo $rm_purch>0?'#f87171':'#34d399'; ?>;">
                    <?php echo $rm_purch > 0 ? number_format($rm_purch,2) : '—'; ?>
                </td>
                <td class="rm-status-cell" style="padding:7px 8px; font-weight:700; font-size:10px; color:<?php echo $recommend_color; ?>;">
                    <?php echo $recommend_txt; ?>
                </td>
            </tr>
            <?php
                    } // end foreach rm_list

                    // ── Subtotal row if multiple RMs ──
                    if ($rm_count > 1) {
                        $sub_rm_avail  = $sub_rm_stock + $sub_wip_stock;
                        $sub_purch     = max(0.0, $fg_needed - $sub_rm_avail);
            ?>
            <tr style="background:#252525; border-bottom:2px solid #555; font-size:10px; font-weight:700; color:#94a3b8;">
                <td colspan="3" style="padding:5px 8px; color:#6b7280; font-style:italic; text-align:right;">
                    <?php echo $rm_count; ?> RMs total for <?php echo htmlspecialchars($p_data['pname']); ?> &mdash;
                </td>
                <td style="padding:5px 6px; color:#94a3b8; border-left:1px solid #4a3a1a; white-space:nowrap;">Combined (all RMs)</td>
                <td style="padding:5px 6px; text-align:right; color:#fb923c;"><?php echo number_format($sub_plan_qty,2); ?></td>
                <td style="padding:5px 6px; text-align:right; color:#a78bfa;"><?php echo number_format($sub_produced,2); ?></td>
                <!-- quality blank -->
                <td colspan="4" style="padding:5px 6px; color:#333; border-left:1px solid #1a2a5a;">—</td>
                <!-- combined stock -->
                <td style="padding:5px 6px; text-align:right; color:#34d399; border-left:1px solid #1a4a3a;"><?php echo number_format($sub_rm_stock,2); ?></td>
                <td style="padding:5px 6px; text-align:right; color:#60a5fa;"><?php echo number_format($sub_wip_stock,2); ?></td>
                <td class="rm-avail-cell" style="padding:5px 6px; text-align:right; color:#a78bfa;"><?php echo number_format($sub_rm_avail,2); ?></td>
                <td style="padding:5px 6px; text-align:right; font-weight:800; border-left:1px solid #4a1a1a; font-size:11px; color:<?php echo $sub_purch>0?'#f87171':'#34d399'; ?>;">
                    <?php echo $sub_purch > 0 ? number_format($sub_purch,2) : '✓ Covered'; ?>
                </td>
                <td style="padding:5px 6px; color:#6b7280; font-size:9px;">Sum of all inputs</td>
            </tr>
            <?php
                    } // end if rm_count > 1
                } // end foreach product_summary
            ?>

            <!-- Grand Total Row -->
            <tr id="rm_grand_total_row" style="background:#303030; border-top:2px solid #555; font-size:12px; font-weight:800;">
                <td colspan="3" style="padding:9px 8px; color:#ffffff; text-transform:uppercase;">TOTAL (Primary RMs)</td>
                <td colspan="7" style="padding:9px 8px; color:#6b7280; font-size:10px;">Quality data from last 12 months only</td>
                <td class="rm-stock-cell" style="padding:9px 6px; text-align:right; color:#34d399; border-left:1px solid #1a4a3a;"><?php echo number_format($gt_rm_stock,2); ?></td>
                <td class="wip-stock-cell" style="padding:9px 6px; text-align:right; color:#60a5fa;"><?php echo number_format($gt_wip_stock,2); ?></td>
                <td class="rm-avail-cell" style="padding:9px 6px; text-align:right; color:#a78bfa;"><?php echo number_format($gt_rm_avail,2); ?></td>
                <td class="rm-purchase-cell" style="padding:9px 6px; text-align:right; font-size:13px; border-left:1px solid #4a1a1a; color:<?php echo $gt_rm_purchase>0?'#f87171':'#34d399'; ?>;">
                    <?php echo $gt_rm_purchase > 0 ? number_format($gt_rm_purchase,2) : '✓ 0'; ?>
                </td>
                <td></td>
            </tr>
            <?php } else { ?>
            <tr><td colspan="15" style="padding:12px; text-align:center; color:#6b7280;">No schedule data available.</td></tr>
            <?php } ?>
        </tbody>
    </table>
    </div>
    <div style="margin-top:8px; font-size:10px; color:#6b7280; line-height:1.6;">
        * <strong>Multiple RM rows per product</strong>: If a product has been produced from different input materials (e.g., 2.00mm and 2.20mm wire), each RM is shown as a separate row. The <span style="color:#fbbf24; font-weight:bold;">Primary</span> row is the RM most used historically.<br>
        * <strong>Avg Size / UTS / BL</strong>: Average values from <code>production_spool_details</code> quality tests recorded in the last 12 months.<br>
        * <strong>RM to Purchase</strong>
    </div>
</div>

<!-- PO Detail Modal -->
<div id="po_detail_modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.75); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#1f1f1f; border:1px solid #555; border-radius:10px; padding:20px 24px; max-width:700px; width:95%; max-height:85vh; overflow-y:auto; position:relative;">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px; border-bottom:1px solid #3d3d3d; padding-bottom:10px;">
            <div id="po_modal_title" style="font-size:13px; font-weight:700; color:#fbbf24;">PO Details</div>
            <button onclick="document.getElementById('po_detail_modal').style.display='none'" style="background:#3a1a1a; color:#f87171; border:1px solid #f87171; border-radius:4px; padding:4px 12px; cursor:pointer; font-size:11px;">✕ Close</button>
        </div>
        <div id="po_modal_body"></div>
    </div>
</div>

<!-- ===== RM Purchase Order Summary ===== -->
<div style="margin-top:14px; background:#2a2a2a; border:1px solid #444; border-radius:8px; padding:12px 16px;" id="rm_order_summary_section">
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; border-bottom:1px solid #3d3d3d; padding-bottom:8px; flex-wrap:wrap; gap:8px;">
        <div style="font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:.08em;">
            🧧 RM Purchase Order Summary
            <span style="font-weight:400; font-size:10px; color:#6b7280; text-transform:none; margin-left:8px;">(tick rows above to include)</span>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <!-- Available mode for summary -->
            <span style="font-size:10px; color:#6b7280;">Available as:</span>
            <label id="sum_mode_label_rmwip" style="cursor:pointer; padding:3px 9px; border-radius:12px; font-size:10px; font-weight:600; background:#1f4e3a; border:1px solid #34d399; color:#34d399; transition:all .2s;">
                <input type="radio" name="sum_avail_mode" id="sum_mode_rmwip" value="rmwip" checked style="display:none;"> RM+WIP
            </label>
            <label id="sum_mode_label_rmonly" style="cursor:pointer; padding:3px 9px; border-radius:12px; font-size:10px; font-weight:600; background:#2a2a2a; border:1px solid #555; color:#94a3b8; transition:all .2s;">
                <input type="radio" name="sum_avail_mode" id="sum_mode_rmonly" value="rmonly" style="display:none;"> RM Only
            </label>
            <button onclick="rmClearAll()" style="font-size:10px; background:#3a1a1a; color:#f87171; border:1px solid #f87171; border-radius:4px; padding:4px 10px; cursor:pointer;">✕ Clear All</button>
        </div>
    </div>
    <div style="overflow-x:auto;">
    <table id="rm_order_summary_table" style="width:100%; border-collapse:collapse; font-size:11px; min-width:700px;">
        <thead>
            <tr style="background:#303030; border-bottom:2px solid #444;">
                <th style="padding:8px; text-align:left; color:#fbbf24; font-weight:700; white-space:nowrap;">RM (Input)</th>
                <th style="padding:8px 6px; text-align:left; color:#94a3b8; font-weight:700;">Used For (FG Products)</th>
                <th style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700;">RM Stock</th>
                <th style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700;">WIP Stock</th>
                <th id="sum_avail_col_hdr" style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700;">Available<br><span style="font-weight:400;font-size:9px;">(RM+WIP)</span></th>
                <th style="padding:8px 6px; text-align:right; color:#f87171; font-weight:700; border-left:2px solid #4a1a1a;">🛒 To Purchase</th>
                <th style="padding:8px 6px; text-align:right; color:#fbbf24; font-weight:700; border-left:2px solid #4a3a1a;">PO Ordered</th>
                <th style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700;">PO Received</th>
                <th style="padding:8px 6px; text-align:right; color:#fb923c; font-weight:700;">Still in PO<br><span style="font-weight:400;font-size:9px;">(rem qty)</span></th>
                <th style="padding:8px 6px; text-align:left; color:#60a5fa; font-weight:700;">Suppliers</th>
                <th style="padding:8px 6px; text-align:center; color:#6b7280; font-weight:700;">Action</th>
            </tr>
        </thead>
        <tbody id="rm_order_summary_body">
            <tr id="rm_summary_empty_row">
                <td colspan="11" style="padding:16px; text-align:center; color:#4b5563; font-style:italic;">
                    ☑ Check rows in the RM Purchase Requirement table above to build your purchase list
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr id="rm_summary_total_row" style="display:none; background:#303030; border-top:2px solid #555; font-weight:800; font-size:12px;">
                <td colspan="5" style="padding:9px 8px; color:#ffffff; text-transform:uppercase;">TOTAL RM TO PURCHASE</td>
                <td id="rm_summary_grand_total" style="padding:9px 6px; text-align:right; color:#f87171; border-left:1px solid #4a1a1a; font-size:14px;">0.00</td>
                <td id="rm_summary_po_total" style="padding:9px 6px; text-align:right; color:#fbbf24; border-left:1px solid #4a3a1a;">0.00</td>
                <td id="rm_summary_recv_total" style="padding:9px 6px; text-align:right; color:#34d399;">0.00</td>
                <td id="rm_summary_rem_total" style="padding:9px 6px; text-align:right; color:#fb923c;">0.00</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>
    </div>
</div>

<script>
(function() {
    /* ─── Storage key per schedule view ─── */
    var STORAGE_KEY = 'rm_purchase_checks_' + window.location.pathname + window.location.search;

    /* ─── DOM refs ─── */
    var modeRmWip   = document.getElementById('rm_mode_rmwip');
    var modeRmOnly  = document.getElementById('rm_mode_rmonly');
    var lblRmWip    = document.getElementById('rm_mode_label_rmwip');
    var lblRmOnly   = document.getElementById('rm_mode_label_rmonly');
    var header      = document.getElementById('rm_avail_header');
    var chkAll      = document.getElementById('rm_chk_all');
    var sumModeWip  = document.getElementById('sum_mode_rmwip');
    var sumModeOnly = document.getElementById('sum_mode_rmonly');
    var sumLblWip   = document.getElementById('sum_mode_label_rmwip');
    var sumLblOnly  = document.getElementById('sum_mode_label_rmonly');

    /* ─── Format helpers ─── */
    function fmtNum(n) {
        if (isNaN(n)) return '0.00';
        return Number(n).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function fmt(n) { return n <= 0 ? '—' : fmtNum(n); }

    /* ─── RM Purchase Requirement table: recalculate on radio toggle ─── */
    function recalculate() {
        if (!modeRmWip) return;
        var useWip = modeRmWip.checked;

        /* Header label */
        if (header) header.innerHTML = 'Available<br><span style="font-size:9px;font-weight:400;">(' + (useWip ? 'RM+WIP' : 'RM Only') + ')</span>';

        /* Toggle label styles */
        if (lblRmWip) {
            lblRmWip.style.background  = useWip ? '#1f4e3a' : '#2a2a2a';
            lblRmWip.style.border      = useWip ? '1px solid #34d399' : '1px solid #555';
            lblRmWip.style.color       = useWip ? '#34d399' : '#94a3b8';
        }
        if (lblRmOnly) {
            lblRmOnly.style.background = !useWip ? '#4a2a10' : '#2a2a2a';
            lblRmOnly.style.border     = !useWip ? '1px solid #fb923c' : '1px solid #555';
            lblRmOnly.style.color      = !useWip ? '#fb923c' : '#94a3b8';
        }

        /* Recalculate each data row */
        var rows = document.querySelectorAll('.rm-data-row');
        var totalAvail = 0, totalPurch = 0;
        rows.forEach(function(row) {
            var rmStock  = parseFloat(row.dataset.rmStock)  || 0;
            var wipStock = parseFloat(row.dataset.wipStock) || 0;
            var fgNeeded = parseFloat(row.dataset.fgNeeded) || 0;
            var avail    = useWip ? (rmStock + wipStock) : rmStock;
            var purchase = Math.max(0, fgNeeded - avail);
            totalAvail  += avail;
            totalPurch  += purchase;

            var availCell = row.querySelector('.rm-avail-cell');
            var purchCell = row.querySelector('.rm-purchase-cell');
            var statCell  = row.querySelector('.rm-status-cell');
            var chk       = row.querySelector('.rm-row-chk');
            if (availCell) availCell.textContent = fmtNum(avail);
            if (purchCell) {
                purchCell.dataset.purchase = purchase;
                purchCell.textContent = purchase > 0 ? fmtNum(purchase) : '—';
                purchCell.style.color = purchase > 0 ? '#f87171' : '#34d399';
            }
            if (statCell) {
                statCell.textContent = purchase > 0 ? '⚠ Purchase Needed' : '✓ RM Sufficient';
                statCell.style.color = purchase > 0 ? '#f87171' : '#34d399';
            }
            if (chk) chk.dataset.purchase = purchase;
        });

        /* Grand total row */
        var tRow = document.getElementById('rm_grand_total_row');
        if (tRow) {
            var ta = tRow.querySelector('.rm-avail-cell');
            var tp = tRow.querySelector('.rm-purchase-cell');
            if (ta) ta.textContent = fmtNum(totalAvail);
            if (tp) {
                tp.textContent = totalPurch > 0 ? fmtNum(totalPurch) : '✓ 0';
                tp.style.color = totalPurch > 0 ? '#f87171' : '#34d399';
            }
        }
        buildSummary();
    }

    /* ─── PO Detail Modal ─── */
    window.showPoModal = function(rmName, poJson) {
        var modal     = document.getElementById('po_detail_modal');
        var modalBody = document.getElementById('po_modal_body');
        var modalTitle= document.getElementById('po_modal_title');
        if (!modal) return;
        var poList = [];
        try { poList = JSON.parse(poJson); } catch(e) {}
        modalTitle.textContent = 'PO Details — ' + rmName;
        var html = '';
        if (!poList.length) {
            html = '<p style="color:#6b7280; font-style:italic;">No PO found for this item.</p>';
        } else {
            html = '<table style="width:100%; border-collapse:collapse; font-size:11px;">' +
                '<thead><tr style="background:#303030; border-bottom:2px solid #555;">' +
                '<th style="padding:7px 8px; color:#fbbf24;">PO No</th>' +
                '<th style="padding:7px 8px; color:#94a3b8;">Date</th>' +
                '<th style="padding:7px 8px; color:#94a3b8;">Supplier</th>' +
                '<th style="padding:7px 8px; text-align:right; color:#fbbf24;">Ordered</th>' +
                '<th style="padding:7px 8px; text-align:right; color:#34d399;">Received</th>' +
                '<th style="padding:7px 8px; text-align:right; color:#fb923c;">Pending</th>' +
                '<th style="padding:7px 8px; color:#94a3b8;">Stage</th>' +
                '</tr></thead><tbody>';
            poList.forEach(function(po) {
                var rem = (parseFloat(po.po_qty)||0) - (parseFloat(po.recv_qty)||0);
                html += '<tr style="border-bottom:1px solid #3a3a3a;">' +
                    '<td style="padding:7px 8px; color:#fbbf24; font-weight:700;">' + po.po_no + '</td>' +
                    '<td style="padding:7px 8px; color:#cbd5e1;">' + po.po_date + '</td>' +
                    '<td style="padding:7px 8px; color:#ffffff;">' + (po.supplier_name || '—') + '</td>' +
                    '<td style="padding:7px 8px; text-align:right; color:#fbbf24; font-weight:700;">' + fmtNum(po.po_qty) + '</td>' +
                    '<td style="padding:7px 8px; text-align:right; color:#34d399; font-weight:700;">' + fmtNum(po.recv_qty) + '</td>' +
                    '<td style="padding:7px 8px; text-align:right; font-weight:800; color:' + (rem > 0 ? '#fb923c' : '#34d399') + ';">' + (rem > 0 ? fmtNum(rem) : '✓ Complete') + '</td>' +
                    '<td style="padding:7px 8px; color:#94a3b8; font-size:10px;">Stage ' + po.stage + '</td>' +
                    '</tr>';
            });
            html += '</tbody></table>';
        }
        modalBody.innerHTML = html;
        modal.style.display = 'flex';
    };

    /* ─── Build / Rebuild RM Purchase Summary table ─── */
    function buildSummary() {
        var useWipMain = modeRmWip ? modeRmWip.checked : true;
        var useWipSum  = sumModeWip ? sumModeWip.checked : true;

        /* Summary radio label styles */
        if (sumLblWip) {
            sumLblWip.style.background = useWipSum ? '#1f4e3a' : '#2a2a2a';
            sumLblWip.style.border     = useWipSum ? '1px solid #34d399' : '1px solid #555';
            sumLblWip.style.color      = useWipSum ? '#34d399' : '#94a3b8';
        }
        if (sumLblOnly) {
            sumLblOnly.style.background = !useWipSum ? '#4a2a10' : '#2a2a2a';
            sumLblOnly.style.border     = !useWipSum ? '1px solid #fb923c' : '1px solid #555';
            sumLblOnly.style.color      = !useWipSum ? '#fb923c' : '#94a3b8';
        }
        var sumHdr = document.getElementById('sum_avail_col_hdr');
        if (sumHdr) sumHdr.innerHTML = 'Available<br><span style="font-weight:400;font-size:9px;">(' + (useWipSum ? 'RM+WIP' : 'RM Only') + ')</span>';

        var body     = document.getElementById('rm_order_summary_body');
        var emptyRow = document.getElementById('rm_summary_empty_row');
        var totalRow = document.getElementById('rm_summary_total_row');
        var grandTd  = document.getElementById('rm_summary_grand_total');
        var poTd     = document.getElementById('rm_summary_po_total');
        var recvTd   = document.getElementById('rm_summary_recv_total');
        var remTd    = document.getElementById('rm_summary_rem_total');
        if (!body) return;

        /* Collect checked → group by rm_id */
        var groups = {};
        document.querySelectorAll('.rm-row-chk:checked').forEach(function(chk) {
            var rmId     = chk.dataset.rmId;
            var rmStock  = parseFloat(chk.dataset.rmStock)  || 0;
            var wipStock = parseFloat(chk.dataset.wipStock) || 0;
            var fgNeeded = parseFloat(chk.dataset.fgNeeded) || 0;
            var product  = chk.dataset.fgProduct + ' (' + chk.dataset.fgGrade + ')';
            var poData   = [];
            try { poData = JSON.parse(chk.dataset.po || '[]'); } catch(e) {}

            if (!groups[rmId]) {
                groups[rmId] = {
                    rm_name:   chk.dataset.rmName,
                    rm_stock:  rmStock,
                    wip_stock: wipStock,
                    fg_needed: fgNeeded,
                    products:  [product],
                    po_data:   poData
                };
            } else {
                groups[rmId].fg_needed += fgNeeded;
                groups[rmId].products.push(product);
                // Merge PO data (avoid duplicates by po_no)
                var existing = groups[rmId].po_data.map(function(p){ return p.po_no; });
                poData.forEach(function(po) {
                    if (existing.indexOf(po.po_no) === -1) groups[rmId].po_data.push(po);
                });
            }
        });

        var rmIds = Object.keys(groups);

        /* Clear existing rows */
        body.querySelectorAll('tr.rm-summary-row').forEach(function(r){ r.remove(); });

        if (rmIds.length === 0) {
            emptyRow.style.display = '';
            totalRow.style.display = 'none';
            return;
        }
        emptyRow.style.display = 'none';
        totalRow.style.display = '';

        var grandTotal = 0, totalPo = 0, totalRecv = 0, totalRem = 0;

        rmIds.forEach(function(rmId) {
            var g       = groups[rmId];
            var avail   = useWipSum ? (g.rm_stock + g.wip_stock) : g.rm_stock;
            var toPurch = Math.max(0, g.fg_needed - avail);
            grandTotal += toPurch;

            /* PO summary for this RM */
            var poOrderedTotal = 0, poRecvTotal = 0, poRemTotal = 0;
            var supplierHtml = '';
            if (g.po_data && g.po_data.length) {
                var supplierGroups = {};
                g.po_data.forEach(function(po) {
                    poOrderedTotal += parseFloat(po.po_qty)  || 0;
                    poRecvTotal    += parseFloat(po.recv_qty) || 0;
                    poRemTotal     += Math.max(0, (parseFloat(po.po_qty)||0) - (parseFloat(po.recv_qty)||0));
                    var sup = po.supplier_name || 'Unknown';
                    if (!supplierGroups[sup]) supplierGroups[sup] = [];
                    supplierGroups[sup].push(po);
                });
                totalPo   += poOrderedTotal;
                totalRecv += poRecvTotal;
                totalRem  += poRemTotal;

                /* Build supplier clickable tags */
                Object.keys(supplierGroups).forEach(function(sup) {
                    var pos    = supplierGroups[sup];
                    var supQty = 0;
                    pos.forEach(function(p){ supQty += parseFloat(p.po_qty)||0; });
                    var poJsonAttr = sup.replace(/'/g,"&#39;");
                    var allPoJson = JSON.stringify(pos).replace(/"/g,'&quot;');
                    supplierHtml += '<span onclick="showPoModal(\''+poJsonAttr+'\',\''+allPoJson+'\')" ' +
                        'style="cursor:pointer; display:inline-block; margin:1px 2px; padding:2px 8px; border-radius:10px; font-size:10px; font-weight:600; background:#1a2a4a; color:#60a5fa; border:1px solid #2a4a7a;" ' +
                        'title="Click to view PO details">' +
                        sup + ' <span style="color:#fbbf24;">' + fmtNum(supQty) + '</span></span>';
                });
            } else {
                supplierHtml = '<span style="color:#4b5563; font-size:10px; font-style:italic;">No PO</span>';
            }

            var tr = document.createElement('tr');
            tr.className = 'rm-summary-row';
            tr.setAttribute('data-rmid', rmId);
            tr.style.borderBottom = '1px solid #3a3a3a';
            tr.innerHTML =
                '<td style="padding:8px; color:#fbbf24; font-weight:700; white-space:nowrap;">' + g.rm_name + '</td>' +
                '<td style="padding:8px 6px; color:#cbd5e1; font-size:10px; line-height:1.5;">' + g.products.join('<br>') + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700;">' + fmtNum(g.rm_stock) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700;">' + fmtNum(g.wip_stock) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700;">' + fmtNum(avail) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; font-weight:800; font-size:13px; border-left:1px solid #4a1a1a; color:' + (toPurch > 0 ? '#f87171' : '#34d399') + ';">' +
                    (toPurch > 0 ? fmtNum(toPurch) : '✓ Covered') + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#fbbf24; font-weight:700; border-left:1px solid #4a3a1a;">' + (poOrderedTotal > 0 ? fmtNum(poOrderedTotal) : '—') + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700;">' + (poRecvTotal > 0 ? fmtNum(poRecvTotal) : '—') + '</td>' +
                '<td style="padding:8px 6px; text-align:right; font-weight:700; color:' + (poRemTotal > 0 ? '#fb923c' : '#6b7280') + ';">' + (poRemTotal > 0 ? fmtNum(poRemTotal) : '—') + '</td>' +
                '<td style="padding:8px 6px;">' + supplierHtml + '</td>' +
                '<td style="padding:8px 6px; text-align:center;">' +
                    '<button data-rmid="' + rmId + '" class="rm-remove-btn" style="font-size:9px; background:#3a1a1a; color:#f87171; border:1px solid #f87171; border-radius:3px; padding:2px 7px; cursor:pointer;">✕ Remove</button>' +
                '</td>';
            body.appendChild(tr);
        });

        /* Update totals */
        if (grandTd) { grandTd.textContent = grandTotal > 0 ? fmtNum(grandTotal) : '✓ 0'; grandTd.style.color = grandTotal > 0 ? '#f87171' : '#34d399'; }
        if (poTd)    { poTd.textContent   = totalPo   > 0 ? fmtNum(totalPo)   : '—'; }
        if (recvTd)  { recvTd.textContent = totalRecv > 0 ? fmtNum(totalRecv) : '—'; }
        if (remTd)   { remTd.textContent  = totalRem  > 0 ? fmtNum(totalRem)  : '—'; remTd.style.color = totalRem > 0 ? '#fb923c' : '#34d399'; }

        /* Attach remove button listeners (after DOM insertion) */
        body.querySelectorAll('.rm-remove-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                var rid = this.getAttribute('data-rmid');
                document.querySelectorAll('.rm-row-chk[data-rm-id="' + rid + '"]').forEach(function(c) {
                    c.checked = false;
                });
                rmSaveChecked();
                buildSummary();
                updateSelectAll();
            });
        });
    }

    /* ─── Clear All ─── */
    window.rmClearAll = function() {
        document.querySelectorAll('.rm-row-chk').forEach(function(c) { c.checked = false; });
        rmSaveChecked();
        buildSummary();
        updateSelectAll();
    };

    /* ─── LocalStorage ─── */
    window.rmSaveChecked = function() {
        var checked = [];
        document.querySelectorAll('.rm-row-chk:checked').forEach(function(c) { checked.push(c.dataset.chkId); });
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(checked)); } catch(e) {}
    };

    function rmLoadChecked() {
        var saved = null;
        try { saved = JSON.parse(localStorage.getItem(STORAGE_KEY)); } catch(e) {}
        /* If no saved state → check all by default */
        if (!saved) {
            document.querySelectorAll('.rm-row-chk').forEach(function(c) { c.checked = true; });
            return;
        }
        document.querySelectorAll('.rm-row-chk').forEach(function(c) { c.checked = false; });
        saved.forEach(function(chkId) {
            var el = document.getElementById('chk_' + chkId);
            if (el) el.checked = true;
        });
    }

    /* ─── Update Select All state ─── */
    function updateSelectAll() {
        var all     = document.querySelectorAll('.rm-row-chk');
        var chkd    = document.querySelectorAll('.rm-row-chk:checked');
        if (chkAll) {
            chkAll.indeterminate = chkd.length > 0 && chkd.length < all.length;
            chkAll.checked       = all.length > 0 && chkd.length === all.length;
        }
    }

    /* ─── Checkbox change listeners ─── */
    document.querySelectorAll('.rm-row-chk').forEach(function(chk) {
        chk.addEventListener('change', function() {
            rmSaveChecked();
            buildSummary();
            updateSelectAll();
        });
    });

    /* ─── Select All ─── */
    if (chkAll) {
        chkAll.addEventListener('change', function() {
            document.querySelectorAll('.rm-row-chk').forEach(function(c) { c.checked = chkAll.checked; });
            rmSaveChecked();
            buildSummary();
        });
    }

    /* ─── Summary radio toggle ─── */
    if (sumModeWip)  sumModeWip.addEventListener('change',  buildSummary);
    if (sumModeOnly) sumModeOnly.addEventListener('change', buildSummary);

    /* ─── Main radio toggle (RM Purchase Requirement table) ─── */
    if (modeRmWip)  modeRmWip.addEventListener('change',  recalculate);
    if (modeRmOnly) modeRmOnly.addEventListener('change', recalculate);

    /* ─── Init ─── */
    recalculate();
    rmLoadChecked();
    buildSummary();
    updateSelectAll();

})();
</script>


    /* ─── Recalculate all rows (radio toggle) ─── */
    function recalculate() {
        var useWip = modeRmWip.checked;

        /* Header label */
        header.innerHTML = 'Available<br><span style="font-size:9px;font-weight:400;">(' + (useWip ? 'RM+WIP' : 'RM Only') + ')</span>';
        var summHdr = document.getElementById('summary_avail_header');
        if (summHdr) summHdr.textContent = 'Available (' + (useWip ? 'RM+WIP' : 'RM Only') + ')';

        /* Toggle label styles */
        lblRmWip.style.background  = useWip ? '#1f4e3a' : '#2a2a2a';
        lblRmWip.style.border      = useWip ? '1px solid #34d399' : '1px solid #555';
        lblRmWip.style.color       = useWip ? '#34d399' : '#94a3b8';
        lblRmOnly.style.background = !useWip ? '#4a2a10' : '#2a2a2a';
        lblRmOnly.style.border     = !useWip ? '1px solid #fb923c' : '1px solid #555';
        lblRmOnly.style.color      = !useWip ? '#fb923c' : '#94a3b8';

        /* Recalculate each data row */
        var rows = document.querySelectorAll('.rm-data-row');
        var totalAvail = 0, totalPurch = 0;
        rows.forEach(function(row) {
            var rmStock  = parseFloat(row.dataset.rmStock)  || 0;
            var wipStock = parseFloat(row.dataset.wipStock) || 0;
            var fgNeeded = parseFloat(row.dataset.fgNeeded) || 0;
            var avail    = useWip ? (rmStock + wipStock) : rmStock;
            var purchase = Math.max(0, fgNeeded - avail);
            totalAvail  += avail;
            totalPurch  += purchase;

            var availCell = row.querySelector('.rm-avail-cell');
            var purchCell = row.querySelector('.rm-purchase-cell');
            var statCell  = row.querySelector('.rm-status-cell');
            var chk       = row.querySelector('.rm-row-chk');
            if (availCell) availCell.textContent = fmtNum(avail);
            if (purchCell) {
                purchCell.dataset.purchase = purchase;
                purchCell.textContent = purchase > 0 ? fmtNum(purchase) : '—';
                purchCell.style.color = purchase > 0 ? '#f87171' : '#34d399';
            }
            if (statCell) {
                statCell.textContent = purchase > 0 ? '⚠ Purchase Needed' : '✓ RM Sufficient';
                statCell.style.color = purchase > 0 ? '#f87171' : '#34d399';
            }
            /* Update checkbox data-purchase so summary stays accurate */
            if (chk) {
                chk.dataset.purchase = purchase;
            }
        });

        /* Grand total row */
        var tRow = document.getElementById('rm_grand_total_row');
        if (tRow) {
            var ta = tRow.querySelector('.rm-avail-cell');
            var tp = tRow.querySelector('.rm-purchase-cell');
            if (ta) ta.textContent = fmtNum(totalAvail);
            if (tp) {
                tp.textContent = totalPurch > 0 ? fmtNum(totalPurch) : '✓ 0';
                tp.style.color = totalPurch > 0 ? '#f87171' : '#34d399';
            }
        }

        /* Rebuild summary (purchase values changed) */
        buildSummary();
    }

    /* ─── Build / Rebuild RM Purchase Summary table ─── */
    function buildSummary() {
        var useWip   = modeRmWip.checked;
        var body     = document.getElementById('rm_order_summary_body');
        var emptyRow = document.getElementById('rm_summary_empty_row');
        var totalRow = document.getElementById('rm_summary_total_row');
        var grandTd  = document.getElementById('rm_summary_grand_total');
        if (!body) return;

        /* Collect checked rows → group by rm_id */
        var checked  = document.querySelectorAll('.rm-row-chk:checked');
        var groups   = {}; /* rm_id → {rm_name, rm_stock, wip_stock, fg_needed_total, products:[]} */

        checked.forEach(function(chk) {
            var rmId     = chk.dataset.rmId;
            var rmStock  = parseFloat(chk.dataset.rmStock)  || 0;
            var wipStock = parseFloat(chk.dataset.wipStock) || 0;
            var fgNeeded = parseFloat(chk.dataset.fgNeeded) || 0;
            var product  = chk.dataset.fgProduct + ' (' + chk.dataset.fgGrade + ')';

            if (!groups[rmId]) {
                groups[rmId] = {
                    rm_name:    chk.dataset.rmName,
                    rm_stock:   rmStock,
                    wip_stock:  wipStock,
                    fg_needed:  fgNeeded,
                    products:   [product]
                };
            } else {
                /* Same RM used for another product — accumulate fg_needed */
                groups[rmId].fg_needed  += fgNeeded;
                /* Stock is same physical stock, don't double-count */
                groups[rmId].products.push(product);
            }
        });

        var rmIds = Object.keys(groups);

        /* Clear body (except empty row) */
        var existingRows = body.querySelectorAll('tr.rm-summary-row');
        existingRows.forEach(function(r){ r.remove(); });

        if (rmIds.length === 0) {
            emptyRow.style.display = '';
            totalRow.style.display = 'none';
            return;
        }
        emptyRow.style.display = 'none';
        totalRow.style.display = '';

        var grandTotal = 0;

        rmIds.forEach(function(rmId) {
            var g       = groups[rmId];
            var avail   = useWip ? (g.rm_stock + g.wip_stock) : g.rm_stock;
            var toPurch = Math.max(0, g.fg_needed - avail);
            grandTotal += toPurch;

            var tr = document.createElement('tr');
            tr.className = 'rm-summary-row';
            tr.style.borderBottom = '1px solid #3a3a3a';
            tr.innerHTML =
                '<td style="padding:8px; color:#fbbf24; font-weight:700; white-space:nowrap;">' + g.rm_name + '</td>' +
                '<td style="padding:8px 6px; color:#cbd5e1; font-size:10px;">' + g.products.join('<br>') + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#34d399; font-weight:700;">' + fmtNum(g.rm_stock) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#60a5fa; font-weight:700;">' + fmtNum(g.wip_stock) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; color:#a78bfa; font-weight:700;">' + fmtNum(avail) + '</td>' +
                '<td style="padding:8px 6px; text-align:right; font-weight:800; font-size:13px; border-left:1px solid #4a1a1a; color:' + (toPurch > 0 ? '#f87171' : '#34d399') + ';">' +
                    (toPurch > 0 ? fmtNum(toPurch) : '✓ Covered') +
                '</td>' +
                '<td style="padding:8px 6px; text-align:center;">' +
                    '<button onclick="rmUncheckById(' + JSON.stringify(rmId) + ')" style="font-size:9px; background:#3a1a1a; color:#f87171; border:1px solid #f87171; border-radius:3px; padding:2px 7px; cursor:pointer;">Remove</button>' +
                '</td>';
            body.appendChild(tr);
        });

        if (grandTd) {
            grandTd.textContent = grandTotal > 0 ? fmtNum(grandTotal) : '✓ 0';
            grandTd.style.color = grandTotal > 0 ? '#f87171' : '#34d399';
        }
    }

    /* ─── Uncheck all rows for a given rm_id ─── */
    window.rmUncheckById = function(rmId) {
        document.querySelectorAll('.rm-row-chk[data-rm-id="' + rmId + '"]').forEach(function(c) {
            c.checked = false;
            c.closest('tr').style.outline = '';
        });
        rmSaveChecked();
        buildSummary();
        updateSelectAll();
    };

    /* ─── LocalStorage helpers ─── */
    window.rmSaveChecked = function() {
        var checked = [];
        document.querySelectorAll('.rm-row-chk:checked').forEach(function(c) {
            checked.push(c.dataset.chkId);
        });
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify(checked)); } catch(e) {}
    };

    function rmLoadChecked() {
        try {
            var saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
            saved.forEach(function(chkId) {
                var el = document.getElementById('chk_' + chkId);
                if (el) {
                    el.checked = true;
                    highlightRow(el, true);
                }
            });
        } catch(e) {}
    }

    /* ─── Highlight row when checked ─── */
    function highlightRow(chk, checked) {
        var row = chk.closest('tr');
        if (row) row.style.outline = checked ? '2px solid #34d399' : '';
    }

    /* ─── Update Select All state ─── */
    function updateSelectAll() {
        var all     = document.querySelectorAll('.rm-row-chk');
        var checked = document.querySelectorAll('.rm-row-chk:checked');
        if (chkAll) {
            chkAll.indeterminate = checked.length > 0 && checked.length < all.length;
            chkAll.checked       = all.length > 0 && checked.length === all.length;
        }
    }

    /* ─── Attach checkbox listeners ─── */
    document.querySelectorAll('.rm-row-chk').forEach(function(chk) {
        chk.addEventListener('change', function() {
            highlightRow(chk, chk.checked);
            rmSaveChecked();
            buildSummary();
            updateSelectAll();
        });
    });

    /* ─── Select All ─── */
    if (chkAll) {
        chkAll.addEventListener('change', function() {
            var toCheck = chkAll.checked;
            document.querySelectorAll('.rm-row-chk').forEach(function(c) {
                c.checked = toCheck;
                highlightRow(c, toCheck);
            });
            rmSaveChecked();
            buildSummary();
        });
    }

    /* ─── Radio toggle ─── */
    if (modeRmWip)  modeRmWip.addEventListener('change',  recalculate);
    if (modeRmOnly) modeRmOnly.addEventListener('change', recalculate);

    /* ─── Init on page load ─── */
    recalculate();   // apply radio state
    rmLoadChecked(); // restore checked from localStorage
    buildSummary();  // build summary table
    updateSelectAll();

})();
</script>
