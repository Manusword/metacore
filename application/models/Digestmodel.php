<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Daily Factory Digest (Telegram + Email), Instant Owner Alerts & Live Notification Feed
 */
class Digestmodel extends CI_Model
{
    private static $table_ready = false;

    public function ensure_tables()
    {
        if (self::$table_ready) return true;
        self::$table_ready = true;
        $this->db->query("
            CREATE TABLE IF NOT EXISTS erp_digest_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                digest_date DATE NOT NULL,
                slot_key VARCHAR(30) NOT NULL,
                channel VARCHAR(30) NOT NULL DEFAULT 'telegram',
                recipients_count INT NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'Sent',
                summary_text TEXT NULL,
                sent_at DATETIME NOT NULL,
                UNIQUE KEY uq_dig_slot (company_id, digest_date, slot_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return true;
    }

    public function get_low_stock_rm($limit = 20)
    {
        if (!$this->db->table_exists('product') || !$this->db->table_exists('product_stock')) return array();
        $sql = "
            SELECT * FROM (
                SELECT P.product_id, P.name, P.size, P.product_type,
                       CAST(COALESCE(P.reorder, 0) AS DECIMAL(12,2)) AS reorder,
                       CAST(COALESCE(P.max_level, 0) AS DECIMAL(12,2)) AS max_level,
                       COALESCE(SUM(CAST(PS.recive_stock_level AS DECIMAL(12,2))), 0) AS current_qty,
                       COALESCE(U.name, 'Kg') AS unit_name
                FROM product P
                LEFT JOIN product_stock PS ON PS.product_id = P.product_id
                LEFT JOIN unit U ON U.unit_id = P.unit_id
                WHERE P.status != 'Delete'
                  AND CAST(COALESCE(P.reorder, 0) AS DECIMAL(12,2)) > 0
                GROUP BY P.product_id
            ) T
            WHERE T.current_qty <= T.reorder
            ORDER BY (T.reorder - T.current_qty) DESC
            LIMIT " . intval($limit);
        $q = $this->db->query($sql);
        return $q ? $q->result_array() : array();
    }

    public function build_factory_digest($cid = 1, $date = null)
    {
        $cid = intval($cid) ?: 1;
        $today = $date ?: date('Y-m-d');
        $d = array(
            'date'              => $today,
            'prod_kg'           => 0.0,
            'prod_entries'      => 0,
            'scrap_kg'          => 0.0,
            'scrap_pct'         => 0.0,
            'dispatch_kg'       => 0.0,
            'dispatch_amt'      => 0.0,
            'dispatch_cnt'      => 0,
            'energy_kwh'        => 0.0,
            'energy_per_kg'     => 0.0,
            'pending_order_kg'  => 0.0,
            'pending_orders'    => 0,
            'pending_pos'       => 0,
            'low_stock_items'   => array(),
            'overdue_rgp'       => 0,
            'due_today_rgp'     => 0,
            'rgp_due_list'      => array(),
            'open_breakdowns'   => 0,
            'due_calibrations'  => 0,
            'expiring_licenses' => 0,
            'due_tasks_today'        => 0,
            'pending_rm_qc_invoices' => 0,
            'pending_rm_qc_items'    => 0,
            'pending_rm_qc_list'     => array(),
        );

        // 1. Production today
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_qty),0) AS kg FROM production_entry WHERE entry_date = ?", array($today))->row_array();
            $d['prod_entries'] = intval($pr['cnt'] ?? 0);
            $d['prod_kg'] = round(floatval($pr['kg'] ?? 0), 2);
        }

        // 2. Scrap today
        if ($this->db->table_exists('scrap_entry')) {
            $sc = $this->db->query("SELECT COALESCE(SUM(total_scrap),0) AS kg FROM scrap_entry WHERE entry_date = ?", array($today))->row_array();
            $d['scrap_kg'] = round(floatval($sc['kg'] ?? 0), 2);
            if ($d['prod_kg'] > 0) {
                $d['scrap_pct'] = round(($d['scrap_kg'] / ($d['prod_kg'] + $d['scrap_kg'])) * 100, 2);
            }
        }

