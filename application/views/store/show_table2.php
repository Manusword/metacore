<?php
$rows = isset($res2) && is_array($res2) ? $res2 : array();
$grades = isset($grade) && is_array($grade) ? $grade : array();

$sum_rows = count($rows);
$sum_qty  = 0.0;
$sum_cost = 0.0;
$sum_pkg  = 0.0;
foreach ($rows as $_r) {
    if (intval($_r['status'] ?? 0) === 0) {
        $sum_qty  += floatval($_r['recive_stock_level'] ?? 0);
        $sum_cost += floatval($_r['recive_stock_level_cost'] ?? 0);
        $sum_pkg  += floatval($_r['pkg'] ?? 0);
    }
}
?>
<style>
.su-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(140px, 1fr)); gap: 10px; margin-bottom: 12px; }
@media (max-width: 768px) { .su-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
.su-kpi {
    padding: 10px 13px; border-radius: 9px;
    background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0);
    border-left: 4px solid #e37209;
}
html[data-theme="dark"] .su-kpi { background: rgba(15, 23, 42, 0.55); }
.su-kpi .k { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.su-kpi .v { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; font-variant-numeric: tabular-nums; }
.su-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.su-tbl thead th {
    background: var(--erp-surface-2, #f1f5f9) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    padding: 8px 6px !important; font-size: 10.5px; text-transform: uppercase; white-space: nowrap;
}
.su-tbl tbody td {
    border: 1px solid var(--erp-border, #e2e8f0) !important;
    padding: 6px 5px !important; vertical-align: middle !important;
    color: var(--erp-text, #1e293b);
}
.su-tbl tbody tr:hover td { background: var(--erp-row-hover, rgba(227,114,9,0.04)); }
.su-tbl tbody tr.su-row-saved td { background: rgba(22, 163, 74, 0.16) !important; transition: background 0.3s ease; }
.su-inp-sm { height: 30px !important; font-size: 12px !important; padding: 3px 6px !important; }
.su-save-row-btn {
    padding: 4px 10px; border-radius: 6px; border: none; font-size: 11.5px; font-weight: 800;
    background: #16a34a; color: #fff; cursor: pointer; white-space: nowrap;
}
.su-save-row-btn:hover { background: #15803d; }
.su-save-row-btn.su-saved-btn { background: #0284c7; }
.su-pt-pill {
    display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 10px; font-weight: 800;
    background: rgba(37, 99, 235, 0.14); color: #2563eb;
}
html[data-theme="dark"] .su-pt-pill { color: #60a5fa; }
</style>

<div class="su-kpi-grid">
    <div class="su-kpi" style="border-left-color:#6366f1;">
        <div class="k">Stock Rows Shown</div>
        <div class="v"><?php echo number_format($sum_rows); ?></div>
    </div>
    <div class="su-kpi" style="border-left-color:#0284c7;">
        <div class="k">Active Stock Qty</div>
        <div class="v" style="color:#0284c7;"><?php echo number_format($sum_qty, 2); ?></div>
    </div>
    <div class="su-kpi" style="border-left-color:#e37209;">
        <div class="k">Total Stock Value (₹)</div>
        <div class="v" style="color:#e37209;">₹<?php echo function_exists('ind_num') ? ind_num($sum_cost, 2) : number_format($sum_cost, 2); ?></div>
    </div>
    <div class="su-kpi" style="border-left-color:#16a34a;">
        <div class="k">Total Packages / Coils</div>
        <div class="v" style="color:#16a34a;"><?php echo number_format($sum_pkg, 0); ?></div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-sm su-tbl" id="printed_table">
        <thead>
            <tr>
                <th style="width:34px;">#</th>
                <th>Product &amp; Category</th>
                <th style="min-width:110px;">Lot / Heat No.</th>
                <th style="min-width:96px;">Grade</th>
                <th style="min-width:95px;">Stock Qty</th>
                <th style="min-width:105px;">Total Value (₹)</th>
                <th style="min-width:74px;">Pkgs</th>
                <th style="width:52px;">Unit</th>
                <th style="min-width:86px;">Status</th>
                <th style="min-width:125px;">Adjust Note</th>
                <th style="width:78px;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="11" class="text-center py-4" style="color:var(--erp-text-muted,#64748b);">No stock rows found for selected filters.</td>
                </tr>
            <?php else: $i = 1; foreach ($rows as $r): ?>
                <tr id="fullrowid_<?php echo $i; ?>">
                    <td class="text-center" style="font-weight:700;color:var(--erp-text-muted);">
                        <?php echo $i; ?>
                        <input type="hidden" id="stockid_<?php echo $i; ?>" value="<?php echo intval($r['product_stock_id'] ?? 0); ?>">
                        <input type="hidden" class="productid" id="productid_<?php echo $i; ?>" value="<?php echo intval($r['product_id'] ?? 0); ?>">
                    </td>
                    <td>
                        <div style="font-weight:800;color:var(--erp-text-strong);">
                            <?php echo htmlspecialchars($r['pname'] ?? ''); ?>
                            <?php if (!empty($r['product_type'])): ?>
                                <span class="su-pt-pill"><?php echo htmlspecialchars($r['product_type']); ?></span>
                            <?php endif; ?>
                        </div>
                        <div style="font-size:10.5px;color:var(--erp-text-muted);">
                            <?php echo htmlspecialchars($r['cname'] ?? 'Uncategorized'); ?>
                            <?php if (!empty($r['size'])): ?> &bull; Size: <?php echo htmlspecialchars($r['size']); ?><?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <input type="text" class="form-control su-inp-sm" id="lotno_<?php echo $i; ?>" value="<?php echo htmlspecialchars($r['lotno'] ?? ''); ?>" placeholder="Lot / Heat">
                    </td>
                    <td>
                        <select class="form-control su-inp-sm" id="totalgrade_<?php echo $i; ?>">
                            <option value="">None</option>
                            <?php foreach ($grades as $d): ?>
                                <option value="<?php echo intval($d['id']); ?>" <?php if (isset($r['product_grade_id']) && intval($r['product_grade_id']) === intval($d['id'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($d['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control su-inp-sm totalqty" id="totalqty_<?php echo $i; ?>" style="font-weight:800;text-align:right;" value="<?php echo floatval($r['recive_stock_level'] ?? 0); ?>">
                    </td>
                    <td>
                        <input type="number" step="0.01" class="form-control su-inp-sm totalcost" id="totalcost_<?php echo $i; ?>" style="font-weight:700;text-align:right;" value="<?php echo floatval($r['recive_stock_level_cost'] ?? 0); ?>">
                    </td>
                    <td>
                        <input type="number" step="1" class="form-control su-inp-sm totalpkg" id="totalpkg_<?php echo $i; ?>" style="text-align:center;" value="<?php echo floatval($r['pkg'] ?? 0); ?>">
                    </td>
                    <td class="text-center" style="font-weight:700;"><?php echo htmlspecialchars($r['uname'] ?? '-'); ?></td>
                    <td>
                        <select class="form-control su-inp-sm" id="status_<?php echo $i; ?>">
                            <option value="0" <?php if (intval($r['status'] ?? 0) === 0) echo 'selected'; ?>>Active</option>
                            <option value="1" <?php if (intval($r['status'] ?? 0) === 1) echo 'selected'; ?>>Deleted</option>
                        </select>
                    </td>
                    <td>
                        <input type="text" class="form-control su-inp-sm" id="remark_<?php echo $i; ?>" placeholder="Reason (optional)">
                    </td>
                    <td class="text-center">
                        <button type="button" class="su-save-row-btn" id="storeupdaterow_<?php echo $i; ?>" onclick="suSaveStockRow(<?php echo $i; ?>)">Update</button>
                    </td>
                </tr>
            <?php $i++; endforeach; endif; ?>
        </tbody>
    </table>
</div>
