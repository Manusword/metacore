<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — 5-Bot Dedicated Telegram Orchestrator
 *   1. chat       -> @Metalcore27bot (Reports, Q&A, Meetings, Reminders, Approvals)
 *   2. purchase   -> Purchase Invoice / GRN Bot (Photo/PDF -> Auto-Create Product if missing -> Save Invoice)
 *   3. production -> Production Register Bot (Photo -> Rope/Strand Production Entry)
 *   4. qc         -> QC Testing Register Bot (Photo -> Spool QC Inspection Entry)
 *   5. dispatch   -> Interactive Dispatch Invoice Bot (Customer Name -> Pending Schedule Items -> Item# Qty -> Invoice)
 */
class Multibotmodel extends CI_Model
{
    private static $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Aimodel');
        $this->load->model('Telegrammodel');
    }

    public function ensure_tables($cid = 1)
    {
        if (self::$ready) return true;
        self::$ready = true;
        $cid = intval($cid) ?: 1;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS ai_telegram_bots (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                bot_role VARCHAR(30) NOT NULL,
                bot_label VARCHAR(100) NOT NULL,
                bot_desc VARCHAR(255) DEFAULT '',
                bot_token VARCHAR(255) DEFAULT '',
                bot_username VARCHAR(100) DEFAULT '',
                save_mode VARCHAR(20) NOT NULL DEFAULT 'confirm',
                webhook_url VARCHAR(255) DEFAULT '',
                last_update_id BIGINT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bot_role (company_id, bot_role)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS ai_telegram_bot_sessions (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                bot_role VARCHAR(30) NOT NULL,
                chat_id VARCHAR(64) NOT NULL,
                step VARCHAR(40) NOT NULL DEFAULT 'idle',
                state_json LONGTEXT NULL,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_bot_sess (company_id, bot_role, chat_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Auto-seed the 5 dedicated bot slots (syncing existing @Metalcore27bot token into 'chat')
        $cfg = $this->Aimodel->get_settings($cid);
        $main_tok = trim((string)($cfg['telegram_bot_token'] ?? ''));
        $main_un  = trim((string)($cfg['telegram_bot_username'] ?? ''));
        $main_wh  = trim((string)($cfg['telegram_webhook_url'] ?? ''));

        $defaults = array(
            array('chat',       'Owner Chat & Reports Bot',   'Ask Sales/Purchase/Stock Q&A, Reports, Meetings, Reminders & Approvals', $main_tok, $main_un, $main_wh),
            array('purchase',   'Purchase Entry Bot',         'Send Invoice Photo/PDF → Auto-Creates missing Product → Saves Purchase Invoice', '', '', ''),
            array('production', 'Production Register Bot',    'Send Production Register Photo → Saves Wire Rope / Strand Production Entry', '', '', ''),
            array('qc',         'QC Testing Register Bot',    'Send QC Register Photo → Saves Spool / Coil QC Inspection Entry', '', '', ''),
            array('dispatch',   'Dispatch Invoice Bot',       'Type Customer Name → Pick Pending Schedule Items & Qty → Creates Sale Invoice', '', '', ''),
            array('todo',       'AI To-Do List Bot',          'Write anything rough/Hinglish → AI corrects wording, date & priority → Adds to To-Do List', '', '', ''),
        );

        foreach ($defaults as $d) {
            list($role, $lbl, $desc, $tok, $un, $wh) = $d;
            $ex = $this->db->get_where('ai_telegram_bots', array('company_id' => $cid, 'bot_role' => $role))->row_array();
            if (empty($ex)) {
                $this->db->insert('ai_telegram_bots', array(
                    'company_id'   => $cid,
                    'bot_role'     => $role,
                    'bot_label'    => $lbl,
                    'bot_desc'     => $desc,
                    'bot_token'    => $tok,
                    'bot_username' => $un,
                    'webhook_url'  => $wh,
                    'save_mode'    => 'confirm',
                    'is_active'    => 1,
                ));
            } elseif ($role === 'chat' && empty($ex['bot_token']) && $main_tok !== '') {
                $this->db->where('id', intval($ex['id']))->update('ai_telegram_bots', array(
                    'bot_token'    => $main_tok,
                    'bot_username' => $main_un,
                    'webhook_url'  => $main_wh,
                ));
            }
        }
        return true;
    }

    public function get_all_bots($cid = 1)
    {
        $this->ensure_tables($cid);
        $rows = $this->db->query("
            SELECT * FROM ai_telegram_bots
            WHERE company_id = ?
            ORDER BY FIELD(bot_role, 'chat', 'purchase', 'production', 'qc', 'dispatch', 'todo')
        ", array(intval($cid) ?: 1))->result_array();
        foreach ($rows as &$r) {
            $r['has_token'] = !empty(trim((string)$r['bot_token']));
            $r['token_masked'] = $r['has_token'] ? (substr($r['bot_token'], 0, 8) . '••••' . substr($r['bot_token'], -4)) : '';
            $r['bot_token'] = ''; // never expose full secret token to UI
        }
        unset($r);
        return $rows;
    }

    public function get_bot_by_role($role, $cid = 1)
    {
        $this->ensure_tables($cid);
        $role = strtolower(trim((string)$role));
        return $this->db->get_where('ai_telegram_bots', array('company_id' => intval($cid) ?: 1, 'bot_role' => $role))->row_array();
    }

    public function save_bot($role, $token, $save_mode = 'confirm', $is_active = 1, $cid = 1)
    {
        $this->ensure_tables($cid);
        $cid = intval($cid) ?: 1;
        $role = strtolower(trim((string)$role));
        $bot = $this->get_bot_by_role($role, $cid);
        if (empty($bot)) return array('ok' => false, 'error' => 'Invalid bot role.');

        $tok = trim((string)$token);
        $upd = array(
            'save_mode'  => ($save_mode === 'auto') ? 'auto' : 'confirm',
            'is_active'  => intval($is_active) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($tok !== '') {
            $me = $this->Telegrammodel->tg_request($tok, 'getMe', array());
            if (empty($me['ok'])) {
                return array('ok' => false, 'error' => 'Invalid Bot Token: ' . ($me['description'] ?? ($me['error'] ?? 'Verification failed')));
            }
            $upd['bot_token'] = $tok;
            $upd['bot_username'] = (string)($me['result']['username'] ?? '');
            $upd['last_update_id'] = 0;

            // Keep legacy ai_settings synced when saving main 'chat' bot
            if ($role === 'chat') {
                $this->db->where('company_id', $cid)->update('ai_settings', array(
                    'telegram_bot_token'    => $tok,
                    'telegram_bot_username' => $upd['bot_username'],
                    'updated_at'            => date('Y-m-d H:i:s'),
                ));
            }
        }
        $this->db->where('id', intval($bot['id']))->update('ai_telegram_bots', $upd);
        $fresh = $this->get_bot_by_role($role, $cid);
        return array('ok' => true, 'bot_role' => $role, 'bot_username' => $fresh['bot_username'], 'save_mode' => $fresh['save_mode']);
    }

    public function set_bot_webhook($role, $webhook_url = '', $cid = 1)
    {
        $bot = $this->get_bot_by_role($role, $cid);
        if (empty($bot) || empty($bot['bot_token'])) return array('ok' => false, 'error' => 'Bot token not saved yet.');
        $url = trim((string)$webhook_url);
        if ($url === '') {
            $res = $this->Telegrammodel->tg_request($bot['bot_token'], 'deleteWebhook', array('drop_pending_updates' => false));
            $this->db->where('id', intval($bot['id']))->update('ai_telegram_bots', array('webhook_url' => ''));
            return array('ok' => !empty($res['ok']), 'mode' => 'polling');
        }
        $res = $this->Telegrammodel->tg_request($bot['bot_token'], 'setWebhook', array('url' => $url));
        if (!empty($res['ok'])) {
            $this->db->where('id', intval($bot['id']))->update('ai_telegram_bots', array('webhook_url' => $url));
        }
        return $res;
    }

    /* ---------- POLL ALL DEDICATED BOTS (EXCLUSING 'chat' WHICH USES EXISTING POLL) ---------- */
    public function poll_all_dedicated_bots($cid = 1)
    {
        $this->ensure_tables($cid);
        $cid = intval($cid) ?: 1;
        $bots = $this->db->query("
            SELECT * FROM ai_telegram_bots
            WHERE company_id = ? AND bot_role != 'chat' AND is_active = 1 AND bot_token != ''
        ", array($cid))->result_array();

        $total_processed = 0;
        $notes = array();
        foreach ($bots as $bot) {
            $offset = intval($bot['last_update_id']) + 1;
            $res = $this->Telegrammodel->tg_request($bot['bot_token'], 'getUpdates', array(
                'offset'          => $offset,
                'limit'           => 10,
                'timeout'         => 0,
                'allowed_updates' => array('message', 'callback_query'),
            ));
            if (empty($res['ok']) || empty($res['result'])) continue;
            $max_id = intval($bot['last_update_id']);
            foreach ($res['result'] as $u) {
                $uid = intval($u['update_id'] ?? 0);
                if ($uid > $max_id) $max_id = $uid;
                $r = $this->process_bot_update($bot['bot_role'], $u, $cid);
                if (!empty($r['handled'])) {
                    $total_processed++;
                    if (!empty($r['note'])) $notes[] = "[{$bot['bot_role']}] " . $r['note'];
                }
            }
            if ($max_id > intval($bot['last_update_id'])) {
                $this->db->where('id', intval($bot['id']))->update('ai_telegram_bots', array('last_update_id' => $max_id));
            }
        }
        return array('ok' => true, 'processed' => $total_processed, 'notes' => $notes);
    }

    /* ---------- PROCESS UPDATE FOR A SPECIFIC DEDICATED BOT ROLE ---------- */
    public function process_bot_update($role, $u, $cid = 1)
    {
        $role = strtolower(trim((string)$role));
        if ($role === 'chat') {
            return $this->Telegrammodel->process_single_update($u, $cid);
        }
        $bot = $this->get_bot_by_role($role, $cid);
        if (empty($bot) || empty($bot['bot_token'])) return array('handled' => false);
        $token = $bot['bot_token'];

        // Inline button callback
        if (!empty($u['callback_query'])) {
            $cb = $u['callback_query'];
            $from_uid = (string)($cb['from']['id'] ?? '');
            if (!$this->Telegrammodel->is_user_authorized($from_uid, $cid)) {
                $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb['id'] ?? '', 'text' => '🔒 Unauthorized!', 'show_alert' => true));
                return array('handled' => true, 'blocked' => true);
            }
            return $this->_handle_role_callback($role, $cb, $token, $cid);
        }

        $msg = $u['message'] ?? null;
        if (!$msg || empty($msg['chat'])) return array('handled' => false);
        $chat_id = (string)$msg['chat']['id'];
        $msg_id  = intval($msg['message_id'] ?? 0);
        $from_uid = (string)($msg['from']['id'] ?? $chat_id);
        $sender  = trim(($msg['from']['first_name'] ?? '') . ' ' . ($msg['from']['last_name'] ?? '')) ?: 'Telegram User';

        // Strict Whitelist Lock (shared across all 5 bots!)
        if (!$this->Telegrammodel->is_user_authorized($from_uid, $cid)) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "🔒 <b>Access Denied</b> — Private Metalcore ERP Bot.",
                'parse_mode' => 'HTML',
            ));
            return array('handled' => true, 'blocked' => true);
        }

        $text = trim((string)($msg['text'] ?? ($msg['caption'] ?? '')));

        // /start or /help command
        if ($text === '/start' || $text === '/help') {
            $guides = array(
                'purchase'   => "📥 <b>Purchase Entry Bot Connected!</b>\nSend a <b>Photo or PDF</b> of any Purchase Invoice.\n• Missing products are <b>auto-created</b> first (SS=7223 / GI=7217)!\n• Then invoice entry is previewed for 1-tap Save.",
                'production' => "⚙️ <b>Production Register Bot Connected!</b>\nSend a <b>Photo</b> of your Production Register page.\n• AI extracts Machine, Product, Qty, Scrap & Operator.\n• Tap Confirm to save straight into Production.",
                'qc'         => "🔬 <b>QC Testing Bot Connected!</b>\nSend a <b>Photo</b> of your QC Spool Testing Register.\n• AI extracts Spool No, Dia, Lay, Breaking Load (kN), UTS & Decision.\n• Tap Confirm to save straight into QC.",
                'dispatch'   => "🚚 <b>Dispatch Invoice Bot Connected!</b>\nJust type any <b>Customer Name</b> (e.g. <code>ABC</code> or <code>Sharma</code>).\n• I will show their <b>Pending Order Schedule items</b>.\n• Reply with Item# &amp; Qty (e.g. <code>1 500</code> or <code>1:500, 2:300</code>) to create the Sale Invoice!",
                'todo'       => "📝 <b>AI To-Do List Bot Connected!</b>\nWrite anything in rough Hindi, Hinglish or English!\nExample: <i>\"kal subah 10 baje balaji wire ko payment call karna hai urgent\"</i>\n• AI will fix spelling/grammar, detect date, time &amp; priority, and add it straight to your <b>ERP To-Do List</b>!",
            );
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id, 'text' => $guides[$role] ?? 'Connected!', 'parse_mode' => 'HTML'
            ));
            return array('handled' => true, 'note' => '/start sent');
        }

        // Route AI To-Do Bot -> Clean text & save directly to Meeting/list_mom
        if ($role === 'todo') {
            return $this->_handle_todo_bot_message($chat_id, $text, $sender, $msg_id, $token, $cid);
        }

        // Route Dispatch Bot -> Interactive Schedule-to-Invoice Flow
        if ($role === 'dispatch') {
            return $this->_handle_dispatch_bot_message($chat_id, $text, $sender, $token, $cid);
        }

        // Route Production & QC Bots -> Handwritten Multi-Row Sheet Vision + Clarification + Table Approval
        if ($role === 'production' || $role === 'qc') {
            $this->load->model('Sheetbotmodel');
            $file_id = '';
            if (!empty($msg['photo']) && is_array($msg['photo'])) {
                $last = end($msg['photo']);
                $file_id = $last['file_id'] ?? '';
            } elseif (!empty($msg['document']['file_id'])) {
                $file_id = $msg['document']['file_id'];
            }
            if ($file_id === '') {
                return $this->Sheetbotmodel->handle_text($role, $chat_id, $text, $sender, $msg_id, $token, $cid);
            }
            $dl = $this->Telegrammodel->download_tg_file($token, $file_id);
            if (empty($dl['ok'])) {
                $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => '⚠️ File download error: ' . ($dl['error'] ?? 'Unknown')));
                return array('handled' => true);
            }
            return $this->Sheetbotmodel->handle_photo($role, $chat_id, $dl, $text, $sender, $msg_id, $token, $cid);
        }

        // Route Purchase Bot -> Photo/PDF AI Scan
        $action_map = array(
            'purchase'   => 'create_purchase_invoice',
            'production' => 'create_production_entry',
            'qc'         => 'create_qc_fg_test',
        );
        $forced_action = $action_map[$role] ?? 'create_purchase_invoice';

        $file_id = '';
        if (!empty($msg['photo']) && is_array($msg['photo'])) {
            $last = end($msg['photo']);
            $file_id = $last['file_id'] ?? '';
        } elseif (!empty($msg['document']['file_id'])) {
            $file_id = $msg['document']['file_id'];
        }

        if ($file_id === '') {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "📸 Please send a <b>clear photo or PDF</b> for <b>" . htmlspecialchars($bot['bot_label']) . "</b>.",
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true, 'note' => 'Prompted for photo');
        }

        $dl = $this->Telegrammodel->download_tg_file($token, $file_id);
        if (empty($dl['ok'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => '⚠️ File download error: ' . ($dl['error'] ?? 'Unknown')));
            return array('handled' => true);
        }

        // Duplicate photo guard
        $fhash = $dl['file_hash'] ?? '';
        if ($fhash !== '' && $this->db->table_exists('ai_telegram_inbox')) {
            $dup = $this->db->query("SELECT id, record_ref, status FROM ai_telegram_inbox WHERE file_hash = ? AND status IN ('Committed','Pending') ORDER BY id DESC LIMIT 1", array($fhash))->row_array();
            if (!empty($dup)) {
                $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                    'chat_id' => $chat_id,
                    'text'    => "⚠️ <b>Duplicate Photo Ignored!</b>\nThis document was already sent (Inbox #{$dup['id']}, Status: {$dup['status']}" . ($dup['record_ref'] ? ", Ref: {$dup['record_ref']}" : '') . ").",
                    'parse_mode' => 'HTML',
                    'reply_to_message_id' => $msg_id,
                ));
                return array('handled' => true, 'note' => 'Blocked duplicate photo');
            }
        }

        $scan_hint = $text !== '' ? $text : "Extract this document strictly as {$forced_action}.";
        $ai = $this->Aimodel->vision_analyze($scan_hint, $dl['base64'], $dl['mime_type'], $forced_action, $cid, "TG-{$role}", 'TG:' . $sender, $fhash);
        if (empty($ai['ok'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "⚠️ <b>AI Read Error:</b>\n" . htmlspecialchars($ai['error'] ?? 'Unable to read image'),
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true);
        }

        $payload = is_array($ai['payload'] ?? null) ? $ai['payload'] : array();
        if ($role === 'purchase') {
            $payload['auto_create_products'] = 1;
        }

        // Preview / Validate before saving
        $prev = $this->Aimodel->execute_action($forced_action, $payload, 'preview', "TG-{$role}", 'TG:' . $sender, $fhash);
        if (empty($prev['ok'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "⚠️ <b>Validation Issue — Not Saved:</b>\n" . htmlspecialchars($prev['error'] ?? 'Missing required fields'),
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true, 'note' => 'Validation rejected');
        }

        $this->db->insert('ai_telegram_inbox', array(
            'company_id'      => $cid,
            'chat_id'         => $chat_id,
            'chat_title'      => $bot['bot_label'],
            'sender_name'     => $sender,
            'detected_action' => $forced_action,
            'payload_json'    => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'ai_explanation'  => (string)($prev['summary'] ?? ''),
            'local_file'      => $dl['local_file'] ?? '',
            'file_hash'       => $fhash,
            'status'          => 'Pending',
            'created_at'      => date('Y-m-d H:i:s'),
        ));
        $inbox_id = intval($this->db->insert_id());

        if ($bot['save_mode'] === 'auto') {
            $done = $this->Telegrammodel->commit_inbox_item($inbox_id, 'TG:' . $sender);
            $txt = !empty($done['ok'])
                ? ("✅ <b>Auto-Saved to ERP!</b>\n" . htmlspecialchars($done['summary'] ?? '') . "\n🔖 Ref: <b>" . htmlspecialchars($done['record_ref'] ?? '') . "</b>")
                : ("⚠️ <b>Save Failed:</b> " . htmlspecialchars($done['error'] ?? 'Error'));
            $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => $txt, 'parse_mode' => 'HTML', 'reply_to_message_id' => $msg_id));
            return array('handled' => true, 'note' => "Auto-committed #{$inbox_id}");
        }

        $msg_txt = "📋 <b>Preview Ready ({$bot['bot_label']})</b>\n"
                 . htmlspecialchars($prev['summary'] ?? 'Ready to save')
                 . ($role === 'purchase' ? "\n✨ <i>Any new product not in ERP will be auto-created!</i>" : '')
                 . "\n\nTap <b>Confirm &amp; Save</b> below:";
        $this->Telegrammodel->tg_request($token, 'sendMessage', array(
            'chat_id'             => $chat_id,
            'text'                => $msg_txt,
            'parse_mode'          => 'HTML',
            'reply_to_message_id' => $msg_id,
            'reply_markup'        => array(
                'inline_keyboard' => array(
                    array(
                        array('text' => '✅ Confirm & Save', 'callback_data' => "mb_ok:{$inbox_id}"),
                        array('text' => '❌ Cancel', 'callback_data' => "mb_no:{$inbox_id}"),
                    ),
                ),
            ),
        ));
        return array('handled' => true, 'note' => "Queued {$role} inbox #{$inbox_id}");
    }

    /* ---------- INTERACTIVE DISPATCH INVOICE BOT FLOW ---------- */
    private function _get_session($chat_id, $role = 'dispatch', $cid = 1)
    {
        $r = $this->db->get_where('ai_telegram_bot_sessions', array('company_id' => $cid, 'bot_role' => $role, 'chat_id' => $chat_id))->row_array();
        return $r ? array('step' => $r['step'], 'state' => json_decode((string)$r['state_json'], true) ?: array()) : array('step' => 'idle', 'state' => array());
    }

    private function _set_session($chat_id, $step, $state = array(), $role = 'dispatch', $cid = 1)
    {
        $js = json_encode($state, JSON_UNESCAPED_UNICODE);
        $this->db->query("
            INSERT INTO ai_telegram_bot_sessions (company_id, bot_role, chat_id, step, state_json)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE step = VALUES(step), state_json = VALUES(state_json), updated_at = NOW()
        ", array($cid, $role, $chat_id, $step, $js));
    }

    private function _handle_dispatch_bot_message($chat_id, $text, $sender, $token, $cid)
    {
        $sess = $this->_get_session($chat_id, 'dispatch', $cid);

        if ($text === '/cancel' || strtolower($text) === 'cancel' || strtolower($text) === 'reset') {
            $this->_set_session($chat_id, 'idle', array(), 'dispatch', $cid);
            $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => '🔄 Reset. Type any <b>Customer Name</b> to start a new Sale Invoice.', 'parse_mode' => 'HTML'));
            return array('handled' => true);
        }

        // STEP 2: User is replying with item numbers & qty (e.g. "1 500" or "1:500, 2:300")
        if ($sess['step'] === 'pick_items' && !empty($sess['state']['items']) && preg_match('/^\d+\s*[:\s\-]\s*\d/', $text)) {
            $avail = $sess['state']['items'];
            $cust  = $sess['state']['customer'];
            $pairs = preg_split('/[,;\n]+/', $text);
            $selected = array();
            $subtotal = 0.0; $tot_kg = 0.0;
            foreach ($pairs as $pr) {
                $pr = trim($pr);
                if (!preg_match('/^(\d+)\s*[:\s\-]+\s*(\d+(?:\.\d+)?)$/', $pr, $m)) continue;
                $idx = intval($m[1]) - 1;
                $qty = round(floatval($m[2]), 2);
                if (!isset($avail[$idx]) || $qty <= 0) continue;
                $it = $avail[$idx];
                $rate = floatval($it['rate']);
                $amt = round($qty * $rate, 2);
                $subtotal += $amt; $tot_kg += $qty;
                $selected[] = array(
                    'details_id'   => intval($it['details_id']),
                    'schedule_id'  => intval($it['schedule_id']),
                    'product_id'   => intval($it['product_id']),
                    'product_name' => $it['product_name'],
                    'grade_id'     => intval($it['grade_id']),
                    'grade_name'   => $it['grade_name'],
                    'hsn'          => $it['hsn'] ?: '7312',
                    'qty'          => $qty,
                    'rate'         => $rate,
                    'amount'       => $amt,
                );
            }
            if (empty($selected)) {
                $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                    'chat_id' => $chat_id,
                    'text'    => "⚠️ Could not parse item &amp; qty. Reply like:\n<code>1 500</code> or <code>1:500, 2:300</code>\n(Or type a new Customer Name)",
                    'parse_mode' => 'HTML',
                ));
                return array('handled' => true);
            }

            $gst_amt = round($subtotal * 0.18, 2);
            $grand = round($subtotal + $gst_amt, 0);
            $state = array('customer' => $cust, 'selected' => $selected, 'subtotal' => $subtotal, 'gst_amt' => $gst_amt, 'grand' => $grand, 'tot_kg' => $tot_kg);
            $this->_set_session($chat_id, 'confirm_invoice', $state, 'dispatch', $cid);

            $lines = array("🧾 <b>Invoice Preview — {$cust['name']}</b>", "");
            foreach ($selected as $k => $s) {
                $lines[] = ($k + 1) . ". <b>" . htmlspecialchars($s['product_name']) . "</b>" . ($s['grade_name'] ? " ({$s['grade_name']})" : "") . "\n   Qty: <b>{$s['qty']} Kg</b> × ₹{$s['rate']} = ₹" . number_format($s['amount'], 2);
            }
            $lines[] = "";
            $lines[] = "Taxable: ₹" . number_format($subtotal, 2);
            $lines[] = "GST @ 18%: ₹" . number_format($gst_amt, 2);
            $lines[] = "<b>GRAND TOTAL: ₹" . number_format($grand, 2) . "</b>";

            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => implode("\n", $lines),
                'parse_mode' => 'HTML',
                'reply_markup' => array(
                    'inline_keyboard' => array(
                        array(
                            array('text' => '✅ Create Sale Invoice', 'callback_data' => 'disp_ok:1'),
                            array('text' => '❌ Cancel', 'callback_data' => 'disp_no:1'),
                        ),
                    ),
                ),
            ));
            return array('handled' => true, 'note' => 'Dispatch preview ready');
        }

        // STEP 1: Search Customer & Show Pending Schedule Items
        $q = trim($text);
        if (strlen($q) < 2) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => 'Please type at least 2 letters of the Customer Name.'));
            return array('handled' => true);
        }
        $like = '%' . $this->db->escape_like_str($q) . '%';
        $custs = $this->db->query("SELECT id, name, state, city, gst_no, payment_terms FROM customer WHERE status='Active' AND name LIKE ? ORDER BY name ASC LIMIT 5", array($like))->result_array();
        if (empty($custs)) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => "⚠️ No customer found matching <b>" . htmlspecialchars($q) . "</b>.", 'parse_mode' => 'HTML'));
            return array('handled' => true);
        }

        $cust = $custs[0];
        $sch_items = $this->db->query("
            SELECT D.details_id, D.schedule_id, D.product_id, D.product_grade AS grade_id,
                   D.rate, D.order_qty, COALESCE(D.send_qty,0) AS send_qty,
                   GREATEST(0, CAST(D.order_qty AS DECIMAL(12,2)) - CAST(COALESCE(D.send_qty,0) AS DECIMAL(12,2))) AS rem_qty,
                   COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
                   COALESCE(P.hsn_code, '7312') AS hsn,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(S.customer_po, '') AS customer_po
            FROM customer_schedule_details D
            INNER JOIN customer_schedule S ON S.schedule_id = D.schedule_id
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN product_grade G ON G.id = D.product_grade
            WHERE S.customer_id = ?
              AND CAST(D.order_qty AS DECIMAL(12,2)) > CAST(COALESCE(D.send_qty,0) AS DECIMAL(12,2))
            ORDER BY D.schedule_id DESC, D.details_id ASC
            LIMIT 15
        ", array(intval($cust['id'])))->result_array();

        if (empty($sch_items)) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "ℹ️ <b>" . htmlspecialchars($cust['name']) . "</b> has no pending items in Order Schedule right now.",
                'parse_mode' => 'HTML',
            ));
            return array('handled' => true);
        }

        $this->_set_session($chat_id, 'pick_items', array('customer' => $cust, 'items' => $sch_items), 'dispatch', $cid);
        $lines = array("📦 <b>Pending Order Schedule — " . htmlspecialchars($cust['name']) . "</b>", "");
        foreach ($sch_items as $i => $it) {
            $lines[] = ($i + 1) . ". <b>" . htmlspecialchars($it['product_name']) . "</b>" . ($it['grade_name'] ? " [{$it['grade_name']}]" : "")
                     . "\n   Rem: <b>" . number_format(floatval($it['rem_qty']), 1) . " Kg</b> @ ₹" . number_format(floatval($it['rate']), 2) . "/Kg"
                     . ($it['customer_po'] ? " (PO: {$it['customer_po']})" : "");
        }
        $lines[] = "";
        $lines[] = "👉 Reply with <b>Item# &amp; Qty</b>:\nExample: <code>1 500</code> or <code>1:500, 2:300</code>";
        $this->Telegrammodel->tg_request($token, 'sendMessage', array('chat_id' => $chat_id, 'text' => implode("\n", $lines), 'parse_mode' => 'HTML'));
        return array('handled' => true, 'note' => 'Sent schedule options for ' . $cust['name']);
    }

    private function _handle_role_callback($role, $cb, $token, $cid)
    {
        $cb_id   = $cb['id'] ?? '';
        $data    = (string)($cb['data'] ?? '');
        $chat_id = (string)($cb['message']['chat']['id'] ?? '');
        $msg_id  = intval($cb['message']['message_id'] ?? 0);
        $user    = trim(($cb['from']['first_name'] ?? '') . ' ' . ($cb['from']['last_name'] ?? '')) ?: 'Telegram User';

        if (strpos($data, 'sb_ok:') === 0 || strpos($data, 'sb_no:') === 0) {
            $this->load->model('Sheetbotmodel');
            return $this->Sheetbotmodel->handle_callback($role, $cb, $token, $cid);
        }

        if (strpos($data, 'mb_ok:') === 0) {
            $iid = intval(substr($data, 6));
            $res = $this->Telegrammodel->commit_inbox_item($iid, 'TG:' . $user);
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => !empty($res['ok']) ? 'Saved to ERP!' : 'Failed'));
            $txt = !empty($res['ok'])
                ? ("✅ <b>Saved to Metalcore ERP!</b>\n" . htmlspecialchars($res['summary'] ?? '') . "\n🔖 Ref: <b>" . htmlspecialchars($res['record_ref'] ?? '') . "</b>\nBy: " . htmlspecialchars($user))
                : ("❌ <b>Save Failed:</b> " . htmlspecialchars($res['error'] ?? 'Error'));
            if ($chat_id && $msg_id) $this->Telegrammodel->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => $txt, 'parse_mode' => 'HTML'));
            return array('handled' => true, 'note' => "Confirmed #{$iid}");
        }

        if (strpos($data, 'mb_no:') === 0) {
            $iid = intval(substr($data, 6));
            $this->db->where('id', $iid)->update('ai_telegram_inbox', array('status' => 'Cancelled', 'processed_at' => date('Y-m-d H:i:s')));
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Cancelled'));
            if ($chat_id && $msg_id) $this->Telegrammodel->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => "❌ Cancelled by " . htmlspecialchars($user), 'parse_mode' => 'HTML'));
            return array('handled' => true);
        }

        if ($role === 'dispatch' && $data === 'disp_no:1') {
            $this->_set_session($chat_id, 'idle', array(), 'dispatch', $cid);
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Cancelled'));
            if ($chat_id && $msg_id) $this->Telegrammodel->tg_request($token, 'editMessageText', array('chat_id' => $chat_id, 'message_id' => $msg_id, 'text' => '❌ Invoice creation cancelled. Type another Customer Name anytime.', 'parse_mode' => 'HTML'));
            return array('handled' => true);
        }

        if ($role === 'dispatch' && $data === 'disp_ok:1') {
            $sess = $this->_get_session($chat_id, 'dispatch', $cid);
            if ($sess['step'] !== 'confirm_invoice' || empty($sess['state']['selected'])) {
                $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Session expired. Start again.', 'show_alert' => true));
                return array('handled' => true);
            }
            $st = $sess['state'];
            $cust = $st['customer'];
            $next_no = intval($this->db->query("SELECT COALESCE(MAX(dispatch_no),0)+1 AS n FROM dispatch")->row()->n);
            $now_dt = date('Y-m-d');
            $now_dtm = date('Y-m-d H:i:s');
            $sub = floatval($st['subtotal']);
            $gst = floatval($st['gst_amt']);
            $grand = floatval($st['grand']);
            $roundoff = round($grand - ($sub + $gst), 2);
            $is_igst = (!empty($cust['state']) && stripos($cust['state'], 'Rajasthan') === false);

            $this->db->insert('dispatch', array(
                'customer_id' => intval($cust['id']), 'customer_schedule_id' => intval($st['selected'][0]['schedule_id']),
                'transport_mode' => 'Road', 'transport_id' => 0, 'vehicle_no' => '',
                'place_of_supply' => $cust['state'] ?: ($cust['city'] ?: ''),
                'discount_offer' => '0', 'total_before_dis' => $sub, 'other_discount_per' => '0', 'discount' => '0',
                'isexport' => 'No', 'tod_per' => '0', 'tod_cost_val' => '0', 'amortisation_cost_per' => '0', 'amortisation_cost_val' => '0',
                'total' => $sub, 'scheme' => '0', 'ffc_amt' => '0', 'laber_charge' => '0',
                'sgst_per' => $is_igst ? '0' : '9', 'sgst_val' => $is_igst ? '0' : round($gst / 2, 2),
                'cgst_per' => $is_igst ? '0' : '9', 'cgst_val' => $is_igst ? '0' : round($gst / 2, 2),
                'igst_per' => $is_igst ? '18' : '0', 'igst_val' => $is_igst ? $gst : '0',
                'tds_per' => '0', 'tds_val' => '0', 'roundoff' => $roundoff, 'grandtotal' => $grand, 'grandtotal2' => $grand,
                'remarks' => 'Created via Dispatch Telegram Bot', 'entry_date' => $now_dt, 'dispatch_no' => $next_no,
                'fin_year' => intval(date('Y')), 'type_of_bill' => 'Tax Invoice', 'is_it_cancel' => 0,
                'save_by' => 'TG:' . $user, 'save_date' => $now_dtm, 'update_by' => 'TG:' . $user, 'update_date' => $now_dt,
                'freight_type' => 'To Pay', 'payment_terms' => $cust['payment_terms'] ?: '30 Days',
            ));
            $did = intval($this->db->insert_id());
            $this->load->model('Mymodel');
            foreach ($st['selected'] as $ri) {
                $this->db->insert('dispatch_details', array(
                    'dispatch_id' => $did, 'customer_schedule_id' => $ri['schedule_id'], 'customer_schedule_details_id' => $ri['details_id'],
                    'product_id' => $ri['product_id'], 'qty' => $ri['qty'], 'unit_name' => 'Kg', 'hsn' => $ri['hsn'],
                    'package_no' => '1', 'rate' => $ri['rate'], 'total_amt' => $ri['amount'],
                    'save_by' => 'TG:' . $user, 'save_date' => $now_dt, 'update_by' => 'TG:' . $user, 'update_date' => $now_dt,
                    'packing_type' => 'Wooden Reel', 'gross_weight' => round($ri['qty'] * 1.05, 2),
                ));
                // Update schedule send_qty
                $this->db->query("UPDATE customer_schedule_details SET send_qty = COALESCE(send_qty,0) + ? WHERE details_id = ?", array($ri['qty'], $ri['details_id']));
                // Deduct FG stock safely (never negative!)
                $this->Mymodel->adjust_dispatch_stock('SUB', $ri['product_id'], $ri['grade_id'], 'Wooden Reel', $ri['qty'], 1, 'TG:' . $user, $now_dtm);
            }
            $this->_set_session($chat_id, 'idle', array(), 'dispatch', $cid);
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => "Invoice #{$next_no} Created!"));
            if ($chat_id && $msg_id) {
                $this->Telegrammodel->tg_request($token, 'editMessageText', array(
                    'chat_id' => $chat_id, 'message_id' => $msg_id,
                    'text'    => "✅ <b>Sale Invoice #{$next_no} Created!</b>\nCustomer: <b>" . htmlspecialchars($cust['name']) . "</b>\nTotal Qty: <b>{$st['tot_kg']} Kg</b>\nGrand Total: <b>₹" . number_format($grand, 2) . "</b>\n\n<i>Schedule updated &amp; FG stock adjusted!</i>",
                    'parse_mode' => 'HTML',
                ));
            }
            return array('handled' => true, 'note' => "Created dispatch invoice #{$next_no}");
        }

        if ($role === 'todo' && strpos($data, 'td_done:') === 0) {
            $mid = intval(substr($data, 8));
            if ($mid > 0) {
                $this->db->where('mom_id', $mid)->update('mom', array(
                    'status'      => 'Completed',
                    'comp_date'   => date('Y-m-d'),
                    'update_by'   => 'TG:' . $user,
                    'update_date' => date('Y-m-d'),
                ));
            }
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Marked Done!'));
            if ($chat_id && $msg_id) {
                $old_txt = (string)($cb['message']['text'] ?? 'Task');
                $this->Telegrammodel->tg_request($token, 'editMessageText', array(
                    'chat_id' => $chat_id, 'message_id' => $msg_id,
                    'text'    => "✅ <b>DONE</b> — " . htmlspecialchars(mb_strimwidth($old_txt, 0, 220, '...')) . "\n<i>(Updated by " . htmlspecialchars($user) . ")</i>",
                    'parse_mode' => 'HTML',
                ));
            }
            return array('handled' => true, 'note' => "Todo #{$mid} marked Done");
        }

        if ($role === 'todo' && strpos($data, 'td_del:') === 0) {
            $mid = intval(substr($data, 7));
            if ($mid > 0) {
                $this->load->model('Meetingmodel');
                $this->Meetingmodel->delete_hub_entry($mid);
            }
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Deleted!'));
            if ($chat_id && $msg_id) {
                $this->Telegrammodel->tg_request($token, 'editMessageText', array(
                    'chat_id' => $chat_id, 'message_id' => $msg_id,
                    'text'    => "🗑 Deleted from To-Do List by " . htmlspecialchars($user),
                    'parse_mode' => 'HTML',
                ));
            }
            return array('handled' => true, 'note' => "Todo #{$mid} deleted");
        }

        return array('handled' => false);
    }

    /* ---------- AI TO-DO LIST BOT (CORRECTS TEXT & ADDS TO Meeting/list_mom) ---------- */
    private function _handle_todo_bot_message($chat_id, $text, $sender, $msg_id, $token, $cid)
    {
        $raw = trim((string)$text);
        if ($raw === '') {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "✍️ Please type any task, reminder or note (e.g. <i>\"kal 11 baje steel wire rate puchhna hai urgent\"</i>).",
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true, 'note' => 'Prompted for text');
        }

        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $cfg = $this->Aimodel->get_settings($cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));

        $clean = array(
            'title'         => ucfirst(preg_replace('/\s+/', ' ', $raw)),
            'details'       => $raw,
            'entry_type'    => 'Todo',
            'priority'      => 'Normal',
            'target_date'   => $today,
            'reminder_time' => '',
            'resp'          => $sender,
            'department'    => '',
        );

        $used_ai = false;
        if ($api_key !== '') {
            $sys_prompt = "You are a smart Personal Assistant for Metalcore Industries (a Wire Rope & Strand factory owner).\n"
                . "Today is {$today} (" . date('l') . "). Tomorrow is {$tomorrow}.\n"
                . "The user will send a rough message in Hindi, Hinglish, or English with typos or shorthand.\n"
                . "Correct the grammar, spelling, and clarity into a concise, professional, action-oriented task.\n"
                . "Return ONLY valid JSON (no markdown fences) with exact keys:\n"
                . "{\n"
                . "  \"title\": \"Short clear corrected task title (max 80 chars, English)\",\n"
                . "  \"details\": \"Clean expanded description (1-2 sentences, include Hindi/English clarity if helpful)\",\n"
                . "  \"entry_type\": \"Todo\" | \"Reminder\" | \"Work\",\n"
                . "  \"priority\": \"Urgent\" | \"High\" | \"Normal\" | \"Low\",\n"
                . "  \"target_date\": \"YYYY-MM-DD\",\n"
                . "  \"reminder_time\": \"HH:MM or empty string\",\n"
                . "  \"resp\": \"Person name if mentioned else empty string\",\n"
                . "  \"department\": \"Department if clearly mentioned (Production/QC/Purchase/Dispatch/Accounts/HR/Maintenance) else empty string\"\n"
                . "}";
            $ai_res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys_prompt, $raw, '', '', $cfg['llm_base_url'] ?? '');
            if (!empty($ai_res['ok'])) {
                $txt = trim((string)($ai_res['text'] ?? ''));
                $txt = preg_replace('/^```(?:json)?\s*/i', '', $txt);
                $txt = preg_replace('/\s*```$/', '', $txt);
                $parsed = json_decode($txt, true);
                if (!is_array($parsed) && preg_match('/\{[\s\S]*\}/', $txt, $m)) {
                    $parsed = json_decode($m[0], true);
                }
                if (is_array($parsed) && !empty(trim((string)($parsed['title'] ?? '')))) {
                    $clean['title'] = mb_strimwidth(trim((string)$parsed['title']), 0, 120, '...');
                    $clean['details'] = trim((string)($parsed['details'] ?? $raw));
                    $et = trim((string)($parsed['entry_type'] ?? 'Todo'));
                    $clean['entry_type'] = in_array($et, array('Todo', 'Reminder', 'Work'), true) ? $et : 'Todo';
                    $pr = trim((string)($parsed['priority'] ?? 'Normal'));
                    $clean['priority'] = in_array($pr, array('Urgent', 'High', 'Normal', 'Low'), true) ? $pr : 'Normal';
                    $td = trim((string)($parsed['target_date'] ?? ''));
                    $clean['target_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $td) ? $td : $today;
                    $rt = trim((string)($parsed['reminder_time'] ?? ''));
                    $clean['reminder_time'] = preg_match('/^\d{2}:\d{2}/', $rt) ? substr($rt, 0, 5) : '';
                    $clean['resp'] = trim((string)($parsed['resp'] ?? '')) !== '' ? trim((string)$parsed['resp']) : $sender;
                    $clean['department'] = trim((string)($parsed['department'] ?? ''));
                    $used_ai = true;
                }
            }
        }

        $prio_num = ($clean['priority'] === 'Urgent') ? 1 : (($clean['priority'] === 'High') ? 2 : (($clean['priority'] === 'Normal') ? 3 : 4));
        $this->load->model('Meetingmodel');
        $this->Meetingmodel->ensure_schema();
        $hdr = array(
            'entry_type'     => $clean['entry_type'],
            'title'          => $clean['title'],
            'department'     => $clean['department'],
            'entry_date'     => $today,
            'chair_person'   => 'TG:' . $sender,
            'participants'   => '',
            'review'         => $clean['details'] . ($clean['details'] !== $raw ? "\n\n(Original: {$raw})" : ''),
            'current_status' => '',
            'action_taken'   => '',
            'resp'           => $clean['resp'],
            'target_date'    => $clean['target_date'],
            'reminder_time'  => $clean['reminder_time'],
            'comp_date'      => '0000-00-00',
            'status'         => 'Pending',
            'md_review'      => '',
            'priority'       => $prio_num,
            'priority_label' => $clean['priority'],
            'save_by'        => 'TG-Todo:' . $sender,
            'save_date'      => $today,
        );
        $new_id = intval($this->Meetingmodel->save_hub_entry(0, $hdr, array()));

        if ($new_id <= 0) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "⚠️ Could not save task to ERP database.",
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true);
        }

        $due_lbl = date('d M Y', strtotime($clean['target_date'])) . ($clean['reminder_time'] ? (' ' . date('h:i A', strtotime($clean['reminder_time']))) : '');
        $msg_txt = "✅ <b>Added to To-Do List!</b>" . ($used_ai ? " <i>(AI Corrected)</i>" : "") . "\n\n"
                 . "📌 <b>" . htmlspecialchars($clean['title']) . "</b>\n"
                 . "🏷 Type: <b>{$clean['entry_type']}</b> | ⚡ Priority: <b>{$clean['priority']}</b>\n"
                 . "📅 Due: <b>{$due_lbl}</b>"
                 . ($clean['department'] ? " | 🏭 {$clean['department']}" : "") . "\n"
                 . "👤 Owner: <b>" . htmlspecialchars($clean['resp']) . "</b>";

        $this->Telegrammodel->tg_request($token, 'sendMessage', array(
            'chat_id'             => $chat_id,
            'text'                => $msg_txt,
            'parse_mode'          => 'HTML',
            'reply_to_message_id' => $msg_id,
            'reply_markup'        => array(
                'inline_keyboard' => array(
                    array(
                        array('text' => '✅ Mark Done', 'callback_data' => "td_done:{$new_id}"),
                        array('text' => '🗑 Delete', 'callback_data' => "td_del:{$new_id}"),
                    ),
                ),
            ),
        ));
        return array('handled' => true, 'note' => "Added Todo #{$new_id}: {$clean['title']}");
    }
}