        // 3. Dispatch today
        if ($this->db->table_exists('dispatch')) {
            $dp = $this->db->query("
                SELECT COUNT(DISTINCT D.dispatch_id) AS cnt,
                       COALESCE(SUM(D.grandtotal2),0) AS amt
                FROM dispatch D
                WHERE DATE(D.entry_date) = ? AND COALESCE(D.is_it_cancel, 0) = 0
            ", array($today))->row_array();
            $d['dispatch_cnt'] = intval($dp['cnt'] ?? 0);
            $d['dispatch_amt'] = round(floatval($dp['amt'] ?? 0), 2);
            if ($this->db->table_exists('dispatch_details')) {
                $dk = $this->db->query("
                    SELECT COALESCE(SUM(DD.qty),0) AS kg
                    FROM dispatch_details DD
                    INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id
                    WHERE DATE(D.entry_date) = ? AND COALESCE(D.is_it_cancel, 0) = 0
                ", array($today))->row_array();
                $d['dispatch_kg'] = round(floatval($dk['kg'] ?? 0), 2);
            }
        }

        // 4. Energy today (energy_gate_reading)
        if ($this->db->table_exists('energy_gate_reading')) {
            $en = $this->db->query("SELECT COALESCE(SUM(units_kwh),0) AS kwh FROM energy_gate_reading WHERE reading_date = ?", array($today))->row_array();
            $d['energy_kwh'] = round(floatval($en['kwh'] ?? 0), 2);
            if ($d['prod_kg'] > 0 && $d['energy_kwh'] > 0) {
                $d['energy_per_kg'] = round($d['energy_kwh'] / $d['prod_kg'], 3);
            }
        }

        // 5. Pending Customer Orders
        if ($this->db->table_exists('customer_schedule_details')) {
            $poq = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(GREATEST(0, CAST(order_qty AS DECIMAL(12,2)) - CAST(COALESCE(send_qty,0) AS DECIMAL(12,2)))), 0) AS rem
                FROM customer_schedule_details
                WHERE CAST(order_qty AS DECIMAL(12,2)) > CAST(COALESCE(send_qty,0) AS DECIMAL(12,2))
            ")->row_array();
            $d['pending_orders'] = intval($poq['cnt'] ?? 0);
            $d['pending_order_kg'] = round(floatval($poq['rem'] ?? 0), 1);
        }

        // 6. Pending PO Approvals (stage = 1 or 2)
        if ($this->db->table_exists('po_entry')) {
            $pp = $this->db->query("SELECT COUNT(*) AS cnt FROM po_entry WHERE stage IN (1, 2) AND COALESCE(status,'') != 'Delete'")->row_array();
            $d['pending_pos'] = intval($pp['cnt'] ?? 0);
        }

        // 7. Low-Stock RM items
        $d['low_stock_items'] = $this->get_low_stock_rm(10);

        // 8. Overdue & Due-Today RGP Gate Passes
        if ($this->db->table_exists('gate_pass')) {
            $rg = $this->db->query("
                SELECT id, pass_no, party_name, expected_return_date, purpose_category
                FROM gate_pass
                WHERE pass_type='RGP' AND status='Active'
                  AND return_status NOT IN ('Returned','Cancelled')
                  AND expected_return_date IS NOT NULL
                  AND expected_return_date != '0000-00-00'
                  AND expected_return_date <= ?
                ORDER BY expected_return_date ASC
                LIMIT 20
            ", array($today))->result_array();
            $over_c = 0; $today_c = 0;
            foreach ($rg as $rgr) {
                if ($rgr['expected_return_date'] < $today) $over_c++;
                elseif ($rgr['expected_return_date'] === $today) $today_c++;
            }
            $d['overdue_rgp']   = $over_c;
            $d['due_today_rgp'] = $today_c;
            $d['rgp_due_list']  = $rg;
        }

        // 9. Open Breakdowns
        if ($this->db->table_exists('maint_problem')) {
            $bd = $this->db->query("SELECT COUNT(*) AS cnt FROM maint_problem WHERE COALESCE(active,'') NOT IN ('Close','Closed','Completed','Resolved','Delete') AND (comp_date IS NULL OR comp_date = '' OR comp_date = '0000-00-00')")->row_array();
            $d['open_breakdowns'] = intval($bd['cnt'] ?? 0);
        }

        // 10. Overdue Calibrations / PM & MSA Tests Due (7d)
        $d['due_msa'] = 0;
        if ($this->db->table_exists('erp_calibrations')) {
            $cal = $this->db->query("SELECT COUNT(*) AS cnt FROM erp_calibrations WHERE company_id = ? AND due_date <= DATE_ADD(?, INTERVAL 7 DAY) AND COALESCE(status,'Active') != 'Inactive'", array($cid, $today))->row_array();
            $d['due_calibrations'] = intval($cal['cnt'] ?? 0);
            if ($this->db->field_exists('next_msa_due_date', 'erp_calibrations')) {
                $ms = $this->db->query("SELECT COUNT(*) AS cnt FROM erp_calibrations WHERE company_id = ? AND COALESCE(msa_freq_months,0) > 0 AND next_msa_due_date IS NOT NULL AND next_msa_due_date != '0000-00-00' AND next_msa_due_date <= DATE_ADD(?, INTERVAL 7 DAY) AND COALESCE(status,'Active') != 'Inactive'", array($cid, $today))->row_array();
                $d['due_msa'] = intval($ms['cnt'] ?? 0);
            }
        }

        // 11. Expiring Licenses (next 30 days)
        if ($this->db->table_exists('erp_compliance_licenses')) {
            $lic = $this->db->query("SELECT COUNT(*) AS cnt FROM erp_compliance_licenses WHERE company_id = ? AND expiry_date <= DATE_ADD(?, INTERVAL 30 DAY) AND status='Active'", array($cid, $today))->row_array();
            $d['expiring_licenses'] = intval($lic['cnt'] ?? 0);
        }

        // 12. Today's Due Tasks / Reminders
        if ($this->db->table_exists('mom')) {
            $tk = $this->db->query("SELECT COUNT(*) AS cnt FROM mom WHERE COALESCE(status,'') NOT IN ('Completed','Done','Cancelled','Delete','Closed') AND (target_date = ? OR entry_date = ?)", array($today, $today))->row_array();
            $d['due_tasks_today'] = intval($tk['cnt'] ?? 0);
        }

        // 13. Pending Incoming RM QC Invoices (persistent until entered in qc_rm_inspection)
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry') && $this->db->table_exists('qc_rm_inspection')) {
            $rmq_rows = $this->db->query("
                SELECT I.product_invoice_entry_id AS invoice_id,
                       COALESCE(NULLIF(I.invoice_no,''), CONCAT('INV #', I.product_invoice_entry_id)) AS invoice_no,
                       I.invoice_date,
                       COALESCE(S.name, 'Supplier') AS supplier_name,
                       COUNT(D.details_id) AS item_cnt
                FROM product_invoice_entry_details D
                INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                INNER JOIN product P ON P.product_id = D.product_id
                LEFT JOIN supplier S ON S.id = I.supplier_id
                LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
                WHERE I.status = 'Active'
                  AND P.product_type IN ('RM', 'Raw Material')
                  AND Q.id IS NULL
                GROUP BY I.product_invoice_entry_id, I.invoice_no, I.invoice_date, S.name
                ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC
            ")->result_array();
            $d['pending_rm_qc_invoices'] = count($rmq_rows);
            $item_total = 0;
            foreach ($rmq_rows as $rr) {
                $item_total += intval($rr['item_cnt'] ?? 0);
            }
            $d['pending_rm_qc_items'] = $item_total;
            $d['pending_rm_qc_list']  = $rmq_rows;
        }

        // 14. Open Red Bin Defects (Internal Rejection)
        $d['redbin_open'] = 0;
        $d['redbin_kg']   = 0.0;
        if ($this->db->table_exists('erp_red_bin_logs')) {
            $rb = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(qty_kg),0) AS kg FROM erp_red_bin_logs WHERE company_id = ? AND COALESCE(status,'Open') != 'Closed'", array($cid))->row_array();
            $d['redbin_open'] = intval($rb['cnt'] ?? 0);
            $d['redbin_kg']   = round(floatval($rb['kg'] ?? 0), 1);
        }

        // 15. Today's DWM Checklist Summary & Factory Calendar Agenda
        $d['dwm_pending']    = 0;
        $d['dwm_done']       = 0;
        $d['dwm_total']      = 0;
        $d['dwm_carried']    = array();
        $d['calendar_today'] = array();
        try {
            $this->load->model('Dwmmodel');
            $dwm = $this->Dwmmodel->get_today_checklist($today);
            $d['dwm_pending'] = intval($dwm['pending_cnt'] ?? 0);
            $d['dwm_done']    = intval($dwm['done_cnt'] ?? 0);
            $d['dwm_total']   = intval($dwm['total_cnt'] ?? 0);
            foreach (($dwm['items'] ?? array()) as $it) {
                if (empty($it['is_done']) && !empty($it['is_carried'])) {
                    $d['dwm_carried'][] = $it['title'] . ' (' . $it['carry_note'] . ')';
                }
            }
            $cal_m = $this->Dwmmodel->get_calendar_month(substr($today, 0, 7));
            $tod_evs = ($cal_m['events'][$today] ?? array());
            foreach ($tod_evs as $ev) {
                $t = $ev['type'] ?? '';
                if (in_array($t, array('dwm_w', 'dwm_m', 'reminder', 'cal', 'dispatch'), true)) {
                    $d['calendar_today'][] = '[' . ($ev['badge'] ?? 'Task') . '] ' . ($ev['title'] ?? '');
                }
            }
        } catch (Throwable $e) {
            // ignore if DWM not ready
        }

        return $d;
    }

