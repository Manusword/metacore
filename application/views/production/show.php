<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb mb-3">
        <h1 class="font-weight-bold" style="color: #f8fafc !important;"><i class="i-Edit-Map mr-2 text-primary"></i>Production Entries List</h1>
        <ul>
            <li style="color: #cbd5e1 !important;">Production</li>
            <li style="color: #cbd5e1 !important;">Logs</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>
    
    <style>
        #production_filter_form label {
            color: #cbd5e1 !important;
            font-weight: 600 !important;
            margin-bottom: 2px !important;
        }
        #production_filter_form .form-control {
            background-color: #222222 !important;
            color: #ffffff !important;
            border: 1px solid #555555 !important;
        }
        #production_filter_form .form-control:focus {
            background-color: #222222 !important;
            color: #ffffff !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25) !important;
        }
        /* Custom dropdown styles */
        #production_filter_form .dropdown-menu {
            min-width: 220px !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5), 0 4px 6px -2px rgba(0, 0, 0, 0.5) !important;
        }
        #production_filter_form .form-check-input {
            cursor: pointer;
        }
    </style>

    <!-- Redesigned Filter Card Panel -->
    <div class="card mb-4 shadow-sm" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
        <div class="card-body p-3">
            <h6 class="font-weight-bold mb-3 text-white" style="color: #ffffff !important;"><i class="i-Filter-2 mr-2 text-primary"></i>Filter Production Logs</h6>
            <form id="production_filter_form">
                <div class="row text-white text-11" style="color: #cbd5e1 !important;">
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">From Date</label>
                        <input type="text" class="form-control form-control-sm text-center" id="search_date1" name="search_date1" value="<?php if(isset($fdate)){echo $this->Base->change_date_dmy($fdate);}else{echo $this->Base->change_date_dmy(date('Y-m-d'));}?>" required>
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">To Date</label>
                        <input type="text" class="form-control form-control-sm text-center" id="search_date2" name="search_date2" value="<?php if(isset($tdate)){echo $this->Base->change_date_dmy($tdate);}else{echo $this->Base->change_date_dmy(date('Y-m-d'));}?>" required>
                    </div>

                    <!-- Machine Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Machine</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Machine" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Machine
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_mc_no">
                                    <label class="form-check-label text-white font-weight-bold" for="all_mc_no" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($machines_list as $m) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input mc_no-checkbox filter-item-checkbox" type="checkbox" value="<?php echo $m['mc_id']; ?>" id="mc_no_<?php echo $m['mc_id']; ?>">
                                            <label class="form-check-label text-white" for="mc_no_<?php echo $m['mc_id']; ?>" style="cursor: pointer;"><?php echo $m['name']; ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Operator Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Operator</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Operator" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Operator
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_operator">
                                    <label class="form-check-label text-white font-weight-bold" for="all_operator" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($operators as $op) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input operator-checkbox filter-item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($op['code']); ?>" id="op_<?php echo md5($op['code']); ?>">
                                            <label class="form-check-label text-white" for="op_<?php echo md5($op['code']); ?>" style="cursor: pointer;"><?php echo htmlspecialchars($op['name']); ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Helper Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Helper</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Helper" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Helper
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_helper">
                                    <label class="form-check-label text-white font-weight-bold" for="all_helper" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($helpers as $hl) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input helper-checkbox filter-item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($hl['code']); ?>" id="hl_<?php echo md5($hl['code']); ?>">
                                            <label class="form-check-label text-white" for="hl_<?php echo md5($hl['code']); ?>" style="cursor: pointer;"><?php echo htmlspecialchars($hl['name']); ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Customer Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Customer</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Customer" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Customer
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_customer_name">
                                    <label class="form-check-label text-white font-weight-bold" for="all_customer_name" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($customers as $c) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input customer_name-checkbox filter-item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($c['customer_name']); ?>" id="customer_<?php echo md5($c['customer_name']); ?>">
                                            <label class="form-check-label text-white" for="customer_<?php echo md5($c['customer_name']); ?>" style="cursor: pointer;"><?php echo htmlspecialchars($c['customer_name']); ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Dia Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Dia</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Dia" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Dia
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_dia">
                                    <label class="form-check-label text-white font-weight-bold" for="all_dia" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($dias as $d) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input dia-checkbox filter-item-checkbox" type="checkbox" value="<?php echo htmlspecialchars($d['dia']); ?>" id="dia_<?php echo md5($d['dia']); ?>">
                                            <label class="form-check-label text-white" for="dia_<?php echo md5($d['dia']); ?>" style="cursor: pointer;"><?php echo htmlspecialchars($d['dia']); ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Spool / Coil Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Spool / Coil</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Option" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Option
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_spool_coil">
                                    <label class="form-check-label text-white font-weight-bold" for="all_spool_coil" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input spool_coil-checkbox filter-item-checkbox" type="checkbox" value="Spool" id="sc_spool">
                                        <label class="form-check-label text-white" for="sc_spool" style="cursor: pointer;">Spool</label>
                                    </div>
                                    <div class="form-check mb-1">
                                        <input class="form-check-input spool_coil-checkbox filter-item-checkbox" type="checkbox" value="Coil" id="sc_coil">
                                        <label class="form-check-label text-white" for="sc_coil" style="cursor: pointer;">Coil</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Base Size (Inlet)</label>
                        <input type="text" class="form-control form-control-sm" id="goods2_" onKeyUp="fun_get_product(this.id,'goods2_','goods_','diff_id_one_search')" placeholder="Search Base Size">
                        <input type="hidden" class="goods" id="goods_">
                    </div>
                    
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Finish Size (Outlet)</label>
                        <input type="text" class="form-control form-control-sm" id="goods31_" onKeyUp="fun_get_product(this.id,'goods31_','goods32_','diff_id_one_search')" placeholder="Search Finish Size">
                        <input type="hidden" class="goods" id="goods32_">
                    </div>
                    
                    <!-- Grade Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Grade</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Grade" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Grade
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_grade">
                                    <label class="form-check-label text-white font-weight-bold" for="all_grade" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php foreach($grade as $u) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input grade-checkbox filter-item-checkbox" type="checkbox" value="<?php echo $u['id']; ?>" id="grade_<?php echo $u['id']; ?>">
                                            <label class="form-check-label text-white" for="grade_<?php echo $u['id']; ?>" style="cursor: pointer;"><?php echo $u['name']; ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Plan Status Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Plan Status</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Status" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Status
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_status">
                                    <label class="form-check-label text-white font-weight-bold" for="all_status" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <div class="form-check mb-1">
                                        <input class="form-check-input status-checkbox filter-item-checkbox" type="checkbox" value="Planned" id="st_planned">
                                        <label class="form-check-label text-white" for="st_planned" style="cursor: pointer;">Planned</label>
                                    </div>
                                    <div class="form-check mb-1">
                                        <input class="form-check-input status-checkbox filter-item-checkbox" type="checkbox" value="Running" id="st_running">
                                        <label class="form-check-label text-white" for="st_running" style="cursor: pointer;">Running</label>
                                    </div>
                                    <div class="form-check mb-1">
                                        <input class="form-check-input status-checkbox filter-item-checkbox" type="checkbox" value="Completed" id="st_completed">
                                        <label class="form-check-label text-white" for="st_completed" style="cursor: pointer;">Completed</label>
                                    </div>
                                    <div class="form-check mb-1">
                                        <input class="form-check-input status-checkbox filter-item-checkbox" type="checkbox" value="Cancelled" id="st_cancelled">
                                        <label class="form-check-label text-white" for="st_cancelled" style="cursor: pointer;">Cancelled</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Down Type Multi-Select -->
                    <div class="col-md-2 mb-3">
                        <label class="font-weight-bold mb-1">Down Type</label>
                        <div class="dropdown">
                            <button class="btn btn-secondary dropdown-toggle btn-sm btn-block text-left filter-dropdown-btn" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" data-default="Select Down" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important; font-size: 11px !important; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
                                Select Down
                            </button>
                            <div class="dropdown-menu p-3 dropdown-menu-keep-open" style="background-color: #222222 !important; border: 1px solid #555555 !important; max-height: 200px; overflow-y: auto; width: 100%;">
                                <div class="form-check mb-1">
                                    <input class="form-check-input select-all-checkbox" type="checkbox" id="all_down_type">
                                    <label class="form-check-label text-white font-weight-bold" for="all_down_type" style="cursor: pointer;">Select All</label>
                                </div>
                                <div class="dropdown-divider" style="border-top: 1px solid #555555 !important;"></div>
                                <div class="checkbox-list">
                                    <?php 
                                    $downs = ['MBD', 'EBD', 'Die', 'MBD, EBD, Die', 'Operator', 'No Material', 'Program Change', 'Bobbin Short', 'Other'];
                                    foreach ($downs as $dw) { ?>
                                        <div class="form-check mb-1">
                                            <input class="form-check-input down_type-checkbox filter-item-checkbox" type="checkbox" value="<?php echo $dw; ?>" id="dw_<?php echo md5($dw); ?>">
                                            <label class="form-check-label text-white" for="dw_<?php echo md5($dw); ?>" style="cursor: pointer;"><?php echo $dw; ?></label>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <button type="button" id="production_search" class="btn btn-primary btn-sm btn-block font-weight-bold py-2 shadow-sm" style="background-color: <?php echo $this->Company->table_bg_color(); ?> !important; color: <?php echo $this->Company->table_ft_color(); ?> !important; border: none;">
                            <i class="i-Magnifi-Glass1 mr-1"></i>Search Logs
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-lg" style="background-color: #333333 !important; border: 1px solid #444444 !important; border-radius: 8px !important;">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="card-title text-white font-weight-bold m-0"><i class="i-File-Clipboard-Text--Image mr-2 text-primary"></i>Production Logs</h5>
                        <button onClick="fun_export_xls()" class="btn btn-light btn-sm font-weight-bold shadow-sm px-3">
                            <i class="i-File-Excel mr-1 text-success"></i>Export to Excel
                        </button>
                    </div>
                    <div id="table_show">
                        <?php $this->load->view('production/show_table', array('res2' => $res2)); ?>
                    </div>  
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->   

<?php $this->load->view('js/production_js');?>

<script type="text/javascript">
    $(document).ready(function() {
        // Prevent dropdown closing when clicking inside the checklist
        $(document).on('click', '.dropdown-menu-keep-open', function (e) {
            e.stopPropagation();
        });

        // Select All functionality
        $(document).on('change', '.select-all-checkbox', function() {
            var checked = $(this).prop('checked');
            $(this).closest('.dropdown-menu').find('.filter-item-checkbox').prop('checked', checked);
            updateDropdownText($(this).closest('.dropdown'));
        });

        $(document).on('change', '.filter-item-checkbox', function() {
            var dropdown = $(this).closest('.dropdown');
            var allChecked = true;
            dropdown.find('.filter-item-checkbox').each(function() {
                if (!$(this).prop('checked')) {
                    allChecked = false;
                }
            });
            dropdown.find('.select-all-checkbox').prop('checked', allChecked);
            updateDropdownText(dropdown);
        });

        function updateDropdownText(dropdown) {
            var btn = dropdown.find('.filter-dropdown-btn');
            var defaultText = btn.attr('data-default') || "Select Options";
            var checked = [];
            dropdown.find('.filter-item-checkbox:checked').each(function() {
                checked.push($(this).closest('.form-check').find('label').text().trim());
            });
            if (checked.length === 0) {
                btn.text(defaultText);
            } else if (checked.length === dropdown.find('.filter-item-checkbox').length) {
                btn.text("All Selected");
            } else if (checked.length <= 2) {
                btn.text(checked.join(', '));
            } else {
                btn.text(checked.length + " Selected");
            }
        }
    });
</script>
