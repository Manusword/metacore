<?php
$customer_types = array('Manufacturer', 'Trader', 'Dealer', 'Distributor', 'OEM', 'Direct / End User', 'Supplier');
$gst_types = array('Regular', 'Composition', 'Unregistered', 'SEZ', 'Export');
?>

<style>
    .cust-rep-wrap { color: var(--erp-text); }
    .cust-rep-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .cust-rep-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .cust-rep-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .cust-rep-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .cust-act-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .cust-act-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .cust-act-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .cust-act-btn.primary:hover { background: #cf6506; }
    .cust-act-btn.excel { background: #14532d; border-color: #166534; color: #dcfce7 !important; }
    .cust-act-btn.excel:hover { background: #166534; color: #ffffff !important; }

    .cust-filter-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 16px 18px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .cust-filter-title {
        font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px;
        color: var(--erp-accent-text); margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    }
    .cust-f-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .cust-filter-card .form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 34px; font-size: 12px; padding: 4px 9px;
    }
    .cust-filter-card .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.2) !important;
    }
    .cust-btn-search {
        background: #e37209; border: 1px solid #e37209; color: #ffffff !important;
        padding: 6px 18px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; height: 34px;
    }
    .cust-btn-search:hover { background: #cf6506; }
    .cust-btn-reset {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); color: var(--erp-text) !important;
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; height: 34px;
    }
    .cust-btn-reset:hover { background: var(--erp-row-hover); border-color: #6b7280; }
</style>

<div class="main-content cust-rep-wrap">
    <div class="cust-rep-head">
        <div>
            <h1 class="cust-rep-title">Customer Directory &amp; Report</h1>
            <div class="cust-rep-sub">View all customers, GST/PAN compliance, credit limits, opening balances &amp; quick Call / WhatsApp / Email actions</div>
        </div>
        <div class="cust-rep-actions">
            <button type="button" class="cust-act-btn excel" onClick="fun_export_xls();">
                <i class="i-File-Excel"></i> Export Excel
            </button>
            <a class="cust-act-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Customer/add'; ?>">
                <i class="i-Add-User"></i> + Add New Customer
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="cust-filter-card">
        <div class="cust-filter-title">Filter Customers</div>
        <div class="form-row">
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-f-lbl">Search (Name / Code / GST / PAN / Phone)</label>
                <input type="text" class="form-control cust-enter-search" id="name" name="name" placeholder="Type to search..." value="<?php if (isset($name)) echo htmlspecialchars($name); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-f-lbl">Customer Type</label>
                <select class="form-control" name="type" id="type">
                    <option value="">All Types</option>
                    <?php foreach ($customer_types as $ct) { ?>
                        <option value="<?php echo htmlspecialchars($ct); ?>" <?php if (isset($type) && $type == $ct) echo 'selected'; ?>><?php echo htmlspecialchars($ct); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-f-lbl">GST Reg. Type</label>
                <select class="form-control" id="gst_type">
                    <option value="">All GST Types</option>
                    <?php foreach ($gst_types as $gt) { ?>
                        <option value="<?php echo htmlspecialchars($gt); ?>"><?php echo htmlspecialchars($gt); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="cust-f-lbl">Status</label>
                <select class="form-control" id="status">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Deactive">Deactive</option>
                    <option value="Pending">Pending</option>
                    <option value="Banned">Banned</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="cust-f-lbl">State</label>
                <select class="form-control" id="state">
                    <option value="">All States</option>
                    <?php if (!empty($state)) { foreach ($state as $st) {
                        $sval = $st['state_name'] . ' (' . $st['state_id'] . ')';
                    ?>
                        <option value="<?php echo htmlspecialchars($sval); ?>"><?php echo htmlspecialchars($sval); ?></option>
                    <?php } } ?>
                </select>
            </div>
        </div>

        <div class="form-row mt-1 align-items-end">
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="cust-f-lbl">City</label>
                <input type="text" class="form-control cust-enter-search" id="city" name="city" placeholder="City" value="<?php if (isset($city)) echo htmlspecialchars($city); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="cust-f-lbl">Sales Person</label>
                <input type="text" class="form-control cust-enter-search" id="sales_person" name="sales_person" placeholder="Sales executive">
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="cust-f-lbl">Area / Location</label>
                <input type="text" class="form-control cust-enter-search" id="area_location" name="area_location" placeholder="Area / zone">
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="cust-f-lbl">Follow-Up List</label>
                <select class="form-control" id="show_in_follow_up">
                    <option value="">All</option>
                    <option value="Yes">Yes</option>
                    <option value="No">No</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="cust-f-lbl">Disputed Account</label>
                <select class="form-control" id="disputed_issue">
                    <option value="">All</option>
                    <option value="1">Disputed Only</option>
                    <option value="0">Non-Disputed</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-12 mb-1 d-flex justify-content-end align-items-end" style="gap:8px;">
                <button type="button" class="cust-btn-reset" id="customer_reset">Reset</button>
                <button type="button" class="cust-btn-search" id="customer_search">Search</button>
            </div>
        </div>
    </div>

    <div id="table_show">
        <?php $this->load->view('customer/show_table'); ?>
    </div>
</div>

<?php $this->load->view('js/customer'); ?>
