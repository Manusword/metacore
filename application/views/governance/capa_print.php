<?php defined('BASEPATH') OR exit('No direct script access allowed');
$comp      = (isset($company) && is_array($company)) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['short_name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo']) ? ((stripos($comp['logo'], 'http') === 0) ? $comp['logo'] : base_url(ltrim($comp['logo'], '/'))) : '';
$comp_addr = trim((string)($comp['full_address'] ?? ($comp['address'] ?? '')));
$comp_gst  = trim((string)($comp['gstno'] ?? ''));
$comp_mob  = trim((string)($comp['mob1'] ?? ($comp['phone'] ?? '')));
$comp_mail = trim((string)($comp['email'] ?? ''));

$c         = (isset($c) && is_array($c)) ? $c : array();
$all_capas = (isset($all_capas) && is_array($all_capas)) ? $all_capas : array();
$whywhy    = (isset($whywhy) && is_array($whywhy)) ? $whywhy : array();
$fishbone  = (isset($fishbone) && is_array($fishbone)) ? $fishbone : array();
$is_blank  = !empty($is_blank) || empty($c);
$cur_id    = intval($c['id'] ?? 0);

$capa_no   = $is_blank ? '________________' : (string)($c['capa_no'] ?? ('CAPA-' . $cur_id));
$c_date    = (!$is_blank && !empty($c['complaint_date']) && $c['complaint_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($c['complaint_date'])) : ($is_blank ? '____ / ____ / ______' : '—');
$t_date    = (!$is_blank && !empty($c['target_close_date']) && $c['target_close_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($c['target_close_date'])) : ($is_blank ? '____ / ____ / ______' : '—');
$a_date    = (!$is_blank && !empty($c['actual_close_date']) && $c['actual_close_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($c['actual_close_date'])) : ($is_blank ? '____ / ____ / ______' : 'Open');
$status    = $is_blank ? 'Open / Closed' : (string)($c['status'] ?? 'Open');
$severity  = $is_blank ? 'Critical / Major / Minor' : (string)($c['severity'] ?? 'Major');
$sev_cls   = ($severity === 'Critical') ? 'pill-red' : (($severity === 'Major') ? 'pill-amber' : 'pill-green');
$st_cls    = ($status === 'Closed') ? 'pill-green' : 'pill-amber';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>MC-QMS-F-07 — 8D CAPA Report <?php echo !$is_blank ? ('(' . htmlspecialchars($capa_no) . ')') : '(Blank Format)'; ?></title>
<style>
    @page { size: A4 portrait; margin: 7mm; }
    * { box-sizing: border-box; }
    body {
        margin: 0; padding: 0; background: #cbd5e1;
        font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; font-size: 11px; line-height: 1.42;
    }
    .toolbar {
        background: #0f172a; color: #fff; padding: 8px 16px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        position: sticky; top: 0; z-index: 100;
    }
    .toolbar select {
        padding: 4px 8px; border-radius: 5px; border: 1px solid #475569;
        background: #1e293b; color: #fff; font-size: 11.5px; max-width: 280px;
    }
    .toolbar button, .toolbar a.tbtn {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px;
        text-decoration: none; display: inline-flex; align-items: center; gap: 4px;
    }
    .toolbar a.tbtn.sec, .toolbar button.sec { background: #475569; }
    .toolbar a.tbtn.info { background: #0284c7; }

    .page {
        width: 210mm; min-height: 290mm; margin: 10px auto 24px; background: #fff;
        padding: 9mm 10mm 10mm; box-shadow: 0 6px 24px rgba(15,23,42,0.22);
        display: flex; flex-direction: column;
    }
    table.hdr { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    table.hdr td { border: 1.2px solid #1e293b; padding: 6px 8px; vertical-align: middle; }

    .sec-bar {
        font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px;
        color: #0f172a; background: #f1f5f9; border: 1px solid #94a3b8; border-left: 4px solid #e37209;
        padding: 4px 8px; margin: 8px 0 0; display: flex; justify-content: space-between; align-items: center;
    }
    table.info-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-bottom: 4px; }
    table.info-tbl th {
        background: #f8fafc; color: #334155; font-weight: 700; text-align: left;
        border: 1px solid #94a3b8; padding: 5px 7px; width: 16%; white-space: nowrap;
    }
    table.info-tbl td {
        border: 1px solid #94a3b8; padding: 5px 7px; color: #0f172a; background: #fff;
    }

    table.d8-tbl { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 8px; }
    table.d8-tbl th {
        background: #f8fafc; color: #0f172a; font-weight: 800; text-align: left;
        border: 1px solid #64748b; padding: 6px 8px; font-size: 10.5px; text-transform: uppercase;
    }
    table.d8-tbl td {
        border: 1px solid #64748b; padding: 7px 9px; vertical-align: top; color: #0f172a;
    }
    .d-tag {
        display: inline-block; width: 32px; text-align: center; font-weight: 900; font-size: 10.5px;
        background: #fff7ed; color: #c2410c; border: 1px solid #fdba74; border-radius: 4px; padding: 2px 4px;
    }
    .d-title { font-weight: 800; color: #0f172a; font-size: 11px; margin-bottom: 2px; }
    .d-body { color: #1e293b; min-height: <?php echo $is_blank ? '34px' : '22px'; ?>; }

    .pill { display: inline-block; padding: 1px 7px; border-radius: 999px; font-size: 9.5px; font-weight: 800; border: 1px solid transparent; }
    .pill-green { background: #f0fdf4; color: #15803d; border-color: #86efac; }
    .pill-amber { background: #fffbeb; color: #b45309; border-color: #fcd34d; }
    .pill-red   { background: #fef2f2; color: #b91c1c; border-color: #fca5a5; }

    .sub-box {
        margin-top: 6px; padding: 5px 8px; border-radius: 4px;
        background: #f8fafc; border: 1px dashed #94a3b8; font-size: 10px; line-height: 1.45;
    }
    .signs {
        margin-top: auto; padding-top: 26px;
        display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; text-align: center;
    }
    .sign-box { border-top: 1px solid #334155; padding-top: 4px; font-size: 10px; }
    .sign-box b { display: block; color: #0f172a; }
    .sign-box span { color: #475569; font-size: 9.5px; }

    .foot-note {
        margin-top: 10px; padding-top: 5px; border-top: 1px dashed #cbd5e1;
        display: flex; justify-content: space-between; font-size: 9px; color: #64748b;
    }

    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; min-height: 282mm; padding: 2mm; }
    }
</style>
</head>
<body>

<div class="toolbar">
    <strong style="font-size:12.5px;">MC-QMS-F-07 — ISO 8D Corrective &amp; Preventive Action (CAPA) Report</strong>
    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
        <select onchange="if(this.value==='0'){window.location.href='<?php echo base_url('index.php/Governance/capa_print/0'); ?>';}else{window.location.href='<?php echo base_url('index.php/Governance/capa_print/'); ?>'+this.value;}">
            <option value="0" <?php echo $is_blank ? 'selected' : ''; ?>>— Blank 8D CAPA Sheet —</option>
            <?php foreach ($all_capas as $ac): ?>
                <option value="<?php echo intval($ac['id']); ?>" <?php echo ($cur_id === intval($ac['id'])) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($ac['capa_no'] . ' — ' . ($ac['customer_name'] ?: 'Customer') . ' (' . $ac['status'] . ')'); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <a href="<?php echo base_url('index.php/Governance/capa_print/0'); ?>" class="tbtn sec">Blank</a>
        <?php if ($cur_id > 0): ?>
            <a href="<?php echo base_url('index.php/Whywhy/print_sheet/capa/' . $cur_id); ?>" target="_blank" class="tbtn info">5-Why Sheet</a>
            <a href="<?php echo base_url('index.php/Whywhy/fishbone_print/' . $cur_id); ?>" target="_blank" class="tbtn info">6M Fishbone</a>
        <?php endif; ?>
        <button type="button" onclick="window.print()">&#128424; Print A4</button>
        <button type="button" class="sec" onclick="window.close()">Close</button>
    </div>
</div>

<div class="page">
    <!-- Standard ISO 9001 3-Column Header -->
    <table class="hdr">
        <tr>
            <td style="width:31%;">
                <div style="display:flex; align-items:center; gap:8px;">
                    <?php if ($comp_logo !== ''): ?>
                        <img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px; max-width:74px; object-fit:contain; flex-shrink:0;" onerror="this.style.display='none'">
                    <?php endif; ?>
                    <div style="line-height:1.25;">
                        <div style="font-weight:900; font-size:11px; color:#0f172a;"><?php echo htmlspecialchars($comp_name); ?></div>
                        <?php if ($comp_addr !== ''): ?><div style="font-size:8.2px; color:#475569;"><?php echo htmlspecialchars($comp_addr); ?></div><?php endif; ?>
                        <?php if ($comp_gst !== ''): ?><div style="font-size:8.2px; color:#334155;"><b>GSTIN:</b> <?php echo htmlspecialchars($comp_gst); ?></div><?php endif; ?>
                    </div>
                </div>
            </td>
            <td style="width:45%; text-align:center;">
                <div style="font-size:13.5px; font-weight:900; color:#0f172a; letter-spacing:0.2px;">8D CORRECTIVE &amp; PREVENTIVE ACTION (CAPA)</div>
                <div style="font-size:9px; color:#475569; margin-top:2px;">Customer Complaint Investigation &amp; Closure Report (ISO 9001:2015 • Clause 10.2)</div>
            </td>
            <td style="width:24%; font-size:9px; line-height:1.5;">
                <strong>FORMAT NO.:</strong> MC-QMS-F-07<br>
                <strong>REV. NO.:</strong> 00<br>
                <strong>CAPA NO.:</strong> <?php echo htmlspecialchars($capa_no); ?><br>
                <strong>DATE:</strong> <?php echo htmlspecialchars($c_date); ?>
            </td>
        </tr>
    </table>

    <!-- D1: Complaint, Customer & Affected Material Details -->
    <div class="sec-bar">
        <span>D1: Customer Complaint, Team &amp; Affected Material Details</span>
        <span>
            <span class="pill <?php echo $sev_cls; ?>">Severity: <?php echo htmlspecialchars($severity); ?></span>
            &nbsp;
            <span class="pill <?php echo $st_cls; ?>">Status: <?php echo htmlspecialchars($status); ?></span>
        </span>
    </div>
    <table class="info-tbl">
        <tr>
            <th>Customer Name</th>
            <td style="width:34%;"><b><?php echo htmlspecialchars($is_blank ? '' : ($c['customer_name'] ?? '—')); ?></b></td>
            <th>Dispatch Invoice No.</th>
            <td style="width:34%;"><?php echo htmlspecialchars($is_blank ? '' : ($c['invoice_no'] ?: '—')); ?></td>
        </tr>
        <tr>
            <th>Product &amp; Grade</th>
            <td><b><?php echo htmlspecialchars($is_blank ? '' : (trim(($c['product_name'] ?? '') . (!empty($c['grade_name']) ? (' (' . $c['grade_name'] . ')') : '')) ?: '—')); ?></b></td>
            <th>Spool / Batch Ref.</th>
            <td><?php echo htmlspecialchars($is_blank ? '' : ($c['spool_batch_no'] ?: '—')); ?></td>
        </tr>
        <tr>
            <th>Defect Category</th>
            <td><?php echo htmlspecialchars($is_blank ? '' : ($c['defect_category'] ?: '—')); ?></td>
            <th>Affected Qty (Kg)</th>
            <td><b><?php echo $is_blank ? '' : (number_format(floatval($c['affected_qty_kg'] ?? 0), 2) . ' Kg'); ?></b></td>
        </tr>
        <tr>
            <th>CAPA Owner / Team</th>
            <td><?php echo htmlspecialchars($is_blank ? '' : ($c['owner_name'] ?: '—')); ?></td>
            <th>Target / Closure Date</th>
            <td>Target: <b><?php echo htmlspecialchars($t_date); ?></b> &nbsp;|&nbsp; Closed: <b><?php echo htmlspecialchars($a_date); ?></b></td>
        </tr>
    </table>

    <!-- D2 to D8 Structured Disciplines Table -->
    <table class="d8-tbl">
        <thead>
            <tr>
                <th style="width:52px; text-align:center;">Step</th>
                <th style="width:24%;">8D Discipline</th>
                <th>Investigation Findings, Containment, Root Cause &amp; Verified Actions</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D2</span></td>
                <td><div class="d-title">Problem Description</div><div style="font-size:9.5px; color:#64748b;">What, Where, When &amp; Extent of Defect</div></td>
                <td><div class="d-body"><?php echo $is_blank ? '' : nl2br(htmlspecialchars($c['d2_problem_desc'] ?: '—')); ?></div></td>
            </tr>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D3</span></td>
                <td><div class="d-title">Interim Containment</div><div style="font-size:9.5px; color:#64748b;">Quarantine, Sorting &amp; Customer Protection</div></td>
                <td><div class="d-body"><?php echo $is_blank ? '' : nl2br(htmlspecialchars($c['d3_containment'] ?: '—')); ?></div></td>
            </tr>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D4</span></td>
                <td><div class="d-title">Root Cause Analysis</div><div style="font-size:9.5px; color:#64748b;">5-Why &amp; 6M Fishbone Investigation</div></td>
                <td>
                    <div class="d-body"><?php echo $is_blank ? '' : nl2br(htmlspecialchars($c['d4_root_cause'] ?: '—')); ?></div>
                    <?php if (!empty($whywhy)): ?>
                        <div class="sub-box">
                            <b>Linked 5-Why Analysis:</b>
                            <?php
                            $wlist = array();
                            for ($wi = 1; $wi <= 5; $wi++) {
                                $wv = trim((string)($whywhy['why' . $wi] ?? ''));
                                if ($wv !== '') $wlist[] = '<b>W' . $wi . ':</b> ' . htmlspecialchars($wv);
                            }
                            echo implode(' &rarr; ', $wlist);
                            if (!empty($whywhy['root_cause'])) echo '<br><b>Verified Root Cause:</b> ' . htmlspecialchars($whywhy['root_cause']);
                            ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($fishbone['suspected_root'])): ?>
                        <div class="sub-box">
                            <b>Linked 6M Fishbone Suspected Cause:</b> <?php echo htmlspecialchars($fishbone['suspected_root']); ?>
                        </div>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D5</span></td>
                <td><div class="d-title">Permanent Corrective Action</div><div style="font-size:9.5px; color:#64748b;">Machine / Process / RM / QC Permanent Fix</div></td>
                <td><div class="d-body"><?php echo $is_blank ? '' : nl2br(htmlspecialchars($c['d5_corrective_action'] ?: '—')); ?></div></td>
            </tr>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D6/D7</span></td>
                <td><div class="d-title">Preventive Action &amp; System Update</div><div style="font-size:9.5px; color:#64748b;">SOP, Control Plan, FMEA &amp; Training Update</div></td>
                <td><div class="d-body"><?php echo $is_blank ? '' : nl2br(htmlspecialchars($c['d6_preventive_action'] ?: '—')); ?></div></td>
            </tr>
            <tr>
                <td style="text-align:center;"><span class="d-tag">D8</span></td>
                <td><div class="d-title">Verification &amp; Closure</div><div style="font-size:9.5px; color:#64748b;">Effectiveness Check &amp; Team Recognition</div></td>
                <td>
                    <div class="d-body">
                        <?php if (!$is_blank): ?>
                            <b>Closure Status:</b> <?php echo htmlspecialchars($status); ?>
                            &nbsp;|&nbsp; <b>Actual Close Date:</b> <?php echo htmlspecialchars($a_date); ?>
                            <?php if ($status === 'Closed'): ?>
                                <br>Effectiveness verified on subsequent production &amp; QC lots; zero recurrence observed.
                            <?php else: ?>
                                <br>Verification pending closure by Quality Assurance Head.
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>

    <!-- 3-Column Sign-Off Footer -->
    <div class="signs">
        <div class="sign-box">
            <b>Prepared By (CAPA Owner)</b>
            <span><?php echo htmlspecialchars($is_blank ? 'Name & Sign' : ($c['owner_name'] ?: 'QC Engineer')); ?></span>
        </div>
        <div class="sign-box">
            <b>Reviewed By (Production / Engg.)</b>
            <span>Signature &amp; Date</span>
        </div>
        <div class="sign-box">
            <b>Approved &amp; Closed By (QA Head)</b>
            <span>Signature &amp; Stamp</span>
        </div>
    </div>

    <div class="foot-note">
        <span><?php echo htmlspecialchars($comp_name); ?><?php echo $comp_mob ? (' • ' . htmlspecialchars($comp_mob)) : ''; ?><?php echo $comp_mail ? (' • ' . htmlspecialchars($comp_mail)) : ''; ?></span>
        <span>Controlled ISO 9001:2015 QMS Record • Printed: <?php echo date('d-m-Y h:i A'); ?></span>
    </div>
</div>

<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
