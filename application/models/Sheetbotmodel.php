<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Handwritten ISO Sheet Vision Bot Model
 * Powers multi-row handwritten extraction, clarification Q&A, formatted <pre> table preview,
 * and 1-tap Approval -> bulk save for:
 *   - production bot (@Metalcore_productionBot) -> MCI-PROD-DPE-05 -> production_entry
 *   - qc bot         (@Metalcore_qualityBot)    -> MCI-QC-SPT-04   -> qc_log_test + qc_test1
 */
class Sheetbotmodel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Aimodel');
        $this->load->model('Telegrammodel');
    }

    private function _get_session($role, $chat_id, $cid)
    {
        $r = $this->db->get_where('ai_telegram_bot_sessions', array(
            'company_id' => $cid, 'bot_role' => $role, 'chat_id' => $chat_id,
        ))->row_array();
        if (!$r) return array('step' => 'idle', 'state' => array());
        return array('step' => $r['step'], 'state' => json_decode((string)$r['state_json'], true) ?: array());
    }

    private function _set_session($role, $chat_id, $step, $state, $cid)
    {
        $js = json_encode($state, JSON_UNESCAPED_UNICODE);
        $this->db->query("
            INSERT INTO ai_telegram_bot_sessions (company_id, bot_role, chat_id, step, state_json)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE step = VALUES(step), state_json = VALUES(state_json), updated_at = NOW()
        ", array($cid, $role, $chat_id, $step, $js));
    }

    private function _get_machines()
    {
        if (!$this->db->table_exists('machine_list')) return array();
        return $this->db->query("
            SELECT mc_id, name, process_stage
            FROM machine_list
            WHERE hide_status = 0
              AND LOWER(name) NOT LIKE '%compressor%'
              AND LOWER(name) NOT LIKE '%ttm%'
            ORDER BY order_list ASC, name ASC
        ")->result_array();
    }

    private function _match_mc_id($name, $machines)
    {
        $needle = strtolower(trim((string)$name));
        if ($needle === '') return 0;
        $needle_clean = preg_replace('/[^a-z0-9]/', '', $needle);
        foreach ($machines as $m) {
            if (strtolower(trim($m['name'])) === $needle) return intval($m['mc_id']);
        }
        foreach ($machines as $m) {
            $mc = preg_replace('/[^a-z0-9]/', '', strtolower($m['name']));
            if ($needle_clean !== '' && ($mc === $needle_clean || strpos($mc, $needle_clean) !== false || strpos($needle_clean, $mc) !== false)) {
                return intval($m['mc_id']);
            }
        }
        return 0;
    }

    private function _parse_json($raw)
    {
        $s = trim((string)$raw);
        if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $s, $m)) {
            $s = trim($m[1]);
        }
        $dec = json_decode($s, true);
        if (is_array($dec)) return $dec;
        $p1 = strpos($s, '{');
        $p2 = strrpos($s, '}');
        if ($p1 !== false && $p2 !== false && $p2 > $p1) {
            $dec = json_decode(substr($s, $p1, $p2 - $p1 + 1), true);
            if (is_array($dec)) return $dec;
        }
        return null;
    }

    private function _call_ai($sys_prompt, $user_text, $cid, $file_b64 = '', $mime_type = '')
    {
        $cfg      = $this->Aimodel->get_settings($cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));
        $base_url = trim((string)($cfg['llm_base_url'] ?? ''));
        if ($api_key === '') {
            return array('ok' => false, 'error' => 'AI API key not configured in ERP AI Settings.');
        }
        $res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys_prompt, $user_text, $file_b64, $mime_type, $base_url);
        if (empty($res['ok'])) return $res;
        $parsed = $this->_parse_json($res['text'] ?? '');
        if (!is_array($parsed)) {
            return array('ok' => false, 'error' => 'AI returned invalid JSON. Please send a clearer photo.');
        }
        return array('ok' => true, 'data' => $parsed);
    }

    private function _extract_prompt($role, $machines)
    {
        $mc_names = implode(', ', array_map(function ($m) { return $m['name']; }, $machines));
        $today = date('Y-m-d');
        if ($role === 'production') {
            return "You are an expert OCR assistant for Metalcore Industries (Wire Rope & Strand factory). "
                 . "Read this handwritten photo of the 'DAILY MACHINE-WISE PRODUCTION ENTRY SHEET' (MCI-PROD-DPE-05). "
                 . "Active ERP machines: [{$mc_names}]. "
                 . "RULES:\n"
                 . "1. Extract ONLY rows where handwritten production data exists (skip blank machine rows).\n"
                 . "2. Match each row's machine name to the closest Active ERP machine name. If a material prefix like 'GI' or 'SS' is written beside the M/C No. (e.g. 'GI' next to '165/6 TS-01'), put that in 'material' (GI or SS).\n"
                 . "3. If ANY handwritten number, machine name, grade, shift (A/B), or date is smudged, ambiguous, or missing (like Actual Kg/Mtr unclear), DO NOT GUESS — add a short, clear question in Hinglish to unclear_questions[].\n"
                 . "4. Return ONLY valid JSON in this exact schema:\n"
                 . "{\"entry_date\":\"YYYY-MM-DD (default {$today} if clearly today/blank)\",\"shift\":\"A or B or empty\",\"supervisor\":\"\","
                 . "\"entries\":[{\"mc_name\":\"\",\"material\":\"\",\"operator\":\"\",\"size_mm\":\"\",\"construction\":\"\",\"grade\":\"\",\"rm_wire_lot\":\"\",\"rpm\":0,\"pitch\":0,\"target\":0,\"actual_mtr\":0,\"actual_kg\":0,\"bobbins\":0,\"scrap_kg\":0,\"downtime_reason\":\"\",\"remarks\":\"\"}],"
                 . "\"unclear_questions\":[\"...\"]}";
        }
        return "You are an expert OCR assistant for Metalcore Industries (Wire Rope & Strand factory). "
             . "Read this handwritten photo of the 'DAILY SPOOL QC TESTING LOG' (MCI-QC-SPT-04). "
             . "Active ERP machines: [{$mc_names}]. "
             . "RULES:\n"
             . "1. Extract ONLY rows that have handwritten spool test entries.\n"
             . "2. Match decision strictly to 'Pass', 'Deviation', or 'Fail' (P=Pass, D=Deviation, F=Fail).\n"
             . "3. If ANY handwritten value (Spool No, Dia, Breaking Load, Decision P/D/F, Shift A/B, or NC reason for Fail) is smudged, ambiguous, or unreadable, DO NOT GUESS — add a short, clear question in Hinglish to unclear_questions[].\n"
             . "4. Return ONLY valid JSON in this exact schema:\n"
             . "{\"test_date\":\"YYYY-MM-DD (default {$today} if clearly today/blank)\",\"shift\":\"A or B or empty\",\"inspector\":\"\","
             . "\"entries\":[{\"mc_name\":\"\",\"spool_no\":\"\",\"size_mm\":\"\",\"construction\":\"\",\"grade\":\"\",\"weight_kg\":0,\"length_mtr\":0,\"joints\":0,\"finish_size\":0,\"lay_length\":0,\"breaking_load\":0,\"uts\":0,\"elongation_pct\":0,\"torsion_test\":0,\"bend_test\":0,\"zinc_coating\":0,\"surface_check\":\"\",\"decision\":\"Pass\",\"nc_reason\":\"\"}],"
             . "\"unclear_questions\":[\"...\"]}";
    }

    /* ---------- 1. HANDLE TEXT REPLY (CLARIFICATIONS / CORRECTIONS / CANCEL) ---------- */
    public function handle_text($role, $chat_id, $text, $sender, $msg_id, $token, $cid)
    {
        $sess = $this->_get_session($role, $chat_id, $cid);
        $low  = strtolower(trim($text));

        if ($low === '/cancel' || $low === 'cancel' || $low === 'reset') {
            $this->_set_session($role, $chat_id, 'idle', array(), $cid);
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id, 'text' => '❌ Draft cancelled. Send a new sheet photo anytime.', 'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true, 'note' => 'Sheet draft cancelled');
        }

        if (!in_array($sess['step'], array('sheet_clarify', 'sheet_confirm'), true) || empty($sess['state']['data'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "📸 Please send a <b>clear photo</b> of the handwritten " . ($role === 'production' ? '<b>Daily Production Entry Sheet (MCI-PROD-DPE-05)</b>' : '<b>Daily Spool QC Sheet (MCI-QC-SPT-04)</b>') . ".",
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true, 'note' => 'Prompted for sheet photo');
        }

        // User typed 'skip' during clarification -> show table preview as-is
        if ($low === 'skip' || $low === 'ok' || $low === 'done') {
            $state = $sess['state'];
            $state['data']['unclear_questions'] = array();
            return $this->_send_preview_table($role, $chat_id, $state, $token, $cid, $msg_id);
        }

        // Ask AI to merge the user's clarification / edit reply into current draft JSON
        $machines = $this->_get_machines();
        $mc_names = implode(', ', array_map(function ($m) { return $m['name']; }, $machines));
        $sys = "You are updating a JSON draft extracted from a handwritten Metalcore ERP {$role} sheet. "
             . "Active machines: [{$mc_names}]. "
             . "Apply the user's reply/corrections accurately to the draft JSON. "
             . "Remove any questions from unclear_questions[] that the user has now answered. "
             . "If the user answered everything (or fixed the requested rows), return unclear_questions: []. "
             . "Return ONLY the complete updated valid JSON object (same schema).";
        $usr = "CURRENT DRAFT JSON:\n" . json_encode($sess['state']['data'], JSON_UNESCAPED_UNICODE)
             . "\n\nPENDING QUESTIONS:\n" . json_encode($sess['state']['data']['unclear_questions'] ?? array(), JSON_UNESCAPED_UNICODE)
             . "\n\nUSER REPLY:\n" . $text;

        $ai = $this->_call_ai($sys, $usr, $cid);
        if (empty($ai['ok'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id, 'text' => '⚠️ Could not apply update: ' . ($ai['error'] ?? 'Try again'), 'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true);
        }

        $state = $sess['state'];
        $state['data'] = $ai['data'];
        $qs = array_values(array_filter((array)($state['data']['unclear_questions'] ?? array()), function ($x) { return trim((string)$x) !== ''; }));
        if (!empty($qs) && $sess['step'] === 'sheet_clarify') {
            return $this->_send_questions($role, $chat_id, $state, $qs, $token, $cid, $msg_id);
        }
        $state['data']['unclear_questions'] = array();
        return $this->_send_preview_table($role, $chat_id, $state, $token, $cid, $msg_id);
    }

    /* ---------- 2. HANDLE NEW SHEET PHOTO / PDF ---------- */
    public function handle_photo($role, $chat_id, $dl, $caption, $sender, $msg_id, $token, $cid)
    {
        $fhash = $dl['file_hash'] ?? '';
        if ($fhash !== '' && $this->db->table_exists('ai_telegram_inbox')) {
            $dup = $this->db->query("SELECT id, record_ref, status FROM ai_telegram_inbox WHERE file_hash = ? AND status = 'Committed' ORDER BY id DESC LIMIT 1", array($fhash))->row_array();
            if (!empty($dup)) {
                $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                    'chat_id' => $chat_id,
                    'text'    => "⚠️ <b>Duplicate Photo Ignored!</b>\nThis sheet was already approved &amp; saved (Ref: <b>" . htmlspecialchars($dup['record_ref'] ?: ('#' . $dup['id'])) . "</b>).",
                    'parse_mode' => 'HTML',
                    'reply_to_message_id' => $msg_id,
                ));
                return array('handled' => true, 'note' => 'Blocked duplicate sheet photo');
            }
        }

        $this->Telegrammodel->tg_request($token, 'sendMessage', array(
            'chat_id' => $chat_id,
            'text'    => "🔍 Reading handwritten " . ($role === 'production' ? 'Production' : 'QC Spool') . " sheet... Please wait a few seconds.",
            'reply_to_message_id' => $msg_id,
        ));

        $machines = $this->_get_machines();
        $sys = $this->_extract_prompt($role, $machines);
        $usr = $caption !== '' ? ("Extra note from sender: " . $caption) : "Read every filled handwritten row carefully.";
        $ai  = $this->_call_ai($sys, $usr, $cid, $dl['base64'], $dl['mime_type']);
        if (empty($ai['ok'])) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "⚠️ <b>AI Read Error:</b> " . htmlspecialchars($ai['error'] ?? 'Could not read image'),
                'parse_mode' => 'HTML',
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true);
        }

        $data = $ai['data'];
        $entries = isset($data['entries']) && is_array($data['entries']) ? $data['entries'] : array();
        if (empty($entries)) {
            $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id' => $chat_id,
                'text'    => "⚠️ Koi filled handwritten row nahi mili. Kripya seedha aur clear photo bhejein.",
                'reply_to_message_id' => $msg_id,
            ));
            return array('handled' => true);
        }

        $state = array(
            'data'       => $data,
            'file_hash'  => $fhash,
            'local_file' => $dl['local_file'] ?? '',
            'sender'     => $sender,
        );

        $qs = array_values(array_filter((array)($data['unclear_questions'] ?? array()), function ($x) { return trim((string)$x) !== ''; }));
        if (!empty($qs)) {
            return $this->_send_questions($role, $chat_id, $state, $qs, $token, $cid, $msg_id);
        }
        return $this->_send_preview_table($role, $chat_id, $state, $token, $cid, $msg_id);
    }

    private function _send_questions($role, $chat_id, $state, $qs, $token, $cid, $msg_id = 0)
    {
        $this->_set_session($role, $chat_id, 'sheet_clarify', $state, $cid);
        $cnt = count($state['data']['entries'] ?? array());
        $lines = array(
            "🤔 <b>Handwriting Clear Karne Ke Liye ({$cnt} rows milin):</b>",
            "Kuch cheezein saaf samajh nahi aayin — reply karke bata dein:",
            "",
        );
        foreach ($qs as $i => $q) {
            $lines[] = "<b>" . ($i + 1) . ".</b> " . htmlspecialchars((string)$q);
        }
        $lines[] = "";
        $lines[] = "<i>Reply example:</i> <code>1: 130, 2: Shift A</code>";
        $lines[] = "<i>Ya <code>skip</code> likh dein agar jaisa read hua waise hi preview dekhna ho.</i>";

        $this->Telegrammodel->tg_request($token, 'sendMessage', array(
            'chat_id' => $chat_id,
            'text'    => implode("\n", $lines),
            'parse_mode' => 'HTML',
            'reply_to_message_id' => $msg_id ?: null,
        ));
        return array('handled' => true, 'note' => "Asked " . count($qs) . " clarification question(s)");
    }

    private function _pad($str, $len)
    {
        $s = preg_replace('/\s+/', ' ', trim((string)$str));
        if (mb_strlen($s, 'UTF-8') > $len) $s = mb_substr($s, 0, $len, 'UTF-8');
        return $s . str_repeat(' ', max(0, $len - mb_strlen($s, 'UTF-8')));
    }

    private function _send_preview_table($role, $chat_id, $state, $token, $cid, $msg_id = 0)
    {
        $this->_set_session($role, $chat_id, 'sheet_confirm', $state, $cid);
        $d = $state['data'];
        $rows = isset($d['entries']) && is_array($d['entries']) ? $d['entries'] : array();
        $n = count($rows);

        if ($role === 'production') {
            $dt = $d['entry_date'] ?? date('Y-m-d');
            $sh = strtoupper(trim((string)($d['shift'] ?? 'A'))) ?: 'A';
            $hdr = "📋 <b>Production Entry Preview (Approval Pending)</b>\n"
                 . "Date: <b>" . htmlspecialchars($dt) . "</b> | Shift: <b>{$sh}</b>"
                 . (!empty($d['supervisor']) ? " | Sup: " . htmlspecialchars($d['supervisor']) : '')
                 . " | Rows: <b>{$n}</b>\n\n";
            $tbl = array(
                "#  M/C          Size Grd  Mtr     Kg    Scr",
                "-- ------------ ---- ---- ------ ----- ----",
            );
            $tot_kg = 0; $tot_mtr = 0; $tot_scr = 0;
            foreach ($rows as $i => $r) {
                $kg  = floatval($r['actual_kg'] ?? 0);
                $mtr = floatval($r['actual_mtr'] ?? 0);
                $scr = floatval($r['scrap_kg'] ?? 0);
                $tot_kg += $kg; $tot_mtr += $mtr; $tot_scr += $scr;
                $tbl[] = $this->_pad(($i + 1), 2) . ' '
                       . $this->_pad($r['mc_name'] ?? '-', 12) . ' '
                       . $this->_pad($r['size_mm'] ?? '-', 4) . ' '
                       . $this->_pad($r['grade'] ?? '-', 4) . ' '
                       . $this->_pad($mtr > 0 ? round($mtr) : '-', 6) . ' '
                       . $this->_pad($kg > 0 ? number_format($kg, 1) : '-', 5) . ' '
                       . $this->_pad($scr > 0 ? number_format($scr, 1) : '0', 4);
            }
            $tbl[] = "-- ------------ ---- ---- ------ ----- ----";
            $tbl[] = "TOTAL                     " . $this->_pad(round($tot_mtr), 6) . ' ' . $this->_pad(number_format($tot_kg, 1), 5) . ' ' . $this->_pad(number_format($tot_scr, 1), 4);
        } else {
            $dt = $d['test_date'] ?? date('Y-m-d');
            $sh = strtoupper(trim((string)($d['shift'] ?? 'A'))) ?: 'A';
            $hdr = "🔬 <b>Spool QC Preview (Approval Pending)</b>\n"
                 . "Date: <b>" . htmlspecialchars($dt) . "</b> | Shift: <b>{$sh}</b>"
                 . (!empty($d['inspector']) ? " | QC: " . htmlspecialchars($d['inspector']) : '')
                 . " | Spools: <b>{$n}</b>\n\n";
            $tbl = array(
                "#  M/C     Spool   Dia   BL     Res",
                "-- ------- ------- ----- ------ ----",
            );
            foreach ($rows as $i => $r) {
                $dec = strtoupper(substr((string)($r['decision'] ?? 'Pass'), 0, 4));
                $tbl[] = $this->_pad(($i + 1), 2) . ' '
                       . $this->_pad($r['mc_name'] ?? '-', 7) . ' '
                       . $this->_pad($r['spool_no'] ?? '-', 7) . ' '
                       . $this->_pad(floatval($r['finish_size'] ?? ($r['size_mm'] ?? 0)) ?: '-', 5) . ' '
                       . $this->_pad(floatval($r['breaking_load'] ?? 0) ?: '-', 6) . ' '
                       . $this->_pad($dec, 4);
            }
        }

        $text = $hdr . "<pre>" . htmlspecialchars(implode("\n", $tbl)) . "</pre>\n\n"
              . "<i>Koi correction ho to message likh dein (e.g. <code>row 2 kg 145</code>), warna niche Approve dabayein:</i>";

        $this->Telegrammodel->tg_request($token, 'sendMessage', array(
            'chat_id'             => $chat_id,
            'text'                => $text,
            'parse_mode'          => 'HTML',
            'reply_to_message_id' => $msg_id ?: null,
            'reply_markup'        => array(
                'inline_keyboard' => array(
                    array(
                        array('text' => "✅ Approve & Save All ({$n})", 'callback_data' => "sb_ok:{$role}"),
                        array('text' => '❌ Cancel', 'callback_data' => "sb_no:{$role}"),
                    ),
                ),
            ),
        ));
        return array('handled' => true, 'note' => "Sent {$role} preview table ({$n} rows)");
    }

    /* ---------- 3. HANDLE INLINE APPROVE / CANCEL CALLBACK ---------- */
    public function handle_callback($role, $cb, $token, $cid)
    {
        $cb_id   = $cb['id'] ?? '';
        $data    = (string)($cb['data'] ?? '');
        $chat_id = (string)($cb['message']['chat']['id'] ?? '');
        $msg_id  = intval($cb['message']['message_id'] ?? 0);
        $user    = trim(($cb['from']['first_name'] ?? '') . ' ' . ($cb['from']['last_name'] ?? '')) ?: 'Telegram User';

        if ($data === "sb_no:{$role}") {
            $this->_set_session($role, $chat_id, 'idle', array(), $cid);
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Cancelled'));
            if ($chat_id && $msg_id) {
                $this->Telegrammodel->tg_request($token, 'editMessageText', array(
                    'chat_id' => $chat_id, 'message_id' => $msg_id,
                    'text'    => "❌ Cancelled by " . htmlspecialchars($user) . ". No ERP entries saved.",
                    'parse_mode' => 'HTML',
                ));
            }
            return array('handled' => true, 'note' => 'Sheet approval cancelled');
        }

        if ($data !== "sb_ok:{$role}") return array('handled' => false);

        $sess = $this->_get_session($role, $chat_id, $cid);
        if ($sess['step'] !== 'sheet_confirm' || empty($sess['state']['data']['entries'])) {
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Draft expired or already saved.', 'show_alert' => true));
            return array('handled' => true);
        }

        // Atomic duplicate-save lock: prevents double/triple inserts on repeated callback deliveries
        $this->db->query(
            "UPDATE ai_telegram_bot_sessions SET step = 'processing', updated_at = NOW() WHERE company_id = ? AND bot_role = ? AND chat_id = ? AND step = 'sheet_confirm'",
            array($cid, $role, $chat_id)
        );
        if ($this->db->affected_rows() !== 1) {
            $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Already saving, please wait...'));
            return array('handled' => true);
        }

        $d = $sess['state']['data'];
        $rows = $d['entries'];
        $machines = $this->_get_machines();
        $now = date('Y-m-d H:i:s');
        $actor = 'TG:' . $user;

        if ($role === 'production') {
            $entry_date = !empty($d['entry_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['entry_date']) ? $d['entry_date'] : date('Y-m-d');
            $shift = in_array(strtoupper(trim((string)($d['shift'] ?? 'A'))), array('A', 'B'), true) ? strtoupper(trim($d['shift'])) : 'A';
            $saved_ids = array();
            $warn_notes = array();
            foreach ($rows as $r) {
                $mc_id = $this->_match_mc_id($r['mc_name'] ?? '', $machines);
                $enr = $this->_enrich_prod_row($r, $mc_id, trim((string)($d['supervisor'] ?? '')));
                $ins = $enr['data'];
                $ins['entry_date'] = $entry_date;
                $ins['shift']      = $shift;
                $ins['mc_id']      = $mc_id;
                $ins['save_by']    = $actor;
                $ins['save_date']  = $now;
                $this->db->insert('production_entry', $ins);
                $nid = intval($this->db->insert_id());
                $saved_ids[] = $nid;
                if (!empty($enr['flags'])) {
                    $warn_notes[] = "#{$nid}: " . implode(', ', $enr['flags']);
                }
            }
            $ref = 'PROD-' . count($saved_ids) . 'rows (#' . ($saved_ids[0] ?? 0) . (count($saved_ids) > 1 ? '–#' . end($saved_ids) : '') . ')';
            $summary = "Saved " . count($saved_ids) . " production entries for {$entry_date} (Shift {$shift})";
            if (!empty($warn_notes)) {
                $summary .= "\n⚠️ Verify: " . implode(' | ', $warn_notes);
            }
        } else {
            $test_date = !empty($d['test_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['test_date']) ? $d['test_date'] : date('Y-m-d');
            $shift = in_array(strtoupper(trim((string)($d['shift'] ?? 'A'))), array('A', 'B'), true) ? strtoupper(trim($d['shift'])) : 'A';
            $pass = 0; $dev = 0; $fail = 0; $tot_wt = 0.0;
            foreach ($rows as $r) {
                $dec_raw = strtolower(trim((string)($r['decision'] ?? 'pass')));
                if (strpos($dec_raw, 'fail') === 0 || $dec_raw === 'f') $fail++;
                elseif (strpos($dec_raw, 'dev') === 0 || $dec_raw === 'd') $dev++;
                else $pass++;
                $tot_wt += floatval($r['weight_kg'] ?? 0);
            }
            $batch_no = 'TGQC-' . date('ymd-His');
            $first_mc = $this->_match_mc_id($rows[0]['mc_name'] ?? '', $machines);
            $this->db->insert('qc_log_test', array(
                'qc_batch_no'           => $batch_no,
                'entry_date'            => $test_date,
                'shift'                 => $shift,
                'mc_no'                 => $first_mc,
                'finish_size'           => floatval($rows[0]['finish_size'] ?? ($rows[0]['size_mm'] ?? 0)),
                'construction'          => trim((string)($rows[0]['construction'] ?? '')),
                'inspector_name'        => trim((string)($d['inspector'] ?? $user)),
                'spool_from'            => trim((string)($rows[0]['spool_no'] ?? '')),
                'spool_to'              => trim((string)($rows[count($rows) - 1]['spool_no'] ?? '')),
                'total_coils'           => count($rows),
                'total_pass_coils'      => $pass,
                'total_deviation_coils' => $dev,
                'total_fail_coils'      => $fail,
                'total_weight_kg'       => $tot_wt,
                'remarks'               => 'Uploaded via Telegram Quality Bot (MCI-QC-SPT-04)',
                'status'                => 'Completed',
                'save_by'               => $actor,
                'save_date'             => $now,
            ));
            $log_id = intval($this->db->insert_id());
            foreach ($rows as $r) {
                $dec_raw = strtolower(trim((string)($r['decision'] ?? 'pass')));
                $dec = 'Pass';
                if (strpos($dec_raw, 'fail') === 0 || $dec_raw === 'f') $dec = 'Fail';
                elseif (strpos($dec_raw, 'dev') === 0 || $dec_raw === 'd') $dec = 'Deviation';
                $this->db->insert('qc_test1', array(
                    'qc_log_test_id'  => $log_id,
                    'coil_no'         => trim((string)($r['spool_no'] ?? '')),
                    'coil_weight'     => floatval($r['weight_kg'] ?? 0),
                    'length_mtr'      => floatval($r['length_mtr'] ?? 0),
                    'no_of_joints'    => intval($r['joints'] ?? 0),
                    'finish_size'     => floatval($r['finish_size'] ?? ($r['size_mm'] ?? 0)),
                    'lay_length'      => floatval($r['lay_length'] ?? 0),
                    'breaking_load'   => floatval($r['breaking_load'] ?? 0),
                    'uts'             => floatval($r['uts'] ?? 0),
                    'elongation_pct'  => floatval($r['elongation_pct'] ?? 0),
                    'torsion_test'    => intval($r['torsion_test'] ?? 0),
                    'bend_test'       => intval($r['bend_test'] ?? 0),
                    'zinc_coating'    => floatval($r['zinc_coating'] ?? 0),
                    'surface_check'   => trim((string)($r['surface_check'] ?? '')),
                    'internal_status' => $dec,
                    'external_status' => $dec,
                    'qc_decision'     => $dec,
                    'nc_reason'       => trim((string)($r['nc_reason'] ?? '')),
                    'remarks'         => trim((string)($r['mc_name'] ?? '') . ' ' . ($r['grade'] ?? '')),
                    'save_by'         => $actor,
                    'save_date'       => $now,
                ));
            }
            $ref = $batch_no . " (Log #{$log_id})";
            $summary = "Saved " . count($rows) . " QC spools (Pass: {$pass}, Dev: {$dev}, Fail: {$fail})";
        }

        // Log committed photo hash to prevent duplicate saves later
        if ($this->db->table_exists('ai_telegram_inbox')) {
            $this->db->insert('ai_telegram_inbox', array(
                'company_id'      => $cid,
                'chat_id'         => $chat_id,
                'chat_title'      => ($role === 'production' ? 'Production Bot' : 'Quality Bot'),
                'sender_name'     => $user,
                'detected_action' => ($role === 'production' ? 'sheet_production_entry' : 'sheet_qc_entry'),
                'payload_json'    => json_encode($d, JSON_UNESCAPED_UNICODE),
                'ai_explanation'  => $summary,
                'record_ref'      => $ref,
                'local_file'      => $sess['state']['local_file'] ?? '',
                'file_hash'       => $sess['state']['file_hash'] ?? '',
                'status'          => 'Committed',
                'created_at'      => $now,
                'processed_at'    => $now,
            ));
        }

        $this->_set_session($role, $chat_id, 'idle', array(), $cid);
        $this->Telegrammodel->tg_request($token, 'answerCallbackQuery', array('callback_query_id' => $cb_id, 'text' => 'Saved to ERP!'));
        if ($chat_id && $msg_id) {
            $this->Telegrammodel->tg_request($token, 'editMessageText', array(
                'chat_id' => $chat_id, 'message_id' => $msg_id,
                'text'    => "✅ <b>Approved &amp; Saved to Metalcore ERP!</b>\n" . htmlspecialchars($summary) . "\n🔖 Ref: <b>" . htmlspecialchars($ref) . "</b>\nApproved by: " . htmlspecialchars($user),
                'parse_mode' => 'HTML',
            ));
        }
        return array('handled' => true, 'note' => "Approved {$ref}");
    }

    /**
     * Smartly enrich a handwritten Production Sheet row using:
     *   1) Sheet values (always priority for qty_in_meter, total_qty, scrap_qty, no_of_spools, remarks)
     *   2) Active Production Plan matching (size + construction + material/grade)
     *   3) Previous entry on the same machine (fallback for RPM/Pitch/WT/Target/Helper)
     *   4) Auto-matched Employee Code (operator_id)
     */
    private function _enrich_prod_row($r, $mc_id, $supervisor = '')
    {
        $size = trim((string)($r['size_mm'] ?? ''));
        $cons = str_replace(array(' ', '*'), array('', 'x'), trim((string)($r['construction'] ?? '')));
        $raw_grade = trim((string)($r['grade'] ?? ''));
        $raw_mat   = strtoupper(trim((string)($r['material'] ?? '')));
        if ($raw_mat !== 'GI' && $raw_mat !== 'SS') {
            $mc_txt = strtoupper(trim((string)($r['mc_name'] ?? '')));
            if (preg_match('/\bSS\b/i', $mc_txt . ' ' . $raw_grade) || stripos($raw_grade, 'G304') !== false) {
                $raw_mat = 'SS';
            } elseif (preg_match('/\bGI\b/i', $mc_txt . ' ' . $raw_grade) || preg_match('/\b(38B|51A|52A|52B|62A|62B)\b/i', $raw_grade)) {
                $raw_mat = 'GI';
            }
        }
        $mat_grade = $raw_grade;
        if ($raw_mat !== '' && stripos($mat_grade, $raw_mat) === false) {
            $mat_grade = trim($raw_mat . ' ' . $raw_grade);
        }

        $item_cat = (preg_match('/7\s*x|6\s*x|rope/i', $cons)) ? 'Rope' : 'Strand';

        // Match operator name -> employee.emp_code
        $op_in = trim((string)($r['operator'] ?? ''));
        $op_id = $op_in;
        if ($op_in !== '' && $this->db->table_exists('employee')) {
            $op_like = $this->db->escape_like_str($op_in);
            $emp = $this->db->query("SELECT emp_code FROM employee WHERE status='Active' AND (emp_code = ? OR first_name LIKE '%{$op_like}%' OR CONCAT(first_name,' ',last_name) LIKE '%{$op_like}%') LIMIT 1", array($op_in))->row_array();
            if (!empty($emp['emp_code'])) $op_id = $emp['emp_code'];
        }

        // 1) Find best matching Active Production Plan
        $plan = null;
        if ($this->db->table_exists('production_plan')) {
            $size_num = floatval($size);
            if ($size_num > 0) {
                $plan_cands = $this->db->query("
                    SELECT * FROM production_plan
                    WHERE status IN ('Running','In Progress','Planned','Pending')
                      AND ABS(CAST(size AS DECIMAL(10,3)) - ?) < 0.05
                    ORDER BY FIELD(status,'Running','In Progress','Planned','Pending'), plan_id DESC
                    LIMIT 10
                ", array($size_num))->result_array();
                foreach ($plan_cands as $pc) {
                    $pc_cons = str_replace(array(' ', '*'), array('', 'x'), trim((string)($pc['construction'] ?? '')));
                    $pc_mg   = strtoupper(trim((string)($pc['material_grade'] ?? '')));
                    $cons_ok = ($cons === '' || strcasecmp($pc_cons, $cons) === 0);
                    $mat_ok  = ($raw_mat === '' || $pc_mg === '' || strpos($pc_mg, $raw_mat) !== false);
                    $grd_ok  = ($raw_grade === '' || $pc_mg === '' || stripos($pc_mg, $raw_grade) !== false);
                    if ($cons_ok && $mat_ok && $grd_ok) {
                        $plan = $pc;
                        break;
                    }
                }
                if (!$plan && !empty($plan_cands)) {
                    $plan = $plan_cands[0];
                }
            }
        }

        // 2) Previous entry on the same machine (fallback for missing machine params)
        $prev = null;
        if ($mc_id > 0 && $this->db->table_exists('production_entry')) {
            $prev = $this->db->query("
                SELECT * FROM production_entry
                WHERE mc_id = ? AND (plan_id > 0 OR wt_mt > 0) AND save_by NOT LIKE 'TG:%'
                ORDER BY entry_date DESC, entry_id DESC
                LIMIT 1
            ", array($mc_id))->row_array();
            if (!$prev) {
                $prev = $this->db->query("SELECT * FROM production_entry WHERE mc_id = ? AND wt_mt > 0 ORDER BY entry_date DESC, entry_id DESC LIMIT 1", array($mc_id))->row_array();
            }
        }

        // Merge with priority: Sheet > Plan > Previous Entry > Default
        $pick_num = function($sheet_v, $plan_k, $prev_k, $def = 0.0) use ($plan, $prev) {
            if (floatval($sheet_v) > 0) return floatval($sheet_v);
            if ($plan && isset($plan[$plan_k]) && floatval($plan[$plan_k]) > 0) return floatval($plan[$plan_k]);
            if ($prev && isset($prev[$prev_k]) && floatval($prev[$prev_k]) > 0) return floatval($prev[$prev_k]);
            return $def;
        };
        $pick_str = function($sheet_v, $plan_k, $prev_k, $def = '') use ($plan, $prev) {
            $s = trim((string)$sheet_v);
            if ($s !== '') return $s;
            if ($plan && !empty($plan[$plan_k])) return trim((string)$plan[$plan_k]);
            if ($prev && !empty($prev[$prev_k])) return trim((string)$prev[$prev_k]);
            return $def;
        };

        $qty_mtr = floatval($r['actual_mtr'] ?? 0);
        $qty_kg  = floatval($r['actual_kg'] ?? 0);
        $scrap   = floatval($r['scrap_kg'] ?? 0);
        $spools  = intval($r['bobbins'] ?? 0);

        $wt_mt      = $pick_num(0, 'wt_mt', 'wt_mt', ($qty_mtr > 0 && $qty_kg > 0) ? round(($qty_kg / $qty_mtr) * 1000, 3) : 0);
        $mc_speed   = $pick_num($r['rpm'] ?? 0, 'mc_speed', 'mc_speed', 0);
        $pitch      = $pick_num($r['pitch'] ?? 0, 'pitch', 'pitch', 0);
        $line_speed = $pick_num(0, 'line_speed', 'line_speed', ($mc_speed > 0 && $pitch > 0) ? round(($mc_speed * $pitch) / 1000, 2) : 0);
        $mc_cap     = $pick_num(0, 'mc_capacity', 'mc_capacity', ($line_speed > 0) ? round($line_speed * 60, 2) : 0);
        $shift_hrs  = $pick_num(0, 'shift_hours', 'shift_hours', 12.0);
        $run_hrs    = $shift_hrs;
        $tgt_mtrs   = $pick_num($r['target'] ?? 0, 'shift_target_100', 'target_mtrs', ($mc_cap > 0) ? round($mc_cap * $shift_hrs, 2) : 0);
        $prod_tgt   = ($plan && floatval($plan['wt_mt'] ?? 0) > 0 && $tgt_mtrs > 0)
            ? round(($tgt_mtrs * floatval($plan['wt_mt'])) / 1000, 2)
            : (($wt_mt > 0 && $tgt_mtrs > 0) ? round(($tgt_mtrs * $wt_mt) / 1000, 2) : ($prev ? floatval($prev['production_target'] ?? 0) : 0));
        $cur_speed  = $pick_num(0, 'target_speed', 'current_speed', 0);
        $eff_per    = ($prod_tgt > 0 && $qty_kg > 0) ? round(($qty_kg / $prod_tgt) * 100, 2) : (($tgt_mtrs > 0 && $qty_mtr > 0) ? round(($qty_mtr / $tgt_mtrs) * 100, 2) : 0);

        $rmk = trim((string)($r['remarks'] ?? ''));
        if (!empty($r['rm_wire_lot'])) $rmk = trim("Lot: {$r['rm_wire_lot']} " . $rmk);
        if ($supervisor !== '')        $rmk = trim("Sup: {$supervisor} " . $rmk);

        $data = array(
            'plan_id'                  => $plan ? intval($plan['plan_id']) : ($prev ? intval($prev['plan_id']) : 0),
            'design_id'                => $plan ? intval($plan['design_id'] ?? 0) : ($prev ? intval($prev['design_id'] ?? 0) : 0),
            'design_stage'             => $prev ? intval($prev['design_stage'] ?? 0) : ($item_cat === 'Rope' ? 3 : 2),
            'operation'                => $pick_str('', 'operation', 'operation', 'Finish'),
            'item_category'            => $pick_str($item_cat, 'item_category', 'item_category', $item_cat),
            'construction'             => $pick_str($cons, 'construction', 'construction', ''),
            'material_grade'           => $pick_str($mat_grade, 'material_grade', 'material_grade', ''),
            'size'                     => $pick_str($size, 'size', 'size', ''),
            'spec_label'               => $pick_str('', 'spec_label', 'spec_label', trim("{$size} mm {$item_cat} ({$cons}) {$mat_grade}")),
            'input_wire_dia'           => $pick_str('', 'input_wire_dia', 'input_wire_dia', ''),
            'wt_mt'                    => round($wt_mt, 3),
            'mc_speed'                 => round($mc_speed, 2),
            'pitch'                    => round($pitch, 2),
            'line_speed'               => round($line_speed, 2),
            'mc_capacity'              => round($mc_cap, 2),
            'operator_id'              => $op_id,
            'helper_id'                => $prev ? trim((string)($prev['helper_id'] ?? '')) : '',
            'shift_hours'              => round($shift_hrs, 2),
            'total_machine_runing_hrs' => round($run_hrs, 2),
            'current_speed'            => round($cur_speed, 2),
            'production_target'        => round($prod_tgt, 2),
            'target_mtrs'              => round($tgt_mtrs, 2),
            'qty_in_meter'             => round($qty_mtr, 2),
            'total_qty'                => round($qty_kg, 2),
            'no_of_spools'             => $spools,
            'scrap_qty'                => round($scrap, 2),
            'stock_target'             => ($item_cat === 'Rope') ? 'FG' : 'WIP',
            'eff_per'                  => round($eff_per, 2),
            'down_reason'              => trim((string)($r['downtime_reason'] ?? '')),
            'remarks'                  => $rmk,
        );

        // Compute anomaly flags for Telegram notice
        $flags = array();
        if (intval($data['plan_id']) <= 0) $flags[] = 'No Plan Linked';
        if ($qty_mtr > 0 && $qty_kg > 0 && $wt_mt > 0) {
            $exp_kg = ($qty_mtr * $wt_mt) / 1000.0;
            if ($exp_kg > 0 && abs($qty_kg - $exp_kg) / $exp_kg > 0.05) {
                $flags[] = 'Wt/Mtr diff vs Plan (' . round($qty_kg, 1) . ' vs ' . round($exp_kg, 1) . ' Kg)';
            }
        }
        if (($qty_kg + $scrap) > 0 && ($scrap / ($qty_kg + $scrap)) > 0.05) {
            $flags[] = 'High Scrap ' . round(($scrap / ($qty_kg + $scrap)) * 100, 1) . '%';
        }
        if ($eff_per > 0 && ($eff_per < 45 || $eff_per > 115)) {
            $flags[] = 'Eff ' . round($eff_per, 1) . '%';
        }
        if ($mc_speed <= 0) $flags[] = 'RPM missing';

        return array('data' => $data, 'flags' => $flags);
    }
}
