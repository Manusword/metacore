<?php
$total_qty_sum = 0;
$total_spools_sum = 0;
$total_down_sum = 0;
$total_running_sum = 0;
$total_eff_sum = 0;
$eff_count = 0;

$size_summary = [];
$grade_summary = [];
$customer_summary = [];
$dia_summary = [];
$shift_summary = [];
$down_reason_summary = [];

$operator_efficiency = [];
$machine_efficiency = [];

foreach($res2 as $r) {
    $coils = intval($r['no_of_spools']);
    $weight = floatval($r['total_qty']);
    $down = floatval($r['down_time']);
    $eff = floatval($r['eff_per']);

    if (isset($r['total_qty'])) $total_qty_sum += $weight;
    if (isset($r['no_of_spools'])) $total_spools_sum += $coils;
    if (isset($r['down_time'])) $total_down_sum += $down;
    if (isset($r['shift_hours'])) $total_running_sum += (floatval($r['shift_hours']) - $down);
    if (isset($r['eff_per'])) {
        $total_eff_sum += $eff;
        $eff_count++;
    }

    // Size-wise
    $size = !empty($r['out_size']) ? $r['out_size'] : 'N/A';
    if (!isset($size_summary[$size])) {
        $size_summary[$size] = ['coils' => 0, 'weight' => 0];
    }
    $size_summary[$size]['coils'] += $coils;
    $size_summary[$size]['weight'] += $weight;
    
    // Grade-wise
    $grade_name = !empty($r['grade_name']) ? $r['grade_name'] : 'N/A';
    if (!isset($grade_summary[$grade_name])) {
        $grade_summary[$grade_name] = ['coils' => 0, 'weight' => 0];
    }
    $grade_summary[$grade_name]['coils'] += $coils;
    $grade_summary[$grade_name]['weight'] += $weight;

    // Customer-wise
    $cust = !empty($r['customer_name']) ? $r['customer_name'] : 'N/A';
    if (!isset($customer_summary[$cust])) {
        $customer_summary[$cust] = ['coils' => 0, 'weight' => 0];
    }
    $customer_summary[$cust]['coils'] += $coils;
    $customer_summary[$cust]['weight'] += $weight;

    // Dia-wise
    $dia_val = !empty($r['dia']) ? $r['dia'] : 'N/A';
    if (!isset($dia_summary[$dia_val])) {
        $dia_summary[$dia_val] = ['coils' => 0, 'weight' => 0];
    }
    $dia_summary[$dia_val]['coils'] += $coils;
    $dia_summary[$dia_val]['weight'] += $weight;

    // Shift-wise
    $shift_val = !empty($r['shift']) ? $r['shift'] : 'N/A';
    if (!isset($shift_summary[$shift_val])) {
        $shift_summary[$shift_val] = ['coils' => 0, 'weight' => 0, 'down' => 0];
    }
    $shift_summary[$shift_val]['coils'] += $coils;
    $shift_summary[$shift_val]['weight'] += $weight;
    $shift_summary[$shift_val]['down'] += $down;

    // Downtime-wise
    $down_r = !empty($r['down_reason']) ? $r['down_reason'] : 'None';
    if ($down > 0) {
        if (!isset($down_reason_summary[$down_r])) {
            $down_reason_summary[$down_r] = 0;
        }
        $down_reason_summary[$down_r] += $down;
    }

    // Operator-wise
    $op = !empty($r['op_fullname1']) ? $r['op_fullname1'] : (!empty($r['op_name1']) ? $r['op_name1'] : 'N/A');
    if (!isset($operator_efficiency[$op])) {
        $operator_efficiency[$op] = ['coils' => 0, 'weight' => 0, 'eff_sum' => 0, 'count' => 0];
    }
    $operator_efficiency[$op]['coils'] += $coils;
    $operator_efficiency[$op]['weight'] += $weight;
    $operator_efficiency[$op]['eff_sum'] += $eff;
    $operator_efficiency[$op]['count']++;

    // Machine-wise
    $mc = !empty($r['mc_name']) ? $r['mc_name'] : 'N/A';
    if (!isset($machine_efficiency[$mc])) {
        $machine_efficiency[$mc] = ['coils' => 0, 'weight' => 0, 'eff_sum' => 0, 'count' => 0];
    }
    $machine_efficiency[$mc]['coils'] += $coils;
    $machine_efficiency[$mc]['weight'] += $weight;
    $machine_efficiency[$mc]['eff_sum'] += $eff;
    $machine_efficiency[$mc]['count']++;
}

