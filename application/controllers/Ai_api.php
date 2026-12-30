<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Unified AI REST Gateway & Vision Copilot Controller
 * - OpenAPI 3.1 Spec:   GET  index.php/Ai_api/openapi
 * - Tool Catalog:       GET  index.php/Ai_api/tools
 * - Master Context:     GET  index.php/Ai_api/context
 * - Live Reports:       POST index.php/Ai_api/query
 * - Execute Entry:      POST index.php/Ai_api/execute  (mode: preview | commit)
 * - Photo/Chat AI:      POST index.php/Ai_api/vision_extract
 */
class Ai_api extends CI_Controller
{
    private $auth_actor  = 'AI';
    private $auth_source = 'API';
    private $auth_cid    = 1;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Aimodel');

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Idempotency-Key, X-Event-UID, X-Device-ID');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(200);
            exit;
        }
    }

    private function json_out($data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    private function get_json_body()
    {
        $raw = file_get_contents('php://input');
        if ($raw && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) return $dec;
        }
        return $this->input->post(null, false) ?: array();
    }

    private function require_auth($require_session_only = false)
    {
        $sess_user = $this->session->userdata('login_username');
        $sess_cid  = intval($this->session->userdata('company_id'));
        @session_write_close();

        if (!empty($sess_user)) {
            $this->auth_actor  = (string)$sess_user;
            $this->auth_source = 'Web Copilot';
            $this->auth_cid    = $sess_cid > 0 ? $sess_cid : 1;
            $_SESSION['company_id'] = $this->auth_cid;
            $this->Aimodel->set_active_cid($this->auth_cid);
            return true;
        }
        if ($require_session_only) {
            $this->json_out(array('ok' => false, 'error' => 'ERP login session required.'), 401);
        }

        // Check X-API-Key, Authorization Bearer, or ?api_key=
        $key = '';
        if (!empty($_SERVER['HTTP_X_API_KEY'])) {
            $key = trim((string)$_SERVER['HTTP_X_API_KEY']);
        } elseif (!empty($_SERVER['HTTP_AUTHORIZATION']) && stripos($_SERVER['HTTP_AUTHORIZATION'], 'Bearer ') === 0) {
            $key = trim(substr($_SERVER['HTTP_AUTHORIZATION'], 7));
        } elseif ($this->input->get('api_key')) {
            $key = trim((string)$this->input->get('api_key'));
        }

        $cfg = $this->Aimodel->verify_api_key($key);
        if ($cfg) {
            $this->auth_actor  = 'External AI';
            $this->auth_source = 'External API';
            $this->auth_cid    = intval($cfg['company_id']) ?: 1;
            $_SESSION['company_id'] = $this->auth_cid;
            $this->Aimodel->set_active_cid($this->auth_cid);
            return true;
        }

        $this->json_out(array('ok' => false, 'error' => 'Unauthorized. Pass valid X-API-Key header or login to Metalcore ERP.'), 401);
    }

    /* ---------- 1. OPENAPI 3.1 SPEC ---------- */
    public function openapi()
    {
        $this->json_out($this->Aimodel->get_openapi_spec(base_url()));
    }

    /* ---------- 2. TOOL CATALOG ---------- */
    public function tools()
    {
        $this->require_auth();
        $this->json_out(array(
            'ok'    => true,
            'count' => count($this->Aimodel->get_tool_definitions()),
            'tools' => $this->Aimodel->get_tool_definitions()
        ));
    }

    /* ---------- 3. MASTER CONTEXT PACK ---------- */
    public function context()
    {
        $this->require_auth();
        $hint = trim((string)($this->input->get('module_hint') ?? 'auto')) ?: 'auto';
        $this->json_out(array(
            'ok'      => true,
            'context' => $this->Aimodel->get_master_context($this->auth_cid, $hint)
        ));
    }

    /* ---------- 4. UNIFIED REPORT / QUERY ENDPOINT ---------- */
    public function query()
    {
        $this->require_auth();
        $body   = $this->get_json_body();
        $report = trim((string)($body['report'] ?? ($this->input->get('report') ?? '')));
        if ($report === '') {
            $this->json_out(array('ok' => false, 'error' => 'Missing report parameter. Example: production_report, pending_orders, stock_store, dispatch_report, timeline.'), 400);
        }
        $params = array_merge($this->input->get(null, false) ?: array(), $body);
        $res    = $this->Aimodel->run_query($report, $params);
        $ok     = !isset($res['error']);
        $this->json_out(array('ok' => $ok, 'result' => $res), $ok ? 200 : 400);
    }

    /* ---------- 5. UNIFIED PREVIEW / COMMIT ENTRY EXECUTION ---------- */
    public function execute()
    {
        $this->require_auth();
        $body    = $this->get_json_body();
        $action  = trim((string)($body['action'] ?? ''));
        $mode    = trim((string)($body['mode'] ?? 'preview'));
        $payload = isset($body['payload']) && is_array($body['payload']) ? $body['payload'] : array();
        if (empty($payload) && isset($body['payload']) && is_string($body['payload'])) {
            $dec = json_decode($body['payload'], true);
            if (is_array($dec)) $payload = $dec;
        }
        if ($action === '') {
            $this->json_out(array('ok' => false, 'error' => 'Missing action name. Call GET /Ai_api/tools to see all supported actions.'), 400);
        }

        // Guard auto-commit if disabled for external API
        if ($mode === 'commit' && $this->auth_source === 'External API') {
            $cfg = $this->Aimodel->get_settings($this->auth_cid);
            if (empty($cfg['allow_auto_commit'])) {
                $this->json_out(array('ok' => false, 'error' => 'External auto-commit is disabled in AI Settings. Use mode=preview or enable Auto-Commit.'), 403);
            }
        }

        $file_hash = trim((string)($body['file_hash'] ?? ''));
        $res = $this->Aimodel->execute_action($action, $payload, $mode, $this->auth_source, $this->auth_actor, $file_hash);
        if (!empty($res['view_url']))  $res['full_view_url']  = base_url('index.php/Welcome/home?' . $res['view_url']);
        if (!empty($res['print_url'])) $res['full_print_url'] = base_url('index.php/' . $res['print_url']);
        $this->json_out($res, !empty($res['ok']) ? 200 : 422);
    }

    /* ---------- 6. BUILT-IN PHOTO / PDF / CHAT VISION EXTRACTOR ---------- */
    public function vision_extract()
    {
        $this->require_auth();
        $cfg = $this->Aimodel->get_settings($this->auth_cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));

        if ($api_key === '') {
            $this->json_out(array(
                'ok' => false,
                'needs_api_key' => true,
                'error' => 'Please enter your Gemini / OpenAI / Claude API Key in AI Settings above to scan photos or chat directly. (External AI tools can already connect using your Metalcore Inbound API Key!)'
            ), 400);
        }

        $prompt      = trim((string)($this->input->post('prompt') ?? ''));
        $module_hint = trim((string)($this->input->post('module_hint') ?? 'auto'));
        $mime_type   = '';
        $file_b64    = '';

        if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $mime_type = mime_content_type($_FILES['file']['tmp_name']) ?: ($_FILES['file']['type'] ?? 'image/jpeg');
            $file_b64  = base64_encode(file_get_contents($_FILES['file']['tmp_name']));
        } else {
            $body = $this->get_json_body();
            if ($prompt === '' && !empty($body['prompt'])) $prompt = trim((string)$body['prompt']);
            if (!empty($body['module_hint'])) $module_hint = trim((string)$body['module_hint']);
            if (!empty($body['image_base64'])) {
                $file_b64  = preg_replace('#^data:[^;]+;base64,#i', '', (string)$body['image_base64']);
                $mime_type = trim((string)($body['mime_type'] ?? 'image/jpeg'));
            }
        }

        if ($prompt === '' && $file_b64 === '') {
            $this->json_out(array('ok' => false, 'error' => 'Upload a photo/PDF or type a command (e.g., "Abc ke liye 200 kg 1.50mm GI 62A ka sale invoice bana do").'), 400);
        }

        $file_hash = ($file_b64 !== '') ? hash('sha256', base64_decode($file_b64)) : '';
        $res = $this->Aimodel->vision_analyze($prompt, $file_b64, $mime_type, $module_hint, $this->auth_cid, 'Vision AI', $this->auth_actor, $file_hash);
        $this->json_out($res, !empty($res['ok']) ? 200 : (!empty($res['needs_api_key']) ? 400 : 422));
    }

    /* ---------- 7. ADMIN SETTINGS & LOGS (SESSION ONLY) ---------- */
    public function save_settings()
    {
        $this->require_auth(true);
        $body = $this->get_json_body();
        $saved = $this->Aimodel->save_settings($body, $this->auth_cid);
        $saved['llm_api_key_masked'] = !empty($saved['llm_api_key']) ? ('****' . substr($saved['llm_api_key'], -4)) : '';
        unset($saved['llm_api_key']);
        $this->json_out(array('ok' => true, 'settings' => $saved));
    }

    public function regenerate_key()
    {
        $this->require_auth(true);
        $k = $this->Aimodel->regenerate_api_key($this->auth_cid);
        $this->json_out(array('ok' => true, 'inbound_api_key' => $k));
    }

    public function logs()
    {
        $this->require_auth(true);
        $this->json_out(array('ok' => true, 'logs' => $this->Aimodel->get_recent_logs(60)));
    }
}
