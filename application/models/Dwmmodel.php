<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dwmmodel extends CI_Model
{
    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function ensure_tables()
    {
        if (!$this->db->table_exists('erp_dwm_tasks')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_dwm_tasks` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `title` VARCHAR(180) NOT NULL,
                    `dept` VARCHAR(60) NOT NULL DEFAULT 'General',
                    `route` VARCHAR(120) NOT NULL DEFAULT '',
                    `frequency` VARCHAR(20) NOT NULL DEFAULT 'Daily',
                    `due_day` TINYINT(2) NOT NULL DEFAULT 1,
                    `time_slot` VARCHAR(40) NOT NULL DEFAULT 'Morning',
                    `sort_order` INT(11) NOT NULL DEFAULT 10,
                    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_dwm_cid` (`company_id`, `is_active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$this->db->table_exists('erp_dwm_logs')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_dwm_logs` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `task_id` INT(11) NOT NULL,
                    `period_key` VARCHAR(20) NOT NULL,
                    `scheduled_date` DATE NOT NULL,
                    `completed_at` DATETIME NULL,
                    `completed_by` VARCHAR(80) NOT NULL DEFAULT '',
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_dwm_log` (`company_id`, `task_id`, `period_key`),
                    KEY `idx_dwm_task` (`task_id`, `period_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        // Seed default solo-owner Wire Rope & Strand DWM + ISO checklist once per company
        $cid = $this->cid();
        $cnt = intval($this->db->where('company_id', $cid)->count_all_results('erp_dwm_tasks'));
        if ($cnt === 0) {
            $defaults = array(
                // Daily (Morning -> Shift End)
                array('Morning Alerts & Owner AI Check',                     'Dashboard',   'Ownerai/index',                 'Daily',   1, '09:00 AM',  10),
                array('Mark Workers Attendance',                             'HR',          'Attendance',                    'Daily',   1, '09:10 AM',  20),
                array('Main Energy Meter Reading',                           'Maintenance', 'Maintenance/add_meter_reading', 'Daily',   1, '09:15 AM',  30),
                array('Shop Floor Round: 5S, Housekeeping & Breakdown',      'Maintenance', 'Iso/shopfloor_5s',              'Daily',   1, '09:30 AM',  35),
                array('All-Machine Daily Check (M/C + CLIT + Line Audit)',   'ISO / Maint', 'Iso/daily_shopfloor_entry',     'Daily',   1, '09:45 AM',  38),
                array('Today Dispatch Plan & Pending RM/Lab Reports Check',  'Dispatch/QC', 'Dispatch/schedule_list',        'Daily',   1, '10:00 AM',  40),
                array('Incoming Wire Coil Tagging & FIFO Check (GI/SS)',     'Store',       'Store/raw_material_stock',      'Daily',   1, '11:00 AM',  45),
                array('Daily Production Entry / Bot Photo (MCI-PROD-DPE-05)','Production',  'Production/rope_pro_add',       'Daily',   1, 'Shift End', 50),
                array('Spool QC Inspection / Bot Photo (MCI-QC-SPT-04)',     'QC',          'Qc/long_test_add',              'Daily',   1, 'Shift End', 55),
                array('Scrap & Daily Cash / Expense Vouchers',               'Account',     'account/voucher/index',         'Daily',   1, '06:30 PM',  60),
                // Weekly (Wed=3, Sat=6)
                array('Weekly 5S & Fire Safety Equipment Check',             'ISO / Safety','Iso/shopfloor_5s',              'Weekly',  3, 'Every Wed', 70),
                array('Air Compressor & Critical M/C Weekly PM / TPM',       'Maintenance', 'Plantops/pm_calibration',       'Weekly',  3, 'Every Wed', 75),
                array('Data Health & Missing ERP Gaps Audit',                'Dashboard',   'Datahealth/index',              'Weekly',  6, 'Every Sat', 80),
                array('Red Bin Analysis & Rejection PPM Review',             'QC',          'Redbin/index',                  'Weekly',  6, 'Every Sat', 90),
                // Monthly
                array('Monthly Salary Generation & Payroll',                 'HR',          'Reports',                       'Monthly', 1, 'Day 1',     95),
                array('Factory License, NOC & AMC Renewal Check',            'Compliance',  'Governance/system_hub',         'Monthly', 1, 'Day 1',     98),
                array('Physical Stock Audit & FIFO Age Check',               'Store',       'Plantops/qr_audit',             'Monthly', 1, 'Day 1',    100),
                array('Calibration & MSA Register Review (MCI-QMS-F-09)',    'QC / ISO',    'Iso/calibration',               'Monthly', 1, 'Day 1',    110),
                array('MTBF / MTTR Analysis & Critical Spare Parts Review',  'Maintenance', 'Iso/machine_reliability',       'Monthly', 3, 'Day 3',    115),
                array('GST Hub, Bank Recon (BRS) & Party Ageing',            'Account',     'Commercial/gst_hub',            'Monthly', 5, 'Day 5',    120),
                array('Supplier Scorecard & Customer Feedback (ISO)',        'ISO / Sales', 'Iso/supplier_scorecard',        'Monthly', 5, 'Day 5',    125),
                array('ISO MRM, Internal Audit & Quality Objectives Review', 'ISO 9001',    'Iso/audits',                    'Monthly', 7, 'Day 7',    130),
                array('Employee Training & Competence Record (MCI-QMS-F-16)','HR / ISO',    'Iso/feedback_training',         'Monthly',10, 'Day 10',   135),
                array('Print Next Month CLIT & Machine Check Sheets',        'ISO / Maint', 'Iso/qms_clit_sheet',            'Monthly',28, 'Day 28',   140),
            );
            foreach ($defaults as $d) {
                $this->db->insert('erp_dwm_tasks', array(
                    'company_id' => $cid,
                    'title'      => $d[0],
                    'dept'       => $d[1],
                    'route'      => $d[2],
                    'frequency'  => $d[3],
                    'due_day'    => $d[4],
                    'time_slot'  => $d[5],
                    'sort_order' => $d[6],
                    'is_active'  => 1,
                ));
            }
        } else {
            // Upgrade existing Daily CLIT + Line Audit tasks into the unified Date-Wise All-Machine Daily Check entry
            $has_unified = intval($this->db->where('company_id', $cid)->where('route', 'Iso/daily_shopfloor_entry')->count_all_results('erp_dwm_tasks'));
            if ($has_unified === 0) {
                $clit_row = $this->db->where('company_id', $cid)->where('frequency', 'Daily')->where('route', 'Iso/qms_clit_sheet')->get('erp_dwm_tasks')->row_array();
                if (!empty($clit_row)) {
                    $this->db->where('id', intval($clit_row['id']))->update('erp_dwm_tasks', array(
                        'title' => 'All-Machine Daily Check (M/C + CLIT + Line Audit)',
                        'dept'  => 'ISO / Maint',
                        'route' => 'Iso/daily_shopfloor_entry',
                    ));
                } else {
                    $this->db->insert('erp_dwm_tasks', array(
                        'company_id' => $cid,
                        'title'      => 'All-Machine Daily Check (M/C + CLIT + Line Audit)',
                        'dept'       => 'ISO / Maint',
                        'route'      => 'Iso/daily_shopfloor_entry',
                        'frequency'  => 'Daily',
                        'due_day'    => 1,
                        'time_slot'  => '09:45 AM',
                        'sort_order' => 38,
                        'is_active'  => 1,
                    ));
                }
                // Deactivate separate Daily Line Audit row so DWM doesn't show duplicate daily machine check rows
                $this->db->where('company_id', $cid)->where('frequency', 'Daily')->where('route', 'Iso/qms_daily_line_audit')
                         ->update('erp_dwm_tasks', array('is_active' => 0));
            }
        }
    }

    /**
     * Builds today's deduplicated DWM checklist:
     * - Daily tasks appear once every day (if missed yesterday, shows subtle note, never duplicated).
     * - Weekly tasks appear once a week on/after due_day (1=Mon..7=Sun). If unchecked, carries forward
     *   to next days until checked; if next week arrives before checked, still shows ONLY ONCE.
     * - Monthly tasks appear once a month on/after due_day (1..28). Same carry-forward + single-row rule.
     */
    public function get_today_checklist($today = null)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        if (!$today || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $today)) {
            $today = date('Y-m-d');
        }
        $today_ts = strtotime($today);
        $yesterday = date('Y-m-d', strtotime('-1 day', $today_ts));

        $tasks = $this->db->query("
            SELECT * FROM erp_dwm_tasks
            WHERE company_id = ? AND is_active = 1
            ORDER BY FIELD(frequency, 'Daily', 'Weekly', 'Monthly'), sort_order ASC, id ASC
        ", array($cid))->result_array();

        // Preload recent logs (last 45 days) in 1 query for speed
        $cutoff = date('Y-m-d', strtotime('-45 days', $today_ts));
        $logs_raw = $this->db->query("
            SELECT task_id, period_key, scheduled_date, completed_at, completed_by
            FROM erp_dwm_logs
            WHERE company_id = ? AND scheduled_date >= ?
        ", array($cid, $cutoff))->result_array();

        $log_map = array();
        foreach ($logs_raw as $l) {
            $log_map[intval($l['task_id']) . '|' . $l['period_key']] = $l;
        }

        $items = array();
        $pending = 0;
        $done = 0;

        foreach ($tasks as $t) {
            $tid   = intval($t['id']);
            $freq  = $t['frequency'];
            $dday  = intval($t['due_day']);
            $created_date = substr((string)$t['created_at'], 0, 10);

            $period_key = '';
            $sched_date = '';
            $carry_note = '';
            $is_carried = false;

            if ($freq === 'Daily') {
                $period_key = $today;
                $sched_date = $today;
                // Subtle indicator if missed yesterday (never creates a 2nd row!)
                if ($created_date !== '' && $created_date <= $yesterday) {
                    $ylog = $log_map[$tid . '|' . $yesterday] ?? null;
                    if (empty($ylog) || empty($ylog['completed_at'])) {
                        $carry_note = 'Missed yesterday';
                    }
                }
            } elseif ($freq === 'Weekly') {
                $dday = max(1, min(7, $dday ?: 6));
                $dow  = intval(date('N', $today_ts)); // 1=Mon .. 7=Sun
                $mon_ts = strtotime('-' . ($dow - 1) . ' days', $today_ts);
                $this_due_ts = strtotime('+' . ($dday - 1) . ' days', $mon_ts);
                $this_due = date('Y-m-d', $this_due_ts);
                $this_pk  = date('o-\WW', $this_due_ts);

                if ($today >= $this_due) {
                    $log = $log_map[$tid . '|' . $this_pk] ?? null;
                    if (!empty($log['completed_at']) && substr($log['completed_at'], 0, 10) < $today) {
                        continue; // Already completed earlier this week
                    }
                    $period_key = $this_pk;
                    $sched_date = $this_due;
                    if (empty($log['completed_at']) && $today > $this_due) {
                        $is_carried = true;
                        $carry_note = 'Pending since ' . date('D, d M', $this_due_ts);
                    }
                } else {
                    // This week's day hasn't arrived yet — check if last week's task is still unchecked
                    $prev_due_ts = strtotime('-7 days', $this_due_ts);
                    $prev_due = date('Y-m-d', $prev_due_ts);
                    if ($created_date !== '' && $created_date > $prev_due) {
                        continue; // Task didn't exist last week
                    }
                    $prev_pk = date('o-\WW', $prev_due_ts);
                    $plog = $log_map[$tid . '|' . $prev_pk] ?? null;
                    if (!empty($plog['completed_at']) && substr($plog['completed_at'], 0, 10) < $today) {
                        continue; // Completed earlier
                    }
                    $period_key = $prev_pk;
                    $sched_date = $prev_due;
                    if (empty($plog['completed_at'])) {
                        $is_carried = true;
                        $carry_note = 'Carried from ' . date('D, d M', $prev_due_ts);
                    }
                }
            } elseif ($freq === 'Monthly') {
                $dday = max(1, min(28, $dday ?: 1));
                $days_in_m = intval(date('t', $today_ts));
                $this_due = date('Y-m-', $today_ts) . str_pad((string)min($dday, $days_in_m), 2, '0', STR_PAD_LEFT);
                $this_pk  = date('Y-m', $today_ts);

                if ($today >= $this_due) {
                    $log = $log_map[$tid . '|' . $this_pk] ?? null;
                    if (!empty($log['completed_at']) && substr($log['completed_at'], 0, 10) < $today) {
                        continue; // Already completed earlier this month
                    }
                    $period_key = $this_pk;
                    $sched_date = $this_due;
                    if (empty($log['completed_at']) && $today > $this_due) {
                        $is_carried = true;
                        $carry_note = 'Pending since ' . date('d M', strtotime($this_due));
                    }
                } else {
                    // Check previous month carry-forward
                    $prev_m_ts = strtotime('first day of last month', $today_ts);
                    $days_prev = intval(date('t', $prev_m_ts));
                    $prev_due  = date('Y-m-', $prev_m_ts) . str_pad((string)min($dday, $days_prev), 2, '0', STR_PAD_LEFT);
                    if ($created_date !== '' && $created_date > $prev_due) {
                        continue;
                    }
                    $prev_pk = date('Y-m', $prev_m_ts);
                    $plog = $log_map[$tid . '|' . $prev_pk] ?? null;
                    if (!empty($plog['completed_at']) && substr($plog['completed_at'], 0, 10) < $today) {
                        continue;
                    }
                    $period_key = $prev_pk;
                    $sched_date = $prev_due;
                    if (empty($plog['completed_at'])) {
                        $is_carried = true;
                        $carry_note = 'Carried from ' . date('d M', strtotime($prev_due));
                    }
                }
            } else {
                continue;
            }

            $cur_log = $log_map[$tid . '|' . $period_key] ?? null;
            $is_done = (!empty($cur_log) && !empty($cur_log['completed_at']));
            if ($is_done) $done++; else $pending++;

            $items[] = array(
                'task_id'        => $tid,
                'title'          => $t['title'],
                'dept'           => $t['dept'],
                'route'          => $t['route'],
                'frequency'      => $freq,
                'due_day'        => $dday,
                'time_slot'      => $t['time_slot'],
                'period_key'     => $period_key,
                'scheduled_date' => $sched_date,
                'is_done'        => $is_done,
                'completed_at'   => $is_done ? date('h:i A', strtotime($cur_log['completed_at'])) : '',
                'is_carried'     => $is_carried,
                'carry_note'     => $carry_note,
            );
        }

        return array(
            'today'       => $today,
            'today_label' => date('D, d M Y', $today_ts),
            'items'       => $items,
            'pending_cnt' => $pending,
            'done_cnt'    => $done,
            'total_cnt'   => count($items),
        );
    }

    public function toggle_item($task_id, $period_key, $scheduled_date, $checked)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $tid = intval($task_id);
        $pk  = trim((string)$period_key);
        $sd  = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$scheduled_date) ? $scheduled_date : date('Y-m-d');
        if ($tid <= 0 || $pk === '') return array('ok' => false, 'message' => 'Invalid task.');

        if (intval($checked) === 1) {
            $user = trim((string)($this->session->userdata('login_username') ?: 'Owner'));
            $now  = date('Y-m-d H:i:s');
            $this->db->query("
                INSERT INTO erp_dwm_logs (company_id, task_id, period_key, scheduled_date, completed_at, completed_by)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE completed_at = VALUES(completed_at), completed_by = VALUES(completed_by)
            ", array($cid, $tid, $pk, $sd, $now, $user));
        } else {
            $this->db->where('company_id', $cid)->where('task_id', $tid)->where('period_key', $pk)->delete('erp_dwm_logs');
        }
        $summary = $this->get_today_checklist();
        $summary['ok'] = true;
        return $summary;
    }

    public function get_all_tasks()
    {
        $this->ensure_tables();
        $cid = $this->cid();
        return $this->db->query("
            SELECT * FROM erp_dwm_tasks
            WHERE company_id = ? AND is_active = 1
            ORDER BY FIELD(frequency, 'Daily', 'Weekly', 'Monthly'), sort_order ASC, id ASC
        ", array($cid))->result_array();
    }

    public function save_task($post)
    {
        $this->ensure_tables();
        $cid   = $this->cid();
        $id    = intval($post['id'] ?? 0);
        $title = trim((string)($post['title'] ?? ''));
        if ($title === '') return array('ok' => false, 'message' => 'Task title is required.');

        $freq = trim((string)($post['frequency'] ?? 'Daily'));
        if (!in_array($freq, array('Daily', 'Weekly', 'Monthly'), true)) $freq = 'Daily';
        $due_day = intval($post['due_day'] ?? 1);
        if ($freq === 'Weekly')  $due_day = max(1, min(7, $due_day ?: 6));
        if ($freq === 'Monthly') $due_day = max(1, min(28, $due_day ?: 1));

        $data = array(
            'company_id' => $cid,
            'title'      => $title,
            'dept'       => trim((string)($post['dept'] ?? 'General')) ?: 'General',
            'route'      => trim((string)($post['route'] ?? '')),
            'frequency'  => $freq,
            'due_day'    => $due_day,
            'time_slot'  => trim((string)($post['time_slot'] ?? $freq)) ?: $freq,
            'is_active'  => 1,
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_dwm_tasks', $data);
        } else {
            $this->db->insert('erp_dwm_tasks', $data);
            $id = intval($this->db->insert_id());
        }
        return array('ok' => true, 'id' => $id);
    }

    public function delete_task($id)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $this->db->where('id', intval($id))->where('company_id', $cid)->update('erp_dwm_tasks', array('is_active' => 0));
        return array('ok' => true);
    }

    /**
     * Lightweight monthly calendar feed combining:
     * - DWM Weekly & Monthly tasks (on scheduled dates)
     * - Reminders / Meetings (`mom`)
     * - Calibration & MSA due dates (`erp_calibrations`)
     * - Dispatch Schedule due dates (`dispatch_schedule` if present)
     */
    public function get_calendar_month($ym = null)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        if (!$ym || !preg_match('/^\d{4}-\d{2}$/', $ym)) $ym = date('Y-m');

        $first = $ym . '-01';
        $days_in_month = intval(date('t', strtotime($first)));
        $last = $ym . '-' . str_pad((string)$days_in_month, 2, '0', STR_PAD_LEFT);

        $events = array(); // date => [ {type, title, dept, route, status, time} ]
        $add = function($dt, $ev) use (&$events) {
            if (!$dt || $dt === '0000-00-00') return;
            if (!isset($events[$dt])) $events[$dt] = array();
            $events[$dt][] = $ev;
        };

        $today_ymd = date('Y-m-d');
        $plus7_ymd = date('Y-m-d', strtotime('+7 days'));
        $attention_items = array();

        // 1. DWM Weekly & Monthly scheduled tasks + completion logs
        $tasks = $this->get_all_tasks();
        $logs_raw = $this->db->query("
            SELECT task_id, period_key, completed_at FROM erp_dwm_logs
            WHERE company_id = ? AND scheduled_date BETWEEN ? AND ?
        ", array($cid, date('Y-m-d', strtotime($first . ' -7 days')), date('Y-m-d', strtotime($last . ' +7 days'))))->result_array();
        $done_map = array();
        foreach ($logs_raw as $l) {
            if (!empty($l['completed_at'])) $done_map[intval($l['task_id']) . '|' . $l['period_key']] = true;
        }

        $daily_cnt = 0;
        foreach ($tasks as $t) {
            if ($t['frequency'] === 'Daily') { $daily_cnt++; continue; }
            if ($t['frequency'] === 'Monthly') {
                $d = min(max(1, intval($t['due_day'] ?: 1)), $days_in_month);
                $dt = $ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                $is_done = !empty($done_map[intval($t['id']) . '|' . $ym]);
                $is_ovd  = (!$is_done && $dt < $today_ymd);
                $add($dt, array(
                    'type'    => 'dwm_m',
                    'title'   => ($is_ovd ? '⚠ ' : '') . $t['title'],
                    'dept'    => $t['dept'],
                    'route'   => $t['route'] ?: 'Dwm/checklist',
                    'done'    => $is_done,
                    'overdue' => $is_ovd,
                    'badge'   => $is_ovd ? 'Overdue DWM' : 'Monthly DWM',
                ));
                if ($is_ovd) $attention_items[] = array('date' => $dt, 'sev' => 'red', 'title' => 'Monthly DWM Overdue: ' . $t['title'], 'route' => $t['route'] ?: 'Dwm/checklist');
            } elseif ($t['frequency'] === 'Weekly') {
                $target_dow = max(1, min(7, intval($t['due_day'] ?: 6)));
                for ($d = 1; $d <= $days_in_month; $d++) {
                    $dt = $ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                    $ts = strtotime($dt);
                    if (intval(date('N', $ts)) === $target_dow) {
                        $pk = date('o-\WW', $ts);
                        $is_done = !empty($done_map[intval($t['id']) . '|' . $pk]);
                        $is_ovd  = (!$is_done && $dt < $today_ymd);
                        $add($dt, array(
                            'type'    => 'dwm_w',
                            'title'   => ($is_ovd ? '⚠ ' : '') . $t['title'],
                            'dept'    => $t['dept'],
                            'route'   => $t['route'] ?: 'Dwm/checklist',
                            'done'    => $is_done,
                            'overdue' => $is_ovd,
                            'badge'   => $is_ovd ? 'Overdue DWM' : 'Weekly DWM',
                        ));
                        if ($is_ovd) $attention_items[] = array('date' => $dt, 'sev' => 'red', 'title' => 'Weekly DWM Overdue: ' . $t['title'], 'route' => $t['route'] ?: 'Dwm/checklist');
                    }
                }
            }
        }

        // 2. MOM / Reminders (highlights unclosed overdue or due-today tasks)
        if ($this->db->table_exists('mom')) {
            $moms = $this->db->query("
                SELECT mom_id, title, department, target_date, status, entry_type, resp, action_taken
                FROM mom
                WHERE company_id = ? AND target_date BETWEEN ? AND ?
                  AND COALESCE(status,'') != 'Delete'
                  AND COALESCE(review,'') NOT LIKE '%[GP_ID:%'
                ORDER BY target_date ASC, mom_id DESC
            ", array($cid, $first, $last))->result_array();
            foreach ($moms as $m) {
                $st = strtolower(trim((string)$m['status']));
                $is_done = in_array($st, array('completed', 'done', 'closed'), true);
                $is_ovd  = (!$is_done && $m['target_date'] < $today_ymd);
                $due_7d  = (!$is_done && !$is_ovd && $m['target_date'] <= $plus7_ymd);
                $no_owner = (!$is_done && trim((string)($m['resp'] ?? '')) === '');
                $lbl_pref = $is_ovd ? '⚠ OVERDUE: ' : ($due_7d ? '⏰ ' : '');
                $add($m['target_date'], array(
                    'type'     => 'reminder',
                    'title'    => $lbl_pref . $m['title'] . ($no_owner ? ' [Owner Blank]' : ''),
                    'dept'     => $m['department'] ?: $m['entry_type'],
                    'route'    => 'Meeting/list_mom',
                    'done'     => $is_done,
                    'overdue'  => $is_ovd,
                    'due_soon' => ($due_7d || $no_owner),
                    'badge'    => $is_ovd ? 'Overdue MOM' : ($m['entry_type'] ?: 'Reminder'),
                ));
                if ($is_ovd || $due_7d) {
                    $attention_items[] = array(
                        'date'  => $m['target_date'],
                        'sev'   => $is_ovd ? 'red' : 'amber',
                        'title' => ($is_ovd ? 'Overdue MOM #' . $m['mom_id'] . ': ' : 'Upcoming MOM #' . $m['mom_id'] . ': ') . $m['title'],
                        'route' => 'Meeting/list_mom',
                    );
                }
            }
            // Also surface carried-over overdue unclosed MOM tasks from prior months when viewing current/future month
            if ($first >= substr($today_ymd, 0, 7) . '-01') {
                $prior_ovd = $this->db->query("
                    SELECT mom_id, title, target_date
                    FROM mom
                    WHERE company_id = ? AND target_date < ? AND target_date != '0000-00-00'
                      AND LOWER(TRIM(COALESCE(status,''))) NOT IN ('completed','done','closed','delete')
                      AND COALESCE(review,'') NOT LIKE '%[GP_ID:%'
                    ORDER BY target_date ASC LIMIT 10
                ", array($cid, $first))->result_array();
                foreach ($prior_ovd as $po) {
                    $attention_items[] = array(
                        'date'  => $po['target_date'],
                        'sev'   => 'red',
                        'title' => 'Overdue Unclosed MOM #' . $po['mom_id'] . ': ' . $po['title'],
                        'route' => 'Meeting/list_mom',
                    );
                }
            }
        }

        // 2B. Returnable & Non-Returnable Gate Pass (RGP / NRGP) Outward + RGP Expected Return Dates
        $s_gatepass = array();
        for ($gi = 1; $gi <= $days_in_month; $gi++) $s_gatepass[$gi] = 0.0;
        if ($this->db->table_exists('gate_pass')) {
            // Outward RGP & NRGP passes issued in this month
            $gp_out = $this->db->query("
                SELECT id, pass_type, pass_no, party_name, purpose_category, pass_date, return_status
                FROM gate_pass
                WHERE status = 'Active'
                  AND return_status != 'Cancelled'
                  AND pass_date BETWEEN ? AND ?
                ORDER BY pass_date ASC, id ASC
            ", array($first, $last))->result_array();
            foreach ($gp_out as $gp) {
                $d = intval(substr($gp['pass_date'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) $s_gatepass[$d] += 1;
                $pt = strtoupper(trim((string)$gp['pass_type'])) === 'NRGP' ? 'NRGP' : 'RGP';
                $add($gp['pass_date'], array(
                    'type'  => 'gatepass',
                    'layer' => 'gatepass',
                    'title' => '🚪 ' . $pt . ' Out: ' . $gp['pass_no'] . ' — ' . $gp['party_name'],
                    'dept'  => 'Gate Pass (' . $pt . ')',
                    'route' => 'Gatepass/list_all',
                    'done'  => ($gp['return_status'] === 'Returned'),
                    'badge' => $pt . ' Out',
                ));
            }
            // RGP Expected Return Dates in this month
            $rgps = $this->db->query("
                SELECT id, pass_no, party_name, purpose_category, expected_return_date, return_status
                FROM gate_pass
                WHERE pass_type = 'RGP' AND status = 'Active'
                  AND return_status NOT IN ('Cancelled')
                  AND expected_return_date BETWEEN ? AND ?
                ORDER BY expected_return_date ASC
            ", array($first, $last))->result_array();
            foreach ($rgps as $gp) {
                $is_ret = ($gp['return_status'] === 'Returned');
                $add($gp['expected_return_date'], array(
                    'type'  => 'gatepass',
                    'layer' => 'gatepass',
                    'title' => '🔔 RGP Return Due: ' . $gp['pass_no'] . ' — ' . $gp['party_name'],
                    'dept'  => 'Gate Pass (RGP)',
                    'route' => 'Gatepass/list_all',
                    'done'  => $is_ret,
                    'badge' => $is_ret ? 'RGP Returned' : 'RGP Due',
                ));
            }
        }

        // 3. Calibration & MSA Due Dates + PM Schedules + Compliance Licenses
        if ($this->db->table_exists('erp_calibrations')) {
            $cals = $this->db->query("
                SELECT id, instrument_code, instrument_name, cert_no, due_date, next_msa_due_date, reading_type
                FROM erp_calibrations
                WHERE company_id = ? AND COALESCE(status,'Valid') != 'Inactive'
                  AND ((due_date BETWEEN ? AND ?) OR (next_msa_due_date BETWEEN ? AND ?))
            ", array($cid, $first, $last, $first, $last))->result_array();
            foreach ($cals as $c) {
                $no_cert = (trim((string)($c['cert_no'] ?? '')) === '' || strtoupper(trim((string)$c['cert_no'])) === 'PENDING-UPDATE');
                if (!empty($c['due_date']) && $c['due_date'] >= $first && $c['due_date'] <= $last) {
                    $is_ovd = ($c['due_date'] < $today_ymd);
                    $due_7d = (!$is_ovd && $c['due_date'] <= $plus7_ymd);
                    $add($c['due_date'], array(
                        'type'     => 'cal',
                        'title'    => ($is_ovd ? '⚠ CAL OVERDUE: ' : ($due_7d ? '⚠ Cal Due Soon: ' : 'Calibration Due: ')) . $c['instrument_name'] . ' (' . $c['instrument_code'] . ')' . ($no_cert ? ' [No Cert]' : ''),
                        'dept'     => 'QC / Maint',
                        'route'    => 'Maintenance/instruments',
                        'done'     => false,
                        'overdue'  => $is_ovd,
                        'due_soon' => ($due_7d || $no_cert),
                        'badge'    => $is_ovd ? 'Cal Overdue' : ($due_7d ? 'Cal Due ≤7d' : 'Calibration'),
                    ));
                    if ($is_ovd || $due_7d) {
                        $attention_items[] = array(
                            'date'  => $c['due_date'],
                            'sev'   => $is_ovd ? 'red' : 'amber',
                            'title' => ($is_ovd ? 'Calibration Overdue: ' : 'Calibration Due ≤7d: ') . $c['instrument_name'] . ' (' . $c['instrument_code'] . ')' . ($no_cert ? ' — Cert Ref Missing' : ''),
                            'route' => 'Maintenance/instruments',
                        );
                    }
                }
                if (!empty($c['next_msa_due_date']) && $c['next_msa_due_date'] >= $first && $c['next_msa_due_date'] <= $last) {
                    $is_ovd = ($c['next_msa_due_date'] < $today_ymd);
                    $due_7d = (!$is_ovd && $c['next_msa_due_date'] <= $plus7_ymd);
                    $add($c['next_msa_due_date'], array(
                        'type'     => 'cal',
                        'title'    => ($is_ovd ? '⚠ MSA OVERDUE: ' : 'MSA (' . ($c['reading_type'] ?: 'Variable') . ') Due: ') . $c['instrument_name'],
                        'dept'     => 'QC / Maint',
                        'route'    => 'Maintenance/instruments',
                        'done'     => false,
                        'overdue'  => $is_ovd,
                        'due_soon' => $due_7d,
                        'badge'    => $is_ovd ? 'MSA Overdue' : 'MSA Due',
                    ));
                }
            }
        }

        if ($this->db->table_exists('erp_pm_schedules')) {
            $pms = $this->db->query("
                SELECT id, machine_name, task_title, next_due_date
                FROM erp_pm_schedules
                WHERE company_id = ? AND COALESCE(status,'Active') = 'Active'
                  AND next_due_date BETWEEN ? AND ?
            ", array($cid, $first, $last))->result_array();
            foreach ($pms as $pm) {
                $is_ovd = ($pm['next_due_date'] < $today_ymd);
                $due_7d = (!$is_ovd && $pm['next_due_date'] <= $plus7_ymd);
                $add($pm['next_due_date'], array(
                    'type'     => 'reminder',
                    'layer'    => 'reminder',
                    'title'    => ($is_ovd ? '⚠ PM OVERDUE: ' : '🔧 PM Due: ') . $pm['machine_name'] . ' — ' . $pm['task_title'],
                    'dept'     => 'Maintenance PM',
                    'route'    => 'Plantops/pm_calibration',
                    'done'     => false,
                    'overdue'  => $is_ovd,
                    'due_soon' => $due_7d,
                    'badge'    => $is_ovd ? 'PM Overdue' : 'PM Schedule',
                ));
                if ($is_ovd || $due_7d) {
                    $attention_items[] = array(
                        'date'  => $pm['next_due_date'],
                        'sev'   => $is_ovd ? 'red' : 'amber',
                        'title' => ($is_ovd ? 'PM Overdue: ' : 'PM Due ≤7d: ') . $pm['machine_name'] . ' (' . $pm['task_title'] . ')',
                        'route' => 'Plantops/pm_calibration',
                    );
                }
            }
        }

        if ($this->db->table_exists('erp_compliance_licenses')) {
            $lics = $this->db->query("
                SELECT id, license_name, license_no, expiry_date, status
                FROM erp_compliance_licenses
                WHERE company_id = ? AND COALESCE(status,'Active') != 'Inactive'
                  AND expiry_date BETWEEN ? AND ?
            ", array($cid, $first, $last))->result_array();
            foreach ($lics as $lc) {
                $is_ovd = ($lc['expiry_date'] < $today_ymd);
                $due_7d = (!$is_ovd && $lc['expiry_date'] <= $plus7_ymd);
                $no_ref = (trim((string)($lc['license_no'] ?? '')) === '');
                $add($lc['expiry_date'], array(
                    'type'     => 'cal',
                    'layer'    => 'reminder',
                    'title'    => ($is_ovd ? '⚠ LICENSE EXPIRED: ' : '📜 License Expiry: ') . $lc['license_name'] . ($no_ref ? ' [Ref Missing]' : ' (' . $lc['license_no'] . ')'),
                    'dept'     => 'Compliance',
                    'route'    => 'Governance/system_hub',
                    'done'     => false,
                    'overdue'  => $is_ovd,
                    'due_soon' => ($due_7d || $no_ref),
                    'badge'    => $is_ovd ? 'Expired' : ($due_7d ? 'Expiring ≤7d' : 'Compliance'),
                ));
                if ($is_ovd || $due_7d || $no_ref) {
                    $attention_items[] = array(
                        'date'  => $lc['expiry_date'],
                        'sev'   => $is_ovd ? 'red' : 'amber',
                        'title' => ($is_ovd ? 'License Expired: ' : 'License Due Soon: ') . $lc['license_name'] . ($no_ref ? ' — License/Cert Ref Missing' : ''),
                        'route' => 'Governance/system_hub',
                    );
                }
            }
        }

        // 4. Customer Dispatch Schedule Due Dates
        if ($this->db->table_exists('despatch_schedule_details')) {
            $schs = $this->db->query("
                SELECT D.due_date, D.qty, S.po_no, P.name AS prod_name
                FROM despatch_schedule_details D
                LEFT JOIN despatch_schedule S ON S.despatch_schedule_id = D.despatch_schedule_id
                LEFT JOIN product P ON P.product_id = D.product_id
                WHERE S.company_id = ? AND D.due_date BETWEEN ? AND ?
                LIMIT 60
            ", array($cid, $first, $last))->result_array();
            foreach ($schs as $s) {
                $add($s['due_date'], array(
                    'type'  => 'dispatch',
                    'layer' => 'reminder',
                    'title' => 'Dispatch Due: ' . ($s['prod_name'] ?: 'Order') . ($s['po_no'] ? ' (PO ' . $s['po_no'] . ')' : ''),
                    'dept'  => 'Dispatch',
                    'route' => 'Dispatch/schedule_list',
                    'done'  => false,
                    'badge' => 'Dispatch Due',
                ));
            }
        }

        // Helper for daily numeric series (1..days_in_month)
        $init_arr = function() use ($days_in_month) {
            $a = array();
            for ($i = 1; $i <= $days_in_month; $i++) $a[$i] = 0.0;
            return $a;
        };
        $s_purchase   = $init_arr();
        $s_sale       = $init_arr();
        $s_production = $init_arr();
        $s_scrap      = $init_arr();
        $s_breakdown  = $init_arr();
        $s_dwm_done   = $init_arr();

        $fmt_in = function($num, $dec = 0) {
            if (function_exists('ind_num')) return ind_num($num, $dec);
            $neg = $num < 0 ? '-' : '';
            $n = number_format(abs(floatval($num)), $dec, '.', '');
            $parts = explode('.', $n);
            $int = $parts[0];
            if (strlen($int) > 3) {
                $last3 = substr($int, -3);
                $rest = substr($int, 0, -3);
                $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
                $int = $rest . ',' . $last3;
            }
            return $neg . $int . (isset($parts[1]) ? '.' . $parts[1] : '');
        };

        // 5. Purchase (GRN / Purchase Invoices)
        if ($this->db->table_exists('product_invoice_entry')) {
            $purs = $this->db->query("
                SELECT invoice_date AS dt, COUNT(*) AS cnt,
                       SUM(CAST(COALESCE(NULLIF(grandtotal,''), '0') AS DECIMAL(15,2))) AS amt
                FROM product_invoice_entry
                WHERE invoice_date BETWEEN ? AND ? AND COALESCE(status,'') != 'Delete'
                GROUP BY invoice_date
            ", array($first, $last))->result_array();
            foreach ($purs as $p) {
                $amt = round(floatval($p['amt']), 2);
                $cnt = intval($p['cnt']);
                $d   = intval(substr($p['dt'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) $s_purchase[$d] = $amt;
                $add($p['dt'], array(
                    'type'  => 'purchase',
                    'layer' => 'purchase',
                    'title' => 'Purchase: Rs ' . $fmt_in($amt, 0) . ' (' . $cnt . ' Inv)',
                    'dept'  => 'Purchase',
                    'route' => 'Po/invoice_list',
                    'done'  => false,
                    'badge' => 'Purchase',
                    'val'   => $amt,
                ));
            }
        }

        // 6. Sale (Dispatch Invoices)
        if ($this->db->table_exists('dispatch')) {
            $sales = $this->db->query("
                SELECT entry_date AS dt, COUNT(*) AS cnt,
                       SUM(CAST(COALESCE(NULLIF(grandtotal,''), '0') AS DECIMAL(15,2))) AS amt
                FROM dispatch
                WHERE entry_date BETWEEN ? AND ? AND COALESCE(is_it_cancel,'') NOT IN ('Yes','1','Canceled')
                GROUP BY entry_date
            ", array($first, $last))->result_array();
            foreach ($sales as $s) {
                $amt = round(floatval($s['amt']), 2);
                $cnt = intval($s['cnt']);
                $d   = intval(substr($s['dt'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) $s_sale[$d] = $amt;
                $add($s['dt'], array(
                    'type'  => 'sale',
                    'layer' => 'sale',
                    'title' => 'Sale: Rs ' . $fmt_in($amt, 0) . ' (' . $cnt . ' Inv)',
                    'dept'  => 'Dispatch',
                    'route' => 'Dispatch/dispatch_list',
                    'done'  => false,
                    'badge' => 'Sale',
                    'val'   => $amt,
                ));
            }
        }

        // 7. Production (Wire Rope & Strand)
        if ($this->db->table_exists('production_entry')) {
            $prods = $this->db->query("
                SELECT entry_date AS dt, COUNT(*) AS cnt,
                       SUM(CAST(COALESCE(NULLIF(total_qty,''), '0') AS DECIMAL(15,2))) AS kg,
                       SUM(CAST(COALESCE(NULLIF(qty_in_meter,''), '0') AS DECIMAL(15,2))) AS mtr,
                       SUM(CAST(COALESCE(NULLIF(scrap_qty,''), '0') AS DECIMAL(15,2))) AS pscrap
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY entry_date
            ", array($first, $last))->result_array();
            foreach ($prods as $pr) {
                $kg  = round(floatval($pr['kg']), 2);
                $mtr = round(floatval($pr['mtr']), 0);
                $ps  = round(floatval($pr['pscrap']), 2);
                $d   = intval(substr($pr['dt'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) {
                    $s_production[$d] = $kg;
                    if ($ps > 0) $s_scrap[$d] += $ps;
                }
                $add($pr['dt'], array(
                    'type'  => 'production',
                    'layer' => 'production',
                    'title' => 'Prod: ' . $fmt_in($kg, 1) . ' Kg' . ($mtr > 0 ? ' (' . $fmt_in($mtr, 0) . ' m)' : ''),
                    'dept'  => 'Production',
                    'route' => 'Production/list',
                    'done'  => false,
                    'badge' => 'Production',
                    'val'   => $kg,
                ));
            }
        }

        // 8. Scrap (scrap_entry + production scrap_qty combined)
        if ($this->db->table_exists('scrap_entry')) {
            $scraps = $this->db->query("
                SELECT entry_date AS dt,
                       SUM(CAST(COALESCE(NULLIF(total_scrap,''), '0') AS DECIMAL(15,2))) AS kg
                FROM scrap_entry
                WHERE company_id = ? AND entry_date BETWEEN ? AND ?
                GROUP BY entry_date
            ", array($cid, $first, $last))->result_array();
            foreach ($scraps as $sc) {
                $kg = round(floatval($sc['kg']), 2);
                $d  = intval(substr($sc['dt'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) $s_scrap[$d] += $kg;
            }
        }
        for ($d = 1; $d <= $days_in_month; $d++) {
            if ($s_scrap[$d] > 0) {
                $dt = $ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                $add($dt, array(
                    'type'  => 'scrap',
                    'layer' => 'scrap',
                    'title' => 'Scrap: ' . $fmt_in($s_scrap[$d], 1) . ' Kg',
                    'dept'  => 'Production',
                    'route' => 'Production/scrap_list',
                    'done'  => false,
                    'badge' => 'Scrap',
                    'val'   => round($s_scrap[$d], 2),
                ));
            }
        }

        // 9. Breakdowns (maint_problem — highlights open/unresolved breakdowns!)
        if ($this->db->table_exists('maint_problem')) {
            $bds = $this->db->query("
                SELECT COALESCE(NULLIF(break_down_date,'0000-00-00'), entry_date) AS dt,
                       COUNT(*) AS cnt,
                       SUM(CASE WHEN COALESCE(active,'') IN ('Pending','Under Process','Waiting for Spare') THEN 1 ELSE 0 END) AS open_cnt,
                       SUM(COALESCE(breakdown_total_time_in_min, 0)) AS mins
                FROM maint_problem
                WHERE company_id = ? AND COALESCE(active,'') != 'Canceled'
                  AND COALESCE(NULLIF(break_down_date,'0000-00-00'), entry_date) BETWEEN ? AND ?
                GROUP BY dt
            ", array($cid, $first, $last))->result_array();
            foreach ($bds as $b) {
                $cnt      = intval($b['cnt']);
                $open_cnt = intval($b['open_cnt']);
                $mins     = intval($b['mins']);
                $d        = intval(substr($b['dt'], 8, 2));
                if ($d >= 1 && $d <= $days_in_month) $s_breakdown[$d] = $cnt;
                $add($b['dt'], array(
                    'type'    => 'breakdown',
                    'layer'   => 'breakdown',
                    'title'   => ($open_cnt > 0 ? '⚠ OPEN BD (' . $open_cnt . '/' . $cnt . ')' : 'Breakdown: ' . $cnt) . ($mins > 0 ? ' (' . round($mins / 60, 1) . 'h)' : ''),
                    'dept'    => 'Maintenance',
                    'route'   => 'Maintenance/list_breakdown',
                    'done'    => ($open_cnt === 0),
                    'overdue' => ($open_cnt > 0),
                    'badge'   => ($open_cnt > 0 ? 'Open Breakdown' : 'Resolved BD'),
                    'val'     => $cnt,
                ));
                if ($open_cnt > 0) {
                    $attention_items[] = array(
                        'date'  => $b['dt'],
                        'sev'   => 'red',
                        'title' => $open_cnt . ' Open Machine Breakdown(s) reported on ' . date('d-m-Y', strtotime($b['dt'])),
                        'route' => 'Maintenance/list_breakdown',
                    );
                }
            }
        }

        // 10. Daily DWM Completed Count per Day (for DWM chart series)
        $dwm_daily = $this->db->query("
            SELECT DATE(completed_at) AS dt, COUNT(*) AS cnt
            FROM erp_dwm_logs
            WHERE company_id = ? AND completed_at IS NOT NULL AND DATE(completed_at) BETWEEN ? AND ?
            GROUP BY DATE(completed_at)
        ", array($cid, $first, $last))->result_array();
        foreach ($dwm_daily as $dd) {
            $d = intval(substr($dd['dt'], 8, 2));
            if ($d >= 1 && $d <= $days_in_month) $s_dwm_done[$d] = intval($dd['cnt']);
        }

        // Compute Total, Avg, Max, Min stats for each series
        $calc_stats = function($arr, $unit, $label, $color) use ($ym, $days_in_month) {
            $vals = array_values($arr);
            $total = 0.0;
            $active_days = 0;
            $max_v = null; $max_d = '';
            $min_v = null; $min_d = '';
            for ($i = 1; $i <= $days_in_month; $i++) {
                $v = floatval($arr[$i]);
                $total += $v;
                if ($v > 0) {
                    $active_days++;
                    $dt_lbl = date('d M', strtotime($ym . '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT)));
                    if ($max_v === null || $v > $max_v) { $max_v = $v; $max_d = $dt_lbl; }
                    if ($min_v === null || $v < $min_v) { $min_v = $v; $min_d = $dt_lbl; }
                }
            }
            return array(
                'label'       => $label,
                'unit'        => $unit,
                'color'       => $color,
                'data'        => $vals,
                'total'       => round($total, 2),
                'avg_active'  => $active_days > 0 ? round($total / $active_days, 2) : 0,
                'avg_month'   => $days_in_month > 0 ? round($total / $days_in_month, 2) : 0,
                'active_days' => $active_days,
                'max'         => $max_v !== null ? round($max_v, 2) : 0,
                'max_date'    => $max_d,
                'min'         => $min_v !== null ? round($min_v, 2) : 0,
                'min_date'    => $min_d,
            );
        };

        $labels = array();
        for ($i = 1; $i <= $days_in_month; $i++) $labels[] = str_pad((string)$i, 2, '0', STR_PAD_LEFT);

        return array(
            'ok'            => true,
            'ym'            => $ym,
            'month_label'   => date('F Y', strtotime($first)),
            'first_dow'     => intval(date('N', strtotime($first))), // 1=Mon..7=Sun
            'days_in_month' => $days_in_month,
            'today'         => $today_ymd,
            'daily_cnt'     => $daily_cnt,
            'attention'     => $attention_items,
            'events'        => $events,
            'chart_labels'  => $labels,
            'series'        => array(
                'purchase'   => $calc_stats($s_purchase,   'Rs',    'Purchase',    '#2563eb'),
                'sale'       => $calc_stats($s_sale,       'Rs',    'Sale',        '#10b981'),
                'production' => $calc_stats($s_production, 'Kg',    'Production',  '#e37209'),
                'scrap'      => $calc_stats($s_scrap,      'Kg',    'Scrap',       '#f59e0b'),
                'breakdown'  => $calc_stats($s_breakdown,  'BD',    'Breakdown',   '#ef4444'),
                'gatepass'   => $calc_stats($s_gatepass,   'GP',    'RGP / NRGP',  '#14b8a6'),
                'dwm'        => $calc_stats($s_dwm_done,   'Tasks', 'DWM Done',    '#7c3aed'),
            ),
        );
    }

    public function add_calendar_event($date, $title, $dept = 'General')
    {
        if (!$this->db->table_exists('mom')) return array('ok' => false, 'message' => 'Reminders table not found.');
        $title = trim((string)$title);
        if ($title === '') return array('ok' => false, 'message' => 'Task title is required.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date)) $date = date('Y-m-d');

        $cid   = $this->cid();
        $today = date('Y-m-d');
        $user  = trim((string)($this->session->userdata('login_username') ?: 'Owner'));

        $this->db->insert('mom', array(
            'company_id'     => $cid,
            'entry_type'     => 'Reminder',
            'title'          => $title,
            'department'     => trim((string)$dept) ?: 'General',
            'entry_date'     => $today,
            'chair_person'   => $user,
            'participants'   => $user,
            'review'         => 'Added from Factory Calendar',
            'current_status' => 'Scheduled',
            'action_taken'   => '',
            'resp'           => $user,
            'target_date'    => $date,
            'reminder_time'  => '09:00',
            'comp_date'      => '0000-00-00',
            'status'         => 'Pending',
            'md_review'      => '',
            'priority'       => 2,
            'priority_label' => 'Normal',
            'save_by'        => $user,
            'save_date'      => $today,
            'update_by'      => $user,
            'update_date'    => $today,
        ));
        return array('ok' => true, 'message' => 'Event saved to Calendar & Reminders!');
    }
}
