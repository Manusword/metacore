<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-FRM-08';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sup_list = (isset($suppliers) && is_array($suppliers)) ? $suppliers : array();
$sel_sup  = (isset($sup) && is_array($sup)) ? $sup : array();
$rec      = (isset($record) && is_array($record)) ? $record : array();
$inv      = (isset($latest_inv) && is_array($latest_inv)) ? $latest_inv : array();
$hist     = (isset($history) && is_array($history)) ? $history : array();
$rec_id   = intval($rec['id'] ?? 0);
$sel_sid  = intval($rec['supplier_id'] ?? ($sel_sup['id'] ?? 0));
$sel_sname = trim((string)($rec['supplier_name'] ?? ($sel_sup['name'] ?? '')));
$insp_dt  = trim((string)($rec['inspection_date'] ?? ($inspection_date ?? date('Y-m-d'))));
$show_all = intval($this->input->get('all_history')) === 1;

$checks_saved = array();
if (!empty($rec['checks_json'])) {
    $dec = json_decode($rec['checks_json'], true);
    if (is_array($dec)) $checks_saved = $dec;
}

$sup_invs = (isset($supplier_invoices) && is_array($supplier_invoices)) ? $supplier_invoices : array();
$sel_did  = intval($selected_det_id ?? 0);
$auto_cks = (!empty($inv['auto_checks']) && is_array($inv['auto_checks'])) ? $inv['auto_checks'] : array();
if (empty($checks_saved) && !empty($auto_cks)) {
    $checks_saved = $auto_cks;
}

$pick_val = function($a, $b = '') {
    $sa = trim((string)$a);
    return ($sa !== '') ? $sa : trim((string)$b);
};

$inv_po_str = '';
if (!empty($inv['po_no'])) {
    $inv_po_str = $inv['po_no'] . (!empty($inv['po_date']) && $inv['po_date'] !== '0000-00-00' ? (' (' . date('d-m-Y', strtotime($inv['po_date'])) . ')') : '');
}
$inv_grn_str = trim(implode(' / ', array_filter(array($inv['grn_save_no'] ?? '', $inv['gate_pass_no'] ?? ''))));
$inv_qty_str = (!empty($inv['net']) || !empty($inv['package']))
    ? (number_format(floatval($inv['net'] ?? 0), 2) . ' Kg' . (intval($inv['package'] ?? 0) > 0 ? (' / ' . intval($inv['package']) . ' Coils') : ''))
    : '';
$inv_dec_map = '';
if (!empty($inv['overall_status'])) {
    $os = strtoupper(trim((string)$inv['overall_status']));
    $inv_dec_map = ($os === 'PASS') ? 'Accepted' : (($os === 'REJECT') ? 'Rejected' : 'Hold');
}

