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
        return array('customers' => $cust, 'products' => $prod, 'grades' => $grds);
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
