<?php
$er = isset($edit_row) && is_array($edit_row) ? $edit_row : array();
$rows = isset($rows) && is_array($rows) ? $rows : array();
$mc_cnt = intval($mc_count ?? 18);
?>
<div class="main-content" style="color:var(--erp-text);">
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:12px; padding:13px 16px; margin-bottom:14px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:1.3rem; font-weight:800; color:var(--erp-text-strong);">📑 Annual Maintenance Contracts (AMC)</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Create &amp; print professional A4 AMC agreements — Renewal reminder automatically syncs to <strong>Meeting / Reminders (`Meeting/list_mom`)</strong> 15 days before expiry!</div>
        </div>
        <div style="display:flex; gap:7px; flex-wrap:wrap;">
            <a href="<?php echo base_url('index.php/Maintenance/amc_print'); ?>" target="_blank" rel="noopener" class="iso-link-btn" title="Open Printable A4 AMC Format (MCI-MNT-AMC-01)">&#128424; Open AMC Print Format</a>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="showPage('Meeting/list_mom')">🔔 View Reminders</button>
        </div>
    </div>

    <!-- Add / Edit AMC Form -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-top:4px solid #e37209; border-radius:10px; padding:14px; margin-bottom:14px;">
        <div style="font-size:12.5px; font-weight:800; color:#e37209; margin-bottom:10px;"><?php echo !empty($er['id']) ? '✏ Edit AMC Contract' : '➕ Add New AMC Contract'; ?></div>
        <form id="amcForm" onsubmit="return saveAmc(event);">
            <input type="hidden" name="id" value="<?php echo intval($er['id'] ?? 0); ?>">
            <div class="form-row">
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">AMC No.</label><input name="amc_no" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['amc_no'] ?? ('MCI-AMC-' . date('y') . '-01')); ?>"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Vendor Name *</label><input name="vendor_name" class="form-control form-control-sm" placeholder="e.g. A.K. Engineering" value="<?php echo htmlspecialchars($er['vendor_name'] ?? ''); ?>" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Contact Person</label><input name="contact_person" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['contact_person'] ?? ''); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Phone</label><input name="vendor_phone" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['vendor_phone'] ?? ''); ?>"></div>
                <div class="col-md-3 mb-2"><label style="font-size:11px;font-weight:700;">Machines Covered</label><input name="machines_covered" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['machines_covered'] ?? ("Total {$mc_cnt} Machines (Stranding, Closing, Rewinding, Compressor)")); ?>"></div>

                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Start Date *</label><input type="date" name="start_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['start_date'] ?? date('Y-m-d')); ?>" required></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">End Date *</label><input type="date" name="end_date" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['end_date'] ?? date('Y-m-d', strtotime('+1 year -1 day'))); ?>" required></div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Months</label><input type="number" name="total_months" class="form-control form-control-sm" value="<?php echo intval($er['total_months'] ?? 12); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Annual Charge (₹)</label><input type="number" step="0.01" name="annual_amount" class="form-control form-control-sm" value="<?php echo htmlspecialchars($er['annual_amount'] ?? '84000'); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Monthly (₹)</label><input type="number" step="0.01" name="monthly_amount" class="form-control form-control-sm" placeholder="Auto" value="<?php echo htmlspecialchars($er['monthly_amount'] ?? ''); ?>"></div>
                <div class="col-md-2 mb-2"><label style="font-size:11px;font-weight:700;">Payment Mode</label>
                    <select name="payment_mode" class="form-control form-control-sm">
                        <?php foreach (array('Monthly','Quarterly','Half-Yearly','Annual') as $pm): ?>
                            <option <?php echo (($er['payment_mode'] ?? 'Monthly') === $pm) ? 'selected' : ''; ?>><?php echo $pm; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-1 mb-2"><label style="font-size:11px;font-weight:700;">Status</label>
                    <select name="status" class="form-control form-control-sm">
                        <option <?php echo (($er['status'] ?? 'Active')==='Active')?'selected':''; ?>>Active</option>
                        <option <?php echo (($er['status'] ?? '')==='Expired')?'selected':''; ?>>Expired</option>
                        <option <?php echo (($er['status'] ?? '')==='Renewed')?'selected':''; ?>>Renewed</option>
                    </select>
                </div>

                <div class="col-md-12 mb-2" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center;font-size:12px;">
                    <strong>Scope of Maintenance:</strong>
                    <label style="margin:0;cursor:pointer;"><input type="checkbox" name="scope_mechanical" value="1" <?php echo (!isset($er['scope_mechanical']) || $er['scope_mechanical']) ? 'checked' : ''; ?>> Mechanical Maintenance</label>
                    <label style="margin:0;cursor:pointer;"><input type="checkbox" name="scope_electrical" value="1" <?php echo (!isset($er['scope_electrical']) || $er['scope_electrical']) ? 'checked' : ''; ?>> Electrical Maintenance</label>
                    <label style="margin:0;cursor:pointer;"><input type="checkbox" name="scope_compressor" value="1" <?php echo (!isset($er['scope_compressor']) || $er['scope_compressor']) ? 'checked' : ''; ?>> Air Compressor Maintenance</label>
                </div>

                <div class="col-md-12 mb-2" style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-sm btn-primary" style="font-weight:700;">💾 Save AMC &amp; Sync Renewal Reminder</button>
                    <?php if (!empty($er['id'])): ?><button type="button" class="btn btn-sm btn-outline-secondary" onclick="showPage('Maintenance/amc')">Cancel Edit</button><?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <!-- Saved Contracts Table -->
    <div style="background:var(--erp-surface-raised); border:1px solid var(--erp-border-strong); border-radius:10px; padding:14px;">
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px;">
                <thead style="background:var(--erp-thead-bg); color:var(--erp-text-strong);">
                    <tr><th>AMC No.</th><th>Vendor</th><th>Validity</th><th>Machines</th><th class="text-right">Annual / Monthly</th><th class="text-center">Reminder</th><th class="text-center">Status</th><th class="text-center">Action</th></tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="8" class="text-center text-muted" style="padding:18px;">No AMC contracts added yet. Fill the form above to create your first AMC!</td></tr>
                <?php else: foreach ($rows as $r):
                    $days_left = (int)ceil((strtotime($r['end_date']) - strtotime(date('Y-m-d'))) / 86400);
                    $sc = ($days_left < 0) ? 'danger' : (($days_left <= 30) ? 'warning' : 'success');
                ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($r['amc_no']); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($r['vendor_name']); ?></strong><?php if (!empty($r['contact_person'])) echo '<br><small class="text-muted">'.htmlspecialchars($r['contact_person']).'</small>'; ?></td>
                        <td><?php echo date('d-m-Y', strtotime($r['start_date'])); ?> → <strong><?php echo date('d-m-Y', strtotime($r['end_date'])); ?></strong><br><small class="text-<?php echo $sc; ?>"><?php echo $days_left < 0 ? 'Expired' : $days_left . ' days left'; ?></small></td>
                        <td><?php echo htmlspecialchars($r['machines_covered'] ?: '-'); ?></td>
                        <td class="text-right"><strong>₹<?php echo number_format($r['annual_amount'], 0); ?></strong><br><small class="text-muted">₹<?php echo number_format($r['monthly_amount'], 0); ?>/mo</small></td>
                        <td class="text-center"><?php echo !empty($r['mom_id']) ? '<span class="badge badge-info">MOM ✓</span>' : '—'; ?></td>
                        <td class="text-center"><span class="badge badge-<?php echo $sc; ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a href="<?php echo base_url('index.php/Maintenance/amc_print?id=' . intval($r['id'])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-dark" style="padding:2px 7px;font-size:11px;">🖨 Print</a>
                            <button type="button" class="btn btn-sm btn-outline-primary" style="padding:2px 7px;font-size:11px;" onclick="showPage('Maintenance/amc?edit=<?php echo intval($r['id']); ?>')">✏</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" style="padding:2px 7px;font-size:11px;" onclick="delAmc(<?php echo intval($r['id']); ?>)">🗑</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
function saveAmc(e) {
    e.preventDefault();
    $.post('<?php echo base_url('index.php/Maintenance/amc_save'); ?>', $('#amcForm').serialize(), function(r) {
        alert((r && r.message) || 'Saved');
        if (r && r.status === 'success') showPage('Maintenance/amc');
    }, 'json');
    return false;
}
function delAmc(id) {
    if (!confirm('Delete this AMC contract & its MOM reminder?')) return;
    $.post('<?php echo base_url('index.php/Maintenance/amc_delete'); ?>', {id: id}, function() { showPage('Maintenance/amc'); }, 'json');
}
</script>
