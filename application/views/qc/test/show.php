<?php
$sum = isset($summary) ? $summary : array('batch_count'=>0,'total_coils'=>0,'pass'=>0,'deviation'=>0,'fail'=>0,'int_fail'=>0,'ext_fail'=>0,'pass_pct'=>0,'total_wt'=>0);
$flt = isset($filters) ? $filters : array('from_date'=>date('Y-m-01'),'to_date'=>date('Y-m-d'));
?>
<style>
    .qcr-wrap { color: var(--erp-text); padding-bottom: 28px; }
    .qcr-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 13px;
        padding: 15px 20px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        border-left: 4px solid #e37209;
    }
    .qcr-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .qcr-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }

    .qcr-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
        font-size: 12px; font-weight: 700; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer;
    }
    .qcr-btn:hover { border-color: #e37209; color: var(--erp-accent-text); background: var(--erp-row-hover); }
    .qcr-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff; }
    .qcr-btn.primary:hover { background: #c96205; color: #ffffff; }

    .qcr-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 11px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .qcr-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .qcr-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .qcr-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 11px;
        padding: 12px 14px; box-shadow: var(--erp-shadow); border-left: 3px solid var(--erp-border-strong);
    }
    .qcr-kpi.green { border-left-color: #16a34a; }
    .qcr-kpi.amber { border-left-color: #d97706; }
    .qcr-kpi.red   { border-left-color: #dc2626; }
    .qcr-kpi.acc   { border-left-color: #e37209; }
    .qcr-kpi .kl { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .qcr-kpi .kv { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .qcr-kpi .ks { font-size: 10.5px; color: var(--erp-text-muted); }

    .qcr-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .qcr-wrap label { font-size: 11px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 3px; display: block; }
    .qcr-wrap .form-control {
        height: 34px; font-size: 12px; border-radius: 7px;
        background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
    }

    .qcr-tabs { display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; }
    .qcr-tab {
        padding: 6px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .qcr-tab.active { background: #e37209; border-color: #e37209; color: #ffffff; }

    .qcr-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; color: var(--erp-text); }
    .qcr-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10px;
        font-weight: 700; text-transform: uppercase; letter-spacing: .4px;
        padding: 8px 8px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .qcr-tbl tbody td { padding: 8px 8px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; color: var(--erp-text); }
    .qcr-tbl tbody tr:hover td { background: var(--erp-row-hover); }

    .qcr-b { display: inline-flex; align-items: center; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; }
    .qcr-b.pass { background: var(--erp-green-soft);  color: var(--erp-green); }
    .qcr-b.dev  { background: var(--erp-amber-soft);  color: var(--erp-amber); }
    .qcr-b.fail { background: var(--erp-red-soft);    color: var(--erp-red); }
    .qcr-b.acc  { background: var(--erp-accent-soft); color: var(--erp-accent-text); }
    .qcr-b.na   { background: var(--erp-surface-2);   color: var(--erp-text-muted); border: 1px solid var(--erp-border); }

    .cmp-pill {
        display: flex; align-items: center; justify-content: space-between; gap: 6px;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 6px;
        padding: 3px 7px; font-size: 10.5px; margin-bottom: 3px;
    }
    .cmp-pill:last-child { margin-bottom: 0; }
    .qcr-act {
        display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer;
    }
    .qcr-act:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .qcr-act.del:hover { border-color: #dc2626; color: var(--erp-red); background: var(--erp-red-soft); }
</style>

<div class="main-content qcr-wrap">
    <div class="qcr-hero">
        <div>
            <h3><i class="i-Check text-primary"></i> Wire Rope &amp; Strand — QC Spool Inspection Report</h3>
            <p>Live comparison of every tested spool/coil against <b>Internal Factory Standard</b> &amp; <b>External Customer Standard(s)</b> (from Production Plan)</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <a href="<?php echo base_url('index.php/Iso/qms_fg_testing_sheet'); ?>" target="_blank" class="qcr-btn" style="text-decoration:none;" title="Open Printable FG Testing Sheet">&#128424; FG Testing Sheet</a>
            <a href="<?php echo base_url('index.php/Iso/qms_rope_defect_sheet'); ?>" target="_blank" class="qcr-btn" style="text-decoration:none;" title="Open Printable Rope Defect Sheet">&#128424; Rope Defect Sheet</a>
            <a href="<?php echo base_url('index.php/Iso/qms_rope_finish_nc'); ?>" target="_blank" class="qcr-btn" style="text-decoration:none;" title="Open Printable Finish Material NC Record">&#128424; Finish NC Record</a>
            <button type="button" class="qcr-btn" onclick="exportQcReportExcel()"><i class="i-File-Excel"></i> Export Excel</button>
            <button type="button" class="qcr-btn" onclick="qcrGo('Qc/list_spec1')"><i class="i-File-Clipboard-File--Text"></i> Spec Standards</button>
            <button type="button" class="qcr-btn primary" onclick="qcrGo('Qc/long_test_add')"><i class="i-Add"></i> + New QC Inspection</button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="qcr-card">
        <div class="row align-items-end">
            <div class="col-lg-2 col-md-4 mb-2">
                <label>From Date</label>
                <input type="date" class="form-control" id="qrf_from" value="<?php echo htmlspecialchars($flt['from_date']); ?>">
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>To Date</label>
                <input type="date" class="form-control" id="qrf_to" value="<?php echo htmlspecialchars($flt['to_date']); ?>">
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Machine</label>
                <select class="form-control" id="qrf_mc" onchange="reloadQcReport()">
                    <option value="0">All Machines</option>
                    <?php foreach ($machines as $m) { ?>
                        <option value="<?php echo intval($m['mc_id']); ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Customer (Plan / Batch)</label>
                <select class="form-control" id="qrf_cust" onchange="reloadQcReport()">
                    <option value="0">All Customers</option>
                    <?php foreach ($customers as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Product</label>
                <select class="form-control" id="qrf_prod" onchange="reloadQcReport()">
                    <option value="0">All Products</option>
                    <?php foreach ($fg_products as $p) { ?>
                        <option value="<?php echo intval($p['product_id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>QC Decision</label>
                <select class="form-control" id="qrf_dec" onchange="reloadQcReport()">
                    <option value="">All (Pass/Dev/Fail)</option>
                    <option value="Pass">Pass Only</option>
                    <option value="Deviation">Deviation Only</option>
                    <option value="Fail">Fail Only</option>
                </select>
            </div>
        </div>
        <div class="row align-items-end mt-1">
            <div class="col-lg-2 col-md-4 mb-1">
                <label>Grade</label>
                <select class="form-control" id="qrf_grade" onchange="reloadQcReport()">
                    <option value="0">All Grades</option>
                    <?php foreach ($grade as $g) { ?>
                        <option value="<?php echo intval($g['id']); ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-6 col-md-4 mb-1">
                <label>Search (Batch No, Spool No, Plan Code, NC Reason)</label>
                <input type="text" class="form-control" id="qrf_q" placeholder="Type to filter..." onkeyup="if(event.keyCode===13) reloadQcReport();">
            </div>
            <div class="col-lg-4 col-md-4 mb-1 d-flex" style="gap:6px;">
                <button type="button" class="qcr-btn primary" style="flex:1; justify-content:center;" onclick="reloadQcReport()">Apply Filter</button>
                <button type="button" class="qcr-btn" onclick="resetQcReport()">Reset</button>
            </div>
        </div>
    </div>

    <!-- Dynamic KPI + Report Table Area -->
    <div id="qc_report_body">
        <?php $this->load->view('qc/test/show_table', array('coils' => $coils, 'batches' => $batches, 'summary' => $summary)); ?>
    </div>
</div>

<script>
    var qcrActiveTab = 'batches';

    function qcrGo(route) {
        if (typeof showPage === 'function') showPage(route);
        else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?' + route;
    }

    function switchQcRepTab(tab) {
        qcrActiveTab = tab;
        $('.qcr-tab').removeClass('active');
        $('#qcr_t_' + tab).addClass('active');
        $('#qcr_pane_spools').toggle(tab === 'spools');
        $('#qcr_pane_batches').toggle(tab === 'batches');
    }

    function reloadQcReport() {
        $.post('<?php echo base_url() . "index.php/Qc/list_test1"; ?>', {
            search1: 1,
            from_date: $('#qrf_from').val(),
            to_date: $('#qrf_to').val(),
            mc_no: $('#qrf_mc').val(),
            customer_id: $('#qrf_cust').val(),
            product_id: $('#qrf_prod').val(),
            product_grade: $('#qrf_grade').val(),
            qc_decision: $('#qrf_dec').val(),
            q: $('#qrf_q').val()
        }, function(html) {
            $('#qc_report_body').html(html);
            switchQcRepTab(qcrActiveTab);
        });
    }

    function resetQcReport() {
        $('#qrf_from').val('');
        $('#qrf_to').val('');
        $('#qrf_mc').val('0');
        $('#qrf_cust').val('0');
        $('#qrf_prod').val('0');
        $('#qrf_grade').val('0');
        $('#qrf_dec').val('');
        $('#qrf_q').val('');
        reloadQcReport();
    }

    function deleteQcCoil(id, label) {
        if (!confirm('Delete spool test "' + label + '"?')) return;
        $.post('<?php echo base_url() . "index.php/Qc/qc_coil_delete"; ?>', { id: id }, function(res) {
            if (res && res.status === 'success') {
                if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
                reloadQcReport();
            }
        }, 'json');
    }

    function deleteQcBatch(id, label) {
        if (!confirm('Delete entire QC Batch "' + label + '" and all its spools?')) return;
        $.post('<?php echo base_url() . "index.php/Qc/qc_batch_delete"; ?>', { id: id }, function(res) {
            if (res && res.status === 'success') {
                if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
                reloadQcReport();
            }
        }, 'json');
    }

    function exportQcReportExcel() {
        var tblId = (qcrActiveTab === 'batches') ? 'qc_batch_export_tbl' : 'qc_spool_export_tbl';
        var tbl = document.getElementById(tblId);
        if (!tbl) return;
        if (typeof XLSX !== 'undefined') {
            var wb = XLSX.utils.table_to_book(tbl, { sheet: 'QC_Inspection' });
            XLSX.writeFile(wb, 'Wire_Rope_QC_Inspection_Report.xlsx');
        } else {
            window.print();
        }
    }
</script>
