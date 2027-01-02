<style>
    .sch-wrap { color: var(--erp-text); }
    .sch-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .sch-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .sch-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .sch-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .sch-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .sch-btn:hover { background: var(--erp-row-hover); border-color: #e37209; }
    .sch-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .sch-btn.primary:hover { background: #cf6506; }

    .sch-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 14px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .sch-card label { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 3px; }
    .sch-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12px;
    }
</style>

<div class="main-content sch-wrap">
    <div class="sch-head">
        <div>
            <h1 class="sch-title">
                <span>Order Book &amp; Schedule</span>
            </h1>
            <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">
                Unplanned vs planned vs dispatched
            </div>
        </div>
        <div class="sch-btns">
            <a class="sch-btn primary" target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_schedule'; ?>"><i class="i-Add"></i> + New Customer Order</a>
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_order_wire_planning'; ?>" target="_blank" title="Open Printable Order-Wise Wire Planning Sheet">&#128424; Order Wire Plan</a>
            <a class="sch-btn" target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Production Plan Board</a>
            <a class="sch-btn" target="_blank" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>"><i class="i-Truck"></i> Dispatch Entry</a>
            <button type="button" onclick="exportActiveSchTable()" class="sch-btn"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="sch-card">
        <div class="form-row align-items-end">
            <div class="col-md-2 col-sm-6 mb-2">
                <label>Customer</label>
                <select class="form-control" id="sch_customer" onchange="runScheduleFilter();">
                    <option value="">All Customers</option>
                    <?php foreach ($customer as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>FG Rope / Strand</label>
                <select class="form-control" id="sch_product" onchange="runScheduleFilter();">
                    <option value="">All Products</option>
                    <?php if (!empty($fg_products)) { foreach ($fg_products as $fp) { ?>
                        <option value="<?php echo intval($fp['product_id']); ?>"><?php echo htmlspecialchars($fp['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label>Grade</label>
                <select class="form-control" id="sch_grade" onchange="runScheduleFilter();">
                    <option value="">All</option>
                    <?php foreach ($grade as $g) { ?>
                        <option value="<?php echo intval($g['id']); ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label>Priority</label>
                <select class="form-control" id="sch_priority" onchange="runScheduleFilter();">
                    <option value="">All</option>
                    <option value="Urgent">Urgent</option>
                    <option value="High">High</option>
                    <option value="Normal">Normal</option>
                    <option value="Low">Low</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>Order Status</label>
                <select class="form-control" id="sch_state" onchange="runScheduleFilter();">
                    <option value="">All Orders</option>
                    <option value="pending">Pending Only</option>
                    <option value="dispatched">Completed / Dispatched</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label>PO No.</label>
                <input type="text" class="form-control" id="sch_po_no" placeholder="Search PO..." oninput="debouncedSchFilter();">
            </div>
            <div class="col-md-2 col-sm-12 mb-2 d-flex" style="gap:6px;">
                <button type="button" onclick="runScheduleFilter();" class="sch-btn primary flex-fill justify-content-center" style="height:34px;">Search</button>
                <button type="button" onclick="resetScheduleFilter();" class="sch-btn justify-content-center" style="height:34px;">Reset</button>
            </div>
        </div>
    </div>

    <!-- Orders Table Container -->
    <div class="sch-card">
        <div id="table_show">
            <?php $this->load->view('dispatch/schedule/show_table', array('res2' => $res2, 'demand_data' => isset($demand_data) ? $demand_data : array(), 'fg_cost_map' => isset($fg_cost_map) ? $fg_cost_map : array(), 'lean_data' => isset($lean_data) ? $lean_data : array())); ?>
        </div>
    </div>
</div>

<!-- Product Design BOM Modal (Opens right on this page without navigating away) -->
<div class="modal fade" id="pdViewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="max-width:940px;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong);">
            <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:11px 16px;">
                <h5 class="modal-title" id="pdViewModalTitle" style="font-size:15px; font-weight:800; color:var(--erp-text-strong); margin:0;">🌳 Product Design (3-Stage Wire BOM)</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:var(--erp-text-strong); opacity:0.85;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="pdViewModalBody" style="max-height:78vh; overflow-y:auto; padding:14px 16px;">
                <div style="text-align:center; padding:28px; color:var(--erp-text-muted);">Loading Product Design...</div>
            </div>
        </div>
    </div>
</div>

<script>
    function openProductDesignModal(designId, titleLabel) {
        if (!designId) return;
        $('#pdViewModalTitle').text('Product Design — ' + (titleLabel || ('#' + designId)));
        $('#pdViewModalBody').html('<div style="text-align:center; padding:30px; color:var(--erp-text-muted); font-weight:600;">Loading 3-Stage Wire BOM...</div>');
        $('#pdViewModal').modal('show');
        $.get("<?php echo base_url() . 'index.php/Productdesign/modal_view/'; ?>" + designId, function(html) {
            $('#pdViewModalBody').html(html);
        }).fail(function() {
            $('#pdViewModalBody').html('<div style="padding:20px; color:#ef4444; text-align:center;">Failed to load Product Design.</div>');
        });
    }

    var schTimer = null;
    function debouncedSchFilter() { clearTimeout(schTimer); schTimer = setTimeout(runScheduleFilter, 260); }
    function resetScheduleFilter() {
        $('#sch_customer, #sch_product, #sch_grade, #sch_priority, #sch_state, #sch_po_no').val('');
        runScheduleFilter();
    }
    function runScheduleFilter() {
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/schedule_list'; ?>", {
            customer: $('#sch_customer').val(),
            product: $('#sch_product').val(),
            grade: $('#sch_grade').val(),
            priority: $('#sch_priority').val(),
            order_state: $('#sch_state').val(),
            po_no: $('#sch_po_no').val(),
            search1: '1'
        }, function(html) {
            $('#table_show').html(html);
        });
    }
    function exportActiveSchTable() {
        var tab = window.activeSchReportTab || 'prodgrade';
        var tblId = 'printed_table_' + tab;
        if (typeof fun_export_xls3 === 'function' && $('#' + tblId).length) {
            fun_export_xls3(tblId);
        } else if (typeof fun_export_xls === 'function') {
            fun_export_xls();
        }
    }
    function quickChangeOrderPriority(detailsId, newPrio) {
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/update_order_priority'; ?>", {
            details_id: detailsId,
            priority: newPrio
        }, function() {
            if (typeof fun_message === 'function') fun_message('success', 'Updated', 'Order priority set to ' + newPrio, 'toast-bottom-right');
            runScheduleFilter();
        });
    }
</script>
