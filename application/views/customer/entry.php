<?php
$is_edit = (isset($res2[0]['id']) && !empty($res2[0]['id']));
$c_row = $is_edit ? $res2[0] : array();

$val = function($key, $default = '') use ($c_row) {
    return (isset($c_row[$key]) && $c_row[$key] !== null) ? $c_row[$key] : $default;
};

$cur_gst_type = $val('gst_type', 'Regular');
$cur_type = $val('type', 'Manufacturer');
$cur_status = $val('status', 'Active');
$cur_country = $val('country', 'India');
$cur_bill_country = $val('bill_country', '');
$cur_tcs = (int)$val('is_tcs', 0);
$cur_followup = $is_edit ? (int)$val('show_in_follow_up', 1) : 1;
$cur_disputed = (int)$val('disputed_issue', 0);
$cur_open_bal = isset($ledger['opening_balance']) ? $ledger['opening_balance'] : '0.00';
$cur_open_type = isset($ledger['opening_type']) ? $ledger['opening_type'] : 'Dr';

$customer_types = array('Manufacturer', 'Trader', 'Dealer', 'Distributor', 'OEM', 'Direct / End User', 'Supplier');
$gst_types = array('Regular', 'Composition', 'Unregistered', 'SEZ', 'Export');
$payment_terms_list = array('Advance', 'Against Delivery', 'Net 7 Days', 'Net 15 Days', 'Net 30 Days', 'Net 45 Days', 'Net 60 Days', 'Net 90 Days', 'LC / BG');
?>

