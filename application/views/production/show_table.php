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
                <th class="align-middle" style="width: 100px;">Action</th>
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
                        <div class="d-flex flex-column align-items-center justify-content-center" style="gap: 4px;">
                            <a href="<?php echo base_url(); ?>index.php/Welcome/home?Production/add/<?php echo $r['production_id']; ?>" class="btn btn-warning btn-sm btn-block text-11 py-1" style="font-weight: bold; width: 85px;" title="Edit Entry">
                                <i class="nav-icon i-Pen-2 mr-1"></i> Edit
                            </a>
                            <button type="button" class="btn btn-primary btn-sm btn-block text-11 py-1" style="font-weight: bold; width: 85px;" onclick="openQcModal(<?php echo $r['production_id']; ?>, '<?php echo isset($r['mc_name']) ? $r['mc_name'] : ''; ?>', '<?php echo $entry_date; ?>', <?php echo $r['no_of_spools']; ?>)">
                                <i class="nav-icon i-Filter-Clipboard mr-1"></i> QC Check
                            </button>
                        </div>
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
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>