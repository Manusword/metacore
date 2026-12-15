<?php
$tot_coils = count($rows);
$tot_wt = 0.0; $pend_wt = 0.0; $transit_wt = 0.0; $ret_wt = 0.0;
$tot_val = 0.0; $pend_settle_val = 0.0; $settled_val = 0.0;
foreach ($rows as $r) {
    $w = floatval($r['coil_weight']);
    $v = isset($r['calc_total']) ? floatval($r['calc_total']) : ($w * floatval($r['unit_rate']));
    $tot_wt += $w;
    $tot_val += $v;
    if ($r['return_status'] === 'Returned') $ret_wt += $w;
    elseif ($r['return_status'] === 'In Transit') $transit_wt += $w;
    else $pend_wt += $w;

    $st = isset($r['settlement_status']) ? $r['settlement_status'] : 'Pending';
    if ($st === 'Pending') $pend_settle_val += $v;
    else $settled_val += $v;
}
?>
<div class="rmrej-kpis">
    <div class="rmrej-kpi" style="border-left:4px solid #dc2626;">
        <div class="k">Total Rejected Coils</div>
        <div class="v" style="color:#dc2626;"><?php echo $tot_coils; ?></div>
        <div class="s"><?php echo number_format($tot_wt, 2); ?> Kg total rejected</div>
    </div>
    <div class="rmrej-kpi" style="border-left:4px solid #e37209;">
        <div class="k">At Factory (Pending Return)</div>
        <div class="v" style="color:#e37209;"><?php echo number_format($pend_wt, 2); ?> Kg</div>
        <div class="s"><?php echo $transit_wt > 0 ? ('In Transit: ' . number_format($transit_wt, 2) . ' Kg') : 'Lying in QC Reject Quarantine'; ?></div>
    </div>
    <div class="rmrej-kpi" style="border-left:4px solid #16a34a;">
        <div class="k">Returned to Supplier</div>
        <div class="v" style="color:#16a34a;"><?php echo number_format($ret_wt, 2); ?> Kg</div>
        <div class="s">Challan / RGP dispatched</div>
    </div>
    <div class="rmrej-kpi" style="border-left:4px solid #2563eb;">
        <div class="k">Total Debit Value (Incl. GST)</div>
        <div class="v" style="color:#2563eb;">₹<?php echo number_format($tot_val, 0); ?></div>
        <div class="s">Settled: ₹<?php echo number_format($settled_val, 0); ?></div>
    </div>
    <div class="rmrej-kpi" style="border-left:4px solid #d97706;">
        <div class="k">Settlement Pending</div>
        <div class="v" style="color:<?php echo $pend_settle_val > 0 ? '#dc2626' : '#16a34a'; ?>;">₹<?php echo number_format($pend_settle_val, 0); ?></div>
        <div class="s">DN / Refund / Replacement open</div>
    </div>
</div>

