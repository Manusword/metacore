<?php
$fdate_dmy = isset($fdate) && !empty($fdate) ? $this->Base->change_date_dmy($fdate) : date('01-m-Y');
$tdate_dmy = isset($tdate) && !empty($tdate) ? $this->Base->change_date_dmy($tdate) : date('d-m-Y');
?>

<style>
    .prp-wrap { color: var(--erp-text); }
    .prp-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .prp-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); }
    .prp-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .prp-actions { display: flex; flex-wrap: wrap; gap: 8px; }
    .prp-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
        border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
        text-decoration: none !important; transition: all 0.15s ease;
    }
    .prp-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .prp-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .prp-btn.excel { background: #14532d; border-color: #166534; color: #dcfce7 !important; }

    .prp-filter-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 15px 18px; margin-bottom: 16px; box-shadow: 0 4px 14px rgba(0,0,0,0.22);
    }
    .prp-filter-top {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 8px; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--erp-border);
    }
    .prp-filter-title { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.6px; color: var(--erp-accent-text); }
    .prp-preset-btn {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label);
        padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; cursor: pointer;
    }
    .prp-preset-btn:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .prp-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .prp-filter-card .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important;
        height: 34px; font-size: 12px; padding: 4px 9px;
    }
    .prp-btn-search {
        background: #e37209; border: 1px solid #e37209; color: #ffffff !important;
        padding: 6px 18px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; height: 34px;
    }
    .prp-btn-reset {
        background: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong); color: var(--erp-text) !important;
        padding: 6px 14px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; height: 34px;
    }
</style>

