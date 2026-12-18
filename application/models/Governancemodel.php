<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Governancemodel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Erpmodulesmodel');
        $this->Erpmodulesmodel->ensure_all_tables();
    }

    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    /* ---------- MODULE 10: SECURITY MAIN GATE REGISTER ---------- */
    public function get_vehicles()
    {
        return $this->db->query("SELECT * FROM erp_gate_vehicles WHERE company_id = ? ORDER BY id DESC LIMIT 100", array($this->cid()))->result_array();
    }

    public function get_visitors()
    {
        return $this->db->query("SELECT * FROM erp_gate_visitors WHERE company_id = ? ORDER BY id DESC LIMIT 100", array($this->cid()))->result_array();
    }

    /* ---------- MODULE 11: CUSTOMER COMPLAINT & ISO 8D / CAPA ---------- */
    public function get_capas()
    {
        return $this->db->query("SELECT * FROM erp_capa_complaints WHERE company_id = ? ORDER BY id DESC LIMIT 80", array($this->cid()))->result_array();
    }

    public function get_customers_products()
    {
        $cust = $this->db->table_exists('customer') ? $this->db->query("SELECT id, name FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array() : array();
        $prod = $this->db->table_exists('product') ? $this->db->query("SELECT product_id, name FROM product WHERE product_type = 'FG' AND (status IS NULL OR status != 'Deleted') ORDER BY name ASC")->result_array() : array();
        $grds = $this->db->table_exists('product_grade') ? $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array() : array();
        $spools = array();
        if ($this->db->table_exists('qc_test1') && $this->db->table_exists('qc_log_test')) {
            $spools = $this->db->query("
                SELECT T.id, T.coil_no, T.coil_weight, T.qc_decision, T.dispatch_id,
                       L.qc_batch_no, COALESCE(P.name, '') AS product_name, COALESCE(G.name, '') AS grade_name,
                       COALESCE(D.dispatch_no, '') AS dispatch_no
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN product_grade G ON G.id = L.product_grade
                LEFT JOIN dispatch D ON D.dispatch_id = T.dispatch_id
                WHERE L.status = 'Active'
                ORDER BY T.id DESC LIMIT 120
            ")->result_array();
        }
        return array('customers' => $cust, 'products' => $prod, 'grades' => $grds, 'spools' => $spools);
    }

    /**
     * Deep Production + QC + Neighboring Bobbins Traceability for ISO 8D / CAPA popup
     */
    public function get_capa_traceability($capa_id = 0, $spool_q = '', $inv_q = '', $prod_q = '', $grade_q = '')
    {
        $cid = $this->cid();
        $capa = null;
        if (intval($capa_id) > 0) {
            $capa = $this->db->get_where('erp_capa_complaints', array('id' => intval($capa_id), 'company_id' => $cid))->row_array();
            if (!empty($capa)) {
                if ($spool_q === '') $spool_q = (string)($capa['spool_batch_no'] ?? '');
                if ($inv_q === '')   $inv_q   = (string)($capa['invoice_no'] ?? '');
                if ($prod_q === '')  $prod_q  = (string)($capa['product_name'] ?? '');
                if ($grade_q === '') $grade_q = (string)($capa['grade_name'] ?? '');
            }
        }

        if (!$this->db->table_exists('qc_test1') || !$this->db->table_exists('qc_log_test')) {
            return array('found' => false, 'message' => 'QC tables not available.', 'capa' => $capa);
        }

        $target_spool = null;
        $match_reason = '';

        // Strategy 1: Match by Spool/Bobbin No or ID (e.g. "12", "SP-12", "12,13", batch no)
        $sq = trim((string)$spool_q);
        if ($sq !== '') {
            $first_tok = trim(explode(',', $sq)[0]);
            $num_id = preg_match('/(\d+)/', $first_tok, $m) ? intval($m[1]) : 0;
            $target_spool = $this->db->query("
                SELECT T.* FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                WHERE T.coil_no = ? OR T.id = ? OR L.qc_batch_no = ?
                ORDER BY (T.coil_no = ?) DESC, (T.id = ?) DESC, T.id DESC LIMIT 1
            ", array($first_tok, $num_id, $first_tok, $first_tok, $num_id))->row_array();
            if (!empty($target_spool)) $match_reason = 'Matched by Spool / Batch: ' . $first_tok;
        }

        // Strategy 2: Match via Dispatch Invoice No -> qc_test1.dispatch_id or dispatch_details.spool_ids
        $iq = trim((string)$inv_q);
        if (empty($target_spool) && $iq !== '' && $this->db->table_exists('dispatch')) {
            $inv_num = preg_replace('/[^0-9]/', '', $iq);
            $disp = $this->db->query("SELECT dispatch_id, dispatch_no FROM dispatch WHERE dispatch_no = ? OR dispatch_id = ? ORDER BY dispatch_id DESC LIMIT 1", array($iq, intval($inv_num)))->row_array();
            if (!empty($disp)) {
                $did = intval($disp['dispatch_id']);
                $target_spool = $this->db->query("SELECT * FROM qc_test1 WHERE dispatch_id = ? ORDER BY id ASC LIMIT 1", array($did))->row_array();
                if (empty($target_spool) && $this->db->table_exists('dispatch_details')) {
                    $dd = $this->db->query("SELECT spool_ids FROM dispatch_details WHERE dispatch_id = ? AND spool_ids != '' LIMIT 1", array($did))->row_array();
                    if (!empty($dd['spool_ids'])) {
                        $first_sid = intval(explode(',', $dd['spool_ids'])[0]);
                        if ($first_sid > 0) {
                            $target_spool = $this->db->get_where('qc_test1', array('id' => $first_sid))->row_array();
                        }
                    }
                }
                if (!empty($target_spool)) $match_reason = 'Matched via Dispatch Invoice #' . $disp['dispatch_no'];
            }
        }

        // Strategy 3: Match latest QC spool by Product Name + Grade
        if (empty($target_spool) && trim((string)$prod_q) !== '') {
            $target_spool = $this->db->query("
                SELECT T.*
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN product_grade G ON G.id = L.product_grade
                WHERE L.status = 'Active'
                  AND P.name LIKE ?
                  AND (? = '' OR G.name = ?)
                ORDER BY T.id DESC LIMIT 1
            ", array('%' . trim($prod_q) . '%', trim($grade_q), trim($grade_q)))->row_array();
            if (!empty($target_spool)) $match_reason = 'Latest QC Spool for ' . $prod_q . ($grade_q ? (' (' . $grade_q . ')') : '');
        }

        if (empty($target_spool)) {
            return array(
                'found'   => false,
                'message' => 'No matching QC Spool / Production Run found yet. Enter a valid Spool/Bobbin No or Dispatch Invoice No on this CAPA to trace.',
                'capa'    => $capa,
            );
        }

        // Load full QC Batch header
        $qc_log = $this->db->query("
            SELECT L.*,
                   COALESCE(P.name, CONCAT('Product #', L.product_id)) AS product_name,
                   COALESCE(G.name, L.product_grade) AS grade_name,
                   COALESCE(M.name, CONCAT('M/C #', L.mc_no)) AS machine_name,
                   COALESCE(M.machine_code, '') AS machine_code
            FROM qc_log_test L
            LEFT JOIN product P ON P.product_id = L.product_id
            LEFT JOIN product_grade G ON G.id = L.product_grade
            LEFT JOIN machine_list M ON M.mc_id = L.mc_no
            WHERE L.id = ? LIMIT 1
        ", array(intval($target_spool['qc_log_test_id'])))->row_array();

        // Load linked Production Entry (Who produced it, Which machine, Shift, Efficiency, Scrap, Downtime)
        $prod_id = intval($target_spool['prod_entry_id'] ?: ($qc_log['prod_entry_id'] ?? 0));
        $production = null;
        if ($prod_id > 0 && $this->db->table_exists('production_entry')) {
            $production = $this->db->query("
                SELECT PE.*,
                       COALESCE(M.name, CONCAT('M/C #', PE.mc_id)) AS machine_name,
                       COALESCE(M.machine_code, '') AS machine_code,
                       COALESCE(M.process_stage, '') AS process_stage
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE PE.entry_id = ? LIMIT 1
            ", array($prod_id))->row_array();

            // Resolve operator / helper names if stored as employee IDs
            if (!empty($production) && $this->db->table_exists('employee')) {
                foreach (array('operator_id' => 'operator_name', 'helper_id' => 'helper_name') as $col => $out_col) {
                    $val = trim((string)($production[$col] ?? ''));
                    $production[$out_col] = $val;
                    if ($val !== '' && ctype_digit($val)) {
                        $emp = $this->db->query("SELECT TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS nm, emp_code FROM employee WHERE id = ? OR emp_code = ? LIMIT 1", array(intval($val), $val))->row_array();
                        if (!empty($emp['nm'])) $production[$out_col] = $emp['nm'] . ($emp['emp_code'] ? (' (' . $emp['emp_code'] . ')') : '');
                    }
                }
            }
        }

        // Load ALL spools in the same QC batch (ordered ascending) and slice +-3 neighboring bobbins around target!
        $batch_spools = $this->db->query("
            SELECT T.*,
                   COALESCE(D.dispatch_no, '') AS disp_no,
                   COALESCE(C.name, '') AS disp_customer
            FROM qc_test1 T
            LEFT JOIN dispatch D ON D.dispatch_id = T.dispatch_id
            LEFT JOIN customer C ON C.id = D.customer_id
            WHERE T.qc_log_test_id = ?
            ORDER BY T.id ASC
        ", array(intval($target_spool['qc_log_test_id'])))->result_array();

        $target_idx = 0;
        foreach ($batch_spools as $idx => $bs) {
            if (intval($bs['id']) === intval($target_spool['id'])) {
                $target_idx = $idx;
                break;
            }
        }

        $start = max(0, $target_idx - 3);
        $end   = min(count($batch_spools) - 1, $target_idx + 3);
        $neighbors = array();
        for ($i = $start; $i <= $end; $i++) {
            $row = $batch_spools[$i];
            $offset = $i - $target_idx;
            $row['rel_pos'] = ($offset === 0) ? 'TARGET' : (($offset < 0) ? ('Prev ' . $offset) : ('Next +' . $offset));
            $row['is_target'] = ($offset === 0);
            $neighbors[] = $row;
        }

        return array(
            'found'         => true,
            'match_reason'  => $match_reason,
            'capa'          => $capa,
            'target_spool'  => $target_spool,
            'qc_log'        => $qc_log,
            'production'    => $production,
            'neighbors'     => $neighbors,
            'batch_total'   => count($batch_spools),
        );
    }

    /* ---------- MODULE 12: COMPLIANCE LICENSES, BACKUPS & GLOBAL AUDIT ---------- */
    public function get_licenses()
    {
        $rows = $this->db->query("SELECT * FROM erp_compliance_licenses WHERE company_id = ? ORDER BY expiry_date ASC", array($this->cid()))->result_array();
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $days = (int)floor((strtotime($r['expiry_date']) - strtotime($today)) / 86400);
            $r['days_left'] = $days;
            $r['alert_state'] = ($days < 0) ? 'Expired' : (($days <= intval($r['alert_days_before'] ?: 30)) ? 'Expiring Soon' : 'Active');
        }
        return $rows;
    }

    public function get_audit_logs($module = '', $search = '')
    {
        $cid = $this->cid();
        $where = "company_id = ?";
        $params = array($cid);
        if ($module !== '' && $module !== 'All') {
            $where .= " AND module_name = ?";
            $params[] = $module;
        }
        if ($search !== '') {
            $where .= " AND (summary LIKE ? OR record_ref LIKE ? OR user_name LIKE ?)";
            $like = '%' . $search . '%';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }
        return $this->db->query("SELECT * FROM erp_global_audit_log WHERE $where ORDER BY id DESC LIMIT 150", $params)->result_array();
    }

    public function get_backups()
    {
        return $this->db->query("SELECT * FROM erp_db_backups WHERE company_id = ? ORDER BY id DESC LIMIT 30", array($this->cid()))->result_array();
    }

    /**
     * Pure-PHP MySQL Dump (works on both XAMPP and shared cPanel even when exec/mysqldump is disabled)
     */
    public function generate_sql_dump()
    {
        $tables = $this->db->list_tables();
        $sql = "-- Metalcore ERP Full Database Backup\n";
        $sql .= "-- Database: " . $this->db->database . "\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

        foreach ($tables as $table) {
            $cr = $this->db->query("SHOW CREATE TABLE `$table`")->row_array();
            $create_stmt = $cr['Create Table'] ?? '';
            if ($create_stmt === '') continue;
            $sql .= "DROP TABLE IF EXISTS `$table`;\n$create_stmt;\n\n";

            // Skip giant legacy test dump table rows only if > 50000 rows to avoid PHP memory limit
            $cnt_row = $this->db->query("SELECT COUNT(*) AS c FROM `$table`")->row_array();
            $cnt = intval($cnt_row['c'] ?? 0);
            if ($cnt === 0) continue;

            $batch = 500;
            for ($offset = 0; $offset < $cnt; $offset += $batch) {
                $rows = $this->db->query("SELECT * FROM `$table` LIMIT $batch OFFSET $offset")->result_array();
                if (empty($rows)) break;
                $cols = '`' . implode('`,`', array_keys($rows[0])) . '`';
                $vals = array();
                foreach ($rows as $r) {
                    $row_vals = array();
                    foreach ($r as $v) {
                        $row_vals[] = ($v === null) ? 'NULL' : $this->db->escape($v);
                    }
                    $vals[] = '(' . implode(',', $row_vals) . ')';
                }
                $sql .= "INSERT INTO `$table` ($cols) VALUES\n" . implode(",\n", $vals) . ";\n";
            }
            $sql .= "\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
        return array('sql' => $sql, 'tables_count' => count($tables));
    }
}
