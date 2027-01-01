<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gatepassmodel extends CI_Model
{
    public function generate_pass_no($pass_type = 'RGP')
    {
        $pt = (strtoupper(trim((string)$pass_type)) === 'NRGP') ? 'NRGP' : 'RGP';
        $prefix = $pt . '-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM gate_pass WHERE pass_no LIKE ?", array($prefix . '%'))->row_array();
        $num = intval(isset($row['cnt']) ? $row['cnt'] : 0) + 1;
        while ($this->db->query("SELECT id FROM gate_pass WHERE pass_no = ?", array($prefix . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $prefix . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function get_dropdown_masters()
    {
        $suppliers = $this->db->query("
            SELECT id, name, address, city, state, gst_no, con_name1, con_mob1
            FROM supplier
            WHERE status = 'Active'
            ORDER BY name ASC
        ")->result_array();

        $customers = $this->db->query("
            SELECT id, name, address, city, state, gst_no, telphone, email
            FROM customer
            WHERE status = 'Active'
            ORDER BY name ASC
        ")->result_array();

        $machines = $this->db->query("
            SELECT mc_id, name, machine_code, process_stage, status
            FROM machine_list
            WHERE COALESCE(hide_status, 0) = 0
            ORDER BY mc_id ASC
        ")->result_array();

        $products = $this->db->query("
            SELECT product_id, name, product_type, hsn_code, unit_id
            FROM product
            WHERE status = 'Active'
            ORDER BY name ASC
        ")->result_array();

        return array(
            'suppliers' => $suppliers,
            'customers' => $customers,
            'machines'  => $machines,
            'products'  => $products,
        );
    }

    public function get_machine_breakdowns($mc_id)
    {
        $mc_id = intval($mc_id);
        if ($mc_id <= 0) return array();
        return $this->db->query("
            SELECT maint_problem_id, mc_no, break_down_date, break_down_time, active,
                   priority, machine_impact, problem, action_taken, part_change, comp_date
            FROM maint_problem
            WHERE CAST(mc_no AS UNSIGNED) = ?
            ORDER BY FIELD(active, 'Running', 'Pending', 'Open', 'In Progress', 'Completed', 'Cancelled'),
                     break_down_date DESC, maint_problem_id DESC
            LIMIT 25
        ", array($mc_id))->result_array();
    }

    public function get_party_invoices($supplier_id = 0)
    {
        $sid = intval($supplier_id);
        $where = "I.status = 'Active'";
        $params = array();
        if ($sid > 0) {
            $where .= " AND I.supplier_id = ?";
            $params[] = $sid;
        }
        return $this->db->query("
            SELECT I.product_invoice_entry_id AS id, I.invoice_no, I.invoice_date, I.grandtotal, I.supplier_id,
                   COALESCE(S.name, CONCAT('Supplier #', I.supplier_id)) AS supplier_name
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            WHERE $where
            ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC
            LIMIT 60
        ", $params)->result_array();
    }

    public function get_gate_pass_full($id)
    {
        $id = intval($id);
        $hdr = $this->db->query("
            SELECT GP.*,
                   COALESCE(M.machine_code, '') AS machine_code,
                   MP.break_down_date AS bd_date, MP.active AS bd_status, MP.problem AS bd_problem
            FROM gate_pass GP
            LEFT JOIN machine_list M ON M.mc_id = GP.machine_id
            LEFT JOIN maint_problem MP ON MP.maint_problem_id = GP.breakdown_id
            WHERE GP.id = ?
            LIMIT 1
        ", array($id))->row_array();
        if (empty($hdr)) return null;

        $items = $this->db->order_by('id', 'ASC')->get_where('gate_pass_items', array('gate_pass_id' => $id))->result_array();
        $returns = $this->db->query("
            SELECT R.*, I.item_name, I.unit, I.part_serial_no,
                   PI.invoice_no AS linked_inv_no, PI.invoice_date AS linked_inv_date, PI.grandtotal AS linked_inv_amt
            FROM gate_pass_returns R
            LEFT JOIN gate_pass_items I ON I.id = R.gate_pass_item_id
            LEFT JOIN product_invoice_entry PI ON PI.product_invoice_entry_id = R.linked_invoice_id
            WHERE R.gate_pass_id = ?
            ORDER BY R.return_date DESC, R.id DESC
        ", array($id))->result_array();

        return array(
            'header'  => $hdr,
            'items'   => $items,
            'returns' => $returns,
        );
    }

    public function sync_return_totals($gate_pass_id)
    {
        $gp_id = intval($gate_pass_id);
        $hdr = $this->db->get_where('gate_pass', array('id' => $gp_id))->row_array();
        if (empty($hdr) || $hdr['pass_type'] !== 'RGP') return false;

        $items = $this->db->get_where('gate_pass_items', array('gate_pass_id' => $gp_id))->result_array();
        $tot_out = 0.0;
        $tot_ret = 0.0;
        $all_done = true;

        foreach ($items as $it) {
            $iid = intval($it['id']);
            $agg = $this->db->query("SELECT COALESCE(SUM(returned_qty), 0) AS rq FROM gate_pass_returns WHERE gate_pass_item_id = ?", array($iid))->row_array();
            $rq = round(floatval($agg['rq']), 2);
            $q  = round(floatval($it['qty']), 2);
            $this->db->where('id', $iid)->update('gate_pass_items', array('returned_qty' => $rq));
            $tot_out += $q;
            $tot_ret += min($q, $rq);
            if ($rq + 0.001 < $q) $all_done = false;
        }

        $last_r = $this->db->query("SELECT MAX(return_date) AS ldt FROM gate_pass_returns WHERE gate_pass_id = ?", array($gp_id))->row_array();
        $last_dt = !empty($last_r['ldt']) ? $last_r['ldt'] : null;

        if ($tot_ret <= 0.001) {
            $rstatus = 'Out - Pending Return';
        } elseif ($all_done) {
            $rstatus = 'Returned';
        } else {
            $rstatus = 'Partial Returned';
        }

        $this->db->where('id', $gp_id)->update('gate_pass', array(
            'total_returned_qty' => round($tot_ret, 2),
            'return_status'      => $rstatus,
            'last_return_date'   => $last_dt,
        ));
        return true;
    }

    public function get_gate_pass_list($filters = array())
    {
        $where = array("GP.status != 'Deleted'");
        $params = array();

        if (!empty($filters['pass_type']) && in_array($filters['pass_type'], array('RGP', 'NRGP'), true)) {
            $where[] = "GP.pass_type = ?";
            $params[] = $filters['pass_type'];
        }
        if (!empty($filters['return_status']) && $filters['return_status'] !== 'All') {
            $rs = $filters['return_status'];
            if ($rs === 'Overdue') {
                $where[] = "GP.pass_type = 'RGP' AND GP.status = 'Active' AND GP.return_status IN ('Out - Pending Return','Partial Returned') AND GP.expected_return_date IS NOT NULL AND GP.expected_return_date < CURDATE()";
            } elseif ($rs === 'Due Today') {
                $where[] = "GP.pass_type = 'RGP' AND GP.status = 'Active' AND GP.return_status IN ('Out - Pending Return','Partial Returned') AND GP.expected_return_date = CURDATE()";
            } elseif ($rs === 'Incomplete') {
                $where[] = "GP.status = 'Active' AND ((TRIM(COALESCE(GP.vehicle_no,'')) = '' AND COALESCE(GP.transport_mode,'') != 'Hand Carry / Staff') OR TRIM(COALESCE(GP.requested_by,'')) = '' OR (COALESCE(GP.total_approx_value,0) >= 50000 AND TRIM(COALESCE(GP.eway_bill_no,'')) = ''))";
            } elseif ($rs === 'Open RGP') {
                $where[] = "GP.pass_type = 'RGP' AND GP.status = 'Active' AND GP.return_status IN ('Out - Pending Return','Partial Returned')";
            } else {
                $where[] = "GP.return_status = ?";
                $params[] = $rs;
            }
        }
        if (!empty($filters['party_type']) && $filters['party_type'] !== 'All') {
            $where[] = "GP.party_type = ?";
            $params[] = $filters['party_type'];
        }
        if (!empty($filters['machine_id'])) {
            $where[] = "GP.machine_id = ?";
            $params[] = intval($filters['machine_id']);
        }
        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            $where[] = "GP.pass_date BETWEEN ? AND ?";
            $params[] = $filters['from_date'];
            $params[] = $filters['to_date'];
        }
        if (!empty($filters['q'])) {
            $like = '%' . trim($filters['q']) . '%';
            $where[] = "(GP.pass_no LIKE ? OR GP.party_name LIKE ? OR GP.purpose_category LIKE ? OR GP.machine_name LIKE ? OR GP.vehicle_no LIKE ? OR EXISTS (SELECT 1 FROM gate_pass_items GI WHERE GI.gate_pass_id = GP.id AND (GI.item_name LIKE ? OR GI.part_serial_no LIKE ? OR GI.fault_description LIKE ? OR GI.work_to_be_done LIKE ?)) OR EXISTS (SELECT 1 FROM gate_pass_returns GR WHERE GR.gate_pass_id = GP.id AND (GR.invoice_no LIKE ? OR GR.parts_changed LIKE ?)))";
            for ($k = 0; $k < 11; $k++) $params[] = $like;
        }

        $wsql = implode(' AND ', $where);
        $rows = $this->db->query("
            SELECT GP.*,
                   COALESCE(M.machine_code, '') AS machine_code,
                   MP.active AS bd_status, MP.break_down_date AS bd_date
            FROM gate_pass GP
            LEFT JOIN machine_list M ON M.mc_id = GP.machine_id
            LEFT JOIN maint_problem MP ON MP.maint_problem_id = GP.breakdown_id
            WHERE $wsql
            ORDER BY FIELD(GP.return_status, 'Out - Pending Return', 'Partial Returned', 'Not Applicable', 'Returned', 'Cancelled'),
                     GP.pass_date DESC, GP.id DESC
        ", $params)->result_array();

        $items_by_gp = array();
        $rets_by_gp  = array();
        if (!empty($rows)) {
            $ids = array();
            foreach ($rows as $r) $ids[] = intval($r['id']);
            $id_list = implode(',', $ids);

            $irows = $this->db->query("SELECT * FROM gate_pass_items WHERE gate_pass_id IN ($id_list) ORDER BY id ASC")->result_array();
            foreach ($irows as $ir) {
                $gid = intval($ir['gate_pass_id']);
                if (!isset($items_by_gp[$gid])) $items_by_gp[$gid] = array();
                $items_by_gp[$gid][] = $ir;
            }
            $rrows = $this->db->query("
                SELECT R.*, I.item_name, I.unit
                FROM gate_pass_returns R
                LEFT JOIN gate_pass_items I ON I.id = R.gate_pass_item_id
                WHERE R.gate_pass_id IN ($id_list)
                ORDER BY R.return_date DESC, R.id DESC
            ")->result_array();
            foreach ($rrows as $rr) {
                $gid = intval($rr['gate_pass_id']);
                if (!isset($rets_by_gp[$gid])) $rets_by_gp[$gid] = array();
                $rets_by_gp[$gid][] = $rr;
            }
        }

        $today = date('Y-m-d');
        $today_ts = strtotime($today);
        $sum = array(
            'total_all'         => count($rows),
            'total_rgp'         => 0,
            'total_nrgp'        => 0,
            'rgp_out_cnt'       => 0,
            'rgp_overdue_cnt'   => 0,
            'rgp_due_today_cnt' => 0,
            'rgp_partial_cnt'   => 0,
            'rgp_returned_cnt'  => 0,
            'incomplete_cnt'    => 0,
            'outside_qty'       => 0.0,
            'outside_val'       => 0.0,
            'nrgp_val'          => 0.0,
        );

        foreach ($rows as &$r) {
            $gid = intval($r['id']);
            $r['items']   = isset($items_by_gp[$gid]) ? $items_by_gp[$gid] : array();
            $r['returns'] = isset($rets_by_gp[$gid]) ? $rets_by_gp[$gid] : array();
            $r['pending_qty'] = max(0, round(floatval($r['total_qty']) - floatval($r['total_returned_qty']), 2));
            $is_open = ($r['pass_type'] === 'RGP' && $r['status'] === 'Active' && in_array($r['return_status'], array('Out - Pending Return', 'Partial Returned'), true));
            $r['is_overdue']   = ($is_open && !empty($r['expected_return_date']) && $r['expected_return_date'] !== '0000-00-00' && $r['expected_return_date'] < $today);
            $r['is_due_today'] = ($is_open && !empty($r['expected_return_date']) && $r['expected_return_date'] === $today);
            $r['days_out']     = !empty($r['pass_date']) ? max(0, (int)floor(($today_ts - strtotime($r['pass_date'])) / 86400)) : 0;
            $r['overdue_days'] = $r['is_overdue'] ? max(1, (int)floor(($today_ts - strtotime($r['expected_return_date'])) / 86400)) : 0;

            $warns = array();
            if ($r['status'] === 'Active') {
                if (trim((string)($r['vehicle_no'] ?? '')) === '' && trim((string)($r['transport_mode'] ?? '')) !== 'Hand Carry / Staff') {
                    $warns[] = 'Vehicle No. Missing';
                }
                if (trim((string)($r['requested_by'] ?? '')) === '') {
                    $warns[] = 'Requester Missing';
                }
                if (floatval($r['total_approx_value'] ?? 0) >= 50000 && trim((string)($r['eway_bill_no'] ?? '')) === '') {
                    $warns[] = 'E-Way Bill Pending (≥₹50k)';
                }
            }
            $r['missing_warnings'] = $warns;

            if ($r['status'] !== 'Active') continue;
            if (!empty($warns)) $sum['incomplete_cnt']++;
            if ($r['pass_type'] === 'RGP') {
                $sum['total_rgp']++;
                if ($r['return_status'] === 'Out - Pending Return') $sum['rgp_out_cnt']++;
                elseif ($r['return_status'] === 'Partial Returned') $sum['rgp_partial_cnt']++;
                elseif ($r['return_status'] === 'Returned') $sum['rgp_returned_cnt']++;
                if ($r['is_overdue']) $sum['rgp_overdue_cnt']++;
                if ($r['is_due_today']) $sum['rgp_due_today_cnt']++;
                if ($is_open) {
                    $sum['outside_qty'] += $r['pending_qty'];
                    $ratio = floatval($r['total_qty']) > 0 ? ($r['pending_qty'] / floatval($r['total_qty'])) : 1;
                    $sum['outside_val'] += round(floatval($r['total_approx_value']) * $ratio, 2);
                }
            } else {
                $sum['total_nrgp']++;
                $sum['nrgp_val'] += floatval($r['total_approx_value']);
            }
        }
        unset($r);

        return array('rows' => $rows, 'summary' => $sum);
    }

    public function get_open_rgps_for_dashboard()
    {
        $all = $this->get_gate_pass_list(array('pass_type' => 'RGP', 'return_status' => 'Open RGP'));
        $nrgp_cnt = intval($this->db->query("SELECT COUNT(*) AS cnt FROM gate_pass WHERE pass_type='NRGP' AND status='Active'")->row()->cnt);
        $ret_cnt  = intval($this->db->query("SELECT COUNT(*) AS cnt FROM gate_pass WHERE pass_type='RGP' AND status='Active' AND return_status='Returned'")->row()->cnt);
        $mc_cnt   = 0;
        foreach ($all['rows'] as $r) {
            if (intval($r['is_machine_related']) === 1 || intval($r['machine_id']) > 0) $mc_cnt++;
        }
        return array(
            'open_rows'     => $all['rows'],
            'open_cnt'      => count($all['rows']),
            'overdue_cnt'   => intval($all['summary']['rgp_overdue_cnt']),
            'machine_cnt'   => $mc_cnt,
            'outside_qty'   => round(floatval($all['summary']['outside_qty']), 2),
            'outside_val'   => round(floatval($all['summary']['outside_val']), 2),
            'returned_cnt'  => $ret_cnt,
            'nrgp_cnt'      => $nrgp_cnt,
        );
    }
}
