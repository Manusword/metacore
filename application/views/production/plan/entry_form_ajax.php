<?php
$plan_id = isset($res2[0]['plan_id']) ? $res2[0]['plan_id'] : '';
$mc_id = isset($res2[0]['mc_id']) ? $res2[0]['mc_id'] : '';
$in_product_id = isset($res2[0]['in_product_id']) ? $res2[0]['in_product_id'] : '';
$out_product_id = isset($res2[0]['out_product_id']) ? $res2[0]['out_product_id'] : '';
$size = isset($res2[0]['size']) ? $res2[0]['size'] : '';
$tolerance = isset($res2[0]['tolerance']) ? $res2[0]['tolerance'] : '';
$min_size = isset($res2[0]['min_size']) ? $res2[0]['min_size'] : '';
$max_size = isset($res2[0]['max_size']) ? $res2[0]['max_size'] : '';
$grade_id = isset($res2[0]['grade_id']) ? $res2[0]['grade_id'] : '';
$target_qty = isset($res2[0]['target_qty']) ? $res2[0]['target_qty'] : '';
$target_speed = isset($res2[0]['target_speed']) ? $res2[0]['target_speed'] : '';
$customer_name = isset($res2[0]['customer_name']) ? $res2[0]['customer_name'] : '';
$uts_req = isset($res2[0]['uts_req']) ? $res2[0]['uts_req'] : '';
$breaking_load_req = isset($res2[0]['breaking_load_req']) ? $res2[0]['breaking_load_req'] : '';
$other_demand = isset($res2[0]['other_demand']) ? $res2[0]['other_demand'] : '';
$start_date_time = isset($res2[0]['start_date_time']) ? date('Y-m-d\TH:i', strtotime($res2[0]['start_date_time'])) : date('Y-m-d\TH:i');
$status = isset($res2[0]['status']) ? $res2[0]['status'] : 'Planned';

$in_product_name = '';
if (!empty($in_product_id)) {
    $p = $this->db->get_where('product', array('product_id' => $in_product_id))->row_array();
    if (!empty($p)) $in_product_name = $p['name'];
}

$out_product_name = '';
if (!empty($out_product_id)) {
    $p = $this->db->get_where('product', array('product_id' => $out_product_id))->row_array();
    if (!empty($p)) $out_product_name = $p['name'];
}
?>

<style>
    #ajax_plan_form {
        font-size: 11px !important;
    }
    #ajax_plan_form label {
        color: #cbd5e1 !important;
        font-weight: 600 !important;
        margin-bottom: 2px !important;
    }
    #ajax_plan_form .form-control {
        background-color: #2c2c2c !important;
        color: #ffffff !important;
        border: 1px solid #555555 !important;
        font-size: 11px !important;
        height: calc(1.5em + 0.5rem + 2px) !important;
        padding: 0.25rem 0.5rem !important;
    }
    #ajax_plan_form textarea.form-control {
        height: auto !important;
    }
    #ajax_plan_form .form-control:focus {
        background-color: #2c2c2c !important;
        color: #ffffff !important;
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important;
    }
</style>

