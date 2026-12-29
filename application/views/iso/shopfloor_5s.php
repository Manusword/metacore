<div class="main-content" style="color:var(--erp-text);">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:8px;">
        <h2 style="margin:0; font-size:1.35rem; font-weight:800; color:var(--erp-text-strong);">🧹 5S Audit, 🦺 Safety / Near-Miss &amp; 💡 Kaizen Hub</h2>
        <span class="iso-pill iso-pill-ok" style="font-size:12px; padding:5px 12px;">🦺 Accident-Free Days: <strong><?php echo intval($safe_days ?? 0); ?></strong></span>
    </div>
    <?php $this->load->view('iso/doc_bar', array('doc' => $doc, 'print_type' => 'documents')); ?>

    <!-- 1. 5S WEEKLY AUDIT CHECKLIST -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <h5 style="margin:0 0 8px; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🧹 5S Weekly Audit Checklist (Score 1–5 each • Total / 25)</h5>
        <form id="f5sForm" onsubmit="return sfSave('save_5s','#f5sForm',event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Date</label><input type="date" name="audit_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Area</label><input name="area_name" class="form-control form-control-sm" value="Stranding Floor"></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">S1 Sort</label><input type="number" min="1" max="5" name="s1_sort" class="form-control form-control-sm" value="4"></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">S2 Set</label><input type="number" min="1" max="5" name="s2_set" class="form-control form-control-sm" value="4"></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">S3 Shine</label><input type="number" min="1" max="5" name="s3_shine" class="form-control form-control-sm" value="4"></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">S4 Std</label><input type="number" min="1" max="5" name="s4_standardize" class="form-control form-control-sm" value="4"></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">S5 Sust.</label><input type="number" min="1" max="5" name="s5_sustain" class="form-control form-control-sm" value="4"></div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Remarks</label><input name="remarks" class="form-control form-control-sm" placeholder="Notes"></div>
                <div class="col-md-1 mb-1 d-flex align-items-end"><button type="submit" class="iso-btn iso-btn-primary w-100">Save</button></div>
            </div>
        </form>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Area</th><th>Auditor</th><th class="text-center">S1</th><th class="text-center">S2</th><th class="text-center">S3</th><th class="text-center">S4</th><th class="text-center">S5</th><th class="text-center">Score %</th><th>Remarks</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($audits_5s)): ?><tr><td colspan="11" class="text-center text-muted py-2">No 5S audits logged yet.</td></tr>
            <?php else: foreach ($audits_5s as $a): $cls = $a['score_pct']>=80?'iso-pill-ok':($a['score_pct']>=60?'iso-pill-warn':'iso-pill-danger'); ?>
                <tr><td><?php echo date('d-m-Y', strtotime($a['audit_date'])); ?></td><td style="font-weight:700;"><?php echo htmlspecialchars($a['area_name']); ?></td><td><?php echo htmlspecialchars($a['auditor_name']); ?></td><td class="text-center"><?php echo $a['s1_sort']; ?></td><td class="text-center"><?php echo $a['s2_set']; ?></td><td class="text-center"><?php echo $a['s3_shine']; ?></td><td class="text-center"><?php echo $a['s4_standardize']; ?></td><td class="text-center"><?php echo $a['s5_sustain']; ?></td><td class="text-center"><span class="iso-pill <?php echo $cls; ?>"><?php echo $a['total_score']; ?>/25 (<?php echo $a['score_pct']; ?>%)</span></td><td><?php echo htmlspecialchars($a['remarks']); ?></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_5s',<?php echo intval($a['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- 2. SAFETY / NEAR-MISS LOG -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <h5 style="margin:0 0 8px; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🦺 Safety, PPE &amp; Near-Miss Log</h5>
        <form id="fSafForm" onsubmit="return sfSave('save_safety','#fSafForm',event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><input type="date" name="event_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-2 mb-1"><select name="event_type" class="form-control form-control-sm"><option>Near Miss</option><option>PPE Issue</option><option>First Aid</option><option>Unsafe Condition</option><option>Injury</option></select></div>
                <div class="col-md-2 mb-1"><input name="area_name" class="form-control form-control-sm" placeholder="Area" value="Production"></div>
                <div class="col-md-3 mb-1"><input name="description" class="form-control form-control-sm" placeholder="What happened? *" required></div>
                <div class="col-md-2 mb-1"><input name="action_taken" class="form-control form-control-sm" placeholder="Action taken"></div>
                <div class="col-md-1 mb-1"><button type="submit" class="iso-btn iso-btn-primary w-100">Save</button></div>
            </div>
        </form>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Type</th><th>Area</th><th>Description</th><th>Action Taken</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($safety)): ?><tr><td colspan="6" class="text-center text-muted py-2">Zero safety events logged — keep it safe!</td></tr>
            <?php else: foreach ($safety as $s): ?>
                <tr><td><?php echo date('d-m-Y', strtotime($s['event_date'])); ?></td><td><span class="iso-pill <?php echo $s['event_type']==='Injury'?'iso-pill-danger':'iso-pill-warn'; ?>"><?php echo htmlspecialchars($s['event_type']); ?></span></td><td><?php echo htmlspecialchars($s['area_name']); ?></td><td style="font-weight:600;"><?php echo htmlspecialchars($s['description']); ?></td><td><?php echo htmlspecialchars($s['action_taken']); ?></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_safety',<?php echo intval($s['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>

    <!-- 2B. FIRE EXTINGUISHER & SAFETY EQUIPMENT TRACKER (TPM PILLAR 7 — SHE) -->
    <?php $today_fs = date('Y-m-d'); $soon_fs = date('Y-m-d', strtotime('+30 days')); ?>
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px; margin-bottom:14px;">
        <h5 style="margin:0 0 8px; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">🧯 Fire Extinguisher &amp; Safety Equipment Refill Tracker (Auto-Reminder)</h5>
        <form id="fFireForm" onsubmit="return sfSave('save_fire_safety','#fFireForm',event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Code *</label><input name="equip_code" class="form-control form-control-sm" placeholder="FE-01" required></div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Equipment Type</label>
                    <select name="equip_type" class="form-control form-control-sm">
                        <option>Fire Extinguisher (ABC)</option><option>Fire Extinguisher (CO2)</option>
                        <option>First Aid Box</option><option>Fire Sand Bucket</option><option>Emergency Light / Guard</option>
                    </select>
                </div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Location</label><input name="location" class="form-control form-control-sm" value="Stranding Floor"></div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Last Check</label><input type="date" name="last_check_date" class="form-control form-control-sm" value="<?php echo $today_fs; ?>"></div>
                <div class="col-md-2 mb-1"><label style="font-size:10px;font-weight:700;">Next Refill Due *</label><input type="date" name="next_refill_due" class="form-control form-control-sm" value="<?php echo date('Y-m-d', strtotime('+12 months')); ?>" required></div>
                <div class="col-md-1 mb-1"><label style="font-size:10px;font-weight:700;">Remarks</label><input name="remarks" class="form-control form-control-sm" placeholder="OK"></div>
                <div class="col-md-1 mb-1 d-flex align-items-end"><button type="submit" class="iso-btn iso-btn-primary w-100">+ Add</button></div>
            </div>
        </form>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Code</th><th>Equipment</th><th>Location</th><th>Last Check</th><th>Next Refill Due</th><th>Status</th><th>Remarks</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($fire_items)): ?><tr><td colspan="8" class="text-center text-muted py-2">No fire extinguishers or safety kits added yet — add them to get auto refill reminders.</td></tr>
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

    <!-- 3. KAIZEN SUGGESTION BOX -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:12px 14px;">
        <h5 style="margin:0 0 8px; font-size:13.5px; font-weight:800; color:var(--erp-text-strong);">💡 Kaizen Suggestion Box (Small Continuous Improvements)</h5>
        <form id="fKzForm" onsubmit="return sfSave('save_kaizen','#fKzForm',event);" class="mb-2">
            <div class="form-row">
                <div class="col-md-2 mb-1"><input type="date" name="kaizen_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>"></div>
                <div class="col-md-3 mb-1"><input name="idea_title" class="form-control form-control-sm" placeholder="Improvement idea *" required></div>
                <div class="col-md-2 mb-1"><input name="submitted_by" class="form-control form-control-sm" placeholder="Operator / Staff"></div>
                <div class="col-md-2 mb-1"><select name="benefit_type" class="form-control form-control-sm"><option>Scrap Reduction</option><option>Time Saving</option><option>Safety</option><option>Quality</option><option>Power Saving</option></select></div>
                <div class="col-md-2 mb-1"><input type="number" step="0.01" name="est_saving_rs" class="form-control form-control-sm" placeholder="Est. Saving ₹"></div>
                <div class="col-md-1 mb-1"><button type="submit" class="iso-btn iso-btn-primary w-100">+ Add</button></div>
            </div>
        </form>
        <div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:12px;">
            <thead style="background:var(--erp-surface-2);"><tr><th>Date</th><th>Idea</th><th>By</th><th>Benefit</th><th class="text-right">Est. Saving</th><th>Status</th><th>Del</th></tr></thead>
            <tbody><?php if (empty($kaizens)): ?><tr><td colspan="7" class="text-center text-muted py-2">No Kaizen suggestions yet.</td></tr>
            <?php else: foreach ($kaizens as $k): ?>
                <tr><td><?php echo date('d-m-Y', strtotime($k['kaizen_date'])); ?></td><td style="font-weight:700;"><?php echo htmlspecialchars($k['idea_title']); ?></td><td><?php echo htmlspecialchars($k['submitted_by']); ?></td><td><?php echo htmlspecialchars($k['benefit_type']); ?></td><td class="text-right">₹<?php echo number_format(floatval($k['est_saving_rs']), 0); ?></td><td><span class="iso-pill iso-pill-info"><?php echo htmlspecialchars($k['status']); ?></span></td><td><button type="button" class="iso-btn iso-btn-sm iso-btn-del" onclick="sfDel('delete_kaizen',<?php echo intval($k['id']); ?>)">🗑</button></td></tr>
            <?php endforeach; endif; ?></tbody>
        </table></div>
    </div>
</div>
<script>
function sfSave(ep, formId, e){ e.preventDefault(); $.post('<?php echo base_url('index.php/Iso/'); ?>'+ep, $(formId).serialize(), function(){ loadPage('Iso/shopfloor_5s'); }, 'json'); return false; }
function sfDel(ep, id){ if(!confirm('Delete record?')) return; $.post('<?php echo base_url('index.php/Iso/'); ?>'+ep, {id:id}, function(){ loadPage('Iso/shopfloor_5s'); }, 'json'); }
</script>
