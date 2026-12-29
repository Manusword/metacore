<?php
$c  = $company ?? array();
$w  = $ww ?? array();
$cname = $c['company_name'] ?? $c['name'] ?? 'METALCORE INDUSTRIES';
$caddr = $c['address'] ?? '';
$st_lbl = strtoupper($st ?? 'GENERAL');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>5-Why Analysis Sheet (MCI-QMS-WWA-01)</title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 0; padding: 14px; background: #f3f4f6; font-size: 12px; }
    .sheet {
        max-width: 210mm; min-height: 272mm; margin: 0 auto; background: #fff;
        border: 1.5px solid #1e293b; padding: 14px 16px; display: flex; flex-direction: column;
    }
    .no-print { max-width: 210mm; margin: 0 auto 10px; display: flex; justify-content: space-between; align-items: center; }
    .btn { padding: 6px 14px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; font-weight: 700; cursor: pointer; font-size: 12px; }
    .btn-p { background: #e37209; color: #fff; border-color: #e37209; }
    .hdr { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1e293b; padding-bottom: 8px; margin-bottom: 10px; }
    .hdr h2 { margin: 0; font-size: 17px; letter-spacing: .3px; }
    .hdr .sub { font-size: 10.5px; color: #475569; margin-top: 2px; }
    .docbox { border: 1px solid #1e293b; font-size: 10.5px; border-collapse: collapse; }
    .docbox td { border: 1px solid #94a3b8; padding: 2px 7px; }
    .meta { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .meta td { border: 1px solid #94a3b8; padding: 5px 8px; font-size: 11.5px; }
    .meta td.lbl { background: #f1f5f9; font-weight: 700; width: 17%; }
    .prob-box { border: 1.5px solid #dc2626; background: #fef2f2; border-radius: 6px; padding: 8px 10px; margin-bottom: 10px; }
    .prob-box .plbl { font-size: 10px; font-weight: 800; color: #b91c1c; text-transform: uppercase; letter-spacing: .4px; }
    .prob-box .ptxt { font-size: 13px; font-weight: 700; margin-top: 2px; }
    .why-row { border: 1px solid #cbd5e1; border-left: 4px solid #e37209; border-radius: 5px; padding: 6px 10px; margin-bottom: 4px; min-height: 38px; }
    .why-lbl { font-size: 10px; font-weight: 800; color: #c2410c; text-transform: uppercase; }
    .why-txt { font-size: 12px; margin-top: 2px; white-space: pre-wrap; }
    .arrow { text-align: center; font-size: 13px; color: #64748b; line-height: 1; margin: 1px 0 3px; }
    .rc-box { border: 1.5px solid #16a34a; background: #f0fdf4; border-radius: 6px; padding: 8px 10px; margin-top: 8px; }
    .rc-box .rlbl { font-size: 10px; font-weight: 800; color: #15803d; text-transform: uppercase; }
    .cm-box { border: 1.5px solid #0284c7; background: #f0f9ff; border-radius: 6px; padding: 8px 10px; margin-top: 8px; }
    .cm-box .clbl { font-size: 10px; font-weight: 800; color: #0369a1; text-transform: uppercase; }
    .signs { margin-top: auto; padding-top: 22px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; text-align: center; }
    .sign-line { border-top: 1px solid #334155; padding-top: 4px; font-size: 11px; font-weight: 700; }
    @media print {
        body { background: #fff; padding: 0; }
        .no-print { display: none !important; }
        .sheet { border: 1.5px solid #000; min-height: 270mm; }
    }
</style>
</head>
<body>
<div class="no-print">
    <strong>ISO 9001:2015 — Why-Why Analysis Sheet (MCI-QMS-WWA-01)</strong>
    <div style="display:flex; gap:8px;">
        <button class="btn btn-p" onclick="window.print()">🖨 Print A4</button>
        <button class="btn" onclick="window.close()">Close</button>
    </div>
</div>

<div class="sheet">
    <div class="hdr">
        <div>
            <h2><?php echo htmlspecialchars($cname); ?></h2>
            <?php if ($caddr): ?><div class="sub"><?php echo htmlspecialchars($caddr); ?></div><?php endif; ?>
            <div style="margin-top:5px; font-size:14px; font-weight:800; color:#e37209;">WHY-WHY (5-WHY) ROOT CAUSE ANALYSIS SHEET</div>
        </div>
        <table class="docbox">
            <tr><td><b>Doc No.</b></td><td>MCI-QMS-WWA-01</td></tr>
            <tr><td><b>Rev / Date</b></td><td>00 / <?php echo date('d-m-Y'); ?></td></tr>
            <tr><td><b>Ref. Source</b></td><td><?php echo htmlspecialchars($st_lbl . ' #' . intval($sid ?? 0)); ?></td></tr>
        </table>
    </div>

    <table class="meta">
        <tr>
            <td class="lbl">Analysis Date</td><td><?php echo !empty($w['entry_date']) ? date('d-m-Y', strtotime($w['entry_date'])) : date('d-m-Y'); ?></td>
            <td class="lbl">Department</td><td><?php echo htmlspecialchars($w['dept'] ?? 'Quality'); ?></td>
        </tr>
        <tr>
            <td class="lbl">Machine / Item</td><td><?php echo htmlspecialchars($w['mc_or_item'] ?? '-'); ?></td>
            <td class="lbl">Status</td><td><strong><?php echo htmlspecialchars($w['status'] ?? 'Open'); ?></strong></td>
        </tr>
    </table>

    <div class="prob-box">
        <div class="plbl">Problem Statement / Defect / Breakdown</div>
        <div class="ptxt"><?php echo htmlspecialchars($w['problem_title'] ?? '—'); ?></div>
    </div>

    <?php for ($i = 1; $i <= 5; $i++): ?>
        <div class="why-row">
            <div class="why-lbl">Why <?php echo $i; ?>?</div>
            <div class="why-txt"><?php echo htmlspecialchars($w['why' . $i] ?? ''); ?></div>
        </div>
        <?php if ($i < 5): ?><div class="arrow">▼</div><?php endif; ?>
    <?php endfor; ?>

    <div class="rc-box">
        <div class="rlbl">Verified Root Cause</div>
        <div class="why-txt" style="font-weight:700;"><?php echo htmlspecialchars($w['root_cause'] ?? '—'); ?></div>
    </div>

    <div class="cm-box">
        <div class="clbl">Permanent Countermeasure / Preventive Action (CAPA)</div>
        <div class="why-txt"><?php echo htmlspecialchars($w['countermeasure'] ?? '—'); ?></div>
        <div style="margin-top:6px; font-size:11px; color:#334155;">
            <b>Responsibility:</b> <?php echo htmlspecialchars($w['responsibility'] ?? '—'); ?> &nbsp;|&nbsp;
            <b>Target Date:</b> <?php echo !empty($w['target_date']) ? date('d-m-Y', strtotime($w['target_date'])) : '—'; ?>
        </div>
    </div>

    <div class="signs">
        <div><div style="height:28px;"></div><div class="sign-line">Prepared By (<?php echo htmlspecialchars($w['updated_by'] ?? 'QA / Maint.'); ?>)</div></div>
        <div><div style="height:28px;"></div><div class="sign-line">Reviewed By (Production / QC)</div></div>
        <div><div style="height:28px;"></div><div class="sign-line">Approved By (For <?php echo htmlspecialchars($cname); ?>)</div></div>
    </div>
</div>
</body>
</html>
