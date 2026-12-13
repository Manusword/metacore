<?php
$pg_rows = (isset($product_grade_wise) && is_array($product_grade_wise)) ? $product_grade_wise : array();
$g_rows  = (isset($grade_wise) && is_array($grade_wise)) ? $grade_wise : array();
$p_rows  = (isset($product_wise) && is_array($product_wise)) ? $product_wise : array();
$gp_rows = (isset($grade_product_wise) && is_array($grade_product_wise)) ? $grade_product_wise : array();
$all_c   = (isset($all_customers_wise) && is_array($all_customers_wise)) ? $all_customers_wise : array();
$c1_rows = (isset($customer_wise1) && is_array($customer_wise1)) ? $customer_wise1 : array();
$c2_rows = (isset($customer_wise2) && is_array($customer_wise2)) ? $customer_wise2 : array();
$ct_rows = (isset($com_type_wise) && is_array($com_type_wise)) ? $com_type_wise : array();
$st_rows = (isset($state_wise) && is_array($state_wise)) ? $state_wise : array();
$sp_rows = (isset($person_wise) && is_array($person_wise)) ? $person_wise : array();
$mx_rows = (isset($sscp_wise) && is_array($sscp_wise)) ? $sscp_wise : array();

// Calculate Top Executive KPIs from product_grade_wise (fallback to all_customers_wise)
$kpi_src = !empty($pg_rows) ? $pg_rows : $all_c;
$kpi_ord = 0.0; $kpi_disp = 0.0; $kpi_amt = 0.0;
foreach ($kpi_src as $kr) {
    $kpi_ord  += floatval($kr['order_qty']);
    $kpi_disp += floatval($kr['send_qty']);
    $kpi_amt  += floatval($kr['send_amt']);
}
$kpi_pend = max(0, round($kpi_ord - $kpi_disp, 2));
$kpi_pct  = ($kpi_ord > 0) ? min(100, round(($kpi_disp / $kpi_ord) * 100, 1)) : 0;
$kpi_avg  = ($kpi_disp > 0) ? round($kpi_amt / $kpi_disp, 2) : 0;

if (!function_exists('ss_render_pct')) {
    function ss_render_pct($ord, $disp) {
        $pct = ($ord > 0) ? min(100, round(($disp / $ord) * 100, 1)) : 0;
        $clr = ($pct >= 90) ? 'var(--erp-green)' : (($pct >= 40) ? 'var(--erp-amber)' : 'var(--erp-red)');
        return '<span class="ss-prog"><span class="ss-prog-fill" style="width:' . $pct . '%;"></span></span>'
             . '<b style="color:' . $clr . '; font-size:11px;">' . $pct . '%</b>';
    }
}
?>

