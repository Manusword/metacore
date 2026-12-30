<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Telegram Group Bot Controller
 * - Webhook endpoint (for public HTTPS / ngrok / Cloudflare Tunnel): POST index.php/Ai_telegram/webhook
 * - Live Localhost Poller (for XAMPP without HTTPS!): POST/GET index.php/Ai_telegram/poll_now
 * - CLI Continuous Worker: php index.php Ai_telegram worker_cli
 */
class Ai_telegram extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Aimodel');
        $this->load->model('Telegrammodel');
        $this->load->model('Meetingmodel');
        $this->load->model('Digestmodel');
        $this->load->model('Multibotmodel');
    }

    private function json_out($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function require_login()
    {
        if (is_cli()) return true;
        if (!$this->session->userdata('login_username')) {
            $this->json_out(array('ok' => false, 'error' => 'ERP login required.'), 401);
        }
        return true;
    }

    private function _ensure_master_col()
    {
        if ($this->db->table_exists('ai_settings') && !$this->db->field_exists('telegram_enabled', 'ai_settings')) {
            @$this->db->query("ALTER TABLE ai_settings ADD COLUMN telegram_enabled TINYINT(1) NOT NULL DEFAULT 1");
        }
    }

    private function _is_master_enabled($cid = 1)
    {
        $this->_ensure_master_col();
        if (!$this->db->table_exists('ai_settings')) return true;
        $row = $this->db->select('telegram_enabled')->get_where('ai_settings', array('company_id' => intval($cid) ?: 1))->row_array();
        if (empty($row) || !array_key_exists('telegram_enabled', $row)) return true;
        return intval($row['telegram_enabled']) === 1;
    }

    /* ---------- 0. MASTER ON/OFF SWITCH (FOR ONLINE vs OFFLINE SWITCHING) ---------- */
    public function toggle_master()
    {
        $this->require_login();
        $this->_ensure_master_col();
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $enable = isset($body['enabled']) ? (intval($body['enabled']) === 1 ? 1 : 0) : ($this->_is_master_enabled($cid) ? 0 : 1);

        $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_enabled' => $enable));
        $cleared = 0;
        if ($enable === 0) {
            // Also clear webhook on main bot & all dedicated bots so Telegram stops pushing here
            $main_tok = $this->Telegrammodel->get_token($cid);
            if ($main_tok !== '') {
                $this->Telegrammodel->tg_request($main_tok, 'deleteWebhook', array('drop_pending_updates' => false));
                $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_webhook_url' => ''));
                $cleared++;
            }
            if ($this->db->table_exists('ai_telegram_bots')) {
                $bots = $this->db->get_where('ai_telegram_bots', array('company_id' => $cid))->result_array();
                foreach ($bots as $b) {
                    $btok = trim((string)($b['bot_token'] ?? ''));
                    if ($btok !== '') {
                        $this->Telegrammodel->tg_request($btok, 'deleteWebhook', array('drop_pending_updates' => false));
                        $this->db->where('id', intval($b['id']))->update('ai_telegram_bots', array('webhook_url' => ''));
                        $cleared++;
                    }
                }
            }
        }
        $this->json_out(array(
            'ok'             => true,
            'master_enabled' => ($enable === 1),
            'cleared_hooks'  => $cleared,
            'message'        => ($enable === 1)
                ? 'Telegram Bots turned ON on this server!'
                : "Telegram Bots turned OFF on this server ({$cleared} webhook(s) cleared, polling/cron paused)!"
        ));
    }

    /* ---------- 1. PUBLIC TELEGRAM WEBHOOK RECEIVER (MAIN + DEDICATED BOTS) ---------- */
    public function webhook($role = 'chat')
    {
        @session_write_close();
        if (!$this->_is_master_enabled(1)) {
            $this->json_out(array('ok' => true, 'skipped' => 'master_off'));
        }
        $role = strtolower(trim((string)($role ?: 'chat')));
        $raw  = file_get_contents('php://input');
        $upd  = json_decode((string)$raw, true);

        // Flush HTTP 200 {"ok":true} early so Telegram never times out or retries during Vision OCR / LLM calls
        @ignore_user_abort(true);
        if (function_exists('set_time_limit')) @set_time_limit(120);
        $ack = json_encode(array('ok' => true, 'role' => $role), JSON_UNESCAPED_UNICODE);
        if (!is_cli() && !headers_sent()) {
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            http_response_code(200);
            header('Content-Type: application/json; charset=utf-8');
            header('Connection: close');
            header('Content-Length: ' . strlen($ack));
            echo $ack;
            @flush();
            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }
        }

        if (is_array($upd)) {
            try {
                $this->Multibotmodel->process_bot_update($role, $upd, 1);
            } catch (Throwable $e) {
                log_message('error', 'Ai_telegram webhook error [' . $role . ']: ' . $e->getMessage());
            }
        }
        if (!is_cli()) {
            exit;
        }
        $this->json_out(array('ok' => true, 'role' => $role));
    }

    /* ---------- 2. LIVE LOCALHOST POLLER (MAIN + ALL 4 DEDICATED BOTS) ---------- */
    public function poll_now()
    {
        $this->require_login();
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        if (!$this->_is_master_enabled($cid)) {
            $this->json_out(array('ok' => false, 'master_enabled' => false, 'error' => 'Telegram Bots are turned OFF on this server. Click ON button to resume.'));
        }
        $res = $this->Telegrammodel->poll_updates($cid);
        $mb  = $this->Multibotmodel->poll_all_dedicated_bots($cid);
        $res['processed'] = intval($res['processed'] ?? 0) + intval($mb['processed'] ?? 0);
        $res['notes'] = array_merge($res['notes'] ?? array(), $mb['notes'] ?? array());
        $res['groups'] = $this->Telegrammodel->get_groups($cid);
        $res['inbox']  = $this->Telegrammodel->get_inbox(25, $cid);
        $this->json_out($res);
    }

    /* ---------- 3. CLI BACKGROUND WORKER FOR WINDOWS XAMPP ---------- */
    public function worker_cli()
    {
        if (!is_cli()) { show_404(); return; }
        $log_dir  = FCPATH . 'uploads/telegram_ai/';
        if (!is_dir($log_dir)) @mkdir($log_dir, 0775, true);
        $log_file = $log_dir . 'bot_worker.log';
        $pid_file = $log_dir . 'bot_worker.pid';
        @file_put_contents($pid_file, (string)getmypid());

        $log = function($msg) use ($log_file) {
            $line = "[" . date('Y-m-d H:i:s') . "] " . $msg . "\n";
            echo $line;
            @file_put_contents($log_file, $line, FILE_APPEND);
        };

        $log("Metalcore Telegram Bot Worker started (PID " . getmypid() . ") — works even when browser is closed!");
        while (true) {
            try {
                // Reconnect MySQL safely if idle
                if (isset($this->db)) $this->db->reconnect();
                if (!$this->_is_master_enabled(1)) {
                    $log("Paused: Telegram Bots Master Switch is OFF.");
                    sleep(5);
                    continue;
                }
                $res = $this->Telegrammodel->poll_updates(1);
                $this->Multibotmodel->poll_all_dedicated_bots(1);
                $this->Meetingmodel->send_today_reminders_to_telegram(1, false);
                $this->Digestmodel->dispatch_scheduled_digest(1, false);
                if (!empty($res['processed'])) {
                    $log("Processed {$res['processed']} update(s): " . implode(' | ', $res['notes'] ?? array()));
                } elseif (empty($res['ok'])) {
                    $log("Waiting: " . ($res['error'] ?? 'Not configured'));
                    sleep(5);
                }
            } catch (Throwable $e) {
                $log("Error: " . $e->getMessage());
                sleep(5);
            }
            sleep(3);
        }
    }

    /* ---------- 3B. CPANEL 24x7 CRON POLLER (CLI OR TOKEN-PROTECTED HTTPS CRON) ---------- */
    public function poll_cron()
    {
        if (!is_cli()) { show_404(); return; }
        $this->_run_cron_loop(54);
    }

    public function poll_tick($key = '')
    {
        @session_write_close();
        $cid = 1;
        $token = $this->Telegrammodel->get_token($cid);
        $expected = ($token !== '') ? substr(sha1('mc_tg_cron_' . $token), 0, 20) : '';
        $provided = trim((string)($key !== '' ? $key : $this->input->get('key')));
        if ($expected === '' || !hash_equals($expected, $provided)) {
            $this->json_out(array('ok' => false, 'error' => 'Unauthorized'), 403);
        }
        if (function_exists('set_time_limit')) @set_time_limit(65);
        $once = ($this->input->get('once') === '1');
        $stats = $this->_run_cron_loop($once ? 0 : 50);
        $this->json_out($stats);
    }

    private function _run_cron_loop($duration_sec = 50)
    {
        $lock_path = APPPATH . 'cache/tg_cron.lock';
        $fp = @fopen($lock_path, 'c+');
        if (!$fp || !flock($fp, LOCK_EX | LOCK_NB)) {
            return array('ok' => true, 'skipped' => 'already_running');
        }

        $cid = 1;
        if (!$this->_is_master_enabled($cid)) {
            return array('ok' => true, 'skipped' => 'master_off');
        }
        $end_time = time() + max(0, intval($duration_sec));
        $total_processed = 0;
        $loops = 0;
        $last_err = '';
        $webhook_cleared = false;

        try {
            // Check & dispatch any due-today Reminders / Work / Tasks + Morning/Evening Factory Digest
            try {
                $this->Meetingmodel->send_today_reminders_to_telegram($cid, false);
                $this->Digestmodel->dispatch_scheduled_digest($cid, false);
            } catch (Throwable $re) {
                log_message('error', 'Meeting reminder / digest telegram push error: ' . $re->getMessage());
            }

            do {
                $loops++;
                if (isset($this->db)) {
                    $this->db->reconnect();
                }
                $res = $this->Telegrammodel->poll_updates($cid);
                try { $this->Multibotmodel->poll_all_dedicated_bots($cid); } catch (Throwable $me) {}
                if (empty($res['ok'])) {
                    $last_err = (string)($res['error'] ?? 'poll_failed');
                    // If a blocked webhook is preventing getUpdates, auto-delete webhook once
                    if (stripos($last_err, 'webhook') !== false) {
                        $token = $this->Telegrammodel->get_token($cid);
                        if ($token !== '') {
                            $this->Telegrammodel->tg_request($token, 'deleteWebhook', array('drop_pending_updates' => false));
                            $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_webhook_url' => ''));
                            $webhook_cleared = true;
                            $last_err = '';
                            continue;
                        }
                    }
                    if ($duration_sec > 0 && time() < $end_time) sleep(5);
                } else {
                    $total_processed += intval($res['processed'] ?? 0);
                    $last_err = '';
                    if ($duration_sec > 0 && time() < $end_time) sleep(3);
                }
            } while ($duration_sec > 0 && time() < $end_time);
        } catch (Throwable $e) {
            $last_err = $e->getMessage();
            log_message('error', 'Ai_telegram cron loop error: ' . $last_err);
        }

        flock($fp, LOCK_UN);
        fclose($fp);

        return array(
            'ok'              => ($last_err === ''),
            'loops'           => $loops,
            'processed'       => $total_processed,
            'webhook_cleared' => $webhook_cleared,
            'error'           => $last_err,
            'time'            => date('Y-m-d H:i:s'),
        );
    }

    /* ---------- 4. SAVE BOT TOKEN & TEST CONNECTION ---------- */
    public function save_bot()
    {
        $this->require_login();
        $cid   = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $body  = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $token = trim((string)($body['telegram_bot_token'] ?? ''));
        $res   = $this->Telegrammodel->save_bot_token($token, $cid);
        $this->json_out($res, !empty($res['ok']) ? 200 : 400);
    }

    /* ---------- 4B. SAVE STRICT WHITELIST SECURITY LOCK ---------- */
    public function save_security()
    {
        $this->require_login();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $cid  = intval($this->session->userdata('company_id')) ?: 1;
        $res  = $this->Telegrammodel->save_security(
            isset($body['strict']) ? intval($body['strict']) : 1,
            $body['allowed_user_ids'] ?? '',
            $cid
        );
        $this->json_out($res);
    }

    /* ---------- 5. SAVE / UPDATE GROUP -> MODULE MAPPING ---------- */
    public function save_group()
    {
        $this->require_login();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $cid  = intval($this->session->userdata('company_id')) ?: 1;
        $grp  = $this->Telegrammodel->upsert_group(
            $body['chat_id'] ?? '',
            $body['chat_title'] ?? '',
            $body['chat_type'] ?? 'group',
            $body['module_action'] ?? 'auto',
            isset($body['auto_commit']) ? intval($body['auto_commit']) : 0,
            isset($body['is_active']) ? intval($body['is_active']) : 1,
            $cid
        );
        if (!$grp) $this->json_out(array('ok' => false, 'error' => 'chat_id is required.'), 400);
        $this->json_out(array('ok' => true, 'group' => $grp));
    }

    public function delete_group()
    {
        $this->require_login();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $id   = intval($body['id'] ?? 0);
        if ($id > 0) $this->db->where('id', $id)->delete('ai_telegram_groups');
        $this->json_out(array('ok' => true));
    }

    /* ---------- 6. APPROVE / CANCEL INBOX ITEM FROM ERP UI ---------- */
    public function inbox_action()
    {
        $this->require_login();
        $user = (string)($this->session->userdata('login_username') ?: 'Admin');
        @session_write_close();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $id   = intval($body['id'] ?? 0);
        $op   = strtolower(trim((string)($body['op'] ?? 'commit')));

        if ($op === 'cancel') {
            $this->db->where('id', $id)->update('ai_telegram_inbox', array('status' => 'Cancelled', 'processed_at' => date('Y-m-d H:i:s')));
            $this->json_out(array('ok' => true, 'summary' => 'Cancelled'));
        }

        $override = isset($body['payload']) && is_array($body['payload']) ? $body['payload'] : null;
        $res = $this->Telegrammodel->commit_inbox_item($id, $user, $override);
        $this->json_out($res, !empty($res['ok']) ? 200 : 422);
    }

    /* ---------- 7. WEBHOOK MANAGEMENT (FOR LIVE HTTPS HOSTING) ---------- */
    public function set_webhook()
    {
        $this->require_login();
        $cid   = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $body  = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $token = $this->Telegrammodel->get_token($cid);
        $url   = trim((string)($body['webhook_url'] ?? ''));
        if ($url === '') {
            $res = $this->Telegrammodel->tg_request($token, 'deleteWebhook', array('drop_pending_updates' => false));
            $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_webhook_url' => ''));
            $this->json_out(array('ok' => !empty($res['ok']), 'mode' => 'polling', 'message' => 'Webhook removed — Localhost Polling Mode enabled!'));
        }
        $res = $this->Telegrammodel->tg_request($token, 'setWebhook', array('url' => $url));
        if (!empty($res['ok'])) {
            $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_webhook_url' => $url));
        }
        $this->json_out($res, !empty($res['ok']) ? 200 : 400);
    }

    /* ---------- 8. SEND LIVE FACTORY DIGEST NOW (1-CLICK OWNER PUSH) ---------- */
    public function send_digest_now()
    {
        $this->require_login();
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $res = $this->Digestmodel->dispatch_scheduled_digest($cid, true);
        $this->json_out($res, 200);
    }

    /* ---------- 8B. DEDICATED 9:00 AM / 8:00 PM CRON ENDPOINT (CLI OR HTTPS CRON) ---------- */
    public function morning_digest_cron($key = '')
    {
        @session_write_close();
        @date_default_timezone_set('Asia/Kolkata');
        $cid = 1;
        if (!is_cli()) {
            $token = $this->Telegrammodel->get_token($cid);
            $expected = ($token !== '') ? substr(sha1('mc_tg_cron_' . $token), 0, 20) : '';
            $provided = trim((string)($key !== '' ? $key : $this->input->get('key')));
            if ($expected === '' || !hash_equals($expected, $provided)) {
                $this->json_out(array('ok' => false, 'error' => 'Unauthorized'), 403);
            }
        }
        if (!$this->_is_master_enabled($cid)) {
            $out = array('ok' => true, 'skipped' => 'master_off');
            if (is_cli()) { echo json_encode($out) . "\n"; return; }
            $this->json_out($out, 200);
        }
        $rem = array();
        try { $rem = $this->Meetingmodel->send_today_reminders_to_telegram($cid, false); } catch (Throwable $e) {}
        $dig = $this->Digestmodel->dispatch_scheduled_digest($cid, false);
        $out = array('ok' => true, 'time_ist' => date('Y-m-d H:i:s'), 'reminders' => $rem, 'digest' => $dig);
        if (is_cli()) { echo json_encode($out) . "\n"; return; }
        $this->json_out($out, 200);
    }

    /* ---------- 9. 5-BOT DEDICATED MANAGER ENDPOINTS ---------- */
    public function bots_list()
    {
        $this->require_login();
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $this->json_out(array(
            'ok'             => true,
            'master_enabled' => $this->_is_master_enabled($cid),
            'bots'           => $this->Multibotmodel->get_all_bots($cid)
        ));
    }

    public function bot_save()
    {
        $this->require_login();
        $cid  = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $res  = $this->Multibotmodel->save_bot(
            $body['bot_role'] ?? '',
            $body['bot_token'] ?? '',
            $body['save_mode'] ?? 'confirm',
            isset($body['is_active']) ? intval($body['is_active']) : 1,
            $cid
        );
        $this->json_out($res, !empty($res['ok']) ? 200 : 400);
    }

    public function bot_set_webhook()
    {
        $this->require_login();
        $cid  = intval($this->session->userdata('company_id')) ?: 1;
        @session_write_close();
        $body = json_decode((string)file_get_contents('php://input'), true) ?: $this->input->post(null, false);
        $res  = $this->Multibotmodel->set_bot_webhook($body['bot_role'] ?? '', $body['webhook_url'] ?? '', $cid);
        $this->json_out($res, !empty($res['ok']) ? 200 : 400);
    }
}
