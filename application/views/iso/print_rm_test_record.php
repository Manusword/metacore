<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-QCF-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$qc_list = (isset($list) && is_array($list)) ? $list : array();
$h       = (isset($hdr) && is_array($hdr)) ? $hdr : array();
$c_rows  = (isset($coils) && is_array($coils)) ? $coils : array();
$sel_id  = intval($qc_id ?? 0);
$blank_cnt = max(0, 22 - count($c_rows));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Raw Material Test Record'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10.5px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 210mm; min-height: 297mm; margin: 10px auto; background: #fff; padding: 11mm 12mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #111; padding: 5px 7px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 8px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 4.5px 6px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 700; }
    .lbl { background: #f8fafc; font-weight: 700; text-align: left !important; }
    .sig-row { margin-top: 20px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 40%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    .inst { border: 1px solid #222; background: #f8fafc; padding: 5px 8px; font-size: 10px; margin-top: 12px; text-align: center; font-weight: 600; }
    @page { size: A4 portrait; margin: 0; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Raw Material Test Record</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <select name="qc_id" onchange="this.form.submit()">
            <option value="0">— Blank Printable Form —</option>
            <?php foreach ($qc_list as $q): ?>
                <option value="<?php echo intval($q['id']); ?>" <?php if (intval($q['id']) === $sel_id) echo 'selected'; ?>>
                    <?php echo htmlspecialchars(($q['qc_batch_no'] ?: '#'.$q['id']) . ' — ' . $q['supplier_name'] . ' (' . $q['invoice_no'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:30%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:42%;text-align:center;">
                <div style="font-size:15.5px;font-weight:800;">RAW MATERIAL<br>TEST RECORD</div>
            </td>
            <td style="width:28%;font-size:9.5px;line-height:1.45;">
                <strong>Format No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <tr>
            <td class="lbl" style="width:22%;">Received Date</td>
            <td style="width:28%;"><?php echo !empty($h['entry_date']) ? date('d-m-Y', strtotime($h['entry_date'])) : ''; ?></td>
            <td class="lbl" style="width:24%;">Specification T.S.</td>
            <td style="width:26%;"></td>
        </tr>
        <tr>
            <td class="lbl">No. of Coils / Spools</td>
            <td><?php echo !empty($c_rows) ? count($c_rows) : ''; ?></td>
            <td class="lbl">Specification Zinc Coating</td>
            <td></td>
        </tr>
        <tr>
            <td class="lbl">Net Weight</td>
            <td><?php echo htmlspecialchars((string)($h['total_wt'] ?? '')); ?></td>
            <td class="lbl">Lot No.</td>
            <td><?php echo htmlspecialchars((string)($h['qc_batch_no'] ?? '')); ?></td>
        </tr>
        <tr>
            <td class="lbl" rowspan="2">Supplier Name</td>
            <td rowspan="2" style="text-align:left;"><?php echo htmlspecialchars((string)($h['supplier_name'] ?? '')); ?></td>
            <td class="lbl">Material Grade</td>
            <td><?php echo htmlspecialchars((string)($h['grade_name'] ?? '')); ?></td>
        </tr>
        <tr>
            <td class="lbl">Inspection Date</td>
            <td><?php echo !empty($h['entry_date']) ? date('d-m-Y', strtotime($h['entry_date'])) : ''; ?></td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:8%;">S.No.</th>
                <th style="width:16%;">Sample / Coil No.</th>
                <th style="width:18%;">Wire Size (mm)</th>
                <th style="width:20%;">Breaking Load (kgs)</th>
                <th style="width:20%;">Tensile Strength (kg/mm²)</th>
                <th style="width:18%;">Zinc Coating (g/m²)</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($c_rows as $cr): ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td><?php echo htmlspecialchars((string)($cr['coil_no'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($cr['obs_dia'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($cr['obs_bl'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($cr['obs_uts'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($cr['obs_zinc'] ?? '')); ?></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">Prepared By : Prod. Inch. / QC</div>
        <div class="sig-box">Approved By : M.R. / QMR</div>
    </div>
    <div class="inst">
        Measuring Instruments : &nbsp;(1) U.T.M. Machine &nbsp;&nbsp; (2) Micrometer &nbsp;&nbsp; (3) Weighing Scale
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
