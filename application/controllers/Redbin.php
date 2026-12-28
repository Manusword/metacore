<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Redbin extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Redbinmodel');
    }

    private function require_login($json = false)
    {
        if (!$this->session->userdata('login_emp_id') && !$this->session->userdata('login_username')) {
            if ($json) {
                header('Content-Type: application/json');
                echo json_encode(array('ok' => false, 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
            exit;
        }
    }

    public function index()
    {
        $this->require_login(false);
        $from = trim((string)$this->input->get_post('from_date'));
        $to   = trim((string)$this->input->get_post('to_date'));
        $filters = array(
            'mc_id'           => intval($this->input->get_post('mc_id')),
            'defect_category' => trim((string)$this->input->get_post('defect_category')),
            'status'          => trim((string)$this->input->get_post('status')),
        );
        $data = $this->Redbinmodel->get_dashboard($from, $to, $filters);
        $data['filters'] = $filters;
        $this->load->view('redbin/index', $data);
    }

    public function save()
    {
        $this->require_login(true);
        header('Content-Type: application/json');
        $res = $this->Redbinmodel->save_entry($this->input->post(null, true));
        echo json_encode($res);
    }

    public function close_item()
    {
        $this->require_login(true);
        header('Content-Type: application/json');
        $id  = intval($this->input->post('id'));
        $act = trim((string)$this->input->post('corrective_action'));
        echo json_encode($this->Redbinmodel->close_entry($id, $act));
    }

    public function delete_item()
    {
        $this->require_login(true);
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        echo json_encode($this->Redbinmodel->delete_entry($id));
    }

    public function print_sheet()
    {
        $this->require_login(false);
        $from = trim((string)$this->input->get('from_date'));
        $to   = trim((string)$this->input->get('to_date'));
        $data = $this->Redbinmodel->get_dashboard($from, $to, array());
        $data['company'] = $this->Redbinmodel->get_company_info();
        $this->load->model('Isomodel');
        $data['doc'] = $this->Isomodel->get_doc_meta('MCI-QC-RBA-01');
        $this->load->view('redbin/print_sheet', $data);
    }
}
