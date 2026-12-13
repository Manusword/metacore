<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="breadcrumb">
        <h1>Store Issue Consumption & Stock Analysis</h1>
        <ul>
            <li><a href="<?php echo base_url().'index.php/Welcome/home?Store/issue_list';?>">Store Issue List</a></li>
            <li>Consumption Analysis</li>
        </ul>
    </div>
    
    <div class="separator-breadcrumb border-top"></div>
<style>
    /* ==========================
   Dark Theme Nav Tabs
========================== */

#reportTabs {
    border-bottom: 1px solid var(--erp-border);
}

#reportTabs .nav-link {
    background: var(--erp-surface-2);
    color: var(--erp-text-label) !important;
    border: 1px solid var(--erp-border);
    border-bottom: none;
    font-weight: 600;
    transition: all .25s ease;
}

#reportTabs .nav-link:hover {
    background: var(--erp-row-hover);
    color: var(--erp-text-strong) !important;
}

#reportTabs .nav-link.active {
    background: #e37209 !important;
    color: #ffffff !important;
    border-color: #e37209 !important;
}

#reportTabs .nav-item + .nav-item .nav-link {
    border-left: 1px solid var(--erp-border-strong);
}
</style>
    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body">
            <h5 class="card-title text-primary"><i class="i-Filter-2 mr-2"></i>Filter Date Range</h5>
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6">
                    <label class="font-weight-bold text-muted">From Date</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="search_date1" name="search_date1" value="<?php echo $search_date1; ?>" placeholder="dd-mm-yyyy" required>
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="i-Calendar-4"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <label class="font-weight-bold text-muted">To Date</label>
                    <div class="input-group">
                        <input type="text" class="form-control" id="search_date2" name="search_date2" value="<?php echo $search_date2; ?>" placeholder="dd-mm-yyyy" required>
                        <div class="input-group-append">
                            <span class="input-group-text"><i class="i-Calendar-4"></i></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-2 col-sm-6">
                    <button type="button" id="btn_search_consumption" class="btn btn-primary btn-block" style="background-color: <?php echo $this->Company->table_bg_color(); ?>; border-color: <?php echo $this->Company->table_bg_color(); ?>; color: <?php echo $this->Company->table_ft_color(); ?>;">
                        <i class="i-Magnifi-Glass1 mr-2"></i>Search
                    </button>
                </div>
                <div class="col-md-2 col-sm-6">
                    <button type="button" onclick="fun_export_xls()" class="btn btn-outline-success btn-block">
                        <i class="i-File-Excel mr-2"></i>Export Excel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Consumption Report Card -->
    <div class="card mb-4">
        <div class="card-body">
            <!-- Custom Navigation Tabs -->
            <ul class="nav nav-tabs nav-justified" id="reportTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active font-weight-bold text-uppercase" id="rm-tab" data-toggle="tab" href="#rm-content" role="tab" aria-controls="rm-content" aria-selected="true">
                        <i class="i-Data-Center mr-2"></i>Raw Material (RM)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold text-uppercase" id="consumable-tab" data-toggle="tab" href="#consumable-content" role="tab" aria-controls="consumable-content" aria-selected="false">
                        <i class="i-Gear mr-2"></i>Consumables
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link font-weight-bold text-uppercase" id="other-tab" data-toggle="tab" href="#other-content" role="tab" aria-controls="other-content" aria-selected="false">
                        <i class="i-Box-Full mr-2"></i>Others
                    </a>
                </li>
            </ul>

            <!-- Tabs Content -->
            <div class="tab-content pt-4" id="reportTabsContent">
                <?php
                $tab_keys = ['RM', 'Consumable', 'Other'];
                foreach ($tab_keys as $key) {
                    $active_class = ($key === 'RM') ? 'show active' : '';
                    $products_list = $tabs[$key];
                    ?>
                    <div class="tab-pane fade <?php echo $active_class; ?>" id="<?php echo strtolower($key); ?>-content" role="tabpanel" aria-labelledby="<?php echo strtolower($key); ?>-tab">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover table-striped table-sm text-center" id="printed_table_<?php echo strtolower($key); ?>" style="font-size: 11px;">
                                <thead style="background-color: <?php echo $this->Company->table_bg_color(); ?>; color: <?php echo $this->Company->table_ft_color(); ?>;">
                                    <tr>
                                        <th rowspan="2" class="align-middle">#</th>
                                        <th rowspan="2" class="align-middle text-left" style="min-width: 150px;">Item / Product Name</th>
                                        <th rowspan="2" class="align-middle">3-Mon Avg</th>
                                        <th rowspan="2" class="align-middle">Prev Month</th>
                                        <th colspan="<?php echo count($dates_list); ?>" class="text-center py-1">Daily Issue Break-up</th>
                                        <th rowspan="2" class="align-middle">Total Issued</th>
                                        <th rowspan="2" class="align-middle">Trend</th>
                                        <th rowspan="2" class="align-middle bg-warning text-white">Current Stock</th>
                                        <th rowspan="2" class="align-middle">Min Level</th>
                                        <th rowspan="2" class="align-middle">Reorder Lvl</th>
                                        <th rowspan="2" class="align-middle">Max Level</th>
                                        <th rowspan="2" class="align-middle">Est. Days Left</th>
                                        <th rowspan="2" class="align-middle">Action</th>
                                    </tr>
                                    <tr>
                                        <?php 
                                        foreach ($dates_list as $date_str) {
                                            $day = date('d', strtotime($date_str));
                                            echo "<th class='py-1' style='font-size: 9px; min-width: 25px;' title='".date('d-m-Y', strtotime($date_str))."'>$day</th>";
                                        }
                                        ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    if (!empty($products_list)) {
                                        $counter = 1;
                                        foreach ($products_list as $p) {
                                            ?>
                                            <tr>
                                                <td class="align-middle"><?php echo $counter++; ?></td>
                                                <td class="align-middle text-left font-weight-bold text-dark"><?php echo $p['name']; ?></td>
                                                <td class="align-middle text-muted"><?php echo number_format($p['three_month_avg'], 2); ?></td>
                                                <td class="align-middle text-muted"><?php echo number_format($p['last_month_qty'], 2); ?></td>
                                                
                                                <!-- Daily Issues -->
                                                <?php
                                                foreach ($dates_list as $date_str) {
                                                    $issue_qty = isset($p['daily_issues'][$date_str]) ? $p['daily_issues'][$date_str] : 0;
                                                    if ($issue_qty > 0) {
                                                        echo "<td class='align-middle font-weight-bold text-primary' style='background-color: #e0f2fe;'>".number_format($issue_qty, 0)."</td>";
                                                    } else {
                                                        echo "<td class='align-middle text-muted' style='opacity: 0.4;'>-</td>";
                                                    }
                                                }
                                                ?>

                                                <td class="align-middle font-weight-bold text-dark" ><?php echo number_format($p['current_total'], 2); ?></td>
                                                <td class="align-middle <?php echo $p['comparison_class']; ?>"><?php echo $p['comparison_text']; ?></td>
                                                <td class="align-middle font-weight-bold text-primary" style=" font-size: 12px;"><?php echo number_format($p['current_stock'], 2); ?></td>
                                                <td class="align-middle text-muted"><?php echo number_format(floatval($p['economic']), 2); ?></td>
                                                <td class="align-middle font-weight-bold"><?php echo number_format($p['reorder'], 2); ?></td>
                                                <td class="align-middle text-muted"><?php echo number_format(floatval($p['max_level']), 2); ?></td>
                                                
                                                <!-- Days Left -->
                                                <td class="align-middle">
                                                    <?php 
                                                    if ($p['days_left'] === 'N/A') {
                                                        echo "<span class='text-muted'>-</span>";
                                                    } else {
                                                        $days = floatval($p['days_left']);
                                                        if ($days <= 7) {
                                                            echo "<span class='badge badge-danger font-weight-bold px-2 py-1' title='Very Low Stock!'>$days Days</span>";
                                                        } elseif ($days <= 20) {
                                                            echo "<span class='badge badge-warning font-weight-bold px-2 py-1' title='Low Stock'>$days Days</span>";
                                                        } else {
                                                            echo "<span class='badge badge-success font-weight-bold px-2 py-1'>$days Days</span>";
                                                        }
                                                    }
                                                    ?>
                                                </td>

                                                <!-- Reorder Action Badge -->
                                                <td class="align-middle">
                                                    <span class="badge <?php echo $p['badge_class']; ?> px-2 py-1" style="<?php echo $p['badge_style']; ?>">
                                                        <?php if ($p['reorder_status'] === 'critical') { ?>
                                                            <i class="i-Warning mr-1"></i>
                                                        <?php } elseif ($p['reorder_status'] === 'low_stock' || $p['reorder_status'] === 'low_days') { ?>
                                                            <i class="i-Warning mr-1"></i>
                                                        <?php } else { ?>
                                                            <i class="i-Yes mr-1"></i>
                                                        <?php } ?>
                                                        <?php echo $p['badge_text']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php
                                        }
                                    } else {
                                        ?>
                                        <tr>
                                            <td colspan="<?php echo 13 + count($dates_list); ?>" class="text-center text-muted font-italic py-4">No active products found in this category.</td>
                                        </tr>
                                        <?php
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<style>
    .nav-tabs .nav-link {
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        color: #64748b;
        margin-right: 2px;
        border-radius: 4px 4px 0 0;
    }
    .nav-tabs .nav-link.active {
        border-bottom-color: transparent;
        background-color: #ffffff;
        color: #1e293b !important;
        border-top: 3px solid <?php echo $this->Company->table_bg_color(); ?>;
    }
    .table-hover tbody tr:hover {
        background-color: #f1f5f9 !important;
    }
    .font-weight-bold {
        font-weight: 600 !important;
    }
    @keyframes pulse {
        0% {
            opacity: 1;
        }
        50% {
            opacity: 0.6;
        }
        100% {
            opacity: 1;
        }
    }
</style>

<!-- Load scripts -->
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

<script>
$(document).ready(function() {
    // Initialize datepickers
    if (typeof $.fn.datepicker !== 'undefined') {
        $("#search_date1").datepicker({
            dateFormat: 'dd-mm-yy',
            changeMonth: true,
            changeYear: true
        });
        $("#search_date2").datepicker({
            dateFormat: 'dd-mm-yy',
            changeMonth: true,
            changeYear: true
        });
    }

    // Search button trigger
    $("#btn_search_consumption").click(function() {
        var search_date1 = $("#search_date1").val();
        var search_date2 = $("#search_date2").val();

        if (search_date1 === "" || search_date2 === "") {
            toastr.warning("Please fill both dates", "Validation Error");
            return;
        }

        var url = "Store/issue_consumption_report?search_date1=" + encodeURIComponent(search_date1) + "&search_date2=" + encodeURIComponent(search_date2);
        showPage(url);
    });
});

// Excel export script for the active tab table
function fun_export_xls() {
    // Find the active tab pane
    var activeTabPane = document.querySelector(".tab-pane.active");
    if (!activeTabPane) {
        alert("Active tab not found");
        return;
    }
    
    var table = activeTabPane.querySelector("table");
    if (!table) {
        alert("Table not found");
        return;
    }

    // Clone table to clean it up before export
    var clone = table.cloneNode(true);

    // Remove action columns or status columns if desired (e.g. Action column)
    // The Action column is the last column
    clone.querySelectorAll("tr").forEach(row => {
        if (row.lastElementChild) {
            row.lastElementChild.remove();
        }
    });

    // Clean text and elements
    clone.querySelectorAll("span, i").forEach(el => {
        el.replaceWith(el.innerText || el.textContent);
    });

    // Create Excel Workbook
    var wb = XLSX.utils.book_new();
    var ws = XLSX.utils.table_to_sheet(clone, { raw: true });

    // Auto Column Width Calculation
    var colWidths = [];
    clone.querySelectorAll("tr").forEach(row => {
        [...row.children].forEach((cell, i) => {
            var len = cell.innerText.trim().length;
            colWidths[i] = Math.max(colWidths[i] || 10, len + 2);
        });
    });
    ws["!cols"] = colWidths.map(w => ({ wch: w }));

    var activeTabId = activeTabPane.id.replace("-content", "").toUpperCase();
    var filename = "Consumption_Analysis_Report_" + activeTabId + "_" + new Date().toISOString().slice(0,10) + ".xlsx";

    XLSX.utils.book_append_sheet(wb, ws, "Consumption Report");
    XLSX.writeFile(wb, filename);
}
</script>
