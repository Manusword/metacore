<?php $today = date('Y-m-d'); $soon = date('Y-m-d', strtotime('+30 days')); ?>
<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">📏 Measuring Equipment Calibration Register</h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'calibration')); ?>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div style="font-size:12px; font-weight:800; color:#e37209; margin-bottom:8px;">➕ Add / Update Calibration Entry</div>
        <form id="isoCalForm" onsubmit="return isoSaveCal(event);">
            <input type="hidden" name="id" id="ical_id" value="0">
            <div class="form-row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Equip Code *</label><input name="equip_code" id="ical_code" class="form-control form-control-sm" placeholder="INST-07" required></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Instrument Name *</label><input name="equip_name" id="ical_name" class="form-control form-control-sm" placeholder="Digital Micrometer" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Make / Model</label><input name="make_model" id="ical_make" class="form-control form-control-sm"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Range / L.C.</label><input name="range_lc" id="ical_range" class="form-control form-control-sm" placeholder="0-25mm / 0.001"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Location / Dept</label><input name="location" id="ical_loc" class="form-control form-control-sm" value="QC Lab"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Calib Date</label><input type="date" name="calib_date" id="ical_dt" class="form-control form-control-sm" value="<?php echo $today; ?>"></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Freq (M)</label><input type="number" name="freq_months" id="ical_freq" class="form-control form-control-sm" value="12"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Next Due Date</label><input type="date" name="next_due_date" id="ical_due" class="form-control form-control-sm"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">NABL Lab / Agency</label><input name="agency" id="ical_ag" class="form-control form-control-sm" placeholder="NABL Accredited Lab"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Certificate No.</label><input name="cert_no" id="ical_cert" class="form-control form-control-sm"></div>
                <div class="col-md-2 mb-2 d-flex align-items-end" style="gap:5px;">
                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold">💾 Save</button>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="$('#isoCalForm')[0].reset();$('#ical_id').val(0);">Reset</button>
                </div>
            </div>
        </form>
    </div>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr><th>Code</th><th>Instrument</th><th>Make / Range</th><th>Location</th><th>Calib Date</th><th>Next Due</th><th>Agency / Cert No.</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $nd = $r['next_due_date'] ?? '';
                    $badge = 'badge-success'; $st = 'VALID';
                    if ($nd && $nd < $today) { $badge = 'badge-danger'; $st = 'OVERDUE'; }
                    elseif ($nd && $nd <= $soon) { $badge = 'badge-warning'; $st = 'DUE SOON'; }
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['equip_code']); ?></strong></td>
                        <td style="font-weight:600; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['equip_name']); ?></td>
                        <td><?php echo htmlspecialchars(trim($r['make_model'] . ' ' . $r['range_lc'])); ?></td>
                        <td><?php echo htmlspecialchars($r['location']); ?></td>
                        <td><?php echo $r['calib_date'] ? date('d-m-Y', strtotime($r['calib_date'])) : '-'; ?></td>
                        <td style="font-weight:700;"><?php echo $nd ? date('d-m-Y', strtotime($nd)) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($r['agency']); ?><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['cert_no']); ?></small></td>
                        <td><span class="badge <?php echo $badge; ?>"><?php echo $st; ?></span></td>
                        <td style="white-space:nowrap;">
                            <button class="btn btn-xs btn-warning" style="font-size:10px;padding:2px 6px;" onclick='isoEditCal(<?php echo json_encode($r); ?>)'>✏</button>
                            <button class="btn btn-xs btn-danger" style="font-size:10px;padding:2px 6px;" onclick="isoDelCal(<?php echo intval($r['id']); ?>)">🗑</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function isoSaveCal(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/calib_save'); ?>', $('#isoCalForm').serialize(), function(r){
        if(r && r.status==='success'){ loadPage('Iso/calibration'); } else { alert((r && r.message) || 'Error'); }
    }, 'json');
    return false;
}
function isoEditCal(r){
    $('#ical_id').val(r.id); $('#ical_code').val(r.equip_code); $('#ical_name').val(r.equip_name);
    $('#ical_make').val(r.make_model); $('#ical_range').val(r.range_lc); $('#ical_loc').val(r.location);
    $('#ical_dt').val(r.calib_date); $('#ical_freq').val(r.freq_months); $('#ical_due').val(r.next_due_date);
    $('#ical_ag').val(r.agency); $('#ical_cert').val(r.cert_no); window.scrollTo(0,0);
}
function isoDelCal(id){
    if(!confirm('Delete this calibration record?')) return;
    $.post('<?php echo base_url('index.php/Iso/calib_delete'); ?>', {id:id}, function(){ loadPage('Iso/calibration'); }, 'json');
}
</script>
