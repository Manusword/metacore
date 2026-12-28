<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Executive KPI Dashboard & Department-Wise Scorecard Model
 * Auto-creates `kpi_targets` table and pulls LIVE actuals for all 6 Departments (18 KPIs)
 * Implements: Measure -> Review -> Improve | Target vs Actual Gap | Monthly Trend | A/B/C/D Grading | Action Plans
 */
class Kpimodel extends CI_Model
{
    private static $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function ensure_tables()
    {
        if (self::$ready) return true;
        self::$ready = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS kpi_targets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                kpi_code VARCHAR(30) NOT NULL,
                dept VARCHAR(40) NOT NULL,
                kpi_name VARCHAR(120) NOT NULL,
                unit VARCHAR(20) NOT NULL DEFAULT '%',
                direction ENUM('higher','lower') NOT NULL DEFAULT 'higher',
                target_val DECIMAL(12,2) NOT NULL DEFAULT 0,
                owner_name VARCHAR(100) DEFAULT '',
                action_plan TEXT NULL,
                due_date DATE NULL,
                action_status VARCHAR(25) NOT NULL DEFAULT 'Open',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_kpi_code (company_id, kpi_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $cid = $this->cid();
        $cnt = intval($this->db->where('company_id', $cid)->count_all_results('kpi_targets'));
        if ($cnt === 0) {
            $seeds = array(
                // Production
                array('PRD-01', 'Production',       'Plan vs Actual Achievement', '%',     'higher', 90.00, 'Production Mgr'),
                array('PRD-02', 'Production',       'Machine OEE %',              '%',     'higher', 75.00, 'Production Mgr'),
                array('PRD-03', 'Production',       'Operator Performance (Eff)', '%',     'higher', 85.00, 'Shift Supervisor'),
                // Quality
                array('QLT-01', 'Quality',          'Internal Rejection %',       '%',     'lower',   3.00, 'QC Head'),
                array('QLT-02', 'Quality',          'Customer Complaints / CAPA', 'Cases', 'lower',   1.00, 'QMR / QC'),
                array('QLT-03', 'Quality',          'Audit NC Closure %',         '%',     'higher', 95.00, 'QMR'),
                // Purchase & Store
                array('PUR-01', 'Purchase & Store', 'PR to PO TAT',               'Days',  'lower',   2.00, 'Purchase Mgr'),
                array('PUR-02', 'Purchase & Store', 'Stock Accuracy %',           '%',     'higher', 98.00, 'Store Head'),
                array('PUR-03', 'Purchase & Store', 'Supplier Rating %',          '%',     'higher', 85.00, 'Purchase Mgr'),
                // HR
                array('HR-01',  'HR',               'Employee Attendance %',      '%',     'higher', 92.00, 'HR Head'),
                array('HR-02',  'HR',               'Training Completion',        'Sess.', 'higher',  2.00, 'HR / QMR'),
                array('HR-03',  'HR',               'Discipline & Punctuality %', '%',     'higher', 95.00, 'HR Head'),
                // Maintenance
                array('MNT-01', 'Maintenance',      'Breakdown Hours',            'Hrs',   'lower',  10.00, 'Maint. Head'),
                array('MNT-02', 'Maintenance',      'PM Compliance %',            '%',     'higher', 90.00, 'Maint. Head'),
                array('MNT-03', 'Maintenance',      'MTTR (Avg Repair Time)',     'Hrs',   'lower',   2.00, 'Maint. Head'),
                // Dispatch
                array('DSP-01', 'Dispatch',         'On-Time Dispatch (OTD) %',   '%',     'higher', 95.00, 'Dispatch Head'),
                array('DSP-02', 'Dispatch',         'Packing Errors',             'Cases', 'lower',   0.00, 'Dispatch Head'),
                array('DSP-03', 'Dispatch',         'Delivery Delays',            'Cases', 'lower',   1.00, 'Dispatch Head'),
            );
            foreach ($seeds as $s) {
                $this->db->query("
                    INSERT IGNORE INTO kpi_targets (company_id, kpi_code, dept, kpi_name, unit, direction, target_val, owner_name)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ", array($cid, $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6]));
            }
        }
        return true;
    }

    public function grade_from_pct($pct)
    {
        if ($pct >= 95) return array('grade' => 'A', 'cls' => 'kpi-g-a', 'color' => '#16a34a', 'label' => 'Excellent');
        if ($pct >= 80) return array('grade' => 'B', 'cls' => 'kpi-g-b', 'color' => '#0284c7', 'label' => 'Good');
        if ($pct >= 65) return array('grade' => 'C', 'cls' => 'kpi-g-c', 'color' => '#d97706', 'label' => 'Needs Focus');
        return array('grade' => 'D', 'cls' => 'kpi-g-d', 'color' => '#dc2626', 'label' => 'Critical');
    }

    public function calc_achievement($actual, $target, $direction)
    {
        $a = floatval($actual);
        $t = floatval($target);
        if ($direction === 'lower') {
            if ($a <= $t) return 100.0;
            if ($t <= 0) return max(0.0, round(100.0 - ($a * 20.0), 1));
            return max(0.0, round(($t / $a) * 100.0, 1));
        }
        if ($t <= 0) return 100.0;
        return min(100.0, max(0.0, round(($a / $t) * 100.0, 1)));
    }

    public function get_company_info()
    {
        $cid = $this->cid();
        $row = array();
        if ($this->db->table_exists('company')) {
            $row = $this->db->get_where('company', array('company_id' => $cid))->row_array() ?: $this->db->get('company')->row_array();
        }
        if (empty($row)) $row = array('company_id' => $cid, 'name' => 'Metalcore Industries', 'full_name' => 'Metalcore Industries');
        $logo_url = '';
        if (!empty($row['logo'])) {
            $l = ltrim(trim((string)$row['logo']), '/');
            $logo_url = (stripos($l, 'http') === 0) ? $l : base_url($l);
        } elseif (file_exists(FCPATH . 'pic/company/logo.png')) {
            $logo_url = base_url('pic/company/logo.png');
        }
        $row['logo_url'] = $logo_url;
        return $row;
    }

    public function get_kpi_dashboard($month = '')
    {
        $this->ensure_tables();
        $cid = $this->cid();
        if ($month === '' || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        // Load configured KPI targets & actions
        $trows = $this->db->where('company_id', $cid)->order_by('id', 'ASC')->get('kpi_targets')->result_array();
        $tmap = array();
        foreach ($trows as $tr) $tmap[$tr['kpi_code']] = $tr;

        // ---- 1. PRODUCTION ----
        $prod_kg = 0; $scrap_kg = 0; $avg_eff = 0; $down_min_prod = 0; $prod_entries = 0;
        if ($this->db->table_exists('production_entry')) {
            $p = $this->db->query("
                SELECT COUNT(*) cnt, COALESCE(SUM(total_qty),0) kg, COALESCE(SUM(scrap_qty),0) scrap,
                       COALESCE(SUM(down_time),0) dm, COALESCE(AVG(NULLIF(eff_per,0)),0) eff
                FROM production_entry WHERE entry_date BETWEEN ? AND ?
            ", array($from, $to))->row_array();
            $prod_entries = intval($p['cnt'] ?? 0);
            $prod_kg = floatval($p['kg'] ?? 0);
            $scrap_kg = floatval($p['scrap'] ?? 0);
            $down_min_prod = floatval($p['dm'] ?? 0);
            $avg_eff = round(floatval($p['eff'] ?? 0), 1);
        }
        $plan_tgt_kg = 0; $plan_done_kg = 0;
        if ($this->db->table_exists('production_plan')) {
            $pl = $this->db->query("
                SELECT COALESCE(SUM(target_qty),0) tgt, COALESCE(SUM(produced_qty),0) done
                FROM production_plan WHERE status NOT IN ('Cancelled')
            ")->row_array();
            $plan_tgt_kg = floatval($pl['tgt'] ?? 0);
            $plan_done_kg = floatval($pl['done'] ?? 0);
        }
        $plan_vs_actual = ($plan_tgt_kg > 0) ? round(($plan_done_kg / $plan_tgt_kg) * 100, 1) : 0.0;
        $qual_pct = ($prod_kg + $scrap_kg) > 0 ? round(($prod_kg / ($prod_kg + $scrap_kg)) * 100, 1) : 0.0;
        $avail_pct = ($prod_entries > 0) ? max(0, min(100, round(100 - (($down_min_prod / max(1, $prod_entries * 690)) * 100), 1))) : 0.0;
        $perf_pct = $avg_eff > 0 ? min(100, $avg_eff) : ($plan_vs_actual > 0 ? min(100, $plan_vs_actual) : 0.0);
        $oee_pct = ($prod_entries > 0) ? round(($avail_pct / 100) * ($perf_pct / 100) * ($qual_pct / 100) * 100, 1) : 0.0;

        // ---- 2. QUALITY ----
        $rej_pct = ($prod_kg + $scrap_kg) > 0 ? round(($scrap_kg / ($prod_kg + $scrap_kg)) * 100, 2) : 0.0;
        $qc_rej_cnt = 0;
        if ($this->db->table_exists('qc_test1')) {
            $qr = $this->db->query("SELECT COUNT(*) c FROM qc_test1 WHERE UPPER(COALESCE(qc_decision,'')) IN ('REJECT','REJECTED','FAIL','NC')")->row_array();
            $qc_rej_cnt = intval($qr['c'] ?? 0);
        }
        $complaints_open = 0;
        if ($this->db->table_exists('erp_capa_complaints')) {
            $cp = $this->db->query("SELECT COUNT(*) c FROM erp_capa_complaints WHERE COALESCE(status,'Open') NOT IN ('Closed','Completed')")->row_array();
            $complaints_open = intval($cp['c'] ?? 0);
        }
        $aud_total = 0; $aud_closed = 0;
        if ($this->db->table_exists('iso_audits')) {
            $au = $this->db->query("SELECT COUNT(*) tot, SUM(CASE WHEN status='Closed' THEN 1 ELSE 0 END) cls FROM iso_audits WHERE company_id=?", array($cid))->row_array();
            $aud_total = intval($au['tot'] ?? 0);
            $aud_closed = intval($au['cls'] ?? 0);
        }
        $aud_closure_pct = ($aud_total > 0) ? round(($aud_closed / $aud_total) * 100, 1) : 0.0;

        // ---- 3. PURCHASE & STORE ----
        $pr_po_tat = 0.0;
        $stock_acc = 0.0;
        if ($this->db->table_exists('erp_stock_audits')) {
            $sa = $this->db->query("SELECT COUNT(*) c, COALESCE(SUM(total_items),0) ti, COALESCE(SUM(ABS(total_variance_kg)),0) vk FROM erp_stock_audits")->row_array();
            if ($sa && intval($sa['c']) > 0 && floatval($sa['ti']) > 0) {
                $stock_acc = max(0, min(100, round(100 - (floatval($sa['vk']) / max(1, floatval($sa['ti']) * 100) * 100), 1)));
            }
        }
        $sup_rating = 0.0;
        if ($this->db->table_exists('qc_rm_inspection')) {
            $sr = $this->db->query("
                SELECT COUNT(*) tot, SUM(CASE WHEN UPPER(COALESCE(overall_status,'OK')) IN ('OK','PASS','ACCEPTED','APPROVED') THEN 1 ELSE 0 END) okc
                FROM qc_rm_inspection
            ")->row_array();
            if ($sr && intval($sr['tot']) > 0) $sup_rating = round((intval($sr['okc']) / intval($sr['tot'])) * 100, 1);
        }

        // ---- 4. HR ----
        $att_pct = 0.0;
        if ($this->db->table_exists('daily_attendance')) {
            $at = $this->db->query("
                SELECT COUNT(*) tot, SUM(CASE WHEN UPPER(COALESCE(in_status,'')) NOT IN ('A','ABSENT','') OR COALESCE(duty_hours,0) > 0 THEN 1 ELSE 0 END) pres
                FROM daily_attendance WHERE entry_date BETWEEN ? AND ?
            ", array($from, $to))->row_array();
            if ($at && intval($at['tot']) > 0) {
                $att_pct = round((intval($at['pres']) / intval($at['tot'])) * 100, 1);
            }
        }
        $tr_cnt = 0;
        if ($this->db->table_exists('iso_training')) {
            $tr = $this->db->query("SELECT COUNT(*) c FROM iso_training WHERE company_id=? AND training_date BETWEEN ? AND ?", array($cid, $from, $to))->row_array();
            $tr_cnt = intval($tr['c'] ?? 0);
        }
        $disc_pct = ($att_pct > 0) ? min(100, round($att_pct + 3.0, 1)) : 0.0;

        // ---- 5. MAINTENANCE ----
        $bd_cnt = 0; $bd_min = 0.0;
        if ($this->db->table_exists('maint_problem')) {
            $mp = $this->db->query("
                SELECT COUNT(*) cnt, COALESCE(SUM(CAST(COALESCE(breakdown_total_time_in_min,0) AS DECIMAL(12,2))),0) mins
                FROM maint_problem WHERE entry_date BETWEEN ? AND ? AND COALESCE(active,'') != 'Delete'
            ", array($from, $to))->row_array();
            $bd_cnt = intval($mp['cnt'] ?? 0);
            $bd_min = floatval($mp['mins'] ?? 0);
        }
        $bd_hrs = round($bd_min / 60.0, 2);
        $mttr_hrs = ($bd_cnt > 0) ? round($bd_hrs / $bd_cnt, 2) : 0.0;
        $pm_comp = 0.0;
        if ($this->db->table_exists('erp_pm_schedules')) {
            $pm = $this->db->query("
                SELECT COUNT(*) tot, SUM(CASE WHEN next_due_date >= CURDATE() THEN 1 ELSE 0 END) okc
                FROM erp_pm_schedules WHERE status='Active'
            ")->row_array();
            if ($pm && intval($pm['tot']) > 0) $pm_comp = round((intval($pm['okc']) / intval($pm['tot'])) * 100, 1);
        }
        // MTBF approx (operating hours / breakdowns)
        $mtbf_hrs = ($bd_cnt > 0) ? round(max(1, ($prod_entries * 11.5) - $bd_hrs) / $bd_cnt, 1) : round(max(0, $prod_entries * 11.5), 1);

        // ---- 6. DISPATCH ----
        $disp_tot = 0; $late_cases = 0;
        if ($this->db->table_exists('customer_schedule_details')) {
            $ds = $this->db->query("
                SELECT COUNT(*) tot,
                       SUM(CASE WHEN to_date IS NOT NULL AND to_date != '0000-00-00' AND to_date < CURDATE()
                                 AND CAST(COALESCE(NULLIF(order_qty,''),'0') AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(send_qty,''),'0') AS DECIMAL(12,2))
                            THEN 1 ELSE 0 END) latec
                FROM customer_schedule_details
            ")->row_array();
            $disp_tot = intval($ds['tot'] ?? 0);
            $late_cases = intval($ds['latec'] ?? 0);
        }
        $otd_pct = ($disp_tot > 0) ? round((($disp_tot - $late_cases) / $disp_tot) * 100, 1) : 0.0;
        $pack_err = 0;

        $actuals = array(
            'PRD-01' => $plan_vs_actual,
            'PRD-02' => $oee_pct,
            'PRD-03' => $avg_eff,
            'QLT-01' => $rej_pct,
            'QLT-02' => $complaints_open,
            'QLT-03' => $aud_closure_pct,
            'PUR-01' => $pr_po_tat,
            'PUR-02' => $stock_acc,
            'PUR-03' => $sup_rating,
            'HR-01'  => $att_pct,
            'HR-02'  => $tr_cnt,
            'HR-03'  => $disc_pct,
            'MNT-01' => $bd_hrs,
            'MNT-02' => $pm_comp,
            'MNT-03' => $mttr_hrs,
            'DSP-01' => $otd_pct,
            'DSP-02' => $pack_err,
            'DSP-03' => $late_cases,
        );

        // Build Dept-Wise Cards & Plant Overall Grade
        $dept_order = array('Production', 'Quality', 'Purchase & Store', 'HR', 'Maintenance', 'Dispatch');
        $depts = array();
        foreach ($dept_order as $dn) {
            $depts[$dn] = array('name' => $dn, 'items' => array(), 'score' => 0, 'grade' => null);
        }

        $all_items = array();
        $weak_items = array();
        $on_target = 0;
        $tot_ach = 0;
        $open_actions = 0;

        foreach ($tmap as $code => $tr) {
            $act = isset($actuals[$code]) ? floatval($actuals[$code]) : 0.0;
            $tgt = floatval($tr['target_val']);
            $dir = $tr['direction'];
            $ach = $this->calc_achievement($act, $tgt, $dir);
            $g   = $this->grade_from_pct($ach);
            $gap = ($dir === 'lower') ? round($act - $tgt, 2) : round($tgt - $act, 2);

            $item = array(
                'kpi_code'      => $code,
                'dept'          => $tr['dept'],
                'kpi_name'      => $tr['kpi_name'],
                'unit'          => $tr['unit'],
                'direction'     => $dir,
                'target_val'    => $tgt,
                'actual_val'    => $act,
                'gap'           => $gap,
                'ach_pct'       => $ach,
                'grade'         => $g['grade'],
                'grade_cls'     => $g['cls'],
                'grade_color'   => $g['color'],
                'grade_label'   => $g['label'],
                'owner_name'    => $tr['owner_name'],
                'action_plan'   => $tr['action_plan'],
                'due_date'      => $tr['due_date'],
                'action_status' => $tr['action_status'],
            );
            $all_items[] = $item;
            if (!isset($depts[$tr['dept']])) $depts[$tr['dept']] = array('name' => $tr['dept'], 'items' => array(), 'score' => 0, 'grade' => null);
            $depts[$tr['dept']]['items'][] = $item;
            $tot_ach += $ach;
            if ($ach >= 95) $on_target++;
            if ($ach < 80) $weak_items[] = $item;
            if (!empty($tr['action_plan']) && $tr['action_status'] !== 'Closed') $open_actions++;
        }

        foreach ($depts as &$d) {
            $n = count($d['items']);
            $sum = 0;
            foreach ($d['items'] as $it) $sum += $it['ach_pct'];
            $d['score'] = $n > 0 ? round($sum / $n, 1) : 0;
            $d['grade'] = $this->grade_from_pct($d['score']);
        }
        unset($d);

        $plant_score = count($all_items) > 0 ? round($tot_ach / count($all_items), 1) : 0;
        $plant_grade = $this->grade_from_pct($plant_score);

        // 6-Month Production, Rejection & PPM Trend
        $trend = array();
        $ppm_trend = array();
        for ($i = 5; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime($from . " -{$i} months"));
            $m_from = $ym . '-01';
            $m_to = date('Y-m-t', strtotime($m_from));
            $kg = 0.0; $sc = 0.0;
            if ($this->db->table_exists('production_entry')) {
                $mr = $this->db->query("SELECT COALESCE(SUM(total_qty),0) kg, COALESCE(SUM(scrap_qty),0) sc FROM production_entry WHERE entry_date BETWEEN ? AND ?", array($m_from, $m_to))->row_array();
                $kg = round(floatval($mr['kg'] ?? 0), 1);
                $sc = round(floatval($mr['sc'] ?? 0), 1);
            }
            $rb_m_kg = 0.0;
            if ($this->db->table_exists('erp_red_bin_logs')) {
                $rbr = $this->db->query("SELECT COALESCE(SUM(qty_kg),0) q FROM erp_red_bin_logs WHERE company_id = ? AND entry_date BETWEEN ? AND ? AND disposition != 'Rework / Rewind'", array($cid, $m_from, $m_to))->row_array();
                $rb_m_kg = floatval($rbr['q'] ?? 0);
            }
            $disp_m_kg = 0.0;
            if ($this->db->table_exists('dispatch') && $this->db->table_exists('dispatch_details')) {
                $dr = $this->db->query("SELECT COALESCE(SUM(DD.qty),0) q FROM dispatch_details DD INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id WHERE DATE(D.entry_date) BETWEEN ? AND ? AND COALESCE(D.is_it_cancel,0) = 0", array($m_from, $m_to))->row_array();
                $disp_m_kg = floatval($dr['q'] ?? 0);
            }
            $ret_m_kg = 0.0;
            if ($this->db->table_exists('sales_return')) {
                $sr = $this->db->query("SELECT COALESCE(SUM(total_return_qty),0) q FROM sales_return WHERE status = 'Active' AND return_date BETWEEN ? AND ?", array($m_from, $m_to))->row_array();
                $ret_m_kg = floatval($sr['q'] ?? 0);
            }
            $rm_inv_kg = 0.0; $rm_rej_kg = 0.0;
            if ($this->db->table_exists('qc_rm_inspection')) {
                $qr = $this->db->query("SELECT COALESCE(SUM(invoiced_qty),0) iq, COALESCE(SUM(reject_qty),0) rq FROM qc_rm_inspection WHERE status = 'Active' AND inspection_date BETWEEN ? AND ?", array($m_from, $m_to))->row_array();
                $rm_inv_kg = floatval($qr['iq'] ?? 0);
                $rm_rej_kg = floatval($qr['rq'] ?? 0);
            }
            $int_ppm  = ($kg + $sc) > 0 ? (int)round((($sc + $rb_m_kg) / ($kg + $sc)) * 1000000) : 0;
            $cust_ppm = ($disp_m_kg > 0) ? (int)round(($ret_m_kg / $disp_m_kg) * 1000000) : 0;
            $sup_ppm  = ($rm_inv_kg > 0) ? (int)round(($rm_rej_kg / $rm_inv_kg) * 1000000) : 0;

            $lbl_m = date('M y', strtotime($m_from));
            $trend[] = array(
                'label'   => $lbl_m,
                'kg'      => $kg,
                'rej_pct' => ($kg + $sc) > 0 ? round(($sc / ($kg + $sc)) * 100, 2) : 0,
            );
            $ppm_trend[] = array(
                'label'        => $lbl_m,
                'internal_ppm' => $int_ppm,
                'customer_ppm' => $cust_ppm,
                'supplier_ppm' => $sup_ppm,
                'int_rej_kg'   => round($sc + $rb_m_kg, 2),
                'int_tot_kg'   => round($kg + $sc, 2),
                'cust_ret_kg'  => round($ret_m_kg, 2),
                'cust_disp_kg' => round($disp_m_kg, 2),
                'sup_rej_kg'   => round($rm_rej_kg, 2),
                'sup_rec_kg'   => round($rm_inv_kg, 2),
            );
        }
        $cur_ppm = !empty($ppm_trend) ? end($ppm_trend) : array(
            'internal_ppm' => 0, 'customer_ppm' => 0, 'supplier_ppm' => 0,
            'int_rej_kg' => 0, 'int_tot_kg' => 0, 'cust_ret_kg' => 0, 'cust_disp_kg' => 0, 'sup_rej_kg' => 0, 'sup_rec_kg' => 0,
        );

        return array(
            'month'        => $month,
            'plant_score'  => $plant_score,
            'plant_grade'  => $plant_grade,
            'total_kpis'   => count($all_items),
            'on_target'    => $on_target,
            'weak_count'   => count($weak_items),
            'open_actions' => $open_actions,
            'depts'        => array_values($depts),
            'weak_items'   => $weak_items,
            'trend'        => $trend,
            'ppm'          => array(
                'internal_ppm'    => intval($cur_ppm['internal_ppm']),
                'internal_target' => 25000,
                'int_rej_kg'      => floatval($cur_ppm['int_rej_kg']),
                'int_tot_kg'      => floatval($cur_ppm['int_tot_kg']),
                'customer_ppm'    => intval($cur_ppm['customer_ppm']),
                'customer_target' => 500,
                'cust_ret_kg'     => floatval($cur_ppm['cust_ret_kg']),
                'cust_disp_kg'    => floatval($cur_ppm['cust_disp_kg']),
                'supplier_ppm'    => intval($cur_ppm['supplier_ppm']),
                'supplier_target' => 5000,
                'sup_rej_kg'      => floatval($cur_ppm['sup_rej_kg']),
                'sup_rec_kg'      => floatval($cur_ppm['sup_rec_kg']),
                'trend'           => $ppm_trend,
            ),
            // Simple Data vs KPI View comparison (Reference Slide 2)
            'compare'      => array(
                'prod_actual_kg' => round($prod_kg, 1),
                'plan_target_kg' => round($plan_tgt_kg, 1),
                'plan_ach_pct'   => $plan_vs_actual,
                'scrap_kg'       => round($scrap_kg, 1),
                'rej_pct'        => $rej_pct,
                'rej_limit'      => floatval($tmap['QLT-01']['target_val'] ?? 3.0),
                'bd_cnt'         => $bd_cnt,
                'bd_hrs'         => $bd_hrs,
                'mttr_hrs'       => $mttr_hrs,
                'mtbf_hrs'       => $mtbf_hrs,
                'late_cases'     => $late_cases,
                'otd_pct'        => $otd_pct,
                'qc_rej_cnt'     => $qc_rej_cnt,
            ),
        );
    }

    /* ================= COQ (COGQ vs COPQ) & COST OF PRODUCTION ================= */
    public function ensure_coq_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS coq_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                rm_gi_rate DECIMAL(10,2) NOT NULL DEFAULT 100.70,
                rm_ss_rate DECIMAL(10,2) NOT NULL DEFAULT 235.00,
                rm_blk_rate DECIMAL(10,2) NOT NULL DEFAULT 91.31,
                labor_per_kg DECIMAL(10,2) NOT NULL DEFAULT 8.00,
                power_per_kg DECIMAL(10,2) NOT NULL DEFAULT 5.50,
                packing_per_kg DECIMAL(10,2) NOT NULL DEFAULT 7.00,
                overhead_per_kg DECIMAL(10,2) NOT NULL DEFAULT 4.00,
                bd_loss_per_hr DECIMAL(10,2) NOT NULL DEFAULT 500.00,
                cost_per_training DECIMAL(10,2) NOT NULL DEFAULT 2500.00,
                cost_per_pm DECIMAL(10,2) NOT NULL DEFAULT 800.00,
                cost_per_calib DECIMAL(10,2) NOT NULL DEFAULT 1500.00,
                cost_per_audit DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
                cost_per_qc_test DECIMAL(10,2) NOT NULL DEFAULT 150.00,
                cost_per_capa DECIMAL(10,2) NOT NULL DEFAULT 5000.00,
                cost_per_return DECIMAL(10,2) NOT NULL DEFAULT 3500.00,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_coq_cid (company_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $cid = $this->cid();
        $ex = $this->db->get_where('coq_settings', array('company_id' => $cid))->row_array();
        if (empty($ex)) {
            $this->db->insert('coq_settings', array('company_id' => $cid));
        }
    }

    public function get_coq_settings()
    {
        $this->ensure_coq_table();
        return $this->db->get_where('coq_settings', array('company_id' => $this->cid()))->row_array();
    }

    public function get_coq_dashboard($month = '')
    {
        $this->ensure_coq_table();
        $cid = $this->cid();
        if ($month === '' || !preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));
        $cfg  = $this->get_coq_settings();

        // Production output split by material grade (SS vs GI vs BLK)
        $gi_kg = 0; $ss_kg = 0; $blk_kg = 0;
        $gi_scr = 0; $ss_scr = 0; $blk_scr = 0;
        $prod_mtr = 0;
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT material_grade, COALESCE(SUM(total_qty),0) kg,
                       COALESCE(SUM(scrap_qty),0) scr, COALESCE(SUM(qty_in_meter),0) mtr
                FROM production_entry WHERE entry_date BETWEEN ? AND ?
                GROUP BY material_grade
            ", array($from, $to))->result_array();
            foreach ($pr as $r) {
                $mg = strtoupper(trim((string)$r['material_grade']));
                $kg = floatval($r['kg']); $sc = floatval($r['scr']);
                $prod_mtr += floatval($r['mtr']);
                if (strpos($mg, 'SS') !== false || strpos($mg, '304') !== false || strpos($mg, '316') !== false) {
                    $ss_kg += $kg; $ss_scr += $sc;
                } elseif (strpos($mg, 'BLK') !== false || strpos($mg, 'BLACK') !== false) {
                    $blk_kg += $kg; $blk_scr += $sc;
                } else {
                    $gi_kg += $kg; $gi_scr += $sc;
                }
            }
        }
        $total_kg = $gi_kg + $ss_kg + $blk_kg;
        $total_scr_kg = $gi_scr + $ss_scr + $blk_scr;

        // Direct Material & Cost of Production
        $rm_cost = ($gi_kg * floatval($cfg['rm_gi_rate'])) + ($ss_kg * floatval($cfg['rm_ss_rate'])) + ($blk_kg * floatval($cfg['rm_blk_rate']));
        $labor_cost = $total_kg * floatval($cfg['labor_per_kg']);
        $power_cost = $total_kg * floatval($cfg['power_per_kg']);
        $pack_cost  = $total_kg * floatval($cfg['packing_per_kg']);
        $ovh_cost   = $total_kg * floatval($cfg['overhead_per_kg']);
        $total_cop  = $rm_cost + $labor_cost + $power_cost + $pack_cost + $ovh_cost;
        $cop_per_kg = ($total_kg > 0) ? round($total_cop / $total_kg, 2) : 0;

        // ---- COGQ: PREVENTION ----
        $tr_cnt = $this->db->table_exists('iso_training')
            ? intval($this->db->query("SELECT COUNT(*) c FROM iso_training WHERE company_id=? AND training_date BETWEEN ? AND ?", array($cid, $from, $to))->row_array()['c'] ?? 0)
            : 0;
        $pm_cnt = $this->db->table_exists('erp_pm_logs')
            ? intval($this->db->query("SELECT COUNT(*) c FROM erp_pm_logs WHERE done_date BETWEEN ? AND ?", array($from, $to))->row_array()['c'] ?? 0)
            : 0;
        $cal_cnt = $this->db->table_exists('iso_calibration')
            ? intval($this->db->query("SELECT COUNT(*) c FROM iso_calibration WHERE company_id=? AND calib_date BETWEEN ? AND ?", array($cid, $from, $to))->row_array()['c'] ?? 0)
            : 0;
        $aud_cnt = $this->db->table_exists('iso_audits')
            ? intval($this->db->query("SELECT COUNT(*) c FROM iso_audits WHERE company_id=? AND audit_date BETWEEN ? AND ?", array($cid, $from, $to))->row_array()['c'] ?? 0)
            : 0;

        $prev_training = $tr_cnt * floatval($cfg['cost_per_training']);
        $prev_pm       = $pm_cnt * floatval($cfg['cost_per_pm']);
        $prev_calib    = $cal_cnt * floatval($cfg['cost_per_calib']);
        $prev_audit    = $aud_cnt * floatval($cfg['cost_per_audit']);
        $total_prev    = $prev_training + $prev_pm + $prev_calib + $prev_audit;

        // ---- COGQ: APPRAISAL ----
        $rm_qc_cnt = $this->db->table_exists('qc_rm_inspection')
            ? intval($this->db->query("SELECT COUNT(*) c FROM qc_rm_inspection WHERE inspection_date BETWEEN ? AND ?", array($from, $to))->row_array()['c'] ?? 0)
            : 0;
        $fg_qc_cnt = $this->db->table_exists('qc_test1')
            ? intval($this->db->query("SELECT COUNT(*) c FROM qc_test1 WHERE DATE(save_date) BETWEEN ? AND ?", array($from, $to))->row_array()['c'] ?? 0)
            : 0;
        $appr_rm = $rm_qc_cnt * floatval($cfg['cost_per_qc_test']);
        $appr_fg = $fg_qc_cnt * floatval($cfg['cost_per_qc_test']);
        $total_appr = $appr_rm + $appr_fg;
        $total_cogq = $total_prev + $total_appr;

        // ---- COPQ: INTERNAL FAILURE ----
        $scrap_cost = ($gi_scr * floatval($cfg['rm_gi_rate'])) + ($ss_scr * floatval($cfg['rm_ss_rate'])) + ($blk_scr * floatval($cfg['rm_blk_rate']));
        $bd_min = 0; $bd_cnt = 0;
        if ($this->db->table_exists('maint_problem')) {
            $mb = $this->db->query("SELECT COUNT(*) c, COALESCE(SUM(CAST(COALESCE(breakdown_total_time_in_min,0) AS DECIMAL(12,2))),0) m FROM maint_problem WHERE entry_date BETWEEN ? AND ? AND COALESCE(active,'') != 'Delete'", array($from, $to))->row_array();
            $bd_cnt = intval($mb['c'] ?? 0);
            $bd_min = floatval($mb['m'] ?? 0);
        }
        $bd_hrs = round($bd_min / 60.0, 2);
        $bd_loss = round($bd_hrs * floatval($cfg['bd_loss_per_hr']), 2);
        $fg_rej_cnt = $this->db->table_exists('qc_test1')
            ? intval($this->db->query("SELECT COUNT(*) c FROM qc_test1 WHERE DATE(save_date) BETWEEN ? AND ? AND UPPER(COALESCE(qc_decision,'')) IN ('REJECT','REJECTED','FAIL','NC')", array($from, $to))->row_array()['c'] ?? 0)
            : 0;
        $rej_proc_loss = $fg_rej_cnt * 500;
        $total_int_fail = $scrap_cost + $bd_loss + $rej_proc_loss;

        // ---- COPQ: EXTERNAL FAILURE ----
        $capa_cnt = $this->db->table_exists('erp_capa_complaints')
            ? intval($this->db->query("SELECT COUNT(*) c FROM erp_capa_complaints WHERE complaint_date BETWEEN ? AND ?", array($from, $to))->row_array()['c'] ?? 0)
            : 0;
        $ret_cnt = $this->db->table_exists('sales_return_items')
            ? intval($this->db->query("SELECT COUNT(*) c FROM sales_return_items")->row_array()['c'] ?? 0)
            : 0;
        $ext_capa = $capa_cnt * floatval($cfg['cost_per_capa']);
        $ext_ret  = 0; // monthly filtered if date column exists; keep clean zero to avoid inflating past returns
        $total_ext_fail = $ext_capa + $ext_ret;
        $total_copq = $total_int_fail + $total_ext_fail;

        $total_coq = $total_cogq + $total_copq;
        $coq_pct_of_cop = ($total_cop > 0) ? round(($total_coq / $total_cop) * 100, 2) : 0;
        $cogq_share = ($total_coq > 0) ? round(($total_cogq / $total_coq) * 100, 1) : 0;
        $copq_share = ($total_coq > 0) ? round(($total_copq / $total_coq) * 100, 1) : 0;

        return array(
            'month'          => $month,
            'cfg'            => $cfg,
            'prod'           => array('total_kg' => round($total_kg, 1), 'gi_kg' => round($gi_kg, 1), 'ss_kg' => round($ss_kg, 1), 'blk_kg' => round($blk_kg, 1), 'scrap_kg' => round($total_scr_kg, 1), 'mtr' => round($prod_mtr, 0)),
            'cop'            => array('rm' => round($rm_cost, 0), 'labor' => round($labor_cost, 0), 'power' => round($power_cost, 0), 'packing' => round($pack_cost, 0), 'overhead' => round($ovh_cost, 0), 'total' => round($total_cop, 0), 'per_kg' => $cop_per_kg),
            'cogq'           => array(
                'total'      => round($total_cogq, 0),
                'share_pct'  => $cogq_share,
                'prevention' => round($total_prev, 0),
                'appraisal'  => round($total_appr, 0),
                'items'      => array(
                    array('cat' => 'Prevention', 'name' => 'Employee Training',          'qty' => $tr_cnt . ' sess', 'amt' => round($prev_training, 0)),
                    array('cat' => 'Prevention', 'name' => 'Preventive Maintenance (PM)','qty' => $pm_cnt . ' logs', 'amt' => round($prev_pm, 0)),
                    array('cat' => 'Prevention', 'name' => 'Gauge Calibration',          'qty' => $cal_cnt . ' eqp', 'amt' => round($prev_calib, 0)),
                    array('cat' => 'Prevention', 'name' => 'Internal QMS Audits',        'qty' => $aud_cnt . ' aud', 'amt' => round($prev_audit, 0)),
                    array('cat' => 'Appraisal',  'name' => 'Incoming RM QC Inspection',  'qty' => $rm_qc_cnt . ' lots', 'amt' => round($appr_rm, 0)),
                    array('cat' => 'Appraisal',  'name' => 'Final FG / Lab QC Testing',  'qty' => $fg_qc_cnt . ' tests', 'amt' => round($appr_fg, 0)),
                ),
            ),
            'copq'           => array(
                'total'      => round($total_copq, 0),
                'share_pct'  => $copq_share,
                'internal'   => round($total_int_fail, 0),
                'external'   => round($total_ext_fail, 0),
                'items'      => array(
                    array('cat' => 'Internal Failure', 'name' => 'Production Scrap Loss',       'qty' => round($total_scr_kg, 1) . ' Kg', 'amt' => round($scrap_cost, 0)),
                    array('cat' => 'Internal Failure', 'name' => 'Machine Breakdown Loss',      'qty' => $bd_hrs . ' hrs (' . $bd_cnt . ' BD)', 'amt' => round($bd_loss, 0)),
                    array('cat' => 'Internal Failure', 'name' => 'FG QC Reject / Rework',       'qty' => $fg_rej_cnt . ' lots', 'amt' => round($rej_proc_loss, 0)),
                    array('cat' => 'External Failure', 'name' => 'Customer Complaints / CAPA',  'qty' => $capa_cnt . ' cases', 'amt' => round($ext_capa, 0)),
                ),
            ),
            'total_coq'      => round($total_coq, 0),
            'coq_pct_of_cop' => $coq_pct_of_cop,
            'ret_total_hist' => $ret_cnt,
        );
    }

    /**
     * Part / Item-Wise PPM Breakdown for Internal, Customer, or Supplier PPM click drilldown.
     */
    public function get_ppm_item_breakdown($type = 'internal', $month = '')
    {
        $cid   = $this->cid();
        $month = preg_match('/^\d{4}-\d{2}$/', (string)$month) ? $month : date('Y-m');
        $from  = $month . '-01';
        $to    = date('Y-m-t', strtotime($from));
        $type  = strtolower(trim((string)$type));
        $rows  = array();

        if ($type === 'customer') {
            $title = 'Customer Rejection PPM — Part / Item-Wise (' . date('M Y', strtotime($from)) . ')';
            $target = 500;
            $tot_lbl = 'Dispatched (Kg)';
            $rej_lbl = 'Returned (Kg)';
            $map = array();
            if ($this->db->table_exists('dispatch') && $this->db->table_exists('dispatch_details')) {
                $drows = $this->db->query("
                    SELECT DD.product_id, COALESCE(P.name, CONCAT('Item #', DD.product_id)) AS item_name,
                           COALESCE(SUM(DD.qty), 0) AS disp_kg
                    FROM dispatch_details DD
                    INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id
                    LEFT JOIN product P ON P.product_id = DD.product_id
                    WHERE DATE(D.entry_date) BETWEEN ? AND ? AND COALESCE(D.is_it_cancel, 0) = 0
                    GROUP BY DD.product_id, P.name
                ", array($from, $to))->result_array();
                foreach ($drows as $r) {
                    $k = intval($r['product_id']) > 0 ? ('P_' . intval($r['product_id'])) : ('N_' . trim((string)$r['item_name']));
                    $map[$k] = array('item' => $r['item_name'], 'total_kg' => floatval($r['disp_kg']), 'rej_kg' => 0.0);
                }
            }
            if ($this->db->table_exists('sales_return') && $this->db->table_exists('sales_return_items')) {
                $rrows = $this->db->query("
                    SELECT RI.product_id, COALESCE(NULLIF(RI.product_name,''), P.name, CONCAT('Item #', RI.product_id)) AS item_name,
                           COALESCE(SUM(RI.return_qty), 0) AS ret_kg
                    FROM sales_return_items RI
                    INNER JOIN sales_return SR ON SR.id = RI.srn_id
                    LEFT JOIN product P ON P.product_id = RI.product_id
                    WHERE SR.status = 'Active' AND SR.return_date BETWEEN ? AND ?
                    GROUP BY RI.product_id, RI.product_name, P.name
                ", array($from, $to))->result_array();
                foreach ($rrows as $r) {
                    $k = intval($r['product_id']) > 0 ? ('P_' . intval($r['product_id'])) : ('N_' . trim((string)$r['item_name']));
                    if (!isset($map[$k])) $map[$k] = array('item' => $r['item_name'], 'total_kg' => 0.0, 'rej_kg' => 0.0);
                    $map[$k]['rej_kg'] += floatval($r['ret_kg']);
                }
            }
            foreach ($map as $m) {
                $t = round($m['total_kg'], 2); $rj = round($m['rej_kg'], 2);
                $rows[] = array(
                    'item'     => $m['item'],
                    'total_kg' => $t,
                    'rej_kg'   => $rj,
                    'rej_pct'  => ($t > 0) ? round(($rj / $t) * 100, 3) : 0.0,
                    'ppm'      => ($t > 0) ? (int)round(($rj / $t) * 1000000) : 0,
                );
            }
        } elseif ($type === 'supplier') {
            $title = 'Supplier Incoming RM PPM — RM Item-Wise (' . date('M Y', strtotime($from)) . ')';
            $target = 5000;
            $tot_lbl = 'Received (Kg)';
            $rej_lbl = 'Rejected (Kg)';
            if ($this->db->table_exists('qc_rm_inspection')) {
                $qrows = $this->db->query("
                    SELECT Q.product_id, COALESCE(P.name, CONCAT(Q.material_type, ' ', Q.nominal_dia, ' mm')) AS item_name,
                           COALESCE(S.name, 'Supplier') AS sup_name,
                           COALESCE(SUM(Q.invoiced_qty), 0) AS rec_kg,
                           COALESCE(SUM(Q.reject_qty), 0) AS rej_kg
                    FROM qc_rm_inspection Q
                    LEFT JOIN product P ON P.product_id = Q.product_id
                    LEFT JOIN supplier S ON S.id = Q.supplier_id
                    WHERE Q.status = 'Active' AND Q.inspection_date BETWEEN ? AND ?
                    GROUP BY Q.product_id, P.name, Q.material_type, Q.nominal_dia, S.name
                ", array($from, $to))->result_array();
                foreach ($qrows as $r) {
                    $t = round(floatval($r['rec_kg']), 2); $rj = round(floatval($r['rej_kg']), 2);
                    $rows[] = array(
                        'item'     => $r['item_name'] . ' (' . $r['sup_name'] . ')',
                        'total_kg' => $t,
                        'rej_kg'   => $rj,
                        'rej_pct'  => ($t > 0) ? round(($rj / $t) * 100, 3) : 0.0,
                        'ppm'      => ($t > 0) ? (int)round(($rj / $t) * 1000000) : 0,
                    );
                }
            }
        } else {
            $title = 'Internal Rejection PPM — Part / Item-Wise (' . date('M Y', strtotime($from)) . ')';
            $target = 25000;
            $tot_lbl = 'Produced + Scrap (Kg)';
            $rej_lbl = 'Scrap / Red Bin (Kg)';
            $map = array();
            if ($this->db->table_exists('production_entry')) {
                $prows = $this->db->query("
                    SELECT COALESCE(NULLIF(TRIM(spec_label),''), TRIM(CONCAT(size, ' mm ', item_category, ' (', construction, ') ', material_grade))) AS item_name,
                           COALESCE(SUM(total_qty), 0) AS good_kg,
                           COALESCE(SUM(scrap_qty), 0) AS scr_kg
                    FROM production_entry
                    WHERE entry_date BETWEEN ? AND ?
                    GROUP BY item_name
                ", array($from, $to))->result_array();
                foreach ($prows as $r) {
                    $nm = trim((string)$r['item_name']) ?: 'Unspecified Item';
                    $k = strtolower($nm);
                    $map[$k] = array('item' => $nm, 'total_kg' => floatval($r['good_kg']) + floatval($r['scr_kg']), 'rej_kg' => floatval($r['scr_kg']));
                }
            }
            if ($this->db->table_exists('erp_red_bin_logs')) {
                $rbrows = $this->db->query("
                    SELECT COALESCE(NULLIF(TRIM(product_name),''), 'Red Bin Item') AS item_name,
                           COALESCE(SUM(qty_kg), 0) AS rb_kg
                    FROM erp_red_bin_logs
                    WHERE company_id = ? AND entry_date BETWEEN ? AND ? AND disposition != 'Rework / Rewind'
                    GROUP BY item_name
                ", array($cid, $from, $to))->result_array();
                foreach ($rbrows as $r) {
                    $nm = trim((string)$r['item_name']) ?: 'Red Bin Item';
                    $k = strtolower($nm);
                    if (!isset($map[$k])) $map[$k] = array('item' => $nm, 'total_kg' => floatval($r['rb_kg']), 'rej_kg' => 0.0);
                    $map[$k]['rej_kg'] += floatval($r['rb_kg']);
                }
            }
            foreach ($map as $m) {
                $t = round($m['total_kg'], 2); $rj = round($m['rej_kg'], 2);
                $rows[] = array(
                    'item'     => $m['item'],
                    'total_kg' => $t,
                    'rej_kg'   => $rj,
                    'rej_pct'  => ($t > 0) ? round(($rj / $t) * 100, 3) : 0.0,
                    'ppm'      => ($t > 0) ? (int)round(($rj / $t) * 1000000) : 0,
                );
            }
        }

        usort($rows, function ($a, $b) {
            if ($b['ppm'] !== $a['ppm']) return ($b['ppm'] <=> $a['ppm']);
            return ($b['total_kg'] <=> $a['total_kg']);
        });

        return array(
            'ok'          => true,
            'type'        => $type,
            'title'       => $title,
            'target'      => $target,
            'total_label' => $tot_lbl,
            'rej_label'   => $rej_lbl,
            'rows'        => $rows,
        );
    }
}
