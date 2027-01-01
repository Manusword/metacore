<style>
.rmrep-wrap { padding: 14px 16px 36px; }
.rmrep-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmrep-title { font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 10px; }
.rmrep-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.rmrep-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface, #fff); color: var(--erp-text-strong, #1e293b);
}
.rmrep-btn:hover { border-color: #e37209; color: #e37209; }
.rmrep-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.rmrep-btn-primary:hover { background: #c25e00; }
.rmrep-btn-danger { background: rgba(220,38,38,0.10); border-color: rgba(220,38,38,0.35); color: #b91c1c !important; }
.rmrep-btn-danger:hover { background: #dc2626; color: #fff !important; }
html[data-theme="dark"] .rmrep-btn-danger { color: #f87171 !important; }
html[data-theme="dark"] .rmrep-btn-danger:hover { color: #fff !important; }

.rmrep-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 10px; margin-bottom: 14px; }
.rmrep-kpi {
    padding: 12px 15px; border-radius: 11px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmrep-kpi .k { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rmrep-kpi .v { font-size: 21px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 3px; }
.rmrep-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.rmrep-filter {
    padding: 12px 14px; border-radius: 11px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmrep-inp {
    width: 100%; height: 34px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}
.rmrep-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 3px; }

.rmrep-batch {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; margin-bottom: 14px; overflow: hidden;
}
.rmrep-batch-hd {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    padding: 12px 16px; background: var(--erp-surface-2, #f8fafc);
    border-bottom: 1px solid var(--erp-border, #e2e8f0);
}
.rmrep-badge { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 800; }
.rmrep-b-pass { background: rgba(22,163,74,0.14); color: #15803d; }
.rmrep-b-dev  { background: rgba(217,119,6,0.16); color: #b45309; }
.rmrep-b-rej  { background: rgba(220,38,38,0.14); color: #b91c1c; }
.rmrep-b-part { background: rgba(227,114,9,0.15); color: #c25e00; }
.rmrep-b-neu  { background: rgba(100,116,139,0.14); color: var(--erp-text-strong, #334155); }
.rmrep-b-warn { background: rgba(217,119,6,0.16); color: #b45309; border: 1px solid rgba(217,119,6,0.38); }
.rmrep-b-miss { background: rgba(220,38,38,0.15); color: #b91c1c; border: 1px solid rgba(220,38,38,0.38); }
.rmrep-batch-inc { border-left: 4px solid #d97706 !important; }
html[data-theme="dark"] .rmrep-b-pass { color: #4ade80; }
html[data-theme="dark"] .rmrep-b-dev  { color: #fbbf24; }
html[data-theme="dark"] .rmrep-b-rej  { color: #f87171; }
html[data-theme="dark"] .rmrep-b-part { color: #fb923c; }
html[data-theme="dark"] .rmrep-b-warn { background: rgba(245,158,11,0.22); color: #fcd34d; border-color: rgba(245,158,11,0.45); }
html[data-theme="dark"] .rmrep-b-miss { background: rgba(239,68,68,0.22); color: #fca5a5; border-color: rgba(239,68,68,0.45); }

.rmrep-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.rmrep-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 7px 8px;
    border-bottom: 1px solid var(--erp-border, #e2e8f0); text-align: left; white-space: nowrap;
}
.rmrep-tbl td { padding: 7px 8px; border-bottom: 1px solid var(--erp-border, #e2e8f0); color: var(--erp-text-strong, #0f172a); vertical-align: middle; }
.rmrep-tbl tr:last-child td { border-bottom: none; }
</style>

<div class="main-content rmrep-wrap">
    <div class="rmrep-top">
        <div>
            <h2 class="rmrep-title">
                <i class="i-File-Clipboard-File--Text" style="color:#e37209;"></i>
                Incoming RM QC Report &amp; Deviation Tracker
                <?php if (!empty($pending_cnt)): ?>
                    <span class="rmrep-badge rmrep-b-part" style="cursor:pointer;" onclick="showPage('Qc/rm_qc_add')"><?php echo intval($pending_cnt); ?> Invoice(s) Pending QC &rarr;</span>
                <?php endif; ?>
            </h2>
            <p class="rmrep-sub">Chemical, mechanical &amp; deviation tracking</p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <a href="<?php echo base_url('index.php/Iso/qms_wire_receipt'); ?>" target="_blank" class="iso-link-btn" title="Open Printable Wire Receipt Record">&#128424; Wire Receipt</a>
            <a href="<?php echo base_url('index.php/Iso/qms_rm_test_record'); ?>" target="_blank" class="iso-link-btn" title="Open Printable RM Test Record">&#128424; RM Test Record</a>
            <a href="<?php echo base_url('index.php/Iso/qms_rm_nc_record'); ?>" target="_blank" class="iso-link-btn" title="Open Printable RM NC Record">&#128424; RM NC Record</a>
            <button type="button" class="rmrep-btn rmrep-btn-primary" onclick="showPage('Qc/rm_qc_add')"><i class="i-Add"></i> + New Incoming RM QC</button>
            <button type="button" class="rmrep-btn rmrep-btn-danger" onclick="showPage('Qc/rm_reject_list')"><i class="i-Remove-Basket"></i> Rejected RM &amp; Return</button>
            <button type="button" class="rmrep-btn" onclick="showPage('Store/list_stock')"><i class="i-Box-Full"></i> Store RM Stock</button>
            <button type="button" class="rmrep-btn" onclick="showPage('Welcome/returns_dashboard')" style="border-color:#e37209;color:#e37209;">Returns Dashboard</button>
        </div>
    </div>

    <!-- Filters -->
    <div class="rmrep-filter">
        <form id="rmQcFilterForm" onsubmit="return loadRmQcReport();">
            <div class="row align-items-end" style="row-gap:8px;">
                <div class="col-md-2">
                    <label class="rmrep-lbl">From Date</label>
                    <input type="date" name="from_date" id="rmf_from" class="rmrep-inp" value="<?php echo htmlspecialchars($filters['from_date']); ?>">
                </div>
                <div class="col-md-2">
                    <label class="rmrep-lbl">To Date</label>
                    <input type="date" name="to_date" id="rmf_to" class="rmrep-inp" value="<?php echo htmlspecialchars($filters['to_date']); ?>">
                </div>
                <div class="col-md-2">
                    <label class="rmrep-lbl">Supplier</label>
                    <select name="supplier_id" id="rmf_sup" class="rmrep-inp">
                        <option value="0">All Suppliers</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo intval($s['id']); ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="rmrep-lbl">RM Product</label>
                    <select name="product_id" id="rmf_prod" class="rmrep-inp">
                        <option value="0">All RM Wires</option>
                        <?php foreach ($rm_products as $p): ?>
                            <option value="<?php echo intval($p['product_id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="rmrep-lbl">Decision Filter</label>
                    <select name="decision" id="rmf_dec" class="rmrep-inp">
                        <option value="">All Inspections</option>
                        <option value="Deviation">Has Deviation Coils</option>
                        <option value="Reject">Has Rejected Coils</option>
                        <option value="Pass">100% Pass Only</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="rmrep-lbl">Search (QC/Inv/TC/Heat)</label>
                    <div style="display:flex;gap:5px;">
                        <input type="text" name="q" id="rmf_q" class="rmrep-inp" placeholder="Search...">
                        <button type="submit" class="rmrep-btn rmrep-btn-primary" style="height:34px;padding:0 12px;">Go</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div id="rmQcReportContainer">
        <?php $this->load->view('qc/rm/show_table', array('batches' => $batches, 'summary' => $summary)); ?>
    </div>
</div>

<script>
(function(){
    var URL_LIST   = "<?php echo site_url('Qc/rm_qc_list'); ?>";
    var URL_FAIL   = "<?php echo site_url('Qc/rm_fail_deviation_coil'); ?>";
    var URL_DELETE = "<?php echo site_url('Qc/rm_qc_delete'); ?>";

    window.loadRmQcReport = function() {
        var qs = $('#rmQcFilterForm').serialize() + '&search1=1';
        $('#rmQcReportContainer').css('opacity', '0.5');
        $.post(URL_LIST, qs, function(html){
            $('#rmQcReportContainer').html(html).css('opacity', '1');
        });
        return false;
    };

    window.failDeviationCoil = function(coilId, coilNo, wtKg) {
        var reason = prompt('Mark Deviation Coil "' + coilNo + '" (' + wtKg + ' Kg) as REJECTED?\n\nThis will REVERSE ' + wtKg + ' Kg from Store Stock and move it to Rejected RM Return report.\n\nEnter failure reason:', 'Failed during wire winding/stranding run (was under Deviation)');
        if (reason === null) return;
        $.post(URL_FAIL, { coil_id: coilId, reason: reason }, function(res){
            if (res && res.status === 'success') {
                alert(res.message);
                loadRmQcReport();
            } else {
                alert((res && res.message) ? res.message : 'Unable to mark coil failed.');
            }
        }, 'json');
    };

    window.deleteRmQcBatch = function(id, qcNo) {
        if (!confirm('Delete Incoming RM QC "' + qcNo + '"?\nAny posted Store Stock for this batch will be automatically reversed.')) return;
        $.post(URL_DELETE, { id: id }, function(res){
            if (res && res.status === 'success') {
                alert(res.message);
                loadRmQcReport();
            } else {
                alert((res && res.message) ? res.message : 'Delete failed.');
            }
        }, 'json');
    };
})();
</script>
