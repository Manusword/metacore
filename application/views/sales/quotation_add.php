<?php defined('BASEPATH') OR exit('No direct script access allowed');
$h = !empty($quote['header']) ? $quote['header'] : array();
$its = !empty($quote['items']) ? $quote['items'] : array();
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); }
.mc-tbl td { padding:6px; border-bottom:1px solid var(--erp-border-soft); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">📝 <?php echo !empty($h['id']) ? 'Edit Quotation ' . htmlspecialchars($h['quote_no']) : 'New Sales Enquiry & Quotation (CRM)'; ?></h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Create Wire Rope / Strand Quotation with Costing Check → Print PDF → 1-Click Convert to Order</div>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="showPage('Sales/quotation_list')">📋 Quotation Register</button>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="showPage('Sales/costing')">💰 Costing Sheet</button>
        </div>
    </div>

    <form id="qtn_form" onsubmit="return saveQuotation(event)">
        <input type="hidden" name="id" value="<?php echo intval($h['id'] ?? 0); ?>">
        <div class="mc-card">
            <div class="row">
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Quotation No</label>
                    <input type="text" name="quote_no" class="mc-inp" value="<?php echo htmlspecialchars($h['quote_no'] ?? $next_no); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Quote Date *</label>
                    <input type="date" name="quote_date" class="mc-inp" value="<?php echo htmlspecialchars($h['quote_date'] ?? date('Y-m-d')); ?>" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Valid Until</label>
                    <input type="date" name="valid_until" class="mc-inp" value="<?php echo htmlspecialchars($h['valid_until'] ?? date('Y-m-d', strtotime('+15 days'))); ?>">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Select ERP Customer (or leave blank for new Lead)</label>
                    <select name="customer_id" id="qtn_cust_id" class="mc-inp" onchange="pickQtnCustomer()">
                        <option value="0">-- New Prospect / Lead --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo $c['id']; ?>" data-name="<?php echo htmlspecialchars($c['name']); ?>" data-gst="<?php echo htmlspecialchars($c['gst_no']); ?>" data-phone="<?php echo htmlspecialchars($c['telphone']); ?>" <?php echo (intval($h['customer_id'] ?? 0) === intval($c['id'])) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Customer / Lead Name *</label>
                    <input type="text" name="customer_name" id="qtn_cust_name" class="mc-inp" value="<?php echo htmlspecialchars($h['customer_name'] ?? ''); ?>" required>
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Customer GSTIN</label>
                    <input type="text" name="customer_gst" id="qtn_cust_gst" class="mc-inp" value="<?php echo htmlspecialchars($h['customer_gst'] ?? ''); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Contact Person</label>
                    <input type="text" name="contact_person" class="mc-inp" value="<?php echo htmlspecialchars($h['contact_person'] ?? ''); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Phone / WhatsApp</label>
                    <input type="text" name="contact_phone" id="qtn_cust_phone" class="mc-inp" value="<?php echo htmlspecialchars($h['contact_phone'] ?? ''); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Enquiry Ref / Source</label>
                    <input type="text" name="enquiry_ref" class="mc-inp" value="<?php echo htmlspecialchars($h['enquiry_ref'] ?? ''); ?>" placeholder="Phone / IndiaMART / Email">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Next Follow-up Date</label>
                    <input type="date" name="followup_date" class="mc-inp" value="<?php echo htmlspecialchars($h['followup_date'] ?? date('Y-m-d', strtotime('+3 days'))); ?>">
                </div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Stage / Status</label>
                    <select name="status" class="mc-inp">
                        <?php foreach (array('Draft','Sent','Negotiation','Won','Lost') as $st): ?>
                            <option value="<?php echo $st; ?>" <?php echo (($h['status'] ?? 'Sent') === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="mc-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px;">
                <h5 style="margin:0; font-size:15px; font-weight:700; color:var(--erp-text-strong);">Wire Rope & Strand Items <small style="font-weight:500; color:var(--erp-text-muted);">(Linked with Customer Master Agreed Rates & Invoice Names ★)</small></h5>
                <div style="display:flex; gap:6px; align-items:center;">
                    <button type="button" id="btn_load_cust_rates" class="btn btn-sm btn-outline-info" style="display:none;" onclick="loadAllCustomerAssignedItems()">★ Load Customer Assigned Items</button>
                    <button type="button" class="btn btn-sm btn-success" onclick="addQtnRow()">+ Add Item Row</button>
                </div>
            </div>
            <div id="qtn_cust_rate_strip" style="display:none; margin-bottom:10px; padding:8px 12px; border-radius:8px; background:var(--erp-cyan-soft); border:1px solid var(--erp-cyan); font-size:12px; color:var(--erp-text-strong);"></div>
            <div style="overflow-x:auto;">
                <table class="mc-tbl" id="qtn_tbl">
                    <thead>
                        <tr>
                            <th style="width:22%;">Product (FG)</th>
                            <th style="width:10%;">Grade</th>
                            <th style="width:10%;">Construction</th>
                            <th style="width:9%;">Qty (Kg)</th>
                            <th style="width:9%;">Est. Cost ₹</th>
                            <th style="width:10%;">Quote Rate ₹</th>
                            <th style="width:10%;">Line Total</th>
                            <th style="width:16%;">Customer Invoice Name / Alias</th>
                            <th style="width:4%;"></th>
                        </tr>
                    </thead>
                    <tbody id="qtn_tbody"></tbody>
                </table>
            </div>

            <div class="row mt-3">
                <div class="col-md-7">
                    <div class="row">
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Payment Terms</label><input type="text" name="payment_terms" class="mc-inp" value="<?php echo htmlspecialchars($h['payment_terms'] ?? '30 Days Credit'); ?>"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Delivery Terms</label><input type="text" name="delivery_terms" class="mc-inp" value="<?php echo htmlspecialchars($h['delivery_terms'] ?? 'Within 7-10 Days'); ?>"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Freight</label><input type="text" name="freight_terms" class="mc-inp" value="<?php echo htmlspecialchars($h['freight_terms'] ?? 'Extra as actual'); ?>"></div>
                        <div class="col-md-12 mb-2"><label class="mc-lbl">Special Terms / Remarks</label><input type="text" name="remarks" class="mc-inp" value="<?php echo htmlspecialchars($h['remarks'] ?? 'MTC & Spool QC Test Certificate included with dispatch.'); ?>"></div>
                        <div class="col-md-12 mt-1">
                            <label style="display:flex; align-items:center; gap:8px; font-size:12.5px; font-weight:600; color:var(--erp-cyan); cursor:pointer;">
                                <input type="checkbox" name="sync_to_customer_master" value="1" checked style="width:16px; height:16px;">
                                🔄 Two-Way Sync: Also save/update agreed Product Rate & Customer Invoice Name in Customer Master (Customer/add)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px;">
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px;"><span>Subtotal:</span><b id="qtn_sub">₹0.00</b></div>
                        <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:12.5px;"><span>Est. Floor Profit (Margin Guard):</span><b id="qtn_est_profit" style="color:var(--erp-green);">₹0.00</b></div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                            <span>GST %: <input type="number" step="0.5" name="gst_pct" id="qtn_gst_pct" value="<?php echo htmlspecialchars($h['gst_pct'] ?? '18'); ?>" style="width:65px;" class="mc-inp d-inline-block" oninput="recalcQtn()"></span>
                            <b id="qtn_gst_amt">₹0.00</b>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:17px; border-top:1px solid var(--erp-border); padding-top:8px; color:var(--erp-accent-text);">
                            <b>Grand Total:</b><b id="qtn_grand">₹0.00</b>
                        </div>
                        <button type="submit" class="btn btn-primary mt-3" style="width:100%; font-weight:700;">💾 Save Quotation</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
var QTN_FG = <?php echo json_encode($fg_products); ?>;
var QTN_GRADES = <?php echo json_encode($grades); ?>;
var QTN_INIT = <?php echo json_encode($its); ?>;
var QTN_COST_MAP = <?php echo json_encode(isset($fg_cost_map) && is_array($fg_cost_map) ? $fg_cost_map : new stdClass()); ?>;
var QTN_CUST_RATES = {};

function pickQtnCustomer() {
    var cid = parseInt($('#qtn_cust_id').val() || 0);
    var s = $('#qtn_cust_id option:selected');
    QTN_CUST_RATES = {};
    $('#btn_load_cust_rates').hide();
    $('#qtn_cust_rate_strip').hide();
    if (cid > 0) {
        $('#qtn_cust_name').val(s.data('name') || '');
        $('#qtn_cust_gst').val(s.data('gst') || '');
        $('#qtn_cust_phone').val(s.data('phone') || '');
        $.getJSON('<?php echo base_url("index.php/Sales/get_customer_rates_ajax"); ?>', { customer_id: cid }, function(res) {
            if (!res || res.status !== 'success' || !res.rates || !res.rates.length) return;
            var chips = [];
            res.rates.forEach(function(r) {
                QTN_CUST_RATES[parseInt(r.product_id)] = r;
                chips.push('<b>' + $('<div>').text(r.product_name).html() + '</b>: ₹' + parseFloat(r.rate).toFixed(2) + (r.custname ? (' <i>("' + $('<div>').text(r.custname).html() + '")</i>') : ''));
            });
            $('#btn_load_cust_rates').show();
            $('#qtn_cust_rate_strip').html('★ <b>Customer Master Assigned Rates (' + res.rates.length + '):</b> ' + chips.join(' &nbsp;|&nbsp; ')).show();
            // Refresh existing rows with customer rate & invoice alias if matching product already selected
            $('#qtn_tbody tr').each(function() {
                var pid = parseInt($(this).find('.q-pid').val() || 0);
                if (pid > 0 && QTN_CUST_RATES[pid]) {
                    $(this).find('.q-rate').val(parseFloat(QTN_CUST_RATES[pid].rate).toFixed(2));
                    if (QTN_CUST_RATES[pid].custname) $(this).find('.q-notes').val(QTN_CUST_RATES[pid].custname);
                }
            });
            recalcQtn();
        });
    }
}
function loadAllCustomerAssignedItems() {
    var keys = Object.keys(QTN_CUST_RATES);
    if (!keys.length) return;
    $('#qtn_tbody').empty();
    keys.forEach(function(k) {
        var r = QTN_CUST_RATES[k];
        var pid = parseInt(r.product_id || 0);
        var cg = (pid > 0 && QTN_COST_MAP[pid]) ? QTN_COST_MAP[pid] : null;
        var m = (r.product_name || '').match(/\(([^)]+)\)/);
        addQtnRow({
            product_id: pid,
            product_name: r.product_name,
            construction: m ? m[1] : '',
            qty_kg: 500,
            cost_per_kg: cg ? parseFloat(cg.mfg_cost_kg || 0) : 0,
            rate_per_kg: parseFloat(r.rate || (cg ? cg.min_rate_10pct : 0) || 0),
            item_notes: r.custname || r.product_name
        });
    });
}
function addQtnRow(d) {
    d = d || {};
    var initPid = parseInt(d.product_id || 0);
    var initCost = parseFloat(d.cost_per_kg || 0);
    if (initCost <= 0 && initPid > 0 && QTN_COST_MAP[initPid]) {
        initCost = parseFloat(QTN_COST_MAP[initPid].mfg_cost_kg || 0);
    }
    var pOpts = '<option value="0">-- Select Product --</option>';
    QTN_FG.forEach(function(p) {
        var sel = (initPid === parseInt(p.product_id)) ? 'selected' : '';
        pOpts += '<option value="' + p.product_id + '" data-name="' + $('<div>').text(p.name).html() + '" data-rate="' + (p.sales_rate || 0) + '" ' + sel + '>' + $('<div>').text(p.name).html() + '</option>';
    });
    var gOpts = '<option value="">--</option>';
    QTN_GRADES.forEach(function(g) {
        var sel = ((d.grade_name || '') === g.name) ? 'selected' : '';
        gOpts += '<option value="' + $('<div>').text(g.name).html() + '" ' + sel + '>' + $('<div>').text(g.name).html() + '</option>';
    });
    var tr = $('<tr>' +
        '<td><select name="item_product_id[]" class="mc-inp q-pid" onchange="qtnProdChanged(this)">' + pOpts + '</select><input type="hidden" name="item_product_name[]" class="q-pname" value="' + $('<div>').text(d.product_name || '').html() + '"></td>' +
        '<td><select name="item_grade[]" class="mc-inp">' + gOpts + '</select></td>' +
        '<td><input type="text" name="item_construction[]" class="mc-inp q-const" value="' + $('<div>').text(d.construction || '').html() + '" placeholder="1x19 / 7x7"></td>' +
        '<td><input type="number" step="0.01" name="item_qty[]" class="mc-inp q-qty" value="' + (d.qty_kg || 500) + '" oninput="recalcQtn()"></td>' +
        '<td><input type="number" step="0.01" name="item_cost[]" class="mc-inp q-cost" value="' + (initCost > 0 ? initCost.toFixed(2) : 0) + '" oninput="recalcQtn()"></td>' +
        '<td><input type="number" step="0.01" name="item_rate[]" class="mc-inp q-rate" value="' + (d.rate_per_kg || 0) + '" oninput="recalcQtn()"><div class="q-mg-pill" style="margin-top:3px; font-size:10.5px; font-weight:700; white-space:nowrap;"></div></td>' +
        '<td><b class="q-tot">₹0.00</b></td>' +
        '<td><input type="text" name="item_notes[]" class="mc-inp q-notes" value="' + $('<div>').text(d.item_notes || '').html() + '" placeholder="Invoice print name"></td>' +
        '<td><button type="button" class="btn btn-xs btn-outline-danger" onclick="$(this).closest(\'tr\').remove(); recalcQtn();">×</button></td>' +
    '</tr>');
    $('#qtn_tbody').append(tr);
    recalcQtn();
}
function qtnProdChanged(el) {
    var tr = $(el).closest('tr');
    var opt = $(el).find('option:selected');
    var name = opt.data('name') || '';
    var pid = parseInt($(el).val() || 0);
    tr.find('.q-pname').val(name);
    var m = name.match(/\(([^)]+)\)/);
    if (m) tr.find('.q-const').val(m[1]);
    // Priority 1: Customer Master agreed rate & invoice name (customer_rate)
    var rate = parseFloat(opt.data('rate')) || 0;
    if (pid > 0 && QTN_CUST_RATES[pid]) {
        rate = parseFloat(QTN_CUST_RATES[pid].rate) || rate;
        if (QTN_CUST_RATES[pid].custname) {
            tr.find('.q-notes').val(QTN_CUST_RATES[pid].custname);
        }
    }
    if (pid > 0 && QTN_COST_MAP[pid] && parseFloat(QTN_COST_MAP[pid].mfg_cost_kg) > 0) {
        var mfg = parseFloat(QTN_COST_MAP[pid].mfg_cost_kg);
        tr.find('.q-cost').val(mfg.toFixed(2)).attr('title', 'Source: ' + (QTN_COST_MAP[pid].source || 'Floor Cost'));
        if (rate <= 0) rate = parseFloat(QTN_COST_MAP[pid].min_rate_10pct) || +(mfg * 1.12).toFixed(2);
        if (rate > 0) tr.find('.q-rate').val(rate.toFixed(2));
        recalcQtn();
        return;
    }
    if (rate > 0) tr.find('.q-rate').val(rate.toFixed(2));
    if (pid > 0) {
        $.getJSON('<?php echo base_url("index.php/Sales/get_bom_cost_ajax"); ?>', { product_id: pid }, function(res) {
            if (res && res.data) {
                var est = parseFloat(res.data.mfg_cost_per_kg) || (parseFloat(res.data.rm_cost_per_kg || 0) * 1.15);
                if (est > 0) {
                    tr.find('.q-cost').val(est.toFixed(2));
                    if (rate <= 0) tr.find('.q-rate').val((est * 1.12).toFixed(2));
                    recalcQtn();
                }
            }
        });
    }
    recalcQtn();
}
function recalcQtn() {
    var sub = 0;
    var totProfit = 0;
    var hasCostRows = false;
    $('#qtn_tbody tr').each(function() {
        var $tr = $(this);
        var q = parseFloat($tr.find('.q-qty').val()) || 0;
        var c = parseFloat($tr.find('.q-cost').val()) || 0;
        var r = parseFloat($tr.find('.q-rate').val()) || 0;
        var t = q * r;
        sub += t;
        $tr.find('.q-tot').text('₹' + t.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

        var $pill = $tr.find('.q-mg-pill');
        if (c > 0 && r > 0) {
            hasCostRows = true;
            var diff = r - c;
            var mpct = (diff / r) * 100;
            totProfit += (q * diff);
            if (r < c) {
                $pill.html('<span style="display:inline-block; padding:1px 6px; border-radius:999px; background:var(--erp-red-soft); color:var(--erp-red);">🔴 LOSS -₹' + Math.abs(diff).toFixed(2) + '/Kg (' + mpct.toFixed(1) + '%)</span>');
                $tr.css('background', 'rgba(239,68,68,0.06)');
            } else if (mpct < 10) {
                $pill.html('<span style="display:inline-block; padding:1px 6px; border-radius:999px; background:var(--erp-amber-soft); color:var(--erp-amber);">🟠 Low +' + mpct.toFixed(1) + '% (+₹' + diff.toFixed(2) + '/Kg)</span>');
                $tr.css('background', '');
            } else {
                $pill.html('<span style="display:inline-block; padding:1px 6px; border-radius:999px; background:var(--erp-green-soft); color:var(--erp-green);">🟢 +' + mpct.toFixed(1) + '% (+₹' + diff.toFixed(2) + '/Kg)</span>');
                $tr.css('background', '');
            }
        } else {
            $pill.empty();
            $tr.css('background', '');
        }
    });
    var gp = parseFloat($('#qtn_gst_pct').val()) || 0;
    var ga = sub * (gp / 100);
    var gt = sub + ga;
    $('#qtn_sub').text('₹' + sub.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#qtn_gst_amt').text('₹' + ga.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#qtn_grand').text('₹' + gt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    if (hasCostRows) {
        var pSign = totProfit >= 0 ? '+' : '-';
        $('#qtn_est_profit').text(pSign + '₹' + Math.abs(totProfit).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }))
            .css('color', totProfit >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
    } else {
        $('#qtn_est_profit').text('₹0.00').css('color', 'var(--erp-text-muted)');
    }
}
function saveQuotation(e) {
    e.preventDefault();
    var lossLines = [];
    var totalLossRs = 0;
    $('#qtn_tbody tr').each(function() {
        var pname = $.trim($(this).find('.q-pname').val() || $(this).find('.q-pid option:selected').text() || '');
        var q = parseFloat($(this).find('.q-qty').val()) || 0;
        var c = parseFloat($(this).find('.q-cost').val()) || 0;
        var r = parseFloat($(this).find('.q-rate').val()) || 0;
        if (pname && q > 0 && c > 0 && r > 0 && r < c) {
            var lkg = c - r;
            var ltot = q * lkg;
            totalLossRs += ltot;
            lossLines.push('• ' + pname + ': Quote ₹' + r.toFixed(2) + '/Kg vs Mfg Cost ₹' + c.toFixed(2) + '/Kg (Loss -₹' + lkg.toFixed(2) + '/Kg)');
        }
    });
    if (lossLines.length > 0) {
        var ok = confirm(
            '🛡️ MARGIN GUARD ALERT — QUOTING BELOW FLOOR MFG COST!\n\n' +
            lossLines.join('\n') +
            '\n\nEstimated Loss on Quote: -₹' + Math.round(totalLossRs).toLocaleString('en-IN') +
            '\n\nDo you still want to save this below-cost quotation?'
        );
        if (!ok) return false;
    }
    $.post('<?php echo base_url("index.php/Sales/quotation_save"); ?>', $('#qtn_form').serialize(), function(res) {
        if (res && res.status === 'success') {
            if (typeof fun_message === 'function') fun_message('success', 'Quotation Saved', res.quote_no + ' saved!', 'toast-bottom-right');
            showPage('Sales/quotation_list');
        } else {
            alert(res ? res.message : 'Save failed');
        }
    }, 'json');
    return false;
}
if (QTN_INIT.length) { QTN_INIT.forEach(addQtnRow); } else { addQtnRow(); }
if (parseInt($('#qtn_cust_id').val() || 0) > 0) { pickQtnCustomer(); }
</script>
