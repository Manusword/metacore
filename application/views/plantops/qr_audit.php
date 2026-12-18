<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:7px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="mc-mod">
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">📷 QR Spool Scan-to-Dispatch & Physical Stock Audit</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">Scan 2"×1" Spool QR stickers to build dispatch packing lists + run Physical vs Book Stock variance audits</div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="qaTab('qr', this)">📷 QR Spool Scanner & Packing List</button>
        <button type="button" class="mc-tab" onclick="qaTab('audit', this)">📊 Physical Stock Audit (<?php echo count($stock_rows); ?>)</button>
        <button type="button" class="mc-tab" onclick="qaTab('hist', this)">📜 Past Audits (<?php echo count($audits); ?>)</button>
    </div>

    <!-- TAB 1: QR SCANNER -->
    <div id="qa_tab_qr">
        <div class="mc-card">
            <div class="row align-items-end">
                <div class="col-md-7 mb-2">
                    <label class="mc-lbl">Scan Barcode / QR Code or Enter Spool ID / Coil No (Press Enter)</label>
                    <input type="text" id="qr_scan_inp" class="mc-inp" style="font-size:16px; font-weight:700;" placeholder="Scan QR sticker or type Spool ID (e.g. 1, 2, SPOOL-5) and press Enter..." onkeydown="if(event.key==='Enter'){ event.preventDefault(); scanSpoolNow(); }">
                </div>
                <div class="col-md-2 mb-2"><button type="button" class="btn btn-primary" style="width:100%;" onclick="scanSpoolNow()">🔍 Scan / Add</button></div>
                <div class="col-md-3 mb-2"><button type="button" class="btn btn-success" style="width:100%;" onclick="showPage('Dispatch/add_dispatch')">🚚 Open Dispatch Entry</button></div>
            </div>
            <div id="qr_msg" style="font-size:13px; margin-top:6px; font-weight:600;"></div>
        </div>

        <div class="mc-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                <h5 style="margin:0; font-size:15px; font-weight:700; color:var(--erp-text-strong);">Scanned Dispatch Packing List (<span id="qr_cnt">0</span> Spools • <span id="qr_tot_wt">0.00</span> Kg)</h5>
                <button type="button" class="btn btn-xs btn-outline-danger" onclick="clearQrList()">Clear List</button>
            </div>
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Spool ID</th><th>Coil No</th><th>Batch</th><th>Product & Grade</th><th>Net Wt (Kg)</th><th>Length (m)</th><th>Joints</th><th>QC Result</th><th>Dispatch Status</th><th></th></tr></thead>
                    <tbody id="qr_tbody"><tr><td colspan="10" style="text-align:center; padding:18px; color:var(--erp-text-muted);">Ready to scan! Point your USB/Bluetooth QR scanner at the input box above.</td></tr></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: PHYSICAL STOCK AUDIT -->
    <div id="qa_tab_audit" style="display:none;">
        <div class="mc-card">
            <form id="audit_form" onsubmit="return saveAudit(event)">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px;">
                    <div>
                        <label class="mc-lbl d-inline-block mr-2">Category:</label>
                        <?php foreach (array('All','RM','FG','Consumable') as $cat): ?>
                            <button type="button" class="btn btn-xs <?php echo ($category === $cat) ? 'btn-primary' : 'btn-outline-secondary'; ?>" onclick="showPage('Plantops/qr_audit?category=<?php echo $cat; ?>')"><?php echo $cat; ?></button>
                        <?php endforeach; ?>
                        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                    </div>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <input type="text" name="remarks" class="mc-inp" style="width:220px;" placeholder="Audit remarks (e.g. Month-end check)">
                        <button type="submit" class="btn btn-sm btn-primary">💾 Save Stock Audit</button>
                    </div>
                </div>
                <div style="overflow-x:auto; max-height:520px;">
                    <table class="mc-tbl">
                        <thead><tr><th>Product</th><th>Type</th><th>Book Stock (Kg)</th><th>Physical Count (Kg)</th><th>Variance (Kg)</th><th>Rate ₹</th><th>Variance Value ₹</th><th>Reason</th></tr></thead>
                        <tbody>
                            <?php foreach ($stock_rows as $s): ?>
                                <tr>
                                    <td><b><?php echo htmlspecialchars($s['name']); ?></b>
                                        <input type="hidden" name="product_id[]" value="<?php echo $s['product_id']; ?>">
                                        <input type="hidden" name="product_name[]" value="<?php echo htmlspecialchars($s['name']); ?>">
                                        <input type="hidden" name="book_qty[]" class="au-book" value="<?php echo floatval($s['book_qty']); ?>">
                                        <input type="hidden" name="unit_rate[]" class="au-rate" value="<?php echo floatval($s['unit_rate']); ?>">
                                    </td>
                                    <td><?php echo htmlspecialchars($s['product_type']); ?></td>
                                    <td><b><?php echo number_format($s['book_qty'], 2); ?></b></td>
                                    <td><input type="number" step="0.01" name="physical_qty[]" class="mc-inp au-phys" style="width:110px;" placeholder="Counted" oninput="calcAuRow(this)"></td>
                                    <td class="au-var" style="font-weight:700;">—</td>
                                    <td>₹<?php echo number_format($s['unit_rate'], 2); ?></td>
                                    <td class="au-vval" style="font-weight:700;">—</td>
                                    <td><input type="text" name="reason[]" class="mc-inp" style="width:150px;" placeholder="Short/Excess note"></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 3: AUDIT HISTORY -->
    <div id="qa_tab_hist" style="display:none;">
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Audit No</th><th>Date</th><th>Category</th><th>Items Audited</th><th>Net Variance (Kg)</th><th>Variance Value (₹)</th><th>By</th><th>Remarks</th></tr></thead>
                    <tbody>
                        <?php if (empty($audits)): ?>
                            <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No physical stock audits recorded yet.</td></tr>
                        <?php else: foreach ($audits as $a): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($a['audit_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($a['audit_date']); ?></td>
                                <td><?php echo htmlspecialchars($a['category']); ?></td>
                                <td><?php echo intval($a['total_items']); ?></td>
                                <td style="font-weight:700; color:<?php echo floatval($a['total_variance_kg']) >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo number_format($a['total_variance_kg'], 2); ?> Kg</td>
                                <td>₹<?php echo number_format($a['total_variance_val'], 2); ?></td>
                                <td><?php echo htmlspecialchars($a['conducted_by']); ?></td>
                                <td><?php echo htmlspecialchars($a['remarks']); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
var QR_SCANNED = [];
function qaTab(t, btn) {
    $('#qa_tab_qr,#qa_tab_audit,#qa_tab_hist').hide();
    $('#qa_tab_' + t).show();
    $('.mc-tab').removeClass('active'); $(btn).addClass('active');
}
function scanSpoolNow() {
    var code = $.trim($('#qr_scan_inp').val());
    if (!code) return;
    $('#qr_scan_inp').val('').focus();
    $.getJSON('<?php echo base_url("index.php/Plantops/qr_lookup"); ?>', { code: code }, function(res) {
        if (!res || res.status !== 'success') {
            $('#qr_msg').css('color', 'var(--erp-red)').text('❌ ' + (res ? res.message : 'Not found'));
            return;
        }
        var sp = res.spool;
        if (QR_SCANNED.some(function(x){ return parseInt(x.id) === parseInt(sp.id); })) {
            $('#qr_msg').css('color', 'var(--erp-amber)').text('⚠️ Spool #' + sp.id + ' already scanned in packing list.');
            return;
        }
        var resTxt = (sp.qc_result || sp.result || 'Pass');
        if (resTxt.toLowerCase() === 'fail') {
            $('#qr_msg').css('color', 'var(--erp-red)').text('🚫 BLOCKED: Spool #' + sp.id + ' is QC FAIL! Cannot add to dispatch.');
            return;
        }
        if (parseInt(sp.dispatch_id || 0) > 0) {
            $('#qr_msg').css('color', 'var(--erp-amber)').text('⚠️ Note: Spool #' + sp.id + ' is already linked to Dispatch #' + sp.dispatch_id);
        } else {
            $('#qr_msg').css('color', 'var(--erp-green)').text('✅ Added Spool #' + sp.id + ' (' + sp.product_name + ' • ' + (sp.weight || sp.wt || 0) + ' Kg)');
        }
        QR_SCANNED.push(sp);
        renderQrTable();
    });
}
function renderQrTable() {
    if (!QR_SCANNED.length) {
        $('#qr_tbody').html('<tr><td colspan="10" style="text-align:center; padding:18px; color:var(--erp-text-muted);">Ready to scan!</td></tr>');
        $('#qr_cnt').text('0'); $('#qr_tot_wt').text('0.00'); return;
    }
    var html = '', tot = 0;
    QR_SCANNED.forEach(function(sp, idx) {
        var wt = parseFloat(sp.weight || sp.wt || 0); tot += wt;
        var qcr = sp.qc_result || sp.result || 'Pass';
        var cls = qcr.toLowerCase() === 'pass' ? 'green' : 'amber';
        html += '<tr><td><b>#' + sp.id + '</b></td><td>' + (sp.coil_no || '-') + '</td><td>' + (sp.qc_batch_no || '-') + '</td>' +
            '<td><b>' + (sp.product_name || '') + '</b> <small>(' + (sp.grade_name || '') + ')</small></td>' +
            '<td><b>' + wt.toFixed(2) + '</b></td><td>' + (sp.length_mtr || '-') + '</td><td>' + (sp.joints || 0) + '</td>' +
            '<td><span class="mc-badge ' + cls + '">' + qcr + '</span></td>' +
            '<td>' + (parseInt(sp.dispatch_id || 0) > 0 ? ('Dispatched #' + sp.dispatch_id) : '<span style="color:var(--erp-green);">Available</span>') + '</td>' +
            '<td><button type="button" class="btn btn-xs btn-outline-danger" onclick="QR_SCANNED.splice(' + idx + ',1);renderQrTable();">×</button></td></tr>';
    });
    $('#qr_tbody').html(html);
    $('#qr_cnt').text(QR_SCANNED.length);
    $('#qr_tot_wt').text(tot.toFixed(2));
}
function clearQrList() { QR_SCANNED = []; renderQrTable(); }
function calcAuRow(el) {
    var tr = $(el).closest('tr');
    var b = parseFloat(tr.find('.au-book').val()) || 0;
    var r = parseFloat(tr.find('.au-rate').val()) || 0;
    var val = $(el).val();
    if (val === '') { tr.find('.au-var,.au-vval').text('—'); return; }
    var v = parseFloat(val) - b;
    var vv = v * r;
    tr.find('.au-var').text((v >= 0 ? '+' : '') + v.toFixed(2) + ' Kg').css('color', v >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
    tr.find('.au-vval').text('₹' + vv.toFixed(0)).css('color', vv >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
}
function saveAudit(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/audit_save"); ?>', $('#audit_form').serialize(), function(r) {
        if (r && r.status === 'success') { alert('✅ Audit ' + r.audit_no + ' saved! Net variance: ' + r.variance_kg + ' Kg'); showPage('Plantops/qr_audit'); }
        else alert(r ? r.message : 'Save failed');
    }, 'json');
    return false;
}
</script>
