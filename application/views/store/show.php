<style>
    .st-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .st-header-bar h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
    .st-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 8px;
        margin-bottom: 18px;
    }
    .st-filter-card label {
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
    .st-btn-neutral {
        display: inline-flex; align-items: center; gap: 5px;
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 6px; padding: 5px 11px; font-size: 0.8rem; font-weight: 700; cursor: pointer;
        text-decoration: none !important;
    }
    .st-btn-neutral:hover { border-color: #e37209 !important; color: #e37209 !important; }
    .st-pt-tabs {
        display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 12px;
        padding-bottom: 10px; border-bottom: 1px solid var(--erp-border);
    }
    .st-pt-tab {
        padding: 6px 13px; border-radius: 8px; font-size: 12px; font-weight: 800; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2);
        color: var(--erp-text-strong); transition: all 0.15s;
    }
    .st-pt-tab:hover { border-color: #e37209; color: #e37209; }
    .st-pt-tab.active { background: #e37209; border-color: #e37209; color: #ffffff !important; }
</style>

<?php $pt_counts = isset($pt_counts) ? $pt_counts : array('All'=>0,'RM'=>0,'Consumable'=>0,'FG'=>0,'Other'=>0); ?>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="st-header-bar">
        <h1>Store Stock &amp; Inventory</h1>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="button" onclick="fun_export_xls()" class="st-btn-neutral">
                <i class="nav-icon i-File-Excel"></i> Export Excel
            </button>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Store/issue_request" class="st-btn-neutral">
                + Issue Stock
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add_invoice2" class="st-btn-neutral">
                + Receive via PO
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Store/list_stock_update" class="st-btn-neutral">
                Stock Update
            </a>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Po/add" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important; font-weight:700;">
                + Create PO
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="st-filter-card">
        <div class="st-pt-tabs">
            <button type="button" class="st-pt-tab active" data-pt="" onclick="setStoreProductTypeTab(this, '')">All Stock (<?php echo intval($pt_counts['All']); ?>)</button>
            <button type="button" class="st-pt-tab" data-pt="RM" onclick="setStoreProductTypeTab(this, 'RM')">Raw Material / RM (<?php echo intval($pt_counts['RM']); ?>)</button>
            <button type="button" class="st-pt-tab" data-pt="Consumable" onclick="setStoreProductTypeTab(this, 'Consumable')">Consumable (<?php echo intval($pt_counts['Consumable']); ?>)</button>
            <button type="button" class="st-pt-tab" data-pt="Other" onclick="setStoreProductTypeTab(this, 'Other')">Other (<?php echo intval($pt_counts['Other']); ?>)</button>
            <button type="button" class="st-pt-tab" data-pt="FG" onclick="setStoreProductTypeTab(this, 'FG')">FG (<?php echo intval($pt_counts['FG']); ?>)</button>
        </div>
        <div class="form-row align-items-end">
            <div class="col-md-2 form-group">
                <label for="st_product_type">Product Type</label>
                <select class="form-control" id="st_product_type">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">FG</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="cat">Category</label>
                <select class="form-control" name="cat" id="cat">
                    <option value="">All Categories</option>
                    <?php foreach($cat2 as $d): ?>
                        <option value="<?php echo $d['category_id'];?>" data-product-type="<?php echo isset($d['product_type']) ? htmlspecialchars($d['product_type'], ENT_QUOTES, 'UTF-8') : '';?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="st_product_select">Select Item</label>
                <select class="form-control" id="st_product_select">
                    <option value="">All Items</option>
                    <?php if(!empty($products)): foreach($products as $p): ?>
                        <option value="<?php echo $p['product_id'];?>">
                            <?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="name2_">Search Name / HSN / Brand</label>
                <input type="text" class="form-control" id="name2_" placeholder="Type name, HSN..." autocomplete="off">
                <input type="hidden" id="name_">
            </div>

            <div class="col-md-2 form-group">
                <label for="st_stock_status">Stock Status</label>
                <select class="form-control" id="st_stock_status">
                    <option value="">All Stock</option>
                    <option value="in_stock">In Stock (&gt; 0)</option>
                    <option value="out_of_stock">Out of Stock (0)</option>
                    <option value="low_stock">Low / Re-order Alert</option>
                    <option value="overstock">Overstock (&gt; Max)</option>
                    <option value="pending_po">Incoming PO Pending</option>
                </select>
            </div>

            <div class="col-md-2 form-group d-flex" style="gap: 6px;">
                <button type="button" id="store_product_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search
                </button>
                <button type="button" id="store_product_reset" class="btn btn-secondary">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <!-- Stock Table Card -->
    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                <div class="card-body">
                    <div id="table_show">
                        <?php $this->load->view('store/show_table', array(
                            'res2' => $res2,
                            'history_map' => isset($history_map) ? $history_map : array(),
                            'lot_map' => isset($lot_map) ? $lot_map : array(),
                            'rm_qc_map' => isset($rm_qc_map) ? $rm_qc_map : array()
                        )); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/product_js');?>
