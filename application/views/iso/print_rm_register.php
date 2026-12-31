<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-STR-02';
$rev_no = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$days   = intval($reg['days'] ?? 30);
$m_cur  = intval($reg['month'] ?? date('n'));
$y_cur  = intval($reg['year'] ?? date('Y'));
$lbl    = $reg['label'] ?? date('M-Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — RM Issue & Receive Register (' . $lbl . ')'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #e2e8f0; font-family: Arial, Helvetica, sans-serif; font-size: 11px; color: #111; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 14px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .toolbar select, .toolbar button { padding: 5px 10px; border-radius: 5px; font-size: 11.5px; font-weight: 700; }
    .toolbar button { background: #334155; color: #fff; border: none; cursor: pointer; }
    .toolbar button.active { background: #0284c7; }
    .toolbar button.print-btn { background: #e37209; }
    .sheet { margin: 12px; background: #fff; padding: 12px 14px; box-shadow: 0 3px 14px rgba(0,0,0,0.18); border-radius: 6px; overflow-x: auto; }
    .title-bar { text-align: center; font-weight: 800; font-size: 14px; border: 1.5px solid #111; padding: 6px; background: #f8fafc; margin-bottom: 6px; }
    table.xl { width: 100%; border-collapse: collapse; font-size: 10.5px; }
    table.xl th, table.xl td { border: 1px solid #333; padding: 4px 5px; text-align: center; white-space: nowrap; }
    table.xl th { background: #ddd9c3; font-weight: 700; }
    table.xl td.l { text-align: left; }
    .bg-rec { background: #f2dcdb !important; }
    .bg-iss { background: #fcd5b5 !important; }
    .bg-bls { background: #8eb4e3 !important; }
    .tab-pane { display: none; }
    .tab-pane.active { display: block; }
    .foot { font-size: 10px; font-weight: 700; margin-top: 8px; color: #334155; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .sheet { margin: 0; box-shadow: none; padding: 4px; } }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — RM Register</strong>
        <button id="tSum" class="active" onclick="showTab('sum','tSum')">1. RM BLS QTY IN STORE</button>
        <button id="tRec" onclick="showTab('rec','tRec')">2. RM Received (01–<?php echo $days; ?>)</button>
        <button id="tIss" onclick="showTab('iss','tIss')">3. Issue Qty (01–<?php echo $days; ?>)</button>
    </div>
    <form method="get" style="display:flex; gap:6px; align-items:center; flex-wrap:wrap;">
        <select name="month"><?php for($m=1;$m<=12;$m++): ?><option value="<?php echo $m; ?>" <?php if($m===$m_cur) echo 'selected'; ?>><?php echo date('F', mktime(0,0,0,$m,1)); ?></option><?php endfor; ?></select>
        <select name="year"><?php for($y=date('Y');$y>=2023;$y--): ?><option value="<?php echo $y; ?>" <?php if($y===$y_cur) echo 'selected'; ?>><?php echo $y; ?></option><?php endfor; ?></select>
        <button type="submit" style="background:#0284c7;">Load</button>
        <button type="button" class="print-btn" onclick="window.print()">🖨 Print</button>
        <button type="button" onclick="window.close()">Close</button>
    </form>
</div>

<div class="sheet">
    <div class="title-bar" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:6px 10px;">
        <div style="display:flex;align-items:center;gap:8px;text-align:left;">
            <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:36px;max-width:65px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
            <div>
                <div style="font-size:12.5px;font-weight:800;line-height:1.2;"><?php echo htmlspecialchars($comp_name); ?></div>
                <div style="font-size:9px;font-weight:600;color:#475569;">Doc: <?php echo htmlspecialchars($doc_no); ?> | Rev: <?php echo htmlspecialchars($rev_no); ?></div>
            </div>
        </div>
        <div style="text-align:right;font-size:13px;font-weight:800;">
            RAW MATERIAL ISSUE REGISTER &amp; STOCK RM &nbsp;—&nbsp; MONTH: <?php echo htmlspecialchars($lbl); ?>
        </div>
    </div>

    <!-- TAB 1: SUMMARY (RM BLS QTY IN STORE) -->
    <div id="pane_sum" class="tab-pane active">
        <table class="xl">
            <thead>
                <tr>
                    <th>SIZE IN MM</th>
                    <th>GRADE</th>
                    <th>OP Qty (KGS)</th>
                    <th class="bg-rec">Material Received Qty (KGS)</th>
                    <th>Total QTY (KGS)</th>
                    <th class="bg-iss">Issue Qty (KGS)</th>
                    <th>Supplied %</th>
                    <th class="bg-bls">Bls Qty In Store (KGS)</th>
                </tr>
            </thead>
            <tbody>
            <?php $t_op=0; $t_rec=0; $t_tot=0; $t_iss=0; $t_bls=0;
            if (empty($reg['summary'])): ?>
                <tr><td colspan="8" style="padding:18px; color:#64748b;">No RM Received or Issued entries in <?php echo htmlspecialchars($lbl); ?>.</td></tr>
            <?php else: foreach ($reg['summary'] as $s):
                $tot = $s['op_kg'] + $s['rec_kg'];
                $bls = $tot - $s['iss_kg'];
                $pct = ($tot > 0) ? round(($s['iss_kg'] / $tot) * 100, 2) : 0;
                $t_op += $s['op_kg']; $t_rec += $s['rec_kg']; $t_tot += $tot; $t_iss += $s['iss_kg']; $t_bls += $bls;
            ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($s['size']); ?></strong></td>
                    <td><?php echo htmlspecialchars($s['grade']); ?></td>
                    <td><?php echo number_format($s['op_kg'], 2); ?></td>
                    <td class="bg-rec"><strong><?php echo number_format($s['rec_kg'], 2); ?></strong></td>
                    <td><?php echo number_format($tot, 2); ?></td>
                    <td class="bg-iss"><strong><?php echo number_format($s['iss_kg'], 2); ?></strong></td>
                    <td><?php echo $tot > 0 ? ($pct . '%') : '-'; ?></td>
                    <td class="bg-bls"><strong><?php echo number_format($bls, 2); ?></strong></td>
                </tr>
            <?php endforeach; endif; ?>
                <tr style="font-weight:800; background:#f8fafc;">
                    <td colspan="2">TOTAL</td>
                    <td><?php echo number_format($t_op, 2); ?></td>
                    <td><?php echo number_format($t_rec, 2); ?></td>
                    <td><?php echo number_format($t_tot, 2); ?></td>
                    <td><?php echo number_format($t_iss, 2); ?></td>
                    <td><?php echo $t_tot > 0 ? (round(($t_iss/$t_tot)*100,2).'%') : '-'; ?></td>
                    <td><?php echo number_format($t_bls, 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- TAB 2: RM RECEIVED DATE-WISE (01 to 31) -->
    <div id="pane_rec" class="tab-pane">
        <table class="xl">
            <thead>
                <tr>
                    <th rowspan="2">Party Name</th><th rowspan="2">SIZE</th><th rowspan="2">GRADE</th>
                    <?php for($d=1;$d<=$days;$d++): ?><th colspan="2"><?php echo sprintf('%02d', $d); ?></th><?php endfor; ?>
                    <th rowspan="2">Total Qty (Kg)</th><th rowspan="2">Total Bobbin</th>
                </tr>
                <tr><?php for($d=1;$d<=$days;$d++): ?><th>Kg</th><th>Bb</th><?php endfor; ?></tr>
            </thead>
            <tbody>
            <?php if (empty($reg['received'])): ?>
                <tr><td colspan="<?php echo 5 + $days*2; ?>" style="padding:18px; color:#64748b;">No RM Received entries in <?php echo htmlspecialchars($lbl); ?>.</td></tr>
            <?php else: foreach ($reg['received'] as $r): ?>
                <tr>
                    <td class="l"><strong><?php echo htmlspecialchars($r['party']); ?></strong></td>
                    <td><?php echo htmlspecialchars($r['size']); ?></td>
                    <td><?php echo htmlspecialchars($r['grade']); ?></td>
                    <?php for($d=1;$d<=$days;$d++): $dv = $r['days'][$d] ?? null; ?>
                        <td><?php echo $dv && $dv['kg']>0 ? number_format($dv['kg'],0) : ''; ?></td>
                        <td><?php echo $dv && $dv['bb']>0 ? intval($dv['bb']) : ''; ?></td>
                    <?php endfor; ?>
                    <td><strong><?php echo number_format($r['tot_kg'], 1); ?></strong></td>
                    <td><strong><?php echo intval($r['tot_bb']); ?></strong></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- TAB 3: ISSUE QTY DATE-WISE (01 to 31) -->
    <div id="pane_iss" class="tab-pane">
        <table class="xl">
            <thead>
                <tr>
                    <th rowspan="2">SIZE</th><th rowspan="2">GRADE</th>
                    <?php for($d=1;$d<=$days;$d++): ?><th colspan="2"><?php echo sprintf('%02d', $d); ?></th><?php endfor; ?>
                    <th rowspan="2">Total Issued (Kg)</th><th rowspan="2">Total Bobbin</th>
                </tr>
                <tr><?php for($d=1;$d<=$days;$d++): ?><th>Kg</th><th>Bb</th><?php endfor; ?></tr>
            </thead>
            <tbody>
            <?php if (empty($reg['issued'])): ?>
                <tr><td colspan="<?php echo 4 + $days*2; ?>" style="padding:18px; color:#64748b;">No RM Issued entries in <?php echo htmlspecialchars($lbl); ?>.</td></tr>
            <?php else: foreach ($reg['issued'] as $r): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($r['size']); ?></strong></td>
                    <td><?php echo htmlspecialchars($r['grade']); ?></td>
                    <?php for($d=1;$d<=$days;$d++): $dv = $r['days'][$d] ?? null; ?>
                        <td><?php echo $dv && $dv['kg']>0 ? number_format($dv['kg'],0) : ''; ?></td>
                        <td><?php echo $dv && $dv['bb']>0 ? intval($dv['bb']) : ''; ?></td>
                    <?php endfor; ?>
                    <td><strong><?php echo number_format($r['tot_kg'], 1); ?></strong></td>
                    <td><strong><?php echo intval($r['tot_bb']); ?></strong></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="foot"><?php echo htmlspecialchars($doc_no); ?>, REV.NO.: <?php echo htmlspecialchars($rev_no); ?> &nbsp;|&nbsp; EFF. DATE: <?php echo htmlspecialchars($eff_dt); ?> &nbsp;|&nbsp; ISO 9001:2015 CONTROLLED REGISTER</div>
</div>

<script>
function showTab(key, btnId) {
    ['sum','rec','iss'].forEach(function(k){ document.getElementById('pane_'+k).classList.remove('active'); });
    ['tSum','tRec','tIss'].forEach(function(b){ document.getElementById(b).classList.remove('active'); });
    document.getElementById('pane_'+key).classList.add('active');
    document.getElementById(btnId).classList.add('active');
}
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
