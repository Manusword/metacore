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
    padding: 4px 8px; display: flex; justify-content: space-between; align-items: center;
}
.sl-tbl {
    width: 100%; border-collapse: collapse; font-size: 10.8px; color: var(--erp-text);
    margin: 0 !important; font-variant-numeric: tabular-nums;
}
.sl-tbl thead th {
    background: #e2e8f0 !important; color: #0f172a !important;
    border: 1px solid #94a3b8 !important; padding: 4px 6px !important;
    font-size: 9.8px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.25px;
    white-space: nowrap; line-height: 1.2;
}
[data-theme="dark"] .sl-tbl thead th {
    background: #1e293b !important; color: #f1f5f9 !important; border-color: #475569 !important;
}
.sl-tbl tbody td {
    border: 1px solid #cbd5e1 !important; padding: 3px 6px !important;
    vertical-align: middle !important; line-height: 1.25; background: transparent !important;
}
[data-theme="dark"] .sl-tbl tbody td { border-color: #334155 !important; }
.sl-tbl tbody tr:nth-child(even) td { background: rgba(15, 23, 42, 0.03) !important; }
[data-theme="dark"] .sl-tbl tbody tr:nth-child(even) td { background: rgba(255, 255, 255, 0.025) !important; }
.sl-tbl tbody tr:hover td { background: rgba(2, 132, 199, 0.08) !important; }
.sl-tbl tbody tr.sl-banned td { color: #dc2626 !important; }
.sl-pill {
    display: inline-block; padding: 1px 5px; border-radius: 3px;
    font-size: 9px; font-weight: 800; letter-spacing: 0.2px; white-space: nowrap;
}
.sl-pill-a { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
.sl-pill-d { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
.sl-pill-p { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.sl-btn {
    display: inline-flex; align-items: center; gap: 3px;
    padding: 2px 6px; border-radius: 3px; font-size: 9.8px; font-weight: 700;
    text-decoration: none !important; white-space: nowrap; line-height: 1.25;
    border: 1px solid #cbd5e1; background: #f8fafc; color: #0f172a !important;
    transition: all 0.12s ease;
}
[data-theme="dark"] .sl-btn { background: #1e293b; border-color: #475569; color: #e2e8f0 !important; }
.sl-btn-edit { border-color: #d97706; color: #b45309 !important; background: #fffbeb; }
.sl-btn-edit:hover { background: #d97706; color: #ffffff !important; }
.sl-btn-rm { border-color: #0284c7; color: #0369a1 !important; background: #f0f9ff; }
.sl-btn-rm:hover { background: #0284c7; color: #ffffff !important; }
.sl-btn-eval { border-color: #16a34a; color: #15803d !important; background: #f0fdf4; }
.sl-btn-eval:hover { background: #16a34a; color: #ffffff !important; }
[data-theme="dark"] .sl-btn-edit { background: rgba(217,119,6,0.16); color: #fbbf24 !important; }
[data-theme="dark"] .sl-btn-rm   { background: rgba(2,132,199,0.16); color: #38bdf8 !important; }
[data-theme="dark"] .sl-btn-eval { background: rgba(22,163,74,0.16); color: #4ade80 !important; }
</style>

<div class="sl-tbl-wrap">
  <div class="sl-sec-bar">
    <span>Approved Supplier List (Compact View)</span>
    <span>Total: <?php echo isset($res2) && is_array($res2) ? count($res2) : 0; ?> Suppliers</span>
  </div>
  <table class="sl-tbl" id="printed_table">
    <thead>
      <tr>
          <th>#</th>
          <th>Name</th>
          <th>Approved No.</th>
          <th>Type</th>
          <th>Product Type</th>
          <th>Telephone</th>
          <th>Email</th>
          <th>Person 1</th>
          <th>Person 2</th>
          <th>City</th>
          <th>State</th>
          <th>GST Type / No.</th>
          <th>PAN / MSME</th>
          <th>Payment / Credit</th>
          <th>Place Of Delivery</th>
          <th>Mode Of Dispatch</th>
          <th>ID</th>
          <th>Action</th>
      </tr>
    </thead>
    <tbody>
      <?php
          $i = 1;
          foreach ($res2 as $r) {
              $st = isset($r['status']) ? $r['status'] : '';
      ?>
            <tr class="<?php echo ($st === 'Banned') ? 'sl-banned' : ''; ?>">
                <td style="white-space:nowrap;">
                  <?php echo $i; ?>.
                  <?php if ($st === 'Active'): ?><span class="sl-pill sl-pill-a">A</span><?php endif; ?>
                  <?php if ($st === 'Deactive'): ?><span class="sl-pill sl-pill-d">D</span><?php endif; ?>
                  <?php if ($st === 'Pending'): ?><span class="sl-pill sl-pill-p">P</span><?php endif; ?>
                  <?php if ($st === 'Banned'): ?><span class="sl-pill sl-pill-d">Banned</span><?php endif; ?>
                </td>
                <td style="font-weight:700;"><?php if (isset($r['name'])) echo htmlspecialchars($r['name']); ?></td>
                <td><?php if (!empty($r['approved_no'])) echo htmlspecialchars($r['approved_no']); ?></td>
                <td><?php if (isset($r['type'])) echo htmlspecialchars($r['type']); ?></td>
                <td><?php if (isset($r['product_type'])) echo htmlspecialchars($r['product_type']); ?></td>
                <td style="white-space:nowrap;"><?php if (!empty($r['telphone'])): ?><a href="tel:<?php echo htmlspecialchars($r['telphone']); ?>"><?php echo htmlspecialchars($r['telphone']); ?></a><?php endif; ?></td>
                <td><?php if (isset($r['email'])) echo htmlspecialchars($r['email']); ?></td>
                <td>
                  <?php
                    $p1 = array_filter(array($r['con_name1'] ?? '', $r['con_mob1'] ?? '', $r['con_email1'] ?? ''), 'strlen');
                    echo htmlspecialchars(implode(', ', $p1));
                  ?>
                </td>
                <td>
                  <?php
                    $p2 = array_filter(array($r['con_name2'] ?? '', $r['con_mob2'] ?? '', $r['con_email2'] ?? ''), 'strlen');
                    echo htmlspecialchars(implode(', ', $p2));
                  ?>
                </td>
                <td><?php if (isset($r['city'])) echo htmlspecialchars($r['city']); ?></td>
                <td><?php if (isset($r['state'])) echo htmlspecialchars($r['state']); ?></td>
                <td>
                  <?php if (!empty($r['gst_type'])) echo '<small style="opacity:0.75;">' . htmlspecialchars($r['gst_type']) . '</small><br>'; ?>
                  <?php if (isset($r['gst_no'])) echo htmlspecialchars($r['gst_no']); ?>
                </td>
                <td>
                  <?php if (!empty($r['pan_no'])) echo 'PAN: ' . htmlspecialchars($r['pan_no']) . '<br>'; ?>
                  <?php if (!empty($r['msme_no'])) echo 'MSME: ' . htmlspecialchars($r['msme_no']); ?>
                </td>
                <td>
                  <?php if (isset($r['payment_terms'])) echo htmlspecialchars($r['payment_terms']); ?>
                  <?php if (!empty($r['credit_days'])) echo '<br><small style="opacity:0.75;">' . htmlspecialchars($r['credit_days']) . ' Days</small>'; ?>
                </td>
                <td><?php if (isset($r['del_place'])) echo htmlspecialchars($r['del_place']); ?></td>
                <td><?php if (isset($r['mod_of_dis'])) echo htmlspecialchars($r['mod_of_dis']); ?></td>
                <td style="text-align:center;"><?php if (isset($r['id'])) echo intval($r['id']); ?></td>
                <td style="white-space:nowrap;">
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
                </td>
              </tr>
      <?php
          $i++;
          }
      ?>
        </tbody>
    </table>
</div>
