<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-SUA-03';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$sel_mc  = trim((string)($mc_no ?? ''));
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
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page {
        width: 297mm; min-height: 200mm; margin: 10px auto; background: #fff; padding: 11mm 12mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 12px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 7px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .lbl { background: #f8fafc; font-weight: 700; text-align: left !important; }
    .sig-row { margin-top: auto; padding-top: 30px; display: flex; justify-content: space-between; font-size: 11px; font-weight: 700; }
    .sig-box { width: 40%; border-top: 1px solid #111; padding-top: 5px; text-align: center; }
    [contenteditable="true"]:hover { background: rgba(227,114,9,0.06); outline: 1px dashed #e37209; }
    [contenteditable="true"]:focus { background: #fffbeb; outline: 1.5px solid #e37209; }
    @page { size: A4 landscape; margin: 6mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 4mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Set-Up Approval Form (First-Off)</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <select name="mc_no" onchange="this.form.submit()">
            <option value="">— Select Machine —</option>
            <?php foreach ($mc_list as $m): ?><option value="<?php echo htmlspecialchars($m['name']); ?>" <?php if ($m['name'] === $sel_mc) echo 'selected'; ?>><?php echo htmlspecialchars($m['name']); ?></option><?php endforeach; ?>
        </select>
        <span id="suaStatus" style="font-size:11px;color:#4ade80;font-weight:700;">Type to Save ✓</span>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#dc2626;" onclick="suaClear()">Clear</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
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
            <td class="lbl" style="width:25%;">Product Type :</td><td class="lbl" style="width:25%;">Date :</td>
            <td class="lbl" style="width:25%;">Shift :</td><td class="lbl" style="width:25%;">Machine No : <strong><?php echo htmlspecialchars($sel_mc); ?></strong></td>
        </tr>
        <tr>
            <td class="lbl" style="height:30px;">Part Name :</td><td class="lbl">Part No. :</td>
            <td class="lbl">Operator Name :</td><td class="lbl">Lot No. :</td>
        </tr>
        <tr>
            <td colspan="4" class="lbl" style="height:32px;">Area for Pitch Checking : &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Gear Set :</td>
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
            <tr><td class="lbl ctr"><strong>Product</strong></td><td class="lbl ctr">Spec.</td><td style="height:46px;"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td rowspan="2" class="lbl ctr"><strong>Observations</strong></td><td class="lbl ctr">Production</td><td style="height:48px;"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td class="lbl ctr">Quality</td><td style="height:48px;"></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        </tbody>
    </table>
    <div class="sig-row">
        <div class="sig-box">Sign. Production</div>
        <div class="sig-box">Sign. Quality / QA</div>
    </div>
</div>
<script>
(function(){
    var KEY = 'mci_sua_<?php echo preg_replace('/[^a-zA-Z0-9_]/', '_', $sel_mc ?: 'blank'); ?>';
    var cells = document.querySelectorAll('.page table.tbl td');
    var editable = [];
    cells.forEach(function(td, idx) {
        if (!td.classList.contains('lbl') && td.textContent.trim() === '') {
            td.setAttribute('contenteditable', 'true');
            td.setAttribute('data-sua-idx', idx);
            editable.push(td);
        }
    });
    // Also make meta header right side editable inside a span
    try {
        var saved = JSON.parse(localStorage.getItem(KEY) || '{}');
        editable.forEach(function(td) {
            var k = td.getAttribute('data-sua-idx');
            if (saved[k] !== undefined) td.innerHTML = saved[k];
        });
    } catch (e) {}
    function save() {
        var data = {};
        editable.forEach(function(td) { data[td.getAttribute('data-sua-idx')] = td.innerHTML; });
        try { localStorage.setItem(KEY, JSON.stringify(data)); } catch (e) {}
        var st = document.getElementById('suaStatus');
        if (st) { st.textContent = 'Saved ✓'; setTimeout(function(){ st.textContent = 'Type to Save ✓'; }, 1200); }
    }
    editable.forEach(function(td) { td.addEventListener('input', save); });
    window.suaClear = function() {
        if (!confirm('Clear all typed Set-Up Approval values for this machine?')) return;
        editable.forEach(function(td) { td.innerHTML = ''; });
        try { localStorage.removeItem(KEY); } catch (e) {}
    };
})();
</script>
</body>
</html>
