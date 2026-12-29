<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">🕵 Internal Audits &amp; Management Review (MRM)</h2>
        <button type="button" class="iso-btn iso-btn-primary" onclick="$('#isoAudForm')[0].reset(); $('#isoAudModal').modal('show');">+ Log Audit / MRM</button>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'audits')); ?>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr><th>No.</th><th>Type</th><th>Date</th><th>Dept / Clause</th><th>Finding</th><th>Corrective Action</th><th>Auditor</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-3">No audit or MRM entries logged yet. Click "+ Log Audit / MRM" above.</td></tr>
                <?php else: foreach ($rows as $r):
                    $fcls = in_array($r['finding_type'], array('Major NC','Minor NC')) ? 'iso-pill-danger' : ($r['finding_type']==='Conformity' ? 'iso-pill-ok' : 'iso-pill-warn');
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['audit_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['record_type']); ?></td>
                        <td><?php echo $r['audit_date'] ? date('d-m-Y', strtotime($r['audit_date'])) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($r['department']); ?><br><small class="text-muted"><?php echo htmlspecialchars($r['clause_ref']); ?></small></td>
                        <td><span class="iso-pill <?php echo $fcls; ?>"><?php echo htmlspecialchars($r['finding_type']); ?></span> <?php echo htmlspecialchars($r['finding_text']); ?></td>
                        <td><?php echo htmlspecialchars($r['corrective_action']); ?></td>
                        <td><?php echo htmlspecialchars($r['auditor']); ?></td>
                        <td><span class="iso-pill <?php echo $r['status']==='Closed' ? 'iso-pill-ok' : 'iso-pill-warn'; ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                        <td style="white-space:nowrap;">
                            <?php if ($r['status'] !== 'Closed'): ?>
                            <button type="button" class="iso-btn iso-btn-sm iso-btn-ok" onclick="isoCloseAud(<?php echo intval($r['id']); ?>)">✓ Close</button>
                            <?php endif; ?>
                            <button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelAud(<?php echo intval($r['id']); ?>)">🗑</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Log Internal Audit / MRM -->
    <div class="modal fade" id="isoAudModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">🕵 Log Internal Audit Finding / MRM Minute</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="isoAudForm" onsubmit="return isoSaveAud(event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Record Type</label><select name="record_type" class="form-control form-control-sm"><option>Internal Audit</option><option>Management Review (MRM)</option><option>External Surveillance</option></select></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Audit / MRM No.</label><input name="audit_no" class="form-control form-control-sm" placeholder="Auto"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="audit_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Department</label><input name="department" class="form-control form-control-sm" placeholder="Production / QC"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Clause Ref</label><input name="clause_ref" class="form-control form-control-sm" placeholder="8.5.1"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Finding Type</label><select name="finding_type" class="form-control form-control-sm"><option>Conformity</option><option>Observation</option><option>OFI</option><option>Minor NC</option><option>Major NC</option></select></div>
        <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:700;">Finding / Discussion Point *</label><textarea name="finding_text" rows="2" class="form-control form-control-sm" required></textarea></div>
        <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:700;">Corrective Action Plan</label><input name="corrective_action" class="form-control form-control-sm"></div>
        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Auditor</label><input name="auditor" class="form-control form-control-sm"></div>
        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Target Date</label><input type="date" name="target_date" class="form-control form-control-sm"></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Audit / MRM</button></div></form>
    </div></div></div>
</div>
<script>
function isoSaveAud(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/audit_save'); ?>', $('#isoAudForm').serialize(), function(r){ if(r&&r.status==='success'){ $('#isoAudModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('Iso/audits'); } else alert((r&&r.message)||'Error'); }, 'json'); return false; }
function isoCloseAud(id){ $.post('<?php echo base_url('index.php/Iso/audit_close'); ?>', {id:id}, function(){ loadPage('Iso/audits'); }, 'json'); }
function isoDelAud(id){ if(!confirm('Delete?')) return; $.post('<?php echo base_url('index.php/Iso/audit_delete'); ?>', {id:id}, function(){ loadPage('Iso/audits'); }, 'json'); }
</script>
