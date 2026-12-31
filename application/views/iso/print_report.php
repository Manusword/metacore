<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars(($doc['doc_no'] ?? 'MC-QMS') . ' — ' . $title); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; font-size: 11px; color: #0f172a; }
    .toolbar {
        background: #0f172a; color: #fff; padding: 8px 16px;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
    }
    .toolbar button {
        background: #e37209; color: #fff; border: none; border-radius: 5px;
        padding: 5px 13px; font-weight: 700; cursor: pointer; font-size: 12px;
    }
    .page {
        width: 297mm; min-height: 210mm; margin: 12px auto; background: #fff;
        padding: 10mm 11mm; box-shadow: 0 4px 18px rgba(0,0,0,0.22);
    }
    .iso-hdr { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    .iso-hdr td, .iso-hdr th { border: 1.5px solid #0f172a; padding: 6px 8px; vertical-align: middle; }
    .data-tbl { width: 100%; border-collapse: collapse; }
    .data-tbl th { background: #e2e8f0; border: 1px solid #334155; padding: 5px 6px; font-size: 10px; text-align: left; font-weight: 800; }
    .data-tbl td { border: 1px solid #475569; padding: 4px 6px; font-size: 10px; vertical-align: top; }
    .data-tbl tbody tr:nth-child(even) td { background: #f8fafc; }
    .sig-tbl { width: 100%; border-collapse: collapse; margin-top: 26px; }
    .sig-tbl td { border: 1px solid #334155; width: 33.3%; padding: 28px 8px 6px; text-align: center; font-weight: 700; font-size: 10.5px; }
    @page { size: A4 landscape; margin: 5mm; }
    @media print {
        body { background: #fff; }
        .toolbar { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; padding: 2mm; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <strong><?php echo htmlspecialchars(($doc['doc_no'] ?? 'MCI-QMS') . ' — ' . $title); ?></strong>
    <div>
        <button type="button" onclick="window.print()">&#128424; Print Controlled Copy (A4 Landscape)</button>
        <button type="button" style="background:#475569;margin-left:6px;" onclick="window.close()">Close</button>
    </div>
</div>
<div class="page">

<!-- Formal ISO 9001:2015 Controlled Document Header Box -->
<table class="iso-hdr">
    <tr>
        <td rowspan="3" style="width:29%;">
            <?php $rep_logo = !empty($company['logo_url']) ? $company['logo_url'] : (!empty($company['logo']) ? base_url(ltrim($company['logo'], '/')) : ''); ?>
            <div style="display:flex;align-items:center;gap:8px;text-align:left;">
                <?php if ($rep_logo !== ''): ?><img src="<?php echo htmlspecialchars($rep_logo); ?>" alt="Logo" style="max-height:42px;max-width:72px;object-fit:contain;flex-shrink:0;" onerror="this.style.display='none'"><?php endif; ?>
                <div style="line-height:1.25;">
                    <div style="font-size:12px; font-weight:bold; letter-spacing:0.4px;"><?php echo htmlspecialchars(strtoupper($company['full_name'] ?? ($company['name'] ?? 'METALCORE INDUSTRIES'))); ?></div>
                    <div style="font-size:8.5px; color:#444; margin-top:2px;">ISO 9001:2015 QMS • CONTROLLED COPY</div>
                </div>
            </div>
        </td>
        <td rowspan="3" style="width:46%; text-align:center;">
            <div style="font-size:14px; font-weight:bold;"><?php echo htmlspecialchars($title); ?></div>
            <div style="font-size:10px; color:#444; margin-top:2px;">Clause Ref: <?php echo htmlspecialchars($doc['clause_ref'] ?? 'ISO 9001:2015'); ?> | Dept: <?php echo htmlspecialchars($doc['department'] ?? 'Quality'); ?></div>
        </td>
        <td style="width:28%; font-size:10px;"><strong>Doc No.:</strong> <?php echo htmlspecialchars($doc['doc_no'] ?? ''); ?></td>
    </tr>
    <tr><td style="font-size:10px;"><strong>Rev No.:</strong> <?php echo htmlspecialchars($doc['rev_no'] ?? '00'); ?> &nbsp;|&nbsp; <strong>Eff. Date:</strong> <?php echo !empty($doc['effective_date']) ? date('d-m-Y', strtotime($doc['effective_date'])) : date('d-m-Y'); ?></td></tr>
    <tr><td style="font-size:10px;"><strong>Print Date:</strong> <?php echo date('d-m-Y h:i A'); ?></td></tr>
</table>

<table class="data-tbl">
<?php if ($type === 'documents'): ?>
    <thead><tr><th>Doc No.</th><th>Document Title</th><th>Type</th><th>Clause</th><th>Dept</th><th>Rev</th><th>Eff. Date</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><strong><?php echo htmlspecialchars($r['doc_no']); ?></strong></td><td><?php echo htmlspecialchars($r['doc_title']); ?></td><td><?php echo htmlspecialchars($r['doc_type']); ?></td><td><?php echo htmlspecialchars($r['clause_ref']); ?></td><td><?php echo htmlspecialchars($r['department']); ?></td><td><?php echo htmlspecialchars($r['rev_no']); ?></td><td><?php echo $r['effective_date'] ? date('d-m-Y', strtotime($r['effective_date'])) : '-'; ?></td><td><?php echo htmlspecialchars($r['status']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'calibration'): ?>
    <thead><tr><th>Code</th><th>Instrument</th><th>Make / Range</th><th>Location</th><th>Calib Date</th><th>Next Due</th><th>Agency / Cert No.</th><th>Result</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo htmlspecialchars($r['equip_code']); ?></td><td><?php echo htmlspecialchars($r['equip_name']); ?></td><td><?php echo htmlspecialchars($r['make_model'].' '.$r['range_lc']); ?></td><td><?php echo htmlspecialchars($r['location']); ?></td><td><?php echo $r['calib_date']?date('d-m-Y',strtotime($r['calib_date'])):'-'; ?></td><td><?php echo $r['next_due_date']?date('d-m-Y',strtotime($r['next_due_date'])):'-'; ?></td><td><?php echo htmlspecialchars($r['agency'].' / '.$r['cert_no']); ?></td><td><?php echo htmlspecialchars($r['result_status']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'suppliers'): ?>
    <thead><tr><th>#</th><th>Supplier</th><th>City</th><th>POs</th><th>Invoices</th><th>Lots Tested</th><th>Rejected</th><th>Qual %</th><th>Fulfill %</th><th>Score</th><th>Grade</th></tr></thead>
    <tbody><?php foreach ($rows as $i => $r): ?><tr><td><?php echo $i+1; ?></td><td><?php echo htmlspecialchars($r['supplier_name']); ?></td><td><?php echo htmlspecialchars($r['city']); ?></td><td><?php echo $r['po_count']; ?></td><td><?php echo $r['inv_count']; ?></td><td><?php echo $r['lots_tested']; ?></td><td><?php echo $r['lots_rejected']; ?></td><td><?php echo $r['quality_pct']; ?>%</td><td><?php echo $r['otd_pct']; ?>%</td><td><?php echo $r['total_score']; ?></td><td><?php echo htmlspecialchars($r['grade']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'audits'): ?>
    <thead><tr><th>No.</th><th>Type</th><th>Date</th><th>Dept/Clause</th><th>Finding Type</th><th>Finding</th><th>Corrective Action</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo htmlspecialchars($r['audit_no']); ?></td><td><?php echo htmlspecialchars($r['record_type']); ?></td><td><?php echo $r['audit_date']?date('d-m-Y',strtotime($r['audit_date'])):'-'; ?></td><td><?php echo htmlspecialchars($r['department'].' / '.$r['clause_ref']); ?></td><td><?php echo htmlspecialchars($r['finding_type']); ?></td><td><?php echo htmlspecialchars($r['finding_text']); ?></td><td><?php echo htmlspecialchars($r['corrective_action']); ?></td><td><?php echo htmlspecialchars($r['status']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'risks'): ?>
    <thead><tr><th>No.</th><th>Process</th><th>Type</th><th>Description</th><th>S×L = RPN</th><th>Mitigation Plan</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo htmlspecialchars($r['risk_no']); ?></td><td><?php echo htmlspecialchars($r['process_area']); ?></td><td><?php echo htmlspecialchars($r['impact_type']); ?></td><td><?php echo htmlspecialchars($r['risk_desc']); ?></td><td><?php echo $r['severity'].'×'.$r['likelihood'].'='.$r['rpn_score']; ?></td><td><?php echo htmlspecialchars($r['mitigation_plan']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'objectives'): ?>
    <thead><tr><th>No.</th><th>Dept</th><th>Quality Objective</th><th>Target</th><th>Actual</th><th>Freq</th><th>Owner</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo htmlspecialchars($r['obj_no']); ?></td><td><?php echo htmlspecialchars($r['department']); ?></td><td><?php echo htmlspecialchars($r['objective_title']); ?></td><td><?php echo htmlspecialchars($r['target_val'].' '.$r['unit']); ?></td><td><?php echo htmlspecialchars($r['actual_val']); ?></td><td><?php echo htmlspecialchars($r['frequency']); ?></td><td><?php echo htmlspecialchars($r['owner_name']); ?></td><td><?php echo htmlspecialchars($r['status']); ?></td></tr><?php endforeach; ?></tbody>
<?php elseif ($type === 'feedback'): ?>
    <thead><tr><th>Date</th><th>Customer</th><th>Quality</th><th>Delivery</th><th>Packing</th><th>Service</th><th>Overall %</th><th>Comments</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo $r['feedback_date']?date('d-m-Y',strtotime($r['feedback_date'])):'-'; ?></td><td><?php echo htmlspecialchars($r['customer_name']); ?></td><td><?php echo $r['quality_score']; ?>/5</td><td><?php echo $r['delivery_score']; ?>/5</td><td><?php echo $r['packing_score']; ?>/5</td><td><?php echo $r['service_score']; ?>/5</td><td><?php echo $r['overall_pct']; ?>%</td><td><?php echo htmlspecialchars($r['comments']); ?></td></tr><?php endforeach; ?></tbody>
<?php else: ?>
    <thead><tr><th>Date</th><th>Topic</th><th>Type</th><th>Trainer</th><th>Attendees</th><th>Count</th><th>Effectiveness</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?><tr><td><?php echo $r['training_date']?date('d-m-Y',strtotime($r['training_date'])):'-'; ?></td><td><?php echo htmlspecialchars($r['topic']); ?></td><td><?php echo htmlspecialchars($r['training_type']); ?></td><td><?php echo htmlspecialchars($r['trainer_name']); ?></td><td><?php echo htmlspecialchars($r['attendees']); ?></td><td><?php echo intval($r['attendee_count']); ?></td><td><?php echo htmlspecialchars($r['effectiveness']); ?></td></tr><?php endforeach; ?></tbody>
<?php endif; ?>
</table>

<table class="sig-tbl">
    <tr>
        <td>Prepared By</td>
        <td>Reviewed By (QMR)</td>
        <td>Approved By (MD / Director)</td>
    </tr>
</table>
</div>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
