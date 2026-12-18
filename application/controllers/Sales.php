<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sales extends CI_Controller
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
        $this->load->model('Salesmodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /* ================= MODULE 1: COSTING & MARGIN ANALYSIS ================= */
    public function costing()
    {
        $this->ensure_spa('Sales/costing');
        $masters = $this->Salesmodel->get_masters();
        $data = array(
            'fg_products'   => $masters['fg_products'],
            'grades'        => $masters['grades'],
            'designs'       => $masters['designs'],
            'costings'      => $this->Salesmodel->get_costing_list(),
            'profitability' => $this->Salesmodel->get_order_profitability(),
            'next_no'       => $this->Salesmodel->next_doc_no('erp_product_costing', 'costing_no', 'CST'),
        );
        $this->load->view('sales/costing', $data);
    }

    public function get_bom_cost_ajax()
    {
        header('Content-Type: application/json');
        $pid = intval($this->input->get_post('product_id'));
        $did = intval($this->input->get_post('design_id'));
        $res = $this->Salesmodel->get_live_bom_cost($pid, $did);
        echo json_encode(array('status' => 'success', 'data' => $res));
    }

    public function costing_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Salesmodel->cid();
        $id  = intval($this->input->post('id'));

        $product_id   = intval($this->input->post('product_id'));
        $product_name = trim((string)$this->input->post('product_name'));
        if ($product_id > 0 && $product_name === '') {
            $p = $this->db->select('name')->get_where('product', array('product_id' => $product_id))->row_array();
            $product_name = $p['name'] ?? '';
        }
        if ($product_name === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Please select a Wire Rope / Strand product.'));
            return;
        }

        $rm_cost   = floatval($this->input->post('rm_cost_per_kg'));
        $scrap_pct = floatval($this->input->post('scrap_loss_pct'));
        $scrap_cost = round($rm_cost * ($scrap_pct / 100.0), 2);
        $kwh_kg    = floatval($this->input->post('power_kwh_per_kg'));
        $kwh_rate  = floatval($this->input->post('power_rate_kwh'));
        $pwr_cost  = round($kwh_kg * $kwh_rate, 2);
        $labour    = floatval($this->input->post('labour_cost_per_kg'));
        $packing   = floatval($this->input->post('packing_reel_per_kg'));
        $overhead  = floatval($this->input->post('overhead_per_kg'));
        $total_mfg = round($rm_cost + $scrap_cost + $pwr_cost + $labour + $packing + $overhead, 2);
        $margin    = floatval($this->input->post('margin_pct'));
        $suggested = round($total_mfg * (1 + ($margin / 100.0)), 2);
        $actual    = floatval($this->input->post('actual_sale_rate')) ?: $suggested;

        $costing_no = trim((string)$this->input->post('costing_no')) ?: $this->Salesmodel->next_doc_no('erp_product_costing', 'costing_no', 'CST');

        $row = array(
            'company_id'            => $cid,
            'costing_no'            => $costing_no,
            'costing_date'          => trim((string)$this->input->post('costing_date')) ?: date('Y-m-d'),
            'product_id'            => $product_id,
            'product_name'          => $product_name,
            'design_id'             => intval($this->input->post('design_id')),
            'grade_name'            => trim((string)$this->input->post('grade_name')),
            'construction'          => trim((string)$this->input->post('construction')),
            'rm_cost_per_kg'        => $rm_cost,
            'scrap_loss_pct'        => $scrap_pct,
            'scrap_cost_per_kg'     => $scrap_cost,
            'power_kwh_per_kg'      => $kwh_kg,
            'power_rate_kwh'        => $kwh_rate,
            'power_cost_per_kg'     => $pwr_cost,
            'labour_cost_per_kg'    => $labour,
            'packing_reel_per_kg'   => $packing,
            'overhead_per_kg'       => $overhead,
            'total_mfg_cost_per_kg' => $total_mfg,
            'margin_pct'            => $margin,
            'suggested_sale_rate'   => $suggested,
            'actual_sale_rate'      => $actual,
            'remarks'               => trim((string)$this->input->post('remarks')),
            'created_by'            => (string)($this->session->userdata('login_username') ?: 'Admin'),
        );

        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_product_costing', $row);
            $this->Erpmodulesmodel->log_audit('Costing', 'UPDATE', $costing_no, "Updated costing for $product_name (Mfg Rs.$total_mfg/Kg)");
        } else {
            $this->db->insert('erp_product_costing', $row);
            $id = intval($this->db->insert_id());
            $this->Erpmodulesmodel->log_audit('Costing', 'CREATE', $costing_no, "Saved costing for $product_name (Mfg Rs.$total_mfg/Kg, Suggested Rs.$suggested/Kg)");
        }
        echo json_encode(array('status' => 'success', 'id' => $id, 'costing_no' => $costing_no, 'total_mfg' => $total_mfg, 'suggested' => $suggested));
    }

    public function costing_delete()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $this->Salesmodel->cid())->delete('erp_product_costing');
            $this->Erpmodulesmodel->log_audit('Costing', 'DELETE', '#' . $id, 'Deleted costing sheet #' . $id);
        }
        echo json_encode(array('status' => 'success'));
    }

    /* ================= MODULE 2: SALES ENQUIRY & QUOTATION CRM ================= */
    public function quotation_add($edit_id = 0)
    {
        $edit_id = intval($edit_id);
        $this->ensure_spa($edit_id > 0 ? ('Sales/quotation_add/' . $edit_id) : 'Sales/quotation_add');
        $masters = $this->Salesmodel->get_masters();
        $quote = ($edit_id > 0) ? $this->Salesmodel->get_quotation_full($edit_id) : null;
        $data = array(
            'quote'       => $quote,
            'fg_products' => $masters['fg_products'],
            'grades'      => $masters['grades'],
            'customers'   => $masters['customers'],
            'next_no'     => $this->Salesmodel->next_doc_no('erp_quotations', 'quote_no', 'QTN'),
        );
        $this->load->view('sales/quotation_add', $data);
    }

    public function quotation_list()
    {
        $this->ensure_spa('Sales/quotation_list');
        $status = trim((string)$this->input->get_post('status'));
        $rows = $this->Salesmodel->get_quotations($status);
        $items_map = array();
        if (!empty($rows)) {
            $qids = array_map(function($r) { return intval($r['id']); }, $rows);
            $all_its = $this->db->query("SELECT * FROM erp_quotation_items WHERE quotation_id IN (" . implode(',', $qids) . ") ORDER BY id ASC")->result_array();
            foreach ($all_its as $it) {
                $items_map[intval($it['quotation_id'])][] = $it;
            }
        }
        $kpi = array('total' => 0, 'open_val' => 0.0, 'won_val' => 0.0, 'won_cnt' => 0, 'followup_due' => 0);
        $today = date('Y-m-d');
        foreach ($rows as $r) {
            $kpi['total']++;
            $gt = floatval($r['grand_total']);
            if ($r['status'] === 'Won') { $kpi['won_val'] += $gt; $kpi['won_cnt']++; }
            elseif (!in_array($r['status'], array('Lost', 'Cancelled'), true)) { $kpi['open_val'] += $gt; }
            if (!empty($r['followup_date']) && $r['followup_date'] <= $today && !in_array($r['status'], array('Won', 'Lost', 'Cancelled'), true)) {
                $kpi['followup_due']++;
            }
        }
        $this->load->view('sales/quotation_list', array('rows' => $rows, 'items_map' => $items_map, 'kpi' => $kpi, 'filter_status' => $status));
    }

    public function get_customer_rates_ajax()
    {
        header('Content-Type: application/json');
        $cust_id = intval($this->input->get_post('customer_id'));
        $rows = $this->Salesmodel->get_customer_assigned_rates($cust_id);
        echo json_encode(array('status' => 'success', 'rates' => $rows));
    }

    public function quotation_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Salesmodel->cid();
        $id  = intval($this->input->post('id'));

        $cust_id   = intval($this->input->post('customer_id'));
        $cust_name = trim((string)$this->input->post('customer_name'));
        $cust_gst  = trim((string)$this->input->post('customer_gst'));
        if ($cust_id > 0 && $cust_name === '') {
            $c = $this->db->select('name, gst_no')->get_where('customer', array('id' => $cust_id))->row_array();
            $cust_name = $c['name'] ?? '';
            if ($cust_gst === '') $cust_gst = $c['gst_no'] ?? '';
        }
        if ($cust_name === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Customer / Lead Name is required.'));
            return;
        }

        $pids   = (array)$this->input->post('item_product_id');
        $pnames = (array)$this->input->post('item_product_name');
        $grades = (array)$this->input->post('item_grade');
        $consts = (array)$this->input->post('item_construction');
        $qtys   = (array)$this->input->post('item_qty');
        $costs  = (array)$this->input->post('item_cost');
        $rates  = (array)$this->input->post('item_rate');
        $notes  = (array)$this->input->post('item_notes');

        $items = array();
        $subtotal = 0.0;
        foreach ($pnames as $i => $pn) {
            $pn = trim((string)$pn);
            $pid = intval($pids[$i] ?? 0);
            if ($pn === '' && $pid > 0) {
                $p = $this->db->select('name')->get_where('product', array('product_id' => $pid))->row_array();
                $pn = $p['name'] ?? '';
            }
            $q = floatval($qtys[$i] ?? 0);
            $r = floatval($rates[$i] ?? 0);
            if ($pn === '' || $q <= 0) continue;
            $c = floatval($costs[$i] ?? 0);
            $lt = round($q * $r, 2);
            $m  = ($r > 0 && $c > 0) ? round((($r - $c) / $r) * 100, 1) : 0.0;
            $subtotal += $lt;
            $items[] = array(
                'product_id'   => $pid,
                'product_name' => $pn,
                'grade_name'   => trim((string)($grades[$i] ?? '')),
                'construction' => trim((string)($consts[$i] ?? '')),
                'qty_kg'       => $q,
                'cost_per_kg'  => $c,
                'rate_per_kg'  => $r,
                'line_total'   => $lt,
                'margin_pct'   => $m,
                'item_notes'   => trim((string)($notes[$i] ?? '')),
            );
        }

        if (empty($items)) {
            echo json_encode(array('status' => 'error', 'message' => 'Add at least 1 product line with Qty > 0.'));
            return;
        }

        $gst_pct = floatval($this->input->post('gst_pct'));
        if ($gst_pct < 0) $gst_pct = 18.0;
        $gst_amt = round($subtotal * ($gst_pct / 100.0), 2);
        $grand   = round($subtotal + $gst_amt, 2);
        $qno     = trim((string)$this->input->post('quote_no')) ?: $this->Salesmodel->next_doc_no('erp_quotations', 'quote_no', 'QTN');

        $hdr = array(
            'company_id'     => $cid,
            'quote_no'       => $qno,
            'quote_date'     => trim((string)$this->input->post('quote_date')) ?: date('Y-m-d'),
            'valid_until'    => trim((string)$this->input->post('valid_until')) ?: date('Y-m-d', strtotime('+15 days')),
            'customer_id'    => $cust_id,
            'customer_name'  => $cust_name,
            'customer_gst'   => $cust_gst,
            'contact_person' => trim((string)$this->input->post('contact_person')),
            'contact_phone'  => trim((string)$this->input->post('contact_phone')),
            'enquiry_ref'    => trim((string)$this->input->post('enquiry_ref')),
            'payment_terms'  => trim((string)$this->input->post('payment_terms')) ?: '30 Days Credit',
            'delivery_terms' => trim((string)$this->input->post('delivery_terms')) ?: 'Ex-Works Factory',
            'freight_terms'  => trim((string)$this->input->post('freight_terms')) ?: 'Extra as actual',
            'subtotal'       => round($subtotal, 2),
            'gst_pct'        => $gst_pct,
            'gst_amount'     => $gst_amt,
            'grand_total'    => $grand,
            'status'         => trim((string)$this->input->post('status')) ?: 'Sent',
            'followup_date'  => trim((string)$this->input->post('followup_date')) ?: null,
            'remarks'        => trim((string)$this->input->post('remarks')),
            'created_by'     => (string)($this->session->userdata('login_username') ?: 'Admin'),
        );

        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_quotations', $hdr);
            $this->db->where('quotation_id', $id)->delete('erp_quotation_items');
        } else {
            $this->db->insert('erp_quotations', $hdr);
            $id = intval($this->db->insert_id());
        }
        foreach ($items as &$it) {
            $it['quotation_id'] = $id;
            $this->db->insert('erp_quotation_items', $it);
        }

        // Two-way sync back to Customer Master (customer_rate) if enabled
        $synced_cnt = 0;
        if ($cust_id > 0 && intval($this->input->post('sync_to_customer_master')) === 1) {
            $synced_cnt = $this->Salesmodel->sync_customer_rates_from_quote($cust_id, $items);
        }

        // If this Quotation was ALREADY converted to Customer Order Schedule(s), sync updated Grade / Rate / Qty / Notes!
        $sch_synced = 0;
        if ($id > 0 && $this->db->table_exists('customer_schedule_details')) {
            $qrow = $this->db->select('converted_schedule_ids')->get_where('erp_quotations', array('id' => $id))->row_array();
            $sids_raw = trim((string)($qrow['converted_schedule_ids'] ?? ''));
            if ($sids_raw !== '') {
                $sids = array_filter(array_map('intval', explode(',', $sids_raw)));
                foreach ($sids as $sid) {
                    $this->db->where('schedule_id', $sid)->update('customer_schedule', array(
                        'total_amt'   => (string)round($subtotal, 2),
                        'update_by'   => (string)($this->session->userdata('login_emp_id') ?: '1'),
                        'update_date' => date('Y-m-d H:i:s'),
                    ));
                    foreach ($items as $it) {
                        $pid = intval($it['product_id']);
                        if ($pid <= 0) continue;
                        $gid = 0;
                        if (!empty($it['grade_name']) && $this->db->table_exists('product_grade')) {
                            $gr = $this->db->query("SELECT id FROM product_grade WHERE name = ? LIMIT 1", array($it['grade_name']))->row_array();
                            $gid = intval($gr['id'] ?? 0);
                        }
                        $upd_det = array(
                            'rate'        => (string)floatval($it['rate_per_kg']),
                            'order_qty'   => (string)floatval($it['qty_kg']),
                            'amt'         => (string)round(floatval($it['line_total']), 2),
                            'proremarks'  => trim((string)($it['item_notes'] ?? '')),
                            'update_date' => date('Y-m-d'),
                        );
                        if ($gid > 0) {
                            $upd_det['product_grade'] = (string)$gid;
                        } elseif (!empty($it['grade_name'])) {
                            $upd_det['product_grade'] = (string)$it['grade_name'];
                        }
                        $this->db->where('schedule_id', $sid)->where('product_id', $pid)->update('customer_schedule_details', $upd_det);
                        if ($this->db->affected_rows() > 0) $sch_synced++;
                    }
                }
            }
        }

        $this->Erpmodulesmodel->log_audit('Quotation', ($this->input->post('id') ? 'UPDATE' : 'CREATE'), $qno, "Quotation $qno for $cust_name (Rs.$grand" . ($synced_cnt > 0 ? ", synced $synced_cnt rate(s) to Customer Master" : "") . ($sch_synced > 0 ? ", synced $sch_synced item(s) to Order Schedule" : "") . ")");
        echo json_encode(array('status' => 'success', 'id' => $id, 'quote_no' => $qno, 'synced_rates' => $synced_cnt, 'synced_schedule' => $sch_synced));
    }

    public function quotation_status()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $st = trim((string)$this->input->post('status'));
        if ($id > 0 && in_array($st, array('Draft', 'Sent', 'Negotiation', 'Won', 'Lost', 'Cancelled'), true)) {
            $this->db->where('id', $id)->where('company_id', $this->Salesmodel->cid())->update('erp_quotations', array('status' => $st));
            $this->Erpmodulesmodel->log_audit('Quotation', 'STATUS', '#' . $id, "Changed quotation #$id status to $st");
        }
        echo json_encode(array('status' => 'success'));
    }

    /**
     * 1-Click Convert Quotation -> Customer Order Schedule (customer_schedule + customer_schedule_details)
     * Also syncs agreed product rates & invoice names into customer_rate!
     */
    public function quotation_convert_order()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $po_no = trim((string)$this->input->post('customer_po_no'));
        $due   = trim((string)$this->input->post('due_date')) ?: date('Y-m-d', strtotime('+10 days'));

        $q = $this->Salesmodel->get_quotation_full($id);
        if (empty($q)) {
            echo json_encode(array('status' => 'error', 'message' => 'Quotation not found.'));
            return;
        }
        $hdr = $q['header'];
        $cust_id = intval($hdr['customer_id']);
        if ($cust_id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Please link an active ERP Customer to this quotation before converting to Order Schedule.'));
            return;
        }

        // Sync agreed rates & customer invoice names into Customer Master first
        $this->Salesmodel->sync_customer_rates_from_quote($cust_id, $q['items']);

        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $user = (string)($this->session->userdata('login_emp_id') ?: '1');
        $po_val = ($po_no !== '') ? substr($po_no, 0, 20) : substr($hdr['quote_no'], 0, 20);

        $sch_id = 0;
        if ($this->db->table_exists('customer_schedule') && $this->db->table_exists('customer_schedule_details')) {
            $this->db->insert('customer_schedule', array(
                'schedule_save_date' => $today,
                'customer_id'        => $cust_id,
                'customer_po'        => $po_val,
                'actual_month'       => date('Y-m'),
                'customer_po_date'   => $today,
                'type_of_bill'       => 'Tax Invoice',
                'discount_offer'     => '0',
                'remarks'            => 'Converted from Quotation ' . $hdr['quote_no'],
                'stage'              => 0,
                'sch_edit'           => 0,
                'total_amt'          => (string)round(floatval($hdr['subtotal']), 2),
                'status'             => 'Active',
                'plan_remarks'       => '',
                'save_by'            => $user,
                'save_date'          => $now,
                'update_by'          => $user,
                'update_date'        => $now,
                'supply'             => 0,
                'priority'           => 'Normal',
            ));
            $sch_id = intval($this->db->insert_id());

            foreach ($q['items'] as $it) {
                $gid = 0;
                if (!empty($it['grade_name']) && $this->db->table_exists('product_grade')) {
                    $gr = $this->db->query("SELECT id FROM product_grade WHERE name = ? LIMIT 1", array($it['grade_name']))->row_array();
                    $gid = intval($gr['id'] ?? 0);
                }
                $this->db->insert('customer_schedule_details', array(
                    'schedule_id'   => $sch_id,
                    'customer_id'   => $cust_id,
                    'product_id'    => intval($it['product_id']),
                    'product_grade' => (string)($gid > 0 ? $gid : $it['grade_name']),
                    'rate'          => (string)floatval($it['rate_per_kg']),
                    'forecast_qty'  => (string)floatval($it['qty_kg']),
                    'order_qty'     => (string)floatval($it['qty_kg']),
                    'unit'          => 'Kgs',
                    'amt'           => (string)round(floatval($it['line_total']), 2),
                    'from_date'     => $today,
                    'to_date'       => $due,
                    'send_qty'      => '0',
                    'send_amt'      => '0',
                    'stage'         => 0,
                    'oil'           => 'Dry',
                    'proremarks'    => trim((string)($it['item_notes'] ?? '')),
                    'plan_remarks'  => '',
                    'save_by'       => $user,
                    'save_date'     => $today,
                    'update_by'     => $user,
                    'update_date'   => $today,
                    'priority'      => 'Normal',
                    'packing_type'  => 'Wooden Reel',
                ));
            }
        }

        $this->db->where('id', $id)->update('erp_quotations', array(
            'status'                 => 'Won',
            'converted_schedule_ids' => (string)$sch_id,
        ));
        $this->Erpmodulesmodel->log_audit('Quotation', 'CONVERT_ORDER', $hdr['quote_no'], "Converted Quotation {$hdr['quote_no']} -> Customer Order Schedule #$sch_id (PO: $po_val) + synced Customer Master rates");
        echo json_encode(array('status' => 'success', 'schedule_id' => $sch_id, 'message' => "Converted to Customer Order Schedule #$sch_id & synced rates to Customer Master!"));
    }

    public function quotation_print($id = 0)
    {
        $q = $this->Salesmodel->get_quotation_full(intval($id));
        if (empty($q)) { show_404(); return; }
        $cid = $this->Salesmodel->cid();
        $company = $this->db->query("SELECT * FROM company WHERE company_id = ? LIMIT 1", array($cid))->row_array();
        $customer = array();
        if (!empty($q['header']['customer_id'])) {
            $customer = $this->db->get_where('customer', array('id' => intval($q['header']['customer_id'])))->row_array() ?: array();
        }
        // Attach HSN code from product master for each item
        foreach ($q['items'] as &$it) {
            $it['hsn_code'] = '7312';
            if (!empty($it['product_id'])) {
                $pr = $this->db->select('hsn_code')->get_where('product', array('product_id' => intval($it['product_id'])))->row_array();
                if (!empty($pr['hsn_code'])) $it['hsn_code'] = $pr['hsn_code'];
            }
        }
        unset($it);
        $this->load->view('sales/quotation_print', array('q' => $q, 'company' => $company ?: array(), 'customer' => $customer));
    }
}
