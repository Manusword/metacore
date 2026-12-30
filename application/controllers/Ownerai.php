<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * First-Time Factory Owner AI Co-Pilot ("Owner Command & Decision Center")
 * Accessible via `showPage('Ownerai/index')`
 */
class Ownerai extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array(
                    'ok'    => false,
                    'error' => 'Session expired. Please login again.',
                ));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Owneraimodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /**
     * Main Owner Command & Decision Center page.
     * IMPORTANT: Runs ONLY fast DB queries (<200ms) — ZERO automatic LLM calls on page load.
     */
    public function index()
    {
        $this->ensure_spa('Ownerai/index');
        $cid = $this->Owneraimodel->cid();
        $data = $this->Owneraimodel->get_owner_command_data($cid);
        $data['presets'] = $this->Owneraimodel->get_preset_questions();
        $this->load->view('ownerai/index', $data);
    }

    /**
     * On-Demand AI Decision Advisor endpoint (strictly button-triggered AJAX POST).
     */
    public function ask_ai()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            echo json_encode(array('ok' => false, 'error' => 'POST request required.'));
            return;
        }

        $preset_key      = trim((string)$this->input->post('preset_key'));
        $custom_question = trim((string)$this->input->post('question'));

        if (strlen($custom_question) > 600) {
            $custom_question = substr($custom_question, 0, 600);
        }

        $cid = $this->Owneraimodel->cid();
        $res = $this->Owneraimodel->ask_owner_advisor($preset_key, $custom_question, $cid);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Ultra-fast (<40ms pure SQL, ZERO LLM calls) Context-Aware Connected Reports & Live AI Pulse
     * for EVERY ERP page loaded via showPage(route).
     */
    public function page_context()
    {
        @session_write_close();
        header('Content-Type: application/json; charset=utf-8');
        $route = trim((string)$this->input->get_post('route'));
        $cid   = $this->Owneraimodel->cid();
        $res   = $this->Owneraimodel->get_page_copilot_context($route, $cid);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    }

    /**
     * On-demand Context-Aware Page AI Decision Advisor (AJAX POST from any page's AI Drawer).
     */
    public function ask_page_ai()
    {
        @session_write_close();
        header('Content-Type: application/json; charset=utf-8');
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            echo json_encode(array('ok' => false, 'error' => 'POST request required.'));
            return;
        }
        $route    = trim((string)$this->input->post('route'));
        $question = trim((string)$this->input->post('question'));
        if (strlen($question) > 600) {
            $question = substr($question, 0, 600);
        }
        $cid = $this->Owneraimodel->cid();
        $res = $this->Owneraimodel->ask_page_copilot($route, $question, $cid);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    }
}
