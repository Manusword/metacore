<?php defined('BASEPATH') OR exit('No direct script access allowed');
$ar_tot = 0; $ar_ov = 0; $ap_tot = 0; $over_lim = 0;
foreach ($ar as $r) { $ar_tot += floatval($r['total_billed']); $ar_ov += floatval($r['overdue_amt']); if ($r['util_pct'] > 100) $over_lim++; }
foreach ($ap as $r) { $ap_tot += floatval($r['total_billed']); }
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
</style>

<div class="mc-mod">
    <h3 style="margin:0 0 4px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">💳 AR / AP Outstanding Ageing, Credit Limit Control & Reminders</h3>
    <div style="font-size:12px; color:var(--erp-text-muted); margin-bottom:14px;">Bucketed 0-30 / 31-60 / 61-90 / 90+ days ageing, per-customer credit limit & 1-click WhatsApp payment reminders</div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Customer Billed (AR)</div><div class="k-val" style="color:var(--erp-cyan);">₹<?php echo number_format($ar_tot, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">AR Over 30 Days</div><div class="k-val" style="color:var(--erp-amber);">₹<?php echo number_format($ar_ov, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Customers Over Credit Limit</div><div class="k-val" style="color:var(--erp-red);"><?php echo $over_lim; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Supplier Billed (AP)</div><div class="k-val" style="color:var(--erp-purple);">₹<?php echo number_format($ap_tot, 0); ?></div></div></div>
    </div>

    <div class="mc-tabs">
        <button type="button" class="mc-tab active" onclick="agTab('ar', this)">📥 Customer Receivables (AR) & Credit Limits (<?php echo count($ar); ?>)</button>
        <button type="button" class="mc-tab" onclick="agTab('ap', this)">📤 Supplier Payables (AP) Ageing (<?php echo count($ap); ?>)</button>
    </div>

    <div id="ag_tab_ar" class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Customer</th><th>0–30 Days</th><th>31–60 Days</th><th>61–90 Days</th><th>90+ Days</th><th>Total</th><th>Credit Limit & Status</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php if (empty($ar)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No customer dispatch bills found.</td></tr>
                    <?php else: foreach ($ar as $r):
                        $cls = ($r['util_pct'] > 100) ? 'red' : (($r['util_pct'] > 75) ? 'amber' : 'green');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['customer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['phone'] . ' • ' . $r['bill_cnt'] . ' bills'); ?></small></td>
                            <td>₹<?php echo number_format($r['b0_30'], 0); ?></td>
                            <td>₹<?php echo number_format($r['b31_60'], 0); ?></td>
                            <td>₹<?php echo number_format($r['b61_90'], 0); ?></td>
                            <td style="color:var(--erp-red); font-weight:700;">₹<?php echo number_format($r['b90_plus'], 0); ?></td>
                            <td><b>₹<?php echo number_format($r['total_billed'], 0); ?></b></td>
                            <td>
                                Limit: <b>₹<?php echo number_format($r['credit_limit'], 0); ?></b> (<?php echo $r['credit_days']; ?>d)<br>
                                <span class="mc-badge <?php echo $cls; ?>"><?php echo $r['util_pct']; ?>% Used<?php echo $r['block_on_exceed'] ? ' • 🔒 Auto-Hold' : ''; ?></span>
                            </td>
                            <td style="white-space:nowrap;">
                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="editCreditLimit(<?php echo $r['customer_id']; ?>, '<?php echo htmlspecialchars($r['customer_name']); ?>', <?php echo floatval($r['credit_limit']); ?>, <?php echo intval($r['credit_days']); ?>, <?php echo intval($r['block_on_exceed']); ?>)">⚙ Limit</button>
                                <button type="button" class="btn btn-xs btn-primary" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Commercial/ageing_mail_preview/' . intval($r['customer_id'])); ?>', sendUrl: '<?php echo base_url('index.php/Commercial/ageing_mail_send'); ?>' })">✉ Mail</button>
                                <button type="button" class="btn btn-xs btn-success" onclick='openWaReminderModal(<?php echo intval($r["customer_id"]); ?>, <?php echo json_encode($r["customer_name"]); ?>, <?php echo json_encode($r["phone"]); ?>, <?php echo round(floatval($r["total_billed"])); ?>, <?php echo round(floatval($r["overdue_amt"])); ?>, <?php echo intval($r["bill_cnt"]); ?>, <?php echo round(floatval($r["b0_30"])); ?>, <?php echo round(floatval($r["b31_60"])); ?>, <?php echo round(floatval($r["b61_90"])); ?>, <?php echo round(floatval($r["b90_plus"])); ?>)'>💬 WhatsApp</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="ag_tab_ap" class="mc-card" style="display:none;">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead><tr><th>Supplier</th><th>Invoices</th><th>0–30 Days</th><th>31–60 Days</th><th>61–90 Days</th><th>90+ Days</th><th>Total Payable</th></tr></thead>
                <tbody>
                    <?php if (empty($ap)): ?>
                        <tr><td colspan="7" style="text-align:center; padding:18px; color:var(--erp-text-muted);">No supplier purchase invoices found.</td></tr>
                    <?php else: foreach ($ap as $r): ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['supplier_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['gst_no']); ?></small></td>
                            <td><?php echo intval($r['inv_cnt']); ?></td>
                            <td>₹<?php echo number_format($r['b0_30'], 0); ?></td>
                            <td>₹<?php echo number_format($r['b31_60'], 0); ?></td>
                            <td>₹<?php echo number_format($r['b61_90'], 0); ?></td>
                            <td style="color:var(--erp-red); font-weight:700;">₹<?php echo number_format($r['b90_plus'], 0); ?></td>
                            <td><b>₹<?php echo number_format($r['total_billed'], 0); ?></b></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 1-Click WhatsApp Payment Reminder Modal -->
<div class="modal fade" id="waPayModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px;">
      <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:10px 16px;">
        <h5 class="modal-title" style="margin:0; font-size:15px; font-weight:800; color:var(--erp-text-strong);">💬 1-Click WhatsApp Payment Reminder</h5>
        <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text);">&times;</button>
      </div>
      <div class="modal-body" style="padding:14px 16px;">
        <input type="hidden" id="wa_cid" value="0">
        <div class="form-row mb-2">
          <div class="col-md-6 mb-2">
            <label style="font-size:11px; font-weight:700;">Customer</label>
            <input type="text" id="wa_cname" class="form-control form-control-sm" readonly>
          </div>
          <div class="col-md-6 mb-2">
            <label style="font-size:11px; font-weight:700;">WhatsApp Mobile No. (10 digits or with 91)</label>
            <input type="text" id="wa_phone" class="form-control form-control-sm" placeholder="e.g. 9876543210">
          </div>
        </div>
        <label style="font-size:11px; font-weight:700;">Ready Message (Editable before sending)</label>
        <textarea id="wa_msg" rows="9" class="form-control form-control-sm" style="font-family:inherit; font-size:12.5px;"></textarea>
      </div>
      <div class="modal-footer" style="padding:8px 16px; border-top:1px solid var(--erp-border);">
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="copyWaReminder()">📋 Copy Text</button>
        <button type="button" class="btn btn-sm btn-success" style="font-weight:700;" onclick="launchWaReminder()">💬 Open WhatsApp &amp; Log</button>
      </div>
    </div>
  </div>
</div>

<script>
var WA_COMP_NAME = <?php echo json_encode(trim((string)($company['full_name'] ?? $company['short_name'] ?? 'MetalCore Industries'))); ?>;
function agTab(t, btn) { $('#ag_tab_ar,#ag_tab_ap').hide(); $('#ag_tab_' + t).show(); $('.mc-tab').removeClass('active'); $(btn).addClass('active'); }
function editCreditLimit(cid, name, lim, days, blk) {
    var nLim = prompt('Set Credit Limit (₹) for ' + name + ':', lim);
    if (nLim === null) return;
    var nDays = prompt('Set Credit Days for ' + name + ':', days);
    if (nDays === null) return;
    var nBlk = confirm('Enable Dispatch Hold warning if limit exceeded? (OK = Yes, Cancel = No)') ? 1 : 0;
    $.post('<?php echo base_url("index.php/Commercial/credit_limit_save"); ?>', { customer_id: cid, credit_limit: nLim, credit_days: nDays, block_dispatch_on_exceed: nBlk }, function() {
        showPage('Commercial/ageing');
    }, 'json');
}
function openWaReminderModal(cid, name, phone, totalAmt, overdueAmt, billCnt, b0, b31, b61, b90) {
    var f = function(n){ return Number(n || 0).toLocaleString('en-IN'); };
    var lines = [
        'Namaste ' + name + ' ji,',
        '',
        'This is a polite payment reminder from *' + WA_COMP_NAME + '*:',
        '• Pending Bills: ' + billCnt,
        '• Total Billed / Outstanding: *₹' + f(totalAmt) + '*',
        (overdueAmt > 0 ? ('• Overdue (>30 Days): *₹' + f(overdueAmt) + '*') : '• Overdue (>30 Days): ₹0'),
        '• Ageing Split: 0-30d ₹' + f(b0) + ' | 31-60d ₹' + f(b31) + ' | 61-90d ₹' + f(b61) + ' | 90+d ₹' + f(b90),
        '',
        'Kindly arrange the payment at the earliest and share UTR / payment details.',
        'Thank you for your business!',
        '— ' + WA_COMP_NAME
    ];
    $('#wa_cid').val(cid);
    $('#wa_cname').val(name);
    $('#wa_phone').val(phone || '');
    $('#wa_msg').val(lines.join('\n'));
    $('#waPayModal').modal('show');
}
function copyWaReminder() {
    var txt = $('#wa_msg').val();
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(function(){
            if (typeof fun_message === 'function') fun_message('success', 'Copied', 'WhatsApp reminder copied!', 'toast-bottom-right');
            else alert('Copied!');
        });
    } else {
        $('#wa_msg').select(); document.execCommand('copy');
    }
}
function launchWaReminder() {
    var cid = $('#wa_cid').val();
    var phone = ($('#wa_phone').val() || '').replace(/\D/g, '');
    var msg = $('#wa_msg').val();
    if (cid > 0) $.post('<?php echo base_url("index.php/Commercial/log_reminder"); ?>', { customer_id: cid });
    if (phone.length === 10) phone = '91' + phone;
    if (phone.length >= 10) {
        window.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank');
        $('#waPayModal').modal('hide');
    } else {
        alert('Please enter a valid 10-digit WhatsApp number (or click Copy Text).');
    }
}
</script>
<?php $this->load->view('include/erp_mail_modal'); ?>