$avg_eff_sum = ($eff_count > 0) ? ($total_eff_sum / $eff_count) : 0;
?>

<div class="table-responsive">
    <table class="table table-dark table-striped mb-0 text-white text-center" id="printed_table" style="background-color: #333333 !important; font-size: 11px !important; border: 1px solid #444444 !important;">
        <thead>
            <tr style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important;">
                <th class="border-0 align-middle py-3">#</th>
                <th class="border-0 align-middle py-3" style="width: 100px;">Action</th>
                <th class="border-0 align-middle py-3">Date</th>
                <th class="border-0 align-middle py-3">Dept</th>
                <th class="border-0 align-middle py-3">M/C</th>
                <th class="border-0 align-middle py-3 text-left">Specification (Inlet &rarr; Outlet)</th>
                <th class="border-0 align-middle py-3">Grade</th>
                <th class="border-0 align-middle py-3">Shift</th>
                <th class="border-0 align-middle py-3">Operator</th>
                <th class="border-0 align-middle py-3">Helper</th>
                <th class="border-0 align-middle py-3 text-right">Shift Hours</th>
                <th class="border-0 align-middle py-3 text-right">Down Time (Hrs)</th>
                <th class="border-0 align-middle py-3">Down Reason</th>
                <th class="border-0 align-middle py-3 text-right">Coils Produced</th>
                <th class="border-0 align-middle py-3 text-right">Weight (Kgs)</th>
                <th class="border-0 align-middle py-3 text-right">Eff (%)</th>
                <th class="border-0 align-middle py-3">Remarks</th>
            </tr>
        </thead>
        <tbody>
		    <?php 
            $i=1;
            foreach($res2 as $r)
            {
                $entry_date = isset($r['entry_date']) ? $this->Base->change_date_dmy($r['entry_date']) : '';
                $run_hours = floatval($r['shift_hours']) - floatval($r['down_time']);
                $has_qc = (!empty($r['qc_count']) && intval($r['qc_count']) > 0);
                $op_display = !empty($r['op_fullname1']) ? $r['op_fullname1'] : (!empty($r['op_name1']) ? $r['op_name1'] : '-');
                $hl_display = !empty($r['op_fullname2']) ? $r['op_fullname2'] : (!empty($r['op_name2']) ? $r['op_name2'] : '-');
                ?>
                <tr style="border-bottom: 1px solid #444444 !important;">
                    <td class="align-middle py-2"><?php echo $i;?>.</td>
                    <td class="align-middle py-2">
                        <div class="d-flex flex-column align-items-center justify-content-center" style="gap: 4px;">
                            <a href="<?php echo base_url(); ?>index.php/Welcome/home?Production/add/<?php echo $r['production_id']; ?>" class="btn btn-warning btn-sm btn-block text-10 py-1 font-weight-bold text-white" style="width: 85px;" title="Edit Entry">
                                <i class="i-Pen-2 mr-1"></i> Edit
                            </a>
                            <button type="button" id="qc_btn_<?php echo $r['production_id']; ?>" class="btn <?php echo $has_qc ? 'btn-success' : 'btn-info'; ?> btn-sm btn-block text-10 py-1 font-weight-bold text-white" style="width: 85px;" onclick="openQcModal(<?php echo $r['production_id']; ?>, '<?php echo isset($r['mc_name']) ? $r['mc_name'] : ''; ?>', '<?php echo $entry_date; ?>', <?php echo $r['no_of_spools']; ?>)">
                                <i class="i-Filter-Clipboard mr-1"></i> QC Check
                            </button>
                        </div>
                    </td>
                    <td class="align-middle py-2" style="color: #cbd5e1 !important;"><?php echo $entry_date;?></td>
                    <td class="align-middle py-2" style="color: #cbd5e1 !important;"><?php echo isset($r['dept_name']) ? $r['dept_name'] : '';?></td>
                    <td class="align-middle py-2 font-weight-bold text-white"><?php echo isset($r['mc_name']) ? $r['mc_name'] : '';?></td>
                    <td class="align-middle py-2 text-left font-weight-bold text-white">
                        <span style="color: #60a5fa !important;"><?php echo $r['in_product_name']; ?></span> (&empty; <?php echo $r['in_size']; ?>) 
                        &rarr; 
                        <span style="color: #4dfa73 !important;"><?php echo $r['out_product_name']; ?></span> (&empty; <?php echo $r['out_size']; ?>)
                    </td>
                    <td class="align-middle py-2 font-weight-bold" style="color: #cbd5e1 !important;"><?php echo isset($r['grade_name']) ? $r['grade_name'] : '';?></td>
                    <td class="align-middle py-2">
                        <span class="badge font-weight-bold text-10 px-2 py-1" style="background-color: #222222 !important; color: #f8fafc !important; border: 1px solid #555555 !important;"><?php echo $r['shift']; ?></span>
                    </td>
                    <td class="align-middle py-2" style="color: #cbd5e1 !important;"><?php echo $op_display;?></td>
                    <td class="align-middle py-2" style="color: #cbd5e1 !important;"><?php echo $hl_display;?></td>
                    <td class="align-middle py-2 text-right" style="color: #cbd5e1 !important;"><?php echo number_format($r['shift_hours'], 1);?></td>
                    <td class="align-middle py-2 text-right font-weight-bold" style="color: #ff6b6b !important;"><?php echo number_format($r['down_time'], 1);?></td>
                    <td class="align-middle py-2 text-muted" style="font-size: 10px;"><?php echo $r['down_reason'];?></td>
                    <td class="align-middle py-2 text-right font-weight-bold" style="color: #38bdf8 !important;"><?php echo number_format($coils);?></td>
                    <td class="align-middle py-2 text-right font-weight-bold" style="color: #ffffff !important;"><?php echo number_format($weight, 2);?></td>
                    <td class="align-middle py-2 text-right font-weight-bold" style="color: #a78bfa !important;"><?php echo number_format($eff, 2);?>%</td>
                    <td class="align-middle py-2 text-muted" style="font-size: 10px;"><?php echo $r['remarks'];?></td>
                </tr>
            <?php
            $i++; 
            }
            ?>
            <tr style="background-color: #0f172a !important; font-weight: bold; border-top: 2px solid #475569 !important;">
                <td class="align-middle py-2 text-white" style="font-weight: bold;">TOTAL</td>
                <td colspan="9" style="color: #ffffff !important; font-weight: bold;"></td>
                <td class="align-middle py-2 text-right font-weight-bold" style="color: #ffffff !important;"><?php echo number_format($total_running_sum + $total_down_sum, 1); ?> Hrs</td>
                <td class="align-middle py-2 text-right font-weight-bold" style="color: #ff6b6b !important;"><?php echo number_format($total_down_sum, 1); ?> Hrs</td>
                <td></td>
                <td class="align-middle py-2 text-right font-weight-bold" style="color: #38bdf8 !important;"><?php echo number_format($total_spools_sum); ?> Coils</td>
                <td class="align-middle py-2 text-right font-weight-bold" style="color: #ffffff !important;"><?php echo number_format($total_qty_sum, 2); ?> Kgs</td>
                <td class="align-middle py-2 text-right font-weight-bold" style="color: #a78bfa !important;">Avg: <?php echo number_format($avg_eff_sum, 2); ?>%</td>
                <td></td>
            </tr>            
        </tbody>
    </table>
