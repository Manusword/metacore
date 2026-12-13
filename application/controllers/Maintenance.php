<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Maintenance extends CI_Controller {

	function __construct() 
	{
        parent::__construct();
		$this->load->model('Base');
		
		$user_email=$this->session->userdata('login_username');
		if(!$user_email>0){redirect('welcome/');}
	}//function close

	public function index()
	{
		redirect("welcome/");
	}//function close



		/*
	//update all breakdown list with its complte time
	public function get_breakdown_time_for_all()
	{
		$where = " active='Completed' ";
		$res = $this->Mymodel->select_where('maint_problem',$where);
		if(!empty($res))
		{
			foreach($res as $r)
			{
				if(!empty($r['comp_time']) and $r['comp_time']!='00:00:00')
				{
					$maint_it = $r['maint_problem_id'];
					
					$break_down_date = $r['break_down_date'];
					$break_down_time = $r['break_down_time'];

					$comp_date = $r['comp_date'];
					$comp_time2 = $this->Base->change_time_hisa($r['comp_time']);

					$to1="$break_down_date $break_down_time";
					$from1="$comp_date $comp_time2";
					
					$to_time = strtotime($to1);
					$from_time = strtotime($from1);
					$breakdown_total_time_in_min = round(abs($to_time - $from_time) / 60);

					$data=array('breakdown_total_time_in_min'=>"$breakdown_total_time_in_min");
					$where=array('maint_problem_id'=>"$maint_it");   
					$this->Mymodel->update('maint_problem',$data,$where);

				}//if
			}//foreach
		}
	}//function close
	*/



	



	// Helper: active Wire Rope & Plant machines + employees + spare items
	private function load_breakdown_form_masters()
	{
		$res = array();
		$res['dept'] = $this->Base->get_maintenance_dept();
		if (empty($res['dept'])) {
			$res['dept'] = $this->Base->get_all_dept();
		}
		$res['pl'] = $this->Base->get_all_breakdown_problem_list();
		$res['machines'] = $this->db->query("
			SELECT A.mc_id, A.name, A.dept, A.type, A.process_stage, A.status, B.name AS dname
			FROM machine_list A
			LEFT JOIN department B ON B.department_id = A.dept
			WHERE A.status != 'Rejected'
			ORDER BY FIELD(A.process_stage, 'Stranding', 'Rope Closing', 'Bobbin Winding', 'Rewinding / Packing', 'Testing / QC', 'Utility / Auxiliary'), A.name ASC
		")->result_array();
		$res['employees'] = $this->db->query("
			SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
			FROM employee
			WHERE emp_code != ''
			ORDER BY first_name ASC, emp_code ASC
		")->result_array();
		return $res;
	}

	// AJAX: Type-to-Search Spare Parts (Store items excluding FG, max 15 matches)
	public function search_spare_parts()
	{
		header('Content-Type: application/json');
		$term = trim((string)($this->input->get('term') ?: $this->input->post('term')));
		if (strlen($term) < 1) {
			echo json_encode(array());
			return;
		}
		$words = array_filter(preg_split('/\s+/', $term));
		$this->db->select('P.product_id, P.name, P.size, P.sales_rate, COALESCE(U.name, "Nos") AS unit_name');
		$this->db->from('product P');
		$this->db->join('unit U', 'U.unit_id = P.unit_id', 'left');
		$this->db->where('P.status', 'Active');
		$this->db->where("P.product_type NOT IN ('FG', 'Finished Goods')", null, false);
		foreach ($words as $w) {
			$esc = $this->db->escape_like_str($w);
			$this->db->where("(P.name LIKE '%$esc%' OR P.size LIKE '%$esc%' OR P.hsn_code LIKE '%$esc%')", null, false);
		}
		$this->db->order_by('P.name', 'ASC');
		$this->db->limit(15);
		$rows = $this->db->get()->result_array();
		echo json_encode($rows);
	}

	//add /edit new add_breakdown
	public function add_breakdown()
	{
		$result = $this->load_breakdown_form_masters();
		$result['parts_rows'] = array();
		$result['prefill_mc_id'] = isset($_GET['mc_id']) ? intval($_GET['mc_id']) : 0;

		if (strlen($this->uri->segment(3)) > 0) {
			$id = intval($this->uri->segment(3));
			if ($id > 0) {
				$result['res2'] = $this->Maintenancemodel->get_breakdown_data_with_id($id);
				$result['parts_rows'] = $this->db->where('maint_problem_id', $id)->order_by('id', 'ASC')->get('maint_breakdown_parts')->result_array();
			} elseif (strlen($this->uri->segment(4)) > 0) {
				$result['prefill_mc_id'] = intval($this->uri->segment(4));
			}
		}
		$this->load->view('maintenance/entry', $result);
	}//function close

	//list search
	public function list_breakdown()
	{
		$masters = $this->load_breakdown_form_masters();
		$result['dept'] = $masters['dept'];
		$result['pl'] = $masters['pl'];
		$result['machines'] = $masters['machines'];
		$result['employees'] = $masters['employees'];

		if (isset($_REQUEST['search1'])) {
			$where = "";
			if (!empty($_REQUEST['status']) && $_REQUEST['status'] !== 'All') {
				if ($_REQUEST['status'] === 'OPEN_ALL') {
					$where .= " AND A.active IN ('Pending', 'Under Process', 'Waiting for Spare') ";
				} else {
					$st = $this->db->escape($_REQUEST['status']);
					$where .= " AND A.active = $st ";
				}
			}
			if (!empty($_REQUEST['mc_no'])) {
				$mc = intval($_REQUEST['mc_no']);
				$where .= " AND CAST(A.mc_no AS UNSIGNED) = $mc ";
			}
			if (!empty($_REQUEST['type1'])) {
				$t1 = $this->db->escape($_REQUEST['type1']);
				$where .= " AND A.type2 = $t1 ";
			}
			if (!empty($_REQUEST['type2'])) {
				$t2 = $this->db->escape($_REQUEST['type2']);
				$where .= " AND A.type = $t2 ";
			}
			if (!empty($_REQUEST['machine_impact'])) {
				$imp = $this->db->escape($_REQUEST['machine_impact']);
				$where .= " AND A.machine_impact = $imp ";
			}
			if (!empty($_REQUEST['dept'])) {
				$dp = intval($_REQUEST['dept']);
				$where .= " AND A.dept = $dp ";
			}
			if (!empty($_REQUEST['problem_type_id'])) {
				$ptid = intval($_REQUEST['problem_type_id']);
				$where .= " AND A.problem_type_id = $ptid ";
			}
			if (!empty($_REQUEST['type_of_work'])) {
				$tw = $this->db->escape($_REQUEST['type_of_work']);
				$where .= " AND A.type_of_work = $tw ";
			}
			if (!empty($_REQUEST['priority'])) {
				$pr = $this->db->escape($_REQUEST['priority']);
				$where .= " AND A.priority = $pr ";
			}
			if (!empty($_REQUEST['attend_by'])) {
				$ab = $this->db->escape($_REQUEST['attend_by']);
				$where .= " AND A.attend_by = $ab ";
			}
			if (!empty($_REQUEST['q'])) {
				$q = $this->db->escape_like_str(trim($_REQUEST['q']));
				$where .= " AND (A.problem LIKE '%$q%' OR A.root_cause LIKE '%$q%' OR A.action_taken LIKE '%$q%' OR A.part_change LIKE '%$q%' OR C.name LIKE '%$q%' OR P.name LIKE '%$q%') ";
			}

			$search_date1 = '';
			$search_date2 = '';
			if (!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND A.break_down_date BETWEEN '$search_date1' AND '$search_date2' ";
			}
			$where .= " ORDER BY FIELD(A.active, 'Pending', 'Under Process', 'Waiting for Spare', 'Completed', 'Canceled'), A.break_down_date DESC, A.maint_problem_id DESC ";
			$result['res2'] = $this->Maintenancemodel->get_all_breakdown_with_search($where);
			$mp_ids = array();
			foreach ($result['res2'] as $row) $mp_ids[] = intval($row['maint_problem_id']);
			$result['parts_map'] = $this->Maintenancemodel->get_parts_map_for_breakdowns($mp_ids);
			$result['fdate_search'] = $search_date1;
			$result['tdate_search'] = $search_date2;
			$this->load->view('maintenance/show_table', $result);
		} else {
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			// Default: show all open breakdowns + this month's records
			$where = " AND (A.active IN ('Pending', 'Under Process', 'Waiting for Spare') OR A.break_down_date BETWEEN '$search_date1' AND '$search_date2') ORDER BY FIELD(A.active, 'Pending', 'Under Process', 'Waiting for Spare', 'Completed', 'Canceled'), A.break_down_date DESC, A.maint_problem_id DESC ";
			$result['res2'] = $this->Maintenancemodel->get_all_breakdown_with_search($where);
			$mp_ids = array();
			foreach ($result['res2'] as $row) $mp_ids[] = intval($row['maint_problem_id']);
			$result['parts_map'] = $this->Maintenancemodel->get_parts_map_for_breakdowns($mp_ids);
			$result['fdate_search'] = $search_date1;
			$result['tdate_search'] = $search_date2;
			$this->load->view('maintenance/show', $result);
		}
	}//function close


	//print mttr_format machine wise
	public function mttr_format()
	{
		if(strlen($this->uri->segment(3))>0)
		{
			$mc_id = $this->uri->segment(3);
			$search_date1 = $this->uri->segment(4);
			$search_date2 = $this->uri->segment(5);
			$where = " and  A.mc_no='$mc_id' and A.entry_date between '$search_date1' and '$search_date2'  ORDER by A.entry_date ASC ";
			$result['res2'] = $this->Maintenancemodel->get_all_breakdown_with_search($where);
			//print_r($result['res2']);
			$this->load->view('maintenance/mttr',$result);
		}//strlen
	}//function close

	//print mttr_format problem wise
	public function mttr_format2()
	{
		if(strlen($this->uri->segment(3))>0)
		{
			$problem_type_id = $this->uri->segment(3);
			$search_date1 = $this->uri->segment(4);
			$search_date2 = $this->uri->segment(5);
			$where = " and  A.problem_type_id='$problem_type_id' and A.entry_date between '$search_date1' and '$search_date2'  ORDER by A.entry_date ASC ";
			$result['res2'] = $this->Maintenancemodel->get_all_breakdown_with_search($where);
			//print_r($result['res2']);
			$this->load->view('maintenance/mttr',$result);
		}//strlen
	}//function close





	//breakdown save (supports structured spare parts + automatic machine_list status sync)
	public function breakdown_save()
	{
		$today = date("Y-m-d");
		$user_email = (string)$this->session->userdata('login_emp_id');
		$company_id = intval($this->session->userdata('company_id'));
		if ($company_id <= 0) $company_id = 1;

		$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
		$entry_date = !empty($_REQUEST['entry_date']) ? $this->Base->change_date_ymd($_REQUEST['entry_date']) : date('Y-m-d');
		$mc_no = isset($_REQUEST['mc_no']) ? intval($_REQUEST['mc_no']) : 0;
		$dept = isset($_REQUEST['dept']) ? intval($_REQUEST['dept']) : 0;
		if ($dept <= 0 && $mc_no > 0) {
			$mc_row = $this->db->select('dept')->get_where('machine_list', array('mc_id' => $mc_no))->row_array();
			if (!empty($mc_row['dept'])) $dept = intval($mc_row['dept']);
		}

		$type = isset($_REQUEST['type']) ? trim($_REQUEST['type']) : 'CRITICAL';
		$type2 = isset($_REQUEST['type2']) ? trim($_REQUEST['type2']) : 'MBD';
		$machine_impact = !empty($_REQUEST['machine_impact']) ? trim($_REQUEST['machine_impact']) : 'Full Breakdown';
		$type_of_work = !empty($_REQUEST['type_of_work']) ? trim($_REQUEST['type_of_work']) : 'Breakdown';

		$type_of_problem = isset($_REQUEST['type_of_problem']) ? trim($_REQUEST['type_of_problem']) : '';
		$other_problem_type = isset($_REQUEST['other_problem_type']) ? trim($_REQUEST['other_problem_type']) : '';

		if ($type_of_problem === 'Other' && $other_problem_type !== '') {
			$res_chk = $this->db->where('LOWER(name)', strtolower($other_problem_type))->get('breakdown_problem_list')->row_array();
			if (!empty($res_chk)) {
				$problem_type_id = intval($res_chk['id']);
			} else {
				$this->db->insert('breakdown_problem_list', array('name' => $other_problem_type, 'status' => 'Active'));
				$problem_type_id = intval($this->db->insert_id());
			}
		} else {
			$problem_type_id = intval($type_of_problem);
		}

		$problem = isset($_REQUEST['problem']) ? trim($_REQUEST['problem']) : '';
		if ($mc_no <= 0 || $problem === '') {
			echo "Machine and Problem Description are required.";
			return;
		}

		$break_down_date = !empty($_REQUEST['break_down_date']) ? $this->Base->change_date_ymd($_REQUEST['break_down_date']) : $entry_date;
		$bd_time_raw = isset($_REQUEST['break_down_time']) ? trim($_REQUEST['break_down_time']) : '';
		$break_down_time = ($bd_time_raw !== '') ? date('H:i:s', strtotime($bd_time_raw)) : date('H:i:s');

		$rep_start_date = !empty($_REQUEST['repair_start_date']) ? $this->Base->change_date_ymd($_REQUEST['repair_start_date']) : NULL;
		$rep_start_raw = isset($_REQUEST['repair_start_time']) ? trim($_REQUEST['repair_start_time']) : '';
		$rep_start_time = ($rep_start_raw !== '') ? date('H:i:s', strtotime($rep_start_raw)) : NULL;

		$person = isset($_REQUEST['person']) ? trim($_REQUEST['person']) : '';
		$shift_incharge1 = isset($_REQUEST['shift_incharge1']) ? trim($_REQUEST['shift_incharge1']) : '';
		$action_taken = isset($_REQUEST['action_taken']) ? trim($_REQUEST['action_taken']) : '';
		$part_change = isset($_REQUEST['part_change']) ? trim($_REQUEST['part_change']) : '';
		$attend_by = isset($_REQUEST['attend_by']) ? trim($_REQUEST['attend_by']) : '';
		$active = !empty($_REQUEST['active']) ? trim($_REQUEST['active']) : 'Pending';
		$checked_by = isset($_REQUEST['checked_by']) ? trim($_REQUEST['checked_by']) : '';
		$shift_incharge2 = isset($_REQUEST['shift_incharge2']) ? trim($_REQUEST['shift_incharge2']) : '';
		$md_review = isset($_REQUEST['md_review']) ? trim($_REQUEST['md_review']) : '';
		$qc_remarks = isset($_REQUEST['qc_remarks']) ? trim($_REQUEST['qc_remarks']) : '';
		$shift = !empty($_REQUEST['shift']) ? trim($_REQUEST['shift']) : 'A';
		$root_cause = isset($_REQUEST['root_cause']) ? trim($_REQUEST['root_cause']) : '';
		$priority = !empty($_REQUEST['priority']) ? trim($_REQUEST['priority']) : 'High';
		$rating = isset($_REQUEST['rating']) ? intval($_REQUEST['rating']) : 0;
		$labour_cost = isset($_REQUEST['labour_cost']) ? round(floatval($_REQUEST['labour_cost']), 2) : 0.00;
		$production_loss_kg = isset($_REQUEST['production_loss_kg']) ? round(floatval($_REQUEST['production_loss_kg']), 2) : 0.00;
		$next_pm_date = !empty($_REQUEST['next_pm_date']) ? $this->Base->change_date_ymd($_REQUEST['next_pm_date']) : NULL;

		$comp_date = (!empty($_REQUEST['comp_date']) && $active === 'Completed') ? $this->Base->change_date_ymd($_REQUEST['comp_date']) : '0000-00-00';
		$comp_time_raw = isset($_REQUEST['comp_time']) ? trim($_REQUEST['comp_time']) : '';
		$comp_time = ($active === 'Completed' && $comp_time_raw !== '') ? date('H:i:s', strtotime($comp_time_raw)) : '00:00:00';
		if ($active === 'Completed' && $comp_date === '0000-00-00') {
			$comp_date = date('Y-m-d');
			if ($comp_time === '00:00:00') $comp_time = date('H:i:s');
		}

		// Calculate exact downtime minutes when completed
		$breakdown_total_time_in_min = 0;
		if ($active === 'Completed' && $comp_date !== '0000-00-00') {
			$t1 = strtotime($break_down_date . ' ' . $break_down_time);
			$t2 = strtotime($comp_date . ' ' . ($comp_time !== '00:00:00' ? $comp_time : date('H:i:s')));
			if ($t1 && $t2) {
				$breakdown_total_time_in_min = max(0, (int)round(($t2 - $t1) / 60));
			}
		}

		// Parse structured spare parts JSON
		$parts_json = isset($_REQUEST['parts_json']) ? $_REQUEST['parts_json'] : '';
		$parts_arr = is_string($parts_json) ? json_decode($parts_json, true) : null;
		$parts_cost = 0.0;
		$part_summary_names = array();
		$clean_parts = array();
		if (is_array($parts_arr)) {
			foreach ($parts_arr as $p) {
				$pname = trim(isset($p['part_name']) ? $p['part_name'] : '');
				if ($pname === '') continue;
				$pqty = max(0, floatval(isset($p['qty']) ? $p['qty'] : 1));
				$pucost = max(0, floatval(isset($p['unit_cost']) ? $p['unit_cost'] : 0));
				$ptot = round($pqty * $pucost, 2);
				$parts_cost += $ptot;
				$punit = !empty($p['unit']) ? trim($p['unit']) : 'Nos';
				$part_summary_names[] = $pname . ' (' . $pqty . ' ' . $punit . ')';
				$clean_parts[] = array(
					'product_id' => isset($p['product_id']) ? intval($p['product_id']) : 0,
					'part_name' => $pname,
					'part_spec' => trim(isset($p['part_spec']) ? $p['part_spec'] : ''),
					'qty' => $pqty,
					'unit' => $punit,
					'unit_cost' => $pucost,
					'total_cost' => $ptot,
					'remarks' => trim(isset($p['remarks']) ? $p['remarks'] : '')
				);
			}
		}
		if ($part_change === '' && !empty($part_summary_names)) {
			$part_change = implode(', ', $part_summary_names);
		}
		$parts_cost = round($parts_cost, 2);
		$total_cost = round($parts_cost + $labour_cost, 2);

		$prev_mc_no = 0;
		if ($id > 0) {
			$old_row = $this->db->select('mc_no')->get_where('maint_problem', array('maint_problem_id' => $id))->row_array();
			if (!empty($old_row)) $prev_mc_no = intval($old_row['mc_no']);
		}

		$data = array(
			'company_id' => $company_id,
			'entry_date' => $entry_date,
			'dept' => (string)$dept,
			'type' => $type,
			'type2' => $type2,
			'machine_impact' => $machine_impact,
			'mc_no' => (string)$mc_no,
			'problem_type_id' => $problem_type_id,
			'problem' => $problem,
			'break_down_date' => $break_down_date,
			'break_down_time' => $break_down_time,
			'repair_start_date' => $rep_start_date,
			'repair_start_time' => $rep_start_time,
			'person' => $person,
			'shift_incharge1' => $shift_incharge1,
			'action_taken' => $action_taken,
			'part_change' => $part_change,
			'parts_cost' => $parts_cost,
			'labour_cost' => $labour_cost,
			'total_cost' => $total_cost,
			'attend_by' => $attend_by,
			'active' => $active,
			'comp_date' => $comp_date,
			'comp_time' => $comp_time,
			'next_pm_date' => $next_pm_date,
			'breakdown_total_time_in_min' => $breakdown_total_time_in_min,
			'production_loss_kg' => $production_loss_kg,
			'checked_by' => $checked_by,
			'shift_incharge2' => $shift_incharge2,
			'md_review' => $md_review,
			'qc_remarks' => $qc_remarks,
			'shift' => $shift,
			'root_cause' => $root_cause,
			'priority' => $priority,
			'rating' => $rating,
			'type_of_work' => $type_of_work
		);

		if ($id <= 0) {
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$data['update_by'] = '';
			$data['update_date'] = '0000-00-00';
			$id = intval($this->Mymodel->insertdata_withid('maint_problem', $data));
			$resp = "Save";
		} else {
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->Mymodel->update('maint_problem', $data, array('maint_problem_id' => $id));
			$resp = "Update";
		}

		// Sync spare parts rows
		if ($id > 0 && is_array($parts_arr)) {
			$this->db->delete('maint_breakdown_parts', array('maint_problem_id' => $id));
			foreach ($clean_parts as $cp) {
				$cp['maint_problem_id'] = $id;
				$this->db->insert('maint_breakdown_parts', $cp);
			}
		}

		// Automatically sync machine status in machine_list!
		$this->Maintenancemodel->sync_machine_breakdown_status($mc_no);
		if ($prev_mc_no > 0 && $prev_mc_no !== $mc_no) {
			$this->Maintenancemodel->sync_machine_breakdown_status($prev_mc_no);
		}

		echo $resp;
	}//function close

	// AJAX: 1-Click Quick Resolve Breakdown from list_breakdown
	public function quick_resolve()
	{
		header('Content-Type: application/json');
		$id = intval($this->input->post('id'));
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid Breakdown ID'));
			return;
		}
		$row = $this->db->get_where('maint_problem', array('maint_problem_id' => $id))->row_array();
		if (empty($row)) {
			echo json_encode(array('status' => 'error', 'message' => 'Record not found'));
			return;
		}
		$comp_date = !empty($_POST['comp_date']) ? $this->Base->change_date_ymd($_POST['comp_date']) : date('Y-m-d');
		$comp_time_raw = trim((string)$this->input->post('comp_time'));
		$comp_time = ($comp_time_raw !== '') ? date('H:i:s', strtotime($comp_time_raw)) : date('H:i:s');

		$t1 = strtotime($row['break_down_date'] . ' ' . ($row['break_down_time'] ?: '00:00:00'));
		$t2 = strtotime($comp_date . ' ' . $comp_time);
		$mins = ($t1 && $t2) ? max(0, (int)round(($t2 - $t1) / 60)) : 0;

		$upd = array(
			'active' => 'Completed',
			'comp_date' => $comp_date,
			'comp_time' => $comp_time,
			'breakdown_total_time_in_min' => $mins,
			'action_taken' => trim((string)$this->input->post('action_taken')) ?: $row['action_taken'],
			'root_cause' => trim((string)$this->input->post('root_cause')) ?: $row['root_cause'],
			'attend_by' => trim((string)$this->input->post('attend_by')) ?: $row['attend_by'],
			'qc_remarks' => trim((string)$this->input->post('qc_remarks')) ?: $row['qc_remarks'],
			'update_by' => (string)$this->session->userdata('login_emp_id'),
			'update_date' => date('Y-m-d')
		);
		$this->db->update('maint_problem', $upd, array('maint_problem_id' => $id));
		$this->Maintenancemodel->sync_machine_breakdown_status(intval($row['mc_no']));

		echo json_encode(array('status' => 'success', 'downtime_min' => $mins));
	}



	//list2 search
	public function list2()
	{
		if(isset($_REQUEST['search1']))
		{
			//search
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$this->Maintenancemodel->get_breakdown_from_mc_and_problem3($search_date1,$search_date2);
			}
		}
		else
		{
			//url
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$this->Maintenancemodel->get_breakdown_from_mc_and_problem3($search_date1,$search_date2);
			}
			$this->load->view('maintenance/show2');
		}//search
	}//function close


	//list3 same as list2 but thrugh url search
	public function list3()
	{
		//url
		if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
		{
			$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
			$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
			$this->Maintenancemodel->get_breakdown_from_mc_and_problem3($search_date1,$search_date2);
		}
	}//function close




	





























	//add /edit new add_meter_reading
	public function add_meter_reading()
	{
		if(strlen($this->uri->segment(3))>0)
		{
			$date = $this->uri->segment(3);
			//$result['res2']=$this->Maintenancemodel->get_energy_meter_reading_with_date($date);
			$result['search_date']=$date;
		}//strlen
		else
		{
			$result['search_date']= date('Y-m-d');
		}
		
		$result['dept']=$this->Base->get_meter_reading_dept();
		$this->load->view('maintenance/reading/entry',$result);
	}//function close


	//list search
	public function list_meter_reading()
	{
		$result['dept']=$this->Base->get_meter_reading_dept();
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.dept_id='$dept'   ";}
			if(!empty($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];$where.=" and  A.mc_id='$mc_no'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" ORDER by A.entry_date,B.name,C.name DESC ";
			
			$result['res2'] = $this->Maintenancemodel->get_all_meter_reading_with_search($where);
			$this->load->view('maintenance/reading/show_table',$result);
		}
		else
		{
			$search_date1= date('Y-m-d');
			$search_date2= date('Y-m-d');
			$where = " and A.entry_date between '$search_date1' and '$search_date2' ORDER by A.entry_date,B.name,C.name DESC ";
			$result['res2'] = $this->Maintenancemodel->get_all_meter_reading_with_search($where);
			$this->load->view('maintenance/reading/show',$result);
		}//search
	}//function close



	//meter_reading_save save
	public function meter_reading_save()
	{
		
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}else{$id='';}
		if(isset($_REQUEST['entry_date'])){ $entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);}
		
		if(isset($_REQUEST['deptclassid'])){$deptclassid=explode('~',$_REQUEST['deptclassid']);$no_of_row=count($deptclassid);}else{$deptclassid='';$no_of_row=0;}
		if(isset($_REQUEST['deptclassval'])){$deptclassval=explode('~',$_REQUEST['deptclassval']);}else{$deptclassval='';}
		if(isset($_REQUEST['machineclassid'])){$machineclassid=explode('~',$_REQUEST['machineclassid']);}else{$machineclassid='';}
		if(isset($_REQUEST['machineclassval'])){$machineclassval=explode('~',$_REQUEST['machineclassval']);}else{$machineclassval='';}
		
		
		//----------------------------------dept, machine and reading entry
		$i=0;
		foreach($machineclassid as $m)
		{
			if($machineclassval[$i] >0)
			{
				$exp = explode(',',$m);
				$dept_id = $exp[0];
				$mc_id = $exp[1];
				$reading = $machineclassval[$i];
				$where = " entry_date='$entry_date' and dept_id='$dept_id' and mc_id='$mc_id' ";
				$res_chk = $this->Mymodel->select_where('energy_meter_reading',$where);
				if(!empty($res_chk))
				{
					//update
					$data=array(
						'meter_reading'=>"$reading",
						'update_by'=>"$user_email",
						'update_date'=>"$today",
					);
					$this->Mymodel->update('energy_meter_reading',$data,$where);
				}
				else
				{
					//new entry
					$data=array(
						'entry_date'=>"$entry_date",
						'dept_id'=>"$dept_id",
						'mc_id'=>"$mc_id",
						'meter_reading'=>"$reading",
						'save_by'=>"$user_email",
						'save_date'=>"$today",
					);
		  			$insert_id=$this->Mymodel->insertdata_withid('energy_meter_reading',$data);
				}//$res_chk
			}//>0
			$i++;
		}//foreach
		
		
		
		
		
		
		
		//----------------------------------dept and reading entry
		$i=0;
		foreach($deptclassid as $d)
		{
			if(isset($deptclassval[$i]) and $deptclassval[$i] >0)
			{
				$dept_id = $d;
				$reading = $deptclassval[$i];
				
				$where = " entry_date='$entry_date' and dept_id='$dept_id' ";
				$res_chk = $this->Mymodel->select_where('energy_meter_reading',$where);
				if(!empty($res_chk))
				{
					//update
					$data=array(
						'meter_reading'=>"$reading",
						'update_by'=>"$user_email",
						'update_date'=>"$today",
					);
					$this->Mymodel->update('energy_meter_reading',$data,$where);
				}
				else
				{
					//new entry
					$data=array(
						'entry_date'=>"$entry_date",
						'dept_id'=>"$dept_id",
						'meter_reading'=>"$reading",
						'save_by'=>"$user_email",
						'save_date'=>"$today",
					);
		  			$insert_id=$this->Mymodel->insertdata_withid('energy_meter_reading',$data);
				}//$res_chk
			}
			$i++;
		}//foreach


		echo "Update";

	}//function close


	
	


	



	//list_meter_reading kg/KWH
	public function list_meter_reading2()
	{
		$result['dept']=$this->Base->get_meter_reading_dept();
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" ORDER by A.entry_date ASC ";
			
			$m = $this->Base->change_date_into_month($search_date1);
			$y = $this->Base->change_date_into_year($search_date1);

			$result['res2'] = $this->Base->get_day_full_date_on_month($m,$y);
			$this->load->view('maintenance/reading2/show_table',$result);
		}
		else
		{
			$search_date1= date('Y-m-01');
			$search_date2= date('Y-m-t');

			$m = $this->Base->change_date_into_month($search_date1);
			$y = $this->Base->change_date_into_year($search_date1);
			
			$result['res2'] = $this->Base->get_day_full_date_on_month($m,$y);
			$this->load->view('maintenance/reading2/show',$result);
		}//search
	}//function close







	
	















	//-------------------------------------------------------------Reminder
	//add /edit new add_reminder
	public function add_reminder()
	{
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2']=$this->Maintenancemodel->get_reminder_data_with_id($id);
		}//strlen
		$result['dept']=$this->Base->get_all_dept();
		$this->load->view('maintenance/reminder/entry',$result);
	}//function close

	//list search
	public function list_reminder()
	{
		$result['dept']=$this->Base->get_all_dept();
		
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['status'])){$status=$_REQUEST['status'];$where.=" and  A.status='$status'   ";}
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.dept='$dept'   ";}
			if(!empty($_REQUEST['priority'])){$priority=$_REQUEST['priority'];$where.=" and  A.priority='$priority'   ";}
			if(!empty($_REQUEST['location'])){$location=$_REQUEST['location'];$where.=" and  A.location='$location'   ";}
			
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.next_event_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" ORDER by A.next_event_date ASC ";
			$result['res2'] = $this->Maintenancemodel->get_all_reminder_with_search($where);

			$this->load->view('maintenance/reminder/show_table',$result);
		}
		else
		{
			//breakdown list
			$search_date1= date('Y-m-01');
			$search_date2= date('Y-m-t');
			$where = "  and A.next_event_date between '$search_date1' and '$search_date2'  ORDER by A.next_event_date ASC ";
			$result['res2'] = $this->Maintenancemodel->get_all_reminder_with_search($where);
			
			
			$this->load->view('maintenance/reminder/show',$result);
			
		}//search
	}//function close




	//reminder_save 
	public function reminder_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['reminder_id'])){$reminder_id=$_REQUEST['reminder_id'];}else{$reminder_id='';}
		if(isset($_REQUEST['event_date'])){$event_date = $this->Base->change_date_ymd($_REQUEST['event_date']);}else{$entry_date=date('Y-m-d');}
		if(isset($_REQUEST['task'])){$task=$_REQUEST['task'];}else{$task='';}
		if(isset($_REQUEST['repeat_status'])){$repeat_status=$_REQUEST['repeat_status'];}else{$repeat_status='';}
		if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{$dept='';}
		if(isset($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];}else{$mc_no='';}
		if(isset($_REQUEST['status'])){$status=$_REQUEST['status'];}else{$status='';}	
		if(isset($_REQUEST['priority'])){$priority=$_REQUEST['priority'];}else{$priority='';}
		if(isset($_REQUEST['show_to'])){$show_to=$_REQUEST['show_to'];}else{$show_to='';} if($show_to != "Everyone"){$show_to=$user_email;}
		if(isset($_REQUEST['location'])){$location=$_REQUEST['location'];}else{$location='';}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{$remarks='';}
		if(isset($_REQUEST['customer_id'])){$customer_id=$_REQUEST['customer_id'];}else{$customer_id='';}

		//getting next date
		$next_event_date = $this->Base->add_givin_days_in_date_ymd($event_date,$repeat_status);
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['reminder_id']) and !empty($_REQUEST['task']))
		{
			$data=array(
							  'event_date'=>"$event_date",
							  'location'=>"$location",
							  'customer_id'=>"$customer_id",
							  'task'=>"$task",
							  'repeat_status'=>"$repeat_status",
							  'next_event_date'=>"$next_event_date",
							  'dept'=>"$dept",
							  'mc_no'=>"$mc_no",

							  'status'=>"$status",
							  'priority'=>"$priority",
							  'show_to'=>"$show_to",
							  'remarks'=>"$remarks",
							  	
							  'save_by'=>"$user_email",
							  'save_date'=>"$today",
							);
			$cat_id=$this->Mymodel->insertdata_withid('reminder',$data);


			//update in customer table
			if($customer_id > 0){

					$data=array(
						'follow_up_date'=>"$event_date",
						'follow_up_last_status'=>"",
						'follow_up_comments'=>"$task",
						'update_by'=>"$user_email",
						'update_date'=>"$today",
					);
					$where=array('id'=>"$customer_id");   
					$this->Mymodel->update('customer',$data,$where);
			}//update customer


			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['reminder_id']) and !empty($_REQUEST['task']))
		{
			$data=array(
								'event_date'=>"$event_date",
								'location'=>"$location",
								'customer_id'=>"$customer_id",
								'task'=>"$task",
								'repeat_status'=>"$repeat_status",
								'next_event_date'=>"$next_event_date",
								'dept'=>"$dept",
								'mc_no'=>"$mc_no",

								'status'=>"$status",
								'priority'=>"$priority",
								'show_to'=>"$show_to",
							  	'remarks'=>"$remarks",
								'update_by'=>"$user_email",
								'update_date'=>"$today",
							);
			$where=array('reminder_id'=>"$reminder_id");   
			$this->Mymodel->update('reminder',$data,$where);
			echo "Update";
		}
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	}//function close




}//close class
