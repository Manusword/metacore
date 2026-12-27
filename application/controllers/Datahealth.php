<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Factory Data Health & Missing-Data Control Center.
 * Page: showPage('Datahealth/index')
 */
class Datahealth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'ok' => false, 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->helper('accounting');
        $this->load->model('Datahealthmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    private function json($arr)
    {
        // release the session lock so other pages are not blocked
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        header('Content-Type: application/json');
        echo json_encode($arr);
        exit;
    }

    private function require_post()
    {
        if ($this->input->method() !== 'post') {
            $this->json(array('ok' => false, 'message' => 'POST required.'));
        }
    }

    public function index()
    {
        $this->ensure_spa('Datahealth/index');
        $this->Datahealthmodel->ensure_tables();
        $cid = $this->Datahealthmodel->cid();
        $scan = $this->Datahealthmodel->scan($cid);
        $this->Datahealthmodel->clear_quick_cache($cid);
        $data = array(
            'scan'     => $scan,
            'autofill' => $this->Datahealthmodel->autofill_preview(),
            'history'  => $this->Datahealthmodel->fix_history($cid),
        );
        $this->load->view('datahealth/index', $data);
    }

    /** Lightweight JSON summary (score + counts) for widgets. */
    public function summary_json()
    {
        $this->json(array('ok' => true, 'data' => $this->Datahealthmodel->quick_counts(0, 120)));
    }

    /** Dry-run preview of one rule (what will change). */
    public function autofill_preview()
    {
        $rule = trim((string)$this->input->post_get('rule'));
        $this->json(array('ok' => true, 'rules' => $this->Datahealthmodel->autofill_preview($rule)));
    }

    /** Execute one rule ('all' runs every rule in dependency order). Logged & reversible. */
    public function autofill_run()
    {
        $this->require_post();
        $rule = trim((string)$this->input->post('rule'));
        if ($rule === 'all') {
            $res = array(); $cells = 0;
            foreach (array('rm_rate', 'pe_plan_link', 'pe_spec_fill') as $r) {
                $x = $this->Datahealthmodel->autofill_run($r);
                $res[$r] = $x;
                $cells += intval($x['cells'] ?? 0);
            }
            $this->json(array('ok' => true, 'cells' => $cells, 'results' => $res,
                'message' => $cells . ' field(s) auto-filled across all safe rules. Undo from the history list if needed.'));
        }
        $this->json($this->Datahealthmodel->autofill_run($rule));
    }

    public function autofill_undo()
    {
        $this->require_post();
        $batch = trim((string)$this->input->post('batch'));
        if ($batch === '') $this->json(array('ok' => false, 'message' => 'Batch id missing.'));
        $this->json($this->Datahealthmodel->autofill_undo($batch));
    }
}
