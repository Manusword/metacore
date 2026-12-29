<?php
$k = $kpi ?? array();
$logs_list = $logs ?? array();
$qc_list   = $qc_failed ?? array();
$par_list  = $pareto ?? array();
$mc_map    = $by_machine ?? array();
$disp_map  = $by_disp ?? array();
$flt       = $filters ?? array();
?>
<style>
.rb-wrap { padding: 12px 14px 30px; color: var(--erp-text); }
.rb-hero {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 4px solid #dc2626;
    border-radius: 12px; padding: 12px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
}
.rb-hero h4 { margin: 0; font-size: 17px; font-weight: 800; color: var(--erp-text-strong); }
.rb-hero p  { margin: 2px 0 0; font-size: 11.5px; color: var(--erp-text-muted); }
.rb-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1200px) { .rb-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 650px)  { .rb-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.rb-kpi {
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #dc2626;
    border-radius: 10px; padding: 10px 13px; box-shadow: var(--erp-shadow);
}
.rb-kpi.amber { border-left-color: #f59e0b; }
.rb-kpi.green { border-left-color: #10b981; }
.rb-kpi.cyan  { border-left-color: #06b6d4; }
.rb-kpi.purple{ border-left-color: #8b5cf6; }
.rb-kpi .kl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
.rb-kpi .kv { font-size: 18px; font-weight: 800; color: var(--erp-text-strong); margin: 3px 0 1px; line-height: 1.15; }
.rb-kpi .ks { font-size: 10.5px; color: var(--erp-text-muted); }

.rb-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 12px; padding: 13px 15px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
}
.rb-sec {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    font-size: 12px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-strong);
    padding-bottom: 8px; margin-bottom: 10px; border-bottom: 1px solid var(--erp-border);
}
.rb-inp {
    width: 100%; height: 32px; padding: 4px 8px; font-size: 12px; border-radius: 7px;
    background: var(--erp-input-bg, var(--erp-surface-2)); color: var(--erp-text-strong);
    border: 1px solid var(--erp-border-strong);
}
.rb-lbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); margin-bottom: 3px; }
.rb-tbl { width: 100%; border-collapse: collapse; font-size: 11.8px; }
.rb-tbl th {
    background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
    font-weight: 800; text-transform: uppercase; padding: 7px 8px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
}
.rb-tbl td { padding: 7px 8px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
.rb-badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 800; }
.rb-badge.open   { background: var(--erp-red-soft); color: var(--erp-red); }
.rb-badge.closed { background: var(--erp-green-soft); color: var(--erp-green); }
.rb-badge.rework { background: var(--erp-cyan-soft); color: var(--erp-cyan); }
.rb-badge.scrap  { background: var(--erp-amber-soft); color: var(--erp-amber); }
</style>

<div class="main-content rb-wrap">
    <!-- Top Hero + Filters -->
    <div class="rb-hero">
        <div>
            <h4>🗑️ Red Bin Analysis — Internal Rejection &amp; Defect Analysis</h4>
            <p>Shop-floor rejected spools caught before dispatch, 80/20 Defect Pareto, Rework vs Scrap disposition &amp; Root Cause tracker</p>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
            <input type="date" id="rb_fdate" class="rb-inp" style="width:130px;" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="font-size:11px; color:var(--erp-text-muted);">to</span>
            <input type="date" id="rb_tdate" class="rb-inp" style="width:130px;" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="btn btn-sm btn-primary" onclick="rbReload()">Apply</button>
            <button type="button" class="btn btn-sm btn-danger" onclick="$('#rb_entry_card').slideToggle(150);">+ Add Red Bin Entry</button>
            <a href="<?php echo base_url('index.php/Redbin/print_sheet?from_date=' . urlencode($from_date) . '&to_date=' . urlencode($to_date)); ?>" target="_blank" rel="noopener" class="iso-link-btn">🖨 Print ISO Red Bin Sheet</a>
        </div>
    </div>

    <!-- 6 KPI Cards -->
    <div class="rb-kpis">
        <div class="rb-kpi">
            <div class="kl">Red Bin Logged</div>
            <div class="kv" style="color:var(--erp-red);"><?php echo ind_num($k['red_bin_kg'] ?? 0, 1); ?> Kg</div>
            <div class="ks"><?php echo ind_num($k['red_bin_spools'] ?? 0); ?> Spool(s) logged</div>
        </div>
        <div class="rb-kpi amber">
            <div class="kl">QC Failed Spools (Live)</div>
            <div class="kv" style="color:var(--erp-amber);"><?php echo ind_num($k['qc_fail_cnt'] ?? 0); ?> Spools</div>
            <div class="ks"><?php echo ind_num($k['qc_fail_kg'] ?? 0, 1); ?> Kg in qc_test1</div>
        </div>
        <div class="rb-kpi purple">
            <div class="kl">Internal PPM &amp; Scrap</div>
            <div class="kv"><?php echo ind_num($k['internal_ppm'] ?? 0); ?> <span style="font-size:11px;font-weight:700;">PPM</span></div>
            <div class="ks">Floor Scrap: <?php echo ind_num($k['prod_scrap_kg'] ?? 0, 1); ?> Kg</div>
        </div>
        <div class="rb-kpi green">
            <div class="kl">Saved via Rework</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo ind_num($k['rework_kg'] ?? 0, 1); ?> Kg</div>
            <div class="ks">Rewind / Recovered</div>
        </div>
        <div class="rb-kpi cyan">
            <div class="kl">Top Defect / Machine</div>
            <div class="kv" style="font-size:13.5px;"><?php echo htmlspecialchars($k['top_defect'] ?? 'None'); ?></div>
            <div class="ks">M/C: <b><?php echo htmlspecialchars($k['top_machine'] ?? 'None'); ?></b></div>
        </div>
        <div class="rb-kpi">
            <div class="kl">Action Status</div>
            <div class="kv" style="color:<?php echo intval($k['open_cnt'] ?? 0) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo intval($k['open_cnt'] ?? 0); ?> Open</div>
            <div class="ks"><?php echo intval($k['closed_cnt'] ?? 0); ?> Closed Actions</div>
        </div>
    </div>

    <!-- Collapsible Add / Edit Red Bin Entry Form -->
    <div class="rb-card" id="rb_entry_card" style="display:none; border-left:4px solid #e37209;">
        <div class="rb-sec">
            <span>➕ Log Red Bin Rejection / Defect Entry</span>
            <button type="button" class="btn btn-xs btn-outline-secondary" onclick="$('#rb_entry_card').slideUp(120);">Hide</button>
        </div>
        <form id="rb_form" onsubmit="return rbSave(event);">
            <input type="hidden" name="id" id="rb_id" value="0">
            <div class="row" style="row-gap:8px;">
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Date *</label>
                    <input type="date" name="entry_date" id="rb_date" class="rb-inp" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-1 col-6">
                    <label class="rb-lbl">Shift</label>
                    <select name="shift" id="rb_shift" class="rb-inp"><option value="A">A</option><option value="B">B</option></select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Machine *</label>
                    <select name="mc_id" id="rb_mc_id" class="rb-inp">
                        <option value="0">-- Select Machine --</option>
                        <?php foreach ($machines as $m): ?>
                            <option value="<?php echo intval($m['mc_id']); ?>"><?php echo htmlspecialchars($m['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-6">
                    <label class="rb-lbl">FG Product (Rope / Strand)</label>
                    <select name="product_id" id="rb_product_id" class="rb-inp">
                        <option value="0">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?php echo intval($p['product_id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Spool / Lot No.</label>
                    <input type="text" name="spool_lot_no" id="rb_spool_no" class="rb-inp" placeholder="e.g. SP-04">
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Grade</label>
                    <input type="text" name="grade_name" id="rb_grade" class="rb-inp" placeholder="62A / G304">
                </div>

                <div class="col-md-3 col-6">
                    <label class="rb-lbl">Defect Category *</label>
                    <select name="defect_category" id="rb_defect" class="rb-inp" required>
                        <?php foreach ($defects as $df): ?>
                            <option value="<?php echo htmlspecialchars($df); ?>"><?php echo htmlspecialchars($df); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Rejected Qty (Kg) *</label>
                    <input type="number" step="0.01" min="0" name="qty_kg" id="rb_qty" class="rb-inp" required placeholder="0.00">
                </div>
                <div class="col-md-1 col-6">
                    <label class="rb-lbl">Spools</label>
                    <input type="number" min="1" name="spool_count" id="rb_spools" class="rb-inp" value="1">
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Disposition</label>
                    <select name="disposition" id="rb_disp" class="rb-inp">
                        <option value="Scrap">Scrap</option>
                        <option value="Rework / Rewind">Rework / Rewind</option>
                        <option value="Downgrade">Downgrade</option>
                        <option value="Hold / MRB">Hold / MRB</option>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="rb-lbl">Status</label>
                    <select name="status" id="rb_status" class="rb-inp">
                        <option value="Open">Open</option>
                        <option value="Closed">Closed</option>
                    </select>
                </div>
                <div class="col-md-2 col-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-sm btn-danger w-100" style="height:32px; font-weight:700;">💾 Save Entry</button>
                </div>

                <div class="col-md-6">
                    <label class="rb-lbl">Root Cause</label>
                    <input type="text" name="root_cause" id="rb_rc" class="rb-inp" placeholder="e.g. Loose bobbin tensioner / worn closing die">
                </div>
                <div class="col-md-6">
                    <label class="rb-lbl">Corrective Action</label>
                    <input type="text" name="corrective_action" id="rb_ca" class="rb-inp" placeholder="e.g. Replaced tensioner spring &amp; re-checked wire tension">
                </div>
            </div>
        </form>
    </div>

    <!-- Charts Row: Defect Pareto + Machine-Wise Rejection -->
    <div class="row">
        <div class="col-lg-7 mb-3">
            <div class="rb-card h-100 mb-0">
                <div class="rb-sec">
                    <span>📊 Defect-Wise Pareto Analysis (80/20 Rule)</span>
                    <span style="font-size:10.5px; color:var(--erp-text-muted); text-transform:none;">Red Bars = Kg • Orange Line = Cumulative %</span>
                </div>
                <div id="rbParetoChart" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-5 mb-3">
            <div class="rb-card h-100 mb-0">
                <div class="rb-sec">
                    <span>⚙️ Machine-Wise Rejection &amp; Scrap (Kg)</span>
                    <span style="font-size:10.5px; color:var(--erp-text-muted); text-transform:none;">Red Bin + QC Fail + Floor Scrap</span>
                </div>
                <div id="rbMcChart" style="min-height:255px;"></div>
            </div>
        </div>
    </div>

    <!-- Live QC Failed Spools Feed (1-Click Log to Red Bin) -->
    <?php if (!empty($qc_list)): ?>
    <div class="rb-card" style="border-left:4px solid #f59e0b;">
        <div class="rb-sec">
            <span>🔬 Live QC Failed Spools (from FG Spool QC — 1-Click Log to Red Bin)</span>
            <span style="font-size:11px; color:var(--erp-text-muted);"><?php echo count($qc_list); ?> spool(s)</span>
        </div>
        <div class="table-responsive">
            <table class="rb-tbl">
                <thead>
                    <tr>
                        <th>Date / Shift</th><th>Machine</th><th>Spool / Batch</th><th>Product &amp; Grade</th>
                        <th class="text-right">Wt (Kg)</th><th>NC Reason</th><th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qc_list as $q): ?>
                    <tr>
                        <td><?php echo date('d-m-Y', strtotime($q['entry_date'])); ?> <small>(<?php echo htmlspecialchars($q['shift']); ?>)</small></td>
                        <td><strong><?php echo htmlspecialchars($q['mc_name']); ?></strong></td>
                        <td><b><?php echo htmlspecialchars($q['coil_no']); ?></b> <small style="color:var(--erp-text-muted);">(<?php echo htmlspecialchars($q['qc_batch_no']); ?>)</small></td>
                        <td><?php echo htmlspecialchars($q['product_name']); ?> <?php if ($q['grade_name'] !== '') echo '• ' . htmlspecialchars($q['grade_name']); ?></td>
                        <td class="text-right"><strong><?php echo ind_num($q['coil_weight'], 2); ?></strong></td>
                        <td style="color:var(--erp-red);"><?php echo htmlspecialchars($q['nc_reason'] ?: 'QC Fail'); ?></td>
                        <td class="text-center">
                            <button type="button" class="btn btn-xs btn-outline-danger"
                                onclick='rbPrefillFromQc(<?php echo json_encode($q, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>+ Log to Red Bin</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Red Bin Register Table -->
    <div class="rb-card">
        <div class="rb-sec">
            <span>📋 Red Bin Analysis Register (<?php echo count($logs_list); ?> Entries)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Review all Open Red Bin items daily before shift handover</span>
        </div>
        <div class="table-responsive">
            <table class="rb-tbl">
                <thead>
                    <tr>
                        <th>#</th><th>Date / Shift</th><th>Machine</th><th>Product &amp; Spool</th>
                        <th>Defect Category</th><th class="text-right">Qty (Kg)</th><th>Disposition</th>
                        <th>Root Cause &amp; Action</th><th class="text-center">Status</th><th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs_list)): ?>
                        <tr><td colspan="10" class="text-center" style="padding:26px; color:var(--erp-text-muted);">No Red Bin entries for this period. Click <b>"+ Add Red Bin Entry"</b> above to log one.</td></tr>
                    <?php else: $sn = 1; foreach ($logs_list as $l): ?>
                        <tr>
                            <td><?php echo $sn++; ?></td>
                            <td style="white-space:nowrap;"><?php echo date('d-m-Y', strtotime($l['entry_date'])); ?><br><small style="color:var(--erp-text-muted);">Shift <?php echo htmlspecialchars($l['shift']); ?></small></td>
                            <td><strong><?php echo htmlspecialchars($l['mc_name'] ?: '-'); ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($l['product_name'] ?: '-'); ?></strong>
                                <?php if ($l['grade_name'] !== '') echo ' <small>(' . htmlspecialchars($l['grade_name']) . ')</small>'; ?>
                                <?php if ($l['spool_lot_no'] !== ''): ?><br><small style="color:var(--erp-cyan);">Spool/Lot: <?php echo htmlspecialchars($l['spool_lot_no']); ?></small><?php endif; ?>
                            </td>
                            <td><strong style="color:var(--erp-red);"><?php echo htmlspecialchars($l['defect_category']); ?></strong></td>
                            <td class="text-right" style="white-space:nowrap;"><strong><?php echo ind_num($l['qty_kg'], 2); ?> Kg</strong><br><small style="color:var(--erp-text-muted);"><?php echo intval($l['spool_count']); ?> Spool(s)</small></td>
                            <td><span class="rb-badge <?php echo stripos($l['disposition'], 'Rework') !== false ? 'rework' : 'scrap'; ?>"><?php echo htmlspecialchars($l['disposition']); ?></span></td>
                            <td style="max-width:250px; font-size:11px;">
                                <?php if ($l['root_cause'] !== ''): ?><div><b>RC:</b> <?php echo htmlspecialchars($l['root_cause']); ?></div><?php endif; ?>
                                <?php if ($l['corrective_action'] !== ''): ?><div style="color:var(--erp-green);"><b>CA:</b> <?php echo htmlspecialchars($l['corrective_action']); ?></div><?php endif; ?>
                                <?php if ($l['root_cause'] === '' && $l['corrective_action'] === ''): ?><span style="color:var(--erp-text-muted);">-</span><?php endif; ?>
                            </td>
                            <td class="text-center"><span class="rb-badge <?php echo strcasecmp($l['status'], 'Closed') === 0 ? 'closed' : 'open'; ?>"><?php echo htmlspecialchars($l['status']); ?></span></td>
                            <td class="text-center" style="white-space:nowrap;">
                                <button type="button" class="btn btn-xs btn-outline-warning" onclick='openWhyWhyModal("redbin", <?php echo intval($l["id"]); ?>, <?php echo json_encode(($l["defect_category"] ?? "") . " — " . ($l["product_name"] ?? "")); ?>, <?php echo json_encode($l["mc_name"] ?? ""); ?>)'>🔍 5-Why</button>
                                <?php if (strcasecmp($l['status'], 'Closed') !== 0): ?>
                                    <button type="button" class="btn btn-xs btn-outline-success" onclick="rbClose(<?php echo intval($l['id']); ?>)">✓ Close</button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-xs btn-outline-danger" onclick="rbDel(<?php echo intval($l['id']); ?>)">&times;</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function rbReload() {
    var f = $('#rb_fdate').val(), t = $('#rb_tdate').val();
    showPage('Redbin/index?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
}
function rbPrefillFromQc(q) {
    $('#rb_entry_card').slideDown(150);
    $('#rb_id').val(0);
    if (q.entry_date) $('#rb_date').val(String(q.entry_date).slice(0, 10));
    if (q.shift) $('#rb_shift').val(q.shift);
    if (q.mc_no) $('#rb_mc_id').val(q.mc_no);
    if (q.product_id) $('#rb_product_id').val(q.product_id);
    $('#rb_spool_no').val(q.coil_no || '');
    $('#rb_grade').val(q.grade_name || '');
    $('#rb_qty').val(parseFloat(q.coil_weight || 0).toFixed(2));
    $('#rb_spools').val(1);
    $('#rb_rc').val(q.nc_reason || '');
    $('html, body').animate({ scrollTop: $('#rb_entry_card').offset().top - 80 }, 250);
}
function rbSave(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Redbin/save"); ?>', $('#rb_form').serialize(), function(r) {
        if (r && r.ok) { rbReload(); }
        else alert((r && r.message) ? r.message : 'Save failed');
    }, 'json').fail(function(){ alert('Network error'); });
    return false;
}
function rbClose(id) {
    var ca = prompt('Enter Corrective Action:', '');
    if (ca === null) return;
    $.post('<?php echo base_url("index.php/Redbin/close_item"); ?>', { id: id, corrective_action: ca }, function(r) {
        if (r && r.ok) rbReload();
        else alert((r && r.message) ? r.message : 'Failed');
    }, 'json');
}
function rbDel(id) {
    if (!confirm('Delete this Red Bin entry?')) return;
    $.post('<?php echo base_url("index.php/Redbin/delete_item"); ?>', { id: id }, function(r) {
        if (r && r.ok) rbReload();
    }, 'json');
}

