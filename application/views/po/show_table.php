<?php
    $emp_id = $this->session->userdata('login_emp_id');

    $po_count = is_array($res2) ? count($res2) : 0;
    $sum_taxable = 0.00;
    $sum_gst = 0.00;
    $sum_grand = 0.00;
    if (!empty($res2)) {
        foreach ($res2 as $row_k) {
            $sum_taxable += isset($row_k['total']) ? floatval($row_k['total']) : 0;
            $sum_gst += isset($row_k['gstcharge']) ? floatval($row_k['gstcharge']) : 0;
            $sum_grand += isset($row_k['grandtotal']) ? floatval($row_k['grandtotal']) : 0;
        }
    }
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
        font-size: 0.86rem;
    }
    .po-report-table tbody tr:hover td {
        background-color: var(--erp-row-hover) !important;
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
        font-size: 0.8rem !important;
        font-weight: 700 !important;
        padding: 5px 10px !important;
        border-radius: 5px;
        line-height: 1.2;
        letter-spacing: 0.2px;
    }
    .po-status-done {
        background-color: rgba(34, 197, 94, 0.22);
        color: var(--erp-green) !important;
        border: 1px solid #22c55e;
    }
    .po-status-partial {
        background-color: rgba(245, 158, 11, 0.22);
        color: var(--erp-amber) !important;
        border: 1px solid #f59e0b;
    }
    .po-status-pending {
        background-color: var(--erp-surface-3);
        color: #ffffff !important;
        border: 1px solid #64748b;
    }
    .po-status-expired {
        background-color: rgba(239, 68, 68, 0.22);
        color: var(--erp-red) !important;
        border: 1px solid #ef4444;
    }
</style>

