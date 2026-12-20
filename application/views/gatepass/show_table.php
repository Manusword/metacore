<?php
$sum = isset($summary) ? $summary : array();
$open_cnt = intval($sum['rgp_out_cnt'] ?? 0) + intval($sum['rgp_partial_cnt'] ?? 0);
$over_cnt = intval($sum['rgp_overdue_cnt'] ?? 0);
$fmt_dt = function($d) { return (!empty($d) && $d !== '0000-00-00') ? date('d M Y', strtotime($d)) : '-'; };
?>
<div class="gpr-kpis">
    <div class="gpr-kpi" style="border-left:4px solid #e37209;">
        <div class="k">RGP Outside Factory (Open)</div>
        <div class="v" style="color:<?php echo $open_cnt > 0 ? '#e37209' : '#16a34a'; ?>;"><?php echo $open_cnt; ?></div>
        <div class="s"><?php echo number_format(floatval($sum['outside_qty'] ?? 0), 2); ?> Pending Qty • <?php echo intval($sum['rgp_partial_cnt'] ?? 0); ?> Partial</div>
    </div>
    <div class="gpr-kpi" style="border-left:4px solid #dc2626;">
        <div class="k">Overdue RGP (Past Due Date)</div>
        <div class="v" style="color:<?php echo $over_cnt > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo $over_cnt; ?></div>
        <div class="s">Immediate follow-up required</div>
    </div>
    <div class="gpr-kpi" style="border-left:4px solid #d97706;">
        <div class="k">Est. Value Outside Factory</div>
        <div class="v">₹<?php echo number_format(floatval($sum['outside_val'] ?? 0), 0); ?></div>
        <div class="s">Open RGP asset / part value</div>
    </div>
    <div class="gpr-kpi" style="border-left:4px solid #16a34a;">
        <div class="k">RGP Returned &amp; Closed</div>
        <div class="v" style="color:#16a34a;"><?php echo intval($sum['rgp_returned_cnt'] ?? 0); ?></div>
        <div class="s">Out of <?php echo intval($sum['total_rgp'] ?? 0); ?> total RGP</div>
    </div>
    <div class="gpr-kpi" style="border-left:4px solid #2563eb;">
        <div class="k">NRGP Issued (Non-Returnable)</div>
        <div class="v" style="color:#2563eb;"><?php echo intval($sum['total_nrgp'] ?? 0); ?></div>
        <div class="s">Est. Val: ₹<?php echo number_format(floatval($sum['nrgp_val'] ?? 0), 0); ?></div>
    </div>
</div>

