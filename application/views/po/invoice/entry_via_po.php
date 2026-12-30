<?php 
  if(isset($res2[0]['product_invoice_save_date'])){
    $product_invoice_save_date1 = $this->Base->change_date_dmy($res2[0]['product_invoice_save_date']);}
  else{$product_invoice_save_date1 = date('d-m-Y');}
      
  if(isset($res2[0]['invoice_date'])){
    $invoice_date1 = $this->Base->change_date_dmy($res2[0]['invoice_date']);}
  else{$invoice_date1='';}
?>   

        <!-- ============ Body content start ============= -->
        <div class="main-content">
                <div class="breadcrumb">
                    <h1>Purchase Invoice (via PO)</h1>
                </div>
                <div class="separator-breadcrumb border-top" ></div>
                <div class="row">
                    <div class="col-md-12">
                      <div class="card mb-4">
                            <div class="card-body">
                              <div class="card-title" >New Invoice via PO</div>
                                    <div class="form-row">
                                       
                                            <input type="hidden" id="url"  value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                                            <input type="hidden" name="id" id="id"  value="<?php if(isset($res2[0]['product_invoice_entry_id']))echo $res2[0]['product_invoice_entry_id'];?>">
                                            <input type="hidden" name="old_entry_date" id="old_entry_date"  value="<?php if(isset($res2[0]['product_invoice_save_date']))echo $res2[0]['product_invoice_save_date'];?>">
                                            <input type="hidden" name="old_invoice_no" id="old_invoice_no"  value="<?php if(isset($res2[0]['product_invoice_save_no']))echo $res2[0]['product_invoice_save_no'];?>">
                                            

                                            
                                            <div class="col-md-3">
                                                  <label >Receive Date</label>
                                                  <input type="text" class="form-control"   name="product_invoice_save_date" id="product_invoice_save_date" required  autocomplete="off" value="<?php echo $product_invoice_save_date1;?>">
                                            </div>
                                          
                                          
                                            <div class="col-md-3">
                                                <label >Select Supplier </label>
                                                <select  class="js-states form-control"  style=" width: 100%" name="supplier_id" id="supplier_id" onChange="fun_supplier_changed_via_po(this.value)">
                                                      <option  <?php if(isset($res2[0]['supplier_id'])){if($res2[0]['supplier_id']==''){echo "selected";}}?>  value="">Select</option>
                                                        <?Php 
                                                          foreach($supplier as $c)
                                                          {
                                                            ?>
                                                              <option <?php if(isset($res2[0]['supplier_id'])){if($res2[0]['supplier_id']==$c['id']){echo "selected";}}?> value="<?php echo $c['id'];?>">
                                                                  <?php echo $c['name'];?>
                                                              </option>
                                                            <?php
                                                          }
                                                        ?>		
                                                </select>
                                            </div>


                                            <div class="col-md-3">
                                                <label >Type </label>
                                                <select  class="form-control"  style=" width: 100%" name="type" id="type" >
                                                  <option  <?php if(isset($res2[0]['type'])){if($res2[0]['type']==''){echo "selected";}}?>  value="">Select</option>
                                                  <option  <?php if(isset($res2[0]['type'])){if($res2[0]['type']=='Invoice'){echo "selected";}}?>  value="Invoice">Invoice</option>
                                                  <option  <?php if(isset($res2[0]['type'])){if($res2[0]['type']=='Challan'){echo "selected";}}?>  value="Challan">Challan</option>
                                                </select>
                                            </div>                      
                                                                      
                                            <div class="col-md-3">
                                                  <label >Invoice / Challan No. </label>
                                                  <input type="text" class="form-control"   name="invoice_no" id="invoice_no"   autocomplete="off" value="<?php if(isset($res2[0]['invoice_no']))echo $res2[0]['invoice_no'];?>">
                                            </div>
                                                
                                            <div class="col-md-3">
                                                  <label >Date Of Invoice / Challan </label>
                                                  <input type="text"  class="form-control"   name="invoice_date" id="invoice_date" required  autocomplete="off" value="<?php echo $invoice_date1;?>">
                                            </div>

                                            <div class="col-md-3">
                                                  <label >Transport Mode </label>
                                                  <input type="text" class="form-control"   name="transport_mode" id="transport_mode"   autocomplete="off" value="<?php if(isset($res2[0]['transport_mode']))echo $res2[0]['transport_mode'];?>">
                                            </div>
                                            
                                            <div class="col-md-3">
                                                  <label >Vehicle No. </label>
                                                  <input type="text" class="form-control"   name="vehicle_no" id="vehicle_no"   autocomplete="off" value="<?php if(isset($res2[0]['vehicle_no']))echo $res2[0]['vehicle_no'];?>">
                                            </div>
                                        
                                        
                                            <div class="col-md-3">
                                                  <label >Gate Entry No. </label>
                                                  <input type="text" class="form-control"   name="gate_pass_no" id="gate_pass_no"   autocomplete="off" value="<?php if(isset($res2[0]['gate_pass_no']))echo $res2[0]['gate_pass_no'];?>">
                                            </div>

                                            <input type="hidden" class="form-control"   name="same_company" id="same_company"  value="No">

                                            

                                            
   
                                            <!------------Row 3 start------------>
                                            <div class="col-md-12" style="margin-top:70px"  >
                                              <div class="row-fluid">
                                                <div class="span12" >
                                                  <div class="widget-box">
                                                    <!------------From start------------>
                                                    <div class="widget-content nopadding">
                                                      
                                                      <div style=" margin-left:40px;">
                                                        <input class="form-control-new" readonly value="PO NO" type="text" style=" height:30px; width:150px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Description Of Goods" type="text" style=" height:30px; width:180px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Total Qty" type="text" style=" height:30px; width:80px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Received" type="text" style=" height:30px; width:80px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Remaining" type="text" style=" height:30px; width:80px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Qty." type="text" style=" height:30px; width:80px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Unit" type="text" style=" height:30px; width:70px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="HSN Code" type="text" style=" height:30px; width:70px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly  value="Pckgs No."  type="text" style=" height:30px; width:70px;border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Lot / Heat No." type="text" style=" height:30px; width:95px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Rate" type="text" style=" height:30px; width:80px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="Total Amount" type="text" style=" height:30px; width:100px;margin-left:0px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="SGST %" type="text" style=" height:30px; width:50px;margin-left:0px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="CGST %" type="text" style=" height:30px; width:50px;margin-left:0px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="IGST %" type="text" style=" height:30px; width:50px;margin-left:0px; border:none; background-color:#f7f7f5;" />
                                                        <input class="form-control-new" readonly value="GST Amount" type="text" style=" height:30px; width:100px;margin-left:0px; border:none; background-color:#f7f7f5;" />
                                                      </div>

                                                      <?php 
                                                      $supplier_id = isset($res2[0]['supplier_id']) ? $res2[0]['supplier_id'] : '';
                                                      $pos = [];
                                                      if (!empty($supplier_id)) {
                                                          $validity_permisson = $this->Company->po_invoice_entry_details_validation();
                                                          $today = date("Y-m-d");
                                                          $sql = "SELECT PE.po_id, PE.po_no FROM po_entry PE WHERE PE.supplier_id = '$supplier_id' AND PE.status = 'Active' AND PE.stage IN ('4', '5') AND PE.invoice_entry_disable != 1";
                                                          if($validity_permisson != 'Yes') {
                                                              $sql .= " AND PE.po_validity >= '$today'";
                                                          }
                                                          $invoice_id = isset($res2[0]['product_invoice_entry_id']) ? $res2[0]['product_invoice_entry_id'] : 0;
                                                          $sql .= " AND (EXISTS (SELECT 1 FROM po_entry_details PED WHERE PED.po_entry_id = PE.po_id AND PED.stage = '0' AND PED.qunt > PED.rev_qunt) OR PE.po_id IN (SELECT DISTINCT po_entry_id FROM po_entry_details WHERE po_entry_details_id IN (SELECT DISTINCT poid FROM product_invoice_entry_details WHERE product_invoice_entry_id = '$invoice_id')))";
                                                          $sql .= " ORDER BY PE.po_no ASC";
                                                          $query = $this->db->query($sql);
                                                          $pos = $query->result_array();
                                                      }

                                                      if(isset($res3) && count($res3) > 0)
                                                      {
                                                          $c=1000;
                                                          foreach($res3 as $w)
                                                          {
                                                              $product_id = $w['product_id'];
                                                              $po_entry_details_id = $w['poid'];
                                                              
                                                              // Find PO ID for this detail
                                                              $current_po_id = '';
                                                              $po_products = [];
                                                              if (!empty($po_entry_details_id)) {
                                                                  $pod_query = $this->db->query("SELECT po_entry_id FROM po_entry_details WHERE po_entry_details_id = '$po_entry_details_id'");
                                                                  $pod_res = $pod_query->result_array();
                                                                  if (!empty($pod_res)) {
                                                                      $current_po_id = $pod_res[0]['po_entry_id'];
                                                                      $pop_query = $this->db->query("SELECT A.po_entry_details_id, A.product_id, B.name 
                                                                          FROM po_entry_details A 
                                                                          LEFT JOIN product B ON B.product_id = A.product_id 
                                                                          WHERE A.po_entry_id = '$current_po_id' 
                                                                            AND (A.stage = '0' AND A.qunt > A.rev_qunt OR A.po_entry_details_id = '$po_entry_details_id')
                                                                          ORDER BY B.name ASC");
                                                                      $po_products = $pop_query->result_array();
                                                                  }
                                                              }
                                                              
                                                              // Qty details
                                                              $total_po_qty = isset($w['total_po_qty']) ? $w['total_po_qty'] : 0;
                                                              $total_rec = isset($w['total_rec']) ? $w['total_rec'] : 0;
                                                              $remaining_qty = $total_po_qty - $total_rec;
                                                              if ($remaining_qty < 0) { $remaining_qty = 0; }
                                                              ?>
                                                              <div id="readrootjr101" style="display:;  margin-bottom:20px; margin-top:10px;">
                                                                <a style="margin-top:3px;" class="btn btn-danger pull-left"  onclick="fun_invoice_product_not_delete_msg(); " id="closebutton_<?php echo $c;?>">
                                                                  <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                                                </a>
                                                                <input type="hidden" name="details_id[]" class="details_id" id="detailsid_<?php echo $c;?>"  value="<?php echo $w['details_id'];?>">
                                                                <input type="hidden" name="oldqty[]" class="oldqty" id="oldqty_<?php echo $c;?>"  value="<?php echo $w['net'];?>">
                                                                <input type="hidden" name="oldamt[]" class="oldamt" id="oldamt_<?php echo $c;?>"  value="<?php echo $w['amount'];?>">
                                                                <input type="hidden" name="oldlot[]" class="oldlot" id="oldlot_<?php echo $c;?>"  value="<?php echo $w['lotno'];?>">
                                                                <input type="hidden" name="oldgrade[]" class="oldgrade" id="oldgrade_<?php echo $c;?>"  value="<?php echo $w['product_grade_id'];?>">
                                                                <input type="hidden" name="oldpoid[]" class="oldpoid" id="oldpoid_<?php echo $c;?>"  value="<?php echo $w['poid'];?>">
                                                                <input type="hidden" name="oldqc[]" class="oldqc" id="oldqc_<?php echo $c;?>"  value="<?php echo $w['qc_check'];?>">
                                                                <input type="hidden" name="oldproduct[]" class="oldproduct" id="oldproduct_<?php echo $c;?>"  value="<?php echo $w['product_id'];?>">
                                                                <input type="hidden" name="oldpkg[]" class="oldpkg" id="oldpkg_<?php echo $c;?>"  value="<?php echo $w['package'];?>">
                                                                
                                                                <select style="height:33px;   width:150px; margin-left:5px; " id="po_selector_<?php echo $c;?>" name="po_selector[]" class="po_selector" onChange="fun_on_po_change(this.id)">
                                                                  <option value="">Select PO</option>
                                                                  <?php 
                                                                  foreach ($pos as $p) {
                                                                      $sel = ($p['po_id'] == $current_po_id) ? 'selected' : '';
                                                                      echo '<option value="'.$p['po_id'].'" '.$sel.'>'.$p['po_no'].'</option>';
                                                                  }
                                                                  ?>
                                                                </select>
                                                                
                                                                <select style="height:33px;   width:180px; margin-left:5px; " id="goods_<?php echo $c;?>" name="goods[]" class="goods" onChange="fun_on_product_change(this.id)">
                                                                  <option value="">Select Product</option>
                                                                  <?php 
                                                                  foreach ($po_products as $p) {
                                                                      $sel = ($p['po_entry_details_id'] == $po_entry_details_id) ? 'selected' : '';
                                                                      echo '<option value="'.$p['product_id'].'" data-po-details-id="'.$p['po_entry_details_id'].'" '.$sel.'>'.$p['name'].'</option>';
                                                                  }
                                                                  ?>
                                                                </select>
                                                                
                                                                <input type="hidden" id="poid_<?php echo $c;?>" name="poid[]" class="poid" value="<?php echo $po_entry_details_id;?>" />
                                                                <input type="text" style="height:33px;   width:80px; background-color:#f7f7f5;  " id="totalqty_<?php echo $c;?>" name="totalqty[]" class="totalqty" readonly value="<?php echo $total_po_qty;?>" />
                                                                <input type="text" style="height:33px;   width:80px; background-color:#f7f7f5;  " id="recqty_<?php echo $c;?>" name="recqty[]" class="recqty" readonly value="<?php echo $total_rec;?>" />
                                                                <input type="text" style="height:33px;   width:80px; background-color:#f7f7f5;  " id="remqty_<?php echo $c;?>" name="remqty[]" class="remqty" readonly value="<?php echo $remaining_qty;?>" />
                                                                <input type="text" style="height:33px; width:80px; " class="amount_weight" id="net_<?php echo $c;?>" name="net[]" onKeyUp="fun_invoice_price(this.id)" value="<?php echo $w['net'];?>" />
                                                                
                                                                <select style="height:33px;  width:70px; " id="unitname_<?php echo $c;?>" name="unitname[]" class="unitname">
                                                                    <option value="">Select</option>
                                                                    <?php 
                                                                    foreach($unit as $u) {
                                                                        $sel = ($u['unit_id'] == $w['unitname_id']) ? 'selected' : '';
                                                                        echo '<option value="'.$u['unit_id'].'" '.$sel.'>'.$u['name'].'</option>';
                                                                    }
                                                                    ?>
                                                                </select>
                                                                
                                                                <input type="text" style="height:33px;   width:70px;  " id="hsn_<?php echo $c;?>" name="hsn[]" class="hsn" value="<?php echo $w['hsn'];?>" />
                                                                <input type="text" style="height:33px; width:70px; "  id="package_<?php echo $c;?>" name="package[]" class="package" value="<?php echo $w['package'];?>" />
                                                                <input type="text" style="height:33px; width:95px; " id="lotno_<?php echo $c;?>" name="lotno[]" class="lotno" placeholder="Heat / Lot" value="<?php echo (isset($w['lotno']) && $w['lotno'] !== '0') ? htmlspecialchars($w['lotno'], ENT_QUOTES, 'UTF-8') : '';?>" />
                                                                <input type="text" style="height:33px;   width:80px;  " id="price_<?php echo $c;?>" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" value="<?php echo $w['price'];?>" />
                                                                <input type="text" style="height:33px; width:100px; " class="total_amount" id="amount_<?php echo $c;?>" name="amount[]" onKeyUp="fun_invoice_net_total()" value="<?php echo $w['amount'];?>" />
                                                                <input type="text" style="height:33px; width:50px; " class="itemsgst" id="itemsgst_<?php echo $c;?>" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php echo $w['itemsgst'];?>" />
                                                                <input type="text" style="height:33px; width:50px; " class="itemcgst" id="itemcgst_<?php echo $c;?>" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php echo $w['itemcgst'];?>" />
                                                                <input type="text" style="height:33px; width:50px; " class="itemigst" id="itemigst_<?php echo $c;?>" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php echo $w['itemigst'];?>" />
                                                                <input type="text" style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_<?php echo $c;?>" name="itemgstrs[]" value="<?php echo $w['itemgstrs'];?>" />
                                                                
                                                                <select style="height:33px;  width:80px; " id="notrepeat_<?php echo $c;?>" name="notrepeat[]" class="notrepeat">
                                                                    <option value="0" <?php echo ($w['notrepeat'] == 0) ? 'selected' : ''; ?>>New</option>
                                                                    <option value="1" <?php echo ($w['notrepeat'] != 0) ? 'selected' : ''; ?>>Merge</option>
                                                                </select>
                                                              </div>
                                                              <?php 
                                                              $c++;
                                                          }
                                                      }
                                                      else
                                                      {
                                                          ?>
                                                          <div id="readrootjr101" style="display:;  margin-bottom:20px; margin-top:10px;">
                                                            <a style="margin-top:3px;" class="btn btn-danger pull-left"  onclick="fun_invoice_product_not_delete_msg(); " id="closebutton_">
                                                              <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                                            </a>
                                                            <input type="hidden" name="details_id[]" class="details_id" id="detailsid_"  value="0">
                                                            <input type="hidden" name="oldqty[]" class="oldqty" id="oldqty_"  value="0">
                                                            <input type="hidden" name="oldamt[]" class="oldamt" id="oldamt_"  value="0">
                                                            <input type="hidden" name="oldlot[]" class="oldlot" id="oldlot_"  value="0">
                                                            <input type="hidden" name="oldgrade[]" class="oldgrade" id="oldgrade_"  value="0">
                                                            <input type="hidden" name="oldpoid[]" class="oldpoid" id="oldpoid_"  value="0">
                                                            <input type="hidden" name="oldqc[]" class="oldqc" id="oldqc_"  value="0">
                                                            <input type="hidden" name="oldproduct[]" class="oldproduct" id="oldproduct_"  value="0">
                                                            <input type="hidden" name="oldpkg[]" class="oldpkg" id="oldpkg_"  value="0">
                                                            
                                                            <select  style="height:33px;   width:150px; margin-left:5px; " id="po_selector_" name="po_selector[]" class="po_selector" onChange="fun_on_po_change(this.id)">
                                                              <option value="">Select PO</option>
                                                            </select>
                                                            
                                                            <select  style="height:33px;   width:180px; margin-left:5px; " id="goods_" name="goods[]" class="goods" onChange="fun_on_product_change(this.id)">
                                                              <option value="">Select Product</option>
                                                            </select>

                                                            <input type="hidden" id="poid_" name="poid[]" class="poid" value="" />

                                                            <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="totalqty_" name="totalqty[]" class="totalqty" readonly />
                                                            <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="recqty_" name="recqty[]" class="recqty" readonly />
                                                            <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="remqty_" name="remqty[]" class="remqty" readonly />
                                                            <input type="text"   style="height:33px; width:80px; " class="amount_weight" id="net_" name="net[]"  onKeyUp="fun_invoice_price(this.id)" />
                                                            <select  style="height:33px;  width:70px; " id="unitname_" name="unitname[]" class="unitname">
                                                                <option value="">Select</option>
                                                                <?Php 
                                                                  foreach($unit as $c_unit)
                                                                  {
                                                                ?>
                                                                  <option  value="<?php echo $c_unit['unit_id'];?>">
                                                                      <?php echo $c_unit['name'];?>
                                                                  </option>
                                                                <?php
                                                                  }
                                                                ?>
                                                            </select>
                                                            <input type="text"   style="height:33px;   width:70px;  " id="hsn_" name="hsn[]" class="hsn" />
                                                            <input type="text"   style="height:33px; width:70px; "  id="package_" name="package[]" class="package" />
                                                            <input type="text"   style="height:33px; width:95px; "  id="lotno_" name="lotno[]" class="lotno" placeholder="Heat / Lot" />
                                                            <input type="text"   style="height:33px;   width:80px;  " id="price_" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" />
                                                            <input type="text"   style="height:33px; width:100px; " class="total_amount" id="amount_" name="amount[]" onKeyUp="fun_invoice_net_total()" />
                                                            <input type="text"   style="height:33px; width:50px; " class="itemsgst" id="itemsgst_" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                            <input type="text"   style="height:33px; width:50px; " class="itemcgst" id="itemcgst_" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                            <input type="text"   style="height:33px; width:50px; " class="itemigst" id="itemigst_" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                            <input type="text"   style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_" name="itemgstrs[]"  />
                                                            <select  style="height:33px;  width:80px; " id="notrepeat_" name="notrepeat[]" class="notrepeat">
                                                                <option value="0">New</option>
                                                                <option value="1">Merge</option>
                                                            </select>
                                                          </div>
                                                      <?php 
                                                      } 
                                                      ?>
                                                      </div>

                                                      <div class="form-group">
                                                        <span id="writerootjr"></span>
                                                        <input type="button" id="moreFields" class="btn btn-warning pull-left" style="width:80px" onclick="javascript:moreFields1('readrootjr','writerootjr');" value="Add" /> 
                                                      </div>   
                                                    
                                                      <br />
                                                      <br />
                                                      <br />

                                                      <div id="readrootjr" style="display:none;  margin-bottom:20px; margin-top:10px;">
                                                        <a style="margin-top:3px;" class="btn btn-danger pull-left"  onclick="this.parentNode.parentNode.removeChild(this.parentNode); fun_invoice_net_total(); " id="closebutton_">
                                                          <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                                        </a>
                                                        <input type="hidden" name="details_id[]" class="details_id" id="detailsid_"  value="0">
                                                        <input type="hidden" name="oldqty[]" class="oldqty" id="oldqty_"  value="0">
                                                        <input type="hidden" name="oldamt[]" class="oldamt" id="oldamt_"  value="0">
                                                        <input type="hidden" name="oldlot[]" class="oldlot" id="oldlot_"  value="0">
                                                        <input type="hidden" name="oldgrade[]" class="oldgrade" id="oldgrade_"  value="0">
                                                        <input type="hidden" name="oldpoid[]" class="oldpoid" id="oldpoid_"  value="0">
                                                        <input type="hidden" name="oldqc[]" class="oldqc" id="oldqc_"  value="0">
                                                        <input type="hidden" name="oldproduct[]" class="oldproduct" id="oldproduct_"  value="0">
                                                        <input type="hidden" name="oldpkg[]" class="oldpkg" id="oldpkg_"  value="0">
                                                        
                                                        <select  style="height:33px;   width:150px; margin-left:5px; " id="po_selector_" name="po_selector[]" class="po_selector" onChange="fun_on_po_change(this.id)">
                                                          <option value="">Select PO</option>
                                                        </select>
                                                        
                                                        <select  style="height:33px;   width:180px; margin-left:5px; " id="goods_" name="goods[]" class="goods" onChange="fun_on_product_change(this.id)">
                                                          <option value="">Select Product</option>
                                                        </select>

                                                        <input type="hidden" id="poid_" name="poid[]" class="poid" value="" />

                                                        <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="totalqty_" name="totalqty[]" class="totalqty" readonly />
                                                        <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="recqty_" name="recqty[]" class="recqty" readonly />
                                                        <input type="text"   style="height:33px;   width:80px; background-color:#f7f7f5;  " id="remqty_" name="remqty[]" class="remqty" readonly />
                                                        <input type="text"   style="height:33px; width:80px; " class="amount_weight" id="net_" name="net[]"  onKeyUp="fun_invoice_price(this.id)" />
                                                        <select  style="height:33px;  width:70px; " id="unitname_" name="unitname[]" class="unitname">
                                                            <option value="">Select</option>
                                                            <?Php 
                                                              foreach($unit as $c)
                                                              {
                                                            ?>
                                                              <option  value="<?php echo $c['unit_id'];?>">
                                                                  <?php echo $c['name'];?>
                                                              </option>
                                                            <?php
                                                              }
                                                            ?>
                                                        </select>
                                                        <input type="text"   style="height:33px;   width:70px;  " id="hsn_" name="hsn[]" class="hsn" />
                                                        <input type="text"   style="height:33px; width:70px; "  id="package_" name="package[]" class="package" />
                                                        <input type="text"   style="height:33px; width:95px; "  id="lotno_" name="lotno[]" class="lotno" placeholder="Heat / Lot" />
                                                        <input type="text"   style="height:33px;   width:80px;  " id="price_" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" />
                                                        <input type="text"   style="height:33px; width:100px; " class="total_amount" id="amount_" name="amount[]" onKeyUp="fun_invoice_net_total()" />
                                                        <input type="text"   style="height:33px; width:50px; " class="itemsgst" id="itemsgst_" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                        <input type="text"   style="height:33px; width:50px; " class="itemcgst" id="itemcgst_" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                        <input type="text"   style="height:33px; width:50px; " class="itemigst" id="itemigst_" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)"  />
                                                        <input type="text"   style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_" name="itemgstrs[]"  />
                                                        <select  style="height:33px;  width:80px; " id="notrepeat_" name="notrepeat[]" class="notrepeat">
                                                            <option value="0">New</option>
                                                            <option value="1">Merge</option>
                                                        </select>
                                                      </div>

                                                      
                                                    </div>
                                                    <!------------form close------------>
                                                  </div>			
                                                </div>
                                              </div>
                                            </div>
                                            <!------------Row 3 close------------>  


                                            <div class="col-md-12" style="margin-top:30px; margin-bottom:30px;">     
                                              <div style=" height:1px; width:100%; background-color:#74767d"></div>
                                            </div>
                                            
                                            <div class="col-md-12" >
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-4 control-label"><b>Total </b></label>
                                                <div class="col-sm-2" style="float:left"></div>
                                                <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="total_old"   value="<?php if(isset($res2[0]['total_old']) and $res2[0]['total_old']>0){if(isset($res2[0]['total_old'])){echo $res2[0]['total_old'];}}else{if(isset($res2[0]['total'])){echo $res2[0]['total'];}}?>"  onKeyUp="new_dis()">
                                                </div>
                                            </div>
                                      
                                
                                            <div class="col-md-12" style=" margin-top:5px;" >
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-2 control-label">Discount (%)</label>
                                                <div class="col-sm-1" style="float:left">
                                                  <input type="text"  class="form-control" id="dis_per"  value="<?php if(isset($res2[0]['dis_per']))echo $res2[0]['dis_per'];?>" placeholder="%" onKeyUp="new_dis()" >
                                                </div>
                                                <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="dis_amt"  value="<?php if(isset($res2[0]['dis_amt']))echo $res2[0]['dis_amt'];?>"   readonly>
                                                </div>
                                                <div class="col-sm-1" style="float:left">
                                                  Total + Discount Amt.
                                                </div>
                                                <div class="col-sm-2" style="float:left">
                                                  <input type="text" class="form-control" id="total"   value="<?php if(isset($res2[0]['total']))echo $res2[0]['total'];?>"   onKeyUp="fun_invoice_grand_total()">
                                                </div>
                                            </div>
                                  
                                            <!--------------------------------gst ajex---->  
                                            <div id="gst_type_div"> 
                                                <input type="hidden" name="gst_type"    id="gst_type" value="<?php if(isset($res2[0]['gst_type']))echo $res2[0]['gst_type'];?>">
                                            </div>
                                            <!--------------------------------gst ajex----> 
                                          
                                            <div class="col-md-12" style="margin-top:5px;">
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-4 control-label">
                                                  Total GST Amount (Without Discount)                 	
                                                </label>
                                                <div class="col-sm-2" style="float:left"></div>
                                                <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="gstcharge"  onKeyUp="fun_invoice_grand_total()" name="gstcharge" value="<?php if(isset($res2[0]['gstcharge']))echo $res2[0]['gstcharge'];?>"   >
                                                </div>
                                            </div>      
                                            
                                            <div class="col-md-12" style=" margin-top:5px;" >
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-2 control-label"><b>FFC</b></label>
                                            
                                                <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="ffc_charge" name="ffc_charge" placeholder="FFC Charge"  value="<?php if(isset($res2[0]['ffc_charge']))echo $res2[0]['ffc_charge'];?>">
                                                </div>
                                              
                                                <div class="col-sm-1" style="float:left">
                                                  <input type="text" class="form-control" id="ffc_gst_per" name="ffc_gst_per"  value="<?php if(isset($res2[0]['ffc_gst_per']))echo $res2[0]['ffc_gst_per'];?>" placeholder="%" onKeyUp="fun_ffc_gst(this.value)">
                                                </div>
                                              
                                                <div class="col-sm-1" style="float:left">
                                                  <input type="text" class="form-control" id="ffc_gst_amt" name="ffc_gst_amt"  value="<?php if(isset($res2[0]['ffc_gst_amt']))echo $res2[0]['ffc_gst_amt'];?>" readonly placeholder="GST Amt">
                                                </div>
                                              
                                                <div class="col-sm-2" style="float:left">
                                                  <input type="text" class="form-control" id="ffc_amt"  onKeyUp="fun_invoice_grand_total()" name="ffc_amt"  value="<?php if(isset($res2[0]['ffc_amt']))echo $res2[0]['ffc_amt'];?>" placeholder="FFC Total (Charge+GST)" >
                                                </div>
                                            </div>
                                  
                                            <div class="col-md-12"style="margin-top:5px;" >
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-4 control-label">Less: Rounded Off (-) </label>
                                                <div class="col-sm-2" style="float:left"></div>
                                                <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="roundoff" name="roundoff" placeholder=".00"  onKeyUp="fun_invoice_grand_total()" value="<?php if(isset($res2[0]['roundoff']))echo $res2[0]['roundoff'];?>">
                                                </div>
                                            </div>
                                            
                                            <div class="col-md-12" style="margin-top:30px; margin-bottom:30px;">     
                                                <div style=" height:1px; width:100%; background-color:#74767d"></div>
                                            </div>
                                          
                                            <div class="col-md-12" >
                                                <div class="col-sm-4" style="float:left"></div>
                                                <label for="input-Default" style="float:left" class="col-sm-2 control-label">Grand Total (Qty).   </label>
                                                <div class="col-sm-2" style="float:left">
                                                  <b>
                                                    <input type="text" class="form-control" id="amount_weight_sum" name="amount_weight_sum" readonly value="<?php if(isset($res2[0]['amount_weight_sum']))echo $res2[0]['amount_weight_sum'];?>">
                                                  </b>
                                                </div>
                                                
                                                <div class="col-sm-2" style="float:left"><span style="float:right">₹</span></div>
                                                  <div class="col-sm-2" style="float:left">
                                                    <input type="text" class="form-control" id="grandtotal" name="grandtotal" readonly value="<?php if(isset($res2[0]['grandtotal']))echo $res2[0]['grandtotal'];?>">
                                                  </div>
                                            </div>

                                  
                                  
                                            <div class="col-md-12" style="margin-top:30px; margin-bottom:30px;">     
                                                <div style=" height:1px; width:100%; background-color:#74767d"></div>
                                            </div>
                                            
                                            <div class="col-md-12" style="margin-top:30px; margin-bottom:30px;">   
                                                  <div class="panel-body">
                                                    <div class="col-md-12" style="height:80px;">
                                                      <label  >Remarks </label>
                                                      <textarea class="form-control" id="remarks" name="remarks"><?php if(isset($res2[0]['remarks'])){echo $res2[0]['remarks'];}?></textarea>
                                                    </div>
                                                  </div>
                                            </div>   
                                
                                            
                                            
                                            <div class="col-md-12" style="margin-top:30px; margin-bottom:30px;">     
                                              <div style=" height:1px; width:100%; background-color:#74767d"></div>
                                            </div>
                                          
                                          
     									

                                               
                                            <div class="col-md-12" style="margin-top:50px;">                            
                                              <div class="box-footer">
                                                    <div class="col-md" align="center" ><span id="wait" style="color:orange; display:none;"><div class="spinner spinner-info mr-3"></div></span>
                                                      Ready To Save <input type="checkbox" id="chk" name="checkbox[]" checked style="float:center">
                                                      <button type="button" class="btn btn-success" id="po_invoice_save" style="margin-left:50px;float:center" >Save</button>
                                                    </div>
                                              </div>
                                            </div>      
                          
                                    </div>
                                    
                                
                            </div>
                        </div>
                    </div>
                    
                </div><!-- end of main-content -->   


