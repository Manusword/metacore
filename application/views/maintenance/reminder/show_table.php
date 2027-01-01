<div class="table-responsive">
   <table class="table table-bordered table-sm" id="printed_table" style="color:var(--erp-text); background:var(--erp-surface);">
        <thead style="background:var(--erp-thead-bg); color:var(--erp-text-strong);">
            <tr>
                <th>#</th>
                <th>1st Event Date</th>
                <th>From</th>
                <th>Task</th>
                <th>Priority</th>
                <th>Dept</th>
                <th>M/C No</th>
                <th>Status</th>
                <th>Next Event Date</th>
                <th>Repeat</th>
                <th>Visible To</th>
                <th>Remarks</th>
                <th>Edit</th>
            </tr>
        </thead>
        <tbody>
        <?php
        $i = 1;
        $today_ymd = date('Y-m-d');
        foreach (($res2 ?? array()) as $r) {
            $event_date = !empty($r['event_date']) ? $this->Base->change_date_dmy($r['event_date']) : '';
            $next_raw   = $r['next_event_date'] ?? '';
            $next_event_date = !empty($next_raw) ? $this->Base->change_date_dmy($next_raw) : '';
            $st = $r['status'] ?? '';
            $is_ovd = ($st !== 'Completed' && $st !== 'Canceled' && !empty($next_raw) && $next_raw !== '0000-00-00' && $next_raw < $today_ymd);
            $row_bg = $is_ovd ? 'background:rgba(239,68,68,0.10); border-left:3px solid #ef4444;' : '';
        ?>
            <tr style="<?php echo $row_bg; ?>">
                <td><?php echo $i++; ?>.</td>
                <td><?php echo htmlspecialchars($event_date); ?></td>
                <td>
                    <?php if (($r['location'] ?? '') === 'Customer'): ?>
                        <strong style="color:var(--erp-cyan);"><?php echo htmlspecialchars($r['cname'] ?? ''); ?></strong>
                    <?php else: ?>
                        <?php echo htmlspecialchars($r['location'] ?? ''); ?>
                    <?php endif; ?>
                </td>
                <td>
                    <strong><?php echo htmlspecialchars($r['task'] ?? ''); ?></strong>
                    <?php if ($is_ovd): ?>
                        <span class="badge badge-danger" style="margin-left:4px;">⚠ Overdue</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php $pr = $r['priority'] ?? ''; ?>
                    <?php if ($pr === 'Low'): ?><span class="badge badge-info">Low</span><?php endif; ?>
                    <?php if ($pr === 'Medium'): ?><span class="badge badge-warning">Medium</span><?php endif; ?>
                    <?php if ($pr === 'High' || $pr === 'Urgent'): ?><span class="badge badge-danger"><?php echo htmlspecialchars($pr); ?></span><?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($r['dname'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($r['mname'] ?? ''); ?></td>
                <td>
                    <?php if ($st === 'Completed'): ?><span class="badge badge-success">Completed</span><?php endif; ?>
                    <?php if ($st === 'Pending'): ?><span class="badge badge-info">Pending</span><?php endif; ?>
                    <?php if ($st === 'Under Process'): ?><span class="badge badge-warning">Under Process</span><?php endif; ?>
                    <?php if ($st === 'Canceled'): ?><span class="badge badge-secondary">Canceled</span><?php endif; ?>
                </td>
                <td style="font-weight:700; color:<?php echo $is_ovd ? 'var(--erp-red)' : 'var(--erp-cyan)'; ?>;"><?php echo htmlspecialchars($next_event_date); ?></td>
                <td><?php echo htmlspecialchars($r['repeat_status'] ?? ''); ?></td>
                <td><?php echo (($r['show_to'] ?? '') === 'Everyone') ? 'Everyone' : 'Me'; ?></td>
                <td><?php echo htmlspecialchars($r['remarks'] ?? ''); ?></td>
                <td>
                    <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_reminder/' . intval($r['reminder_id'] ?? 0)); ?>" class="btn btn-sm btn-warning">
                        <i class="nav-icon i-Pen-2"></i>
                    </a>
                </td>
            </tr>
        <?php } ?>
        </tbody>
    </table>
</div>
