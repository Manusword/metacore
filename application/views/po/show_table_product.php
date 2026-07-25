<?php 
// Helper to prevent TypeError in PHP 8 for number_format
if (!function_exists('safe_num_format')) {
    function safe_num_format($val, $decimals = 2) {
        return number_format(floatval($val), $decimals);
    }
}

// Calculate overall KPI totals across all retrieved records
$grand_total_ordered = 0;
$grand_total_received = 0;
$unique_pos = [];
$unique_suppliers = [];

if (!empty($res2)) {
    foreach ($res2 as $r) {
        $grand_total_ordered += floatval($r['qunt']);
        $grand_total_received += floatval($r['rev_qunt']);
        if (!in_array($r['po_id'], $unique_pos)) {
            $unique_pos[] = $r['po_id'];
        }
        if (!in_array($r['supplier_id'], $unique_suppliers)) {
            $unique_suppliers[] = $r['supplier_id'];
        }
    }
}
$grand_total_remaining = $grand_total_ordered - $grand_total_received;
if ($grand_total_remaining < 0) { $grand_total_remaining = 0; }
$grand_progress = ($grand_total_ordered > 0) ? round(($grand_total_received / $grand_total_ordered) * 100) : 0;
if ($grand_progress > 100) { $grand_progress = 100; }

$report_type = isset($report_type) ? $report_type : 'po_wise';
?>