<style>
    .cust-form-wrap { color: var(--erp-text); }
    .cust-page-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .cust-page-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .cust-mode-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px;
        font-size: 11px; font-weight: 700; letter-spacing: 0.4px;
        background: rgba(227,114,9,0.18); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .cust-head-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .cust-head-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .cust-head-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .cust-head-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .cust-head-btn.primary:hover { background: #cf6506; }

    .cust-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .cust-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;
        color: var(--erp-accent-text); padding-bottom: 10px; margin-bottom: 14px; border-bottom: 1px solid var(--erp-border);
    }
    .cust-sec-sub { font-size: 11px; font-weight: 500; text-transform: none; letter-spacing: 0; color: var(--erp-text-muted); }

    .cust-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .cust-lbl .req { color: var(--erp-red); margin-left: 2px; }
    .cust-form-wrap .form-control,
    .cust-form-wrap select.form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 36px; font-size: 13px; padding: 5px 10px;
    }
    .cust-form-wrap textarea.form-control { height: auto; min-height: 64px; }
    .cust-form-wrap .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.22) !important;
    }

    .cust-mini-btn {
        background: rgba(56,189,248,0.14); border: 1px solid rgba(56,189,248,0.38);
        color: var(--erp-cyan) !important; padding: 3px 10px; border-radius: 5px;
        font-size: 11px; font-weight: 600; cursor: pointer;
    }
    .cust-mini-btn:hover { background: rgba(56,189,248,0.26); color: #ffffff !important; }

    .cust-sub-box {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px;
        padding: 14px 16px; height: 100%;
    }
    .cust-sub-box-head {
        display: flex; align-items: center; justify-content: space-between;
        font-size: 12px; font-weight: 700; color: var(--erp-cyan-bright);
        padding-bottom: 8px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border-soft);
    }

    .cust-rate-row {
        display: grid; grid-template-columns: 2fr 1fr 2fr 38px;
        gap: 8px; align-items: end; background: var(--erp-surface-2); border: 1px solid var(--erp-border);
        border-radius: 7px; padding: 10px 12px; margin-bottom: 8px;
    }
    .cust-rm-btn {
        width: 34px; height: 36px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: rgba(239,68,68,0.12); color: var(--erp-red) !important;
        font-size: 16px; font-weight: 700; cursor: pointer;
    }
    .cust-rm-btn:hover { background: #dc2626; color: #ffffff !important; }

    .cust-save-btn {
        background: linear-gradient(135deg, #e37209, #c85f04); border: none;
        color: #ffffff !important; padding: 10px 32px; border-radius: 7px;
        font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 4px 12px rgba(227,114,9,0.3); transition: all 0.15s ease;
    }
    .cust-save-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 16px rgba(227,114,9,0.45); }
</style>

<div class="main-content cust-form-wrap">
    <div class="cust-page-head">
        <div>
            <h1 class="cust-page-title">
                <span><?php echo $is_edit ? 'Edit Customer' : 'Add New Customer'; ?></span>
                <span class="cust-mode-pill"><?php echo $is_edit ? 'ID #' . htmlspecialchars($val('id')) : 'NEW CUSTOMER'; ?></span>
            </h1>
            <div style="font-size:12px; color: var(--erp-text-muted); margin-top:2px;">
                Manage customer profile, GST/PAN/MSME, shipping &amp; billing addresses, credit terms, opening ledger balance &amp; contacts
            </div>
        </div>
        <div class="cust-head-actions">
            <a class="cust-head-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Customer/list'; ?>">
                <i class="i-Receipt-4"></i> View Customer List
            </a>
        </div>
    </div>

    <input type="hidden" id="url" value="<?php echo $this->uri->segment(1) . '/' . $this->uri->segment(2) . '/' . $this->uri->segment(3); ?>">
    <input type="hidden" name="id" id="id" value="<?php echo htmlspecialchars($val('id')); ?>">

    <!-- 1. Basic & Identity Details -->
    <div class="cust-card">
        <div class="cust-sec-title">
            <span>1. Basic &amp; Contact Information</span>
            <span class="cust-sec-sub">Primary company details, phone, WhatsApp &amp; email</span>
        </div>
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Customer Type <span class="req">*</span></label>
                <select class="form-control" name="type" id="type">
                    <?php foreach ($customer_types as $ct) { ?>
                        <option value="<?php echo htmlspecialchars($ct); ?>" <?php if ($cur_type == $ct) echo 'selected'; ?>><?php echo htmlspecialchars($ct); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-4 col-sm-6 mb-3">
                <label class="cust-lbl">Customer / Company Name <span class="req">*</span></label>
                <input type="text" class="form-control" name="name" id="name" required autocomplete="off" placeholder="Enter legal company name" value="<?php echo htmlspecialchars($val('name')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Customer Code <span style="color: var(--erp-red); font-size:10px;" id="customer_code_span"></span></label>
                <input type="text" class="form-control" id="customer_code" autocomplete="off" placeholder="e.g. CUST-001" value="<?php echo htmlspecialchars($val('customer_code')); ?>" onKeyUp="fun_check_customer_code(this.value)">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Vendor Code (At Customer)</label>
                <input type="text" class="form-control" name="vender_code" id="vender_code" autocomplete="off" placeholder="Optional" value="<?php echo htmlspecialchars($val('vender_code')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Status</label>
                <select class="form-control" name="active" id="active">
                    <option value="Active" <?php if ($cur_status == 'Active') echo 'selected'; ?>>Active</option>
                    <option value="Deactive" <?php if ($cur_status == 'Deactive') echo 'selected'; ?>>Deactive</option>
                    <option value="Pending" <?php if ($cur_status == 'Pending') echo 'selected'; ?>>Pending</option>
                    <option value="Banned" <?php if ($cur_status == 'Banned') echo 'selected'; ?>>Banned</option>
                </select>
            </div>

            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl">Phone / Mobile <span class="req">*</span></label>
                <input type="text" class="form-control" name="telphone" id="telphone" required autocomplete="off" placeholder="Primary phone number" value="<?php echo htmlspecialchars($val('telphone')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl" style="display:flex; justify-content:space-between; align-items:center;">
                    <span>WhatsApp No.</span>
                    <button type="button" class="cust-mini-btn" style="padding:1px 7px; font-size:10px;" onclick="$('#whatsapp_no').val($('#telphone').val());">Same as Phone</button>
                </label>
                <input type="text" class="form-control" id="whatsapp_no" autocomplete="off" placeholder="10-digit WhatsApp no." value="<?php echo htmlspecialchars($val('whatsapp_no')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl">Official Email</label>
                <input type="email" class="form-control" name="email" id="email" autocomplete="off" placeholder="accounts@company.com" value="<?php echo htmlspecialchars($val('email')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl">Website</label>
                <input type="text" class="form-control" id="website" autocomplete="off" placeholder="https://..." value="<?php echo htmlspecialchars($val('website')); ?>">
            </div>
        </div>
    </div>

    <!-- 2. Tax & Compliance -->
    <div class="cust-card">
        <div class="cust-sec-title">
            <span>2. Tax &amp; Statutory Compliance</span>
            <span class="cust-sec-sub">PAN auto-fills from 15-character GSTIN; select Unregistered for B2C / non-GST customers</span>
        </div>
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-lbl">GST Reg. Type <span class="req">*</span></label>
                <select class="form-control" id="gst_type" onchange="toggleCustGstReq();">
                    <?php foreach ($gst_types as $gt) { ?>
                        <option value="<?php echo $gt; ?>" <?php if ($cur_gst_type == $gt) echo 'selected'; ?>><?php echo $gt; ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl">
                    GSTIN (Primary) <span class="req" id="cust_gst_req_star">*</span>
                    <span id="gst_ab" style="color: var(--erp-red); font-size:10px; margin-left:4px;"></span>
                </label>
                <input type="text" class="form-control" name="gst" id="gst" maxlength="15" autocomplete="off" placeholder="15-char GSTIN" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($val('gst_no')); ?>" onKeyUp="custAutoExtractPan(this.value); fun_check_gst(this.value,'customer');">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-lbl">PAN Number</label>
                <input type="text" class="form-control" id="pan_no" maxlength="10" autocomplete="off" placeholder="ABCDE1234F" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($val('pan_no')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-lbl">MSME / Udyam No.</label>
                <input type="text" class="form-control" id="msme_no" autocomplete="off" placeholder="UDYAM-XX-00-0000000" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($val('msme_no')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-lbl">TCS Charge Apply</label>
                <select class="form-control" name="is_tcs" id="is_tcs">
                    <option value="0" <?php if ($cur_tcs === 0) echo 'selected'; ?>>No</option>
                    <option value="1" <?php if ($cur_tcs === 1) echo 'selected'; ?>>Yes</option>
                </select>
            </div>
        </div>
    </div>

    <!-- 3. Addresses -->
    <div class="cust-card">
        <div class="cust-sec-title">
            <span>3. Main / Shipping &amp; Billing Addresses</span>
            <button type="button" class="cust-mini-btn" onclick="copyMainToBillingAddress();">
                Copy Main Address &rarr; Billing Address
            </button>
        </div>
        <div class="row">
            <div class="col-lg-6 mb-3 mb-lg-0">
                <div class="cust-sub-box">
                    <div class="cust-sub-box-head">
                        <span>Main / Shipping Address</span>
                    </div>
                    <div class="form-row">
                        <div class="col-md-12 mb-2">
                            <label class="cust-lbl">Street Address <span class="req">*</span></label>
                            <input type="text" class="form-control" name="address" id="address" required autocomplete="off" placeholder="Plot / Building / Industrial Area" value="<?php echo htmlspecialchars($val('address')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">City <span class="req">*</span></label>
                            <input type="text" class="form-control" name="city" id="city" required autocomplete="off" placeholder="City" value="<?php echo htmlspecialchars($val('city')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">State <span class="req">*</span></label>
                            <select class="form-control" name="state" id="state">
                                <option value="">-- Select State --</option>
                                <?php foreach ($state as $c) {
                                    $sval = $c['state_name'] . ' (' . $c['state_id'] . ')';
                                ?>
                                    <option value="<?php echo htmlspecialchars($sval); ?>" <?php if ($val('state') == $sval) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($sval); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Country <span class="req">*</span></label>
                            <input type="text" class="form-control" name="country" id="country" required autocomplete="off" value="<?php echo htmlspecialchars($cur_country); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">PIN / Postcode</label>
                            <input type="text" class="form-control" name="zip" id="zip" autocomplete="off" placeholder="6-digit PIN" value="<?php echo htmlspecialchars($val('zip')); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="cust-sub-box">
                    <div class="cust-sub-box-head">
                        <span>Billing Address (If Different)</span>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing Company Name</label>
                            <input type="text" class="form-control" id="bill_name" autocomplete="off" placeholder="Leave blank if same" value="<?php echo htmlspecialchars($val('bill_name')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing GSTIN (GST 2)</label>
                            <input type="text" class="form-control" name="gst2" id="gst2" maxlength="15" autocomplete="off" style="text-transform:uppercase;" placeholder="Optional secondary GSTIN" value="<?php echo htmlspecialchars($val('gst_no2')); ?>">
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="cust-lbl">Billing Street Address</label>
                            <input type="text" class="form-control" id="bill_address" autocomplete="off" value="<?php echo htmlspecialchars($val('bill_address')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing City</label>
                            <input type="text" class="form-control" id="bill_city" autocomplete="off" value="<?php echo htmlspecialchars($val('bill_city')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing State</label>
                            <select class="form-control" id="bill_state">
                                <option value="">-- Select State --</option>
                                <?php foreach ($state as $c) {
                                    $sval = $c['state_name'] . ' (' . $c['state_id'] . ')';
                                ?>
                                    <option value="<?php echo htmlspecialchars($sval); ?>" <?php if ($val('bill_state') == $sval) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($sval); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing Country</label>
                            <input type="text" class="form-control" id="bill_country" autocomplete="off" value="<?php echo htmlspecialchars($cur_bill_country); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Billing PIN / Postcode</label>
                            <input type="text" class="form-control" id="bill_zip" autocomplete="off" value="<?php echo htmlspecialchars($val('bill_zip')); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Contact Persons -->
    <div class="cust-card">
        <div class="cust-sec-title">
            <span>4. Contact Persons</span>
            <span class="cust-sec-sub">Primary purchase/accounts contacts for follow-ups &amp; dispatches</span>
        </div>
        <div class="row">
            <div class="col-lg-6 mb-3 mb-lg-0">
                <div class="cust-sub-box">
                    <div class="cust-sub-box-head"><span>Primary Contact Person (1)</span></div>
                    <div class="form-row">
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Name</label>
                            <input type="text" class="form-control" name="con_name1" id="con_name1" autocomplete="off" value="<?php echo htmlspecialchars($val('con_name1')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Designation</label>
                            <input type="text" class="form-control" id="designation1" autocomplete="off" placeholder="e.g. Purchase Manager" value="<?php echo htmlspecialchars($val('designation1')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Mobile</label>
                            <input type="text" class="form-control" name="con_mob1" id="con_mob1" autocomplete="off" value="<?php echo htmlspecialchars($val('con_mob1')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Email</label>
                            <input type="email" class="form-control" name="con_email1" id="con_email1" autocomplete="off" value="<?php echo htmlspecialchars($val('con_email1')); ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="cust-sub-box">
                    <div class="cust-sub-box-head"><span>Secondary Contact Person (2)</span></div>
                    <div class="form-row">
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Name</label>
                            <input type="text" class="form-control" name="con_name2" id="con_name2" autocomplete="off" value="<?php echo htmlspecialchars($val('con_name2')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Designation</label>
                            <input type="text" class="form-control" id="designation2" autocomplete="off" placeholder="e.g. Accounts Head" value="<?php echo htmlspecialchars($val('designation2')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Mobile</label>
                            <input type="text" class="form-control" name="con_mob2" id="con_mob2" autocomplete="off" value="<?php echo htmlspecialchars($val('con_mob2')); ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="cust-lbl">Email</label>
                            <input type="email" class="form-control" name="con_email2" id="con_email2" autocomplete="off" value="<?php echo htmlspecialchars($val('con_email2')); ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. Commercial, Credit, Accounting & Sales -->
    <div class="cust-card">
        <div class="cust-sec-title">
            <span>5. Credit Terms, Ledger, Sales &amp; Bank Details</span>
            <span class="cust-sec-sub">Opening balance syncs directly to Sundry Debtors ledger in Accounts</span>
        </div>
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Credit / Dispatch Limit (&#8377;)</label>
                <input type="number" class="form-control" id="limit_of_dis" placeholder="e.g. 1500000" autocomplete="off" value="<?php echo htmlspecialchars($val('limit_of_dis')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Credit Days Limit</label>
                <input type="number" class="form-control" id="limit_of_days" placeholder="e.g. 30" autocomplete="off" value="<?php echo htmlspecialchars($val('limit_of_days')); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Payment Terms</label>
                <select class="form-control" id="payment_terms">
                    <option value="">-- Select --</option>
                    <?php foreach ($payment_terms_list as $pt) { ?>
                        <option value="<?php echo htmlspecialchars($pt); ?>" <?php if ($val('payment_terms') == $pt) echo 'selected'; ?>><?php echo htmlspecialchars($pt); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-3">
                <label class="cust-lbl">Opening Balance (&#8377;)</label>
                <input type="number" step="0.01" class="form-control" id="opening_balance" placeholder="0.00" value="<?php echo htmlspecialchars($cur_open_bal); ?>">
            </div>
            <div class="col-md-1 col-sm-6 mb-3">
                <label class="cust-lbl">Dr / Cr</label>
                <select class="form-control" id="opening_type">
                    <option value="Dr" <?php if ($cur_open_type == 'Dr') echo 'selected'; ?>>Dr</option>
                    <option value="Cr" <?php if ($cur_open_type == 'Cr') echo 'selected'; ?>>Cr</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Preferred Transporter</label>
                <input type="text" class="form-control" id="transporter_name" autocomplete="off" placeholder="e.g. VRL / TCI / Own" value="<?php echo htmlspecialchars($val('transporter_name')); ?>">
            </div>

            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Our Sales Person</label>
                <input type="text" class="form-control" name="sales_person" id="sales_person" autocomplete="off" placeholder="Assigned executive" value="<?php echo htmlspecialchars($val('sales_person')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Area / Territory / Location</label>
                <input type="text" class="form-control" name="area_location" id="area_location" autocomplete="off" placeholder="e.g. North Zone / Pune MIDC" value="<?php echo htmlspecialchars($val('area_location')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Show in Payment Follow-up</label>
                <select class="form-control" name="show_in_follow_up" id="show_in_follow_up">
                    <option value="1" <?php if ($cur_followup === 1) echo 'selected'; ?>>Yes</option>
                    <option value="0" <?php if ($cur_followup !== 1) echo 'selected'; ?>>No</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Disputed Account Flag</label>
                <select class="form-control" id="disputed_issue">
                    <option value="0" <?php if ($cur_disputed !== 1) echo 'selected'; ?>>No</option>
                    <option value="1" <?php if ($cur_disputed === 1) echo 'selected'; ?>>Yes (Disputed)</option>
                </select>
            </div>

            <!-- Bank Details (Optional) -->
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Bank Name (Optional)</label>
                <input type="text" class="form-control" id="bank_name" autocomplete="off" placeholder="e.g. HDFC Bank" value="<?php echo htmlspecialchars($val('bank_name')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Bank Account No.</label>
                <input type="text" class="form-control" id="bank_acc_no" autocomplete="off" value="<?php echo htmlspecialchars($val('bank_acc_no')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">IFSC Code</label>
                <input type="text" class="form-control" id="bank_ifsc" maxlength="11" autocomplete="off" style="text-transform:uppercase;" value="<?php echo htmlspecialchars($val('bank_ifsc')); ?>">
            </div>
            <div class="col-md-3 col-sm-6 mb-3">
                <label class="cust-lbl">Bank Branch</label>
                <input type="text" class="form-control" id="bank_branch" autocomplete="off" value="<?php echo htmlspecialchars($val('bank_branch')); ?>">
            </div>

            <div class="col-md-12 mb-1">
                <label class="cust-lbl">Remarks / Special Instructions</label>
                <textarea class="form-control" id="reg_form_remarks" rows="2" placeholder="Delivery timing, billing instructions, quality notes..."><?php echo htmlspecialchars($val('reg_form_remarks')); ?></textarea>
            </div>
        </div>
    </div>

    <!-- 6. Product Rate Details (Conditional) -->
    <?php if ($this->Company->customer_rate_entry_via_customer_add() == 'TRUE') { ?>
        <div class="cust-card">
            <div class="cust-sec-title">
                <span>6. Customer-Specific Product Rates</span>
                <span class="cust-sec-sub">Optional negotiated product rates &amp; customer-side item names</span>
            </div>

            <div id="cust_rates_wrap">
                <?php if (!empty($res3)) {
                    $j = 1000;
                    foreach ($res3 as $w) {
                        $product_id2 = $w['product_id'];
                        $product2 = $this->Productmodel->get_product_column_data_with_id($product_id2, 'name');
                        $pname = isset($product2[0]['name']) ? $product2[0]['name'] : '';
                ?>
                    <div id="readrootjr<?php echo $j; ?>" class="cust-rate-row">
                        <div>
                            <label class="cust-lbl">Description of Goods</label>
                            <input type="hidden" class="details_id" value="<?php echo $w['customer_rate_id']; ?>" id="details_id_<?php echo $j; ?>">
                            <input type="text" class="form-control goods2" id="goods2_<?php echo $j; ?>" onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" value="<?php echo htmlspecialchars($pname); ?>" />
                            <input type="hidden" id="goods_<?php echo $j; ?>" name="goods[]" class="goods" value="<?php echo $w['product_id']; ?>" />
                        </div>
                        <div>
                            <label class="cust-lbl">Rate / Discount</label>
                            <input type="number" step="any" class="form-control rate" id="rate_<?php echo $j; ?>" value="<?php echo htmlspecialchars($w['rate']); ?>" />
                        </div>
                        <div>
                            <label class="cust-lbl">Customer Product Name</label>
                            <input type="text" class="form-control custname" id="custname_<?php echo $j; ?>" value="<?php echo htmlspecialchars($w['custname']); ?>" />
                        </div>
                        <div>
                            <button type="button" class="cust-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_<?php echo $j; ?>">&times;</button>
                        </div>
                    </div>
                <?php $j++; }
                } else { ?>
                    <div id="readrootjr101" class="cust-rate-row">
                        <div>
                            <label class="cust-lbl">Description of Goods</label>
                            <input type="hidden" class="details_id" value="0" id="details_id_101">
                            <input type="text" class="form-control goods2" id="goods2_101" placeholder="Type product name..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" />
                            <input type="hidden" id="goods_101" name="goods[]" class="goods" />
                        </div>
                        <div>
                            <label class="cust-lbl">Rate / Discount</label>
                            <input type="number" step="any" class="form-control rate" id="rate_101" placeholder="0.00" />
                        </div>
                        <div>
                            <label class="cust-lbl">Customer Product Name</label>
                            <input type="text" class="form-control custname" id="custname_101" placeholder="Optional alias" />
                        </div>
                        <div>
                            <button type="button" class="cust-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_101">&times;</button>
                        </div>
                    </div>
                <?php } ?>
                <span id="writerootjr"></span>
            </div>

            <div id="readrootjr" class="cust-rate-row" style="display:none;">
                <div>
                    <label class="cust-lbl">Description of Goods</label>
                    <input type="hidden" class="details_id" value="0" id="details_id_">
                    <input type="text" class="form-control goods2" id="goods2_" placeholder="Type product name..." onKeyUp="fun_get_product(this.id,'goods2_','goods_','get_rate')" />
                    <input type="hidden" id="goods_" name="goods[]" class="goods" />
                </div>
                <div>
                    <label class="cust-lbl">Rate / Discount</label>
                    <input type="number" step="any" class="form-control rate" id="rate_" placeholder="0.00" />
                </div>
                <div>
                    <label class="cust-lbl">Customer Product Name</label>
                    <input type="text" class="form-control custname" id="custname_" placeholder="Optional alias" />
                </div>
                <div>
                    <button type="button" class="cust-rm-btn" onclick="this.parentNode.parentNode.parentNode.removeChild(this.parentNode.parentNode);" id="closebutton_">&times;</button>
                </div>
            </div>

            <button type="button" id="moreFields" class="cust-mini-btn mt-2" onclick="moreFields1('readrootjr','writerootjr');">+ Add Product Rate Row</button>
        </div>
    <?php } else { ?>
        <input type="hidden" class="details_id" value="0" id="details_id_">
        <input type="hidden" class="goods2" id="goods2_" />
        <input type="hidden" id="goods_" name="goods[]" class="goods" />
        <input type="hidden" class="rate" id="rate_" />
        <input type="hidden" class="custname" id="custname_" />
    <?php } ?>

    <!-- Save Footer -->
    <div class="cust-card" style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; padding:14px 20px;">
        <div style="font-size:12px; color: var(--erp-text-muted);">
            Fields marked <span style="color: var(--erp-red); font-weight:700;">*</span> are required. Ledger account is automatically created/updated under Sundry Debtors.
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
            <span id="wait" style="color: var(--erp-accent-text); display:none;"><div class="spinner spinner-info mr-2"></div></span>
            <a class="cust-head-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Customer/list'; ?>">Cancel</a>
            <button type="button" class="cust-save-btn" id="customer_save">
                <?php echo $is_edit ? 'Update Customer' : 'Save Customer'; ?>
            </button>
        </div>
    </div>
</div>

<?php $this->load->view('js/customer'); ?>

<script type="text/javascript">
    function custAutoExtractPan(gstVal) {
        var g = (gstVal || '').trim().toUpperCase();
        if (g.length === 15) {
            var extracted = g.substring(2, 12);
            if ($('#pan_no').val().trim() === '') {
                $('#pan_no').val(extracted);
            }
        }
    }

    function toggleCustGstReq() {
        var gt = $('#gst_type').val();
        if (gt === 'Unregistered' || gt === 'Export') {
            $('#cust_gst_req_star').hide();
            $('#gst').attr('placeholder', 'Not required (' + gt + ')');
        } else {
            $('#cust_gst_req_star').show();
            $('#gst').attr('placeholder', '15-char GSTIN');
        }
    }

    function copyMainToBillingAddress() {
        $('#bill_name').val($('#name').val());
        $('#bill_address').val($('#address').val());
        $('#bill_city').val($('#city').val());
        $('#bill_state').val($('#state').val());
        $('#bill_country').val($('#country').val());
        $('#bill_zip').val($('#zip').val());
        $('#gst2').val($('#gst').val());
        fun_message('success', 'Copied', 'Main address copied to Billing Address', 'toast-bottom-right');
    }

    $(document).ready(function() {
        toggleCustGstReq();
    });
</script>
