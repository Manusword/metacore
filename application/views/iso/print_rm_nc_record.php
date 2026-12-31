<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-NCR-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$qc_cnt  = isset($total_qc_inspected) ? intval($total_qc_inspected) : 0;
$blank_cnt = max(0, 12 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Physical Non-Conformance Record'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.2px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar button, .toolbar a.tbtn { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; text-decoration: none; display: inline-flex; align-items: center; gap: 5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 9mm 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 4px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #f1f5f9; color: #0f172a; font-weight: 800; }
    .nc-inp { width: 100%; border: none; background: transparent; font: inherit; color: #0f172a; text-align: center; padding: 2px 3px; outline: none; }
    .nc-inp.left { text-align: left; }
    .nc-inp:hover { background: rgba(227,114,9,0.06); }
    .nc-inp:focus { background: #fffbeb; outline: 1px dashed #e37209; }
    .del-btn { border: none; background: #fee2e2; color: #b91c1c; border-radius: 4px; padding: 1px 6px; font-size: 11px; font-weight: 800; cursor: pointer; }
    .sig-row { margin-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 6mm; }
    @media print {
        body { background: #fff; }
        .toolbar, .no-print { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — RM Physical Properties Non-Conformance Record</strong>
        <?php if (empty($list)): ?>
            <span style="padding:3px 9px;border-radius:999px;background:rgba(22,163,74,0.22);border:1px solid #4ade80;color:#86efac;font-size:11px;font-weight:700;">
                ✓ 0 RM Non-Conformances (<?php echo $qc_cnt; ?> Inspected RM QC Batch<?php echo $qc_cnt === 1 ? '' : 'es'; ?> All Passed — or click "+ Add Manual NC")
            </span>
        <?php else: ?>
            <span style="padding:3px 9px;border-radius:999px;background:rgba(245,158,11,0.22);border:1px solid #fbbf24;color:#fde68a;font-size:11px;font-weight:700;">
                <?php echo count($list); ?> RM NC / Deviation Coil(s) Loaded from Live RM QC
            </span>
        <?php endif; ?>
        <span id="ncSaveStatus" style="font-size:11px;color:#4ade80;font-weight:700;"></span>
    </div>
    <div style="display:flex;gap:7px;flex-wrap:wrap;">
        <button type="button" style="background:#0284c7;" onclick="addManualNcRow()">+ Add Manual NC Row</button>
        <button type="button" style="background:#16a34a;" onclick="saveRmNcRows()">💾 Save NC Actions</button>
        <a class="tbtn" style="background:#334155;" target="_blank" href="<?php echo base_url('index.php/Welcome/home?Qc/rm_reject_list'); ?>">Rejected RM Register ↗</a>
        <button type="button" onclick="window.print()">🖨 Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:40px;max-width:70px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%;text-align:center;">
                <div style="font-size:14.5px;font-weight:800;">RAW MATERIAL PHYSICAL PROPERTIES<br>NON-CONFORMANCE RECORD</div>
                <div style="font-size:9px;color:#475569;">ISO 9001:2015 Clause 8.7 — Control of Nonconforming Outputs (Reject / Deviation RM Wire)</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl" id="rmNcTable">
        <thead>
            <tr>
                <th style="width:7.5%;">DATE</th>
                <th style="width:14%;">SUPPLIER</th>
                <th style="width:11%;">WIRE / COIL NO.</th>
                <th style="width:7.5%;">BILL NO.</th>
                <th style="width:7.5%;">BILL DATE</th>
                <th style="width:7.5%;">Obs. UTS<br>(kgf/mm²)</th>
                <th style="width:7.5%;">Obs. Zinc<br>(g/m²)</th>
                <th style="width:12%;">NC REASON</th>
                <th style="width:12%;">CORRECTIVE ACTION</th>
                <th style="width:7.5%;">DISPOSAL</th>
                <th style="width:6%;">AUTH. SIG.</th>
            </tr>
        </thead>
        <tbody id="rmNcBody">
        <?php foreach ($list as $rw):
            $is_man = (intval($rw['coil_id'] ?? 0) === 0 && intval($rw['manual_id'] ?? 0) > 0);
            $w_lbl  = trim(implode(' • ', array_filter(array($rw['product_name'] ?? '', !empty($rw['coil_no']) ? ('Coil ' . $rw['coil_no']) : ''))));
        ?>
            <tr class="nc-data-row" data-coil-id="<?php echo intval($rw['coil_id'] ?? 0); ?>" data-manual-id="<?php echo intval($rw['manual_id'] ?? 0); ?>">
                <td>
                    <?php if ($is_man): ?>
                        <input type="date" class="nc-inp f-edate" value="<?php echo htmlspecialchars((string)($rw['entry_date'] ?? date('Y-m-d'))); ?>">
                    <?php else: ?>
                        <?php echo !empty($rw['entry_date']) ? date('d-m-Y', strtotime($rw['entry_date'])) : ''; ?>
                        <input type="hidden" class="f-edate" value="<?php echo htmlspecialchars((string)($rw['entry_date'] ?? '')); ?>">
                    <?php endif; ?>
                </td>
                <td style="text-align:left;"><input class="nc-inp left f-sup" value="<?php echo htmlspecialchars((string)($rw['supplier_name'] ?? '')); ?>" <?php echo $is_man ? '' : 'readonly'; ?>></td>
                <td><input class="nc-inp f-wire" value="<?php echo htmlspecialchars($w_lbl); ?>" <?php echo $is_man ? '' : 'readonly'; ?>></td>
                <td><input class="nc-inp f-inv" value="<?php echo htmlspecialchars((string)($rw['invoice_no'] ?? '')); ?>" <?php echo $is_man ? '' : 'readonly'; ?>></td>
                <td>
                    <?php if ($is_man): ?>
                        <input type="date" class="nc-inp f-idt" value="<?php echo htmlspecialchars((string)($rw['invoice_date'] ?? '')); ?>">
                    <?php else: ?>
                        <?php echo (!empty($rw['invoice_date']) && $rw['invoice_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($rw['invoice_date'])) : ''; ?>
                        <input type="hidden" class="f-idt" value="<?php echo htmlspecialchars((string)($rw['invoice_date'] ?? '')); ?>">
                    <?php endif; ?>
                </td>
                <td><input class="nc-inp f-uts" value="<?php echo htmlspecialchars((string)($rw['obs_uts'] ?? '')); ?>" <?php echo $is_man ? '' : 'readonly'; ?>></td>
                <td><input class="nc-inp f-zn" value="<?php echo htmlspecialchars((string)($rw['obs_zinc'] ?? '')); ?>" <?php echo $is_man ? '' : 'readonly'; ?>></td>
                <td><input class="nc-inp left f-reason" placeholder="Reason..." value="<?php echo htmlspecialchars((string)($rw['remarks'] ?? '')); ?>"></td>
                <td><input class="nc-inp left f-ca" placeholder="Enter corrective action..." value="<?php echo htmlspecialchars((string)($rw['corrective_action'] ?? '')); ?>"></td>
                <td><input class="nc-inp f-disp" placeholder="Return / Dev" value="<?php echo htmlspecialchars((string)($rw['disposal'] ?? ($rw['qc_decision'] ?? ''))); ?>"></td>
                <td style="white-space:nowrap;">
                    <input class="nc-inp f-sig" style="width:<?php echo $is_man ? '68%' : '100%'; ?>;display:inline-block;" placeholder="Sign" value="<?php echo htmlspecialchars((string)($rw['auth_sign'] ?? '')); ?>">
                    <?php if ($is_man): ?>
                        <button type="button" class="del-btn no-print" title="Delete manual row" onclick="deleteManualNcRow(<?php echo intval($rw['manual_id']); ?>, this)">&times;</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr class="nc-blank-row"><td style="height:26px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — QC / PROD. INCH.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>

<script>
function addManualNcRow() {
    var tbody = document.getElementById('rmNcBody');
    var firstBlank = tbody.querySelector('tr.nc-blank-row');
    var today = new Date().toISOString().slice(0, 10);
    var tr = document.createElement('tr');
    tr.className = 'nc-data-row';
    tr.setAttribute('data-coil-id', '0');
    tr.setAttribute('data-manual-id', '0');
    tr.innerHTML =
        '<td><input type="date" class="nc-inp f-edate" value="' + today + '"></td>' +
        '<td><input class="nc-inp left f-sup" placeholder="Supplier Name"></td>' +
        '<td><input class="nc-inp f-wire" placeholder="GI 0.37 62A / Coil"></td>' +
        '<td><input class="nc-inp f-inv" placeholder="Bill No."></td>' +
        '<td><input type="date" class="nc-inp f-idt" value="' + today + '"></td>' +
        '<td><input class="nc-inp f-uts" placeholder="UTS"></td>' +
        '<td><input class="nc-inp f-zn" placeholder="Zinc"></td>' +
        '<td><input class="nc-inp left f-reason" placeholder="NC Reason"></td>' +
        '<td><input class="nc-inp left f-ca" placeholder="Corrective Action"></td>' +
        '<td><input class="nc-inp f-disp" placeholder="Return / Hold"></td>' +
        '<td><input class="nc-inp f-sig" style="width:68%;display:inline-block;" placeholder="Sign"> <button type="button" class="del-btn no-print" onclick="this.closest(\'tr\').remove()">&times;</button></td>';
    if (firstBlank) tbody.insertBefore(tr, firstBlank);
    else tbody.appendChild(tr);
}

function saveRmNcRows() {
    var rows = [];
    document.querySelectorAll('#rmNcBody tr.nc-data-row').forEach(function(tr) {
        rows.push({
            coil_id: parseInt(tr.getAttribute('data-coil-id') || '0', 10),
            manual_id: parseInt(tr.getAttribute('data-manual-id') || '0', 10),
            entry_date: (tr.querySelector('.f-edate') || {}).value || '',
            supplier_name: (tr.querySelector('.f-sup') || {}).value || '',
            wire_grade_size: (tr.querySelector('.f-wire') || {}).value || '',
            invoice_no: (tr.querySelector('.f-inv') || {}).value || '',
            invoice_date: (tr.querySelector('.f-idt') || {}).value || '',
            obs_uts: (tr.querySelector('.f-uts') || {}).value || '',
            obs_zinc: (tr.querySelector('.f-zn') || {}).value || '',
            nc_reason: (tr.querySelector('.f-reason') || {}).value || '',
            corrective_action: (tr.querySelector('.f-ca') || {}).value || '',
            disposal: (tr.querySelector('.f-disp') || {}).value || '',
            auth_sign: (tr.querySelector('.f-sig') || {}).value || ''
        });
    });
    var st = document.getElementById('ncSaveStatus');
    st.textContent = 'Saving...';
    var fd = new URLSearchParams();
    fd.append('rows_json', JSON.stringify(rows));
    fetch('<?php echo site_url("Iso/rm_nc_record_save"); ?>', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: fd.toString()
    }).then(function(r){ return r.json(); }).then(function(res){
        if (res && res.status === 'success') {
            st.textContent = '✓ Saved (' + res.saved + ')';
            setTimeout(function(){ window.location.reload(); }, 600);
        } else {
            st.textContent = '';
            alert((res && res.message) ? res.message : 'Save failed.');
        }
    });
}

function deleteManualNcRow(id, btn) {
    if (!confirm('Delete this manual RM NC row?')) return;
    if (!id) { btn.closest('tr').remove(); return; }
    var fd = new URLSearchParams();
    fd.append('manual_id', String(id));
    fetch('<?php echo site_url("Iso/rm_nc_record_delete"); ?>', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: fd.toString()
    }).then(function(){ window.location.reload(); });
}
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
