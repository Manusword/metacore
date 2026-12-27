<style type="text/css">
    .po-print-container,
    .po-print-container *,
    .po-print-container table,
    .po-print-container th,
    .po-print-container td,
    .po-print-container span,
    .po-print-container div,
    .po-print-container tr,
    .po-print-container p,
    .po-print-container h1,
    .po-print-container h2,
    .po-print-container h3,
    .po-print-container h4,
    .po-print-container h5,
    .po-print-container h6,
    .po-print-container strong {
        color: #000000 !important;
        background-color: #ffffff !important;
        border-color: #cbd5e1 !important;
    }
    .po-print-wrapper {
        background-color: #ffffff !important;
        border-radius: 8px;
        padding: 18px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
        margin-bottom: 20px;
        overflow-x: auto;
    }
    .po-dark-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 18px;
        margin-bottom: 20px;
        color: var(--erp-text);
    }
    .po-dark-card-title {
        color: #e37209;
        font-size: 0.95rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--erp-border-strong);
        padding-bottom: 8px;
        margin-bottom: 14px;
    }
    .po-meta-list {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .po-meta-list li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 7px 0;
        border-bottom: 1px solid var(--erp-border);
        font-size: 0.88rem;
    }
    .po-meta-list li:last-child {
        border-bottom: none;
    }
    .po-meta-label {
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .po-meta-val {
        color: var(--erp-text-strong);
        font-weight: 600;
        text-align: right;
    }
    .po-action-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse !important;
        width: 100% !important;
        margin-bottom: 0;
    }
    .po-action-table th {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-color: var(--erp-border-strong) !important;
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 10px 10px !important;
        white-space: nowrap;
    }
    .po-action-table td {
        border-color: var(--erp-border) !important;
        padding: 10px !important;
        vertical-align: top !important;
        font-size: 0.86rem;
    }
    .po-action-table tbody > tr:hover > td {
        background-color: var(--erp-row-hover) !important;
    }
    .po-mini-stock-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
        background-color: var(--erp-surface-alt);
        border: 1px solid var(--erp-border-strong);
        font-size: 0.74rem;
    }
    .po-mini-stock-table th {
        background-color: var(--erp-surface-2) !important;
        color: #e37209 !important;
        padding: 4px 6px !important;
        text-align: center;
        border: 1px solid var(--erp-border-strong) !important;
        font-size: 0.7rem !important;
    }
    .po-mini-stock-table td {
        background-color: var(--erp-surface) !important;
        color: var(--erp-text-strong) !important;
        padding: 4px 6px !important;
        text-align: center;
        border: 1px solid var(--erp-border-strong) !important;
        font-weight: 600;
    }
    .po-rate-highlight {
        color: #f59e0b;
        font-weight: 700;
        font-size: 0.96rem;
    }
    .po-qty-highlight {
        color: var(--erp-cyan-bright);
        font-weight: 700;
        font-size: 0.96rem;
    }
    .po-rate-box {
        background-color: var(--erp-surface-alt);
        border: 1px solid var(--erp-border);
        border-radius: 5px;
        padding: 7px 10px;
        margin-top: 6px;
        font-size: 0.78rem;
        color: var(--erp-text-label);
    }
    .po-diff-profit {
        display: inline-block;
        margin-top: 5px;
        padding: 3px 8px;
        border-radius: 4px;
        background-color: rgba(34, 197, 94, 0.16);
        border: 1px solid rgba(34, 197, 94, 0.35);
        color: var(--erp-green);
        font-weight: 600;
        font-size: 0.78rem;
    }
    .po-diff-loss {
        display: inline-block;
        margin-top: 5px;
        padding: 3px 8px;
        border-radius: 4px;
        background-color: rgba(239, 68, 68, 0.16);
        border: 1px solid rgba(239, 68, 68, 0.35);
        color: var(--erp-red);
        font-weight: 600;
        font-size: 0.78rem;
    }
    .po-first-time-badge {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        background-color: rgba(56, 189, 248, 0.14);
        border: 1px solid rgba(56, 189, 248, 0.35);
        color: var(--erp-cyan-bright);
        font-weight: 600;
        font-size: 0.76rem;
    }
</style>

