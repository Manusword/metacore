<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();

$total_customers = count($rows);
$active_count = 0;
$inactive_count = 0;
$gst_reg_count = 0;
$unreg_count = 0;
$total_credit_limit = 0;
$total_open_dr = 0;
$total_open_cr = 0;
$followup_count = 0;
$disputed_count = 0;

foreach ($rows as $r) {
    $st = isset($r['status']) ? $r['status'] : '';
    if ($st === 'Active') $active_count++;
    else $inactive_count++;

    $gt = !empty($r['gst_type']) ? $r['gst_type'] : (!empty($r['gst_no']) ? 'Regular' : 'Unregistered');
    if (in_array($gt, array('Unregistered', 'Export'))) $unreg_count++;
    else $gst_reg_count++;

    $total_credit_limit += floatval(isset($r['limit_of_dis']) ? $r['limit_of_dis'] : 0);

    $ob = floatval(isset($r['opening_balance']) ? $r['opening_balance'] : 0);
    $ot = isset($r['opening_type']) ? $r['opening_type'] : 'Dr';
    if ($ot === 'Cr') $total_open_cr += $ob;
    else $total_open_dr += $ob;

    if (!empty($r['show_in_follow_up']) && (int)$r['show_in_follow_up'] === 1) $followup_count++;
    if (!empty($r['disputed_issue']) && (int)$r['disputed_issue'] === 1) $disputed_count++;
}

if (!function_exists('cust_status_pill')) {
    function cust_status_pill($status) {
        $s = trim((string)$status);
        if ($s === 'Active') return '<span class="c-pill c-pill-ok">Active</span>';
        if ($s === 'Pending') return '<span class="c-pill c-pill-warn">Pending</span>';
        if ($s === 'Banned') return '<span class="c-pill c-pill-ban">Banned</span>';
        return '<span class="c-pill c-pill-off">' . htmlspecialchars($s ? $s : 'Inactive') . '</span>';
    }
}
if (!function_exists('cust_clean_phone')) {
    function cust_clean_phone($num) {
        return preg_replace('/[^0-9]/', '', (string)$num);
    }
}
?>

