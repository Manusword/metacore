<?php
$history_map = isset($history_map) && is_array($history_map) ? $history_map : array();
$lot_map = isset($lot_map) && is_array($lot_map) ? $lot_map : array();
$rm_qc_map = isset($rm_qc_map) && is_array($rm_qc_map) ? $rm_qc_map : array();

$total_items = is_array($res2) ? count($res2) : 0;
$total_qty_sum = 0.0;
$total_cost_sum = 0.0;
$total_pkg_sum = 0.0;
$total_in_sum = 0.0;
$total_out_sum = 0.0;
$total_pending_po_sum = 0.0;
$out_of_stock_cnt = 0;
$low_stock_cnt = 0;
$healthy_cnt = 0;
$type_counts = array('RM' => 0, 'Consumable' => 0, 'FG' => 0, 'Other' => 0);

if (!empty($res2)) {
    foreach ($res2 as $r) {
        $q = isset($r['total_qty']) ? floatval($r['total_qty']) : 0;
        $c = isset($r['total_cost']) ? floatval($r['total_cost']) : 0;
        $p = isset($r['total_pkg']) ? floatval($r['total_pkg']) : 0;
        $re = isset($r['reorder']) ? floatval($r['reorder']) : 0;
        $in_q = isset($r['total_in_qty']) ? floatval($r['total_in_qty']) : 0;
        $out_q = isset($r['total_out_qty']) ? floatval($r['total_out_qty']) : 0;
        $po_q = isset($r['pending_po_qty']) ? floatval($r['pending_po_qty']) : 0;

        $total_qty_sum += $q;
        $total_cost_sum += $c;
        $total_pkg_sum += $p;
        $total_in_sum += $in_q;
        $total_out_sum += $out_q;
        $total_pending_po_sum += $po_q;

        if ($q <= 0) {
            $out_of_stock_cnt++;
        } elseif ($re > 0 && $q <= $re) {
            $low_stock_cnt++;
        } else {
            $healthy_cnt++;
        }

        $pt = isset($r['product_type']) ? trim($r['product_type']) : 'Other';
        if (isset($type_counts[$pt])) $type_counts[$pt]++;
        else $type_counts['Other']++;
    }
}
?>

