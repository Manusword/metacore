<?php
    $items_map = isset($items_map) && is_array($items_map) ? $items_map : array();
    $inv_qc_map = isset($inv_qc_map) && is_array($inv_qc_map) ? $inv_qc_map : array('by_invoice'=>array(),'by_detail'=>array());
    $qc_by_inv = isset($inv_qc_map['by_invoice']) ? $inv_qc_map['by_invoice'] : array();
    $qc_by_det = isset($inv_qc_map['by_detail']) ? $inv_qc_map['by_detail'] : array();
    $filter_pid = isset($filter_product_id) ? (int)$filter_product_id : 0;
    $filter_ptxt = isset($filter_product_text) ? strtolower(trim($filter_product_text)) : '';
    $auto_expand = ($filter_pid > 0 || $filter_ptxt !== '');

    $inv_count = is_array($res2) ? count($res2) : 0;
    $sum_qty = 0.00;
    $sum_returned_qty = 0.00;
    $sum_returned_amt = 0.00;
    $sum_taxable = 0.00;
    $sum_ffc = 0.00;
    $sum_gst = 0.00;
    $sum_sgst = 0.00;
    $sum_cgst = 0.00;
    $sum_igst = 0.00;
    $sum_grand = 0.00;
    $total_line_items = 0;
    $sum_pend_rm_qc_invs = 0;
    $sum_pend_rm_qc_qty  = 0.00;
    $sum_incomplete_invs = 0;
    $inv_pend_qc_meta    = array();
    $inv_gap_meta        = array();

    if (!empty($res2)) {
        foreach ($res2 as $row_k) {
            $sum_qty += isset($row_k['amount_weight_sum']) ? floatval($row_k['amount_weight_sum']) : 0;
            $sum_taxable += isset($row_k['total']) ? floatval($row_k['total']) : 0;
            $sum_ffc += isset($row_k['ffc_charge']) ? floatval($row_k['ffc_charge']) : 0;
            $row_gst_tot = (isset($row_k['gstcharge']) ? floatval($row_k['gstcharge']) : 0) + (isset($row_k['ffc_gst_amt']) ? floatval($row_k['ffc_gst_amt']) : 0);
            $sum_gst += $row_gst_tot;
            $sum_sgst += isset($row_k['sgst_total']) ? floatval($row_k['sgst_total']) : 0;
            $sum_cgst += isset($row_k['cgst_total']) ? floatval($row_k['cgst_total']) : 0;
            $sum_igst += isset($row_k['igst_total']) ? floatval($row_k['igst_total']) : 0;
            $sum_grand += isset($row_k['grandtotal']) ? floatval($row_k['grandtotal']) : 0;
            $iid = $row_k['product_invoice_entry_id'];
            $p_qc_q = 0.0; $p_qc_cnt = 0; $first_p_det = 0;
            $miss_lot_cnt = 0; $has_rm_item_k = false;
            $is_active_k = (($row_k['status'] ?? 'Active') === 'Active');
            if (isset($items_map[$iid])) {
                $total_line_items += count($items_map[$iid]);
                if ($is_active_k) {
                    foreach ($items_map[$iid] as $it_k) {
                        $did_k = intval($it_k['details_id'] ?? 0);
                        $pt_k  = strtoupper(trim((string)($it_k['product_type'] ?? '')));
                        $is_rm_k = (intval($it_k['qc_check'] ?? 0) === 1 || in_array($pt_k, array('RM', 'RAW MATERIAL'), true));
                        if ($is_rm_k) {
                            $has_rm_item_k = true;
                            $lot_k = trim((string)($it_k['lotno'] ?? ''));
                            if (($lot_k === '' || $lot_k === '0') && !empty($qc_by_det[$did_k]['heat_no'])) {
                                $lot_k = trim((string)$qc_by_det[$did_k]['heat_no']);
                            }
                            if ($lot_k === '' || $lot_k === '0') {
                                $miss_lot_cnt++;
                            }
                        }
                        if ($is_rm_k && empty($qc_by_det[$did_k])) {
                            $p_qc_q += floatval($it_k['net'] ?? 0);
                            $p_qc_cnt++;
                            if ($first_p_det === 0) $first_p_det = $did_k;
                        }
                    }
                }
            }
            $miss_veh_k = ($is_active_k && trim((string)($row_k['vehicle_no'] ?? '')) === '');
            $miss_lr_k  = ($is_active_k && trim((string)($row_k['lr_no'] ?? '')) === '');
            $miss_ewb_k = ($is_active_k && floatval($row_k['grandtotal'] ?? 0) >= 50000 && trim((string)($row_k['eway_bill_no'] ?? '')) === '');
            $inv_gap_meta[$iid] = array(
                'miss_lot_cnt' => $miss_lot_cnt,
                'has_rm'       => $has_rm_item_k,
                'miss_veh'     => $miss_veh_k,
                'miss_lr'      => $miss_lr_k,
                'miss_ewb'     => $miss_ewb_k,
                'has_any_gap'  => ($miss_lot_cnt > 0 || $miss_veh_k || $miss_lr_k || $miss_ewb_k),
            );
            if ($miss_lot_cnt > 0 || $miss_veh_k || $miss_lr_k || $miss_ewb_k) {
                $sum_incomplete_invs++;
            }
            $inv_pend_qc_meta[$iid] = array('qty' => $p_qc_q, 'cnt' => $p_qc_cnt, 'first_det' => $first_p_det);
            if ($p_qc_cnt > 0) {
                $sum_pend_rm_qc_invs++;
                $sum_pend_rm_qc_qty += $p_qc_q;
            }
            if (isset($qc_by_inv[$iid])) {
                $sum_returned_qty += floatval($qc_by_inv[$iid]['returned_qty']);
                $sum_returned_amt += floatval($qc_by_inv[$iid]['returned_amt']);
            }
        }
    }
    $today_ymd = date('Y-m-d');