(function initRedBinCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var pareto = <?php echo json_encode($par_list); ?>;
    var mcMap  = <?php echo json_encode($mc_map); ?>;

    var el1 = document.querySelector('#rbParetoChart');
    if (el1) {
        if (pareto && pareto.length) {
            new ApexCharts(el1, {
                chart: { type: 'line', height: 255, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [
                    { name: 'Rejected Kg', type: 'column', data: pareto.map(function(r){ return parseFloat(r.kg || 0); }) },
                    { name: 'Cumulative %', type: 'line', data: pareto.map(function(r){ return parseFloat(r.cum_pct || 0); }) }
                ],
                colors: ['#dc2626', '#e37209'],
                stroke: { width: [0, 3], curve: 'smooth' },
                plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                xaxis: { categories: pareto.map(function(r){ return r.defect; }), labels: { rotate: -25, style: { fontSize: '10px' } } },
                yaxis: [
                    { title: { text: 'Kg' }, min: 0 },
                    { opposite: true, title: { text: 'Cumulative %' }, min: 0, max: 100 }
                ],
                grid: { borderColor: gridClr },
                legend: { position: 'top' }
            }).render();
        } else {
            el1.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No rejection data for selected period (0 Defects 🎉)</div>';
        }
    }

    var el2 = document.querySelector('#rbMcChart');
    if (el2) {
        var mKeys = Object.keys(mcMap || {});
        if (mKeys.length) {
            new ApexCharts(el2, {
                chart: { type: 'bar', height: 255, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'Rejection + Scrap (Kg)', data: mKeys.map(function(k){ return parseFloat(mcMap[k] || 0); }) }],
                colors: ['#ef4444'],
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '55%' } },
                xaxis: { categories: mKeys },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:70px 10px; color:var(--erp-text-muted); font-size:12px;">No machine rejections recorded 🎉</div>';
        }
    }
})();
</script>
