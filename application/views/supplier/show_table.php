<?php
$sup_rows = (isset($res2) && is_array($res2)) ? $res2 : array();
$sup_tot = count($sup_rows);
$sup_act = 0; $sup_rm = 0; $sup_oth = 0;
foreach ($sup_rows as $sr) {
    if (($sr['status'] ?? '') === 'Active') $sup_act++;
    if (strtoupper(trim((string)($sr['product_type'] ?? ''))) === 'RM') $sup_rm++;
    else $sup_oth++;
}
?>
<div class="erp-kpi-strip">
    <div class="erp-kpi-card"><div class="ek-l">Total Suppliers</div><div class="ek-v"><?php echo $sup_tot; ?></div></div>
    <div class="erp-kpi-card green"><div class="ek-l">Active</div><div class="ek-v"><?php echo $sup_act; ?></div></div>
    <div class="erp-kpi-card accent"><div class="ek-l">RM Suppliers</div><div class="ek-v"><?php echo $sup_rm; ?></div></div>
    <div class="erp-kpi-card info"><div class="ek-l">Other / Service</div><div class="ek-v"><?php echo $sup_oth; ?></div></div>
</div>

<style>
.sl-act-wrap { display: flex; flex-wrap: wrap; gap: 4px; align-items: center; }
.sl-btn {
    display: inline-flex; align-items: center; gap: 3px;
    padding: 3px 8px; border-radius: 5px; font-size: 11px; font-weight: 700;
    text-decoration: none !important; white-space: nowrap; line-height: 1.3;
    background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong);
    color: var(--erp-text-strong) !important; transition: all 0.14s ease;
}
.sl-btn-edit { color: #b45309 !important; border-color: rgba(217,119,6,0.45); background: rgba(217,119,6,0.08); }
.sl-btn-edit:hover { background: #e37209; border-color: #e37209; color: #fff !important; }
.sl-btn-rm { color: #0369a1 !important; border-color: rgba(2,132,199,0.45); background: rgba(2,132,199,0.08); }
.sl-btn-rm:hover { background: #0284c7; border-color: #0284c7; color: #fff !important; }
.sl-btn-eval { color: #15803d !important; border-color: rgba(22,163,74,0.45); background: rgba(22,163,74,0.08); }
.sl-btn-eval:hover { background: #16a34a; border-color: #16a34a; color: #fff !important; }
[data-theme="dark"] .sl-btn-edit { color: #fbbf24 !important; }
[data-theme="dark"] .sl-btn-rm   { color: #38bdf8 !important; }
[data-theme="dark"] .sl-btn-eval { color: #4ade80 !important; }
</style>

<div class="table-responsive">
  <table class="table table-bordered table-striped table-sm" id="printed_table" style="font-size:12px; width:100%;">
    <thead style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;">
      <tr>
          <th style="width:4%;">#</th>
          <th style="width:18%;">Name / Approved No.</th>
          <th style="width:11%;">Type / Category</th>
          <th style="width:20%;">Contact &amp; Persons</th>
          <th style="width:12%;">Location / Delivery</th>
          <th style="width:14%;">GST / PAN / MSME</th>
          <th style="width:11%;">Payment / Dispatch</th>
          <th style="width:10%;">Option</th>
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
            <tr <?php if ($st === 'Banned') { ?>style="color:red"<?php } ?>>
                <td style="white-space:nowrap;">
                  <?php echo $i; ?>.
                  <?php if ($st === 'Active'): ?><span class="badge badge-success">A</span><?php endif; ?>
                  <?php if ($st === 'Deactive'): ?><span class="badge badge-danger">D</span><?php endif; ?>
                  <?php if ($st === 'Pending'): ?><span class="badge badge-warning">P</span><?php endif; ?>
                  <?php if ($st === 'Banned'): ?><span class="badge badge-danger">Banned</span><?php endif; ?>
                </td>
                <td>
                  <strong><?php echo htmlspecialchars($r['name'] ?? ''); ?></strong>
                  <br><small class="text-muted">ID: <?php echo intval($r['id'] ?? 0); ?><?php if (!empty($r['approved_no'])) echo ' &bull; Appr: ' . htmlspecialchars($r['approved_no']); ?></small>
                </td>
                <td>
                  <?php echo htmlspecialchars($r['type'] ?? '-'); ?>
                  <?php if (!empty($r['product_type'])): ?><br><small class="text-muted"><?php echo htmlspecialchars($r['product_type']); ?></small><?php endif; ?>
                </td>
                <td style="word-break:break-word;">
                  <?php if (!empty($r['telphone'])): ?><a href="tel:<?php echo htmlspecialchars($r['telphone']); ?>"><?php echo htmlspecialchars($r['telphone']); ?></a><br><?php endif; ?>
                  <?php if (!empty($r['email'])): ?><small><?php echo htmlspecialchars($r['email']); ?></small><br><?php endif; ?>
                  <?php if ($p1 !== ''): ?><small><strong>P1:</strong> <?php echo htmlspecialchars($p1); ?></small><br><?php endif; ?>
                  <?php if ($p2 !== ''): ?><small><strong>P2:</strong> <?php echo htmlspecialchars($p2); ?></small><?php endif; ?>
                </td>
                <td>
                  <?php echo htmlspecialchars(implode(', ', array_filter(array($r['city'] ?? '', $r['state'] ?? ''), 'strlen')) ?: '-'); ?>
                  <?php if (!empty($r['del_place'])): ?><br><small class="text-muted">Del: <?php echo htmlspecialchars($r['del_place']); ?></small><?php endif; ?>
                </td>
                <td style="word-break:break-word;">
                  <?php if (!empty($r['gst_type'])) echo '<small>' . htmlspecialchars($r['gst_type']) . '</small><br>'; ?>
                  <?php if (!empty($r['gst_no'])) echo htmlspecialchars($r['gst_no']) . '<br>'; ?>
                  <?php if (!empty($r['pan_no'])) echo '<small>PAN: ' . htmlspecialchars($r['pan_no']) . '</small><br>'; ?>
                  <?php if (!empty($r['msme_no'])) echo '<small>MSME: ' . htmlspecialchars($r['msme_no']) . '</small>'; ?>
                </td>
                <td>
                  <?php if (!empty($r['payment_terms'])) echo htmlspecialchars($r['payment_terms']) . '<br>'; ?>
                  <?php if (!empty($r['credit_days'])) echo '<small>' . htmlspecialchars($r['credit_days']) . ' Days</small><br>'; ?>
                  <?php if (!empty($r['mod_of_dis'])) echo '<small>' . htmlspecialchars($r['mod_of_dis']) . '</small>'; ?>
                </td>
                <td>
                  <div class="sl-act-wrap">
                    <a href="<?php echo base_url('index.php/Welcome/home?Supplier/add/' . (isset($r['id']) ? intval($r['id']) : '')); ?>" target="_blank" class="sl-btn sl-btn-edit" title="Edit Supplier">
                      <i class="nav-icon i-Pen-2"></i> Edit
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
