<?php
$q_pend_cnt = 0;
foreach ($quarantine as $qi) {
    if (floatval($qi['remaining_quarantine_qty']) > 0.01) $q_pend_cnt++;
}
?>
<!-- KPI Strip -->
<div class="srl-kpis">
    <div class="srl-kpi" style="border-left:4px solid #dc2626;">
        <div class="k">At Customer End (Pickup)</div>
        <div class="v" style="color:#dc2626;"><?php echo number_format(floatval($summary['at_customer_kg']), 1); ?> Kg</div>
        <div class="s"><?php echo intval($summary['at_customer_cnt']); ?> Return(s) pending pickup</div>
    </div>
    <div class="srl-kpi" style="border-left:4px solid #e37209;">
        <div class="k">Returned FG Quarantine</div>
        <div class="v" style="color:#e37209;"><?php echo number_format(floatval($summary['quarantine_pending_kg']), 1); ?> Kg</div>
        <div class="s"><?php echo $q_pend_cnt; ?> Item(s) awaiting Restock/Rework/Scrap</div>
    </div>
    <div class="srl-kpi" style="border-left:4px solid #16a34a;">
        <div class="k">FG Restocked / Rework</div>
        <div class="v" style="color:#16a34a;"><?php echo number_format(floatval($summary['restocked_kg']), 1); ?> / <?php echo number_format(floatval($summary['rework_kg']), 1); ?> Kg</div>
        <div class="s">Scrap: <?php echo number_format(floatval($summary['scrap_kg']), 1); ?> Kg</div>
    </div>
    <div class="srl-kpi" style="border-left:4px solid #475569;">
        <div class="k">Credit Notes Issued</div>
        <div class="v">₹<?php echo number_format(floatval($summary['credit_note_amt']), 0); ?></div>
        <div class="s">Refund Paid: ₹<?php echo number_format(floatval($summary['refund_paid_amt']), 0); ?></div>
    </div>
    <div class="srl-kpi" style="border-left:4px solid #d97706;">
        <div class="k">Total Sales Returns</div>
        <div class="v"><?php echo intval($summary['total_srns']); ?></div>
        <div class="s">Repl. Pending: <?php echo intval($summary['replacement_pending_cnt']); ?></div>
    </div>
</div>

<!-- Dual View Tabs -->
<div class="srl-tabs">
    <button type="button" class="srl-tab active" data-tab="returns" onclick="switchSrnTab('returns')">
        Sales Return Register (<?php echo count($returns); ?>)
    </button>
    <button type="button" class="srl-tab" data-tab="quarantine" onclick="switchSrnTab('quarantine')">
        Returned FG Quarantine — With Kami / Defect (<?php echo $q_pend_cnt; ?> Pending / <?php echo count($quarantine); ?> Total)
    </button>
</div>