<!-- Executive KPI Strip -->
<div class="ss-kpi-grid">
    <div class="ss-kpi">
        <div class="ss-kpi-lbl">Total Ordered Qty</div>
        <div class="ss-kpi-val"><?php echo number_format($kpi_ord, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Kg</span></div>
        <div class="ss-kpi-sub"><?php echo count($pg_rows); ?> Product-Grade combo(s)</div>
    </div>
    <div class="ss-kpi cyan">
        <div class="ss-kpi-lbl">Total Dispatched Qty</div>
        <div class="ss-kpi-val" style="color:var(--erp-cyan);"><?php echo number_format($kpi_disp, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Kg</span></div>
        <div class="ss-kpi-sub"><?php echo ss_render_pct($kpi_ord, $kpi_disp); ?> fulfilled</div>
    </div>
    <div class="ss-kpi amber">
        <div class="ss-kpi-lbl">Pending Order Balance</div>
        <div class="ss-kpi-val" style="color:<?php echo ($kpi_pend > 0) ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;"><?php echo number_format($kpi_pend, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Kg</span></div>
        <div class="ss-kpi-sub">Yet to be dispatched</div>
    </div>
    <div class="ss-kpi green">
        <div class="ss-kpi-lbl">Total Dispatched Value</div>
        <div class="ss-kpi-val" style="color:var(--erp-green);">₹<?php echo number_format($kpi_amt, 2); ?></div>
        <div class="ss-kpi-sub"><?php echo count($all_c); ?> active customer(s)</div>
    </div>
    <div class="ss-kpi purple">
        <div class="ss-kpi-lbl">Avg Realisation Rate</div>
        <div class="ss-kpi-val">₹<?php echo number_format($kpi_avg, 2); ?> <span style="font-size:12px; color:var(--erp-text-muted);">/Kg</span></div>
        <div class="ss-kpi-sub">Weighted dispatch average</div>
    </div>
</div>

<!-- Tabs Bar -->
<div class="ss-tab-bar">
    <div class="ss-tabs">
        <button type="button" class="ss-tab-btn active" id="ss_btn_prod" onclick="switchSsTab('prod');">1. Product &amp; Grade (<?php echo count($pg_rows); ?>)</button>
        <button type="button" class="ss-tab-btn" id="ss_btn_cust" onclick="switchSsTab('cust');">2. Customers &amp; Segment (<?php echo count($all_c); ?>)</button>
        <button type="button" class="ss-tab-btn" id="ss_btn_geo" onclick="switchSsTab('geo');">3. State &amp; Sales Person (<?php echo count($st_rows); ?>)</button>
        <button type="button" class="ss-tab-btn" id="ss_btn_matrix" onclick="switchSsTab('matrix');">4. Full Matrix (<?php echo count($mx_rows); ?>)</button>
        <button type="button" class="ss-tab-btn" id="ss_btn_all" onclick="switchSsTab('all');">View All</button>
    </div>
    <span style="font-size:11px; color:var(--erp-text-muted);">
        Period: <b><?php echo !empty($search_date1) ? date('d M Y', strtotime($search_date1)) : '-'; ?></b> to <b><?php echo !empty($search_date2) ? date('d M Y', strtotime($search_date2)) : '-'; ?></b>
    </span>
</div>

<!-- ========================================================= -->
<!-- TAB 1: PRODUCT & GRADE BREAKDOWN                          -->
<!-- ========================================================= -->
<div class="ss-pane" id="ss_pane_prod">
    <!-- 1A. Product & Grade Wise -->
    <div class="ss-tbl-card">
        <div class="ss-tbl-head">
            <span class="ss-tbl-title">Rope / Strand Product &amp; Grade Wise Summary</span>
            <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_107', 'Product_Grade_Sales');">Export Excel</button>
        </div>
        <div class="table-responsive">
            <table class="ss-tbl" id="printed_table_107">
                <thead>
                    <tr>
                        <th style="width:36px;">#</th>
                        <th>Rope / Strand Product</th>
                        <th>Dia / Size</th>
                        <th>Grade</th>
                        <th class="text-right">Order Qty (Kg)</th>
                        <th class="text-right">Dispatched (Kg)</th>
                        <th class="text-right">Pending (Kg)</th>
                        <th>Fulfillment</th>
                        <th class="text-right">Dispatch Amt (₹)</th>
                        <th class="text-right">Avg Rate (₹/Kg)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                    if (empty($pg_rows)) { ?>
                        <tr><td colspan="10" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No order/dispatch records found in this date range.</td></tr>
                    <?php } else { $i = 1; foreach ($pg_rows as $r) {
                        $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                        $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                        $avg = ($dq > 0) ? ($am / $dq) : 0;
                    ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['pname'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($r['size'] ?: '-'); ?></td>
                            <td><span class="ss-grade-pill"><?php echo htmlspecialchars($r['gname'] ?: '-'); ?></span></td>
                            <td class="text-right"><?php echo number_format($oq, 2); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-cyan);"><?php echo number_format($dq, 2); ?></td>
                            <td class="text-right" style="font-weight:700; color:<?php echo ($pq > 0) ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;"><?php echo number_format($pq, 2); ?></td>
                            <td style="white-space:nowrap;"><?php echo ss_render_pct($oq, $dq); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo number_format($am, 2); ?></td>
                            <td class="text-right"><?php echo $avg > 0 ? ('₹' . number_format($avg, 2)) : '-'; ?></td>
                        </tr>
                    <?php } } ?>
                </tbody>
                <?php if (!empty($pg_rows)) { ?>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL</td>
                        <td class="text-right"><?php echo number_format($t_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($t_disp, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($t_pend, 2); ?></td>
                        <td><?php echo ss_render_pct($t_ord, $t_disp); ?></td>
                        <td class="text-right" style="color:var(--erp-green);">₹<?php echo number_format($t_amt, 2); ?></td>
                        <td class="text-right"><?php echo ($t_disp > 0) ? ('₹' . number_format($t_amt / $t_disp, 2)) : '-'; ?></td>
                    </tr>
                </tfoot>
                <?php } ?>
            </table>
        </div>
    </div>

    <div class="row">
        <!-- 1B. Grade Wise -->
        <div class="col-lg-6">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Grade Wise Summary (SS / GI)</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_104', 'Grade_Wise_Sales');">Export Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_104">
                        <thead>
                            <tr>
                                <th style="width:32px;">#</th>
                                <th>Grade</th>
                                <th class="text-right">Order (Kg)</th>
                                <th class="text-right">Dispatch (Kg)</th>
                                <th class="text-right">Pending (Kg)</th>
                                <th>%</th>
                                <th class="text-right">Amt (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                            if (empty($g_rows)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No records</td></tr>
                            <?php } else { $i = 1; foreach ($g_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><span class="ss-grade-pill"><?php echo htmlspecialchars($r['gname'] ?: 'Unspecified'); ?></span></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($pq, 1); ?></td>
                                    <td style="white-space:nowrap;"><?php echo ($oq > 0) ? round(($dq / $oq) * 100, 1) . '%' : '0%'; ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($g_rows)) { ?>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="text-right"><?php echo number_format($t_ord, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_disp, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_pend, 1); ?></td>
                                <td><?php echo ($t_ord > 0) ? round(($t_disp / $t_ord) * 100, 1) . '%' : '0%'; ?></td>
                                <td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- 1C. Product Size Wise -->
        <div class="col-lg-6">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Product Size Wise Summary</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_106', 'Product_Size_Sales');">Export Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_106">
                        <thead>
                            <tr>
                                <th style="width:32px;">#</th>
                                <th>Product</th>
                                <th>Size</th>
                                <th class="text-right">Order (Kg)</th>
                                <th class="text-right">Dispatch (Kg)</th>
                                <th class="text-right">Pending (Kg)</th>
                                <th class="text-right">Amt (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                            if (empty($p_rows)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No records</td></tr>
                            <?php } else { $i = 1; foreach ($p_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['pname'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($r['size'] ?: '-'); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($pq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($p_rows)) { ?>
                        <tfoot>
                            <tr>
                                <td colspan="3">TOTAL</td>
                                <td class="text-right"><?php echo number_format($t_ord, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_disp, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_pend, 1); ?></td>
                                <td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- TAB 2: CUSTOMERS & SEGMENT ANALYSIS                       -->
<!-- ========================================================= -->
<div class="ss-pane" id="ss_pane_cust" style="display:none;">
    <div class="ss-tbl-card">
        <div class="ss-tbl-head">
            <span class="ss-tbl-title">All Customers Sales &amp; Fulfillment Summary</span>
            <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_all_cust', 'All_Customers_Sales');">Export Excel</button>
        </div>
        <div class="table-responsive">
            <table class="ss-tbl" id="printed_table_all_cust">
                <thead>
                    <tr>
                        <th style="width:36px;">#</th>
                        <th>Customer Name</th>
                        <th>Segment</th>
                        <th>State</th>
                        <th class="text-right">Order Qty (Kg)</th>
                        <th class="text-right">Dispatched (Kg)</th>
                        <th class="text-right">Pending (Kg)</th>
                        <th>Fulfillment</th>
                        <th class="text-right">Dispatch Amt (₹)</th>
                        <th class="text-right">Avg Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                    if (empty($all_c)) { ?>
                        <tr><td colspan="10" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No customer records found.</td></tr>
                    <?php } else { $i = 1; foreach ($all_c as $r) {
                        $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                        $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                        $avg = ($dq > 0) ? ($am / $dq) : 0;
                    ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['cname'] ?: '-'); ?></td>
                            <td><span class="ss-grade-pill"><?php echo htmlspecialchars($r['ctype']); ?></span></td>
                            <td><?php echo htmlspecialchars($r['state']); ?></td>
                            <td class="text-right"><?php echo number_format($oq, 2); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-cyan);"><?php echo number_format($dq, 2); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-amber);"><?php echo number_format($pq, 2); ?></td>
                            <td style="white-space:nowrap;"><?php echo ss_render_pct($oq, $dq); ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo number_format($am, 2); ?></td>
                            <td class="text-right"><?php echo $avg > 0 ? ('₹' . number_format($avg, 2)) : '-'; ?></td>
                        </tr>
                    <?php } } ?>
                </tbody>
                <?php if (!empty($all_c)) { ?>
                <tfoot>
                    <tr>
                        <td colspan="4">TOTAL</td>
                        <td class="text-right"><?php echo number_format($t_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($t_disp, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($t_pend, 2); ?></td>
                        <td><?php echo ss_render_pct($t_ord, $t_disp); ?></td>
                        <td class="text-right" style="color:var(--erp-green);">₹<?php echo number_format($t_amt, 2); ?></td>
                        <td class="text-right"><?php echo ($t_disp > 0) ? ('₹' . number_format($t_amt / $t_disp, 2)) : '-'; ?></td>
                    </tr>
                </tfoot>
                <?php } ?>
            </table>
        </div>
    </div>

    <div class="row">
        <!-- Company Type Wise -->
        <div class="col-lg-4">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Company Type Wise</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_102', 'Company_Type_Sales');">Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_102">
                        <thead>
                            <tr><th>#</th><th>Type</th><th class="text-right">Order</th><th class="text-right">Dispatch</th><th class="text-right">Amt (₹)</th></tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_amt = 0;
                            if (empty($ct_rows)) { ?><tr><td colspan="5" class="text-center" style="padding:14px; color:var(--erp-text-muted);">No records</td></tr><?php }
                            else { $i = 1; foreach ($ct_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700;"><?php echo htmlspecialchars($r['type'] ?: 'Unspecified'); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($ct_rows)) { ?>
                        <tfoot><tr><td colspan="2">TOTAL</td><td class="text-right"><?php echo number_format($t_ord, 1); ?></td><td class="text-right"><?php echo number_format($t_disp, 1); ?></td><td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td></tr></tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Manufacturer Customer Wise -->
        <div class="col-lg-4">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Manufacturer Customers</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_105', 'Manufacturer_Sales');">Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_105">
                        <thead>
                            <tr><th>#</th><th>Customer</th><th class="text-right">Order</th><th class="text-right">Dispatch</th><th class="text-right">Amt (₹)</th></tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_amt = 0;
                            if (empty($c1_rows)) { ?><tr><td colspan="5" class="text-center" style="padding:14px; color:var(--erp-text-muted);">No Manufacturer orders</td></tr><?php }
                            else { $i = 1; foreach ($c1_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700;"><?php echo htmlspecialchars($r['cname']); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($c1_rows)) { ?>
                        <tfoot><tr><td colspan="2">TOTAL</td><td class="text-right"><?php echo number_format($t_ord, 1); ?></td><td class="text-right"><?php echo number_format($t_disp, 1); ?></td><td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td></tr></tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Trader Customer Wise -->
        <div class="col-lg-4">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Trader Customers</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_110', 'Trader_Sales');">Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_110">
                        <thead>
                            <tr><th>#</th><th>Trader</th><th class="text-right">Order</th><th class="text-right">Dispatch</th><th class="text-right">Amt (₹)</th></tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_amt = 0;
                            if (empty($c2_rows)) { ?><tr><td colspan="5" class="text-center" style="padding:14px; color:var(--erp-text-muted);">No Trader orders</td></tr><?php }
                            else { $i = 1; foreach ($c2_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700;"><?php echo htmlspecialchars($r['cname']); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($c2_rows)) { ?>
                        <tfoot><tr><td colspan="2">TOTAL</td><td class="text-right"><?php echo number_format($t_ord, 1); ?></td><td class="text-right"><?php echo number_format($t_disp, 1); ?></td><td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td></tr></tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- TAB 3: STATE & SALES PERSON PERFORMANCE                   -->
<!-- ========================================================= -->
<div class="ss-pane" id="ss_pane_geo" style="display:none;">
    <div class="row">
        <!-- State Wise -->
        <div class="col-lg-6">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">State Wise Sales Summary</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_101', 'State_Wise_Sales');">Export Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_101">
                        <thead>
                            <tr>
                                <th style="width:32px;">#</th>
                                <th>State</th>
                                <th class="text-right">Order (Kg)</th>
                                <th class="text-right">Dispatch (Kg)</th>
                                <th class="text-right">Pending (Kg)</th>
                                <th>Fulfillment</th>
                                <th class="text-right">Dispatch Amt (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                            if (empty($st_rows)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No state data</td></tr>
                            <?php } else { $i = 1; foreach ($st_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['state'] ?: 'Unspecified'); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($pq, 1); ?></td>
                                    <td style="white-space:nowrap;"><?php echo ss_render_pct($oq, $dq); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($st_rows)) { ?>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="text-right"><?php echo number_format($t_ord, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_disp, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_pend, 1); ?></td>
                                <td><?php echo ss_render_pct($t_ord, $t_disp); ?></td>
                                <td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sales Person Wise -->
        <div class="col-lg-6">
            <div class="ss-tbl-card">
                <div class="ss-tbl-head">
                    <span class="ss-tbl-title">Sales Person Performance</span>
                    <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_103', 'Sales_Person_Summary');">Export Excel</button>
                </div>
                <div class="table-responsive">
                    <table class="ss-tbl" id="printed_table_103">
                        <thead>
                            <tr>
                                <th style="width:32px;">#</th>
                                <th>Sales Person</th>
                                <th class="text-right">Order (Kg)</th>
                                <th class="text-right">Dispatch (Kg)</th>
                                <th class="text-right">Pending (Kg)</th>
                                <th>Fulfillment</th>
                                <th class="text-right">Dispatch Amt (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                            if (empty($sp_rows)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No sales person data</td></tr>
                            <?php } else { $i = 1; foreach ($sp_rows as $r) {
                                $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                                $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['sales_person'] ?: 'Direct / Unassigned'); ?></td>
                                    <td class="text-right"><?php echo number_format($oq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format($dq, 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($pq, 1); ?></td>
                                    <td style="white-space:nowrap;"><?php echo ss_render_pct($oq, $dq); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                        <?php if (!empty($sp_rows)) { ?>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="text-right"><?php echo number_format($t_ord, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_disp, 1); ?></td>
                                <td class="text-right"><?php echo number_format($t_pend, 1); ?></td>
                                <td><?php echo ss_render_pct($t_ord, $t_disp); ?></td>
                                <td class="text-right">₹<?php echo number_format($t_amt, 2); ?></td>
                            </tr>
                        </tfoot>
                        <?php } ?>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ========================================================= -->
<!-- TAB 4: COMPLETE MULTI-DIMENSIONAL MATRIX                  -->
<!-- ========================================================= -->
<div class="ss-pane" id="ss_pane_matrix" style="display:none;">
    <div class="ss-tbl-card">
        <div class="ss-tbl-head">
            <span class="ss-tbl-title">Detailed Sales Matrix (Sales Person &times; State &times; Customer &times; Product &times; Grade)</span>
            <div class="d-flex align-items-center" style="gap:6px;">
                <input type="text" class="form-control" style="width:200px; height:30px; font-size:11.5px;" placeholder="Filter matrix..." oninput="filterSsMatrix(this.value);">
                <button type="button" class="ss-exp-btn" onclick="exportSsTable('printed_table_109', 'Full_Sales_Matrix');">Export Excel</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="ss-tbl" id="printed_table_109">
                <thead>
                    <tr>
                        <th style="width:32px;">#</th>
                        <th>Sales Person</th>
                        <th>State</th>
                        <th>Customer</th>
                        <th>Product</th>
                        <th>Size</th>
                        <th>Grade</th>
                        <th class="text-right">Order (Kg)</th>
                        <th class="text-right">Dispatch (Kg)</th>
                        <th class="text-right">Pending (Kg)</th>
                        <th class="text-right">Dispatch Amt (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $t_ord = 0; $t_disp = 0; $t_pend = 0; $t_amt = 0;
                    if (empty($mx_rows)) { ?>
                        <tr><td colspan="11" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No records found in selected period.</td></tr>
                    <?php } else { $i = 1; foreach ($mx_rows as $r) {
                        $oq = floatval($r['order_qty']); $dq = floatval($r['send_qty']); $pq = max(0, $oq - $dq); $am = floatval($r['send_amt']);
                        $t_ord += $oq; $t_disp += $dq; $t_pend += $pq; $t_amt += $am;
                    ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo htmlspecialchars($r['sales_person'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($r['state'] ?: '-'); ?></td>
                            <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['cname'] ?: '-'); ?></td>
                            <td style="font-weight:600;"><?php echo htmlspecialchars($r['pname'] ?: '-'); ?></td>
                            <td><?php echo htmlspecialchars($r['size'] ?: '-'); ?></td>
                            <td><span class="ss-grade-pill"><?php echo htmlspecialchars($r['gname'] ?: '-'); ?></span></td>
                            <td class="text-right"><?php echo number_format($oq, 2); ?></td>
                            <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format($dq, 2); ?></td>
                            <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($pq, 2); ?></td>
                            <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format($am, 2); ?></td>
                        </tr>
                    <?php } } ?>
                </tbody>
                <?php if (!empty($mx_rows)) { ?>
                <tfoot>
                    <tr>
                        <td colspan="7">GRAND TOTAL</td>
                        <td class="text-right"><?php echo number_format($t_ord, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format($t_disp, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-amber);"><?php echo number_format($t_pend, 2); ?></td>
                        <td class="text-right" style="color:var(--erp-green);">₹<?php echo number_format($t_amt, 2); ?></td>
                    </tr>
                </tfoot>
                <?php } ?>
            </table>
        </div>
    </div>
</div>
