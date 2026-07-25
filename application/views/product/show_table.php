<style type="text/css">
    .product-list-table {
        background-color: #333333 !important;
        color: #e0e0e0 !important;
        border-collapse: collapse;
    }
    .product-list-table th {
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85em;
        letter-spacing: 0.5px;
        padding: 10px 12px !important;
        border-color: #444444 !important;
    }
    .product-list-table td {
        padding: 10px 12px !important;
        vertical-align: middle !important;
        border-color: #444444 !important;
        font-size: 0.9em;
    }
    .category-header-row td {
        background-color: #262626 !important;
        color: #e37209 !important;
        font-weight: bold;
        font-size: 1.05em;
        letter-spacing: 0.5px;
        border-bottom: 2px solid #e37209 !important;
        padding: 12px 15px !important;
    }
    .product-row:hover {
        background-color: #3d3d3d !important;
    }
</style>

<div class="table-responsive">
    <table class="table table-bordered table-striped table-sm product-list-table" id="printed_table">
        <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
            <tr>
                <th style="width: 50px; text-align: center;">#</th>
                <th style="width: 70px; text-align: center;">Status</th>
                <th>Product Name</th>
                <th>Details/Description</th>
                <th style="text-align: center;">Unit</th>
                <th style="text-align: center;">Size</th>
                <th style="text-align: center;">Repeated</th>
                <th style="text-align: center;">Type</th>
                <th style="text-align: center;">HSN Code</th>
                <th>Brand</th>
                <th style="text-align: center;">GST (C/S/I)</th>
                <th style="text-align: right; width: 120px;">Purchase Rate</th>
                <th style="text-align: center; width: 70px;">Min Days</th>
                <th style="text-align: right;">Min Lvl</th>
                <th style="text-align: right;">Re-order</th>
                <th style="text-align: right;">Max Lvl</th>
                <th style="width: 50px; text-align: center;">ID</th>
                <th style="width: 70px; text-align: center;">Action</th>
            </tr>
        </thead>
        <tbody>
		   <?php 
                $i = 1;
                $current_category = null;
                
                foreach($res2 as $r)
                {
                    $cat_name = isset($r['cat']) ? $r['cat'] : 'Uncategorized';
                    
                    // Render Category Header Row if Category Changes
                    if ($current_category !== $cat_name) {
                        $current_category = $cat_name;
                        ?>
                        <tr class="category-header-row">
                            <td colspan="18">
                                <i class="fas fa-folder-open mr-2"></i> <?php echo strtoupper($current_category); ?>
                            </td>
                        </tr>
                        <?php
                    }
                    ?>
                    <tr class="product-row">
                        <td class="text-center" style="color: #aaaaaa;"><?php echo $i;?>.</td>
                        <td class="text-center">
                            <?php 
                            $status = isset($r['status']) ? $r['status'] : '';
                            if ($status == 'Active') {
                                echo '<span class="badge badge-success" style="padding: 4px 8px;">Active</span>';
                            } elseif ($status == 'Deactive') {
                                echo '<span class="badge badge-danger" style="padding: 4px 8px;">Inactive</span>';
                            } elseif ($status == 'Pending') {
                                echo '<span class="badge badge-warning text-white" style="padding: 4px 8px;">Pending</span>';
                            } else {
                                echo '<span class="badge badge-secondary" style="padding: 4px 8px;">'.$status.'</span>';
                            }
                            ?>
                        </td>
                        <td style="color: #ffffff !important; font-weight: bold;"><?php if(isset($r['name'])) echo $r['name'];?></td>
                        <td style="color: #cccccc; font-size: 0.85em;"><?php if(isset($r['details'])) echo $r['details'];?></td>
                        <td class="text-center"><?php if(!empty($r['unit'])) { echo $r['unit']; } ?></td>
                        <td class="text-center" style="font-weight: bold; color: #ffffff;"><?php if(isset($r['size'])) echo $r['size'];?></td>
                        <td class="text-center">
                            <?php 
                            $rep = isset($r['repeated']) ? $r['repeated'] : '';
                            if ($rep == '1') {
                                echo '<span class="badge badge-light-success text-success font-weight-bold" style="background-color: rgba(40,167,69,0.15); border: 1px solid rgba(40,167,69,0.3);">Yes</span>';
                            } else {
                                echo '<span class="badge badge-light-danger text-danger font-weight-bold" style="background-color: rgba(220,53,69,0.15); border: 1px solid rgba(220,53,69,0.3);">No</span>';
                            }
                            ?>
                        </td>
                        <td class="text-center">
                            <?php 
                            $pt = isset($r['product_type']) ? $r['product_type'] : '';
                            if ($pt === 'RM') {
                                echo '<span class="badge badge-primary" style="background-color: #007bff !important;">RM</span>';
                            } elseif ($pt === 'Consumable') {
                                echo '<span class="badge badge-warning text-white" style="background-color: #ffc107 !important; color: #000000 !important;">Consumable</span>';
                            } else {
                                echo '<span class="badge badge-secondary">Other</span>';
                            }
                            ?>
                        </td>
                        <td class="text-center" style="font-family: monospace; color: #aaaaaa;"><?php if(isset($r['hsn_code'])) echo $r['hsn_code'];?></td>
                        <td style="color: #dddddd;"><?php if(isset($r['brand'])) echo $r['brand'];?></td>
                        <td class="text-center" style="font-size: 0.85em;">
                            <?php 
                            $cgst = isset($r['cgst']) ? floatval($r['cgst']) : 0;
                            $sgst = isset($r['sgst']) ? floatval($r['sgst']) : 0;
                            $igst = isset($r['igst']) ? floatval($r['igst']) : 0;
                            echo "<span style='color: #28a745;'>C:{$cgst}%</span><br><span style='color: #17a2b8;'>S:{$sgst}%</span><br><span style='color: #ffc107;'>I:{$igst}%</span>";
                            ?>
                        </td>
                        <td class="text-right font-weight-bold" style="color: #e37209 !important;">
                            <?php 
                            $p_rate = isset($r['purchase_rate']) ? floatval($r['purchase_rate']) : 0;
                            echo "₹" . number_format($p_rate, 2);
                            ?>
                        </td>
                        <td class="text-center" style="color: #cccccc;"><?php if(isset($r['no_of_days'])) echo $r['no_of_days'];?></td>
                        <td class="text-right" style="color: #ffffff;"><?php if(isset($r['economic'])) echo number_format(floatval($r['economic']), 2);?></td>
                        <td class="text-right" style="color: #ffffff;"><?php if(isset($r['reorder'])) echo number_format(floatval($r['reorder']), 2);?></td>
                        <td class="text-right" style="color: #ffffff;"><?php if(isset($r['max_level'])) echo number_format(floatval($r['max_level']), 2);?></td>
                        <td class="text-center" style="font-family: monospace; color: #888888;"><?php if(isset($r['product_id'])) echo $r['product_id'];?></td>
                        <td class="text-center">
                            <a href="<?php echo base_url();?>index.php/Welcome/home?Product/add/<?php if(isset($r['product_id'])) echo $r['product_id']; ?>" target="_blank" class="btn btn-sm btn-warning text-white" style="padding: 4px 8px; border-radius: 4px;">
                                <i class="nav-icon i-Pen-2"></i> Edit
                            </a>
                        </td>
                    </tr>
                    <?php
                    $i++; 
                }
            ?>
        </tbody>
    </table>
</div>