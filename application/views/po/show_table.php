<?php
    $emp_id = $this->session->userdata('login_emp_id');

    $po_count = is_array($res2) ? count($res2) : 0;
    $sum_taxable = 0.00;
    $sum_gst = 0.00;
    $sum_grand = 0.00;
    $cnt_pending = 0;
    $cnt_approved = 0;
    $cnt_sent = 0;
    $cnt_rejected = 0;
    $cnt_unsent_or_missing_del = 0;
    $po_ids_for_items = array();

    if (!empty($res2)) {
        foreach ($res2 as $row_k) {
            if (!empty($row_k['po_id'])) {
                $po_ids_for_items[] = (int)$row_k['po_id'];
            }
            $sum_taxable += isset($row_k['total']) ? floatval($row_k['total']) : 0;
            $sum_gst += isset($row_k['gstcharge']) ? floatval($row_k['gstcharge']) : 0;
            $sum_grand += isset($row_k['grandtotal']) ? floatval($row_k['grandtotal']) : 0;
            $st_k = isset($row_k['stage']) ? (int)$row_k['stage'] : 1;
            $no_exp_k = (empty($row_k['expected_delivery_date']) || $row_k['expected_delivery_date'] === '0000-00-00');
            if ($st_k === 4 || ($st_k !== 3 && $no_exp_k)) {
                $cnt_unsent_or_missing_del++;
            }
            if (in_array($st_k, array(1, 2, 11), true)) {
                $cnt_pending++;
            } elseif ($st_k === 4) {
                $cnt_approved++;
            } elseif ($st_k >= 5) {
                $cnt_sent++;
            } elseif ($st_k === 3) {
                $cnt_rejected++;
            }
        }
    }
    $po_items_map = !empty($po_ids_for_items) ? $this->Pomodel->get_po_items_grouped_by_po_ids($po_ids_for_items) : array();
    $po_qc_summary = !empty($po_ids_for_items) ? $this->Pomodel->get_po_qc_receipt_summary_map($po_ids_for_items) : array('by_po' => array(), 'by_item' => array());
    $po_qc_by_po   = isset($po_qc_summary['by_po']) ? $po_qc_summary['by_po'] : array();
    $po_qc_by_item = isset($po_qc_summary['by_item']) ? $po_qc_summary['by_item'] : array();
?>