<div class="modal-body text-left text-white" style="background-color: #1e1e1e !important; color: #cbd5e1 !important; font-size: 11px !important;">
    <form id="ajax_plan_form">
        <input type="hidden" id="form_plan_id" value="<?php echo $plan_id; ?>">
        
        <div class="form-row">
            <!-- Grade -->
            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Grade <span class="text-danger">*</span></label>
                <select class="form-control" id="form_grade_id" required style="width: 100% !important;">
                    <option value="">Select Grade</option>
                    <?php foreach($grade as $g) { ?>
                        <option <?php if($grade_id == $g['id']) echo 'selected'; ?> value="<?php echo $g['id']; ?>"><?php echo $g['name']; ?></option>
                    <?php } ?>
                </select>
            </div>

            <!-- Inlet Size / Input Product Autocomplete -->
            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Input Product (Type & Click to Select) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="ingoods2_" required value="<?php echo $in_product_name; ?>" onKeyUp="fun_get_product(this.id,'ingoods2_','ingoods_','direct_stock_product_callback')">
                <input type="hidden" id="ingoods_" value="<?php echo $in_product_id; ?>">
            </div>

            <!-- Outlet Size / Output Product Autocomplete -->
            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Output Product (Type & Click to Select) <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="outgoods2_" required value="<?php echo $out_product_name; ?>" onKeyUp="fun_get_product(this.id,'outgoods2_','outgoods_','direct_stock_product_callback')">
                <input type="hidden" id="outgoods_" value="<?php echo $out_product_id; ?>">
            </div>

            <!-- Size, Tolerance, Min Size, Max Size Row -->
            <div class="col-md-4 mb-3">
                <label class="font-weight-bold">Size (MM)</label>
                <input type="text" class="form-control" id="form_out_size" value="<?php echo $size; ?>" onkeyup="calculateMinMaxSizes()">
            </div>
            <div class="col-md-4 mb-3">
                <label class="font-weight-bold">Tolerance</label>
                <input type="text" class="form-control" id="form_tolerance" value="<?php echo $tolerance; ?>" onkeyup="calculateMinMaxSizes()" onchange="calculateMinMaxSizes()">
            </div>
            <div class="col-md-2 mb-3">
                <label class="font-weight-bold">Min Size</label>
                <input type="text" class="form-control" id="form_min_size" readonly value="<?php echo $min_size; ?>">
            </div>
            <div class="col-md-2 mb-3">
                <label class="font-weight-bold">Max Size</label>
                <input type="text" class="form-control" id="form_max_size" readonly value="<?php echo $max_size; ?>">
            </div>

            <!-- Target Qty -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Target Qty (Kgs) <span class="text-danger">*</span></label>
                <input type="number" step="any" class="form-control" id="form_target_qty" required value="<?php echo $target_qty; ?>">
            </div>

            <!-- Target Speed -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Target Speed (Kgs/Hour) <span class="text-danger">*</span></label>
                <input type="number" step="any" class="form-control" id="form_target_speed" required value="<?php echo $target_speed; ?>">
            </div>

            <!-- Customer -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Customer Name</label>
                <select class="form-control" id="form_customer_name">
                    <option value="">Select Customer (Optional)</option>
                    <?php foreach($customer as $c) { ?>
                        <option <?php if($customer_name == $c['name']) echo 'selected'; ?> value="<?php echo $c['name']; ?>"><?php echo $c['name']; ?></option>
                    <?php } ?>
                </select>
            </div>

            <!-- Start Date/Time -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Planned Start Time <span class="text-danger">*</span></label>
                <input type="datetime-local" class="form-control" id="form_start_date_time" required value="<?php echo $start_date_time; ?>">
            </div>

            <!-- UTS Request -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">UTS Requirement</label>
                <input type="text" class="form-control" id="form_uts_req" value="<?php echo $uts_req; ?>">
            </div>

            <!-- Breaking Load Request -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Breaking Load Requirement</label>
                <input type="text" class="form-control" id="form_breaking_load_req" value="<?php echo $breaking_load_req; ?>">
            </div>

            <!-- Dia & Spool/Coil -->
            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Dia (Diameter)</label>
                <input type="text" class="form-control" id="form_dia" value="<?php echo isset($res2[0]['dia']) ? $res2[0]['dia'] : ''; ?>">
            </div>

            <div class="col-md-6 mb-3">
                <label class="font-weight-bold">Spool / Coil</label>
                <select class="form-control" id="form_spool_coil">
                    <option value="">Select Spool/Coil</option>
                    <option <?php if(isset($res2[0]['spool_coil']) && $res2[0]['spool_coil'] == 'Spool') echo 'selected'; ?> value="Spool">Spool</option>
                    <option <?php if(isset($res2[0]['spool_coil']) && $res2[0]['spool_coil'] == 'Coil') echo 'selected'; ?> value="Coil">Coil</option>
                </select>
            </div>

            <!-- Status -->
            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Status</label>
                <select class="form-control" id="form_status" style="width: 100% !important;">
                    <option <?php if($status == 'Planned') echo 'selected'; ?> value="Planned">Planned</option>
                    <option <?php if($status == 'Running') echo 'selected'; ?> value="Running">Running</option>
                    <option <?php if($status == 'Completed') echo 'selected'; ?> value="Completed">Completed</option>
                    <option <?php if($status == 'Cancelled') echo 'selected'; ?> value="Cancelled">Cancelled</option>
                </select>
            </div>

            <!-- Other Demand / Operator Notes -->
            <div class="col-md-12 mb-3">
                <label class="font-weight-bold">Other Demands / Operator Instructions</label>
                <textarea class="form-control" id="form_other_demand" rows="3"><?php echo $other_demand; ?></textarea>
            </div>
        </div>
    </form>
