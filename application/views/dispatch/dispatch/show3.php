<style>
    .ss-wrap { color: var(--erp-text); }
    .ss-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .ss-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .ss-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .ss-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .ss-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .ss-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .ss-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .ss-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .ss-btn.primary:hover { background: #cf6506; }

    .ss-filter-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 13px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .ss-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .ss-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12.5px;
    }
    .ss-qchip {
        padding: 4px 11px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .ss-qchip:hover, .ss-qchip.active { background: var(--erp-accent-soft); border-color: #e37209; color: var(--erp-accent-text); }

    /* KPI Strip */
    .ss-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 1100px) { .ss-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .ss-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 11px 14px; box-shadow: var(--erp-shadow);
    }
    .ss-kpi.cyan { border-left-color: #38bdf8; }
    .ss-kpi.green { border-left-color: #4ade80; }
    .ss-kpi.amber { border-left-color: #f59e0b; }
    .ss-kpi.purple { border-left-color: #c084fc; }
    .ss-kpi-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 700; }
    .ss-kpi-val { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .ss-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 4px; }

    /* Tabs */
    .ss-tab-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 9px;
        padding: 8px 12px; margin-bottom: 14px;
    }
    .ss-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
    .ss-tab-btn {
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong); color: var(--erp-text-label);
        padding: 6px 13px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer;
    }
    .ss-tab-btn.active { background: #e37209; border-color: #e37209; color: #ffffff !important; }

    /* Report Table Cards */
    .ss-tbl-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        overflow: hidden; margin-bottom: 15px; box-shadow: var(--erp-shadow);
    }
    .ss-tbl-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        padding: 10px 14px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);
    }
    .ss-tbl-title { font-size: 13px; font-weight: 800; color: var(--erp-accent-text); }
    .ss-exp-btn {
        padding: 3px 10px; border-radius: 5px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong);
    }
    .ss-exp-btn:hover { border-color: #e37209; color: var(--erp-accent-text); }

    .ss-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .ss-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 8px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .ss-tbl tbody td { padding: 8px 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
    .ss-tbl tbody tr:hover { background: var(--erp-row-hover); }
    .ss-tbl tfoot td {
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        font-weight: 800; padding: 9px; border-top: 2px solid #e37209;
    }

    .ss-prog { width: 70px; height: 6px; background: var(--erp-input-bg); border-radius: 999px; overflow: hidden; display: inline-block; vertical-align: middle; margin-right: 5px; border: 1px solid var(--erp-border); }
    .ss-prog-fill { height: 100%; background: linear-gradient(90deg, #e37209, #22c55e); border-radius: 999px; }
    .ss-grade-pill {
        display: inline-block; padding: 1px 7px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
        background: var(--erp-cyan-soft); color: var(--erp-cyan);
    }
</style>

<div class="main-content ss-wrap">
    <div class="ss-head">
        <div>
            <h1 class="ss-title">
                <span>Wire Rope &amp; Strand Sales Summary</span>
                <span class="ss-pill">ORDER VS DISPATCH ANALYTICS</span>
            </h1>
            <div class="ss-sub">Multi-dimensional breakdown by Product &amp; Grade, Customer, Segment, State, and Sales Person</div>
        </div>
        <div class="ss-btns">
            <a class="ss-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/schedule_list'; ?>"><i class="i-Receipt-4"></i> Customer Orders</a>
            <a class="ss-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/dispatch_list'; ?>"><i class="i-File-Clipboard-File--Text"></i> Dispatch Register</a>
            <a class="ss-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>"><i class="i-Add"></i> + New Dispatch</a>
        </div>
    </div>

    <!-- Date & Quick Range Filter Card -->
    <div class="ss-filter-card">
        <div class="row align-items-end">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ss-lbl">From Date</label>
                <input type="text" class="form-control" id="ss_date1" value="<?php echo date('01-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="ss-lbl">To Date</label>
                <input type="text" class="form-control" id="ss_date2" value="<?php echo date('d-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-5 col-sm-12 mb-2">
                <label class="ss-lbl">Quick Period</label>
                <div class="d-flex flex-wrap" style="gap:6px;">
                    <button type="button" class="ss-qchip active" onclick="setSsRange('this_month', this);">This Month</button>
                    <button type="button" class="ss-qchip" onclick="setSsRange('last_month', this);">Last Month</button>
                    <button type="button" class="ss-qchip" onclick="setSsRange('90d', this);">Last 90 Days</button>
                    <button type="button" class="ss-qchip" onclick="setSsRange('fy', this);">This Financial Year</button>
                </div>
            </div>
            <div class="col-md-3 col-sm-12 mb-2 text-md-right">
                <span id="ss_loading" style="display:none; font-size:11.5px; color:var(--erp-accent-text); font-weight:700; margin-right:8px;">Loading...</span>
                <button type="button" id="dispatch_search3" class="ss-btn primary" onclick="runSalesSummary();">Generate Summary</button>
            </div>
        </div>
    </div>

    <!-- Live Analytics Content -->
    <div id="table_show">
        <?php $this->load->view('dispatch/dispatch/show_table3', $res2); ?>
    </div>
</div>

<script>
    var ssActiveTab = 'prod';

    function ssFmtDate(d) {
        return String(d.getDate()).padStart(2, '0') + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + d.getFullYear();
    }

    function setSsRange(mode, btn) {
        $('.ss-qchip').removeClass('active');
        if (btn) $(btn).addClass('active');
        var now = new Date();
        if (mode === 'this_month') {
            $('#ss_date1').val(ssFmtDate(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#ss_date2').val(ssFmtDate(now));
        } else if (mode === 'last_month') {
            var s = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            var e = new Date(now.getFullYear(), now.getMonth(), 0);
            $('#ss_date1').val(ssFmtDate(s));
            $('#ss_date2').val(ssFmtDate(e));
        } else if (mode === '90d') {
            var p = new Date(now.getTime() - 89 * 86400000);
            $('#ss_date1').val(ssFmtDate(p));
            $('#ss_date2').val(ssFmtDate(now));
        } else if (mode === 'fy') {
            var fyYear = (now.getMonth() >= 3) ? now.getFullYear() : (now.getFullYear() - 1);
            $('#ss_date1').val('01-04-' + fyYear);
            $('#ss_date2').val(ssFmtDate(now));
        }
        runSalesSummary();
    }

    function runSalesSummary() {
        $('#ss_loading').show();
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/dispatch_list3'; ?>", {
            search1: 1,
            search_date1: $('#ss_date1').val(),
            search_date2: $('#ss_date2').val()
        }, function(html) {
            $('#ss_loading').hide();
            $('#table_show').html(html);
            switchSsTab(ssActiveTab);
        });
    }

    function switchSsTab(tab) {
        ssActiveTab = tab;
        $('.ss-tab-btn').removeClass('active');
        $('#ss_btn_' + tab).addClass('active');
        if (tab === 'all') {
            $('.ss-pane').show();
        } else {
            $('.ss-pane').hide();
            $('#ss_pane_' + tab).show();
        }
    }

    function filterSsMatrix(q) {
        var term = $.trim(q || '').toLowerCase();
        $('#printed_table_109 tbody tr').each(function() {
            var txt = $(this).text().toLowerCase();
            $(this).toggle(!term || txt.indexOf(term) !== -1);
        });
    }

    function exportSsTable(tableId, name) {
        var $t = $('#' + tableId);
        if (!$t.length) return;
        var html = '<table border="1">' + $t.html() + '</table>';
        var blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = (name || 'Sales_Summary') + '_' + new Date().toISOString().slice(0, 10) + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#ss_date1, #ss_date2').datepicker({ dateFormat: 'dd-mm-yy' });
        }
    });
</script>
