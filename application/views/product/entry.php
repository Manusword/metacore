        

        <!-- ============ Body content start ============= -->
        <div class="main-content">
                <div class="breadcrumb">
                    <h1>Product</h1>
                </div>
                <div class="separator-breadcrumb border-top" ></div>
                <div class="row">
                    <div class="col-md-2"></div>
                    <div class="col-md-8">
                      <div class="card mb-4">
                            <div class="card-body">
                              <div class="card-title" >New Product</div>
                                    <div class="form-row">
                                      
                                      <input type="hidden" id="url"  value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                                      <input type="hidden" name="id" id="id"  value="<?php if(isset($res2[0]['product_id']))echo $res2[0]['product_id'];?>">
                                
                                      <?php 
                                      // Backwards compatibility for product type detection
                                      $curr_type = isset($curr_product_type) ? $curr_product_type : '';
                                      if ($curr_type === '' && isset($res2[0])) {
                                          if (isset($res2[0]['product_type']) && $res2[0]['product_type'] != '') {
                                              $curr_type = $res2[0]['product_type'];
                                          } else if (isset($res2[0]['row_mat_puc']) && $res2[0]['row_mat_puc'] == 1) {
                                              $curr_type = 'RM';
                                          } else if (isset($res2[0]['con_mat_puc']) && $res2[0]['con_mat_puc'] == 1) {
                                              $curr_type = 'Consumable';
                                          } else {
                                              $curr_type = 'Other';
                                          }
                                      }
                                      ?>

                                        <div class="col-md-3">
                                              <label>Product Type</label>
                                              <select class="form-control" name="product_type" id="product_type">
                                                    <option value="">Select</option>
                                                    <option <?php if($curr_type == 'RM') echo "selected";?> value="RM">Raw Material (RM)</option>
                                                    <option <?php if($curr_type == 'Consumable') echo "selected";?> value="Consumable">Consumable</option>
                                                    <option <?php if($curr_type == 'FG') echo "selected";?> value="FG">FG</option>
                                                    <option <?php if($curr_type == 'Other') echo "selected";?> value="Other">Other</option>
                                              </select>
                                        </div>

                                        <!-- Wire Rope & Strand Standardized Naming Helper (Auto-shown for RM / FG) -->
                                        <div class="col-md-12 mt-3 mb-2" id="wire_spec_helper_box" style="display:none;">
                                            <div style="background: var(--erp-surface-2); border:1px solid rgba(227,114,9,0.45); border-left:4px solid #e37209; border-radius:8px; padding:12px 14px;">
                                                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:8px;">
                                                    <span style="font-size:12px; font-weight:700; color: var(--erp-accent-text); text-transform:uppercase; letter-spacing:0.4px;" id="wire_spec_helper_title">
                                                        RM Fine Wire Spec Builder (SS / GI + Grade)
                                                    </span>
                                                    <span style="font-size:11px; color: var(--erp-text-muted);">Auto-fills standardized Name, Size, Unit (Kgs), HSN &amp; GST so PO, Store, Production &amp; Stock match 100%</span>
                                                </div>
                                                <div class="form-row align-items-end">
                                                    <div class="col-md-2 col-sm-6 mb-1">
                                                        <label style="font-size:11px; color: var(--erp-text-label); margin-bottom:2px;">Material *</label>
                                                        <select class="form-control form-control-sm" id="ws_material">
                                                            <option value="SS">SS (Stainless Steel)</option>
                                                            <option value="GI">GI (Galvanized Iron)</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2 col-sm-6 mb-1">
                                                        <label style="font-size:11px; color: var(--erp-text-label); margin-bottom:2px;">Grade *</label>
                                                        <select class="form-control form-control-sm" id="ws_grade">
                                                            <option value="G304">G304 (SS)</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2 col-sm-6 mb-1">
                                                        <label style="font-size:11px; color: var(--erp-text-label); margin-bottom:2px;" id="ws_dia_lbl">Wire Dia (mm) *</label>
                                                        <input type="text" class="form-control form-control-sm" id="ws_dia" list="ws_dia_list" placeholder="0.30" value="0.30">
                                                        <datalist id="ws_dia_list">
                                                            <option value="0.30"></option>
                                                            <option value="0.35"></option>
                                                            <option value="0.40"></option>
                                                            <option value="0.45"></option>
                                                            <option value="0.50"></option>
                                                            <option value="0.55"></option>
                                                            <option value="0.60"></option>
                                                        </datalist>
                                                    </div>
                                                    <div class="col-md-2 col-sm-6 mb-1 ws-fg-only" style="display:none;">
                                                        <label style="font-size:11px; color: var(--erp-text-label); margin-bottom:2px;">FG Type</label>
                                                        <select class="form-control form-control-sm" id="ws_fg_cat">
                                                            <option value="Strand">Strand</option>
                                                            <option value="Rope">Rope</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-2 col-sm-6 mb-1 ws-fg-only" style="display:none;">
                                                        <label style="font-size:11px; color: var(--erp-text-label); margin-bottom:2px;">Construction</label>
                                                        <input type="text" class="form-control form-control-sm" id="ws_fg_const" list="ws_const_list" placeholder="1x19 / 3x9 / 7x7" value="1x19">
                                                        <datalist id="ws_const_list">
                                                            <option value="3x9"></option>
                                                            <option value="1x19"></option>
                                                            <option value="7x7"></option>
                                                            <option value="7x19"></option>
                                                            <option value="1+6"></option>
                                                        </datalist>
                                                    </div>
                                                    <div class="col-md-2 col-sm-6 mb-1">
                                                        <button type="button" class="btn btn-sm btn-warning btn-block" id="ws_apply_btn" style="font-weight:700; background:#e37209; border-color:#e37209; color:#fff;">
                                                            Apply Spec
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-3">
                                              <label>Select Category</label>
                                              <div class="input-group">
                                                  <select class="form-control" name="product_cat" id="product_cat" data-selected-cat="<?php if(isset($res2[0]['category_id'])) echo $res2[0]['category_id'];?>">
                                                      <?php if ($curr_type === ''): ?>
                                                          <option value="">Select Product Type first</option>
                                                      <?php elseif (empty($category)): ?>
                                                          <option value="">No category found (click + to add)</option>
                                                      <?php else: ?>
                                                          <option <?php if(isset($res2[0]['category_id'])){if($res2[0]['category_id']==''){echo "selected";}}?> value="">Select</option>
                                                          <?php 
                                                            foreach($category as $c)
                                                            {
                                                          ?>
                                                            <option 
                                                          <?php 
                                                          if(isset($selected_product_cat))
                                                          {
                                                            if($selected_product_cat==$c['category_id']){echo "selected";}
                                                          }
                                                          else
                                                          {
                                                            if(isset($res2[0]['category_id'])){if($res2[0]['category_id']==$c['category_id']){echo "selected";}}
                                                          }
                                                          ?> 
                                                            value="<?php echo $c['category_id'];?>">
                                                                <?php echo $c['name'];?>
                                                            </option>
                                                          <?php
                                                            }
                                                          ?>
                                                      <?php endif; ?>
                                                  </select>
                                                  <div class="input-group-append">
                                                      <button type="button" class="btn btn-primary" id="open_add_category_modal" title="Add New Category" style="padding: 0 12px; font-weight: bold;">+</button>
                                                  </div>
                                              </div>
                                        </div> 

                                        <div class="col-md-3">
                                              <label >Product Full Name Or Code<span style="color:red;" id="product_dis_id"></span></label>
                                              <input type="text" class="form-control"   name="name" id="productname_" required  autocomplete="off" value="<?php if(isset($res2[0]['name']))echo $res2[0]['name'];?>"    onKeyUp="fun_get_product(this.id,'productname_','productname_','same_id_one_search')">
                                        </div>

                                        
                                          <div class="col-md-3">
                                                <label >Details </label>
                                                <input type="text" class="form-control"   name="details" id="details" required  autocomplete="off" value="<?php if(isset($res2[0]['details']))echo $res2[0]['details'];?>" >
                                          </div>
                                          
                                          
                                          
                                          <div class="col-md-3">
                                                <label >Days for Min Level</label>
                                                <input type="number" class="form-control"   name="no_of_days" id="no_of_days" required  autocomplete="off" value="<?php if(isset($res2[0]['no_of_days']))echo $res2[0]['no_of_days'];?>">
                                          </div>

                                          <div class="col-md-3">
                                                <label >Min Level</label>
                                                <input type="number" class="form-control"   name="economic" id="economic" required  autocomplete="off" value="<?php if(isset($res2[0]['economic']))echo $res2[0]['economic'];?>">
                                          </div>
                                          
                                          
                                          <div class="col-md-3">
                                                <label >Re-order Level</label>
                                                <input type="number" class="form-control"   name="reorder" id="reorder" required  autocomplete="off" value="<?php if(isset($res2[0]['reorder']))echo $res2[0]['reorder'];?>">
                                          </div>
                                      
                                          <div class="col-md-3">
                                                <label >Max Level</label>
                                                <input type="number" class="form-control"   name="max_level" id="max_level" required  autocomplete="off" value="<?php if(isset($res2[0]['max_level']))echo $res2[0]['max_level'];?>">
                                          </div>
                                          
                                          
                                                  <div class="col-md-3">
                                                 <label >Size in nos. (Eg: 0.30, 1.50) mm</label>
                                                 <input type="number" step="any" class="form-control"   name="size" id="size" required  autocomplete="off" value="<?php if(isset($res2[0]['size']))echo $res2[0]['size'];?>">
                                           </div>
                                           
                                         
                                           <div class="col-md-3">
                                                     <label >Select Unit</label>
                                                     <select class="form-control"  name="unit" id="unit1">
                                                           <option  <?php if(isset($res2[0]['unit_id'])){if($res2[0]['unit_id']==''){echo "selected";}}?>  value="">Select</option>
                                                             <?Php 
                                                               foreach($unit as $c)
                                                               {
                                                                 ?>
                                                                   <option 
                                                                   <?php 
                                                                   if(isset($selected_unit))
                                                                   {
                                                                     if($selected_unit==$c['unit_id']){echo "selected";}
                                                                   }
                                                                   else
                                                                   {
                                                                     if(isset($res2[0]['unit_id'])){if($res2[0]['unit_id']==$c['unit_id']){echo "selected";}}
                                                                   }
                                                                   ?> 
                                                                   value="<?php echo $c['unit_id'];?>"><?php echo $c['name'];?>
                                                                 </option>
                                                               <?php
                                                               }
                                                             ?>	
                                                     </select>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                 <label >Brand / Make</label>
                                                 <input type="text" class="form-control" name="brand" id="brand" autocomplete="off" value="<?php if(isset($res2[0]['brand'])) echo $res2[0]['brand'];?>">
                                            </div>
                                            
                                            <div class="col-md-3">
                                                        <label >Is Product Repeated ?</label>
                                                        <select class="form-control"   id="is_repeated">
                                                              <option  <?php if(isset($res2[0]['repeated'])){if($res2[0]['repeated']==''){echo "selected";}}?>  value="">Select</option>
                                                              <option <?php if(isset($res2[0]['repeated'])){if($res2[0]['repeated']=='1'){echo "selected";}}?> value="1">Yes</option>
                                                              <option <?php if(isset($res2[0]['repeated'])){if($res2[0]['repeated']=='0'){echo "selected";}}?> value="0">No</option>
                                                        </select>
                                            </div>
                                            
                                            <div class="col-md-3">
                                                 <label >HSN Code</label>
                                                 <input type="text" class="form-control" name="hsn_code" id="hsn_code" autocomplete="off" value="<?php if(isset($res2[0]['hsn_code'])) echo $res2[0]['hsn_code'];?>">
                                            </div>
                                            
                                            <div class="col-md-3">
                                                  <label >Active / Deactive</label>
                                                  <select class="form-control" style="width: 100%; " name="active" id="active">
                                                      <option  <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Active'){echo "selected";}}?>  value="Active">Active</option>
                                                      <option  <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Deactive'){echo "selected";}}?> value="Deactive">Deactive</option>
                                                      <option  <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Pending'){echo "selected";}}?> value="Pending">Pending</option>
                                                      <option  <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Banned'){echo "selected";}}?> value="Banned">Banned</option>
                                                  </select>
                                            </div>

                                            <div class="col-md-3">
                                                 <label >Purchase Rate</label>
                                                 <input type="number" step="0.01" class="form-control" name="purchase_rate" id="purchase_rate" autocomplete="off" value="<?php if(isset($res2[0]['purchase_rate'])) echo $res2[0]['purchase_rate'];?>">
                                            </div>

                                            <div class="col-md-3">
                                                 <label >Sales Rate</label>
                                                 <input type="number" step="0.01" class="form-control" name="sales_rate" id="sales_rate" autocomplete="off" value="<?php if(isset($res2[0]['sales_rate'])) echo $res2[0]['sales_rate'];?>">
                                            </div>

                                            <div class="col-md-3">
                                                 <label >CGST (%)</label>
                                                 <input type="number" step="0.01" class="form-control" name="cgst" id="cgst" autocomplete="off" value="<?php if(isset($res2[0]['cgst'])) echo $res2[0]['cgst'];?>">
                                            </div>

                                            <div class="col-md-3">
                                                 <label >SGST (%)</label>
                                                 <input type="number" step="0.01" class="form-control" name="sgst" id="sgst" autocomplete="off" value="<?php if(isset($res2[0]['sgst'])) echo $res2[0]['sgst'];?>">
                                            </div>

                                            <div class="col-md-3">
                                                 <label >IGST (%)</label>
                                                 <input type="number" step="0.01" class="form-control" name="igst" id="igst" autocomplete="off" value="<?php if(isset($res2[0]['igst'])) echo $res2[0]['igst'];?>">
                                            </div>
                                               
                                               
                                            <div class="col-md-12" style="margin-top:50px;">                            
                                              <div class="box-footer">
                                                    <div class="col-md" align="center" ><span id="wait" style="color:orange; display:none;"><div class="spinner spinner-info mr-3"></div></span>
                                                      <button type="button" class="btn btn-success" id="product_save" >Save</button>
                                                    </div>
                                                </div>
                                            </div>   
                          
                                    </div>
                                    
                               
                            </div>
                        </div>
                    </div>
                    
                </div><!-- end of main-content -->   

                <!-- Quick Add Category Modal -->
                <div class="modal fade" id="addCategoryModal" tabindex="-1" role="dialog" aria-labelledby="addCategoryModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered" role="document">
                        <div class="modal-content" style="background-color: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
                            <div class="modal-header" style="border-bottom: 1px solid var(--erp-border-strong);">
                                <h5 class="modal-title" id="addCategoryModalLabel" style="color: var(--erp-text-strong);">Add New Category</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: var(--erp-text); text-shadow: none; opacity: 0.85;">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="new_category_product_type">Product Type <span style="color: #e37209;">*</span></label>
                                    <select class="form-control" id="new_category_product_type">
                                        <option value="">Select</option>
                                        <option value="RM">Raw Material (RM)</option>
                                        <option value="Consumable">Consumable</option>
                                        <option value="FG">FG</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="new_category_name">Category Name <span style="color: #e37209;">*</span></label>
                                    <input type="text" class="form-control" id="new_category_name" placeholder="Enter category name" maxlength="200" autocomplete="off">
                                </div>
                                <div class="form-group mb-0">
                                    <label for="new_category_short_name">Short Name (Optional)</label>
                                    <input type="text" class="form-control" id="new_category_short_name" placeholder="e.g. RM, BRG, GAS" maxlength="30" autocomplete="off">
                                </div>
                            </div>
                            <div class="modal-footer" style="border-top: 1px solid var(--erp-border-strong);">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                <button type="button" class="btn btn-success" id="save_new_category_btn">Save Category</button>
                            </div>
                        </div>
                    </div>
                </div>





