<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">📁 Document Control &amp; SOP Vault</h2>
        <button type="button" class="iso-btn iso-btn-primary" onclick="$('#isoDocForm')[0].reset(); $('#idoc_id').val(0); $('#isoDocModal').modal('show');">+ Add Controlled Document</button>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>

    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);">
                    <tr><th>Doc No.</th><th>Title</th><th>Type</th><th>Clause</th><th>Dept</th><th>Rev</th><th>Effective</th><th>Owner</th><th>Report / Link</th><th>Status</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php
                $type_colors = array(
                    'manual'           => 'background:#4f46e5;color:#fff;',
                    'sop'              => 'background:#0284c7;color:#fff;',
                    'policy'           => 'background:#7c3aed;color:#fff;',
                    'form'             => 'background:#d97706;color:#fff;',
                    'register'         => 'background:#0d9488;color:#fff;',
                    'record'           => 'background:#059669;color:#fff;',
                    'work instruction' => 'background:#e11d48;color:#fff;',
                    'specification'    => 'background:#0891b2;color:#fff;',
                    'report'           => 'background:#334155;color:#fff;',
                    'chart'            => 'background:#65a30d;color:#fff;',
                );
                foreach ($rows as $r):
                    $r_route = ltrim((string)($r['erp_route'] ?? ''), '/');
                    $is_qms_print = (stripos($r_route, 'Iso/qms_') === 0 || stripos($r_route, 'Iso/wi_') === 0 || stripos($r_route, 'Iso/print_') === 0 || stripos($r_route, 'print_') !== false || stripos($r_route, 'fishbone_print') !== false);
                    $open_href = $is_qms_print
                        ? base_url('index.php/' . $r_route)
                        : base_url('index.php/Welcome/home?' . $r_route);
                    $t_key = strtolower(trim((string)($r['doc_type'] ?? '')));
                    $t_style = $type_colors[$t_key] ?? 'background:#475569;color:#fff;';
                ?>
                    <tr>
                        <td><code style="font-weight:800; color:#0284c7;"><?php echo htmlspecialchars($r['doc_no']); ?></code></td>
                        <td style="font-weight:600; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['doc_title']); ?></td>
                        <td><span style="display:inline-block;padding:2px 8px;border-radius:99px;font-size:10.5px;font-weight:700;white-space:nowrap;<?php echo $t_style; ?>"><?php echo htmlspecialchars($r['doc_type']); ?></span></td>
                        <td><?php echo htmlspecialchars($r['clause_ref']); ?></td>
                        <td><?php echo htmlspecialchars($r['department']); ?></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($r['rev_no']); ?></strong></td>
                        <td><?php echo !empty($r['effective_date']) ? date('d-m-Y', strtotime($r['effective_date'])) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($r['owner_name']); ?></td>
                        <td style="white-space:nowrap;">
                            <?php if ($r_route !== ''): ?>
                                <a href="<?php echo $open_href; ?>" target="_blank" rel="noopener" class="iso-btn iso-btn-sm iso-btn-hub" title="Open linked report in new tab">Open ↗</a>
                            <?php else: ?>
                                <span style="font-size:10.5px; color:var(--erp-text-muted);">SOP Ref</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="iso-pill iso-pill-ok"><?php echo htmlspecialchars($r['status']); ?></span></td>
                        <td style="white-space:nowrap;">
                            <button type="button" class="iso-btn iso-btn-sm iso-btn-edit" onclick='isoEditDoc(<?php echo json_encode($r); ?>)'>✏</button>
                            <button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelDoc(<?php echo intval($r['id']); ?>)">🗑</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Add / Revise Controlled Document -->
    <div class="modal fade" id="isoDocModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">📁 Add / Revise Controlled Document</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="isoDocForm" onsubmit="return isoSaveDoc(event);"><div class="modal-body" style="padding:14px 16px;">
        <input type="hidden" name="id" id="idoc_id" value="0">
        <div class="form-row">
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Doc No. *</label><input name="doc_no" id="idoc_no" class="form-control form-control-sm" placeholder="MC-QMS-F-17" required></div>
          <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Document Title *</label><input name="doc_title" id="idoc_title" class="form-control form-control-sm" placeholder="e.g. Die Inspection Checklist" required></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Type</label><select name="doc_type" id="idoc_type" class="form-control form-control-sm"><option>Manual</option><option>SOP</option><option selected>Form</option><option>Register</option><option>Work Instruction</option></select></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Clause Ref</label><input name="clause_ref" id="idoc_clause" class="form-control form-control-sm" placeholder="8.5.1"></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Rev No.</label><input name="rev_no" id="idoc_rev" class="form-control form-control-sm" value="00"></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Department</label><input name="department" id="idoc_dept" class="form-control form-control-sm" value="Quality"></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Effective Date</label><input type="date" name="effective_date" id="idoc_eff" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
          <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Owner</label><input name="owner_name" id="idoc_owner" class="form-control form-control-sm" value="QMR / Admin"></div>
          <div class="col-md-12 mb-1"><label style="font-size:11px;font-weight:700;">ERP Link (optional)</label><input name="erp_route" id="idoc_route" class="form-control form-control-sm" placeholder="e.g. Qc/list_test1"></div>
        </div>
      </div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Document</button></div></form>
    </div></div></div>
</div>
<script>
function isoSaveDoc(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/doc_save'); ?>', $('#isoDocForm').serialize(), function(r){
        if(r && r.status==='success'){ $('#isoDocModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('Iso/documents'); }
        else { alert((r && r.message) || 'Error saving'); }
    }, 'json');
    return false;
}
function isoEditDoc(r){
    $('#idoc_id').val(r.id); $('#idoc_no').val(r.doc_no); $('#idoc_title').val(r.doc_title);
    $('#idoc_type').val(r.doc_type); $('#idoc_clause').val(r.clause_ref); $('#idoc_rev').val(r.rev_no);
    $('#idoc_dept').val(r.department); $('#idoc_eff').val(r.effective_date); $('#idoc_owner').val(r.owner_name);
    $('#idoc_route').val(r.erp_route); $('#isoDocModal').modal('show');
}
function isoDelDoc(id){
    if(!confirm('Delete this document?')) return;
    $.post('<?php echo base_url('index.php/Iso/doc_delete'); ?>', {id:id}, function(){ loadPage('Iso/documents'); }, 'json');
}
</script>
