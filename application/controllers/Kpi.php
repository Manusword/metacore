<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Kpi extends CI_Controller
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
        $this->load->model('Kpimodel');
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
        $this->dashboard();
    }

    public function dashboard()
    {
        $this->ensure_spa('Kpi/dashboard');
        $month = trim((string)$this->input->get_post('month')) ?: date('Y-m');
        $data = array(
            'company' => $this->Kpimodel->get_company_info(),
            'kpi'     => $this->Kpimodel->get_kpi_dashboard($month),
        );
        $this->load->view('kpi/dashboard', $data);
    }

    public function save_target()
    {
        header('Content-Type: application/json');
        $this->Kpimodel->ensure_tables();
        $cid  = $this->Kpimodel->cid();
        $code = trim((string)$this->input->post('kpi_code'));
        if ($code === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid KPI code.'));
            return;
        }
        $due = trim((string)$this->input->post('due_date'));
        $payload = array(
            'target_val'    => floatval($this->input->post('target_val')),
            'owner_name'    => trim((string)$this->input->post('owner_name')),
            'action_plan'   => trim((string)$this->input->post('action_plan')),
            'due_date'      => ($due !== '') ? $due : null,
            'action_status' => trim((string)$this->input->post('action_status')) ?: 'Open',
        );
        $this->db->where('company_id', $cid)->where('kpi_code', $code)->update('kpi_targets', $payload);
        echo json_encode(array('status' => 'success', 'message' => 'KPI target & action plan updated!'));
    }

    public function print_report()
    {
        $month = trim((string)$this->input->get('month')) ?: date('Y-m');
        $data = array(
            'company' => $this->Kpimodel->get_company_info(),
            'kpi'     => $this->Kpimodel->get_kpi_dashboard($month),
        );
        $this->load->view('kpi/print_report', $data);
    }
}
