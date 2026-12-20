<style>
    .dl-wrap { color: var(--erp-text); }
    .dl-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .dl-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .dl-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .dl-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .dl-btns { display: flex; flex-wrap: wrap; gap: 8px; }
    .dl-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .dl-btn:hover { background: var(--erp-row-hover); border-color: #e37209; color: var(--erp-text-strong) !important; }
    .dl-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .dl-btn.primary:hover { background: #cf6506; }

    .dl-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 14px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
    }
    .dl-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .dl-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12px;
    }

    .dl-quick-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 8px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--erp-border);
    }
    .dl-qchip {
        padding: 4px 11px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-label);
    }
    .dl-qchip:hover, .dl-qchip.active { background: var(--erp-accent-soft); border-color: #e37209; color: var(--erp-accent-text); }

    /* KPI Strip */
    .dl-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 1100px) { .dl-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .dl-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 11px 14px; box-shadow: var(--erp-shadow);
    }
    .dl-kpi.cyan { border-left-color: #38bdf8; }
    .dl-kpi.green { border-left-color: #4ade80; }
    .dl-kpi.amber { border-left-color: #f59e0b; }
    .dl-kpi.purple { border-left-color: #c084fc; }
    .dl-kpi-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 700; }
    .dl-kpi-val { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .dl-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 3px; }

    /* Register Table */
    .dl-tbl-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        overflow: hidden; box-shadow: var(--erp-shadow);
    }
    .dl-tbl-bar {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 10px; padding: 11px 15px; background: var(--erp-surface-2); border-bottom: 1px solid var(--erp-border);
    }
    .dl-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .dl-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-label); font-size: 10.5px; font-weight: 700;
        text-transform: uppercase; padding: 10px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .dl-tbl tbody tr.dl-main-row td {
        padding: 10px 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: top;
    }
    .dl-tbl tbody tr.dl-main-row:hover { background: var(--erp-row-hover); }
    .dl-tbl tbody tr.dl-row-cancel td { opacity: 0.68; }
    .dl-tbl tfoot td {
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        font-weight: 800; padding: 10px 9px; border-top: 2px solid #e37209;
    }

    /* Expandable Items Drawer */
    .dl-sub-row { display: none; background: var(--erp-surface-2); }
    .dl-sub-row.open { display: table-row; }
    .dl-sub-box { padding: 10px 14px 12px 34px; border-bottom: 1px solid var(--erp-border); }
    .dl-sub-tbl {
        width: 100%; border-collapse: collapse; font-size: 11.5px;
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 6px; overflow: hidden;
    }
    .dl-sub-tbl thead th {
        background: var(--erp-surface-3); color: var(--erp-text-muted); font-size: 10px;
        text-transform: uppercase; padding: 7px 8px; border-bottom: 1px solid var(--erp-border);
    }
    .dl-sub-tbl tbody td { padding: 7px 8px; border-bottom: 1px solid var(--erp-border-soft); color: var(--erp-text); }

    /* Badges & Actions */
    .dl-badge {
        display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 700; white-space: nowrap;
    }
    .dl-badge.active { background: var(--erp-green-soft); color: var(--erp-green); }
    .dl-badge.cancel { background: var(--erp-red-soft); color: var(--erp-red); }
    .dl-badge.ret { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .dl-badge.inv { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
    .dl-badge.rej { background: var(--erp-accent-soft); color: var(--erp-accent-text); }

    .dl-item-toggle {
        display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 6px;
        font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid rgba(227,114,9,0.45); background: var(--erp-accent-soft); color: var(--erp-accent-text);
    }
    .dl-item-toggle:hover { background: #e37209; color: #ffffff; }
    .dl-act-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        padding: 4px 8px; border-radius: 5px; font-size: 11px; font-weight: 700; cursor: pointer;
        text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .dl-act-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .dl-act-btn.edit { background: var(--erp-accent-soft); border-color: rgba(227,114,9,0.45); color: var(--erp-accent-text) !important; }
    .dl-act-btn.print { background: var(--erp-cyan-soft); border-color: rgba(2,132,199,0.4); color: var(--erp-cyan) !important; }
    .dl-act-btn.cancel { background: var(--erp-red-soft); border-color: rgba(239,68,68,0.4); color: var(--erp-red) !important; }
</style>

<div class="main-content dl-wrap">
    <!-- Header -->
    <div class="dl-head">
        <div>
            <h1 class="dl-title">
                <span>Wire Rope &amp; Strand Dispatch Register</span>
                <span class="dl-pill">TAX INVOICES &amp; LOGISTICS</span>
            </h1>
            <div class="dl-sub">Track dispatched bills, Net/Gross weight, Reels/Batches, Transport/Vehicle/LR/E-Way details, GST &amp; Invoice prints</div>
        </div>
        <div class="dl-btns">
            <a class="dl-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/schedule_list'; ?>"><i class="i-Receipt-4"></i> Customer Orders</a>
            <a class="dl-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Transport/index'; ?>"><i class="i-Truck"></i> Transport Master</a>
            <button type="button" class="dl-btn" onclick="exportDispatchXls();"><i class="i-File-Excel"></i> Export Excel</button>
            <a class="dl-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>"><i class="i-Add"></i> + New Dispatch</a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="dl-card">
        <div class="form-row">
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dl-lbl">From Date</label>
                <input type="text" class="form-control" id="dl_date1" value="<?php echo date('01-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dl-lbl">To Date</label>
                <input type="text" class="form-control" id="dl_date2" value="<?php echo date('d-m-Y'); ?>" autocomplete="off">
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dl-lbl">Customer</label>
                <select class="form-control" id="dl_customer" onchange="runDispatchSearch();">
                    <option value="">All Customers</option>
                    <?php if (!empty($customer)) { foreach ($customer as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dl-lbl">Rope / Strand Product</label>
                <select class="form-control" id="dl_product" onchange="runDispatchSearch();">
                    <option value="">All Products</option>
                    <?php if (!empty($fg_products)) { foreach ($fg_products as $p) { ?>
                        <option value="<?php echo intval($p['product_id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                    <?php } } ?>
                </select>
            </div>
            <div class="col-md-2 col-sm-6 mb-2">
                <label class="dl-lbl">Bill / Vehicle / LR / E-Way</label>
                <input type="text" class="form-control" id="dl_no" placeholder="Search bill, truck, LR..." onkeydown="if(event.key==='Enter') runDispatchSearch();">
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="dl-lbl">Bill Type</label>
                <select class="form-control" id="dl_type" onchange="runDispatchSearch();">
                    <option value="All">All</option>
                    <option value="Tax Invoice">Tax Inv</option>
                    <option value="Rejection Invoice">Rejection</option>
                </select>
            </div>
            <div class="col-md-1 col-sm-6 mb-2">
                <label class="dl-lbl">Status</label>
                <select class="form-control" id="dl_status" onchange="runDispatchSearch();">
                    <option value="All">All</option>
                    <option value="0">Active</option>
                    <option value="1">Cancelled</option>
                    <option value="returned">Returned</option>
                </select>
            </div>
        </div>

        <div class="dl-quick-bar">
            <div class="d-flex flex-wrap align-items-center" style="gap:6px;">
                <span style="font-size:11px; color:var(--erp-text-muted); font-weight:700;">Quick Range:</span>
                <button type="button" class="dl-qchip" onclick="setDlRange('today', this);">Today</button>
                <button type="button" class="dl-qchip active" onclick="setDlRange('month', this);">This Month</button>
                <button type="button" class="dl-qchip" onclick="setDlRange('30d', this);">Last 30 Days</button>
                <button type="button" class="dl-qchip" onclick="setDlRange('all', this);">All Bills</button>
            </div>
            <div class="d-flex flex-wrap align-items-center" style="gap:8px;">
                <span id="dl_loading" style="display:none; font-size:11.5px; color:var(--erp-accent-text); font-weight:700;">Loading register...</span>
                <button type="button" class="dl-btn" style="padding:5px 11px;" onclick="resetDlFilters();">Reset</button>
                <button type="button" id="dispatch_search" class="dl-btn primary" style="padding:5px 14px;" onclick="runDispatchSearch();">Search Register</button>
            </div>
        </div>
    </div>

    <!-- Live KPI + Table Output -->
    <div id="table_show">
        <?php $this->load->view('dispatch/dispatch/show_table', array('res2' => $res2, 'details_map' => $details_map, 'return_map' => isset($return_map) ? $return_map : array(), 'mail_log_map' => isset($mail_log_map) ? $mail_log_map : array(), 'product1' => $product1)); ?>
    </div>
</div>

<!-- Send Dispatch Email Modal (Send Button at TOP + 4 Section Checkboxes + Live Preview) -->
<div class="modal fade" id="dispatchSendEmailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 1080px;">
        <div class="modal-content" style="background-color: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
            <!-- Sticky Top Header with SEND Button Right at Top -->
            <div class="modal-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="background-color: var(--erp-surface-alt); border-bottom: 1px solid var(--erp-border-strong); gap: 10px;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" style="color: var(--erp-text-strong);">
                        📧 Email Dispatch Documents — <span id="dlMailHdrNo" style="color:#e37209;"></span>
                    </h5>
                    <small style="color: var(--erp-text-muted);">From: <strong id="dlMailFromAddr" style="color: var(--erp-text-strong);">-</strong></small>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button type="button" id="dlMailSendBtn" class="btn btn-sm btn-success px-3 font-weight-bold" onclick="submitDispatchEmailToCustomer()">
                        📨 Send Email to Customer
                    </button>
                    <button type="button" class="close ml-1" data-dismiss="modal" style="color: var(--erp-text-strong);"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="dlMailTargetId" value="">
                <input type="hidden" id="dlMailTargetNo" value="">
                <input type="hidden" id="dlMailPreviewBase" value="">

                <div id="dlMailDisabledWarn" class="alert alert-warning py-2 mb-3" style="display:none; font-size:0.84rem; font-weight:600;">
                    ⚠ Dispatch Email is disabled in
                    <a href="javascript:void(0)" onclick="$('#dispatchSendEmailModal').modal('hide'); showPage('Page/setting');" style="text-decoration:underline; font-weight:700;">Settings → Email</a>.
                    Please enable <strong>Dispatch Sale Invoice / Schedule vs Supply</strong> there to send email.
                </div>

                <!-- Customer Details Card -->
                <div class="p-2 px-3 mb-3 rounded" style="background-color: var(--erp-surface); border: 1px solid var(--erp-border-strong); border-left: 4px solid #e37209;">
                    <div class="row" style="font-size: 0.84rem;">
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Customer:</span>
                            <strong id="dlMailCustName" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Contact Person:</span>
                            <strong id="dlMailCustContact" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Mobile:</span>
                            <strong id="dlMailCustMob" style="color: var(--erp-cyan-bright);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">GSTIN:</span>
                            <strong id="dlMailCustGst" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">Location:</span>
                            <strong id="dlMailCustCity" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">Invoice Amt:</span>
                            <strong id="dlMailGrandTotal" style="color: var(--erp-green);">-</strong>
                        </div>
                    </div>
                </div>

                <!-- To, CC, Subject, Note -->
                <div class="form-row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size:0.8rem; color: var(--erp-text-label);">To Email <span style="color:red;">*</span> <small style="font-weight:400;">(comma separated for multiple)</small></label>
                        <input type="text" id="dlMailTo" class="form-control form-control-sm" placeholder="customer@example.com">
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size:0.8rem; color: var(--erp-text-label);">CC Email <small style="font-weight:400;">(optional)</small></label>
                        <input type="text" id="dlMailCc" class="form-control form-control-sm" placeholder="cc@metalcoreind.com">
                    </div>
                    <div class="col-md-12 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size:0.8rem; color: var(--erp-text-label);">Subject <span style="color:red;">*</span></label>
                        <input type="text" id="dlMailSubject" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-12 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size:0.8rem; color: var(--erp-text-label);">Email Body / Message <span style="color:red;">*</span> <small style="font-weight:400;">(dispatched items table &amp; Schedule vs Supply are included in email body; selected Invoice/Spools/TC go as PDF attachments)</small></label>
                        <textarea id="dlMailIntroNote" class="form-control" rows="7" style="font-size:0.86rem; line-height:1.5; height:auto !important;"></textarea>
                    </div>
                </div>

                <!-- 4 Include Section Checkboxes -->
                <div class="p-2 px-3 mb-2 rounded" style="background-color: var(--erp-surface); border: 1px solid var(--erp-border-strong);">
                    <div style="font-size:0.76rem; font-weight:800; color:#e37209; text-transform:uppercase; margin-bottom:6px;">
                        Include Documents (Schedule vs Supply = Email Body Only &bull; Invoice / Spools / TC = PDF Attachment + Details in Body):
                    </div>
                    <div class="d-flex flex-wrap align-items-center" style="gap: 14px;">
                        <label class="d-inline-flex align-items-center mb-0" style="gap:6px; cursor:pointer; font-size:0.84rem; font-weight:700; color:var(--erp-text-strong);">
                            <input type="checkbox" id="dlChkInvoice" checked onchange="refreshDispatchMailPreview()" style="width:16px; height:16px; accent-color:#e37209;">
                            🧾 Sale Invoice <span class="badge badge-danger" style="font-size:9.5px;">PDF</span>
                        </label>
                        <label class="d-inline-flex align-items-center mb-0" style="gap:6px; cursor:pointer; font-size:0.84rem; font-weight:700; color:var(--erp-text-strong);">
                            <input type="checkbox" id="dlChkSchedule" checked onchange="refreshDispatchMailPreview()" style="width:16px; height:16px; accent-color:#e37209;">
                            📊 Schedule vs Supply (This Month + %) <span class="badge badge-info" style="font-size:9.5px;">BODY</span>
                        </label>
                        <label class="d-inline-flex align-items-center mb-0" style="gap:6px; cursor:pointer; font-size:0.84rem; font-weight:700; color:var(--erp-text-strong);">
                            <input type="checkbox" id="dlChkBobbins" onchange="refreshDispatchMailPreview()" style="width:16px; height:16px; accent-color:#e37209;">
                            🧵 Bobbin / Spool Details <span id="dlSpoolCntLbl" style="font-weight:600;color:var(--erp-text-muted);"></span> <span class="badge badge-danger" style="font-size:9.5px;">PDF</span>
                        </label>
                        <label class="d-inline-flex align-items-center mb-0" style="gap:6px; cursor:pointer; font-size:0.84rem; font-weight:700; color:var(--erp-text-strong);">
                            <input type="checkbox" id="dlChkPacking" onchange="refreshDispatchMailPreview()" style="width:16px; height:16px; accent-color:#e37209;">
                            📦 Packing List <span class="badge badge-info" style="font-size:9.5px;">PDF</span>
                        </label>
                        <label class="d-inline-flex align-items-center mb-0" style="gap:6px; cursor:pointer; font-size:0.84rem; font-weight:700; color:var(--erp-text-strong);">
                            <input type="checkbox" id="dlChkTc" onchange="refreshDispatchMailPreview()" style="width:16px; height:16px; accent-color:#e37209;">
                            🧪 Test Certificate (TC) <span class="badge badge-danger" style="font-size:9.5px;">PDF</span>
                        </label>
                    </div>
                    <div id="dlMailAttBadges" style="margin-top:7px; font-size:0.78rem; color:var(--erp-text-muted);"></div>
                </div>

                <!-- Error / Success Feedback -->
                <div id="dlMailErrBox" class="alert alert-danger py-2 mt-1 mb-2" style="display:none; font-size:0.84rem; font-weight:600;"></div>
                <div id="dlMailOkBox" class="alert alert-success py-2 mt-1 mb-2" style="display:none; font-size:0.84rem; font-weight:600;"></div>

                <!-- Live Email & PDF Preview -->
                <div class="mt-2">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="font-weight-bold mb-0" style="font-size:0.8rem; color:#e37209; text-transform:uppercase;">
                            📄 Live Document &amp; PDF Preview
                        </label>
                        <a id="dlMailOpenPrintLink" href="#" target="_blank" style="font-size:0.78rem; font-weight:600;">Open Print Copy 4 ↗</a>
                    </div>
                    <iframe id="dlEmailPreviewFrame" src="about:blank" style="width:100%; height:420px; border:1px solid var(--erp-border-strong); border-radius:6px; background:#ffffff;"></iframe>
                </div>
            </div>
            <div class="modal-footer py-2 px-3" style="border-top: 1px solid var(--erp-border-strong);">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    function dlFmtDate(d) {
        var dd = String(d.getDate()).padStart(2, '0');
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        return dd + '-' + mm + '-' + d.getFullYear();
    }

    function setDlRange(mode, btn) {
        $('.dl-qchip').removeClass('active');
        if (btn) $(btn).addClass('active');
        var now = new Date();
        if (mode === 'today') {
            $('#dl_date1').val(dlFmtDate(now));
            $('#dl_date2').val(dlFmtDate(now));
        } else if (mode === 'month') {
            $('#dl_date1').val(dlFmtDate(new Date(now.getFullYear(), now.getMonth(), 1)));
            $('#dl_date2').val(dlFmtDate(now));
        } else if (mode === '30d') {
            var past = new Date(now.getTime() - 29 * 86400000);
            $('#dl_date1').val(dlFmtDate(past));
            $('#dl_date2').val(dlFmtDate(now));
        } else {
            $('#dl_date1').val('');
            $('#dl_date2').val('');
        }
        runDispatchSearch();
    }

    function resetDlFilters() {
        var now = new Date();
        $('#dl_date1').val(dlFmtDate(new Date(now.getFullYear(), now.getMonth(), 1)));
        $('#dl_date2').val(dlFmtDate(now));
        $('#dl_customer').val('');
        $('#dl_product').val('');
        $('#dl_no').val('');
        $('#dl_type').val('All');
        $('#dl_status').val('All');
        $('.dl-qchip').removeClass('active').eq(1).addClass('active');
        runDispatchSearch();
    }

    function runDispatchSearch() {
        $('#dl_loading').show();
        jQuery.post("<?php echo base_url() . 'index.php/Dispatch/dispatch_list'; ?>", {
            search1: 1,
            v2: 1,
            search_date1: $('#dl_date1').val(),
            search_date2: $('#dl_date2').val(),
            customer: $('#dl_customer').val(),
            product: $('#dl_product').val(),
            no: $('#dl_no').val(),
            type_of_bill: $('#dl_type').val(),
            cancel_status: $('#dl_status').val()
        }, function(html) {
            $('#dl_loading').hide();
            $('#table_show').html(html);
        });
    }

    function toggleDlItems(did, btn) {
        var $sub = $('#dl_sub_' + did);
        var isOpen = $sub.hasClass('open');
        $sub.toggleClass('open', !isOpen);
        if (btn) {
            $(btn).find('.dl-chev').html(isOpen ? '&#9662;' : '&#9652;');
        }
    }

    function toggleAllDlItems(expand) {
        $('.dl-sub-row').toggleClass('open', !!expand);
        $('.dl-item-toggle .dl-chev').html(expand ? '&#9652;' : '&#9662;');
    }

    function filterDlRowsQuick(val) {
        var q = $.trim(val || '').toLowerCase();
        $('#printed_table tbody tr.dl-main-row').each(function() {
            var did = $(this).attr('data-did');
            var $sub = $('#dl_sub_' + did);
            var txt = ($(this).text() + ' ' + $sub.text()).toLowerCase();
            var match = (!q || txt.indexOf(q) !== -1);
            $(this).toggle(match);
            if (!match) $sub.removeClass('open');
        });
    }

    function fun_cancel_dispatch_bill(dispatch_id) {
        if (!confirm('Are you sure you want to cancel this dispatch bill? This will revert FG Stock, Customer Order Sent Qty & Accounting Voucher.')) {
            return;
        }
        jQuery.post("<?php echo base_url() . 'index.php/Ajex/dispatch_delete1'; ?>", {
            dispatch_id: dispatch_id,
            action_type: 'Cancel'
        }, function(data) {
            if ($.trim(data) === 'Save') {
                if (typeof fun_message === 'function') {
                    fun_message('success', 'Cancelled', 'Dispatch Bill Cancelled & Stock Reverted', 'toast-bottom-right');
                }
                runDispatchSearch();
            } else {
                alert('Error: ' + data);
            }
        });
    }

    function exportDispatchXls() {
        var $tbl = $('#printed_table');
        if (!$tbl.length) return;
        var html = '<table border="1">' + $tbl.html() + '</table>';
        var blob = new Blob(['\ufeff' + html], { type: 'application/vnd.ms-excel' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'Dispatch_Register_' + new Date().toISOString().slice(0, 10) + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    $(document).ready(function() {
        if (typeof $.fn.datepicker !== 'undefined') {
            $('#dl_date1, #dl_date2').datepicker({ dateFormat: 'dd-mm-yy' });
        }
    });

    function openDispatchEmailModal(dispatchId) {
        if (!dispatchId) return;
        $('#dlMailErrBox').hide().text('');
        $('#dlMailOkBox').hide().text('');
        $('#dlMailDisabledWarn').hide();
        $('#dlMailSendBtn').prop('disabled', false).html('📨 Send Email to Customer');
        $('#dlEmailPreviewFrame').attr('src', 'about:blank');

        // Default checked: Sale Invoice + Schedule vs Supply; unchecked: Packing List, Bobbin Details & TC
        $('#dlChkInvoice').prop('checked', true);
        $('#dlChkSchedule').prop('checked', true);
        $('#dlChkPacking').prop('checked', false);
        $('#dlChkBobbins').prop('checked', false);
        $('#dlChkTc').prop('checked', false);

        $('.loader').show();
        jQuery.post("<?php echo base_url('index.php/Dispatch/get_dispatch_send_email_data'); ?>", { dispatch_id: dispatchId }, function(resp) {
            $('.loader').hide();
            var res = resp;
            if (typeof resp === 'string') {
                try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
            }
            if (!res || res.status !== 'success') {
                alert((res && res.message) ? res.message : 'Unable to load Dispatch email details.');
                return;
            }
            $('#dlMailTargetId').val(res.dispatch_id);
            $('#dlMailTargetNo').val(res.invoice_no || res.dispatch_id);
            $('#dlMailPreviewBase').val(res.preview_base);
            $('#dlMailHdrNo').text('#' + res.invoice_no);
            $('#dlMailFromAddr').text(res.from_email || 'Not Configured');
            $('#dlMailCustName').text(res.customer_name || '-');
            $('#dlMailCustContact').text(res.contact_person || '-');
            $('#dlMailCustMob').text(res.customer_mob || '-');
            $('#dlMailCustGst').text(res.customer_gst || 'Unregistered');
            $('#dlMailCustCity').text(res.customer_city || '-');
            $('#dlMailGrandTotal').text('₹' + (res.grandtotal || '0.00'));
            $('#dlSpoolCntLbl').text((res.spool_count && res.spool_count > 0) ? ('(' + res.spool_count + ')') : '');

            $('#dlMailTo').val(res.customer_email || '');
            $('#dlMailCc').val('');
            $('#dlMailSubject').val(res.default_subject || '');
            $('#dlMailIntroNote').val(res.default_note || '');
            $('#dlMailOpenPrintLink').attr('href', res.print_url || '#');

            var anyEnabled = res.master_enabled && (res.mod_invoice || res.mod_schedule || res.mod_bobbins || res.mod_tc);
            if (!anyEnabled) {
                $('#dlMailDisabledWarn').show();
                $('#dlMailSendBtn').prop('disabled', true);
            }

            refreshDispatchMailPreview();
            $('#dispatchSendEmailModal').modal('show');
        }).fail(function() {
            $('.loader').hide();
            alert('Server error while loading Dispatch email details.');
        });
    }

    function refreshDispatchMailPreview() {
        var base = $('#dlMailPreviewBase').val();
        if (!base) return;
        var incInv = $('#dlChkInvoice').is(':checked');
        var incSch = $('#dlChkSchedule').is(':checked');
        var incPak = $('#dlChkPacking').is(':checked');
        var incBob = $('#dlChkBobbins').is(':checked');
        var incTc  = $('#dlChkTc').is(':checked');
        var safeNo = String($('#dlMailTargetNo').val() || $('#dlMailTargetId').val() || 'INV').replace(/[^A-Za-z0-9_\-]/g, '_');

        var pdfs = [];
        if (incInv) pdfs.push('Invoice_' + safeNo + '.pdf');
        if (incPak) pdfs.push('Packing_List_' + safeNo + '.pdf');
        if (incBob) pdfs.push('Spool_Details_' + safeNo + '.pdf');
        if (incTc)  pdfs.push('Test_Certificate_' + safeNo + '.pdf');
        var bodyBits = ['Dispatched Items Table'];
        if (incSch) bodyBits.push('Schedule vs Supply (%)');
        var badgeHtml = '<strong style="color:var(--erp-text-strong);">In Email Body:</strong> ' + bodyBits.join(' + ')
            + ' &nbsp;|&nbsp; <strong style="color:#e37209;">📎 PDF Attachments (' + pdfs.length + '):</strong> '
            + (pdfs.length ? pdfs.join(', ') : 'None');
        $('#dlMailAttBadges').html(badgeHtml);

        var q = '?inc_invoice=' + (incInv ? 1 : 0)
              + '&inc_schedule=' + (incSch ? 1 : 0)
              + '&inc_packing=' + (incPak ? 1 : 0)
              + '&inc_bobbins=' + (incBob ? 1 : 0)
              + '&inc_tc=' + (incTc ? 1 : 0);
        $('#dlEmailPreviewFrame').attr('src', base + q);
    }

    function submitDispatchEmailToCustomer() {
        var did = $('#dlMailTargetId').val();
        var invNo = $('#dlMailTargetNo').val() || did;
        var safeNo = String(invNo).replace(/[^A-Za-z0-9_\-]/g, '_');
        var toEmail = $.trim($('#dlMailTo').val() || '');
        var ccEmail = $.trim($('#dlMailCc').val() || '');
        var subject = $.trim($('#dlMailSubject').val() || '');
        var introNote = $.trim($('#dlMailIntroNote').val() || '');
        var incInvoice = $('#dlChkInvoice').is(':checked') ? 1 : 0;
        var incSchedule = $('#dlChkSchedule').is(':checked') ? 1 : 0;
        var incPacking = $('#dlChkPacking').is(':checked') ? 1 : 0;
        var incBobbins = $('#dlChkBobbins').is(':checked') ? 1 : 0;
        var incTc = $('#dlChkTc').is(':checked') ? 1 : 0;

        $('#dlMailErrBox').hide().text('');
        $('#dlMailOkBox').hide().text('');

        if (toEmail === '') {
            $('#dlMailErrBox').text('Please enter customer email address.').show();
            $('#dlMailTo').focus();
            return;
        }
        if (subject === '') {
            $('#dlMailErrBox').text('Please enter email subject.').show();
            $('#dlMailSubject').focus();
            return;
        }
        if (!incInvoice && !incSchedule && !incPacking && !incBobbins && !incTc) {
            $('#dlMailErrBox').text('Please select at least one document section to include.').show();
            return;
        }

        function postDispatchMail(pdfAttachmentsArr) {
            $('#dlMailSendBtn').prop('disabled', true).html(pdfAttachmentsArr.length ? '⏳ Sending Email + PDF(s)...' : '⏳ Sending Email...');
            $('.loader').show();

            jQuery.post("<?php echo base_url('index.php/Dispatch/send_dispatch_email_to_customer'); ?>", {
                dispatch_id: did,
                to_email: toEmail,
                cc_email: ccEmail,
                subject: subject,
                intro_note: introNote,
                inc_invoice: incInvoice,
                inc_schedule: incSchedule,
                inc_packing: incPacking,
                inc_bobbins: incBobbins,
                inc_tc: incTc,
                pdf_attachments_json: JSON.stringify(pdfAttachmentsArr || [])
            }, function(resp) {
                $('.loader').hide();
                $('#dlMailSendBtn').prop('disabled', false).html('📨 Send Email to Customer');
                var res = resp;
                if (typeof resp === 'string') {
                    try { res = JSON.parse(resp); } catch (e) { res = { status: 'error', message: resp }; }
                }
                if (res && res.status === 'success') {
                    $('#dlMailOkBox').text('✅ ' + (res.message || 'Email sent successfully!')).show();
                    runDispatchSearch();
                    setTimeout(function() {
                        $('#dispatchSendEmailModal').modal('hide');
                    }, 1500);
                } else {
                    $('#dlMailErrBox').text((res && res.message) ? res.message : 'Failed to send email.').show();
                }
            }).fail(function(xhr) {
                $('.loader').hide();
                $('#dlMailSendBtn').prop('disabled', false).html('📨 Send Email to Customer');
                $('#dlMailErrBox').text('Server error while sending email (' + (xhr.status || 'network') + ').').show();
            });
        }

        // If only Schedule vs Supply is selected (no PDF docs), send directly without PDF generation
        if (!incInvoice && !incPacking && !incBobbins && !incTc) {
            postDispatchMail([]);
            return;
        }

        // Generate in-memory A4 PDF(s) inside preview iframe (Invoice, Packing List, Spools, TC — NOT Schedule vs Supply; zero server disk save)
        var frame = document.getElementById('dlEmailPreviewFrame');
        var fwin = frame && frame.contentWindow;
        if (!fwin || typeof fwin.generateDispatchPdfsBase64 !== 'function') {
            $('#dlMailErrBox').text('Document preview is still loading. Please wait 1 second and click Send again.').show();
            return;
        }

        $('#dlMailSendBtn').prop('disabled', true).html('⏳ Generating PDF(s)...');
        $('.loader').show();

        fwin.generateDispatchPdfsBase64(safeNo, {
            inc_invoice: !!incInvoice,
            inc_packing: !!incPacking,
            inc_bobbins: !!incBobbins,
            inc_tc: !!incTc
        }).then(function(pdfList) {
            postDispatchMail(pdfList || []);
        }).catch(function(err) {
            $('.loader').hide();
            $('#dlMailSendBtn').prop('disabled', false).html('📨 Send Email to Customer');
            $('#dlMailErrBox').text('PDF generation error: ' + (err && err.message ? err.message : err)).show();
        });
    }
</script>
<?php $this->load->view('include/erp_media_proof_modal'); ?>