    public function format_digest_telegram($d, $slot_label = 'Daily Factory Digest')
    {
        $dt_lbl = date('d M Y (D)', strtotime($d['date']));
        $host_raw = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $is_loc_env = ($host_raw === 'localhost' || strpos($host_raw, 'localhost:') === 0 || $host_raw === '127.0.0.1' || (PHP_SAPI === 'cli' && is_dir('C:/xampp')));
        $env_badge = $is_loc_env ? '💻 Localhost' : ('🌐 Live' . ($host_raw !== '' ? " ({$host_raw})" : ' Server'));
        $disp_rs = function_exists('ind_num') ? ind_num($d['dispatch_amt'], 0) : number_format($d['dispatch_amt'], 0);
        $dh = null;
        try {
            $this->load->model('Datahealthmodel');
            $dh = $this->Datahealthmodel->quick_counts(intval($d['company_id'] ?? 0) ?: 1, 120);
        } catch (Throwable $e) {
            $dh = null;
        }
        $dh_line = '';
        if (is_array($dh) && (intval($dh['red'] ?? 0) > 0 || intval($dh['amber'] ?? 0) > 0)) {
            $dh_line = "• Data Health ({$dh['score']}%): *{$dh['red']} Red* / *{$dh['amber']} Amber* gaps";
        }

        $lines = array(
            "🏭 *MetalCore Industries — {$slot_label}*",
            "📅 {$dt_lbl} • {$env_badge}",
            "━━━━━━━━━━━━━━━━━━━━",
            "⚙️ *Production:* " . number_format($d['prod_kg'], 1) . " Kg ({$d['prod_entries']} entries)",
            "♻️ *Scrap:* " . number_format($d['scrap_kg'], 1) . " Kg ({$d['scrap_pct']}%)",
            "🚚 *Dispatch:* " . number_format($d['dispatch_kg'], 1) . " Kg | ₹" . $disp_rs . " ({$d['dispatch_cnt']} inv)",
            "⚡ *Energy:* " . number_format($d['energy_kwh'], 1) . " kWh" . ($d['energy_per_kg'] > 0 ? " ({$d['energy_per_kg']} kWh/Kg)" : ""),
            "📦 *Pending Orders:* " . number_format($d['pending_order_kg'], 1) . " Kg ({$d['pending_orders']} lines)",
            "━━━━━━━━━━━━━━━━━━━━",
            "🚨 *Action Alerts:*",
            "• Pending Incoming RM QC: *{$d['pending_rm_qc_invoices']} inv" . ($d['pending_rm_qc_items'] > 0 ? " ({$d['pending_rm_qc_items']} items)" : "") . "*",
            "• Pending PO Approvals: *{$d['pending_pos']}*",
            "• Low-Stock RM Wires: *" . count($d['low_stock_items']) . "*",
            "• Open Machine Breakdowns: *{$d['open_breakdowns']}*",
            "• RGP Gate Passes: *" . intval($d['due_today_rgp'] ?? 0) . " Due Today* | *" . intval($d['overdue_rgp'] ?? 0) . " Overdue*",
            "• Calibrations Due (7d): *{$d['due_calibrations']}*",
            "• Instrument MSA Tests Due (7d): *" . intval($d['due_msa'] ?? 0) . "*",
            "• Open Red Bin Defects: *" . intval($d['redbin_open'] ?? 0) . ($d['redbin_kg'] > 0 ? " ({$d['redbin_kg']} Kg)" : "") . "*",
            "• Licenses Expiring (30d): *{$d['expiring_licenses']}*",
            "• Today's Tasks / Reminders: *{$d['due_tasks_today']}*",
            "• Today's DWM Checklist: *" . intval($d['dwm_done'] ?? 0) . "/" . intval($d['dwm_total'] ?? 0) . " done (" . intval($d['dwm_pending'] ?? 0) . " pending)*",
        );
        if ($dh_line !== '') {
            $lines[] = $dh_line;
        }

        if (!empty($d['calendar_today'])) {
            $lines[] = "";
            $lines[] = "📅 *Today's Factory Calendar Agenda:*";
            $c = 0;
            foreach ($d['calendar_today'] as $ce) {
                $lines[] = "  - {$ce}";
                if (++$c >= 8) break;
            }
        }

        if (!empty($d['dwm_carried'])) {
            $lines[] = "";
            $lines[] = "☑️ *Carried-Forward DWM Tasks (Pending):*";
            $c = 0;
            foreach ($d['dwm_carried'] as $ct) {
                $lines[] = "  - {$ct}";
                if (++$c >= 5) break;
            }
        }

        if (!empty($d['pending_rm_qc_list'])) {
            $lines[] = "";
            $lines[] = "🧪 *Pending Incoming RM QC Invoices:*";
            $c = 0;
            foreach ($d['pending_rm_qc_list'] as $pq) {
                $pdt = !empty($pq['invoice_date']) ? date('d M', strtotime($pq['invoice_date'])) : '';
                $lines[] = "  - *{$pq['invoice_no']}* ({$pq['supplier_name']}" . ($pdt ? ", {$pdt}" : "") . ") — {$pq['item_cnt']} item(s)";
                if (++$c >= 8) break;
            }
        }

        if (!empty($d['low_stock_items'])) {
            $lines[] = "";
            $lines[] = "📉 *Low-Stock RM Alerts:*";
            $c = 0;
            foreach ($d['low_stock_items'] as $ls) {
                $lines[] = "  - {$ls['name']}: *" . number_format(floatval($ls['current_qty']), 1) . " {$ls['unit_name']}* (Reorder: " . number_format(floatval($ls['reorder']), 0) . ")";
                if (++$c >= 5) break;
            }
        }

        if (is_array($dh) && !empty($dh['top']) && intval($dh['red'] ?? 0) > 0) {
            $lines[] = "";
            $lines[] = "🩺 *Data Health Gaps (Fix in ERP → Data Health):*";
            $c = 0;
            foreach ($dh['top'] as $tg) {
                $lines[] = "  - {$tg['module']}: *{$tg['bad']}* — {$tg['what']}";
                if (++$c >= 3) break;
            }
        }
        return implode("\n", $lines);
    }

