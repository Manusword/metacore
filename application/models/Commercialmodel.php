<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Commercialmodel extends CI_Model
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

    public function get_masters()
    {
        $products = $this->db->query("SELECT product_id, name, product_type, hsn_code, COALESCE(purchase_rate, 0) AS purchase_rate FROM product WHERE (status IS NULL OR status != 'Deleted') ORDER BY product_type ASC, name ASC")->result_array();
        $grades = $this->db->table_exists('product_grade') ? $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array() : array();
        $suppliers = $this->db->query("SELECT id, name, gst_no, city, con_mob1 FROM supplier WHERE status = 'Active' ORDER BY name ASC")->result_array();
        return array('products' => $products, 'grades' => $grades, 'suppliers' => $suppliers);
    }

    /* ---------- MODULE 6: INDENT, RFQ & SUPPLIER SCORECARD ---------- */
    public function get_indents()
    {
        $rows = $this->db->query("SELECT * FROM erp_purchase_indents WHERE company_id = ? ORDER BY id DESC LIMIT 100", array($this->cid()))->result_array();
        if (!empty($rows) && $this->db->table_exists('po_entry')) {
            foreach ($rows as &$r) {
                $r['linked_po_id'] = 0;
                $po = null;
                if (!empty($r['linked_po_no'])) {
                    $po = $this->db->select('po_id, po_no')->get_where('po_entry', array('po_no' => $r['linked_po_no']))->row_array();
                }
                if (empty($po) && !empty($r['indent_no'])) {
                    $po = $this->db->select('po_id, po_no')->where('indent_ref', $r['indent_no'])->order_by('po_id', 'DESC')->limit(1)->get('po_entry')->row_array();
                    if (!empty($po)) {
                        $r['linked_po_no'] = $po['po_no'];
                        if ($r['status'] !== 'PO Created') {
                            $r['status'] = 'PO Created';
                            $this->db->where('id', $r['id'])->update('erp_purchase_indents', array('status' => 'PO Created', 'linked_po_no' => $po['po_no']));
                        }
                    }
                }
                if (!empty($po)) {
                    $r['linked_po_id'] = intval($po['po_id']);
                }
            }
            unset($r);
        }
        return $rows;
    }

    public function get_rfqs()
    {
        $rows = $this->db->query("SELECT * FROM erp_rfq_comparisons WHERE company_id = ? ORDER BY id DESC LIMIT 60", array($this->cid()))->result_array();
        foreach ($rows as &$r) {
            $r['quotes'] = json_decode((string)$r['quotes_json'], true) ?: array();
            $r['linked_po_id'] = 0;
            $r['linked_po_no'] = '';
            if ($this->db->table_exists('po_entry') && !empty($r['rfq_no'])) {
                $po = $this->db->select('po_id, po_no')->where('quotation_ref', $r['rfq_no'])->order_by('po_id', 'DESC')->limit(1)->get('po_entry')->row_array();
                if (!empty($po)) {
                    $r['linked_po_id'] = intval($po['po_id']);
                    $r['linked_po_no'] = (string)$po['po_no'];
                }
            }
        }
        unset($r);
        return $rows;
    }

    public function get_supplier_scorecard()
    {
        $suppliers = $this->db->query("SELECT id, name, city, gst_no, con_mob1 FROM supplier WHERE status = 'Active' ORDER BY name ASC")->result_array();
        $scores = array();
        foreach ($suppliers as $s) {
            $sid = intval($s['id']);
            $inv = $this->db->table_exists('product_invoice_entry') ? $this->db->query("
                SELECT COUNT(*) AS inv_cnt, COALESCE(SUM(CAST(grandtotal AS DECIMAL(14,2))), 0) AS total_val
                FROM product_invoice_entry WHERE supplier_id = ? AND status = 'Active'
            ", array($sid))->row_array() : array('inv_cnt' => 0, 'total_val' => 0);

            $qc = array('tot' => 0, 'pass' => 0, 'dev' => 0, 'fail' => 0);
            if ($this->db->table_exists('qc_rm_inspection') && $this->db->table_exists('qc_rm_inspection_coils')) {
                $qr = $this->db->query("
                    SELECT COUNT(*) AS tot,
                           SUM(CASE WHEN C.qc_decision = 'Pass' THEN 1 ELSE 0 END) AS pass_c,
                           SUM(CASE WHEN C.qc_decision = 'Deviation' THEN 1 ELSE 0 END) AS dev_c,
                           SUM(CASE WHEN C.qc_decision = 'Fail' THEN 1 ELSE 0 END) AS fail_c
                    FROM qc_rm_inspection_coils C
                    INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
                    WHERE Q.supplier_id = ? AND Q.status = 'Active'
                ", array($sid))->row_array();
                $qc['tot']  = intval($qr['tot'] ?? 0);
                $qc['pass'] = intval($qr['pass_c'] ?? 0);
                $qc['dev']  = intval($qr['dev_c'] ?? 0);
                $qc['fail'] = intval($qr['fail_c'] ?? 0);
            }
            $pass_pct = ($qc['tot'] > 0) ? round((($qc['pass'] + $qc['dev'] * 0.7) / $qc['tot']) * 100, 1) : 100.0;
            $grade = ($pass_pct >= 95) ? 'A (Preferred)' : (($pass_pct >= 85) ? 'B (Approved)' : (($pass_pct >= 70) ? 'C (Watch)' : 'D (High Reject)'));

            $scores[] = array(
                'id'        => $sid,
                'name'      => $s['name'],
                'city'      => $s['city'],
                'gst_no'    => $s['gst_no'],
                'inv_cnt'   => intval($inv['inv_cnt'] ?? 0),
                'total_val' => floatval($inv['total_val'] ?? 0),
                'qc_coils'  => $qc['tot'],
                'qc_pass'   => $qc['pass'],
                'qc_dev'    => $qc['dev'],
                'qc_fail'   => $qc['fail'],
                'pass_pct'  => $pass_pct,
                'rating'    => $grade,
            );
        }
        usort($scores, function($a, $b) { return $b['total_val'] <=> $a['total_val']; });
        return $scores;
    }

    /* ---------- MODULE 7: AR / AP OUTSTANDING AGEING & CREDIT CONTROL ---------- */
    public function get_ar_ageing()
    {
        $cid = $this->cid();
        $credit_map = array();
        $cc_rows = $this->db->query("SELECT * FROM erp_customer_credit WHERE company_id = ?", array($cid))->result_array();
        foreach ($cc_rows as $c) { $credit_map[intval($c['customer_id'])] = $c; }

        $ar = array();
        if (!$this->db->table_exists('dispatch')) return $ar;

        $disp_cols = array_flip($this->db->list_fields('dispatch'));
        $amt_expr = isset($disp_cols['grandtotal'])
            ? "CAST(COALESCE(D.grandtotal, 0) AS DECIMAL(14,2))"
            : (isset($disp_cols['grand_total'])
                ? "CAST(COALESCE(D.grand_total, 0) AS DECIMAL(14,2))"
                : "COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2)) * CAST(DD.rate AS DECIMAL(12,2)) * 1.18) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id), 0)");

        $rows = $this->db->query("
            SELECT D.customer_id,
                   COALESCE(C.name, CONCAT('Customer #', D.customer_id)) AS customer_name,
                   COALESCE(C.telphone, '') AS phone,
                   COALESCE(C.gst_no, '') AS gst_no,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) <= 30 THEN $amt_expr ELSE 0 END) AS b0_30,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) BETWEEN 31 AND 60 THEN $amt_expr ELSE 0 END) AS b31_60,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) BETWEEN 61 AND 90 THEN $amt_expr ELSE 0 END) AS b61_90,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) > 90 THEN $amt_expr ELSE 0 END) AS b90_plus,
                   SUM($amt_expr) AS total_billed,
                   COUNT(*) AS bill_cnt
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            WHERE D.is_it_cancel = '0'
            GROUP BY D.customer_id
            ORDER BY total_billed DESC
        ")->result_array();

        foreach ($rows as $r) {
            $cust_id = intval($r['customer_id']);
            $cc = $credit_map[$cust_id] ?? array('credit_limit' => 500000, 'credit_days' => 30, 'block_dispatch_on_exceed' => 0, 'last_reminder_date' => null);
            $limit = floatval($cc['credit_limit']);
            $tot   = floatval($r['total_billed']);
            $r['credit_limit'] = $limit;
            $r['credit_days']  = intval($cc['credit_days']);
            $r['block_on_exceed'] = intval($cc['block_dispatch_on_exceed']);
            $r['last_reminder_date'] = $cc['last_reminder_date'] ?? '';
            $r['util_pct'] = ($limit > 0) ? round(($tot / $limit) * 100, 1) : 0;
            $r['overdue_amt'] = floatval($r['b31_60']) + floatval($r['b61_90']) + floatval($r['b90_plus']);
            $ar[] = $r;
        }
        return $ar;
    }

    public function get_ap_ageing()
    {
        if (!$this->db->table_exists('product_invoice_entry')) return array();
        return $this->db->query("
            SELECT I.supplier_id,
                   COALESCE(S.name, CONCAT('Supplier #', I.supplier_id)) AS supplier_name,
                   COALESCE(S.con_mob1, '') AS phone,
                   COALESCE(S.gst_no, '') AS gst_no,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), I.invoice_date) <= 30 THEN CAST(I.grandtotal AS DECIMAL(14,2)) ELSE 0 END) AS b0_30,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), I.invoice_date) BETWEEN 31 AND 60 THEN CAST(I.grandtotal AS DECIMAL(14,2)) ELSE 0 END) AS b31_60,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), I.invoice_date) BETWEEN 61 AND 90 THEN CAST(I.grandtotal AS DECIMAL(14,2)) ELSE 0 END) AS b61_90,
                   SUM(CASE WHEN DATEDIFF(CURDATE(), I.invoice_date) > 90 THEN CAST(I.grandtotal AS DECIMAL(14,2)) ELSE 0 END) AS b90_plus,
                   SUM(CAST(I.grandtotal AS DECIMAL(14,2))) AS total_billed,
                   COUNT(*) AS inv_cnt
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            WHERE I.status = 'Active'
            GROUP BY I.supplier_id
            ORDER BY total_billed DESC
        ")->result_array();
    }

    /* ---------- MODULE 8: GST HUB (E-WAY BILL, IRN, GSTR-2B) ---------- */
    public function get_gst_dispatches()
    {
        if (!$this->db->table_exists('dispatch')) return array();
        $cid = $this->cid();
        $disp_cols = array_flip($this->db->list_fields('dispatch'));
        $amt_expr = isset($disp_cols['grandtotal'])
            ? "CAST(COALESCE(D.grandtotal, 0) AS DECIMAL(14,2))"
            : (isset($disp_cols['grand_total'])
                ? "CAST(COALESCE(D.grand_total, 0) AS DECIMAL(14,2))"
                : "COALESCE((SELECT SUM(CAST(DD.qty AS DECIMAL(12,2)) * CAST(DD.rate AS DECIMAL(12,2)) * 1.18) FROM dispatch_details DD WHERE DD.dispatch_id = D.dispatch_id), 0)");
        $veh_col = isset($disp_cols['vehicle_no']) ? "COALESCE(D.vehicle_no, '')" : "''";

        return $this->db->query("
            SELECT D.dispatch_id, D.dispatch_no, D.entry_date, $veh_col AS disp_vehicle,
                   $amt_expr AS invoice_val,
                   COALESCE(C.name, CONCAT('Customer #', D.customer_id)) AS customer_name,
                   COALESCE(C.gst_no, '') AS customer_gst,
                   COALESCE(C.state, '') AS customer_state,
                   M.ewb_no, M.ewb_valid_till, M.distance_km, M.transporter_gstin, M.vehicle_no AS meta_vehicle,
                   M.irn_no, M.ack_no, M.status AS gst_status
            FROM dispatch D
            LEFT JOIN customer C ON C.id = D.customer_id
            LEFT JOIN erp_gst_dispatch_meta M ON M.dispatch_id = D.dispatch_id AND M.company_id = ?
            WHERE D.is_it_cancel = '0'
            ORDER BY D.entry_date DESC, D.dispatch_id DESC
            LIMIT 80
        ", array($cid))->result_array();
    }

    public function build_ewaybill_json($dispatch_id)
    {
        $cid = $this->cid();
        $comp = $this->db->query("SELECT * FROM company WHERE company_id = ? LIMIT 1", array($cid))->row_array() ?: array();
        $disp = $this->db->query("
            SELECT D.*, C.name AS cust_name, C.gst_no AS cust_gst, C.address AS cust_addr, C.city AS cust_city, C.state AS cust_state
            FROM dispatch D LEFT JOIN customer C ON C.id = D.customer_id
            WHERE D.dispatch_id = ? LIMIT 1
        ", array(intval($dispatch_id)))->row_array();
        if (empty($disp)) return null;

        $meta = $this->db->get_where('erp_gst_dispatch_meta', array('company_id' => $cid, 'dispatch_id' => intval($dispatch_id)))->row_array() ?: array();
        $lines = $this->db->query("
            SELECT DD.*, COALESCE(P.name, 'Wire Rope / Strand') AS prod_name, COALESCE(P.hsn_code, '7312') AS hsn
            FROM dispatch_details DD LEFT JOIN product P ON P.product_id = DD.product_id
            WHERE DD.dispatch_id = ?
        ", array(intval($dispatch_id)))->result_array();

        $itemList = array();
        $totTaxable = 0.0;
        $i = 1;
        foreach ($lines as $l) {
            $qty = floatval($l['qty'] ?? 0);
            $rate = floatval($l['rate'] ?? 0);
            $val = round($qty * $rate, 2);
            $totTaxable += $val;
            $itemList[] = array(
                'itemNo'        => $i++,
                'productName'   => $l['prod_name'],
                'productDesc'   => $l['prod_name'],
                'hsnCode'       => intval(preg_replace('/\D/', '', (string)$l['hsn']) ?: 7312),
                'quantity'      => $qty,
                'qtyUnit'       => 'KGS',
                'taxableAmount' => $val,
                'cgstRate'      => 9,
                'sgstRate'      => 9,
                'igstRate'      => 0,
            );
        }
        $gst = round($totTaxable * 0.18, 2);
        return array(
            'version'  => '1.0.0421',
            'billLists' => array(array(
                'userGstin'      => $comp['gstno'] ?? '',
                'supplyType'     => 'O',
                'subSupplyType'  => 1,
                'docType'        => 'INV',
                'docNo'          => (string)($disp['dispatch_no'] ?? $dispatch_id),
                'docDate'        => date('d/m/Y', strtotime($disp['entry_date'] ?? date('Y-m-d'))),
                'fromGstin'      => $comp['gstno'] ?? '',
                'fromTrdName'    => $comp['full_name'] ?? 'MetalCore Industries',
                'fromAddr1'      => $comp['address'] ?? '',
                'fromStateCode'  => 8,
                'toGstin'        => $disp['cust_gst'] ?: 'URP',
                'toTrdName'      => $disp['cust_name'] ?? '',
                'toAddr1'        => $disp['cust_addr'] ?? '',
                'toPlace'        => $disp['cust_city'] ?? '',
                'toStateCode'    => 8,
                'totalValue'     => round($totTaxable, 2),
                'cgstValue'      => round($gst / 2, 2),
                'sgstValue'      => round($gst / 2, 2),
                'igstValue'      => 0,
                'totInvValue'    => round($totTaxable + $gst, 2),
                'transMode'      => 1,
                'transDistance'  => intval($meta['distance_km'] ?? 50),
                'transporterId'  => $meta['transporter_gstin'] ?? '',
                'vehicleNo'      => strtoupper(preg_replace('/\s+/', '', (string)($meta['vehicle_no'] ?? ($disp['vehicle_no'] ?? '')))),
                'vehicleType'    => 'R',
                'itemList'       => $itemList,
            ))
        );
    }

    public function get_gstr2b_purchases()
    {
        if (!$this->db->table_exists('product_invoice_entry')) return array();
        $cid = $this->cid();
        return $this->db->query("
            SELECT I.product_invoice_entry_id AS id, I.invoice_no, I.invoice_date,
                   CAST(I.grandtotal AS DECIMAL(14,2)) AS grandtotal,
                   COALESCE(S.name, CONCAT('Supplier #', I.supplier_id)) AS supplier_name,
                   COALESCE(S.gst_no, '') AS supplier_gst,
                   COALESCE(R.match_status, 'Pending') AS match_status,
                   COALESCE(R.itc_eligible, 1) AS itc_eligible,
                   COALESCE(R.return_period, DATE_FORMAT(I.invoice_date, '%Y-%m')) AS return_period,
                   COALESCE(R.remarks, '') AS reco_remarks
            FROM product_invoice_entry I
            LEFT JOIN supplier S ON S.id = I.supplier_id
            LEFT JOIN erp_gstr2b_reco R ON R.invoice_entry_id = I.product_invoice_entry_id AND R.company_id = ?
            WHERE I.status = 'Active'
            ORDER BY I.invoice_date DESC, I.product_invoice_entry_id DESC
            LIMIT 80
        ", array($cid))->result_array();
    }

    /* ---------- MODULE 9: JOB WORK (57F4 / ITC-04) ---------- */
    public function get_jobworks()
    {
        $rows = $this->db->query("SELECT * FROM erp_jobwork_challans WHERE company_id = ? ORDER BY id DESC LIMIT 100", array($this->cid()))->result_array();
        foreach ($rows as &$r) {
            $iss = floatval($r['issued_qty_kg']);
            $rec = floatval($r['received_qty_kg']);
            $scr = floatval($r['scrap_returned_kg']);
            $r['balance_kg'] = round(max(0, $iss - $rec - $scr), 2);
            $r['actual_loss_pct'] = ($iss > 0 && $rec > 0) ? round((($iss - $rec - $scr) / $iss) * 100, 2) : 0.0;
        }
        return $rows;
    }
}
