<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">📁 Document Control &amp; SOP Vault</h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>

    <!-- Add / Update Controlled Document -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div style="font-size:12px; font-weight:800; color:#e37209; margin-bottom:8px;">➕ Add / Revise Controlled Document</div>
        <form id="isoDocForm" onsubmit="return isoSaveDoc(event);">
            <input type="hidden" name="id" id="idoc_id" value="0">
            <div class="form-row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Doc No. *</label><input name="doc_no" id="idoc_no" class="form-control form-control-sm" placeholder="MC-QMS-F-17" required></div>
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Document Title *</label><input name="doc_title" id="idoc_title" class="form-control form-control-sm" placeholder="e.g. Die Inspection Checklist" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Type</label>
                    <select name="doc_type" id="idoc_type" class="form-control form-control-sm">
                        <option>Manual</option><option>SOP</option><option selected>Form</option><option>Register</option><option>Work Instruction</option>
                    </select>
                </div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Clause Ref</label><input name="clause_ref" id="idoc_clause" class="form-control form-control-sm" placeholder="8.5.1"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Rev No.</label><input name="rev_no" id="idoc_rev" class="form-control form-control-sm" value="00"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Department</label><input name="department" id="idoc_dept" class="form-control form-control-sm" value="Quality"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Effective Date</label><input type="date" name="effective_date" id="idoc_eff" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Owner</label><input name="owner_name" id="idoc_owner" class="form-control form-control-sm" value="QMR / Admin"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">ERP Link (optional)</label><input name="erp_route" id="idoc_route" class="form-control form-control-sm" placeholder="e.g. Qc/list_test1"></div>
                <div class="col-md-3 mb-2 d-flex align-items-end" style="gap:6px;">
                    <button type="submit" class="iso-btn iso-btn-primary">💾 Save Document</button>
                    <button type="button" class="iso-btn iso-btn-sec" onclick="$('#isoDocForm')[0].reset();$('#idoc_id').val(0);">Reset</button>
                </div>
            </div>
        </form>
    </div>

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
                $new_review_docs = array('MCI-PROD-CHK-01','MCI-QMS-NCR-02');
                foreach ($rows as $r):
                    $r_route = ltrim((string)($r['erp_route'] ?? ''), '/');
                    $is_qms_print = (stripos($r_route, 'Iso/qms_') === 0 || stripos($r_route, 'Iso/wi_') === 0 || stripos($r_route, 'Iso/print_') === 0);
                    $is_review_new = in_array((string)($r['doc_no'] ?? ''), $new_review_docs, true);
                    $open_href = $is_qms_print
                        ? base_url('index.php/' . $r_route)
                        : base_url('index.php/Welcome/home?' . $r_route);
                    $t_key = strtolower(trim((string)($r['doc_type'] ?? '')));
                    $t_style = $type_colors[$t_key] ?? 'background:#475569;color:#fff;';
                ?>
                    <tr <?php if ($is_review_new) echo 'style="background:rgba(227,114,9,0.09); border-left:4px solid #e37209;"'; ?>>
                        <td><code style="font-weight:800; color:<?php echo $is_review_new ? '#d97706' : '#0284c7'; ?>;"><?php echo htmlspecialchars($r['doc_no']); ?></code></td>
                        <td style="font-weight:600; color:var(--erp-text-strong);">
                            <?php echo htmlspecialchars($r['doc_title']); ?>
                            <?php if ($is_review_new): ?><span style="display:inline-block;background:#e37209;color:#fff;font-size:9px;font-weight:800;padding:1px 5px;border-radius:3px;margin-left:5px;">REVIEW</span><?php endif; ?>
                        </td>
                        <td><span style="display:inline-block;padding:2px 8px;border-radius:99px;font-size:10.5px;font-weight:700;white-space:nowrap;<?php echo $t_style; ?>"><?php echo htmlspecialchars($r['doc_type']); ?></span></td>
                        <td><?php echo htmlspecialchars($r['clause_ref']); ?></td>
                        <td><?php echo htmlspecialchars($r['department']); ?></td>
                        <td class="text-center"><strong><?php echo htmlspecialchars($r['rev_no']); ?></strong></td>
                        <td><?php echo !empty($r['effective_date']) ? date('d-m-Y', strtotime($r['effective_date'])) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($r['owner_name']); ?></td>
                        <td style="white-space:nowrap;">
                            <?php if ($r_route !== ''): ?>
                                <a href="<?php echo $open_href; ?>" target="_blank" rel="noopener" class="iso-btn iso-btn-sm <?php echo $is_review_new ? 'iso-btn-primary' : 'iso-btn-hub'; ?>" title="Open linked report in new tab"><?php echo $is_review_new ? 'Review ↗' : 'Open ↗'; ?></a>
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
</div>
<script>
function isoSaveDoc(e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/doc_save'); ?>', $('#isoDocForm').serialize(), function(r){
        if(r && r.status==='success'){ loadPage('Iso/documents'); }
        else { alert((r && r.message) || 'Error saving'); }
    }, 'json');
    return false;
}
function isoEditDoc(r){
    $('#idoc_id').val(r.id); $('#idoc_no').val(r.doc_no); $('#idoc_title').val(r.doc_title);
    $('#idoc_type').val(r.doc_type); $('#idoc_clause').val(r.clause_ref); $('#idoc_rev').val(r.rev_no);
    $('#idoc_dept').val(r.department); $('#idoc_eff').val(r.effective_date); $('#idoc_owner').val(r.owner_name);
    $('#idoc_route').val(r.erp_route); window.scrollTo(0,0);
}
function isoDelDoc(id){
    if(!confirm('Delete this controlled document?')) return;
    $.post('<?php echo base_url('index.php/Iso/doc_delete'); ?>', {id:id}, function(){ loadPage('Iso/documents'); }, 'json');
}
</script>
