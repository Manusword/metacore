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

        // Audit per-BOM-RM-wire coverage across GRN, RM QC & Store Issue so multi-wire ropes (e.g. 0.370 + 0.325) never hide a missing RM wire!
        $this->audit_bom_rm_coverage($bom_items, $stage2, $stage4, $stage5, $stage6, $stage7);

        $stages = array($stage1, $stage2, $stage3, $stage4, $stage5, $stage6, $stage7, $stage8);

        // Build Focused FG -> RM Genealogy & Spec Scorecard + Historical / Live Store RM-Lot & Process Optimizer
        $fg_genealogy = $this->build_fg_to_rm_genealogy($seed_type, $seed_id, $ids, $bom_items, $stages);
        $optimization_advisor = $this->build_fg_optimization_advisor($fg_genealogy, $ids, $bom_items, $stages);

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
            'seed_type'            => $seed_type,
            'seed_id'              => $seed_id,
            'connected_stages'     => $connected_stages,
            'total_stages'         => 8,
            'overall_status'       => $overall_status,
            'overall_label'        => $overall_label,
            'red_gaps'             => $red_gaps,
            'amber_gaps'           => $amber_gaps,
            'mass_balance'         => $mass_balance,
            'fg_genealogy'         => $fg_genealogy,
            'optimization_advisor' => $optimization_advisor,
            'stages'               => $stages,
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

    /**
     * Aggregate BOM base RM wires (handling multi-layer 7x7 / 1x19 / 3x9 ropes where 0.370 + 0.325 are both required)
     */
    private function summarize_bom_rm_wires($bom_items, $designs = array(), $prod_entries = array())
    {
        $by_rm = array();
        $tot_gm = 0.0;
        foreach ($designs as $ds) {
            if (floatval($ds['calc_wt_per_mtr_gm'] ?? 0) > 0) {
                $tot_gm = max($tot_gm, floatval($ds['calc_wt_per_mtr_gm']));
            }
        }
        $sum_line_gm = 0.0;
        foreach ($bom_items as $bi) {
            $sum_line_gm += floatval($bi['line_wt_per_mtr_gm'] ?? 0);
        }
        if ($tot_gm <= 0) $tot_gm = $sum_line_gm > 0 ? $sum_line_gm : 1.0;

        $mat_hint = !empty($designs[0]['material_type']) ? strtoupper(trim((string)$designs[0]['material_type'])) : '';
        $grd_hint = !empty($designs[0]['grade_name']) ? trim((string)$designs[0]['grade_name']) : '';

        foreach ($bom_items as $bi) {
            $dia = floatval($bi['wire_dia_mm'] ?? 0);
            $rm_pid = intval($bi['rm_product_id'] ?? 0);
            $rm_name = trim((string)($bi['rm_product_name'] ?? ''));

            // Resolve actual RM product by diameter + material/grade if BOM item left rm_product_id = 0
            if ($rm_pid <= 0 && $dia > 0 && $this->has_table('product')) {
                $conds = "product_type IN ('RM','Raw Material') AND status = 'Active' AND ABS(CAST(size AS DECIMAL(10,3)) - " . number_format($dia, 3, '.', '') . ") < 0.006";
                if ($mat_hint !== '') {
                    $conds .= " AND UPPER(name) LIKE '" . $this->db->escape_like_str($mat_hint) . "%'";
                }
                if ($grd_hint !== '') {
                    $p_try = $this->db->query("SELECT product_id, name FROM product WHERE $conds AND UPPER(name) LIKE '%" . $this->db->escape_like_str(strtoupper($grd_hint)) . "%' LIMIT 1")->row_array();
                    if (!empty($p_try['product_id'])) {
                        $rm_pid = intval($p_try['product_id']);
                        $rm_name = $p_try['name'];
                    }
                }
                if ($rm_pid <= 0) {
                    $p_try = $this->db->query("SELECT product_id, name FROM product WHERE $conds LIMIT 1")->row_array();
                    if (!empty($p_try['product_id'])) {
                        $rm_pid = intval($p_try['product_id']);
                        $rm_name = $p_try['name'];
                    }
                }
            }
            if ($rm_name === '') {
                $rm_name = trim($mat_hint . ' ' . number_format($dia, 3) . ($grd_hint !== '' ? ' ' . $grd_hint : ''));
            }

            $key = $rm_pid > 0 ? ('pid_' . $rm_pid) : ('dia_' . number_format($dia, 3, '.', ''));
            if (!isset($by_rm[$key])) {
                $by_rm[$key] = array(
                    'rm_product_id'   => $rm_pid,
                    'rm_product_name' => $rm_name,
                    'wire_dia_mm'     => $dia,
                    'wire_count'      => 0,
                    'wt_per_mtr_gm'   => 0.0,
                    'share_pct'       => 0.0,
                    'roles'           => array(),
                    'consumed_kg'     => 0.0,
                );
            }
            $by_rm[$key]['wire_count'] += intval($bi['wire_qty'] ?? 0);
            $by_rm[$key]['wt_per_mtr_gm'] += floatval($bi['line_wt_per_mtr_gm'] ?? 0);
            $role = trim((string)($bi['layer_role'] ?? ''));
            if ($role !== '' && !in_array($role, $by_rm[$key]['roles'], true)) {
                $by_rm[$key]['roles'][] = $role;
            }
        }

        // Also compute actual consumed Kg from production_entry.bom_consumption_json or total_qty * share_pct
        $tot_prod_plus_scrap = 0.0;
        $json_deducted_by_pid = array();
        foreach ($prod_entries as $pe) {
            $tot_prod_plus_scrap += floatval($pe['total_qty'] ?? 0) + floatval($pe['scrap_qty'] ?? 0);
            $jraw = trim((string)($pe['bom_consumption_json'] ?? ''));
            if ($jraw !== '') {
                $jarr = json_decode($jraw, true);
                if (is_array($jarr)) {
                    foreach ($jarr as $jl) {
                        $act = strtoupper((string)($jl['action'] ?? ''));
                        $jpid = intval($jl['product_id'] ?? 0);
                        if (in_array($act, array('OUT', 'SUBTRACT', 'CONSUME', 'DEDUCT'), true) && $jpid > 0) {
                            $json_deducted_by_pid[$jpid] = ($json_deducted_by_pid[$jpid] ?? 0.0) + abs(floatval($jl['qty_kg'] ?? ($jl['weight'] ?? 0)));
                        }
                    }
                }
            }
        }

        foreach ($by_rm as &$rw) {
            $rw['share_pct'] = $sum_line_gm > 0 ? round(($rw['wt_per_mtr_gm'] / $sum_line_gm) * 100, 2) : 0.0;
            $pid = intval($rw['rm_product_id']);
            if ($pid > 0 && isset($json_deducted_by_pid[$pid]) && $json_deducted_by_pid[$pid] > 0) {
                $rw['consumed_kg'] = round($json_deducted_by_pid[$pid], 2);
            } elseif ($tot_prod_plus_scrap > 0 && $rw['share_pct'] > 0) {
                $rw['consumed_kg'] = round($tot_prod_plus_scrap * ($rw['share_pct'] / 100.0), 2);
            }
        }
        unset($rw);

        return array_values($by_rm);
    }

    /**
     * Audit per-BOM-RM-component coverage across Stage 4 (GRN), Stage 5 (RM QC) & Stage 6 (Store Issue)
     */
    private function audit_bom_rm_coverage($bom_items, $stage2, &$stage4, &$stage5, &$stage6, $stage7)
    {
        if (empty($bom_items)) return;
        $designs = $stage2['records']['designs'] ?? array();
        $prods   = $stage7['records'] ?? array();
        $rm_wires = $this->summarize_bom_rm_wires($bom_items, $designs, $prods);
        if (empty($rm_wires)) return;

        $grn_pids = array();
        foreach (($stage4['records'] ?? array()) as $gr) {
            $grn_pids[intval($gr['product_id'] ?? 0)] = true;
        }
        $rmqc_pids = array();
        foreach (($stage5['records'] ?? array()) as $qr) {
            $rmqc_pids[intval($qr['product_id'] ?? 0)] = true;
        }
        $iss_pids = array();
        foreach (($stage6['records']['issues'] ?? array()) as $ir) {
            if (floatval($ir['issuequnt'] ?? 0) > 0) {
                $iss_pids[intval($ir['product_id'] ?? 0)] = true;
            }
        }

        foreach ($rm_wires as $rw) {
            $pid = intval($rw['rm_product_id']);
            if ($pid <= 0) continue;
            $wname = $rw['rm_product_name'];
            $wcnt  = intval($rw['wire_count']);
            $wpct  = number_format(floatval($rw['share_pct']), 1);
            $wkg   = number_format(floatval($rw['consumed_kg']), 2);

            if (!isset($grn_pids[$pid])) {
                $stage4['gaps'][] = array(
                    'severity'     => 'red',
                    'title'        => 'BOM बेस वायर ' . $wname . ' (' . $wcnt . ' wires · ' . $wpct . '% हिस्सा) का कोई Purchase GRN / Lot दर्ज नहीं है!',
                    'detail'       => 'इस रोप/स्ट्रैंड में ' . $wname . ' का ' . ($rw['consumed_kg'] > 0 ? ($wkg . ' Kg ') : '') . 'इस्तेमाल हुआ है, लेकिन इसकी खरीद इनवॉइस (GRN) और सप्लायर Lot No रिकॉर्ड नहीं है। 100% FG→RM हिसाब के लिए इसका PO/GRN दर्ज करें।',
                    'action_label' => $wname . ' का GRN / PO जोड़ें',
                    'route'        => 'Po/add_invoice2',
                );
                $stage4['status'] = $this->calc_stage_status($stage4['has_data'], $stage4['gaps']);
            }
            if (!isset($rmqc_pids[$pid])) {
                $stage5['gaps'][] = array(
                    'severity'     => 'red',
                    'title'        => 'BOM बेस वायर ' . $wname . ' (' . $wpct . '% हिस्सा) की कोई Incoming RM QC रिपोर्ट नहीं है!',
                    'detail'       => $wname . ' के वायर UTS (kgf/mm²), व्यास और जिंक कोटिंग की कोई RM QC टेस्ट रिपोर्ट नहीं मिली।',
                    'action_label' => 'RM QC रजिस्टर खोलें',
                    'route'        => 'Qc/rm_qc_add',
                );
                $stage5['status'] = $this->calc_stage_status($stage5['has_data'], $stage5['gaps']);
            }
            if (!isset($iss_pids[$pid]) && floatval($rw['consumed_kg']) > 0) {
                $stage6['gaps'][] = array(
                    'severity'     => 'red',
                    'title'        => 'BOM बेस वायर ' . $wname . ' (' . $wkg . ' Kg खपत) की कोई Store-to-WIP Issue Slip / Lot नहीं है!',
                    'detail'       => 'प्रोडक्शन में ' . $wname . ' का ' . $wkg . ' Kg घटाया गया, लेकिन स्टोर से इस वायर का कोई Lot WIP में इश्यू नहीं हुआ था।',
                    'action_label' => 'Store Issue करें',
                    'route'        => 'Store/issue_request',
                );
                $stage6['status'] = $this->calc_stage_status($stage6['has_data'], $stage6['gaps']);
            }
        }
    }

    /**
     * Public Helper: Fetch all tested / available RM Lots in Store, WIP & RM QC history for a specific RM wire product
     */
    public function get_available_rm_lots_for_product($rm_product_id, $grade_id = 0, $wire_dia_mm = 0, $material_type = '')
    {
        $rm_product_id = intval($rm_product_id);
        $grade_id      = intval($grade_id);
        $wire_dia_mm   = floatval($wire_dia_mm);
        $material_type = strtoupper(trim((string)$material_type));

        if ($rm_product_id <= 0 && $wire_dia_mm > 0 && $this->has_table('product')) {
            $sql_p = "SELECT P.product_id,
                             COALESCE((SELECT SUM(S.weight) FROM stock S WHERE S.stock_dept='WIP' AND S.product_id=P.product_id), 0) AS wip_wt,
                             COALESCE((SELECT SUM(PS.recive_stock_level) FROM product_stock PS WHERE PS.product_id=P.product_id), 0) AS st_wt
                      FROM product P
                      WHERE P.product_type IN ('RM','Raw Material') AND P.status='Active'
                        AND ABS(CAST(P.size AS DECIMAL(10,3)) - ?) < 0.006";
            $args_p = array($wire_dia_mm);
            if ($material_type !== '') {
                $sql_p .= " AND UPPER(P.name) LIKE ?";
                $args_p[] = $material_type . '%';
            }
            $sql_p .= " ORDER BY (wip_wt + st_wt) DESC, P.product_id ASC LIMIT 1";
            $pr = $this->db->query($sql_p, $args_p)->row_array();
            if (!empty($pr['product_id'])) $rm_product_id = intval($pr['product_id']);
        }
        if ($rm_product_id <= 0) return array();

        $rm_prod_name = '';
        if ($this->has_table('product')) {
            $pr_n = $this->db->select('name')->get_where('product', array('product_id' => $rm_product_id))->row_array();
            if (!empty($pr_n['name'])) $rm_prod_name = trim((string)$pr_n['name']);
        }

        $lots = array();
        $norm_key = function($ln) {
            $s = strtoupper(trim((string)$ln));
            return $s !== '' ? $s : '__UNLOTTED__';
        };
        $make_empty_lot = function($ln) use ($rm_product_id) {
            return array(
                'lot_no'           => $ln !== '' ? $ln : 'Floor/Store Stock',
                'rm_product_id'    => $rm_product_id,
                'store_avail_kg'   => 0.0,
                'store_avail_pkg'  => 0,
                'wip_issued_kg'    => 0.0,
                'wip_avail_kg'     => 0.0,
                'rm_qc_id'         => 0,
                'rm_qc_no'         => '',
                'invoice_no'       => '',
                'supplier_name'    => '',
                'tested_coils'     => 0,
                'total_coils'      => 0,
                'avg_dia_mm'       => 0.0,
                'avg_bl_kgf'       => 0.0,
                'avg_uts_kgf_mm2'  => 0.0,
                'avg_uts_mpa'      => 0.0,
                'avg_zinc_gm2'     => 0.0,
                'avg_torsion'      => 0.0,
                'spec_uts_min_kgf' => 0.0,
                'qc_status'        => '',
            );
        };

        // 1. Live Store Lot-wise balances from product_stock (including un-lotted rows when recive_stock_level > 0)
        if ($this->has_table('product_stock')) {
            $ps_rows = $this->db->query("
                SELECT TRIM(COALESCE(lotno,'')) AS lotno,
                       SUM(CAST(recive_stock_level AS DECIMAL(14,2))) AS store_kg,
                       SUM(CAST(pkg AS DECIMAL(14,0))) AS store_pkg
                FROM product_stock
                WHERE product_id = ? AND (TRIM(COALESCE(lotno,'')) != '' OR CAST(recive_stock_level AS DECIMAL(14,2)) > 0)
                GROUP BY TRIM(COALESCE(lotno,''))
            ", array($rm_product_id))->result_array();
            foreach ($ps_rows as $ps) {
                $ln = trim((string)$ps['lotno']);
                $k = $norm_key($ln);
                if (!isset($lots[$k])) $lots[$k] = $make_empty_lot($ln);
                $lots[$k]['store_avail_kg']  = round(floatval($ps['store_kg']), 2);
                $lots[$k]['store_avail_pkg'] = intval($ps['store_pkg']);
            }
        }

        // 2. WIP Issued by Lot from indent_store_req_details + live WIP balance from stock (creating lot entry even if Store balance is 0 or lot_no was blank!)
        if ($this->has_table('indent_store_req_details')) {
            $is_rows = $this->db->query("
                SELECT TRIM(COALESCE(D.lotno,'')) AS lotno, SUM(CAST(D.issuequnt AS DECIMAL(14,2))) AS iss_kg
                FROM indent_store_req_details D
                INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
                WHERE D.product_id = ? AND CAST(D.issuequnt AS DECIMAL(14,2)) > 0 AND COALESCE(R.stage, 0) != 9
                GROUP BY TRIM(COALESCE(D.lotno,''))
            ", array($rm_product_id))->result_array();
            foreach ($is_rows as $ir) {
                $ln = trim((string)$ir['lotno']);
                $k = $norm_key($ln);
                if (!isset($lots[$k])) $lots[$k] = $make_empty_lot($ln);
                $lots[$k]['wip_issued_kg'] = round(floatval($ir['iss_kg']), 2);
            }
        }
        if ($this->has_table('stock')) {
            $st_sql = "
                SELECT TRIM(COALESCE(lot_no,'')) AS lot_no, SUM(CAST(weight AS DECIMAL(14,2))) AS wip_kg
                FROM stock
                WHERE stock_dept = 'WIP' AND CAST(weight AS DECIMAL(14,2)) > 0.01
                  AND (product_id = ?" . ($rm_prod_name !== '' ? " OR (COALESCE(product_id,0) = 0 AND UPPER(TRIM(spec_label)) = UPPER(TRIM(?)))" : "") . ")
                GROUP BY TRIM(COALESCE(lot_no,''))
            ";
            $st_args = $rm_prod_name !== '' ? array($rm_product_id, $rm_prod_name) : array($rm_product_id);
            $st_rows = $this->db->query($st_sql, $st_args)->result_array();
            $unlotted_wip = 0.0;
            foreach ($st_rows as $sr) {
                $ln = trim((string)$sr['lot_no']);
                $wkg = max(0.0, round(floatval($sr['wip_kg']), 2));
                if ($wkg <= 0) continue;
                if ($ln !== '') {
                    $k = $norm_key($ln);
                    if (!isset($lots[$k])) $lots[$k] = $make_empty_lot($ln);
                    $lots[$k]['wip_avail_kg'] = round($lots[$k]['wip_avail_kg'] + $wkg, 2);
                } else {
                    $unlotted_wip += $wkg;
                }
            }
            if ($unlotted_wip > 0) {
                // If there is exactly 1 named lot that was issued, attach un-lotted WIP balance to it; otherwise keep Floor/Store Stock entry visible!
                $named_keys = array_values(array_filter(array_keys($lots), function($x) { return $x !== '__UNLOTTED__'; }));
                if (count($named_keys) === 1 && $lots[$named_keys[0]]['wip_avail_kg'] <= 0) {
                    $lots[$named_keys[0]]['wip_avail_kg'] = round($unlotted_wip, 2);
                } else {
                    if (!isset($lots['__UNLOTTED__'])) $lots['__UNLOTTED__'] = $make_empty_lot('');
                    $lots['__UNLOTTED__']['wip_avail_kg'] = round($lots['__UNLOTTED__']['wip_avail_kg'] + $unlotted_wip, 2);
                }
            }
        }

        // 3. Incoming RM QC + Coil Lab Mechanical Readings (ignoring 0.00 untested sibling coils when averaging!)
        if ($this->has_table('qc_rm_inspection')) {
            $q_rows = $this->db->query("
                SELECT Q.id, Q.rm_qc_no, Q.heat_no, Q.invoice_no, Q.uts_min_kgf, Q.overall_status, Q.pass_qty,
                       COALESCE(D.lotno, '') AS inv_lotno,
                       COALESCE(S.name, '') AS supplier_name,
                       COUNT(C.id) AS total_coils,
                       COUNT(CASE WHEN C.uts_kgf_mm2 > 0 OR C.breaking_load_kgf > 0 THEN 1 END) AS tested_coils,
                       AVG(CASE WHEN C.obs_dia > 0 THEN C.obs_dia END) AS avg_dia,
                       AVG(CASE WHEN C.breaking_load_kgf > 0 THEN C.breaking_load_kgf END) AS avg_bl,
                       AVG(CASE WHEN C.uts_kgf_mm2 > 0 THEN C.uts_kgf_mm2 END) AS avg_uts_kgf,
                       AVG(CASE WHEN C.uts_mpa > 0 THEN C.uts_mpa END) AS avg_uts_mpa,
                       AVG(CASE WHEN C.zinc_coating > 0 THEN C.zinc_coating END) AS avg_zn,
                       AVG(CASE WHEN C.torsion_turns > 0 THEN C.torsion_turns END) AS avg_tor
                FROM qc_rm_inspection Q
                LEFT JOIN product_invoice_entry_details D ON D.details_id = Q.invoice_details_id
                LEFT JOIN supplier S ON S.id = Q.supplier_id
                LEFT JOIN qc_rm_inspection_coils C ON C.rm_qc_id = Q.id AND LOWER(COALESCE(C.qc_decision,'pass')) != 'reject'
                WHERE Q.product_id = ? AND Q.status = 'Active'
                GROUP BY Q.id
                ORDER BY Q.id DESC
            ", array($rm_product_id))->result_array();

            foreach ($q_rows as $qr) {
                $ln = trim((string)$qr['inv_lotno']) !== '' ? trim((string)$qr['inv_lotno']) : trim((string)$qr['heat_no']);
                if ($ln === '') $ln = $qr['rm_qc_no'];
                $k = $norm_key($ln);
                if (!isset($lots[$k])) {
                    $lots[$k] = $make_empty_lot($ln);
                }
                $uts_kgf = round(floatval($qr['avg_uts_kgf'] ?? 0), 2);
                $uts_mpa = round(floatval($qr['avg_uts_mpa'] ?? 0), 1);
                if ($uts_mpa <= 0 && $uts_kgf > 0) $uts_mpa = round($uts_kgf * 9.80665, 1);

                $lots[$k]['rm_qc_id']         = intval($qr['id']);
                $lots[$k]['rm_qc_no']         = (string)$qr['rm_qc_no'];
                $lots[$k]['invoice_no']       = (string)$qr['invoice_no'];
                $lots[$k]['supplier_name']    = (string)$qr['supplier_name'];
                $lots[$k]['total_coils']      = intval($qr['total_coils']);
                $lots[$k]['tested_coils']     = intval($qr['tested_coils']);
                $lots[$k]['avg_dia_mm']       = round(floatval($qr['avg_dia'] ?? 0), 3);
                $lots[$k]['avg_bl_kgf']       = round(floatval($qr['avg_bl'] ?? 0), 2);
                $lots[$k]['avg_uts_kgf_mm2']  = $uts_kgf;
                $lots[$k]['avg_uts_mpa']      = $uts_mpa;
                $lots[$k]['avg_zinc_gm2']     = round(floatval($qr['avg_zn'] ?? 0), 1);
                $lots[$k]['avg_torsion']      = round(floatval($qr['avg_tor'] ?? 0), 1);
                $lots[$k]['spec_uts_min_kgf'] = round(floatval($qr['uts_min_kgf'] ?? 0), 1);
                $lots[$k]['qc_status']        = (string)($qr['overall_status'] ?: 'Pass');
            }
        }

        // Drop empty __UNLOTTED__ placeholder if it has 0 store & 0 wip stock
        if (isset($lots['__UNLOTTED__']) && ($lots['__UNLOTTED__']['store_avail_kg'] + $lots['__UNLOTTED__']['wip_avail_kg']) <= 0.01) {
            unset($lots['__UNLOTTED__']);
        }

        $out = array_values($lots);
        // Sort highest UTS first, then available stock
        usort($out, function($a, $b) {
            if (abs($b['avg_uts_kgf_mm2'] - $a['avg_uts_kgf_mm2']) > 0.05) {
                return ($b['avg_uts_kgf_mm2'] > $a['avg_uts_kgf_mm2']) ? 1 : -1;
            }
            $availA = $a['wip_avail_kg'] + $a['store_avail_kg'];
            $availB = $b['wip_avail_kg'] + $b['store_avail_kg'];
            return ($availB <=> $availA);
        });
        return $out;
    }

    /**
     * Build Focused FG -> RM Complete Genealogy & Spec Scorecard (answers: "kis base se banaya, lot no kya tha, FG result kaisa aaya")
     */
    private function build_fg_to_rm_genealogy($seed_type, $seed_id, $ids, $bom_items, $stages)
    {
        $stage1 = $stages[0];
        $stage2 = $stages[1];
        $stage4 = $stages[3];
        $stage5 = $stages[4];
        $stage6 = $stages[5];
        $stage7 = $stages[6];
        $stage8 = $stages[7];

        $spools     = $stage8['records']['spools'] ?? array();
        $qc_batches = $stage8['records']['qc_batches'] ?? array();
        $dispatches = $stage8['records']['dispatches'] ?? array();
        $prods      = $stage7['records'] ?? array();
        $plans      = $stage2['records']['plans'] ?? array();
        $designs    = $stage2['records']['designs'] ?? array();
        $orders     = $stage1['records'] ?? array();

        if (empty($spools) && empty($prods) && empty($plans) && empty($orders)) {
            return null;
        }

        // 1. Resolve Focused Spool (if seed_type='spool', pick exact spool; else first dispatched/tested spool) & Best Tested Sample Spool in same QC batch
        $focus_spool = null;
        if ($seed_type === 'spool' && $seed_id > 0) {
            foreach ($spools as $sp) {
                if (intval($sp['id']) === intval($seed_id)) { $focus_spool = $sp; break; }
            }
        }
        if (!$focus_spool && !empty($spools)) {
            $focus_spool = $spools[0];
        }

        $sample_spool = null;
        $focus_batch_id = $focus_spool ? intval($focus_spool['qc_log_test_id'] ?? 0) : (!empty($qc_batches[0]['id']) ? intval($qc_batches[0]['id']) : 0);
        foreach ($spools as $sp) {
            if ($focus_batch_id > 0 && intval($sp['qc_log_test_id'] ?? 0) !== $focus_batch_id) continue;
            $bl_kn = floatval($sp['breaking_load_kn'] ?? 0);
            $bl_kg = floatval($sp['breaking_load'] ?? 0);
            if ($bl_kn > 0 || $bl_kg > 0) {
                if (!$sample_spool || $bl_kn > floatval($sample_spool['breaking_load_kn'] ?? 0)) {
                    $sample_spool = $sp;
                }
            }
        }
        $eval_spool = ($focus_spool && (floatval($focus_spool['breaking_load_kn'] ?? 0) > 0 || floatval($focus_spool['breaking_load'] ?? 0) > 0))
            ? $focus_spool
            : ($sample_spool ?: $focus_spool);

        $used_sibling_sample = ($focus_spool && $sample_spool && intval($focus_spool['id']) !== intval($sample_spool['id'])
            && floatval($focus_spool['breaking_load_kn'] ?? 0) <= 0 && floatval($focus_spool['breaking_load'] ?? 0) <= 0);

        // 2. Resolve FG Product, Grade, Construction, Size, Metallic Area & Active FG Spec (qc_spec1)
        $qb = !empty($qc_batches[0]) ? $qc_batches[0] : array();
        $pe = !empty($prods[0]) ? $prods[0] : array();
        $pl = !empty($plans[0]) ? $plans[0] : array();
        $ds = !empty($designs[0]) ? $designs[0] : array();
        $dp = !empty($dispatches[0]) ? $dispatches[0] : array();
        $od = !empty($orders[0]) ? $orders[0] : array();

        $fg_product_id = intval($qb['product_id'] ?? ($pl['out_product_id'] ?? ($ds['fg_product_id'] ?? ($dp['product_id'] ?? ($od['product_id'] ?? 0)))));
        $grade_id      = intval($qb['product_grade'] ?? ($pl['grade_id'] ?? ($od['product_grade'] ?? 0)));
        $size_mm       = floatval($qb['finish_size'] ?? ($pe['size'] ?? ($ds['nominal_dia_mm'] ?? 0)));
        $construction  = trim((string)($qb['construction'] ?? ($pe['construction'] ?? ($ds['construction'] ?? ''))));
        $material_type = strtoupper(trim((string)($qb['material_type'] ?? ($ds['material_type'] ?? ''))));
        if ($material_type === '' && !empty($pe['material_grade'])) {
            $material_type = (stripos($pe['material_grade'], 'SS') !== false || stripos($pe['material_grade'], 'G3') !== false) ? 'SS' : 'GI';
        }
        $fg_product_name = trim((string)($dp['product_name'] ?? ($qb['product_name'] ?? ($pl['out_product_name'] ?? ($pe['spec_label'] ?? ($ds['design_name'] ?? ''))))));
        if ($fg_product_id > 0 && ($fg_product_name === '' || $fg_product_name === $construction) && $this->has_table('product')) {
            $pr_row = $this->db->select('name, size')->get_where('product', array('product_id' => $fg_product_id))->row_array();
            if (!empty($pr_row['name'])) $fg_product_name = $pr_row['name'];
            if ($size_mm <= 0 && !empty($pr_row['size'])) $size_mm = floatval($pr_row['size']);
        }

        // Lookup FG Specification (Internal + Customer override if any)
        $fg_spec = null;
        $cust_id = intval($dp['customer_id'] ?? ($od['customer_id'] ?? ($qb['customer_id'] ?? ($pl['customer_id'] ?? 0))));
        if ($cust_id <= 0 && !empty($dp['dispatch_id'])) {
            $d_c = $this->db->select('customer_id')->get_where('dispatch', array('dispatch_id' => intval($dp['dispatch_id'])))->row_array();
            if (!empty($d_c['customer_id'])) $cust_id = intval($d_c['customer_id']);
        }
        if ($this->has_table('qc_spec1')) {
            $spec_id_q = intval($qb['spec_id'] ?? 0);
            if ($spec_id_q > 0) {
                $try_s = $this->db->get_where('qc_spec1', array('id' => $spec_id_q))->row_array();
                if (!empty($try_s) && ($material_type === '' || strtoupper(trim((string)$try_s['material_type'])) === $material_type)) {
                    $fg_spec = $try_s;
                }
            }
            if (!$fg_spec && $fg_product_id > 0) {
                $fg_spec = $this->db->query("SELECT * FROM qc_spec1 WHERE product_id = ? AND status = 'Active' ORDER BY id ASC LIMIT 1", array($fg_product_id))->row_array();
            }
            if (!$fg_spec && $size_mm > 0 && $construction !== '') {
                $fg_spec = $this->db->query("
                    SELECT * FROM qc_spec1
                    WHERE ABS(size - ?) < 0.02 AND LOWER(TRIM(construction)) = LOWER(TRIM(?))
                      " . ($material_type !== '' ? "AND UPPER(TRIM(material_type)) = " . $this->db->escape($material_type) : "") . "
                      AND status = 'Active'
                    ORDER BY (bl_min_kn > 0) DESC, id ASC LIMIT 1
                ", array($size_mm, $construction))->row_array();
            }
            if ($fg_spec && $cust_id > 0 && $this->has_table('qc_spec1_customer')) {
                $cs_ov = $this->db->query("
                    SELECT * FROM qc_spec1_customer
                    WHERE spec_id = ? AND party_type = 'Customer' AND customer_id = ? AND status = 'Active'
                    LIMIT 1
                ", array(intval($fg_spec['id']), $cust_id))->row_array();
                if (!empty($cs_ov)) {
                    foreach (array('min_size','max_size','lay_length_min','lay_length_max','bl_min_kn','bl_min_kgf','uts_min','uts_max','zinc_coating_min') as $fk) {
                        if (isset($cs_ov[$fk]) && floatval($cs_ov[$fk]) > 0) $fg_spec[$fk] = $cs_ov[$fk];
                    }
                    $fg_spec['is_customer_spec'] = true;
                }
            }
        }

        $metallic_area = floatval($qb['metallic_area'] ?? ($fg_spec['metallic_area'] ?? 0));
        if ($metallic_area <= 0 && !empty($bom_items)) {
            $area_calc = 0.0;
            foreach ($bom_items as $bi) {
                $wd = floatval($bi['wire_dia_mm'] ?? 0);
                $wq = intval($bi['wire_qty'] ?? 0);
                if ($wd > 0 && $wq > 0) $area_calc += $wq * (M_PI / 4.0) * $wd * $wd;
            }
            if ($area_calc > 0) $metallic_area = round($area_calc, 4);
        }

        // 3. Evaluate FG QC Result vs Spec
        $obs_dia  = $eval_spool ? floatval($eval_spool['finish_size'] ?? 0) : $size_mm;
        $obs_lay  = $eval_spool ? floatval($eval_spool['lay_length'] ?? 0) : 0.0;
        $obs_bl_kn = $eval_spool ? floatval($eval_spool['breaking_load_kn'] ?? 0) : 0.0;
        $obs_bl_kg = $eval_spool ? floatval($eval_spool['breaking_load'] ?? 0) : 0.0;
        if ($obs_bl_kn <= 0 && $obs_bl_kg > 0) $obs_bl_kn = round(($obs_bl_kg * 9.80665) / 1000.0, 3);
        if ($obs_bl_kg <= 0 && $obs_bl_kn > 0) $obs_bl_kg = round(($obs_bl_kn * 1000.0) / 9.80665, 2);
        $obs_uts  = $eval_spool ? floatval($eval_spool['uts'] ?? 0) : 0.0;
        if ($obs_uts <= 0 && $obs_bl_kn > 0 && $metallic_area > 0) {
            $obs_uts = round(($obs_bl_kn * 1000.0) / $metallic_area, 1);
        }
        $obs_zn   = $eval_spool ? floatval($eval_spool['zinc_coating'] ?? 0) : 0.0;
        $obs_surf = $eval_spool ? trim((string)($eval_spool['surface_check'] ?: 'OK')) : 'OK';
        $obs_dec  = $eval_spool ? trim((string)($eval_spool['qc_decision'] ?: 'Pass')) : '';

        $spec_bl_min_kn  = floatval($fg_spec['bl_min_kn'] ?? 0);
        $spec_bl_min_kgf = floatval($fg_spec['bl_min_kgf'] ?? 0);
        if ($spec_bl_min_kgf <= 0 && $spec_bl_min_kn > 0) $spec_bl_min_kgf = round(($spec_bl_min_kn * 1000.0) / 9.80665, 2);
        $spec_uts_min    = floatval($fg_spec['uts_min'] ?? 0);
        $spec_dia_min    = floatval($fg_spec['min_size'] ?? 0);
        $spec_dia_max    = floatval($fg_spec['max_size'] ?? 0);
        $spec_lay_min    = floatval($fg_spec['lay_length_min'] ?? 0);
        $spec_lay_max    = floatval($fg_spec['lay_length_max'] ?? 0);
        $spec_zn_min     = floatval($fg_spec['zinc_coating_min'] ?? 0);

        $bl_margin_kn  = ($obs_bl_kn > 0 && $spec_bl_min_kn > 0) ? round($obs_bl_kn - $spec_bl_min_kn, 3) : 0.0;
        $bl_margin_kgf = ($obs_bl_kg > 0 && $spec_bl_min_kgf > 0) ? round($obs_bl_kg - $spec_bl_min_kgf, 2) : 0.0;
        $bl_margin_pct = ($obs_bl_kn > 0 && $spec_bl_min_kn > 0) ? round((($obs_bl_kn - $spec_bl_min_kn) / $spec_bl_min_kn) * 100.0, 2) : 0.0;

        $quality_verdict = 'untested';
        $quality_verdict_label = 'TTM Breaking Load रीडिंग दर्ज नहीं है';
        if ($obs_bl_kn > 0 && $spec_bl_min_kn > 0) {
            if ($obs_bl_kn < $spec_bl_min_kn) {
                $quality_verdict = 'below_spec';
                $quality_verdict_label = 'स्पेक से कम (' . $bl_margin_pct . '%) — Reject / Deviation जोखिम!';
            } elseif ($bl_margin_pct < 3.0) {
                $quality_verdict = 'borderline';
                $quality_verdict_label = 'पास — पर बिल्कुल बॉर्डरलाइन (+' . $bl_margin_pct . '% मार्जिन, सिर्फ़ +' . number_format($bl_margin_kgf, 1) . ' kgf ऊपर)! और बेहतर बन सकता है';
            } elseif ($bl_margin_pct < 8.0) {
                $quality_verdict = 'good';
                $quality_verdict_label = 'अच्छा पास (+' . $bl_margin_pct . '% सुरक्षा मार्जिन)';
            } else {
                $quality_verdict = 'excellent';
                $quality_verdict_label = 'मज़बूत हाई-टेन्साइल पास (+' . $bl_margin_pct . '% सुरक्षा मार्जिन)';
            }
        } elseif ($obs_bl_kn > 0) {
            $quality_verdict = 'good';
            $quality_verdict_label = 'टेस्टेड (' . number_format($obs_bl_kn, 3) . ' kN / ' . number_format($obs_bl_kg, 1) . ' kgf)';
        }

        // 4. Map BOM Base RM Wires -> Actual Used Lot No., Supplier, Purchase Bill, RM QC Wire UTS & Store Issue
        $rm_wires = $this->summarize_bom_rm_wires($bom_items, $designs, $prods);
        $entry_heat_str = trim((string)($pe['rm_heat_nos'] ?? ''));

        $grn_by_pid = array();
        foreach (($stage4['records'] ?? array()) as $gr) {
            $grn_by_pid[intval($gr['product_id'] ?? 0)][] = $gr;
        }
        $rmqc_by_pid = array();
        foreach (($stage5['records'] ?? array()) as $qr) {
            $rmqc_by_pid[intval($qr['product_id'] ?? 0)][] = $qr;
        }
        $iss_by_pid = array();
        foreach (($stage6['records']['issues'] ?? array()) as $ir) {
            $iss_by_pid[intval($ir['product_id'] ?? 0)][] = $ir;
        }

        $focus_spool_wt = floatval($focus_spool['coil_weight'] ?? 0);
        $rm_layers_accountability = array();
        foreach ($rm_wires as $rw) {
            $pid = intval($rw['rm_product_id']);
            $iss_list  = $iss_by_pid[$pid] ?? array();
            $rmqc_list = $rmqc_by_pid[$pid] ?? array();
            $grn_list  = $grn_by_pid[$pid] ?? array();

            // Resolve exact lot used for this wire
            $used_lot = '';
            $issue_slip_no = '';
            $issued_kg = 0.0;
            foreach ($iss_list as $ir) {
                $issued_kg += floatval($ir['issuequnt'] ?? 0);
                if ($used_lot === '' && trim((string)($ir['lotno'] ?? '')) !== '') {
                    $used_lot = trim((string)$ir['lotno']);
                }
                if ($issue_slip_no === '') {
                    $issue_slip_no = '#' . ($ir['indent_no'] ?: $ir['indent_store_req_id']);
                }
            }

            // Match RM QC batch corresponding to used_lot (or entry_heat_str)
            $matched_qc = null;
            foreach ($rmqc_list as $qr) {
                $hl = strtoupper((string)($qr['heat_list'] ?? $qr['heat_no'] ?? ''));
                if ($used_lot !== '' && stripos($hl, $used_lot) !== false) {
                    $matched_qc = $qr;
                    break;
                }
                if ($entry_heat_str !== '' && $hl !== '' && stripos($entry_heat_str, trim((string)$qr['heat_no'])) !== false) {
                    $matched_qc = $qr;
                    break;
                }
            }
            if (!$matched_qc && !empty($rmqc_list) && ($used_lot !== '' || !empty($grn_list))) {
                $matched_qc = $rmqc_list[0];
            }
            if ($used_lot === '' && $matched_qc && trim((string)($matched_qc['heat_no'] ?? '')) !== '') {
                // Only assign if this product actually had GRN or Issue!
                if (!empty($iss_list) || !empty($grn_list)) {
                    $used_lot = trim((string)$matched_qc['heat_no']);
                }
            }

            // Compute tested coil UTS / BL / Zinc on the matched RM QC batch (ignoring 0.00 untested coils!)
            $wire_uts_kgf = 0.0;
            $wire_uts_mpa = 0.0;
            $wire_bl_kgf  = 0.0;
            $wire_zn_gm2  = 0.0;
            $wire_dia_obs = 0.0;
            if ($matched_qc && !empty($matched_qc['coils'])) {
                $u_sum = 0.0; $u_cnt = 0;
                $m_sum = 0.0; $m_cnt = 0;
                $b_sum = 0.0; $b_cnt = 0;
                $z_sum = 0.0; $z_cnt = 0;
                $d_sum = 0.0; $d_cnt = 0;
                foreach ($matched_qc['coils'] as $cl) {
                    if (strtolower((string)($cl['qc_decision'] ?? 'pass')) === 'reject') continue;
                    if (floatval($cl['uts_kgf_mm2'] ?? 0) > 0) { $u_sum += floatval($cl['uts_kgf_mm2']); $u_cnt++; }
                    if (floatval($cl['uts_mpa'] ?? 0) > 0)     { $m_sum += floatval($cl['uts_mpa']);     $m_cnt++; }
                    if (floatval($cl['breaking_load_kgf'] ?? 0) > 0) { $b_sum += floatval($cl['breaking_load_kgf']); $b_cnt++; }
                    if (floatval($cl['zinc_coating'] ?? 0) > 0){ $z_sum += floatval($cl['zinc_coating']); $z_cnt++; }
                    if (floatval($cl['obs_dia'] ?? 0) > 0)     { $d_sum += floatval($cl['obs_dia']);     $d_cnt++; }
                }
                if ($u_cnt > 0) $wire_uts_kgf = round($u_sum / $u_cnt, 2);
                if ($m_cnt > 0) $wire_uts_mpa = round($m_sum / $m_cnt, 1);
                elseif ($wire_uts_kgf > 0) $wire_uts_mpa = round($wire_uts_kgf * 9.80665, 1);
                if ($b_cnt > 0) $wire_bl_kgf = round($b_sum / $b_cnt, 2);
                if ($z_cnt > 0) $wire_zn_gm2 = round($z_sum / $z_cnt, 1);
                if ($d_cnt > 0) $wire_dia_obs = round($d_sum / $d_cnt, 3);
            }

            $matched_grn = null;
            foreach ($grn_list as $gr) {
                if ($used_lot !== '' && strcasecmp(trim((string)($gr['lotno'] ?? '')), $used_lot) === 0) {
                    $matched_grn = $gr;
                    break;
                }
            }
            if (!$matched_grn && !empty($grn_list)) $matched_grn = $grn_list[0];

            $spool_share_kg = ($focus_spool_wt > 0 && $rw['share_pct'] > 0)
                ? round($focus_spool_wt * ($rw['share_pct'] / 100.0), 2)
                : 0.0;

            $has_trace = ($used_lot !== '' || !empty($matched_grn) || !empty($matched_qc));
            $rm_layers_accountability[] = array(
                'rm_product_id'    => $pid,
                'rm_product_name'  => $rw['rm_product_name'],
                'wire_dia_mm'      => $rw['wire_dia_mm'],
                'wire_count'       => $rw['wire_count'],
                'roles_label'      => implode(' + ', $rw['roles']),
                'share_pct'        => $rw['share_pct'],
                'batch_consumed_kg'=> $rw['consumed_kg'],
                'spool_consumed_kg'=> $spool_share_kg,
                'has_trace'        => $has_trace,
                'lot_no'           => $used_lot,
                'supplier_name'    => $matched_qc['supplier_name'] ?? ($matched_grn['supplier_name'] ?? ''),
                'invoice_no'       => $matched_grn['invoice_no'] ?? ($matched_qc['invoice_no'] ?? ''),
                'po_ref_no'        => $matched_grn['po_ref_no'] ?? '',
                'rm_qc_id'         => intval($matched_qc['id'] ?? 0),
                'rm_qc_no'         => $matched_qc['rm_qc_no'] ?? '',
                'issue_slip_no'    => $issue_slip_no,
                'issued_kg'        => round($issued_kg, 2),
                'wire_obs_dia_mm'  => $wire_dia_obs,
                'wire_bl_kgf'      => $wire_bl_kgf,
                'wire_uts_kgf_mm2' => $wire_uts_kgf,
                'wire_uts_mpa'     => $wire_uts_mpa,
                'wire_zinc_gm2'    => $wire_zn_gm2,
            );
        }

        return array(
            'fg_product_id'         => $fg_product_id,
            'fg_product_name'       => $fg_product_name,
            'grade_id'              => $grade_id,
            'material_type'         => $material_type,
            'construction'          => $construction,
            'size_mm'               => $size_mm,
            'metallic_area_mm2'     => $metallic_area,
            'customer_id'           => $cust_id,
            'customer_name'         => $dp['customer_name'] ?? ($od['customer_name'] ?? ($pl['customer_name'] ?? '')),
            'customer_po'           => $od['customer_po'] ?? ($pl['order_ref'] ?? ''),
            'sale_invoice_no'       => $dp['invoice_no_disp'] ?? '',
            'sale_date'             => $dp['entry_date'] ?? '',
            'sale_qty_kg'           => floatval($dp['qty'] ?? 0),
            'sale_rate'             => floatval($dp['rate'] ?? ($od['rate'] ?? 0)),
            'sale_grandtotal'       => floatval($dp['grandtotal'] ?? 0),
            'sale_spools_str'       => $dp['spool_nos'] ?? ($dp['spool_batch_no'] ?? ''),
            'focus_spool_no'        => $focus_spool['coil_no'] ?? '',
            'focus_spool_wt_kg'     => $focus_spool_wt,
            'focus_spool_has_own_bl'=> ($focus_spool && (floatval($focus_spool['breaking_load_kn'] ?? 0) > 0 || floatval($focus_spool['breaking_load'] ?? 0) > 0)),
            'used_sibling_sample'   => $used_sibling_sample,
            'sample_spool_no'       => $sample_spool['coil_no'] ?? ($eval_spool['coil_no'] ?? ''),
            'qc_batch_id'           => intval($qb['id'] ?? ($focus_spool['qc_log_test_id'] ?? 0)),
            'qc_batch_no'           => $qb['qc_batch_no'] ?? ($focus_spool['qc_batch_no'] ?? ''),
            'prod_entry_id'         => intval($pe['entry_id'] ?? 0),
            'machine_name'          => $pe['machine_name'] ?? ($qb['machine_name'] ?? ''),
            'operator_name'         => $pe['operator_name'] ?? ($qb['operator1'] ?? ''),
            'prod_date'             => $pe['entry_date'] ?? '',
            'prod_shift'            => $pe['shift'] ?? '',
            'set_pitch_mm'          => floatval($pe['pitch'] ?? ($ds['lay_length_mm'] ?? 0)),
            'set_rpm'               => floatval($pe['mc_speed'] ?? 0),
            'prod_qty_kg'           => floatval($pe['total_qty'] ?? 0),
            'prod_qty_mtr'          => floatval($pe['qty_in_meter'] ?? 0),
            'prod_scrap_kg'         => floatval($pe['scrap_qty'] ?? 0),
            'bom_code'              => $ds['design_code'] ?? '',
            'bom_stock_mode'        => $pe['bom_stock_mode'] ?? '',
            'fg_result'             => array(
                'obs_dia_mm'    => $obs_dia,
                'obs_lay_mm'    => $obs_lay,
                'obs_bl_kn'     => $obs_bl_kn,
                'obs_bl_kgf'    => $obs_bl_kg,
                'obs_uts_mpa'   => $obs_uts,
                'obs_zinc_gm2'  => $obs_zn,
                'obs_surface'   => $obs_surf,
                'qc_decision'   => $obs_dec,
            ),
            'fg_spec'               => array(
                'spec_code'        => $fg_spec['spec_code'] ?? '',
                'ref_standard'     => $fg_spec['ref_standard'] ?? '',
                'is_customer_spec' => !empty($fg_spec['is_customer_spec']),
                'dia_min'          => $spec_dia_min,
                'dia_max'          => $spec_dia_max,
                'lay_min'          => $spec_lay_min,
                'lay_max'          => $spec_lay_max,
                'bl_min_kn'        => $spec_bl_min_kn,
                'bl_min_kgf'       => $spec_bl_min_kgf,
                'uts_min'          => $spec_uts_min,
                'zinc_min'         => $spec_zn_min,
                'ht_1770_bl_kn'    => $metallic_area > 0 ? round(($metallic_area * 1770.0) / 1000.0, 3) : 0.0,
                'ht_1770_bl_kgf'   => $metallic_area > 0 ? round((($metallic_area * 1770.0) / 9.80665), 1) : 0.0,
            ),
            'bl_margin_kn'          => $bl_margin_kn,
            'bl_margin_kgf'         => $bl_margin_kgf,
            'bl_margin_pct'         => $bl_margin_pct,
            'quality_verdict'       => $quality_verdict,
            'quality_verdict_label' => $quality_verdict_label,
            'rm_layers'             => $rm_layers_accountability,
        );
    }

    /**
     * Build Historical + Live Store RM-Lot & Process Optimization Engine
     * Answers: "kya isse bhi behtar FG spec aa sakta hai kisi aur lot no se ya process me change karne se? Next repeat order ke liye kya karein?"
     */
    private function build_fg_optimization_advisor($fg_gen, $ids = array(), $bom_items = array(), $stages = array())
    {
        if (empty($fg_gen)) return null;

        $fg_pid        = intval($fg_gen['fg_product_id']);
        $grade_id      = intval($fg_gen['grade_id']);
        $size_mm       = floatval($fg_gen['size_mm']);
        $construction  = trim((string)$fg_gen['construction']);
        $material_type = trim((string)$fg_gen['material_type']);
        $area_mm2      = floatval($fg_gen['metallic_area_mm2']);
        $cur_bl_kn     = floatval($fg_gen['fg_result']['obs_bl_kn'] ?? 0);
        $cur_bl_kgf    = floatval($fg_gen['fg_result']['obs_bl_kgf'] ?? 0);
        $cur_uts_mpa   = floatval($fg_gen['fg_result']['obs_uts_mpa'] ?? 0);
        $cur_lay_mm    = floatval($fg_gen['fg_result']['obs_lay_mm'] ?? 0);
        $set_pitch_mm  = floatval($fg_gen['set_pitch_mm'] ?? 0);
        $set_rpm       = floatval($fg_gen['set_rpm'] ?? 0);
        $spec_bl_kn    = floatval($fg_gen['fg_spec']['bl_min_kn'] ?? 0);
        $spec_bl_kgf   = floatval($fg_gen['fg_spec']['bl_min_kgf'] ?? 0);
        $cur_qc_id     = intval($fg_gen['qc_batch_id'] ?? 0);

        // 1. Compute Weighted Input RM Wire UTS (MPa / kgf/mm2) of current batch & empirical Rope Spinning Efficiency Factor (eta_spin)
        $used_wire_uts_mpa = 0.0;
        $used_wire_uts_kgf = 0.0;
        $wt_sum = 0.0;
        foreach (($fg_gen['rm_layers'] ?? array()) as $rl) {
            if (floatval($rl['wire_uts_mpa']) > 0) {
                $w = max(1.0, floatval($rl['share_pct']));
                $used_wire_uts_mpa += floatval($rl['wire_uts_mpa']) * $w;
                $used_wire_uts_kgf += floatval($rl['wire_uts_kgf_mm2']) * $w;
                $wt_sum += $w;
            }
        }
        if ($wt_sum > 0) {
            $used_wire_uts_mpa = round($used_wire_uts_mpa / $wt_sum, 1);
            $used_wire_uts_kgf = round($used_wire_uts_kgf / $wt_sum, 2);
        }

        // Standard spinning efficiency factor: ~0.916 for 7x7, ~0.935 for 1x19, ~0.895 for 7x19
        $default_spin_eff = (stripos($construction, '19') !== false && stripos($construction, '7x') !== false) ? 0.895
                          : ((stripos($construction, '1x') !== false) ? 0.935 : 0.916);
        $empirical_spin_eff = $default_spin_eff;
        if ($cur_uts_mpa > 0 && $used_wire_uts_mpa > 0) {
            $ratio = $cur_uts_mpa / $used_wire_uts_mpa;
            if ($ratio >= 0.78 && $ratio <= 0.99) {
                $empirical_spin_eff = round($ratio, 4);
            }
        }
        $optimized_spin_eff = min(0.945, round(max($empirical_spin_eff + 0.014, $default_spin_eff + 0.012), 4));

        // 2. Scan Past Production + FG QC History for this Product / Size + Construction + Material
        $historical_runs = array();
        $golden_run = null;
        if ($this->has_table('qc_log_test') && $this->has_table('qc_test1')) {
            $conds = array("L.status = 'Active'");
            $args  = array();
            if ($fg_pid > 0 && $size_mm > 0 && $construction !== '') {
                $conds[] = "(L.product_id = ? OR (ABS(L.finish_size - ?) < 0.03 AND LOWER(TRIM(L.construction)) = LOWER(TRIM(?))))";
                $args[] = $fg_pid; $args[] = $size_mm; $args[] = $construction;
            } elseif ($fg_pid > 0) {
                $conds[] = "L.product_id = ?";
                $args[] = $fg_pid;
            } elseif ($size_mm > 0 && $construction !== '') {
                $conds[] = "ABS(L.finish_size - ?) < 0.03 AND LOWER(TRIM(L.construction)) = LOWER(TRIM(?))";
                $args[] = $size_mm; $args[] = $construction;
            }
            if ($material_type !== '') {
                $conds[] = "UPPER(TRIM(L.material_type)) = ?";
                $args[] = $material_type;
            }

            $hrows = $this->db->query("
                SELECT L.id AS qc_batch_id, L.qc_batch_no, L.entry_date AS qc_date, L.prod_entry_id,
                       L.finish_size, L.construction, L.material_type, L.metallic_area,
                       PE.entry_date AS prod_date, PE.pitch AS set_pitch_mm, PE.mc_speed AS set_rpm,
                       PE.total_qty AS prod_kg, PE.scrap_qty AS scrap_kg, PE.eff_per, PE.rm_heat_nos,
                       COALESCE(M.name, '') AS machine_name,
                       COALESCE(C.name, '') AS customer_name,
                       COUNT(T.id) AS total_spools,
                       MAX(T.breaking_load_kn) AS max_bl_kn,
                       AVG(CASE WHEN T.breaking_load_kn > 0 THEN T.breaking_load_kn END) AS avg_bl_kn,
                       MAX(T.breaking_load) AS max_bl_kgf,
                       AVG(CASE WHEN T.uts > 0 THEN T.uts END) AS avg_uts_mpa,
                       AVG(CASE WHEN T.lay_length > 0 THEN T.lay_length END) AS avg_lay_mm,
                       AVG(CASE WHEN T.zinc_coating > 0 THEN T.zinc_coating END) AS avg_zinc_gm2
                FROM qc_log_test L
                LEFT JOIN qc_test1 T ON T.qc_log_test_id = L.id
                LEFT JOIN production_entry PE ON PE.entry_id = L.prod_entry_id
                LEFT JOIN machine_list M ON M.mc_id = COALESCE(NULLIF(PE.mc_id,0), L.mc_no)
                LEFT JOIN customer C ON C.id = L.customer_id
                WHERE " . implode(' AND ', $conds) . "
                GROUP BY L.id
                ORDER BY avg_bl_kn DESC, L.id DESC
                LIMIT 12
            ", $args)->result_array();

            foreach ($hrows as $hr) {
                $b_kn  = round(floatval($hr['avg_bl_kn'] ?: $hr['max_bl_kn']), 3);
                $b_kgf = floatval($hr['max_bl_kgf']) > 0 ? round(floatval($hr['max_bl_kgf']), 2) : ($b_kn > 0 ? round(($b_kn * 1000.0) / 9.80665, 2) : 0.0);
                $u_mpa = round(floatval($hr['avg_uts_mpa']), 1);
                $p_kg  = floatval($hr['prod_kg'] ?? 0);
                $s_kg  = floatval($hr['scrap_kg'] ?? 0);
                $s_pct = ($p_kg + $s_kg) > 0 ? round(($s_kg / ($p_kg + $s_kg)) * 100.0, 2) : 0.0;

                $item = array(
                    'qc_batch_id'   => intval($hr['qc_batch_id']),
                    'qc_batch_no'   => (string)$hr['qc_batch_no'],
                    'is_current'    => (intval($hr['qc_batch_id']) === $cur_qc_id),
                    'date'          => $hr['prod_date'] ?: $hr['qc_date'],
                    'customer_name' => (string)$hr['customer_name'],
                    'machine_name'  => (string)$hr['machine_name'],
                    'rm_heat_nos'   => trim((string)($hr['rm_heat_nos'] ?? '')),
                    'set_pitch_mm'  => round(floatval($hr['set_pitch_mm'] ?? 0), 2),
                    'obs_lay_mm'    => round(floatval($hr['avg_lay_mm'] ?? 0), 2),
                    'set_rpm'       => round(floatval($hr['set_rpm'] ?? 0), 0),
                    'bl_kn'         => $b_kn,
                    'bl_kgf'        => $b_kgf,
                    'uts_mpa'       => $u_mpa,
                    'scrap_pct'     => $s_pct,
                    'eff_per'       => round(floatval($hr['eff_per'] ?? 0), 1),
                    'delta_bl_kn'   => ($b_kn > 0 && $cur_bl_kn > 0) ? round($b_kn - $cur_bl_kn, 3) : 0.0,
                    'delta_bl_kgf'  => ($b_kgf > 0 && $cur_bl_kgf > 0) ? round($b_kgf - $cur_bl_kgf, 1) : 0.0,
                );
                $historical_runs[] = $item;
                if ($b_kn > 0 && (!$golden_run || $b_kn > $golden_run['bl_kn'])) {
                    $golden_run = $item;
                }
            }
        }

        // 3. Scan Alternative / Stronger RM Lots Currently in Store, WIP & RM QC History for Every Required BOM Wire!
        $rm_wire_options = array();
        $best_available_pred_bl_kn  = 0.0;
        $best_available_pred_bl_kgf = 0.0;
        $best_available_opt_bl_kn   = 0.0;
        $best_available_opt_bl_kgf  = 0.0;
        $best_store_lot_highlights  = array();

        $weighted_best_wire_mpa = 0.0;
        $weighted_best_share    = 0.0;

        foreach (($fg_gen['rm_layers'] ?? array()) as $rl) {
            $rm_pid = intval($rl['rm_product_id']);
            $used_lot_u = strtoupper(trim((string)($rl['lot_no'] ?? '')));
            $used_u_kgf = floatval($rl['wire_uts_kgf_mm2'] ?? 0);
            $cand_lots = $this->get_available_rm_lots_for_product($rm_pid, $grade_id, floatval($rl['wire_dia_mm']), $material_type);

            $best_lot_for_wire = null;
            foreach ($cand_lots as &$cl) {
                $is_used = ($used_lot_u !== '' && strtoupper(trim((string)$cl['lot_no'])) === $used_lot_u);
                $cl['is_used_in_this_batch'] = $is_used;
                $cl['delta_uts_kgf'] = ($cl['avg_uts_kgf_mm2'] > 0 && $used_u_kgf > 0)
                    ? round($cl['avg_uts_kgf_mm2'] - $used_u_kgf, 2)
                    : 0.0;

                // Predict FG Rope Breaking Load if this RM lot's wire UTS is used across the rope
                if ($cl['avg_uts_mpa'] > 0 && $area_mm2 > 0) {
                    $p_kn_same = round(($cl['avg_uts_mpa'] * $area_mm2 * $empirical_spin_eff) / 1000.0, 3);
                    $p_kn_opt  = round(($cl['avg_uts_mpa'] * $area_mm2 * $optimized_spin_eff) / 1000.0, 3);
                    $cl['pred_fg_bl_kn']       = $p_kn_same;
                    $cl['pred_fg_bl_kgf']      = round(($p_kn_same * 1000.0) / 9.80665, 1);
                    $cl['pred_fg_uts_mpa']     = round($cl['avg_uts_mpa'] * $empirical_spin_eff, 1);
                    $cl['pred_opt_fg_bl_kn']   = $p_kn_opt;
                    $cl['pred_opt_fg_bl_kgf']  = round(($p_kn_opt * 1000.0) / 9.80665, 1);
                    $cl['gain_fg_bl_kgf']      = $cur_bl_kgf > 0 ? round($cl['pred_fg_bl_kgf'] - $cur_bl_kgf, 1) : 0.0;
                    $cl['gain_opt_fg_bl_kgf']  = $cur_bl_kgf > 0 ? round($cl['pred_opt_fg_bl_kgf'] - $cur_bl_kgf, 1) : 0.0;
                } else {
                    $cl['pred_fg_bl_kn'] = 0.0; $cl['pred_fg_bl_kgf'] = 0.0; $cl['pred_fg_uts_mpa'] = 0.0;
                    $cl['pred_opt_fg_bl_kn'] = 0.0; $cl['pred_opt_fg_bl_kgf'] = 0.0;
                    $cl['gain_fg_bl_kgf'] = 0.0; $cl['gain_opt_fg_bl_kgf'] = 0.0;
                }

                $tot_avail = floatval($cl['store_avail_kg']) + floatval($cl['wip_avail_kg']);
                if (!$best_lot_for_wire && $cl['avg_uts_mpa'] > 0 && $tot_avail > 0) {
                    $best_lot_for_wire = $cl;
                }
                if (!$is_used && $cl['avg_uts_kgf_mm2'] > $used_u_kgf && $tot_avail > 0) {
                    $best_store_lot_highlights[] = array(
                        'rm_product_name' => $rl['rm_product_name'],
                        'better_lot_no'   => $cl['lot_no'],
                        'supplier_name'   => $cl['supplier_name'],
                        'store_avail_kg'  => $cl['store_avail_kg'],
                        'wip_avail_kg'    => $cl['wip_avail_kg'],
                        'better_uts_kgf'  => $cl['avg_uts_kgf_mm2'],
                        'used_lot_no'     => $rl['lot_no'] ?: 'None',
                        'used_uts_kgf'    => $used_u_kgf,
                        'pred_fg_bl_kn'   => $cl['pred_fg_bl_kn'],
                        'pred_fg_bl_kgf'  => $cl['pred_fg_bl_kgf'],
                        'pred_opt_bl_kn'  => $cl['pred_opt_fg_bl_kn'],
                        'pred_opt_bl_kgf' => $cl['pred_opt_fg_bl_kgf'],
                        'gain_kgf'        => $cl['gain_fg_bl_kgf'],
                        'gain_opt_kgf'    => $cl['gain_opt_fg_bl_kgf'],
                    );
                }
            }
            unset($cl);

            $pick_mpa = $best_lot_for_wire ? floatval($best_lot_for_wire['avg_uts_mpa']) : floatval($rl['wire_uts_mpa']);
            if ($pick_mpa > 0) {
                $sh = max(1.0, floatval($rl['share_pct']));
                $weighted_best_wire_mpa += $pick_mpa * $sh;
                $weighted_best_share += $sh;
            }

            $rm_wire_options[] = array(
                'rm_product_id'   => $rm_pid,
                'rm_product_name' => $rl['rm_product_name'],
                'wire_dia_mm'     => $rl['wire_dia_mm'],
                'wire_count'      => $rl['wire_count'],
                'share_pct'       => $rl['share_pct'],
                'used_lot_no'     => $rl['lot_no'],
                'used_uts_kgf'    => $used_u_kgf,
                'has_trace'       => $rl['has_trace'],
                'best_lot'        => $best_lot_for_wire,
                'lots'            => $cand_lots,
            );
        }

        if ($weighted_best_share > 0 && $area_mm2 > 0) {
            $best_mpa = $weighted_best_wire_mpa / $weighted_best_share;
            $best_available_pred_bl_kn  = round(($best_mpa * $area_mm2 * $empirical_spin_eff) / 1000.0, 3);
            $best_available_pred_bl_kgf = round(($best_available_pred_bl_kn * 1000.0) / 9.80665, 1);
            $best_available_opt_bl_kn   = round(($best_mpa * $area_mm2 * $optimized_spin_eff) / 1000.0, 3);
            $best_available_opt_bl_kgf  = round(($best_available_opt_bl_kn * 1000.0) / 9.80665, 1);
        }

        // 4. Ideal Target RM Wire UTS to achieve +10% Safety Cushion & 1770 High-Tensile Class
        $target_safe_bl_kn = $spec_bl_kn > 0 ? round($spec_bl_kn * 1.10, 3) : ($cur_bl_kn > 0 ? round($cur_bl_kn * 1.08, 3) : 0.0);
        $target_safe_bl_kgf = $target_safe_bl_kn > 0 ? round(($target_safe_bl_kn * 1000.0) / 9.80665, 1) : 0.0;
        $req_wire_uts_mpa_for_10pct = ($target_safe_bl_kn > 0 && $area_mm2 > 0)
            ? round(($target_safe_bl_kn * 1000.0) / ($area_mm2 * $empirical_spin_eff), 0)
            : 1850;
        $req_wire_uts_kgf_for_10pct = round($req_wire_uts_mpa_for_10pct / 9.80665, 0);

        // Recommended Lay Pitch range (6.7x to 7.2x nominal rope dia for 7x7, 8.5x to 10.5x for 1x19)
        $lay_mult_min = (stripos($construction, '1x') !== false) ? 9.0 : 6.7;
        $lay_mult_max = (stripos($construction, '1x') !== false) ? 10.5 : 7.1;
        $rec_pitch_min = $size_mm > 0 ? round($size_mm * $lay_mult_min, 1) : 20.0;
        $rec_pitch_max = $size_mm > 0 ? round($size_mm * $lay_mult_max, 1) : 21.3;
        $pitch_slip_mm = ($set_pitch_mm > 0 && $cur_lay_mm > 0) ? round($set_pitch_mm - $cur_lay_mm, 2) : 0.0;

        // 5. Build Actionable Stage-by-Stage Repeat-Order Recipe ("Next Time Same Customer Order Comes")
        $stage_recipe = array();

        // Step 1: RM Selection
        $fmt_lot = function($ln) {
            $s = trim((string)$ln);
            if ($s === '') return 'N/A';
            return (stripos($s, 'lot') === 0) ? $s : ('Lot ' . $s);
        };
        $rm_rec_lines = array();
        foreach ($rm_wire_options as $wo) {
            if (!empty($wo['best_lot'])) {
                $blt = $wo['best_lot'];
                $avail_tot = round(floatval($blt['store_avail_kg']) + floatval($blt['wip_avail_kg']), 1);
                if (!$blt['is_used_in_this_batch'] && floatval($blt['avg_uts_kgf_mm2']) > floatval($wo['used_uts_kgf'])) {
                    $rm_rec_lines[] = $wo['rm_product_name'] . ' (' . $wo['share_pct'] . '%): स्टोर में मौजूद ' . $fmt_lot($blt['lot_no']) . ' चुनें (UTS ' . $blt['avg_uts_kgf_mm2'] . ' kgf/mm² · ' . $avail_tot . ' Kg उपलब्ध — पुराने ' . $fmt_lot($wo['used_lot_no']) . ' के ' . $wo['used_uts_kgf'] . ' kgf/mm² से मज़बूत, अनुमानित FG BL ~' . $blt['pred_fg_bl_kn'] . '–' . $blt['pred_opt_fg_bl_kn'] . ' kN / ' . $blt['pred_fg_bl_kgf'] . '–' . $blt['pred_opt_fg_bl_kgf'] . ' kgf)।';
                } else {
                    $rm_rec_lines[] = $wo['rm_product_name'] . ' (' . $wo['share_pct'] . '%): ' . $fmt_lot($blt['lot_no']) . ' (' . $blt['avg_uts_kgf_mm2'] . ' kgf/mm² · ' . $avail_tot . ' Kg उपलब्ध)। +10% एक्स्ट्रा मार्जिन (' . $target_safe_bl_kn . ' kN / ' . $target_safe_bl_kgf . ' kgf) के लिए सप्लायर से ' . $req_wire_uts_kgf_for_10pct . '–' . ($req_wire_uts_kgf_for_10pct + 12) . ' kgf/mm² टेन्साइल वाला लॉट मँगाएँ।';
                }
            } else {
                $rm_rec_lines[] = $wo['rm_product_name'] . ' (' . $wo['wire_count'] . ' wires · ' . $wo['share_pct'] . '% हिस्सा): अभी स्टोर में कोई टेस्टेड लॉट नहीं है! प्रोडक्शन से पहले ' . $req_wire_uts_kgf_for_10pct . '–' . ($req_wire_uts_kgf_for_10pct + 12) . ' kgf/mm² टेन्साइल और Zinc ≥ 50 g/m² वाला वायर खरीदकर RM QC व Store Issue करें।';
            }
        }
        $stage_recipe[] = array(
            'stage'  => '1. RM Wire & Lot Selection (स्टोर/खरीद)',
            'status' => !empty($best_store_lot_highlights) ? 'upgrade_ready' : 'action',
            'target' => 'RM Wire UTS ≥ ' . $req_wire_uts_kgf_for_10pct . ' kgf/mm² (' . $req_wire_uts_mpa_for_10pct . ' MPa)',
            'advice' => implode(' ', $rm_rec_lines),
        );

        // Step 2: Bobbin Winding
        $stage_recipe[] = array(
            'stage'  => '2. Bobbin Winding (बॉबिन वाइंडिंग)',
            'status' => 'guide',
            'target' => 'समान वाइंडिंग टेंशन + माइक्रोमीटर Dia चेक (±0.008 mm)',
            'advice' => 'कोर और आउटर वायर के बॉबिन अलग-अलग टैग के साथ भरें, ढीले टर्न/ओवरलैप न होने दें ताकि Strander पर वायर झटका खाकर पतला या टूटे नहीं।',
        );

        // Step 3: Stranding
        if (stripos($construction, '7x') !== false || stripos($construction, '3x') !== false) {
            $core_strand_lay = $size_mm > 0 ? round($size_mm * 3.3, 1) . '–' . round($size_mm * 3.7, 1) . ' mm' : '9.5–11.0 mm';
            $stage_recipe[] = array(
                'stage'  => '3. Tubular Stranding (1x7 कोर व आउटर स्ट्रैंड)',
                'status' => ($fg_gen['bom_stock_mode'] === 'EXPLODE_RM') ? 'tip' : 'guide',
                'target' => 'Strand Lay ' . $core_strand_lay . ' · सभी 6 आउटर बॉबिन का बराबर ब्रेक टेंशन',
                'advice' => 'सभी 6 आउटर बॉबिन का पे-ऑफ ब्रेक टेंशन बराबर रखें (असमान टेंशन होने पर TTM टेस्ट में 1-2 तार पहले टूट जाते हैं और Breaking Load 3–5% गिर जाता है)। बेहतर स्टेज ट्रेसबिलिटी के लिए Stage-by-Stage मोड में 1x7 स्ट्रैंड एंट्री भी दर्ज कर सकते हैं।',
            );
        }

        // Step 4: Rope Closing / Final Stranding
        $pitch_note = 'क्लोजिंग Lay Pitch को ' . $rec_pitch_min . '–' . $rec_pitch_max . ' mm (' . $lay_mult_min . '–' . $lay_mult_max . '×Dia) पर लॉक रखें और Preforming पिन बराबर सेट करें।';
        if (abs($pitch_slip_mm) >= 1.2) {
            $pitch_note = 'ध्यान दें: मशीन में Set Pitch ' . $set_pitch_mm . ' mm दर्ज था जबकि QC में असली Lay ' . $cur_lay_mm . ' mm निकला (' . ($pitch_slip_mm > 0 ? '-' : '+') . abs($pitch_slip_mm) . ' mm अंतर)! कैपस्टन स्लिप/चेंज-गियर चेक करें और ' . $rec_pitch_min . '–' . $rec_pitch_max . ' mm पर स्थिर रखें — सही ले-एंगल से स्पिनिंग लॉस ' . round((1 - $empirical_spin_eff) * 100, 1) . '% से घटकर ~' . round((1 - $optimized_spin_eff) * 100, 1) . '% रह जाता है (+8 से +12 kgf अतिरिक्त BL लाभ)।';
        }
        if ($set_rpm <= 0) {
            $pitch_note .= ' साथ ही मशीन की असली M/C Speed (RPM) ज़रूर दर्ज करें (पिछली एंट्री में RPM = 0 था) ताकि अगली बार बेस्ट स्पीड vs स्क्रैप की तुलना हो सके।';
        }
        $stage_recipe[] = array(
            'stage'  => '4. Rope Closing / Final Machine Setting (' . ($fg_gen['machine_name'] ?: 'Closer / Strander') . ')',
            'status' => (abs($pitch_slip_mm) >= 1.2 || $set_rpm <= 0) ? 'action' : 'guide',
            'target' => 'Target Lay Pitch: ' . $rec_pitch_min . '–' . $rec_pitch_max . ' mm · Spin Eff ≥ ' . round($optimized_spin_eff * 100, 1) . '%',
            'advice' => $pitch_note,
        );

        // Step 5: Rewinding & FG Spool QC
        $qc_note = 'TTM Breaking Load, Lay Length और ' . ($material_type === 'GI' ? 'Zinc Coating (≥ ' . (floatval($fg_gen['fg_spec']['zinc_min']) ?: 50) . ' g/m²) ' : 'Surface ') . 'टेस्ट करें।';
        if (!empty($fg_gen['used_sibling_sample']) || !$fg_gen['focus_spool_has_own_bl']) {
            $qc_note .= ' FG QC फॉर्म में नए "⚡ Apply Sample TTM / Lay to All Spools" बटन का उपयोग करें ताकि सैंपल स्पूल (' . ($fg_gen['sample_spool_no'] ?: 'SP-02') . ') की बैच TTM रीडिंग और Mtr लंबाई सभी स्पूल पर साफ़ दर्ज हो और Customer TC में 0.00 न दिखे।';
        }
        $stage_recipe[] = array(
            'stage'  => '5. Spooling & FG QC / PDIR',
            'status' => (!$fg_gen['focus_spool_has_own_bl']) ? 'action' : 'guide',
            'target' => 'Target FG BL ≥ ' . ($target_safe_bl_kn > 0 ? ($target_safe_bl_kn . ' kN (' . $target_safe_bl_kgf . ' kgf)') : 'Spec + 10%'),
            'advice' => $qc_note,
        );

        // Executive Answer Banner ("Kya isse behtar FG spec aa sakta hai?")
        $can_improve = (!empty($best_store_lot_highlights) || ($golden_run && $golden_run['delta_bl_kn'] > 0.05) || $fg_gen['quality_verdict'] === 'borderline' || $fg_gen['quality_verdict'] === 'below_spec');
        $headline = '';
        if (!empty($best_store_lot_highlights)) {
            $hl0 = $best_store_lot_highlights[0];
            $headline = 'हाँ! आपके अपने स्टोर में ही ज़्यादा टेन्साइल वाला "' . $hl0['rm_product_name'] . '" Lot "' . $hl0['better_lot_no'] . '" (' . $hl0['better_uts_kgf'] . ' kgf/mm², ' . number_format($hl0['store_avail_kg'], 0) . ' Kg उपलब्ध) मौजूद है — इसे चुनने और क्लोजिंग Pitch ' . $rec_pitch_min . '–' . $rec_pitch_max . ' mm रखने से FG Breaking Load ' . number_format($cur_bl_kn, 3) . ' kN (' . number_format($cur_bl_kgf, 0) . ' kgf) से बढ़कर ~' . number_format($hl0['pred_fg_bl_kn'], 2) . '–' . number_format($hl0['pred_opt_bl_kn'], 2) . ' kN (~' . number_format($hl0['pred_fg_bl_kgf'], 0) . '–' . number_format($hl0['pred_opt_bl_kgf'], 0) . ' kgf, +' . number_format($hl0['gain_kgf'], 0) . ' से +' . number_format($hl0['gain_opt_kgf'], 0) . ' kgf मज़बूत) आ सकता है!';
        } elseif ($golden_run && !$golden_run['is_current'] && $golden_run['delta_bl_kn'] > 0.03) {
            $headline = 'हाँ! पास्ट बैच ' . $golden_run['qc_batch_no'] . ' (Lot: ' . ($golden_run['rm_heat_nos'] ?: 'N/A') . ', Pitch: ' . $golden_run['set_pitch_mm'] . ' mm, M/C: ' . $golden_run['machine_name'] . ') में इससे बेहतर ' . number_format($golden_run['bl_kn'], 3) . ' kN (' . number_format($golden_run['bl_kgf'], 1) . ' kgf · +' . number_format($golden_run['delta_bl_kgf'], 1) . ' kgf) रिजल्ट आ चुका है!';
        } else {
            $headline = 'वर्तमान बैच में ' . ($used_wire_uts_kgf > 0 ? ($used_wire_uts_kgf . ' kgf/mm² टेन्साइल वायर से ') : '') . number_format($cur_bl_kn, 3) . ' kN (' . number_format($cur_bl_kgf, 1) . ' kgf) प्राप्त हुआ। +10% सुरक्षित मार्जिन (' . $target_safe_bl_kn . ' kN / ' . $target_safe_bl_kgf . ' kgf) पाने के लिए ' . $req_wire_uts_kgf_for_10pct . '+ kgf/mm² RM लॉट और ' . $rec_pitch_min . '–' . $rec_pitch_max . ' mm Pitch चुनें।';
        }

        return array(
            'can_improve'                 => $can_improve,
            'headline'                    => $headline,
            'used_wire_uts_kgf'           => $used_wire_uts_kgf,
            'used_wire_uts_mpa'           => $used_wire_uts_mpa,
            'empirical_spin_eff_pct'      => round($empirical_spin_eff * 100.0, 2),
            'optimized_spin_eff_pct'      => round($optimized_spin_eff * 100.0, 2),
            'best_available_pred_bl_kn'   => $best_available_pred_bl_kn,
            'best_available_pred_bl_kgf'  => $best_available_pred_bl_kgf,
            'best_available_opt_bl_kn'    => $best_available_opt_bl_kn,
            'best_available_opt_bl_kgf'   => $best_available_opt_bl_kgf,
            'target_safe_bl_kn'           => $target_safe_bl_kn,
            'target_safe_bl_kgf'          => $target_safe_bl_kgf,
            'req_wire_uts_kgf_for_10pct'  => $req_wire_uts_kgf_for_10pct,
            'req_wire_uts_mpa_for_10pct'  => $req_wire_uts_mpa_for_10pct,
            'rec_pitch_min_mm'            => $rec_pitch_min,
            'rec_pitch_max_mm'            => $rec_pitch_max,
            'pitch_slip_mm'               => $pitch_slip_mm,
            'golden_run'                  => $golden_run,
            'historical_runs'             => $historical_runs,
            'best_store_lot_highlights'   => $best_store_lot_highlights,
            'rm_wire_options'             => $rm_wire_options,
            'stage_recipe'                => $stage_recipe,
        );
    }

    /**
     * Public Fast Recipe Advisor for Order Booking (Dispatch/add_schedule) & Shopfloor Machine Run (Production/rope_pro_add)
     */
    public function get_product_recipe_advisor($fg_product_id = 0, $grade_id = 0, $customer_id = 0, $design_id = 0)
    {
        $fg_product_id = intval($fg_product_id);
        $grade_id      = intval($grade_id);
        $customer_id   = intval($customer_id);
        $design_id     = intval($design_id);

        if ($fg_product_id <= 0 && $design_id <= 0) return null;

        // Find latest FG QC batch or Production Entry or Design for this FG product
        $latest_qc_id = 0;
        if ($fg_product_id > 0 && $this->has_table('qc_log_test')) {
            $q = $this->db->query("
                SELECT id FROM qc_log_test
                WHERE product_id = ? AND status = 'Active'
                ORDER BY (customer_id = ?) DESC, id DESC LIMIT 1
            ", array($fg_product_id, $customer_id))->row_array();
            if (!empty($q['id'])) $latest_qc_id = intval($q['id']);
        }
        if ($latest_qc_id > 0) {
            $chain = $this->build_trace_chain('fg_qc', $latest_qc_id);
            if (!empty($chain['fg_genealogy'])) {
                return array(
                    'has_past_history'     => true,
                    'fg_genealogy'         => $chain['fg_genealogy'],
                    'optimization_advisor' => $chain['optimization_advisor'],
                );
            }
        }

        // Fallback when product has a BOM Design + Spec but 0 past production runs yet: build live Store RM Lot + Spec Recipe directly!
        $design = null;
        if ($design_id > 0 && $this->has_table('product_design')) {
            $design = $this->db->get_where('product_design', array('id' => $design_id))->row_array();
            if ($fg_product_id <= 0 && !empty($design['fg_product_id'])) $fg_product_id = intval($design['fg_product_id']);
        } elseif ($fg_product_id > 0 && $this->has_table('product_design')) {
            $design = $this->db->query("
                SELECT * FROM product_design
                WHERE fg_product_id = ? AND status = 'Active'
                ORDER BY (grade_id = ?) DESC, stage_no DESC, id DESC LIMIT 1
            ", array($fg_product_id, $grade_id))->row_array();
        }

        $bom_items = array();
        if (!empty($design['id']) && $this->has_table('product_design_items')) {
            $bom_items = $this->db->query("
                SELECT DI.*, COALESCE(P.name, '') AS rm_product_name
                FROM product_design_items DI
                LEFT JOIN product P ON P.product_id = DI.rm_product_id
                WHERE DI.design_id = ?
                ORDER BY DI.layer_no ASC, DI.id ASC
            ", array(intval($design['id'])))->result_array();
        }

        $pr = ($fg_product_id > 0 && $this->has_table('product'))
            ? $this->db->get_where('product', array('product_id' => $fg_product_id))->row_array()
            : array();

        $size_mm = floatval($design['nominal_dia_mm'] ?? ($pr['size'] ?? 0));
        $construction = trim((string)($design['construction'] ?? ''));
        if ($construction === '' && !empty($pr['name']) && preg_match('/\(([^)]+)\)/', $pr['name'], $m)) {
            $construction = $m[1];
        }
        $mat = strtoupper(trim((string)($design['material_type'] ?? '')));
        if ($mat === '' && !empty($pr['name'])) {
            $mat = (preg_match('/\bSS\b|304|316/i', $pr['name'])) ? 'SS' : 'GI';
        }

        $fake_stages = array(
            array('records' => array()),
            array('records' => array('plans' => array(), 'designs' => $design ? array($design) : array(), 'bom_items' => $bom_items)),
            array('records' => array()),
            array('records' => array()),
            array('records' => array()),
            array('records' => array('issues' => array())),
            array('records' => array(array('size' => $size_mm, 'construction' => $construction, 'material_grade' => $mat))),
            array('records' => array('spools' => array(), 'qc_batches' => array(array('product_id' => $fg_product_id, 'product_grade' => $grade_id, 'customer_id' => $customer_id, 'finish_size' => $size_mm, 'construction' => $construction, 'material_type' => $mat)), 'dispatches' => array())),
        );
        $fg_gen = $this->build_fg_to_rm_genealogy('plan', 0, array(), $bom_items, $fake_stages);
        $opt    = $this->build_fg_optimization_advisor($fg_gen, array(), $bom_items, $fake_stages);

        return array(
            'has_past_history'     => false,
            'fg_genealogy'         => $fg_gen,
            'optimization_advisor' => $opt,
        );
    }
}
