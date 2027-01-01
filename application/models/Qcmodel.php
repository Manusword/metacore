<?php
class Qcmodel extends CI_Model
{


    //get get_sepc1_data_with_id
    public function get_sepc1_data_with_id($id)
    {
        $id = intval($id);
        $sql = "SELECT A.*, G.name as grade_name,
                       COALESCE(NULLIF(P.name,''), A.product_name) as fg_product_name,
                       C.name as customer_name
                FROM qc_spec1 as A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                LEFT JOIN customer C ON C.id = A.customer_id
                WHERE A.id = ?
                ";
        $query = $this->db->query($sql, array($id));
        return $query->result_array();
    } //function close



    //qc test1 check
    public function get_spec1_details_for_test1_check($grade, $size)
    {
        $sql = "SELECT * FROM qc_spec1 WHERE size = ? AND status = 'Active'";
        $query = $this->db->query($sql, array($size));
        return $query->result_array();
    } //function close

    //qc test1 check
    public function get_spec1_details_from_size_for_patt($size)
    {
        $sql = "SELECT * FROM qc_spec1 WHERE size = ? AND product_type = '1'";
        $query = $this->db->query($sql, array($size));
        return $query->result_array();
    } //function close

     public function get_spec1_details_from_size_for_non_patt($size)
    {
        $sql = "SELECT * FROM qc_spec1 WHERE size = ? AND product_type != '1'";
        $query = $this->db->query($sql, array($size));
        return $query->result_array();
    } //function close


