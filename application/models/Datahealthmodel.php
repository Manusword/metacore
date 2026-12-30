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
            '_chk_rm_qc_pending', '_chk_rm_qc_chem', '_chk_fg_qc_zero', '_chk_fg_spec_bom',
            '_chk_unplanned_orders', '_chk_prod_entry_gaps',
            '_chk_rm_rate', '_chk_po_pending', '_chk_breakdowns', '_chk_rgp_overdue',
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
        $list = $this->q("
            SELECT id, rm_qc_no, invoice_no, material_type, heat_no, inspection_date
            FROM qc_rm_inspection WHERE status = 'Active' AND c_obs IS NULL
            ORDER BY id DESC LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(*) AS c FROM qc_rm_inspection WHERE status = 'Active'");
        $rows = array();
        foreach ($list as $r) {
            $rows[] = $this->row($r['rm_qc_no'] ?: ('QC #' . $r['id']),
                trim(($r['material_type'] ?: 'RM') . ' — Inv ' . ($r['invoice_no'] ?: '-') . ($r['heat_no'] ? ' / Heat ' . $r['heat_no'] : '') . ' — Carbon (C) observed value blank'),
                'Qc/rm_qc_add/' . intval($r['id']), 'amber');
        }
        return array($this->group('rm_qc_chem', 'Incoming RM QC', 'RM QC batches with Chemical Observed (C %) not entered',
            'Mill Test Certificate (TC) खोलें और QC फ़ॉर्म में C / Mn / Si / P / S / Cr / Ni की observed वैल्यू भरें। SS G304 में Cr और Ni ज़रूरी हैं; GI के लिए कम से कम Carbon भरें।',
            'amber', 'Qc/rm_qc_list', 'Open RM QC', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_fg_qc_zero($cid)
    {
        if (!$this->has('qc_test1')) return array(array('skipped' => 'qc_test1'));
        $list = $this->q("
            SELECT id, prod_entry_id, coil_no, finish_size, breaking_load, breaking_load_kn, uts, qc_decision
            FROM qc_test1
            WHERE (COALESCE(breaking_load,0) <= 0 AND COALESCE(breaking_load_kn,0) <= 0)
               OR COALESCE(finish_size,0) <= 0 OR COALESCE(uts,0) <= 0
            ORDER BY id DESC LIMIT " . self::SAMPLE_LIMIT);
        $tot = $this->q("SELECT COUNT(*) AS c FROM qc_test1");
        $rows = array();
        foreach ($list as $r) {
            $miss = array();
            if ($this->n($r['breaking_load']) <= 0 && $this->n($r['breaking_load_kn']) <= 0) $miss[] = 'Breaking Load';
            if ($this->n($r['finish_size']) <= 0) $miss[] = 'Dia';
            if ($this->n($r['uts']) <= 0) $miss[] = 'UTS';
            $rows[] = $this->row('Spool ' . ($r['coil_no'] ?: ('#' . $r['id'])) . ' (Entry #' . intval($r['prod_entry_id']) . ')',
                'Zero / blank: ' . implode(', ', $miss) . ($r['qc_decision'] ? " — Decision: {$r['qc_decision']}" : ''),
                'Qc/list_test1', 'red');
        }
        return array($this->group('fg_qc_zero', 'FG Spool QC', 'Finished Strand/Rope spool QC with 0 Breaking Load / Dia / UTS',
            'Qc > FG Spool Test लिस्ट में स्पूल खोलें, UTM रिपोर्ट से Breaking Load (kN), Dia, UTS (N/mm²) भरें। बिना रिज़ल्ट के स्पूल डिस्पैच न करें।',
            'red', 'Qc/list_test1', 'Open FG QC', intval($tot[0]['c'] ?? 0), $rows));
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

    private function _chk_breakdowns($cid)
    {
        if (!$this->has('maint_problem')) return array(array('skipped' => 'maint_problem'));
        $list = $this->q("
            SELECT maint_problem_id, mc_no, problem, break_down_date, break_down_time, entry_date,
                   TIMESTAMPDIFF(HOUR, TIMESTAMP(COALESCE(break_down_date, entry_date), COALESCE(break_down_time,'00:00:00')), NOW()) AS hrs
            FROM maint_problem
            WHERE company_id = ?
              AND COALESCE(active,'') NOT IN ('Close','Closed','Completed','Resolved','Delete')
              AND (comp_date IS NULL OR CAST(comp_date AS CHAR) = '0000-00-00')
              AND COALESCE(break_down_date, entry_date) IS NOT NULL
              AND TIMESTAMP(COALESCE(break_down_date, entry_date), COALESCE(break_down_time,'00:00:00')) < DATE_SUB(NOW(), INTERVAL 24 HOUR)
            ORDER BY hrs DESC LIMIT " . self::SAMPLE_LIMIT, array($cid));
        $tot = $this->q("SELECT COUNT(*) AS c FROM maint_problem WHERE company_id = ?", array($cid));
        $rows = array();
        foreach ($list as $r) {
            $prob = (string)($r['problem'] ?? '');
            $snip = function_exists('mb_substr') ? mb_substr($prob, 0, 80) : substr($prob, 0, 80);
            $rows[] = $this->row('Machine ' . ($r['mc_no'] ?: '#' . $r['maint_problem_id']),
                $snip . ' — ' . intval($r['hrs']) . ' घंटे से ओपन',
                'Maintenance/list_breakdown', 'red');
        }
        return array($this->group('breakdown_open', 'Maintenance', 'Machine breakdowns open for more than 24 hours (no completion date)',
            'Maintenance > Breakdown List में टिकट खोलें — रिपेयर पूरा हो गया हो तो Completion Date/Time, Action Taken, Parts और Root Cause भरकर क्लोज़ करें; नहीं हुआ तो स्पेयर/वेंडर को एस्केलेट करें।',
            'red', 'Maintenance/list_breakdown', 'Open Breakdowns', intval($tot[0]['c'] ?? 0), $rows));
    }

    private function _chk_rgp_overdue($cid)
    {
        if (!$this->has('gate_pass')) return array(array('skipped' => 'gate_pass'));
        $list = $this->q("
            SELECT id, pass_no, party_name, expected_return_date, total_qty, total_returned_qty,
                   DATEDIFF(CURDATE(), expected_return_date) AS late_days
            FROM gate_pass
            WHERE company_id = ? AND pass_type = 'RGP' AND status = 'Active'
              AND return_status NOT IN ('Returned','Cancelled')
              AND expected_return_date IS NOT NULL AND expected_return_date < CURDATE()
            ORDER BY expected_return_date ASC LIMIT " . self::SAMPLE_LIMIT, array($cid));
        $tot = $this->q("SELECT COUNT(*) AS c FROM gate_pass WHERE company_id = ? AND pass_type = 'RGP' AND status = 'Active'", array($cid));
        $rows = array();
        foreach ($list as $r) {
            $rows[] = $this->row('RGP ' . $r['pass_no'], ($r['party_name'] ?: 'Party') . ' — ' . intval($r['late_days']) . ' दिन लेट, वापस आना बाकी ' . ind_num($this->n($r['total_qty']) - $this->n($r['total_returned_qty']), 1),
                'Gatepass/list_all', 'red');
        }
        return array($this->group('rgp_overdue', 'Gate Pass / Stores', 'Returnable Gate Passes (RGP) overdue — material not returned',
            'Gate Pass List में RGP खोलें — मटीरियल वापस आया हो तो Return एंट्री करें, नहीं आया तो पार्टी से फ़ॉलो-अप करें या नई Expected Return Date डालें।',
            'red', 'Gatepass/list_all', 'Open Gate Passes', intval($tot[0]['c'] ?? 0), $rows));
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