<!-- KPI Dashboard Header Card -->
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm" style="background-color: #262626 !important; border: 1px solid #3c3c3c !important; color: #ffffff !important; border-radius: 4px;">
            <div class="card-body p-3">
                <div class="row text-center align-items-center">
                    <div class="col-md-2 border-right" style="border-color: #3c3c3c !important;">
                        <h6 style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px;">Total POs</h6>
                        <span style="font-size: 1.6em; font-weight: bold; color: #e37209 !important;"><?php echo count($unique_pos); ?></span>
                    </div>
                    <div class="col-md-2 border-right" style="border-color: #3c3c3c !important;">
                        <h6 style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px;">Suppliers</h6>
                        <span style="font-size: 1.6em; font-weight: bold; color: #ffffff !important;"><?php echo count($unique_suppliers); ?></span>
                    </div>
                    <div class="col-md-3 border-right" style="border-color: #3c3c3c !important;">
                        <h6 style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px;">Grand Ordered</h6>
                        <span style="font-size: 1.6em; font-weight: bold; color: #ffffff !important;"><?php echo safe_num_format($grand_total_ordered, 2); ?></span>
                    </div>
                    <div class="col-md-2 border-right" style="border-color: #3c3c3c !important;">
                        <h6 style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px;">Grand Received</h6>
                        <span style="font-size: 1.6em; font-weight: bold; color: #28a745 !important;"><?php echo safe_num_format($grand_total_received, 2); ?></span>
                    </div>
                    <div class="col-md-3">
                        <h6 style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase; margin-bottom: 5px;">Grand Remaining</h6>
                        <span style="font-size: 1.6em; font-weight: bold; color: #dc3545 !important;"><?php echo safe_num_format($grand_total_remaining, 2); ?></span>
                    </div>
                </div>
                <div class="row mt-3 align-items-center">
                    <div class="col-md-3">
                        <span style="font-weight: bold; font-size: 0.9em; color: #cccccc !important;">Grand Completion:</span>
                        <span style="font-weight: bold; color: #e37209 !important; font-size: 1.1em; margin-left: 5px;"><?php echo $grand_progress; ?>%</span>
                    </div>
                    <div class="col-md-9">
                        <div class="progress" style="height: 12px; border-radius: 6px; background-color: #1a1a1a !important; box-shadow: inset 0 1px 2px rgba(0,0,0,0.5);">
                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                 role="progressbar" 
                                 style="width: <?php echo $grand_progress; ?>%; border-radius: 6px; background-color: #e37209 !important;" 
                                 aria-valuenow="<?php echo $grand_progress; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <?php if (empty($res2)) { ?>
        <div class="col-md-12">
            <div class="alert alert-warning text-center" style="background-color: #333333 !important; color: #e0e0e0 !important; border-color: #444444 !important;">No PO Product Status data found.</div>
        </div>
    <?php } else { 
        
        if ($report_type === 'supplier_wise') {
            // Group the result array by supplier_id
            $grouped_suppliers = [];
            foreach ($res2 as $r) {
                $grouped_suppliers[$r['supplier_id']][] = $r;
            }

            foreach ($grouped_suppliers as $supplier_id => $items) {
                $first_item = $items[0];
                $supplier_name = isset($first_item['sname']) ? $first_item['sname'] : '';
                $supplier_tel = !empty($first_item['telphone']) ? $first_item['telphone'] : (!empty($first_item['con_mob1']) ? $first_item['con_mob1'] : '');
                $supplier_email = isset($first_item['con_email1']) ? $first_item['con_email1'] : '';
                $supplier_addr = trim((isset($first_item['address']) ? $first_item['address'] : '') . ' ' . (isset($first_item['city']) ? $first_item['city'] : '') . ' ' . (isset($first_item['state']) ? $first_item['state'] : '') . ' ' . (isset($first_item['zip']) ? $first_item['zip'] : ''));
                if (empty($supplier_addr)) { $supplier_addr = 'N/A'; }

                // Combine items by product_id
                $combined_items = [];
                $po_list = [];
                $sup_total_ordered = 0;
                $sup_total_received = 0;

                foreach ($items as $item) {
                    $pid = $item['product_id'];
                    $po_no = $item['po_no'];
                    if (!in_array($po_no, $po_list)) {
                        $po_list[] = $po_no;
                    }
                    
                    if (!isset($combined_items[$pid])) {
                        $combined_items[$pid] = [
                            'pname' => $item['pname'],
                            'uname' => $item['uname'],
                            'rate' => floatval($item['rate']),
                            'rates' => [$item['rate']],
                            'qunt' => 0.00,
                            'rev_qunt' => 0.00,
                            'po_nos' => [],
                        ];
                    }
                    $combined_items[$pid]['qunt'] += floatval($item['qunt']);
                    $combined_items[$pid]['rev_qunt'] += floatval($item['rev_qunt']);
                    if (!in_array($po_no, $combined_items[$pid]['po_nos'])) {
                        $combined_items[$pid]['po_nos'][] = $po_no;
                    }
                    if (!in_array($item['rate'], $combined_items[$pid]['rates'])) {
                        $combined_items[$pid]['rates'][] = $item['rate'];
                    }

                    $sup_total_ordered += floatval($item['qunt']);
                    $sup_total_received += floatval($item['rev_qunt']);
                }

                $sup_total_pending = $sup_total_ordered - $sup_total_received;
                if ($sup_total_pending < 0) { $sup_total_pending = 0; }
                $sup_overall_per = ($sup_total_ordered > 0) ? round(($sup_total_received / $sup_total_ordered) * 100) : 0;
                if ($sup_overall_per > 100) { $sup_overall_per = 100; }

                // Generate WhatsApp message text
                $wa_msg = "*PO Status Report - {$supplier_name}*\n";
                $wa_msg .= "POs: " . implode(', ', $po_list) . "\n";
                $wa_msg .= "-----------------------------\n";
                $wa_msg .= "*Item Summary:*\n";
                $idx = 1;
                foreach ($combined_items as $item) {
                    $pending = $item['qunt'] - $item['rev_qunt'];
                    if ($pending < 0) $pending = 0;
                    $pct = ($item['qunt'] > 0) ? round(($item['rev_qunt'] / $item['qunt']) * 100) : 0;
                    $wa_msg .= "{$idx}. {$item['pname']}\n";
                    $wa_msg .= "   Ordered: " . safe_num_format($item['qunt'], 2) . " {$item['uname']}\n";
                    $wa_msg .= "   Received: " . safe_num_format($item['rev_qunt'], 2) . " ({$pct}%)\n";
                    $wa_msg .= "   Pending: " . safe_num_format($pending, 2) . "\n";
                    $idx++;
                }
                $wa_msg .= "-----------------------------\n";
                $wa_msg .= "*Overall Total Summary:*\n";
                $wa_msg .= "Total Ordered: " . safe_num_format($sup_total_ordered, 2) . "\n";
                $wa_msg .= "Total Received: " . safe_num_format($sup_total_received, 2) . "\n";
                $wa_msg .= "Total Pending: " . safe_num_format($sup_total_pending, 2) . "\n";
                $wa_msg .= "Overall Completion: *{$sup_overall_per}%*\n";

                $whatsapp_url = "https://api.whatsapp.com/send?phone=" . preg_replace('/[^0-9]/', '', $supplier_tel) . "&text=" . urlencode($wa_msg);
                $mail_subject = rawurlencode("PO Status Report - " . $supplier_name);
                $mail_body = rawurlencode($wa_msg);
                $mail_url = "mailto:{$supplier_email}?subject={$mail_subject}&body={$mail_body}";
                ?>
                <div class="col-md-12 mb-4">
                    <div class="card shadow-sm" style="background-color: #333333 !important; border: 1px solid #444444 !important; color: #e0e0e0 !important; border-radius: 4px;">
                        <!-- Card Header -->
                        <div class="card-header p-3" style="background-color: #404040 !important; border-bottom: 2px solid #e37209 !important; color: #ffffff !important; border-top-left-radius: 4px; border-top-right-radius: 4px;">
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <strong style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase;">Supplier Name</strong><br>
                                    <span style="color: #e37209 !important; font-weight: bold; font-size: 1.15em;"><?php echo $supplier_name; ?></span>
                                </div>
                                <div class="col-md-3">
                                    <strong style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase;">Contact Number</strong><br>
                                    <span style="color: #ffffff !important; font-size: 1.05em;"><?php echo !empty($supplier_tel) ? $supplier_tel : 'N/A'; ?></span>
                                </div>
                                <div class="col-md-2">
                                    <strong style="color: #cccccc !important; font-size: 0.85em; text-transform: uppercase;">Total POs</strong><br>
                                    <span class="badge badge-warning" style="font-size: 1em; background-color: #e37209 !important; color: #ffffff !important;"><?php echo count($po_list); ?></span>
                                </div>
                                <div class="col-md-3 text-right">
                                    <a href="<?php echo $whatsapp_url; ?>" target="_blank" class="btn btn-sm btn-success mr-2" style="background-color: #25D366 !important; border-color: #25D366 !important; font-weight: bold;">
                                        <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                                    </a>
                                    <a href="<?php echo $mail_url; ?>" class="btn btn-sm btn-info" style="background-color: #0088cc !important; border-color: #0088cc !important; font-weight: bold;">
                                        <i class="fas fa-envelope mr-1"></i> Email
                                    </a>
                                </div>
                            </div>
                            <div class="row mt-2 border-top pt-2" style="border-color: #555555 !important;">
                                <div class="col-md-6">
                                    <strong style="color: #cccccc !important;">Address:</strong> <span style="font-size: 0.9em; color: #dddddd !important;"><?php echo $supplier_addr; ?></span>
                                </div>
                                <div class="col-md-6 text-right">
                                    <strong style="color: #cccccc !important;">PO Numbers:</strong> <span style="font-size: 0.9em; color: #ffffff !important; font-weight: bold;"><?php echo implode(', ', $po_list); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Card Body with Combined Items Table -->
                        <div class="card-body p-0" style="background-color: #333333 !important;">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0 table-sm" style="background-color: transparent !important; color: #e0e0e0 !important; border-color: #444444 !important;">
                                    <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
                                        <tr>
                                            <th style="width: 50px; text-align: center; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">#</th>
                                            <th style="border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Item Description (Combined)</th>
                                            <th style="width: 140px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Rate(s)</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Total Order Qty</th>
                                            <th style="width: 80px; text-align: center; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Unit</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Total Received Qty</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Total Pending Qty</th>
                                            <th style="width: 180px; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Combined Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $item_idx = 1;
                                        foreach ($combined_items as $item) { 
                                            $pending_qty = $item['qunt'] - $item['rev_qunt'];
                                            if ($pending_qty < 0) { $pending_qty = 0; }
                                            
                                            $rates_str = implode(', ', array_map(function($r) { return '₹'.safe_num_format($r, 2); }, $item['rates']));
                                            
                                            $item_per = ($item['qunt'] > 0) ? round(($item['rev_qunt'] / $item['qunt']) * 100) : 0;
                                            if ($item_per > 100) { $item_per = 100; }
                                            ?>
                                            <tr style="border-bottom: 1px solid #444444 !important;">
                                                <td class="text-center" style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle;"><?php echo $item_idx++; ?>.</td>
                                                <td style="border-color: #444444 !important; color: #ffffff !important; vertical-align: middle;">
                                                    <strong><?php echo $item['pname']; ?></strong><br>
                                                    <span style="font-size: 0.8em; color: #aaaaaa !important;">POs: <?php echo implode(', ', $item['po_nos']); ?></span>
                                                </td>
                                                <td style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle; font-size: 0.9em;" class="text-right"><?php echo $rates_str; ?></td>
                                                <td style="border-color: #444444 !important; color: #ffffff !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($item['qunt'], 2); ?></td>
                                                <td style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle;" class="text-center"><?php echo $item['uname']; ?></td>
                                                <td style="border-color: #444444 !important; color: #28a745 !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($item['rev_qunt'], 2); ?></td>
                                                <td style="border-color: #444444 !important; color: #dc3545 !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($pending_qty, 2); ?></td>
                                                <td style="border-color: #444444 !important; vertical-align: middle;">
                                                    <div class="d-flex align-items-center">
                                                        <span class="mr-2" style="font-size: 0.85em; font-weight: bold; min-width: 35px; color: #ffffff !important;"><?php echo $item_per; ?>%</span>
                                                        <div class="progress flex-grow-1" style="height: 10px; border-radius: 5px; background-color: #222222 !important;">
                                                            <div class="progress-bar <?php echo ($item_per == 100) ? 'bg-success' : 'bg-primary'; ?>" 
                                                                 role="progressbar" 
                                                                 style="width: <?php echo $item_per; ?>%; border-radius: 5px; <?php echo ($item_per == 100) ? 'background-color: #28a745 !important;' : 'background-color: #e37209 !important;'; ?>" 
                                                                 aria-valuenow="<?php echo $item_per; ?>" 
                                                                 aria-valuemin="0" 
                                                                 aria-valuemax="100">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="card-footer p-3" style="background-color: #404040 !important; border-top: 1px solid #444444 !important; border-bottom-left-radius: 4px; border-bottom-right-radius: 4px;">
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <h5 class="mb-0" style="color: #ffffff !important; font-size: 1.1em; font-weight: bold;">
                                        Supplier Combine Progress:
                                        <span style="color: <?php echo ($sup_overall_per == 100) ? '#28a745' : '#e37209'; ?> !important; margin-left: 5px;">
                                            <?php echo $sup_overall_per; ?>% Complete
                                         </span>
                                    </h5>
                                    <div style="font-size: 0.85em; color: #cccccc !important;" class="mt-1">
                                        Total Ordered: <strong style="color: #ffffff !important;"><?php echo safe_num_format($sup_total_ordered, 2); ?></strong> | 
                                        Total Received: <strong style="color: #28a745 !important;"><?php echo safe_num_format($sup_total_received, 2); ?></strong> | 
                                        Remaining: <strong style="color: #dc3545 !important;"><?php echo safe_num_format($sup_total_pending, 2); ?></strong>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="progress" style="height: 20px; border-radius: 10px; background-color: #222222 !important; box-shadow: inset 0 1px 2px rgba(0,0,0,0.5);">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                             role="progressbar" 
                                             style="width: <?php echo $sup_overall_per; ?>%; border-radius: 10px; font-weight: bold; line-height: 20px; font-size: 0.9em; <?php echo ($sup_overall_per == 100) ? 'background-color: #28a745 !important;' : 'background-color: #e37209 !important;'; ?>" 
                                             aria-valuenow="<?php echo $sup_overall_per; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                             <?php echo $sup_overall_per; ?>%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php }

        } else {
            // PO-wise grouped logic
            $grouped_pos = [];
            foreach ($res2 as $r) {
                $grouped_pos[$r['po_id']][] = $r;
            }

            foreach ($grouped_pos as $po_id => $items) { 
                $first_item = $items[0];
                $po_no = isset($first_item['po_no']) ? $first_item['po_no'] : '';
                $po_date = isset($first_item['po_date']) ? $this->Base->change_date_dmy($first_item['po_date']) : '';
                $supplier_name = isset($first_item['sname']) ? $first_item['sname'] : '';
                $supplier_tel = !empty($first_item['telphone']) ? $first_item['telphone'] : (!empty($first_item['con_mob1']) ? $first_item['con_mob1'] : '');
                $supplier_email = isset($first_item['con_email1']) ? $first_item['con_email1'] : '';
                $supplier_addr = trim((isset($first_item['address']) ? $first_item['address'] : '') . ' ' . (isset($first_item['city']) ? $first_item['city'] : '') . ' ' . (isset($first_item['state']) ? $first_item['state'] : '') . ' ' . (isset($first_item['zip']) ? $first_item['zip'] : ''));
                if (empty($supplier_addr)) { $supplier_addr = 'N/A'; }
                
                $po_total_ordered = 0;
                $po_total_received = 0;
                ?>
                <div class="col-md-12 mb-4">
                    <div class="card shadow-sm" style="background-color: #333333 !important; border: 1px solid #444444 !important; color: #e0e0e0 !important; border-radius: 4px;">
                        <!-- PO Card Header Details - High Contrast Dark Mode Theme with Orange Bottom Line -->
                        <div class="card-header p-3" style="background-color: #404040 !important; border-bottom: 2px solid #e37209 !important; color: #ffffff !important; border-top-left-radius: 4px; border-top-right-radius: 4px;">
                            <div class="row align-items-center">
                                <div class="col-md-3">
                                    <strong style="color: #cccccc !important;">PO No:</strong> <span style="color: #e37209 !important; font-weight: bold; font-size: 1.1em;"><?php echo $po_no; ?></span>
                                </div>
                                <div class="col-md-3">
                                    <strong style="color: #cccccc !important;">PO Date:</strong> <span style="color: #ffffff !important;"><?php echo $po_date; ?></span>
                                </div>
                                <div class="col-md-3">
                                    <strong style="color: #cccccc !important;">Supplier:</strong> <span style="color: #ffffff !important;"><?php echo $supplier_name; ?></span>
                                </div>
                                <div class="col-md-3 text-right">
                                    <?php 
                                    // Generate simple PO message summary
                                    $po_wa_msg = "*PO Status Report - PO No: {$po_no}*\n";
                                    $po_wa_msg .= "Supplier: {$supplier_name}\n";
                                    $po_wa_msg .= "-----------------------------\n";
                                    $po_idx = 1;
                                    $po_order_tot = 0;
                                    $po_rec_tot = 0;
                                    foreach ($items as $item) {
                                        $po_order_tot += floatval($item['qunt']);
                                        $po_rec_tot += floatval($item['rev_qunt']);
                                        $pending = floatval($item['qunt']) - floatval($item['rev_qunt']);
                                        if ($pending < 0) $pending = 0;
                                        $pct = ($item['qunt'] > 0) ? round((floatval($item['rev_qunt']) / floatval($item['qunt'])) * 100) : 0;
                                        $po_wa_msg .= "{$po_idx}. {$item['pname']}\n";
                                        $po_wa_msg .= "   Ordered: " . safe_num_format($item['qunt'], 2) . " {$item['uname']}\n";
                                        $po_wa_msg .= "   Received: " . safe_num_format($item['rev_qunt'], 2) . " ({$pct}%)\n";
                                        $po_wa_msg .= "   Pending: " . safe_num_format($pending, 2) . "\n";
                                        $po_idx++;
                                    }
                                    $po_rem_tot = $po_order_tot - $po_rec_tot;
                                    if ($po_rem_tot < 0) $po_rem_tot = 0;
                                    $po_pct_tot = ($po_order_tot > 0) ? round(($po_rec_tot / $po_order_tot) * 100) : 0;
                                    $po_wa_msg .= "-----------------------------\n";
                                    $po_wa_msg .= "*Overall Total Summary:*\n";
                                    $po_wa_msg .= "Total Ordered: " . safe_num_format($po_order_tot, 2) . "\n";
                                    $po_wa_msg .= "Total Received: " . safe_num_format($po_rec_tot, 2) . "\n";
                                    $po_wa_msg .= "Total Pending: " . safe_num_format($po_rem_tot, 2) . "\n";
                                    $po_wa_msg .= "Overall Completion: *{$po_pct_tot}%*\n";

                                    $po_whatsapp_url = "https://api.whatsapp.com/send?phone=" . preg_replace('/[^0-9]/', '', $supplier_tel) . "&text=" . urlencode($po_wa_msg);
                                    $po_mail_subject = rawurlencode("PO Status Report - PO: " . $po_no);
                                    $po_mail_body = rawurlencode($po_wa_msg);
                                    $po_mail_url = "mailto:{$supplier_email}?subject={$po_mail_subject}&body={$po_mail_body}";
                                    ?>
                                    <a href="<?php echo $po_whatsapp_url; ?>" target="_blank" class="btn btn-sm btn-success mr-2" style="background-color: #25D366 !important; border-color: #25D366 !important; font-weight: bold;">
                                        <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                                    </a>
                                    <a href="<?php echo $po_mail_url; ?>" class="btn btn-sm btn-info" style="background-color: #0088cc !important; border-color: #0088cc !important; font-weight: bold;">
                                        <i class="fas fa-envelope mr-1"></i> Email
                                    </a>
                                </div>
                            </div>
                            <div class="row mt-2 border-top pt-2" style="border-color: #555555 !important;">
                                <div class="col-md-6">
                                    <strong style="color: #cccccc !important;">Address:</strong> <span style="font-size: 0.9em; color: #dddddd !important;"><?php echo $supplier_addr; ?></span>
                                </div>
                                <div class="col-md-6 text-right">
                                    <strong style="color: #cccccc !important;">Contact No:</strong> <span style="color: #ffffff !important;"><?php echo !empty($supplier_tel) ? $supplier_tel : 'N/A'; ?></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Card Body with Items Table -->
                        <div class="card-body p-0" style="background-color: #333333 !important;">
                            <div class="table-responsive">
                                <table class="table table-hover table-bordered mb-0 table-sm" style="background-color: transparent !important; color: #e0e0e0 !important; border-color: #444444 !important;">
                                    <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
                                        <tr>
                                            <th style="width: 50px; text-align: center; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">#</th>
                                            <th style="border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Item/Product Description</th>
                                            <th style="width: 100px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Rate</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Order Qty</th>
                                            <th style="width: 80px; text-align: center; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Unit</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Received Qty</th>
                                            <th style="width: 120px; text-align: right; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Pending Qty</th>
                                            <th style="width: 180px; border-color: #444444 !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; background-color: <?php echo $this->Company->table_bg_color(); ?> !important;">Item Progress</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $item_idx = 1;
                                        foreach ($items as $item) { 
                                            $pname = isset($item['pname']) ? $item['pname'] : '';
                                            $rate = isset($item['net']) ? $item['net'] : (isset($item['rate']) ? $item['rate'] : 0);
                                            $order_qty = isset($item['qunt']) ? floatval($item['qunt']) : 0;
                                            $received_qty = isset($item['rev_qunt']) ? floatval($item['rev_qunt']) : 0;
                                            $pending_qty = $order_qty - $received_qty;
                                            if ($pending_qty < 0) { $pending_qty = 0; }
                                            $unit = isset($item['uname']) ? $item['uname'] : '';
                                            
                                            $po_total_ordered += $order_qty;
                                            $po_total_received += $received_qty;
                                            
                                            // Calculate item progress percentage
                                            $item_per = ($order_qty > 0) ? round(($received_qty / $order_qty) * 100) : 0;
                                            if ($item_per > 100) { $item_per = 100; }
                                            ?>
                                            <tr style="border-bottom: 1px solid #444444 !important;">
                                                <td class="text-center" style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle;"><?php echo $item_idx++; ?>.</td>
                                                <td style="border-color: #444444 !important; color: #ffffff !important; vertical-align: middle;"><strong><?php echo $pname; ?></strong></td>
                                                <td style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle;" class="text-right">₹<?php echo safe_num_format($rate, 2); ?></td>
                                                <td style="border-color: #444444 !important; color: #ffffff !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($order_qty, 2); ?></td>
                                                <td style="border-color: #444444 !important; color: #dddddd !important; vertical-align: middle;" class="text-center"><?php echo $unit; ?></td>
                                                <td style="border-color: #444444 !important; color: #28a745 !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($received_qty, 2); ?></td>
                                                <td style="border-color: #444444 !important; color: #dc3545 !important; vertical-align: middle;" class="text-right font-weight-bold"><?php echo safe_num_format($pending_qty, 2); ?></td>
                                                <td style="border-color: #444444 !important; vertical-align: middle;">
                                                    <div class="d-flex align-items-center">
                                                        <span class="mr-2" style="font-size: 0.85em; font-weight: bold; min-width: 35px; color: #ffffff !important;"><?php echo $item_per; ?>%</span>
                                                        <div class="progress flex-grow-1" style="height: 10px; border-radius: 5px; background-color: #222222 !important;">
                                                            <div class="progress-bar <?php echo ($item_per == 100) ? 'bg-success' : 'bg-primary'; ?>" 
                                                                 role="progressbar" 
                                                                 style="width: <?php echo $item_per; ?>%; border-radius: 5px; <?php echo ($item_per == 100) ? 'background-color: #28a745 !important;' : 'background-color: #e37209 !important;'; ?>" 
                                                                 aria-valuenow="<?php echo $item_per; ?>" 
                                                                 aria-valuemin="0" 
                                                                 aria-valuemax="100">
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Card Footer with Overall PO Progress Bar - Coordinated Dark Mode Style -->
                        <div class="card-footer p-3" style="background-color: #404040 !important; border-top: 1px solid #444444 !important; border-bottom-left-radius: 4px; border-bottom-right-radius: 4px;">
                            <?php 
                            $overall_per = ($po_total_ordered > 0) ? round(($po_total_received / $po_total_ordered) * 100) : 0;
                            if ($overall_per > 100) { $overall_per = 100; }
                            $po_total_pending = $po_total_ordered - $po_total_received;
                            if ($po_total_pending < 0) { $po_total_pending = 0; }
                            ?>
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <h5 class="mb-0" style="color: #ffffff !important; font-size: 1.1em; font-weight: bold;">
                                        Overall PO Progress:
                                        <span style="color: <?php echo ($overall_per == 100) ? '#28a745' : '#e37209'; ?> !important; margin-left: 5px;">
                                            <?php echo $overall_per; ?>% Complete
                                        </span>
                                    </h5>
                                    <div style="font-size: 0.85em; color: #cccccc !important;" class="mt-1">
                                        Total Ordered: <strong style="color: #ffffff !important;"><?php echo safe_num_format($po_total_ordered, 2); ?></strong> | 
                                        Total Received: <strong style="color: #28a745 !important;"><?php echo safe_num_format($po_total_received, 2); ?></strong> | 
                                        Remaining: <strong style="color: #dc3545 !important;"><?php echo safe_num_format($po_total_pending, 2); ?></strong>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="progress" style="height: 20px; border-radius: 10px; background-color: #222222 !important; box-shadow: inset 0 1px 2px rgba(0,0,0,0.5);">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                             role="progressbar" 
                                             style="width: <?php echo $overall_per; ?>%; border-radius: 10px; font-weight: bold; line-height: 20px; font-size: 0.9em; <?php echo ($overall_per == 100) ? 'background-color: #28a745 !important;' : 'background-color: #e37209 !important;'; ?>" 
                                             aria-valuenow="<?php echo $overall_per; ?>" 
                                             aria-valuemin="0" 
                                             aria-valuemax="100">
                                             <?php echo $overall_per; ?>%
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } 
        }
    } ?>
</div>