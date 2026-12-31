<?php
$r = is_array($row) ? $row : array();
$c = is_array($comp) ? $comp : array();
$pts = (isset($r['points']) && is_array($r['points'])) ? $r['points'] : array();
$etype = !empty($r['entry_type']) ? $r['entry_type'] : 'Meeting';
$comp_name = !empty($c['full_name']) ? $c['full_name'] : 'MetalCore Industries';
$comp_addr = !empty($c['full_address']) ? $c['full_address'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars($etype . ' #' . ($r['mom_id'] ?? '') . ' - ' . ($r['title'] ?? '')); ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #0f172a; background: #e2e8f0; }
        .bar { background: #0f172a; color: #fff; padding: 10px 18px; display: flex; justify-content: space-between; align-items: center; }
        .bar button { padding: 6px 14px; border-radius: 5px; border: none; font-weight: 700; cursor: pointer; margin-left: 6px; }
        .sheet { width: 210mm; min-height: 270mm; margin: 14px auto; background: #fff; padding: 12mm; box-shadow: 0 4px 16px rgba(0,0,0,0.2); }
        .hdr { border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-end; }
        .hdr-name { font-size: 20px; font-weight: 800; color: #0f172a; }
        .hdr-tag { background: #f1f5f9; color: #0f172a; border: 1.5px solid #0f172a; padding: 4px 12px; font-weight: 800; font-size: 11px; border-radius: 4px; text-transform: uppercase; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { border: 1px solid #cbd5e1; padding: 6px 9px; font-size: 11.5px; }
        table.meta td.k { background: #f8fafc; font-weight: 700; width: 18%; color: #334155; }
        table.pts { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.pts th { background: #e2e8f0; color: #0f172a; padding: 7px 8px; font-size: 11px; text-align: left; border: 1px solid #334155; font-weight: 800; }
        table.pts td { border: 1px solid #cbd5e1; padding: 7px 8px; font-size: 11.5px; vertical-align: top; }
        @media print {
            body { background: #fff; }
            .bar { display: none; }
            .sheet { margin: 0; box-shadow: none; width: 100%; padding: 6mm; }
        }
    </style>
</head>
<body>
<div class="bar">
    <strong><?php echo htmlspecialchars($etype); ?> Action Sheet #<?php echo intval($r['mom_id'] ?? 0); ?></strong>
    <div>
        <button style="background:#16a34a;color:#fff;" onclick="window.print()">🖨 Print / Save PDF</button>
        <button style="background:#334155;color:#fff;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="sheet">
    <div class="hdr">
        <div>
            <div class="hdr-name"><?php echo htmlspecialchars($comp_name); ?></div>
            <?php if ($comp_addr !== ''): ?><div style="font-size:10.5px; color:#475569;"><?php echo nl2br(htmlspecialchars($comp_addr)); ?></div><?php endif; ?>
        </div>
        <div style="text-align:right;">
            <div class="hdr-tag"><?php echo htmlspecialchars($etype); ?> Record #<?php echo intval($r['mom_id'] ?? 0); ?></div>
            <div style="font-size:9.5px; color:#0284c7; font-weight:700; margin-top:4px;">ISO 9001:2015 • Doc No: <?php echo ($etype === 'Audit') ? 'MC-QMS-F-11' : 'MC-QMS-F-12'; ?> | Rev: 00</div>
        </div>
    </div>

    <table class="meta">
        <tr>
            <td class="k">Subject / Title</td>
            <td colspan="3" style="font-weight:800; font-size:13px;"><?php echo htmlspecialchars($r['title'] ?? '-'); ?></td>
        </tr>
        <tr>
            <td class="k">Date</td>
            <td><?php echo (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($r['entry_date'])) : '-'; ?></td>
            <td class="k">Target Date</td>
            <td><?php echo (!empty($r['target_date']) && $r['target_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($r['target_date'])) : '-'; ?></td>
        </tr>
        <tr>
            <td class="k">Department</td>
            <td><?php echo htmlspecialchars($r['department'] ?: '-'); ?></td>
            <td class="k">Owner / Resp</td>
            <td><?php echo htmlspecialchars($r['resp'] ?: '-'); ?></td>
        </tr>
        <?php if (!empty($r['chair_person']) || !empty($r['participants'])): ?>
        <tr>
            <td class="k"><?php echo ($etype === 'Audit') ? 'Auditor' : 'Chairperson'; ?></td>
            <td><?php echo htmlspecialchars($r['chair_person'] ?: '-'); ?></td>
            <td class="k">Participants</td>
            <td><?php echo htmlspecialchars($r['participants'] ?: '-'); ?></td>
        </tr>
        <?php endif; ?>
        <tr>
            <td class="k">Priority</td>
            <td><?php echo htmlspecialchars($r['priority_label'] ?: 'Normal'); ?></td>
            <td class="k">Status</td>
            <td style="font-weight:800;"><?php echo htmlspecialchars($r['status'] ?: 'Pending'); ?></td>
        </tr>
    </table>

    <?php if (!empty($r['review'])): ?>
    <div style="margin-bottom:12px; padding:8px 10px; border:1px solid #cbd5e1; background:#f8fafc;">
        <strong>Summary / Notes:</strong><br><?php echo nl2br(htmlspecialchars($r['review'])); ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($pts)): ?>
    <h3 style="margin:10px 0 4px; font-size:13px; text-transform:uppercase;"><?php echo ($etype === 'Audit') ? 'Audit Findings & Action Points' : 'Discussion Topics & Action Points'; ?></h3>
    <table class="pts">
        <thead>
            <tr>
                <th style="width:34px; text-align:center;">#</th>
                <th>Topic / Observation</th>
                <th>Action Plan / Decision</th>
                <th style="width:110px;">Responsible</th>
                <th style="width:86px; text-align:center;">Target</th>
                <th style="width:82px; text-align:center;">Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($pts as $pt): ?>
            <tr>
                <td style="text-align:center; font-weight:700;"><?php echo intval($pt['point_no']); ?></td>
                <td style="font-weight:700;"><?php echo nl2br(htmlspecialchars($pt['topic'])); ?></td>
                <td><?php echo nl2br(htmlspecialchars($pt['action_plan'] ?: '-')); ?></td>
                <td><?php echo htmlspecialchars($pt['resp_person'] ?: '-'); ?></td>
                <td style="text-align:center;"><?php echo (!empty($pt['target_date']) && $pt['target_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($pt['target_date'])) : '-'; ?></td>
                <td style="text-align:center; font-weight:700;"><?php echo htmlspecialchars($pt['point_status'] ?: 'Pending'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <?php if (!empty($r['action_taken'])): ?>
    <div style="margin-top:12px; padding:8px 10px; border:1px solid #cbd5e1;">
        <strong>Action Taken / Remarks:</strong><br><?php echo nl2br(htmlspecialchars($r['action_taken'])); ?>
    </div>
    <?php endif; ?>

    <div style="margin-top:42px; display:flex; justify-content:space-between; font-size:11px; font-weight:700;">
        <div style="border-top:1px solid #64748b; padding-top:4px; min-width:150px; text-align:center;">Prepared By</div>
        <div style="border-top:1px solid #64748b; padding-top:4px; min-width:150px; text-align:center;">Reviewed / Approved By</div>
    </div>
</div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
