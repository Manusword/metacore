<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">⚖ Risks, Opportunities &amp; Quality Objectives</h2>
        <div style="display:flex; gap:6px; flex-wrap:wrap;">
            <button type="button" class="iso-btn iso-btn-primary" onclick="$('#isoObjForm')[0].reset(); $('#isoObjModal').modal('show');">+ Add Objective</button>
            <button type="button" class="iso-btn iso-btn-sec" onclick="$('#isoRiskForm')[0].reset(); $('#isoRiskModal').modal('show');">+ Add Risk / Opp.</button>
        </div>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc_obj, 'print_type' => 'objectives')); ?>

    <!-- Clean 2-Report Switcher Buttons -->
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap:7px;">
        <button type="button" class="iso-btn ro-tab iso-btn-primary" onclick="roSwitch('obj', this)">🎯 Quality Objectives (<?php echo count($objectives); ?>)</button>
        <button type="button" class="iso-btn ro-tab iso-btn-sec" onclick="roSwitch('risk', this)">⚠ Risk &amp; Opportunity Register (<?php echo count($risks); ?>)</button>
    </div>

    <!-- Quality Objectives Table (MC-QMS-F-14) -->
    <div id="ro_pane_obj" class="ro-pane" style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🎯 Quality Objectives &amp; KPIs (<code>MC-QMS-F-14</code> • Clause 6.2)</h5>
            <div style="display:flex; gap:6px;">
                <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#isoObjForm')[0].reset(); $('#isoObjModal').modal('show');">+ Add Objective</button>
                <a href="<?php echo base_url('index.php/Iso/print_report/objectives'); ?>" target="_blank" class="iso-btn iso-btn-sm iso-btn-print">🖨 Print</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>No.</th><th>Dept</th><th>Quality Objective</th><th>Target</th><th>Actual</th><th>Freq</th><th>Owner</th><th>Status</th><th>Del</th></tr></thead>
                <tbody>
                <?php foreach ($objectives as $o): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($o['obj_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($o['department']); ?></td>
                        <td style="font-weight:600;color:var(--erp-text-strong);"><?php echo htmlspecialchars($o['objective_title']); ?></td>
                        <td><?php echo htmlspecialchars($o['target_val'] . ' ' . $o['unit']); ?></td>
                        <td><?php echo htmlspecialchars($o['actual_val'] !== '' ? ($o['actual_val'] . ' ' . $o['unit']) : '-'); ?></td>
                        <td><?php echo htmlspecialchars($o['frequency']); ?></td>
                        <td><?php echo htmlspecialchars($o['owner_name']); ?></td>
                        <td><span class="iso-pill <?php echo $o['status']==='At Risk' ? 'iso-pill-danger' : 'iso-pill-ok'; ?>"><?php echo htmlspecialchars($o['status']); ?></span></td>
                        <td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelObj(<?php echo intval($o['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Risk & Opportunity Table (MC-QMS-F-13) -->
    <div id="ro_pane_risk" class="ro-pane" style="display:none; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">⚠ Risk &amp; Opportunity Register (<code>MC-QMS-F-13</code> • Clause 6.1)</h5>
            <div style="display:flex; gap:6px;">
                <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#isoRiskForm')[0].reset(); $('#isoRiskModal').modal('show');">+ Add Risk</button>
                <a href="<?php echo base_url('index.php/Iso/print_report/risks'); ?>" target="_blank" class="iso-btn iso-btn-sm iso-btn-print">🖨 Print</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>No.</th><th>Process</th><th>Type</th><th>Description</th><th class="text-center">S×L = RPN</th><th>Mitigation Plan</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($risks)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-2">No risks/opportunities added yet.</td></tr>
                <?php else: foreach ($risks as $r):
                    $rcls = ($r['rpn_score'] >= 15) ? 'iso-pill-danger' : (($r['rpn_score'] >= 8) ? 'iso-pill-warn' : 'iso-pill-ok');
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['risk_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['process_area']); ?></td>
                        <td><?php echo htmlspecialchars($r['impact_type']); ?></td>
                        <td style="font-weight:600;color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['risk_desc']); ?></td>
                        <td class="text-center"><span class="iso-pill <?php echo $rcls; ?>"><?php echo $r['severity'] . '×' . $r['likelihood'] . ' = ' . $r['rpn_score']; ?></span></td>
                        <td><?php echo htmlspecialchars($r['mitigation_plan']); ?></td>
                        <td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelRisk(<?php echo intval($r['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Add Quality Objective -->
    <div class="modal fade" id="isoObjModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">🎯 Add Quality Objective</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="isoObjForm" onsubmit="return isoSaveObj(event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Obj No.</label><input name="obj_no" class="form-control form-control-sm" placeholder="OBJ-06"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Department</label><input name="department" class="form-control form-control-sm" value="Quality"></div>
        <div class="col-md-5 mb-2"><label style="font-size:11px;font-weight:700;">Status</label><select name="status" class="form-control form-control-sm"><option>On Track</option><option>At Risk</option><option>Achieved</option></select></div>
        <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:700;">Objective Title *</label><input name="objective_title" class="form-control form-control-sm" placeholder="e.g. Reduce Internal Scrap below 2%" required></div>
        <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:700;">Target Value</label><input name="target_val" class="form-control form-control-sm" placeholder="e.g. < 2%"></div>
        <div class="col-md-6 mb-2"><label style="font-size:11px;font-weight:700;">Actual Value</label><input name="actual_val" class="form-control form-control-sm" placeholder="e.g. 1.5%"></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Objective</button></div></form>
    </div></div></div>

    <!-- Modal: Add Risk / Opportunity -->
    <div class="modal fade" id="isoRiskModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">⚠ Add Risk / Opportunity</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="isoRiskForm" onsubmit="return isoSaveRisk(event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Process Area</label><input name="process_area" class="form-control form-control-sm" value="Stranding"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Type</label><select name="impact_type" class="form-control form-control-sm"><option>Risk</option><option>Opportunity</option></select></div>
        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Severity (1–5)</label><input type="number" min="1" max="5" name="severity" class="form-control form-control-sm" value="3"></div>
        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Likelihood (1–5)</label><input type="number" min="1" max="5" name="likelihood" class="form-control form-control-sm" value="3"></div>
        <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:700;">Risk / Opportunity Description *</label><textarea name="risk_desc" rows="2" class="form-control form-control-sm" required></textarea></div>
        <div class="col-md-12 mb-1"><label style="font-size:11px;font-weight:700;">Mitigation / Action Plan</label><textarea name="mitigation_plan" rows="2" class="form-control form-control-sm"></textarea></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Risk</button></div></form>
    </div></div></div>
</div>
<script>
function roSwitch(tab, btn){ $('.ro-pane').hide(); $('#ro_pane_'+tab).show(); $('.ro-tab').removeClass('iso-btn-primary').addClass('iso-btn-sec'); $(btn).removeClass('iso-btn-sec').addClass('iso-btn-primary'); }
function isoSaveObj(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/objective_save'); ?>', $('#isoObjForm').serialize(), function(){ $('#isoObjModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('Iso/risk_objectives'); }, 'json'); return false; }
function isoDelObj(id){ if(!confirm('Delete objective?')) return; $.post('<?php echo base_url('index.php/Iso/objective_delete'); ?>', {id:id}, function(){ loadPage('Iso/risk_objectives'); }, 'json'); }
function isoSaveRisk(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/risk_save'); ?>', $('#isoRiskForm').serialize(), function(){ $('#isoRiskModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('Iso/risk_objectives'); }, 'json'); return false; }
function isoDelRisk(id){ if(!confirm('Delete risk?')) return; $.post('<?php echo base_url('index.php/Iso/risk_delete'); ?>', {id:id}, function(){ loadPage('Iso/risk_objectives'); }, 'json'); }
</script>