<!-- TAB 1: SALES RETURN REGISTER -->
<div id="srn_panel_returns">
    <?php if (empty($returns)): ?>
        <div class="srl-card" style="text-align:center;padding:36px 20px;">
            <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">No Customer Sales Returns Recorded Yet</div>
            <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin:6px 0 14px;">Record full invoice, single item, or spool-wise customer returns directly from here or from Dispatch List.</div>
            <button type="button" class="srl-btn srl-btn-primary" onclick="showPage('Dispatch/sales_return_add')">+ Record First Sales Return</button>
        </div>
    <?php else: foreach ($returns as $r):
        $ms = $r['material_status'];
        $ms_cls = ($ms === 'Received at Factory') ? 'srl-b-grn' : (($ms === 'In Transit') ? 'srl-b-amb' : 'srl-b-red');
        $sm = $r['settlement_mode'];
        $sm_cls = ($sm === 'Refund Paid' || $sm === 'Credit Note Adjusted' || $sm === 'Replacement Issued') ? 'srl-b-grn' : (($sm === 'Adjust in Next Bill') ? 'srl-b-org' : 'srl-b-amb');
        $srn_js = htmlspecialchars($r['srn_no'], ENT_QUOTES);
        $cust_js = htmlspecialchars($r['customer_name'], ENT_QUOTES);
    ?>
        <div class="srl-card" style="padding:0;overflow:hidden;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding:11px 15px;background:var(--erp-surface-2,#f8fafc);border-bottom:1px solid var(--erp-border,#e2e8f0);">
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:7px;">
                    <strong style="font-size:14px;"><?php echo htmlspecialchars($r['srn_no']); ?></strong>
                    <span class="srl-badge srl-b-neu"><?php echo htmlspecialchars($r['return_scope']); ?></span>
                    <span class="srl-badge <?php echo $ms_cls; ?>"><?php echo htmlspecialchars($ms); ?></span>
                    <span class="srl-badge srl-b-org"><?php echo htmlspecialchars($r['resolution_type']); ?> (<?php echo htmlspecialchars($r['payment_status']); ?>)</span>
                    <span class="srl-badge <?php echo $sm_cls; ?>"><?php echo htmlspecialchars($sm); ?></span>
                    <?php if (!empty($r['credit_note_no'])): ?>
                        <span class="srl-badge srl-b-grn">CN: <?php echo htmlspecialchars($r['credit_note_no']); ?></span>
                    <?php endif; ?>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                    <?php if ($ms !== 'Received at Factory'): ?>
                        <button type="button" class="srl-btn srl-btn-green" onclick="openSrnReceiptModal(<?php echo intval($r['id']); ?>,'<?php echo $srn_js; ?>','<?php echo htmlspecialchars($ms, ENT_QUOTES); ?>',<?php echo floatval($r['total_return_qty']); ?>,'<?php echo htmlspecialchars($r['pickup_vehicle_no'], ENT_QUOTES); ?>','<?php echo htmlspecialchars($r['pickup_transporter'], ENT_QUOTES); ?>')">
                            Mark Pickup / Received
                        </button>
                    <?php endif; ?>

                    <?php if ($r['resolution_type'] === 'Credit Note / Refund'): ?>
                        <?php if (empty($r['credit_note_no'])): ?>
                            <button type="button" class="srl-btn srl-btn-primary" onclick="issueSrnCreditNote(<?php echo intval($r['id']); ?>,'<?php echo $srn_js; ?>',<?php echo floatval($r['grand_total']); ?>)">Issue Credit Note</button>
                        <?php endif; ?>
                        <?php if ($r['payment_status'] === 'Paid' && $sm !== 'Refund Paid'): ?>
                            <button type="button" class="srl-btn" onclick="openSrnRefundModal(<?php echo intval($r['id']); ?>,'<?php echo $srn_js; ?>','<?php echo $cust_js; ?>',<?php echo floatval($r['grand_total']); ?>)">Record Bank/Cash Refund</button>
                        <?php endif; ?>
                    <?php elseif (intval($r['replacement_schedule_id']) <= 0): ?>
                        <button type="button" class="srl-btn srl-btn-primary" onclick="createSrnReplacement(<?php echo intval($r['id']); ?>,'<?php echo $srn_js; ?>')">+ Create Urgent Replacement Order</button>
                    <?php endif; ?>

                    <button type="button" class="srl-btn" onclick="showPage('Dispatch/sales_return_add/<?php echo intval($r['id']); ?>')">Edit</button>
                    <a target="_blank" href="<?php echo site_url('Dispatch/sales_return_print/' . intval($r['id'])); ?>" class="srl-btn">Print SRN/CN</a>
                    <button type="button" class="srl-btn srl-btn-danger" onclick="deleteSalesReturn(<?php echo intval($r['id']); ?>,'<?php echo $srn_js; ?>')">Del</button>
                </div>
            </div>

            <div style="padding:9px 15px;font-size:12px;display:flex;flex-wrap:wrap;gap:14px;color:var(--erp-text-muted,#475569);border-bottom:1px solid var(--erp-border,#e2e8f0);">
                <span><strong>Customer:</strong> <?php echo htmlspecialchars($r['customer_name']); ?><?php echo !empty($r['customer_phone']) ? ' (' . htmlspecialchars($r['customer_phone']) . ')' : ''; ?></span>
                <span><strong>Orig. Invoice:</strong> #<?php echo htmlspecialchars($r['dispatch_no']); ?> (<?php echo !empty($r['invoice_date']) ? date('d M Y', strtotime($r['invoice_date'])) : '-'; ?>)</span>
                <span><strong>Return Date:</strong> <?php echo date('d M Y', strtotime($r['return_date'])); ?></span>
                <span><strong>Return Qty:</strong> <strong style="color:#dc2626;"><?php echo number_format(floatval($r['total_return_qty']), 2); ?> Kg</strong></span>
                <span><strong>Return Value:</strong> <strong style="color:#e37209;">₹<?php echo number_format(floatval($r['grand_total']), 2); ?></strong></span>
                <?php if ($ms === 'Received at Factory'): ?>
                    <span><strong>Factory Rec:</strong> <?php echo !empty($r['received_date']) ? date('d M Y', strtotime($r['received_date'])) : '-'; ?><?php if (!empty($r['received_gate_pass'])) echo ' (GP: ' . htmlspecialchars($r['received_gate_pass']) . ')'; ?></span>
                <?php endif; ?>
                <?php if (floatval($r['refund_amount']) > 0): ?>
                    <span style="color:#15803d;"><strong>Refund Paid:</strong> ₹<?php echo number_format(floatval($r['refund_amount']), 2); ?> (<?php echo htmlspecialchars($r['refund_mode'] . ($r['refund_ref_no'] ? ' #' . $r['refund_ref_no'] : '')); ?>)</span>
                <?php endif; ?>
                <?php if (intval($r['replacement_schedule_id']) > 0): ?>
                    <span style="color:#15803d;"><strong>Replacement Order:</strong> Schedule #<?php echo intval($r['replacement_schedule_id']); ?> (Urgent)</span>
                <?php endif; ?>
            </div>

            <div style="overflow-x:auto;">
                <table class="srl-tbl">
                    <thead>
                        <tr>
                            <th>Product &amp; Grade</th>
                            <th>Returned Spools</th>
                            <th>Return / Disp Qty</th>
                            <th>Amount (₹)</th>
                            <th>Defect / Kami</th>
                            <th>FG Quarantine Status &amp; Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($r['items'] as $it):
                            $rem_q = max(0, round(floatval($it['return_qty']) - floatval($it['restocked_qty']) - floatval($it['rework_qty']) - floatval($it['scrap_qty']), 2));
                            $ds = $it['disposition_status'];
                            $d_cls = ($ds === 'Not Received') ? 'srl-b-red' : (($ds === 'Pending Action' || $ds === 'Partial Action') ? 'srl-b-amb' : 'srl-b-grn');
                            $plbl_js = htmlspecialchars($it['product_name'] . ($it['grade_name'] ? ' (' . $it['grade_name'] . ')' : ''), ENT_QUOTES);
                            $def_js = htmlspecialchars($it['defect_category'] . ($it['defect_details'] ? ' — ' . $it['defect_details'] : ''), ENT_QUOTES);
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($it['product_name']); ?></strong><?php if (!empty($it['grade_name'])): ?> <span class="srl-badge srl-b-neu"><?php echo htmlspecialchars($it['grade_name']); ?></span><?php endif; ?></td>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($it['returned_spool_nos'] ?: '-'); ?></td>
                            <td><strong style="color:#dc2626;"><?php echo number_format(floatval($it['return_qty']), 2); ?></strong> / <?php echo number_format(floatval($it['dispatched_qty']), 2); ?> Kg</td>
                            <td style="font-weight:700;">₹<?php echo number_format(floatval($it['amount']), 2); ?></td>
                            <td>
                                <strong style="color:#b91c1c;"><?php echo htmlspecialchars($it['defect_category']); ?></strong>
                                <?php if (!empty($it['defect_details'])): ?><div style="font-size:11px;color:var(--erp-text-muted,#64748b);"><?php echo htmlspecialchars($it['defect_details']); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                    <div>
                                        <span class="srl-badge <?php echo $d_cls; ?>"><?php echo htmlspecialchars($ds); ?></span>
                                        <div style="font-size:10.5px;color:var(--erp-text-muted,#64748b);margin-top:2px;">
                                            <?php if ($ms === 'Received at Factory'): ?>
                                                Quarantine Rem: <strong><?php echo number_format($rem_q, 2); ?> Kg</strong>
                                                <?php if (floatval($it['restocked_qty']) > 0) echo ' • Restocked: ' . number_format(floatval($it['restocked_qty']), 1); ?>
                                                <?php if (floatval($it['rework_qty']) > 0) echo ' • Rework: ' . number_format(floatval($it['rework_qty']), 1); ?>
                                                <?php if (floatval($it['scrap_qty']) > 0) echo ' • Scrap: ' . number_format(floatval($it['scrap_qty']), 1); ?>
                                            <?php else: ?>
                                                Waiting for material arrival at factory
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php if ($ms === 'Received at Factory' && $rem_q > 0.01): ?>
                                        <button type="button" class="srl-btn srl-btn-primary" style="padding:4px 9px;font-size:11px;"
                                            onclick="openSrnDispModal(<?php echo intval($it['id']); ?>,'<?php echo $plbl_js; ?>','<?php echo $def_js; ?>',<?php echo $rem_q; ?>)">
                                            Restock / Rework / Scrap
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<!-- TAB 2: RETURNED FG QUARANTINE (WITH KAMI / DEFECT — SEPARATE FROM GOOD FG) -->
<div id="srn_panel_quarantine" style="display:none;">
    <div class="srl-card" style="padding:0;overflow:hidden;">
        <?php if (empty($quarantine)): ?>
            <div style="text-align:center;padding:36px 20px;">
                <div style="font-size:15px;font-weight:800;">No Items in Returned FG Quarantine</div>
                <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin-top:4px;">Once a Customer Sales Return is marked <strong>Received at Factory</strong>, returned items appear here (separate from Good FG) with their defect details for Restock / Rework / Scrap action.</div>
            </div>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="srl-tbl">
                    <thead>
                        <tr>
                            <th>SRN / Inv &amp; Rec Date</th>
                            <th>Customer</th>
                            <th>FG Product / Grade / Spools</th>
                            <th>Reported Kami / Defect</th>
                            <th>Received Wt</th>
                            <th>Quarantine Rem.</th>
                            <th>Action Taken</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quarantine as $q):
                            $rem_q = floatval($q['remaining_quarantine_qty']);
                            $plbl_js = htmlspecialchars($q['product_name'] . ($q['grade_name'] ? ' (' . $q['grade_name'] . ')' : ''), ENT_QUOTES);
                            $def_js = htmlspecialchars($q['defect_category'] . ($q['defect_details'] ? ' — ' . $q['defect_details'] : ''), ENT_QUOTES);
                        ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($q['srn_no']); ?></strong>
                                <div style="font-size:11px;color:var(--erp-text-muted,#64748b);">Inv #<?php echo htmlspecialchars($q['dispatch_no']); ?> &bull; Rec: <?php echo !empty($q['received_date']) ? date('d M Y', strtotime($q['received_date'])) : '-'; ?></div>
                            </td>
                            <td style="font-weight:700;"><?php echo htmlspecialchars($q['customer_name']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($q['product_name']); ?></strong>
                                <?php if (!empty($q['grade_name'])): ?> <span class="srl-badge srl-b-neu"><?php echo htmlspecialchars($q['grade_name']); ?></span><?php endif; ?>
                                <?php if (!empty($q['returned_spool_nos'])): ?><div style="font-size:11px;color:#e37209;font-weight:700;">Spools: <?php echo htmlspecialchars($q['returned_spool_nos']); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <strong style="color:#b91c1c;"><?php echo htmlspecialchars($q['defect_category']); ?></strong>
                                <?php if (!empty($q['defect_details'])): ?><div style="font-size:11px;color:var(--erp-text-muted,#64748b);"><?php echo htmlspecialchars($q['defect_details']); ?></div><?php endif; ?>
                            </td>
                            <td style="font-weight:700;"><?php echo number_format(floatval($q['return_qty']), 2); ?> Kg</td>
                            <td style="font-weight:900;color:<?php echo $rem_q > 0.01 ? '#e37209' : '#16a34a'; ?>;"><?php echo number_format($rem_q, 2); ?> Kg</td>
                            <td style="font-size:11px;">
                                <span class="srl-badge <?php echo $rem_q > 0.01 ? 'srl-b-amb' : 'srl-b-grn'; ?>"><?php echo htmlspecialchars($q['disposition_status']); ?></span>
                                <div style="margin-top:2px;color:var(--erp-text-muted,#64748b);">
                                    <?php if (floatval($q['restocked_qty']) > 0) echo 'FG Restock: <b>' . number_format(floatval($q['restocked_qty']), 1) . ' Kg</b> '; ?>
                                    <?php if (floatval($q['rework_qty']) > 0) echo 'Rework: <b>' . number_format(floatval($q['rework_qty']), 1) . ' Kg</b>' . ($q['rework_target_product_name'] ? ' (&rarr; ' . htmlspecialchars($q['rework_target_product_name']) . ')' : '') . ' '; ?>
                                    <?php if (floatval($q['scrap_qty']) > 0) echo 'Scrap: <b>' . number_format(floatval($q['scrap_qty']), 1) . ' Kg</b> (₹' . number_format(floatval($q['scrap_value']), 0) . ')'; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($rem_q > 0.01): ?>
                                    <button type="button" class="srl-btn srl-btn-primary" style="padding:5px 10px;font-size:11px;white-space:nowrap;"
                                        onclick="openSrnDispModal(<?php echo intval($q['id']); ?>,'<?php echo $plbl_js; ?>','<?php echo $def_js; ?>',<?php echo $rem_q; ?>)">
                                        Take Action
                                    </button>
                                <?php else: ?>
                                    <span style="font-size:11px;color:#16a34a;font-weight:700;">Settled ✓</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
