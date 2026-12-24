<?php
$from_date_val = isset($from_date) ? $from_date : date('01-m-Y');
$to_date_val = isset($to_date) ? $to_date : date('d-m-Y');
$purposes = array('Production', 'Maintenance', 'General / Office', 'Tool Room', 'R&D / Sample', 'Packing / Dispatch', 'Other');
$shifts = array('General', 'Shift A', 'Shift B', 'Shift C');
?>

<style>
    .iss-rep-wrap { color: var(--erp-text); }
    .iss-rep-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .iss-rep-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .iss-rep-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .iss-rep-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .iss-act-btn {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 7px 14px; border-radius: 6px; font-size: 12px; font-weight: 600;
        text-decoration: none !important; cursor: pointer; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important; transition: all 0.15s ease;
    }
    .iss-act-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .iss-act-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .iss-act-btn.primary:hover { background: #cf6506; }
    .iss-act-btn.excel { background: #14532d; border-color: #166534; color: #dcfce7 !important; }
    .iss-act-btn.excel:hover { background: #166534; color: #ffffff !important; }

    .iss-filter-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 16px 18px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .iss-filter-top {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; margin-bottom: 12px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    }
    .iss-filter-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--erp-accent-text); }
    .iss-preset-group { display: flex; flex-wrap: wrap; gap: 6px; }
    .iss-preset-btn {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label);
        padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; cursor: pointer;
    }
    .iss-preset-btn:hover { border-color: #e37209; color: var(--erp-accent-text); }

    .iss-f-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .iss-filter-card .form-control {
        background-color: var(--erp-surface-2) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 34px; font-size: 12px; padding: 4px 9px;
    }
    .iss-filter-card .form-control:focus {
        border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.2) !important;
    }
    .iss-btn-search {
        background: #e37209; border: 1px solid #e37209; color: #ffffff !important;
        padding: 6px 18px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; height: 34px;
    }
    .iss-btn-search:hover { background: #cf6506; }
    .iss-btn-reset {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); color: var(--erp-text) !important;
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; height: 34px;
    }
    .iss-btn-reset:hover { background: var(--erp-row-hover); border-color: #6b7280; }
</style>

<div class="main-content iss-rep-wrap">
    <div class="iss-rep-head">
        <div>
            <h1 class="iss-rep-title">Store Issue Report</h1>
            <div class="iss-rep-sub">Track all material issue slips, department consumption, issued items, quantities &amp; values</div>
        </div>
        <div class="iss-rep-actions">
            <a class="iso-link-btn" href="<?php echo base_url('index.php/Iso/qms_material_issue'); ?>" target="_blank" title="Open Printable Material Issue Sheet">&#128424; Material Issue Sheet</a>
            <a class="iso-link-btn" href="<?php echo base_url('index.php/Iso/qms_rm_register'); ?>" target="_blank" title="Open Printable RM Issue & Receive Register">&#128424; RM Issue Register</a>
            <button type="button" class="iss-act-btn excel" onClick="fun_export_xls();">
                <i class="i-File-Excel"></i> Export Excel
            </button>
            <a class="iss-act-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Store/list_stock'; ?>">
                <i class="i-Box-Full"></i> Store Stock
            </a>
            <a class="iss-act-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Store/issue_request'; ?>">
                <i class="i-Add"></i> + New Issue Slip
            </a>
        </div>
    </div>

    <!-- Dark Filter Card -->
    <div class="iss-filter-card">
        <div class="iss-filter-top">
            <span class="iss-filter-title">Filter Issued Material</span>
            <div class="iss-preset-group">
                <button type="button" class="iss-preset-btn" onclick="setIssDatePreset('today')">Today</button>
                <button type="button" class="iss-preset-btn" onclick="setIssDatePreset('month')">This Month</button>
                <button type="button" class="iss-preset-btn" onclick="setIssDatePreset('30d')">Last 30 Days</button>
                <button type="button" class="iss-preset-btn" onclick="setIssDatePreset('all')">All Dates</button>
            </div>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">From Date</label>
                <input type="text" class="form-control iss-enter-search" id="search_date1" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo htmlspecialchars($from_date_val); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">To Date</label>
                <input type="text" class="form-control iss-enter-search" id="search_date2" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php echo htmlspecialchars($to_date_val); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Issue Slip / WO No.</label>
                <input type="text" class="form-control iss-enter-search" id="issue_no" placeholder="Slip # or WO #">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Issue Type</label>
                <select class="form-control" id="issue_type">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">Finished Goods (FG)</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Purpose</label>
                <select class="form-control" id="purpose">
                    <option value="">All Purposes</option>
                    <?php foreach ($purposes as $p) { ?>
                        <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars($p); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Shift</label>
                <select class="form-control" id="shift">
                    <option value="">All Shifts</option>
                    <?php foreach ($shifts as $s) { ?>
                        <option value="<?php echo htmlspecialchars($s); ?>"><?php echo htmlspecialchars($s); ?></option>
                    <?php } ?>
                </select>
            </div>
        </div>

        <div class="form-row mt-1 align-items-end">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Department</label>
                <select class="form-control" id="dept" onChange="fun_get_machine_form_dept_id(this.value,'mc_no','diff_id')">
                    <option value="">All Departments</option>
                    <?php foreach ($dept as $d) { ?>
                        <option value="<?php echo $d['department_id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Machine No.</label>
                <select class="form-control" id="mc_no">
                    <option value="">All Machines</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Category</label>
                <select class="form-control" id="cat">
                    <option value="">All Categories</option>
                    <?php foreach ($cat2 as $c) { ?>
                        <option value="<?php echo $c['category_id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Product</label>
                <select class="form-control" id="name_">
                    <option value="">All Products</option>
                    <?php if (!empty($products)) { foreach ($products as $pr) { ?>
                        <option value="<?php echo $pr['product_id']; ?>"><?php echo htmlspecialchars($pr['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Search Item / Remarks</label>
                <input type="text" class="form-control iss-enter-search" id="product_text" placeholder="Name, HSN, note...">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="iss-f-lbl">Received / Indentor</label>
                <input type="text" class="form-control iss-enter-search" id="req_by" placeholder="Name or emp code" onKeyUp="op_search(this.id)">
            </div>
        </div>

        <div class="form-row mt-1 align-items-end">
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="iss-f-lbl">Grade</label>
                <select class="form-control" id="grade">
                    <option value="">All Grades</option>
                    <?php foreach ($grade as $g) { ?>
                        <option value="<?php echo $g['id']; ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="iss-f-lbl">Status / Stage</label>
                <select class="form-control" id="status">
                    <option value="">All Status</option>
                    <option value="2">Approved / Issued</option>
                    <option value="1">Pending (Store)</option>
                    <option value="9">Rejected</option>
                </select>
            </div>
            <div class="col-md-8 col-sm-12 mb-1 d-flex justify-content-end align-items-end" style="gap:8px;">
                <button type="button" class="iss-btn-reset" id="store_issue_reset">Reset</button>
                <button type="button" class="iss-btn-search" id="store_issue_search">Search Report</button>
            </div>
        </div>
    </div>

    <!-- Results Table Container -->
    <div id="table_show">
        <?php $this->load->view('store/issue/show_table'); ?>
    </div>
</div>

<?php $this->load->view('js/product_js'); ?>

<script type="text/javascript">
    function fmtDmy(d) {
        var dd = ('0' + d.getDate()).slice(-2);
        var mm = ('0' + (d.getMonth() + 1)).slice(-2);
        return dd + '-' + mm + '-' + d.getFullYear();
    }

    function setIssDatePreset(mode) {
        var now = new Date();
        if (mode === 'today') {
            $('#search_date1').val(fmtDmy(now));
            $('#search_date2').val(fmtDmy(now));
        } else if (mode === 'month') {
            var first = new Date(now.getFullYear(), now.getMonth(), 1);
            $('#search_date1').val(fmtDmy(first));
            $('#search_date2').val(fmtDmy(now));
        } else if (mode === '30d') {
            var past = new Date(now.getTime() - 30 * 86400000);
            $('#search_date1').val(fmtDmy(past));
            $('#search_date2').val(fmtDmy(now));
        } else if (mode === 'all') {
            $('#search_date1').val('');
            $('#search_date2').val('');
        }
        $('#store_issue_search').trigger('click');
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#search_date1, #search_date2').datepicker({ format: 'dd-mm-yyyy', autoclose: true, todayHighlight: true });
        }
    });
</script>