<?php
    $po_row = isset($po[0]) ? $po[0] : array();
    $supplier_id = isset($po_row['supplier_id']) ? $po_row['supplier_id'] : 0;
    $stage_val = isset($po_row['stage']) ? (int)$po_row['stage'] : 0;
    $stage_labels = array(
        1 => array('Pending Dept. Approval', 'badge-warning text-dark'),
        2 => array('Pending GM Approval (Final)', 'badge-info'),
        3 => array('Rejected', 'badge-danger'),
        4 => array('Approved (Ready to Send)', 'badge-success'),
        5 => array('Sent to Supplier', 'badge-primary'),
        11 => array('Pending Approval (Legacy Stage 11)', 'badge-info'),
    );
    $stage_text = isset($stage_labels[$stage_val]) ? $stage_labels[$stage_val][0] : 'Stage ' . $stage_val;
    $stage_badge = isset($stage_labels[$stage_val]) ? $stage_labels[$stage_val][1] : 'badge-secondary';
?>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 10px;">
        <div>
            <h1 style="margin: 0; font-size: 1.45rem; color: var(--erp-text-strong);">
                PO Action &mdash; <span style="color: #e37209;">#<?php echo isset($po_row['po_no']) ? htmlspecialchars($po_row['po_no'], ENT_QUOTES, 'UTF-8') : ''; ?></span>
            </h1>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <span class="badge <?php echo $stage_badge; ?>" style="padding: 6px 12px; font-size: 0.82rem;"><?php echo $stage_text; ?></span>
            <?php if (isset($po_row['po_id'])): ?>
                <a target="_blank" href="<?php echo base_url().'index.php/Welcome/home?Po/add/'.$po_row['po_id']; ?>" class="btn btn-sm btn-warning" style="color: #111111 !important; font-weight: 600;">
                    <i class="nav-icon i-Pen-2"></i> Edit PO
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Left Column: PO Print Preview + Approval Action -->
        <div class="col-md-8">
            <div class="po-print-wrapper">
                <div class="po-print-container">
                    <?php echo $this->Pomodel->print_po($po_row['po_id']); ?>
                </div>
            </div>

            <!-- Action Box -->
            <div class="po-dark-card">
                <div class="po-dark-card-title">Take Action</div>
                <input type="hidden" id="url" value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                <input type="hidden" name="po_id" id="po_id" value="<?php if(isset($po_row['po_id'])) echo $po_row['po_id']; ?>">
                <input type="hidden" name="current_status" id="current_status" value="<?php if(isset($po_row['stage'])) echo $po_row['stage']; ?>">

                <div id="take_action">
                    <?php if (in_array($stage_val, array(1, 2, 11, 4), true)): ?>
                    <div class="form-group">
                        <label for="comment" style="color: var(--erp-text-label); font-weight: 600;">Remarks / Comment</label>
                        <textarea class="form-control" name="comment" id="comment" rows="3" placeholder="Enter approval or rejection comment (optional)..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="d-inline-flex align-items-center" style="cursor: pointer; color: var(--erp-text-strong); font-weight: 600; gap: 8px;">
                            <input type="checkbox" id="chk" name="checkbox[]" style="width: 18px; height: 18px; accent-color: #e37209; cursor: pointer;">
                            <span>Confirm before submitting action</span>
                        </label>
                    </div>

                    <?php if ($stage_val != 4): ?>
                        <div class="form-row">
                            <div class="col-md-6 mb-2">
                                <button type="button" id="po_accept" name="accept" class="btn btn-success btn-block font-weight-bold py-2">
                                    <i class="fa fa-check mr-1"></i> Approve PO
                                </button>
                            </div>
                            <div class="col-md-6 mb-2">
                                <button type="button" id="po_reject" name="reject" class="btn btn-danger btn-block font-weight-bold py-2">
                                    <i class="fa fa-close mr-1"></i> Reject PO
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <button type="button" id="po_accept" name="accept" class="btn btn-success btn-block font-weight-bold py-2">
                            <i class="fa fa-check mr-1"></i> Send PO to Supplier
                        </button>
                    <?php endif; ?>
                    <?php elseif ($stage_val == 3): ?>
                        <div class="alert alert-danger mb-0" style="font-weight: 600;">
                            ❌ This PO has already been <strong>Rejected</strong><?php if (!empty($po_row['comment'])) echo ' — ' . htmlspecialchars($po_row['comment'], ENT_QUOTES, 'UTF-8'); ?>.
                        </div>
                    <?php elseif ($stage_val >= 5): ?>
                        <div class="alert alert-info mb-0 d-flex justify-content-between align-items-center flex-wrap" style="font-weight: 600; gap: 8px;">
                            <span>📨 This PO has already been <strong>Sent to Supplier</strong>.</span>
                            <a target="_blank" href="<?php echo base_url('index.php/Welcome/print_po/' . $po_row['po_id']); ?>" class="btn btn-sm btn-primary font-weight-bold">🖨 Print PO</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right Column: Supplier Status, PO Details & PCC Image -->
        <div class="col-md-4">
            <div class="po-dark-card">
                <div class="po-dark-card-title">PO &amp; Supplier Details</div>
                <ul class="po-meta-list">
                    <li>
                        <span class="po-meta-label">Supplier Approved</span>
                        <span class="po-meta-val">
                            <?php
                                $approved_id = $this->Suppliermodel->is_supplier_approved($supplier_id);
                                if ($approved_id != "FALSE") {
                                    echo '<span class="badge badge-success" style="padding: 4px 9px;">Approved (ID: '.htmlspecialchars($approved_id, ENT_QUOTES, 'UTF-8').')</span>';
                                } else {
                                    echo '<span class="badge badge-danger" style="padding: 4px 9px;">Not Approved</span>';
                                }
                            ?>
                        </span>
                    </li>
                    <?php if (!empty($po_row['po_type'])): ?>
                    <li>
                        <span class="po-meta-label">PO Type</span>
                        <span class="po-meta-val"><span class="badge badge-warning text-dark"><?php echo htmlspecialchars($po_row['po_type'], ENT_QUOTES, 'UTF-8'); ?></span></span>
                    </li>
                    <?php endif; ?>
                    <li>
                        <span class="po-meta-label">PO Date</span>
                        <span class="po-meta-val"><?php echo !empty($po_row['po_date']) ? $this->Base->change_date_dmy($po_row['po_date']) : '-'; ?></span>
                    </li>
                    <li>
                        <span class="po-meta-label">PO Validity</span>
                        <span class="po-meta-val"><?php echo (!empty($po_row['po_validity']) && $po_row['po_validity'] !== '0000-00-00') ? $this->Base->change_date_dmy($po_row['po_validity']) : '-'; ?></span>
                    </li>
                    <?php if (!empty($po_row['expected_delivery_date']) && $po_row['expected_delivery_date'] !== '0000-00-00'): ?>
                    <li>
                        <span class="po-meta-label">Expected Delivery</span>
                        <span class="po-meta-val" style="color: var(--erp-cyan-bright);"><?php echo $this->Base->change_date_dmy($po_row['expected_delivery_date']); ?></span>
                    </li>
                    <?php endif; ?>
                    <li>
                        <span class="po-meta-label">Order By</span>
                        <span class="po-meta-val"><?php echo !empty($po_row['order_by']) ? htmlspecialchars($po_row['order_by'], ENT_QUOTES, 'UTF-8') : '-'; ?></span>
                    </li>
                    <li>
                        <span class="po-meta-label">Department</span>
                        <span class="po-meta-val"><?php echo !empty($po_row['department']) ? htmlspecialchars($po_row['department'], ENT_QUOTES, 'UTF-8') : '-'; ?></span>
                    </li>
                    <li>
                        <span class="po-meta-label">M/C No.</span>
                        <span class="po-meta-val"><?php echo !empty($po_row['mc_no']) ? htmlspecialchars($po_row['mc_no'], ENT_QUOTES, 'UTF-8') : '-'; ?></span>
                    </li>
                    <?php if (!empty($po_row['mtc_required'])): ?>
                    <li>
                        <span class="po-meta-label">MTC Required</span>
                        <span class="po-meta-val"><?php echo htmlspecialchars($po_row['mtc_required'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </li>
                    <?php endif; ?>
                    <li>
                        <span class="po-meta-label">Grand Total</span>
                        <span class="po-meta-val" style="color: var(--erp-green); font-size: 1rem;">₹<?php echo number_format(isset($po_row['grandtotal']) ? floatval($po_row['grandtotal']) : 0, 2); ?></span>
                    </li>
                </ul>
            </div>

            <div class="po-dark-card">
                <div class="po-dark-card-title">PCC Image</div>
                <?php if (isset($po_row['pcc_img_status']) && $po_row['pcc_img_status'] == 1 && !empty($po_row['pcc_img'])): ?>
                    <div class="mb-3 text-center">
                        <a href="<?php echo base_url().$po_row['pcc_img']; ?>" target="_blank">
                            <img src="<?php echo base_url().$po_row['pcc_img']; ?>" style="max-height: 320px; width: 100%; object-fit: contain; border-radius: 6px; border: 1px solid var(--erp-border-strong); background-color: var(--erp-surface-alt);">
                        </a>
                    </div>
                <?php else: ?>
                    <p style="color: var(--erp-text-muted); font-size: 0.85rem; margin-bottom: 12px;">No PCC image uploaded yet.</p>
                <?php endif; ?>

                <?php if ($stage_val < 2): ?>
                    <form action="<?php echo base_url();?>index.php/Ajex/pcc_upload" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="po_id" value="<?php if(isset($po_row['po_id'])) echo $po_row['po_id']; ?>">
                        <div class="form-group">
                            <input type="file" name="img" class="form-control">
                        </div>
                        <button type="submit" name="upload" class="btn btn-primary btn-block" style="background-color: #e37209; border-color: #e37209;">
                            <i class="fa fa-file mr-1"></i> Upload PCC Image
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bottom Full-Width: Product Details & Rate Comparison -->
        <div class="col-md-12">
            <div class="po-dark-card">
                <div class="po-dark-card-title">Product Details &amp; Rate Comparison</div>
                <div class="table-responsive">
                    <table class="table table-bordered po-action-table">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 45px;">#</th>
                                <th>Product</th>
                                <th style="min-width: 170px;">Order Qty &amp; Stock</th>
                                <th class="text-center">UOM</th>
                                <th class="text-right">Rate (₹)</th>
                                <th class="text-center">Disc %</th>
                                <th style="min-width: 260px;">Rate After Discount &amp; History</th>
                                <th class="text-right">Amount (₹)</th>
                                <th class="text-center">
                                    <?php echo !empty($po_row['gst_type']) ? htmlspecialchars($po_row['gst_type'], ENT_QUOTES, 'UTF-8') : 'GST %'; ?>
                                </th>
                                <th class="text-right">GST Amt. (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $i = 1;
                            foreach ($po2 as $in)
                            {
                                $id = $in['product_id'];
                                $out = $this->Productmodel->get_product_data_with_id($id);
                                $pro_name = !empty($out[0]['name']) ? $out[0]['name'] : 'Product #'.$id;
                                $min = isset($out[0]['reorder']) ? $out[0]['reorder'] : 0;
                                $max = isset($out[0]['max_level']) ? $out[0]['max_level'] : 0;
                                $product_details = isset($out[0]['details']) ? $out[0]['details'] : '';

                                $stock_qty = $this->Storemodel->get_stock_product_id($id);
                                $curr_stock = (!empty($stock_qty) && isset($stock_qty[0]['total_qty'])) ? floatval($stock_qty[0]['total_qty']) : 0;

                                $invoice_price = $this->Invoicemodel->get_product_last_invoice_entry_rate($id, $supplier_id, 'same_supplier');
                                $invoice_price2 = $this->Invoicemodel->get_product_last_invoice_entry_rate($id, $supplier_id, 'diff_supplier');
                                $unit_name = $this->Base->get_unit_name_from_id($in['unitname_id']);

                                $qunt = $in['qunt'];
                                $rate = $in['rate'];
                                $dic = $in['disc'];
                                $net = $in['net'];
                                $amt = $in['amount'];
                                $goodsdetails = $in['goodsdetails'];
                                $stock_color = ($curr_stock <= floatval($min)) ? '#f87171' : '#4ade80';
                                ?>
                                <tr>
                                    <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $i; ?>.</td>
                                    <td title="Product ID: <?php echo $id; ?>">
                                        <div style="color: var(--erp-text-strong); font-weight: 700;"><?php echo htmlspecialchars($pro_name, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if (strlen($product_details) > 0): ?>
                                            <div style="color: var(--erp-text-muted); font-size: 0.78rem; margin-top: 2px;"><?php echo htmlspecialchars($product_details, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                        <?php if (strlen($goodsdetails) > 0): ?>
                                            <div style="color: #e37209; font-size: 0.78rem; margin-top: 2px;">Note: <?php echo htmlspecialchars($goodsdetails, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="po-qty-highlight"><?php if (isset($qunt)) echo $qunt; ?></span>
                                        <table class="po-mini-stock-table">
                                            <thead>
                                                <tr>
                                                    <th>Re-order</th>
                                                    <th>Max</th>
                                                    <th>In Stock</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><?php echo $min; ?></td>
                                                    <td><?php echo $max; ?></td>
                                                    <td style="color: <?php echo $stock_color; ?> !important;"><?php echo $curr_stock; ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </td>
                                    <td class="text-center"><?php if (isset($unit_name)) echo htmlspecialchars($unit_name, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-right" style="white-space: nowrap;" title="<?php if (!empty($invoice_price[0]['details_id'])) echo 'Ref Detail ID: '.$invoice_price[0]['details_id']; ?>">
                                        <?php echo !empty($rate) ? '₹'.number_format(floatval($rate), 2) : '-'; ?>
                                    </td>
                                    <td class="text-center"><?php echo !empty($dic) ? $dic.'%' : '0%'; ?></td>
                                    <td>
                                        <div class="po-rate-highlight">₹<?php echo !empty($net) ? number_format(floatval($net), 2) : '0.00'; ?></div>

                                        <div class="po-rate-box">
                                            <?php if (!empty($invoice_price[0]['price'])): ?>
                                                <div>
                                                    <strong style="color: var(--erp-text-muted);">Same Supplier Last Rate:</strong>
                                                    <span style="color: var(--erp-text-strong); font-weight: 700;">₹<?php echo number_format(floatval($invoice_price[0]['price']), 2); ?></span>
                                                    <?php if (!empty($invoice_price[0]['invoice_date'])): ?>
                                                        <small style="color: var(--erp-text-muted);">(<?php echo $this->Base->change_date_dmy($invoice_price[0]['invoice_date']); ?>)</small>
                                                    <?php endif; ?>
                                                </div>
                                                <?php
                                                if ($invoice_price[0]['price'] != $net) {
                                                    if ($invoice_price[0]['price'] > $net) {
                                                        $total_diff = round($invoice_price[0]['price'] - $net, 2);
                                                        $total_diff2 = round($total_diff * $qunt, 2);
                                                        echo "<div class='po-diff-profit'>Saving: ₹{$total_diff}/{$unit_name} (Total ₹{$total_diff2})</div>";
                                                    } else {
                                                        $total_diff = round($net - $invoice_price[0]['price'], 2);
                                                        $total_diff2 = round($total_diff * $qunt, 2);
                                                        echo "<div class='po-diff-loss'>Higher by: ₹{$total_diff}/{$unit_name} (Total ₹{$total_diff2})</div>";
                                                    }
                                                }
                                                ?>
                                            <?php else: ?>
                                                <span class="po-first-time-badge">1st Time Purchasing</span>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($invoice_price2[0]['price'])): ?>
                                            <div class="po-rate-box">
                                                <div>
                                                    <strong style="color: var(--erp-text-muted);">Other Supplier (<?php echo htmlspecialchars($invoice_price2[0]['sname'], ENT_QUOTES, 'UTF-8'); ?>):</strong>
                                                    <span style="color: var(--erp-text-strong); font-weight: 700;">₹<?php echo number_format(floatval($invoice_price2[0]['price']), 2); ?></span>
                                                    <?php if (!empty($invoice_price2[0]['invoice_date'])): ?>
                                                        <small style="color: var(--erp-text-muted);">(<?php echo $this->Base->change_date_dmy($invoice_price2[0]['invoice_date']); ?>)</small>
                                                    <?php endif; ?>
                                                </div>
                                                <?php
                                                if ($invoice_price2[0]['price'] != $net) {
                                                    if ($invoice_price2[0]['price'] > $net) {
                                                        $total_diff = round($invoice_price2[0]['price'] - $net, 2);
                                                        $total_diff2 = round($total_diff * $qunt, 2);
                                                        echo "<div class='po-diff-profit'>Saving: ₹{$total_diff}/{$unit_name} (Total ₹{$total_diff2})</div>";
                                                    } else {
                                                        $total_diff = round($net - $invoice_price2[0]['price'], 2);
                                                        $total_diff2 = round($total_diff * $qunt, 2);
                                                        echo "<div class='po-diff-loss'>Higher by: ₹{$total_diff}/{$unit_name} (Total ₹{$total_diff2})</div>";
                                                    }
                                                }
                                                ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-weight-bold" style="color: #e37209; white-space: nowrap;">
                                        ₹<?php echo number_format(isset($amt) ? floatval($amt) : 0, 2); ?>
                                    </td>
                                    <td class="text-center" style="white-space: nowrap;">
                                        <?php
                                        if ($in['itemigst'] > 0) {
                                            echo '<span style="color: var(--erp-amber);">IGST '.$in['itemigst'].'%</span>';
                                        } else {
                                            echo '<span style="color: var(--erp-cyan-bright);">S: '.$in['itemsgst'].'%</span><br><span style="color: var(--erp-green);">C: '.$in['itemcgst'].'%</span>';
                                        }
                                        ?>
                                    </td>
                                    <td class="text-right" style="white-space: nowrap; color: var(--erp-amber); font-weight: 600;">
                                        ₹<?php echo number_format(isset($in['itemgstrs']) ? floatval($in['itemgstrs']) : 0, 2); ?>
                                    </td>
                                </tr>
                                <?php
                                $i++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div><!-- row -->
</div><!-- end of main-content -->

<?php $this->load->view('js/po_js');?>
