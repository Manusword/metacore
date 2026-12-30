<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Unified AI Integration Model
 * - Self-describing Tool Definitions & OpenAPI 3.1 Spec
 * - Live Master Reference Pack for LLMs / Vision Models
 * - Unified Query Engine (all 15 ERP modules)
 * - Unified Preview / Commit Action Engine (19 ERP write actions across every module)
 * - Audit Trail & API Key Auth
 */
class Aimodel extends CI_Model
{
    private $active_cid = 0;

    public function set_active_cid($cid)
    {
        $this->active_cid = max(0, intval($cid));
    }

    public function cid()
    {
        if ($this->active_cid > 0) {
            return $this->active_cid;
        }
        if (!empty($_SESSION['company_id']) && intval($_SESSION['company_id']) > 0) {
            return intval($_SESSION['company_id']);
        }
        $c = isset($this->session) ? intval($this->session->userdata('company_id')) : 0;
        return $c > 0 ? $c : 1;
    }

    private function get_company_row($company_id = 0)
    {
        $cid = $company_id > 0 ? intval($company_id) : $this->cid();
        if (!$this->db->table_exists('company')) {
            return array('company_id' => $cid, 'full_name' => 'Metalcore Industries', 'short_name' => 'Metalcore', 'gstno' => '', 'state' => '');
        }
        $row = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        return $row ?: array('company_id' => $cid, 'full_name' => 'Metalcore Industries', 'short_name' => 'Metalcore', 'gstno' => '', 'state' => '');
    }

    private function resolve_gst_type($explicit_gst_type, $comp, $party, $default = 'IGST')
    {
        $exp = strtoupper(trim((string)$explicit_gst_type));
        if (in_array($exp, array('CGST_SGST', 'CGST/SGST', 'LOCAL', 'INTRA'), true)) return 'CGST_SGST';
        if (in_array($exp, array('IGST', 'INTER'), true)) return 'IGST';

        $comp_gst  = preg_replace('/\s+/', '', (string)($comp['gstno'] ?? ''));
        $party_gst = preg_replace('/\s+/', '', (string)($party['gst_no'] ?? ($party['gstno'] ?? '')));
        if (preg_match('/^(\d{2})/', $comp_gst, $m1) && preg_match('/^(\d{2})/', $party_gst, $m2)) {
            return ($m1[1] === $m2[1]) ? 'CGST_SGST' : 'IGST';
        }

        $comp_state  = strtolower(trim((string)($comp['state'] ?? '')));
        $party_state = strtolower(trim((string)($party['state'] ?? '')));
        if ($comp_state !== '' && $party_state !== '') {
            return ($comp_state === $party_state) ? 'CGST_SGST' : 'IGST';
        }
        return ($default === 'CGST_SGST') ? 'CGST_SGST' : 'IGST';
    }

    private function safe_str($v, $default = '')
    {
        if ($v === null) return $default;
        return trim((string)$v);
    }

    private function safe_num($v, $default = 0.0)
    {
        if ($v === null || $v === '') return (float)$default;
        if (is_string($v)) $v = str_replace(array(',', '₹', 'Rs.', 'Rs', 'Kg', 'kg', ' '), '', $v);
        return is_numeric($v) ? (float)$v : (float)$default;
    }

    private function safe_date($v, $default = '')
    {
        $s = trim((string)$v);
        if ($s === '') return $default !== '' ? $default : date('Y-m-d');
        $ts = strtotime($s);
        return $ts ? date('Y-m-d', $ts) : ($default !== '' ? $default : date('Y-m-d'));
    }

    /**
     * Returns true if value is empty or looks like a blank line / placeholder from a scanned form
     * (e.g. "____", "N/A", "missing", "TBD", "null", "0000-00-00", "____/____/2026").
     */
    private function is_blank_val($v)
    {
        $s = trim((string)($v ?? ''));
        if ($s === '') return true;
        $clean = preg_replace('/[\s_\-\/\.]+/', '', $s);
        if ($clean === '') return true;
        $low = strtolower($s);
        if (in_array($low, array('n/a', 'na', 'nil', 'none', 'null', 'missing', 'blank', 'unknown', 'tbd', 'not mentioned', 'not available', '0000-00-00'), true)) {
            return true;
        }
        if (strpos($s, '__') !== false || strpos($s, 'XXXX') !== false || strpos($s, 'xxxx') !== false) {
            return true;
        }
        return false;
    }