<?php $this->load->view('js/po_js');?>
<script>
// Overrides and custom methods for invoice via PO entry
(function() {
    if (!window._grnLotnoPrefilterBound) {
        window._grnLotnoPrefilterBound = true;
        $.ajaxPrefilter(function(options) {
            if (options && options.url && options.url.indexOf('Po/add_invoice_save') !== -1 && $('.lotno').length > 0) {
                if (typeof options.data === 'string' && options.data.indexOf('lotno=') === -1) {
                    var lotStr = '';
                    $('.lotno').each(function() {
                        lotStr = lotStr.concat('~').concat(String($(this).val() || '').replace(/~/g, ' '));
                    });
                    options.data += (options.data ? '&' : '') + 'lotno=' + encodeURIComponent(lotStr);
                }
            }
        });
    }
})();

function fun_supplier_changed_via_po(supplier_id) {
    if (!supplier_id) {
        $('.po_selector').html('<option value="">Select PO</option>');
        $('.goods').html('<option value="">Select Product</option>');
        return;
    }
    
    // 1. Get GST type
    jQuery.post("<?php echo base_url().'index.php/Supplier/get_supplier_basic_details';?>", 
    {
        id: supplier_id
    }, 
    function(data) {
        var out = data.split("~");
        $('#gst_type').val(out[0]);
    });

    // 2. Get PO list for this supplier
    $('.loader').show();
    jQuery.post("<?php echo base_url().'index.php/Po/get_active_pos_for_supplier';?>", 
    {
        supplier_id: supplier_id
    }, 
    function(data) {
        $('.po_selector').html(data);
        $('.goods').html('<option value="">Select Product</option>');
        $('.loader').hide();
    });
}

