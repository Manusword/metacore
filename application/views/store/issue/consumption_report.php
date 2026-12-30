<?php
$rows       = isset($rows) && is_array($rows) ? $rows : array();
$dates_list = isset($dates_list) && is_array($dates_list) ? $dates_list : array();
$categories = isset($categories) && is_array($categories) ? $categories : array();
$sel_month  = isset($selected_month) ? intval($selected_month) : intval(date('m'));
$sel_year   = isset($selected_year) ? intval($selected_year) : intval(date('Y'));
$sel_ptype  = isset($selected_product_type) ? $selected_product_type : 'All';
$sel_cat    = isset($selected_category_id) ? intval($selected_category_id) : 0;
$month_lbl  = isset($month_label) ? $month_label : date('F Y');
$tcnt       = isset($type_counts) && is_array($type_counts) ? $type_counts : array('All'=>0,'RM'=>0,'Consumable'=>0,'FG'=>0,'Other'=>0);
$kpi        = isset($kpi) && is_array($kpi) ? $kpi : array('skus'=>0,'month_issued'=>0,'curr_stock'=>0,'alerts'=>0);
$fmt        = function($n, $dec = 2) { return function_exists('ind_num') ? ind_num($n, $dec) : number_format(floatval($n), $dec); };

$months = array(
    1=>'January', 2=>'February', 3=>'March', 4=>'April', 5=>'May', 6=>'June',
    7=>'July', 8=>'August', 9=>'September', 10=>'October', 11=>'November', 12=>'December'
);
$cur_y = intval(date('Y'));
?>
<style>
.cr-wrap { padding: 14px 16px 34px; color: var(--erp-text, #1e293b); }
.cr-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.cr-title { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
.cr-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin-top: 3px; }
.cr-pill {
    display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 800;
    background: rgba(227,114,9,0.14); color: #c25e00; border: 1px solid rgba(227,114,9,0.35);
}
html[data-theme="dark"] .cr-pill { color: #fb923c; background: rgba(227,114,9,0.22); }
.cr-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 14px;
}
.cr-lbl { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.3px; color: var(--erp-text-muted, #64748b); margin-bottom: 4px; }
.cr-wrap .form-control, .cr-wrap select.form-control {
    background-color: var(--erp-input-bg, #f8fafc) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border-radius: 7px !important; height: 34px; font-size: 12.5px; padding: 4px 9px;
}
html[data-theme="dark"] .cr-wrap .form-control, html[data-theme="dark"] .cr-wrap select.form-control {
    background-color: var(--erp-surface-2, #1e293b) !important;
    color: var(--erp-text-strong, #f8fafc) !important;
}
.cr-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b) !important;
}
.cr-btn:hover { border-color: #e37209; color: #e37209 !important; }
.cr-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.cr-btn-primary:hover { background: #c85f04; color: #fff !important; }

.cr-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(145px, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 768px) { .cr-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
.cr-kpi {
    padding: 11px 14px; border-radius: 10px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-left: 4px solid #e37209;
}
.cr-kpi .k { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.cr-kpi .v { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; font-variant-numeric: tabular-nums; }

/* High-contrast Consumption Matrix Table (Light & Dark) */
.cr-tbl { width: 100%; border-collapse: collapse; font-size: 11.5px; }
.cr-tbl thead th {
    background: var(--erp-surface-2, #f1f5f9) !important;
    color: var(--erp-text-strong, #0f172a) !important;
    border: 1px solid var(--erp-border-strong, #cbd5e1) !important;
    padding: 6px 5px !important; font-size: 10.5px; font-weight: 800; text-align: center; white-space: nowrap;
}
.cr-tbl thead th.cr-stk-th {
    background: rgba(227, 114, 9, 0.16) !important;
    color: #c25e00 !important;
}
html[data-theme="dark"] .cr-tbl thead th.cr-stk-th {
    background: rgba(227, 114, 9, 0.24) !important;
    color: #fb923c !important;
}
.cr-tbl tbody td {
    border: 1px solid var(--erp-border, #e2e8f0) !important;
    padding: 6px 5px !important; vertical-align: middle !important;
    color: var(--erp-text-strong, #0f172a);
    font-variant-numeric: tabular-nums;
}
.cr-tbl tbody tr:hover td {
    background: rgba(227, 114, 9, 0.06) !important;
}
html[data-theme="dark"] .cr-tbl tbody tr:hover td {
    background: rgba(255, 255, 255, 0.05) !important;
}
.cr-day-hit {
    background: rgba(2, 132, 199, 0.14) !important;
    color: #0369a1 !important;
    font-weight: 900 !important;
}
html[data-theme="dark"] .cr-day-hit {
    background: rgba(56, 189, 248, 0.22) !important;
    color: #7dd3fc !important;
}
.cr-day-zero { color: var(--erp-text-muted, #94a3b8); opacity: 0.38; }
.cr-tot-iss {
    font-weight: 900 !important;
    color: #0f172a !important;
    background: rgba(99, 102, 241, 0.09) !important;
}
html[data-theme="dark"] .cr-tot-iss {
    color: #c7d2fe !important;
    background: rgba(99, 102, 241, 0.2) !important;
}
.cr-cur-stk {
    font-weight: 900 !important;
    font-size: 12.5px !important;
    color: #c25e00 !important;
    background: rgba(227, 114, 9, 0.09) !important;
}
html[data-theme="dark"] .cr-cur-stk {
    color: #fb923c !important;
    background: rgba(227, 114, 9, 0.18) !important;
}
.cr-pt-tag {
    display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 9.5px; font-weight: 800;
}
.cr-pt-RM         { background: rgba(37,99,235,0.14); color: #2563eb; }
.cr-pt-Consumable { background: rgba(217,119,6,0.16); color: #b45309; }
.cr-pt-FG         { background: rgba(22,163,74,0.15); color: #15803d; }
.cr-pt-Other      { background: rgba(100,116,139,0.16); color: #475569; }
html[data-theme="dark"] .cr-pt-RM         { color: #60a5fa; }
html[data-theme="dark"] .cr-pt-Consumable { color: #fbbf24; }
html[data-theme="dark"] .cr-pt-FG         { color: #4ade80; }
html[data-theme="dark"] .cr-pt-Other      { color: #cbd5e1; }

.cr-badge { display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 10px; font-weight: 800; white-space: nowrap; }
.cr-b-critical  { background: #dc2626; color: #fff; }
.cr-b-low_stock { background: #ea580c; color: #fff; }
.cr-b-low_days  { background: #0284c7; color: #fff; }
.cr-b-safe      { background: rgba(22,163,74,0.16); color: #15803d; border: 1px solid rgba(22,163,74,0.35); }
html[data-theme="dark"] .cr-b-safe { color: #4ade80; }

.cr-tr-up   { color: #d97706; font-weight: 800; }
.cr-tr-down { color: #16a34a; font-weight: 800; }
.cr-tr-flat { color: var(--erp-text-muted, #64748b); }
html[data-theme="dark"] .cr-tr-up   { color: #fbbf24; }
html[data-theme="dark"] .cr-tr-down { color: #4ade80; }
</style>

<div class="main-content cr-wrap">
    <div class="cr-top">
        <div>
            <h1 class="cr-title">
                <i class="i-Bar-Chart" style="color:#e37209;"></i>
                Store Issue Consumption &amp; Stock Analysis
                <span class="cr-pill"><?php echo htmlspecialchars($month_lbl); ?></span>
            </h1>
            <div class="cr-sub">Month-wise daily issue break-up, 3-month average comparison, current stock &amp; reorder alerts across RM, Consumable, FG &amp; Other</div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="cr-btn" href="<?php echo base_url('index.php/Welcome/home?Store/issue_list'); ?>"><i class="i-Receipt-4"></i> Issue Register</a>
            <button type="button" class="cr-btn" onclick="crExportExcel()"><i class="i-File-Excel"></i> Export Excel</button>
        </div>
    </div>

    <!-- Filter Bar (Month, Year, Product Type Select, Product Category Select, Instant Search) -->
    <div class="cr-card">
        <div class="row align-items-end" style="row-gap:10px;">
            <div class="col-md-2 col-6">
                <label class="cr-lbl" for="cr_month">Month</label>
                <select class="form-control" id="cr_month">
                    <?php foreach ($months as $mnum => $mname): ?>
                        <option value="<?php echo $mnum; ?>" <?php echo ($sel_month === $mnum) ? 'selected' : ''; ?>><?php echo $mname; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="cr-lbl" for="cr_year">Year</label>
                <select class="form-control" id="cr_year">
                    <?php for ($y = $cur_y + 1; $y >= 2023; $y--): ?>
                        <option value="<?php echo $y; ?>" <?php echo ($sel_year === $y) ? 'selected' : ''; ?>><?php echo $y; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="cr-lbl" for="cr_ptype">Product Type</label>
                <select class="form-control" id="cr_ptype" onchange="crApplyFilter()">
                    <option value="All" <?php echo ($sel_ptype === 'All') ? 'selected' : ''; ?>>All Types (<?php echo intval($tcnt['All']); ?>)</option>
                    <option value="RM" <?php echo ($sel_ptype === 'RM') ? 'selected' : ''; ?>>Raw Material — RM (<?php echo intval($tcnt['RM']); ?>)</option>
                    <option value="Consumable" <?php echo ($sel_ptype === 'Consumable') ? 'selected' : ''; ?>>Consumables (<?php echo intval($tcnt['Consumable']); ?>)</option>
                    <option value="FG" <?php echo ($sel_ptype === 'FG') ? 'selected' : ''; ?>>Finished Goods — FG (<?php echo intval($tcnt['FG']); ?>)</option>
                    <option value="Other" <?php echo ($sel_ptype === 'Other') ? 'selected' : ''; ?>>Other (<?php echo intval($tcnt['Other']); ?>)</option>
                </select>
            </div>
            <div class="col-md-2 col-6">
                <label class="cr-lbl" for="cr_cat">Product Category</label>
                <select class="form-control" id="cr_cat" onchange="crApplyFilter()">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo intval($c['category_id']); ?>" <?php echo ($sel_cat === intval($c['category_id'])) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 col-8">
                <label class="cr-lbl" for="cr_search">Quick Item Search</label>
                <input type="text" class="form-control" id="cr_search" placeholder="Filter item name..." oninput="crClientFilter()">
            </div>
            <div class="col-md-2 col-4" style="display:flex;gap:6px;align-items:center;justify-content:flex-end;">
                <button type="button" class="cr-btn cr-btn-primary" onclick="crApplyFilter()" style="width:100%;justify-content:center;">🔍 Load</button>
            </div>
        </div>
        <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:14px;align-items:center;font-size:12px;">
            <label style="display:inline-flex;align-items:center;gap:6px;font-weight:700;cursor:pointer;margin:0;">
                <input type="checkbox" id="cr_only_issued" onchange="crClientFilter()" style="width:15px;height:15px;accent-color:#e37209;">
                Show Only Issued Items (This Month &gt; 0)
            </label>
            <label style="display:inline-flex;align-items:center;gap:6px;font-weight:700;cursor:pointer;margin:0;">
                <input type="checkbox" id="cr_only_alerts" onchange="crClientFilter()" style="width:15px;height:15px;accent-color:#dc2626;">
                Show Only Low / Reorder Alerts
            </label>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="cr-kpi-grid">
        <div class="cr-kpi" style="border-left-color:#6366f1;">
            <div class="k">Active Items Shown</div>
            <div class="v"><?php echo number_format($kpi['skus']); ?></div>
        </div>
        <div class="cr-kpi" style="border-left-color:#0284c7;">
            <div class="k">Month Total Issued</div>
            <div class="v" style="color:#0284c7;"><?php echo $fmt($kpi['month_issued'], 2); ?></div>
        </div>
        <div class="cr-kpi" style="border-left-color:#e37209;">
            <div class="k">Current Store Stock</div>
            <div class="v" style="color:#e37209;"><?php echo $fmt($kpi['curr_stock'], 2); ?></div>
        </div>
        <div class="cr-kpi" style="border-left-color:#dc2626;">
            <div class="k">Reorder / Low Alerts</div>
            <div class="v" style="color:<?php echo intval($kpi['alerts']) > 0 ? '#dc2626' : '#16a34a'; ?>;"><?php echo number_format($kpi['alerts']); ?></div>
        </div>
    </div>

    <!-- Consumption Table -->
    <div class="cr-card" style="padding:12px;">
        <div class="table-responsive">
            <table class="table table-bordered table-sm text-center cr-tbl" id="crMainTable">
                <thead>
                    <tr>
                        <th rowspan="2" style="width:32px;">#</th>
                        <th rowspan="2" style="text-align:left;min-width:175px;">Item / Product Name</th>
                        <th rowspan="2" style="min-width:74px;">Type / Cat</th>
                        <th rowspan="2" style="min-width:66px;">3-Mon Avg</th>
                        <th rowspan="2" style="min-width:66px;">Prev Mon</th>
                        <th colspan="<?php echo count($dates_list); ?>">Daily Issue Break-up (<?php echo htmlspecialchars($month_lbl); ?>)</th>
                        <th rowspan="2" style="min-width:74px;">Total Issued</th>
                        <th rowspan="2" style="min-width:66px;">Trend</th>
                        <th rowspan="2" class="cr-stk-th" style="min-width:82px;">Current Stock</th>
                        <th rowspan="2" style="min-width:95px;">Min / Re / Max</th>
                        <th rowspan="2" style="min-width:68px;">Days Left</th>
                        <th rowspan="2" style="min-width:84px;">Status</th>
                    </tr>
                    <tr>
                        <?php foreach ($dates_list as $date_str): ?>
                            <th style="font-size:9.5px;min-width:24px;padding:3px 2px !important;" title="<?php echo date('d M Y', strtotime($date_str)); ?>"><?php echo date('d', strtotime($date_str)); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody id="crTableBody">
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="<?php echo 11 + count($dates_list); ?>" class="text-center py-4" style="color:var(--erp-text-muted);">
                                No active products found for selected filters.
                            </td>
                        </tr>
                    <?php else: $cnt = 1; foreach ($rows as $p): ?>
                        <tr class="cr-row"
                            data-name="<?php echo htmlspecialchars(strtolower($p['name'] . ' ' . $p['category_name'])); ?>"
                            data-issued="<?php echo floatval($p['current_total']); ?>"
                            data-alert="<?php echo ($p['reorder_status'] !== 'safe') ? '1' : '0'; ?>">
                            <td style="color:var(--erp-text-muted);font-weight:700;"><?php echo $cnt++; ?></td>
                            <td style="text-align:left;">
                                <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($p['name']); ?></strong>
                                <?php if (!empty($p['unit_name'])): ?>
                                    <span style="font-size:10px;color:var(--erp-text-muted);"> (<?php echo htmlspecialchars($p['unit_name']); ?>)</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cr-pt-tag cr-pt-<?php echo htmlspecialchars($p['product_type']); ?>"><?php echo htmlspecialchars($p['product_type']); ?></span>
                                <div style="font-size:9.5px;color:var(--erp-text-muted);margin-top:1px;"><?php echo htmlspecialchars($p['category_name']); ?></div>
                            </td>
                            <td><?php echo $fmt($p['three_month_avg'], 2); ?></td>
                            <td><?php echo $fmt($p['last_month_qty'], 2); ?></td>
                            <?php foreach ($dates_list as $date_str):
                                $iq = isset($p['daily_issues'][$date_str]) ? floatval($p['daily_issues'][$date_str]) : 0.0;
                            ?>
                                <?php if ($iq > 0): ?>
                                    <td class="cr-day-hit" title="<?php echo date('d M', strtotime($date_str)) . ': ' . $fmt($iq, 2); ?>"><?php echo $fmt($iq, ($iq == floor($iq) ? 0 : 1)); ?></td>
                                <?php else: ?>
                                    <td class="cr-day-zero">-</td>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <td class="cr-tot-iss"><?php echo $fmt($p['current_total'], 2); ?></td>
                            <td><span class="cr-tr-<?php echo htmlspecialchars($p['comparison_state']); ?>"><?php echo htmlspecialchars($p['comparison_text']); ?></span></td>
                            <td class="cr-cur-stk"><?php echo $fmt($p['current_stock'], 2); ?></td>
                            <td style="font-size:10.5px;white-space:nowrap;">
                                <?php echo number_format($p['economic'], 0) . ' / <strong>' . number_format($p['reorder'], 0) . '</strong> / ' . number_format($p['max_level'], 0); ?>
                            </td>
                            <td>
                                <?php if ($p['days_left'] === 'N/A'): ?>
                                    <span style="color:var(--erp-text-muted);">-</span>
                                <?php else:
                                    $dl = floatval($p['days_left']);
                                    $dcls = ($dl <= 7) ? 'cr-b-critical' : (($dl <= 20) ? 'cr-b-low_stock' : 'cr-b-safe');
                                ?>
                                    <span class="cr-badge <?php echo $dcls; ?>"><?php echo $dl; ?>d</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="cr-badge cr-b-<?php echo htmlspecialchars($p['reorder_status']); ?>"><?php echo htmlspecialchars($p['badge_text']); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
<script>
window.crApplyFilter = function() {
    var m  = document.getElementById('cr_month').value;
    var y  = document.getElementById('cr_year').value;
    var pt = document.getElementById('cr_ptype').value;
    var ct = document.getElementById('cr_cat').value;
    var url = 'Store/issue_consumption_report?month=' + encodeURIComponent(m)
            + '&year=' + encodeURIComponent(y)
            + '&product_type=' + encodeURIComponent(pt)
            + '&category_id=' + encodeURIComponent(ct);
    if (typeof showPage === 'function') showPage(url);
    else window.location.href = '<?php echo base_url("index.php/Welcome/home?"); ?>' + url;
};

window.crClientFilter = function() {
    var q = (document.getElementById('cr_search').value || '').trim().toLowerCase();
    var onlyIss = document.getElementById('cr_only_issued').checked;
    var onlyAlt = document.getElementById('cr_only_alerts').checked;
    document.querySelectorAll('#crTableBody tr.cr-row').forEach(function(tr) {
        var okQ = (!q || String(tr.getAttribute('data-name') || '').indexOf(q) !== -1);
        var okI = (!onlyIss || parseFloat(tr.getAttribute('data-issued') || 0) > 0);
        var okA = (!onlyAlt || tr.getAttribute('data-alert') === '1');
        tr.style.display = (okQ && okI && okA) ? '' : 'none';
    });
};

window.crExportExcel = function() {
    var tbl = document.getElementById('crMainTable');
    if (!tbl || typeof XLSX === 'undefined') { alert('Excel library loading, please try again.'); return; }
    var wb = XLSX.utils.book_new();
    var ws = XLSX.utils.table_to_sheet(tbl, { raw: true });
    XLSX.utils.book_append_sheet(wb, ws, 'Consumption');
    var fname = 'Store_Consumption_<?php echo $sel_year . "_" . str_pad((string)$sel_month, 2, "0", STR_PAD_LEFT) . "_" . preg_replace("/[^A-Za-z0-9]/", "", $sel_ptype); ?>.xlsx';
    XLSX.writeFile(wb, fname);
};
</script>
