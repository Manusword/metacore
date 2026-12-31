<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-MNT-BD-01';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$from_dt = trim((string)($from ?? ''));
$to_dt   = trim((string)($to ?? ''));
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
$blank_cnt = max(0, 18 - count($list));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Machine Breakdown Complaint Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; }
    .toolbar input[type="date"] { padding: 4px 6px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 5px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    table.tbl tr:nth-child(even) td { background: #f8fafc; }
    .sig-row { margin-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Machine Breakdown Complaint Sheet</strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;">
        <label style="font-size:11px;color:#cbd5e1;">From:</label><input type="date" name="from" value="<?php echo htmlspecialchars($from_dt); ?>">
        <label style="font-size:11px;color:#cbd5e1;">To:</label><input type="date" name="to" value="<?php echo htmlspecialchars($to_dt); ?>">
        <button type="submit">Filter</button>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>
<div class="page">
    <table class="hdr">
        <tr>
            <td style="width:28%;">
                <div style="display:flex;align-items:center;gap:8px;">
                    <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:800;font-size:11px;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:7.8px;color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:48%;text-align:center;">
                <div style="font-size:15px;font-weight:800;letter-spacing:0.4px;">MACHINE BREAKDOWN<br>COMPLAINT SHEET</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <table class="tbl">
        <thead>
            <tr>
                <th style="width:4.5%;">S.NO.</th>
                <th style="width:8%;">DATE</th>
                <th style="width:8.5%;">DEPTT.</th>
                <th style="width:8.5%;">M/C<br>NO.</th>
                <th style="width:17.5%;">COMPLAINT DESCRIPTION</th>
                <th style="width:16%;">ACTION TAKEN</th>
                <th style="width:8%;">REPORTED<br>BY</th>
                <th style="width:7%;">REPORTING<br>TIME</th>
                <th style="width:8%;">ATTENDED<br>BY</th>
                <th style="width:6.5%;">OK<br>TIME</th>
                <th style="width:7.5%;">TOTAL<br>B/DOWN</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($list as $rw):
            $dm = intval($rw['down_min'] ?? 0);
            $d_txt = $dm > 0 ? ($dm >= 60 ? floor($dm/60).'h '.($dm%60).'m' : $dm.' min') : '';
        ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td><?php echo !empty($rw['entry_date']) ? date('d-m-Y', strtotime($rw['entry_date'])) : ''; ?></td>
                <td><?php echo htmlspecialchars((string)$rw['dept_name']); ?></td>
                <td><strong><?php echo htmlspecialchars((string)$rw['mc_no']); ?></strong></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)$rw['problem']); ?></td>
                <td style="text-align:left;"><?php echo htmlspecialchars((string)$rw['action_taken']); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['reported_by']); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['rep_time']); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['attend_by']); ?></td>
                <td><?php echo htmlspecialchars((string)$rw['ok_time']); ?></td>
                <td><strong><?php echo $d_txt; ?></strong></td>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:22px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — MAINTENANCE / PROD.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
