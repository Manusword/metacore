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
                array('Verify CLIT Sheet & Machine Daily Check Sheet',       'ISO / Maint', 'Iso/qms_clit_sheet',            'Daily',   1, '09:45 AM',  38),
                array('Today Dispatch Plan & Pending RM/Lab Reports Check',  'Dispatch/QC', 'Dispatch/schedule_list',        'Daily',   1, '10:00 AM',  40),
                array('Incoming Wire Coil Tagging & FIFO Check (GI/SS)',     'Store',       'Store/raw_material_stock',      'Daily',   1, '11:00 AM',  45),
                array('Daily Line Audit Check Sheet (MCI-PROD-LAC-01)',      'ISO / Prod',  'Iso/qms_daily_line_audit',      'Daily',   1, '02:00 PM',  48),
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
                $add($dt, array(
                    'type'   => 'dwm_m',
                    'title'  => $t['title'],
                    'dept'   => $t['dept'],
                    'route'  => $t['route'],
                    'done'   => !empty($done_map[intval($t['id']) . '|' . $ym]),
                    'badge'  => 'Monthly DWM',
                ));
            } elseif ($t['frequency'] === 'Weekly') {
                $target_dow = max(1, min(7, intval($t['due_day'] ?: 6)));
                for ($d = 1; $d <= $days_in_month; $d++) {
                    $dt = $ym . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
                    $ts = strtotime($dt);
                    if (intval(date('N', $ts)) === $target_dow) {
                        $pk = date('o-\WW', $ts);
                        $add($dt, array(
                            'type'   => 'dwm_w',
                            'title'  => $t['title'],
                            'dept'   => $t['dept'],
                            'route'  => $t['route'],
                            'done'   => !empty($done_map[intval($t['id']) . '|' . $pk]),
                            'badge'  => 'Weekly DWM',
                        ));
                    }
                }
            }
        }

        // 2. MOM / Reminders
        if ($this->db->table_exists('mom')) {
            $moms = $this->db->query("
                SELECT mom_id, title, department, target_date, status, entry_type
                FROM mom
                WHERE company_id = ? AND target_date BETWEEN ? AND ?
                  AND COALESCE(status,'') != 'Delete'
                ORDER BY target_date ASC, mom_id DESC
            ", array($cid, $first, $last))->result_array();
            foreach ($moms as $m) {
                $st = strtolower(trim((string)$m['status']));
                $add($m['target_date'], array(
                    'type'   => 'reminder',
                    'title'  => $m['title'],
                    'dept'   => $m['department'] ?: $m['entry_type'],
                    'route'  => 'Meeting/list_mom',
                    'done'   => in_array($st, array('completed', 'done', 'closed'), true),
                    'badge'  => $m['entry_type'] ?: 'Reminder',
                ));
            }
        }

        // 3. Calibration & MSA Due Dates
        if ($this->db->table_exists('erp_calibrations')) {
            $cals = $this->db->query("
                SELECT instrument_code, instrument_name, due_date, next_msa_due_date, reading_type
                FROM erp_calibrations
                WHERE company_id = ? AND COALESCE(status,'Valid') != 'Inactive'
                  AND ((due_date BETWEEN ? AND ?) OR (next_msa_due_date BETWEEN ? AND ?))
            ", array($cid, $first, $last, $first, $last))->result_array();
            foreach ($cals as $c) {
                if (!empty($c['due_date']) && $c['due_date'] >= $first && $c['due_date'] <= $last) {
                    $add($c['due_date'], array(
                        'type'  => 'cal',
                        'title' => 'Calibration Due: ' . $c['instrument_name'] . ' (' . $c['instrument_code'] . ')',
                        'dept'  => 'QC / ISO',
                        'route' => 'Iso/calibration',
                        'done'  => false,
                        'badge' => 'Calibration',
                    ));
                }
                if (!empty($c['next_msa_due_date']) && $c['next_msa_due_date'] >= $first && $c['next_msa_due_date'] <= $last) {
                    $add($c['next_msa_due_date'], array(
                        'type'  => 'cal',
                        'title' => 'MSA (' . ($c['reading_type'] ?: 'Variable') . ') Due: ' . $c['instrument_name'],
                        'dept'  => 'QC / ISO',
                        'route' => 'Iso/calibration',
                        'done'  => false,
                        'badge' => 'MSA Due',
                    ));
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
                    'title' => 'Dispatch Due: ' . ($s['prod_name'] ?: 'Order') . ($s['po_no'] ? ' (PO ' . $s['po_no'] . ')' : ''),
                    'dept'  => 'Dispatch',
                    'route' => 'Dispatch/schedule_list',
                    'done'  => false,
                    'badge' => 'Dispatch',
                ));
            }
        }

        return array(
            'ok'            => true,
            'ym'            => $ym,
            'month_label'   => date('F Y', strtotime($first)),
            'first_dow'     => intval(date('N', strtotime($first))), // 1=Mon..7=Sun
            'days_in_month' => $days_in_month,
            'today'         => date('Y-m-d'),
            'daily_cnt'     => $daily_cnt,
            'events'        => $events,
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