<div class="main-content prp-wrap">
    <div class="prp-head">
        <div>
            <h1 class="prp-title">Rope &amp; Strand Production Report</h1>
            <div class="prp-sub">Shift-wise output, machine &amp; operator efficiency, scrap, downtime, and FG / WIP stock movement</div>
        </div>
        <div class="prp-actions">
            <a class="prp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>"><i class="i-Wrench"></i> Breakdowns</a>
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_daily_prod_report'; ?>" target="_blank" rel="noopener">🖨 Daily Prod Report (DPR)</a>
            <button type="button" class="prp-btn excel" onclick="fun_export_xls();"><i class="i-File-Excel"></i> Export Excel</button>
            <a class="prp-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Plan Board</a>
            <a class="prp-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Production/rope_pro_add'; ?>"><i class="i-Add"></i> + New Production Entry</a>
        </div>
    </div>

    <?php
    $prp_down_alerts = array();
    if (!empty($machines_list) && !empty($bd_map)) {
        foreach ($machines_list as $ml_it) {
            $ml_id = intval($ml_it['mc_id']);
            if (!empty($bd_map[$ml_id]) && $bd_map[$ml_id]['open_count'] > 0) {
                $prp_down_alerts[] = array('machine' => $ml_it, 'bd' => $bd_map[$ml_id]);
            }
        }
    }
    if (!empty($prp_down_alerts)) { ?>
    <div style="background:var(--erp-red-soft); border:1px solid rgba(239,68,68,0.45); border-left:4px solid #ef4444; border-radius:9px; padding:9px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
            <strong style="color:var(--erp-red); font-size:12px;">LIVE MACHINE BREAKDOWN STATUS (<?php echo count($prp_down_alerts); ?> Machine<?php echo count($prp_down_alerts) > 1 ? 's' : ''; ?> Down / Fault)</strong>
            <a href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/list_breakdown'; ?>" style="font-size:11px; font-weight:700; color:var(--erp-accent-text);">View Breakdown Register &rarr;</a>
        </div>
        <div class="d-flex flex-wrap mt-2" style="gap:8px;">
            <?php foreach ($prp_down_alerts as $al) {
                $lo = $al['bd']['latest_open'];
                $oh = floor(intval($lo['ongoing_min']) / 60);
                $om = intval($lo['ongoing_min']) % 60;
                $is_stop = !empty($al['bd']['has_full_stop']);
            ?>
                <span style="background:var(--erp-surface); border:1px solid rgba(239,68,68,0.4); border-radius:6px; padding:4px 9px; font-size:11px;">
                    <b style="color:<?php echo $is_stop ? 'var(--erp-red)' : 'var(--erp-amber)'; ?>;"><?php echo $is_stop ? 'BREAKDOWN' : 'ISSUE'; ?>:</b>
                    <b><?php echo htmlspecialchars($al['machine']['name']); ?></b> &mdash; <?php echo htmlspecialchars($lo['problem']); ?> (<?php echo $oh . 'h ' . $om . 'm'; ?>)
                </span>
            <?php } ?>
        </div>
    </div>
    <?php } ?>

    <div class="prp-filter-card">
        <div class="prp-filter-top">
            <span class="prp-filter-title">Filter Rope Production Logs</span>
            <div style="display:flex; flex-wrap:wrap; gap:6px;">
                <button type="button" class="prp-preset-btn" onclick="setPrpDatePreset('today')">Today</button>
                <button type="button" class="prp-preset-btn" onclick="setPrpDatePreset('month')">This Month</button>
                <button type="button" class="prp-preset-btn" onclick="setPrpDatePreset('30d')">Last 30 Days</button>
                <button type="button" class="prp-preset-btn" onclick="setPrpDatePreset('all')">All Dates</button>
            </div>
        </div>

        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="prp-lbl">From Date</label>
                <input type="text" class="form-control prp-enter" id="prp_date1" autocomplete="off" value="<?php echo htmlspecialchars($fdate_dmy); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="prp-lbl">To Date</label>
                <input type="text" class="form-control prp-enter" id="prp_date2" autocomplete="off" value="<?php echo htmlspecialchars($tdate_dmy); ?>">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="prp-lbl">Machine</label>
                <select class="form-control" id="prp_mc_id">
                    <option value="">All Machines</option>
                    <?php if (!empty($machines_list)) { foreach ($machines_list as $m) { ?>
                        <option value="<?php echo $m['mc_id']; ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="prp-lbl">Shift</label>
                <select class="form-control" id="prp_shift">
                    <option value="">All</option>
                    <option value="A">Shift A</option>
                    <option value="B">Shift B</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="prp-lbl">Operation</label>
                <select class="form-control" id="prp_operation">
                    <option value="">All Operations</option>
                    <option value="Finish">Finish</option>
                    <option value="Outer Core">Outer Core</option>
                    <option value="Center Core">Center Core</option>
                    <option value="Rewinding">Rewinding</option>
                    <option value="Spooling">Spooling</option>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-2">
                <label class="prp-lbl">Search (Plan / Client / Spec)</label>
                <input type="text" class="form-control prp-enter" id="prp_search_text" placeholder="Plan code, 1x19, 7x7, SS, client...">
            </div>
        </div>

        <div class="form-row mt-1 align-items-end">
            <div class="col-md-3 col-sm-6 mb-1">
                <label class="prp-lbl">Operator</label>
                <select class="form-control" id="prp_operator">
                    <option value="">All Operators</option>
                    <?php if (!empty($employees)) { foreach ($employees as $e) { ?>
                        <option value="<?php echo htmlspecialchars($e['emp_code']); ?>"><?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-3 col-sm-6 mb-1">
                <label class="prp-lbl">Helper</label>
                <select class="form-control" id="prp_helper">
                    <option value="">All Helpers</option>
                    <?php if (!empty($employees)) { foreach ($employees as $e) { ?>
                        <option value="<?php echo htmlspecialchars($e['emp_code']); ?>"><?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-1">
                <label class="prp-lbl">Stock Destination</label>
                <select class="form-control" id="prp_stock_target">
                    <option value="">All (FG + WIP)</option>
                    <option value="FG">FG (Finished Goods)</option>
                    <option value="WIP">WIP (On Floor)</option>
                </select>
            </div>
            <div class="col-md-4 col-sm-12 mb-1 d-flex justify-content-end" style="gap:8px;">
                <button type="button" class="prp-btn-reset" onclick="resetPrpFilters();">Reset</button>
                <button type="button" class="prp-btn-search" id="prp_search_btn" onclick="searchRopeProductionList();">Search Report</button>
            </div>
        </div>
    </div>

    <div id="table_show">
        <?php $this->load->view('production/show_table'); ?>
    </div>
</div>

<script type="text/javascript">
    function prpFmtDmy(d) {
        return ('0' + d.getDate()).slice(-2) + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + d.getFullYear();
    }

    function setPrpDatePreset(mode) {
        var now = new Date();
        if (mode === 'today') {
            $('#prp_date1').val(prpFmtDmy(now));
            $('#prp_date2').val(prpFmtDmy(now));
        } else if (mode === 'month') {
            $('#prp_date1').val(prpFmtDmy(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#prp_date2').val(prpFmtDmy(now));
        } else if (mode === '30d') {
            $('#prp_date1').val(prpFmtDmy(new Date(now.getTime() - 30 * 86400000)));
            $('#prp_date2').val(prpFmtDmy(now));
        } else {
            $('#prp_date1, #prp_date2').val('');
        }
        searchRopeProductionList();
    }

    function resetPrpFilters() {
        var now = new Date();
        $('#prp_date1').val(prpFmtDmy(new Date(now.getFullYear(), now.getMonth(), 1)));
        $('#prp_date2').val(prpFmtDmy(now));
        $('#prp_mc_id, #prp_shift, #prp_operation, #prp_operator, #prp_helper, #prp_stock_target, #prp_search_text').val('');
        searchRopeProductionList();
    }

    function searchRopeProductionList() {
        $('.loader').show();
        jQuery.post("<?php echo base_url() . 'index.php/Production/list'; ?>",
        {
            search1: 1,
            search_date1: $('#prp_date1').val(),
            search_date2: $('#prp_date2').val(),
            mc_id: $('#prp_mc_id').val(),
            shift: $('#prp_shift').val(),
            operation: $('#prp_operation').val(),
            operator_id: $('#prp_operator').val(),
            helper_id: $('#prp_helper').val(),
            stock_target: $('#prp_stock_target').val(),
            search_text: $('#prp_search_text').val()
        },
        function(data) {
            $('#table_show').html(data);
            $('.loader').hide();
        });
    }

    function deleteRopeProdEntry(entryId) {
        if (!confirm('Delete this production entry? Its WIP/FG Stock & Plan progress will be automatically reversed.')) return;
        jQuery.post("<?php echo base_url() . 'index.php/Production/rope_delete'; ?>",
        { entry_id: entryId },
        function(resp) {
            if ($.trim(resp) === 'Success') {
                fun_message('success', 'Deleted', 'Entry deleted and Stock/Plan reversed.', 'toast-bottom-right');
                searchRopeProductionList();
            } else {
                fun_message('error', 'Error', resp, 'toast-bottom-right');
            }
        });
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#prp_date1, #prp_date2').datepicker({ format: 'dd-mm-yyyy', autoclose: true, todayHighlight: true });
        }
        $(document).off('keypress.prpEnter').on('keypress.prpEnter', '.prp-enter', function(e) {
            if (e.which === 13) { e.preventDefault(); searchRopeProductionList(); }
        });
    });
</script>
