<?php
$d     = isset($dash) && is_array($dash) ? $dash : array();
$p     = isset($d['purchase']) ? $d['purchase'] : array();
$s     = isset($d['sales']) ? $d['sales'] : array();
$rgp   = isset($d['rgp']) ? $d['rgp'] : array();
$queue = isset($d['action_queue']) ? $d['action_queue'] : array();

$p_stuck_cnt = 0; $s_stuck_cnt = 0; $r_stuck_cnt = 0;
foreach ($queue as $qrow) {
    if ($qrow['side'] === 'Purchase') $p_stuck_cnt++;
    elseif ($qrow['side'] === 'RGP') $r_stuck_cnt++;
    else $s_stuck_cnt++;
}
$total_stuck = count($queue);
$fmt_dt = function($dt) {
    return (!empty($dt) && $dt !== '0000-00-00') ? date('d M Y', strtotime($dt)) : '-';
};
?>
<style>
.rcd-wrap { padding: 14px 16px 38px; color: var(--erp-text, #1e293b); }
.rcd-banner {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 13px; padding: 16px 20px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    position: relative; overflow: hidden;
}
.rcd-banner::before {
    content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px;
    background: linear-gradient(180deg, #dc2626, #e37209);
}
.rcd-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; flex-wrap: wrap; gap: 9px; }
.rcd-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 4px 0 0; }
.rcd-pill-alert { padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; }
.rcd-pill-red   { background: rgba(220,38,38,0.14); color: #b91c1c; border: 1px solid rgba(220,38,38,0.32); }
.rcd-pill-green { background: rgba(22,163,74,0.14); color: #15803d; border: 1px solid rgba(22,163,74,0.32); }
.rcd-pill-amber { background: rgba(217,119,6,0.16); color: #b45309; border: 1px solid rgba(217,119,6,0.32); }
.rcd-pill-blue  { background: rgba(37,99,235,0.14); color: #1d4ed8; border: 1px solid rgba(37,99,235,0.32); }
html[data-theme="dark"] .rcd-pill-red   { color: #fca5a5; }
html[data-theme="dark"] .rcd-pill-green { color: #86efac; }
html[data-theme="dark"] .rcd-pill-amber { color: #fde68a; }
html[data-theme="dark"] .rcd-pill-blue  { color: #93c5fd; }

.rcd-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
    font-size: 11.5px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.rcd-btn:hover { border-color: #e37209; color: #e37209; }
.rcd-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.rcd-btn-primary:hover { background: #c25e00; }

.rcd-sec-lbl {
    font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px;
    color: var(--erp-text-muted, #64748b); margin: 4px 0 8px; display: flex; align-items: center; justify-content: space-between;
}
.rcd-grid4 { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 10px; margin-bottom: 14px; }
.rcd-kpi {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 11px; padding: 12px 15px; cursor: pointer; transition: transform 0.12s ease, border-color 0.12s ease;
}
.rcd-kpi:hover { transform: translateY(-1px); border-color: #e37209; }
.rcd-kpi .k { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rcd-kpi .v { font-size: 21px; font-weight: 900; margin-top: 3px; color: var(--erp-text-strong, #0f172a); }
.rcd-kpi .s { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.rcd-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.rcd-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border, #e2e8f0); padding-bottom: 10px; }
.rcd-tab {
    padding: 6px 13px; border-radius: 8px; font-size: 12px; font-weight: 800; cursor: pointer;
    border: 1px solid var(--erp-border-strong, #cbd5e1); background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.rcd-tab.active { background: #e37209; border-color: #e37209; color: #fff !important; }

.rcd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.rcd-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10.5px; font-weight: 800; text-transform: uppercase; padding: 8px 8px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.rcd-tbl td { padding: 8px 8px; border-bottom: 1px solid var(--erp-border, #e2e8f0); color: var(--erp-text-strong, #0f172a); vertical-align: middle; }
.rcd-tbl tr:hover td { background: var(--erp-row-hover, rgba(227,114,9,0.04)); }
</style>

<div class="main-content rcd-wrap">
    <!-- TOP COMMAND BANNER -->
    <div class="rcd-banner">
        <div>
            <h2 class="rcd-title">
                <i class="i-Repeat-2" style="color:#e37209;"></i>
                Purchase &amp; Sales Return Control Dashboard
                <?php if ($total_stuck > 0): ?>
                    <span class="rcd-pill-alert rcd-pill-red"><?php echo $total_stuck; ?> Stuck / Open Action<?php echo $total_stuck > 1 ? 's' : ''; ?></span>
                <?php else: ?>
                    <span class="rcd-pill-alert rcd-pill-green">All Returns Clear &amp; Settled ✓</span>
                <?php endif; ?>
            </h2>
            <p class="rcd-sub">Live Control Tower for Incoming RM Hold, Rejected RM Supplier Returns, Debit Notes / Refunds, Cancelled Purchase Bills, Customer Sales Returns, Pickup Transit &amp; FG Quarantine &bull; Updated: <?php echo htmlspecialchars($d['generated_at'] ?? date('d M Y')); ?></p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:7px;">
            <button type="button" class="rcd-btn" onclick="showPage('Qc/rm_reject_list')">Rejected RM Return</button>
            <button type="button" class="rcd-btn" onclick="showPage('Dispatch/sales_return_list')">Sales Return List</button>
            <button type="button" class="rcd-btn" onclick="showPage('Gatepass/list_all')">RGP &amp; NRGP Register</button>
            <button type="button" class="rcd-btn rcd-btn-primary" onclick="showPage('Gatepass/add')">+ New RGP</button>
            <button type="button" class="rcd-btn rcd-btn-primary" onclick="showPage('Dispatch/sales_return_add')">+ Sales Return</button>
            <button type="button" class="rcd-btn" onclick="showPage('Welcome/returns_dashboard')">↻ Refresh</button>
        </div>
    </div>

    <!-- PURCHASE RETURN PIPELINE -->
    <div class="rcd-sec-lbl">
        <span>1. Purchase Return, Incoming RM QC Hold &amp; Supplier Settlement Status</span>
        <span style="font-weight:700;color:#e37209;">Settled Purchase Returns: ₹<?php echo number_format(floatval($p['settled_val'] ?? 0), 0); ?></span>
    </div>
    <div class="rcd-grid4">
        <div class="rcd-kpi" style="border-left:4px solid #d97706;" onclick="showPage('Qc/rm_qc_add')">
            <div class="k">RM Stuck in QC Hold</div>
            <div class="v" style="color:<?php echo intval($p['pending_qc_cnt'] ?? 0) > 0 ? '#d97706' : '#16a34a'; ?>;">
                <?php echo number_format(floatval($p['pending_qc_kg'] ?? 0), 1); ?> Kg
            </div>
            <div class="s"><?php echo intval($p['pending_qc_cnt'] ?? 0); ?> RM invoice line(s) awaiting QC • ₹<?php echo number_format(floatval($p['pending_qc_val'] ?? 0), 0); ?></div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #dc2626;" onclick="showPage('Qc/rm_reject_list')">
            <div class="k">Rejected RM At Factory / Transit</div>
            <div class="v" style="color:<?php echo (floatval($p['at_factory_kg'] ?? 0) + floatval($p['in_transit_kg'] ?? 0)) > 0 ? '#dc2626' : '#16a34a'; ?>;">
                <?php echo number_format(floatval($p['at_factory_kg'] ?? 0) + floatval($p['in_transit_kg'] ?? 0), 1); ?> Kg
            </div>
            <div class="s">At Factory: <?php echo intval($p['at_factory_cnt'] ?? 0); ?> coil(s) &bull; In Transit: <?php echo intval($p['in_transit_cnt'] ?? 0); ?> &bull; Returned: <?php echo number_format(floatval($p['returned_kg'] ?? 0), 1); ?> Kg</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #e37209;" onclick="showPage('Qc/rm_reject_list')">
            <div class="k">Supplier Settlement Pending</div>
            <div class="v" style="color:<?php echo floatval($p['pending_settle_val'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>;">
                ₹<?php echo number_format(floatval($p['pending_settle_val'] ?? 0), 0); ?>
            </div>
            <div class="s"><?php echo intval($p['pending_settle_cnt'] ?? 0); ?> coil(s) open (DN Voucher / Refund / Replacement)</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #475569;" onclick="showPage('Po/invoice_list')">
            <div class="k">Deviation Watch &amp; Cancelled Bills</div>
            <div class="v"><?php echo number_format(floatval($p['deviation_kg'] ?? 0), 1); ?> Kg <span style="font-size:13px;font-weight:700;color:var(--erp-text-muted);">Dev</span></div>
            <div class="s"><?php echo intval($p['deviation_cnt'] ?? 0); ?> Dev coil(s) &bull; <?php echo intval($p['cancelled_inv_cnt'] ?? 0); ?> Cancelled Inv (₹<?php echo number_format(floatval($p['cancelled_inv_val'] ?? 0), 0); ?>)</div>
        </div>
    </div>

    <!-- SALES RETURN PIPELINE -->
    <div class="rcd-sec-lbl">
        <span>2. Customer Sales Return, Pickup Transit, FG Quarantine &amp; Credit/Refund Status</span>
        <span style="font-weight:700;color:#2563eb;">Total Sales Returns: <?php echo intval($s['total_srns'] ?? 0); ?> SRN(s) • <?php echo number_format(floatval($s['total_ret_kg'] ?? 0), 1); ?> Kg (₹<?php echo number_format(floatval($s['total_ret_val'] ?? 0), 0); ?>)</span>
    </div>
    <div class="rcd-grid4">
        <div class="rcd-kpi" style="border-left:4px solid #dc2626;" onclick="showPage('Dispatch/sales_return_list')">
            <div class="k">At Customer End (Pickup Pending)</div>
            <div class="v" style="color:<?php echo floatval($s['at_customer_kg'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>;">
                <?php echo number_format(floatval($s['at_customer_kg'] ?? 0), 1); ?> Kg
            </div>
            <div class="s"><?php echo intval($s['at_customer_cnt'] ?? 0); ?> SRN(s) awaiting vehicle pickup from customer</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #2563eb;" onclick="showPage('Dispatch/sales_return_list')">
            <div class="k">Sales Return In Transit</div>
            <div class="v" style="color:<?php echo floatval($s['in_transit_kg'] ?? 0) > 0 ? '#2563eb' : '#16a34a'; ?>;">
                <?php echo number_format(floatval($s['in_transit_kg'] ?? 0), 1); ?> Kg
            </div>
            <div class="s"><?php echo intval($s['in_transit_cnt'] ?? 0); ?> SRN(s) picked up, factory gate receipt pending</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #d97706;" onclick="showPage('Store/stocklist')">
            <div class="k">FG Quarantine (Action Pending)</div>
            <div class="v" style="color:<?php echo floatval($s['quarantine_pend_kg'] ?? 0) > 0 ? '#d97706' : '#16a34a'; ?>;">
                <?php echo number_format(floatval($s['quarantine_pend_kg'] ?? 0), 1); ?> Kg
            </div>
            <div class="s">Restock: <?php echo number_format(floatval($s['restocked_kg'] ?? 0), 1); ?> • Rework: <?php echo number_format(floatval($s['rework_kg'] ?? 0), 1); ?> • Scrap: <?php echo number_format(floatval($s['scrap_kg'] ?? 0), 1); ?> Kg</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #16a34a;" onclick="showPage('Dispatch/sales_return_list')">
            <div class="k">Customer Credit / Refund Open</div>
            <div class="v" style="color:<?php echo (floatval($s['cn_pending_val'] ?? 0) + floatval($s['refund_pending_val'] ?? 0)) > 0 ? '#dc2626' : '#16a34a'; ?>;">
                ₹<?php echo number_format(floatval($s['cn_pending_val'] ?? 0) + floatval($s['refund_pending_val'] ?? 0), 0); ?>
            </div>
            <div class="s">CN Pending: <?php echo intval($s['cn_pending_cnt'] ?? 0); ?> &bull; Refund Open: <?php echo intval($s['refund_pending_cnt'] ?? 0); ?> &bull; Repl Open: <?php echo intval($s['repl_pending_cnt'] ?? 0); ?></div>
        </div>
    </div>

    <!-- RGP OUTSIDE FACTORY PIPELINE -->
    <div class="rcd-sec-lbl">
        <span>3. RGP (Returnable Gate Pass) — Items Sent Out for Repair / Calibration / Job Work</span>
        <span style="font-weight:700;color:#7c3aed;">Returned RGP: <?php echo intval($rgp['returned_cnt'] ?? 0); ?> &bull; NRGP Issued: <?php echo intval($rgp['nrgp_cnt'] ?? 0); ?></span>
    </div>
    <div class="rcd-grid4">
        <div class="rcd-kpi" style="border-left:4px solid #7c3aed;" onclick="showPage('Gatepass/list_all')">
            <div class="k">RGP Open Outside Factory</div>
            <div class="v" style="color:<?php echo intval($rgp['open_cnt'] ?? 0) > 0 ? '#7c3aed' : '#16a34a'; ?>;">
                <?php echo intval($rgp['open_cnt'] ?? 0); ?> Pass<?php echo intval($rgp['open_cnt'] ?? 0) === 1 ? '' : 'es'; ?>
            </div>
            <div class="s">Pending Qty: <?php echo number_format(floatval($rgp['outside_qty'] ?? 0), 1); ?> &bull; Est. Val: ₹<?php echo number_format(floatval($rgp['outside_val'] ?? 0), 0); ?></div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #dc2626;" onclick="showPage('Gatepass/list_all')">
            <div class="k">Overdue RGP (Past Return Date)</div>
            <div class="v" style="color:<?php echo intval($rgp['overdue_cnt'] ?? 0) > 0 ? '#dc2626' : '#16a34a'; ?>;">
                <?php echo intval($rgp['overdue_cnt'] ?? 0); ?>
            </div>
            <div class="s">Past expected return date — follow up now</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #e37209;" onclick="showPage('Gatepass/list_all')">
            <div class="k">Machine / Breakdown RGP Out</div>
            <div class="v" style="color:<?php echo intval($rgp['machine_cnt'] ?? 0) > 0 ? '#e37209' : '#16a34a'; ?>;">
                <?php echo intval($rgp['machine_cnt'] ?? 0); ?>
            </div>
            <div class="s">Machine parts / motors currently at vendor</div>
        </div>
        <div class="rcd-kpi" style="border-left:4px solid #16a34a;" onclick="showPage('Gatepass/add')">
            <div class="k">Quick Gate Pass Entry</div>
            <div class="v" style="font-size:15px;color:#e37209;margin-top:6px;">+ Create RGP / NRGP &rarr;</div>
            <div class="s">Link Machine, Breakdown &amp; Return Invoice</div>
        </div>
    </div>

    <!-- MAIN ACTION RADAR & REGISTERS -->
    <div class="rcd-card">
        <div class="rcd-tabs">
            <button type="button" class="rcd-tab active" data-rcd-tab="all" onclick="switchRcdTab('all', this)">
                Stuck / Action Radar (<?php echo $total_stuck; ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="purchase" onclick="switchRcdTab('purchase', this)">
                Purchase Stuck (<?php echo $p_stuck_cnt; ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="sales" onclick="switchRcdTab('sales', this)">
                Sales Stuck (<?php echo $s_stuck_cnt; ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="rgp" onclick="switchRcdTab('rgp', this)">
                RGP Outside Factory (<?php echo $r_stuck_cnt; ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="pr_reg" onclick="switchRcdTab('pr_reg', this)">
                All Purchase Returns (<?php echo count($p['rejected_coils'] ?? array()); ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="sr_reg" onclick="switchRcdTab('sr_reg', this)">
                All Sales Returns (<?php echo count($s['srns'] ?? array()); ?>)
            </button>
            <button type="button" class="rcd-tab" data-rcd-tab="canc_inv" onclick="switchRcdTab('canc_inv', this)">
                Cancelled Purchase Bills (<?php echo count($p['cancelled_invoices'] ?? array()); ?>)
            </button>
        </div>

        <!-- TAB: STUCK / ACTION RADAR (ALL / PURCHASE / SALES) -->
        <div id="rcd_pane_radar">
            <?php if (empty($queue)): ?>
                <div style="text-align:center;padding:34px 16px;">
                    <div style="font-size:16px;font-weight:900;color:#16a34a;">Zero Stuck Items! All Purchase &amp; Sales Returns are up-to-date.</div>
                    <div style="font-size:12px;color:var(--erp-text-muted,#64748b);margin-top:4px;">Koi bhi RM QC Hold, Rejected RM, Customer Pickup, FG Quarantine, Credit Note, ya Debit Note pending nahi hai.</div>
                </div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="rcd-tbl" id="rcdRadarTable">
                        <thead>
                            <tr>
                                <th>Side / Priority</th>
                                <th>Pending Stage (Kya Bacha Hai)</th>
                                <th>Ref &amp; Party</th>
                                <th>Item &amp; Qty / Value</th>
                                <th>Item Abhi Kahan Hai</th>
                                <th>Payment / Accounts Status</th>
                                <th>Pending Since</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($queue as $q):
                                $is_p = ($q['side'] === 'Purchase');
                                $is_r = ($q['side'] === 'RGP');
                                $side_key = $is_p ? 'purchase' : ($is_r ? 'rgp' : 'sales');
                                $side_cls = $is_p ? 'rcd-pill-amber' : ($is_r ? 'rcd-pill-red' : 'rcd-pill-blue');
                                $sev_cls = ($q['severity'] === 'critical') ? 'rcd-pill-red' : (($q['severity'] === 'high') ? 'rcd-pill-amber' : 'rcd-pill-blue');
                            ?>
                            <tr class="rcd-radar-row" data-side="<?php echo $side_key; ?>">
                                <td style="white-space:nowrap;">
                                    <span class="rcd-pill-alert <?php echo $side_cls; ?>"><?php echo $is_r ? 'RGP OUT' : strtoupper($q['side']); ?></span>
                                    <div style="margin-top:3px;"><span class="rcd-pill-alert <?php echo $sev_cls; ?>" style="font-size:9.5px;"><?php echo strtoupper($q['severity']); ?></span></div>
                                </td>
                                <td style="font-weight:800;"><?php echo htmlspecialchars($q['stage_label']); ?></td>
                                <td>
                                    <div style="font-weight:800;color:#e37209;"><?php echo htmlspecialchars($q['ref_no']); ?></div>
                                    <div style="font-size:11.5px;font-weight:700;"><?php echo htmlspecialchars($q['party_name']); ?></div>
                                </td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;"><?php echo htmlspecialchars($q['item_summary']); ?></div>
                                    <div style="font-size:11.5px;">
                                        <?php if (floatval($q['qty_kg']) > 0): ?><strong><?php echo number_format(floatval($q['qty_kg']), 2); ?> Kg</strong> &bull; <?php endif; ?>
                                        <strong style="color:#dc2626;">₹<?php echo number_format(floatval($q['amount']), 0); ?></strong>
                                    </div>
                                </td>
                                <td style="font-size:11.5px;font-weight:600;"><?php echo htmlspecialchars($q['location_text']); ?></td>
                                <td style="font-size:11.5px;color:var(--erp-text-muted,#475569);"><?php echo htmlspecialchars($q['payment_text']); ?></td>
                                <td style="white-space:nowrap;">
                                    <div style="font-weight:700;"><?php echo $fmt_dt($q['pending_since']); ?></div>
                                    <div style="font-size:11px;color:<?php echo intval($q['age_days']) >= 3 ? '#dc2626' : '#d97706'; ?>;font-weight:800;">
                                        <?php echo intval($q['age_days']); ?> day<?php echo intval($q['age_days']) === 1 ? '' : 's'; ?>
                                    </div>
                                </td>
                                <td>
                                    <button type="button" class="rcd-btn rcd-btn-primary" style="white-space:nowrap;"
                                        onclick="showPage('<?php echo htmlspecialchars($q['action_route'], ENT_QUOTES); ?>')">
                                        <?php echo htmlspecialchars($q['action_label']); ?> &rarr;
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB: ALL PURCHASE RETURNS REGISTER -->
        <div id="rcd_pane_pr_reg" style="display:none;overflow-x:auto;">
            <?php $rej = isset($p['rejected_coils']) ? $p['rejected_coils'] : array(); ?>
            <?php if (empty($rej)): ?>
                <div style="text-align:center;padding:28px;color:var(--erp-text-muted);">No Rejected RM Purchase Returns recorded yet.</div>
            <?php else: ?>
                <table class="rcd-tbl">
                    <thead>
                        <tr>
                            <th>RM QC / Inv</th>
                            <th>Supplier</th>
                            <th>RM &amp; Coil</th>
                            <th>Wt / Value (Incl. GST)</th>
                            <th>Material Status</th>
                            <th>Settlement / Accounts</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rej as $r):
                            $rs = $r['return_status'];
                            $st = $r['settlement_status'] ?: 'Pending';
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['rm_qc_no']); ?></strong><div style="font-size:11px;color:var(--erp-text-muted);">Inv: <?php echo htmlspecialchars($r['invoice_no']); ?></div></td>
                            <td><strong><?php echo htmlspecialchars($r['supplier_name']); ?></strong></td>
                            <td><strong><?php echo htmlspecialchars($r['product_name']); ?></strong><div style="font-size:11px;"><?php echo htmlspecialchars($r['coil_no']); ?></div></td>
                            <td><strong><?php echo number_format(floatval($r['coil_weight']), 2); ?> Kg</strong><div style="font-size:11px;color:#dc2626;font-weight:700;">₹<?php echo number_format(floatval($r['calc_total']), 0); ?></div></td>
                            <td>
                                <span class="rcd-pill-alert <?php echo $rs === 'Returned' ? 'rcd-pill-green' : ($rs === 'In Transit' ? 'rcd-pill-amber' : 'rcd-pill-red'); ?>"><?php echo htmlspecialchars($rs === 'None' ? 'At Factory' : $rs); ?></span>
                                <?php if (!empty($r['return_challan_no'])): ?><div style="font-size:10.5px;margin-top:2px;">RGP: <?php echo htmlspecialchars($r['return_challan_no']); ?></div><?php endif; ?>
                            </td>
                            <td>
                                <span class="rcd-pill-alert <?php echo $st === 'Pending' ? 'rcd-pill-red' : 'rcd-pill-green'; ?>"><?php echo htmlspecialchars($st); ?></span>
                                <div style="font-size:10.5px;margin-top:2px;color:var(--erp-text-muted);">
                                    <?php echo htmlspecialchars($r['supplier_resolution']); ?>
                                    <?php if (!empty($r['dn_voucher_no'])): ?> • <strong><?php echo htmlspecialchars($r['dn_voucher_no']); ?></strong><?php endif; ?>
                                </div>
                            </td>
                            <td><button type="button" class="rcd-btn" onclick="showPage('Qc/rm_reject_list')">Manage</button></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- TAB: ALL SALES RETURNS REGISTER -->
        <div id="rcd_pane_sr_reg" style="display:none;overflow-x:auto;">
            <?php $srns = isset($s['srns']) ? $s['srns'] : array(); ?>
            <?php if (empty($srns)): ?>
                <div style="text-align:center;padding:28px;color:var(--erp-text-muted);">No Customer Sales Returns recorded yet.</div>
            <?php else: ?>
                <table class="rcd-tbl">
                    <thead>
                        <tr>
                            <th>SRN / Invoice</th>
                            <th>Customer</th>
                            <th>Return Qty / Value</th>
                            <th>Material Location</th>
                            <th>Quarantine Pending</th>
                            <th>Settlement / Credit Note</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($srns as $sr):
                            $ms = $sr['material_status'];
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($sr['srn_no']); ?></strong><div style="font-size:11px;color:var(--erp-text-muted);">Inv #<?php echo htmlspecialchars($sr['dispatch_no']); ?> • <?php echo $fmt_dt($sr['return_date']); ?></div></td>
                            <td><strong><?php echo htmlspecialchars($sr['customer_name']); ?></strong></td>
                            <td><strong><?php echo number_format(floatval($sr['total_return_qty']), 2); ?> Kg</strong><div style="font-size:11px;color:#e37209;font-weight:700;">₹<?php echo number_format(floatval($sr['grand_total']), 0); ?></div></td>
                            <td><span class="rcd-pill-alert <?php echo $ms === 'Received at Factory' ? 'rcd-pill-green' : ($ms === 'In Transit' ? 'rcd-pill-blue' : 'rcd-pill-red'); ?>"><?php echo htmlspecialchars($ms); ?></span></td>
                            <td><?php echo floatval($sr['quarantine_pending_qty']) > 0 ? ('<strong style="color:#d97706;">' . number_format(floatval($sr['quarantine_pending_qty']), 2) . ' Kg</strong>') : '<span style="color:#16a34a;font-weight:700;">0 Kg ✓</span>'; ?></td>
                            <td>
                                <div style="font-weight:700;font-size:11.5px;"><?php echo htmlspecialchars($sr['resolution_type']); ?> (<?php echo htmlspecialchars($sr['payment_status']); ?>)</div>
                                <div style="font-size:10.5px;color:var(--erp-text-muted);">
                                    <?php if (!empty($sr['credit_note_no'])): ?>CN: <strong><?php echo htmlspecialchars($sr['credit_note_no']); ?></strong><?php else: ?><span style="color:#dc2626;">CN Not Issued</span><?php endif; ?>
                                    <?php if (floatval($sr['refund_amount']) > 0): ?> • Refund: ₹<?php echo number_format(floatval($sr['refund_amount']), 0); ?><?php endif; ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="rcd-btn" onclick="showPage('Dispatch/sales_return_add/<?php echo intval($sr['id']); ?>')">Edit</button>
                                <button type="button" class="rcd-btn rcd-btn-primary" onclick="showPage('Dispatch/sales_return_list')">Manage</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- TAB: CANCELLED PURCHASE INVOICES -->
        <div id="rcd_pane_canc_inv" style="display:none;overflow-x:auto;">
            <?php $cinvs = isset($p['cancelled_invoices']) ? $p['cancelled_invoices'] : array(); ?>
            <?php if (empty($cinvs)): ?>
                <div style="text-align:center;padding:28px;color:var(--erp-text-muted);">No Cancelled / Full-Returned Purchase Invoices found.</div>
            <?php else: ?>
                <table class="rcd-tbl">
                    <thead>
                        <tr>
                            <th>Invoice No. &amp; Date</th>
                            <th>Supplier</th>
                            <th>Invoice Value</th>
                            <th>Status</th>
                            <th>Accounts Voucher Check</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cinvs as $ci): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($ci['invoice_no']); ?></strong><div style="font-size:11px;color:var(--erp-text-muted);"><?php echo $fmt_dt($ci['invoice_date']); ?></div></td>
                            <td><strong><?php echo htmlspecialchars($ci['supplier_name']); ?></strong></td>
                            <td style="font-weight:800;">₹<?php echo number_format(floatval($ci['grandtotal']), 2); ?></td>
                            <td><span class="rcd-pill-alert rcd-pill-red"><?php echo htmlspecialchars($ci['status']); ?></span></td>
                            <td>
                                <?php if (empty($ci['voucher_id'])): ?>
                                    <span class="rcd-pill-alert rcd-pill-green">Voucher Reversed ✓</span>
                                <?php else: ?>
                                    <span class="rcd-pill-alert rcd-pill-red">Voucher #<?php echo intval($ci['voucher_id']); ?> Still Linked!</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- PARTY-WISE BREAKDOWN (SUPPLIERS vs CUSTOMERS) -->
    <div class="row">
        <div class="col-md-6">
            <div class="rcd-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <h4 style="margin:0;font-size:14px;font-weight:800;color:var(--erp-text-strong);">Supplier-Wise RM Rejection &amp; Pending Return</h4>
                    <button type="button" class="rcd-btn" onclick="showPage('Qc/rm_reject_list')">View Register</button>
                </div>
                <?php $sups = isset($p['by_supplier']) ? $p['by_supplier'] : array(); ?>
                <?php if (empty($sups)): ?>
                    <div style="font-size:12px;color:var(--erp-text-muted);padding:12px 0;">No supplier rejections recorded.</div>
                <?php else: ?>
                    <table class="rcd-tbl">
                        <thead><tr><th>Supplier</th><th>Coils</th><th>Rejected Kg</th><th>Debit Value</th><th>Open Settle</th></tr></thead>
                        <tbody>
                            <?php foreach ($sups as $sp): ?>
                            <tr>
                                <td style="font-weight:700;"><?php echo htmlspecialchars($sp['name']); ?></td>
                                <td><?php echo intval($sp['coils']); ?></td>
                                <td style="font-weight:700;"><?php echo number_format(floatval($sp['kg']), 1); ?> Kg</td>
                                <td>₹<?php echo number_format(floatval($sp['val']), 0); ?></td>
                                <td style="font-weight:800;color:<?php echo floatval($sp['pending_val']) > 0 ? '#dc2626' : '#16a34a'; ?>;">₹<?php echo number_format(floatval($sp['pending_val']), 0); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-md-6">
            <div class="rcd-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                    <h4 style="margin:0;font-size:14px;font-weight:800;color:var(--erp-text-strong);">Customer-Wise Sales Returns &amp; Open Material</h4>
                    <button type="button" class="rcd-btn" onclick="showPage('Dispatch/sales_return_list')">View Register</button>
                </div>
                <?php $custs = isset($s['by_customer']) ? $s['by_customer'] : array(); ?>
                <?php if (empty($custs)): ?>
                    <div style="font-size:12px;color:var(--erp-text-muted);padding:12px 0;">No customer sales returns recorded.</div>
                <?php else: ?>
                    <table class="rcd-tbl">
                        <thead><tr><th>Customer</th><th>SRNs</th><th>Returned Kg</th><th>Credit Value</th><th>Stuck / Open Kg</th></tr></thead>
                        <tbody>
                            <?php foreach ($custs as $cu): ?>
                            <tr>
                                <td style="font-weight:700;"><?php echo htmlspecialchars($cu['name']); ?></td>
                                <td><?php echo intval($cu['srns']); ?></td>
                                <td style="font-weight:700;"><?php echo number_format(floatval($cu['kg']), 1); ?> Kg</td>
                                <td>₹<?php echo number_format(floatval($cu['val']), 0); ?></td>
                                <td style="font-weight:800;color:<?php echo floatval($cu['open_kg']) > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo number_format(floatval($cu['open_kg']), 1); ?> Kg</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
window.switchRcdTab = function(tab, btn) {
    document.querySelectorAll('.rcd-tab').forEach(function(b){ b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    var pRadar = document.getElementById('rcd_pane_radar');
    var pPr    = document.getElementById('rcd_pane_pr_reg');
    var pSr    = document.getElementById('rcd_pane_sr_reg');
    var pCanc  = document.getElementById('rcd_pane_canc_inv');

    pRadar.style.display = (tab === 'all' || tab === 'purchase' || tab === 'sales' || tab === 'rgp') ? '' : 'none';
    pPr.style.display    = (tab === 'pr_reg') ? '' : 'none';
    pSr.style.display    = (tab === 'sr_reg') ? '' : 'none';
    pCanc.style.display  = (tab === 'canc_inv') ? '' : 'none';

    if (tab === 'all' || tab === 'purchase' || tab === 'sales' || tab === 'rgp') {
        document.querySelectorAll('#rcdRadarTable tr.rcd-radar-row').forEach(function(tr){
            var s = tr.getAttribute('data-side');
            tr.style.display = (tab === 'all' || s === tab) ? '' : 'none';
        });
    }
};
</script>