    /**
     * Strictly parses a real date (YYYY-MM-DD, DD-MM-YYYY, DD/MM/YYYY). Returns '' if blank/incomplete/invalid.
     */
    private function strict_date($v)
    {
        if ($this->is_blank_val($v)) return '';
        $s = trim((string)$v);
        // Reject incomplete dates like " / / 2026" or "2026"
        if (!preg_match('/\d{1,4}[\-\/\.]\d{1,2}[\-\/\.]\d{2,4}/', $s) && !preg_match('/\d{1,2}\s+[a-zA-Z]{3,9}\s+\d{4}/', $s)) {
            return '';
        }
        // Normalize DD/MM/YYYY to DD-MM-YYYY so PHP strtotime interprets Indian dates cleanly
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $s, $m)) {
            $s = $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        $ts = strtotime($s);
        if (!$ts) return '';
        $yr = intval(date('Y', $ts));
        if ($yr < 2020 || $yr > 2035) return '';
        return date('Y-m-d', $ts);
    }

    private function validation_fail($errors)
    {
        $errs = array_values(array_unique(array_filter((array)$errors)));
        return array(
            'ok'                => false,
            'error'             => 'Validation Failed: ' . implode(' | ', $errs),
            'validation_errors' => $errs
        );
    }

    /* =====================================================================
     * 1. SETTINGS, API KEYS & AUDIT LOG
     * ===================================================================== */
    public function get_settings($company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        $row = $this->db->get_where('ai_settings', array('company_id' => $cid))->row_array();
        if (!$row) {
            $key = 'mc_ai_' . bin2hex(random_bytes(12));
            $row = array(
                'company_id'        => $cid,
                'inbound_api_key'   => $key,
                'inbound_enabled'   => 1,
                'allow_auto_commit' => 1,
                'llm_provider'      => 'gemini',
                'llm_model'         => 'gemini-3.1-flash-lite',
                'llm_api_key'       => '',
                'llm_base_url'      => '',
                'updated_by'        => 'system',
                'updated_at'        => date('Y-m-d H:i:s'),
            );
            $this->db->insert('ai_settings', $row);
            $row['id'] = $this->db->insert_id();
        }
        return $row;
    }

    public function save_settings($data, $company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        $cur = $this->get_settings($cid);
        $upd = array(
            'inbound_enabled'   => isset($data['inbound_enabled']) ? (intval($data['inbound_enabled']) ? 1 : 0) : intval($cur['inbound_enabled']),
            'allow_auto_commit' => isset($data['allow_auto_commit']) ? (intval($data['allow_auto_commit']) ? 1 : 0) : intval($cur['allow_auto_commit']),
            'llm_provider'      => $this->safe_str($data['llm_provider'] ?? $cur['llm_provider'], 'gemini'),
            'llm_model'         => $this->safe_str($data['llm_model'] ?? $cur['llm_model'], 'gemini-3.1-flash-lite'),
            'llm_base_url'      => $this->safe_str($data['llm_base_url'] ?? $cur['llm_base_url']),
            'updated_by'        => $this->safe_str($this->session->userdata('login_username') ?: 'admin'),
            'updated_at'        => date('Y-m-d H:i:s'),
        );
        if (isset($data['llm_api_key']) && trim((string)$data['llm_api_key']) !== '' && strpos((string)$data['llm_api_key'], '****') === false) {
            $upd['llm_api_key'] = trim((string)$data['llm_api_key']);
        }
        $this->db->where('company_id', $cid)->update('ai_settings', $upd);
        return $this->get_settings($cid);
    }

    public function regenerate_api_key($company_id = 0)
    {
        $cid = $company_id > 0 ? $company_id : $this->cid();
        $this->get_settings($cid);
        $new_key = 'mc_ai_' . bin2hex(random_bytes(14));
        $this->db->where('company_id', $cid)->update('ai_settings', array(
            'inbound_api_key' => $new_key,
            'updated_by'      => $this->safe_str($this->session->userdata('login_username') ?: 'admin'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ));
        return $new_key;
    }

    public function verify_api_key($token)
    {
        $token = trim((string)$token);
        if ($token === '') return null;
        $row = $this->db->get_where('ai_settings', array(
            'inbound_api_key' => $token,
            'inbound_enabled' => 1
        ))->row_array();
        return $row ?: null;
    }

    public function log_action($info)
    {
        if (!$this->db->table_exists('ai_action_log')) return 0;
        $row = array(
            'company_id'    => intval($info['company_id'] ?? $this->cid()),
            'source'        => $this->safe_str($info['source'] ?? 'API', 'API'),
            'action_name'   => $this->safe_str($info['action_name'] ?? 'unknown'),
            'module_name'   => $this->safe_str($info['module_name'] ?? ''),
            'mode'          => $this->safe_str($info['mode'] ?? 'commit'),
            'status'        => $this->safe_str($info['status'] ?? 'Success'),
            'record_id'     => $this->safe_str($info['record_id'] ?? ''),
            'record_ref'    => $this->safe_str($info['record_ref'] ?? ''),
            'summary'       => $this->safe_str($info['summary'] ?? ''),
            'request_json'  => is_string($info['request_json'] ?? null) ? $info['request_json'] : json_encode($info['request_json'] ?? array()),
            'response_json' => is_string($info['response_json'] ?? null) ? $info['response_json'] : json_encode($info['response_json'] ?? array()),
            'file_hash'     => $this->safe_str($info['file_hash'] ?? ''),
            'payload_hash'  => $this->safe_str($info['payload_hash'] ?? ''),
            'created_by'    => $this->safe_str($info['created_by'] ?? ($this->session->userdata('login_username') ?: 'AI')),
            'created_at'    => date('Y-m-d H:i:s'),
        );
        $this->db->insert('ai_action_log', $row);
        return intval($this->db->insert_id());
    }

    private function canonicalize_array($arr)
    {
        if (!is_array($arr)) return is_string($arr) ? strtolower(trim($arr)) : $arr;
        $is_assoc = array_keys($arr) !== range(0, count($arr) - 1);
        if ($is_assoc) ksort($arr);
        foreach ($arr as $k => $v) {
            $arr[$k] = $this->canonicalize_array($v);
        }
        return $arr;
    }

    public function compute_payload_hash($action, $payload)
    {
        $clean = $this->canonicalize_array(is_array($payload) ? $payload : array());
        return hash('sha256', strtolower(trim((string)$action)) . '|' . json_encode($clean, JSON_UNESCAPED_UNICODE));
    }

    /**
     * Checks if the exact same photo (SHA-256 or Telegram file_unique_id) was already Committed or is Pending confirmation.
     */
    public function check_duplicate_photo($file_hash = '', $file_unique_id = '')
    {
        $fh  = trim((string)$file_hash);
        $fui = trim((string)$file_unique_id);
        if ($fh === '' && $fui === '') return null;

        if ($fh !== '' && $this->db->table_exists('ai_action_log')) {
            $hit = $this->db->query("
                SELECT log_id, module_name, action_name, record_ref, summary, created_at
                FROM ai_action_log
                WHERE status = 'Committed' AND file_hash = ?
                ORDER BY log_id DESC LIMIT 1
            ", array($fh))->row_array();
            if ($hit) {
                return array(
                    'state'      => 'Committed',
                    'module'     => $hit['module_name'] ?: $hit['action_name'],
                    'record_ref' => $hit['record_ref'] ?: ('Log #' . $hit['log_id']),
                    'created_at' => $hit['created_at'],
                    'summary'    => $hit['summary']
                );
            }
        }

        if ($this->db->table_exists('ai_telegram_inbox')) {
            $conds = array(); $bind = array();
            if ($fh !== '')  { $conds[] = "file_hash = ?";      $bind[] = $fh; }
            if ($fui !== '') { $conds[] = "file_unique_id = ?"; $bind[] = $fui; }
            if (!empty($conds)) {
                $hit = $this->db->query("
                    SELECT id, status, detected_action, record_ref, preview_summary, created_at
                    FROM ai_telegram_inbox
                    WHERE status IN ('Committed','Pending') AND (" . implode(' OR ', $conds) . ")
                    ORDER BY FIELD(status,'Committed','Pending'), id DESC LIMIT 1
                ", $bind)->row_array();
                if ($hit) {
                    return array(
                        'state'      => $hit['status'],
                        'inbox_id'   => intval($hit['id']),
                        'module'     => $hit['detected_action'],
                        'record_ref' => $hit['record_ref'] ?: ('Inbox #' . $hit['id']),
                        'created_at' => $hit['created_at'],
                        'summary'    => $hit['preview_summary']
                    );
                }
            }
        }
        return null;
    }

    public function check_duplicate_payload($action, $payload)
    {
        if (!$this->db->table_exists('ai_action_log')) return null;
        $ph = $this->compute_payload_hash($action, $payload);
        $hit = $this->db->query("
            SELECT log_id, module_name, record_ref, summary, created_at
            FROM ai_action_log
            WHERE company_id = ?
              AND status = 'Committed'
              AND payload_hash = ?
              AND created_at >= (NOW() - INTERVAL 15 MINUTE)
            ORDER BY log_id DESC LIMIT 1
        ", array($this->cid(), $ph))->row_array();
        return $hit ?: null;
    }

    public function get_recent_logs($limit = 40)
    {
        if (!$this->db->table_exists('ai_action_log')) return array();
        return $this->db->order_by('log_id', 'DESC')->limit(max(5, min(200, intval($limit))))->get('ai_action_log')->result_array();
    }

    /* =====================================================================
     * 2. LIVE MASTER CONTEXT PACK (GIVES AI EXACT IDS, RATES & DOMAIN RULES)
     * ===================================================================== */
    public function get_master_context($company_id = 0, $module_hint = 'auto')
    {
        $cid  = $company_id > 0 ? intval($company_id) : $this->cid();
        $comp = $this->get_company_row($cid);
        $hint = strtolower(trim((string)$module_hint));
        $is_auto = ($hint === '' || $hint === 'auto');

        // Scope master tables by module_hint to reduce prompt tokens by ~65% when channel/module is known
        $need = array(
            'products'     => true,
            'prod_filter'  => '',
            'grades'       => true,
            'customers'    => true,
            'suppliers'    => true,
            'machines'     => true,
            'active_plans' => true,
            'employees'    => true,
            'ledgers'      => true,
        );

        if (!$is_auto) {
            $need = array(
                'products' => false, 'prod_filter' => '', 'grades' => false, 'customers' => false,
                'suppliers' => false, 'machines' => false, 'active_plans' => false, 'employees' => false, 'ledgers' => false
            );
            switch ($hint) {
                case 'create_purchase_invoice':
                case 'create_po':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('RM','Raw Material','Consumable','Other')";
                    $need['grades'] = true; $need['suppliers'] = true;
                    break;
                case 'create_qc_rm_test':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('RM','Raw Material')";
                    $need['grades'] = true; $need['suppliers'] = true;
                    break;
                case 'create_store_issue':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('RM','Raw Material','Consumable','Other')";
                    $need['machines'] = true;
                    break;
                case 'create_production_entry':
                case 'create_qc_fg_test':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('FG','Finished Goods','WIP')";
                    $need['grades'] = true; $need['machines'] = true; $need['active_plans'] = true; $need['employees'] = true;
                    break;
                case 'create_production_plan':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('FG','Finished Goods','WIP')";
                    $need['grades'] = true; $need['customers'] = true; $need['machines'] = true;
                    break;
                case 'create_dispatch_invoice':
                case 'create_customer_order':
                case 'create_sales_return':
                    $need['products'] = true; $need['prod_filter'] = "AND product_type IN ('FG','Finished Goods')";
                    $need['grades'] = true; $need['customers'] = true;
                    break;
                case 'create_scrap_entry':
                case 'create_breakdown':
                    $need['machines'] = true;
                    break;
                case 'create_gate_pass':
                    $need['suppliers'] = true; $need['customers'] = true; $need['machines'] = true;
                    break;
                case 'create_energy_reading':
                    // Meter reading requires zero heavy master lists
                    break;
                case 'create_hr_attendance':
                    $need['employees'] = true;
                    break;
                case 'create_account_voucher':
                    $need['ledgers'] = true;
                    break;
                default:
                    $need = array('products' => true, 'prod_filter' => '', 'grades' => true, 'customers' => true, 'suppliers' => true, 'machines' => true, 'active_plans' => true, 'employees' => true, 'ledgers' => true);
                    break;
            }
        }

        $prod_lim = $is_auto ? 250 : 120;
        $products = $need['products'] ? $this->db->query("
            SELECT product_id, name, product_type, size, hsn_code, purchase_rate, sales_rate, cgst, sgst, igst
            FROM product WHERE status = 'Active' {$need['prod_filter']} ORDER BY product_type, name LIMIT {$prod_lim}
        ")->result_array() : array();
        if ($need['products'] && empty($products) && $need['prod_filter'] !== '') {
            $products = $this->db->query("
                SELECT product_id, name, product_type, size, hsn_code, purchase_rate, sales_rate, cgst, sgst, igst
                FROM product WHERE status = 'Active' ORDER BY product_type, name LIMIT 120
            ")->result_array();
        }

        $grades       = $need['grades'] ? $this->db->query("SELECT id, name FROM product_grade ORDER BY name ASC")->result_array() : array();
        $customers    = $need['customers'] ? $this->db->query("SELECT id, name, gst_no, state, telphone FROM customer WHERE status = 'Active' ORDER BY name ASC LIMIT 150")->result_array() : array();
        $suppliers    = $need['suppliers'] ? $this->db->query("SELECT id, name, gst_no, state, telphone FROM supplier WHERE status = 'Active' ORDER BY name ASC LIMIT 150")->result_array() : array();
        $machines     = $need['machines'] ? $this->db->query("SELECT mc_id, name, type, process_stage, status FROM machine_list WHERE status != 'Rejected' ORDER BY name ASC")->result_array() : array();
        $active_plans = $need['active_plans'] ? $this->db->query("
            SELECT P.plan_id, P.plan_code, P.spec_label, P.size, P.construction, P.material_grade, P.grade_id,
                   G.name AS grade_name, P.out_product_id, P.customer_name, P.target_qty, P.produced_qty, P.status
            FROM production_plan P
            LEFT JOIN product_grade G ON G.id = P.grade_id
            WHERE P.status NOT IN ('Completed', 'Cancelled')
            ORDER BY P.plan_id DESC LIMIT 30
        ")->result_array() : array();
        $employees = $need['employees'] ? $this->db->query("
            SELECT E.emp_code, TRIM(CONCAT(COALESCE(E.first_name,''),' ',COALESCE(E.last_name,''))) AS name,
                   COALESCE(D.name,'') AS dept
            FROM employee E
            LEFT JOIN department D ON D.department_id = E.department_id
            WHERE E.status = 'Active' ORDER BY E.emp_code ASC LIMIT 150
        ")->result_array() : array();
        $ledgers = ($need['ledgers'] && $this->db->table_exists('acc_ledgers'))
            ? $this->db->query("SELECT id, name, group_id FROM acc_ledgers ORDER BY name ASC LIMIT 120")->result_array()
            : array();

        $comp_name = trim((string)($comp['full_name'] ?? ''));
        if ($comp_name === '') $comp_name = trim((string)($comp['short_name'] ?? ''));
        if ($comp_name === '') $comp_name = 'Metalcore Wire Rope & Strand';

        return array(
            'today'         => date('Y-m-d'),
            'module_hint'   => $is_auto ? 'auto' : $hint,
            'company'       => array(
                'company_id' => $cid,
                'name'       => $comp_name,
                'short_name' => trim((string)($comp['short_name'] ?? '')) ?: $comp_name,
                'gst'        => trim((string)($comp['gstno'] ?? '')),
                'state'      => trim((string)($comp['state'] ?? '')),
            ),
            'domain_rules'  => array(
                'factory_type' => 'Wire Rope & Strand Manufacturing Factory',
                'raw_material' => 'Fine wire 0.30 mm to 0.60 mm in SS (Grade G304, HSN 7223) and GI (Grades 38B, 51A, 52B, 62A, 62B, HSN 7217)',
                'fg_examples'  => array('1.20 mm Strand (3x9)', '1.50 mm Strand (1x19)', '2.00 mm Strand (1x19)', '2.50 mm Strand (1x19)', '3.00 mm Rope (7x7)', '3.10 mm Rope (7x7)'),
                'po_rule'      => 'PO approved at stage 2 goes directly to stage 4 (Approved).',
                'rm_qc_rule'   => 'Purchased RM wire enters Incoming RM QC Hold first; Pass/Deviation coils post to Store stock, Rejected coils stay in Reject Quarantine for supplier return.',
            ),
            'products'      => $products,
            'grades'        => $grades,
            'customers'     => $customers,
            'suppliers'     => $suppliers,
            'machines'      => $machines,
            'active_plans'  => $active_plans,
            'employees'     => $employees,
            'ledgers'       => $ledgers,
        );
    }

    /* =====================================================================
     * 3. FUZZY ENTITY RESOLVERS (MAP PHOTO/CHAT NAMES -> EXACT ERP IDS)
     * ===================================================================== */
    public function resolve_product($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('product', array('product_id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM product WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        $r = $this->db->query("SELECT * FROM product WHERE status = 'Active' AND name LIKE ? ORDER BY LENGTH(name) ASC LIMIT 1", array('%' . $q . '%'))->row_array();
        if ($r) return $r;
        // Token overlap fallback (e.g., "1.50 strand GI")
        $tokens = array_filter(preg_split('/[\s\-\(\)\/]+/', strtolower($q)), function($t){ return strlen($t) >= 2; });
        if (!empty($tokens)) {
            $all = $this->db->query("SELECT * FROM product WHERE status = 'Active'")->result_array();
            $best = null; $bestScore = 0;
            foreach ($all as $p) {
                $hay = strtolower($p['name'] . ' ' . $p['size'] . ' ' . $p['product_type']);
                $sc = 0;
                foreach ($tokens as $tk) { if (strpos($hay, $tk) !== false) $sc++; }
                if ($sc > $bestScore) { $bestScore = $sc; $best = $p; }
            }
            if ($best && $bestScore >= max(1, floor(count($tokens) * 0.5))) return $best;
        }
        return null;
    }

    public function resolve_customer($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('customer', array('id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM customer WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM customer WHERE name LIKE ? ORDER BY status = 'Active' DESC, LENGTH(name) ASC LIMIT 1", array('%' . $q . '%'))->row_array();
    }

    public function resolve_supplier($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('supplier', array('id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM supplier WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM supplier WHERE name LIKE ? ORDER BY status = 'Active' DESC, LENGTH(name) ASC LIMIT 1", array('%' . $q . '%'))->row_array();
    }

    public function resolve_machine($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('machine_list', array('mc_id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM machine_list WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM machine_list WHERE status != 'Rejected' AND name LIKE ? ORDER BY LENGTH(name) ASC LIMIT 1", array('%' . $q . '%'))->row_array();
    }

    public function resolve_grade($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('product_grade', array('id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM product_grade WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM product_grade WHERE name LIKE ? LIMIT 1", array('%' . $q . '%'))->row_array();
    }

    public function resolve_employee($val)
    {
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM employee WHERE emp_code = ? OR LOWER(CONCAT(first_name,' ',last_name)) = LOWER(?) LIMIT 1", array($q, $q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM employee WHERE status = 'Active' AND (first_name LIKE ? OR last_name LIKE ? OR emp_code LIKE ?) LIMIT 1", array('%' . $q . '%', '%' . $q . '%', '%' . $q . '%'))->row_array();
    }

    public function resolve_plan($val)
    {
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('production_plan', array('plan_id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        return $this->db->query("SELECT * FROM production_plan WHERE plan_code = ? OR plan_code LIKE ? ORDER BY plan_id DESC LIMIT 1", array($q, '%' . $q . '%'))->row_array();
    }

    public function resolve_ledger($val)
    {
        if (!$this->db->table_exists('acc_ledgers')) return null;
        if (is_numeric($val) && intval($val) > 0) {
            $r = $this->db->get_where('acc_ledgers', array('id' => intval($val)))->row_array();
            if ($r) return $r;
        }
        $q = trim((string)$val);
        if ($q === '') return null;
        $r = $this->db->query("SELECT * FROM acc_ledgers WHERE LOWER(name) = LOWER(?) LIMIT 1", array($q))->row_array();
        if ($r) return $r;
        return $this->db->query("SELECT * FROM acc_ledgers WHERE name LIKE ? ORDER BY LENGTH(name) ASC LIMIT 1", array('%' . $q . '%'))->row_array();
    }

    /* =====================================================================
     * 4. UNIFIED QUERY / REPORT ENGINE (ALL 15 MODULES + SMART ALIASES + HUMAN ANSWER)
     * ===================================================================== */
    public function normalize_report_name($report)
    {
        $r = strtolower(trim((string)$report));
        $r = str_replace(array(' ', '-'), '_', $r);
        $aliases = array(
            'product_list'            => 'products',
            'all_products'            => 'products',
            'items'                   => 'products',
            'customer_list'           => 'customers',
            'customers_list'          => 'customers',
            'all_customers'           => 'customers',
            'total_customers'         => 'customers',
            'supplier_list'           => 'suppliers',
            'suppliers_list'          => 'suppliers',
            'vendors'                 => 'suppliers',
            'machine_list'            => 'machines',
            'machines_list'           => 'machines',
            'grade_list'              => 'grades',
            'store_stock'             => 'stock_store',
            'stock_report'            => 'stock_store',
            'rm_stock'                => 'stock_store',
            'inventory'               => 'stock_store',
            'fg_stock'                => 'stock_wip_fg',
            'wip_stock'               => 'stock_wip_fg',
            'order_list'              => 'pending_orders',
            'customer_orders'         => 'pending_orders',
            'orders'                  => 'pending_orders',
            'plan_list'               => 'active_plans',
            'production_plans'        => 'active_plans',
            'production'              => 'production_report',
            'prod_report'             => 'production_report',
            'scrap'                   => 'scrap_report',
            'qc_report'               => 'qc_fg_report',
            'fg_qc'                   => 'qc_fg_report',
            'spool_qc'                => 'qc_fg_report',
            'rm_qc'                   => 'qc_rm_report',
            'incoming_qc'             => 'qc_rm_report',
            'purchase_orders'         => 'po_list',
            'po_report'               => 'po_list',
            'purchase_invoice_report' => 'purchase_invoices',
            'purchase_invoice_list'   => 'purchase_invoices',
            'grn_list'                => 'purchase_invoices',
            'grn_report'              => 'purchase_invoices',
            'purchase_bills'          => 'purchase_invoices',
            'dispatch_invoice_report' => 'dispatch_report',
            'dispatch_invoices'       => 'dispatch_report',
            'sales_invoices'          => 'dispatch_report',
            'sale_invoices'           => 'dispatch_report',
            'sales_report'            => 'dispatch_report',
            'invoices'                => 'dispatch_report',
            'invoice_report'          => 'dispatch_report',
            'maintenance'             => 'breakdowns',
            'breakdown_report'        => 'breakdowns',
            'rgp_list'                => 'gate_passes',
            'gate_pass_list'          => 'gate_passes',
            'energy'                  => 'energy_report',
            'meter_report'            => 'energy_report',
            'employees'               => 'hr_employees',
            'employee_list'           => 'hr_employees',
            'staff_list'              => 'hr_employees',
            'attendance'              => 'hr_attendance',
            'attendance_report'       => 'hr_attendance',
            'accounts'                => 'accounts_summary',
            'finance_summary'         => 'accounts_summary',
            'cash_balance'            => 'accounts_summary',
            'activity_timeline'       => 'timeline',
            'factory_timeline'        => 'timeline',
        );
        if (isset($aliases[$r])) return $aliases[$r];
        // Substring smart fallback
        if (strpos($r, 'customer') !== false && strpos($r, 'order') === false) return 'customers';
        if (strpos($r, 'supplier') !== false || strpos($r, 'vendor') !== false) return 'suppliers';
        if (strpos($r, 'purchase') !== false && strpos($r, 'inv') !== false) return 'purchase_invoices';
        if (strpos($r, 'dispatch') !== false || (strpos($r, 'sale') !== false && strpos($r, 'inv') !== false)) return 'dispatch_report';
        if (strpos($r, 'product') !== false && strpos($r, 'plan') === false && strpos($r, 'prod') === false) return 'products';
        return $r;
    }

    public function format_query_answer($rep, $res, $from = '', $to = '')
    {
        if (isset($res['error'])) return $res['error'];
        $span = ($from && $to) ? " ({$from} to {$to})" : '';
        switch ($rep) {
            case 'customers':
                $rows = $res['rows'] ?? array();
                $names = array_slice(array_map(function($r){ return $r['name']; }, $rows), 0, 8);
                return "👥 Total Active Customers: " . count($rows) . (!empty($names) ? ("\nNames: " . implode(', ', $names) . (count($rows) > 8 ? '...' : '')) : '');
            case 'suppliers':
                $rows = $res['rows'] ?? array();
                $names = array_slice(array_map(function($r){ return $r['name']; }, $rows), 0, 8);
                return "🏭 Total Active Suppliers: " . count($rows) . (!empty($names) ? ("\nNames: " . implode(', ', $names) . (count($rows) > 8 ? '...' : '')) : '');
            case 'products':
                $rows = $res['rows'] ?? array();
                $by_t = array();
                foreach ($rows as $r) { $t = $r['product_type'] ?: 'Other'; $by_t[$t] = ($by_t[$t] ?? 0) + 1; }
                $parts = array(); foreach ($by_t as $k => $v) $parts[] = "{$k}: {$v}";
                return "📦 Total Active Products: " . count($rows) . (!empty($parts) ? (" (" . implode(', ', $parts) . ")") : '');
            case 'machines':
                $rows = $res['rows'] ?? array();
                return "⚙ Total Active Machines: " . count($rows);
            case 'dispatch_report':
                $k = $res['kpi'] ?? array();
                return "🚚 Sales / Dispatch Invoices{$span}:\n"
                     . "• Total Invoices: " . intval($k['bills_cnt'] ?? 0) . "\n"
                     . "• Total Net Weight: " . number_format(floatval($k['net_kg'] ?? 0), 1) . " Kg\n"
                     . "• Total Billed Value: ₹" . number_format(floatval($k['grand_amt'] ?? 0), 0) . "\n"
                     . "• FG Ready Warehouse: " . number_format(floatval($k['total_fg_kg'] ?? 0), 1) . " Kg";
            case 'purchase_invoices':
                $rows = $res['rows'] ?? array();
                $tot = 0.0; $active_cnt = 0;
                foreach ($rows as $r) {
                    if (($r['status'] ?? 'Active') === 'Active') { $active_cnt++; $tot += floatval($r['grandtotal'] ?? 0); }
                }
                return "📥 Purchase Invoices / GRN{$span}:\n"
                     . "• Total Invoices: " . count($rows) . " (Active: {$active_cnt})\n"
                     . "• Total Purchase Value: ₹" . number_format($tot, 0);
            case 'po_list':
                $rows = $res['rows'] ?? array();
                $tot = 0.0; foreach ($rows as $r) $tot += floatval($r['grandtotal'] ?? 0);
                return "🛒 Purchase Orders{$span}: " . count($rows) . " POs • Total Value: ₹" . number_format($tot, 0);
            case 'production_report':
                $k = $res['kpi'] ?? array();
                return "⚙ Wire Rope & Strand Production{$span}:\n"
                     . "• Total Output: " . number_format(floatval($k['total_kg'] ?? 0), 1) . " Kg (FG: " . number_format(floatval($k['fg_kg'] ?? 0), 1) . " Kg, WIP: " . number_format(floatval($k['wip_kg'] ?? 0), 1) . " Kg)\n"
                     . "• Length: " . number_format(floatval($k['total_mtr'] ?? 0), 0) . " m • Spools: " . intval($k['total_spools'] ?? 0) . "\n"
                     . "• Avg Efficiency: " . number_format(floatval($k['avg_eff'] ?? 0), 1) . "% • Scrap: " . number_format(floatval($k['total_scrap'] ?? 0), 1) . " Kg";
            case 'stock_store':
                $b = $res['buckets'] ?? array();
                $rm = $b['RM'] ?? array(); $con = $b['Consumable'] ?? array();
                return "🏬 Store Stock Summary:\n"
                     . "• RM Wire: " . number_format(floatval($rm['store_qty'] ?? 0), 1) . " Kg (₹" . number_format(floatval($rm['est_val'] ?? 0), 0) . ")\n"
                     . "• WIP Wire on Floor: " . number_format(floatval($res['total_wip_kg'] ?? 0), 1) . " Kg\n"
                     . "• Consumables: " . intval($con['count'] ?? 0) . " SKUs • Low Stock Alerts: " . count($res['low_stock_alerts'] ?? array());
            case 'pending_orders':
                $ps = $res['data']['product_summary'] ?? array();
                $pend = 0.0; $short = 0.0;
                foreach ($ps as $x) { $pend += floatval($x['total_pending_qty'] ?? 0); $short += floatval($x['net_shortage_kg'] ?? 0); }
                return "📝 Pending Customer Orders: " . count($res['data']['customer_queue'] ?? array()) . " lines • Pending: " . number_format($pend, 1) . " Kg • Net Shortage: " . number_format($short, 1) . " Kg";
            case 'accounts_summary':
                $cb = $res['cash_bank'] ?? array(); $cash = 0.0; foreach ($cb as $c) $cash += floatval($c['balance'] ?? 0);
                $m = $res['metrics'] ?? array();
                return "💰 Accounts Summary:\n"
                     . "• Cash & Bank: ₹" . number_format($cash, 0) . "\n"
                     . "• Receivables: ₹" . number_format(floatval($m['total_receivables'] ?? 0), 0) . " | Payables: ₹" . number_format(floatval($m['total_payables'] ?? 0), 0) . "\n"
                     . "• Net Profit: ₹" . number_format(floatval($res['pl']['net_profit'] ?? 0), 0);
            case 'hr_employees':
                return "👥 Total Active Employees: " . count($res['rows'] ?? array());
            case 'breakdowns':
                $k = $res['kpi'] ?? array();
                return "🔧 Machine Health{$span}: Availability " . number_format(floatval($k['avail_pct'] ?? 100), 1) . "% • Open Breakdowns: " . intval($k['open_bds_cnt'] ?? 0) . " • Downtime: " . number_format(floatval($k['downtime_hrs'] ?? 0), 1) . " Hrs";
            case 'energy_report':
                $k = $res['data']['kpi'] ?? array();
                return "⚡ Gate Energy{$span}: " . number_format(floatval($k['total_kwh'] ?? 0), 0) . " kWh • Est. Bill: ₹" . number_format(floatval($k['total_cost'] ?? 0), 0) . " • Specific: " . number_format(floatval($k['spec_kwh_per_kg'] ?? 0), 2) . " kWh/Kg";
            default:
                $cnt = isset($res['rows']) ? count($res['rows']) : (isset($res['data']['count']) ? intval($res['data']['count']) : 0);
                return "📊 Report `{$rep}`{$span}: {$cnt} record(s) found.";
        }
    }

    public function run_query($report, $params = array())
    {
        $rep   = $this->normalize_report_name($report);
        $from  = $this->safe_date($params['from_date'] ?? '', date('Y-m-01'));
        $to    = $this->safe_date($params['to_date'] ?? '', date('Y-m-d'));
        $limit = max(1, min(200, intval($params['limit'] ?? 50)));
        $q     = trim((string)($params['search'] ?? ($params['q'] ?? '')));

        $res = null;
        switch ($rep) {
            case 'products':
                $sql = "SELECT product_id, name, product_type, size, hsn_code, purchase_rate, sales_rate, reorder, status FROM product WHERE status='Active'";
                $bind = array();
                if ($q !== '') { $sql .= " AND (name LIKE ? OR size LIKE ? OR product_type LIKE ?)"; $bind = array("%$q%","%$q%","%$q%"); }
                $sql .= " ORDER BY product_type, name LIMIT $limit";
                $res = array('report' => $rep, 'total_count' => intval($this->db->query("SELECT COUNT(*) AS c FROM product WHERE status='Active'")->row()->c), 'rows' => $this->db->query($sql, $bind)->result_array());
                break;

            case 'customers':
                $sql = "SELECT id, name, gst_no, telphone, email, city, state, status FROM customer WHERE status='Active'";
                $bind = array();
                if ($q !== '') { $sql .= " AND (name LIKE ? OR gst_no LIKE ? OR city LIKE ?)"; $bind = array("%$q%","%$q%","%$q%"); }
                $sql .= " ORDER BY name LIMIT $limit";
                $res = array('report' => $rep, 'total_count' => intval($this->db->query("SELECT COUNT(*) AS c FROM customer WHERE status='Active'")->row()->c), 'rows' => $this->db->query($sql, $bind)->result_array());
                break;

            case 'suppliers':
                $sql = "SELECT id, name, gst_no, telphone, email, city, state, status FROM supplier WHERE status='Active'";
                $bind = array();
                if ($q !== '') { $sql .= " AND (name LIKE ? OR gst_no LIKE ? OR city LIKE ?)"; $bind = array("%$q%","%$q%","%$q%"); }
                $sql .= " ORDER BY name LIMIT $limit";
                $res = array('report' => $rep, 'total_count' => intval($this->db->query("SELECT COUNT(*) AS c FROM supplier WHERE status='Active'")->row()->c), 'rows' => $this->db->query($sql, $bind)->result_array());
                break;

            case 'machines':
                $res = array('report' => $rep, 'rows' => $this->db->query("SELECT mc_id, name, type, process_stage, no_of_bobbins, supported_constructions, status FROM machine_list WHERE status != 'Rejected' ORDER BY name LIMIT $limit")->result_array());
                break;

            case 'grades':
                $res = array('report' => $rep, 'rows' => $this->db->query("SELECT id, name FROM product_grade ORDER BY name")->result_array());
                break;

            case 'stock_store':
                $this->load->model('Dashboardmodel');
                $d = $this->Dashboardmodel->get_po_store_dashboard($from, $to);
                $res = array('report' => $rep, 'total_wip_kg' => $d['total_wip_kg'], 'buckets' => $d['buckets'], 'low_stock_alerts' => $d['low_stock_alerts']);
                break;

            case 'stock_wip_fg':
                $rows = $this->db->query("
                    SELECT S.stock_dept, S.product_id, COALESCE(P.name, S.spec_label) AS product_name,
                           COALESCE(G.name,'') AS grade_name, SUM(GREATEST(0, S.weight)) AS weight_kg,
                           SUM(GREATEST(0, S.no_of_coils)) AS spools
                    FROM stock S
                    LEFT JOIN product P ON P.product_id = S.product_id
                    LEFT JOIN product_grade G ON G.id = S.grade_id
                    WHERE S.weight > 0
                    GROUP BY S.stock_dept, S.product_id, S.grade_id, S.spec_label
                    ORDER BY S.stock_dept, weight_kg DESC LIMIT $limit
                ")->result_array();
                $res = array('report' => $rep, 'rows' => $rows);
                break;

            case 'pending_orders':
                $this->load->model('Dispatchmodel');
                $res = array('report' => $rep, 'data' => $this->Dispatchmodel->get_order_demand_dashboard(true));
                break;

            case 'active_plans':
                $rows = $this->db->query("
                    SELECT P.plan_id, P.plan_code, P.spec_label, P.customer_name, G.name AS grade_name,
                           P.target_qty, P.produced_qty, P.priority, P.due_date, P.status
                    FROM production_plan P LEFT JOIN product_grade G ON G.id = P.grade_id
                    WHERE P.status NOT IN ('Completed','Cancelled')
                    ORDER BY P.plan_id DESC LIMIT $limit
                ")->result_array();
                $res = array('report' => $rep, 'rows' => $rows);
                break;

            case 'production_report':
                $this->load->model('Dashboardmodel');
                $d = $this->Dashboardmodel->get_production_dashboard($from, $to);
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'kpi' => $d['kpi'], 'by_mc' => $d['by_mc'], 'by_op' => $d['by_op']);
                break;

            case 'scrap_report':
                $rows = $this->db->table_exists('scrap_entry')
                    ? $this->db->query("SELECT S.*, M.name AS mc_name FROM scrap_entry S LEFT JOIN machine_list M ON M.mc_id = S.mc_no WHERE S.entry_date BETWEEN ? AND ? ORDER BY S.entry_date DESC LIMIT $limit", array($from, $to))->result_array()
                    : array();
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'rows' => $rows);
                break;

            case 'qc_fg_report':
                $rows = $this->db->query("
                    SELECT Q.id, Q.qc_batch_no, Q.entry_date, Q.shift, Q.construction, Q.finish_size,
                           Q.total_coils, Q.total_pass_coils, Q.total_deviation_coils, Q.total_fail_coils, Q.total_weight_kg,
                           P.name AS product_name, M.name AS mc_name
                    FROM qc_log_test Q LEFT JOIN product P ON P.product_id = Q.product_id LEFT JOIN machine_list M ON M.mc_id = Q.mc_no
                    WHERE Q.status='Active' AND Q.entry_date BETWEEN ? AND ? ORDER BY Q.id DESC LIMIT $limit
                ", array($from, $to))->result_array();
                $res = array('report' => $rep, 'rows' => $rows);
                break;

            case 'qc_rm_report':
                $rows = $this->db->query("
                    SELECT R.id, R.rm_qc_no, R.inspection_date, R.invoice_no, S.name AS supplier_name, P.name AS product_name,
                           R.invoiced_qty, R.pass_qty, R.deviation_qty, R.reject_qty, R.posted_store_qty, R.overall_status
                    FROM qc_rm_inspection R LEFT JOIN supplier S ON S.id = R.supplier_id LEFT JOIN product P ON P.product_id = R.product_id
                    WHERE R.status='Active' AND R.inspection_date BETWEEN ? AND ? ORDER BY R.id DESC LIMIT $limit
                ", array($from, $to))->result_array();
                $res = array('report' => $rep, 'rows' => $rows);
                break;

            case 'po_list':
                $rows = $this->db->query("SELECT po_id, po_no, po_date, s_name, grandtotal, stage, status FROM po_entry WHERE status='Active' AND po_date BETWEEN ? AND ? ORDER BY po_id DESC LIMIT $limit", array($from, $to))->result_array();
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'rows' => $rows);
                break;

            case 'purchase_invoices':
                $rows = $this->db->query("
                    SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.po_ref_no, I.grandtotal, I.status, S.name AS supplier_name
                    FROM product_invoice_entry I LEFT JOIN supplier S ON S.id = I.supplier_id
                    WHERE I.invoice_date BETWEEN ? AND ? ORDER BY I.product_invoice_entry_id DESC LIMIT $limit
                ", array($from, $to))->result_array();
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'rows' => $rows);
                break;

            case 'dispatch_report':
                $this->load->model('Dashboardmodel');
                $d = $this->Dashboardmodel->get_dispatch_fg_dashboard($from, $to);
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'kpi' => $d['kpi'], 'recent_dispatches' => $d['recent_dispatches'], 'top_customers' => $d['top_customers']);
                break;

            case 'breakdowns':
                $this->load->model('Dashboardmodel');
                $d = $this->Dashboardmodel->get_machine_dashboard($from, $to);
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'kpi' => $d['kpi'], 'open_bds' => $d['open_bds']);
                break;

            case 'gate_passes':
                $rows = $this->db->table_exists('gate_pass')
                    ? $this->db->query("SELECT id, pass_type, pass_no, pass_date, party_name, purpose_category, machine_name, total_qty, total_approx_value, return_status FROM gate_pass WHERE status='Active' ORDER BY id DESC LIMIT $limit")->result_array()
                    : array();
                $res = array('report' => $rep, 'rows' => $rows);
                break;

            case 'energy_report':
                $this->load->model('Dashboardmodel');
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'data' => $this->Dashboardmodel->get_energy_dashboard($from, $to));
                break;

            case 'hr_employees':
                $res = array('report' => $rep, 'rows' => $this->db->query("SELECT E.emp_code, CONCAT(E.first_name,' ',E.last_name) AS name, D.name AS dept, E.mob, E.current_shift, E.status FROM employee E LEFT JOIN department D ON D.department_id=E.department_id WHERE E.status='Active' ORDER BY E.emp_code LIMIT $limit")->result_array());
                break;

            case 'hr_attendance':
                $rows = $this->db->query("SELECT entry_date, emp_code, shift, in_time, out_time, duty_type, ot_hours FROM daily_attendance WHERE entry_date BETWEEN ? AND ? ORDER BY entry_date DESC, emp_code ASC LIMIT $limit", array($from, $to))->result_array();
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'rows' => $rows);
                break;

            case 'accounts_summary':
                $this->load->model('account/Account_model', 'Acc');
                $res = array(
                    'report'    => $rep,
                    'cash_bank' => $this->Acc->get_cash_bank_balances(),
                    'pl'        => $this->Acc->get_profit_loss(),
                    'metrics'   => $this->Acc->get_financial_metrics(),
                    'tax'       => $this->Acc->get_tax_balance(),
                );
                break;

            case 'timeline':
                $this->load->model('Dashboardmodel');
                $res = array('report' => $rep, 'from_date' => $from, 'to_date' => $to, 'data' => $this->Dashboardmodel->get_factory_timeline($from, $to, $params['dept'] ?? 'ALL', $q));
                break;

            default:
                return array('error' => 'Unknown report name: ' . $rep, 'available_reports' => array(
                    'products','customers','suppliers','machines','grades','stock_store','stock_wip_fg','pending_orders',
                    'active_plans','production_report','scrap_report','qc_fg_report','qc_rm_report','po_list',
                    'purchase_invoices','dispatch_report','breakdowns','gate_passes','energy_report','hr_employees',
                    'hr_attendance','accounts_summary','timeline'
                ));
        }

        $res['answer_text'] = $this->format_query_answer($rep, $res, $from, $to);
        return $res;
    }

    /* =====================================================================
     * 5. UNIFIED PREVIEW / COMMIT ACTION ENGINE (ALL 19 WRITE ACTIONS)
     * ===================================================================== */
    public function execute_action($action, $payload = array(), $mode = 'preview', $source = 'API', $actor = 'AI', $file_hash = '')
    {
        $act = strtolower(trim((string)$action));
        $mode = (strtolower(trim((string)$mode)) === 'commit') ? 'commit' : 'preview';
        if (!is_array($payload)) $payload = array();
        $file_hash    = trim((string)$file_hash);
        $payload_hash = $this->compute_payload_hash($act, $payload);

        $module_map = array(
            'create_product'          => 'Product',
            'create_customer'         => 'Customer',
            'create_supplier'         => 'Supplier',
            'create_po'               => 'Purchase Order',
            'create_purchase_invoice' => 'Purchase Invoice / GRN',
            'create_store_issue'      => 'Store Issue',
            'create_gate_pass'        => 'Gate Pass (RGP/NRGP)',
            'create_production_plan'  => 'Production Plan',
            'create_production_entry' => 'Production Entry',
            'create_scrap_entry'      => 'Scrap',
            'create_qc_fg_test'       => 'FG Spool QC',
            'create_qc_rm_test'       => 'Incoming RM QC',
            'create_customer_order'   => 'Customer Order',
            'create_dispatch_invoice' => 'Sales Dispatch Invoice',
            'create_sales_return'     => 'Sales Return',
            'create_breakdown'        => 'Maintenance Breakdown',
            'create_energy_reading'   => 'Energy Gate Meter',
            'create_hr_attendance'    => 'HR Attendance',
            'create_account_voucher'  => 'Accounts Voucher',
        );

        $mod_name = $module_map[$act] ?? 'General';
        $method   = '_act_' . $act;

        if (!method_exists($this, $method)) {
            return array('ok' => false, 'error' => 'Unsupported action: ' . $act, 'supported_actions' => array_keys($module_map));
        }

        try {
            // 1. Universal Duplicate Photo Check (blocks re-saving the exact same photo across ALL modules!)
            if ($file_hash !== '') {
                $dup_img = $this->check_duplicate_photo($file_hash);
                if ($dup_img && ($dup_img['state'] ?? '') === 'Committed') {
                    $res = $this->validation_fail(array(
                        "Duplicate Photo Blocked: This exact photo was already saved to ERP ({$dup_img['module']} • Ref: {$dup_img['record_ref']} on {$dup_img['created_at']}). Same photo cannot create a 2nd entry!"
                    ));
                    $res['duplicate_photo'] = true;
                    $res['action'] = $act; $res['module'] = $mod_name; $res['mode'] = $mode;
                    return $res;
                }
            }

            // 2. Universal Duplicate Payload Fingerprint Check (blocks identical data even from a 2nd photo angle!)
            $dup_pay = $this->check_duplicate_payload($act, $payload);
            if ($dup_pay) {
                $res = $this->validation_fail(array(
                    "Duplicate Entry Blocked: Identical {$mod_name} entry was already saved (Ref: {$dup_pay['record_ref']} on {$dup_pay['created_at']})."
                ));
                $res['duplicate_payload'] = true;
                $res['action'] = $act; $res['module'] = $mod_name; $res['mode'] = $mode;
                return $res;
            }

            $res = $this->$method($payload, $mode, $actor);
            $res['action'] = $act;
            $res['module'] = $mod_name;
            $res['mode']   = $mode;

            $this->log_action(array(
                'source'        => $source,
                'action_name'   => $act,
                'module_name'   => $mod_name,
                'mode'          => $mode,
                'status'        => !empty($res['ok']) ? ($mode === 'commit' ? 'Committed' : 'Preview') : 'Failed',
                'record_id'     => $res['record_id'] ?? '',
                'record_ref'    => $res['record_ref'] ?? '',
                'summary'       => $res['summary'] ?? ($res['error'] ?? ''),
                'request_json'  => $payload,
                'response_json' => $res,
                'file_hash'     => $file_hash,
                'payload_hash'  => $payload_hash,
                'created_by'    => $actor,
            ));
            return $res;
        } catch (Throwable $e) {
            $err = array('ok' => false, 'action' => $act, 'module' => $mod_name, 'mode' => $mode, 'error' => $e->getMessage());
            $this->log_action(array(
                'source' => $source, 'action_name' => $act, 'module_name' => $mod_name, 'mode' => $mode,
                'status' => 'Error', 'summary' => $e->getMessage(), 'request_json' => $payload, 'response_json' => $err, 'created_by' => $actor
            ));
            return $err;
        }
    }

    /* ---------- ACTION 1: CREATE PRODUCT ---------- */
    private function _act_create_product($p, $mode, $actor)
    {
        $name = $this->safe_str($p['name'] ?? '');
        if ($name === '') return array('ok' => false, 'error' => 'Product name is required.');
        $ptype = $this->safe_str($p['product_type'] ?? 'FG', 'FG');
        $size  = $this->safe_str($p['size'] ?? '');
        $hsn   = $this->safe_str($p['hsn_code'] ?? (stripos($name, 'SS') !== false ? '7223' : '7217'));
        $prate = $this->safe_num($p['purchase_rate'] ?? 0);
        $srate = $this->safe_num($p['sales_rate'] ?? 0);
        $gst   = $this->safe_num($p['gst_per'] ?? 18);

        $preview = array(
            'name' => $name, 'product_type' => $ptype, 'size' => $size, 'hsn_code' => $hsn,
            'purchase_rate' => $prate, 'sales_rate' => $srate, 'cgst' => round($gst / 2, 2), 'sgst' => round($gst / 2, 2), 'igst' => $gst
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create Product: {$name} ({$ptype}, HSN {$hsn})", 'resolved' => $preview);
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'category_id' => intval($p['category_id'] ?? 1), 'name' => $name, 'product_code2' => $this->safe_str($p['code'] ?? ''),
            'details' => $this->safe_str($p['details'] ?? $name), 'unit_id' => intval($p['unit_id'] ?? 1),
            'no_of_days' => 7, 'reorder' => intval($p['reorder'] ?? 100), 'economic' => intval($p['economic'] ?? 200),
            'max_level' => intval($p['max_level'] ?? 1000), 'size' => $size,
            'row_mat_puc' => ($ptype === 'RM') ? 1 : 0, 'con_mat_puc' => (stripos($ptype, 'Cons') !== false) ? 1 : 0,
            'repeated' => 0, 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now,
            'status' => 'Active', 'save_in_store' => 1,
            'thread_data' => '', 'outer_dia_1' => '', 'outer_dia_2' => '', 'outer_dia_3' => '', 'outer_dia_4' => '', 'outer_dia_5' => '', 'outer_dia_6' => '',
            'inner_dia_1' => '', 'thread_length' => '', 'comp_length' => '', 'across_flat' => '', 'thinkness_data' => '', 'no_of_coil' => '',
            'comp_part1' => 0, 'comp_part2' => 0, 'comp_part3' => 0, 'comp_part4' => 0, 'comp_part5' => 0,
            'product_type' => $ptype, 'hsn_code' => $hsn,
            'cgst' => round($gst / 2, 2), 'sgst' => round($gst / 2, 2), 'igst' => $gst,
            'brand' => $this->safe_str($p['brand'] ?? ''), 'purchase_rate' => $prate, 'sales_rate' => $srate
        );
        $this->db->insert('product', $row);
        $id = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $id, 'record_ref' => $name, 'summary' => "Product #{$id} ({$name}) created.", 'view_url' => 'Product/list');
    }

    /* ---------- ACTION 2: CREATE CUSTOMER ---------- */
    private function _act_create_customer($p, $mode, $actor)
    {
        $name = $this->safe_str($p['name'] ?? '');
        if ($name === '') return array('ok' => false, 'error' => 'Customer name is required.');
        $preview = array(
            'name' => $name, 'gst_no' => $this->safe_str($p['gst_no'] ?? ''), 'telphone' => $this->safe_str($p['phone'] ?? ($p['telphone'] ?? '')),
            'email' => $this->safe_str($p['email'] ?? ''), 'address' => $this->safe_str($p['address'] ?? ''),
            'city' => $this->safe_str($p['city'] ?? ''), 'state' => $this->safe_str($p['state'] ?? '')
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create Customer: {$name}" . ($preview['gst_no'] ? " (GST: {$preview['gst_no']})" : ''), 'resolved' => $preview);
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'customer_code' => 'CUST-' . rand(1000, 9999), 'name' => $name, 'type' => $this->safe_str($p['type'] ?? 'Regular'),
            'our_unit' => 0, 'category_id' => '', 'telphone' => $preview['telphone'], 'whatsapp_no' => $preview['telphone'],
            'email' => $preview['email'], 'website' => '', 'address' => $preview['address'], 'city' => $preview['city'],
            'state' => $preview['state'], 'country' => 'India', 'zip' => $this->safe_str($p['zip'] ?? ''),
            'gst_no' => $preview['gst_no'], 'gst_no2' => '', 'gst_type' => 'Regular', 'pan_no' => $this->safe_str($p['pan_no'] ?? ''),
            'msme_no' => '', 'con_name1' => $this->safe_str($p['contact_person'] ?? ''), 'con_mob1' => $preview['telphone'], 'con_email1' => $preview['email'],
            'con_name2' => '', 'con_mob2' => '', 'con_email2' => '', 'icon' => '',
            'save_date' => $now, 'save_by' => $actor, 'update_by' => $actor, 'update_date' => $now, 'status' => 'Active',
            'vender_code' => '', 'designation1' => '', 'designation2' => '',
            'bill_name' => $name, 'bill_address' => $preview['address'], 'bill_city' => $preview['city'], 'bill_state' => $preview['state'], 'bill_country' => 'India', 'bill_zip' => '',
            'limit_of_dis' => 0, 'limit_of_days' => intval($p['credit_days'] ?? 30), 'payment_terms' => $this->safe_str($p['payment_terms'] ?? '30 Days'),
            'transporter_name' => '', 'bank_name' => '', 'bank_acc_no' => '', 'bank_ifsc' => '', 'bank_branch' => '',
            'current_amt_send' => 0, 'scheme1' => 0, 'dis_val1' => 0, 'dis_day1' => 0, 'dis_val2' => 0, 'dis_day2' => 0, 'dis_val3' => 0, 'dis_day3' => 0,
            'reg_grade' => '', 'reg_form_remarks' => '', 'reg_form_pic' => '', 'electronic_ref_no' => '', 'is_tcs' => 0, 'is_api' => 0, 'api_details' => '',
            'sales_person' => '', 'area_location' => $preview['city'], 'follow_up_date' => date('Y-m-d'), 'follow_up_last_status' => 0, 'follow_up_comments' => 0, 'show_in_follow_up' => 0, 'disputed_issue' => 0
        );
        $this->db->insert('customer', $row);
        $id = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $id, 'record_ref' => $name, 'summary' => "Customer #{$id} ({$name}) created.", 'view_url' => 'Customer/list');
    }

    /* ---------- ACTION 3: CREATE SUPPLIER ---------- */
    private function _act_create_supplier($p, $mode, $actor)
    {
        $name = $this->safe_str($p['name'] ?? '');
        if ($name === '') return array('ok' => false, 'error' => 'Supplier name is required.');
        $preview = array(
            'name' => $name, 'gst_no' => $this->safe_str($p['gst_no'] ?? ''), 'telphone' => $this->safe_str($p['phone'] ?? ($p['telphone'] ?? '')),
            'email' => $this->safe_str($p['email'] ?? ''), 'address' => $this->safe_str($p['address'] ?? ''),
            'city' => $this->safe_str($p['city'] ?? ''), 'state' => $this->safe_str($p['state'] ?? '')
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create Supplier: {$name}" . ($preview['gst_no'] ? " (GST: {$preview['gst_no']})" : ''), 'resolved' => $preview);
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'name' => $name, 'approved_no' => '', 'type' => $this->safe_str($p['type'] ?? 'RM Supplier'),
            'product_type' => $this->safe_str($p['product_type'] ?? 'RM'), 'category_id' => '',
            'telphone' => $preview['telphone'], 'email' => $preview['email'], 'address' => $preview['address'],
            'city' => $preview['city'], 'state' => $preview['state'], 'country' => 'India', 'zip' => $this->safe_str($p['zip'] ?? ''),
            'gst_no' => $preview['gst_no'], 'gst_type' => 'Regular', 'pan_no' => $this->safe_str($p['pan_no'] ?? ''), 'msme_no' => '',
            'tds_applicable' => 0, 'tds_percent' => 0,
            'con_name1' => $this->safe_str($p['contact_person'] ?? ''), 'con_mob1' => $preview['telphone'], 'con_email1' => $preview['email'],
            'con_name2' => '', 'con_mob2' => '', 'con_email2' => '', 'icon' => '',
            'save_date' => $now, 'save_by' => $actor, 'update_by' => $actor, 'update_date' => $now, 'status' => 'Active',
            'payment_terms' => $this->safe_str($p['payment_terms'] ?? '30 Days'), 'credit_days' => intval($p['credit_days'] ?? 30)
        );
        // Only keep columns that exist on supplier table
        $cols = $this->db->list_fields('supplier');
        $ins  = array();
        foreach ($row as $k => $v) { if (in_array($k, $cols, true)) $ins[$k] = $v; }
        $this->db->insert('supplier', $ins);
        $id = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $id, 'record_ref' => $name, 'summary' => "Supplier #{$id} ({$name}) created.", 'view_url' => 'Supplier/list');
    }

    /* ---------- ACTION 4: CREATE PURCHASE ORDER (PO) ---------- */
    private function _act_create_po($p, $mode, $actor)
    {
        $errs = array();
        $sup = $this->resolve_supplier($p['supplier_id'] ?? ($p['supplier_name'] ?? ''));
        if (!$sup) $errs[] = 'Supplier is missing or not found in ERP.';
        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items)) $errs[] = 'At least one PO item is required.';

        $po_date = !empty($p['po_date']) ? $this->strict_date($p['po_date']) : date('Y-m-d');
        if ($po_date === '') $errs[] = 'PO Date is incomplete or invalid.';

        $comp     = $this->get_company_row();
        $gst_per  = $this->safe_num($p['gst_per'] ?? 18);
        $gst_type = $this->resolve_gst_type($p['gst_type'] ?? '', $comp, $sup ?: array(), 'IGST');
        $resolved_items = array();
        $subtotal = 0.0;

        foreach ($items as $idx => $it) {
            $rn   = $idx + 1;
            $prod = $this->resolve_product($it['product_id'] ?? ($it['product_name'] ?? ''));
            $qty  = $this->safe_num($it['qty'] ?? 0);
            $rate = $this->safe_num($it['rate'] ?? ($prod ? $prod['purchase_rate'] : 0));
            if (!$prod) { $errs[] = "PO Item #{$rn} ('" . $this->safe_str($it['product_name'] ?? '') . "') does not match any Active Product."; continue; }
            if ($qty <= 0) { $errs[] = "PO Item #{$rn} ({$prod['name']}): Quantity must be > 0."; continue; }
            if ($rate <= 0) { $errs[] = "PO Item #{$rn} ({$prod['name']}): Purchase Rate must be > 0."; continue; }
            $amt = round($qty * $rate, 2);
            $subtotal += $amt;
            $resolved_items[] = array(
                'product_id'   => intval($prod['product_id']),
                'product_name' => $prod['name'],
                'hsn'          => $this->safe_str($it['hsn'] ?? ($prod['hsn_code'] ?: '7217')),
                'qty'          => $qty, 'rate' => $rate, 'amount' => $amt,
                'unit_id'      => intval($prod['unit_id']) ?: 1
            );
        }
        if (empty($resolved_items) && empty($errs)) $errs[] = 'No valid PO items with matched product, qty > 0, and rate > 0.';

        $next_id = intval($this->db->query("SELECT COALESCE(MAX(po_id),0)+1 AS n FROM po_entry")->row()->n);
        $po_no   = !$this->is_blank_val($p['po_no'] ?? '') ? $this->safe_str($p['po_no']) : ('PO-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT));
        if (!$this->is_blank_val($p['po_no'] ?? '')) {
            $dup_po = $this->db->query("SELECT po_id FROM po_entry WHERE LOWER(po_no) = LOWER(?) AND status = 'Active' LIMIT 1", array($po_no))->row_array();
            if ($dup_po) $errs[] = "Duplicate PO: PO No '{$po_no}' already exists (#{$dup_po['po_id']}).";
        }
        if (!empty($errs)) return $this->validation_fail($errs);

        $gst_amt  = round($subtotal * ($gst_per / 100), 2);
        $grand    = round($subtotal + $gst_amt, 0);
        $roundoff = round($grand - ($subtotal + $gst_amt), 2);

        $preview = array(
            'po_no' => $po_no, 'po_date' => $po_date, 'supplier_id' => intval($sup['id']), 'supplier_name' => $sup['name'],
            'subtotal' => $subtotal, 'gst_per' => $gst_per, 'gst_amt' => $gst_amt, 'grandtotal' => $grand, 'items' => $resolved_items
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create PO {$po_no} to {$sup['name']} — " . count($resolved_items) . " item(s), Grand Total ₹" . number_format($grand, 0), 'resolved' => $preview);
        }

        $exp_days = intval($comp['po_expire_after_days'] ?? 30);
        if ($exp_days <= 0) $exp_days = 30;
        $validity = date('Y-m-d', strtotime($po_date . " +{$exp_days} days"));
        $stage    = !empty($p['auto_approve']) ? '4' : '1';
        $is_cgst  = ($gst_type === 'CGST_SGST' || $gst_type === 'LOCAL');
        $now_dt   = date('Y-m-d');
        $now_dtm  = date('Y-m-d H:i:s');

        $po_row = array(
            'po_no' => $po_no, 'po_type' => $this->safe_str($p['po_type'] ?? 'RM'), 'po_date' => $po_date, 'po_validity' => $validity,
            'quotation_ref' => $this->safe_str($p['quotation_ref'] ?? ''), 'quotation_date' => $po_date, 'indent_ref' => '',
            'com_gst' => $comp['gstno'] ?? '', 'com_email' => $comp['email'] ?? '',
            'supplier_id' => intval($sup['id']), 's_name' => $sup['name'], 's_address' => $sup['address'] ?? '', 's_city' => $sup['city'] ?? '',
            's_person_name' => $sup['con_name1'] ?? '', 's_person_mob' => $sup['con_mob1'] ?? ($sup['telphone'] ?? ''), 's_email' => $sup['email'] ?? '',
            'total_old' => $subtotal, 'dis_per' => '0', 'dis_amt' => '0', 'total' => $subtotal,
            'ffc_charge' => '0', 'ffc_gst_per' => '0', 'ffc_gst_amt' => '0', 'ffc_amt' => '0',
            'gst_type' => $is_cgst ? 'CGST/SGST' : 'IGST',
            'gstval' => $is_cgst ? ($gst_per / 2) : '0', 'gstcharge' => $is_cgst ? round($gst_amt / 2, 2) : '0',
            'sgst_total' => $is_cgst ? round($gst_amt / 2, 2) : 0, 'cgst_total' => $is_cgst ? round($gst_amt / 2, 2) : 0, 'igst_total' => $is_cgst ? 0 : $gst_amt,
            'gstval2' => $is_cgst ? ($gst_per / 2) : '0', 'gstcharge2' => $is_cgst ? round($gst_amt / 2, 2) : '0',
            'gstval3' => $is_cgst ? '0' : $gst_per, 'gstcharge3' => $is_cgst ? '0' : $gst_amt,
            'roundoff' => $roundoff, 'amount_word' => '', 'grandtotal' => $grand,
            'del_schedule' => $this->safe_str($p['delivery_schedule'] ?? 'Immediate'), 'expected_delivery_date' => $this->safe_date($p['expected_delivery_date'] ?? '', date('Y-m-d', strtotime($po_date . ' +7 days'))),
            'payment_terms' => $this->safe_str($p['payment_terms'] ?? ($sup['payment_terms'] ?? '30 Days')),
            'del_place' => 'Factory Works', 'mod_of_dis' => 'Road', 'remarks' => $this->safe_str($p['remarks'] ?? 'Created via AI Copilot'),
            'terms_conditions' => '', 'loading_charge' => '0', 'mtc_required' => 'Yes',
            'stage' => $stage, 'created_by' => $actor, 'created_date' => $now_dt,
            'dept_aproved_by' => $stage === '4' ? $actor : '', 'dept_aproved_date' => $now_dtm,
            'aproved_by' => $stage === '4' ? $actor : '', 'aproved_date' => $now_dtm,
            'reject_by' => '', 'reject_date' => '0000-00-00', 'mail_send_by' => '', 'mail_send_date' => '0000-00-00',
            'comment' => '', 'text_edited' => 0, 'out_print_option_set' => 0, 'no_of_page' => '',
            'status' => 'Active', 'save_by' => $actor, 'save_date' => $now_dt, 'update_by' => $actor, 'update_date' => $now_dt,
            'order_by' => $actor, 'department' => 'Purchase', 'mc_no' => '', 'pcc_img_status' => 0, 'pcc_img' => '', 'invoice_entry_disable' => 0
        );
        $this->db->insert('po_entry', $po_row);
        $po_id = intval($this->db->insert_id());

        foreach ($resolved_items as $ri) {
            $ig = round($ri['amount'] * ($gst_per / 100), 2);
            $this->db->insert('po_entry_details', array(
                'po_entry_id' => $po_id, 'po_no' => $po_no, 'po_date' => $po_date, 'supplier_id' => intval($sup['id']),
                'category_id' => 1, 'product_id' => $ri['product_id'], 'goodsdetails' => $ri['product_name'], 'hsn' => $ri['hsn'],
                'qunt' => $ri['qty'], 'rate' => $ri['rate'], 'disc' => '0', 'unitname_id' => $ri['unit_id'],
                'net' => $ri['qty'], 'amount' => $ri['amount'], 'save_date' => $now_dt, 'save_by' => $actor,
                'rev_qunt' => '0', 'rev_amount' => '0', 'update_by' => $actor, 'update_date' => $now_dt, 'stage' => 0,
                'itemsgst' => $is_cgst ? ($gst_per / 2) : '0', 'itemcgst' => $is_cgst ? ($gst_per / 2) : '0', 'itemigst' => $is_cgst ? '0' : $gst_per, 'itemgstrs' => $ig
            ));
        }

        return array(
            'ok' => true, 'record_id' => $po_id, 'record_ref' => $po_no,
            'summary' => "PO {$po_no} created for {$sup['name']} (₹" . number_format($grand, 0) . ").",
            'view_url' => 'Po/new_po_list', 'print_url' => 'Welcome/print_po/' . $po_id
        );
    }

    /* ---------- ACTION 5: CREATE PURCHASE INVOICE / GRN (FROM SUPPLIER BILL PHOTO!) ---------- */
    private function _act_create_purchase_invoice($p, $mode, $actor)
    {
        $errs = array();
        $sup = $this->resolve_supplier($p['supplier_id'] ?? ($p['supplier_name'] ?? ''));
        if (!$sup) {
            $errs[] = 'Supplier not found: "' . $this->safe_str($p['supplier_name'] ?? '') . '" (must match an Active Supplier in ERP).';
        }

        // Strict Invoice No validation (NEVER auto-generate or accept blank/placeholder or PO No copied as Invoice No!)
        $raw_inv_no = $this->safe_str($p['invoice_no'] ?? '');
        $po_ref_no  = $this->safe_str($p['po_ref_no'] ?? ($p['po_no'] ?? ''));
        if ($this->is_blank_val($raw_inv_no)) {
            $errs[] = 'Invoice No is missing or blank on the document.';
        } else {
            if ($po_ref_no !== '' && strcasecmp($raw_inv_no, $po_ref_no) === 0) {
                $errs[] = "Invoice No ('{$raw_inv_no}') is identical to PO No — Invoice No appears missing on the bill!";
            } else {
                // Also check if extracted invoice_no actually matches an existing PO No in po_entry!
                $po_hit = $this->db->query("SELECT po_no FROM po_entry WHERE po_no = ? LIMIT 1", array($raw_inv_no))->row_array();
                if ($po_hit && $this->is_blank_val($p['confirm_invoice_matches_po'] ?? '')) {
                    $errs[] = "Invoice No ('{$raw_inv_no}') matches existing PO No '{$po_hit['po_no']}' — Invoice No appears missing on the bill!";
                }
            }
        }

        // Strict Invoice Date validation (must be a real complete date, NOT blank or ____/____/2026!)
        $inv_date = $this->strict_date($p['invoice_date'] ?? '');
        if ($inv_date === '') {
            $errs[] = 'Invoice Date is missing or incomplete (valid DD-MM-YYYY or YYYY-MM-DD required).';
        }

        // Duplicate Purchase Invoice check for same supplier + invoice_no
        if ($sup && $raw_inv_no !== '' && !$this->is_blank_val($raw_inv_no)) {
            $dup = $this->db->query("SELECT product_invoice_entry_id FROM product_invoice_entry WHERE supplier_id = ? AND LOWER(invoice_no) = LOWER(?) AND status = 'Active' LIMIT 1", array(intval($sup['id']), $raw_inv_no))->row_array();
            if ($dup) {
                $errs[] = "Duplicate Invoice: Invoice No '{$raw_inv_no}' from {$sup['name']} is already entered (GRN #{$dup['product_invoice_entry_id']}).";
            }
        }

        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items)) {
            $errs[] = 'At least one invoice item is required.';
        }

        $comp     = $this->get_company_row();
        $inv_no   = $raw_inv_no;
        $gst_per  = $this->safe_num($p['gst_per'] ?? 18);
        $gst_type = $this->resolve_gst_type($p['gst_type'] ?? '', $comp, $sup ?: array(), 'IGST');
        $resolved_items = array();
        $subtotal = 0.0; $tot_wt = 0.0;

        foreach ($items as $idx => $it) {
            $row_no = $idx + 1;
            $prod = $this->resolve_product($it['product_id'] ?? ($it['product_name'] ?? ''));
            $qty  = $this->safe_num($it['qty'] ?? ($it['net_qty'] ?? 0));
            $rate = $this->safe_num($it['rate'] ?? ($prod ? $prod['purchase_rate'] : 0));
            $will_auto_create = false;
            $auto_created_flag = false;
            if (!$prod && !empty($p['auto_create_products'])) {
                $raw_pname = trim($this->safe_str($it['product_name'] ?? ''));
                if ($raw_pname !== '') {
                    $is_ss = (stripos($raw_pname, 'SS') !== false || stripos($raw_pname, 'Stainless') !== false || stripos($raw_pname, '304') !== false || stripos($raw_pname, '316') !== false);
                    $auto_hsn = $this->safe_str($it['hsn'] ?? ($is_ss ? '7223' : '7217'));
                    $auto_size = '';
                    // Match decimal wire diameter FIRST so "SS G304 0.35mm" extracts "0.35" instead of "304"
                    if (preg_match('/\b(\d+\.\d{1,3})\s*(?:mm)?\b/i', $raw_pname, $sm)) {
                        $auto_size = $sm[1];
                    } elseif (preg_match('/\b(\d{1,2})\s*mm\b/i', $raw_pname, $sm)) {
                        $auto_size = $sm[1];
                    }

                    if ($mode === 'preview') {
                        // NEVER insert into `product` during preview mode
                        $prod = array(
                            'product_id'    => 0,
                            'name'          => $raw_pname,
                            'product_type'  => 'RM',
                            'size'          => $auto_size,
                            'hsn_code'      => $auto_hsn,
                            'unit_id'       => 1,
                            'purchase_rate' => $rate > 0 ? $rate : 0,
                        );
                        $will_auto_create = true;
                    } else {
                        // Commit mode: supply all 23+ NOT NULL columns of `product` safely
                        $cat_id = 1;
                        if ($this->db->table_exists('category')) {
                            $cat_row = $this->db->query("SELECT category_id FROM category WHERE UPPER(product_type) = 'RM' OR LOWER(name) LIKE '%raw%' OR LOWER(name) LIKE '%wire%' ORDER BY CASE WHEN UPPER(product_type)='RM' THEN 0 ELSE 1 END, category_id ASC LIMIT 1")->row_array();
                            if (!empty($cat_row['category_id'])) $cat_id = intval($cat_row['category_id']);
                        }
                        $now_ts = date('Y-m-d H:i:s');
                        $half_g = round($gst_per / 2, 2);
                        $this->db->insert('product', array(
                            'category_id'   => $cat_id,
                            'name'          => $raw_pname,
                            'product_code2' => '',
                            'details'       => 'Auto-created RM product from Purchase Invoice ' . $inv_no,
                            'unit_id'       => 1,
                            'no_of_days'    => 7,
                            'reorder'       => 100,
                            'economic'      => 200,
                            'max_level'     => 1000,
                            'size'          => $auto_size,
                            'row_mat_puc'   => 1,
                            'con_mat_puc'   => 0,
                            'repeated'      => 0,
                            'save_by'       => $actor,
                            'save_date'     => $now_ts,
                            'update_by'     => $actor,
                            'update_date'   => $now_ts,
                            'status'        => 'Active',
                            'save_in_store' => 1,
                            'thread_data'   => '',
                            'outer_dia_1'   => $auto_size,
                            'outer_dia_2'   => '',
                            'outer_dia_3'   => '',
                            'outer_dia_4'   => '',
                            'outer_dia_5'   => '',
                            'outer_dia_6'   => '',
                            'inner_dia_1'   => '',
                            'thread_length' => '',
                            'comp_length'   => '',
                            'across_flat'   => '',
                            'thinkness_data'=> '',
                            'no_of_coil'    => '',
                            'comp_part1'    => 0,
                            'comp_part2'    => 0,
                            'comp_part3'    => 0,
                            'comp_part4'    => 0,
                            'comp_part5'    => 0,
                            'product_type'  => 'RM',
                            'hsn_code'      => $auto_hsn,
                            'sgst'          => $half_g,
                            'cgst'          => $half_g,
                            'igst'          => $gst_per,
                            'brand'         => '',
                            'purchase_rate' => $rate > 0 ? $rate : 0,
                            'sales_rate'    => 0,
                        ));
                        $new_pid = intval($this->db->insert_id());
                        if ($new_pid > 0) {
                            $prod = $this->db->get_where('product', array('product_id' => $new_pid))->row_array();
                            $auto_created_flag = true;
                        }
                    }
                }
            }
            if (!$prod) {
                $errs[] = "Item #{$row_no} ('" . $this->safe_str($it['product_name'] ?? '') . "') does not match any Active Product in ERP.";
                continue;
            }
            if ($qty <= 0) {
                $errs[] = "Item #{$row_no} ({$prod['name']}): Quantity must be > 0.";
                continue;
            }
            if ($rate <= 0) {
                $errs[] = "Item #{$row_no} ({$prod['name']}): Rate must be > 0.";
                continue;
            }
            $amt = round($qty * $rate, 2);
            $subtotal += $amt; $tot_wt += $qty;
            $ptype = $prod['product_type'] ?: 'RM';
            $is_rm = (strtoupper(trim($ptype)) === 'RM' || stripos($ptype, 'Raw') !== false);
            $grade = $this->resolve_grade($it['grade_id'] ?? ($it['grade'] ?? ''));
            $resolved_item = array(
                'product_id'   => intval($prod['product_id']),
                'product_name' => $prod['name'],
                'product_type' => $ptype,
                'size'         => $this->safe_str($prod['size'] ?? ''),
                'qc_hold'      => $is_rm ? 1 : 0,
                'grade_id'     => $grade ? intval($grade['id']) : 0,
                'grade_name'   => $grade ? $grade['name'] : $this->safe_str($it['grade'] ?? ''),
                'lotno'        => $this->safe_str($it['lotno'] ?? ($it['heat_no'] ?? 'General')),
                'hsn'          => $this->safe_str($it['hsn'] ?? ($prod['hsn_code'] ?: '7217')),
                'package'      => max(1, intval($it['packages'] ?? ($it['coils'] ?? 1))),
                'qty'          => $qty, 'rate' => $rate, 'amount' => $amt,
                'unit_id'      => intval($prod['unit_id']) ?: 1
            );
            if ($will_auto_create) $resolved_item['will_auto_create'] = true;
            if ($auto_created_flag) $resolved_item['auto_created'] = true;
            $resolved_items[] = $resolved_item;
        }
        if (empty($resolved_items) && empty($errs)) {
            $errs[] = 'No valid invoice line items with matched product, qty > 0, and rate > 0.';
        }
        if (!empty($errs)) {
            return $this->validation_fail($errs);
        }

        $gst_amt = round($subtotal * ($gst_per / 100), 2);
        $grand   = round($subtotal + $gst_amt, 0);
        $roundoff = round($grand - ($subtotal + $gst_amt), 2);

        $preview = array(
            'invoice_no' => $inv_no, 'invoice_date' => $inv_date, 'supplier_id' => intval($sup['id']), 'supplier_name' => $sup['name'],
            'po_ref_no' => $this->safe_str($p['po_ref_no'] ?? ''), 'vehicle_no' => $this->safe_str($p['vehicle_no'] ?? ''),
            'subtotal' => $subtotal, 'gst_amt' => $gst_amt, 'grandtotal' => $grand, 'total_qty' => $tot_wt, 'items' => $resolved_items
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Purchase Invoice {$inv_no} from {$sup['name']} — {$tot_wt} Kg, Grand Total ₹" . number_format($grand, 0) . " (RM items auto-routed to Incoming QC Hold)", 'resolved' => $preview);
        }

        $is_cgst = ($gst_type === 'CGST_SGST' || $gst_type === 'LOCAL');
        $now_dt  = date('Y-m-d');
        $now_dtm = date('Y-m-d H:i:s');
        $save_no = 'GRN-' . date('ymd') . '-' . rand(100, 999);

        $this->db->insert('product_invoice_entry', array(
            'supplier_id' => intval($sup['id']), 'type' => 'Purchase', 'invoice_no' => $inv_no, 'invoice_date' => $inv_date,
            'due_date' => date('Y-m-d', strtotime($inv_date . ' +30 days')),
            'transport_mode' => $this->safe_str($p['transport_mode'] ?? 'Road'), 'vehicle_no' => $preview['vehicle_no'],
            'gate_pass_no' => $this->safe_str($p['gate_pass_no'] ?? ''), 'eway_bill_no' => $this->safe_str($p['eway_bill_no'] ?? ''),
            'lr_no' => $this->safe_str($p['lr_no'] ?? ''), 'po_ref_no' => $preview['po_ref_no'],
            'raw_material_from' => 'Supplier', 'purchase_dept' => 'Store',
            'product_invoice_save_date' => $now_dt, 'product_invoice_save_no' => $save_no,
            'total_old' => $subtotal, 'dis_per' => '0', 'dis_amt' => '0', 'total' => $subtotal,
            'ffc_charge' => '0', 'ffc_gst_per' => '0', 'ffc_gst_amt' => '0', 'ffc_amt' => '0',
            'gstval' => $is_cgst ? ($gst_per / 2) : '0', 'gstcharge' => $is_cgst ? round($gst_amt / 2, 2) : '0',
            'sgst_total' => $is_cgst ? round($gst_amt / 2, 2) : 0, 'cgst_total' => $is_cgst ? round($gst_amt / 2, 2) : 0, 'igst_total' => $is_cgst ? 0 : $gst_amt,
            'gstval2' => $is_cgst ? ($gst_per / 2) : '0', 'gstcharge2' => $is_cgst ? round($gst_amt / 2, 2) : '0',
            'gstval3' => $is_cgst ? '0' : $gst_per, 'gstcharge3' => $is_cgst ? '0' : $gst_amt,
            'gst_type' => $is_cgst ? 'CGST/SGST' : 'IGST', 'roundoff' => $roundoff, 'amount_weight_sum' => $tot_wt,
            'grandtotal' => $grand, 'status' => 'Active', 'ext_weight_bridge' => '', 'int_weight_bridge' => '', 'diff_weight_bridge' => '',
            'coil_wise_details' => '', 'remarks' => $this->safe_str($p['remarks'] ?? 'Entered via AI Scanner'),
            'print_status' => 0, 'same_company' => 'No', 'save_by' => $actor, 'save_date' => $now_dtm, 'update_by' => $actor, 'update_date' => $now_dtm
        ));
        $inv_id = intval($this->db->insert_id());

        foreach ($resolved_items as $ri) {
            $ig = round($ri['amount'] * ($gst_per / 100), 2);
            $this->db->insert('product_invoice_entry_details', array(
                'product_invoice_entry_id' => $inv_id, 'product_invoice_save_no' => $save_no,
                'invoice_no' => $inv_no, 'invoice_date' => $inv_date, 'supplier_id' => intval($sup['id']),
                'product_id' => $ri['product_id'], 'product_grade_id' => $ri['grade_id'], 'lotno' => $ri['lotno'],
                'hsn' => $ri['hsn'], 'package' => $ri['package'], 'net' => $ri['qty'], 'unitname_id' => $ri['unit_id'],
                'prePrice' => $ri['rate'], 'discount' => '0', 'price' => $ri['rate'], 'amount' => $ri['amount'],
                'itemsgst' => $is_cgst ? ($gst_per / 2) : '0', 'itemcgst' => $is_cgst ? ($gst_per / 2) : '0', 'itemigst' => $is_cgst ? '0' : $gst_per, 'itemgstrs' => $ig,
                'poid' => $this->safe_str($p['po_id'] ?? '0'), 'total_po_qty' => $ri['qty'], 'total_rec' => $ri['qty'],
                'stage' => $ri['qc_hold'] ? 'QC Hold' : 'Stored', 'notrepeat' => 0, 'qc_check' => $ri['qc_hold'],
                'details_save_date' => $now_dt, 'place' => 'Store', 'save_by' => $actor, 'save_date' => $now_dt,
                'update_by' => $actor, 'update_date' => $now_dt, 'if_316' => 0
            ));
            // Non-RM items post directly into product_stock; RM waits for Incoming RM QC!
            if (!$ri['qc_hold'] && $ri['product_id'] > 0) {
                $this->_add_store_stock($ri['product_id'], $ri['lotno'], $ri['grade_id'], $ri['qty'], $ri['amount'], $ri['package'], $actor);
            }
        }

        return array(
            'ok' => true, 'record_id' => $inv_id, 'record_ref' => $inv_no,
            'summary' => "Purchase Invoice {$inv_no} saved (₹" . number_format($grand, 0) . "). RM items queued for Incoming RM QC.",
            'view_url' => 'Po/invoice_list', 'print_url' => 'Po/invoice_receive_print/' . $inv_id
        );
    }

    private function _add_store_stock($product_id, $lotno, $grade_id, $qty, $amt, $pkg, $actor, $comment = 'AI GRN Store Post')
    {
        $pid = intval($product_id);
        if ($pid <= 0 || $qty <= 0) return;
        $this->load->model('Mymodel');
        $this->load->model('Storemodel');
        $lot_str = trim((string)$lotno) !== '' ? trim((string)$lotno) : 'General';
        $gid_str = intval($grade_id) > 0 ? (string)intval($grade_id) : '';
        $this->Storemodel->update_stock(
            'ADD',
            $comment,
            array($pid, $lot_str, $gid_str, round(floatval($qty), 2), round(floatval($amt), 2), intval($pkg), 0)
        );
    }

    /* ---------- ACTION 6: CREATE STORE MATERIAL ISSUE ---------- */
    private function _act_create_store_issue($p, $mode, $actor)
    {
        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items) && !empty($p['product_name'] ?? ($p['product_id'] ?? ''))) {
            $items = array($p);
        }
        if (empty($items)) return array('ok' => false, 'error' => 'Provide at least one item to issue.');

        $dt   = $this->safe_date($p['entry_date'] ?? '', date('Y-m-d'));
        $dept = $this->safe_str($p['dept'] ?? 'Production', 'Production');
        $mc   = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        $res_items = array();
        $tot_qty = 0.0;

        foreach ($items as $it) {
            $prod = $this->resolve_product($it['product_id'] ?? ($it['product_name'] ?? ''));
            $qty  = $this->safe_num($it['qty'] ?? ($it['issue_qty'] ?? 0));
            if (!$prod || $qty <= 0) continue;
            $tot_qty += $qty;
            $res_items[] = array(
                'product_id' => intval($prod['product_id']), 'product_name' => $prod['name'],
                'product_type' => $prod['product_type'], 'size' => $prod['size'], 'qty' => $qty,
                'pkg' => intval($it['pkg'] ?? 1), 'received_by' => $this->safe_str($it['received_by'] ?? ($p['request_by'] ?? 'Shop Floor'))
            );
        }
        if (empty($res_items)) return array('ok' => false, 'error' => 'No matching active product with qty > 0.');

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Store Issue on {$dt} to {$dept} — " . count($res_items) . " item(s), Total {$tot_qty} Qty", 'resolved' => array('entry_date' => $dt, 'dept' => $dept, 'machine' => $mc ? $mc['name'] : '', 'items' => $res_items));
        }

        $now_dt = date('Y-m-d');
        $ind_no = 'ISS-' . date('ymd') . '-' . rand(100, 999);
        $this->db->insert('indent_store_req', array(
            'indent_no' => $ind_no, 'entry_date' => $dt, 'dept' => $dept, 'mc_no' => $mc ? intval($mc['mc_id']) : 0,
            'comment' => $this->safe_str($p['remarks'] ?? 'Issued via AI'), 'indentor' => $this->safe_str($p['request_by'] ?? $actor),
            'request_by' => $this->safe_str($p['request_by'] ?? $actor), 'stage' => 2,
            'save_by' => $actor, 'save_date' => $now_dt, 'update_by' => $actor, 'update_date' => $now_dt,
            'issue_type' => $this->safe_str($p['issue_type'] ?? 'RM'), 'purpose' => $this->safe_str($p['purpose'] ?? 'Production'),
            'shift' => $this->safe_str($p['shift'] ?? 'A'), 'work_order_no' => $this->safe_str($p['work_order_no'] ?? '')
        ));
        $req_id = intval($this->db->insert_id());

        foreach ($res_items as $ri) {
            $this->db->insert('indent_store_req_details', array(
                'indent_store_req_id' => $req_id, 'product_id' => $ri['product_id'], 'qunt' => $ri['qty'], 'issuequnt' => $ri['qty'],
                'grade' => '', 'lotno' => 'General', 'receivedby' => $ri['received_by'], 'amt' => 0, 'pkg' => (string)$ri['pkg'],
                'rowremrks' => 'AI Issue', 'notfound' => '', 'new_product_name' => $ri['product_name'], 'save_by' => $actor, 'save_date' => $now_dt
            ));
            // Deduct from product_stock clamped >= 0
            $ps = $this->db->query("SELECT product_stock_id, recive_stock_level FROM product_stock WHERE product_id = ? AND recive_stock_level > 0 ORDER BY product_stock_id ASC LIMIT 1", array($ri['product_id']))->row_array();
            if ($ps) {
                $new_lv = max(0, round(floatval($ps['recive_stock_level']) - $ri['qty'], 2));
                $this->db->where('product_stock_id', $ps['product_stock_id'])->update('product_stock', array('recive_stock_level' => $new_lv, 'update_by' => $actor, 'update_date' => date('Y-m-d H:i:s')));
            }
            // If RM, add to WIP stock
            if (strtoupper(trim($ri['product_type'])) === 'RM') {
                $this->_adjust_floor_stock($ri['product_id'], $ri['product_name'], 'WIP', $ri['size'], 0, $ri['qty'], $ri['pkg']);
            }
        }
        return array('ok' => true, 'record_id' => $req_id, 'record_ref' => $ind_no, 'summary' => "Store Issue #{$req_id} ({$tot_qty} Qty) saved.", 'view_url' => 'Store/issue_list');
    }

    private function _adjust_floor_stock($product_id, $spec_label, $dept, $size, $grade_id, $delta_kg, $delta_spools = 0)
    {
        $now = date('Y-m-d H:i:s');
        $ex = $this->db->get_where('stock', array(
            'product_id' => intval($product_id), 'stock_dept' => $dept, 'grade_id' => intval($grade_id)
        ))->row_array();
        if ($ex) {
            $nw = max(0, round(floatval($ex['weight']) + $delta_kg, 2));
            $nc = max(0, intval($ex['no_of_coils']) + intval($delta_spools));
            $this->db->where('stock_id', $ex['stock_id'])->update('stock', array('weight' => $nw, 'no_of_coils' => $nc, 'update_by' => 1, 'update_date' => $now));
        } elseif ($delta_kg > 0) {
            $this->db->insert('stock', array(
                'product_id' => intval($product_id), 'spec_label' => $spec_label, 'stock_dept' => $dept,
                'size' => $size, 'dia' => $size, 'oil' => '', 'spool_coil' => ($dept === 'FG' ? 'Spool' : 'Bobbin'),
                'grade_id' => intval($grade_id), 'product_type_id' => 0, 'no_of_coils' => max(0, intval($delta_spools)),
                'weight' => round($delta_kg, 2), 'unit' => 1, 'save_by' => 1, 'save_date' => $now, 'update_by' => 1, 'update_date' => $now
            ));
        }
    }

    /* ---------- ACTION 7: CREATE GATE PASS (RGP / NRGP) ---------- */
    private function _act_create_gate_pass($p, $mode, $actor)
    {
        $ptype = strtoupper($this->safe_str($p['pass_type'] ?? 'RGP', 'RGP'));
        if (!in_array($ptype, array('RGP', 'NRGP'), true)) $ptype = 'RGP';
        $party = $this->safe_str($p['party_name'] ?? '');
        if ($party === '') return array('ok' => false, 'error' => 'party_name is required for Gate Pass.');
        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items)) $items = array(array('item_name' => $this->safe_str($p['item_name'] ?? 'Material'), 'qty' => $this->safe_num($p['qty'] ?? 1), 'unit' => $this->safe_str($p['unit'] ?? 'Nos'), 'approx_value' => $this->safe_num($p['approx_value'] ?? 0)));

        $mc = $this->resolve_machine($p['machine_id'] ?? ($p['machine_name'] ?? ''));
        $pdate = $this->safe_date($p['pass_date'] ?? '', date('Y-m-d'));
        $exp   = ($ptype === 'RGP') ? $this->safe_date($p['expected_return_date'] ?? '', date('Y-m-d', strtotime($pdate . ' +7 days'))) : null;
        $tot_qty = 0.0; $tot_val = 0.0;
        foreach ($items as $it) { $tot_qty += $this->safe_num($it['qty'] ?? 1); $tot_val += $this->safe_num($it['approx_value'] ?? 0); }

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create {$ptype} Gate Pass to {$party} — " . count($items) . " item(s), Qty {$tot_qty}, Approx ₹" . number_format($tot_val, 0), 'resolved' => array('pass_type' => $ptype, 'party_name' => $party, 'pass_date' => $pdate, 'expected_return_date' => $exp, 'machine' => $mc ? $mc['name'] : '', 'items' => $items));
        }

        $next_id = intval($this->db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM gate_pass")->row()->n);
        $pass_no = $ptype . '-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('gate_pass', array(
            'company_id' => $this->cid(), 'pass_type' => $ptype, 'pass_no' => $pass_no, 'pass_date' => $pdate,
            'out_time' => date('H:i'), 'expected_return_date' => $exp,
            'party_type' => $this->safe_str($p['party_type'] ?? 'Supplier'), 'supplier_id' => 0, 'customer_id' => 0,
            'party_name' => $party, 'party_address' => $this->safe_str($p['party_address'] ?? ''),
            'party_gst' => $this->safe_str($p['party_gst'] ?? ''), 'party_contact' => '', 'party_mobile' => $this->safe_str($p['party_mobile'] ?? ''),
            'purpose_category' => $this->safe_str($p['purpose_category'] ?? ($ptype === 'RGP' ? 'Repair / Maintenance' : 'Sample / Other')),
            'is_machine_related' => $mc ? 1 : 0, 'machine_id' => $mc ? intval($mc['mc_id']) : 0, 'machine_name' => $mc ? $mc['name'] : '',
            'breakdown_id' => intval($p['breakdown_id'] ?? 0), 'breakdown_ref' => '',
            'department' => $this->safe_str($p['department'] ?? 'Maintenance'), 'requested_by' => $actor, 'authorized_by' => $actor, 'security_officer' => '',
            'transport_mode' => 'Road', 'vehicle_no' => $this->safe_str($p['vehicle_no'] ?? ''), 'driver_name' => '', 'driver_mobile' => '', 'lr_no' => '', 'eway_bill_no' => '',
            'total_items' => count($items), 'total_qty' => $tot_qty, 'total_returned_qty' => 0, 'total_approx_value' => $tot_val,
            'return_status' => ($ptype === 'RGP') ? 'Out - Pending Return' : 'Not Applicable',
            'remarks' => $this->safe_str($p['remarks'] ?? 'Created via AI'), 'status' => 'Active', 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $gp_id = intval($this->db->insert_id());
        if ($this->db->table_exists('gate_pass_items')) {
            foreach ($items as $it) {
                $this->db->insert('gate_pass_items', array(
                    'gate_pass_id' => $gp_id, 'item_name' => $this->safe_str($it['item_name'] ?? 'Material'),
                    'qty' => $this->safe_num($it['qty'] ?? 1), 'unit' => $this->safe_str($it['unit'] ?? 'Nos'),
                    'approx_value' => $this->safe_num($it['approx_value'] ?? 0), 'defect_or_work' => $this->safe_str($it['defect_or_work'] ?? ($p['remarks'] ?? '')),
                    'returned_qty' => 0, 'item_status' => ($ptype === 'RGP' ? 'Pending Return' : 'Closed')
                ));
            }
        }
        return array('ok' => true, 'record_id' => $gp_id, 'record_ref' => $pass_no, 'summary' => "{$ptype} Gate Pass {$pass_no} created for {$party}.", 'view_url' => 'Gatepass/list_all');
    }

    /* ---------- ACTION 8: CREATE PRODUCTION PLAN ---------- */
    private function _act_create_production_plan($p, $mode, $actor)
    {
        $errs  = array();
        $prod  = $this->resolve_product($p['product_id'] ?? ($p['product_name'] ?? ''));
        $grade = $this->resolve_grade($p['grade_id'] ?? ($p['grade'] ?? ''));
        $cust  = $this->resolve_customer($p['customer_id'] ?? ($p['customer_name'] ?? ''));
        $mc    = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        $qty   = $this->safe_num($p['target_qty'] ?? 0);
        $due   = !empty($p['due_date']) ? $this->strict_date($p['due_date']) : date('Y-m-d', strtotime('+7 days'));
        if (!$prod) $errs[] = 'FG Product is missing or does not match an Active Product.';
        if (!$grade) $errs[] = 'Material Grade (e.g. G304, 38B, 51A, 52B, 62A, 62B) is missing or invalid.';
        if ($qty <= 0) $errs[] = 'Target Quantity (target_qty Kg) must be > 0.';
        if ($due === '') $errs[] = 'Due Date is invalid.';
        if (!empty($errs)) return $this->validation_fail($errs);

        $spec = $prod['name'];
        $next_id = intval($this->db->query("SELECT COALESCE(MAX(plan_id),0)+1 AS n FROM production_plan")->row()->n);
        $code = 'RP-' . date('M') . '-' . str_pad($next_id, 2, '0', STR_PAD_LEFT);

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Create Production Plan {$code}: {$spec} — {$qty} Kg (Due {$due})", 'resolved' => array('plan_code' => $code, 'spec_label' => $spec, 'grade' => $grade ? $grade['name'] : '', 'customer' => $cust ? $cust['name'] : 'Stock Plan', 'machine' => $mc ? $mc['name'] : '', 'target_qty' => $qty, 'due_date' => $due));
        }

        $now = date('Y-m-d H:i:s');
        $this->db->insert('production_plan', array(
            'plan_code' => $code, 'order_ref' => $this->safe_str($p['order_ref'] ?? ''), 'mc_id' => $mc ? (string)$mc['mc_id'] : '',
            'in_product_id' => 0, 'out_product_id' => $prod ? intval($prod['product_id']) : 0, 'design_id' => 0,
            'size' => $prod ? $prod['size'] : $this->safe_str($p['size'] ?? ''), 'grade_id' => $grade ? intval($grade['id']) : 0,
            'target_qty' => $qty, 'qty_unit' => 'Kg', 'target_mtrs' => $this->safe_num($p['target_mtrs'] ?? 0), 'produced_qty' => 0, 'produced_mtrs' => 0,
            'customer_name' => $cust ? $cust['name'] : $this->safe_str($p['customer_name'] ?? 'Stock Plan'), 'customer_id' => $cust ? intval($cust['id']) : 0,
            'due_date' => $due, 'plan_shift' => $this->safe_str($p['shift'] ?? 'A'), 'priority' => $this->safe_str($p['priority'] ?? 'Normal'),
            'item_category' => (stripos($spec, 'rope') !== false) ? 'Rope' : 'Strand', 'operation' => 'Finish',
            'material_grade' => (stripos($spec, 'SS') !== false) ? 'SS' : 'GI', 'construction' => $this->safe_str($p['construction'] ?? ''),
            'spec_label' => $spec, 'status' => 'Planned', 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $pid = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $pid, 'record_ref' => $code, 'summary' => "Production Plan {$code} ({$qty} Kg) created.", 'view_url' => 'Production/plan');
    }

    /* ---------- ACTION 9: CREATE PRODUCTION ENTRY (FROM PRODUCTION REGISTER PHOTO!) ---------- */
    private function _act_create_production_entry($p, $mode, $actor)
    {
        $errs = array();
        $mc   = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        if (!$mc) $errs[] = 'Machine is missing or not found in ERP (e.g. "165/6 Tubular-01").';
        $plan = $this->resolve_plan($p['plan_id'] ?? ($p['plan_code'] ?? ''));
        $prod = $this->resolve_product($p['product_id'] ?? ($p['product_name'] ?? ($plan ? $plan['out_product_id'] : '')));
        $op   = $this->resolve_employee($p['operator_id'] ?? ($p['operator_name'] ?? ''));
        if (!$prod && !$plan) $errs[] = 'Product or Plan is missing / not matched to an Active FG/WIP Product.';

        $dt     = !empty($p['entry_date']) ? $this->strict_date($p['entry_date']) : '';
        if ($dt === '') $errs[] = 'Production Date is missing or incomplete (DD-MM-YYYY or YYYY-MM-DD required).';
        $shift  = strtoupper($this->safe_str($p['shift'] ?? ''));
        if ($shift === 'DAY') $shift = 'A'; if ($shift === 'NIGHT') $shift = 'B';
        if (!in_array($shift, array('A', 'B', 'C'), true)) $errs[] = 'Shift is missing or invalid (must be Shift A or Shift B).';
        $kg     = $this->safe_num($p['total_qty'] ?? ($p['qty_kg'] ?? 0));
        if ($kg <= 0) $errs[] = 'Produced Weight (total_qty Kg) is missing or must be > 0.';
        $spools = intval($p['no_of_spools'] ?? ($p['spools'] ?? 0));
        if ($spools <= 0) $errs[] = 'No. of Spools / Bobbins (no_of_spools) is missing or must be >= 1.';
        $mtr    = $this->safe_num($p['qty_in_meter'] ?? ($p['meters'] ?? 0));
        if ($mtr <= 0) $errs[] = 'Produced Length in Meters (qty_in_meter) is missing or must be > 0.';
        // Duplicate production entry guard (same date + shift + machine + exact kg + spools)
        if ($mc && $dt !== '' && $shift !== '' && $kg > 0) {
            $dup_pr = $this->db->query("
                SELECT entry_id FROM production_entry
                WHERE entry_date = ? AND UPPER(shift) = ? AND mc_id = ?
                  AND ABS(total_qty - ?) < 0.05 AND no_of_spools = ?
                LIMIT 1
            ", array($dt, $shift, intval($mc['mc_id']), $kg, $spools))->row_array();
            if ($dup_pr) {
                $errs[] = "Duplicate Production Entry: M/C {$mc['name']} on {$dt} (Shift {$shift}, {$kg} Kg, {$spools} spools) is already logged as Run #{$dup_pr['entry_id']}.";
            }
        }
        if (!empty($errs)) return $this->validation_fail($errs);
        $scrap  = $this->safe_num($p['scrap_qty'] ?? 0);
        $down   = $this->safe_num($p['down_time'] ?? 0);
        $sh_hrs = $this->safe_num($p['shift_hours'] ?? 12);
        $run_h  = max(0, round($sh_hrs - $down, 2));
        $eff    = $this->safe_num($p['eff_per'] ?? ($sh_hrs > 0 ? round(($run_h / $sh_hrs) * 100, 1) : 0));
        $target = strtoupper($this->safe_str($p['stock_target'] ?? 'FG', 'FG'));
        if (!in_array($target, array('FG', 'WIP'), true)) $target = 'FG';
        $spec   = $prod ? $prod['name'] : ($plan ? $plan['spec_label'] : $this->safe_str($p['spec_label'] ?? 'Wire Rope / Strand'));

        $preview = array(
            'entry_date' => $dt, 'shift' => $shift, 'mc_id' => intval($mc['mc_id']), 'machine_name' => $mc['name'],
            'plan_code' => $plan ? $plan['plan_code'] : '', 'spec_label' => $spec, 'total_qty_kg' => $kg,
            'qty_in_meter' => $mtr, 'no_of_spools' => $spools, 'scrap_qty' => $scrap, 'eff_per' => $eff,
            'stock_target' => $target, 'operator' => $op ? ($op['emp_code'] . ' - ' . $op['first_name']) : ''
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Production Run on {$mc['name']} ({$dt}, Shift {$shift}): {$kg} Kg ({$spools} spools, {$target}, Eff {$eff}%)", 'resolved' => $preview);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->insert('production_entry', array(
            'plan_id' => $plan ? intval($plan['plan_id']) : 0, 'design_id' => $plan ? intval($plan['design_id']) : 0, 'design_stage' => 0,
            'bom_stock_mode' => 'MANUAL', 'entry_date' => $dt, 'shift' => $shift, 'mc_id' => intval($mc['mc_id']),
            'operation' => $this->safe_str($p['operation'] ?? 'Finish'), 'item_category' => (stripos($spec, 'rope') !== false) ? 'Rope' : 'Strand',
            'construction' => $this->safe_str($p['construction'] ?? ($plan ? $plan['construction'] : '')),
            'material_grade' => (stripos($spec, 'SS') !== false) ? 'SS' : 'GI',
            'size' => $prod ? $prod['size'] : $this->safe_str($p['size'] ?? ($plan ? $plan['size'] : '')),
            'spec_label' => $spec, 'input_wire_dia' => $this->safe_str($p['input_wire_dia'] ?? ''),
            'operator_id' => $op ? $op['emp_code'] : '', 'helper_id' => '',
            'shift_hours' => $sh_hrs, 'down_time' => $down, 'down_type' => $this->safe_str($p['down_type'] ?? ''),
            'down_reason' => $this->safe_str($p['down_reason'] ?? ''), 'total_qty' => $kg, 'qty_in_meter' => $mtr,
            'scrap_qty' => $scrap, 'stock_target' => $target, 'no_of_spools' => $spools,
            'remarks' => $this->safe_str($p['remarks'] ?? 'Logged via AI'), 'save_by' => $actor, 'save_date' => $now,
            'update_by' => $actor, 'update_date' => $now, 'total_machine_runing_hrs' => $run_h, 'eff_per' => $eff
        ));
        $eid = intval($this->db->insert_id());

        // Update linked production plan progress
        if ($plan) {
            $new_done = round(floatval($plan['produced_qty']) + $kg, 2);
            $new_mtr  = round(floatval($plan['produced_mtrs']) + $mtr, 2);
            $new_st   = ($new_done >= floatval($plan['target_qty']) - 0.1) ? 'Completed' : 'Running';
            $this->db->where('plan_id', $plan['plan_id'])->update('production_plan', array(
                'produced_qty' => $new_done, 'produced_mtrs' => $new_mtr, 'status' => $new_st, 'update_by' => $actor, 'update_date' => $now
            ));
        }
        // Add output into FG or WIP stock
        $out_pid = $prod ? intval($prod['product_id']) : ($plan ? intval($plan['out_product_id']) : 0);
        $gid     = $plan ? intval($plan['grade_id']) : 0;
        $this->_adjust_floor_stock($out_pid, $spec, $target, $prod ? $prod['size'] : '', $gid, $kg, $spools);

        return array('ok' => true, 'record_id' => $eid, 'record_ref' => 'Run #' . $eid, 'summary' => "Production Run #{$eid} ({$kg} Kg {$target}) saved & stock updated.", 'view_url' => 'Production/list');
    }

    /* ---------- ACTION 10: CREATE SCRAP ENTRY ---------- */
    private function _act_create_scrap_entry($p, $mode, $actor)
    {
        $kg = $this->safe_num($p['total_scrap'] ?? ($p['qty_kg'] ?? 0));
        if ($kg <= 0) return array('ok' => false, 'error' => 'total_scrap (Kg) must be > 0.');
        $mc = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        $dt = $this->safe_date($p['entry_date'] ?? '', date('Y-m-d'));
        $mat = strtoupper($this->safe_str($p['material_type'] ?? 'GI', 'GI'));
        $cat = $this->safe_str($p['scrap_category'] ?? 'Wire Breakage');
        $rate = $this->safe_num($p['est_rate'] ?? ($mat === 'SS' ? 115 : 42));
        $val = round($kg * $rate, 2);

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Scrap Entry on {$dt}: {$kg} Kg ({$mat}, {$cat}) — Est. ₹" . number_format($val, 0), 'resolved' => array('entry_date' => $dt, 'machine' => $mc ? $mc['name'] : '', 'material_type' => $mat, 'scrap_category' => $cat, 'total_scrap' => $kg, 'est_value' => $val));
        }
        $next_id = intval($this->db->query("SELECT COALESCE(MAX(scrap_id),0)+1 AS n FROM scrap_entry")->row()->n);
        $sno = 'SCR-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('scrap_entry', array(
            'company_id' => $this->cid(), 'scrap_no' => $sno, 'entry_date' => $dt, 'mc_no' => $mc ? intval($mc['mc_id']) : 0,
            'material_type' => $mat, 'scrap_category' => $cat, 'qty1' => $kg, 'qty2' => 0, 'total_scrap' => $kg,
            'est_rate' => $rate, 'est_value' => $val, 'remarks' => $this->safe_str($p['remarks'] ?? 'Logged via AI'),
            'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $sid = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $sid, 'record_ref' => $sno, 'summary' => "Scrap Entry {$sno} ({$kg} Kg) saved.", 'view_url' => 'Production/scrap_list');
    }

    /* ---------- ACTION 11: CREATE FG SPOOL-WISE QC TEST (FROM QC REGISTER PHOTO!) ---------- */
    private function _act_create_qc_fg_test($p, $mode, $actor)
    {
        $errs = array();
        $spools = isset($p['spools']) && is_array($p['spools']) ? $p['spools'] : array();
        if (empty($spools)) $errs[] = 'Spools list is missing (provide spools[] with coil_no, coil_weight, finish_size, uts/breaking_load).';

        $prod  = $this->resolve_product($p['product_id'] ?? ($p['product_name'] ?? ''));
        if (!$prod) $errs[] = 'FG Product is missing or not matched in Product Master.';
        $grade = $this->resolve_grade($p['grade_id'] ?? ($p['grade'] ?? ''));
        if (!$grade) $errs[] = 'Grade is missing or not matched in Grade Master (e.g. G304, 38B, 51A, 52B, 62A, 62B).';
        $mc    = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        if (!$mc) $errs[] = 'Machine Name/No is missing or not matched in Machine List.';
        $dt    = !empty($p['entry_date']) ? $this->strict_date($p['entry_date']) : '';
        if ($dt === '') $errs[] = 'QC Inspection Date is missing or incomplete (DD-MM-YYYY or YYYY-MM-DD required).';
        $shift = strtoupper($this->safe_str($p['shift'] ?? ''));
        if ($shift === 'DAY') $shift = 'A'; if ($shift === 'NIGHT') $shift = 'B';
        if (!in_array($shift, array('A', 'B', 'C'), true)) $errs[] = 'Shift is missing or invalid (use A or B).';

        $pass = 0; $dev = 0; $fail = 0; $tot_wt = 0.0;
        $clean_spools = array();
        $seen_spools  = array();
        foreach ($spools as $idx => $sp) {
            $sno = $this->safe_str($sp['coil_no'] ?? ($sp['spool_no'] ?? ''));
            $wt  = $this->safe_num($sp['coil_weight'] ?? ($sp['weight'] ?? 0));
            $sz  = $this->safe_num($sp['finish_size'] ?? ($sp['dia'] ?? 0));
            $bl  = $this->safe_num($sp['breaking_load'] ?? 0);
            $uts = $this->safe_num($sp['uts'] ?? 0);
            if ($this->is_blank_val($sno)) { $errs[] = 'Spool #' . ($idx + 1) . ': Spool/Coil No is missing.'; continue; }
            $sno_low = strtolower($sno);
            if (isset($seen_spools[$sno_low])) { $errs[] = "Duplicate Spool No '{$sno}' repeated in the same QC sheet."; continue; }
            $seen_spools[$sno_low] = true;
            if ($wt <= 0) { $errs[] = "Spool {$sno}: Weight (Kg) must be > 0."; continue; }
            if ($sz <= 0) { $errs[] = "Spool {$sno}: Measured Diameter (finish_size mm) is missing."; continue; }
            if ($bl <= 0 && $uts <= 0) { $errs[] = "Spool {$sno}: Breaking Load or UTS reading is missing."; continue; }

            // Duplicate Spool QC check in DB (same date + product + coil_no already inspected!)
            if ($prod && $dt !== '') {
                $dup_sp = $this->db->query("
                    SELECT T.id, L.qc_batch_no FROM qc_test1 T
                    INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                    WHERE L.status = 'Active' AND L.entry_date = ? AND L.product_id = ? AND LOWER(T.coil_no) = LOWER(?)
                    LIMIT 1
                ", array($dt, intval($prod['product_id']), $sno))->row_array();
                if ($dup_sp) {
                    $errs[] = "Duplicate QC Spool: Spool '{$sno}' on {$dt} is already saved in Batch {$dup_sp['qc_batch_no']}.";
                    continue;
                }
            }

            $dec = ucfirst(strtolower($this->safe_str($sp['qc_decision'] ?? 'Pass', 'Pass')));
            if (!in_array($dec, array('Pass', 'Deviation', 'Fail'), true)) $dec = 'Pass';
            if ($dec === 'Pass') $pass++; elseif ($dec === 'Deviation') $dev++; else $fail++;
            $tot_wt += $wt;
            $clean_spools[] = array(
                'coil_no' => $sno, 'coil_weight' => $wt, 'length_mtr' => $this->safe_num($sp['length_mtr'] ?? ($sp['length'] ?? 0)),
                'no_of_joints' => intval($sp['no_of_joints'] ?? ($sp['joints'] ?? 0)),
                'finish_size' => $sz, 'breaking_load' => $bl, 'uts' => $uts,
                'qc_decision' => $dec, 'remarks' => $this->safe_str($sp['remarks'] ?? '')
            );
        }
        if (!empty($errs)) return $this->validation_fail($errs);

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "FG Spool QC Batch on {$dt}: " . count($clean_spools) . " Spools ({$tot_wt} Kg) — Pass: {$pass}, Dev: {$dev}, Fail: {$fail}", 'resolved' => array('entry_date' => $dt, 'product' => $prod ? $prod['name'] : '', 'grade' => $grade ? $grade['name'] : '', 'machine' => $mc ? $mc['name'] : '', 'spools' => $clean_spools));
        }

        $next_id = intval($this->db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM qc_log_test")->row()->n);
        $bno = 'QC-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('qc_log_test', array(
            'qc_batch_no' => $bno, 'prod_entry_id' => intval($p['prod_entry_id'] ?? 0), 'plan_id' => intval($p['plan_id'] ?? 0),
            'entry_date' => $dt, 'shift' => $this->safe_str($p['shift'] ?? 'A'), 'mc_no' => $mc ? intval($mc['mc_id']) : 0,
            'product_id' => $prod ? intval($prod['product_id']) : 0, 'product_grade' => $grade ? intval($grade['id']) : 0,
            'material_type' => (stripos($prod ? $prod['name'] : '', 'SS') !== false) ? 'SS' : 'GI',
            'construction' => $this->safe_str($p['construction'] ?? ''), 'finish_size' => $this->safe_num($p['finish_size'] ?? ($clean_spools[0]['finish_size'] ?? 0)),
            'inspector_name' => $this->safe_str($p['inspector_name'] ?? $actor),
            'spool_from' => $clean_spools[0]['coil_no'], 'spool_to' => $clean_spools[count($clean_spools) - 1]['coil_no'],
            'total_coils' => count($clean_spools), 'total_pass_coils' => $pass, 'total_deviation_coils' => $dev, 'total_fail_coils' => $fail,
            'total_weight_kg' => round($tot_wt, 2), 'remarks' => $this->safe_str($p['remarks'] ?? 'Entered via AI QC Scanner'),
            'status' => 'Active', 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $bid = intval($this->db->insert_id());
        foreach ($clean_spools as $cs) {
            $this->db->insert('qc_test1', array(
                'qc_log_test_id' => $bid, 'prod_entry_id' => intval($p['prod_entry_id'] ?? 0),
                'coil_no' => $cs['coil_no'], 'coil_weight' => $cs['coil_weight'], 'length_mtr' => $cs['length_mtr'],
                'no_of_joints' => $cs['no_of_joints'], 'finish_size' => $cs['finish_size'],
                'breaking_load' => $cs['breaking_load'], 'uts' => $cs['uts'], 'qc_decision' => $cs['qc_decision'],
                'remarks' => $cs['remarks'], 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
            ));
        }
        return array('ok' => true, 'record_id' => $bid, 'record_ref' => $bno, 'summary' => "FG QC Batch {$bno} (" . count($clean_spools) . " spools) saved.", 'view_url' => 'Qc/list_test1', 'print_url' => 'Welcome/print_qc_stickers/' . $bid);
    }

    /* ---------- ACTION 12: CREATE INCOMING RM QC (FROM MILL TC / RM REGISTER PHOTO!) ---------- */
    private function _act_create_qc_rm_test($p, $mode, $actor)
    {
        $errs  = array();
        $sup   = $this->resolve_supplier($p['supplier_id'] ?? ($p['supplier_name'] ?? ''));
        $prod  = $this->resolve_product($p['product_id'] ?? ($p['product_name'] ?? ''));
        $grade = $this->resolve_grade($p['grade_id'] ?? ($p['grade'] ?? ''));
        $coils = isset($p['coils']) && is_array($p['coils']) ? $p['coils'] : array();
        $inv_no = $this->safe_str($p['invoice_no'] ?? '');
        if (!$sup) $errs[] = 'Supplier is missing or not found in ERP.';
        if (!$prod) $errs[] = 'RM Product is missing or not matched in Product Master.';
        if (!$grade) $errs[] = 'Material Grade is missing or not matched in Grade Master.';
        if ($this->is_blank_val($inv_no)) $errs[] = 'Supplier Invoice No is missing on RM QC / TC.';
        if (empty($coils)) $errs[] = 'Coils list is missing (provide coils[] with coil_no, coil_weight, obs_dia, uts_kgf_mm2).';

        $dt = !empty($p['inspection_date']) ? $this->strict_date($p['inspection_date']) : '';
        if ($dt === '') $errs[] = 'Inspection Date is missing or invalid.';
        $pass_q = 0.0; $dev_q = 0.0; $rej_q = 0.0; $pc = 0; $dc = 0; $rc = 0;
        $clean = array();
        $seen_c = array();
        foreach ($coils as $idx => $c) {
            $cno = $this->safe_str($c['coil_no'] ?? '');
            $w   = $this->safe_num($c['coil_weight'] ?? ($c['weight'] ?? 0));
            $dia = $this->safe_num($c['obs_dia'] ?? 0);
            $uts = $this->safe_num($c['uts_kgf_mm2'] ?? 0);
            if ($this->is_blank_val($cno)) { $errs[] = 'Coil #' . ($idx + 1) . ': Coil No is missing.'; continue; }
            if (isset($seen_c[strtolower($cno)])) { $errs[] = "Duplicate Coil No '{$cno}' in same RM QC sheet."; continue; }
            $seen_c[strtolower($cno)] = true;
            if ($w <= 0) { $errs[] = "Coil {$cno}: Weight must be > 0."; continue; }
            if ($dia <= 0) { $errs[] = "Coil {$cno}: Observed Dia (mm) is required."; continue; }
            if ($uts <= 0) { $errs[] = "Coil {$cno}: UTS (Kgf/mm2) reading is required."; continue; }

            if ($prod && !$this->is_blank_val($inv_no)) {
                $dup_c = $this->db->query("
                    SELECT C.id, Q.rm_qc_no FROM qc_rm_inspection_coils C
                    INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
                    WHERE Q.status = 'Active' AND LOWER(Q.invoice_no) = LOWER(?) AND Q.product_id = ? AND LOWER(C.coil_no) = LOWER(?)
                    LIMIT 1
                ", array($inv_no, intval($prod['product_id']), $cno))->row_array();
                if ($dup_c) {
                    $errs[] = "Duplicate RM QC Coil: Coil '{$cno}' for Invoice '{$inv_no}' is already inspected in {$dup_c['rm_qc_no']}.";
                    continue;
                }
            }

            $dec = ucfirst(strtolower($this->safe_str($c['qc_decision'] ?? 'Pass', 'Pass')));
            if ($dec === 'Fail') $dec = 'Reject';
            if (!in_array($dec, array('Pass', 'Deviation', 'Reject'), true)) $dec = 'Pass';
            if ($dec === 'Pass') { $pc++; $pass_q += $w; } elseif ($dec === 'Deviation') { $dc++; $dev_q += $w; } else { $rc++; $rej_q += $w; }
            $clean[] = array(
                'coil_no' => $cno, 'heat_no' => $this->safe_str($c['heat_no'] ?? ($p['heat_no'] ?? '')),
                'coil_weight' => $w, 'obs_dia' => $dia, 'uts_kgf_mm2' => $uts,
                'torsion_turns' => intval($c['torsion_turns'] ?? 0), 'zinc_coating' => $this->safe_num($c['zinc_coating'] ?? 0),
                'qc_decision' => $dec, 'remarks' => $this->safe_str($c['remarks'] ?? '')
            );
        }
        if (!empty($errs)) return $this->validation_fail($errs);
        $overall = ($rc > 0 && ($pc + $dc) === 0) ? 'Reject' : (($rc > 0) ? 'Partial' : (($dc > 0) ? 'Deviation' : 'Pass'));
        $post_qty = round($pass_q + $dev_q, 2);

        // Consolidate Heat No from header or distinct coil heat_nos
        $sync_heat = trim($this->safe_str($p['heat_no'] ?? ''));
        if ($sync_heat === '') {
            $c_heats = array();
            foreach ($clean as $cc) {
                $ch = trim((string)($cc['heat_no'] ?? ''));
                if ($ch !== '' && !in_array($ch, $c_heats, true)) $c_heats[] = $ch;
            }
            if (!empty($c_heats)) $sync_heat = substr(implode(', ', $c_heats), 0, 100);
        }

        // Auto-match open product_invoice_entry + product_invoice_entry_details so pending RM QC alerts clear!
        $inv_id     = intval($p['invoice_id'] ?? 0);
        $inv_det_id = intval($p['invoice_details_id'] ?? 0);
        $matched_grn = null;
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry')) {
            if ($inv_det_id > 0) {
                $matched_grn = $this->db->query("
                    SELECT D.details_id, D.product_invoice_entry_id AS invoice_id, D.poid, D.price,
                           I.invoice_date, I.vehicle_no
                    FROM product_invoice_entry_details D
                    INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                    WHERE D.details_id = ? LIMIT 1
                ", array($inv_det_id))->row_array();
            } elseif ($sup && $prod && !$this->is_blank_val($inv_no)) {
                $matched_grn = $this->db->query("
                    SELECT D.details_id, D.product_invoice_entry_id AS invoice_id, D.poid, D.price,
                           I.invoice_date, I.vehicle_no
                    FROM product_invoice_entry_details D
                    INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                    LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
                    WHERE I.status = 'Active'
                      AND I.supplier_id = ?
                      AND LOWER(TRIM(I.invoice_no)) = LOWER(TRIM(?))
                      AND D.product_id = ?
                    ORDER BY (CASE WHEN Q.id IS NULL THEN 0 ELSE 1 END) ASC, D.details_id ASC
                    LIMIT 1
                ", array(intval($sup['id']), $inv_no, intval($prod['product_id'])))->row_array();
            }
            if ($matched_grn) {
                $inv_id     = intval($matched_grn['invoice_id']);
                $inv_det_id = intval($matched_grn['details_id']);
            }
        }

        if ($mode === 'preview') {
            return array(
                'ok'       => true,
                'summary'  => "Incoming RM QC ({$overall}): " . count($clean) . " Coils — Store Post: {$post_qty} Kg, Reject: {$rej_q} Kg" . ($inv_det_id > 0 ? " (Linked GRN Line #{$inv_det_id})" : ''),
                'resolved' => array(
                    'inspection_date'    => $dt,
                    'supplier'           => $sup ? $sup['name'] : '',
                    'product'            => $prod ? $prod['name'] : '',
                    'invoice_id'         => $inv_id,
                    'invoice_details_id' => $inv_det_id,
                    'heat_no'            => $sync_heat,
                    'overall_status'     => $overall,
                    'coils'              => $clean,
                )
            );
        }

        $next_id = intval($this->db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM qc_rm_inspection")->row()->n);
        $qno = 'RMQC-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $rate = $this->safe_num($p['unit_rate'] ?? (!empty($matched_grn['price']) ? $matched_grn['price'] : ($prod ? $prod['purchase_rate'] : 0)));
        $this->db->insert('qc_rm_inspection', array(
            'rm_qc_no'           => $qno,
            'invoice_id'         => $inv_id,
            'invoice_details_id' => $inv_det_id,
            'po_id'              => !empty($matched_grn['poid']) ? intval($matched_grn['poid']) : intval($p['po_id'] ?? 0),
            'supplier_id'        => $sup ? intval($sup['id']) : 0,
            'product_id'         => $prod ? intval($prod['product_id']) : 0,
            'grade_id'           => $grade ? intval($grade['id']) : 0,
            'material_type'      => (stripos($prod ? $prod['name'] : '', 'SS') !== false) ? 'SS' : 'GI',
            'nominal_dia'        => $this->safe_num($p['nominal_dia'] ?? ($prod ? $prod['size'] : 0)),
            'invoice_no'         => $inv_no,
            'invoice_date'       => !empty($matched_grn['invoice_date']) ? $matched_grn['invoice_date'] : null,
            'vehicle_no'         => !empty($matched_grn['vehicle_no']) ? (string)$matched_grn['vehicle_no'] : $this->safe_str($p['vehicle_no'] ?? ''),
            'inspection_date'    => $dt,
            'inspector_name'     => $this->safe_str($p['inspector_name'] ?? $actor),
            'tc_no'              => $this->safe_str($p['tc_no'] ?? ''),
            'heat_no'            => $sync_heat,
            'c_obs' => isset($p['c_obs']) ? $this->safe_num($p['c_obs']) : null, 'mn_obs' => isset($p['mn_obs']) ? $this->safe_num($p['mn_obs']) : null,
            'si_obs' => isset($p['si_obs']) ? $this->safe_num($p['si_obs']) : null, 'p_obs' => isset($p['p_obs']) ? $this->safe_num($p['p_obs']) : null, 's_obs' => isset($p['s_obs']) ? $this->safe_num($p['s_obs']) : null,
            'invoiced_qty'       => round($pass_q + $dev_q + $rej_q, 2),
            'total_coils'        => count($clean),
            'pass_coils'         => $pc, 'pass_qty' => round($pass_q, 2),
            'deviation_coils'    => $dc, 'deviation_qty' => round($dev_q, 2),
            'reject_coils'       => $rc, 'reject_qty' => round($rej_q, 2),
            'posted_store_qty'   => $post_qty,
            'posted_store_amt'   => round($post_qty * $rate, 2),
            'unit_rate'          => $rate,
            'overall_status'     => $overall,
            'remarks'            => $this->safe_str($p['remarks'] ?? 'Entered via AI RM QC Scanner'),
            'status'             => 'Active',
            'save_by'            => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $rm_id = intval($this->db->insert_id());
        foreach ($clean as $cc) {
            $this->db->insert('qc_rm_inspection_coils', array(
                'rm_qc_id' => $rm_id, 'coil_no' => $cc['coil_no'], 'heat_no' => $cc['heat_no'], 'coil_weight' => $cc['coil_weight'],
                'obs_dia' => $cc['obs_dia'], 'uts_kgf_mm2' => $cc['uts_kgf_mm2'], 'torsion_turns' => $cc['torsion_turns'],
                'zinc_coating' => $cc['zinc_coating'], 'qc_decision' => $cc['qc_decision'], 'was_deviation' => ($cc['qc_decision'] === 'Deviation' ? 1 : 0),
                'return_status' => ($cc['qc_decision'] === 'Reject' ? 'Pending Return' : 'None'), 'remarks' => $cc['remarks']
            ));
        }

        // Sync heat_no -> lotno and clear QC Hold stage on linked GRN invoice line
        if ($inv_det_id > 0 && $this->db->table_exists('product_invoice_entry_details')) {
            $det_upd = array(
                'stage'       => ($overall === 'Reject') ? 'Rejected' : 'Stored',
                'qc_check'    => 0,
                'update_by'   => $actor,
                'update_date' => date('Y-m-d'),
            );
            if ($sync_heat !== '') {
                $det_upd['lotno'] = $sync_heat;
            }
            $this->db->where('details_id', $inv_det_id)->update('product_invoice_entry_details', $det_upd);
        }

        // Sync Pass + Deviation weight into Store via Storemodel::update_stock (passing heat_no as $value[1] lotno!)
        if ($post_qty > 0 && $prod) {
            $this->load->model('Mymodel');
            $this->load->model('Storemodel');
            $lot_for_store = $sync_heat !== '' ? $sync_heat : 'General';
            $gid_str       = $grade ? (string)intval($grade['id']) : '';
            $this->Storemodel->update_stock(
                'ADD',
                'Incoming RM QC ' . $qno . ' (Inv ' . $inv_no . ')',
                array(intval($prod['product_id']), $lot_for_store, $gid_str, $post_qty, round($post_qty * $rate, 2), ($pc + $dc), 0)
            );
        }
        return array('ok' => true, 'record_id' => $rm_id, 'record_ref' => $qno, 'invoice_details_id' => $inv_det_id, 'summary' => "RM QC {$qno} saved ({$overall}). {$post_qty} Kg posted to Store.", 'view_url' => 'Qc/rm_qc_list');
    }

    /* ---------- ACTION 13: CREATE CUSTOMER ORDER SCHEDULE ---------- */
    private function _act_create_customer_order($p, $mode, $actor)
    {
        $cust = $this->resolve_customer($p['customer_id'] ?? ($p['customer_name'] ?? ''));
        if (!$cust) return array('ok' => false, 'error' => 'Customer not found.');
        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items)) return array('ok' => false, 'error' => 'At least one order item is required.');

        $po_no = $this->safe_str($p['customer_po'] ?? ('ORD-' . date('ymd')));
        $dt    = $this->safe_date($p['order_date'] ?? '', date('Y-m-d'));
        $due   = $this->safe_date($p['due_date'] ?? '', date('Y-m-d', strtotime($dt . ' +10 days')));
        $prio  = $this->safe_str($p['priority'] ?? 'Normal');
        $res_items = array(); $tot_amt = 0.0; $tot_qty = 0.0;

        foreach ($items as $it) {
            $prod  = $this->resolve_product($it['product_id'] ?? ($it['product_name'] ?? ''));
            $grade = $this->resolve_grade($it['grade_id'] ?? ($it['grade'] ?? ''));
            $qty   = $this->safe_num($it['qty'] ?? ($it['order_qty'] ?? 0));
            $rate  = $this->safe_num($it['rate'] ?? ($prod ? $prod['sales_rate'] : 0));
            if (!$prod || $qty <= 0) continue;
            $amt = round($qty * $rate, 2);
            $tot_amt += $amt; $tot_qty += $qty;
            $res_items[] = array(
                'product_id' => intval($prod['product_id']), 'product_name' => $prod['name'],
                'grade_id' => $grade ? intval($grade['id']) : 0, 'grade_name' => $grade ? $grade['name'] : '',
                'qty' => $qty, 'rate' => $rate, 'amt' => $amt, 'due_date' => $this->safe_date($it['due_date'] ?? '', $due)
            );
        }
        if (empty($res_items)) return array('ok' => false, 'error' => 'No matching FG product with qty > 0.');

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Customer Order PO {$po_no} from {$cust['name']} — {$tot_qty} Kg (₹" . number_format($tot_amt, 0) . ", Due {$due})", 'resolved' => array('customer' => $cust['name'], 'customer_po' => $po_no, 'priority' => $prio, 'items' => $res_items));
        }
        $now = date('Y-m-d H:i:s');
        $this->db->insert('customer_schedule', array(
            'schedule_save_date' => $dt, 'customer_id' => intval($cust['id']), 'customer_po' => $po_no,
            'actual_month' => date('M-Y', strtotime($dt)), 'customer_po_date' => $dt, 'type_of_bill' => 'GST',
            'discount_offer' => '0', 'remarks' => $this->safe_str($p['remarks'] ?? 'Created via AI'), 'stage' => 1,
            'sch_edit' => 0, 'total_amt' => round($tot_amt, 0), 'status' => 'Active', 'plan_remarks' => '',
            'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now, 'supply' => 0, 'priority' => $prio
        ));
        $sid = intval($this->db->insert_id());
        foreach ($res_items as $ri) {
            $this->db->insert('customer_schedule_details', array(
                'schedule_id' => $sid, 'customer_id' => intval($cust['id']), 'product_id' => $ri['product_id'],
                'product_grade' => (string)$ri['grade_id'], 'rate' => $ri['rate'], 'forecast_qty' => '0',
                'order_qty' => $ri['qty'], 'unit' => 'Kg', 'amt' => $ri['amt'], 'from_date' => $dt, 'to_date' => $ri['due_date'],
                'send_qty' => '0', 'send_amt' => '0', 'stage' => 1, 'oil' => 'Wooden Reel', 'proremarks' => '', 'plan_remarks' => '',
                'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now, 'priority' => $prio, 'packing_type' => 'Wooden Reel'
            ));
        }
        return array('ok' => true, 'record_id' => $sid, 'record_ref' => $po_no, 'summary' => "Customer Order #{$sid} ({$tot_qty} Kg) saved.", 'view_url' => 'Dispatch/schedule_list');
    }

    /* ---------- ACTION 14: CREATE SALES DISPATCH INVOICE (DIRECT AI SALE INVOICE!) ---------- */
    private function _act_create_dispatch_invoice($p, $mode, $actor)
    {
        $errs = array();
        $cust = $this->resolve_customer($p['customer_id'] ?? ($p['customer_name'] ?? ''));
        if (!$cust) $errs[] = 'Customer not found: "' . $this->safe_str($p['customer_name'] ?? '') . '".';
        $items = isset($p['items']) && is_array($p['items']) ? $p['items'] : array();
        if (empty($items) && !empty($p['product_name'] ?? ($p['product_id'] ?? ''))) $items = array($p);
        if (empty($items)) $errs[] = 'At least one item is required for Sales Invoice.';

        $comp     = $this->get_company_row();
        $dt       = !empty($p['entry_date']) ? $this->strict_date($p['entry_date']) : date('Y-m-d');
        if ($dt === '') $errs[] = 'Invoice Date is invalid.';
        $gst_per  = $this->safe_num($p['gst_per'] ?? 18);
        $gst_type = $this->resolve_gst_type($p['gst_type'] ?? '', $comp, $cust ?: array(), 'CGST_SGST');
        $res_items = array(); $subtotal = 0.0; $tot_kg = 0.0;

        foreach ($items as $idx => $it) {
            $rn    = $idx + 1;
            $prod  = $this->resolve_product($it['product_id'] ?? ($it['product_name'] ?? ''));
            $grade = $this->resolve_grade($it['grade_id'] ?? ($it['grade'] ?? ''));
            $qty   = $this->safe_num($it['qty'] ?? ($it['net_kg'] ?? 0));
            $rate  = $this->safe_num($it['rate'] ?? ($prod ? $prod['sales_rate'] : 0));
            if (!$prod) { $errs[] = "Item #{$rn} ('" . $this->safe_str($it['product_name'] ?? '') . "') does not match any Active FG Product."; continue; }
            if ($qty <= 0) { $errs[] = "Item #{$rn} ({$prod['name']}): Dispatch Qty (Kg) must be > 0."; continue; }
            if ($rate <= 0) { $errs[] = "Item #{$rn} ({$prod['name']}): Selling Rate (₹/Kg) must be > 0."; continue; }
            $amt = round($qty * $rate, 2);
            $subtotal += $amt; $tot_kg += $qty;
            $res_items[] = array(
                'product_id' => intval($prod['product_id']), 'product_name' => $prod['name'],
                'grade_id' => $grade ? intval($grade['id']) : 0, 'hsn' => $this->safe_str($it['hsn'] ?? ($prod['hsn_code'] ?: '7312')),
                'qty' => $qty, 'rate' => $rate, 'total_amt' => $amt,
                'package_no' => max(1, intval($it['packages'] ?? ($it['reels'] ?? 1))), 'gross_weight' => $this->safe_num($it['gross_weight'] ?? round($qty * 1.05, 2)),
                'packing_type' => $this->safe_str($it['packing_type'] ?? 'Wooden Reel')
            );
        }
        if (empty($res_items) && empty($errs)) $errs[] = 'No valid FG products with qty > 0 and rate > 0.';
        if (!empty($errs)) return $this->validation_fail($errs);

        $is_igst = ($gst_type === 'IGST');
        $gst_amt = round($subtotal * ($gst_per / 100), 2);
        $grand   = round($subtotal + $gst_amt, 0);
        $roundoff = round($grand - ($subtotal + $gst_amt), 2);
        $next_no = intval($this->db->query("SELECT COALESCE(MAX(dispatch_no),0)+1 AS n FROM dispatch")->row()->n);

        $preview = array(
            'dispatch_no' => $next_no, 'entry_date' => $dt, 'customer_id' => intval($cust['id']), 'customer_name' => $cust['name'],
            'vehicle_no' => $this->safe_str($p['vehicle_no'] ?? ''), 'transporter_name' => $this->safe_str($p['transporter_name'] ?? ''),
            'total_kg' => $tot_kg, 'taxable' => $subtotal, 'gst_amt' => $gst_amt, 'grandtotal' => $grand, 'items' => $res_items
        );
        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Sales Invoice #{$next_no} for {$cust['name']} — {$tot_kg} Kg, Grand Total ₹" . number_format($grand, 0), 'resolved' => $preview);
        }

        $now_dt  = date('Y-m-d');
        $now_dtm = date('Y-m-d H:i:s');
        $this->db->insert('dispatch', array(
            'customer_id' => intval($cust['id']), 'customer_schedule_id' => 0, 'transport_mode' => 'Road', 'transport_id' => 0,
            'vehicle_no' => $preview['vehicle_no'], 'place_of_supply' => $cust['state'] ?: ($cust['city'] ?: ''),
            'discount_offer' => '0', 'total_before_dis' => $subtotal, 'other_discount_per' => '0', 'discount' => '0',
            'isexport' => 'No', 'tod_per' => '0', 'tod_cost_val' => '0', 'amortisation_cost_per' => '0', 'amortisation_cost_val' => '0',
            'total' => $subtotal, 'scheme' => '0', 'ffc_amt' => '0', 'laber_charge' => '0',
            'sgst_per' => $is_igst ? '0' : ($gst_per / 2), 'sgst_val' => $is_igst ? '0' : round($gst_amt / 2, 2),
            'cgst_per' => $is_igst ? '0' : ($gst_per / 2), 'cgst_val' => $is_igst ? '0' : round($gst_amt / 2, 2),
            'igst_per' => $is_igst ? $gst_per : '0', 'igst_val' => $is_igst ? $gst_amt : '0',
            'tds_per' => '0', 'tds_val' => '0', 'roundoff' => $roundoff, 'grandtotal' => $grand, 'grandtotal2' => $grand,
            'remarks' => $this->safe_str($p['remarks'] ?? 'Created via AI Copilot'),
            'entry_date' => $dt, 'dispatch_no' => $next_no, 'fin_year' => (intval($comp['fin_year'] ?? 0) ?: intval(date('Y'))), 'type_of_bill' => 'Tax Invoice',
            'is_it_cancel' => 0, 'save_by' => $actor, 'save_date' => $now_dtm, 'update_by' => $actor, 'update_date' => $now_dt,
            'transporter_name' => $preview['transporter_name'], 'lr_no' => $this->safe_str($p['lr_no'] ?? ''),
            'eway_bill_no' => $this->safe_str($p['eway_bill_no'] ?? ''), 'driver_name' => $this->safe_str($p['driver_name'] ?? ''),
            'driver_phone' => '', 'freight_type' => 'To Pay', 'payment_terms' => $cust['payment_terms'] ?: '30 Days', 'tc_no' => ''
        ));
        $did = intval($this->db->insert_id());
        foreach ($res_items as $ri) {
            $this->db->insert('dispatch_details', array(
                'dispatch_id' => $did, 'customer_schedule_id' => 0, 'customer_schedule_details_id' => 0,
                'product_id' => $ri['product_id'], 'qty' => $ri['qty'], 'unit_name' => 'Kg', 'hsn' => $ri['hsn'],
                'package_no' => (string)$ri['package_no'], 'rate' => $ri['rate'], 'total_amt' => $ri['total_amt'],
                'save_by' => $actor, 'save_date' => $now_dt, 'update_by' => $actor, 'update_date' => $now_dt,
                'packing_type' => $ri['packing_type'], 'gross_weight' => $ri['gross_weight'], 'spool_batch_no' => ''
            ));
            // Deduct FG stock clamped at 0 (never negative per factory rule!)
            $this->_adjust_floor_stock($ri['product_id'], $ri['product_name'], 'FG', '', $ri['grade_id'], -$ri['qty'], -$ri['package_no']);
        }
        return array(
            'ok' => true, 'record_id' => $did, 'record_ref' => 'INV #' . $next_no,
            'summary' => "Sales Dispatch Invoice #{$next_no} created for {$cust['name']} ({$tot_kg} Kg, ₹" . number_format($grand, 0) . ").",
            'view_url' => 'Dispatch/dispatch_list', 'print_url' => 'Welcome/print_dispatch/' . $did
        );
    }

    /* ---------- ACTION 15: CREATE SALES RETURN (SRN) ---------- */
    private function _act_create_sales_return($p, $mode, $actor)
    {
        $cust = $this->resolve_customer($p['customer_id'] ?? ($p['customer_name'] ?? ''));
        if (!$cust) return array('ok' => false, 'error' => 'Customer not found.');
        $qty = $this->safe_num($p['total_return_qty'] ?? ($p['qty'] ?? 0));
        $amt = $this->safe_num($p['grand_total'] ?? ($p['amount'] ?? 0));
        if ($qty <= 0) return array('ok' => false, 'error' => 'total_return_qty must be > 0.');
        $dt = $this->safe_date($p['return_date'] ?? '', date('Y-m-d'));
        $res_type = $this->safe_str($p['resolution_type'] ?? 'Credit Note / Refund');
        if (!in_array($res_type, array('Replacement', 'Credit Note / Refund'), true)) $res_type = 'Credit Note / Refund';

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Sales Return from {$cust['name']} — {$qty} Kg (₹" . number_format($amt, 0) . ", {$res_type})", 'resolved' => array('customer' => $cust['name'], 'return_date' => $dt, 'qty' => $qty, 'grand_total' => $amt, 'resolution_type' => $res_type));
        }
        $next_id = intval($this->db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM sales_return")->row()->n);
        $srn = 'SRN-' . date('ym') . '-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
        $now = date('Y-m-d H:i:s');
        $this->db->insert('sales_return', array(
            'srn_no' => $srn, 'return_date' => $dt, 'dispatch_id' => intval($p['dispatch_id'] ?? 0), 'dispatch_no' => $this->safe_str($p['dispatch_no'] ?? ''),
            'customer_id' => intval($cust['id']), 'material_status' => $this->safe_str($p['material_status'] ?? 'At Customer End'),
            'resolution_type' => $res_type, 'payment_status' => $this->safe_str($p['payment_status'] ?? 'Unpaid'),
            'total_return_qty' => $qty, 'taxable_amount' => round($amt / 1.18, 2), 'grand_total' => $amt,
            'overall_defect' => $this->safe_str($p['defect'] ?? 'Quality Issue'), 'remarks' => $this->safe_str($p['remarks'] ?? 'Logged via AI'),
            'status' => 'Active', 'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $id = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $id, 'record_ref' => $srn, 'summary' => "Sales Return {$srn} ({$qty} Kg) logged.", 'view_url' => 'Dispatch/sales_return_list');
    }

    /* ---------- ACTION 16: CREATE MACHINE BREAKDOWN ---------- */
    private function _act_create_breakdown($p, $mode, $actor)
    {
        $mc = $this->resolve_machine($p['mc_id'] ?? ($p['machine_name'] ?? ''));
        if (!$mc) return array('ok' => false, 'error' => 'Machine not found.');
        $prob = $this->safe_str($p['problem'] ?? '');
        if ($prob === '') return array('ok' => false, 'error' => 'Problem description is required.');
        $dt = $this->safe_date($p['break_down_date'] ?? '', date('Y-m-d'));
        $tm = $this->safe_str($p['break_down_time'] ?? date('H:i:00'));
        $t2 = strtoupper($this->safe_str($p['type2'] ?? 'MBD', 'MBD'));

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Log {$t2} Breakdown on {$mc['name']} ({$dt}): {$prob}", 'resolved' => array('machine' => $mc['name'], 'type2' => $t2, 'date' => $dt, 'time' => $tm, 'problem' => $prob));
        }
        $now_dt = date('Y-m-d');
        $this->db->insert('maint_problem', array(
            'company_id' => $this->cid(), 'prod_entry_id' => 0, 'entry_date' => $dt, 'dept' => 'Production',
            'type' => 'Breakdown', 'machine_impact' => $this->safe_str($p['machine_impact'] ?? 'Full Breakdown'),
            'type2' => $t2, 'mc_no' => (string)$mc['mc_id'], 'problem_type_id' => 0, 'problem' => $prob,
            'break_down_date' => $dt, 'break_down_time' => $tm, 'person' => $actor, 'shift_incharge1' => '',
            'action_taken' => $this->safe_str($p['action_taken'] ?? ''), 'part_change' => '', 'parts_cost' => 0, 'labour_cost' => 0, 'total_cost' => 0,
            'attend_by' => '', 'active' => $this->safe_str($p['status'] ?? 'Pending'), 'comp_date' => '0000-00-00', 'comp_time' => '00:00:00',
            'breakdown_total_time_in_min' => intval($p['downtime_min'] ?? 0), 'checked_by' => '', 'shift_incharge2' => '', 'md_review' => '',
            'shift' => $this->safe_str($p['shift'] ?? 'A'), 'type_of_work' => 'Breakdown', 'root_cause' => '',
            'priority' => $this->safe_str($p['priority'] ?? 'High'), 'rating' => 0,
            'save_by' => $actor, 'save_date' => $now_dt, 'update_by' => $actor, 'update_date' => $now_dt
        ));
        $bid = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $bid, 'record_ref' => 'BD #' . $bid, 'summary' => "Breakdown #{$bid} logged for {$mc['name']}.", 'view_url' => 'Maintenance/list_breakdown');
    }

    /* ---------- ACTION 17: CREATE ENERGY GATE READING (FROM METER PHOTO!) ---------- */
    private function _act_create_energy_reading($p, $mode, $actor)
    {
        $errs = array();
        $dt = !empty($p['reading_date']) ? $this->strict_date($p['reading_date']) : date('Y-m-d');
        if ($dt === '') $errs[] = 'Reading Date is invalid.';
        $curr = $this->safe_num($p['curr_kwh'] ?? 0);
        if ($curr <= 0) $errs[] = 'Current Meter Reading (curr_kwh) must be > 0.';
        $last = $this->db->query("SELECT curr_kwh, rate_per_unit FROM energy_gate_reading WHERE company_id=? AND reading_date < ? ORDER BY reading_date DESC, id DESC LIMIT 1", array($this->cid(), $dt ?: date('Y-m-d')))->row_array();
        $prev = isset($p['prev_kwh']) && $this->safe_num($p['prev_kwh']) > 0 ? $this->safe_num($p['prev_kwh']) : ($last ? floatval($last['curr_kwh']) : $curr);
        if ($curr > 0 && $prev > 0 && $curr < $prev) {
            $errs[] = "Current kWh ({$curr}) cannot be less than Previous Closing kWh ({$prev}).";
        }
        if (!empty($errs)) return $this->validation_fail($errs);
        $mf   = $this->safe_num($p['multiplying_factor'] ?? 1);
        $units = max(0, round(($curr - $prev) * $mf, 2));
        $rate = $this->safe_num($p['rate_per_unit'] ?? ($last ? floatval($last['rate_per_unit']) : 8.5));
        $cost = round($units * $rate, 2);

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Gate Energy Meter ({$dt}): Prev {$prev} → Curr {$curr} = {$units} kWh (Est. ₹" . number_format($cost, 0) . ")", 'resolved' => array('reading_date' => $dt, 'prev_kwh' => $prev, 'curr_kwh' => $curr, 'units_kwh' => $units, 'rate_per_unit' => $rate, 'total_cost' => $cost));
        }
        $now = date('Y-m-d H:i:s');
        $this->db->insert('energy_gate_reading', array(
            'company_id' => $this->cid(), 'reading_date' => $dt, 'reading_time' => $this->safe_str($p['reading_time'] ?? date('H:i')),
            'meter_name' => $this->safe_str($p['meter_name'] ?? 'Main Gate Meter (Grid)'),
            'prev_kwh' => $prev, 'curr_kwh' => $curr, 'multiplying_factor' => $mf, 'units_kwh' => $units,
            'power_factor' => $this->safe_num($p['power_factor'] ?? 0.98), 'max_demand_kva' => $this->safe_num($p['max_demand_kva'] ?? 0),
            'dg_hours' => $this->safe_num($p['dg_hours'] ?? 0), 'dg_units_kwh' => $this->safe_num($p['dg_units_kwh'] ?? 0),
            'dg_diesel_ltr' => $this->safe_num($p['dg_diesel_ltr'] ?? 0), 'rate_per_unit' => $rate, 'total_cost' => $cost,
            'recorded_by' => $actor, 'remarks' => $this->safe_str($p['remarks'] ?? 'Captured via AI Meter Scanner'),
            'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
        ));
        $id = intval($this->db->insert_id());
        return array('ok' => true, 'record_id' => $id, 'record_ref' => $dt, 'summary' => "Energy reading saved ({$units} kWh, ₹" . number_format($cost, 0) . ").", 'view_url' => 'Welcome/energy_dashboard');
    }

    /* ---------- ACTION 18: CREATE HR ATTENDANCE (FROM ATTENDANCE SHEET PHOTO!) ---------- */
    private function _act_create_hr_attendance($p, $mode, $actor)
    {
        $entries = isset($p['entries']) && is_array($p['entries']) ? $p['entries'] : array();
        if (empty($entries) && !empty($p['emp_code'] ?? ($p['employee_name'] ?? ''))) $entries = array($p);
        if (empty($entries)) return array('ok' => false, 'error' => 'Provide entries[] array with emp_code/employee_name, entry_date, duty_type (P/A/CL/R/HA).');

        $def_dt = $this->safe_date($p['entry_date'] ?? '', date('Y-m-d'));
        $clean = array();
        foreach ($entries as $e) {
            $emp = $this->resolve_employee($e['emp_code'] ?? ($e['employee_name'] ?? ''));
            if (!$emp) continue;
            $dt = $this->safe_date($e['entry_date'] ?? '', $def_dt);
            $clean[] = array(
                'emp_code' => $emp['emp_code'], 'emp_name' => trim($emp['first_name'] . ' ' . $emp['last_name']),
                'entry_date' => $dt, 'shift' => strtoupper($this->safe_str($e['shift'] ?? ($emp['current_shift'] ?: 'A'))),
                'duty_type' => strtoupper($this->safe_str($e['duty_type'] ?? 'P', 'P')),
                'in_time' => $dt . ' ' . $this->safe_str($e['in_time'] ?? '08:00:00'),
                'out_time' => $dt . ' ' . $this->safe_str($e['out_time'] ?? '20:00:00'),
                'ot_hours' => $this->safe_num($e['ot_hours'] ?? 0)
            );
        }
        if (empty($clean)) return array('ok' => false, 'error' => 'No matching active employees found.');

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "Mark Attendance for " . count($clean) . " employee(s) on {$def_dt}", 'resolved' => array('entries' => $clean));
        }
        $now = date('Y-m-d H:i:s');
        $saved = 0;
        foreach ($clean as $c) {
            $ex = $this->db->get_where('daily_attendance', array('emp_code' => $c['emp_code'], 'entry_date' => $c['entry_date']))->row_array();
            $row = array(
                'company_id' => $this->cid(), 'entry_date' => $c['entry_date'], 'emp_code' => $c['emp_code'], 'bio_code' => $c['emp_code'],
                'shift' => substr($c['shift'], 0, 1), 'shift_in_time' => $c['entry_date'] . ' 08:00:00',
                'in_time_mc' => $c['in_time'], 'in_time' => $c['in_time'], 'in_min_late_early' => 0, 'in_status' => 'On Time',
                'shift_out_time' => $c['entry_date'] . ' 20:00:00', 'out_time_mc' => $c['out_time'], 'out_time' => $c['out_time'],
                'shift_out_time2' => $c['entry_date'] . ' 20:00:00', 'out_min_late_early' => 0, 'out_status' => 'On Time',
                'duty_hours' => '12:00', 'dutyMin' => 720, 'full_day_duty' => '1', 'get_ot' => ($c['ot_hours'] > 0 ? 'Yes' : 'No'),
                'extra_min' => intval($c['ot_hours'] * 60), 'duty_type' => $c['duty_type'], 'ot_hours' => (string)$c['ot_hours'],
                'location' => 'Factory', 'machine_id' => 'AI', 'save_from' => 'AI',
                'save_by' => $actor, 'save_date' => $now, 'update_by' => $actor, 'update_date' => $now
            );
            if ($ex) $this->db->where('id', $ex['id'])->update('daily_attendance', $row);
            else $this->db->insert('daily_attendance', $row);
            $saved++;
        }
        return array('ok' => true, 'record_id' => $saved, 'record_ref' => $def_dt, 'summary' => "Attendance saved for {$saved} employee(s).", 'view_url' => 'Hr/punch_reports2');
    }

    /* ---------- ACTION 19: CREATE ACCOUNTING VOUCHER ---------- */
    private function _act_create_account_voucher($p, $mode, $actor)
    {
        $vtype = ucfirst(strtolower($this->safe_str($p['type'] ?? 'Payment', 'Payment')));
        if (!in_array($vtype, array('Receipt', 'Payment', 'Journal', 'Contra', 'Sales', 'Purchase'), true)) $vtype = 'Journal';
        $dr = $this->resolve_ledger($p['debit_ledger_id'] ?? ($p['debit_ledger'] ?? ''));
        $cr = $this->resolve_ledger($p['credit_ledger_id'] ?? ($p['credit_ledger'] ?? ''));
        $amt = $this->safe_num($p['amount'] ?? 0);
        if (!$dr || !$cr || $amt <= 0) return array('ok' => false, 'error' => 'Provide valid debit_ledger, credit_ledger, and amount > 0.');
        $dt = $this->safe_date($p['date'] ?? '', date('Y-m-d'));
        $nar = $this->safe_str($p['narration'] ?? "{$vtype} entry via AI");

        if ($mode === 'preview') {
            return array('ok' => true, 'summary' => "{$vtype} Voucher on {$dt}: Dr {$dr['name']} / Cr {$cr['name']} — ₹" . number_format($amt, 2), 'resolved' => array('type' => $vtype, 'date' => $dt, 'debit_ledger' => $dr['name'], 'credit_ledger' => $cr['name'], 'amount' => $amt, 'narration' => $nar));
        }
        $next_id = intval($this->db->query("SELECT COALESCE(MAX(id),0)+1 AS n FROM acc_vouchers")->row()->n);
        $vno = strtoupper(substr($vtype, 0, 3)) . '-' . date('ym') . '-' . str_pad($next_id, 4, '0', STR_PAD_LEFT);
        $this->db->insert('acc_vouchers', array('voucher_no' => $vno, 'date' => $dt, 'type' => $vtype, 'narration' => $nar, 'total_amount' => $amt, 'status' => 'Active'));
        $vid = intval($this->db->insert_id());
        $this->db->insert('acc_voucher_entries', array('voucher_id' => $vid, 'ledger_id' => intval($dr['id']), 'debit' => $amt, 'credit' => 0));
        $this->db->insert('acc_voucher_entries', array('voucher_id' => $vid, 'ledger_id' => intval($cr['id']), 'debit' => 0, 'credit' => $amt));
        return array('ok' => true, 'record_id' => $vid, 'record_ref' => $vno, 'summary' => "{$vtype} Voucher {$vno} (₹" . number_format($amt, 2) . ") posted.", 'view_url' => 'account/daybook');
    }

    /* =====================================================================
     * 6. LLM TOOL DEFINITIONS & OPENAPI 3.1 SPEC (PLUG-AND-PLAY AI CONNECT!)
     * ===================================================================== */
    public function get_tool_definitions()
    {
        return array(
            array('name' => 'query_erp_report', 'module' => 'Reports', 'description' => 'Read live ERP data & reports across all 15 modules (products, customers, suppliers, machines, stock_store, stock_wip_fg, pending_orders, active_plans, production_report, scrap_report, qc_fg_report, qc_rm_report, po_list, purchase_invoices, dispatch_report, breakdowns, gate_passes, energy_report, hr_employees, hr_attendance, accounts_summary, timeline).',
                'sample_payload' => array('report' => 'production_report', 'from_date' => date('Y-m-d', strtotime('-7 days')), 'to_date' => date('Y-m-d'))),
            array('name' => 'create_purchase_invoice', 'module' => 'Purchase / Store', 'description' => 'Create Purchase Invoice / GRN from supplier bill photo or details. RM wire auto-routes to Incoming RM QC Hold; Consumables post directly to Store stock.',
                'sample_payload' => array('supplier_name' => 'Shree Balaji Fine Wires Pvt. Ltd.', 'invoice_no' => 'SB-2026-109', 'invoice_date' => date('Y-m-d'), 'gst_per' => 18, 'gst_type' => 'IGST', 'items' => array(array('product_name' => 'GI 0.30 62A', 'grade' => '62A', 'qty' => 500, 'rate' => 118, 'packages' => 5)))),
            array('name' => 'create_production_entry', 'module' => 'Production', 'description' => 'Log Wire Rope & Strand Production Run from shop-floor register photo or command. Auto-updates Plan progress & FG/WIP Stock.',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'shift' => 'A', 'machine_name' => '165/6 Tubular-01', 'product_name' => '1.50 mm Strand (1x19) GI', 'total_qty' => 240, 'qty_in_meter' => 22000, 'no_of_spools' => 4, 'scrap_qty' => 2.5, 'stock_target' => 'FG')),
            array('name' => 'create_qc_fg_test', 'module' => 'Quality / QC', 'description' => 'Log Bobbin / Spool-wise FG Quality Inspection from QC register photo (Dia, Weight, Length, Joints, Breaking Load, UTS, Pass/Deviation/Fail).',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'shift' => 'A', 'machine_name' => '165/6 Tubular-01', 'product_name' => '1.50 mm Strand (1x19) GI', 'grade' => '62A', 'spools' => array(array('coil_no' => 'SP-101', 'coil_weight' => 60, 'length_mtr' => 5500, 'no_of_joints' => 0, 'finish_size' => 1.50, 'breaking_load' => 210, 'uts' => 178, 'qc_decision' => 'Pass')))),
            array('name' => 'create_qc_rm_test', 'module' => 'Quality / QC', 'description' => 'Log Incoming RM Wire QC Inspection from Supplier Mill TC photo (Chemical C/Mn/Si/P/S + Coil-wise Dia/UTS/Torsion/Zinc). Auto-posts Pass/Dev to Store.',
                'sample_payload' => array('inspection_date' => date('Y-m-d'), 'supplier_name' => 'Shree Balaji Fine Wires Pvt. Ltd.', 'product_name' => 'GI 0.30 62A', 'grade' => '62A', 'invoice_no' => 'SB-2026-109', 'tc_no' => 'TC-8841', 'heat_no' => 'H-552', 'coils' => array(array('coil_no' => 'RM-C1', 'coil_weight' => 100, 'obs_dia' => 0.301, 'uts_kgf_mm2' => 168, 'torsion_turns' => 38, 'qc_decision' => 'Pass')))),
            array('name' => 'create_dispatch_invoice', 'module' => 'Dispatch / Sales', 'description' => 'Generate a Customer Sales Dispatch Invoice directly from natural language or order details, deducting FG stock safely and returning printable invoice link.',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'customer_name' => 'Abc', 'vehicle_no' => 'HR-55-AB-1234', 'gst_per' => 18, 'gst_type' => 'CGST_SGST', 'items' => array(array('product_name' => '1.50 mm Strand (1x19) GI', 'grade' => '62A', 'qty' => 250, 'rate' => 165, 'packages' => 4)))),
            array('name' => 'create_customer_order', 'module' => 'Dispatch / Orders', 'description' => 'Record a new Customer Sales Order / Schedule into the FIFO Demand Queue.',
                'sample_payload' => array('customer_name' => 'Abc', 'customer_po' => 'PO-2026-88', 'priority' => 'High', 'due_date' => date('Y-m-d', strtotime('+10 days')), 'items' => array(array('product_name' => '1.50 mm Strand (1x19) GI', 'grade' => '62A', 'qty' => 500, 'rate' => 165)))),
            array('name' => 'create_po', 'module' => 'Purchase / PO', 'description' => 'Raise a Purchase Order to a supplier with auto GST and totals.',
                'sample_payload' => array('supplier_name' => 'Shree Balaji Fine Wires Pvt. Ltd.', 'po_type' => 'RM', 'gst_per' => 18, 'items' => array(array('product_name' => 'GI 0.30 62A', 'qty' => 1000, 'rate' => 118)))),
            array('name' => 'create_store_issue', 'module' => 'Store', 'description' => 'Issue RM / Consumables from Store to Production floor (deducts Store stock and moves RM into WIP).',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'dept' => 'Production', 'machine_name' => '165/6 Tubular-01', 'items' => array(array('product_name' => 'GI 0.30 62A', 'qty' => 150)))),
            array('name' => 'create_gate_pass', 'module' => 'Gate Pass', 'description' => 'Issue an RGP (Returnable) or NRGP (Non-Returnable) Gate Pass.',
                'sample_payload' => array('pass_type' => 'RGP', 'party_name' => 'Shree Balaji Fine Wires Pvt. Ltd.', 'purpose_category' => 'Repair / Maintenance', 'machine_name' => '165/6 Tubular-01', 'items' => array(array('item_name' => 'Main Drive Motor 15HP', 'qty' => 1, 'unit' => 'Nos', 'approx_value' => 28000)))),
            array('name' => 'create_production_plan', 'module' => 'Production Plan', 'description' => 'Create a Wire Rope & Strand Production Plan.',
                'sample_payload' => array('product_name' => '1.50 mm Strand (1x19) GI', 'grade' => '62A', 'customer_name' => 'Abc', 'target_qty' => 600, 'priority' => 'High')),
            array('name' => 'create_scrap_entry', 'module' => 'Scrap', 'description' => 'Log process/wire breakage scrap weight and estimated scrap value.',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'machine_name' => '165/6 Tubular-01', 'material_type' => 'GI', 'scrap_category' => 'Wire Breakage', 'total_scrap' => 8.5)),
            array('name' => 'create_sales_return', 'module' => 'Sales Return', 'description' => 'Record a customer sales return (SRN) with Credit Note / Refund or Replacement tracking.',
                'sample_payload' => array('customer_name' => 'Abc', 'dispatch_no' => '5', 'total_return_qty' => 60, 'grand_total' => 11682, 'resolution_type' => 'Credit Note / Refund', 'defect' => 'Surface Rust')),
            array('name' => 'create_breakdown', 'module' => 'Maintenance', 'description' => 'Report a machine breakdown (MBD / EBD / Process).',
                'sample_payload' => array('machine_name' => '165/6 Tubular-01', 'type2' => 'MBD', 'priority' => 'High', 'problem' => 'Bearing overheating on main rotor')),
            array('name' => 'create_energy_reading', 'module' => 'Energy', 'description' => 'Record daily electricity gate meter reading (from meter photo or reading) with auto kWh & cost.',
                'sample_payload' => array('reading_date' => date('Y-m-d'), 'curr_kwh' => 251200, 'power_factor' => 0.985, 'max_demand_kva' => 145)),
            array('name' => 'create_hr_attendance', 'module' => 'HR', 'description' => 'Mark daily attendance (single or bulk from register photo) with P/A/CL/HA/R and OT hours.',
                'sample_payload' => array('entry_date' => date('Y-m-d'), 'entries' => array(array('emp_code' => 'EMP001', 'duty_type' => 'P', 'shift' => 'A', 'ot_hours' => 2)))),
            array('name' => 'create_account_voucher', 'module' => 'Accounts', 'description' => 'Post a balanced Double-Entry Accounting Voucher (Receipt / Payment / Journal / Contra).',
                'sample_payload' => array('type' => 'Payment', 'date' => date('Y-m-d'), 'debit_ledger' => 'Electricity Expense', 'credit_ledger' => 'Cash', 'amount' => 4500, 'narration' => 'Paid factory electricity advance')),
            array('name' => 'create_product', 'module' => 'Masters', 'description' => 'Create a new RM / FG / Consumable Product.', 'sample_payload' => array('name' => 'GI 0.45 62A', 'product_type' => 'RM', 'size' => '0.45', 'hsn_code' => '7217', 'purchase_rate' => 122)),
            array('name' => 'create_customer', 'module' => 'Masters', 'description' => 'Create a new Customer master record.', 'sample_payload' => array('name' => 'Metro Elevators Pvt Ltd', 'gst_no' => '07AABCM1234F1Z5', 'city' => 'Delhi', 'state' => 'Delhi')),
            array('name' => 'create_supplier', 'module' => 'Masters', 'description' => 'Create a new Supplier master record.', 'sample_payload' => array('name' => 'Apex Wire Industries', 'gst_no' => '24AABCA9999K1Z2', 'city' => 'Ahmedabad', 'state' => 'Gujarat')),
        );
    }

    public function get_openapi_spec($base_url)
    {
        $base_url = rtrim($base_url, '/') . '/index.php/Ai_api';
        return array(
            'openapi' => '3.1.0',
            'info'    => array(
                'title'       => 'Metalcore Wire Rope & Strand ERP — Unified AI Gateway',
                'version'     => '1.0.0',
                'description' => 'Connect Gemini, ChatGPT Custom GPT, Claude MCP, n8n, or WhatsApp bots directly to Metalcore ERP for reading live reports and creating entries (Purchase Invoices, Production Runs, Spool QC, RM QC, Sales Invoices, Store Issues, Gate Passes, Breakdowns, Energy, HR Attendance & Accounts).'
            ),
            'servers' => array(array('url' => $base_url)),
            'components' => array(
                'securitySchemes' => array(
                    'ApiKeyAuth' => array('type' => 'apiKey', 'in' => 'header', 'name' => 'X-API-Key')
                )
            ),
            'security' => array(array('ApiKeyAuth' => array())),
            'paths' => array(
                '/context' => array(
                    'get' => array('operationId' => 'getMasterContext', 'summary' => 'Fetch active products, customers, suppliers, machines, grades, plans, employees & domain rules', 'responses' => array('200' => array('description' => 'Master context JSON')))
                ),
                '/tools' => array(
                    'get' => array('operationId' => 'listErpTools', 'summary' => 'List all 20 AI-callable ERP actions & sample JSON payloads', 'responses' => array('200' => array('description' => 'Tool catalog')))
                ),
                '/query' => array(
                    'post' => array(
                        'operationId' => 'queryErpReport',
                        'summary'     => 'Query any of the 23 live ERP reports (stock, orders, production, QC, dispatch, PO, HR, accounts, timeline)',
                        'requestBody' => array('required' => true, 'content' => array('application/json' => array('schema' => array(
                            'type' => 'object', 'required' => array('report'),
                            'properties' => array(
                                'report'    => array('type' => 'string', 'description' => 'Report key e.g. production_report, pending_orders, stock_store, dispatch_report, timeline'),
                                'from_date' => array('type' => 'string', 'format' => 'date'),
                                'to_date'   => array('type' => 'string', 'format' => 'date'),
                                'search'    => array('type' => 'string'),
                                'limit'     => array('type' => 'integer')
                            )
                        )))),
                        'responses' => array('200' => array('description' => 'Report JSON'))
                    )
                ),
                '/execute' => array(
                    'post' => array(
                        'operationId' => 'executeErpAction',
                        'summary'     => 'Preview or Commit any ERP entry (Purchase Invoice, Production Run, FG/RM QC, Sales Invoice, PO, Store Issue, Gate Pass, Breakdown, Energy, HR Attendance, Account Voucher)',
                        'requestBody' => array('required' => true, 'content' => array('application/json' => array('schema' => array(
                            'type' => 'object', 'required' => array('action', 'payload'),
                            'properties' => array(
                                'action'  => array('type' => 'string', 'description' => 'e.g. create_purchase_invoice, create_production_entry, create_qc_fg_test, create_dispatch_invoice'),
                                'mode'    => array('type' => 'string', 'enum' => array('preview', 'commit'), 'default' => 'preview'),
                                'payload' => array('type' => 'object', 'additionalProperties' => true)
                            )
                        )))),
                        'responses' => array('200' => array('description' => 'Action result with record_id, summary, view_url, print_url'))
                    )
                )
            )
        );
    }

    /* =====================================================================
     * 7. SHARED VISION / CHAT AI EXTRACTOR (USED BY WEB HUB + TELEGRAM BOT)
     * ===================================================================== */
    public function vision_analyze($prompt = '', $file_b64 = '', $mime_type = '', $module_hint = 'auto', $company_id = 0, $source = 'Vision AI', $actor = 'AI', $file_hash = '')
    {
        $cid      = $company_id > 0 ? $company_id : $this->cid();
        $cfg      = $this->get_settings($cid);
        $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
        $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
        $model    = trim((string)($cfg['llm_model'] ?? 'gemini-3.1-flash-lite'));

        // Compute SHA-256 photo hash automatically if not passed, and block already-committed duplicate photos BEFORE calling AI!
        if ($file_hash === '' && $file_b64 !== '') {
            $bin = base64_decode($file_b64, true);
            if ($bin !== false && strlen($bin) > 0) $file_hash = hash('sha256', $bin);
        }
        if ($file_hash !== '') {
            $dup = $this->check_duplicate_photo($file_hash);
            if ($dup && ($dup['state'] ?? '') === 'Committed') {
                return array(
                    'ok'              => false,
                    'duplicate_photo' => true,
                    'file_hash'       => $file_hash,
                    'error'           => "🚫 Duplicate Photo Blocked: Yeh photo pehle hi scan hokar ERP me save ho chuka hai ({$dup['module']} • Ref: {$dup['record_ref']} on {$dup['created_at']}). Same photo se 2nd entry allowed nahi hai!"
                );
            }
        }

        if ($api_key === '') {
            return array(
                'ok' => false,
                'needs_api_key' => true,
                'error' => 'Vision AI API Key not configured. Open Metalcore → AI Copilot & API Hub → Tab 3 and save your Gemini / OpenAI / Claude API Key.'
            );
        }

        $hint_clean = strtolower(trim((string)$module_hint));
        $is_scoped  = ($hint_clean !== '' && $hint_clean !== 'auto');
        $ctx   = $this->get_master_context($cid, $is_scoped ? $hint_clean : 'auto');
        $tools = $this->get_tool_definitions();
        $compact_ctx = array(
            'today'   => $ctx['today'],
            'company' => $ctx['company'],
            'domain'  => $ctx['domain_rules'],
        );
        if (!empty($ctx['products']))     $compact_ctx['products']     = array_map(function($x){ return $x['product_id'].':'.$x['name'].' ('.$x['product_type'].', rate:'.$x['purchase_rate'].'/'.$x['sales_rate'].')'; }, array_slice($ctx['products'], 0, 80));
        if (!empty($ctx['grades']))       $compact_ctx['grades']       = array_map(function($x){ return $x['id'].':'.$x['name']; }, $ctx['grades']);
        if (!empty($ctx['customers']))    $compact_ctx['customers']    = array_map(function($x){ return $x['id'].':'.$x['name']; }, array_slice($ctx['customers'], 0, 60));
        if (!empty($ctx['suppliers']))    $compact_ctx['suppliers']    = array_map(function($x){ return $x['id'].':'.$x['name']; }, array_slice($ctx['suppliers'], 0, 60));
        if (!empty($ctx['machines']))     $compact_ctx['machines']     = array_map(function($x){ return $x['mc_id'].':'.$x['name']; }, $ctx['machines']);
        if (!empty($ctx['active_plans'])) $compact_ctx['active_plans'] = array_map(function($x){ return $x['plan_code'].': '.$x['spec_label'].' ('.$x['customer_name'].')'; }, array_slice($ctx['active_plans'], 0, 15));
        if (!empty($ctx['employees']))    $compact_ctx['employees']    = array_map(function($x){ return $x['emp_code'].':'.$x['name']; }, array_slice($ctx['employees'], 0, 50));
        if (!empty($ctx['ledgers']))      $compact_ctx['ledgers']      = array_map(function($x){ return $x['id'].':'.$x['name']; }, array_slice($ctx['ledgers'], 0, 50));

        $tool_guide = array();
        foreach ($tools as $t) {
            if ($is_scoped && $t['name'] !== $hint_clean && $t['name'] !== 'query_erp_report') {
                continue;
            }
            $tool_guide[] = $t['name'] . ' => ' . json_encode($t['sample_payload']);
        }
        if (empty($tool_guide)) {
            foreach ($tools as $t) {
                $tool_guide[] = $t['name'] . ' => ' . json_encode($t['sample_payload']);
            }
        }

        $hint_rule = ($module_hint && $module_hint !== 'auto')
            ? "IMPORTANT: This message came from a dedicated '{$module_hint}' channel/group. Prefer action='{$module_hint}' unless the user is clearly asking a read-only report question."
            : "Choose the most appropriate action automatically.";

        $valid_reports = "products, customers, suppliers, machines, grades, stock_store, stock_wip_fg, pending_orders, active_plans, production_report, scrap_report, qc_fg_report, qc_rm_report, po_list, purchase_invoices, dispatch_report, breakdowns, gate_passes, energy_report, hr_employees, hr_attendance, accounts_summary, timeline";
        $month_start   = date('Y-m-01');
        $today_ymd     = date('Y-m-d');

        $sys_prompt = "You are Metalcore ERP AI Extraction & Command Engine for a Wire Rope & Strand factory.\n"
            . "{$hint_rule}\n"
            . "Today's date is {$today_ymd}. This month is {$month_start} to {$today_ymd}.\n"
            . "Analyze the photo/PDF and/or Hinglish/English text and return ONLY valid JSON (no markdown fences) in ONE of two formats:\n"
            . "Format A (Create/Save ERP Entry):\n"
            . "{\"intent\":\"action\",\"action\":\"<action_name>\",\"explanation\":\"Short Hinglish/English summary\",\"payload\":{...exact fields...}}\n"
            . "Format B (Read/Ask ERP Report — ONLY use exact report names from Valid Reports below!):\n"
            . "{\"intent\":\"query\",\"report\":\"<EXACT_REPORT_NAME>\",\"params\":{\"from_date\":\"YYYY-MM-DD\",\"to_date\":\"YYYY-MM-DD\",\"search\":\"\"},\"explanation\":\"Short summary\"}\n\n"
            . "STRICT DATA VALIDATION & NO-HALLUCINATION RULES (CRITICAL):\n"
            . "1. NEVER invent, guess, or fabricate missing fields from a photo/document!\n"
            . "2. If Invoice No. is blank/underscored (e.g. '___________'), set invoice_no to \"\" (empty string). NEVER copy PO No. or Order No. into invoice_no!\n"
            . "3. If Invoice Date is blank/incomplete (e.g. '___ / ___ / 2026'), set invoice_date to \"\" (empty string). NEVER guess today's date for a blank printed invoice date!\n"
            . "4. If qty, rate, coil_no, or weight is missing/unreadable, set it to 0 or \"\" and mention in explanation what is missing.\n"
            . "5. For questions ('kitna', 'how many', 'total', 'list', 'batao', 'dikhao', 'report'), ALWAYS use intent='query' with one of these EXACT Valid Reports:\n"
            . "Valid Reports: {$valid_reports}\n"
            . "(Use 'dispatch_report' for sales/dispatch invoices, 'purchase_invoices' for purchase bills/GRNs, 'customers' for customer count/list, 'suppliers' for suppliers, 'products' for items.)\n\n"
            . "Live ERP Masters (match exact existing names/IDs where possible):\n" . json_encode($compact_ctx) . "\n\n"
            . "Supported Actions & Exact Payload Shapes:\n" . implode("\n", $tool_guide);

        $user_text = trim((string)$prompt) !== '' ? trim((string)$prompt) : 'Extract all details from this photo/document accurately into the matching Metalcore ERP action payload.';

        $ai_raw = $this->call_llm_provider($provider, $model, $api_key, $sys_prompt, $user_text, $file_b64, $mime_type, $cfg['llm_base_url'] ?? '');
        if (!$ai_raw['ok']) return $ai_raw;

        $txt = trim((string)$ai_raw['text']);
        $parsed = $this->extract_balanced_json($txt);
        if (!is_array($parsed)) {
            return array('ok' => false, 'error' => 'AI returned non-JSON output.', 'raw_text' => substr($txt, 0, 400));
        }

        $intent = strtolower((string)($parsed['intent'] ?? 'action'));
        if ($intent === 'query' && !empty($parsed['report'])) {
            $qres = $this->run_query($parsed['report'], is_array($parsed['params'] ?? null) ? $parsed['params'] : array());
            return array(
                'ok'           => true,
                'intent'       => 'query',
                'explanation'  => $parsed['explanation'] ?? '',
                'report'       => $parsed['report'],
                'query_result' => $qres
            );
        }

        $action  = (string)($parsed['action'] ?? ($module_hint !== 'auto' ? $module_hint : ''));
        $payload = is_array($parsed['payload'] ?? null) ? $parsed['payload'] : array();
        $preview = $this->execute_action($action, $payload, 'preview', $source, $actor, $file_hash);

        return array(
            'ok'          => true,
            'intent'      => 'action',
            'action'      => $action,
            'file_hash'   => $file_hash,
            'explanation' => $parsed['explanation'] ?? '',
            'payload'     => $payload,
            'preview'     => $preview
        );
    }

    public function call_llm_provider($provider, $model, $api_key, $sys_prompt, $user_text, $file_b64 = '', $mime_type = '', $base_url = '')
    {
        if (!function_exists('curl_init')) {
            return array('ok' => false, 'error' => 'PHP cURL extension is not enabled.');
        }

        if ($provider === 'openai' || $provider === 'openai_compatible') {
            $url = trim($base_url) !== '' ? rtrim($base_url, '/') . '/chat/completions' : 'https://api.openai.com/v1/chat/completions';
            $content = array(array('type' => 'text', 'text' => $user_text));
            if ($file_b64 !== '') {
                $mt = strtolower($mime_type ?: 'image/jpeg');
                if ($mt === 'application/pdf') {
                    $content[] = array(
                        'type' => 'file',
                        'file' => array(
                            'filename'  => 'document.pdf',
                            'file_data' => 'data:application/pdf;base64,' . $file_b64
                        )
                    );
                } else {
                    $content[] = array('type' => 'image_url', 'image_url' => array('url' => 'data:' . $mt . ';base64,' . $file_b64));
                }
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
            $m   = $model ?: 'gemini-3.1-flash-lite';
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

        $curl_opts = array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($body),
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
        );
        if (defined('CURLOPT_IPRESOLVE') && defined('CURL_IPRESOLVE_V4')) {
            $curl_opts[CURLOPT_IPRESOLVE] = CURL_IPRESOLVE_V4;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, $curl_opts);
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

    /**
     * Robust balanced-JSON object extractor immune to markdown fences, leading/trailing prose,
     * and brace characters inside quoted strings.
     */
    public function extract_balanced_json($raw)
    {
        $s = trim((string)$raw);
        if ($s === '') return null;

        // Strip outer markdown fence if present
        $clean = preg_replace('/^```(?:json)?\s*/i', '', $s);
        $clean = preg_replace('/\s*```$/', '', $clean);
        $direct = json_decode($clean, true);
        if (is_array($direct)) return $direct;

        // Scan for balanced top-level JSON object {...} respecting string quotes & escapes
        $len = strlen($s);
        for ($start = 0; $start < $len; $start++) {
            if ($s[$start] !== '{') continue;
            $depth  = 0;
            $in_str = false;
            $esc    = false;
            for ($i = $start; $i < $len; $i++) {
                $ch = $s[$i];
                if ($in_str) {
                    if ($esc) {
                        $esc = false;
                    } elseif ($ch === '\\') {
                        $esc = true;
                    } elseif ($ch === '"') {
                        $in_str = false;
                    }
                    continue;
                }
                if ($ch === '"') {
                    $in_str = true;
                } elseif ($ch === '{') {
                    $depth++;
                } elseif ($ch === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $candidate = substr($s, $start, $i - $start + 1);
                        $dec = json_decode($candidate, true);
                        if (is_array($dec)) return $dec;
                        break;
                    }
                }
            }
        }
        return null;
    }
}
