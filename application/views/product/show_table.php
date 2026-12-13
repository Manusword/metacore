<style type="text/css">
    .pl-kpi-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .pl-kpi-box {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 6px;
        padding: 10px 16px;
        min-width: 130px;
        flex: 1;
    }
    .pl-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .pl-kpi-val {
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--erp-text-strong);
        margin-top: 2px;
    }
    .product-list-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .product-list-table th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.76rem;
        letter-spacing: 0.4px;
        padding: 10px 10px !important;
        border-color: var(--erp-border-strong) !important;
        white-space: nowrap;
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
    }
    .product-list-table td {
        padding: 9px 10px !important;
        vertical-align: middle !important;
        border-color: var(--erp-border) !important;
        font-size: 0.86rem;
    }
    .category-header-row td {
        background-color: var(--erp-surface-alt) !important;
        color: #e37209 !important;
        font-weight: 700;
        font-size: 0.92rem;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e37209 !important;
        padding: 10px 14px !important;
    }
    .product-row:hover td {
        background-color: var(--erp-row-hover) !important;
    }
    .pl-badge-rm { background-color: #2563eb !important; color: #ffffff !important; }
    .pl-badge-con { background-color: #d97706 !important; color: #ffffff !important; }
    .pl-badge-fg { background-color: #059669 !important; color: #ffffff !important; }
    .pl-badge-other { background-color: #52525b !important; color: #ffffff !important; }
</style>

<?php
    $total_count = is_array($res2) ? count($res2) : 0;
    $active_count = 0;
    $rm_count = 0;
    $con_count = 0;
    $fg_count = 0;
    if (!empty($res2)) {
        foreach ($res2 as $row_stat) {
            if (isset($row_stat['status']) && $row_stat['status'] === 'Active') $active_count++;
            $pt_stat = isset($row_stat['product_type']) ? $row_stat['product_type'] : '';
            if ($pt_stat === 'RM') $rm_count++;
            elseif ($pt_stat === 'Consumable') $con_count++;
            elseif ($pt_stat === 'FG') $fg_count++;
        }
    }
?>

<div class="pl-kpi-strip">
    <div class="pl-kpi-box">
        <div class="pl-kpi-label">Total Products</div>
        <div class="pl-kpi-val"><?php echo $total_count; ?></div>
    </div>
    <div class="pl-kpi-box" style="border-left-color: #22c55e;">
        <div class="pl-kpi-label">Active</div>
        <div class="pl-kpi-val" style="color: var(--erp-green);"><?php echo $active_count; ?></div>
    </div>
    <div class="pl-kpi-box" style="border-left-color: #3b82f6;">
        <div class="pl-kpi-label">Raw Material (RM)</div>
        <div class="pl-kpi-val"><?php echo $rm_count; ?></div>
    </div>
    <div class="pl-kpi-box" style="border-left-color: #f59e0b;">
        <div class="pl-kpi-label">Consumable</div>
        <div class="pl-kpi-val"><?php echo $con_count; ?></div>
    </div>
    <div class="pl-kpi-box" style="border-left-color: #10b981;">
        <div class="pl-kpi-label">Finished Goods (FG)</div>
        <div class="pl-kpi-val"><?php echo $fg_count; ?></div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-sm product-list-table" id="printed_table">
        <thead>
            <tr>
                <th style="width: 42px; text-align: center;">#</th>
                <th style="width: 72px; text-align: center;">Status</th>
                <th>Product Name &amp; Details</th>
                <th style="text-align: center;">Type</th>
                <th style="text-align: center;">Unit</th>
                <th style="text-align: center;">Size</th>
                <th style="text-align: center;">Repeated</th>
                <th style="text-align: center;">HSN</th>
                <th>Brand</th>
                <th style="text-align: center;">GST (C/S/I)</th>
                <th style="text-align: right;">Purchase Rate</th>
                <th style="text-align: right;">Sales Rate</th>
                <th style="text-align: center;">Levels (Min / Re / Max)</th>
                <th style="width: 48px; text-align: center;">ID</th>
                <th style="width: 75px; text-align: center;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($res2)): ?>
            <tr>
                <td colspan="15" class="text-center py-4" style="color: var(--erp-text-muted);">
                    No products found matching your filter criteria.
                </td>
            </tr>
        <?php else: ?>
            <?php
                $i = 1;
                $current_category = null;
                foreach($res2 as $r)
                {
                    $cat_name = !empty($r['cat']) ? $r['cat'] : 'Uncategorized';
                    if ($current_category !== $cat_name) {
                        $current_category = $cat_name;
                        ?>
                        <tr class="category-header-row">
                            <td colspan="15">
                                <?php echo strtoupper(htmlspecialchars($current_category, ENT_QUOTES, 'UTF-8')); ?>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                    <tr class="product-row">
                        <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $i;?>.</td>
                        <td class="text-center">
                            <?php
                            $status = isset($r['status']) ? $r['status'] : '';
                            if ($status == 'Active') {
                                echo '<span class="badge badge-success" style="padding: 4px 8px;">Active</span>';
                            } elseif ($status == 'Deactive') {
                                echo '<span class="badge badge-danger" style="padding: 4px 8px;">Inactive</span>';
                            } elseif ($status == 'Pending') {
                                echo '<span class="badge badge-warning text-dark" style="padding: 4px 8px;">Pending</span>';
                            } else {
                                echo '<span class="badge badge-secondary" style="padding: 4px 8px;">'.htmlspecialchars($status, ENT_QUOTES, 'UTF-8').'</span>';
                            }
                            ?>
                        </td>
                        <td>
                            <div style="color: var(--erp-text-strong); font-weight: 600;"><?php if(isset($r['name'])) echo htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8');?></div>
                            <?php if(!empty($r['details'])): ?>
                                <div style="color: var(--erp-text-muted); font-size: 0.78rem; margin-top: 2px;"><?php echo htmlspecialchars($r['details'], ENT_QUOTES, 'UTF-8');?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php
                            $pt = isset($r['product_type']) ? $r['product_type'] : '';
                            if ($pt === 'RM') {
                                echo '<span class="badge pl-badge-rm" style="padding: 4px 8px;">RM</span>';
                            } elseif ($pt === 'Consumable') {
                                echo '<span class="badge pl-badge-con" style="padding: 4px 8px;">Consumable</span>';
                            } elseif ($pt === 'FG') {
                                echo '<span class="badge pl-badge-fg" style="padding: 4px 8px;">FG</span>';
                            } else {
                                echo '<span class="badge pl-badge-other" style="padding: 4px 8px;">Other</span>';
                            }
                            ?>
                        </td>
                        <td class="text-center"><?php if(!empty($r['unit'])) echo htmlspecialchars($r['unit'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td class="text-center" style="font-weight: 600; color: var(--erp-text-strong);"><?php echo (isset($r['size']) && $r['size'] !== '') ? htmlspecialchars($r['size'], ENT_QUOTES, 'UTF-8') : '-';?></td>
                        <td class="text-center">
                            <?php
                            $rep = isset($r['repeated']) ? $r['repeated'] : '';
                            if ($rep == '1') {
                                echo '<span class="badge" style="background-color: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.35);">Yes</span>';
                            } else {
                                echo '<span class="badge" style="background-color: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.35);">No</span>';
                            }
                            ?>
                        </td>
                        <td class="text-center" style="font-family: monospace; color: var(--erp-text-label);"><?php echo !empty($r['hsn_code']) ? htmlspecialchars($r['hsn_code'], ENT_QUOTES, 'UTF-8') : '-';?></td>
                        <td style="color: var(--erp-text);"><?php echo !empty($r['brand']) ? htmlspecialchars($r['brand'], ENT_QUOTES, 'UTF-8') : '-';?></td>
                        <td class="text-center" style="font-size: 0.78rem; white-space: nowrap;">
                            <?php
                            $cgst = isset($r['cgst']) ? floatval($r['cgst']) : 0;
                            $sgst = isset($r['sgst']) ? floatval($r['sgst']) : 0;
                            $igst = isset($r['igst']) ? floatval($r['igst']) : 0;
                            echo "<span style='color: var(--erp-green);'>C:{$cgst}%</span> / <span style='color: var(--erp-cyan-bright);'>S:{$sgst}%</span><br><span style='color: var(--erp-amber);'>I:{$igst}%</span>";
                            ?>
                        </td>
                        <td class="text-right font-weight-bold" style="color: #e37209; white-space: nowrap;">
                            <?php echo "₹" . number_format(isset($r['purchase_rate']) ? floatval($r['purchase_rate']) : 0, 2); ?>
                        </td>
                        <td class="text-right font-weight-bold" style="color: var(--erp-green); white-space: nowrap;">
                            <?php echo "₹" . number_format(isset($r['sales_rate']) ? floatval($r['sales_rate']) : 0, 2); ?>
                        </td>
                        <td class="text-center" style="font-size: 0.78rem; white-space: nowrap; color: var(--erp-text-label);">
                            <?php
                            $econ = isset($r['economic']) ? floatval($r['economic']) : 0;
                            $reord = isset($r['reorder']) ? floatval($r['reorder']) : 0;
                            $maxl = isset($r['max_level']) ? floatval($r['max_level']) : 0;
                            echo "{$econ} / {$reord} / {$maxl}";
                            if (!empty($r['no_of_days'])) {
                                echo "<br><small style='color: var(--erp-text-muted);'>{$r['no_of_days']} days</small>";
                            }
                            ?>
                        </td>
                        <td class="text-center" style="font-family: monospace; color: var(--erp-text-muted);"><?php if(isset($r['product_id'])) echo $r['product_id'];?></td>
                        <td class="text-center">
                            <a href="<?php echo base_url();?>index.php/Welcome/home?Product/add/<?php if(isset($r['product_id'])) echo $r['product_id']; ?>" target="_blank" class="btn btn-sm btn-warning" style="padding: 3px 10px; border-radius: 4px; color: #111111 !important; font-weight: 600;">
                                <i class="nav-icon i-Pen-2"></i> Edit
                            </a>
                        </td>
                    </tr>
                    <?php
                    $i++;
                }
            ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
