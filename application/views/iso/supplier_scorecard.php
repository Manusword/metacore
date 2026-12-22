<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">⭐ Approved Supplier Evaluation Scorecard</h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'suppliers')); ?>
    <div style="font-size:11.5px; color:var(--erp-text-muted); margin-bottom:10px;">
        Auto-calculated from live PO, Purchase Invoice &amp; RM QC Coils: <strong>Quality Acceptance (60%) + PO Fulfillment (40%)</strong>.
        Grades: <span class="iso-pill iso-pill-ok">A ≥ 90% Approved</span> <span class="iso-pill iso-pill-warn">B 75–89% Conditional</span> <span class="iso-pill iso-pill-danger">C &lt; 75% Needs Action</span>
    </div>
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr><th>#</th><th>Supplier Name</th><th>City</th><th class="text-right">POs</th><th class="text-right">Invoices</th><th class="text-right">Purchase Value</th><th class="text-right">Lots Tested</th><th class="text-right">Rejected</th><th class="text-right">Quality %</th><th class="text-right">Fulfill %</th><th class="text-right">Score</th><th>ISO Grade</th></tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="12" class="text-center text-muted py-3">No active suppliers found.</td></tr>
                <?php else: foreach ($rows as $i => $r):
                    $gcls = (strpos($r['grade'], 'A') === 0) ? 'iso-pill-ok' : ((strpos($r['grade'], 'B') === 0) ? 'iso-pill-warn' : ((strpos($r['grade'], 'C') === 0) ? 'iso-pill-danger' : 'iso-pill-muted'));
                ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['supplier_name']); ?></td>
                        <td><?php echo htmlspecialchars($r['city']); ?></td>
                        <td class="text-right"><?php echo intval($r['po_count']); ?></td>
                        <td class="text-right"><?php echo intval($r['inv_count']); ?></td>
                        <td class="text-right">₹<?php echo number_format($r['inv_value'], 0); ?></td>
                        <td class="text-right"><?php echo intval($r['lots_tested']); ?></td>
                        <td class="text-right" style="color:<?php echo $r['lots_rejected'] > 0 ? '#dc2626' : 'inherit'; ?>;font-weight:700;"><?php echo intval($r['lots_rejected']); ?></td>
                        <td class="text-right"><?php echo $r['quality_pct']; ?>%</td>
                        <td class="text-right"><?php echo $r['otd_pct']; ?>%</td>
                        <td class="text-right"><strong><?php echo $r['total_score']; ?></strong></td>
                        <td><span class="iso-pill <?php echo $gcls; ?>"><?php echo htmlspecialchars($r['grade']); ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