$val_inv_no   = $pick_val($rec['invoice_no'] ?? '', $inv['invoice_no'] ?? '');
$val_inv_dt   = $pick_val($rec['invoice_date'] ?? '', (!empty($inv['invoice_date']) && $inv['invoice_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($inv['invoice_date'])) : '');
$val_po       = $pick_val($rec['po_no_date'] ?? '', $inv_po_str);
$val_grn      = $pick_val($rec['grn_no'] ?? '', $inv_grn_str);
$val_grade    = $pick_val($rec['material_grade'] ?? '', $inv['grade_name'] ?? '');
$val_size     = $pick_val($rec['wire_size'] ?? '', $inv['size_mm'] ?? ($inv['product_name'] ?? ''));
$val_lot      = $pick_val($rec['lot_no'] ?? '', $inv['lotno'] ?? '');
$val_qty      = $pick_val($rec['received_qty'] ?? '', $inv_qty_str);
$val_rep_no   = $pick_val($rec['report_no'] ?? '', $inv['rm_qc_no'] ?? '');
$val_dec      = $pick_val($rec['decision'] ?? '', $inv_dec_map);
$val_remarks  = $pick_val($rec['remarks'] ?? '', $inv['qc_remarks'] ?? '');

$checks = array(
    array('Wire Diameter', '0.30 – 0.60 mm (Micrometer check ±0.01 mm)'),
    array('Surface Finish', 'Smooth, uniform, free from scratches/pits/die marks'),
    array('Rust / Corrosion', 'Zero rust, oxidation, or oil/moisture staining'),
    array('Coil Condition', 'Proper winding, no kinks, tangles, or bent spools'),
    array('Quantity Verification', 'Net weight matches Invoice / Challan / Weighbridge slip'),
    array('Identification', 'Grade tag (SS G304 / GI 38B/51A/52B/62A/62B) & Lot No.'),
    array('Visual Condition', 'Clean packing, undamaged wrapping, dry condition'),
    array('Customer Specification', 'Meets PO spec & Mill Test Certificate (MTC) verified'),
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Incoming Material Inspection Report'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 11px; line-height: 1.4; }
    .toolbar { background: #0f172a; color: #fff; padding: 9px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; }
    .toolbar form { display: flex; align-items: center; gap: 6px; margin: 0; flex-wrap: wrap; }
    .toolbar select, .toolbar input[type="date"] { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button, .toolbar a.tbtn { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; text-decoration: none; display: inline-flex; align-items: center; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm 12mm 13mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .hdr-title { font-size: 14.5px; font-weight: 800; text-align: center; }
    .hdr-sub { font-size: 9.5px; text-align: center; color: #475569; margin-top: 2px; }
    h3.sec { font-size: 11px; font-weight: 800; margin: 10px 0 4px; border-bottom: 1.5px solid #334155; padding-bottom: 2px; text-transform: uppercase; color: #0f172a; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10.2px; margin-bottom: 9px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 6px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; text-align: center; }
    .lbl { background: #f8fafc; font-weight: 700; }
    .ctr { text-align: center; }
    .f-inp { width: 100%; border: none; background: transparent; font: inherit; color: #0f172a; outline: none; padding: 2px 3px; }
    .f-inp:hover { background: rgba(227,114,9,0.06); }
    .f-inp:focus { background: #fffbeb; outline: 1px dashed #e37209; }
    .chk-row { display: flex; gap: 18px; margin: 8px 0 10px; font-weight: 700; font-size: 11px; flex-wrap: wrap; }
    .chk-row label { cursor: pointer; display: inline-flex; align-items: center; gap: 5px; }
    table.sig { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 10.2px; }
    table.sig td { border: 1px solid #222; width: 33.33%; padding: 6px 8px; vertical-align: top; }
    table.sig .slbl { font-weight: 700; background: #f1f5f9; }
    table.sig .spc { height: 46px; vertical-align: bottom; font-size: 9.5px; color: #475569; }

    .history-wrap { width: 210mm; margin: 0 auto 24px; background: #fff; padding: 12px 14px; border-radius: 6px; box-shadow: 0 3px 14px rgba(0,0,0,0.14); }
    .history-head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; margin-bottom: 8px; }
    .history-head h4 { margin: 0; font-size: 13px; color: #0f172a; }
    table.hist-tbl { width: 100%; border-collapse: collapse; font-size: 10px; }
    table.hist-tbl th, table.hist-tbl td { border: 1px solid #cbd5e1; padding: 5px 6px; text-align: left; }
    table.hist-tbl th { background: #e2e8f0; color: #0f172a; font-weight: 700; }
    table.hist-tbl tr.active-row td { background: #fff7ed; font-weight: 700; }
    .hbtn { padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; border: none; cursor: pointer; text-decoration: none; display: inline-block; }
    .hbtn-load { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .hbtn-del { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar, .history-wrap { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — Incoming Inspection (RM Suppliers Only)</strong>
        <span id="iirStatus" style="font-size:11px;color:#4ade80;font-weight:700;">
            <?php echo $rec_id > 0 ? ('Loaded #' . $rec_id . (!empty($rec['updated_at']) ? ' · ' . date('d-m-Y h:i A', strtotime($rec['updated_at'])) : '')) : 'Type to Save ✓'; ?>
        </span>
    </div>
    <form method="get" action="">
        <label style="font-size:11px;color:#cbd5e1;">RM Supplier:</label>
        <select name="supplier_id" id="iirSupSel" onchange="document.getElementById('iirDetSel').value='0'; this.form.submit()">
            <option value="0">— Select RM Supplier —</option>
            <?php foreach ($sup_list as $sp): ?>
                <option value="<?php echo intval($sp['id']); ?>" <?php echo (intval($sp['id']) === $sel_sid) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($sp['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="details_id" id="iirDetSel" onchange="this.form.submit()" title="Pick RM Purchase Invoice / RM QC Batch to auto-fill all inspection details" style="max-width:250px;">
            <option value="0">— Auto Latest Invoice / RM QC —</option>
            <?php foreach ($sup_invs as $si):
                $did_opt = intval($si['details_id']);
                $lbl_opt = 'Inv #' . ($si['invoice_no'] ?: '-') . ' • ' . ($si['product_name'] ?: 'RM') . ' (' . number_format(floatval($si['net'] ?? 0), 0) . ' Kg)' . (!empty($si['rm_qc_no']) ? ' [' . $si['rm_qc_no'] . ']' : ' [QC Pend]');
            ?>
                <option value="<?php echo $did_opt; ?>" <?php echo ($sel_did === $did_opt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($lbl_opt); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="inspection_date" id="iirDateInput" value="<?php echo htmlspecialchars($insp_dt); ?>">
        <a class="tbtn" style="background:#0284c7;" href="<?php echo site_url('Iso/qms_incoming_inspection?new=1&supplier_id=' . $sel_sid . '&inspection_date=' . urlencode(date('Y-m-d'))); ?>">+ New</a>
        <button type="button" style="background:#16a34a;" onclick="iirSaveNow()">Save</button>
        <button type="button" style="background:#334155;" onclick="document.getElementById('iirHistory').scrollIntoView({behavior:'smooth'});">History (<?php echo count($hist); ?>)</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <input type="hidden" id="iirId" value="<?php echo $rec_id; ?>">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;">
                <div class="hdr-title">INCOMING MATERIAL INSPECTION REPORT</div>
                <div class="hdr-sub">ISO 9001:2015 — Clause 8.4.2 / 8.6</div>
            </td>
            <td style="width:28%;font-size:9.3px;line-height:1.45;">
                <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Rev No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Eff. Date:</strong> <?php echo htmlspecialchars($eff_dt); ?><br>
                <strong>Report No.:</strong> <input class="f-inp iir-field" id="f_report_no" style="width:82px;display:inline;border-bottom:1px solid #64748b;" value="<?php echo htmlspecialchars($val_rep_no); ?>">
            </td>
        </tr>
    </table>

    <h3 class="sec">1. Material Receipt Details</h3>
    <table class="tbl">
        <tr>
            <td class="lbl" style="width:22%;">Supplier Name</td>
            <td style="width:28%;font-weight:700;" id="f_sup_name_disp"><?php echo htmlspecialchars($sel_sname); ?></td>
            <td class="lbl" style="width:22%;">Inspection Date</td>
            <td style="width:28%;font-weight:700;" id="f_date_disp"><?php echo $insp_dt !== '' ? date('d-m-Y', strtotime($insp_dt)) : ''; ?></td>
        </tr>
        <tr>
            <td class="lbl">Invoice / Challan No.</td>
            <td><input class="f-inp iir-field" id="f_invoice_no" value="<?php echo htmlspecialchars($val_inv_no); ?>"></td>
            <td class="lbl">Invoice Date</td>
            <td><input class="f-inp iir-field" id="f_invoice_date" value="<?php echo htmlspecialchars($val_inv_dt); ?>"></td>
        </tr>
        <tr>
            <td class="lbl">PO No. &amp; Date</td>
            <td><input class="f-inp iir-field" id="f_po_no_date" value="<?php echo htmlspecialchars($val_po); ?>"></td>
            <td class="lbl">GRN / Gate Entry No.</td>
            <td><input class="f-inp iir-field" id="f_grn_no" value="<?php echo htmlspecialchars($val_grn); ?>"></td>
        </tr>
        <tr>
            <td class="lbl">Material Grade</td>
            <td><input class="f-inp iir-field" id="f_material_grade" value="<?php echo htmlspecialchars($val_grade); ?>"></td>
            <td class="lbl">Wire Size (mm)</td>
            <td><input class="f-inp iir-field" id="f_wire_size" value="<?php echo htmlspecialchars($val_size); ?>"></td>
        </tr>
        <tr>
            <td class="lbl">Lot / Coil Batch No.</td>
            <td><input class="f-inp iir-field" id="f_lot_no" value="<?php echo htmlspecialchars($val_lot); ?>"></td>
            <td class="lbl">Received Qty (kg) / Pkgs</td>
            <td><input class="f-inp iir-field" id="f_received_qty" value="<?php echo htmlspecialchars($val_qty); ?>"></td>
        </tr>
    </table>

    <h3 class="sec">2. Inspection Checklist</h3>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:6%;">Sr.</th>
                <th style="width:24%;">Parameter</th>
                <th style="width:32%;">Acceptance Criteria</th>
                <th style="width:15%;">Observation</th>
                <th style="width:11%;">OK / NG</th>
                <th style="width:12%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
        <?php $i = 1; foreach ($checks as $idx => $ck):
            $cs = isset($checks_saved[$idx]) && is_array($checks_saved[$idx]) ? $checks_saved[$idx] : array();
            $obs = (string)($cs['obs'] ?? '');
            $st  = (string)($cs['status'] ?? '');
            $rmk = (string)($cs['remarks'] ?? '');
        ?>
            <tr class="iir-ck-row" data-idx="<?php echo $idx; ?>">
                <td class="ctr" style="height:34px;"><?php echo $i++; ?></td>
                <td><strong><?php echo htmlspecialchars($ck[0]); ?></strong></td>
                <td><?php echo htmlspecialchars($ck[1]); ?></td>
                <td><input class="f-inp ck-obs" value="<?php echo htmlspecialchars($obs); ?>"></td>
                <td class="ctr" style="white-space:nowrap;">
                    <label style="cursor:pointer;"><input type="radio" name="ck_st_<?php echo $idx; ?>" class="ck-st" value="OK" <?php if ($st === 'OK') echo 'checked'; ?>> OK</label>
                    <label style="cursor:pointer;margin-left:4px;"><input type="radio" name="ck_st_<?php echo $idx; ?>" class="ck-st" value="NG" <?php if ($st === 'NG') echo 'checked'; ?>> NG</label>
                </td>
                <td><input class="f-inp ck-rmk" value="<?php echo htmlspecialchars($rmk); ?>"></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h3 class="sec">3. Final Inspection Decision</h3>
    <div class="chk-row">
        <label><input type="radio" name="decision" class="iir-dec" value="Accepted" <?php if ($val_dec === 'Accepted') echo 'checked'; ?>> Accepted (Release to RM Store)</label>
        <label><input type="radio" name="decision" class="iir-dec" value="Hold" <?php if ($val_dec === 'Hold') echo 'checked'; ?>> Hold / Under Deviation</label>
        <label><input type="radio" name="decision" class="iir-dec" value="Rejected" <?php if ($val_dec === 'Rejected') echo 'checked'; ?>> Rejected (Quarantine Area)</label>
    </div>

    <h3 class="sec">4. Remarks / Non-Conformance Action (If Any)</h3>
    <textarea id="f_remarks" class="f-inp iir-field" style="border:1px solid #222;min-height:62px;padding:7px;margin-bottom:8px;resize:vertical;"><?php echo htmlspecialchars($val_remarks); ?></textarea>

    <table class="sig">
        <tr>
            <td class="slbl">Inspected By (QC Inspector)</td>
            <td class="slbl">Received By (Store In-charge)</td>
            <td class="slbl">Verified By (Quality Head / QMR)</td>
        </tr>
        <tr>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
            <td class="spc">Name &amp; Sign: _______________<br>Date: _____________________</td>
        </tr>
    </table>
</div>

<div class="history-wrap" id="iirHistory">
    <div class="history-head">
        <h4>Incoming Inspection History <?php echo ($sel_sname !== '' && !$show_all) ? ('— ' . htmlspecialchars($sel_sname)) : '(All RM Suppliers)'; ?></h4>
        <?php if ($sel_sid > 0): ?>
            <?php if ($show_all): ?>
                <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_incoming_inspection?supplier_id=' . $sel_sid . ($rec_id > 0 ? '&id=' . $rec_id : '')); ?>">Only This Supplier</a>
            <?php else: ?>
                <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_incoming_inspection?supplier_id=' . $sel_sid . '&all_history=1' . ($rec_id > 0 ? '&id=' . $rec_id : '')); ?>">Show All Suppliers</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    <table class="hist-tbl">
        <thead>
            <tr>
                <th style="width:42px;">#</th>
                <th style="width:82px;">Date</th>
                <th>RM Supplier</th>
                <th style="width:95px;">Invoice No.</th>
                <th style="width:105px;">Grade / Size</th>
                <th style="width:80px;">Decision</th>
                <th style="width:130px;">Last Saved</th>
                <th style="width:105px;text-align:center;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($hist)): ?>
            <tr><td colspan="8" style="text-align:center;color:#64748b;padding:10px;">No saved inspection history yet. Select an RM supplier and type to auto-save!</td></tr>
        <?php else: foreach ($hist as $h): $isAct = (intval($h['id']) === $rec_id); ?>
            <tr class="<?php echo $isAct ? 'active-row' : ''; ?>" style="cursor:pointer;" onclick="window.location.href='<?php echo site_url('Iso/qms_incoming_inspection?id=' . intval($h['id']) . ($show_all ? '&all_history=1' : '')); ?>'">
                <td>#<?php echo intval($h['id']); ?></td>
                <td><?php echo !empty($h['inspection_date']) ? date('d-m-Y', strtotime($h['inspection_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)$h['supplier_name']); ?></td>
                <td><?php echo htmlspecialchars((string)$h['invoice_no']); ?></td>
                <td><?php echo htmlspecialchars(trim((string)$h['material_grade'] . ' ' . (string)$h['wire_size'])); ?></td>
                <td><?php echo htmlspecialchars((string)($h['decision'] ?: '—')); ?></td>
                <td><?php echo !empty($h['updated_at']) ? date('d-m-Y h:i A', strtotime($h['updated_at'])) : ''; ?></td>
                <td style="text-align:center;white-space:nowrap;" onclick="event.stopPropagation();">
                    <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_incoming_inspection?id=' . intval($h['id']) . ($show_all ? '&all_history=1' : '')); ?>">Load</a>
                    <button type="button" class="hbtn hbtn-del" onclick="iirDelete(<?php echo intval($h['id']); ?>)">Del</button>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<script>
(function(){
    var SAVE_URL = '<?php echo site_url('Iso/incoming_inspection_save'); ?>';
    var DEL_URL  = '<?php echo site_url('Iso/incoming_inspection_delete'); ?>';
    var timer = null, saving = false, pending = false;

    function setStatus(txt, color) {
        var el = document.getElementById('iirStatus');
        if (el) { el.textContent = txt; el.style.color = color || '#4ade80'; }
    }
    function collect() {
        var checks = [];
        document.querySelectorAll('.iir-ck-row').forEach(function(tr){
            var idx = tr.getAttribute('data-idx');
            var chk = tr.querySelector('input[name="ck_st_' + idx + '"]:checked');
            checks.push({
                obs: (tr.querySelector('.ck-obs') || {}).value || '',
                status: chk ? chk.value : '',
                remarks: (tr.querySelector('.ck-rmk') || {}).value || ''
            });
        });
        var decEl = document.querySelector('input[name="decision"]:checked');
        var supSel = document.getElementById('iirSupSel');
        var fd = new FormData();
        fd.append('id', document.getElementById('iirId').value || '0');
        fd.append('supplier_id', supSel ? supSel.value : '0');
        fd.append('supplier_name', (supSel && supSel.selectedIndex > 0) ? supSel.options[supSel.selectedIndex].text.trim() : '');
        fd.append('inspection_date', document.getElementById('iirDateInput').value || '');
        ['report_no','invoice_no','invoice_date','po_no_date','grn_no','material_grade','wire_size','lot_no','received_qty','remarks'].forEach(function(k){
            var el = document.getElementById('f_' + k);
            fd.append(k, el ? el.value : '');
        });
        fd.append('decision', decEl ? decEl.value : '');
        fd.append('checks_json', JSON.stringify(checks));
        return fd;
    }
    function doSave() {
        if (saving) { pending = true; return; }
        saving = true;
        setStatus('Saving...', '#facc15');
        fetch(SAVE_URL, { method: 'POST', body: collect(), credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                saving = false;
                if (res && res.status === 'success') {
                    document.getElementById('iirId').value = res.id;
                    setStatus('Saved #' + res.id + ' · ' + (res.updated_at || '') + ' ✓', '#4ade80');
                    if (window.history && window.history.replaceState) {
                        var u = new URL(window.location.href);
                        u.searchParams.delete('new');
                        u.searchParams.set('id', res.id);
                        window.history.replaceState({}, '', u.toString());
                    }
                } else setStatus('Save failed!', '#f87171');
                if (pending) { pending = false; doSave(); }
            })
            .catch(function(){ saving = false; setStatus('Network error', '#f87171'); });
    }
    function schedule() { setStatus('Editing...', '#fbbf24'); clearTimeout(timer); timer = setTimeout(doSave, 700); }

    document.querySelectorAll('.iir-field, .ck-obs, .ck-rmk').forEach(function(el){ el.addEventListener('input', schedule); });
    document.querySelectorAll('.ck-st, .iir-dec').forEach(function(el){ el.addEventListener('change', schedule); });
    document.getElementById('iirDateInput').addEventListener('change', function(){
        var v = this.value;
        if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
            var p = v.split('-');
            document.getElementById('f_date_disp').textContent = p[2] + '-' + p[1] + '-' + p[0];
        }
        schedule();
    });
    window.iirSaveNow = function(){ clearTimeout(timer); doSave(); };
    window.iirDelete = function(id){
        if (!confirm('Delete Inspection Report #' + id + '?')) return;
        var fd = new FormData(); fd.append('id', id);
        fetch(DEL_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(){
                var u = new URL(window.location.href);
                if (parseInt(u.searchParams.get('id') || '0', 10) === id) u.searchParams.delete('id');
                window.location.href = u.toString();
            });
    };
})();
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
