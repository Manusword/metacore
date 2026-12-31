<?php
$comp = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : (!empty($comp['logo']) ? base_url(ltrim($comp['logo'], '/')) : '');
$doc_no  = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-POL-002';
$rev_no  = isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00';
$eff_dt  = !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y');
$list    = (isset($rows) && is_array($rows)) ? $rows : array();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Quality Objectives'); ?></title>
<style>
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: Georgia, 'Times New Roman', serif;
        color: #111111; font-size: 13px; line-height: 1.5;
    }
    .toolbar {
        font-family: 'Segoe UI', Arial, sans-serif;
        background: #0f172a; color: #fff; padding: 9px 18px;
        display: flex; align-items: center; justify-content: space-between;
    }
    .toolbar button, .toolbar a {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 6px 14px; font-weight: 700; cursor: pointer; font-size: 12px; text-decoration: none;
    }
    .page {
        width: 210mm; min-height: 297mm; margin: 14px auto;
        background: #ffffff; padding: 20mm 18mm 18mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
    }
    .doc-title {
        text-align: center;
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 28px; font-weight: 800; letter-spacing: 0.6px;
        color: #000000; margin: 0 0 8px;
    }
    .title-rule {
        border: none; border-top: 2px solid #4a86b8; margin: 0 0 14px;
    }
    .comp-block {
        text-align: center; margin-bottom: 28px; font-size: 13px; line-height: 1.55;
    }
    .comp-block .cname { font-weight: 700; font-size: 14px; letter-spacing: 0.4px; }
    .sec-head {
        font-family: 'Segoe UI', Arial, sans-serif;
        font-size: 15px; font-weight: 700; color: #000; margin: 0 0 6px;
    }
    .intro-txt { margin: 0 0 14px; font-size: 13px; color: #111; }
    table.qo-tbl {
        width: 100%; border-collapse: collapse; margin: 0 0 22px; font-size: 13px;
    }
    table.qo-tbl th, table.qo-tbl td {
        border: 1px solid #222; padding: 7px 9px; text-align: left; vertical-align: middle;
    }
    table.qo-tbl th { font-weight: 700; background: #ffffff; }
    .note-txt { margin: 0 0 56px; font-size: 13px; color: #111; }
    table.sig-tbl {
        width: 100%; border-collapse: collapse; font-size: 13px;
    }
    table.sig-tbl td {
        border: 1px solid #222; width: 33.33%; padding: 5px 8px; vertical-align: top;
    }
    table.sig-tbl .sig-lbl { font-weight: 600; height: 26px; }
    table.sig-tbl .sig-val { height: 42px; vertical-align: bottom; padding-bottom: 6px; }
    @page { size: A4 portrait; margin: 0; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; padding: 18mm 18mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <span><strong><?php echo htmlspecialchars($doc_no); ?> — Quality Objectives</strong> (Exact A4 QMS Format)</span>
    <div style="display:flex; gap:8px;">
        <a href="<?php echo base_url('index.php/Welcome/home?Iso/risk_objectives'); ?>" style="background:#334155;">✏ Edit Objectives</a>
        <button onclick="window.print()">🖨 Print A4</button>
        <button style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <div class="comp-block" style="display:flex;align-items:center;justify-content:space-between;gap:16px;text-align:left;margin-bottom:14px;">
        <div style="display:flex;align-items:center;gap:14px;">
            <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:58px;max-width:100px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
            <div>
                <div class="cname" style="font-size:15.5px;"><?php echo htmlspecialchars($comp_name); ?></div>
                <?php if (!empty($comp['full_address'])): ?><div style="font-size:10px;color:#475569;"><?php echo htmlspecialchars($comp['full_address']); ?></div><?php endif; ?>
            </div>
        </div>
        <div style="text-align:right;font-size:11px;line-height:1.45;flex-shrink:0;">
            <div><strong>Document No.:</strong> <?php echo htmlspecialchars($doc_no); ?></div>
            <div><strong>Revision No.:</strong> <?php echo htmlspecialchars($rev_no); ?></div>
            <div><strong>Effective Date:</strong> <?php echo htmlspecialchars($eff_dt); ?></div>
        </div>
    </div>
    <hr class="title-rule">
    <h1 class="doc-title" style="margin-bottom:22px;">QUALITY OBJECTIVES</h1>

    <div class="sec-head">Quality Objectives</div>
    <p class="intro-txt">
        The following Quality Objectives have been established to support the Quality Policy and continual improvement of the Quality Management System in accordance with ISO 9001:2015.
    </p>

    <table class="qo-tbl">
        <thead>
            <tr>
                <th style="width:9%;">S. No.</th>
                <th style="width:39%;">Quality Objective</th>
                <th style="width:26%;">Target</th>
                <th style="width:26%;">Monitoring Method</th>
            </tr>
        </thead>
        <tbody>
        <?php $sn = 1; foreach ($list as $r):
            $tgt = trim((string)($r['target_val'] ?? '') . ' ' . (string)($r['unit'] ?? ''));
            $mon = trim((string)($r['monitoring_method'] ?? ''));
            if ($mon === '') $mon = trim((string)($r['frequency'] ?? 'Review'));
        ?>
            <tr>
                <td><?php echo $sn++; ?></td>
                <td><?php echo htmlspecialchars((string)($r['objective_title'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars($tgt); ?></td>
                <td><?php echo htmlspecialchars($mon); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p class="note-txt">
        These Quality Objectives shall be reviewed periodically during Management Review Meetings and updated whenever necessary.
    </p>

    <table class="sig-tbl">
        <tr>
            <td class="sig-lbl">Prepared By</td>
            <td class="sig-lbl">Reviewed By</td>
            <td class="sig-lbl">Approved By</td>
        </tr>
        <tr>
            <td class="sig-val">QMS Coordinator</td>
            <td class="sig-val">Head — Quality &amp; Operations</td>
            <td class="sig-val">Managing Director</td>
        </tr>
    </table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
