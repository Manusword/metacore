<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Factory Data Health & Missing-Data Control Center (Wire Rope & Strand)
 *
 * Scans live modules for missing / zero / unlinked data, scores completeness (0-100),
 * and offers SAFE, LOGGED & REVERSIBLE one-click auto-fill rules.
 *
 * Every table is guarded with table_exists(); SQL errors never break the page.
 */
class Datahealthmodel extends CI_Model
{
    private static $table_ready = false;
    const SAMPLE_LIMIT = 200;

    /** Tables/columns that auto-fill / undo are allowed to touch (whitelist). */
    private static $fix_whitelist = array(
        'product'          => array('pk' => 'product_id', 'cols' => array('purchase_rate')),
        'production_entry' => array('pk' => 'entry_id',   'cols' => array(
            'plan_id', 'design_id', 'wt_mt', 'mc_speed', 'spec_label', 'construction',
            'size', 'material_grade', 'item_category', 'operation',
        )),
    );

    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    public function ensure_tables()
    {
        if (self::$table_ready) return true;
        self::$table_ready = true;
        $this->db->query("
            CREATE TABLE IF NOT EXISTS erp_datahealth_fix_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                batch_id VARCHAR(40) NOT NULL,
                rule_key VARCHAR(40) NOT NULL,
                tbl VARCHAR(60) NOT NULL,
                pk_col VARCHAR(60) NOT NULL,
                pk_val INT NOT NULL,
                col_name VARCHAR(60) NOT NULL,
                old_val TEXT NULL,
                new_val TEXT NULL,
                note VARCHAR(255) NULL,
                fixed_by VARCHAR(60) NULL,
                fixed_at DATETIME NOT NULL,
                reverted_at DATETIME NULL,
                reverted_by VARCHAR(60) NULL,
                KEY idx_batch (company_id, batch_id),
                KEY idx_rule (company_id, rule_key, fixed_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Safe query helpers (never throw / never print DB error pages)       */
    /* ------------------------------------------------------------------ */
    private function q($sql, $binds = array())
    {
        $old = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $rows = array();
        try {
            $res = $this->db->query($sql, $binds);
            if ($res && is_object($res)) $rows = $res->result_array();
        } catch (Throwable $e) {
            log_message('error', 'Datahealth query failed: ' . $e->getMessage());
        }
        $this->db->db_debug = $old;
        return $rows;
    }

    private function exec($sql, $binds = array())
    {
        $old = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $ok = false;
        try {
            $ok = (bool)$this->db->query($sql, $binds);
        } catch (Throwable $e) {
            log_message('error', 'Datahealth exec failed: ' . $e->getMessage());
        }
        $this->db->db_debug = $old;
        return $ok;
    }

    private function has($t)
    {
        return $this->db->table_exists($t);
    }

    private function n($v)
    {
        return (float)$v;
    }

    private function user()
    {
        return (string)($this->session->userdata('login_emp_id') ?: 'system');
    }

    private function row($ref, $detail, $route = '', $sev = 'amber', $extra = array())
    {
        return array_merge(array(
            'ref'    => (string)$ref,
            'detail' => (string)$detail,
            'route'  => (string)$route,
            'sev'    => $sev === 'red' ? 'red' : 'amber',
        ), $extra);
    }

    private function group($key, $module, $what, $how, $base_sev, $route, $fix_label, $total, $rows, $autofill = '')
    {
        $red = 0; $amber = 0;
        foreach ($rows as $r) {
            if ($r['sev'] === 'red') $red++; else $amber++;
        }
        $bad = count($rows);
        $sev = $red > 0 ? 'red' : 'amber';
        return array(
            'key'        => $key,
            'module'     => $module,
            'what'       => $what,
            'how'        => $how,
            'base_sev'   => $base_sev,
            'sev'        => $sev,
            'route'      => $route,
            'fix_label'  => $fix_label,
            'total'      => max(intval($total), $bad),
            'bad'        => $bad,
            'capped'     => ($bad >= self::SAMPLE_LIMIT),
            'red'        => $red,
            'amber'      => $amber,
            'rows'       => $rows,
            'autofill'   => $autofill,
        );
    }

    /* ------------------------------------------------------------------ */
    /* MAIN SCAN                                                           */
    /* ------------------------------------------------------------------ */
    public function scan($cid = 0)
    {
        $cid = intval($cid) ?: $this->cid();
        $groups = array();
        $skipped = array();

        $checks = array(
            '_chk_daily_production', '_chk_daily_energy', '_chk_daily_attendance',
            '_chk_po_pending', '_chk_po_grn_gaps',
            '_chk_rm_rate', '_chk_store_issue_gaps', '_chk_rgp_overdue',
            '_chk_fg_spec_bom', '_chk_unplanned_orders', '_chk_prod_entry_gaps',
            '_chk_rm_qc_pending', '_chk_rm_qc_chem', '_chk_fg_qc_zero', '_chk_open_capa',
            '_chk_dispatch_gaps',
            '_chk_breakdowns', '_chk_calib_compliance', '_chk_hr_mom_gaps',
        );
        foreach ($checks as $fn) {
            try {
                $g = $this->$fn($cid);
            } catch (Throwable $e) {
                log_message('error', "Datahealth {$fn}: " . $e->getMessage());
                $g = array();
            }
            foreach ($g as $grp) {
                if (!empty($grp['skipped'])) $skipped[] = $grp['skipped']; else $groups[] = $grp;
            }
        }

        // Completeness score: weighted pass-ratio per check (Red checks weigh 3x, Amber 1x)
        $w_sum = 0.0; $w_ok = 0.0; $red = 0; $amber = 0; $clean = 0;
        foreach ($groups as $g) {
            $w = ($g['base_sev'] === 'red') ? 3.0 : 1.0;
            $tot = max(1, $g['total']);
            $ratio = max(0.0, 1.0 - ($g['bad'] / $tot));
            $w_sum += $w;
            $w_ok  += $w * $ratio;
            $red   += $g['red'];
            $amber += $g['amber'];
            if ($g['bad'] === 0) $clean++;
        }
        $score = $w_sum > 0 ? round(($w_ok / $w_sum) * 100, 1) : 100.0;

        // Sort: groups with Red first, then by number of issues
        usort($groups, function ($a, $b) {
            $ra = $a['bad'] === 0 ? 2 : ($a['sev'] === 'red' ? 0 : 1);
            $rb = $b['bad'] === 0 ? 2 : ($b['sev'] === 'red' ? 0 : 1);
            if ($ra !== $rb) return $ra - $rb;
            return $b['bad'] - $a['bad'];
        });

        return array(
            'score'      => $score,
            'red'        => $red,
            'amber'      => $amber,
            'checks'     => count($groups),
            'clean'      => $clean,
            'groups'     => $groups,
            'skipped'    => $skipped,
            'scanned_at' => date('Y-m-d H:i:s'),
        );
    }

    /** Working days to look at for daily-entry checks: yesterday + (today after 12:00); Sundays are weekly-off. */
    private function daily_dates()
    {
        $out = array();
        $y = date('Y-m-d', strtotime('-1 day'));
        if (date('w', strtotime($y)) != 0) $out[$y] = 'कल (Yesterday)';
        if (intval(date('H')) >= 12 && date('w') != 0) $out[date('Y-m-d')] = 'आज (Today)';
        return $out;
    }

    private function daily_sev($date)
    {
        // Yesterday missing = Red. Today missing = Amber until 7 PM, then Red.
        if ($date < date('Y-m-d')) return 'red';
        return intval(date('H')) >= 19 ? 'red' : 'amber';
    }

    private function _chk_daily_production($cid)
    {
        if (!$this->has('production_entry')) return array(array('skipped' => 'production_entry'));
        $dates = $this->daily_dates();
        $rows = array();
        foreach ($dates as $d => $lbl) {
            $c = $this->q("SELECT COUNT(*) AS c FROM production_entry WHERE entry_date = ?", array($d));
            if (intval($c[0]['c'] ?? 0) === 0) {
                $rows[] = $this->row(date('d-M', strtotime($d)) . " — {$lbl}", 'कोई Production Entry नहीं भरी गई', 'Production/rope_pro_add', $this->daily_sev($d));
            }
        }
        return array($this->group('daily_prod', 'Production', 'Daily Production Entry missing (Stranding / Closing / Rewinding shifts)',
            'Production > Add Entry खोलें, तारीख़ चुनें और हर मशीन / शिफ्ट का आउटपुट Kg + स्क्रैप भरें। मशीन बंद थी तो Down-time कारण डालें।',
            'red', 'Production/rope_pro_add', 'Add Production Entry', max(1, count($dates)), $rows));
    }

    private function _chk_daily_energy($cid)
    {
        if (!$this->has('energy_gate_reading')) return array(array('skipped' => 'energy_gate_reading'));
        $dates = $this->daily_dates();
        $rows = array();
        foreach ($dates as $d => $lbl) {
            $c = $this->q("SELECT COUNT(*) AS c FROM energy_gate_reading WHERE company_id = ? AND reading_date = ?", array($cid, $d));
            if (intval($c[0]['c'] ?? 0) === 0) {
                $rows[] = $this->row(date('d-M', strtotime($d)) . " — {$lbl}", 'Gate Energy Meter रीडिंग (kWh) नहीं भरी गई', 'Maintenance/add_meter_reading', $this->daily_sev($d));
            }
        }
        return array($this->group('daily_energy', 'Maintenance / Energy', 'Daily Energy Meter reading missing (kWh/kVAh)',
            'Maintenance > Energy Meter Reading में तारीख़ चुनें — पिछली क्लोज़िंग रीडिंग अपने-आप आ जाती है, सिर्फ़ आज का Current kWh डालें। kWh/Kg लागत इसी से बनती है।',
            'amber', 'Maintenance/add_meter_reading', 'Add Meter Reading', max(1, count($dates)), $rows));
    }

    private function _chk_daily_attendance($cid)
    {
        if (!$this->has('daily_attendance')) return array(array('skipped' => 'daily_attendance'));
        $dates = $this->daily_dates();
        $rows = array();
        foreach ($dates as $d => $lbl) {
            $c = $this->q("SELECT COUNT(*) AS c FROM daily_attendance WHERE company_id = ? AND entry_date = ?", array($cid, $d));
            if (intval($c[0]['c'] ?? 0) === 0) {
                $rows[] = $this->row(date('d-M', strtotime($d)) . " — {$lbl}", 'एक भी कर्मचारी की Attendance (IN/OUT पंच) दर्ज नहीं है', 'Hr/attendance_entry_manual', $this->daily_sev($d));
            }
        }
        return array($this->group('daily_att', 'HR / Attendance', 'Daily Attendance not marked for any employee',
            'HR > Attendance (Manual) खोलें, तारीख़ चुनें और शिफ्ट-वार IN/OUT / Present मार्क करें। बायोमेट्रिक सिंक फ़ेल हुआ हो तो मैन्युअल भरें।',
            'red', 'Hr/attendance_entry_manual', 'Mark Attendance', max(1, count($dates)), $rows));
    }

    private function _chk_rm_qc_pending($cid)
    {
        foreach (array('product_invoice_entry_details', 'product_invoice_entry', 'qc_rm_inspection', 'product') as $t) {
            if (!$this->has($t)) return array(array('skipped' => $t));
        }
        $list = $this->q("
            SELECT I.product_invoice_entry_id AS invoice_id,
                   COALESCE(NULLIF(I.invoice_no,''), CONCAT('INV #', I.product_invoice_entry_id)) AS invoice_no,
                   I.invoice_date, COALESCE(S.name,'Supplier') AS supplier_name,
                   COUNT(D.details_id) AS item_cnt, MIN(D.details_id) AS first_det
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            INNER JOIN product P ON P.product_id = D.product_id
            LEFT JOIN supplier S ON S.id = I.supplier_id
            LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
            WHERE I.status = 'Active' AND P.product_type IN ('RM','Raw Material') AND Q.id IS NULL
            GROUP BY I.product_invoice_entry_id, I.invoice_no, I.invoice_date, S.name
            ORDER BY I.invoice_date DESC LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(DISTINCT D.product_invoice_entry_id) AS c FROM product_invoice_entry_details D INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id WHERE I.status='Active'");
        $rows = array();
        foreach ($list as $r) {
            $age = (!empty($r['invoice_date']) && $r['invoice_date'] !== '0000-00-00') ? (int)floor((time() - strtotime($r['invoice_date'])) / 86400) : 0;
            $rows[] = $this->row($r['invoice_no'], "{$r['supplier_name']} — {$r['item_cnt']} कॉइल आइटम का Incoming QC बाकी" . ($age > 0 ? " ({$age} दिन पुराना)" : ''),
                'Qc/rm_qc_add/0/' . intval($r['first_det']), 'red');
        }
        return array($this->group('rm_qc_pending', 'Incoming RM QC', 'Received RM wire invoices with NO Incoming QC inspection (dia / UTS / zinc / chemistry)',
            'Qc > RM Incoming QC में इनवॉइस चुनें, हर कॉइल का Dia, Breaking Load/UTS, Zinc (GI) या Chemistry (SS G304) भरें। QC के बिना RM को प्रोडक्शन में उपयोग न करें।',
            'red', 'Qc/rm_qc_add', 'Do RM QC', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_rm_qc_chem($cid)
    {
        if (!$this->has('qc_rm_inspection')) return array(array('skipped' => 'qc_rm_inspection'));
        $has_coils = $this->has('qc_rm_inspection_coils');
        $coil_sub = $has_coils
            ? "(SELECT COUNT(*) FROM qc_rm_inspection_coils RC WHERE RC.rm_qc_id = qc_rm_inspection.id AND (COALESCE(RC.obs_dia,0) <= 0 OR (COALESCE(RC.breaking_load_kgf,0) <= 0 AND COALESCE(RC.uts_kgf_mm2,0) <= 0 AND COALESCE(RC.uts_mpa,0) <= 0)))"
            : "0";
        $list = $this->q("
            SELECT id, rm_qc_no, invoice_no, material_type, heat_no, tc_no, inspector_name,
                   c_obs, mn_obs, cr_obs, ni_obs, deviation_coils, reject_coils, inspection_date,
                   {$coil_sub} AS zero_coil_cnt
            FROM qc_rm_inspection
            WHERE status = 'Active'
              AND (TRIM(COALESCE(tc_no,'')) = ''
                   OR TRIM(COALESCE(heat_no,'')) = ''
                   OR TRIM(COALESCE(inspector_name,'')) = ''
                   OR c_obs IS NULL
                   OR mn_obs IS NULL
                   OR (UPPER(COALESCE(material_type,'')) = 'SS' AND (cr_obs IS NULL OR ni_obs IS NULL))
                   OR {$coil_sub} > 0)
            ORDER BY id DESC LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(*) AS c FROM qc_rm_inspection WHERE status = 'Active'");
        $rows = array();
        foreach ($list as $r) {
            $miss = array();
            $is_red = false;
            if (trim((string)$r['tc_no']) === '') { $miss[] = 'Mill TC No'; $is_red = true; }
            if (trim((string)$r['heat_no']) === '') { $miss[] = 'Heat/Lot No'; $is_red = true; }
            if (trim((string)$r['inspector_name']) === '') { $miss[] = 'Inspector Name'; }
            if ($r['c_obs'] === null || $r['mn_obs'] === null) { $miss[] = 'Chem (C/Mn %)'; }
            if (strtoupper((string)$r['material_type']) === 'SS' && ($r['cr_obs'] === null || $r['ni_obs'] === null)) { $miss[] = 'SS Cr/Ni %'; }
            if (intval($r['zero_coil_cnt']) > 0) { $miss[] = intval($r['zero_coil_cnt']) . ' coil(s) Dia/BL/UTS = 0'; $is_red = true; }
            $dev_note = (intval($r['deviation_coils']) > 0 || intval($r['reject_coils']) > 0)
                ? ' [Dev: ' . intval($r['deviation_coils']) . ', Rej: ' . intval($r['reject_coils']) . ']' : '';
            $rows[] = $this->row($r['rm_qc_no'] ?: ('QC #' . $r['id']),
                trim(($r['material_type'] ?: 'RM') . ' — Inv ' . ($r['invoice_no'] ?: '-') . ($r['heat_no'] ? ' / Heat ' . $r['heat_no'] : '') . ' — Missing: ' . implode(', ', $miss) . $dev_note),
                'Qc/rm_qc_add/' . intval($r['id']), $is_red ? 'red' : 'amber');
        }
        return array($this->group('rm_qc_chem', 'Incoming RM QC', 'RM QC batches missing Mill TC No, Heat No, Inspector, Chemical % or Coil BL/UTS',
            'Mill Test Certificate (TC) खोलें और RM QC फ़ॉर्म में TC No, Heat/Lot No, Inspector Name, C / Mn / Si (SS G304 में Cr / Ni) और हर कॉइल का Dia व BL/UTS भरें।',
            'amber', 'Qc/rm_qc_list', 'Open RM QC', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_fg_qc_zero($cid)
    {
        if (!$this->has('qc_test1')) return array(array('skipped' => 'qc_test1'));
        $has_hdr = $this->has('qc_log_test');
        $sql = $has_hdr ? "
            SELECT QT.id, QT.qc_log_test_id, QT.prod_entry_id, QT.coil_no, QT.finish_size,
                   QT.lay_length, QT.length_mtr, QT.breaking_load, QT.breaking_load_kn, QT.uts, QT.qc_decision,
                   QL.qc_batch_no, QL.inspector_name, QL.construction
            FROM qc_test1 QT
            LEFT JOIN qc_log_test QL ON QL.id = QT.qc_log_test_id
            WHERE COALESCE(QL.status, 'Active') = 'Active'
              AND ((COALESCE(QT.breaking_load,0) <= 0 AND COALESCE(QT.breaking_load_kn,0) <= 0)
                   OR COALESCE(QT.finish_size,0) <= 0
                   OR COALESCE(QT.uts,0) <= 0
                   OR COALESCE(QT.length_mtr,0) <= 0
                   OR (COALESCE(QT.lay_length,0) <= 0 AND UPPER(COALESCE(QL.construction,'')) NOT IN ('1X1','SINGLE','WIRE'))
                   OR (QT.qc_log_test_id > 0 AND TRIM(COALESCE(QL.inspector_name,'')) = ''))
            ORDER BY QT.id DESC LIMIT " . self::SAMPLE_LIMIT : "
            SELECT id, 0 AS qc_log_test_id, prod_entry_id, coil_no, finish_size,
                   lay_length, length_mtr, breaking_load, breaking_load_kn, uts, qc_decision,
                   '' AS qc_batch_no, 'N/A' AS inspector_name, '' AS construction
            FROM qc_test1
            WHERE (COALESCE(breaking_load,0) <= 0 AND COALESCE(breaking_load_kn,0) <= 0)
               OR COALESCE(finish_size,0) <= 0 OR COALESCE(uts,0) <= 0
               OR COALESCE(length_mtr,0) <= 0 OR COALESCE(lay_length,0) <= 0
            ORDER BY id DESC LIMIT " . self::SAMPLE_LIMIT;
        $list = $this->q($sql);
        $tot = $this->q($has_hdr
            ? "SELECT COUNT(*) AS c FROM qc_test1 QT LEFT JOIN qc_log_test QL ON QL.id = QT.qc_log_test_id WHERE COALESCE(QL.status,'Active') = 'Active'"
            : "SELECT COUNT(*) AS c FROM qc_test1");
        $rows = array();
        foreach ($list as $r) {
            $miss = array();
            $is_red = false;
            if ($this->n($r['breaking_load']) <= 0 && $this->n($r['breaking_load_kn']) <= 0) { $miss[] = 'Breaking Load'; $is_red = true; }
            if ($this->n($r['finish_size']) <= 0) { $miss[] = 'Dia'; $is_red = true; }
            if ($this->n($r['uts']) <= 0) { $miss[] = 'UTS'; $is_red = true; }
            if ($this->n($r['lay_length']) <= 0 && !in_array(strtoupper((string)$r['construction']), array('1X1', 'SINGLE', 'WIRE'), true)) { $miss[] = 'Lay Length'; }
            if ($this->n($r['length_mtr']) <= 0) { $miss[] = 'Length (Mtr)'; }
            if (intval($r['qc_log_test_id']) > 0 && trim((string)$r['inspector_name']) === '') { $miss[] = 'Inspector Name'; }
            $batch_lbl = !empty($r['qc_batch_no']) ? ($r['qc_batch_no'] . ' / ') : '';
            $fix_route = intval($r['qc_log_test_id']) > 0 ? ('Qc/long_test_add/' . intval($r['qc_log_test_id'])) : 'Qc/list_test1';
            $rows[] = $this->row($batch_lbl . 'Spool ' . ($r['coil_no'] ?: ('#' . $r['id'])),
                'Missing / 0: ' . implode(', ', $miss) . ($r['qc_decision'] ? " — Decision: {$r['qc_decision']}" : ''),
                $fix_route, $is_red ? 'red' : 'amber');
        }
        // Also catch any active qc_log_test header with 0 spool rows or blank inspector not already listed
        if ($has_hdr) {
            $orphan = $this->q("
                SELECT QL.id, QL.qc_batch_no, QL.prod_entry_id, QL.inspector_name
                FROM qc_log_test QL
                WHERE QL.status = 'Active'
                  AND NOT EXISTS (SELECT 1 FROM qc_test1 QT WHERE QT.qc_log_test_id = QL.id)
                ORDER BY QL.id DESC LIMIT 30");
            foreach ($orphan as $o) {
                $rows[] = $this->row(($o['qc_batch_no'] ?: ('QC Batch #' . $o['id'])) . ' (Entry #' . intval($o['prod_entry_id']) . ')',
                    'No spool test readings saved' . (trim((string)$o['inspector_name']) === '' ? ' + Inspector Name blank' : ''),
                    'Qc/long_test_add/' . intval($o['id']), 'red');
            }
        }
        return array($this->group('fg_qc_zero', 'FG Spool QC', 'Finished Strand/Rope spool QC missing Breaking Load / Dia / UTS / Lay Length / Length / Inspector',
            'Qc > FG Spool Test में बैच/स्पूल खोलें और Inspector Name, Length (Mtr), Dia, Lay Length, Breaking Load (kN) व UTS (N/mm²) पूरा भरें। अधूरे QC वाले स्पूल डिस्पैच न करें।',
            'red', 'Qc/list_test1', 'Open FG QC', max(intval($tot[0]['c'] ?? 0), count($rows)), $rows));
    }

    private function _chk_fg_spec_bom($cid)
    {
        if (!$this->has('product')) return array(array('skipped' => 'product'));
        $out = array();
        $tot = $this->q("SELECT COUNT(*) AS c FROM product WHERE product_type IN ('FG','Finished Goods') AND COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')");
        $total = intval($tot[0]['c'] ?? 0);

        if ($this->has('qc_spec1')) {
            $list = $this->q("
                SELECT P.product_id, P.name FROM product P
                WHERE P.product_type IN ('FG','Finished Goods') AND COALESCE(P.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')
                  AND NOT EXISTS (SELECT 1 FROM qc_spec1 S WHERE S.product_id = P.product_id AND COALESCE(S.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive'))
                ORDER BY P.name LIMIT " . self::SAMPLE_LIMIT);
            $rows = array();
            foreach ($list as $r) {
                $rows[] = $this->row($r['name'], 'QC Spec (Dia tolerance, Lay length, Breaking Load, UTS) सेट नहीं है', 'Qc/spec1_add', 'amber');
            }
            $out[] = $this->group('fg_no_spec', 'QC Master', 'FG Strand / Rope products with NO QC Spec (qc_spec1)',
                'Qc > QC Spec Master में प्रोडक्ट चुनकर Dia ± tolerance, Lay Length, Min Breaking Load (kN) और UTS डालें। बिना Spec के QC पास/फ़ेल तय नहीं हो सकता।',
                'amber', 'Qc/spec1_add', 'Add QC Spec', $total, $rows);
        }
        if ($this->has('product_design')) {
            $list = $this->q("
                SELECT P.product_id, P.name FROM product P
                WHERE P.product_type IN ('FG','Finished Goods') AND COALESCE(P.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')
                  AND NOT EXISTS (SELECT 1 FROM product_design D WHERE (D.company_id = ? OR COALESCE(D.company_id,0) = 0) AND D.fg_product_id = P.product_id AND D.status = 'Active')
                ORDER BY P.name LIMIT " . self::SAMPLE_LIMIT, array($cid));
            $rows = array();
            foreach ($list as $r) {
                $rows[] = $this->row($r['name'], 'Product Design / BOM (wire dia x count, lay, RM consumption) नहीं बना है', 'Productdesign/add', 'amber');
            }
            $out[] = $this->group('fg_no_design', 'Product Design / BOM', 'FG products with NO Product Design / BOM (product_design)',
                'Product Design > Add में स्टेज-वार BOM बनाएँ (Bobbin Winding → Stranding → Closing): construction, wire dia, lay length, scrap allowance %। इसी से RM ऑटो-डिडक्ट और कॉस्टिंग चलती है।',
                'amber', 'Productdesign/add', 'Add Design / BOM', $total, $rows);
        }
        return $out;
    }

    private function _chk_unplanned_orders($cid)
    {
        if (!$this->has('customer_schedule_details') || !$this->has('customer_schedule')) return array(array('skipped' => 'customer_schedule_details'));
        $has_map = $this->has('plan_order_map');
        $sql = "
            SELECT CSD.details_id, CSD.order_qty, CSD.send_qty, CSD.to_date,
                   COALESCE(C.name, CONCAT('Cust #', CSD.customer_id)) AS cust, COALESCE(P.name, CONCAT('Product #', CSD.product_id)) AS pname
            FROM customer_schedule_details CSD
            INNER JOIN customer_schedule CS ON CS.schedule_id = CSD.schedule_id
            LEFT JOIN customer C ON C.id = CSD.customer_id
            LEFT JOIN product P ON P.product_id = CSD.product_id
            WHERE COALESCE(CS.status, 'Active') NOT IN ('Delete', 'Deleted', 'Cancelled', 'Inactive')
              AND CAST(CSD.order_qty AS DECIMAL(14,2)) > CAST(COALESCE(NULLIF(CSD.send_qty,''),0) AS DECIMAL(14,2))
              " . ($has_map ? "AND NOT EXISTS (SELECT 1 FROM plan_order_map M WHERE M.schedule_details_id = CSD.details_id)" : "") . "
            ORDER BY CSD.to_date ASC LIMIT " . self::SAMPLE_LIMIT;
        $list = $this->q($sql);
        $tot = $this->q("
            SELECT COUNT(*) AS c
            FROM customer_schedule_details CSD
            INNER JOIN customer_schedule CS ON CS.schedule_id = CSD.schedule_id
            WHERE COALESCE(CS.status, 'Active') NOT IN ('Delete', 'Deleted', 'Cancelled', 'Inactive')
              AND CAST(CSD.order_qty AS DECIMAL(14,2)) > CAST(COALESCE(NULLIF(CSD.send_qty,''),0) AS DECIMAL(14,2))
        ");
        $rows = array();
        foreach ($list as $r) {
            $rem = $this->n($r['order_qty']) - $this->n($r['send_qty']);
            $due = (!empty($r['to_date']) && $r['to_date'] !== '0000-00-00') ? $r['to_date'] : '';
            $days = $due ? (int)floor((strtotime($due) - time()) / 86400) : 999;
            $sev = ($days <= 7) ? 'red' : 'amber';
            $rows[] = $this->row($r['cust'] . ' — ' . $r['pname'],
                ind_num($rem, 1) . ' Kg बाकी, किसी Production Plan से लिंक नहीं' . ($due ? ' — Due ' . date('d-M-Y', strtotime($due)) . ($days < 0 ? ' (LATE!)' : '') : ''),
                'Production/plan', $sev);
        }
        return array($this->group('unplanned_orders', 'Production Plan', 'Pending customer orders NOT planned on any machine',
            'Production > Plan में ऑर्डर चुनकर मशीन + टारगेट Kg असाइन करें (Plan ↔ Order लिंक)। नज़दीकी Due Date वाले ऑर्डर पहले प्लान करें।',
            'red', 'Production/plan', 'Plan Order', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_prod_entry_gaps($cid)
    {
        if (!$this->has('production_entry')) return array(array('skipped' => 'production_entry'));
        $since = date('Y-m-d', strtotime('-90 days'));
        $base = "FROM production_entry PE WHERE PE.entry_date >= ?";
        $tot = $this->q("SELECT COUNT(*) AS c " . $base, array($since));
        $total = intval($tot[0]['c'] ?? 0);
        $out = array();

        $lbl = function ($r) {
            $dt = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? date('d-M', strtotime($r['entry_date'])) : '-';
            return $dt . ' Entry #' . intval($r['entry_id']) . ' — ' . ($r['spec_label'] ?: 'spec blank') . ' (Shift ' . ($r['shift'] ?: '-') . ')';
        };

        // a) plan link missing (auto-fillable)
        $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift " . $base . " AND COALESCE(PE.plan_id,0) = 0 ORDER BY PE.entry_date DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
        $rows = array();
        foreach ($l as $r) $rows[] = $this->row($lbl($r), 'plan_id = 0 — Production Plan से लिंक नहीं (ऑर्डर ट्रैकिंग और OEE में नहीं जुड़ेगा)', 'Production/list', 'red');
        $out[] = $this->group('pe_no_plan', 'Production', 'Production entries NOT linked to any Production Plan (plan_id = 0)',
            'Safe Auto-Fill: जिस एंट्री का design/spec एक ही सक्रिय प्लान से मैच करता है, वह ऑटो-लिंक हो जाती है। बाकी को Production List में एडिट करके प्लान चुनें।',
            'red', 'Production/list', 'Open Production List', $total, $rows, 'pe_plan_link');

        // b) efficiency 0
        $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift, PE.total_qty " . $base . " AND COALESCE(PE.eff_per,0) <= 0 AND COALESCE(PE.total_qty,0) > 0 ORDER BY PE.entry_date DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
        $rows = array();
        foreach ($l as $r) $rows[] = $this->row($lbl($r), 'Efficiency % = 0 जबकि ' . ind_num($r['total_qty'], 1) . ' Kg प्रोडक्शन हुई — Speed / Shift hours / Target मिसिंग', 'Production/list', 'amber');
        $out[] = $this->group('pe_eff_zero', 'Production', 'Production entries with Efficiency (eff_per) = 0 despite output',
            'एंट्री एडिट करके Machine Speed (m/min), Shift Hours और Pitch/Lay डालें — Efficiency % = Actual ÷ Target अपने-आप कैलकुलेट हो जाएगी।',
            'amber', 'Production/list', 'Open Production List', $total, $rows);

        // c) high scrap > 5%
        $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift, COALESCE(PE.total_qty,0) AS total_qty, COALESCE(PE.scrap_qty,0) AS scrap_qty,
                              ROUND(COALESCE(PE.scrap_qty,0) * 100 / (COALESCE(PE.total_qty,0) + COALESCE(PE.scrap_qty,0)), 1) AS scrap_pct " . $base . "
                       AND COALESCE(PE.scrap_qty,0) > 0 AND (COALESCE(PE.total_qty,0) + COALESCE(PE.scrap_qty,0)) > 0
                       AND COALESCE(PE.scrap_qty,0) * 100 / (COALESCE(PE.total_qty,0) + COALESCE(PE.scrap_qty,0)) > 5
                       ORDER BY scrap_pct DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
        $rows = array();
        foreach ($l as $r) {
            $rows[] = $this->row($lbl($r), "Scrap {$r['scrap_pct']}% (" . ind_num($r['scrap_qty'], 1) . ' Kg scrap / ' . ind_num($r['total_qty'], 1) . ' Kg good) — limit 5%',
                'Production/list', $this->n($r['scrap_pct']) > 10 ? 'red' : 'amber');
        }
        $out[] = $this->group('pe_high_scrap', 'Production / Scrap', 'Production entries with Scrap above 5% (reason / root-cause not reviewed)',
            'एंट्री में स्क्रैप का कारण (wire break, lay-length, zinc flaking, setting loss) रिमार्क्स में लिखें और Production Head से रिव्यू करवाएँ। 10% से ऊपर = Red।',
            'amber', 'Production/list', 'Review Entries', $total, $rows);

        // d) missing wt/mt or mc_speed (auto-fillable from plan)
        $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift, PE.wt_mt, PE.mc_speed " . $base . " AND (COALESCE(PE.wt_mt,0) <= 0 OR COALESCE(PE.mc_speed,0) <= 0) ORDER BY PE.entry_date DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
        $rows = array();
        foreach ($l as $r) {
            $m = array();
            if ($this->n($r['wt_mt']) <= 0) $m[] = 'Wt/Mtr';
            if ($this->n($r['mc_speed']) <= 0) $m[] = 'Machine RPM/Speed';
            $rows[] = $this->row($lbl($r), 'Missing: ' . implode(' + ', $m), 'Production/list', 'amber');
        }
        $out[] = $this->group('pe_spec_missing', 'Production', 'Production entries with missing Wt/Mtr or Machine RPM / Speed',
            'Safe Auto-Fill: plan_id वाली एंट्रीज़ में Wt/Mtr, Speed और spec प्लान से कॉपी हो जाते हैं। बाकी को Product Design (calc wt/mtr) देखकर मैन्युअल भरें।',
            'amber', 'Production/list', 'Open Production List', $total, $rows, 'pe_spec_fill');

        // e) missing RM Heat/Lot No or Downtime without Reason
        $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift, PE.total_qty, PE.rm_heat_nos, PE.down_time, PE.down_reason " . $base . "
                       AND ((COALESCE(PE.total_qty,0) > 0 AND TRIM(COALESCE(PE.rm_heat_nos,'')) = '')
                            OR (COALESCE(PE.down_time,0) > 0 AND TRIM(COALESCE(PE.down_reason,'')) = ''))
                       ORDER BY PE.entry_date DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
        $rows = array();
        foreach ($l as $r) {
            $m = array();
            $sev = 'amber';
            if ($this->n($r['total_qty']) > 0 && trim((string)$r['rm_heat_nos']) === '') {
                $m[] = 'RM Heat/Lot No blank';
                $sev = 'red';
            }
            if ($this->n($r['down_time']) > 0 && trim((string)$r['down_reason']) === '') {
                $m[] = 'Downtime ' . ind_num($this->n($r['down_time']), 1) . ' hr without Reason';
            }
            $rows[] = $this->row($lbl($r), implode(' | ', $m), 'Production/list', $sev);
        }
        $out[] = $this->group('pe_lot_downtime', 'Production', 'Production entries missing RM Heat/Lot No or Downtime Reason',
            'Production List में एंट्री एडिट करके इस्तेमाल किए गए वायर/स्ट्रैंड का RM Heat/Lot No (Traceability के लिए ज़रूरी) और यदि मशीन रुकी थी तो Downtime Reason भरें।',
            'red', 'Production/list', 'Open Production List', $total, $rows);

        // f) FG production entries pending FG Spool QC inspection
        if ($this->has('qc_log_test') || $this->has('qc_test1')) {
            $qc_cond = array();
            if ($this->has('qc_log_test')) $qc_cond[] = "NOT EXISTS (SELECT 1 FROM qc_log_test QL WHERE QL.prod_entry_id = PE.entry_id AND COALESCE(QL.status,'Active') = 'Active')";
            if ($this->has('qc_test1'))    $qc_cond[] = "NOT EXISTS (SELECT 1 FROM qc_test1 QT WHERE QT.prod_entry_id = PE.entry_id)";
            $fg_tot = $this->q("SELECT COUNT(*) AS c " . $base . " AND COALESCE(PE.total_qty,0) > 0 AND COALESCE(PE.stock_target,'FG') = 'FG'", array($since));
            $l = $this->q("SELECT PE.entry_id, PE.entry_date, PE.spec_label, PE.shift, PE.total_qty, PE.no_of_spools " . $base . "
                           AND COALESCE(PE.total_qty,0) > 0 AND COALESCE(PE.stock_target,'FG') = 'FG'
                           AND " . implode(' AND ', $qc_cond) . "
                           ORDER BY PE.entry_date DESC LIMIT " . self::SAMPLE_LIMIT, array($since));
            $rows = array();
            foreach ($l as $r) {
                $sp = intval($r['no_of_spools']) > 0 ? (intval($r['no_of_spools']) . ' spool(s), ') : '';
                $rows[] = $this->row($lbl($r), $sp . ind_num($this->n($r['total_qty']), 1) . ' Kg FG produced — FG Spool QC pending',
                    'Qc/long_test_add/0/' . intval($r['entry_id']), 'red');
            }
            $out[] = $this->group('pe_qc_pending', 'Production / FG QC', 'FG Production entries pending FG Spool QC inspection',
                'Qc > FG Spool Test (Add) में यह Production Entry खोलकर हर स्पूल का Dia, Lay, Breaking Load, UTS और Surface चेक दर्ज करें।',
                'red', 'Qc/list_test1', 'Do FG Spool QC', max(1, intval($fg_tot[0]['c'] ?? 0)), $rows);
        }
        return $out;
    }

    private function _chk_rm_rate($cid)
    {
        if (!$this->has('product')) return array(array('skipped' => 'product'));
        $fills = array();
        foreach ($this->rm_rate_candidates() as $c) $fills[$c['product_id']] = $c;
        $list = $this->q("SELECT product_id, name FROM product
                          WHERE product_type IN ('RM','Raw Material') AND COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive') AND COALESCE(purchase_rate,0) <= 0
                          ORDER BY name LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(*) AS c FROM product WHERE product_type IN ('RM','Raw Material') AND COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')");
        $rows = array();
        foreach ($list as $r) {
            $fix = $fills[$r['product_id']] ?? null;
            $detail = $fix
                ? 'Purchase Rate = 0 — Auto-Fill तैयार: ₹' . ind_num($fix['new_rate'], 2) . '/Kg (Inv ' . $fix['invoice_no'] . ')'
                : 'Purchase Rate = 0 — अभी कोई Purchase Invoice नहीं है, PO/Quotation रेट मैन्युअल डालें';
            $rows[] = $this->row($r['name'], $detail, 'Product/add/' . intval($r['product_id']), 'amber');
        }
        return array($this->group('rm_rate', 'Store / RM Master', 'RM wire items (SS G304 / GI) with Purchase Rate = 0',
            'Safe Auto-Fill: जिस RM का Purchase Invoice आ चुका है उसका लेटेस्ट ACTIVE इनवॉइस रेट मास्टर में कॉपी हो जाता है। बाकी के लिए Product Master में रेट डालें — कॉस्टिंग और PO बजट इसी से बनता है।',
            'amber', 'Product/list', 'Open Product Master', intval($tot[0]['c'] ?? 0), $rows, 'rm_rate'));
    }

    private function _chk_po_pending($cid)
    {
        if (!$this->has('po_entry')) return array(array('skipped' => 'po_entry'));
        $list = $this->q("SELECT po_id, po_no, s_name, stage, po_date, grandtotal FROM po_entry
                          WHERE stage IN ('1','2') AND COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive') ORDER BY po_date ASC LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(*) AS c FROM po_entry WHERE COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')");
        $rows = array();
        foreach ($list as $r) {
            $age = (!empty($r['po_date']) && $r['po_date'] !== '0000-00-00') ? (int)floor((time() - strtotime($r['po_date'])) / 86400) : 0;
            $who = ((string)$r['stage'] === '2') ? 'GM Approval' : 'Dept Head Approval';
            $rows[] = $this->row('PO ' . $r['po_no'], trim("{$r['s_name']} — ₹" . ind_num($this->n($r['grandtotal']), 0) . " — {$who} पेंडिंग ({$age} दिन)"),
                'Po/new_po_list', $age >= 3 ? 'red' : 'amber');
        }
        return array($this->group('po_pending', 'Purchase / PO', 'Purchase Orders waiting for approval (Stage 1 / 2)',
            'PO Register खोलें, PO रिव्यू करके Approve/Reject करें। GM अप्रूवल के बाद PO सीधा Approved (Stage 4) हो जाता है। 3+ दिन पुराना = Red।',
            'amber', 'Po/new_po_list', 'Open PO Register', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_po_grn_gaps($cid)
    {
        $out = array();

        // a) Approved POs not sent to supplier OR active POs with pending delivery missing Expected Delivery Date
        if ($this->has('po_entry')) {
            $has_det = $this->has('po_entry_details');
            $pend_sql = $has_det ? "EXISTS (SELECT 1 FROM po_entry_details PD WHERE PD.po_entry_id = P.po_id AND COALESCE(PD.stage, 0) = 0)" : "1=1";
            $list = $this->q("
                SELECT P.po_id, P.po_no, P.s_name, P.stage, P.po_date, P.grandtotal, P.expected_delivery_date, P.mail_send_by
                FROM po_entry P
                WHERE COALESCE(P.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')
                  AND P.stage IN ('4','5')
                  AND ((P.stage = '4' AND TRIM(COALESCE(P.mail_send_by,'')) IN ('','0'))
                       OR ((P.expected_delivery_date IS NULL OR CAST(P.expected_delivery_date AS CHAR) = '0000-00-00') AND {$pend_sql}))
                ORDER BY P.po_id DESC LIMIT " . self::SAMPLE_LIMIT);
            $tot = $this->q("SELECT COUNT(*) AS c FROM po_entry WHERE COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive') AND stage IN ('4','5')");
            $rows = array();
            foreach ($list as $r) {
                $miss = array();
                $sev = 'amber';
                $route = 'Po/new_po_list';
                if ((string)$r['stage'] === '4' && in_array(trim((string)$r['mail_send_by']), array('', '0'), true)) {
                    $miss[] = 'Approved (Stage 4) पर सप्लायर को भेजा नहीं गया';
                    $route = 'Po/po_send_to_customer';
                    $age = (!empty($r['po_date']) && $r['po_date'] !== '0000-00-00') ? (int)floor((time() - strtotime($r['po_date'])) / 86400) : 0;
                    if ($age >= 2) $sev = 'red';
                }
                if (empty($r['expected_delivery_date']) || $r['expected_delivery_date'] === '0000-00-00') {
                    $miss[] = 'Expected Delivery Date blank';
                }
                $rows[] = $this->row('PO ' . ($r['po_no'] ?: ('#' . $r['po_id'])),
                    trim(($r['s_name'] ?: 'Supplier') . ' — ₹' . ind_num($this->n($r['grandtotal']), 0) . ' — ' . implode(' | ', $miss)),
                    $route, $sev);
            }
            $out[] = $this->group('po_unsent_gaps', 'Purchase / PO', 'Approved POs not sent to supplier or missing Expected Delivery Date',
                'PO Register / Send PO में जाकर Approved PO सप्लायर को ईमेल/WhatsApp भेजें (Stage 5) और पेंडिंग डिलीवरी वाले PO में Expected Delivery Date भरें।',
                'amber', 'Po/new_po_list', 'Open PO Register', max(1, intval($tot[0]['c'] ?? 0)), $rows);
        }

        // b) Purchase Invoices / GRNs missing RM Lot No, Vehicle No, or LR No
        if ($this->has('product_invoice_entry') && $this->has('product_invoice_entry_details')) {
            $has_prod = $this->has('product');
            $has_sup  = $this->has('supplier');
            $list = $this->q("
                SELECT I.product_invoice_entry_id AS inv_id,
                       COALESCE(NULLIF(I.invoice_no,''), CONCAT('GRN #', I.product_invoice_entry_id)) AS invoice_no,
                       I.invoice_date, I.vehicle_no, I.lr_no, I.eway_bill_no,
                       CAST(COALESCE(NULLIF(I.grandtotal,''),'0') AS DECIMAL(14,2)) AS bill_amt,
                       " . ($has_sup ? "COALESCE(S.name, 'Supplier')" : "'Supplier'") . " AS supplier_name,
                       SUM(CASE WHEN " . ($has_prod ? "P.product_type IN ('RM','Raw Material')" : "1=1") . " AND TRIM(COALESCE(D.lotno,'')) = '' THEN 1 ELSE 0 END) AS no_lot_cnt
                FROM product_invoice_entry I
                INNER JOIN product_invoice_entry_details D ON D.product_invoice_entry_id = I.product_invoice_entry_id
                " . ($has_prod ? "LEFT JOIN product P ON P.product_id = D.product_id" : "") . "
                " . ($has_sup ? "LEFT JOIN supplier S ON S.id = I.supplier_id" : "") . "
                WHERE I.status = 'Active'
                GROUP BY I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.vehicle_no, I.lr_no, I.eway_bill_no, I.grandtotal" . ($has_sup ? ", S.name" : "") . "
                HAVING no_lot_cnt > 0 OR TRIM(COALESCE(I.vehicle_no,'')) = '' OR TRIM(COALESCE(I.lr_no,'')) = ''
                    OR (bill_amt >= 50000 AND TRIM(COALESCE(I.eway_bill_no,'')) = '')
                ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC LIMIT " . self::SAMPLE_LIMIT);
            $tot = $this->q("SELECT COUNT(*) AS c FROM product_invoice_entry WHERE status = 'Active'");
            $rows = array();
            foreach ($list as $r) {
                $miss = array();
                $sev = 'amber';
                if (intval($r['no_lot_cnt']) > 0) {
                    $miss[] = intval($r['no_lot_cnt']) . ' RM item(s) missing Heat/Lot No';
                    $sev = 'red';
                }
                if (trim((string)$r['vehicle_no']) === '') $miss[] = 'Vehicle No blank';
                if (trim((string)$r['lr_no']) === '')      $miss[] = 'LR/Bilty No blank';
                if ($this->n($r['bill_amt']) >= 50000 && trim((string)$r['eway_bill_no']) === '') $miss[] = 'E-Way Bill blank (≥ ₹50k)';
                $rows[] = $this->row('GRN / Inv ' . $r['invoice_no'],
                    $r['supplier_name'] . ' — ' . implode(', ', $miss),
                    'Po/invoice_list', $sev);
            }
            $out[] = $this->group('grn_missing_info', 'Purchase / GRN', 'Purchase Invoices / GRNs missing RM Heat/Lot No, Vehicle No or LR No',
                'Purchase > Invoice List में GRN एडिट करके हर RM कॉइल/वायर का Supplier Heat/Lot No, गाड़ी नंबर (Vehicle No) और LR/Bilty No भरें। बिना Lot No के Traceability टूट जाती है।',
                'red', 'Po/invoice_list', 'Open GRN List', max(1, intval($tot[0]['c'] ?? 0)), $rows);
        }

        return $out;
    }

    private function _chk_store_issue_gaps($cid)
    {
        if (!$this->has('indent_store_req') || !$this->has('indent_store_req_details')) return array(array('skipped' => 'indent_store_req'));
        $out = array();
        $tot_q = $this->q("SELECT COUNT(*) AS c FROM indent_store_req WHERE COALESCE(stage, 2) != 9");
        $total = max(1, intval($tot_q[0]['c'] ?? 0));

        // a) Pending Stage=1 Store Issue requests not yet issued
        $pend = $this->q("
            SELECT R.indent_store_req_id, R.indent_no, R.entry_date, R.dept, R.issue_type, R.request_by,
                   COUNT(D.details_id) AS item_cnt
            FROM indent_store_req R
            LEFT JOIN indent_store_req_details D ON D.indent_store_req_id = R.indent_store_req_id
            WHERE R.stage = 1
            GROUP BY R.indent_store_req_id, R.indent_no, R.entry_date, R.dept, R.issue_type, R.request_by
            ORDER BY R.entry_date ASC, R.indent_store_req_id DESC LIMIT " . self::SAMPLE_LIMIT);
        $rows = array();
        foreach ($pend as $r) {
            $age = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? (int)floor((time() - strtotime($r['entry_date'])) / 86400) : 0;
            $rows[] = $this->row('Slip #' . ($r['indent_no'] ?: $r['indent_store_req_id']),
                trim(($r['dept'] ?: 'Dept') . ' (' . ($r['issue_type'] ?: 'RM') . ') — ' . intval($r['item_cnt']) . ' item(s) Stage 1 Pending Issue' . ($age > 0 ? " ({$age}d old)" : '')),
                'Store/issue_list', $age >= 2 ? 'red' : 'amber');
        }
        $out[] = $this->group('store_issue_pending', 'Store / Issue', 'Pending Store Requisitions (Stage 1) waiting for material issue',
            'Store > Issue List में पेंडिंग स्लिप खोलकर Lot No व Issued Qty भरें और Stage 2 (Issued) पर सेव करें ताकि Store Stock और Floor WIP अपडेट हो।',
            'amber', 'Store/issue_list', 'Open Store Issues', $total, $rows);

        // b) Issued Store Slips missing Lot No, Work Order, Machine or Receiver
        $has_prod = $this->has('product');
        $iss = $this->q("
            SELECT R.indent_store_req_id, R.indent_no, R.entry_date, R.dept, COALESCE(R.issue_type,'RM') AS issue_type,
                   R.mc_no, R.work_order_no,
                   SUM(CASE WHEN (COALESCE(R.issue_type,'RM') = 'RM'" . ($has_prod ? " OR P.product_type IN ('RM','Raw Material')" : "") . ") AND TRIM(COALESCE(D.lotno,'')) = '' THEN 1 ELSE 0 END) AS no_lot_cnt,
                   SUM(CASE WHEN TRIM(COALESCE(D.receivedby,'')) = '' THEN 1 ELSE 0 END) AS no_recv_cnt
            FROM indent_store_req R
            INNER JOIN indent_store_req_details D ON D.indent_store_req_id = R.indent_store_req_id
            " . ($has_prod ? "LEFT JOIN product P ON P.product_id = D.product_id" : "") . "
            WHERE COALESCE(R.stage, 2) = 2
            GROUP BY R.indent_store_req_id, R.indent_no, R.entry_date, R.dept, R.issue_type, R.mc_no, R.work_order_no
            HAVING no_lot_cnt > 0
                OR no_recv_cnt > 0
                OR (COALESCE(issue_type,'RM') = 'RM' AND (TRIM(COALESCE(R.work_order_no,'')) = '' OR COALESCE(R.mc_no,0) <= 0))
            ORDER BY R.entry_date DESC, R.indent_store_req_id DESC LIMIT " . self::SAMPLE_LIMIT);
        $rows = array();
        foreach ($iss as $r) {
            $miss = array();
            $sev = 'amber';
            if (intval($r['no_lot_cnt']) > 0) { $miss[] = 'RM Lot No blank'; $sev = 'red'; }
            if (strtoupper((string)$r['issue_type']) === 'RM' && trim((string)$r['work_order_no']) === '') $miss[] = 'Work Order/Plan Ref blank';
            if (strtoupper((string)$r['issue_type']) === 'RM' && intval($r['mc_no']) <= 0) $miss[] = 'Machine not selected';
            if (intval($r['no_recv_cnt']) > 0) $miss[] = 'Received By blank';
            $dt = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? date('d-M', strtotime($r['entry_date'])) . ' ' : '';
            $rows[] = $this->row($dt . 'Issue #' . ($r['indent_no'] ?: $r['indent_store_req_id']),
                ($r['dept'] ?: 'Floor') . ' — Missing: ' . implode(', ', $miss),
                'Store/issue_list', $sev);
        }
        $out[] = $this->group('store_issue_missing', 'Store / Issue', 'Issued Store Material Slips missing RM Lot No, Work Order, Machine or Receiver',
            'Store > Issue List में स्लिप एडिट करके RM Lot No, Work Order / Plan कोड, Machine और Received By (ऑपरेटर का नाम) भरें।',
            'red', 'Store/issue_list', 'Open Store Issues', $total, $rows);

        return $out;
    }

    private function _chk_open_capa($cid)
    {
        if (!$this->has('erp_capa_complaints')) return array(array('skipped' => 'erp_capa_complaints'));
        $list = $this->q("
            SELECT id, capa_no, complaint_date, customer_name, product_name, severity, status,
                   d4_root_cause, d5_corrective_action, target_close_date
            FROM erp_capa_complaints
            WHERE company_id = ?
              AND COALESCE(status,'Open') NOT IN ('Closed','Completed','Cancelled','Delete')
              AND (TRIM(COALESCE(d4_root_cause,'')) = ''
                   OR TRIM(COALESCE(d5_corrective_action,'')) = ''
                   OR (target_close_date IS NOT NULL AND target_close_date < CURDATE()))
            ORDER BY id DESC LIMIT " . self::SAMPLE_LIMIT, array($cid));
        $tot = $this->q("SELECT COUNT(*) AS c FROM erp_capa_complaints WHERE company_id = ?", array($cid));
        $rows = array();
        foreach ($list as $r) {
            $miss = array();
            $sev = (in_array(ucfirst(strtolower((string)$r['severity'])), array('Critical', 'Major'), true)) ? 'red' : 'amber';
            if (trim((string)$r['d4_root_cause']) === '') $miss[] = 'D4 Root Cause blank';
            if (trim((string)$r['d5_corrective_action']) === '') $miss[] = 'D5 Corrective Action blank';
            if (!empty($r['target_close_date']) && $r['target_close_date'] !== '0000-00-00' && $r['target_close_date'] < date('Y-m-d')) {
                $miss[] = 'Overdue since ' . date('d-M', strtotime($r['target_close_date']));
                $sev = 'red';
            }
            $rows[] = $this->row($r['capa_no'] ?: ('CAPA #' . $r['id']),
                trim(($r['customer_name'] ?: 'Internal') . ($r['product_name'] ? ' (' . $r['product_name'] . ')' : '') . ' — ' . implode(', ', $miss)),
                'Governance/capa', $sev);
        }
        return array($this->group('capa_open_gaps', 'QC / ISO CAPA', 'Open 8D CAPA / Customer Complaints missing Root Cause (D4) or overdue',
            'Governance > Customer Complaints & 8D CAPA में केस खोलकर Why-Why / D4 Root Cause और D5-D6 Corrective/Preventive Action भरकर क्लोज़ करें।',
            'amber', 'Governance/capa', 'Open 8D CAPA', max(1, intval($tot[0]['c'] ?? 0)), $rows));
    }

    private function _chk_dispatch_gaps($cid)
    {
        $out = array();

        // a) Dispatch Invoices missing E-Way Bill (>= 50k), Vehicle No, LR No, or FG Spool links
        if ($this->has('dispatch')) {
            $has_dd   = $this->has('dispatch_details');
            $has_cust = $this->has('customer');
            $list = $this->q("
                SELECT D.dispatch_id, D.dispatch_no, D.entry_date, D.vehicle_no, D.lr_no, D.eway_bill_no, D.transporter_name,
                       CAST(COALESCE(NULLIF(D.grandtotal2,''), NULLIF(D.grandtotal,''), '0') AS DECIMAL(14,2)) AS bill_amt,
                       " . ($has_cust ? "COALESCE(C.name, CONCAT('Cust #', D.customer_id))" : "CONCAT('Cust #', D.customer_id)") . " AS cust_name,
                       " . ($has_dd ? "(SELECT COUNT(*) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id AND TRIM(COALESCE(DD.spool_nos,'')) = '' AND TRIM(COALESCE(DD.spool_batch_no,'')) = '')" : "0") . " AS unlinked_lines
                FROM dispatch D
                " . ($has_cust ? "LEFT JOIN customer C ON C.id = D.customer_id" : "") . "
                WHERE COALESCE(D.is_it_cancel, 0) = 0
                HAVING (bill_amt >= 50000 AND TRIM(COALESCE(D.eway_bill_no,'')) = '')
                    OR TRIM(COALESCE(D.vehicle_no,'')) = ''
                    OR TRIM(COALESCE(D.lr_no,'')) = ''
                    OR unlinked_lines > 0
                ORDER BY D.entry_date DESC, D.dispatch_id DESC LIMIT " . self::SAMPLE_LIMIT);
            $tot = $this->q("SELECT COUNT(*) AS c FROM dispatch WHERE COALESCE(is_it_cancel, 0) = 0");
            $rows = array();
            foreach ($list as $r) {
                $miss = array();
                $sev = 'amber';
                $amt = $this->n($r['bill_amt']);
                if ($amt >= 50000 && trim((string)$r['eway_bill_no']) === '') {
                    $miss[] = 'E-Way Bill pending (Bill ₹' . ind_num($amt, 0) . ' ≥ ₹50k)';
                    $sev = 'red';
                }
                if (trim((string)$r['vehicle_no']) === '') { $miss[] = 'Vehicle No blank'; $sev = 'red'; }
                if (trim((string)$r['lr_no']) === '')      { $miss[] = 'LR / GR No blank'; }
                if (intval($r['unlinked_lines']) > 0)      { $miss[] = intval($r['unlinked_lines']) . ' line(s) without FG Spool/Batch link'; }
                $dt = (!empty($r['entry_date']) && $r['entry_date'] !== '0000-00-00') ? date('d-M', strtotime($r['entry_date'])) . ' ' : '';
                $inv_lbl = intval($r['dispatch_no']) > 0 ? ('INV #' . intval($r['dispatch_no'])) : ('Dispatch #' . intval($r['dispatch_id']));
                $rows[] = $this->row($dt . $inv_lbl,
                    $r['cust_name'] . ' — ' . implode(' | ', $miss),
                    'Dispatch/dispatch_list', $sev);
            }
            $out[] = $this->group('dispatch_missing_docs', 'Sales / Dispatch', 'Dispatch Invoices missing E-Way Bill (≥ ₹50,000), Vehicle No, LR No or FG Spool link',
                'Dispatch > Dispatch List में इनवॉइस एडिट करके E-Way Bill No (₹50,000+ बिल पर अनिवार्य), Vehicle No, Transporter LR No और QC-passed FG Spool लिंक करें।',
                'red', 'Dispatch/dispatch_list', 'Open Dispatch List', max(1, intval($tot[0]['c'] ?? 0)), $rows);
        }

        // b) Customer Orders missing Customer PO No, Due Date or Rate (or below Mfg Cost)
        if ($this->has('customer_schedule') && $this->has('customer_schedule_details')) {
            $has_cust = $this->has('customer');
            $has_cost = $this->has('erp_product_costing');
            $cost_sub = $has_cost
                ? "(SELECT PC.total_mfg_cost_per_kg FROM erp_product_costing PC WHERE PC.product_id = CSD.product_id ORDER BY PC.id DESC LIMIT 1)"
                : "0";
            $list = $this->q("
                SELECT CS.schedule_id, CS.customer_po, CS.schedule_save_date,
                       " . ($has_cust ? "COALESCE(C.name, CONCAT('Cust #', CS.customer_id))" : "CONCAT('Cust #', CS.customer_id)") . " AS cust_name,
                       SUM(CASE WHEN CSD.to_date IS NULL OR CAST(CSD.to_date AS CHAR) = '0000-00-00' THEN 1 ELSE 0 END) AS no_due_cnt,
                       SUM(CASE WHEN CAST(COALESCE(NULLIF(CSD.rate,''),'0') AS DECIMAL(14,2)) <= 0 THEN 1 ELSE 0 END) AS zero_rate_cnt,
                       SUM(CASE WHEN CAST(COALESCE(NULLIF(CSD.rate,''),'0') AS DECIMAL(14,2)) > 0
                                 AND COALESCE({$cost_sub}, 0) > 0
                                 AND CAST(COALESCE(NULLIF(CSD.rate,''),'0') AS DECIMAL(14,2)) < COALESCE({$cost_sub}, 0) * 1.10 THEN 1 ELSE 0 END) AS low_margin_cnt
                FROM customer_schedule CS
                INNER JOIN customer_schedule_details CSD ON CSD.schedule_id = CS.schedule_id
                " . ($has_cust ? "LEFT JOIN customer C ON C.id = CS.customer_id" : "") . "
                WHERE COALESCE(CS.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')
                GROUP BY CS.schedule_id, CS.customer_po, CS.schedule_save_date" . ($has_cust ? ", C.name" : "") . "
                HAVING TRIM(COALESCE(CS.customer_po,'')) = '' OR no_due_cnt > 0 OR zero_rate_cnt > 0 OR low_margin_cnt > 0
                ORDER BY CS.schedule_id DESC LIMIT " . self::SAMPLE_LIMIT);
            $tot = $this->q("SELECT COUNT(*) AS c FROM customer_schedule WHERE COALESCE(status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive')");
            $rows = array();
            foreach ($list as $r) {
                $miss = array();
                $sev = 'amber';
                if (trim((string)$r['customer_po']) === '') $miss[] = 'Customer PO No blank';
                if (intval($r['no_due_cnt']) > 0) $miss[] = 'Delivery Due Date blank';
                if (intval($r['zero_rate_cnt']) > 0) { $miss[] = 'Order Rate = ₹0'; $sev = 'red'; }
                if (intval($r['low_margin_cnt']) > 0) { $miss[] = intval($r['low_margin_cnt']) . ' item(s) Low/Negative Margin vs Mfg Cost'; $sev = 'red'; }
                $po_lbl = trim((string)$r['customer_po']) !== '' ? ('PO ' . $r['customer_po']) : ('Order #' . intval($r['schedule_id']));
                $rows[] = $this->row($po_lbl, $r['cust_name'] . ' — ' . implode(', ', $miss), 'Dispatch/schedule_list', $sev);
            }
            $out[] = $this->group('order_missing_po', 'Sales / Orders', 'Customer Orders missing Customer PO No, Due Date, or booked at Zero / Low Margin Rate',
                'Dispatch > Customer Order List में ऑर्डर एडिट करके Customer PO No, डिलीवरी Due Date और कॉस्टिंग से ऊपर सही बिक्री रेट कन्फ़र्म करें।',
                'amber', 'Dispatch/schedule_list', 'Open Order List', max(1, intval($tot[0]['c'] ?? 0)), $rows);
        }

        return $out;
    }

    private function _chk_calib_compliance($cid)
    {
        $rows = array();
        $total = 0;

        // 1. Instrument Calibrations (unified erp_calibrations, fallback iso_calibration)
        if ($this->has('erp_calibrations')) {
            $tot_c = $this->q("SELECT COUNT(*) AS c FROM erp_calibrations WHERE company_id = ? AND COALESCE(status,'Valid') != 'Inactive'", array($cid));
            $total += intval($tot_c[0]['c'] ?? 0);
            $cals = $this->q("
                SELECT id, instrument_code, instrument_name, cert_no, due_date,
                       DATEDIFF(due_date, CURDATE()) AS days_left
                FROM erp_calibrations
                WHERE company_id = ? AND COALESCE(status,'Valid') != 'Inactive'
                  AND ((due_date IS NOT NULL AND due_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY))
                       OR TRIM(COALESCE(cert_no,'')) = ''
                       OR UPPER(TRIM(COALESCE(cert_no,''))) LIKE 'PENDING%')
                ORDER BY due_date ASC LIMIT " . self::SAMPLE_LIMIT, array($cid));
            foreach ($cals as $c) {
                $miss = array();
                $sev = 'amber';
                $dl = ($c['days_left'] !== null) ? intval($c['days_left']) : 999;
                if ($dl < 0) { $miss[] = 'Calibration OVERDUE by ' . abs($dl) . 'd'; $sev = 'red'; }
                elseif ($dl <= 15) { $miss[] = 'Due in ' . $dl . 'd (' . date('d-M-Y', strtotime($c['due_date'])) . ')'; if ($dl <= 3) $sev = 'red'; }
                $cn = trim((string)$c['cert_no']);
                if ($cn === '' || stripos($cn, 'PENDING') === 0) { $miss[] = 'Certificate Ref missing (' . ($cn ?: 'blank') . ')'; }
                $rows[] = $this->row(($c['instrument_code'] ?: ('INST-' . $c['id'])) . ' — ' . $c['instrument_name'],
                    implode(' | ', $miss), 'Maintenance/instruments', $sev);
            }
        } elseif ($this->has('iso_calibration')) {
            $tot_c = $this->q("SELECT COUNT(*) AS c FROM iso_calibration WHERE company_id = ?", array($cid));
            $total += intval($tot_c[0]['c'] ?? 0);
            $cals = $this->q("
                SELECT id, equip_code, equip_name, cert_no, next_due_date AS due_date,
                       DATEDIFF(next_due_date, CURDATE()) AS days_left
                FROM iso_calibration
                WHERE company_id = ?
                  AND ((next_due_date IS NOT NULL AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY))
                       OR TRIM(COALESCE(cert_no,'')) = ''
                       OR UPPER(TRIM(COALESCE(cert_no,''))) LIKE 'PENDING%')
                ORDER BY next_due_date ASC LIMIT " . self::SAMPLE_LIMIT, array($cid));
            foreach ($cals as $c) {
                $dl = ($c['days_left'] !== null) ? intval($c['days_left']) : 999;
                $sev = $dl < 0 ? 'red' : 'amber';
                $rows[] = $this->row(($c['equip_code'] ?: ('EQ-' . $c['id'])) . ' — ' . $c['equip_name'],
                    ($dl <= 15 ? ('Due in ' . $dl . 'd ') : '') . 'Cert: ' . ($c['cert_no'] ?: 'blank'),
                    'Maintenance/instruments', $sev);
            }
        }

        // 2. Statutory Compliance Licenses
        if ($this->has('erp_compliance_licenses')) {
            $tot_l = $this->q("SELECT COUNT(*) AS c FROM erp_compliance_licenses WHERE company_id = ? AND COALESCE(status,'Active') != 'Inactive'", array($cid));
            $total += intval($tot_l[0]['c'] ?? 0);
            $lics = $this->q("
                SELECT id, license_name, category, license_no, expiry_date, COALESCE(alert_days_before, 30) AS alert_days,
                       DATEDIFF(expiry_date, CURDATE()) AS days_left
                FROM erp_compliance_licenses
                WHERE company_id = ? AND COALESCE(status,'Active') != 'Inactive'
                  AND ((expiry_date IS NOT NULL AND DATEDIFF(expiry_date, CURDATE()) <= COALESCE(alert_days_before, 30))
                       OR TRIM(COALESCE(license_no,'')) = ''
                       OR UPPER(TRIM(COALESCE(license_no,''))) LIKE 'PENDING%')
                ORDER BY expiry_date ASC LIMIT " . self::SAMPLE_LIMIT, array($cid));
            foreach ($lics as $l) {
                $miss = array();
                $sev = 'amber';
                $dl = ($l['days_left'] !== null) ? intval($l['days_left']) : 999;
                if ($dl < 0) { $miss[] = 'EXPIRED ' . abs($dl) . 'd ago'; $sev = 'red'; }
                elseif ($dl <= intval($l['alert_days'])) { $miss[] = 'Expires in ' . $dl . 'd (' . date('d-M-Y', strtotime($l['expiry_date'])) . ')'; if ($dl <= 7) $sev = 'red'; }
                $ln = trim((string)$l['license_no']);
                if ($ln === '' || stripos($ln, 'PENDING') === 0) { $miss[] = 'License No blank/pending'; }
                $rows[] = $this->row('License: ' . $l['license_name'], implode(' | ', $miss), 'Governance/system_hub', $sev);
            }
        }

        // 3. Preventive Maintenance (PM) Schedules overdue / due within 3 days
        if ($this->has('erp_pm_schedules')) {
            $tot_p = $this->q("SELECT COUNT(*) AS c FROM erp_pm_schedules WHERE company_id = ? AND COALESCE(status,'Active') = 'Active'", array($cid));
            $total += intval($tot_p[0]['c'] ?? 0);
            $pms = $this->q("
                SELECT id, machine_name, task_title, next_due_date, DATEDIFF(next_due_date, CURDATE()) AS days_left
                FROM erp_pm_schedules
                WHERE company_id = ? AND COALESCE(status,'Active') = 'Active'
                  AND next_due_date IS NOT NULL AND next_due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
                ORDER BY next_due_date ASC LIMIT 50", array($cid));
            foreach ($pms as $pm) {
                $dl = intval($pm['days_left']);
                $rows[] = $this->row('PM: ' . ($pm['machine_name'] ?: 'Machine') . ' — ' . $pm['task_title'],
                    $dl < 0 ? ('PM Overdue by ' . abs($dl) . 'd') : ('PM Due in ' . $dl . 'd (' . date('d-M', strtotime($pm['next_due_date'])) . ')'),
                    'Plantops/pm_calibration', $dl < 0 ? 'red' : 'amber');
            }
        }

        if ($total === 0 && empty($rows)) return array();
        return array($this->group('calib_compliance', 'Maintenance / Compliance', 'Instrument Calibrations, PM Schedules or Statutory Licenses overdue / due soon / missing Certificate No',
            'Maintenance > Instruments & Calibration (या Governance > System Hub / PM Schedule) में सर्टिफ़िकेट नंबर अपडेट करें और ड्यू/ओवरड्यू कैलिब्रेशन व लाइसेंस रिन्यू करें।',
            'amber', 'Maintenance/instruments', 'Open Calibrations', max(1, $total), $rows));
    }

    private function _chk_hr_mom_gaps($cid)
    {
        $out = array();

        // a) HR Employee Master & Attendance Incomplete Punch Gaps
        $hr_rows = array();
        $hr_tot = 0;
        if ($this->has('employee')) {
            $et = $this->q("SELECT COUNT(*) AS c FROM employee WHERE company_id = ? AND COALESCE(active,'Active') = 'Active' AND COALESCE(status,'Active') != 'Delete'", array($cid));
            $hr_tot += intval($et[0]['c'] ?? 0);
            $emps = $this->q("
                SELECT id, emp_code, first_name, last_name, mob, department_id, aadhar_no, bank_account_no, draft_entry, current_shift
                FROM employee
                WHERE company_id = ?
                  AND COALESCE(active,'Active') = 'Active'
                  AND COALESCE(status,'Active') != 'Delete'
                  AND (COALESCE(draft_entry, 0) = 1
                       OR TRIM(COALESCE(emp_code,'')) = ''
                       OR TRIM(COALESCE(mob,'')) = ''
                       OR COALESCE(department_id, 0) <= 0
                       OR TRIM(COALESCE(aadhar_no,'')) = ''
                       OR TRIM(COALESCE(bank_account_no,'')) = ''
                       OR (TRIM(COALESCE(current_shift,'')) != '' AND UPPER(TRIM(current_shift)) NOT IN ('A','B')))
                ORDER BY id DESC LIMIT 60", array($cid));
            foreach ($emps as $e) {
                $m = array();
                if (intval($e['draft_entry']) === 1)            $m[] = 'Draft Profile';
                if (trim((string)$e['emp_code']) === '')        $m[] = 'Emp Code blank';
                if (trim((string)$e['mob']) === '')             $m[] = 'Mobile blank';
                if (intval($e['department_id']) <= 0)           $m[] = 'Department not linked';
                if (trim((string)$e['aadhar_no']) === '')       $m[] = 'Aadhaar blank';
                if (trim((string)$e['bank_account_no']) === '') $m[] = 'Bank A/c blank';
                $sh = strtoupper(trim((string)$e['current_shift']));
                if ($sh !== '' && !in_array($sh, array('A', 'B'), true)) $m[] = "Legacy Shift '{$sh}' (must be A/B)";
                $nm = trim(($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? '')) ?: ('Emp #' . $e['id']);
                $hr_rows[] = $this->row($nm . ($e['emp_code'] ? " ({$e['emp_code']})" : ''),
                    'Employee Master incomplete: ' . implode(', ', $m), 'Hr/emp_list', 'amber');
            }
        }
        if ($this->has('daily_attendance')) {
            $since14 = date('Y-m-d', strtotime('-14 days'));
            $atts = $this->q("
                SELECT id, entry_date, emp_code, shift, in_time, out_time, dutyMin
                FROM daily_attendance
                WHERE company_id = ? AND entry_date >= ?
                  AND ((in_time IS NULL OR CAST(in_time AS CHAR) LIKE '0000-00-00%')
                       OR (entry_date <= CURDATE() AND (out_time IS NULL OR CAST(out_time AS CHAR) LIKE '0000-00-00%' OR COALESCE(dutyMin,0) <= 0)))
                ORDER BY entry_date DESC LIMIT 60", array($cid, $since14));
            foreach ($atts as $a) {
                $hr_rows[] = $this->row(date('d-M', strtotime($a['entry_date'])) . ' — Emp ' . ($a['emp_code'] ?: '#' . $a['id']),
                    'Out Punch Missing / 0 duty hours (Shift ' . ($a['shift'] ?: '-') . ')',
                    'Hr/punch_reports2', 'amber');
            }
        }
        if ($hr_tot > 0 || !empty($hr_rows)) {
            $out[] = $this->group('hr_att_emp_gaps', 'HR / Attendance', 'Active Employees with incomplete Master details or Attendance missing IN/OUT punch',
                'HR > Employee List में कर्मचारी का Emp Code, Mobile व Department पूरा करें; और HR > Attendance (Manual) में अधूरा IN/OUT पंच सुधारें।',
                'amber', 'Hr/emp_list', 'Open HR Module', max(1, $hr_tot + count($hr_rows)), $hr_rows);
        }

        // b) Unclosed / Overdue MOM & DWM Action Tasks
        if ($this->has('mom')) {
            $mt = $this->q("SELECT COUNT(*) AS c FROM mom WHERE (company_id = ? OR COALESCE(company_id,0) = 0) AND COALESCE(status,'') != 'Delete'", array($cid));
            $moms = $this->q("
                SELECT mom_id, title, department, resp, target_date, status
                FROM mom
                WHERE (company_id = ? OR COALESCE(company_id,0) = 0)
                  AND COALESCE(status,'Pending') NOT IN ('Completed','Closed','Done','Delete','Cancelled')
                ORDER BY CASE WHEN target_date IS NULL OR CAST(target_date AS CHAR) = '0000-00-00' THEN 1 ELSE 0 END, target_date ASC
                LIMIT " . self::SAMPLE_LIMIT, array($cid));
            $m_rows = array();
            foreach ($moms as $m) {
                $due = (!empty($m['target_date']) && $m['target_date'] !== '0000-00-00') ? $m['target_date'] : '';
                $over = ($due !== '' && $due < date('Y-m-d'));
                $m_rows[] = $this->row('MOM #' . intval($m['mom_id']) . ($m['department'] ? " ({$m['department']})" : ''),
                    ($m['title'] ?: 'Action item') . ($m['resp'] ? ' — Owner: ' . $m['resp'] : '') . ($due ? (' — Target ' . date('d-M-Y', strtotime($due)) . ($over ? ' [OVERDUE]' : '')) : ' — Target Date blank'),
                    'Meeting/list_mom', $over ? 'red' : 'amber');
            }
            if ($this->has('mom_points')) {
                $pts = $this->q("
                    SELECT P.id, P.mom_id, P.topic, P.resp_person, P.target_date, P.point_status
                    FROM mom_points P
                    WHERE (P.company_id = ? OR COALESCE(P.company_id,0) = 0)
                      AND COALESCE(P.point_status,'Pending') NOT IN ('Completed','Closed','Done','Cancelled')
                    ORDER BY P.id DESC LIMIT 50", array($cid));
                foreach ($pts as $pt) {
                    $due = (!empty($pt['target_date']) && $pt['target_date'] !== '0000-00-00') ? $pt['target_date'] : '';
                    $over = ($due !== '' && $due < date('Y-m-d'));
                    $snip = function_exists('mb_substr') ? mb_substr((string)$pt['topic'], 0, 70) : substr((string)$pt['topic'], 0, 70);
                    $m_rows[] = $this->row('MOM #' . intval($pt['mom_id']) . ' Pt #' . intval($pt['id']),
                        $snip . ($pt['resp_person'] ? ' — ' . $pt['resp_person'] : '') . ($over ? ' [OVERDUE]' : ' [Open]'),
                        'Meeting/list_mom', $over ? 'red' : 'amber');
                }
            }
            $out[] = $this->group('mom_open_tasks', 'DWM / MOM Tasks', 'Open or Overdue MOM / DWM Action Points pending closure',
                'Meeting / MOM Register खोलें, पूरा हो चुके काम पर Action Taken और Completion Date भरकर Completed मार्क करें।',
                'amber', 'Meeting/list_mom', 'Open MOM Tasks', max(1, intval($mt[0]['c'] ?? 0), count($m_rows)), $m_rows);
        }

        return $out;
    }

    private function _chk_breakdowns($cid)
    {
        if (!$this->has('maint_problem')) return array(array('skipped' => 'maint_problem'));
        $list = $this->q("
            SELECT maint_problem_id, mc_no, problem, active, comp_date, root_cause, action_taken,
                   break_down_date, break_down_time, entry_date,
                   TIMESTAMPDIFF(HOUR, TIMESTAMP(COALESCE(NULLIF(CAST(break_down_date AS CHAR),'0000-00-00'), NULLIF(CAST(entry_date AS CHAR),'0000-00-00'), CURDATE()), COALESCE(break_down_time,'00:00:00')), NOW()) AS hrs
            FROM maint_problem
            WHERE company_id = ?
              AND COALESCE(active,'') != 'Delete'
              AND (
                  (COALESCE(active,'') NOT IN ('Close','Closed','Completed','Resolved') AND (comp_date IS NULL OR CAST(comp_date AS CHAR) = '0000-00-00'))
                  OR TRIM(COALESCE(root_cause,'')) = ''
                  OR (COALESCE(active,'') IN ('Close','Closed','Completed','Resolved') AND TRIM(COALESCE(action_taken,'')) = '')
              )
            ORDER BY hrs DESC, maint_problem_id DESC LIMIT " . self::SAMPLE_LIMIT, array($cid));
        $tot = $this->q("SELECT COUNT(*) AS c FROM maint_problem WHERE company_id = ? AND COALESCE(active,'') != 'Delete'", array($cid));
        $rows = array();
        foreach ($list as $r) {
            $prob = (string)($r['problem'] ?? '');
            $snip = function_exists('mb_substr') ? mb_substr($prob, 0, 65) : substr($prob, 0, 65);
            $is_closed = in_array((string)$r['active'], array('Close', 'Closed', 'Completed', 'Resolved'), true)
                || (!empty($r['comp_date']) && (string)$r['comp_date'] !== '0000-00-00');
            $miss = array();
            $hrs = max(0, intval($r['hrs']));
            $sev = 'amber';
            if (!$is_closed) {
                $miss[] = "Open ({$hrs}h)";
                if ($hrs >= 24) $sev = 'red';
            }
            if (trim((string)$r['root_cause']) === '') $miss[] = 'Root Cause blank';
            if (trim((string)$r['action_taken']) === '') $miss[] = 'Action Taken blank';
            $rows[] = $this->row('Ticket #' . intval($r['maint_problem_id']) . ' — Machine ' . ($r['mc_no'] ?: '-'),
                ($snip ?: 'Breakdown') . ' — ' . implode(', ', $miss),
                'Maintenance/list_breakdown', $sev);
        }
        return array($this->group('breakdown_open', 'Maintenance', 'Open Machine Breakdowns or tickets missing Root Cause / Action Taken / Completion',
            'Maintenance > Breakdown List में टिकट खोलें — रिपेयर के बाद Completion Date/Time, Action Taken, Spare Parts और Root Cause भरकर क्लोज़ करें (24h+ Open = Red)।',
            'red', 'Maintenance/list_breakdown', 'Open Breakdowns', max(1, intval($tot[0]['c'] ?? 0)), $rows));
    }

    private function _chk_rgp_overdue($cid)
    {
        if (!$this->has('gate_pass')) return array(array('skipped' => 'gate_pass'));
        $list = $this->q("
            SELECT id, pass_type, pass_no, party_name, expected_return_date, vehicle_no, requested_by, eway_bill_no,
                   total_approx_value, total_qty, total_returned_qty, return_status,
                   DATEDIFF(CURDATE(), expected_return_date) AS late_days
            FROM gate_pass
            WHERE company_id = ? AND status = 'Active'
              AND (
                  (pass_type = 'RGP' AND return_status NOT IN ('Returned','Cancelled') AND (expected_return_date IS NULL OR expected_return_date <= CURDATE()))
                  OR TRIM(COALESCE(vehicle_no,'')) = ''
                  OR TRIM(COALESCE(requested_by,'')) = ''
                  OR (COALESCE(total_approx_value,0) >= 50000 AND TRIM(COALESCE(eway_bill_no,'')) = '')
              )
            ORDER BY CASE WHEN expected_return_date IS NULL THEN 0 ELSE 1 END, expected_return_date ASC, id DESC LIMIT " . self::SAMPLE_LIMIT, array($cid));
        $tot = $this->q("SELECT COUNT(*) AS c FROM gate_pass WHERE company_id = ? AND status = 'Active'", array($cid));
        $rows = array();
        foreach ($list as $r) {
            $miss = array();
            $sev = 'amber';
            if ($r['pass_type'] === 'RGP' && !in_array((string)$r['return_status'], array('Returned', 'Cancelled'), true)) {
                $rem_qty = max(0, $this->n($r['total_qty']) - $this->n($r['total_returned_qty']));
                if (empty($r['expected_return_date']) || $r['expected_return_date'] === '0000-00-00') {
                    $miss[] = 'Expected Return Date blank (Pending ' . ind_num($rem_qty, 1) . ')';
                    $sev = 'red';
                } elseif (intval($r['late_days']) > 0) {
                    $miss[] = intval($r['late_days']) . 'd OVERDUE — pending return ' . ind_num($rem_qty, 1);
                    $sev = 'red';
                } elseif (intval($r['late_days']) === 0) {
                    $miss[] = 'Due TODAY — pending return ' . ind_num($rem_qty, 1);
                }
            }
            if (trim((string)$r['vehicle_no']) === '')   $miss[] = 'Vehicle / Carrier blank';
            if (trim((string)$r['requested_by']) === '') $miss[] = 'Requester blank';
            if ($this->n($r['total_approx_value']) >= 50000 && trim((string)$r['eway_bill_no']) === '') {
                $miss[] = 'E-Way Bill blank (≥₹50k)';
                $sev = 'red';
            }
            $rows[] = $this->row($r['pass_type'] . ' ' . $r['pass_no'],
                ($r['party_name'] ?: 'Party') . ' — ' . implode(' | ', $miss),
                'Gatepass/list_all', $sev);
        }
        return array($this->group('rgp_overdue', 'Gate Pass / Stores', 'Overdue / Due-Today RGP Gate Passes or Gate Passes missing Vehicle / Requester / E-Way Bill',
            'Gate Pass List में पास खोलें — मटीरियल वापस आया हो तो Return एंट्री करें, लेट हो तो पार्टी से फ़ॉलो-अप करें, और खाली Vehicle, Requester व E-Way Bill (≥₹50k) भरें।',
            'red', 'Gatepass/list_all', 'Open Gate Passes', max(1, intval($tot[0]['c'] ?? 0)), $rows));
    }

    /* ------------------------------------------------------------------ */
    /* QUICK COUNTS (cheap; used by header bell + Telegram digest)         */
    /* ------------------------------------------------------------------ */
    public function quick_counts($cid = 0, $ttl = 120)
    {
        $cid = intval($cid) ?: $this->cid();
        $file = APPPATH . 'cache/datahealth_quick_' . $cid . '.json';
        if ($ttl > 0 && is_file($file) && (time() - filemtime($file)) < $ttl) {
            $j = json_decode((string)@file_get_contents($file), true);
            if (is_array($j) && isset($j['red'])) return $j;
        }
        $s = $this->scan($cid);
        $top = array();
        foreach ($s['groups'] as $g) {
            if ($g['bad'] > 0) $top[] = array('module' => $g['module'], 'what' => $g['what'], 'bad' => $g['bad'], 'sev' => $g['sev']);
        }
        $out = array(
            'score' => $s['score'], 'red' => $s['red'], 'amber' => $s['amber'],
            'total' => $s['red'] + $s['amber'], 'top' => array_slice($top, 0, 4),
        );
        if ($ttl > 0 && is_dir(APPPATH . 'cache') && is_writable(APPPATH . 'cache')) {
            @file_put_contents($file, json_encode($out), LOCK_EX);
        }
        return $out;
    }

    public function clear_quick_cache($cid = 0)
    {
        $cid = intval($cid) ?: $this->cid();
        $file = APPPATH . 'cache/datahealth_quick_' . $cid . '.json';
        if (is_file($file)) @unlink($file);
    }

    /* ------------------------------------------------------------------ */
    /* SAFE AUTO-FILL RULES                                                */
    /* ------------------------------------------------------------------ */
    public function autofill_rules()
    {
        return array(
            'rm_rate' => array(
                'title' => 'RM Purchase Rate ← लेटेस्ट Purchase Invoice रेट',
                'desc'  => 'product.purchase_rate = 0 वाले RM wire आइटम्स में लेटेस्ट ACTIVE Purchase Invoice का रेट कॉपी होता है (सिर्फ़ जहाँ इनवॉइस रेट > 0 हो)।',
            ),
            'pe_plan_link' => array(
                'title' => 'Production Entry ← Production Plan से लिंक करें',
                'desc'  => 'plan_id = 0 वाली एंट्री को प्लान से जोड़ता है सिर्फ़ तभी जब उसका design / spec ठीक एक ही सक्रिय प्लान से मैच करे (अस्पष्ट मामलों को छोड़ देता है)।',
            ),
            'pe_spec_fill' => array(
                'title' => 'Production Entry ← प्लान से खाली Spec / Wt-Mtr / Speed भरें',
                'desc'  => 'plan_id वाली एंट्रीज़ में खाली Wt/Mtr, Machine Speed, Design, Spec label, Construction, Size, Grade, Category, Operation प्लान से कॉपी होते हैं (सिर्फ़ खाली/0 फ़ील्ड्स; मौजूद वैल्यू कभी ओवरराइट नहीं होती)।',
            ),
        );
    }

    private function rm_rate_candidates()
    {
        if (!$this->has('product') || !$this->has('product_invoice_entry_details') || !$this->has('product_invoice_entry')) return array();
        return $this->q("
            SELECT * FROM (
                SELECT P.product_id, P.name,
                  (SELECT CAST(D.price AS DECIMAL(14,3)) FROM product_invoice_entry_details D
                     INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                     WHERE D.product_id = P.product_id AND I.status = 'Active' AND CAST(D.price AS DECIMAL(14,3)) > 0
                     ORDER BY I.invoice_date DESC, D.details_id DESC LIMIT 1) AS new_rate,
                  (SELECT COALESCE(NULLIF(I.invoice_no,''), CONCAT('INV #', I.product_invoice_entry_id)) FROM product_invoice_entry_details D
                     INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                     WHERE D.product_id = P.product_id AND I.status = 'Active' AND CAST(D.price AS DECIMAL(14,3)) > 0
                     ORDER BY I.invoice_date DESC, D.details_id DESC LIMIT 1) AS invoice_no,
                  P.purchase_rate AS old_rate
                FROM product P
                WHERE P.product_type IN ('RM','Raw Material') AND COALESCE(P.status,'Active') NOT IN ('Delete','Deleted','Cancelled','Inactive') AND COALESCE(P.purchase_rate,0) <= 0
            ) T WHERE T.new_rate > 0 ORDER BY T.name");
    }

    private function is_blank($v)
    {
        return $v === null || trim((string)$v) === '' || (is_numeric($v) && (float)$v == 0.0);
    }

    private function open_plans()
    {
        if (!$this->has('production_plan')) return array();
        return $this->q("SELECT plan_id, plan_code, design_id, spec_label, construction, size, material_grade, item_category, operation, wt_mt, mc_speed
                         FROM production_plan WHERE COALESCE(status,'') NOT IN ('Closed','Completed','Complete','Cancelled','Delete','Deleted')");
    }

    private function pe_plan_link_candidates()
    {
        if (!$this->has('production_entry')) return array();
        $since = date('Y-m-d', strtotime('-180 days'));
        $entries = $this->q("SELECT entry_id, entry_date, design_id, spec_label FROM production_entry
                             WHERE COALESCE(plan_id,0) = 0 AND entry_date >= ? ORDER BY entry_id", array($since));
        if (empty($entries)) return array();
        $plans = $this->open_plans();
        $out = array();
        foreach ($entries as $e) {
            $match = array();
            foreach ($plans as $p) {
                $by_design = intval($e['design_id']) > 0 && intval($p['design_id']) === intval($e['design_id']);
                $by_spec = trim((string)$e['spec_label']) !== '' && trim((string)$e['spec_label']) === trim((string)$p['spec_label']);
                if ($by_design || $by_spec) $match[$p['plan_id']] = $p;
            }
            if (count($match) === 1) {
                $p = reset($match);
                $out[] = array('entry_id' => intval($e['entry_id']), 'entry_date' => $e['entry_date'], 'plan_id' => intval($p['plan_id']),
                               'plan_code' => $p['plan_code'], 'design_id' => intval($e['design_id']), 'plan_design_id' => intval($p['design_id']));
            }
        }
        return $out;
    }

    private function pe_spec_fill_candidates()
    {
        if (!$this->has('production_entry') || !$this->has('production_plan')) return array();
        $since = date('Y-m-d', strtotime('-180 days'));
        $cols = array('wt_mt', 'mc_speed', 'design_id', 'spec_label', 'construction', 'size', 'material_grade', 'item_category', 'operation');
        $sel = array();
        foreach ($cols as $c) { $sel[] = "PE.$c AS pe_$c"; $sel[] = "PL.$c AS pl_$c"; }
        $rows = $this->q("SELECT PE.entry_id, PE.entry_date, PL.plan_code, " . implode(',', $sel) . "
                          FROM production_entry PE INNER JOIN production_plan PL ON PL.plan_id = PE.plan_id
                          WHERE COALESCE(PE.plan_id,0) > 0 AND PE.entry_date >= ? ORDER BY PE.entry_id", array($since));
        $out = array();
        foreach ($rows as $r) {
            $chg = array();
            foreach ($cols as $c) {
                if ($this->is_blank($r["pe_$c"]) && !$this->is_blank($r["pl_$c"])) {
                    $chg[] = array('col' => $c, 'old' => $r["pe_$c"], 'new' => $r["pl_$c"]);
                }
            }
            if (!empty($chg)) {
                $out[] = array('entry_id' => intval($r['entry_id']), 'entry_date' => $r['entry_date'], 'plan_code' => $r['plan_code'], 'changes' => $chg);
            }
        }
        return $out;
    }

    /** Dry-run: what would each rule change? */
    public function autofill_preview($rule = '')
    {
        $out = array();
        $rules = $this->autofill_rules();
        foreach ($rules as $key => $meta) {
            if ($rule !== '' && $rule !== $key) continue;
            $items = array();
            if ($key === 'rm_rate') {
                foreach ($this->rm_rate_candidates() as $c) {
                    $items[] = array('ref' => $c['name'], 'change' => 'purchase_rate: 0 → ₹' . ind_num($c['new_rate'], 2) . ' (' . $c['invoice_no'] . ')');
                }
            } elseif ($key === 'pe_plan_link') {
                foreach ($this->pe_plan_link_candidates() as $c) {
                    $dt = !empty($c['entry_date']) ? date('d-M', strtotime($c['entry_date'])) : '-';
                    $items[] = array('ref' => 'Entry #' . $c['entry_id'] . ' (' . $dt . ')', 'change' => 'plan_id: 0 → ' . $c['plan_code']);
                }
            } elseif ($key === 'pe_spec_fill') {
                foreach ($this->pe_spec_fill_candidates() as $c) {
                    $parts = array();
                    foreach ($c['changes'] as $ch) $parts[] = $ch['col'] . ' → ' . $ch['new'];
                    $dt = !empty($c['entry_date']) ? date('d-M', strtotime($c['entry_date'])) : '-';
                    $items[] = array('ref' => 'Entry #' . $c['entry_id'] . ' (' . $dt . ')', 'change' => implode(', ', $parts) . ' (Plan ' . $c['plan_code'] . ')');
                }
            }
            $out[$key] = array_merge($meta, array('key' => $key, 'count' => count($items), 'items' => $items));
        }
        return $out;
    }

    /** Apply a rule. Every changed cell is logged (old/new) so the whole batch can be undone. */
    public function autofill_run($rule, $cid = 0)
    {
        $this->ensure_tables();
        $cid = intval($cid) ?: $this->cid();
        $rules = $this->autofill_rules();
        if (!isset($rules[$rule])) return array('ok' => false, 'message' => 'अज्ञात Auto-Fill नियम।');

        $batch = date('YmdHis') . '-' . substr(md5(uniqid('', true)), 0, 6);
        $now = date('Y-m-d H:i:s');
        $by = $this->user();
        $changes = array(); // tbl, pk, pkval, col, old, new, note

        if ($rule === 'rm_rate') {
            foreach ($this->rm_rate_candidates() as $c) {
                $changes[] = array('product', 'product_id', intval($c['product_id']), 'purchase_rate', $c['old_rate'], number_format((float)$c['new_rate'], 2, '.', ''), 'From ' . $c['invoice_no']);
            }
        } elseif ($rule === 'pe_plan_link') {
            foreach ($this->pe_plan_link_candidates() as $c) {
                $changes[] = array('production_entry', 'entry_id', $c['entry_id'], 'plan_id', 0, $c['plan_id'], 'Linked to ' . $c['plan_code']);
                if ($c['design_id'] <= 0 && $c['plan_design_id'] > 0) {
                    $changes[] = array('production_entry', 'entry_id', $c['entry_id'], 'design_id', $c['design_id'], $c['plan_design_id'], 'Design from ' . $c['plan_code']);
                }
            }
        } elseif ($rule === 'pe_spec_fill') {
            foreach ($this->pe_spec_fill_candidates() as $c) {
                foreach ($c['changes'] as $ch) {
                    $changes[] = array('production_entry', 'entry_id', $c['entry_id'], $ch['col'], $ch['old'], $ch['new'], 'From plan ' . $c['plan_code']);
                }
            }
        }

        $applied = 0; $records = array();
        foreach ($changes as $ch) {
            list($tbl, $pk, $pkv, $col, $old, $new, $note) = $ch;
            if (!$this->fix_allowed($tbl, $pk, $col)) continue;
            // Whitelisted table/column only; old value is logged for undo
            $ok = $this->exec("UPDATE `$tbl` SET `$col` = ? WHERE `$pk` = ?", array($new, $pkv));
            if (!$ok) continue;
            $this->exec("INSERT INTO erp_datahealth_fix_log (company_id, batch_id, rule_key, tbl, pk_col, pk_val, col_name, old_val, new_val, note, fixed_by, fixed_at)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)", array($cid, $batch, $rule, $tbl, $pk, $pkv, $col, $old === null ? null : (string)$old, (string)$new, $note, $by, $now));
            $applied++;
            $records[$tbl . ':' . $pkv] = true;
        }
        $this->clear_quick_cache($cid);
        return array(
            'ok'      => true,
            'batch'   => $batch,
            'cells'   => $applied,
            'records' => count($records),
            'message' => $applied > 0
                ? count($records) . " रिकॉर्ड के {$applied} फ़ील्ड Auto-Fill और लॉग हो गए (Batch {$batch})। नीचे हिस्ट्री से कभी भी Undo कर सकते हैं।"
                : 'Safe Auto-Fill के लिए कुछ भी उपयुक्त नहीं मिला — मैन्युअल सुधार आवश्यक है।',
        );
    }

    private function fix_allowed($tbl, $pk, $col)
    {
        return isset(self::$fix_whitelist[$tbl])
            && self::$fix_whitelist[$tbl]['pk'] === $pk
            && in_array($col, self::$fix_whitelist[$tbl]['cols'], true);
    }

    public function autofill_undo($batch, $cid = 0)
    {
        $this->ensure_tables();
        $cid = intval($cid) ?: $this->cid();
        $rows = $this->q("SELECT * FROM erp_datahealth_fix_log WHERE company_id = ? AND batch_id = ? AND reverted_at IS NULL ORDER BY id DESC", array($cid, $batch));
        if (empty($rows)) return array('ok' => false, 'message' => 'इस बैच में Undo करने लायक कुछ नहीं है (पहले ही Revert हो चुका है या बैच ग़लत है)।');
        $now = date('Y-m-d H:i:s');
        $by = $this->user();
        $reverted = 0; $skipped = 0;
        foreach ($rows as $r) {
            if (!$this->fix_allowed($r['tbl'], $r['pk_col'], $r['col_name'])) { $skipped++; continue; }
            $tbl = $r['tbl']; $pk = $r['pk_col']; $col = $r['col_name'];
            $cur = $this->q("SELECT `$col` AS v FROM `$tbl` WHERE `$pk` = ?", array(intval($r['pk_val'])));
            if (empty($cur)) { $skipped++; continue; }
            $cv = (string)$cur[0]['v'];
            $same = ($cv === (string)$r['new_val']) || (is_numeric($cv) && is_numeric($r['new_val']) && abs((float)$cv - (float)$r['new_val']) < 0.0001);
            if (!$same) { $skipped++; continue; } // edited by someone after auto-fill — do not clobber
            $old = $r['old_val'];
            $this->exec("UPDATE `$tbl` SET `$col` = ? WHERE `$pk` = ?", array($old, intval($r['pk_val'])));
            $this->exec("UPDATE erp_datahealth_fix_log SET reverted_at = ?, reverted_by = ? WHERE id = ?", array($now, $by, intval($r['id'])));
            $reverted++;
        }
        $this->clear_quick_cache($cid);
        return array('ok' => true, 'reverted' => $reverted, 'skipped' => $skipped,
            'message' => "{$reverted} फ़ील्ड पुरानी वैल्यू पर वापस लाए गए" . ($skipped ? " ({$skipped} स्किप हुए क्योंकि बाद में उन्हें मैन्युअल एडिट किया जा चुका था)" : '') . '।');
    }

    public function fix_history($cid = 0, $limit = 15)
    {
        $this->ensure_tables();
        $cid = intval($cid) ?: $this->cid();
        return $this->q("
            SELECT batch_id, rule_key, MIN(fixed_at) AS fixed_at, MAX(fixed_by) AS fixed_by,
                   COUNT(*) AS cells, COUNT(DISTINCT CONCAT(tbl,':',pk_val)) AS records,
                   SUM(reverted_at IS NULL) AS active_cells, MAX(reverted_at) AS reverted_at
            FROM erp_datahealth_fix_log WHERE company_id = ?
            GROUP BY batch_id, rule_key ORDER BY MIN(id) DESC LIMIT " . intval($limit), array($cid));
    }
}
