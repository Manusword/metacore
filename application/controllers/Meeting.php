<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Meeting extends CI_Controller
{
    function __construct()
    {
        parent::__construct();
        $this->load->model('Base');
        $this->load->model('Meetingmodel');

        $user_email = $this->session->userdata('login_username');
        if (empty($user_email)) {
            redirect('Welcome/');
        }
    }

    public function index()
    {
        $this->list_mom();
    }

    /**
     * Unified Hub: Both Meeting/add and Meeting/list_mom load the exact same combined page!
     * If an ID is provided (Meeting/add/{id}), it auto-opens that record in the Edit modal.
     */
    public function add($edit_id = 0)
    {
        $this->_render_hub(intval($edit_id));
    }

    public function list_mom()
    {
        if (isset($_REQUEST['search1'])) {
            $this->list_ajax();
            return;
        }
        $this->_render_hub(0);
    }

    private function _render_hub($auto_edit_id = 0)
    {
        $this->Meetingmodel->ensure_schema();
        $result = array();
        $result['auto_edit_id'] = intval($auto_edit_id);
        $result['kpis']         = $this->Meetingmodel->get_hub_kpis();
        $result['entries']      = $this->Meetingmodel->get_hub_entries(array('status' => 'ALL'));
        $result['sticky_notes'] = $this->Meetingmodel->get_sticky_notes();
        $result['depts']   = $this->db->table_exists('department')
            ? $this->db->select('name')->where('status', 'Active')->order_by('name', 'ASC')->get('department')->result_array()
            : array();
        $result['users']   = $this->db->table_exists('employee')
            ? $this->db->select('username')->where('status', 'Active')->order_by('username', 'ASC')->get('employee')->result_array()
            : array();
        $this->load->view('meeting/hub', $result);
    }

    public function list_ajax()
    {
        $filters = array(
            'entry_type' => trim((string)$this->input->post('entry_type')),
            'status'     => trim((string)$this->input->post('status')),
            'priority'   => trim((string)$this->input->post('priority')),
            'q'          => trim((string)$this->input->post('q')),
            'date_from'  => trim((string)$this->input->post('date_from')),
            'date_to'    => trim((string)$this->input->post('date_to')),
        );
        $result = array(
            'entries' => $this->Meetingmodel->get_hub_entries($filters),
            'kpis'    => $this->Meetingmodel->get_hub_kpis(),
        );
        $this->load->view('meeting/hub_cards', $result);
    }

    public function get_kpis_ajax()
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'status' => 'success',
            'kpis'   => $this->Meetingmodel->get_hub_kpis(),
        ));
    }

    public function get_entry($id = 0)
    {
        header('Content-Type: application/json; charset=utf-8');
        $row = $this->Meetingmodel->get_entry_full(intval($id));
        if (empty($row)) {
            echo json_encode(array('status' => 'error', 'message' => 'Entry not found.'));
            return;
        }
        echo json_encode(array('status' => 'success', 'data' => $row));
    }

    /**
     * 1-Click Quick Add (To-Do / Reminder / Work) from top bar.
     */
    public function quick_add()
    {
        header('Content-Type: application/json; charset=utf-8');
        $title = trim((string)$this->input->post('title'));
        if ($title === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Please enter a title or note.'));
            return;
        }
        $entry_type = trim((string)$this->input->post('entry_type'));
        if (!in_array($entry_type, array('Todo', 'Reminder', 'Work', 'Meeting', 'Audit'), true)) {
            $entry_type = 'Todo';
        }
        $priority = trim((string)$this->input->post('priority'));
        if (!in_array($priority, array('Urgent', 'High', 'Normal', 'Low'), true)) {
            $priority = 'Normal';
        }
        $prio_num = ($priority === 'Urgent') ? 1 : (($priority === 'High') ? 2 : (($priority === 'Normal') ? 3 : 4));
        $target_date = trim((string)$this->input->post('target_date'));
        $rem_time    = trim((string)$this->input->post('reminder_time'));
        $resp        = trim((string)$this->input->post('resp'));
        $dept        = trim((string)$this->input->post('department'));
        $uname       = (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id'));
        $today       = date('Y-m-d');

        $hdr = array(
            'entry_type'     => $entry_type,
            'title'          => $title,
            'department'     => $dept,
            'entry_date'     => $today,
            'chair_person'   => $uname,
            'participants'   => '',
            'review'         => $title,
            'current_status' => '',
            'action_taken'   => '',
            'resp'           => $resp !== '' ? $resp : $uname,
            'target_date'    => ($target_date !== '') ? $target_date : $today,
            'reminder_time'  => $rem_time,
            'comp_date'      => '0000-00-00',
            'status'         => 'Pending',
            'md_review'      => '',
            'priority'       => $prio_num,
            'priority_label' => $priority,
            'save_by'        => $uname,
            'save_date'      => $today,
        );
        $new_id = $this->Meetingmodel->save_hub_entry(0, $hdr, array());
        $tg_sent = false;
        if ($new_id > 0 && $hdr['target_date'] === $today) {
            $tg_res = $this->Meetingmodel->send_today_reminders_to_telegram(intval($this->session->userdata('company_id')) ?: 1, false, $new_id);
            $tg_sent = !empty($tg_res['sent_count']);
        }
        echo json_encode(array(
            'status'        => 'success',
            'id'            => $new_id,
            'telegram_sent' => $tg_sent,
            'message'       => "{$entry_type} added!" . ($tg_sent ? ' 📲 Sent to Telegram!' : ''),
        ));
    }

    /**
     * Full Save / Update (Meeting / Audit / Work / Reminder / To-Do + Unlimited Topic / Audit Points).
     */
    public function save_entry()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id           = intval($this->input->post('mom_id'));
        $entry_type   = trim((string)$this->input->post('entry_type'));
        $title        = trim((string)$this->input->post('title'));
        $department   = trim((string)$this->input->post('department'));
        $entry_date   = trim((string)$this->input->post('entry_date')) ?: date('Y-m-d');
        $target_date  = trim((string)$this->input->post('target_date')) ?: $entry_date;
        $rem_time     = trim((string)$this->input->post('reminder_time'));
        $chair_person = trim((string)$this->input->post('chair_person'));
        $participants = trim((string)$this->input->post('participants'));
        $resp         = trim((string)$this->input->post('resp'));
        $review       = trim((string)$this->input->post('review'));
        $action_taken = trim((string)$this->input->post('action_taken'));
        $status       = trim((string)$this->input->post('status'));
        $priority     = trim((string)$this->input->post('priority_label'));
        $md_review    = trim((string)$this->input->post('md_review'));
        $points_json  = (string)$this->input->post('points_json');

        if ($title === '' && $review === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Please enter a Title / Subject.'));
            return;
        }
        if ($title === '') {
            $title = mb_strimwidth($review, 0, 100, '...');
        }
        if (!in_array($entry_type, array('Meeting', 'Audit', 'Work', 'Reminder', 'Todo'), true)) {
            $entry_type = 'Meeting';
        }
        if (!in_array($status, array('Pending', 'Under Process', 'Completed'), true)) {
            $status = 'Pending';
        }
        if (!in_array($priority, array('Urgent', 'High', 'Normal', 'Low'), true)) {
            $priority = 'Normal';
        }
        $prio_num = ($priority === 'Urgent') ? 1 : (($priority === 'High') ? 2 : (($priority === 'Normal') ? 3 : 4));

        $points = json_decode($points_json, true);
        if (!is_array($points)) $points = array();

        // Auto-mark Completed if all multi-points are Completed (when >0 points exist)
        if (!empty($points)) {
            $done_cnt = 0; $valid_cnt = 0;
            foreach ($points as $p) {
                if (trim((string)($p['topic'] ?? '')) === '') continue;
                $valid_cnt++;
                if (($p['point_status'] ?? '') === 'Completed') $done_cnt++;
            }
            if ($valid_cnt > 0 && $done_cnt === $valid_cnt) {
                $status = 'Completed';
            } elseif ($done_cnt > 0 && $status === 'Pending') {
                $status = 'Under Process';
            }
        }

        $uname = (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id'));
        $today = date('Y-m-d');
        $comp_date = ($status === 'Completed') ? $today : '0000-00-00';

        $hdr = array(
            'entry_type'     => $entry_type,
            'title'          => $title,
            'department'     => $department,
            'entry_date'     => $entry_date,
            'chair_person'   => $chair_person,
            'participants'   => $participants,
            'review'         => $review !== '' ? $review : $title,
            'current_status' => '',
            'action_taken'   => $action_taken,
            'resp'           => $resp,
            'target_date'    => $target_date,
            'reminder_time'  => $rem_time,
            'comp_date'      => $comp_date,
            'status'         => $status,
            'md_review'      => $md_review,
            'priority'       => $prio_num,
            'priority_label' => $priority,
        );
        if ($id > 0) {
            $hdr['update_by']   = $uname;
            $hdr['update_date'] = $today;
        } else {
            $hdr['save_by']   = $uname;
            $hdr['save_date'] = $today;
        }

        $saved_id = $this->Meetingmodel->save_hub_entry($id, $hdr, $points);
        $tg_sent = false;
        if ($saved_id > 0 && $status !== 'Completed' && $target_date === $today) {
            $tg_res = $this->Meetingmodel->send_today_reminders_to_telegram(intval($this->session->userdata('company_id')) ?: 1, false, $saved_id);
            $tg_sent = !empty($tg_res['sent_count']);
        }
        echo json_encode(array(
            'status'        => 'success',
            'id'            => $saved_id,
            'telegram_sent' => $tg_sent,
            'message'       => (($id > 0) ? "{$entry_type} updated!" : "{$entry_type} saved!") . ($tg_sent ? ' 📲 Sent to Telegram!' : ''),
        ));
    }

    /**
     * 1-Click Manual Trigger: Push today's due (+ overdue) Reminders/Work OR a single card to Telegram.
     */
    public function send_today_telegram()
    {
        header('Content-Type: application/json; charset=utf-8');
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        $only_id = intval($this->input->post('mom_id'));
        if ($only_id > 0) {
            // Send single specific item regardless of target_date
            $res = $this->_send_single_entry_telegram($cid, $only_id);
            echo json_encode($res);
            return;
        }
        $res = $this->Meetingmodel->send_today_reminders_to_telegram($cid, true, 0);
        echo json_encode($res);
    }

    private function _send_single_entry_telegram($cid, $mom_id)
    {
        $row = $this->Meetingmodel->get_entry_full($mom_id);
        if (empty($row)) {
            return array('ok' => false, 'error' => 'Record not found.');
        }
        $this->load->model('Telegrammodel');
        $token = $this->Telegrammodel->get_token($cid);
        if ($token === '') return array('ok' => false, 'error' => 'Telegram bot token not configured.');

        $chat_ids = array();
        if ($this->db->table_exists('ai_telegram_groups')) {
            $grps = $this->db->query("SELECT chat_id FROM ai_telegram_groups WHERE company_id = ? AND is_active = 1", array($cid))->result_array();
            foreach ($grps as $g) { if (!empty($g['chat_id'])) $chat_ids[$g['chat_id']] = $g['chat_id']; }
        }
        if (empty($chat_ids) && $this->db->table_exists('ai_settings')) {
            $st = $this->db->select('telegram_allowed_user_ids')->where('company_id', $cid)->get('ai_settings')->row_array();
            foreach (explode(',', (string)($st['telegram_allowed_user_ids'] ?? '')) as $u) { if (trim($u) !== '') $chat_ids[trim($u)] = trim($u); }
        }
        if (empty($chat_ids)) return array('ok' => false, 'error' => 'No active Telegram chat connected.');

        $et = !empty($row['entry_type']) ? $row['entry_type'] : 'Work';
        $ttl = htmlspecialchars(!empty($row['title']) ? $row['title'] : mb_strimwidth((string)($row['review'] ?? ''), 0, 100, '...'), ENT_QUOTES, 'UTF-8');
        $lines = array(
            "🔔 <b>MetalCore {$et} Alert (#{$mom_id})</b>",
            "",
            "<b>{$ttl}</b>",
            "👤 Owner: " . htmlspecialchars($row['resp'] ?: '-', ENT_QUOTES, 'UTF-8') . (!empty($row['department']) ? (' • ' . htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8')) : ''),
            "📅 Target: " . ((!empty($row['target_date']) && $row['target_date'] !== '0000-00-00') ? date('d M Y', strtotime($row['target_date'])) : '-')
                . (!empty($row['reminder_time']) ? (' ⏰ ' . date('h:i A', strtotime($row['reminder_time']))) : '')
                . " | ⚡ " . htmlspecialchars($row['priority_label'] ?: 'Normal', ENT_QUOTES, 'UTF-8') . " | Status: " . htmlspecialchars($row['status'] ?: 'Pending', ENT_QUOTES, 'UTF-8'),
        );
        if (!empty($row['review']) && trim($row['review']) !== trim((string)($row['title'] ?? ''))) {
            $lines[] = "📝 " . htmlspecialchars(mb_strimwidth(trim($row['review']), 0, 220, '...'), ENT_QUOTES, 'UTF-8');
        }
        if (!empty($row['points'])) {
            $lines[] = "";
            $lines[] = "<b>Action Points:</b>";
            foreach ($row['points'] as $pt) {
                $chk = (($pt['point_status'] ?? '') === 'Completed') ? '✅' : '▫️';
                $lines[] = "{$chk} " . intval($pt['point_no']) . ". " . htmlspecialchars($pt['topic'], ENT_QUOTES, 'UTF-8')
                    . (!empty($pt['resp_person']) ? (' (' . htmlspecialchars($pt['resp_person'], ENT_QUOTES, 'UTF-8') . ')') : '');
            }
        }
        $msg = implode("\n", $lines);
        $any_ok = false; $err = '';
        foreach ($chat_ids as $chat_id) {
            $resp = $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $msg, 'parse_mode' => 'HTML'));
            if (!empty($resp['ok'])) $any_ok = true;
            else $err = (string)($resp['description'] ?? 'Telegram send failed');
        }
        if ($any_ok) {
            $this->db->where('mom_id', $mom_id)->update('mom', array('reminder_notified_date' => date('Y-m-d')));
            return array('ok' => true, 'sent_count' => 1, 'message' => "{$et} #{$mom_id} sent to Telegram!");
        }
        return array('ok' => false, 'error' => $err ?: 'Telegram send failed.');
    }

    public function toggle_status()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = intval($this->input->post('mom_id'));
        $new_st = trim((string)$this->input->post('status'));
        if ($id <= 0 || !in_array($new_st, array('Pending', 'Under Process', 'Completed'), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid request.'));
            return;
        }
        $uname = (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id'));
        $today = date('Y-m-d');
        $this->db->where('mom_id', $id)->update('mom', array(
            'status'      => $new_st,
            'comp_date'   => ($new_st === 'Completed') ? $today : '0000-00-00',
            'update_by'   => $uname,
            'update_date' => $today,
        ));
        echo json_encode(array('status' => 'success', 'new_status' => $new_st));
    }

    public function toggle_point_status()
    {
        header('Content-Type: application/json; charset=utf-8');
        $pid = intval($this->input->post('point_id'));
        $new_st = trim((string)$this->input->post('point_status'));
        if ($pid <= 0 || !in_array($new_st, array('Pending', 'Under Process', 'Completed'), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid point request.'));
            return;
        }
        $pt = $this->db->where('id', $pid)->get('mom_points')->row_array();
        if (empty($pt)) {
            echo json_encode(array('status' => 'error', 'message' => 'Point not found.'));
            return;
        }
        $today = date('Y-m-d');
        $this->db->where('id', $pid)->update('mom_points', array(
            'point_status' => $new_st,
            'comp_date'    => ($new_st === 'Completed') ? $today : null,
        ));

        // Auto-sync parent entry status based on points progress
        $mid = intval($pt['mom_id']);
        $stats = $this->db->query("SELECT COUNT(*) AS tot, SUM(CASE WHEN point_status='Completed' THEN 1 ELSE 0 END) AS done FROM mom_points WHERE mom_id = ?", array($mid))->row_array();
        $tot = intval($stats['tot'] ?? 0);
        $done = intval($stats['done'] ?? 0);
        if ($tot > 0) {
            $parent_st = ($done === $tot) ? 'Completed' : (($done > 0) ? 'Under Process' : 'Pending');
            $this->db->where('mom_id', $mid)->update('mom', array(
                'status'    => $parent_st,
                'comp_date' => ($parent_st === 'Completed') ? $today : '0000-00-00',
            ));
        }
        echo json_encode(array('status' => 'success', 'done' => $done, 'tot' => $tot));
    }

    public function delete_entry()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = intval($this->input->post('mom_id'));
        if ($id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid ID.'));
            return;
        }
        $this->Meetingmodel->delete_hub_entry($id);
        echo json_encode(array('status' => 'success', 'message' => 'Deleted successfully.'));
    }

    /* ---------------- STICKY NOTES AJAX ---------------- */
    public function sticky_create()
    {
        header('Content-Type: application/json; charset=utf-8');
        $color   = trim((string)$this->input->post('color')) ?: 'yellow';
        $title   = trim((string)$this->input->post('title'));
        $content = (string)$this->input->post('content');
        $note = $this->Meetingmodel->create_sticky_note($color, $title, $content);
        echo json_encode(array('status' => 'success', 'note' => $note));
    }

    public function sticky_save()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = intval($this->input->post('id'));
        if ($id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid sticky note ID.'));
            return;
        }
        $fields = array();
        if ($this->input->post('title') !== null)     $fields['title']     = (string)$this->input->post('title');
        if ($this->input->post('content') !== null)   $fields['content']   = (string)$this->input->post('content');
        if ($this->input->post('color') !== null)     $fields['color']     = (string)$this->input->post('color');
        if ($this->input->post('is_pinned') !== null) $fields['is_pinned'] = intval($this->input->post('is_pinned'));
        $this->Meetingmodel->save_sticky_note($id, $fields);
        echo json_encode(array('status' => 'success', 'saved_at' => date('h:i A')));
    }

    public function sticky_delete()
    {
        header('Content-Type: application/json; charset=utf-8');
        $id = intval($this->input->post('id'));
        if ($id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid sticky note ID.'));
            return;
        }
        $this->Meetingmodel->delete_sticky_note($id);
        echo json_encode(array('status' => 'success'));
    }

    /**
     * Clean White A4 Print view for MOM / Audit / Task Action Sheet
     */
    public function print_mom($id = 0)
    {
        $row = $this->Meetingmodel->get_entry_full(intval($id));
        if (empty($row)) {
            echo '<h3 style="font-family:sans-serif;padding:24px;color:#dc2626;">Record not found.</h3>';
            return;
        }
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        $this->load->view('meeting/print_mom', array('row' => $row, 'comp' => !empty($comp) ? $comp : array()));
    }
}
