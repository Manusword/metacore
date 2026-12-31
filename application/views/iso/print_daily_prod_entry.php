<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-PROD-DPE-05';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$sel_dt  = trim((string)($prod_date ?? date('Y-m-d')));
$sel_sh  = trim((string)($shift ?? ''));
$mode    = trim((string)($mode ?? 'machines')); // 'machines' | 'blank' | 'single'
$sel_mid = intval($sel_mc_id ?? 0);
$all_mcs = (isset($all_machines) && is_array($all_machines)) ? $all_machines : ((isset($machines) && is_array($machines)) ? $machines : array());
$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$by_mc   = (isset($entries_by_mc) && is_array($entries_by_mc)) ? $entries_by_mc : array();

$rows = array();
$tot_tgt_mtr = 0; $tot_act_mtr = 0; $tot_act_kg = 0; $tot_bob = 0; $tot_scr = 0;
$used_mc_ids = array();
if (($mode === 'machines' || $mode === 'single') && !empty($mc_list)) {
    foreach ($mc_list as $m) {
        $mid = intval($m['mc_id']);
        $used_mc_ids[$mid] = true;
        if (!empty($by_mc[$mid])) {
            foreach ($by_mc[$mid] as $e) {
                $tot_tgt_mtr += floatval($e['target_mtrs'] ?? 0);
                $tot_act_mtr += floatval($e['qty_in_meter'] ?? 0);
                $tot_act_kg  += floatval($e['total_qty'] ?? 0);
                $tot_bob     += intval($e['no_of_spools'] ?? 0);
                $tot_scr     += floatval($e['scrap_qty'] ?? 0);
                $rows[] = array('mc_name' => (string)($m['name'] ?? ''), 'entry' => $e);
            }
        } else {
            $rows[] = array('mc_name' => (string)($m['name'] ?? ''), 'entry' => null);
        }
    }
    // Any entries for machines not in filtered list
    foreach ($by_mc as $mid => $elist) {
        if (!empty($used_mc_ids[$mid])) continue;
        foreach ($elist as $e) {
            $tot_tgt_mtr += floatval($e['target_mtrs'] ?? 0);
            $tot_act_mtr += floatval($e['qty_in_meter'] ?? 0);
            $tot_act_kg  += floatval($e['total_qty'] ?? 0);
            $tot_bob     += intval($e['no_of_spools'] ?? 0);
            $tot_scr     += floatval($e['scrap_qty'] ?? 0);
            $rows[] = array('mc_name' => 'M/C #' . $mid, 'entry' => $e);
        }
    }
    $rows[] = array('mc_name' => '', 'entry' => null);
    $rows[] = array('mc_name' => '', 'entry' => null);
} else {
    for ($k = 0; $k < 18; $k++) {
        $rows[] = array('mc_name' => '', 'entry' => null);
    }
}
?>
<!DOCTYPE html>
<html lang="hi">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Daily Machine-Wise Production Entry Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; color: #0f172a; font-size: 9.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar form { display: flex; align-items: center; gap: 7px; margin: 0; flex-wrap: wrap; }
    .toolbar input[type="date"], .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 13px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page {
        width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff;
        padding: 8mm 9mm 9mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #1e293b; padding: 5px 8px; vertical-align: middle; }
    .meta-strip {
        display: grid; grid-template-columns: 1fr 1fr 1.4fr 1.2fr; gap: 8px;
        border: 1px solid #334155; background: #f8fafc; padding: 5px 9px; margin-bottom: 6px;
        font-size: 10px; font-weight: 700;
    }
    .meta-strip span.line { display: inline-block; min-width: 90px; border-bottom: 1px dotted #475569; height: 12px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 8.6px; }
    table.tbl th, table.tbl td { border: 1px solid #334155; padding: 3px 3px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; color: #0f172a; font-weight: 800; line-height: 1.2; font-size: 8.2px; }
    table.tbl tbody tr td { height: 26px; }
    table.tbl tbody tr:nth-child(even) td { background: #fcfcfd; }
    .mc-cell { text-align: left !important; font-weight: 700; padding-left: 5px !important; white-space: nowrap; }
    table.tbl tfoot td { background: #f1f5f9; font-weight: 800; height: 24px; border-top: 2px solid #475569; }
    .note-box { margin-top: 6px; border: 1px solid #cbd5e1; background: #fffbeb; padding: 4px 8px; font-size: 8.8px; line-height: 1.35; color: #334155; }
    .sig-row { margin-top: auto; padding-top: 20px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; color: #0f172a; }
    .sig-box { width: 28%; border-top: 1px solid #334155; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 4mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 202mm; padding: 3mm 4mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Daily Machine-Wise Production Entry Sheet (Supervisor Print Form)</strong>
    <form method="get" action="">
        <label style="font-size:11px;color:#cbd5e1;">Date:</label>
        <input type="date" name="prod_date" value="<?php echo htmlspecialchars($sel_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">Shift:</label>
        <select name="shift" onchange="this.form.submit()">
            <option value="" <?php if ($sel_sh === '') echo 'selected'; ?>>All / Blank</option>
            <option value="A" <?php if ($sel_sh === 'A') echo 'selected'; ?>>Shift A</option>
            <option value="B" <?php if ($sel_sh === 'B') echo 'selected'; ?>>Shift B</option>
        </select>
        <select id="dpe_mc_sel" onchange="onDpeMcChange(this.value)">
            <option value="blank" <?php if ($mode === 'blank') echo 'selected'; ?>>-- Blank Sheet (Handwrite) --</option>
            <option value="machines" <?php if ($mode === 'machines') echo 'selected'; ?>>-- All Machines (<?php echo count($all_mcs); ?>) --</option>
            <?php foreach ($all_mcs as $am): $amid = intval($am['mc_id']); ?>
                <option value="mc_<?php echo $amid; ?>" <?php if ($mode === 'single' && $sel_mid === $amid) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($am['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="mode" id="dpe_mode_inp" value="<?php echo htmlspecialchars($mode); ?>">
        <input type="hidden" name="mc_id" id="dpe_mc_id_inp" value="<?php echo intval($sel_mid); ?>">
        <button type="submit">Apply</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<script>
function onDpeMcChange(v) {
    var mInp = document.getElementById('dpe_mode_inp');
    var idInp = document.getElementById('dpe_mc_id_inp');
    if (v === 'blank' || v === 'machines') {
        mInp.value = v;
        idInp.value = '0';
    } else if (v.indexOf('mc_') === 0) {
        mInp.value = 'single';
        idInp.value = v.replace('mc_', '');
    }
    mInp.form.submit();
}
</script>

<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:27%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:38px;max-width:68px;object-fit:contain;border-radius:5px;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.2;">
                        <div style="font-weight:800;font-size:10.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.6px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:49%;text-align:center;">
                <div style="font-size:15px;font-weight:800;letter-spacing:0.3px;">DAILY MACHINE-WISE PRODUCTION ENTRY SHEET</div>
                <div style="font-size:9px;color:#475569;">दैनिक मशीनवार उत्पादन प्रपत्र — Supervisor Shift Log (Wire Rope &amp; Strand)</div>
            </td>
            <td style="width:24%;font-size:8.8px;line-height:1.4;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REV. NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFF. DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="meta-strip">
        <div>Date (दिनांक): <strong><?php echo $sel_dt !== '' ? date('d-m-Y', strtotime($sel_dt)) : '__________'; ?></strong></div>
        <div>Shift (शिफ्ट): <?php echo $sel_sh !== '' ? ('<strong>' . htmlspecialchars($sel_sh) . '</strong>') : '&#9744; A &nbsp; &#9744; B'; ?></div>
        <div>Supervisor Name: <span class="line" style="min-width:130px;"></span></div>
        <div>Prod. Incharge: <span class="line" style="min-width:110px;"></span></div>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:2.5%;">#</th>
                <th style="width:10.5%;">M/C No.<br>(मशीन नं.)</th>
                <th style="width:9%;">Operator<br>(ऑपरेटर)</th>
                <th style="width:5%;">Size<br>(mm)</th>
                <th style="width:7%;">Cons.<br>(1x19/7x7)</th>
                <th style="width:5.5%;">Grade<br>(SS/GI)</th>
                <th style="width:9%;">RM Wire /<br>Lot No.</th>
                <th style="width:6%;">RPM /<br>Pitch</th>
                <th style="width:6.5%;">Target<br>(Mtr / Kg)</th>
                <th style="width:6.5%;">Actual<br>(Mtr)</th>
                <th style="width:6%;">Actual<br>(Kg)</th>
                <th style="width:4.5%;">Bobbins<br>/ Spool</th>
                <th style="width:4.5%;">Scrap<br>(Kg)</th>
                <th style="width:9%;">Downtime /<br>Reason</th>
                <th style="width:8.5%;">Remarks<br>(टिप्पणी)</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($rows as $r): $e = $r['entry'] ?? null; ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td class="mc-cell"><?php echo htmlspecialchars($r['mc_name']); ?></td>
                <td><?php echo $e ? htmlspecialchars((string)($e['operator_name'] ?? '')) : ''; ?></td>
                <td><?php echo $e ? htmlspecialchars((string)($e['size'] ?? '')) : ''; ?></td>
                <td><?php echo $e ? htmlspecialchars((string)($e['construction'] ?? '')) : ''; ?></td>
                <td><?php echo $e ? htmlspecialchars((string)($e['material_grade'] ?? '')) : ''; ?></td>
                <td><?php echo $e ? htmlspecialchars((string)($e['input_wire_dia'] ?? '')) : ''; ?></td>
                <td><?php echo ($e && (floatval($e['mc_speed'] ?? 0) > 0 || floatval($e['pitch'] ?? 0) > 0)) ? htmlspecialchars(round(floatval($e['mc_speed'] ?? 0)) . ' / ' . floatval($e['pitch'] ?? 0)) : ''; ?></td>
                <td><?php echo ($e && floatval($e['target_mtrs'] ?? 0) > 0) ? number_format(floatval($e['target_mtrs'])) : ''; ?></td>
                <td><strong><?php echo ($e && floatval($e['qty_in_meter'] ?? 0) > 0) ? number_format(floatval($e['qty_in_meter'])) : ''; ?></strong></td>
                <td><strong><?php echo ($e && floatval($e['total_qty'] ?? 0) > 0) ? number_format(floatval($e['total_qty']), 2) : ''; ?></strong></td>
                <td><?php echo ($e && intval($e['no_of_spools'] ?? 0) > 0) ? intval($e['no_of_spools']) : ''; ?></td>
                <td><?php echo ($e && floatval($e['scrap_qty'] ?? 0) > 0) ? number_format(floatval($e['scrap_qty']), 2) : ''; ?></td>
                <td style="text-align:left;font-size:7.6px;"><?php echo $e ? htmlspecialchars(trim((floatval($e['down_time'] ?? 0) > 0 ? ($e['down_time'] . 'm ') : '') . (string)($e['down_reason'] ?? ''))) : ''; ?></td>
                <td style="text-align:left;font-size:7.6px;"><?php echo $e ? htmlspecialchars((string)($e['remarks'] ?? '')) : ''; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" style="text-align:right;padding-right:8px;">SHIFT TOTAL (कुल योग) :</td>
                <td><?php echo $tot_tgt_mtr > 0 ? number_format($tot_tgt_mtr) : ''; ?></td>
                <td><?php echo $tot_act_mtr > 0 ? number_format($tot_act_mtr) : ''; ?></td>
                <td><?php echo $tot_act_kg > 0 ? number_format($tot_act_kg, 2) : ''; ?></td>
                <td><?php echo $tot_bob > 0 ? $tot_bob : ''; ?></td>
                <td><?php echo $tot_scr > 0 ? number_format($tot_scr, 2) : ''; ?></td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
    </table>

    <div class="note-box">
        <strong>निर्देश (Instructions):</strong> सुपरवाइज़र हर शिफ्ट के अंत में प्रत्येक मशीन का वास्तविक उत्पादन (मीटर / किग्रा), बॉबिन/स्पूल संख्या, स्क्रैप वजन एवं डाउनटाइम का कारण साफ-साफ भरकर ERP में एंट्री हेतु प्रोडक्शन ऑफिस में जमा करें।
    </div>

    <div class="sig-row">
        <div class="sig-box">SUPERVISOR SIGNATURE<br><small style="font-weight:500;color:#64748b;">सुपरवाइज़र हस्ताक्षर</small></div>
        <div class="sig-box">PRODUCTION INCHARGE<br><small style="font-weight:500;color:#64748b;">प्रोडक्शन इंचार्ज</small></div>
        <div class="sig-box">VERIFIED BY — QA / M.R.<br><small style="font-weight:500;color:#64748b;">सत्यापन (गुणवत्ता / प्रबंधन प्रतिनिधि)</small></div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
