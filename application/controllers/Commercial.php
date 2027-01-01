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
        $this->load->model('Digestmodel');
        $data = array(
            'products'  => $m['products'],
            'grades'    => $m['grades'],
            'suppliers' => $m['suppliers'],
            'indents'   => $this->Commercialmodel->get_indents(),
            'rfqs'      => $this->Commercialmodel->get_rfqs(),
            'scorecard' => $this->Commercialmodel->get_supplier_scorecard(),
            'low_stock' => $this->Digestmodel->get_low_stock_rm(30),
        );
        $this->load->view('commercial/procurement', $data);
    }

    public function quick_indent_from_lowstock()
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $pid = intval($this->input->post('product_id'));
        $p = $this->db->select('product_id, name, reorder, max_level, unit_id')->get_where('product', array('product_id' => $pid))->row_array();
        if (empty($p)) { echo json_encode(array('status' => 'error', 'message' => 'Product not found.')); return; }

        $cur = floatval($this->input->post('current_qty'));
        $reord = floatval($p['reorder'] ?? 0);
        $maxl  = floatval($p['max_level'] ?? 0);
        $req_qty = floatval($this->input->post('req_qty'));
        if ($req_qty <= 0) {
            $req_qty = ($maxl > $cur) ? round($maxl - $cur, 2) : max(100, round($reord * 2 - $cur, 2));
        }
        $grade = '';
        if (preg_match('/\b(G304|G316|38B|51A|52A|52B|62A|62B)\b/i', (string)$p['name'], $gm)) {
            $grade = strtoupper($gm[1]);
        }
        $ino = 'IND-' . date('Ym') . '-' . rand(100, 999);
        $this->db->insert('erp_purchase_indents', array(
            'company_id'   => $cid,
            'indent_no'    => $ino,
            'indent_date'  => date('Y-m-d'),
            'department'   => 'Store',
            'requested_by' => (string)($this->session->userdata('login_username') ?: 'Auto-Reorder'),
            'product_id'   => $pid,
            'product_name' => $p['name'],
            'grade_name'   => $grade,
            'req_qty'      => $req_qty,
            'unit_name'    => 'Kg',
            'needed_by'    => date('Y-m-d', strtotime('+4 days')),
            'priority'     => ($cur <= 0 ? 'Urgent' : 'High'),
            'status'       => 'Pending',
            'remarks'      => "Auto-triggered from Low-Stock Alert (Current: {$cur} Kg, Reorder: {$reord} Kg)",
        ));
        $this->Erpmodulesmodel->log_audit('Procurement', 'AUTO_INDENT', $ino, "Auto-created Purchase Indent {$ino}: {$req_qty} Kg {$p['name']} (Low Stock)");
        echo json_encode(array('status' => 'success', 'indent_no' => $ino, 'message' => "Purchase Indent {$ino} created for {$req_qty} Kg of {$p['name']}!"));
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
        $cid = $this->Commercialmodel->cid();
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array() ?: array();
        $data = array(
            'ar'      => $this->Commercialmodel->get_ar_ageing(),
            'ap'      => $this->Commercialmodel->get_ap_ageing(),
            'company' => $comp,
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

    /* ================= EMAIL AUTOMATION (INDENT/RFQ, JOBWORK, AGEING) ================= */
    public function procurement_mail_preview($type = 'indent', $id = 0)
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $id = intval($id);
        $this->load->model('Erpmailmodel');
        $cfg = $this->Erpmailmodel->get_settings();

        $sups = $this->db->select('id, name, email')->from('supplier')->where('status !=', 'Delete')->order_by('name', 'ASC')->get()->result_array();
        $quick = array();
        foreach ($sups as $s) {
            if (!empty($s['email']) && filter_var(trim($s['email']), FILTER_VALIDATE_EMAIL)) {
                $quick[] = array('name' => $s['name'], 'email' => trim($s['email']));
            }
        }

        if ($type === 'rfq') {
            $r = $this->db->get_where('erp_rfq_comparisons', array('id' => $id, 'company_id' => $cid))->row_array();
            if (empty($r)) { echo json_encode(array('status' => 'error', 'message' => 'RFQ not found.')); return; }
            $ref = $r['rfq_no'];
            $to_email = '';
            if (!empty($r['selected_supplier_id'])) {
                $sr = $this->db->select('email')->get_where('supplier', array('id' => intval($r['selected_supplier_id'])))->row_array();
                $to_email = trim((string)($sr['email'] ?? ''));
            }
            $lines = array(
                "Dear Sir,",
                "",
                "We invite your best quotation / rate confirmation against RFQ #{$ref}:",
                "• Material / Item : {$r['product_name']}" . (!empty($r['grade_name']) ? " (Grade: {$r['grade_name']})" : ""),
                "• Required Qty    : " . number_format(floatval($r['qty_kg']), 2) . " Kg",
                (!empty($r['remarks']) ? "• Remarks         : {$r['remarks']}" : ""),
                "",
                "Kindly share your best basic rate, freight charges, GST %, payment terms, and earliest delivery schedule along with Material Test Certificate (MTC) compliance.",
                "",
                "Warm Regards,",
                $cfg['company_name'],
            );
            $lines = array_values(array_filter($lines, function($l) { return $l !== null; }));
            echo json_encode(array(
                'status'       => 'success',
                'title'        => '&#9993; Send RFQ Inquiry #' . htmlspecialchars($ref),
                'to_email'     => $to_email,
                'subject'      => "Request for Quotation (RFQ #{$ref}) - {$r['product_name']} - {$cfg['company_name']}",
                'body'         => implode("\n", $lines),
                'party_html'   => '<div><strong>RFQ:</strong> ' . htmlspecialchars($ref) . ' — ' . htmlspecialchars($r['product_name']) . '</div><div><strong>Qty:</strong> ' . number_format(floatval($r['qty_kg']), 2) . ' Kg</div>',
                'quick_emails' => $quick,
                'extra_post'   => array('type' => 'rfq', 'id' => $id),
            ));
            return;
        }

        $in = $this->db->get_where('erp_purchase_indents', array('id' => $id, 'company_id' => $cid))->row_array();
        if (empty($in)) { echo json_encode(array('status' => 'error', 'message' => 'Indent not found.')); return; }
        $ref = $in['indent_no'];
        $need = !empty($in['needed_by']) ? date('d-m-Y', strtotime($in['needed_by'])) : '';
        $lines = array(
            "Dear Sir,",
            "",
            "We have a material requirement against Purchase Indent #{$ref}. Kindly send us your best quotation:",
            "• Material / Wire : {$in['product_name']}" . (!empty($in['grade_name']) ? " (Grade: {$in['grade_name']})" : ""),
            "• Quantity        : " . number_format(floatval($in['req_qty']), 2) . " {$in['unit_name']}",
            ($need !== '' ? "• Required By     : {$need}" : ""),
            (!empty($in['remarks']) ? "• Specifications  : {$in['remarks']}" : ""),
            "",
            "Please share your lowest rate, delivery lead time, payment terms, and availability by return email.",
            "",
            "Warm Regards,",
            $cfg['company_name'],
        );
        echo json_encode(array(
            'status'       => 'success',
            'title'        => '&#9993; Send Purchase Indent / Inquiry #' . htmlspecialchars($ref),
            'to_email'     => '',
            'subject'      => "Purchase Inquiry / Indent #{$ref} - {$in['product_name']} - {$cfg['company_name']}",
            'body'         => implode("\n", array_filter($lines, function($v) { return $v !== ''; })),
            'party_html'   => '<div><strong>Indent:</strong> ' . htmlspecialchars($ref) . ' — ' . htmlspecialchars($in['product_name']) . '</div><div><strong>Qty:</strong> ' . number_format(floatval($in['req_qty']), 2) . ' ' . htmlspecialchars($in['unit_name']) . '</div>',
            'quick_emails' => $quick,
            'extra_post'   => array('type' => 'indent', 'id' => $id),
        ));
    }

    public function procurement_mail_send()
    {
        header('Content-Type: application/json');
        $type = trim((string)$this->input->post('type')) ?: 'indent';
        $id   = intval($this->input->post('id'));
        $to   = trim((string)$this->input->post('to_email'));
        $cc   = trim((string)$this->input->post('cc_email'));
        $sub  = trim((string)$this->input->post('subject'));
        $txt  = trim((string)$this->input->post('body'));

        $this->load->model('Erpmailmodel');
        $html = '<div style="font-family:Arial,sans-serif;font-size:13.5px;color:#1e293b;line-height:1.6;">' . nl2br(htmlspecialchars($txt)) . '</div>';
        $ref = ($type === 'rfq' ? 'RFQ-' : 'IND-') . $id;
        $res = $this->Erpmailmodel->send_mail($to, $sub, $html, array(
            'cc'         => $cc,
            'module_key' => 'send_indent',
            'ref_no'     => $ref,
        ));
        if (!empty($res['ok'])) {
            if ($type === 'indent' && $id > 0) {
                $this->db->where('id', $id)->where('status', 'Pending')->update('erp_purchase_indents', array('status' => 'RFQ Sent'));
            }
            $this->Erpmodulesmodel->log_audit('Procurement', 'MAIL_SENT', $ref, "Sent {$type} inquiry email to {$to}");
            echo json_encode(array('status' => 'success', 'message' => 'Inquiry email sent to ' . $to . '!'));
        } else {
            echo json_encode(array('status' => 'error', 'message' => $res['error'] ?? 'Failed to send email.'));
        }
    }

    public function jobwork_mail_preview($id = 0)
    {
        header('Content-Type: application/json');
        $cid = $this->Commercialmodel->cid();
        $jw = $this->db->get_where('erp_jobwork_challans', array('id' => intval($id), 'company_id' => $cid))->row_array();
        if (empty($jw)) { echo json_encode(array('status' => 'error', 'message' => 'Challan not found.')); return; }
        $this->load->model('Erpmailmodel');
        $cfg = $this->Erpmailmodel->get_settings();
        $to_email = '';
        if (!empty($jw['vendor_id'])) {
            $sr = $this->db->select('email')->get_where('supplier', array('id' => intval($jw['vendor_id'])))->row_array();
            $to_email = trim((string)($sr['email'] ?? ''));
        }
        $cno = $jw['challan_no'];
        $cdt = !empty($jw['challan_date']) ? date('d-m-Y', strtotime($jw['challan_date'])) : date('d-m-Y');
        $exp = !empty($jw['expected_return_date']) ? date('d-m-Y', strtotime($jw['expected_return_date'])) : '';
        $lines = array(
            "Dear Sir,",
            "",
            "Please find attached Job Work Challan (57F4 / ITC-04) #{$cno} dated {$cdt}:",
            "• Process         : {$jw['process_type']}",
            "• Material        : {$jw['material_desc']}" . (!empty($jw['grade_name']) ? " ({$jw['grade_name']})" : ""),
            "• Issued Qty      : " . number_format(floatval($jw['issued_qty_kg']), 2) . " Kg",
            "• Allowed Loss    : {$jw['allowed_loss_pct']}%",
            ($exp !== '' ? "• Expected Return : {$exp}" : ""),
            (!empty($jw['vehicle_no']) ? "• Vehicle No      : {$jw['vehicle_no']}" : ""),
            "",
            "Kindly process the material as per specification and return along with your Job Work bill referencing Challan #{$cno}.",
            "",
            "Warm Regards,",
            $cfg['company_name'],
        );
        $safe_cno = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$cno);
        echo json_encode(array(
            'status'       => 'success',
            'title'        => '&#9993; Email Job Work Challan #' . htmlspecialchars($cno),
            'to_email'     => $to_email,
            'subject'      => "Job Work Challan #{$cno} ({$jw['process_type']}) - {$cfg['company_name']}",
            'body'         => implode("\n", array_filter($lines, function($v) { return $v !== ''; })),
            'party_html'   => '<div><strong>Job Worker:</strong> ' . htmlspecialchars($jw['vendor_name']) . '</div><div><strong>Issued:</strong> ' . number_format(floatval($jw['issued_qty_kg']), 2) . ' Kg</div>',
            'pdf_url'      => base_url('index.php/Commercial/jobwork_print/' . intval($id)),
            'pdf_filename' => 'JobWork_' . $safe_cno . '.pdf',
            'extra_post'   => array('id' => intval($id)),
        ));
    }

    public function jobwork_mail_send()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $cid = $this->Commercialmodel->cid();
        $jw = $this->db->get_where('erp_jobwork_challans', array('id' => $id, 'company_id' => $cid))->row_array();
        if (empty($jw)) { echo json_encode(array('status' => 'error', 'message' => 'Challan not found.')); return; }
        $this->load->model('Erpmailmodel');
        $to  = trim((string)$this->input->post('to_email'));
        $cc  = trim((string)$this->input->post('cc_email'));
        $sub = trim((string)$this->input->post('subject'));
        $txt = trim((string)$this->input->post('body'));
        $b64 = trim((string)$this->input->post('pdf_base64'));
        $fn  = trim((string)$this->input->post('pdf_filename')) ?: ('JobWork_' . $id . '.pdf');

        $html = '<div style="font-family:Arial,sans-serif;font-size:13.5px;color:#1e293b;line-height:1.6;">' . nl2br(htmlspecialchars($txt)) . '</div>';
        $atts = array();
        if ($b64 !== '') {
            $bin = base64_decode($b64);
            if ($bin !== false && strlen($bin) > 200) $atts[] = array('filename' => $fn, 'content' => $bin, 'mime' => 'application/pdf');
        }
        $res = $this->Erpmailmodel->send_mail($to, $sub, $html, array(
            'cc'          => $cc,
            'module_key'  => 'send_jobwork',
            'ref_no'      => $jw['challan_no'],
            'attachments' => $atts,
        ));
        if (!empty($res['ok'])) {
            $this->Erpmodulesmodel->log_audit('JobWork', 'MAIL_SENT', $jw['challan_no'], "Emailed Job Work Challan {$jw['challan_no']} to {$to}");
            echo json_encode(array('status' => 'success', 'message' => 'Job Work Challan emailed to ' . $to . '!'));
        } else {
            echo json_encode(array('status' => 'error', 'message' => $res['error'] ?? 'Failed to send email.'));
        }
    }

    public function ageing_mail_preview($customer_id = 0)
    {
        header('Content-Type: application/json');
        $cust_id = intval($customer_id);
        $c = $this->db->get_where('customer', array('id' => $cust_id))->row_array();
        if (empty($c)) { echo json_encode(array('status' => 'error', 'message' => 'Customer not found.')); return; }
        $this->load->model('Erpmailmodel');
        $cfg = $this->Erpmailmodel->get_settings();
        $ar = $this->Commercialmodel->get_ar_ageing();
        $row = null;
        foreach ($ar as $r) {
            if (intval($r['customer_id']) === $cust_id) { $row = $r; break; }
        }
        $tot = $row ? number_format(floatval($row['total_billed']), 2) : '0.00';
        $ov  = $row ? number_format(floatval($row['overdue_amt']), 2) : '0.00';
        $to_email = trim((string)($c['email'] ?? $c['mail_id'] ?? $c['email_id'] ?? ''));

        $lines = array(
            "Dear Sir,",
            "",
            "This is a gentle payment reminder & outstanding statement summary from {$cfg['company_name']}:",
            "• Total Billed / Receivable : Rs. {$tot}",
            "• Overdue (>30 Days)        : Rs. {$ov}",
            ($row ? ("• Ageing Split              : 0-30d: Rs. " . number_format(floatval($row['b0_30']), 0) . " | 31-60d: Rs. " . number_format(floatval($row['b31_60']), 0) . " | 61-90d: Rs. " . number_format(floatval($row['b61_90']), 0) . " | 90+d: Rs. " . number_format(floatval($row['b90_plus']), 0)) : ""),
            "",
            "Kindly arrange the overdue payment at your earliest convenience and share the UTR / payment advice by return email.",
            "",
            "Warm Regards,",
            $cfg['company_name'],
        );
        echo json_encode(array(
            'status'     => 'success',
            'title'      => '&#9993; Payment Reminder — ' . htmlspecialchars($c['name']),
            'to_email'   => $to_email,
            'subject'    => "Payment Reminder & Outstanding Summary (Rs. {$tot}) - {$cfg['company_name']}",
            'body'       => implode("\n", array_filter($lines, function($v) { return $v !== ''; })),
            'party_html' => '<div><strong>Customer:</strong> ' . htmlspecialchars($c['name']) . '</div><div><strong>Total AR:</strong> ₹' . $tot . ' | <strong style="color:#dc2626;">Overdue:</strong> ₹' . $ov . '</div>',
            'extra_post' => array('customer_id' => $cust_id),
        ));
    }

    public function ageing_mail_send()
    {
        header('Content-Type: application/json');
        $cust_id = intval($this->input->post('customer_id'));
        $to  = trim((string)$this->input->post('to_email'));
        $cc  = trim((string)$this->input->post('cc_email'));
        $sub = trim((string)$this->input->post('subject'));
        $txt = trim((string)$this->input->post('body'));

        $this->load->model('Erpmailmodel');
        $html = '<div style="font-family:Arial,sans-serif;font-size:13.5px;color:#1e293b;line-height:1.6;">' . nl2br(htmlspecialchars($txt)) . '</div>';
        $res = $this->Erpmailmodel->send_mail($to, $sub, $html, array(
            'cc'         => $cc,
            'module_key' => 'send_payment_reminder',
            'ref_no'     => 'AR-CUST-' . $cust_id,
        ));
        if (!empty($res['ok'])) {
            $cid = $this->Commercialmodel->cid();
            $this->db->query("INSERT INTO erp_customer_credit (company_id, customer_id, last_reminder_date) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE last_reminder_date = VALUES(last_reminder_date)", array($cid, $cust_id, date('Y-m-d')));
            $this->Erpmodulesmodel->log_audit('CreditControl', 'REMINDER_MAIL', 'CUST-' . $cust_id, "Sent payment reminder email to {$to}");
            echo json_encode(array('status' => 'success', 'message' => 'Payment reminder emailed to ' . $to . '!'));
        } else {
            echo json_encode(array('status' => 'error', 'message' => $res['error'] ?? 'Failed to send email.'));
        }
    }

    /* ================= TALLY PRIME XML & GSTR-1 JSON EXPORT ================= */
    public function tally_export()
    {
        $this->ensure_spa('Commercial/tally_export');
        $from = trim((string)$this->input->get_post('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get_post('to_date')) ?: date('Y-m-d');

        $sales_cnt = 0; $sales_val = 0;
        if ($this->db->table_exists('dispatch')) {
            $sr = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(grandtotal2),0) AS val FROM dispatch WHERE DATE(entry_date) BETWEEN ? AND ? AND COALESCE(is_it_cancel,0)=0", array($from, $to))->row_array();
            $sales_cnt = intval($sr['cnt'] ?? 0);
            $sales_val = floatval($sr['val'] ?? 0);
        }
        $pur_cnt = 0; $pur_val = 0;
        if ($this->db->table_exists('product_invoice_entry')) {
            $pr = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(grandtotal),0) AS val FROM product_invoice_entry WHERE DATE(invoice_date) BETWEEN ? AND ? AND COALESCE(status,'')!='Delete'", array($from, $to))->row_array();
            $pur_cnt = intval($pr['cnt'] ?? 0);
            $pur_val = floatval($pr['val'] ?? 0);
        }
        $vch_cnt = 0;
        if ($this->db->table_exists('acc_vouchers')) {
            $vr = $this->db->query("SELECT COUNT(*) AS cnt FROM acc_vouchers WHERE DATE(`date`) BETWEEN ? AND ?", array($from, $to))->row_array();
            $vch_cnt = intval($vr['cnt'] ?? 0);
        }

        $this->load->view('commercial/tally_export', array(
            'from_date' => $from,
            'to_date'   => $to,
            'sales_cnt' => $sales_cnt,
            'sales_val' => $sales_val,
            'pur_cnt'   => $pur_cnt,
            'pur_val'   => $pur_val,
            'vch_cnt'   => $vch_cnt,
        ));
    }

    public function tally_download_xml()
    {
        $type = strtolower(trim((string)$this->input->get('type'))) ?: 'sales';
        $from = trim((string)$this->input->get('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get('to_date')) ?: date('Y-m-d');
        $cid  = $this->Commercialmodel->cid();
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        $comp_name = !empty($comp['full_name']) ? $comp['full_name'] : 'MetalCore Industries';

        $esc = function($s) { return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8'); };
        $xml = array();
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<ENVELOPE>';
        $xml[] = '  <HEADER><TALLYREQUEST>Import Data</TALLYREQUEST></HEADER>';
        $xml[] = '  <BODY><IMPORTDATA>';
        $xml[] = '    <REQUESTDESC><REPORTNAME>Vouchers</REPORTNAME><STATICVARIABLES><SVCURRENTCOMPANY>' . $esc($comp_name) . '</SVCURRENTCOMPANY></STATICVARIABLES></REQUESTDESC>';
        $xml[] = '    <REQUESTDATA>';

        if ($type === 'sales' && $this->db->table_exists('dispatch')) {
            $rows = $this->db->query("
                SELECT D.*, COALESCE(C.name, 'Customer') AS party_name
                FROM dispatch D
                LEFT JOIN customer C ON C.id = D.customer_id
                WHERE DATE(D.entry_date) BETWEEN ? AND ? AND COALESCE(D.is_it_cancel,0)=0
                ORDER BY D.entry_date ASC, D.dispatch_id ASC
            ", array($from, $to))->result_array();
            foreach ($rows as $r) {
                $dt = date('Ymd', strtotime($r['entry_date']));
                $vno = !empty($r['dispatch_no']) ? $r['dispatch_no'] : $r['dispatch_id'];
                $grand = round(floatval($r['grandtotal2'] ?? 0), 2);
                $cgst = round(floatval($r['cgst_val'] ?? 0), 2);
                $sgst = round(floatval($r['sgst_val'] ?? 0), 2);
                $igst = round(floatval($r['igst_val'] ?? 0), 2);
                $taxable = round(max(0, $grand - $cgst - $sgst - $igst), 2);
                $xml[] = '      <TALLYMESSAGE xmlns:UDF="TallyUDF">';
                $xml[] = '        <VOUCHER VCHTYPE="Sales" ACTION="Create">';
                $xml[] = '          <DATE>' . $dt . '</DATE>';
                $xml[] = '          <VOUCHERTYPENAME>Sales</VOUCHERTYPENAME>';
                $xml[] = '          <VOUCHERNUMBER>' . $esc($vno) . '</VOUCHERNUMBER>';
                $xml[] = '          <PARTYLEDGERNAME>' . $esc($r['party_name']) . '</PARTYLEDGERNAME>';
                $xml[] = '          <NARRATION>' . $esc('Wire Rope Sales Inv #' . $vno) . '</NARRATION>';
                $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>' . $esc($r['party_name']) . '</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $grand . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Sales Account</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $taxable . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($cgst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Output CGST</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $cgst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($sgst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Output SGST</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $sgst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($igst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Output IGST</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $igst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                $xml[] = '        </VOUCHER>';
                $xml[] = '      </TALLYMESSAGE>';
            }
        } elseif ($type === 'purchase' && $this->db->table_exists('product_invoice_entry')) {
            $rows = $this->db->query("
                SELECT I.*, COALESCE(S.name, 'Supplier') AS party_name
                FROM product_invoice_entry I
                LEFT JOIN supplier S ON S.id = I.supplier_id
                WHERE DATE(I.invoice_date) BETWEEN ? AND ? AND COALESCE(I.status,'')!='Delete'
                ORDER BY I.invoice_date ASC, I.product_invoice_entry_id ASC
            ", array($from, $to))->result_array();
            foreach ($rows as $r) {
                $dt = date('Ymd', strtotime($r['invoice_date']));
                $vno = !empty($r['invoice_no']) ? $r['invoice_no'] : $r['product_invoice_entry_id'];
                $grand = round(floatval($r['grandtotal'] ?? 0), 2);
                $cgst = round(floatval($r['cgst_total'] ?? 0), 2);
                $sgst = round(floatval($r['sgst_total'] ?? 0), 2);
                $igst = round(floatval($r['igst_total'] ?? 0), 2);
                $taxable = round(max(0, $grand - $cgst - $sgst - $igst), 2);
                $xml[] = '      <TALLYMESSAGE xmlns:UDF="TallyUDF">';
                $xml[] = '        <VOUCHER VCHTYPE="Purchase" ACTION="Create">';
                $xml[] = '          <DATE>' . $dt . '</DATE>';
                $xml[] = '          <VOUCHERTYPENAME>Purchase</VOUCHERTYPENAME>';
                $xml[] = '          <VOUCHERNUMBER>' . $esc($vno) . '</VOUCHERNUMBER>';
                $xml[] = '          <PARTYLEDGERNAME>' . $esc($r['party_name']) . '</PARTYLEDGERNAME>';
                $xml[] = '          <NARRATION>' . $esc('Purchase Bill #' . $vno) . '</NARRATION>';
                $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>' . $esc($r['party_name']) . '</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $grand . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Purchase Account</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $taxable . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($cgst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Input CGST</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $cgst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($sgst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Input SGST</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $sgst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                if ($igst > 0) $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>Input IGST</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $igst . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                $xml[] = '        </VOUCHER>';
                $xml[] = '      </TALLYMESSAGE>';
            }
        } elseif ($type === 'vouchers' && $this->db->table_exists('acc_vouchers') && $this->db->table_exists('acc_voucher_entries')) {
            $vs = $this->db->query("SELECT * FROM acc_vouchers WHERE DATE(`date`) BETWEEN ? AND ? ORDER BY `date` ASC, id ASC", array($from, $to))->result_array();
            foreach ($vs as $v) {
                $dt = date('Ymd', strtotime($v['date']));
                $ents = $this->db->query("
                    SELECT E.*, COALESCE(L.name, 'Ledger') AS ledger_name
                    FROM acc_voucher_entries E
                    LEFT JOIN acc_ledgers L ON L.id = E.ledger_id
                    WHERE E.voucher_id = ?
                ", array(intval($v['id'])))->result_array();
                $vtype = ucfirst(strtolower((string)($v['type'] ?? 'Journal')));
                $xml[] = '      <TALLYMESSAGE xmlns:UDF="TallyUDF">';
                $xml[] = '        <VOUCHER VCHTYPE="' . $esc($vtype) . '" ACTION="Create">';
                $xml[] = '          <DATE>' . $dt . '</DATE>';
                $xml[] = '          <VOUCHERTYPENAME>' . $esc($vtype) . '</VOUCHERTYPENAME>';
                $xml[] = '          <VOUCHERNUMBER>' . $esc($v['voucher_no'] ?? $v['id']) . '</VOUCHERNUMBER>';
                $xml[] = '          <NARRATION>' . $esc($v['narration'] ?? '') . '</NARRATION>';
                foreach ($ents as $e) {
                    $amt = round(floatval($e['amount'] ?? 0), 2);
                    $et  = strtolower(trim((string)($e['entry_type'] ?? '')));
                    if ($amt <= 0) continue;
                    if ($et === 'dr' || $et === 'debit') {
                        $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>' . $esc($e['ledger_name']) . '</LEDGERNAME><ISDEEMEDPOSITIVE>Yes</ISDEEMEDPOSITIVE><AMOUNT>-' . $amt . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                    } else {
                        $xml[] = '          <ALLLEDGERENTRIES.LIST><LEDGERNAME>' . $esc($e['ledger_name']) . '</LEDGERNAME><ISDEEMEDPOSITIVE>No</ISDEEMEDPOSITIVE><AMOUNT>' . $amt . '</AMOUNT></ALLLEDGERENTRIES.LIST>';
                    }
                }
                $xml[] = '        </VOUCHER>';
                $xml[] = '      </TALLYMESSAGE>';
            }
        }

        $xml[] = '    </REQUESTDATA>';
        $xml[] = '  </IMPORTDATA></BODY>';
        $xml[] = '</ENVELOPE>';

        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="TallyPrime_' . $type . '_' . $from . '_to_' . $to . '.xml"');
        echo implode("\n", $xml);
    }

    public function gstr1_download_json()
    {
        $from = trim((string)$this->input->get('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get('to_date')) ?: date('Y-m-d');
        $cid  = $this->Commercialmodel->cid();
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        $gstin = trim((string)($comp['gstno'] ?? ($comp['gst_no'] ?? '08EQPPS1250F1ZL')));
        $fp    = date('mY', strtotime($from));

        $b2b_map = array();
        if ($this->db->table_exists('dispatch')) {
            $rows = $this->db->query("
                SELECT D.*, COALESCE(C.gst_no, '') AS ctin
                FROM dispatch D
                LEFT JOIN customer C ON C.id = D.customer_id
                WHERE DATE(D.entry_date) BETWEEN ? AND ? AND COALESCE(D.is_it_cancel,0)=0
                ORDER BY D.entry_date ASC
            ", array($from, $to))->result_array();
            foreach ($rows as $r) {
                $ctin = strtoupper(trim((string)$r['ctin']));
                if (strlen($ctin) < 10) continue;
                $pos_code = preg_match('/^(\d{2})/', $ctin, $pm) ? $pm[1] : '08';
                $grand = round(floatval($r['grandtotal2'] ?? 0), 2);
                $cgst = round(floatval($r['cgst_val'] ?? 0), 2);
                $sgst = round(floatval($r['sgst_val'] ?? 0), 2);
                $igst = round(floatval($r['igst_val'] ?? 0), 2);
                $txval = round(max(0, $grand - $cgst - $sgst - $igst), 2);
                $rt = ($txval > 0) ? round((($cgst + $sgst + $igst) / $txval) * 100) : 18;
                $inv_obj = array(
                    'inum' => (string)($r['dispatch_no'] ?: $r['dispatch_id']),
                    'idt'  => date('d-m-Y', strtotime($r['entry_date'])),
                    'val'  => $grand,
                    'pos'  => $pos_code,
                    'rchrg'=> 'N',
                    'inv_typ' => 'R',
                    'itms' => array(array(
                        'num' => 1,
                        'itm_det' => array(
                            'txval' => $txval,
                            'rt'    => $rt,
                            'camt'  => $cgst,
                            'samt'  => $sgst,
                            'iamt'  => $igst,
                            'csamt' => 0,
                        ),
                    )),
                );
                if (!isset($b2b_map[$ctin])) $b2b_map[$ctin] = array('ctin' => $ctin, 'inv' => array());
                $b2b_map[$ctin]['inv'][] = $inv_obj;
            }
        }

        $payload = array(
            'gstin' => $gstin,
            'fp'    => $fp,
            'b2b'   => array_values($b2b_map),
        );
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="GSTR1_B2B_' . $fp . '.json"');
        echo json_encode($payload, JSON_PRETTY_PRINT);
    }
}
