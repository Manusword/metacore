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
}
