<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Employee 360° Complete Profile Aggregator (Year-Wise)
 * Aggregates HR, Attendance, Payroll, Advance/Loan, Leave, Reimb/TDS, Applications,
 * Production & Efficiency, Scrap, QC Testing, Machine Breakdowns, ISO Training,
 * Customer Complaints/CAPA, Store Issues, RGP/NRGP Gatepasses & Operator Skill Matrix.
 */
class Empprofilemodel extends CI_Model
{
    public function get_employee_360($emp_code_or_id, $year = '', $company_id = 0)
    {
        $cid = intval($company_id) ?: (intval($this->session->userdata('company_id')) ?: 1);
        $key = trim((string)$emp_code_or_id);
        $emp = $this->db->query("
            SELECT * FROM employee
            WHERE (emp_code = ? OR username = ? OR id = ?)
              AND (company_id = ? OR company_id = 0 OR company_id IS NULL)
            LIMIT 1
        ", array($key, $key, intval($key), $cid))->row_array();

        if (empty($emp)) {
            $emp = $this->db->query("SELECT * FROM employee WHERE emp_code = ? OR username = ? LIMIT 1", array($key, $key))->row_array();
        }
        if (empty($emp)) return array();

        $eid   = intval($emp['id']);
        $ecode = trim((string)($emp['emp_code'] ?: $emp['username']));
        $uname = trim((string)$emp['username']);
        $fname = trim((string)$emp['first_name'] . ' ' . (string)$emp['last_name']);
        if ($fname === '') $fname = $uname ?: $ecode;

        $dept_name = '';
        if (!empty($emp['department_id']) && $this->db->table_exists('department')) {
            $dr = $this->db->select('name')->get_where('department', array('department_id' => intval($emp['department_id'])))->row_array();
            $dept_name = $dr['name'] ?? '';
        }
        $desig_name = '';
        if (!empty($emp['role_in_department']) && $this->db->table_exists('department_role')) {
            $rr = $this->db->select('name')->get_where('department_role', array('role_id' => intval($emp['role_in_department'])))->row_array();
            $desig_name = $rr['name'] ?? '';
        }

        // Determine year filter
        $cur_yr = intval(date('Y'));
        $year_str = strtoupper(trim((string)$year));
        if ($year_str === '') $year_str = (string)$cur_yr;
        $is_all = ($year_str === 'ALL');
        $yr_int = intval($year_str) ?: $cur_yr;
        $d_from = $is_all ? '2000-01-01' : "{$yr_int}-01-01";
        $d_to   = $is_all ? '2099-12-31' : "{$yr_int}-12-31";

        // Build list of available years (joining year..current year)
        $join_yr = !empty($emp['doj']) && $emp['doj'] !== '0000-00-00' ? intval(substr($emp['doj'], 0, 4)) : ($cur_yr - 2);
        if ($join_yr < 2018 || $join_yr > $cur_yr) $join_yr = $cur_yr - 2;
        $years = array();
        for ($y = $cur_yr; $y >= $join_yr; $y--) $years[] = (string)$y;

        $like_name = '%' . $this->db->escape_like_str($fname) . '%';
        $like_code = '%' . $this->db->escape_like_str($ecode) . '%';

        // 1. Attendance
        $attendance = array();
        $att_kpi = array('days' => 0, 'full_days' => 0, 'duty_hrs' => 0.0, 'ot_hrs' => 0.0);
        if ($this->db->table_exists('daily_attendance')) {
            $attendance = $this->db->query("
                SELECT entry_date, shift, in_time, out_time, in_status, out_status, duty_hours, full_day_duty, duty_type, ot_hours
                FROM daily_attendance
                WHERE emp_code IN (?, ?) AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 366
            ", array($ecode, $uname, $d_from, $d_to))->result_array();
            $att_kpi['days'] = count($attendance);
            foreach ($attendance as $a) {
                $dt_up = strtoupper(trim((string)($a['duty_type'] ?? '')));
                $fd_up = strtoupper(trim((string)($a['full_day_duty'] ?? '')));
                $is_up = strtoupper(trim((string)($a['in_status'] ?? '')));
                if ($dt_up === 'P' || $dt_up === 'PRESENT' || $fd_up === 'F' || $fd_up === 'P' || $fd_up === '1' || in_array($is_up, array('PRESENT', 'ON TIME', 'LATE', 'P'), true)) {
                    $att_kpi['full_days']++;
                }
                $att_kpi['duty_hrs'] += floatval($a['duty_hours']);
                $att_kpi['ot_hrs']   += floatval($a['ot_hours']);
            }
        }

        // 2. Payroll / Salary Sheets
        $salaries = array(); $sal_total = 0.0;
        if ($this->db->table_exists('payroll_salary_sheet')) {
            $salaries = $this->db->query("
                SELECT * FROM payroll_salary_sheet
                WHERE emp_code IN (?, ?) AND (DATE(created_at) BETWEEN ? AND ? OR reff LIKE ?)
                ORDER BY id DESC LIMIT 36
            ", array($ecode, $uname, $d_from, $d_to, $is_all ? '%' : "%{$yr_int}%"))->result_array();
            foreach ($salaries as $s) $sal_total += floatval($s['net_pay_salary']);
        }

        // 3. Advances & Loans
        $advances = array(); $adv_total = 0.0;
        if ($this->db->table_exists('emp_advance')) {
            $advances = $this->db->query("
                SELECT * FROM emp_advance
                WHERE emp_code IN (?, ?) AND ask_date BETWEEN ? AND ?
                ORDER BY ask_date DESC, id DESC LIMIT 100
            ", array($ecode, $uname, $d_from, $d_to))->result_array();
            foreach ($advances as $a) $adv_total += floatval($a['approve_amount'] > 0 ? $a['approve_amount'] : $a['ask_amount']);
        }
        $loans = array();
        if ($this->db->table_exists('employee_loan')) {
            $loans = $this->db->query("
                SELECT * FROM employee_loan WHERE emp_code IN (?, ?) ORDER BY loan_id DESC LIMIT 30
            ", array($ecode, $uname))->result_array();
        }

        // 4. Leaves & Other Applications
        $leaves = array();
        if ($this->db->table_exists('emp_leave')) {
            $leaves = $this->db->query("
                SELECT * FROM emp_leave
                WHERE emp_code IN (?, ?) AND (ask_from_date BETWEEN ? AND ? OR DATE(save_date) BETWEEN ? AND ?)
                ORDER BY id DESC LIMIT 100
            ", array($ecode, $uname, $d_from, $d_to, $d_from, $d_to))->result_array();
        }
        $apps = array();
        if ($this->db->table_exists('emp_other_application')) {
            $apps = $this->db->query("
                SELECT * FROM emp_other_application
                WHERE emp_code IN (?, ?) AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC, id DESC LIMIT 100
            ", array($ecode, $uname, $d_from, $d_to))->result_array();
        }

        // 5. Reimbursements & TDS
        $reimb = array();
        if ($this->db->table_exists('emp_reimbursement_master')) {
            $reimb = $this->db->query("
                SELECT * FROM emp_reimbursement_master
                WHERE emp_code IN (?, ?) AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 50
            ", array($ecode, $uname, $d_from, $d_to))->result_array();
        }
        $tds = array();
        if ($this->db->table_exists('emp_tds')) {
            $tds = $this->db->query("
                SELECT * FROM emp_tds
                WHERE emp_code IN (?, ?) AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 50
            ", array($ecode, $uname, $d_from, $d_to))->result_array();
        }

        // 6. Production & Efficiency
        $production = array();
        $prod_kpi = array('entries' => 0, 'total_kg' => 0.0, 'scrap_kg' => 0.0, 'spools' => 0, 'avg_eff' => 0.0, 'down_min' => 0.0);
        if ($this->db->table_exists('production_entry')) {
            $production = $this->db->query("
                SELECT entry_id, entry_date, shift, mc_id, operation, spec_label, material_grade, size,
                       total_qty, scrap_qty, no_of_spools, eff_per, down_time, down_reason, remarks
                FROM production_entry
                WHERE (operator_id = ? OR helper_id = ? OR operator_id = ? OR helper_id = ? OR save_by LIKE ?)
                  AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC, entry_id DESC LIMIT 200
            ", array($eid, $eid, $ecode, $ecode, $like_code, $d_from, $d_to))->result_array();
            $eff_sum = 0.0; $eff_cnt = 0;
            foreach ($production as $p) {
                $prod_kpi['entries']++;
                $prod_kpi['total_kg'] += floatval($p['total_qty']);
                $prod_kpi['scrap_kg'] += floatval($p['scrap_qty']);
                $prod_kpi['spools']   += intval($p['no_of_spools']);
                $prod_kpi['down_min'] += floatval($p['down_time']);
                if (floatval($p['eff_per']) > 0) { $eff_sum += floatval($p['eff_per']); $eff_cnt++; }
            }
            $prod_kpi['avg_eff'] = $eff_cnt > 0 ? round($eff_sum / $eff_cnt, 1) : 0.0;
        }

        // 7. Scrap Entries
        $scraps = array();
        if ($this->db->table_exists('scrap_entry')) {
            $scraps = $this->db->query("
                SELECT scrap_id, scrap_no, entry_date, dept, mc_no, material_type, grade, wire_dia,
                       scrap_category, disposition, qty1, unit1, person1
                FROM scrap_entry
                WHERE (person1 LIKE ? OR person1 LIKE ? OR shift_inchage1 LIKE ? OR shift_inchage1 LIKE ?)
                  AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $d_from, $d_to))->result_array();
        }

        // 8. QC Testing
        $qc_logs = array();
        if ($this->db->table_exists('qc_log_test')) {
            $qc_logs = $this->db->query("
                SELECT id, qc_batch_no, entry_date, shift, mc_no, material_type, construction, finish_size,
                       operator1, inspector_name, total_coils, spool_from, spool_to
                FROM qc_log_test
                WHERE (operator1 LIKE ? OR operator1 LIKE ? OR inspector_name LIKE ? OR inspector_name LIKE ?)
                  AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $d_from, $d_to))->result_array();
        }

        // 9. Machine Breakdowns
        $breakdowns = array();
        if ($this->db->table_exists('maint_problem')) {
            $breakdowns = $this->db->query("
                SELECT maint_problem_id, entry_date, dept, mc_no, problem, action_taken, active,
                       breakdown_total_time_in_min, production_loss_kg, total_cost, person, attend_by
                FROM maint_problem
                WHERE (person LIKE ? OR person LIKE ? OR attend_by LIKE ? OR attend_by LIKE ? OR shift_incharge1 LIKE ?)
                  AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $like_name, $d_from, $d_to))->result_array();
        }

        // 10. ISO Employee Training
        $trainings = array();
        if ($this->db->table_exists('iso_training')) {
            $trainings = $this->db->query("
                SELECT * FROM iso_training
                WHERE (attendees LIKE ? OR attendees LIKE ? OR trainer_name LIKE ? OR trainer_name LIKE ?)
                  AND training_date BETWEEN ? AND ?
                ORDER BY training_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $d_from, $d_to))->result_array();
        }

        // 11. Customer Complaints / CAPA
        $capas = array();
        if ($this->db->table_exists('erp_capa_complaints')) {
            $capas = $this->db->query("
                SELECT capa_no, complaint_date, customer_name, product_name, affected_qty_kg,
                       severity, defect_category, d2_problem_desc, status, owner_name
                FROM erp_capa_complaints
                WHERE (owner_name LIKE ? OR owner_name LIKE ? OR created_by LIKE ?)
                  AND complaint_date BETWEEN ? AND ?
                ORDER BY complaint_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $d_from, $d_to))->result_array();
        }

        // 12. Store Issue Requests
        $store_issues = array();
        if ($this->db->table_exists('indent_store_req')) {
            $store_issues = $this->db->query("
                SELECT indent_store_req_id, indent_no, entry_date, dept, mc_no, indentor, request_by,
                       issue_type, purpose, stage, comment
                FROM indent_store_req
                WHERE (indentor LIKE ? OR indentor LIKE ? OR request_by LIKE ? OR request_by LIKE ? OR save_by LIKE ?)
                  AND entry_date BETWEEN ? AND ?
                ORDER BY entry_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $like_code, $d_from, $d_to))->result_array();
        }

        // 13. RGP / NRGP Gate Passes
        $gate_passes = array();
        if ($this->db->table_exists('gate_pass')) {
            $gate_passes = $this->db->query("
                SELECT id, pass_type, pass_no, pass_date, party_name, purpose_category,
                       machine_name, total_qty, status, return_status, requested_by, authorized_by
                FROM gate_pass
                WHERE (requested_by LIKE ? OR requested_by LIKE ? OR authorized_by LIKE ? OR save_by LIKE ?)
                  AND pass_date BETWEEN ? AND ?
                ORDER BY pass_date DESC LIMIT 100
            ", array($like_name, $like_code, $like_name, $like_code, $d_from, $d_to))->result_array();
        }

        // 14. Operator Skill Matrix
        $skill = array();
        if ($this->db->table_exists('erp_operator_skills')) {
            $skill = $this->db->get_where('erp_operator_skills', array('company_id' => $cid, 'emp_id' => $eid))->row_array() ?: array();
        }

        // Tenure & Lifetime Present Days (DOJ -> Today)
        $tenure = array('valid' => false, 'label' => '', 'total_days' => 0, 'lifetime_present' => 0, 'present_pct' => 0.0);
        if (!empty($emp['doj']) && $emp['doj'] !== '0000-00-00') {
            $d_doj = new DateTime($emp['doj']);
            $d_now = new DateTime(date('Y-m-d'));
            if ($d_doj <= $d_now) {
                $diff = $d_doj->diff($d_now);
                $tenure['valid']      = true;
                $tenure['label']      = "{$diff->y}y {$diff->m}m {$diff->d}d";
                $tenure['total_days'] = intval($diff->days) + 1;
                if ($this->db->table_exists('daily_attendance')) {
                    $pr = $this->db->query("
                        SELECT COUNT(*) AS p_cnt
                        FROM daily_attendance
                        WHERE emp_code IN (?, ?) AND entry_date >= ?
                          AND (
                              UPPER(TRIM(COALESCE(duty_type,''))) IN ('P','PRESENT')
                              OR UPPER(TRIM(COALESCE(full_day_duty,''))) IN ('F','P','1','FULL')
                              OR UPPER(TRIM(COALESCE(in_status,''))) IN ('PRESENT','ON TIME','LATE','P')
                          )
                    ", array($ecode, $uname, $emp['doj']))->row_array();
                    $tenure['lifetime_present'] = intval($pr['p_cnt'] ?? 0);
                    $tenure['present_pct'] = $tenure['total_days'] > 0 ? round(($tenure['lifetime_present'] / $tenure['total_days']) * 100, 1) : 0.0;
                }
            }
        }

        return array(
            'emp'          => $emp,
            'full_name'    => $fname,
            'emp_code'     => $ecode,
            'dept_name'    => $dept_name,
            'desig_name'   => $desig_name,
            'tenure'       => $tenure,
            'year'         => $year_str,
            'years'        => $years,
            'att_kpi'      => $att_kpi,
            'attendance'   => $attendance,
            'salaries'     => $salaries,
            'sal_total'    => $sal_total,
            'advances'     => $advances,
            'adv_total'    => $adv_total,
            'loans'        => $loans,
            'leaves'       => $leaves,
            'apps'         => $apps,
            'reimb'        => $reimb,
            'tds'          => $tds,
            'prod_kpi'     => $prod_kpi,
            'production'   => $production,
            'scraps'       => $scraps,
            'qc_logs'      => $qc_logs,
            'breakdowns'   => $breakdowns,
            'trainings'    => $trainings,
            'capas'        => $capas,
            'store_issues' => $store_issues,
            'gate_passes'  => $gate_passes,
            'skill'        => $skill,
        );
    }
}
