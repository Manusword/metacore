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
                SELECT PE.entry_id, PE.entry_date, PE.shift, PE.spec_label, PE.total_qty, PE.rm_heat_nos, PE.remarks,
                       COALESCE(M.name, '') AS mc_name
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE CAST(PE.entry_id AS CHAR) = ?
                   OR PE.spec_label LIKE ? ESCAPE '!'
                   OR PE.rm_heat_nos LIKE ? ESCAPE '!'
                   OR PE.remarks LIKE ? ESCAPE '!'
                   OR PE.operator_id LIKE ? ESCAPE '!'
                ORDER BY PE.entry_id DESC
                LIMIT 6
            ", array($q, $like, $like, $like, $like))->result_array();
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

        $traced_heats = array();
        $add_heat_str = function ($str) use (&$traced_heats) {
            if (empty($str)) return;
            foreach (explode(',', (string)$str) as $hp) {
                $hp = trim($hp);
                if ($hp !== '' && strtolower($hp) !== 'none') {
                    $traced_heats[$hp] = $hp;
                }
            }
        };

        // 1D. From Production Entry -> Plan, Design, BOM RM Products, RM Heats, FG QC
        if (!empty($ids['prod']) && $this->has_table('production_entry')) {
            $in = $in_sql($ids['prod']);
            $prows = $this->db->query("SELECT entry_id, plan_id, design_id, rm_heat_nos, bom_consumption_json FROM production_entry WHERE entry_id IN ($in)")->result_array();
            foreach ($prows as $pr) {
                $add_id('plan', $pr['plan_id'] ?? 0);
                $add_id('design', $pr['design_id'] ?? 0);
                $add_heat_str($pr['rm_heat_nos'] ?? '');
                $this->extract_bom_json_products($pr['bom_consumption_json'] ?? '', $ids, $traced_heats);
            }
        }

        // 1E. From Schedule / Schedule Details -> Production Plan (schedule_detail_ids + plan_order_map) & Dispatch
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
        if (!empty($ids['schedule_detail'])) {
            $sd_in = $in_sql($ids['schedule_detail']);
            if ($this->has_table('plan_order_map')) {
                $mrows = $this->db->query("SELECT DISTINCT plan_id FROM plan_order_map WHERE schedule_details_id IN ($sd_in)")->result_array();
                foreach ($mrows as $mr) {
                    $add_id('plan', $mr['plan_id']);
                }
            }
            if ($this->has_table('production_plan')) {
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
        }

        // 1F. From RM Seeds (PO / GRN / RM QC / Issue) -> Collect RM Product IDs, Heat Nos & Upstream Chain
        if (!empty($ids['rm_qc']) && $this->has_table('qc_rm_inspection')) {
            $in = $in_sql($ids['rm_qc']);
            $qrows = $this->db->query("SELECT id, invoice_id, invoice_details_id, po_id, product_id, heat_no FROM qc_rm_inspection WHERE id IN ($in)")->result_array();
            foreach ($qrows as $qr) {
                $add_id('inv', $qr['invoice_id'] ?? 0);
                $add_id('inv_detail', $qr['invoice_details_id'] ?? 0);
                $add_id('po_detail', $qr['po_id'] ?? 0);
                $add_id('rm_product', $qr['product_id'] ?? 0);
                $add_heat_str($qr['heat_no'] ?? '');
            }
            if ($this->has_table('qc_rm_inspection_coils')) {
                $crows_h = $this->db->query("SELECT DISTINCT heat_no FROM qc_rm_inspection_coils WHERE rm_qc_id IN ($in) AND COALESCE(TRIM(heat_no),'') != ''")->result_array();
                foreach ($crows_h as $ch) $add_heat_str($ch['heat_no']);
            }
        }
        if (!empty($ids['inv']) && $this->has_table('product_invoice_entry_details')) {
            $in = $in_sql($ids['inv']);
            $irows = $this->db->query("SELECT details_id, product_invoice_entry_id, product_id, poid, lotno FROM product_invoice_entry_details WHERE product_invoice_entry_id IN ($in)")->result_array();
            foreach ($irows as $ir) {
                $add_id('inv_detail', $ir['details_id']);
                $add_id('rm_product', $ir['product_id']);
                $add_id('po_detail', $ir['poid']);
                $add_heat_str($ir['lotno'] ?? '');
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
            $isrows = $this->db->query("SELECT product_id, lotno FROM indent_store_req_details WHERE indent_store_req_id IN ($in)")->result_array();
            foreach ($isrows as $isr) {
                $add_id('rm_product', $isr['product_id']);
                $add_heat_str($isr['lotno'] ?? '');
            }
        }

        // If we started from an RM seed (PO / GRN / RM QC / Issue) and have no FG/Plan yet,
        // trace forward from RM Heat No. FIRST (exact match on production_entry.rm_heat_nos / bom_consumption_json), then fallback to RM product_id!
        if (empty($ids['plan']) && empty($ids['prod']) && (!empty($ids['rm_product']) || !empty($traced_heats))) {
            if ($this->has_table('production_entry')) {
                $all_pe = $this->db->query("SELECT entry_id, plan_id, design_id, rm_heat_nos, bom_consumption_json FROM production_entry ORDER BY entry_id DESC LIMIT 250")->result_array();
                $heat_pe_matches = array();
                $pid_pe_matches = array();
                foreach ($all_pe as $pe) {
                    $matched_h = false;
                    if (!empty($traced_heats)) {
                        $pe_h = strtolower((string)($pe['rm_heat_nos'] ?? ''));
                        $pe_b = strtolower((string)($pe['bom_consumption_json'] ?? ''));
                        foreach ($traced_heats as $th) {
                            $th_l = strtolower($th);
                            if (($pe_h !== '' && strpos($pe_h, $th_l) !== false) || ($pe_b !== '' && strpos($pe_b, $th_l) !== false)) {
                                $heat_pe_matches[] = $pe;
                                $matched_h = true;
                                break;
                            }
                        }
                    }
                    if (!$matched_h && !empty($ids['rm_product']) && !empty($pe['bom_consumption_json'])) {
                        $decoded = json_decode((string)$pe['bom_consumption_json'], true);
                        if (is_array($decoded)) {
                            foreach ($decoded as $line) {
                                if (strtoupper((string)($line['action'] ?? '')) === 'SUB' && isset($ids['rm_product'][intval($line['product_id'] ?? 0)])) {
                                    $pid_pe_matches[] = $pe;
                                    break;
                                }
                            }
                        }
                    }
                }
                $chosen_pe = !empty($heat_pe_matches) ? $heat_pe_matches : $pid_pe_matches;
                foreach ($chosen_pe as $pe) {
                    $add_id('prod', $pe['entry_id']);
                    $add_id('plan', $pe['plan_id'] ?? 0);
                    $add_id('design', $pe['design_id'] ?? 0);
                }
            }
            if (empty($ids['plan']) && !empty($ids['rm_product']) && $this->has_table('production_plan')) {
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
            $allow_order_expand = !in_array($seed_type, array('order', 'dispatch'), true) || empty($ids['schedule_detail']);
            foreach ($plrows as $pl) {
                $add_id('design', $pl['design_id'] ?? 0);
                $add_id('fg_product', $pl['out_product_id'] ?? 0);
                $add_id('rm_product', $pl['in_product_id'] ?? 0);
                if ($allow_order_expand) {
                    $add_csv('schedule_detail', $pl['schedule_detail_ids'] ?? '');
                }
            }
            if ($allow_order_expand && $this->has_table('plan_order_map')) {
                $mrows = $this->db->query("SELECT DISTINCT schedule_details_id FROM plan_order_map WHERE plan_id IN ($in)")->result_array();
                foreach ($mrows as $mr) {
                    $add_id('schedule_detail', $mr['schedule_details_id']);
                }
            }
            // Pull all production entries on these plans (unless seeded on a single spool/prod where exact run is already pinned)
            if (!in_array($seed_type, array('spool', 'prod'), true) && $this->has_table('production_entry')) {
                $pe_rows = $this->db->query("SELECT entry_id, design_id, rm_heat_nos, bom_consumption_json FROM production_entry WHERE plan_id IN ($in) ORDER BY entry_date DESC, entry_id DESC")->result_array();
                foreach ($pe_rows as $pe) {
                    $add_id('prod', $pe['entry_id']);
                    $add_id('design', $pe['design_id'] ?? 0);
                    $add_heat_str($pe['rm_heat_nos'] ?? '');
                    $this->extract_bom_json_products($pe['bom_consumption_json'] ?? '', $ids, $traced_heats);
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
        // Prefer exact production_entry.rm_heat_nos / Heat No. match first!
        // ============================================================
        $in_heats_sql = '';
        if (!empty($traced_heats)) {
            $esc_ht = array();
            foreach ($traced_heats as $th_v) {
                $esc_ht[] = $this->db->escape($th_v);
            }
            $in_heats_sql = implode(',', $esc_ht);
        }

        if (!empty($ids['rm_product'])) {
            $rm_in = $in_sql($ids['rm_product']);

            // Store Issue Slips (prefer exact lotno match when $traced_heats is available)
            if (empty($ids['issue']) && $this->has_table('indent_store_req_details')) {
                $isrows = array();
                if ($in_heats_sql !== '') {
                    $isrows = $this->db->query("SELECT DISTINCT indent_store_req_id FROM indent_store_req_details WHERE product_id IN ($rm_in) AND TRIM(lotno) IN ($in_heats_sql)")->result_array();
                }
                if (empty($isrows)) {
                    $isrows = $this->db->query("SELECT DISTINCT indent_store_req_id FROM indent_store_req_details WHERE product_id IN ($rm_in)")->result_array();
                }
                foreach ($isrows as $isr) {
                    $add_id('issue', $isr['indent_store_req_id']);
                }
            }

            // Incoming RM QC (prefer exact heat_no / coil heat_no match when $traced_heats is available)
            if (empty($ids['rm_qc']) && $this->has_table('qc_rm_inspection')) {
                $qrows = array();
                if ($in_heats_sql !== '') {
                    $c_h_sub = $this->has_table('qc_rm_inspection_coils')
                        ? " OR EXISTS (SELECT 1 FROM qc_rm_inspection_coils RC WHERE RC.rm_qc_id = qc_rm_inspection.id AND TRIM(RC.heat_no) IN ($in_heats_sql))"
                        : "";
                    $qrows = $this->db->query("SELECT id, invoice_id, invoice_details_id, po_id, heat_no FROM qc_rm_inspection WHERE status = 'Active' AND (TRIM(heat_no) IN ($in_heats_sql) {$c_h_sub})")->result_array();
                }
                if (empty($qrows)) {
                    $qrows = $this->db->query("SELECT id, invoice_id, invoice_details_id, po_id, heat_no FROM qc_rm_inspection WHERE product_id IN ($rm_in) AND status = 'Active'")->result_array();
                }
                foreach ($qrows as $qr) {
                    $add_id('rm_qc', $qr['id']);
                    $add_id('inv', $qr['invoice_id'] ?? 0);
                    $add_id('inv_detail', $qr['invoice_details_id'] ?? 0);
                    $add_id('po_detail', $qr['po_id'] ?? 0);
                    $add_heat_str($qr['heat_no'] ?? '');
                }
            }

            // Purchase Invoices / GRN (prefer exact lotno or RM-QC-linked invoice first)
            if (empty($ids['inv']) && $this->has_table('product_invoice_entry_details')) {
                $irows = array();
                if ($in_heats_sql !== '') {
                    $irows = $this->db->query("SELECT details_id, product_invoice_entry_id, poid FROM product_invoice_entry_details WHERE product_id IN ($rm_in) AND TRIM(lotno) IN ($in_heats_sql)")->result_array();
                }
                if (empty($irows)) {
                    $irows = $this->db->query("SELECT details_id, product_invoice_entry_id, poid FROM product_invoice_entry_details WHERE product_id IN ($rm_in)")->result_array();
                }
                foreach ($irows as $ir) {
                    $add_id('inv_detail', $ir['details_id']);
                    $add_id('inv', $ir['product_invoice_entry_id']);
                    $add_id('po_detail', $ir['poid']);
                }
            } elseif (!empty($ids['inv']) && empty($ids['po_detail']) && $this->has_table('product_invoice_entry_details')) {
                $inv_in = $in_sql($ids['inv']);
                $irows = $this->db->query("SELECT details_id, poid FROM product_invoice_entry_details WHERE product_invoice_entry_id IN ($inv_in) AND product_id IN ($rm_in)")->result_array();
                foreach ($irows as $ir) {
                    $add_id('inv_detail', $ir['details_id']);
                    $add_id('po_detail', $ir['poid']);
                }
            }

            // Purchase Orders (only sweep all POs by product_id if no specific PO / PO detail was already linked via RM QC or GRN!)
            if (empty($ids['po']) && empty($ids['po_detail']) && $this->has_table('po_entry_details')) {
                $prows = $this->db->query("SELECT po_entry_details_id, po_entry_id FROM po_entry_details WHERE product_id IN ($rm_in)")->result_array();
                foreach ($prows as $pr) {
                    $add_id('po_detail', $pr['po_entry_details_id']);
                    $add_id('po', $pr['po_entry_id']);
                }
            }
        }

        // Resolve po_detail -> po_entry_id WITHOUT colliding po_entry_details_id against unrelated po_entry.po_id!
        if (!empty($ids['po_detail']) && $this->has_table('po_entry_details')) {
            $pd_in = $in_sql($ids['po_detail']);
            $prows = $this->db->query("SELECT po_entry_details_id, po_entry_id FROM po_entry_details WHERE po_entry_details_id IN ($pd_in)")->result_array();
            $matched_pds = array();
            foreach ($prows as $pr) {
                $matched_pds[intval($pr['po_entry_details_id'])] = true;
                $add_id('po', $pr['po_entry_id']);
            }
            // Fallback ONLY for IDs that did not match any po_entry_details_id (legacy rows storing header po_id)
            $unmatched_pds = array();
            foreach ($ids['po_detail'] as $cand_pd) {
                if (!isset($matched_pds[intval($cand_pd)])) {
                    $unmatched_pds[] = intval($cand_pd);
                }
            }
            if (!empty($unmatched_pds) && $this->has_table('po_entry')) {
                $um_in = implode(',', $unmatched_pds);
                $hrows = $this->db->query("SELECT po_id FROM po_entry WHERE po_id IN ($um_in)")->result_array();
                foreach ($hrows as $hr) {
                    $add_id('po', $hr['po_id']);
                }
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
        $overall_label = 'शुरू से अंत तक पूरा ट्रेस';
        if (count($red_gaps) > 0) {
            $overall_status = 'red';
            $overall_label = count($red_gaps) . ' गंभीर कमी (Critical Gap)';
        } elseif (count($amber_gaps) > 0) {
            $overall_status = 'amber';
            $overall_label = count($amber_gaps) . ' चेतावनी (Warning) के साथ लिंक्ड';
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

    private function extract_bom_json_products($json_str, &$ids, &$traced_heats = array())
    {
        if (empty($json_str)) {
            return;
        }
        $decoded = json_decode((string)$json_str, true);
        if (!is_array($decoded)) {
            return;
        }
        foreach ($decoded as $line) {
            $act = strtoupper((string)($line['action'] ?? ''));
            if ($act === 'SUB' && !empty($line['heat_no'])) {
                foreach (explode(',', (string)$line['heat_no']) as $hp) {
                    $hp = trim($hp);
                    if ($hp !== '' && strtolower($hp) !== 'none') {
                        $traced_heats[$hp] = $hp;
                    }
                }
            }
            $pid = intval($line['product_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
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
                        'title'        => 'Order #' . intval($r['schedule_id']) . ' में Customer PO नंबर गायब है',
                        'detail'       => 'इस ऑर्डर में Customer PO रेफ़रेंस नंबर नहीं भरा गया है। ऑडिट और डिस्पैच Invoice प्रिंट के लिए इसे जोड़ें।',
                        'action_label' => 'Order #' . intval($r['schedule_id']) . ' एडिट करें',
                        'route'        => 'Dispatch/add_schedule/' . intval($r['schedule_id']),
                    );
                }
                if ($r['pending_qty'] > 0 && !empty($r['to_date']) && $r['to_date'] !== '0000-00-00' && $r['to_date'] < date('Y-m-d')) {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Order PO ' . ($r['customer_po'] ?: '#' . $r['schedule_id']) . ' की डिलीवरी तारीख निकल गई (Overdue)',
                        'detail'       => 'ड्यू डेट ' . $r['to_date'] . ' बीत चुकी है और अभी ' . number_format($r['pending_qty'], 2) . ' Kg डिस्पैच पेंडिंग है।',
                        'action_label' => 'डिस्पैच बनाएँ',
                        'route'        => 'Dispatch/add_dispatch',
                    );
                }
            }
            unset($r);
        }

        if (empty($rows)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'इस लॉट/चेन से कोई Customer Order लिंक नहीं है',
                'detail'       => 'यह प्रोडक्शन/RM चेन किसी Customer Order से जुड़ी नहीं है। या तो यह स्टॉक प्रोडक्शन है, या प्रोडक्शन प्लान में ऑर्डर लाइन लिंक गायब है।',
                'action_label' => 'कस्टमर ऑर्डर खोलें',
                'route'        => 'Dispatch/schedule_list',
            );
        }

        return array(
            'stage_no'    => 1,
            'key'         => 'order',
            'title'       => 'Customer Order',
            'subtitle'    => 'कस्टमर PO और डिलीवरी शेड्यूल',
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
                array('label' => 'सभी कस्टमर ऑर्डर', 'route' => 'Dispatch/schedule_list'),
                array('label' => '+ नया ऑर्डर', 'route' => 'Dispatch/add_schedule'),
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
            $pom_counts = array();
            if ($this->has_table('plan_order_map')) {
                $pom_rows = $this->db->query("SELECT plan_id, COUNT(*) AS cnt FROM plan_order_map WHERE plan_id IN ($in) GROUP BY plan_id")->result_array();
                foreach ($pom_rows as $pmr) {
                    $pom_counts[intval($pmr['plan_id'])] = intval($pmr['cnt']);
                }
            }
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
                        'title'        => 'Plan ' . ($pl['plan_code'] ?: '#' . $pl['plan_id']) . ' से कोई BOM Design लिंक नहीं है',
                        'detail'       => 'BOM डिज़ाइन लिंक न होने पर RM वायर की ऑटो-खपत और वजन/Mtr की जाँच नहीं हो सकती।',
                        'action_label' => 'Production Plan खोलें',
                        'route'        => 'Production/plan',
                    );
                }
                $has_pom_link = !empty($pom_counts[intval($pl['plan_id'])]);
                if (!$has_pom_link && trim((string)($pl['schedule_detail_ids'] ?? '')) === '' && strtolower((string)($pl['plan_source'] ?? '')) === 'customer order') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Plan ' . ($pl['plan_code'] ?: '#' . $pl['plan_id']) . ' में ऑर्डर लाइन ID गायब है',
                        'detail'       => 'प्लान का सोर्स Customer Order है, लेकिन ऑर्डर लाइन ID लिंक खाली है।',
                        'action_label' => 'Production Plan में सुधारें',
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
                'title'        => $unlinked_bom_rows . ' BOM वायर लेयर RM Product Master से लिंक नहीं हैं',
                'detail'       => 'BOM ' . ($designs[0]['design_code'] ?? '#' . $first_did) . ' में RM प्रोडक्ट ID खाली है — अभी व्यास (0.325/0.370 mm) से मैच किया गया है। सही RM प्रोडक्ट लिंक करने से स्टॉक और कॉस्ट 100% सटीक रहते हैं।',
                'action_label' => 'BOM डिज़ाइन एडिट करें',
                'route'        => 'Productdesign/add/' . $first_did,
            );
        }

        if (empty($plans)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'कोई Production Plan लिंक नहीं है',
                'detail'       => 'इस ऑर्डर/लॉट के लिए कोई Production Plan नहीं मिला। Customer Order को मशीन रन से जोड़ने के लिए प्लान बनाएँ या लिंक करें।',
                'action_label' => 'Production Plan खोलें',
                'route'        => 'Production/plan',
            );
        }
        if (empty($designs)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'Wire Rope / Strand का कोई BOM डिज़ाइन नहीं मिला',
                'detail'       => 'इस तैयार रोप/स्ट्रैंड के लिए कोई एक्टिव BOM रेसिपी नहीं है। वायर व्यास, संख्या और g/Mtr मानक तय करने के लिए BOM बनाएँ।',
                'action_label' => 'BOM डिज़ाइन खोलें',
                'route'        => 'Productdesign/list_all',
            );
        }

        return array(
            'stage_no'    => 2,
            'key'         => 'plan_bom',
            'title'       => 'Production Plan & BOM',
            'subtitle'    => 'रोप/स्ट्रैंड प्लान और वायर BOM रेसिपी',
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
                array('label' => 'प्रोडक्शन प्लान बोर्ड', 'route' => 'Production/plan'),
                array('label' => 'BOM डिज़ाइन', 'route' => 'Productdesign/list_all'),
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
            1  => array('Dept अप्रूवल पेंडिंग', 'amber'),
            2  => array('GM अप्रूवल पेंडिंग (Final)', 'amber'),
            3  => array('अस्वीकृत (Rejected)', 'red'),
            4  => array('अप्रूव्ड (सप्लायर को भेजने के लिए तैयार)', 'ok'),
            5  => array('सप्लायर को भेजा गया', 'ok'),
            11 => array('पुराना स्टेज 11 (सीधे Final पर जाएगा)', 'amber'),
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
                            'title'        => 'RM PO ' . $r['po_no'] . ' अप्रूवल के लिए पेंडिंग है (' . $st_info[0] . ')',
                            'detail'       => 'GM स्टेज 2 पर अप्रूव करने पर यह PO सीधे स्टेज 4 (Approved) पर चला जाता है ताकि RM खरीद समय पर हो सके।',
                            'action_label' => 'PO ' . $r['po_no'] . ' अप्रूव करें',
                            'route'        => 'Po/po_action/' . $pid,
                        );
                    } elseif ($st === 3) {
                        $gaps[] = array(
                            'severity'     => 'red',
                            'title'        => 'RM PO ' . $r['po_no'] . ' अस्वीकृत (Rejected) है',
                            'detail'       => 'लिंक किया गया RM Purchase Order रिजेक्ट हो गया है। ज़रूरी फाइन वायर के लिए नया PO बनाएँ।',
                            'action_label' => 'नया PO बनाएँ',
                            'route'        => 'Po/add',
                        );
                    }
                }
            }
        }

        if (empty($pos)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'इस वायर स्पेसिफिकेशन का कोई RM Purchase Order नहीं मिला',
                'detail'       => 'ज़रूरी SS/GI फाइन वायर (0.30–0.60 mm) के लिए कोई RM PO नहीं मिला। नया PO बनाएँ या BOM में RM प्रोडक्ट लिंक जाँचें।',
                'action_label' => 'RM PO बनाएँ',
                'route'        => 'Po/add',
            );
        }

        return array(
            'stage_no'    => 3,
            'key'         => 'rm_po',
            'title'       => 'RM Purchase Order',
            'subtitle'    => 'SS / GI फाइन वायर खरीद (RM PO)',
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
                array('label' => 'PO रजिस्टर', 'route' => 'Po/new_po_list'),
                array('label' => '+ नया RM PO', 'route' => 'Po/add'),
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
            $has_rmqc_tbl = $this->has_table('qc_rm_inspection');
            $rmqc_join_sql = $has_rmqc_tbl ? "LEFT JOIN qc_rm_inspection QRM ON QRM.invoice_details_id = D.details_id AND QRM.status = 'Active'" : "";
            $rmqc_sel_sql  = $has_rmqc_tbl ? "MAX(QRM.id) AS active_rm_qc_id," : "0 AS active_rm_qc_id,";
            $rows = $this->db->query("
                SELECT I.product_invoice_entry_id, I.invoice_no, I.invoice_date, I.product_invoice_save_no,
                       I.vehicle_no, I.lr_no, I.eway_bill_no, I.po_ref_no, I.grandtotal, I.status,
                       I.ext_weight_bridge, I.int_weight_bridge, I.diff_weight_bridge,
                       COALESCE(S.name, '') AS supplier_name,
                       D.details_id, D.product_id, D.lotno, D.net, D.price, D.amount, D.poid,
                       D.total_po_qty, D.qc_check, D.package,
                       {$rmqc_sel_sql}
                       COALESCE(P.product_type, '') AS product_type,
                       COALESCE(P.name, CONCAT('RM #', D.product_id)) AS product_name,
                       COALESCE(P.size, '') AS product_size
                FROM product_invoice_entry I
                INNER JOIN product_invoice_entry_details D ON D.product_invoice_entry_id = I.product_invoice_entry_id $rm_filter
                LEFT JOIN supplier S ON S.id = I.supplier_id
                LEFT JOIN product P ON P.product_id = D.product_id
                {$rmqc_join_sql}
                WHERE I.product_invoice_entry_id IN ($in)
                GROUP BY D.details_id
                ORDER BY I.product_invoice_entry_id DESC, D.details_id ASC
            ")->result_array();

            foreach ($rows as $r) {
                $tot_qty += floatval($r['net'] ?? 0);
                $tot_amt += floatval($r['amount'] ?? 0);
                $inv_id = intval($r['product_invoice_entry_id']);
                $det_id = intval($r['details_id']);
                $edit_route = (intval($r['poid'] ?? 0) > 0) ? ('Po/add_invoice2/' . $inv_id) : ('Po/add_invoice/' . $inv_id);

                // Note: D.qc_check = 1 indicates RM item requiring QC; actual QC completion is verified via qc_rm_inspection!
                $requires_rm_qc = (intval($r['qc_check'] ?? 0) === 1 || in_array(trim((string)($r['product_type'] ?? '')), array('RM', 'Raw Material'), true));
                if ($requires_rm_qc && intval($r['active_rm_qc_id'] ?? 0) <= 0) {
                    $pending_qc_lines[] = $r;
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Inv ' . $r['invoice_no'] . ' (' . $r['product_name'] . ') की Incoming RM QC पेंडिंग है',
                        'detail'       => ($r['supplier_name'] ?: 'सप्लायर') . ' से प्राप्त ' . number_format(floatval($r['net']), 2) . ' Kg वायर की अभी तक Incoming RM QC जाँच नहीं हुई है।',
                        'action_label' => 'Incoming RM QC करें',
                        'route'        => 'Qc/rm_qc_add/0/' . $det_id,
                    );
                }
                if (trim((string)($r['lotno'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'GRN Inv ' . $r['invoice_no'] . ' (' . $r['product_name'] . ') पर सप्लायर Lot / Coil बैच नंबर खाली है',
                        'detail'       => 'खरीद इनवॉइस में सप्लायर Lot No दर्ज करने से Heat No से Spool तक की ट्रेसबिलिटी पक्की होती है।',
                        'action_label' => 'GRN इनवॉइस एडिट करें',
                        'route'        => $edit_route,
                    );
                }
            }
        }

        if (empty($rows)) {
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'अभी तक कोई RM Purchase Invoice / GRN दर्ज नहीं है',
                'detail'       => 'इस RM वायर की आवक (GRN) दर्ज नहीं है। गेट पर माल आने पर सप्लायर का इनवॉइस/GRN दर्ज करें।',
                'action_label' => 'Purchase Invoice दर्ज करें',
                'route'        => 'Po/add_invoice2',
            );
        }

        return array(
            'stage_no'         => 4,
            'key'              => 'rm_grn',
            'title'            => 'RM Purchase Invoice / GRN',
            'subtitle'         => 'मटेरियल आवक और गेट वज़न (GRN)',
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
                array('label' => 'खरीद इनवॉइस लिस्ट', 'route' => 'Po/invoice_list'),
                array('label' => '+ RM आवक (GRN)', 'route' => 'Po/add_invoice2'),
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
                        'title'        => $qr['rm_qc_no'] . ' में सप्लायर Mill TC No गायब है',
                        'detail'       => 'Mill Test Certificate (TC) नंबर खाली है। ISO 9001 और कस्टमर TC ऑडिट के लिए सप्लायर सर्टिफ़िकेट से TC No दर्ज करें।',
                        'action_label' => $qr['rm_qc_no'] . ' अपडेट करें',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if (empty($heats)) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => $qr['rm_qc_no'] . ' में Heat No गायब है',
                        'detail'       => 'RM QC हेडर और किसी भी वायर कॉइल — दोनों में Heat No दर्ज नहीं है।',
                        'action_label' => 'Heat No दर्ज करें',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($qr['c_obs'] === null && $qr['mn_obs'] === null && $qr['si_obs'] === null) {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => $qr['rm_qc_no'] . ' में केमिकल रीडिंग (C, Mn, Si) खाली हैं',
                        'detail'       => 'केमिकल स्टेटस "' . ($qr['chem_status'] ?: 'Pass') . '" है, लेकिन Mill TC से देखी गई असली केमिकल वैल्यू नहीं भरी गई हैं।',
                        'action_label' => 'केमिकल वैल्यू भरें',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($zero_uts_coils > 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => $qr['rm_qc_no'] . ' में ' . $zero_uts_coils . ' RM कॉइल का UTS / Breaking Load 0 है',
                        'detail'       => count($coils) . ' में से ' . $zero_uts_coils . ' कॉइल में फिजिकल UTS/टेन्साइल रीडिंग 0.00 है। प्रोडक्शन के लिए वायर देने से पहले लैब रीडिंग भरें।',
                        'action_label' => 'कॉइल टेस्ट रीडिंग भरें',
                        'route'        => 'Qc/rm_qc_add/' . $qid,
                    );
                }
                if ($pending_return_coils > 0) {
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => $pending_return_coils . ' रिजेक्टेड RM कॉइल सप्लायर को वापस करना बाकी है',
                        'detail'       => $qr['rm_qc_no'] . ' की रिजेक्ट कॉइल अभी तक सप्लायर को रिटर्न / डेबिट नोट नहीं हुई हैं।',
                        'action_label' => 'RM रिजेक्शन ट्रैकर खोलें',
                        'route'        => 'Qc/rm_reject_list',
                    );
                }
            }
        }

        if (empty($batches)) {
            $first_pend = !empty($stage4['pending_qc_lines']) ? intval($stage4['pending_qc_lines'][0]['details_id']) : 0;
            $gaps[] = array(
                'severity'     => 'red',
                'title'        => 'कोई Incoming RM QC निरीक्षण दर्ज नहीं है',
                'detail'       => 'प्रोडक्शन में इस्तेमाल से पहले वायर का Incoming RM QC (व्यास, Heat No, TC, UTS/Zinc) पास होना ज़रूरी है।',
                'action_label' => $first_pend > 0 ? 'अभी RM QC शुरू करें' : 'RM QC रजिस्टर खोलें',
                'route'        => $first_pend > 0 ? ('Qc/rm_qc_add/0/' . $first_pend) : 'Qc/rm_qc_list',
            );
        }

        return array(
            'stage_no'    => 5,
            'key'         => 'rm_qc',
            'title'       => 'Incoming RM QC',
            'subtitle'    => 'Heat No, Mill TC, केमिकल और फिजिकल कॉइल जाँच',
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
                array('label' => 'RM QC रजिस्टर', 'route' => 'Qc/rm_qc_list'),
                array('label' => '+ नई RM QC', 'route' => 'Qc/rm_qc_add'),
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
                            'title'        => 'Store Issue #' . ($ir['indent_no'] ?: $sid) . ' में Work Order / प्लान रेफ़रेंस गायब है',
                            'detail'       => 'RM स्टोर इश्यू स्लिप में प्रोडक्शन प्लान कोड जोड़ें ताकि शॉपफ्लोर वायर इश्यू सीधे प्लान से जुड़ा रहे।',
                            'action_label' => 'Issue #' . ($ir['indent_no'] ?: $sid) . ' एडिट करें',
                            'route'        => 'Store/issue_request/' . $sid,
                        );
                    }
                    if (intval($ir['stage'] ?? 0) === 1) {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'Store Issue #' . ($ir['indent_no'] ?: $sid) . ' अभी स्टोर इश्यू के लिए पेंडिंग है',
                            'detail'       => 'यह स्लिप अभी "Send to Store" स्टेज पर है और WIP में इश्यू नहीं हुई है।',
                            'action_label' => 'मटेरियल इश्यू करें',
                            'route'        => 'Store/issue_request/' . $sid,
                        );
                    }
                }
                if (trim((string)($ir['lotno'] ?? '')) === '') {
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Store Issue #' . ($ir['indent_no'] ?: $sid) . ' (' . $ir['product_name'] . ') पर Heat / Lot No खाली है',
                        'detail'       => 'WIP में वायर इश्यू करते समय RM Heat/Lot No दर्ज करने से कॉइल-स्तर की ट्रेसबिलिटी बनी रहती है।',
                        'action_label' => 'इश्यू स्लिप अपडेट करें',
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
                'title'        => 'स्टोर से शॉपफ्लोर WIP में कोई RM इश्यू दर्ज नहीं है',
                'detail'       => 'इस RM वायर को स्टोर से WIP में इश्यू करने की कोई स्लिप नहीं मिली।',
                'action_label' => 'शॉपफ्लोर पर RM इश्यू करें',
                'route'        => 'Store/issue_request',
            );
        }

        return array(
            'stage_no'    => 6,
            'key'         => 'store_wip',
            'title'       => 'Store & WIP Issue',
            'subtitle'    => 'RM स्टोर इश्यू स्लिप और लाइव WIP बैलेंस',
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
                array('label' => 'स्टोर इश्यू रजिस्टर', 'route' => 'Store/issue_list'),
                array('label' => 'WIP और FG स्टॉक', 'route' => 'Store/stocklist'),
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
                        'title'        => 'Production Entry #' . $eid . ' किसी Production Plan से लिंक नहीं है',
                        'detail'       => $r['entry_date'] . ' (' . $r['machine_name'] . ') की एंट्री में कोई प्लान लिंक नहीं है। इसे सही प्लान से जोड़ें।',
                        'action_label' => 'Entry #' . $eid . ' एडिट करें',
                        'route'        => 'Production/rope_pro_add/' . $eid,
                    );
                }
                if (!$r['has_fg_qc']) {
                    $row_flags[] = 'No FG QC';
                    $gaps[] = array(
                        'severity'     => 'red',
                        'title'        => 'Production Entry #' . $eid . ' (' . number_format($kg, 1) . ' Kg) की FG Spool QC नहीं हुई है',
                        'detail'       => $r['entry_date'] . ' (' . $r['machine_name'] . ', ' . ($r['is_ai_bot'] ? 'AI Bot एंट्री' : 'ERP एंट्री') . ') के माल की एक भी FG QC रिपोर्ट नहीं है। डिस्पैच से पहले Spool जाँचें!',
                        'action_label' => '#' . $eid . ' की FG QC जोड़ें',
                        'route'        => 'Qc/long_test_add/0/' . $eid,
                    );
                }
                if ($r['scrap_pct'] > 5.0) {
                    $row_flags[] = 'High Scrap ' . $r['scrap_pct'] . '%';
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Entry #' . $eid . ' में ज़्यादा स्क्रैप (' . $r['scrap_pct'] . '% / ' . number_format($scr, 1) . ' Kg)',
                        'detail'       => $r['machine_name'] . ' (' . $r['entry_date'] . ', ऑपरेटर: ' . $r['operator_name'] . ') पर स्क्रैप 5% की सीमा से ऊपर गया है।',
                        'action_label' => 'Entry #' . $eid . ' जाँचें',
                        'route'        => 'Production/rope_pro_add/' . $eid,
                    );
                }
                if (!$r['has_bom_json']) {
                    $row_flags[] = 'No BOM Deduction';
                    $gaps[] = array(
                        'severity'     => 'amber',
                        'title'        => 'Entry #' . $eid . ' में RM WIP खपत (BOM Log) गायब है',
                        'detail'       => $r['entry_date'] . ' के इस रन में WIP वायर कटौती रिकॉर्ड नहीं हुई है। WIP स्टॉक सही करने के लिए एंट्री फिर से सेव करें।',
                        'action_label' => 'Entry #' . $eid . ' खोलें',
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
                'title'        => 'कोई शॉपफ्लोर प्रोडक्शन एंट्री दर्ज नहीं है',
                'detail'       => 'इस प्लान/ऑर्डर के लिए कोई प्रोडक्शन रन नहीं मिला। ERP या Telegram AI Bot से शिफ्ट प्रोडक्शन दर्ज करें।',
                'action_label' => '+ प्रोडक्शन दर्ज करें',
                'route'        => 'Production/rope_pro_add',
            );
        }

        return array(
            'stage_no'    => 7,
            'key'         => 'production',
            'title'       => 'Production Entries',
            'subtitle'    => 'मशीन रन, ऑपरेटर, Mtr, Kg, स्क्रैप और AI Bot',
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
                array('label' => 'प्रोडक्शन रजिस्टर', 'route' => 'Production/ropelist'),
                array('label' => '+ नई प्रोडक्शन एंट्री', 'route' => 'Production/rope_pro_add'),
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
                        'title'        => $qb['qc_batch_no'] . ' में QC इंस्पेक्टर का नाम खाली है',
                        'detail'       => 'Test Certificate (TC) और PDIR रिपोर्ट के लिए इंस्पेक्टर का नाम ज़रूरी है।',
                        'action_label' => $qb['qc_batch_no'] . ' एडिट करें',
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
                    'title'        => $info['bno'] . ' में ' . $info['cnt'] . ' FG Spool का Breaking Load / UTS 0 है',
                    'detail'       => 'रोप का ज़रूरी ब्रेकिंग लोड (kN) और टेन्साइल (UTS) रीडिंग 0.00 है। असली रीडिंग भरें ताकि कस्टमर TC और PDIR में सही मज़बूती दिखे।',
                    'action_label' => 'QC रीडिंग भरें (' . $info['bno'] . ')',
                    'route'        => 'Qc/long_test_add/' . $bid,
                );
            }
            foreach ($zero_len_by_batch as $bid => $info) {
                $gaps[] = array(
                    'severity'     => 'amber',
                    'title'        => $info['bno'] . ' में ' . $info['cnt'] . ' FG Spool की लंबाई (Mtr) या Lay Length खाली है',
                    'detail'       => 'Spool लंबाई / Lay Length 0.00 है — सही Packing List और PDIR रिपोर्ट के लिए इन्हें भरें।',
                    'action_label' => 'Spool विवरण अपडेट करें',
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
                        'title'        => 'Dispatch ' . $inv_disp . ' (' . number_format(floatval($dr['qty']), 1) . ' Kg) से कोई FG Spool लिंक नहीं है!',
                        'detail'       => 'इस डिस्पैच Invoice में QC-पास Spool चुने बिना बिल बन गया है। बैच से कस्टमर तक की ट्रेसबिलिटी के लिए Spool लिंक करें।',
                        'action_label' => 'Dispatch ' . $inv_disp . ' एडिट करें',
                        'route'        => 'Dispatch/add_dispatch/' . $did,
                    );
                }

                if (!isset($seen_disp[$did]) && intval($dr['is_it_cancel'] ?? 0) === 0) {
                    $seen_disp[$did] = true;
                    if (floatval($dr['grandtotal'] ?? 0) >= 50000 && trim((string)($dr['eway_bill_no'] ?? '')) === '') {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'Invoice ' . $inv_disp . ' (₹' . ind_num(floatval($dr['grandtotal']), 0) . ') में E-Way Bill नंबर गायब है',
                            'detail'       => '₹50,000 से अधिक के GST इनवॉइस में E-Way Bill नंबर दर्ज होना चाहिए।',
                            'action_label' => 'Dispatch ' . $inv_disp . ' अपडेट करें',
                            'route'        => 'Dispatch/add_dispatch/' . $did,
                        );
                    }
                    if (trim((string)($dr['lr_no'] ?? '')) === '') {
                        $gaps[] = array(
                            'severity'     => 'amber',
                            'title'        => 'Dispatch ' . $inv_disp . ' में LR / बिल्टी नंबर गायब है',
                            'detail'       => 'ट्रांसपोर्टर LR नंबर खाली है — भाड़ा प्रूफ और डिलीवरी ट्रैकिंग के लिए इसे भरें।',
                            'action_label' => 'Dispatch ' . $inv_disp . ' एडिट करें',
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
                'title'        => 'कोई FG Spool QC निरीक्षण नहीं मिला',
                'detail'       => 'तैयार रोप/स्ट्रैंड Spool की अभी FG QC जाँच दर्ज नहीं हुई है।',
                'action_label' => $first_pe > 0 ? 'FG Spool QC जोड़ें' : 'FG QC लिस्ट खोलें',
                'route'        => $first_pe > 0 ? ('Qc/long_test_add/0/' . $first_pe) : 'Qc/list_log_test',
            );
        }
        if (empty($dispatches)) {
            $gaps[] = array(
                'severity'     => 'amber',
                'title'        => 'कस्टमर को अभी डिस्पैच नहीं हुआ है',
                'detail'       => 'अभी कोई Dispatch Invoice लिंक नहीं है। FG QC पास होने पर डिस्पैच Invoice और प्रिंट पैक बनाएँ।',
                'action_label' => '+ डिस्पैच बनाएँ',
                'route'        => 'Dispatch/add_dispatch',
            );
        }

        return array(
            'stage_no'    => 8,
            'key'         => 'fg_qc_dispatch',
            'title'       => 'FG Spool QC & Dispatch',
            'subtitle'    => 'Spool टेस्ट रिपोर्ट, Invoice, Packing, TC और PDIR',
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
                array('label' => 'FG QC रजिस्टर', 'route' => 'Qc/list_log_test'),
                array('label' => 'डिस्पैच रजिस्टर', 'route' => 'Dispatch/dispatch_list'),
                array('label' => '+ नया डिस्पैच', 'route' => 'Dispatch/add_dispatch'),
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
