<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ai extends CI_Controller {

    public function __construct()
    {
        parent::__construct();
        if (!is_cli() && !$this->session->userdata('login_emp_id') && !$this->session->userdata('login_username')) {
            if ($this->input->is_ajax_request() || $_SERVER['REQUEST_METHOD'] === 'POST') {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('ok' => false, 'status' => 'error', 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
            exit;
        }
        $this->load->model('Base');
        $this->load->model('Aimodel');
    }

    public function index()
    {
        redirect('welcome/');
    }

    // Function to handle /ask endpoint using configured ERP AI Settings (no hardcoded keys)
    public function ask($aidata, $dataname, $question, $previousResponse = null, $feedback = null)
    {
        $cid = intval($this->session->userdata('company_id')) ?: 1;
        $cfg = $this->Aimodel->get_settings($cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));
        $base_url = trim((string)($cfg['llm_base_url'] ?? ''));

        if ($api_key === '') {
            echo '<div class="alert alert-warning">AI API Key is not configured. Open <b>AI Copilot &amp; API Hub &rarr; AI Settings</b> to save your API Key.</div>';
            return;
        }

        if (empty($aidata)) {
            echo json_encode(array('message' => 'No data found'));
            return;
        }

        $data = array();
        if (is_array($aidata)) {
            foreach ($aidata as $k => $row) {
                $data[$k] = $row;
            }
        } else {
            $data[] = $aidata;
        }
        $payloadText = json_encode($data, JSON_UNESCAPED_UNICODE);
        if ($payloadText === false || $payloadText === '' || $payloadText === '[]') {
            echo 'Data not available. Please fetch the Data first.';
            return;
        }
        if (strlen($payloadText) > 120000) {
            $payloadText = substr($payloadText, 0, 120000) . '...[truncated]';
        }

        $sys_prompt = "You are Metalcore Industries ERP AI Analyst (Wire Rope & Strand manufacturing factory). "
            . "Treat numeric strings as numbers. Format dates as DD-MM-YYYY. "
            . "Return ONLY valid JSON with exact key {\"html\": \"...\"} where \"html\" contains clean, well-formatted HTML & inline CSS (tables/cards/summary, NO <script> tags) answering the user's question with data and a brief explanation.";

        $user_parts = array(
            "Question: " . trim((string)$question),
            "Dataset (" . trim((string)$dataname) . "): " . $payloadText,
        );
        if (!empty($previousResponse)) {
            $user_parts[] = "Previous Response: " . trim((string)$previousResponse);
        }
        if (!empty($feedback)) {
            $user_parts[] = "Correction / Calculation Method: " . trim((string)$feedback);
        }

        $res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys_prompt, implode("\n\n", $user_parts), '', '', $base_url);
        if (empty($res['ok'])) {
            http_response_code(502);
            echo '<div class="alert alert-danger">AI Provider Error: ' . htmlspecialchars((string)($res['error'] ?? 'Unable to reach AI provider'), ENT_QUOTES, 'UTF-8') . '</div>';
            return;
        }

        $raw = trim((string)($res['text'] ?? ''));
        $raw_clean = preg_replace('/^```(?:json|html)?\s*/i', '', $raw);
        $raw_clean = preg_replace('/\s*```$/', '', $raw_clean);
        $parsed = json_decode($raw_clean, true);
        $html = (is_array($parsed) && isset($parsed['html'])) ? (string)$parsed['html'] : $raw_clean;
        // Strip any script tags for XSS safety
        $html = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $html);
        echo $html;
    }

    public function ask_qus_from_ai()
    {
        if (isset($_REQUEST['search1'])) {
            $from_date     = $this->Base->change_date_ymd($_REQUEST['search_date1'] ?? '');
            $to_date       = $this->Base->change_date_ymd($_REQUEST['search_date2'] ?? '');
            $departments   = isset($_REQUEST['department']) ? (array)$_REQUEST['department'] : array();
            $question      = (string)($_REQUEST['question'] ?? '');
            $last_response = (string)($_REQUEST['last_response'] ?? '');
            $feedback      = (string)($_REQUEST['feedback'] ?? '');

            $parameter = array('from_date' => $from_date, 'to_date' => $to_date);
            $result    = array();
            $dataname  = 'ERP Department Data';

            if (!empty($departments)) {
                foreach ($departments as $department) {
                    if ($department === 'Payment') {
                        $dataname = 'Customer payment & accounts summary data';
                        $result['customer_payment_data'][] = method_exists($this->Aimodel, 'payment_cr_dr')
                            ? $this->Aimodel->payment_cr_dr($parameter)
                            : $this->Aimodel->run_query('accounts_summary', $parameter);
                    } elseif ($department === 'Production') {
                        $dataname = 'Wire Rope & Strand Production data';
                        $result['production_data'][] = method_exists($this->Aimodel, 'production')
                            ? $this->Aimodel->production($parameter)
                            : $this->Aimodel->run_query('production_report', $parameter);
                    } elseif ($department === 'Maintenance') {
                        $dataname = 'Maintenance & machine breakdown data';
                        $result['maintenance_data'][] = method_exists($this->Aimodel, 'maintenance')
                            ? $this->Aimodel->maintenance($parameter)
                            : $this->Aimodel->run_query('breakdowns', $parameter);
                    } else {
                        $qres = $this->Aimodel->run_query(strtolower((string)$department), $parameter);
                        if (empty($qres['error'])) {
                            $dataname = $department . ' data';
                            $result[strtolower((string)$department) . '_data'][] = $qres;
                        } else {
                            $dataname = "No Data Found for {$department}.";
                            $result['no_data_found'][] = "No data found for {$department}.";
                        }
                    }
                }
            } else {
                $dataname = 'No Departments Selected.';
                $result['no_data_selected'][] = 'Please select at least one department.';
            }

            $this->ask($result, $dataname, $question, $last_response, $feedback);
        } else {
            echo 'No data found';
            exit;
        }
    }

    public function ask_qus_from_ai_popup_model()
    {
        if (isset($_REQUEST['search1'])) {
            $htmlData      = (string)($_REQUEST['htmlData'] ?? '');
            $question      = (string)($_REQUEST['question'] ?? '');
            $last_response = (string)($_REQUEST['last_response'] ?? '');
            $feedback      = '';

            $dataname = 'This is the raw HTML data';
            $result   = array('erp_page_data' => array($htmlData));

            $this->ask($result, $dataname, $question, $last_response, $feedback);
        } else {
            echo 'No data found';
            exit;
        }
    }

}
