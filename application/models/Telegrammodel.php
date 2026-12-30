<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Native Telegram Group Bot Engine
 * - Supports BOTH Live Localhost Polling (getUpdates) AND Production HTTPS Webhook
 * - Auto-discovers any Telegram Group (Purchase, Production, QC, Dispatch, Maintenance, Energy, HR)
 * - Downloads Photos / PDFs from Telegram -> Runs Aimodel::vision_analyze() -> Replies with Preview + Inline Confirm/Cancel Buttons (or Auto-Commits if enabled)
 */
class Telegrammodel extends CI_Model
{
    private static $dedup_ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Aimodel');
    }

    /**
     * Atomically claims (bot_role, update_id) BEFORE downloading files or invoking LLMs.
     * Prevents duplicate processing across webhook retries and concurrent pollers.
     */
    public function claim_update_id($bot_role, $update_id, $company_id = 1)
    {
        $uid = intval($update_id);
        if ($uid <= 0) return true;
        $role = strtolower(trim((string)$bot_role)) ?: 'chat';
        $cid  = intval($company_id) > 0 ? intval($company_id) : 1;

        if (!self::$dedup_ready) {
            self::$dedup_ready = true;
            $this->db->query("
                CREATE TABLE IF NOT EXISTS ai_telegram_processed_updates (
                    id BIGINT AUTO_INCREMENT PRIMARY KEY,
                    company_id INT NOT NULL DEFAULT 1,
                    bot_role VARCHAR(30) NOT NULL,
                    update_id BIGINT NOT NULL,
                    claimed_at DATETIME NOT NULL,
                    UNIQUE KEY uq_role_upd (bot_role, update_id),
                    KEY idx_claimed_at (claimed_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        $this->db->query(
            "INSERT IGNORE INTO ai_telegram_processed_updates (company_id, bot_role, update_id, claimed_at) VALUES (?, ?, ?, ?)",
            array($cid, $role, $uid, date('Y-m-d H:i:s'))
        );
        if ($this->db->affected_rows() !== 1) {
            return false;
        }

        if (mt_rand(1, 100) === 1) {
            @$this->db->query("DELETE FROM ai_telegram_processed_updates WHERE claimed_at < DATE_SUB(NOW(), INTERVAL 14 DAY)");
        }
        return true;
    }

    /**
     * Picks optimal Telegram PhotoSize (width <= 1600 when >= 1000px available) to cut download & OCR latency.
     */
    public function pick_optimal_photo($photos)
    {
        if (empty($photos) || !is_array($photos)) return array();
        $best_mid = null;
        $best_le1600 = null;
        foreach ($photos as $p) {
            if (!is_array($p) || empty($p['file_id'])) continue;
            $w = intval($p['width'] ?? 0);
            $h = intval($p['height'] ?? 0);
            $max_dim = max($w, $h);
            if ($w > 0 && $w <= 1600) {
                $best_le1600 = $p;
                if ($max_dim >= 1000) {
                    $best_mid = $p;
                }
            }
        }
        if ($best_mid !== null) return $best_mid;
        if ($best_le1600 !== null && max(intval($best_le1600['width'] ?? 0), intval($best_le1600['height'] ?? 0)) >= 800) {
            return $best_le1600;
        }
        $last = end($photos);
        return is_array($last) ? $last : array();
    }

    private function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    public function get_token($company_id = 0)
    {
        $cfg = $this->Aimodel->get_settings($company_id ?: $this->cid());
        return trim((string)($cfg['telegram_bot_token'] ?? ''));
    }

    public function save_bot_token($token, $company_id = 0)
    {
        $cid   = $company_id > 0 ? $company_id : $this->cid();
        $token = trim((string)$token);
        $this->Aimodel->get_settings($cid);

        $uname = '';
        if ($token !== '') {
            $me = $this->tg_request($token, 'getMe', array());
            if (empty($me['ok'])) {
                return array('ok' => false, 'error' => 'Invalid Telegram Bot Token: ' . ($me['description'] ?? ($me['error'] ?? 'Connection failed')));
            }
            $uname = $me['result']['username'] ?? '';
        }

        $this->db->where('company_id', $cid)->update('ai_settings', array(
            'telegram_bot_token'    => $token,
            'telegram_bot_username' => $uname,
            'updated_at'            => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'bot_username' => $uname);
    }

    public function tg_request($token, $method, $params = array())
    {
        if (trim((string)$token) === '') return array('ok' => false, 'error' => 'Telegram Bot Token is not configured.');
        if (!function_exists('curl_init')) return array('ok' => false, 'error' => 'PHP cURL extension is not enabled.');

        $url = 'https://api.telegram.org/bot' . $token . '/' . $method;
        $ch  = curl_init($url);
        $opts = array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
            CURLOPT_POSTFIELDS     => json_encode($params),
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_SSL_VERIFYPEER => false,
        );
        if (defined('CURL_IPRESOLVE_V4')) {
            $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        curl_close($ch);
        if ($err) return array('ok' => false, 'error' => 'cURL Error: ' . $err);
        $dec = json_decode((string)$resp, true);
        return is_array($dec) ? $dec : array('ok' => false, 'error' => 'Invalid response from Telegram API.');
    }

    public function download_tg_file($token, $file_id)
    {
        $info = $this->tg_request($token, 'getFile', array('file_id' => $file_id));
        if (empty($info['ok']) || empty($info['result']['file_path'])) {
            return array('ok' => false, 'error' => 'Unable to get file path from Telegram.');
        }
        $fpath = $info['result']['file_path'];
        $url   = 'https://api.telegram.org/file/bot' . $token . '/' . $fpath;
        $ch    = curl_init($url);
        $opts  = array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 40,
            CURLOPT_SSL_VERIFYPEER => false,
        );
        if (defined('CURL_IPRESOLVE_V4')) {
            $opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        curl_setopt_array($ch, $opts);
        $bin = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($err || $bin === false) return array('ok' => false, 'error' => 'Failed downloading Telegram file: ' . $err);

        // Compute SHA-256 hash on raw downloaded bytes BEFORE any GD resize/compression
        $raw_hash = hash('sha256', $bin);

        $ext = strtolower(pathinfo($fpath, PATHINFO_EXTENSION) ?: 'jpg');
        $mime_map = array('jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf');
        $mime = $mime_map[$ext] ?? 'image/jpeg';

        // Save copy locally under uploads/telegram_ai/ for audit & thumbnail view
        $dir = FCPATH . 'uploads/telegram_ai/';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $fname = 'tg_' . date('Ymd_His') . '_' . substr(md5($file_id), 0, 6) . '.' . $ext;
        @file_put_contents($dir . $fname, $bin);

        // Speed boost: if image > 550 KB and GD is available, downscale max side to 1600px JPEG q=84 for fast LLM upload
        $llm_bin  = $bin;
        $llm_mime = $mime;
        if ($mime !== 'application/pdf' && strlen($bin) > (550 * 1024) && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $src = @imagecreatefromstring($bin);
            if ($src !== false) {
                $sw = imagesx($src);
                $sh = imagesy($src);
                if ($sw > 0 && $sh > 0) {
                    $max_side = max($sw, $sh);
                    $scale = ($max_side > 1600) ? (1600.0 / $max_side) : 1.0;
                    $dw = max(1, (int)round($sw * $scale));
                    $dh = max(1, (int)round($sh * $scale));
                    $dst = @imagecreatetruecolor($dw, $dh);
                    if ($dst !== false) {
                        $white = imagecolorallocate($dst, 255, 255, 255);
                        imagefilledrectangle($dst, 0, 0, $dw, $dh, $white);
                        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dw, $dh, $sw, $sh);
                        ob_start();
                        imagejpeg($dst, null, 84);
                        $compressed = ob_get_clean();
                        imagedestroy($dst);
                        if (is_string($compressed) && strlen($compressed) > 0 && strlen($compressed) < strlen($bin)) {
                            $llm_bin  = $compressed;
                            $llm_mime = 'image/jpeg';
                        }
                    }
                }
                imagedestroy($src);
            }
        }

        return array(
            'ok'         => true,
            'base64'     => base64_encode($llm_bin),
            'file_hash'  => $raw_hash,
            'mime_type'  => $llm_mime,
            'local_file' => 'uploads/telegram_ai/' . $fname
        );
    }

    /* ---------- GROUP MAPPING CRUD ---------- */
    public function get_groups($company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        return $this->db->where('company_id', $cid)->order_by('id', 'DESC')->get('ai_telegram_groups')->result_array();
    }

    public function get_inbox($limit = 35, $company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        return $this->db->where('company_id', $cid)->order_by('id', 'DESC')->limit($limit)->get('ai_telegram_inbox')->result_array();
    }

    public function upsert_group($chat_id, $chat_title, $chat_type = 'group', $module_action = null, $auto_commit = null, $is_active = null, $company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        $chat_id = trim((string)$chat_id);
        if ($chat_id === '') return null;
        $now = date('Y-m-d H:i:s');

        $ex = $this->db->get_where('ai_telegram_groups', array('company_id' => $cid, 'chat_id' => $chat_id))->row_array();
        if ($ex) {
            $upd = array('last_seen_at' => $now);
            if ($chat_title !== '') $upd['chat_title'] = $chat_title;
            if ($module_action !== null) $upd['module_action'] = $module_action;
            if ($auto_commit !== null) $upd['auto_commit'] = intval($auto_commit) ? 1 : 0;
            if ($is_active !== null) $upd['is_active'] = intval($is_active) ? 1 : 0;
            $this->db->where('id', $ex['id'])->update('ai_telegram_groups', $upd);
            return $this->db->get_where('ai_telegram_groups', array('id' => $ex['id']))->row_array();
        }

        // Smart default module guess from Telegram Group Name!
        $guess = 'auto';
        $tl = strtolower($chat_title);
        if ($module_action !== null && $module_action !== '') {
            $guess = $module_action;
        } elseif (strpos($tl, 'purchase') !== false || strpos($tl, 'bill') !== false || strpos($tl, 'grn') !== false || strpos($tl, 'store') !== false) {
            $guess = 'create_purchase_invoice';
        } elseif (strpos($tl, 'production') !== false || strpos($tl, 'prod') !== false) {
            $guess = 'create_production_entry';
        } elseif (strpos($tl, 'rm qc') !== false || strpos($tl, 'incoming') !== false || strpos($tl, 'tc') !== false) {
            $guess = 'create_qc_rm_test';
        } elseif (strpos($tl, 'qc') !== false || strpos($tl, 'quality') !== false || strpos($tl, 'spool') !== false) {
            $guess = 'create_qc_fg_test';
        } elseif (strpos($tl, 'dispatch') !== false || strpos($tl, 'sale') !== false) {
            $guess = 'create_dispatch_invoice';
        } elseif (strpos($tl, 'maint') !== false || strpos($tl, 'breakdown') !== false) {
            $guess = 'create_breakdown';
        } elseif (strpos($tl, 'energy') !== false || strpos($tl, 'meter') !== false) {
            $guess = 'create_energy_reading';
        } elseif (strpos($tl, 'hr') !== false || strpos($tl, 'attend') !== false) {
            $guess = 'create_hr_attendance';
        } elseif (strpos($tl, 'gate') !== false || strpos($tl, 'rgp') !== false) {
            $guess = 'create_gate_pass';
        }

        $row = array(
            'company_id'    => $cid,
            'chat_id'       => $chat_id,
            'chat_title'    => $chat_title ?: ('Chat ' . $chat_id),
            'chat_type'     => $chat_type ?: 'group',
            'module_action' => $guess,
            'auto_commit'   => ($auto_commit !== null) ? (intval($auto_commit) ? 1 : 0) : 0,
            'is_active'     => ($is_active !== null) ? (intval($is_active) ? 1 : 0) : 0,
            'last_seen_at'  => $now,
            'created_at'    => $now,
        );
        $this->db->insert('ai_telegram_groups', $row);
        $row['id'] = intval($this->db->insert_id());
        return $row;
    }

    /* ---------- POLL UPDATES (WORKS ON LOCALHOST XAMPP!) ---------- */
    public function poll_updates($company_id = 0)
    {
        $cid   = $company_id > 0 ? $company_id : $this->cid();
        $cfg   = $this->Aimodel->get_settings($cid);
        $token = trim((string)($cfg['telegram_bot_token'] ?? ''));
        if ($token === '') return array('ok' => false, 'error' => 'Telegram Bot Token not set yet.');

        $offset = intval($cfg['telegram_last_update_id'] ?? 0) + 1;
        $res = $this->tg_request($token, 'getUpdates', array(
            'offset'          => $offset > 1 ? $offset : 0,
            'limit'           => 20,
            'timeout'         => 0,
            'allowed_updates' => array('message', 'channel_post', 'edited_message', 'callback_query', 'my_chat_member')
        ));
        if (empty($res['ok'])) {
            return array('ok' => false, 'error' => $res['description'] ?? ($res['error'] ?? 'Telegram getUpdates failed'));
        }

        $updates   = $res['result'] ?? array();
        $processed = 0;
        $max_uid   = intval($cfg['telegram_last_update_id'] ?? 0);
        $summaries = array();

        foreach ($updates as $u) {
            $uid = intval($u['update_id'] ?? 0);
            if ($uid > $max_uid) $max_uid = $uid;
            $out = $this->process_single_update($u, $cid);
            if (!empty($out['handled'])) {
                $processed++;
                if (!empty($out['note'])) $summaries[] = $out['note'];
            }
        }

        if ($max_uid > intval($cfg['telegram_last_update_id'] ?? 0)) {
            $this->db->where('company_id', $cid)->update('ai_settings', array('telegram_last_update_id' => $max_uid));
        }

        return array(
            'ok'        => true,
            'fetched'   => count($updates),
            'processed' => $processed,
            'last_uid'  => $max_uid,
            'notes'     => $summaries
        );
    }

    /* ---------- STRICT USER-ID WHITELIST CHECK ---------- */
    public function is_user_authorized($from_user_id, $company_id = 1)
    {
        $cfg = $this->Aimodel->get_settings($company_id > 0 ? $company_id : 1);
        $strict = !isset($cfg['telegram_strict_whitelist']) || intval($cfg['telegram_strict_whitelist']) === 1;
        $raw = trim((string)($cfg['telegram_allowed_user_ids'] ?? ''));
        if (!$strict || $raw === '') return true;

        $allowed = array_filter(array_map('trim', preg_split('/[\s,;]+/', $raw)));
        if (empty($allowed)) return true;
        $uid = trim((string)$from_user_id);
        return ($uid !== '' && in_array($uid, $allowed, true));
    }

    public function save_security($strict, $allowed_ids, $company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        $this->Aimodel->get_settings($cid);
        $clean_ids = implode(',', array_values(array_unique(array_filter(array_map(function($x){
            return preg_replace('/[^0-9\-]/', '', trim($x));
        }, preg_split('/[\s,;]+/', (string)$allowed_ids))))));

        $this->db->where('company_id', $cid)->update('ai_settings', array(
            'telegram_strict_whitelist' => intval($strict) ? 1 : 0,
            'telegram_allowed_user_ids' => $clean_ids,
            'updated_at'                => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'strict' => intval($strict) ? 1 : 0, 'allowed_user_ids' => $clean_ids);
    }

    /* ---------- PROCESS A SINGLE TELEGRAM UPDATE (POLL OR WEBHOOK) ---------- */
    public function process_single_update($u, $company_id = 1)
    {
        $cid   = $company_id > 0 ? $company_id : 1;
        $token = $this->get_token($cid);
        if ($token === '') return array('handled' => false);

        // Atomic update_id deduplication BEFORE any callback, file download, or LLM call
        $upd_id = intval($u['update_id'] ?? 0);
        if ($upd_id > 0 && !$this->claim_update_id('chat', $upd_id, $cid)) {
            return array('handled' => false, 'duplicate_update' => true);
        }

        // 1. Handle Inline Button Callback (✅ Confirm & Save OR ❌ Cancel)
        if (!empty($u['callback_query'])) {
            $cb_from = (string)($u['callback_query']['from']['id'] ?? '');
            if (!$this->is_user_authorized($cb_from, $cid)) {
                $this->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $u['callback_query']['id'] ?? '', 'text' => '🔒 Unauthorized user!', 'show_alert' => true));
                return array('handled' => true, 'blocked' => true, 'note' => 'Blocked unauthorized callback from user ' . $cb_from);
            }
            return $this->_handle_callback($u['callback_query'], $token, $cid);
        }

        // 2. Handle Bot Added to a Group (only if added by authorized user!)
        if (!empty($u['my_chat_member']['chat'])) {
            $add_from = (string)($u['my_chat_member']['from']['id'] ?? '');
            if (!$this->is_user_authorized($add_from, $cid)) {
                return array('handled' => true, 'blocked' => true, 'note' => 'Ignored unauthorized group add by ' . $add_from);
            }
            $ch = $u['my_chat_member']['chat'];
            $grp = $this->upsert_group($ch['id'], $ch['title'] ?? ($ch['username'] ?? 'Group'), $ch['type'] ?? 'group', null, null, null, $cid);
            return array('handled' => true, 'note' => 'Discovered group: ' . ($grp['chat_title'] ?? ''));
        }

        // 3. Handle Incoming Message / Channel Post (Photo / Document PDF / Text)
        $msg = $u['message'] ?? ($u['channel_post'] ?? ($u['edited_message'] ?? null));
        if (!$msg || empty($msg['chat'])) return array('handled' => false);

        // HARD SECURITY GATE: Block any unauthorized Telegram User ID BEFORE touching ERP or AI!
        $from_uid = (string)($msg['from']['id'] ?? $msg['chat']['id'] ?? '');
        if (!$this->is_user_authorized($from_uid, $cid)) {
            $this->tg_request($token, 'sendMessage', array(
                'chat_id'             => (string)$msg['chat']['id'],
                'text'                => "🔒 <b>Access Denied</b>\nThis is a private ERP bot locked by Strict Whitelist. Unauthorized users cannot access data or create entries.",
                'parse_mode'          => 'HTML',
                'reply_to_message_id' => intval($msg['message_id'] ?? 0)
            ));
            return array('handled' => true, 'blocked' => true, 'note' => 'Blocked unauthorized Telegram user ' . $from_uid);
        }

        $chat_id    = (string)$msg['chat']['id'];
        $chat_type  = $msg['chat']['type'] ?? 'group';
        $chat_title = $msg['chat']['title'] ?? trim(($msg['chat']['first_name'] ?? '') . ' ' . ($msg['chat']['last_name'] ?? ''));
        $msg_id     = intval($msg['message_id'] ?? 0);
        $sender     = trim(($msg['from']['first_name'] ?? '') . ' ' . ($msg['from']['last_name'] ?? '')) ?: ($msg['from']['username'] ?? 'Telegram User');
        $upd_id     = intval($u['update_id'] ?? 0);

        // Always register/update this group so it shows up in Metalcore's Group Mapping table!
        $grp = $this->upsert_group($chat_id, $chat_title, $chat_type, null, null, null, $cid);

        $text    = trim((string)($msg['text'] ?? ''));
        $caption = trim((string)($msg['caption'] ?? ''));

        // Handle /start or /help or /id commands nicely
        if ($text !== '' && (stripos($text, '/start') === 0 || stripos($text, '/help') === 0 || stripos($text, '/id') === 0)) {
            $reply = "🤖 <b>Metalcore ERP AI Bot Connected!</b>\n"
                   . "📌 <b>Group:</b> " . htmlspecialchars($grp['chat_title']) . "\n"
                   . "🆔 <b>Chat ID:</b> <code>{$chat_id}</code>\n"
                   . "⚙ <b>Mapped ERP Action:</b> <code>{$grp['module_action']}</code>\n"
                   . "🛡 <b>Mode:</b> " . (!empty($grp['auto_commit']) ? 'Auto-Save' : 'Preview + Confirm Button') . "\n\n"
                   . "📸 Send a <b>photo of a Bill / Register / QC Sheet / Meter</b> or type a command (e.g. <code>/erp Abc ke liye 200 kg 1.50mm GI 62A ka sale invoice bana do</code>).";
            $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $reply, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
            return array('handled' => true, 'note' => 'Replied to command in ' . $grp['chat_title']);
        }

        if (empty($grp['is_active'])) {
            return array('handled' => false);
        }

        // Detect photo or PDF document or explicit /erp text command
        $file_id        = '';
        $file_unique_id = '';
        $msg_type       = '';
        if (!empty($msg['photo']) && is_array($msg['photo'])) {
            $best           = $this->pick_optimal_photo($msg['photo']);
            $file_id        = $best['file_id'] ?? '';
            $file_unique_id = $best['file_unique_id'] ?? '';
            $msg_type       = 'photo';
        } elseif (!empty($msg['document']['file_id'])) {
            $dmime = strtolower((string)($msg['document']['mime_type'] ?? ''));
            if (strpos($dmime, 'image/') === 0 || $dmime === 'application/pdf') {
                $file_id        = $msg['document']['file_id'];
                $file_unique_id = $msg['document']['file_unique_id'] ?? '';
                $msg_type       = ($dmime === 'application/pdf') ? 'pdf' : 'photo';
            }
        } elseif ($text !== '' && ($chat_type === 'private' || stripos($text, '/erp') === 0 || stripos($text, '@') === 0)) {
            $msg_type = 'text';
            $caption  = preg_replace('/^\/erp\s*/i', '', $text);
        }

        if ($msg_type === '') {
            // Ignore casual group chatter without photo/PDF or /erp command!
            return array('handled' => false);
        }

        // Prevent duplicate processing on same update_id
        if ($upd_id > 0) {
            $dup = $this->db->get_where('ai_telegram_inbox', array('update_id' => $upd_id))->row_array();
            if ($dup) return array('handled' => false);
        }

        // Download file if photo/pdf + check duplicate photo BEFORE calling AI!
        $b64 = ''; $mime = ''; $local_file = ''; $file_hash = '';
        if ($file_id !== '') {
            // Fast check by Telegram file_unique_id first
            if ($file_unique_id !== '') {
                $dup0 = $this->Aimodel->check_duplicate_photo('', $file_unique_id);
                if ($dup0) {
                    $dmsg = ($dup0['state'] === 'Committed')
                        ? ("🚫 <b>Duplicate Photo Blocked!</b>\nYeh photo pehle hi ERP me save ho chuka hai (<b>" . htmlspecialchars($dup0['record_ref']) . "</b>, " . htmlspecialchars($dup0['created_at']) . "). Same photo se 2nd entry nahi banegi.")
                        : ("⚠️ <b>Duplicate Photo!</b>\nYeh photo abhi confirmation ke liye pending hai (Inbox #" . intval($dup0['inbox_id'] ?? 0) . "). Upar wale message par Confirm ya Cancel tap karein.");
                    $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $dmsg, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
                    return array('handled' => true, 'note' => 'Blocked duplicate photo (' . $dup0['state'] . ')');
                }
            }

            $dl = $this->download_tg_file($token, $file_id);
            if (!$dl['ok']) {
                $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => '❌ Could not download photo: ' . $dl['error'], 'reply_to_message_id' => $msg_id));
                return array('handled' => true, 'note' => 'Download failed');
            }
            $b64        = $dl['base64'];
            $file_hash  = $dl['file_hash'] ?? '';
            $mime       = $dl['mime_type'];
            $local_file = $dl['local_file'];

            // Exact SHA-256 byte-hash check (catches re-uploaded identical photos even with different file_unique_id!)
            $dup1 = $this->Aimodel->check_duplicate_photo($file_hash, $file_unique_id);
            if ($dup1) {
                $dmsg = ($dup1['state'] === 'Committed')
                    ? ("🚫 <b>Duplicate Photo Blocked!</b>\nYeh photo pehle hi ERP me save ho chuka hai (<b>" . htmlspecialchars($dup1['record_ref']) . "</b>, " . htmlspecialchars($dup1['created_at']) . "). Same photo se 2nd entry nahi banegi.")
                    : ("⚠️ <b>Duplicate Photo!</b>\nYeh photo abhi confirmation ke liye pending hai (Inbox #" . intval($dup1['inbox_id'] ?? 0) . "). Upar wale message par Confirm ya Cancel tap karein.");
                $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $dmsg, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
                return array('handled' => true, 'note' => 'Blocked duplicate photo by SHA-256 (' . $dup1['state'] . ')');
            }
        }

        // Run shared Vision AI Extractor!
        $module_hint = $grp['module_action'] ?: 'auto';
        $ai = $this->Aimodel->vision_analyze($caption, $b64, $mime, $module_hint, $cid, 'Telegram Bot', 'TG:' . $sender, $file_hash);

        $now = date('Y-m-d H:i:s');
        if (empty($ai['ok'])) {
            $err = $ai['error'] ?? 'AI extraction failed';
            $this->db->insert('ai_telegram_inbox', array(
                'company_id' => $cid, 'update_id' => $upd_id, 'chat_id' => $chat_id, 'chat_title' => $grp['chat_title'],
                'message_id' => $msg_id, 'sender_name' => $sender, 'msg_type' => $msg_type, 'caption_text' => $caption,
                'file_id' => $file_id, 'local_file' => $local_file, 'status' => 'Failed', 'error_text' => $err, 'created_at' => $now
            ));
            $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => "⚠️ Metalcore AI Error:\n" . $err, 'reply_to_message_id' => $msg_id));
            return array('handled' => true, 'note' => 'AI error: ' . $err);
        }

        // If user asked a report question -> reply with clean human-readable answer_text!
        if (($ai['intent'] ?? '') === 'query') {
            $qres = $ai['query_result'] ?? array();
            $ans  = !empty($qres['answer_text'])
                ? htmlspecialchars($qres['answer_text'])
                : htmlspecialchars(substr(json_encode($qres, JSON_UNESCAPED_UNICODE), 0, 1000));
            $qsum = $ans;
            $this->db->insert('ai_telegram_inbox', array(
                'company_id' => $cid, 'update_id' => $upd_id, 'chat_id' => $chat_id, 'chat_title' => $grp['chat_title'],
                'message_id' => $msg_id, 'sender_name' => $sender, 'msg_type' => $msg_type, 'caption_text' => $caption,
                'detected_action' => 'query:' . ($qres['report'] ?? ($ai['report'] ?? '')), 'explanation' => $qres['answer_text'] ?? ($ai['explanation'] ?? ''),
                'status' => 'Info', 'created_at' => $now, 'processed_at' => $now
            ));
            $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $qsum, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
            return array('handled' => true, 'note' => 'Replied report to ' . $grp['chat_title']);
        }

        // Action intent: Preview or Auto-Commit (ONLY if strict validation passes!)
        $action   = $ai['action'] ?? '';
        $payload  = $ai['payload'] ?? array();
        $preview  = $ai['preview'] ?? array();
        $prev_ok  = !empty($preview['ok']);
        $val_errs = !empty($preview['validation_errors']) && is_array($preview['validation_errors']) ? $preview['validation_errors'] : array();
        $prev_sum = $prev_ok ? ($preview['summary'] ?? 'Ready to save') : ($preview['error'] ?? 'Validation failed — missing required fields.');

        // Insert into ai_telegram_inbox
        $this->db->insert('ai_telegram_inbox', array(
            'company_id'      => $cid,
            'update_id'       => $upd_id,
            'chat_id'         => $chat_id,
            'chat_title'      => $grp['chat_title'],
            'message_id'      => $msg_id,
            'sender_name'     => $sender,
            'msg_type'        => $msg_type,
            'caption_text'    => $caption,
            'file_id'         => $file_id,
            'file_unique_id'  => $file_unique_id,
            'file_hash'       => $file_hash,
            'local_file'      => $local_file,
            'detected_action' => $action,
            'explanation'     => $ai['explanation'] ?? '',
            'payload_json'    => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'preview_summary' => $prev_sum,
            'status'          => $prev_ok ? 'Pending' : 'Failed',
            'error_text'      => $prev_ok ? '' : ($preview['error'] ?? ''),
            'created_at'      => $now,
        ));
        $inbox_id = intval($this->db->insert_id());

        // Auto-Commit mode (if enabled for this group AND preview passed!)
        if ($prev_ok && !empty($grp['auto_commit'])) {
            $commit = $this->commit_inbox_item($inbox_id, 'TG:' . $sender);
            $txt = !empty($commit['ok'])
                ? ("✅ <b>Auto-Saved to Metalcore ERP!</b>\n"
                   . "📌 <b>Action:</b> <code>{$action}</code>\n"
                   . "🧾 <b>Summary:</b> " . htmlspecialchars($commit['summary'] ?? '') . "\n"
                   . "🔖 <b>Ref:</b> <b>" . htmlspecialchars($commit['record_ref'] ?? '') . "</b>")
                : ("⚠️ Auto-save failed: " . htmlspecialchars($commit['error'] ?? 'Error'));
            $sent = $this->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $txt, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
            if (!empty($sent['result']['message_id'])) {
                $this->db->where('id', $inbox_id)->update('ai_telegram_inbox', array('reply_message_id' => intval($sent['result']['message_id'])));
            }
            return array('handled' => true, 'note' => 'Auto-saved #' . $inbox_id . ' (' . $action . ')');
        }

        // Safe Preview + Inline Confirm / Cancel Buttons in Telegram (OR Blocked Validation Report!)
        if ($prev_ok) {
            $msg_txt = "✨ <b>Metalcore AI Scanned Entry — Confirm?</b>\n"
                     . "📂 <b>Action:</b> <code>{$action}</code>\n"
                     . "📝 <b>Preview:</b> " . htmlspecialchars($prev_sum) . "\n"
                     . "💡 <b>AI Note:</b> " . htmlspecialchars($ai['explanation'] ?? '') . "\n"
                     . "👤 <b>Sent By:</b> " . htmlspecialchars($sender) . " (Inbox #{$inbox_id})";
        } else {
            $bullets = !empty($val_errs)
                ? ("• " . implode("\n• ", array_map('htmlspecialchars', $val_errs)))
                : ("• " . htmlspecialchars($prev_sum));
            $msg_txt = "🚫 <b>Entry Blocked — Validation Failed!</b>\n"
                     . "📂 <b>Action:</b> <code>{$action}</code>\n"
                     . "<b>Missing / Invalid Details:</b>\n" . $bullets . "\n\n"
                     . "📌 Please send a complete bill/register photo OR resend with caption (e.g. <code>Invoice No SB-105, Date 17-12-2026</code>) — or edit &amp; approve from ERP Inbox #{$inbox_id}.";
        }

        $send_params = array(
            'chat_id'             => $chat_id,
            'text'                => $msg_txt,
            'parse_mode'          => 'HTML',
            'reply_to_message_id' => $msg_id,
        );
        if ($prev_ok) {
            $send_params['reply_markup'] = array(
                'inline_keyboard' => array(
                    array(
                        array('text' => '✅ Confirm & Save to ERP', 'callback_data' => 'confirm:' . $inbox_id),
                        array('text' => '❌ Cancel', 'callback_data' => 'cancel:' . $inbox_id)
                    )
                )
            );
        }
        $sent = $this->tg_request($token, 'sendMessage', $send_params);
        if (!empty($sent['result']['message_id'])) {
            $this->db->where('id', $inbox_id)->update('ai_telegram_inbox', array('reply_message_id' => intval($sent['result']['message_id'])));
        }

        return array('handled' => true, 'note' => 'Queued #' . $inbox_id . ' for confirmation (' . $action . ')');
    }

    private function _handle_callback($cb, $token, $cid)
    {
        $cb_id   = $cb['id'] ?? '';
        $data    = (string)($cb['data'] ?? '');
        $chat_id = (string)($cb['message']['chat']['id'] ?? '');
        $msg_id  = intval($cb['message']['message_id'] ?? 0);
        $user    = trim(($cb['from']['first_name'] ?? '') . ' ' . ($cb['from']['last_name'] ?? '')) ?: 'Telegram User';

        if (strpos($data, 'confirm:') === 0) {
            $iid = intval(substr($data, 8));
            $res = $this->commit_inbox_item($iid, 'TG:' . $user);
            $this->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => !empty($res['ok']) ? 'Saved to Metalcore ERP!' : ('Error: ' . ($res['error'] ?? 'Failed'))));
            $new_txt = !empty($res['ok'])
                ? ("✅ <b>Saved to Metalcore ERP!</b>\n"
                   . "🧾 " . htmlspecialchars($res['summary'] ?? '') . "\n"
                   . "🔖 <b>Ref:</b> <b>" . htmlspecialchars($res['record_ref'] ?? '') . "</b>\n"
                   . "✔ Confirmed by " . htmlspecialchars($user))
                : ("❌ <b>Save Failed:</b> " . htmlspecialchars($res['error'] ?? 'Error'));
            if ($chat_id && $msg_id) {
                $this->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => $new_txt, 'parse_mode' => 'HTML'));
            }
            return array('handled' => true, 'note' => 'Confirmed inbox #' . $iid);
        }

        if (strpos($data, 'cancel:') === 0) {
            $iid = intval(substr($data, 7));
            $this->db->where('id', $iid)->update('ai_telegram_inbox', array('status' => 'Cancelled', 'processed_at' => date('Y-m-d H:i:s')));
            $this->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Cancelled.'));
            if ($chat_id && $msg_id) {
                $this->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => "❌ Cancelled by " . htmlspecialchars($user) . " (Inbox #{$iid}).", 'parse_mode' => 'HTML'));
            }
            return array('handled' => true, 'note' => 'Cancelled inbox #' . $iid);
        }

        // Inline Approval Workflow Matrix callbacks (PO / Advance / Leave)
        if (strpos($data, 'apv_ok:') === 0 || strpos($data, 'apv_no:') === 0) {
            $parts = explode(':', $data);
            $decision = ($parts[0] === 'apv_ok') ? 'approve' : 'reject';
            $apv_type = $parts[1] ?? '';
            $apv_id   = intval($parts[2] ?? 0);
            $this->load->model('Insightsmodel');
            $res = $this->Insightsmodel->apply_approval_action($apv_type, $apv_id, $decision, 'TG:' . $user);
            $this->tg_request($token, 'answerCallbackQuery', array(
                'callback_query_id' => $cb_id,
                'text' => !empty($res['ok']) ? ($decision === 'approve' ? 'Approved!' : 'Rejected!') : ('Error: ' . ($res['error'] ?? 'Failed')),
            ));
            $new_txt = !empty($res['ok'])
                ? (($decision === 'approve' ? '✅ <b>APPROVED</b>' : '❌ <b>REJECTED</b>') . "\n" . htmlspecialchars($res['summary'] ?? ''))
                : ("⚠️ <b>Action Failed:</b> " . htmlspecialchars($res['error'] ?? 'Error'));
            if ($chat_id && $msg_id) {
                $this->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => $new_txt, 'parse_mode' => 'HTML'));
            }
            return array('handled' => true, 'note' => "Approval {$decision} {$apv_type}#{$apv_id}");
        }

        return array('handled' => false);
    }

    public function commit_inbox_item($inbox_id, $actor = 'Admin', $override_payload = null)
    {
        $row = $this->db->get_where('ai_telegram_inbox', array('id' => intval($inbox_id)))->row_array();
        if (!$row) return array('ok' => false, 'error' => 'Inbox item not found.');
        if ($row['status'] === 'Committed') return array('ok' => true, 'record_id' => $row['record_id'], 'record_ref' => $row['record_ref'], 'summary' => 'Already saved (' . $row['record_ref'] . ')');

        $payload = is_array($override_payload) ? $override_payload : (json_decode((string)$row['payload_json'], true) ?: array());
        $res = $this->Aimodel->execute_action($row['detected_action'], $payload, 'commit', 'Telegram Bot', $actor, $row['file_hash'] ?? '');
        $now = date('Y-m-d H:i:s');

        if (!empty($res['ok'])) {
            $this->db->where('id', $row['id'])->update('ai_telegram_inbox', array(
                'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'status'       => 'Committed',
                'record_id'    => (string)($res['record_id'] ?? ''),
                'record_ref'   => (string)($res['record_ref'] ?? ''),
                'error_text'   => '',
                'processed_at' => $now
            ));
        } else {
            $this->db->where('id', $row['id'])->update('ai_telegram_inbox', array(
                'status'     => 'Failed',
                'error_text' => (string)($res['error'] ?? 'Commit failed')
            ));
        }
        return $res;
    }
}
