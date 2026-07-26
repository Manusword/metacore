<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-4">
        <h1 class="mr-2">Store Product Inventory</h1>
        <ul>
            <li>Store</li>
            <li>Product Stock List</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title text-primary"><i class="i-Filter-2 mr-2"></i>Filter Options</h5>
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted mb-1" style="font-size: 11px;">Category</label>
                    <select class="form-control form-control-sm" name="cat" id="cat" onChange="setTimeout(function(){$('#store_product_search').click();}, 100);">
                        <option value="">All Categories</option>
                        <?php foreach($cat2 as $d){ ?>
                            <option value="<?php echo $d['category_id'];?>">
                                <?php echo $d['name'];?>
                            </option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted mb-1" style="font-size: 11px;">Product (Type & Click to Select)</label>
                    <input type="text" class="form-control form-control-sm" id="name2_" placeholder="Type Product Name" onKeyUp="fun_get_product(this.id,'name2_','name_','diff_id_one_search')">
                    <input type="hidden" id="name_">
                </div>
                
                <div class="col-md-2 col-sm-12 mb-2">
                    <button type="button" id="store_product_search" class="btn btn-primary btn-block btn-sm" style="background-color: <?php echo $this->Company->table_bg_color(); ?>; border-color: <?php echo $this->Company->table_bg_color(); ?>; color: <?php echo $this->Company->table_ft_color(); ?>;">
                        <i class="i-Magnifi-Glass1 mr-2"></i>Search
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Table Card -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title text-primary m-0"><i class="i-Folder-Archive mr-2"></i>Current Store Balance</h5>
                <button onclick="fun_export_xls()" class="btn btn-outline-success btn-sm"><i class="i-File-Excel mr-2"></i>Export to Excel</button>
            </div>
            <div id="table_show">
                <?php $this->load->view('store/show_table', $res2); ?>
            </div>  
        </div>
    </div>
</div>

<style>
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>

<?php $this->load->view('js/product_js');?>
