<?php $ot = isset($only_tab) ? $only_tab : 'both'; ?>
<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">
        <?php echo ($ot === 'fifo') ? '📦 FIFO Stock Age Alert' : (($ot === 'mtbf') ? '🔧 Machine MTBF / MTTR Reliability' : '📦 FIFO Stock Age Alert &amp; 🔧 Machine MTBF / MTTR'); ?>
    </h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>
    <div style="font-size:11.5px; color:var(--erp-text-muted); margin-bottom:12px;">
        <strong>Zero Extra Entry:</strong> Live auto-calculated from existing <b><?php echo ($ot === 'fifo') ? 'Store Stock (product_stock)' : (($ot === 'mtbf') ? 'Maintenance Breakdowns (maint_problem)' : 'Store Stock &amp; Maintenance Breakdowns'); ?></b>.
    </div>

    <?php if ($ot === 'both' || $ot === 'mtbf'): ?>
    <!-- 1. MACHINE MTBF / MTTR RELIABILITY -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🔧 Machine Reliability — MTBF &amp; MTTR (Last <?php echo intval($days); ?> Days)</h5>
            <div style="font-size:11px; color:var(--erp-text-muted);">
                <b>MTBF</b> (higher = better) &nbsp;|&nbsp; <b>MTTR</b> (lower = faster repair)
            </div>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);">
                <tr><th>Machine</th><th class="text-center">Breakdowns</th><th class="text-right">Total Downtime</th><th class="text-right">MTTR (Avg Repair)</th><th class="text-right">MTBF (Avg Uptime)</th><th class="text-right">Loss (Kg)</th><th class="text-right">Cost (₹)</th><th>Last BD</th></tr>
            </thead>
            <tbody>
            <?php if (empty($mtbf)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Zero machine breakdowns in last <?php echo intval($days); ?> days!</td></tr>
            <?php else: foreach ($mtbf as $m): ?>
                <tr>
                    <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($m['mc_no']); ?></td>
                    <td class="text-center"><span class="iso-pill <?php echo $m['bd_count']>=5?'iso-pill-danger':($m['bd_count']>=3?'iso-pill-warn':'iso-pill-ok'); ?>"><?php echo intval($m['bd_count']); ?></span></td>
                    <td class="text-right"><?php echo number_format(floatval($m['total_down_min']), 0); ?> min</td>
                    <td class="text-right"><strong><?php echo $m['mttr_min']; ?> min</strong></td>
                    <td class="text-right"><strong><?php echo $m['mtbf_hrs']; ?> hrs</strong></td>
                    <td class="text-right"><?php echo number_format(floatval($m['total_loss_kg']), 1); ?></td>
                    <td class="text-right">₹<?php echo number_format(floatval($m['total_cost']), 0); ?></td>
                    <td><?php echo $m['last_bd_date'] ? date('d-m-Y', strtotime($m['last_bd_date'])) : '-'; ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>

    <?php endif; ?>

    <?php if ($ot === 'both' || $ot === 'fifo'): ?>
    <!-- 2. FIFO STOCK AGE ALERT -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">📦 FIFO Stock Age Radar (Oldest Lots First — Prevent Rust &amp; Dead Stock)</h5>
            <div style="font-size:11px;">
                <span class="iso-pill iso-pill-ok">&lt; 30d Fresh</span>
                <span class="iso-pill iso-pill-warn">30–60d Aging</span>
                <span class="iso-pill iso-pill-danger">&gt; 60d Use First!</span>
            </div>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);">
                <tr><th>#</th><th>Product</th><th>Type</th><th>Grade</th><th>Lot No.</th><th class="text-right">Stock Qty</th><th>Inward Date</th><th class="text-center">Age (Days)</th><th>FIFO Status</th></tr>
            </thead>
            <tbody>
            <?php if (empty($fifo)): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No positive stock lots found.</td></tr>
            <?php else: foreach ($fifo as $i => $f):
                $age = max(0, intval($f['age_days']));
                $cls = ($age > 60) ? 'iso-pill-danger' : (($age >= 30) ? 'iso-pill-warn' : 'iso-pill-ok');
                $lbl = ($age > 60) ? 'USE FIRST' : (($age >= 30) ? 'AGING' : 'FRESH');
            ?>
                <tr>
                    <td><?php echo $i + 1; ?></td>
                    <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($f['product_name']); ?></td>
                    <td><?php echo htmlspecialchars($f['product_type']); ?></td>
                    <td><?php echo htmlspecialchars($f['grade_name'] ?: '-'); ?></td>
                    <td><code><?php echo htmlspecialchars($f['lotno'] ?: 'General'); ?></code></td>
                    <td class="text-right"><strong><?php echo number_format(floatval($f['qty']), 1); ?></strong></td>
                    <td><?php echo date('d-m-Y', strtotime($f['save_date'])); ?></td>
                    <td class="text-center"><strong><?php echo $age; ?>d</strong></td>
                    <td><span class="iso-pill <?php echo $cls; ?>"><?php echo $lbl; ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </div>
    <?php endif; ?>
</div>
