<?php 
  $entry_date = isset($res2[0]['entry_date']) ? $this->Base->change_date_dmy($res2[0]['entry_date']) : date('d-m-Y');
  $plan_id = isset($res2[0]['plan_id']) ? $res2[0]['plan_id'] : '';
  $shift = isset($res2[0]['shift']) ? $res2[0]['shift'] : 'A';
  $operator_id = isset($res2[0]['operator_id']) ? $res2[0]['operator_id'] : '';
  $helper_id = isset($res2[0]['helper_id']) ? $res2[0]['helper_id'] : '';
  $shift_hours = isset($res2[0]['shift_hours']) ? $res2[0]['shift_hours'] : '12';
  $down_time = isset($res2[0]['down_time']) ? $res2[0]['down_time'] : '0.00';
  $down_reason = isset($res2[0]['down_reason']) ? $res2[0]['down_reason'] : '';
  $total_qty = isset($res2[0]['total_qty']) ? $res2[0]['total_qty'] : '0.00';
  $no_of_spools = isset($res2[0]['no_of_spools']) ? $res2[0]['no_of_spools'] : '0';
  $remarks = isset($res2[0]['remarks']) ? $res2[0]['remarks'] : '';
  
  $selected_mc_id = isset($res2[0]['mc_id']) ? $res2[0]['mc_id'] : '';
