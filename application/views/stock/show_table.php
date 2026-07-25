<?php
// Function to extract Grade from product name (last token of pname, e.g. 38B)
if (!function_exists('extract_grade_from_pname')) {
    function extract_grade_from_pname($pname) {
        $parts = explode(' ', trim($pname));
        if (count($parts) > 1) {
            $last = end($parts);
            if (strtoupper($last) === 'MM' || is_numeric($last)) {
                return 'N/A';
            }
            return $last;
        }
        return 'N/A';
    }
}

// Compute totals and group by size and grade before rendering
$total_coils = 0;
$total_weight = 0;
$product_ids = [];
$size_coils = [];
$size_weight = [];
$grade_coils = [];
$grade_weight = [];

foreach($res2 as $r) {
    if (isset($r['no_of_coils'])) {
        $total_coils += floatval($r['no_of_coils']);
    }
    if (isset($r['weight'])) {
        $total_weight += floatval($r['weight']);
    }
    if (isset($r['product_id'])) {
        $product_ids[] = $r['product_id'];
    }

    // Size breakdown grouping
    $sz = !empty($r['psize']) ? $r['psize'] : 'Unknown';
    if (!isset($size_coils[$sz])) {
        $size_coils[$sz] = 0;
        $size_weight[$sz] = 0;
    }
    if (isset($r['no_of_coils'])) {
        $size_coils[$sz] += floatval($r['no_of_coils']);
    }
    if (isset($r['weight'])) {
        $size_weight[$sz] += floatval($r['weight']);
    }

    // Grade breakdown grouping
    $gr = 'N/A';
    if (!empty($r['pname'])) {
        $gr = extract_grade_from_pname($r['pname']);
    }
    if (!isset($grade_coils[$gr])) {
        $grade_coils[$gr] = 0;
        $grade_weight[$gr] = 0;
    }
    if (isset($r['no_of_coils'])) {
        $grade_coils[$gr] += floatval($r['no_of_coils']);
    }
    if (isset($r['weight'])) {
        $grade_weight[$gr] += floatval($r['weight']);
    }
}
$unique_products = count(array_unique($product_ids));
ksort($size_coils);
ksort($size_weight);
ksort($grade_coils);
ksort($grade_weight);
?>