<div class="gpr-card" style="padding:0;overflow:hidden;">
    <?php if (empty($rows)): ?>
        <div style="text-align:center;padding:38px 20px;">
            <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">No RGP / NRGP Gate Passes Found</div>
            <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin:6px 0 14px;">Create a Returnable Gate Pass (RGP) for repairs/calibration or a Non-Returnable Gate Pass (NRGP) for scrap/samples.</div>
            <button type="button" class="gpr-btn gpr-btn-primary" onclick="showPage('Gatepass/add')">+ Create RGP</button>
            <button type="button" class="gpr-btn gpr-btn-blue" onclick="showPage('Gatepass/nrgp_add')">+ Create NRGP</button>
        </div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="gpr-tbl">
                <thead>
                    <tr>
                        <th>Pass No. &amp; Date</th>
                        <th>Party &amp; Purpose</th>
                        <th>Machine / Breakdown</th>
                        <th>Items, Fault &amp; Work Scope</th>
                        <th>Return &amp; Invoice Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $is_rgp  = ($r['pass_type'] === 'RGP');
                        $is_canc = ($r['status'] === 'Cancelled');
                        $is_open = ($is_rgp && !$is_canc && in_array($r['return_status'], array('Out - Pending Return', 'Partial Returned'), true));
                        $rs = $r['return_status'];
                        $bcls = $is_canc ? 'gpr-b-canc' : ($rs === 'Returned' ? 'gpr-b-ret' : ($r['is_overdue'] ? 'gpr-b-over' : ($is_rgp ? 'gpr-b-out' : 'gpr-b-nrgp')));
                    ?>
                    <tr style="<?php echo $is_canc ? 'opacity:0.55;' : ''; ?>">
                        <td style="white-space:nowrap;">
                            <div>
                                <span class="gpr-badge <?php echo $is_rgp ? 'gpr-b-rgp' : 'gpr-b-nrgp'; ?>"><?php echo htmlspecialchars($r['pass_type']); ?></span>
                                <strong style="margin-left:4px;"><?php echo htmlspecialchars($r['pass_no']); ?></strong>
                            </div>
                            <div style="font-size:11px;color:var(--erp-text-muted);margin-top:3px;">
                                Out: <?php echo $fmt_dt($r['pass_date']); ?><?php echo !empty($r['out_time']) ? (' ' . htmlspecialchars($r['out_time'])) : ''; ?>
                            </div>
                            <?php if ($is_rgp && !empty($r['expected_return_date'])): ?>
                                <div style="font-size:11px;font-weight:700;color:<?php echo $r['is_overdue'] ? '#dc2626' : 'var(--erp-text-muted)'; ?>;">
                                    Due: <?php echo $fmt_dt($r['expected_return_date']); ?>
                                    <?php if ($r['is_overdue']): ?> (Overdue <?php echo intval($r['overdue_days']); ?>d!)<?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($r['vehicle_no'])): ?>
                                <div style="font-size:10.5px;color:var(--erp-text-muted);">Veh: <?php echo htmlspecialchars($r['vehicle_no']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-weight:800;"><?php echo htmlspecialchars($r['party_name']); ?></div>
                            <div style="font-size:11px;color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['party_type']); ?><?php echo !empty($r['party_mobile']) ? (' • 📞 ' . htmlspecialchars($r['party_mobile'])) : ''; ?></div>
                            <div style="font-size:11px;font-weight:700;color:#e37209;margin-top:2px;"><?php echo htmlspecialchars($r['purpose_category']); ?></div>
                            <?php if (floatval($r['total_approx_value']) > 0): ?>
                                <div style="font-size:10.5px;color:var(--erp-text-muted);">Est. Val: ₹<?php echo number_format(floatval($r['total_approx_value']), 0); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($r['machine_name'])): ?>
                                <div style="font-weight:800;color:#2563eb;"><?php echo htmlspecialchars($r['machine_name']); ?></div>
                                <?php if (intval($r['breakdown_id']) > 0): ?>
                                    <div style="font-size:11px;color:#dc2626;font-weight:700;margin-top:2px;">
                                        <a href="javascript:void(0)" onclick="showPage('Maintenance/add_breakdown/<?php echo intval($r['breakdown_id']); ?>')" style="color:#dc2626;text-decoration:underline;">
                                            BD #<?php echo intval($r['breakdown_id']); ?> [<?php echo htmlspecialchars($r['bd_status'] ?: 'Open'); ?>]
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="font-size:11px;color:var(--erp-text-muted);">General / Non-Machine</span>
                            <?php endif; ?>
                            <?php if (!empty($r['department'])): ?>
                                <div style="font-size:10.5px;color:var(--erp-text-muted);margin-top:2px;">Dept: <?php echo htmlspecialchars($r['department']); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php foreach ($r['items'] as $it): ?>
                                <div style="padding:3px 0;border-bottom:1px dashed var(--erp-border,#e2e8f0);">
                                    <strong><?php echo htmlspecialchars($it['item_name']); ?></strong>
                                    <?php if (!empty($it['part_serial_no'])): ?><span style="font-size:10.5px;color:var(--erp-text-muted);"> [<?php echo htmlspecialchars($it['part_serial_no']); ?>]</span><?php endif; ?>
                                    &mdash; <strong><?php echo number_format(floatval($it['qty']), 2); ?> <?php echo htmlspecialchars($it['unit']); ?></strong>
                                    <?php if ($is_rgp): ?>
                                        <span style="font-size:10.5px;color:<?php echo floatval($it['returned_qty']) >= floatval($it['qty']) ? '#16a34a' : '#e37209'; ?>;font-weight:700;">
                                            (Ret: <?php echo number_format(floatval($it['returned_qty']), 2); ?>)
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($it['fault_description'])): ?>
                                        <div style="font-size:10.5px;color:#dc2626;">Fault: <?php echo htmlspecialchars($it['fault_description']); ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($it['work_to_be_done']) || !empty($it['expected_part_change'])): ?>
                                        <div style="font-size:10.5px;color:var(--erp-text-muted);">
                                            <?php if (!empty($it['work_to_be_done'])): ?>Work: <?php echo htmlspecialchars($it['work_to_be_done']); ?><?php endif; ?>
                                            <?php if (!empty($it['expected_part_change'])): ?> • Part: <?php echo htmlspecialchars($it['expected_part_change']); ?><?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td>
                            <span class="gpr-badge <?php echo $bcls; ?>">
                                <?php echo $r['is_overdue'] ? 'OVERDUE (' . intval($r['overdue_days']) . 'd)' : htmlspecialchars($rs === 'Not Applicable' ? 'NRGP Issued' : $rs); ?>
                            </span>
                            <?php if (!empty($r['returns'])):
                                $last = $r['returns'][0];
                            ?>
                                <div style="font-size:11px;margin-top:4px;">
                                    <div><strong><?php echo htmlspecialchars($last['return_condition']); ?></strong> (<?php echo $fmt_dt($last['return_date']); ?>)</div>
                                    <?php if (!empty($last['parts_changed'])): ?>
                                        <div style="color:#e37209;font-weight:700;">Parts: <?php echo htmlspecialchars($last['parts_changed']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($last['billing_type'] === 'With Repair Invoice'): ?>
                                        <div style="color:#2563eb;font-weight:700;">
                                            Inv: <?php echo htmlspecialchars($last['invoice_no']); ?> (<?php echo $fmt_dt($last['invoice_date']); ?>)
                                            <?php if (intval($last['linked_invoice_id']) > 0): ?> <span style="color:#16a34a;">[Linked ✓]</span><?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div style="color:#16a34a;font-weight:700;">Direct Return (<?php echo htmlspecialchars($last['no_invoice_reason'] ?: 'Warranty / Free'); ?>)</div>
                                    <?php endif; ?>
                                </div>
                            <?php elseif ($is_open): ?>
                                <div style="font-size:11px;color:var(--erp-text-muted);margin-top:3px;">
                                    Pending: <strong><?php echo number_format(floatval($r['pending_qty']), 2); ?></strong> • Out <?php echo intval($r['days_out']); ?>d
                                </div>
                            <?php endif; ?>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="display:flex;gap:5px;flex-wrap:wrap;max-width:190px;">
                                <?php if ($is_open): ?>
                                    <button type="button" class="gpr-btn gpr-btn-green" style="padding:4px 9px;font-size:11px;"
                                        onclick="openGpReturnModal(<?php echo intval($r['id']); ?>)">
                                        Receive Return
                                    </button>
                                <?php endif; ?>
                                <?php if (!empty($r['returns'])): ?>
                                    <button type="button" class="gpr-btn" style="padding:4px 8px;font-size:11px;"
                                        onclick="openGpHistoryModal(<?php echo intval($r['id']); ?>)">
                                        History (<?php echo count($r['returns']); ?>)
                                    </button>
                                <?php endif; ?>
                                <a target="_blank" href="<?php echo site_url('Gatepass/print_pass/' . intval($r['id'])); ?>" class="gpr-btn gpr-btn-primary" style="padding:4px 9px;font-size:11px;text-decoration:none;">
                                    Print
                                </a>
                                <button type="button" class="gpr-btn" style="padding:4px 8px;font-size:11px;border-color:#2563eb;color:#2563eb;"
                                    onclick="openErpMailModal({ previewUrl: '<?php echo site_url('Gatepass/mail_preview/' . intval($r['id'])); ?>', sendUrl: '<?php echo site_url('Gatepass/mail_send'); ?>' })">
                                    &#9993; Mail
                                </button>
                                <button type="button" class="gpr-btn" style="padding:4px 8px;font-size:11px;border-color:#9333ea;color:#9333ea;"
                                    onclick="openMediaProofModal('gatepass', <?php echo intval($r['id']); ?>, '<?php echo htmlspecialchars($r['pass_no'], ENT_QUOTES); ?>')">
                                    &#128247; Photos
                                </button>
                                <?php if (!$is_canc): ?>
                                    <button type="button" class="gpr-btn" style="padding:4px 8px;font-size:11px;"
                                        onclick="showPage('Gatepass/add/edit/<?php echo intval($r['id']); ?>')">
                                        Edit
                                    </button>
                                    <button type="button" class="gpr-btn" style="padding:4px 8px;font-size:11px;color:#dc2626;"
                                        onclick="cancelGatePass(<?php echo intval($r['id']); ?>,'<?php echo htmlspecialchars($r['pass_no'], ENT_QUOTES); ?>')">
                                        Cancel
                                    </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
