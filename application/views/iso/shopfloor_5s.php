<?php $today_fs = date('Y-m-d'); $soon_fs = date('Y-m-d', strtotime('+30 days')); ?>
<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">🧹 5S Audit, 🦺 Safety / Fire &amp; 💡 Kaizen Hub</h2>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:6px;">
            <a href="<?php echo site_url('Iso/daily_shopfloor_entry'); ?>" target="_blank" rel="noopener" class="iso-btn" style="background:#16a34a;color:#fff;font-weight:800;">&#9889; Date-Wise All-Machine Check &#8599;</a>
            <span class="iso-pill iso-pill-ok" style="font-size:11.5px; padding:4px 10px;">🦺 Accident-Free Days: <strong><?php echo intval($safe_days ?? 0); ?></strong></span>
            <button type="button" class="iso-btn iso-btn-primary" onclick="$('#f5sForm')[0].reset(); $('#m5sModal').modal('show');">+ 5S Audit</button>
            <button type="button" class="iso-btn iso-btn-sec" onclick="$('#fSafForm')[0].reset(); $('#mSafModal').modal('show');">+ Safety Event</button>
            <button type="button" class="iso-btn iso-btn-sec" onclick="$('#fFireForm')[0].reset(); $('#mFireModal').modal('show');">+ Fire Equip.</button>
            <button type="button" class="iso-btn iso-btn-sec" onclick="$('#fKzForm')[0].reset(); $('#mKzModal').modal('show');">+ Kaizen</button>
        </div>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>

    <!-- Clean 4-Report Switcher Buttons -->
    <div class="d-flex flex-wrap align-items-center mb-3" style="gap:7px;">
        <button type="button" class="iso-btn sf-tab iso-btn-primary" onclick="sfSwitch('5s', this)">🧹 5S Audits (<?php echo count($audits_5s); ?>)</button>
        <button type="button" class="iso-btn sf-tab iso-btn-sec" onclick="sfSwitch('safety', this)">🦺 Safety &amp; Near-Miss (<?php echo count($safety); ?>)</button>
        <button type="button" class="iso-btn sf-tab iso-btn-sec" onclick="sfSwitch('fire', this)">🧯 Fire &amp; Safety Refill (<?php echo count($fire_items); ?>)</button>
        <button type="button" class="iso-btn sf-tab iso-btn-sec" onclick="sfSwitch('kaizen', this)">💡 Kaizen Box (<?php echo count($kaizens); ?>)</button>
    </div>

    <!-- 1. 5S WEEKLY AUDIT TABLE -->
    <div id="sf_pane_5s" class="sf-pane" style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🧹 5S Weekly Audit Register (Score 1–5 each • Total / 25)</h5>
            <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#f5sForm')[0].reset(); $('#m5sModal').modal('show');">+ Add 5S Audit</button>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Area</th><th>Auditor</th><th class="text-center">S1</th><th class="text-center">S2</th><th class="text-center">S3</th><th class="text-center">S4</th><th class="text-center">S5</th><th class="text-center">Score %</th><th>Remarks</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($audits_5s)): ?><tr><td colspan="11" class="text-center text-muted py-2">No 5S audits logged yet.</td></tr>
            <?php else: foreach ($audits_5s as $a): $cls = $a['score_pct']>=80?'iso-pill-ok':($a['score_pct']>=60?'iso-pill-warn':'iso-pill-danger'); ?>
                <tr><td><?php echo date('d-m-Y', strtotime($a['audit_date'])); ?></td><td style="font-weight:700;"><?php echo htmlspecialchars($a['area_name']); ?></td><td><?php echo htmlspecialchars($a['auditor_name']); ?></td><td class="text-center"><?php echo $a['s1_sort']; ?></td><td class="text-center"><?php echo $a['s2_set']; ?></td><td class="text-center"><?php echo $a['s3_shine']; ?></td><td class="text-center"><?php echo $a['s4_standardize']; ?></td><td class="text-center"><?php echo $a['s5_sustain']; ?></td><td class="text-center"><span class="iso-pill <?php echo $cls; ?>"><?php echo $a['total_score']; ?>/25 (<?php echo $a['score_pct']; ?>%)</span></td><td><?php echo htmlspecialchars($a['remarks']); ?></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_5s',<?php echo intval($a['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- 2. SAFETY / NEAR-MISS TABLE -->
    <div id="sf_pane_safety" class="sf-pane" style="display:none; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🦺 Safety, PPE &amp; Near-Miss Log</h5>
            <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#fSafForm')[0].reset(); $('#mSafModal').modal('show');">+ Log Safety Event</button>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Type</th><th>Area</th><th>Description</th><th>Action Taken</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($safety)): ?><tr><td colspan="6" class="text-center text-muted py-2">Zero safety events logged — keep it safe!</td></tr>
            <?php else: foreach ($safety as $s): ?>
                <tr><td><?php echo date('d-m-Y', strtotime($s['event_date'])); ?></td><td><span class="iso-pill <?php echo $s['event_type']==='Injury'?'iso-pill-danger':'iso-pill-warn'; ?>"><?php echo htmlspecialchars($s['event_type']); ?></span></td><td><?php echo htmlspecialchars($s['area_name']); ?></td><td style="font-weight:600;"><?php echo htmlspecialchars($s['description']); ?></td><td><?php echo htmlspecialchars($s['action_taken']); ?></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_safety',<?php echo intval($s['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- 3. FIRE EXTINGUISHER & SAFETY EQUIPMENT TABLE -->
    <div id="sf_pane_fire" class="sf-pane" style="display:none; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🧯 Fire Extinguisher &amp; Safety Equipment Refill Tracker (Auto-Reminder)</h5>
            <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#fFireForm')[0].reset(); $('#mFireModal').modal('show');">+ Add Fire Equipment</button>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Code</th><th>Equipment</th><th>Location</th><th>Last Check</th><th>Next Refill Due</th><th>Status</th><th>Remarks</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($fire_items)): ?><tr><td colspan="8" class="text-center text-muted py-2">No fire extinguishers or safety kits added yet.</td></tr>
            <?php else: foreach ($fire_items as $fi):
                $nd = $fi['next_refill_due'] ?? '';
                $bcls = 'iso-pill-ok'; $blbl = 'VALID';
                if ($nd && $nd < $today_fs) { $bcls = 'iso-pill-danger'; $blbl = 'OVERDUE'; }
                elseif ($nd && $nd <= $soon_fs) { $bcls = 'iso-pill-warn'; $blbl = 'DUE SOON'; }
            ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($fi['equip_code']); ?></strong></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($fi['equip_type']); ?></td>
                    <td><?php echo htmlspecialchars($fi['location']); ?></td>
                    <td><?php echo $fi['last_check_date'] ? date('d-m-Y', strtotime($fi['last_check_date'])) : '-'; ?></td>
                    <td style="font-weight:700;"><?php echo $nd ? date('d-m-Y', strtotime($nd)) : '-'; ?></td>
                    <td><span class="iso-pill <?php echo $bcls; ?>"><?php echo $blbl; ?></span></td>
                    <td><?php echo htmlspecialchars($fi['remarks']); ?></td>
                    <td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_fire_safety',<?php echo intval($fi['id']); ?>)">🗑</button></td>
                </tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- 4. KAIZEN SUGGESTION TABLE -->
    <div id="sf_pane_kaizen" class="sf-pane" style="display:none; background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 style="margin:0; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">💡 Kaizen Suggestion Box (Continuous Improvements)</h5>
            <button type="button" class="iso-btn iso-btn-sm iso-btn-primary" onclick="$('#fKzForm')[0].reset(); $('#mKzModal').modal('show');">+ Add Kaizen Idea</button>
        </div>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Idea</th><th>By</th><th>Benefit</th><th class="text-right">Est. Saving</th><th>Status</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($kaizens)): ?><tr><td colspan="7" class="text-center text-muted py-2">No Kaizen suggestions yet.</td></tr>
            <?php else: foreach ($kaizens as $k): ?>
                <tr><td><?php echo date('d-m-Y', strtotime($k['kaizen_date'])); ?></td><td style="font-weight:700;"><?php echo htmlspecialchars($k['idea_title']); ?></td><td><?php echo htmlspecialchars($k['submitted_by']); ?></td><td><?php echo htmlspecialchars($k['benefit_type']); ?></td><td class="text-right">₹<?php echo number_format(floatval($k['est_saving_rs']), 0); ?></td><td><span class="iso-pill iso-pill-info"><?php echo htmlspecialchars($k['status']); ?></span></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_kaizen',<?php echo intval($k['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- MODAL 1: 5S Audit -->
    <div class="modal fade" id="m5sModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">🧹 Log 5S Weekly Audit</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="f5sForm" onsubmit="return sfSave('save_5s','#f5sForm','#m5sModal',event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="audit_date" class="form-control form-control-sm" value="<?php echo $today_fs; ?>"></div>
        <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Shop-Floor Area</label><input name="area_name" class="form-control form-control-sm" value="Stranding Floor"></div>
        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">S1 Sort</label><input type="number" min="1" max="5" name="s1_sort" class="form-control form-control-sm" value="4"></div>
        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">S2 Set</label><input type="number" min="1" max="5" name="s2_set" class="form-control form-control-sm" value="4"></div>
        <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">S3 Shine</label><input type="number" min="1" max="5" name="s3_shine" class="form-control form-control-sm" value="4"></div>
        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">S4 Standardize</label><input type="number" min="1" max="5" name="s4_standardize" class="form-control form-control-sm" value="4"></div>
        <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">S5 Sustain</label><input type="number" min="1" max="5" name="s5_sustain" class="form-control form-control-sm" value="4"></div>
        <div class="col-md-12 mb-1"><label style="font-size:11px;font-weight:700;">Remarks</label><input name="remarks" class="form-control form-control-sm" placeholder="Audit observations..."></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save 5S Audit</button></div></form>
    </div></div></div>

    <!-- MODAL 2: Safety Event -->
    <div class="modal fade" id="mSafModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">🦺 Log Safety / Near-Miss Event</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="fSafForm" onsubmit="return sfSave('save_safety','#fSafForm','#mSafModal',event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="event_date" class="form-control form-control-sm" value="<?php echo $today_fs; ?>"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Event Type</label><select name="event_type" class="form-control form-control-sm"><option>Near Miss</option><option>PPE Issue</option><option>First Aid</option><option>Unsafe Condition</option><option>Injury</option></select></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Area</label><input name="area_name" class="form-control form-control-sm" value="Production"></div>
        <div class="col-md-12 mb-2"><label style="font-size:11px;font-weight:700;">What Happened? *</label><textarea name="description" rows="2" class="form-control form-control-sm" required></textarea></div>
        <div class="col-md-12 mb-1"><label style="font-size:11px;font-weight:700;">Action Taken</label><input name="action_taken" class="form-control form-control-sm" placeholder="Immediate corrective action"></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Event</button></div></form>
    </div></div></div>

    <!-- MODAL 3: Fire Extinguisher / Safety Equipment -->
    <div class="modal fade" id="mFireModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">🧯 Add Fire Extinguisher / Safety Equipment</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="fFireForm" onsubmit="return sfSave('save_fire_safety','#fFireForm','#mFireModal',event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Equipment Code *</label><input name="equip_code" class="form-control form-control-sm" placeholder="FE-01" required></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Equipment Type</label><select name="equip_type" class="form-control form-control-sm"><option>Fire Extinguisher (ABC)</option><option>Fire Extinguisher (CO2)</option><option>First Aid Box</option><option>Fire Sand Bucket</option><option>Emergency Light / Guard</option></select></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Location</label><input name="location" class="form-control form-control-sm" value="Stranding Floor"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Last Check Date</label><input type="date" name="last_check_date" class="form-control form-control-sm" value="<?php echo $today_fs; ?>"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Next Refill Due *</label><input type="date" name="next_refill_due" class="form-control form-control-sm" value="<?php echo date('Y-m-d', strtotime('+12 months')); ?>" required></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Remarks</label><input name="remarks" class="form-control form-control-sm" placeholder="Pressure gauge green / OK"></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save &amp; Set Reminder</button></div></form>
    </div></div></div>

    <!-- MODAL 4: Kaizen Idea -->
    <div class="modal fade" id="mKzModal" tabindex="-1" role="dialog" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content" style="background:var(--erp-surface);color:var(--erp-text);border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2);padding:10px 16px;"><h5 class="modal-title" style="margin:0;font-size:14.5px;font-weight:800;">💡 Add Kaizen Suggestion</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
      <form id="fKzForm" onsubmit="return sfSave('save_kaizen','#fKzForm','#mKzModal',event);"><div class="modal-body" style="padding:14px 16px;"><div class="form-row">
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Date</label><input type="date" name="kaizen_date" class="form-control form-control-sm" value="<?php echo $today_fs; ?>"></div>
        <div class="col-md-8 mb-2"><label style="font-size:11px;font-weight:700;">Improvement Idea *</label><input name="idea_title" class="form-control form-control-sm" placeholder="Describe improvement idea..." required></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Submitted By</label><input name="submitted_by" class="form-control form-control-sm" placeholder="Operator / Staff"></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Benefit Type</label><select name="benefit_type" class="form-control form-control-sm"><option>Scrap Reduction</option><option>Time Saving</option><option>Safety</option><option>Quality</option><option>Power Saving</option></select></div>
        <div class="col-md-4 mb-2"><label style="font-size:11px;font-weight:700;">Est. Saving (₹)</label><input type="number" step="0.01" name="est_saving_rs" class="form-control form-control-sm" placeholder="0"></div>
      </div></div><div class="modal-footer" style="padding:8px 16px;"><button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-primary">💾 Save Kaizen</button></div></form>
    </div></div></div>
</div>
<script>
function sfSwitch(tab, btn){
    $('.sf-pane').hide();
    $('#sf_pane_' + tab).show();
    $('.sf-tab').removeClass('iso-btn-primary').addClass('iso-btn-sec');
    $(btn).removeClass('iso-btn-sec').addClass('iso-btn-primary');
}
function sfSave(ep, formId, modalId, e){
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Iso/'); ?>'+ep, $(formId).serialize(), function(){
        $(modalId).modal('hide'); $('.modal-backdrop').remove();
        loadPage('Iso/shopfloor_5s');
    }, 'json');
    return false;
}
function sfDel(ep, id){ if(!confirm('Delete record?')) return; $.post('<?php echo base_url('index.php/Iso/'); ?>'+ep, {id:id}, function(){ loadPage('Iso/shopfloor_5s'); }, 'json'); }
</script>
