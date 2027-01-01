<?php
if (!function_exists('safe_num_format')) {
    function safe_num_format($val, $decimals = 2) {
        return number_format(floatval($val), $decimals);
    }
}

if (!function_exists('po_pending_days_calc')) {
    function po_pending_days_calc($po_date_ymd) {
        if (empty($po_date_ymd) || $po_date_ymd === '0000-00-00') return 0;
        $ts = strtotime($po_date_ymd);
        if (!$ts) return 0;
        $today_ts = strtotime(date('Y-m-d'));
        $diff = (int)floor(($today_ts - $ts) / 86400);
        return ($diff > 0) ? $diff : 0;
    }
}

$report_type = isset($report_type) ? $report_type : 'table_expand';
$filter_pid = isset($filter_product_id) ? (int)$filter_product_id : 0;
$filter_ptxt = isset($filter_product_text) ? strtolower(trim($filter_product_text)) : '';
$auto_expand = ($filter_pid > 0 || $filter_ptxt !== '');
$today_ymd = date('Y-m-d');

// Pre-group POs to compute accurate KPIs
$grouped_pos = array();
$grand_total_ordered = 0.0;
$grand_total_received = 0.0;
$grand_ordered_amt = 0.0;
$grand_received_amt = 0.0;
$unique_suppliers = array();

if (!empty($res2)) {
    foreach ($res2 as $r) {
        $po_id = $r['po_id'];
        $grouped_pos[$po_id][] = $r;

        $q = floatval($r['qunt']);
        $rq = floatval($r['rev_qunt']);
        $rate_net = (isset($r['net']) && $r['net'] !== '') ? floatval($r['net']) : floatval($r['rate']);

        $grand_total_ordered += $q;
        $grand_total_received += $rq;
        $grand_ordered_amt += isset($r['amount']) ? floatval($r['amount']) : ($q * $rate_net);
        $grand_received_amt += (!empty($r['rev_amount']) ? floatval($r['rev_amount']) : ($rq * $rate_net));

        if (!in_array($r['supplier_id'], $unique_suppliers)) {
            $unique_suppliers[] = $r['supplier_id'];
        }
    }
}

$pending_po_count = 0;
$completed_po_count = 0;
foreach ($grouped_pos as $pid_k => $po_items) {
    $po_q = 0; $po_r = 0;
    foreach ($po_items as $it) {
        $po_q += floatval($it['qunt']);
        $po_r += floatval($it['rev_qunt']);
    }
    if ($po_q > 0 && $po_r >= $po_q) {
        $completed_po_count++;
    } else {
        $pending_po_count++;
    }
}

$grand_total_remaining = max(0, $grand_total_ordered - $grand_total_received);
$grand_pending_amt = max(0, $grand_ordered_amt - $grand_received_amt);
$grand_progress = ($grand_total_ordered > 0) ? min(100, round(($grand_total_received / $grand_total_ordered) * 100)) : 0;

$stage_meta = array(
    1  => array('Pending Dept', 'pst-stage-warn'),
    2  => array('Pending GM', 'pst-stage-info'),
    3  => array('Rejected', 'pst-stage-red'),
    4  => array('Approved', 'pst-stage-green'),
    5  => array('Sent to Sup.', 'pst-stage-blue'),
    11 => array('Pending Final', 'pst-stage-info'),
);
?>

