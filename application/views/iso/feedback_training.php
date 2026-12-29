<?php
$sec = isset($only_section) ? $only_section : 'both';
$sm_emps = $skill_matrix['emps'] ?? array();
$sm_mcs  = $skill_matrix['mcs'] ?? array();
$sm_map  = $skill_matrix['map'] ?? array();
$default_tab = ($sec === 'training') ? 'training' : 'feedback';
?>
<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">
            <?php echo ($sec === 'feedback') ? '😊 Customer Satisfaction & Feedback Register' : (($sec === 'training') ? '🎓 Employee Training & Skill Matrix' : '😊 Customer Feedback, 🎓 Training & 🎯 Skill Matrix'); ?>
        </h2>
        <div style="display:flex; flex-wrap:wrap; gap:6px;">
            <?php if ($sec === 'both' || $sec === 'feedback'): ?>
                <button type="button" class="iso-btn iso-btn-primary" onclick="$('#isoFbForm')[0].reset(); $('#isoFbModal').modal('show');">+ Add Feedback</button>
            <?php endif; ?>
            <?php if ($sec === 'both' || $sec === 'training'): ?>
                <button type="button" class="iso-btn iso-btn-primary" onclick="$('#isoTrForm')[0].reset(); $('#isoTrModal').modal('show');">+ Add Training</button>
            <?php endif; ?>
        </div>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => ($sec === 'training' ? $doc_tr : $doc_fb), 'print_type' => ($sec === 'training' ? 'training' : 'feedback'))); ?>

    <!-- Clean Report Section Switcher Buttons -->
    <?php if ($sec !== 'feedback'): ?>
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap:7px;">
        <?php if ($sec === 'both'): ?>
            <button type="button" class="iso-btn iso-ft-tab iso-btn-primary" data-tab="feedback" onclick="ftSwitch('feedback', this)">😊 Customer Feedback (<?php echo count($feedbacks); ?>)</button>
        <?php endif; ?>
        <button type="button" class="iso-btn iso-ft-tab <?php echo ($default_tab === 'training') ? 'iso-btn-primary' : 'iso-btn-sec'; ?>" data-tab="training" onclick="ftSwitch('training', this)">🎓 Training Register (<?php echo count($trainings); ?>)</button>
        <button type="button" class="iso-btn iso-ft-tab iso-btn-sec" data-tab="skill" onclick="ftSwitch('skill', this)">🎯 Operator Skill Matrix (<?php echo count($sm_emps); ?>)</button>
    </div>
    <?php endif; ?>

    <?php if ($sec === 'both' || $sec === 'feedback'): ?>
    <!-- Customer Feedback Table (MC-QMS-F-15) -->
    <div id="ft_pane_feedback" class="ft-pane" style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">😊 Customer Satisfaction &amp; Feedback (<code>MC-QMS-F-15</code> • Clause 9.1.2)</h5>
            <div style="display:flex; gap:6px;">
                <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#isoFbForm')[0].reset(); $('#isoFbModal').modal('show');">+ Add Feedback</button>
                <a href="<?php echo base_url('index.php/Iso/print_report/feedback'); ?>" target="_blank" class="iso-btn iso-btn-sm iso-btn-print">🖨 Print</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Customer</th><th class="text-center">Q</th><th class="text-center">D</th><th class="text-center">P</th><th class="text-center">S</th><th class="text-center">Overall %</th><th>Comments</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($feedbacks)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-2">No customer feedback logged yet. Click "+ Add Feedback" to record one.</td></tr>
                <?php else: foreach ($feedbacks as $f): ?>
                    <tr>
                        <td><?php echo $f['feedback_date'] ? date('d-m-Y', strtotime($f['feedback_date'])) : '-'; ?></td>
                        <td style="font-weight:700;color:var(--erp-text-strong);"><?php echo htmlspecialchars($f['customer_name']); ?></td>
                        <td class="text-center"><?php echo $f['quality_score']; ?></td>
                        <td class="text-center"><?php echo $f['delivery_score']; ?></td>
                        <td class="text-center"><?php echo $f['packing_score']; ?></td>
                        <td class="text-center"><?php echo $f['service_score']; ?></td>
                        <td class="text-center"><span class="iso-pill <?php echo $f['overall_pct']>=80?'iso-pill-ok':($f['overall_pct']>=60?'iso-pill-warn':'iso-pill-danger'); ?>"><?php echo $f['overall_pct']; ?>%</span></td>
                        <td><?php echo htmlspecialchars($f['comments']); ?></td>
                        <td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelFb(<?php echo intval($f['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Add Customer Feedback -->
    <div class="modal fade" id="isoFbModal" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px;">
          <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
            <h5 class="modal-title" style="margin:0; font-size:14.5px; font-weight:800;">+ Add Customer Feedback (MC-QMS-F-15)</h5>
            <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text);">&times;</button>
          </div>
          <form id="isoFbForm" onsubmit="return isoSaveFb(event);">
            <div class="modal-body" style="padding:14px 16px;">
              <div class="form-row">
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Feedback Date</label><input type="date" name="feedback_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Customer Name *</label><input name="customer_name" list="isoCustList" class="form-control form-control-sm" placeholder="Customer Name *" required></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Quality (1–5)</label><input type="number" min="1" max="5" name="quality_score" class="form-control form-control-sm" value="5"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Delivery (1–5)</label><input type="number" min="1" max="5" name="delivery_score" class="form-control form-control-sm" value="5"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Packing (1–5)</label><input type="number" min="1" max="5" name="packing_score" class="form-control form-control-sm" value="5"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Service (1–5)</label><input type="number" min="1" max="5" name="service_score" class="form-control form-control-sm" value="5"></div>
                <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:700;">Comments / Remarks</label><textarea name="comments" rows="2" class="form-control form-control-sm" placeholder="Customer remarks..."></textarea></div>
              </div>
              <datalist id="isoCustList"><?php foreach ($customers as $c): ?><option value="<?php echo htmlspecialchars($c['name']); ?>"><?php endforeach; ?></datalist>
            </div>
            <div class="modal-footer" style="padding:8px 16px; border-top:1px solid var(--erp-border);">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">💾 Save Feedback</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($sec === 'both' || $sec === 'training'): ?>
    <!-- Employee Training Table (MC-QMS-F-16) -->
    <div id="ft_pane_training" class="ft-pane" style="<?php echo ($default_tab !== 'training') ? 'display:none;' : ''; ?> background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🎓 Employee Training &amp; Induction Record (<code>MC-QMS-F-16</code> • Clause 7.2)</h5>
            <div style="display:flex; gap:6px;">
                <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#isoTrForm')[0].reset(); $('#isoTrModal').modal('show');">+ Add Training</button>
                <a href="<?php echo base_url('index.php/Iso/print_report/training'); ?>" target="_blank" class="iso-btn iso-btn-sm iso-btn-print">🖨 Print</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Topic</th><th>Type</th><th>Trainer</th><th>Attendees</th><th>Count</th><th>Effect.</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($trainings)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-2">No training records added yet. Click "+ Add Training" to record one.</td></tr>
                <?php else: foreach ($trainings as $t): ?>
                    <tr>
                        <td><?php echo $t['training_date'] ? date('d-m-Y', strtotime($t['training_date'])) : '-'; ?></td>
                        <td style="font-weight:700;color:var(--erp-text-strong);"><?php echo htmlspecialchars($t['topic']); ?></td>
                        <td><?php echo htmlspecialchars($t['training_type']); ?></td>
                        <td><?php echo htmlspecialchars($t['trainer_name']); ?></td>
                        <td><?php echo htmlspecialchars($t['attendees']); ?></td>
                        <td class="text-center"><?php echo intval($t['attendee_count']); ?></td>
                        <td><span class="iso-pill iso-pill-ok"><?php echo htmlspecialchars($t['effectiveness']); ?></span></td>
                        <td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="isoDelTr(<?php echo intval($t['id']); ?>)">🗑</button></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Add Employee Training -->
    <div class="modal fade" id="isoTrModal" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px;">
          <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
            <h5 class="modal-title" style="margin:0; font-size:14.5px; font-weight:800;">+ Add Employee Training Record (MC-QMS-F-16)</h5>
            <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text);">&times;</button>
          </div>
          <form id="isoTrForm" onsubmit="return isoSaveTr(event);">
            <div class="modal-body" style="padding:14px 16px;">
              <div class="form-row">
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Training Date</label><input type="date" name="training_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Training Topic *</label><input name="topic" class="form-control form-control-sm" placeholder="e.g. Stranding Machine CLIT &amp; Safety" required></div>
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Training Type</label><select name="training_type" class="form-control form-control-sm"><option>Induction</option><option>On-the-Job</option><option selected>Quality / QC</option><option>Safety</option><option>ISO Awareness</option></select></div>
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Trainer Name</label><input name="trainer_name" class="form-control form-control-sm" placeholder="Trainer Name"></div>
                <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Attendees (comma separated)</label><input name="attendees" class="form-control form-control-sm" placeholder="Rajesh, Amit, Sunil"></div>
              </div>
            </div>
            <div class="modal-footer" style="padding:8px 16px; border-top:1px solid var(--erp-border);">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary">💾 Save Training</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <!-- Operator x Machine Skill Matrix (TPM Pillar 6) -->
    <div id="ft_pane_skill" class="ft-pane" style="display:none; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
            <div>
                <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🎯 Operator &times; Machine Skill Matrix (TPM Pillar 6)</h5>
                <div style="font-size:11px; color:var(--erp-text-muted);">Click any cell to cycle skill level (auto-saves): <b>—</b> None &bull; <span style="color:#d97706;"><b>L1</b> Learner</span> &bull; <span style="color:#0284c7;"><b>L2</b> Can Run</span> &bull; <span style="color:#16a34a;"><b>L3</b> Independent</span> &bull; <span style="color:#7c3aed;"><b>L4</b> Trainer</span></div>
            </div>
        </div>
        <?php if (empty($sm_emps) || empty($sm_mcs)): ?>
            <div class="text-muted" style="font-size:12px; padding:10px 0;">Add Active Employees and Machines to track operator skill coverage.</div>
        <?php else: ?>
        <div class="table-responsive" style="max-height:420px; overflow:auto;">
            <table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">
                <thead style="background:var(--erp-surface-2); position:sticky; top:0; z-index:2;">
                    <tr>
                        <th style="min-width:150px;">Operator / Staff</th>
                        <?php foreach ($sm_mcs as $mc): ?>
                            <th class="text-center" style="min-width:80px; font-size:10.5px;"><?php echo htmlspecialchars($mc['name']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $mc_cov = array();
                    foreach ($sm_mcs as $mc) $mc_cov[intval($mc['mc_id'])] = 0;
                    $lvl_style = array(
                        0 => array('—',  'background:transparent; color:var(--erp-text-muted);'),
                        1 => array('L1', 'background:rgba(245,158,11,0.18); color:#b45309; font-weight:800;'),
                        2 => array('L2', 'background:rgba(2,132,199,0.16); color:#0284c7; font-weight:800;'),
                        3 => array('L3', 'background:rgba(22,163,74,0.18); color:#15803d; font-weight:800;'),
                        4 => array('L4', 'background:rgba(124,58,237,0.18); color:#7c3aed; font-weight:800;'),
                    );
                    foreach ($sm_emps as $emp):
                        $eid = intval($emp['id']);
                    ?>
                    <tr>
                        <td style="font-weight:700; white-space:nowrap;">
                            <?php echo htmlspecialchars($emp['emp_name'] ?: ('Emp #' . $eid)); ?>
                            <?php if (!empty($emp['emp_code'])): ?><small style="color:var(--erp-text-muted);"> (<?php echo htmlspecialchars($emp['emp_code']); ?>)</small><?php endif; ?>
                        </td>
                        <?php foreach ($sm_mcs as $mc):
                            $mid = intval($mc['mc_id']);
                            $lv  = intval($sm_map[$eid . '|' . $mid] ?? 0);
                            if ($lv >= 2) $mc_cov[$mid]++;
                            $st  = $lvl_style[$lv] ?? $lvl_style[0];
                        ?>
                            <td class="text-center sm-cell" data-emp="<?php echo $eid; ?>" data-mc="<?php echo $mid; ?>" data-lvl="<?php echo $lv; ?>"
                                onclick="isoCycleSkill(this)" style="cursor:pointer; user-select:none; <?php echo $st[1]; ?>" title="Click to change skill level">
                                <?php echo $st[0]; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot style="background:var(--erp-surface-2);">
                    <tr>
                        <td style="font-weight:800; font-size:11px;">Backup Coverage (L2+)</td>
                        <?php foreach ($sm_mcs as $mc):
                            $mid = intval($mc['mc_id']);
                            $c   = intval($mc_cov[$mid] ?? 0);
                            $ccls = ($c >= 2) ? 'iso-pill-ok' : (($c === 1) ? 'iso-pill-warn' : 'iso-pill-danger');
                        ?>
                            <td class="text-center"><span class="iso-pill <?php echo $ccls; ?> sm-cov" data-mc="<?php echo $mid; ?>"><?php echo $c; ?></span></td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<script>
function ftSwitch(tab, btn){
    $('.ft-pane').hide();
    $('#ft_pane_' + tab).show();
    $('.iso-ft-tab').removeClass('iso-btn-primary').addClass('iso-btn-sec');
    $(btn).removeClass('iso-btn-sec').addClass('iso-btn-primary');
}
function isoSaveFb(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/feedback_save'); ?>', $('#isoFbForm').serialize(), function(){ $('#isoFbModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('<?php echo $sec==='feedback'?'Iso/customer_feedback':'Iso/feedback_training'; ?>'); }, 'json'); return false; }
function isoDelFb(id){ if(!confirm('Delete feedback?')) return; $.post('<?php echo base_url('index.php/Iso/feedback_delete'); ?>', {id:id}, function(){ loadPage('<?php echo $sec==='feedback'?'Iso/customer_feedback':'Iso/feedback_training'; ?>'); }, 'json'); }
function isoSaveTr(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/training_save'); ?>', $('#isoTrForm').serialize(), function(){ $('#isoTrModal').modal('hide'); $('.modal-backdrop').remove(); loadPage('<?php echo $sec==='training'?'Iso/employee_training':'Iso/feedback_training'; ?>'); }, 'json'); return false; }
function isoDelTr(id){ if(!confirm('Delete training?')) return; $.post('<?php echo base_url('index.php/Iso/training_delete'); ?>', {id:id}, function(){ loadPage('<?php echo $sec==='training'?'Iso/employee_training':'Iso/feedback_training'; ?>'); }, 'json'); }
function isoCycleSkill(td){
    var $td = $(td);
    var cur = parseInt($td.attr('data-lvl'), 10) || 0;
    var nxt = (cur + 1) % 5;
    var styles = [
        ['—',  {background:'transparent', color:'var(--erp-text-muted)', fontWeight:'400'}],
        ['L1', {background:'rgba(245,158,11,0.18)', color:'#b45309', fontWeight:'800'}],
        ['L2', {background:'rgba(2,132,199,0.16)',  color:'#0284c7', fontWeight:'800'}],
        ['L3', {background:'rgba(22,163,74,0.18)',  color:'#15803d', fontWeight:'800'}],
        ['L4', {background:'rgba(124,58,237,0.18)', color:'#7c3aed', fontWeight:'800'}]
    ];
    $td.attr('data-lvl', nxt).text(styles[nxt][0]).css(styles[nxt][1]);
    var mc = $td.attr('data-mc');
    $.post('<?php echo base_url('index.php/Iso/skill_matrix_save'); ?>', { emp_id: $td.attr('data-emp'), mc_id: mc, skill_level: nxt }, function(){
        var cnt = 0;
        $('.sm-cell[data-mc="'+mc+'"]').each(function(){ if((parseInt($(this).attr('data-lvl'),10)||0) >= 2) cnt++; });
        var $cov = $('.sm-cov[data-mc="'+mc+'"]');
        $cov.text(cnt).removeClass('iso-pill-ok iso-pill-warn iso-pill-danger').addClass(cnt>=2?'iso-pill-ok':(cnt===1?'iso-pill-warn':'iso-pill-danger'));
    }, 'json');
}
</script>