</div>

<!-- Aggregated Summary Section -->
<div class="row mt-4">
    <!-- Col 1: Size & Grade Summary -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm" style="background-color: #222222 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header py-2" style="background-color: #1a1a1a !important; border-bottom: 1px solid #444444 !important;">
                <h6 class="font-weight-bold m-0 text-white" style="font-size: 12px; color: #ffffff !important;"><i class="i-Bar-Chart mr-2 text-primary"></i>Size & Grade Summary</h6>
            </div>
            <div class="card-body p-2" style="max-height: 250px; overflow-y: auto;">
                <table class="table table-sm table-dark table-striped mb-0 text-white" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-right">Coils</th>
                            <th class="text-right">Weight (Kgs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Size-wise -->
                        <tr class="font-weight-bold bg-dark text-primary">
                            <td colspan="3">SIZE SUMMARY</td>
                        </tr>
                        <?php foreach ($size_summary as $sz => $vals) { ?>
                            <tr>
                                <td>&empty; <?php echo $sz; ?> MM</td>
                                <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                            </tr>
                        <?php } ?>
                        <!-- Grade-wise -->
                        <tr class="font-weight-bold bg-dark text-success">
                            <td colspan="3">GRADE SUMMARY</td>
                        </tr>
                        <?php foreach ($grade_summary as $gr => $vals) { ?>
                            <tr>
                                <td>Grade <?php echo $gr; ?></td>
                                <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Col 2: Customer & Dia Summary -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm" style="background-color: #222222 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header py-2" style="background-color: #1a1a1a !important; border-bottom: 1px solid #444444 !important;">
                <h6 class="font-weight-bold m-0 text-white" style="font-size: 12px; color: #ffffff !important;"><i class="i-Administrator mr-2 text-success"></i>Customer & Dia Summary</h6>
            </div>
            <div class="card-body p-2" style="max-height: 250px; overflow-y: auto;">
                <table class="table table-sm table-dark table-striped mb-0 text-white" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-right">Coils</th>
                            <th class="text-right">Weight (Kgs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Customer-wise -->
                        <tr class="font-weight-bold bg-dark text-info">
                            <td colspan="3">CUSTOMER SUMMARY</td>
                        </tr>
                        <?php foreach ($customer_summary as $cust => $vals) { ?>
                            <tr>
                                <td><?php echo $cust; ?></td>
                                <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                            </tr>
                        <?php } ?>
                        <!-- Dia-wise -->
                        <tr class="font-weight-bold bg-dark text-warning">
                            <td colspan="3">DIA SUMMARY</td>
                        </tr>
                        <?php foreach ($dia_summary as $dia_val => $vals) { ?>
                            <tr>
                                <td>Dia <?php echo $dia_val; ?></td>
                                <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Col 3: Shift & Downtime Analytics -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm" style="background-color: #222222 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header py-2" style="background-color: #1a1a1a !important; border-bottom: 1px solid #444444 !important;">
                <h6 class="font-weight-bold m-0 text-white" style="font-size: 12px; color: #ffffff !important;"><i class="i-Gear mr-2 text-warning"></i>Shift & Downtime Analytics</h6>
            </div>
            <div class="card-body p-2" style="max-height: 250px; overflow-y: auto;">
                <table class="table table-sm table-dark table-striped mb-0 text-white" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th class="text-right">Coils</th>
                            <th class="text-right">Weight (Kgs)</th>
                            <th class="text-right">Down (Hrs)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Shift-wise -->
                        <tr class="font-weight-bold bg-dark text-danger">
                            <td colspan="4">SHIFT ANALYTICS</td>
                        </tr>
                        <?php foreach ($shift_summary as $sh => $vals) { ?>
                            <tr>
                                <td>Shift <?php echo $sh; ?></td>
                                <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                                <td class="text-right text-danger"><?php echo number_format($vals['down'], 1); ?></td>
                            </tr>
                        <?php } ?>
                        <!-- Downtime reasons -->
                        <tr class="font-weight-bold bg-dark text-secondary">
                            <td colspan="4">DOWNTIME REASONS</td>
                        </tr>
                        <?php if (!empty($down_reason_summary)) { 
                            foreach ($down_reason_summary as $reason => $hours) { ?>
                                <tr>
                                    <td colspan="3"><?php echo $reason; ?></td>
                                    <td class="text-right text-danger"><?php echo number_format($hours, 1); ?></td>
                                </tr>
                            <?php } 
                        } else { ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No downtime recorded</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Operator Performance & Machine Performance summaries -->
<div class="row mt-3">
    <!-- Operator Performance Summary Table -->
    <div class="col-md-6 mb-3">
        <div class="card shadow-sm" style="background-color: #222222 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header py-2" style="background-color: #1a1a1a !important; border-bottom: 1px solid #444444 !important;">
                <h6 class="font-weight-bold m-0 text-white" style="font-size: 12px; color: #ffffff !important;"><i class="i-Administrator mr-2 text-primary"></i>Operator Performance Summary</h6>
            </div>
            <div class="card-body p-2" style="max-height: 250px; overflow-y: auto;">
                <table class="table table-sm table-dark table-striped mb-0 text-white" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th>Operator Name</th>
                            <th class="text-right">Coils</th>
                            <th class="text-right">Weight (Kgs)</th>
                            <th class="text-right">Avg Efficiency (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($operator_efficiency)) {
                            foreach ($operator_efficiency as $op_name => $vals) { 
                                $avg_op_eff = ($vals['count'] > 0) ? ($vals['eff_sum'] / $vals['count']) : 0;
                                ?>
                                <tr>
                                    <td><?php echo $op_name; ?></td>
                                    <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                    <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                                    <td class="text-right font-weight-bold text-success"><?php echo number_format($avg_op_eff, 2); ?>%</td>
                                </tr>
                            <?php } 
                        } else { ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No operator records</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Machine Performance Summary Table -->
    <div class="col-md-6 mb-3">
        <div class="card shadow-sm" style="background-color: #222222 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
            <div class="card-header py-2" style="background-color: #1a1a1a !important; border-bottom: 1px solid #444444 !important;">
                <h6 class="font-weight-bold m-0 text-white" style="font-size: 12px; color: #ffffff !important;"><i class="i-Gear mr-2 text-success"></i>Machine Performance Summary</h6>
            </div>
            <div class="card-body p-2" style="max-height: 250px; overflow-y: auto;">
                <table class="table table-sm table-dark table-striped mb-0 text-white" style="font-size: 11px;">
                    <thead>
                        <tr>
                            <th>Machine Name</th>
                            <th class="text-right">Coils</th>
                            <th class="text-right">Weight (Kgs)</th>
                            <th class="text-right">Avg Efficiency (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($machine_efficiency)) {
                            foreach ($machine_efficiency as $mc_name => $vals) { 
                                $avg_mc_eff = ($vals['count'] > 0) ? ($vals['eff_sum'] / $vals['count']) : 0;
                                ?>
                                <tr>
                                    <td><?php echo $mc_name; ?></td>
                                    <td class="text-right"><?php echo number_format($vals['coils']); ?></td>
                                    <td class="text-right"><?php echo number_format($vals['weight'], 2); ?></td>
                                    <td class="text-right font-weight-bold text-success"><?php echo number_format($avg_mc_eff, 2); ?>%</td>
                                </tr>
                            <?php } 
                        } else { ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted">No machine records</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- QC Check Modal -->
<div class="modal fade" id="qcCheckModal" tabindex="-1" role="dialog" aria-labelledby="qcCheckModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content" style="background-color: #1e1e1e !important; color: #cbd5e1 !important; border: 1px solid #444444 !important;">
            <div class="modal-header" style="background-color: #121212 !important; border-bottom: 1px solid #444444 !important;">
                <h5 class="modal-title font-weight-bold text-white" id="qcCheckModalLabel">
                    <i class="i-Filter-Clipboard mr-2 text-success"></i>Spool Quality & Quality Control (QC) Specs
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-3 p-2 rounded" style="background-color: #2c2c2c !important; border: 1px solid #444444 !important;">
                    <div class="row text-12 font-weight-bold text-white">
                        <div class="col-md-4">
                            <span class="text-muted">Machine:</span> <span id="qc_mc_name" class="ml-1">-</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted">Production Date:</span> <span id="qc_entry_date" class="ml-1">-</span>
                        </div>
                        <div class="col-md-4">
                            <span class="text-muted font-weight-bold" style="color: #fda4af !important;">Total Spools / Coils:</span> <span id="qc_spools_count" class="ml-1 text-primary font-weight-bold">-</span>
                        </div>
                    </div>
                </div>
                
                <div id="qc_modal_spools_container">
                    <div class="text-center py-5">
                        <i class="i-Loading mr-2" style="font-size: 24px;"></i> Loading spool rows...
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background-color: #121212 !important; border-top: 1px solid #444444 !important;">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success px-4" id="btn_save_qc_modal" onclick="saveQcSpools()">
                    <i class="i-Yes mr-2"></i>Save QC Specs
                </button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    function openQcModal(entryId, mcName, entryDate, noOfSpools) {
        $('#qc_mc_name').text(mcName);
        $('#qc_entry_date').text(entryDate);
        $('#qc_spools_count').text(noOfSpools);
        $('#btn_save_qc_modal').prop('disabled', false);
        
        $('#qc_modal_spools_container').html('<div class="text-center py-5" style="color: #cbd5e1 !important;"><i class="i-Loading mr-2" style="font-size: 24px;"></i> Loading spool rows...</div>');
        $('#qcCheckModal').modal('show');
        
        jQuery.post("<?php echo base_url().'index.php/Production/qc_get_spools';?>",
        {
            entry_id: entryId
        },
        function(data) {
            $('#qc_modal_spools_container').html(data);
        });
    }

    function saveQcSpools() {
        var form = $('#qc_spools_form');
        if (form.length === 0) return;
        
        // Form validation
        var valid = true;
        form.find('input[required]').each(function() {
            if ($(this).val().trim() === '') {
                $(this).focus();
                alert("Please fill all required fields marked with *");
                valid = false;
                return false;
            }
        });
        
        if (!valid) return;
        
        $('#btn_save_qc_modal').prop('disabled', true);
        
        jQuery.post("<?php echo base_url().'index.php/Production/qc_save_spools';?>",
        form.serialize(),
        function(data) {
            if (data === "Success") {
                fun_message('success', 'Success', 'Quality specs saved successfully.', 'toast-bottom-right');
                
                // Reactive color change: change class from btn-info (blue) to btn-success (green)
                var entryId = form.find('input[name="qc_entry_id"]').val();
                $('#qc_btn_' + entryId).removeClass('btn-info').addClass('btn-success');
                
                setTimeout(function() {
                    $('#qcCheckModal').modal('hide');
                }, 800);
            } else {
                alert(data);
                $('#btn_save_qc_modal').prop('disabled', false);
            }
        });
    }
</script>

<style>
    #printed_table td, #printed_table th {
        color: #e2e8f0 !important;
    }
    #printed_table td.text-primary, #printed_table .text-primary {
        color: #38bdf8 !important;
    }
    #printed_table td.text-danger, #printed_table .text-danger {
        color: #f87171 !important;
    }
    #printed_table td.text-success, #printed_table .text-success {
        color: #4ade80 !important;
    }
    #printed_table td.text-muted, #printed_table .text-muted {
        color: #94a3b8 !important;
    }
    #printed_table td.text-white, #printed_table .text-white {
        color: #ffffff !important;
    }
    #printed_table .text-white {
        color: #ffffff !important;
    }
    .font-weight-bold {
        font-weight: 600 !important;
    }
    
    /* Forced white colors for qcCheckModal text fields */
    #qcCheckModal .modal-title {
        color: #ffffff !important;
    }
    #qcCheckModal .modal-header h5 {
        color: #ffffff !important;
    }
    #qcCheckModal .text-muted {
        color: #cbd5e1 !important;
    }
    #qc_mc_name, #qc_entry_date {
        color: #60a5fa !important;
        font-weight: bold !important;
    }
    #qc_spools_count {
        color: #4dfa73 !important;
        font-weight: bold !important;
    }
    
    /* Force Modal XL dialog to actually be XL (90% width) to prevent table overflow scrolls */
    #qcCheckModal .modal-dialog {
        max-width: 92% !important;
        width: 92% !important;
    }
    
    /* Keep table rows dark and prevent white backgrounds in summaries */
    .card-body table.table,
    .card-body table.table-dark {
        background-color: #222222 !important;
        color: #ffffff !important;
    }
    .card-body table.table td,
    .card-body table.table th,
    .card-body table.table-dark td,
    .card-body table.table-dark th {
        background-color: #222222 !important;
        color: #e2e8f0 !important;
        border: 1px solid #444444 !important;
    }
    .card-body table.table-dark tr.bg-dark {
        background-color: #1a1a1a !important;
    }
    .card-body table.table-dark tr.bg-dark td {
        background-color: #1a1a1a !important;
    }
</style>