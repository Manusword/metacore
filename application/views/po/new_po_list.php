<?php
    $emp_id = $this->session->userdata('login_emp_id');
    $is_unified = !empty($unified_mode) || (isset($po_search_stage) && strtoupper((string)$po_search_stage) === 'ALL');
    $seg2 = 'Purchase Orders';
    if ($is_unified) {
        $seg2 = "Purchase Orders (All Stages)";
    } elseif (isset($po_search_stage)) {
        if ($po_search_stage == 1) {
            $seg2 = "New PO List";
        } elseif ($po_search_stage == 2) {
            $seg2 = "PO Approved by Dept.";
        } elseif ($po_search_stage == 3) {
            $seg2 = "Rejected PO List";
        } elseif ($po_search_stage == 4) {
            $seg2 = "PO Approved By G.M / M.D";
        } elseif ($po_search_stage == 11) {
            $seg2 = "PO Approved By G.M";
        } elseif ($po_search_stage == 5) {
            $seg2 = "PO Sent To Supplier";
        }
    }
?>

<style>
    .po-list-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }
    .po-list-header h1 {
        margin: 0;
        font-size: 1.5rem;
        color: var(--erp-text-strong);
    }
    .po-export-btn {
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        font-weight: 600;
    }
    .po-export-btn:hover {
        background-color: #e37209 !important;
        border-color: #e37209 !important;
        color: #ffffff !important;
    }
    .po-stage-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
    }
    .po-stage-tab {
        padding: 7px 14px;
        border-radius: 999px;
        border: 1px solid var(--erp-border-strong);
        background-color: var(--erp-surface-2);
        color: var(--erp-text-strong);
        font-size: 0.82rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .po-stage-tab:hover {
        border-color: #e37209;
        color: #e37209;
    }
    .po-stage-tab.active {
        background-color: #e37209;
        border-color: #e37209;
        color: #ffffff !important;
    }
    .po-filter-card {
        background-color: var(--erp-surface-raised);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        padding: 16px 18px 8px;
        margin-bottom: 18px;
    }
    .po-filter-card label {
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-label);
        font-weight: 600;
        margin-bottom: 5px;
    }
</style>

<!-- ============ Body content start ============= -->
<div class="main-content">
    <div class="po-list-header">
        <h1><?php echo $seg2; ?></h1>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button" onClick="fun_export_xls()" class="btn btn-sm po-export-btn">
                <i class="nav-icon i-File-Excel mr-1"></i> Export Excel
            </button>
            <a href="javascript:void(0)" onclick="showPage('Po/add')" class="btn btn-primary btn-sm" style="background-color: #e37209; border-color: #e37209; color: #ffffff !important; font-weight: 600;">
                + Create New PO
            </a>
        </div>
    </div>

    <?php if ($is_unified): ?>
    <div class="po-stage-tabs" id="poStageTabs">
        <button type="button" class="po-stage-tab active" data-stage="ALL" onclick="poFilterStageTab('ALL', this)">📋 All POs</button>
        <button type="button" class="po-stage-tab" data-stage="PENDING" onclick="poFilterStageTab('PENDING', this)">⏳ Pending Approval</button>
        <button type="button" class="po-stage-tab" data-stage="4" onclick="poFilterStageTab('4', this)">✅ Approved</button>
        <button type="button" class="po-stage-tab" data-stage="5" onclick="poFilterStageTab('5', this)">📨 Sent to Supplier</button>
        <button type="button" class="po-stage-tab" data-stage="3" onclick="poFilterStageTab('3', this)">❌ Rejected</button>
    </div>
    <?php endif; ?>

    <div class="po-filter-card">
        <input type="hidden" name="po_search_stage" id="po_search_stage" value="<?php echo isset($po_search_stage) ? htmlspecialchars((string)$po_search_stage, ENT_QUOTES, 'UTF-8') : '';?>">
        <input type="hidden" id="po_unified_mode" value="<?php echo $is_unified ? '1' : '0'; ?>">
        <div class="form-row align-items-end">
            <div class="col-md-2 form-group">
                <label for="search_date1">From Date</label>
                <input type="text" class="form-control" id="search_date1" name="search_date1" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php if(isset($search_date1)){echo $search_date1;}elseif(!$is_unified){echo date('01-m-Y');}?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="search_date2">To Date</label>
                <input type="text" class="form-control" id="search_date2" name="search_date2" autocomplete="off" placeholder="dd-mm-yyyy" value="<?php if(isset($search_date2)){echo $search_date2;}elseif(!$is_unified){echo date('d-m-Y');}?>">
            </div>

            <div class="col-md-2 form-group">
                <label for="po_filter_type">PO Type</label>
                <select class="form-control" id="po_filter_type">
                    <option value="">All Types</option>
                    <option value="RM">Raw Material (RM)</option>
                    <option value="Consumable">Consumable</option>
                    <option value="FG">FG</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="name">Supplier Name</label>
                <select class="form-control" name="name" id="name">
                    <option value="">All Suppliers</option>
                    <?php foreach($supplier as $d): ?>
                        <option <?php if(isset($name) && $name==$d['id']) echo "selected";?> value="<?php echo $d['id'];?>">
                            <?php echo htmlspecialchars($d['name'], ENT_QUOTES, 'UTF-8');?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 form-group">
                <label for="pono">P.O. No.</label>
                <input type="text" class="form-control" id="pono" name="pono" autocomplete="off" placeholder="Search PO No..." value="<?php if(isset($pono)) echo htmlspecialchars($pono, ENT_QUOTES, 'UTF-8');?>">
            </div>

            <div class="col-md-2 form-group d-flex" style="gap: 6px;">
                <button type="button" id="po_list_search" class="btn btn-primary flex-fill" style="background-color: #e37209; border-color: #e37209; color: #ffffff;">
                    Search
                </button>
                <button type="button" id="po_list_reset" class="btn btn-secondary">
                    Reset
                </button>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card mb-4" style="background-color: var(--erp-surface-raised); border: 1px solid var(--erp-border-strong);">
                <div class="card-body">
                    <div id="table_show">
                        <?php $this->load->view('po/show_table', array('res2' => $res2, 'po_search_stage' => (isset($po_search_stage) ? $po_search_stage : ''), 'unified_mode' => $is_unified));?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div><!-- end of main-content -->

