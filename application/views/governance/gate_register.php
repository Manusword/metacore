<?php defined('BASEPATH') OR exit('No direct script access allowed');
$v_in = 0; $vis_in = 0;
foreach ($vehicles as $v) { if ($v['status'] === 'Inside Plant') $v_in++; }
foreach ($visitors as $vi) { if ($vi['status'] === 'Inside') $vis_in++; }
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
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
</style>

<div class="mc-mod">
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🚧 Factory Main Gate — Vehicle Weighbridge & Visitor Register</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">Security Gate Truck In/Out, Gross/Tare/Net Weighment Slip & Visitor Pass Control</div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Vehicles Inside Plant Now</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $v_in; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Vehicle Entries</div><div class="k-val"><?php echo count($vehicles); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Visitors Inside Now</div><div class="k-val" style="color:var(--erp-cyan);"><?php echo $vis_in; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Visitor Passes</div><div class="k-val"><?php echo count($visitors); ?></div></div></div>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="gtTab('veh', this)">🚛 Vehicle & Weighbridge Log (<?php echo count($vehicles); ?>)</button>
        <button type="button" class="mc-tab" onclick="gtTab('vis', this)">🪪 Visitor Gate Pass (<?php echo count($visitors); ?>)</button>
    </div>

    <!-- TAB 1: VEHICLES -->
    <div id="gt_tab_veh">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Record Vehicle Gate Entry (Inward)</h5>
            <form id="veh_form" onsubmit="return saveVeh(event)">
                <div class="row">
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Movement Type</label>
                        <select name="direction" class="mc-inp"><option>Incoming RM</option><option>Outgoing FG Dispatch</option><option>Consumables / Spares</option><option>Scrap / General</option></select>
                    </div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Vehicle No *</label><input type="text" name="vehicle_no" class="mc-inp" placeholder="RJ40GA1234" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Driver Name</label><input type="text" name="driver_name" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Driver Mobile</label><input type="text" name="driver_mobile" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Party (Supplier/Cust)</label><input type="text" name="party_name" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Challan / Inv No</label><input type="text" name="challan_inv_no" class="mc-inp"></div>
                    <div class="col-md-4 mb-2"><label class="mc-lbl">Material Summary</label><input type="text" name="material_summary" class="mc-inp" placeholder="e.g. GI 0.30mm Wire 12 Coils"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Gross Wt (Kg)</label><input type="number" step="0.1" name="gross_wt_kg" id="gv_gross" class="mc-inp" oninput="calcGvNet()"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Tare Wt (Kg)</label><input type="number" step="0.1" name="tare_wt_kg" id="gv_tare" class="mc-inp" oninput="calcGvNet()"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Net Wt (Kg)</label><input type="number" step="0.1" name="net_wt_kg" id="gv_net" class="mc-inp"></div>
                    <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">🚛 Gate IN</button></div>
                </div>
            </form>
        </div>
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Entry No</th><th>Type</th><th>Vehicle & Driver</th><th>Party / Ref</th><th>Material</th><th>Gross / Tare / Net</th><th>In / Out Time</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($vehicles)): ?>
                            <tr><td colspan="9" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No vehicle gate entries yet.</td></tr>
                        <?php else: foreach ($vehicles as $v): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($v['gate_entry_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($v['direction']); ?></td>
                                <td><b><?php echo htmlspecialchars($v['vehicle_no']); ?></b><br><small><?php echo htmlspecialchars($v['driver_name'] . ' ' . $v['driver_mobile']); ?></small></td>
                                <td><?php echo htmlspecialchars($v['party_name']); ?><br><small><?php echo htmlspecialchars($v['challan_inv_no']); ?></small></td>
                                <td><?php echo htmlspecialchars($v['material_summary']); ?></td>
                                <td>G: <?php echo $v['gross_wt_kg']; ?> / T: <?php echo $v['tare_wt_kg']; ?><br><b>Net: <?php echo $v['net_wt_kg']; ?> Kg</b></td>
                                <td><small>In: <?php echo htmlspecialchars($v['in_time']); ?><br>Out: <?php echo htmlspecialchars($v['out_time'] ?: '—'); ?></small></td>
                                <td><span class="mc-badge <?php echo $v['status'] === 'Inside Plant' ? 'amber' : 'green'; ?>"><?php echo htmlspecialchars($v['status']); ?></span></td>
                                <td><?php if ($v['status'] === 'Inside Plant'): ?><button type="button" class="btn btn-xs btn-success" onclick="markVehOut(<?php echo $v['id']; ?>, <?php echo floatval($v['gross_wt_kg']); ?>, <?php echo floatval($v['tare_wt_kg']); ?>)">Gate OUT</button><?php endif; ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: VISITORS -->
    <div id="gt_tab_vis" style="display:none;">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Issue Visitor Gate Pass</h5>
            <form id="vis_form" onsubmit="return saveVis(event)">
                <div class="row">
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Visitor Name *</label><input type="text" name="visitor_name" class="mc-inp" required></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Company / Firm</label><input type="text" name="visitor_company" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Mobile</label><input type="text" name="mobile" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Whom To Meet</label><input type="text" name="whom_to_meet" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Badge No</label><input type="text" name="badge_no" class="mc-inp" placeholder="V-01"></div>
                    <div class="col-md-4 mb-2"><label class="mc-lbl">ID Proof (Aadhaar/DL)</label><input type="text" name="id_proof" class="mc-inp"></div>
                    <div class="col-md-6 mb-2"><label class="mc-lbl">Purpose of Visit</label><input type="text" name="purpose" class="mc-inp" placeholder="Quality Audit / Machine Repair / Meeting"></div>
                    <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">🪪 Check IN</button></div>
                </div>
            </form>
        </div>
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Pass No</th><th>Visitor & Company</th><th>Mobile</th><th>Whom To Meet</th><th>Purpose</th><th>In / Out</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($visitors)): ?>
                            <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No visitor entries recorded yet.</td></tr>
                        <?php else: foreach ($visitors as $vi): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($vi['pass_no']); ?></b> <small>(<?php echo htmlspecialchars($vi['badge_no']); ?>)</small></td>
                                <td><b><?php echo htmlspecialchars($vi['visitor_name']); ?></b><br><small><?php echo htmlspecialchars($vi['visitor_company']); ?></small></td>
                                <td><?php echo htmlspecialchars($vi['mobile']); ?></td>
                                <td><?php echo htmlspecialchars($vi['whom_to_meet']); ?></td>
                                <td><?php echo htmlspecialchars($vi['purpose']); ?></td>
                                <td><small>In: <?php echo htmlspecialchars($vi['in_time']); ?><br>Out: <?php echo htmlspecialchars($vi['out_time'] ?: '—'); ?></small></td>
                                <td><span class="mc-badge <?php echo $vi['status'] === 'Inside' ? 'amber' : 'green'; ?>"><?php echo htmlspecialchars($vi['status']); ?></span></td>
                                <td><?php if ($vi['status'] === 'Inside'): ?><button type="button" class="btn btn-xs btn-success" onclick="markVisOut(<?php echo $vi['id']; ?>)">Check OUT</button><?php endif; ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function gtTab(t, btn) { $('#gt_tab_veh,#gt_tab_vis').hide(); $('#gt_tab_' + t).show(); $('.mc-tab').removeClass('active'); $(btn).addClass('active'); }
function calcGvNet() {
    var g = parseFloat($('#gv_gross').val()) || 0, t = parseFloat($('#gv_tare').val()) || 0;
    if (g > 0 && t > 0) $('#gv_net').val(Math.abs(g - t).toFixed(1));
}
function saveVeh(e) { e.preventDefault(); $.post('<?php echo base_url("index.php/Governance/vehicle_save"); ?>', $('#veh_form').serialize(), function(r){ if (r && r.status === 'success') showPage('Governance/gate_register'); else alert(r?r.message:'Failed'); }, 'json'); return false; }
function markVehOut(id, g, t) {
    var ng = prompt('Final Gross Wt (Kg) at Gate Out:', g); if (ng === null) return;
    var nt = prompt('Final Tare Wt (Kg) at Gate Out:', t); if (nt === null) return;
    $.post('<?php echo base_url("index.php/Governance/vehicle_out"); ?>', { id: id, gross_wt_kg: ng, tare_wt_kg: nt }, function(){ showPage('Governance/gate_register'); }, 'json');
}
function saveVis(e) { e.preventDefault(); $.post('<?php echo base_url("index.php/Governance/visitor_save"); ?>', $('#vis_form').serialize(), function(r){ if (r && r.status === 'success') showPage('Governance/gate_register'); else alert(r?r.message:'Failed'); }, 'json'); return false; }
function markVisOut(id) { $.post('<?php echo base_url("index.php/Governance/visitor_out"); ?>', { id: id }, function(){ showPage('Governance/gate_register'); }, 'json'); }
</script>