<!-- KPI Cards with Size-wise & Grade-wise Breakdowns -->
<div class="row mb-4">
    <div class="col-lg-4 col-md-4 col-sm-6 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px; height: 100%;">
            <div class="card-body text-center">
                <div class="d-flex align-items-center justify-content-center mb-2">
                    <i class="i-Loading-3 text-primary" style="font-size: 32px; margin-right: 15px;"></i>
                    <div class="content text-left">
                        <p class="text-muted mt-2 mb-0" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Total Coils</p>
                        <p class="lead text-primary text-24 mb-0 font-weight-bold" style="font-size: 22px;"><?php echo number_format($total_coils); ?></p>
                    </div>
                </div>
                <!-- Size & Grade Breakdown side-by-side -->
                <div style="font-size: 11px; border-top: 1px solid #e2e8f0; padding-top: 8px;">
                    <div class="row">
                        <!-- Size Breakdown -->
                        <div class="col-md-6 col-6 text-left" style="border-right: 1px solid #e2e8f0; max-height: 120px; overflow-y: auto;">
                            <p class="font-weight-bold text-muted mb-1" style="font-size: 9px; text-transform: uppercase;">Size Breakdown:</p>
                            <?php if(!empty($size_coils)) { 
                                foreach($size_coils as $sz => $coils) { ?>
                                    <div class="d-flex justify-content-between py-1" style="border-bottom: 1px dashed #f1f5f9; padding-right: 5px;">
                                        <span class="text-muted">Size <?php echo $sz; ?>:</span>
                                        <span class="font-weight-bold text-dark"><?php echo number_format($coils); ?></span>
                                    </div>
                                <?php } 
                            } else { ?>
                                <div class="text-muted text-center italic">No data</div>
                            <?php } ?>
                        </div>
                        <!-- Grade Breakdown -->
                        <div class="col-md-6 col-6 text-left" style="max-height: 120px; overflow-y: auto; padding-left: 10px;">
                            <p class="font-weight-bold text-muted mb-1" style="font-size: 9px; text-transform: uppercase;">Grade Breakdown:</p>
                            <?php if(!empty($grade_coils)) { 
                                foreach($grade_coils as $gr => $coils) { ?>
                                    <div class="d-flex justify-content-between py-1" style="border-bottom: 1px dashed #f1f5f9;">
                                        <span class="text-muted">Grade <?php echo $gr; ?>:</span>
                                        <span class="font-weight-bold text-dark"><?php echo number_format($coils); ?></span>
                                    </div>
                                <?php } 
                            } else { ?>
                                <div class="text-muted text-center italic">No data</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-md-4 col-sm-6 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px; height: 100%;">
            <div class="card-body text-center">
                <div class="d-flex align-items-center justify-content-center mb-2">
                    <i class="i-Weight text-success" style="font-size: 32px; margin-right: 15px;"></i>
                    <div class="content text-left">
                        <p class="text-muted mt-2 mb-0" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Total Weight</p>
                        <p class="lead text-success text-24 mb-0 font-weight-bold" style="font-size: 22px;"><?php echo number_format($total_weight, 2); ?></p>
                    </div>
                </div>
                <!-- Size & Grade Breakdown side-by-side -->
                <div style="font-size: 11px; border-top: 1px solid #e2e8f0; padding-top: 8px;">
                    <div class="row">
                        <!-- Size Breakdown -->
                        <div class="col-md-6 col-6 text-left" style="border-right: 1px solid #e2e8f0; max-height: 120px; overflow-y: auto;">
                            <p class="font-weight-bold text-muted mb-1" style="font-size: 9px; text-transform: uppercase;">Size Breakdown:</p>
                            <?php if(!empty($size_weight)) { 
                                foreach($size_weight as $sz => $weight_val) { ?>
                                    <div class="d-flex justify-content-between py-1" style="border-bottom: 1px dashed #f1f5f9; padding-right: 5px;">
                                        <span class="text-muted">Size <?php echo $sz; ?>:</span>
                                        <span class="font-weight-bold text-dark"><?php echo number_format($weight_val, 2); ?></span>
                                    </div>
                                <?php } 
                            } else { ?>
                                <div class="text-muted text-center italic">No data</div>
                            <?php } ?>
                        </div>
                        <!-- Grade Breakdown -->
                        <div class="col-md-6 col-6 text-left" style="max-height: 120px; overflow-y: auto; padding-left: 10px;">
                            <p class="font-weight-bold text-muted mb-1" style="font-size: 9px; text-transform: uppercase;">Grade Breakdown:</p>
                            <?php if(!empty($grade_weight)) { 
                                foreach($grade_weight as $gr => $weight_val) { ?>
                                    <div class="d-flex justify-content-between py-1" style="border-bottom: 1px dashed #f1f5f9;">
                                        <span class="text-muted">Grade <?php echo $gr; ?>:</span>
                                        <span class="font-weight-bold text-dark"><?php echo number_format($weight_val, 2); ?></span>
                                    </div>
                                <?php } 
                            } else { ?>
                                <div class="text-muted text-center italic">No data</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-4 col-sm-12 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px; height: 100%;">
            <div class="card-body text-center d-flex align-items-center justify-content-center" style="height: 100%;">
                <i class="i-Box-Full text-warning" style="font-size: 40px; margin-right: 20px;"></i>
                <div class="content text-left">
                    <p class="text-muted mt-2 mb-0" style="font-size: 12px; text-transform: uppercase; font-weight: 600;">Unique Products</p>
                    <p class="lead text-warning text-24 mb-0 font-weight-bold" style="font-size: 26px;"><?php echo $unique_products; ?></p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-hover table-striped table-sm text-center" id="printed_table">
        <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
            <tr>
                <th class="align-middle">#</th>
                <th class="align-middle">Dept.</th>
                <th class="align-middle text-left">Product Name</th>
                <th class="align-middle">Size</th>
                <th class="align-middle">Dia</th>
                <th class="align-middle">Spool/Coil</th>
                <th class="align-middle">No. of coil</th>
                <th class="align-middle">Weight</th>
                <th class="align-middle">Unit</th>
                <th class="align-middle">Action</th>
            </tr>
        </thead>
        <tbody>
		   <?php 
                $i=1;
                foreach($res2 as $r)
                {
                    ?>
                    <tr>
                        <td class="align-middle"><?php echo $i;?>.</td>
                        <td class="align-middle">
                            <span class="badge <?php echo ($r['stock_dept'] === 'WIP') ? 'badge-warning' : 'badge-success'; ?> font-weight-bold px-2 py-1" style="font-weight: bold; text-transform: uppercase;">
                                <?php echo isset($r['stock_dept']) ? $r['stock_dept'] : ''; ?>
                            </span>
                        </td>
                        <td class="align-middle text-left font-weight-bold text-dark"><?php if(isset($r['pname'])){echo $r['pname'];}?></td>
                        <td class="align-middle"><?php if(isset($r['psize'])){echo $r['psize'];}?></td>
                        <td class="align-middle"><?php if(isset($r['dia']))echo $r['dia'];?></td>
                        <td class="align-middle font-weight-bold text-secondary">
                            <?php 
                            if(!empty($r['spool_coil'])) {
                                echo $r['spool_coil'];
                            } else {
                                echo "<span class='text-muted'>-</span>";
                            }
                            ?>
                        </td>
                        <td class="align-middle text-primary font-weight-bold"><?php if(isset($r['no_of_coils']))echo number_format($r['no_of_coils']);?></td>
                        <td class="align-middle font-weight-bold"><?php if(isset($r['weight']))echo number_format($r['weight'], 2);?></td>
                        <td class="align-middle text-muted"><?php if(!empty($r['uname'])){echo $r['uname'];}?></td>
                        <td class="align-middle">
                            <button type="button" class="btn btn-danger btn-sm" onclick="stockDelete(<?php if(isset($r['stock_id']))echo $r['stock_id']?>)" title="Delete Stock Record"> 
                                <i class="nav-icon i-Close-Window"></i> Delete
                            </button>
                        </td>
                    </tr>
                    <?php
                    $i++; 
                }
            ?>
            <tr style="background-color: #cbd5e1 !important; font-weight: bold; border-top: 3px solid #64748b;">
                <td class="align-middle" style="color: #0f172a !important; font-weight: bold;">TOTAL</td>
                <td colspan="5" style="color: #0f172a !important; font-weight: bold;"></td>
                <td class="align-middle text-primary font-weight-bold" style="font-size: 13px; color: #1e3a8a !important; font-weight: bold;"><?php echo number_format($total_coils); ?></td>
                <td class="align-middle text-dark font-weight-bold" style="font-size: 13px; color: #0f172a !important; font-weight: bold;"><?php echo number_format($total_weight, 2); ?></td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>
</div>

<style>
    .lead.text-24 {
        font-size: 22px;
        font-weight: 700;
    }
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>