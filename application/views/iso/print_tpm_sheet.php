<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$comp_addr = trim((string)($comp['full_address'] ?? ''));
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-MNT-TPM-02';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$mc_list = (isset($machines) && is_array($machines)) ? $machines : array();
$sel_mc  = trim((string)($mc_no ?? '__blank__'));
$pages   = (isset($tpm_pages) && is_array($tpm_pages) && !empty($tpm_pages))
    ? $tpm_pages
    : array(array('mc_name' => '', 'rows' => array()));

$fmt_tpm = function($st) {
    $s = strtoupper(trim((string)$st));
    if ($s === 'OK')  return '<span style="color:#15803d;font-weight:900;">&#10003; OK</span>';
    if ($s === 'NG')  return '<span style="color:#b91c1c;font-weight:900;">&#10007; NG</span>';
    if ($s === 'OFF') return '<span style="color:#64748b;font-weight:700;">&mdash; OFF</span>';
    return '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Total Productive Maintenance (TPM) Sheet'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #111; font-size: 10px; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 100; }
    .toolbar select { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11.5px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 12px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page { width: 297mm; min-height: 210mm; margin: 10px auto; background: #fff; padding: 10mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22); page-break-after: always; }
    .page:last-of-type { page-break-after: auto; }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    table.hdr td { border: 1px solid #111; padding: 6px 8px; vertical-align: middle; }
    .meta { display: flex; justify-content: space-between; background: #f8fafc; border: 1px solid #111; padding: 5px 10px; font-weight: 800; font-size: 11px; margin-bottom: 6px; }
    table.tbl { width: 100%; border-collapse: collapse; font-size: 9.8px; }
    table.tbl th, table.tbl td { border: 1px solid #222; padding: 5px 4px; text-align: center; vertical-align: middle; }
    table.tbl th { background: #e2e8f0; font-weight: 800; }
    .sig-row { margin-top: 22px; display: flex; justify-content: space-between; font-size: 10.5px; font-weight: 700; }
    .sig-box { width: 32%; border-top: 1px solid #111; padding-top: 4px; text-align: center; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print { body { background: #fff; } .toolbar { display: none !important; } .page { margin: 0; box-shadow: none; width: 100%; min-height: auto; padding: 2mm; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars($doc_no); ?> — Total Productive Maintenance (TPM) Sheet<?php echo count($pages) > 1 ? (' (' . count($pages) . ' Machine Sheets)') : ''; ?></strong>
    <form method="get" style="display:flex;gap:6px;align-items:center;margin:0;flex-wrap:wrap;">
        <a href="<?php echo site_url('Iso/daily_shopfloor_entry'); ?>" target="_blank" rel="noopener"
           style="background:#16a34a; color:#fff; text-decoration:none; border-radius:5px; padding:5px 11px; font-weight:800; font-size:11.5px;">
            &#9889; Date-Wise All-Machine Entry &#8599;
        </a>
        <select name="mc_no" onchange="this.form.submit()">
            <option value="__blank__" <?php if ($sel_mc === '__blank__' || $sel_mc === '') echo 'selected'; ?>>— Blank Sheet (Handwrite) —</option>
            <option value="ALL" <?php if (strcasecmp($sel_mc, 'ALL') === 0) echo 'selected'; ?>>— All Machines (<?php echo count($mc_list); ?> Sheets) —</option>
            <?php foreach ($mc_list as $m): ?>
                <option value="<?php echo htmlspecialchars($m['name']); ?>" <?php if ($m['name'] === $sel_mc) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($m['name']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="button" onclick="window.print()">&#128424; Print A4 Landscape</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </form>
</div>

<?php foreach ($pages as $pg):
    $disp_mc   = trim((string)($pg['mc_name'] ?? ''));
    $trows     = (isset($pg['rows']) && is_array($pg['rows'])) ? $pg['rows'] : array();
    $blank_cnt = max(0, 18 - count($trows));
?>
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
                <div style="font-size:15px;font-weight:800;letter-spacing:0.4px;">TOTAL PRODUCTIVE MAINTENANCE (TPM) SHEET</div>
            </td>
            <td style="width:24%;font-size:9.5px;line-height:1.45;">
                <strong>FORMAT NO.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
                <strong>REVISION NO.:</strong> <?php echo htmlspecialchars($rev_no); ?><br>
                <strong>EFFECTIVE DATE:</strong> <?php echo htmlspecialchars($eff_dt); ?>
            </td>
        </tr>
    </table>

    <div class="meta">
        <span>FREQUENCY : 15 DAYS</span>
        <span>MACHINE NO. : <?php echo htmlspecialchars($disp_mc !== '' ? $disp_mc : '____________________________'); ?></span>
    </div>

    <table class="tbl">
        <thead>
            <tr>
                <th rowspan="2" style="width:9.5%;">DATE</th>
                <th colspan="4">BRAKE SYSTEM</th>
                <th rowspan="2" style="width:9%;">CLUTCH<br>PAD</th>
                <th rowspan="2" style="width:8%;">BELTS</th>
                <th rowspan="2" style="width:9.5%;">KILLING<br>ROLL</th>
                <th rowspan="2" style="width:9.5%;">BUSH &amp;<br>PULLY</th>
                <th rowspan="2" style="width:9.5%;">GHULA<br>GREASING</th>
                <th rowspan="2" style="width:9%;">GEAR<br>SETTING</th>
            </tr>
            <tr>
                <th style="width:9%;">BRAKE<br>TIME</th>
                <th style="width:9.5%;">WIRE BRAKE<br>SYSTEM</th>
                <th style="width:8.5%;">SOL.<br>VALVE</th>
                <th style="width:9%;">BRAKE<br>SHOE</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($trows as $tr): $its = $tr['items'] ?? array(); ?>
            <tr>
                <td style="height:24px;font-weight:700;"><?php echo !empty($tr['check_date']) ? date('d-m-Y', strtotime($tr['check_date'])) : ''; ?></td>
                <?php for ($ti = 1; $ti <= 10; $ti++): ?>
                    <td><?php echo $fmt_tpm($its[$ti] ?? ''); ?></td>
                <?php endfor; ?>
            </tr>
        <?php endforeach; ?>
        <?php for ($k = 0; $k < $blank_cnt; $k++): ?>
            <tr><td style="height:24px;">&nbsp;</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
        <?php endfor; ?>
        </tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">PREPARED BY — PROD. INCH.</div>
        <div class="sig-box">APPROVED BY — M.R. / QMR</div>
    </div>
</div>
<?php endforeach; ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
