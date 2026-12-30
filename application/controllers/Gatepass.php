<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gatepass extends CI_Controller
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
        $this->load->model('Gatepassmodel');
    }

    public function nrgp_add()
    {
        $this->add('NRGP');
    }

    private function _get_logged_in_actor_label()
    {
        $sess_emp = trim((string)$this->session->userdata('login_emp_id'));
        if ($sess_emp !== '' && $this->db->table_exists('employee')) {
            $erow = $this->db->query(
                "SELECT TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS fn, emp_code
                 FROM employee WHERE emp_code = ? OR CAST(id AS CHAR) = ? LIMIT 1",
                array($sess_emp, $sess_emp)
            )->row_array();
            if (!empty($erow)) {
                $fn = trim((string)($erow['fn'] ?? ''));
                $ec = trim((string)($erow['emp_code'] ?? ''));
                if ($fn !== '') return $fn . ($ec !== '' ? (' (' . $ec . ')') : '');
                if ($ec !== '') return $ec;
            }
        }
        $nm = trim((string)$this->session->userdata('login_emp_name'));
        if ($nm === '') $nm = trim((string)$this->session->userdata('user_name'));
        if ($nm === '') $nm = $sess_emp ?: 'Owner';
        return $nm;
    }

    private function _sync_rgp_reminder($gp_id, $pass_no, $party_name, $exp_ret, $purpose = '', $status = 'Pending', $note = '')
    {
        if (!$this->db->table_exists('mom')) return;
        $gp_id = intval($gp_id);
        if ($gp_id <= 0) return;
        $cid   = intval($this->session->userdata('company_id')) ?: 1;
        $user  = $this->_get_logged_in_actor_label();
        $tag   = '[GP_ID:' . $gp_id . ']';
        $today = date('Y-m-d');

        $existing = $this->db->query(
            "SELECT mom_id FROM mom WHERE company_id = ? AND (review LIKE ? OR title LIKE ?) ORDER BY mom_id DESC LIMIT 1",
            array($cid, '%' . $tag . '%', 'RGP Return Due: ' . $pass_no . '%')
        )->row_array();

        $title = 'RGP Return Due: ' . $pass_no . ' — ' . $party_name . ($purpose !== '' ? (' (' . $purpose . ')') : '');
        $rev   = $tag . ' Returnable Gate Pass expected return follow-up' . ($note !== '' ? (' | ' . $note) : '');

        if ($status === 'Delete' || $status === 'Completed') {
            if (!empty($existing['mom_id'])) {
                $this->db->where('mom_id', intval($existing['mom_id']))->update('mom', array(
                    'current_status' => ($status === 'Delete') ? 'Cancelled' : 'Completed',
                    'status'         => ($status === 'Delete') ? 'Delete' : 'Completed',
                    'comp_date'      => ($status === 'Completed') ? $today : null,
                    'action_taken'   => ($status === 'Delete') ? 'Gate Pass Cancelled' : 'RGP Material Returned & Closed',
                    'update_by'      => $user,
                    'update_date'    => $today,
                ));
            }
            return;
        }

        if (empty($exp_ret) || $exp_ret === '0000-00-00') return;

        if (!empty($existing['mom_id'])) {
            $this->db->where('mom_id', intval($existing['mom_id']))->update('mom', array(
                'title'          => $title,
                'target_date'    => $exp_ret,
                'review'         => $rev,
                'action_taken'   => $note,
                'current_status' => 'Pending',
                'status'         => 'Pending',
                'comp_date'      => null,
                'update_by'      => $user,
                'update_date'    => $today,
            ));
        } else {
            $this->db->insert('mom', array(
                'company_id'     => $cid,
                'entry_type'     => 'Reminder',
                'title'          => $title,
                'department'     => 'Gate Pass / RGP',
                'entry_date'     => $today,
                'chair_person'   => $user,
                'participants'   => $party_name,
                'review'         => $rev,
                'current_status' => 'Pending',
                'action_taken'   => $note,
                'resp'           => $user,
                'target_date'    => $exp_ret,
                'reminder_time'  => '09:00',
                'status'         => 'Pending',
                'md_review'      => '',
                'priority'       => 1,
                'priority_label' => 'High',
                'save_by'        => $user,
                'save_date'      => $today,
                'update_by'      => $user,
                'update_date'    => $today,
            ));
        }
    }

    public function add($arg1 = '', $arg2 = '')
    {
        $default_type = 'RGP';
        $edit_id = 0;

        if (strtoupper((string)$arg1) === 'NRGP') {
            $default_type = 'NRGP';
        } elseif (strtolower((string)$arg1) === 'edit') {
            $edit_id = intval($arg2);
        } elseif (is_numeric($arg1) && intval($arg1) > 0) {
            $edit_id = intval($arg1);
        }

        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            $route = ($edit_id > 0) ? ('Gatepass/add/edit/' . $edit_id) : ($default_type === 'NRGP' ? 'Gatepass/nrgp_add' : 'Gatepass/add');
            redirect('Welcome/home?' . $route);
            return;
        }

        $gp = ($edit_id > 0) ? $this->Gatepassmodel->get_gate_pass_full($edit_id) : null;
        if (!empty($gp['header']['pass_type'])) {
            $default_type = $gp['header']['pass_type'];
        }

        $masters = $this->Gatepassmodel->get_dropdown_masters();
        $active_employees = $this->db->table_exists('employee')
            ? $this->db->query("SELECT id, emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS emp_name FROM employee WHERE status = 'Active' ORDER BY first_name ASC, last_name ASC")->result_array()
            : array();
        $units = $this->Base->get_all_unit();
        $departments = $this->Base->get_all_dept();
        $result = array(
            'gp'               => $gp,
            'default_type'     => $default_type,
            'suppliers'        => $masters['suppliers'],
            'customers'        => $masters['customers'],
            'machines'         => $masters['machines'],
            'products'         => $masters['products'],
            'active_employees'      => $active_employees,
            'default_authorized_by' => $this->_get_logged_in_actor_label(),
            'units'                 => $units,
            'departments'      => $departments,
            'next_rgp_no'      => $this->Gatepassmodel->generate_pass_no('RGP'),
            'next_nrgp_no'     => $this->Gatepassmodel->generate_pass_no('NRGP'),
        );
        $this->load->view('gatepass/entry', $result);
    }

    public function get_machine_breakdowns()
    {
        header('Content-Type: application/json');
        $mc_id = intval($this->input->get_post('mc_id'));
        $rows = $this->Gatepassmodel->get_machine_breakdowns($mc_id);
        echo json_encode(array('status' => 'success', 'rows' => $rows));
    }

    public function get_party_invoices()
    {
        header('Content-Type: application/json');
        $sid = intval($this->input->get_post('supplier_id'));
        $rows = $this->Gatepassmodel->get_party_invoices($sid);
        echo json_encode(array('status' => 'success', 'rows' => $rows));
    }

    public function save()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $pass_type = (strtoupper(trim((string)$this->input->post('pass_type'))) === 'NRGP') ? 'NRGP' : 'RGP';
        $pass_no   = trim((string)$this->input->post('pass_no'));
        if ($pass_no === '') {
            $pass_no = $this->Gatepassmodel->generate_pass_no($pass_type);
        }

        // Duplicate pass_no check
        $dup = $this->db->query("SELECT id FROM gate_pass WHERE pass_no = ? AND id != ? LIMIT 1", array($pass_no, $id))->row_array();
        if (!empty($dup)) {
            $pass_no = $this->Gatepassmodel->generate_pass_no($pass_type);
        }

        $pass_date = trim((string)$this->input->post('pass_date')) ?: date('Y-m-d');
        $out_time  = trim((string)$this->input->post('out_time')) ?: date('H:i');
        $exp_ret   = ($pass_type === 'RGP') ? (trim((string)$this->input->post('expected_return_date')) ?: null) : null;

        if ($pass_type === 'RGP' && (empty($exp_ret) || $exp_ret === '0000-00-00' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp_ret))) {
            echo json_encode(array('status' => 'error', 'message' => 'Expected Return Date (Approx Return Date) is mandatory for Returnable Gate Pass (RGP).'));
            return;
        }

        $party_type = trim((string)$this->input->post('party_type'));
        if (!in_array($party_type, array('Supplier', 'Customer', 'Vendor / Other'), true)) {
            $party_type = 'Supplier';
        }
        $supplier_id = ($party_type === 'Supplier') ? intval($this->input->post('supplier_id')) : 0;
        $customer_id = ($party_type === 'Customer') ? intval($this->input->post('customer_id')) : 0;
        $party_name  = trim((string)$this->input->post('party_name'));
        if ($party_name === '' && $supplier_id > 0) {
            $s = $this->db->get_where('supplier', array('id' => $supplier_id))->row_array();
            if (!empty($s)) $party_name = $s['name'];
        } elseif ($party_name === '' && $customer_id > 0) {
            $c = $this->db->get_where('customer', array('id' => $customer_id))->row_array();
            if (!empty($c)) $party_name = $c['name'];
        }
        if ($party_name === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Please select or enter Party / Vendor / Customer name.'));
            return;
        }

        // Machine & Breakdown linkage
        $is_mc = intval($this->input->post('is_machine_related')) === 1 ? 1 : 0;
        $machine_id   = $is_mc ? intval($this->input->post('machine_id')) : 0;
        $machine_name = '';
        if ($machine_id > 0) {
            $m = $this->db->select('name, machine_code')->get_where('machine_list', array('mc_id' => $machine_id))->row_array();
            if (!empty($m)) $machine_name = $m['name'] . ($m['machine_code'] ? (' (' . $m['machine_code'] . ')') : '');
        }
        $breakdown_id  = ($is_mc && $machine_id > 0) ? intval($this->input->post('breakdown_id')) : 0;
        $breakdown_ref = '';
        if ($breakdown_id > 0) {
            $bd = $this->db->select('maint_problem_id, break_down_date, active, problem')->get_where('maint_problem', array('maint_problem_id' => $breakdown_id))->row_array();
            if (!empty($bd)) {
                $breakdown_ref = 'BD #' . $bd['maint_problem_id'] . ' (' . $bd['break_down_date'] . ' • ' . $bd['active'] . ') — ' . substr((string)$bd['problem'], 0, 100);
            }
        }

        // Parse items
        $item_ids     = (array)$this->input->post('item_row_id');
        $prod_ids     = (array)$this->input->post('item_product_id');
        $sources      = (array)$this->input->post('item_source');
        $names        = (array)$this->input->post('item_name');
        $serials      = (array)$this->input->post('item_serial');
        $hsns         = (array)$this->input->post('item_hsn');
        $qtys         = (array)$this->input->post('item_qty');
        $units        = (array)$this->input->post('item_unit');
        $weights      = (array)$this->input->post('item_weight');
        $vals         = (array)$this->input->post('item_value');
        $faults       = (array)$this->input->post('item_fault');
        $works        = (array)$this->input->post('item_work');
        $parts_exp    = (array)$this->input->post('item_expected_part');
        $item_rems    = (array)$this->input->post('item_remarks');
        $deduct_flags = (array)$this->input->post('item_deduct_stock');

        $clean_items = array();
        $tot_qty = 0.0;
        $tot_val = 0.0;
        for ($i = 0; $i < count($names); $i++) {
            $nm = trim((string)$names[$i]);
            $q  = round(floatval(isset($qtys[$i]) ? $qtys[$i] : 0), 2);
            if ($nm === '' || $q <= 0) continue;
            $v  = round(floatval(isset($vals[$i]) ? $vals[$i] : 0), 2);
            $tot_qty += $q;
            $tot_val += $v;
            $clean_items[] = array(
                'row_id'               => intval(isset($item_ids[$i]) ? $item_ids[$i] : 0),
                'product_id'           => intval(isset($prod_ids[$i]) ? $prod_ids[$i] : 0),
                'item_source'          => trim((string)(isset($sources[$i]) ? $sources[$i] : 'Machine Part')) ?: 'Machine Part',
                'item_name'            => $nm,
                'part_serial_no'       => trim((string)(isset($serials[$i]) ? $serials[$i] : '')),
                'hsn_code'             => trim((string)(isset($hsns[$i]) ? $hsns[$i] : '')),
                'qty'                  => $q,
                'unit'                 => trim((string)(isset($units[$i]) ? $units[$i] : 'Nos')) ?: 'Nos',
                'weight_kg'            => round(floatval(isset($weights[$i]) ? $weights[$i] : 0), 2),
                'approx_value'         => $v,
                'fault_description'    => trim((string)(isset($faults[$i]) ? $faults[$i] : '')),
                'work_to_be_done'      => trim((string)(isset($works[$i]) ? $works[$i] : '')),
                'expected_part_change' => trim((string)(isset($parts_exp[$i]) ? $parts_exp[$i] : '')),
                'deduct_stock'         => ($pass_type === 'NRGP' && !empty($deduct_flags[$i]) && intval($deduct_flags[$i]) === 1) ? 1 : 0,
                'remarks'              => trim((string)(isset($item_rems[$i]) ? $item_rems[$i] : '')),
            );
        }
        if (empty($clean_items)) {
            echo json_encode(array('status' => 'error', 'message' => 'Please add at least one item with Name and Qty > 0.'));
            return;
        }

        $comp_id = intval($this->session->userdata('company_id')) ?: 1;
        $user    = (string)$this->session->userdata('login_emp_id');
        $now     = date('Y-m-d H:i:s');

        $hdr = array(
            'company_id'           => $comp_id,
            'pass_type'            => $pass_type,
            'pass_no'              => $pass_no,
            'pass_date'            => $pass_date,
            'out_time'             => $out_time,
            'expected_return_date' => $exp_ret,
            'party_type'           => $party_type,
            'supplier_id'          => $supplier_id,
            'customer_id'          => $customer_id,
            'party_name'           => $party_name,
            'party_address'        => trim((string)$this->input->post('party_address')),
            'party_gst'            => strtoupper(trim((string)$this->input->post('party_gst'))),
            'party_contact'        => trim((string)$this->input->post('party_contact')),
            'party_mobile'         => trim((string)$this->input->post('party_mobile')),
            'purpose_category'     => trim((string)$this->input->post('purpose_category')) ?: ($pass_type === 'RGP' ? 'Machine Repair / Overhaul' : 'Scrap / Waste Disposal'),
            'is_machine_related'   => $is_mc,
            'machine_id'           => $machine_id,
            'machine_name'         => $machine_name,
            'breakdown_id'         => $breakdown_id,
            'breakdown_ref'        => $breakdown_ref,
            'department'           => trim((string)$this->input->post('department')),
            'requested_by'         => trim((string)$this->input->post('requested_by')),
            'authorized_by'        => trim((string)$this->input->post('authorized_by')) ?: $this->_get_logged_in_actor_label(),
            'security_officer'     => trim((string)$this->input->post('security_officer')),
            'transport_mode'       => trim((string)$this->input->post('transport_mode')),
            'vehicle_no'           => strtoupper(trim((string)$this->input->post('vehicle_no'))),
            'driver_name'          => trim((string)$this->input->post('driver_name')),
            'driver_mobile'        => trim((string)$this->input->post('driver_mobile')),
            'lr_no'                => trim((string)$this->input->post('lr_no')),
            'eway_bill_no'         => trim((string)$this->input->post('eway_bill_no')),
            'total_items'          => count($clean_items),
            'total_qty'            => round($tot_qty, 2),
            'total_approx_value'   => round($tot_val, 2),
            'remarks'              => trim((string)$this->input->post('remarks')),
            'status'               => 'Active',
        );

        $this->db->trans_start();
        if ($id > 0) {
            $old_gp = $this->db->get_where('gate_pass', array('id' => $id))->row_array();
            $hdr['update_by']   = $user;
            $hdr['update_date'] = $now;
            if ($pass_type === 'NRGP') {
                $hdr['return_status'] = 'Not Applicable';
            } elseif (empty($old_gp) || $old_gp['return_status'] === 'Not Applicable') {
                $hdr['return_status'] = 'Out - Pending Return';
            }
            $this->db->where('id', $id)->update('gate_pass', $hdr);
            $gp_id = $id;

            // Update existing items in place to preserve gate_pass_returns foreign keys
            $existing_items = $this->db->get_where('gate_pass_items', array('gate_pass_id' => $gp_id))->result_array();
            $existing_map = array();
            foreach ($existing_items as $ei) $existing_map[intval($ei['id'])] = $ei;
            $kept_ids = array();

            foreach ($clean_items as $ci) {
                $rid = $ci['row_id'];
                $rec = array(
                    'gate_pass_id'         => $gp_id,
                    'product_id'           => $ci['product_id'],
                    'item_source'          => $ci['item_source'],
                    'item_name'            => $ci['item_name'],
                    'part_serial_no'       => $ci['part_serial_no'],
                    'hsn_code'             => $ci['hsn_code'],
                    'qty'                  => $ci['qty'],
                    'unit'                 => $ci['unit'],
                    'weight_kg'            => $ci['weight_kg'],
                    'approx_value'         => $ci['approx_value'],
                    'fault_description'    => $ci['fault_description'],
                    'work_to_be_done'      => $ci['work_to_be_done'],
                    'expected_part_change' => $ci['expected_part_change'],
                    'remarks'              => $ci['remarks'],
                );
                if ($rid > 0 && isset($existing_map[$rid])) {
                    $this->db->where('id', $rid)->update('gate_pass_items', $rec);
                    $kept_ids[] = $rid;
                } else {
                    $rec['returned_qty']   = 0.00;
                    $rec['stock_deducted'] = 0;
                    $this->db->insert('gate_pass_items', $rec);
                    $kept_ids[] = intval($this->db->insert_id());
                }
            }
            // Remove deleted items only if they have no return receipts
            foreach ($existing_map as $eid => $ei) {
                if (!in_array($eid, $kept_ids, true)) {
                    $has_ret = $this->db->query("SELECT id FROM gate_pass_returns WHERE gate_pass_item_id = ? LIMIT 1", array($eid))->num_rows() > 0;
                    if (!$has_ret) {
                        $this->db->where('id', $eid)->delete('gate_pass_items');
                    }
                }
            }
            if ($pass_type === 'RGP') {
                $this->Gatepassmodel->sync_return_totals($gp_id);
            }
        } else {
            $hdr['return_status']      = ($pass_type === 'RGP') ? 'Out - Pending Return' : 'Not Applicable';
            $hdr['total_returned_qty'] = 0.00;
            $hdr['save_by']            = $user;
            $hdr['save_date']          = $now;
            $this->db->insert('gate_pass', $hdr);
            $gp_id = intval($this->db->insert_id());

            $this->load->model('Storemodel');
            foreach ($clean_items as $ci) {
                $stock_ded = 0;
                if ($pass_type === 'NRGP' && $ci['deduct_stock'] === 1 && $ci['product_id'] > 0) {
                    $this->Storemodel->update_stock(
                        'SUB',
                        'NRGP ' . $pass_no . ' to ' . $party_name,
                        array($ci['product_id'], '', '', $ci['qty'], $ci['approx_value'], 0, 0)
                    );
                    $stock_ded = 1;
                }
                $this->db->insert('gate_pass_items', array(
                    'gate_pass_id'         => $gp_id,
                    'product_id'           => $ci['product_id'],
                    'item_source'          => $ci['item_source'],
                    'item_name'            => $ci['item_name'],
                    'part_serial_no'       => $ci['part_serial_no'],
                    'hsn_code'             => $ci['hsn_code'],
                    'qty'                  => $ci['qty'],
                    'unit'                 => $ci['unit'],
                    'weight_kg'            => $ci['weight_kg'],
                    'approx_value'         => $ci['approx_value'],
                    'returned_qty'         => 0.00,
                    'fault_description'    => $ci['fault_description'],
                    'work_to_be_done'      => $ci['work_to_be_done'],
                    'expected_part_change' => $ci['expected_part_change'],
                    'stock_deducted'       => $stock_ded,
                    'remarks'              => $ci['remarks'],
                ));
            }
        }
        $this->db->trans_complete();

        // Sync RGP expected return date to Reminders (mom) for Calendar, Notifications & Telegram
        if ($pass_type === 'RGP') {
            $this->_sync_rgp_reminder($gp_id, $pass_no, $party_name, $exp_ret, $hdr['purpose_category'], 'Pending');
        } else {
            $this->_sync_rgp_reminder($gp_id, $pass_no, $party_name, null, '', 'Delete');
        }

        $action_word = ($id > 0) ? 'updated' : 'created';
        echo json_encode(array(
            'status'  => 'success',
            'id'      => $gp_id,
            'pass_no' => $pass_no,
            'message' => $pass_type . ' Gate Pass ' . $pass_no . ' ' . $action_word . ' successfully!',
        ));
    }

    public function list_all()
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?Gatepass/list_all');
            return;
        }
        $filters = array(
            'pass_type'     => trim((string)$this->input->get_post('pass_type')),
            'return_status' => trim((string)$this->input->get_post('return_status')) ?: 'All',
            'party_type'    => trim((string)$this->input->get_post('party_type')) ?: 'All',
            'machine_id'    => intval($this->input->get_post('machine_id')),
            'from_date'     => trim((string)$this->input->get_post('from_date')),
            'to_date'       => trim((string)$this->input->get_post('to_date')),
            'q'             => trim((string)$this->input->get_post('q')),
        );
        $data = $this->Gatepassmodel->get_gate_pass_list($filters);
        $result['rows']    = $data['rows'];
        $result['summary'] = $data['summary'];
        $result['filters'] = $filters;

        if (isset($_REQUEST['search1'])) {
            $this->load->view('gatepass/show_table', $result);
        } else {
            $result['machines'] = $this->db->query("SELECT mc_id, name, machine_code FROM machine_list WHERE COALESCE(hide_status,0)=0 ORDER BY mc_id ASC")->result_array();
            $this->load->view('gatepass/show', $result);
        }
    }

    public function get_return_context()
    {
        header('Content-Type: application/json');
        $gp_id = intval($this->input->get_post('gate_pass_id'));
        $full = $this->Gatepassmodel->get_gate_pass_full($gp_id);
        if (empty($full)) {
            echo json_encode(array('status' => 'error', 'message' => 'Gate Pass not found.'));
            return;
        }
        $sid = intval($full['header']['supplier_id']);
        $invoices = $this->Gatepassmodel->get_party_invoices($sid);
        echo json_encode(array(
            'status'   => 'success',
            'header'   => $full['header'],
            'items'    => $full['items'],
            'returns'  => $full['returns'],
            'invoices' => $invoices,
        ));
    }

    public function receive_return_save()
    {
        header('Content-Type: application/json');
        $gp_id = intval($this->input->post('gate_pass_id'));
        $hdr = $this->db->get_where('gate_pass', array('id' => $gp_id))->row_array();
        if (empty($hdr) || $hdr['pass_type'] !== 'RGP') {
            echo json_encode(array('status' => 'error', 'message' => 'Valid RGP Gate Pass not found.'));
            return;
        }

        $return_date     = trim((string)$this->input->post('return_date')) ?: date('Y-m-d');
        $inward_gate_no  = trim((string)$this->input->post('inward_gate_no'));
        $vehicle_no      = strtoupper(trim((string)$this->input->post('vehicle_no')));
        $received_by     = trim((string)$this->input->post('received_by'));
        $return_cond     = trim((string)$this->input->post('return_condition')) ?: 'Repaired & Working OK';
        $actual_work     = trim((string)$this->input->post('actual_work_done'));
        $parts_changed   = trim((string)$this->input->post('parts_changed'));
        $billing_type    = (trim((string)$this->input->post('billing_type')) === 'With Repair Invoice') ? 'With Repair Invoice' : 'Direct / No Invoice';
        $no_inv_reason   = ($billing_type === 'Direct / No Invoice') ? (trim((string)$this->input->post('no_invoice_reason')) ?: 'Under Warranty / Guarantee') : '';
        $invoice_no      = ($billing_type === 'With Repair Invoice') ? trim((string)$this->input->post('invoice_no')) : '';
        $invoice_date    = ($billing_type === 'With Repair Invoice') ? (trim((string)$this->input->post('invoice_date')) ?: null) : null;
        $invoice_amt     = ($billing_type === 'With Repair Invoice') ? round(floatval($this->input->post('invoice_amount')), 2) : 0.00;
        $linked_inv_id   = ($billing_type === 'With Repair Invoice') ? intval($this->input->post('linked_invoice_id')) : 0;
        $remarks         = trim((string)$this->input->post('remarks'));
        $sync_bd         = intval($this->input->post('sync_to_breakdown')) === 1;

        if ($billing_type === 'With Repair Invoice') {
            if ($linked_inv_id > 0) {
                $inv_r = $this->db->select('product_invoice_entry_id, invoice_no, invoice_date, grandtotal')->get_where('product_invoice_entry', array('product_invoice_entry_id' => $linked_inv_id))->row_array();
                if (!empty($inv_r)) {
                    if ($invoice_no === '') $invoice_no = $inv_r['invoice_no'];
                    if (empty($invoice_date)) $invoice_date = $inv_r['invoice_date'];
                    if ($invoice_amt <= 0) $invoice_amt = floatval($inv_r['grandtotal']);
                }
            } elseif ($invoice_no !== '') {
                // Auto-match existing purchase invoice by invoice_no (and supplier_id if set)
                $q_inv = $this->db->select('product_invoice_entry_id, invoice_date, grandtotal')
                    ->where('status', 'Active')
                    ->where('invoice_no', $invoice_no);
                if (intval($hdr['supplier_id']) > 0) $q_inv->where('supplier_id', intval($hdr['supplier_id']));
                $inv_match = $q_inv->limit(1)->get('product_invoice_entry')->row_array();
                if (!empty($inv_match)) {
                    $linked_inv_id = intval($inv_match['product_invoice_entry_id']);
                    if (empty($invoice_date)) $invoice_date = $inv_match['invoice_date'];
                    if ($invoice_amt <= 0) $invoice_amt = floatval($inv_match['grandtotal']);
                }
            } else {
                echo json_encode(array('status' => 'error', 'message' => 'Please enter Invoice No. or select an existing Purchase Invoice (or choose Direct / No Invoice Return).'));
                return;
            }
        }

        $ret_item_ids = (array)$this->input->post('ret_item_id');
        $ret_qtys     = (array)$this->input->post('ret_item_qty');
        $user         = (string)$this->session->userdata('login_emp_id');
        $now          = date('Y-m-d H:i:s');

        $inserted = 0;
        $this->db->trans_start();
        for ($i = 0; $i < count($ret_item_ids); $i++) {
            $iid = intval($ret_item_ids[$i]);
            $rq  = round(floatval(isset($ret_qtys[$i]) ? $ret_qtys[$i] : 0), 2);
            if ($iid <= 0 || $rq <= 0) continue;

            $it = $this->db->get_where('gate_pass_items', array('id' => $iid, 'gate_pass_id' => $gp_id))->row_array();
            if (empty($it)) continue;
            $rem = max(0, round(floatval($it['qty']) - floatval($it['returned_qty']), 2));
            if ($rq > $rem + 0.01) $rq = $rem;
            if ($rq <= 0) continue;

            $this->db->insert('gate_pass_returns', array(
                'gate_pass_id'      => $gp_id,
                'gate_pass_item_id' => $iid,
                'return_date'       => $return_date,
                'inward_gate_no'    => $inward_gate_no,
                'returned_qty'      => $rq,
                'return_condition'  => $return_cond,
                'actual_work_done'  => $actual_work,
                'parts_changed'     => $parts_changed,
                'billing_type'      => $billing_type,
                'no_invoice_reason' => $no_inv_reason,
                'invoice_no'        => $invoice_no,
                'invoice_date'      => $invoice_date,
                'invoice_amount'    => $invoice_amt,
                'linked_invoice_id' => $linked_inv_id,
                'vehicle_no'        => $vehicle_no,
                'received_by'       => $received_by,
                'remarks'           => $remarks,
                'save_by'           => $user,
                'save_date'         => $now,
            ));
            $inserted++;
        }

        if ($inserted === 0) {
            $this->db->trans_complete();
            echo json_encode(array('status' => 'error', 'message' => 'Please enter Returned Qty > 0 for at least one pending item.'));
            return;
        }

        $this->Gatepassmodel->sync_return_totals($gp_id);

        // Optionally append repair & part-change log into linked Machine Breakdown record
        if ($sync_bd && intval($hdr['breakdown_id']) > 0) {
            $bd = $this->db->get_where('maint_problem', array('maint_problem_id' => intval($hdr['breakdown_id'])))->row_array();
            if (!empty($bd)) {
                $note = '[' . $hdr['pass_no'] . ' Return ' . $return_date . ': ' . $return_cond
                    . ($actual_work !== '' ? (' | Work: ' . $actual_work) : '')
                    . ($billing_type === 'With Repair Invoice' ? (' | Inv: ' . $invoice_no) : (' | ' . $no_inv_reason)) . ']';
                $new_act = trim(((string)$bd['action_taken'] !== '' ? ($bd['action_taken'] . ' ') : '') . $note);
                $upd_bd = array('action_taken' => $new_act);
                if ($parts_changed !== '') {
                    $upd_bd['part_change'] = trim(((string)$bd['part_change'] !== '' ? ($bd['part_change'] . ', ') : '') . $parts_changed);
                }
                $this->db->where('maint_problem_id', intval($hdr['breakdown_id']))->update('maint_problem', $upd_bd);
            }
        }
        $this->db->trans_complete();

        $updated = $this->db->get_where('gate_pass', array('id' => $gp_id))->row_array();
        if (!empty($updated) && $updated['return_status'] === 'Returned') {
            $this->_sync_rgp_reminder($gp_id, $updated['pass_no'], $updated['party_name'], $updated['expected_return_date'], $updated['purpose_category'], 'Completed');
        }
        $inv_msg = ($billing_type === 'With Repair Invoice')
            ? (' | Invoice: ' . $invoice_no . ($linked_inv_id > 0 ? ' (Linked to Purchase Invoice #' . $linked_inv_id . ')' : ' (Recorded)'))
            : (' | Direct Return (' . $no_inv_reason . ')');
        echo json_encode(array(
            'status'  => 'success',
            'message' => 'RGP Return recorded! Status: ' . $updated['return_status'] . $inv_msg,
        ));
    }

    public function delete_return_log()
    {
        header('Content-Type: application/json');
        $ret_id = intval($this->input->post('return_id'));
        $row = $this->db->get_where('gate_pass_returns', array('id' => $ret_id))->row_array();
        if (empty($row)) {
            echo json_encode(array('status' => 'error', 'message' => 'Return entry not found.'));
            return;
        }
        $gp_id = intval($row['gate_pass_id']);
        $this->db->where('id', $ret_id)->delete('gate_pass_returns');
        $this->Gatepassmodel->sync_return_totals($gp_id);
        echo json_encode(array('status' => 'success', 'message' => 'Return entry removed & RGP pending quantity updated.'));
    }

    public function cancel_pass()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $hdr = $this->db->get_where('gate_pass', array('id' => $id))->row_array();
        if (empty($hdr)) {
            echo json_encode(array('status' => 'error', 'message' => 'Gate Pass not found.'));
            return;
        }
        if ($hdr['status'] === 'Cancelled') {
            echo json_encode(array('status' => 'error', 'message' => 'Gate Pass is already cancelled.'));
            return;
        }
        $this->db->trans_start();
        // Reverse any NRGP store stock deduction
        $items = $this->db->get_where('gate_pass_items', array('gate_pass_id' => $id, 'stock_deducted' => 1))->result_array();
        if (!empty($items)) {
            $this->load->model('Storemodel');
            foreach ($items as $it) {
                if (intval($it['product_id']) > 0) {
                    $this->Storemodel->update_stock(
                        'ADD',
                        'NRGP Cancelled ' . $hdr['pass_no'],
                        array(intval($it['product_id']), '', '', floatval($it['qty']), floatval($it['approx_value']), 0, 0)
                    );
                    $this->db->where('id', intval($it['id']))->update('gate_pass_items', array('stock_deducted' => 0));
                }
            }
        }
        $this->db->where('id', $id)->update('gate_pass', array(
            'status'        => 'Cancelled',
            'return_status' => 'Cancelled',
            'update_by'     => (string)$this->session->userdata('login_emp_id'),
            'update_date'   => date('Y-m-d H:i:s'),
        ));
        $this->db->trans_complete();
        $this->_sync_rgp_reminder($id, $hdr['pass_no'], $hdr['party_name'], null, '', 'Delete');
        echo json_encode(array('status' => 'success', 'message' => 'Gate Pass ' . $hdr['pass_no'] . ' cancelled successfully.'));
    }

    // Update / Reschedule Next Expected Return Date (e.g. after calling party who promised Next Monday)
    public function update_return_date()
    {
        header('Content-Type: application/json');
        $gp_id    = intval($this->input->post('gate_pass_id'));
        $new_date = trim((string)$this->input->post('new_return_date'));
        $note     = trim((string)$this->input->post('followup_note'));

        if ($gp_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $new_date)) {
            echo json_encode(array('status' => 'error', 'message' => 'Please select a valid Next Return Date.'));
            return;
        }
        $hdr = $this->db->get_where('gate_pass', array('id' => $gp_id))->row_array();
        if (empty($hdr) || $hdr['pass_type'] !== 'RGP' || $hdr['status'] !== 'Active') {
            echo json_encode(array('status' => 'error', 'message' => 'Active Returnable Gate Pass (RGP) not found.'));
            return;
        }
        if (in_array($hdr['return_status'], array('Returned', 'Cancelled'), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'This RGP is already ' . $hdr['return_status'] . '.'));
            return;
        }

        $old_disp = (!empty($hdr['expected_return_date']) && $hdr['expected_return_date'] !== '0000-00-00')
            ? date('d-M-Y', strtotime($hdr['expected_return_date'])) : 'None';
        $new_disp = date('d-M-Y', strtotime($new_date));
        $log_entry = '[Follow-up ' . date('d-M') . ': Next Return ' . $old_disp . ' -> ' . $new_disp . ($note !== '' ? (' | ' . $note) : '') . ']';
        $new_rem = trim(((string)$hdr['remarks'] !== '' ? ($hdr['remarks'] . ' ') : '') . $log_entry);

        $this->db->where('id', $gp_id)->update('gate_pass', array(
            'expected_return_date' => $new_date,
            'remarks'              => $new_rem,
            'update_by'            => (string)$this->session->userdata('login_emp_id'),
            'update_date'          => date('Y-m-d H:i:s'),
        ));

        $this->_sync_rgp_reminder($gp_id, $hdr['pass_no'], $hdr['party_name'], $new_date, $hdr['purpose_category'], 'Pending', $note);

        echo json_encode(array(
            'status'  => 'success',
            'message' => 'Next Return Date updated to ' . $new_disp . '! Reminder, Calendar, Notification & Telegram alert synced.',
        ));
    }

    public function print_pass($id = '')
    {
        $gp_id = intval($id !== '' ? $id : $this->uri->segment(3));
        $full = $this->Gatepassmodel->get_gate_pass_full($gp_id);
        if (empty($full)) {
            show_error('Gate Pass not found.', 404);
            return;
        }
        // Strictly fetch active company from `company` table matching session company_id
        $comp_id = intval($this->session->userdata('company_id'));
        $comp = array();
        if ($comp_id > 0) {
            $comp = $this->db->get_where('company', array('company_id' => $comp_id))->row_array();
        }
        if (empty($comp)) {
            $comp = $this->db->order_by('prime_company', 'DESC')->order_by('company_id', 'ASC')->get_where('company', array('status' => 'Active'))->row_array();
        }
        $this->load->view('gatepass/print', array(
            'company' => !empty($comp) ? $comp : array(),
            'gp'      => $full['header'],
            'items'   => $full['items'],
            'returns' => $full['returns'],
        ));
    }

    public function mail_preview($id = 0)
    {
        header('Content-Type: application/json');
        $gp_id = intval($id);
        $full = $this->Gatepassmodel->get_gate_pass_full($gp_id);
        if (empty($full)) { echo json_encode(array('status' => 'error', 'message' => 'Gate Pass not found.')); return; }
        $this->load->model('Erpmailmodel');
        $cfg = $this->Erpmailmodel->get_settings();
        $h = $full['header'];
        $to_email = '';
        if (!empty($h['supplier_id'])) {
            $sr = $this->db->select('email')->get_where('supplier', array('id' => intval($h['supplier_id'])))->row_array();
            $to_email = trim((string)($sr['email'] ?? ''));
        } elseif (!empty($h['customer_id'])) {
            $cr = $this->db->select('email, mail_id, email_id')->get_where('customer', array('id' => intval($h['customer_id'])))->row_array();
            if (!empty($cr)) $to_email = trim((string)($cr['email'] ?? $cr['mail_id'] ?? $cr['email_id'] ?? ''));
        }
        $ptype = strtoupper((string)$h['pass_type']);
        $pno   = $h['pass_no'];
        $pdt   = !empty($h['pass_date']) ? date('d-m-Y', strtotime($h['pass_date'])) : date('d-m-Y');
        $exp   = !empty($h['expected_return_date']) ? date('d-m-Y', strtotime($h['expected_return_date'])) : '';
        $is_overdue = ($ptype === 'RGP' && !empty($h['expected_return_date']) && $h['expected_return_date'] < date('Y-m-d') && !in_array($h['return_status'], array('Returned', 'Cancelled'), true));

        $lines = array(
            "Dear Sir,",
            "",
            $is_overdue
                ? "This is a gentle reminder regarding our Returnable Gate Pass (RGP) #{$pno} dated {$pdt} (Expected Return Date: {$exp}), which is currently pending/overdue for return:"
                : "Please find attached our {$ptype} Gate Pass #{$pno} dated {$pdt} with the following material details:",
        );
        $idx = 1;
        foreach ($full['items'] as $it) {
            $lines[] = "{$idx}. {$it['item_name']} — Qty: " . number_format(floatval($it['qty']), 2) . " {$it['unit']}" . (!empty($it['work_to_be_done']) ? " ({$it['work_to_be_done']})" : "");
            $idx++;
        }
        if ($exp !== '' && $ptype === 'RGP') $lines[] = "• Expected Return Date: {$exp}";
        if (!empty($h['vehicle_no'])) $lines[] = "• Vehicle No: {$h['vehicle_no']}";
        $lines[] = "";
        $lines[] = ($ptype === 'RGP')
            ? "Kindly arrange repair/processing and return the material at the earliest referencing Gate Pass #{$pno}."
            : "Please acknowledge receipt of the above non-returnable material.";
        $lines[] = "";
        $lines[] = "Warm Regards,";
        $lines[] = $cfg['company_name'];

        $safe_pno = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)$pno);
        echo json_encode(array(
            'status'       => 'success',
            'title'        => '&#9993; Email ' . $ptype . ' Gate Pass #' . htmlspecialchars($pno),
            'to_email'     => $to_email,
            'subject'      => ($is_overdue ? "OVERDUE Return Reminder: " : "") . "{$ptype} Gate Pass #{$pno} ({$pdt}) - {$cfg['company_name']}",
            'body'         => implode("\n", $lines),
            'party_html'   => '<div><strong>Party:</strong> ' . htmlspecialchars($h['party_name']) . ' (' . htmlspecialchars($h['party_type']) . ')</div><div><strong>Type:</strong> ' . $ptype . ' • ' . htmlspecialchars($h['return_status']) . '</div>',
            'pdf_url'      => base_url('index.php/Gatepass/print_pass/' . $gp_id),
            'pdf_filename' => $ptype . '_' . $safe_pno . '.pdf',
            'extra_post'   => array('id' => $gp_id, 'pass_type' => $ptype),
        ));
    }

    public function mail_send()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $full = $this->Gatepassmodel->get_gate_pass_full($id);
        if (empty($full)) { echo json_encode(array('status' => 'error', 'message' => 'Gate Pass not found.')); return; }
        $this->load->model('Erpmailmodel');
        $this->load->model('Erpmodulesmodel');
        $to  = trim((string)$this->input->post('to_email'));
        $cc  = trim((string)$this->input->post('cc_email'));
        $sub = trim((string)$this->input->post('subject'));
        $txt = trim((string)$this->input->post('body'));
        $b64 = trim((string)$this->input->post('pdf_base64'));
        $fn  = trim((string)$this->input->post('pdf_filename')) ?: ('GatePass_' . $id . '.pdf');
        $ptype = strtoupper((string)$full['header']['pass_type']);

        $html = '<div style="font-family:Arial,sans-serif;font-size:13.5px;color:#1e293b;line-height:1.6;">' . nl2br(htmlspecialchars($txt)) . '</div>';
        $atts = array();
        if ($b64 !== '') {
            $bin = base64_decode($b64);
            if ($bin !== false && strlen($bin) > 200) $atts[] = array('filename' => $fn, 'content' => $bin, 'mime' => 'application/pdf');
        }
        $res = $this->Erpmailmodel->send_mail($to, $sub, $html, array(
            'cc'          => $cc,
            'module_key'  => ($ptype === 'NRGP') ? 'send_nrgp' : 'send_rgp',
            'ref_no'      => $full['header']['pass_no'],
            'attachments' => $atts,
        ));
        if (!empty($res['ok'])) {
            $this->Erpmodulesmodel->log_audit('GatePass', 'MAIL_SENT', $full['header']['pass_no'], "Emailed {$ptype} {$full['header']['pass_no']} to {$to}");
            echo json_encode(array('status' => 'success', 'message' => "{$ptype} Gate Pass emailed to {$to}" . (!empty($atts) ? ' with PDF attached!' : '!')));
        } else {
            echo json_encode(array('status' => 'error', 'message' => $res['error'] ?? 'Failed to send email.'));
        }
    }
}
