<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Industries — Unified Mobile App & Factory IoT Device REST API v1 Controller
 * Base Route: /api/v1/...  (and /index.php/api/v1/...)
 *
 * Features:
 * - Dual Auth: `X-API-Key` / `Authorization: Bearer <key>` verified against `ai_settings.inbound_api_key`
 *   (`inbound_enabled = 1`) OR active ERP web session (for live testing in AI Hub).
 * - Immediate `@session_write_close()` to eliminate PHP session lock contention under concurrent IoT/mobile traffic.
 * - True Hardware/Mobile Idempotency (`erp_api_idempotency` keyed by `(company_id, event_uid)` from
 *   `event_uid` body field, `X-Idempotency-Key`, or `X-Event-UID` header — replays cached `200 OK`
 *   with `"idempotent_replay": true` on retry).
 * - Full CORS & Standardized JSON v1 Envelope.
 */
class Api extends CI_Controller
{
    private $auth_cid    = 1;
    private $auth_actor  = 'API';
    private $auth_source = 'Public';
    private $device_id   = '';
    private $event_uid   = '';
    private $client_ip   = '';

    public function __construct()
    {
        parent::__construct();

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Idempotency-Key, X-Event-UID, X-Device-ID');
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        $this->load->model('Aimodel');
        $this->load->model('Apimodel');
        $this->client_ip = (string)($this->input->ip_address() ?: ($_SERVER['REMOTE_ADDR'] ?? ''));
    }

