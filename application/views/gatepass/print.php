<?php
$comp = isset($company) && is_array($company) ? $company : array();
$gp   = isset($gp) && is_array($gp) ? $gp : array();
$items   = isset($items) && is_array($items) ? $items : array();
$returns = isset($returns) && is_array($returns) ? $returns : array();

$is_rgp   = (isset($gp['pass_type']) && $gp['pass_type'] === 'RGP');
$com_name = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';
$com_addr = !empty($comp['full_address']) ? $comp['full_address'] : '';
$com_gst  = !empty($comp['gstno']) ? $comp['gstno'] : '';
$com_mob  = !empty($comp['mob1']) ? $comp['mob1'] : '';
$com_mail = !empty($comp['email']) ? $comp['email'] : '';
$logo_rel = !empty($comp['logo']) ? trim((string)$comp['logo']) : '';
$logo_url = ($logo_rel !== '' && file_exists(FCPATH . $logo_rel)) ? (base_url() . $logo_rel) : '';

$fmt_dt = function($d) { return (!empty($d) && $d !== '0000-00-00') ? date('d-m-Y', strtotime($d)) : '-'; };
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($gp['pass_type'] . ' — ' . $gp['pass_no']); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #e5e7eb; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.4; }
    .no-print {
        background: #1f2937; color: #fff; padding: 10px 18px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
        position: sticky; top: 0; z-index: 100;
    }
    .no-print button, .no-print select {
        padding: 6px 13px; border-radius: 6px; border: 1px solid #4b5563;
        background: #374151; color: #fff; font-weight: 700; font-size: 12px; cursor: pointer;
    }
    .no-print button.primary { background: #e37209; border-color: #e37209; }
    .page { width: 210mm; min-height: 297mm; margin: 14px auto; padding: 11mm; background: #fff; box-shadow: 0 4px 18px rgba(0,0,0,0.12); }
    .hdr { width: 100%; border-collapse: collapse; border-bottom: 2px solid #111827; margin-bottom: 9px; }
    .hdr td { vertical-align: middle; padding-bottom: 7px; }
    .doc-box {
        display: inline-block; border: 2px solid #111827; padding: 5px 12px;
        font-size: 12px; font-weight: 900; text-transform: uppercase; letter-spacing: 0.4px;
        background: #ffffff; color: #111827;
    }
    .grid2 { width: 100%; border-collapse: collapse; margin-bottom: 9px; }
    .grid2 > tbody > tr > td { width: 50%; vertical-align: top; border: 1px solid #111827; padding: 6px 8px; }
    .sec-hd { font-size: 9.5px; font-weight: 800; text-transform: uppercase; border-bottom: 1px solid #9ca3af; padding-bottom: 2px; margin-bottom: 4px; }
    .kv { width: 100%; border-collapse: collapse; }
    .kv td { border: none; padding: 1.5px 2px; font-size: 10px; vertical-align: top; }
    .kv td.k { width: 42%; font-weight: 700; color: #374151; }
    /* Ink-saving White Headers & Totals */
    .tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 10px; }
    .tbl th, .tbl td { border: 1px solid #111827; padding: 4.5px 5px; vertical-align: top; }
    .tbl th { background: #ffffff; color: #111827; font-weight: 800; text-transform: uppercase; font-size: 9px; border-bottom: 1.8px solid #111827; text-align: left; }
    .tbl tfoot td { font-weight: 800; border-top: 1.8px solid #111827; background: #ffffff; }
    .r { text-align: right !important; }
    .c { text-align: center !important; }
    .note-box { border: 1px solid #111827; padding: 6px 8px; margin-bottom: 10px; font-size: 10px; }
    .sig { width: 100%; border-collapse: collapse; margin-top: 20px; }
    .sig td { width: 25%; text-align: center; padding: 28px 6px 5px; border: 1px solid #9ca3af; font-size: 9.5px; font-weight: 700; }
    @media print {
        body { background: #fff; }
        .no-print { display: none !important; }
        .page { width: auto; min-height: auto; margin: 0; padding: 6mm; box-shadow: none; }
        @page { size: A4 portrait; margin: 6mm; }
    }
</style>
</head>
<body>
<div class="no-print">
    <div><strong><?php echo $is_rgp ? 'Returnable Gate Pass (RGP)' : 'Non-Returnable Gate Pass (NRGP)'; ?></strong> &bull; <?php echo htmlspecialchars($gp['pass_no']); ?></div>
    <div style="display:flex;gap:8px;align-items:center;">
        <select onchange="document.getElementById('copyLbl').textContent=this.value;">
            <option value="ORIGINAL FOR PARTY / VENDOR">Original for Party / Vendor</option>
            <option value="DUPLICATE FOR SECURITY GATE">Duplicate for Security Gate</option>
            <option value="TRIPLICATE FOR STORE / OFFICE">Triplicate for Store / Office</option>
        </select>
        <button type="button" class="primary" onclick="window.print()">Print Gate Pass</button>
        <button type="button" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:62%;">
                <div style="display:flex;align-items:center;gap:10px;">
                    <?php if ($logo_url): ?>
                        <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo" style="max-height:46px;max-width:95px;object-fit:contain;">
                    <?php endif; ?>
                    <div>
                        <div style="font-size:15.5px;font-weight:900;text-transform:uppercase;"><?php echo htmlspecialchars($com_name); ?></div>
                        <?php if ($com_addr): ?><div style="font-size:9.5px;color:#374151;"><?php echo htmlspecialchars($com_addr); ?></div><?php endif; ?>
                        <div style="font-size:9.5px;color:#374151;">
                            <?php if ($com_gst): ?><strong>GSTIN:</strong> <?php echo htmlspecialchars($com_gst); ?><?php endif; ?>
                            <?php if ($com_mob): ?> &bull; <strong>Ph:</strong> <?php echo htmlspecialchars($com_mob); ?><?php endif; ?>
                            <?php if ($com_mail): ?> &bull; <?php echo htmlspecialchars($com_mail); ?><?php endif; ?>
                        </div>
                    </div>
                </div>
            </td>
            <td style="width:38%;text-align:right;">
                <div class="doc-box"><?php echo $is_rgp ? 'RETURNABLE GATE PASS (RGP)' : 'NON-RETURNABLE GATE PASS (NRGP)'; ?></div>
                <div id="copyLbl" style="font-size:9px;font-weight:700;margin-top:4px;letter-spacing:0.4px;">ORIGINAL FOR PARTY / VENDOR</div>
                <div style="font-size:9px;margin-top:2px;color:#374151;"><?php echo $is_rgp ? 'NOT FOR SALE &mdash; MATERIAL MUST BE RETURNED' : 'NOT FOR SALE &mdash; NON-RETURNABLE MOVEMENT'; ?></div>
            </td>
        </tr>
    </table>

    <table class="grid2">
        <tr>
            <td>
                <div class="sec-hd">Consignee / Party Details (<?php echo htmlspecialchars($gp['party_type']); ?>)</div>
                <div style="font-size:12px;font-weight:900;margin-bottom:2px;"><?php echo htmlspecialchars($gp['party_name']); ?></div>
                <?php if (!empty($gp['party_address'])): ?><div style="font-size:10px;margin-bottom:3px;"><?php echo htmlspecialchars($gp['party_address']); ?></div><?php endif; ?>
                <table class="kv">
                    <?php if (!empty($gp['party_gst'])): ?><tr><td class="k">GSTIN:</td><td><?php echo htmlspecialchars($gp['party_gst']); ?></td></tr><?php endif; ?>
                    <?php if (!empty($gp['party_contact'])): ?><tr><td class="k">Contact Person:</td><td><?php echo htmlspecialchars($gp['party_contact']); ?></td></tr><?php endif; ?>
                    <?php if (!empty($gp['party_mobile'])): ?><tr><td class="k">Mobile:</td><td><?php echo htmlspecialchars($gp['party_mobile']); ?></td></tr><?php endif; ?>
                    <tr><td class="k">Purpose / Reason:</td><td><strong><?php echo htmlspecialchars($gp['purpose_category']); ?></strong></td></tr>
                </table>
            </td>
            <td>
                <div class="sec-hd">Gate Pass &amp; Movement Details</div>
                <table class="kv">
                    <tr><td class="k">Gate Pass No.:</td><td><strong><?php echo htmlspecialchars($gp['pass_no']); ?></strong></td></tr>
                    <tr><td class="k">Out Date &amp; Time:</td><td><?php echo $fmt_dt($gp['pass_date']); ?><?php echo !empty($gp['out_time']) ? (' &bull; ' . htmlspecialchars($gp['out_time'])) : ''; ?></td></tr>
                    <?php if ($is_rgp): ?>
                        <tr><td class="k">Expected Return Date:</td><td><strong><?php echo $fmt_dt($gp['expected_return_date']); ?></strong></td></tr>
                    <?php endif; ?>
                    <tr><td class="k">Department / Req. By:</td><td><?php echo htmlspecialchars($gp['department'] . ($gp['requested_by'] ? (' / ' . trim(preg_replace('/\s*\([^)]*\)\s*$/', '', (string)$gp['requested_by']))) : '')); ?></td></tr>
                    <?php if (!empty($gp['machine_name'])): ?>
                        <tr><td class="k">Machine Ref:</td><td><strong><?php echo htmlspecialchars($gp['machine_name']); ?></strong></td></tr>
                    <?php endif; ?>
                    <?php if (!empty($gp['breakdown_ref'])): ?>
                        <tr><td class="k">Breakdown Ref:</td><td><?php echo htmlspecialchars($gp['breakdown_ref']); ?></td></tr>
                    <?php endif; ?>
                    <tr><td class="k">Transport / Vehicle:</td><td><?php echo htmlspecialchars($gp['transport_mode'] . ($gp['vehicle_no'] ? (' • ' . $gp['vehicle_no']) : '')); ?></td></tr>
                    <?php if (!empty($gp['driver_name']) || !empty($gp['driver_mobile'])): ?>
                        <tr><td class="k">Driver / Carrier:</td><td><?php echo htmlspecialchars(trim($gp['driver_name'] . ' ' . $gp['driver_mobile'])); ?></td></tr>
                    <?php endif; ?>
                    <?php if (!empty($gp['eway_bill_no'])): ?>
                        <tr><td class="k">E-Way Bill / Ref:</td><td><?php echo htmlspecialchars($gp['eway_bill_no']); ?></td></tr>
                    <?php endif; ?>
                </table>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th class="c" style="width:26px;">#</th>
                <th>Item / Part Description &amp; Serial No.</th>
                <th class="r" style="width:55px;">Qty</th>
                <th class="c" style="width:42px;">Unit</th>
                <th class="r" style="width:55px;">Wt (Kg)</th>
                <th class="r" style="width:72px;">Est. Val (₹)</th>
                <?php if ($is_rgp): ?>
                    <th>Fault / Condition</th>
                    <th>Work Required &amp; Part Change</th>
                <?php else: ?>
                    <th>Source &amp; Remarks</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php $i = 1; $sq = 0; $sw = 0; $sv = 0; foreach ($items as $it):
                $sq += floatval($it['qty']); $sw += floatval($it['weight_kg']); $sv += floatval($it['approx_value']);
            ?>
            <tr>
                <td class="c"><?php echo $i++; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($it['item_name']); ?></strong>
                    <?php if (!empty($it['part_serial_no'])): ?><br><span style="font-size:9px;color:#374151;">Sr/Tag: <?php echo htmlspecialchars($it['part_serial_no']); ?></span><?php endif; ?>
                    <?php if (!empty($it['hsn_code'])): ?><span style="font-size:9px;color:#374151;"> &bull; HSN: <?php echo htmlspecialchars($it['hsn_code']); ?></span><?php endif; ?>
                </td>
                <td class="r"><strong><?php echo number_format(floatval($it['qty']), 2); ?></strong></td>
                <td class="c"><?php echo htmlspecialchars($it['unit']); ?></td>
                <td class="r"><?php echo floatval($it['weight_kg']) > 0 ? number_format(floatval($it['weight_kg']), 2) : '-'; ?></td>
                <td class="r"><?php echo floatval($it['approx_value']) > 0 ? number_format(floatval($it['approx_value']), 2) : '-'; ?></td>
                <?php if ($is_rgp): ?>
                    <td><?php echo htmlspecialchars($it['fault_description'] ?: '-'); ?></td>
                    <td>
                        <?php echo htmlspecialchars($it['work_to_be_done'] ?: '-'); ?>
                        <?php if (!empty($it['expected_part_change'])): ?><br><strong>Part:</strong> <?php echo htmlspecialchars($it['expected_part_change']); ?><?php endif; ?>
                    </td>
                <?php else: ?>
                    <td><?php echo htmlspecialchars($it['item_source'] . ($it['remarks'] ? (' — ' . $it['remarks']) : '')); ?></td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="2" class="r">TOTAL</td>
                <td class="r"><?php echo number_format($sq, 2); ?></td>
                <td></td>
                <td class="r"><?php echo $sw > 0 ? number_format($sw, 2) : '-'; ?></td>
                <td class="r">₹<?php echo number_format($sv, 2); ?></td>
                <td colspan="<?php echo $is_rgp ? 2 : 1; ?>"></td>
            </tr>
        </tfoot>
    </table>

    <?php if (!empty($gp['remarks'])): ?>
        <div class="note-box"><strong>Remarks / Instructions:</strong> <?php echo htmlspecialchars($gp['remarks']); ?></div>
    <?php endif; ?>

    <?php if ($is_rgp && !empty($returns)): ?>
        <div style="font-size:10.5px;font-weight:900;text-transform:uppercase;margin:8px 0 4px;border-bottom:1.5px solid #111827;padding-bottom:2px;">
            Material Return Receipt &amp; Repair Summary (Status: <?php echo htmlspecialchars($gp['return_status']); ?>)
        </div>
        <table class="tbl">
            <thead>
                <tr>
                    <th>Return Date / IGP</th>
                    <th>Item</th>
                    <th class="r">Ret. Qty</th>
                    <th>Condition &amp; Work Done</th>
                    <th>Parts Changed</th>
                    <th>Invoice / Warranty Ref</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($returns as $rt): ?>
                <tr>
                    <td><?php echo $fmt_dt($rt['return_date']); ?><?php echo !empty($rt['inward_gate_no']) ? ('<br>IGP: ' . htmlspecialchars($rt['inward_gate_no'])) : ''; ?></td>
                    <td><?php echo htmlspecialchars($rt['item_name']); ?></td>
                    <td class="r"><strong><?php echo number_format(floatval($rt['returned_qty']), 2); ?> <?php echo htmlspecialchars($rt['unit']); ?></strong></td>
                    <td><strong><?php echo htmlspecialchars($rt['return_condition']); ?></strong><?php echo !empty($rt['actual_work_done']) ? ('<br>' . htmlspecialchars($rt['actual_work_done'])) : ''; ?></td>
                    <td><?php echo htmlspecialchars($rt['parts_changed'] ?: '-'); ?></td>
                    <td>
                        <?php if ($rt['billing_type'] === 'With Repair Invoice'): ?>
                            <strong>Inv: <?php echo htmlspecialchars($rt['invoice_no']); ?></strong><br>
                            Date: <?php echo $fmt_dt($rt['invoice_date']); ?>
                            <?php if (floatval($rt['invoice_amount']) > 0): ?> &bull; ₹<?php echo number_format(floatval($rt['invoice_amount']), 2); ?><?php endif; ?>
                        <?php else: ?>
                            Direct / No Invoice<br>(<?php echo htmlspecialchars($rt['no_invoice_reason'] ?: 'Warranty / Free'); ?>)
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif ($is_rgp): ?>
        <div class="note-box">
            <strong>Security Gate Return Endorsement (To be filled when material returns):</strong><br>
            Inward Date: _______________ &nbsp; IGP No.: _______________ &nbsp; Vehicle No.: _______________ &nbsp; Verified By: ___________________
        </div>
    <?php endif; ?>

    <table class="sig">
        <tr>
            <td>Prepared By / Store<br><span style="font-weight:400;font-size:8.5px;"><?php echo htmlspecialchars(trim(preg_replace('/\s*\([^)]*\)\s*$/', '', (string)$gp['requested_by']))); ?></span></td>
            <td>Authorized By (HOD)<br><span style="font-weight:400;font-size:8.5px;"><?php echo htmlspecialchars(trim(preg_replace('/\s*\([^)]*\)\s*$/', '', (string)$gp['authorized_by']))); ?></span></td>
            <td>Security Gate Out<br><span style="font-weight:400;font-size:8.5px;"><?php echo htmlspecialchars($gp['security_officer']); ?></span></td>
            <td>Receiver / Carrier Sign<br><span style="font-weight:400;font-size:8.5px;"><?php echo htmlspecialchars($gp['driver_name']); ?></span></td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
