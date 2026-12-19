<?php
$rows = (isset($res2) && is_array($res2)) ? $res2 : array();

$total_coils = 0;
$total_weight = 0.0;
$fg_weight = 0.0;
$wip_weight = 0.0;
$ss_weight = 0.0;
$gi_weight = 0.0;
$size_weight = array();
$grade_weight = array();
$unique_items = count($rows);

if (!function_exists('stk_extract_mat_grade')) {
    function stk_extract_mat_grade($r) {
        $name = !empty($r['pname']) ? trim((string)$r['pname']) : (!empty($r['spec_label']) ? trim((string)$r['spec_label']) : '');
        $gname = !empty($r['gname']) ? strtoupper(trim((string)$r['gname'])) : '';
        $up = strtoupper($name);

        // Detect Grade from joined product_grade first, then from name/spec_label
        if ($gname === '') {
            foreach (array('G304', 'G316', '38B', '51A', '52A', '52B', '62A', '62B') as $code) {
                if (preg_match('/\b' . preg_quote($code, '/') . '\b/', $up)) {
                    $gname = $code;
                    break;
                }
            }
        }

        // Detect Material (SS vs GI)
        $mat = '';
        if (preg_match('/\bSS\b/', $up) || strpos($gname, 'G3') === 0) {
            $mat = 'SS';
            if ($gname === '') $gname = 'G304';
        } elseif (preg_match('/\bGI\b/', $up) || in_array($gname, array('38B', '51A', '52A', '52B', '62A', '62B'))) {
            $mat = 'GI';
        }

        return array(
            'display_name' => $name !== '' ? $name : ('Stock #' . $r['stock_id']),
            'material' => $mat,
            'grade' => $gname !== '' ? $gname : 'Unspecified'
        );
    }
}

foreach ($rows as $r) {
    $wt = max(0.0, floatval($r['weight']));
    $coils = max(0, intval($r['no_of_coils']));
    $total_weight += $wt;
    $total_coils += $coils;

    if (strtoupper((string)$r['stock_dept']) === 'WIP') {
        $wip_weight += $wt;
    } else {
        $fg_weight += $wt;
    }

    $meta = stk_extract_mat_grade($r);
    if ($meta['material'] === 'SS') $ss_weight += $wt;
    elseif ($meta['material'] === 'GI') $gi_weight += $wt;

    $sz_val = !empty($r['psize']) ? trim((string)$r['psize']) : (!empty($r['size']) ? trim((string)$r['size']) : '-');
    if (!isset($size_weight[$sz_val])) $size_weight[$sz_val] = 0;
    $size_weight[$sz_val] += $wt;

    $gr_key = ($meta['material'] !== '' ? ($meta['material'] . ' ') : '') . $meta['grade'];
    if (!isset($grade_weight[$gr_key])) $grade_weight[$gr_key] = 0;
    $grade_weight[$gr_key] += $wt;
}
ksort($size_weight);
ksort($grade_weight);
?>

