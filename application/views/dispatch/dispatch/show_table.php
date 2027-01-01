<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$dmap = (isset($details_map) && is_array($details_map)) ? $details_map : array();
$rmap = (isset($return_map) && is_array($return_map)) ? $return_map : array();

$kpi_total_bills = count($rows);
$kpi_active_bills = 0;
$kpi_cancel_bills = 0;
$kpi_net_kg = 0.0;
$kpi_gross_kg = 0.0;
$kpi_reels = 0;
$kpi_taxable = 0.0;
$kpi_gst_tcs = 0.0;
$kpi_grand = 0.0;
$gap_ewb_cnt = 0;
$gap_lr_veh_cnt = 0;
$gap_spool_cnt = 0;
$gap_any_bills = 0;

foreach ($rows as $r) {
    $did = intval($r['dispatch_id']);
    $is_cancel = (intval($r['is_it_cancel']) === 1 || intval($r['is_it_cancel']) === 2);
    if ($is_cancel) {
        $kpi_cancel_bills++;
        continue;
    }
    $kpi_active_bills++;
    $items = isset($dmap[$did]) ? $dmap[$did] : array();
    $row_missing_spool = empty($items);
    foreach ($items as $it) {
        $kpi_net_kg += floatval($it['qty']);
        $kpi_gross_kg += floatval(isset($it['gross_weight']) ? $it['gross_weight'] : 0);
        $kpi_reels += intval($it['package_no']);
        $has_sp = (trim((string)($it['spool_nos'] ?? '')) !== '' || trim((string)($it['spool_ids'] ?? '')) !== '' || trim((string)($it['spool_batch_no'] ?? '')) !== '');
        if (!$has_sp) $row_missing_spool = true;
    }
    $kpi_taxable += floatval($r['total']);
    $gst_row = floatval(isset($r['cgst_val']) ? $r['cgst_val'] : 0)
             + floatval(isset($r['sgst_val']) ? $r['sgst_val'] : 0)
             + floatval(isset($r['igst_val']) ? $r['igst_val'] : 0)
             + floatval(isset($r['tds_val']) ? $r['tds_val'] : 0);
    $kpi_gst_tcs += $gst_row;
    $g_bill = floatval($r['grandtotal2']) > 0 ? floatval($r['grandtotal2']) : floatval($r['grandtotal'] ?? 0);
    $kpi_grand += floatval($r['grandtotal2']);

    $miss_ewb_k = ($g_bill >= 50000 && (empty($r['isexport']) || $r['isexport'] !== 'Yes') && trim((string)($r['eway_bill_no'] ?? '')) === '');
    $miss_lrv_k = (trim((string)($r['vehicle_no'] ?? '')) === '' || trim((string)($r['lr_no'] ?? '')) === '');
    if ($miss_ewb_k) $gap_ewb_cnt++;
    if ($miss_lrv_k) $gap_lr_veh_cnt++;
    if ($row_missing_spool) $gap_spool_cnt++;
    if ($miss_ewb_k || $miss_lrv_k || $row_missing_spool) $gap_any_bills++;
}
?>
<style>
    .dl-warn-badge {
        display: inline-flex; align-items: center; gap: 3px;
        padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 800;
        line-height: 1.3; white-space: nowrap; margin-top: 3px; margin-right: 3px;
    }
    .dl-warn-red {
        background: rgba(239, 68, 68, 0.15); color: var(--erp-red, #dc2626);
        border: 1px solid rgba(239, 68, 68, 0.48);
    }
    .dl-warn-amber {
        background: rgba(245, 158, 11, 0.16); color: var(--erp-amber, #d97706);
        border: 1px solid rgba(245, 158, 11, 0.50);
    }
    .dl-tbl tbody tr.dl-row-gap td:first-child { border-left: 3px solid #f59e0b !important; }
    .dl-tbl tbody tr.dl-row-gap-crit td:first-child { border-left: 3px solid #ef4444 !important; }
    .dl-gap-banner {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        padding: 9px 14px; margin-bottom: 12px; border-radius: 9px;
        background: rgba(245, 158, 11, 0.11); border: 1px solid rgba(245, 158, 11, 0.42);
        border-left: 4px solid #e37209; font-size: 12px; color: var(--erp-text-strong);
    }
</style>

<!-- Live KPI Summary Strip -->
<div class="dl-kpi-grid">
    <div class="dl-kpi">
        <div class="dl-kpi-lbl">Total Invoices</div>
        <div class="dl-kpi-val"><?php echo ind_num($kpi_active_bills); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Active</span></div>
        <div class="dl-kpi-sub">
            <?php echo $kpi_total_bills; ?> total<?php if ($kpi_cancel_bills > 0) echo ' &bull; <span style="color:var(--erp-red);">' . $kpi_cancel_bills . ' Cancelled/Ret</span>'; ?>
        </div>
    </div>
    <div class="dl-kpi cyan">
        <div class="dl-kpi-lbl">Total Dispatched Weight</div>
        <div class="dl-kpi-val"><?php echo ind_num($kpi_net_kg, 1); ?> <span style="font-size:12px; color:var(--erp-text-muted);">Kg Net</span></div>
        <div class="dl-kpi-sub">
            Gross: <?php echo ind_num($kpi_gross_kg, 1); ?> Kg &bull; <?php echo ind_num($kpi_reels); ?> Reel(s)/Pkg
        </div>
    </div>
    <div class="dl-kpi amber">
        <div class="dl-kpi-lbl">Taxable Value</div>
        <div class="dl-kpi-val">₹<?php echo ind_num($kpi_taxable, 2); ?></div>
        <div class="dl-kpi-sub">Excluding cancelled bills</div>
    </div>
    <div class="dl-kpi purple">
        <div class="dl-kpi-lbl">Total GST + TCS</div>
        <div class="dl-kpi-val">₹<?php echo ind_num($kpi_gst_tcs, 2); ?></div>
        <div class="dl-kpi-sub">CGST + SGST + IGST + TCS</div>
    </div>
    <div class="dl-kpi green">
        <div class="dl-kpi-lbl">Grand Invoice Value</div>
        <div class="dl-kpi-val" style="color:var(--erp-green);">₹<?php echo ind_num($kpi_grand, 2); ?></div>
        <div class="dl-kpi-sub">Net billed receivable</div>
    </div>
</div>

<?php if ($gap_any_bills > 0) { ?>
<div class="dl-gap-banner">
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
        <strong>⚠ Dispatch Data Completeness Alert (<?php echo $gap_any_bills; ?> Active Bill<?php echo $gap_any_bills > 1 ? 's' : ''; ?>):</strong>
        <?php if ($gap_ewb_cnt > 0) { ?><span class="dl-warn-badge dl-warn-red" style="margin-top:0;">⚠ E-Way Bill Pending (&ge;₹50k): <?php echo $gap_ewb_cnt; ?></span><?php } ?>
        <?php if ($gap_lr_veh_cnt > 0) { ?><span class="dl-warn-badge dl-warn-amber" style="margin-top:0;">⚠ LR/Veh Missing: <?php echo $gap_lr_veh_cnt; ?></span><?php } ?>
        <?php if ($gap_spool_cnt > 0) { ?><span class="dl-warn-badge dl-warn-amber" style="margin-top:0;">⚠ No Spool Linked: <?php echo $gap_spool_cnt; ?></span><?php } ?>
    </div>
    <button type="button" class="dl-btn" id="dl_gap_flt_btn" style="padding:4px 11px; font-size:11px; border-color:#f59e0b;" onclick="toggleDlIncompleteOnly(this);">
        ⚠ Show Incomplete Only (<?php echo $gap_any_bills; ?>)
    </button>
</div>
<?php } ?>

<!-- Dispatch Register Table Card -->
<div class="dl-tbl-card">
    <div class="dl-tbl-bar">
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            <strong style="font-size:13px; color:var(--erp-text-strong);">Dispatch Invoices (<?php echo $kpi_total_bills; ?>)</strong>
            <span style="font-size:11px; color:var(--erp-text-muted);">Click <b>Items &#9662;</b> on any invoice to inspect Rope/Strand grades, Net/Gross Wt, Reels &amp; Batch Nos.</span>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
            <input type="text" class="form-control" style="width:190px; height:30px; font-size:11.5px;" placeholder="Quick filter table..." oninput="filterDlRowsQuick(this.value);">
            <button type="button" class="dl-btn" style="padding:4px 10px; font-size:11px;" onclick="toggleAllDlItems(true);">Expand All Items</button>
            <button type="button" class="dl-btn" style="padding:4px 10px; font-size:11px;" onclick="toggleAllDlItems(false);">Collapse All</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="dl-tbl" id="printed_table">
            <thead>
                <tr>
                    <th style="width:36px;">#</th>
                    <th>Invoice &amp; Date</th>
                    <th>Customer &amp; Destination</th>
                    <th>Transport, Vehicle &amp; Logistics</th>
                    <th>Items &amp; Weight</th>
                    <th class="text-right">Taxable (₹)</th>
                    <th class="text-right">GST / TCS (₹)</th>
                    <th class="text-right">Grand Total (₹)</th>
                    <th class="text-center" style="width:155px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)) { ?>
                    <tr>
                        <td colspan="9" class="text-center" style="padding:28px; color:var(--erp-text-muted);">
                            No dispatch invoices found for the selected filter. Try clicking <b>All Bills</b> or <b>+ New Dispatch</b>.
                        </td>
                    </tr>
                <?php } else {
                    $i = 1;
                    foreach ($rows as $r) {
                        $did = intval($r['dispatch_id']);
                        $cancel_st = intval($r['is_it_cancel']);
                        $is_cancel = ($cancel_st === 1 || $cancel_st === 2);
                        $items = isset($dmap[$did]) ? $dmap[$did] : array();

                        $row_net = 0.0; $row_gross = 0.0; $row_reels = 0;
                        $row_no_spool = empty($items);
                        foreach ($items as $it) {
                            $row_net += floatval($it['qty']);
                            $row_gross += floatval(isset($it['gross_weight']) ? $it['gross_weight'] : 0);
                            $row_reels += intval($it['package_no']);
                            $it_has_sp = (trim((string)($it['spool_nos'] ?? '')) !== '' || trim((string)($it['spool_ids'] ?? '')) !== '' || trim((string)($it['spool_batch_no'] ?? '')) !== '');
                            if (!$it_has_sp) $row_no_spool = true;
                        }
                        $cgst_v = floatval(isset($r['cgst_val']) ? $r['cgst_val'] : 0);
                        $sgst_v = floatval(isset($r['sgst_val']) ? $r['sgst_val'] : 0);
                        $igst_v = floatval(isset($r['igst_val']) ? $r['igst_val'] : 0);
                        $tcs_v = floatval(isset($r['tds_val']) ? $r['tds_val'] : 0);
                        $tot_tax = $cgst_v + $sgst_v + $igst_v + $tcs_v;

                        $btype = !empty($r['type_of_bill']) ? $r['type_of_bill'] : 'Tax Invoice';
                        $tr_name = !empty($r['transporter_name']) ? trim((string)$r['transporter_name']) : '';
                        $vno = !empty($r['vehicle_no']) ? trim((string)$r['vehicle_no']) : '';
                        $drv = !empty($r['driver_name']) ? trim((string)$r['driver_name']) : '';
                        $dph = !empty($r['driver_phone']) ? trim((string)$r['driver_phone']) : '';
                        $lr = !empty($r['lr_no']) ? trim((string)$r['lr_no']) : '';
                        $eway = !empty($r['eway_bill_no']) ? trim((string)$r['eway_bill_no']) : '';
                        $tc = !empty($r['tc_no']) ? trim((string)$r['tc_no']) : '';
                        $ftype = !empty($r['freight_type']) ? trim((string)$r['freight_type']) : '';
                        $row_grand_chk = floatval($r['grandtotal2']) > 0 ? floatval($r['grandtotal2']) : floatval($r['grandtotal'] ?? 0);
                        $need_ewb = (!$is_cancel && $row_grand_chk >= 50000 && (empty($r['isexport']) || $r['isexport'] !== 'Yes') && $eway === '');
                        $miss_veh = (!$is_cancel && $vno === '');
                        $miss_lr  = (!$is_cancel && $lr === '');
                        $miss_sp  = (!$is_cancel && $row_no_spool);
                        $has_any_gap = ($need_ewb || $miss_veh || $miss_lr || $miss_sp);
                        $gap_row_cls = $need_ewb ? 'dl-row-gap-crit' : ($has_any_gap ? 'dl-row-gap' : '');
                ?>
                <tr class="dl-main-row <?php echo $is_cancel ? 'dl-row-cancel' : $gap_row_cls; ?>" data-did="<?php echo $did; ?>" data-has-gap="<?php echo $has_any_gap ? '1' : '0'; ?>">
                    <td style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i; ?></td>
                    <td style="white-space:nowrap;">
                        <div style="font-size:13.5px; font-weight:800; color:var(--erp-accent-text);">
                            #<?php echo htmlspecialchars($r['dispatch_no']); ?>
                        </div>
                        <div style="font-size:11px; color:var(--erp-text-muted);">
                            <?php echo $this->Base->change_date_dmy($r['entry_date']); ?>
                        </div>
                        <div class="mt-1" style="display:flex; flex-wrap:wrap; gap:4px;">
                            <span class="dl-badge <?php echo ($btype === 'Tax Invoice') ? 'inv' : 'rej'; ?>">
                                <?php echo ($btype === 'Tax Invoice') ? 'Tax Inv' : 'Rejection'; ?>
                            </span>
                            <?php if ($cancel_st === 1) { ?>
                                <span class="dl-badge cancel">Cancelled</span>
                            <?php } elseif ($cancel_st === 2) { ?>
                                <span class="dl-badge ret">Returned</span>
                            <?php } else { ?>
                                <span class="dl-badge active">Active</span>
                            <?php } ?>
                        </div>
                        <?php if ($tc !== '') { ?>
                            <div style="font-size:10px; color:var(--erp-cyan); margin-top:3px;">TC: <?php echo htmlspecialchars($tc); ?></div>
                        <?php } ?>
                    </td>
                    <td>
                        <div style="font-weight:800; color:var(--erp-text-strong); font-size:12.5px;"><?php echo htmlspecialchars($r['cname']); ?></div>
                        <?php
                            $c_loc = trim(implode(', ', array_filter(array(!empty($r['ccity']) ? $r['ccity'] : '', !empty($r['cstate']) ? $r['cstate'] : (!empty($r['place_of_supply']) ? $r['place_of_supply'] : '')))));
                            $c_person = trim((string)($r['ccon_name1'] ?? ''));
                            $c_mob = trim((string)(!empty($r['ccon_mob1']) ? $r['ccon_mob1'] : (!empty($r['cwa']) ? $r['cwa'] : ($r['cphone'] ?? ''))));
                            $c_mail = trim((string)(!empty($r['ccon_email1']) ? $r['ccon_email1'] : ($r['cemail'] ?? '')));
                            $c_wa_digits = preg_replace('/\D/', '', (string)(!empty($r['cwa']) ? $r['cwa'] : $c_mob));
                            if (strlen($c_wa_digits) === 10) $c_wa_digits = '91' . $c_wa_digits;
                        ?>
                        <?php if ($c_loc !== '') { ?>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($c_loc); ?><?php if (!empty($r['cgst'])) echo ' &bull; <span style="color:var(--erp-cyan);font-weight:600;">GST: ' . htmlspecialchars($r['cgst']) . '</span>'; ?></div>
                        <?php } elseif (!empty($r['cgst'])) { ?>
                            <div style="font-size:10.5px; color:var(--erp-cyan); font-weight:600;">GST: <?php echo htmlspecialchars($r['cgst']); ?></div>
                        <?php } ?>
                        <?php if ($c_person !== '' || $c_mob !== '' || $c_mail !== '') { ?>
                            <div style="font-size:10.5px; color:var(--erp-text-label); margin-top:2px; line-height:1.35;">
                                <?php if ($c_person !== '') echo '<b>' . htmlspecialchars($c_person) . '</b>'; ?>
                                <?php if ($c_person !== '' && $c_mob !== '') echo ' &bull; '; ?>
                                <?php if ($c_mob !== '') echo '<a href="tel:' . htmlspecialchars($c_mob) . '" style="color:var(--erp-text-strong);text-decoration:none;">' . htmlspecialchars($c_mob) . '</a>'; ?>
                                <?php if ($c_mail !== '') echo '<div style="font-size:10px;color:var(--erp-text-muted);">' . htmlspecialchars($c_mail) . '</div>'; ?>
                            </div>
                        <?php } ?>
                    </td>
                    <td>
                        <div style="font-weight:700; color:var(--erp-text-strong);">
                            <?php echo $vno !== '' ? htmlspecialchars($vno) : '<span style="color:var(--erp-text-muted);">-</span>'; ?>
                            <?php if ($ftype !== '') { ?>
                                <span style="font-size:10px; color:var(--erp-text-muted); font-weight:600;">(<?php echo htmlspecialchars($ftype); ?>)</span>
                            <?php } ?>
                        </div>
                        <?php if ($tr_name !== '') { ?>
                            <div style="font-size:11px; color:var(--erp-accent-text); font-weight:600;"><?php echo htmlspecialchars($tr_name); ?></div>
                        <?php } ?>
                        <?php if ($drv !== '' || $dph !== '') { ?>
                            <div style="font-size:10.5px; color:var(--erp-text-muted);">Driver: <?php echo htmlspecialchars(trim($drv . ($dph ? ' • ' . $dph : ''))); ?></div>
                        <?php } ?>
                        <?php if ($lr !== '' || $eway !== '') { ?>
                            <div style="font-size:10.5px; color:var(--erp-cyan);">
                                <?php if ($lr !== '') echo 'LR: ' . htmlspecialchars($lr); ?>
                                <?php if ($lr !== '' && $eway !== '') echo ' &bull; '; ?>
                                <?php if ($eway !== '') echo 'E-Way: ' . htmlspecialchars($eway); ?>
                            </div>
                        <?php } ?>
                        <?php if (!$is_cancel && ($need_ewb || $miss_veh || $miss_lr)) { ?>
                            <div style="margin-top:3px; display:flex; flex-wrap:wrap; gap:3px;">
                                <?php if ($need_ewb) { ?>
                                    <button type="button" class="dl-warn-badge dl-warn-red" style="cursor:pointer; margin:0;" onclick="openDlGstModal(<?php echo $did; ?>, '<?php echo htmlspecialchars($r['dispatch_no'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($vno, ENT_QUOTES); ?>', '');" title="Invoice &ge; ₹50,000 requires 12-digit E-Way Bill No — Click to enter">
                                        ⚠ E-Way Bill Pending
                                    </button>
                                <?php } ?>
                                <?php if ($miss_veh && $miss_lr) { ?>
                                    <span class="dl-warn-badge dl-warn-amber" style="margin:0;" title="Vehicle No and Transport LR / GR No are missing">⚠ LR/Veh Missing</span>
                                <?php } elseif ($miss_veh) { ?>
                                    <span class="dl-warn-badge dl-warn-amber" style="margin:0;" title="Truck / Vehicle No is missing">⚠ Vehicle Missing</span>
                                <?php } elseif ($miss_lr) { ?>
                                    <span class="dl-warn-badge dl-warn-amber" style="margin:0;" title="Transport LR / GR No is missing">⚠ LR No Missing</span>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </td>
                    <?php
                        $row_ret = isset($rmap[$did]) ? $rmap[$did] : null;
                        $ret_qty_v = !empty($row_ret) ? floatval($row_ret['returned_qty']) : 0.0;
                        $ret_amt_v = !empty($row_ret) ? floatval($row_ret['returned_amt']) : 0.0;
                    ?>
                    <td>
                        <button type="button" class="dl-item-toggle" onclick="toggleDlItems(<?php echo $did; ?>, this);">
                            <span><?php echo count($items); ?> Item<?php echo (count($items) !== 1) ? 's' : ''; ?></span>
                            <span class="dl-chev">&#9662;</span>
                        </button>
                        <div style="font-size:11.5px; font-weight:700; color:var(--erp-text-strong); margin-top:4px;">
                            <?php echo ind_num($row_net, 2); ?> Kg Net
                        </div>
                        <div style="font-size:10.5px; color:var(--erp-text-muted);">
                            <?php if ($row_gross > 0) echo 'Gross: ' . ind_num($row_gross, 1) . ' Kg &bull; '; ?>
                            <?php echo $row_reels; ?> Reel/Pkg
                        </div>
                        <?php if ($miss_sp) { ?>
                            <div style="margin-top:3px;">
                                <span class="dl-warn-badge dl-warn-amber" style="margin:0;" title="No QC Spool linked on one or more items — Edit dispatch &amp; click Pick QC Spools">⚠ No Spool Linked</span>
                            </div>
                        <?php } ?>
                        <?php if ($ret_qty_v > 0) { ?>
                            <div style="margin-top:3px;">
                                <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/sales_return_list'; ?>" style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:10px;font-weight:800;background:rgba(220,38,38,0.14);color:#dc2626;border:1px solid rgba(220,38,38,0.35);text-decoration:none;" title="<?php echo htmlspecialchars($row_ret['srn_nos']); ?>">
                                    Returned: <?php echo ind_num($ret_qty_v, 1); ?> Kg
                                </a>
                            </div>
                        <?php } ?>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <div style="font-weight:700; color:var(--erp-text-strong);">₹<?php echo ind_num(floatval($r['total']), 2); ?></div>
                        <?php if (!empty($r['other_discount_per']) && floatval($r['other_discount_per']) > 0) { ?>
                            <div style="font-size:10px; color:var(--erp-amber);">Disc: <?php echo htmlspecialchars($r['other_discount_per']); ?>%</div>
                        <?php } ?>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <div style="font-weight:700; color:var(--erp-cyan);">₹<?php echo ind_num($tot_tax, 2); ?></div>
                        <div style="font-size:10px; color:var(--erp-text-muted);">
                            <?php if ($igst_v > 0) { ?>
                                IGST: ₹<?php echo ind_num($igst_v, 2); ?>
                            <?php } elseif ($cgst_v > 0 || $sgst_v > 0) { ?>
                                C+S: ₹<?php echo ind_num($cgst_v + $sgst_v, 2); ?>
                            <?php } else { ?>
                                <?php echo (!empty($r['isexport']) && $r['isexport'] === 'Yes') ? 'Export 0%' : '0.00'; ?>
                            <?php } ?>
                            <?php if ($tcs_v > 0) echo '<br>TCS: ₹' . ind_num($tcs_v, 2); ?>
                        </div>
                    </td>
                    <td class="text-right" style="white-space:nowrap;">
                        <div style="font-size:13.5px; font-weight:800; color:<?php echo $is_cancel ? 'var(--erp-red)' : 'var(--erp-green)'; ?>; <?php echo $is_cancel ? 'text-decoration:line-through;' : ''; ?>">
                            ₹<?php echo ind_num(floatval($r['grandtotal2']), 2); ?>
                        </div>
                        <?php if ($ret_amt_v > 0) { ?>
                            <div style="font-size:10.5px; font-weight:800; color:#dc2626;">Ret: -₹<?php echo ind_num($ret_amt_v, 0); ?></div>
                        <?php } ?>
                    </td>
                    <td class="text-center" style="white-space:nowrap;">
                        <?php
                            $ml_map = isset($mail_log_map) && is_array($mail_log_map) ? $mail_log_map : array();
                            $ml_info = isset($ml_map[$did]) ? $ml_map[$did] : null;
                            if (!empty($ml_info['last_sent_at'])) {
                                $ml_fmt = date('d-m-y h:i A', strtotime($ml_info['last_sent_at']));
                                echo '<div style="margin-bottom:3px;"><span style="display:inline-block;padding:1px 6px;border-radius:4px;font-size:9.5px;font-weight:700;background:rgba(14,165,233,0.14);color:#0284c7;border:1px solid rgba(14,165,233,0.35);">📧 ' . htmlspecialchars($ml_fmt) . '</span></div>';
                            }
                            $wa_lines = array(
                                "Namaste " . ($c_person !== '' ? $c_person . " ji" : "Sir") . ",",
                                "Material dispatched from MetalCore Industries:",
                                "Invoice No: #" . ($r['dispatch_no'] ?? $did),
                                "Date: " . $this->Base->change_date_dmy($r['entry_date']),
                                "Qty: " . ind_num($row_net, 2) . " Kg (" . $row_reels . " Reel/Pkg)",
                                "Amount: Rs. " . ind_num(floatval($r['grandtotal2']), 2),
                            );
                            if ($vno !== '') $wa_lines[] = "Vehicle: " . $vno;
                            if ($lr !== '')  $wa_lines[] = "LR No: " . $lr;
                            if ($eway !== '') $wa_lines[] = "E-Way Bill: " . $eway;
                            $wa_lines[] = "Invoice PDF / Packing List / TC sent via Email.";
                            $wa_href = "https://wa.me/" . $c_wa_digits . "?text=" . rawurlencode(implode("\n", $wa_lines));
                        ?>
                        <div style="display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:3px; min-width:215px;">
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch/' . $did; ?>" class="dl-act-btn edit" style="padding:2px 6px;font-size:10.5px;justify-content:center;" title="Edit Dispatch">
                                ✎ Edit
                            </a>
                            <a target="_blank" href="<?php echo base_url() . 'index.php/Welcome/print_dispatch/' . $did . '?page_no=1&item=18'; ?>" class="dl-act-btn print" style="padding:2px 6px;font-size:10.5px;justify-content:center;" title="Print Invoice, Packing List, Spools &amp; TC">
                                🖨 Print
                            </a>
                            <a target="_blank" href="<?php echo base_url() . 'index.php/Dispatch/print_dc/' . $did; ?>" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(100,116,139,0.5);color:var(--erp-text-strong) !important;" title="Print Delivery Challan (Without Rate)">
                                📄 DC
                            </a>
                            <?php if ($cancel_st === 0) { ?>
                            <button type="button" onclick="openDispatchEmailModal(<?php echo $did; ?>);" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;background:rgba(14,165,233,0.14);border-color:rgba(14,165,233,0.5);color:#0284c7 !important;" title="Email Invoice, Schedule vs Supply, Packing List, Spools &amp; TC PDFs">
                                ✉ Mail
                            </button>
                            <a href="<?php echo $wa_href; ?>" target="_blank" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(34,197,94,0.5);color:#16a34a !important;" title="Send Clean Dispatch Summary on WhatsApp (no URL)">
                                💬 WA
                            </a>
                            <button type="button" onclick="openMediaProofModal('dispatch', <?php echo $did; ?>, 'Invoice #<?php echo htmlspecialchars($r['dispatch_no'] ?? $did, ENT_QUOTES); ?>')" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(168,85,247,0.5);color:#9333ea !important;" title="Upload Loading / Vehicle / Weigh-Slip Photo Proof">
                                📷 Photo
                            </button>
                            <a href="<?php echo base_url() . 'index.php/Commercial/download_ewb_json/' . $did; ?>" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(16,185,129,0.5);color:#10b981 !important;" title="Download NIC E-Way Bill JSON for Portal Upload">
                                ⬇ EWB
                            </a>
                            <button type="button" onclick="openDlGstModal(<?php echo $did; ?>, '<?php echo htmlspecialchars($r['dispatch_no'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($r['vehicle_no'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($r['eway_bill_no'] ?? '', ENT_QUOTES); ?>');" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(56,189,248,0.5);color:#0ea5e9 !important;" title="Save E-Way Bill No / E-Invoice IRN &amp; Ack No">
                                🇮🇳 GST
                            </button>
                            <a href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/sales_return_add/0/' . $did; ?>" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(227,114,9,0.45);color:#e37209 !important;" title="Record Customer Sales Return">
                                ↩ Ret
                            </a>
                            <?php
                                $dl_trace_q = $tc !== '' ? $tc : ('L' . str_pad((string)($r['dispatch_no'] ?? $did), 4, '0', STR_PAD_LEFT));
                                if (!empty($items[0]['spool_nos'])) {
                                    $dl_trace_q = trim(explode(',', (string)$items[0]['spool_nos'])[0]);
                                }
                            ?>
                            <a target="_blank" href="<?php echo base_url('index.php/Welcome/home?Traceability/index?q=' . rawurlencode($dl_trace_q)); ?>" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(99,102,241,0.5);color:#6366f1 !important;" title="Trace FG Spool → Production → RM Lot &amp; AI Quality Optimizer">
                                🔗 Trace FG&rarr;RM
                            </a>
                            <a href="javascript:void(0)" onclick="showPage('Sales/costing')" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(16,185,129,0.5);color:#059669 !important;" title="Check Order Margin & Product Costing">
                                💰 Profit
                            </a>
                            <a href="javascript:void(0)" onclick="showPage('Commercial/ageing')" class="dl-act-btn" style="padding:2px 6px;font-size:10.5px;justify-content:center;border-color:rgba(245,158,11,0.5);color:#d97706 !important;" title="Open Customer AR Ageing & 1-Click WhatsApp Payment Reminder">
                                💳 Ageing
                            </a>
                            <button type="button" onclick="fun_cancel_dispatch_bill(<?php echo $did; ?>);" class="dl-act-btn cancel" style="grid-column:1 / -1;padding:2px 6px;font-size:10.5px;justify-content:center;" title="Cancel Bill &amp; Revert Stock">
                                &times; Cancel Bill
                            </button>
                            <?php } ?>
                        </div>
                    </td>
                </tr>

                <!-- Expandable Full-Width Wire Rope Item Breakdown Drawer -->
                <tr class="dl-sub-row" id="dl_sub_<?php echo $did; ?>">
                    <td colspan="9" style="padding:0;">
                        <div class="dl-sub-box">
                            <?php if (empty($items)) { ?>
                                <div style="font-size:11.5px; color:var(--erp-text-muted);">No line items recorded on this invoice.</div>
                            <?php } else { ?>
                                <table class="dl-sub-tbl">
                                    <thead>
                                        <tr>
                                            <th style="width:30px;">#</th>
                                            <th>PO No.</th>
                                            <th>Rope / Strand Product &amp; Grade</th>
                                            <th class="text-right">Net Wt</th>
                                            <th class="text-right">Gross Wt</th>
                                            <th>Reels &amp; Packing</th>
                                            <th>Reel / Batch / Lot No.</th>
                                            <th>HSN</th>
                                            <th class="text-right">Rate (₹)</th>
                                            <th class="text-right">Amount (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $j = 1; foreach ($items as $o) {
                                            $sch_r = ($o['sch_rate'] !== '' && floatval($o['sch_rate']) > 0) ? floatval($o['sch_rate']) : 0;
                                            $cur_r = floatval($o['rate']);
                                            $rdiff = ($sch_r > 0) ? round($cur_r - $sch_r, 2) : 0;
                                        ?>
                                        <tr>
                                            <td><?php echo $j; ?></td>
                                            <td><span style="font-weight:700; color:var(--erp-accent-text);"><?php echo !empty($o['customer_po']) ? htmlspecialchars($o['customer_po']) : '-'; ?></span></td>
                                            <td>
                                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($o['product_name']); ?></strong>
                                                <?php if (!empty($o['grade_name'])) { ?>
                                                    <span style="color:var(--erp-cyan); font-weight:700; margin-left:4px;">(<?php echo htmlspecialchars($o['grade_name']); ?>)</span>
                                                <?php } ?>
                                            </td>
                                            <td class="text-right" style="font-weight:700;"><?php echo ind_num(floatval($o['qty']), 2); ?> <?php echo htmlspecialchars($o['unit_name'] ?: 'Kgs'); ?></td>
                                            <td class="text-right"><?php echo floatval($o['gross_weight']) > 0 ? (ind_num(floatval($o['gross_weight']), 2) . ' Kg') : '-'; ?></td>
                                            <td><?php echo intval($o['package_no']); ?> &bull; <?php echo htmlspecialchars(!empty($o['packing_type']) ? $o['packing_type'] : 'Wooden Reel'); ?></td>
                                            <td>
                                                <?php
                                                $sp_raw_str = !empty($o['spool_nos']) ? $o['spool_nos'] : (!empty($o['spool_batch_no']) ? $o['spool_batch_no'] : '');
                                                if ($sp_raw_str !== '') {
                                                    $sp_tokens = array_filter(array_map('trim', explode(',', $sp_raw_str)));
                                                    foreach ($sp_tokens as $spt) {
                                                        $sp_url = base_url('index.php/Welcome/home?Traceability/index?q=' . rawurlencode($spt));
                                                        echo '<a target="_blank" href="' . htmlspecialchars($sp_url) . '" style="display:inline-block;margin:1px 3px 1px 0;padding:1px 6px;border-radius:4px;font-size:10.5px;font-weight:700;background:rgba(99,102,241,0.13);color:#6366f1;border:1px solid rgba(99,102,241,0.38);text-decoration:none;" title="Trace ' . htmlspecialchars($spt) . ' from FG back to RM Lot &amp; Optimizer">🔗 ' . htmlspecialchars($spt) . '</a>';
                                                    }
                                                } else {
                                                    echo !$is_cancel ? '<span class="dl-warn-badge dl-warn-amber" style="margin:0;">⚠ No Spool Linked</span>' : '<span style="color:var(--erp-text-muted);">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($o['hsn'] ?: '7312'); ?></td>
                                            <td class="text-right">
                                                ₹<?php echo ind_num($cur_r, 2); ?>
                                                <?php if ($rdiff != 0) { ?>
                                                    <div style="font-size:10px; color:var(--erp-red);">Ord: ₹<?php echo ind_num($sch_r, 2); ?> (<?php echo ($rdiff > 0 ? '+' : '') . $rdiff; ?>)</div>
                                                <?php } ?>
                                            </td>
                                            <td class="text-right" style="font-weight:700; color:var(--erp-green);">₹<?php echo ind_num(floatval($o['total_amt']), 2); ?></td>
                                        </tr>
                                        <?php $j++; } ?>
                                    </tbody>
                                </table>
                            <?php } ?>
                            <?php if (!empty($r['remarks'])) { ?>
                                <div style="font-size:11px; color:var(--erp-text-muted); margin-top:6px;">
                                    <b>Remarks:</b> <?php echo htmlspecialchars($r['remarks']); ?>
                                </div>
                            <?php } ?>
                        </div>
                    </td>
                </tr>
                <?php $i++; } } ?>
            </tbody>
            <?php if (!empty($rows)) { ?>
            <tfoot>
                <tr>
                    <td colspan="4">ACTIVE BILLS TOTAL (Cancelled &amp; Returned bills excluded)</td>
                    <td>
                        <?php echo ind_num($kpi_net_kg, 2); ?> Kg Net
                        <?php if ($kpi_gross_kg > 0) echo ' / ' . ind_num($kpi_gross_kg, 1) . ' Kg Gross'; ?>
                        &bull; <?php echo $kpi_reels; ?> Reels
                    </td>
                    <td class="text-right">₹<?php echo ind_num($kpi_taxable, 2); ?></td>
                    <td class="text-right" style="color:var(--erp-cyan);">₹<?php echo ind_num($kpi_gst_tcs, 2); ?></td>
                    <td class="text-right" style="color:var(--erp-green);">₹<?php echo ind_num($kpi_grand, 2); ?></td>
                    <td></td>
                </tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>
</div>

<!-- Quick GST / E-Way Bill / IRN Modal inside Dispatch List -->
<div id="dl_gst_modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.62); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:var(--erp-surface-card); color:var(--erp-text); border:1px solid var(--erp-border); border-radius:12px; width:92%; max-width:500px; padding:18px; box-shadow:0 20px 50px rgba(0,0,0,0.45);">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--erp-border); padding-bottom:8px; margin-bottom:12px;">
            <h5 style="margin:0; font-weight:800; color:var(--erp-text-strong);">🇮🇳 GST / E-Way Bill &amp; IRN — Bill <span id="dl_gst_bno"></span></h5>
            <button type="button" onclick="$('#dl_gst_modal').hide();" style="background:none; border:none; font-size:20px; color:var(--erp-text-muted); cursor:pointer;">&times;</button>
        </div>
        <input type="hidden" id="dl_gst_did" value="0">
        <div class="form-row">
            <div class="col-md-6 mb-2"><label style="font-size:12px; font-weight:700;">Vehicle No</label><input type="text" id="dl_gst_veh" class="form-control"></div>
            <div class="col-md-6 mb-2"><label style="font-size:12px; font-weight:700;">Approx Distance (KM)</label><input type="number" id="dl_gst_dist" class="form-control" value="50"></div>
            <div class="col-md-12 mb-2"><label style="font-size:12px; font-weight:700;">E-Way Bill No (12-Digit)</label><input type="text" id="dl_gst_ewb" class="form-control" placeholder="Enter generated EWB No"></div>
            <div class="col-md-12 mb-2"><label style="font-size:12px; font-weight:700;">E-Invoice IRN (Optional)</label><input type="text" id="dl_gst_irn" class="form-control" placeholder="64-char IRN hash"></div>
            <div class="col-md-12 mb-2"><label style="font-size:12px; font-weight:700;">Ack No (Optional)</label><input type="text" id="dl_gst_ack" class="form-control"></div>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-top:12px; flex-wrap:wrap;">
            <a id="dl_gst_json_btn" href="#" class="btn btn-sm btn-success">⬇ Download EWB JSON</a>
            <div style="display:flex; gap:6px;">
                <button type="button" class="btn btn-sm btn-outline-info" onclick="$('#dl_gst_modal').hide(); showPage('Commercial/gst_hub');">Open Full GST Hub</button>
                <button type="button" class="btn btn-sm btn-primary" onclick="saveDlGstModal();">💾 Save</button>
            </div>
        </div>
    </div>
</div>
<script>
var dlIncompleteOnlyActive = false;
function toggleDlIncompleteOnly(btn) {
    dlIncompleteOnlyActive = !dlIncompleteOnlyActive;
    if (dlIncompleteOnlyActive) {
        $(btn).css({ background: '#e37209', color: '#fff', borderColor: '#e37209' }).text('✓ Showing Incomplete Only (Show All)');
        $('tr.dl-main-row').each(function() {
            var did = $(this).data('did');
            if (String($(this).attr('data-has-gap')) === '1') {
                $(this).show();
            } else {
                $(this).hide();
                $('#dl_sub_' + did).removeClass('open').hide();
            }
        });
    } else {
        $(btn).css({ background: '', color: '', borderColor: '#f59e0b' }).text('⚠ Show Incomplete Only');
        $('tr.dl-main-row').show();
    }
}
function openDlGstModal(did, bno, veh, ewb) {
    $('#dl_gst_did').val(did);
    $('#dl_gst_bno').text('#' + bno);
    $('#dl_gst_veh').val(veh || '');
    $('#dl_gst_ewb').val(ewb || '');
    $('#dl_gst_irn').val('');
    $('#dl_gst_ack').val('');
    $('#dl_gst_json_btn').attr('href', '<?php echo base_url("index.php/Commercial/download_ewb_json/"); ?>' + did);
    $('#dl_gst_modal').css('display', 'flex');
}
function saveDlGstModal() {
    var did = $('#dl_gst_did').val();
    $.post('<?php echo base_url("index.php/Commercial/gst_dispatch_save"); ?>', {
        dispatch_id: did,
        vehicle_no: $('#dl_gst_veh').val(),
        distance_km: $('#dl_gst_dist').val(),
        ewb_no: $('#dl_gst_ewb').val(),
        irn_no: $('#dl_gst_irn').val(),
        ack_no: $('#dl_gst_ack').val()
    }, function(r) {
        if (r && r.status === 'success') {
            $('#dl_gst_modal').hide();
            if (typeof fun_message === 'function') fun_message('success', 'GST Saved', 'E-Way Bill / IRN saved for Dispatch #' + did, 'toast-bottom-right');
        } else {
            alert('Unable to save GST details');
        }
    }, 'json');
}
</script>
