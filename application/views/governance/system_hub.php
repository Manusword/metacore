<?php defined('BASEPATH') OR exit('No direct script access allowed');
$lic_exp = 0; $lic_soon = 0;
foreach ($licenses as $l) { if ($l['alert_state'] === 'Expired') $lic_exp++; elseif ($l['alert_state'] === 'Expiring Soon') $lic_soon++; }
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
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:7px 8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.mc-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🛡️ System Safety Hub — DB Backup, Factory Licenses & Global Audit Trail</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Active DB: <b><?php echo htmlspecialchars($db_name); ?></b> • 1-Click Full Backup • ISO/Factory/Insurance Expiry Alerts • ERP-Wide Audit Log</div>
        </div>
        <div style="display:flex; gap:8px;">
            <a class="btn btn-sm btn-success" href="<?php echo base_url('index.php/Governance/download_db_backup'); ?>">⬇ Download Full DB Backup (.sql.gz)</a>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="syncMenusNow()">🔄 Sync All 12 Module Menus</button>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Licenses Expired</div><div class="k-val" style="color:var(--erp-red);"><?php echo $lic_exp; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="k-kpi"><div class="k-lbl">Expiring Soon</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $lic_soon; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">DB Backups Taken</div><div class="k-val" style="color:var(--erp-green);"><?php echo count($backups); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Audit Events Logged</div><div class="k-val" style="color:var(--erp-cyan);"><?php echo count($audits); ?></div></div></div>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="sysTab('lic', this)">📜 Factory Licenses & Compliance (<?php echo count($licenses); ?>)</button>
        <button type="button" class="mc-tab" onclick="sysTab('bkp', this)">💾 Database Backups (<?php echo count($backups); ?>)</button>
        <button type="button" class="mc-tab" onclick="sysTab('aud', this)">🕵️ ERP-Wide Audit Trail (<?php echo count($audits); ?>)</button>
    </div>

    <!-- TAB 1: COMPLIANCE & LICENSES -->
    <div id="sys_tab_lic">
        <div class="mc-card">
            <h5 style="margin:0 0 10px; font-size:15px; font-weight:700; color:var(--erp-text-strong);">+ Add License / Statutory Certificate / Insurance Policy</h5>
            <form id="lic_form" onsubmit="return saveLic(event)">
                <div class="row">
                    <div class="col-md-3 mb-2"><label class="mc-lbl">License / Policy Name *</label><input type="text" name="license_name" class="mc-inp" placeholder="e.g. ISO 9001:2015 / Pollution PCB / Fire NOC" required></div>
                    <div class="col-md-2 mb-2">
                        <label class="mc-lbl">Category</label>
                        <select name="category" class="mc-inp"><option>Factory License</option><option>Pollution / PCB</option><option>Fire NOC</option><option>ISO / Quality</option><option>Machine / Plant Insurance</option><option>Vehicle Insurance</option><option>Electrical / Statutory</option></select>
                    </div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Certificate / Policy No</label><input type="text" name="license_no" class="mc-inp"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Issuing Authority</label><input type="text" name="authority" class="mc-inp"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Expiry / Renewal Date *</label><input type="date" name="expiry_date" class="mc-inp" required></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Alert Days Before</label><input type="number" name="alert_days_before" class="mc-inp" value="30"></div>
                    <div class="col-md-2 mb-2"><label class="mc-lbl">Renewal Cost (₹)</label><input type="number" name="renewal_cost" class="mc-inp" value="0"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Responsible Person</label><input type="text" name="responsible_person" class="mc-inp" placeholder="Admin / HR"></div>
                    <div class="col-md-3 mb-2"><label class="mc-lbl">Remarks</label><input type="text" name="remarks" class="mc-inp"></div>
                    <div class="col-md-2 mb-2" style="display:flex; align-items:flex-end;"><button type="submit" class="btn btn-primary" style="width:100%;">+ Save Tracker</button></div>
                </div>
            </form>
        </div>
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>License / Policy</th><th>Category</th><th>Cert No / Authority</th><th>Expiry Date</th><th>Days Left</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if (empty($licenses)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No compliance certificates tracked yet. Add Factory License, Fire NOC, PCB, ISO 9001 & Machine Insurance above!</td></tr>
                        <?php else: foreach ($licenses as $l):
                            $cls = $l['alert_state'] === 'Expired' ? 'red' : ($l['alert_state'] === 'Expiring Soon' ? 'amber' : 'green');
                        ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($l['license_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($l['responsible_person']); ?></small></td>
                                <td><?php echo htmlspecialchars($l['category']); ?></td>
                                <td><?php echo htmlspecialchars($l['license_no']); ?><br><small><?php echo htmlspecialchars($l['authority']); ?></small></td>
                                <td><b><?php echo htmlspecialchars($l['expiry_date']); ?></b></td>
                                <td><b><?php echo $l['days_left']; ?>d</b></td>
                                <td><span class="mc-badge <?php echo $cls; ?>"><?php echo $l['alert_state']; ?></span></td>
                                <td><button type="button" class="btn btn-xs btn-outline-danger" onclick="delLic(<?php echo $l['id']; ?>)">Del</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 2: DB BACKUPS -->
    <div id="sys_tab_bkp" style="display:none;">
        <div class="mc-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <div>
                    <h5 style="margin:0; font-size:15px; font-weight:700; color:var(--erp-text-strong);">💾 One-Click Compressed Database Backup</h5>
                    <small style="color:var(--erp-text-muted);">Exports all tables of <b><?php echo htmlspecialchars($db_name); ?></b> as a clean `.sql.gz` file directly to your device.</small>
                </div>
                <a class="btn btn-success" href="<?php echo base_url('index.php/Governance/download_db_backup'); ?>">⬇ Take Full Backup Now</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Backup File</th><th>Size</th><th>Tables</th><th>Taken By</th><th>Timestamp</th></tr></thead>
                    <tbody>
                        <?php if (empty($backups)): ?>
                            <tr><td colspan="5" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No backups logged yet. Click <b>Take Full Backup Now</b> above!</td></tr>
                        <?php else: foreach ($backups as $b): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($b['file_name']); ?></b></td>
                                <td><?php echo number_format($b['size_kb'], 1); ?> KB</td>
                                <td><?php echo intval($b['tables_count']); ?></td>
                                <td><?php echo htmlspecialchars($b['created_by']); ?></td>
                                <td><?php echo htmlspecialchars($b['created_at']); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: AUDIT TRAIL -->
    <div id="sys_tab_aud" style="display:none;">
        <div class="mc-card">
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead><tr><th>Time</th><th>User & IP</th><th>Module</th><th>Action</th><th>Ref</th><th>Summary</th></tr></thead>
                    <tbody>
                        <?php if (empty($audits)): ?>
                            <tr><td colspan="6" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No audit events logged yet.</td></tr>
                        <?php else: foreach ($audits as $a): ?>
                            <tr>
                                <td style="white-space:nowrap; font-size:12px;"><?php echo htmlspecialchars($a['created_at']); ?></td>
                                <td><b><?php echo htmlspecialchars($a['user_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($a['ip_address']); ?></small></td>
                                <td><span class="mc-badge cyan"><?php echo htmlspecialchars($a['module_name']); ?></span></td>
                                <td><b><?php echo htmlspecialchars($a['action_type']); ?></b></td>
                                <td><?php echo htmlspecialchars($a['record_ref']); ?></td>
                                <td><?php echo htmlspecialchars($a['summary']); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function sysTab(t, btn) { $('#sys_tab_lic,#sys_tab_bkp,#sys_tab_aud').hide(); $('#sys_tab_' + t).show(); $('.mc-tab').removeClass('active'); $(btn).addClass('active'); }
function saveLic(e) { e.preventDefault(); $.post('<?php echo base_url("index.php/Governance/license_save"); ?>', $('#lic_form').serialize(), function(r){ if (r && r.status === 'success') showPage('Governance/system_hub'); else alert(r?r.message:'Failed'); }, 'json'); return false; }
function delLic(id) { if (!confirm('Delete license tracker?')) return; $.post('<?php echo base_url("index.php/Governance/license_delete"); ?>', { id: id }, function(){ showPage('Governance/system_hub'); }, 'json'); }
function syncMenusNow() {
    $.post('<?php echo base_url("index.php/Governance/sync_menus_now"); ?>', {}, function(r) {
        alert('✅ ' + (r ? r.message : 'Menus synced!'));
        window.location.reload();
    }, 'json');
}
</script>
