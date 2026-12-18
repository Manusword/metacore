<style>
    .pst-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .pst-header h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
    .pst-outline-btn {
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        font-weight: 600;
    }
    .pst-outline-btn:hover {
        background-color: #e37209 !important;
        border-color: #e37209 !important;
        color: #ffffff !important;
    }
    .pst-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 8px;
        margin-bottom: 18px;
    }
    .pst-filter-card label {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="pst-header">
        <h1>PO Status &amp; Pending Tracker</h1>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onClick="fun_export_xls()" class="btn btn-sm pst-outline-btn">
                <i class="nav-icon i-File-Excel mr-1"></i> Export Excel
            </button>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add_invoice2" class="btn btn-sm pst-outline-btn">
                + Receive Against PO
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important;">
                + Create New PO
            </a>
        </div>
    </div>

    <div class="pst-filter-card">
        <div class="form-row align-items-end">
            <div class="col-md-2 form-group">
                <label for="search_date1">From Date</label>
                <input type="text" class="form-control" id="search_date1" name="search_date1" autocomplete="off" value="<?php echo isset($search_date1) ? $search_date1 : date('01-m-Y');?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="search_date2">To Date</label>
                <input type="text" class="form-control" id="search_date2" name="search_date2" autocomplete="off" value="<?php echo isset($search_date2) ? $search_date2 : date('d-m-Y');?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="supplier">Supplier</label>
                <select class="form-control" id="supplier">
                    <option value="">All Suppliers</option>
                    <?php foreach($supplier as $d): ?>
                        <option value="<?php echo $d['id'];?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 form-group">
                <label for="pst_product">Filter by Item / Product</label>
                <select class="form-control" id="pst_product">
                    <option value="">All Items</option>
                    <?php if(!empty($products)): foreach($products as $p): ?>
                        <option value="<?php echo $p['product_id'];?>">
                            <?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="col-md-3 form-group">
                <label for="pst_product_text">Search Item Name / HSN</label>
                <input type="text" class="form-control" id="pst_product_text" autocomplete="off" placeholder="Type item name or HSN...">
            </div>

            <div class="col-md-2 form-group">
                <label for="pst_po_no">PO No.</label>
                <input type="text" class="form-control" id="pst_po_no" autocomplete="off" placeholder="Search PO No...">
            </div>

            <div class="col-md-2 form-group">
                <label for="pst_stage">PO Stage</label>
                <select class="form-control" id="pst_stage">
                    <option value="all" selected>All Active POs</option>
                    <option value="5">Sent to Supplier</option>
                    <option value="pending_approval">Pending Approval</option>
                    <option value="4">Approved (Not Sent)</option>
                    <option value="3">Rejected</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="pst_delivery_status">Delivery Status</label>
                <select class="form-control" id="pst_delivery_status">
                    <option value="">All</option>
                    <option value="pending">Pending Only</option>
                    <option value="partial">Partially Received</option>
                    <option value="completed">Fully Received</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="pst_po_type">PO Type</label>
                <select class="form-control" id="pst_po_type">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">FG</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="report_type">View Mode</label>
                <select class="form-control" id="report_type">
                    <option value="table_expand" selected>PO Table (Expandable)</option>
                    <option value="po_wise">PO-wise Cards</option>
                    <option value="supplier_wise">Supplier-wise Combine</option>
                </select>
            </div>

            <div class="col-md-2 form-group d-flex" style="gap: 6px;">
                <button type="button" id="po_product_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search
                </button>
                <button type="button" id="po_product_reset" class="btn btn-secondary">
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
                        <?php $this->load->view('po/show_table_product', array(
                            'res2' => $res2,
                            'report_type' => isset($report_type) ? $report_type : 'table_expand',
                            'filter_product_id' => isset($filter_product_id) ? $filter_product_id : '',
                            'filter_product_text' => isset($filter_product_text) ? $filter_product_text : ''
                        ));?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/po_js');?>
