<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Salesreturnmodel extends CI_Model
{
    public function generate_srn_no()
    {
        $prefix = 'SRN-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM sales_return WHERE srn_no LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM sales_return WHERE srn_no = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function generate_cn_no()
    {
        $prefix = 'CN-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM sales_return WHERE credit_note_no LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM sales_return WHERE credit_note_no = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function get_active_dispatches_for_return()
    {
        return $this->db->query("
            SELECT D.dispatch_id, D.dispatch_no, D.entry_date, D.customer_id, D.grandtotal2, D.total, D.type_of_bill,
                   COALESCE(C.name, CONCAT('Customer #', D.customer_id)) AS customer_name,
                   COALESCE((SELECT SUM(DD.qty) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id), 0) AS total_qty,
                   COALESCE((SELECT SUM(SR.total_return_qty) FROM sales_return SR WHERE SR.dispatch_id = D.dispatch_id AND SR.status = 'Active'), 0) AS returned_qty
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            WHERE D.is_it_cancel = 0
            ORDER BY D.entry_date DESC, D.dispatch_id DESC
            LIMIT 120
        ")->result_array();
    }

    public function get_customer_ledger_balance($customer_id)
    {
        $customer_id = intval($customer_id);
        if ($customer_id <= 0) return array('ledger_id' => 0, 'balance' => 0.0, 'dr_total' => 0.0, 'cr_total' => 0.0);
        $led = $this->db->get_where('acc_ledgers', array('customer_id' => $customer_id))->row_array();
        if (empty($led)) return array('ledger_id' => 0, 'balance' => 0.0, 'dr_total' => 0.0, 'cr_total' => 0.0);

        $lid = intval($led['id']);
        $op = floatval($led['opening_balance']) * ($led['opening_type'] === 'Cr' ? -1 : 1);
        $agg = $this->db->query("
            SELECT COALESCE(SUM(CASE WHEN entry_type='Dr' THEN amount ELSE 0 END),0) AS dr_sum,
                   COALESCE(SUM(CASE WHEN entry_type='Cr' THEN amount ELSE 0 END),0) AS cr_sum
            FROM acc_voucher_entries
            WHERE ledger_id = ?
        ", array($lid))->row_array();
        $dr = floatval($agg['dr_sum']);
        $cr = floatval($agg['cr_sum']);
        return array(
            'ledger_id' => $lid,
            'dr_total'  => $dr,
            'cr_total'  => $cr,
            'balance'   => round($op + $dr - $cr, 2), // >0 means Customer Owes Us (Unpaid Receivable)
        );
    }

    public function get_dispatch_return_context($dispatch_id, $exclude_srn_id = 0)
    {
        $dispatch_id = intval($dispatch_id);
        $excl = intval($exclude_srn_id);
        $disp = $this->db->query("
            SELECT D.*, COALESCE(C.name, 'Customer') AS customer_name, C.city AS customer_city,
                   C.address AS customer_address, C.gst_no AS customer_gst, C.telphone AS customer_phone, C.email AS customer_email
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            WHERE D.dispatch_id = ?
            LIMIT 1
        ", array($dispatch_id))->row_array();
        if (empty($disp)) return null;

        $this->load->model('Dispatchmodel');
        $disp['bill_no_display'] = $this->Dispatchmodel->get_next_bill_no_display($dispatch_id) ?: $disp['dispatch_no'];

        // Line items of this dispatch
        $items = $this->db->query("
            SELECT DD.*,
                   COALESCE(P.name, CONCAT('Product #', DD.product_id)) AS product_name,
                   CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED) AS grade_id,
                   COALESCE(G.name, '') AS grade_name,
                   COALESCE(S.customer_po, '') AS customer_po
            FROM dispatch_details DD
            LEFT JOIN product P ON P.product_id = DD.product_id
            LEFT JOIN customer_schedule_details SD ON SD.details_id = DD.customer_schedule_details_id
            LEFT JOIN customer_schedule S ON S.schedule_id = DD.customer_schedule_id
            LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
            WHERE DD.dispatch_id = ?
            ORDER BY DD.dispatch_details_id ASC
        ", array($dispatch_id))->result_array();

        // Already returned qty & spools from prior SRNs on this dispatch
        $prev_rows = $this->db->query("
            SELECT SRI.dispatch_details_id, SRI.return_qty, SRI.returned_spool_ids
            FROM sales_return_items SRI
            INNER JOIN sales_return SR ON SR.id = SRI.srn_id
            WHERE SR.dispatch_id = ? AND SR.status = 'Active' AND SR.id != ?
        ", array($dispatch_id, $excl))->result_array();

        $prev_qty_by_dd = array();
        $prev_spools = array();
        foreach ($prev_rows as $pr) {
            $ddid = intval($pr['dispatch_details_id']);
            if (!isset($prev_qty_by_dd[$ddid])) $prev_qty_by_dd[$ddid] = 0.0;
            $prev_qty_by_dd[$ddid] += floatval($pr['return_qty']);
            if (!empty($pr['returned_spool_ids'])) {
                foreach (explode(',', (string)$pr['returned_spool_ids']) as $spid) {
                    $si = intval(trim($spid));
                    if ($si > 0) $prev_spools[$si] = true;
                }
            }
        }

        // Fetch QC spools linked to this dispatch
        $all_sp_ids = array();
        foreach ($items as $it) {
            if (!empty($it['spool_ids'])) {
                foreach (explode(',', (string)$it['spool_ids']) as $spid) {
                    $si = intval(trim($spid));
                    if ($si > 0) $all_sp_ids[$si] = $si;
                }
            }
        }
        $sp_conds = array("T.dispatch_id = " . $dispatch_id);
        if (!empty($all_sp_ids)) $sp_conds[] = "T.id IN (" . implode(',', $all_sp_ids) . ")";
        $sp_rows = $this->db->query("
            SELECT T.id, T.coil_no, T.coil_weight, T.length_mtr, T.finish_size, T.breaking_load_kn, T.uts, T.qc_decision, T.dispatch_details_id
            FROM qc_test1 T
            WHERE (" . implode(' OR ', $sp_conds) . ")
            ORDER BY T.id ASC
        ")->result_array();
        $sp_by_id = array();
        foreach ($sp_rows as $sr) $sp_by_id[intval($sr['id'])] = $sr;

        foreach ($items as &$it) {
            $ddid = intval($it['dispatch_details_id']);
            $prev_q = isset($prev_qty_by_dd[$ddid]) ? round($prev_qty_by_dd[$ddid], 2) : 0.0;
            $it['already_returned_qty'] = $prev_q;
            $it['remaining_qty'] = max(0, round(floatval($it['qty']) - $prev_q, 2));

            $sp_list = array();
            $seen = array();
            if (!empty($it['spool_ids'])) {
                foreach (explode(',', (string)$it['spool_ids']) as $spid) {
                    $si = intval(trim($spid));
                    if ($si > 0 && isset($sp_by_id[$si]) && !isset($seen[$si])) {
                        $srow = $sp_by_id[$si];
                        $srow['already_returned'] = isset($prev_spools[$si]);
                        $sp_list[] = $srow;
                        $seen[$si] = true;
                    }
                }
            }
            if (empty($sp_list)) {
                foreach ($sp_rows as $srow) {
                    $si = intval($srow['id']);
                    if (intval($srow['dispatch_details_id']) === $ddid && !isset($seen[$si])) {
                        $srow['already_returned'] = isset($prev_spools[$si]);
                        $sp_list[] = $srow;
                        $seen[$si] = true;
                    }
                }
            }
            usort($sp_list, function($a, $b) { return strnatcasecmp((string)$a['coil_no'], (string)$b['coil_no']); });
            $it['spools'] = $sp_list;
        }
        unset($it);

        $led_bal = $this->get_customer_ledger_balance(intval($disp['customer_id']));
        $grand_inv = floatval(isset($disp['grandtotal2']) && floatval($disp['grandtotal2']) > 0 ? $disp['grandtotal2'] : $disp['grandtotal']);
        $suggested_pay = ($led_bal['balance'] <= 1.0) ? 'Paid' : (($led_bal['balance'] < $grand_inv - 1.0) ? 'Partial Paid' : 'Unpaid');

        return array(
            'dispatch'               => $disp,
            'items'                  => $items,
            'customer_ledger'        => $led_bal,
            'suggested_payment_stat' => $suggested_pay,
        );
    }

    public function get_sales_return_full($id)
    {
        $id = intval($id);
        $hdr = $this->db->query("
            SELECT SR.*,
                   COALESCE(C.name, 'Customer') AS customer_name, C.address AS customer_address,
                   C.city AS customer_city, C.state AS customer_state, C.gst_no AS customer_gst,
                   C.telphone AS customer_phone, C.email AS customer_email,
                   D.entry_date AS invoice_date, D.vehicle_no AS orig_vehicle_no, D.grandtotal2 AS invoice_grand_total
            FROM sales_return SR
            LEFT JOIN customer C ON C.id = SR.customer_id
            LEFT JOIN dispatch D ON D.dispatch_id = SR.dispatch_id
            WHERE SR.id = ?
            LIMIT 1
        ", array($id))->row_array();
        if (empty($hdr)) return null;
        $items = $this->db->order_by('id', 'ASC')->get_where('sales_return_items', array('srn_id' => $id))->result_array();
        return array('header' => $hdr, 'items' => $items);
    }

    public function get_sales_return_list($filters = array())
    {
        $where = array("SR.status = 'Active'");
        $params = array();

        if (!empty($filters['customer_id'])) {
            $where[] = "SR.customer_id = ?";
            $params[] = intval($filters['customer_id']);
        }
        if (!empty($filters['material_status']) && $filters['material_status'] !== 'All') {
            $where[] = "SR.material_status = ?";
            $params[] = $filters['material_status'];
        }
        if (!empty($filters['resolution_type']) && $filters['resolution_type'] !== 'All') {
            $where[] = "SR.resolution_type = ?";
            $params[] = $filters['resolution_type'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(SR.srn_no LIKE ? OR SR.dispatch_no LIKE ? OR SR.credit_note_no LIKE ? OR C.name LIKE ? OR SR.overall_defect LIKE ? OR EXISTS (SELECT 1 FROM sales_return_items SI WHERE SI.srn_id = SR.id AND (SI.product_name LIKE ? OR SI.returned_spool_nos LIKE ? OR SI.defect_details LIKE ?)))";
            for ($k = 0; $k < 8; $k++) $params[] = $like;
        }
        $wsql = implode(' AND ', $where);
        $rows = $this->db->query("
            SELECT SR.*,
                   COALESCE(C.name, 'Customer') AS customer_name, C.telphone AS customer_phone, C.city AS customer_city,
                   D.entry_date AS invoice_date
            FROM sales_return SR
            LEFT JOIN customer C ON C.id = SR.customer_id
            LEFT JOIN dispatch D ON D.dispatch_id = SR.dispatch_id
            WHERE $wsql
            ORDER BY SR.return_date DESC, SR.id DESC
        ", $params)->result_array();

        $items_by_srn = array();
        if (!empty($rows)) {
            $ids = array();
            foreach ($rows as $r) $ids[] = intval($r['id']);
            $irows = $this->db->query("SELECT * FROM sales_return_items WHERE srn_id IN (" . implode(',', $ids) . ") ORDER BY id ASC")->result_array();
            foreach ($irows as $ir) {
                $sid = intval($ir['srn_id']);
                if (!isset($items_by_srn[$sid])) $items_by_srn[$sid] = array();
                $items_by_srn[$sid][] = $ir;
            }
        }

        $sum = array(
            'total_srns' => count($rows),
            'at_customer_cnt' => 0, 'at_customer_kg' => 0.0,
            'in_transit_kg' => 0.0, 'received_kg' => 0.0,
            'quarantine_pending_kg' => 0.0, 'restocked_kg' => 0.0, 'rework_kg' => 0.0, 'scrap_kg' => 0.0,
            'credit_note_amt' => 0.0, 'refund_paid_amt' => 0.0, 'replacement_pending_cnt' => 0,
        );

        foreach ($rows as &$r) {
            $sid = intval($r['id']);
            $its = isset($items_by_srn[$sid]) ? $items_by_srn[$sid] : array();
            $r['items'] = $its;

            $q_rem = 0.0;
            foreach ($its as $it) {
                $rem = max(0, floatval($it['return_qty']) - floatval($it['restocked_qty']) - floatval($it['rework_qty']) - floatval($it['scrap_qty']));
                if ($r['material_status'] === 'Received at Factory') $q_rem += $rem;
                $sum['restocked_kg'] += floatval($it['restocked_qty']);
                $sum['rework_kg']    += floatval($it['rework_qty']);
                $sum['scrap_kg']     += floatval($it['scrap_qty']);
            }
            $r['quarantine_pending_kg'] = round($q_rem, 2);
            $sum['quarantine_pending_kg'] += $q_rem;

            if ($r['material_status'] === 'At Customer End') {
                $sum['at_customer_cnt']++;
                $sum['at_customer_kg'] += floatval($r['total_return_qty']);
            } elseif ($r['material_status'] === 'In Transit') {
                $sum['in_transit_kg'] += floatval($r['total_return_qty']);
            } else {
                $sum['received_kg'] += floatval($r['total_return_qty']);
            }

            if ($r['credit_note_no'] !== '') $sum['credit_note_amt'] += floatval($r['grand_total']);
            $sum['refund_paid_amt'] += floatval($r['refund_amount']);
            if ($r['resolution_type'] === 'Replacement' && intval($r['replacement_schedule_id']) <= 0) {
                $sum['replacement_pending_cnt']++;
            }
        }
        unset($r);

        return array('returns' => $rows, 'summary' => $sum);
    }

    // Dedicated Returned FG Quarantine list (used on Sales Return Quarantine tab AND Store/stocklist!)
    public function get_quarantine_items($only_pending = false)
    {
        $cond = $only_pending ? "AND (SRI.return_qty - SRI.restocked_qty - SRI.rework_qty - SRI.scrap_qty) > 0.01" : "";
        return $this->db->query("
            SELECT SRI.*,
                   SR.srn_no, SR.return_date, SR.dispatch_id, SR.dispatch_no, SR.customer_id,
                   SR.received_date, SR.received_gate_pass, SR.resolution_type, SR.settlement_mode, SR.credit_note_no,
                   COALESCE(C.name, 'Customer') AS customer_name,
                   GREATEST(0, SRI.return_qty - SRI.restocked_qty - SRI.rework_qty - SRI.scrap_qty) AS remaining_quarantine_qty
            FROM sales_return_items SRI
            INNER JOIN sales_return SR ON SR.id = SRI.srn_id
            LEFT JOIN customer C ON C.id = SR.customer_id
            WHERE SR.status = 'Active'
              AND SR.material_status = 'Received at Factory'
              $cond
            ORDER BY FIELD(SRI.disposition_status, 'Pending Action', 'Partial Action', 'Restocked to FG', 'Sent for Rework', 'Scrapped', 'Closed'), SR.received_date DESC, SRI.id DESC
        ")->result_array();
    }

    public function get_dispatch_return_summary_map($dispatch_ids)
    {
        $map = array();
        if (empty($dispatch_ids) || !is_array($dispatch_ids)) return $map;
        $clean = array();
        foreach ($dispatch_ids as $id) {
            $id = intval($id);
            if ($id > 0) $clean[] = $id;
        }
        if (empty($clean)) return $map;
        $rows = $this->db->query("
            SELECT dispatch_id,
                   COUNT(*) AS srn_count,
                   COALESCE(SUM(total_return_qty), 0) AS returned_qty,
                   COALESCE(SUM(grand_total), 0) AS returned_amt,
                   COALESCE(SUM(CASE WHEN material_status = 'At Customer End' THEN total_return_qty ELSE 0 END), 0) AS at_customer_qty,
                   COALESCE(SUM(CASE WHEN material_status = 'Received at Factory' THEN total_return_qty ELSE 0 END), 0) AS received_qty,
                   GROUP_CONCAT(DISTINCT srn_no SEPARATOR ', ') AS srn_nos
            FROM sales_return
            WHERE status = 'Active' AND dispatch_id IN (" . implode(',', array_unique($clean)) . ")
            GROUP BY dispatch_id
        ")->result_array();
        foreach ($rows as $r) {
            $map[intval($r['dispatch_id'])] = $r;
        }
        return $map;
    }

    // Ensure Customer Ledger exists in acc_ledgers
    private function get_or_create_customer_ledger($customer_id)
    {
        $customer_id = intval($customer_id);
        $led = $this->db->get_where('acc_ledgers', array('customer_id' => $customer_id))->row_array();
        if (!empty($led)) return intval($led['id']);
        $this->db->insert('acc_ledgers', array(
            'name' => null, 'group_id' => 11, 'opening_balance' => 0.00,
            'opening_type' => 'Dr', 'description' => 'Auto-created customer account',
            'customer_id' => $customer_id, 'supplier_id' => null,
        ));
        return $this->db->insert_id();
    }

    // Issue Credit Note & Post Double-Entry Voucher (Dr Sales Account -> Cr Customer Ledger)
    public function post_credit_note_voucher($srn_id, $cn_date = '')
    {
        $srn_id = intval($srn_id);
        $srn = $this->db->get_where('sales_return', array('id' => $srn_id, 'status' => 'Active'))->row_array();
        if (empty($srn)) return array('status' => 'error', 'message' => 'Sales Return not found.');
        if (intval($srn['credit_note_voucher_id']) > 0) {
            return array('status' => 'success', 'credit_note_no' => $srn['credit_note_no'], 'message' => 'Credit Note ' . $srn['credit_note_no'] . ' already issued.');
        }

        $amt = round(floatval($srn['grand_total']), 2);
        if ($amt <= 0) return array('status' => 'error', 'message' => 'Return value must be greater than zero to issue Credit Note.');

        $cn_no = !empty($srn['credit_note_no']) ? $srn['credit_note_no'] : $this->generate_cn_no();
        $dt = ($cn_date !== '') ? $cn_date : ($srn['return_date'] ?: date('Y-m-d'));
        $cust_lid = $this->get_or_create_customer_ledger(intval($srn['customer_id']));

        $this->load->model('account/Account_model', 'Acc');
        $narration = 'Sales Return Credit Note ' . $cn_no . ' | SRN: ' . $srn['srn_no'] . ' | Against Inv: ' . $srn['dispatch_no'] . ' (' . $srn['payment_status'] . ')';
        $entries = array(
            array('ledger_id' => 4, 'type' => 'Dr', 'amount' => $amt),          // Dr Sales Account (Sales Return)
            array('ledger_id' => $cust_lid, 'type' => 'Cr', 'amount' => $amt),  // Cr Customer Ledger (reduces Receivable / creates Credit)
        );
        $vres = $this->Acc->save_voucher($dt, 'Credit Note', $narration, $entries);
        $vid = 0;
        if (!empty($vres['status']) && $vres['status'] === 'success' && !empty($vres['voucher_no'])) {
            $vrow = $this->db->get_where('acc_vouchers', array('voucher_no' => $vres['voucher_no']))->row_array();
            if (!empty($vrow)) $vid = intval($vrow['id']);
        }

        $smode = ($srn['payment_status'] === 'Paid') ? 'Adjust in Next Bill' : 'Credit Note Adjusted';
        $this->db->where('id', $srn_id)->update('sales_return', array(
            'credit_note_no'         => $cn_no,
            'credit_note_date'       => $dt,
            'credit_note_voucher_id' => $vid,
            'settlement_mode'        => $smode,
            'update_date'            => date('Y-m-d H:i:s'),
        ));

        return array(
            'status'         => 'success',
            'credit_note_no' => $cn_no,
            'voucher_id'     => $vid,
            'message'        => 'Credit Note ' . $cn_no . ' (₹' . number_format($amt, 2) . ') issued & Customer Ledger credited (' . $smode . ').',
        );
    }

    // Record Bank / Cash Refund Paid to Customer (for Paid invoices)
    public function post_refund_voucher($srn_id, $refund_amount, $refund_date, $refund_mode, $refund_ref_no, $bank_ledger_id)
    {
        $srn_id = intval($srn_id);
        $srn = $this->db->get_where('sales_return', array('id' => $srn_id, 'status' => 'Active'))->row_array();
        if (empty($srn)) return array('status' => 'error', 'message' => 'Sales Return not found.');

        // Ensure Credit Note exists first so Dr/Cr balances cleanly
        if (intval($srn['credit_note_voucher_id']) <= 0) {
            $this->post_credit_note_voucher($srn_id, $refund_date);
            $srn = $this->db->get_where('sales_return', array('id' => $srn_id))->row_array();
        }

        $amt = round(floatval($refund_amount), 2);
        if ($amt <= 0) return array('status' => 'error', 'message' => 'Enter valid refund amount.');

        $bank_lid = intval($bank_ledger_id) > 0 ? intval($bank_ledger_id) : (($refund_mode === 'Cash') ? 1 : 2);
        $cust_lid = $this->get_or_create_customer_ledger(intval($srn['customer_id']));
        $dt = $refund_date ?: date('Y-m-d');

        $this->load->model('account/Account_model', 'Acc');
        $narration = 'Sales Return Refund (' . $refund_mode . ($refund_ref_no ? ' Ref: ' . $refund_ref_no : '') . ') | SRN: ' . $srn['srn_no'] . ' | CN: ' . $srn['credit_note_no'];
        $entries = array(
            array('ledger_id' => $cust_lid, 'type' => 'Dr', 'amount' => $amt),  // Dr Customer Ledger (clears credit balance)
            array('ledger_id' => $bank_lid, 'type' => 'Cr', 'amount' => $amt),  // Cr Bank / Cash Account
        );
        $vres = $this->Acc->save_voucher($dt, 'Payment', $narration, $entries);
        $vid = 0;
        if (!empty($vres['status']) && $vres['status'] === 'success' && !empty($vres['voucher_no'])) {
            $vrow = $this->db->get_where('acc_vouchers', array('voucher_no' => $vres['voucher_no']))->row_array();
            if (!empty($vrow)) $vid = intval($vrow['id']);
        }

        $this->db->where('id', $srn_id)->update('sales_return', array(
            'refund_amount'     => $amt,
            'refund_date'       => $dt,
            'refund_mode'       => $refund_mode,
            'refund_ref_no'     => $refund_ref_no,
            'refund_ledger_id'  => $bank_lid,
            'refund_voucher_id' => $vid,
            'settlement_mode'   => 'Refund Paid',
            'update_date'       => date('Y-m-d H:i:s'),
        ));

        return array(
            'status'  => 'success',
            'message' => 'Refund of ₹' . number_format($amt, 2) . ' (' . $refund_mode . ') recorded & Payment Voucher posted to Accounts!',
        );
    }

    // 1-Click Create Urgent Replacement Order in customer_schedule (links straight to Production Plan & Dispatch!)
    public function create_replacement_schedule($srn_id)
    {
        $srn_id = intval($srn_id);
        $full = $this->get_sales_return_full($srn_id);
        if (empty($full)) return array('status' => 'error', 'message' => 'Sales Return not found.');
        $srn = $full['header'];
        $items = $full['items'];
        if (intval($srn['replacement_schedule_id']) > 0) {
            return array('status' => 'success', 'schedule_id' => intval($srn['replacement_schedule_id']), 'message' => 'Replacement Order #' . $srn['replacement_schedule_id'] . ' already created.');
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $user = (string)$this->session->userdata('login_emp_id');
        $due = date('Y-m-d', strtotime('+5 days'));
        $po_code = substr('REPL-' . str_replace('SRN-', '', $srn['srn_no']), 0, 20);

        $this->db->trans_start();
        $this->db->insert('customer_schedule', array(
            'schedule_save_date' => $today,
            'customer_id'        => intval($srn['customer_id']),
            'customer_po'        => $po_code,
            'actual_month'       => date('M-Y'),
            'customer_po_date'   => $today,
            'type_of_bill'       => 'Tax Invoice',
            'discount_offer'     => '0',
            'remarks'            => 'URGENT REPLACEMENT against Sales Return ' . $srn['srn_no'] . ' (Orig Inv: ' . $srn['dispatch_no'] . ')',
            'stage'              => 0,
            'sch_edit'           => 0,
            'total_amt'          => '0',
            'status'             => 'Active',
            'plan_remarks'       => 'Replacement Order for ' . $srn['srn_no'],
            'save_by'            => $user,
            'save_date'          => $now,
            'update_by'          => '',
            'update_date'        => '0000-00-00 00:00:00',
            'supply'             => 0,
            'priority'           => 'Urgent',
        ));
        $sch_id = $this->db->insert_id();

        foreach ($items as $it) {
            if (floatval($it['return_qty']) <= 0) continue;
            $this->db->insert('customer_schedule_details', array(
                'schedule_id'   => $sch_id,
                'customer_id'   => intval($srn['customer_id']),
                'product_id'    => intval($it['product_id']),
                'product_grade' => (string)intval($it['grade_id']),
                'rate'          => (string)floatval($it['rate']),
                'forecast_qty'  => (string)floatval($it['return_qty']),
                'order_qty'     => (string)floatval($it['return_qty']),
                'unit'          => $it['unit_name'] ?: 'Kgs',
                'amt'           => (string)round(floatval($it['return_qty']) * floatval($it['rate']), 2),
                'from_date'     => $today,
                'to_date'       => $due,
                'send_qty'      => '0',
                'send_amt'      => '0',
                'stage'         => 0,
                'oil'           => 'Wooden Reel',
                'proremarks'    => 'Replacement for ' . $srn['srn_no'] . ' (' . $it['defect_category'] . ')',
                'plan_remarks'  => 'Urgent Replacement',
                'save_by'       => $user,
                'save_date'     => $now,
                'update_by'     => '',
                'update_date'   => '0000-00-00 00:00:00',
                'priority'      => 'Urgent',
                'packing_type'  => 'Wooden Reel',
            ));
        }

        $this->db->where('id', $srn_id)->update('sales_return', array(
            'replacement_schedule_id' => $sch_id,
            'settlement_mode'         => 'Replacement Issued',
            'update_date'             => $now,
        ));
        $this->db->trans_complete();

        return array(
            'status'      => 'success',
            'schedule_id' => $sch_id,
            'message'     => 'Urgent Replacement Order (' . $po_code . ') created! Now visible at top of Production Plan & Dispatch Queue.',
        );
    }

    // Apply Returned FG Quarantine Disposition: Restock to FG / Send for Rework / Move to Scrap
    public function apply_quarantine_disposition($item_id, $action, $qty, $extra = array())
    {
        $item_id = intval($item_id);
        $qty = round(floatval($qty), 2);
        if ($item_id <= 0 || $qty <= 0) {
            return array('status' => 'error', 'message' => 'Invalid item or disposition quantity.');
        }

        $it = $this->db->query("
            SELECT SRI.*, SR.srn_no, SR.material_status, SR.dispatch_no
            FROM sales_return_items SRI
            INNER JOIN sales_return SR ON SR.id = SRI.srn_id
            WHERE SRI.id = ? LIMIT 1
        ", array($item_id))->row_array();
        if (empty($it)) return array('status' => 'error', 'message' => 'Returned item not found.');
        if ($it['material_status'] !== 'Received at Factory') {
            return array('status' => 'error', 'message' => 'Material is not received at factory yet! Mark it "Received at Factory" first.');
        }

        $rem = round(floatval($it['return_qty']) - floatval($it['restocked_qty']) - floatval($it['rework_qty']) - floatval($it['scrap_qty']), 2);
        if ($qty > $rem + 0.01) {
            return array('status' => 'error', 'message' => 'Quantity (' . $qty . ' Kg) exceeds remaining Quarantine stock (' . $rem . ' Kg).');
        }

        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');
        $user = intval($this->session->userdata('login_emp_id'));
        $rem_txt = trim((string)(isset($extra['remarks']) ? $extra['remarks'] : ''));

        $pid = intval($it['product_id']);
        $gid = intval($it['grade_id']);
        $prow = ($pid > 0) ? $this->db->select('size, name')->get_where('product', array('product_id' => $pid))->row_array() : array();
        $sz = !empty($prow['size']) ? (string)$prow['size'] : '';
        $spec_lbl = $it['product_name'] . ($it['grade_name'] ? (' (' . $it['grade_name'] . ')') : '');

        $upd = array('disposition_date' => $today);
        if ($rem_txt !== '') {
            $upd['disposition_remarks'] = trim(($it['disposition_remarks'] ? ($it['disposition_remarks'] . ' | ') : '') . $rem_txt);
        }

        $this->db->trans_start();
        if ($action === 'restock') {
            // 1. Add back into Good Saleable FG stock (stock + stock_inout)
            $this->Mymodel->adjust_dispatch_stock('ADD', $pid, $gid, 'Wooden Reel', $qty, 0, (string)$user, $now);
            $this->db->insert('stock_inout', array(
                'product_id' => $pid, 'spec_label' => $spec_lbl, 'inout' => 'IN',
                'in_from' => 'Sales Return Quarantine', 'out_to' => 'FG', 'entry_date' => $today,
                'stock_dept' => 'FG', 'size' => $sz, 'dia' => $sz, 'oil' => '', 'spool_coil' => 'Wooden Reel',
                'grade_id' => $gid, 'product_type_id' => 0, 'no_of_coils' => '0', 'weight' => (string)$qty,
                'unit' => 1, 'remarks' => 'Restocked to FG from ' . $it['srn_no'] . ($rem_txt ? (' — ' . $rem_txt) : ''),
                'save_by' => $user, 'save_date' => $now, 'update_by' => $user, 'update_date' => $now,
            ));
            // Release returned spools back to available QC pool if full/partial restock
            if (!empty($it['returned_spool_ids'])) {
                $sp_ids = array_filter(array_map('intval', explode(',', (string)$it['returned_spool_ids'])));
                if (!empty($sp_ids)) {
                    $this->db->where_in('id', $sp_ids)->update('qc_test1', array(
                        'dispatch_id' => 0, 'dispatch_details_id' => 0, 'dispatched_date' => NULL,
                    ));
                }
            }
            $upd['restocked_qty'] = round(floatval($it['restocked_qty']) + $qty, 2);
            $msg = number_format($qty, 2) . ' Kg re-accepted & added back to Saleable FG Stock!';
        } elseif ($action === 'rework') {
            // 2. Move into Floor WIP for Rework / Conversion to another item
            $t_pid = intval(isset($extra['target_product_id']) ? $extra['target_product_id'] : 0);
            $t_name = '';
            if ($t_pid > 0) {
                $tp = $this->db->select('name')->get_where('product', array('product_id' => $t_pid))->row_array();
                if (!empty($tp)) $t_name = $tp['name'];
            }
            $wip_lbl = $t_name ? ('Rework: ' . $spec_lbl . ' -> ' . $t_name) : ('Rework: ' . $spec_lbl);

            // Upsert into WIP stock row
            $ex_wip = $this->db->get_where('stock', array('stock_dept' => 'WIP', 'product_id' => ($t_pid > 0 ? $t_pid : $pid), 'grade_id' => $gid))->row_array();
            if (!empty($ex_wip)) {
                $this->db->where('stock_id', intval($ex_wip['stock_id']))->update('stock', array(
                    'weight' => (string)round(floatval($ex_wip['weight']) + $qty, 2),
                    'update_by' => $user, 'update_date' => $now,
                ));
            } else {
                $this->db->insert('stock', array(
                    'product_id' => ($t_pid > 0 ? $t_pid : $pid), 'spec_label' => $wip_lbl,
                    'stock_dept' => 'WIP', 'size' => $sz, 'dia' => $sz, 'oil' => '', 'spool_coil' => 'Rework Reel',
                    'grade_id' => $gid, 'product_type_id' => 0, 'no_of_coils' => '0', 'weight' => (string)$qty,
                    'unit' => 1, 'save_by' => $user, 'save_date' => $now, 'update_by' => $user, 'update_date' => $now,
                ));
            }
            $this->db->insert('stock_inout', array(
                'product_id' => ($t_pid > 0 ? $t_pid : $pid), 'spec_label' => $wip_lbl, 'inout' => 'IN',
                'in_from' => 'Sales Return Quarantine', 'out_to' => 'WIP Rework', 'entry_date' => $today,
                'stock_dept' => 'WIP', 'size' => $sz, 'dia' => $sz, 'oil' => '', 'spool_coil' => 'Rework Reel',
                'grade_id' => $gid, 'product_type_id' => 0, 'no_of_coils' => '0', 'weight' => (string)$qty,
                'unit' => 1, 'remarks' => 'Sent for Rework from ' . $it['srn_no'] . ($t_name ? (' -> Convert to ' . $t_name) : '') . ($rem_txt ? (' — ' . $rem_txt) : ''),
                'save_by' => $user, 'save_date' => $now, 'update_by' => $user, 'update_date' => $now,
            ));

            $upd['rework_qty'] = round(floatval($it['rework_qty']) + $qty, 2);
            if ($t_pid > 0) {
                $upd['rework_target_product_id'] = $t_pid;
                $upd['rework_target_product_name'] = $t_name;
            }
            $msg = number_format($qty, 2) . ' Kg moved to Floor WIP for Rework' . ($t_name ? (' (' . $t_name . ')') : '') . '!';
        } elseif ($action === 'scrap') {
            // 3. Move to Scrap
            $s_rate = round(floatval(isset($extra['scrap_rate']) ? $extra['scrap_rate'] : 0), 2);
            $s_val  = round($qty * $s_rate, 2);
            $this->db->insert('stock_inout', array(
                'product_id' => $pid, 'spec_label' => 'SCRAP: ' . $spec_lbl, 'inout' => 'OUT',
                'in_from' => 'Sales Return Quarantine', 'out_to' => 'Scrap Yard', 'entry_date' => $today,
                'stock_dept' => 'SCRAP', 'size' => $sz, 'dia' => $sz, 'oil' => '', 'spool_coil' => 'Scrap',
                'grade_id' => $gid, 'product_type_id' => 0, 'no_of_coils' => '0', 'weight' => (string)$qty,
                'unit' => 1, 'remarks' => 'Scrapped from ' . $it['srn_no'] . ' (@ ₹' . $s_rate . '/Kg = ₹' . $s_val . ')' . ($rem_txt ? (' — ' . $rem_txt) : ''),
                'save_by' => $user, 'save_date' => $now, 'update_by' => $user, 'update_date' => $now,
            ));
            $upd['scrap_qty']   = round(floatval($it['scrap_qty']) + $qty, 2);
            $upd['scrap_rate']  = $s_rate;
            $upd['scrap_value'] = round(floatval($it['scrap_value']) + $s_val, 2);
            $msg = number_format($qty, 2) . ' Kg moved to Scrap (Est. Scrap Value: ₹' . number_format($s_val, 2) . ')!';
        } else {
            return array('status' => 'error', 'message' => 'Unknown disposition action.');
        }

        // Compute new disposition_status
        $new_rest = isset($upd['restocked_qty']) ? $upd['restocked_qty'] : floatval($it['restocked_qty']);
        $new_rew  = isset($upd['rework_qty'])    ? $upd['rework_qty']    : floatval($it['rework_qty']);
        $new_scr  = isset($upd['scrap_qty'])     ? $upd['scrap_qty']     : floatval($it['scrap_qty']);
        $new_rem  = round(floatval($it['return_qty']) - $new_rest - $new_rew - $new_scr, 2);

        if ($new_rem > 0.01) {
            $upd['disposition_status'] = 'Partial Action';
        } elseif ($new_rest > 0 && $new_rew <= 0 && $new_scr <= 0) {
            $upd['disposition_status'] = 'Restocked to FG';
        } elseif ($new_rew > 0 && $new_rest <= 0 && $new_scr <= 0) {
            $upd['disposition_status'] = 'Sent for Rework';
        } elseif ($new_scr > 0 && $new_rest <= 0 && $new_rew <= 0) {
            $upd['disposition_status'] = 'Scrapped';
        } else {
            $upd['disposition_status'] = 'Closed';
        }

        $this->db->where('id', $item_id)->update('sales_return_items', $upd);
        $this->db->trans_complete();

        return array('status' => 'success', 'message' => $msg);
    }
}