</div>
<div class="modal-footer" style="background-color: #121212 !important; border-top: 1px solid #444444 !important;">
    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Close</button>
    <button type="button" class="btn btn-success btn-sm px-4" id="btn_save_plan">Save Plan</button>
</div>

<script>
    function calculateMinMaxSizes() {
        var size = parseFloat($('#form_out_size').val());
        var tol = parseFloat($('#form_tolerance').val());
        
        if (!isNaN(size)) {
            if (!isNaN(tol)) {
                var min = size - tol;
                var max = size + tol;
                // Format to 3 decimal places and remove trailing zeros
                $('#form_min_size').val(min.toFixed(3).replace(/\.?0+$/, ""));
                $('#form_max_size').val(max.toFixed(3).replace(/\.?0+$/, ""));
            } else {
                $('#form_min_size').val(size);
                $('#form_max_size').val(size);
            }
        } else {
            $('#form_min_size').val('');
            $('#form_max_size').val('');
        }
    }

    $(document).ready(function() {
        // Local autocomplete override for Output Product to extract size
        $("#outgoods2_").autocomplete({
            source: '<?php echo base_url()."index.php/Product/product_autocomplate_search/"; ?>',
            autoFocus: true,
            select: function(event, ui) {
                event.preventDefault();
                $("#outgoods2_").val(ui.item.label);
                $("#outgoods_").val(ui.item.value);
                
                var sizeVal = parseFloat(ui.item.size);
                if (!isNaN(sizeVal)) {
                    $("#form_out_size").val(sizeVal);
                    calculateMinMaxSizes();
                }
            }
        });

        $('#btn_save_plan').click(function() {
            var plan_id = $('#form_plan_id').val();
            var mc_id = '';
            var in_product_id = $('#ingoods_').val();
            var out_product_id = $('#outgoods_').val();
            var size = $('#form_out_size').val();
            var tolerance = $('#form_tolerance').val();
            var min_size = $('#form_min_size').val();
            var max_size = $('#form_max_size').val();
            var grade_id = $('#form_grade_id').val();
            var target_qty = $('#form_target_qty').val();
            var target_speed = $('#form_target_speed').val();
            var customer_name = $('#form_customer_name').val();
            var uts_req = $('#form_uts_req').val();
            var breaking_load_req = $('#form_breaking_load_req').val();
            var dia = $('#form_dia').val();
            var spool_coil = $('#form_spool_coil').val();
            var other_demand = $('#form_other_demand').val();
            var start_date_time = $('#form_start_date_time').val();
            var status = $('#form_status').val();

            if (!in_product_id || !out_product_id || !grade_id || !target_qty || !target_speed) {
                alert("Please fill all required fields marked with *");
                return false;
            }

            $('#btn_save_plan').prop('disabled', true);

            jQuery.post("<?php echo base_url().'index.php/Production/plan_save';?>", 
            {
                plan_id: plan_id,
                mc_id: mc_id,
                in_product_id: in_product_id,
                out_product_id: out_product_id,
                size: size,
                tolerance: tolerance,
                min_size: min_size,
                max_size: max_size,
                grade_id: grade_id,
                target_qty: target_qty,
                target_speed: target_speed,
                customer_name: customer_name,
                uts_req: uts_req,
                breaking_load_req: breaking_load_req,
                dia: dia,
                spool_coil: spool_coil,
                other_demand: other_demand,
                start_date_time: start_date_time,
                status: status
            }, 
            function(data) {
                if (data === "Save" || data === "Update") {
                    $('.plan-modal-lg').modal('hide');
                    location.reload();
                } else {
                    alert("Error: " + data);
                    $('#btn_save_plan').prop('disabled', false);
                }
            });
        });
    });
</script>