    /**
     * Send scheduled Morning (09:00) & Evening (20:00) Factory Digest to Telegram (and Email if enabled).
     */
    public function dispatch_scheduled_digest($cid = 1, $force = false, $slot_override = '')
    {
        @date_default_timezone_set('Asia/Kolkata');
        $this->ensure_tables();
        $cid = intval($cid) ?: 1;
        $today = date('Y-m-d');
        $hour = intval(date('H'));

        if ($force) {
            $slot_key = $slot_override ?: ('manual_' . date('His'));
            $slot_label = 'Live Factory Summary';
        } else {
            if ($hour >= 9 && $hour < 12) {
                $slot_key = 'morning_09';
                $slot_label = 'Morning Factory Briefing (9 AM)';
            } elseif ($hour >= 20 && $hour < 22) {
                $slot_key = 'evening_20';
                $slot_label = 'Evening Shift Wrap-Up (8 PM)';
            } else {
                return array('ok' => true, 'skipped' => 'outside_digest_window');
            }

            $exists = $this->db->get_where('erp_digest_log', array(
                'company_id'  => $cid,
                'digest_date' => $today,
                'slot_key'    => $slot_key,
            ))->row_array();
            if (!empty($exists)) {
                return array('ok' => true, 'skipped' => 'already_sent');
            }
        }

        $d = $this->build_factory_digest($cid, $today);
        $msg = $this->format_digest_telegram($d, $slot_label);

        $sent_cnt = $this->_push_telegram_to_all($msg, $cid);

        // Also send digest email to company's configured email if SMTP is enabled
        try {
            $this->load->model('Erpmailmodel');
            $mcfg = $this->Erpmailmodel->get_settings($cid);
            if (!empty($mcfg['enabled']) && !empty($mcfg['username'])) {
                $comp = $this->db->select('email, po_email_list')->get_where('company', array('company_id' => $cid))->row_array();
                $to = trim((string)($comp['email'] ?? $mcfg['username']));
                if ($to !== '') {
                    $html = '<div style="font-family:Arial,sans-serif;font-size:13.5px;line-height:1.65;color:#1e293b;">' . nl2br(htmlspecialchars(str_replace('*', '', $msg))) . '</div>';
                    $this->Erpmailmodel->send_mail($to, "MetalCore {$slot_label} — " . date('d-m-Y'), $html, array(
                        'company_id' => $cid,
                        'module_key' => 'daily_digest',
                        'ref_no'     => $slot_key . '_' . $today,
                    ));
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'Digest email error: ' . $e->getMessage());
        }

        $this->db->query("
            INSERT IGNORE INTO erp_digest_log (company_id, digest_date, slot_key, channel, recipients_count, status, summary_text, sent_at)
            VALUES (?, ?, ?, 'telegram+email', ?, ?, ?, ?)
        ", array($cid, $today, $slot_key, $sent_cnt, ($sent_cnt > 0 ? 'Sent' : 'Logged'), $msg, date('Y-m-d H:i:s')));

        return array('ok' => true, 'slot' => $slot_key, 'telegram_sent' => $sent_cnt, 'preview' => $msg);
    }

    /**
     * Send an instant owner alert to Telegram (non-blocking, safe if bot not configured).
     */
    public function send_instant_alert($title, $details, $cid = 1)
    {
        try {
            $text = "🔔 *MetalCore Alert: {$title}*\n" . trim((string)$details) . "\n🕒 " . date('d-m-Y h:i A');
            return $this->_push_telegram_to_all($text, intval($cid) ?: 1);
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function _push_telegram_to_all($text, $cid = 1)
    {
        $cid = intval($cid) ?: 1;
        $this->load->model('Telegrammodel');
        $token = $this->Telegrammodel->get_token($cid);
        if ($token === '' && $this->db->table_exists('ai_telegram_bots')) {
            $cb = $this->db->get_where('ai_telegram_bots', array('company_id' => $cid, 'bot_role' => 'chat', 'is_active' => 1))->row_array();
            $token = trim((string)($cb['bot_token'] ?? ''));
        }
        if ($token === '') return 0;

        $chat_ids = array();
        if ($this->db->table_exists('ai_telegram_groups')) {
            $rows = $this->db->query(
                "SELECT DISTINCT chat_id FROM ai_telegram_groups WHERE company_id = ? AND is_active = 1 AND TRIM(chat_id) != ''",
                array($cid)
            )->result_array();
            foreach ($rows as $r) {
                $cg = trim((string)($r['chat_id'] ?? ''));
                if ($cg !== '') $chat_ids[$cg] = $cg;
            }
        }
        if ($this->db->table_exists('ai_settings')) {
            $st = $this->db->select('telegram_allowed_user_ids')->get_where('ai_settings', array('company_id' => $cid))->row_array();
            if (!empty($st['telegram_allowed_user_ids'])) {
                foreach (preg_split('/[\s,;]+/', (string)$st['telegram_allowed_user_ids']) as $uid) {
                    $u = trim($uid);
                    if ($u !== '' && preg_match('/^-?\d+$/', $u)) {
                        $chat_ids[$u] = $u;
                    }
                }
            }
        }
        if (empty($chat_ids)) return 0;

        $send_txt = (mb_strlen((string)$text, 'UTF-8') > 4000)
            ? (mb_substr((string)$text, 0, 3980, 'UTF-8') . "\n...")
            : (string)$text;

        $sent = 0;
        foreach ($chat_ids as $chat_id) {
            $r = $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id'    => $chat_id,
                'text'       => $send_txt,
                'parse_mode' => 'Markdown',
            ));
            // Fallback without parse_mode if unescaped '_' or '*' in product/supplier names breaks Telegram Markdown parser
            if (empty($r['ok'])) {
                $plain = str_replace('*', '', $send_txt);
                $r = $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                    'chat_id' => $chat_id,
                    'text'    => $plain,
                ));
            }
            if (!empty($r['ok'])) $sent++;
        }
        return $sent;
    }

