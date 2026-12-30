<?php
$grades = isset($display_grades) && is_array($display_grades) ? $display_grades : array('G304', '38B', '51A', '52B', '62A', '62B');
$rows   = isset($matrix) && is_array($matrix) ? $matrix : array();
$col_t  = isset($col_totals) && is_array($col_totals) ? $col_totals : array();
$col_p  = isset($col_pkgs) && is_array($col_pkgs) ? $col_pkgs : array();
$kpi    = isset($kpi) && is_array($kpi) ? $kpi : array('total_skus'=>0,'total_qty'=>0,'ss_qty'=>0,'gi_qty'=>0,'total_pkg'=>0,'total_cost'=>0);
$fmt    = function($n, $dec = 2) { return function_exists('ind_num') ? ind_num($n, $dec) : number_format(floatval($n), $dec); };
?>
<style>
.rms-wrap { padding: 14px 16px 34px; color: var(--erp-text, #1e293b); }
.rms-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rms-title { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 9px; }
.rms-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
.rms-kpi-grid { display: grid; grid-template-columns: repeat(5, minmax(145px, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 992px) { .rms-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
.rms-kpi {
    padding: 11px 14px; border-radius: 10px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-left: 4px solid #e37209;
}
.rms-kpi .k { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rms-kpi .v { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; font-variant-numeric: tabular-nums; }
.rms-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.rms-toolbar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; }
.rms-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
}
.rms-btn:hover, .rms-btn.active { border-color: #e37209; background: #e37209; color: #fff !important; }
.rms-inp {
    height: 33px; padding: 4px 10px; font-size: 12.5px; border-radius: 7px;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
}
html[data-theme="dark"] .rms-inp { background: var(--erp-surface-2, #1e293b); color: #f8fafc; }
.rms-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.rms-tbl thead th {
    background: var(--erp-surface-2, #f1f5f9) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    padding: 9px 7px !important; font-size: 11px; text-transform: uppercase; text-align: center; white-space: nowrap;
}
.rms-tbl tbody td {
    border: 1px solid var(--erp-border, #e2e8f0) !important;
    padding: 7px 8px !important; vertical-align: middle !important;
    color: var(--erp-text, #1e293b);
}
.rms-tbl tbody tr:hover td { background: var(--erp-row-hover, rgba(227,114,9,0.04)); }
.rms-tbl tfoot th, .rms-tbl tfoot td {
    background: var(--erp-surface-2, #f1f5f9) !important; color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    border-top: 2px solid #e37209 !important;
    padding: 9px 8px !important; font-weight: 900 !important; text-align: right;
}
.rms-mat-ss { display:inline-block; padding:1px 6px; border-radius:4px; font-size:10px; font-weight:800; background:rgba(14,165,233,0.16); color:#0284c7; }
.rms-mat-gi { display:inline-block; padding:1px 6px; border-radius:4px; font-size:10px; font-weight:800; background:rgba(245,158,11,0.18); color:#b45309; }
html[data-theme="dark"] .rms-mat-ss { color: #38bdf8; }
html[data-theme="dark"] .rms-mat-gi { color: #fbbf24; }
.rms-qty-cell { text-align: right; font-variant-numeric: tabular-nums; }
.rms-qty-pos {
    display: inline-block; padding: 2px 7px; border-radius: 5px; font-weight: 800;
    background: rgba(22,163,74,0.13); color: #15803d; border: 1px solid rgba(22,163,74,0.32);
}
html[data-theme="dark"] .rms-qty-pos { background: rgba(34,197,94,0.18); color: #4ade80; border-color: rgba(74,222,128,0.4); }
.rms-qty-zero { color: var(--erp-text-muted, #94a3b8); opacity: 0.45; }
.rms-tot-col {
    background: rgba(227, 114, 9, 0.07) !important;
    font-weight: 900 !important; color: #c25e00 !important; text-align: right;
    border-left: 2px solid rgba(227, 114, 9, 0.35) !important;
}
html[data-theme="dark"] .rms-tot-col { background: rgba(227, 114, 9, 0.14) !important; color: #fb923c !important; }
</style>

<div class="main-content rms-wrap">
    <div class="rms-top">
        <div>
            <h1 class="rms-title">
                <i class="i-Layers" style="color:#e37209;"></i>
                Raw Material Stock &mdash; Grade-Wise Matrix (SS &amp; GI Wire)
            </h1>
            <div class="rms-sub">Live store wire stock across grades (<strong>G304</strong> SS &amp; <strong>38B / 51A / 52B / 62A / 62B</strong> GI) with Coil/Pkg count &amp; Lot tags</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="rms-btn" href="<?php echo base_url('index.php/Welcome/home?Store/list_stock'); ?>"><i class="i-Box-Full"></i> Full Store Stock</a>
            <a class="rms-btn" href="<?php echo base_url('index.php/Welcome/home?Store/issue_request'); ?>">+ Issue RM</a>
            <button type="button" class="rms-btn" onclick="fun_export_xls()"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <div class="rms-kpi-grid">
        <div class="rms-kpi" style="border-left-color:#e37209;">
            <div class="k">Total RM Stock</div>
            <div class="v" style="color:#e37209;"><?php echo $fmt($kpi['total_qty'], 2); ?> Kg</div>
        </div>
        <div class="rms-kpi" style="border-left-color:#0284c7;">
            <div class="k">SS Wire (G304)</div>
            <div class="v" style="color:#0284c7;"><?php echo $fmt($kpi['ss_qty'], 2); ?> Kg</div>
        </div>
        <div class="rms-kpi" style="border-left-color:#d97706;">
            <div class="k">GI Wire (All Grades)</div>
            <div class="v" style="color:#d97706;"><?php echo $fmt($kpi['gi_qty'], 2); ?> Kg</div>
        </div>
        <div class="rms-kpi" style="border-left-color:#16a34a;">
            <div class="k">Total Coils / Pkgs</div>
            <div class="v" style="color:#16a34a;"><?php echo $fmt($kpi['total_pkg'], 0); ?></div>
        </div>
        <div class="rms-kpi" style="border-left-color:#7c3aed;">
            <div class="k">RM Valuation</div>
            <div class="v" style="color:#7c3aed;">₹<?php echo $fmt($kpi['total_cost'], 0); ?></div>
        </div>
    </div>

    <div class="rms-card">
        <div class="rms-toolbar">
            <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
                <button type="button" class="rms-btn active rms-mat-btn" data-mat="ALL" onclick="rmsSetMat('ALL', this)">All RM</button>
                <button type="button" class="rms-btn rms-mat-btn" data-mat="SS" onclick="rmsSetMat('SS', this)">SS Wire</button>
                <button type="button" class="rms-btn rms-mat-btn" data-mat="GI" onclick="rmsSetMat('GI', this)">GI Wire</button>
                <label style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;margin:0 0 0 8px;cursor:pointer;">
                    <input type="checkbox" id="rms_only_stock" onchange="rmsFilterRows()" style="width:15px;height:15px;accent-color:#e37209;">
                    Only In-Stock Rows
                </label>
            </div>
            <div>
                <input type="text" id="rms_search" class="rms-inp" placeholder="Search wire size / grade / lot..." oninput="rmsFilterRows()" style="min-width:220px;">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-sm rms-tbl" id="printed_table">
                <thead>
                    <tr>
                        <th style="width:36px;">#</th>
                        <th style="text-align:left;min-width:190px;">RM Wire Product</th>
                        <th style="width:60px;">Mat.</th>
                        <?php foreach ($grades as $g): ?>
                            <th style="min-width:84px;"><?php echo htmlspecialchars($g); ?></th>
                        <?php endforeach; ?>
                        <th class="rms-tot-col" style="min-width:105px;">Total (Kg)</th>
                        <th style="min-width:70px;">Coils</th>
                        <th style="min-width:110px;">Active Lots</th>
                    </tr>
                </thead>
                <tbody id="rmsBody">
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="<?php echo count($grades) + 6; ?>" class="text-center py-4" style="color:var(--erp-text-muted);">No active Raw Material products found.</td></tr>
                    <?php else: $i = 1; foreach ($rows as $r): ?>
                        <tr class="rms-row"
                            data-mat="<?php echo htmlspecialchars($r['mat_type']); ?>"
                            data-qty="<?php echo floatval($r['total_qty']); ?>"
                            data-search="<?php echo htmlspecialchars(strtolower($r['name'] . ' ' . $r['grade_tag'] . ' ' . implode(' ', $r['lots']))); ?>">
                            <td class="text-center" style="font-weight:700;color:var(--erp-text-muted);"><?php echo $i++; ?></td>
                            <td>
                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['name']); ?></strong>
                                <?php if (!empty($r['hsn'])): ?>
                                    <span style="font-size:10px;color:var(--erp-text-muted);margin-left:4px;">HSN <?php echo htmlspecialchars($r['hsn']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="<?php echo $r['mat_type'] === 'SS' ? 'rms-mat-ss' : 'rms-mat-gi'; ?>"><?php echo htmlspecialchars($r['mat_type']); ?></span>
                            </td>
                            <?php foreach ($grades as $g):
                                $cell = isset($r['cells'][$g]) ? $r['cells'][$g] : null;
                                $cq = $cell ? floatval($cell['qty']) : 0.0;
                                $cp = $cell ? floatval($cell['pkg']) : 0.0;
                            ?>
                                <td class="rms-qty-cell">
                                    <?php if ($cq > 0): ?>
                                        <span class="rms-qty-pos" title="<?php echo $cp > 0 ? ($cp . ' Coils/Pkg') : ''; ?>"><?php echo $fmt($cq, 2); ?></span>
                                    <?php else: ?>
                                        <span class="rms-qty-zero">—</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="rms-tot-col"><?php echo $r['total_qty'] > 0 ? $fmt($r['total_qty'], 2) : '<span class="rms-qty-zero">0.00</span>'; ?></td>
                            <td class="text-center" style="font-weight:700;"><?php echo $r['total_pkg'] > 0 ? $fmt($r['total_pkg'], 0) : '<span class="rms-qty-zero">0</span>'; ?></td>
                            <td style="font-size:11px;font-family:monospace;">
                                <?php echo !empty($r['lots']) ? htmlspecialchars(implode(', ', $r['lots'])) : '<span class="rms-qty-zero">-</span>'; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" style="text-align:right;">GRAND TOTAL:</th>
                        <?php foreach ($grades as $g): ?>
                            <th><?php echo $fmt($col_t[$g] ?? 0, 2); ?></th>
                        <?php endforeach; ?>
                        <th class="rms-tot-col"><?php echo $fmt($kpi['total_qty'], 2); ?> Kg</th>
                        <th style="text-align:center;"><?php echo $fmt($kpi['total_pkg'], 0); ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php $this->load->view('js/product_js'); ?>
<script>
(function(){
    var curMat = 'ALL';
    window.rmsSetMat = function(m, btn) {
        curMat = m;
        jQuery('.rms-mat-btn').removeClass('active');
        jQuery(btn).addClass('active');
        rmsFilterRows();
    };
    window.rmsFilterRows = function() {
        var q = (jQuery('#rms_search').val() || '').trim().toLowerCase();
        var onlyStk = jQuery('#rms_only_stock').is(':checked');
        jQuery('#rmsBody tr.rms-row').each(function() {
            var $tr = jQuery(this);
            var okMat = (curMat === 'ALL' || $tr.data('mat') === curMat);
            var okStk = (!onlyStk || parseFloat($tr.data('qty') || 0) > 0);
            var okQ   = (!q || String($tr.data('search') || '').indexOf(q) !== -1);
            $tr.toggle(okMat && okStk && okQ);
        });
    };
})();
</script>
