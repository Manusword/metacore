<?php
$total_qty_sum = 0;
$total_spools_sum = 0;
$total_down_sum = 0;
$total_running_sum = 0;

foreach($res2 as $r) {
    if (isset($r['total_qty'])) $total_qty_sum += floatval($r['total_qty']);
    if (isset($r['no_of_spools'])) $total_spools_sum += intval($r['no_of_spools']);
    if (isset($r['down_time'])) $total_down_sum += floatval($r['down_time']);
    if (isset($r['shift_hours'])) $total_running_sum += (floatval($r['shift_hours']) - floatval($r['down_time']));
}
?>

<div class="table-responsive">
    <table class="table table-bordered table-hover table-striped table-sm text-center" id="printed_table">
        <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
            <tr>
                <th class="align-middle">#</th>
                <th class="align-middle">Edit</th>
                <th class="align-middle">Date</th>
                <th class="align-middle">Dept</th>
                <th class="align-middle">M/C</th>
                <th class="align-middle text-left">Specification (Inlet &rarr; Outlet)</th>
                <th class="align-middle">Grade</th>
                <th class="align-middle">Shift</th>
                <th class="align-middle">Operator</th>
                <th class="align-middle">Helper</th>
                <th class="align-middle">Shift Hours</th>
                <th class="align-middle">Down Time (Hrs)</th>
                <th class="align-middle">Down Reason</th>
                <th class="align-middle">Coils Produced</th>
                <th class="align-middle">Weight (Kgs)</th>
                <th class="align-middle">Remarks</th>
            </tr>
        </thead>
        <tbody>
		    <?php 
            $i=1;
            foreach($res2 as $r)
            {
                $entry_date = isset($r['entry_date']) ? $this->Base->change_date_dmy($r['entry_date']) : '';
                $run_hours = floatval($r['shift_hours']) - floatval($r['down_time']);
                ?>
                <tr>
                    <td class="align-middle"><?php echo $i;?>.</td>
                    <td class="align-middle">
                        <a href="<?php echo base_url(); ?>index.php/Welcome/home?Production/add/<?php echo $r['production_id']; ?>" class="btn btn-warning btn-sm" title="Edit Entry">
                            <i class="nav-icon i-Pen-2"></i> Edit
                        </a>
                    </td>
                    <td class="align-middle"><?php echo $entry_date;?></td>
                    <td class="align-middle"><?php echo isset($r['dept_name']) ? $r['dept_name'] : '';?></td>
                    <td class="align-middle font-weight-bold text-dark"><?php echo isset($r['mc_name']) ? $r['mc_name'] : '';?></td>
                    <td class="align-middle text-left font-weight-bold text-dark">
                        <?php echo $r['in_product_name']; ?> (&empty; <?php echo $r['in_size']; ?>) &rarr; <?php echo $r['out_product_name']; ?> (&empty; <?php echo $r['out_size']; ?>)
                    </td>
                    <td class="align-middle font-weight-bold text-muted"><?php echo isset($r['grade_name']) ? $r['grade_name'] : '';?></td>
                    <td class="align-middle">
                        <span class="badge badge-light px-2 py-1" style="font-weight: bold; font-size: 12px;"><?php echo $r['shift']; ?></span>
                    </td>
                    <td class="align-middle"><?php echo $r['op_name1'];?></td>
                    <td class="align-middle"><?php echo $r['op_name2'];?></td>
                    <td class="align-middle"><?php echo number_format($r['shift_hours'], 1);?></td>
                    <td class="align-middle text-danger font-weight-bold"><?php echo number_format($r['down_time'], 1);?></td>
                    <td class="align-middle text-muted" style="font-size: 11px;"><?php echo $r['down_reason'];?></td>
                    <td class="align-middle font-weight-bold text-primary"><?php echo number_format($r['no_of_spools']);?></td>
                    <td class="align-middle font-weight-bold text-dark"><?php echo number_format($r['total_qty'], 2);?></td>
                    <td class="align-middle text-muted" style="font-size: 11px;"><?php echo $r['remarks'];?></td>
                </tr>
            <?php
            $i++; 
            }
            ?>
            <tr style="background-color: #cbd5e1 !important; font-weight: bold; border-top: 3px solid #64748b;">
                <td class="align-middle" style="color: #0f172a !important; font-weight: bold;">TOTAL</td>
                <td colspan="9" style="color: #0f172a !important; font-weight: bold;"></td>
                <td class="align-middle font-weight-bold"><?php echo number_format($total_running_sum + $total_down_sum, 1); ?> Hrs</td>
                <td class="align-middle text-danger font-weight-bold"><?php echo number_format($total_down_sum, 1); ?> Hrs</td>
                <td></td>
                <td class="align-middle text-primary font-weight-bold"><?php echo number_format($total_spools_sum); ?> Coils</td>
                <td class="align-middle text-dark font-weight-bold" style="color: #0f172a !important; font-weight: bold;"><?php echo number_format($total_qty_sum, 2); ?> Kgs</td>
                <td></td>
            </tr>            
        </tbody>
    </table>
</div>

<style>
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>