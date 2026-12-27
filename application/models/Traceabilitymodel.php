<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Start-to-Finish Lot & Order Traceability Explorer Model
 *
 * Traces Wire Rope & Strand manufacturing end-to-end across 8 connected stages:
 *  1. Customer Order (customer_schedule + customer_schedule_details)
 *  2. Production Plan & BOM (production_plan + product_design + product_design_items)
 *  3. RM Purchase Order (po_entry + po_entry_details)
 *  4. RM Purchase Invoice / GRN (product_invoice_entry + product_invoice_entry_details)
 *  5. Incoming RM QC (qc_rm_inspection + qc_rm_inspection_coils)
 *  6. Store & WIP Issue (indent_store_req + indent_store_req_details + stock WIP)
 *  7. Production Entries (production_entry + machine_list + employee)
 *  8. FG Spool QC & Dispatch (qc_log_test + qc_test1 + dispatch + dispatch_details)
 */
class Traceabilitymodel extends CI_Model
{
    private $tbl_cache = array();
    private $fin_year_map = null;

    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    private function has_table($table)
    {
        if (!isset($this->tbl_cache[$table])) {
            $this->tbl_cache[$table] = $this->db->table_exists($table);
        }
        return $this->tbl_cache[$table];
    }

    /**
     * Fetch active company details from `company` table matching session company_id.
     */
    public function get_company_info()
    {
        if (!$this->has_table('company')) {
            return array('company_id' => 1, 'full_name' => 'Metalcore Industries', 'short_name' => 'Metalcore');
        }
        $cid = $this->cid();
        $row = $this->db->select('company_id, full_name, short_name, city, gstno, fin_year')
            ->from('company')
            ->where('company_id', $cid)
            ->get()
            ->row_array();
        if (empty($row)) {
            $row = $this->db->select('company_id, full_name, short_name, city, gstno, fin_year')
                ->from('company')
                ->order_by('company_id', 'ASC')
                ->limit(1)
                ->get()
                ->row_array();
        }
        return !empty($row) ? $row : array('company_id' => $cid, 'full_name' => 'Metalcore Industries', 'short_name' => 'Metalcore');
    }

