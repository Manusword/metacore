<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Reusable SMTP Email Engine for MetalCore ERP.
 * Reads configuration strictly from `company` table matching active session `company_id`.
 * Works reliably on both local XAMPP (Windows PHP 8) and live cPanel (SSL 465 / TLS 587).
 */
class Erpmailmodel extends CI_Model
{
    private function _cid($company_id = null)
    {
        if ($company_id !== null && intval($company_id) > 0) {
            return intval($company_id);
        }
        $sid = intval($this->session->userdata('company_id'));
        return $sid > 0 ? $sid : 1;
    }

    public function ensure_log_table()
    {
        if (!$this->db->table_exists('erp_email_log')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_email_log` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `module_key` VARCHAR(50) NOT NULL DEFAULT '',
                    `ref_no` VARCHAR(80) NOT NULL DEFAULT '',
                    `to_email` TEXT NULL,
                    `cc_email` TEXT NULL,
                    `subject` VARCHAR(255) NOT NULL DEFAULT '',
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Sent',
                    `error_msg` TEXT NULL,
                    `sent_by` VARCHAR(80) NOT NULL DEFAULT '',
                    `sent_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_mod_ref` (`module_key`, `ref_no`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function get_settings($company_id = null)
    {
        $cid = $this->_cid($company_id);
        $row = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        if (empty($row)) {
            $row = $this->db->get_where('company', array('prime_company' => 1))->row_array();
        }
        if (empty($row)) {
            $row = array();
        }

        $modules = array();
        if (!empty($row['mail_modules_json'])) {
            $dec = json_decode($row['mail_modules_json'], true);
            if (is_array($dec)) {
                $modules = $dec;
            }
        }

        $port = trim((string)($row['mail_port'] ?? '465'));
        $enc  = strtolower(trim((string)($row['mail_encryption'] ?? '')));
        if ($enc === '') {
            $enc = ($port === '465') ? 'ssl' : (($port === '587') ? 'tls' : 'none');
        }

        return array(
            'company_id'  => $cid,
            'company_name'=> !empty($row['full_name']) ? $row['full_name'] : 'MetalCore Industries',
            'enabled'     => (isset($row['mail_enabled']) ? ($row['mail_enabled'] === 'Yes') : true),
            'server'      => trim((string)($row['mail_server'] ?? '')),
            'port'        => intval($port ?: 465),
            'encryption'  => $enc,
            'username'    => trim((string)($row['mail_username'] ?? '')),
            'password'    => (string)($row['mail_pass'] ?? ''),
            'from_name'   => !empty($row['mail_from_name']) ? trim((string)$row['mail_from_name']) : (!empty($row['full_name']) ? trim((string)$row['full_name']) : 'MetalCore Industries'),
            'reply_to'    => trim((string)($row['mail_reply_to'] ?? '')),
            'imap_server' => trim((string)($row['mail_imap_server'] ?? '')),
            'imap_port'   => trim((string)($row['mail_imap_port'] ?? '993')),
            'pop3_port'   => trim((string)($row['mail_pop3_port'] ?? '995')),
            'modules'     => $modules,
        );
    }

    public function is_module_enabled($module_key, $company_id = null)
    {
        $cfg = $this->get_settings($company_id);
        if (!$cfg['enabled']) {
            return false;
        }
        return !empty($cfg['modules'][$module_key]);
    }

    private function _parse_emails($raw)
    {
        $out = array();
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/[,;]+/', (string)$raw);
        }
        foreach ($parts as $p) {
            $e = trim($p);
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL)) {
                $out[] = $e;
            }
        }
        return array_values(array_unique($out));
    }

    /**
     * Send an HTML email via active company SMTP settings.
     * Returns ['ok' => bool, 'message' => string, 'error' => string]
     */
    public function send_mail($to, $subject, $html_body, $opts = array())
    {
        $company_id  = isset($opts['company_id']) ? intval($opts['company_id']) : null;
        $module_key  = isset($opts['module_key']) ? (string)$opts['module_key'] : '';
        $ref_no      = isset($opts['ref_no']) ? (string)$opts['ref_no'] : '';
        $cc_raw      = isset($opts['cc']) ? $opts['cc'] : '';
        $attachments = (isset($opts['attachments']) && is_array($opts['attachments'])) ? $opts['attachments'] : array();

        $cfg = $this->get_settings($company_id);
        if (!$cfg['enabled']) {
            return array('ok' => false, 'message' => '', 'error' => 'Master Email is disabled in Page/setting -> Email tab.');
        }
        if ($module_key !== '' && empty($cfg['modules'][$module_key])) {
            return array('ok' => false, 'message' => '', 'error' => 'Email is not enabled for this module (' . $module_key . ') in Page/setting -> Email tab.');
        }
        if ($cfg['server'] === '' || $cfg['username'] === '' || $cfg['password'] === '') {
            return array('ok' => false, 'message' => '', 'error' => 'SMTP Server, Username, or Password is missing in Page/setting -> Email tab.');
        }

        $to_list = $this->_parse_emails($to);
        if (empty($to_list)) {
            return array('ok' => false, 'message' => '', 'error' => 'Please enter at least one valid recipient email address.');
        }
        $cc_list = $this->_parse_emails($cc_raw);

        $subject = trim(str_replace(array("\r", "\n"), ' ', (string)$subject));
        if ($subject === '') {
            $subject = $cfg['from_name'] . ' Notification';
        }

        // Build raw RFC-2822 / RFC-2046 MIME message once (used for SMTP delivery + IMAP Sent folder sync)
        $raw_mime = $this->_build_raw_mime($cfg, $to_list, $cc_list, $subject, $html_body, $attachments);

        // Primary: direct stream_socket_client SMTP (handles SSL 465 & TLS 587 cleanly on PHP 8 Windows + cPanel)
        $res = $this->_send_via_smtp_socket($cfg, $to_list, $cc_list, $raw_mime);

        // Fallback: CodeIgniter Email library if socket attempt failed
        if (!$res['ok']) {
            $ci_res = $this->_send_via_ci_email($cfg, $to_list, $cc_list, $subject, $html_body, $attachments);
            if ($ci_res['ok']) {
                $res = $ci_res;
            } else {
                $res['error'] = $res['error'] . ' | CI fallback: ' . $ci_res['error'];
            }
        }

        // Auto-sync copy to IMAP Sent folder (so sent emails appear in Outlook / Webmail Sent Items)
        $imap_synced = false;
        if ($res['ok']) {
            $imap_res = $this->_append_to_imap_sent($cfg, $raw_mime);
            $imap_synced = !empty($imap_res['ok']);
            if ($imap_synced) {
                $res['message'] .= ' (Saved in Sent folder)';
            }
        }
        $res['imap_synced'] = $imap_synced;

        // Persist email log
        $this->ensure_log_table();
        $sent_by = (string)($this->session->userdata('login_username') ?: $this->session->userdata('login_emp_id') ?: 'system');
        $this->db->insert('erp_email_log', array(
            'company_id' => $cfg['company_id'],
            'module_key' => $module_key,
            'ref_no'     => $ref_no,
            'to_email'   => implode(', ', $to_list),
            'cc_email'   => implode(', ', $cc_list),
            'subject'    => mb_substr($subject, 0, 250),
            'status'     => $res['ok'] ? 'Sent' : 'Failed',
            'error_msg'  => $res['ok'] ? '' : mb_substr((string)$res['error'], 0, 1000),
            'sent_by'    => $sent_by,
            'sent_at'    => date('Y-m-d H:i:s'),
        ));

        return $res;
    }

    private function _send_via_ci_email($cfg, $to_list, $cc_list, $subject, $html_body, $attachments = array())
    {
        try {
            $this->load->library('email');
            $config = array(
                'protocol'     => 'smtp',
                'smtp_host'    => $cfg['server'],
                'smtp_port'    => $cfg['port'],
                'smtp_user'    => $cfg['username'],
                'smtp_pass'    => $cfg['password'],
                'smtp_crypto'  => ($cfg['encryption'] === 'none') ? '' : $cfg['encryption'],
                'smtp_timeout' => 20,
                'mailtype'     => 'html',
                'charset'      => 'utf-8',
                'newline'      => "\r\n",
                'crlf'         => "\r\n",
                'wordwrap'     => FALSE,
            );
            $this->email->clear(TRUE);
            $this->email->initialize($config);
            $this->email->from($cfg['username'], $cfg['from_name']);
            if ($cfg['reply_to'] !== '' && filter_var($cfg['reply_to'], FILTER_VALIDATE_EMAIL)) {
                $this->email->reply_to($cfg['reply_to'], $cfg['from_name']);
            }
            $this->email->to($to_list);
            if (!empty($cc_list)) {
                $this->email->cc($cc_list);
            }
            $this->email->subject($subject);
            $this->email->message($html_body);
            if (!empty($attachments)) {
                foreach ($attachments as $att) {
                    if (!empty($att['content']) && !empty($att['filename'])) {
                        $this->email->attach($att['content'], 'attachment', $att['filename'], !empty($att['mime']) ? $att['mime'] : 'application/pdf');
                    }
                }
            }

            if (@$this->email->send(FALSE)) {
                return array('ok' => true, 'message' => 'Email sent successfully to ' . implode(', ', $to_list), 'error' => '');
            }
            $dbg = strip_tags((string)$this->email->print_debugger(array('headers')));
            return array('ok' => false, 'message' => '', 'error' => trim($dbg) ?: 'CI Email send failed.');
        } catch (Throwable $e) {
            return array('ok' => false, 'message' => '', 'error' => $e->getMessage());
        }
    }

    private function _smtp_read($fp)
    {
        $data = '';
        while (!feof($fp)) {
            $line = fgets($fp, 515);
            if ($line === false) break;
            $data .= $line;
            if (strlen($line) < 4 || substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return trim($data);
    }

    private function _smtp_cmd($fp, $cmd, $expect_codes)
    {
        if ($cmd !== null) {
            fwrite($fp, $cmd . "\r\n");
        }
        $resp = $this->_smtp_read($fp);
        $code = intval(substr($resp, 0, 3));
        if (!in_array($code, (array)$expect_codes, true)) {
            return array(false, $resp);
        }
        return array(true, $resp);
    }

    private function _build_raw_mime($cfg, $to_list, $cc_list, $subject, $html_body, $attachments = array())
    {
        $host = $cfg['server'];
        $enc_from_name = '=?UTF-8?B?' . base64_encode($cfg['from_name']) . '?=';
        $enc_subject   = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $msg_id        = '<' . uniqid('mc_', true) . '@' . preg_replace('/^mail\./i', '', $host) . '>';

        $headers = array();
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'Message-ID: ' . $msg_id;
        $headers[] = 'From: ' . $enc_from_name . ' <' . $cfg['username'] . '>';
        if ($cfg['reply_to'] !== '' && filter_var($cfg['reply_to'], FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $cfg['reply_to'];
        }
        $headers[] = 'To: ' . implode(', ', $to_list);
        if (!empty($cc_list)) {
            $headers[] = 'Cc: ' . implode(', ', $cc_list);
        }
        $headers[] = 'Subject: ' . $enc_subject;
        $headers[] = 'MIME-Version: 1.0';

        // Filter valid in-memory attachments
        $valid_att = array();
        if (!empty($attachments)) {
            foreach ($attachments as $att) {
                if (!empty($att['content']) && !empty($att['filename'])) {
                    $valid_att[] = $att;
                }
            }
        }

        if (empty($valid_att)) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            return implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($html_body), 76, "\r\n");
        }

        // RFC-2046 multipart/mixed with HTML body + in-memory binary PDF attachment(s)
        $boundary = '==MC_ERP_MIXED_' . md5(uniqid('', true));
        $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';

        $body_parts = array();
        // Part 1: HTML message body
        $body_parts[] = "--{$boundary}\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html_body), 76, "\r\n");

        // Part 2+: Binary attachments (PDF, etc.)
        foreach ($valid_att as $att) {
            $fname = preg_replace('/[^A-Za-z0-9._\-]/', '_', (string)$att['filename']);
            $mime  = !empty($att['mime']) ? (string)$att['mime'] : 'application/pdf';
            $body_parts[] = "--{$boundary}\r\n"
                . "Content-Type: {$mime}; name=\"{$fname}\"\r\n"
                . "Content-Transfer-Encoding: base64\r\n"
                . "Content-Disposition: attachment; filename=\"{$fname}\"\r\n\r\n"
                . chunk_split(base64_encode($att['content']), 76, "\r\n");
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . implode("\r\n", $body_parts) . "\r\n--{$boundary}--\r\n";
    }

    private function _send_via_smtp_socket($cfg, $to_list, $cc_list, $raw_mime)
    {
        $host = $cfg['server'];
        $port = intval($cfg['port']);
        $enc  = $cfg['encryption'];

        $remote = (($enc === 'ssl') ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create(array(
            'ssl' => array(
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ),
        ));

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return array('ok' => false, 'message' => '', 'error' => "SMTP connect failed ({$host}:{$port}): {$errstr} ({$errno})");
        }
        stream_set_timeout($fp, 20);

        list($ok, $resp) = $this->_smtp_cmd($fp, null, array(220));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP greeting error: ' . $resp); }

        $helo_host = isset($_SERVER['SERVER_NAME']) && $_SERVER['SERVER_NAME'] !== '' ? $_SERVER['SERVER_NAME'] : 'metalcoreind.com';
        list($ok, $resp) = $this->_smtp_cmd($fp, 'EHLO ' . $helo_host, array(250));
        if (!$ok) {
            list($ok, $resp) = $this->_smtp_cmd($fp, 'HELO ' . $helo_host, array(250));
            if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP EHLO error: ' . $resp); }
        }

        if ($enc === 'tls') {
            list($ok, $resp) = $this->_smtp_cmd($fp, 'STARTTLS', array(220));
            if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'STARTTLS failed: ' . $resp); }
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return array('ok' => false, 'message' => '', 'error' => 'TLS crypto handshake failed.');
            }
            list($ok, $resp) = $this->_smtp_cmd($fp, 'EHLO ' . $helo_host, array(250));
            if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'Post-TLS EHLO failed: ' . $resp); }
        }

        // AUTH LOGIN
        list($ok, $resp) = $this->_smtp_cmd($fp, 'AUTH LOGIN', array(334));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP AUTH LOGIN failed: ' . $resp); }

        list($ok, $resp) = $this->_smtp_cmd($fp, base64_encode($cfg['username']), array(334));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP username rejected: ' . $resp); }

        list($ok, $resp) = $this->_smtp_cmd($fp, base64_encode($cfg['password']), array(235));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP authentication failed (check password): ' . $resp); }

        // Envelope
        list($ok, $resp) = $this->_smtp_cmd($fp, 'MAIL FROM:<' . $cfg['username'] . '>', array(250));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'MAIL FROM rejected: ' . $resp); }

        $all_rcpt = array_values(array_unique(array_merge($to_list, $cc_list)));
        foreach ($all_rcpt as $rcpt) {
            list($ok, $resp) = $this->_smtp_cmd($fp, 'RCPT TO:<' . $rcpt . '>', array(250, 251));
            if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => "RCPT TO <{$rcpt}> rejected: " . $resp); }
        }

        list($ok, $resp) = $this->_smtp_cmd($fp, 'DATA', array(354));
        if (!$ok) { fclose($fp); return array('ok' => false, 'message' => '', 'error' => 'SMTP DATA rejected: ' . $resp); }

        // Dot-stuff lines beginning with '.' per RFC 5321
        $stuffed = preg_replace('/^\./m', '..', $raw_mime);
        $payload = rtrim($stuffed, "\r\n") . "\r\n.";
        list($ok, $resp) = $this->_smtp_cmd($fp, $payload, array(250));
        $this->_smtp_cmd($fp, 'QUIT', array(221, 250));
        fclose($fp);

        if (!$ok) {
            return array('ok' => false, 'message' => '', 'error' => 'SMTP message delivery failed: ' . $resp);
        }
        return array('ok' => true, 'message' => 'Email sent successfully to ' . implode(', ', $to_list), 'error' => '');
    }

    private function _imap_read($fp, $tag = null)
    {
        $out = '';
        while (!feof($fp)) {
            $line = fgets($fp, 2048);
            if ($line === false) break;
            $out .= $line;
            if ($tag === null) {
                break;
            }
            if (strpos($line, $tag . ' ') === 0) {
                break;
            }
        }
        return trim($out);
    }

    /**
     * Appends a copy of the sent RFC-2822 email into the mailbox's IMAP Sent folder
     * so it syncs automatically into Outlook / Webmail Sent Items.
     */
    private function _append_to_imap_sent($cfg, $raw_mime)
    {
        $imap_host = !empty($cfg['imap_server']) ? $cfg['imap_server'] : $cfg['server'];
        $imap_port = !empty($cfg['imap_port']) ? intval($cfg['imap_port']) : 993;
        if ($imap_host === '' || $cfg['username'] === '' || $cfg['password'] === '') {
            return array('ok' => false, 'error' => 'IMAP config incomplete');
        }

        $remote = (($imap_port === 993) ? 'ssl://' : 'tcp://') . $imap_host . ':' . $imap_port;
        $ctx = stream_context_create(array(
            'ssl' => array(
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ),
        ));

        $errno = 0;
        $errstr = '';
        $fp = @stream_socket_client($remote, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if (!$fp) {
            return array('ok' => false, 'error' => "IMAP connect failed: {$errstr}");
        }
        stream_set_timeout($fp, 15);

        $greet = $this->_imap_read($fp, null);
        if (stripos($greet, '* OK') !== 0) {
            fclose($fp);
            return array('ok' => false, 'error' => 'IMAP greeting failed');
        }

        $u = str_replace(array('\\', '"'), array('\\\\', '\\"'), $cfg['username']);
        $p = str_replace(array('\\', '"'), array('\\\\', '\\"'), $cfg['password']);
        fwrite($fp, "A1 LOGIN \"{$u}\" \"{$p}\"\r\n");
        $login_resp = $this->_imap_read($fp, 'A1');
        if (stripos($login_resp, 'A1 OK') === false) {
            fclose($fp);
            return array('ok' => false, 'error' => 'IMAP login failed');
        }

        // Auto-detect Sent folder via \Sent special-use attribute (e.g. INBOX.Sent, Sent, Sent Items)
        fwrite($fp, "A2 LIST \"\" \"*\"\r\n");
        $list_resp = $this->_imap_read($fp, 'A2');
        $sent_folder = 'INBOX.Sent';
        $fallback_sent = '';
        foreach (preg_split('/\r?\n/', $list_resp) as $ln) {
            if (stripos($ln, '* LIST ') === 0) {
                if (preg_match('/\(([^)]*)\)\s+"[^"]*"\s+(?:"([^"]+)"|(\S+))/', $ln, $m)) {
                    $flags = $m[1];
                    $fname = !empty($m[2]) ? $m[2] : $m[3];
                    if (stripos($flags, '\\Sent') !== false) {
                        $sent_folder = $fname;
                        break;
                    }
                    if ($fallback_sent === '' && preg_match('/(^|\.)Sent(\s+Items)?$/i', $fname)) {
                        $fallback_sent = $fname;
                    }
                }
            }
        }
        if ($sent_folder === 'INBOX.Sent' && $fallback_sent !== '' && stripos($list_resp, 'INBOX.Sent') === false) {
            $sent_folder = $fallback_sent;
        }

        // Normalize CRLF for IMAP literal size accuracy
        $mime_crlf = preg_replace("/\r?\n/", "\r\n", rtrim($raw_mime, "\r\n")) . "\r\n";
        $len = strlen($mime_crlf);
        $folder_esc = str_replace(array('\\', '"'), array('\\\\', '\\"'), $sent_folder);

        fwrite($fp, "A3 APPEND \"{$folder_esc}\" (\\Seen) {{$len}}\r\n");
        $cont = $this->_imap_read($fp, null);
        if (strpos($cont, '+') !== 0) {
            fwrite($fp, "A4 LOGOUT\r\n");
            fclose($fp);
            return array('ok' => false, 'error' => 'IMAP APPEND rejected: ' . $cont);
        }

        fwrite($fp, $mime_crlf . "\r\n");
        $app_resp = $this->_imap_read($fp, 'A3');
        fwrite($fp, "A4 LOGOUT\r\n");
        fclose($fp);

        if (stripos($app_resp, 'A3 OK') === false) {
            return array('ok' => false, 'error' => 'IMAP APPEND failed: ' . $app_resp);
        }
        return array('ok' => true, 'folder' => $sent_folder);
    }
}
