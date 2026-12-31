<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-MPS-02';
$rev_no = (isset($doc['rev_no']) && $doc['rev_no'] !== '') ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$mcs      = isset($machines) && is_array($machines) ? $machines : array();
$mc_param = isset($mc_param) ? trim((string)$mc_param) : '0';
$pg_list  = (isset($pages) && is_array($pages) && !empty($pages)) ? $pages : array(array('mc' => null, 'plan' => array()));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Machine Programme Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 12px; min-width: 220px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 12px; }
    .page { width: 210mm; min-height: 297mm; margin: 12px auto; background: #fff; padding: 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); page-break-after: always; }
    .page:last-of-type { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 0; }
    table.hdr td { border: 1.5px solid #0f172a; padding: 7px 9px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.tbl th, table.tbl td { border: 1.5px solid #0f172a; padding: 12px 10px; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-size: 13.5px; font-weight: 800; text-align: center; }
    .sig-row { margin-top: 46px; display: flex; justify-content: space-between; font-weight: 800; font-size: 13px; }
    @page { size: A4 portrait; margin: 8mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; padding: 4mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <form method="get" style="display:flex;align-items:center;gap:8px;margin:0;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — Select Machine:</strong>
        <select name="mc_id" onchange="this.form.submit()">
            <option value="0" <?php echo ($mc_param === '0' || $mc_param === '') ? 'selected' : ''; ?>>-- Blank Sheet (Handwrite) --</option>
            <option value="ALL" <?php echo (strcasecmp($mc_param, 'ALL') === 0) ? 'selected' : ''; ?>>-- All Machines (<?php echo count($mcs); ?> Sheets) --</option>
            <?php foreach ($mcs as $mc): ?>
                <option value="<?php echo intval($mc['mc_id']); ?>" <?php echo ((string)$mc_param === (string)intval($mc['mc_id'])) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($mc['name'] . (!empty($mc['process_stage']) ? ' (' . $mc['process_stage'] . ')' : '')); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
        <span id="mpsStatus" style="font-size:11px;color:#4ade80;font-weight:700;margin-right:4px;">Type to Save ✓</span>
        <button type="button" onclick="window.print()">&#128424; Print A4</button>
        <button type="button" style="background:#dc2626;" onclick="mpsClear()">Clear</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<?php foreach ($pg_list as $pg):
    $cur_mc = (isset($pg['mc']) && is_array($pg['mc'])) ? $pg['mc'] : null;
    $plan   = (isset($pg['plan']) && is_array($pg['plan'])) ? $pg['plan'] : array();
    $mkey   = $cur_mc ? ('mc_' . intval($cur_mc['mc_id'])) : 'blank';
    $params = array(
        array('SIZE (MM)',              $plan['size'] ?? ($cur_mc ? trim(($cur_mc['min_finish_size'] ?? '').'–'.($cur_mc['max_finish_size'] ?? ''), '– ') : ''), 'MICROMETER'),
        array('CONS. & LAY',            trim(($plan['construction'] ?? '').' '.($plan['lay_direction'] ?? '')), 'VISUAL'),
        array('CENTRE WIRE SIZE (MM)',  $plan['input_wire_dia'] ?? '', 'MICROMETER'),
        array('OUTER WIRE SIZE (MM)',   '', 'MICROMETER'),
        array('GEAR DETAILS',           $cur_mc['gear_chart_code'] ?? '', 'VISUAL'),
        array('PITCH (MM)',             !empty($plan['pitch']) ? $plan['pitch'] . ' mm' : '', 'VERNIER'),
        array('LENGTH (MTR.)',          !empty($plan['target_mtrs']) ? number_format(floatval($plan['target_mtrs']), 0) . ' mtr' : '', 'DIGITAL LENGTH COUNTER'),
        array('LINE SPEED (M/MIN.)',    !empty($plan['line_speed']) ? $plan['line_speed'] . ' m/min' : '', 'DIGITAL LENGTH COUNTER'),
        array('B.L. RANGE (KGS.)',      $plan['breaking_load_req'] ?? '', 'UTM'),
    );
?>
<div class="page" data-mps-key="mci_mps_<?php echo htmlspecialchars($mkey); ?>">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:44px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.5px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:44%;text-align:center;">
                <div style="font-size:16px;font-weight:900;">MACHINE PROGRAMME SHEET</div>
                <div style="font-size:13px;font-weight:800;margin-top:3px;">MACHINE NO : <?php echo htmlspecialchars($cur_mc ? $cur_mc['name'] : '______________'); ?></div>
            </td>
            <td style="width:28%;font-size:10px;line-height:1.5;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>
    <table class="tbl">
        <thead>
            <tr>
                <th style="width:36%;">DESCRIPTION</th>
                <th style="width:34%;">PARAMETERS</th>
                <th style="width:30%;">MEASURING<br>INSTRUMENT</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($params as $pi => $p): ?>
            <tr>
                <td style="font-weight:800;"><?php echo htmlspecialchars($p[0]); ?></td>
                <td contenteditable="true" data-mps-idx="<?php echo $pi; ?>" style="text-align:center;font-weight:700;height:52px;outline:none;"><?php echo htmlspecialchars($p[1]); ?></td>
                <td style="text-align:center;font-weight:700;"><?php echo htmlspecialchars($p[2]); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="sig-row">
        <div>PREPARED BY : _______________________</div>
        <div>APPROVED BY : _______________________</div>
    </div>
</div>
<?php endforeach; ?>

<script>
(function(){
    var pages = document.querySelectorAll('.page[data-mps-key]');
    pages.forEach(function(pg) {
        var key = pg.getAttribute('data-mps-key');
        var cells = pg.querySelectorAll('[data-mps-idx]');
        try {
            var saved = JSON.parse(localStorage.getItem(key) || '{}');
            cells.forEach(function(td) {
                var k = td.getAttribute('data-mps-idx');
                if (saved[k] !== undefined && saved[k] !== '') td.innerHTML = saved[k];
            });
        } catch (e) {}
        cells.forEach(function(td) {
            td.addEventListener('input', function() {
                var data = {};
                cells.forEach(function(c) { data[c.getAttribute('data-mps-idx')] = c.innerHTML; });
                try { localStorage.setItem(key, JSON.stringify(data)); } catch (e) {}
                var st = document.getElementById('mpsStatus');
                if (st) { st.textContent = 'Saved ✓'; setTimeout(function(){ st.textContent = 'Type to Save ✓'; }, 1200); }
            });
        });
    });
    window.mpsClear = function() {
        if (!confirm('Clear custom typed overrides on this view?')) return;
        pages.forEach(function(pg) { try { localStorage.removeItem(pg.getAttribute('data-mps-key')); } catch(e){} });
        location.reload();
    };
})();
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