    /* =====================================================================
     * ENVELOPE, INPUT, AUTH & IDEMPOTENCY HELPERS
     * ===================================================================== */
    private function json_out($payload, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    private function envelope_ok($data, $message = '', $idempotent_replay = false, $extra = array())
    {
        $env = array(
            'ok'                => true,
            'api_version'       => 'v1',
            'company_id'        => $this->auth_cid,
            'auth_source'       => $this->auth_source,
            'idempotent_replay' => (bool)$idempotent_replay,
            'event_uid'         => $this->event_uid,
            'device_id'         => $this->device_id,
            'timestamp'         => date('c'),
            'message'           => (string)$message,
            'data'              => $data,
        );
        foreach ($extra as $k => $v) {
            $env[$k] = $v;
        }
        return $env;
    }

    private function send_error($message, $status = 400, $code = 'BAD_REQUEST', $details = array())
    {
        $env = array(
            'ok'          => false,
            'api_version' => 'v1',
            'company_id'  => $this->auth_cid,
            'timestamp'   => date('c'),
            'error'       => (string)$message,
            'error_code'  => (string)$code,
        );
        if (!empty($details)) {
            $env['details'] = $details;
        }
        $this->json_out($env, $status);
    }

    private function get_body()
    {
        static $parsed = null;
        if ($parsed !== null) return $parsed;

        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                $parsed = $dec;
                return $parsed;
            }
        }
        $post = $this->input->post(null, false);
        $parsed = is_array($post) ? $post : array();
        return $parsed;
    }

    private function extract_headers_meta($body = array())
    {
        // Device ID
        $dev = '';
        if (!empty($body['device_id'])) {
            $dev = trim((string)$body['device_id']);
        } elseif (!empty($body['scale_id'])) {
            $dev = trim((string)$body['scale_id']);
        } elseif (!empty($_SERVER['HTTP_X_DEVICE_ID'])) {
            $dev = trim((string)$_SERVER['HTTP_X_DEVICE_ID']);
        }
        $this->device_id = substr($dev, 0, 80);

        // Idempotency Event UID (body event_uid OR X-Idempotency-Key OR X-Event-UID)
        $uid = '';
        if (!empty($body['event_uid'])) {
            $uid = trim((string)$body['event_uid']);
        } elseif (!empty($_SERVER['HTTP_X_IDEMPOTENCY_KEY'])) {
            $uid = trim((string)$_SERVER['HTTP_X_IDEMPOTENCY_KEY']);
        } elseif (!empty($_SERVER['HTTP_X_EVENT_UID'])) {
            $uid = trim((string)$_SERVER['HTTP_X_EVENT_UID']);
        }
        $this->event_uid = substr($uid, 0, 120);
    }

    private function extract_api_key()
    {
        if (!empty($_SERVER['HTTP_X_API_KEY'])) {
            return trim((string)$_SERVER['HTTP_X_API_KEY']);
        }
        $auth_hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!empty($auth_hdr) && stripos($auth_hdr, 'Bearer ') === 0) {
            return trim(substr($auth_hdr, 7));
        }
        $qkey = $this->input->get('api_key');
        if (!empty($qkey)) {
            return trim((string)$qkey);
        }
        return '';
    }

    private function require_auth()
    {
        $sess_user = isset($this->session) ? $this->session->userdata('login_username') : '';
        $sess_cid  = isset($this->session) ? intval($this->session->userdata('company_id')) : 0;
        @session_write_close();

        $body = $this->get_body();
        $this->extract_headers_meta($body);

        $key = $this->extract_api_key();
        if ($key !== '') {
            $cfg = $this->Aimodel->verify_api_key($key);
            if ($cfg) {
                $this->auth_cid    = intval($cfg['company_id']) ?: 1;
                $this->auth_source = 'API Key';
                $this->auth_actor  = !empty($body['actor']) ? trim((string)$body['actor']) : ($this->device_id !== '' ? $this->device_id : 'API v1 Client');
                $_SESSION['company_id'] = $this->auth_cid;
                $this->Aimodel->set_active_cid($this->auth_cid);
                $this->Apimodel->set_active_cid($this->auth_cid);
                return true;
            }
            // Explicit API key header was sent and failed verification
            $this->send_error('Invalid or disabled X-API-Key. Check Inbound API Key & Enable External API toggle in AI Hub.', 401, 'INVALID_API_KEY');
        }

        if (!empty($sess_user)) {
            $this->auth_cid    = $sess_cid > 0 ? $sess_cid : 1;
            $this->auth_source = 'ERP Session';
            $this->auth_actor  = (string)$sess_user;
            $_SESSION['company_id'] = $this->auth_cid;
            $this->Aimodel->set_active_cid($this->auth_cid);
            $this->Apimodel->set_active_cid($this->auth_cid);
            return true;
        }

        $this->send_error('Unauthorized. Provide valid X-API-Key / Authorization: Bearer <key> header or login to Metalcore ERP.', 401, 'UNAUTHORIZED');
    }

    /**
     * Checks `erp_api_idempotency` for `(company_id, event_uid)`.
     * If already processed, replays cached `200 OK` immediately with `"idempotent_replay": true`.
     */
    private function check_idempotency_or_replay()
    {
        if ($this->event_uid === '') return;
        $hit = $this->Apimodel->get_idempotent_response($this->auth_cid, $this->event_uid);
        if ($hit && !empty($hit['response_json'])) {
            $cached = json_decode($hit['response_json'], true);
            if (is_array($cached)) {
                $cached['idempotent_replay'] = true;
                $cached['event_uid']         = $this->event_uid;
                $cached['original_saved_at'] = $hit['created_at'] ?? '';
                $this->json_out($cached, 200);
            }
        }
    }

    private function finalize_write_result($endpoint, $body, $res)
    {
        if (empty($res['ok'])) {
            $status = intval($res['status'] ?? 422);
            $details = isset($res['details']) && is_array($res['details']) ? $res['details'] : array();
            $this->send_error($res['error'] ?? 'Request failed.', $status, 'VALIDATION_ERROR', $details);
        }

        $envelope = $this->envelope_ok($res['data'] ?? array(), $res['message'] ?? 'OK', false);
        if ($this->event_uid !== '') {
            $req_hash = hash('sha256', $endpoint . '|' . json_encode($body, JSON_UNESCAPED_UNICODE));
            $this->Apimodel->save_idempotent_response(
                $this->auth_cid,
                $this->event_uid,
                $endpoint,
                $this->device_id,
                $req_hash,
                200,
                $envelope
            );
        }
        $this->json_out($envelope, 200);
    }

    private function method()
    {
        return strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    /* =====================================================================
     * SYSTEM ENDPOINTS (/api/v1/health, /api/v1/docs)
     * ===================================================================== */
    public function health()
    {
        $sess_user = isset($this->session) ? $this->session->userdata('login_username') : '';
        $sess_cid  = isset($this->session) ? intval($this->session->userdata('company_id')) : 0;
        @session_write_close();

        $key = $this->extract_api_key();
        $authed = false;
        if ($key !== '') {
            $cfg = $this->Aimodel->verify_api_key($key);
            if ($cfg) {
                $authed = true;
                $this->auth_cid    = intval($cfg['company_id']) ?: 1;
                $this->auth_source = 'API Key';
            }
        } elseif (!empty($sess_user)) {
            $authed = true;
            $this->auth_cid    = $sess_cid > 0 ? $sess_cid : 1;
            $this->auth_source = 'ERP Session';
        }

        $this->Apimodel->set_active_cid($this->auth_cid);
        $this->Apimodel->ensure_tables();
        $db_ok = (bool)$this->db->query('SELECT 1 AS ok');

        $this->json_out($this->envelope_ok(array(
            'status'        => $db_ok ? 'healthy' : 'degraded',
            'db_connected'  => $db_ok,
            'authenticated' => $authed,
            'domain'        => 'Wire Rope & Strand Manufacturing ERP',
            'company'       => $this->Apimodel->get_company_info($this->auth_cid),
            'server_time'   => date('Y-m-d H:i:s'),
        ), 'Metalcore REST API v1 is online.'), 200);
    }

    public function docs()
    {
        @session_write_close();
        $this->json_out($this->envelope_ok(
            $this->Apimodel->get_v1_docs_spec(base_url()),
            'Metalcore Mobile App & Factory IoT REST API v1 Specification'
        ), 200);
    }

    /* =====================================================================
     * MOBILE APP ENDPOINTS (/api/v1/mobile/...)
     * ===================================================================== */
    public function mobile_dashboard()
    {
        $this->require_auth();
        $data = $this->Apimodel->get_mobile_dashboard();
        $this->json_out($this->envelope_ok($data, 'Owner & Plant Manager Mobile Dashboard loaded.'), 200);
    }

    public function mobile_dwm()
    {
        $this->require_auth();
        $date = trim((string)($this->input->get('date') ?? ''));
        $data = $this->Apimodel->get_mobile_dwm($date);
        $this->json_out($this->envelope_ok($data, 'Daily / Weekly / Monthly checklist loaded.'), 200);
    }

    public function mobile_dwm_toggle()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/mobile/dwm/toggle.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->toggle_mobile_dwm($body, $this->auth_actor);
        $this->finalize_write_result('/api/v1/mobile/dwm/toggle', $body, $res);
    }

    public function mobile_approvals()
    {
        $this->require_auth();
        $data = $this->Apimodel->get_mobile_approvals();
        $this->json_out($this->envelope_ok($data, 'Pending mobile approvals loaded.'), 200);
    }

    public function mobile_approvals_action()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/mobile/approvals/action.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->act_mobile_approval($body, $this->auth_actor);
        $this->finalize_write_result('/api/v1/mobile/approvals/action', $body, $res);
    }

    public function mobile_stock()
    {
        $this->require_auth();
        $cat = trim((string)($this->input->get('category') ?? 'ALL'));
        $q   = trim((string)($this->input->get('q') ?? ($this->input->get('search') ?? '')));
        $data = $this->Apimodel->get_mobile_stock($cat, $q);
        $this->json_out($this->envelope_ok($data, 'Live Store RM, WIP & FG Wire Rope stock loaded.'), 200);
    }

    public function mobile_production()
    {
        $this->require_auth();
        if ($this->method() === 'POST') {
            $this->check_idempotency_or_replay();
            $body = $this->get_body();
            $res  = $this->Apimodel->post_mobile_production($body, $this->auth_actor);
            $this->finalize_write_result('/api/v1/mobile/production', $body, $res);
        }
        $date = trim((string)($this->input->get('date') ?? ''));
        $data = $this->Apimodel->get_mobile_production($date);
        $this->json_out($this->envelope_ok($data, 'Production runs, plans & live PLC counters loaded.'), 200);
    }

    public function mobile_qc_spool()
    {
        $this->require_auth();
        if ($this->method() === 'POST') {
            $this->check_idempotency_or_replay();
            $body = $this->get_body();
            $res  = $this->Apimodel->post_mobile_qc_spool($body, $this->auth_actor);
            $this->finalize_write_result('/api/v1/mobile/qc/spool', $body, $res);
        }
        $code = trim((string)($this->input->get('code') ?? ($this->input->get('coil_no') ?? ($this->input->get('spool_id') ?? ''))));
        $data = $this->Apimodel->get_mobile_qc_spool($code);
        $this->json_out($this->envelope_ok($data, 'FG Spool QC register loaded.'), 200);
    }

    public function mobile_dispatch_scan()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/mobile/dispatch/scan.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->post_mobile_dispatch_scan($body, $this->auth_actor, $this->event_uid, $this->client_ip);
        $this->finalize_write_result('/api/v1/mobile/dispatch/scan', $body, $res);
    }

    public function mobile_attendance()
    {
        $this->require_auth();
        if ($this->method() === 'POST') {
            $this->check_idempotency_or_replay();
            $body = $this->get_body();
            $res  = $this->Apimodel->post_mobile_attendance($body, $this->auth_actor);
            $this->finalize_write_result('/api/v1/mobile/attendance', $body, $res);
        }
        $date = trim((string)($this->input->get('date') ?? ''));
        $data = $this->Apimodel->get_mobile_attendance($date);
        $this->json_out($this->envelope_ok($data, 'Daily HR attendance loaded.'), 200);
    }

    /* =====================================================================
     * FACTORY IoT HARDWARE ENDPOINTS (/api/v1/iot/...) & TRACEABILITY
     * ===================================================================== */
    public function iot_scale_weight()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/iot/scale/weight.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->push_scale_weight($body, $this->auth_actor, $this->event_uid, $this->client_ip);
        $this->finalize_write_result('/api/v1/iot/scale/weight', $body, $res);
    }

    public function iot_scale_latest()
    {
        $this->require_auth();
        $scale_id = trim((string)($this->input->get('scale_id') ?? ($this->input->get('device_id') ?? '')));
        $data     = $this->Apimodel->get_scale_latest($scale_id);
        $this->json_out($this->envelope_ok($data, 'Latest digital scale readings loaded.'), 200);
    }

    public function iot_plc_pulse()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/iot/plc/pulse.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->push_plc_pulse($body, $this->auth_actor, $this->event_uid, $this->client_ip);
        $this->finalize_write_result('/api/v1/iot/plc/pulse', $body, $res);
    }

    public function iot_energy_meter()
    {
        $this->require_auth();
        if ($this->method() !== 'POST') {
            $this->send_error('Use POST for /api/v1/iot/energy/meter.', 405, 'METHOD_NOT_ALLOWED');
        }
        $this->check_idempotency_or_replay();
        $body = $this->get_body();
        $res  = $this->Apimodel->push_energy_meter($body, $this->auth_actor, $this->event_uid, $this->client_ip);
        $this->finalize_write_result('/api/v1/iot/energy/meter', $body, $res);
    }

    public function iot_scanner_scan()
    {
        $this->require_auth();
        if ($this->method() === 'POST') {
            $this->check_idempotency_or_replay();
            $body = $this->get_body();
            $res  = $this->Apimodel->scan_barcode_qr($body, $this->auth_actor, $this->event_uid, $this->client_ip, true);
            $this->finalize_write_result('/api/v1/iot/scanner/scan', $body, $res);
        }
        $params = $this->input->get(null, false) ?: array();
        $res    = $this->Apimodel->scan_barcode_qr($params, $this->auth_actor, '', $this->client_ip, false);
        if (empty($res['ok'])) {
            $this->send_error($res['error'] ?? 'Scan failed.', intval($res['status'] ?? 400), 'BAD_REQUEST');
        }
        $this->json_out($this->envelope_ok($res['data'], $res['message']), 200);
    }

    public function iot_events()
    {
        $this->require_auth();
        $filters = $this->input->get(null, false) ?: array();
        $data    = $this->Apimodel->get_iot_events($filters);
        $this->json_out($this->envelope_ok($data, 'IoT hardware telemetry events loaded.'), 200);
    }

    public function trace($uri_query = '')
    {
        $this->require_auth();
        $params = $this->input->get(null, false) ?: array();
        if ($uri_query !== '' && empty($params['q'])) {
            $params['q'] = rawurldecode((string)$uri_query);
        }
        $data = $this->Apimodel->get_traceability($params);
        $this->json_out($this->envelope_ok($data, !empty($data['matched']) ? 'End-to-end 8-stage Wire Rope & Strand traceability resolved.' : 'No matching traceability seed found.'), 200);
    }
}
