<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tot_owned = 0; $tot_in = 0; $tot_out = 0; $tot_dep = 0;
foreach ($reels as $r) {
    $tot_owned += intval($r['total_owned']);
    $tot_in    += intval($r['in_plant_qty']);
    $tot_out   += intval($r['with_customer_qty']);
    $tot_dep   += intval($r['with_customer_qty']) * floatval($r['deposit_value']);
}
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🛞 Returnable Bobbins, Reels & Wooden Drums Ledger</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Auto-linked with Dispatch Entry — track Steel Bobbins, Wooden Drums & Spools inside factory vs pending with Customers</div>
        </div>
        <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Dispatch/add_dispatch')">🚚 New Dispatch (with Reels)</button>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Reels Owned</div><div class="k-val"><?php echo $tot_owned; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Available In-Plant</div><div class="k-val" style="color:var(--erp-green);"><?php echo $tot_in; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Pending With Customers</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $tot_out; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">At-Risk Deposit Value</div><div class="k-val" style="color:var(--erp-red);">₹<?php echo number_format($tot_dep, 0); ?></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="mc-card">
                <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Add Bobbin / Reel / Drum Master</h5>
                <form id="reel_m_form" onsubmit="return saveReelMaster(event)">
                    <div class="row">
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Code</label><input type="text" name="reel_code" class="mc-inp" placeholder="e.g. DRUM-800"></div>
                        <div class="col-md-8 mb-2"><label class="mc-lbl">Reel / Drum Name *</label><input type="text" name="reel_name" class="mc-inp" placeholder="e.g. 800mm Steel Flange Drum" required></div>
                        <div class="col-md-4 mb-2">
                            <label class="mc-lbl">Type</label>
                            <select name="reel_type" class="mc-inp"><option>Steel Bobbin</option><option>Wooden Drum</option><option>Steel Drum</option><option>Plastic Spool</option></select>
                        </div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Tare Wt (Kg)</label><input type="number" step="0.1" name="tare_wt_kg" class="mc-inp" value="18.0"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Wire Capacity (Kg)</label><input type="number" step="1" name="capacity_kg" class="mc-inp" value="500"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Deposit / Value (₹)</label><input type="number" step="10" name="deposit_value" class="mc-inp" value="2500"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Opening Qty *</label><input type="number" name="total_owned" class="mc-inp" value="50" required></div>
                        <div class="col-md-4 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">+ Save Reel</button></div>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="mc-card">
                <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">🔄 Record Reel Issue / Customer Return</h5>
                <form id="reel_mv_form" onsubmit="return saveReelMove(event)">
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <label class="mc-lbl">Movement Type *</label>
                            <select name="move_type" class="mc-inp">
                                <option value="Issue to Customer">Issue to Customer (Out)</option>
                                <option value="Return from Customer">Return from Customer (In)</option>
                                <option value="New Purchase Added">New Reels Purchased (+)</option>
                                <option value="Mark Damaged / Scrap">Mark Damaged / Scrap</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="mc-lbl">Reel / Drum *</label>
                            <select name="reel_id" class="mc-inp" required>
                                <option value="">-- Select --</option>
                                <?php foreach ($reels as $r): ?>
                                    <option value="<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['reel_code'] . ' — ' . $r['reel_name']); ?> (In: <?php echo $r['in_plant_qty']; ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Qty *</label><input type="number" name="qty" class="mc-inp" value="1" min="1" required></div>
                        <div class="col-md-5 mb-2">
                            <label class="mc-lbl">Customer</label>
                            <select name="customer_id" class="mc-inp">
                                <option value="0">-- Select Customer --</option>
                                <?php foreach ($customers as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-2"><label class="mc-lbl">Dispatch Bill No</label><input type="text" name="ref_invoice_no" class="mc-inp" placeholder="Inv #"></div>
                        <div class="col-md-4 mb-2"><label class="mc-lbl">Expected Return Date</label><input type="date" name="due_return_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"></div>
                        <div class="col-md-8 mb-2"><label class="mc-lbl">Remarks</label><input type="text" name="remarks" class="mc-inp" placeholder="Vehicle / Challan notes"></div>
                        <div class="col-md-4 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-success" style="width:100%;">💾 Record Movement</button></div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="mc-card">
        <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">⚠️ Customer-Wise Pending Returnable Reels</h5>
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Customer</th><th>Reel / Drum</th><th>Issued</th><th>Returned</th><th>Pending Qty</th><th>Deposit At Risk</th><th>Earliest Due</th></tr></thead>
                <tbody>
                    <?php if (empty($pending)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:16px; color:var(--erp-text-muted);">No returnable reels pending with customers right now.</td></tr>
                    <?php else: foreach ($pending as $p): $ov = (!empty($p['earliest_due']) && $p['earliest_due'] < date('Y-m-d')); ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($p['customer_name']); ?></b></td>
                            <td><?php echo htmlspecialchars($p['reel_code'] . ' — ' . $p['reel_name']); ?></td>
                            <td><?php echo intval($p['issued_qty']); ?></td>
                            <td><?php echo intval($p['returned_qty']); ?></td>
                            <td><span class="mc-badge <?php echo $ov ? 'red' : 'amber'; ?>"><?php echo intval($p['pending_qty']); ?> Pending</span></td>
                            <td><b>₹<?php echo number_format(intval($p['pending_qty']) * floatval($p['deposit_value']), 0); ?></b></td>
                            <td><?php echo htmlspecialchars($p['earliest_due'] ?: '—'); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="mc-card">
        <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">📦 Reel Inventory Stock & Recent Movements</h5>
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Code</th><th>Name & Type</th><th>Tare / Cap</th><th>Deposit ₹</th><th>Owned</th><th>In-Plant</th><th>With Customers</th><th>Damaged</th></tr></thead>
                <tbody>
                    <?php if (empty($reels)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:16px; color:var(--erp-text-muted);">Add your Steel Bobbins / Wooden Drums above to start tracking.</td></tr>
                    <?php else: foreach ($reels as $r): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['reel_code']); ?></b></td>
                            <td><b><?php echo htmlspecialchars($r['reel_name']); ?></b> <small style="color:var(--erp-text-muted);">(<?php echo htmlspecialchars($r['reel_type']); ?>)</small></td>
                            <td><?php echo $r['tare_wt_kg']; ?> Kg / <?php echo $r['capacity_kg']; ?> Kg</td>
                            <td>₹<?php echo number_format($r['deposit_value'], 0); ?></td>
                            <td><b><?php echo intval($r['total_owned']); ?></b></td>
                            <td style="color:var(--erp-green); font-weight:700;"><?php echo intval($r['in_plant_qty']); ?></td>
                            <td style="color:var(--erp-amber); font-weight:700;"><?php echo intval($r['with_customer_qty']); ?></td>
                            <td style="color:var(--erp-red);"><?php echo intval($r['damaged_qty']); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function saveReelMaster(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/reel_master_save"); ?>', $('#reel_m_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Plantops/reels'); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function saveReelMove(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/reel_move_save"); ?>', $('#reel_mv_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Plantops/reels'); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
</script>
