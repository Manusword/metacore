<?php
$from_date         = isset($dash['from_date']) ? $dash['from_date'] : date('Y-m-01');
$to_date           = isset($dash['to_date']) ? $dash['to_date'] : date('Y-m-d');
$kpi               = isset($dash['kpi']) ? $dash['kpi'] : array();
$fg_stock_rows     = isset($dash['fg_stock_rows']) ? $dash['fg_stock_rows'] : array();
$product_demand    = isset($dash['product_demand']) ? $dash['product_demand'] : array();
$customer_queue    = isset($dash['customer_queue']) ? $dash['customer_queue'] : array();
$top_customers     = isset($dash['top_customers']) ? $dash['top_customers'] : array();
$recent_dispatches = isset($dash['recent_dispatches']) ? $dash['recent_dispatches'] : array();
?>
<style>
    .dfd-wrap { color: var(--erp-text); }
    .dfd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 16px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    }
    .dfd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .dfd-hero p { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .dfd-filter { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
    .dfd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); color: var(--erp-text-strong);
        border-radius: 8px; padding: 6px 10px; font-size: 12px;
    }
    .dfd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .dfd-btn:hover { border-color: var(--erp-accent-text); color: var(--erp-accent-text) !important; }
    .dfd-btn.primary { background: var(--erp-accent-soft); border-color: rgba(129,140,248,.4); color: var(--erp-accent-text) !important; }

    .dfd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .dfd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .dfd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .dfd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid var(--erp-accent-text);
    }
    .dfd-kpi.green { border-left-color: var(--erp-green); }
    .dfd-kpi.cyan  { border-left-color: var(--erp-cyan); }
    .dfd-kpi.amber { border-left-color: var(--erp-amber); }
    .dfd-kpi.red   { border-left-color: var(--erp-red); }
    .dfd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; color: var(--erp-text-muted); }
    .dfd-kpi .kv { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .dfd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .dfd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px;
    }
    .dfd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .dfd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .dfd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10.5px;
        text-transform: uppercase; letter-spacing: .45px; font-weight: 700;
        padding: 8px 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .dfd-tbl td { padding: 8px 10px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .dfd-tbl tr:hover td { background: var(--erp-row-hover); }

    .dfd-b { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .dfd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .dfd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .dfd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .dfd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .dfd-b.acc  { background: var(--erp-accent-soft);color: var(--erp-accent-text); }
</style>

<div class="main-content dfd-wrap">
    <div class="dfd-hero">
        <div>
            <h4><i class="i-Truck text-success"></i> Dispatch &amp; Finished Goods (FG) Stock Dashboard</h4>
            <p>Wire Rope &amp; Strand dispatches, Ready FG Warehouse Stock vs Pending Customer Orders &amp; FIFO Priority Queue</p>
        </div>
        <div class="dfd-filter">
            <input type="date" id="dfd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:12px;">to</span>
            <input type="date" id="dfd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="dfd-btn primary" onclick="reloadDfdDash()"><i class="i-Filter-2"></i> Apply</button>
            <a class="dfd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>">+ New Dispatch</a>
            <a class="dfd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule'; ?>">+ New Order</a>
            <a class="dfd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Welcome/factory_dashboard'; ?>">Master View</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="dfd-kpis">
        <div class="dfd-kpi green">
            <div class="kl">Dispatched Value</div>
            <div class="kv">₹<?php echo number_format(floatval($kpi['grand_amt']), 0); ?></div>
            <div class="ks"><?php echo intval($kpi['bills_cnt']); ?> Bills &bull; Taxable: ₹<?php echo number_format(floatval($kpi['taxable_amt']), 0); ?></div>
        </div>
        <div class="dfd-kpi cyan">
            <div class="kl">Dispatched Net Wt</div>
            <div class="kv"><?php echo number_format(floatval($kpi['net_kg']), 1); ?> Kg</div>
            <div class="ks">Gross: <?php echo number_format(floatval($kpi['gross_kg']), 1); ?> Kg &bull; <?php echo intval($kpi['reels']); ?> Reels</div>
        </div>
        <div class="dfd-kpi green">
            <div class="kl">Ready FG Stock</div>
            <div class="kv"><?php echo number_format(floatval($kpi['total_fg_kg']), 1); ?> Kg</div>
            <div class="ks"><?php echo count($fg_stock_rows); ?> FG Spec / Grade Lines Ready</div>
        </div>
        <div class="dfd-kpi amber">
            <div class="kl">Pending Order Demand</div>
            <div class="kv"><?php echo number_format(floatval($kpi['total_pending_kg']), 1); ?> Kg</div>
            <div class="ks">Across <?php echo count($product_demand); ?> Active FG Specs</div>
        </div>
        <div class="dfd-kpi red">
            <div class="kl">Net Production Shortage</div>
            <div class="kv"><?php echo number_format(floatval($kpi['total_shortage_kg']), 1); ?> Kg</div>
            <div class="ks">Pending minus FG &amp; Active Plans</div>
        </div>
        <div class="dfd-kpi red">
            <div class="kl">Urgent / Overdue Orders</div>
            <div class="kv"><?php echo intval($kpi['urgent_cnt']); ?></div>
            <div class="ks">Priority items needing action</div>
        </div>
    </div>

    <!-- Row 1: Combined Product & Grade Demand vs Ready FG Stock + Ready FG Warehouse Stock -->
    <div class="row">
        <div class="col-lg-8 mb-3">
            <div class="dfd-card h-100 mb-0">
                <div class="dfd-sec">
                    <span>Product &amp; Grade Demand vs Ready FG Stock vs Active Plans</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/schedule_list'; ?>" style="font-size:11px; color:var(--erp-cyan);">All Orders &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="dfd-tbl">
                        <thead>
                            <tr>
                                <th>Rope / Strand &amp; Grade</th>
                                <th>Customers</th>
                                <th class="text-right">Pending (Kg)</th>
                                <th class="text-right">FG Ready (Kg)</th>
                                <th class="text-right">In Plan (Kg)</th>
                                <th class="text-right">Net Short (Kg)</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($product_demand)) { ?>
                                <tr><td colspan="7" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No open customer order demand right now.</td></tr>
                            <?php } else { foreach ($product_demand as $pd) {
                                $short = floatval(isset($pd['net_shortage_kg']) ? $pd['net_shortage_kg'] : max(0, $pd['total_pending_qty'] - $pd['fg_stock_kg'] - $pd['active_plan_rem_kg']));
                            ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($pd['product_name']); ?></strong>
                                        <?php if (!empty($pd['grade_name'])) echo ' <span class="dfd-b acc">' . htmlspecialchars($pd['grade_name']) . '</span>'; ?>
                                    </td>
                                    <td style="font-size:11px; color:var(--erp-text-muted);">
                                        <?php echo htmlspecialchars(implode(', ', array_slice($pd['customer_names'], 0, 3))); ?>
                                        <?php if (count($pd['customer_names']) > 3) echo ' +' . (count($pd['customer_names']) - 3); ?>
                                    </td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-amber);"><?php echo number_format(floatval($pd['total_pending_qty']), 1); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format(floatval($pd['fg_stock_kg']), 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan);"><?php echo number_format(floatval($pd['active_plan_rem_kg']), 1); ?></td>
                                    <td class="text-right">
                                        <?php if ($short > 0) { ?>
                                            <span class="dfd-b bad"><?php echo number_format($short, 1); ?> Kg</span>
                                        <?php } else { ?>
                                            <span class="dfd-b ok">Covered</span>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center" style="white-space:nowrap;">
                                        <?php if (floatval($pd['fg_stock_kg']) > 0) { ?>
                                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-green);">Dispatch</a>
                                        <?php } ?>
                                        <?php if ($short > 0) { ?>
                                            <?php if (floatval($pd['fg_stock_kg']) > 0) echo ' | '; ?>
                                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-accent-text);">+ Plan</a>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4 mb-3">
            <div class="dfd-card h-100 mb-0">
                <div class="dfd-sec">
                    <span>Ready FG Warehouse Stock</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Store/stocklist'; ?>" style="font-size:11px; color:var(--erp-cyan);">FG Ledger &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:300px; overflow-y:auto;">
                    <table class="dfd-tbl">
                        <thead><tr><th>FG Product &amp; Grade</th><th class="text-right">Reels</th><th class="text-right">Ready Wt</th></tr></thead>
                        <tbody>
                            <?php if (empty($fg_stock_rows)) { ?>
                                <tr><td colspan="3" class="text-center" style="padding:22px; color:var(--erp-text-muted);">No Finished Goods stock in warehouse yet.</td></tr>
                            <?php } else { foreach ($fg_stock_rows as $fg) { ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($fg['product_name']); ?></strong>
                                        <?php if (!empty($fg['grade_name'])) echo ' <span class="dfd-b info">' . htmlspecialchars($fg['grade_name']) . '</span>'; ?>
                                    </td>
                                    <td class="text-right"><?php echo intval($fg['reels']); ?></td>
                                    <td class="text-right" style="font-weight:800; color:var(--erp-green);"><?php echo number_format(floatval($fg['fg_kg']), 1); ?> Kg</td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Urgent / FIFO Customer Dispatch Queue -->
    <div class="dfd-card">
        <div class="dfd-sec">
            <span>Priority / FIFO Customer Dispatch Queue (Top 10 Pending)</span>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>" style="font-size:11px; color:var(--erp-green);">Open Smart Dispatch &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="dfd-tbl">
                <thead>
                    <tr>
                        <th>Priority</th>
                        <th>Customer &amp; PO</th>
                        <th>Rope / Strand &amp; Grade</th>
                        <th>Due Date</th>
                        <th class="text-right">Pending (Kg)</th>
                        <th class="text-right">FG Alloc Ready</th>
                        <th>Flow Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customer_queue)) { ?>
                        <tr><td colspan="7" class="text-center" style="padding:18px; color:var(--erp-text-muted);">All customer orders are fulfilled!</td></tr>
                    <?php } else { foreach ($customer_queue as $cq) {
                        $pr = $cq['priority'] ?: 'Normal';
                        $pc = ($pr === 'Urgent') ? 'bad' : (($pr === 'High') ? 'warn' : 'info');
                        $fs = $cq['flow_status'] ?: 'Unplanned';
                        $fc = ($fs === 'FG Ready') ? 'ok' : (($fs === 'In Production' || $fs === 'Planned') ? 'info' : 'warn');
                    ?>
                        <tr>
                            <td><span class="dfd-b <?php echo $pc; ?>"><?php echo htmlspecialchars($pr); ?></span></td>
                            <td>
                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($cq['customer_name'] ?: '-'); ?></strong>
                                <?php if (!empty($cq['po_no'])) echo '<div style="font-size:10.5px; color:var(--erp-text-muted);">PO: ' . htmlspecialchars($cq['po_no']) . '</div>'; ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($cq['product_name'] ?: '-'); ?></strong>
                                <?php if (!empty($cq['grade_name'])) echo ' <span class="dfd-b acc">' . htmlspecialchars($cq['grade_name']) . '</span>'; ?>
                            </td>
                            <td style="white-space:nowrap; font-size:11px;"><?php echo (!empty($cq['to_date']) && $cq['to_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($cq['to_date']) : '-'; ?></td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-amber);"><?php echo number_format(floatval($cq['pending_qty']), 1); ?> Kg</td>
                            <td class="text-right" style="font-weight:700; color:var(--erp-green);"><?php echo number_format(floatval($cq['fg_alloc_ready_kg']), 1); ?> Kg</td>
                            <td><span class="dfd-b <?php echo $fc; ?>"><?php echo htmlspecialchars($fs); ?></span></td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Row 3: Top Customers + Recent Dispatch Bills -->
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="dfd-card h-100 mb-0">
                <div class="dfd-sec">
                    <span>Top Dispatched Customers (Period)</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/dispatch_list3'; ?>" style="font-size:11px; color:var(--erp-cyan);">Analytics &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="dfd-tbl">
                        <thead><tr><th>Customer</th><th class="text-right">Bills</th><th class="text-right">Net Kg</th><th class="text-right">Value (₹)</th></tr></thead>
                        <tbody>
                            <?php if (empty($top_customers)) { ?>
                                <tr><td colspan="4" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No dispatches in this date range.</td></tr>
                            <?php } else { foreach ($top_customers as $tc) { ?>
                                <tr>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($tc['cname'] ?: '-'); ?></td>
                                    <td class="text-right"><?php echo intval($tc['bills']); ?></td>
                                    <td class="text-right" style="color:var(--erp-cyan); font-weight:700;"><?php echo number_format(floatval($tc['kg']), 1); ?></td>
                                    <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format(floatval($tc['amt']), 0); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-7 mb-3">
            <div class="dfd-card h-100 mb-0">
                <div class="dfd-sec">
                    <span>Recent Dispatch Bills &amp; Challans</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/dispatch_list'; ?>" style="font-size:11px; color:var(--erp-cyan);">All Dispatches &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="dfd-tbl">
                        <thead><tr><th>Bill / Date</th><th>Customer</th><th>Vehicle / Transport</th><th class="text-right">Net Kg</th><th class="text-right">Amount</th><th class="text-center">Print</th></tr></thead>
                        <tbody>
                            <?php if (empty($recent_dispatches)) { ?>
                                <tr><td colspan="6" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No dispatch bills recorded yet.</td></tr>
                            <?php } else { foreach ($recent_dispatches as $rd) { ?>
                                <tr>
                                    <td>
                                        <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($rd['dispatch_no'] ?: ('#' . $rd['dispatch_id'])); ?></strong>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo $this->Base->change_date_dmy($rd['entry_date']); ?></div>
                                    </td>
                                    <td style="font-weight:600; color:var(--erp-text-strong);"><?php echo htmlspecialchars($rd['cname'] ?: '-'); ?></td>
                                    <td style="font-size:11px; color:var(--erp-text-muted);">
                                        <?php echo htmlspecialchars($rd['vehicle_no'] ?: '-'); ?>
                                        <?php if (!empty($rd['transporter_name'])) echo '<div>' . htmlspecialchars($rd['transporter_name']) . '</div>'; ?>
                                    </td>
                                    <td class="text-right" style="font-weight:700;"><?php echo number_format(floatval($rd['net_kg']), 1); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo number_format(floatval($rd['grandtotal2']), 0); ?></td>
                                    <td class="text-center">
                                        <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/print_dispatch/' . intval($rd['dispatch_id']) . '?copy=1'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-cyan);">Print</a>
                                    </td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function reloadDfdDash() {
        var f = $('#dfd_fdate').val();
        var t = $('#dfd_tdate').val();
        if (typeof showPage === 'function') {
            showPage('Welcome/dispatch_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
        } else {
            window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/dispatch_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
        }
    }
</script>