<style>
    .pst-kpi-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 14px;
    }
    .pst-kpi-box {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-left: 3px solid #e37209;
        border-radius: 6px;
        padding: 10px 14px;
        min-width: 145px;
        flex: 1;
    }
    .pst-kpi-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: var(--erp-text-muted);
        font-weight: 600;
    }
    .pst-kpi-val {
        font-size: 1.2rem;
        font-weight: 700;
        color: var(--erp-text-strong);
        margin-top: 2px;
    }
    .pst-kpi-sub {
        font-size: 0.73rem;
        color: var(--erp-text-muted);
        margin-top: 2px;
    }
    .pst-progress-wrap {
        background-color: var(--erp-surface);
        border: 1px solid var(--erp-border-strong);
        border-radius: 6px;
        padding: 10px 14px;
        margin-bottom: 16px;
    }
    .pst-table {
        background-color: var(--erp-input-ro) !important;
        color: var(--erp-text) !important;
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .pst-table > thead > tr > th {
        background-color: var(--erp-surface-alt) !important;
        color: var(--erp-text-strong) !important;
        border-color: var(--erp-border-strong) !important;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        padding: 10px 8px !important;
        white-space: nowrap;
    }
    .pst-table > tbody > tr.pst-main-row > td {
        border-color: var(--erp-border) !important;
        padding: 9px 8px !important;
        vertical-align: middle !important;
        font-size: 0.84rem;
    }
    .pst-table > tbody > tr.pst-main-row:hover > td {
        background-color: var(--erp-row-hover) !important;
    }
    .pst-detail-row > td {
        background-color: var(--erp-surface-alt) !important;
        padding: 12px 16px !important;
        border-color: var(--erp-border-strong) !important;
    }
    .pst-subtable {
        width: 100%;
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-collapse: collapse;
        margin-bottom: 0;
    }
    .pst-subtable th {
        background-color: var(--erp-surface-2) !important;
        color: #e37209 !important;
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.72rem;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .pst-subtable td {
        border: 1px solid var(--erp-border) !important;
        padding: 6px 8px !important;
        font-size: 0.81rem;
        color: var(--erp-text);
        vertical-align: middle;
    }
    .pst-subtable tr.pst-item-matched td {
        background-color: rgba(227, 114, 9, 0.18) !important;
    }
    .pst-pill {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 0.72rem;
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .pst-stage-blue { background-color: rgba(59,130,246,0.22); color: var(--erp-cyan-bright); border: 1px solid rgba(59,130,246,0.45); }
    .pst-stage-green { background-color: rgba(34,197,94,0.2); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45); }
    .pst-stage-warn { background-color: rgba(245,158,11,0.2); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.45); }
    .pst-stage-info { background-color: rgba(56,189,248,0.2); color: var(--erp-cyan-bright); border: 1px solid rgba(56,189,248,0.45); }
    .pst-stage-red { background-color: rgba(239,68,68,0.2); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.45); }

    .pst-age-ok { background-color: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.35); }
    .pst-age-mid { background-color: rgba(245,158,11,0.2); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.4); }
    .pst-age-high { background-color: rgba(239,68,68,0.22); color: var(--erp-red); border: 1px solid rgba(239,68,68,0.45); }

    .pst-items-btn {
        background-color: var(--erp-surface-2);
        color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong);
        border-radius: 5px;
        padding: 4px 10px;
        font-size: 0.78rem;
        font-weight: 700;
        cursor: pointer;
        white-space: nowrap;
    }
    .pst-items-btn:hover, .pst-items-btn.active {
        background-color: #e37209;
        border-color: #e37209;
        color: #ffffff !important;
    }
    .pst-contact-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.75rem;
        font-weight: 600;
        text-decoration: none !important;
        color: #ffffff !important;
        margin: 2px;
        white-space: nowrap;
    }
    .pst-btn-call { background-color: #2563eb; border: 1px solid #3b82f6; }
    .pst-btn-wa { background-color: #16a34a; border: 1px solid #22c55e; }
    .pst-btn-mail { background-color: #0284c7; border: 1px solid #38bdf8; }
    .pst-btn-print { background-color: #52525b; border: 1px solid #71717a; }
    .pst-btn-rec { background-color: #e37209; border: 1px solid #f97316; }
    .pst-card {
        background-color: var(--erp-surface-card);
        border: 1px solid var(--erp-border-strong);
        border-radius: 8px;
        overflow: hidden;
        margin-bottom: 18px;
    }
    .pst-card-header {
        background-color: var(--erp-surface-alt);
        border-bottom: 2px solid #e37209;
        padding: 12px 16px;
        color: var(--erp-text);
    }
    .pst-card-footer {
        background-color: var(--erp-surface-alt);
        border-top: 1px solid var(--erp-border-strong);
        padding: 10px 16px;
    }
</style>

<!-- KPI Summary Strip -->
<div class="pst-kpi-strip">
    <div class="pst-kpi-box">
        <div class="pst-kpi-label">Total POs</div>
        <div class="pst-kpi-val"><?php echo count($grouped_pos); ?></div>
        <div class="pst-kpi-sub">
            <span style="color: var(--erp-amber);"><?php echo $pending_po_count; ?> Pending</span> &bull;
            <span style="color: var(--erp-green);"><?php echo $completed_po_count; ?> Completed</span>
        </div>
    </div>
    <div class="pst-kpi-box" style="border-left-color: #a855f7;">
        <div class="pst-kpi-label">Suppliers</div>
        <div class="pst-kpi-val"><?php echo count($unique_suppliers); ?></div>
        <div class="pst-kpi-sub"><?php echo is_array($res2) ? count($res2) : 0; ?> PO line items</div>
    </div>
    <div class="pst-kpi-box" style="border-left-color: #38bdf8;">
        <div class="pst-kpi-label">Total Ordered</div>
        <div class="pst-kpi-val" style="color: var(--erp-cyan-bright);"><?php echo safe_num_format($grand_total_ordered, 2); ?></div>
        <div class="pst-kpi-sub">₹<?php echo safe_num_format($grand_ordered_amt, 2); ?></div>
    </div>
    <div class="pst-kpi-box" style="border-left-color: #22c55e;">
        <div class="pst-kpi-label">Total Received</div>
        <div class="pst-kpi-val" style="color: var(--erp-green);"><?php echo safe_num_format($grand_total_received, 2); ?></div>
        <div class="pst-kpi-sub">₹<?php echo safe_num_format($grand_received_amt, 2); ?></div>
    </div>
    <div class="pst-kpi-box" style="border-left-color: #ef4444;">
        <div class="pst-kpi-label">Total Pending</div>
        <div class="pst-kpi-val" style="color: var(--erp-red);"><?php echo safe_num_format($grand_total_remaining, 2); ?></div>
        <div class="pst-kpi-sub">₹<?php echo safe_num_format($grand_pending_amt, 2); ?></div>
    </div>
</div>

<!-- Overall Completion Bar -->
<div class="pst-progress-wrap">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <span style="font-size: 0.82rem; color: var(--erp-text-label); font-weight: 600;">OVERALL DELIVERY COMPLETION</span>
        <span style="font-size: 0.92rem; font-weight: 700; color: <?php echo ($grand_progress == 100) ? '#4ade80' : '#e37209'; ?>;"><?php echo $grand_progress; ?>%</span>
    </div>
    <div class="progress" style="height: 10px; border-radius: 5px; background-color: var(--erp-surface-3);">
        <div class="progress-bar" role="progressbar" style="width: <?php echo $grand_progress; ?>%; background-color: <?php echo ($grand_progress == 100) ? '#22c55e' : '#e37209'; ?>; border-radius: 5px;"></div>
    </div>
</div>

<?php if (empty($res2)): ?>
    <div class="text-center py-4" style="color: var(--erp-text-muted); background-color: var(--erp-surface-card); border: 1px solid var(--erp-border-strong); border-radius: 6px;">
        No PO Product Status records found for the selected filters.
    </div>
<?php elseif ($report_type === 'table_expand'): ?>
    <!-- ================= MODE 1: PO SUMMARY TABLE (EXPANDABLE ITEMS) ================= -->
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
        <div style="font-size: 0.82rem; color: var(--erp-text-muted);">
            Showing <strong style="color: var(--erp-text-strong);"><?php echo count($grouped_pos); ?></strong> PO<?php echo count($grouped_pos) == 1 ? '' : 's'; ?>
            <?php if ($auto_expand): ?>
                &mdash; <span style="color:#e37209;">Item filter active (matching items highlighted)</span>
            <?php endif; ?>
        </div>
        <button type="button" id="pst_toggle_all_items" class="btn btn-sm btn-outline-light" data-expanded="<?php echo $auto_expand ? '1' : '0'; ?>">
            <?php echo $auto_expand ? 'Collapse All Items' : 'Expand All Items'; ?>
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-sm pst-table" id="printed_table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 45px;">#</th>
                    <th>PO No. &amp; Stage</th>
                    <th>PO Date &amp; Pending Since</th>
                    <th>Supplier &amp; Contact</th>
                    <th class="text-center">Items</th>
                    <th class="text-right">Ordered</th>
                    <th class="text-right">Received</th>
                    <th class="text-right">Pending</th>
                    <th style="min-width: 110px;">Progress</th>
                    <th class="text-right">Pending Value (₹)</th>
                    <th class="text-center" style="min-width: 210px;">Follow-Up &amp; Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $row_num = 1;
                foreach ($grouped_pos as $po_id => $items)
                {
                    $first = $items[0];
                    $po_no = isset($first['po_no']) ? $first['po_no'] : '';
                    $po_date_raw = isset($first['po_date']) ? $first['po_date'] : '';
                    $po_date_dmy = !empty($po_date_raw) ? $this->Base->change_date_dmy($po_date_raw) : '-';
                    $exp_del_raw = (!empty($first['expected_delivery_date']) && $first['expected_delivery_date'] !== '0000-00-00') ? $first['expected_delivery_date'] : '';
                    $po_type = isset($first['po_type']) ? trim($first['po_type']) : '';
                    $po_stage = isset($first['po_stage']) ? (int)$first['po_stage'] : 0;
                    $st_label = isset($stage_meta[$po_stage]) ? $stage_meta[$po_stage][0] : 'Stage '.$po_stage;
                    $st_cls = isset($stage_meta[$po_stage]) ? $stage_meta[$po_stage][1] : 'pst-stage-info';

                    $supplier_name = isset($first['sname']) ? $first['sname'] : '';
                    $contact_person = !empty($first['s_person_name']) ? $first['s_person_name'] : (isset($first['con_name1']) ? $first['con_name1'] : '');
                    $supplier_tel = !empty($first['s_person_mob']) ? $first['s_person_mob'] : (!empty($first['con_mob1']) ? $first['con_mob1'] : (isset($first['telphone']) ? $first['telphone'] : ''));
                    $supplier_email = !empty($first['s_email']) ? $first['s_email'] : (!empty($first['sup_email']) ? $first['sup_email'] : (isset($first['con_email1']) ? $first['con_email1'] : ''));
                    $supplier_city = trim((isset($first['city']) ? $first['city'] : '').(!empty($first['state']) ? ', '.$first['state'] : ''), ', ');

                    $po_ord = 0; $po_rec = 0; $po_ord_amt = 0; $po_rec_amt = 0;
                    $wa_lines = array();
                    $idx_wa = 1;
                    foreach ($items as $it) {
                        $iq = floatval($it['qunt']);
                        $ir = floatval($it['rev_qunt']);
                        $ipend = max(0, $iq - $ir);
                        $irate = (isset($it['net']) && $it['net'] !== '') ? floatval($it['net']) : floatval($it['rate']);
                        $po_ord += $iq;
                        $po_rec += $ir;
                        $po_ord_amt += isset($it['amount']) ? floatval($it['amount']) : ($iq * $irate);
                        $po_rec_amt += !empty($it['rev_amount']) ? floatval($it['rev_amount']) : ($ir * $irate);
                        if ($ipend > 0) {
                            $wa_lines[] = "{$idx_wa}. {$it['pname']} - Ordered: ".safe_num_format($iq,2)." {$it['uname']}, Rec: ".safe_num_format($ir,2).", Pending: ".safe_num_format($ipend,2);
                            $idx_wa++;
                        }
                    }
                    $po_pend = max(0, $po_ord - $po_rec);
                    $po_pend_amt = max(0, $po_ord_amt - $po_rec_amt);
                    $po_pct = ($po_ord > 0) ? min(100, round(($po_rec / $po_ord) * 100)) : 0;

                    $pending_days = po_pending_days_calc($po_date_raw);
                    $is_overdue = ($po_pend > 0 && $exp_del_raw !== '' && $exp_del_raw < $today_ymd);

                    // Build follow-up message
                    $wa_msg = "Hello {$supplier_name},\n";
                    $wa_msg .= "*Pending PO Reminder - PO No: {$po_no}* (Date: {$po_date_dmy})\n";
                    if ($po_pend > 0) {
                        $wa_msg .= "Pending Since: {$pending_days} day(s)\n";
                        $wa_msg .= "-----------------------------\n";
                        $wa_msg .= implode("\n", $wa_lines) . "\n";
                        $wa_msg .= "-----------------------------\n";
                        $wa_msg .= "Total Pending Qty: ".safe_num_format($po_pend,2)." | Completion: {$po_pct}%\n";
                        $wa_msg .= "Kindly share dispatch / delivery update.";
                    } else {
                        $wa_msg .= "All ordered items have been received (100% Complete).";
                    }
                    $tel_digits = preg_replace('/[^0-9]/', '', $supplier_tel);
                    if (strlen($tel_digits) === 10) { $tel_digits = '91' . $tel_digits; }
                    $wa_url = "https://api.whatsapp.com/send?phone={$tel_digits}&text=" . urlencode($wa_msg);
                    $mail_url = "mailto:{$supplier_email}?subject=" . rawurlencode("PO Pending Follow-up - PO #{$po_no}") . "&body=" . rawurlencode($wa_msg);
                    ?>
                    <tr class="pst-main-row">
                        <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $row_num++; ?>.</td>

                        <td style="white-space: nowrap;">
                            <div style="font-family: monospace; color: #e37209; font-weight: 700; font-size: 0.94rem;">#<?php echo htmlspecialchars($po_no, ENT_QUOTES, 'UTF-8'); ?></div>
                            <span class="pst-pill <?php echo $st_cls; ?>" style="margin-top: 3px;"><?php echo $st_label; ?></span>
                            <?php if ($po_stage === 4): ?>
                                <br><span class="pst-pill pst-stage-warn" style="margin-top: 3px;" title="PO approved at stage 4, not yet sent to supplier">⚠ Unsent to Sup.</span>
                            <?php endif; ?>
                            <?php if ($po_type !== ''): ?>
                                <span class="pst-pill" style="background-color: var(--erp-surface-2); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong); margin-left:3px;"><?php echo htmlspecialchars($po_type, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </td>

                        <td style="white-space: nowrap;">
                            <div style="color: var(--erp-text-strong); font-weight: 600;"><?php echo $po_date_dmy; ?></div>
                            <?php if ($po_pend <= 0): ?>
                                <span class="pst-pill pst-age-ok" style="margin-top: 3px;">Completed ✓</span>
                            <?php else: ?>
                                <?php
                                $age_cls = ($pending_days >= 15) ? 'pst-age-high' : (($pending_days >= 5) ? 'pst-age-mid' : 'pst-stage-info');
                                $age_txt = ($pending_days == 0) ? 'Pending: Today' : "Pending: {$pending_days} day".($pending_days > 1 ? 's' : '');
                                ?>
                                <span class="pst-pill <?php echo $age_cls; ?>" style="margin-top: 3px;"><?php echo $age_txt; ?></span>
                            <?php endif; ?>
                            <?php if ($exp_del_raw !== ''): ?>
                                <br><small style="color: <?php echo $is_overdue ? '#f87171' : '#aaaaaa'; ?>; font-weight: <?php echo $is_overdue ? '700' : '400'; ?>;">
                                    Exp: <?php echo $this->Base->change_date_dmy($exp_del_raw); ?><?php echo $is_overdue ? ' (Overdue)' : ''; ?>
                                </small>
                            <?php elseif ($po_stage !== 3): ?>
                                <br><span class="pst-pill pst-stage-warn" style="margin-top: 3px;">⚠ Exp. Del Missing</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <div style="color: var(--erp-text-strong); font-weight: 700;"><?php echo htmlspecialchars($supplier_name, ENT_QUOTES, 'UTF-8'); ?></div>
                            <?php if (!empty($contact_person)): ?>
                                <small style="color: var(--erp-text-label);">Contact: <?php echo htmlspecialchars($contact_person, ENT_QUOTES, 'UTF-8'); ?></small><br>
                            <?php endif; ?>
                            <small style="color: var(--erp-cyan-bright);"><?php echo !empty($supplier_tel) ? htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8') : 'No Phone'; ?></small>
                            <?php if (!empty($supplier_email)): ?>
                                <br><small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($supplier_email, ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                            <?php if (!empty($supplier_city)): ?>
                                <br><small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($supplier_city, ENT_QUOTES, 'UTF-8'); ?></small>
                            <?php endif; ?>
                        </td>

                        <td class="text-center">
                            <button type="button"
                                    class="pst-items-btn <?php echo $auto_expand ? 'active' : ''; ?>"
                                    data-target="#pst_po_items_<?php echo $po_id; ?>"
                                    onclick="togglePoStatusItemsRow(this)">
                                Items (<?php echo count($items); ?>) <span class="toggle-arrow"><?php echo $auto_expand ? '▴' : '▾'; ?></span>
                            </button>
                        </td>

                        <td class="text-right font-weight-bold" style="color: var(--erp-text-strong); white-space: nowrap;"><?php echo safe_num_format($po_ord, 2); ?></td>
                        <td class="text-right font-weight-bold" style="color: var(--erp-green); white-space: nowrap;"><?php echo safe_num_format($po_rec, 2); ?></td>
                        <td class="text-right font-weight-bold" style="color: <?php echo ($po_pend > 0) ? '#f87171' : '#4ade80'; ?>; white-space: nowrap;"><?php echo safe_num_format($po_pend, 2); ?></td>

                        <td>
                            <div class="d-flex align-items-center" style="gap: 6px;">
                                <span style="font-size: 0.78rem; font-weight: 700; color: var(--erp-text-strong); min-width: 32px;"><?php echo $po_pct; ?>%</span>
                                <div class="progress flex-grow-1" style="height: 8px; border-radius: 4px; background-color: var(--erp-surface-3);">
                                    <div class="progress-bar" style="width: <?php echo $po_pct; ?>%; background-color: <?php echo ($po_pct == 100) ? '#22c55e' : '#e37209'; ?>; border-radius: 4px;"></div>
                                </div>
                            </div>
                        </td>

                        <td class="text-right" style="white-space: nowrap;">
                            <div style="color: <?php echo ($po_pend_amt > 0) ? '#f87171' : '#4ade80'; ?>; font-weight: 700;">₹<?php echo safe_num_format($po_pend_amt, 2); ?></div>
                            <small style="color: var(--erp-text-muted);">of ₹<?php echo safe_num_format($po_ord_amt, 2); ?></small>
                        </td>

                        <td class="text-center">
                            <?php if (!empty($supplier_tel)): ?>
                                <a href="tel:<?php echo htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'); ?>" class="pst-contact-btn pst-btn-call" title="Call Supplier">Call</a>
                                <a href="<?php echo $wa_url; ?>" target="_blank" class="pst-contact-btn pst-btn-wa" title="WhatsApp Reminder">WhatsApp</a>
                            <?php endif; ?>
                            <?php if (!empty($supplier_email)): ?>
                                <a href="<?php echo $mail_url; ?>" class="pst-contact-btn pst-btn-mail" title="Email Reminder">Email</a>
                            <?php endif; ?>
                            <a target="_blank" href="<?php echo base_url(); ?>index.php/Welcome/print_po/<?php echo $po_id; ?>" class="pst-contact-btn pst-btn-print" title="Print PO">Print</a>
                            <?php if ($po_stage == 5 && $po_pend > 0): ?>
                                <a target="_blank" href="<?php echo base_url(); ?>index.php/Welcome/home?Po/add_invoice2" class="pst-contact-btn pst-btn-rec" title="Receive Material Against PO">Receive</a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Expandable PO Item Details -->
                    <tr class="pst-detail-row" id="pst_po_items_<?php echo $po_id; ?>" style="<?php echo $auto_expand ? '' : 'display:none;'; ?>">
                        <td colspan="11">
                            <table class="pst-subtable">
                                <thead>
                                    <tr>
                                        <th class="text-center" style="width: 38px;">#</th>
                                        <th>Item / Product</th>
                                        <th class="text-center">HSN</th>
                                        <th class="text-right">Net Rate (₹)</th>
                                        <th class="text-right">Ordered Qty</th>
                                        <th class="text-center">Unit</th>
                                        <th class="text-right">Received Qty</th>
                                        <th class="text-right">Pending Qty</th>
                                        <th class="text-right">Pending Amt (₹)</th>
                                        <th style="width: 140px;">Status / Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $item_i = 1;
                                    foreach ($items as $it)
                                    {
                                        $it_q = floatval($it['qunt']);
                                        $it_r = floatval($it['rev_qunt']);
                                        $it_p = max(0, $it_q - $it_r);
                                        $it_rate = (isset($it['net']) && $it['net'] !== '') ? floatval($it['net']) : floatval($it['rate']);
                                        $it_pend_amt = $it_p * $it_rate;
                                        $it_pct = ($it_q > 0) ? min(100, round(($it_r / $it_q) * 100)) : 0;
                                        $is_match = false;
                                        if ($filter_pid > 0 && (int)$it['product_id'] === $filter_pid) {
                                            $is_match = true;
                                        } elseif ($filter_ptxt !== '' && (stripos((string)$it['pname'], $filter_ptxt) !== false || stripos((string)$it['hsn'], $filter_ptxt) !== false)) {
                                            $is_match = true;
                                        }
                                        ?>
                                        <tr class="<?php echo $is_match ? 'pst-item-matched' : ''; ?>">
                                            <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $item_i++; ?>.</td>
                                            <td>
                                                <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($it['pname'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                                <?php if (!empty($it['pdetails'])): ?>
                                                    <small style="color: var(--erp-text-muted);"> &mdash; <?php echo htmlspecialchars($it['pdetails'], ENT_QUOTES, 'UTF-8'); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center" style="font-family: monospace;"><?php echo !empty($it['hsn']) ? htmlspecialchars($it['hsn'], ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                            <td class="text-right">₹<?php echo safe_num_format($it_rate, 2); ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-text-strong);"><?php echo safe_num_format($it_q, 2); ?></td>
                                            <td class="text-center"><?php echo htmlspecialchars($it['uname'], ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td class="text-right font-weight-bold" style="color: var(--erp-green);"><?php echo safe_num_format($it_r, 2); ?></td>
                                            <td class="text-right font-weight-bold" style="color: <?php echo ($it_p > 0) ? '#f87171' : '#4ade80'; ?>;"><?php echo safe_num_format($it_p, 2); ?></td>
                                            <td class="text-right" style="color: <?php echo ($it_pend_amt > 0) ? '#fbbf24' : '#4ade80'; ?>;">₹<?php echo safe_num_format($it_pend_amt, 2); ?></td>
                                            <td>
                                                <div class="d-flex align-items-center" style="gap: 6px;">
                                                    <span style="font-size: 0.76rem; font-weight: 700; min-width: 32px;"><?php echo $it_pct; ?>%</span>
                                                    <div class="progress flex-grow-1" style="height: 8px; border-radius: 4px; background-color: var(--erp-surface-3);">
                                                        <div class="progress-bar" style="width: <?php echo $it_pct; ?>%; background-color: <?php echo ($it_pct == 100) ? '#22c55e' : '#e37209'; ?>; border-radius: 4px;"></div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <?php
                }
                ?>
            </tbody>
        </table>
    </div>

<?php elseif ($report_type === 'supplier_wise'): ?>
    <!-- ================= MODE 3: SUPPLIER-WISE COMBINED CARDS ================= -->
    <?php
    $grouped_suppliers = array();
    foreach ($res2 as $r) {
        $grouped_suppliers[$r['supplier_id']][] = $r;
    }

    foreach ($grouped_suppliers as $supplier_id => $items)
    {
        $first = $items[0];
        $supplier_name = isset($first['sname']) ? $first['sname'] : '';
        $contact_person = !empty($first['s_person_name']) ? $first['s_person_name'] : (isset($first['con_name1']) ? $first['con_name1'] : '');
        $supplier_tel = !empty($first['s_person_mob']) ? $first['s_person_mob'] : (!empty($first['con_mob1']) ? $first['con_mob1'] : (isset($first['telphone']) ? $first['telphone'] : ''));
        $supplier_email = !empty($first['s_email']) ? $first['s_email'] : (!empty($first['sup_email']) ? $first['sup_email'] : (isset($first['con_email1']) ? $first['con_email1'] : ''));
        $supplier_addr = trim((isset($first['address']) ? $first['address'] : '').' '.(isset($first['city']) ? $first['city'] : '').' '.(isset($first['state']) ? $first['state'] : '').' '.(isset($first['zip']) ? $first['zip'] : ''));
        if (empty($supplier_addr)) $supplier_addr = 'N/A';

        $combined_items = array();
        $po_list = array();
        $oldest_pending_days = 0;
        $sup_ord = 0; $sup_rec = 0;

        foreach ($items as $item) {
            $pid = $item['product_id'];
            $po_no = $item['po_no'];
            if (!in_array($po_no, $po_list)) $po_list[] = $po_no;

            $iq = floatval($item['qunt']);
            $ir = floatval($item['rev_qunt']);
            if ($iq > $ir) {
                $d_age = po_pending_days_calc($item['po_date']);
                if ($d_age > $oldest_pending_days) $oldest_pending_days = $d_age;
            }

            if (!isset($combined_items[$pid])) {
                $combined_items[$pid] = array(
                    'pname' => $item['pname'],
                    'uname' => $item['uname'],
                    'rates' => array(),
                    'qunt' => 0.0,
                    'rev_qunt' => 0.0,
                    'po_nos' => array(),
                    'max_days' => 0
                );
            }
            $combined_items[$pid]['qunt'] += $iq;
            $combined_items[$pid]['rev_qunt'] += $ir;
            if (!in_array($po_no, $combined_items[$pid]['po_nos'])) $combined_items[$pid]['po_nos'][] = $po_no;
            $rt = (isset($item['net']) && $item['net'] !== '') ? $item['net'] : $item['rate'];
            if (!in_array($rt, $combined_items[$pid]['rates'])) $combined_items[$pid]['rates'][] = $rt;
            if ($iq > $ir) {
                $item_age = po_pending_days_calc($item['po_date']);
                if ($item_age > $combined_items[$pid]['max_days']) $combined_items[$pid]['max_days'] = $item_age;
            }
            $sup_ord += $iq;
            $sup_rec += $ir;
        }
        $sup_pend = max(0, $sup_ord - $sup_rec);
        $sup_pct = ($sup_ord > 0) ? min(100, round(($sup_rec / $sup_ord) * 100)) : 0;

        $wa_msg = "*Pending PO Summary - {$supplier_name}*\nPOs: ".implode(', ', $po_list)."\n";
        if ($sup_pend > 0) $wa_msg .= "Oldest Pending: {$oldest_pending_days} day(s)\n";
        $wa_msg .= "-----------------------------\n";
        $idx = 1;
        foreach ($combined_items as $ci) {
            $cp = max(0, $ci['qunt'] - $ci['rev_qunt']);
            $wa_msg .= "{$idx}. {$ci['pname']} - Ord: ".safe_num_format($ci['qunt'],2)." {$ci['uname']}, Rec: ".safe_num_format($ci['rev_qunt'],2).", Pending: ".safe_num_format($cp,2)."\n";
            $idx++;
        }
        $wa_msg .= "-----------------------------\nTotal Pending: ".safe_num_format($sup_pend,2)." | Completion: {$sup_pct}%";

        $tel_digits = preg_replace('/[^0-9]/', '', $supplier_tel);
        if (strlen($tel_digits) === 10) $tel_digits = '91' . $tel_digits;
        $wa_url = "https://api.whatsapp.com/send?phone={$tel_digits}&text=" . urlencode($wa_msg);
        $mail_url = "mailto:{$supplier_email}?subject=" . rawurlencode("Pending PO Summary - {$supplier_name}") . "&body=" . rawurlencode($wa_msg);
        ?>
        <div class="pst-card">
            <div class="pst-card-header">
                <div class="row align-items-center">
                    <div class="col-md-4">
                        <div style="font-size: 0.72rem; color: var(--erp-text-muted); text-transform: uppercase;">Supplier</div>
                        <div style="font-size: 1.1rem; font-weight: 700; color: #e37209;"><?php echo htmlspecialchars($supplier_name, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php if ($contact_person !== ''): ?><small style="color: var(--erp-text-label);">Contact: <?php echo htmlspecialchars($contact_person, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <div style="font-size: 0.72rem; color: var(--erp-text-muted); text-transform: uppercase;">Phone / Email</div>
                        <div style="color: var(--erp-cyan-bright); font-weight: 600;"><?php echo !empty($supplier_tel) ? htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8') : 'N/A'; ?></div>
                        <?php if ($supplier_email !== ''): ?><small style="color: var(--erp-text-label);"><?php echo htmlspecialchars($supplier_email, ENT_QUOTES, 'UTF-8'); ?></small><?php endif; ?>
                    </div>
                    <div class="col-md-2">
                        <div style="font-size: 0.72rem; color: var(--erp-text-muted); text-transform: uppercase;">POs / Pending Age</div>
                        <div>
                            <span class="pst-pill pst-stage-blue"><?php echo count($po_list); ?> PO<?php echo count($po_list)>1?'s':''; ?></span>
                            <?php if ($sup_pend > 0): ?>
                                <span class="pst-pill pst-age-mid" style="margin-left:4px;"><?php echo $oldest_pending_days; ?>d</span>
                            <?php else: ?>
                                <span class="pst-pill pst-age-ok" style="margin-left:4px;">Done</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-3 text-md-right mt-2 mt-md-0">
                        <?php if (!empty($supplier_tel)): ?>
                            <a href="tel:<?php echo htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'); ?>" class="pst-contact-btn pst-btn-call">Call</a>
                            <a href="<?php echo $wa_url; ?>" target="_blank" class="pst-contact-btn pst-btn-wa">WhatsApp</a>
                        <?php endif; ?>
                        <?php if (!empty($supplier_email)): ?>
                            <a href="<?php echo $mail_url; ?>" class="pst-contact-btn pst-btn-mail">Email</a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="mt-2 pt-2 d-flex justify-content-between flex-wrap" style="border-top: 1px solid var(--erp-border); font-size: 0.8rem; color: var(--erp-text-label); gap: 8px;">
                    <span><strong style="color: var(--erp-text-muted);">Address:</strong> <?php echo htmlspecialchars($supplier_addr, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span><strong style="color: var(--erp-text-muted);">PO Nos:</strong> <span style="color: var(--erp-text-strong);"><?php echo implode(', ', $po_list); ?></span></span>
                </div>
            </div>
            <div class="table-responsive">
                <table class="pst-subtable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 40px;">#</th>
                            <th>Item Description (Combined)</th>
                            <th class="text-right">Rate(s)</th>
                            <th class="text-right">Ordered</th>
                            <th class="text-center">Unit</th>
                            <th class="text-right">Received</th>
                            <th class="text-right">Pending</th>
                            <th class="text-center">Pending Since</th>
                            <th style="width: 150px;">Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $ii = 1; foreach ($combined_items as $ci):
                            $cp = max(0, $ci['qunt'] - $ci['rev_qunt']);
                            $cpct = ($ci['qunt'] > 0) ? min(100, round(($ci['rev_qunt'] / $ci['qunt']) * 100)) : 0;
                            $rates_str = implode(', ', array_map(function($x){ return '₹'.safe_num_format($x,2); }, $ci['rates']));
                        ?>
                            <tr>
                                <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $ii++; ?>.</td>
                                <td>
                                    <strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($ci['pname'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <br><small style="color: var(--erp-text-muted);">POs: <?php echo implode(', ', $ci['po_nos']); ?></small>
                                </td>
                                <td class="text-right"><?php echo $rates_str; ?></td>
                                <td class="text-right font-weight-bold"><?php echo safe_num_format($ci['qunt'], 2); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($ci['uname'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-right font-weight-bold" style="color: var(--erp-green);"><?php echo safe_num_format($ci['rev_qunt'], 2); ?></td>
                                <td class="text-right font-weight-bold" style="color:<?php echo $cp>0?'#f87171':'#4ade80';?>;"><?php echo safe_num_format($cp, 2); ?></td>
                                <td class="text-center">
                                    <?php if ($cp <= 0): ?>
                                        <span class="pst-pill pst-age-ok">Done</span>
                                    <?php else: ?>
                                        <span class="pst-pill <?php echo $ci['max_days']>=15?'pst-age-high':'pst-age-mid'; ?>"><?php echo $ci['max_days']==0?'Today':$ci['max_days'].'d'; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap: 6px;">
                                        <span style="font-size:0.78rem; font-weight:700; min-width:34px;"><?php echo $cpct; ?>%</span>
                                        <div class="progress flex-grow-1" style="height: 8px; border-radius: 4px; background-color: var(--erp-surface-3);">
                                            <div class="progress-bar" style="width: <?php echo $cpct; ?>%; background-color: <?php echo ($cpct == 100) ? '#22c55e' : '#e37209'; ?>; border-radius: 4px;"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pst-card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                <div style="font-size: 0.84rem; color: var(--erp-text-label);">
                    Ordered: <strong style="color: var(--erp-text-strong);"><?php echo safe_num_format($sup_ord, 2); ?></strong> &bull;
                    Received: <strong style="color: var(--erp-green);"><?php echo safe_num_format($sup_rec, 2); ?></strong> &bull;
                    Pending: <strong style="color: var(--erp-red);"><?php echo safe_num_format($sup_pend, 2); ?></strong>
                </div>
                <div style="font-weight: 700; color: <?php echo ($sup_pct == 100) ? '#4ade80' : '#e37209'; ?>;">
                    Completion: <?php echo $sup_pct; ?>%
                </div>
            </div>
        </div>
        <?php
    }

else: ?>
    <!-- ================= MODE 2: PO-WISE FULL CARDS ================= -->
    <?php
    $nos = 1;
    foreach ($grouped_pos as $po_id => $items)
    {
        $first = $items[0];
        $po_no = isset($first['po_no']) ? $first['po_no'] : '';
        $po_date_raw = isset($first['po_date']) ? $first['po_date'] : '';
        $po_date_dmy = !empty($po_date_raw) ? $this->Base->change_date_dmy($po_date_raw) : '-';
        $supplier_name = isset($first['sname']) ? $first['sname'] : '';
        $contact_person = !empty($first['s_person_name']) ? $first['s_person_name'] : (isset($first['con_name1']) ? $first['con_name1'] : '');
        $supplier_tel = !empty($first['s_person_mob']) ? $first['s_person_mob'] : (!empty($first['con_mob1']) ? $first['con_mob1'] : (isset($first['telphone']) ? $first['telphone'] : ''));
        $supplier_email = !empty($first['s_email']) ? $first['s_email'] : (!empty($first['sup_email']) ? $first['sup_email'] : (isset($first['con_email1']) ? $first['con_email1'] : ''));
        $supplier_addr = trim((isset($first['address']) ? $first['address'] : '').' '.(isset($first['city']) ? $first['city'] : '').' '.(isset($first['state']) ? $first['state'] : '').' '.(isset($first['zip']) ? $first['zip'] : ''));
        if (empty($supplier_addr)) $supplier_addr = 'N/A';

        $po_ord = 0; $po_rec = 0; $wa_lines = array(); $widx = 1;
        foreach ($items as $it) {
            $iq = floatval($it['qunt']); $ir = floatval($it['rev_qunt']); $ip = max(0, $iq - $ir);
            $po_ord += $iq; $po_rec += $ir;
            if ($ip > 0) $wa_lines[] = ($widx++).". {$it['pname']} - Ord: ".safe_num_format($iq,2)." {$it['uname']}, Rec: ".safe_num_format($ir,2).", Pending: ".safe_num_format($ip,2);
        }
        $po_pend = max(0, $po_ord - $po_rec);
        $po_pct = ($po_ord > 0) ? min(100, round(($po_rec / $po_ord) * 100)) : 0;
        $pending_days = po_pending_days_calc($po_date_raw);

        $wa_msg = "Hello {$supplier_name},\n*Pending PO Reminder - PO No: {$po_no}* (Date: {$po_date_dmy})\n";
        if ($po_pend > 0) {
            $wa_msg .= "Pending Since: {$pending_days} day(s)\n-----------------------------\n".implode("\n", $wa_lines)."\n-----------------------------\nTotal Pending: ".safe_num_format($po_pend,2);
        } else {
            $wa_msg .= "All items received (100% Complete).";
        }
        $tel_digits = preg_replace('/[^0-9]/', '', $supplier_tel);
        if (strlen($tel_digits) === 10) $tel_digits = '91' . $tel_digits;
        $wa_url = "https://api.whatsapp.com/send?phone={$tel_digits}&text=" . urlencode($wa_msg);
        $mail_url = "mailto:{$supplier_email}?subject=" . rawurlencode("PO Pending Follow-up - PO #{$po_no}") . "&body=" . rawurlencode($wa_msg);
        ?>
        <div class="pst-card">
            <div class="pst-card-header">
                <div class="row align-items-center">
                    <div class="col-md-3">
                        <span style="color: var(--erp-text-muted); font-weight:600;"><?php echo $nos++; ?>.</span>
                        <span style="color:#e37209; font-weight:700; font-size:1.05rem; font-family:monospace;">PO #<?php echo htmlspecialchars($po_no, ENT_QUOTES, 'UTF-8'); ?></span>
                        <div style="font-size:0.8rem; color: var(--erp-text-label); margin-top:2px;">
                            Date: <?php echo $po_date_dmy; ?>
                            <?php if ($po_pend <= 0): ?>
                                <span class="pst-pill pst-age-ok" style="margin-left:5px;">Completed ✓</span>
                            <?php else: ?>
                                <span class="pst-pill <?php echo $pending_days>=15?'pst-age-high':'pst-age-mid'; ?>" style="margin-left:5px;"><?php echo $pending_days==0?'Pending: Today':"Pending: {$pending_days}d"; ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div style="color: var(--erp-text-strong); font-weight:700;"><?php echo htmlspecialchars($supplier_name, ENT_QUOTES, 'UTF-8'); ?></div>
                        <div style="font-size:0.8rem; color: var(--erp-text-label);">
                            <?php if($contact_person!=='') echo htmlspecialchars($contact_person, ENT_QUOTES, 'UTF-8').' | '; ?>
                            <span style="color: var(--erp-cyan-bright);"><?php echo !empty($supplier_tel)?htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'):'No Phone'; ?></span>
                            <?php if($supplier_email!=='') echo ' | '.htmlspecialchars($supplier_email, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                        <small style="color: var(--erp-text-muted);"><?php echo htmlspecialchars($supplier_addr, ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                    <div class="col-md-4 text-md-right mt-2 mt-md-0">
                        <?php if (!empty($supplier_tel)): ?>
                            <a href="tel:<?php echo htmlspecialchars($supplier_tel, ENT_QUOTES, 'UTF-8'); ?>" class="pst-contact-btn pst-btn-call">Call</a>
                            <a href="<?php echo $wa_url; ?>" target="_blank" class="pst-contact-btn pst-btn-wa">WhatsApp</a>
                        <?php endif; ?>
                        <?php if (!empty($supplier_email)): ?>
                            <a href="<?php echo $mail_url; ?>" class="pst-contact-btn pst-btn-mail">Email</a>
                        <?php endif; ?>
                        <a target="_blank" href="<?php echo base_url(); ?>index.php/Welcome/print_po/<?php echo $po_id; ?>" class="pst-contact-btn pst-btn-print">Print</a>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="pst-subtable">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:40px;">#</th>
                            <th>Item / Product</th>
                            <th class="text-center">HSN</th>
                            <th class="text-right">Rate (₹)</th>
                            <th class="text-right">Ordered</th>
                            <th class="text-center">Unit</th>
                            <th class="text-right">Received</th>
                            <th class="text-right">Pending</th>
                            <th style="width:150px;">Progress</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $ii = 1; foreach ($items as $it):
                            $iq = floatval($it['qunt']); $ir = floatval($it['rev_qunt']); $ip = max(0, $iq - $ir);
                            $irt = (isset($it['net']) && $it['net']!=='') ? floatval($it['net']) : floatval($it['rate']);
                            $ipct = ($iq > 0) ? min(100, round(($ir / $iq) * 100)) : 0;
                        ?>
                            <tr>
                                <td class="text-center" style="color: var(--erp-text-muted);"><?php echo $ii++; ?>.</td>
                                <td><strong style="color: var(--erp-text-strong);"><?php echo htmlspecialchars($it['pname'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td class="text-center" style="font-family:monospace;"><?php echo !empty($it['hsn'])?htmlspecialchars($it['hsn'], ENT_QUOTES, 'UTF-8'):'-'; ?></td>
                                <td class="text-right">₹<?php echo safe_num_format($irt, 2); ?></td>
                                <td class="text-right font-weight-bold"><?php echo safe_num_format($iq, 2); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($it['uname'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="text-right font-weight-bold" style="color: var(--erp-green);"><?php echo safe_num_format($ir, 2); ?></td>
                                <td class="text-right font-weight-bold" style="color:<?php echo $ip>0?'#f87171':'#4ade80';?>;"><?php echo safe_num_format($ip, 2); ?></td>
                                <td>
                                    <div class="d-flex align-items-center" style="gap:6px;">
                                        <span style="font-size:0.78rem; font-weight:700; min-width:34px;"><?php echo $ipct; ?>%</span>
                                        <div class="progress flex-grow-1" style="height:8px; border-radius:4px; background-color: var(--erp-surface-3);">
                                            <div class="progress-bar" style="width:<?php echo $ipct; ?>%; background-color:<?php echo $ipct==100?'#22c55e':'#e37209'; ?>; border-radius:4px;"></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="pst-card-footer d-flex justify-content-between align-items-center flex-wrap" style="gap:8px;">
                <div style="font-size:0.84rem; color: var(--erp-text-label);">
                    Ordered: <strong style="color: var(--erp-text-strong);"><?php echo safe_num_format($po_ord, 2); ?></strong> &bull;
                    Received: <strong style="color: var(--erp-green);"><?php echo safe_num_format($po_rec, 2); ?></strong> &bull;
                    Pending: <strong style="color: var(--erp-red);"><?php echo safe_num_format($po_pend, 2); ?></strong>
                </div>
                <div style="font-weight:700; color:<?php echo $po_pct==100?'#4ade80':'#e37209'; ?>;">Completion: <?php echo $po_pct; ?>%</div>
            </div>
        </div>
        <?php
    }
endif; ?>
