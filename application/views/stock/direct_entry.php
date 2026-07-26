<?php 
  if(isset($res2[0]['save_date'])){$entry_date=$this->Base->change_date_dmy($res2[0]['save_date']);}else{$entry_date=date('d-m-Y');}
?>  
         
<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-4">
        <h1>Stock Table Adjustment / Direct Entry</h1>
        <ul>
            <li>Store</li>
            <li>Stock Adjustment</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>
    
    <div class="row">
        <div class="col-md-3"></div>
        <div class="col-md-6">
            <div class="card mb-4">
                <div class="card-body">
                    <h5 class="card-title text-primary mb-4"><i class="i-Edit mr-2"></i>Stock Record Details</h5>
                    
                    <form id="direct_stock_form">
                        <input type="hidden" id="stock_id" value="<?php if(isset($res2[0]['stock_id'])) echo $res2[0]['stock_id'];?>">
                        
                        <div class="form-row">
                            <!-- Department -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Department (WIP / FG)</label>
                                <select class="form-control" id="dept" required>
                                    <option value="">Select Dept</option>
                                    <option <?php if(isset($res2[0]['stock_dept']) && $res2[0]['stock_dept']=="WIP") echo "selected";?> value="WIP">WIP</option>
                                    <option <?php if(isset($res2[0]['stock_dept']) && $res2[0]['stock_dept']=="FG") echo "selected";?> value="FG">FG</option>
                                </select>
                            </div>

                            <!-- Spool / Coil -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Spool / Coil</label>
                                <select class="form-control" id="spool_coil" required>
                                    <option value="">Select Option</option>
                                    <option <?php if(isset($res2[0]['spool_coil']) && $res2[0]['spool_coil']=="Spool") echo "selected";?> value="Spool">Spool</option>
                                    <option <?php if(isset($res2[0]['spool_coil']) && $res2[0]['spool_coil']=="Coil") echo "selected";?> value="Coil">Coil</option>
                                </select>
                            </div>

                            <!-- Product Name Autocomplete -->
                            <div class="col-md-12 mb-3">
                                <label class="font-weight-bold">Product (Type & Click to Select)</label>
                                <input type="text" class="form-control" id="goods2_" placeholder="Type to search product" required value="<?php if(isset($res2[0]['stock_id'])) {
                                    $p_details = $this->db->get_where('product', array('product_id' => $res2[0]['product_id']))->row_array();
                                    if(!empty($p_details)) echo $p_details['name'];
                                } ?>" onKeyUp="fun_get_product(this.id,'goods2_','goods_','direct_stock_product_callback')">
                                <input type="hidden" id="goods_" value="<?php if(isset($res2[0]['product_id'])) echo $res2[0]['product_id'];?>">
                            </div>

                            <!-- Size -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Size</label>
                                <input type="text" class="form-control" id="size" required placeholder="e.g. 0.200" value="<?php if(isset($res2[0]['size'])) echo $res2[0]['size'];?>">
                            </div>

                            <!-- Dia -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Dia</label>
                                <input type="text" class="form-control" id="dia" placeholder="Dia" value="<?php if(isset($res2[0]['dia'])) echo $res2[0]['dia'];?>">
                            </div>

                            <!-- Oil -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Oil Option</label>
                                <select class="form-control" id="oil">
                                    <option value="">Select Oil</option>
                                    <option <?php if(isset($res2[0]['oil']) && $res2[0]['oil']=="Oil") echo "selected";?> value="Oil">Oil</option>
                                    <option <?php if(isset($res2[0]['oil']) && $res2[0]['oil']=="Without Oil") echo "selected";?> value="Without Oil">Without Oil</option>
                                </select>
                            </div>

                            <!-- Grade -->
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">Grade</label>
                                <select class="form-control" id="grade_id" required>
                                    <option value="">Select Grade</option>
                                    <?php foreach($grade as $g) { ?>
                                        <option <?php if(isset($res2[0]['grade_id']) && $res2[0]['grade_id'] == $g['id']) echo "selected";?> value="<?php echo $g['id'];?>">
                                            <?php echo $g['name'];?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <!-- No. of Coils -->
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">No. of Coils</label>
                                <input type="number" class="form-control" id="no_of_coils" required placeholder="Coils" value="<?php if(isset($res2[0]['no_of_coils'])) echo $res2[0]['no_of_coils'];?>">
                            </div>

                            <!-- Weight -->
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Weight</label>
                                <input type="number" step="any" class="form-control" id="weight" required placeholder="Weight" value="<?php if(isset($res2[0]['weight'])) echo $res2[0]['weight'];?>">
                            </div>

                            <!-- Unit -->
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Unit</label>
                                <select class="form-control" id="unit" required>
                                    <option value="">Select Unit</option>
                                    <?php foreach($unit as $u) { 
                                        if($u['unit_id'] != 1 && $u['unit_id'] != 3) continue;
                                    ?>
                                        <option <?php if(isset($res2[0]['unit']) && $res2[0]['unit'] == $u['unit_id']) echo "selected";?> value="<?php echo $u['unit_id'];?>">
                                            <?php echo $u['name'];?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>

                            <div class="col-md-12 mt-4 text-center">
                                <button type="button" class="btn btn-success btn-lg px-5" id="save_direct_stock">
                                    <i class="i-Yes mr-2"></i>Save Stock Record
                                </button>
                                <a href="<?php echo base_url().'index.php/Welcome/home?Store/stocklist'; ?>" class="btn btn-outline-secondary btn-lg ml-2">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/product_js');?>

<script type="text/javascript">
    function direct_stock_product_callback(id_no, product_id) {
        // Auto fetch size of the selected product
        jQuery.post("<?php echo base_url().'index.php/Product/get_product_detail';?>", 
        {
            product_id: product_id
        }, 
        function(data) {
            try {
                var json = JSON.parse(data);
                if (json && json.size) {
                    $('#size').val(json.size);
                }
            } catch(e) {}
        });
    }

    $(document).ready(function() {
        $('#save_direct_stock').click(function() {
            var stock_id = $('#stock_id').val();
            var product_id = $('#goods_').val();
            var dept = $('#dept').val();
            var spool_coil = $('#spool_coil').val();
            var size = $('#size').val();
            var dia = $('#dia').val();
            var oil = $('#oil').val();
            var grade_id = $('#grade_id').val();
            var no_of_coils = $('#no_of_coils').val();
            var weight = $('#weight').val();
            var unit = $('#unit').val();

            if (!product_id || !dept || !spool_coil || !size || !grade_id || !no_of_coils || !weight || !unit) {
                fun_message('warning', 'Warning', 'Please fill all required fields.', 'toast-bottom-right');
                return false;
            }

            $('#save_direct_stock').prop('disabled', true);

            jQuery.post("<?php echo base_url().'index.php/Store/direct_stock_save';?>", 
            {
                stock_id: stock_id,
                product_id: product_id,
                dept: dept,
                spool_coil: spool_coil,
                size: size,
                dia: dia,
                oil: oil,
                grade_id: grade_id,
                no_of_coils: no_of_coils,
                weight: weight,
                unit: unit
            }, 
            function(data) {
                if (data === "Save" || data === "Update") {
                    fun_message('success', 'Success', 'Stock adjusted successfully.', 'toast-bottom-right');
                    setTimeout(function() {
                        window.location.href = "<?php echo base_url().'index.php/Welcome/home?Store/stocklist'; ?>";
                    }, 1000);
                } else {
                    fun_message('danger', 'Error', data, 'toast-bottom-right');
                    $('#save_direct_stock').prop('disabled', false);
                }
            });
        });
    });
</script>
