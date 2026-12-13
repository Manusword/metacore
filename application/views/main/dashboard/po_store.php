<?php
if (isset($dash) && is_array($dash)) {
    $from_date        = isset($dash['from_date']) ? $dash['from_date'] : date('Y-m-01');
    $to_date          = isset($dash['to_date']) ? $dash['to_date'] : date('Y-m-d');
    $po_kpi           = isset($dash['po_kpi']) ? $dash['po_kpi'] : array();
    $buckets          = isset($dash['buckets']) ? $dash['buckets'] : array();
    $total_wip_kg     = isset($dash['total_wip_kg']) ? $dash['total_wip_kg'] : 0;
    $low_stock_alerts = isset($dash['low_stock_alerts']) ? $dash['low_stock_alerts'] : array();
    $pending_pos      = isset($dash['pending_pos']) ? $dash['pending_pos'] : array();
    $recent_invoices  = isset($dash['recent_invoices']) ? $dash['recent_invoices'] : array();
    $recent_issues    = isset($dash['recent_issues']) ? $dash['recent_issues'] : array();
}
$pk = isset($po_kpi) ? $po_kpi : array('pending_approval'=>0,'approved_open'=>0,'month_inv_amt'=>0,'month_inv_cnt'=>0);
$empty_b = array('items'=>array(),'count'=>0,'store_qty'=>0,'wip_qty'=>0,'low_count'=>0,'est_val'=>0);
$rm = isset($buckets['RM']) ? $buckets['RM'] : $empty_b;
$co = isset($buckets['Consumable']) ? $buckets['Consumable'] : $empty_b;
$ot = isset($buckets['Other']) ? $buckets['Other'] : $empty_b;
$f_dmy = $this->Base->change_date_dmy($from_date);
$t_dmy = $this->Base->change_date_dmy($to_date);
?>

