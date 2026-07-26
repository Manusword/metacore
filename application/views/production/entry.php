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

<style>
.text-primary {
    color: <?php echo $this->Company->table_bg_color(); ?> !important;
}
.border-primary {
    border-color: <?php echo $this->Company->table_bg_color(); ?> !important;
}
</style>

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
                    <h5 class="card-title text-primary" id="log_production_header"><i class="i-Edit mr-2"></i>Log Production</h5>
                    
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

                            <!-- Machine Select & Speed -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Select Machine</label>
                                <select class="form-control" id="mc_no" required onChange="fetchMachineActivePlan(this.value)">
                                    <option value="">Select Machine</option>
                                    <?php foreach($machines as $m) { ?>
                                        <option <?php if($selected_mc_id == $m['mc_id']) echo 'selected'; ?> value="<?php echo $m['mc_id']; ?>"><?php echo $m['mname']; ?></option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Current Speed (Mtrs/Min)</label>
                                <input type="number" step="any" class="form-control" id="current_speed" placeholder="Enter Speed" value="<?php echo isset($res2[0]['current_speed']) ? $res2[0]['current_speed'] : ''; ?>" onkeyup="calculateProductionTarget()" onchange="calculateProductionTarget()">
                            </div>

                            <!-- Plan Specs Wrapper (Machine Ke Niche) -->
                            <div class="col-md-12 mb-3" id="form_plan_spec_wrapper" style="display: none;">
                                <div class="p-2 border rounded bg-light d-flex justify-content-between align-items-center">
                                    <span class="font-weight-bold text-dark text-12">Selected Plan Spec:</span>
                                    <span class="font-weight-bold text-success text-13" id="form_plan_spec_text">-</span>
                                </div>
                            </div>

                            <!-- Plan Select Hidden -->
                             <input type="hidden" id="entry_plan_id" value="<?php echo $plan_id; ?>">

                             <!-- Spools Count & Weight (Machine ke baad) -->
                             <div class="col-md-6 mb-3">
                                 <label class="font-weight-bold text-danger">No. of Coils/Spools Produced <span class="text-danger">*</span></label>
                                 <input type="number" class="form-control" id="no_of_spools" required placeholder="Enter Spools count" value="<?php echo $no_of_spools; ?>" onKeyup="generateSpoolDetails(this.value)" onChange="generateSpoolDetails(this.value)">
                             </div>

                             <div class="col-md-6 mb-3">
                                 <label class="font-weight-bold">Total Weight (Kgs)</label>
                                 <input type="number" step="any" class="form-control" id="total_qty" value="<?php echo $total_qty; ?>" onkeyup="updatePlanViewWeight()" onchange="updatePlanViewWeight()">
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
                             <div class="col-md-3 mb-3">
                                 <label class="font-weight-bold">Shift Hours</label>
                                 <input type="number" step="any" class="form-control" id="shift_hours" required value="<?php echo $shift_hours; ?>" onkeyup="calculateRunningHours()" onchange="calculateRunningHours()">
                             </div>

                             <div class="col-md-3 mb-3">
                                 <label class="font-weight-bold">Down Time (Hrs)</label>
                                 <input type="number" step="any" class="form-control" id="down_time" value="<?php echo $down_time; ?>" onkeyup="calculateRunningHours()" onchange="calculateRunningHours()">
                             </div>

                             <div class="col-md-3 mb-3">
                                 <label class="font-weight-bold">Machine Running Hours</label>
                                 <input type="number" step="any" class="form-control" id="machine_running_hours" readonly value="<?php echo floatval($shift_hours) - floatval($down_time); ?>">
                             </div>

                             <div class="col-md-3 mb-3">
                                 <label class="font-weight-bold">Down Reason</label>
                                 <input type="text" class="form-control" id="down_reason" placeholder="Reason" value="<?php echo $down_reason; ?>">
                             </div>

                             <!-- Production Target & Efficiency -->
                             <div class="col-md-6 mb-3">
                                 <label class="font-weight-bold">Production Target (Kgs)</label>
                                 <input type="number" step="any" class="form-control" id="production_target" readonly value="<?php echo isset($res2[0]['production_target']) ? $res2[0]['production_target'] : '0.00'; ?>">
                             </div>

                             <div class="col-md-6 mb-3">
                                 <label class="font-weight-bold">Efficiency (%)</label>
                                 <div class="input-group">
                                     <input type="number" step="any" class="form-control" id="eff_per" readonly value="<?php echo isset($res2[0]['eff_per']) ? $res2[0]['eff_per'] : '0.00'; ?>">
                                     <div class="input-group-append">
                                         <span class="input-group-text">%</span>
                                     </div>
                                 </div>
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
            <div class="card mb-4 shadow-sm" style="background-color: #333333 !important; border: 1px solid #444444 !important;">
                <div class="card-header font-weight-bold" style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; border-bottom: 1px solid #444444 !important;"><i class="i-Information mr-2"></i>Active Running Plan</div>
                <div class="card-body" id="active_plan_info_box" style="background-color: #333333 !important; color: #cbd5e1 !important; padding: 15px;">
                    <div class="text-center italic p-4" style="color: #a3a3a3 !important;">Please select a machine to load its active plan.</div>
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
            var total_qty = $('#total_qty').val();
            var no_of_spools = $('#no_of_spools').val();

            if (!total_qty || parseFloat(total_qty) <= 0) {
                alert("Please specify total weight (Kgs) produced.");
                return false;
            }
            if (!no_of_spools || parseInt(no_of_spools) <= 0) {
                alert("Please specify number of coils/spools produced.");
                return false;
            }

            var current_speed = $('#current_speed').val();
            var production_target = $('#production_target').val();
            var eff_per = $('#eff_per').val();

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
                total_qty: total_qty,
                no_of_spools: no_of_spools,
                current_speed: current_speed,
                production_target: production_target,
                eff_per: eff_per,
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
                        window.location.href = "<?php echo base_url().'index.php/Welcome/home?Production/add'; ?>";
                    }, 1000);
                } else {
                    alert(data);
                    $('#btn_save_production').prop('disabled', false);
                }
            });
        });
    });

    function calculateRunningHours() {
        var shift = parseFloat($('#shift_hours').val()) || 0;
        var down = parseFloat($('#down_time').val()) || 0;
        var running = shift - down;
        if (running < 0) running = 0;
        $('#machine_running_hours').val(running.toFixed(2));
        calculateProductionTarget();
    }

    function calculateProductionTarget() {
        var speed = parseFloat($('#current_speed').val()) || 0;
        var hours = parseFloat($('#machine_running_hours').val()) || 0;
        
        var size = 0;
        if (window.selected_plan_json && window.selected_plan_json.size) {
            size = parseFloat(window.selected_plan_json.size) || 0;
        }

        var target = 0;
        if (speed > 0 && hours > 0 && size > 0) {
            target = speed * 60 * hours * size * size * 0.00617;
        }
        
        $('#production_target').val(target.toFixed(2));
        
        // Calculate efficiency
        var total_qty = parseFloat($('#total_qty').val()) || 0;
        var eff = 0;
        if (target > 0) {
            eff = (total_qty / target) * 100;
        }
        $('#eff_per').val(eff.toFixed(1));
    }

    function fetchMachineActivePlan(mc_id) {
        if (!mc_id) {
            $('#active_plan_info_box').html('<div class="text-center italic p-4" style="color: #a3a3a3 !important;">Please select a machine to load its active plan.</div>');
            $('#entry_plan_id').val('');
            return;
        }

        $('#active_plan_info_box').html('<div class="text-center p-4" style="color: #cbd5e1 !important;"><i class="i-Loading mr-2"></i>Fetching machine active plans...</div>');

        jQuery.post("<?php echo base_url().'index.php/Production/fun_machine_active_plan_details';?>", 
        {
            mc_id: mc_id
        }, 
        function(data) {
            try {
                var plans = JSON.parse(data);
                if (plans && plans.length > 0) {
                    var html = '<h6 class="font-weight-bold mb-2" style="color: #f8fafc !important;">Available Plans:</h6>' +
                        '<div class="table-responsive"><table class="table table-sm m-0" style="font-size: 11px; color: #cbd5e1 !important; border-color: #4a3e62 !important;">' +
                        '<thead><tr style="background-color: #222222 !important; color: #f8fafc !important;"><th style="white-space: nowrap;">Select</th><th style="white-space: nowrap;">Plan Code</th><th style="white-space: nowrap;">Spec</th><th style="white-space: nowrap;">Grade</th><th class="text-right" style="white-space: nowrap;">Target</th><th class="text-right" style="white-space: nowrap;">Produced</th><th class="text-right" style="white-space: nowrap;">Rem</th></tr></thead>' +
                        '<tbody>';
                    
                    var current_selected_plan = $('#entry_plan_id').val() || '<?php echo $plan_id; ?>';
                    
                    plans.forEach(function(p, i) {
                        var plan_label = p.plan_code ? p.plan_code : ('P' + p.plan_id);
                        var remaining = parseFloat(p.target_qty) - parseFloat(p.produced_qty);
                        if (remaining < 0) remaining = 0;
                        
                        var checked = "";
                        if (current_selected_plan) {
                            if (p.plan_id == current_selected_plan) checked = "checked";
                        } else if (i === 0) {
                            checked = "checked";
                        }
                        
                        // Shorten names for table space efficiency
                        var in_short = p.in_name ? p.in_name.replace('GI HC ', '') : '';
                        var out_short = p.out_name ? p.out_name.replace('GI HC ', '') : '';
                        
                        html += '<tr style="border-bottom: 1px solid #4a3e62 !important;">' +
                            '<td class="align-middle text-center"><input type="radio" name="selected_plan_radio" value="' + p.plan_id + '" ' + checked + ' onChange="selectPlanFromRadio(this.value)"></td>' +
                            '<td class="align-middle" style="white-space: nowrap;"><span style="background-color: #222222 !important; color: #ffffff !important; padding: 2px 6px; border-radius: 4px; font-weight: bold; border: 1px solid #444444; font-size: 10px;">' + plan_label + '</span></td>' +
                            '<td class="align-middle" style="white-space: nowrap; font-weight: bold; color: #f8fafc !important;">' + in_short + ' &rarr; <span style="color: #4ade80 !important;">' + out_short + '</span></td>' +
                            '<td class="align-middle" style="white-space: nowrap; color: #cbd5e1 !important;">' + (p.gname || '-') + '</td>' +
                            '<td class="text-right align-middle" style="white-space: nowrap; color: #cbd5e1 !important;">' + parseFloat(p.target_qty).toFixed(0) + '</td>' +
                            '<td class="text-right align-middle text-success font-weight-bold cell-plan-produced-' + p.plan_id + '" style="white-space: nowrap; color: #4ade80 !important;">' + parseFloat(p.produced_qty).toFixed(0) + '</td>' +
                            '<td class="text-right align-middle cell-plan-rem-' + p.plan_id + '" data-target="' + p.target_qty + '" data-produced="' + p.produced_qty + '" style="color: #fda4af !important; font-weight: bold; font-size: 11px; white-space: nowrap; background-color: rgba(253, 164, 175, 0.1) !important;">' + remaining.toFixed(0) + '</td>' +
                            '</tr>';
                    });
                    html += '</tbody></table></div>';
                    html += '<div id="selected_plan_detail_view" class="mt-3"></div>';
                    
                    $('#active_plan_info_box').html(html);
                    
                    var checked_val = $('input[name="selected_plan_radio"]:checked').val();
                    if (checked_val) {
                        selectPlanFromRadio(checked_val);
                    }
                } else {
                    $('#active_plan_info_box').html('<div class="alert alert-warning m-0">No active plan scheduled on this machine. Please select another machine.</div>');
                    $('#entry_plan_id').val('');
                    $('#form_plan_spec_wrapper').hide();
                    $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production');
                }
            } catch(e) {
                console.error(e);
                $('#active_plan_info_box').html('<div class="alert alert-danger m-0">Error parsing plans list.</div>');
                $('#entry_plan_id').val('');
                $('#form_plan_spec_wrapper').hide();
                $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production');
            }
        });
    }

    function selectPlanFromRadio(plan_id) {
        // Update both the input/select value and fetch detailed view
        $('#entry_plan_id').val(plan_id);
        loadSelectedPlanDetails(plan_id);
    }

    function loadSelectedPlanDetails(plan_id) {
        if (!plan_id) {
            $('#selected_plan_detail_view').html('');
            $('#form_plan_spec_wrapper').hide();
            $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production');
            return;
        }

        var rad = $('input[name="selected_plan_radio"][value="' + plan_id + '"]');
        if (rad.length > 0 && !rad.is(':checked')) {
            rad.prop('checked', true);
        }

        jQuery.post("<?php echo base_url().'index.php/Production/fun_plan_details';?>", 
        {
            plan_id: plan_id
        }, 
        function(data) {
            try {
                var json = JSON.parse(data);
                if (json && json.plan_id) {
                    window.selected_plan_json = json;
                    var plan_label = json.plan_code ? json.plan_code : ('#' + json.plan_id);
                    var remaining = parseFloat(json.target_qty) - parseFloat(json.produced_qty);
                    if (remaining < 0) remaining = 0;
                    
                    // Show Spec under Select Machine
                    $('#form_plan_spec_text').html(json.in_name + ' &rarr; ' + json.out_name + ' (<span class="text-dark font-weight-bold">' + (json.gname || '-') + '</span>)');
                    $('#form_plan_spec_wrapper').show();

                    // Update header title to show the plan code
                    $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production - <span style="color: <?php echo $this->Company->table_bg_color(); ?>; font-weight: bold;">' + plan_label + '</span>');

                    var html = '<div class="card border mt-3 shadow-sm" style="background-color: rgba(0, 0, 0, 0.2) !important; border-color: #4a3e62 !important;"><div class="card-body p-3">' +
                        '<h6 class="font-weight-bold text-white mb-2">Selected Plan Specs: ' + plan_label + '</h6>' +
                        '<table class="table table-sm table-bordered m-0 text-white" style="font-size: 11px; color: #cbd5e1 !important; border-color: #4a3e62 !important;">' +
                        '<tr><td class="font-weight-bold" style="width: 35%; color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Inlet &rarr; Outlet:</td><td class="font-weight-bold" style="color: #f8fafc !important; border-color: #4a3e62 !important;">' + json.in_name + ' &rarr; <span style="color: #4ade80 !important;">' + json.out_name + '</span></td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Grade:</td><td class="font-weight-bold" style="color: #cbd5e1 !important; border-color: #4a3e62 !important;">' + (json.gname || '-') + '</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Available WIP Stock:</td><td class="font-weight-bold" style="color: #fcd34d !important; border-color: #4a3e62 !important;">' + parseFloat(json.wip_weight).toFixed(2) + ' Kgs (' + json.wip_coils + ' Coils)</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Current FG Stock:</td><td class="font-weight-bold" style="color: #4ade80 !important; border-color: #4a3e62 !important;">' + parseFloat(json.fg_weight).toFixed(2) + ' Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Target Qty:</td><td class="font-weight-bold" style="color: #f8fafc !important; border-color: #4a3e62 !important;"><span id="detail_target_qty" data-val="' + json.target_qty + '">' + parseFloat(json.target_qty).toFixed(2) + '</span> Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Original Produced:</td><td class="font-weight-bold" style="color: #f8fafc !important; border-color: #4a3e62 !important;"><span id="detail_orig_produced_qty" data-val="' + json.produced_qty + '">' + parseFloat(json.produced_qty).toFixed(2) + '</span> Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">New Produced Qty:</td><td class="font-weight-bold text-success" style="border-color: #4a3e62 !important; color: #4ade80 !important;"><span id="detail_new_produced_qty">' + parseFloat(json.produced_qty).toFixed(2) + '</span> Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Remaining Qty:</td><td class="font-weight-bold" style="border-color: #4a3e62 !important;"><span id="detail_rem_qty" style="color: #fda4af !important; background-color: rgba(253, 164, 175, 0.15); padding: 1px 6px; border-radius: 4px;">' + remaining.toFixed(2) + '</span> Kgs</td></tr>' +
                        '<tr><td class="font-weight-bold" style="color: #cbd5e1 !important; background-color: rgba(255, 255, 255, 0.03) !important; border-color: #4a3e62 !important;">Customer:</td><td class="font-weight-bold" style="color: #cbd5e1 !important; border-color: #4a3e62 !important;">' + (json.customer_name || '-') + '</td></tr>' +
                        '</table></div></div>';
                    
                    $('#selected_plan_detail_view').html(html);
                    
                    // Update remaining calculations immediately
                    updatePlanViewWeight();
                } else {
                    $('#selected_plan_detail_view').html('<div class="alert alert-danger m-0">Plan details not found.</div>');
                    $('#form_plan_spec_wrapper').hide();
                    $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production');
                }
            } catch(e) {
                console.error(e);
                $('#selected_plan_detail_view').html('<div class="alert alert-danger m-0">Error loading plan details.</div>');
                $('#form_plan_spec_wrapper').hide();
                $('#log_production_header').html('<i class="i-Edit mr-2"></i>Log Production');
            }
        });
    }

    function updatePlanViewWeight() {
        var typed_weight = parseFloat($('#total_qty').val()) || 0;
        
        var target = parseFloat($('#detail_target_qty').attr('data-val')) || 0;
        var orig_produced = parseFloat($('#detail_orig_produced_qty').attr('data-val')) || 0;
        
        var new_produced = orig_produced + typed_weight;
        var new_rem = target - new_produced;
        if (new_rem < 0) new_rem = 0;
        
        $('#detail_new_produced_qty').text(new_produced.toFixed(2));
        $('#detail_rem_qty').text(new_rem.toFixed(2));
        
        var selected_plan_id = $('#entry_plan_id').val();
        if (selected_plan_id) {
            $('.cell-plan-produced-' + selected_plan_id).text(new_produced.toFixed(1));
            $('.cell-plan-rem-' + selected_plan_id).css('color', '#fda4af').text(new_rem.toFixed(1));
        }
        
        calculateProductionTarget();
    }

    function generateSpoolDetails(count) {
        var qty = parseInt(count) || 0;
        var tbody = $('#spool_details_tbody');
        
        if (qty <= 0) {
            tbody.html('<tr id="empty_spool_placeholder"><td colspan="8" class="text-muted italic py-4">No coils logged yet. Enter the spools count above to populate QC records.</td></tr>');
            $('#total_qty').val('0.00');
            updatePlanViewWeight();
            return;
        }

        var existing_rows = tbody.find('tr:not(#empty_spool_placeholder)');
        if (existing_rows.length == qty) {
            return; 
        }

        $('#empty_spool_placeholder').remove();
        
        var html = '';
        for (var i = 1; i <= qty; i++) {
            var default_weight = '';
            var default_size = '';
            
            var prev_row = existing_rows.eq(i-1);
            if (prev_row.length > 0) {
                default_weight = prev_row.find("input[name='spool_weight[]']").val() || '';
                default_size = prev_row.find("input[name='actual_size[]']").val() || '';
            }

            html += '<tr>' +
                '<td class="align-middle font-weight-bold">' + i + '<input type="hidden" name="spool_no[]" value="' + i + '"></td>' +
                '<td><input type="text" class="form-control form-control-sm" name="actual_size[]" value="' + default_size + '" placeholder="e.g. 0.37"></td>' +
                '<td><input type="number" step="any" class="form-control form-control-sm spool-weight-input" name="spool_weight[]" required value="' + default_weight + '" onkeyup="calculateSumWeight()" onchange="calculateSumWeight()"></td>' +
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
        updatePlanViewWeight();
    }
</script>