    //test1 search 
    public function get_all_sepc1_with_search($search = '')
    {
        $sql = "SELECT A.*, G.name as grade_name,
                       COALESCE(NULLIF(P.name,''), A.product_name) as fg_product_name,
                       C.name as customer_name
                FROM qc_spec1 as A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                LEFT JOIN customer C ON C.id = A.customer_id
                WHERE 1=1 $search
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    public function get_spec1_customer_rows($spec_id)
    {
        $spec_id = intval($spec_id);
        return $this->db->query("
            SELECT C.*,
                   CUST.name AS customer_name, CUST.city AS customer_city,
                   SUP.name AS supplier_name, SUP.city AS supplier_city,
                   CASE WHEN C.party_type = 'Supplier' THEN COALESCE(SUP.name, CONCAT('Supplier #', C.supplier_id))
                        ELSE COALESCE(CUST.name, CONCAT('Cust #', C.customer_id)) END AS party_name
            FROM qc_spec1_customer C
            LEFT JOIN customer CUST ON CUST.id = C.customer_id
            LEFT JOIN supplier SUP ON SUP.id = C.supplier_id
            WHERE C.spec_id = ?
            ORDER BY FIELD(C.party_type, 'Supplier', 'Customer'), party_name ASC, C.id ASC
        ", array($spec_id))->result_array();
    }

    public function find_spec1_by_product_grade($product_id, $product_grade, $construction = '', $exclude_id = 0)
    {
        return $this->db->query("
            SELECT id, spec_code, product_name, construction
            FROM qc_spec1
            WHERE product_id = ? AND product_grade = ? AND LOWER(TRIM(construction)) = LOWER(TRIM(?)) AND id != ?
            LIMIT 1
        ", array(intval($product_id), intval($product_grade), (string)$construction, intval($exclude_id)))->row_array();
    }

    public function get_spec1_list($filters = array())
    {
        $where = array();
        $params = array();

        if (!empty($filters['product_type'])) {
            $pt = strtoupper($filters['product_type']);
            if ($pt === 'RM') {
                $where[] = "A.product_type IN ('RM','Raw Material')";
            } elseif ($pt === 'FG') {
                $where[] = "(A.product_type IN ('FG','Finished Goods') OR A.product_type = '' OR A.product_type IS NULL)";
            }
        }
        if (!empty($filters['standard_type'])) {
            if ($filters['standard_type'] === 'External') {
                $where[] = "EXISTS (SELECT 1 FROM qc_spec1_customer CX WHERE CX.spec_id = A.id)";
            } elseif ($filters['standard_type'] === 'InternalOnly') {
                $where[] = "NOT EXISTS (SELECT 1 FROM qc_spec1_customer CX WHERE CX.spec_id = A.id)";
            }
        }
        if (!empty($filters['customer_id'])) {
            $where[] = "EXISTS (SELECT 1 FROM qc_spec1_customer CX WHERE CX.spec_id = A.id AND CX.party_type = 'Customer' AND CX.customer_id = ?)";
            $params[] = intval($filters['customer_id']);
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = "EXISTS (SELECT 1 FROM qc_spec1_customer CX WHERE CX.spec_id = A.id AND CX.party_type = 'Supplier' AND CX.supplier_id = ?)";
            $params[] = intval($filters['supplier_id']);
        }
        if (!empty($filters['product_id'])) {
            $where[] = "A.product_id = ?";
            $params[] = intval($filters['product_id']);
        }
        if (!empty($filters['material_type'])) {
            $where[] = "A.material_type = ?";
            $params[] = $filters['material_type'];
        }
        if (!empty($filters['product_grade'])) {
            $where[] = "A.product_grade = ?";
            $params[] = intval($filters['product_grade']);
        }
        if (!empty($filters['status']) && $filters['status'] !== 'All') {
            $where[] = "A.status = ?";
            $params[] = $filters['status'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(A.spec_code LIKE ? OR A.product_name LIKE ? OR P.name LIKE ? OR A.construction LIKE ? OR G.name LIKE ? OR A.ref_standard LIKE ? OR A.remarks LIKE ? OR EXISTS (SELECT 1 FROM qc_spec1_customer CX LEFT JOIN customer CUST ON CUST.id = CX.customer_id LEFT JOIN supplier SUP ON SUP.id = CX.supplier_id WHERE CX.spec_id = A.id AND (CUST.name LIKE ? OR SUP.name LIKE ? OR CX.ref_standard LIKE ?)))";
            for ($k = 0; $k < 10; $k++) $params[] = $like;
        }

        $wsql = empty($where) ? '1=1' : implode(' AND ', $where);
        $sql = "SELECT A.*, G.name as grade_name,
                       COALESCE(NULLIF(P.name,''), A.product_name) as fg_product_name
                FROM qc_spec1 as A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE $wsql
                ORDER BY FIELD(A.product_type, 'FG', 'Finished Goods', 'RM', 'Raw Material'), A.size ASC, A.material_type ASC, G.name ASC, A.id DESC";
        $rows = $this->db->query($sql, $params)->result_array();

        if (!empty($rows)) {
            $ids = array();
            foreach ($rows as $rw) $ids[] = intval($rw['id']);
            $id_list = implode(',', $ids);
            $c_rows = $this->db->query("
                SELECT C.*, CUST.name AS customer_name, SUP.name AS supplier_name,
                       CASE WHEN C.party_type = 'Supplier' THEN COALESCE(SUP.name, CONCAT('Supplier #', C.supplier_id))
                            ELSE COALESCE(CUST.name, CONCAT('Cust #', C.customer_id)) END AS party_name
                FROM qc_spec1_customer C
                LEFT JOIN customer CUST ON CUST.id = C.customer_id
                LEFT JOIN supplier SUP ON SUP.id = C.supplier_id
                WHERE C.spec_id IN ($id_list)
                ORDER BY FIELD(C.party_type, 'Supplier', 'Customer'), party_name ASC, C.id ASC
            ")->result_array();
            $by_spec = array();
            foreach ($c_rows as $cr) {
                $sid = intval($cr['spec_id']);
                if (!isset($by_spec[$sid])) $by_spec[$sid] = array();
                $by_spec[$sid][] = $cr;
            }
            foreach ($rows as &$rw) {
                $sid = intval($rw['id']);
                $rw['customers'] = isset($by_spec[$sid]) ? $by_spec[$sid] : array();
            }
            unset($rw);
        }
        return $rows;
    }

    public function get_spec1_summary()
    {
        $row = $this->db->query("
            SELECT COUNT(*) AS total_cnt,
                   SUM(CASE WHEN product_type IN ('RM','Raw Material') THEN 1 ELSE 0 END) AS rm_cnt,
                   SUM(CASE WHEN product_type NOT IN ('RM','Raw Material') THEN 1 ELSE 0 END) AS fg_cnt,
                   SUM(CASE WHEN material_type = 'SS' THEN 1 ELSE 0 END) AS ss_cnt,
                   SUM(CASE WHEN material_type = 'GI' THEN 1 ELSE 0 END) AS gi_cnt
            FROM qc_spec1
            WHERE status = 'Active'
        ")->row_array();
        $crow = $this->db->query("
            SELECT COUNT(*) AS external_cnt,
                   SUM(CASE WHEN party_type = 'Supplier' THEN 1 ELSE 0 END) AS supplier_ext_cnt,
                   SUM(CASE WHEN party_type = 'Customer' THEN 1 ELSE 0 END) AS customer_ext_cnt,
                   COUNT(DISTINCT CASE WHEN party_type = 'Customer' AND customer_id > 0 THEN customer_id END) AS customer_cnt,
                   COUNT(DISTINCT CASE WHEN party_type = 'Supplier' AND supplier_id > 0 THEN supplier_id END) AS supplier_cnt
            FROM qc_spec1_customer
            WHERE status = 'Active'
        ")->row_array();
        return array(
            'total_cnt'        => intval(isset($row['total_cnt']) ? $row['total_cnt'] : 0),
            'fg_cnt'           => intval(isset($row['fg_cnt']) ? $row['fg_cnt'] : 0),
            'rm_cnt'           => intval(isset($row['rm_cnt']) ? $row['rm_cnt'] : 0),
            'internal_cnt'     => intval(isset($row['total_cnt']) ? $row['total_cnt'] : 0),
            'external_cnt'     => intval(isset($crow['external_cnt']) ? $crow['external_cnt'] : 0),
            'customer_cnt'     => intval(isset($crow['customer_cnt']) ? $crow['customer_cnt'] : 0),
            'supplier_cnt'     => intval(isset($crow['supplier_cnt']) ? $crow['supplier_cnt'] : 0),
            'ss_cnt'           => intval(isset($row['ss_cnt']) ? $row['ss_cnt'] : 0),
            'gi_cnt'           => intval(isset($row['gi_cnt']) ? $row['gi_cnt'] : 0),
        );
    }

    public function generate_spec_code($standard_type = 'Internal', $material_type = 'GI', $prod_type = 'FG')
    {
        $p2 = (strtoupper($material_type) === 'SS') ? 'SS' : 'GI';
        $is_rm = in_array(strtoupper($prod_type), array('RM', 'RAW MATERIAL'), true);
        $prefix = ($is_rm ? 'SPEC-RM-' : 'SPEC-') . $p2 . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM qc_spec1 WHERE spec_code LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM qc_spec1 WHERE spec_code = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function delete_spec1($id)
    {
        $id = intval($id);
        $this->db->where('spec_id', $id)->delete('qc_spec1_customer');
        return $this->db->where('id', $id)->delete('qc_spec1');
    }

    // =========================================================================
    // UNIFIED WIRE ROPE & STRAND SPOOL / COIL QC INSPECTION (LINKED TO PRODUCTION)
    // =========================================================================

    public function get_plan_customers($plan_id)
    {
        $plan_id = intval($plan_id);
        if ($plan_id <= 0) return array();

        $custs = array();
        $seen = array();

        // 1. Direct customer on production_plan
        $prow = $this->db->query("
            SELECT P.customer_id, COALESCE(NULLIF(C.name,''), P.customer_name) AS cname
            FROM production_plan P
            LEFT JOIN customer C ON C.id = P.customer_id
            WHERE P.plan_id = ?
        ", array($plan_id))->row_array();
        if (!empty($prow) && intval($prow['customer_id']) > 0) {
            $cid = intval($prow['customer_id']);
            $seen[$cid] = true;
            $custs[] = array('customer_id' => $cid, 'customer_name' => $prow['cname'] ?: ('Cust #' . $cid));
        }

        // 2. Consolidated customers via plan_order_map -> customer_schedule
        $mrows = $this->db->query("
            SELECT DISTINCT CS.customer_id, C.name AS cname
            FROM plan_order_map M
            INNER JOIN customer_schedule CS ON CS.schedule_id = M.schedule_id
            LEFT JOIN customer C ON C.id = CS.customer_id
            WHERE M.plan_id = ? AND CS.customer_id > 0
            ORDER BY C.name ASC
        ", array($plan_id))->result_array();
        foreach ($mrows as $mr) {
            $cid = intval($mr['customer_id']);
            if ($cid > 0 && !isset($seen[$cid])) {
                $seen[$cid] = true;
                $custs[] = array('customer_id' => $cid, 'customer_name' => $mr['cname'] ?: ('Cust #' . $cid));
            }
        }
        return $custs;
    }

    public function lookup_spec_for_qc($product_id = 0, $grade_id = 0, $construction = '', $size = 0, $material_type = '')
    {
        $product_id = intval($product_id);
        $grade_id   = intval($grade_id);
        $construction = trim((string)$construction);
        $size = floatval($size);
        $material_type = strtoupper(trim((string)$material_type));

        if ($material_type === '' && $product_id > 0) {
            $pr = $this->db->select('name')->get_where('product', array('product_id' => $product_id))->row_array();
            if (!empty($pr['name'])) {
                if (preg_match('/\bSS\b|304|316/i', $pr['name'])) $material_type = 'SS';
                elseif (preg_match('/\bGI\b|HCW/i', $pr['name'])) $material_type = 'GI';
            }
        }
        if ($material_type === '' && $grade_id > 0) {
            $gr = $this->db->select('name')->get_where('product_grade', array('id' => $grade_id))->row_array();
            if (!empty($gr['name'])) {
                $material_type = (preg_match('/^G3|SS|304|316/i', trim($gr['name']))) ? 'SS' : 'GI';
            }
        }

        $spec = null;
        // Priority 1: Exact Product + Grade + Construction
        if ($product_id > 0 && $grade_id > 0 && $construction !== '') {
            $spec = $this->db->query("
                SELECT A.*, G.name AS grade_name, COALESCE(NULLIF(P.name,''), A.product_name) AS fg_product_name
                FROM qc_spec1 A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE A.product_id = ? AND A.product_grade = ? AND LOWER(TRIM(A.construction)) = LOWER(TRIM(?)) AND A.status = 'Active'
                LIMIT 1
            ", array($product_id, $grade_id, $construction))->row_array();
        }
        // Priority 2: Product + Grade
        if (empty($spec) && $product_id > 0 && $grade_id > 0) {
            $spec = $this->db->query("
                SELECT A.*, G.name AS grade_name, COALESCE(NULLIF(P.name,''), A.product_name) AS fg_product_name
                FROM qc_spec1 A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE A.product_id = ? AND A.product_grade = ? AND A.status = 'Active'
                LIMIT 1
            ", array($product_id, $grade_id))->row_array();
        }
        // Priority 3: Product only
        if (empty($spec) && $product_id > 0) {
            $spec = $this->db->query("
                SELECT A.*, G.name AS grade_name, COALESCE(NULLIF(P.name,''), A.product_name) AS fg_product_name
                FROM qc_spec1 A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE A.product_id = ? AND A.status = 'Active'
                LIMIT 1
            ", array($product_id))->row_array();
        }
        // Priority 4A: Nominal Size + Construction + Material Type (GI vs SS strict match first!)
        if (empty($spec) && $size > 0 && $construction !== '' && $material_type !== '') {
            $spec = $this->db->query("
                SELECT A.*, G.name AS grade_name, COALESCE(NULLIF(P.name,''), A.product_name) AS fg_product_name
                FROM qc_spec1 A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE ABS(A.size - ?) < 0.01 AND LOWER(TRIM(A.construction)) = LOWER(TRIM(?))
                  AND UPPER(TRIM(A.material_type)) = ? AND A.product_type = 'FG' AND A.status = 'Active'
                ORDER BY (A.bl_min_kn > 0) DESC, A.id ASC
                LIMIT 1
            ", array($size, $construction, $material_type))->row_array();
        }
        // Priority 4B: Nominal Size + Construction fallback
        if (empty($spec) && $size > 0 && $construction !== '') {
            $spec = $this->db->query("
                SELECT A.*, G.name AS grade_name, COALESCE(NULLIF(P.name,''), A.product_name) AS fg_product_name
                FROM qc_spec1 A
                LEFT JOIN product_grade G ON G.id = A.product_grade
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE ABS(A.size - ?) < 0.01 AND LOWER(TRIM(A.construction)) = LOWER(TRIM(?)) AND A.status = 'Active'
                ORDER BY (A.bl_min_kn > 0) DESC, A.id ASC
                LIMIT 1
            ", array($size, $construction))->row_array();
        }

        $customers = array();
        if (!empty($spec)) {
            $customers = $this->get_spec1_customer_rows(intval($spec['id']));
        }
        return array('internal' => $spec, 'customers' => $customers);
    }

    public function get_production_entries_for_qc($limit = 60, $include_entry_id = 0)
    {
        $limit = max(10, intval($limit));
        $inc = intval($include_entry_id);
        $pending_cond = ($inc > 0) ? "(Q.id IS NULL OR E.entry_id = $inc)" : "Q.id IS NULL";
        $rows = $this->db->query("
            SELECT E.entry_id, E.entry_date, E.shift, E.mc_id, E.plan_id, E.size, E.construction,
                   E.material_grade, E.spec_label, E.no_of_spools, E.total_qty, E.operator_id,
                   M.name AS mc_name,
                   P.plan_code, P.out_product_id, P.grade_id, P.customer_id, P.customer_name,
                   COALESCE(PR.name, E.spec_label) AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   TRIM(CONCAT(COALESCE(EMP.first_name,''), ' ', COALESCE(EMP.last_name,''))) AS op_name,
                   Q.id AS qc_log_id, Q.qc_batch_no, Q.total_coils AS qc_coils,
                   Q.total_pass_coils AS qc_pass, Q.total_deviation_coils AS qc_dev, Q.total_fail_coils AS qc_fail
            FROM production_entry E
            INNER JOIN machine_list M ON M.mc_id = E.mc_id
            LEFT JOIN production_plan P ON P.plan_id = E.plan_id
            LEFT JOIN product PR ON PR.product_id = P.out_product_id
            LEFT JOIN product_grade G ON G.id = P.grade_id
            LEFT JOIN employee EMP ON EMP.emp_code = E.operator_id
            LEFT JOIN qc_log_test Q ON Q.prod_entry_id = E.entry_id AND Q.status = 'Active'
            WHERE E.mc_id > 0 AND $pending_cond
            ORDER BY E.entry_date DESC, E.entry_id DESC
            LIMIT $limit
        ")->result_array();

        foreach ($rows as &$r) {
            $pc = $this->get_plan_customers(intval($r['plan_id']));
            $cnames = array();
            foreach ($pc as $c) $cnames[] = $c['customer_name'];
            $r['plan_customers_label'] = !empty($cnames) ? implode(', ', $cnames) : (!empty($r['customer_name']) ? $r['customer_name'] : 'Stock / Internal');
        }
        unset($r);
        return $rows;
    }

    public function get_production_context_for_qc($prod_entry_id)
    {
        $prod_entry_id = intval($prod_entry_id);
        $e = $this->db->query("
            SELECT E.*, COALESCE(M.name, CONCAT('M/C #', E.mc_id)) AS mc_name,
                   P.plan_code, P.out_product_id, P.grade_id, P.customer_id, P.customer_name,
                   P.construction AS plan_construction, P.size AS plan_size, P.material_grade AS plan_mat,
                   COALESCE(PR.name, E.spec_label) AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   TRIM(CONCAT(COALESCE(EMP.first_name,''), ' ', COALESCE(EMP.last_name,''))) AS op_name
            FROM production_entry E
            LEFT JOIN machine_list M ON M.mc_id = E.mc_id
            LEFT JOIN production_plan P ON P.plan_id = E.plan_id
            LEFT JOIN product PR ON PR.product_id = P.out_product_id
            LEFT JOIN product_grade G ON G.id = P.grade_id
            LEFT JOIN employee EMP ON EMP.emp_code = E.operator_id
            WHERE E.entry_id = ?
            LIMIT 1
        ", array($prod_entry_id))->row_array();
        if (empty($e)) return null;

        $prod_id = intval($e['out_product_id']);
        $grade_id = intval($e['grade_id']);
        $cons = trim($e['construction'] ?: $e['plan_construction']);
        $size = floatval($e['size'] ?: $e['plan_size']);
        $mat = (stripos((string)($e['material_grade'] . ' ' . $e['product_name'] . ' ' . $e['spec_label']), 'SS') !== false) ? 'SS' : 'GI';

        // Fallback 1: Resolve product_id from product table when plan was deleted or direct production entry
        if ($prod_id <= 0) {
            $slabel = trim((string)$e['spec_label']);
            if ($slabel !== '') {
                $pr_exact = $this->db->query("
                    SELECT product_id, name, size FROM product
                    WHERE status = 'Active' AND product_type IN ('FG','Finished Goods')
                      AND LOWER(TRIM(name)) = LOWER(?)
                    LIMIT 1
                ", array($slabel))->row_array();
                if (!empty($pr_exact)) {
                    $prod_id = intval($pr_exact['product_id']);
                    $e['product_name'] = $pr_exact['name'];
                }
            }
            if ($prod_id <= 0 && $size > 0) {
                $pr_match = $this->db->query("
                    SELECT product_id, name, size FROM product
                    WHERE status = 'Active' AND product_type IN ('FG','Finished Goods')
                      AND ABS(CAST(COALESCE(NULLIF(size,''),'0') AS DECIMAL(10,3)) - ?) < 0.02
                      AND name LIKE ?
                      AND (? = '' OR name LIKE ?)
                    ORDER BY product_id ASC
                    LIMIT 1
                ", array($size, '%' . $mat . '%', $cons, '%' . $cons . '%'))->row_array();
                if (!empty($pr_match)) {
                    $prod_id = intval($pr_match['product_id']);
                    $e['product_name'] = $pr_match['name'];
                }
            }
        }

        // Fallback 2: Resolve grade_id from material_grade / spec_label / active qc_spec1
        if ($grade_id <= 0) {
            $haystack = strtoupper(trim((string)($e['material_grade'] . ' ' . $e['spec_label'] . ' ' . $e['product_name'])));
            $all_grades = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY LENGTH(name) DESC")->result_array();
            foreach ($all_grades as $gr) {
                $gn = strtoupper(trim($gr['name']));
                if ($gn !== '' && strpos($haystack, $gn) !== false) {
                    $grade_id = intval($gr['id']);
                    $e['grade_name'] = $gr['name'];
                    break;
                }
            }
            if ($grade_id <= 0 && $mat === 'SS') {
                foreach ($all_grades as $gr) {
                    if (strtoupper(trim($gr['name'])) === 'G304') {
                        $grade_id = intval($gr['id']);
                        $e['grade_name'] = $gr['name'];
                        break;
                    }
                }
            }
        }

        $plan_customers = $this->get_plan_customers(intval($e['plan_id']));
        $spec_pack = $this->lookup_spec_for_qc($prod_id, $grade_id, $cons, $size);

        // Fallback 3: If grade_id is still 0 (e.g. legacy GI entry without grade code), inherit default grade from matched qc_spec1
        if ($grade_id <= 0 && !empty($spec_pack['internal']) && intval($spec_pack['internal']['product_grade']) > 0) {
            $grade_id = intval($spec_pack['internal']['product_grade']);
            $e['grade_name'] = isset($spec_pack['internal']['grade_name']) ? $spec_pack['internal']['grade_name'] : '';
        }
        if ($prod_id <= 0 && !empty($spec_pack['internal']) && intval($spec_pack['internal']['product_id']) > 0) {
            $prod_id = intval($spec_pack['internal']['product_id']);
            $e['product_name'] = isset($spec_pack['internal']['fg_product_name']) ? $spec_pack['internal']['fg_product_name'] : $e['product_name'];
        }

        // Existing QC batch if already tested
        $existing = $this->db->query("SELECT * FROM qc_log_test WHERE prod_entry_id = ? AND status = 'Active' ORDER BY id DESC LIMIT 1", array($prod_entry_id))->row_array();
        $existing_coils = array();
        if (!empty($existing)) {
            $existing_coils = $this->db->query("SELECT * FROM qc_test1 WHERE qc_log_test_id = ? ORDER BY id ASC", array(intval($existing['id'])))->result_array();
        }

        return array(
            'entry' => array(
                'entry_id'       => intval($e['entry_id']),
                'entry_date'     => $e['entry_date'],
                'shift'          => $e['shift'] ?: 'A',
                'mc_id'          => intval($e['mc_id']),
                'mc_name'        => $e['mc_name'],
                'plan_id'        => intval($e['plan_id']),
                'plan_code'      => $e['plan_code'] ?: '',
                'product_id'     => $prod_id,
                'product_name'   => $e['product_name'] ?: '',
                'grade_id'       => $grade_id,
                'grade_name'     => $e['grade_name'] ?: '',
                'material_type'  => $mat,
                'construction'   => $cons,
                'size'           => $size,
                'no_of_spools'   => max(1, intval($e['no_of_spools'])),
                'total_qty'      => floatval($e['total_qty']),
                'operator_name'  => trim($e['op_name']) ?: ($e['operator_id'] ?: ''),
            ),
            'plan_customers' => $plan_customers,
            'spec'           => $spec_pack,
            'existing_batch' => $existing,
            'existing_coils' => $existing_coils,
        );
    }

    public function get_qc_batch_full($log_id)
    {
        $log_id = intval($log_id);
        $hdr = $this->db->query("
            SELECT L.*, COALESCE(M.name, CONCAT('M/C #', L.mc_no)) AS mc_name,
                   COALESCE(PR.name, '') AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(P.plan_code, '') AS plan_code,
                   COALESCE(C.name, '') AS customer_name
            FROM qc_log_test L
            LEFT JOIN machine_list M ON M.mc_id = L.mc_no
            LEFT JOIN product PR ON PR.product_id = L.product_id
            LEFT JOIN product_grade G ON G.id = L.product_grade
            LEFT JOIN production_plan P ON P.plan_id = L.plan_id
            LEFT JOIN customer C ON C.id = L.customer_id
            WHERE L.id = ?
            LIMIT 1
        ", array($log_id))->row_array();
        if (empty($hdr)) return null;

        $coils = $this->db->query("SELECT * FROM qc_test1 WHERE qc_log_test_id = ? ORDER BY id ASC", array($log_id))->result_array();
        $plan_customers = $this->get_plan_customers(intval($hdr['plan_id']));
        $spec_pack = $this->lookup_spec_for_qc(intval($hdr['product_id']), intval($hdr['product_grade']), $hdr['construction'], floatval($hdr['finish_size']));

        return array(
            'header'         => $hdr,
            'coils'          => $coils,
            'plan_customers' => $plan_customers,
            'spec'           => $spec_pack,
        );
    }

    public function evaluate_coil_against_spec($coil, $spec_row)
    {
        if (empty($spec_row)) return array('status' => 'N/A', 'reasons' => array());
        $reasons = array();
        $dia = floatval(isset($coil['finish_size']) ? $coil['finish_size'] : 0);
        $bl_kn = floatval(isset($coil['breaking_load_kn']) ? $coil['breaking_load_kn'] : 0);
        $uts = floatval(isset($coil['uts']) ? $coil['uts'] : 0);
        $lay = floatval(isset($coil['lay_length']) ? $coil['lay_length'] : 0);
        $zn = floatval(isset($coil['zinc_coating']) ? $coil['zinc_coating'] : 0);
        $surf = trim((string)(isset($coil['surface_check']) ? $coil['surface_check'] : 'OK'));

        $min_d = floatval(isset($spec_row['min_size']) ? $spec_row['min_size'] : 0);
        $max_d = floatval(isset($spec_row['max_size']) ? $spec_row['max_size'] : 0);
        $pending_reasons = array();
        if ($dia > 0) {
            if ($min_d > 0 && $dia < $min_d) $reasons[] = 'Dia<' . number_format($min_d, 3);
            if ($max_d > 0 && $dia > $max_d) $reasons[] = 'Dia>' . number_format($max_d, 3);
        } elseif ($min_d > 0 || $max_d > 0) {
            $pending_reasons[] = 'Dia Pending';
        }

        $min_bl = floatval(isset($spec_row['bl_min_kn']) ? $spec_row['bl_min_kn'] : 0);
        $min_uts = floatval(isset($spec_row['uts_min']) ? $spec_row['uts_min'] : 0);
        if ($bl_kn > 0 && $min_bl > 0 && $bl_kn < $min_bl) {
            $reasons[] = 'BL<' . number_format($min_bl, 3) . 'kN';
        } elseif ($uts > 0 && $min_uts > 0 && $uts < $min_uts) {
            $reasons[] = 'UTS<' . number_format($min_uts, 0);
        } elseif ($bl_kn <= 0 && $uts <= 0 && ($min_bl > 0 || $min_uts > 0)) {
            $pending_reasons[] = 'BL/TTM Pending';
        }

        $lay_min = floatval(isset($spec_row['lay_length_min']) ? $spec_row['lay_length_min'] : 0);
        $lay_max = floatval(isset($spec_row['lay_length_max']) ? $spec_row['lay_length_max'] : 0);
        if ($lay > 0) {
            if ($lay_min > 0 && $lay < $lay_min) $reasons[] = 'Lay<' . number_format($lay_min, 1);
            if ($lay_max > 0 && $lay > $lay_max) $reasons[] = 'Lay>' . number_format($lay_max, 1);
        } elseif ($lay_min > 0 || $lay_max > 0) {
            $pending_reasons[] = 'Lay Pending';
        }

        $zn_min = floatval(isset($spec_row['zinc_coating_min']) ? $spec_row['zinc_coating_min'] : 0);
        if ($zn > 0 && $zn_min > 0 && $zn < $zn_min) {
            $reasons[] = 'Zn<' . number_format($zn_min, 0);
        }
        if ($surf !== '' && strtoupper($surf) !== 'OK') {
            $reasons[] = 'Surf:' . $surf;
        }

        if (!empty($reasons)) {
            return array('status' => 'Fail', 'reasons' => $reasons);
        }
        if (!empty($pending_reasons)) {
            return array('status' => 'Pending', 'reasons' => $pending_reasons);
        }
        return array('status' => 'Pass', 'reasons' => array());
    }

    public function generate_qc_batch_no()
    {
        $prefix = 'QC-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM qc_log_test WHERE qc_batch_no LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM qc_log_test WHERE qc_batch_no = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function get_qc_coil_report($filters = array())
    {
        $where = array("L.status = 'Active'");
        $params = array();

        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            $where[] = "L.entry_date BETWEEN ? AND ?";
            $params[] = $filters['from_date'];
            $params[] = $filters['to_date'];
        }
        if (!empty($filters['mc_no'])) {
            $where[] = "L.mc_no = ?";
            $params[] = intval($filters['mc_no']);
        }
        if (!empty($filters['product_id'])) {
            $where[] = "L.product_id = ?";
            $params[] = intval($filters['product_id']);
        }
        if (!empty($filters['product_grade'])) {
            $where[] = "L.product_grade = ?";
            $params[] = intval($filters['product_grade']);
        }
        if (!empty($filters['customer_id'])) {
            $cid = intval($filters['customer_id']);
            $where[] = "(L.customer_id = ? OR EXISTS (SELECT 1 FROM plan_order_map PM INNER JOIN customer_schedule CS ON CS.schedule_id = PM.schedule_id WHERE PM.plan_id = L.plan_id AND CS.customer_id = ?))";
            $params[] = $cid;
            $params[] = $cid;
        }
        if (!empty($filters['qc_decision'])) {
            $where[] = "T.qc_decision = ?";
            $params[] = $filters['qc_decision'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(L.qc_batch_no LIKE ? OR T.coil_no LIKE ? OR PR.name LIKE ? OR P.plan_code LIKE ? OR M.name LIKE ? OR T.nc_reason LIKE ? OR T.remarks LIKE ?)";
            for ($k = 0; $k < 7; $k++) $params[] = $like;
        }

        $wsql = implode(' AND ', $where);
        $coils = $this->db->query("
            SELECT T.*, L.qc_batch_no, L.entry_date, L.shift, L.mc_no, L.plan_id, L.spec_id,
                   L.customer_id AS batch_customer_id, L.product_id, L.product_grade, L.material_type,
                   L.construction, L.finish_size AS nom_size, L.metallic_area, L.operator1, L.inspector_name,
                   COALESCE(M.name, CONCAT('M/C #', L.mc_no)) AS mc_name,
                   COALESCE(PR.name, CONCAT(L.finish_size, ' mm ', L.construction)) AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(P.plan_code, '') AS plan_code,
                   COALESCE(C.name, '') AS batch_customer_name,
                   COALESCE(DC.name, '') AS dev_customer_name
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            LEFT JOIN machine_list M ON M.mc_id = L.mc_no
            LEFT JOIN product PR ON PR.product_id = L.product_id
            LEFT JOIN product_grade G ON G.id = L.product_grade
            LEFT JOIN production_plan P ON P.plan_id = L.plan_id
            LEFT JOIN customer C ON C.id = L.customer_id
            LEFT JOIN customer DC ON DC.id = T.deviation_customer_id
            WHERE $wsql
            ORDER BY L.entry_date DESC, L.id DESC, T.id ASC
        ", $params)->result_array();

        // Cache specs + plan customers for fast live comparison
        $spec_cache = array();
        $plan_cust_cache = array();

        $summary = array('batches' => array(), 'total_coils' => 0, 'pass' => 0, 'deviation' => 0, 'fail' => 0, 'int_fail' => 0, 'ext_fail' => 0, 'total_wt' => 0.0, 'incomplete_batches' => 0, 'incomplete_spools' => 0);
        $batches_map = array();

        foreach ($coils as &$c) {
            $lid = intval($c['qc_log_test_id']);
            $summary['batches'][$lid] = true;
            $summary['total_coils']++;
            $summary['total_wt'] += floatval($c['coil_weight']);
            if ($c['qc_decision'] === 'Pass') $summary['pass']++;
            elseif ($c['qc_decision'] === 'Deviation') $summary['deviation']++;
            else $summary['fail']++;

            $c['missing_inspector'] = (trim((string)($c['inspector_name'] ?? '')) === '');
            $c['missing_wt']        = (floatval($c['coil_weight'] ?? 0) <= 0);
            $c['missing_len']       = (floatval($c['length_mtr'] ?? 0) <= 0);
            $c['missing_dia']       = (floatval($c['finish_size'] ?? 0) <= 0);
            $c['missing_lay']       = (floatval($c['lay_length'] ?? 0) <= 0);
            $c['missing_bl']        = (floatval($c['breaking_load_kn'] ?? 0) <= 0 && floatval($c['breaking_load'] ?? 0) <= 0);
            $c['missing_zinc']      = (strtoupper(trim((string)($c['material_type'] ?? 'GI'))) !== 'SS' && floatval($c['zinc_coating'] ?? 0) <= 0);
            $c['is_incomplete']     = ($c['missing_inspector'] || $c['missing_wt'] || $c['missing_len'] || $c['missing_dia'] || $c['missing_lay'] || $c['missing_bl']);
            if ($c['is_incomplete']) $summary['incomplete_spools']++;

            // Resolve Plan Customers
            $plid = intval($c['plan_id']);
            if (!isset($plan_cust_cache[$plid])) {
                $plan_cust_cache[$plid] = $this->get_plan_customers($plid);
            }
            $pl_custs = $plan_cust_cache[$plid];
            if (empty($pl_custs) && intval($c['batch_customer_id']) > 0) {
                $pl_custs = array(array('customer_id' => intval($c['batch_customer_id']), 'customer_name' => $c['batch_customer_name']));
            }

            // Resolve Spec (Internal + All Customer Overrides)
            $skey = intval($c['product_id']) . '_' . intval($c['product_grade']) . '_' . trim((string)$c['construction']);
            if (!isset($spec_cache[$skey])) {
                $spec_cache[$skey] = $this->lookup_spec_for_qc(intval($c['product_id']), intval($c['product_grade']), $c['construction'], floatval($c['nom_size']));
            }
            $sp = $spec_cache[$skey];
            $int_spec = $sp['internal'];
            $cust_specs_by_id = array();
            foreach ($sp['customers'] as $cs) {
                $cust_specs_by_id[intval($cs['customer_id'])] = $cs;
            }

            // Live Internal Comparison
            $int_eval = $this->evaluate_coil_against_spec($c, $int_spec);
            $c['int_spec'] = $int_spec;
            $c['int_eval'] = $int_eval;
            if ($int_eval['status'] === 'Fail') $summary['int_fail']++;

            // Live External Comparison against ALL Customers linked to the Production Plan (or batch customer)
            $ext_comparisons = array();
            $any_ext_fail = false;
            foreach ($pl_custs as $pc) {
                $cid = intval($pc['customer_id']);
                $cspec = isset($cust_specs_by_id[$cid]) ? $cust_specs_by_id[$cid] : null;
                $ceval = $this->evaluate_coil_against_spec($c, $cspec);
                if ($ceval['status'] === 'Fail') $any_ext_fail = true;
                $ext_comparisons[] = array(
                    'customer_id'   => $cid,
                    'customer_name' => $pc['customer_name'],
                    'spec'          => $cspec,
                    'eval'          => $ceval
                );
            }
            if ($any_ext_fail) $summary['ext_fail']++;
            $c['ext_comparisons'] = $ext_comparisons;
            $c['plan_customers'] = $pl_custs;

            // Aggregate batch summary
            if (!isset($batches_map[$lid])) {
                $batches_map[$lid] = array(
                    'id' => $lid, 'qc_batch_no' => $c['qc_batch_no'], 'entry_date' => $c['entry_date'],
                    'shift' => $c['shift'], 'mc_name' => $c['mc_name'], 'plan_code' => $c['plan_code'],
                    'prod_entry_id' => intval($c['prod_entry_id']), 'product_name' => $c['product_name'],
                    'grade_name' => $c['grade_name'], 'construction' => $c['construction'], 'material_type' => $c['material_type'],
                    'inspector_name' => trim((string)($c['inspector_name'] ?? '')),
                    'missing_inspector' => $c['missing_inspector'],
                    'missing_wt_cnt' => 0, 'missing_len_cnt' => 0, 'missing_dia_cnt' => 0,
                    'missing_lay_cnt' => 0, 'missing_bl_cnt' => 0, 'missing_zinc_cnt' => 0,
                    'is_incomplete' => false,
                    'plan_customers' => $pl_custs, 'total' => 0, 'pass' => 0, 'dev' => 0, 'fail' => 0, 'wt' => 0.0,
                    'avg_bl_kn' => 0.0, 'bl_sum' => 0.0, 'bl_cnt' => 0
                );
            }
            $batches_map[$lid]['total']++;
            $batches_map[$lid]['wt'] += floatval($c['coil_weight']);
            if ($c['missing_wt'])   $batches_map[$lid]['missing_wt_cnt']++;
            if ($c['missing_len'])  $batches_map[$lid]['missing_len_cnt']++;
            if ($c['missing_dia'])  $batches_map[$lid]['missing_dia_cnt']++;
            if ($c['missing_lay'])  $batches_map[$lid]['missing_lay_cnt']++;
            if ($c['missing_bl'])   $batches_map[$lid]['missing_bl_cnt']++;
            if ($c['missing_zinc']) $batches_map[$lid]['missing_zinc_cnt']++;
            if ($c['qc_decision'] === 'Pass') $batches_map[$lid]['pass']++;
            elseif ($c['qc_decision'] === 'Deviation') $batches_map[$lid]['dev']++;
            else $batches_map[$lid]['fail']++;
            if (floatval($c['breaking_load_kn']) > 0) {
                $batches_map[$lid]['bl_sum'] += floatval($c['breaking_load_kn']);
                $batches_map[$lid]['bl_cnt']++;
            }
        }
        unset($c);

        foreach ($batches_map as &$bm) {
            $bm['avg_bl_kn'] = ($bm['bl_cnt'] > 0) ? round($bm['bl_sum'] / $bm['bl_cnt'], 3) : 0;
            $bm['is_incomplete'] = ($bm['missing_inspector'] || $bm['missing_wt_cnt'] > 0 || $bm['missing_len_cnt'] > 0 || $bm['missing_dia_cnt'] > 0 || $bm['missing_lay_cnt'] > 0 || $bm['missing_bl_cnt'] > 0);
            if ($bm['is_incomplete']) $summary['incomplete_batches']++;
        }
        unset($bm);

        $summary['batch_count'] = count($summary['batches']);
        unset($summary['batches']);
        $summary['pass_pct'] = ($summary['total_coils'] > 0) ? round(($summary['pass'] / $summary['total_coils']) * 100, 1) : 0;

        return array('coils' => $coils, 'batches' => array_values($batches_map), 'summary' => $summary);
    }

    public function delete_qc_batch($log_id)
    {
        $log_id = intval($log_id);
        if ($log_id <= 0) return false;
        $disp_cnt = (int)$this->db->where('qc_log_test_id', $log_id)->where('dispatch_id >', 0)->count_all_results('qc_test1');
        if ($disp_cnt > 0) {
            return false; // Guard: never delete QC batch containing dispatched spools
        }
        // Reverse any FG Fail stock deduction recorded on this batch
        $hdr = $this->db->get_where('qc_log_test', array('id' => $log_id))->row_array();
        if (!empty($hdr) && intval($hdr['product_id'] ?? 0) > 0) {
            $f_row = $this->db->query("
                SELECT COUNT(*) AS f_cnt, COALESCE(SUM(coil_weight), 0) AS f_wt
                FROM qc_test1 WHERE qc_log_test_id = ? AND qc_decision = 'Fail'
            ", array($log_id))->row_array();
            $f_wt = round(floatval($f_row['f_wt'] ?? 0), 2);
            if ($f_wt > 0) {
                $this->load->model('Storemodel');
                $this->Storemodel->update_wip_stock(
                    'ADD',
                    intval($hdr['product_id']),
                    intval($hdr['product_grade'] ?? 0),
                    $f_wt,
                    'FG',
                    intval($f_row['f_cnt'] ?? 0),
                    'Reel',
                    trim((string)($hdr['qc_batch_no'] ?? '')),
                    'Reversed FG Spool QC Fail on Batch Delete (' . ($hdr['qc_batch_no'] ?? ('#' . $log_id)) . ')'
                );
            }
        }
        $this->db->where('qc_log_test_id', $log_id)->delete('qc_test1');
        return $this->db->where('id', $log_id)->delete('qc_log_test');
    }

    public function delete_qc_coil($coil_id)
    {
        $coil_id = intval($coil_id);
        $row = $this->db->get_where('qc_test1', array('id' => $coil_id))->row_array();
        if (empty($row)) return false;
        if (intval($row['dispatch_id'] ?? 0) > 0) {
            return false; // Guard: never delete a dispatched spool
        }
        $lid = intval($row['qc_log_test_id']);
        if (($row['qc_decision'] ?? '') === 'Fail' && floatval($row['coil_weight'] ?? 0) > 0) {
            $hdr = $this->db->get_where('qc_log_test', array('id' => $lid))->row_array();
            if (!empty($hdr) && intval($hdr['product_id'] ?? 0) > 0) {
                $this->load->model('Storemodel');
                $this->Storemodel->update_wip_stock(
                    'ADD',
                    intval($hdr['product_id']),
                    intval($hdr['product_grade'] ?? 0),
                    round(floatval($row['coil_weight']), 2),
                    'FG',
                    1,
                    'Reel',
                    trim((string)($hdr['qc_batch_no'] ?? '')),
                    'Reversed FG Spool QC Fail on Spool Delete (' . ($row['coil_no'] ?? ('#' . $coil_id)) . ')'
                );
            }
        }
        $this->db->where('id', $coil_id)->delete('qc_test1');
        $cnts = $this->db->query("
            SELECT COUNT(*) AS tot,
                   SUM(CASE WHEN qc_decision='Pass' THEN 1 ELSE 0 END) AS p,
                   SUM(CASE WHEN qc_decision='Deviation' THEN 1 ELSE 0 END) AS d,
                   SUM(CASE WHEN qc_decision='Fail' THEN 1 ELSE 0 END) AS f,
                   COALESCE(SUM(coil_weight),0) AS wt
            FROM qc_test1 WHERE qc_log_test_id = ?
        ", array($lid))->row_array();
        $this->db->where('id', $lid)->update('qc_log_test', array(
            'total_coils' => intval($cnts['tot']),
            'total_pass_coils' => intval($cnts['p']),
            'total_deviation_coils' => intval($cnts['d']),
            'total_fail_coils' => intval($cnts['f']),
            'total_weight_kg' => floatval($cnts['wt']),
        ));
        return true;
    }

    // =========================================================================
    // INCOMING RAW MATERIAL (RM) QC + STORE GATING + DEVIATION & REJECT RETURN
    // =========================================================================

    public function get_rm_grade_presets()
    {
        return array(
            'G304' => array('mat'=>'SS','c_min'=>0.00,'c_max'=>0.08,'mn_min'=>0.00,'mn_max'=>2.00,'si_min'=>0.00,'si_max'=>1.00,'p_min'=>0.00,'p_max'=>0.045,'s_min'=>0.00,'s_max'=>0.030,'cr_min'=>18.00,'cr_max'=>20.00,'ni_min'=>8.00,'ni_max'=>10.50,'uts_min'=>155,'uts_max'=>195,'torsion'=>20,'ra'=>40,'zinc'=>0,'bend'=>10,'elong'=>1.8),
            '38B'  => array('mat'=>'GI','c_min'=>0.35,'c_max'=>0.42,'mn_min'=>0.50,'mn_max'=>0.80,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.040,'s_min'=>0.00,'s_max'=>0.040,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>145,'uts_max'=>175,'torsion'=>22,'ra'=>45,'zinc'=>40,'bend'=>12,'elong'=>2.0),
            '51A'  => array('mat'=>'GI','c_min'=>0.48,'c_max'=>0.55,'mn_min'=>0.50,'mn_max'=>0.80,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.035,'s_min'=>0.00,'s_max'=>0.035,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>160,'uts_max'=>190,'torsion'=>20,'ra'=>42,'zinc'=>45,'bend'=>11,'elong'=>1.8),
            '52A'  => array('mat'=>'GI','c_min'=>0.50,'c_max'=>0.57,'mn_min'=>0.50,'mn_max'=>0.80,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.035,'s_min'=>0.00,'s_max'=>0.035,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>165,'uts_max'=>195,'torsion'=>20,'ra'=>42,'zinc'=>45,'bend'=>10,'elong'=>1.8),
            '52B'  => array('mat'=>'GI','c_min'=>0.50,'c_max'=>0.57,'mn_min'=>0.60,'mn_max'=>0.90,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.035,'s_min'=>0.00,'s_max'=>0.035,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>170,'uts_max'=>200,'torsion'=>20,'ra'=>40,'zinc'=>45,'bend'=>10,'elong'=>1.7),
            '62A'  => array('mat'=>'GI','c_min'=>0.58,'c_max'=>0.65,'mn_min'=>0.50,'mn_max'=>0.80,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.035,'s_min'=>0.00,'s_max'=>0.035,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>175,'uts_max'=>210,'torsion'=>18,'ra'=>40,'zinc'=>50,'bend'=>10,'elong'=>1.5),
            '62B'  => array('mat'=>'GI','c_min'=>0.58,'c_max'=>0.65,'mn_min'=>0.60,'mn_max'=>0.90,'si_min'=>0.15,'si_max'=>0.35,'p_min'=>0.00,'p_max'=>0.035,'s_min'=>0.00,'s_max'=>0.035,'cr_min'=>0,'cr_max'=>0,'ni_min'=>0,'ni_max'=>0,'uts_min'=>180,'uts_max'=>215,'torsion'=>18,'ra'=>38,'zinc'=>55,'bend'=>9,'elong'=>1.5),
        );
    }

    public function get_pending_rm_invoices_for_qc($include_details_id = 0)
    {
        $inc = intval($include_details_id);
        $cond = ($inc > 0) ? "(Q.id IS NULL OR D.details_id = $inc)" : "Q.id IS NULL";
        return $this->db->query("
            SELECT D.details_id, D.product_invoice_entry_id AS invoice_id, D.product_id, D.net, D.package,
                   D.price, D.amount, D.poid, D.lotno, D.qc_check,
                   I.invoice_no, I.invoice_date, I.vehicle_no, I.gate_pass_no, I.po_ref_no, I.supplier_id,
                   COALESCE(S.name, 'Supplier') AS supplier_name,
                   COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name,
                   P.size AS product_size, P.product_type,
                   Q.id AS existing_rm_qc_id, Q.rm_qc_no
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            INNER JOIN product P ON P.product_id = D.product_id
            LEFT JOIN supplier S ON S.id = I.supplier_id
            LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
            WHERE I.status = 'Active'
              AND P.product_type IN ('RM', 'Raw Material')
              AND $cond
            ORDER BY I.invoice_date DESC, D.details_id DESC
            LIMIT 80
        ")->result_array();
    }

    public function get_rm_invoice_context($details_id)
    {
        $details_id = intval($details_id);
        $r = $this->db->query("
            SELECT D.details_id, D.product_invoice_entry_id AS invoice_id, D.product_id, D.net, D.package,
                   D.price, D.amount, D.poid, D.lotno,
                   I.invoice_no, I.invoice_date, I.vehicle_no, I.gate_pass_no, I.po_ref_no, I.supplier_id,
                   COALESCE(S.name, 'Supplier') AS supplier_name,
                   COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name,
                   P.size AS product_size
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            INNER JOIN product P ON P.product_id = D.product_id
            LEFT JOIN supplier S ON S.id = I.supplier_id
            WHERE D.details_id = ?
            LIMIT 1
        ", array($details_id))->row_array();
        if (empty($r)) return null;

        $this->load->model('Storemodel');
        $gid = $this->Storemodel->resolve_grade_id_from_product(intval($r['product_id']), '', $r['product_name']);
        $gname = '';
        if ($gid > 0) {
            $grow = $this->db->select('name')->get_where('product_grade', array('id' => $gid))->row_array();
            if (!empty($grow)) $gname = trim($grow['name']);
        }
        $mat = (stripos($r['product_name'], 'SS') !== false || strtoupper($gname) === 'G304') ? 'SS' : 'GI';
        $dia = floatval($r['product_size']);
        if ($dia <= 0 && preg_match('/(\d+\.\d+)/', $r['product_name'], $dm)) $dia = floatval($dm[1]);

        $presets = $this->get_rm_grade_presets();
        $gk = strtoupper($gname);
        $preset = isset($presets[$gk]) ? $presets[$gk] : ($mat === 'SS' ? $presets['G304'] : $presets['62A']);
        $preset['ovality_max'] = 0.005;

        // Lookup Master RM Spec from qc_spec1 (Internal + External Supplier override if configured!)
        $db_spec = null;
        $db_ext  = null;
        $spec_source = 'Grade Default Preset';
        $pid = intval($r['product_id']);
        $sup_id = intval($r['supplier_id']);

        if ($pid > 0 && $gid > 0) {
            $db_spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND product_id = ? AND product_grade = ? AND status = 'Active' LIMIT 1", array($pid, $gid))->row_array();
        }
        if (empty($db_spec) && $pid > 0) {
            $db_spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND product_id = ? AND status = 'Active' LIMIT 1", array($pid))->row_array();
        }
        if (empty($db_spec) && $gid > 0 && $dia > 0) {
            $db_spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND product_grade = ? AND ABS(size - ?) < 0.01 AND status = 'Active' LIMIT 1", array($gid, $dia))->row_array();
        }
        if (empty($db_spec) && $dia > 0) {
            $db_spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_type IN ('RM','Raw Material') AND UPPER(TRIM(material_type)) = ? AND ABS(size - ?) < 0.01 AND status = 'Active' LIMIT 1", array($mat, $dia))->row_array();
        }
        if (!empty($db_spec)) {
            $spec_source = 'Master Spec ' . $db_spec['spec_code'] . ' (Internal)';
            if ($sup_id > 0) {
                $db_ext = $this->db->query("SELECT C.*, S.name AS supplier_name FROM qc_spec1_customer C LEFT JOIN supplier S ON S.id = C.supplier_id WHERE C.spec_id = ? AND C.party_type = 'Supplier' AND C.supplier_id = ? AND C.status = 'Active' LIMIT 1", array(intval($db_spec['id']), $sup_id))->row_array();
                if (!empty($db_ext)) {
                    $spec_source = 'Master Spec ' . $db_spec['spec_code'] . ' + Supplier Override (' . ($db_ext['supplier_name'] ?: ('#' . $sup_id)) . ')';
                }
            }
            // Merge DB Master RM Spec into preset (converting UTS MPa -> kgf/mm2 only when > 500; <= 500 is already kgf/mm2)
            $use = !empty($db_ext) ? $db_ext : $db_spec;
            if (floatval($use['min_size']) > 0) $preset['dia_min'] = floatval($use['min_size']);
            if (floatval($use['max_size']) > 0) $preset['dia_max'] = floatval($use['max_size']);
            if (floatval($use['ovality_max'] ?? 0) > 0) {
                $preset['ovality_max'] = floatval($use['ovality_max']);
            } elseif (floatval($use['ovality_size_max'] ?? 0) > 0) {
                $preset['ovality_max'] = floatval($use['ovality_size_max']);
            } elseif (floatval($db_spec['ovality_max'] ?? 0) > 0) {
                $preset['ovality_max'] = floatval($db_spec['ovality_max']);
            } elseif (floatval($db_spec['ovality_size_max'] ?? 0) > 0) {
                $preset['ovality_max'] = floatval($db_spec['ovality_size_max']);
            }
            if (floatval($use['uts_min']) > 0)  $preset['uts_min'] = (floatval($use['uts_min']) > 500) ? round(floatval($use['uts_min']) / 9.80665, 1) : round(floatval($use['uts_min']), 1);
            if (floatval($use['uts_max']) > 0)  $preset['uts_max'] = (floatval($use['uts_max']) > 500) ? round(floatval($use['uts_max']) / 9.80665, 1) : round(floatval($use['uts_max']), 1);
            if (intval($use['torsion_min']) > 0) $preset['torsion'] = intval($use['torsion_min']);
            if (floatval($use['ra_min']) > 0)    $preset['ra']      = floatval($use['ra_min']);
            if (floatval($use['zinc_coating_min']) > 0 || $mat === 'SS') $preset['zinc'] = ($mat === 'SS') ? 0 : floatval($use['zinc_coating_min']);
            if (intval($use['bend_min']) > 0)    $preset['bend']    = intval($use['bend_min']);
            if (floatval($use['elongation_min']) > 0) $preset['elong'] = floatval($use['elongation_min']);

            foreach (array('c_min','c_max','mn_min','mn_max','si_min','si_max','p_min','p_max','s_min','s_max','cr_min','cr_max','ni_min','ni_max') as $ck) {
                if (isset($db_spec[$ck]) && $db_spec[$ck] !== null && $db_spec[$ck] !== '') {
                    $preset[$ck] = floatval($db_spec[$ck]);
                }
            }
        }

        // Existing RM QC if already saved
        $existing = $this->db->get_where('qc_rm_inspection', array('invoice_details_id' => $details_id, 'status' => 'Active'))->row_array();
        $existing_coils = array();
        if (!empty($existing)) {
            $existing_coils = $this->db->order_by('id', 'ASC')->get_where('qc_rm_inspection_coils', array('rm_qc_id' => intval($existing['id'])))->result_array();
        }

        return array(
            'invoice'        => $r,
            'grade_id'       => $gid,
            'grade_name'     => $gname,
            'material_type'  => $mat,
            'nominal_dia'    => $dia,
            'preset'         => $preset,
            'spec_source'    => $spec_source,
            'db_spec'        => $db_spec,
            'db_ext'         => $db_ext,
            'existing'       => $existing,
            'existing_coils' => $existing_coils
        );
    }

    public function generate_rm_qc_no()
    {
        $prefix = 'RMQC-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM qc_rm_inspection WHERE rm_qc_no LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM qc_rm_inspection WHERE rm_qc_no = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function get_rm_qc_full($id)
    {
        $id = intval($id);
        $hdr = $this->db->query("
            SELECT Q.*, COALESCE(S.name,'Supplier') AS supplier_name,
                   COALESCE(P.name, CONCAT('RM #', Q.product_id)) AS product_name,
                   COALESCE(G.name, '') AS grade_name
            FROM qc_rm_inspection Q
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            LEFT JOIN product P ON P.product_id = Q.product_id
            LEFT JOIN product_grade G ON G.id = Q.grade_id
            WHERE Q.id = ?
            LIMIT 1
        ", array($id))->row_array();
        if (empty($hdr)) return null;
        $coils = $this->db->order_by('id', 'ASC')->get_where('qc_rm_inspection_coils', array('rm_qc_id' => $id))->result_array();
        return array('header' => $hdr, 'coils' => $coils);
    }

    // Atomic Store Stock Synchronization for Incoming RM QC:
    // Pass + Deviation => Added to Store (product_stock); Reject => Held out of Store (or reversed if previously Deviation!)
    // On Edit: handles Weight/Decision deltas, Heat/Lot renames (reverse old lot -> post new lot), and exact Coil/Pkg deltas!
    public function sync_rm_qc_to_store($rm_qc_id, $prev_meta = null)
    {
        $rm_qc_id = intval($rm_qc_id);
        $hdr = $this->db->get_where('qc_rm_inspection', array('id' => $rm_qc_id))->row_array();
        if (empty($hdr)) return false;

        $coils = $this->db->get_where('qc_rm_inspection_coils', array('rm_qc_id' => $rm_qc_id))->result_array();
        $p_cnt = 0; $p_qty = 0.0;
        $d_cnt = 0; $d_qty = 0.0;
        $r_cnt = 0; $r_qty = 0.0;

        foreach ($coils as $c) {
            $w = floatval($c['coil_weight']);
            if ($c['qc_decision'] === 'Pass') { $p_cnt++; $p_qty += $w; }
            elseif ($c['qc_decision'] === 'Deviation') { $d_cnt++; $d_qty += $w; }
            else { $r_cnt++; $r_qty += $w; }
        }

        $target_qty = round($p_qty + $d_qty, 2);
        $rate = floatval($hdr['unit_rate']);
        $target_amt = round($target_qty * $rate, 2);
        $new_pkg    = $p_cnt + $d_cnt;

        $old_qty = floatval($hdr['posted_store_qty']);
        $old_amt = floatval($hdr['posted_store_amt']);
        $old_pkg = (is_array($prev_meta) && isset($prev_meta['old_pkg']))
            ? intval($prev_meta['old_pkg'])
            : (intval($hdr['pass_coils'] ?? 0) + intval($hdr['deviation_coils'] ?? 0));

        $this->load->model('Storemodel');
        $pid = intval($hdr['product_id']);
        $gid = intval($hdr['grade_id']) > 0 ? (string)intval($hdr['grade_id']) : '';
        $lot_heat = trim((string)($hdr['heat_no'] ?? ''));
        if ($lot_heat === '' && !empty($coils)) {
            $ch_arr = array();
            foreach ($coils as $c_h) {
                $ht_v = trim((string)($c_h['heat_no'] ?? ''));
                if ($ht_v !== '' && !in_array($ht_v, $ch_arr, true)) $ch_arr[] = $ht_v;
            }
            if (!empty($ch_arr)) $lot_heat = substr(implode(', ', $ch_arr), 0, 100);
        }
        $old_heat = (is_array($prev_meta) && array_key_exists('old_heat', $prev_meta))
            ? trim((string)$prev_meta['old_heat'])
            : $lot_heat;

        if ($pid > 0) {
            // Case A: Heat / Lot No. was edited on an already-posted RM QC -> reverse old lot cleanly & post to new lot!
            if ($old_qty > 0 && $old_heat !== $lot_heat) {
                $this->Storemodel->update_stock(
                    "SUB",
                    "RM QC Edit Lot Change Reversal " . $hdr['rm_qc_no'] . " (Old Lot: " . ($old_heat ?: 'Blank') . ")",
                    array($pid, $old_heat, $gid, $old_qty, max(0, $old_amt), $old_pkg, 0)
                );
                if ($target_qty > 0) {
                    $this->Storemodel->update_stock(
                        "ADD",
                        "RM QC Edit Lot Transfer " . $hdr['rm_qc_no'] . " (New Lot: " . ($lot_heat ?: 'Blank') . ")",
                        array($pid, $lot_heat, $gid, $target_qty, max(0, $target_amt), $new_pkg, 0)
                    );
                }
            } else {
                // Case B: Same Lot -> adjust exact weight, amount & coil/pkg delta
                $delta_qty = round($target_qty - $old_qty, 2);
                $delta_amt = round($target_amt - $old_amt, 2);
                $delta_pkg = $new_pkg - $old_pkg;

                if (abs($delta_qty) >= 0.01) {
                    if ($delta_qty > 0) {
                        $this->Storemodel->update_stock(
                            "ADD",
                            "Incoming RM QC " . $hdr['rm_qc_no'] . " (Inv " . $hdr['invoice_no'] . ")",
                            array($pid, $lot_heat, $gid, $delta_qty, max(0, $delta_amt), max(0, $delta_pkg), 0)
                        );
                    } else {
                        $this->Storemodel->update_stock(
                            "SUB",
                            "RM QC Edit / Reject Reversal " . $hdr['rm_qc_no'],
                            array($pid, $lot_heat, $gid, abs($delta_qty), abs($delta_amt), max(0, -$delta_pkg), 0)
                        );
                    }
                } elseif ($delta_pkg !== 0) {
                    $this->Storemodel->update_stock(
                        $delta_pkg > 0 ? "ADD" : "SUB",
                        "RM QC Coil Count Edit " . $hdr['rm_qc_no'],
                        array($pid, $lot_heat, $gid, 0, 0, abs($delta_pkg), 0)
                    );
                }
            }
        }

        // Determine overall batch status
        $tot = count($coils);
        if ($tot > 0 && $r_cnt === $tot) $ov = 'Reject';
        elseif ($d_cnt > 0 && $r_cnt === 0) $ov = 'Deviation';
        elseif ($r_cnt > 0 && ($p_cnt > 0 || $d_cnt > 0)) $ov = 'Partial';
        else $ov = 'Pass';

        $this->db->where('id', $rm_qc_id)->update('qc_rm_inspection', array(
            'total_coils'      => $tot,
            'pass_coils'       => $p_cnt,
            'pass_qty'         => round($p_qty, 2),
            'deviation_coils'  => $d_cnt,
            'deviation_qty'    => round($d_qty, 2),
            'reject_coils'     => $r_cnt,
            'reject_qty'       => round($r_qty, 2),
            'posted_store_qty' => $target_qty,
            'posted_store_amt' => $target_amt,
            'overall_status'   => $ov,
        ));
        return true;
    }

    public function get_rm_qc_list($filters = array())
    {
        $where = array("Q.status = 'Active'");
        $params = array();
        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            $where[] = "Q.inspection_date BETWEEN ? AND ?";
            $params[] = $filters['from_date'];
            $params[] = $filters['to_date'];
        }
        if (!empty($filters['supplier_id'])) {
            $where[] = "Q.supplier_id = ?";
            $params[] = intval($filters['supplier_id']);
        }
        if (!empty($filters['product_id'])) {
            $where[] = "Q.product_id = ?";
            $params[] = intval($filters['product_id']);
        }
        if (!empty($filters['decision'])) {
            $dec = $filters['decision'];
            if ($dec === 'Deviation') {
                $where[] = "Q.deviation_coils > 0";
            } elseif ($dec === 'Reject') {
                $where[] = "Q.reject_coils > 0";
            } elseif ($dec === 'Pass') {
                $where[] = "Q.overall_status = 'Pass'";
            }
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(Q.rm_qc_no LIKE ? OR Q.invoice_no LIKE ? OR Q.tc_no LIKE ? OR Q.heat_no LIKE ? OR S.name LIKE ? OR P.name LIKE ?)";
            for ($k = 0; $k < 6; $k++) $params[] = $like;
        }
        $wsql = implode(' AND ', $where);
        $batches = $this->db->query("
            SELECT Q.*, COALESCE(S.name,'Supplier') AS supplier_name, S.con_mob1 AS supplier_mob,
                   COALESCE(P.name, CONCAT('RM #', Q.product_id)) AS product_name,
                   COALESCE(G.name, '') AS grade_name
            FROM qc_rm_inspection Q
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            LEFT JOIN product P ON P.product_id = Q.product_id
            LEFT JOIN product_grade G ON G.id = Q.grade_id
            WHERE $wsql
            ORDER BY Q.inspection_date DESC, Q.id DESC
        ", $params)->result_array();

        $coils_by_batch = array();
        if (!empty($batches)) {
            $ids = array();
            foreach ($batches as $b) $ids[] = intval($b['id']);
            $crows = $this->db->query("SELECT * FROM qc_rm_inspection_coils WHERE rm_qc_id IN (" . implode(',', $ids) . ") ORDER BY id ASC")->result_array();
            foreach ($crows as $cr) {
                $rid = intval($cr['rm_qc_id']);
                if (!isset($coils_by_batch[$rid])) $coils_by_batch[$rid] = array();
                $coils_by_batch[$rid][] = $cr;
            }
        }

        $sum = array('batches'=>count($batches),'pass_qty'=>0.0,'dev_qty'=>0.0,'rej_qty'=>0.0,'store_qty'=>0.0,'dev_coils'=>0,'rej_coils'=>0,'incomplete_batches'=>0);
        foreach ($batches as &$b) {
            $b['coils'] = isset($coils_by_batch[intval($b['id'])]) ? $coils_by_batch[intval($b['id'])] : array();
            $is_ss = (strtoupper(trim((string)($b['material_type'] ?? 'GI'))) === 'SS');
            $b['missing_tc']        = (trim((string)($b['tc_no'] ?? '')) === '');
            $b['missing_heat']      = (trim((string)($b['heat_no'] ?? '')) === '');
            $b['missing_inspector'] = (trim((string)($b['inspector_name'] ?? '')) === '');
            $miss_chem_arr = array();
            if ($b['c_obs'] === null || $b['c_obs'] === '')   $miss_chem_arr[] = 'C';
            if ($b['mn_obs'] === null || $b['mn_obs'] === '') $miss_chem_arr[] = 'Mn';
            if ($b['si_obs'] === null || $b['si_obs'] === '') $miss_chem_arr[] = 'Si';
            if ($is_ss) {
                if ($b['cr_obs'] === null || $b['cr_obs'] === '') $miss_chem_arr[] = 'Cr';
                if ($b['ni_obs'] === null || $b['ni_obs'] === '') $miss_chem_arr[] = 'Ni';
            }
            $b['missing_chem_fields'] = $miss_chem_arr;
            $b['missing_chem']        = !empty($miss_chem_arr);

            $m_dia = 0; $m_bl = 0; $m_tor = 0; $m_zn = 0;
            foreach ($b['coils'] as &$cl) {
                $cl['missing_dia']     = (floatval($cl['obs_dia'] ?? 0) <= 0);
                $cl['missing_bl_uts']  = (floatval($cl['breaking_load_kgf'] ?? 0) <= 0 && floatval($cl['uts_kgf_mm2'] ?? 0) <= 0);
                $cl['missing_torsion'] = (intval($cl['torsion_turns'] ?? 0) <= 0);
                $cl['missing_zinc']    = (!$is_ss && floatval($cl['zinc_coating'] ?? 0) <= 0);
                if ($cl['missing_dia'])     $m_dia++;
                if ($cl['missing_bl_uts'])  $m_bl++;
                if ($cl['missing_torsion']) $m_tor++;
                if ($cl['missing_zinc'])    $m_zn++;
            }
            unset($cl);
            $b['coils_missing_dia']     = $m_dia;
            $b['coils_missing_bl']      = $m_bl;
            $b['coils_missing_torsion'] = $m_tor;
            $b['coils_missing_zinc']    = $m_zn;
            $b['is_incomplete'] = ($b['missing_tc'] || $b['missing_heat'] || $b['missing_inspector'] || $b['missing_chem'] || $m_dia > 0 || $m_bl > 0);
            if ($b['is_incomplete']) $sum['incomplete_batches']++;

            $sum['pass_qty']  += floatval($b['pass_qty']);
            $sum['dev_qty']   += floatval($b['deviation_qty']);
            $sum['rej_qty']   += floatval($b['reject_qty']);
            $sum['store_qty'] += floatval($b['posted_store_qty']);
            $sum['dev_coils'] += intval($b['deviation_coils']);
            $sum['rej_coils'] += intval($b['reject_coils']);
        }
        unset($b);
        return array('batches' => $batches, 'summary' => $sum);
    }

    public function get_rejected_rm_list($filters = array())
    {
        $where = array("Q.status = 'Active'", "C.qc_decision = 'Reject'");
        $params = array();
        if (!empty($filters['supplier_id'])) {
            $where[] = "Q.supplier_id = ?";
            $params[] = intval($filters['supplier_id']);
        }
        if (!empty($filters['return_status']) && $filters['return_status'] !== 'All') {
            $where[] = "C.return_status = ?";
            $params[] = $filters['return_status'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(Q.rm_qc_no LIKE ? OR Q.invoice_no LIKE ? OR C.coil_no LIKE ? OR C.heat_no LIKE ? OR S.name LIKE ? OR P.name LIKE ? OR C.reject_reason LIKE ?)";
            for ($k = 0; $k < 7; $k++) $params[] = $like;
        }
        $wsql = implode(' AND ', $where);
        $rows = $this->db->query("
            SELECT C.*, Q.rm_qc_no, Q.invoice_id, Q.invoice_details_id, Q.supplier_id, Q.po_id,
                   Q.invoice_no, Q.invoice_date, Q.inspection_date, Q.tc_no, Q.material_type, Q.unit_rate,
                   COALESCE(S.name,'Supplier') AS supplier_name, S.con_mob1 AS supplier_mob, S.email AS supplier_email,
                   COALESCE(P.name, CONCAT('RM #', Q.product_id)) AS product_name,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(D.itemcgst, 0) AS inv_cgst_per,
                   COALESCE(D.itemsgst, 0) AS inv_sgst_per,
                   COALESCE(D.itemigst, 0) AS inv_igst_per,
                   COALESCE(D.poid, 0) AS inv_poid,
                   COALESCE(I.grandtotal, 0) AS inv_grandtotal,
                   COALESCE(I.status, 'Active') AS inv_status,
                   COALESCE(VN.voucher_no, '') AS dn_voucher_no,
                   COALESCE(VR.voucher_no, '') AS refund_voucher_no
            FROM qc_rm_inspection_coils C
            INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
            LEFT JOIN supplier S ON S.id = Q.supplier_id
            LEFT JOIN product P ON P.product_id = Q.product_id
            LEFT JOIN product_grade G ON G.id = Q.grade_id
            LEFT JOIN product_invoice_entry I ON I.product_invoice_entry_id = Q.invoice_id
            LEFT JOIN product_invoice_entry_details D ON D.details_id = Q.invoice_details_id
            LEFT JOIN acc_vouchers VN ON VN.id = C.debit_note_voucher_id
            LEFT JOIN acc_vouchers VR ON VR.id = C.supplier_refund_voucher_id
            WHERE $wsql
            ORDER BY FIELD(C.return_status, 'Pending Return', 'In Transit', 'None', 'Returned'), Q.inspection_date DESC, C.id DESC
        ", $params)->result_array();

        // Attach live supplier ledger payable balance so UI knows Unpaid vs Paid immediately
        if (!empty($rows)) {
            $this->load->model('account/Account_model', 'Acc');
            $sup_cache = array();
            foreach ($rows as &$r) {
                $sid = intval($r['supplier_id']);
                if (!isset($sup_cache[$sid])) {
                    $sup_cache[$sid] = $this->Acc->get_supplier_ledger_balance($sid);
                }
                $r['supplier_payable'] = $sup_cache[$sid]['payable'];
                $gst_per = floatval($r['return_gst_per']) > 0
                    ? floatval($r['return_gst_per'])
                    : (floatval($r['inv_igst_per']) > 0 ? floatval($r['inv_igst_per']) : (floatval($r['inv_cgst_per']) + floatval($r['inv_sgst_per'])));
                $taxable = floatval($r['return_taxable_amt']) > 0 ? floatval($r['return_taxable_amt']) : round(floatval($r['coil_weight']) * floatval($r['unit_rate']), 2);
                $gst_amt = floatval($r['return_gst_amt']) > 0 ? floatval($r['return_gst_amt']) : round($taxable * ($gst_per / 100), 2);
                $r['calc_taxable'] = $taxable;
                $r['calc_gst_per'] = $gst_per;
                $r['calc_gst_amt'] = $gst_amt;
                $r['calc_total']   = floatval($r['return_total_amt']) > 0 ? floatval($r['return_total_amt']) : round($taxable + $gst_amt, 2);
            }
            unset($r);
        }
        return $rows;
    }



















    //get get_sepc1_data_with_id
    public function get_test1_data_with_id($id)
    {
        $sql = "SELECT A.*,G.name as grade_name,M.name as mname,D.name as dname
                FROM qc_test1 as A 
                LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                LEFT JOIN product_grade G ON G.id=B.product_grade
                LEFT JOIN machine_list as M ON B.mc_no = M.mc_id  
                LEFT JOIN department as D ON B.dept = D.department_id
               
                where A.id = '$id'
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close


  
       //test1 search 
        public function get_all_test1_with_search($search)
        {
           $sql = " SELECT 
                    A.id,A.baseCoilId2,A.issue_to_despatch,A.stock_in_id,A.despatch_to_party,A.stock_out_id,
                    A.qc_log_test_id,A.coil_no,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.torsion_test,A.bend_test,A.ra_per,A.scratch_brigitness,A.remarks,
                    B.product_grade,
                    B.entry_date,B.shift,B.base_size,B.batch_no,B.operator1,B.finish_size as main_finish_size,
                    G.name as grade_name,M.name as mname,D.name as dname,
                    PC.heat_no as baseHeatNo,PC.coil_no as baseCoilNo, PC.breaking_load as baseBl, PC.bl_category as base_bl_category, PC.bl_color as base_bl_color,
                    PG.name as finish_stock_grade_name
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN product_grade G ON G.id=B.product_grade
                    LEFT JOIN machine_list as M ON B.mc_no = M.mc_id  
                    LEFT JOIN department as D ON B.dept = D.department_id
                    LEFT JOIN product_invoice_row_qc_test_coilswise as PC ON PC.coil_test_d = A.baseCoilId
                    LEFT JOIN stock_inout as S ON S.stock_inout_id = A.stock_in_id
                    LEFT JOIN product_grade PG ON PG.id=S.grade_id
                    WHERE 1=1  $search 
                ";
            $query = $this->db->query($sql);
            return $query->result_array();
        } //function close
    
        public function getAllWdCoilsList_from_size_dia_grade($size,$dia,$grade)
        {
            $size = number_format((float) $size, 3);
            $where = "  and issue_to_despatch < 1 and  B.finish_size='$size' and  B.coil_dia='$dia' and  B.product_grade='$grade'  ORDER by B.entry_date,B.dept,B.mc_no,A.coil_no ";
            $coilList = $this->Qcmodel->get_all_test1_with_search($where);
            if(!empty($coilList)){
                //print table
                $this->Qcmodel->getAllWdCoilsList_print_table($coilList);
            }//if(!empty($product_data)){
        } //function close
    
        public function getAllWdCoilsList_from_id($stockInId)
        {
            $where = " and stock_in_id = '$stockInId'  ORDER by B.entry_date,B.dept,B.mc_no,A.coil_no ";
            $coilList = $this->Qcmodel->get_all_test1_with_search($where);
            if(!empty($coilList)){
                //print table
                $this->Qcmodel->getAllWdCoilsList_print_table($coilList);
            }//if(!empty($product_data)){
        } //function close


         public function test_coil_print_table($data)
        {
            ?>
    					<table border="1" width="100%" style="font-size: 13px;;">
    						<tr>
    							<th>Sno</th>
    							<th>Coil No</th>
                                <th>Base Size</th>
                                <th>Finish Size</th>
                                <th>BL</th>
    							<th>UTS</th>
    							<th>TT</th>
    							<th>BT</th>
    							<th>Ra %</th>
    							<th>Scratch</th>
    							<th>Remarks</th>
    
                                <th>Heat No</th>
                                <th>Base Coil No</th>
                                <th>Base BL</th>
                                <th>BL Category</th>
                                <th>Shift</th>
    							<th>Machine</th>
    							<th>Grade</th>
    						</tr>
    						<?php 
    							$i=1;
    							foreach($data as $r){
    								if(isset($r['entry_date']) && $r['entry_date'] != '0000-00-00'){$entry_date=$this->Base->change_date_dmy($r['entry_date']);}else{$entry_date='';}
    								?>
    									<tr  >
    										<td><?php echo $i;?></td>
    										<td class="coilno"><?php echo $r['coil_no'];?></td>
                                            <td><?php echo $r['base_size'];?></td>
                                            <td><?php echo $r['finish_size_test'];?></td>
    										<td><?php echo $r['breaking_load'];?></td>
    										<td><?php echo $r['uts'];?></td>
    										<td><?php echo $r['torsion_test'];?></td>
    										<td><?php echo $r['bend_test'];?></td>
    										<td><?php echo $r['ra_per'];?></td>
    										<td><?php echo $r['scratch_brigitness'];?></td>
    										<td><?php echo $r['remarks'];?></td>
    
                                            <td><?php echo $r['baseHeatNo'];?></td>
                                            <td><?php echo $r['baseCoilNo'];?></td>
                                            <td style="color:<?php echo $r['base_bl_color'];?>" ><?php echo $r['baseBl'];?></td>
                                            <td style="color:<?php echo $r['base_bl_color'];?>" >  <?php echo $r['base_bl_category'];?></td>
                                            <td><?php echo $r['shift'];?></td>
    										<td><?php echo $r['mname'];?></td>
    										
    										
    										<td><?php echo $r['finish_stock_grade_name'];//grade_name?></td>
    									</tr>
    								<?php
    								$i++;
    							}
    						?>
    					</table>
    					<?php
        } //function close
    
        public function getAllWdCoilsList_print_table($coilList)
        {
            ?>
    						<table border="1" width="100%">
    						<tr>
    							<th>Sno</th>
    							<th>Choose Pickile Coil's</th>
    							<th>Production Date</th>
    							<th>Shift</th>
    							<th>Machine</th>
    							<th>Base Size</th>
    							<th>Finish Size</th>
                                <th>Grade</th>
    							<th>Coil No</th>
                                <th>BL</th>
    							<th>UTS</th>
    							<th>TT</th>
    							<th>BT</th>
    							<th>Ra %</th>
    							<th>Scratch</th>
    							<th>Remarks</th>
    
                                <th>Heat No</th>
                                <th>Base Coil No</th>
                                <th>Base BL</th>
                                <th>BL Category</th>
    						</tr>
    						<?php 
    							$i=1;
    							foreach($coilList as $r){
    								if(isset($r['entry_date']) && $r['entry_date'] != '0000-00-00'){$entry_date=$this->Base->change_date_dmy($r['entry_date']);}else{$entry_date='';}
    								?>
    									<tr  >
    										<td><?php echo $i;?></td>
    										<td> <input type="checkbox" <?php if($r['issue_to_despatch'] == 1){echo "checked";}?>  name='coilId' value="<?php echo $r['id'];?>"> </td>
    										<td><?php echo $entry_date;?></td>
    										<td><?php echo $r['shift'];?></td>
    										<td><?php echo $r['mname'];?></td>
    										<td><?php echo $r['base_size'];?></td>
    										<td><?php echo $r['finish_size_test'];?></td>
    										<td><?php echo $r['finish_stock_grade_name'];//grade_name?></td>
                                            <td><?php echo $r['coil_no'];?></td>
    										<td><?php echo $r['breaking_load'];?></td>
    										<td><?php echo $r['uts'];?></td>
    										<td><?php echo $r['torsion_test'];?></td>
    										<td><?php echo $r['bend_test'];?></td>
    										<td><?php echo $r['ra_per'];?></td>
    										<td><?php echo $r['scratch_brigitness'];?></td>
    										<td><?php echo $r['remarks'];?></td>
    
                                            <td><?php echo $r['baseHeatNo'];?></td>
                                            <td><?php echo $r['baseCoilNo'];?></td>
                                            <td style="color:<?php echo $r['base_bl_color'];?>" ><?php echo $r['baseBl'];?></td>
                                            <td style="color:<?php echo $r['base_bl_color'];?>" >  <?php echo $r['base_bl_category'];?></td>
    									</tr>
    								<?php
    								$i++;
    							}
    						?>
    					</table>
    					<?php
        } //function close


    public function getAllWdCoilsList_from_base_rodid($baseRodId)
    {
        $where = " and A.baseCoilId = '$baseRodId'  ORDER by B.entry_date,B.dept,B.mc_no,A.coil_no ";
        $coilList = $this->Qcmodel->get_all_test1_with_search($where);
        if(!empty($coilList)){
            //print table
            $this->Qcmodel->getAllWdCoilsList_print_table2($coilList);
        }//if(!empty($product_data)){
    } //function close

    public function getAllWdCoilsList_from_base_rodid_onlycount($baseRodId)
    {
        $sql = " SELECT 
                    count(A.id) as total_coils
                    FROM qc_test1 as A 
                    WHERE  A.baseCoilId = '$baseRodId'
                ";
        $query = $this->db->query($sql);
        $coilList =  $query->result_array();
        //print_r($coilList);

        $count = 0;
        if(!empty($coilList)){
            //print table
            $count = $coilList[0]['total_coils'];
        }//if(!empty($product_data)){
        return $count;
    } //function close


    public function getAllWdCoilsList_print_table2($coilList)
    {
            $total_coil = array();
            ?>
    						<h4>
                                <?php 
                                    if(!empty($coilList)){
                                        echo "Rod No:".$coilList[0]['baseCoilNo'];
                                        echo ", ";
                                        echo "Heat No:".$coilList[0]['baseHeatNo'];
                                        echo ", ";
                                        echo "Size:".$coilList[0]['base_size'];
                                    }
                                ?>
                            </h4>
                            <table border="1" width="100%">
    						<tr>
    							<th>Sno</th>
    							<th>Production Date</th>
    							<th>Shift</th>
    							<th>Machine</th>
    							<th>Base Size</th>
    							<th>Finish Size</th>
                                <th>Actual Size</th>
                                <th>Grade</th>
    							<th>Coil No</th>
                                <th>BL</th>
    							<th>UTS</th>
    							<th>TT</th>
    							<th>BT</th>
    							<th>Ra %</th>
    							<th>Scratch</th>
    							<th>Remarks</th>
                            </tr>
    						<?php 
    							$i=1;
    							foreach($coilList as $r){
    								if(isset($r['entry_date']) && $r['entry_date'] != '0000-00-00'){$entry_date=$this->Base->change_date_dmy($r['entry_date']);}else{$entry_date='';}
    								?>
    									<tr  >
    										<td><?php echo $i;?></td>
    										<td><?php echo $entry_date;?></td>
    										<td><?php echo $r['shift'];?></td>
    										<td><?php echo $r['mname'];?></td>
                                            <td><?php echo $r['base_size'];?></td>
    										<td><?php echo $r['main_finish_size'];?></td>
                                            <td><?php echo $r['finish_size_test'];?></td>
    										<td><?php echo $r['finish_stock_grade_name'];//grade_name?></td>
                                            <td><?php echo $total_coil[] = $r['coil_no'];?></td>
    										<td><?php echo $r['breaking_load'];?></td>
    										<td><?php echo $r['uts'];?></td>
    										<td><?php echo $r['torsion_test'];?></td>
    										<td><?php echo $r['bend_test'];?></td>
    										<td><?php echo $r['ra_per'];?></td>
    										<td><?php echo $r['scratch_brigitness'];?></td>
    										<td><?php echo $r['remarks'];?></td>
                                        </tr>
    								<?php
    								$i++;
    							}
    						?>
                            
    					</table>
    					<?php
        } //function close


    //get get_test1_data_with_logid
    public function get_test1_data_with_logid($qc_log_test_id)
    {
        $sql = "SELECT * FROM qc_test1  where qc_log_test_id = '$qc_log_test_id' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close
















    //get long_test_add_with_id
    public function get_log_test_data_with_id($id)
    {
        $sql = "SELECT A.*,G.name as grade_name,M.name as mname,D.name as dname,T.name as ptname
                FROM qc_log_test as A 
                LEFT JOIN product_grade G ON G.id=A.product_grade
                LEFT JOIN machine_list as M ON A.mc_no = M.mc_id  
                LEFT JOIN department as D ON M.dept = D.department_id
                LEFT JOIN product_type as T ON T.id = A.product_type
                
                where A.id = '$id'
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    //log search 
    public function get_all_log_test_with_search($search)
    {
        $sql = " SELECT A.*,G.name as grade_name,M.name as mname, M.order_list,D.name as dname,T.name as ptname,C.name as cname
                FROM qc_log_test as A 
                LEFT JOIN product_grade G ON G.id=A.product_grade
                LEFT JOIN machine_list as M ON A.mc_no = M.mc_id  
                LEFT JOIN department as D ON M.dept = D.department_id
                LEFT JOIN product_type as T ON T.id = A.product_type
                LEFT JOIN customer as C ON C.id = A.customer_id
                WHERE 1=1  $search 
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close











    //TC
    //qc tc spec form qc.js page 
    public function get_tc_spec_data($product_type, $size)
    {

        $sql = "SELECT * FROM qc_chemical_mech_properties  where product_type = '$product_type' and size = '$size'   ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close



    //get long_test_add_with_id
    public function get_tc_data_with_id($id)
    {
        $sql = "SELECT A.*,C.name as cname,T.name as tname
                FROM qc_tc as A 
                LEFT JOIN customer C ON C.id=A.customer_id
                LEFT JOIN product_type as T ON T.id = A.product_type
                where A.tc_id = '$id'
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    //get long_test_add_with_id
    public function get_tc_spec_data_with_tc_id($id)
    {
        $sql = "SELECT A.*
                FROM qc_tc_spec as A 
                
                where A.tc_id = '$id' ORDER BY qc_tc_spec  ASC
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close


    //log search 
    public function get_all_tc_with_search($search)
    {
        if (!$this->db->table_exists('qc_tc')) {
            return array();
        }
        $sql = " SELECT A.*,C.name as cname,T.name as tname
                FROM qc_tc as A 
                
                LEFT JOIN customer as C ON C.id = A.customer_id
                LEFT JOIN product_type as T ON T.id = A.product_type
                WHERE 1=1  $search 
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close







    //Pickling Test
    //get pickling_test_add_with_id
    public function get_pickling_test_data_with_id($id)
    {
        $sql = "SELECT * FROM qc_pickling_test as A  where A.id = '$id' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close


    //log search 
    public function get_pickling_test_with_search($search)
    {
        $sql = " SELECT * FROM qc_pickling_test as A   WHERE 1=1  $search   ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close


    //pickling production / pickel rod data with id
    public function get_pickle_rod_data_with_id($id)
    {
        $sql = "SELECT * FROM pickling_production as A  where A.id = '$id' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    public function get_pickle_rod_data_with_rod_id($coil_test_d)
    {
        $sql = "SELECT * FROM pickling_production as A  where A.coil_test_d = '$coil_test_d' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

     //furnace_production search 
    public function get_all_pickling_production_with_search($search)
    {
        $sql = " SELECT A.*, P.coil_no,P.heat_no,P.finish_size,P.breaking_load,P.bl_category,P.invoice_deatils_id,
                            P.bl_color,P.uts,P.torsion_test,P.bend_test,P.ra_per,P.rdarea,
                    L.name as lotname,G.name as gname
                FROM pickling_production as A 
                LEFT JOIN product_invoice_row_qc_test_coilswise as P ON P.coil_test_d = A.coil_test_d
                LEFT JOIN product_invoice_row_qc_test as B ON P.invoice_deatils_id = B.invoice_deatils_id
                 LEFT JOIN product_grade as G ON G.id = B.product_grade
                LEFT JOIN product_lotno as L ON L.id = A.lotno
                WHERE 1=1  $search  
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close





    //furnace_production
    public function get_furnace_data_with_id($id)
    {
        $sql = "SELECT A.*, G.name as gname
                FROM furnace_production as A 
                LEFT JOIN product_grade G ON G.id=A.product_grade WHERE A.id = '$id' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    public function get_furnace_data_with_rod_id($coil_test_d)
    {
        $sql = "SELECT A.*,B.coil_no as wdcoilno
                    FROM furnace_production as A  
                    LEFT JOIN qc_test1 B ON B.id=A.wd_coll_no
                    WHERE A.wd_coll_no = '$coil_test_d' 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    public function get_furnace_lotno_with_size_date($fsize,$search_date1,$search_date2)
    {
        $sql = "SELECT A.lotno 
                    FROM furnace_production  
                    WHERE  actual_size = '$fsize' and entry_date between ',$search_date1' and ',$search_date2' 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close

    //furnace_production search 
    public function get_all_furnace_with_search($search)
    {
        $sql = " SELECT A.*, G.name as gname
                FROM furnace_production as A 
                LEFT JOIN product_grade G ON G.id=A.product_grade
                WHERE 1=1  $search  
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close



    //lotno or id 
    public function get_all_lotno_with_coil_from_fur($size,$grade)
	{
        $size = number_format((float) $size, 3);
        $sql = " SELECT A.id,A.new_coil_no,A.lotno,L.name as lotname
                    FROM furnace_production as A 
                    LEFT JOIN product_lotno as L ON L.id = A.lotno
                    -- LEFT JOIN qc_log_test B ON B.lotno=A.lotno
                    WHERE A.actual_size = '$size' and A.product_grade='$grade' and L.hide_in_qc_test <1 and L.status='Active'
                    -- and B.lotno_hide <1
                    ORDER by A.new_coil_no,A.lotno
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

   








    /*
    public function get_all_lotno()
	{
        $sql = " SELECT A.id,A.lotno FROM pickling_production as A 
                    WHERE A.lotno !='' and A.lotno_hide <1
                    ORDER by A.lotno
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close
    */

   


    //get lotno from finish coil
    public function get_wet_mini_prod_lotno_from_size($fsize,$fdate,$tdate)
	{
        $size = number_format((float) $fsize, 3);
        $sql = " SELECT 
                    A.id,A.coil_no,B.base_size,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId2,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                    M.name as mc_name,B.product_type,
                    F.id as fid,F.actual_size,F.lotno as lotno,F.new_coil_no,F.finish_size as fur_finish_size, F.bl,F.uts as futs,F.zinc,F.ra,F.temp,
                    F.entry_date as fentry_date,
                    G.name as gname, T.name as tname,L.name as lotname
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    LEFT JOIN furnace_production F ON F.id=A.lotno
                    LEFT JOIN product_grade G ON G.id=B.product_grade
                    LEFT JOIN product_type as T ON T.id = B.product_type
                    LEFT JOIN product_lotno as L ON L.id = F.lotno
                    WHERE   B.finish_size='$size'  and B.entry_date BETWEEN '$fdate' and '$tdate' 
                    ORDER by F.lotno,A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_wet_mini_prod_lotno_from_id($qc_test1_id)
	{
         $sql = " SELECT 
                     A.id,A.coil_no,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId2,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                    M.name as mc_name,B.product_type,
                    F.id as fid,F.actual_size,F.lotno as lotno,F.new_coil_no,F.finish_size as fur_finish_size, F.bl,F.uts as futs,F.zinc,F.ra,F.temp,
                    F.entry_date as fentry_date,
                    G.name as gname, T.name as tname,L.name as lotname
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    LEFT JOIN furnace_production F ON F.id=A.lotno
                    LEFT JOIN product_grade G ON G.id=B.product_grade
                    LEFT JOIN product_type as T ON T.id = B.product_type
                    LEFT JOIN product_lotno as L ON L.id = F.lotno
                    WHERE   A.id='$qc_test1_id'
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_baseCoilId_from_lotno($lotno,$finish_size)
	{
        $sql = " SELECT 
                    A.id,A.coil_no,B.base_size,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                     M.name as mc_name,B.product_type
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    LEFT JOIN pickling_production as P ON P.coil_test_d = A.baseCoilId
                    WHERE   P.lotno='$lotno' and B.finish_size='$finish_size'
                    ORDER by A.baseCoilId,A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_baseCoilId_from_finishSize($finish_size,$fdate,$tdate)
	{
        $sql = " SELECT 
                    A.id,A.coil_no,B.base_size,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                     M.name as mc_name,B.product_type
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    LEFT JOIN pickling_production as P ON P.coil_test_d = A.baseCoilId
                    WHERE   B.finish_size='$finish_size' and B.entry_date BETWEEN '$fdate' and '$tdate'  
                    ORDER by A.baseCoilId,A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    
    //get rod_wire Base
    public function get_baseCoilId_from_size($fsize,$fdate,$tdate)
	{
        $size = number_format((float) $fsize, 3);
        $sql = " SELECT 
                    A.id,A.coil_no,B.base_size,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                     M.name as mc_name,B.product_type
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    WHERE   B.finish_size='$size' and A.baseCoilId > 0 and B.entry_date BETWEEN '$fdate' and '$tdate' 
                    ORDER by A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_baseCoilId_from_size_wihout_rod($fsize,$fdate,$tdate)
	{
        $size = number_format((float) $fsize, 3);
        $sql = " SELECT 
                    A.id,A.coil_no,B.base_size,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                     M.name as mc_name,B.product_type
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    WHERE   B.finish_size='$size' and B.entry_date BETWEEN '$fdate' and '$tdate' 
                    ORDER by A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close
    
    public function get_baseCoilId_from_id($qc_test1_id)
	{
        $sql = " SELECT 
                    A.id,A.coil_no,A.finish_size as finish_size_test, A.breaking_load,A.uts,A.baseCoilId,
                    A.scratch_brigitness,A.ra_per,A.bend_test,A.torsion_test,B.entry_date,B.product_grade,B.finish_size as original_size,
                     M.name as mc_name,B.product_type
                    FROM qc_test1 as A 
                    LEFT JOIN qc_log_test B ON B.id=A.qc_log_test_id
                    LEFT JOIN machine_list M ON M.mc_id=B.mc_no
                    WHERE   A.id = '$qc_test1_id'
                    ORDER by A.coil_no
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close




    
    //get Red / ROD data
    public function get_baseCoilID_from_finishid_html_table($rod)
	{
      
        ?>
            <table class="table table-sm table-bordered">
                <tr style="background-color:aliceblue;">
                    <th>Sno.</th>
                    <th>Rod Id</th>
                    <th>Rod No</th>
                    <th>Date </th>
                    <th>Size</th>
                    <th>Grade</th>
                    <th>Heat</th>
                    <th>Lotno</th>
                    
                    <th>UTS</th>
                    <th>Min-Max B.L</th>
                    <th>B.L.</th>
                    <th>B.L Category Range</th>
                    <th>Torsion</th>
                    <th>Bend</th>
                    <th>Ra %</th>
                    <th>RD (mm)</th>
                    
                    
                    <th>Washing</th>
                    <th>HCL</th>
                    <th>Washing</th>
                    <th>PHOS Time</th>
                    <th>PHOS Temp.</th>
                    <th>Borax Time</th>
                    <th>Borax Temp</th>
                    <th>Total Time</th>
                </tr>
                <?php   $i=1;
                 foreach($rod as $r){
                        $rodData = $this->Pomodel->get_all_heatno_colino_from_coil_id($r);
                        $pickle_rod = $this->Qcmodel->get_pickle_rod_data_with_rod_id($r);
                        if(!empty($pickle_rod)){
                             if(!empty($pickle_rod[0]['washing_time1']) and $pickle_rod[0]['washing_time1'] != "0000-00-00 00:00:00"){ $washing_time1 = $this->Base->change_date_dmy_hisa($pickle_rod[0]['washing_time1']);}else{$washing_time1 = ""; }
                            if(!empty($pickle_rod[0]['hcl_in']) and $pickle_rod[0]['hcl_in'] != "0000-00-00 00:00:00"){ $hcl_in = $this->Base->change_datetime_hi($pickle_rod[0]['hcl_in']);}else{$hcl_in = ""; }
                            if(!empty($pickle_rod[0]['hcl_out']) and $pickle_rod[0]['hcl_out'] != "0000-00-00 00:00:00"){ $hcl_out = $this->Base->change_datetime_hi($pickle_rod[0]['hcl_out']);}else{$hcl_out = ""; }

                            if(!empty($pickle_rod[0]['washing_time2']) and $pickle_rod[0]['washing_time2'] != "0000-00-00 00:00:00"){ $washing_time2 = $this->Base->change_datetime_hi($pickle_rod[0]['washing_time2']);}else{$washing_time2 = ""; }
                            if(!empty($pickle_rod[0]['phos_in']) and $pickle_rod[0]['phos_in'] != "0000-00-00 00:00:00"){ $phos_in = $this->Base->change_datetime_hi($pickle_rod[0]['phos_in']);}else{$phos_in = ""; }
                            if(!empty($pickle_rod[0]['phos_out']) and $pickle_rod[0]['phos_out'] != "0000-00-00 00:00:00"){ $phos_out = $this->Base->change_datetime_hi($pickle_rod[0]['phos_out']);}else{$phos_out = ""; }
                            if(!empty($pickle_rod[0]['borax_in']) and $pickle_rod[0]['borax_in'] != "0000-00-00 00:00:00"){ $borax_in = $this->Base->change_datetime_hi($pickle_rod[0]['borax_in']);}else{$borax_in = ""; }
                            if(!empty($pickle_rod[0]['borax_out']) and $pickle_rod[0]['borax_out'] != "0000-00-00 00:00:00"){ $borax_out = $this->Base->change_datetime_hi($pickle_rod[0]['borax_out']);}else{$borax_out = ""; }
                        }
                        if(!empty($rodData)){
                            ?>
                            <tr>
                                <td><?php echo $i;?></td>
                                <td class="rodList" id="<?php echo $rodData[0]['coil_test_d'];?>"><?php echo $rodData[0]['coil_test_d'];?></td>
                                <td><?php echo $rodData[0]['coil_no'];?></td>
                                <td><?php echo $this->Base->change_date_dmy($rodData[0]['qc_row_test_date']);?></td>
                                <td><?php echo $rodData[0]['finish_size'];?></td>
                                <td><?php echo $rodData[0]['gname'];?></td>
                                <td><?php echo $rodData[0]['heat_no'];?></td>
                                <td><?php echo $rodData[0]['lotname'];?></td>
                                
                                <td><?php echo $rodData[0]['uts'];?></td>
                                <td><?php echo $rodData[0]['min_bl'].'-'.$rodData[0]['max_bl'];?></td>
                                <td><?php echo $rodData[0]['breaking_load'];?></td>
                                <td>
                                    <span class="badge text-light" style="background-color:<?= $rodData[0]['bl_color']; ?>;">
                                        <?= $rodData[0]['bl_category']; ?>
                                    </span>
                                    <?php 
                                    $blres = $this->Base->get_breakingload_category($rodData[0]['min_bl'],$rodData[0]['max_bl'],0);
                                    if(!empty($blres)){
                                        echo $minMaxBL = $this->Base->get_breakingload_min_max($blres[2],$blres[3],$blres[4],$blres[5],$rodData[0]['bl_category']);
                                    }
                                    ?>
                                </td>
                                <td><?php echo $rodData[0]['torsion_test'];?></td>
                                <td><?php echo $rodData[0]['bend_test'];?></td>
                                <td><?php echo $rodData[0]['ra_per'];?></td>
                                <td><?php echo $rodData[0]['rdarea'];?></td>
                                
                                
                                
                                <td>
                                    <?php if(!empty($pickle_rod))echo $washing_time1;?><br> 
                                    Coil Rank: <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['rank'])) echo $pickle_rod[0]['rank']?></span>
                                </td>
                                <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            <?php echo $hcl_in;?>-<?php echo $hcl_out;?> <br> 
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['hcl_total_time'])) echo $pickle_rod[0]['hcl_total_time']?> min</span>
                                        <?php
                                    }?>
                                </td>
                               <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            <?php echo $washing_time2;?> <br> <span style="color:blueviolet">
                                            <?php if(!empty($pickle_rod[0]['washing2_total_time'])) echo $pickle_rod[0]['washing2_total_time']?> min</span>
                                        <?php
                                    }?>
                                </td>
                                <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            <?php echo $phos_in;?>-<?php echo $phos_out;?> <br> 
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['phos_total_time'])) echo $pickle_rod[0]['phos_total_time']?> min</span>
                                        <?php
                                    }?>
                                </td>
                                <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            Temp : <br>
                                            <?php if(!empty($pickle_rod[0]['phos_in_temp'])) echo $pickle_rod[0]['phos_in_temp']?>-<?php if(!empty($pickle_rod[0]['phos_out_temp'])) echo $pickle_rod[0]['phos_out_temp']?>
                                            <br> 
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['phos_temp_diff'])) echo $pickle_rod[0]['phos_temp_diff']?> °C</span>
                                        <?php
                                    }?>
                                </td>
                                 <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            <?php echo $borax_in;?>-<?php echo $borax_out;?> <br> 
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['borax_total_time'])) echo $pickle_rod[0]['borax_total_time']?> min</span>
                                        <?php
                                    }?>
                                </td>
                                <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                             Temp : <br>
                                            <?php if(!empty($pickle_rod[0]['borax_in_temp'])) echo $pickle_rod[0]['borax_in_temp']?>-<?php if(!empty($pickle_rod[0]['borax_out_temp'])) echo $pickle_rod[0]['borax_out_temp']?>
                                            <br> 
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['borax_temp_diff'])) echo $pickle_rod[0]['borax_temp_diff']?> °C</span>
                                        <?php
                                    }?>
                                </td>
                                <td>   
                                    <?php if(!empty($pickle_rod)){
                                        ?>
                                            <span style="color:blueviolet"><?php if(!empty($pickle_rod[0]['wash_to_borex_out_time'])) echo $pickle_rod[0]['wash_to_borex_out_time']?> min</span> 
                                        <?php
                                    }?>
                                </td>
                            </tr>
                            <?php	
                        }//rodData
                    $i++;
                }//foreach
                ?>
            </table>

           <script>
                (function() {
                const colors = [
                    '#FF6B6B', '#6BCB77', '#4D96FF', '#FFD93D', '#845EC2',
                    '#FF9671', '#00C9A7', '#F9F871', '#C34A36', '#2C73D2',
                    '#F67280', '#17B978', '#FF9F1C', '#3F72AF', '#D7263D'
                ];

                const usedIds = new Map();
                let colorIndex = 0;

                document.querySelectorAll('.rodList').forEach(el => {
                    const id = el.id;
                    if (!usedIds.has(id)) {
                    usedIds.set(id, colors[colorIndex % colors.length]);
                    colorIndex++;
                    }
                    const bgColor = usedIds.get(id);
                    el.style.backgroundColor = bgColor;
                    el.style.color = '#fff';
                });
                })();
            </script>


        <?php
    }//function close

    //Simi wire
    public function get_baseCoilID_from_finishid_table_data($baseCoil)
	{
        //print_r($baseCoil);
        ?>
            <table class="table table-sm table-bordered">
                <tr style="background-color:aliceblue;">
                    <th>Sno.</th>
                    <th>Coil no</th>
                    
                    <th>Date</th>
                    <th>Machine</th>
                    <th>B.Size</th>
                    <th>F.Size</th>
                   
                    
                    <th>Min-Max Size</th>
                    <th>Actual Size</th>
                    <th>Breaking Load</th>
                    
                    <th>Min-Max TS</th>
                    <th>UTS</th>
                    <th>TS Category</th>

                    <th>Torsion</th>
                    <th>Bend</th>
                    <th>Ra %</th>
                    <th>scratch</th>
                    <th>Rod ID</th>
                </tr>
                <?php   
                $i=1;
                foreach ($baseCoil as $b) {
                    $spec = $this->get_specification_1(0, $b['original_size'],$b['finish_size_test'],$b['uts']);
                    ?>
                        <tr>
                            <td><?php echo $i;?></td>
                            <td><?php echo $b['coil_no'];?></td>
                            <td><?php echo $this->Base->change_date_dmy($b['entry_date']);?></td>
                            <td><?php echo $b['mc_name'];?></td>
                            <td><?php echo $b['base_size'];?></td>
                            <td><?php echo $b['original_size'];?></td>
                            <td> <?php  if(!empty($spec)){ echo $spec['min_size'].'-'.$spec['max_size'];} ?></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['size_color'];} ?>"><?php echo $b['finish_size_test'];?></strong></td>
                            <td><?php echo $b['breaking_load'];?></td>
                            <td> <?php  if(!empty($spec)){ echo $spec['ts_min_ss1'].'-'.$spec['ts_max_ss1'];} ?></strong></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['ts1_color'];} ?>"><?php echo $b['uts'];?></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['ts1_color'];} ?>"><?php if(!empty($spec)){ echo $spec['ts1_category'];} ?></strong></td>
                            <td><?php echo $b['torsion_test'];?></td>
                            <td><?php echo $b['bend_test'];?></td>
                            <td><?php echo $b['ra_per'];?></td>
                            <td><?php echo $b['scratch_brigitness'];?></td>
                            <td class="rodList" id="<?php echo $b['baseCoilId'];?>"><?php echo $b['baseCoilId'];?></td>
                        </tr>
                    <?php
                    $i++;
                }
                ?>
            </table>
        <?php
    }//function close


    
    public function finish_coil_list($data)
    {
        if (empty($data)) {
            return "<p><i>No data available</i></p>";
        }
        ?>
            <table class="table table-bordered table-sm spaced-table">
                <thead>
                    <tr>
                        <td colspan="17" align="center" style="background-color:aliceblue; font-weight:bolder;">Finish</td>
                        <td colspan="12" align="center" style="background-color:antiquewhite; font-weight:bolder;">Furnace</td>
                    </tr>
                    <tr>
                        <th>#</th>
                        <th>F.Coil No</th>
                        <th>Date</th>
                        <th>Machine</th>
                        <th>Grade</th>
                        <th>Type</th>
                        <th>B.size</th>
                         <th>F.size</th>
                        <th>Min-Max Size</th>
                        <th>Size</th>
                        <th>B.L</th>
                       
                        <th>Min-Max TS</th>
                        <th>UTS</th>
                        <th>TS Category</th>

                        
                        
                        <th>Scratch</th>
                        <th>RA</th>
                        <th>Bend</th>
                        <th>TS</th>
                        <th>Lotno</th>
                        <th>Furnace Date</th> 
                        <th>Furnace Coil No</th>  


                       
                        <th>Min-Max Size</th>
                        <th>Size</th>
                        <th>Min-Max TS</th>
                        <th>UTS</th>
                        <th>TS Category</th>


                        <th>B.L.</th>
                        <th>Zinc</th>
                        <th>Ra %</th>
                        <th>Temp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $i = 1;
                    foreach ($data as $r) {
                        $spec1 = $this->get_specification_1(0, $r['original_size'],$r['finish_size_test'],$r['uts']);
                        $spec = $this->get_specification_1(1, $r['actual_size'],$r['fur_finish_size'],$r['futs']);
                        ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                           
                            <td><?php echo $r['coil_no']; ?></td>
                            <td><?php echo $this->Base->change_date_dmy($r['entry_date']);?></td>
                            <td><?php echo $r['mc_name']; ?></td>
                             <td><?php echo $r['gname']; ?></td>
                            <td><?php echo $r['tname']; ?></td>
                            <td><?php echo $r['base_size']; ?></td>
                             <td><?php echo $r['original_size']; ?></td>
                            

                            <td> <?php  if(!empty($spec1)){ echo $spec1['min_size'].'-'.$spec1['max_size'];} ?></td>
                            <td><strong class="<?php if(!empty($spec1)){ echo $spec1['size_color'];} ?>"><?php echo $r['finish_size_test'];?></strong></td>
                            <td><?php echo $r['breaking_load']; ?></td>
                            <td> <?php  if(!empty($spec1)){ echo $spec1['ts_min_ss1'].'-'.$spec1['ts_max_ss1'];} ?></strong></td>
                            <td><strong class="<?php if(!empty($spec1)){ echo $spec1['ts1_color'];} ?>"><?php echo $r['uts'];?></td>
                            <td><strong class="<?php if(!empty($spec1)){ echo $spec1['ts1_color'];} ?>"><?php if(!empty($spec1)){ echo $spec1['ts1_category'];} ?></strong></td>

                           
                            
                            <td><?php echo $r['scratch_brigitness']; ?></td>
                            <td><?php echo $r['ra_per']; ?></td>
                            <td><?php echo $r['bend_test']; ?></td>
                            <td><?php echo $r['torsion_test']; ?></td>
                            <td><?php echo $r['lotname']; ?></td>
                            <td><?php if(!empty($r['fentry_date']) and $r['fentry_date'] != '0000-00-00')echo $this->Base->change_date_dmy($r['fentry_date']);?></td>
                            <td><?php echo $r['new_coil_no'];?></td>


                           
                            <td> <?php  if(!empty($spec)){ echo $spec['min_size'].'-'.$spec['max_size'];} ?></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['size_color'];} ?>"><?php echo $r['fur_finish_size'];?></strong></td>
                            <td> <?php  if(!empty($spec)){ echo $spec['ts_min_ss1'].'-'.$spec['ts_max_ss1'];} ?></strong></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['ts1_color'];} ?>"><?php echo $r['futs'];?></td>
                            <td><strong class="<?php if(!empty($spec)){ echo $spec['ts1_color'];} ?>"><?php if(!empty($spec)){ echo $spec['ts1_category'];} ?></strong></td>



                            
                            <td><?php echo $r['bl'];?></td>
                            <td><?php echo $r['zinc'];?></td>
                            <td><?php echo $r['ra'];?></td>
                            <td><?php echo $r['temp'];?></td>
                        </tr>
                        <?php
                    }
                    ?>
                </tbody>
            </table>

        <?php
     
    }//function close



    

    // Get Semi-Wire Base Specification
    public function get_specification_1($product_type, $finsh_size, $size, $uts)
    {
        // Get data based on product type
        if ($product_type == 1) {
            $res3 = $this->Qcmodel->get_spec1_details_from_size_for_patt($finsh_size);
        } else {
            $res3 = $this->Qcmodel->get_spec1_details_from_size_for_non_patt($finsh_size);
        }
        $result = array();
        if (!empty($res3)) {
            
            $min_size = $res3[0]['min_size'];
            $max_size = $res3[0]['max_size'];

            $ts_min_ss1 = $res3[0]['ts_min_ss1'];
            $ts_max_ss1 = $res3[0]['ts_max_ss1'];
            $ts_min_ss2 = $res3[0]['ts_min_ss2'];
            $ts_max_ss2 = $res3[0]['ts_max_ss2'];
            $ts_min_ss3 = $res3[0]['ts_min_ss3'];
            $ts_max_ss3 = $res3[0]['ts_max_ss3'];

            $result['min_size'] = $res3[0]['min_size'];
            $result['max_size'] = $res3[0]['max_size'];
            
            $result['ts_min_ss1'] = $res3[0]['ts_min_ss1'];
            $result['ts_max_ss1'] = $res3[0]['ts_max_ss1'];
            
            $result['ts_min_ss2'] = $res3[0]['ts_min_ss2'];
            $result['ts_max_ss2'] = $res3[0]['ts_max_ss2'];
            
            $result['ts_min_ss3'] = $res3[0]['ts_min_ss3'];
            $result['ts_max_ss3'] = $res3[0]['ts_max_ss3'];
           
            

            $size_color = ($size >= $min_size && $size <= $max_size) ? "text-success" : "text-danger";
            $result['size_color'] = $size_color;

            // echo '<div class="mb-2">';
            // echo "Min Size: <strong>$min_size</strong> &nbsp;&nbsp;";
            // echo "Actual: <strong class=\"$size_color\">$size</strong> &nbsp;&nbsp;";
            // echo "Max Size: <strong>$max_size</strong>";
            // echo '</div>';

            if (!empty($uts) && $uts > 0) {
                // Determine which specs the UTS matches
                $ts1_color = ($uts >= $ts_min_ss1 && $uts <= $ts_max_ss1) ? "text-success" : "text-danger";
                $ts2_color = ($uts >= $ts_min_ss2 && $uts <= $ts_max_ss2) ? "text-success" : "text-danger";
                $ts3_color = ($uts >= $ts_min_ss3 && $uts <= $ts_max_ss3) ? "text-success" : "text-danger";

                $result['ts1_color'] = $ts1_color;
                $result['ts2_color'] = $ts2_color;
                $result['ts3_color'] = $ts3_color;

                if($uts < $ts_min_ss1){
                    $result['ts1_category'] = 1;
                }
                elseif($uts > $ts_max_ss1){
                    $result['ts1_category'] = 3;
                }else{
                     $result['ts1_category'] = 2;
                }

                // echo '<div>';
                // echo "UTS: &nbsp;&nbsp;";
                // echo "Spec.1: <span class=\"$ts1_color\">{$ts_min_ss1} - {$ts_max_ss1}</span> &nbsp;&nbsp;";
                // echo "Spec.2: <span class=\"$ts2_color\">{$ts_min_ss2} - {$ts_max_ss2}</span> &nbsp;&nbsp;";
                // echo "Spec.3: <span class=\"$ts3_color\">{$ts_min_ss3} - {$ts_max_ss3}</span>";
                // echo '</div>';
            }else{
                $result['ts1_color'] = '';
                $result['ts2_color'] = '';
                $result['ts3_color'] = '';
                $result['ts1_category'] = '';
             }
        } 
        return $result;
    }








}//class close
