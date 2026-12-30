<?php
    $is_edit = isset($res2[0]['product_invoice_entry_id']) && $res2[0]['product_invoice_entry_id'] > 0;
    $inv = isset($res2[0]) ? $res2[0] : array();
    $sel_sup = isset($selected_supplier) && !empty($selected_supplier) ? $selected_supplier : array();

    $product_invoice_save_date1 = !empty($inv['product_invoice_save_date'])
        ? $this->Base->change_date_dmy($inv['product_invoice_save_date'])
        : date('d-m-Y');

    $invoice_date1 = (!empty($inv['invoice_date']) && $inv['invoice_date'] !== '0000-00-00')
        ? $this->Base->change_date_dmy($inv['invoice_date'])
        : date('d-m-Y');

    $due_date1 = (!empty($inv['due_date']) && $inv['due_date'] !== '0000-00-00')
        ? $this->Base->change_date_dmy($inv['due_date'])
        : '';

    $inv_type_val = isset($inv['type']) && $inv['type'] !== '' ? $inv['type'] : ($is_edit ? '' : 'Invoice');
?>

<style>
    .inv-section-title {
        color: #e37209;
        font-size: 0.9rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--erp-border-strong);
        padding-bottom: 6px;
        margin-top: 22px;
        margin-bottom: 14px;
    }
    .inv-section-title:first-of-type {
        margin-top: 0;
    }
    .inv-supplier-strip {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 5px;
        padding: 10px 14px;
        margin-top: 8px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px 24px;
        font-size: 0.85rem;
        color: var(--erp-text);
    }
    .inv-supplier-strip strong {
        color: var(--erp-text-muted);
        font-weight: 600;
        margin-right: 4px;
    }
    .inv-item-row {
        margin-bottom: 14px !important;
        padding: 12px 10px 12px 54px !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 6px !important;
        background-color: var(--erp-row-odd) !important;
        position: relative !important;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25) !important;
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 10px 8px !important;
        align-items: flex-start !important;
        transition: border-color 0.2s ease;
    }
    .inv-item-row:hover {
        border-color: #e37209 !important;
    }
    .inv-item-row:nth-child(even) {
        background-color: var(--erp-surface-raised) !important;
    }
    .inv-item-row[style*="display: none"], .inv-item-row[style*="display:none"] {
        display: none !important;
    }
    .inv-item-row .btn-danger {
        position: absolute !important;
        left: 8px !important;
        top: 24px !important;
        margin-top: 0 !important;
    }
    .inv-item-row input, .inv-item-row select {
        margin: 0 !important;
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 4px !important;
        padding: 4px 6px !important;
        height: 33px !important;
    }
    .inv-item-row input[readonly] {
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-label) !important;
    }
    .inv-item-row input.remqty {
        color: var(--erp-cyan-bright) !important;
        font-weight: 700 !important;
    }
    .inv-input-group {
        display: flex !important;
        flex-direction: column !important;
        align-items: flex-start !important;
    }
    .inv-input-label {
        font-size: 10px !important;
        color: var(--erp-text-label) !important;
        font-weight: 700 !important;
        margin-bottom: 4px !important;
        text-transform: uppercase !important;
        letter-spacing: 0.4px !important;
    }
    .inv-totals-box {
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px;
        margin-top: 10px;
    }
    .inv-totals-box label {
        color: var(--erp-text-label);
        font-weight: 600;
        font-size: 0.85rem;
        margin-bottom: 0;
        line-height: 34px;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3" style="gap: 10px;">
        <div>
            <h1 style="margin: 0; font-size: 1.5rem; color: var(--erp-text-strong);">
                <?php echo $is_edit ? 'Edit Purchase Invoice (Against PO)' : 'Purchase Invoice Against PO'; ?>
            </h1>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add_invoice" class="btn btn-outline-light btn-sm">
                Direct Invoice (Without PO)
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/invoice_list" class="btn btn-outline-light btn-sm">
                View Invoice List
            </a>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                <div class="card-body">

                    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                    <input type="hidden" name="id" id="id" value="<?php if(isset($inv['product_invoice_entry_id'])) echo $inv['product_invoice_entry_id'];?>">
                    <input type="hidden" name="old_entry_date" id="old_entry_date" value="<?php if(isset($inv['product_invoice_save_date'])) echo $inv['product_invoice_save_date'];?>">
                    <input type="hidden" name="old_invoice_no" id="old_invoice_no" value="<?php if(isset($inv['product_invoice_save_no'])) echo $inv['product_invoice_save_no'];?>">
                    <input type="hidden" name="same_company" id="same_company" value="No">
                    <div id="gst_type_div">
                        <input type="hidden" name="gst_type" id="gst_type" value="<?php if(isset($inv['gst_type'])) echo htmlspecialchars($inv['gst_type'], ENT_QUOTES, 'UTF-8');?>">
                    </div>

                    <!-- 1. Invoice & Supplier Details -->
                    <div class="inv-section-title">Invoice &amp; Supplier Details</div>
                    <div class="form-row">
                        <div class="col-md-2 form-group">
                            <label for="product_invoice_save_date">Receive Date <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="product_invoice_save_date" id="product_invoice_save_date" required autocomplete="off" value="<?php echo $product_invoice_save_date1;?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="supplier_id">Select Supplier <span style="color:#e37209;">*</span></label>
                            <select class="js-states form-control" style="width: 100%" name="supplier_id" id="supplier_id" onChange="fun_gst_type_and_po_product_invoice_entry(this.value)">
                                <option <?php if(!isset($inv['supplier_id']) || $inv['supplier_id']=='') echo "selected";?> value="">Select Supplier</option>
                                <?php foreach($supplier as $c): ?>
                                    <option <?php if(isset($inv['supplier_id']) && $inv['supplier_id']==$c['id']) echo "selected";?> value="<?php echo $c['id'];?>">
                                        <?php echo htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8');?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="type">Bill Type <span style="color:#e37209;">*</span></label>
                            <select class="form-control" name="type" id="type">
                                <option value="">Select</option>
                                <option <?php if($inv_type_val=='Invoice') echo "selected";?> value="Invoice">Invoice</option>
                                <option <?php if($inv_type_val=='Challan') echo "selected";?> value="Challan">Challan</option>
                            </select>
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="invoice_no">Invoice / Challan No. <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="invoice_no" id="invoice_no" autocomplete="off" placeholder="e.g. INV-001" value="<?php if(isset($inv['invoice_no'])) echo htmlspecialchars($inv['invoice_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="invoice_date">Invoice / Challan Date <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="invoice_date" id="invoice_date" required autocomplete="off" value="<?php echo $invoice_date1;?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="due_date">Payment Due Date</label>
                            <input type="text" class="form-control" name="due_date" id="due_date" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo $due_date1;?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="po_ref_no">PO Ref. Note (Optional)</label>
                            <input type="text" class="form-control" name="po_ref_no" id="po_ref_no" autocomplete="off" placeholder="Reference note" value="<?php if(isset($inv['po_ref_no'])) echo htmlspecialchars($inv['po_ref_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <?php if ($is_edit): ?>
                        <div class="col-md-2 form-group">
                            <label for="status">Bill Status</label>
                            <select class="form-control" name="status" id="status">
                                <option value="Active" <?php if(isset($inv['status']) && $inv['status'] == 'Active') echo 'selected';?>>Active</option>
                                <option value="Cancelled" <?php if(isset($inv['status']) && $inv['status'] == 'Cancelled') echo 'selected';?>>Cancelled</option>
                                <option value="Returned" <?php if(isset($inv['status']) && $inv['status'] == 'Returned') echo 'selected';?>>Material Returned</option>
                            </select>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Live Supplier Info Bar -->
                    <div id="inv_supplier_info_bar" class="inv-supplier-strip" data-credit-days="<?php echo isset($sel_sup['credit_days']) ? (int)$sel_sup['credit_days'] : 0; ?>" style="<?php echo empty($sel_sup) ? 'display:none;' : ''; ?>">
                        <span><strong>GSTIN:</strong> <span id="inv_sup_gst"><?php echo !empty($sel_sup['gst_no']) ? htmlspecialchars($sel_sup['gst_no'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?></span></span>
                        <span><strong>GST Reg:</strong> <span id="inv_sup_gst_reg"><?php echo !empty($sel_sup['gst_type']) ? htmlspecialchars($sel_sup['gst_type'], ENT_QUOTES, 'UTF-8') : 'Regular'; ?></span></span>
                        <span><strong>Tax Type:</strong> <span id="inv_sup_tax_type" class="badge badge-warning text-dark"><?php echo !empty($sel_sup['computed_gst_type']) ? htmlspecialchars($sel_sup['computed_gst_type'], ENT_QUOTES, 'UTF-8') : (isset($inv['gst_type']) ? htmlspecialchars($inv['gst_type'], ENT_QUOTES, 'UTF-8') : '-'); ?></span></span>
                        <span><strong>Location:</strong> <span id="inv_sup_loc"><?php echo (!empty($sel_sup['city']) ? htmlspecialchars($sel_sup['city'], ENT_QUOTES, 'UTF-8').', ' : '').(!empty($sel_sup['state']) ? htmlspecialchars($sel_sup['state'], ENT_QUOTES, 'UTF-8') : '-'); ?></span></span>
                        <span><strong>Credit Days:</strong> <span id="inv_sup_credit"><?php echo isset($sel_sup['credit_days']) && $sel_sup['credit_days'] > 0 ? $sel_sup['credit_days'].' Days' : '0 Days'; ?></span></span>
                    </div>

                    <!-- 2. Transport & Gate Entry -->
                    <div class="inv-section-title">Transport &amp; Gate Entry</div>
                    <div class="form-row">
                        <div class="col-md-3 form-group">
                            <label for="transport_mode">Transport Mode</label>
                            <input type="text" class="form-control" name="transport_mode" id="transport_mode" autocomplete="off" placeholder="By Road / Courier" value="<?php if(isset($inv['transport_mode'])) echo htmlspecialchars($inv['transport_mode'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="vehicle_no">Vehicle No.</label>
                            <input type="text" class="form-control" name="vehicle_no" id="vehicle_no" style="text-transform:uppercase;" autocomplete="off" placeholder="RJ14XX0000" value="<?php if(isset($inv['vehicle_no'])) echo htmlspecialchars($inv['vehicle_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="gate_pass_no">Gate Entry No.</label>
                            <input type="text" class="form-control" name="gate_pass_no" id="gate_pass_no" autocomplete="off" value="<?php if(isset($inv['gate_pass_no'])) echo htmlspecialchars($inv['gate_pass_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="eway_bill_no">E-Way Bill No.</label>
                            <input type="text" class="form-control" name="eway_bill_no" id="eway_bill_no" autocomplete="off" placeholder="12-digit EWB" value="<?php if(isset($inv['eway_bill_no'])) echo htmlspecialchars($inv['eway_bill_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="lr_no">LR / GR No.</label>
                            <input type="text" class="form-control" name="lr_no" id="lr_no" autocomplete="off" placeholder="LR / Bilty No." value="<?php if(isset($inv['lr_no'])) echo htmlspecialchars($inv['lr_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>
                    </div>

                    <!-- 3. PO Item Details -->
                    <div class="inv-section-title">PO Item Details</div>
                    <div id="invoice_items_container">
                        <?php
                        if (isset($res3) && count($res3) > 0)
                        {
                            $c = 1000;
                            foreach ($res3 as $w)
                            {
                                $product_id = $w['product_id'];
                                $supplier_id = $w['supplier_id'];
                                $po_tot_qty = isset($w['total_po_qty']) ? $w['total_po_qty'] : '';
                                $po_rec_qty = isset($w['total_rec']) ? $w['total_rec'] : '';
                                $po_rem_qty = (is_numeric($po_tot_qty) && is_numeric($po_rec_qty)) ? ($po_tot_qty - $po_rec_qty) : '';
                                ?>
                                <div id="readrootjr<?php echo $c;?>" class="inv-item-row">
                                    <a class="btn btn-danger btn-sm" onclick="fun_invoice_product_not_delete_msg();" id="closebutton_<?php echo $c;?>" title="Cannot delete saved item">
                                        <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                    </a>
                                    <input type="hidden" name="details_id[]" class="details_id" value="<?php echo isset($w['details_id']) ? $w['details_id'] : 0;?>" id="detailsid_<?php echo $c;?>">
                                    <input type="hidden" name="oldqty[]" class="oldqty" value="<?php echo isset($w['net']) ? $w['net'] : 0;?>" id="oldqty_<?php echo $c;?>">
                                    <input type="hidden" name="oldamt[]" class="oldamt" value="<?php echo isset($w['amount']) ? $w['amount'] : 0;?>" id="oldamt_<?php echo $c;?>">
                                    <input type="hidden" name="oldlot[]" class="oldlot" value="<?php echo isset($w['lotno']) ? $w['lotno'] : 0;?>" id="oldlot_<?php echo $c;?>">
                                    <input type="hidden" name="oldgrade[]" class="oldgrade" value="<?php echo isset($w['product_grade_id']) ? $w['product_grade_id'] : 0;?>" id="oldgrade_<?php echo $c;?>">
                                    <input type="hidden" name="oldpoid[]" class="oldpoid" value="<?php echo isset($w['poid']) ? $w['poid'] : 0;?>" id="oldpoid_<?php echo $c;?>">
                                    <input type="hidden" name="oldqc[]" class="oldqc" value="<?php echo isset($w['qc_check']) ? $w['qc_check'] : 0;?>" id="oldqc_<?php echo $c;?>">
                                    <input type="hidden" name="oldproduct[]" class="oldproduct" value="<?php echo isset($w['product_id']) ? $w['product_id'] : 0;?>" id="oldproduct_<?php echo $c;?>">
                                    <input type="hidden" name="oldpkg[]" class="oldpkg" value="<?php echo isset($w['package']) ? $w['package'] : 0;?>" id="oldpkg_<?php echo $c;?>">

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Description Of Goods</span>
                                        <select style="width:170px;" id="goods_<?php echo $c;?>" name="goods[]" class="goods" onChange="get_po_no_form_supplier_and_product_invoice_entry(this.id)">
                                            <option value="">Select</option>
                                            <?php
                                            $out = $this->Pomodel->get_po_details_with_supplier_id($supplier_id);
                                            foreach ($out as $r) {
                                                $out2 = $this->Productmodel->get_product_data_with_id($r['product_id']);
                                                $opt_name = !empty($out2[0]['name']) ? $out2[0]['name'] : 'Product #'.$r['product_id'];
                                                ?>
                                                <option <?php if(isset($w['product_id']) && $w['product_id']==$r['product_id']) echo "selected";?> value="<?php echo $r['product_id'];?>"><?php echo htmlspecialchars($opt_name, ENT_QUOTES, 'UTF-8');?></option>
                                                <?php
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">PO No.</span>
                                        <select style="width:115px;" id="poid_<?php echo $c;?>" name="poid[]" class="poid" onChange="fun_po_details(this.id)">
                                            <option value="">Select</option>
                                            <?php
                                            $product2 = $this->Pomodel->get_product_data_with_id_all($supplier_id, $product_id);
                                            foreach ($product2 as $p) {
                                                ?>
                                                <option <?php if(isset($w['poid']) && $w['poid']==$p['po_entry_details_id']) echo "selected";?> value="<?php echo $p['po_entry_details_id'];?>"><?php echo htmlspecialchars($p['po_no'], ENT_QUOTES, 'UTF-8');?></option>
                                                <?php
                                            }
                                            ?>
                                        </select>
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">PO Qty</span>
                                        <input type="text" style="width:70px;" id="totalqty_<?php echo $c;?>" name="totalqty[]" class="totalqty" readonly value="<?php echo $po_tot_qty;?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Received</span>
                                        <input type="text" style="width:70px;" id="recqty_<?php echo $c;?>" name="recqty[]" class="recqty" readonly value="<?php echo $po_rec_qty;?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Remaining</span>
                                        <input type="text" style="width:70px;" id="remqty_<?php echo $c;?>" name="remqty[]" class="remqty" readonly value="<?php echo $po_rem_qty;?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Rec. Qty</span>
                                        <input type="text" style="width:75px;" class="amount_weight" id="net_<?php echo $c;?>" name="net[]" onKeyUp="fun_invoice_price(this.id)" value="<?php if(isset($w['net'])) echo $w['net'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Unit</span>
                                        <select style="width:72px;" id="unitname_<?php echo $c;?>" name="unitname[]" class="unitname">
                                            <option value="">Select</option>
                                            <?php foreach($unit as $u): ?>
                                                <option <?php if(isset($w['unitname_id']) && $w['unitname_id']==$u['unit_id']) echo "selected";?> value="<?php echo $u['unit_id'];?>"><?php echo $u['name'];?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">HSN</span>
                                        <input type="text" style="width:75px;" id="hsn_<?php echo $c;?>" name="hsn[]" class="hsn" value="<?php if(isset($w['hsn'])) echo $w['hsn'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Pkgs</span>
                                        <input type="text" style="width:60px;" id="package_<?php echo $c;?>" name="package[]" class="package" value="<?php if(isset($w['package'])) echo $w['package'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Lot / Heat No.</span>
                                        <input type="text" style="width:95px;" id="lotno_<?php echo $c;?>" name="lotno[]" class="lotno" placeholder="Heat / Lot" value="<?php echo (isset($w['lotno']) && $w['lotno'] !== '0') ? htmlspecialchars($w['lotno'], ENT_QUOTES, 'UTF-8') : '';?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">PO Rate</span>
                                        <input type="text" style="width:85px;" id="price_<?php echo $c;?>" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" value="<?php if(isset($w['price'])) echo $w['price'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Amount</span>
                                        <input type="text" style="width:95px;" class="total_amount" id="amount_<?php echo $c;?>" name="amount[]" onKeyUp="fun_invoice_net_total()" value="<?php if(isset($w['amount'])) echo $w['amount'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">SGST %</span>
                                        <input type="text" style="width:52px;" class="itemsgst" id="itemsgst_<?php echo $c;?>" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php if(isset($w['itemsgst'])) echo $w['itemsgst'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">CGST %</span>
                                        <input type="text" style="width:52px;" class="itemcgst" id="itemcgst_<?php echo $c;?>" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php if(isset($w['itemcgst'])) echo $w['itemcgst'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">IGST %</span>
                                        <input type="text" style="width:52px;" class="itemigst" id="itemigst_<?php echo $c;?>" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)" value="<?php if(isset($w['itemigst'])) echo $w['itemigst'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">GST Amt</span>
                                        <input type="text" style="width:85px;" class="itemgstrs" id="itemgstrs_<?php echo $c;?>" name="itemgstrs[]" readonly value="<?php if(isset($w['itemgstrs'])) echo $w['itemgstrs'];?>" />
                                    </div>

                                    <div class="inv-input-group">
                                        <span class="inv-input-label">Stock Entry</span>
                                        <select style="width:72px;" id="notrepeat_<?php echo $c;?>" name="notrepeat[]" class="notrepeat">
                                            <option <?php if(isset($w['notrepeat']) && $w['notrepeat']==0) echo "selected";?> value="0">New</option>
                                            <option <?php if(isset($w['notrepeat']) && $w['notrepeat']==1) echo "selected";?> value="1">Merge</option>
                                        </select>
                                    </div>
                                </div>
                                <?php
                                $c++;
                            }
                        }
                        else
                        {
                            ?>
                            <div id="readrootjr101" class="inv-item-row">
                                <a class="btn btn-danger btn-sm" onclick="this.parentNode.parentNode.removeChild(this.parentNode); fun_invoice_net_total(); fun_invoice_net_weight();" id="closebutton_" title="Remove row">
                                    <i class="nav-icon i-Close-Window" style="color:white;"></i>
                                </a>
                                <input type="hidden" name="details_id[]" class="details_id" id="detailsid_" value="0">
                                <input type="hidden" name="oldqty[]" class="oldqty" id="oldqty_" value="0">
                                <input type="hidden" name="oldamt[]" class="oldamt" id="oldamt_" value="0">
                                <input type="hidden" name="oldlot[]" class="oldlot" id="oldlot_" value="0">
                                <input type="hidden" name="oldgrade[]" class="oldgrade" id="oldgrade_" value="0">
                                <input type="hidden" name="oldpoid[]" class="oldpoid" id="oldpoid_" value="0">
                                <input type="hidden" name="oldqc[]" class="oldqc" id="oldqc_" value="0">
                                <input type="hidden" name="oldproduct[]" class="oldproduct" id="oldproduct_" value="0">
                                <input type="hidden" name="oldpkg[]" class="oldpkg" id="oldpkg_" value="0">

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Description Of Goods</span>
                                    <select style="width:170px;" id="goods_" name="goods[]" class="goods" onChange="get_po_no_form_supplier_and_product_invoice_entry(this.id)">
                                        <option value="">Select Supplier first</option>
                                        <?php
                                        if (isset($inv['supplier_id']) && $inv['supplier_id'] > 0) {
                                            $out3 = $this->Pomodel->get_po_details_with_supplier_id($inv['supplier_id']);
                                            foreach ($out3 as $r) {
                                                $out2 = $this->Productmodel->get_product_data_with_id($r['product_id']);
                                                $opt_name = !empty($out2[0]['name']) ? $out2[0]['name'] : 'Product #'.$r['product_id'];
                                                ?>
                                                <option value="<?php echo $r['product_id'];?>"><?php echo htmlspecialchars($opt_name, ENT_QUOTES, 'UTF-8');?></option>
                                                <?php
                                            }
                                        }
                                        ?>
                                    </select>
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">PO No.</span>
                                    <select style="width:115px;" id="poid_" name="poid[]" class="poid" onChange="fun_po_details(this.id)">
                                        <option value="">Select</option>
                                    </select>
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">PO Qty</span>
                                    <input type="text" style="width:70px;" id="totalqty_" name="totalqty[]" class="totalqty" readonly />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Received</span>
                                    <input type="text" style="width:70px;" id="recqty_" name="recqty[]" class="recqty" readonly />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Remaining</span>
                                    <input type="text" style="width:70px;" id="remqty_" name="remqty[]" class="remqty" readonly />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Rec. Qty</span>
                                    <input type="text" style="width:75px;" class="amount_weight" id="net_" name="net[]" placeholder="0" onKeyUp="fun_invoice_price(this.id)" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Unit</span>
                                    <select style="width:72px;" id="unitname_" name="unitname[]" class="unitname">
                                        <option value="">Select</option>
                                        <?php foreach($unit as $c): ?>
                                            <option value="<?php echo $c['unit_id'];?>"><?php echo $c['name'];?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">HSN</span>
                                    <input type="text" style="width:75px;" id="hsn_" name="hsn[]" class="hsn" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Pkgs</span>
                                    <input type="text" style="width:60px;" id="package_" name="package[]" class="package" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Lot / Heat No.</span>
                                    <input type="text" style="width:95px;" id="lotno_" name="lotno[]" class="lotno" placeholder="Heat / Lot" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">PO Rate</span>
                                    <input type="text" style="width:85px;" id="price_" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Amount</span>
                                    <input type="text" style="width:95px;" class="total_amount" id="amount_" name="amount[]" onKeyUp="fun_invoice_net_total()" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">SGST %</span>
                                    <input type="text" style="width:52px;" class="itemsgst" id="itemsgst_" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">CGST %</span>
                                    <input type="text" style="width:52px;" class="itemcgst" id="itemcgst_" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">IGST %</span>
                                    <input type="text" style="width:52px;" class="itemigst" id="itemigst_" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)" />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">GST Amt</span>
                                    <input type="text" style="width:85px;" class="itemgstrs" id="itemgstrs_" name="itemgstrs[]" readonly />
                                </div>

                                <div class="inv-input-group">
                                    <span class="inv-input-label">Stock Entry</span>
                                    <select style="width:72px;" id="notrepeat_" name="notrepeat[]" class="notrepeat">
                                        <option value="0">New</option>
                                        <option value="1">Merge</option>
                                    </select>
                                </div>
                            </div>
                            <?php
                        }
                        ?>

                        <span id="writerootjr"></span>
                        <div class="mb-3">
                            <button type="button" id="moreFields" class="btn btn-warning btn-sm font-weight-bold" style="color: #111111;" onclick="javascript:moreFields1('readrootjr','writerootjr');">
                                + Add PO Item Row
                            </button>
                        </div>

                        <!-- Hidden Template Row for Cloning -->
                        <div id="readrootjr" class="inv-item-row" style="display:none;">
                            <a class="btn btn-danger btn-sm" onclick="this.parentNode.parentNode.removeChild(this.parentNode); fun_invoice_net_total(); fun_invoice_net_weight();" id="closebutton_" title="Remove row">
                                <i class="nav-icon i-Close-Window" style="color:white;"></i>
                            </a>
                            <input type="hidden" name="details_id[]" class="details_id" id="detailsid_" value="0">
                            <input type="hidden" name="oldqty[]" class="oldqty" id="oldqty_" value="0">
                            <input type="hidden" name="oldamt[]" class="oldamt" id="oldamt_" value="0">
                            <input type="hidden" name="oldlot[]" class="oldlot" id="oldlot_" value="0">
                            <input type="hidden" name="oldgrade[]" class="oldgrade" id="oldgrade_" value="0">
                            <input type="hidden" name="oldpoid[]" class="oldpoid" id="oldpoid_" value="0">
                            <input type="hidden" name="oldqc[]" class="oldqc" id="oldqc_" value="0">
                            <input type="hidden" name="oldproduct[]" class="oldproduct" id="oldproduct_" value="0">
                            <input type="hidden" name="oldpkg[]" class="oldpkg" id="oldpkg_" value="0">

                            <div class="inv-input-group">
                                <span class="inv-input-label">Description Of Goods</span>
                                <select style="width:170px;" id="goods_" name="goods[]" class="goods" onChange="get_po_no_form_supplier_and_product_invoice_entry(this.id)">
                                    <option value="">Select</option>
                                    <?php
                                    if (isset($inv['supplier_id']) && $inv['supplier_id'] > 0) {
                                        $out3 = $this->Pomodel->get_po_details_with_supplier_id($inv['supplier_id']);
                                        foreach ($out3 as $r) {
                                            $out2 = $this->Productmodel->get_product_data_with_id($r['product_id']);
                                            $opt_name = !empty($out2[0]['name']) ? $out2[0]['name'] : 'Product #'.$r['product_id'];
                                            ?>
                                            <option value="<?php echo $r['product_id'];?>"><?php echo htmlspecialchars($opt_name, ENT_QUOTES, 'UTF-8');?></option>
                                            <?php
                                        }
                                    }
                                    ?>
                                </select>
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">PO No.</span>
                                <select style="width:115px;" id="poid_" name="poid[]" class="poid" onChange="fun_po_details(this.id)">
                                    <option value="">Select</option>
                                </select>
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">PO Qty</span>
                                <input type="text" style="width:70px;" id="totalqty_" name="totalqty[]" class="totalqty" readonly />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Received</span>
                                <input type="text" style="width:70px;" id="recqty_" name="recqty[]" class="recqty" readonly />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Remaining</span>
                                <input type="text" style="width:70px;" id="remqty_" name="remqty[]" class="remqty" readonly />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Rec. Qty</span>
                                <input type="text" style="width:75px;" class="amount_weight" id="net_" name="net[]" placeholder="0" onKeyUp="fun_invoice_price(this.id)" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Unit</span>
                                <select style="width:72px;" id="unitname_" name="unitname[]" class="unitname">
                                    <option value="">Select</option>
                                    <?php foreach($unit as $c): ?>
                                        <option value="<?php echo $c['unit_id'];?>"><?php echo $c['name'];?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">HSN</span>
                                <input type="text" style="width:75px;" id="hsn_" name="hsn[]" class="hsn" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Pkgs</span>
                                <input type="text" style="width:60px;" id="package_" name="package[]" class="package" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Lot / Heat No.</span>
                                <input type="text" style="width:95px;" id="lotno_" name="lotno[]" class="lotno" placeholder="Heat / Lot" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">PO Rate</span>
                                <input type="text" style="width:85px;" id="price_" name="price[]" class="price" readonly onKeyUp="fun_invoice_price(this.id)" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Amount</span>
                                <input type="text" style="width:95px;" class="total_amount" id="amount_" name="amount[]" onKeyUp="fun_invoice_net_total()" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">SGST %</span>
                                <input type="text" style="width:52px;" class="itemsgst" id="itemsgst_" name="itemsgst[]" onKeyUp="fun_invoice_gst(this.id)" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">CGST %</span>
                                <input type="text" style="width:52px;" class="itemcgst" id="itemcgst_" name="itemcgst[]" onKeyUp="fun_invoice_gst(this.id)" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">IGST %</span>
                                <input type="text" style="width:52px;" class="itemigst" id="itemigst_" name="itemigst[]" onKeyUp="fun_invoice_gst(this.id)" />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">GST Amt</span>
                                <input type="text" style="width:85px;" class="itemgstrs" id="itemgstrs_" name="itemgstrs[]" readonly />
                            </div>

                            <div class="inv-input-group">
                                <span class="inv-input-label">Stock Entry</span>
                                <select style="width:72px;" id="notrepeat_" name="notrepeat[]" class="notrepeat">
                                    <option value="0">New</option>
                                    <option value="1">Merge</option>
                                </select>
                            </div>
                        </div><!-- readrootjr end -->
                    </div>

                    <!-- 4. Totals & GST Breakup -->
                    <div class="inv-section-title">Totals &amp; GST Summary</div>
                    <div class="inv-totals-box">
                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-5"></div>
                            <label class="col-md-5 text-md-right">Sub Total (₹)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="total_old" value="<?php if(isset($inv['total_old']) && $inv['total_old']>0){echo $inv['total_old'];}elseif(isset($inv['total'])){echo $inv['total'];}?>" onKeyUp="fun_invoice_dis()">
                            </div>
                        </div>

                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-2"></div>
                            <label class="col-md-2 text-md-right">Discount (%)</label>
                            <div class="col-md-1">
                                <input type="text" class="form-control text-right" id="dis_per" value="<?php if(isset($inv['dis_per'])) echo $inv['dis_per'];?>" placeholder="%" onKeyUp="fun_invoice_dis()">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="dis_amt" value="<?php if(isset($inv['dis_amt'])) echo $inv['dis_amt'];?>" placeholder="Disc Amt" readonly>
                            </div>
                            <label class="col-md-3 text-md-right">Total After Discount (₹)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="total" value="<?php if(isset($inv['total'])) echo $inv['total'];?>" onKeyUp="fun_invoice_grand_total()">
                            </div>
                        </div>

                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-2"></div>
                            <label class="col-md-4 text-md-right">GST Breakup (SGST / CGST / IGST)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="sgst_total" name="sgst_total" readonly title="Total SGST" placeholder="SGST" value="<?php if(isset($inv['sgst_total'])) echo $inv['sgst_total']; else echo '0.00';?>">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="cgst_total" name="cgst_total" readonly title="Total CGST" placeholder="CGST" value="<?php if(isset($inv['cgst_total'])) echo $inv['cgst_total']; else echo '0.00';?>">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="igst_total" name="igst_total" readonly title="Total IGST" placeholder="IGST" value="<?php if(isset($inv['igst_total'])) echo $inv['igst_total']; else echo '0.00';?>">
                            </div>
                        </div>

                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-5"></div>
                            <label class="col-md-5 text-md-right">Add: Total GST Amount (₹)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="gstcharge" name="gstcharge" onKeyUp="fun_invoice_grand_total()" value="<?php if(isset($inv['gstcharge'])) echo $inv['gstcharge'];?>">
                            </div>
                        </div>

                        <div class="form-row mb-2 align-items-center">
                            <div class="col-md-2"></div>
                            <label class="col-md-2 text-md-right">FFC (Freight / Forwarding)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="ffc_charge" name="ffc_charge" placeholder="FFC Charge" onKeyUp="fun_invoice_ffc_gst()" value="<?php if(isset($inv['ffc_charge'])) echo $inv['ffc_charge'];?>">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="ffc_gst_per" name="ffc_gst_per" placeholder="GST %" onKeyUp="fun_invoice_ffc_gst()" value="<?php if(isset($inv['ffc_gst_per'])) echo $inv['ffc_gst_per'];?>">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="ffc_gst_amt" name="ffc_gst_amt" readonly placeholder="FFC GST" value="<?php if(isset($inv['ffc_gst_amt'])) echo $inv['ffc_gst_amt'];?>">
                            </div>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="ffc_amt" name="ffc_amt" placeholder="FFC Total" onKeyUp="fun_invoice_grand_total()" value="<?php if(isset($inv['ffc_amt'])) echo $inv['ffc_amt'];?>">
                            </div>
                        </div>

                        <div class="form-row mb-3 align-items-center">
                            <div class="col-md-5"></div>
                            <label class="col-md-5 text-md-right">Round Off (₹)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right" id="roundoff" name="roundoff" placeholder="0.00" onKeyUp="fun_invoice_grand_total()" value="<?php if(isset($inv['roundoff'])) echo $inv['roundoff'];?>">
                            </div>
                        </div>

                        <hr style="border-color: var(--erp-border-strong);">

                        <div class="form-row align-items-center">
                            <div class="col-md-4"></div>
                            <label class="col-md-2 text-md-right" style="color: var(--erp-cyan-bright);">Total Qty</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right font-weight-bold" id="amount_weight_sum" name="amount_weight_sum" readonly style="color: var(--erp-cyan-bright);" value="<?php if(isset($inv['amount_weight_sum'])) echo $inv['amount_weight_sum'];?>">
                            </div>
                            <label class="col-md-2 text-md-right" style="color: var(--erp-green); font-size: 1rem;">Grand Total (₹)</label>
                            <div class="col-md-2">
                                <input type="text" class="form-control text-right font-weight-bold" id="grandtotal" name="grandtotal" readonly style="color: var(--erp-green); font-size: 1.05rem;" value="<?php if(isset($inv['grandtotal'])) echo $inv['grandtotal'];?>">
                            </div>
                        </div>
                    </div>

                    <!-- 5. Weighbridge & Remarks -->
                    <div class="inv-section-title">Weighbridge &amp; Remarks</div>
                    <div class="form-row">
                        <div class="col-md-4 form-group">
                            <label for="ext_weight_bridge">External Weighbridge Weight (kg)</label>
                            <input type="text" class="form-control" id="ext_weight_bridge" name="ext_weight_bridge" autocomplete="off" value="<?php if(isset($inv['ext_weight_bridge'])) echo htmlspecialchars($inv['ext_weight_bridge'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="int_weight_bridge">Internal Weighbridge Weight (kg)</label>
                            <input type="text" class="form-control" id="int_weight_bridge" name="int_weight_bridge" autocomplete="off" value="<?php if(isset($inv['int_weight_bridge'])) echo htmlspecialchars($inv['int_weight_bridge'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="diff_weight_bridge">Difference Weight (kg)</label>
                            <input type="text" class="form-control" id="diff_weight_bridge" name="diff_weight_bridge" readonly value="<?php if(isset($inv['diff_weight_bridge'])) echo htmlspecialchars($inv['diff_weight_bridge'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="coil_wise_details">Coil Wise Details</label>
                            <textarea class="form-control" id="coil_wise_details" name="coil_wise_details" rows="2"><?php if(isset($inv['coil_wise_details'])) echo htmlspecialchars($inv['coil_wise_details'], ENT_QUOTES, 'UTF-8');?></textarea>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="remarks">Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" rows="2"><?php if(isset($inv['remarks'])) echo htmlspecialchars($inv['remarks'], ENT_QUOTES, 'UTF-8');?></textarea>
                        </div>
                    </div>

                    <div class="col-md-12 mt-4">
                        <div class="box-footer text-center">
                            <span id="wait" style="color:orange; display:none;"><div class="spinner spinner-info mr-3"></div></span>
                            <label class="d-inline-flex align-items-center mr-4" style="cursor: pointer; color: var(--erp-text-strong); font-weight: 600; gap: 8px;">
                                <input type="checkbox" id="chk" name="checkbox[]" checked style="width: 18px; height: 18px; accent-color: #e37209; cursor: pointer;">
                                <span>Ready To Save</span>
                            </label>
                            <button type="button" class="btn btn-success px-4 font-weight-bold" id="po_invoice_save">
                                <?php echo $is_edit ? 'Update Invoice' : 'Save Invoice'; ?>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/po_js');?>
<script>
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
</script>
