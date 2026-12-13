<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Transport extends CI_Controller {

	function __construct()
	{
		parent::__construct();
		$this->load->model('Base');

		$user_email = $this->session->userdata('login_username');
		if (!$user_email) {
			redirect('welcome/');
		}
	}

	private function get_active_company_id()
	{
		$cid = intval($this->session->userdata('company_id'));
		return ($cid > 0) ? $cid : 1;
	}

	private function fetch_transports_with_vehicles($only_active = false)
	{
		$company_id = $this->get_active_company_id();
		$this->db->from('transport_master');
		$this->db->where('(company_id = ' . $company_id . ' OR company_id = 0)', null, false);
		if ($only_active) {
			$this->db->where('status', 'Active');
		}
		$this->db->order_by("FIELD(status, 'Active', 'Deactive')", '', false);
		$this->db->order_by('transporter_name', 'ASC');
		$rows = $this->db->get()->result_array();

		$vmap = array();
		if (!empty($rows)) {
			$ids = array();
			foreach ($rows as $r) {
				$ids[] = intval($r['id']);
			}
			$this->db->from('transport_vehicles');
			$this->db->where_in('transport_id', $ids);
			if ($only_active) {
				$this->db->where('status', 'Active');
			}
			$this->db->order_by("FIELD(status, 'Active', 'Deactive')", '', false);
			$this->db->order_by('id', 'ASC');
			$vrows = $this->db->get()->result_array();
			foreach ($vrows as $v) {
				$tid = intval($v['transport_id']);
				if (!isset($vmap[$tid])) $vmap[$tid] = array();
				$vmap[$tid][] = $v;
			}
		}

		foreach ($rows as &$r) {
			$tid = intval($r['id']);
			$r['vehicles'] = isset($vmap[$tid]) ? $vmap[$tid] : array();
		}
		unset($r);
		return $rows;
	}

	public function index()
	{
		$data['transports'] = $this->fetch_transports_with_vehicles(false);
		$this->load->view('transport/index', $data);
	}

	// AJAX: Full transport list with KPI counts for live table reload
	public function list_json()
	{
		header('Content-Type: application/json');
		$rows = $this->fetch_transports_with_vehicles(false);
		$active = 0;
		$deactive = 0;
		$veh_total = 0;
		foreach ($rows as $r) {
			if ($r['status'] === 'Active') $active++; else $deactive++;
			$veh_total += count($r['vehicles']);
		}
		echo json_encode(array(
			'status' => 'success',
			'transports' => $rows,
			'kpi' => array(
				'total' => count($rows),
				'active' => $active,
				'deactive' => $deactive,
				'vehicles' => $veh_total
			)
		));
	}

	// AJAX: Active transporters + their active vehicles (for Dispatch dropdown)
	public function list_active_json()
	{
		header('Content-Type: application/json');
		$rows = $this->fetch_transports_with_vehicles(true);
		echo json_encode(array('status' => 'success', 'transports' => $rows));
	}

	// AJAX: Single transporter + vehicles (for Edit or Dispatch selection)
	public function get_transport()
	{
		header('Content-Type: application/json');
		$id = intval($this->input->post('id') ?: $this->input->get('id'));
		$only_active_vehicles = (intval($this->input->post('active_only') ?: $this->input->get('active_only')) === 1);
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid transport ID'));
			return;
		}
		$row = $this->db->get_where('transport_master', array('id' => $id))->row_array();
		if (empty($row)) {
			echo json_encode(array('status' => 'error', 'message' => 'Transporter not found'));
			return;
		}
		$this->db->from('transport_vehicles')->where('transport_id', $id);
		if ($only_active_vehicles) {
			$this->db->where('status', 'Active');
		}
		$this->db->order_by("FIELD(status, 'Active', 'Deactive')", '', false)->order_by('id', 'ASC');
		$vehicles = $this->db->get()->result_array();

		echo json_encode(array(
			'status' => 'success',
			'transport' => $row,
			'vehicles' => $vehicles
		));
	}

	// AJAX: Save or Update Transporter + Registered Vehicles & Drivers
	public function save()
	{
		header('Content-Type: application/json');
		$id = intval($this->input->post('id'));
		$name = trim((string)$this->input->post('transporter_name'));
		if ($name === '') {
			echo json_encode(array('status' => 'error', 'message' => 'Transporter Name is required.'));
			return;
		}

		$company_id = $this->get_active_company_id();
		$user_id = (string)$this->session->userdata('login_emp_id');
		$now = date('Y-m-d H:i:s');

		// Duplicate check
		$this->db->where('LOWER(transporter_name)', strtolower($name));
		$this->db->where('(company_id = ' . $company_id . ' OR company_id = 0)', null, false);
		if ($id > 0) {
			$this->db->where('id !=', $id);
		}
		$dup = $this->db->get('transport_master')->row_array();
		if (!empty($dup)) {
			echo json_encode(array('status' => 'error', 'message' => 'A transporter with this name already exists.'));
			return;
		}

		$status = trim((string)$this->input->post('status'));
		if (!in_array($status, array('Active', 'Deactive'), true)) {
			$status = 'Active';
		}

		$payload = array(
			'company_id' => $company_id,
			'transporter_name' => $name,
			'contact_person' => trim((string)$this->input->post('contact_person')),
			'phone' => trim((string)$this->input->post('phone')),
			'gst_no' => strtoupper(trim((string)$this->input->post('gst_no'))),
			'address' => trim((string)$this->input->post('address')),
			'city' => trim((string)$this->input->post('city')),
			'state' => trim((string)$this->input->post('state')),
			'default_freight_type' => trim((string)$this->input->post('default_freight_type')) ?: 'To Pay',
			'remarks' => trim((string)$this->input->post('remarks')),
			'status' => $status
		);

		if ($id > 0) {
			$payload['update_by'] = $user_id;
			$payload['update_date'] = $now;
			$this->db->update('transport_master', $payload, array('id' => $id));
			$action = 'Updated';
		} else {
			$payload['save_by'] = $user_id;
			$payload['save_date'] = $now;
			$this->db->insert('transport_master', $payload);
			$id = intval($this->db->insert_id());
			$action = 'Saved';
		}

		// Sync registered vehicles & drivers
		$vehicles_raw = $this->input->post('vehicles_json');
		$vehicles_arr = is_string($vehicles_raw) ? json_decode($vehicles_raw, true) : null;
		if (is_array($vehicles_arr)) {
			$keep_ids = array();
			foreach ($vehicles_arr as $v) {
				$vno = strtoupper(trim(isset($v['vehicle_no']) ? $v['vehicle_no'] : ''));
				if ($vno === '') continue;
				$vid = isset($v['id']) ? intval($v['id']) : 0;
				$vstatus = (isset($v['status']) && $v['status'] === 'Deactive') ? 'Deactive' : 'Active';
				$vdata = array(
					'transport_id' => $id,
					'vehicle_no' => $vno,
					'vehicle_type' => trim(isset($v['vehicle_type']) ? $v['vehicle_type'] : ''),
					'driver_name' => trim(isset($v['driver_name']) ? $v['driver_name'] : ''),
					'driver_phone' => trim(isset($v['driver_phone']) ? $v['driver_phone'] : ''),
					'status' => $vstatus
				);
				if ($vid > 0) {
					$this->db->update('transport_vehicles', $vdata, array('id' => $vid, 'transport_id' => $id));
					$keep_ids[] = $vid;
				} else {
					$vdata['save_by'] = $user_id;
					$vdata['save_date'] = $now;
					$this->db->insert('transport_vehicles', $vdata);
					$keep_ids[] = intval($this->db->insert_id());
				}
			}
			// Remove vehicles deleted from the editor
			if (!empty($keep_ids)) {
				$this->db->where('transport_id', $id)->where_not_in('id', $keep_ids)->delete('transport_vehicles');
			} else {
				$this->db->where('transport_id', $id)->delete('transport_vehicles');
			}
		}

		$saved = $this->db->get_where('transport_master', array('id' => $id))->row_array();
		$saved_vehicles = $this->db->where('transport_id', $id)->order_by('id', 'ASC')->get('transport_vehicles')->result_array();

		echo json_encode(array(
			'status' => 'success',
			'action' => $action,
			'id' => $id,
			'transport' => $saved,
			'vehicles' => $saved_vehicles
		));
	}

	// AJAX: Toggle Active / Deactive status of a Transporter
	public function toggle_status()
	{
		header('Content-Type: application/json');
		$id = intval($this->input->post('id'));
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid ID'));
			return;
		}
		$row = $this->db->get_where('transport_master', array('id' => $id))->row_array();
		if (empty($row)) {
			echo json_encode(array('status' => 'error', 'message' => 'Not found'));
			return;
		}
		$new_status = ($row['status'] === 'Active') ? 'Deactive' : 'Active';
		$this->db->update('transport_master', array(
			'status' => $new_status,
			'update_by' => (string)$this->session->userdata('login_emp_id'),
			'update_date' => date('Y-m-d H:i:s')
		), array('id' => $id));

		echo json_encode(array('status' => 'success', 'new_status' => $new_status));
	}
}
