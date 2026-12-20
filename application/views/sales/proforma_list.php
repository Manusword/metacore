<?php defined('BASEPATH') OR exit('No direct script access allowed');
$tot_val = 0; $tot_adv = 0; $tot_bal = 0;
foreach ($rows as $r) {
    $tot_val += floatval($r['grand_total']);
    $tot_adv += floatval($r['advance_received']);
    $tot_bal += max(0, floatval($r['grand_total']) - floatval($r['advance_received']));
}
?>
<style>
.pi-mod { padding: 14px; color: var(--erp-text); }
.pi-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.pi-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.pi-kpi .kl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.pi-kpi .kv { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.pi-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.pi-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; }
.pi-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.pi-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.pi-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.pi-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.pi-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
</style>

<div class="pi-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">&#129534; Proforma Invoices (PI) &amp; Advance Receipts</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Generate PI directly from Quotations or manually, email PDF with Bank Details, and track Customer Advance Receipts</div>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-outline-info" onclick="showPage('Sales/quotation_list')">&#128203; From Quotations</button>
            <button type="button" class="btn btn-sm btn-primary" onclick="$('#pi_new_box').slideToggle(160)">+ Create Direct PI</button>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="pi-kpi"><div class="kl">Total PIs</div><div class="kv"><?php echo count($rows); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="pi-kpi"><div class="kl">Total PI Value</div><div class="kv" style="color:var(--erp-cyan);">₹<?php echo number_format($tot_val, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="pi-kpi"><div class="kl">Advance Received</div><div class="kv" style="color:var(--erp-green);">₹<?php echo number_format($tot_adv, 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="pi-kpi"><div class="kl">Balance Receivable</div><div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format($tot_bal, 0); ?></div></div></div>
    </div>

    <div class="pi-card" id="pi_new_box" style="display:none;">
        <h5 style="margin:0 0 10px; font-size:14.5px; font-weight:800;">+ Create Direct Proforma Invoice</h5>
        <form id="pi_form" onsubmit="return saveDirectPi(event)">
            <div class="row">
                <div class="col-md-3 mb-2">
                    <label style="font-size:11.5px;font-weight:700;">Customer *</label>
                    <select name="customer_id" class="form-control" required>
                        <option value="0">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2">
                    <label style="font-size:11.5px;font-weight:700;">Wire Rope / Strand Product *</label>
                    <select name="product_id" class="form-control" required>
                        <option value="0">-- Select Product --</option>
                        <?php foreach ($fg_products as $p): ?><option value="<?php echo $p['product_id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-2">
                    <label style="font-size:11.5px;font-weight:700;">Grade</label>
                    <select name="grade_name" class="form-control"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select>
                </div>
                <div class="col-md-2 mb-2"><label style="font-size:11.5px;font-weight:700;">Qty (Kg) *</label><input type="number" step="0.01" name="qty_kg" class="form-control" value="500" required /></div>
                <div class="col-md-2 mb-2"><label style="font-size:11.5px;font-weight:700;">Rate (₹/Kg) *</label><input type="number" step="0.01" name="rate_per_kg" class="form-control" value="145" required /></div>
                <div class="col-md-2 mb-2"><label style="font-size:11.5px;font-weight:700;">PI Date</label><input type="date" name="pi_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" /></div>
                <div class="col-md-2 mb-2"><label style="font-size:11.5px;font-weight:700;">GST %</label><input type="number" step="0.5" name="gst_pct" class="form-control" value="18" /></div>
                <div class="col-md-3 mb-2"><label style="font-size:11.5px;font-weight:700;">Customer PO / Ref</label><input type="text" name="customer_po_ref" class="form-control" placeholder="PO / Ref No" /></div>
                <div class="col-md-3 mb-2"><label style="font-size:11.5px;font-weight:700;">Payment Terms</label><input type="text" name="payment_terms" class="form-control" value="50% Advance, 50% Before Dispatch" /></div>
                <div class="col-md-2 mb-2 d-flex align-items-end"><button type="submit" class="btn btn-primary w-100">&#128190; Save PI</button></div>
            </div>
        </form>
    </div>

    <div class="pi-card">
        <div style="overflow-x:auto;">
            <table class="pi-tbl">
                <thead>
                    <tr><th>PI No &amp; Date</th><th>Customer</th><th>Quote / PO Ref</th><th class="text-right">Grand Total</th><th class="text-right">Advance Rec.</th><th class="text-right">Balance</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center" style="padding:24px;color:var(--erp-text-muted);">No Proforma Invoices yet. Create one directly above or click <b>🧾 Create PI</b> on any Quotation.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $bal = max(0, floatval($r['grand_total']) - floatval($r['advance_received']));
                        $cls = ($r['status'] === 'Full Advance' || $r['status'] === 'Invoiced') ? 'green' : (($r['status'] === 'Partial Advance') ? 'amber' : 'cyan');
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['pi_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo date('d-m-Y', strtotime($r['pi_date'])); ?></small></td>
                            <td><b><?php echo htmlspecialchars($r['customer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['customer_gst']); ?></small></td>
                            <td><?php echo htmlspecialchars($r['quotation_no'] ?: '—'); ?><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['customer_po_ref']); ?></small></td>
                            <td class="text-right"><b>₹<?php echo number_format($r['grand_total'], 2); ?></b></td>
                            <td class="text-right" style="color:var(--erp-green); font-weight:700;">
                                ₹<?php echo number_format($r['advance_received'], 2); ?>
                                <?php if (!empty($r['advance_ref'])) echo '<br><small style="color:var(--erp-text-muted);">' . htmlspecialchars($r['advance_mode'] . ' ' . $r['advance_ref']) . '</small>'; ?>
                            </td>
                            <td class="text-right" style="font-weight:800; color:<?php echo $bal > 0 ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;">₹<?php echo number_format($bal, 2); ?></td>
                            <td><span class="pi-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($r['status']); ?></span></td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Sales/proforma_print/' . intval($r['id'])); ?>">🖨 Print</a>
                                <button type="button" class="btn btn-xs btn-primary" onclick="openErpMailModal({ previewUrl: '<?php echo base_url('index.php/Sales/proforma_mail_preview/' . intval($r['id'])); ?>', sendUrl: '<?php echo base_url('index.php/Sales/proforma_mail_send'); ?>' })">✉ Mail</button>
                                <a class="btn btn-xs btn-outline-success" target="_blank" href="https://wa.me/?text=<?php echo rawurlencode('Namaste ' . $r['customer_name'] . ', please find Proforma Invoice #' . $r['pi_no'] . ' (Total: Rs. ' . number_format($r['grand_total'], 2) . ', Balance: Rs. ' . number_format($bal, 2) . ') from MetalCore Industries: ' . base_url('index.php/Sales/proforma_print/' . intval($r['id']))); ?>">💬 WA</a>
                                <?php if ($bal > 0): ?>
                                    <button type="button" class="btn btn-xs btn-success" onclick="recordPiAdvance(<?php echo intval($r['id']); ?>, '<?php echo htmlspecialchars($r['pi_no']); ?>', <?php echo round($bal, 2); ?>)">💰 Advance</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function saveDirectPi(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Sales/proforma_save"); ?>', $('#pi_form').serialize(), function(r) {
        if (r && r.status === 'success') showPage('Sales/proforma_list');
        else alert('⚠️ ' + (r ? r.message : 'Failed'));
    }, 'json');
    return false;
}
function recordPiAdvance(id, pno, bal) {
    var amt = prompt('Record Advance Received (₹) for ' + pno + ' (Balance: ₹' + bal + '):', bal);
    if (amt === null || parseFloat(amt) <= 0) return;
    var mode = prompt('Payment Mode (NEFT / RTGS / UPI / Cheque):', 'NEFT / RTGS') || 'NEFT / RTGS';
    var ref = prompt('UTR / Reference No:', '') || '';
    $.post('<?php echo base_url("index.php/Sales/proforma_advance_add"); ?>', { id: id, amount: amt, mode: mode, ref_no: ref }, function(r) {
        if (r && r.status === 'success') showPage('Sales/proforma_list');
        else alert('⚠️ ' + (r ? r.message : 'Failed'));
    }, 'json');
}
</script>
<?php $this->load->view('include/erp_mail_modal'); ?>
