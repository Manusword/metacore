<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Insights, Intelligence, Cashflow, Approvals & Proof Engine
 * Auto-creates all required tables idempotently on both localhost & live cPanel.
 */
class Insightsmodel extends CI_Model
{
    private static $ready = false;

    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    public function ensure_tables()
    {
        if (self::$ready) return true;
        self::$ready = true;

        $ddls = array(
            // 1A. Operator Skill Matrix
            "CREATE TABLE IF NOT EXISTS erp_operator_skills (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                emp_id INT NOT NULL,
                machine_types VARCHAR(255) DEFAULT '',
                skill_level VARCHAR(20) NOT NULL DEFAULT 'B',
                winding_rating TINYINT NOT NULL DEFAULT 3,
                stranding_rating TINYINT NOT NULL DEFAULT 3,
                closing_rating TINYINT NOT NULL DEFAULT 3,
                qc_awareness TINYINT NOT NULL DEFAULT 3,
                certified_by VARCHAR(100) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_op_skill (company_id, emp_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 1B. Incentive Rules (per company)
            "CREATE TABLE IF NOT EXISTS erp_incentive_rules (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                rate_per_kg DECIMAL(10,3) NOT NULL DEFAULT 0.500,
                scrap_free_pct DECIMAL(5,2) NOT NULL DEFAULT 2.00,
                scrap_penalty_per_kg DECIMAL(10,2) NOT NULL DEFAULT 5.00,
                qc_pass_bonus_pct DECIMAL(5,2) NOT NULL DEFAULT 98.00,
                qc_bonus_amt DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
                min_monthly_kg DECIMAL(12,2) NOT NULL DEFAULT 500.00,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_inc_rule (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 2. Scrap Sale / Recovery Value Log
            "CREATE TABLE IF NOT EXISTS erp_scrap_recoveries (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                sale_date DATE NOT NULL,
                buyer_name VARCHAR(180) NOT NULL,
                invoice_no VARCHAR(60) DEFAULT '',
                material_type VARCHAR(20) NOT NULL DEFAULT 'GI',
                grade_name VARCHAR(40) DEFAULT '',
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_mode VARCHAR(40) DEFAULT 'Bank / RTGS',
                remarks TEXT NULL,
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sr_co (company_id, sale_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 3. Landed Cost Calculation Log (Auto TDS / Freight / Unloading)
            "CREATE TABLE IF NOT EXISTS erp_landed_cost_log (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                invoice_entry_id INT NOT NULL DEFAULT 0,
                invoice_no VARCHAR(80) DEFAULT '',
                supplier_name VARCHAR(180) DEFAULT '',
                calc_date DATE NOT NULL,
                total_qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                basic_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                freight_amt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                unloading_amt DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                other_charges DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tds_pct DECIMAL(6,3) NOT NULL DEFAULT 0.100,
                tds_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                net_payable DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                basic_rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                overhead_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                landed_rate_per_kg DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lcl_co (company_id, calc_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 4. Daily Karcha & Kamai (Daily Income & Expense Cashbook)
            "CREATE TABLE IF NOT EXISTS erp_daily_cashbook (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                entry_date DATE NOT NULL,
                entry_type VARCHAR(15) NOT NULL DEFAULT 'Expense',
                category VARCHAR(80) NOT NULL DEFAULT 'General',
                party_or_title VARCHAR(180) NOT NULL,
                amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                payment_mode VARCHAR(40) NOT NULL DEFAULT 'Cash',
                ref_no VARCHAR(80) DEFAULT '',
                remarks VARCHAR(255) DEFAULT '',
                created_by VARCHAR(80) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_dcb_co_dt (company_id, entry_date, entry_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            // 5. CCTV / Gate Dispatch Photo Proof
            "CREATE TABLE IF NOT EXISTS erp_media_proofs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                module_type VARCHAR(30) NOT NULL DEFAULT 'dispatch',
                ref_id INT NOT NULL,
                photo_label VARCHAR(80) DEFAULT 'Loading Photo',
                file_path VARCHAR(255) NOT NULL,
                uploaded_by VARCHAR(80) DEFAULT '',
                uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_mp_ref (module_type, ref_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        );

        foreach ($ddls as $sql) {
            $this->db->query($sql);
        }
        return true;
    }

    public function get_incentive_rules($cid = 0)
    {
        $this->ensure_tables();
        $cid = $cid ?: $this->cid();
        $r = $this->db->get_where('erp_incentive_rules', array('company_id' => $cid))->row_array();
        if (empty($r)) {
            $this->db->insert('erp_incentive_rules', array('company_id' => $cid));
            $r = $this->db->get_where('erp_incentive_rules', array('company_id' => $cid))->row_array();
        }
        return $r ?: array(
            'rate_per_kg' => 0.50, 'scrap_free_pct' => 2.00, 'scrap_penalty_per_kg' => 5.00,
            'qc_pass_bonus_pct' => 98.00, 'qc_bonus_amt' => 1000.00, 'min_monthly_kg' => 500.00,
        );
    }

    /* ================= 1. OPERATOR SKILL MATRIX & INCENTIVE ================= */
    public function get_operator_incentive_report($from, $to, $cid = 0)
    {
        $this->ensure_tables();
        $cid = $cid ?: $this->cid();
        $rules = $this->get_incentive_rules($cid);

        $emps = $this->db->query("
            SELECT id, pay_code, CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,'')) AS full_name,
                   department_id, status
            FROM employee
            WHERE COALESCE(status,'Active') != 'Delete'
              AND LOWER(TRIM(COALESCE(username,''))) != 'admin'
              AND LOWER(TRIM(COALESCE(first_name,''))) != 'admin'
            ORDER BY first_name ASC, last_name ASC
        ")->result_array();

        $skills_raw = $this->db->get_where('erp_operator_skills', array('company_id' => $cid))->result_array();
        $skills = array();
        foreach ($skills_raw as $s) $skills[intval($s['emp_id'])] = $s;

        // Production output by operator
        $pmap = array();
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT operator_id, COUNT(*) AS shifts,
                       COALESCE(SUM(total_qty),0) AS output_kg,
                       COALESCE(SUM(scrap_qty),0) AS scrap_kg
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ? AND operator_id > 0
                GROUP BY operator_id
            ", array($from, $to))->result_array();
            foreach ($pr as $r) $pmap[intval($r['operator_id'])] = $r;
        }

        // QC Pass % linked via qc_log_test.operator1 (matching emp_id or name)
        $qmap = array();
        if ($this->db->table_exists('qc_test1') && $this->db->table_exists('qc_log_test')) {
            $qr = $this->db->query("
                SELECT L.operator1, COUNT(T.id) AS total_spools,
                       SUM(CASE WHEN UPPER(COALESCE(T.qc_decision,'PASS')) IN ('PASS','ACCEPT','OK') THEN 1 ELSE 0 END) AS pass_spools
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                WHERE L.entry_date BETWEEN ? AND ? AND COALESCE(L.operator1,'') != ''
                GROUP BY L.operator1
            ", array($from, $to))->result_array();
            foreach ($qr as $r) {
                $key = strtolower(trim((string)$r['operator1']));
                $qmap[$key] = $r;
            }
        }

        $rows = array();
        foreach ($emps as $e) {
            $eid = intval($e['id']);
            $nm  = trim((string)$e['full_name']) ?: ('Emp #' . $eid);
            $pr  = isset($pmap[$eid]) ? $pmap[$eid] : array('shifts' => 0, 'output_kg' => 0, 'scrap_kg' => 0);
            $sk  = isset($skills[$eid]) ? $skills[$eid] : array('skill_level' => 'B', 'machine_types' => '', 'winding_rating' => 3, 'stranding_rating' => 3, 'closing_rating' => 3, 'qc_awareness' => 3);

            $out_kg = round(floatval($pr['output_kg']), 2);
            $scr_kg = round(floatval($pr['scrap_kg']), 2);
            $scr_pct = ($out_kg + $scr_kg) > 0 ? round(($scr_kg / ($out_kg + $scr_kg)) * 100, 2) : 0.0;

            $qc_hit = isset($qmap[(string)$eid]) ? $qmap[(string)$eid] : (isset($qmap[strtolower($nm)]) ? $qmap[strtolower($nm)] : null);
            $qc_tot = $qc_hit ? intval($qc_hit['total_spools']) : 0;
            $qc_pas = $qc_hit ? intval($qc_hit['pass_spools']) : 0;
            $qc_pct = $qc_tot > 0 ? round(($qc_pas / $qc_tot) * 100, 1) : 100.0;

            // Calculate incentive
            $base_inc = ($out_kg >= floatval($rules['min_monthly_kg'])) ? round($out_kg * floatval($rules['rate_per_kg']), 2) : 0.0;
            $free_scr = ($out_kg + $scr_kg) * (floatval($rules['scrap_free_pct']) / 100.0);
            $excess_scr = max(0, $scr_kg - $free_scr);
            $scr_pen = round($excess_scr * floatval($rules['scrap_penalty_per_kg']), 2);
            $qc_bon = ($out_kg >= floatval($rules['min_monthly_kg']) && $qc_tot > 0 && $qc_pct >= floatval($rules['qc_pass_bonus_pct']))
                ? round(floatval($rules['qc_bonus_amt']), 2) : 0.0;
            $net_inc = max(0, round($base_inc - $scr_pen + $qc_bon, 2));

            $avg_skill = round((intval($sk['winding_rating']) + intval($sk['stranding_rating']) + intval($sk['closing_rating']) + intval($sk['qc_awareness'])) / 4.0, 1);

            $rows[] = array(
                'emp_id'           => $eid,
                'pay_code'         => $e['pay_code'],
                'name'             => $nm,
                'shifts'           => intval($pr['shifts']),
                'output_kg'        => $out_kg,
                'scrap_kg'         => $scr_kg,
                'scrap_pct'        => $scr_pct,
                'qc_total'         => $qc_tot,
                'qc_pass_pct'      => $qc_pct,
                'skill_level'      => $sk['skill_level'],
                'machine_types'    => $sk['machine_types'],
                'winding_rating'   => intval($sk['winding_rating']),
                'stranding_rating' => intval($sk['stranding_rating']),
                'closing_rating'   => intval($sk['closing_rating']),
                'qc_awareness'     => intval($sk['qc_awareness']),
                'avg_skill'        => $avg_skill,
                'base_inc'         => $base_inc,
                'scrap_penalty'    => $scr_pen,
                'qc_bonus'         => $qc_bon,
                'net_incentive'    => $net_inc,
            );
        }

        usort($rows, function($a, $b) {
            if ($b['output_kg'] != $a['output_kg']) return $b['output_kg'] <=> $a['output_kg'];
            return strcmp($a['name'], $b['name']);
        });
        return array('rows' => $rows, 'rules' => $rules);
    }

    /* ================= 2. SCRAP PARETO & RECOVERY ================= */
    public function get_scrap_pareto($from, $to, $cid = 0)
    {
        $this->ensure_tables();
        $cid = $cid ?: $this->cid();

        $reasons = array();
        $grades = array();
        $tot_scrap_kg = 0.0;
        $tot_est_loss = 0.0;

        if ($this->db->table_exists('scrap_entry')) {
            $sr = $this->db->query("
                SELECT COALESCE(NULLIF(TRIM(scrap_category),''), 'Unspecified') AS reason,
                       COALESCE(NULLIF(TRIM(material_type),''), 'GI') AS mat,
                       COALESCE(NULLIF(TRIM(grade),''), 'Other') AS grade,
                       COALESCE(SUM(total_scrap),0) AS kg,
                       COALESCE(SUM(est_value),0) AS val
                FROM scrap_entry
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY reason, mat, grade
            ", array($from, $to))->result_array();
            foreach ($sr as $r) {
                $kg = floatval($r['kg']);
                $val = floatval($r['val']);
                $tot_scrap_kg += $kg;
                $tot_est_loss += $val;
                $rk = $r['reason'];
                if (!isset($reasons[$rk])) $reasons[$rk] = array('reason' => $rk, 'kg' => 0.0, 'est_val' => 0.0);
                $reasons[$rk]['kg'] += $kg;
                $reasons[$rk]['est_val'] += $val;

                $gk = strtoupper($r['mat']) . ' ' . $r['grade'];
                if (!isset($grades[$gk])) $grades[$gk] = array('grade' => $gk, 'kg' => 0.0, 'est_val' => 0.0);
                $grades[$gk]['kg'] += $kg;
                $grades[$gk]['est_val'] += $val;
            }
        }

        // Also capture production_entry.scrap_qty if not already logged separately
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT COALESCE(NULLIF(TRIM(down_reason),''), 'Production Process Loss') AS reason,
                       COALESCE(SUM(scrap_qty),0) AS kg
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ? AND scrap_qty > 0
                GROUP BY reason
            ", array($from, $to))->result_array();
            foreach ($pr as $r) {
                $kg = floatval($r['kg']);
                if ($kg <= 0) continue;
                $rk = $r['reason'] . ' (Floor)';
                $tot_scrap_kg += $kg;
                if (!isset($reasons[$rk])) $reasons[$rk] = array('reason' => $rk, 'kg' => 0.0, 'est_val' => 0.0);
                $reasons[$rk]['kg'] += $kg;
            }
        }

        $reason_list = array_values($reasons);
        usort($reason_list, function($a, $b) { return $b['kg'] <=> $a['kg']; });
        $cum = 0.0;
        foreach ($reason_list as &$rl) {
            $rl['pct'] = $tot_scrap_kg > 0 ? round(($rl['kg'] / $tot_scrap_kg) * 100, 1) : 0;
            $cum += $rl['pct'];
            $rl['cum_pct'] = min(100, round($cum, 1));
        }
        unset($rl);

        $grade_list = array_values($grades);
        usort($grade_list, function($a, $b) { return $b['kg'] <=> $a['kg']; });

        $recoveries = $this->db->query("SELECT * FROM erp_scrap_recoveries WHERE company_id = ? AND sale_date BETWEEN ? AND ? ORDER BY sale_date DESC, id DESC", array($cid, $from, $to))->result_array();
        $rec_kg = 0.0; $rec_amt = 0.0;
        foreach ($recoveries as $rc) { $rec_kg += floatval($rc['qty_kg']); $rec_amt += floatval($rc['total_amount']); }

        return array(
            'tot_scrap_kg' => round($tot_scrap_kg, 2),
            'tot_est_loss' => round($tot_est_loss, 2),
            'rec_kg'       => round($rec_kg, 2),
            'rec_amt'      => round($rec_amt, 2),
            'net_scrap_kg' => round(max(0, $tot_scrap_kg - $rec_kg), 2),
            'reasons'      => $reason_list,
            'grades'       => $grade_list,
            'recoveries'   => $recoveries,
        );
    }

    /* ================= 3. RAW WIRE PRICE TREND & VARIANCE ================= */
    public function get_wire_price_trends($cid = 0)
    {
        $this->ensure_tables();
        $cid = $cid ?: $this->cid();

        $rows = array();
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product')) {
            $rows = $this->db->query("
                SELECT D.product_id, P.name AS product_name, P.size,
                       DATE_FORMAT(D.invoice_date, '%Y-%m') AS ym,
                       AVG(CAST(D.price AS DECIMAL(12,2))) AS avg_rate,
                       MAX(CAST(D.price AS DECIMAL(12,2))) AS max_rate,
                       MIN(CAST(D.price AS DECIMAL(12,2))) AS min_rate,
                       SUM(CAST(D.net AS DECIMAL(12,2))) AS total_kg
                FROM product_invoice_entry_details D
                INNER JOIN product P ON P.product_id = D.product_id
                WHERE D.invoice_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                  AND CAST(D.price AS DECIMAL(12,2)) > 0
                GROUP BY D.product_id, ym
                ORDER BY ym ASC, P.name ASC
            ")->result_array();
        }

        // Latest purchase vs historical average variance alerts
        $alerts = array();
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product')) {
            $vr = $this->db->query("
                SELECT D.product_id, P.name AS product_name,
                       AVG(CAST(D.price AS DECIMAL(12,2))) AS avg_rate,
                       COUNT(*) AS bill_cnt,
                       (SELECT CAST(D2.price AS DECIMAL(12,2)) FROM product_invoice_entry_details D2 WHERE D2.product_id = D.product_id AND CAST(D2.price AS DECIMAL(12,2)) > 0 ORDER BY D2.invoice_date DESC, D2.details_id DESC LIMIT 1) AS latest_rate,
                       (SELECT D3.invoice_date FROM product_invoice_entry_details D3 WHERE D3.product_id = D.product_id AND CAST(D3.price AS DECIMAL(12,2)) > 0 ORDER BY D3.invoice_date DESC, D3.details_id DESC LIMIT 1) AS latest_date
                FROM product_invoice_entry_details D
                INNER JOIN product P ON P.product_id = D.product_id
                WHERE CAST(D.price AS DECIMAL(12,2)) > 0
                GROUP BY D.product_id
                ORDER BY latest_date DESC
                LIMIT 25
            ")->result_array();
            foreach ($vr as $v) {
                $avg = floatval($v['avg_rate']);
                $lat = floatval($v['latest_rate']);
                $diff = round($lat - $avg, 2);
                $pct = $avg > 0 ? round(($diff / $avg) * 100, 1) : 0;
                $alerts[] = array(
                    'product_id'   => intval($v['product_id']),
                    'product_name' => $v['product_name'],
                    'avg_rate'     => round($avg, 2),
                    'latest_rate'  => round($lat, 2),
                    'latest_date'  => $v['latest_date'],
                    'diff'         => $diff,
                    'diff_pct'     => $pct,
                    'bill_cnt'     => intval($v['bill_cnt']),
                    'is_spike'     => ($pct >= 3.0),
                );
            }
        }

        // Recent purchase bills for Landed Cost Calculator dropdown
        $bills = array();
        if ($this->db->table_exists('product_invoice_entry')) {
            $bills = $this->db->query("
                SELECT I.product_invoice_entry_id AS id, I.invoice_no, I.invoice_date,
                       COALESCE(S.name,'Supplier') AS supplier_name,
                       COALESCE(I.total,0) AS basic_amt, COALESCE(I.ffc_charge,0) AS freight_amt,
                       COALESCE(I.amount_weight_sum,0) AS total_kg
                FROM product_invoice_entry I
                LEFT JOIN supplier S ON S.id = I.supplier_id
                WHERE COALESCE(I.status,'') != 'Delete'
                ORDER BY I.product_invoice_entry_id DESC LIMIT 30
            ")->result_array();
        }

        $landed_logs = $this->db->query("SELECT * FROM erp_landed_cost_log WHERE company_id = ? ORDER BY id DESC LIMIT 30", array($cid))->result_array();

        return array(
            'monthly_rows' => $rows,
            'alerts'       => $alerts,
            'bills'        => $bills,
            'landed_logs'  => $landed_logs,
        );
    }

    /* ================= 4. CASH FLOW FORECAST (30 DAYS) & DAILY KARCHA/KAMAI ================= */
    public function get_cashflow_and_daily($from, $to, $cid = 0)
    {
        $this->ensure_tables();
        $cid = $cid ?: $this->cid();

        // Daily Karcha & Kamai entries
        $entries = $this->db->query("
            SELECT * FROM erp_daily_cashbook
            WHERE company_id = ? AND entry_date BETWEEN ? AND ?
            ORDER BY entry_date DESC, id DESC
        ", array($cid, $from, $to))->result_array();

        $kamai_tot = 0.0; $karcha_tot = 0.0;
        $today_kamai = 0.0; $today_karcha = 0.0;
        $today = date('Y-m-d');
        $by_cat = array();
        $by_day = array();

        foreach ($entries as $e) {
            $amt = floatval($e['amount']);
            $dt  = $e['entry_date'];
            if (!isset($by_day[$dt])) $by_day[$dt] = array('kamai' => 0.0, 'karcha' => 0.0);
            if (strcasecmp($e['entry_type'], 'Income') === 0) {
                $kamai_tot += $amt;
                $by_day[$dt]['kamai'] += $amt;
                if ($dt === $today) $today_kamai += $amt;
            } else {
                $karcha_tot += $amt;
                $by_day[$dt]['karcha'] += $amt;
                if ($dt === $today) $today_karcha += $amt;
                $ck = $e['category'] ?: 'General';
                $by_cat[$ck] = ($by_cat[$ck] ?? 0) + $amt;
            }
        }
        ksort($by_day);
        arsort($by_cat);

        // 30-day Cash Flow Projection (AR Inflows vs AP Outflows + Fixed overheads estimate)
        $ar_30 = 0.0; $ap_30 = 0.0; $energy_est = 0.0; $sal_est = 0.0;
        if ($this->db->table_exists('dispatch')) {
            $ar = $this->db->query("SELECT COALESCE(SUM(grandtotal2),0) AS tot FROM dispatch WHERE COALESCE(is_it_cancel,0)=0 AND DATE(entry_date) >= DATE_SUB(CURDATE(), INTERVAL 45 DAY)")->row_array();
            $ar_30 = round(floatval($ar['tot'] ?? 0) * 0.85, 0);
        }
        if ($this->db->table_exists('product_invoice_entry')) {
            $ap = $this->db->query("SELECT COALESCE(SUM(grandtotal),0) AS tot FROM product_invoice_entry WHERE COALESCE(status,'')!='Delete' AND DATE(invoice_date) >= DATE_SUB(CURDATE(), INTERVAL 45 DAY)")->row_array();
            $ap_30 = round(floatval($ap['tot'] ?? 0) * 0.85, 0);
        }
        if ($this->db->table_exists('energy_gate_reading')) {
            $en = $this->db->query("SELECT COALESCE(SUM(total_cost),0) AS tot FROM energy_gate_reading WHERE reading_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->row_array();
            $energy_est = round(floatval($en['tot'] ?? 0), 0);
        }
        if ($this->db->table_exists('payroll_salary_sheet')) {
            $sl = $this->db->query("SELECT COALESCE(SUM(net_pay_salary),0) AS tot FROM payroll_salary_sheet ORDER BY id DESC LIMIT 50")->row_array();
            $sal_est = round(floatval($sl['tot'] ?? 0), 0);
        }

        // Daily cash curve for next 30 days
        $forecast = array();
        $run_bal = $kamai_tot - $karcha_tot;
        $daily_in = round($ar_30 / 30.0, 0);
        $daily_out = round(($ap_30 + $energy_est + $sal_est) / 30.0, 0);
        for ($i = 1; $i <= 30; $i++) {
            $fdt = date('d M', strtotime("+{$i} days"));
            $run_bal += ($daily_in - $daily_out);
            $forecast[] = array('day' => $fdt, 'inflow' => $daily_in, 'outflow' => $daily_out, 'balance' => round($run_bal, 0));
        }

        return array(
            'entries'      => $entries,
            'kamai_tot'    => round($kamai_tot, 2),
            'karcha_tot'   => round($karcha_tot, 2),
            'net_tot'      => round($kamai_tot - $karcha_tot, 2),
            'today_kamai'  => round($today_kamai, 2),
            'today_karcha' => round($today_karcha, 2),
            'by_cat'       => $by_cat,
            'by_day'       => $by_day,
            'ar_30'        => $ar_30,
            'ap_30'        => $ap_30,
            'energy_est'   => $energy_est,
            'sal_est'      => $sal_est,
            'net_30_est'   => round($ar_30 - $ap_30 - $energy_est - $sal_est, 0),
            'forecast'     => $forecast,
        );
    }

    /* ================= 5. APPROVAL WORKFLOW MATRIX ================= */
    public function get_pending_approvals()
    {
        $pos = array();
        if ($this->db->table_exists('po_entry')) {
            $pos = $this->db->query("
                SELECT po_id, po_no, po_date, s_name, grandtotal, stage, payment_terms, remarks
                FROM po_entry
                WHERE stage IN (1, 2) AND COALESCE(status,'') != 'Delete'
                ORDER BY po_id DESC LIMIT 30
            ")->result_array();
        }
        $advances = array();
        if ($this->db->table_exists('emp_advance')) {
            $advances = $this->db->query("
                SELECT A.*, CONCAT(COALESCE(E.first_name,''),' ',COALESCE(E.last_name,'')) AS emp_name
                FROM emp_advance A
                LEFT JOIN employee E ON (E.pay_code = A.emp_code OR CAST(E.id AS CHAR) = A.emp_code)
                WHERE COALESCE(A.status,'') IN ('', 'Pending')
                ORDER BY A.id DESC LIMIT 30
            ")->result_array();
        }
        $leaves = array();
        if ($this->db->table_exists('emp_leave')) {
            $leaves = $this->db->query("
                SELECT L.*, CONCAT(COALESCE(E.first_name,''),' ',COALESCE(E.last_name,'')) AS emp_name
                FROM emp_leave L
                LEFT JOIN employee E ON (E.pay_code = L.emp_code OR CAST(E.id AS CHAR) = L.emp_code)
                WHERE COALESCE(L.status,'') IN ('', 'Pending')
                ORDER BY L.id DESC LIMIT 30
            ")->result_array();
        }
        return array('pos' => $pos, 'advances' => $advances, 'leaves' => $leaves);
    }

    public function apply_approval_action($type, $id, $decision, $actor = 'Owner')
    {
        $id = intval($id);
        $is_ok = ($decision === 'approve');
        $today = date('Y-m-d');
        $now   = date('Y-m-d H:i:s');

        if ($type === 'po' && $id > 0) {
            // Metalcore Rule: Approving PO ALWAYS bypasses stage 11 directly to stage 4!
            if ($is_ok) {
                $this->db->where('po_id', $id)->update('po_entry', array(
                    'stage'        => '4',
                    'aproved_by'   => $actor,
                    'aproved_date' => $today,
                    'update_date'  => $now,
                ));
                return array('ok' => true, 'summary' => "PO #{$id} Approved (Stage 4 — Direct Approved) by {$actor}");
            } else {
                $this->db->where('po_id', $id)->update('po_entry', array(
                    'stage'       => '3',
                    'reject_by'   => $actor,
                    'reject_date' => $today,
                    'update_date' => $now,
                ));
                return array('ok' => true, 'summary' => "PO #{$id} Rejected (Stage 3) by {$actor}");
            }
        }

        if ($type === 'advance' && $id > 0) {
            $row = $this->db->get_where('emp_advance', array('id' => $id))->row_array();
            if (!$row) return array('ok' => false, 'error' => 'Advance request not found.');
            $this->db->where('id', $id)->update('emp_advance', array(
                'status'         => $is_ok ? 'Approve' : 'Reject',
                'approve_amount' => $is_ok ? (floatval($row['approve_amount']) > 0 ? $row['approve_amount'] : $row['ask_amount']) : 0,
                'update_by'      => $actor,
                'update_date'    => $now,
            ));
            return array('ok' => true, 'summary' => "Advance #{$id} (₹{$row['ask_amount']}) " . ($is_ok ? 'Approved' : 'Rejected') . " by {$actor}");
        }

        if ($type === 'leave' && $id > 0) {
            $row = $this->db->get_where('emp_leave', array('id' => $id))->row_array();
            if (!$row) return array('ok' => false, 'error' => 'Leave request not found.');
            $this->db->where('id', $id)->update('emp_leave', array(
                'status'      => $is_ok ? 'Approve' : 'Reject',
                'stage'       => $is_ok ? '2' : '3',
                'update_by'   => $actor,
                'update_date' => $now,
            ));
            return array('ok' => true, 'summary' => "Leave #{$id} ({$row['ask_total_days']}d) " . ($is_ok ? 'Approved' : 'Rejected') . " by {$actor}");
        }

        return array('ok' => false, 'error' => 'Unknown approval type.');
    }

    public function send_approval_to_telegram($type, $id, $cid = 1)
    {
        $this->load->model('Telegrammodel');
        $token = $this->Telegrammodel->get_token($cid);
        if ($token === '') return array('ok' => false, 'error' => 'Telegram Bot Token not configured.');

        $chat_ids = array();
        if ($this->db->table_exists('ai_telegram_chats')) {
            $rows = $this->db->query("SELECT DISTINCT chat_id FROM ai_telegram_chats WHERE company_id = ? AND is_active = 1 AND chat_id != ''", array($cid))->result_array();
            foreach ($rows as $r) $chat_ids[] = $r['chat_id'];
        }
        if (empty($chat_ids)) return array('ok' => false, 'error' => 'No active Telegram chat linked yet. Send /start to your bot first.');

        $text = '';
        $id = intval($id);
        if ($type === 'po') {
            $r = $this->db->get_where('po_entry', array('po_id' => $id))->row_array();
            if (!$r) return array('ok' => false, 'error' => 'PO not found.');
            $text = "📝 <b>PO Approval Request</b>\n"
                  . "PO No: <b>#" . htmlspecialchars($r['po_no']) . "</b> (" . htmlspecialchars($r['po_date']) . ")\n"
                  . "Supplier: <b>" . htmlspecialchars($r['s_name']) . "</b>\n"
                  . "Amount: <b>₹" . number_format(floatval($r['grandtotal']), 2) . "</b>\n"
                  . "Terms: " . htmlspecialchars($r['payment_terms'] ?: '-');
        } elseif ($type === 'advance') {
            $r = $this->db->get_where('emp_advance', array('id' => $id))->row_array();
            if (!$r) return array('ok' => false, 'error' => 'Advance not found.');
            $text = "💰 <b>Employee Advance Approval</b>\n"
                  . "Emp Code: <b>" . htmlspecialchars($r['emp_code']) . "</b>\n"
                  . "Amount: <b>₹" . number_format(floatval($r['ask_amount']), 2) . "</b>\n"
                  . "Reason: " . htmlspecialchars($r['reason_for'] ?: '-');
        } elseif ($type === 'leave') {
            $r = $this->db->get_where('emp_leave', array('id' => $id))->row_array();
            if (!$r) return array('ok' => false, 'error' => 'Leave not found.');
            $text = "📅 <b>Employee Leave Approval</b>\n"
                  . "Emp Code: <b>" . htmlspecialchars($r['emp_code']) . "</b>\n"
                  . "Days: <b>" . htmlspecialchars($r['ask_total_days']) . "</b> (" . htmlspecialchars($r['ask_from_date']) . " to " . htmlspecialchars($r['ask_to_date']) . ")\n"
                  . "Reason: " . htmlspecialchars($r['reason_for'] ?: $r['reason'] ?: '-');
        } else {
            return array('ok' => false, 'error' => 'Invalid approval type.');
        }

        $kb = array(
            'inline_keyboard' => array(
                array(
                    array('text' => '✅ Approve Now', 'callback_data' => "apv_ok:{$type}:{$id}"),
                    array('text' => '❌ Reject', 'callback_data' => "apv_no:{$type}:{$id}"),
                ),
            ),
        );
        $sent = 0;
        foreach ($chat_ids as $chat_id) {
            $res = $this->Telegrammodel->tg_request($token, 'sendMessage', array(
                'chat_id'      => $chat_id,
                'text'         => $text,
                'parse_mode'   => 'HTML',
                'reply_markup' => $kb,
            ));
            if (!empty($res['ok'])) $sent++;
        }
        return array('ok' => $sent > 0, 'sent' => $sent, 'error' => $sent > 0 ? '' : 'Telegram send failed.');
    }
}
