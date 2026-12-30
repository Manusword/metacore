        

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
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .po-form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
        }
        .po-form-header h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--erp-text-strong);
        }
        .po-card-box {
            background-color: var(--erp-surface-raised);
            border: 1px solid var(--erp-border-strong);
            border-radius: 10px;
            padding: 18px 20px;
            margin-bottom: 18px;
        }
        .po-card-box label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--erp-text-label);
            margin-bottom: 4px;
        }
        .po-totals-box {
            background-color: var(--erp-surface);
            border: 1px solid var(--erp-border-strong);
            border-radius: 8px;
            padding: 16px 18px;
        }
        .po-totals-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .po-totals-row label {
            margin: 0;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--erp-text);
        }
        .po-rfq-pick-btn {
            background-color: #e37209 !important;
            border-color: #e37209 !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.78rem;
            padding: 0 10px;
            white-space: nowrap;
        }
        .po-rfq-pick-btn:hover {
            background-color: #c86106 !important;
            color: #ffffff !important;
        }
        #poRfqPickerModal .modal-content {
            background-color: var(--erp-surface-raised);
            color: var(--erp-text);
            border: 1px solid var(--erp-border-strong);
        }
        #poRfqPickerModal .modal-header {
            border-bottom: 1px solid var(--erp-border-strong);
            background-color: var(--erp-surface-alt);
        }
        #poRfqPickerModal .modal-title {
            color: var(--erp-text-strong);
            font-weight: 700;
        }
        #poRfqPickerModal .close {
            color: var(--erp-text-strong);
            opacity: 0.85;
        }
        #poRfqPickerModal table th {
            background-color: var(--erp-surface-alt);
            color: var(--erp-text-strong);
            border-color: var(--erp-border-strong);
            font-size: 0.76rem;
            text-transform: uppercase;
            white-space: nowrap;
        }
        #poRfqPickerModal table td {
            border-color: var(--erp-border);
            color: var(--erp-text);
            vertical-align: middle;
            font-size: 0.84rem;
        }
        .po-save-bar {
            background-color: var(--erp-surface);
            border: 1px solid var(--erp-border-strong);
            border-radius: 8px;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 18px;
        }
        .po-ready-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            cursor: pointer;
            font-weight: 700;
            font-size: 0.92rem;
            color: var(--erp-text-strong);
        }
        </style>
        <div class="main-content">
                <div class="po-form-header">
                    <h1><?php echo !empty($res2[0]['po_id']) ? ('Edit Purchase Order #' . htmlspecialchars($res2[0]['po_no'], ENT_QUOTES, 'UTF-8')) : 'New Purchase Order'; ?></h1>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <button type="button" class="btn btn-sm po-rfq-pick-btn" onclick="openPoRfqPicker()" style="padding: 6px 12px; border-radius: 6px;">
                            📋 Pick Quotation / RFQ
                        </button>
                        <a href="javascript:void(0)" onclick="showPage('Po/new_po_list')" class="btn btn-sm btn-secondary" style="padding: 6px 12px; border-radius: 6px; font-weight: 600;">
                            📄 PO Register
                        </a>
                    </div>
                </div>
                <?php if (!empty($prefill_notice)): ?>
                <div class="alert alert-info" style="font-weight:600; font-size:13px; margin-bottom:12px;">
                    ✨ <?php echo htmlspecialchars($prefill_notice); ?>
                </div>
                <?php endif; ?>
                <div class="separator-breadcrumb border-top" ></div>
                <div class="row">
                    <div class="col-md-12">
                      <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                            <div class="card-body">
                              <!--<div class="card-title" >New Purchase Order</div>-->
                                    <div class="form-row">
                                      
                                        <input type="hidden" id="url"  value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                                        <input type="hidden" name="id" id="id"  value="<?php if(isset($res2[0]['po_id']))echo $res2[0]['po_id'];?>">
                                        <input type="hidden" name="po_no" id="po_no"  value="<?php if(isset($res2[0]['po_no']))echo $res2[0]['po_no'];?>">
                                        <input type="hidden" name="current_stage" id="current_stage"  value="<?php if(isset($res2[0]['stage']))echo $res2[0]['stage'];?>">
                                            
                                        <div class="col-md-12" >
                                            <div class="po-section-label">1. Supplier &amp; Purchase Order Details</div>
                                            <div class="panel panel-info">
                                                <?php
                                                    $po_row = isset($res2[0]) ? $res2[0] : array();
                                                    $po_type_val = (isset($po_row['po_type']) && $po_row['po_type'] !== '') ? $po_row['po_type'] : 'RM';
                                                    $qut_date_val = (!empty($po_row['quotation_date']) && $po_row['quotation_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po_row['quotation_date']) : '';
                                                    $exp_del_val = (!empty($po_row['expected_delivery_date']) && $po_row['expected_delivery_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po_row['expected_delivery_date']) : '';
                                                    $sel_sup = isset($selected_supplier) && !empty($selected_supplier) ? $selected_supplier : array();
                                                    $s_person_name_val = isset($po_row['s_person_name']) && $po_row['s_person_name'] !== '' ? $po_row['s_person_name'] : (isset($sel_sup['con_name1']) ? $sel_sup['con_name1'] : '');
                                                    $s_person_mob_val = isset($po_row['s_person_mob']) && $po_row['s_person_mob'] !== '' ? $po_row['s_person_mob'] : (isset($sel_sup['con_mob1']) ? $sel_sup['con_mob1'] : '');
                                                    $s_email_val = isset($po_row['s_email']) && $po_row['s_email'] !== '' ? $po_row['s_email'] : (!empty($sel_sup['email']) ? $sel_sup['email'] : (isset($sel_sup['con_email1']) ? $sel_sup['con_email1'] : ''));

                                                    $exp_days_def = (isset($po_expire_days) && intval($po_expire_days) > 0) ? intval($po_expire_days) : 28;
                                                    if(isset($res2[0]['po_date'])){$po_date1 = $this->Base->change_date_dmy($res2[0]['po_date']);}else{$po_date1=date('d-m-Y');}
                                                    if(isset($res2[0]['po_validity'])){$po_validity1 = $this->Base->change_date_dmy($res2[0]['po_validity']);}
                                                    else{$po_validity1 = $this->Base->change_date_dmy($this->Base->add_no_of_days_in_date_ymd(date('d-m-Y'), '+' . $exp_days_def));}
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
                                                            <div class="input-group">
                                                                <input type="text" class="form-control" id="com_qut_ref" name="com_qut_ref" placeholder="Ref / Pick RFQ" value="<?php if(isset($res2[0]['quotation_ref'])) echo htmlspecialchars($res2[0]['quotation_ref'], ENT_QUOTES, 'UTF-8');?>">
                                                                <div class="input-group-append">
                                                                    <button type="button" class="btn po-rfq-pick-btn" onclick="openPoRfqPicker()" title="Select Quotation / RFQ from popup">🔍</button>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Quotation Date:</label>
                                                            <input type="text" class="form-control" id="quotation_date" name="quotation_date" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo $qut_date_val;?>">
                                                        </div>

                                                        <div class="col-md-2 form-group">
                                                            <label>Indent Ref:</label>
                                                            <div class="input-group">
                                                                <input type="text" class="form-control" id="com_indent_ref" name="com_indent_ref" placeholder="Ref / Pick Indent" value="<?php if(isset($res2[0]['indent_ref'])) echo htmlspecialchars($res2[0]['indent_ref'], ENT_QUOTES, 'UTF-8');?>">
                                                                <div class="input-group-append">
                                                                    <button type="button" class="btn po-rfq-pick-btn" onclick="openPoRfqPicker('indent')" title="Select Purchase Indent from popup">🔍</button>
                                                                </div>
                                                            </div>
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
                                             <div class="po-section-label">2. Ordered Items &amp; Rates</div>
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

                                                            
                                        <div class="col-md-12" style="margin-top:24px;">
                                            <hr>
                                            <div class="po-section-label">3. Tax &amp; Grand Total Summary</div>
                                            <!--------------------------------gst ajex---->  
                                            <div id="gst_type_div"> 
                                                    <input type="hidden" name="gst_type"  id="gst_type" value="<?php if(isset($res2[0]['gst_type']))echo $res2[0]['gst_type'];?>">
                                            </div>
                                            <!--------------------------------gst ajex---->
                                            <div class="row justify-content-end">
                                                <div class="col-lg-8 col-md-12">
                                                    <div class="po-totals-box">
                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-4 col-form-label font-weight-bold">Sub Total <span style="color:red;">*</span></label>
                                                            <div class="col-sm-4"></div>
                                                            <div class="col-sm-4">
                                                                <input type="text" class="form-control text-right font-weight-bold" id="total_old" value="<?php if(isset($res2[0]['total_old']) and $res2[0]['total_old']>0){if(isset($res2[0]['total_old'])){echo $res2[0]['total_old'];}}else{if(isset($res2[0]['total'])){echo $res2[0]['total'];}}?>" onKeyUp="new_dis()">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-3 col-form-label">Discount (%)</label>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control text-right" id="dis_per" value="<?php if(isset($res2[0]['dis_per']))echo $res2[0]['dis_per'];?>" placeholder="%" onKeyUp="new_dis()">
                                                            </div>
                                                            <div class="col-sm-3">
                                                                <input type="text" class="form-control text-right" id="dis_amt" value="<?php if(isset($res2[0]['dis_amt']))echo $res2[0]['dis_amt'];?>" placeholder="Disc. Amt" readonly>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <input type="text" class="form-control text-right font-weight-bold" id="total" value="<?php if(isset($res2[0]['total']))echo $res2[0]['total'];?>" placeholder="Taxable Total" title="Total After Discount" onKeyUp="fun_grand_total()">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-3 col-form-label">GST Breakup (S / C / I)</label>
                                                            <div class="col-sm-3">
                                                                <input type="text" class="form-control text-right" id="sgst_total" name="sgst_total" readonly placeholder="SGST" title="Total SGST" value="<?php if(isset($res2[0]['sgst_total'])) echo $res2[0]['sgst_total']; else echo '0.00';?>">
                                                            </div>
                                                            <div class="col-sm-3">
                                                                <input type="text" class="form-control text-right" id="cgst_total" name="cgst_total" readonly placeholder="CGST" title="Total CGST" value="<?php if(isset($res2[0]['cgst_total'])) echo $res2[0]['cgst_total']; else echo '0.00';?>">
                                                            </div>
                                                            <div class="col-sm-3">
                                                                <input type="text" class="form-control text-right" id="igst_total" name="igst_total" readonly placeholder="IGST" title="Total IGST" value="<?php if(isset($res2[0]['igst_total'])) echo $res2[0]['igst_total']; else echo '0.00';?>">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-8 col-form-label">Add: Total GST Amount</label>
                                                            <div class="col-sm-4">
                                                                <input type="text" class="form-control text-right" id="gstcharge" name="gstcharge" value="<?php if(isset($res2[0]['gstcharge']))echo $res2[0]['gstcharge'];?>" onKeyUp="fun_grand_total()">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-3 col-form-label font-weight-bold">Freight / FFC</label>
                                                            <div class="col-sm-3">
                                                                <input type="text" class="form-control text-right" id="ffc_charge" name="ffc_charge" placeholder="FFC Charge" value="<?php if(isset($res2[0]['ffc_charge']))echo $res2[0]['ffc_charge'];?>">
                                                            </div>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control text-right" id="ffc_gst_per" name="ffc_gst_per" value="<?php if(isset($res2[0]['ffc_gst_per']))echo $res2[0]['ffc_gst_per'];?>" placeholder="GST %" onKeyUp="fun_ffc_gst(this.value)">
                                                            </div>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control text-right" id="ffc_gst_amt" name="ffc_gst_amt" value="<?php if(isset($res2[0]['ffc_gst_amt']))echo $res2[0]['ffc_gst_amt'];?>" placeholder="GST" readonly>
                                                            </div>
                                                            <div class="col-sm-2">
                                                                <input type="text" class="form-control text-right" id="ffc_amt" name="ffc_amt" value="<?php if(isset($res2[0]['ffc_amt']))echo $res2[0]['ffc_amt'];?>" placeholder="Total" onKeyUp="fun_grand_total()">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-2">
                                                            <label class="col-sm-8 col-form-label">Less: Rounded Off (-)</label>
                                                            <div class="col-sm-4">
                                                                <input type="text" class="form-control text-right" id="roundoff" name="roundoff" placeholder="0.00" onKeyUp="fun_grand_total()" value="<?php if(isset($res2[0]['roundoff']))echo $res2[0]['roundoff'];?>">
                                                            </div>
                                                        </div>

                                                        <div class="form-group row align-items-center mb-0 pt-2" style="border-top: 2px solid #e37209;">
                                                            <label class="col-sm-2 col-form-label font-weight-bold" style="color: #e37209;">Grand Total</label>
                                                            <div class="col-sm-6">
                                                                <input type="text" class="form-control" name="rs_word" id="rs_word" placeholder="Amount in words..." value="<?php if(isset($res2[0]['amount_word']))echo htmlspecialchars($res2[0]['amount_word'], ENT_QUOTES, 'UTF-8');?>" required>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <div class="input-group">
                                                                    <div class="input-group-prepend">
                                                                        <span class="input-group-text font-weight-bold" style="background-color: #e37209; color: #fff; border-color: #e37209;">₹</span>
                                                                    </div>
                                                                    <input type="text" class="form-control text-right font-weight-bold" style="font-size: 1.05rem; color: var(--erp-green) !important;" id="grandtotal" name="grandtotal" readonly value="<?php if(isset($res2[0]['grandtotal']))echo $res2[0]['grandtotal'];?>">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div><!---12 end--> 


                                        <div class="col-md-12" style="margin-top:24px">
                                            <div class="panel panel-white">
                                                <div class="panel-body">  
                                                        <div class="col-md-12" style=" margin-top:10px;" ><hr></div>
                                                        <div class="po-section-label">4. Terms, Delivery &amp; Internal Details</div>
                                                        <?php
                                                            $mtc_val = (isset($res2[0]['mtc_required']) && $res2[0]['mtc_required'] !== '') ? $res2[0]['mtc_required'] : 'Yes';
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
                                                                <label>Order By</label>
                                                                <input type="text" class="form-control" id="order_by" name="order_by" value="<?php if(isset($res2[0]['order_by'])){echo htmlspecialchars($res2[0]['order_by'], ENT_QUOTES, 'UTF-8');}?>">
                                                            </div>
                                                            
                                                            <div class="col-md-2 form-group">
                                                                <label>Department</label>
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


                                        
   
                                        <div class="col-md-12" style="margin-top:18px;">
                                            <div class="po-save-bar">
                                                <input type="hidden" id="po_direct_approve_flag" value="0">
                                                <span id="wait" style="color:#e37209; display:none;"><div class="spinner spinner-info mr-2"></div></span>
                                                <label class="po-ready-label" for="chk">
                                                    <input type="checkbox" id="chk" name="checkbox[]" checked style="width:18px; height:18px; accent-color:#e37209;">
                                                    Ready To Save
                                                </label>
                                                <button type="button" class="btn btn-success px-4 font-weight-bold" id="po_save">
                                                    💾 <?php echo !empty($res2[0]['po_id']) ? 'Update Purchase Order' : 'Save Purchase Order'; ?>
                                                </button>
                                                <?php
                                                    $can_direct_approve = (!isset($is_owner_admin) || $is_owner_admin)
                                                        && (empty($res2[0]['stage']) || !in_array((string)$res2[0]['stage'], array('4', '5'), true));
                                                    if ($can_direct_approve):
                                                ?>
                                                <button type="button" class="btn px-4 font-weight-bold" id="po_save_direct_approve" onclick="submitPoDirectApprove()" style="background:linear-gradient(135deg,#e37209,#c85f04); color:#ffffff; border:none; box-shadow:0 4px 10px rgba(227,114,9,0.28);">
                                                    ⚡ Save &amp; Direct Approve (Owner)
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                          
                                    </div>
                                    
                               
                            </div>
                        </div>
                    </div>
                    
                </div><!-- end of main-content -->   

<!-- Quotation / RFQ / Indent Picker Modal -->
<div class="modal fade" id="poRfqPickerModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header py-2 px-3">
                <h5 class="modal-title">📋 Select Quotation / RFQ / Purchase Indent</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body p-3">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
                    <div class="d-flex flex-wrap" style="gap: 6px;" id="poPickerTabBtns">
                        <button type="button" class="btn btn-sm font-weight-bold po-picker-tab-btn" data-tab="rfq" onclick="switchPoPickerTab('rfq')" style="background:#e37209;color:#fff;">
                            ⚖ Supplier RFQs (<?php echo isset($rfq_list) ? count($rfq_list) : 0; ?>)
                        </button>
                        <button type="button" class="btn btn-sm font-weight-bold po-picker-tab-btn" data-tab="quote" onclick="switchPoPickerTab('quote')" style="background:var(--erp-surface-2);color:var(--erp-text-strong);border:1px solid var(--erp-border-strong);">
                            📄 Quotations (<?php echo isset($sales_quote_list) ? count($sales_quote_list) : 0; ?>)
                        </button>
                        <button type="button" class="btn btn-sm font-weight-bold po-picker-tab-btn" data-tab="indent" onclick="switchPoPickerTab('indent')" style="background:var(--erp-surface-2);color:var(--erp-text-strong);border:1px solid var(--erp-border-strong);">
                            📝 Purchase Indents (<?php echo isset($indent_list) ? count($indent_list) : 0; ?>)
                        </button>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 8px;">
                        <input type="text" id="poRfqFilterInput" class="form-control form-control-sm" style="width: 260px;" placeholder="🔍 Filter by No, Product, Party..." oninput="filterPoRfqRows(this.value)">
                        <a href="javascript:void(0)" onclick="$('#poRfqPickerModal').modal('hide'); showPage('Commercial/procurement');" class="btn btn-sm btn-outline-warning font-weight-bold">
                            + New RFQ / Indent
                        </a>
                    </div>
                </div>

                <!-- Tab 1: Supplier RFQs -->
                <div id="poPickerTab_rfq" class="po-picker-pane">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0" id="poRfqPickerTable">
                            <thead>
                                <tr>
                                    <th>RFQ / Quote No</th>
                                    <th>Date</th>
                                    <th>Product &amp; Grade</th>
                                    <th class="text-right">Qty (Kg)</th>
                                    <th>L1 Supplier</th>
                                    <th class="text-right">Rate (₹)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center" style="width: 110px;">Select</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($rfq_list)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4" style="color: var(--erp-text-muted);">
                                        No Supplier RFQs found yet. Create one in <strong>Commercial → Procurement</strong> or switch to the <strong>Quotations / Indents</strong> tab above.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($rfq_list as $rfq):
                                    $rfq_id = intval($rfq['id']);
                                    $rfq_no = (string)($rfq['rfq_no'] ?? '');
                                    $rfq_dt = (!empty($rfq['rfq_date']) && $rfq['rfq_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($rfq['rfq_date']) : '-';
                                    $rfq_prod = (string)($rfq['prod_label'] ?: ($rfq['product_name'] ?? ''));
                                    $rfq_grade = (string)($rfq['grade_name'] ?? '');
                                    $rfq_qty = floatval($rfq['qty_kg'] ?? 0);
                                    $rfq_sup = (string)($rfq['selected_supplier_name'] ?? '-');
                                    $rfq_rate = floatval($rfq['selected_rate'] ?? 0);
                                    $rfq_st = (string)($rfq['status'] ?? 'Open');
                                    $search_blob = strtolower($rfq_no . ' ' . $rfq_prod . ' ' . $rfq_grade . ' ' . $rfq_sup . ' ' . $rfq_st);
                                ?>
                                <tr class="po-rfq-row" data-search="<?php echo htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8'); ?>">
                                    <td style="font-family:monospace; font-weight:700; color:#e37209;"><?php echo htmlspecialchars($rfq_no, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($rfq_dt, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($rfq_prod, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <?php if ($rfq_grade !== ''): ?>
                                            <span class="badge badge-info ml-1"><?php echo htmlspecialchars($rfq_grade, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-weight-bold"><?php echo number_format($rfq_qty, 2); ?></td>
                                    <td><?php echo htmlspecialchars($rfq_sup, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-right font-weight-bold" style="color: var(--erp-green);">₹<?php echo number_format($rfq_rate, 2); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo (stripos($rfq_st, 'PO') !== false) ? 'badge-success' : 'badge-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($rfq_st, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="pickPoRfq(<?php echo $rfq_id; ?>)">
                                            ✓ Select
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 2: Quotations -->
                <div id="poPickerTab_quote" class="po-picker-pane" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Quotation No</th>
                                    <th>Date</th>
                                    <th>Party / Reference</th>
                                    <th class="text-right">Grand Total (₹)</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center" style="width: 110px;">Select</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($sales_quote_list)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4" style="color: var(--erp-text-muted);">No Quotations found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($sales_quote_list as $sq):
                                    $q_no = (string)($sq['quote_no'] ?? '');
                                    $q_dt = (!empty($sq['quote_date']) && $sq['quote_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($sq['quote_date']) : '';
                                    $q_party = (string)($sq['customer_name'] ?? '-');
                                    $q_amt = floatval($sq['grand_total'] ?? 0);
                                    $q_st = (string)($sq['status'] ?? 'Draft');
                                    $search_blob = strtolower($q_no . ' ' . $q_party . ' ' . $q_st);
                                ?>
                                <tr class="po-rfq-row" data-search="<?php echo htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8'); ?>">
                                    <td style="font-family:monospace; font-weight:700; color:#e37209;"><?php echo htmlspecialchars($q_no, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($q_dt ?: '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($q_party, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                    <td class="text-right font-weight-bold" style="color: var(--erp-green);">₹<?php echo number_format($q_amt, 2); ?></td>
                                    <td class="text-center"><span class="badge badge-info"><?php echo htmlspecialchars($q_st, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="pickPoQuoteRef('<?php echo htmlspecialchars($q_no, ENT_QUOTES, 'UTF-8'); ?>', '<?php echo htmlspecialchars($q_dt, ENT_QUOTES, 'UTF-8'); ?>')">
                                            ✓ Select
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Tab 3: Purchase Indents -->
                <div id="poPickerTab_indent" class="po-picker-pane" style="display:none;">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Indent No</th>
                                    <th>Date</th>
                                    <th>Product &amp; Grade</th>
                                    <th class="text-right">Req Qty</th>
                                    <th>Needed By</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center" style="width: 110px;">Select</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($indent_list)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4" style="color: var(--erp-text-muted);">No Purchase Indents found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($indent_list as $ind):
                                    $ind_id = intval($ind['id']);
                                    $ind_no = (string)($ind['indent_no'] ?? '');
                                    $ind_dt = (!empty($ind['indent_date']) && $ind['indent_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($ind['indent_date']) : '-';
                                    $ind_need = (!empty($ind['needed_by']) && $ind['needed_by'] !== '0000-00-00') ? $this->Base->change_date_dmy($ind['needed_by']) : '-';
                                    $ind_prod = (string)($ind['product_name'] ?? '');
                                    $ind_grade = (string)($ind['grade_name'] ?? '');
                                    $ind_qty = floatval($ind['req_qty'] ?? 0);
                                    $ind_st = (string)($ind['status'] ?? 'Pending');
                                    $search_blob = strtolower($ind_no . ' ' . $ind_prod . ' ' . $ind_grade . ' ' . $ind_st);
                                ?>
                                <tr class="po-rfq-row" data-search="<?php echo htmlspecialchars($search_blob, ENT_QUOTES, 'UTF-8'); ?>">
                                    <td style="font-family:monospace; font-weight:700; color:#e37209;"><?php echo htmlspecialchars($ind_no, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($ind_dt, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($ind_prod, ENT_QUOTES, 'UTF-8'); ?></strong>
                                        <?php if ($ind_grade !== ''): ?>
                                            <span class="badge badge-info ml-1"><?php echo htmlspecialchars($ind_grade, ENT_QUOTES, 'UTF-8'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-right font-weight-bold"><?php echo number_format($ind_qty, 2); ?></td>
                                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($ind_need, ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td class="text-center">
                                        <span class="badge <?php echo ($ind_st === 'Approved' || stripos($ind_st, 'PO') !== false) ? 'badge-success' : 'badge-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($ind_st, ENT_QUOTES, 'UTF-8'); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-success font-weight-bold" onclick="pickPoIndent(<?php echo $ind_id; ?>)">
                                            ✓ Select
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchPoPickerTab(tab) {
    $('.po-picker-pane').hide();
    $('#poPickerTab_' + tab).show();
    $('#poPickerTabBtns .po-picker-tab-btn').each(function(){
        if ($(this).attr('data-tab') === tab) {
            $(this).css({ background: '#e37209', color: '#ffffff', borderColor: '#e37209' });
        } else {
            $(this).css({ background: 'var(--erp-surface-2)', color: 'var(--erp-text-strong)', borderColor: 'var(--erp-border-strong)' });
        }
    });
}
function openPoRfqPicker(defaultTab) {
    var tab = defaultTab || (<?php echo !empty($rfq_list) ? "'rfq'" : (!empty($sales_quote_list) ? "'quote'" : "'indent'"); ?>);
    switchPoPickerTab(tab);
    $('#poRfqFilterInput').val('');
    filterPoRfqRows('');
    $('#poRfqPickerModal').modal('show');
    setTimeout(function(){ $('#poRfqFilterInput').focus(); }, 250);
}
function filterPoRfqRows(q) {
    var needle = $.trim((q || '').toLowerCase());
    $('#poRfqPickerModal tbody tr.po-rfq-row').each(function(){
        var blob = ($(this).attr('data-search') || '').toLowerCase();
        $(this).toggle(needle === '' || blob.indexOf(needle) !== -1);
    });
}
function pickPoRfq(rfqId) {
    $('#poRfqPickerModal').modal('hide');
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open');
    if (typeof showPage === 'function') {
        showPage('Po/add/rfq/' + rfqId);
    } else {
        window.location.href = "<?php echo base_url('index.php/Welcome/home?Po/add/rfq/'); ?>" + rfqId;
    }
}
function pickPoIndent(indentId) {
    $('#poRfqPickerModal').modal('hide');
    $('.modal-backdrop').remove();
    $('body').removeClass('modal-open');
    if (typeof showPage === 'function') {
        showPage('Po/add/indent/' + indentId);
    } else {
        window.location.href = "<?php echo base_url('index.php/Welcome/home?Po/add/indent/'); ?>" + indentId;
    }
}
function pickPoQuoteRef(quoteNo, quoteDate) {
    $('#com_qut_ref').val(quoteNo);
    if (quoteDate) {
        $('#quotation_date').val(quoteDate);
    }
    $('#poRfqPickerModal').modal('hide');
}
<?php if (!empty($prefill_notice)): ?>
setTimeout(function() {
    if (typeof fun_net_total === 'function') {
        fun_net_total();
    }
}, 200);
<?php endif; ?>
</script>

<?php $this->load->view('js/po_js');?>
<script>
(function() {
    var PO_LAST_RATES = <?php echo json_encode(isset($rm_last_rate_map) && is_array($rm_last_rate_map) ? $rm_last_rate_map : new stdClass()); ?>;

    function getRowBenchmarkRate($row) {
        var pid = parseInt($row.find('.goods').val() || 0, 10);
        var infoTxt = String($row.find('.rowdiv').val() || '');
        var m = infoTxt.match(/This Sup:\s*Rs\s*([0-9]+(?:\.[0-9]+)?)/i) || infoTxt.match(/Other:\s*Rs\s*([0-9]+(?:\.[0-9]+)?)/i);
        if (m && parseFloat(m[1]) > 0) return parseFloat(m[1]);
        if (pid > 0 && PO_LAST_RATES[pid] && parseFloat(PO_LAST_RATES[pid]) > 0) {
            return parseFloat(PO_LAST_RATES[pid]);
        }
        return 0;
    }

    function refreshPoRateSpikeBadges() {
        $('.po-item-row').each(function() {
            var $row = $(this);
            if ($row.attr('id') === 'readrootjr' || $row.css('display') === 'none') return;
            var $badge = $row.find('.po-spike-badge');
            if (!$badge.length) {
                $badge = $('<div class="po-spike-badge" style="font-size:10.5px; font-weight:700; margin-top:3px;"></div>');
                $row.find('.net').parent().append($badge);
            }
            var netRate = parseFloat($row.find('.net').val() || $row.find('.rate').val() || 0);
            var bench = getRowBenchmarkRate($row);
            if (netRate > 0 && bench > 0) {
                var spikePct = ((netRate - bench) / bench) * 100.0;
                if (spikePct >= 10.0) {
                    $badge.html('<span style="color:var(--erp-red);">🔴 Spike +' + spikePct.toFixed(1) + '% vs Last ₹' + bench.toFixed(2) + '</span>');
                } else if (spikePct >= 5.0) {
                    $badge.html('<span style="color:var(--erp-amber);">🟠 +' + spikePct.toFixed(1) + '% vs Last ₹' + bench.toFixed(2) + '</span>');
                } else if (spikePct <= -2.0) {
                    $badge.html('<span style="color:var(--erp-green);">🟢 ' + spikePct.toFixed(1) + '% vs Last ₹' + bench.toFixed(2) + '</span>');
                } else {
                    $badge.html('<span style="color:var(--erp-text-muted);">Last: ₹' + bench.toFixed(2) + '</span>');
                }
            } else {
                $badge.empty();
            }
        });
    }

    window.checkPoSupplierRateSpikes = function() {
        var spikes = [];
        $('.po-item-row').each(function() {
            var $row = $(this);
            if ($row.attr('id') === 'readrootjr' || $row.css('display') === 'none') return;
            var pid = parseInt($row.find('.goods').val() || 0, 10);
            var qty = parseFloat($row.find('.qunt').val() || 0);
            var netRate = parseFloat($row.find('.net').val() || $row.find('.rate').val() || 0);
            var bench = getRowBenchmarkRate($row);
            if (pid > 0 && qty > 0 && netRate > 0 && bench > 0) {
                var pct = ((netRate - bench) / bench) * 100.0;
                if (pct >= 10.0) {
                    var pname = $.trim($row.find('.goods2').val() || ('Product #' + pid));
                    var extraRs = Math.round(qty * (netRate - bench));
                    spikes.push('• ' + pname + ': PO Rate ₹' + netRate.toFixed(2) + ' vs Last Rate ₹' + bench.toFixed(2) + ' (+' + pct.toFixed(1) + '%, Extra ₹' + extraRs.toLocaleString('en-IN') + ')');
                }
            }
        });
        if (spikes.length > 0) {
            return confirm(
                '🛡️ SUPPLIER RATE SPIKE GUARD (+10% ABOVE LAST RATE)!\n\n' +
                spikes.join('\n') +
                '\n\nDo you still want to save this Purchase Order at the higher rate?'
            );
        }
        return true;
    };

    $(document).off('keyup.poSpike change.poSpike focusout.poSpike', '.po-item-row .rate, .po-item-row .disc, .po-item-row .qunt, .po-item-row .goods2')
        .on('keyup.poSpike change.poSpike focusout.poSpike', '.po-item-row .rate, .po-item-row .disc, .po-item-row .qunt, .po-item-row .goods2', function() {
            setTimeout(refreshPoRateSpikeBadges, 120);
        });
    setTimeout(refreshPoRateSpikeBadges, 250);

    // Guard normal #po_save click for rate spikes & reset direct_approve=0
    var poSaveBtn = document.getElementById('po_save');
    if (poSaveBtn) {
        poSaveBtn.addEventListener('click', function(ev) {
            if (!window._poBypassResetFlag) {
                $('#po_direct_approve_flag').val('0');
            }
            window._poBypassResetFlag = false;
            if (!window.checkPoSupplierRateSpikes()) {
                ev.stopImmediatePropagation();
                ev.preventDefault();
                $('#po_direct_approve_flag').val('0');
                return false;
            }
        }, true);
    }

    window.submitPoDirectApprove = function() {
        $('#chk').prop('checked', true);
        $('#po_direct_approve_flag').val('1');
        window._poBypassResetFlag = true;
        $('#po_save').trigger('click');
    };

    if (!window._poDirectApprovePrefilterBound) {
        window._poDirectApprovePrefilterBound = true;
        $.ajaxPrefilter(function(options) {
            if (options && options.url && options.url.indexOf('Po/save') !== -1) {
                var da = $('#po_direct_approve_flag').val() === '1' ? '1' : '0';
                if (typeof options.data === 'string' && options.data.indexOf('direct_approve=') === -1) {
                    options.data += (options.data ? '&' : '') + 'direct_approve=' + da;
                }
                setTimeout(function() { $('#po_direct_approve_flag').val('0'); }, 50);
            }
        });
    }
})();
</script>





                                    
                                                    
                                    
                                                         
                                                
                                                    
     
                        
                        
                        
                        
                        
							
   
   
    	                                           
                                            
                                            
                                                   
                                                
                                                    
                                        
                                                    
                                                    
