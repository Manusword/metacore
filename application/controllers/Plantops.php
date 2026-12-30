<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Plantops extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Plantopsmodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /* ================= MODULE 3: PREVENTIVE MAINTENANCE & CALIBRATION ================= */
    public function pm_calibration()
    {
        $this->ensure_spa('Plantops/pm_calibration');
        $data = array(
            'machines'     => $this->Plantopsmodel->get_machines(),
            'pm_schedules' => $this->Plantopsmodel->get_pm_schedules(),
            'pm_logs'      => $this->Plantopsmodel->get_pm_logs(),
            'calibrations' => $this->Plantopsmodel->get_calibrations(),
        );
        $this->load->view('plantops/pm_calibration', $data);
    }

    public function pm_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $mc_id = intval($this->input->post('machine_id'));
        $mc_name = trim((string)$this->input->post('machine_name'));
        if ($mc_id > 0 && $mc_name === '') {
            $m = $this->db->select('name, machine_code')->get_where('machine_list', array('mc_id' => $mc_id))->row_array();
            $mc_name = trim(($m['machine_code'] ?? '') . ' ' . ($m['name'] ?? ''));
        }
        $title = trim((string)$this->input->post('task_title'));
        if ($title === '') { echo json_encode(array('status' => 'error', 'message' => 'PM Task Title is required.')); return; }

        $freq_days = max(1, intval($this->input->post('frequency_days') ?: 30));
        $freq_lbl  = trim((string)$this->input->post('frequency_label')) ?: ($freq_days . ' Days');
        $last_dt   = trim((string)$this->input->post('last_done_date')) ?: null;
        $next_dt   = trim((string)$this->input->post('next_due_date')) ?: date('Y-m-d', strtotime('+' . $freq_days . ' days'));

        $this->db->insert('erp_pm_schedules', array(
            'company_id'      => $cid,
            'machine_id'      => $mc_id,
            'machine_name'    => $mc_name ?: 'General Plant',
            'task_title'      => $title,
            'checklist_items' => trim((string)$this->input->post('checklist_items')),
            'frequency_days'  => $freq_days,
            'frequency_label' => $freq_lbl,
            'last_done_date'  => $last_dt,
            'next_due_date'   => $next_dt,
            'assigned_to'     => trim((string)$this->input->post('assigned_to')),
            'status'          => 'Active',
        ));
        $this->Erpmodulesmodel->log_audit('PreventiveMaint', 'CREATE', $mc_name, "Added PM schedule: $title (Next due: $next_dt)");
        echo json_encode(array('status' => 'success'));
    }

    public function pm_complete()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $sid = intval($this->input->post('schedule_id'));
        $sched = $this->db->get_where('erp_pm_schedules', array('id' => $sid, 'company_id' => $cid))->row_array();
        if (empty($sched)) { echo json_encode(array('status' => 'error', 'message' => 'Schedule not found.')); return; }

        $done_dt = trim((string)$this->input->post('done_date')) ?: date('Y-m-d');
        $next_dt = date('Y-m-d', strtotime($done_dt . ' +' . max(1, intval($sched['frequency_days'])) . ' days'));

        $this->db->insert('erp_pm_logs', array(
            'company_id'    => $cid,
            'schedule_id'   => $sid,
            'machine_id'    => intval($sched['machine_id']),
            'done_date'     => $done_dt,
            'done_by'       => trim((string)$this->input->post('done_by')) ?: (string)($this->session->userdata('login_username') ?: 'Maintenance'),
            'findings'      => trim((string)$this->input->post('findings')) ?: 'Checklist completed OK',
            'parts_used'    => trim((string)$this->input->post('parts_used')),
            'next_due_date' => $next_dt,
        ));
        $this->db->where('id', $sid)->update('erp_pm_schedules', array('last_done_date' => $done_dt, 'next_due_date' => $next_dt));
        $this->Erpmodulesmodel->log_audit('PreventiveMaint', 'COMPLETE', $sched['machine_name'], "Completed PM '{$sched['task_title']}' — Next due $next_dt");
        echo json_encode(array('status' => 'success', 'next_due_date' => $next_dt));
    }

    public function calibration_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $id  = intval($this->input->post('id'));
        $name = trim((string)$this->input->post('instrument_name'));
        if ($name === '') { echo json_encode(array('status' => 'error', 'message' => 'Instrument Name is required.')); return; }

        $last_dt = trim((string)$this->input->post('last_cal_date')) ?: date('Y-m-d');
        $months  = max(1, intval($this->input->post('frequency_months') ?: 12));
        $due_dt  = trim((string)$this->input->post('due_date')) ?: date('Y-m-d', strtotime($last_dt . ' +' . $months . ' months'));
        $code    = trim((string)$this->input->post('instrument_code')) ?: ('CAL-' . strtoupper(substr(md5(uniqid()), 0, 5)));

        $row = array(
            'company_id'       => $cid,
            'instrument_code'  => $code,
            'instrument_name'  => $name,
            'department'       => trim((string)$this->input->post('department')) ?: 'QC Lab',
            'make_model'       => trim((string)$this->input->post('make_model')),
            'serial_no'        => trim((string)$this->input->post('serial_no')),
            'range_accuracy'   => trim((string)$this->input->post('range_accuracy')),
            'cal_agency'       => trim((string)$this->input->post('cal_agency')),
            'cert_no'          => trim((string)$this->input->post('cert_no')),
            'last_cal_date'    => $last_dt,
            'due_date'         => $due_dt,
            'frequency_months' => $months,
            'status'           => ($due_dt < date('Y-m-d')) ? 'Overdue' : 'Valid',
            'remarks'          => trim((string)$this->input->post('remarks')),
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_calibrations', $row);
        } else {
            $this->db->insert('erp_calibrations', $row);
        }
        $this->Erpmodulesmodel->log_audit('Calibration', $id > 0 ? 'UPDATE' : 'CREATE', $code, "Instrument $name calibrated till $due_dt");
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 4: RETURNABLE REELS / BOBBINS / DRUMS ================= */
    public function reels()
    {
        $this->ensure_spa('Plantops/reels');
        $data = array(
            'reels'     => $this->Plantopsmodel->get_reels(),
            'movements' => $this->Plantopsmodel->get_reel_movements(),
            'pending'   => $this->Plantopsmodel->get_customer_reel_pending(),
            'customers' => $this->Plantopsmodel->get_customers(),
        );
        $this->load->view('plantops/reels', $data);
    }

    public function reel_master_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $name = trim((string)$this->input->post('reel_name'));
        if ($name === '') { echo json_encode(array('status' => 'error', 'message' => 'Reel / Bobbin Name required.')); return; }

        $owned = max(0, intval($this->input->post('total_owned')));
        $code  = trim((string)$this->input->post('reel_code')) ?: ('RL-' . rand(100, 999));

        $this->db->insert('erp_reel_master', array(
            'company_id'        => $cid,
            'reel_code'         => $code,
            'reel_name'         => $name,
            'reel_type'         => trim((string)$this->input->post('reel_type')) ?: 'Steel Bobbin',
            'flange_dia_mm'     => trim((string)$this->input->post('flange_dia_mm')),
            'tare_wt_kg'        => floatval($this->input->post('tare_wt_kg')),
            'capacity_kg'       => floatval($this->input->post('capacity_kg')),
            'deposit_value'     => floatval($this->input->post('deposit_value')),
            'total_owned'       => $owned,
            'in_plant_qty'      => $owned,
            'with_customer_qty' => 0,
            'damaged_qty'       => 0,
            'status'            => 'Active',
        ));
        $this->Erpmodulesmodel->log_audit('Reels', 'CREATE', $code, "Added Reel Master $name (Owned: $owned)");
        echo json_encode(array('status' => 'success'));
    }

    public function reel_move_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $reel_id = intval($this->input->post('reel_id'));
        $qty     = intval($this->input->post('qty'));
        $mtype   = trim((string)$this->input->post('move_type')) ?: 'Issue to Customer';
        if ($reel_id <= 0 || $qty <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Select Reel type and enter Qty > 0.'));
            return;
        }
        $reel = $this->db->get_where('erp_reel_master', array('id' => $reel_id, 'company_id' => $cid))->row_array();
        if (empty($reel)) { echo json_encode(array('status' => 'error', 'message' => 'Reel not found.')); return; }

        $cust_id = intval($this->input->post('customer_id'));
        $cust_name = trim((string)$this->input->post('customer_name'));
        if ($cust_id > 0 && $cust_name === '') {
            $c = $this->db->select('name')->get_where('customer', array('id' => $cust_id))->row_array();
            $cust_name = $c['name'] ?? '';
        }

        $in_plant = intval($reel['in_plant_qty']);
        $with_cust = intval($reel['with_customer_qty']);
        $damaged = intval($reel['damaged_qty']);
        $owned = intval($reel['total_owned']);

        if ($mtype === 'Issue to Customer') {
            $in_plant = max(0, $in_plant - $qty);
            $with_cust += $qty;
        } elseif ($mtype === 'Return from Customer') {
            $in_plant += $qty;
            $with_cust = max(0, $with_cust - $qty);
        } elseif ($mtype === 'Mark Damaged / Scrap') {
            $in_plant = max(0, $in_plant - $qty);
            $damaged += $qty;
        } elseif ($mtype === 'New Purchase Added') {
            $owned += $qty;
            $in_plant += $qty;
        }

        $this->db->where('id', $reel_id)->update('erp_reel_master', array(
            'total_owned'       => $owned,
            'in_plant_qty'      => $in_plant,
            'with_customer_qty' => $with_cust,
            'damaged_qty'       => $damaged,
        ));

        $dep = floatval($reel['deposit_value']) * $qty;
        $this->db->insert('erp_reel_movements', array(
            'company_id'      => $cid,
            'move_date'       => trim((string)$this->input->post('move_date')) ?: date('Y-m-d'),
            'move_type'       => $mtype,
            'reel_id'         => $reel_id,
            'customer_id'     => $cust_id,
            'customer_name'   => $cust_name,
            'ref_invoice_no'  => trim((string)$this->input->post('ref_invoice_no')),
            'qty'             => $qty,
            'due_return_date' => trim((string)$this->input->post('due_return_date')) ?: null,
            'deposit_amount'  => $dep,
            'remarks'         => trim((string)$this->input->post('remarks')),
            'created_by'      => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        $this->Erpmodulesmodel->log_audit('Reels', $mtype, $reel['reel_code'], "$mtype: $qty x {$reel['reel_name']} ($cust_name)");
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 5: QR SCAN DISPATCH & PHYSICAL STOCK AUDIT ================= */
    public function qr_audit()
    {
        $this->ensure_spa('Plantops/qr_audit');
        $cat = trim((string)$this->input->get_post('category')) ?: 'All';
        $data = array(
            'category'   => $cat,
            'stock_rows' => $this->Plantopsmodel->get_book_stock_for_audit($cat),
            'audits'     => $this->Plantopsmodel->get_audit_history(),
        );
        $this->load->view('plantops/qr_audit', $data);
    }

    public function qr_lookup()
    {
        header('Content-Type: application/json');
        $code = trim((string)$this->input->get_post('code'));
        $row = $this->Plantopsmodel->lookup_spool_by_code($code);
        if (empty($row)) {
            echo json_encode(array('status' => 'error', 'message' => 'Spool / QR code not found in QC records: ' . $code));
            return;
        }
        echo json_encode(array('status' => 'success', 'spool' => $row));
    }

    public function audit_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Plantopsmodel->cid();
        $pids  = (array)$this->input->post('product_id');
        $names = (array)$this->input->post('product_name');
        $books = (array)$this->input->post('book_qty');
        $physs = (array)$this->input->post('physical_qty');
        $rates = (array)$this->input->post('unit_rate');
        $rsns  = (array)$this->input->post('reason');
        $post_adj = intval($this->input->post('post_adjustment'));

        $items = array();
        $tot_v_kg = 0.0;
        $tot_v_val = 0.0;
        foreach ($pids as $i => $pid) {
            if (!isset($physs[$i]) || trim((string)$physs[$i]) === '') continue;
            $b = floatval($books[$i] ?? 0);
            $p = floatval($physs[$i]);
            $v = round($p - $b, 2);
            $r = floatval($rates[$i] ?? 0);
            $vv = round($v * $r, 2);
            $tot_v_kg += $v;
            $tot_v_val += $vv;
            $items[] = array(
                'product_id'   => intval($pid),
                'product_name' => trim((string)($names[$i] ?? '')),
                'book_qty'     => $b,
                'physical_qty' => $p,
                'variance_qty' => $v,
                'unit_rate'    => $r,
                'variance_val' => $vv,
                'reason'       => trim((string)($rsns[$i] ?? '')),
                'adjusted'     => $post_adj ? 1 : 0,
            );
        }
        if (empty($items)) {
            echo json_encode(array('status' => 'error', 'message' => 'Enter Physical Counted Qty for at least 1 product.'));
            return;
        }

        $ano = 'AUD-' . date('Ymd-His');
        $this->db->insert('erp_stock_audits', array(
            'company_id'         => $cid,
            'audit_no'           => $ano,
            'audit_date'         => date('Y-m-d'),
            'category'           => trim((string)$this->input->post('category')) ?: 'All',
            'total_items'        => count($items),
            'total_variance_kg'  => round($tot_v_kg, 2),
            'total_variance_val' => round($tot_v_val, 2),
            'status'             => $post_adj ? 'Adjusted' : 'Completed',
            'conducted_by'       => (string)($this->session->userdata('login_username') ?: 'Admin'),
            'remarks'            => trim((string)$this->input->post('remarks')),
        ));
        $aid = intval($this->db->insert_id());
        foreach ($items as &$it) {
            $it['audit_id'] = $aid;
            $this->db->insert('erp_stock_audit_items', $it);
        }
        $this->Erpmodulesmodel->log_audit('StockAudit', 'AUDIT', $ano, "Audited " . count($items) . " items (Net variance: {$tot_v_kg} Kg / Rs.{$tot_v_val})");
        echo json_encode(array('status' => 'success', 'audit_no' => $ano, 'variance_kg' => round($tot_v_kg, 2)));
    }

    /* ================= MACHINE OEE & SHIFT TARGET VS ACTUAL ================= */
    private function _ensure_oee_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS erp_machine_targets (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                machine_id INT NOT NULL,
                daily_target_kg DECIMAL(12,2) NOT NULL DEFAULT 500.00,
                planned_hours_per_day DECIMAL(5,2) NOT NULL DEFAULT 16.00,
                shifts_per_day INT NOT NULL DEFAULT 2,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_mt_mc (company_id, machine_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function oee()
    {
        $this->ensure_spa('Plantops/oee');
        $this->_ensure_oee_table();
        $cid  = $this->Plantopsmodel->cid();
        $from = trim((string)$this->input->get_post('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get_post('to_date')) ?: date('Y-m-d');
        $days = max(1, intval((strtotime($to) - strtotime($from)) / 86400) + 1);

        $machines = $this->db->query("
            SELECT mc_id, name, machine_code, process_stage, dept
            FROM machine_list
            WHERE COALESCE(status,'Active') NOT IN ('Delete','Rejected')
              AND LOWER(COALESCE(process_stage,'')) NOT IN ('bobbin winding','rewinding / packing','testing / qc','utility / auxiliary')
              AND LOWER(COALESCE(type,'')) NOT IN ('bobbin winder','rewinding / spooler','testing / qc machine','utility / compressor')
              AND LOWER(name) NOT LIKE '%air compressor%'
              AND LOWER(name) NOT LIKE '%rewinding%'
              AND LOWER(name) NOT LIKE '%spooling%'
              AND LOWER(name) NOT LIKE '%ttm%'
            ORDER BY name ASC
        ")->result_array();
        $trows = $this->db->get_where('erp_machine_targets', array('company_id' => $cid))->result_array();
        $tmap = array();
        foreach ($trows as $tr) $tmap[intval($tr['machine_id'])] = $tr;

        // Production by machine
        $pmap = array();
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT mc_id, COUNT(DISTINCT entry_date) AS active_days, COUNT(*) AS entries,
                       COALESCE(SUM(total_qty),0) AS prod_kg, COALESCE(SUM(scrap_qty),0) AS scrap_kg,
                       COALESCE(SUM(down_time),0) AS prod_down_min
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY mc_id
            ", array($from, $to))->result_array();
            foreach ($pr as $r) $pmap[intval($r['mc_id'])] = $r;
        }

        // Breakdown downtime by machine (maint_problem)
        $bmap = array();
        if ($this->db->table_exists('maint_problem')) {
            $br = $this->db->query("
                SELECT CAST(mc_no AS UNSIGNED) AS mc_id, COUNT(*) AS bd_cnt,
                       COALESCE(SUM(CAST(COALESCE(breakdown_total_time_in_min,0) AS DECIMAL(12,2))), 0) AS bd_min
                FROM maint_problem
                WHERE entry_date BETWEEN ? AND ? AND COALESCE(active,'') != 'Delete'
                GROUP BY CAST(mc_no AS UNSIGNED)
            ", array($from, $to))->result_array();
            foreach ($br as $r) $bmap[intval($r['mc_id'])] = $r;
        }

        $rows = array();
        $sum_target = 0; $sum_actual = 0; $sum_scrap = 0; $sum_down_hr = 0; $oee_acc = 0; $oee_cnt = 0;
        foreach ($machines as $m) {
            $mid = intval($m['mc_id']);
            $tg  = isset($tmap[$mid]) ? $tmap[$mid] : array('daily_target_kg' => 500, 'planned_hours_per_day' => 16, 'shifts_per_day' => 2);
            $pr  = isset($pmap[$mid]) ? $pmap[$mid] : array('active_days' => 0, 'entries' => 0, 'prod_kg' => 0, 'scrap_kg' => 0, 'prod_down_min' => 0);
            $bd  = isset($bmap[$mid]) ? $bmap[$mid] : array('bd_cnt' => 0, 'bd_min' => 0);

            $daily_tgt   = floatval($tg['daily_target_kg']);
            $plan_hrs_d  = max(1, floatval($tg['planned_hours_per_day']));
            $eff_days    = max(1, intval($pr['active_days']) > 0 ? intval($pr['active_days']) : $days);
            $period_tgt  = round($daily_tgt * $eff_days, 1);
            $planned_hrs = round($plan_hrs_d * $eff_days, 2);
            $down_hrs    = round((floatval($pr['prod_down_min']) + floatval($bd['bd_min'])) / 60.0, 2);
            $run_hrs     = max(0, $planned_hrs - $down_hrs);
            $actual_kg   = round(floatval($pr['prod_kg']), 2);
            $scrap_kg    = round(floatval($pr['scrap_kg']), 2);

            $avail_pct   = $planned_hrs > 0 ? round(min(100, ($run_hrs / $planned_hrs) * 100), 1) : 100.0;
            $perf_pct    = $period_tgt > 0 ? round(min(125, ($actual_kg / $period_tgt) * 100), 1) : 0.0;
            $qual_pct    = ($actual_kg + $scrap_kg) > 0 ? round(($actual_kg / ($actual_kg + $scrap_kg)) * 100, 1) : 100.0;
            $oee_pct     = ($actual_kg > 0) ? round(($avail_pct / 100.0) * (min(100, $perf_pct) / 100.0) * ($qual_pct / 100.0) * 100, 1) : 0.0;

            $sum_target += $period_tgt;
            $sum_actual += $actual_kg;
            $sum_scrap  += $scrap_kg;
            $sum_down_hr += $down_hrs;
            if ($actual_kg > 0) { $oee_acc += $oee_pct; $oee_cnt++; }

            $rows[] = array(
                'mc_id'          => $mid,
                'name'           => $m['name'],
                'machine_code'   => $m['machine_code'],
                'stage'          => $m['process_stage'] ?: $m['dept'],
                'daily_target'   => $daily_tgt,
                'planned_hrs_d'  => $plan_hrs_d,
                'shifts_per_day' => intval($tg['shifts_per_day']),
                'active_days'    => intval($pr['active_days']),
                'period_target'  => $period_tgt,
                'actual_kg'      => $actual_kg,
                'scrap_kg'       => $scrap_kg,
                'bd_cnt'         => intval($bd['bd_cnt']),
                'down_hrs'       => $down_hrs,
                'avail_pct'      => $avail_pct,
                'perf_pct'       => $perf_pct,
                'qual_pct'       => $qual_pct,
                'oee_pct'        => $oee_pct,
            );
        }

        // Date-wise Machine OEE breakdown & Daily Trend
        $daily_oee = array();
        $daily_agg = array();
        if ($this->db->table_exists('production_entry')) {
            $mc_name_idx = array();
            foreach ($machines as $m) $mc_name_idx[intval($m['mc_id'])] = $m['name'];
            $dr_rows = $this->db->query("
                SELECT entry_date, mc_id,
                       COALESCE(SUM(total_qty),0) AS kg,
                       COALESCE(SUM(scrap_qty),0) AS scrap,
                       COALESCE(SUM(down_time),0) AS dm,
                       COALESCE(SUM(shift_hours),0) AS sh
                FROM production_entry
                WHERE entry_date BETWEEN ? AND ?
                GROUP BY entry_date, mc_id
                ORDER BY entry_date DESC, mc_id ASC
            ", array($from, $to))->result_array();
            foreach ($dr_rows as $dr) {
                $mid = intval($dr['mc_id']);
                $tg  = isset($tmap[$mid]) ? $tmap[$mid] : array('daily_target_kg' => 500, 'planned_hours_per_day' => 16);
                $dt  = $dr['entry_date'];
                $kg  = round(floatval($dr['kg']), 1);
                $scr = round(floatval($dr['scrap']), 1);
                $dm  = floatval($dr['dm']);
                $ph  = max(1, floatval($dr['sh']) > 0 ? floatval($dr['sh']) : floatval($tg['planned_hours_per_day']));
                $rh  = max(0, $ph - ($dm / 60.0));
                $tgt = max(1, floatval($tg['daily_target_kg']));

                $av  = round(min(100, ($rh / $ph) * 100), 1);
                $pf  = round(min(125, ($kg / $tgt) * 100), 1);
                $ql  = ($kg + $scr) > 0 ? round(($kg / ($kg + $scr)) * 100, 1) : 100.0;
                $oee = ($kg > 0) ? round(($av / 100) * (min(100, $pf) / 100) * ($ql / 100) * 100, 1) : 0.0;

                $daily_oee[] = array(
                    'date' => $dt, 'mc_id' => $mid,
                    'mc_name' => $mc_name_idx[$mid] ?? ('M/C #' . $mid),
                    'target_kg' => $tgt, 'actual_kg' => $kg, 'scrap_kg' => $scr,
                    'down_hrs' => round($dm / 60.0, 2),
                    'avail' => $av, 'perf' => $pf, 'qual' => $ql, 'oee' => $oee,
                );
                if (!isset($daily_agg[$dt])) $daily_agg[$dt] = array('av' => 0, 'pf' => 0, 'ql' => 0, 'oee' => 0, 'kg' => 0, 'cnt' => 0);
                $daily_agg[$dt]['av']  += $av;
                $daily_agg[$dt]['pf']  += $pf;
                $daily_agg[$dt]['ql']  += $ql;
                $daily_agg[$dt]['oee'] += $oee;
                $daily_agg[$dt]['kg']  += $kg;
                $daily_agg[$dt]['cnt']++;
            }
        }
        ksort($daily_agg);
        $daily_trend = array();
        foreach ($daily_agg as $dt => $a) {
            $n = max(1, $a['cnt']);
            $daily_trend[] = array(
                'label' => date('d M', strtotime($dt)),
                'oee'   => round($a['oee'] / $n, 1),
                'avail' => round($a['av'] / $n, 1),
                'perf'  => round($a['pf'] / $n, 1),
                'qual'  => round($a['ql'] / $n, 1),
                'kg'    => round($a['kg'], 1),
            );
        }

        usort($rows, function($a, $b) { return $b['actual_kg'] <=> $a['actual_kg']; });
        $this->load->view('plantops/oee', array(
            'from_date'   => $from,
            'to_date'     => $to,
            'rows'        => $rows,
            'daily_oee'   => $daily_oee,
            'daily_trend' => $daily_trend,
            'avg_oee'     => $oee_cnt > 0 ? round($oee_acc / $oee_cnt, 1) : 0.0,
            'sum_target'  => round($sum_target, 1),
            'sum_actual'  => round($sum_actual, 1),
            'sum_scrap'   => round($sum_scrap, 1),
            'sum_down'    => round($sum_down_hr, 1),
        ));
    }

    public function oee_target_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_oee_table();
        $cid = $this->Plantopsmodel->cid();
        $mid = intval($this->input->post('machine_id'));
        $tgt = max(1, round(floatval($this->input->post('daily_target_kg')), 2));
        $hrs = max(1, min(24, round(floatval($this->input->post('planned_hours_per_day')), 2)));
        $shf = max(1, min(3, intval($this->input->post('shifts_per_day') ?: 2)));
        if ($mid <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid machine.')); return; }

        $this->db->query("
            INSERT INTO erp_machine_targets (company_id, machine_id, daily_target_kg, planned_hours_per_day, shifts_per_day)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE daily_target_kg = VALUES(daily_target_kg), planned_hours_per_day = VALUES(planned_hours_per_day), shifts_per_day = VALUES(shifts_per_day)
        ", array($cid, $mid, $tgt, $hrs, $shf));
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MOBILE QUICK FLOOR ENTRY HUB (SUPERVISOR & GATE PWA) ================= */
    public function floor_mobile()
    {
        $this->ensure_spa('Plantops/floor_mobile');
        $cid   = $this->Plantopsmodel->cid();
        $today = date('Y-m-d');
        $last_meter = $this->db->table_exists('energy_gate_reading')
            ? $this->db->query("SELECT * FROM energy_gate_reading WHERE company_id = ? ORDER BY reading_date DESC, id DESC LIMIT 1", array($cid))->row_array()
            : array();
        $recent_gates = $this->db->table_exists('erp_gate_vehicles')
            ? $this->db->query("SELECT * FROM erp_gate_vehicles WHERE company_id = ? AND entry_date = ? ORDER BY id DESC LIMIT 8", array($cid, $today))->result_array()
            : array();
        $this->load->view('plantops/floor_mobile', array(
            'last_meter'   => $last_meter ?: array(),
            'recent_gates' => $recent_gates,
        ));
    }

    public function floor_quick_meter_save()
    {
        header('Content-Type: application/json');
        if (!$this->db->table_exists('energy_gate_reading')) {
            echo json_encode(array('status' => 'error', 'message' => 'Energy meter module not initialized yet. Open Maintenance > Energy Meter Entry once.'));
            return;
        }
        $dt = trim((string)$this->input->post('reading_date')) ?: date('Y-m-d');
        $open = floatval($this->input->post('opening_kwh'));
        $close = floatval($this->input->post('closing_kwh'));
        if ($close <= 0 || $close < $open) {
            echo json_encode(array('status' => 'error', 'message' => 'Closing kWh must be >= Opening kWh.'));
            return;
        }
        $units = round($close - $open, 2);
        $rate = floatval($this->input->post('rate_per_unit') ?: 9.0);
        $cost = round($units * $rate, 2);
        $this->db->insert('energy_gate_reading', array(
            'company_id'         => $this->Plantopsmodel->cid(),
            'reading_date'       => $dt,
            'reading_time'       => date('H:i:s'),
            'meter_name'         => trim((string)$this->input->post('meter_name')) ?: 'Main Gate Meter',
            'prev_kwh'           => $open,
            'curr_kwh'           => $close,
            'multiplying_factor' => 1,
            'units_kwh'          => $units,
            'rate_per_unit'      => $rate,
            'total_cost'         => $cost,
            'recorded_by'        => (string)($this->session->userdata('login_username') ?: 'Floor'),
            'remarks'            => trim((string)$this->input->post('remarks')) ?: 'Quick Mobile Floor Entry',
            'save_by'            => (string)$this->session->userdata('login_emp_id'),
            'save_date'          => date('Y-m-d H:i:s'),
        ));
        echo json_encode(array('status' => 'success', 'units' => $units, 'message' => "Saved Gate Meter Reading: {$units} kWh!"));
    }
}
