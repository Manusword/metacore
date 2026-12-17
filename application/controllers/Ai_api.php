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
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key');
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
        if (!empty($sess_user)) {
            $this->auth_actor  = (string)$sess_user;
            $this->auth_source = 'Web Copilot';
            $this->auth_cid    = intval($this->session->userdata('company_id')) ?: 1;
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
        $this->json_out(array(
            'ok'      => true,
            'context' => $this->Aimodel->get_master_context($this->auth_cid)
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

    private function _call_llm($provider, $model, $api_key, $sys_prompt, $user_text, $file_b64 = '', $mime_type = '', $base_url = '')
    {
        if (!function_exists('curl_init')) {
            return array('ok' => false, 'error' => 'PHP cURL extension is not enabled in XAMPP.');
        }

        if ($provider === 'openai' || $provider === 'openai_compatible') {
            $url = trim($base_url) !== '' ? rtrim($base_url, '/') . '/chat/completions' : 'https://api.openai.com/v1/chat/completions';
            $content = array(array('type' => 'text', 'text' => $user_text));
            if ($file_b64 !== '') {
                $content[] = array('type' => 'image_url', 'image_url' => array('url' => 'data:' . ($mime_type ?: 'image/jpeg') . ';base64,' . $file_b64));
            }
            $body = array(
                'model' => $model ?: 'gpt-4o-mini',
                'response_format' => array('type' => 'json_object'),
                'messages' => array(
                    array('role' => 'system', 'content' => $sys_prompt),
                    array('role' => 'user', 'content' => $content)
                )
            );
            $headers = array('Content-Type: application/json', 'Authorization: Bearer ' . $api_key);
        } elseif ($provider === 'claude' || $provider === 'anthropic') {
            $url = 'https://api.anthropic.com/v1/messages';
            $content = array();
            if ($file_b64 !== '') {
                $content[] = array('type' => 'image', 'source' => array('type' => 'base64', 'media_type' => $mime_type ?: 'image/jpeg', 'data' => $file_b64));
            }
            $content[] = array('type' => 'text', 'text' => $user_text);
            $body = array(
                'model' => $model ?: 'claude-3-5-sonnet-20241022',
                'max_tokens' => 4096,
                'system' => $sys_prompt,
                'messages' => array(array('role' => 'user', 'content' => $content))
            );
            $headers = array('Content-Type: application/json', 'x-api-key: ' . $api_key, 'anthropic-version: 2023-06-01');
        } else {
            // Default: Google Gemini (supports images AND PDFs natively!)
            $m   = $model ?: 'gemini-2.5-flash';
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($m) . ':generateContent?key=' . rawurlencode($api_key);
            $parts = array(array('text' => $user_text));
            if ($file_b64 !== '') {
                $parts[] = array('inline_data' => array('mime_type' => $mime_type ?: 'image/jpeg', 'data' => $file_b64));
            }
            $body = array(
                'system_instruction' => array('parts' => array(array('text' => $sys_prompt))),
                'contents' => array(array('parts' => $parts)),
                'generationConfig' => array('responseMimeType' => 'application/json', 'temperature' => 0.1)
            );
            $headers = array('Content-Type: application/json');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
        ));
        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);

        if ($err) return array('ok' => false, 'error' => 'Network error calling AI provider: ' . $err);
        $dec = json_decode((string)$resp, true);
        if ($code >= 400 || !is_array($dec)) {
            $msg = $dec['error']['message'] ?? ($dec['error'] ?? ('HTTP ' . $code . ': ' . substr((string)$resp, 0, 250)));
            return array('ok' => false, 'error' => is_string($msg) ? $msg : json_encode($msg));
        }

        $text = '';
        if ($provider === 'openai' || $provider === 'openai_compatible') {
            $text = $dec['choices'][0]['message']['content'] ?? '';
        } elseif ($provider === 'claude' || $provider === 'anthropic') {
            $text = $dec['content'][0]['text'] ?? '';
        } else {
            $text = $dec['candidates'][0]['content']['parts'][0]['text'] ?? '';
        }
        return array('ok' => true, 'text' => $text);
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