    /**
     * Unified live notification feed for Top Header Bell Icon.
     * Shows ONLY actionable Pending Workflow Stages (no overlap with DWM Checklist).
     * Badge count (`total_count`) always equals exact number of alert rows shown in dropdown.
     */
    public function get_header_notifications($cid = 1)
    {
        $cid = intval($cid) ?: 1;
        $d = $this->build_factory_digest($cid);
        $items = array();

        // 1. RM Purchase Invoice Entered -> Incoming RM QC Pending
        if (!empty($d['pending_rm_qc_invoices']) && $d['pending_rm_qc_invoices'] > 0) {
            $inv_labels = array();
            $c = 0;
            foreach ($d['pending_rm_qc_list'] as $pq) {
                $inv_labels[] = $pq['invoice_no'];
                if (++$c >= 3) break;
            }
            $inv_sub = $d['pending_rm_qc_items'] . ' item(s) awaiting Incoming QC';
            if (!empty($inv_labels)) {
                $inv_sub .= ' — Inv: ' . implode(', ', $inv_labels);
                if ($d['pending_rm_qc_invoices'] > 3) $inv_sub .= '...';
            }
            $items[] = array(
                'type'  => 'red', 'icon' => '🧪',
                'title' => "{$d['pending_rm_qc_invoices']} RM Invoice(s) Pending Incoming QC",
                'sub'   => $inv_sub,
                'route' => 'Qc/rm_qc_add',
                'count' => $d['pending_rm_qc_invoices'],
            );
        }

        // 2. PO Created -> Pending Approval
        if ($d['pending_pos'] > 0) {
            $items[] = array(
                'type'  => 'amber', 'icon' => '📝',
                'title' => "{$d['pending_pos']} Purchase Order(s) Pending Approval",
                'sub'   => 'PO created — approve to proceed',
                'route' => 'Po/new_po_list',
                'count' => $d['pending_pos'],
            );
        }

        // 3. PO Approved -> Not Yet Sent to Supplier
        if ($this->db->table_exists('po_entry')) {
            try {
                $unsent = $this->db->query("
                    SELECT COUNT(*) AS cnt FROM po_entry
                    WHERE stage = '4'
                      AND COALESCE(status,'Active') NOT IN ('Delete','Canceled','Closed','Completed')
                      AND COALESCE(TRIM(mail_send_by),'') = ''
                ")->row_array();
                $u_cnt = intval($unsent['cnt'] ?? 0);
                if ($u_cnt > 0) {
                    $items[] = array(
                        'type'  => 'amber', 'icon' => '📤',
                        'title' => "{$u_cnt} Approved PO(s) Not Sent to Supplier",
                        'sub'   => 'PO approved — send to supplier from PO List',
                        'route' => 'Po/new_po_list',
                        'count' => $u_cnt,
                    );
                }
            } catch (Throwable $e) {}
        }

        // 4. Customer Order Schedule Entered -> Production Plan Pending
        if ($this->db->table_exists('customer_schedule_details') && $this->db->table_exists('customer_schedule') && $this->db->table_exists('production_plan')) {
            try {
                $unp = $this->db->query("
                    SELECT COUNT(DISTINCT D.details_id) AS cnt
                    FROM customer_schedule_details D
                    INNER JOIN customer_schedule S ON S.schedule_id = D.schedule_id
                    WHERE COALESCE(S.status,'Active') NOT IN ('Delete','Canceled','Closed')
                      AND CAST(COALESCE(NULLIF(D.order_qty,''),'0') AS DECIMAL(15,2)) > CAST(COALESCE(NULLIF(D.send_qty,''),'0') AS DECIMAL(15,2))
                      AND NOT EXISTS (
                          SELECT 1 FROM production_plan P
                          WHERE COALESCE(P.status,'Active') != 'Delete'
                            AND (FIND_IN_SET(D.details_id, REPLACE(COALESCE(P.schedule_detail_ids,''), ' ', '')) > 0
                                 OR (P.customer_id = D.customer_id AND P.out_product_id = D.product_id AND COALESCE(P.status,'') NOT IN ('Completed','Closed','Delete')))
                      )
                ")->row_array();
                $unp_cnt = intval($unp['cnt'] ?? 0);
                if ($unp_cnt > 0) {
                    $items[] = array(
                        'type'  => 'amber', 'icon' => '📋',
                        'title' => "{$unp_cnt} Order Item(s) Pending Production Plan",
                        'sub'   => 'Order received — create Production Plan & RM MRP',
                        'route' => 'Production/plan',
                        'count' => $unp_cnt,
                    );
                }
            } catch (Throwable $e) {}
        }

        // 5. Production Done (last 7d) -> Spool QC Pending
        if ($this->db->table_exists('production_entry') && $this->db->table_exists('qc_test1')) {
            try {
                $d7 = date('Y-m-d', strtotime('-7 days'));
                $pqc = $this->db->query("
                    SELECT COUNT(*) AS cnt
                    FROM production_entry P
                    WHERE P.entry_date >= ? AND COALESCE(P.total_qty, 0) > 0
                      AND NOT EXISTS (SELECT 1 FROM qc_test1 Q WHERE Q.prod_entry_id = P.entry_id)
                ", array($d7))->row_array();
                $pqc_cnt = intval($pqc['cnt'] ?? 0);
                if ($pqc_cnt > 0) {
                    $items[] = array(
                        'type'  => 'amber', 'icon' => '🔬',
                        'title' => "{$pqc_cnt} Production Batch(es) Pending Spool QC",
                        'sub'   => 'Production entered in last 7d — log Spool QC test',
                        'route' => 'Qc/long_test_add',
                        'count' => $pqc_cnt,
                    );
                }
            } catch (Throwable $e) {}
        }

        // 6. Open Machine Breakdowns
        if ($d['open_breakdowns'] > 0) {
            $items[] = array(
                'type'  => 'red', 'icon' => '🛠️',
                'title' => "{$d['open_breakdowns']} Open Machine Breakdown(s)",
                'sub'   => 'Pending repair & completion entry',
                'route' => 'Maintenance/list_breakdown',
                'count' => $d['open_breakdowns'],
            );
        }

        // 7. Open Red Bin Internal Rejections
        if (!empty($d['redbin_open']) && intval($d['redbin_open']) > 0) {
            $items[] = array(
                'type'  => 'red', 'icon' => '🗑️',
                'title' => "{$d['redbin_open']} Open Red Bin Defect(s)",
                'sub'   => number_format(floatval($d['redbin_kg'] ?? 0), 1) . ' Kg awaiting root-cause / closure',
                'route' => 'Redbin/index',
                'count' => intval($d['redbin_open']),
            );
        }

        // 8. Open Customer Complaints / CAPA
        if ($this->db->table_exists('erp_capa')) {
            $cp = $this->db->query("SELECT COUNT(*) AS cnt FROM erp_capa WHERE company_id = ? AND COALESCE(status,'Open') != 'Closed'", array($cid))->row_array();
            $cp_cnt = intval($cp['cnt'] ?? 0);
            if ($cp_cnt > 0) {
                $items[] = array(
                    'type'  => 'red', 'icon' => '🎯',
                    'title' => "{$cp_cnt} Open Customer Complaint / CAPA(s)",
                    'sub'   => 'Pending 8D / Fishbone / 5-Why closure',
                    'route' => 'Governance/capa',
                    'count' => $cp_cnt,
                );
            }
        }

        // 9. Overdue & Due-Today RGP Gate Passes
        if ($d['overdue_rgp'] > 0) {
            $ov_names = array();
            foreach (($d['rgp_due_list'] ?? array()) as $_rg) {
                if ($_rg['expected_return_date'] < $d['date']) {
                    $ov_names[] = $_rg['pass_no'] . ' (' . $_rg['party_name'] . ')';
                    if (count($ov_names) >= 2) break;
                }
            }
            $items[] = array(
                'type'  => 'red', 'icon' => '🚪',
                'title' => "{$d['overdue_rgp']} Overdue RGP Gate Pass(es)",
                'sub'   => !empty($ov_names) ? ('Overdue: ' . implode(', ', $ov_names)) : 'Returnable material past due date',
                'route' => 'Gatepass/list_all',
                'count' => $d['overdue_rgp'],
            );
        }
        if (!empty($d['due_today_rgp']) && intval($d['due_today_rgp']) > 0) {
            $td_names = array();
            foreach (($d['rgp_due_list'] ?? array()) as $_rg) {
                if ($_rg['expected_return_date'] === $d['date']) {
                    $td_names[] = $_rg['pass_no'] . ' (' . $_rg['party_name'] . ')';
                    if (count($td_names) >= 2) break;
                }
            }
            $items[] = array(
                'type'  => 'amber', 'icon' => '🚪',
                'title' => "{$d['due_today_rgp']} RGP Gate Pass(es) Due Today",
                'sub'   => !empty($td_names) ? ('Expected back today: ' . implode(', ', $td_names)) : 'Expected return date is today — follow up',
                'route' => 'Gatepass/list_all',
                'count' => intval($d['due_today_rgp']),
            );
        }

        // 10. Low-Stock RM Wires
        if (!empty($d['low_stock_items'])) {
            $cnt = count($d['low_stock_items']);
            $first = $d['low_stock_items'][0]['name'];
            $items[] = array(
                'type'  => 'red', 'icon' => '📉',
                'title' => "{$cnt} RM Wire Item(s) Below Reorder Level",
                'sub'   => "e.g. {$first} — Click to raise PO / Indent",
                'route' => 'Commercial/procurement',
                'count' => $cnt,
            );
        }

        // 11. Instrument MSA & Calibration Due (7d)
        if (!empty($d['due_msa']) && intval($d['due_msa']) > 0) {
            $items[] = array(
                'type'  => 'red', 'icon' => '📐',
                'title' => "{$d['due_msa']} Instrument MSA Test(s) Due",
                'sub'   => 'Due within 7 days — click to log & auto-renew',
                'route' => 'Iso/calibration',
                'count' => intval($d['due_msa']),
            );
        }
        if ($d['due_calibrations'] > 0) {
            $items[] = array(
                'type'  => 'amber', 'icon' => '📏',
                'title' => "{$d['due_calibrations']} Instrument Calibration(s) Due",
                'sub'   => 'Due within next 7 days',
                'route' => 'Iso/calibration',
                'count' => $d['due_calibrations'],
            );
        }

        // 12. Expiring Statutory Licenses (30d)
        if ($d['expiring_licenses'] > 0) {
            $items[] = array(
                'type'  => 'amber', 'icon' => '📜',
                'title' => "{$d['expiring_licenses']} Statutory License(s) Expiring Soon",
                'sub'   => 'Check Compliance Tracker (30d)',
                'route' => 'Governance/system_hub',
                'count' => $d['expiring_licenses'],
            );
        }

        // 13. Critical Red Data Health Missing-Data Gaps ONLY (no amber clutter)
        try {
            $this->load->model('Datahealthmodel');
            $dh = $this->Datahealthmodel->quick_counts($cid, 120);
            $dh_red = intval($dh['red'] ?? 0);
            if ($dh_red > 0) {
                $mods = array();
                foreach (($dh['top'] ?? array()) as $tg) {
                    if (intval($tg['bad'] ?? 0) > 0) $mods[] = $tg['module'] . ' (' . intval($tg['bad']) . ')';
                    if (count($mods) >= 3) break;
                }
                $items[] = array(
                    'type'  => 'red',
                    'icon'  => '🩺',
                    'title' => "{$dh_red} Critical Missing-Data Gap(s) in ERP",
                    'sub'   => !empty($mods) ? implode(', ', $mods) : 'Open Data Health Center to fix',
                    'route' => 'Datahealth/index',
                    'count' => $dh_red,
                );
            }
        } catch (Throwable $e) {
            log_message('error', 'Digestmodel Datahealth check: ' . $e->getMessage());
        }

        return array(
            'total_count' => count($items),
            'items'       => $items,
            'digest'      => $d,
        );
    }
}
