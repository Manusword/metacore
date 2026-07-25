<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-4">
        <h1 class="mr-2">Inventory Stock Display</h1>
        <ul>
            <li><a href="<?php echo base_url().'index.php/Welcome/home?Store/issue_list'; ?>">Store</a></li>
            <li>Stock List</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>

    <!-- Department Selector Tabs -->
    <div class="row mb-3">
        <div class="col-md-12">
            <ul class="nav nav-pills nav-fill" id="stockTabs" role="tablist" style="background-color: #f1f5f9; padding: 5px; border-radius: 8px;">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold text-uppercase py-2" id="fg-tab" data-toggle="tab" href="#fg-content" role="tab" aria-selected="true" onclick="changeDept('FG')" style="border-radius: 6px; cursor: pointer;">
                        <i class="i-Yes mr-2"></i>Finished Goods (FG)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold text-uppercase py-2" id="wip-tab" data-toggle="tab" href="#wip-content" role="tab" aria-selected="false" onclick="changeDept('WIP')" style="border-radius: 6px; cursor: pointer;">
                        <i class="i-Loading-3 mr-2"></i>Work In Progress (WIP)
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Hidden Field for Department -->
    <input type="hidden" id="dept" value="FG" />

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title text-primary"><i class="i-Filter-2 mr-2"></i>Filter Options</h5>
            <div class="row align-items-end">
                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Product / Size</label>
                    <input type="text" class="form-control form-control-sm" id="goods2_" placeholder="Type to Search" onKeyUp="fun_get_product(this.id,'goods2_','goods_','diff_id_one_search2')" />
                    <input type="hidden" class="goods" id="goods_" value="" />
                </div>

                <div class="col-md-1 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Dia</label>
                    <input type="text" class="form-control form-control-sm" id="dia" placeholder="Dia" />
                </div>

                <div class="col-md-1 col-sm-6 mb-2" id="filter_oil_container">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Oil Option</label>
                    <select class="form-control form-control-sm" id="oil" onChange="setTimeout(function(){$('#stock_search').click();}, 100);">
                        <option value="">All</option>
                        <option>Oil</option>
                        <option>Without Oil</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Spool/Coil</label>
                    <select class="form-control form-control-sm" id="spool_coil" onChange="setTimeout(function(){$('#stock_search').click();}, 100);">
                        <option value="">All</option>
                        <option value="Spool">Spool</option>
                        <option value="Coil">Coil</option>
                    </select>
                </div>

                <div class="col-md-1 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Grade (Sel)</label>
                    <select class="form-control form-control-sm" id="grade" onChange="setTimeout(function(){$('#stock_search').click();}, 100);">
                        <option value="">All</option>
                        <?php foreach($grade as $d) { ?>
                            <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                        <?php } ?>
                    </select>
                </div>

                <div class="col-md-1 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Grade (Txt)</label>
                    <input type="text" class="form-control form-control-sm" id="grade_text" placeholder="e.g. 38B" onKeyUp="setTimeout(function(){$('#stock_search').click();}, 500);" />
                </div>

                <div class="col-md-2 col-sm-6 mb-2">
                    <label class="font-weight-bold text-muted" style="font-size: 11px;">Unit</label>
                    <select class="form-control form-control-sm" id="unit" onChange="setTimeout(function(){$('#stock_search').click();}, 100);">
                        <option value="">All</option>
                        <?php 
                        foreach($unit as $d) {
                            if($d['unit_id'] != 1 && $d['unit_id'] != 3) {
                                continue;
                            }
                        ?>
                            <option value="<?php echo $d['unit_id']; ?>"><?php echo $d['name']; ?></option>
                        <?php } ?>
                    </select>
                </div>
                
                <div class="col-md-2 col-sm-12 mb-2">
                    <button type="button" id="stock_search" class="btn btn-primary btn-block btn-sm" style="background-color: <?php echo $this->Company->table_bg_color(); ?>; border-color: <?php echo $this->Company->table_bg_color(); ?>; color: <?php echo $this->Company->table_ft_color(); ?>;">
                        <i class="i-Magnifi-Glass1 mr-2"></i>Search
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Stock Content Card -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="card-title text-primary m-0" id="report_title"><i class="i-Folder-Archive mr-2"></i>Finished Goods Stock List</h5>
                <button onclick="fun_export_xls()" class="btn btn-outline-success btn-sm"><i class="i-File-Excel mr-2"></i>Export to Excel</button>
            </div>
            <div id="table_show">
                <?php $this->load->view('stock/show_table', $res2); ?>
            </div>  
        </div>
    </div>
</div>

<style>
    .nav-pills .nav-link {
        color: #475569;
        transition: all 0.3s ease;
    }
    .nav-pills .nav-link.active {
        background-color: <?php echo $this->Company->table_bg_color(); ?> !important;
        color: <?php echo $this->Company->table_ft_color(); ?> !important;
    }
    .font-weight-bold {
        font-weight: 600 !important;
    }
</style>

<script>
    function changeDept(deptName) {
        $('#dept').val(deptName);
        
        // Update Title dynamically
        if(deptName === 'WIP') {
            $('#report_title').html('<i class="i-Folder-Archive mr-2"></i>Work In Progress (WIP) Stock List');
            $('#filter_oil_container').hide(); // WIP doesn't typically use Oil filtering
        } else {
            $('#report_title').html('<i class="i-Folder-Archive mr-2"></i>Finished Goods Stock List');
            $('#filter_oil_container').show();
        }

        // Trigger search automatically on tab change
        setTimeout(function() {
            $('#stock_search').click();
        }, 100);
    }
</script>

<?php $this->load->view('js/product_js'); ?>
