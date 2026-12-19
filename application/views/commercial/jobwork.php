<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tot_out = 0; $open_cnt = 0;
foreach ($challans as $c) { if ($c['status'] !== 'Closed') { $open_cnt++; $tot_out += floatval($c['balance_kg']); } }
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
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🏭 Outsourced Job Work (GST Challan 57F4 / ITC-04)</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">Issue wire/strand for external Galvanizing, Annealing, Drawing or Coating → Track Process Loss % & Return Receipts</div>

    <div class="row mb-3">
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Job Work Challans</div><div class="k-val"><?php echo count($challans); ?></div></div></div>
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">Open Challans</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $open_cnt; ?></div></div></div>
        <div class="col-md-4 mb-2"><div class="mc-kpi"><div class="k-lbl">Material Pending With Job Workers</div><div class="k-val" style="color:var(--erp-red);"><?php echo number_format($tot_out, 2); ?> Kg</div></div></div>
    </div>

    <div class="mc-card">
        <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Issue New Job Work Out Challan</h5>
        <form id="jw_form" onsubmit="return saveJw(event)">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <label class="mc-lbl">Job Worker (Supplier/Vendor) *</label>
                    <select name="vendor_id" class="mc-inp" onchange="var s=$(this).find('option:selected');$('#jw_vname').val(s.data('name')||'');$('#jw_vgst').val(s.data('gst')||'');">
                        <option value="0">-- Select or Type Below --</option>
                        <?php foreach ($suppliers as $s): ?><option value="<?php echo $s['id']; ?>" data-name="<?php echo htmlspecialchars($s['name']); ?>" data-gst="<?php echo htmlspecialchars($s['gst_no']); ?>"><?php echo htmlspecialchars($s['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2"><label class="mc-lbl">Job Worker Name *</label><input type="text" name="vendor_name" id="jw_vname" class="mc-inp" required></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Vendor GSTIN</label><input type="text" name="vendor_gstin" id="jw_vgst" class="mc-inp"></div>
                <div class="col-md-2 mb-2">
                    <label class="mc-lbl">Outsourced Process *</label>
                    <select name="process_type" class="mc-inp"><option>Galvanizing</option><option>Annealing</option><option>Wire Drawing</option><option>PVC / Nylon Coating</option><option>Stranding / Closing</option><option>Heat Treatment</option></select>
                </div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Challan Date</label><input type="date" name="challan_date" class="mc-inp" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-4 mb-2"><label class="mc-lbl">Material Description *</label><input type="text" name="material_desc" class="mc-inp" placeholder="e.g. GI 0.45mm Wire Coils for Heavy Zinc Coating" required></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Grade</label><select name="grade_name" class="mc-inp"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Issued Qty (Kg) *</label><input type="number" step="0.01" name="issued_qty_kg" class="mc-inp" value="1000" required></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Allowed Loss %</label><input type="number" step="0.1" name="allowed_loss_pct" class="mc-inp" value="2.0"></div>
                <div class="col-md-2 mb-2"><label class="mc-lbl">Job Charge ₹/Kg</label><input type="number" step="0.01" name="rate_per_kg" class="mc-inp" value="12.00"></div>
                <div class="col-md-3 mb-2"><label class="mc-lbl">Vehicle No</label><input type="text" name="vehicle_no" class="mc-inp" placeholder="RJ40GA1234"></div>
                <div class="col-md-3 mb-2"><label class="mc-lbl">Expected Return Date</label><input type="date" name="expected_return_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+10 days')); ?>"></div>
                <div class="col-md-4 mb-2"><label class="mc-lbl">Remarks</label><input type="text" name="remarks" class="mc-inp" placeholder="Zinc coating min 45 gsm"></div>
                <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">💾 Issue Challan</button></div>
            </div>
        </form>
    </div>

    <div class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Challan No</th><th>Date / Process</th><th>Job Worker</th><th>Material</th><th>Issued (Kg)</th><th>Received + Scrap</th><th>Pending / Loss %</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($challans)): ?>
                        <tr><td colspan="9" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No job work challans issued yet.</td></tr>
                    <?php else: foreach ($challans as $c):
                        $cls = ($c['status'] === 'Closed') ? 'green' : (($c['status'] === 'Partial Received') ? 'amber' : 'red');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($c['challan_no']); ?></b></td>
                            <td><?php echo htmlspecialchars($c['challan_date']); ?><br><small style="color:var(--erp-cyan);"><?php echo htmlspecialchars($c['process_type']); ?></small></td>
                            <td><b><?php echo htmlspecialchars($c['vendor_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($c['vendor_gstin']); ?></small></td>
                            <td><?php echo htmlspecialchars($c['material_desc']); ?> <small>(<?php echo htmlspecialchars($c['grade_name']); ?>)</small></td>
                            <td><b><?php echo number_format($c['issued_qty_kg'], 2); ?></b></td>
                            <td><?php echo number_format($c['received_qty_kg'], 2); ?> + <?php echo number_format($c['scrap_returned_kg'], 2); ?> scr</td>
                            <td><b><?php echo number_format($c['balance_kg'], 2); ?> Kg</b><br><small>Loss: <?php echo $c['actual_loss_pct']; ?>% (Allow <?php echo $c['allowed_loss_pct']; ?>%)</small></td>
                            <td><span class="mc-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Commercial/jobwork_print/' . $c['id']); ?>">🖨 Challan</a>
                                <button type="button" class="btn btn-xs btn-primary" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Commercial/jobwork_mail_preview/' . intval($c['id'])); ?>', sendUrl: '<?php echo base_url('index.php/Commercial/jobwork_mail_send'); ?>' })">✉ Mail</button>
                                <?php if ($c['status'] !== 'Closed'): ?>
                                    <button type="button" class="btn btn-xs btn-success" onclick="recJw(<?php echo $c['id']; ?>, '<?php echo htmlspecialchars($c['challan_no']); ?>', <?php echo floatval($c['balance_kg']); ?>)">📥 Receive</button>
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
function saveJw(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Commercial/jobwork_save"); ?>', $('#jw_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Commercial/jobwork'); else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function recJw(id, no, bal) {
    var rkg = prompt('Processed Material Received (Kg) against ' + no + ' (Pending: ' + bal + ' Kg):', bal);
    if (rkg === null) return;
    var skg = prompt('Scrap Returned (Kg, enter 0 if none):', '0');
    if (skg === null) return;
    var bill = prompt('Job Worker Bill No (optional):', '');
    $.post('<?php echo base_url("index.php/Commercial/jobwork_receive"); ?>', { id: id, add_received_kg: rkg, add_scrap_kg: skg, jobwork_bill_no: bill || '' }, function(r) {
        if (r && r.status === 'success') showPage('Commercial/jobwork');
    }, 'json');
}
</script>
<?php $this->load->view('include/erp_mail_modal'); ?>