<style>
    .c-kpi-grid {
        display: grid; grid-template-columns: repeat(5, minmax(150px, 1fr));
        gap: 12px; margin-bottom: 16px;
    }
    @media (max-width: 1100px) { .c-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .c-kpi-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 13px 15px; box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    }
    .c-kpi-card.cyan { border-left-color: #38bdf8; }
    .c-kpi-card.green { border-left-color: #4ade80; }
    .c-kpi-card.purple { border-left-color: #c084fc; }
    .c-kpi-card.red { border-left-color: #f87171; }
    .c-kpi-lbl { font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--erp-text-muted); font-weight: 600; }
    .c-kpi-val { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin-top: 3px; line-height: 1.15; }
    .c-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 4px; }

    .c-table-card {
        background: var(--erp-surface); border: 1px solid #334155; border-radius: 4px;
        overflow: hidden; box-shadow: none;
    }
    .c-tbl {
        width: 100%; border-collapse: collapse; font-size: 10.8px; color: var(--erp-text);
        font-variant-numeric: tabular-nums;
    }
    .c-tbl thead th {
        background: #e2e8f0 !important; color: #0f172a !important; font-size: 9.8px; font-weight: 800;
        text-transform: uppercase; letter-spacing: 0.25px; padding: 4px 6px !important;
        border: 1px solid #94a3b8 !important; white-space: nowrap; line-height: 1.2;
    }
    [data-theme="dark"] .c-tbl thead th {
        background: #1e293b !important; color: #f1f5f9 !important; border-color: #475569 !important;
    }
    .c-tbl tbody td {
        padding: 3px 6px !important; border: 1px solid #cbd5e1 !important; vertical-align: middle !important;
        line-height: 1.25;
    }
    [data-theme="dark"] .c-tbl tbody td { border-color: #334155 !important; }
    .c-tbl tbody tr:nth-child(even) td { background: rgba(15, 23, 42, 0.03); }
    [data-theme="dark"] .c-tbl tbody tr:nth-child(even) td { background: rgba(255, 255, 255, 0.025); }
    .c-tbl tbody tr:hover td { background: rgba(2, 132, 199, 0.08) !important; }
    .c-tbl tfoot td {
        background: #0f172a !important; color: #f8fafc !important;
        font-weight: 800; padding: 5px 6px !important; border: 1px solid #0f172a !important;
        font-size: 10.5px;
    }

    .c-pill {
        display: inline-block; padding: 2px 7px; border-radius: 999px;
        font-size: 10px; font-weight: 700; letter-spacing: 0.25px; white-space: nowrap;
    }
    .c-pill-ok { background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.4); }
    .c-pill-warn { background: rgba(251,146,60,0.18); color: var(--erp-accent-text); border: 1px solid rgba(251,146,60,0.4); }
    .c-pill-off { background: rgba(239,68,68,0.18); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.4); }
    .c-pill-ban { background: rgba(168,85,247,0.2); color: var(--erp-purple-light); border: 1px solid rgba(168,85,247,0.45); }
    .c-pill-type { background: rgba(56,189,248,0.14); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.35); }
    .c-pill-gst { background: rgba(245,158,11,0.16); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.35); }
    .c-pill-disp { background: rgba(239,68,68,0.22); color: var(--erp-red-light); border: 1px solid rgba(239,68,68,0.5); }

    .c-muted { color: var(--erp-text-muted); font-size: 11px; }
    .c-comm-row { display: flex; flex-wrap: wrap; gap: 5px; margin-top: 5px; }
    .c-comm-btn {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 2px 7px; border-radius: 4px; font-size: 10px; font-weight: 700;
        text-decoration: none !important; white-space: nowrap;
    }
    .c-comm-call { background: rgba(56,189,248,0.16); color: var(--erp-cyan) !important; border: 1px solid rgba(56,189,248,0.35); }
    .c-comm-wa { background: rgba(34,197,94,0.16); color: var(--erp-green) !important; border: 1px solid rgba(34,197,94,0.35); }
    .c-comm-mail { background: rgba(251,146,60,0.16); color: var(--erp-orange-light) !important; border: 1px solid rgba(251,146,60,0.35); }
    .c-edit-btn {
        display: inline-flex; align-items: center; gap: 4px;
        background: rgba(227,114,9,0.18); border: 1px solid rgba(227,114,9,0.45);
        color: var(--erp-accent-text) !important; padding: 4px 10px; border-radius: 5px;
        font-size: 11px; font-weight: 700; text-decoration: none !important; white-space: nowrap;
    }
    .c-edit-btn:hover { background: #e37209; color: #ffffff !important; }
    .c-empty { text-align: center; padding: 42px 20px; color: var(--erp-text-muted); }
    .c-empty strong { display: block; font-size: 15px; color: var(--erp-text-strong); margin-bottom: 6px; }
</style>

<!-- KPI Summary Strip -->
<div class="c-kpi-grid">
    <div class="c-kpi-card">
        <div class="c-kpi-lbl">Total Customers</div>
        <div class="c-kpi-val"><?php echo number_format($total_customers); ?></div>
        <div class="c-kpi-sub">
            <span style="color: var(--erp-green);"><?php echo $active_count; ?> Active</span>
            <?php if ($inactive_count > 0) { ?> &bull; <span style="color: var(--erp-red);"><?php echo $inactive_count; ?> Other</span><?php } ?>
        </div>
    </div>
    <div class="c-kpi-card cyan">
        <div class="c-kpi-lbl">GST Registered</div>
        <div class="c-kpi-val"><?php echo number_format($gst_reg_count); ?></div>
        <div class="c-kpi-sub"><?php echo number_format($unreg_count); ?> Unregistered / Export</div>
    </div>
    <div class="c-kpi-card green">
        <div class="c-kpi-lbl">Total Credit Limit</div>
        <div class="c-kpi-val">&#8377;<?php echo number_format($total_credit_limit, 0); ?></div>
        <div class="c-kpi-sub">Combined dispatch exposure</div>
    </div>
    <div class="c-kpi-card purple">
        <div class="c-kpi-lbl">Opening Balance</div>
        <div class="c-kpi-val">&#8377;<?php echo number_format($total_open_dr, 2); ?> <span style="font-size:12px; color: var(--erp-purple);">Dr</span></div>
        <div class="c-kpi-sub">Cr Total: &#8377;<?php echo number_format($total_open_cr, 2); ?></div>
    </div>
    <div class="c-kpi-card red">
        <div class="c-kpi-lbl">Follow-Up / Disputed</div>
        <div class="c-kpi-val"><?php echo number_format($followup_count); ?> / <span style="color:<?php echo $disputed_count > 0 ? '#f87171' : '#94a3b8'; ?>;"><?php echo number_format($disputed_count); ?></span></div>
        <div class="c-kpi-sub">In follow-up / Flagged disputed</div>
    </div>
</div>

<!-- Customer Table -->
<div class="c-table-card">
    <?php if (empty($rows)) { ?>
        <div class="c-empty">
            <strong>No customers found.</strong>
            <div>Click <b>"+ Add New Customer"</b> above to register your first customer, or adjust your search filters.</div>
        </div>
    <?php } else { ?>
        <div class="table-responsive">
            <table class="c-tbl" id="printed_table">
                <thead>
                    <tr>
                        <th style="width:42px;">#</th>
                        <th>Customer &amp; Type</th>
                        <th>Tax (GST / PAN / MSME)</th>
                        <th>Phone / WhatsApp / Email</th>
                        <th>Contact Persons</th>
                        <th>Location</th>
                        <th class="text-right">Credit &amp; Terms</th>
                        <th class="text-right">Opening Bal.</th>
                        <th>Sales / Area</th>
                        <th>Status</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $i = 1;
                    foreach ($rows as $r) {
                        $cid = isset($r['id']) ? (int)$r['id'] : 0;
                        $phone = isset($r['telphone']) ? trim($r['telphone']) : '';
                        $wa_raw = !empty($r['whatsapp_no']) ? trim($r['whatsapp_no']) : $phone;
                        $wa_digits = cust_clean_phone($wa_raw);
                        if (strlen($wa_digits) === 10) $wa_digits = '91' . $wa_digits;
                        $email = isset($r['email']) ? trim($r['email']) : '';

                        $gst_type_disp = !empty($r['gst_type']) ? $r['gst_type'] : (!empty($r['gst_no']) ? 'Regular' : 'Unregistered');
                        $c1_parts = array_filter(array(
                            isset($r['con_name1']) ? trim($r['con_name1']) : '',
                            isset($r['designation1']) && trim($r['designation1']) !== '' ? '(' . trim($r['designation1']) . ')' : '',
                            isset($r['con_mob1']) ? trim($r['con_mob1']) : '',
                        ));
                        $c2_parts = array_filter(array(
                            isset($r['con_name2']) ? trim($r['con_name2']) : '',
                            isset($r['designation2']) && trim($r['designation2']) !== '' ? '(' . trim($r['designation2']) . ')' : '',
                            isset($r['con_mob2']) ? trim($r['con_mob2']) : '',
                        ));

                        $limit_dis = floatval(isset($r['limit_of_dis']) ? $r['limit_of_dis'] : 0);
                        $limit_days = intval(isset($r['limit_of_days']) ? $r['limit_of_days'] : 0);
                        $open_bal = floatval(isset($r['opening_balance']) ? $r['opening_balance'] : 0);
                        $open_type = isset($r['opening_type']) ? $r['opening_type'] : 'Dr';
                    ?>
                        <tr>
                            <td class="c-muted"><?php echo $i++; ?></td>
                            <td>
                                <div style="font-weight:700; color: var(--erp-text-strong); font-size:13px;"><?php echo htmlspecialchars(isset($r['name']) ? $r['name'] : ''); ?></div>
                                <div style="margin-top:4px; display:flex; flex-wrap:wrap; gap:4px; align-items:center;">
                                    <?php if (!empty($r['type'])) { ?>
                                        <span class="c-pill c-pill-type"><?php echo htmlspecialchars($r['type']); ?></span>
                                    <?php } ?>
                                    <?php if (!empty($r['customer_code'])) { ?>
                                        <span class="c-muted">Code: <b style="color: var(--erp-text-label);"><?php echo htmlspecialchars($r['customer_code']); ?></b></span>
                                    <?php } ?>
                                    <?php if (!empty($r['vender_code'])) { ?>
                                        <span class="c-muted">| VC: <?php echo htmlspecialchars($r['vender_code']); ?></span>
                                    <?php } ?>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex; flex-wrap:wrap; gap:4px; align-items:center;">
                                    <span class="c-pill c-pill-gst"><?php echo htmlspecialchars($gst_type_disp); ?></span>
                                    <?php if (!empty($r['is_tcs']) && (int)$r['is_tcs'] === 1) { ?>
                                        <span class="c-pill c-pill-warn">TCS</span>
                                    <?php } ?>
                                </div>
                                <?php if (!empty($r['gst_no'])) { ?>
                                    <div style="margin-top:3px; font-weight:600; color: var(--erp-text);"><?php echo htmlspecialchars($r['gst_no']); ?></div>
                                <?php } ?>
                                <?php if (!empty($r['pan_no'])) { ?>
                                    <div class="c-muted">PAN: <?php echo htmlspecialchars($r['pan_no']); ?></div>
                                <?php } ?>
                                <?php if (!empty($r['msme_no'])) { ?>
                                    <div class="c-muted">MSME: <?php echo htmlspecialchars($r['msme_no']); ?></div>
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($phone !== '') { ?>
                                    <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars($phone); ?></div>
                                <?php } ?>
                                <?php if ($email !== '') { ?>
                                    <div class="c-muted"><?php echo htmlspecialchars($email); ?></div>
                                <?php } ?>
                                <div class="c-comm-row">
                                    <?php if ($phone !== '') { ?>
                                        <a class="c-comm-btn c-comm-call" href="tel:<?php echo htmlspecialchars(cust_clean_phone($phone)); ?>">Call</a>
                                    <?php } ?>
                                    <?php if ($wa_digits !== '') { ?>
                                        <a class="c-comm-btn c-comm-wa" target="_blank" href="https://wa.me/<?php echo htmlspecialchars($wa_digits); ?>">WhatsApp</a>
                                    <?php } ?>
                                    <?php if ($email !== '') { ?>
                                        <a class="c-comm-btn c-comm-mail" href="mailto:<?php echo htmlspecialchars($email); ?>">Email</a>
                                    <?php } ?>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($c1_parts)) { ?>
                                    <div style="color: var(--erp-text);"><?php echo htmlspecialchars(implode(' ', $c1_parts)); ?></div>
                                    <?php if (!empty($r['con_email1'])) { ?><div class="c-muted"><?php echo htmlspecialchars($r['con_email1']); ?></div><?php } ?>
                                <?php } ?>
                                <?php if (!empty($c2_parts)) { ?>
                                    <div style="color: var(--erp-text-label); margin-top:4px; padding-top:4px; border-top: 1px dashed var(--erp-border);"><?php echo htmlspecialchars(implode(' ', $c2_parts)); ?></div>
                                    <?php if (!empty($r['con_email2'])) { ?><div class="c-muted"><?php echo htmlspecialchars($r['con_email2']); ?></div><?php } ?>
                                <?php } ?>
                                <?php if (empty($c1_parts) && empty($c2_parts)) { echo '<span class="c-muted">-</span>'; } ?>
                            </td>
                            <td>
                                <div style="font-weight:600; color: var(--erp-text-strong);"><?php echo htmlspecialchars(!empty($r['city']) ? $r['city'] : '-'); ?></div>
                                <div class="c-muted"><?php echo htmlspecialchars(!empty($r['state']) ? $r['state'] : ''); ?></div>
                                <?php if (!empty($r['zip'])) { ?><div class="c-muted">PIN: <?php echo htmlspecialchars($r['zip']); ?></div><?php } ?>
                            </td>
                            <td class="text-right">
                                <div style="font-weight:700; color: var(--erp-green);">
                                    <?php echo $limit_dis > 0 ? '&#8377;' . number_format($limit_dis, 0) : '<span class="c-muted">No Limit</span>'; ?>
                                </div>
                                <div class="c-muted">
                                    <?php
                                    $terms_bits = array();
                                    if ($limit_days > 0) $terms_bits[] = $limit_days . ' Days';
                                    if (!empty($r['payment_terms'])) $terms_bits[] = $r['payment_terms'];
                                    echo htmlspecialchars(!empty($terms_bits) ? implode(' | ', $terms_bits) : '-');
                                    ?>
                                </div>
                            </td>
                            <td class="text-right">
                                <?php if ($open_bal > 0) { ?>
                                    <span style="font-weight:700; color:<?php echo ($open_type === 'Dr') ? '#fbbf24' : '#38bdf8'; ?>;">
                                        &#8377;<?php echo number_format($open_bal, 2); ?> <?php echo htmlspecialchars($open_type); ?>
                                    </span>
                                <?php } else { ?>
                                    <span class="c-muted">&#8377;0.00</span>
                                <?php } ?>
                            </td>
                            <td>
                                <div style="color: var(--erp-text);"><?php echo htmlspecialchars(!empty($r['sales_person']) ? $r['sales_person'] : '-'); ?></div>
                                <?php if (!empty($r['area_location'])) { ?>
                                    <div class="c-muted"><?php echo htmlspecialchars($r['area_location']); ?></div>
                                <?php } ?>
                                <?php if (!empty($r['transporter_name'])) { ?>
                                    <div class="c-muted">Trans: <?php echo htmlspecialchars($r['transporter_name']); ?></div>
                                <?php } ?>
                            </td>
                            <td>
                                <div><?php echo cust_status_pill(isset($r['status']) ? $r['status'] : 'Active'); ?></div>
                                <?php if (!empty($r['disputed_issue']) && (int)$r['disputed_issue'] === 1) { ?>
                                    <div style="margin-top:4px;"><span class="c-pill c-pill-disp">Disputed</span></div>
                                <?php } ?>
                            </td>
                            <td class="text-center">
                                <a class="c-edit-btn" href="<?php echo base_url() . 'index.php/Welcome/home?Customer/add/' . $cid; ?>">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">Total (<?php echo number_format($total_customers); ?> Customers)</td>
                        <td class="text-right" style="color: var(--erp-green) !important;">&#8377;<?php echo number_format($total_credit_limit, 0); ?></td>
                        <td class="text-right" style="color: var(--erp-amber) !important;">&#8377;<?php echo number_format($total_open_dr, 2); ?> Dr</td>
                        <td colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php } ?>
</div>
