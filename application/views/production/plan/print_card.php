<!DOCTYPE html>
<html>
<head>
    <title>Operator Job Card - <?php echo htmlspecialchars(isset($machine['name']) ? $machine['name'] : ''); ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 18px; color: #111; background: #fff; font-size: 12px; }
        .header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 20px; }
        .header .sub { font-size: 12px; color: #444; margin-top: 3px; }
        .mc-meta { display: flex; gap: 18px; flex-wrap: wrap; background: #f4f4f5; border: 1px solid #ccc; padding: 8px 12px; margin-bottom: 14px; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #333; padding: 7px 8px; text-align: center; vertical-align: middle; }
        th { background-color: #ececec; font-weight: bold; font-size: 11px; text-transform: uppercase; }
        .text-left { text-align: left; }
        .demand { font-size: 11.5px; text-align: left; background-color: #fafafa; padding: 7px 10px; }
        .sign-row { display: flex; justify-content: space-between; margin-top: 36px; padding-top: 8px; }
        .sign-box { width: 28%; border-top: 1px solid #333; text-align: center; padding-top: 5px; font-size: 11px; font-weight: bold; }
        @media print { .no-print { display: none; } body { padding: 8px; } }
    </style>
</head>
<body>
    <div class="no-print" style="text-align:right; margin-bottom:10px;">
        <button onclick="window.print()" style="padding:6px 16px; background:#e37209; color:#fff; border:none; border-radius:4px; cursor:pointer; font-weight:bold;">Print Job Card</button>
    </div>

    <div class="header">
        <div>
            <h1>ROPE &amp; STRAND OPERATOR JOB CARD</h1>
            <div class="sub">Machine: <strong><?php echo htmlspecialchars(isset($machine['name']) ? $machine['name'] : ''); ?></strong>
                <?php if (!empty($machine['type'])) echo ' (' . htmlspecialchars($machine['type']) . ')'; ?>
            </div>
        </div>
        <div style="text-align:right; font-size:11px; color:#444;">
            Printed: <?php echo date('d-m-Y h:i A'); ?><br>
            Process Stage: <strong><?php echo htmlspecialchars(isset($machine['process_stage']) ? $machine['process_stage'] : ''); ?></strong>
        </div>
    </div>

    <div class="mc-meta">
        <div><strong>Bobbins:</strong> <?php echo !empty($machine['no_of_bobbins']) ? (int)$machine['no_of_bobbins'] : '-'; ?></div>
        <div><strong>Pay-off:</strong> <?php echo !empty($machine['payoff_bobbin_size']) ? htmlspecialchars($machine['payoff_bobbin_size']) : '-'; ?></div>
        <div><strong>Take-up:</strong> <?php echo !empty($machine['takeup_bobbin_size']) ? htmlspecialchars($machine['takeup_bobbin_size']) : '-'; ?></div>
        <div><strong>Constructions:</strong> <?php echo !empty($machine['supported_constructions']) ? htmlspecialchars($machine['supported_constructions']) : '-'; ?></div>
        <div><strong>Material:</strong> <?php echo !empty($machine['material_supported']) ? htmlspecialchars($machine['material_supported']) : 'SS / GI'; ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:65px;">Queue</th>
                <th class="text-left">Strand / Rope Spec &amp; Operation</th>
                <th>Input Wire / WT/m</th>
                <th>RPM / Pitch / Line Spd</th>
                <th>M/C Cap / 100% Shift</th>
                <th>QC (B.L / UTS)</th>
                <th>Packing</th>
                <th>Qty (Mtrs / Kg)</th>
                <th>Est. Finish</th>
                <th>Client / PO</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($plans)) { ?>
                <tr><td colspan="10" style="padding:20px; color:#666;">No active jobs scheduled on this machine.</td></tr>
            <?php } else {
                $idx = 1;
                foreach ($plans as $p) {
                    $t = floatval($p['target_qty']);
                    $pr = floatval($p['produced_qty']);
                    $rem = max(0, $t - $pr);
                    $spec = !empty($p['spec_label']) ? $p['spec_label'] : trim($p['in_name'] . ' -> ' . $p['out_name']);
                    $dia_mm = (!empty($p['min_size']) && !empty($p['max_size'])) ? ($p['size'] . ' mm (' . $p['min_size'] . '–' . $p['max_size'] . ')') : (!empty($p['size']) ? $p['size'] . ' mm' : '-');
            ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($p['plan_code'] ? $p['plan_code'] : 'P' . $p['plan_id']); ?></strong><br><small>Q<?php echo $idx; ?> | Shift <?php echo htmlspecialchars(!empty($p['plan_shift']) ? $p['plan_shift'] : 'A+B'); ?></small></td>
                    <td class="text-left">
                        <strong><?php echo htmlspecialchars($spec); ?></strong><br>
                        <small>Op: <?php echo htmlspecialchars(!empty($p['operation']) ? $p['operation'] : 'Finish'); ?> | Dia: <?php echo htmlspecialchars($dia_mm); ?></small>
                    </td>
                    <td>
                        <?php echo htmlspecialchars(!empty($p['input_wire_dia']) ? (is_numeric($p['input_wire_dia']) ? $p['input_wire_dia'] . ' mm' : $p['input_wire_dia']) : '-'); ?>
                        <?php if (!empty($p['wire_count'])) echo ' (' . (int)$p['wire_count'] . 'W)'; ?><br>
                        <small>WT/m: <?php echo !empty($p['wt_mt']) ? floatval($p['wt_mt']) . ' g' : '-'; ?></small>
                    </td>
                    <td>
                        RPM: <strong><?php echo !empty($p['mc_speed']) ? floatval($p['mc_speed']) : '-'; ?></strong><br>
                        <small>Pitch: <?php echo !empty($p['pitch']) ? floatval($p['pitch']) . ' mm' : '-'; ?> | <?php echo !empty($p['line_speed']) ? floatval($p['line_speed']) . ' m/m' : '-'; ?></small>
                    </td>
                    <td>
                        <?php echo !empty($p['mc_capacity']) ? number_format($p['mc_capacity'], 1) . ' m/hr' : '-'; ?><br>
                        <small>100%: <strong><?php echo !empty($p['shift_target_100']) ? number_format($p['shift_target_100'], 0) . ' m' : '-'; ?></strong></small>
                    </td>
                    <td><?php echo htmlspecialchars(!empty($p['breaking_load_req']) ? 'BL: ' . $p['breaking_load_req'] : '-'); ?><?php if (!empty($p['uts_req'])) echo '<br><small>UTS: ' . htmlspecialchars($p['uts_req']) . '</small>'; ?></td>
                    <td><?php echo htmlspecialchars(!empty($p['spool_coil']) ? $p['spool_coil'] : '-'); ?><?php if (!empty($p['spool_length'])) echo '<br><small>' . htmlspecialchars($p['spool_length']) . '</small>'; ?></td>
                    <td>
                        <strong><?php echo number_format($t, 1); ?> Kg</strong>
                        <?php if (!empty($p['target_mtrs']) && floatval($p['target_mtrs']) > 0) echo '<br><small>' . number_format($p['target_mtrs'], 0) . ' Mtrs</small>'; ?>
                        <br><small>Rem: <?php echo number_format($rem, 1); ?> Kg</small>
                    </td>
                    <td style="font-size:11px;"><?php echo !empty($p['finish_date_time']) ? date('d-m h:i A', strtotime($p['finish_date_time'])) : '-'; ?></td>
                    <td><?php echo htmlspecialchars(!empty($p['customer_name']) ? $p['customer_name'] : '-'); ?><?php if (!empty($p['order_ref'])) echo '<br><small>' . htmlspecialchars($p['order_ref']) . '</small>'; ?></td>
                </tr>
                <?php if (!empty($p['other_demand'])) { ?>
                    <tr>
                        <td colspan="10" class="demand">
                            <strong>Operator / QC Instructions:</strong> <?php echo nl2br(htmlentities($p['other_demand'])); ?>
                        </td>
                    </tr>
                <?php } ?>
            <?php $idx++; } } ?>
        </tbody>
    </table>

    <div class="sign-row">
        <div class="sign-box">Production Planner Sign</div>
        <div class="sign-box">Machine Operator Sign</div>
        <div class="sign-box">QC Inspector (TTM) Sign</div>
    </div>
<?php $this->load->view('main/print_validator'); ?>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