<div class="rmrej-card" style="padding:0;overflow:hidden;">
    <?php if (empty($rows)): ?>
        <div style="text-align:center;padding:38px 20px;">
            <div style="font-size:15px;font-weight:800;color:var(--erp-text-strong,#0f172a);">No Rejected RM Coils Found</div>
            <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin-top:4px;">Any coil marked Reject during Incoming RM QC (or later failed from Deviation) will automatically appear here.</div>
        </div>
    <?php else: ?>
        <div style="overflow-x:auto;">
            <table class="rmrej-tbl">
                <thead>
                    <tr>
                        <th>RM QC / Inv No.</th>
                        <th>Supplier &amp; Ledger</th>
                        <th>RM Product / Coil</th>
                        <th>Rejected Wt &amp; Value</th>
                        <th>Test Failure / Reason</th>
                        <th>Material Location</th>
                        <th>Payment &amp; Settlement</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r):
                        $taxable = isset($r['calc_taxable']) ? floatval($r['calc_taxable']) : (floatval($r['coil_weight']) * floatval($r['unit_rate']));
                        $gst_p   = isset($r['calc_gst_per']) ? floatval($r['calc_gst_per']) : 0;
                        $gst_a   = isset($r['calc_gst_amt']) ? floatval($r['calc_gst_amt']) : 0;
                        $tot_v   = isset($r['calc_total']) ? floatval($r['calc_total']) : $taxable;
                        $sup_pay = isset($r['supplier_payable']) ? floatval($r['supplier_payable']) : 0;
                        $rs      = $r['return_status'];
                        $is_ret  = ($rs === 'Returned');
                        $is_tr   = ($rs === 'In Transit');
                        $settle  = !empty($r['settlement_status']) ? $r['settlement_status'] : 'Pending';
                        $res_typ = !empty($r['supplier_resolution']) ? $r['supplier_resolution'] : 'Debit Note / Adjust Payable';
                        $insp_dt = (!empty($r['inspection_date']) && $r['inspection_date'] !== '0000-00-00') ? date('d M Y', strtotime($r['inspection_date'])) : '-';
                        $lbl_str = $r['coil_no'] . ' • ' . $r['product_name'] . ' (' . number_format(floatval($r['coil_weight']), 2) . ' Kg)';
                        $modal_payload = htmlspecialchars(json_encode(array(
                            'id'                      => intval($r['id']),
                            'label'                   => $lbl_str,
                            'supplier_name'           => $r['supplier_name'],
                            'supplier_payable'        => $sup_pay,
                            'taxable'                 => $taxable,
                            'gst_per'                 => $gst_p,
                            'gst_amt'                 => $gst_a,
                            'total'                   => $tot_v,
                            'return_status'           => $rs,
                            'return_date'             => !empty($r['return_date']) ? $r['return_date'] : date('Y-m-d'),
                            'return_challan_no'       => $r['return_challan_no'],
                            'debit_note_no'           => $r['debit_note_no'],
                            'return_vehicle_no'       => $r['return_vehicle_no'],
                            'return_remarks'          => $r['return_remarks'],
                            'supplier_resolution'     => $res_typ,
                            'supplier_payment_status' => !empty($r['supplier_payment_status']) ? $r['supplier_payment_status'] : ($sup_pay <= 1 ? 'Paid' : 'Unpaid'),
                            'po_reopened'             => intval($r['po_reopened']),
                        )), ENT_QUOTES);
                        $lbl_js = htmlspecialchars($lbl_str, ENT_QUOTES);
                        $sup_js = htmlspecialchars($r['supplier_name'], ENT_QUOTES);
                    ?>
                    <tr>
                        <td>
                            <div style="font-weight:800;"><?php echo htmlspecialchars($r['rm_qc_no']); ?></div>
                            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);">Inv: <?php echo htmlspecialchars($r['invoice_no']); ?> &bull; <?php echo $insp_dt; ?></div>
                        </td>
                        <td>
                            <div style="font-weight:700;"><?php echo htmlspecialchars($r['supplier_name']); ?></div>
                            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);">
                                <?php if (!empty($r['supplier_mob'])): ?>📞 <?php echo htmlspecialchars($r['supplier_mob']); ?><?php endif; ?>
                            </div>
                            <div style="font-size:10.5px;margin-top:2px;font-weight:700;color:<?php echo $sup_pay > 1 ? '#d97706' : '#16a34a'; ?>;">
                                <?php echo $sup_pay > 1 ? ('Payable: ₹' . number_format($sup_pay, 0)) : ('Paid / Bal: ₹' . number_format(abs($sup_pay), 0)); ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:800;color:#e37209;"><?php echo htmlspecialchars($r['product_name']); ?></div>
                            <div style="font-size:11px;font-weight:700;"><?php echo htmlspecialchars($r['coil_no']); ?> <span style="font-weight:400;color:var(--erp-text-muted,#64748b);">• Heat: <?php echo htmlspecialchars($r['heat_no'] ?: '-'); ?></span></div>
                            <div style="font-size:10.5px;color:var(--erp-text-muted,#64748b);"><?php echo htmlspecialchars($r['material_type'] . ($r['grade_name'] ? ' • Grade ' . $r['grade_name'] : '')); ?></div>
                        </td>
                        <td style="white-space:nowrap;">
                            <div style="font-weight:900;color:#dc2626;"><?php echo number_format(floatval($r['coil_weight']), 2); ?> Kg</div>
                            <div style="font-weight:800;">₹<?php echo number_format($tot_v, 0); ?></div>
                            <div style="font-size:10.5px;color:var(--erp-text-muted,#64748b);">Base ₹<?php echo number_format($taxable, 0); ?><?php echo $gst_p > 0 ? (' + ' . $gst_p . '% GST') : ''; ?></div>
                        </td>
                        <td>
                            <div style="font-size:12px;font-weight:600;"><?php echo htmlspecialchars($r['reject_reason'] ?: $r['remarks'] ?: 'Rejected in Incoming RM QC'); ?></div>
                            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);">
                                Dia: <?php echo floatval($r['obs_dia']) > 0 ? number_format(floatval($r['obs_dia']), 3) : '-'; ?>mm &bull;
                                UTS: <?php echo floatval($r['uts_kgf_mm2']) > 0 ? number_format(floatval($r['uts_kgf_mm2']), 1) : '-'; ?> kgf/mm²
                                <?php if (intval($r['was_deviation']) === 1): ?>
                                    <span class="rmrej-badge rmrej-b-dev" style="margin-left:4px;">Failed from Deviation</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if ($is_ret): ?>
                                <span class="rmrej-badge rmrej-b-ret">Returned to Supplier ✓</span>
                                <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:2px;">
                                    <?php echo !empty($r['return_date']) ? date('d M Y', strtotime($r['return_date'])) : ''; ?>
                                    <?php if (!empty($r['return_challan_no'])): ?> &bull; RGP: <?php echo htmlspecialchars($r['return_challan_no']); ?><?php endif; ?>
                                    <?php if (!empty($r['return_vehicle_no'])): ?><br>Veh: <?php echo htmlspecialchars($r['return_vehicle_no']); ?><?php endif; ?>
                                </div>
                            <?php elseif ($is_tr): ?>
                                <span class="rmrej-badge rmrej-b-dev">In Transit to Supplier</span>
                                <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:2px;">
                                    RGP: <?php echo htmlspecialchars($r['return_challan_no'] ?: '-'); ?>
                                    <?php if (!empty($r['return_vehicle_no'])): ?> &bull; <?php echo htmlspecialchars($r['return_vehicle_no']); ?><?php endif; ?>
                                </div>
                            <?php else: ?>
                                <span class="rmrej-badge rmrej-b-pend">At Factory Quarantine</span>
                                <div style="font-size:10.5px;color:#dc2626;margin-top:2px;">Not yet dispatched to supplier</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="font-size:11px;font-weight:700;"><?php echo htmlspecialchars($res_typ); ?></div>
                            <?php if ($settle === 'Adjusted in Ledger'): ?>
                                <span class="rmrej-badge rmrej-b-ret" style="margin-top:2px;">DN Adjusted in Ledger ✓</span>
                            <?php elseif ($settle === 'Refund Received'): ?>
                                <span class="rmrej-badge rmrej-b-ret" style="margin-top:2px;">Refund Recd ₹<?php echo number_format(floatval($r['supplier_refund_amt']), 0); ?> ✓</span>
                            <?php elseif ($settle === 'Replacement Received'): ?>
                                <span class="rmrej-badge rmrej-b-ret" style="margin-top:2px;">Replacement Recd ✓</span>
                            <?php else: ?>
                                <span class="rmrej-badge rmrej-b-pend" style="margin-top:2px;">Settlement Pending</span>
                            <?php endif; ?>
                            <div style="font-size:10.5px;color:var(--erp-text-muted,#64748b);margin-top:2px;">
                                <?php if (!empty($r['debit_note_no'])): ?>DN: <strong><?php echo htmlspecialchars($r['debit_note_no']); ?></strong><?php endif; ?>
                                <?php if (!empty($r['dn_voucher_no'])): ?> &bull; <span style="color:#16a34a;font-weight:700;">Acc: <?php echo htmlspecialchars($r['dn_voucher_no']); ?></span><?php elseif ($is_ret && $res_typ !== 'Replacement from Supplier'): ?> &bull; <span style="color:#dc2626;font-weight:700;">No Acc Voucher!</span><?php endif; ?>
                                <?php if (!empty($r['refund_voucher_no'])): ?><br><span style="color:#16a34a;font-weight:700;">Receipt: <?php echo htmlspecialchars($r['refund_voucher_no']); ?></span><?php endif; ?>
                                <?php if (!empty($r['replacement_ref'])): ?><br>Repl Ref: <?php echo htmlspecialchars($r['replacement_ref']); ?><?php endif; ?>
                                <?php if (intval($r['po_reopened']) === 1): ?><br><span style="color:#2563eb;font-weight:700;">PO Qty Re-opened</span><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                <?php if (!$is_ret && !$is_tr): ?>
                                    <button type="button" class="rmrej-btn rmrej-btn-primary" style="padding:5px 10px;font-size:11px;white-space:nowrap;"
                                        onclick='openRmReturnModal(<?php echo $modal_payload; ?>)'>
                                        Return &amp; DN
                                    </button>
                                <?php else: ?>
                                    <a target="_blank" href="<?php echo site_url('Qc/rm_return_print/' . intval($r['id'])); ?>" class="rmrej-btn rmrej-btn-primary" style="padding:4px 9px;font-size:11px;text-decoration:none;white-space:nowrap;">
                                        Print
                                    </a>
                                    <button type="button" class="rmrej-btn" style="padding:4px 9px;font-size:11px;white-space:nowrap;"
                                        onclick='openRmReturnModal(<?php echo $modal_payload; ?>)'>
                                        Edit / DN
                                    </button>
                                <?php endif; ?>

                                <?php if (($is_ret || $is_tr) && $settle === 'Pending' && ($res_typ === 'Refund from Supplier' || $r['supplier_payment_status'] === 'Paid')): ?>
                                    <button type="button" class="rmrej-btn rmrej-btn-green" style="padding:4px 9px;font-size:11px;white-space:nowrap;"
                                        onclick="openRmRefundModal(<?php echo intval($r['id']); ?>,'<?php echo $lbl_js; ?>','<?php echo $sup_js; ?>',<?php echo $tot_v; ?>)">
                                        Record Refund
                                    </button>
                                <?php endif; ?>

                                <?php if (($is_ret || $is_tr) && $settle === 'Pending' && $res_typ === 'Replacement from Supplier'): ?>
                                    <button type="button" class="rmrej-btn rmrej-btn-green" style="padding:4px 9px;font-size:11px;white-space:nowrap;"
                                        onclick="openRmReplaceModal(<?php echo intval($r['id']); ?>,'<?php echo $lbl_js; ?>','<?php echo $sup_js; ?>')">
                                        Repl. Recd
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
