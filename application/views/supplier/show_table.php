<style>
.sl-tbl-wrap {
    overflow-x: auto;
    border: 1px solid #334155;
    border-radius: 4px;
    background: var(--erp-surface);
}
.sl-sec-bar {
    background: #0f172a; color: #f8fafc;
    font-size: 10.5px; font-weight: 800; letter-spacing: 0.3px; text-transform: uppercase;
    padding: 5px 9px; display: flex; justify-content: space-between; align-items: center;
}
.sl-tbl {
    width: 100%; border-collapse: collapse; font-size: 10.8px; color: var(--erp-text);
    margin: 0 !important; font-variant-numeric: tabular-nums; table-layout: auto;
}
.sl-tbl thead th {
    background: #e2e8f0 !important; color: #0f172a !important;
    border: 1px solid #94a3b8 !important; padding: 5px 6px !important;
    font-size: 9.8px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.25px;
    white-space: nowrap; line-height: 1.2; text-align: left;
}
[data-theme="dark"] .sl-tbl thead th {
    background: #1e293b !important; color: #f1f5f9 !important; border-color: #475569 !important;
}
.sl-tbl tbody td {
    border: 1px solid #cbd5e1 !important; padding: 4px 6px !important;
    vertical-align: top !important; line-height: 1.3; background: transparent !important;
    word-break: break-word;
}
[data-theme="dark"] .sl-tbl tbody td { border-color: #334155 !important; }
.sl-tbl tbody tr:nth-child(even) td { background: rgba(15, 23, 42, 0.025) !important; }
[data-theme="dark"] .sl-tbl tbody tr:nth-child(even) td { background: rgba(255, 255, 255, 0.025) !important; }
.sl-tbl tbody tr:hover td { background: rgba(2, 132, 199, 0.06) !important; }
.sl-tbl tbody tr.sl-banned td { color: #dc2626 !important; }
.sl-sub { font-size: 9.6px; color: #475569; line-height: 1.28; }
[data-theme="dark"] .sl-sub { color: #94a3b8; }
.sl-pill {
    display: inline-block; padding: 1px 5px; border-radius: 3px;
    font-size: 8.8px; font-weight: 800; letter-spacing: 0.2px; white-space: nowrap; vertical-align: middle;
}
.sl-pill-a { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
.sl-pill-d { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.sl-pill-p { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.sl-act-stack { display: flex; flex-direction: column; gap: 3px; align-items: stretch; min-width: 88px; }
.sl-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 3px;
    padding: 2.5px 6px; border-radius: 3px; font-size: 9.8px; font-weight: 700;
    text-decoration: none !important; white-space: nowrap; line-height: 1.25;
    background: #ffffff !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important;
    transition: all 0.12s ease; box-shadow: none !important;
}
[data-theme="dark"] .sl-btn {
    background: #1e293b !important; border-color: #475569 !important; color: #e2e8f0 !important;
}
.sl-btn-edit { border-color: #cbd5e1 !important; color: #b45309 !important; }
.sl-btn-edit:hover { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.sl-btn-rm { border-color: #cbd5e1 !important; color: #0369a1 !important; }
.sl-btn-rm:hover { background: #0284c7 !important; border-color: #0284c7 !important; color: #ffffff !important; }
.sl-btn-eval { border-color: #cbd5e1 !important; color: #15803d !important; }
.sl-btn-eval:hover { background: #16a34a !important; border-color: #16a34a !important; color: #ffffff !important; }
[data-theme="dark"] .sl-btn-edit { color: #fbbf24 !important; }
[data-theme="dark"] .sl-btn-rm   { color: #38bdf8 !important; }
[data-theme="dark"] .sl-btn-eval { color: #4ade80 !important; }
</style>

<div class="sl-tbl-wrap">
  <div class="sl-sec-bar">
    <span>Approved Supplier List</span>
    <span>Total: <?php echo isset($res2) && is_array($res2) ? count($res2) : 0; ?> Suppliers</span>
  </div>
  <table class="sl-tbl" id="printed_table">
    <thead>
      <tr>
          <th style="width:3%;text-align:center;">#</th>
          <th style="width:19%;">Supplier / Approved No.</th>
          <th style="width:11%;">Type / Category</th>
          <th style="width:20%;">Contact &amp; Persons</th>
          <th style="width:12%;">Location / Delivery</th>
          <th style="width:14%;">GST / PAN / MSME</th>
          <th style="width:11%;">Terms / Dispatch</th>
          <th style="width:10%;text-align:center;">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php
          $i = 1;
          foreach ($res2 as $r) {
              $st = isset($r['status']) ? $r['status'] : '';
              $p1 = implode(', ', array_filter(array($r['con_name1'] ?? '', $r['con_mob1'] ?? '', $r['con_email1'] ?? ''), 'strlen'));
              $p2 = implode(', ', array_filter(array($r['con_name2'] ?? '', $r['con_mob2'] ?? '', $r['con_email2'] ?? ''), 'strlen'));
      ?>
            <tr class="<?php echo ($st === 'Banned') ? 'sl-banned' : ''; ?>">
                <td style="text-align:center;font-weight:700;"><?php echo $i; ?></td>
                <td>
                  <div style="font-weight:800;font-size:11px;color:var(--erp-text-strong);">
                    <?php echo htmlspecialchars($r['name'] ?? ''); ?>
                    <?php if ($st === 'Active'): ?><span class="sl-pill sl-pill-a">Active</span><?php endif; ?>
                    <?php if ($st === 'Deactive'): ?><span class="sl-pill sl-pill-d">Off</span><?php endif; ?>
                    <?php if ($st === 'Pending'): ?><span class="sl-pill sl-pill-p">Pend</span><?php endif; ?>
                    <?php if ($st === 'Banned'): ?><span class="sl-pill sl-pill-d">Banned</span><?php endif; ?>
                  </div>
                  <div class="sl-sub">
                    <strong>ID:</strong> <?php echo intval($r['id'] ?? 0); ?>
                    <?php if (!empty($r['approved_no'])): ?> &bull; <strong>Appr:</strong> <?php echo htmlspecialchars($r['approved_no']); ?><?php endif; ?>
                  </div>
                </td>
                <td>
                  <div style="font-weight:700;"><?php echo htmlspecialchars($r['type'] ?? '-'); ?></div>
                  <?php if (!empty($r['product_type'])): ?>
                    <div class="sl-sub"><?php echo htmlspecialchars($r['product_type']); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($r['telphone'])): ?>
                    <div>&#9742; <a href="tel:<?php echo htmlspecialchars($r['telphone']); ?>"><?php echo htmlspecialchars($r['telphone']); ?></a></div>
                  <?php endif; ?>
                  <?php if (!empty($r['email'])): ?>
                    <div class="sl-sub">&#9993; <?php echo htmlspecialchars($r['email']); ?></div>
                  <?php endif; ?>
                  <?php if ($p1 !== ''): ?>
                    <div class="sl-sub"><strong>P1:</strong> <?php echo htmlspecialchars($p1); ?></div>
                  <?php endif; ?>
                  <?php if ($p2 !== ''): ?>
                    <div class="sl-sub"><strong>P2:</strong> <?php echo htmlspecialchars($p2); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <div style="font-weight:600;"><?php echo htmlspecialchars(implode(', ', array_filter(array($r['city'] ?? '', $r['state'] ?? ''), 'strlen')) ?: '-'); ?></div>
                  <?php if (!empty($r['del_place'])): ?>
                    <div class="sl-sub"><strong>Del:</strong> <?php echo htmlspecialchars($r['del_place']); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($r['gst_no'])): ?>
                    <div><strong>GST:</strong> <?php echo htmlspecialchars($r['gst_no']); ?><?php if (!empty($r['gst_type'])): ?> <span class="sl-sub">(<?php echo htmlspecialchars($r['gst_type']); ?>)</span><?php endif; ?></div>
                  <?php endif; ?>
                  <?php if (!empty($r['pan_no'])): ?>
                    <div class="sl-sub"><strong>PAN:</strong> <?php echo htmlspecialchars($r['pan_no']); ?></div>
                  <?php endif; ?>
                  <?php if (!empty($r['msme_no'])): ?>
                    <div class="sl-sub"><strong>MSME:</strong> <?php echo htmlspecialchars($r['msme_no']); ?></div>
                  <?php endif; ?>
                  <?php if (empty($r['gst_no']) && empty($r['pan_no']) && empty($r['msme_no'])): ?>
                    <span class="sl-sub">-</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($r['payment_terms'])): ?>
                    <div style="font-weight:600;"><?php echo htmlspecialchars($r['payment_terms']); ?></div>
                  <?php endif; ?>
                  <?php if (!empty($r['credit_days'])): ?>
                    <div class="sl-sub"><strong>Credit:</strong> <?php echo htmlspecialchars($r['credit_days']); ?> Days</div>
                  <?php endif; ?>
                  <?php if (!empty($r['mod_of_dis'])): ?>
                    <div class="sl-sub"><strong>Disp:</strong> <?php echo htmlspecialchars($r['mod_of_dis']); ?></div>
                  <?php endif; ?>
                </td>
                <td>
                  <div class="sl-act-stack">
                    <a href="<?php echo base_url('index.php/Welcome/home?Supplier/add/' . (isset($r['id']) ? intval($r['id']) : '')); ?>" target="_blank" class="sl-btn sl-btn-edit" title="Edit Supplier">
                      &#9998; Edit
                    </a>
                    <?php if (!empty($r['id'])): $sid_q = intval($r['id']); ?>
                    <a href="<?php echo base_url('index.php/Iso/qms_rm_purchase?supplier_id=' . $sid_q); ?>" target="_blank" class="sl-btn sl-btn-rm" title="RM Purchase Details (MCI-QMS-PUR-01)">
                      RM Purchase &#8599;
                    </a>
                    <a href="<?php echo base_url('index.php/Iso/qms_supplier_eval?supplier_id=' . $sid_q); ?>" target="_blank" class="sl-btn sl-btn-eval" title="Supplier Evaluation Form (MCI-QMS-FRM-07)">
                      Eval &#8599;
                    </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
      <?php
          $i++;
          }
      ?>
        </tbody>
    </table>
</div>