<style>
    .psd-wrap { color: var(--erp-text); }
    .psd-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .psd-title { margin: 0; font-size: 20px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .psd-pill { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4); }
    .psd-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .psd-btn {
        display: inline-flex; align-items: center; gap: 5px; padding: 6px 12px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .psd-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .psd-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }

    .psd-kpi-grid { display: grid; grid-template-columns: repeat(6, minmax(145px, 1fr)); gap: 11px; margin-bottom: 14px; }
    @media (max-width: 1200px) { .psd-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 700px) { .psd-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .psd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 11px 13px; box-shadow: var(--erp-shadow);
    }
    .psd-kpi.cyan { border-left-color: #38bdf8; }
    .psd-kpi.green { border-left-color: #4ade80; }
    .psd-kpi.amber { border-left-color: #f59e0b; }
    .psd-kpi.red { border-left-color: #ef4444; }
    .psd-kpi.purple { border-left-color: #c084fc; }
    .psd-kpi-l { font-size: 10px; text-transform: uppercase; font-weight: 700; color: var(--erp-text-muted); }
    .psd-kpi-v { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .psd-kpi-s { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 3px; }

    .psd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 14px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .psd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px;
        color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 10px; border-bottom: 1px solid var(--erp-border);
    }
    .psd-tab {
        padding: 5px 12px; border-radius: 6px; font-size: 11.5px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .psd-tab.active { background: #e37209; border-color: #e37209; color: #ffffff; }

    .psd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .psd-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 8px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .psd-tbl tbody td { padding: 8px 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .psd-tbl tbody tr:hover { background: var(--erp-row-hover); }

    .psd-b { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; }
    .psd-b.ok { background: var(--erp-green-soft); color: var(--erp-green); }
    .psd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .psd-b.bad { background: var(--erp-red-soft); color: var(--erp-red); }
    .psd-b.info { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
</style>

<div class="main-content psd-wrap">
    <div class="psd-head">
        <div>
            <h1 class="psd-title">
                <span>PO, Store &amp; Stock Dashboard</span>
                <span class="psd-pill">RM &bull; CONSUMABLE &bull; OTHER &bull; WIP</span>
            </h1>
            <div class="psd-sub">Live Purchase Order tracking, Store Inventory split (RM, Consumable, Other), Low-Stock alerts, WIP Wire &amp; Store Issues (<?php echo $f_dmy . ' to ' . $t_dmy; ?>)</div>
        </div>
        <div class="d-flex flex-wrap" style="gap:7px;">
            <a class="psd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/list_stock'; ?>">Store Stock</a>
            <a class="psd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request'; ?>">Issue Material</a>
            <a class="psd-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Po/po_product_status'; ?>">PO Pending Status</a>
            <a class="psd-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Po/add'; ?>">+ Create PO</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="psd-kpi-grid">
        <div class="psd-kpi">
            <div class="psd-kpi-l">Open Purchase Orders</div>
            <div class="psd-kpi-v"><?php echo ($pk['pending_approval'] + $pk['approved_open']); ?></div>
            <div class="psd-kpi-s"><?php echo $pk['pending_approval']; ?> Approval &bull; <?php echo $pk['approved_open']; ?> Pending Deliv.</div>
        </div>
        <div class="psd-kpi cyan">
            <div class="psd-kpi-l">RM Wire Store Stock</div>
            <div class="psd-kpi-v" style="color:var(--erp-cyan);"><?php echo number_format($rm['store_qty'], 1); ?> <span style="font-size:11px;">Kg</span></div>
            <div class="psd-kpi-s"><?php echo $rm['count']; ?> graded SS/GI RM items</div>
        </div>
        <div class="psd-kpi amber">
            <div class="psd-kpi-l">WIP Wire (On Floor)</div>
            <div class="psd-kpi-v" style="color:var(--erp-amber);"><?php echo number_format($total_wip_kg, 1); ?> <span style="font-size:11px;">Kg</span></div>
            <div class="psd-kpi-s">Issued to production machines</div>
        </div>
        <div class="psd-kpi purple">
            <div class="psd-kpi-l">Consumable &amp; Other</div>
            <div class="psd-kpi-v"><?php echo ($co['count'] + $ot['count']); ?> <span style="font-size:11px;">SKUs</span></div>
            <div class="psd-kpi-s">Cons: <?php echo number_format($co['store_qty'], 0); ?> &bull; Other: <?php echo number_format($ot['store_qty'], 0); ?></div>
        </div>
        <div class="psd-kpi green">
            <div class="psd-kpi-l">Purchases (Period)</div>
            <div class="psd-kpi-v" style="color:var(--erp-green);">₹<?php echo number_format($pk['month_inv_amt'], 0); ?></div>
            <div class="psd-kpi-s"><?php echo $pk['month_inv_cnt']; ?> purchase invoice(s)</div>
        </div>
        <div class="psd-kpi red">
            <div class="psd-kpi-l">Low-Stock Alerts</div>
            <div class="psd-kpi-v" style="color:<?php echo count($low_stock_alerts) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo count($low_stock_alerts); ?></div>
            <div class="psd-kpi-s">Items at or below reorder</div>
        </div>
    </div>

    <!-- Store Stock Category Tabs: RM / Consumable / Other -->
    <div class="psd-card">
        <div class="psd-sec">
            <span>Store &amp; Stock Inventory by Category</span>
            <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                <button type="button" class="psd-tab active" id="psd_t_RM" onclick="switchPsdBucket('RM');">RM Wire (<?php echo $rm['count']; ?>)</button>
                <button type="button" class="psd-tab" id="psd_t_Consumable" onclick="switchPsdBucket('Consumable');">Consumable (<?php echo $co['count']; ?>)</button>
                <button type="button" class="psd-tab" id="psd_t_Other" onclick="switchPsdBucket('Other');">Other / Spares (<?php echo $ot['count']; ?>)</button>
                <input type="text" class="form-control" style="width:170px; height:30px; font-size:11.5px; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border-strong);" placeholder="Filter items..." oninput="filterPsdStock(this.value);">
            </div>
        </div>

        <?php foreach (array('RM', 'Consumable', 'Other') as $bkey) {
            $bdata = $buckets[$bkey];
        ?>
        <div class="psd-bpane table-responsive" id="psd_p_<?php echo $bkey; ?>" style="max-height:290px; overflow-y:auto; <?php echo ($bkey !== 'RM') ? 'display:none;' : ''; ?>">
            <table class="psd-tbl">
                <thead>
                    <tr>
                        <th>Item Name</th>
                        <th>Size / HSN</th>
                        <th class="text-right">Store Stock</th>
                        <?php if ($bkey === 'RM') { ?><th class="text-right">WIP On Floor</th><?php } ?>
                        <th class="text-right">Reorder Level</th>
                        <th class="text-center">Health</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bdata['items'])) { ?>
                        <tr><td colspan="<?php echo ($bkey === 'RM') ? 7 : 6; ?>" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No active <?php echo $bkey; ?> items in Product Master yet.</td></tr>
                    <?php } else { foreach ($bdata['items'] as $it) {
                        $sq = floatval($it['store_qty']);
                        $re = floatval($it['reorder']);
                        $st_cls = ($sq <= 0) ? 'bad' : (($re > 0 && $sq <= $re) ? 'warn' : 'ok');
                        $st_txt = ($sq <= 0) ? 'Out of Stock' : (($re > 0 && $sq <= $re) ? 'Low Stock' : 'In Stock');
                    ?>
                        <tr class="psd-srow">
                            <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($it['name']); ?></td>
                            <td style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars(($it['size'] ?: '-') . ($it['hsn_code'] ? ' • HSN ' . $it['hsn_code'] : '')); ?></td>
                            <td class="text-right" style="font-weight:800; color:<?php echo ($sq > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;"><?php echo number_format($sq, 2) . ' ' . htmlspecialchars($it['unit_name']); ?></td>
                            <?php if ($bkey === 'RM') { ?>
                            <td class="text-right" style="font-weight:700; color:var(--erp-amber);"><?php echo number_format($it['wip_qty'], 2); ?> Kg</td>
                            <?php } ?>
                            <td class="text-right" style="color:var(--erp-text-muted);"><?php echo $re > 0 ? number_format($re, 1) : '-'; ?></td>
                            <td class="text-center"><span class="psd-b <?php echo $st_cls; ?>"><?php echo $st_txt; ?></span></td>
                            <td class="text-right" style="white-space:nowrap;">
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Po/add'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-accent-text);">+ PO</a>
                                &nbsp;|&nbsp;
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-cyan);">Issue</a>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>

    <!-- Pending POs & Aging -->
    <div class="psd-card">
        <div class="psd-sec">
            <span>Open &amp; Pending Purchase Orders (Aging &amp; Receipt Progress)</span>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Po/po_product_status'; ?>" style="font-size:11px; color:var(--erp-cyan);">Full PO Status Report &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="psd-tbl">
                <thead>
                    <tr>
                        <th>PO No. &amp; Date</th>
                        <th>Supplier</th>
                        <th>Type</th>
                        <th class="text-right">Ordered</th>
                        <th class="text-right">Received</th>
                        <th class="text-right">Pending</th>
                        <th class="text-right">PO Value (₹)</th>
                        <th>Status / Age</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pending_pos)) { ?>
                        <tr><td colspan="9" class="text-center" style="padding:18px; color:var(--erp-text-muted);">No open/pending Purchase Orders right now.</td></tr>
                    <?php } else { foreach ($pending_pos as $p) {
                        $st = intval($p['stage']);
                        $st_lbl = ($st < 4) ? 'Pending Approval' : (($p['rec_qty'] > 0) ? 'Part Received' : 'Awaiting Supply');
                        $st_cls = ($st < 4) ? 'warn' : (($p['age_days'] > 15) ? 'bad' : 'info');
                    ?>
                        <tr>
                            <td>
                                <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($p['po_no']); ?></strong>
                                <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo $this->Base->change_date_dmy($p['po_date']); ?></div>
                            </td>
                            <td>
                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($p['supplier_name']); ?></strong>
                                <?php if (!empty($p['supplier_mob'])) echo '<div style="font-size:10.5px; color:var(--erp-text-muted);">' . htmlspecialchars($p['supplier_mob']) . '</div>'; ?>
                            </td>
                            <td><span class="psd-b info"><?php echo htmlspecialchars($p['po_type'] ?: 'Other'); ?></span></td>
                            <td class="text-right"><?php echo number_format($p['ord_qty'], 2); ?></td>
                            <td class="text-right" style="color:var(--erp-green);"><?php echo number_format($p['rec_qty'], 2); ?></td>
                            <td class="text-right" style="font-weight:800; color:var(--erp-amber);"><?php echo number_format($p['rem_qty'], 2); ?></td>
                            <td class="text-right" style="font-weight:700;">₹<?php echo number_format(floatval($p['grandtotal']), 2); ?></td>
                            <td>
                                <span class="psd-b <?php echo $st_cls; ?>"><?php echo $st_lbl; ?></span>
                                <div style="font-size:10px; color:var(--erp-text-muted);"><?php echo intval($p['age_days']); ?>d old</div>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Po/add_invoice2'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-green);">Receive</a>
                                &nbsp;|&nbsp;
                                <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/print_po/' . intval($p['po_id']); ?>" style="font-size:11px; font-weight:700; color:var(--erp-cyan);">Print</a>
                            </td>
                        </tr>
                    <?php } } ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bottom 2-Column: Recent Purchase Receipts & Recent Store Material Issues -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Recent Purchase Invoices (GRN / Store In)</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Po/invoice_list'; ?>" style="font-size:11px; color:var(--erp-cyan);">All Invoices &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="psd-tbl">
                        <thead><tr><th>Inv No. &amp; Date</th><th>Supplier</th><th class="text-right">Grand Total</th></tr></thead>
                        <tbody>
                            <?php if (empty($recent_invoices)) { ?>
                                <tr><td colspan="3" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No purchase invoices recorded yet.</td></tr>
                            <?php } else { foreach ($recent_invoices as $inv) { ?>
                                <tr>
                                    <td><b><?php echo htmlspecialchars($inv['invoice_no']); ?></b> <span style="font-size:10.5px; color:var(--erp-text-muted);">(<?php echo $this->Base->change_date_dmy($inv['invoice_date']); ?>)</span></td>
                                    <td><?php echo htmlspecialchars($inv['supplier_name']); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo number_format(floatval($inv['grandtotal']), 2); ?></td>
                                </tr>
                            <?php } } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="psd-card h-100 mb-0">
                <div class="psd-sec">
                    <span>Recent Store Material Issues (Store Out)</span>
                    <a href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_list'; ?>" style="font-size:11px; color:var(--erp-cyan);">All Issues &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="psd-tbl">
                        <thead><tr><th>Date</th><th>Item Issued</th><th>To / Dept</th><th class="text-right">Qty</th></tr></thead>
                        <tbody>
                            <?php if (empty($recent_issues)) { ?>
                                <tr><td colspan="4" class="text-center" style="padding:16px; color:var(--erp-text-muted);">No material issues recorded yet.</td></tr>
                            <?php } else { foreach ($recent_issues as $iss) { ?>
                                <tr>
                                    <td style="white-space:nowrap; font-size:11px;"><?php echo $this->Base->change_date_dmy($iss['req_date']); ?></td>
                                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($iss['item_name']); ?></td>
                                    <td style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($iss['issue_to'] ?: '-'); ?></td>
                                    <td class="text-right" style="font-weight:700; color:var(--erp-amber);"><?php echo number_format(floatval($iss['issue_qty']), 2) . ' ' . htmlspecialchars($iss['unit_name']); ?></td>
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
    var psdActiveBucket = 'RM';
    function switchPsdBucket(b) {
        psdActiveBucket = b;
        $('.psd-tab').removeClass('active');
        $('#psd_t_' + b).addClass('active');
        $('.psd-bpane').hide();
        $('#psd_p_' + b).show();
    }
    function filterPsdStock(q) {
        var term = $.trim(q || '').toLowerCase();
        $('#psd_p_' + psdActiveBucket + ' .psd-srow').each(function() {
            $(this).toggle(!term || $(this).text().toLowerCase().indexOf(term) !== -1);
        });
    }
</script>
