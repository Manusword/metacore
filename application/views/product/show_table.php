<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$des_map   = (isset($design_by_prod) && is_array($design_by_prod)) ? $design_by_prod : array();
$store_map = (isset($store_stock_map) && is_array($store_stock_map)) ? $store_stock_map : array();
$fg_map    = (isset($fg_stock_map) && is_array($fg_stock_map)) ? $fg_stock_map : array();
$wip_map   = (isset($wip_stock_map) && is_array($wip_stock_map)) ? $wip_stock_map : array();

$total_count  = count($rows);
$active_count = 0;
$fg_count     = 0;
$rm_count     = 0;
$con_count    = 0;
$fg_designed  = 0;

foreach ($rows as $rs) {
    if (($rs['status'] ?? '') === 'Active') $active_count++;
    $pt = $rs['product_type'] ?? '';
    if ($pt === 'FG') {
        $fg_count++;
        if (!empty($des_map[(int)$rs['product_id']])) $fg_designed++;
    } elseif ($pt === 'RM') {
        $rm_count++;
    } elseif ($pt === 'Consumable') {
        $con_count++;
    }
}
?>
<style>
.pl-kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.pl-kpi {
    background: var(--erp-surface-2);
    border: 1px solid var(--erp-border);
    border-left: 3px solid #e37209;
    border-radius: 9px;
    padding: 10px 13px;
}
.pl-kpi.green  { border-left-color: #10b981; }
.pl-kpi.blue   { border-left-color: #3b82f6; }
.pl-kpi.amber  { border-left-color: #f59e0b; }
.pl-kpi.purple { border-left-color: #8b5cf6; }
.pl-kpi-l { font-size: 10px; text-transform: uppercase; letter-spacing: 0.45px; color: var(--erp-text-muted); font-weight: 700; }
.pl-kpi-v { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
.pl-kpi-s { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 2px; }

.pl-tbl-wrap {
    overflow-x: auto;
    border: 1px solid #334155;
    border-radius: 4px;
    background: var(--erp-surface);
}
.pl-tbl {
    width: 100%;
    border-collapse: collapse;
    font-size: 11px;
    margin: 0 !important;
    color: var(--erp-text);
    font-variant-numeric: tabular-nums;
}
.pl-tbl thead th {
    background: #e2e8f0 !important;
    color: #0f172a !important;
    border: 1px solid #94a3b8 !important;
    padding: 4px 6px !important;
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.25px;
    white-space: nowrap;
    line-height: 1.2;
}
[data-theme="dark"] .pl-tbl thead th {
    background: #1e293b !important;
    color: #f1f5f9 !important;
    border-color: #475569 !important;
}
.pl-tbl tbody td {
    border: 1px solid #cbd5e1 !important;
    padding: 3px 6px !important;
    vertical-align: middle !important;
    color: var(--erp-text) !important;
    background: transparent !important;
    line-height: 1.25;
}
[data-theme="dark"] .pl-tbl tbody td {
    border-color: #334155 !important;
}
.pl-tbl tbody tr.pl-row:nth-child(even) td { background: rgba(15, 23, 42, 0.03) !important; }
[data-theme="dark"] .pl-tbl tbody tr.pl-row:nth-child(even) td { background: rgba(255, 255, 255, 0.025) !important; }
.pl-tbl tbody tr.pl-row:hover td { background: rgba(2, 132, 199, 0.08) !important; }
.pl-cat-row td {
    background: #0f172a !important;
    color: #f8fafc !important;
    font-weight: 800;
    font-size: 10.5px;
    letter-spacing: 0.35px;
    text-transform: uppercase;
    border: 1px solid #0f172a !important;
    border-bottom: 2px solid #e37209 !important;
    padding: 4px 8px !important;
}
.pl-pill {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 2px 8px; border-radius: 6px; font-size: 10.5px; font-weight: 800; white-space: nowrap;
}
.pl-pill.fg     { background: rgba(16, 185, 129, 0.16); color: #059669; border: 1px solid rgba(16, 185, 129, 0.35); }
.pl-pill.rm     { background: rgba(59, 130, 246, 0.15); color: #2563eb; border: 1px solid rgba(59, 130, 246, 0.35); }
.pl-pill.con    { background: rgba(245, 158, 11, 0.16); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.35); }
.pl-pill.other  { background: rgba(148, 163, 184, 0.18); color: var(--erp-text-muted); border: 1px solid var(--erp-border-strong); }
.pl-pill.active { background: rgba(16, 185, 129, 0.16); color: #059669; border: 1px solid rgba(16, 185, 129, 0.35); cursor: pointer; }
.pl-pill.inact  { background: rgba(239, 68, 68, 0.16); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.35); cursor: pointer; }
[data-theme="dark"] .pl-pill.fg,
[data-theme="dark"] .pl-pill.active { color: #34d399; }
[data-theme="dark"] .pl-pill.rm     { color: #60a5fa; }
[data-theme="dark"] .pl-pill.con    { color: #fbbf24; }
[data-theme="dark"] .pl-pill.inact  { color: #f87171; }

.pl-des-btn {
    display: inline-flex; align-items: center; gap: 4px; margin-top: 3px;
    padding: 2px 7px; border-radius: 5px; font-size: 10.5px; font-weight: 700;
    background: rgba(2, 132, 199, 0.13); color: #0284c7 !important;
    border: 1px solid rgba(2, 132, 199, 0.35); cursor: pointer; text-decoration: none !important;
}
.pl-des-btn:hover { background: #0284c7; color: #ffffff !important; }
.pl-act-edit {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 4px 10px; border-radius: 6px; font-size: 11px; font-weight: 700;
    background: #e37209 !important; border: 1px solid #c25e05 !important;
    color: #ffffff !important; text-decoration: none !important; white-space: nowrap;
}
.pl-act-edit:hover { filter: brightness(1.08); color: #ffffff !important; }
</style>

<!-- KPI Strip -->
<div class="pl-kpis">
    <div class="pl-kpi">
        <div class="pl-kpi-l">Showing Products</div>
        <div class="pl-kpi-v"><?php echo $total_count; ?></div>
        <div class="pl-kpi-s"><?php echo $active_count; ?> Active • <?php echo ($total_count - $active_count); ?> Inactive</div>
    </div>
    <div class="pl-kpi green">
        <div class="pl-kpi-l">Finished Goods (FG)</div>
        <div class="pl-kpi-v" style="color:var(--erp-green);"><?php echo $fg_count; ?></div>
        <div class="pl-kpi-s">BOM Designed: <b><?php echo $fg_designed; ?> / <?php echo $fg_count; ?></b></div>
    </div>
    <div class="pl-kpi blue">
        <div class="pl-kpi-l">Raw Material (RM)</div>
        <div class="pl-kpi-v" style="color:#3b82f6;"><?php echo $rm_count; ?></div>
        <div class="pl-kpi-s">0.30–0.60 mm SS &amp; GI Wires</div>
    </div>
    <div class="pl-kpi amber">
        <div class="pl-kpi-l">Consumables &amp; Other</div>
        <div class="pl-kpi-v" style="color:var(--erp-amber);"><?php echo $con_count + ($total_count - $fg_count - $rm_count - $con_count); ?></div>
        <div class="pl-kpi-s"><?php echo $con_count; ?> Consumable</div>
    </div>
</div>

<div class="pl-tbl-wrap">
    <table class="pl-tbl" id="printed_table">
        <thead>
            <tr>
                <th class="text-center" style="width:40px;">#</th>
                <th>Product Name, Details &amp; Design BOM</th>
                <th class="text-center">Type &amp; Size</th>
                <th class="text-right">Live Stock</th>
                <th class="text-center">HSN &amp; GST</th>
                <th class="text-right">Purchase / Sales Rate</th>
                <th class="text-center">Min / Reorder / Max</th>
                <th class="text-center">Status</th>
                <th class="text-center">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($rows)): ?>
            <tr>
                <td colspan="9" class="text-center" style="padding:28px !important; color:var(--erp-text-muted);">
                    No products matched your filters. Try clearing the search or switching Product Type tabs.
                </td>
            </tr>
        <?php else:
            $i = 1;
            $cur_cat = null;
            foreach ($rows as $r):
                $pid = (int)($r['product_id'] ?? 0);
                $pt  = trim((string)($r['product_type'] ?? 'Other'));
                $cat_lbl = !empty($r['cat']) ? $r['cat'] : ($pt === 'FG' ? 'Finished Goods (Wire Rope & Strand)' : ($pt === 'RM' ? 'Raw Material Wires' : 'General'));

                if ($cur_cat !== $cat_lbl):
                    $cur_cat = $cat_lbl;
        ?>
            <tr class="pl-cat-row">
                <td colspan="9"><?php echo htmlspecialchars($cur_cat, ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endif;
                $pt_cls = ($pt === 'FG') ? 'fg' : (($pt === 'RM') ? 'rm' : (($pt === 'Consumable') ? 'con' : 'other'));
                $des = ($pt === 'FG' && isset($des_map[$pid])) ? $des_map[$pid] : null;
                $st_kg  = $store_map[$pid] ?? 0.0;
                $wip_kg = $wip_map[$pid] ?? 0.0;
                $fg_kg  = $fg_map[$pid] ?? 0.0;
                $cgst   = (float)($r['cgst'] ?? 0);
                $sgst   = (float)($r['sgst'] ?? 0);
                $igst   = (float)($r['igst'] ?? 0);
                $prate  = (float)($r['purchase_rate'] ?? 0);
                $srate  = (float)($r['sales_rate'] ?? 0);
                $unit   = !empty($r['unit']) ? $r['unit'] : 'Kg';
                $status = $r['status'] ?? 'Active';
        ?>
            <tr class="pl-row">
                <td class="text-center" style="color:var(--erp-text-muted); font-weight:700;"><?php echo $i++; ?></td>
                <td style="min-width:220px;">
                    <div style="font-weight:800; color:var(--erp-text-strong); font-size:12.5px;">
                        <?php echo htmlspecialchars($r['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                        <span style="font-size:10.5px; color:var(--erp-text-muted); font-weight:600; margin-left:4px;">#<?php echo $pid; ?></span>
                    </div>
                    <?php if (!empty($r['details']) || !empty($r['brand'])): ?>
                        <div style="font-size:11px; color:var(--erp-text-muted); margin-top:2px;">
                            <?php echo htmlspecialchars(trim(($r['details'] ?? '') . (!empty($r['brand']) ? ' • Brand: ' . $r['brand'] : '')), ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($pt === 'FG'): ?>
                        <?php if (!empty($des)): ?>
                            <button type="button" class="pl-des-btn"
                                    onclick="openProductDesignModal(<?php echo (int)$des['id']; ?>, '<?php echo htmlspecialchars(addslashes($des['design_code'] . ' • ' . ($r['name'] ?? ''))); ?>')">
                                🌳 <?php echo htmlspecialchars($des['design_code']); ?> (Stage <?php echo (int)$des['stage_no']; ?> • <?php echo (int)$des['total_wires']; ?>w • <?php echo number_format((float)$des['calc_wt_per_mtr_gm'], 2); ?> g/m)
                            </button>
                        <?php else: ?>
                            <a href="<?php echo base_url('index.php/Welcome/home?Productdesign/add?fg_id=' . $pid); ?>" class="pl-des-btn" style="color:#d97706 !important; border-color:rgba(245,158,11,0.45); background:rgba(245,158,11,0.12);">
                                ＋ Add Product Design
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap;">
                    <span class="pl-pill <?php echo $pt_cls; ?>"><?php echo htmlspecialchars($pt ?: 'Other'); ?></span>
                    <div style="font-size:11px; font-weight:700; margin-top:3px; color:var(--erp-text-strong);">
                        <?php echo ($r['size'] !== '' && $r['size'] !== null) ? htmlspecialchars($r['size']) . ' mm' : '—'; ?>
                        <span style="font-weight:500; color:var(--erp-text-muted);">• <?php echo htmlspecialchars($unit); ?></span>
                    </div>
                </td>
                <td class="text-right" style="white-space:nowrap;">
                    <?php if ($pt === 'FG'): ?>
                        <div style="font-weight:800; color:<?php echo ($fg_kg > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;">
                            FG: <?php echo number_format($fg_kg, 1); ?> <?php echo htmlspecialchars($unit); ?>
                        </div>
                        <?php if ($wip_kg > 0): ?>
                            <div style="font-size:10.5px; color:var(--erp-cyan);">WIP: <?php echo number_format($wip_kg, 1); ?></div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="font-weight:800; color:<?php echo ($st_kg > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;">
                            Store: <?php echo number_format($st_kg, 1); ?> <?php echo htmlspecialchars($unit); ?>
                        </div>
                        <?php if ($wip_kg != 0): ?>
                            <div style="font-size:10.5px; color:<?php echo ($wip_kg >= 0) ? 'var(--erp-cyan)' : 'var(--erp-red)'; ?>;">
                                WIP: <?php echo number_format($wip_kg, 1); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap;">
                    <div style="font-family:monospace; font-weight:700; color:var(--erp-text-strong);">
                        <?php echo !empty($r['hsn_code']) ? htmlspecialchars($r['hsn_code']) : '—'; ?>
                    </div>
                    <div style="font-size:10.5px; color:var(--erp-text-muted);">
                        <?php echo ($igst > 0) ? ("GST {$igst}% ({$cgst}+{$sgst})") : (($cgst + $sgst > 0) ? ("GST " . ($cgst + $sgst) . "%") : '0% GST'); ?>
                    </div>
                </td>
                <td class="text-right" style="white-space:nowrap;">
                    <?php if ($prate > 0): ?>
                        <div style="font-size:11.5px; font-weight:700; color:#e37209;">Buy: ₹<?php echo number_format($prate, 2); ?></div>
                    <?php endif; ?>
                    <?php if ($srate > 0): ?>
                        <div style="font-size:11.5px; font-weight:700; color:var(--erp-green);">Sale: ₹<?php echo number_format($srate, 2); ?></div>
                    <?php endif; ?>
                    <?php if ($prate <= 0 && $srate <= 0): ?>
                        <span style="color:var(--erp-text-muted);">—</span>
                    <?php endif; ?>
                </td>
                <td class="text-center" style="white-space:nowrap; font-size:11px; color:var(--erp-text-muted);">
                    <?php echo (int)($r['economic'] ?? 0) . ' / ' . (int)($r['reorder'] ?? 0) . ' / ' . (int)($r['max_level'] ?? 0); ?>
                    <?php if (!empty($r['no_of_days'])): ?>
                        <div style="font-size:10px;">Lead: <?php echo (int)$r['no_of_days']; ?>d</div>
                    <?php endif; ?>
                </td>
                <td class="text-center">
                    <button type="button"
                            class="pl-pill <?php echo ($status === 'Active') ? 'active' : 'inact'; ?>"
                            onclick="toggleProductStatus(<?php echo $pid; ?>)"
                            title="Click to toggle Active / Deactive">
                        <?php echo ($status === 'Active') ? 'Active' : htmlspecialchars($status ?: 'Inactive'); ?>
                    </button>
                </td>
                <td class="text-center" style="white-space:nowrap;">
                    <a href="<?php echo base_url('index.php/Welcome/home?Product/add/' . $pid); ?>" class="pl-act-edit">
                        ✏ Edit
                    </a>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