?>  

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-4">
        <h1>Redesigned Single Shift Production Entry</h1>
        <ul>
            <li>Production</li>
            <li>New Production Entry</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>
    
    <div class="row">
        <!-- Main Form -->
        <div class="col-md-7">
            <div class="card mb-4 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title text-primary"><i class="i-Edit mr-2"></i>Log Production</h5>
                    
                    <form id="production_entry_form">
                        <input type="hidden" id="entry_id" value="<?php if(isset($res2[0]['entry_id'])) echo $res2[0]['entry_id'];?>">
                        
                        <div class="form-row">
                            <!-- Date & Shift -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Production Date</label>
                                <input type="text" class="form-control" id="entry_date" required autocomplete="off" value="<?php echo $entry_date; ?>">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Shift</label>
                                <select class="form-control" id="shift" required>
                                    <option <?php if($shift == 'A') echo 'selected'; ?> value="A">Shift A</option>
                                    <option <?php if($shift == 'B') echo 'selected'; ?> value="B">Shift B</option>
                                </select>
                            </div>

                            <!-- Machine Select -->
                            <div class="col-md-12 mb-3">
                                <label class="font-weight-bold">Select Machine</label>
                                <select class="form-control" id="mc_no" required onChange="fetchMachineActivePlan(this.value)">
                                    <option value="">Select Machine</option>
                                    <?php foreach($machines as $m) { ?>
                                        <option <?php if($selected_mc_id == $m['mc_id']) echo 'selected'; ?> value="<?php echo $m['mc_id']; ?>"><?php echo $m['mname']; ?></option>
                                    <?php } ?>
                                </select>
                            </div>

                            <!-- Plan Select -->
                            <div class="col-md-12 mb-3">
                                <label class="font-weight-bold text-primary">Select Production Plan <span class="text-danger">*</span></label>
                                <select class="form-control" id="entry_plan_id" required onChange="loadSelectedPlanDetails(this.value)">
                                    <option value="">Select Plan</option>
                                    <?php foreach($active_plans as $ap) { 
                                         $code = $ap['plan_code'] ? $ap['plan_code'] : ('Plan #' . $ap['plan_id']);
                                         $display_text = $code . " | " . $ap['in_name'] . " &rarr; " . $ap['out_name'] . " (" . $ap['gname'] . ") - Qty: " . $ap['target_qty'] . " Kg - Machine: " . $ap['mname'];
                                    ?>
                                        <option <?php if($plan_id == $ap['plan_id']) echo 'selected'; ?> value="<?php echo $ap['plan_id']; ?>"><?php echo $display_text; ?></option>
                                    <?php } ?>
                                </select>
                            </div>

                            <!-- Operator & Helper -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Operator Name</label>
                                <input type="text" class="form-control" id="operator_id" placeholder="Search Operator" onKeyUp="op_search(this.id)" value="<?php echo $operator_id; ?>">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Helper Name</label>
                                <input type="text" class="form-control" id="helper_id" placeholder="Search Helper" onKeyUp="op_search(this.id)" value="<?php echo $helper_id; ?>">
                            </div>

                            <!-- Shift Hours & Downtime -->
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Shift Hours</label>
                                <input type="number" step="any" class="form-control" id="shift_hours" required value="<?php echo $shift_hours; ?>">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Down Time (Hrs)</label>
                                <input type="number" step="any" class="form-control" id="down_time" value="<?php echo $down_time; ?>">
                            </div>

                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Down Reason</label>
                                <input type="text" class="form-control" id="down_reason" placeholder="Reason" value="<?php echo $down_reason; ?>">
                            </div>

                            <!-- Spools Count -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold text-danger">No. of Coils/Spools Produced <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="no_of_spools" required placeholder="Enter Spools count" value="<?php echo $no_of_spools; ?>" onKeyup="generateSpoolDetails(this.value)" onChange="generateSpoolDetails(this.value)">
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Total Weight (Kgs)</label>
                                <input type="number" step="any" class="form-control" id="total_qty" readonly value="<?php echo $total_qty; ?>">
                            </div>

                            <!-- Remarks -->
                            <div class="col-md-12 mb-3">
                                <label class="font-weight-bold">Remarks</label>
                                <input type="text" class="form-control" id="remarks" value="<?php echo $remarks; ?>">
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Plan Info Column -->
        <div class="col-md-5">
            <div class="card mb-4 shadow-sm border-primary">
                <div class="card-header bg-primary text-white font-weight-bold"><i class="i-Information mr-2"></i>Active Running Plan</div>
                <div class="card-body bg-light" id="active_plan_info_box">
                    <div class="text-center text-muted italic p-4">Please select a machine to load its active plan.</div>
                </div>
            </div>
        </div>

        <!-- Spool Quality Details Section (Dynamically Generated) -->
        <div class="col-md-12">
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-success text-white font-weight-bold"><i class="i-Filter-Clipboard mr-2"></i>Spool Quality & Quality Control (QC) Specs</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped text-center" id="spool_details_table">
                            <thead>
                                <tr class="table-secondary">
                                    <th style="width: 80px;">Spool #</th>
                                    <th>Actual Size</th>
                                    <th>Weight (Kgs) <span class="text-danger">*</span></th>
                                    <th>Tolerance</th>
                                    <th>Surface Option</th>
                                    <th>UTS</th>
                                    <th>Breaking Load</th>
                                    <th>Status (Pass/Fail)</th>
                                </tr>
                            </thead>
                            <tbody id="spool_details_tbody">
                                <?php 
                                if (!empty($spools)) {
                                    $idx = 0;
                                    foreach($spools as $s) {
                                ?>
                                    <tr>
                                        <td class="align-middle font-weight-bold"><?php echo $s['spool_no']; ?><input type="hidden" name="spool_no[]" value="<?php echo $s['spool_no']; ?>"></td>
                                        <td><input type="text" class="form-control form-control-sm" name="actual_size[]" value="<?php echo $s['actual_size']; ?>"></td>
                                        <td><input type="number" step="any" class="form-control form-control-sm spool-weight-input" name="spool_weight[]" required value="<?php echo $s['weight']; ?>" onKeyup="calculateSumWeight()"></td>
                                        <td><input type="text" class="form-control form-control-sm" name="tolerance[]" value="<?php echo $s['tolerance']; ?>"></td>
                                        <td><input type="text" class="form-control form-control-sm" name="surface[]" value="<?php echo $s['surface']; ?>"></td>
                                        <td><input type="text" class="form-control form-control-sm" name="uts[]" value="<?php echo $s['uts']; ?>"></td>
                                        <td><input type="text" class="form-control form-control-sm" name="breaking_load[]" value="<?php echo $s['breaking_load']; ?>"></td>
                                        <td>
                                            <select class="form-control form-control-sm" name="spool_status[]">
                                                <option <?php if($s['status'] == 'Pass') echo 'selected'; ?> value="Pass">Pass</option>
                                                <option <?php if($s['status'] == 'Fail') echo 'selected'; ?> value="Fail">Fail</option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php 
                                    $idx++;
                                    } 
                                } else { ?>
                                    <tr id="empty_spool_placeholder">
                                        <td colspan="8" class="text-muted italic py-4">No coils logged yet. Enter the spools count above to populate QC records.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="col-md-12 mt-4 text-center">
                        <button type="button" class="btn btn-success btn-lg px-5" id="btn_save_production">
                            <i class="i-Yes mr-2"></i>Save Production Entry
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/production_js');?>

<script type="text/javascript">
    $(document).ready(function() {
        // If editing, load active plan immediately
        var initial_mc = $('#mc_no').val();
        if (initial_mc) {
            fetchMachineActivePlan(initial_mc);
        }
        
        $('#btn_save_production').click(function() {
            var entry_id = $('#entry_id').val();
            var plan_id = $('#entry_plan_id').val();
            var entry_date = $('#entry_date').val();
            var shift = $('#shift').val();
            var mc_id = $('#mc_no').val();
            var operator_id = $('#operator_id').val();
            var helper_id = $('#helper_id').val();
            var shift_hours = $('#shift_hours').val();
            var down_time = $('#down_time').val();
            var down_reason = $('#down_reason').val();
            var remarks = $('#remarks').val();
            
            if (!plan_id) {
                alert("Error: No active plan found or selected for this machine. You cannot log production without a plan!");
                return false;
            }

            if (!mc_id || !entry_date || !shift || !shift_hours) {
                alert("Please fill all required fields.");
                return false;
            }

            var spool_no = $("input[name='spool_no[]']").map(function(){return $(this).val();}).get();
            var actual_size = $("input[name='actual_size[]']").map(function(){return $(this).val();}).get();
            var spool_weight = $("input[name='spool_weight[]']").map(function(){return $(this).val();}).get();
            var tolerance = $("input[name='tolerance[]']").map(function(){return $(this).val();}).get();
            var surface = $("input[name='surface[]']").map(function(){return $(this).val();}).get();
            var uts = $("input[name='uts[]']").map(function(){return $(this).val();}).get();
            var breaking_load = $("input[name='breaking_load[]']").map(function(){return $(this).val();}).get();
            var spool_status = $("select[name='spool_status[]']").map(function(){return $(this).val();}).get();

            if (spool_no.length === 0) {
                alert("Please specify at least one coil/spool record.");
                return false;
            }

            $('#btn_save_production').prop('disabled', true);

            jQuery.post("<?php echo base_url().'index.php/Production/save_production_entry';?>", 
            {
                entry_id: entry_id,
                plan_id: plan_id,
                entry_date: entry_date,
                shift: shift,
                operator_id: operator_id,
                helper_id: helper_id,
                shift_hours: shift_hours,
                down_time: down_time,
                down_reason: down_reason,
                remarks: remarks,
                spool_no: spool_no,
                actual_size: actual_size,
                spool_weight: spool_weight,
                tolerance: tolerance,
                surface: surface,
                uts: uts,
                breaking_load: breaking_load,
                spool_status: spool_status
            }, 
            function(data) {
                if (data === "Success") {
                    fun_message('success', 'Success', 'Production entry logged successfully.', 'toast-bottom-right');
                    setTimeout(function() {
                        window.location.href = "<?php echo base_url().'index.php/Welcome/home?Production/list'; ?>";
                    }, 1000);
                } else {
                    alert(data);
                    $('#btn_save_production').prop('disabled', false);
                }
            });
        });
    });

    function fetchMachineActivePlan(mc_id) {
        if (!mc_id) {
            $('#active_plan_info_box').html('<div class="text-center text-muted italic p-4">Please select a machine to load its active plan.</div>');
            $('#entry_plan_id').val('');
            return;
        }

        $('#active_plan_info_box').html('<div class="text-center p-4">Fetching machine active plan...</div>');

        // Fetch details from plan list using direct DB check or controller method
        jQuery.post("<?php echo base_url().'index.php/Production/fun_machine_active_plan_details';?>", 
        {
            mc_id: mc_id
        }, 
        function(data) {
            try {
                var json = JSON.parse(data);
                if (json && json.plan_id) {
                    $('#entry_plan_id').val(json.plan_id);
                    loadSelectedPlanDetails(json.plan_id);
                } else {
                    $('#active_plan_info_box').html('<div class="alert alert-warning m-0">No active plan scheduled on this machine. Please select a plan manually from the list above.</div>');
                    $('#entry_plan_id').val('');
                }
            } catch(e) {
                $('#active_plan_info_box').html('<div class="alert alert-danger m-0">Error fetching plan details.</div>');
                $('#entry_plan_id').val('');
            }
        });
    }

    function loadSelectedPlanDetails(plan_id) {
        if (!plan_id) {
            $('#active_plan_info_box').html('<div class="text-center text-muted italic p-4">Please select a plan to view its requirements.</div>');
            return;
        }

        $('#active_plan_info_box').html('<div class="text-center p-4">Loading plan details...</div>');

        jQuery.post("<?php echo base_url().'index.php/Production/fun_plan_details';?>", 
        {
            plan_id: plan_id
        }, 
        function(data) {
            try {
                var json = JSON.parse(data);
                if (json && json.plan_id) {
                    var plan_label = json.plan_code ? json.plan_code : ('#' + json.plan_id);
                    var html = '<table class="table table-sm table-striped m-0" style="font-size: 13px;">' +
                        '<tr><td class="font-weight-bold">Plan Code:</td><td class="font-weight-bold text-success">' + plan_label + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Scheduled Machine:</td><td class="font-weight-bold text-dark">' + json.mname + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Input Wire:</td><td>' + json.in_name + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Output Wire:</td><td class="text-success font-weight-bold">' + json.out_name + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Grade:</td><td>' + json.gname + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Target Qty:</td><td>' + parseFloat(json.target_qty).toFixed(2) + ' Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold">Produced Qty:</td><td class="text-primary font-weight-bold">' + parseFloat(json.produced_qty).toFixed(2) + ' Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold">Speed Config:</td><td>' + json.target_speed + ' kg/hr</td></tr>' +
                        '<tr><td class="font-weight-bold">Customer:</td><td>' + (json.customer_name || '-') + '</td></tr>' +
                        '<tr><td class="font-weight-bold">UTS Specs:</td><td>' + (json.uts_req || '-') + '</td></tr>' +
                        '<tr><td class="font-weight-bold">Breaking Load:</td><td>' + (json.breaking_load_req || '-') + '</td></tr>' +
                        '</table>';
                    $('#active_plan_info_box').html(html);
                } else {
                    $('#active_plan_info_box').html('<div class="alert alert-danger m-0">Plan details not found.</div>');
                }
            } catch(e) {
                $('#active_plan_info_box').html('<div class="alert alert-danger m-0">Error parsing plan details.</div>');
            }
        });
    }

    function generateSpoolDetails(count) {
        var qty = parseInt(count) || 0;
        var tbody = $('#spool_details_tbody');
        
        if (qty <= 0) {
            tbody.html('<tr id="empty_spool_placeholder"><td colspan="8" class="text-muted italic py-4">No coils logged yet. Enter the spools count above to populate QC records.</td></tr>');
            $('#total_qty').val('0.00');
            return;
        }

        // Get count of existing rows if editing or already entered
        var existing_rows = tbody.find('tr:not(#empty_spool_placeholder)');
        if (existing_rows.length == qty) {
            return; // Already generated same amount
        }

        $('#empty_spool_placeholder').remove();
        
        var html = '';
        for (var i = 1; i <= qty; i++) {
            var default_weight = '';
            var default_size = '';
            
            // Try to keep previous values if they exist
            var prev_row = existing_rows.eq(i-1);
            if (prev_row.length > 0) {
                default_weight = prev_row.find("input[name='spool_weight[]']").val() || '';
                default_size = prev_row.find("input[name='actual_size[]']").val() || '';
            }

            html += '<tr>' +
                '<td class="align-middle font-weight-bold">' + i + '<input type="hidden" name="spool_no[]" value="' + i + '"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="actual_size[]" value="' + default_size + '" placeholder="e.g. 0.37"></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm spool-weight-input" name="spool_weight[]" required value="' + default_weight + '" onKeyup="calculateSumWeight()"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="tolerance[]" placeholder="+/- 0.01"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="surface[]" placeholder="Clean/Bright"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="uts[]" placeholder="UTS"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="breaking_load[]" placeholder="Breaking Load"></td>' +
                '<td>' +
                    '<select class="form-control form-control-sm" name="spool_status[]">' +
                        '<option value="Pass">Pass</option>' +
                        '<option value="Fail">Fail</option>' +
                    '</select>' +
                '</td>' +
                '</tr>';
        }
        tbody.html(html);
        calculateSumWeight();
    }

    function calculateSumWeight() {
        var total = 0;
        $('.spool-weight-input').each(function() {
            var val = parseFloat($(this).val()) || 0;
            total += val;
        });
        $('#total_qty').val(total.toFixed(2));
    }
</script>