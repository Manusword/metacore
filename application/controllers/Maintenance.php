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

		// Instant Telegram owner alert on new open breakdown
		if ($resp === 'Save' && ($comp_date === '' || $comp_date === '0000-00-00')) {
			try {
				$this->load->model('Digestmodel');
				$mc_row = $this->db->select('name')->get_where('machine_list', array('mc_id' => $mc_no))->row_array();
				$mc_lbl = !empty($mc_row['name']) ? $mc_row['name'] : ('Machine #' . $mc_no);
				$this->Digestmodel->send_instant_alert(
					"Machine Breakdown Reported",
					"Machine: {$mc_lbl}\nProblem: {$problem}\nPriority: {$priority} | Shift: {$shift}",
					$company_id
				);
			} catch (Throwable $e) {}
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




	





























	private function _normalize_energy_date($raw, $fallback)
	{
		$raw = trim((string)$raw);
		if ($raw === '') return $fallback;
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
		if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $raw, $m)) return $m[3] . '-' . $m[2] . '-' . $m[1];
		$ts = strtotime($raw);
		return $ts ? date('Y-m-d', $ts) : $fallback;
	}

	private function _get_company_id()
	{
		$cid = intval($this->session->userdata('company_id'));
		return $cid > 0 ? $cid : 1;
	}

	// Add / Edit Daily Gate Energy Meter Reading
	public function add_meter_reading()
	{
		$cid = $this->_get_company_id();
		$edit_id = intval($this->uri->segment(3));
		$result['edit_row'] = ($edit_id > 0)
			? $this->db->where('id', $edit_id)->where('company_id', $cid)->get('energy_gate_reading')->row_array()
			: null;

		$target_date = !empty($result['edit_row']['reading_date']) ? $result['edit_row']['reading_date'] : date('Y-m-d');
		$target_meter = !empty($result['edit_row']['meter_name']) ? $result['edit_row']['meter_name'] : 'Main Gate Meter (Grid)';

		// Fetch latest previous reading strictly before target_date
		$result['prev_row'] = $this->db->query(
			"SELECT * FROM energy_gate_reading WHERE company_id = ? AND meter_name = ? AND reading_date < ? ORDER BY reading_date DESC LIMIT 1",
			array($cid, $target_meter, $target_date)
		)->row_array();

		// Fetch that date's production Kg for live kWh/Kg preview
		$prow = $this->db->query("SELECT COALESCE(SUM(total_qty), 0) AS prod_kg FROM production_entry WHERE entry_date = ?", array($target_date))->row_array();
		$result['day_prod_kg'] = round(floatval($prow['prod_kg'] ?? 0), 2);

		$result['employees'] = $this->db->query("
			SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
			FROM employee WHERE emp_code != '' ORDER BY first_name ASC
		")->result_array();

		$result['recent_readings'] = $this->db->query(
			"SELECT * FROM energy_gate_reading WHERE company_id = ? ORDER BY reading_date DESC, id DESC LIMIT 7",
			array($cid)
		)->result_array();

		$result['meters'] = array('Main Gate Meter (Grid)', 'Sub-Meter Stranding Bay', 'Sub-Meter Rope Closing', 'DG Backup Panel');

		// Monthly Final EB Bill vs Daily Gate Meter Reading Reconciliation
		$this->_ensure_energy_bill_table();
		$result['bill_month'] = date('Y-m', strtotime($target_date));
		$result['monthly_recon'] = $this->_get_monthly_eb_recon($cid);
		$result['month_prod_kg'] = $this->_get_month_prod_kg($result['bill_month']);
		$this->load->view('maintenance/reading/entry', $result);
	}//function close

	private function _ensure_energy_bill_table()
	{
		$this->db->query("
			CREATE TABLE IF NOT EXISTS erp_energy_logs (
				id INT AUTO_INCREMENT PRIMARY KEY,
				company_id INT NOT NULL DEFAULT 1,
				log_month VARCHAR(7) NOT NULL,
				bill_no VARCHAR(60) DEFAULT '',
				units_kwh DECIMAL(12,2) NOT NULL DEFAULT 0,
				rate_per_kwh DECIMAL(8,2) NOT NULL DEFAULT 8.50,
				total_bill DECIMAL(12,2) NOT NULL DEFAULT 0,
				prod_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
				cost_per_kg DECIMAL(8,2) NOT NULL DEFAULT 0,
				notes VARCHAR(200) DEFAULT '',
				created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
				UNIQUE KEY uq_energy_mo (company_id, log_month)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
		");
		if (!$this->db->field_exists('bill_no', 'erp_energy_logs')) {
			$this->db->query("ALTER TABLE erp_energy_logs ADD COLUMN bill_no VARCHAR(60) DEFAULT '' AFTER log_month");
		}
	}

	private function _get_month_prod_kg($ym)
	{
		if (!$this->db->table_exists('production_entry')) return 0.0;
		$row = $this->db->query("SELECT COALESCE(SUM(total_qty),0) AS kg FROM production_entry WHERE DATE_FORMAT(entry_date,'%Y-%m') = ?", array($ym))->row_array();
		return round(floatval($row['kg'] ?? 0), 2);
	}

	private function _get_monthly_eb_recon($cid)
	{
		$daily_map = array();
		if ($this->db->table_exists('energy_gate_reading')) {
			$dr = $this->db->query("
				SELECT DATE_FORMAT(reading_date,'%Y-%m') AS ym, COUNT(*) AS cnt,
				       COALESCE(SUM(units_kwh),0) AS sum_kwh, COALESCE(SUM(total_cost),0) AS sum_cost
				FROM energy_gate_reading WHERE company_id = ?
				GROUP BY DATE_FORMAT(reading_date,'%Y-%m')
				ORDER BY ym DESC LIMIT 12
			", array($cid))->result_array();
			foreach ($dr as $r) $daily_map[$r['ym']] = $r;
		}
		$bill_map = array();
		if ($this->db->table_exists('erp_energy_logs')) {
			$br = $this->db->where('company_id', $cid)->order_by('log_month', 'DESC')->limit(12)->get('erp_energy_logs')->result_array();
			foreach ($br as $r) $bill_map[$r['log_month']] = $r;
		}
		$months = array_unique(array_merge(array_keys($daily_map), array_keys($bill_map)));
		rsort($months);
		$out = array();
		foreach ($months as $ym) {
			$d = $daily_map[$ym] ?? null;
			$b = $bill_map[$ym] ?? null;
			$d_kwh = $d ? round(floatval($d['sum_kwh']), 1) : 0.0;
			$b_kwh = $b ? round(floatval($b['units_kwh']), 1) : 0.0;
			$diff  = ($b && $d) ? round($b_kwh - $d_kwh, 1) : 0.0;
			$out[] = array(
				'month'     => $ym,
				'day_cnt'   => $d ? intval($d['cnt']) : 0,
				'daily_kwh' => $d_kwh,
				'daily_cost'=> $d ? round(floatval($d['sum_cost']), 0) : 0,
				'has_bill'  => !empty($b),
				'bill_no'   => $b ? ($b['bill_no'] ?? '') : '',
				'bill_kwh'  => $b_kwh,
				'bill_amt'  => $b ? round(floatval($b['total_bill']), 0) : 0,
				'diff_kwh'  => $diff,
				'prod_kg'   => $b ? floatval($b['prod_kg']) : $this->_get_month_prod_kg($ym),
				'cost_kg'   => $b ? floatval($b['cost_per_kg']) : 0,
				'notes'     => $b ? ($b['notes'] ?? '') : '',
			);
		}
		return $out;
	}

	public function save_monthly_eb_bill()
	{
		header('Content-Type: application/json');
		$this->_ensure_energy_bill_table();
		$cid     = $this->_get_company_id();
		$mo      = trim((string)$this->input->post('log_month')) ?: date('Y-m');
		$bill_no = trim((string)$this->input->post('bill_no'));
		$kwh     = round(floatval($this->input->post('units_kwh')), 2);
		$bill    = round(floatval($this->input->post('total_bill')), 2);
		$rate    = ($kwh > 0 && $bill > 0) ? round($bill / $kwh, 2) : round(floatval($this->input->post('rate_per_kwh') ?: 8.50), 2);
		if ($bill <= 0 && $kwh > 0) $bill = round($kwh * $rate, 2);
		$prod_kg = $this->_get_month_prod_kg($mo);
		$cpkg    = ($prod_kg > 0) ? round($bill / $prod_kg, 2) : 0;

		$this->db->query("
			INSERT INTO erp_energy_logs (company_id, log_month, bill_no, units_kwh, rate_per_kwh, total_bill, prod_kg, cost_per_kg, notes)
			VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
			ON DUPLICATE KEY UPDATE bill_no=VALUES(bill_no), units_kwh=VALUES(units_kwh), rate_per_kwh=VALUES(rate_per_kwh), total_bill=VALUES(total_bill), prod_kg=VALUES(prod_kg), cost_per_kg=VALUES(cost_per_kg), notes=VALUES(notes)
		", array($cid, $mo, $bill_no, $kwh, $rate, $bill, $prod_kg, $cpkg, trim((string)$this->input->post('notes'))));

		if ($this->db->table_exists('coq_settings') && $cpkg > 0) {
			$this->db->where('company_id', $cid)->update('coq_settings', array('power_per_kg' => $cpkg));
		}
		echo json_encode(array('success' => true, 'cost_per_kg' => $cpkg, 'message' => "Monthly EB Bill saved for {$mo}!" . ($cpkg > 0 ? " Power cost ₹{$cpkg}/Kg synced to COQ." : '')));
	}

	/* ================= ANNUAL MAINTENANCE CONTRACT (AMC) ================= */
	private function _ensure_amc_table()
	{
		$this->db->query("
			CREATE TABLE IF NOT EXISTS maint_amc_contracts (
				id INT AUTO_INCREMENT PRIMARY KEY,
				company_id INT NOT NULL DEFAULT 1,
				amc_no VARCHAR(40) NOT NULL,
				vendor_name VARCHAR(150) NOT NULL,
				contact_person VARCHAR(120) DEFAULT '',
				vendor_phone VARCHAR(40) DEFAULT '',
				start_date DATE NOT NULL,
				end_date DATE NOT NULL,
				total_months INT NOT NULL DEFAULT 12,
				machines_covered VARCHAR(220) DEFAULT '',
				annual_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
				monthly_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
				payment_mode VARCHAR(40) NOT NULL DEFAULT 'Monthly',
				scope_mechanical TINYINT(1) NOT NULL DEFAULT 1,
				scope_electrical TINYINT(1) NOT NULL DEFAULT 1,
				scope_compressor TINYINT(1) NOT NULL DEFAULT 1,
				visits_terms VARCHAR(200) DEFAULT '1 Monthly Routine Visit + Unlimited Emergency Breakdown calls.',
				response_terms VARCHAR(160) DEFAULT '30 Minutes to 1 Hour response for emergency calls.',
				exclusion_terms VARCHAR(200) DEFAULT 'Service contract only. Spare parts charged extra as actuals.',
				mom_id INT DEFAULT 0,
				status VARCHAR(25) NOT NULL DEFAULT 'Active',
				remarks TEXT NULL,
				created_by VARCHAR(100) DEFAULT '',
				created_at DATETIME DEFAULT CURRENT_TIMESTAMP
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
		");
	}

	public function amc()
	{
		$this->_ensure_amc_table();
		$cid = $this->_get_company_id();
		$edit_id = intval($this->input->get('edit'));
		$mc_cnt = $this->db->table_exists('machine_list') ? intval($this->db->where('status !=', 'Delete')->count_all_results('machine_list')) : 0;
		$data = array(
			'rows'     => $this->db->where('company_id', $cid)->order_by('end_date', 'ASC')->get('maint_amc_contracts')->result_array(),
			'edit_row' => ($edit_id > 0) ? $this->db->where('id', $edit_id)->where('company_id', $cid)->get('maint_amc_contracts')->row_array() : null,
			'mc_count' => $mc_cnt,
		);
		$this->load->view('maintenance/amc_list', $data);
	}

	public function amc_save()
	{
		header('Content-Type: application/json');
		$this->_ensure_amc_table();
		$cid    = $this->_get_company_id();
		$id     = intval($this->input->post('id'));
		$vendor = trim((string)$this->input->post('vendor_name'));
		$start  = trim((string)$this->input->post('start_date')) ?: date('Y-m-d');
		$end    = trim((string)$this->input->post('end_date')) ?: date('Y-m-d', strtotime('+1 year -1 day'));
		$annual = round(floatval($this->input->post('annual_amount')), 2);
		$months = max(1, intval($this->input->post('total_months') ?: 12));
		$monthly = round(floatval($this->input->post('monthly_amount')), 2);
		if ($monthly <= 0 && $annual > 0) $monthly = round($annual / $months, 2);

		if ($vendor === '') {
			echo json_encode(array('status' => 'error', 'message' => 'Vendor Name is required.'));
			return;
		}
		$amc_no = trim((string)$this->input->post('amc_no'));
		if ($amc_no === '') $amc_no = 'MCI-AMC-' . date('y') . '-' . rand(100, 999);

		$payload = array(
			'company_id'       => $cid,
			'amc_no'           => $amc_no,
			'vendor_name'      => $vendor,
			'contact_person'   => trim((string)$this->input->post('contact_person')),
			'vendor_phone'     => trim((string)$this->input->post('vendor_phone')),
			'start_date'       => $start,
			'end_date'         => $end,
			'total_months'     => $months,
			'machines_covered' => trim((string)$this->input->post('machines_covered')),
			'annual_amount'    => $annual,
			'monthly_amount'   => $monthly,
			'payment_mode'     => trim((string)$this->input->post('payment_mode')) ?: 'Monthly',
			'scope_mechanical' => $this->input->post('scope_mechanical') ? 1 : 0,
			'scope_electrical' => $this->input->post('scope_electrical') ? 1 : 0,
			'scope_compressor' => $this->input->post('scope_compressor') ? 1 : 0,
			'visits_terms'     => trim((string)$this->input->post('visits_terms')) ?: '1 Monthly Routine Visit + Unlimited Emergency Breakdown calls.',
			'response_terms'   => trim((string)$this->input->post('response_terms')) ?: '30 Minutes to 1 Hour response for emergency calls.',
			'exclusion_terms'  => trim((string)$this->input->post('exclusion_terms')) ?: 'Service contract only. Spare parts charged extra as actuals.',
			'status'           => trim((string)$this->input->post('status')) ?: 'Active',
			'remarks'          => trim((string)$this->input->post('remarks')),
			'created_by'       => (string)($this->session->userdata('login_username') ?: 'Admin'),
		);

		$mom_id = 0;
		if ($id > 0) {
			$old = $this->db->where('id', $id)->where('company_id', $cid)->get('maint_amc_contracts')->row_array();
			$mom_id = intval($old['mom_id'] ?? 0);
			$this->db->where('id', $id)->where('company_id', $cid)->update('maint_amc_contracts', $payload);
		} else {
			$this->db->insert('maint_amc_contracts', $payload);
			$id = intval($this->db->insert_id());
		}

		// Sync Renewal Reminder into Meeting/list_mom (mom table) — 15 days before End Date!
		if ($this->db->table_exists('mom')) {
			$rem_dt = date('Y-m-d', strtotime($end . ' -15 days'));
			$mom_title = "AMC Renewal Due: {$vendor} ({$amc_no})";
			$mom_rev = "Contract Ends: " . date('d-m-Y', strtotime($end)) . " | Annual: Rs." . number_format($annual, 0) . " | Machines: {$payload['machines_covered']}";
			$mom_data = array(
				'company_id'  => $cid,
				'entry_type'  => 'Reminder',
				'title'       => $mom_title,
				'department'  => 'Maintenance',
				'entry_date'  => date('Y-m-d'),
				'target_date' => $rem_dt,
				'review'      => $mom_rev,
				'resp'        => 'Maintenance / Admin',
				'priority'    => 'High',
				'status'      => 'Open',
			);
			if ($mom_id > 0) {
				$this->db->where('mom_id', $mom_id)->update('mom', $mom_data);
			} else {
				$mom_data['save_by'] = (string)$this->session->userdata('login_emp_id');
				$mom_data['save_date'] = date('Y-m-d H:i:s');
				$this->db->insert('mom', $mom_data);
				$mom_id = intval($this->db->insert_id());
				$this->db->where('id', $id)->update('maint_amc_contracts', array('mom_id' => $mom_id));
			}
		}

		echo json_encode(array('status' => 'success', 'id' => $id, 'message' => "AMC {$amc_no} saved & Renewal Reminder added to Meeting/list_mom!"));
	}

	public function amc_delete()
	{
		header('Content-Type: application/json');
		$this->_ensure_amc_table();
		$cid = $this->_get_company_id();
		$id = intval($this->input->post('id'));
		$old = $this->db->where('id', $id)->where('company_id', $cid)->get('maint_amc_contracts')->row_array();
		if (!empty($old['mom_id']) && $this->db->table_exists('mom')) {
			$this->db->where('mom_id', intval($old['mom_id']))->delete('mom');
		}
		$this->db->where('id', $id)->where('company_id', $cid)->delete('maint_amc_contracts');
		echo json_encode(array('status' => 'success'));
	}

	public function amc_print()
	{
		$this->_ensure_amc_table();
		$cid = $this->_get_company_id();
		$all = $this->db->where('company_id', $cid)->order_by('id', 'DESC')->get('maint_amc_contracts')->result_array();
		$sel_id = intval($this->input->get('id'));
		$active = null;
		if ($sel_id > 0) {
			foreach ($all as $r) { if (intval($r['id']) === $sel_id) { $active = $r; break; } }
		}
		if (!$active && !empty($all)) $active = $all[0];

		$comp = $this->db->table_exists('company')
			? ($this->db->get_where('company', array('company_id' => $cid))->row_array() ?: $this->db->get('company')->row_array())
			: array();
		if (empty($comp)) $comp = array('name' => 'Metalcore Industries', 'full_name' => 'Metalcore Industries');
		$logo_url = '';
		if (!empty($comp['logo'])) {
			$l = ltrim(trim((string)$comp['logo']), '/');
			$logo_url = (stripos($l, 'http') === 0) ? $l : base_url($l);
		} elseif (file_exists(FCPATH . 'pic/company/logo.png')) {
			$logo_url = base_url('pic/company/logo.png');
		}
		$comp['logo_url'] = $logo_url;

		$this->load->view('maintenance/amc_print', array(
			'company' => $comp,
			'all'     => $all,
			'amc'     => $active,
		));
	}

	// AJAX: Get previous closing reading + day's production for selected Date & Meter
	public function get_prev_meter_reading()
	{
		$cid   = $this->_get_company_id();
		$rdate = $this->_normalize_energy_date($this->input->post('reading_date'), date('Y-m-d'));
		$meter = trim((string)$this->input->post('meter_name')) ?: 'Main Gate Meter (Grid)';

		$prev = $this->db->query(
			"SELECT reading_date, curr_kwh, curr_kvah, multiplying_factor, rate_per_unit
			 FROM energy_gate_reading
			 WHERE company_id = ? AND meter_name = ? AND reading_date < ?
			 ORDER BY reading_date DESC LIMIT 1",
			array($cid, $meter, $rdate)
		)->row_array();

		$existing = $this->db->query(
			"SELECT id, curr_kwh, units_kwh FROM energy_gate_reading WHERE company_id = ? AND meter_name = ? AND reading_date = ? LIMIT 1",
			array($cid, $meter, $rdate)
		)->row_array();

		$prow = $this->db->query("SELECT COALESCE(SUM(total_qty), 0) AS prod_kg FROM production_entry WHERE entry_date = ?", array($rdate))->row_array();

		header('Content-Type: application/json');
		echo json_encode(array(
			'prev'     => $prev ?: null,
			'existing' => $existing ?: null,
			'prod_kg'  => round(floatval($prow['prod_kg'] ?? 0), 2),
		));
	}

	// Save / Update Daily Gate Energy Meter Reading
	public function meter_reading_save()
	{
		$cid   = $this->_get_company_id();
		$uid   = (string)$this->session->userdata('login_emp_id');
		$today = date('Y-m-d H:i:s');

		$id    = intval($this->input->post('id'));
		$rdate = $this->_normalize_energy_date($this->input->post('reading_date'), date('Y-m-d'));
		$rtime = trim((string)$this->input->post('reading_time')) ?: '08:00';
		$meter = trim((string)$this->input->post('meter_name')) ?: 'Main Gate Meter (Grid)';

		$prev_kwh = round(max(0, floatval($this->input->post('prev_kwh'))), 2);
		$curr_kwh = round(max(0, floatval($this->input->post('curr_kwh'))), 2);
		$mf       = round(floatval($this->input->post('multiplying_factor')), 2);
		if ($mf <= 0) $mf = 1.00;

		header('Content-Type: application/json');
		if ($curr_kwh <= 0) {
			echo json_encode(array('success' => false, 'message' => 'Enter Today\'s Gate Meter Reading (kWh).'));
			return;
		}
		if ($prev_kwh > 0 && $curr_kwh < $prev_kwh) {
			echo json_encode(array('success' => false, 'message' => 'Closing Reading (' . $curr_kwh . ') cannot be less than Opening Reading (' . $prev_kwh . ').'));
			return;
		}

		$units_kwh = ($prev_kwh > 0)
			? round(($curr_kwh - $prev_kwh) * $mf, 2)
			: round(max(0, floatval($this->input->post('units_kwh'))), 2);

		$prev_kvah  = round(max(0, floatval($this->input->post('prev_kvah'))), 2);
		$curr_kvah  = round(max(0, floatval($this->input->post('curr_kvah'))), 2);
		$units_kvah = ($curr_kvah > $prev_kvah && $prev_kvah > 0) ? round(($curr_kvah - $prev_kvah) * $mf, 2) : 0.00;

		$pf = round(floatval($this->input->post('power_factor')), 3);
		if ($units_kvah > 0 && $units_kwh > 0) {
			$pf = min(1.000, round($units_kwh / $units_kvah, 3));
		}
		if ($pf <= 0 || $pf > 1) $pf = 0.980;

		$md_kva    = round(max(0, floatval($this->input->post('max_demand_kva'))), 2);
		$dg_hrs    = round(max(0, floatval($this->input->post('dg_hours'))), 2);
		$dg_units  = round(max(0, floatval($this->input->post('dg_units_kwh'))), 2);
		$dg_diesel = round(max(0, floatval($this->input->post('dg_diesel_ltr'))), 2);
		$rate      = round(max(0, floatval($this->input->post('rate_per_unit'))), 2);
		$tot_cost  = round($units_kwh * $rate, 2);
		$rec_by    = trim((string)$this->input->post('recorded_by'));
		$remarks   = trim((string)$this->input->post('remarks'));

		$payload = array(
			'company_id'         => $cid,
			'reading_date'       => $rdate,
			'reading_time'       => $rtime,
			'meter_name'         => $meter,
			'prev_kwh'           => $prev_kwh,
			'curr_kwh'           => $curr_kwh,
			'multiplying_factor' => $mf,
			'units_kwh'          => $units_kwh,
			'prev_kvah'          => $prev_kvah,
			'curr_kvah'          => $curr_kvah,
			'units_kvah'         => $units_kvah,
			'power_factor'       => $pf,
			'max_demand_kva'     => $md_kva,
			'dg_hours'           => $dg_hrs,
			'dg_units_kwh'       => $dg_units,
			'dg_diesel_ltr'      => $dg_diesel,
			'rate_per_unit'      => $rate,
			'total_cost'         => $tot_cost,
			'recorded_by'        => $rec_by,
			'remarks'            => $remarks,
		);

		// Upsert cleanly if same date + meter already exists when not explicitly editing another ID
		if ($id <= 0) {
			$dup = $this->db->where('company_id', $cid)->where('reading_date', $rdate)->where('meter_name', $meter)->get('energy_gate_reading')->row_array();
			if (!empty($dup['id'])) $id = (int)$dup['id'];
		}

		if ($id > 0) {
			$payload['update_by']   = $uid;
			$payload['update_date'] = $today;
			$this->db->where('id', $id)->where('company_id', $cid)->update('energy_gate_reading', $payload);
			echo json_encode(array('success' => true, 'id' => $id, 'message' => 'Energy reading updated for ' . date('d-m-Y', strtotime($rdate)) . ' (' . number_format($units_kwh, 1) . ' kWh)'));
		} else {
			$payload['save_by']   = $uid;
			$payload['save_date'] = $today;
			$this->db->insert('energy_gate_reading', $payload);
			$new_id = intval($this->db->insert_id());
			echo json_encode(array('success' => true, 'id' => $new_id, 'message' => 'Energy reading saved for ' . date('d-m-Y', strtotime($rdate)) . ' (' . number_format($units_kwh, 1) . ' kWh)'));
		}
	}//function close

	public function meter_reading_delete()
	{
		$cid = $this->_get_company_id();
		$id  = intval($this->input->post('id'));
		header('Content-Type: application/json');
		if ($id <= 0) {
			echo json_encode(array('success' => false, 'message' => 'Invalid ID.'));
			return;
		}
		$this->db->where('id', $id)->where('company_id', $cid)->delete('energy_gate_reading');
		echo json_encode(array('success' => true, 'message' => 'Energy meter reading deleted.'));
	}

	// Energy Meter Reading Report (with Daily Production Comparison)
	public function list_meter_reading()
	{
		$cid = $this->_get_company_id();
		$d1_default = date('Y-m-d', strtotime('-29 days'));
		$d2_default = date('Y-m-d');
		$d1 = $this->_normalize_energy_date($_REQUEST['search_date1'] ?? '', $d1_default);
		$d2 = $this->_normalize_energy_date($_REQUEST['search_date2'] ?? '', $d2_default);
		if ($d1 > $d2) { $tmp = $d1; $d1 = $d2; $d2 = $tmp; }

		$where = " WHERE E.company_id = $cid AND E.reading_date BETWEEN '$d1' AND '$d2' ";
		if (!empty($_REQUEST['meter_name'])) {
			$mn = $this->db->escape_str(trim($_REQUEST['meter_name']));
			$where .= " AND E.meter_name = '$mn' ";
		}
		if (!empty($_REQUEST['search_text'])) {
			$q = $this->db->escape_like_str(trim($_REQUEST['search_text']));
			$where .= " AND (E.meter_name LIKE '%$q%' OR E.recorded_by LIKE '%$q%' OR E.remarks LIKE '%$q%') ";
		}

		$rows = $this->db->query("
			SELECT E.*,
			       TRIM(CONCAT(COALESCE(EMP.first_name,''), ' ', COALESCE(EMP.last_name,''))) AS emp_name
			FROM energy_gate_reading E
			LEFT JOIN employee EMP ON EMP.emp_code = E.recorded_by AND E.recorded_by != ''
			$where
			ORDER BY E.reading_date DESC, E.id DESC
		")->result_array();

		// Daily Wire Rope & Strand Production map for the same date range
		$prod_map = array();
		$prows = $this->db->query("
			SELECT entry_date, COALESCE(SUM(total_qty), 0) AS prod_kg, COALESCE(SUM(qty_in_meter), 0) AS prod_mtr, COUNT(*) AS runs
			FROM production_entry
			WHERE entry_date BETWEEN ? AND ?
			GROUP BY entry_date
		", array($d1, $d2))->result_array();
		foreach ($prows as $pr) {
			$prod_map[$pr['entry_date']] = array(
				'kg'   => round(floatval($pr['prod_kg']), 2),
				'mtr'  => round(floatval($pr['prod_mtr']), 1),
				'runs' => intval($pr['runs']),
			);
		}

		foreach ($rows as &$r) {
			$pm = $prod_map[$r['reading_date']] ?? array('kg' => 0.0, 'mtr' => 0.0, 'runs' => 0);
			$r['prod_kg']     = $pm['kg'];
			$r['prod_mtr']    = $pm['mtr'];
			$r['prod_runs']   = $pm['runs'];
			$r['kwh_per_kg']  = ($pm['kg'] > 0) ? round(floatval($r['units_kwh']) / $pm['kg'], 2) : 0.0;
			$r['cost_per_kg'] = ($pm['kg'] > 0) ? round(floatval($r['total_cost']) / $pm['kg'], 2) : 0.0;
		}
		unset($r);

		$result['search_date1'] = $d1;
		$result['search_date2'] = $d2;
		$result['res2']         = $rows;
		$result['meters']       = array('Main Gate Meter (Grid)', 'Sub-Meter Stranding Bay', 'Sub-Meter Rope Closing', 'DG Backup Panel');

		if (isset($_REQUEST['search1'])) {
			$this->load->view('maintenance/reading/show_table', $result);
		} else {
			$this->load->view('maintenance/reading/show', $result);
		}
	}//function close

	// Redirect legacy route cleanly to list_meter_reading
	public function list_meter_reading2()
	{
		$this->list_meter_reading();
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
		if(isset($_REQUEST['event_date']) && trim((string)$_REQUEST['event_date']) !== ''){$event_date = $this->Base->change_date_ymd($_REQUEST['event_date']);}else{$event_date=date('Y-m-d');}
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

	// ---- Measuring Instruments & MSA Test Manager (with Auto-Reminders & History) ----
	public function instruments()
	{
		$this->load->model('Instrumentmodel');
		$q = trim((string)$this->input->get_post('q'));
		$res = $this->Instrumentmodel->get_list($q);
		$res['q'] = $q;
		$this->load->view('maintenance/instruments', $res);
	}

	public function instrument_save()
	{
		header('Content-Type: application/json');
		if (!$this->session->userdata('login_emp_id') && !$this->session->userdata('login_username')) {
			echo json_encode(array('ok' => false, 'message' => 'Session expired.'));
			return;
		}
		$this->load->model('Instrumentmodel');
		echo json_encode($this->Instrumentmodel->save_instrument($this->input->post(null, true)));
	}

	public function instrument_log_msa()
	{
		header('Content-Type: application/json');
		if (!$this->session->userdata('login_emp_id') && !$this->session->userdata('login_username')) {
			echo json_encode(array('ok' => false, 'message' => 'Session expired.'));
			return;
		}
		$this->load->model('Instrumentmodel');
		$post_data = array_merge(array('grr_pct' => '', 'kappa_val' => ''), (array)$this->input->post(null, true));
		echo json_encode($this->Instrumentmodel->log_msa_or_cal($post_data));
	}

	public function instrument_history($id = 0)
	{
		header('Content-Type: application/json');
		$this->load->model('Instrumentmodel');
		echo json_encode($this->Instrumentmodel->get_history(intval($id)));
	}

	public function instrument_delete()
	{
		header('Content-Type: application/json');
		if (!$this->session->userdata('login_emp_id') && !$this->session->userdata('login_username')) {
			echo json_encode(array('ok' => false, 'message' => 'Session expired.'));
			return;
		}
		$this->load->model('Instrumentmodel');
		echo json_encode($this->Instrumentmodel->delete_instrument(intval($this->input->post('id'))));
	}

}//close class
