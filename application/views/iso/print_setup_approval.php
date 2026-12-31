<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-SUA-03';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$rec     = (isset($record) && is_array($record)) ? $record : array();
$hist    = (isset($history) && is_array($history)) ? $history : array();
$rec_id  = intval($rec['id'] ?? 0);
$sel_mc  = trim((string)($rec['mc_no'] ?? ($mc_no ?? '')));
$sel_dt  = trim((string)($rec['setup_date'] ?? ($setup_date ?? date('Y-m-d'))));
$grid    = array();
if (!empty($rec['data_json'])) {
    $decoded = json_decode($rec['data_json'], true);
    if (is_array($decoded)) $grid = $decoded;
}
$g = function ($key) use ($grid) {
    return isset($grid[$key]) ? htmlspecialchars((string)$grid[$key]) : '';
};
$show_all = intval($this->input->get('all_history')) === 1;
$cols = array('final_od', 'core_od', 'outer_od', 'no_wires', 'pitch', 'lay_dir', 'mat_grade', 'brk_load', 'waviness', 'appearance', 'remarks');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Set-Up Approval Form'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar select, .toolbar input[type="date"] { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button, .toolbar a.tbtn { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; text-decoration: none; display: inline-flex; align-items: center; gap: 4px; }
    .page {
        width: 297mm; min-height: 200mm; margin: 10px auto; background: #fff; padding: 11mm 12mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 12px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 6px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; color: #0f172a; }
    .lbl { background: #f8fafc; font-weight: 700; text-align: left !important; }
    .meta-input {
        width: 100%; border: none; background: transparent; font: inherit; color: #0f172a;
        font-weight: 700; outline: none; padding: 2px 3px;
    }
    .meta-input:hover { background: rgba(227,114,9,0.06); }
    .meta-input:focus { background: #fffbeb; outline: 1px dashed #e37209; }
    .meta-wrap { display: flex; align-items: center; gap: 4px; }
    .meta-wrap span { white-space: nowrap; }
    .obs-cell[contenteditable="true"] { cursor: text; min-height: 36px; }
    .obs-cell[contenteditable="true"]:hover { background: rgba(227,114,9,0.06); outline: 1px dashed #e37209; }
    .obs-cell[contenteditable="true"]:focus { background: #fffbeb; outline: 1.5px solid #e37209; }
    .sig-row { margin-top: auto; padding-top: 30px; display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; }
    .sig-box { width: 40%; border-top: 1px solid #111; padding-top: 5px; text-align: center; }

    /* History panel (screen only) */
    .history-wrap { width: 297mm; margin: 0 auto 22px; background: #fff; padding: 12px 14px; border-radius: 6px; box-shadow: 0 3px 14px rgba(0,0,0,0.14); }
    .history-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; border-bottom: 2px solid #e2e8f0; padding-bottom: 6px; }
    .history-head h4 { margin: 0; font-size: 13px; color: #0f172a; }
    table.hist-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.hist-tbl th, table.hist-tbl td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
    table.hist-tbl th { background: #e2e8f0; color: #0f172a; font-weight: 700; }
    table.hist-tbl tr.active-row td { background: #fff7ed; font-weight: 700; }
    .hbtn { padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; border: none; cursor: pointer; text-decoration: none; display: inline-block; }
    .hbtn-load { background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; }
    .hbtn-del { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }

    @page { size: A4 landscape; margin: 6mm; }
    @media print {
        body { background: #fff; }
        .toolbar, .history-wrap { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 4mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — Set-Up Approval Form</strong>
        <span id="suaStatus" style="font-size:11px;color:#4ade80;font-weight:700;">
            <?php echo $rec_id > 0 ? ('Loaded #' . $rec_id . (!empty($rec['updated_at']) ? ' · ' . date('d-m-Y h:i A', strtotime($rec['updated_at'])) : '')) : 'New Entry (Type to Save)'; ?>
        </span>
    </div>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
        <select name="mc_no" id="suaMcSelect" onchange="this.form.submit()" title="Select Machine">
            <option value="">— Select Machine —</option>
            <?php foreach ($mc_list as $m): ?>
                <option value="<?php echo htmlspecialchars($m['name']); ?>" <?php if ($m['name'] === $sel_mc) echo 'selected'; ?>><?php echo htmlspecialchars($m['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="setup_date" id="suaDateInput" value="<?php echo htmlspecialchars($sel_dt); ?>" title="Setup Date">
        <a class="tbtn" style="background:#0284c7;" href="<?php echo site_url('Iso/qms_setup_approval?new=1&mc_no=' . urlencode($sel_mc) . '&setup_date=' . urlencode(date('Y-m-d'))); ?>">+ New Setup</a>
        <button type="button" style="background:#16a34a;" onclick="suaSaveNow()">Save</button>
        <button type="button" style="background:#334155;" onclick="document.getElementById('suaHistory').scrollIntoView({behavior:'smooth'});">History (<?php echo count($hist); ?>)</button>
        <button type="button" onclick="window.print()">&#128424; Print</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<div class="page">
    <input type="hidden" id="suaId" value="<?php echo $rec_id; ?>">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;"><div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div><?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?></div>
                </div>
            </td>
            <td style="width:48%;text-align:center;"><div style="font-size:17px;font-weight:800;">SET-UP APPROVAL FORM</div></td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;"><strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br><strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br><strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?></td>
        </tr>
    </table>

    <table class="tbl">
        <tr>
            <td class="lbl" style="width:25%;"><div class="meta-wrap"><span>Product Type :</span><input class="meta-input sua-meta" id="f_product_type" value="<?php echo htmlspecialchars((string)($rec['product_type'] ?? '')); ?>"></div></td>
            <td class="lbl" style="width:25%;"><div class="meta-wrap"><span>Date :</span><strong id="f_date_display"><?php echo $sel_dt !== '' ? date('d-m-Y', strtotime($sel_dt)) : ''; ?></strong></div></td>
            <td class="lbl" style="width:25%;"><div class="meta-wrap"><span>Shift :</span><input class="meta-input sua-meta" id="f_shift" value="<?php echo htmlspecialchars((string)($rec['shift'] ?? '')); ?>" placeholder="A / B / C"></div></td>
            <td class="lbl" style="width:25%;"><div class="meta-wrap"><span>Machine No :</span><strong id="f_mc_display"><?php echo htmlspecialchars($sel_mc); ?></strong></div></td>
        </tr>
        <tr>
            <td class="lbl" style="height:30px;"><div class="meta-wrap"><span>Part Name :</span><input class="meta-input sua-meta" id="f_part_name" value="<?php echo htmlspecialchars((string)($rec['part_name'] ?? '')); ?>"></div></td>
            <td class="lbl"><div class="meta-wrap"><span>Part No. :</span><input class="meta-input sua-meta" id="f_part_no" value="<?php echo htmlspecialchars((string)($rec['part_no'] ?? '')); ?>"></div></td>
            <td class="lbl"><div class="meta-wrap"><span>Operator Name :</span><input class="meta-input sua-meta" id="f_operator_name" value="<?php echo htmlspecialchars((string)($rec['operator_name'] ?? '')); ?>"></div></td>
            <td class="lbl"><div class="meta-wrap"><span>Lot No. :</span><input class="meta-input sua-meta" id="f_lot_no" value="<?php echo htmlspecialchars((string)($rec['lot_no'] ?? '')); ?>"></div></td>
        </tr>
        <tr>
            <td colspan="2" class="lbl" style="height:32px;"><div class="meta-wrap"><span>Area for Pitch Checking :</span><input class="meta-input sua-meta" id="f_pitch_area" value="<?php echo htmlspecialchars((string)($rec['pitch_area'] ?? '')); ?>"></div></td>
            <td colspan="2" class="lbl"><div class="meta-wrap"><span>Gear Set :</span><input class="meta-input sua-meta" id="f_gear_set" value="<?php echo htmlspecialchars((string)($rec['gear_set'] ?? '')); ?>"></div></td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:10%;">Section</th><th style="width:10%;">Parameter</th>
                <th>Final OD</th><th>Core Wire OD</th><th>Outer Wire OD</th><th>No. of<br>Wires</th>
                <th>Pitch<br>(mm)</th><th>Direction<br>(Lay)</th><th>Material<br>Grade</th><th>Breaking<br>Load</th>
                <th>Waviness</th><th>Appearance</th><th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="lbl"><strong>Product</strong></td><td class="lbl">Spec.</td>
                <?php foreach ($cols as $c): ?>
                    <td class="obs-cell" contenteditable="true" data-key="spec_<?php echo $c; ?>" style="height:46px;"><?php echo $g('spec_' . $c); ?></td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <td rowspan="2" class="lbl"><strong>Observations</strong></td><td class="lbl">Production</td>
                <?php foreach ($cols as $c): ?>
                    <td class="obs-cell" contenteditable="true" data-key="prod_<?php echo $c; ?>" style="height:48px;"><?php echo $g('prod_' . $c); ?></td>
                <?php endforeach; ?>
            </tr>
            <tr>
                <td class="lbl">Quality</td>
                <?php foreach ($cols as $c): ?>
                    <td class="obs-cell" contenteditable="true" data-key="qc_<?php echo $c; ?>" style="height:48px;"><?php echo $g('qc_' . $c); ?></td>
                <?php endforeach; ?>
            </tr>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">Sign. Production</div>
        <div class="sig-box">Sign. Quality / QA</div>
    </div>
</div>

<!-- Saved History Panel (hidden when printing) -->
<div class="history-wrap" id="suaHistory">
    <div class="history-head">
        <h4>Set-Up Approval History <?php echo ($sel_mc !== '' && !$show_all) ? ('— ' . htmlspecialchars($sel_mc)) : '(All Machines)'; ?></h4>
        <div style="display:flex;gap:8px;align-items:center;">
            <?php if ($sel_mc !== ''): ?>
                <?php if ($show_all): ?>
                    <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_setup_approval?mc_no=' . urlencode($sel_mc) . ($rec_id > 0 ? '&id=' . $rec_id : '')); ?>">Only This Machine</a>
                <?php else: ?>
                    <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_setup_approval?mc_no=' . urlencode($sel_mc) . '&all_history=1' . ($rec_id > 0 ? '&id=' . $rec_id : '')); ?>">Show All Machines</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <table class="hist-tbl">
        <thead>
            <tr>
                <th style="width:45px;">#</th>
                <th style="width:90px;">Setup Date</th>
                <th style="width:55px;">Shift</th>
                <th style="width:120px;">Machine</th>
                <th>Product Type / Part Name</th>
                <th style="width:110px;">Operator</th>
                <th style="width:100px;">Lot No.</th>
                <th style="width:140px;">Last Saved</th>
                <th style="width:120px;text-align:center;">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($history)): ?>
            <tr><td colspan="9" style="text-align:center;color:#64748b;padding:10px;">No saved setup approval history yet. Type inside the form above to auto-save!</td></tr>
        <?php else: foreach ($history as $h): $isAct = (intval($h['id']) === $rec_id); ?>
            <tr class="<?php echo $isAct ? 'active-row' : ''; ?>">
                <td>#<?php echo intval($h['id']); ?></td>
                <td><?php echo !empty($h['setup_date']) ? date('d-m-Y', strtotime($h['setup_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)$h['shift']); ?></td>
                <td><?php echo htmlspecialchars((string)$h['mc_no']); ?></td>
                <td><?php echo htmlspecialchars(trim((string)$h['product_type'] . ($h['part_name'] !== '' ? ' / ' . $h['part_name'] : ''))); ?></td>
                <td><?php echo htmlspecialchars((string)$h['operator_name']); ?></td>
                <td><?php echo htmlspecialchars((string)$h['lot_no']); ?></td>
                <td><?php echo !empty($h['updated_at']) ? date('d-m-Y h:i A', strtotime($h['updated_at'])) : ''; ?><?php if (!empty($h['updated_by'])) echo '<br><small style="color:#64748b;">' . htmlspecialchars($h['updated_by']) . '</small>'; ?></td>
                <td style="text-align:center;white-space:nowrap;">
                    <a class="hbtn hbtn-load" href="<?php echo site_url('Iso/qms_setup_approval?id=' . intval($h['id']) . ($show_all ? '&all_history=1' : '')); ?>">Load</a>
                    <button type="button" class="hbtn hbtn-del" onclick="suaDelete(<?php echo intval($h['id']); ?>)">Delete</button>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>

<script>
(function(){
    var SAVE_URL = '<?php echo site_url('Iso/setup_approval_save'); ?>';
    var DEL_URL  = '<?php echo site_url('Iso/setup_approval_delete'); ?>';
    var timer = null;
    var saving = false;
    var pending = false;

    function setStatus(txt, color) {
        var st = document.getElementById('suaStatus');
        if (st) { st.textContent = txt; st.style.color = color || '#4ade80'; }
    }

    function updateDateDisplay() {
        var v = document.getElementById('suaDateInput').value;
        var d = document.getElementById('f_date_display');
        if (!d) return;
        if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
            var p = v.split('-');
            d.textContent = p[2] + '-' + p[1] + '-' + p[0];
        } else {
            d.textContent = '';
        }
    }

    function collectPayload() {
        var grid = {};
        document.querySelectorAll('.obs-cell[data-key]').forEach(function(td) {
            grid[td.getAttribute('data-key')] = td.textContent.trim();
        });
        var fd = new FormData();
        fd.append('id', document.getElementById('suaId').value || '0');
        fd.append('mc_no', document.getElementById('suaMcSelect').value || '');
        fd.append('setup_date', document.getElementById('suaDateInput').value || '');
        fd.append('product_type', document.getElementById('f_product_type').value || '');
        fd.append('shift', document.getElementById('f_shift').value || '');
        fd.append('part_name', document.getElementById('f_part_name').value || '');
        fd.append('part_no', document.getElementById('f_part_no').value || '');
        fd.append('operator_name', document.getElementById('f_operator_name').value || '');
        fd.append('lot_no', document.getElementById('f_lot_no').value || '');
        fd.append('pitch_area', document.getElementById('f_pitch_area').value || '');
        fd.append('gear_set', document.getElementById('f_gear_set').value || '');
        fd.append('data_json', JSON.stringify(grid));
        return fd;
    }

    function doSave() {
        if (saving) { pending = true; return; }
        saving = true;
        setStatus('Saving...', '#facc15');
        fetch(SAVE_URL, { method: 'POST', body: collectPayload(), credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
            .then(function(res){
                saving = false;
                if (res && res.status === 'success') {
                    document.getElementById('suaId').value = res.id;
                    setStatus('Saved #' + res.id + ' · ' + (res.updated_at || '') + ' ✓', '#4ade80');
                    // Keep URL synced so reload shows this exact saved record
                    if (window.history && window.history.replaceState) {
                        var u = new URL(window.location.href);
                        u.searchParams.delete('new');
                        u.searchParams.set('id', res.id);
                        var mc = document.getElementById('suaMcSelect').value;
                        if (mc) u.searchParams.set('mc_no', mc);
                        window.history.replaceState({}, '', u.toString());
                    }
                } else {
                    setStatus('Save failed!', '#f87171');
                }
                if (pending) { pending = false; doSave(); }
            })
            .catch(function(){
                saving = false;
                setStatus('Network error while saving', '#f87171');
            });
    }

    function scheduleSave() {
        setStatus('Editing...', '#fbbf24');
        clearTimeout(timer);
        timer = setTimeout(doSave, 700);
    }

    document.querySelectorAll('.sua-meta').forEach(function(el){
        el.addEventListener('input', scheduleSave);
    });
    document.querySelectorAll('.obs-cell[data-key]').forEach(function(td){
        td.addEventListener('input', scheduleSave);
    });
    document.getElementById('suaDateInput').addEventListener('change', function(){
        updateDateDisplay();
        scheduleSave();
    });
    document.addEventListener('keydown', function(e){
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            clearTimeout(timer);
            doSave();
        }
    });

    window.suaSaveNow = function() {
        clearTimeout(timer);
        doSave();
    };
    window.suaDelete = function(id) {
        if (!confirm('Delete Setup Approval #' + id + ' from history?')) return;
        var fd = new FormData();
        fd.append('id', id);
        fetch(DEL_URL, { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function(r){ return r.json(); })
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
