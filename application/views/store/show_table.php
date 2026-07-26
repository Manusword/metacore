<?php
// Compute totals before rendering
$total_qty_sum = 0;
$total_cost_sum = 0;
$total_pkg_sum = 0;
$product_ids = [];

foreach($res2 as $r) {
    if (isset($r['total_qty'])) {
        $total_qty_sum += floatval($r['total_qty']);
    }
    if (isset($r['total_cost'])) {
        $total_cost_sum += floatval($r['total_cost']);
    }
    if (isset($r['total_pkg'])) {
        $total_pkg_sum += floatval($r['total_pkg']);
    }
    if (isset($r['product_id'])) {
        $product_ids[] = $r['product_id'];
    }
}
$unique_products_count = count(array_unique($product_ids));
?>

<!-- KPI Cards -->
<div class="row mb-4">
    <div class="col-lg-4 col-md-4 col-sm-6 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px;">
            <div class="card-body text-center d-flex align-items-center justify-content-center">
                <i class="i-Box-Full text-primary" style="font-size: 32px; margin-right: 15px;"></i>
                <div class="content text-left">
                    <p class="text-muted mt-2 mb-0" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Total Items</p>
                    <p class="lead text-primary text-24 mb-0 font-weight-bold" style="font-size: 20px;"><?php echo number_format($unique_products_count); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 col-md-4 col-sm-6 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px;">
            <div class="card-body text-center d-flex align-items-center justify-content-center">
                <i class="i-Loading-3 text-success" style="font-size: 32px; margin-right: 15px;"></i>
                <div class="content text-left">
                    <p class="text-muted mt-2 mb-0" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Total Store Qty</p>
                    <p class="lead text-success text-24 mb-0 font-weight-bold" style="font-size: 20px;"><?php echo number_format($total_qty_sum, 2); ?></p>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-4 col-sm-12 mb-2">
        <div class="card card-icon-bg card-icon-bg-primary o-hidden" style="border-radius: 8px; border: 1px solid #e2e8f0; background-color: #f8fafc; padding: 15px;">
            <div class="card-body text-center d-flex align-items-center justify-content-center">
                <i class="i-Money-2 text-warning" style="font-size: 32px; margin-right: 15px;"></i>
                <div class="content text-left">
                    <p class="text-muted mt-2 mb-0" style="font-size: 11px; text-transform: uppercase; font-weight: 600;">Total Store Cost</p>
                    <p class="lead text-warning text-24 mb-0 font-weight-bold" style="font-size: 20px;">₹ <?php echo number_format($total_cost_sum, 2); ?></p>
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
                <th class="align-middle">ID</th>
                <th class="align-middle text-left">Category</th>
                <th class="align-middle text-left">Name</th>
                <th class="align-middle text-left">Details</th>
                <th class="align-middle">Grade</th>
                <th class="align-middle">Size</th>
                <th class="align-middle">Min Level</th>
                <th class="align-middle">Re-order Level</th>
                <th class="align-middle">Max Level</th>
                <th class="align-middle" style="width: 150px;">Stock Level Status</th>
                <th class="align-middle">Total Qty</th>
                <th class="align-middle">Total Cost</th>
                <th class="align-middle">Total Pkg</th>
                <th class="align-middle">Unit</th>
            </tr>
        </thead>
        <tbody>
		   <?php 
                $i=1;
                foreach($res2 as $r)
                {
                    $graph = $this->Storemodel->get_compair_graph($r['total_qty'],$r['economic'],$r['reorder'],$r['max_level']);
                    ?>
                    <tr>
                        <td class="align-middle"><?php echo $i;?>.</td>
                        <td class="align-middle text-muted"><?php if(isset($r['product_id'])){echo $r['product_id'];}?></td>
                        <td class="align-middle text-left"><?php if(isset($r['cname'])){echo $r['cname'];}?></td>
                        <td class="align-middle text-left font-weight-bold text-dark"><?php if(isset($r['pname']))echo $r['pname'];?></td>
                        <td class="align-middle text-left text-muted" style="font-size: 11px;"><?php if(isset($r['details']))echo $r['details'];?></td>
                        <td class="align-middle font-weight-bold"><?php if(isset($r['gname']))echo $r['gname'];?></td>
                        <td class="align-middle"><?php if(isset($r['size']))echo $r['size'];?></td>
                        <td class="align-middle"><?php if(isset($r['economic']))echo number_format($r['economic']);?></td>
                        <td class="align-middle text-danger font-weight-bold"><?php if(isset($r['reorder']))echo number_format($r['reorder']);?></td>
                        <td class="align-middle"><?php if(isset($r['max_level']))echo number_format($r['max_level']);?></td>
                        <td class="align-middle">
                            <div class="progress" style="height: 16px; border-radius: 4px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-<?php echo $graph[1];?>" role="progressbar" style="width:<?php echo $graph[0];?>%" aria-valuenow="<?php echo $graph[0];?>" aria-valuemin="0" aria-valuemax="100">
                                    <span style="font-size: 10px; font-weight: bold;"><?php echo $graph[0];?>%</span>
                                </div>
                            </div>
                        </td>
                        <td class="align-middle font-weight-bold text-primary"><?php if(isset($r['total_qty']))echo number_format($r['total_qty'], 2);?></td>
                        <td class="align-middle font-weight-bold text-dark">₹ <?php if(isset($r['total_cost']))echo number_format($r['total_cost'], 2);?></td>
                        <td class="align-middle text-muted"><?php if(isset($r['total_pkg']))echo number_format($r['total_pkg']);?></td>
                        <td class="align-middle text-muted" style="font-size: 11px;"><?php if(!empty($r['uname'])){echo $r['uname'];}?></td>
                    </tr>
                    <?php
                    $i++; 
                }
            ?>
            <tr style="background-color: #cbd5e1 !important; font-weight: bold; border-top: 3px solid #64748b;">
                <td class="align-middle" style="color: #0f172a !important; font-weight: bold;">TOTAL</td>
                <td colspan="10" style="color: #0f172a !important; font-weight: bold;"></td>
                <td class="align-middle text-primary font-weight-bold" style="font-size: 13px; color: #1e3a8a !important; font-weight: bold;"><?php echo number_format($total_qty_sum, 2); ?></td>
                <td class="align-middle text-dark font-weight-bold" style="font-size: 13px; color: #0f172a !important; font-weight: bold;">₹ <?php echo number_format($total_cost_sum, 2); ?></td>
                <td class="align-middle text-muted font-weight-bold" style="font-size: 13px;"><?php echo number_format($total_pkg_sum); ?></td>
                <td colspan="1"></td>
            </tr>
        </tbody>
    </table>
</div>

<style>
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>