<?php defined('BASEPATH') OR exit('No direct script access allowed');
$open_c = 0; $crit_c = 0; $closed_c = 0;
foreach ($capas as $c) { if ($c['status'] === 'Closed') $closed_c++; else { $open_c++; if ($c['severity'] === 'Critical') $crit_c++; } }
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
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="mc-mod">
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🎯 Customer Complaint & ISO 8D / CAPA Tracker</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">Log OEM Customer Quality Complaints → Containment → 5-Why Root Cause → Corrective & Preventive Action → Print 8D Report</div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Complaints</div><div class="k-val"><?php echo count($capas); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Open CAPAs</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $open_c; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Critical Open</div><div class="k-val" style="color:var(--erp-red);"><?php echo $crit_c; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Closed CAPAs</div><div class="k-val" style="color:var(--erp-green);"><?php echo $closed_c; ?></div></div></div>
    </div>

    <div class="mc-card">
        <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Register Customer Complaint / 8D CAPA</h5>
        <form id="capa_form" onsubmit="return saveCapa(event)">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Customer *</label>
                    <select name="customer_id" class="mc-inp" onchange="$('#capa_cname').val($(this).find('option:selected').text())">
                        <option value="0">-- Select Customer --</option>
                        <?php foreach ($customers as $cu): ?><option value="<?php echo $cu['id']; ?>"><?php echo htmlspecialchars($cu['name']); ?></option><?php endforeach; ?>
                    </select>
                    <input type="hidden" name="customer_name" id="capa_cname" value="">
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Product (Wire Rope / Strand)</label>
                    <select name="product_name" class="mc-inp"><option value="">-- Select --</option><?php foreach ($products as $p): ?><option><?php echo htmlspecialchars($p['name']); ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Grade</label><select name="grade_name" class="mc-inp"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Invoice / Spool No</label><input type="text" name="invoice_no" class="mc-inp" placeholder="Inv / Spool #"></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Affected Qty (Kg)</label><input type="number" step="0.1" name="affected_qty_kg" class="mc-inp" value="0"></div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Severity</label>
                    <select name="severity" class="mc-inp"><option>Major</option><option>Critical</option><option>Minor</option></select>
                </div>
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Defect Category</label>
                    <select name="defect_category" class="mc-inp"><option>Tensile / Breaking Load</option><option>Diameter Oversize/Undersize</option><option>Loose Strands / Lay Length</option><option>Rust / Surface / Zinc</option><option>Excess Joints / Length Short</option><option>Packing / Reel Damage</option></select>
                </div>
                <div class="col-md-3 mb-2"><label class="mc-lbl">CAPA Owner</label><input type="text" name="owner_name" class="mc-inp" value="QC Head"></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Target Close Date</label><input type="date" name="target_close_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Status</label><select name="status" class="mc-inp"><option>Open</option><option>In Progress</option><option>Closed</option></select></div>
                <div class="col-md-6 mb-2"><label class="mc-lbl">D2: Problem Description</label><textarea name="d2_problem_desc" class="mc-inp" rows="2" placeholder="Describe customer complaint & observed defect"></textarea></div>
                <div class="col-md-6 mb-2"><label class="mc-lbl">D3: Immediate Containment Action</label><textarea name="d3_containment" class="mc-inp" rows="2" placeholder="Quarantine affected batch / sort stock / replace spools"></textarea></div>
                <div class="col-md-4 mb-2"><label class="mc-lbl">D4: Root Cause (5-Why Analysis)</label><textarea name="d4_root_cause" class="mc-inp" rows="2" placeholder="Why did the defect occur?"></textarea></div>
                <div class="col-md-4 mb-2"><label class="mc-lbl">D5: Corrective Action</label><textarea name="d5_corrective_action" class="mc-inp" rows="2" placeholder="Permanent fix on machine / die / RM check"></textarea></div>
                <div class="col-md-4 mb-2"><label class="mc-lbl">D6: Preventive Action (System Update)</label><textarea name="d6_preventive_action" class="mc-inp" rows="2" placeholder="Update SOP / QC spec / PM checklist"></textarea></div>
                <div class="col-md-12"><button type="submit" class="btn btn-primary">💾 Save 8D CAPA Report</button></div>
            </div>
        </form>
    </div>

    <div class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>CAPA No</th><th>Date</th><th>Customer & Product</th><th>Defect & Severity</th><th>Root Cause / Action</th><th>Target / Owner</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($capas)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">Zero customer complaints recorded. Log any OEM quality issue above for ISO 8D traceability.</td></tr>
                    <?php else: foreach ($capas as $c):
                        $scls = $c['severity'] === 'Critical' ? 'red' : ($c['severity'] === 'Major' ? 'amber' : 'green');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($c['capa_no']); ?></b></td>
                            <td><?php echo htmlspecialchars($c['complaint_date']); ?></td>
                            <td><b><?php echo htmlspecialchars($c['customer_name']); ?></b><br><small><?php echo htmlspecialchars($c['product_name'] . ' ' . $c['grade_name']); ?></small></td>
                            <td><?php echo htmlspecialchars($c['defect_category']); ?><br><span class="mc-badge <?php echo $scls; ?>"><?php echo htmlspecialchars($c['severity']); ?></span></td>
                            <td style="max-width:240px;"><small><?php echo htmlspecialchars($c['d4_root_cause'] ?: $c['d2_problem_desc']); ?></small></td>
                            <td><?php echo htmlspecialchars($c['target_close_date']); ?><br><small><?php echo htmlspecialchars($c['owner_name']); ?></small></td>
                            <td><span class="mc-badge <?php echo $c['status'] === 'Closed' ? 'green' : 'amber'; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Governance/capa_print/' . $c['id']); ?>">🖨 8D PDF</a>
                                <?php if ($c['status'] !== 'Closed'): ?>
                                    <button type="button" class="btn btn-xs btn-success" onclick="closeCapa(<?php echo $c['id']; ?>)">✓ Close</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function saveCapa(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Governance/capa_save"); ?>', $('#capa_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Governance/capa'); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function closeCapa(id) {
    var rc = prompt('Final Root Cause Summary (optional):', ''); if (rc === null) return;
    var ca = prompt('Verified Corrective Action (optional):', ''); if (ca === null) return;
    $.post('<?php echo base_url("index.php/Governance/capa_close"); ?>', { id: id, root_cause: rc, corrective: ca }, function() { showPage('Governance/capa'); }, 'json');
}
</script>