function fun_on_po_change(id) {
    var id2 = id.split("_");
    var id_no = id2[2] || '';
    
    var po_id = $('#' + id).val();
    var goods_select_id = "#goods_" + id_no;
    
    if (!po_id) {
        $(goods_select_id).html('<option value="">Select Product</option>');
        return;
    }
    
    $('.loader').show();
    jQuery.post("<?php echo base_url().'index.php/Po/get_pending_products_for_po';?>", 
    {
        po_id: po_id
    }, 
    function(data) {
        $(goods_select_id).html(data);
        $('.loader').hide();
    });
}

function fun_on_product_change(id) {
    var id2 = id.split("_");
    var id_no = id2[1] || '';
    
    var selectedOption = $('#' + id + ' option:selected');
    var poid_details_id = selectedOption.attr('data-po-details-id');
    
    // Set hidden input value
    $('#poid_' + id_no).val(poid_details_id);
    
    // Retrieve quantities, unit, hsn, and rate (price)
    fun_po_details(id);
}

// Override to support getting GST from PO and avoid NaN
function fun_po_details(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	
	var poid_id = "#poid_".concat(id_no);
	var poid_details_id=$(poid_id).val();
	
	var totalqty = "#totalqty_".concat(id_no);  
	var recqty = "#recqty_".concat(id_no);
	var remqty = "#remqty_".concat(id_no);
	var unitname = "#unitname_".concat(id_no);
	var hsn = "#hsn_".concat(id_no);
	var price = "#price_".concat(id_no);
	
	var itemsgst = "#itemsgst_".concat(id_no);
	var itemcgst = "#itemcgst_".concat(id_no);
	var itemigst = "#itemigst_".concat(id_no);
	
	$('.loader').show();
	setTimeout(function() {
		jQuery.post("<?php echo base_url().'index.php/Po/get_po_details';?>", 
		{
			poid_details_id:poid_details_id,
		}, 
		
		function(data, textStatus)
		{	
			var data2 = data.split("~");
			$(totalqty).val(data2[0]);
			$(recqty).val(data2[1]);
			$(remqty).val(data2[2]);
			
			$(unitname).val(data2[3]);
			$(hsn).val(data2[4]);
			$(price).val(data2[5]);
			
			// Set GST values from PO
			if (data2[6] !== undefined) { $(itemsgst).val(data2[6]); }
			if (data2[7] !== undefined) { $(itemcgst).val(data2[7]); }
			if (data2[8] !== undefined) { $(itemigst).val(data2[8]); }
			
			// Recalculate price and amount
			fun_invoice_price(id);
			
			$('.loader').hide();
		});
	});
}

function fun_invoice_price(id)
{
	var id2 = id.split("_");
	var id_no=id2[1];
	
	// net weight or qty
	var net_weight_val=$(`#net_${id_no}`).val();
	
	// price
	var prePrice_id_val=$(`#prePrice_${id_no}`).val();
	var discount_id_val=$(`#discount_${id_no}`).val();
	
	let price_id_val;
	if (prePrice_id_val !== undefined && prePrice_id_val !== null && prePrice_id_val !== "") {
		price_id_val = (+prePrice_id_val-((+prePrice_id_val)*((+discount_id_val)/100))).toFixed(2);
		$(`#price_${id_no}`).val(price_id_val);
	} else {
		price_id_val = $(`#price_${id_no}`).val() || 0;
	}
	
	// amount
	var amount_val = ((+net_weight_val)*(+price_id_val)).toFixed(2);
	$(`#amount_${id_no}`).val(amount_val);
	
	fun_invoice_gst(id);
	fun_invoice_net_weight();
}
</script>

