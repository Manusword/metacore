        

        <!-- ============ Body content start ============= -->
        <style>
        .po-item-row {
            margin-bottom: 15px !important;
            padding: 12px 10px 12px 55px !important;
            border: 1px solid var(--erp-border-strong) !important;
            border-radius: 6px !important;
            background-color: var(--erp-row-odd) !important;
            position: relative !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.25) !important;
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 12px 8px !important;
            align-items: flex-start !important;
            transition: all 0.25s ease;
        }
        .po-item-row:hover {
            border-color: #e37209 !important;
            box-shadow: 0 4px 12px rgba(227, 114, 9, 0.15) !important;
        }
        .po-item-row:nth-child(even) {
            background-color: var(--erp-surface-raised) !important;
        }
        .po-item-row[style*="display: none"], .po-item-row[style*="display:none"] {
            display: none !important;
        }
        .po-item-row .btn-danger, .po-item-row .btn-info {
            position: absolute !important;
            left: 8px !important;
            top: 25px !important;
            margin-top: 0 !important;
        }
        .po-item-row input, .po-item-row select {
            margin: 0 !important;
            background-color: var(--erp-surface-alt) !important;
            color: var(--erp-text-strong) !important;
            border: 1px solid var(--erp-border-strong) !important;
            border-radius: 4px !important;
            padding: 4px 6px !important;
        }
        .po-item-row input[readonly] {
            background-color: var(--erp-surface-2) !important;
            color: var(--erp-text-label) !important;
        }
        .po-input-group {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
        }
        .po-input-label {
            font-size: 10px !important;
            color: var(--erp-text-label) !important;
            font-weight: 700 !important;
            margin-bottom: 4px !important;
            text-transform: uppercase !important;
            letter-spacing: 0.5px !important;
        }
        .supplier-info-strip {
            background-color: var(--erp-row-odd);
            border: 1px solid var(--erp-border-strong);
            border-left: 3px solid #e37209;
            border-radius: 5px;
            padding: 10px 14px;
            margin-top: 12px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px 24px;
            font-size: 0.85rem;
            color: var(--erp-text);
        }
        .supplier-info-strip strong {
            color: var(--erp-text-muted);
            font-weight: 600;
            margin-right: 4px;
        }
        .po-section-label {
            color: #e37209;
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 10px;
        }
        </style>
        <div class="main-content">
                <div class="breadcrumb">
                    <h1>Purchase Order</h1>
                </div>
                <?php if (!empty($prefill_notice)): ?>
                <div class="alert alert-info" style="font-weight:600; font-size:13px; margin-bottom:12px;">
                    ✨ <?php echo htmlspecialchars($prefill_notice); ?>
                </div>
                <?php endif; ?>
                <div class="separator-breadcrumb border-top" ></div>
                <div class="row">
                    <div class="col-md-12">
                      <div class="card mb-4">
                            <div class="card-body">
                              <!--<div class="card-title" >New Purchase Order</div>-->
                                    <div class="form-row">
                                      
                                        <input type="hidden" id="url"  value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                                        <input type="hidden" name="id" id="id"  value="<?php if(isset($res2[0]['po_id']))echo $res2[0]['po_id'];?>">
                                        <input type="hidden" name="po_no" id="po_no"  value="<?php if(isset($res2[0]['po_no']))echo $res2[0]['po_no'];?>">
                                        <input type="hidden" name="current_stage" id="current_stage"  value="<?php if(isset($res2[0]['stage']))echo $res2[0]['stage'];?>">
                                            
                                        <div class="col-md-12" >
                                            <div class="panel panel-info">
                                                <?php
                                                    $po_row = isset($res2[0]) ? $res2[0] : array();
                                                    $po_type_val = isset($po_row['po_type']) ? $po_row['po_type'] : '';
                                                    $qut_date_val = (!empty($po_row['quotation_date']) && $po_row['quotation_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po_row['quotation_date']) : '';
                                                    $exp_del_val = (!empty($po_row['expected_delivery_date']) && $po_row['expected_delivery_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po_row['expected_delivery_date']) : '';
                                                    $sel_sup = isset($selected_supplier) && !empty($selected_supplier) ? $selected_supplier : array();
                                                    $s_person_name_val = isset($po_row['s_person_name']) && $po_row['s_person_name'] !== '' ? $po_row['s_person_name'] : (isset($sel_sup['con_name1']) ? $sel_sup['con_name1'] : '');
                                                    $s_person_mob_val = isset($po_row['s_person_mob']) && $po_row['s_person_mob'] !== '' ? $po_row['s_person_mob'] : (isset($sel_sup['con_mob1']) ? $sel_sup['con_mob1'] : '');
                                                    $s_email_val = isset($po_row['s_email']) && $po_row['s_email'] !== '' ? $po_row['s_email'] : (!empty($sel_sup['email']) ? $sel_sup['email'] : (isset($sel_sup['con_email1']) ? $sel_sup['con_email1'] : ''));

                                                    if(isset($res2[0]['po_date'])){$po_date1 = $this->Base->change_date_dmy($res2[0]['po_date']);}else{$po_date1=date('d-m-Y');}
                                                    if(isset($res2[0]['po_validity'])){$po_validity1 = $this->Base->change_date_dmy($res2[0]['po_validity']);}
                                                    else{$po_validity1 = $this->Base->change_date_dmy($this->Base->add_no_of_days_in_date_ymd(date('d-m-Y'),'+28'));}
                                                ?>
                                                <div class="panel-body">
                                                    <div class="form-row">
                                                        <div class="col-md-2 form-group">
                                                            <label>Select Supplier <span style="color:red;">*</span></label>
                                                            <select class="form-control" name="supplier_id" id="supplier_id" onChange="get_supplier_basic_details(this.value)">
                                                                <option <?php if(isset($res2[0]['supplier_id']) && $res2[0]['supplier_id']=='') echo "selected";?> value="">Select</option>
                                                                <?php foreach($supplier as $c): ?>
                                                                    <option <?php if(isset($res2[0]['supplier_id']) && $res2[0]['supplier_id']==$c['id']) echo "selected";?> value="<?php echo $c['id'];?>">
                                                                        <?php echo $c['name'];?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>PO Type</label>
                                                            <select class="form-control" name="po_type" id="po_type">
                                                                <option value="">Select</option>
                                                                <option <?php if($po_type_val=='RM') echo "selected";?> value="RM">Raw Material (RM)</option>
                                                                <option <?php if($po_type_val=='Consumable') echo "selected";?> value="Consumable">Consumable</option>
                                                                <option <?php if($po_type_val=='FG') echo "selected";?> value="FG">FG</option>
                                                                <option <?php if($po_type_val=='Other') echo "selected";?> value="Other">Other</option>
                                                            </select>
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>P.O No:</label>
                                                            <input type="text" class="form-control" readonly value="<?php if(isset($res2[0]['po_no'])){echo $res2[0]['po_no'];}else{ echo "Auto";}?>">
                                                        </div>

                                                        <?php if(isset($res2[0]['po_date'])): ?>
                                                            <div class="col-md-2 form-group">
                                                                <label>P.O Date: <span style="color:red;">*</span></label>
                                                                <input type="text" class="form-control" name="po_date" id="po_date" readonly value="<?php echo $po_date1;?>">
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="col-md-2 form-group">
                                                                <label>P.O Date: <span style="color:red;">*</span></label>
                                                                <input type="text" class="form-control" id="po_date" name="po_date" required value="<?php echo $po_date1;?>">
                                                            </div>
                                                        <?php endif; ?>

                                                        <div class="col-md-2 form-group">
                                                            <label>P.O Validity: <span style="color:red;">*</span></label>
                                                            <input type="text" class="form-control" id="po_valid" name="po_valid" required value="<?php echo $po_validity1;?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Expected Delivery Date:</label>
                                                            <input type="text" class="form-control" id="expected_delivery_date" name="expected_delivery_date" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo $exp_del_val;?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Quotation Ref:</label>
                                                            <input type="text" class="form-control" id="com_qut_ref" name="com_qut_ref" value="<?php if(isset($res2[0]['quotation_ref'])) echo htmlspecialchars($res2[0]['quotation_ref'], ENT_QUOTES, 'UTF-8');?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Quotation Date:</label>
                                                            <input type="text" class="form-control" id="quotation_date" name="quotation_date" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo $qut_date_val;?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Indent Ref:</label>
                                                            <input type="text" class="form-control" id="com_indent_ref" name="com_indent_ref" value="<?php if(isset($res2[0]['indent_ref'])) echo htmlspecialchars($res2[0]['indent_ref'], ENT_QUOTES, 'UTF-8');?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Supplier Contact Person:</label>
                                                            <input type="text" class="form-control" id="s_person_name" name="s_person_name" autocomplete="off" placeholder="Contact person" value="<?php echo htmlspecialchars($s_person_name_val, ENT_QUOTES, 'UTF-8');?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Contact Mobile:</label>
                                                            <input type="text" class="form-control" id="s_person_mob" name="s_person_mob" autocomplete="off" placeholder="Mobile no." value="<?php echo htmlspecialchars($s_person_mob_val, ENT_QUOTES, 'UTF-8');?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Supplier Email:</label>
                                                            <input type="email" class="form-control" id="s_email" name="s_email" autocomplete="off" placeholder="supplier@email.com" value="<?php echo htmlspecialchars($s_email_val, ENT_QUOTES, 'UTF-8');?>">
                                                        </div>
                                                    </div>

                                                    <!-- Live Supplier Info Bar -->
                                                    <div id="supplier_info_bar" class="supplier-info-strip" style="<?php echo empty($sel_sup) ? 'display:none;' : ''; ?>">
                                                        <span><strong>GSTIN:</strong> <span id="sup_info_gst"><?php echo !empty($sel_sup['gst_no']) ? htmlspecialchars($sel_sup['gst_no'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?></span></span>
                                                        <span><strong>GST Reg:</strong> <span id="sup_info_gst_reg"><?php echo !empty($sel_sup['gst_type']) ? htmlspecialchars($sel_sup['gst_type'], ENT_QUOTES, 'UTF-8') : 'Regular'; ?></span></span>
                                                        <span><strong>Tax Type:</strong> <span id="sup_info_tax_type" class="badge badge-warning text-dark"><?php echo !empty($sel_sup['computed_gst_type']) ? htmlspecialchars($sel_sup['computed_gst_type'], ENT_QUOTES, 'UTF-8') : (isset($res2[0]['gst_type']) ? htmlspecialchars($res2[0]['gst_type'], ENT_QUOTES, 'UTF-8') : '-'); ?></span></span>
                                                        <span><strong>Location:</strong> <span id="sup_info_state"><?php echo (!empty($sel_sup['city']) ? htmlspecialchars($sel_sup['city'], ENT_QUOTES, 'UTF-8').', ' : '').(!empty($sel_sup['state']) ? htmlspecialchars($sel_sup['state'], ENT_QUOTES, 'UTF-8') : '-'); ?></span></span>
                                                        <span><strong>Credit Days:</strong> <span id="sup_info_credit_days"><?php echo isset($sel_sup['credit_days']) && $sel_sup['credit_days'] > 0 ? $sel_sup['credit_days'].' Days' : '0 Days'; ?></span></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>


                                       

                                        <div class="col-md-12" >
                                            <div class="panel panel-white">
                                             <div class="col-md-12" style=" margin-top:10px;" ><hr></div>
                                                <!--
                                                <div class="panel-heading clearfix">
                                                    <h4 class="panel-title">Product Details</h4>
                                                </div>
                                                -->
                                                <div class="panel-body">

                                                            
                                                            <!------------Row 3 start------------>
                                                            <div class="col-md-12"  >
                                                                <div class="row-fluid">
                                                                    <div class="span12" >
                                                                        <div class="widget-box">
                                                                            <div class="widget-content nopadding"><!------------From start------------>

                                                                                <?php 
                                                                                //----------------------------------update case
                                                                                if(isset($res3) and count($res3)>0)
                                                                                {
                                                                                    $c=1000;
                                                                                    foreach($res3 as $w)
                                                                                    {
                                                                                        ?>
                                                                                        <div id="readrootjr101" class="po-item-row" style=" margin-bottom:20px; margin-top:10px;">
                                                                                            <?php 
                                                                                                if(!empty($w['rev_qunt']) and $w['rev_qunt']>0)
                                                                                                {
                                                                                                    ?>
                                                                                                    <a class="btn btn-info pull-left" onClick="fun_not_delete_msg()">
                                                                                                            <i class="nav-icon i-Close-Window" style="color: var(--erp-text-strong);"></i>
                                                                                                        </a>
                                                                                                    <?php
                                                                                                }
                                                                                                else
                                                                                                {
                                                                                                    ?>
                                                                                                        <a class="btn btn-danger pull-left"  onclick="delete_item(this.id);this.parentNode.parentNode.removeChild(this.parentNode); " id="closebutton_<?php echo $c;?>">
                                                                                                            <i class="nav-icon i-Close-Window" style="color: var(--erp-text-strong);"></i>
                                                                                                        </a>
                                                                                                    <?php 
                                                                                                }
                                                                                            ?>
                                                                                            <input type="hidden" name="po_details_id[]" class="po_details_id"  value="<?php if(isset($w['po_entry_details_id'])){echo $w['po_entry_details_id'];}else{echo 0;}?>" id="podetailsid_<?php echo $c;?>">
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Description Of Goods</span>
                                                                                                <?php 
                                                                                                $pname = "";
                                                                                                if(isset($w['product_id']))
                                                                                                {
                                                                                                    $product_id2=$w['product_id'];
                                                                                                    $product2 = $this->Productmodel->get_product_column_data_with_id($product_id2,'name');
                                                                                                    if (!empty($product2)) {
                                                                                                        $pname = $product2[0]['name'];
                                                                                                    }
                                                                                                }
                                                                                                ?>
                                                                                                <input type="text"   style="height:33px;   width:200px; " id="goods2_<?php echo $c;?>"  class="goods2" onKeyUp="fun_get_product(this.id,'goods2_','goods_','new_po')" value="<?php echo $pname;?>"  />
                                                                                            </div>
                                                                                            <input type="hidden" id="goods_<?php echo $c;?>"  name="goods[]" class="goods" value="<?php if(isset($w['product_id']))echo $w['product_id'];?>" />
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Details</span>
                                                                                                <input type="text"   style="height:33px;   width:200px; " class="goodsdetails" id="goodsdetails_<?php echo $c;?>" value="<?php if(isset($w['goodsdetails']))echo $w['goodsdetails'];?>" />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">HSN Code</span>
                                                                                                <input type="text"   style="height:33px;   width:70px;  " id="hsn_<?php echo $c;?>" name="hsn[]" class="hsn" value="<?php if(isset($w['hsn']))echo $w['hsn'];?>" />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">UOM</span>
                                                                                                <select  style="height:33px;   width:70px; " id="unitname_<?php echo $c;?>" name="unitname[]" class="unitname">
                                                                                                    <option value="">Select</option>
                                                                                                    <?Php 
                                                                                                        foreach($unit as $n)
                                                                                                        {
                                                                                                            ?>
                                                                                                                <option <?php if(isset($w['unitname_id'])){if($w['unitname_id']==$n['unit_id']){echo "selected";}}?>  value="<?php echo $n['unit_id'];?>">
                                                                                                                    <?php echo $n['name'];?>
                                                                                                                </option>
                                                                                                            <?php
                                                                                                        }
                                                                                                    ?>
                                                                                                </select>
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Quantity</span>
                                                                                                <input type="text"   style="height:33px; width:70px; " class="qunt" id="qunt_<?php echo $c;?>" name="qunt[]" value="<?php if(isset($w['qunt']))echo $w['qunt'];?>"  onKeyUp="fun_net_total1(this.id)"/>
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Rate</span>
                                                                                                <input type="text"   style="height:33px; width:100px; " id="rate_<?php echo $c;?>" name="rate[]" class="rate" onKeyUp="fun_net_total1(this.id)" value="<?php if(isset($w['rate']))echo $w['rate'];?>" />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Disc. %</span>
                                                                                                <input type="text"   style="height:33px; width:70px; "  id="disc_<?php echo $c;?>" name="disc[]"  class="disc" onKeyUp="fun_net_total1(this.id)"  value="<?php if(isset($w['disc']))echo $w['disc'];?>" />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Net Rate</span>
                                                                                                <input type="text"   style="height:33px; width:100px; " class="net" id="net_<?php echo $c;?>" name="net[]" value="<?php if(isset($w['net']))echo $w['net'];?>" readonly />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">Amount</span>
                                                                                                <input type="text"   style="height:33px; width:100px; " class="total_amount" id="amount_<?php echo $c;?>" name="amount[]" value="<?php if(isset($w['amount']))echo $w['amount'];?>" readonly />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">SGST %</span>
                                                                                                <input type="text"   style="height:33px; width:50px; " class="itemsgst" id="itemsgst_<?php echo $c;?>" name="itemsgst[]" onKeyUp="fun_gst(this.id)" value="<?php if(isset($w['itemsgst']))echo $w['itemsgst'];?>" />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">CGST %</span>
                                                                                                <input type="text"   style="height:33px; width:50px; " class="itemcgst" id="itemcgst_<?php echo $c;?>" name="itemcgst[]" onKeyUp="fun_gst(this.id)" value="<?php if(isset($w['itemcgst']))echo $w['itemcgst'];?>"  />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">IGST %</span>
                                                                                                <input type="text"   style="height:33px; width:50px; " class="itemigst" id="itemigst_<?php echo $c;?>" name="itemigst[]" onKeyUp="fun_gst(this.id)" value="<?php if(isset($w['itemigst']))echo $w['itemigst'];?>"  />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">GST Amount</span>
                                                                                                <input type="text"   style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_<?php echo $c;?>" name="itemgstrs[]" value="<?php if(isset($w['itemgstrs']))echo $w['itemgstrs'];?>" readonly />
                                                                                            </div>
                                                                                            <div class="po-input-group">
                                                                                                <span class="po-input-label">INFO</span>
                                                                                                <input type="text"   style="height:33px; width:200px;font-size:11px; " class="rowdiv" id="rowdiv_<?php echo $c;?>" readonly value="" />
                                                                                            </div>
                                                                                        </div>        

                                                                                    
                                                                                    <?php
                                                                                    $c++;
                                                                                    }//foreach
                                                                                }//if
                                                                                else
                                                                                {
                                                                                    //new entry case	
                                                                                    ?>
                                                                                    <div id="readrootjr101" class="po-item-row" style="display:;  margin-bottom:20px; margin-top:10px;">
                                                                                        <a class="btn btn-danger pull-left"  onclick="delete_item(this.id);this.parentNode.parentNode.removeChild(this.parentNode); " id="closebutton_">
                                                                                        <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                                                                        </a>
                                                                                        <input type="hidden" name="po_details_id[]" class="po_details_id"  value="0" id="podetailsid_">
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Description Of Goods</span>
                                                                                            <input type="text"   style="height:33px;   width:200px; " class="goods2" id="goods2_" onKeyUp="fun_get_product(this.id,'goods2_','goods_','new_po')" />
                                                                                        </div>
                                                                                        <input type="hidden"   style="height:33px;   width:40px; " id="goods_"  name="goods[]" class="goods" placeholder="P.id"  />
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Details</span>
                                                                                            <input type="text"   style="height:33px;   width:200px; " class="goodsdetails" id="goodsdetails_" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">HSN Code</span>
                                                                                            <input type="text"   style="height:33px;   width:70px;  " id="hsn_" name="hsn[]" class="hsn" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">UOM</span>
                                                                                            <select  style="height:33px;   width:70px; " id="unitname_" name="unitname[]" class="unitname">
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
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Quantity</span>
                                                                                            <input type="text"   style="height:33px; width:70px; " class="qunt" id="qunt_" name="qunt[]"  onKeyUp="fun_net_total1(this.id)"/>
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Rate</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " id="rate_" name="rate[]" class="rate" onKeyUp="fun_net_total1(this.id)" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Disc. %</span>
                                                                                            <input type="text"   style="height:33px; width:70px; "  id="disc_" name="disc[]" value="0" class="disc" onKeyUp="fun_net_total1(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Net Rate</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="net" id="net_" name="net[]" readonly  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Amount</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="total_amount" id="amount_" name="amount[]" readonly  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">SGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemsgst" id="itemsgst_" name="itemsgst[]" onKeyUp="fun_gst(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">CGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemcgst" id="itemcgst_" name="itemcgst[]" onKeyUp="fun_gst(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">IGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemigst" id="itemigst_" name="itemigst[]" onKeyUp="fun_gst(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">GST Amount</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_" name="itemgstrs[]"  readonly />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">INFO</span>
                                                                                            <input type="text"   style="height:33px; width:200px;font-size:11px; " class="rowdiv" id="rowdiv_"   readonly value="" />
                                                                                        </div>
                                                                                    </div>
                                                                                    <?php
                                                                                }//if
                                                                                ?>

                                                                                    <div class="form-group">
                                                                                        <span id="writerootjr"></span>
                                                                                        <input type="button" id="moreFields" class="btn btn-warning pull-left" style="width:80px" onclick="javascript:moreFields1('readrootjr','writerootjr');" value="Add" /> 
                                                                                    </div>   
                                                                                    <br />
                                                                                    <br />
                                                                                    <br />

                                                                                    <div id="readrootjr" class="po-item-row" style="display:none;  margin-bottom:20px; margin-top:10px;">
                                                                                        <a class="btn btn-danger pull-left"  onclick="delete_item(this.id);this.parentNode.parentNode.removeChild(this.parentNode); " id="closebutton_">
                                                                                            <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                                                                        </a>
                                                                                        <input type="hidden" name="po_details_id[]"  class="po_details_id"  value="0" id="podetailsid_">
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Description Of Goods</span>
                                                                                            <input type="text"   style="height:33px;   width:200px; "  class="goods2" id="goods2_" onKeyUp="fun_get_product(this.id,'goods2_','goods_','new_po')" />
                                                                                        </div>
                                                                                        <input type="hidden"   style="height:33px;   width:40px; " id="goods_"   name="goods[]" class="goods"  />
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Details</span>
                                                                                            <input type="text"   style="height:33px;   width:200px; " class="goodsdetails" id="goodsdetails_" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">HSN Code</span>
                                                                                            <input type="text"   style="height:33px;   width:70px;  " id="hsn_" name="hsn[]" class="hsn" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">UOM</span>
                                                                                            <select  style="height:33px;   width:70px; " id="unitname_" name="unitname[]" class="unitname">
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
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Quantity</span>
                                                                                            <input type="text"   style="height:33px; width:70px; " class="qunt" id="qunt_" name="qunt[]"  onKeyUp="fun_net_total1(this.id)"/>
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Rate</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " id="rate_" name="rate[]" class="rate" onKeyUp="fun_net_total1(this.id)" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Disc. %</span>
                                                                                            <input type="text"   style="height:33px; width:70px; "  id="disc_" name="disc[]" class="disc" value="0" onKeyUp="fun_net_total1(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Net Rate</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="net" id="net_" name="net[]" readonly  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">Amount</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="total_amount" id="amount_" name="amount[]"  readonly />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">SGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemsgst" id="itemsgst_" name="itemsgst[]"  onKeyUp="fun_gst(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">CGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemcgst" id="itemcgst_" name="itemcgst[]"  onKeyUp="fun_gst(this.id)"  />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">IGST %</span>
                                                                                            <input type="text"   style="height:33px; width:50px; " class="itemigst" id="itemigst_" name="itemigst[]"  onKeyUp="fun_gst(this.id)" />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">GST Amount</span>
                                                                                            <input type="text"   style="height:33px; width:100px; " class="itemgstrs" id="itemgstrs_" name="itemgstrs[]"  readonly />
                                                                                        </div>
                                                                                        <div class="po-input-group">
                                                                                            <span class="po-input-label">INFO</span>
                                                                                            <input type="text"   style="height:33px; width:200px;font-size:11px; " class="rowdiv" id="rowdiv_"   readonly value="" />
                                                                                        </div>

                                                                                    </div><!--readrootjr end-->


                                                            
                                                                            </div> <!------------form close------------>
                                                                        </div>			
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <!------------Row 3 close------------>  

    					

                                                </div><!---panel body end-->
                                            </div><!---panel white end-->
                                        </div><!---12 end-->

                                                            
                                        <div class="col-md-12" style="margin-top:50px;">
                                            <div class="panel panel-white">
                                                <!--
                                                <div class="panel-heading clearfix">
                                                    <h4 class="panel-title">Tax</h4>
                                                </div>
                                                -->
                                                <div class="panel-body">
                                                <div class="col-md-12" style=" margin-top:10px;" ><hr></div>
                                                  
                                                    
                                                    <div class="col-md-12" style=" margin-top:10px;">
                                                        <div class="col-sm-4" style="float:left"></div>
                                                            <label for="input-Default" class="col-sm-4 control-label" style="float:left"><b>Total <span style="color:red;">*</span></b></label>
                                                        <div class="col-sm-2" style="float:left"></div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="total_old"   value="<?php if(isset($res2[0]['total_old']) and $res2[0]['total_old']>0){if(isset($res2[0]['total_old'])){echo $res2[0]['total_old'];}}else{if(isset($res2[0]['total'])){echo $res2[0]['total'];}}?>"  onKeyUp="new_dis()">
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12"  style=" margin-top:10px;" >
                                                        <div class="col-sm-4" style="float:left"></div>
                                                         <label for="input-Default" class="col-sm-2 control-label" style="float:left">Discount (%)</label>
                                                        
                                                        <div class="col-sm-1" style="float:left">
                                                            <input type="text" class="form-control" id="dis_per"  value="<?php if(isset($res2[0]['dis_per']))echo $res2[0]['dis_per'];?>" placeholder="%" onKeyUp="new_dis()" >
                                                        </div>
                                                        
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="dis_amt"  value="<?php if(isset($res2[0]['dis_amt']))echo $res2[0]['dis_amt'];?>"    readonly>
                                                        </div>
                                                        
                                                        <div class="col-sm-1" style="float:left">
                                                            Total After Discount
                                                        </div>
                                                
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="total"   value="<?php if(isset($res2[0]['total']))echo $res2[0]['total'];?>"   onKeyUp="fun_grand_total()">
                                                        </div>
                                                    </div>

                                                    <!--------------------------------gst ajex---->  
                                                    <div id="gst_type_div"> 
                                                            <input type="hidden" name="gst_type"  id="gst_type" value="<?php if(isset($res2[0]['gst_type']))echo $res2[0]['gst_type'];?>">
                                                    </div>
                                                    <!--------------------------------gst ajex----> 
                                                    
                                                    <div class="col-md-12" style="margin-top:10px;">
                                                        <div class="col-sm-4" style="float:left"></div>
                                                        <label for="input-Default" class="col-sm-2 control-label" style="float:left">
                                                            GST Breakup (S / C / I)
                                                        </label>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="sgst_total" name="sgst_total" readonly placeholder="SGST" title="Total SGST" value="<?php if(isset($res2[0]['sgst_total'])) echo $res2[0]['sgst_total']; else echo '0.00';?>">
                                                        </div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="cgst_total" name="cgst_total" readonly placeholder="CGST" title="Total CGST" value="<?php if(isset($res2[0]['cgst_total'])) echo $res2[0]['cgst_total']; else echo '0.00';?>">
                                                        </div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="igst_total" name="igst_total" readonly placeholder="IGST" title="Total IGST" value="<?php if(isset($res2[0]['igst_total'])) echo $res2[0]['igst_total']; else echo '0.00';?>">
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12" style="margin-top:10px;">
                                                        <div class="col-sm-4" style="float:left"></div>
                                                        <label for="input-Default" class="col-sm-4 control-label" style="float:left">
                                                            Add: Total GST Amount
                                                        </label>
                                                        <div class="col-sm-2" style="float:left">
                                                        </div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="gstcharge" name="gstcharge" value="<?php if(isset($res2[0]['gstcharge']))echo $res2[0]['gstcharge'];?>"   onKeyUp="fun_grand_total()" >
                                                        </div>
                                                    </div>

                                                    <div class="col-md-12" style=" margin-top:10px;" >
                                                            <div class="col-sm-4" style="float:left"></div>
                                                            <label for="input-Default" class="col-sm-2 control-label" style="float:left"><b>FFC<span style="color:red;">*</span></b></label>
                                                            
                                                            <div class="col-sm-2" style="float:left">
                                                                <input type="text" class="form-control" id="ffc_charge" name="ffc_charge" placeholder="FFC Charge"  value="<?php if(isset($res2[0]['ffc_charge']))echo $res2[0]['ffc_charge'];?>" >
                                                            </div>
                                                        
                                                            <div class="col-sm-1" style="float:left">
                                                            <input type="text" class="form-control" id="ffc_gst_per" name="ffc_gst_per"  value="<?php if(isset($res2[0]['ffc_gst_per']))echo $res2[0]['ffc_gst_per'];?>" placeholder="%" onKeyUp="fun_ffc_gst(this.value)">
                                                            </div>
                                                        
                                                            <div class="col-sm-1" style="float:left">
                                                            <input type="text" class="form-control" id="ffc_gst_amt" name="ffc_gst_amt"  value="<?php if(isset($res2[0]['ffc_gst_amt']))echo $res2[0]['ffc_gst_amt'];?>" readonly>
                                                            </div>
                                                        
                                                            <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="ffc_amt" name="ffc_amt"  value="<?php if(isset($res2[0]['ffc_amt']))echo $res2[0]['ffc_amt'];?>"   onKeyUp="fun_grand_total()">
                                                            </div>
                                                    </div>
                                    
                                                    <div class="col-md-12"style="margin-top:10px;" >
                                                        <div class="col-sm-4" style="float:left"></div>
                                                        <label for="input-Default" class="col-sm-4 control-label" style="float:left">Less: Rounded Off (-) </label>
                                                        <div class="col-sm-2" style="float:left"></div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="roundoff" name="roundoff" placeholder=".00"  onKeyUp="fun_grand_total()" value="<?php if(isset($res2[0]['roundoff']))echo $res2[0]['roundoff'];?>">
                                                        </div>
                                                    </div> 

                                                    <div class="col-md-12" style=" margin-top:10px;" >
                                                        <div class="col-sm-3" style="float:left"></div>
                                                        <label for="input-Default" class="col-sm-1 control-label" style="float:left">Grand Total</label>
                                                        <div class="col-sm-5" style="float:left">
                                                                <input type="text" class="form-control" name="rs_word" id="rs_word" style="width:100%" value="<?php if(isset($res2[0]['amount_word']))echo htmlspecialchars($res2[0]['amount_word'], ENT_QUOTES, 'UTF-8');?>" required>
                                                        </div>
                                                        
                                                        <div class="col-sm-1" style="float:left"><span style="float:right; line-height:36px;">₹</span></div>
                                                        <div class="col-sm-2" style="float:left">
                                                            <input type="text" class="form-control" id="grandtotal" name="grandtotal" readonly value="<?php if(isset($res2[0]['grandtotal']))echo $res2[0]['grandtotal'];?>">
                                                        </div>
                                                    </div>
                                        
                                    
                                                </div><!---panel body end-->
                                            </div><!---panel white end-->
                                        </div><!---12 end--> 


                                        <div class="col-md-12" style="margin-top:30px">
                                            <div class="panel panel-white">
                                                <div class="panel-body">  
                                                        <div class="col-md-12" style=" margin-top:10px;" ><hr></div>
                                                        <div class="po-section-label">Terms, Delivery &amp; Internal Details</div>
                                                        <?php
                                                            $mtc_val = isset($res2[0]['mtc_required']) ? $res2[0]['mtc_required'] : 'No';
                                                            $terms_val = isset($res2[0]['terms_conditions']) ? $res2[0]['terms_conditions'] : (isset($default_terms) ? $default_terms : '');
                                                        ?>
                                                        <div class="form-row">
                                                            <div class="col-md-2 form-group">
                                                                <label>Remarks</label>
                                                                <input type="text" class="form-control" id="remarks" name="remarks" value="<?php if(isset($res2[0]['remarks'])){echo htmlspecialchars($res2[0]['remarks'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Delivery Schedule</label>
                                                                <input type="text" class="form-control" id="del_schedule" name="del_schedule" value="<?php if(isset($res2[0]['del_schedule'])){echo htmlspecialchars($res2[0]['del_schedule'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Payment Terms</label>
                                                                <input type="text" class="form-control" id="payment_terms" name="payment_terms" value="<?php if(isset($res2[0]['payment_terms'])){echo htmlspecialchars($res2[0]['payment_terms'], ENT_QUOTES, 'UTF-8');}else{ echo "45 Days";}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Place Of Delivery</label>
                                                                <input type="text" class="form-control" id="del_place" name="del_place" value="<?php if(isset($res2[0]['del_place'])){echo htmlspecialchars($res2[0]['del_place'], ENT_QUOTES, 'UTF-8');}else{ echo "At Work";}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Mode Of Dispatch</label>
                                                                <input type="text" class="form-control" id="mod_of_dis" name="mod_of_dis" value="<?php if(isset($res2[0]['mod_of_dis'])){echo htmlspecialchars($res2[0]['mod_of_dis'], ENT_QUOTES, 'UTF-8');}else{ echo "By Courier";}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Loading &amp; Packing Charge</label>
                                                                <input type="text" class="form-control" id="loading_charge" name="loading_charge" value="<?php if(isset($res2[0]['loading_charge'])){echo htmlspecialchars($res2[0]['loading_charge'], ENT_QUOTES, 'UTF-8');}else{ echo "NA";}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Order By <span style="color:red;">*</span></label>
                                                                <input type="text" class="form-control" id="order_by" name="order_by" value="<?php if(isset($res2[0]['order_by'])){echo htmlspecialchars($res2[0]['order_by'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Department <span style="color:red;">*</span></label>
                                                                <input type="text" class="form-control" id="department" name="department" value="<?php if(isset($res2[0]['department'])){echo htmlspecialchars($res2[0]['department'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>M/C No.</label>
                                                                <input type="text" class="form-control" id="mc_no" name="mc_no" value="<?php if(isset($res2[0]['mc_no'])){echo htmlspecialchars($res2[0]['mc_no'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>

                                                            <div class="col-md-2 form-group">
                                                                <label>Test Certificate (MTC)</label>
                                                                <select class="form-control" id="mtc_required" name="mtc_required">
                                                                    <option <?php if($mtc_val=='No') echo "selected";?> value="No">Not Required</option>
                                                                    <option <?php if($mtc_val=='Yes') echo "selected";?> value="Yes">Required (MTC)</option>
                                                                </select>
                                                            </div>

                                                            <div class="col-md-4 form-group">
                                                                <label>Terms &amp; Conditions / Warranty</label>
                                                                <textarea class="form-control" id="terms_conditions" name="terms_conditions" rows="2" placeholder="Special terms, inspection, warranty notes..."><?php echo htmlspecialchars($terms_val, ENT_QUOTES, 'UTF-8');?></textarea>
                                                            </div>
                                                        </div>
                                                </div><!---panel body end-->
                                            </div><!---panel white end-->
                                        </div><!---12 end-->


                                        
   
                                        <div class="col-md-12" style=" margin-top:10px;" ><hr></div>
                                               
                                               
                                            <div class="col-md-12" style="margin-top:50px;"> 
                                                                       
                                              <div class="box-footer">
                                                    <div class="col-md" align="center" ><span id="wait" style="color:orange; display:none;"><div class="spinner spinner-info mr-3"></div></span>
                                                      Ready To Save <input type="checkbox"  id="chk" name="checkbox[]"    style="float:center">
                                                      <button type="button" class="btn btn-success" id="po_save" style="margin-left:50px;float:center" >Save</button>
                                                    </div>
                                                </div>
                                            </div>   
                          
                                    </div>
                                    
                               
                            </div>
                        </div>
                    </div>
                    
                </div><!-- end of main-content -->   



<?php $this->load->view('js/po_js');?>





                                    
                                                    
                                    
                                                         
                                                
                                                    
     
                        
                        
                        
                        
                        
							
   
   
    	                                           
                                            
                                            
                                                   
                                                
                                                    
                                        
                                                    
                                                    
