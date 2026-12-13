<?php
    $emp_id = $this->session->userdata('login_emp_id');
    $seg2 = 'Purchase Orders';
    if (isset($po_search_stage)) {
        if ($po_search_stage == 1) {
            $seg2 = "New PO List";
        } elseif ($po_search_stage == 2) {
            $seg2 = "PO Approved by Dept.";
        } elseif ($po_search_stage == 3) {
            $seg2 = "Rejected PO List";
        } elseif ($po_search_stage == 4) {
            $seg2 = "PO Approved By G.M / M.D";
        } elseif ($po_search_stage == 11) {
            $seg2 = "PO Approved By G.M";
        } elseif ($po_search_stage == 5) {
            $seg2 = "PO Sent To Supplier";
        }
    }
?>

<style>
    .po-list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .po-list-header h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
    .po-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 8px;
        margin-bottom: 18px;
    }
    .po-filter-card label {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="po-list-header">
        <h1><?php echo $seg2; ?></h1>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" onClick="fun_export_xls()" class="btn btn-outline-light btn-sm">
                <i class="nav-icon i-File-Excel mr-1"></i> Export Excel
            </button>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important;">
                + Create New PO
            </a>
        </div>
    </div>

    <div class="po-filter-card">
        <input type="hidden" name="po_search_stage" id="po_search_stage" value="<?php echo isset($po_search_stage) ? $po_search_stage : '';?>">
        <div class="form-row align-items-end">
            <div class="col-md-2 form-group">
                <label for="search_date1">From Date</label>
                <input type="text" class="form-control" id="search_date1" name="search_date1" autocomplete="off" value="<?php if(isset($search_date1)){echo $search_date1;}else{echo date('01-m-Y');}?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="search_date2">To Date</label>
                <input type="text" class="form-control" id="search_date2" name="search_date2" autocomplete="off" value="<?php if(isset($search_date2)){echo $search_date2;}else{echo date('d-m-Y');}?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="po_filter_type">PO Type</label>
                <select class="form-control" id="po_filter_type">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">FG</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="name">Supplier Name</label>
                <select class="form-control" name="name" id="name">
                    <option value="">All Suppliers</option>
                    <?php foreach($supplier as $d): ?>
                        <option <?php if(isset($name) && $name==$d['id']) echo "selected";?> value="<?php echo $d['id'];?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="pono">P.O. No.</label>
                <input type="text" class="form-control" id="pono" name="pono" autocomplete="off" placeholder="Search PO No..." value="<?php if(isset($pono)) echo htmlspecialchars($pono, ENT_QUOTES, 'UTF-8');?>">
            </div>

            <div class="col-md-2 form-group d-flex" style="gap: 6px;">
                <button type="button" id="po_list_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search
                </button>
                <button type="button" id="po_list_reset" class="btn btn-secondary">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                <div class="card-body">
                    <div id="table_show">
                        <?php $this->load->view('po/show_table', array('res2' => $res2, 'po_search_stage' => (isset($po_search_stage) ? $po_search_stage : '')));?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/po_js');?>
