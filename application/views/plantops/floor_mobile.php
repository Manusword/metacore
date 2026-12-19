<?php defined('BASEPATH') OR exit('No direct script access allowed');
$last_close = isset($last_meter['curr_kwh']) ? floatval($last_meter['curr_kwh']) : 0;
?>
<style>
.fm-wrap { padding: 12px; max-width: 980px; margin: 0 auto; color: var(--erp-text); }
.fm-hero { background:linear-gradient(135deg,#1e293b,#0f172a); color:#fff; border-radius:14px; padding:16px 18px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; border-left:5px solid #e37209; }
.fm-hero h3 { margin:0; font-size:19px; font-weight:800; color:#fff; }
.fm-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; margin-bottom:16px; }
.fm-tile { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:12px; padding:16px 12px; text-align:center; cursor:pointer; transition:all .15s; box-shadow:var(--erp-shadow); }
.fm-tile:hover { border-color:#e37209; transform:translateY(-2px); background:rgba(227,114,9,0.08); }
.fm-tile .ico { font-size:26px; display:block; margin-bottom:6px; }
.fm-tile .lbl { font-size:12.5px; font-weight:800; color:var(--erp-text-strong); }
.fm-tile .sub { font-size:10.5px; color:var(--erp-text-muted); margin-top:2px; }
.fm-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:12px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.fm-card h5 { margin:0 0 10px; font-size:15px; font-weight:800; color:var(--erp-text-strong); }
.fm-big-inp { height:44px !important; font-size:15px !important; font-weight:700 !important; border-radius:8px !important; }
.fm-big-btn { height:44px; font-size:14px; font-weight:800; border-radius:8px; }
</style>

<div class="fm-wrap">
    <div class="fm-hero">
        <div>
            <h3>&#128241; Mobile Shop-Floor &amp; Gate Quick Entry Hub</h3>
            <div style="font-size:12px; color:#cbd5e1; margin-top:2px;">Touch-friendly supervisor &amp; security shortcut console &bull; <?php echo date('d M Y, h:i A'); ?></div>
        </div>
        <button type="button" class="btn btn-sm btn-warning" style="background:#e37209;border-color:#e37209;color:#fff;font-weight:700;" onclick="pushFactoryDigestNow(this)">&#128242; Send Live Digest to Telegram</button>
    </div>

    <div class="fm-grid">
        <div class="fm-tile" onclick="showPage('Production/rope_pro_add')"><span class="ico">&#9881;&#65039;</span><div class="lbl">Rope Production</div><div class="sub">Log shift output</div></div>
        <div class="fm-tile" onclick="showPage('Qc/long_test_add')"><span class="ico">&#128300;</span><div class="lbl">Spool QC Entry</div><div class="sub">Test &amp; QR Sticker</div></div>
        <div class="fm-tile" onclick="showPage('Plantops/qr_audit')"><span class="ico">&#128247;</span><div class="lbl">QR Spool Scan</div><div class="sub">Scan &amp; Dispatch</div></div>
        <div class="fm-tile" onclick="showPage('Qc/track_finish_rod_form')"><span class="ico">&#128269;</span><div class="lbl">Lot Traceability</div><div class="sub">Spool / Lot chain</div></div>
        <div class="fm-tile" onclick="showPage('Maintenance/add_breakdown')"><span class="ico">&#128295;</span><div class="lbl">Report Breakdown</div><div class="sub">Instant TG Alert</div></div>
        <div class="fm-tile" onclick="showPage('Store/stocklist')"><span class="ico">&#128230;</span><div class="lbl">FG / WIP Stock</div><div class="sub">Check &amp; Adjust</div></div>
        <div class="fm-tile" onclick="showPage('Gatepass/add')"><span class="ico">&#128682;</span><div class="lbl">RGP / NRGP</div><div class="sub">Gate Pass Entry</div></div>
        <div class="fm-tile" onclick="showPage('Plantops/oee')"><span class="ico">&#128202;</span><div class="lbl">Machine OEE</div><div class="sub">Target vs Actual</div></div>
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <div class="fm-card">
                <h5>&#9889; Quick Gate Energy Meter Reading</h5>
                <form id="fm_meter_form" onsubmit="return fmSaveMeter(event)">
                    <div class="form-row">
                        <div class="col-6 mb-2"><label style="font-size:11.5px;font-weight:700;">Date</label><input type="date" name="reading_date" class="form-control fm-big-inp" value="<?php echo date('Y-m-d'); ?>" /></div>
                        <div class="col-6 mb-2"><label style="font-size:11.5px;font-weight:700;">Rate (₹/Unit)</label><input type="number" step="0.1" name="rate_per_unit" class="form-control fm-big-inp" value="9.0" /></div>
                        <div class="col-6 mb-2"><label style="font-size:11.5px;font-weight:700;">Opening kWh</label><input type="number" step="0.01" name="opening_kwh" id="fm_open_kwh" class="form-control fm-big-inp" value="<?php echo $last_close; ?>" oninput="fmCalcUnits()" /></div>
                        <div class="col-6 mb-2"><label style="font-size:11.5px;font-weight:700;">Closing kWh *</label><input type="number" step="0.01" name="closing_kwh" id="fm_close_kwh" class="form-control fm-big-inp" placeholder="Enter reading" oninput="fmCalcUnits()" required /></div>
                        <div class="col-12 mb-2"><div id="fm_units_preview" style="font-size:12.5px;font-weight:800;color:var(--erp-green);">Units Consumed: 0.00 kWh</div></div>
                        <div class="col-12"><button type="submit" class="btn btn-primary w-100 fm-big-btn">&#9889; Save Meter Reading</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-md-6 mb-3">
            <div class="fm-card">
                <h5>&#128269; Instant Spool / Lot No. Lookup</h5>
                <div style="display:flex; gap:8px; margin-bottom:10px;">
                    <input type="text" id="fm_trace_q" class="form-control fm-big-inp" placeholder="Scan or type Spool No. / Lot No..." />
                    <button type="button" class="btn btn-primary fm-big-btn" style="padding:0 18px;" onclick="fmQuickTrace()">Find</button>
                </div>
                <div id="fm_trace_out" style="font-size:12.5px; color:var(--erp-text-muted); min-height:110px;">
                    Type any Spool No. or Lot No. to immediately see QC decision, weight, machine, and customer dispatch status.
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fmCalcUnits() {
    var o = parseFloat($('#fm_open_kwh').val()) || 0;
    var c = parseFloat($('#fm_close_kwh').val()) || 0;
    var u = Math.max(0, c - o);
    $('#fm_units_preview').text('Units Consumed: ' + u.toFixed(2) + ' kWh');
}
function fmSaveMeter(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/floor_quick_meter_save"); ?>', $('#fm_meter_form').serialize(), function(r) {
        if (r && r.status === 'success') { alert('✅ ' + r.message); showPage('Plantops/floor_mobile'); }
        else alert('⚠️ ' + (r ? r.message : 'Failed'));
    }, 'json');
    return false;
}
function fmQuickTrace() {
    var q = ($('#fm_trace_q').val() || '').trim();
    if (!q) return;
    $('#fm_trace_out').html('Searching...');
    $.getJSON('<?php echo base_url("index.php/Qc/track_wire_rope_ajax"); ?>', { q: q }, function(res) {
        if (!res || res.status !== 'success') { $('#fm_trace_out').html('Not found.'); return; }
        var out = '';
        if (res.spools && res.spools.length) {
            var s = res.spools[0];
            out += '<div style="padding:8px 10px;border-radius:8px;background:var(--erp-surface-2);border:1px solid var(--erp-border);margin-bottom:6px;">'
                + '<div><b>Spool: ' + $('<div>').text(s.coil_no).html() + '</b> &bull; Lot: <b style="color:var(--erp-accent-text);">' + $('<div>').text(s.lot_no).html() + '</b></div>'
                + '<div>' + $('<div>').text(s.product_name + ' (' + s.grade_name + ')').html() + ' &bull; <b>' + parseFloat(s.coil_weight || 0).toFixed(1) + ' Kg</b> &bull; QC: <b>' + $('<div>').text(s.qc_decision || 'Pass').html() + '</b></div>'
                + '</div>';
        }
        if (res.dispatches && res.dispatches.length) {
            var d = res.dispatches[0];
            out += '<div style="color:var(--erp-green);font-weight:700;">&#128666; Dispatched to ' + $('<div>').text(d.customer_name).html() + ' (Inv #' + $('<div>').text(d.bill_no).html() + ')</div>';
        }
        if (!out) out = 'No spool/lot matched "' + $('<div>').text(q).html() + '".';
        else out += '<div style="margin-top:8px;"><button type="button" class="btn btn-xs btn-outline-primary" onclick="showPage(\'Qc/track_finish_rod_form/' + encodeURIComponent(q) + '\')">Open Full 5-Stage Trace &rarr;</button></div>';
        $('#fm_trace_out').html(out);
    });
}
</script>
