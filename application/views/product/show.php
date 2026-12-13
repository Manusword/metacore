<style>
    .pl-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 10px;
        margin-bottom: 18px;
    }
    .pl-filter-card label {
        font-size: 0.78rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
    .pl-header-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .pl-header-bar h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="pl-header-bar">
        <h1>Product List</h1>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" onClick="fun_export_xls()" class="btn btn-outline-light btn-sm">
                <i class="nav-icon i-File-Excel mr-1"></i> Export Excel
            </button>
            <a href="<?php echo base_url();?>index.php/Welcome/home?Product/add" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important;">
                + Add New Product
            </a>
        </div>
    </div>

    <div class="pl-filter-card">
        <div class="form-row align-items-end">
            <div class="col-md-2 form-group">
                <label for="filter_product_type">Product Type</label>
                <select class="form-control" id="filter_product_type">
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

            <div class="col-md-3 form-group">
                <label for="name2_">Search Product / HSN / Brand</label>
                <input type="text" class="form-control" id="name2_" placeholder="Type name, HSN, or brand..." autocomplete="off" onKeyUp="fun_get_product(this.id,'name2_','name_','diff_id_one_search')">
                <input type="hidden" id="name_">
            </div>

            <div class="col-md-2 form-group">
                <label for="filter_status">Status</label>
                <select class="form-control" id="filter_status">
                    <option value="">All Status</option>
                    <option value="Active">Active</option>
                    <option value="Deactive">Deactive</option>
                    <option value="Pending">Pending</option>
                    <option value="Banned">Banned</option>
                </select>
            </div>

            <div class="col-md-3 form-group d-flex" style="gap: 8px;">
                <button type="button" id="product_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search
                </button>
                <button type="button" id="product_search_reset" class="btn btn-secondary">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                <div class="card-body">
                    <div id="table_show"><?php $this->load->view('product/show_table', array('res2' => $res2));?></div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<?php $this->load->view('js/product_js');?>
