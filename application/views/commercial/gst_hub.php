<?php defined('BASEPATH') OR exit('No direct script access allowed');
$itc_matched = 0; $itc_pending = 0;
foreach ($purchases as $p) {
    $tax_est = round(floatval($p['grandtotal']) * 18 / 118, 0);
    if ($p['match_status'] === 'Matched') $itc_matched += $tax_est;
    else $itc_pending += $tax_est;
}
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-inp { background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:5px; padding:5px 7px; font-size:12px; }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:7px 8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="mc-mod">
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🇮🇳 Indian GST Compliance Hub (E-Way Bill JSON • E-Invoice IRN • GSTR-2B)</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">1-Click NIC E-Way Bill JSON Export for Dispatches > ₹50,000, IRN/Ack Tracking & GSTR-2B Input Tax Credit Reconciliation</div>

    <div class="row mb-3">
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">Dispatch Bills Listed</div><div class="k-val"><?php echo ind_num(count($dispatches)); ?></div></div></div>
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">GSTR-2B Matched ITC (Est.)</div><div class="k-val" style="color:var(--erp-green);">₹<?php echo ind_num($itc_matched, 0); ?></div></div></div>
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">Pending / Unmatched ITC</div><div class="k-val" style="color:var(--erp-amber);">₹<?php echo ind_num($itc_pending, 0); ?></div></div></div>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="gstTab('ewb', this)">🚚 E-Way Bill JSON & E-Invoice IRN (<?php echo count($dispatches); ?>)</button>
        <button type="button" class="mc-tab" onclick="gstTab('g2b', this)">📑 GSTR-2B Purchase ITC Reconciliation (<?php echo count($purchases); ?>)</button>
    </div>

    <div id="gst_tab_ewb" class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Bill No / Date</th><th>Customer & GSTIN</th><th>Invoice Val</th><th>Vehicle / Dist</th><th>E-Way Bill No</th><th>IRN / Ack No</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($dispatches)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No dispatch invoices found.</td></tr>
                    <?php else: foreach ($dispatches as $d):
                        $req_ewb = floatval($d['invoice_val']) >= 50000;
                        $veh = $d['meta_vehicle'] ?: $d['disp_vehicle'];
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($d['dispatch_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($d['entry_date']); ?></small></td>
                            <td><b><?php echo htmlspecialchars($d['customer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($d['customer_gst'] ?: 'URP'); ?></small></td>
                            <td>
                                <b>₹<?php echo ind_num($d['invoice_val'], 0); ?></b>
                                <?php if ($req_ewb && empty($d['ewb_no'])): ?><br><span class="mc-badge red">⚠ E-Way Bill Pending</span><?php endif; ?>
                                <?php if (empty($veh)): ?><br><span class="mc-badge amber">⚠ Veh Missing</span><?php endif; ?>
                            </td>
                            <td><input type="text" class="mc-inp g-veh" style="width:105px;" value="<?php echo htmlspecialchars($veh); ?>" placeholder="Vehicle"> <input type="number" class="mc-inp g-dist" style="width:60px;" value="<?php echo intval($d['distance_km'] ?: 50); ?>" title="KM"></td>
                            <td><input type="text" class="mc-inp g-ewb" style="width:125px;" value="<?php echo htmlspecialchars($d['ewb_no'] ?? ''); ?>" placeholder="12-digit EWB"></td>
                            <td><input type="text" class="mc-inp g-irn" style="width:130px;" value="<?php echo htmlspecialchars($d['irn_no'] ?? ''); ?>" placeholder="IRN Hash"></td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="btn btn-xs btn-primary" onclick="saveGstMeta(<?php echo $d['dispatch_id']; ?>, this)">💾 Save</button>
                                <a class="btn btn-xs btn-success" href="<?php echo base_url('index.php/Commercial/download_ewb_json/' . $d['dispatch_id']); ?>">⬇ EWB JSON</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="gst_tab_g2b" class="mc-card" style="display:none;">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Invoice No / Date</th><th>Supplier & GSTIN</th><th>Grand Total</th><th>Period</th><th>GSTR-2B Match Status</th><th>Remarks</th><th>Save</th></tr></thead>
                <tbody>
                    <?php if (empty($purchases)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No purchase invoices found.</td></tr>
                    <?php else: foreach ($purchases as $p): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($p['invoice_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($p['invoice_date']); ?></small></td>
                            <td><b><?php echo htmlspecialchars($p['supplier_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($p['supplier_gst']); ?></small></td>
                            <td><b>₹<?php echo ind_num($p['grandtotal'], 2); ?></b></td>
                            <td><input type="text" class="mc-inp b-per" style="width:80px;" value="<?php echo htmlspecialchars($p['return_period']); ?>"></td>
                            <td>
                                <select class="mc-inp b-st">
                                    <?php foreach (array('Pending','Matched','Mismatch','Not in 2B','ITC Held') as $st): ?>
                                        <option <?php echo ($p['match_status'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" class="mc-inp b-rem" style="width:140px;" value="<?php echo htmlspecialchars($p['reco_remarks']); ?>" placeholder="Note"></td>
                            <td><button type="button" class="btn btn-xs btn-primary" onclick="saveGstr2b(<?php echo $p['id']; ?>, this)">Save</button></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function gstTab(t, btn) { $('#gst_tab_ewb,#gst_tab_g2b').hide(); $('#gst_tab_' + t).show(); $('.mc-tab').removeClass('active'); $(btn).addClass('active'); }
function saveGstMeta(did, btn) {
    var tr = $(btn).closest('tr');
    $.post('<?php echo base_url("index.php/Commercial/gst_dispatch_save"); ?>', {
        dispatch_id: did,
        vehicle_no: tr.find('.g-veh').val(),
        distance_km: tr.find('.g-dist').val(),
        ewb_no: tr.find('.g-ewb').val(),
        irn_no: tr.find('.g-irn').val()
    }, function(r) {
        if (r && r.status === 'success' && typeof fun_message === 'function') fun_message('success', 'Saved', 'GST EWB/IRN updated!', 'toast-bottom-right');
    }, 'json');
}
function saveGstr2b(iid, btn) {
    var tr = $(btn).closest('tr');
    var st = tr.find('.b-st').val();
    $.post('<?php echo base_url("index.php/Commercial/gstr2b_save"); ?>', {
        invoice_entry_id: iid,
        return_period: tr.find('.b-per').val(),
        match_status: st,
        itc_eligible: (st === 'Matched' ? 1 : 0),
        remarks: tr.find('.b-rem').val()
    }, function(r) {
        if (r && r.status === 'success') showPage('Commercial/gst_hub');
    }, 'json');
}
</script>
