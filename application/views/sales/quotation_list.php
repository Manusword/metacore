<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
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
.mc-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
</style>

<div class="mc-mod">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div>
            <h3 style="margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong);">📋 Sales Quotations & Enquiries (CRM Pipeline)</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Track leads, print formal PDF quotations, and convert Won quotes directly into Customer Order Schedule</div>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Sales/quotation_add')">+ New Quotation</button>
            <button type="button" class="btn btn-sm btn-outline-info" onclick="showPage('Sales/costing')">💰 Costing Calculator</button>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Quotations</div><div class="k-val"><?php echo $kpi['total']; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Open Pipeline Value</div><div class="k-val" style="color:var(--erp-cyan);">₹<?php echo number_format($kpi['open_val'], 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Won Orders (<?php echo $kpi['won_cnt']; ?>)</div><div class="k-val" style="color:var(--erp-green);">₹<?php echo number_format($kpi['won_val'], 0); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Follow-ups Due</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $kpi['followup_due']; ?></div></div></div>
    </div>

    <div class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead>
                    <tr><th>Quote No</th><th>Date / Validity</th><th>Customer / Lead</th><th>Items & Qty</th><th>Grand Total</th><th>Follow-up</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:24px; color:var(--erp-text-muted);">No quotations yet. Click <b>+ New Quotation</b> to create your first Wire Rope / Strand quote.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $cls = ($r['status'] === 'Won') ? 'green' : (($r['status'] === 'Lost' || $r['status'] === 'Cancelled') ? 'red' : (($r['status'] === 'Negotiation') ? 'amber' : 'cyan'));
                    ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($r['quote_no']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['enquiry_ref']); ?></small></td>
                            <td><?php echo htmlspecialchars($r['quote_date']); ?><br><small style="color:var(--erp-text-muted);">Valid: <?php echo htmlspecialchars($r['valid_until']); ?></small></td>
                            <td><b><?php echo htmlspecialchars($r['customer_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['contact_person'] . ' ' . $r['contact_phone']); ?></small></td>
                            <td><?php echo intval($r['item_count']); ?> items • <b><?php echo number_format($r['total_kg'], 1); ?> Kg</b></td>
                            <td><b>₹<?php echo number_format($r['grand_total'], 2); ?></b></td>
                            <td><?php echo htmlspecialchars($r['followup_date'] ?: '—'); ?></td>
                            <td>
                                <span class="mc-badge <?php echo $cls; ?>"><?php echo htmlspecialchars($r['status']); ?></span>
                                <?php if (!empty($r['converted_schedule_ids'])): ?>
                                    <br><small style="color:var(--erp-green);">Order #<?php echo htmlspecialchars($r['converted_schedule_ids']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <a class="btn btn-xs btn-outline-info" target="_blank" href="<?php echo base_url('index.php/Sales/quotation_print/' . $r['id']); ?>">🖨 Print</a>
                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="showPage('Sales/quotation_add/<?php echo $r['id']; ?>')">Edit</button>
                                <?php if (empty($r['converted_schedule_ids']) && $r['status'] !== 'Lost'): ?>
                                    <button type="button" class="btn btn-xs btn-success" onclick="convertQtnOrder(<?php echo $r['id']; ?>, '<?php echo htmlspecialchars($r['quote_no']); ?>')">✅ Convert to Order</button>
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
function convertQtnOrder(id, qno) {
    var po = prompt('Enter Customer PO No for Quotation ' + qno + ' (or leave blank to use ' + qno + '):', qno);
    if (po === null) return;
    $.post('<?php echo base_url("index.php/Sales/quotation_convert_order"); ?>', { id: id, customer_po_no: po }, function(res) {
        if (res && res.status === 'success') {
            alert('✅ ' + res.message);
            showPage('Sales/quotation_list');
        } else {
            alert('⚠️ ' + (res ? res.message : 'Conversion failed'));
        }
    }, 'json');
}
</script>
