<?php // Views: account/audit_log.php ?>
<div class="breadcrumb">
    <h1>Audit Trail Log</h1>
    <ul>
        <li><a href="#">Account</a></li>
        <li>Audit Trail</li>
    </ul>
</div>
<div class="separator-breadcrumb border-top"></div>

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-body">
                <div class="card-title d-flex justify-content-between align-items-center">
                    <span>Accounting Audit Trail <span class="badge badge-secondary"><?= count($logs) ?> records</span></span>
                    <button class="btn btn-success btn-sm" onclick="fun_export_xls()">Export Excel</button>
                </div>
                <div class="alert alert-info py-2" style="font-size: 13px;">
                    <i class="i-Information"></i>
                    This log records all <strong>Create, Update, Cancel and Delete</strong> actions on accounting vouchers, including the user, IP address, and before/after data.
                </div>
                <div class="table-responsive">
                    <table class="table table-hover table-striped table-sm" id="tbl_audit">
                        <thead>
                            <tr style="background-color: #34425A; color: white; font-size: 12px;">
                                <th>#</th>
                                <th>Timestamp</th>
                                <th>User</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Record ID</th>
                                <th>IP Address</th>
                                <th>Changed From → To</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($logs)): ?>
                                <?php $i = 1; foreach ($logs as $log): ?>
                                <?php
                                    $action_colors = [
                                        'INSERT' => 'success',
                                        'UPDATE' => 'warning',
                                        'DELETE' => 'danger',
                                        'CANCEL' => 'secondary'
                                    ];
                                    $ac = isset($action_colors[$log['action']]) ? $action_colors[$log['action']] : 'dark';
                                    $old = $log['old_data'] ? json_decode($log['old_data'], true) : null;
                                    $new = $log['new_data'] ? json_decode($log['new_data'], true) : null;
                                ?>
                                <tr>
                                    <td><?= $i++ ?></td>
                                    <td style="white-space: nowrap; font-size: 11px;"><?= date('d-m-Y H:i:s', strtotime($log['timestamp'])) ?></td>
                                    <td>
                                        <?php if (!empty($log['first_name'])): ?>
                                            <?= $log['first_name'] . ' ' . $log['last_name'] ?>
                                        <?php else: ?>
                                            <span class="text-muted">System/User #<?= $log['user_id'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-<?= $ac ?>"><?= $log['action'] ?></span></td>
                                    <td><code style="font-size: 11px;"><?= $log['table_name'] ?></code></td>
                                    <td><strong>#<?= $log['record_id'] ?></strong></td>
                                    <td style="font-size: 11px;"><?= $log['ip_address'] ?></td>
                                    <td style="font-size: 11px; max-width: 350px;">
                                        <?php if ($old && $new): ?>
                                            <details>
                                                <summary style="cursor: pointer; color: #1565c0;">View Changes</summary>
                                                <div style="padding: 6px; background: #f5f5f5; border-radius: 4px; margin-top: 4px;">
                                                    <?php
                                                    $compare_keys = ['date','narration','total_amount','voucher_no','type'];
                                                    foreach ($compare_keys as $k) {
                                                        if (isset($old[$k]) || isset($new[$k])) {
                                                            $ov = isset($old[$k]) ? $old[$k] : '—';
                                                            $nv = isset($new[$k]) ? $new[$k] : '—';
                                                            if ($ov != $nv) {
                                                                echo "<div><strong>$k:</strong> <span style='color:red;'>$ov</span> → <span style='color:green;'>$nv</span></div>";
                                                            }
                                                        }
                                                    }
                                                    ?>
                                                </div>
                                            </details>
                                        <?php elseif ($new): ?>
                                            <span class="text-success" style="font-size: 11px;">New record created</span>
                                        <?php elseif ($old): ?>
                                            <details>
                                                <summary style="cursor: pointer; color: #c62828;">Deleted Data</summary>
                                                <div style="padding: 6px; background: #fce4ec; border-radius: 4px; font-size: 10px; margin-top: 4px;">
                                                    Voucher: <?= $old['voucher_no'] ?? '—' ?>, Date: <?= $old['date'] ?? '—' ?>, Amount: <?= $old['total_amount'] ?? '—' ?>
                                                </div>
                                            </details>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="8" class="text-center">No audit log entries found.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function fun_export_xls() {
    var table = document.getElementById('tbl_audit');
    var wb = XLSX.utils.table_to_book(table, { sheet: "AuditLog" });
    XLSX.writeFile(wb, 'audit_trail.xlsx');
}
</script>