<div class="po-kpi-strip">
    <div class="po-kpi-box">
        <div class="po-kpi-label">Total POs</div>
        <div class="po-kpi-val"><?php echo $po_count; ?></div>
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
                <th class="text-center" style="width: 45px;">#</th>
                <th>PO Date / Validity</th>
                <th>PO No.</th>
                <th class="text-center">Type</th>
                <th>Supplier</th>
                <th>Order By / Dept</th>
                <th class="text-right">Taxable (₹)</th>
                <th class="text-right">GST (₹)</th>
                <th class="text-right">Grand Total (₹)</th>
                <?php if (isset($po_search_stage) && $po_search_stage == 3): ?>
                    <th>Rejected By</th>
                    <th>Comment</th>
                    <th class="text-center">Re-Send</th>
                <?php else: ?>
                    <th class="text-center">Action</th>
                <?php endif; ?>
                <th class="text-center" style="width: 70px;">Edit</th>
                <?php if (isset($po_search_stage) && $po_search_stage > 3): ?>
                    <th class="text-center" style="width: 75px;">Print</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($res2)): ?>
            <tr>
                <td colspan="<?php echo (isset($po_search_stage) && $po_search_stage == 3) ? 13 : ((isset($po_search_stage) && $po_search_stage > 3) ? 12 : 11); ?>" class="text-center py-4" style="color: var(--erp-text-muted);">
                    No Purchase Orders found for this filter.
                </td>
            </tr>
        <?php else: ?>
            <?php
            $i = 1;
            $today_date = date('Y-m-d');
            $po_expire_days = $this->Company->po_expire_after_days();
            $has_expire_access = ($this->Company->check_po_expire_access_in_this_user($emp_id) == "TRUE");

            foreach ($res2 as $r)
            {
                $is_disabled = (isset($r['invoice_entry_disable']) && $r['invoice_entry_disable'] == 1);
                $po_type = isset($r['po_type']) ? trim($r['po_type']) : '';
                ?>
                <tr <?php if ($is_disabled) echo 'style="opacity: 0.75;" title="PO DISABLED"'; ?>>
                    <td class="text-center" style="color: var(--erp-text-muted);">
                        <?php echo $i; ?>.
                        <?php if (isset($r['text_edited']) && $r['text_edited'] == 1): ?>
                            <br><span class="badge badge-info" style="font-size: 0.68rem;">Edited</span>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php if (isset($r['po_date'])) echo $this->Base->change_date_dmy($r['po_date']); ?></div>
                        <?php if (!empty($r['po_validity']) && $r['po_validity'] !== '0000-00-00'): ?>
                            <small style="color: var(--erp-text-muted);">Valid: <?php echo $this->Base->change_date_dmy($r['po_validity']); ?></small>
                        <?php endif; ?>
                        <?php if (!empty($r['expected_delivery_date']) && $r['expected_delivery_date'] !== '0000-00-00'): ?>
                            <br><small style="color: var(--erp-cyan-bright);">Del: <?php echo $this->Base->change_date_dmy($r['expected_delivery_date']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td style="white-space: nowrap;">
                        <span style="font-family: monospace; color: #e37209; font-weight: 700; font-size: 0.92rem;"><?php if (isset($r['po_no'])) echo htmlspecialchars($r['po_no'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php if (isset($r['total_item']) && $r['total_item'] > 0): ?>
                            <br><small style="color: var(--erp-text-muted);"><?php echo (int)$r['total_item']; ?> item<?php echo ((int)$r['total_item'] > 1 ? 's' : ''); ?></small>
                        <?php endif; ?>
                        <?php if (!empty($r['indent_ref'])): ?>
                            <br><a href="javascript:void(0)" onclick="showPage('Commercial/procurement')" class="badge badge-info" style="font-size:0.68rem; margin-top:2px;">Indent: <?php echo htmlspecialchars($r['indent_ref'], ENT_QUOTES, 'UTF-8'); ?></a>
                        <?php endif; ?>
                        <?php if (!empty($r['quotation_ref']) && stripos((string)$r['quotation_ref'], 'RFQ-') === 0): ?>
                            <br><a href="javascript:void(0)" onclick="showPage('Commercial/procurement')" class="badge badge-success" style="font-size:0.68rem; margin-top:2px;">RFQ: <?php echo htmlspecialchars($r['quotation_ref'], ENT_QUOTES, 'UTF-8'); ?></a>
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
                            echo '<span style="color:#777777;">-</span>';
                        }
                        ?>
                    </td>
                    <td>
                        <div style="color: var(--erp-text-strong); font-weight: 600;"><?php if (isset($r['sname'])) echo htmlspecialchars($r['sname'], ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if (!empty($r['gst_type'])): ?>
                            <small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($r['gst_type'], ENT_QUOTES, 'UTF-8'); ?></small>
                        <?php endif; ?>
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
                        <?php echo '₹' . number_format(isset($r['grandtotal']) ? floatval($r['grandtotal']) : 0, 2); ?>
                    </td>

                    <?php if (isset($po_search_stage) && $po_search_stage == 3): ?>
                        <td><?php if (isset($r['reject_by'])) echo htmlspecialchars($r['reject_by'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td style="color: var(--erp-red);"><?php if (isset($r['comment'])) echo htmlspecialchars($r['comment'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <?php endif; ?>

                    <td class="text-center" style="white-space: nowrap;">
                        <?php
                        if (isset($r['stage']) && $r['stage'] > 0) {
                            $button_name = "NO";
                            $btn_class = "btn-primary";
                            $is_expired = false;

                            if ($r['stage'] == '1' || $r['stage'] == '3') {
                                $button_name = ($r['stage'] == '1') ? "Approve / Reject" : "Resend";
                                $btn_class = ($r['stage'] == '1') ? "btn-success" : "btn-warning text-dark";
                                $newdate = $this->Base->add_no_of_days_in_date_ymd($r['po_date'], $po_expire_days);
                                if (!($r['po_date'] <= $today_date && $today_date <= $newdate)) {
                                    if (!$has_expire_access) {
                                        $button_name = "NO";
                                        $is_expired = true;
                                    }
                                }
                            } elseif ($r['stage'] == '2') {
                                $button_name = "Approve / Reject";
                                $btn_class = "btn-success";
                            } elseif ($r['stage'] == '11') {
                                $button_name = "Approve / Reject (MD)";
                                $btn_class = "btn-success";
                            } elseif ($r['stage'] == '4') {
                                $button_name = "Send to Supplier";
                                $btn_class = "btn-info";
                            } elseif ($r['stage'] == '5') {
                                $button_name = "NO";
                            }

                            if ($button_name != 'NO') {
                                ?>
                                <a target="_blank" class="btn btn-sm <?php echo $btn_class; ?>" style="padding: 4px 10px; font-weight: 600; color: var(--erp-text-strong) !important;" href="<?php echo base_url().'index.php/Welcome/home?';?>Po/po_action/<?php echo $r['po_id'];?>">
                                    <?php echo $button_name; ?>
                                </a>
                                <?php
                            } elseif ($is_expired) {
                                echo '<span class="po-status-pill po-status-expired">Expired</span>';
                            } else {
                                $rec_item = !empty($r['rec_item']) ? (int)$r['rec_item'] : 0;
                                $tot_item = !empty($r['total_item']) ? (int)$r['total_item'] : 0;
                                if ($tot_item > 0 && $rec_item >= $tot_item) {
                                    $rec_cls = 'po-status-done';
                                } elseif ($rec_item > 0) {
                                    $rec_cls = 'po-status-partial';
                                } else {
                                    $rec_cls = 'po-status-pending';
                                }
                                echo '<span class="po-status-pill '.$rec_cls.'">Received: '.$rec_item.' / '.$tot_item.'</span>';
                            }
                        }
                        ?>
                    </td>

                    <td class="text-center">
                        <?php if (!$is_disabled): ?>
                            <a target="_blank" href="<?php echo base_url().'index.php/Welcome/home?';?>Po/add/<?php if (isset($r['po_id'])) echo $r['po_id']; ?>" class="btn btn-sm btn-warning" style="padding: 4px 10px; color: #111111 !important; font-weight: 600;" title="Edit PO">
                                <i class="nav-icon i-Pen-2"></i>
                            </a>
                        <?php else: ?>
                            <span class="badge badge-danger">Disabled</span>
                        <?php endif; ?>
                    </td>

                    <?php if (isset($po_search_stage) && $po_search_stage > 3): ?>
                        <td class="text-center">
                            <a target="_blank" href="<?php echo base_url();?>index.php/Welcome/print_po/<?php echo $r['po_id'];?>" class="btn btn-sm btn-info" style="padding: 4px 10px; font-weight: 600; color: #ffffff !important;">
                                Print
                            </a>
                        </td>
                    <?php endif; ?>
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
                <td colspan="6" class="text-right">Total (<?php echo $po_count; ?> POs):</td>
                <td class="text-right">₹<?php echo number_format($sum_taxable, 2); ?></td>
                <td class="text-right" style="color: var(--erp-amber) !important;">₹<?php echo number_format($sum_gst, 2); ?></td>
                <td class="text-right" style="color: var(--erp-green) !important;">₹<?php echo number_format($sum_grand, 2); ?></td>
                <td colspan="<?php echo (isset($po_search_stage) && $po_search_stage == 3) ? 4 : ((isset($po_search_stage) && $po_search_stage > 3) ? 3 : 2); ?>"></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
