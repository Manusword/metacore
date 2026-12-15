<style>
    .inv-list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .inv-list-header h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
    .inv-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 8px;
        margin-bottom: 18px;
    }
    .inv-filter-card label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
    .inv-btn-neutral {
        display: inline-flex; align-items: center; gap: 5px;
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 6px; padding: 5px 11px; font-size: 0.8rem; font-weight: 700; cursor: pointer;
        text-decoration: none !important;
    }
    .inv-btn-neutral:hover { border-color: #e37209 !important; color: #e37209 !important; }
    .inv-pt-tabs {
        display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 12px;
        padding-bottom: 10px; border-bottom: 1px solid var(--erp-border);
    }
    .inv-pt-tab {
        padding: 6px 13px; border-radius: 8px; font-size: 12px; font-weight: 800; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2);
        color: var(--erp-text-strong); transition: all 0.15s;
    }
    .inv-pt-tab:hover { border-color: #e37209; color: #e37209; }
    .inv-pt-tab.active { background: #e37209; border-color: #e37209; color: #ffffff !important; }
</style>

<?php $pt_counts = isset($pt_counts) ? $pt_counts : array('All'=>0,'RM'=>0,'Consumable'=>0,'Other'=>0,'FG'=>0); ?>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="inv-list-header">
        <h1>Purchase Invoice Report</h1>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onClick="fun_export_xls()" class="inv-btn-neutral">
                <i class="nav-icon i-File-Excel"></i> Export Excel
            </button>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add_invoice" class="inv-btn-neutral">
                + Direct Invoice
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add_invoice2" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important; font-weight:700;">
                + Invoice Against PO
            </a>
        </div>
    </div>

    <div class="inv-filter-card">
        <div class="inv-pt-tabs">
            <button type="button" class="inv-pt-tab active" data-pt="" onclick="setInvProductTypeTab(this, '')">All Invoices (<?php echo intval($pt_counts['All']); ?>)</button>
            <button type="button" class="inv-pt-tab" data-pt="RM" onclick="setInvProductTypeTab(this, 'RM')">Raw Material / RM (<?php echo intval($pt_counts['RM']); ?>)</button>
            <button type="button" class="inv-pt-tab" data-pt="Consumable" onclick="setInvProductTypeTab(this, 'Consumable')">Consumable (<?php echo intval($pt_counts['Consumable']); ?>)</button>
            <button type="button" class="inv-pt-tab" data-pt="Other" onclick="setInvProductTypeTab(this, 'Other')">Other (<?php echo intval($pt_counts['Other']); ?>)</button>
            <?php if (!empty($pt_counts['FG'])): ?>
                <button type="button" class="inv-pt-tab" data-pt="FG" onclick="setInvProductTypeTab(this, 'FG')">FG (<?php echo intval($pt_counts['FG']); ?>)</button>
            <?php endif; ?>
            <input type="hidden" id="inv_filter_product_type" value="">
        </div>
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
                <select class="form-control" name="supplier" id="supplier">
                    <option value="">All Suppliers</option>
                    <?php foreach($supplier as $d): ?>
                        <option value="<?php echo $d['id'];?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3 form-group">
                <label for="inv_filter_product">Filter by Item / Product</label>
                <select class="form-control" id="inv_filter_product">
                    <option value="">All Items</option>
                    <?php if(!empty($products)): foreach($products as $p): ?>
                        <option value="<?php echo $p['product_id'];?>">
                            <?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="col-md-3 form-group">
                <label for="inv_filter_product_text">Search Item Name / HSN</label>
                <input type="text" class="form-control" id="inv_filter_product_text" autocomplete="off" placeholder="Type item name or HSN...">
            </div>

            <div class="col-md-2 form-group">
                <label for="invoice_no">Invoice / Challan No.</label>
                <input type="text" class="form-control" id="invoice_no" autocomplete="off" placeholder="Invoice No...">
            </div>

            <div class="col-md-2 form-group">
                <label for="gate_pass">Gate Entry No.</label>
                <input type="text" class="form-control" id="gate_pass" autocomplete="off" placeholder="Gate No...">
            </div>

            <div class="col-md-2 form-group">
                <label for="inv_filter_type">Bill Type</label>
                <select class="form-control" id="inv_filter_type">
                    <option value="">All Types</option>
                    <option value="Invoice">Invoice</option>
                    <option value="Challan">Challan</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="inv_filter_status">Status</label>
                <select class="form-control" id="inv_filter_status">
                    <option value="Active" selected>Active</option>
                    <option value="Cancelled">Cancelled</option>
                    <option value="Returned">Returned</option>
                    <option value="All">All Status</option>
                </select>
            </div>

            <div class="col-md-4 form-group d-flex" style="gap: 8px;">
                <button type="button" id="po_invoice_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search Invoices
                </button>
                <button type="button" id="po_invoice_reset" class="btn btn-secondary">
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
                        <?php $this->load->view('po/invoice/show_table', array(
                            'res2' => $res2,
                            'items_map' => isset($items_map) ? $items_map : array(),
                            'inv_qc_map' => isset($inv_qc_map) ? $inv_qc_map : array('by_invoice'=>array(),'by_detail'=>array()),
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
