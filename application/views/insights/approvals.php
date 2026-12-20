<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tot_pend = count($pos) + count($advances) + count($leaves);
?>
<style>
.ap-wrap { padding: 14px; color: var(--erp-text); }
.ap-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.ap-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.ap-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.ap-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
</style>

<div class="ap-wrap">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">✅ Approval Workflow Matrix (ERP + Telegram Mobile Approve)</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Approve/Reject Pending POs, Employee Advances &amp; Leaves right here — or push to Telegram for 1-tap mobile approval!</div>
        </div>
        <span class="badge badge-warning" style="font-size:13px;padding:7px 12px;"><?php echo $tot_pend; ?> Pending Approvals</span>
    </div>

    <!-- 1. Pending POs -->
    <div class="ap-card">
        <h6 style="font-weight:800; margin-bottom:8px;">📝 Pending Purchase Orders (<?php echo count($pos); ?>) <small style="color:var(--erp-text-muted);font-weight:500;">— Approving goes straight to Stage 4 (Direct Approved)</small></h6>
        <table class="ap-tbl">
            <thead><tr><th>PO No / Date</th><th>Supplier</th><th class="text-right">Grand Total</th><th>Payment Terms</th><th class="text-center">Actions</th></tr></thead>
            <tbody>
                <?php if (empty($pos)): ?>
                    <tr><td colspan="5" class="text-center" style="padding:14px;color:var(--erp-green);font-weight:700;">✔ No POs pending approval.</td></tr>
                <?php else: foreach ($pos as $p): ?>
                    <tr>
                        <td><b>#<?php echo htmlspecialchars($p['po_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($p['po_date']); ?></small></td>
                        <td><b><?php echo htmlspecialchars($p['s_name']); ?></b></td>
                        <td class="text-right"><b>₹<?php echo number_format(floatval($p['grandtotal']), 2); ?></b></td>
                        <td><?php echo htmlspecialchars($p['payment_terms'] ?: '—'); ?></td>
                        <td class="text-center" style="white-space:nowrap;">
                            <button type="button" class="btn btn-xs btn-success" onclick="apvAct('po', <?php echo intval($p['po_id']); ?>, 'approve')">✅ Approve</button>
                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="apvAct('po', <?php echo intval($p['po_id']); ?>, 'reject')">❌ Reject</button>
                            <button type="button" class="btn btn-xs btn-primary" onclick="apvPushTg('po', <?php echo intval($p['po_id']); ?>)">📲 Send to Telegram</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 2. Pending Employee Advances -->
    <div class="ap-card">
        <h6 style="font-weight:800; margin-bottom:8px;">💰 Pending Employee Advances (<?php echo count($advances); ?>)</h6>
        <table class="ap-tbl">
            <thead><tr><th>Employee</th><th>Ask Date</th><th class="text-right">Amount ₹</th><th>Reason</th><th class="text-center">Actions</th></tr></thead>
            <tbody>
                <?php if (empty($advances)): ?>
                    <tr><td colspan="5" class="text-center" style="padding:14px;color:var(--erp-green);font-weight:700;">✔ No pending advance requests.</td></tr>
                <?php else: foreach ($advances as $a): ?>
                    <tr>
                        <td><b><?php echo htmlspecialchars(trim($a['emp_name']) ?: $a['emp_code']); ?></b><br><small style="color:var(--erp-text-muted);">Code: <?php echo htmlspecialchars($a['emp_code']); ?></small></td>
                        <td><?php echo htmlspecialchars($a['ask_date']); ?></td>
                        <td class="text-right"><b>₹<?php echo number_format(floatval($a['ask_amount']), 2); ?></b></td>
                        <td><?php echo htmlspecialchars($a['reason_for'] ?: '—'); ?></td>
                        <td class="text-center" style="white-space:nowrap;">
                            <button type="button" class="btn btn-xs btn-success" onclick="apvAct('advance', <?php echo intval($a['id']); ?>, 'approve')">✅ Approve</button>
                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="apvAct('advance', <?php echo intval($a['id']); ?>, 'reject')">❌ Reject</button>
                            <button type="button" class="btn btn-xs btn-primary" onclick="apvPushTg('advance', <?php echo intval($a['id']); ?>)">📲 Send to Telegram</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 3. Pending Leaves -->
    <div class="ap-card">
        <h6 style="font-weight:800; margin-bottom:8px;">📅 Pending Employee Leaves (<?php echo count($leaves); ?>)</h6>
        <table class="ap-tbl">
            <thead><tr><th>Employee</th><th>Dates</th><th class="text-center">Days</th><th>Reason</th><th class="text-center">Actions</th></tr></thead>
            <tbody>
                <?php if (empty($leaves)): ?>
                    <tr><td colspan="5" class="text-center" style="padding:14px;color:var(--erp-green);font-weight:700;">✔ No pending leave requests.</td></tr>
                <?php else: foreach ($leaves as $l): ?>
                    <tr>
                        <td><b><?php echo htmlspecialchars(trim($l['emp_name']) ?: $l['emp_code']); ?></b><br><small style="color:var(--erp-text-muted);">Code: <?php echo htmlspecialchars($l['emp_code']); ?></small></td>
                        <td><?php echo htmlspecialchars($l['ask_from_date'] . ' to ' . $l['ask_to_date']); ?></td>
                        <td class="text-center"><b><?php echo htmlspecialchars($l['ask_total_days']); ?></b></td>
                        <td><?php echo htmlspecialchars($l['reason_for'] ?: $l['reason'] ?: '—'); ?></td>
                        <td class="text-center" style="white-space:nowrap;">
                            <button type="button" class="btn btn-xs btn-success" onclick="apvAct('leave', <?php echo intval($l['id']); ?>, 'approve')">✅ Approve</button>
                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="apvAct('leave', <?php echo intval($l['id']); ?>, 'reject')">❌ Reject</button>
                            <button type="button" class="btn btn-xs btn-primary" onclick="apvPushTg('leave', <?php echo intval($l['id']); ?>)">📲 Send to Telegram</button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function apvAct(type, id, dec) {
    if (!confirm((dec === 'approve' ? 'APPROVE' : 'REJECT') + ' this ' + type.toUpperCase() + ' #' + id + '?')) return;
    $.post('<?php echo base_url("index.php/Insights/approval_action"); ?>', { type: type, id: id, decision: dec }, function(r) {
        if (r && r.ok) { alert('✅ ' + r.summary); showPage('Insights/approvals'); }
        else alert('⚠️ ' + (r ? r.error : 'Failed'));
    }, 'json');
}
function apvPushTg(type, id) {
    $.post('<?php echo base_url("index.php/Insights/approval_push_tg"); ?>', { type: type, id: id }, function(r) {
        if (r && r.ok) alert('📲 Sent to Telegram with Approve/Reject buttons!');
        else alert('⚠️ ' + (r ? r.error : 'Failed'));
    }, 'json');
}
</script>
