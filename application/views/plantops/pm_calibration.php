<?php defined('BASEPATH') OR exit('No direct script access allowed');
$pm_overdue = 0; $pm_soon = 0; $cal_overdue = 0; $cal_soon = 0;
foreach ($pm_schedules as $p) { if ($p['due_state'] === 'Overdue') $pm_overdue++; elseif ($p['due_state'] === 'Due Soon') $pm_soon++; }
foreach ($calibrations as $c) { if ($c['cal_state'] === 'Overdue') $cal_overdue++; elseif ($c['cal_state'] === 'Expiring Soon') $cal_soon++; }
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🛠️ Preventive Maintenance (PM) & QC Instrument Calibration</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Scheduled machine checklists to prevent breakdowns + ISO 9001 lab calibration tracking</div>
        </div>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="showPage('Maintenance/list_breakdown')">🔧 Breakdown History</button>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">PM Tasks Overdue</div><div class="k-val" style="color:var(--erp-red);"><?php echo $pm_overdue; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">PM Due in 7 Days</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $pm_soon; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Calibration Overdue</div><div class="k-val" style="color:var(--erp-red);"><?php echo $cal_overdue; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Calibration Expiring (30d)</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $cal_soon; ?></div></div></div>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="pmTab('pm', this)">🗓️ Preventive Maintenance (<?php echo count($pm_schedules); ?>)</button>
        <button type="button" class="mc-tab" onclick="pmTab('cal', this)">🎯 QC Instrument Calibration (<?php echo count($calibrations); ?>)</button>
        <button type="button" class="mc-tab" onclick="pmTab('logs', this)">📜 PM Execution Logs (<?php echo count($pm_logs); ?>)</button>
    </div>

    <!-- TAB 1: PM SCHEDULES -->
    <div id="pm_tab_pm">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Add Preventive Maintenance Schedule</h5>
            <form id="pm_form" onsubmit="return savePm(event)">
                <div class="row">
                    <div class="col-md-3 mb-2">
                        <label class="mc-lbl">Machine *</label>
                        <select name="machine_id" class="mc-inp" required>
                            <option value="0">-- Select Machine --</option>
                            <?php foreach ($machines as $m): ?>
                                <option value="<?php echo $m['mc_id']; ?>"><?php echo htmlspecialchars(($m['machine_code'] ? $m['machine_code'] . ' - ' : '') . $m['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">PM Task Title *</label><input type="text" name="task_title" class="mc-inp" placeholder="e.g. Gearbox Oil & Bearing Grease" required></div>
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Frequency</label>
                        <select name="frequency_days" class="mc-inp" onchange="$(this).next().val($(this).find('option:selected').text())">
                            <option value="7">Weekly (7d)</option>
                            <option value="15">Fortnightly (15d)</option>
                            <option value="30" selected>Monthly (30d)</option>
                            <option value="90">Quarterly (90d)</option>
                            <option value="180">Half-Yearly (180d)</option>
                        </select>
                        <input type="hidden" name="frequency_label" value="Monthly (30d)">
                    </div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Next Due Date *</label><input type="date" name="next_due_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Assigned Technician</label><input type="text" name="assigned_to" class="mc-inp" placeholder="Name"></div>
                    <div class="col-md-10 mb-2"><label class="mc-lbl">Checklist Items (Greasing, Belt Tension, Die/Guide Alignment, Motor Amps, etc.)</label><input type="text" name="checklist_items" class="mc-inp" placeholder="Check carrier bearings, lubricate main shaft, inspect haul-off capstan, verify emergency stop"></div>
                    <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">+ Add PM</button></div>
                </div>
            </form>
        </div>

        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Machine</th><th>PM Task & Checklist</th><th>Frequency</th><th>Last Done</th><th>Next Due</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($pm_schedules)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:20px; color:var(--erp-text-muted);">No PM schedules added yet. Add weekly/monthly checklists for your Tubular Stranders & Rope Closers above!</td></tr>
                        <?php else: foreach ($pm_schedules as $p):
                            $cls = ($p['due_state'] === 'Overdue') ? 'red' : (($p['due_state'] === 'Due Soon') ? 'amber' : 'green');
                        ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($p['machine_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($p['assigned_to']); ?></small></td>
                                <td><b><?php echo htmlspecialchars($p['task_title']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($p['checklist_items']); ?></small></td>
                                <td><?php echo htmlspecialchars($p['frequency_label']); ?></td>
                                <td><?php echo htmlspecialchars($p['last_done_date'] ?: 'Never'); ?></td>
                                <td><b><?php echo htmlspecialchars($p['next_due_date']); ?></b><br><small>(<?php echo $p['days_left']; ?>d)</small></td>
                                <td><span class="mc-badge <?php echo $cls; ?>"><?php echo $p['due_state']; ?></span></td>
                                <td><button type="button" class="btn btn-xs btn-success" onclick="completePm(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['task_title']); ?>')">✓ Mark Done</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: CALIBRATIONS -->
    <div id="pm_tab_cal" style="display:none;">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Register / Renew QC Instrument Calibration (ISO 9001)</h5>
            <form id="cal_form" onsubmit="return saveCal(event)">
                <div class="row">
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Instrument Code</label><input type="text" name="instrument_code" class="mc-inp" placeholder="e.g. QC-UTM-01"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Instrument Name *</label><input type="text" name="instrument_name" class="mc-inp" placeholder="e.g. Universal Tensile Machine 10T" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Department</label><input type="text" name="department" class="mc-inp" value="QC Lab"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Serial No</label><input type="text" name="serial_no" class="mc-inp" placeholder="S/N"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Range / Least Count</label><input type="text" name="range_accuracy" class="mc-inp" placeholder="0-25 mm / 0.001 mm"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">NABL Calibration Agency</label><input type="text" name="cal_agency" class="mc-inp" placeholder="Lab Name"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Certificate No</label><input type="text" name="cert_no" class="mc-inp" placeholder="Cert #"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Last Cal Date *</label><input type="date" name="last_cal_date" class="mc-inp" value="<?php echo date('Y-m-d'); ?>" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Valid Till (Due) *</label><input type="date" name="due_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required></div>
                    <div class="col-md-3 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">💾 Save Instrument</button></div>
                </div>
            </form>
        </div>

        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Code</th><th>Instrument & Serial</th><th>Range / Accuracy</th><th>NABL Agency & Cert</th><th>Last Cal</th><th>Valid Till</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if (empty($calibrations)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:20px; color:var(--erp-text-muted);">No instruments registered yet. Add your UTM Tensile Tester, Micrometers, Torsion Tester & Weighing Scales above!</td></tr>
                        <?php else: foreach ($calibrations as $c):
                            $cls = ($c['cal_state'] === 'Overdue') ? 'red' : (($c['cal_state'] === 'Expiring Soon') ? 'amber' : 'green');
                        ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($c['instrument_code']); ?></b></td>
                                <td><b><?php echo htmlspecialchars($c['instrument_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($c['department'] . ' • SN: ' . $c['serial_no']); ?></small></td>
                                <td><?php echo htmlspecialchars($c['range_accuracy']); ?></td>
                                <td><?php echo htmlspecialchars($c['cal_agency']); ?><br><small style="color:var(--erp-text-muted);">Cert: <?php echo htmlspecialchars($c['cert_no']); ?></small></td>
                                <td><?php echo htmlspecialchars($c['last_cal_date']); ?></td>
                                <td><b><?php echo htmlspecialchars($c['due_date']); ?></b> <small>(<?php echo $c['days_left']; ?>d)</small></td>
                                <td><span class="mc-badge <?php echo $cls; ?>"><?php echo $c['cal_state']; ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: PM LOGS -->
    <div id="pm_tab_logs" style="display:none;">
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Done Date</th><th>Machine</th><th>PM Task</th><th>Done By</th><th>Findings</th><th>Parts Used</th><th>Next Due</th></tr></thead>
                    <tbody>
                        <?php if (empty($pm_logs)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:20px; color:var(--erp-text-muted);">No PM completions logged yet.</td></tr>
                        <?php else: foreach ($pm_logs as $l): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($l['done_date']); ?></td>
                                <td><b><?php echo htmlspecialchars($l['machine_name']); ?></b></td>
                                <td><?php echo htmlspecialchars($l['task_title']); ?></td>
                                <td><?php echo htmlspecialchars($l['done_by']); ?></td>
                                <td><?php echo htmlspecialchars($l['findings']); ?></td>
                                <td><?php echo htmlspecialchars($l['parts_used']); ?></td>
                                <td><?php echo htmlspecialchars($l['next_due_date']); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function pmTab(t, btn) {
    $('#pm_tab_pm,#pm_tab_cal,#pm_tab_logs').hide();
    $('#pm_tab_' + t).show();
    $('.mc-tab').removeClass('active'); $(btn).addClass('active');
}
function savePm(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/pm_save"); ?>', $('#pm_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Plantops/pm_calibration');
        else alert(r ? r.message : 'Save failed');
    }, 'json');
    return false;
}
function completePm(id, title) {
    var notes = prompt('Completion notes / findings for "' + title + '":', 'All checklist points checked & lubricated OK');
    if (notes === null) return;
    $.post('<?php echo base_url("index.php/Plantops/pm_complete"); ?>', { schedule_id: id, findings: notes }, function(r) {
        if (r && r.status === 'success') { alert('✅ PM completed! Next due: ' + r.next_due_date); showPage('Plantops/pm_calibration'); }
    }, 'json');
}
function saveCal(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Plantops/calibration_save"); ?>', $('#cal_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Plantops/pm_calibration');
        else alert(r ? r.message : 'Save failed');
    }, 'json');
    return false;
}
</script>