<style>
    .stkt-kpi-grid {
        display: grid; grid-template-columns: repeat(4, minmax(170px, 1fr));
        gap: 12px; margin-bottom: 16px;
    }
    @media (max-width: 1000px) { .stkt-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .stkt-kpi {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
        border-radius: 9px; padding: 12px 14px;
    }
    .stkt-kpi.green { border-left-color: #4ade80; }
    .stkt-kpi.cyan { border-left-color: #38bdf8; }
    .stkt-kpi.purple { border-left-color: #c084fc; }
    .stkt-kpi-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.45px; color: var(--erp-text-muted); font-weight: 700; }
    .stkt-kpi-val { font-size: 22px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; line-height: 1.15; }
    .stkt-kpi-sub { font-size: 11px; color: var(--erp-text-muted); margin-top: 4px; }

    .stkt-break-row {
        display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;
    }
    @media (max-width: 768px) { .stkt-break-row { grid-template-columns: 1fr; } }
    .stkt-break-box {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-soft); border-radius: 8px; padding: 10px 14px;
    }
    .stkt-break-title {
        font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px;
        color: var(--erp-accent-text); margin-bottom: 7px; border-bottom: 1px solid var(--erp-border-soft); padding-bottom: 4px;
    }
    .stkt-chip-list { display: flex; flex-wrap: wrap; gap: 6px; }
    .stkt-chip {
        background: var(--erp-surface-card); border: 1px solid var(--erp-border); border-radius: 6px;
        padding: 4px 9px; font-size: 11.5px; color: var(--erp-text);
    }
    .stkt-chip b { color: var(--erp-green); margin-left: 4px; }

    .stkt-tbl { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .stkt-tbl thead th {
        background: var(--erp-thead-bg) !important; color: var(--erp-text-label) !important;
        font-size: 11px; text-transform: uppercase; letter-spacing: 0.35px;
        padding: 10px 10px; border: 1px solid var(--erp-border) !important; white-space: nowrap;
    }
    .stkt-tbl tbody td {
        padding: 9px 10px; border: 1px solid var(--erp-border-soft) !important;
        color: var(--erp-text-strong) !important; vertical-align: middle;
    }
    .stkt-tbl tbody tr:nth-child(even) td { background: var(--erp-surface-alt); }
    .stkt-tbl tbody tr:nth-child(odd) td { background: var(--erp-surface); }
    .stkt-tbl tbody tr:hover td { background: var(--erp-surface-raised); }
    .stkt-tbl tfoot td {
        background: var(--erp-surface-2) !important; color: var(--erp-text-strong) !important;
        font-weight: 800; padding: 10px; border: 1px solid var(--erp-border-strong) !important;
    }

    .stkt-badge-fg {
        display: inline-block; padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 800;
        background: rgba(34,197,94,0.18); color: var(--erp-green); border: 1px solid rgba(34,197,94,0.45);
    }
    .stkt-badge-wip {
        display: inline-block; padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 800;
        background: rgba(245,158,11,0.18); color: var(--erp-amber); border: 1px solid rgba(245,158,11,0.45);
    }
    .stkt-mat-ss {
        display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: rgba(56,189,248,0.18); color: var(--erp-cyan); border: 1px solid rgba(56,189,248,0.4);
    }
    .stkt-mat-gi {
        display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: rgba(251,146,60,0.18); color: var(--erp-orange-light); border: 1px solid rgba(251,146,60,0.4);
    }
    .stkt-mat-unk {
        display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600;
        background: var(--erp-surface-raised); color: var(--erp-text-muted); border: 1px solid var(--erp-border-strong);
    }
    .stkt-neg {
        color: var(--erp-red) !important; font-weight: 800;
        background: rgba(239,68,68,0.14); padding: 2px 8px; border-radius: 5px;
    }
    .stkt-act-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 4px;
        padding: 4px 11px; border-radius: 5px; font-size: 11.5px; font-weight: 700;
        background: #e37209 !important; border: 1px solid #e37209 !important;
        color: #ffffff !important; cursor: pointer; text-decoration: none !important;
        line-height: 1.3; transition: all 0.15s ease;
    }
    .stkt-act-btn:hover, .stkt-act-btn:focus {
        background: #c96205 !important; border-color: #c96205 !important;
        color: #ffffff !important; box-shadow: 0 2px 8px rgba(227,114,9,0.32);
    }
    .stkt-tbl thead th.stkt-sort-th {
        cursor: pointer; user-select: none; transition: background 0.15s ease, color 0.15s ease;
    }
    .stkt-tbl thead th.stkt-sort-th:hover {
        background: rgba(227,114,9,0.14) !important; color: var(--erp-accent-text) !important;
    }
    .stkt-tbl thead th.stkt-sort-th.sorted-asc,
    .stkt-tbl thead th.stkt-sort-th.sorted-desc {
        color: var(--erp-accent-text) !important;
    }
    .stkt-sort-icon {
        display: inline-block; margin-left: 4px; font-size: 10px; opacity: 0.55;
    }
    .stkt-tbl thead th.sorted-asc .stkt-sort-icon,
    .stkt-tbl thead th.sorted-desc .stkt-sort-icon {
        opacity: 1; color: #e37209;
    }
</style>

<!-- KPI Cards -->
<div class="stkt-kpi-grid">
    <div class="stkt-kpi green">
        <div class="stkt-kpi-lbl">Total Stock Weight</div>
        <div class="stkt-kpi-val" style="color: var(--erp-green);"><?php echo number_format($total_weight, 2); ?> <span style="font-size:13px; color: var(--erp-text-muted);">Kg</span></div>
        <div class="stkt-kpi-sub">FG: <b style="color: var(--erp-green-light);"><?php echo number_format($fg_weight, 2); ?></b> | WIP: <b style="color: var(--erp-amber);"><?php echo number_format($wip_weight, 2); ?></b> Kg</div>
    </div>
    <div class="stkt-kpi cyan">
        <div class="stkt-kpi-lbl">SS vs GI Weight Split</div>
        <div class="stkt-kpi-val" style="font-size:17px; padding-top:3px;">
            <span style="color: var(--erp-cyan);">SS: <?php echo number_format($ss_weight, 1); ?></span>
            <span style="color:#555; margin:0 5px;">|</span>
            <span style="color: var(--erp-orange-light);">GI: <?php echo number_format($gi_weight, 1); ?></span>
        </div>
        <div class="stkt-kpi-sub">Grade-verified factory inventory (Kg)</div>
    </div>
    <div class="stkt-kpi">
        <div class="stkt-kpi-lbl">Total Reels / Spools / Coils</div>
        <div class="stkt-kpi-val" style="color: var(--erp-accent-text);"><?php echo number_format($total_coils); ?></div>
        <div class="stkt-kpi-sub">Tracked physical units in stock</div>
    </div>
    <div class="stkt-kpi purple">
        <div class="stkt-kpi-lbl">Unique Stock Items</div>
        <div class="stkt-kpi-val" style="color: var(--erp-purple);"><?php echo $unique_items; ?></div>
        <div class="stkt-kpi-sub"><?php echo count($grade_weight); ?> Grades &bull; <?php echo count($size_weight); ?> Sizes</div>
    </div>
</div>

<!-- Size & Grade Breakdown Strip -->
<?php if (!empty($rows)) { ?>
<div class="stkt-break-row">
    <div class="stkt-break-box">
        <div class="stkt-break-title">Grade-Wise Stock Breakdown (SS / GI)</div>
        <div class="stkt-chip-list">
            <?php foreach ($grade_weight as $gk => $gv) { ?>
                <span class="stkt-chip"><?php echo htmlspecialchars($gk); ?>: <b><?php echo number_format($gv, 2); ?> Kg</b></span>
            <?php } ?>
        </div>
    </div>
    <div class="stkt-break-box">
        <div class="stkt-break-title">Size-Wise Stock Breakdown (mm)</div>
        <div class="stkt-chip-list">
            <?php foreach ($size_weight as $sk => $sv) { ?>
                <span class="stkt-chip"><?php echo htmlspecialchars($sk); ?> mm: <b><?php echo number_format($sv, 2); ?> Kg</b></span>
            <?php } ?>
        </div>
    </div>
</div>
<?php } ?>

<!-- Stock Table -->
<div class="table-responsive">
    <table class="stkt-tbl" id="printed_table">
        <thead>
            <tr>
                <th class="text-center stkt-sort-th" style="width:48px;" data-sort-col="0" data-sort-type="num" onclick="sortStockTable(this)" title="Click to sort">#<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center stkt-sort-th" style="width:80px;" data-sort-col="1" data-sort-type="text" onclick="sortStockTable(this)" title="Click to sort">Dept<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-left stkt-sort-th" data-sort-col="2" data-sort-type="text" onclick="sortStockTable(this)" title="Click to sort">Product / Rope Spec Name<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center stkt-sort-th" data-sort-col="3" data-sort-type="text" onclick="sortStockTable(this)" title="Click to sort">Material &amp; Grade<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center stkt-sort-th" data-sort-col="4" data-sort-type="num" onclick="sortStockTable(this)" title="Click to sort">Size (mm)<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center stkt-sort-th" data-sort-col="5" data-sort-type="text" onclick="sortStockTable(this)" title="Click to sort">Packing<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-right stkt-sort-th" data-sort-col="6" data-sort-type="num" onclick="sortStockTable(this)" title="Click to sort">Reels / Coils<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-right stkt-sort-th" data-sort-col="7" data-sort-type="num" onclick="sortStockTable(this)" title="Click to sort">Weight (Kg)<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center stkt-sort-th" data-sort-col="8" data-sort-type="num" onclick="sortStockTable(this)" title="Click to sort">Last Updated<span class="stkt-sort-icon">&#8645;</span></th>
                <th class="text-center" style="width:100px;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)) { ?>
                <tr>
                    <td colspan="10" class="text-center" style="padding:26px; color: var(--erp-text-muted);">
                        No stock records found for this filter. Issue RM from Store (for WIP) or save a Rope Production Entry (for FG).
                    </td>
                </tr>
            <?php } else {
                $i = 1;
                foreach ($rows as $r) {
                    $meta = stk_extract_mat_grade($r);
                    $is_wip = (strtoupper((string)$r['stock_dept']) === 'WIP');
                    $wt = max(0.0, floatval($r['weight']));
                    $coils_disp = max(0, intval($r['no_of_coils']));
                    $sz_disp = !empty($r['psize']) ? $r['psize'] : (!empty($r['size']) ? $r['size'] : '-');
                    $pack = !empty($r['spool_coil']) ? $r['spool_coil'] : '-';
                    $upd_dt = (!empty($r['update_date']) && $r['update_date'] !== '0000-00-00 00:00:00') ? $r['update_date'] : $r['save_date'];
                    $upd_ts = (!empty($upd_dt) && $upd_dt !== '0000-00-00 00:00:00') ? strtotime($upd_dt) : 0;
                    $upd_disp = ($upd_ts > 0) ? date('d-m-Y H:i', $upd_ts) : '-';
                    $sz_num = floatval(preg_replace('/[^0-9.]/', '', (string)$sz_disp));
                    $mat_cls = ($meta['material'] === 'SS') ? 'stkt-mat-ss' : (($meta['material'] === 'GI') ? 'stkt-mat-gi' : 'stkt-mat-unk');
                    $mat_lbl = trim($meta['material'] . ' ' . $meta['grade']);
            ?>
                <tr>
                    <td class="text-center" style="color: var(--erp-text-muted);" data-sort-val="<?php echo $i; ?>"><?php echo $i; ?></td>
                    <td class="text-center" data-sort-val="<?php echo htmlspecialchars(strtoupper((string)$r['stock_dept'])); ?>">
                        <span class="<?php echo $is_wip ? 'stkt-badge-wip' : 'stkt-badge-fg'; ?>">
                            <?php echo htmlspecialchars($r['stock_dept']); ?>
                        </span>
                    </td>
                    <td class="text-left" style="font-weight:700; color: var(--erp-text-strong);" data-sort-val="<?php echo htmlspecialchars(strtolower($meta['display_name'])); ?>">
                        <?php echo htmlspecialchars($meta['display_name']); ?>
                        <?php if (!empty($r['hsn_code'])) { ?>
                            <span style="font-size:10.5px; color: var(--erp-text-muted); font-weight:500; margin-left:6px;">HSN <?php echo htmlspecialchars($r['hsn_code']); ?></span>
                        <?php } ?>
                    </td>
                    <td class="text-center" data-sort-val="<?php echo htmlspecialchars(strtolower($mat_lbl)); ?>">
                        <span class="<?php echo $mat_cls; ?>"><?php echo htmlspecialchars($mat_lbl); ?></span>
                    </td>
                    <td class="text-center" style="font-weight:700; color: var(--erp-cyan);" data-sort-val="<?php echo $sz_num; ?>"><?php echo htmlspecialchars($sz_disp); ?></td>
                    <td class="text-center" style="color: var(--erp-text-label);" data-sort-val="<?php echo htmlspecialchars(strtolower($pack)); ?>"><?php echo htmlspecialchars($pack); ?></td>
                    <td class="text-right" style="font-weight:700; color: var(--erp-accent-text);" data-sort-val="<?php echo $coils_disp; ?>"><?php echo number_format($coils_disp); ?></td>
                    <td class="text-right" style="font-weight:800; font-size:13.5px;" data-sort-val="<?php echo $wt; ?>">
                        <span style="color: <?php echo ($wt > 0) ? 'var(--erp-green)' : 'var(--erp-text-muted)'; ?>;"><?php echo number_format($wt, 2); ?></span>
                        <span style="font-size:10.5px; color: var(--erp-text-muted); font-weight:500;"> <?php echo !empty($r['uname']) ? htmlspecialchars($r['uname']) : 'Kg'; ?></span>
                    </td>
                    <td class="text-center" style="font-size:11px; color: var(--erp-text-muted); white-space:nowrap;" data-sort-val="<?php echo $upd_ts; ?>"><?php echo $upd_disp; ?></td>
                    <td class="text-center">
                        <button type="button"
                                class="stkt-act-btn"
                                onclick="openStockModal(this)"
                                data-stock-id="<?php echo (int)$r['stock_id']; ?>"
                                data-dept="<?php echo htmlspecialchars($r['stock_dept']); ?>"
                                data-product-id="<?php echo (int)($r['product_id'] ?? 0); ?>"
                                data-product-name="<?php echo htmlspecialchars(!empty($r['pname']) ? $r['pname'] : ''); ?>"
                                data-spec-label="<?php echo htmlspecialchars(!empty($r['spec_label']) ? $r['spec_label'] : $meta['display_name']); ?>"
                                data-grade-id="<?php echo (int)($r['grade_id'] ?? 0); ?>"
                                data-size="<?php echo htmlspecialchars(!empty($r['size']) ? $r['size'] : (!empty($r['psize']) ? $r['psize'] : '')); ?>"
                                data-dia="<?php echo htmlspecialchars(!empty($r['dia']) ? $r['dia'] : ''); ?>"
                                data-spool-coil="<?php echo htmlspecialchars(!empty($r['spool_coil']) ? $r['spool_coil'] : ''); ?>"
                                data-coils="<?php echo $coils_disp; ?>"
                                data-weight="<?php echo $wt; ?>"
                                data-unit="<?php echo (int)($r['unit'] ?? 1); ?>"
                                title="Correct / Adjust Stock Record">
                            &#9998; Correct
                        </button>
                    </td>
                </tr>
            <?php
                    $i++;
                }
            } ?>
        </tbody>
        <?php if (!empty($rows)) { ?>
        <tfoot>
            <tr>
                <td colspan="6" class="text-right" style="color: var(--erp-accent-text) !important;">TOTAL STOCK:</td>
                <td class="text-right" style="color: var(--erp-accent-text) !important;"><?php echo number_format($total_coils); ?></td>
                <td class="text-right" style="color: var(--erp-green) !important; font-size:14px;"><?php echo number_format($total_weight, 2); ?> Kg</td>
                <td colspan="2"></td>
            </tr>
        </tfoot>
        <?php } ?>
    </table>
</div>