<!-- Reject PO Reason Modal -->
<div class="modal fade" id="poQuickRejectModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="background-color: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
            <div class="modal-header py-2 px-3" style="background-color: var(--erp-surface-alt); border-bottom: 1px solid var(--erp-border-strong);">
                <h5 class="modal-title font-weight-bold" style="color: var(--erp-red);">❌ Reject Purchase Order</h5>
                <button type="button" class="close" data-dismiss="modal" style="color: var(--erp-text-strong);"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="poRejectTargetId" value="">
                <p class="mb-2" style="font-size: 0.9rem;">Rejecting PO <strong id="poRejectTargetNo" style="color:#e37209;"></strong>:</p>
                <label class="font-weight-bold" style="font-size: 0.82rem;">Rejection Reason / Comment</label>
                <textarea id="poRejectCommentInput" class="form-control" rows="3" placeholder="Enter reason for rejection (e.g. Rate mismatch, wrong spec, quantity change)..."></textarea>
            </div>
            <div class="modal-footer py-2" style="border-top: 1px solid var(--erp-border-strong);">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger font-weight-bold" onclick="poConfirmRejectSubmit()">Confirm Reject</button>
            </div>
        </div>
    </div>
</div>

<!-- Send PO Email to Supplier Modal -->
<div class="modal fade" id="poSendEmailModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document" style="max-width: 1050px;">
        <div class="modal-content" style="background-color: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
            <div class="modal-header py-2 px-3 d-flex justify-content-between align-items-center flex-wrap" style="background-color: var(--erp-surface-alt); border-bottom: 1px solid var(--erp-border-strong); gap: 10px;">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" style="color: var(--erp-text-strong);">
                        📧 Send Purchase Order to Supplier — <span id="poMailHdrNo" style="color:#e37209;"></span>
                    </h5>
                    <small style="color: var(--erp-text-muted);">From: <strong id="poMailFromAddr" style="color: var(--erp-text-strong);">-</strong></small>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button type="button" id="poMailMarkOnlyBtn" class="btn btn-sm btn-outline-secondary font-weight-bold" onclick="submitPoEmailToSupplier(true)" title="Mark PO as Sent to Supplier without sending email">
                        ✓ Mark Sent Only
                    </button>
                    <button type="button" id="poMailSendBtn" class="btn btn-sm btn-success px-3 font-weight-bold" onclick="submitPoEmailToSupplier(false)">
                        📨 Send Email to Supplier
                    </button>
                    <button type="button" class="close ml-1" data-dismiss="modal" style="color: var(--erp-text-strong);"><span>&times;</span></button>
                </div>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="poMailTargetId" value="">
                <input type="hidden" id="poMailTargetNo" value="">

                <!-- Disabled Notice (shown only if Send PO Email is unchecked in Page/setting) -->
                <div id="poMailDisabledWarn" class="alert alert-warning py-2 mb-3" style="display:none; font-size:0.84rem; font-weight:600;">
                    ⚠ <strong>Send Purchase Order (PO)</strong> email is currently disabled in
                    <a href="javascript:void(0)" onclick="$('#poSendEmailModal').modal('hide'); showPage('Page/setting');" style="text-decoration:underline; font-weight:700;">Settings → Email</a>.
                    Enable it to send SMTP mail, or click <em>Mark Sent Without Email</em> below.
                </div>

                <!-- Supplier / Party Details Strip -->
                <div class="p-2 px-3 mb-3 rounded" style="background-color: var(--erp-surface); border: 1px solid var(--erp-border-strong); border-left: 4px solid #e37209;">
                    <div class="row" style="font-size: 0.84rem;">
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Supplier:</span>
                            <strong id="poMailSupName" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Contact Person:</span>
                            <strong id="poMailSupContact" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4 mb-1">
                            <span style="color: var(--erp-text-muted);">Mobile:</span>
                            <strong id="poMailSupMob" style="color: var(--erp-cyan-bright);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">GSTIN:</span>
                            <strong id="poMailSupGst" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">Location:</span>
                            <strong id="poMailSupCity" style="color: var(--erp-text-strong);">-</strong>
                        </div>
                        <div class="col-md-4">
                            <span style="color: var(--erp-text-muted);">PO Total:</span>
                            <strong id="poMailGrandTotal" style="color: var(--erp-green);">-</strong>
                        </div>
                    </div>
                </div>

                <!-- Email Fields -->
                <div class="form-row">
                    <div class="col-md-6 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size: 0.8rem; color: var(--erp-text-label);">To Email <span style="color:red;">*</span> <small style="font-weight:400;">(comma separated for multiple)</small></label>
                        <input type="text" id="poMailTo" class="form-control form-control-sm" placeholder="supplier@example.com">
                    </div>
                    <div class="col-md-6 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size: 0.8rem; color: var(--erp-text-label);">CC Email <small style="font-weight:400;">(optional)</small></label>
                        <input type="text" id="poMailCc" class="form-control form-control-sm" placeholder="cc@metalcoreind.com">
                    </div>
                    <div class="col-md-12 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size: 0.8rem; color: var(--erp-text-label);">Subject <span style="color:red;">*</span></label>
                        <input type="text" id="poMailSubject" class="form-control form-control-sm" placeholder="Purchase Order Subject...">
                    </div>
                    <div class="col-md-12 form-group mb-2">
                        <label class="font-weight-bold mb-1" style="font-size: 0.8rem; color: var(--erp-text-label);">Email Body / Message <span style="color:red;">*</span> <small style="font-weight:400;">(sent as the email text; full PO goes as PDF attachment)</small></label>
                        <textarea id="poMailIntroNote" class="form-control" rows="7" style="font-size: 0.86rem; line-height: 1.5;" placeholder="Write your email body message to the supplier..."></textarea>
                    </div>
                </div>

                <!-- Error box -->
                <div id="poMailErrBox" class="alert alert-danger py-2 mt-1 mb-2" style="display:none; font-size:0.84rem; font-weight:600;"></div>

                <!-- Exact Full PO PDF Attachment Preview -->
                <div class="mt-2">
                    <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap" style="gap: 8px;">
                        <label class="font-weight-bold mb-0" style="font-size: 0.8rem; color: #e37209; text-transform: uppercase;">
                            📎 PDF Attachment Preview (<span id="poMailPdfName">PO.pdf</span>)
                        </label>
                        <a id="poMailOpenPrintLink" href="#" target="_blank" style="font-size: 0.78rem; font-weight: 600;">Open Full Print in New Tab ↗</a>
                    </div>
                    <iframe id="poEmailPreviewFrame" src="about:blank" style="width:100%; height:420px; border:1px solid var(--erp-border-strong); border-radius:6px; background:#ffffff;"></iframe>
                </div>
            </div>
            <div class="modal-footer py-2 px-3 d-flex justify-content-end align-items-center" style="border-top: 1px solid var(--erp-border-strong); gap: 8px;">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- PO Action Confirmation Popup (Sent to Supplier / Approved / Rejected) -->
<div class="modal fade" id="poStatusResultModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content text-center" style="background-color: var(--erp-surface-raised); color: var(--erp-text); border: 1px solid var(--erp-border-strong);">
            <div class="modal-body p-4">
                <div id="poResIcon" style="font-size: 2.5rem; margin-bottom: 8px;">✅</div>
                <h5 id="poResTitle" class="font-weight-bold mb-2" style="color: var(--erp-text-strong);">Updated</h5>
                <p id="poResMsg" class="mb-3" style="font-size: 0.9rem; color: var(--erp-text-muted);"></p>
                <div class="d-flex justify-content-center" style="gap: 8px;">
                    <a id="poResPrintBtn" href="#" target="_blank" class="btn btn-sm btn-info font-weight-bold" style="display:none; color:#fff !important;">🖨 Print PO</a>
                    <button type="button" class="btn btn-sm btn-success font-weight-bold px-3" data-dismiss="modal">OK</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php $this->load->view('js/po_js');?>
