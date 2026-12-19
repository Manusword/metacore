<?php defined('BASEPATH') OR exit('No direct script access allowed');
$prefill = isset($qc_test1_id) ? trim((string)$qc_test1_id) : '';
$recent_spools = (isset($recent_spools) && is_array($recent_spools)) ? $recent_spools : array();
$recent_rm_lots = (isset($recent_rm_lots) && is_array($recent_rm_lots)) ? $recent_rm_lots : array();
?>
<style>
.trc-wrap { padding: 14px; color: var(--erp-text); }
.trc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.trc-search-row { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
.trc-inp { flex:1; min-width:260px; height:42px; font-size:14px; font-weight:700; padding:8px 14px; border-radius:8px; border:1px solid var(--erp-border-strong); background:var(--erp-input-bg); color:var(--erp-text-strong); }
.trc-chip { display:inline-flex; align-items:center; gap:5px; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700; cursor:pointer; background:var(--erp-surface-2); border:1px solid var(--erp-border); color:var(--erp-text-strong); transition:all .15s; }
.trc-chip:hover { border-color:#e37209; color:var(--erp-accent-text); background:rgba(227,114,9,0.12); }
.trc-stage { border-left:4px solid #e37209; background:var(--erp-surface-2); border-radius:8px; padding:12px 14px; margin-bottom:12px; border-top:1px solid var(--erp-border); border-right:1px solid var(--erp-border); border-bottom:1px solid var(--erp-border); }
.trc-stage.s1 { border-left-color:#38bdf8; }
.trc-stage.s2 { border-left-color:#f59e0b; }
.trc-stage.s3 { border-left-color:#22c55e; }
.trc-stage.s4 { border-left-color:#8b5cf6; }
.trc-stage.s5 { border-left-color:#ef4444; }
.trc-st-title { font-size:13.5px; font-weight:800; color:var(--erp-text-strong); margin-bottom:8px; display:flex; justify-content:space-between; align-items:center; }
.trc-tbl { width:100%; border-collapse:collapse; font-size:12px; }
.trc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:6px 8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.trc-tbl td { padding:6px 8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.trc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:10.5px; font-weight:700; }
.trc-badge.pass { background:var(--erp-green-soft); color:var(--erp-green); }
.trc-badge.fail { background:var(--erp-red-soft); color:var(--erp-red); }
.trc-badge.warn { background:var(--erp-amber-soft); color:var(--erp-amber); }
</style>

<div class="trc-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">&#128269; Wire Rope &amp; Strand End-to-End Lot No. &amp; Spool Traceability</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Trace any Spool / Reel No. or Lot No. backwards &amp; forwards: Incoming RM Lot &rarr; Production Machine &amp; Operator &rarr; Spool QC &rarr; Dispatch &rarr; Returns / CAPA</div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary" onclick="showPage('Qc/list_test1')">&#128203; Spool QC Report</button>
    </div>

    <div class="trc-card">
        <form onsubmit="runLotTrace(); return false;">
            <div class="trc-search-row">
                <input type="text" id="trc_query" class="trc-inp" value="<?php echo htmlspecialchars($prefill); ?>" placeholder="Enter Spool No. (e.g. SP-001), Lot No. (e.g. QC-2026-001 / LOT-102), or Supplier Invoice No..." />
                <button type="submit" class="btn btn-primary" style="height:42px; padding:0 22px; font-weight:800;">&#128269; Trace Now</button>
            </div>
        </form>

        <?php if (!empty($recent_spools) || !empty($recent_rm_lots)): ?>
        <div style="margin-top:12px; display:flex; flex-direction:column; gap:7px;">
            <?php if (!empty($recent_spools)): ?>
            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                <span style="font-size:11px; font-weight:800; color:var(--erp-text-muted); text-transform:uppercase;">Recent Spools:</span>
                <?php $c=0; foreach ($recent_spools as $sp): if ($c++ >= 8) break; ?>
                    <span class="trc-chip" onclick="$('#trc_query').val('<?php echo htmlspecialchars(addslashes($sp['coil_no'])); ?>'); runLotTrace();">
                        &#129525; <?php echo htmlspecialchars($sp['coil_no']); ?> <small style="opacity:.7;">(Lot: <?php echo htmlspecialchars($sp['lot_no']); ?>)</small>
                    </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($recent_rm_lots)): ?>
            <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
                <span style="font-size:11px; font-weight:800; color:var(--erp-text-muted); text-transform:uppercase;">Recent RM Lot Nos:</span>
                <?php $c=0; foreach ($recent_rm_lots as $rl): if ($c++ >= 8) break; ?>
                    <span class="trc-chip" onclick="$('#trc_query').val('<?php echo htmlspecialchars(addslashes($rl['lot_no'])); ?>'); runLotTrace();">
                        &#127991; Lot <?php echo htmlspecialchars($rl['lot_no']); ?> <small style="opacity:.7;">(<?php echo htmlspecialchars($rl['product_name']); ?>)</small>
                    </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div id="trc_results">
        <div class="trc-card" style="text-align:center; padding:30px; color:var(--erp-text-muted);">
            Enter any <strong>Spool No.</strong> or <strong>Lot No.</strong> above (or click any recent chip) to view full factory traceability.
        </div>
    </div>
</div>

<script>
function trcEsc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }

function runLotTrace() {
    var q = ($('#trc_query').val() || '').trim();
    if (!q) { alert('Please enter Spool No. or Lot No.'); return; }
    $('#trc_results').html('<div class="trc-card" style="text-align:center;padding:26px;color:var(--erp-cyan);font-weight:700;">Tracing Lot / Spool across RM QC, Production, Spool QC, Dispatch &amp; CAPA...</div>');
    $.getJSON('<?php echo base_url("index.php/Qc/track_wire_rope_ajax"); ?>', { q: q }, function(res) {
        if (!res || res.status !== 'success') {
            $('#trc_results').html('<div class="trc-card" style="color:var(--erp-red);">' + trcEsc(res ? res.message : 'Error') + '</div>');
            return;
        }
        var html = '';

        // Stage 1: Incoming RM & Lot No
        html += '<div class="trc-stage s1"><div class="trc-st-title"><span>1&#65039;&#8419; Incoming Raw Material (RM) &amp; Lot No.</span><span class="trc-badge pass">' + res.rm_lots.length + ' Record(s)</span></div>';
        if (!res.rm_lots.length) {
            html += '<div style="font-size:12px;color:var(--erp-text-muted);">No direct RM QC Lot No. matched this query.</div>';
        } else {
            html += '<div style="overflow-x:auto;"><table class="trc-tbl"><thead><tr><th>RM QC No</th><th>Lot No.</th><th>Supplier &amp; Invoice</th><th>Wire Item &amp; Grade</th><th>TC No</th><th>Pass / Rej (Kg)</th><th>Status</th></tr></thead><tbody>';
            res.rm_lots.forEach(function(r) {
                html += '<tr><td><b>' + trcEsc(r.rm_qc_no) + '</b><br><small>' + trcEsc(r.inspection_date) + '</small></td>'
                    + '<td><b style="color:var(--erp-accent-text);">' + trcEsc(r.lot_no || '—') + '</b></td>'
                    + '<td>' + trcEsc(r.supplier_name) + '<br><small>Inv: ' + trcEsc(r.invoice_no) + '</small></td>'
                    + '<td>' + trcEsc(r.product_name) + ' <small>(' + trcEsc(r.grade_name) + ')</small></td>'
                    + '<td>' + trcEsc(r.tc_no || '—') + '</td>'
                    + '<td><b>' + parseFloat(r.pass_qty || 0).toFixed(1) + '</b> / <span style="color:var(--erp-red);">' + parseFloat(r.reject_qty || 0).toFixed(1) + '</span></td>'
                    + '<td><span class="trc-badge ' + (r.overall_status === 'Rejected' ? 'fail' : 'pass') + '">' + trcEsc(r.overall_status) + '</span></td></tr>';
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';

        // Stage 2: Production Runs
        html += '<div class="trc-stage s2"><div class="trc-st-title"><span>2&#65039;&#8419; Wire Rope / Strand Production Run</span><span class="trc-badge warn">' + res.prods.length + ' Run(s)</span></div>';
        if (!res.prods.length) {
            html += '<div style="font-size:12px;color:var(--erp-text-muted);">No linked production run found directly for this query.</div>';
        } else {
            html += '<div style="overflow-x:auto;"><table class="trc-tbl"><thead><tr><th>Run # / Date</th><th>Plan &amp; Operation</th><th>Machine &amp; Operator</th><th>Product Spec / Construction</th><th>Input Wire</th><th>Output / Scrap (Kg)</th></tr></thead><tbody>';
            res.prods.forEach(function(p) {
                html += '<tr><td><b>#' + p.entry_id + '</b><br><small>' + trcEsc(p.entry_date) + ' (Shift ' + trcEsc(p.shift) + ')</small></td>'
                    + '<td><b>' + trcEsc(p.plan_code || '—') + '</b><br><small>' + trcEsc(p.operation) + '</small></td>'
                    + '<td><b>' + trcEsc(p.machine_name) + '</b><br><small>Op: ' + trcEsc(p.operator_name || '—') + '</small></td>'
                    + '<td>' + trcEsc(p.spec_label || p.construction) + ' <small>(' + trcEsc(p.material_grade) + ')</small></td>'
                    + '<td>' + trcEsc(p.input_wire_dia || '—') + ' mm</td>'
                    + '<td><b>' + parseFloat(p.total_qty || 0).toFixed(1) + ' Kg</b> (' + (p.no_of_spools || 0) + ' sp) / <span style="color:var(--erp-red);">' + parseFloat(p.scrap_qty || 0).toFixed(1) + ' scr</span></td></tr>';
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';

        // Stage 3: Spool QC Inspection
        html += '<div class="trc-stage s3"><div class="trc-st-title"><span>3&#65039;&#8419; Spool / Reel QC Inspection &amp; Lot Record</span><span class="trc-badge pass">' + res.spools.length + ' Spool(s)</span></div>';
        if (!res.spools.length) {
            html += '<div style="font-size:12px;color:var(--erp-text-muted);">No Spool QC test matched this query.</div>';
        } else {
            html += '<div style="overflow-x:auto;"><table class="trc-tbl"><thead><tr><th>Spool No</th><th>Lot No / Date</th><th>Product &amp; Grade</th><th>Wt / Len</th><th>Dia / Lay</th><th>BL (kN) / UTS</th><th>Decision</th><th>Actions</th></tr></thead><tbody>';
            res.spools.forEach(function(s) {
                var dcls = (s.qc_decision === 'Fail' || s.qc_decision === 'Reject') ? 'fail' : (s.qc_decision === 'Deviation' ? 'warn' : 'pass');
                html += '<tr><td><b style="color:var(--erp-accent-text);">' + trcEsc(s.coil_no) + '</b></td>'
                    + '<td><b>' + trcEsc(s.lot_no) + '</b><br><small>' + trcEsc(s.qc_date) + ' • ' + trcEsc(s.machine_name) + '</small></td>'
                    + '<td>' + trcEsc(s.product_name) + ' <small>(' + trcEsc(s.grade_name) + ')</small></td>'
                    + '<td><b>' + parseFloat(s.coil_weight || 0).toFixed(1) + ' Kg</b><br><small>' + parseFloat(s.length_mtr || 0).toFixed(0) + ' m</small></td>'
                    + '<td>' + parseFloat(s.finish_size || 0).toFixed(3) + ' mm<br><small>Lay: ' + trcEsc(s.lay_length || '—') + '</small></td>'
                    + '<td><b>' + parseFloat(s.breaking_load_kn || 0).toFixed(3) + ' kN</b><br><small>UTS: ' + parseFloat(s.uts || 0).toFixed(0) + '</small></td>'
                    + '<td><span class="trc-badge ' + dcls + '">' + trcEsc(s.qc_decision || 'Pass') + '</span></td>'
                    + '<td style="white-space:nowrap;"><a target="_blank" class="btn btn-xs btn-outline-primary" href="<?php echo base_url("index.php/Welcome/print_qc_stickers/"); ?>' + s.qc_log_test_id + '">&#127991; QR Sticker</a></td></tr>';
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';

        // Stage 4: Customer Dispatch
        html += '<div class="trc-stage s4"><div class="trc-st-title"><span>4&#65039;&#8419; Customer Dispatch &amp; Tax Invoice</span><span class="trc-badge pass">' + res.dispatches.length + ' Dispatch(es)</span></div>';
        if (!res.dispatches.length) {
            html += '<div style="font-size:12px;color:var(--erp-text-muted);">Not dispatched yet (available in FG Stock / QC pool).</div>';
        } else {
            html += '<div style="overflow-x:auto;"><table class="trc-tbl"><thead><tr><th>Invoice No &amp; Date</th><th>Customer</th><th>Product &amp; Qty</th><th>Spool / Lot Ref</th><th>Vehicle / LR</th><th>Print</th></tr></thead><tbody>';
            res.dispatches.forEach(function(dp) {
                html += '<tr><td><b>#' + trcEsc(dp.bill_no) + '</b><br><small>' + trcEsc(dp.dispatch_date) + '</small></td>'
                    + '<td><b>' + trcEsc(dp.customer_name) + '</b></td>'
                    + '<td>' + trcEsc(dp.product_name) + ' — <b>' + parseFloat(dp.qty || 0).toFixed(2) + ' ' + trcEsc(dp.unit_name || 'Kg') + '</b></td>'
                    + '<td><small>' + trcEsc(dp.spool_nos || dp.spool_batch_no || '—') + '</small></td>'
                    + '<td>' + trcEsc(dp.vehicle_no || '—') + '<br><small>LR: ' + trcEsc(dp.lr_no || '—') + '</small></td>'
                    + '<td style="white-space:nowrap;"><a target="_blank" class="btn btn-xs btn-outline-info" href="<?php echo base_url("index.php/Welcome/print_dispatch/"); ?>' + dp.dispatch_id + '?copy=4">Inv</a> '
                    + '<a target="_blank" class="btn btn-xs btn-outline-success" href="<?php echo base_url("index.php/Welcome/print_dispatch/"); ?>' + dp.dispatch_id + '?copy=tc">TC</a></td></tr>';
            });
            html += '</tbody></table></div>';
        }
        html += '</div>';

        // Stage 5: Returns & CAPA
        if (res.returns.length || res.capas.length) {
            html += '<div class="trc-stage s5"><div class="trc-st-title"><span>5&#65039;&#8419; Sales Returns &amp; Customer Complaints (CAPA)</span><span class="trc-badge fail">' + (res.returns.length + res.capas.length) + ' Alert(s)</span></div>';
            if (res.returns.length) {
                res.returns.forEach(function(rt) {
                    html += '<div style="font-size:12px;margin-bottom:5px;">&#9888; <b>Return ' + trcEsc(rt.srn_no) + '</b> (' + trcEsc(rt.customer_name) + ') — ' + parseFloat(rt.return_qty).toFixed(1) + ' Kg | Defect: <b style="color:var(--erp-red);">' + trcEsc(rt.defect_category) + '</b> [' + trcEsc(rt.disposition_status) + ']</div>';
                });
            }
            if (res.capas.length) {
                res.capas.forEach(function(cp) {
                    html += '<div style="font-size:12px;margin-bottom:5px;">&#128680; <b>CAPA ' + trcEsc(cp.capa_no) + '</b> (' + trcEsc(cp.customer_name) + ') — ' + trcEsc(cp.d2_problem_desc) + ' [' + trcEsc(cp.status) + ']</div>';
                });
            }
            html += '</div>';
        }

        $('#trc_results').html(html);
    });
}

<?php if ($prefill !== ''): ?>
$(function(){ runLotTrace(); });
<?php endif; ?>
</script>