<style>
    .po-kpi-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 16px;
    }
    .po-kpi-box {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 6px;
        padding: 10px 16px;
        min-width: 150px;
        flex: 1;
    }
    .po-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .po-kpi-val {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--erp-text-strong);
        margin-top: 2px;
    }
    .po-kpi-sub {
        font-size: 0.74rem;
        color: var(--erp-text-muted);
        margin-top: 2px;
    }
    .po-report-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .po-report-table th {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-color: var(--erp-border-strong) !important;
        font-size: 0.76rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 10px 10px !important;
        white-space: nowrap;
    }
    .po-report-table td {
        border-color: var(--erp-border) !important;
        padding: 9px 10px !important;
        vertical-align: middle !important;
        font-size: 0.85rem;
    }
    .po-report-table tbody tr:hover td {
        background-color: var(--erp-row-hover) !important;
    }
    .po-report-table tbody tr.po-row-qc-pend > td {
        background-color: rgba(245, 158, 11, 0.11) !important;
    }
    .po-report-table tbody tr.po-row-qc-pend > td:first-child {
        border-left: 4px solid #f59e0b !important;
    }
    .po-report-table tbody tr.po-row-unsent > td {
        background-color: rgba(217, 119, 6, 0.08) !important;
    }
    .po-report-table tbody tr.po-row-unsent > td:first-child {
        border-left: 4px solid #d97706 !important;
    }
    .po-warn-badge {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 4px;
        font-size: 0.69rem !important;
        font-weight: 800 !important;
        line-height: 1.3;
        white-space: nowrap;
        background-color: rgba(245, 158, 11, 0.18);
        color: #b45309 !important;
        border: 1px solid #f59e0b;
    }
    html[data-theme="dark"] .po-warn-badge {
        background-color: rgba(245, 158, 11, 0.22);
        color: #fbbf24 !important;
        border-color: rgba(251, 191, 36, 0.55);
    }
    .po-report-table tfoot td {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-top: 2px solid #e37209 !important;
        font-weight: 700;
        font-size: 0.9rem;
    }
    .po-type-rm { background-color: #2563eb !important; color: #ffffff !important; }
    .po-type-con { background-color: #d97706 !important; color: #ffffff !important; }
    .po-type-fg { background-color: #059669 !important; color: #ffffff !important; }
    .po-type-other { background-color: #52525b !important; color: #ffffff !important; }

    .po-status-pill {
        display: inline-block;
        font-size: 0.76rem !important;
        font-weight: 700 !important;
        padding: 4px 9px !important;
        border-radius: 5px;
        line-height: 1.25;
        letter-spacing: 0.2px;
        white-space: nowrap;
    }
    .po-status-wait {
        background-color: rgba(245, 158, 11, 0.18);
        color: var(--erp-amber) !important;
        border: 1px solid #f59e0b;
    }
    .po-status-approved {
        background-color: rgba(34, 197, 94, 0.18);
        color: var(--erp-green) !important;
        border: 1px solid #22c55e;
    }
    .po-status-sent {
        background-color: rgba(14, 165, 233, 0.18);
        color: var(--erp-cyan-bright) !important;
        border: 1px solid #0ea5e9;
    }
    .po-status-rejected {
        background-color: rgba(239, 68, 68, 0.18);
        color: var(--erp-red) !important;
        border: 1px solid #ef4444;
    }
    .po-status-done {
        background-color: rgba(34, 197, 94, 0.18);
        color: var(--erp-green) !important;
        border: 1px solid #22c55e;
    }
    .po-status-partial {
        background-color: rgba(245, 158, 11, 0.18);
        color: var(--erp-amber) !important;
        border: 1px solid #f59e0b;
    }
    .po-status-pending {
        background-color: var(--erp-surface-2);
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong);
    }

    /* Action buttons matched cleanly to Dispatch/dispatch_list soft-outlined grid */
    .po-act-wrap {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 3px;
        min-width: 198px;
        align-items: center;
    }
    .po-act-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 3px 6px;
        height: 24px;
        border-radius: 5px;
        font-size: 10.5px;
        font-weight: 700;
        text-decoration: none !important;
        background: transparent;
        border: 1px solid var(--erp-border-strong);
        color: var(--erp-text-strong) !important;
        cursor: pointer;
        white-space: nowrap;
        line-height: 1;
        transition: all 0.14s ease;
    }
    .po-act-btn:hover { transform: translateY(-0.5px); filter: brightness(0.95); }
    .po-btn-action  { grid-column: 1 / -1; background: rgba(227,114,9,0.12); border-color: rgba(227,114,9,0.55); color: #c25e00 !important; }
    .po-btn-send    { grid-column: 1 / -1; background: rgba(2,132,199,0.12); border-color: rgba(2,132,199,0.5); color: #0369a1 !important; }
    .po-btn-print   { background: var(--erp-surface-2); border-color: var(--erp-border-strong); color: var(--erp-text-strong) !important; }
    .po-btn-call    { background: rgba(37,99,235,0.10); border-color: rgba(37,99,235,0.45); color: #1d4ed8 !important; }
    .po-btn-wa      { background: rgba(22,163,74,0.10); border-color: rgba(22,163,74,0.45); color: #15803d !important; }
    .po-btn-mail    { background: rgba(14,165,233,0.12); border-color: rgba(14,165,233,0.48); color: #0284c7 !important; }
    .po-btn-edit    { background: rgba(217,119,6,0.10); border-color: rgba(217,119,6,0.45); color: #b45309 !important; }
    html[data-theme="dark"] .po-btn-action { color: #fb923c !important; }
    html[data-theme="dark"] .po-btn-send   { color: #38bdf8 !important; }
    html[data-theme="dark"] .po-btn-call   { color: #60a5fa !important; }
    html[data-theme="dark"] .po-btn-wa     { color: #4ade80 !important; }
    html[data-theme="dark"] .po-btn-mail   { color: #38bdf8 !important; }
    html[data-theme="dark"] .po-btn-edit   { color: #fbbf24 !important; }

    .po-items-toggle-btn {
        background-color: var(--erp-surface-2);
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong);
        border-radius: 5px;
        padding: 4px 10px;
        font-size: 0.76rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .po-items-toggle-btn:hover, .po-items-toggle-btn.active {
        background-color: #e37209;
        border-color: #e37209;
        color: #ffffff !important;
    }
    .po-item-detail-row > td {
        background-color: var(--erp-surface) !important;
        padding: 10px 14px !important;
        border-left: 3px solid #e37209 !important;
    }
    .po-item-subtable {
        width: 100%;
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .po-item-subtable th {
        background-color: var(--erp-surface-2) !important;
        color: #e37209 !important;
        border: 1px solid var(--erp-border-strong) !important;
        padding: 6px 8px !important;
        font-size: 0.71rem !important;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .po-item-subtable td {
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.8rem !important;
        color: var(--erp-text) !important;
        vertical-align: middle !important;
    }
</style>

<div class="po-kpi-strip">
    <div class="po-kpi-box">
        <div class="po-kpi-label">Total POs</div>
        <div class="po-kpi-val"><?php echo $po_count; ?></div>
        <div class="po-kpi-sub">
            <span style="color: var(--erp-amber);"><?php echo $cnt_pending; ?> Pending</span> &bull;
            <span style="color: var(--erp-green);"><?php echo $cnt_approved; ?> Approved</span> &bull;
            <span style="color: var(--erp-cyan-bright);"><?php echo $cnt_sent; ?> Sent</span> &bull;
            <span style="color: var(--erp-red);"><?php echo $cnt_rejected; ?> Rejected</span>
            <?php if ($cnt_unsent_or_missing_del > 0): ?>
                <br><span style="color: #d97706; font-weight: 700;">⚠ <?php echo $cnt_unsent_or_missing_del; ?> Unsent / Missing Delivery Date</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="po-kpi-box" style="border-left-color: #38bdf8;">
        <div class="po-kpi-label">Taxable Value</div>
        <div class="po-kpi-val">₹<?php echo number_format($sum_taxable, 2); ?></div>
    </div>
    <div class="po-kpi-box" style="border-left-color: #fbbf24;">
        <div class="po-kpi-label">Total GST</div>
        <div class="po-kpi-val" style="color: var(--erp-amber);">₹<?php echo number_format($sum_gst, 2); ?></div>
    </div>
    <div class="po-kpi-box" style="border-left-color: #22c55e;">
        <div class="po-kpi-label">Grand Total</div>
        <div class="po-kpi-val" style="color: var(--erp-green);">₹<?php echo number_format($sum_grand, 2); ?></div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-bordered table-sm po-report-table" id="printed_table">
        <thead>
            <tr>
                <th class="text-center" style="width: 42px;">#</th>
                <th>PO Date / Validity</th>
                <th>PO No.</th>
                <th class="text-center">Type</th>
                <th>Supplier</th>
                <th class="text-center">Items</th>
                <th>Order By / Dept</th>
                <th class="text-right">Taxable (₹)</th>
                <th class="text-right">GST (₹)</th>
                <th class="text-right">Grand Total (₹)</th>
                <th class="text-center">Status</th>
                <th class="text-center" style="min-width: 220px;">Action &amp; Contact</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($res2)): ?>
            <tr>
                <td colspan="12" class="text-center py-4" style="color: var(--erp-text-muted);">
                    No Purchase Orders found for this filter.
                </td>
            </tr>
        <?php else: ?>
            <?php
            $i = 1;
            foreach ($res2 as $r)
            {
                $po_id = isset($r['po_id']) ? (int)$r['po_id'] : 0;
                $po_no = isset($r['po_no']) ? (string)$r['po_no'] : '';
                $po_no_js = htmlspecialchars($po_no, ENT_QUOTES, 'UTF-8');
                $po_stage = isset($r['stage']) ? (int)$r['stage'] : 1;
                $is_disabled = (isset($r['invoice_entry_disable']) && $r['invoice_entry_disable'] == 1);
                $po_type = isset($r['po_type']) ? trim($r['po_type']) : '';
                $supplier_name = isset($r['sname']) ? (string)$r['sname'] : '';
                $supplier_tel = isset($r['supplier_tel']) ? trim((string)$r['supplier_tel']) : '';
                $supplier_email = isset($r['supplier_email']) ? trim((string)$r['supplier_email']) : '';
                $po_date_dmy = !empty($r['po_date']) ? $this->Base->change_date_dmy($r['po_date']) : '-';
                $grand_amt = isset($r['grandtotal']) ? floatval($r['grandtotal']) : 0.0;
                $rec_item = !empty($r['rec_item']) ? (int)$r['rec_item'] : 0;
                $tot_item = !empty($r['total_item']) ? (int)$r['total_item'] : 0;

                // Build Call / WhatsApp / Email URLs (matching Po/po_product_status)
                $tel_digits = preg_replace('/[^0-9]/', '', $supplier_tel);
                if (strlen($tel_digits) === 10) {
                    $tel_digits = '91' . $tel_digits;
                }
                $wa_msg = "Hello {$supplier_name},\n*Purchase Order - PO No: {$po_no}* (Date: {$po_date_dmy})\nTotal Amount: Rs. " . number_format($grand_amt, 2) . "\nKindly confirm receipt & share dispatch schedule.\n- MetalCore Industries";
                $wa_url = ($tel_digits !== '') ? ("https://api.whatsapp.com/send?phone={$tel_digits}&text=" . urlencode($wa_msg)) : '';
                $mail_url = ($supplier_email !== '') ? ("mailto:{$supplier_email}?subject=" . rawurlencode("Purchase Order #{$po_no} - MetalCore Industries") . "&body=" . rawurlencode($wa_msg)) : '';
                $print_url = base_url('index.php/Welcome/print_po/' . $po_id);
                $po_qinfo = isset($po_qc_by_po[$po_id]) ? $po_qc_by_po[$po_id] : null;
                $po_pend_qc_qty = !empty($po_qinfo) ? floatval($po_qinfo['pending_qc_qty']) : 0.0;
                $po_app_qc_qty  = !empty($po_qinfo) ? floatval($po_qinfo['approved_qty']) : 0.0;
                $po_inv_qty     = !empty($po_qinfo) ? floatval($po_qinfo['invoiced_qty']) : 0.0;
                $po_first_pqc_det = !empty($po_qinfo) ? intval($po_qinfo['first_pending_det_id']) : 0;
                $po_has_pend_qc = ($po_pend_qc_qty > 0);
                $is_missing_exp_del = ($po_stage !== 3 && (empty($r['expected_delivery_date']) || $r['expected_delivery_date'] === '0000-00-00'));
                $is_unsent_approved = ($po_stage === 4);
                $row_cls_arr = array();
                if ($po_has_pend_qc) $row_cls_arr[] = 'po-row-qc-pend';
                elseif ($is_unsent_approved) $row_cls_arr[] = 'po-row-unsent';
                ?>
                <tr class="<?php echo implode(' ', $row_cls_arr); ?>" <?php if ($is_disabled) echo 'style="opacity: 0.75;" title="PO DISABLED"'; elseif ($po_has_pend_qc) echo 'title="Incoming RM QC Pending for ' . number_format($po_pend_qc_qty, 2) . ' Kg"'; elseif ($is_unsent_approved) echo 'title="Approved PO not yet sent to supplier"'; ?>>
                    <td class="text-center" style="color: var(--erp-text-muted);">
                        <?php echo $i; ?>.
                        <?php if (isset($r['text_edited']) && $r['text_edited'] == 1): ?>
                            <br><span class="badge badge-info" style="font-size: 0.65rem;">Edited</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php echo $po_date_dmy; ?></div>
                        <?php if (!empty($r['po_validity']) && $r['po_validity'] !== '0000-00-00'): ?>
                            <small style="color: var(--erp-text-muted);">Valid: <?php echo $this->Base->change_date_dmy($r['po_validity']); ?></small>
                        <?php endif; ?>
                        <?php if (!empty($r['expected_delivery_date']) && $r['expected_delivery_date'] !== '0000-00-00'): ?>
                            <br><small style="color: var(--erp-cyan-bright); font-weight:600;">Del: <?php echo $this->Base->change_date_dmy($r['expected_delivery_date']); ?></small>
                        <?php elseif ($is_missing_exp_del): ?>
                            <div style="margin-top:3px;"><span class="po-warn-badge" title="Expected delivery date not filled on this PO">⚠ Exp. Delivery Missing</span></div>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <span style="font-family: monospace; color: #e37209; font-weight: 700; font-size: 0.92rem;"><?php echo $po_no_js; ?></span>
                        <?php if ($tot_item > 0): ?>
                            <br><small style="color: var(--erp-text-muted);"><?php echo $tot_item; ?> item<?php echo ($tot_item > 1 ? 's' : ''); ?></small>
                        <?php endif; ?>
                        <?php if (!empty($r['indent_ref'])): ?>
                            <br><a href="javascript:void(0)" onclick="showPage('Commercial/procurement')" class="badge badge-info" style="font-size:0.68rem; margin-top:2px;">Indent: <?php echo htmlspecialchars($r['indent_ref'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php endif; ?>
                        <?php if (!empty($r['quotation_ref'])): ?>
                            <br><span class="badge badge-success" style="font-size:0.68rem; margin-top:2px;">Ref: <?php echo htmlspecialchars($r['quotation_ref'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <?php
                        if ($po_type === 'RM') {
                            echo '<span class="badge po-type-rm" style="padding: 4px 8px;">RM</span>';
                        } elseif ($po_type === 'Consumable') {
                            echo '<span class="badge po-type-con" style="padding: 4px 8px;">Consumable</span>';
                        } elseif ($po_type === 'FG') {
                            echo '<span class="badge po-type-fg" style="padding: 4px 8px;">FG</span>';
                        } elseif ($po_type !== '') {
                            echo '<span class="badge po-type-other" style="padding: 4px 8px;">' . htmlspecialchars($po_type, ENT_QUOTES, 'UTF-8') . '</span>';
                        } else {
                            echo '<span style="color: var(--erp-text-muted);">-</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php echo htmlspecialchars($supplier_name, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($r['gst_type'])): ?>
                            <small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($r['gst_type'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-center" style="white-space: nowrap;">
                        <?php $row_items = isset($po_items_map[$po_id]) ? $po_items_map[$po_id] : array(); ?>
                        <button type="button" class="po-items-toggle-btn" id="po_items_btn_<?php echo $po_id; ?>" onclick="togglePoListItems(<?php echo $po_id; ?>)" title="Click to view PO item details">
                            📦 Items (<?php echo count($row_items); ?>) <span class="po-arrow">▾</span>
                        </button>
                    </td>
                    <td>
                        <div><?php echo !empty($r['order_by']) ? htmlspecialchars($r['order_by'], ENT_QUOTES, 'UTF-8') : '-'; ?></div>
                        <?php if (!empty($r['department'])): ?>
                            <small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($r['department'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-right" style="white-space: nowrap; color: var(--erp-text);">
                        <?php echo '₹' . number_format(isset($r['total']) ? floatval($r['total']) : 0, 2); ?>
                    </td>
                    <td class="text-right" style="white-space: nowrap; color: var(--erp-amber);">
                        <?php echo '₹' . number_format(isset($r['gstcharge']) ? floatval($r['gstcharge']) : 0, 2); ?>
                    </td>
                    <td class="text-right font-weight-bold" style="white-space: nowrap; color: var(--erp-green);">
                        <?php echo '₹' . number_format($grand_amt, 2); ?>
                    </td>

                    <!-- Unified Status Column -->
                    <td class="text-center">
                        <?php if (in_array($po_stage, array(1, 2, 11), true)): ?>
                            <span class="po-status-pill po-status-wait">⏳ Pending<?php echo ($po_stage === 2) ? ' (GM)' : (($po_stage === 1) ? ' (Dept)' : ''); ?></span>
                        <?php elseif ($po_stage === 4): ?>
                            <span class="po-status-pill po-status-approved">✅ Approved</span>
                            <div style="margin-top:4px;">
                                <span class="po-warn-badge" title="PO is Approved (Stage 4) but has not been sent/emailed to supplier yet">⚠ Unsent to Supplier</span>
                            </div>
                            <?php if ($rec_item > 0 || $po_inv_qty > 0):
                                $rec_cls4 = ($tot_item > 0 && $rec_item >= $tot_item) ? 'po-status-done' : 'po-status-partial';
                            ?>
                                <div style="margin-top:4px;">
                                    <span class="po-status-pill <?php echo $rec_cls4; ?>" style="font-size: 0.69rem !important; padding: 2px 6px !important; cursor:pointer;" onclick="togglePoListItems(<?php echo $po_id; ?>)">Rec: <?php echo $rec_item; ?>/<?php echo $tot_item; ?> ▾</span>
                                </div>
                            <?php endif; ?>
                            <?php if ($po_has_pend_qc): ?>
                                <div style="margin-top:4px;">
                                    <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Qc/rm_qc_add/0/' . $po_first_pqc_det); ?>" class="po-status-pill po-status-wait" style="font-size: 0.68rem !important; padding: 2px 6px !important; text-decoration:none;" title="RM Invoice received at gate, waiting for Incoming RM QC approval">
                                        ⏳ QC Pend: <?php echo number_format($po_pend_qc_qty, 2); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($po_stage >= 5): ?>
                            <span class="po-status-pill po-status-approved">✅ Approved</span>
                            <?php
                                $rec_cls = ($tot_item > 0 && $rec_item >= $tot_item) ? 'po-status-done' : (($rec_item > 0) ? 'po-status-partial' : 'po-status-pending');
                            ?>
                            <div style="margin-top:4px;">
                                <span class="po-status-pill <?php echo $rec_cls; ?>" style="font-size: 0.69rem !important; padding: 2px 6px !important; cursor:pointer;" onclick="togglePoListItems(<?php echo $po_id; ?>)" title="Click to view item-wise received details">Rec: <?php echo $rec_item; ?>/<?php echo $tot_item; ?> ▾</span>
                            </div>
                            <?php if ($po_has_pend_qc): ?>
                                <div style="margin-top:4px;">
                                    <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Qc/rm_qc_add/0/' . $po_first_pqc_det); ?>" class="po-status-pill po-status-wait" style="font-size: 0.68rem !important; padding: 2px 6px !important; text-decoration:none;" title="RM Invoice received at gate, waiting for Incoming RM QC approval">
                                        ⏳ QC Pend: <?php echo number_format($po_pend_qc_qty, 2); ?>
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($po_stage === 3): ?>
                            <span class="po-status-pill po-status-rejected">❌ Rejected</span>
                            <?php if (!empty($r['comment'])): ?>
                                <div style="font-size: 0.72rem; color: var(--erp-red); margin-top: 3px; max-width: 150px; margin-left: auto; margin-right: auto; white-space: normal;">
                                    <?php echo htmlspecialchars($r['comment'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>

                    <!-- Unified Action & Contact Column -->
                    <td class="text-center">
                        <?php if ($po_stage >= 5):
                            $sent_ts_raw = !empty($r['last_mail_sent_at']) ? trim((string)$r['last_mail_sent_at']) : '';
                            $sent_dt_raw = (!empty($r['mail_send_date']) && $r['mail_send_date'] !== '0000-00-00' && $r['mail_send_date'] !== '0000-00-00 00:00:00') ? trim((string)$r['mail_send_date']) : '';
                            if ($sent_ts_raw !== '') {
                                $sent_dt_fmt = date('d-m-Y h:i A', strtotime($sent_ts_raw));
                            } elseif ($sent_dt_raw !== '') {
                                $sent_dt_fmt = (strlen($sent_dt_raw) > 10) ? date('d-m-Y h:i A', strtotime($sent_dt_raw)) : date('d-m-Y', strtotime($sent_dt_raw));
                            } else {
                                $sent_dt_fmt = '';
                            }
                        ?>
                            <div style="margin-bottom: 5px;">
                                <span class="po-status-pill po-status-sent" style="font-size: 0.72rem !important; padding: 3px 8px !important;">
                                    📨 Sent<?php if ($sent_dt_fmt !== '') echo ' • ' . htmlspecialchars($sent_dt_fmt, ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                        <div class="po-act-wrap">
                            <?php if (in_array($po_stage, array(1, 2, 11), true)): ?>
                                <!-- Pending: Open full PO review & Approve/Reject page in new tab -->
                                <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Po/po_action/' . $po_id); ?>" class="po-act-btn po-btn-action" title="Open PO Action (Approve / Reject) in new tab">
                                    ⚡ Action
                                </a>
                            <?php elseif ($po_stage === 4): ?>
                                <!-- Approved: Next Step Send to Supplier (opens Email Modal with full PO) -->
                                <button type="button" class="po-act-btn po-btn-send" onclick="openPoSendEmailModal(<?php echo $po_id; ?>)" title="Preview & Send PO Email to Supplier">
                                    📤 Send to Supplier
                                </button>
                            <?php endif; ?>

                            <?php if ($po_stage >= 4): ?>
                                <a target="_blank" href="<?php echo $print_url; ?>" class="po-act-btn po-btn-print" title="Print PO">
                                    🖨 Print
                                </a>
                                <?php if ($supplier_tel !== ''): ?>
                                    <a href="tel:<?php echo htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'); ?>" class="po-act-btn po-btn-call" title="Call <?php echo htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'); ?>">
                                        📞 Call
                                    </a>
                                    <a href="<?php echo $wa_url; ?>" target="_blank" class="po-act-btn po-btn-wa" title="WhatsApp Supplier">
                                        💬 WA
                                    </a>
                                <?php endif; ?>
                                <button type="button" class="po-act-btn po-btn-mail" onclick="openPoSendEmailModal(<?php echo $po_id; ?>)" title="Send / Resend PO Email to Supplier">
                                    ✉ Mail
                                </button>
                            <?php else: ?>
                                <a target="_blank" href="<?php echo $print_url; ?>" class="po-act-btn po-btn-print" title="Preview / Print PO">
                                    🖨 Print
                                </a>
                            <?php endif; ?>

                            <?php if (!$is_disabled): ?>
                                <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Po/add/' . $po_id); ?>" class="po-act-btn po-btn-edit" title="Edit PO">
                                    <i class="nav-icon i-Pen-2"></i>
                                </a>
                            <?php else: ?>
                                <span class="badge badge-danger">Disabled</span>
                            <?php endif; ?>
                            <?php if ($po_stage >= 4): ?>
                                <a target="_blank" href="<?php echo base_url('index.php/Po/po_tracking_print/' . $po_id); ?>" class="po-act-btn" style="border-color:rgba(227,114,9,0.55); color:#e37209 !important;" title="Open Printable PO Item, Invoice Receipt &amp; Incoming RM QC Status Sheet (Next Tab)">
                                    📋 Status Print
                                </a>
                                <a href="javascript:void(0)" onclick="showPage('Po/invoice_list')" class="po-act-btn" style="border-color:rgba(56,189,248,0.5); color:#0284c7 !important;" title="Open Connected GRN / Purchase Invoices">
                                    📥 GRN
                                </a>
                                <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode($po_no)); ?>" class="po-act-btn" style="border-color:rgba(99,102,241,0.5); color:#6366f1 !important;" title="Trace PO -> GRN -> RM QC -> Production -> Dispatch">
                                    🔗 Trace
                                </a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>

                <!-- Expandable PO Item Details Drawer -->
                <tr class="po-item-detail-row" id="po_list_items_<?php echo $po_id; ?>" style="display:none;">
                    <td colspan="12">
                        <?php if (empty($row_items)): ?>
                            <div class="text-center py-2" style="color: var(--erp-text-muted); font-size: 0.82rem;">No line items found for PO #<?php echo $po_no_js; ?>.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="po-item-subtable">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width:36px;">#</th>
                                            <th>Item / Product</th>
                                            <th class="text-center">HSN</th>
                                            <th class="text-right">Ordered Qty</th>
                                            <th class="text-center">Unit</th>
                                            <th class="text-right">Rate (₹)</th>
                                            <th class="text-right">Net Rate (₹)</th>
                                            <th class="text-right">Taxable (₹)</th>
                                            <th class="text-right">GST (₹)</th>
                                            <th class="text-right">QC Approved (Store)</th>
                                            <th class="text-right">Pending RM QC</th>
                                            <th class="text-right">Balance PO</th>
                                            <th class="text-center">Item Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                        $it_idx = 1;
                                        foreach ($row_items as $it):
                                            $it_pid = intval($it['product_id'] ?? 0);
                                            $it_ord = floatval($it['qunt'] ?? 0);
                                            $it_qinfo = isset($po_qc_by_item[$po_id . ':' . $it_pid]) ? $po_qc_by_item[$po_id . ':' . $it_pid] : null;
                                            $it_inv  = $it_qinfo ? floatval($it_qinfo['invoiced_qty']) : floatval($it['rev_qunt'] ?? 0);
                                            $it_app  = $it_qinfo ? floatval($it_qinfo['approved_qty']) : floatval($it['rev_qunt'] ?? 0);
                                            $it_pqc  = $it_qinfo ? floatval($it_qinfo['pending_qc_qty']) : 0.0;
                                            $it_rej  = $it_qinfo ? floatval($it_qinfo['rejected_qty']) : 0.0;
                                            $it_pdet = $it_qinfo ? intval($it_qinfo['first_pending_det_id']) : 0;
                                            $it_pend = max(0, $it_ord - $it_inv);
                                            $it_rate = floatval($it['rate'] ?? 0);
                                            $it_net = ($it['net'] !== '' && $it['net'] !== null) ? floatval($it['net']) : $it_rate;
                                            $it_amt = floatval($it['amount'] ?? 0);
                                            $it_gst = floatval($it['itemgstrs'] ?? 0);
                                            $it_done = ($it_ord > 0 && $it_inv >= $it_ord && $it_pqc <= 0) || ((int)($it['item_stage'] ?? 0) === 1 && $it_pqc <= 0);
                                            $it_part = (!$it_done && ($it_inv > 0 || $it_pqc > 0));
                                    ?>
                                        <tr>
                                            <td class="text-center" style="color: var(--erp-text-muted) !important;"><?php echo $it_idx++; ?>.</td>
                                            <td>
                                                <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($it['pname'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php if (!empty($it['goodsdetails'])): ?>
                                                    <br><small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($it['goodsdetails'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center" style="font-family:monospace;"><?php echo !empty($it['hsn']) ? htmlspecialchars($it['hsn'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-text-strong) !important;"><?php echo number_format($it_ord, 2); ?></td>
                                            <td class="text-center"><?php echo !empty($it['uname']) ? htmlspecialchars($it['uname'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-right">₹<?php echo number_format($it_rate, 2); ?></td>
                                            <td class="text-right">₹<?php echo number_format($it_net, 2); ?></td>
                                            <td class="text-right font-weight-bold">₹<?php echo number_format($it_amt, 2); ?></td>
                                            <td class="text-right" style="color: var(--erp-amber) !important;">₹<?php echo number_format($it_gst, 2); ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-green) !important;">
                                                <?php echo number_format($it_app, 2); ?>
                                                <?php if ($it_rej > 0): ?>
                                                    <br><small style="color: var(--erp-red);">Rej: <?php echo number_format($it_rej, 2); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right font-weight-bold" style="color: <?php echo ($it_pqc > 0) ? 'var(--erp-amber)' : 'var(--erp-text-muted)'; ?> !important;">
                                                <?php if ($it_pqc > 0): ?>
                                                    <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Qc/rm_qc_add/0/' . $it_pdet); ?>" class="po-status-pill po-status-wait" style="font-size:0.7rem !important; padding:2px 6px !important; text-decoration:none;" title="Pending Incoming RM QC — click to test">
                                                        ⏳ <?php echo number_format($it_pqc, 2); ?>
                                                    </a>
                                                <?php else: ?>
                                                    0.00
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right font-weight-bold" style="color: <?php echo ($it_pend > 0) ? 'var(--erp-red)' : 'var(--erp-green)'; ?> !important;"><?php echo number_format($it_pend, 2); ?></td>
                                            <td class="text-center">
                                                <?php if ($it_pqc > 0): ?>
                                                    <span class="po-status-pill po-status-wait" style="font-size:0.7rem !important; padding:2px 7px !important;">⏳ QC Pending</span>
                                                <?php elseif ($it_done): ?>
                                                    <span class="po-status-pill po-status-done" style="font-size:0.7rem !important; padding:2px 7px !important;">✓ Received</span>
                                                <?php elseif ($it_part): ?>
                                                    <span class="po-status-pill po-status-partial" style="font-size:0.7rem !important; padding:2px 7px !important;">Partial</span>
                                                <?php else: ?>
                                                    <span class="po-status-pill po-status-pending" style="font-size:0.7rem !important; padding:2px 7px !important;">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php
                $i++;
            }
            ?>
        <?php endif; ?>
        </tbody>
        <?php if (!empty($res2)): ?>
        <tfoot>
            <tr>
                <td colspan="7" class="text-right">Total (<?php echo $po_count; ?> POs):</td>
                <td class="text-right">₹<?php echo number_format($sum_taxable, 2); ?></td>
                <td class="text-right" style="color: var(--erp-amber) !important;">₹<?php echo number_format($sum_gst, 2); ?></td>
                <td class="text-right" style="color: var(--erp-green) !important;">₹<?php echo number_format($sum_grand, 2); ?></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>

<script>
window.togglePoListItems = function(poId) {
    var $row = $('#po_list_items_' + poId);
    var $btn = $('#po_items_btn_' + poId);
    if ($row.is(':visible')) {
        $row.hide();
        $btn.removeClass('active').find('.po-arrow').text('▾');
    } else {
        $row.show();
        $btn.addClass('active').find('.po-arrow').text('▴');
    }
};
</script>