<style>
    .st-kpi-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .st-kpi-box {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 6px;
        padding: 10px 14px;
        min-width: 140px;
        flex: 1;
        transition: border-color 0.15s ease, transform 0.15s ease;
    }
    .st-kpi-clickable {
        cursor: pointer;
    }
    .st-kpi-clickable:hover {
        border-color: #e37209;
        transform: translateY(-1px);
    }
    .st-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .st-kpi-val {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--erp-text-strong);
        margin-top: 2px;
    }
    .st-kpi-sub {
        font-size: 0.72rem;
        color: var(--erp-text-muted);
        margin-top: 2px;
    }
    .st-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .st-table > thead > tr > th {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-color: var(--erp-border-strong) !important;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 10px 8px !important;
        white-space: nowrap;
    }
    .st-table > tbody > tr.st-main-row > td {
        border-color: var(--erp-border) !important;
        padding: 9px 8px !important;
        vertical-align: middle !important;
        font-size: 0.84rem;
    }
    .st-table > tbody > tr.st-main-row:hover > td {
        background-color: var(--erp-row-hover) !important;
    }
    .st-cat-row > td {
        background-color: var(--erp-surface-alt) !important;
        color: #e37209 !important;
        font-weight: 700;
        font-size: 0.88rem;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e37209 !important;
        padding: 8px 12px !important;
    }
    .st-detail-row > td {
        background-color: var(--erp-surface-alt) !important;
        padding: 12px 16px !important;
        border-color: var(--erp-border-strong) !important;
    }
    .st-subtable {
        width: 100%;
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .st-subtable th {
        background-color: var(--erp-surface-2) !important;
        color: #e37209 !important;
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.72rem;
        text-transform: uppercase;
    }
    .st-subtable td {
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.8rem;
        color: var(--erp-text) !important;
    }
    .st-table > tfoot > tr > th,
    .st-table > tfoot > tr > td {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-top: 2px solid #e37209 !important;
        border-color: var(--erp-border-strong) !important;
        padding: 10px 8px !important;
        font-weight: 700;
        font-size: 0.88rem;
    }
    .st-pill {
        display: inline-block;
        padding: 3px 7px;
        border-radius: 4px;
        font-size: 0.71rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .st-health-out { background-color: rgba(239,68,68,0.22); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.45); }
    .st-health-low { background-color: rgba(245,158,11,0.22); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.45); }
    .st-health-ok { background-color: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .st-health-over { background-color: rgba(56,189,248,0.2); color: var(--erp-cyan-bright); border: 1px solid rgba(56,189,248,0.4); }
    .st-type-rm { background-color: #2563eb; color: #ffffff; }
    .st-type-con { background-color: #d97706; color: #ffffff; }
    .st-type-fg { background-color: #059669; color: #ffffff; }
    .st-type-other { background-color: #52525b; color: #ffffff; }
    .st-ledger-btn {
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 5px;
        padding: 4px 9px;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .st-ledger-btn:hover, .st-ledger-btn.active {
        background-color: #e37209 !important;
        border-color: #e37209 !important;
        color: #ffffff !important;
    }
    .st-qc-mini {
        display: inline-block; padding: 1px 5px; border-radius: 4px;
        font-size: 0.68rem; font-weight: 800; line-height: 1.3; margin: 1px;
    }
    .st-qc-pass { background: rgba(22,163,74,0.14); color: #15803d; }
    .st-qc-dev  { background: rgba(217,119,6,0.16); color: #b45309; }
    .st-qc-fail { background: rgba(220,38,38,0.14); color: #b91c1c; }
    .st-qc-ret  { background: rgba(15,118,110,0.14); color: #0f766e; border: 1px solid rgba(15,118,110,0.3); }
    .st-qc-hold { background: rgba(227,114,9,0.15); color: #c25e00; }
    html[data-theme="dark"] .st-qc-pass { color: #4ade80; }
    html[data-theme="dark"] .st-qc-dev  { color: #fbbf24; }
    html[data-theme="dark"] .st-qc-fail { color: #f87171; }
    html[data-theme="dark"] .st-qc-ret  { color: #2dd4bf; }
    html[data-theme="dark"] .st-qc-hold { color: #fb923c; }
    .st-task-ret { background-color: rgba(15,118,110,0.18); color: #0f766e; border: 1px solid rgba(15,118,110,0.4); }
    html[data-theme="dark"] .st-task-ret { color: #2dd4bf; }
    .st-act-link {
        display: inline-flex; align-items: center; padding: 4px 9px; border-radius: 5px;
        font-size: 0.74rem; font-weight: 700; text-decoration: none !important;
        background-color: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
    }
    .st-act-link:hover { border-color: #e37209 !important; color: #e37209 !important; }
    .st-task-add { background-color: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .st-task-sub { background-color: rgba(239,68,68,0.2); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
    .st-task-new { background-color: rgba(56,189,248,0.2); color: var(--erp-cyan-bright); border: 1px solid rgba(56,189,248,0.4); }
    .st-task-upd { background-color: rgba(245,158,11,0.2); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }

    /* Highlighted Stock Qty Column (Light & Dark theme) */
    .st-qty-col-th {
        background: rgba(227, 114, 9, 0.14) !important;
        color: #c25e00 !important;
        border-left: 2px solid rgba(227, 114, 9, 0.45) !important;
        border-right: 2px solid rgba(227, 114, 9, 0.45) !important;
    }
    html[data-theme="dark"] .st-qty-col-th {
        background: rgba(227, 114, 9, 0.22) !important;
        color: #fb923c !important;
    }
    .st-qty-col-td {
        background: rgba(227, 114, 9, 0.05) !important;
        border-left: 2px solid rgba(227, 114, 9, 0.35) !important;
        border-right: 2px solid rgba(227, 114, 9, 0.35) !important;
        white-space: nowrap;
    }
    html[data-theme="dark"] .st-qty-col-td {
        background: rgba(227, 114, 9, 0.09) !important;
    }
    .st-qty-badge {
        display: inline-block;
        padding: 4px 10px;
        border-radius: 7px;
        font-size: 0.98rem;
        font-weight: 900;
        font-variant-numeric: tabular-nums;
        letter-spacing: 0.2px;
        min-width: 78px;
        text-align: right;
    }
    .st-qty-ok   { background: rgba(22,163,74,0.14); color: #15803d; border: 1.5px solid rgba(22,163,74,0.45); }
    .st-qty-low  { background: rgba(217,119,6,0.16); color: #b45309; border: 1.5px solid rgba(217,119,6,0.5); }
    .st-qty-out  { background: rgba(220,38,38,0.14); color: #b91c1c; border: 1.5px solid rgba(220,38,38,0.48); }
    .st-qty-over { background: rgba(2,132,199,0.14); color: #0369a1; border: 1.5px solid rgba(2,132,199,0.45); }
    html[data-theme="dark"] .st-qty-ok   { background: rgba(34,197,94,0.18); color: #4ade80; border-color: rgba(74,222,128,0.5); }
    html[data-theme="dark"] .st-qty-low  { background: rgba(245,158,11,0.22); color: #fbbf24; border-color: rgba(251,191,36,0.55); }
    html[data-theme="dark"] .st-qty-out  { background: rgba(239,68,68,0.22); color: #f87171; border-color: rgba(248,113,113,0.55); }
    html[data-theme="dark"] .st-qty-over { background: rgba(56,189,248,0.2); color: #38bdf8; border-color: rgba(56,189,248,0.5); }
</style>

<!-- Executive Store KPI Strip (Click alert cards to quick-filter!) -->
<div class="st-kpi-strip">
    <div class="st-kpi-box st-kpi-clickable" onclick="quickFilterStoreStatus('')" title="Show all items">
        <div class="st-kpi-label">Total SKUs</div>
        <div class="st-kpi-val"><?php echo number_format($total_items); ?></div>
        <div class="st-kpi-sub">RM: <?php echo $type_counts['RM']; ?> | Con: <?php echo $type_counts['Consumable']; ?> | FG: <?php echo $type_counts['FG']; ?></div>
    </div>

    <div class="st-kpi-box st-kpi-clickable" style="border-left-color: #38bdf8;" onclick="quickFilterStoreStatus('in_stock')" title="Filter In Stock items">
        <div class="st-kpi-label">Total Stock Qty</div>
        <div class="st-kpi-val" style="color: var(--erp-cyan-bright);"><?php echo number_format($total_qty_sum, 2); ?></div>
        <div class="st-kpi-sub">Packages: <?php echo number_format($total_pkg_sum); ?></div>
    </div>

    <div class="st-kpi-box" style="border-left-color: #22c55e;">
        <div class="st-kpi-label">Stock Valuation</div>
        <div class="st-kpi-val" style="color: var(--erp-green);">₹<?php echo number_format($total_cost_sum, 2); ?></div>
        <div class="st-kpi-sub">In: <?php echo number_format($total_in_sum, 1); ?> | Out: <?php echo number_format($total_out_sum, 1); ?></div>
    </div>

    <div class="st-kpi-box st-kpi-clickable" style="border-left-color: #ef4444;" onclick="quickFilterStoreStatus('out_of_stock')" title="Click to filter Out of Stock">
        <div class="st-kpi-label">Out of Stock</div>
        <div class="st-kpi-val" style="color: var(--erp-red);"><?php echo $out_of_stock_cnt; ?></div>
        <div class="st-kpi-sub">Qty = 0 items</div>
    </div>

    <div class="st-kpi-box st-kpi-clickable" style="border-left-color: #f59e0b;" onclick="quickFilterStoreStatus('low_stock')" title="Click to filter Low / Re-order Alert">
        <div class="st-kpi-label">Low / Re-order</div>
        <div class="st-kpi-val" style="color: var(--erp-amber);"><?php echo $low_stock_cnt; ?></div>
        <div class="st-kpi-sub">At or below reorder</div>
    </div>

    <div class="st-kpi-box st-kpi-clickable" style="border-left-color: #a855f7;" onclick="quickFilterStoreStatus('pending_po')" title="Click to filter items with Pending POs">
        <div class="st-kpi-label">Incoming (PO)</div>
        <div class="st-kpi-val" style="color: var(--erp-purple);"><?php echo number_format($total_pending_po_sum, 2); ?></div>
        <div class="st-kpi-sub">On-order from suppliers</div>
    </div>
</div>

<?php if (!empty($res2)): ?>
<div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
    <div style="font-size: 0.82rem; color: var(--erp-text-muted);">
        Showing <strong style="color: var(--erp-text-strong);"><?php echo $total_items; ?></strong> store item<?php echo $total_items == 1 ? '' : 's'; ?>
        <span style="margin-left: 8px; color: var(--erp-text-muted);">(Click KPI cards above to quick-filter, or click <strong>Ledger ▾</strong> to view movement history)</span>
    </div>
    <button type="button" id="st_toggle_all_ledgers" class="st-ledger-btn" data-expanded="0">
        Expand All Ledgers
    </button>
</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered table-sm st-table" id="printed_table">
        <thead>
            <tr>
                <th class="text-center" style="width: 42px;">#</th>
                <th class="text-center">Health</th>
                <th>Product Name &amp; Info</th>
                <th class="text-center">Type</th>
                <th style="min-width: 135px;">Levels (Min / Re / Max)</th>
                <th class="text-right st-qty-col-th">Stock Qty</th>
                <th class="text-center">Unit / Pkgs</th>
                <th class="text-right">Avg Rate (₹)</th>
                <th class="text-right">Stock Value (₹)</th>
                <th class="text-center">In / Out</th>
                <th class="text-right">Incoming PO</th>
                <th class="text-center">Last Updated</th>
                <th class="text-center" style="min-width: 145px;">Ledger &amp; Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($res2)): ?>
            <tr>
                <td colspan="13" class="text-center py-4" style="color: var(--erp-text-muted);">
                    No store stock items found matching your filters.
                </td>
            </tr>
        <?php else: ?>
            <?php
            $i = 1;
            $current_cat = null;
            foreach ($res2 as $r)
            {
                $cat_name = !empty($r['cname']) ? $r['cname'] : 'Uncategorized';
                if ($current_cat !== $cat_name) {
                    $current_cat = $cat_name;
                    ?>
                    <tr class="st-cat-row">
                        <td colspan="13"><?php echo strtoupper(htmlspecialchars($current_cat, ENT_QUOTES, 'UTF-8')); ?></td>
                    </tr>
                    <?php
                }

                $pid = (int)$r['product_id'];
                $qty = isset($r['total_qty']) ? floatval($r['total_qty']) : 0;
                $cost = isset($r['total_cost']) ? floatval($r['total_cost']) : 0;
                $pkg = isset($r['total_pkg']) ? floatval($r['total_pkg']) : 0;
                $avg_rate = ($qty > 0) ? ($cost / $qty) : (isset($r['purchase_rate']) ? floatval($r['purchase_rate']) : 0);

                $min_l = isset($r['economic']) ? floatval($r['economic']) : 0;
                $re_l = isset($r['reorder']) ? floatval($r['reorder']) : 0;
                $max_l = isset($r['max_level']) ? floatval($r['max_level']) : 0;

                $in_q = isset($r['total_in_qty']) ? floatval($r['total_in_qty']) : 0;
                $out_q = isset($r['total_out_qty']) ? floatval($r['total_out_qty']) : 0;
                $po_q = isset($r['pending_po_qty']) ? floatval($r['pending_po_qty']) : 0;

                // Stock health & capped progress bar
                if ($qty <= 0) {
                    $health_lbl = 'Out of Stock';
                    $health_cls = 'st-health-out';
                    $qty_badge_cls = 'st-qty-out';
                    $bar_color = '#ef4444';
                    $bar_pct = 0;
                    $qty_color = '#f87171';
                } elseif ($min_l > 0 && $qty <= $min_l) {
                    $health_lbl = 'Critical';
                    $health_cls = 'st-health-out';
                    $qty_badge_cls = 'st-qty-out';
                    $bar_color = '#ef4444';
                    $bar_pct = ($max_l > 0) ? min(100, max(8, round(($qty / $max_l) * 100))) : 20;
                    $qty_color = '#f87171';
                } elseif ($re_l > 0 && $qty <= $re_l) {
                    $health_lbl = 'Re-order';
                    $health_cls = 'st-health-low';
                    $qty_badge_cls = 'st-qty-low';
                    $bar_color = '#f59e0b';
                    $bar_pct = ($max_l > 0) ? min(100, round(($qty / $max_l) * 100)) : 50;
                    $qty_color = '#fbbf24';
                } elseif ($max_l > 0 && $qty > $max_l) {
                    $health_lbl = 'Overstock';
                    $health_cls = 'st-health-over';
                    $qty_badge_cls = 'st-qty-over';
                    $bar_color = '#38bdf8';
                    $bar_pct = 100;
                    $qty_color = '#38bdf8';
                } else {
                    $health_lbl = 'Healthy';
                    $health_cls = 'st-health-ok';
                    $qty_badge_cls = 'st-qty-ok';
                    $bar_color = '#22c55e';
                    $bar_pct = ($max_l > 0) ? min(100, round(($qty / $max_l) * 100)) : 100;
                    $qty_color = '#4ade80';
                }

                $pt = isset($r['product_type']) ? trim($r['product_type']) : '';
                $pt_cls = ($pt === 'RM') ? 'st-type-rm' : (($pt === 'Consumable') ? 'st-type-con' : (($pt === 'FG') ? 'st-type-fg' : 'st-type-other'));

                $hist_rows = isset($history_map[$pid]) ? $history_map[$pid] : array();
                $lot_rows = isset($lot_map[$pid]) ? $lot_map[$pid] : array();
                $qc_info = isset($rm_qc_map[$pid]) ? $rm_qc_map[$pid] : null;
                $has_qc = (!empty($qc_info) && ($qc_info['qc_invoiced'] > 0 || $qc_info['qc_pending'] > 0));
                $last_upd = (!empty($r['last_updated']) && $r['last_updated'] !== '0000-00-00 00:00:00') ? date('d-m-Y', strtotime($r['last_updated'])) : '-';
                ?>
                <tr class="st-main-row">
                    <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $i++; ?>.</td>

                    <td class="text-center">
                        <span class="st-pill <?php echo $health_cls; ?>"><?php echo $health_lbl; ?></span>
                    </td>

                    <td>
                        <div style="color: var(--erp-text-strong); font-weight: 700;">
                            <?php echo htmlspecialchars($r['pname'], ENT_QUOTES, 'UTF-8'); ?>
                            <small style="color: #777777; font-family: monospace; font-weight: 400;">#<?php echo $pid; ?></small>
                        </div>
                        <div style="font-size: 0.76rem; color: var(--erp-text-muted); margin-top: 2px;">
                            <?php
                            $meta_bits = array();
                            if (!empty($r['details'])) $meta_bits[] = htmlspecialchars($r['details'], ENT_QUOTES, 'UTF-8');
                            if (!empty($r['brand'])) $meta_bits[] = 'Brand: '.htmlspecialchars($r['brand'], ENT_QUOTES, 'UTF-8');
                            if (!empty($r['hsn_code'])) $meta_bits[] = 'HSN: '.htmlspecialchars($r['hsn_code'], ENT_QUOTES, 'UTF-8');
                            if (!empty($r['size'])) $meta_bits[] = 'Size: '.htmlspecialchars($r['size'], ENT_QUOTES, 'UTF-8');
                            echo !empty($meta_bits) ? implode(' &bull; ', $meta_bits) : '-';
                            ?>
                        </div>
                    </td>

                    <td class="text-center">
                        <span class="st-pill <?php echo $pt_cls; ?>"><?php echo $pt !== '' ? htmlspecialchars($pt, ENT_QUOTES, 'UTF-8') : 'Other'; ?></span>
                    </td>

                    <td>
                        <div style="font-size: 0.74rem; color: var(--erp-text-label); margin-bottom: 4px; white-space: nowrap;">
                            Min: <strong><?php echo $min_l; ?></strong> | Re: <strong style="color: var(--erp-amber);"><?php echo $re_l; ?></strong> | Max: <strong><?php echo $max_l; ?></strong>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 4px; background-color: var(--erp-surface-3);">
                            <div class="progress-bar" style="width: <?php echo $bar_pct; ?>%; background-color: <?php echo $bar_color; ?>; border-radius: 4px;"></div>
                        </div>
                    </td>

                    <td class="text-right st-qty-col-td">
                        <span class="st-qty-badge <?php echo $qty_badge_cls; ?>"><?php echo number_format($qty, 2); ?></span>
                    </td>

                    <td class="text-center" style="white-space: nowrap;">
                        <div style="color: var(--erp-text-strong);"><?php echo !empty($r['uname']) ? htmlspecialchars($r['uname'], ENT_QUOTES, 'UTF-8') : '-'; ?></div>
                        <?php if ($pkg > 0): ?><small style="color: var(--erp-text-muted);">Pkgs: <?php echo number_format($pkg); ?></small><?php endif; ?>
                    </td>

                    <td class="text-right" style="color: var(--erp-text); white-space: nowrap;">
                        ₹<?php echo number_format($avg_rate, 2); ?>
                    </td>

                    <td class="text-right font-weight-bold" style="color: #e37209; white-space: nowrap;">
                        ₹<?php echo number_format($cost, 2); ?>
                    </td>

                    <td class="text-center" style="font-size: 0.76rem; white-space: nowrap;">
                        <span style="color: var(--erp-green); font-weight: 600;"><?php echo $has_qc ? 'Inv In' : 'In'; ?>: <?php echo number_format($in_q, 1); ?></span><br>
                        <span style="color: var(--erp-amber); font-weight: 600;">Out: <?php echo number_format($out_q, 1); ?></span>
                        <?php if ($has_qc): ?>
                            <div style="margin-top:3px;">
                                <?php if ($qc_info['qc_pass'] > 0): ?><span class="st-qc-mini st-qc-pass">Pass: <?php echo number_format($qc_info['qc_pass'], 0); ?></span><?php endif; ?>
                                <?php if ($qc_info['qc_dev'] > 0): ?><span class="st-qc-mini st-qc-dev">Dev: <?php echo number_format($qc_info['qc_dev'], 0); ?></span><?php endif; ?>
                                <?php if (!empty($qc_info['qc_returned']) && $qc_info['qc_returned'] > 0): ?><span class="st-qc-mini st-qc-ret" title="<?php echo htmlspecialchars($qc_info['return_refs']); ?>">Ret: <?php echo number_format($qc_info['qc_returned'], 0); ?> ✓</span><?php endif; ?>
                                <?php if (!empty($qc_info['qc_pending_return']) && $qc_info['qc_pending_return'] > 0): ?><span class="st-qc-mini st-qc-fail">Fail: <?php echo number_format($qc_info['qc_pending_return'], 0); ?></span><?php endif; ?>
                                <?php if ($qc_info['qc_pending'] > 0): ?><span class="st-qc-mini st-qc-hold">QC Hold: <?php echo number_format($qc_info['qc_pending'], 0); ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td class="text-right" style="white-space: nowrap;">
                        <?php if ($po_q > 0): ?>
                            <span class="st-pill st-health-over">+<?php echo number_format($po_q, 2); ?></span>
                        <?php else: ?>
                            <span style="color: #666666;">0</span>
                        <?php endif; ?>
                    </td>

                    <td class="text-center" style="font-size: 0.78rem; color: var(--erp-text-label); white-space: nowrap;">
                        <?php echo $last_upd; ?>
                    </td>

                    <td class="text-center" style="white-space: nowrap;">
                        <button type="button" class="st-ledger-btn" data-target="#st_detail_row_<?php echo $pid; ?>" onclick="toggleStoreLedgerRow(this)">
                            Ledger (<?php echo count($hist_rows); ?>) <span class="toggle-arrow">▾</span>
                        </button>
                        <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Product/add/<?php echo $pid; ?>" class="btn btn-sm btn-warning" style="padding: 3px 7px; color: #111111 !important; font-weight: 600;" title="Edit Product">
                            <i class="nav-icon i-Pen-2"></i>
                        </a>
                    </td>
                </tr>

                <!-- Expandable Stock Ledger & Lot Breakdown -->
                <tr class="st-detail-row" id="st_detail_row_<?php echo $pid; ?>" style="display: none;">
                    <td colspan="13">
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <div style="font-size: 0.76rem; color: #e37209; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">
                                    Lot / Grade Stock Breakdown
                                </div>
                                <table class="st-subtable">
                                    <thead>
                                        <tr>
                                            <th>Lot No</th>
                                            <th>Grade</th>
                                            <th class="text-right">Qty</th>
                                            <th class="text-right">Value (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($lot_rows)): ?>
                                            <tr><td colspan="4" class="text-center" style="color: var(--erp-text-muted);">No stock rows</td></tr>
                                        <?php else: foreach ($lot_rows as $lr): ?>
                                            <tr>
                                                <td><?php echo !empty($lr['lotno']) ? htmlspecialchars($lr['lotno'], ENT_QUOTES, 'UTF-8') : '<span style="color:#777;">General</span>'; ?></td>
                                                <td><?php echo !empty($lr['grade_name']) ? htmlspecialchars($lr['grade_name'], ENT_QUOTES, 'UTF-8') : (!empty($lr['product_grade_id']) ? htmlspecialchars($lr['product_grade_id'], ENT_QUOTES, 'UTF-8') : '-'); ?></td>
                                                <td class="text-right font-weight-bold" style="color: var(--erp-cyan-bright);"><?php echo number_format(floatval($lr['recive_stock_level']), 2); ?></td>
                                                <td class="text-right">₹<?php echo number_format(floatval($lr['recive_stock_level_cost']), 2); ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                                <?php if ($has_qc): ?>
                                    <div class="mt-2 p-2" style="background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); border-radius: 6px; font-size: 0.76rem;">
                                        <div style="font-weight: 800; color: #e37209; text-transform: uppercase; font-size: 0.7rem; margin-bottom: 4px;">
                                            Incoming RM QC Stock Reconciliation
                                        </div>
                                        <div style="display:flex; flex-wrap:wrap; gap:5px; align-items:center;">
                                            <span><strong>Invoiced:</strong> <?php echo number_format($in_q, 2); ?></span>
                                            <span>=</span>
                                            <span class="st-qc-mini st-qc-pass">Pass: <?php echo number_format($qc_info['qc_pass'], 2); ?></span>
                                            <span class="st-qc-mini st-qc-dev">Dev: <?php echo number_format($qc_info['qc_dev'], 2); ?></span>
                                            <span style="font-weight:700; color:#16a34a;">&rarr; Store: <?php echo number_format($qc_info['qc_posted'], 2); ?></span>
                                        </div>
                                        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-top:4px;">
                                            <?php if (!empty($qc_info['qc_returned']) && $qc_info['qc_returned'] > 0): ?>
                                                <span class="st-qc-mini st-qc-ret">
                                                    Returned to Supplier: <?php echo number_format($qc_info['qc_returned'], 2); ?> Kg ✓
                                                    <?php echo !empty($qc_info['return_refs']) ? (' (' . htmlspecialchars($qc_info['return_refs']) . ')') : ''; ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($qc_info['qc_pending_return']) && $qc_info['qc_pending_return'] > 0): ?>
                                                <span class="st-qc-mini st-qc-fail">QC Fail (Pending Return): <?php echo number_format($qc_info['qc_pending_return'], 2); ?> (NOT in Store)</span>
                                            <?php endif; ?>
                                            <?php if ($qc_info['qc_pending'] > 0): ?>
                                                <span class="st-qc-mini st-qc-hold">Pending Incoming QC: <?php echo number_format($qc_info['qc_pending'], 2); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="mt-2 d-flex flex-wrap" style="gap: 6px;">
                                    <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Store/issue_request" class="st-act-link">Issue Stock</a>
                                    <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Po/add" class="btn btn-sm btn-primary" style="font-size:0.74rem; padding:4px 9px; background-color:#e37209; border-color:#e37209; color:#ffffff !important; font-weight:700;">Create PO</a>
                                    <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Store/list_stock_update" class="st-act-link">Manual Adjust</a>
                                    <?php if ($has_qc): ?>
                                        <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Qc/rm_qc_list" class="st-act-link">RM QC Report</a>
                                        <?php if ($qc_info['qc_fail'] > 0): ?>
                                            <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/home?Qc/rm_reject_list" class="st-act-link" style="color:#dc2626 !important; border-color:rgba(220,38,38,0.4) !important;">Rejected Return</a>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="col-md-8 mb-2">
                                <div style="font-size: 0.76rem; color: #e37209; font-weight: 700; text-transform: uppercase; margin-bottom: 6px;">
                                    Recent Stock Movement History (Last 10)
                                </div>
                                <table class="st-subtable">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th class="text-center">Type</th>
                                            <th>Reference / Remarks</th>
                                            <th class="text-right">Closing Qty</th>
                                            <th class="text-right">Closing Value (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($hist_rows)): ?>
                                            <tr><td colspan="5" class="text-center" style="color: var(--erp-text-muted);">No recent movement history recorded.</td></tr>
                                        <?php else: foreach ($hist_rows as $hr):
                                            $tk = strtoupper(trim($hr['task_status']));
                                            $tk_cls = ($tk === 'ADD') ? 'st-task-add' : (($tk === 'SUB') ? 'st-task-sub' : (($tk === 'RETURN') ? 'st-task-ret' : (($tk === 'NEW') ? 'st-task-new' : 'st-task-upd')));
                                        ?>
                                            <tr>
                                                <td style="white-space:nowrap;"><?php echo (!empty($hr['save_date']) && $hr['save_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($hr['save_date'])) : '-'; ?></td>
                                                <td class="text-center"><span class="st-pill <?php echo $tk_cls; ?>"><?php echo htmlspecialchars($tk, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                                <td><?php echo htmlspecialchars($hr['comment_status'], ENT_QUOTES, 'UTF-8'); ?></td>
                                                <td class="text-right font-weight-bold" style="color: var(--erp-text-strong);"><?php echo number_format(floatval($hr['recive_stock_level']), 2); ?></td>
                                                <td class="text-right" style="color: var(--erp-green);">₹<?php echo number_format(floatval($hr['recive_stock_level_cost']), 2); ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php
            }
            ?>
        <?php endif; ?>
        </tbody>
        <?php if (!empty($res2)): ?>
        <tfoot>
            <tr>
                <th colspan="5" class="text-right">TOTAL (<?php echo $total_items; ?> Items):</th>
                <th class="text-right st-qty-col-th" style="font-size:0.96rem; font-weight:900;"><?php echo number_format($total_qty_sum, 2); ?></th>
                <th class="text-center" style="color: var(--erp-text-muted) !important;"><?php echo number_format($total_pkg_sum); ?> pkgs</th>
                <th></th>
                <th class="text-right" style="color: #e37209 !important;">₹<?php echo number_format($total_cost_sum, 2); ?></th>
                <th class="text-center" style="font-size: 0.78rem;">
                    <span style="color: var(--erp-green);">In: <?php echo number_format($total_in_sum, 1); ?></span> /
                    <span style="color: var(--erp-amber);">Out: <?php echo number_format($total_out_sum, 1); ?></span>
                </th>
                <th class="text-right" style="color: var(--erp-purple) !important;"><?php echo number_format($total_pending_po_sum, 2); ?></th>
                <th colspan="2"></th>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
