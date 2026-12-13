<?php
$comp_name = !empty($company['full_name']) ? trim($company['full_name']) : 'MetalCore Industries';
$sp = !empty($spool) ? $spool : array();
$dec = !empty($sp['qc_decision']) ? $sp['qc_decision'] : 'Pass';
$dec_bg = ($dec === 'Pass') ? '#dcfce7' : (($dec === 'Deviation') ? '#fef3c7' : '#fee2e2');
$dec_fg = ($dec === 'Pass') ? '#15803d' : (($dec === 'Deviation') ? '#b45309' : '#dc2626');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo !empty($sp['coil_no']) ? ('Spool ' . htmlspecialchars($sp['coil_no']) . ' — QC Details') : 'Spool Not Found'; ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; color: #0f172a; padding: 16px; }
        .qr-card {
            max-width: 500px; margin: 0 auto; background: #ffffff;
            border: 1px solid #cbd5e1; border-radius: 14px; overflow: hidden;
            box-shadow: 0 8px 24px rgba(15,23,42,0.08);
        }
        .qr-head {
            background: #ffffff; border-bottom: 2px solid #e37209;
            padding: 16px 18px; display: flex; justify-content: space-between; align-items: center; gap: 10px;
        }
        .qr-comp { font-size: 12px; font-weight: 800; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .qr-spno { font-size: 24px; font-weight: 900; color: #0f172a; margin-top: 2px; }
        .qr-badge {
            padding: 5px 12px; border-radius: 999px; font-size: 12px; font-weight: 800;
            text-transform: uppercase; white-space: nowrap;
        }
        .qr-body { padding: 16px 18px; }
        .qr-prod { font-size: 15px; font-weight: 800; color: #0f172a; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0; }
        .qr-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 14px; }
        .qr-tile { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 9px; padding: 9px 11px; }
        .qr-tile small { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .qr-tile strong { display: block; font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 2px; }
        .qr-meta { font-size: 12px; color: #475569; line-height: 1.6; border-top: 1px solid #e2e8f0; padding-top: 10px; }
        .qr-meta b { color: #0f172a; }
    </style>
</head>
<body>
<div class="qr-card">
    <?php if (empty($sp)) { ?>
        <div class="qr-body" style="text-align:center; padding:40px 20px;">
            <h3>Spool Record Not Found</h3>
            <p style="color:#64748b; margin-top:6px; font-size:13px;">The scanned QR code does not match an active spool test record.</p>
        </div>
    <?php } else { ?>
        <div class="qr-head">
            <div>
                <div class="qr-comp"><?php echo htmlspecialchars($comp_name); ?></div>
                <div class="qr-spno">Spool: <?php echo htmlspecialchars($sp['coil_no']); ?></div>
            </div>
            <span class="qr-badge" style="background:<?php echo $dec_bg; ?>; color:<?php echo $dec_fg; ?>;">QC <?php echo strtoupper(htmlspecialchars($dec)); ?></span>
        </div>
        <div class="qr-body">
            <div class="qr-prod">
                <?php echo htmlspecialchars($sp['product_name']); ?>
                <?php if (!empty($sp['grade_name'])) echo ' &mdash; Grade ' . htmlspecialchars($sp['grade_name']); ?>
                <?php if (!empty($sp['construction'])) echo ' (' . htmlspecialchars($sp['construction']) . ')'; ?>
            </div>

            <div class="qr-grid">
                <div class="qr-tile"><small>Net Weight</small><strong><?php echo number_format(floatval($sp['coil_weight']), 2); ?> Kg</strong></div>
                <div class="qr-tile"><small>Length / Joints</small><strong><?php echo floatval($sp['length_mtr']) > 0 ? number_format(floatval($sp['length_mtr']), 0) . ' m' : '-'; ?> &bull; <?php echo intval($sp['no_of_joints']); ?> Jnt</strong></div>
                <div class="qr-tile"><small>Observed Diameter</small><strong><?php echo number_format(floatval($sp['finish_size']), 3); ?> mm</strong></div>
                <div class="qr-tile"><small>Breaking Load (BL)</small><strong><?php echo number_format(floatval($sp['breaking_load_kn']), 3); ?> kN</strong></div>
                <div class="qr-tile"><small>Tensile Strength (UTS)</small><strong><?php echo number_format(floatval($sp['uts']), 0); ?> MPa</strong></div>
                <div class="qr-tile"><small>Surface Inspection</small><strong><?php echo htmlspecialchars($sp['surface_check'] ?: 'OK'); ?></strong></div>
            </div>

            <div class="qr-meta">
                <div><b>QC Batch No.:</b> <?php echo htmlspecialchars($sp['qc_batch_no']); ?> &bull; <b>Date:</b> <?php echo date('d M Y', strtotime($sp['entry_date'])); ?> (Shift <?php echo htmlspecialchars($sp['shift']); ?>)</div>
                <div><b>Machine:</b> <?php echo htmlspecialchars($sp['mc_name']); ?><?php if (!empty($sp['plan_code'])) echo ' &bull; <b>Plan:</b> ' . htmlspecialchars($sp['plan_code']); ?></div>
                <?php if (!empty($sp['nc_reason'])) { ?>
                    <div style="color:#b45309;"><b>QC Note:</b> <?php echo htmlspecialchars($sp['nc_reason']); ?></div>
                <?php } ?>
                <?php if (intval($sp['dispatch_id']) > 0) { ?>
                    <div style="margin-top:6px; padding:6px 10px; border-radius:7px; background:#eff6ff; color:#1d4ed8;">
                        <b>Dispatched:</b> Invoice #<?php echo htmlspecialchars($sp['dispatch_no']); ?>
                        <?php if (!empty($sp['dispatched_customer'])) echo ' to ' . htmlspecialchars($sp['dispatched_customer']); ?>
                        <?php if (!empty($sp['dispatch_date'])) echo ' (' . date('d M Y', strtotime($sp['dispatch_date'])) . ')'; ?>
                    </div>
                <?php } else { ?>
                    <div style="margin-top:6px; padding:6px 10px; border-radius:7px; background:#f0fdf4; color:#15803d;">
                        <b>Status:</b> Available in Verified FG Stock
                    </div>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</div>
</body>
</html>
