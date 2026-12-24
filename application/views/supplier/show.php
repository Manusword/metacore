            

        <!-- ============ Body content start ============= -->
        <div class="main-content">
                <div class="breadcrumb">
                    <div class="col-md-2" >
                        <label >Type</label>
                        <select class="form-control" name="type" id="type" >
                            <option value="">All</option>
                            <option <?php if(isset($type)){if($type=='Manufacturer'){echo "selected";}}?> value="Manufacturer">Manufacturer</option>
                            <option <?php if(isset($type)){if($type=='Dealer'){echo "selected";}}?> value="Dealer">Dealer</option>
                        </select>
                    </div>

                
                    <div class="col-md-2">
                        <label >Name</label>
                        <input type="text" class="form-control"  id="name" name="name" value="<?php if(isset($name))echo $name;?>" >
                    </div> 
                    <div class="col-md-2">
                        <label >City</label>
                        <input type="text" class="form-control"  id="city" name="city" value="<?php if(isset($city))echo $city;?>" >
                    </div> 
                    <div class="col-md-1">
                        <input type="button" id="supplier_search" class="btn" style=" margin-top:25px; background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;"  name="search" value="Search" >
                    </div>
                </div>
                
                
                
                
                <div class="separator-breadcrumb border-top" ></div>
                <div class="row">
                   
                    
                    <div class="col-md-12">
                      <div class="card mb-4">
                            <div class="card-body">
                              <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;">
                                  <div class="card-title" style="margin:0;">Supplier List</div>
                                  <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                      <a href="<?php echo base_url('index.php/Iso/qms_approved_suppliers'); ?>" target="_blank" class="iso-link-btn" title="Open Printable Approved Supplier List">&#128424; Approved Suppliers</a>
                                      <a href="<?php echo base_url('index.php/Iso/qms_supplier_eval'); ?>" target="_blank" class="iso-link-btn" title="Open Printable Supplier Evaluation Form">&#128424; Supplier Eval</a>
                                      <button onClick="fun_export_xls()" class="btn btn-sm btn-outline-secondary">Export Excel</button>
                                  </div>
                              </div>
                              <div id="table_show"><?php $this->load->view('supplier/show_table',$res2);?></div>  
                            
                            </div>
                        </div>
                    </div>
                    
                </div><!-- end of main-content -->   




<?php $this->load->view('js/supplier');?>