    /**
     * Format dispatch_no using company_fin_year_code if available, else #dispatch_no.
     */
    public function format_invoice_no($dispatch_no, $fin_year = 0)
    {
        $num = intval($dispatch_no);
        if ($num <= 0) {
            return '—';
        }
        if ($this->fin_year_map === null) {
            $this->fin_year_map = array();
            if ($this->has_table('company_fin_year_code')) {
                $rows = $this->db->get('company_fin_year_code')->result_array();
                foreach ($rows as $r) {
                    $this->fin_year_map[intval($r['fin_year'])] = $r;
                }
            }
        }
        $fy = intval($fin_year);
        if ($fy > 0 && isset($this->fin_year_map[$fy])) {
            $cfg = $this->fin_year_map[$fy];
            $digits = max(1, intval($cfg['invoice_id_total_digit'] ?? 4));
            $padded = str_pad((string)$num, $digits, '0', STR_PAD_LEFT);
            return trim((string)($cfg['invoice_id_start_name'] ?? '')) . $padded . trim((string)($cfg['invoice_id_last_name'] ?? ''));
        }
        return 'INV-' . str_pad((string)$num, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Quick recent searchable chips across all major traceability entry points.
     */
    public function get_recent_chips()
    {
        $chips = array();

        // 1. Recent Customer Orders
        if ($this->has_table('customer_schedule')) {
            $rows = $this->db->query("
                SELECT CS.schedule_id, CS.customer_po, CS.customer_po_date, COALESCE(C.name, '') AS customer_name
                FROM customer_schedule CS
                LEFT JOIN customer C ON C.id = CS.customer_id
                WHERE CS.status = 'Active'
                ORDER BY CS.schedule_id DESC
                LIMIT 4
            ")->result_array();
            foreach ($rows as $r) {
                $po_lbl = trim((string)($r['customer_po'] ?? '')) ?: ('Order #' . intval($r['schedule_id']));
                $chips[] = array(
                    'seed_type' => 'order',
                    'seed_id'   => intval($r['schedule_id']),
                    'query'     => $po_lbl,
                    'tag'       => 'Order',
                    'label'     => $po_lbl,
                    'sub'       => trim((string)($r['customer_name'] ?? '')),
                );
            }
        }

        // 2. Recent Production Plans
        if ($this->has_table('production_plan')) {
            $rows = $this->db->query("
                SELECT plan_id, plan_code, spec_label, status
                FROM production_plan
                ORDER BY plan_id DESC
                LIMIT 4
            ")->result_array();
            foreach ($rows as $r) {
                $lbl = trim((string)($r['plan_code'] ?? '')) ?: ('Plan #' . intval($r['plan_id']));
                $chips[] = array(
                    'seed_type' => 'plan',
                    'seed_id'   => intval($r['plan_id']),
                    'query'     => $lbl,
                    'tag'       => 'Plan',
                    'label'     => $lbl,
                    'sub'       => trim((string)($r['spec_label'] ?? '')),
                );
            }
        }

        // 3. Recent FG Spools
        if ($this->has_table('qc_test1') && $this->has_table('qc_log_test')) {
            $rows = $this->db->query("
                SELECT T.id, T.coil_no, L.qc_batch_no, T.qc_decision
                FROM qc_test1 T
                LEFT JOIN qc_log_test L ON L.id = T.qc_log_test_id
                ORDER BY T.id DESC
                LIMIT 4
            ")->result_array();
            foreach ($rows as $r) {
                $lbl = trim((string)($r['coil_no'] ?? '')) ?: ('Spool #' . intval($r['id']));
                $chips[] = array(
                    'seed_type' => 'spool',
                    'seed_id'   => intval($r['id']),
                    'query'     => $lbl,
                    'tag'       => 'Spool',
                    'label'     => $lbl,
                    'sub'       => trim((string)($r['qc_batch_no'] ?? '')),
                );
            }
        }

        // 4. Recent Dispatches
        if ($this->has_table('dispatch')) {
            $rows = $this->db->query("
                SELECT D.dispatch_id, D.dispatch_no, D.fin_year, COALESCE(C.name, '') AS customer_name
                FROM dispatch D
                LEFT JOIN customer C ON C.id = D.customer_id
                WHERE COALESCE(D.is_it_cancel, 0) = 0
                ORDER BY D.dispatch_id DESC
                LIMIT 4
            ")->result_array();
            foreach ($rows as $r) {
                $inv = $this->format_invoice_no($r['dispatch_no'], $r['fin_year']);
                $chips[] = array(
                    'seed_type' => 'dispatch',
                    'seed_id'   => intval($r['dispatch_id']),
                    'query'     => $inv,
                    'tag'       => 'Dispatch',
                    'label'     => $inv,
                    'sub'       => trim((string)($r['customer_name'] ?? '')),
                );
            }
        }

        // 5. Recent Heat Nos / RM QC
        if ($this->has_table('qc_rm_inspection')) {
            $rows = $this->db->query("
                SELECT Q.id, Q.rm_qc_no,
                       COALESCE(NULLIF(Q.heat_no,''), (SELECT C.heat_no FROM qc_rm_inspection_coils C WHERE C.rm_qc_id = Q.id AND C.heat_no != '' LIMIT 1), '') AS heat_disp,
                       Q.material_type, Q.nominal_dia
                FROM qc_rm_inspection Q
                WHERE Q.status = 'Active'
                ORDER BY Q.id DESC
                LIMIT 4
            ")->result_array();
            foreach ($rows as $r) {
                $heat = trim((string)($r['heat_disp'] ?? ''));
                $lbl = $heat !== '' ? $heat : trim((string)($r['rm_qc_no'] ?? ''));
                $chips[] = array(
                    'seed_type' => 'rm_qc',
                    'seed_id'   => intval($r['id']),
                    'query'     => $lbl,
                    'tag'       => $heat !== '' ? 'Heat / RM QC' : 'RM QC',
                    'label'     => $lbl,
                    'sub'       => trim((string)($r['rm_qc_no'] ?? '')),
                );
            }
        }

        // 6. Recent RM POs & GRN Invoices
        if ($this->has_table('po_entry')) {
            $rows = $this->db->query("
                SELECT po_id, po_no, s_name
                FROM po_entry
                WHERE status = 'Active'
                ORDER BY po_id DESC
                LIMIT 3
            ")->result_array();
            foreach ($rows as $r) {
                $chips[] = array(
                    'seed_type' => 'po',
                    'seed_id'   => intval($r['po_id']),
                    'query'     => trim((string)$r['po_no']),
                    'tag'       => 'RM PO',
                    'label'     => 'PO ' . trim((string)$r['po_no']),
                    'sub'       => trim((string)($r['s_name'] ?? '')),
                );
            }
        }

        if ($this->has_table('product_invoice_entry')) {
            $rows = $this->db->query("
                SELECT I.product_invoice_entry_id, I.invoice_no, COALESCE(S.name, '') AS supplier_name
                FROM product_invoice_entry I
                LEFT JOIN supplier S ON S.id = I.supplier_id
                WHERE I.status = 'Active'
                ORDER BY I.product_invoice_entry_id DESC
                LIMIT 3
            ")->result_array();
            foreach ($rows as $r) {
                $inv = trim((string)($r['invoice_no'] ?? ''));
                $chips[] = array(
                    'seed_type' => 'grn',
                    'seed_id'   => intval($r['product_invoice_entry_id']),
                    'query'     => $inv,
                    'tag'       => 'GRN Inv',
                    'label'     => 'Inv ' . $inv,
                    'sub'       => trim((string)($r['supplier_name'] ?? '')),
                );
            }
        }

        return $chips;
    }

    /**
     * Pick a default latest active seed so the page opens with a live end-to-end chain.
     */
    public function get_default_seed()
    {
        if ($this->has_table('dispatch')) {
            $r = $this->db->query("
                SELECT D.dispatch_id, D.dispatch_no, D.fin_year
                FROM dispatch D
                INNER JOIN dispatch_details DD ON DD.dispatch_id = D.dispatch_id
                WHERE COALESCE(D.is_it_cancel, 0) = 0
                ORDER BY (CASE WHEN COALESCE(DD.spool_ids, '') != '' THEN 1 ELSE 0 END) DESC, D.dispatch_id DESC
                LIMIT 1
            ")->row_array();
            if (!empty($r)) {
                return array(
                    'seed_type' => 'dispatch',
                    'seed_id'   => intval($r['dispatch_id']),
                    'query'     => $this->format_invoice_no($r['dispatch_no'], $r['fin_year']),
                );
            }
        }
        if ($this->has_table('production_plan')) {
            $r = $this->db->query("SELECT plan_id, plan_code FROM production_plan ORDER BY plan_id DESC LIMIT 1")->row_array();
            if (!empty($r)) {
                return array('seed_type' => 'plan', 'seed_id' => intval($r['plan_id']), 'query' => (string)$r['plan_code']);
            }
        }
        if ($this->has_table('customer_schedule')) {
            $r = $this->db->query("SELECT schedule_id, customer_po FROM customer_schedule WHERE status='Active' ORDER BY schedule_id DESC LIMIT 1")->row_array();
            if (!empty($r)) {
                return array('seed_type' => 'order', 'seed_id' => intval($r['schedule_id']), 'query' => (string)$r['customer_po']);
            }
        }
        if ($this->has_table('qc_rm_inspection')) {
            $r = $this->db->query("SELECT id, rm_qc_no FROM qc_rm_inspection WHERE status='Active' ORDER BY id DESC LIMIT 1")->row_array();
            if (!empty($r)) {
                return array('seed_type' => 'rm_qc', 'seed_id' => intval($r['id']), 'query' => (string)$r['rm_qc_no']);
            }
        }
        return null;
    }

    /**
     * Unified Search across all 8 stages.
     * Supports Customer PO, Dispatch Invoice No, Spool No, Production Plan Code,
     * Heat No, RM QC No, Purchase Invoice No, PO No, Store Issue No, Customer/Supplier Name.
     */
    public function search_candidates($q)
    {
        $q = trim((string)$q);
        if ($q === '') {
            return array();
        }
        $q_lower = strtolower($q);
        $like = '%' . $this->db->escape_like_str($q) . '%';
        $digits_only = preg_replace('/[^0-9]/', '', $q);
        $num_val = ($digits_only !== '' && strlen($digits_only) <= 9) ? intval($digits_only) : 0;

        $candidates = array();

        // 1. Customer Orders
        if ($this->has_table('customer_schedule')) {
            $rows = $this->db->query("
                SELECT CS.schedule_id, CS.customer_po, CS.customer_po_date, CS.total_amt,
                       COALESCE(C.name, '') AS customer_name
                FROM customer_schedule CS
                LEFT JOIN customer C ON C.id = CS.customer_id
                WHERE CS.customer_po LIKE ? ESCAPE '!'
                   OR C.name LIKE ? ESCAPE '!'
                   OR CAST(CS.schedule_id AS CHAR) = ?
                ORDER BY CS.schedule_id DESC
                LIMIT 8
            ", array($like, $like, $q))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['customer_po'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'order',
                    'seed_id'   => intval($r['schedule_id']),
                    'badge'     => 'Customer Order',
                    'stage_no'  => 1,
                    'title'     => 'PO: ' . (trim((string)$r['customer_po']) ?: ('#' . $r['schedule_id'])),
                    'subtitle'  => trim((string)$r['customer_name']) . ' · ' . ($r['customer_po_date'] ?: ''),
                    'date'      => (string)($r['customer_po_date'] ?? ''),
                    'score'     => $exact ? 100 : 75,
                );
            }
        }

        // 2. Production Plans
        if ($this->has_table('production_plan')) {
            $rows = $this->db->query("
                SELECT plan_id, plan_code, spec_label, order_ref, lot_no, status, save_date
                FROM production_plan
                WHERE plan_code LIKE ? ESCAPE '!'
                   OR order_ref LIKE ? ESCAPE '!'
                   OR lot_no LIKE ? ESCAPE '!'
                   OR spec_label LIKE ? ESCAPE '!'
                ORDER BY plan_id DESC
                LIMIT 8
            ", array($like, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['plan_code'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'plan',
                    'seed_id'   => intval($r['plan_id']),
                    'badge'     => 'Production Plan',
                    'stage_no'  => 2,
                    'title'     => trim((string)$r['plan_code']) ?: ('Plan #' . $r['plan_id']),
                    'subtitle'  => trim((string)$r['spec_label']) . ' (' . trim((string)$r['status']) . ')',
                    'date'      => substr((string)($r['save_date'] ?? ''), 0, 10),
                    'score'     => $exact ? 100 : 78,
                );
            }
        }

        // 3. FG Spools & FG QC Batches
        if ($this->has_table('qc_test1') && $this->has_table('qc_log_test')) {
            $rows = $this->db->query("
                SELECT T.id, T.coil_no, T.coil_weight, T.qc_decision, T.dispatch_id,
                       L.id AS log_id, L.qc_batch_no, L.entry_date, L.construction, L.finish_size
                FROM qc_test1 T
                LEFT JOIN qc_log_test L ON L.id = T.qc_log_test_id
                WHERE T.coil_no LIKE ? ESCAPE '!'
                   OR L.qc_batch_no LIKE ? ESCAPE '!'
                ORDER BY T.id DESC
                LIMIT 10
            ", array($like, $like))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['coil_no'])) === $q_lower || strtolower(trim((string)$r['qc_batch_no'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'spool',
                    'seed_id'   => intval($r['id']),
                    'badge'     => 'FG Spool / QC',
                    'stage_no'  => 8,
                    'title'     => 'Spool ' . trim((string)$r['coil_no']) . ' (' . trim((string)$r['qc_batch_no']) . ')',
                    'subtitle'  => number_format(floatval($r['coil_weight']), 2) . ' Kg · ' . ($r['qc_decision'] ?: 'Pass') . ($r['dispatch_id'] > 0 ? ' · Dispatched' : ' · In Stock'),
                    'date'      => (string)($r['entry_date'] ?? ''),
                    'score'     => $exact ? 98 : 76,
                );
            }
        }

        // 4. Dispatches (Invoice No, Vehicle, LR, Spool Nos, Customer)
        if ($this->has_table('dispatch')) {
            $rows = $this->db->query("
                SELECT DISTINCT D.dispatch_id, D.dispatch_no, D.fin_year, D.entry_date, D.vehicle_no, D.grandtotal, D.is_it_cancel,
                       COALESCE(C.name, '') AS customer_name
                FROM dispatch D
                LEFT JOIN customer C ON C.id = D.customer_id
                LEFT JOIN dispatch_details DD ON DD.dispatch_id = D.dispatch_id
                WHERE CAST(D.dispatch_no AS CHAR) = ?
                   OR (? > 0 AND D.dispatch_no = ?)
                   OR D.vehicle_no LIKE ? ESCAPE '!'
                   OR D.lr_no LIKE ? ESCAPE '!'
                   OR D.eway_bill_no LIKE ? ESCAPE '!'
                   OR D.tc_no LIKE ? ESCAPE '!'
                   OR DD.spool_nos LIKE ? ESCAPE '!'
                   OR DD.spool_batch_no LIKE ? ESCAPE '!'
                   OR C.name LIKE ? ESCAPE '!'
                ORDER BY D.dispatch_id DESC
                LIMIT 8
            ", array($q, $num_val, $num_val, $like, $like, $like, $like, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $inv_disp = $this->format_invoice_no($r['dispatch_no'], $r['fin_year']);
                $exact = (strtolower($inv_disp) === $q_lower || (string)$r['dispatch_no'] === $q || ($num_val > 0 && intval($r['dispatch_no']) === $num_val && stripos($q, 'inv') !== false));
                $candidates[] = array(
                    'seed_type' => 'dispatch',
                    'seed_id'   => intval($r['dispatch_id']),
                    'badge'     => 'Dispatch Invoice',
                    'stage_no'  => 8,
                    'title'     => $inv_disp . ' (#' . intval($r['dispatch_no']) . ')',
                    'subtitle'  => trim((string)$r['customer_name']) . ' · ' . ($r['entry_date'] ?: '') . (intval($r['is_it_cancel']) === 1 ? ' · CANCELLED' : ''),
                    'date'      => (string)($r['entry_date'] ?? ''),
                    'score'     => $exact ? 99 : 74,
                );
            }
        }

        // 5. Incoming RM QC & Heat Nos
        if ($this->has_table('qc_rm_inspection')) {
            $rows = $this->db->query("
                SELECT DISTINCT Q.id, Q.rm_qc_no, Q.heat_no, Q.tc_no, Q.invoice_no, Q.inspection_date,
                       Q.material_type, Q.nominal_dia, Q.overall_status,
                       (SELECT GROUP_CONCAT(DISTINCT NULLIF(C.heat_no,'') SEPARATOR ', ')
                        FROM qc_rm_inspection_coils C WHERE C.rm_qc_id = Q.id) AS coil_heats
                FROM qc_rm_inspection Q
                LEFT JOIN qc_rm_inspection_coils C ON C.rm_qc_id = Q.id
                WHERE Q.rm_qc_no LIKE ? ESCAPE '!'
                   OR Q.heat_no LIKE ? ESCAPE '!'
                   OR Q.tc_no LIKE ? ESCAPE '!'
                   OR Q.invoice_no LIKE ? ESCAPE '!'
                   OR C.heat_no LIKE ? ESCAPE '!'
                   OR C.coil_no LIKE ? ESCAPE '!'
                ORDER BY Q.id DESC
                LIMIT 8
            ", array($like, $like, $like, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $heats = trim((string)($r['heat_no'] ?: ($r['coil_heats'] ?? '')));
                $exact = (strtolower(trim((string)$r['rm_qc_no'])) === $q_lower || strtolower($heats) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'rm_qc',
                    'seed_id'   => intval($r['id']),
                    'badge'     => 'Incoming RM QC',
                    'stage_no'  => 5,
                    'title'     => trim((string)$r['rm_qc_no']) . ($heats !== '' ? ' · ' . $heats : ''),
                    'subtitle'  => trim((string)$r['material_type']) . ' ' . number_format(floatval($r['nominal_dia']), 3) . ' mm · Inv ' . ($r['invoice_no'] ?: '—'),
                    'date'      => (string)($r['inspection_date'] ?? ''),
                    'score'     => $exact ? 99 : 77,
                );
            }
        }

        // 6. RM Purchase Orders
        if ($this->has_table('po_entry')) {
            $rows = $this->db->query("
                SELECT po_id, po_no, po_date, s_name, grandtotal
                FROM po_entry
                WHERE po_no LIKE ? ESCAPE '!'
                   OR s_name LIKE ? ESCAPE '!'
                   OR indent_ref LIKE ? ESCAPE '!'
                ORDER BY po_id DESC
                LIMIT 6
            ", array($like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['po_no'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'po',
                    'seed_id'   => intval($r['po_id']),
                    'badge'     => 'RM Purchase Order',
                    'stage_no'  => 3,
                    'title'     => 'PO ' . trim((string)$r['po_no']),
                    'subtitle'  => trim((string)$r['s_name']) . ' · ' . ($r['po_date'] ?: ''),
                    'date'      => (string)($r['po_date'] ?? ''),
                    'score'     => $exact ? 99 : 72,
                );
            }
        }

        // 7. RM Purchase Invoices / GRN
        if ($this->has_table('product_invoice_entry')) {
            $rows = $this->db->query("
                SELECT I.product_invoice_entry_id, I.invoice_no, I.product_invoice_save_no, I.invoice_date,
                       COALESCE(S.name, '') AS supplier_name
                FROM product_invoice_entry I
                LEFT JOIN supplier S ON S.id = I.supplier_id
                WHERE I.invoice_no LIKE ? ESCAPE '!'
                   OR I.product_invoice_save_no LIKE ? ESCAPE '!'
                   OR I.po_ref_no LIKE ? ESCAPE '!'
                   OR I.vehicle_no LIKE ? ESCAPE '!'
                   OR S.name LIKE ? ESCAPE '!'
                ORDER BY I.product_invoice_entry_id DESC
                LIMIT 6
            ", array($like, $like, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['invoice_no'])) === $q_lower || strtolower(trim((string)$r['product_invoice_save_no'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'grn',
                    'seed_id'   => intval($r['product_invoice_entry_id']),
                    'badge'     => 'RM GRN / Invoice',
                    'stage_no'  => 4,
                    'title'     => 'Inv ' . trim((string)$r['invoice_no']),
                    'subtitle'  => trim((string)$r['supplier_name']) . ' · ' . ($r['invoice_date'] ?: ''),
                    'date'      => (string)($r['invoice_date'] ?? ''),
                    'score'     => $exact ? 97 : 71,
                );
            }
        }

        // 8. Store Issue Slips
        if ($this->has_table('indent_store_req')) {
            $rows = $this->db->query("
                SELECT DISTINCT R.indent_store_req_id, R.indent_no, R.entry_date, R.indentor, R.work_order_no
                FROM indent_store_req R
                LEFT JOIN indent_store_req_details D ON D.indent_store_req_id = R.indent_store_req_id
                WHERE R.indent_no LIKE ? ESCAPE '!'
                   OR R.work_order_no LIKE ? ESCAPE '!'
                   OR R.indentor LIKE ? ESCAPE '!'
                   OR D.lotno LIKE ? ESCAPE '!'
                ORDER BY R.indent_store_req_id DESC
                LIMIT 5
            ", array($like, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $exact = (strtolower(trim((string)$r['indent_no'])) === $q_lower);
                $candidates[] = array(
                    'seed_type' => 'issue',
                    'seed_id'   => intval($r['indent_store_req_id']),
                    'badge'     => 'Store Issue',
                    'stage_no'  => 6,
                    'title'     => 'Issue #' . trim((string)$r['indent_no']),
                    'subtitle'  => 'By ' . ($r['indentor'] ?: '—') . ' · ' . ($r['entry_date'] ?: ''),
                    'date'      => (string)($r['entry_date'] ?? ''),
                    'score'     => $exact ? 92 : 65,
                );
            }
        }

        // 9. Production Entries
        if ($this->has_table('production_entry')) {
            $rows = $this->db->query("
                SELECT PE.entry_id, PE.entry_date, PE.shift, PE.spec_label, PE.total_qty, PE.remarks,
                       COALESCE(M.name, '') AS mc_name
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE CAST(PE.entry_id AS CHAR) = ?
                   OR PE.spec_label LIKE ? ESCAPE '!'
                   OR PE.remarks LIKE ? ESCAPE '!'
                   OR PE.operator_id LIKE ? ESCAPE '!'
                ORDER BY PE.entry_id DESC
                LIMIT 6
            ", array($q, $like, $like, $like))->result_array();
            foreach ($rows as $r) {
                $candidates[] = array(
                    'seed_type' => 'prod',
                    'seed_id'   => intval($r['entry_id']),
                    'badge'     => 'Production Entry',
                    'stage_no'  => 7,
                    'title'     => 'Prod #' . intval($r['entry_id']) . ' · ' . ($r['mc_name'] ?: 'Machine'),
                    'subtitle'  => trim((string)$r['spec_label']) . ' · ' . number_format(floatval($r['total_qty']), 1) . ' Kg',
                    'date'      => (string)($r['entry_date'] ?? ''),
                    'score'     => ((string)$r['entry_id'] === $q) ? 90 : 62,
                );
            }
        }

        // Sort by score DESC, then stage_no ASC
        usort($candidates, function ($a, $b) {
            if ($a['score'] !== $b['score']) {
                return $b['score'] - $a['score'];
            }
            return $a['stage_no'] - $b['stage_no'];
        });

        return array_slice($candidates, 0, 20);
    }

    /**
     * Build the full 8-stage traceability chain + missing-link gap analysis from any starting seed.
     */
    public function build_trace_chain($seed_type, $seed_id)
    {
        $seed_type = strtolower(trim((string)$seed_type));
        $seed_id = intval($seed_id);

        $ids = array(
            'schedule'        => array(),
            'schedule_detail' => array(),
            'plan'            => array(),
            'design'          => array(),
            'fg_product'      => array(),
            'rm_product'      => array(),
            'po'              => array(),
            'po_detail'       => array(),
            'inv'             => array(),
            'inv_detail'      => array(),
            'rm_qc'           => array(),
            'issue'           => array(),
            'prod'            => array(),
            'qc_log'          => array(),
            'spool'           => array(),
            'dispatch'        => array(),
        );

        $add_id = function ($bucket, $val) use (&$ids) {
            $v = intval($val);
            if ($v > 0) {
                $ids[$bucket][$v] = $v;
            }
        };

        $add_csv = function ($bucket, $csv) use ($add_id) {
            if (empty($csv)) {
                return;
            }
            foreach (explode(',', (string)$csv) as $part) {
                $add_id($bucket, trim($part));
            }
        };

        // Seed bootstrap
        switch ($seed_type) {
            case 'order':    $add_id('schedule', $seed_id); break;
            case 'plan':     $add_id('plan', $seed_id); break;
            case 'po':       $add_id('po', $seed_id); break;
            case 'grn':      $add_id('inv', $seed_id); break;
            case 'rm_qc':    $add_id('rm_qc', $seed_id); break;
            case 'issue':    $add_id('issue', $seed_id); break;
            case 'prod':     $add_id('prod', $seed_id); break;
            case 'spool':    $add_id('spool', $seed_id); break;
            case 'fg_qc':    $add_id('qc_log', $seed_id); break;
            case 'dispatch': $add_id('dispatch', $seed_id); break;
        }

        // Helper for safe IN clauses
        $in_sql = function ($arr) {
            $vals = array_values(array_filter(array_map('intval', $arr), function ($v) { return $v > 0; }));
            return empty($vals) ? '' : implode(',', $vals);
        };

        // ============================================================
        // PASS 1: Expand FG/Order/Plan/Production/QC/Dispatch Graph
        // ============================================================

        // 1A. From Dispatch -> Schedule, Spools, QC Log
        if (!empty($ids['dispatch']) && $this->has_table('dispatch_details')) {
            $in = $in_sql($ids['dispatch']);
            $drows = $this->db->query("SELECT * FROM dispatch_details WHERE dispatch_id IN ($in)")->result_array();
            foreach ($drows as $dr) {
                $add_id('schedule', $dr['customer_schedule_id'] ?? 0);
                $add_id('schedule_detail', $dr['customer_schedule_details_id'] ?? 0);
                $add_id('fg_product', $dr['product_id'] ?? 0);
                $add_csv('spool', $dr['spool_ids'] ?? '');
            }
            if ($this->has_table('dispatch')) {
                $dh = $this->db->query("SELECT customer_schedule_id FROM dispatch WHERE dispatch_id IN ($in)")->result_array();
                foreach ($dh as $r) {
                    $add_id('schedule', $r['customer_schedule_id'] ?? 0);
                }
            }
            if ($this->has_table('qc_test1')) {
                $srows = $this->db->query("SELECT id, qc_log_test_id, prod_entry_id FROM qc_test1 WHERE dispatch_id IN ($in)")->result_array();
                foreach ($srows as $sr) {
                    $add_id('spool', $sr['id']);
                    $add_id('qc_log', $sr['qc_log_test_id']);
                    $add_id('prod', $sr['prod_entry_id']);
                }
            }
        }

        // 1B. From Spool -> QC Log, Production, Dispatch
        if (!empty($ids['spool']) && $this->has_table('qc_test1')) {
            $in = $in_sql($ids['spool']);
            $srows = $this->db->query("SELECT * FROM qc_test1 WHERE id IN ($in)")->result_array();
            foreach ($srows as $sr) {
                $add_id('qc_log', $sr['qc_log_test_id'] ?? 0);
                $add_id('prod', $sr['prod_entry_id'] ?? 0);
                $add_id('dispatch', $sr['dispatch_id'] ?? 0);
            }
        }

        // 1C. From QC Log -> Production, Plan, FG Product, Spools
        if (!empty($ids['qc_log']) && $this->has_table('qc_log_test')) {
            $in = $in_sql($ids['qc_log']);
            $lrows = $this->db->query("SELECT * FROM qc_log_test WHERE id IN ($in)")->result_array();
            foreach ($lrows as $lr) {
                $add_id('prod', $lr['prod_entry_id'] ?? 0);
                $add_id('plan', $lr['plan_id'] ?? 0);
                $add_id('fg_product', $lr['product_id'] ?? 0);
            }
            if ($this->has_table('qc_test1')) {
                $srows = $this->db->query("SELECT id, dispatch_id FROM qc_test1 WHERE qc_log_test_id IN ($in)")->result_array();
                foreach ($srows as $sr) {
                    $add_id('spool', $sr['id']);
                    $add_id('dispatch', $sr['dispatch_id']);
                }
            }
        }

        // 1D. From Production Entry -> Plan, Design, BOM RM Products, FG QC
        if (!empty($ids['prod']) && $this->has_table('production_entry')) {
            $in = $in_sql($ids['prod']);
            $prows = $this->db->query("SELECT entry_id, plan_id, design_id, bom_consumption_json FROM production_entry WHERE entry_id IN ($in)")->result_array();
            foreach ($prows as $pr) {
                $add_id('plan', $pr['plan_id'] ?? 0);
                $add_id('design', $pr['design_id'] ?? 0);
                $this->extract_bom_json_products($pr['bom_consumption_json'] ?? '', $ids);
            }
        }

        // 1E. From Schedule / Schedule Details -> Production Plan & Dispatch
        if (!empty($ids['schedule']) && $this->has_table('customer_schedule_details')) {
            $in = $in_sql($ids['schedule']);
            $sdrows = $this->db->query("SELECT details_id, schedule_id, product_id FROM customer_schedule_details WHERE schedule_id IN ($in)")->result_array();
            foreach ($sdrows as $sd) {
                $add_id('schedule_detail', $sd['details_id']);
                $add_id('fg_product', $sd['product_id']);
            }
        }
        if (!empty($ids['schedule_detail']) && $this->has_table('customer_schedule_details')) {
            $in = $in_sql($ids['schedule_detail']);
            $sdrows = $this->db->query("SELECT details_id, schedule_id, product_id FROM customer_schedule_details WHERE details_id IN ($in)")->result_array();
            foreach ($sdrows as $sd) {
                $add_id('schedule', $sd['schedule_id']);
                $add_id('fg_product', $sd['product_id']);
            }
        }
        if (!empty($ids['schedule_detail']) && $this->has_table('production_plan')) {
            $conds = array();
            foreach ($ids['schedule_detail'] as $sdid) {
                $conds[] = "FIND_IN_SET(" . intval($sdid) . ", REPLACE(COALESCE(schedule_detail_ids,''), ' ', '')) > 0";
            }
            if (!empty($conds)) {
                $plrows = $this->db->query("SELECT plan_id FROM production_plan WHERE " . implode(' OR ', $conds))->result_array();
                foreach ($plrows as $pl) {
                    $add_id('plan', $pl['plan_id']);
                }
            }
        }

        // 1F. From RM Seeds (PO / GRN / RM QC / Issue) -> Collect RM Product IDs & Upstream Chain
        if (!empty($ids['rm_qc']) && $this->has_table('qc_rm_inspection')) {
            $in = $in_sql($ids['rm_qc']);
            $qrows = $this->db->query("SELECT id, invoice_id, invoice_details_id, po_id, product_id FROM qc_rm_inspection WHERE id IN ($in)")->result_array();
            foreach ($qrows as $qr) {
                $add_id('inv', $qr['invoice_id'] ?? 0);
                $add_id('inv_detail', $qr['invoice_details_id'] ?? 0);
                $add_id('po_detail', $qr['po_id'] ?? 0);
                $add_id('rm_product', $qr['product_id'] ?? 0);
            }
        }
        if (!empty($ids['inv']) && $this->has_table('product_invoice_entry_details')) {
            $in = $in_sql($ids['inv']);
            $irows = $this->db->query("SELECT details_id, product_invoice_entry_id, product_id, poid FROM product_invoice_entry_details WHERE product_invoice_entry_id IN ($in)")->result_array();
            foreach ($irows as $ir) {
                $add_id('inv_detail', $ir['details_id']);
                $add_id('rm_product', $ir['product_id']);
                $add_id('po_detail', $ir['poid']);
            }
        }
        if (!empty($ids['po']) && $this->has_table('po_entry_details')) {
            $in = $in_sql($ids['po']);
            $pdrows = $this->db->query("SELECT po_entry_details_id, po_entry_id, product_id FROM po_entry_details WHERE po_entry_id IN ($in)")->result_array();
            foreach ($pdrows as $pdr) {
                $add_id('po_detail', $pdr['po_entry_details_id']);
                $add_id('rm_product', $pdr['product_id']);
            }
        }
        if (!empty($ids['issue']) && $this->has_table('indent_store_req_details')) {
            $in = $in_sql($ids['issue']);
            $isrows = $this->db->query("SELECT product_id FROM indent_store_req_details WHERE indent_store_req_id IN ($in)")->result_array();
            foreach ($isrows as $isr) {
                $add_id('rm_product', $isr['product_id']);
            }
        }

        // If we started from an RM seed (PO / GRN / RM QC / Issue) and have no FG/Plan yet,
        // trace forward from RM product -> production_entry (bom_consumption_json) / production_plan / product_design!
        if (empty($ids['plan']) && empty($ids['prod']) && !empty($ids['rm_product'])) {
            if ($this->has_table('production_entry')) {
                $all_pe = $this->db->query("SELECT entry_id, plan_id, design_id, bom_consumption_json FROM production_entry WHERE bom_consumption_json IS NOT NULL AND bom_consumption_json != '' ORDER BY entry_id DESC LIMIT 200")->result_array();
                foreach ($all_pe as $pe) {
                    $decoded = json_decode((string)$pe['bom_consumption_json'], true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $line) {
                            if (strtoupper((string)($line['action'] ?? '')) === 'SUB' && isset($ids['rm_product'][intval($line['product_id'] ?? 0)])) {
                                $add_id('prod', $pe['entry_id']);
                                $add_id('plan', $pe['plan_id'] ?? 0);
                                $add_id('design', $pe['design_id'] ?? 0);
                                break;
                            }
                        }
                    }
                }
            }
            if (empty($ids['plan']) && $this->has_table('production_plan')) {
                $rm_in = $in_sql($ids['rm_product']);
                $plrows = $this->db->query("SELECT plan_id, design_id FROM production_plan WHERE in_product_id IN ($rm_in)")->result_array();
                foreach ($plrows as $pl) {
                    $add_id('plan', $pl['plan_id']);
                    $add_id('design', $pl['design_id'] ?? 0);
                }
            }
        }

        // ============================================================
        // PASS 2: Full Bidirectional Expansion from Plans & Orders
        // ============================================================
        if (!empty($ids['plan']) && $this->has_table('production_plan')) {
            $in = $in_sql($ids['plan']);
            $plrows = $this->db->query("SELECT * FROM production_plan WHERE plan_id IN ($in)")->result_array();
            foreach ($plrows as $pl) {
                $add_id('design', $pl['design_id'] ?? 0);
                $add_id('fg_product', $pl['out_product_id'] ?? 0);
                $add_id('rm_product', $pl['in_product_id'] ?? 0);
                // Only add linked schedules if we didn't specifically seed a single customer order/dispatch
                if (!in_array($seed_type, array('order', 'dispatch'), true)) {
                    $add_csv('schedule_detail', $pl['schedule_detail_ids'] ?? '');
                } elseif (empty($ids['schedule_detail'])) {
                    $add_csv('schedule_detail', $pl['schedule_detail_ids'] ?? '');
                }
            }
            // Pull all production entries on these plans (unless seeded on a single spool/prod)
            if ($this->has_table('production_entry')) {
                $pe_rows = $this->db->query("SELECT entry_id, design_id, bom_consumption_json FROM production_entry WHERE plan_id IN ($in) ORDER BY entry_date DESC, entry_id DESC")->result_array();
                foreach ($pe_rows as $pe) {
                    $add_id('prod', $pe['entry_id']);
                    $add_id('design', $pe['design_id'] ?? 0);
                    $this->extract_bom_json_products($pe['bom_consumption_json'] ?? '', $ids);
                }
            }
        }

        // Re-sync schedule_detail -> schedule & FG products
        if (!empty($ids['schedule_detail']) && $this->has_table('customer_schedule_details')) {
            $in = $in_sql($ids['schedule_detail']);
            $sdrows = $this->db->query("SELECT details_id, schedule_id, product_id FROM customer_schedule_details WHERE details_id IN ($in)")->result_array();
            foreach ($sdrows as $sd) {
                $add_id('schedule', $sd['schedule_id']);
                $add_id('fg_product', $sd['product_id']);
            }
        }

        // From Production Entries -> FG QC Logs & Spools
        if (!empty($ids['prod']) && $this->has_table('qc_log_test')) {
            $in = $in_sql($ids['prod']);
            $lrows = $this->db->query("SELECT id FROM qc_log_test WHERE prod_entry_id IN ($in)")->result_array();
            foreach ($lrows as $lr) {
                $add_id('qc_log', $lr['id']);
            }
        }
        if (!empty($ids['plan']) && $this->has_table('qc_log_test')) {
            $in = $in_sql($ids['plan']);
            $lrows = $this->db->query("SELECT id FROM qc_log_test WHERE plan_id IN ($in)")->result_array();
            foreach ($lrows as $lr) {
                $add_id('qc_log', $lr['id']);
            }
        }
        if (!empty($ids['qc_log']) && $this->has_table('qc_test1')) {
            $in = $in_sql($ids['qc_log']);
            $srows = $this->db->query("SELECT id, dispatch_id FROM qc_test1 WHERE qc_log_test_id IN ($in)")->result_array();
            foreach ($srows as $sr) {
                $add_id('spool', $sr['id']);
                if (!in_array($seed_type, array('order', 'dispatch'), true) || empty($ids['dispatch'])) {
                    $add_id('dispatch', $sr['dispatch_id']);
                }
            }
        }

        // From Schedule / Schedule Details -> Dispatches
        if (!empty($ids['schedule']) && $this->has_table('dispatch_details')) {
            $in = $in_sql($ids['schedule']);
            $ddrows = $this->db->query("SELECT dispatch_id, spool_ids FROM dispatch_details WHERE customer_schedule_id IN ($in)")->result_array();
            foreach ($ddrows as $dd) {
                if ($seed_type !== 'dispatch') {
                    $add_id('dispatch', $dd['dispatch_id']);
                }
                $add_csv('spool', $dd['spool_ids'] ?? '');
            }
        }

        // Resolve BOM Design fallback if design_id is missing but FG product is known
        if (empty($ids['design']) && !empty($ids['fg_product']) && $this->has_table('product_design')) {
            $in = $in_sql($ids['fg_product']);
            $drows = $this->db->query("SELECT id FROM product_design WHERE fg_product_id IN ($in) AND status = 'Active' ORDER BY stage_no DESC, id DESC LIMIT 2")->result_array();
            foreach ($drows as $dr) {
                $add_id('design', $dr['id']);
            }
        }

        // Resolve RM Products from BOM items (explicit rm_product_id + dia fallback when rm_product_id=0)
        $bom_items = array();
        if (!empty($ids['design']) && $this->has_table('product_design_items')) {
            $in = $in_sql($ids['design']);
            $bom_items = $this->db->query("
                SELECT I.*, P.name AS rm_product_name, P.size AS rm_product_size
                FROM product_design_items I
                LEFT JOIN product P ON P.product_id = I.rm_product_id
                WHERE I.design_id IN ($in)
                ORDER BY I.design_id ASC, I.layer_order ASC
            ")->result_array();
            foreach ($bom_items as $bi) {
                if (intval($bi['rm_product_id'] ?? 0) > 0) {
                    $add_id('rm_product', $bi['rm_product_id']);
                } elseif (floatval($bi['wire_dia_mm'] ?? 0) > 0 && $this->has_table('product')) {
                    // Match active RM wire product by diameter if rm_product_id wasn't linked
                    $dia = floatval($bi['wire_dia_mm']);
                    $mat_hint = (stripos((string)($bi['component_label'] ?? ''), 'SS') !== false) ? 'SS' : 'GI';
                    $mprod = $this->db->query("
                        SELECT product_id FROM product
                        WHERE status = 'Active'
                          AND product_type IN ('RM', 'Raw Material')
                          AND ABS(CAST(NULLIF(size,'') AS DECIMAL(10,3)) - ?) <= 0.005
                          AND name LIKE ?
                        ORDER BY product_id ASC
                        LIMIT 2
                    ", array($dia, '%' . $mat_hint . '%'))->result_array();
                    foreach ($mprod as $mp) {
                        $add_id('rm_product', $mp['product_id']);
                    }
                }
            }
        }

        // ============================================================
        // PASS 3: Expand Upstream RM Side (WIP Issue, RM QC, GRN, PO)
        // ============================================================
        if (!empty($ids['rm_product'])) {
            $rm_in = $in_sql($ids['rm_product']);

            // Store Issue Slips
            if ($this->has_table('indent_store_req_details')) {
                $isrows = $this->db->query("SELECT DISTINCT indent_store_req_id FROM indent_store_req_details WHERE product_id IN ($rm_in)")->result_array();
                foreach ($isrows as $isr) {
                    $add_id('issue', $isr['indent_store_req_id']);
                }
            }

            // Incoming RM QC
            if ($this->has_table('qc_rm_inspection')) {
                $qrows = $this->db->query("SELECT id, invoice_id, invoice_details_id, po_id FROM qc_rm_inspection WHERE product_id IN ($rm_in) AND status = 'Active'")->result_array();
                foreach ($qrows as $qr) {
                    $add_id('rm_qc', $qr['id']);
                    $add_id('inv', $qr['invoice_id'] ?? 0);
                    $add_id('inv_detail', $qr['invoice_details_id'] ?? 0);
                    $add_id('po_detail', $qr['po_id'] ?? 0);
                }
            }

            // Purchase Invoices / GRN
            if ($this->has_table('product_invoice_entry_details')) {
                $irows = $this->db->query("SELECT details_id, product_invoice_entry_id, poid FROM product_invoice_entry_details WHERE product_id IN ($rm_in)")->result_array();
                foreach ($irows as $ir) {
                    $add_id('inv_detail', $ir['details_id']);
                    $add_id('inv', $ir['product_invoice_entry_id']);
                    $add_id('po_detail', $ir['poid']);
                }
            }

            // Purchase Orders
            if ($this->has_table('po_entry_details')) {
                $prows = $this->db->query("SELECT po_entry_details_id, po_entry_id FROM po_entry_details WHERE product_id IN ($rm_in)")->result_array();
                foreach ($prows as $pr) {
                    $add_id('po_detail', $pr['po_entry_details_id']);
                    $add_id('po', $pr['po_entry_id']);
                }
            }
        }

        // Resolve any po_detail -> po_entry_id (note: poid may hold po_entry_details_id OR po_entry_id)
        if (!empty($ids['po_detail']) && $this->has_table('po_entry_details')) {
            $pd_in = $in_sql($ids['po_detail']);
            $prows = $this->db->query("SELECT po_entry_id FROM po_entry_details WHERE po_entry_details_id IN ($pd_in) OR po_entry_id IN ($pd_in)")->result_array();
            foreach ($prows as $pr) {
                $add_id('po', $pr['po_entry_id']);
            }
        }

        // ============================================================
        // FETCH FULL STAGE RECORDS & RUN GAP / MISSING-LINK ANALYSIS
        // ============================================================
        $emp_map = $this->get_employee_name_map();

        $stage1 = $this->build_stage_1_orders($ids, $in_sql);
        $stage2 = $this->build_stage_2_plan_bom($ids, $in_sql, $bom_items);
        $stage3 = $this->build_stage_3_rm_po($ids, $in_sql);
        $stage4 = $this->build_stage_4_rm_grn($ids, $in_sql);
        $stage5 = $this->build_stage_5_rm_qc($ids, $in_sql, $stage4);
        $stage6 = $this->build_stage_6_store_wip($ids, $in_sql);
        $stage7 = $this->build_stage_7_production($ids, $in_sql, $emp_map);
        $stage8 = $this->build_stage_8_fg_qc_dispatch($ids, $in_sql, $stage1, $stage7);

        $stages = array($stage1, $stage2, $stage3, $stage4, $stage5, $stage6, $stage7, $stage8);

        // Compute Executive Summary & Mass Balance
        $connected_stages = 0;
        $red_gaps = array();
        $amber_gaps = array();
        foreach ($stages as $st) {
            if (!empty($st['has_data'])) {
                $connected_stages++;
            }
            foreach ($st['gaps'] as $g) {
                $g['stage_no'] = $st['stage_no'];
                $g['stage_title'] = $st['title'];
                if ($g['severity'] === 'red') {
                    $red_gaps[] = $g;
                } else {
                    $amber_gaps[] = $g;
                }
            }
        }

        $overall_status = 'ok';
        $overall_label = 'Complete End-to-End Trace';
        if (count($red_gaps) > 0) {
            $overall_status = 'red';
            $overall_label = count($red_gaps) . ' Critical Gap' . (count($red_gaps) > 1 ? 's' : '') . ' Found';
        } elseif (count($amber_gaps) > 0) {
            $overall_status = 'amber';
            $overall_label = 'Linked with ' . count($amber_gaps) . ' Warning' . (count($amber_gaps) > 1 ? 's' : '');
        }

        $mass_balance = array(
            'order_qty_kg'     => floatval($stage1['metrics']['order_qty_kg'] ?? 0),
            'rm_po_kg'         => floatval($stage3['metrics']['po_qty_kg'] ?? 0),
            'rm_grn_kg'        => floatval($stage4['metrics']['grn_qty_kg'] ?? 0),
            'rm_qc_pass_kg'    => floatval($stage5['metrics']['pass_qty_kg'] ?? 0),
            'wip_issued_kg'    => floatval($stage6['metrics']['issued_qty_kg'] ?? 0),
            'wip_balance_kg'   => floatval($stage6['metrics']['wip_balance_kg'] ?? 0),
            'fg_prod_kg'       => floatval($stage7['metrics']['prod_qty_kg'] ?? 0),
            'fg_scrap_kg'      => floatval($stage7['metrics']['scrap_qty_kg'] ?? 0),
            'fg_qc_pass_kg'    => floatval($stage8['metrics']['qc_pass_kg'] ?? 0),
            'dispatched_kg'    => floatval($stage8['metrics']['dispatched_kg'] ?? 0),
        );

        return array(
            'seed_type'        => $seed_type,
            'seed_id'          => $seed_id,
            'connected_stages' => $connected_stages,
            'total_stages'     => 8,
            'overall_status'   => $overall_status,
            'overall_label'    => $overall_label,
            'red_gaps'         => $red_gaps,
            'amber_gaps'       => $amber_gaps,
            'mass_balance'     => $mass_balance,
            'stages'           => $stages,
        );
    }

    private function extract_bom_json_products($json_str, &$ids)
    {
        if (empty($json_str)) {
            return;
        }
        $decoded = json_decode((string)$json_str, true);
        if (!is_array($decoded)) {
            return;
        }
        foreach ($decoded as $line) {
            $pid = intval($line['product_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            $act = strtoupper((string)($line['action'] ?? ''));
            if ($act === 'SUB') {
                $ids['rm_product'][$pid] = $pid;
            } elseif ($act === 'ADD') {
                $ids['fg_product'][$pid] = $pid;
            }
        }
    }

    private function get_employee_name_map()
    {
        $map = array();
        if (!$this->has_table('employee')) {
            return $map;
        }
        $cid = $this->cid();
        $rows = $this->db->query("
            SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
            FROM employee
            WHERE emp_code != '' AND (company_id = ? OR company_id = 0 OR company_id IS NULL)
        ", array($cid))->result_array();
        foreach ($rows as $r) {
            $code = trim((string)$r['emp_code']);
            if ($code !== '') {
                $map[$code] = trim((string)$r['full_name']) ?: $code;
            }
        }
        return $map;
    }

    /* ==================== STAGE 1: CUSTOMER ORDER ==================== */
    private function build_stage_1_orders($ids, $in_sql)
    {
        $rows = array();
        $gaps = array();
        $tot_qty = 0.0;
        $tot_mtr = 0.0;
        $tot_send = 0.0;
        $tot_amt = 0.0;

        if (!empty($ids['schedule']) && $this->has_table('customer_schedule') && $this->has_table('customer_schedule_details')) {
            $in = $in_sql($ids['schedule']);
            $rows = $this->db->query("
                SELECT CS.schedule_id, CS.customer_po, CS.customer_po_date, CS.schedule_save_date,
                       CS.type_of_bill, CS.total_amt, CS.status, CS.priority AS hdr_priority,
                       COALESCE(C.name, 'Unknown Customer') AS customer_name,
                       COALESCE(C.city, '') AS customer_city,
                       CSD.details_id, CSD.product_id, CSD.rate, CSD.order_qty, CSD.order_mtr,
                       CSD.unit, CSD.amt, CSD.from_date, CSD.to_date, CSD.send_qty, CSD.packing_type,
                       COALESCE(P.name, CONCAT('Product #', CSD.product_id)) AS product_name,
                       COALESCE(P.size, '') AS product_size,
                       COALESCE(PG.name, '') AS grade_name
                FROM customer_schedule CS
                INNER JOIN customer_schedule_details CSD ON CSD.schedule_id = CS.schedule_id
                LEFT JOIN customer C ON C.id = CS.customer_id
                LEFT JOIN product P ON P.product_id = CSD.product_id
                LEFT JOIN product_grade PG ON PG.id = CSD.product_grade
                WHERE CS.schedule_id IN ($in)
                ORDER BY CS.schedule_id DESC, CSD.details_id ASC
            ")->result_array();

            foreach ($rows as &$r) {
                $oq = floatval($r['order_qty'] ?? 0);
                $sq = floatval($r['send_qty'] ?? 0);
                $om = floatval($r['order_mtr'] ?? 0);
                $am = floatval($r['amt'] ?? 0);
                $tot_qty += $oq;
                $tot_mtr += $om;
                $tot_send += $sq;
                $tot_amt += $am;
                $r['pending_qty'] = max(0, $oq - $sq);

                if (trim((string)($r['customer_po'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Customer PO Number missing on Order #' . intval($r['schedule_id']),
                        'detail'       => 'Order has no Customer PO reference number. Add the PO reference for audit & dispatch invoice printing.',
                        'action_label' => 'Edit Order #' . intval($r['schedule_id']),
                        'route'        => 'Dispatch/add_schedule/' . intval($r['schedule_id']),
                    );
                }
                if ($r['pending_qty'] > 0 && !empty($r['to_date']) && $r['to_date'] !== '0000-00-00' && $r['to_date'] < date('Y-m-d')) {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Order PO ' . ($r['customer_po'] ?: '#' . $r['schedule_id']) . ' overdue',
                        'detail'       => 'Due date ' . $r['to_date'] . ' has passed with ' . number_format($r['pending_qty'], 2) . ' Kg still pending dispatch.',
                        'action_label' => 'Create Dispatch',
                        'route'        => 'Dispatch/add_dispatch',
                    );
                }
            }
            unset($r);
        }

        if (empty($rows)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Customer Order linked to this lot/chain',
                'detail'       => 'This production/RM chain is not linked to any Customer Order (`customer_schedule`). Either it is stock production, or the Production Plan `schedule_detail_ids` link is missing.',
                'action_label' => 'Open Customer Orders',
                'route'        => 'Dispatch/schedule_list',
            );
        }

        return array(
            'stage_no'    => 1,
            'key'         => 'order',
            'title'       => 'Customer Order',
            'subtitle'    => 'PO & Delivery Schedule',
            'icon'        => '📋',
            'has_data'    => !empty($rows),
            'status'      => $this->calc_stage_status(!empty($rows), $gaps),
            'records'     => $rows,
            'metrics'     => array(
                'count'        => count($rows),
                'order_qty_kg' => $tot_qty,
                'order_mtr'    => $tot_mtr,
                'send_qty_kg'  => $tot_send,
                'pending_kg'   => max(0, $tot_qty - $tot_send),
                'order_amt'    => $tot_amt,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'All Customer Orders', 'route' => 'Dispatch/schedule_list'),
                array('label' => '+ New Order', 'route' => 'Dispatch/add_schedule'),
            ),
        );
    }

    /* ==================== STAGE 2: PRODUCTION PLAN & BOM ==================== */
    private function build_stage_2_plan_bom($ids, $in_sql, $bom_items)
    {
        $plans = array();
        $designs = array();
        $gaps = array();
        $target_qty = 0.0;
        $produced_qty = 0.0;
        $target_mtrs = 0.0;
        $produced_mtrs = 0.0;

        if (!empty($ids['plan']) && $this->has_table('production_plan')) {
            $in = $in_sql($ids['plan']);
            $plans = $this->db->query("
                SELECT PL.*,
                       COALESCE(POUT.name, '') AS out_product_name,
                       COALESCE(PIN.name, '') AS in_product_name
                FROM production_plan PL
                LEFT JOIN product POUT ON POUT.product_id = PL.out_product_id
                LEFT JOIN product PIN ON PIN.product_id = PL.in_product_id
                WHERE PL.plan_id IN ($in)
                ORDER BY PL.plan_id DESC
            ")->result_array();

            foreach ($plans as $pl) {
                $target_qty += floatval($pl['target_qty'] ?? 0);
                $produced_qty += floatval($pl['produced_qty'] ?? 0);
                $target_mtrs += floatval($pl['target_mtrs'] ?? 0);
                $produced_mtrs += floatval($pl['produced_mtrs'] ?? 0);

                if (intval($pl['design_id'] ?? 0) <= 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Plan ' . ($pl['plan_code'] ?: '#' . $pl['plan_id']) . ' has no BOM Design linked',
                        'detail'       => 'Without a `product_design` BOM link, automatic RM wire consumption and weight-per-meter checks cannot run.',
                        'action_label' => 'Open Production Plans',
                        'route'        => 'Production/plan',
                    );
                }
                if (trim((string)($pl['schedule_detail_ids'] ?? '')) === '' && strtolower((string)($pl['plan_source'] ?? '')) === 'customer order') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Plan ' . ($pl['plan_code'] ?: '#' . $pl['plan_id']) . ' missing Order Line IDs',
                        'detail'       => '`schedule_detail_ids` is empty even though plan source is Customer Order.',
                        'action_label' => 'Fix in Production Plan',
                        'route'        => 'Production/plan',
                    );
                }
            }
        }

        if (!empty($ids['design']) && $this->has_table('product_design')) {
            $in = $in_sql($ids['design']);
            $designs = $this->db->query("
                SELECT id, design_code, design_name, stage_no, stage_label, fg_product_id,
                       material_type, grade_name, construction, nominal_dia_mm, lay_direction,
                       lay_length_mm, total_wires, calc_wt_per_mtr_gm, scrap_allowance_pct, status
                FROM product_design
                WHERE id IN ($in)
            ")->result_array();
        }

        $unlinked_bom_rows = 0;
        foreach ($bom_items as $bi) {
            if (intval($bi['rm_product_id'] ?? 0) <= 0) {
                $unlinked_bom_rows++;
            }
        }
        if ($unlinked_bom_rows > 0 && !empty($designs)) {
            $first_did = intval($designs[0]['id']);
            $gaps[] = array(
                'severity'     => 'amber',
                'title'        => $unlinked_bom_rows . ' BOM wire layer(s) not linked to RM Product Master',
                'detail'       => 'In BOM ' . ($designs[0]['design_code'] ?? '#' . $first_did) . ', `rm_product_id` is 0 — traceability matched RM wire by diameter (0.325/0.370 mm). Linking exact RM Product IDs makes stock & cost tracking 100% exact.',
                'action_label' => 'Edit BOM Design',
                'route'        => 'Productdesign/add/' . $first_did,
            );
        }

        if (empty($plans)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Production Plan linked',
                'detail'       => 'No `production_plan` record found for this order/lot. Create or link a Production Plan to connect Customer Order to shopfloor runs.',
                'action_label' => 'Open Production Plan',
                'route'        => 'Production/plan',
            );
        }
        if (empty($designs)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Wire Rope / Strand BOM (`product_design`) found',
                'detail'       => 'No active BOM recipe exists for this finished rope/strand specification. Create the BOM so wire dia, count & weight/mtr are standardized.',
                'action_label' => 'Open BOM Designs',
                'route'        => 'Productdesign/list_all',
            );
        }

        return array(
            'stage_no'    => 2,
            'key'         => 'plan_bom',
            'title'       => 'Production Plan & BOM',
            'subtitle'    => 'Rope/Strand Plan & Wire Recipe',
            'icon'        => '📐',
            'has_data'    => (!empty($plans) || !empty($designs)),
            'status'      => $this->calc_stage_status(!empty($plans), $gaps),
            'records'     => array('plans' => $plans, 'designs' => $designs, 'bom_items' => $bom_items),
            'metrics'     => array(
                'plan_count'    => count($plans),
                'design_count'  => count($designs),
                'target_qty'    => $target_qty,
                'produced_qty'  => $produced_qty,
                'target_mtrs'   => $target_mtrs,
                'produced_mtrs' => $produced_mtrs,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'Production Plan Board', 'route' => 'Production/plan'),
                array('label' => 'BOM Designs', 'route' => 'Productdesign/list_all'),
            ),
        );
    }

    /* ==================== STAGE 3: RM PURCHASE ORDER ==================== */
    private function build_stage_3_rm_po($ids, $in_sql)
    {
        $pos = array();
        $gaps = array();
        $tot_qty = 0.0;
        $tot_amt = 0.0;

        $stage_map = array(
            1  => array('Pending Dept Approval', 'amber'),
            2  => array('Pending GM Approval (Final)', 'amber'),
            3  => array('Rejected', 'red'),
            4  => array('Approved (Ready to Send)', 'ok'),
            5  => array('Sent to Supplier', 'ok'),
            11 => array('Legacy Stage 11 (Bypass to Final)', 'amber'),
        );

        if (!empty($ids['po']) && $this->has_table('po_entry')) {
            $in = $in_sql($ids['po']);
            $rm_filter = '';
            if (!empty($ids['rm_product'])) {
                $rm_filter = ' AND D.product_id IN (' . $in_sql($ids['rm_product']) . ')';
            }
            $rows = $this->db->query("
                SELECT P.po_id, P.po_no, P.po_date, P.supplier_id, P.s_name, P.grandtotal,
                       P.expected_delivery_date, P.payment_terms, P.mtc_required, P.stage, P.status,
                       D.po_entry_details_id, D.product_id, D.goodsdetails, D.hsn, D.qunt, D.rate, D.amount,
                       COALESCE(PR.name, D.goodsdetails) AS product_name,
                       COALESCE(PR.size, '') AS product_size
                FROM po_entry P
                LEFT JOIN po_entry_details D ON D.po_entry_id = P.po_id $rm_filter
                LEFT JOIN product PR ON PR.product_id = D.product_id
                WHERE P.po_id IN ($in)
                ORDER BY P.po_id DESC, D.po_entry_details_id ASC
            ")->result_array();

            $seen_po = array();
            foreach ($rows as $r) {
                $pid = intval($r['po_id']);
                $st = intval($r['stage'] ?? 0);
                $st_info = $stage_map[$st] ?? array('Stage ' . $st, 'amber');
                $r['stage_label'] = $st_info[0];
                $r['stage_tone']  = $st_info[1];
                $pos[] = $r;
                $tot_qty += floatval($r['qunt'] ?? 0);
                $tot_amt += floatval($r['amount'] ?? 0);

                if (!isset($seen_po[$pid])) {
                    $seen_po[$pid] = true;
                    if (in_array($st, array(1, 2, 11), true)) {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'RM PO ' . $r['po_no'] . ' is awaiting approval (' . $st_info[0] . ')',
                            'detail'       => 'Approve this PO at GM Stage 2 (goes straight to Stage 4 Approved) so RM procurement stays on schedule.',
                            'action_label' => 'Approve PO ' . $r['po_no'],
                            'route'        => 'Po/po_action/' . $pid,
                        );
                    } elseif ($st === 3) {
                        $gaps[] = array(
                            'severity'     => 'red',
                            'title'        => 'RM PO ' . $r['po_no'] . ' is Rejected',
                            'detail'       => 'Linked RM Purchase Order was rejected. Raise a replacement PO for the required fine wire.',
                            'action_label' => 'Create New PO',
                            'route'        => 'Po/add',
                        );
                    }
                }
            }
        }

        if (empty($pos)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No RM Purchase Order found for this wire spec',
                'detail'       => 'No `po_entry` found for the required SS/GI fine wire (0.30–0.60 mm). Create an RM Purchase Order or check BOM RM product linkage.',
                'action_label' => 'Create RM PO',
                'route'        => 'Po/add',
            );
        }

        return array(
            'stage_no'    => 3,
            'key'         => 'rm_po',
            'title'       => 'RM Purchase Order',
            'subtitle'    => 'SS / GI Fine Wire Procurement',
            'icon'        => '🛒',
            'has_data'    => !empty($pos),
            'status'      => $this->calc_stage_status(!empty($pos), $gaps),
            'records'     => $pos,
            'metrics'     => array(
                'count'     => count($pos),
                'po_qty_kg' => $tot_qty,
                'po_amt'    => $tot_amt,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'PO Register', 'route' => 'Po/new_po_list'),
                array('label' => '+ Create RM PO', 'route' => 'Po/add'),
            ),
        );
    }

    /* ==================== STAGE 4: RM PURCHASE INVOICE / GRN ==================== */
    private function build_stage_4_rm_grn($ids, $in_sql)
    {
        $rows = array();
        $gaps = array();
        $tot_qty = 0.0;
        $tot_amt = 0.0;
        $pending_qc_lines = array();

        if (!empty($ids['inv']) && $this->has_table('product_invoice_entry')) {
            $in = $in_sql($ids['inv']);
            $rm_filter = '';
            if (!empty($ids['rm_product'])) {
                $rm_filter = ' AND D.product_id IN (' . $in_sql($ids['rm_product']) . ')';
            }
            $rows = $this->db->query("
                SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.product_invoice_save_no,
                       I.vehicle_no, I.lr_no, I.eway_bill_no, I.po_ref_no, I.grandtotal, I.status,
                       I.ext_weight_bridge, I.int_weight_bridge, I.diff_weight_bridge,
                       COALESCE(S.name, '') AS supplier_name,
                       D.details_id, D.product_id, D.lotno, D.net, D.price, D.amount, D.poid,
                       D.total_po_qty, D.qc_check, D.package,
                       COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name,
                       COALESCE(P.size, '') AS product_size
                FROM product_invoice_entry I
                INNER JOIN product_invoice_entry_details D ON D.product_invoice_entry_id = I.product_invoice_entry_id $rm_filter
                LEFT JOIN supplier S ON S.id = I.supplier_id
                LEFT JOIN product P ON P.product_id = D.product_id
                WHERE I.product_invoice_entry_id IN ($in)
                ORDER BY I.product_invoice_entry_id DESC, D.details_id ASC
            ")->result_array();

            foreach ($rows as $r) {
                $tot_qty += floatval($r['net'] ?? 0);
                $tot_amt += floatval($r['amount'] ?? 0);
                $inv_id = intval($r['product_invoice_entry_id']);
                $det_id = intval($r['details_id']);
                $edit_route = (intval($r['poid'] ?? 0) > 0) ? ('Po/add_invoice2/' . $inv_id) : ('Po/add_invoice/' . $inv_id);

                if (intval($r['qc_check'] ?? 0) !== 1) {
                    $pending_qc_lines[] = $r;
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Pending Incoming RM QC on Inv ' . $r['invoice_no'] . ' (' . $r['product_name'] . ')',
                        'detail'       => number_format(floatval($r['net']), 2) . ' Kg received from ' . ($r['supplier_name'] ?: 'supplier') . ' has not been inspected in Incoming RM QC yet.',
                        'action_label' => 'Do Incoming RM QC',
                        'route'        => 'Qc/rm_qc_add/0/' . $det_id,
                    );
                }
                if (trim((string)($r['lotno'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Supplier Lot / Coil Batch No. blank on GRN Inv ' . $r['invoice_no'] . ' (' . $r['product_name'] . ')',
                        'detail'       => 'Recording the supplier Lot No. on the Purchase Invoice line strengthens Heat-to-Spool traceability.',
                        'action_label' => 'Edit GRN Invoice',
                        'route'        => $edit_route,
                    );
                }
            }
        }

        if (empty($rows)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No RM Purchase Invoice / GRN received yet',
                'detail'       => 'Material receipt (`product_invoice_entry`) is missing for this RM wire. Enter the supplier invoice/GRN once wire arrives at gate.',
                'action_label' => 'Enter Purchase Invoice',
                'route'        => 'Po/add_invoice2',
            );
        }

        return array(
            'stage_no'         => 4,
            'key'              => 'rm_grn',
            'title'            => 'RM Purchase Invoice / GRN',
            'subtitle'         => 'Material Receipt & Gate Weighment',
            'icon'             => '🚚',
            'has_data'         => !empty($rows),
            'status'           => $this->calc_stage_status(!empty($rows), $gaps),
            'records'          => $rows,
            'pending_qc_lines' => $pending_qc_lines,
            'metrics'          => array(
                'count'      => count($rows),
                'grn_qty_kg' => $tot_qty,
                'grn_amt'    => $tot_amt,
            ),
            'gaps'             => $gaps,
            'quick_links'      => array(
                array('label' => 'Purchase Invoice List', 'route' => 'Po/invoice_list'),
                array('label' => '+ Receive RM (GRN)', 'route' => 'Po/add_invoice2'),
            ),
        );
    }

    /* ==================== STAGE 5: INCOMING RM QC ==================== */
    private function build_stage_5_rm_qc($ids, $in_sql, $stage4)
    {
        $batches = array();
        $gaps = array();
        $tot_coils = 0;
        $pass_qty = 0.0;
        $reject_qty = 0.0;

        if (!empty($ids['rm_qc']) && $this->has_table('qc_rm_inspection')) {
            $in = $in_sql($ids['rm_qc']);
            $qrows = $this->db->query("
                SELECT Q.*,
                       COALESCE(P.name, CONCAT('RM #', Q.product_id)) AS product_name,
                       COALESCE(S.name, '') AS supplier_name,
                       COALESCE(G.name, '') AS grade_name
                FROM qc_rm_inspection Q
                LEFT JOIN product P ON P.product_id = Q.product_id
                LEFT JOIN supplier S ON S.id = Q.supplier_id
                LEFT JOIN product_grade G ON G.id = Q.grade_id
                WHERE Q.id IN ($in)
                ORDER BY Q.id DESC
            ")->result_array();

            $coils_by_qc = array();
            if ($this->has_table('qc_rm_inspection_coils')) {
                $crows = $this->db->query("SELECT * FROM qc_rm_inspection_coils WHERE rm_qc_id IN ($in) ORDER BY rm_qc_id DESC, id ASC")->result_array();
                foreach ($crows as $cr) {
                    $coils_by_qc[intval($cr['rm_qc_id'])][] = $cr;
                }
            }

            foreach ($qrows as $qr) {
                $qid = intval($qr['id']);
                $coils = $coils_by_qc[$qid] ?? array();
                $qr['coils'] = $coils;

                // Collect unique heat numbers from header + coils
                $heats = array();
                if (trim((string)($qr['heat_no'] ?? '')) !== '') {
                    $heats[trim((string)$qr['heat_no'])] = true;
                }
                $zero_uts_coils = 0;
                $pending_return_coils = 0;
                foreach ($coils as $c) {
                    if (trim((string)($c['heat_no'] ?? '')) !== '') {
                        $heats[trim((string)$c['heat_no'])] = true;
                    }
                    if (floatval($c['uts_kgf_mm2'] ?? 0) <= 0 && floatval($c['breaking_load_kgf'] ?? 0) <= 0) {
                        $zero_uts_coils++;
                    }
                    if (strtolower((string)($c['qc_decision'] ?? '')) === 'reject' && in_array(strtolower((string)($c['return_status'] ?? '')), array('', 'none', 'pending'), true)) {
                        $pending_return_coils++;
                    }
                }
                $qr['heat_list'] = implode(', ', array_keys($heats));
                $batches[] = $qr;

                $tot_coils += count($coils);
                $pass_qty += floatval($qr['pass_qty'] ?? 0);
                $reject_qty += floatval($qr['reject_qty'] ?? 0);

                // Gap checks
                if (trim((string)($qr['tc_no'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Supplier Mill TC No. missing on ' . $qr['rm_qc_no'],
                        'detail'       => 'Mill Test Certificate (TC) number is blank. Add TC No. from supplier certificate for ISO 9001 & customer TC audits.',
                        'action_label' => 'Update ' . $qr['rm_qc_no'],
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if (empty($heats)) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Heat Number missing on ' . $qr['rm_qc_no'],
                        'detail'       => 'Neither the RM QC header nor individual wire coils have a Heat No. recorded.',
                        'action_label' => 'Enter Heat No.',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($qr['c_obs'] === null && $qr['mn_obs'] === null && $qr['si_obs'] === null) {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Chemical Observed values (C, Mn, Si) blank on ' . $qr['rm_qc_no'],
                        'detail'       => 'Chemical status is marked "' . ($qr['chem_status'] ?: 'Pass') . '" but observed chemical percentages from Mill TC are not entered.',
                        'action_label' => 'Fill Chem Values',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($zero_uts_coils > 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => $zero_uts_coils . ' RM coil(s) have 0 UTS / Breaking Load in ' . $qr['rm_qc_no'],
                        'detail'       => 'Physical tensile/UTS test readings are 0.00 on ' . $zero_uts_coils . ' of ' . count($coils) . ' coils. Enter lab readings before releasing wire to production.',
                        'action_label' => 'Fill Coil Test Readings',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($pending_return_coils > 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => $pending_return_coils . ' Rejected RM coil(s) pending Supplier Return',
                        'detail'       => 'Rejected coils in ' . $qr['rm_qc_no'] . ' have not been returned / debit-noted to supplier yet.',
                        'action_label' => 'Open RM Rejection Tracker',
                        'route'        => 'Qc/rm_reject_list',
                    );
                }
            }
        }

        if (empty($batches)) {
            $first_pend = !empty($stage4['pending_qc_lines']) ? intval($stage4['pending_qc_lines'][0]['details_id']) : 0;
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Incoming RM QC Inspection recorded',
                'detail'       => 'Wire must pass Incoming RM QC (Dia, Heat No, TC, UTS/Zinc) before production use.',
                'action_label' => $first_pend > 0 ? 'Start RM QC Now' : 'Open RM QC Register',
                'route'        => $first_pend > 0 ? ('Qc/rm_qc_add/0/' . $first_pend) : 'Qc/rm_qc_list',
            );
        }

        return array(
            'stage_no'    => 5,
            'key'         => 'rm_qc',
            'title'       => 'Incoming RM QC',
            'subtitle'    => 'Heat No, Mill TC, Chem & Physical Coils',
            'icon'        => '🧪',
            'has_data'    => !empty($batches),
            'status'      => $this->calc_stage_status(!empty($batches), $gaps),
            'records'     => $batches,
            'metrics'     => array(
                'batch_count'   => count($batches),
                'coil_count'    => $tot_coils,
                'pass_qty_kg'   => $pass_qty,
                'reject_qty_kg' => $reject_qty,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'RM QC Register', 'route' => 'Qc/rm_qc_list'),
                array('label' => '+ New RM QC', 'route' => 'Qc/rm_qc_add'),
            ),
        );
    }

    /* ==================== STAGE 6: STORE & WIP ISSUE ==================== */
    private function build_stage_6_store_wip($ids, $in_sql)
    {
        $issues = array();
        $wip_stocks = array();
        $store_stocks = array();
        $gaps = array();
        $issued_qty = 0.0;
        $wip_balance = 0.0;

        if (!empty($ids['issue']) && $this->has_table('indent_store_req') && $this->has_table('indent_store_req_details')) {
            $in = $in_sql($ids['issue']);
            $rm_filter = '';
            if (!empty($ids['rm_product'])) {
                $rm_filter = ' AND D.product_id IN (' . $in_sql($ids['rm_product']) . ')';
            }
            $issues = $this->db->query("
                SELECT R.indent_store_req_id, R.indent_no, R.entry_date, R.indentor, R.request_by,
                       R.stage, R.issue_type, R.purpose, R.shift, R.work_order_no,
                       D.details_id, D.product_id, D.qunt, D.issuequnt, D.lotno, D.receivedby, D.pkg,
                       COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name,
                       COALESCE(P.size, '') AS product_size,
                       COALESCE(G.name, '') AS grade_name
                FROM indent_store_req R
                INNER JOIN indent_store_req_details D ON D.indent_store_req_id = R.indent_store_req_id $rm_filter
                LEFT JOIN product P ON P.product_id = D.product_id
                LEFT JOIN product_grade G ON G.id = D.grade
                WHERE R.indent_store_req_id IN ($in)
                ORDER BY R.indent_store_req_id DESC, D.details_id ASC
            ")->result_array();

            $seen_slip = array();
            foreach ($issues as $ir) {
                $issued_qty += floatval($ir['issuequnt'] ?? 0);
                $sid = intval($ir['indent_store_req_id']);
                if (!isset($seen_slip[$sid])) {
                    $seen_slip[$sid] = true;
                    if (trim((string)($ir['work_order_no'] ?? '')) === '') {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'Work Order / Plan Ref missing on Store Issue #' . ($ir['indent_no'] ?: $sid),
                            'detail'       => 'Link the Production Plan code (`work_order_no`) on the RM Store Issue slip so shopfloor wire issue ties directly to the plan.',
                            'action_label' => 'Edit Issue #' . ($ir['indent_no'] ?: $sid),
                            'route'        => 'Store/issue_request/' . $sid,
                        );
                    }
                    if (intval($ir['stage'] ?? 0) === 1) {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'Store Issue #' . ($ir['indent_no'] ?: $sid) . ' is still Pending Store Issue',
                            'detail'       => 'Slip is in "Send to Store" stage and not yet approved/issued to WIP.',
                            'action_label' => 'Issue Material',
                            'route'        => 'Store/issue_request/' . $sid,
                        );
                    }
                }
                if (trim((string)($ir['lotno'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Heat / Lot No. blank on Store Issue #' . ($ir['indent_no'] ?: $sid) . ' (' . $ir['product_name'] . ')',
                        'detail'       => 'Entering the RM Heat/Lot No. when issuing wire to WIP keeps coil-level traceability unbroken.',
                        'action_label' => 'Update Issue Slip',
                        'route'        => 'Store/issue_request/' . $sid,
                    );
                }
            }
        }

        // Current WIP Stock (stock table) & Store Stock (product_stock table)
        if (!empty($ids['rm_product'])) {
            $rm_in = $in_sql($ids['rm_product']);
            if ($this->has_table('stock')) {
                $wip_stocks = $this->db->query("
                    SELECT S.stock_id, S.product_id, S.spec_label, S.stock_dept, S.size, S.spool_coil,
                           S.no_of_coils, S.weight, S.update_date,
                           COALESCE(P.name, S.spec_label) AS product_name
                    FROM stock S
                    LEFT JOIN product P ON P.product_id = S.product_id
                    WHERE S.stock_dept = 'WIP' AND S.product_id IN ($rm_in)
                    ORDER BY S.stock_id ASC
                ")->result_array();
                foreach ($wip_stocks as $ws) {
                    $wip_balance += floatval($ws['weight'] ?? 0);
                }
            }
            if ($this->has_table('product_stock')) {
                $store_stocks = $this->db->query("
                    SELECT PS.product_id, COALESCE(P.name, CONCAT('RM #', PS.product_id)) AS product_name,
                           SUM(CAST(COALESCE(NULLIF(PS.recive_stock_level,''),'0') AS DECIMAL(14,3))) AS store_kg
                    FROM product_stock PS
                    LEFT JOIN product P ON P.product_id = PS.product_id
                    WHERE PS.product_id IN ($rm_in)
                    GROUP BY PS.product_id, P.name
                ")->result_array();
            }
        }

        if (empty($issues)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Store RM Issue to Shopfloor WIP recorded',
                'detail'       => 'No `indent_store_req` slip found issuing this RM wire from Store to WIP.',
                'action_label' => 'Issue RM to Shopfloor',
                'route'        => 'Store/issue_request',
            );
        }

        return array(
            'stage_no'    => 6,
            'key'         => 'store_wip',
            'title'       => 'Store & WIP Issue',
            'subtitle'    => 'RM Store Issue Slips & Live WIP Balance',
            'icon'        => '🏭',
            'has_data'    => (!empty($issues) || !empty($wip_stocks)),
            'status'      => $this->calc_stage_status(!empty($issues), $gaps),
            'records'     => array('issues' => $issues, 'wip_stocks' => $wip_stocks, 'store_stocks' => $store_stocks),
            'metrics'     => array(
                'issue_count'    => count($issues),
                'issued_qty_kg'  => $issued_qty,
                'wip_balance_kg' => $wip_balance,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'Store Issue Register', 'route' => 'Store/issue_list'),
                array('label' => 'WIP & FG Stock', 'route' => 'Store/stocklist'),
            ),
        );
    }

    /* ==================== STAGE 7: PRODUCTION ENTRIES ==================== */
    private function build_stage_7_production($ids, $in_sql, $emp_map)
    {
        $entries = array();
        $gaps = array();
        $tot_kg = 0.0;
        $tot_mtr = 0.0;
        $tot_scrap = 0.0;
        $tot_spools = 0;
        $eff_sum = 0.0;
        $eff_cnt = 0;
        $qc_linked_entries = array();

        if (!empty($ids['prod']) && $this->has_table('production_entry')) {
            $in = $in_sql($ids['prod']);

            if ($this->has_table('qc_log_test')) {
                $qlinks = $this->db->query("SELECT DISTINCT prod_entry_id FROM qc_log_test WHERE prod_entry_id IN ($in)")->result_array();
                foreach ($qlinks as $ql) {
                    $qc_linked_entries[intval($ql['prod_entry_id'])] = true;
                }
            }

            $rows = $this->db->query("
                SELECT PE.*,
                       COALESCE(M.name, CONCAT('MC #', PE.mc_id)) AS machine_name,
                       COALESCE(M.machine_code, '') AS machine_code,
                       COALESCE(M.type, '') AS machine_type,
                       COALESCE(PL.plan_code, '') AS plan_code
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                LEFT JOIN production_plan PL ON PL.plan_id = PE.plan_id
                WHERE PE.entry_id IN ($in)
                ORDER BY PE.entry_date DESC, PE.entry_id DESC
            ")->result_array();

            foreach ($rows as $r) {
                $eid = intval($r['entry_id']);
                $kg = floatval($r['total_qty'] ?? 0);
                $mtr = floatval($r['qty_in_meter'] ?? 0);
                $scr = floatval($r['scrap_qty'] ?? 0);
                $eff = floatval($r['eff_per'] ?? 0);
                $sp = intval($r['no_of_spools'] ?? 0);

                $tot_kg += $kg;
                $tot_mtr += $mtr;
                $tot_scrap += $scr;
                $tot_spools += $sp;
                if ($eff > 0) {
                    $eff_sum += $eff;
                    $eff_cnt++;
                }

                $op_code = trim((string)($r['operator_id'] ?? ''));
                $hl_code = trim((string)($r['helper_id'] ?? ''));
                $r['operator_name'] = isset($emp_map[$op_code]) ? $emp_map[$op_code] : ($op_code !== '' ? $op_code : '—');
                $r['helper_name']   = isset($emp_map[$hl_code]) ? $emp_map[$hl_code] : ($hl_code !== '' ? $hl_code : '');
                $r['is_ai_bot']     = (isset($r['save_by']) && stripos((string)$r['save_by'], 'TG:') === 0);
                $r['scrap_pct']     = ($kg + $scr) > 0 ? round(($scr / ($kg + $scr)) * 100, 2) : 0;
                $r['has_fg_qc']     = isset($qc_linked_entries[$eid]);
                $r['has_bom_json']  = !empty(trim((string)($r['bom_consumption_json'] ?? '')));

                // Row-level anomalies
                $row_flags = array();
                if (intval($r['plan_id'] ?? 0) <= 0) {
                    $row_flags[] = 'Unlinked Plan';
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Production Entry #' . $eid . ' not linked to any Production Plan',
                        'detail'       => 'Entry on ' . $r['entry_date'] . ' (' . $r['machine_name'] . ') has `plan_id = 0`. Link it to a Plan.',
                        'action_label' => 'Edit Entry #' . $eid,
                        'route'        => 'Production/rope_pro_add/' . $eid,
                    );
                }
                if (!$r['has_fg_qc']) {
                    $row_flags[] = 'No FG QC';
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Production Entry #' . $eid . ' (' . number_format($kg, 1) . ' Kg) has NO FG Spool QC',
                        'detail'       => 'Produced on ' . $r['entry_date'] . ' (' . $r['machine_name'] . ', ' . ($r['is_ai_bot'] ? 'AI Bot entry' : 'ERP entry') . ') with 0 QC records in `qc_log_test`. Inspect spools before dispatch!',
                        'action_label' => 'Add FG QC for #' . $eid,
                        'route'        => 'Qc/long_test_add/0/' . $eid,
                    );
                }
                if ($r['scrap_pct'] > 5.0) {
                    $row_flags[] = 'High Scrap ' . $r['scrap_pct'] . '%';
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'High Scrap (' . $r['scrap_pct'] . '% / ' . number_format($scr, 1) . ' Kg) on Entry #' . $eid,
                        'detail'       => 'Scrap exceeded 5% threshold on ' . $r['machine_name'] . ' (' . $r['entry_date'] . ', Op: ' . $r['operator_name'] . ').',
                        'action_label' => 'Review Entry #' . $eid,
                        'route'        => 'Production/rope_pro_add/' . $eid,
                    );
                }
                if (!$r['has_bom_json']) {
                    $row_flags[] = 'No BOM Deduction';
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'RM WIP Consumption JSON missing on Entry #' . $eid,
                        'detail'       => 'WIP wire deduction (`bom_consumption_json`) was not recorded for this run (' . $r['entry_date'] . '). Re-save entry if WIP stock needs adjustment.',
                        'action_label' => 'Open Entry #' . $eid,
                        'route'        => 'Production/rope_pro_add/' . $eid,
                    );
                }
                if ($eff <= 0 || $eff < 50) {
                    $row_flags[] = 'Low Eff ' . round($eff, 1) . '%';
                }

                $r['row_flags'] = $row_flags;
                $entries[] = $r;
            }
        }

        if (empty($entries)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No Shopfloor Production Entries logged',
                'detail'       => 'No `production_entry` runs found for this plan/order. Log shift production via ERP or Telegram AI Bot.',
                'action_label' => '+ Log Production',
                'route'        => 'Production/rope_pro_add',
            );
        }

        return array(
            'stage_no'    => 7,
            'key'         => 'production',
            'title'       => 'Production Entries',
            'subtitle'    => 'Machine Runs, Operator, Mtrs, Kg, Scrap & AI Bot',
            'icon'        => '⚙️',
            'has_data'    => !empty($entries),
            'status'      => $this->calc_stage_status(!empty($entries), $gaps),
            'records'     => $entries,
            'metrics'     => array(
                'count'        => count($entries),
                'prod_qty_kg'  => $tot_kg,
                'prod_mtr'     => $tot_mtr,
                'scrap_qty_kg' => $tot_scrap,
                'scrap_pct'    => ($tot_kg + $tot_scrap) > 0 ? round(($tot_scrap / ($tot_kg + $tot_scrap)) * 100, 2) : 0,
                'spools'       => $tot_spools,
                'avg_eff'      => $eff_cnt > 0 ? round($eff_sum / $eff_cnt, 1) : 0,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'Production Register', 'route' => 'Production/ropelist'),
                array('label' => '+ New Production Entry', 'route' => 'Production/rope_pro_add'),
            ),
        );
    }

    /* ==================== STAGE 8: FG SPOOL QC & DISPATCH ==================== */
    private function build_stage_8_fg_qc_dispatch($ids, $in_sql, $stage1, $stage7)
    {
        $qc_batches = array();
        $spools = array();
        $dispatches = array();
        $gaps = array();
        $qc_pass_kg = 0.0;
        $dispatched_kg = 0.0;
        $dispatched_amt = 0.0;

        // 8A. FG Spool QC (qc_log_test + qc_test1)
        if (!empty($ids['qc_log']) && $this->has_table('qc_log_test')) {
            $in = $in_sql($ids['qc_log']);
            $qc_batches = $this->db->query("
                SELECT L.*,
                       COALESCE(P.name, L.construction) AS product_name,
                       COALESCE(M.name, CONCAT('MC #', L.mc_no)) AS machine_name
                FROM qc_log_test L
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN machine_list M ON M.mc_id = L.mc_no
                WHERE L.id IN ($in)
                ORDER BY L.id DESC
            ")->result_array();

            foreach ($qc_batches as $qb) {
                if (trim((string)($qb['inspector_name'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'QC Inspector name blank on ' . $qb['qc_batch_no'],
                        'detail'       => 'Inspector name is required on Test Certificates (TC) and PDIR reports.',
                        'action_label' => 'Edit ' . $qb['qc_batch_no'],
                        'route'        => 'Qc/long_test_add/' . intval($qb['id']),
                    );
                }
            }
        }

        if ((!empty($ids['spool']) || !empty($ids['qc_log'])) && $this->has_table('qc_test1')) {
            $conds = array();
            if (!empty($ids['spool'])) {
                $conds[] = 'T.id IN (' . $in_sql($ids['spool']) . ')';
            }
            if (!empty($ids['qc_log'])) {
                $conds[] = 'T.qc_log_test_id IN (' . $in_sql($ids['qc_log']) . ')';
            }
            $spools = $this->db->query("
                SELECT T.*, L.qc_batch_no, L.entry_date AS qc_date, L.construction, L.inspector_name,
                       D.dispatch_no, D.fin_year AS dispatch_fin_year
                FROM qc_test1 T
                LEFT JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN dispatch D ON D.dispatch_id = T.dispatch_id
                WHERE " . implode(' OR ', $conds) . "
                ORDER BY T.qc_log_test_id DESC, T.id ASC
            ")->result_array();

            $zero_bl_by_batch = array();
            $zero_len_by_batch = array();
            foreach ($spools as &$sp) {
                $dec = strtolower((string)($sp['qc_decision'] ?? 'pass'));
                if ($dec === 'pass' || $dec === 'deviation') {
                    $qc_pass_kg += floatval($sp['coil_weight'] ?? 0);
                }
                $sp['dispatch_inv_no'] = intval($sp['dispatch_id'] ?? 0) > 0
                    ? $this->format_invoice_no($sp['dispatch_no'] ?? 0, $sp['dispatch_fin_year'] ?? 0)
                    : '';

                $bl = max(floatval($sp['breaking_load_kn'] ?? 0), floatval($sp['breaking_load'] ?? 0));
                $bid = intval($sp['qc_log_test_id'] ?? 0);
                $bno = (string)($sp['qc_batch_no'] ?? ('#' . $bid));
                if ($bl <= 0 || floatval($sp['uts'] ?? 0) <= 0) {
                    $zero_bl_by_batch[$bid] = array('bno' => $bno, 'cnt' => ($zero_bl_by_batch[$bid]['cnt'] ?? 0) + 1);
                }
                if (floatval($sp['length_mtr'] ?? 0) <= 0 || floatval($sp['lay_length'] ?? 0) <= 0) {
                    $zero_len_by_batch[$bid] = array('bno' => $bno, 'cnt' => ($zero_len_by_batch[$bid]['cnt'] ?? 0) + 1);
                }
            }
            unset($sp);

            foreach ($zero_bl_by_batch as $bid => $info) {
                $gaps[] = array(
                    'severity'     => 'red',
                    'title'        => $info['cnt'] . ' FG spool(s) have 0 Breaking Load / UTS in ' . $info['bno'],
                    'detail'       => 'Mandatory rope breaking load (kN) and tensile (UTS) readings are 0.00. Fill test values so Customer TC & PDIR show verified strength data.',
                    'action_label' => 'Enter QC Readings (' . $info['bno'] . ')',
                    'route'        => 'Qc/long_test_add/' . $bid,
                );
            }
            foreach ($zero_len_by_batch as $bid => $info) {
                $gaps[] = array(
                    'severity'     => 'amber',
                    'title'        => $info['cnt'] . ' FG spool(s) missing Length (m) or Lay Length in ' . $info['bno'],
                    'detail'       => 'Spool length / lay length is 0.00 — fill these for accurate Packing List & PDIR inspection report.',
                    'action_label' => 'Update Spool Specs',
                    'route'        => 'Qc/long_test_add/' . $bid,
                );
            }
        }

        // 8B. Dispatches (dispatch + dispatch_details)
        if (!empty($ids['dispatch']) && $this->has_table('dispatch') && $this->has_table('dispatch_details')) {
            $in = $in_sql($ids['dispatch']);
            $drows = $this->db->query("
                SELECT D.dispatch_id, D.dispatch_no, D.fin_year, D.entry_date, D.vehicle_no,
                       D.transporter_name, D.lr_no, D.lr_date, D.eway_bill_no, D.tc_no,
                       D.grandtotal, D.type_of_bill, D.is_it_cancel,
                       COALESCE(C.name, '') AS customer_name,
                       DD.dispatch_details_id, DD.customer_schedule_id, DD.product_id,
                       DD.qty, DD.unit_name, DD.package_no, DD.rate, DD.total_amt,
                       DD.packing_type, DD.spool_batch_no, DD.spool_ids, DD.spool_nos,
                       COALESCE(P.name, CONCAT('FG #', DD.product_id)) AS product_name
                FROM dispatch D
                INNER JOIN dispatch_details DD ON DD.dispatch_id = D.dispatch_id
                LEFT JOIN customer C ON C.id = D.customer_id
                LEFT JOIN product P ON P.product_id = DD.product_id
                WHERE D.dispatch_id IN ($in)
                ORDER BY D.dispatch_id DESC, DD.dispatch_details_id ASC
            ")->result_array();

            $seen_disp = array();
            foreach ($drows as $dr) {
                $did = intval($dr['dispatch_id']);
                $inv_disp = $this->format_invoice_no($dr['dispatch_no'], $dr['fin_year']);
                $dr['invoice_no_disp'] = $inv_disp;
                $dispatches[] = $dr;

                if (intval($dr['is_it_cancel'] ?? 0) === 0) {
                    $dispatched_kg += floatval($dr['qty'] ?? 0);
                    if (!isset($seen_disp[$did])) {
                        $dispatched_amt += floatval($dr['grandtotal'] ?? 0);
                    }
                }

                if (trim((string)($dr['spool_ids'] ?? '')) === '' && trim((string)($dr['spool_nos'] ?? '')) === '' && intval($dr['is_it_cancel'] ?? 0) === 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Dispatch ' . $inv_disp . ' (' . number_format(floatval($dr['qty']), 1) . ' Kg) has NO FG Spools linked!',
                        'detail'       => 'This dispatch invoice was billed without selecting QC-passed spool IDs (`spool_ids` is empty). Link spools to maintain full batch-to-customer recall traceability.',
                        'action_label' => 'Edit Dispatch ' . $inv_disp,
                        'route'        => 'Dispatch/add_dispatch/' . $did,
                    );
                }

                if (!isset($seen_disp[$did]) && intval($dr['is_it_cancel'] ?? 0) === 0) {
                    $seen_disp[$did] = true;
                    if (floatval($dr['grandtotal'] ?? 0) >= 50000 && trim((string)($dr['eway_bill_no'] ?? '')) === '') {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'E-Way Bill No. missing on Invoice ' . $inv_disp . ' (₹' . ind_num(floatval($dr['grandtotal']), 0) . ')',
                            'detail'       => 'GST invoice exceeds ₹50,000 without an E-Way Bill number recorded.',
                            'action_label' => 'Update Dispatch ' . $inv_disp,
                            'route'        => 'Dispatch/add_dispatch/' . $did,
                        );
                    }
                    if (trim((string)($dr['lr_no'] ?? '')) === '') {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'LR / Bilty No. missing on Dispatch ' . $inv_disp,
                            'detail'       => 'Transporter LR number is blank — fill it for freight proof & delivery tracking.',
                            'action_label' => 'Edit Dispatch ' . $inv_disp,
                            'route'        => 'Dispatch/add_dispatch/' . $did,
                        );
                    }
                }
            }
        }

        if (empty($spools) && empty($qc_batches)) {
            $first_pe = !empty($stage7['records']) ? intval($stage7['records'][0]['entry_id']) : 0;
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'No FG Spool QC Inspection found',
                'detail'       => 'Finished rope/strand spools have not been tested in FG QC (`qc_log_test` / `qc_test1`).',
                'action_label' => $first_pe > 0 ? 'Add FG Spool QC' : 'Open FG QC List',
                'route'        => $first_pe > 0 ? ('Qc/long_test_add/0/' . $first_pe) : 'Qc/list_log_test',
            );
        }
        if (empty($dispatches)) {
            $gaps[] = array(
                'severity'     => 'amber',
                'title'        => 'Not Yet Dispatched to Customer',
                'detail'       => 'No Dispatch Invoice (`dispatch`) linked yet. Once FG QC passes, create the Dispatch Invoice & Print Pack.',
                'action_label' => '+ Create Dispatch',
                'route'        => 'Dispatch/add_dispatch',
            );
        }

        return array(
            'stage_no'    => 8,
            'key'         => 'fg_qc_dispatch',
            'title'       => 'FG Spool QC & Dispatch',
            'subtitle'    => 'Spool Test Results, Invoice, Packing, TC & PDIR',
            'icon'        => '📦',
            'has_data'    => (!empty($spools) || !empty($qc_batches) || !empty($dispatches)),
            'status'      => $this->calc_stage_status((!empty($spools) || !empty($dispatches)), $gaps),
            'records'     => array('qc_batches' => $qc_batches, 'spools' => $spools, 'dispatches' => $dispatches),
            'metrics'     => array(
                'qc_batch_count' => count($qc_batches),
                'spool_count'    => count($spools),
                'qc_pass_kg'     => $qc_pass_kg,
                'dispatch_count' => count($dispatches),
                'dispatched_kg'  => $dispatched_kg,
                'dispatched_amt' => $dispatched_amt,
            ),
            'gaps'        => $gaps,
            'quick_links' => array(
                array('label' => 'FG QC Register', 'route' => 'Qc/list_log_test'),
                array('label' => 'Dispatch Register', 'route' => 'Dispatch/dispatch_list'),
                array('label' => '+ New Dispatch', 'route' => 'Dispatch/add_dispatch'),
            ),
        );
    }

    private function calc_stage_status($has_data, $gaps)
    {
        if (!$has_data) {
            return 'red';
        }
        foreach ($gaps as $g) {
            if (($g['severity'] ?? '') === 'red') {
                return 'red';
            }
        }
        if (!empty($gaps)) {
            return 'amber';
        }
        return 'ok';
    }
}
