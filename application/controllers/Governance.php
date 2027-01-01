<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Governance extends CI_Controller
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
        $this->load->model('Governancemodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /* ================= MODULE 10: SECURITY MAIN GATE REGISTER ================= */
    public function gate_register()
    {
        $this->ensure_spa('Governance/gate_register');
        $data = array(
            'vehicles' => $this->Governancemodel->get_vehicles(),
            'visitors' => $this->Governancemodel->get_visitors(),
        );
        $this->load->view('governance/gate_register', $data);
    }

    public function vehicle_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Governancemodel->cid();
        $veh = strtoupper(trim((string)$this->input->post('vehicle_no')));
        if ($veh === '') { echo json_encode(array('status' => 'error', 'message' => 'Vehicle No is required.')); return; }

        $gross = floatval($this->input->post('gross_wt_kg'));
        $tare  = floatval($this->input->post('tare_wt_kg'));
        $net   = ($gross > 0 && $tare > 0) ? round(abs($gross - $tare), 2) : floatval($this->input->post('net_wt_kg'));
        $gno   = 'GE-' . date('Ymd') . '-' . rand(100, 999);

        $this->db->insert('erp_gate_vehicles', array(
            'company_id'       => $cid,
            'gate_entry_no'    => $gno,
            'entry_date'       => date('Y-m-d'),
            'direction'        => trim((string)$this->input->post('direction')) ?: 'Incoming RM',
            'vehicle_no'       => $veh,
            'driver_name'      => trim((string)$this->input->post('driver_name')),
            'driver_mobile'    => trim((string)$this->input->post('driver_mobile')),
            'driver_dl'        => trim((string)$this->input->post('driver_dl')),
            'party_name'       => trim((string)$this->input->post('party_name')),
            'challan_inv_no'   => trim((string)$this->input->post('challan_inv_no')),
            'material_summary' => trim((string)$this->input->post('material_summary')),
            'gross_wt_kg'      => $gross,
            'tare_wt_kg'       => $tare,
            'net_wt_kg'        => $net,
            'in_time'          => date('Y-m-d H:i:s'),
            'status'           => 'Inside Plant',
            'guard_name'       => (string)($this->session->userdata('login_username') ?: 'Gate Security'),
            'remarks'          => trim((string)$this->input->post('remarks')),
        ));
        $this->Erpmodulesmodel->log_audit('SecurityGate', 'VEHICLE_IN', $gno, "Vehicle $veh entered ({$this->input->post('direction')}, Net: {$net} Kg)");
        echo json_encode(array('status' => 'success', 'gate_entry_no' => $gno));
    }

    public function vehicle_out()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $gross = floatval($this->input->post('gross_wt_kg'));
        $tare  = floatval($this->input->post('tare_wt_kg'));
        $upd = array('out_time' => date('Y-m-d H:i:s'), 'status' => 'Exited');
        if ($gross > 0) $upd['gross_wt_kg'] = $gross;
        if ($tare > 0)  $upd['tare_wt_kg']  = $tare;
        if ($gross > 0 && $tare > 0) $upd['net_wt_kg'] = round(abs($gross - $tare), 2);

        $this->db->where('id', $id)->where('company_id', $this->Governancemodel->cid())->update('erp_gate_vehicles', $upd);
        $this->Erpmodulesmodel->log_audit('SecurityGate', 'VEHICLE_OUT', '#' . $id, 'Vehicle gate-out recorded');
        echo json_encode(array('status' => 'success'));
    }

    public function visitor_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Governancemodel->cid();
        $vname = trim((string)$this->input->post('visitor_name'));
        if ($vname === '') { echo json_encode(array('status' => 'error', 'message' => 'Visitor Name required.')); return; }

        $pno = 'VIS-' . date('Ymd') . '-' . rand(100, 999);
        $this->db->insert('erp_gate_visitors', array(
            'company_id'      => $cid,
            'pass_no'         => $pno,
            'visit_date'      => date('Y-m-d'),
            'visitor_name'    => $vname,
            'visitor_company' => trim((string)$this->input->post('visitor_company')),
            'mobile'          => trim((string)$this->input->post('mobile')),
            'id_proof'        => trim((string)$this->input->post('id_proof')),
            'whom_to_meet'    => trim((string)$this->input->post('whom_to_meet')),
            'purpose'         => trim((string)$this->input->post('purpose')),
            'badge_no'        => trim((string)$this->input->post('badge_no')),
            'in_time'         => date('Y-m-d H:i:s'),
            'status'          => 'Inside',
        ));
        $this->Erpmodulesmodel->log_audit('SecurityGate', 'VISITOR_IN', $pno, "Visitor $vname entered to meet {$this->input->post('whom_to_meet')}");
        echo json_encode(array('status' => 'success', 'pass_no' => $pno));
    }

    public function visitor_out()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $this->db->where('id', $id)->where('company_id', $this->Governancemodel->cid())->update('erp_gate_visitors', array(
            'out_time' => date('Y-m-d H:i:s'),
            'status'   => 'Checked Out',
        ));
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 11: CUSTOMER COMPLAINT & ISO 8D / CAPA ================= */
    public function capa()
    {
        $this->ensure_spa('Governance/capa');
        $m = $this->Governancemodel->get_customers_products();
        $data = array(
            'capas'     => $this->Governancemodel->get_capas(),
            'customers' => $m['customers'],
            'products'  => $m['products'],
            'grades'    => $m['grades'],
            'spools'    => $m['spools'],
        );
        $this->load->view('governance/capa', $data);
    }

    public function capa_trace_ajax()
    {
        header('Content-Type: application/json');
        $res = $this->Governancemodel->get_capa_traceability(
            intval($this->input->get_post('capa_id')),
            trim((string)$this->input->get_post('spool_no')),
            trim((string)$this->input->get_post('invoice_no')),
            trim((string)$this->input->get_post('product_name')),
            trim((string)$this->input->get_post('grade_name'))
        );
        echo json_encode($res);
    }

    public function capa_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Governancemodel->cid();
        $id  = intval($this->input->post('id'));
        $cust_id = intval($this->input->post('customer_id'));
        $cust_name = trim((string)$this->input->post('customer_name'));
        if ($cust_id > 0 && $cust_name === '') {
            $c = $this->db->select('name')->get_where('customer', array('id' => $cust_id))->row_array();
            $cust_name = $c['name'] ?? '';
        }
        if ($cust_name === '') { echo json_encode(array('status' => 'error', 'message' => 'Customer name is required.')); return; }

        $st = trim((string)$this->input->post('status')) ?: 'Open';
        $cno = trim((string)$this->input->post('capa_no')) ?: ('CAPA-' . date('Ym') . '-' . rand(100, 999));

        $row = array(
            'company_id'           => $cid,
            'capa_no'              => $cno,
            'complaint_date'       => trim((string)$this->input->post('complaint_date')) ?: date('Y-m-d'),
            'customer_id'          => $cust_id,
            'customer_name'        => $cust_name,
            'invoice_no'           => trim((string)$this->input->post('invoice_no')),
            'product_name'         => trim((string)$this->input->post('product_name')),
            'grade_name'           => trim((string)$this->input->post('grade_name')),
            'spool_batch_no'       => trim((string)$this->input->post('spool_batch_no')),
            'affected_qty_kg'      => floatval($this->input->post('affected_qty_kg')),
            'severity'             => trim((string)$this->input->post('severity')) ?: 'Major',
            'defect_category'      => trim((string)$this->input->post('defect_category')) ?: 'Tensile / BL',
            'd2_problem_desc'      => trim((string)$this->input->post('d2_problem_desc')),
            'd3_containment'       => trim((string)$this->input->post('d3_containment')),
            'd4_root_cause'        => trim((string)$this->input->post('d4_root_cause')),
            'd5_corrective_action' => trim((string)$this->input->post('d5_corrective_action')),
            'd6_preventive_action' => trim((string)$this->input->post('d6_preventive_action')),
            'owner_name'           => trim((string)$this->input->post('owner_name')) ?: 'QC Head',
            'target_close_date'    => trim((string)$this->input->post('target_close_date')) ?: date('Y-m-d', strtotime('+7 days')),
            'actual_close_date'    => ($st === 'Closed') ? date('Y-m-d') : null,
            'status'               => $st,
            'created_by'           => (string)($this->session->userdata('login_username') ?: 'Admin'),
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_capa_complaints', $row);
        } else {
            $this->db->insert('erp_capa_complaints', $row);
        }
        $this->Erpmodulesmodel->log_audit('CAPA', $id > 0 ? 'UPDATE' : 'CREATE', $cno, "CAPA $cno for $cust_name ($st)");
        echo json_encode(array('status' => 'success', 'capa_no' => $cno));
    }

    public function capa_close()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $rc = trim((string)$this->input->post('root_cause'));
        $ca = trim((string)$this->input->post('corrective'));
        $upd = array('status' => 'Closed', 'actual_close_date' => date('Y-m-d'));
        if ($rc !== '') $upd['d4_root_cause'] = $rc;
        if ($ca !== '') $upd['d5_corrective_action'] = $ca;
        $this->db->where('id', $id)->where('company_id', $this->Governancemodel->cid())->update('erp_capa_complaints', $upd);
        $this->Erpmodulesmodel->log_audit('CAPA', 'CLOSE', '#' . $id, "Closed CAPA #$id");
        echo json_encode(array('status' => 'success'));
    }

    public function capa_print($id = 0)
    {
        $cid = $this->Governancemodel->cid();
        $id = intval($id);
        $c = array();
        if ($id > 0) {
            $c = $this->db->get_where('erp_capa_complaints', array('id' => $id, 'company_id' => $cid))->row_array();
            if (empty($c)) { show_404(); return; }
        }
        $company = $this->db->query("SELECT * FROM company WHERE company_id = ? LIMIT 1", array($cid))->row_array() ?: array();
        $all_capas = $this->db->query("SELECT id, capa_no, complaint_date, customer_name, product_name, status FROM erp_capa_complaints WHERE company_id = ? ORDER BY id DESC LIMIT 50", array($cid))->result_array();
        $whywhy = array();
        if ($id > 0 && $this->db->table_exists('erp_why_why')) {
            $whywhy = $this->db->get_where('erp_why_why', array('source_type' => 'capa', 'source_id' => $id, 'company_id' => $cid))->row_array() ?: array();
        }
        $fishbone = array();
        if ($id > 0 && $this->db->table_exists('erp_fishbone')) {
            $fishbone = $this->db->get_where('erp_fishbone', array('capa_id' => $id, 'company_id' => $cid))->row_array() ?: array();
        }
        $this->load->view('governance/capa_print', array(
            'c'         => $c,
            'company'   => $company,
            'all_capas' => $all_capas,
            'whywhy'    => $whywhy,
            'fishbone'  => $fishbone,
            'is_blank'  => ($id <= 0),
        ));
    }

    /* ================= MODULE 12: BACKUP, COMPLIANCE LICENSES & GLOBAL AUDIT ================= */
    public function system_hub()
    {
        $this->ensure_spa('Governance/system_hub');
        $mod = trim((string)$this->input->get_post('module'));
        $q   = trim((string)$this->input->get_post('q'));
        $data = array(
            'licenses' => $this->Governancemodel->get_licenses(),
            'audits'   => $this->Governancemodel->get_audit_logs($mod, $q),
            'backups'  => $this->Governancemodel->get_backups(),
            'filter_m' => $mod,
            'filter_q' => $q,
            'db_name'  => $this->db->database,
        );
        $this->load->view('governance/system_hub', $data);
    }

    public function license_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Governancemodel->cid();
        $name = trim((string)$this->input->post('license_name'));
        $exp  = trim((string)$this->input->post('expiry_date'));
        if ($name === '' || $exp === '') { echo json_encode(array('status' => 'error', 'message' => 'License Name & Expiry Date required.')); return; }

        $this->db->insert('erp_compliance_licenses', array(
            'company_id'         => $cid,
            'license_name'       => $name,
            'category'           => trim((string)$this->input->post('category')) ?: 'Statutory',
            'license_no'         => trim((string)$this->input->post('license_no')),
            'authority'          => trim((string)$this->input->post('authority')),
            'issue_date'         => trim((string)$this->input->post('issue_date')) ?: date('Y-m-d'),
            'expiry_date'        => $exp,
            'renewal_cost'       => floatval($this->input->post('renewal_cost')),
            'responsible_person' => trim((string)$this->input->post('responsible_person')),
            'alert_days_before'  => max(1, intval($this->input->post('alert_days_before') ?: 30)),
            'status'             => ($exp < date('Y-m-d')) ? 'Expired' : 'Active',
            'remarks'            => trim((string)$this->input->post('remarks')),
        ));
        $this->Erpmodulesmodel->log_audit('Compliance', 'CREATE', $name, "Added compliance tracker: $name (Exp: $exp)");
        echo json_encode(array('status' => 'success'));
    }

    public function license_delete()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $this->Governancemodel->cid())->delete('erp_compliance_licenses');
            $this->Erpmodulesmodel->log_audit('Compliance', 'DELETE', '#' . $id, 'Deleted compliance record #' . $id);
        }
        echo json_encode(array('status' => 'success'));
    }

    public function download_db_backup()
    {
        if (function_exists('set_time_limit')) @set_time_limit(180);
        if (function_exists('ini_set')) @ini_set('memory_limit', '256M');

        $dump = $this->Governancemodel->generate_sql_dump();
        $sql = $dump['sql'];
        $use_gz = function_exists('gzencode');
        $payload = $use_gz ? gzencode($sql, 6) : $sql;
        $fname = 'metalcore_backup_' . date('Ymd_His') . ($use_gz ? '.sql.gz' : '.sql');

        $this->db->insert('erp_db_backups', array(
            'company_id'   => $this->Governancemodel->cid(),
            'file_name'    => $fname,
            'size_kb'      => round(strlen($payload) / 1024, 2),
            'tables_count' => $dump['tables_count'],
            'created_by'   => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        $this->Erpmodulesmodel->log_audit('SystemBackup', 'BACKUP', $fname, "Downloaded DB backup ($fname, {$dump['tables_count']} tables)");

        header('Content-Type: ' . ($use_gz ? 'application/gzip' : 'application/sql'));
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . strlen($payload));
        echo $payload;
        exit;
    }

    public function sync_menus_now()
    {
        header('Content-Type: application/json');
        $this->Erpmodulesmodel->sync_menus();
        echo json_encode(array('status' => 'success', 'message' => 'All 12 modules tables & ERP menus synced! Reload page to see menus.'));
    }
}
