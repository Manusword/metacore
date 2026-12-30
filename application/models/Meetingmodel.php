<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Meetingmodel extends CI_Model
{
    private $_schema_checked = false;

    private function _cid()
    {
        $cid = intval($this->session->userdata('company_id'));
        return $cid > 0 ? $cid : 1;
    }

    /**
     * Auto-migrates `mom` table & creates `mom_points` table cleanly on localhost and live cPanel.
     */
    public function ensure_schema()
    {
        if ($this->_schema_checked) {
            return;
        }
        $this->_schema_checked = true;

        if ($this->db->table_exists('mom')) {
            $cols = array_flip($this->db->list_fields('mom'));
            $alters = array(
                'entry_type'     => "ALTER TABLE `mom` ADD COLUMN `entry_type` VARCHAR(30) NOT NULL DEFAULT 'Meeting' AFTER `company_id`",
                'title'          => "ALTER TABLE `mom` ADD COLUMN `title` VARCHAR(255) NOT NULL DEFAULT '' AFTER `entry_type`",
                'department'     => "ALTER TABLE `mom` ADD COLUMN `department` VARCHAR(100) NOT NULL DEFAULT '' AFTER `title`",
                'reminder_time'          => "ALTER TABLE `mom` ADD COLUMN `reminder_time` VARCHAR(20) NOT NULL DEFAULT '' AFTER `target_date`",
                'priority_label'         => "ALTER TABLE `mom` ADD COLUMN `priority_label` VARCHAR(20) NOT NULL DEFAULT 'Normal' AFTER `priority`",
                'reminder_notified_date' => "ALTER TABLE `mom` ADD COLUMN `reminder_notified_date` DATE NULL DEFAULT NULL AFTER `reminder_time`",
            );
            foreach ($alters as $col => $sql) {
                if (!isset($cols[$col])) {
                    $this->db->query($sql);
                }
            }
        }

        if (!$this->db->table_exists('mom_points')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `mom_points` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `mom_id` INT(11) NOT NULL,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `point_no` INT(11) NOT NULL DEFAULT 1,
                    `topic` TEXT NOT NULL,
                    `action_plan` TEXT NULL,
                    `resp_person` VARCHAR(150) NOT NULL DEFAULT '',
                    `target_date` DATE NULL DEFAULT NULL,
                    `comp_date` DATE NULL DEFAULT NULL,
                    `point_status` VARCHAR(30) NOT NULL DEFAULT 'Pending',
                    `remarks` TEXT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_mom_id` (`mom_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        if (!$this->db->table_exists('mom_sticky_notes')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `mom_sticky_notes` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `title` VARCHAR(150) NOT NULL DEFAULT '',
                    `content` TEXT NULL,
                    `color` VARCHAR(20) NOT NULL DEFAULT 'yellow',
                    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
                    `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL,
                    `updated_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_cid_pin` (`company_id`, `is_pinned`, `updated_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    /* ---------------- STICKY NOTES ---------------- */
    public function get_sticky_notes()
    {
        $this->ensure_schema();
        $cid = $this->_cid();
        return $this->db->query("
            SELECT * FROM mom_sticky_notes
            WHERE company_id = ?
            ORDER BY is_pinned DESC, updated_at DESC, id DESC
        ", array($cid))->result_array();
    }

    public function create_sticky_note($color = 'yellow', $title = '', $content = '')
    {
        $this->ensure_schema();
        $cid = $this->_cid();
        $allowed = array('yellow', 'green', 'blue', 'orange', 'pink');
        if (!in_array($color, $allowed, true)) $color = 'yellow';
        $uname = (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id'));
        $now = date('Y-m-d H:i:s');
        $data = array(
            'company_id' => $cid,
            'title'      => mb_substr(trim((string)$title), 0, 150),
            'content'    => (string)$content,
            'color'      => $color,
            'is_pinned'  => 0,
            'updated_by' => $uname,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->insert('mom_sticky_notes', $data);
        $data['id'] = intval($this->db->insert_id());
        return $data;
    }

    public function save_sticky_note($id, $fields = array())
    {
        $this->ensure_schema();
        $id = intval($id);
        if ($id <= 0) return false;
        $cid = $this->_cid();
        $allowed = array('yellow', 'green', 'blue', 'orange', 'pink');
        $upd = array(
            'updated_by' => (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id')),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (array_key_exists('title', $fields)) {
            $upd['title'] = mb_substr(trim((string)$fields['title']), 0, 150);
        }
        if (array_key_exists('content', $fields)) {
            $upd['content'] = (string)$fields['content'];
        }
        if (array_key_exists('color', $fields) && in_array($fields['color'], $allowed, true)) {
            $upd['color'] = $fields['color'];
        }
        if (array_key_exists('is_pinned', $fields)) {
            $upd['is_pinned'] = intval($fields['is_pinned']) ? 1 : 0;
        }
        $this->db->where('id', $id)->where('company_id', $cid)->update('mom_sticky_notes', $upd);
        return true;
    }

    public function delete_sticky_note($id)
    {
        $this->ensure_schema();
        $id = intval($id);
        if ($id <= 0) return false;
        $cid = $this->_cid();
        $this->db->where('id', $id)->where('company_id', $cid)->delete('mom_sticky_notes');
        return true;
    }

    /* ---------------- TELEGRAM DAILY REMINDER / WORK ALERTS ---------------- */
    /**
     * Checks today's due Reminders / Work / To-Do / Meetings / Audits and sends Telegram alert(s).
     * - When $force_all_today = false (automatic mode via save or 1-min cron):
     *     only notifies items due TODAY not yet notified today, and respects `reminder_time` if set.
     * - When $force_all_today = true (manual "Send Today's Reminders to Telegram" button):
     *     sends a complete summary of all open items due today (plus overdue items).
     */
    public function send_today_reminders_to_telegram($company_id = 0, $force_all_today = false, $only_mom_id = 0)
    {
        $this->ensure_schema();
        $cid = intval($company_id) > 0 ? intval($company_id) : $this->_cid();

        $this->load->model('Telegrammodel');
        $token = $this->Telegrammodel->get_token($cid);
        if ($token === '') {
            return array('ok' => false, 'sent_count' => 0, 'error' => 'Telegram bot token not configured.');
        }

        // Collect active Telegram chat IDs (fallback to allowed_user_ids if no active group row)
        $chat_ids = array();
        if ($this->db->table_exists('ai_telegram_groups')) {
            $grps = $this->db->query("SELECT chat_id FROM ai_telegram_groups WHERE company_id = ? AND is_active = 1", array($cid))->result_array();
            foreach ($grps as $g) {
                $cg = trim((string)$g['chat_id']);
                if ($cg !== '') $chat_ids[$cg] = $cg;
            }
        }
        if (empty($chat_ids) && $this->db->table_exists('ai_settings')) {
            $st = $this->db->select('telegram_allowed_user_ids')->where('company_id', $cid)->get('ai_settings')->row_array();
            if (!empty($st['telegram_allowed_user_ids'])) {
                foreach (explode(',', (string)$st['telegram_allowed_user_ids']) as $uid) {
                    $u = trim($uid);
                    if ($u !== '') $chat_ids[$u] = $u;
                }
            }
        }
        if (empty($chat_ids)) {
            return array('ok' => false, 'sent_count' => 0, 'error' => 'No active Telegram chat connected.');
        }

        $today = date('Y-m-d');
        $now_hm = date('H:i');

        $where = " (company_id = {$cid} OR company_id = 0 OR company_id IS NULL) AND status != 'Completed' ";
        if (intval($only_mom_id) > 0) {
            $where .= " AND mom_id = " . intval($only_mom_id);
        }
        if ($force_all_today) {
            $where .= " AND target_date IS NOT NULL AND target_date != '0000-00-00' AND target_date <= '{$today}' ";
        } else {
            $where .= " AND target_date = '{$today}' AND (reminder_notified_date IS NULL OR reminder_notified_date != '{$today}') ";
        }

        $rows = $this->db->query("
            SELECT * FROM mom
            WHERE {$where}
            ORDER BY
                CASE WHEN target_date < '{$today}' THEN 0 ELSE 1 END ASC,
                FIELD(COALESCE(NULLIF(priority_label,''), 'Normal'), 'Urgent', 'High', 'Normal', 'Low') ASC,
                mom_id ASC
        ")->result_array();

        if (empty($rows)) {
            return array('ok' => true, 'sent_count' => 0, 'message' => 'No pending reminders/tasks due today.');
        }

        // In automatic mode, filter out items whose reminder_time is still in the future today
        $due_items = array();
        foreach ($rows as $r) {
            $rt = trim((string)($r['reminder_time'] ?? ''));
            if (!$force_all_today && $rt !== '' && substr($rt, 0, 5) > $now_hm) {
                continue;
            }
            $due_items[] = $r;
        }
        if (empty($due_items)) {
            return array('ok' => true, 'sent_count' => 0, 'message' => 'Scheduled reminder time not reached yet.');
        }

        // Load open sub-points for due items
        $ids = array();
        foreach ($due_items as $di) $ids[] = intval($di['mom_id']);
        $pts_map = array();
        if (!empty($ids) && $this->db->table_exists('mom_points')) {
            $pts = $this->db->query("SELECT mom_id, topic, resp_person, point_status FROM mom_points WHERE mom_id IN (" . implode(',', $ids) . ") AND point_status != 'Completed' ORDER BY point_no ASC")->result_array();
            foreach ($pts as $p) {
                $pts_map[intval($p['mom_id'])][] = $p;
            }
        }

        $icons = array('Meeting' => '🤝', 'Audit' => '🔍', 'Work' => '📋', 'Reminder' => '🔔', 'Todo' => '✅');
        $header_title = $force_all_today
            ? ("🔔 <b>MetalCore Daily Reminders &amp; Pending Work (" . date('d M Y') . ")</b>")
            : ((count($due_items) === 1) ? "🔔 <b>MetalCore Reminder / Work Due Today!</b>" : ("🔔 <b>MetalCore Today's Reminders &amp; Tasks (" . date('d M Y') . ")</b>"));

        $lines = array($header_title, "");
        $idx = 1;
        foreach ($due_items as $r) {
            $et = !empty($r['entry_type']) ? $r['entry_type'] : 'Work';
            $ic = isset($icons[$et]) ? $icons[$et] : '📋';
            $ttl = htmlspecialchars(!empty($r['title']) ? $r['title'] : mb_strimwidth((string)($r['review'] ?? ''), 0, 100, '...'), ENT_QUOTES, 'UTF-8');
            $prio = htmlspecialchars(!empty($r['priority_label']) ? $r['priority_label'] : 'Normal', ENT_QUOTES, 'UTF-8');
            $owner = htmlspecialchars(!empty($r['resp']) ? $r['resp'] : '-', ENT_QUOTES, 'UTF-8');
            $dept = !empty($r['department']) ? (' • ' . htmlspecialchars($r['department'], ENT_QUOTES, 'UTF-8')) : '';
            $rt = trim((string)($r['reminder_time'] ?? ''));
            $time_tag = ($rt !== '') ? (' ⏰ ' . date('h:i A', strtotime($rt))) : '';
            $over_tag = (!empty($r['target_date']) && $r['target_date'] < $today) ? (' [OVERDUE: ' . date('d M', strtotime($r['target_date'])) . ']') : '';

            $lines[] = "{$idx}. {$ic} <b>[{$et}] {$ttl}</b>{$over_tag}{$time_tag}";
            $lines[] = "   👤 {$owner}{$dept} | ⚡ {$prio}";
            if (!empty($r['review']) && trim($r['review']) !== trim((string)($r['title'] ?? ''))) {
                $lines[] = "   📝 " . htmlspecialchars(mb_strimwidth(trim($r['review']), 0, 140, '...'), ENT_QUOTES, 'UTF-8');
            }
            $mid = intval($r['mom_id']);
            if (!empty($pts_map[$mid])) {
                $shown = 0;
                foreach ($pts_map[$mid] as $pt) {
                    if ($shown >= 4) {
                        $lines[] = "   … +" . (count($pts_map[$mid]) - 4) . " more open point(s)";
                        break;
                    }
                    $lines[] = "   ▫ " . htmlspecialchars(mb_strimwidth($pt['topic'], 0, 90, '...'), ENT_QUOTES, 'UTF-8')
                        . (!empty($pt['resp_person']) ? (' (' . htmlspecialchars($pt['resp_person'], ENT_QUOTES, 'UTF-8') . ')') : '');
                    $shown++;
                }
            }
            $lines[] = "";
            $idx++;
        }
        $lines[] = "👉 Manage in ERP: Meetings, Tasks &amp; Reminders";
        $msg = implode("\n", $lines);

        $any_ok = false;
        $last_err = '';
        foreach ($chat_ids as $chat_id) {
            $resp = $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id'    => $chat_id,
                'text'       => $msg,
                'parse_mode' => 'HTML',
            ));
            if (!empty($resp['ok'])) {
                $any_ok = true;
            } else {
                $last_err = (string)($resp['description'] ?? ($resp['error'] ?? 'Telegram API error'));
            }
        }

        if ($any_ok) {
            $this->db->where_in('mom_id', $ids)->update('mom', array('reminder_notified_date' => $today));
            return array('ok' => true, 'sent_count' => count($due_items), 'message' => count($due_items) . ' reminder(s) sent to Telegram!');
        }
        return array('ok' => false, 'sent_count' => 0, 'error' => $last_err ?: 'Telegram send failed.');
    }

    public function get_mom_data_with_id($id)
    {
        $this->ensure_schema();
        $id = intval($id);
        return $this->db->where('mom_id', $id)->get('mom')->result_array();
    }

    public function get_entry_full($id)
    {
        $this->ensure_schema();
        $id = intval($id);
        $hdr = $this->db->where('mom_id', $id)->get('mom')->row_array();
        if (empty($hdr)) {
            return null;
        }
        $hdr['points'] = $this->db->where('mom_id', $id)
            ->order_by('point_no', 'ASC')
            ->order_by('id', 'ASC')
            ->get('mom_points')
            ->result_array();
        return $hdr;
    }

    public function get_all_mom_with_search($search = '')
    {
        $this->ensure_schema();
        $sql = "SELECT * FROM mom WHERE 1=1 {$search}";
        return $this->db->query($sql)->result_array();
    }

    /**
     * Unified filtered listing for Meetings, Audits, Work/Tasks, Reminders & To-Do with nested `points`.
     */
    public function get_hub_entries($filters = array())
    {
        $this->ensure_schema();
        $cid = $this->_cid();

        $where = " (company_id = {$cid} OR company_id = 0 OR company_id IS NULL) ";

        $entry_type = isset($filters['entry_type']) ? trim((string)$filters['entry_type']) : '';
        if ($entry_type !== '' && strtoupper($entry_type) !== 'ALL') {
            $et = $this->db->escape_str($entry_type);
            $where .= " AND COALESCE(NULLIF(entry_type,''), 'Meeting') = '{$et}' ";
        }

        $status = isset($filters['status']) ? trim((string)$filters['status']) : '';
        if ($status === 'OPEN') {
            $where .= " AND status != 'Completed' ";
        } elseif ($status === 'OVERDUE') {
            $today = date('Y-m-d');
            $where .= " AND status != 'Completed' AND target_date IS NOT NULL AND target_date != '0000-00-00' AND target_date < '{$today}' ";
        } elseif ($status === 'TODAY') {
            $today = date('Y-m-d');
            $where .= " AND status != 'Completed' AND target_date = '{$today}' ";
        } elseif ($status !== '' && strtoupper($status) !== 'ALL') {
            $st = $this->db->escape_str($status);
            $where .= " AND status = '{$st}' ";
        }

        $priority = isset($filters['priority']) ? trim((string)$filters['priority']) : '';
        if ($priority !== '' && strtoupper($priority) !== 'ALL') {
            $pr = $this->db->escape_str($priority);
            $where .= " AND COALESCE(NULLIF(priority_label,''), 'Normal') = '{$pr}' ";
        }

        $date_from = isset($filters['date_from']) ? trim((string)$filters['date_from']) : '';
        $date_to   = isset($filters['date_to']) ? trim((string)$filters['date_to']) : '';
        if ($date_from !== '' && $date_to !== '') {
            $df = $this->db->escape_str($date_from);
            $dt = $this->db->escape_str($date_to);
            $where .= " AND (entry_date BETWEEN '{$df}' AND '{$dt}' OR target_date BETWEEN '{$df}' AND '{$dt}') ";
        }

        $q = isset($filters['q']) ? trim((string)$filters['q']) : '';
        if ($q !== '') {
            $ql = $this->db->escape_like_str($q);
            $where .= " AND (title LIKE '%{$ql}%' OR review LIKE '%{$ql}%' OR action_taken LIKE '%{$ql}%' OR resp LIKE '%{$ql}%' OR chair_person LIKE '%{$ql}%' OR participants LIKE '%{$ql}%' OR department LIKE '%{$ql}%' OR mom_id IN (SELECT mom_id FROM mom_points WHERE topic LIKE '%{$ql}%' OR action_plan LIKE '%{$ql}%' OR resp_person LIKE '%{$ql}%')) ";
        }

        $rows = $this->db->query("
            SELECT * FROM mom
            WHERE {$where}
            ORDER BY
                CASE WHEN status = 'Completed' THEN 1 ELSE 0 END ASC,
                FIELD(COALESCE(NULLIF(priority_label,''), 'Normal'), 'Urgent', 'High', 'Normal', 'Low') ASC,
                CASE WHEN target_date IS NULL OR target_date = '0000-00-00' THEN '9999-12-31' ELSE target_date END ASC,
                mom_id DESC
            LIMIT 250
        ")->result_array();

        // Batch-load all nested topic/audit points
        $ids = array();
        foreach ($rows as $r) {
            $ids[] = intval($r['mom_id']);
        }
        $pts_map = array();
        if (!empty($ids)) {
            $in_sql = implode(',', $ids);
            $pts = $this->db->query("SELECT * FROM mom_points WHERE mom_id IN ({$in_sql}) ORDER BY mom_id ASC, point_no ASC, id ASC")->result_array();
            foreach ($pts as $p) {
                $mid = intval($p['mom_id']);
                if (!isset($pts_map[$mid])) $pts_map[$mid] = array();
                $pts_map[$mid][] = $p;
            }
        }
        foreach ($rows as &$r) {
            $mid = intval($r['mom_id']);
            $r['points'] = isset($pts_map[$mid]) ? $pts_map[$mid] : array();
            if (empty($r['entry_type'])) $r['entry_type'] = 'Meeting';
            if (empty($r['priority_label'])) $r['priority_label'] = 'Normal';
            if (empty($r['title'])) {
                $r['title'] = mb_strimwidth(trim((string)($r['review'] ?? '')), 0, 90, '...');
            }
        }
        unset($r);
        return $rows;
    }

    public function get_hub_kpis()
    {
        $this->ensure_schema();
        $cid = $this->_cid();
        $today = date('Y-m-d');
        $row = $this->db->query("
            SELECT
                COUNT(*) AS total_all,
                SUM(CASE WHEN status != 'Completed' THEN 1 ELSE 0 END) AS total_open,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS total_done,
                SUM(CASE WHEN status = 'Under Process' THEN 1 ELSE 0 END) AS total_wip,
                SUM(CASE WHEN status != 'Completed' AND target_date IS NOT NULL AND target_date != '0000-00-00' AND target_date < '{$today}' THEN 1 ELSE 0 END) AS total_overdue,
                SUM(CASE WHEN status != 'Completed' AND target_date = '{$today}' THEN 1 ELSE 0 END) AS total_today,
                SUM(CASE WHEN COALESCE(NULLIF(entry_type,''),'Meeting') = 'Meeting' THEN 1 ELSE 0 END) AS cnt_meeting,
                SUM(CASE WHEN entry_type = 'Audit' THEN 1 ELSE 0 END) AS cnt_audit,
                SUM(CASE WHEN entry_type = 'Work' THEN 1 ELSE 0 END) AS cnt_work,
                SUM(CASE WHEN entry_type = 'Reminder' THEN 1 ELSE 0 END) AS cnt_reminder,
                SUM(CASE WHEN entry_type = 'Todo' THEN 1 ELSE 0 END) AS cnt_todo
            FROM mom
            WHERE (company_id = {$cid} OR company_id = 0 OR company_id IS NULL)
        ")->row_array();
        return !empty($row) ? $row : array();
    }

    public function save_hub_entry($id, $hdr_data, $points = array(), $company_id = 0)
    {
        $this->ensure_schema();
        $cid = intval($company_id) > 0
            ? intval($company_id)
            : (!empty($hdr_data['company_id']) && intval($hdr_data['company_id']) > 0 ? intval($hdr_data['company_id']) : $this->_cid());
        $id = intval($id);
        $hdr_data['company_id'] = $cid;

        if (!array_key_exists('comp_date', $hdr_data) || $hdr_data['comp_date'] === '' || $hdr_data['comp_date'] === '0000-00-00') {
            $hdr_data['comp_date'] = null;
        }
        if (!array_key_exists('update_by', $hdr_data) || $hdr_data['update_by'] === null) {
            $hdr_data['update_by'] = (string)($hdr_data['save_by'] ?? ($this->session->userdata('login_username') ?: ''));
        }
        if (!array_key_exists('update_date', $hdr_data) || $hdr_data['update_date'] === '' || $hdr_data['update_date'] === '0000-00-00') {
            $hdr_data['update_date'] = date('Y-m-d');
        }

        if ($id > 0) {
            $this->db->where('mom_id', $id)->update('mom', $hdr_data);
            $mom_id = $id;
            // Replace points cleanly
            $this->db->where('mom_id', $mom_id)->delete('mom_points');
        } else {
            $this->db->insert('mom', $hdr_data);
            $mom_id = intval($this->db->insert_id());
        }

        if ($mom_id > 0 && is_array($points)) {
            $pno = 1;
            foreach ($points as $pt) {
                $topic = trim((string)($pt['topic'] ?? ''));
                if ($topic === '') continue;
                $pst = in_array(($pt['point_status'] ?? ''), array('Pending', 'Under Process', 'Completed'), true) ? $pt['point_status'] : 'Pending';
                $tdate = (!empty($pt['target_date']) && $pt['target_date'] !== '0000-00-00') ? $pt['target_date'] : null;
                $cdate = ($pst === 'Completed') ? (!empty($pt['comp_date']) && $pt['comp_date'] !== '0000-00-00' ? $pt['comp_date'] : date('Y-m-d')) : null;
                $this->db->insert('mom_points', array(
                    'mom_id'       => $mom_id,
                    'company_id'   => $cid,
                    'point_no'     => $pno++,
                    'topic'        => $topic,
                    'action_plan'  => trim((string)($pt['action_plan'] ?? '')),
                    'resp_person'  => trim((string)($pt['resp_person'] ?? '')),
                    'target_date'  => $tdate,
                    'comp_date'    => $cdate,
                    'point_status' => $pst,
                    'remarks'      => trim((string)($pt['remarks'] ?? '')),
                ));
            }
        }
        return $mom_id;
    }

    public function delete_hub_entry($id)
    {
        $this->ensure_schema();
        $id = intval($id);
        if ($id <= 0) return false;
        $this->db->where('mom_id', $id)->delete('mom_points');
        $this->db->where('mom_id', $id)->delete('mom');
        return true;
    }

    // Legacy dashboard compatibility methods
    public function get_mom_nos($status, $from_date, $to_date)
    {
        $sql = "SELECT count(mom_id) as nos FROM mom WHERE entry_date between ? and ? and status=?";
        $res = $this->db->query($sql, array($from_date, $to_date, $status))->result_array();
        return !empty($res) ? intval($res[0]['nos']) : 0;
    }

    public function mom_status_chart($year, $month, $div_length)
    {
        $from_date = date("$year-$month-01");
        $to_date = $this->Base->get_last_full_date_of_month_ymd($month, $year);

        $pending = $this->get_mom_nos("Pending", $from_date, $to_date);
        $under = $this->get_mom_nos("Under Process", $from_date, $to_date);
        $completed = $this->get_mom_nos("Completed", $from_date, $to_date);

        $color_list = ['#D53950', '#EBA317', '#00B87A'];
        $label = ['Pending', 'Under Process', 'Completed'];
        $data = [$pending, $under, $completed];
        $div_name = 'chart_g1';
        $this->Chartmodel->print_donut_chart($div_name, '350', '100', '#03A9F4', $label, $data, $color_list);
        ?>
        <div class="col-lg-6 col-md-12">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="card-title">Minutes of Meeting &amp; Tasks Summary</div>
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table">
                                <thead class="thead-light">
                                    <tr><th>Status</th><th>Count</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td>Pending</td><td class="text-danger font-weight-bold"><?php echo $pending; ?></td></tr>
                                    <tr><td>Under Process</td><td class="text-warning font-weight-bold"><?php echo $under; ?></td></tr>
                                    <tr><td>Completed</td><td class="text-success font-weight-bold"><?php echo $completed; ?></td></tr>
                                </tbody>
                                <tfoot>
                                    <tr><th>Total</th><th><?php echo round($pending + $under + $completed); ?></th></tr>
                                </tfoot>
                            </table>
                        </div>
                        <div class="col-md-6"><div id="<?php echo $div_name; ?>" style="height:200px;"></div></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
