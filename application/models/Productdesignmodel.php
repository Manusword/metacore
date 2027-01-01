<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Productdesignmodel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get_company_id()
    {
        $cid = (int)$this->session->userdata('company_id');
        return $cid > 0 ? $cid : 1;
    }

    public function stage_label($stage_no)
    {
        $s = (int)$stage_no;
        if ($s === 1) return 'Stage 1 - Primary Strand';
        if ($s === 2) return 'Stage 2 - Compound Strand';
        return 'Stage 3 - Final Rope';
    }

    /**
     * Theoretical wire weight in grams per meter for a single steel wire
     * Formula: (pi/4) * d^2 * density (SS = 7.93 g/cm3, GI = 7.85 g/cm3)
     */
    public function wire_wt_per_mtr_gm($dia_mm, $material_type = 'GI')
    {
        $d = (float)$dia_mm;
        if ($d <= 0) return 0.0;
        $density = (strtoupper(trim($material_type)) === 'SS') ? 7.93 : 7.85;
        return round(0.785398 * ($d * $d) * $density, 4);
    }

    public function get_fg_products()
    {
        $sql = "SELECT product_id, name, size, hsn_code, details, sales_rate
                FROM product
                WHERE product_type = 'FG' AND (status IS NULL OR status != 'Deleted')
                ORDER BY name ASC";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as &$r) {
            $n = $r['name'];
            $r['material_type'] = (stripos($n, 'SS') !== false) ? 'SS' : 'GI';
            if (preg_match('/\(([^)]+)\)/', $n, $m)) {
                $r['construction'] = trim($m[1]);
            } else {
                $r['construction'] = '';
            }
            $r['dia_mm'] = (float)$r['size'];
            if ($r['dia_mm'] <= 0 && preg_match('/(\d+\.\d+)\s*mm/i', $n, $dm)) {
                $r['dia_mm'] = (float)$dm[1];
            }
        }
        return $rows;
    }

    public function get_rm_wires()
    {
        $sql = "SELECT product_id, name, size, hsn_code, details, purchase_rate
                FROM product
                WHERE product_type = 'RM' AND (status IS NULL OR status != 'Deleted')
                ORDER BY name ASC";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as &$r) {
            $n = trim($r['name']);
            $mat = (stripos($n, 'SS') === 0 || stripos($n, 'Stainless') !== false) ? 'SS' : 'GI';
            $dia = (float)$r['size'];
            if ($dia <= 0 && preg_match('/(\d+\.\d+)/', $n, $m)) {
                $dia = (float)$m[1];
            }
            $grade = '';
            if (preg_match('/(G304|38B|51A|52A|52B|62A|62B)/i', $n, $gm)) {
                $grade = strtoupper($gm[1]);
            }
            $r['material_type'] = $mat;
            $r['dia_mm']        = $dia;
            $r['grade_name']    = $grade;
            $r['unit_wt_gm']    = $this->wire_wt_per_mtr_gm($dia, $mat);
        }
        return $rows;
    }

    public function get_active_grades()
    {
        return $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
    }

    public function get_machine_types()
    {
        $presets = [
            '165/6 Tubular Strander (6+1 Bobbins)',
            '165/12 Tubular Strander (12+1 Bobbins)',
            '250/6 Tubular Strander / Rope Closer (6+1 Bobbins)',
            'Double Twist Buncher',
            'Rewinding / Spooling Machine',
        ];
        return $presets;
    }

    public function get_sub_designs($max_stage = 2, $exclude_id = 0)
    {
        $cid = $this->get_company_id();
        $max_stage = (int)$max_stage;
        $exclude_id = (int)$exclude_id;
        $sql = "SELECT id, design_code, design_name, stage_no, is_fg_sellable, material_type,
                       grade_name, construction, nominal_dia_mm, total_wires, calc_wt_per_mtr_gm
                FROM product_design
                WHERE company_id = ? AND status = 'Active' AND stage_no <= ? AND id != ?
                ORDER BY stage_no ASC, material_type ASC, nominal_dia_mm ASC, design_name ASC";
        return $this->db->query($sql, [$cid, $max_stage, $exclude_id])->result_array();
    }

    public function next_design_code($stage_no = 1)
    {
        $cid = $this->get_company_id();
        $s = in_array((int)$stage_no, [1, 2, 3], true) ? (int)$stage_no : 1;
        $prefix = 'PD-S' . $s . '-';
        $row = $this->db->query(
            "SELECT design_code FROM product_design WHERE company_id = ? AND design_code LIKE ? ORDER BY id DESC LIMIT 1",
            [$cid, $prefix . '%']
        )->row_array();

        $next = 1;
        if (!empty($row['design_code']) && preg_match('/(\d+)$/', $row['design_code'], $m)) {
            $next = (int)$m[1] + 1;
        }
        return $prefix . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
    }

    public function get_design($id)
    {
        $cid = $this->get_company_id();
        $sql = "SELECT pd.*, p.name AS fg_product_name, p.hsn_code AS fg_hsn_code
                FROM product_design pd
                LEFT JOIN product p ON p.product_id = pd.fg_product_id
                WHERE pd.id = ? AND pd.company_id = ?";
        $design = $this->db->query($sql, [(int)$id, $cid])->row_array();
        if (empty($design)) return null;

        $items = $this->db->query(
            "SELECT i.*,
                    rp.name AS rm_product_name, rp.size AS rm_size,
                    sd.design_code AS sub_design_code, sd.design_name AS sub_design_name,
                    sd.stage_no AS sub_stage_no, sd.construction AS sub_construction,
                    sd.nominal_dia_mm AS sub_dia_mm, sd.total_wires AS sub_total_wires,
                    sd.calc_wt_per_mtr_gm AS sub_wt_gm
             FROM product_design_items i
             LEFT JOIN product rp ON rp.product_id = i.rm_product_id AND i.component_source = 'RM'
             LEFT JOIN product_design sd ON sd.id = i.sub_design_id AND i.component_source IN ('STAGE1','STAGE2')
             WHERE i.design_id = ?
             ORDER BY i.layer_order ASC, i.id ASC",
            [(int)$id]
        )->result_array();

        $design['items'] = $items;

        // Find parent designs that use this design as a sub-component
        $design['used_in'] = $this->db->query(
            "SELECT DISTINCT pd.id, pd.design_code, pd.design_name, pd.stage_no, pd.construction
             FROM product_design_items i
             INNER JOIN product_design pd ON pd.id = i.design_id
             WHERE i.sub_design_id = ? AND i.component_source IN ('STAGE1','STAGE2') AND pd.company_id = ?
             ORDER BY pd.stage_no ASC, pd.design_code ASC",
            [(int)$id, $cid]
        )->result_array();

        return $design;
    }

    public function list_designs($filters = [])
    {
        $cid = $this->get_company_id();
        $where = " WHERE pd.company_id = ? ";
        $params = [$cid];

        if (!empty($filters['tab'])) {
            $tab = $filters['tab'];
            if ($tab === 'stage1')       $where .= " AND pd.stage_no = 1 ";
            elseif ($tab === 'stage2')   $where .= " AND pd.stage_no = 2 ";
            elseif ($tab === 'stage3')   $where .= " AND pd.stage_no = 3 ";
            elseif ($tab === 'fg')       $where .= " AND pd.is_fg_sellable = 'Yes' ";
            elseif ($tab === 'semi')     $where .= " AND pd.is_fg_sellable = 'No' ";
        }
        if (!empty($filters['material_type'])) {
            $where .= " AND pd.material_type = ? ";
            $params[] = trim($filters['material_type']);
        }
        if (!empty($filters['grade_id'])) {
            $where .= " AND pd.grade_id = ? ";
            $params[] = (int)$filters['grade_id'];
        }
        if (!empty($filters['status'])) {
            $where .= " AND pd.status = ? ";
            $params[] = trim($filters['status']);
        }
        if (!empty($filters['search'])) {
            $q = '%' . trim($filters['search']) . '%';
            $where .= " AND (pd.design_code LIKE ? OR pd.design_name LIKE ? OR pd.construction LIKE ? OR pd.grade_name LIKE ? OR p.name LIKE ?) ";
            array_push($params, $q, $q, $q, $q, $q);
        }

        $sql = "SELECT pd.*,
                       p.name AS fg_product_name,
                       (SELECT COUNT(*) FROM product_design_items i WHERE i.design_id = pd.id) AS layer_count,
                       (SELECT COUNT(DISTINCT pdi.design_id) FROM product_design_items pdi WHERE pdi.sub_design_id = pd.id AND pdi.component_source IN ('STAGE1','STAGE2')) AS parent_usage_count
                FROM product_design pd
                LEFT JOIN product p ON p.product_id = pd.fg_product_id
                $where
                ORDER BY pd.is_fg_sellable DESC, pd.stage_no ASC, pd.material_type ASC, pd.nominal_dia_mm ASC, pd.id ASC";

        $rows = $this->db->query($sql, $params)->result_array();
        if (empty($rows)) return [];

        $ids = array_map(function($r) { return (int)$r['id']; }, $rows);
        $inSql = implode(',', $ids);
        $itemRows = $this->db->query(
            "SELECT design_id, layer_role, component_source, component_label, wire_qty, wire_dia_mm, sub_design_id
             FROM product_design_items
             WHERE design_id IN ($inSql)
             ORDER BY design_id ASC, layer_order ASC, id ASC"
        )->result_array();

        $byDesign = [];
        foreach ($itemRows as $ir) {
            $byDesign[(int)$ir['design_id']][] = $ir;
        }
        foreach ($rows as &$r) {
            $r['layers'] = $byDesign[(int)$r['id']] ?? [];
        }
        return $rows;
    }

    public function get_summary_kpis()
    {
        $cid = $this->get_company_id();
        $row = $this->db->query(
            "SELECT
                COUNT(*) AS total_designs,
                SUM(CASE WHEN is_fg_sellable = 'Yes' AND status = 'Active' THEN 1 ELSE 0 END) AS fg_designs,
                SUM(CASE WHEN is_fg_sellable = 'No' AND status = 'Active' THEN 1 ELSE 0 END) AS semi_designs,
                SUM(CASE WHEN stage_no = 1 AND status = 'Active' THEN 1 ELSE 0 END) AS stage1_count,
                SUM(CASE WHEN stage_no = 2 AND status = 'Active' THEN 1 ELSE 0 END) AS stage2_count,
                SUM(CASE WHEN stage_no = 3 AND status = 'Active' THEN 1 ELSE 0 END) AS stage3_count
             FROM product_design
             WHERE company_id = ?",
            [$cid]
        )->row_array();

        $fgAll = $this->get_fg_products();
        $designedFgIds = [];
        $dRows = $this->db->query(
            "SELECT DISTINCT fg_product_id FROM product_design WHERE company_id = ? AND fg_product_id > 0 AND status = 'Active'",
            [$cid]
        )->result_array();
        foreach ($dRows as $dr) {
            $designedFgIds[(int)$dr['fg_product_id']] = true;
        }

        $missingFg = [];
        foreach ($fgAll as $fg) {
            if (empty($designedFgIds[(int)$fg['product_id']])) {
                $missingFg[] = $fg;
            }
        }

        $row['total_fg_catalog']   = count($fgAll);
        $row['covered_fg_catalog'] = count($fgAll) - count($missingFg);
        $row['missing_fg']         = $missingFg;
        return $row;
    }

    /**
     * Fetch live RM Store balance (product_stock) and WIP balance (stock where stock_dept='WIP')
     */
    public function get_rm_store_stock_map($product_ids)
    {
        $map = [];
        if (empty($product_ids)) return $map;
        $ids = array_values(array_filter(array_unique(array_map('intval', $product_ids)), function($v) { return $v > 0; }));
        if (empty($ids)) return $map;

        $inSql = implode(',', $ids);
        if ($this->db->table_exists('product_stock')) {
            $rows = $this->db->query("SELECT product_id, COALESCE(SUM(recive_stock_level), 0) AS bal FROM product_stock WHERE product_id IN ($inSql) GROUP BY product_id")->result_array();
            foreach ($rows as $r) {
                $map[(int)$r['product_id']] = round((float)$r['bal'], 2);
            }
        }
        return $map;
    }

    public function get_rm_wip_stock_map($product_ids)
    {
        $map = [];
        if (empty($product_ids)) return $map;
        $ids = array_values(array_filter(array_unique(array_map('intval', $product_ids)), function($v) { return $v > 0; }));
        if (empty($ids)) return $map;

        $inSql = implode(',', $ids);
        if ($this->db->table_exists('stock')) {
            $rows = $this->db->query("SELECT product_id, COALESCE(SUM(weight), 0) AS bal FROM stock WHERE stock_dept = 'WIP' AND product_id IN ($inSql) GROUP BY product_id")->result_array();
            foreach ($rows as $r) {
                $map[(int)$r['product_id']] = round((float)$r['bal'], 2);
            }
        }
        return $map;
    }

    /**
     * Resolve a BOM RM layer (even when product_design_items.rm_product_id = 0)
     * to the real RM Master row in `product` using (material_type, wire_dia_mm, grade_name).
     */
    public function resolve_rm_product($rm_product_id, $material_type = '', $wire_dia_mm = 0, $grade_name = '', $component_label = '', $grade_id = 0)
    {
        static $rm_cache = null;
        if ($rm_cache === null) {
            $rm_cache = $this->get_rm_wires();
        }

        $rm_product_id = (int)$rm_product_id;
        $cached_by_id = null;
        if ($rm_product_id > 0) {
            foreach ($rm_cache as $rm) {
                if ((int)$rm['product_id'] === $rm_product_id) {
                    $cached_by_id = $rm;
                    break;
                }
            }
            if ($cached_by_id === null) {
                $row = $this->db->select('product_id, name, size')->get_where('product', array('product_id' => $rm_product_id))->row_array();
                if (!empty($row)) $cached_by_id = $row;
            }
        }

        $mat = strtoupper(trim((string)$material_type));
        $lbl = trim((string)$component_label);
        if ($mat === '' || ($mat !== 'SS' && $mat !== 'GI')) {
            if (!empty($cached_by_id['material_type'])) {
                $mat = strtoupper(trim((string)$cached_by_id['material_type']));
            } else {
                $mat = (stripos($lbl, 'SS') !== false || stripos($lbl, 'Stainless') !== false || (!empty($cached_by_id['name']) && stripos($cached_by_id['name'], 'SS') !== false)) ? 'SS' : 'GI';
            }
        }

        $dia = (float)$wire_dia_mm;
        if ($dia <= 0 && !empty($cached_by_id['dia_mm'])) {
            $dia = (float)$cached_by_id['dia_mm'];
        }
        if ($dia <= 0 && !empty($cached_by_id['size'])) {
            $dia = (float)$cached_by_id['size'];
        }
        if ($dia <= 0 && preg_match('/(\d+\.\d+)/', $lbl, $dm)) {
            $dia = (float)$dm[1];
        }

        $gname = strtoupper(trim((string)$grade_name));
        if ($gname === '' && (int)$grade_id > 0) {
            $gr = $this->db->select('name')->get_where('product_grade', array('id' => (int)$grade_id))->row_array();
            if (!empty($gr['name'])) $gname = strtoupper(trim((string)$gr['name']));
        }
        // Extract grade token like 62A / 62B / 52B / 51A / 38B / G304 if composite string passed (ignore generic 'GI'/'SS' family names)
        if ($gname !== '' && preg_match('/(G304|G316|38B|51A|52A|52B|62A|62B)/i', $gname, $gm)) {
            $gname = strtoupper($gm[1]);
        } elseif (in_array($gname, array('GI', 'SS', 'HCW', 'COMMERCIAL'), true)) {
            $gname = '';
        }
        if ($gname === '' && $lbl !== '' && preg_match('/(G304|G316|38B|51A|52A|52B|62A|62B)/i', $lbl, $gm)) {
            $gname = strtoupper($gm[1]);
        }

        // If rm_product_id > 0: return directly ONLY when no conflicting $gname was requested or cached product matches $gname!
        if ($rm_product_id > 0 && $cached_by_id !== null) {
            if ($gname === '') {
                return $cached_by_id;
            }
            $cached_gname = strtoupper(trim((string)($cached_by_id['grade_name'] ?? '')));
            if ($cached_gname === $gname || ($cached_gname === '' && !empty($cached_by_id['name']) && stripos($cached_by_id['name'], $gname) !== false)) {
                return $cached_by_id;
            }
            // Cached product is a different grade (e.g. GI BOM pointing to 62A while entry/plan is 38B or 52B):
            // Search (material + dia + $gname) FIRST below, and fall back to $cached_by_id only if no grade-specific RM wire exists!
            if ($dia > 0) {
                foreach ($rm_cache as $rm) {
                    if (strtoupper($rm['material_type']) === $mat
                        && abs((float)$rm['dia_mm'] - $dia) <= 0.006
                        && strtoupper(trim((string)$rm['grade_name'])) === $gname) {
                        return $rm;
                    }
                }
            }
            return $cached_by_id;
        }

        if ($dia <= 0) return null;

        // 1. Exact match: material + dia (<= 0.006mm tol) + grade
        if ($gname !== '') {
            foreach ($rm_cache as $rm) {
                if (strtoupper($rm['material_type']) === $mat
                    && abs((float)$rm['dia_mm'] - $dia) <= 0.006
                    && strtoupper(trim((string)$rm['grade_name'])) === $gname) {
                    return $rm;
                }
            }
        }

        // 2. Fallback: exact (material + dia) — prefer candidate that actually has WIP stock > 0, Store stock > 0, or RM QC!
        $mat_dia_matches = array();
        foreach ($rm_cache as $rm) {
            if (strtoupper($rm['material_type']) === $mat && abs((float)$rm['dia_mm'] - $dia) <= 0.006) {
                $mat_dia_matches[] = $rm;
            }
        }
        if (count($mat_dia_matches) === 1) {
            return $mat_dia_matches[0];
        }
        if (count($mat_dia_matches) > 1) {
            $cand_ids = array();
            $cand_by_id = array();
            foreach ($mat_dia_matches as $cm) {
                $cid = (int)$cm['product_id'];
                $cand_ids[] = $cid;
                $cand_by_id[$cid] = $cm;
            }
            $inSql = implode(',', $cand_ids);
            if ($this->db->table_exists('stock')) {
                $wrow = $this->db->query("SELECT product_id, SUM(weight) AS wt FROM stock WHERE stock_dept = 'WIP' AND weight > 0 AND product_id IN ($inSql) GROUP BY product_id ORDER BY wt DESC LIMIT 1")->row_array();
                if (!empty($wrow['product_id']) && isset($cand_by_id[(int)$wrow['product_id']])) {
                    return $cand_by_id[(int)$wrow['product_id']];
                }
            }
            if ($this->db->table_exists('product_stock')) {
                $srow = $this->db->query("SELECT product_id, SUM(recive_stock_level) AS wt FROM product_stock WHERE recive_stock_level > 0 AND product_id IN ($inSql) GROUP BY product_id ORDER BY wt DESC LIMIT 1")->row_array();
                if (!empty($srow['product_id']) && isset($cand_by_id[(int)$srow['product_id']])) {
                    return $cand_by_id[(int)$srow['product_id']];
                }
            }
            if ($this->db->table_exists('qc_rm_inspection')) {
                $qrow = $this->db->query("SELECT product_id FROM qc_rm_inspection WHERE status = 'Active' AND product_id IN ($inSql) ORDER BY id DESC LIMIT 1")->row_array();
                if (!empty($qrow['product_id']) && isset($cand_by_id[(int)$qrow['product_id']])) {
                    return $cand_by_id[(int)$qrow['product_id']];
                }
            }
            return $mat_dia_matches[0];
        }

        return null;
    }

    /**
     * Find best matching Active Product Design for an FG Product + Grade
     */
    public function find_best_design_for_fg($fg_product_id, $grade_id = 0, $material_type = '')
    {
        $cid = $this->get_company_id();
        $fg_product_id = (int)$fg_product_id;
        $grade_id = (int)$grade_id;
        if ($fg_product_id <= 0) return null;

        // 1. Exact FG + Grade match
        if ($grade_id > 0) {
            $row = $this->db->query(
                "SELECT * FROM product_design WHERE company_id = ? AND fg_product_id = ? AND grade_id = ? AND status = 'Active' ORDER BY stage_no DESC, id DESC LIMIT 1",
                [$cid, $fg_product_id, $grade_id]
            )->row_array();
            if (!empty($row)) return $row;
        }

        // 2. Fallback: FG product match (e.g. GI 62A design used as blueprint for GI 52A/38B of same construction)
        $row = $this->db->query(
            "SELECT * FROM product_design WHERE company_id = ? AND fg_product_id = ? AND status = 'Active' ORDER BY stage_no DESC, id DESC LIMIT 1",
            [$cid, $fg_product_id]
        )->row_array();
        return !empty($row) ? $row : null;
    }

    /**
     * Fast lookup map of active FG designs for Order / Plan dashboards
     */
    public function get_fg_design_map()
    {
        $cid = $this->get_company_id();
        $rows = $this->db->query(
            "SELECT id, design_code, design_name, stage_no, stage_label, fg_product_id, grade_id, grade_name,
                    material_type, construction, nominal_dia_mm, total_wires, calc_wt_per_mtr_gm,
                    lay_length_mm, lay_direction, recommended_machine_type, scrap_allowance_pct
             FROM product_design
             WHERE company_id = ? AND status = 'Active' AND fg_product_id > 0
             ORDER BY stage_no DESC, id DESC",
            [$cid]
        )->result_array();

        $byKey = [];
        $byProd = [];
        foreach ($rows as $r) {
            $k = (int)$r['fg_product_id'] . '_' . (int)$r['grade_id'];
            if (!isset($byKey[$k])) $byKey[$k] = $r;
            $pk = (int)$r['fg_product_id'];
            if (!isset($byProd[$pk])) $byProd[$pk] = $r;
        }
        return ['by_key' => $byKey, 'by_prod' => $byProd];
    }

    /**
     * Recursively explode a design down to base RM single wires + build nested visual tree
     */
    public function explode_design($design_id)
    {
        $design = $this->get_design($design_id);
        if (empty($design)) return null;

        $rmAgg = [];
        $stageAgg = [];
        $tree = $this->_build_tree_node($design, 1, 1.0, $rmAgg, $stageAgg, 0);

        $totalWt = 0.0;
        foreach ($rmAgg as $rm) {
            $totalWt += $rm['wt_per_mtr_gm'];
        }
        $rmIds = array();
        foreach ($rmAgg as $rm) {
            if (intval($rm['rm_product_id']) > 0) $rmIds[] = intval($rm['rm_product_id']);
        }
        $rmIds = array_values(array_unique($rmIds));
        $stockMap = !empty($rmIds) ? $this->get_rm_store_stock_map($rmIds) : array();
        $wipMap   = !empty($rmIds) ? $this->get_rm_wip_stock_map($rmIds) : array();

        $rmList = [];
        foreach ($rmAgg as $rm) {
            $realPid = intval($rm['rm_product_id']);
            $rm['pct_share']    = ($totalWt > 0) ? round(($rm['wt_per_mtr_gm'] / $totalWt) * 100, 2) : 0;
            $rm['kg_per_1000m'] = round($rm['wt_per_mtr_gm'], 3); // 1 gm/m == 1 kg/1000m
            $rm['store_stock']  = ($realPid > 0) ? ($stockMap[$realPid] ?? 0.0) : 0.0;
            $rm['wip_stock']    = ($realPid > 0) ? ($wipMap[$realPid] ?? 0.0) : 0.0;
            $rmList[] = $rm;
        }

        // Intermediate sub-designs needed (Stage 1 / Stage 2) with live WIP Semi-FG stock balance
        $subStageList = array_values($stageAgg);
        if (!empty($subStageList) && $this->db->table_exists('stock')) {
            foreach ($subStageList as &$ss) {
                $codeEsc = $this->db->escape_like_str($ss['design_code']);
                $wrow = $this->db->query(
                    "SELECT COALESCE(SUM(weight), 0) AS bal FROM stock WHERE stock_dept = 'WIP' AND spec_label LIKE '{$codeEsc}%'"
                )->row_array();
                $ss['wip_stock'] = round(max(0, (float)($wrow['bal'] ?? 0)), 2);
            }
            unset($ss);
        }

        // Also attach live WIP balance to each direct item row for Stage-by-Stage production preview
        if (!empty($design['items'])) {
            foreach ($design['items'] as &$it) {
                if ($it['component_source'] === 'RM') {
                    $pid = (int)$it['rm_product_id'];
                    $it['wip_stock']   = $wipMap[$pid] ?? 0.0;
                    $it['store_stock'] = $stockMap[$pid] ?? 0.0;
                } else {
                    $subCode = !empty($it['sub_design_code']) ? $it['sub_design_code'] : trim(explode('—', $it['component_label'])[0]);
                    $subBal = 0.0;
                    if ($subCode !== '' && $this->db->table_exists('stock')) {
                        $ce = $this->db->escape_like_str($subCode);
                        $wr = $this->db->query("SELECT COALESCE(SUM(weight), 0) AS bal FROM stock WHERE stock_dept = 'WIP' AND spec_label LIKE '{$ce}%'")->row_array();
                        $subBal = round(max(0, (float)($wr['bal'] ?? 0)), 2);
                    }
                    $it['wip_stock']   = $subBal;
                    $it['store_stock'] = 0.0;
                }
            }
            unset($it);
        }

        return [
            'design'          => $design,
            'tree'            => $tree,
            'rm_breakdown'    => $rmList,
            'sub_stages'      => $subStageList,
            'exploded_wt_gm'  => round($totalWt, 4),
        ];
    }

    private function _build_tree_node($design, $qty_multiplier, $cum_lay_factor, &$rmAgg, &$stageAgg, $depth)
    {
        $node = [
            'id'             => (int)$design['id'],
            'design_code'    => $design['design_code'],
            'design_name'    => $design['design_name'],
            'stage_no'       => (int)$design['stage_no'],
            'construction'   => $design['construction'],
            'nominal_dia_mm' => (float)$design['nominal_dia_mm'],
            'material_type'  => $design['material_type'],
            'grade_name'     => $design['grade_name'],
            'total_wires'    => (int)$design['total_wires'],
            'wt_per_mtr_gm'  => (float)$design['calc_wt_per_mtr_gm'],
            'qty_needed'     => $qty_multiplier,
            'children'       => [],
        ];

        if ($depth >= 5) return $node;

        foreach (($design['items'] ?? []) as $item) {
            $src = $item['component_source'];
            $qty = max(1, (int)$item['wire_qty']);
            $lf  = (float)$item['lay_factor'] > 0 ? (float)$item['lay_factor'] : 1.0;

            if ($src === 'RM') {
                $pid = (int)$item['rm_product_id'];
                $totalQty   = $qty * $qty_multiplier;
                $unitWt     = (float)$item['unit_wt_per_mtr_gm'];
                $lineWt     = $unitWt * $totalQty * ($lf * $cum_lay_factor);
                $label      = !empty($item['rm_product_name']) ? $item['rm_product_name'] : $item['component_label'];
                // Group by real rm_product_id when mapped, otherwise by exact wire diameter + label (NEVER merge distinct diameters into key 0!)
                $aggKey     = ($pid > 0)
                    ? ('P_' . $pid)
                    : ('D_' . number_format((float)$item['wire_dia_mm'], 3, '.', '') . '_' . strtoupper(preg_replace('/\s+/', ' ', trim((string)$label))));

                if (!isset($rmAgg[$aggKey])) {
                    $rmAgg[$aggKey] = [
                        'rm_product_id'    => $pid,
                        'rm_name'          => $label,
                        'wire_dia_mm'      => (float)$item['wire_dia_mm'],
                        'total_wire_count' => 0,
                        'wt_per_mtr_gm'    => 0.0,
                    ];
                }
                $rmAgg[$aggKey]['total_wire_count'] += $totalQty;
                $rmAgg[$aggKey]['wt_per_mtr_gm']    += $lineWt;

                $node['children'][] = [
                    'type'          => 'RM',
                    'layer_role'    => $item['layer_role'],
                    'label'         => $label,
                    'wire_dia_mm'   => (float)$item['wire_dia_mm'],
                    'qty'           => $qty,
                    'lay_factor'    => $lf,
                    'lay_dir'       => $item['lay_dir'],
                    'wt_per_mtr_gm' => round((float)$item['line_wt_per_mtr_gm'], 4),
                    'notes'         => $item['notes'],
                ];
            } else {
                $subId = (int)$item['sub_design_id'];
                $subDesign = $this->get_design($subId);
                if (!empty($subDesign)) {
                    $subTotalQty = $qty * $qty_multiplier;
                    $subWtLine   = (float)$subDesign['calc_wt_per_mtr_gm'] * $subTotalQty * ($lf * $cum_lay_factor);

                    if (!isset($stageAgg[$subId])) {
                        $stageAgg[$subId] = [
                            'design_id'     => $subId,
                            'design_code'   => $subDesign['design_code'],
                            'design_name'   => $subDesign['design_name'],
                            'stage_no'      => (int)$subDesign['stage_no'],
                            'construction'  => $subDesign['construction'],
                            'nominal_dia_mm'=> (float)$subDesign['nominal_dia_mm'],
                            'machine_type'  => $subDesign['recommended_machine_type'],
                            'qty_per_unit'  => 0,
                            'wt_per_mtr_gm' => 0.0,
                        ];
                    }
                    $stageAgg[$subId]['qty_per_unit']  += $subTotalQty;
                    $stageAgg[$subId]['wt_per_mtr_gm'] += $subWtLine;

                    $childTree = $this->_build_tree_node(
                        $subDesign,
                        $subTotalQty,
                        $cum_lay_factor * $lf,
                        $rmAgg,
                        $stageAgg,
                        $depth + 1
                    );
                    $childTree['type']            = $src;
                    $childTree['layer_role']      = $item['layer_role'];
                    $childTree['qty']             = $qty;
                    $childTree['lay_factor']      = $lf;
                    $childTree['lay_dir']         = $item['lay_dir'];
                    $childTree['line_wt_gm']      = round((float)$item['line_wt_per_mtr_gm'], 4);
                    $childTree['notes']           = $item['notes'];
                    $node['children'][]           = $childTree;
                }
            }
        }

        return $node;
    }

    public function save_design($post, $edit_id = 0)
    {
        $cid = $this->get_company_id();
        $uid = (int)$this->session->userdata('login_emp_id') ?: 1;

        $stage_no = (int)($post['stage_no'] ?? 1);
        if (!in_array($stage_no, [1, 2, 3], true)) $stage_no = 1;

        $design_name   = trim((string)($post['design_name'] ?? ''));
        $is_fg_sellable = (($post['is_fg_sellable'] ?? 'Yes') === 'No') ? 'No' : 'Yes';
        $fg_product_id = ($is_fg_sellable === 'Yes') ? (int)($post['fg_product_id'] ?? 0) : 0;
        $material_type = (strtoupper(trim((string)($post['material_type'] ?? 'SS'))) === 'GI') ? 'GI' : 'SS';
        $grade_id      = (int)($post['grade_id'] ?? 0);
        $grade_name    = trim((string)($post['grade_name'] ?? ''));

        if ($grade_id > 0 && $grade_name === '') {
            $gRow = $this->db->where('id', $grade_id)->get('product_grade')->row_array();
            $grade_name = $gRow['name'] ?? '';
        }

        if ($design_name === '' && $fg_product_id > 0) {
            $pRow = $this->db->where('product_id', $fg_product_id)->get('product')->row_array();
            $design_name = $pRow['name'] ?? '';
        }

        if ($design_name === '') {
            return ['success' => false, 'message' => 'Design Name or FG Product is required.'];
        }

        $sources     = $post['component_source'] ?? [];
        $roles       = $post['layer_role'] ?? [];
        $rm_ids      = $post['rm_product_id'] ?? [];
        $sub_ids     = $post['sub_design_id'] ?? [];
        $qtys        = $post['wire_qty'] ?? [];
        $lay_factors = $post['lay_factor'] ?? [];
        $lay_dirs    = $post['lay_dir'] ?? [];
        $notes_arr   = $post['item_notes'] ?? [];

        if (!is_array($sources) || count($sources) === 0) {
            return ['success' => false, 'message' => 'Please add at least one wire or sub-stage layer row.'];
        }

        // Build validated layer items
        $itemsToInsert = [];
        $totalWires = 0;
        $totalWtGm  = 0.0;
        $layerOrder = 1;

        foreach ($sources as $idx => $rawSrc) {
            $src = strtoupper(trim((string)$rawSrc));
            if (!in_array($src, ['RM', 'STAGE1', 'STAGE2'], true)) continue;

            // Enforce stage rules (prevent circularity & wrong stage mixing)
            if ($stage_no === 1 && $src !== 'RM') {
                return ['success' => false, 'message' => 'Stage 1 designs can only use Single RM Wires. Select Stage 2 or Stage 3 to include sub-designs.'];
            }
            if ($stage_no === 2 && $src === 'STAGE2') {
                return ['success' => false, 'message' => 'Stage 2 designs can combine Single RM Wires and Stage 1 designs. Use Stage 3 to combine Stage 2 designs.'];
            }

            $qty = max(1, (int)($qtys[$idx] ?? 1));
            $lf  = (float)($lay_factors[$idx] ?? 1.03);
            if ($lf <= 0) $lf = 1.00;
            $role = trim((string)($roles[$idx] ?? ($layerOrder === 1 ? 'Core' : 'Outer Layer')));
            $ldir = trim((string)($lay_dirs[$idx] ?? ($role === 'Core' ? 'Straight' : 'RH')));
            $note = trim((string)($notes_arr[$idx] ?? ''));

            if ($src === 'RM') {
                $rmId = (int)($rm_ids[$idx] ?? 0);
                if ($rmId <= 0) continue;
                $rmRow = $this->db->where('product_id', $rmId)->get('product')->row_array();
                if (empty($rmRow)) continue;

                $rmName = trim($rmRow['name']);
                $rmMat  = (stripos($rmName, 'SS') === 0 || stripos($rmName, 'Stainless') !== false) ? 'SS' : 'GI';
                $dia    = (float)$rmRow['size'];
                if ($dia <= 0 && preg_match('/(\d+\.\d+)/', $rmName, $dm)) {
                    $dia = (float)$dm[1];
                }
                $unitWt     = $this->wire_wt_per_mtr_gm($dia, $rmMat);
                $lineWt     = round($unitWt * $qty * $lf, 4);
                $lineWires  = $qty;

                $itemsToInsert[] = [
                    'layer_order'        => $layerOrder++,
                    'layer_role'         => $role,
                    'component_source'   => 'RM',
                    'rm_product_id'      => $rmId,
                    'sub_design_id'      => 0,
                    'component_label'    => $rmName,
                    'wire_dia_mm'        => $dia,
                    'wire_qty'           => $qty,
                    'lay_factor'         => $lf,
                    'unit_wt_per_mtr_gm' => $unitWt,
                    'line_wt_per_mtr_gm' => $lineWt,
                    'line_total_wires'   => $lineWires,
                    'lay_dir'            => $ldir,
                    'notes'              => $note,
                ];
                $totalWires += $lineWires;
                $totalWtGm  += $lineWt;
            } else {
                $subId = (int)($sub_ids[$idx] ?? 0);
                if ($subId <= 0) continue;
                if ($edit_id > 0 && $subId === (int)$edit_id) {
                    return ['success' => false, 'message' => 'A product design cannot reference itself.'];
                }
                $subRow = $this->db->where('id', $subId)->where('company_id', $cid)->get('product_design')->row_array();
                if (empty($subRow)) continue;

                $unitWt    = (float)$subRow['calc_wt_per_mtr_gm'];
                $lineWt    = round($unitWt * $qty * $lf, 4);
                $lineWires = max(1, (int)$subRow['total_wires']) * $qty;
                $actualSrc = ((int)$subRow['stage_no'] === 2) ? 'STAGE2' : 'STAGE1';

                $itemsToInsert[] = [
                    'layer_order'        => $layerOrder++,
                    'layer_role'         => $role,
                    'component_source'   => $actualSrc,
                    'rm_product_id'      => 0,
                    'sub_design_id'      => $subId,
                    'component_label'    => $subRow['design_code'] . ' — ' . $subRow['design_name'],
                    'wire_dia_mm'        => (float)$subRow['nominal_dia_mm'],
                    'wire_qty'           => $qty,
                    'lay_factor'         => $lf,
                    'unit_wt_per_mtr_gm' => $unitWt,
                    'line_wt_per_mtr_gm' => $lineWt,
                    'line_total_wires'   => $lineWires,
                    'lay_dir'            => $ldir,
                    'notes'              => $note,
                ];
                $totalWires += $lineWires;
                $totalWtGm  += $lineWt;
            }
        }

        if (empty($itemsToInsert)) {
            return ['success' => false, 'message' => 'Please select valid wire or sub-stage component(s) before saving.'];
        }

        $design_code = trim((string)($post['design_code'] ?? ''));
        if ($design_code === '') {
            $design_code = $this->next_design_code($stage_no);
        }

        $header = [
            'company_id'               => $cid,
            'design_code'              => $design_code,
            'design_name'              => $design_name,
            'stage_no'                 => $stage_no,
            'stage_label'              => $this->stage_label($stage_no),
            'is_fg_sellable'           => $is_fg_sellable,
            'fg_product_id'            => $fg_product_id,
            'material_type'            => $material_type,
            'grade_id'                 => $grade_id,
            'grade_name'               => $grade_name,
            'construction'             => trim((string)($post['construction'] ?? '')),
            'nominal_dia_mm'           => (float)($post['nominal_dia_mm'] ?? 0),
            'tolerance_mm'             => trim((string)($post['tolerance_mm'] ?? '+/- 0.05 mm')),
            'lay_direction'            => trim((string)($post['lay_direction'] ?? 'RHRL')),
            'lay_length_mm'            => (float)($post['lay_length_mm'] ?? 0),
            'recommended_machine_type' => trim((string)($post['recommended_machine_type'] ?? '')),
            'total_wires'              => $totalWires,
            'calc_wt_per_mtr_gm'       => round($totalWtGm, 4),
            'scrap_allowance_pct'      => (float)($post['scrap_allowance_pct'] ?? 2.00),
            'revision_no'              => trim((string)($post['revision_no'] ?? 'Rev 1.0')),
            'status'                   => trim((string)($post['status'] ?? 'Active')) ?: 'Active',
            'remarks'                  => trim((string)($post['remarks'] ?? '')),
        ];

        $this->db->trans_start();
        if ($edit_id > 0) {
            $header['updated_by'] = $uid;
            $header['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('id', (int)$edit_id)->where('company_id', $cid)->update('product_design', $header);
            $design_id = (int)$edit_id;
            $this->db->where('design_id', $design_id)->delete('product_design_items');
        } else {
            $header['created_by'] = $uid;
            $header['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('product_design', $header);
            $design_id = (int)$this->db->insert_id();
        }

        foreach ($itemsToInsert as $row) {
            $row['design_id'] = $design_id;
            $this->db->insert('product_design_items', $row);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['success' => false, 'message' => 'Database error while saving product design.'];
        }

        // Cascade recalculate any parent Stage 2 / Stage 3 designs that reference this design
        $this->recalculate_parents($design_id);

        return [
            'success'     => true,
            'id'          => $design_id,
            'design_code' => $design_code,
            'message'     => ($edit_id > 0 ? 'Product Design updated: ' : 'Product Design saved: ') . $design_code,
        ];
    }

    public function recalculate_parents($child_design_id, $depth = 0)
    {
        if ($depth >= 4) return;
        $child = $this->db->where('id', (int)$child_design_id)->get('product_design')->row_array();
        if (empty($child)) return;

        $parentItems = $this->db->where('sub_design_id', (int)$child_design_id)
            ->where_in('component_source', ['STAGE1', 'STAGE2'])
            ->get('product_design_items')->result_array();

        $parentIds = [];
        foreach ($parentItems as $pi) {
            $qty = max(1, (int)$pi['wire_qty']);
            $lf  = (float)$pi['lay_factor'] > 0 ? (float)$pi['lay_factor'] : 1.0;
            $unitWt    = (float)$child['calc_wt_per_mtr_gm'];
            $lineWt    = round($unitWt * $qty * $lf, 4);
            $lineWires = max(1, (int)$child['total_wires']) * $qty;

            $this->db->where('id', (int)$pi['id'])->update('product_design_items', [
                'component_label'    => $child['design_code'] . ' — ' . $child['design_name'],
                'wire_dia_mm'        => (float)$child['nominal_dia_mm'],
                'unit_wt_per_mtr_gm' => $unitWt,
                'line_wt_per_mtr_gm' => $lineWt,
                'line_total_wires'   => $lineWires,
            ]);
            $parentIds[(int)$pi['design_id']] = true;
        }

        foreach (array_keys($parentIds) as $pid) {
            $sums = $this->db->query(
                "SELECT SUM(line_total_wires) AS tw, SUM(line_wt_per_mtr_gm) AS wt FROM product_design_items WHERE design_id = ?",
                [$pid]
            )->row_array();
            $this->db->where('id', $pid)->update('product_design', [
                'total_wires'        => (int)($sums['tw'] ?? 0),
                'calc_wt_per_mtr_gm' => round((float)($sums['wt'] ?? 0), 4),
            ]);
            $this->recalculate_parents($pid, $depth + 1);
        }
    }

    public function delete_design($id)
    {
        $cid = $this->get_company_id();
        $id = (int)$id;

        $parents = $this->db->query(
            "SELECT DISTINCT pd.design_code, pd.design_name
             FROM product_design_items i
             INNER JOIN product_design pd ON pd.id = i.design_id
             WHERE i.sub_design_id = ? AND i.component_source IN ('STAGE1','STAGE2') AND pd.company_id = ?",
            [$id, $cid]
        )->result_array();

        if (!empty($parents)) {
            $names = array_map(function($p) { return $p['design_code'] . ' (' . $p['design_name'] . ')'; }, $parents);
            return [
                'success' => false,
                'message' => 'Cannot delete: this design is used inside ' . implode(', ', $names),
            ];
        }

        $this->db->where('design_id', $id)->delete('product_design_items');
        $this->db->where('id', $id)->where('company_id', $cid)->delete('product_design');
        return ['success' => true, 'message' => 'Product Design deleted successfully.'];
    }

    public function toggle_status($id)
    {
        $cid = $this->get_company_id();
        $row = $this->db->where('id', (int)$id)->where('company_id', $cid)->get('product_design')->row_array();
        if (empty($row)) return ['success' => false, 'message' => 'Design not found.'];

        $newStatus = ($row['status'] === 'Active') ? 'Inactive' : 'Active';
        $this->db->where('id', (int)$id)->update('product_design', ['status' => $newStatus, 'updated_at' => date('Y-m-d H:i:s')]);
        return ['success' => true, 'status' => $newStatus, 'message' => 'Status updated to ' . $newStatus];
    }
}
