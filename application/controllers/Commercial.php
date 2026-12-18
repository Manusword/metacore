<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Commercial extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Commercialmodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /* ================= MODULE 6: INDENT, RFQ & SUPPLIER SCORECARD ================= */
    public function procurement()
    {
        $this->ensure_spa('Commercial/procurement');
        $m = $this->Commercialmodel->get_masters();
        $data = array(
            'products'  => $m['products'],
            'grades'    => $m['grades'],
            'suppliers' => $m['suppliers'],
            'indents'   => $this->Commercialmodel->get_indents(),
            'rfqs'      => $this->Commercialmodel->get_rfqs(),
            'scorecard' => $this->Commercialmodel->get_supplier_scorecard(),
        );
        $this->load->view('commercial/procurement', $data);
    }

    public function indent_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $pid = intval($this->input->post('product_id'));
        $pname = trim((string)$this->input->post('product_name'));
        if ($pid > 0 && $pname === '') {
            $p = $this->db->select('name')->get_where('product', array('product_id' => $pid))->row_array();
            $pname = $p['name'] ?? '';
        }
        $qty = floatval($this->input->post('req_qty'));
        if ($pname === '' || $qty <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Product and Qty > 0 required.')); return; }

        $ino = 'IND-' . date('Ym') . '-' . rand(100, 999);
        $this->db->insert('erp_purchase_indents', array(
            'company_id'   => $cid,
            'indent_no'    => $ino,
            'indent_date'  => date('Y-m-d'),
            'department'   => trim((string)$this->input->post('department')) ?: 'Store',
            'requested_by' => (string)($this->session->userdata('login_username') ?: 'Admin'),
            'product_id'   => $pid,
            'product_name' => $pname,
            'grade_name'   => trim((string)$this->input->post('grade_name')),
            'req_qty'      => $qty,
            'unit_name'    => trim((string)$this->input->post('unit_name')) ?: 'Kg',
            'needed_by'    => trim((string)$this->input->post('needed_by')) ?: date('Y-m-d', strtotime('+5 days')),
            'priority'     => trim((string)$this->input->post('priority')) ?: 'Normal',
            'status'       => 'Pending',
            'remarks'      => trim((string)$this->input->post('remarks')),
        ));
        $this->Erpmodulesmodel->log_audit('Procurement', 'INDENT', $ino, "Raised Purchase Indent $ino: $qty Kg $pname");
        echo json_encode(array('status' => 'success', 'indent_no' => $ino));
    }

    public function indent_status()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $st = trim((string)$this->input->post('status'));
        if ($id > 0 && in_array($st, array('Pending', 'Approved', 'RFQ Sent', 'PO Created', 'Rejected'), true)) {
            $this->db->where('id', $id)->where('company_id', $this->Commercialmodel->cid())->update('erp_purchase_indents', array('status' => $st));
            $this->Erpmodulesmodel->log_audit('Procurement', 'INDENT_STATUS', '#' . $id, "Indent #$id marked $st");
        }
        echo json_encode(array('status' => 'success'));
    }

    public function rfq_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $pid = intval($this->input->post('product_id'));
        $pname = trim((string)$this->input->post('product_name'));
        if ($pid > 0 && $pname === '') {
            $p = $this->db->select('name')->get_where('product', array('product_id' => $pid))->row_array();
            $pname = $p['name'] ?? '';
        }
        $qty = floatval($this->input->post('qty_kg'));
        $sids = (array)$this->input->post('q_supplier_id');
        $snames = (array)$this->input->post('q_supplier_name');
        $rates = (array)$this->input->post('q_rate');
        $freights = (array)$this->input->post('q_freight');
        $days = (array)$this->input->post('q_delivery_days');
        $credits = (array)$this->input->post('q_credit_days');

        $quotes = array();
        $best_rate = 999999999;
        $best_sid = 0;
        $best_name = '';
        foreach ($rates as $i => $r) {
            $rt = floatval($r);
            if ($rt <= 0) continue;
            $fr = floatval($freights[$i] ?? 0);
            $landed = round($rt + $fr, 2);
            $sid = intval($sids[$i] ?? 0);
            $sn = trim((string)($snames[$i] ?? ''));
            if ($sid > 0 && $sn === '') {
                $sr = $this->db->select('name')->get_where('supplier', array('id' => $sid))->row_array();
                $sn = $sr['name'] ?? ('Supplier #' . $sid);
            }
            if ($sn === '') continue;
            $quotes[] = array(
                'supplier_id'   => $sid,
                'supplier_name' => $sn,
                'basic_rate'    => $rt,
                'freight'       => $fr,
                'landed_rate'   => $landed,
                'delivery_days' => intval($days[$i] ?? 7),
                'credit_days'   => intval($credits[$i] ?? 30),
            );
            if ($landed < $best_rate) {
                $best_rate = $landed;
                $best_sid = $sid;
                $best_name = $sn;
            }
        }
        if ($pname === '' || empty($quotes)) {
            echo json_encode(array('status' => 'error', 'message' => 'Select product and enter at least 1 supplier quote.'));
            return;
        }
        $rno = 'RFQ-' . date('Ym') . '-' . rand(100, 999);
        $this->db->insert('erp_rfq_comparisons', array(
            'company_id'             => $cid,
            'rfq_no'                 => $rno,
            'rfq_date'               => date('Y-m-d'),
            'indent_id'              => intval($this->input->post('indent_id')),
            'product_id'             => $pid,
            'product_name'           => $pname,
            'grade_name'             => trim((string)$this->input->post('grade_name')),
            'qty_kg'                 => $qty,
            'quotes_json'            => json_encode($quotes),
            'selected_supplier_id'   => $best_sid,
            'selected_supplier_name' => $best_name,
            'selected_rate'          => $best_rate,
            'status'                 => 'L1 Selected',
            'remarks'                => trim((string)$this->input->post('remarks')),
            'created_by'             => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        $this->Erpmodulesmodel->log_audit('Procurement', 'RFQ', $rno, "RFQ $rno L1 Winner: $best_name @ Rs.$best_rate/Kg for $pname");
        echo json_encode(array('status' => 'success', 'rfq_no' => $rno, 'l1' => $best_name, 'rate' => $best_rate));
    }

    /* ================= MODULE 7: AR / AP AGEING & CREDIT CONTROL ================= */
    public function ageing()
    {
        $this->ensure_spa('Commercial/ageing');
        $data = array(
            'ar' => $this->Commercialmodel->get_ar_ageing(),
            'ap' => $this->Commercialmodel->get_ap_ageing(),
        );
        $this->load->view('commercial/ageing', $data);
    }

    public function credit_limit_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $cust_id = intval($this->input->post('customer_id'));
        if ($cust_id <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid customer.')); return; }
        $row = array(
            'company_id'               => $cid,
            'customer_id'              => $cust_id,
            'credit_limit'             => max(0, floatval($this->input->post('credit_limit'))),
            'credit_days'              => max(0, intval($this->input->post('credit_days') ?: 30)),
            'block_dispatch_on_exceed' => intval($this->input->post('block_dispatch_on_exceed')) ? 1 : 0,
            'updated_at'               => date('Y-m-d H:i:s'),
        );
        $ex = $this->db->get_where('erp_customer_credit', array('company_id' => $cid, 'customer_id' => $cust_id))->row_array();
        if (!empty($ex)) {
            $this->db->where('id', $ex['id'])->update('erp_customer_credit', $row);
        } else {
            $this->db->insert('erp_customer_credit', $row);
        }
        $this->Erpmodulesmodel->log_audit('CreditControl', 'UPDATE', 'Cust #' . $cust_id, "Set credit limit Rs.{$row['credit_limit']} / {$row['credit_days']}d");
        echo json_encode(array('status' => 'success'));
    }

    public function log_reminder()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $cust_id = intval($this->input->post('customer_id'));
        if ($cust_id > 0) {
            $ex = $this->db->get_where('erp_customer_credit', array('company_id' => $cid, 'customer_id' => $cust_id))->row_array();
            if (!empty($ex)) {
                $this->db->where('id', $ex['id'])->update('erp_customer_credit', array('last_reminder_date' => date('Y-m-d')));
            } else {
                $this->db->insert('erp_customer_credit', array('company_id' => $cid, 'customer_id' => $cust_id, 'last_reminder_date' => date('Y-m-d')));
            }
            $this->Erpmodulesmodel->log_audit('CreditControl', 'REMINDER', 'Cust #' . $cust_id, 'Payment reminder triggered');
        }
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 8: INDIAN GST HUB (E-WAY BILL, IRN, GSTR-2B) ================= */
    public function gst_hub()
    {
        $this->ensure_spa('Commercial/gst_hub');
        $data = array(
            'dispatches' => $this->Commercialmodel->get_gst_dispatches(),
            'purchases'  => $this->Commercialmodel->get_gstr2b_purchases(),
        );
        $this->load->view('commercial/gst_hub', $data);
    }

    public function gst_dispatch_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $did = intval($this->input->post('dispatch_id'));
        if ($did <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid dispatch ID.')); return; }

        $ewb = trim((string)$this->input->post('ewb_no'));
        $irn = trim((string)$this->input->post('irn_no'));
        $row = array(
            'company_id'        => $cid,
            'dispatch_id'       => $did,
            'ewb_no'            => $ewb,
            'ewb_date'          => $ewb !== '' ? date('Y-m-d') : null,
            'ewb_valid_till'    => trim((string)$this->input->post('ewb_valid_till')) ?: null,
            'distance_km'       => intval($this->input->post('distance_km') ?: 50),
            'transporter_gstin' => strtoupper(trim((string)$this->input->post('transporter_gstin'))),
            'vehicle_no'        => strtoupper(trim((string)$this->input->post('vehicle_no'))),
            'irn_no'            => $irn,
            'ack_no'            => trim((string)$this->input->post('ack_no')),
            'ack_date'          => $irn !== '' ? date('Y-m-d') : null,
            'status'            => ($ewb !== '' || $irn !== '') ? 'Generated' : 'Pending',
            'updated_at'        => date('Y-m-d H:i:s'),
        );
        $ex = $this->db->get_where('erp_gst_dispatch_meta', array('company_id' => $cid, 'dispatch_id' => $did))->row_array();
        if (!empty($ex)) {
            $this->db->where('id', $ex['id'])->update('erp_gst_dispatch_meta', $row);
        } else {
            $this->db->insert('erp_gst_dispatch_meta', $row);
        }
        // Keep dispatch.eway_bill_no & vehicle_no in sync with Dispatch List
        $d_upd = array();
        if ($ewb !== '') $d_upd['eway_bill_no'] = $ewb;
        if (!empty($row['vehicle_no'])) $d_upd['vehicle_no'] = $row['vehicle_no'];
        if (!empty($d_upd) && $this->db->table_exists('dispatch')) {
            $this->db->where('dispatch_id', $did)->update('dispatch', $d_upd);
        }
        $this->Erpmodulesmodel->log_audit('GSTHub', 'EWB_IRN', 'Dispatch #' . $did, "Updated EWB:$ewb / IRN:" . substr($irn, 0, 18));
        echo json_encode(array('status' => 'success'));
    }

    public function download_ewb_json($dispatch_id = 0)
    {
        $payload = $this->Commercialmodel->build_ewaybill_json(intval($dispatch_id));
        if (empty($payload)) { show_404(); return; }
        $fname = 'EWB_Metalcore_Inv_' . intval($dispatch_id) . '_' . date('Ymd') . '.json';
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public function gstr2b_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $iid = intval($this->input->post('invoice_entry_id'));
        if ($iid <= 0) { echo json_encode(array('status' => 'error')); return; }

        $row = array(
            'company_id'       => $cid,
            'invoice_entry_id' => $iid,
            'return_period'    => trim((string)$this->input->post('return_period')) ?: date('Y-m'),
            'match_status'     => trim((string)$this->input->post('match_status')) ?: 'Matched',
            'itc_eligible'     => intval($this->input->post('itc_eligible')) ? 1 : 0,
            'remarks'          => trim((string)$this->input->post('remarks')),
            'updated_by'       => (string)($this->session->userdata('login_username') ?: 'Admin'),
            'updated_at'       => date('Y-m-d H:i:s'),
        );
        $ex = $this->db->get_where('erp_gstr2b_reco', array('company_id' => $cid, 'invoice_entry_id' => $iid))->row_array();
        if (!empty($ex)) {
            $this->db->where('id', $ex['id'])->update('erp_gstr2b_reco', $row);
        } else {
            $this->db->insert('erp_gstr2b_reco', $row);
        }
        $this->Erpmodulesmodel->log_audit('GSTHub', 'GSTR2B', 'Inv #' . $iid, "GSTR-2B status: {$row['match_status']}");
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 9: JOB WORK (57F4 / ITC-04) ================= */
    public function jobwork()
    {
        $this->ensure_spa('Commercial/jobwork');
        $m = $this->Commercialmodel->get_masters();
        $data = array(
            'products'  => $m['products'],
            'grades'    => $m['grades'],
            'suppliers' => $m['suppliers'],
            'challans'  => $this->Commercialmodel->get_jobworks(),
        );
        $this->load->view('commercial/jobwork', $data);
    }

    public function jobwork_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $vid = intval($this->input->post('vendor_id'));
        $vname = trim((string)$this->input->post('vendor_name'));
        $vgst  = trim((string)$this->input->post('vendor_gstin'));
        if ($vid > 0 && $vname === '') {
            $s = $this->db->select('name, gst_no')->get_where('supplier', array('id' => $vid))->row_array();
            $vname = $s['name'] ?? '';
            if ($vgst === '') $vgst = $s['gst_no'] ?? '';
        }
        $mat = trim((string)$this->input->post('material_desc'));
        $qty = floatval($this->input->post('issued_qty_kg'));
        if ($vname === '' || $mat === '' || $qty <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Job Worker, Material Description & Issued Qty > 0 required.'));
            return;
        }
        $cno = 'JW-' . date('Ym') . '-' . rand(100, 999);
        $this->db->insert('erp_jobwork_challans', array(
            'company_id'           => $cid,
            'challan_no'           => $cno,
            'challan_date'         => trim((string)$this->input->post('challan_date')) ?: date('Y-m-d'),
            'vendor_id'            => $vid,
            'vendor_name'          => $vname,
            'vendor_gstin'         => $vgst,
            'process_type'         => trim((string)$this->input->post('process_type')) ?: 'Galvanizing',
            'product_id'           => intval($this->input->post('product_id')),
            'material_desc'        => $mat,
            'grade_name'           => trim((string)$this->input->post('grade_name')),
            'issued_qty_kg'        => $qty,
            'allowed_loss_pct'     => floatval($this->input->post('allowed_loss_pct') ?: 2.0),
            'rate_per_kg'          => floatval($this->input->post('rate_per_kg')),
            'expected_return_date' => trim((string)$this->input->post('expected_return_date')) ?: date('Y-m-d', strtotime('+10 days')),
            'vehicle_no'           => strtoupper(trim((string)$this->input->post('vehicle_no'))),
            'status'               => 'Issued',
            'remarks'              => trim((string)$this->input->post('remarks')),
            'created_by'           => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        $this->Erpmodulesmodel->log_audit('JobWork', 'ISSUE', $cno, "Issued $qty Kg $mat to $vname for {$this->input->post('process_type')}");
        echo json_encode(array('status' => 'success', 'challan_no' => $cno));
    }

    public function jobwork_receive()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $id  = intval($this->input->post('id'));
        $jw  = $this->db->get_where('erp_jobwork_challans', array('id' => $id, 'company_id' => $cid))->row_array();
        if (empty($jw)) { echo json_encode(array('status' => 'error', 'message' => 'Challan not found.')); return; }

        $add_rec = max(0, floatval($this->input->post('add_received_kg')));
        $add_scr = max(0, floatval($this->input->post('add_scrap_kg')));
        $bill_no = trim((string)$this->input->post('jobwork_bill_no'));
        $new_rec = floatval($jw['received_qty_kg']) + $add_rec;
        $new_scr = floatval($jw['scrap_returned_kg']) + $add_scr;
        $iss     = floatval($jw['issued_qty_kg']);
        $allowed_min = $iss * (1 - (floatval($jw['allowed_loss_pct']) / 100.0));
        $st = (($new_rec + $new_scr) >= $allowed_min) ? 'Closed' : 'Partial Received';

        $this->db->where('id', $id)->update('erp_jobwork_challans', array(
            'received_qty_kg'    => round($new_rec, 2),
            'scrap_returned_kg'  => round($new_scr, 2),
            'jobwork_bill_no'    => $bill_no !== '' ? $bill_no : $jw['jobwork_bill_no'],
            'last_received_date' => date('Y-m-d'),
            'status'             => $st,
        ));
        $this->Erpmodulesmodel->log_audit('JobWork', 'RECEIVE', $jw['challan_no'], "Received +{$add_rec} Kg (Scrap +{$add_scr} Kg) — Status: $st");
        echo json_encode(array('status' => 'success', 'new_status' => $st));
    }

    public function jobwork_print($id = 0)
    {
        $cid = $this->Commercialmodel->cid();
        $jw = $this->db->get_where('erp_jobwork_challans', array('id' => intval($id), 'company_id' => $cid))->row_array();
        if (empty($jw)) { show_404(); return; }
        $company = $this->db->query("SELECT * FROM company WHERE company_id = ? LIMIT 1", array($cid))->row_array() ?: array();
        $this->load->view('commercial/jobwork_print', array('jw' => $jw, 'company' => $company));
    }
}
