<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Smartops extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'message' => 'Session expired.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Smartopsmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    public function index()
    {
        $this->hub();
    }

    public function hub()
    {
        $this->ensure_spa('Smartops/hub');
        $month = trim((string)$this->input->get_post('month')) ?: date('Y-m');
        $data = array(
            'hub' => $this->Smartopsmodel->get_hub_data($month),
            'tab' => trim((string)$this->input->get_post('tab')) ?: 'profit',
        );
        $this->load->view('smartops/hub', $data);
    }

    public function save_energy()
    {
        header('Content-Type: application/json');
        $this->Smartopsmodel->ensure_tables();
        $cid   = $this->Smartopsmodel->cid();
        $mo    = trim((string)$this->input->post('log_month')) ?: date('Y-m');
        $kwh   = floatval($this->input->post('units_kwh'));
        $rate  = floatval($this->input->post('rate_per_kwh')) ?: 8.50;
        $kg    = max(1, floatval($this->input->post('prod_kg')));
        $bill  = round($kwh * $rate, 2);
        $cpkg  = round($bill / $kg, 2);

        $this->db->query("
            INSERT INTO erp_energy_logs (company_id, log_month, units_kwh, rate_per_kwh, total_bill, prod_kg, cost_per_kg, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE units_kwh=VALUES(units_kwh), rate_per_kwh=VALUES(rate_per_kwh), total_bill=VALUES(total_bill), prod_kg=VALUES(prod_kg), cost_per_kg=VALUES(cost_per_kg), notes=VALUES(notes)
        ", array($cid, $mo, $kwh, $rate, $bill, $kg, $cpkg, trim((string)$this->input->post('notes'))));

        // Live sync into coq_settings.power_per_kg
        if ($this->db->table_exists('coq_settings') && $cpkg > 0) {
            $this->db->where('company_id', $cid)->update('coq_settings', array('power_per_kg' => $cpkg));
        }
        echo json_encode(array('status' => 'success', 'cost_per_kg' => $cpkg, 'message' => "Saved! Power cost ₹{$cpkg}/Kg synced to COQ Dashboard."));
    }

    public function save_tooling()
    {
        header('Content-Type: application/json');
        $this->Smartopsmodel->ensure_tables();
        $cid  = $this->Smartopsmodel->cid();
        $id   = intval($this->input->post('id'));
        $code = strtoupper(trim((string)$this->input->post('tool_code')));
        $name = trim((string)$this->input->post('tool_name'));
        if ($code === '' || $name === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Tool Code and Name required.'));
            return;
        }
        $payload = array(
            'company_id'     => $cid,
            'tool_code'      => $code,
            'tool_name'      => $name,
            'machine_name'   => trim((string)$this->input->post('machine_name')),
            'rated_life_mtr' => max(1, floatval($this->input->post('rated_life_mtr'))),
            'used_mtr'       => max(0, floatval($this->input->post('used_mtr'))),
            'remarks'        => trim((string)$this->input->post('remarks')),
            'status'         => trim((string)$this->input->post('status')) ?: 'Active',
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_tooling_life', $payload);
        } else {
            $payload['installed_date'] = date('Y-m-d');
            $this->db->insert('erp_tooling_life', $payload);
        }
        echo json_encode(array('status' => 'success', 'message' => 'Tooling record saved!'));
    }

    public function trace_ajax()
    {
        header('Content-Type: application/json');
        $q = trim((string)$this->input->get_post('q'));
        echo json_encode($this->Smartopsmodel->trace_lot($q));
    }

    public function send_mis_telegram()
    {
        header('Content-Type: application/json');
        $this->load->model('Isomodel');
        $hub = $this->Smartopsmodel->get_hub_data(date('Y-m'));
        $ok = method_exists($this->Isomodel, 'send_iso_telegram') ? $this->Isomodel->send_iso_telegram($hub['mis_text']) : false;
        echo json_encode(array('status' => $ok ? 'success' : 'error', 'message' => $ok ? 'Daily MIS Digest sent on Telegram!' : 'Telegram bot not configured or send failed (preview shown above).'));
    }
}
