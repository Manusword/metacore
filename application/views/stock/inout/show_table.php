<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$in_wt = 0.0;
$out_wt = 0.0;
$tot_coils = 0;
foreach ($rows as $rw) {
    $w = floatval($rw['weight'] ?? 0);
    $c = intval($rw['no_of_coils'] ?? 0);
    $tot_coils += $c;
    if (strtoupper(trim((string)($rw['inout'] ?? ''))) === 'OUT') $out_wt += $w;
    else $in_wt += $w;
}
?>
<style>
.sio-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.sio-tbl thead th {
    background: var(--erp-surface-2, #f1f5f9) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    padding: 8px 8px !important; font-size: 10.5px; font-weight: 800; text-transform: uppercase; white-space: nowrap;
}
.sio-tbl tbody td {
    border: 1px solid var(--erp-border, #e2e8f0) !important;
    padding: 7px 8px !important; vertical-align: middle; color: var(--erp-text-strong, #0f172a);
}
.sio-tbl tbody tr:hover td { background: var(--erp-row-hover, rgba(227,114,9,0.05)); }
.sio-tbl tfoot td {
    background: var(--erp-surface-2, #f1f5f9) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    border-top: 2px solid #e37209 !important;
    padding: 9px 8px !important; font-weight: 800;
}
.sio-b { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 800; white-space: nowrap; }
.sio-b-in  { background: rgba(22,163,74,0.16); color: #15803d; border: 1px solid rgba(22,163,74,0.4); }
.sio-b-out { background: rgba(220,38,38,0.15); color: #b91c1c; border: 1px solid rgba(220,38,38,0.4); }
.sio-b-fg  { background: rgba(2,132,199,0.15); color: #0369a1; }
.sio-b-wip { background: rgba(245,158,11,0.18); color: #b45309; }
html[data-theme="dark"] .sio-b-in  { color: #4ade80; }
html[data-theme="dark"] .sio-b-out { color: #fca5a5; }
html[data-theme="dark"] .sio-b-fg  { color: #7dd3fc; }
html[data-theme="dark"] .sio-b-wip { color: #fde68a; }
</style>

<div style="display:flex;flex-wrap:wrap;gap:12px;margin-bottom:10px;font-size:12px;">
    <span><strong>Movements:</strong> <?php echo count($rows); ?></span>
    <span style="color:#16a34a;font-weight:800;">+ Total IN: <?php echo number_format($in_wt, 2); ?> Kg</span>
    <span style="color:#dc2626;font-weight:800;">&minus; Total OUT: <?php echo number_format($out_wt, 2); ?> Kg</span>
    <span><strong>Coils / Reels:</strong> <?php echo number_format($tot_coils); ?></span>
</div>

<div class="table-responsive">
    <table class="sio-tbl" id="printed_table">
        <thead>
            <tr>
                <th>#</th>
                <th>Date</th>
                <th>Dept</th>
                <th>In / Out</th>
                <th>Flow (From &rarr; To)</th>
                <th>Product / Wire &amp; Rope Spec</th>
                <th>Grade</th>
                <th>Heat / Lot No.</th>
                <th>Packing</th>
                <th class="text-right">Coils / Reels</th>
                <th class="text-right">Weight (Kg)</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr>
                    <td colspan="12" class="text-center" style="padding:26px;color:var(--erp-text-muted,#64748b);">
                        No stock movements found for the selected filter range.
                    </td>
                </tr>
            <?php else:
                $i = 1;
                foreach ($rows as $r):
                    $edate = !empty($r['entry_date']) ? $this->Base->change_date_dmy($r['entry_date']) : '-';
                    $is_in = (strtoupper(trim((string)($r['inout'] ?? ''))) === 'IN');
                    $dept_lbl = strtoupper(trim((string)($r['stock_dept'] ?? 'FG')));
                    $pname = !empty($r['pname']) ? $r['pname'] : (!empty($r['spec_label']) ? $r['spec_label'] : '-');
                    $flow = trim((string)($r['in_from'] ?? '')) . ' → ' . trim((string)($r['out_to'] ?? ''));
            ?>
                <tr>
                    <td style="color:var(--erp-text-muted);"><?php echo $i++; ?></td>
                    <td style="white-space:nowrap;"><?php echo htmlspecialchars($edate); ?></td>
                    <td><span class="sio-b <?php echo $dept_lbl === 'WIP' ? 'sio-b-wip' : 'sio-b-fg'; ?>"><?php echo htmlspecialchars($dept_lbl); ?></span></td>
                    <td><span class="sio-b <?php echo $is_in ? 'sio-b-in' : 'sio-b-out'; ?>"><?php echo $is_in ? '+ IN' : '- OUT'; ?></span></td>
                    <td style="white-space:nowrap;font-size:11.5px;"><?php echo htmlspecialchars($flow); ?></td>
                    <td><strong><?php echo htmlspecialchars($pname); ?></strong></td>
                    <td><?php echo htmlspecialchars(!empty($r['gname']) ? $r['gname'] : '-'); ?></td>
                    <td style="font-family:monospace;font-size:11.5px;"><?php echo htmlspecialchars(!empty($r['lot_no']) ? $r['lot_no'] : '-'); ?></td>
                    <td><?php echo htmlspecialchars(!empty($r['spool_coil']) ? $r['spool_coil'] : '-'); ?></td>
                    <td class="text-right" style="font-weight:700;"><?php echo number_format(intval($r['no_of_coils'] ?? 0)); ?></td>
                    <td class="text-right" style="font-weight:800;color:<?php echo $is_in ? '#16a34a' : '#dc2626'; ?>;">
                        <?php echo number_format(floatval($r['weight'] ?? 0), 2); ?>
                        <span style="font-size:10.5px;color:var(--erp-text-muted);font-weight:500;"><?php echo htmlspecialchars(!empty($r['uname']) ? $r['uname'] : 'Kg'); ?></span>
                    </td>
                    <td style="font-size:11.5px;color:var(--erp-text-muted);"><?php echo htmlspecialchars(!empty($r['remarks']) ? $r['remarks'] : '-'); ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
        <?php if (!empty($rows)): ?>
        <tfoot>
            <tr>
                <td colspan="9" class="text-right">TOTAL (IN: <?php echo number_format($in_wt, 2); ?> Kg | OUT: <?php echo number_format($out_wt, 2); ?> Kg):</td>
                <td class="text-right"><?php echo number_format($tot_coils); ?></td>
                <td class="text-right"><?php echo number_format($in_wt - $out_wt, 2); ?> Kg (Net)</td>
                <td></td>
            </tr>
        </tfoot>
        <?php endif; ?>
    </table>
</div>