<?php $this->load->view('js/product_js');?>

<script>
(function() {
    // Loaded dynamically from product_grade table (Active grades)
    var dbGrades = <?php
        $g_arr = array();
        if (!empty($grade) && is_array($grade)) {
            foreach ($grade as $gr) {
                $gn = trim((string)$gr['name']);
                if ($gn === '') continue;
                $up = strtoupper($gn);
                $mat_type = (strpos($up, 'G3') === 0 || strpos($up, 'SS') !== false) ? 'SS' : 'GI';
                $g_arr[] = array('id' => intval($gr['id']), 'val' => $gn, 'mat' => $mat_type);
            }
        }
        echo json_encode($g_arr);
    ?>;

    function refreshWsGrades() {
        var mat = $('#ws_material').val() || 'SS';
        var html = '';
        var matched = [];
        for (var i = 0; i < dbGrades.length; i++) {
            if (dbGrades[i].mat === mat) matched.push(dbGrades[i]);
        }
        // Fallback: if no grade matches the selected material prefix, show all active grades from product_grade
        var list = matched.length > 0 ? matched : dbGrades;
        for (var j = 0; j < list.length; j++) {
            html += '<option value="' + list[j].val + '">' + list[j].val + ' (' + list[j].mat + ')</option>';
        }
        if (!html) {
            html = '<option value="">No active grades in product_grade</option>';
        }
        $('#ws_grade').html(html);
    }

    function toggleWireSpecHelper() {
        var ptype = ($('#product_type').val() || '').trim();
        if (ptype === 'RM' || ptype === 'FG') {
            $('#wire_spec_helper_box').slideDown(150);
            if (ptype === 'FG') {
                $('#wire_spec_helper_title').text('FG Wire Rope / Strand Spec Builder (SS / GI + Grade)');
                $('#ws_dia_lbl').text('Finished Dia (mm) *');
                $('.ws-fg-only').show();
                $('#ws_dia_list').html(
                    '<option value="1.20"></option><option value="1.50"></option><option value="2.00"></option><option value="2.50"></option><option value="3.00"></option><option value="3.10"></option>'
                );
                if (parseFloat($('#ws_dia').val()) < 1) $('#ws_dia').val('1.50');
            } else {
                $('#wire_spec_helper_title').text('RM Fine Wire Spec Builder (SS / GI + Grade)');
                $('#ws_dia_lbl').text('Wire Dia (mm) *');
                $('.ws-fg-only').hide();
                $('#ws_dia_list').html(
                    '<option value="0.30"></option><option value="0.35"></option><option value="0.40"></option><option value="0.45"></option><option value="0.50"></option><option value="0.55"></option><option value="0.60"></option>'
                );
                if (parseFloat($('#ws_dia').val()) >= 1 || !$('#ws_dia').val()) $('#ws_dia').val('0.30');
            }
        } else {
            $('#wire_spec_helper_box').slideUp(150);
        }
    }

    function applyWireSpec() {
        var ptype = ($('#product_type').val() || '').trim();
        var mat = $('#ws_material').val() || 'SS';
        var grd = $('#ws_grade').val() || (mat === 'SS' ? 'G304' : '38B');
        var diaRaw = $.trim($('#ws_dia').val() || '');
        var diaNum = parseFloat(diaRaw);
        var dia = !isNaN(diaNum) ? diaNum.toFixed(2) : diaRaw;

        if (!dia) {
            alert('Please enter wire / rope diameter (mm).');
            $('#ws_dia').focus();
            return;
        }

        if (ptype === 'RM') {
            var rmName = mat + ' ' + dia + ' ' + grd;
            $('#productname_').val(rmName);
            $('#details').val(mat + ' Fine Wire ' + dia + ' mm Grade ' + grd);
            $('#size').val(dia);
            $('#hsn_code').val(mat === 'SS' ? '7223' : '7217');
        } else if (ptype === 'FG') {
            var cat = $('#ws_fg_cat').val() || 'Strand';
            var con = $.trim($('#ws_fg_const').val() || '1x19');
            var fgName = dia + ' mm ' + cat + (con ? ' (' + con + ')' : '') + ' ' + mat + ' ' + grd;
            $('#productname_').val(fgName);
            $('#details').val(mat + ' ' + cat + ' ' + dia + ' mm ' + con + ' Grade ' + grd);
            $('#size').val(dia);
            $('#hsn_code').val('7312');
        }

        // Default Unit to Kgs. (if present) and standard 18% GST
        $('#unit1 option').each(function() {
            if (/^kgs?\.?$/i.test($.trim($(this).text()))) {
                $('#unit1').val($(this).val());
                return false;
            }
        });
        if (!$('#cgst').val()) $('#cgst').val('9');
        if (!$('#sgst').val()) $('#sgst').val('9');
        if (!$('#igst').val()) $('#igst').val('18');
        if (!$('#is_repeated').val()) $('#is_repeated').val('1');
        if (!$('#no_of_days').val()) $('#no_of_days').val('7');
        if (!$('#economic').val()) $('#economic').val('100');
        if (!$('#reorder').val()) $('#reorder').val('200');
        if (!$('#max_level').val()) $('#max_level').val('1000');
    }

    $(document).ready(function() {
        refreshWsGrades();
        toggleWireSpecHelper();
        $('#product_type').on('change', toggleWireSpecHelper);
        $('#ws_material').on('change', refreshWsGrades);
        $('#ws_apply_btn').on('click', applyWireSpec);
    });
})();
</script>


