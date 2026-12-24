<style>
    .ml-wrap { color: var(--erp-text); }
    .ml-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .ml-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .ml-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .ml-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .ml-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .ml-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .ml-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .ml-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .ml-btn.primary:hover { background: #cf6506; }

    .ml-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 14px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .ml-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .ml-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12px;
    }
    .ml-quick-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--erp-border);
    }
    .ml-qchip {
        padding: 4px 11px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .ml-qchip:hover, .ml-qchip.active { background: var(--erp-accent-soft); border-color: #e37209; color: var(--erp-accent-text); }

    /* KPIs */
    .ml-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 1100px) { .ml-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .ml-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #ef4444;
        border-radius: 9px; padding: 11px 14px; box-shadow: var(--erp-shadow);
    }
    .ml-kpi.green { border-left-color: #4ade80; }
    .ml-kpi.amber { border-left-color: #f59e0b; }
    .ml-kpi.cyan { border-left-color: #38bdf8; }
    .ml-kpi.purple { border-left-color: #c084fc; }
    .ml-kpi-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 700; }
    .ml-kpi-val { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .ml-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 3px; }

    /* Table */
    .ml-tbl-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        overflow: hidden; box-shadow: var(--erp-shadow);
    }
    .ml-tbl-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 11px 15px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);
    }
    .ml-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .ml-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 10px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .ml-tbl tbody tr.ml-main-row td { padding: 10px 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: top; }
    .ml-tbl tbody tr.ml-main-row:hover { background: var(--erp-row-hover); }
    .ml-tbl tfoot td {
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        font-weight: 800; padding: 10px 9px; border-top: 2px solid #e37209;
    }

    .ml-sub-row { display: none; background: var(--erp-surface-2); }
    .ml-sub-row.open { display: table-row; }
    .ml-sub-box { padding: 10px 14px 12px 32px; border-bottom: 1px solid var(--erp-border); }

    .ml-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap; }
    .ml-badge.open { background: var(--erp-red-soft); color: var(--erp-red); }
    .ml-badge.proc { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .ml-badge.done { background: var(--erp-green-soft); color: var(--erp-green); }
    .ml-badge.info { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
    .ml-badge.muted { background: var(--erp-surface-3); color: var(--erp-text-muted); }

    .ml-act {
        display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; border-radius: 5px;
        font-size: 11px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .ml-act.resolve { background: var(--erp-green-soft); border-color: rgba(34,197,94,0.45); color: var(--erp-green) !important; }
    .ml-act.edit { background: var(--erp-accent-soft); border-color: rgba(227,114,9,0.45); color: var(--erp-accent-text) !important; }
    .ml-act.hist { background: var(--erp-cyan-soft); border-color: rgba(2,132,199,0.45); color: var(--erp-cyan) !important; }

    /* Modal Backdrop */
    .ml-modal-bg {
        display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 9998;
        align-items: center; justify-content: center; padding: 16px;
    }
    .ml-modal-bg.open { display: flex; }
    .ml-modal-box {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong); border-radius: 10px;
        width: 100%; max-width: 540px; padding: 16px 18px; box-shadow: 0 20px 44px rgba(0,0,0,0.45);
    }
</style>

<div class="main-content ml-wrap">
    <div class="ml-head">
        <div>
            <h1 class="ml-title">
                <span>Machine Breakdown &amp; Maintenance Register</span>
                <span class="ml-pill">DOWNTIME, PARTS &amp; MTTR TRACKER</span>
            </h1>
            <div class="ml-sub">Live breakdown tracking synced with Machine Master, Production Plans &amp; Shift Logs</div>
        </div>
        <div class="ml-btns">
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_breakdown_sheet'; ?>" target="_blank" title="Open Printable Breakdown Complaint Sheet">&#128424; Breakdown Sheet</a>
            <a class="iso-link-btn" href="<?php echo base_url() . 'index.php/Iso/qms_tpm_sheet'; ?>" target="_blank" title="Open Printable TPM Sheet">&#128424; TPM Sheet</a>
            <a class="ml-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Machine/list'; ?>"><i class="i-Gear"></i> Machine List</a>
            <a class="ml-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Production/plan'; ?>"><i class="i-Calendar-4"></i> Production Plan</a>
            <button type="button" class="ml-btn" onclick="exportMaintXls();"><i class="i-File-Excel"></i> Export Excel</button>
            <a class="ml-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Maintenance/add_breakdown'; ?>"><i class="i-Add"></i> + Report Breakdown</a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="ml-card">
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">From Date</label>
                <input type="text" class="form-control" id="ml_date1" value="<?php echo date('01-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">To Date</label>
                <input type="text" class="form-control" id="ml_date2" value="<?php echo date('d-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">Machine</label>
                <select class="form-control" id="ml_mc_no" onchange="runMaintSearch();">
                    <option value="">All Machines</option>
                    <?php if (!empty($machines)) { foreach ($machines as $m) { ?>
                        <option value="<?php echo intval($m['mc_id']); ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">Status</label>
                <select class="form-control" id="ml_status" onchange="runMaintSearch();">
                    <option value="All">All Statuses</option>
                    <option value="OPEN_ALL">Open / Unresolved Only</option>
                    <option value="Pending">Pending</option>
                    <option value="Under Process">Under Process</option>
                    <option value="Waiting for Spare">Waiting for Spare</option>
                    <option value="Completed">Completed</option>
                    <option value="Canceled">Canceled</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">Category</label>
                <select class="form-control" id="ml_type1" onchange="runMaintSearch();">
                    <option value="">All Categories</option>
                    <option value="MBD">Mechanical (MBD)</option>
                    <option value="EBD">Electrical (EBD)</option>
                    <option value="Both">Mech + Elec</option>
                    <option value="Utility">Utility / Pneumatic</option>
                    <option value="Instrumentation">VFD / Sensor / PLC</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ml-lbl">Search Issue / Part</label>
                <input type="text" class="form-control" id="ml_q" placeholder="Bearing, motor, die..." onkeydown="if(event.key==='Enter') runMaintSearch();">
            </div>
        </div>

        <div class="ml-quick-bar">
            <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                <span style="font-size:11px; color:var(--erp-text-muted); font-weight:700;">Quick View:</span>
                <button type="button" class="ml-qchip" onclick="setMlPreset('open', this);">Open / Down Now</button>
                <button type="button" class="ml-qchip active" onclick="setMlPreset('month', this);">This Month</button>
                <button type="button" class="ml-qchip" onclick="setMlPreset('30d', this);">Last 30 Days</button>
                <button type="button" class="ml-qchip" onclick="setMlPreset('all', this);">All Records</button>
            </div>
            <div class="d-flex align-items-center" style="gap:8px;">
                <span id="ml_loading" style="display:none; font-size:11.5px; color:var(--erp-accent-text); font-weight:700;">Loading...</span>
                <button type="button" class="ml-btn" style="padding:5px 11px;" onclick="resetMlFilters();">Reset</button>
                <button type="button" class="ml-btn primary" style="padding:5px 14px;" onclick="runMaintSearch();">Search</button>
            </div>
        </div>
    </div>

    <div id="table_show">
        <?php $this->load->view('maintenance/show_table', array('res2' => $res2, 'parts_map' => $parts_map)); ?>
    </div>
</div>

<!-- 1-Click Quick Resolve Modal -->
<div class="ml-modal-bg" id="ml_resolve_modal">
    <div class="ml-modal-box">
        <div class="d-flex justify-content-between align-items-center pb-2 mb-3" style="border-bottom:1px solid var(--erp-border);">
            <strong style="color:var(--erp-green); font-size:14px;">Resolve Breakdown &amp; Mark Machine Working</strong>
            <button type="button" class="ml-btn" style="padding:2px 8px;" onclick="$('#ml_resolve_modal').removeClass('open');">&times;</button>
        </div>
        <input type="hidden" id="qr_id" value="0">
        <div id="qr_mc_info" style="font-size:12px; color:var(--erp-accent-text); font-weight:700; margin-bottom:10px;"></div>
        <div class="form-row">
            <div class="col-md-6 mb-2">
                <label class="ml-lbl">Completed Date *</label>
                <input type="text" class="form-control" id="qr_date" value="<?php echo date('d-m-Y'); ?>">
            </div>
            <div class="col-md-6 mb-2">
                <label class="ml-lbl">Completed Time *</label>
                <input type="time" class="form-control" id="qr_time" value="<?php echo date('H:i'); ?>">
            </div>
            <div class="col-md-12 mb-2">
                <label class="ml-lbl">Root Cause</label>
                <input type="text" class="form-control" id="qr_rc" placeholder="Root cause identified">
            </div>
            <div class="col-md-12 mb-2">
                <label class="ml-lbl">Action Taken *</label>
                <input type="text" class="form-control" id="qr_action" placeholder="Work done to resolve breakdown">
            </div>
            <div class="col-md-12 mb-2">
                <label class="ml-lbl">Post-Repair Trial / QC Remarks</label>
                <input type="text" class="form-control" id="qr_qc" placeholder="Trial run &amp; first sample check OK">
            </div>
        </div>
        <div class="d-flex justify-content-end mt-2" style="gap:8px;">
            <button type="button" class="ml-btn" onclick="$('#ml_resolve_modal').removeClass('open');">Cancel</button>
            <button type="button" class="ml-btn primary" id="qr_save_btn" onclick="submitQuickResolve();">Mark Completed &amp; Restore Machine</button>
        </div>
    </div>
</div>

<script>
    function mlFmt(d) {
        return String(d.getDate()).padStart(2,'0') + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + d.getFullYear();
    }

    function setMlPreset(mode, btn) {
        $('.ml-qchip').removeClass('active');
        if (btn) $(btn).addClass('active');
        var now = new Date();
        if (mode === 'open') {
            $('#ml_date1, #ml_date2').val('');
            $('#ml_status').val('OPEN_ALL');
        } else if (mode === 'month') {
            $('#ml_date1').val(mlFmt(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#ml_date2').val(mlFmt(now));
            $('#ml_status').val('All');
        } else if (mode === '30d') {
            $('#ml_date1').val(mlFmt(new Date(now.getTime() - 29 * 86400000)));
            $('#ml_date2').val(mlFmt(now));
            $('#ml_status').val('All');
        } else {
            $('#ml_date1, #ml_date2').val('');
            $('#ml_status').val('All');
        }
        runMaintSearch();
    }

    function resetMlFilters() {
        var now = new Date();
        $('#ml_date1').val(mlFmt(new Date(now.getFullYear(), now.getMonth(), 1)));
        $('#ml_date2').val(mlFmt(now));
        $('#ml_mc_no, #ml_type1, #ml_q').val('');
        $('#ml_status').val('All');
        $('.ml-qchip').removeClass('active').eq(1).addClass('active');
        runMaintSearch();
    }

    function runMaintSearch() {
        $('#ml_loading').show();
        jQuery.post("<?php echo base_url() . 'index.php/Maintenance/list_breakdown'; ?>", {
            search1: 1,
            search_date1: $('#ml_date1').val(),
            search_date2: $('#ml_date2').val(),
            mc_no: $('#ml_mc_no').val(),
            status: $('#ml_status').val(),
            type1: $('#ml_type1').val(),
            q: $('#ml_q').val()
        }, function(html) {
            $('#ml_loading').hide();
            $('#table_show').html(html);
        });
    }

    function openQuickResolve(id, mcName, prob) {
        $('#qr_id').val(id);
        $('#qr_mc_info').text('Breakdown #' + id + ' — ' + mcName + ': ' + prob);
        var now = new Date();
        $('#qr_date').val(mlFmt(now));
        $('#qr_time').val(String(now.getHours()).padStart(2,'0') + ':' + String(now.getMinutes()).padStart(2,'0'));
        $('#qr_rc, #qr_action, #qr_qc').val('');
        $('#ml_resolve_modal').addClass('open');
    }

    function submitQuickResolve() {
        var act = $.trim($('#qr_action').val() || '');
        if (!act) { alert('Enter Action Taken to close this breakdown.'); $('#qr_action').focus(); return; }
        $('#qr_save_btn').prop('disabled', true).text('Updating...');
        jQuery.post("<?php echo base_url() . 'index.php/Maintenance/quick_resolve'; ?>", {
            id: $('#qr_id').val(),
            comp_date: $('#qr_date').val(),
            comp_time: $('#qr_time').val(),
            root_cause: $('#qr_rc').val(),
            action_taken: act,
            qc_remarks: $('#qr_qc').val()
        }, function(res) {
            $('#qr_save_btn').prop('disabled', false).text('Mark Completed & Restore Machine');
            if (res && res.status === 'success') {
                $('#ml_resolve_modal').removeClass('open');
                if (typeof fun_message === 'function') fun_message('success', 'Resolved', 'Machine restored to Working!', 'toast-bottom-right');
                runMaintSearch();
            } else {
                alert((res && res.message) ? res.message : 'Unable to resolve');
            }
        }, 'json');
    }

    function toggleMlDetails(id, btn) {
        var $s = $('#ml_sub_' + id);
        var open = $s.hasClass('open');
        $s.toggleClass('open', !open);
        if (btn) $(btn).find('.ml-ch').html(open ? '&#9662;' : '&#9652;');
    }

    function exportMaintXls() {
        var $t = $('#printed_table');
        if (!$t.length) return;
        var blob = new Blob(['\ufeff<table border="1">' + $t.html() + '</table>'], { type: 'application/vnd.ms-excel' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'Breakdown_Register_' + new Date().toISOString().slice(0,10) + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#ml_date1, #ml_date2, #qr_date').datepicker({ dateFormat: 'dd-mm-yy' });
        }
    });
</script>