?>

<style>
    .inv-kpi-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 14px;
    }
    .inv-kpi-box {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 6px;
        padding: 10px 14px;
        min-width: 140px;
        flex: 1;
    }
    .inv-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .inv-kpi-val {
        font-size: 1.18rem;
        font-weight: 700;
        color: var(--erp-text-strong);
        margin-top: 2px;
    }
    .inv-kpi-sub {
        font-size: 0.72rem;
        color: var(--erp-text-muted);
        margin-top: 2px;
    }
    .inv-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }
    .inv-report-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .inv-report-table > thead > tr > th {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-color: var(--erp-border-strong) !important;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 10px 8px !important;
        white-space: nowrap;
    }
    .inv-report-table > tbody > tr.inv-main-row > td {
        border-color: var(--erp-border) !important;
        padding: 9px 8px !important;
        vertical-align: middle !important;
        font-size: 0.84rem;
    }
    .inv-report-table > tbody > tr.inv-main-row:hover > td {
        background-color: var(--erp-row-hover) !important;
    }
    .inv-report-table > tfoot > tr > th,
    .inv-report-table > tfoot > tr > td {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-top: 2px solid #e37209 !important;
        border-color: var(--erp-border-strong) !important;
        padding: 10px 8px !important;
        font-weight: 700;
        font-size: 0.88rem;
    }
    .inv-items-toggle-btn {
        background-color: var(--erp-surface-2) !important;
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
        border-radius: 5px;
        padding: 4px 10px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s ease;
    }
    .inv-items-toggle-btn:hover,
    .inv-items-toggle-btn.active {
        background-color: #e37209 !important;
        border-color: #e37209 !important;
        color: #ffffff !important;
    }
    .inv-items-detail-row > td {
        background-color: var(--erp-surface-alt) !important;
        padding: 12px 16px !important;
        border-color: var(--erp-border-strong) !important;
    }
    .inv-subtable {
        width: 100%;
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .inv-subtable th {
        background-color: var(--erp-surface-2) !important;
        color: #e37209 !important;
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.72rem;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .inv-subtable td {
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.81rem;
        color: var(--erp-text) !important;
        vertical-align: middle;
    }
    .inv-qc-b {
        display: inline-block; padding: 2px 6px; border-radius: 4px;
        font-size: 0.69rem; font-weight: 800; line-height: 1.3; margin: 1px; white-space: nowrap;
    }
    .inv-qc-ret  { background: rgba(15,118,110,0.14); color: #0f766e; border: 1px solid rgba(15,118,110,0.35); }
    .inv-qc-fail { background: rgba(220,38,38,0.14); color: #b91c1c; border: 1px solid rgba(220,38,38,0.35); }
    .inv-qc-pass { background: rgba(22,163,74,0.14); color: #15803d; }
    .inv-qc-dev  { background: rgba(217,119,6,0.16); color: #b45309; }
    .inv-qc-hold { background: rgba(227,114,9,0.15); color: #c25e00; }
    .inv-gap-red { background: rgba(220,38,38,0.15); color: #b91c1c; border: 1px solid rgba(220,38,38,0.45); }
    .inv-gap-amb { background: rgba(245,158,11,0.17); color: #b45309; border: 1px solid rgba(245,158,11,0.5); }
    .inv-row-qc-pend > td { background-color: rgba(245, 158, 11, 0.10) !important; }
    .inv-row-qc-pend > td:first-child { border-left: 4px solid #f59e0b !important; }
    .inv-row-data-gap > td { background-color: rgba(239, 68, 68, 0.06) !important; }
    .inv-row-data-gap > td:first-child { border-left: 4px solid #ef4444 !important; }
    html[data-theme="dark"] .inv-qc-ret  { color: #2dd4bf; }
    html[data-theme="dark"] .inv-qc-fail { color: #f87171; }
    html[data-theme="dark"] .inv-qc-pass { color: #4ade80; }
    html[data-theme="dark"] .inv-qc-dev  { color: #fbbf24; }
    html[data-theme="dark"] .inv-qc-hold { color: #fb923c; }
    html[data-theme="dark"] .inv-gap-red { background: rgba(239,68,68,0.22); color: #fca5a5; border-color: rgba(248,113,113,0.55); }
    html[data-theme="dark"] .inv-gap-amb { background: rgba(245,158,11,0.22); color: #fcd34d; border-color: rgba(251,191,36,0.55); }
    .inv-subtable tr.inv-item-matched td {
        background-color: rgba(227, 114, 9, 0.18) !important;
    }
    .inv-pill {
        display: inline-block;
        padding: 3px 7px;
        border-radius: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1.2;
    }
    .inv-pill-active { background-color: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .inv-pill-cancel { background-color: rgba(239,68,68,0.2); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
    .inv-pill-return { background-color: rgba(245,158,11,0.2); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }
    .inv-pill-type { background-color: rgba(56,189,248,0.16); color: var(--erp-cyan-bright); border: 1px solid rgba(56,189,248,0.35); }
    .inv-pill-printed { background-color: rgba(34,197,94,0.18); color: var(--erp-green); }
    .inv-pill-notprinted { background-color: rgba(156,163,175,0.2); color: #d1d5db; }
</style>

<div class="inv-kpi-strip">
    <div class="inv-kpi-box">
        <div class="inv-kpi-label">Invoices</div>
        <div class="inv-kpi-val"><?php echo $inv_count; ?></div>
        <div class="inv-kpi-sub">
            <?php echo $total_line_items; ?> line item<?php echo $total_line_items == 1 ? '' : 's'; ?>
            <?php if ($sum_pend_rm_qc_invs > 0): ?>
                <br><span style="color:#d97706; font-weight:800;">⏳ <?php echo $sum_pend_rm_qc_invs; ?> Pending RM QC (<?php echo number_format($sum_pend_rm_qc_qty, 2); ?> Kg)</span>
            <?php endif; ?>
            <?php if ($sum_incomplete_invs > 0): ?>
                <br><span style="color:#dc2626; font-weight:800;">⚠ <?php echo $sum_incomplete_invs; ?> Missing Lot / Veh / LR</span>
            <?php endif; ?>
        </div>
    </div>
    <div class="inv-kpi-box" style="border-left-color: #38bdf8;">
        <div class="inv-kpi-label">Total Qty</div>
        <div class="inv-kpi-val" style="color: var(--erp-cyan-bright);"><?php echo number_format($sum_qty, 2); ?></div>
    </div>
    <div class="inv-kpi-box" style="border-left-color: #a855f7;">
        <div class="inv-kpi-label">Taxable Value</div>
        <div class="inv-kpi-val">₹<?php echo number_format($sum_taxable, 2); ?></div>
        <?php if ($sum_ffc > 0): ?>
            <div class="inv-kpi-sub">FFC: ₹<?php echo number_format($sum_ffc, 2); ?></div>
        <?php endif; ?>
    </div>
    <div class="inv-kpi-box" style="border-left-color: #fbbf24;">
        <div class="inv-kpi-label">Total GST</div>
        <div class="inv-kpi-val" style="color: var(--erp-amber);">₹<?php echo number_format($sum_gst, 2); ?></div>
        <?php if ($sum_sgst > 0 || $sum_cgst > 0 || $sum_igst > 0): ?>
            <div class="inv-kpi-sub">S: ₹<?php echo number_format($sum_sgst, 2); ?> | C: ₹<?php echo number_format($sum_cgst, 2); ?> | I: ₹<?php echo number_format($sum_igst, 2); ?></div>
        <?php endif; ?>
    </div>
    <div class="inv-kpi-box" style="border-left-color: #22c55e;">
        <div class="inv-kpi-label">Grand Total</div>
        <div class="inv-kpi-val" style="color: var(--erp-green);">₹<?php echo number_format($sum_grand, 2); ?></div>
        <?php if ($sum_returned_qty > 0): ?>
            <div class="inv-kpi-sub" style="color:#0f766e; font-weight:700;">Returned RM: <?php echo number_format($sum_returned_qty, 2); ?> Kg (₹<?php echo number_format($sum_returned_amt, 0); ?>)</div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($res2)): ?>
<div class="inv-toolbar">
    <div style="font-size: 0.82rem; color: var(--erp-text-muted);">
        Showing <strong style="color: var(--erp-text-strong);"><?php echo $inv_count; ?></strong> invoice<?php echo $inv_count == 1 ? '' : 's'; ?>
        <?php if ($auto_expand): ?>
            &mdash; <span style="color: #e37209;">Item filter active (matching items highlighted below)</span>
        <?php endif; ?>
    </div>
    <div>
        <button type="button" id="inv_toggle_all_items" class="inv-items-toggle-btn" data-expanded="<?php echo $auto_expand ? '1' : '0'; ?>">
            <?php echo $auto_expand ? 'Collapse All Items' : 'Expand All Items'; ?>
        </button>
    </div>
</div>
<?php endif; ?>

<div class="table-responsive">
    <table class="table table-bordered table-sm inv-report-table" id="printed_table">
        <thead>
            <tr>
                <th class="text-center" style="width: 55px;">#</th>
                <th>Receive Date / Entry No.</th>
                <th>Invoice No. &amp; Dates</th>
                <th>Supplier</th>
                <th>Transport / Gate / EWB</th>
                <th class="text-center">Items</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Taxable (₹)</th>
                <th class="text-right">FFC (₹)</th>
                <th class="text-right">GST (₹)</th>
                <th class="text-right">Grand Total (₹)</th>
                <th class="text-center" style="width: 155px;">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($res2)): ?>
            <tr>
                <td colspan="12" class="text-center py-4" style="color: var(--erp-text-muted);">
                    No purchase invoices found for the selected filters.
                </td>
            </tr>
        <?php else: ?>
            <?php
            $i = 1;
            foreach ($res2 as $r)
            {
                $inv_id = $r['product_invoice_entry_id'];
                $row_items = isset($items_map[$inv_id]) ? $items_map[$inv_id] : array();
                $item_cnt = count($row_items);

                // Detect whether invoice was created against PO
                $is_po_invoice = false;
                foreach ($row_items as $chk_item) {
                    if (!empty($chk_item['poid']) && (int)$chk_item['poid'] > 0) {
                        $is_po_invoice = true;
                        break;
                    }
                }
                $edit_route = $is_po_invoice ? 'Po/add_invoice2/' : 'Po/add_invoice/';

                $row_qty = isset($r['amount_weight_sum']) ? floatval($r['amount_weight_sum']) : 0;
                $row_taxable = isset($r['total']) ? floatval($r['total']) : 0;
                $row_ffc = isset($r['ffc_charge']) ? floatval($r['ffc_charge']) : 0;
                $row_gst = (isset($r['gstcharge']) ? floatval($r['gstcharge']) : 0) + (isset($r['ffc_gst_amt']) ? floatval($r['ffc_gst_amt']) : 0);
                $row_grand = isset($r['grandtotal']) ? floatval($r['grandtotal']) : 0;

                $status = isset($r['status']) ? $r['status'] : 'Active';
                $status_cls = ($status === 'Active') ? 'inv-pill-active' : (($status === 'Cancelled') ? 'inv-pill-cancel' : 'inv-pill-return');
                $due_raw = (!empty($r['due_date']) && $r['due_date'] !== '0000-00-00') ? $r['due_date'] : '';
                $is_overdue = ($due_raw !== '' && $status === 'Active' && $due_raw < $today_ymd);
                $inv_qc = isset($qc_by_inv[$inv_id]) ? $qc_by_inv[$inv_id] : null;
                $inv_ret_qty = !empty($inv_qc) ? floatval($inv_qc['returned_qty']) : 0.0;
                $inv_ret_amt = !empty($inv_qc) ? floatval($inv_qc['returned_amt']) : 0.0;
                $inv_pend_ret = !empty($inv_qc) ? floatval($inv_qc['pending_return_qty']) : 0.0;
                $inv_ret_refs = !empty($inv_qc['return_refs']) ? $inv_qc['return_refs'] : '';
                $inv_pqc_info = isset($inv_pend_qc_meta[$inv_id]) ? $inv_pend_qc_meta[$inv_id] : array('qty'=>0,'cnt'=>0,'first_det'=>0);
                $has_pend_rm_qc = ($status === 'Active' && intval($inv_pqc_info['cnt']) > 0);
                $inv_gaps = isset($inv_gap_meta[$inv_id]) ? $inv_gap_meta[$inv_id] : array('miss_lot_cnt'=>0,'has_rm'=>false,'miss_veh'=>false,'miss_lr'=>false,'miss_ewb'=>false,'has_any_gap'=>false);
                $row_tr_cls = 'inv-main-row';
                if ($has_pend_rm_qc) $row_tr_cls .= ' inv-row-qc-pend';
                elseif (!empty($inv_gaps['miss_lot_cnt'])) $row_tr_cls .= ' inv-row-data-gap';
                ?>
                <tr class="<?php echo $row_tr_cls; ?>">
                    <td class="text-center" style="color: var(--erp-text-muted);">
                        <div><?php echo $i; ?>.</div>
                        <span class="inv-pill <?php echo $status_cls; ?>" style="margin-top: 3px;"><?php echo htmlspecialchars($status, ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if ($has_pend_rm_qc): ?>
                            <div style="margin-top:4px;">
                                <a href="<?php echo base_url('index.php/Welcome/home?Qc/rm_qc_add/0/' . intval($inv_pqc_info['first_det'])); ?>" target="_blank" class="inv-qc-b inv-qc-hold" style="text-decoration:none; border:1px solid #f59e0b;" title="RM Invoice waiting in Incoming RM QC — click to inspect">
                                    ⏳ RM QC Pending (<?php echo number_format(floatval($inv_pqc_info['qty']), 0); ?> Kg) &rarr;
                                </a>
                            </div>
                        <?php elseif (!empty($inv_qc) && floatval($inv_qc['pass_qty'] ?? 0) > 0): ?>
                            <div style="margin-top:3px;">
                                <span class="inv-qc-b inv-qc-pass">RM QC Pass ✓</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($inv_ret_qty > 0): ?>
                            <div style="margin-top:3px;">
                                <span class="inv-qc-b inv-qc-ret" title="<?php echo htmlspecialchars($inv_ret_refs); ?>">Returned: <?php echo number_format($inv_ret_qty, 0); ?> Kg ✓</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($inv_pend_ret > 0): ?>
                            <div style="margin-top:3px;">
                                <span class="inv-qc-b inv-qc-fail">Fail: <?php echo number_format($inv_pend_ret, 0); ?> Kg</span>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td style="white-space: nowrap;">
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php echo $this->Base->change_date_dmy($r['product_invoice_save_date']); ?></div>
                        <small style="font-family: monospace; color: #e37209;"><?php echo htmlspecialchars($r['product_invoice_save_no'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php if (isset($r['print_status'])): ?>
                            <span class="inv-pill <?php echo ($r['print_status'] == '1') ? 'inv-pill-printed' : 'inv-pill-notprinted'; ?>" style="margin-left: 4px;">
                                <?php echo ($r['print_status'] == '1') ? 'Printed' : 'Unprinted'; ?>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td style="white-space: nowrap;">
                        <div>
                            <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($r['invoice_no'], ENT_QUOTES, 'UTF-8'); ?></strong>
                            <?php if (!empty($r['type'])): ?>
                                <span class="inv-pill inv-pill-type" style="margin-left: 4px;"><?php echo htmlspecialchars($r['type'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>
                        <small style="color: var(--erp-text-muted);">Date: <?php echo $this->Base->change_date_dmy($r['invoice_date']); ?></small>
                        <?php if ($due_raw !== ''): ?>
                            <br><small style="color: <?php echo $is_overdue ? '#f87171' : '#38bdf8'; ?>; font-weight: 600;">
                                Due: <?php echo $this->Base->change_date_dmy($due_raw); ?><?php echo $is_overdue ? ' (Overdue)' : ''; ?>
                            </small>
                        <?php endif; ?>
                        <?php if (!empty($r['po_ref_no'])): ?>
                            <br><small style="color: var(--erp-text-label);">PO Ref: <?php echo htmlspecialchars($r['po_ref_no'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>

                    <td>
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php echo htmlspecialchars($r['sname'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($r['supplier_gst'])): ?>
                            <small style="font-family: monospace; color: var(--erp-text-muted);"><?php echo htmlspecialchars($r['supplier_gst'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                        <?php if (!empty($r['gst_type'])): ?>
                            <br><small style="color: var(--erp-amber);"><?php echo htmlspecialchars($r['gst_type'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
                    </td>

                    <td style="font-size: 0.78rem; color: var(--erp-text-label);">
                        <?php
                        $meta = array();
                        if (!empty($r['gate_pass_no'])) $meta[] = '<strong>Gate:</strong> '.htmlspecialchars($r['gate_pass_no'], ENT_QUOTES, 'UTF-8');
                        if (!empty($r['vehicle_no'])) $meta[] = '<strong>Veh:</strong> '.htmlspecialchars($r['vehicle_no'], ENT_QUOTES, 'UTF-8');
                        if (!empty($r['eway_bill_no'])) $meta[] = '<strong>EWB:</strong> '.htmlspecialchars($r['eway_bill_no'], ENT_QUOTES, 'UTF-8');
                        if (!empty($r['lr_no'])) $meta[] = '<strong>LR:</strong> '.htmlspecialchars($r['lr_no'], ENT_QUOTES, 'UTF-8');
                        if (!empty($r['transport_mode'])) $meta[] = '<strong>Mode:</strong> '.htmlspecialchars($r['transport_mode'], ENT_QUOTES, 'UTF-8');
                        if (!empty($r['int_weight_bridge']) || !empty($r['ext_weight_bridge'])) {
                            $wb_str = '<strong>WB:</strong> ' . (!empty($r['int_weight_bridge']) ? htmlspecialchars($r['int_weight_bridge'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($r['ext_weight_bridge'], ENT_QUOTES, 'UTF-8')) . ' Kg';
                            $meta[] = $wb_str;
                        }
                        if (!empty($meta)) {
                            echo implode('<br>', $meta);
                        }
                        $t_warns = array();
                        if (!empty($inv_gaps['miss_veh'])) $t_warns[] = '<span class="inv-qc-b inv-gap-amb" title="Vehicle Number not entered on this GRN">⚠ Veh Missing</span>';
                        if (!empty($inv_gaps['miss_lr']))  $t_warns[] = '<span class="inv-qc-b inv-gap-amb" title="LR / Bilty Number not entered on this GRN">⚠ LR Missing</span>';
                        if (!empty($inv_gaps['miss_ewb'])) $t_warns[] = '<span class="inv-qc-b inv-gap-red" title="Invoice >= ₹50,000 without E-Way Bill No.">⚠ EWB Missing</span>';
                        if (!empty($t_warns)) {
                            echo '<div style="' . (!empty($meta) ? 'margin-top:4px;' : '') . 'display:flex; flex-wrap:wrap; gap:2px;">' . implode('', $t_warns) . '</div>';
                        } elseif (empty($meta)) {
                            echo '<span style="color:var(--erp-text-muted);">-</span>';
                        }
                        ?>
                    </td>

                    <td class="text-center">
                        <button type="button"
                                class="inv-items-toggle-btn <?php echo $auto_expand ? 'active' : ''; ?>"
                                data-target="#inv_items_row_<?php echo $inv_id; ?>"
                                onclick="toggleInvoiceItemsRow(this)">
                            Items (<?php echo $item_cnt; ?>) <span class="toggle-arrow"><?php echo $auto_expand ? '▴' : '▾'; ?></span>
                        </button>
                        <?php
                        $rm_lots_row = array();
                        foreach ($row_items as $_ri) {
                            $_pt = strtoupper(trim((string)($_ri['product_type'] ?? '')));
                            $_is_rm = (intval($_ri['qc_check'] ?? 0) === 1 || in_array($_pt, array('RM', 'RAW MATERIAL'), true));
                            if (!$_is_rm) continue;
                            $_ln = trim((string)($_ri['lotno'] ?? ''));
                            if ($_ln === '' || $_ln === '0') {
                                $_dq_ri = isset($qc_by_det[intval($_ri['details_id'] ?? 0)]) ? $qc_by_det[intval($_ri['details_id'] ?? 0)] : null;
                                $_ln = !empty($_dq_ri['heat_no']) ? trim((string)$_dq_ri['heat_no']) : '';
                            }
                            if ($_ln !== '' && $_ln !== '0') $rm_lots_row[$_ln] = $_ln;
                        }
                        if (!empty($rm_lots_row)): ?>
                            <div style="margin-top:4px; display:flex; flex-wrap:wrap; justify-content:center; gap:3px;">
                                <?php foreach ($rm_lots_row as $_rl): ?>
                                    <span class="inv-qc-b" style="background:rgba(14,165,233,0.14); color:#0284c7; border:1px solid rgba(14,165,233,0.35); font-family:monospace;" title="RM Heat / Lot No.">Lot: <?php echo htmlspecialchars($_rl, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($inv_gaps['miss_lot_cnt'])): ?>
                            <div style="margin-top:4px;">
                                <span class="inv-qc-b inv-gap-red" title="RM Coil received without Supplier Lot / Heat No. — breaks full coil-to-spool traceability!">⚠ Lot No. Missing<?php echo ($inv_gaps['miss_lot_cnt'] > 1) ? (' (' . intval($inv_gaps['miss_lot_cnt']) . ')') : ''; ?></span>
                            </div>
                        <?php endif; ?>
                    </td>

                    <td class="text-right" style="color: var(--erp-cyan-bright); font-weight: 600; white-space: nowrap;">
                        <?php echo number_format($row_qty, 2); ?>
                        <?php if ($inv_ret_qty > 0): ?>
                            <div style="font-size:0.71rem; color:#0f766e; font-weight:800;">Ret: -<?php echo number_format($inv_ret_qty, 2); ?></div>
                        <?php endif; ?>
                    </td>

                    <td class="text-right" style="white-space: nowrap;">
                        ₹<?php echo number_format($row_taxable, 2); ?>
                    </td>

                    <td class="text-right" style="white-space: nowrap; color: var(--erp-text-label);">
                        ₹<?php echo number_format($row_ffc, 2); ?>
                    </td>

                    <td class="text-right" style="white-space: nowrap; color: var(--erp-amber);">
                        <div>₹<?php echo number_format($row_gst, 2); ?></div>
                        <?php
                        $r_s = isset($r['sgst_total']) ? floatval($r['sgst_total']) : 0;
                        $r_c = isset($r['cgst_total']) ? floatval($r['cgst_total']) : 0;
                        $r_i = isset($r['igst_total']) ? floatval($r['igst_total']) : 0;
                        if ($r_s > 0 || $r_c > 0) {
                            echo '<small style="color: var(--erp-text-muted);">S:'.number_format($r_s,2).' / C:'.number_format($r_c,2).'</small>';
                        } elseif ($r_i > 0) {
                            echo '<small style="color: var(--erp-text-muted);">I:'.number_format($r_i,2).'</small>';
                        }
                        ?>
                    </td>

                    <td class="text-right font-weight-bold" style="color: var(--erp-green); white-space: nowrap;">
                        ₹<?php echo number_format($row_grand, 2); ?>
                        <?php if ($inv_ret_amt > 0): ?>
                            <div style="font-size:0.71rem; color:#0f766e; font-weight:800;" title="<?php echo htmlspecialchars($inv_ret_refs); ?>">DN/Ret: -₹<?php echo number_format($inv_ret_amt, 0); ?></div>
                        <?php endif; ?>
                    </td>

                    <td class="text-center" style="white-space: nowrap;">
                        <a target="_blank" href="<?php echo base_url().'index.php/Welcome/home?'.$edit_route.$inv_id; ?>" class="btn btn-sm btn-warning" title="Edit Invoice">
                            <i class="nav-icon i-Pen-2"></i> Edit
                        </a>
                        <a href="<?php echo base_url();?>index.php/Po/invoice_receive_print/<?php echo $inv_id; ?>" target="_blank" class="btn btn-sm btn-info" title="Print / View">
                            🖨 Print
                        </a>
                        <a href="javascript:void(0)" onclick="showPage('Qc/rm_qc_list')" class="btn btn-sm btn-outline-primary" style="font-size:11px; padding:3px 7px;" title="View Connected Incoming RM QC Report">
                            🔬 RM QC
                        </a>
                        <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Traceability/index&q=' . rawurlencode((string)($r['invoice_no'] ?? ''))); ?>" class="btn btn-sm btn-outline-secondary" style="font-size:11px; padding:3px 7px;" title="Trace GRN Invoice -> Heat -> Spool -> Customer">
                            🔗 Trace
                        </a>
                        <?php if ($status === 'Active'): ?>
                            <button type="button" onclick="fun_cancel_purchase_invoice(<?php echo $inv_id; ?>)" class="btn btn-sm btn-danger" title="Cancel Invoice">
                                <i class="nav-icon i-Close-Window"></i>
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Expandable Invoice Items Row -->
                <tr class="inv-items-detail-row" id="inv_items_row_<?php echo $inv_id; ?>" style="<?php echo $auto_expand ? '' : 'display:none;'; ?>">
                    <td colspan="12">
                        <?php if (empty($row_items)): ?>
                            <div style="color: var(--erp-text-muted); font-size: 0.82rem;">No line items recorded for this invoice.</div>
                        <?php else: ?>
                            <table class="inv-subtable">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 38px;">#</th>
                                        <th>Item / Product</th>
                                        <th class="text-center">PO No.</th>
                                        <th class="text-center">Lot / Heat No.</th>
                                        <th class="text-center">HSN</th>
                                        <th class="text-right">Qty</th>
                                        <th class="text-center">Unit</th>
                                        <th class="text-center">Pkgs</th>
                                        <th class="text-right">Rate (₹)</th>
                                        <th class="text-center">Disc %</th>
                                        <th class="text-right">Net Rate (₹)</th>
                                        <th class="text-right">Amount (₹)</th>
                                        <th class="text-center">GST %</th>
                                        <th class="text-right">GST Amt (₹)</th>
                                        <th class="text-center">QC / Return Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $j = 1;
                                    foreach ($row_items as $it)
                                    {
                                        $pname = !empty($it['product_name']) ? $it['product_name'] : 'Product #'.$it['product_id'];
                                        $is_match = false;
                                        if ($filter_pid > 0 && (int)$it['product_id'] === $filter_pid) {
                                            $is_match = true;
                                        } elseif ($filter_ptxt !== '' && (stripos($pname, $filter_ptxt) !== false || stripos((string)$it['hsn'], $filter_ptxt) !== false)) {
                                            $is_match = true;
                                        }
                                        $it_rate = ($it['prePrice'] !== '' && $it['prePrice'] !== NULL) ? floatval($it['prePrice']) : floatval($it['price']);
                                        $it_disc = ($it['discount'] !== '' && $it['discount'] !== NULL) ? floatval($it['discount']) : 0;
                                        $it_net_rate = floatval($it['price']);
                                        ?>
                                        <tr class="<?php echo $is_match ? 'inv-item-matched' : ''; ?>">
                                            <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $j; ?>.</td>
                                            <td>
                                                <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($pname, ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php if (!empty($it['product_details'])): ?>
                                                    <small style="color: var(--erp-text-muted);"> &mdash; <?php echo htmlspecialchars($it['product_details'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center" style="font-family: monospace; color: #e37209;">
                                                <?php echo !empty($it['linked_po_no']) ? htmlspecialchars($it['linked_po_no'], ENT_QUOTES, 'UTF-8') : '-'; ?>
                                            </td>
                                            <td class="text-center" style="font-family: monospace; white-space: nowrap;">
                                                <?php
                                                $it_pt = strtoupper(trim((string)($it['product_type'] ?? '')));
                                                $it_is_rm = (intval($it['qc_check'] ?? 0) === 1 || in_array($it_pt, array('RM', 'RAW MATERIAL'), true));
                                                $it_lot = trim((string)($it['lotno'] ?? ''));
                                                if (($it_lot === '' || $it_lot === '0') && isset($qc_by_det[intval($it['details_id'] ?? 0)]['heat_no'])) {
                                                    $it_lot = trim((string)$qc_by_det[intval($it['details_id'] ?? 0)]['heat_no']);
                                                }
                                                if ($it_is_rm && $it_lot !== '' && $it_lot !== '0') {
                                                    echo '<span class="inv-qc-b" style="background:rgba(14,165,233,0.14); color:#0284c7; border:1px solid rgba(14,165,233,0.35);">' . htmlspecialchars($it_lot, ENT_QUOTES, 'UTF-8') . '</span>';
                                                } elseif ($it_is_rm) {
                                                    echo '<span class="inv-qc-b inv-gap-red" title="Lot / Heat Number missing on RM invoice item">⚠ Lot Missing</span>';
                                                } else {
                                                    echo '-';
                                                }
                                                ?>
                                            </td>
                                            <td class="text-center" style="font-family: monospace;"><?php echo !empty($it['hsn']) ? htmlspecialchars($it['hsn'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-cyan-bright);"><?php echo number_format(floatval($it['net']), 2); ?></td>
                                            <td class="text-center"><?php echo !empty($it['unit_name']) ? htmlspecialchars($it['unit_name'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-center"><?php echo !empty($it['package']) ? htmlspecialchars($it['package'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-right">₹<?php echo number_format($it_rate, 2); ?></td>
                                            <td class="text-center"><?php echo $it_disc > 0 ? $it_disc.'%' : '0%'; ?></td>
                                            <td class="text-right">₹<?php echo number_format($it_net_rate, 2); ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-text-strong);">₹<?php echo number_format(floatval($it['amount']), 2); ?></td>
                                            <td class="text-center" style="white-space: nowrap; font-size: 0.76rem;">
                                                <?php
                                                if (floatval($it['itemigst']) > 0) {
                                                    echo '<span style="color: var(--erp-amber);">I: '.floatval($it['itemigst']).'%</span>';
                                                } else {
                                                    echo '<span style="color: var(--erp-cyan-bright);">S: '.floatval($it['itemsgst']).'%</span> / <span style="color: var(--erp-green);">C: '.floatval($it['itemcgst']).'%</span>';
                                                }
                                                ?>
                                            </td>
                                            <td class="text-right" style="color: var(--erp-amber);">₹<?php echo number_format(floatval($it['itemgstrs']), 2); ?></td>
                                            <td class="text-center" style="white-space: nowrap;">
                                                <?php
                                                $did_it = intval($it['details_id']);
                                                $dq = isset($qc_by_det[$did_it]) ? $qc_by_det[$did_it] : null;
                                                if (!empty($dq)) {
                                                    if ($dq['pass_qty'] > 0) echo '<span class="inv-qc-b inv-qc-pass">Pass: ' . number_format($dq['pass_qty'], 0) . '</span> ';
                                                    if ($dq['dev_qty'] > 0) echo '<span class="inv-qc-b inv-qc-dev">Dev: ' . number_format($dq['dev_qty'], 0) . '</span> ';
                                                    if ($dq['returned_qty'] > 0) {
                                                        echo '<span class="inv-qc-b inv-qc-ret" title="' . htmlspecialchars($dq['return_refs']) . '">Returned: ' . number_format($dq['returned_qty'], 0) . ' Kg ✓' . ($dq['return_refs'] ? ' (' . htmlspecialchars($dq['return_refs']) . ')' : '') . '</span> ';
                                                    }
                                                    if ($dq['pending_return_qty'] > 0) {
                                                        echo '<span class="inv-qc-b inv-qc-fail">Fail (Pend. Ret): ' . number_format($dq['pending_return_qty'], 0) . ' Kg</span>';
                                                    }
                                                } elseif (intval($it['qc_check']) === 1) {
                                                    echo '<a href="' . base_url() . 'index.php/Welcome/home?Qc/rm_qc_add/0/' . $did_it . '" class="inv-qc-b inv-qc-hold" style="text-decoration:none;">Pending RM QC &rarr;</a>';
                                                } else {
                                                    echo '<span style="font-size:0.72rem; color:var(--erp-text-muted);">Direct Store</span>';
                                                }
                                                ?>
                                            </td>
                                        </tr>
                                        <?php
                                        $j++;
                                    }
                                    ?>
                                </tbody>
                            </table>
                            <?php if (!empty($r['remarks'])): ?>
                                <div style="margin-top: 8px; font-size: 0.78rem; color: var(--erp-text-label);">
                                    <strong style="color: #e37209;">Remarks:</strong> <?php echo htmlspecialchars($r['remarks'], ENT_QUOTES, 'UTF-8'); ?>
                                </div>
                            <?php endif; ?>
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
                <th colspan="6" class="text-right">Total (<?php echo $inv_count; ?> Invoices):</th>
                <th class="text-right" style="color: var(--erp-cyan-bright) !important;"><?php echo number_format($sum_qty, 2); ?></th>
                <th class="text-right">₹<?php echo number_format($sum_taxable, 2); ?></th>
                <th class="text-right">₹<?php echo number_format($sum_ffc, 2); ?></th>
                <th class="text-right" style="color: var(--erp-amber) !important;">₹<?php echo number_format($sum_gst, 2); ?></th>
                <th class="text-right" style="color: var(--erp-green) !important;">₹<?php echo number_format($sum_grand, 2); ?></th>
                <th></th>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
