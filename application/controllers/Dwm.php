<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dwm extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('ok' => false, 'error' => 'Not logged in'));
                exit;
            }
            redirect('welcome/');
        }
        $this->load->model('Dwmmodel');
    }

    public function index()
    {
        $this->checklist();
    }

    public function checklist()
    {
        $today = trim((string)$this->input->get('date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $today)) $today = date('Y-m-d');
        $data['checklist'] = $this->Dwmmodel->get_today_checklist($today);
        $data['all_tasks'] = $this->Dwmmodel->get_all_tasks();
        $this->load->view('dwm/checklist', $data);
    }

    public function summary()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $res = $this->Dwmmodel->get_today_checklist();
        $res['ok'] = true;
        echo json_encode($res);
    }

    public function toggle()
    {
        header('Content-Type: application/json');
        $res = $this->Dwmmodel->toggle_item(
            $this->input->post('task_id'),
            $this->input->post('period_key'),
            $this->input->post('scheduled_date'),
            $this->input->post('checked')
        );
        echo json_encode($res);
    }

    public function tasks()
    {
        @session_write_close();
        header('Content-Type: application/json');
        echo json_encode(array('ok' => true, 'tasks' => $this->Dwmmodel->get_all_tasks()));
    }

    public function save_task()
    {
        header('Content-Type: application/json');
        echo json_encode($this->Dwmmodel->save_task($this->input->post()));
    }

    public function delete_task()
    {
        header('Content-Type: application/json');
        echo json_encode($this->Dwmmodel->delete_task($this->input->post('id')));
    }

    public function calendar()
    {
        $ym = trim((string)$this->input->get('ym'));
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) $ym = date('Y-m');
        $data['ym'] = $ym;
        $this->load->view('dwm/calendar', $data);
    }

    public function calendar_json()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $ym = trim((string)$this->input->get('ym'));
        echo json_encode($this->Dwmmodel->get_calendar_month($ym));
    }

    public function calendar_add_event()
    {
        header('Content-Type: application/json');
        echo json_encode($this->Dwmmodel->add_calendar_event(
            $this->input->post('date'),
            $this->input->post('title'),
            $this->input->post('dept')
        ));
    }
}
