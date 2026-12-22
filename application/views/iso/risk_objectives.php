<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">⚖ Risks, Opportunities &amp; Quality Objectives</h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc_obj, 'print_type' => 'objectives')); ?>

    <!-- Quality Objectives (MC-QMS-F-14) -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🎯 Quality Objectives &amp; KPIs (<code>MC-QMS-F-14</code> • Clause 6.2)</h5>
            <a href="<?php echo base_url('index.php/Iso/print_report/objectives'); ?>" target="_blank" class="btn btn-xs" style="background:#e37209;color:#fff;font-size:11px;font-weight:700;padding:3px 9px;">🖨 Print</a>
        </div>
        <form id="isoObjForm" onsubmit="return isoSaveObj(event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-1 mb-1"><input name="obj_no" class="form-control form-control-sm" placeholder="OBJ-06"></div>
                <div class="col-md-2 mb-1"><input name="department" class="form-control form-control-sm" placeholder="Dept" value="Quality"></div>
                <div class="col-md-4 mb-1"><input name="objective_title" class="form-control form-control-sm" placeholder="Objective Title *" required></div>
                <div class="col-md-1 mb-1"><input name="target_val" class="form-control form-control-sm" placeholder="Target"></div>
                <div class="col-md-1 mb-1"><input name="actual_val" class="form-control form-control-sm" placeholder="Actual"></div>
                <div class="col-md-2 mb-1"><select name="status" class="form-control form-control-sm"><option>On Track</option><option>At Risk</option><option>Achieved</option></select></div>
                <div class="col-md-1 mb-1"><button type="submit" class="btn btn-sm btn-primary btn-block">+ Add</button></div>
            </div>
        </form>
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
                        <td><span class="badge <?php echo $o['status']==='At Risk' ? 'badge-danger' : 'badge-success'; ?>"><?php echo htmlspecialchars($o['status']); ?></span></td>
                        <td><button class="btn btn-xs btn-danger" style="font-size:10px;padding:1px 6px;" onclick="isoDelObj(<?php echo intval($o['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Risk & Opportunity Register (MC-QMS-F-13) -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">⚠ Risk &amp; Opportunity Register (<code>MC-QMS-F-13</code> • Clause 6.1)</h5>
            <a href="<?php echo base_url('index.php/Iso/print_report/risks'); ?>" target="_blank" class="btn btn-xs" style="background:#e37209;color:#fff;font-size:11px;font-weight:700;padding:3px 9px;">🖨 Print</a>
        </div>
        <form id="isoRiskForm" onsubmit="return isoSaveRisk(event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><input name="process_area" class="form-control form-control-sm" placeholder="Process (e.g. Stranding)" value="Stranding"></div>
                <div class="col-md-1 mb-1"><select name="impact_type" class="form-control form-control-sm"><option>Risk</option><option>Opportunity</option></select></div>
                <div class="col-md-3 mb-1"><input name="risk_desc" class="form-control form-control-sm" placeholder="Risk / Opportunity Description *" required></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="severity" class="form-control form-control-sm" value="3" title="Severity 1-5"></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="likelihood" class="form-control form-control-sm" value="3" title="Likelihood 1-5"></div>
                <div class="col-md-3 mb-1"><input name="mitigation_plan" class="form-control form-control-sm" placeholder="Mitigation / Action Plan"></div>
                <div class="col-md-1 mb-1"><button type="submit" class="btn btn-sm btn-primary btn-block">+ Add</button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>No.</th><th>Process</th><th>Type</th><th>Description</th><th class="text-center">S×L = RPN</th><th>Mitigation Plan</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($risks)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-2">No risks/opportunities added yet.</td></tr>
                <?php else: foreach ($risks as $r):
                    $rcls = ($r['rpn_score'] >= 15) ? 'badge-danger' : (($r['rpn_score'] >= 8) ? 'badge-warning' : 'badge-success');
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['risk_no']); ?></strong></td>
                        <td><?php echo htmlspecialchars($r['process_area']); ?></td>
                        <td><?php echo htmlspecialchars($r['impact_type']); ?></td>
                        <td style="font-weight:600;color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['risk_desc']); ?></td>
                        <td class="text-center"><span class="badge <?php echo $rcls; ?>"><?php echo $r['severity'] . '×' . $r['likelihood'] . ' = ' . $r['rpn_score']; ?></span></td>
                        <td><?php echo htmlspecialchars($r['mitigation_plan']); ?></td>
                        <td><button class="btn btn-xs btn-danger" style="font-size:10px;padding:1px 6px;" onclick="isoDelRisk(<?php echo intval($r['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function isoSaveObj(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/objective_save'); ?>', $('#isoObjForm').serialize(), function(){ loadPage('Iso/risk_objectives'); }, 'json'); return false; }
function isoDelObj(id){ if(!confirm('Delete objective?')) return; $.post('<?php echo base_url('index.php/Iso/objective_delete'); ?>', {id:id}, function(){ loadPage('Iso/risk_objectives'); }, 'json'); }
function isoSaveRisk(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/risk_save'); ?>', $('#isoRiskForm').serialize(), function(){ loadPage('Iso/risk_objectives'); }, 'json'); return false; }
function isoDelRisk(id){ if(!confirm('Delete risk?')) return; $.post('<?php echo base_url('index.php/Iso/risk_delete'); ?>', {id:id}, function(){ loadPage('Iso/risk_objectives'); }, 'json'); }
</script>
