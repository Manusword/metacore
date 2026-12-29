<?php $sec = isset($only_section) ? $only_section : 'both'; ?>
<div class="main-content" style="color:var(--erp-text);">
    <h2 style="margin:0 0 8px; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">
        <?php echo ($sec === 'feedback') ? '😊 Customer Satisfaction & Feedback Register' : (($sec === 'training') ? '🎓 Employee Training & Induction Register' : '😊 Customer Feedback & 🎓 Employee Training'); ?>
    </h2>
    <?php $this->load->view('iso/doc_bar', array('doc' => ($sec === 'training' ? $doc_tr : $doc_fb), 'print_type' => ($sec === 'training' ? 'training' : 'feedback'))); ?>

    <?php if ($sec === 'both' || $sec === 'feedback'): ?>
    <!-- Customer Feedback (MC-QMS-F-15) -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">😊 Customer Satisfaction &amp; Feedback (<code>MC-QMS-F-15</code> • Clause 9.1.2)</h5>
            <a href="<?php echo base_url('index.php/Iso/print_report/feedback'); ?>" target="_blank" class="iso-btn iso-btn-print">🖨 Print</a>
        </div>
        <form id="isoFbForm" onsubmit="return isoSaveFb(event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><input type="date" name="feedback_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-3 mb-1"><input name="customer_name" list="isoCustList" class="form-control form-control-sm" placeholder="Customer Name *" required></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="quality_score" class="form-control form-control-sm" value="5" title="Quality 1-5"></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="delivery_score" class="form-control form-control-sm" value="5" title="Delivery 1-5"></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="packing_score" class="form-control form-control-sm" value="5" title="Packing 1-5"></div>
                <div class="col-md-1 mb-1"><input type="number" min="1" max="5" name="service_score" class="form-control form-control-sm" value="5" title="Service 1-5"></div>
                <div class="col-md-2 mb-1"><input name="comments" class="form-control form-control-sm" placeholder="Comments / Remarks"></div>
                <div class="col-md-1 mb-1"><button type="submit" class="iso-btn iso-btn-primary w-100">+ Add</button></div>
            </div>
        </form>
        <datalist id="isoCustList"><?php foreach ($customers as $c): ?><option value="<?php echo htmlspecialchars($c['name']); ?>"><?php endforeach; ?></datalist>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Customer</th><th class="text-center">Q</th><th class="text-center">D</th><th class="text-center">P</th><th class="text-center">S</th><th class="text-center">Overall %</th><th>Comments</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($feedbacks)): ?>
                    <tr><td colspan="9" class="text-center text-muted py-2">No customer feedback logged yet.</td></tr>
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

    <?php endif; ?>

    <?php if ($sec === 'both' || $sec === 'training'): ?>
    <!-- Employee Training (MC-QMS-F-16) -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🎓 Employee Training &amp; Induction Record (<code>MC-QMS-F-16</code> • Clause 7.2)</h5>
            <a href="<?php echo base_url('index.php/Iso/print_report/training'); ?>" target="_blank" class="iso-btn iso-btn-print">🖨 Print</a>
        </div>
        <form id="isoTrForm" onsubmit="return isoSaveTr(event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><input type="date" name="training_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-3 mb-1"><input name="topic" class="form-control form-control-sm" placeholder="Training Topic *" required></div>
                <div class="col-md-2 mb-1"><select name="training_type" class="form-control form-control-sm"><option>Induction</option><option>On-the-Job</option><option selected>Quality / QC</option><option>Safety</option><option>ISO Awareness</option></select></div>
                <div class="col-md-2 mb-1"><input name="trainer_name" class="form-control form-control-sm" placeholder="Trainer Name"></div>
                <div class="col-md-2 mb-1"><input name="attendees" class="form-control form-control-sm" placeholder="Names (comma sep)"></div>
                <div class="col-md-1 mb-1"><button type="submit" class="iso-btn iso-btn-primary w-100">+ Add</button></div>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Topic</th><th>Type</th><th>Trainer</th><th>Attendees</th><th>Count</th><th>Effect.</th><th>Del</th></tr></thead>
                <tbody>
                <?php if (empty($trainings)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-2">No training records added yet.</td></tr>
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

    <!-- Operator x Machine Skill Matrix (TPM Pillar 6 — Education & Training) -->
    <?php
    $sm_emps = $skill_matrix['emps'] ?? array();
    $sm_mcs  = $skill_matrix['mcs'] ?? array();
    $sm_map  = $skill_matrix['map'] ?? array();
    ?>
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-top:14px;">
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
function isoSaveFb(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/feedback_save'); ?>', $('#isoFbForm').serialize(), function(){ loadPage('<?php echo $sec==='feedback'?'Iso/customer_feedback':'Iso/feedback_training'; ?>'); }, 'json'); return false; }
function isoDelFb(id){ if(!confirm('Delete feedback?')) return; $.post('<?php echo base_url('index.php/Iso/feedback_delete'); ?>', {id:id}, function(){ loadPage('<?php echo $sec==='feedback'?'Iso/customer_feedback':'Iso/feedback_training'; ?>'); }, 'json'); }
function isoSaveTr(e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/training_save'); ?>', $('#isoTrForm').serialize(), function(){ loadPage('<?php echo $sec==='training'?'Iso/employee_training':'Iso/feedback_training'; ?>'); }, 'json'); return false; }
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
