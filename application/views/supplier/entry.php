<style>
    .supplier-section-title {
        color: #e37209;
        font-size: 0.95rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid var(--erp-border-strong);
        padding-bottom: 6px;
        margin-top: 22px;
        margin-bottom: 14px;
    }
    .supplier-section-title:first-of-type {
        margin-top: 4px;
    }
    .supplier-contact-box {
        background-color: var(--erp-row-odd);
        border: 1px solid var(--erp-border-strong);
        border-radius: 6px;
        padding: 15px;
        height: 100%;
    }
    .supplier-contact-box h6 {
        color: #e37209;
        font-weight: 600;
        margin-bottom: 12px;
        border-bottom: 1px solid var(--erp-border-strong);
        padding-bottom: 6px;
    }
    .supplier-form .form-group {
        margin-bottom: 12px;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb">
        <h1>Supplier</h1>
    </div>
    <div class="separator-breadcrumb border-top"></div>

    <?php
        $is_edit = isset($res2[0]['id']) && $res2[0]['id'] !== '';
        $sup = isset($res2[0]) ? $res2[0] : array();
        $sup_product_type = isset($curr_product_type) ? $curr_product_type : '';
        if ($sup_product_type === '' && isset($sup['product_type']) && $sup['product_type'] !== '') {
            $sup_product_type = ($sup['product_type'] == 'Raw Material') ? 'RM' : $sup['product_type'];
        }
        $sup_cat_id = isset($sup['category_id']) ? $sup['category_id'] : '';
        $sup_gst_type = (isset($sup['gst_type']) && $sup['gst_type'] !== '') ? $sup['gst_type'] : 'Regular';
        $sup_tds_app = isset($sup['tds_applicable']) ? (int)$sup['tds_applicable'] : 0;
        $sup_country = (isset($sup['country']) && $sup['country'] !== '') ? $sup['country'] : ($is_edit ? '' : 'India');
        $opening_balance = isset($ledger['opening_balance']) ? $ledger['opening_balance'] : '0.00';
        $opening_type = (isset($ledger['opening_type']) && in_array($ledger['opening_type'], array('Dr', 'Cr'), true)) ? $ledger['opening_type'] : 'Cr';
    ?>

    <div class="row">
        <div class="col-md-1"></div>
        <div class="col-md-10">
            <div class="card mb-4">
                <div class="card-body supplier-form">
                    <div class="card-title"><?php echo $is_edit ? 'Edit Supplier' : 'New Supplier'; ?></div>

                    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1).'/'.$this->uri->segment(2).'/'.$this->uri->segment(3);?>">
                    <input type="hidden" name="id" id="id" value="<?php if(isset($sup['id'])) echo $sup['id'];?>">

                    <!-- 1. Basic Information -->
                    <div class="supplier-section-title">Basic Information</div>
                    <div class="form-row">
                        <div class="col-md-3 form-group">
                            <label for="type">Type Of Supplier</label>
                            <select class="form-control" name="type" id="type">
                                <option <?php if(isset($sup['type']) && $sup['type']=='Manufacturer') echo "selected";?> value="Manufacturer">Manufacturer</option>
                                <option <?php if(isset($sup['type']) && $sup['type']=='Dealer') echo "selected";?> value="Dealer">Dealer</option>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="product_type">Product Type</label>
                            <select class="form-control" name="product_type" id="product_type">
                                <option value="">Select</option>
                                <option <?php if($sup_product_type=='RM') echo "selected";?> value="RM">Raw Material (RM)</option>
                                <option <?php if($sup_product_type=='Consumable') echo "selected";?> value="Consumable">Consumable</option>
                                <option <?php if($sup_product_type=='FG') echo "selected";?> value="FG">FG</option>
                                <option <?php if($sup_product_type=='Other') echo "selected";?> value="Other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="category_id">Category</label>
                            <select class="form-control" name="category_id" id="category_id" data-selected-cat="<?php echo htmlspecialchars($sup_cat_id, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php if ($sup_product_type === ''): ?>
                                    <option value="">Select Product Type first</option>
                                <?php elseif (empty($category)): ?>
                                    <option value="">No category found</option>
                                <?php else: ?>
                                    <option value="">Select</option>
                                    <?php foreach($category as $c): ?>
                                        <option <?php if((string)$sup_cat_id === (string)$c['category_id']) echo "selected";?> value="<?php echo $c['category_id'];?>">
                                            <?php echo $c['name'];?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="active">Active / Deactive</label>
                            <select class="form-control" name="active" id="active">
                                <option <?php if(isset($sup['status']) && $sup['status']=='Active') echo "selected";?> value="Active">Active</option>
                                <option <?php if(isset($sup['status']) && $sup['status']=='Deactive') echo "selected";?> value="Deactive">Deactive</option>
                                <option <?php if(isset($sup['status']) && $sup['status']=='Pending') echo "selected";?> value="Pending">Pending</option>
                                <option <?php if(isset($sup['status']) && $sup['status']=='Banned') echo "selected";?> value="Banned">Banned</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="name">Supplier Name <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="name" id="name" required autocomplete="off" value="<?php if(isset($sup['name'])) echo htmlspecialchars($sup['name'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="approved_no">Supplier Approved No <small style="color: var(--erp-text-muted);">(If Approved)</small></label>
                            <input type="text" class="form-control" name="approved_no" id="approved_no" autocomplete="off" value="<?php if(isset($sup['approved_no'])) echo htmlspecialchars($sup['approved_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="telphone">Telephone Number <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="telphone" id="telphone" required autocomplete="off" value="<?php if(isset($sup['telphone'])) echo htmlspecialchars($sup['telphone'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="email">Company Email</label>
                            <input type="email" class="form-control" name="email" id="email" autocomplete="off" placeholder="vendor@company.com" value="<?php if(isset($sup['email'])) echo htmlspecialchars($sup['email'], ENT_QUOTES, 'UTF-8');?>">
                        </div>
                    </div>

                    <!-- 2. Address Details -->
                    <div class="supplier-section-title">Address Details</div>
                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label for="address">Address <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="address" id="address" required autocomplete="off" value="<?php if(isset($sup['address'])) echo htmlspecialchars($sup['address'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="city">City <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="city" id="city" required autocomplete="off" value="<?php if(isset($sup['city'])) echo htmlspecialchars($sup['city'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="state">Select State <span style="color:#e37209;">*</span></label>
                            <select class="form-control" name="state" id="state">
                                <option <?php if(!isset($sup['state']) || $sup['state']=='') echo "selected";?> value="">Select</option>
                                <?php foreach($state as $c): 
                                    $state_val = $c['state_name'].' ('.$c['state_id'].')';
                                ?>
                                    <option <?php if(isset($sup['state']) && $sup['state']==$state_val) echo "selected";?> value="<?php echo $state_val;?>">
                                        <?php echo $state_val;?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="country">Country <span style="color:#e37209;">*</span></label>
                            <input type="text" class="form-control" name="country" id="country" required autocomplete="off" value="<?php echo htmlspecialchars($sup_country, ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-6 form-group">
                            <label for="zip">Postcode / PIN Code</label>
                            <input type="text" class="form-control" name="zip" id="zip" maxlength="10" autocomplete="off" value="<?php if(isset($sup['zip'])) echo htmlspecialchars($sup['zip'], ENT_QUOTES, 'UTF-8');?>">
                        </div>
                    </div>

                    <!-- 3. Tax & Compliance -->
                    <div class="supplier-section-title">Tax &amp; Compliance</div>
                    <div class="form-row">
                        <div class="col-md-2 form-group">
                            <label for="gst_type">GST Type</label>
                            <select class="form-control" name="gst_type" id="gst_type">
                                <option <?php if($sup_gst_type=='Regular') echo "selected";?> value="Regular">Regular</option>
                                <option <?php if($sup_gst_type=='Composition') echo "selected";?> value="Composition">Composition</option>
                                <option <?php if($sup_gst_type=='Unregistered') echo "selected";?> value="Unregistered">Unregistered</option>
                                <option <?php if($sup_gst_type=='SEZ') echo "selected";?> value="SEZ">SEZ</option>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="gst">GST Number <span id="gst_req_star" style="color:#e37209;"><?php echo ($sup_gst_type=='Unregistered') ? '' : '*'; ?></span></label> <span id="gst_ab" style="color:red;"></span>
                            <input type="text" class="form-control" name="gst" id="gst" maxlength="15" style="text-transform:uppercase;" autocomplete="off" placeholder="15-digit GSTIN" value="<?php if(isset($sup['gst_no'])) echo htmlspecialchars($sup['gst_no'], ENT_QUOTES, 'UTF-8');?>" <?php if($sup_gst_type=='Unregistered') echo 'disabled'; ?> onKeyUp="fun_check_gst(this.value,'supplier')">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="pan_no">PAN Number</label>
                            <input type="text" class="form-control" name="pan_no" id="pan_no" maxlength="10" style="text-transform:uppercase;" autocomplete="off" placeholder="ABCDE1234F" value="<?php if(isset($sup['pan_no'])) echo htmlspecialchars($sup['pan_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="msme_no">MSME / Udyam No.</label>
                            <input type="text" class="form-control" name="msme_no" id="msme_no" maxlength="50" style="text-transform:uppercase;" autocomplete="off" placeholder="UDYAM-XX-00-0000000" value="<?php if(isset($sup['msme_no'])) echo htmlspecialchars($sup['msme_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="tds_applicable">TDS Applicable</label>
                            <select class="form-control" name="tds_applicable" id="tds_applicable">
                                <option <?php if($sup_tds_app == 0) echo "selected";?> value="0">No</option>
                                <option <?php if($sup_tds_app == 1) echo "selected";?> value="1">Yes</option>
                            </select>
                        </div>

                        <div class="col-md-1 form-group">
                            <label for="tds_percent">TDS %</label>
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="tds_percent" id="tds_percent" autocomplete="off" value="<?php if(isset($sup['tds_percent'])) echo $sup['tds_percent']; else echo '0.00';?>" <?php if($sup_tds_app == 0) echo 'disabled'; ?>>
                        </div>
                    </div>

                    <!-- 4. Commercial & Accounting -->
                    <div class="supplier-section-title">Commercial &amp; Accounting</div>
                    <div class="form-row">
                        <div class="col-md-3 form-group">
                            <label for="payment_terms">Payment Terms</label>
                            <input type="text" class="form-control" name="payment_terms" id="payment_terms" autocomplete="off" placeholder="e.g. 30 Days Net" value="<?php if(isset($sup['payment_terms'])) echo htmlspecialchars($sup['payment_terms'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="credit_days">Credit Days</label>
                            <input type="number" min="0" class="form-control" name="credit_days" id="credit_days" autocomplete="off" placeholder="0" value="<?php if(isset($sup['credit_days'])) echo $sup['credit_days']; else echo '0';?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="credit_limit">Credit Limit (₹)</label>
                            <input type="number" step="0.01" min="0" class="form-control" name="credit_limit" id="credit_limit" autocomplete="off" placeholder="0.00" value="<?php if(isset($sup['credit_limit'])) echo $sup['credit_limit']; else echo '0.00';?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="opening_balance">Opening Balance (Ledger)</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" class="form-control" name="opening_balance" id="opening_balance" autocomplete="off" value="<?php echo htmlspecialchars($opening_balance, ENT_QUOTES, 'UTF-8');?>">
                                <div class="input-group-append">
                                    <select class="form-control" name="opening_type" id="opening_type" style="width: 75px;">
                                        <option <?php if($opening_type=='Cr') echo "selected";?> value="Cr">Cr</option>
                                        <option <?php if($opening_type=='Dr') echo "selected";?> value="Dr">Dr</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="del_place">Place Of Delivery</label>
                            <input type="text" class="form-control" name="del_place" id="del_place" autocomplete="off" value="<?php if(isset($sup['del_place'])) echo htmlspecialchars($sup['del_place'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="mod_of_dis">Mode Of Dispatch</label>
                            <input type="text" class="form-control" name="mod_of_dis" id="mod_of_dis" autocomplete="off" value="<?php if(isset($sup['mod_of_dis'])) echo htmlspecialchars($sup['mod_of_dis'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-4 form-group">
                            <label for="logistrick">Logistics / Transporter</label>
                            <input type="text" class="form-control" name="logistrick" id="logistrick" autocomplete="off" placeholder="Preferred transporter" value="<?php if(isset($sup['logistrick'])) echo htmlspecialchars($sup['logistrick'], ENT_QUOTES, 'UTF-8');?>">
                        </div>
                    </div>

                    <!-- 5. Bank Details -->
                    <div class="supplier-section-title">Bank Details (NEFT / RTGS)</div>
                    <div class="form-row">
                        <div class="col-md-3 form-group">
                            <label for="bank_name">Bank Name</label>
                            <input type="text" class="form-control" name="bank_name" id="bank_name" autocomplete="off" value="<?php if(isset($sup['bank_name'])) echo htmlspecialchars($sup['bank_name'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-3 form-group">
                            <label for="bank_acc_holder">Account Holder Name</label>
                            <input type="text" class="form-control" name="bank_acc_holder" id="bank_acc_holder" autocomplete="off" value="<?php if(isset($sup['bank_acc_holder'])) echo htmlspecialchars($sup['bank_acc_holder'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="bank_acc_no">Account Number</label>
                            <input type="text" class="form-control" name="bank_acc_no" id="bank_acc_no" autocomplete="off" value="<?php if(isset($sup['bank_acc_no'])) echo htmlspecialchars($sup['bank_acc_no'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="bank_ifsc">IFSC Code</label>
                            <input type="text" class="form-control" name="bank_ifsc" id="bank_ifsc" maxlength="11" style="text-transform:uppercase;" autocomplete="off" placeholder="SBIN0000001" value="<?php if(isset($sup['bank_ifsc'])) echo htmlspecialchars($sup['bank_ifsc'], ENT_QUOTES, 'UTF-8');?>">
                        </div>

                        <div class="col-md-2 form-group">
                            <label for="bank_branch">Branch Name</label>
                            <input type="text" class="form-control" name="bank_branch" id="bank_branch" autocomplete="off" value="<?php if(isset($sup['bank_branch'])) echo htmlspecialchars($sup['bank_branch'], ENT_QUOTES, 'UTF-8');?>">
                        </div>
                    </div>

                    <!-- 6. Contact Persons -->
                    <div class="supplier-section-title">Contact Persons</div>
                    <div class="form-row">
                        <div class="col-md-6 mb-3">
                            <div class="supplier-contact-box">
                                <h6>Contact Person 1 Details</h6>
                                <div class="form-row">
                                    <div class="col-md-6 form-group">
                                        <label for="con_name1">Name</label>
                                        <input type="text" class="form-control" name="con_name1" id="con_name1" autocomplete="off" value="<?php if(isset($sup['con_name1'])) echo htmlspecialchars($sup['con_name1'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="con_mob1">Mobile</label>
                                        <input type="text" class="form-control" name="con_mob1" id="con_mob1" autocomplete="off" value="<?php if(isset($sup['con_mob1'])) echo htmlspecialchars($sup['con_mob1'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="con_email1">Email</label>
                                        <input type="email" class="form-control" name="con_email1" id="con_email1" autocomplete="off" value="<?php if(isset($sup['con_email1'])) echo htmlspecialchars($sup['con_email1'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="designation1">Designation</label>
                                        <input type="text" class="form-control" name="designation1" id="designation1" autocomplete="off" value="<?php if(isset($sup['designation1'])) echo htmlspecialchars($sup['designation1'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="supplier-contact-box">
                                <h6>Contact Person 2 Details</h6>
                                <div class="form-row">
                                    <div class="col-md-6 form-group">
                                        <label for="con_name2">Name</label>
                                        <input type="text" class="form-control" name="con_name2" id="con_name2" autocomplete="off" value="<?php if(isset($sup['con_name2'])) echo htmlspecialchars($sup['con_name2'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="con_mob2">Mobile</label>
                                        <input type="text" class="form-control" name="con_mob2" id="con_mob2" autocomplete="off" value="<?php if(isset($sup['con_mob2'])) echo htmlspecialchars($sup['con_mob2'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="con_email2">Email</label>
                                        <input type="email" class="form-control" name="con_email2" id="con_email2" autocomplete="off" value="<?php if(isset($sup['con_email2'])) echo htmlspecialchars($sup['con_email2'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                    <div class="col-md-6 form-group mb-0">
                                        <label for="designation2">Designation</label>
                                        <input type="text" class="form-control" name="designation2" id="designation2" autocomplete="off" value="<?php if(isset($sup['designation2'])) echo htmlspecialchars($sup['designation2'], ENT_QUOTES, 'UTF-8');?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12" style="margin-top: 25px;">
                        <div class="box-footer">
                            <div class="col-md" align="center">
                                <span id="wait" style="color:orange; display:none;"><div class="spinner spinner-info mr-3"></div></span>
                                <button type="button" class="btn btn-success px-4" id="supplier_save"><?php echo $is_edit ? 'Update' : 'Save'; ?></button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/supplier');?>
