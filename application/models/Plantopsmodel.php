<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Plantopsmodel extends CI_Model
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

    public function get_machines()
    {
        if (!$this->db->table_exists('machine_list')) return array();
        return $this->db->query("SELECT mc_id, name, machine_code, process_stage, status FROM machine_list WHERE COALESCE(hide_status, 0) = 0 ORDER BY mc_id ASC")->result_array();
    }

    public function get_customers()
    {
        if (!$this->db->table_exists('customer')) return array();
        return $this->db->query("SELECT id, name, city, telphone FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
    }

    /* ---------- MODULE 3: PM & CALIBRATION ---------- */
    public function get_pm_schedules()
    {
        $cid = $this->cid();
        $rows = $this->db->query("SELECT * FROM erp_pm_schedules WHERE company_id = ? ORDER BY next_due_date ASC, id DESC", array($cid))->result_array();
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $days = (int)floor((strtotime($r['next_due_date']) - strtotime($today)) / 86400);
            $r['days_left'] = $days;
            $r['due_state'] = ($days < 0) ? 'Overdue' : (($days <= 7) ? 'Due Soon' : 'Healthy');
        }
        return $rows;
    }

    public function get_pm_logs()
    {
        $cid = $this->cid();
        return $this->db->query("
            SELECT L.*, S.machine_name, S.task_title
            FROM erp_pm_logs L
            LEFT JOIN erp_pm_schedules S ON S.id = L.schedule_id
            WHERE L.company_id = ?
            ORDER BY L.id DESC LIMIT 40
        ", array($cid))->result_array();
    }

    public function get_calibrations()
    {
        $cid = $this->cid();
        $rows = $this->db->query("SELECT * FROM erp_calibrations WHERE company_id = ? ORDER BY due_date ASC, id DESC", array($cid))->result_array();
        $today = date('Y-m-d');
        foreach ($rows as &$r) {
            $days = (int)floor((strtotime($r['due_date']) - strtotime($today)) / 86400);
            $r['days_left'] = $days;
            $r['cal_state'] = ($days < 0) ? 'Overdue' : (($days <= 30) ? 'Expiring Soon' : 'Valid');
        }
        return $rows;
    }

    /* ---------- MODULE 4: RETURNABLE REELS / BOBBINS / DRUMS ---------- */
    public function get_reels()
    {
        $cid = $this->cid();
        $rows = $this->db->query("SELECT * FROM erp_reel_master WHERE company_id = ? ORDER BY id ASC", array($cid))->result_array();
        // Auto-seed standard Wire Rope & Strand Returnable Bobbins / Drums if empty
        if (empty($rows)) {
            $defaults = array(
                array('SB-400',  '400mm Returnable Steel Bobbin',      'Steel Bobbin', '400 mm', 8.5,  150, 1200, 100),
                array('SB-500',  '500mm Returnable Steel Bobbin',      'Steel Bobbin', '500 mm', 14.0, 250, 1800, 80),
                array('SB-630',  '630mm Heavy Returnable Steel Bobbin','Steel Bobbin', '630 mm', 24.0, 450, 2800, 60),
                array('WD-800',  '800mm Returnable Wooden Drum',       'Wooden Drum',  '800 mm', 22.0, 500, 2200, 50),
                array('WD-1000', '1000mm Heavy Returnable Wooden Drum','Wooden Drum',  '1000 mm',38.0, 1000,3500, 30),
                array('SD-800',  '800mm Returnable Steel Flange Drum', 'Steel Drum',   '800 mm', 32.0, 750, 4500, 40),
            );
            foreach ($defaults as $d) {
                $this->db->insert('erp_reel_master', array(
                    'company_id'        => $cid,
                    'reel_code'         => $d[0],
                    'reel_name'         => $d[1],
                    'reel_type'         => $d[2],
                    'flange_dia_mm'     => $d[3],
                    'tare_wt_kg'        => $d[4],
                    'capacity_kg'       => $d[5],
                    'deposit_value'     => $d[6],
                    'total_owned'       => $d[7],
                    'in_plant_qty'      => $d[7],
                    'with_customer_qty' => 0,
                    'damaged_qty'       => 0,
                    'status'            => 'Active',
                ));
            }
            $rows = $this->db->query("SELECT * FROM erp_reel_master WHERE company_id = ? ORDER BY id ASC", array($cid))->result_array();
        }
        return $rows;
    }

    public function get_reel_movements()
    {
        $cid = $this->cid();
        return $this->db->query("
            SELECT M.*, R.reel_code, R.reel_name, R.reel_type
            FROM erp_reel_movements M
            LEFT JOIN erp_reel_master R ON R.id = M.reel_id
            WHERE M.company_id = ?
            ORDER BY M.move_date DESC, M.id DESC
            LIMIT 80
        ", array($cid))->result_array();
    }

    public function get_customer_reel_pending()
    {
        $cid = $this->cid();
        return $this->db->query("
            SELECT M.customer_id, M.customer_name, M.reel_id,
                   COALESCE(R.reel_code, '') AS reel_code,
                   COALESCE(R.reel_name, '') AS reel_name,
                   COALESCE(R.deposit_value, 0) AS deposit_value,
                   SUM(CASE WHEN M.move_type = 'Issue to Customer' THEN M.qty ELSE 0 END) AS issued_qty,
                   SUM(CASE WHEN M.move_type = 'Return from Customer' THEN M.qty ELSE 0 END) AS returned_qty,
                   SUM(CASE WHEN M.move_type = 'Issue to Customer' THEN M.qty ELSE -M.qty END) AS pending_qty,
                   MIN(CASE WHEN M.move_type = 'Issue to Customer' THEN M.due_return_date END) AS earliest_due
            FROM erp_reel_movements M
            LEFT JOIN erp_reel_master R ON R.id = M.reel_id
            WHERE M.company_id = ? AND M.move_type IN ('Issue to Customer', 'Return from Customer')
            GROUP BY M.customer_id, M.customer_name, M.reel_id
            HAVING pending_qty > 0
            ORDER BY pending_qty DESC
        ", array($cid))->result_array();
    }

    /* ---------- MODULE 5: QR SCANNER & PHYSICAL STOCK AUDIT ---------- */
    public function lookup_spool_by_code($code)
    {
        $raw = trim((string)$code);
        if ($raw === '') return null;
        // Support direct ID, "SPOOL-12", "SP-12", or QR URL containing spool_id=12 or /12
        $id = 0;
        if (preg_match('/spool_id=(\d+)/i', $raw, $m)) {
            $id = intval($m[1]);
        } elseif (preg_match('/(\d+)\s*$/', $raw, $m)) {
            $id = intval($m[1]);
        }

        if (!$this->db->table_exists('qc_test1')) return null;

        $row = null;
        if ($id > 0) {
            $row = $this->db->query("
                SELECT T.*, L.qc_batch_no, L.entry_date AS qc_date, L.construction, L.material_type,
                       COALESCE(P.name, CONCAT('Product #', L.product_id)) AS product_name,
                       COALESCE(G.name, L.product_grade) AS grade_name
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN product_grade G ON G.id = L.product_grade
                WHERE T.id = ? OR T.coil_no = ?
                LIMIT 1
            ", array($id, $raw))->row_array();
        } else {
            $row = $this->db->query("
                SELECT T.*, L.qc_batch_no, L.entry_date AS qc_date, L.construction, L.material_type,
                       COALESCE(P.name, CONCAT('Product #', L.product_id)) AS product_name,
                       COALESCE(G.name, L.product_grade) AS grade_name
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN product_grade G ON G.id = L.product_grade
                WHERE T.coil_no = ?
                LIMIT 1
            ", array($raw))->row_array();
        }
        return $row ?: null;
    }

    public function get_book_stock_for_audit($category = 'All')
    {
        $where = "(P.status IS NULL OR P.status != 'Deleted')";
        $params = array();
        if ($category !== '' && $category !== 'All') {
            $where .= " AND P.product_type = ?";
            $params[] = $category;
        }
        if ($this->db->table_exists('product_stock')) {
            $ps_cols = array_flip($this->db->list_fields('product_stock'));
            $qty_col = isset($ps_cols['recive_stock_level']) ? 'recive_stock_level' : (isset($ps_cols['qty']) ? 'qty' : null);
            $qty_expr = $qty_col ? "COALESCE((SELECT SUM(CAST(S.$qty_col AS DECIMAL(14,2))) FROM product_stock S WHERE S.product_id = P.product_id), 0)" : "0";
            return $this->db->query("
                SELECT P.product_id, P.name, P.product_type,
                       COALESCE(P.purchase_rate, P.sales_rate, 0) AS unit_rate,
                       $qty_expr AS book_qty
                FROM product P
                WHERE $where
                ORDER BY P.product_type ASC, P.name ASC
                LIMIT 120
            ", $params)->result_array();
        }
        return $this->db->query("
            SELECT P.product_id, P.name, P.product_type,
                   COALESCE(P.purchase_rate, P.sales_rate, 0) AS unit_rate, 0 AS book_qty
            FROM product P WHERE $where ORDER BY P.name ASC LIMIT 120
        ", $params)->result_array();
    }

    public function get_audit_history()
    {
        $cid = $this->cid();
        return $this->db->query("SELECT * FROM erp_stock_audits WHERE company_id = ? ORDER BY id DESC LIMIT 30", array($cid))->result_array();
    }
}
