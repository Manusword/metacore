<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Production extends CI_Controller {

	function __construct() 
	{
        parent::__construct();
		$this->load->model('Base');
		$this->load->model('Company');
		$this->load->model('Storemodel');
		$this->load->model('Dispatchmodel');
		
		$user_email=$this->session->userdata('login_username');
		if(!$user_email>0){redirect('welcome/');}
	}//function close

	public function index()
	{
		redirect("welcome/");
	}//function close



	
	//get last production entry on this mahcine
	public function fun_get_last_machine_details()
	{
		if(isset($_REQUEST['mc_id']))
		{
			$mc_id = $_REQUEST['mc_id'];
			$result = $this->Productionmodel->fun_get_last_machine_production($mc_id);
			if(!empty($result)){
				echo $result[0]['mc_speed'].'~'.
				$result[0]['in_product_id'].'~'.
				$result[0]['grade'].'~'.
				$result[0]['product_type'].'~'.
				$result[0]['out_product_id'].'~'.
				$result[0]['unit_id'].'~'.
				$result[0]['bname'].'~'.
				$result[0]['cname'];
			}
		}//strlen
	}//function close
	
	public function fun_get_last_machine_details_rope()
	{
		if(isset($_REQUEST['mc_id']) and isset($_REQUEST['size']))
		{
			$mc_id = $_REQUEST['mc_id'];
			$size = $_REQUEST['size'];

			$result = $this->Productionmodel->fun_get_last_machine_production_rope($mc_id,$size);
			if(!empty($result)){
				print_r($result);
				echo '~'.$result[0]['operation'].'~'.
				$result[0]['construction'].'~'.
				$result[0]['grade'].'~'.
				$result[0]['wt_mt'].'~'.
				$result[0]['mc_speed'].'~'.
				$result[0]['pitch'].'~'.
				$result[0]['line_speed'].'~'.
				$result[0]['mc_capacity'].'~'.
				$result[0]['target'];
			}
		}//strlen
	}//function close



	//update all eff (Wire Rope & Strand production_entry schema)
	public function update_eff()
	{
		$res = $this->db->query("SELECT entry_id, shift_hours, down_time, total_machine_runing_hrs, mc_capacity, qty_in_meter, target_mtrs, total_qty, production_target FROM production_entry")->result_array();
		$updated = 0;
		foreach ($res as $r) {
			$id = intval($r['entry_id']);
			if ($id <= 0) continue;
			$shift_hrs = floatval($r['shift_hours']);
			$down_hrs  = floatval($r['down_time']);
			$run_hrs   = max(0, round($shift_hrs - $down_hrs, 2));
			if ($run_hrs <= 0) {
				$run_hrs = floatval($r['total_machine_runing_hrs']);
			}
			$cap       = floatval($r['mc_capacity']);
			$tgt_mtrs  = floatval($r['target_mtrs']);
			if ($tgt_mtrs <= 0 && $cap > 0 && $run_hrs > 0) {
				$tgt_mtrs = round($cap * $run_hrs, 2);
			}
			$qty_mtr   = floatval($r['qty_in_meter']);
			$qty_kg    = floatval($r['total_qty']);
			$tgt_kg    = floatval($r['production_target']);

			$eff_per = 0.0;
			if ($tgt_mtrs > 0 && $qty_mtr > 0) {
				$eff_per = round(($qty_mtr * 100) / $tgt_mtrs, 2);
			} elseif ($tgt_kg > 0 && $qty_kg > 0) {
				$eff_per = round(($qty_kg * 100) / $tgt_kg, 2);
			}

			$data = array(
				'total_machine_runing_hrs' => $run_hrs,
				'target_mtrs'              => $tgt_mtrs,
				'eff_per'                  => $eff_per,
			);
			$this->Mymodel->update('production_entry', $data, array('entry_id' => $id));
			$updated++;
		}
		echo "done ($updated updated)";
	}//function close



	

	//add /edit new production
	public function add()
	{
		$result['machines'] = $this->Base->get_all_machine();
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit'] = $this->Base->get_all_unit();
		
		// Load active employees for Operator and Helper dropdowns
		// role_in_department: 2 = Operator, 3 = Helper
		$op_sql = "SELECT id, emp_code, first_name, last_name 
		            FROM employee WHERE active='Active' AND owner < 1 
		            AND role_in_department = 2
		            ORDER BY first_name, last_name ASC";
		$hp_sql = "SELECT id, emp_code, first_name, last_name 
		            FROM employee WHERE active='Active' AND owner < 1 
		            AND role_in_department = 3
		            ORDER BY first_name, last_name ASC";
		$operators = $this->db->query($op_sql)->result_array();
		$helpers   = $this->db->query($hp_sql)->result_array();
		$result['operators'] = $operators;
		$result['helpers']   = $helpers;
		
		// Get Active plans list (Planned or Running) for autocomplete/dropdown selection
		$this->db->select('A.*, M.name as mname, P_in.name as in_name, P_out.name as out_name, G.name as gname');
		$this->db->from('production_plan A');
		$this->db->join('machine_list M', 'M.mc_id = A.mc_id', 'left');
		$this->db->join('product P_in', 'P_in.product_id = A.in_product_id', 'left');
		$this->db->join('product P_out', 'P_out.product_id = A.out_product_id', 'left');
		$this->db->join('product_grade G', 'G.id = A.grade_id', 'left');
		$this->db->where_in('A.status', array('Planned', 'Running'));
		$result['active_plans'] = $this->db->get()->result_array();

		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			// Fetch main entry
			$result['res2'] = $this->db->get_where('production_entry', array('entry_id' => $id))->result_array();
			if (!empty($result['res2'])) {
				// Fetch spool details
				$result['spools'] = $this->db->get_where('production_spool_details', array('entry_id' => $id))->result_array();
				// Fetch plan
				$result['plan'] = $this->db->get_where('production_plan', array('plan_id' => $result['res2'][0]['plan_id']))->result_array();
			}
		}
		
		$this->load->view('production/entry', $result);
	}

	

	//add /edit new Rope & Strand production entry (connected to Plans, Product Design BOM, Operators, Shifts & Stock)
	public function rope_pro_add()
	{
		$this->load->model('Productdesignmodel');

		$result['machine'] = $this->db->query("
			SELECT mc_id, name, type, process_stage, status, no_of_bobbins, payoff_bobbin_size, max_speed
			FROM machine_list
			WHERE status IN ('Working', 'Under Maintenance') AND hide_status = 0
			  AND process_stage NOT IN ('Testing / QC', 'Utility / Auxiliary')
			ORDER BY CAST(order_list AS UNSIGNED) ASC, mc_id ASC
		")->result_array();

		$result['employees'] = $this->db->query("
			SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
			FROM employee
			WHERE emp_code != ''
			ORDER BY first_name ASC, emp_code ASC
		")->result_array();

		$result['active_plans'] = $this->db->query("
			SELECT A.*, P_in.name AS in_name, P_out.name AS out_name, G.name AS gname,
			       COALESCE((SELECT SUM(S.weight) FROM stock S WHERE S.stock_dept = 'WIP' AND S.product_id > 0 AND S.product_id = A.in_product_id), 0) AS wip_rm_kg
			FROM production_plan A
			LEFT JOIN product P_in ON P_in.product_id = A.in_product_id
			LEFT JOIN product P_out ON P_out.product_id = A.out_product_id
			LEFT JOIN product_grade G ON G.id = A.grade_id
			WHERE A.status NOT IN ('Completed', 'Cancelled')
			ORDER BY FIELD(A.priority, 'Urgent', 'High', 'Normal', 'Low'), A.due_date ASC, A.plan_id DESC
		")->result_array();

		$result['grade'] = $this->Base->get_all_grade();
		$result['all_designs'] = $this->db->query("
			SELECT id, design_code, design_name, stage_no, stage_label, is_fg_sellable,
			       fg_product_id, material_type, grade_id, grade_name, construction,
			       nominal_dia_mm, total_wires, calc_wt_per_mtr_gm, lay_length_mm, recommended_machine_type
			FROM product_design
			WHERE status = 'Active'
			ORDER BY stage_no ASC, material_type ASC, nominal_dia_mm ASC, design_code ASC
		")->result_array();

		if (strlen($this->uri->segment(3)) > 0) {
			$id = (int)$this->uri->segment(3);
			$result['res2'] = $this->db->get_where('production_entry', array('entry_id' => $id))->result_array();
			if (!empty($result['res2'][0]['plan_id'])) {
				$pid = (int)$result['res2'][0]['plan_id'];
				$found = false;
				foreach ($result['active_plans'] as $ap) {
					if ((int)$ap['plan_id'] === $pid) { $found = true; break; }
				}
				if (!$found) {
					$ep = $this->db->get_where('production_plan', array('plan_id' => $pid))->row_array();
					if (!empty($ep)) array_unshift($result['active_plans'], $ep);
				}
			}
		}

		$this->load->view('production/rope/entry', $result);
	}//function close

	// AJAX: Inspect Open Running Plan + Product Design BOM for an FG Product + Grade
	public function check_open_plan_and_design()
	{
		$this->load->model('Productdesignmodel');
		$out_product_id  = intval($this->input->post('out_product_id'));
		$grade_id        = intval($this->input->post('grade_id'));
		$material_grade  = trim((string)$this->input->post('material_grade'));
		$exclude_plan_id = intval($this->input->post('exclude_plan_id'));
		$explicit_did    = intval($this->input->post('design_id'));

		if ($grade_id <= 0 && $material_grade !== '') {
			$grade_id = $this->Storemodel->resolve_grade_id_from_product(0, 0, $material_grade);
		}

		// 1. Check Open / Running Plan for the exact same Product + Grade
		$open_plan = null;
		if ($out_product_id > 0) {
			$this->db->select('plan_id, plan_code, status, target_qty, produced_qty, target_mtrs, customer_name, order_ref, mc_id, grade_id, due_date, priority, design_id');
			$this->db->from('production_plan');
			$this->db->where('out_product_id', $out_product_id);
			if ($grade_id > 0) {
				$this->db->where('grade_id', $grade_id);
			}
			$this->db->where_not_in('status', array('Completed', 'Cancelled'));
			if ($exclude_plan_id > 0) {
				$this->db->where('plan_id !=', $exclude_plan_id);
			}
			$this->db->order_by("FIELD(status, 'Running', 'Planned', 'QC Pending', 'On Hold')", '', FALSE);
			$this->db->order_by('plan_id', 'DESC');
			$open_plan = $this->db->limit(1)->get()->row_array();
			if (!empty($open_plan)) {
				$open_plan['linked_count'] = (int)$this->db->where('plan_id', (int)$open_plan['plan_id'])->count_all_results('plan_order_map');
			}
		}

		// 2. Lookup Product Design BOM (explicit design_id OR best match for FG + Grade)
		$design_data = null;
		$design_row = null;
		if ($explicit_did > 0) {
			$design_row = $this->db->get_where('product_design', array('id' => $explicit_did))->row_array();
		} elseif ($out_product_id > 0) {
			$design_row = $this->Productdesignmodel->find_best_design_for_fg($out_product_id, $grade_id);
		}

		if (!empty($design_row['id'])) {
			$this->load->model('Traceabilitymodel');
			$exploded = $this->Productdesignmodel->explode_design((int)$design_row['id']);
			if (!empty($exploded)) {
				// Pick heaviest RM wire as primary in_product_id hint & resolve active RM Heat/Lot No. + live tested RM lots!
				$primary_rm_id = 0;
				$max_wt = -1;
				$rm_heats_found = array();
				$entry_gname_hint = $material_grade;
				if ($grade_id > 0) {
					$grow_h = $this->db->select('name')->get_where('product_grade', array('id' => $grade_id))->row_array();
					if (!empty($grow_h['name'])) $entry_gname_hint = trim((string)$grow_h['name']);
				}
				$d_mat_h = !empty($exploded['design']['material_type']) ? $exploded['design']['material_type'] : '';
				$resolved_rm_ids = array();
				foreach (($exploded['rm_breakdown'] ?? []) as &$rm) {
					$res_rm_h = $this->Productdesignmodel->resolve_rm_product((int)$rm['rm_product_id'], $d_mat_h, $rm['wire_dia_mm'], $entry_gname_hint, $rm['rm_name'], $grade_id);
					if (!empty($res_rm_h['product_id'])) {
						$rm['rm_product_id'] = (int)$res_rm_h['product_id'];
						$rm['rm_name'] = $res_rm_h['name'];
					}
					if ((int)$rm['rm_product_id'] > 0) {
						$resolved_rm_ids[] = (int)$rm['rm_product_id'];
					}
					if ((float)$rm['wt_per_mtr_gm'] > $max_wt) {
						$max_wt = (float)$rm['wt_per_mtr_gm'];
						$primary_rm_id = (int)$rm['rm_product_id'];
					}
					$rm['available_lots'] = $this->Traceabilitymodel->get_available_rm_lots_for_product((int)$rm['rm_product_id'], $grade_id, (float)$rm['wire_dia_mm'], $d_mat_h);
					$hn_c = $this->resolve_latest_rm_heat_for_product((int)$rm['rm_product_id'], $grade_id);
					if ($hn_c !== '' && !in_array($hn_c, $rm_heats_found, true)) {
						$rm_heats_found[] = $hn_c;
					}
				}
				unset($rm);

				// Refresh live Store & WIP balances AFTER resolve_rm_product mapped rm_product_id (so newly resolved RM IDs never show 0.0 Kg!)
				if (!empty($resolved_rm_ids)) {
					$this->Storemodel->consolidate_duplicate_stock_rows();
					$live_store_map = $this->Productdesignmodel->get_rm_store_stock_map($resolved_rm_ids);
					$live_wip_map   = $this->Productdesignmodel->get_rm_wip_stock_map($resolved_rm_ids);
					foreach (($exploded['rm_breakdown'] ?? []) as &$rm2) {
						$rpid2 = (int)$rm2['rm_product_id'];
						if ($rpid2 > 0) {
							$rm2['store_stock'] = $live_store_map[$rpid2] ?? 0.0;
							$rm2['wip_stock']   = $live_wip_map[$rpid2] ?? 0.0;
						}
					}
					unset($rm2);
					if (!empty($exploded['design']['items'])) {
						foreach ($exploded['design']['items'] as &$dit) {
							if (($dit['component_source'] ?? '') === 'RM') {
								$res_it = $this->Productdesignmodel->resolve_rm_product((int)$dit['rm_product_id'], $d_mat_h, $dit['wire_dia_mm'], $entry_gname_hint, $dit['component_label'], $grade_id);
								$ipid = !empty($res_it['product_id']) ? (int)$res_it['product_id'] : (int)$dit['rm_product_id'];
								if ($ipid > 0) {
									$dit['rm_product_id'] = $ipid;
									$dit['wip_stock']     = $live_wip_map[$ipid] ?? 0.0;
									$dit['store_stock']   = $live_store_map[$ipid] ?? 0.0;
								}
							}
						}
						unset($dit);
					}
				}
				$exploded['primary_rm_id'] = $primary_rm_id;
				$exploded['active_rm_heat'] = implode(', ', $rm_heats_found);
				$fg_pid_adv = $out_product_id > 0 ? $out_product_id : intval($exploded['design']['fg_product_id'] ?? 0);
				$exploded['recipe_advisor'] = $this->Traceabilitymodel->get_product_recipe_advisor($fg_pid_adv, $grade_id, 0, (int)$design_row['id']);
				$design_data = $exploded;
			}
		}

		header('Content-Type: application/json');
		echo json_encode(array(
			'open_plan' => $open_plan ?: null,
			'design'    => $design_data ?: null,
		));
	}

	public function get_plans_for_rope_machine()
	{
		$mc_id = intval($this->input->post('mc_id'));
		$plans = $this->db->query("
			SELECT A.*, P_in.name AS in_name, P_out.name AS out_name, G.name AS gname,
			       COALESCE((SELECT SUM(S.weight) FROM stock S WHERE S.stock_dept = 'WIP' AND S.product_id > 0 AND S.product_id = A.in_product_id), 0) AS wip_rm_kg
			FROM production_plan A
			LEFT JOIN product P_in ON P_in.product_id = A.in_product_id
			LEFT JOIN product P_out ON P_out.product_id = A.out_product_id
			LEFT JOIN product_grade G ON G.id = A.grade_id
			WHERE A.status NOT IN ('Completed', 'Cancelled')
			ORDER BY FIELD(A.priority, 'Urgent', 'High', 'Normal', 'Low'), A.due_date ASC, A.plan_id DESC
		")->result_array();

		$assigned = array();
		$others = array();
		foreach ($plans as $p) {
			$m_ids = array_filter(explode(',', (string)$p['mc_id']));
			if ($mc_id > 0 && in_array((string)$mc_id, $m_ids)) {
				$assigned[] = $p;
			} else {
				$others[] = $p;
			}
		}

		header('Content-Type: application/json');
		echo json_encode(array('assigned' => $assigned, 'others' => $others));
	}

	//list search — Rope & Strand Production Report
	public function list()
	{
		$this->load->model('Maintenancemodel');
		$result['bd_map'] = $this->Maintenancemodel->get_live_machine_breakdown_map();
		$result['machines_list'] = $this->db->query("
			SELECT mc_id, name, process_stage, status
			FROM machine_list
			WHERE status IN ('Working', 'Under Maintenance') AND hide_status = 0
			  AND process_stage NOT IN ('Testing / QC', 'Utility / Auxiliary')
			ORDER BY CAST(order_list AS UNSIGNED) ASC, mc_id ASC
		")->result_array();

		$result['employees'] = $this->db->query("
			SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
			FROM employee
			WHERE emp_code != ''
			ORDER BY first_name ASC, emp_code ASC
		")->result_array();

		if (isset($_REQUEST['search1'])) {
			$where = "";
			if (!empty($_REQUEST['mc_id'])) {
				$mc_id = (int)$_REQUEST['mc_id'];
				$where .= " AND A.mc_id = $mc_id ";
			}
			if (!empty($_REQUEST['shift'])) {
				$shift = $this->db->escape_str(trim($_REQUEST['shift']));
				$where .= " AND A.shift = '$shift' ";
			}
			if (!empty($_REQUEST['operation'])) {
				$op = $this->db->escape_str(trim($_REQUEST['operation']));
				$where .= " AND A.operation = '$op' ";
			}
			if (!empty($_REQUEST['stock_target'])) {
				$st = $this->db->escape_str(trim($_REQUEST['stock_target']));
				$where .= " AND A.stock_target = '$st' ";
			}
			if (!empty($_REQUEST['operator_id'])) {
				$oid = $this->db->escape_str(trim($_REQUEST['operator_id']));
				$where .= " AND A.operator_id = '$oid' ";
			}
			if (!empty($_REQUEST['helper_id'])) {
				$hid = $this->db->escape_str(trim($_REQUEST['helper_id']));
				$where .= " AND A.helper_id = '$hid' ";
			}
			if (!empty($_REQUEST['search_text'])) {
				$q = $this->db->escape_like_str(trim($_REQUEST['search_text']));
				$where .= " AND (A.spec_label LIKE '%$q%' OR A.construction LIKE '%$q%' OR A.material_grade LIKE '%$q%' OR P.plan_code LIKE '%$q%' OR P.order_ref LIKE '%$q%' OR P.customer_name LIKE '%$q%' OR A.remarks LIKE '%$q%') ";
			}

			$search_date1 = '';
			$search_date2 = '';
			if (!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND A.entry_date BETWEEN '$search_date1' AND '$search_date2' ";
			} elseif (!empty($_REQUEST['search_date1'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$where .= " AND A.entry_date >= '$search_date1' ";
			} elseif (!empty($_REQUEST['search_date2'])) {
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND A.entry_date <= '$search_date2' ";
			}

			$where .= " ORDER BY A.entry_date DESC, A.entry_id DESC ";
			$result['fdate'] = $search_date1;
			$result['tdate'] = $search_date2;
			$result['res2'] = $this->Productionmodel->get_all_production_with_search($where);
			$this->load->view('production/show_table', $result);
		} else {
			$fdate = date('Y-m-01');
			$tdate = date('Y-m-d');
			$result['fdate'] = $fdate;
			$result['tdate'] = $tdate;
			$where = " AND A.entry_date BETWEEN '$fdate' AND '$tdate' ORDER BY A.entry_date DESC, A.entry_id DESC ";
			$result['res2'] = $this->Productionmodel->get_all_production_with_search($where);
			$this->load->view('production/show', $result);
		}
	}

	//Rope list unified with Production/list
	public function ropelist()
	{
		$this->list();
	}


	//liest2 search
	public function list2()
	{
		if(isset($_REQUEST['search1']))
		{
			if(!empty($_REQUEST['search_date1']))
			{
				$search_date= $this->Base->change_date_ymd($_REQUEST['search_date1']);
			}
			else
			{
				$search_date = $this->Base->add_no_of_days_in_date_ymd(date("Y-m-d"),'-1');
			}
			$this->Productionmodel->create_production_report_on_date($search_date);
		}
		else
		{
			$result['search_date'] = $this->Base->add_no_of_days_in_date_ymd(date("Y-m-d"),'-1');
			$this->load->view('production/show2',$result);
		}//search
	}//function close


	


	public function save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}
		//if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{$dept='';}
		if(isset($_REQUEST['entry_date'])){$entry_date=$this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date='';}
		if(isset($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];}else{$mc_no='';}
		if(isset($_REQUEST['mc_speed'])){$mc_speed=$_REQUEST['mc_speed'];}else{$mc_speed='';}
		
		if(isset($_REQUEST['in_item'])){$in_product_id=$_REQUEST['in_item'];}else{$in_product_id='';}
		if(isset($_REQUEST['grade'])){$grade=$_REQUEST['grade'];}else{$grade='';}
		if(isset($_REQUEST['product_type'])){$product_type=$_REQUEST['product_type'];}else{$product_type='';}
		if(isset($_REQUEST['out_item']))
		{
			$out_product_id=$_REQUEST['out_item'];
			$out2 = $this->Productmodel->get_product_data_with_id($out_product_id);
			$out_product_size = $out2[0]['size'];
		}else{$out_product_id='';$out_product_size='';}
		
		if(isset($_REQUEST['unit1'])){$unit1=$_REQUEST['unit1'];}else{$unit1='';}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{$remarks='';}
		
		if(isset($_REQUEST['shift1'])){$shift1=$_REQUEST['shift1'];}else{$shift1='';}
		if(isset($_REQUEST['shift_hours1'])){$shift_hours1=$_REQUEST['shift_hours1'];}else{$shift_hours1='12';}
		if(isset($_REQUEST['no_of_spool1'])){$no_of_spool1=$_REQUEST['no_of_spool1'];}else{$no_of_spool1='';}
		if(isset($_REQUEST['qty1'])){$qty1=$_REQUEST['qty1'];}else{$qty1='';}
		if(isset($_REQUEST['operator1'])){$operator1=$_REQUEST['operator1'];}else{$operator1='';}
		if(isset($_REQUEST['down_type1'])){$down_type1=$_REQUEST['down_type1'];}else{$down_type1='';}
		if(isset($_REQUEST['down_reason1'])){$down_reason1=$_REQUEST['down_reason1'];}else{$down_reason1='';}
		if(isset($_REQUEST['down_total_time1'])){$down_total_time1=$_REQUEST['down_total_time1'];}else{$down_total_time1=0;}

		if(isset($_REQUEST['shift2'])){$shift2=$_REQUEST['shift2'];}else{$shift2='';}
		if(isset($_REQUEST['shift_hours2'])){$shift_hours2=$_REQUEST['shift_hours2'];}else{$shift_hours2='12';}
		if(isset($_REQUEST['no_of_spool2'])){$no_of_spool2=$_REQUEST['no_of_spool2'];}else{$no_of_spool2='';}
		if(isset($_REQUEST['qty2'])){$qty2=$_REQUEST['qty2'];}else{$qty2=0;}
		if(isset($_REQUEST['operator2'])){$operator2=$_REQUEST['operator2'];}else{$operator2='';}
		if(isset($_REQUEST['down_type2'])){$down_type2=$_REQUEST['down_type2'];}else{$down_type2='';}
		if(isset($_REQUEST['down_reason2'])){$down_reason2=$_REQUEST['down_reason2'];}else{$down_reason2='';}
		if(isset($_REQUEST['down_total_time2'])){$down_total_time2=$_REQUEST['down_total_time2'];}else{$down_total_time2='0';}

		if(isset($_REQUEST['helper1'])){$helper1=$_REQUEST['helper1'];}else{$helper1='';}
		if(isset($_REQUEST['running_hours_1'])){$running_hours_1=$_REQUEST['running_hours_1'];}else{$running_hours_1='';}
		
		if(isset($_REQUEST['helper2'])){$helper2=$_REQUEST['helper2'];}else{$helper2='';}
		if(isset($_REQUEST['running_hours_2'])){$running_hours_2=$_REQUEST['running_hours_2'];}else{$running_hours_2='';}

		if(isset($_REQUEST['stage1'])){$stage1=$_REQUEST['stage1'];}else{$stage1='';}
		if(isset($_REQUEST['stage2'])){$stage2=$_REQUEST['stage2'];}else{$stage2='';}

		
		//check input product is real
		if(!empty($this->Productmodel->get_product_data_with_id($in_product_id))){}else{echo "Not Save. Base size not found in Product";exit;}
		//check output product is real
		if(!empty($this->Productmodel->get_product_data_with_id($out_product_id))){}else{echo "Not Save. Finish size not found in Product";exit;}
		
		//check in WIP
		//do function
		
		
		//total qty
		$total_spool = (int)$no_of_spool1 + (int)$no_of_spool2;
		$total_qty = (int)$qty1 + (int)$qty2;


		//get eff of product shift A
		//$effi1 = $this->Machinemodel->calculate_machine_eff($mc_no,$out_product_id,$qty1,$running_hours_1);
		$running_hours_1 = (float)$shift_hours1-(float)$down_total_time1;
		$effi1 = $this->Base->get_eff((int)$qty1,$out_product_size,$mc_speed,'A',$running_hours_1);
		
		//get eff of product shift B
		if($qty2>0)
		{
			//$effi2 = $this->Machinemodel->calculate_machine_eff($mc_no,$out_product_id,$qty2,$running_hours_2);
			$running_hours_2 = (float)$shift_hours2-(float)$down_total_time2;
			$effi2 = $this->Base->get_eff((int)$qty2,$out_product_size,$mc_speed,'B',$running_hours_2);
			//if($effi2>0){if($effi1>0){$total_eff = round(($effi1 + $effi2)/2);}else{$total_eff = $effi2;}  }else{$total_eff = $effi1;}
		}
		else
		{
			$effi2 = 0;
			//$total_eff = $effi1; 
		}


		// Calculate total_eff
		if ($effi1 > 0 && $effi2 > 0) {
			$total_eff = round(($effi1 + $effi2) / 2);
		} else {
			$total_eff = max($effi1, $effi2, 0);
		}

		

		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['mc_no']))
		{
			$data=array(
						'entry_date'=>"$entry_date",
						'mc_id'=>"$mc_no",
						'mc_speed'=>"$mc_speed",
						'in_product_id'=>"$in_product_id",
						'grade'=>"$grade",
						'product_type'=>"$product_type",
						'out_product_id'=>"$out_product_id",
						'unit_id'=>"$unit1",
						'remarks'=>"$remarks",
						
						'shift1'=>"$shift1",
						'shift_hours1'=>"$shift_hours1",
						'no_of_spool1'=>"$no_of_spool1",
						'qty1'=>"$qty1",
						'operator_id_1'=>"$operator1",
						'down_type1'=>"$down_type1",
						'down_reason1'=>"$down_reason1",
						'down_total_time1'=>"$down_total_time1",
						'effi1'=>"$effi1",
						
						'shift2'=>"$shift2",
						'shift_hours2'=>"$shift_hours2",
						'no_of_spool2'=>"$no_of_spool2",
						'qty2'=>"$qty2",
						'operator_id_2'=>"$operator2",
						'down_type2'=>"$down_type2",
						'down_reason2'=>"$down_reason2",
						'down_total_time2'=>"$down_total_time2",
						'effi2'=>"$effi2",

						'helper1'=>"$helper1",
						'running_hours_1'=>"$running_hours_1",
						'helper2'=>"$helper2",
						'running_hours_2'=>"$running_hours_2",
						
						'total_spool'=>"$total_spool",
						'total_qty'=>"$total_qty",
						'total_eff'=>"$total_eff",
						
						'stage1'=>"$stage1",
						'stage2'=>"$stage2",
						
						
						'save_by'=>"$user_email",
						'save_date'=>"$today",
					);
			$production_id = $this->Mymodel->insertdata_withid('production_entry',$data);	
			/* 
			//Update machine tool life
			//Update WIP
			$this->Wip->wip_sub($in_product_id,$in_lotno,$grade,$qty,$in_item_size,$unit1);//sub	
			
			$wip_id=$this->Wip->wip_save_from_issue($out_product_id,$out_lotno,$grade,$qty,$out_item_size,$unit1);//add	
			if($wip_id>0)
			{
				$data=array(
								'stage'=>"$stage",
							);
				$where3=" wip_id='$wip_id' ";
				$this->db->update('wip_wire',$data,$where3);
			}
			*/
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['id']) and !empty($_REQUEST['mc_no']))
		{
			$data=array(
						'entry_date'=>"$entry_date",
						'mc_id'=>"$mc_no",
						'mc_speed'=>"$mc_speed",
						'in_product_id'=>"$in_product_id",
						'grade'=>"$grade",
						'product_type'=>"$product_type",
						'out_product_id'=>"$out_product_id",
						'unit_id'=>"$unit1",
						'remarks'=>"$remarks",
						
						'shift1'=>"$shift1",
						'shift_hours1'=>"$shift_hours1",
						'no_of_spool1'=>"$no_of_spool1",
						'qty1'=>"$qty1",
						'operator_id_1'=>"$operator1",
						'down_type1'=>"$down_type1",
						'down_reason1'=>"$down_reason1",
						'down_total_time1'=>"$down_total_time1",
						'effi1'=>"$effi1",
						
						'shift2'=>"$shift2",
						'shift_hours2'=>"$shift_hours2",
						'no_of_spool2'=>"$no_of_spool2",
						'qty2'=>"$qty2",
						'operator_id_2'=>"$operator2",
						'down_type2'=>"$down_type2",
						'down_reason2'=>"$down_reason2",
						'down_total_time2'=>"$down_total_time2",
						'effi2'=>"$effi2",
						
						'helper1'=>"$helper1",
						'running_hours_1'=>"$running_hours_1",
						'helper2'=>"$helper2",
						'running_hours_2'=>"$running_hours_2",
						
						'total_spool'=>"$total_spool",
						'total_qty'=>"$total_qty",
						'total_eff'=>"$total_eff",

						'stage1'=>"$stage1",
						'stage2'=>"$stage2",
						
						'update_by'=>"$user_email",
						'update_date'=>"$today",
					);
				$where=array('production_id'=>"$id");   
				$this->Mymodel->update('production_entry',$data,$where);
				echo "Update";
		}
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	}//function close



	
	// Helper: Match active RM / FG product_id when entry has no explicit linked product_id
	private function resolve_rope_product_id($type, $name_hint, $size_hint, $mat_grade_hint)
	{
		$name_hint = trim((string)$name_hint);
		if ($name_hint !== '') {
			$exact = $this->db->query("SELECT product_id, name FROM product WHERE status = 'Active' AND LOWER(TRIM(name)) = LOWER(?) LIMIT 1", array($name_hint))->row_array();
			if (!empty($exact)) return $exact;
		}

		$types = ($type === 'RM') ? array('RM', 'Raw Material') : array('FG', 'Finished Goods');
		$size_clean = '';
		if (preg_match('/(\d+(?:\.\d+)?)/', (string)$size_hint, $sm)) {
			$size_clean = number_format(floatval($sm[1]), 2, '.', '');
		}
		if ($size_clean === '' && preg_match('/(\d+(?:\.\d+)?)/', $name_hint, $sm2)) {
			$size_clean = number_format(floatval($sm2[1]), 2, '.', '');
		}

		$mg = strtoupper(trim((string)$mat_grade_hint));
		$mat_token = (strpos($mg, 'GI') !== false || stripos($name_hint, 'GI') !== false) ? 'GI' : 'SS';
		$grade_token = '';
		foreach (array('G304', 'G316', '38B', '51A', '52A', '52B', '62A', '62B') as $gc) {
			if (strpos($mg, $gc) !== false || stripos($name_hint, $gc) !== false) {
				$grade_token = $gc;
				break;
			}
		}

		if ($type === 'RM' && $size_clean !== '') {
			if ($grade_token !== '') {
				$row = $this->db->where_in('product_type', $types)
					->where('status', 'Active')
					->where('size', $size_clean)
					->like('name', $mat_token)
					->like('name', $grade_token)
					->limit(1)->get('product')->row_array();
				if (!empty($row)) return $row;
			}
		} elseif ($type === 'FG' && $size_clean !== '') {
			$row = $this->db->where_in('product_type', $types)
				->where('status', 'Active')
				->where('size', $size_clean)
				->like('name', $mat_token)
				->limit(1)->get('product')->row_array();
			if (!empty($row)) return $row;
		}
		return array();
	}

	// Helper: Adjust WIP / FG stock for Rope & Strand Production (1-to-1 synced with Storemodel::update_wip_stock)
	private function adjust_rope_stock($action, $product_id, $spec_label, $size, $grade_id, $qty_kg, $spools, $dept, $spool_coil, $entry_date, $remarks)
	{
		$qty_kg = round(floatval($qty_kg), 2);
		$spools = intval($spools);
		$product_id = intval($product_id);
		$grade_id = $this->Storemodel->resolve_grade_id_from_product($product_id, $grade_id, $spec_label);
		if ($qty_kg <= 0) return array('actual_kg' => 0.0, 'actual_spools' => 0);

		$cat_id = 0;
		$unit_id = 1;
		$is_rm_prod = false;
		if ($product_id > 0) {
			$p = $this->db->get_where('product', array('product_id' => $product_id))->row_array();
			if (!empty($p)) {
				$cat_id = intval($p['category_id']);
				$unit_id = intval($p['unit_id']) ?: 1;
				$is_rm_prod = in_array(strtoupper(trim((string)($p['product_type'] ?? ''))), array('RM', 'RAW MATERIAL'), true);
				if ($size === '' && !empty($p['size'])) $size = $p['size'];
				if ($spec_label === '' && !empty($p['name'])) $spec_label = $p['name'];
			}
		}

		if ($product_id > 0) {
			$this->Storemodel->consolidate_duplicate_stock_rows($product_id, $dept);
			// Match exact (stock_dept, product_id, grade_id) key, then any row for same RM product_id so Bobbin/Coil rows never split!
			$where_stk = array('product_id' => $product_id, 'stock_dept' => $dept, 'grade_id' => $grade_id);
			$existing = $this->db->get_where('stock', $where_stk)->row_array();
			if (empty($existing) && ($is_rm_prod || $grade_id > 0)) {
				$existing = $this->db->order_by('weight', 'DESC')->get_where('stock', array('product_id' => $product_id, 'stock_dept' => $dept))->row_array();
			}
		} else {
			$where_stk = array('product_id' => 0, 'spec_label' => $spec_label, 'stock_dept' => $dept, 'grade_id' => $grade_id);
			$existing = $this->db->get_where('stock', $where_stk)->row_array();
			if (empty($existing) && $grade_id > 0) {
				$existing = $this->db->get_where('stock', array('product_id' => 0, 'spec_label' => $spec_label, 'stock_dept' => $dept))->row_array();
			}
		}

		$eff_pack = !empty($existing['spool_coil']) ? trim((string)$existing['spool_coil']) : ($spool_coil ?: ($is_rm_prod ? 'Coil' : 'Reel'));

		$delta_wt = ($action === 'ADD') ? $qty_kg : -$qty_kg;
		$delta_sp = ($action === 'ADD') ? $spools : -$spools;
		$uid = intval($this->session->userdata('login_emp_id'));
		$actual_wt = 0.0;
		$actual_sp = 0;

		if (!empty($existing)) {
			// Never allow WIP / FG stock weight or reels/coils to go below 0
			$prev_wt = round(floatval($existing['weight']), 2);
			$prev_sp = intval($existing['no_of_coils']);
			$new_wt = max(0, round($prev_wt + $delta_wt, 2));
			$new_sp = max(0, $prev_sp + $delta_sp);
			$actual_wt = round(abs($new_wt - $prev_wt), 2);
			$actual_sp = abs($new_sp - $prev_sp);
			$upd = array(
				'weight' => $new_wt,
				'no_of_coils' => $new_sp,
				'update_by' => $uid,
				'update_date' => date('Y-m-d H:i:s'),
			);
			if ($spec_label !== '' && empty($existing['spec_label'])) $upd['spec_label'] = $spec_label;
			if ($grade_id > 0 && intval($existing['grade_id']) === 0) $upd['grade_id'] = $grade_id;
			$this->db->update('stock', $upd, array('stock_id' => $existing['stock_id']));
		} elseif ($action === 'ADD') {
			// Only insert new stock row on ADD (never create phantom 0-Kg rows on SUB!)
			$init_wt = max(0, round($delta_wt, 2));
			$init_sp = max(0, $delta_sp);
			$actual_wt = $init_wt;
			$actual_sp = $init_sp;
			$this->db->insert('stock', array(
				'product_id' => $product_id,
				'spec_label' => $spec_label,
				'stock_dept' => $dept,
				'size' => $size,
				'dia' => $size,
				'oil' => '',
				'spool_coil' => $eff_pack,
				'grade_id' => $grade_id,
				'product_type_id' => $cat_id,
				'no_of_coils' => $init_sp,
				'weight' => $init_wt,
				'unit' => $unit_id,
				'save_by' => $uid,
				'save_date' => date('Y-m-d H:i:s'),
				'update_by' => 0,
				'update_date' => '0000-00-00 00:00:00',
			));
		}

		$this->db->insert('stock_inout', array(
			'product_id' => $product_id,
			'spec_label' => $spec_label,
			'inout' => ($action === 'ADD') ? 'IN' : 'OUT',
			'in_from' => ($action === 'ADD') ? 'Production' : $dept,
			'out_to' => ($action === 'ADD') ? $dept : 'Production',
			'entry_date' => $entry_date ?: date('Y-m-d'),
			'stock_dept' => $dept,
			'size' => $size,
			'dia' => $size,
			'oil' => '',
			'spool_coil' => $eff_pack,
			'grade_id' => $grade_id,
			'product_type_id' => $cat_id,
			'no_of_coils' => $spools,
			'weight' => $qty_kg,
			'unit' => $unit_id,
			'remarks' => $remarks,
			'save_by' => $uid,
			'save_date' => date('Y-m-d H:i:s'),
			'update_by' => 0,
			'update_date' => '0000-00-00 00:00:00',
		));

		return array('actual_kg' => $actual_wt, 'actual_spools' => $actual_sp);
	}

	private function sync_plan_totals_from_entries($plan_id)
	{
		$plan_id = intval($plan_id);
		if ($plan_id <= 0) return;
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) return;

		// For Finish plans, count FG output toward final produced_qty so intermediate Stage-1 WIP entries don't double-count
		$is_finish_plan = (empty($plan['operation']) || $plan['operation'] === 'Finish');
		if ($is_finish_plan) {
			$row = $this->db->query("
				SELECT
					COALESCE(SUM(CASE WHEN stock_target = 'FG' THEN total_qty ELSE 0 END), 0) AS fg_kg,
					COALESCE(SUM(CASE WHEN stock_target = 'FG' THEN qty_in_meter ELSE 0 END), 0) AS fg_m,
					COALESCE(SUM(total_qty), 0) AS any_kg
				FROM production_entry WHERE plan_id = $plan_id
			")->row_array();
			$prod_kg = floatval($row['fg_kg']);
			$prod_m  = floatval($row['fg_m']);
			$any_kg  = floatval($row['any_kg']);
		} else {
			$row = $this->db->query("
				SELECT COALESCE(SUM(total_qty),0) AS tot_kg, COALESCE(SUM(qty_in_meter),0) AS tot_m
				FROM production_entry WHERE plan_id = $plan_id
			")->row_array();
			$prod_kg = floatval($row['tot_kg']);
			$prod_m  = floatval($row['tot_m']);
			$any_kg  = $prod_kg;
		}

		$status = $plan['status'];
		if ($prod_kg >= floatval($plan['target_qty']) && floatval($plan['target_qty']) > 0) {
			$status = 'Completed';
		} elseif ($any_kg > 0) {
			$status = 'Running';
		} elseif ($status === 'Running' || $status === 'Completed') {
			$status = 'Planned';
		}

		$upd = array(
			'produced_qty' => $prod_kg,
			'produced_mtrs' => $prod_m,
			'status' => $status,
		);
		if ($any_kg > 0) {
			if ($plan['item_category'] === 'Rope') {
				$upd['stage_stranding'] = ($prod_kg > 0) ? 'Done' : 'In Progress';
				$upd['stage_closing']   = ($status === 'Completed') ? 'Done' : ($prod_kg > 0 ? 'In Progress' : $plan['stage_closing']);
			} else {
				$upd['stage_stranding'] = ($status === 'Completed') ? 'Done' : 'In Progress';
			}
		}

		$this->db->update('production_plan', $upd, array('plan_id' => $plan_id));

		if (!empty($plan['mc_id'])) {
			foreach (array_filter(explode(',', $plan['mc_id'])) as $mid) {
				$this->recalculate_plan_times($mid);
			}
		}
	}

	// Helper: Reverse previously recorded BOM stock transactions on Edit or Delete
	private function reverse_rope_bom_stock($old_entry, $reason_prefix)
	{
		$bom_json = !empty($old_entry['bom_consumption_json']) ? json_decode($old_entry['bom_consumption_json'], true) : null;
		$edate = !empty($old_entry['entry_date']) ? $old_entry['entry_date'] : date('Y-m-d');
		if (is_array($bom_json) && !empty($bom_json)) {
			foreach ($bom_json as $mv) {
				$rev_act = (isset($mv['action']) && $mv['action'] === 'ADD') ? 'SUB' : 'ADD';
				$rev_kg = array_key_exists('actual_kg', $mv) ? floatval($mv['actual_kg']) : floatval($mv['qty_kg'] ?? 0);
				$rev_sp = array_key_exists('actual_spools', $mv) ? intval($mv['actual_spools']) : intval($mv['spools'] ?? 0);
				if ($rev_kg <= 0 && $rev_sp <= 0) continue;
				$this->adjust_rope_stock(
					$rev_act,
					intval($mv['product_id'] ?? 0),
					(string)($mv['spec_label'] ?? ''),
					(string)($mv['size'] ?? ''),
					intval($mv['grade_id'] ?? 0),
					$rev_kg,
					$rev_sp,
					(string)($mv['dept'] ?? 'WIP'),
					(string)($mv['spool_coil'] ?? 'Reel'),
					$edate,
					$reason_prefix
				);
			}
			return true;
		}
		return false;
	}

	// Helper: Auto-resolve latest active RM Heat / Lot No. for an RM wire product_id (WIP stock -> Store Issue -> Incoming RM QC)
	private function resolve_latest_rm_heat_for_product($rm_pid, $grade_id = 0)
	{
		$rm_pid = intval($rm_pid);
		if ($rm_pid <= 0) return '';

		// 1. Active WIP stock.lot_no
		if ($this->db->table_exists('stock') && $this->db->field_exists('lot_no', 'stock')) {
			$wrow = $this->db->query("
				SELECT TRIM(lot_no) AS lot_no
				FROM stock
				WHERE stock_dept = 'WIP' AND product_id = ? AND TRIM(COALESCE(lot_no,'')) != ''
				ORDER BY (CAST(weight AS DECIMAL(12,2)) > 0) DESC, update_date DESC, stock_id DESC
				LIMIT 1
			", array($rm_pid))->row_array();
			if (!empty($wrow['lot_no'])) return $wrow['lot_no'];
		}

		// 2. Latest Store Issue Slip lotno
		if ($this->db->table_exists('indent_store_req_details') && $this->db->table_exists('indent_store_req')) {
			$irow = $this->db->query("
				SELECT TRIM(D.lotno) AS lotno
				FROM indent_store_req_details D
				INNER JOIN indent_store_req R ON R.indent_store_req_id = D.indent_store_req_id
				WHERE D.product_id = ? AND TRIM(COALESCE(D.lotno,'')) != '' AND LOWER(TRIM(D.lotno)) != 'none'
				ORDER BY R.entry_date DESC, D.details_id DESC
				LIMIT 1
			", array($rm_pid))->row_array();
			if (!empty($irow['lotno'])) return $irow['lotno'];
		}

		// 3. Latest Active Incoming RM QC heat_no (or coil heat_no)
		if ($this->db->table_exists('qc_rm_inspection')) {
			$qrow = $this->db->query("
				SELECT id, TRIM(heat_no) AS heat_no
				FROM qc_rm_inspection
				WHERE product_id = ? AND status = 'Active' AND overall_status != 'Reject'
				ORDER BY inspection_date DESC, id DESC
				LIMIT 1
			", array($rm_pid))->row_array();
			if (!empty($qrow)) {
				if (!empty($qrow['heat_no'])) return $qrow['heat_no'];
				if ($this->db->table_exists('qc_rm_inspection_coils')) {
					$crow = $this->db->query("
						SELECT TRIM(heat_no) AS heat_no
						FROM qc_rm_inspection_coils
						WHERE rm_qc_id = ? AND TRIM(COALESCE(heat_no,'')) != ''
						ORDER BY id ASC LIMIT 1
					", array(intval($qrow['id'])))->row_array();
					if (!empty($crow['heat_no'])) return $crow['heat_no'];
				}
			}
		}

		return '';
	}

	public function rope_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');

		$id = intval($this->input->post('id'));
		$plan_id = intval($this->input->post('plan_id'));
		$entry_date_raw = trim((string)$this->input->post('entry_date'));
		$entry_date = !empty($entry_date_raw) ? $this->Base->change_date_ymd($entry_date_raw) : date('Y-m-d');
		$mc_no = intval($this->input->post('mc_no'));
		$shift_raw = strtoupper(trim((string)$this->input->post('shift1')));
		$shift1 = (strpos($shift_raw, 'B') !== false) ? 'B' : 'A';
		$operation = trim((string)$this->input->post('operation')) ?: 'Finish';
		$item_category = trim((string)$this->input->post('item_category')) ?: 'Strand';
		$size = trim((string)$this->input->post('size'));
		$construction = trim((string)$this->input->post('construction'));
		$material_grade = trim((string)$this->input->post('material_grade')) ?: 'SS';
		$spec_label = trim((string)$this->input->post('spec_label'));
		$input_wire_dia = trim((string)$this->input->post('input_wire_dia'));

		$wt_mt = floatval($this->input->post('wt_mt'));
		$mc_speed = floatval($this->input->post('mc_speed'));
		$pitch = floatval($this->input->post('pitch'));
		$line_speed = floatval($this->input->post('line_speed'));
		if ($line_speed <= 0 && $mc_speed > 0 && $pitch > 0) $line_speed = round(($mc_speed * $pitch) / 1000, 2);
		$mc_capacity = floatval($this->input->post('mc_capacity'));
		if ($mc_capacity <= 0 && $line_speed > 0) $mc_capacity = round($line_speed * 60, 1);

		$shift_hours1 = floatval($this->input->post('shift_hours1')) ?: 11.5;
		$down_total_time1 = floatval($this->input->post('down_total_time1'));
		$running_hours_1 = max(0, round($shift_hours1 - $down_total_time1, 2));
		$target_mtrs = floatval($this->input->post('target'));
		if ($target_mtrs <= 0 && $mc_capacity > 0 && $running_hours_1 > 0) {
			$target_mtrs = round($mc_capacity * $running_hours_1, 0);
		}
		$qty_in_meter = floatval($this->input->post('qty_in_meter'));
		$qty_in_kg = floatval($this->input->post('qty_in_kg'));
		if ($qty_in_kg <= 0 && $qty_in_meter > 0 && $wt_mt > 0) $qty_in_kg = round(($wt_mt * $qty_in_meter) / 1000, 2);
		if ($qty_in_meter <= 0 && $qty_in_kg > 0 && $wt_mt > 0) $qty_in_meter = round(($qty_in_kg * 1000) / $wt_mt, 0);

		$eff1 = floatval($this->input->post('eff1'));
		if ($eff1 <= 0 && $target_mtrs > 0 && $qty_in_meter > 0) {
			$eff1 = round(($qty_in_meter * 100) / $target_mtrs, 1);
		}

		$no_of_spools = intval($this->input->post('no_of_spools'));
		$scrap = floatval($this->input->post('scrap'));
		$operator1 = trim((string)$this->input->post('operator1'));
		$helper1 = trim((string)$this->input->post('helper1'));
		$down_type1 = trim((string)$this->input->post('down_type1'));
		$down_reason1 = trim((string)$this->input->post('down_reason1'));
		$remarks = trim((string)$this->input->post('remarks'));
		$rm_heat_posted = ($this->input->post('rm_heat_nos') !== null);
		$rm_heat_nos_in = trim((string)$this->input->post('rm_heat_nos'));
		$allow_auto_heat = (!$rm_heat_posted || strtoupper($rm_heat_nos_in) === 'AUTO');
		if (strtoupper($rm_heat_nos_in) === 'AUTO') {
			$rm_heat_nos_in = '';
		}
		$stock_target = trim((string)$this->input->post('stock_target'));
		$design_id = intval($this->input->post('design_id'));
		$design_stage = intval($this->input->post('design_stage'));
		$bom_stock_mode = trim((string)$this->input->post('bom_stock_mode'));
		if (!in_array($bom_stock_mode, array('EXPLODE_RM', 'STAGE_BY_STAGE'), true)) {
			$bom_stock_mode = 'STAGE_BY_STAGE';
		}
		if ($stock_target === '') {
			$stock_target = ($operation === 'Finish' || $operation === 'Rewinding') ? 'FG' : 'WIP';
		}

		if ($mc_no <= 0) {
			echo "Select Machine.";
			return;
		}
		if ($qty_in_kg <= 0 && $qty_in_meter <= 0) {
			echo "Enter Produced Qty (Meters or Kgs).";
			return;
		}

		if ($spec_label === '') {
			$sp_parts = array();
			if ($size !== '') $sp_parts[] = $size . ' mm';
			$sp_parts[] = $item_category;
			if ($construction !== '') $sp_parts[] = '(' . $construction . ')';
			if ($material_grade !== '') $sp_parts[] = $material_grade;
			$spec_label = implode(' ', $sp_parts);
		}

		$this->load->model('Productdesignmodel');
		$plan = ($plan_id > 0) ? $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array() : array();
		if ($design_id <= 0 && !empty($plan['design_id'])) {
			$design_id = intval($plan['design_id']);
		}
		$design_exploded = ($design_id > 0) ? $this->Productdesignmodel->explode_design($design_id) : null;
		if (!empty($design_exploded['design'])) {
			$d_hdr = $design_exploded['design'];
			$design_stage = intval($d_hdr['stage_no']);
			if ($d_hdr['is_fg_sellable'] === 'No' && $stock_target === 'FG') {
				$stock_target = 'WIP';
			}
		}

		$in_prod_id = !empty($plan['in_product_id']) ? intval($plan['in_product_id']) : 0;
		$out_prod_id = !empty($plan['out_product_id']) ? intval($plan['out_product_id']) : 0;
		if (!empty($design_exploded['design']) && intval($design_exploded['design']['fg_product_id']) > 0 && $design_exploded['design']['is_fg_sellable'] === 'Yes') {
			$out_prod_id = intval($design_exploded['design']['fg_product_id']);
		}
		if ($in_prod_id <= 0) {
			$rm_match = $this->resolve_rope_product_id('RM', $input_wire_dia, $input_wire_dia, $material_grade);
			if (!empty($rm_match['product_id'])) {
				$in_prod_id = intval($rm_match['product_id']);
				if ($input_wire_dia === '' || is_numeric($input_wire_dia)) $input_wire_dia = $rm_match['name'];
			}
		}
		if ($out_prod_id <= 0) {
			$fg_match = $this->resolve_rope_product_id('FG', $spec_label, $size, $material_grade);
			if (!empty($fg_match['product_id'])) {
				$out_prod_id = intval($fg_match['product_id']);
			}
		}
		$grade_id = !empty($plan['grade_id']) ? intval($plan['grade_id']) : (!empty($design_exploded['design']['grade_id']) ? intval($design_exploded['design']['grade_id']) : 0);
		$grade_id = $this->Storemodel->resolve_grade_id_from_product($in_prod_id, $grade_id, $material_grade . ' ' . $input_wire_dia . ' ' . $spec_label);
		$plan_code = !empty($plan['plan_code']) ? $plan['plan_code'] : ($plan_id > 0 ? 'P' . $plan_id : 'Direct');
		$spool_coil = !empty($plan['spool_coil']) ? $plan['spool_coil'] : 'Reel';

		$this->db->trans_start();

		$old_plan_id = 0;
		if ($id > 0) {
			$old_entry = $this->db->get_where('production_entry', array('entry_id' => $id))->row_array();
			if (!empty($old_entry)) {
				$old_plan_id = intval($old_entry['plan_id']);
				$old_plan = ($old_plan_id > 0) ? $this->db->get_where('production_plan', array('plan_id' => $old_plan_id))->row_array() : array();
				$old_pcode = !empty($old_plan['plan_code']) ? $old_plan['plan_code'] : ($old_plan_id > 0 ? 'P' . $old_plan_id : 'Direct');

				$did_rev = $this->reverse_rope_bom_stock($old_entry, "Edit reversal Entry #$id ($old_pcode)");
				if (!$did_rev) {
					$old_in_pid = !empty($old_plan['in_product_id']) ? intval($old_plan['in_product_id']) : 0;
					$old_out_pid = !empty($old_plan['out_product_id']) ? intval($old_plan['out_product_id']) : 0;
					$old_gid = !empty($old_plan['grade_id']) ? intval($old_plan['grade_id']) : 0;
					$old_wire_lbl = (!empty($old_entry['input_wire_dia']) ? $old_entry['input_wire_dia'] . ' mm Wire (' . $old_entry['material_grade'] . ')' : 'Raw Wire (' . $old_entry['material_grade'] . ')');
					$old_consumed = floatval($old_entry['total_qty']) + floatval($old_entry['scrap_qty']);
					$old_dest = !empty($old_entry['stock_target']) ? $old_entry['stock_target'] : 'FG';

					$this->adjust_rope_stock('ADD', $old_in_pid, $old_wire_lbl, $old_entry['input_wire_dia'], $old_gid, $old_consumed, 0, 'WIP', 'Bobbin', $old_entry['entry_date'], "Edit reversal Entry #$id ($old_pcode)");
					$this->adjust_rope_stock('SUB', $old_out_pid, $old_entry['spec_label'], $old_entry['size'], $old_gid, floatval($old_entry['total_qty']), intval($old_entry['no_of_spools']), $old_dest, $spool_coil, $old_entry['entry_date'], "Edit reversal Entry #$id ($old_pcode)");
				}
			}
		}

		$target_kg_calc = ($target_mtrs > 0 && $wt_mt > 0) ? round(($target_mtrs * $wt_mt) / 1000, 2) : 0;
		$kg_speed_calc = ($mc_capacity > 0 && $wt_mt > 0) ? round(($mc_capacity * $wt_mt) / 1000, 2) : 0;

		$data = array(
			'plan_id' => $plan_id,
			'design_id' => $design_id,
			'design_stage' => $design_stage,
			'bom_stock_mode' => $bom_stock_mode,
			'entry_date' => $entry_date,
			'shift' => $shift1,
			'mc_id' => $mc_no,
			'operation' => $operation,
			'item_category' => $item_category,
			'construction' => $construction,
			'material_grade' => $material_grade,
			'size' => $size,
			'spec_label' => $spec_label,
			'input_wire_dia' => $input_wire_dia,
			'wt_mt' => $wt_mt,
			'mc_speed' => $mc_speed,
			'pitch' => $pitch,
			'line_speed' => $line_speed,
			'mc_capacity' => $mc_capacity,
			'operator_id' => $operator1,
			'helper_id' => $helper1,
			'shift_hours' => $shift_hours1,
			'down_time' => $down_total_time1,
			'down_type' => $down_type1,
			'down_reason' => $down_reason1,
			'total_machine_runing_hrs' => $running_hours_1,
			'current_speed' => $kg_speed_calc,
			'production_target' => $target_kg_calc,
			'target_mtrs' => $target_mtrs,
			'total_qty' => $qty_in_kg,
			'qty_in_meter' => $qty_in_meter,
			'scrap_qty' => $scrap,
			'stock_target' => $stock_target,
			'no_of_spools' => $no_of_spools,
			'eff_per' => $eff1,
			'rm_heat_nos' => substr($rm_heat_nos_in, 0, 255),
			'remarks' => $remarks,
		);

		if ($id > 0) {
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->update('production_entry', $data, array('entry_id' => $id));
			$entry_id = $id;
			$resp_msg = "Update";
		} else {
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$this->db->insert('production_entry', $data);
			$entry_id = $this->db->insert_id();
			$resp_msg = "Save";
		}

		// Apply Stock Adjustments driven by Product Design BOM (or fallback single wire)
		$consumed_wire_kg = round($qty_in_kg + $scrap, 2);
		$posted_moves = array();
		$collected_heats = array();
		if ($rm_heat_nos_in !== '') {
			foreach (explode(',', $rm_heat_nos_in) as $hp) {
				$hp = trim($hp);
				if ($hp !== '' && !in_array($hp, $collected_heats, true)) $collected_heats[] = $hp;
			}
		}

		if (!empty($design_exploded['design'])) {
			$this->load->model('Productdesignmodel');
			$d_hdr = $design_exploded['design'];
			$d_code = $d_hdr['design_code'];
			$d_mat  = !empty($d_hdr['material_type']) ? $d_hdr['material_type'] : '';
			$d_tot_wt = max(0.0001, (float)$d_hdr['calc_wt_per_mtr_gm']);
			$entry_grade_name = $material_grade;
			if ($grade_id > 0) {
				$gr_row = $this->db->select('name')->get_where('product_grade', array('id' => $grade_id))->row_array();
				if (!empty($gr_row['name'])) $entry_grade_name = trim((string)$gr_row['name']);
			}

			if ($bom_stock_mode === 'STAGE_BY_STAGE' && intval($d_hdr['stage_no']) > 1 && !empty($d_hdr['items'])) {
				// Deduct each direct layer (Sub-Stage Strands from WIP + Direct RM wires from WIP)
				foreach ($d_hdr['items'] as $ly) {
					$share = (float)$ly['line_wt_per_mtr_gm'] / $d_tot_wt;
					$ded_kg = round($consumed_wire_kg * $share, 2);
					if ($ded_kg <= 0) continue;
					if ($ly['component_source'] === 'RM') {
						$rm_pid = intval($ly['rm_product_id']);
						$rm_lbl = !empty($ly['rm_product_name']) ? $ly['rm_product_name'] : $ly['component_label'];
						$resolved_rm = $this->Productdesignmodel->resolve_rm_product($rm_pid, $d_mat, $ly['wire_dia_mm'], $entry_grade_name, $ly['component_label'], $grade_id);
						if (!empty($resolved_rm['product_id'])) {
							$rm_pid = (int)$resolved_rm['product_id'];
							$rm_lbl = $resolved_rm['name'];
						}
						$rm_gid = $this->Storemodel->resolve_grade_id_from_product($rm_pid, $grade_id, $rm_lbl);
						$rm_heat = ($rm_heat_nos_in !== '') ? $rm_heat_nos_in : ($allow_auto_heat ? $this->resolve_latest_rm_heat_for_product($rm_pid, $rm_gid) : '');
						if ($rm_heat !== '' && !in_array($rm_heat, $collected_heats, true)) $collected_heats[] = $rm_heat;
						$adj_sub = $this->adjust_rope_stock('SUB', $rm_pid, $rm_lbl, (string)$ly['wire_dia_mm'], $rm_gid, $ded_kg, 0, 'WIP', 'Bobbin', $entry_date, "BOM [$d_code] RM consumed on M/C #$mc_no Entry #$entry_id ($plan_code)" . ($rm_heat !== '' ? " [Heat: $rm_heat]" : ''));
						$posted_moves[] = array('action' => 'SUB', 'product_id' => $rm_pid, 'spec_label' => $rm_lbl, 'size' => (string)$ly['wire_dia_mm'], 'grade_id' => $rm_gid, 'qty_kg' => $ded_kg, 'actual_kg' => floatval($adj_sub['actual_kg'] ?? 0), 'spools' => 0, 'actual_spools' => intval($adj_sub['actual_spools'] ?? 0), 'dept' => 'WIP', 'spool_coil' => 'Bobbin', 'heat_no' => $rm_heat);
					} else {
						$sub_lbl = $ly['component_label'];
						$adj_sub = $this->adjust_rope_stock('SUB', 0, $sub_lbl, (string)$ly['wire_dia_mm'], $grade_id, $ded_kg, 0, 'WIP', 'Bobbin', $entry_date, "BOM [$d_code] Sub-Strand consumed on M/C #$mc_no Entry #$entry_id ($plan_code)");
						$posted_moves[] = array('action' => 'SUB', 'product_id' => 0, 'spec_label' => $sub_lbl, 'size' => (string)$ly['wire_dia_mm'], 'grade_id' => $grade_id, 'qty_kg' => $ded_kg, 'actual_kg' => floatval($adj_sub['actual_kg'] ?? 0), 'spools' => 0, 'actual_spools' => intval($adj_sub['actual_spools'] ?? 0), 'dept' => 'WIP', 'spool_coil' => 'Bobbin', 'heat_no' => '');
					}
				}
				// Even in STAGE_BY_STAGE mode, if auto-heat resolution is active and only sub-strands were directly deducted, pull base RM wire heats from rm_breakdown!
				if ($allow_auto_heat && empty($collected_heats) && !empty($design_exploded['rm_breakdown'])) {
					foreach ($design_exploded['rm_breakdown'] as $rm_b) {
						$res_b = $this->Productdesignmodel->resolve_rm_product(intval($rm_b['rm_product_id']), $d_mat, $rm_b['wire_dia_mm'], $entry_grade_name, $rm_b['rm_name'], $grade_id);
						$b_pid = !empty($res_b['product_id']) ? (int)$res_b['product_id'] : intval($rm_b['rm_product_id']);
						$b_heat = $this->resolve_latest_rm_heat_for_product($b_pid, $grade_id);
						if ($b_heat !== '' && !in_array($b_heat, $collected_heats, true)) $collected_heats[] = $b_heat;
					}
				}
			} elseif (!empty($design_exploded['rm_breakdown'])) {
				// Direct Exploded Base RM Wire Deduction (exact proportional share of every base RM wire!)
				foreach ($design_exploded['rm_breakdown'] as $rm) {
					$ded_kg = round($consumed_wire_kg * (floatval($rm['pct_share']) / 100.0), 2);
					if ($ded_kg <= 0) continue;
					$rm_pid = intval($rm['rm_product_id']);
					$rm_lbl = $rm['rm_name'];
					$resolved_rm = $this->Productdesignmodel->resolve_rm_product($rm_pid, $d_mat, $rm['wire_dia_mm'], $entry_grade_name, $rm_lbl, $grade_id);
					if (!empty($resolved_rm['product_id'])) {
						$rm_pid = (int)$resolved_rm['product_id'];
						$rm_lbl = $resolved_rm['name'];
					}
					$rm_gid = $this->Storemodel->resolve_grade_id_from_product($rm_pid, $grade_id, $rm_lbl);
					$rm_heat = ($rm_heat_nos_in !== '') ? $rm_heat_nos_in : ($allow_auto_heat ? $this->resolve_latest_rm_heat_for_product($rm_pid, $rm_gid) : '');
					if ($rm_heat !== '' && !in_array($rm_heat, $collected_heats, true)) $collected_heats[] = $rm_heat;
					$adj_sub = $this->adjust_rope_stock('SUB', $rm_pid, $rm_lbl, (string)$rm['wire_dia_mm'], $rm_gid, $ded_kg, 0, 'WIP', 'Bobbin', $entry_date, "BOM [$d_code] RM consumed (" . $rm['pct_share'] . "%) M/C #$mc_no Entry #$entry_id ($plan_code)" . ($rm_heat !== '' ? " [Heat: $rm_heat]" : ''));
					$posted_moves[] = array('action' => 'SUB', 'product_id' => $rm_pid, 'spec_label' => $rm_lbl, 'size' => (string)$rm['wire_dia_mm'], 'grade_id' => $rm_gid, 'qty_kg' => $ded_kg, 'actual_kg' => floatval($adj_sub['actual_kg'] ?? 0), 'spools' => 0, 'actual_spools' => intval($adj_sub['actual_spools'] ?? 0), 'dept' => 'WIP', 'spool_coil' => 'Bobbin', 'heat_no' => $rm_heat);
				}
			}

			// Add Output (FG if sellable FG, or WIP Semi-FG Strand if Stage-1/intermediate!)
			$out_is_semi = ($d_hdr['is_fg_sellable'] === 'No' || $stock_target === 'WIP');
			$add_pid = $out_is_semi ? 0 : $out_prod_id;
			$add_lbl = $out_is_semi ? ($d_code . ' — ' . $d_hdr['design_name']) : $spec_label;
			$add_dept = $out_is_semi ? 'WIP' : $stock_target;
			$final_heat_str = substr(($rm_heat_nos_in !== '' ? $rm_heat_nos_in : implode(', ', $collected_heats)), 0, 255);
			$adj_add = $this->adjust_rope_stock('ADD', $add_pid, $add_lbl, $size, $grade_id, $qty_in_kg, $no_of_spools, $add_dept, $spool_coil, $entry_date, "Produced [$d_code Stage {$d_hdr['stage_no']}] ($operation) Entry #$entry_id ($plan_code)");
			$posted_moves[] = array('action' => 'ADD', 'product_id' => $add_pid, 'spec_label' => $add_lbl, 'size' => $size, 'grade_id' => $grade_id, 'qty_kg' => $qty_in_kg, 'actual_kg' => floatval($adj_add['actual_kg'] ?? 0), 'spools' => $no_of_spools, 'actual_spools' => intval($adj_add['actual_spools'] ?? 0), 'dept' => $add_dept, 'spool_coil' => $spool_coil, 'heat_no' => $final_heat_str);

			$this->db->update('production_entry', array(
				'bom_consumption_json' => json_encode($posted_moves),
				'rm_heat_nos'          => $final_heat_str,
			), array('entry_id' => $entry_id));
		} else {
			$wire_lbl = '';
			if ($in_prod_id > 0) {
				$in_prow = $this->db->select('name')->get_where('product', array('product_id' => $in_prod_id))->row_array();
				if (!empty($in_prow['name'])) $wire_lbl = $in_prow['name'];
			}
			if ($wire_lbl === '') {
				$wire_lbl = ($input_wire_dia !== '' ? (is_numeric($input_wire_dia) ? $input_wire_dia . ' mm Wire (' . $material_grade . ')' : $input_wire_dia) : 'Raw Wire (' . $material_grade . ')');
			}
			$fb_heat = ($rm_heat_nos_in !== '') ? $rm_heat_nos_in : ($allow_auto_heat ? $this->resolve_latest_rm_heat_for_product($in_prod_id, $grade_id) : '');
			if ($fb_heat !== '' && !in_array($fb_heat, $collected_heats, true)) $collected_heats[] = $fb_heat;
			$final_heat_str = substr(($rm_heat_nos_in !== '' ? $rm_heat_nos_in : implode(', ', $collected_heats)), 0, 255);

			$adj_sub = $this->adjust_rope_stock('SUB', $in_prod_id, $wire_lbl, $input_wire_dia, $grade_id, $consumed_wire_kg, 0, 'WIP', 'Bobbin', $entry_date, "Consumed on M/C #$mc_no Entry #$entry_id ($plan_code)" . ($fb_heat !== '' ? " [Heat: $fb_heat]" : ''));
			$adj_add = $this->adjust_rope_stock('ADD', $out_prod_id, $spec_label, $size, $grade_id, $qty_in_kg, $no_of_spools, $stock_target, $spool_coil, $entry_date, "Produced ($operation) Entry #$entry_id ($plan_code)");
			$posted_moves[] = array('action' => 'SUB', 'product_id' => $in_prod_id, 'spec_label' => $wire_lbl, 'size' => $input_wire_dia, 'grade_id' => $grade_id, 'qty_kg' => $consumed_wire_kg, 'actual_kg' => floatval($adj_sub['actual_kg'] ?? 0), 'spools' => 0, 'actual_spools' => intval($adj_sub['actual_spools'] ?? 0), 'dept' => 'WIP', 'spool_coil' => 'Bobbin', 'heat_no' => $fb_heat);
			$posted_moves[] = array('action' => 'ADD', 'product_id' => $out_prod_id, 'spec_label' => $spec_label, 'size' => $size, 'grade_id' => $grade_id, 'qty_kg' => $qty_in_kg, 'actual_kg' => floatval($adj_add['actual_kg'] ?? 0), 'spools' => $no_of_spools, 'actual_spools' => intval($adj_add['actual_spools'] ?? 0), 'dept' => $stock_target, 'spool_coil' => $spool_coil, 'heat_no' => $final_heat_str);
			$this->db->update('production_entry', array(
				'bom_consumption_json' => json_encode($posted_moves),
				'rm_heat_nos'          => $final_heat_str,
			), array('entry_id' => $entry_id));
		}

		if ($plan_id > 0) {
			$this->sync_plan_totals_from_entries($plan_id);
		}
		if ($old_plan_id > 0 && $old_plan_id != $plan_id) {
			$this->sync_plan_totals_from_entries($old_plan_id);
		}

		// Auto-sync Shift Production Downtime into Machine Breakdown Register (maint_problem)
		$this->sync_production_downtime_to_breakdown($entry_id, $mc_no, $entry_date, $shift1, $down_total_time1, $down_type1, $down_reason1, $operator1, $user_email);

		$this->db->trans_complete();
		if ($this->db->trans_status() === FALSE) {
			echo "Database Error: Could not save production entry.";
		} else {
			echo $resp_msg;
		}
	}//function close rope

	// Auto-sync downtime from Rope Production Entry into maint_problem (1-to-1 via prod_entry_id)
	private function sync_production_downtime_to_breakdown($entry_id, $mc_id, $entry_date, $shift, $down_hrs, $down_type, $down_reason, $operator_id, $user_email)
	{
		$entry_id = intval($entry_id);
		$mc_id = intval($mc_id);
		$down_hrs = round(floatval($down_hrs), 2);
		$down_type = trim((string)$down_type);
		$down_reason = trim((string)$down_reason);

		if ($entry_id <= 0) return;

		if ($down_hrs <= 0 && $down_type === '' && $down_reason === '') {
			$this->db->delete('maint_problem', array('prod_entry_id' => $entry_id));
			return;
		}
		if ($down_hrs <= 0) {
			$this->db->delete('maint_problem', array('prod_entry_id' => $entry_id));
			return;
		}

		$mc = $this->db->select('dept')->get_where('machine_list', array('mc_id' => $mc_id))->row_array();
		$dept = !empty($mc['dept']) ? intval($mc['dept']) : 0;
		$company_id = intval($this->session->userdata('company_id'));
		if ($company_id <= 0) $company_id = 1;

		$dt_lower = strtolower($down_type);
		if ($dt_lower === 'ebd' || strpos($dt_lower, 'elec') !== false) {
			$type2 = 'EBD';
		} elseif (in_array($dt_lower, array('mbd', 'die', 'wire break', 'bobbin change'), true) || strpos($dt_lower, 'mech') !== false) {
			$type2 = 'MBD';
		} else {
			$type2 = 'Other';
		}

		$problem_txt = trim(($down_type !== '' ? '[' . $down_type . '] ' : '') . ($down_reason !== '' ? $down_reason : 'Shift Production Downtime'));
		$mins = max(1, (int)round($down_hrs * 60));
		$today_d = date('Y-m-d');
		$bd_time = ($shift === 'B') ? '20:00:00' : '08:00:00';
		$comp_ts = strtotime($entry_date . ' ' . $bd_time) + ($mins * 60);
		$comp_date = date('Y-m-d', $comp_ts);
		$comp_time = date('H:i:s', $comp_ts);

		$existing = $this->db->get_where('maint_problem', array('prod_entry_id' => $entry_id))->row_array();
		$payload = array(
			'company_id' => $company_id,
			'prod_entry_id' => $entry_id,
			'entry_date' => $entry_date,
			'dept' => (string)$dept,
			'type' => ($down_hrs >= 2) ? 'CRITICAL' : 'NON CRITICAL',
			'type2' => $type2,
			'machine_impact' => 'Partial / Running Slow',
			'mc_no' => (string)$mc_id,
			'problem_type_id' => 0,
			'problem' => $problem_txt,
			'break_down_date' => $entry_date,
			'break_down_time' => $bd_time,
			'person' => $operator_id,
			'shift_incharge1' => '',
			'action_taken' => 'Logged automatically from Rope Production Entry #' . $entry_id . ' (Shift ' . $shift . ')',
			'part_change' => '',
			'attend_by' => $operator_id,
			'active' => 'Completed',
			'comp_date' => $comp_date,
			'comp_time' => $comp_time,
			'breakdown_total_time_in_min' => $mins,
			'checked_by' => '',
			'shift_incharge2' => '',
			'md_review' => '',
			'qc_remarks' => '',
			'shift' => $shift,
			'root_cause' => $down_reason,
			'priority' => ($down_hrs >= 2) ? 'High' : 'Medium',
			'rating' => 0,
			'type_of_work' => 'Breakdown'
		);

		if (!empty($existing)) {
			$payload['update_by'] = (string)$user_email;
			$payload['update_date'] = $today_d;
			$this->db->update('maint_problem', $payload, array('maint_problem_id' => intval($existing['maint_problem_id'])));
		} else {
			$payload['save_by'] = (string)$user_email;
			$payload['save_date'] = $today_d;
			$payload['update_by'] = '';
			$payload['update_date'] = '0000-00-00';
			$this->db->insert('maint_problem', $payload);
		}
	}

	public function rope_delete()
	{
		$entry_id = intval($this->input->post('entry_id'));
		$old_entry = $this->db->get_where('production_entry', array('entry_id' => $entry_id))->row_array();
		if (empty($old_entry)) {
			echo "Entry not found";
			return;
		}

		$this->db->trans_start();
		$old_plan_id = intval($old_entry['plan_id']);
		$old_plan = ($old_plan_id > 0) ? $this->db->get_where('production_plan', array('plan_id' => $old_plan_id))->row_array() : array();
		$old_in_pid = !empty($old_plan['in_product_id']) ? intval($old_plan['in_product_id']) : 0;
		$old_out_pid = !empty($old_plan['out_product_id']) ? intval($old_plan['out_product_id']) : 0;
		$old_gid = !empty($old_plan['grade_id']) ? intval($old_plan['grade_id']) : 0;
		$old_pcode = !empty($old_plan['plan_code']) ? $old_plan['plan_code'] : ($old_plan_id > 0 ? 'P' . $old_plan_id : 'Direct');
		$spool_coil = !empty($old_plan['spool_coil']) ? $old_plan['spool_coil'] : 'Reel';
		$old_wire_lbl = (!empty($old_entry['input_wire_dia']) ? $old_entry['input_wire_dia'] . ' mm Wire (' . $old_entry['material_grade'] . ')' : 'Raw Wire (' . $old_entry['material_grade'] . ')');
		$old_consumed = floatval($old_entry['total_qty']) + floatval($old_entry['scrap_qty']);
		$old_dest = !empty($old_entry['stock_target']) ? $old_entry['stock_target'] : 'FG';

		$did_rev = $this->reverse_rope_bom_stock($old_entry, "Deleted Entry #$entry_id reversal ($old_pcode)");
		if (!$did_rev) {
			$this->adjust_rope_stock('ADD', $old_in_pid, $old_wire_lbl, $old_entry['input_wire_dia'], $old_gid, $old_consumed, 0, 'WIP', 'Bobbin', $old_entry['entry_date'], "Deleted Entry #$entry_id reversal ($old_pcode)");
			$this->adjust_rope_stock('SUB', $old_out_pid, $old_entry['spec_label'], $old_entry['size'], $old_gid, floatval($old_entry['total_qty']), intval($old_entry['no_of_spools']), $old_dest, $spool_coil, $old_entry['entry_date'], "Deleted Entry #$entry_id reversal ($old_pcode)");
		}

		$this->db->delete('production_entry', array('entry_id' => $entry_id));
		$this->db->delete('maint_problem', array('prod_entry_id' => $entry_id));
		if ($old_plan_id > 0) {
			$this->sync_plan_totals_from_entries($old_plan_id);
		}
		$this->db->trans_complete();
		echo ($this->db->trans_status() === FALSE) ? "Delete failed" : "Success";
	}




	//list3 search - Operator wise EFF/KG date-wise report
	public function list3()
	{
		$year      = !empty($_REQUEST['year'])      ? intval($_REQUEST['year'])      : intval(date('Y'));
		$month     = !empty($_REQUEST['month'])     ? intval($_REQUEST['month'])     : intval(date('m'));
		$view_type = !empty($_REQUEST['view_type']) ? $_REQUEST['view_type']         : 'EFF';

		$result['year']      = $year;
		$result['month']     = $month;
		$result['view_type'] = $view_type;

		if(isset($_REQUEST['search1']))
		{
			// AJAX POST — run query and return HTML fragment
			$this->Productionmodel->get_operator_report($year, $month, $view_type);
		}
		else
		{
			// GET — show filter view (JS will auto-load data)
			$this->load->view('production/show3', $result);
		}//search
	}//function close


	//list4 search - Machine wise EFF/KG date-wise report
	public function list4()
	{
		$year      = !empty($_REQUEST['year'])      ? intval($_REQUEST['year'])      : intval(date('Y'));
		$month     = !empty($_REQUEST['month'])     ? intval($_REQUEST['month'])     : intval(date('m'));
		$view_type = !empty($_REQUEST['view_type']) ? $_REQUEST['view_type']         : 'EFF';

		$result['year']      = $year;
		$result['month']     = $month;
		$result['view_type'] = $view_type;

		if(isset($_REQUEST['search1']))
		{
			// AJAX POST — run query and return HTML fragment
			$this->Productionmodel->get_machine_report($year, $month, $view_type);
		}
		else
		{
			// GET — show filter view (JS will auto-load data)
			$this->load->view('production/show4', $result);
		}//search
	}//function close


	//list5 search
	public function list5()
	{
		$result['dept'] = $this->Base->get_all_production_dept();
		if(isset($_REQUEST['search1']))
		{
			if(!empty($_REQUEST['dept'])){$dept = $_REQUEST['dept'];}else{$dept = 5;}
			if(!empty($_REQUEST['year'])){$year = $_REQUEST['year'];}else{$year  = date('Y');}
			if(!empty($_REQUEST['month'])){$month = $_REQUEST['month'];}else{$month = date('m');}
			if(!empty($_REQUEST['date'])){$date = $_REQUEST['date'];}else{$date = 'ALL';}
			if(!empty($_REQUEST['show_details'])){$show_details = $_REQUEST['show_details'];}else{$show_details = 'Y';}
			$this->Productionmodel->get_all_production_with_man_power_cost($dept,$year,$month,$date,$show_details);
		}
		else
		{
			$this->load->view('production/show5',$result);
		}//search
	}//function close








	//add /edit scrap entry (Wire Rope & Strand Scrap Module)
	public function add_scrap()
	{
		$result['dept']  = $this->Base->get_scrap_dept();
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit']  = $this->Base->get_all_unit();
		$result['machines'] = $this->db->query("
			SELECT mc_id, name, type, process_stage, status
			FROM machine_list
			WHERE status IN ('Working', 'Under Maintenance') AND hide_status = 0
			  AND process_stage NOT IN ('Utility / Auxiliary')
			ORDER BY CAST(order_list AS UNSIGNED) ASC, mc_id ASC
		")->result_array();
		$result['active_plans'] = $this->db->query("
			SELECT A.plan_id, A.plan_code, A.spec_label, A.grade_id, A.material_grade, A.size, A.out_product_id, A.in_product_id, G.name AS gname
			FROM production_plan A
			LEFT JOIN product_grade G ON G.id = A.grade_id
			WHERE A.status NOT IN ('Cancelled')
			ORDER BY A.plan_id DESC LIMIT 50
		")->result_array();
		$result['products'] = $this->db->query("
			SELECT product_id, name, product_type, size
			FROM product
			WHERE product_type IN ('RM', 'FG') AND (status IS NULL OR status != 'Deleted')
			ORDER BY product_type ASC, name ASC
		")->result_array();
		$result['employees'] = $this->db->query("
			SELECT emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
			FROM employee
			WHERE emp_code != ''
			ORDER BY first_name ASC, emp_code ASC
		")->result_array();

		if (strlen($this->uri->segment(3)) > 0) {
			$id = intval($this->uri->segment(3));
			$result['res2'] = $this->Productionmodel->get_scrap_data_with_id($id);
		}
		$this->load->view('production/scrap/entry', $result);
	}//function close

	private function _normalize_scrap_date($raw, $fallback)
	{
		$raw = trim((string)$raw);
		if ($raw === '') return $fallback;
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
		if (preg_match('/^(\d{2})-(\d{2})-(\d{4})$/', $raw, $m)) return $m[3] . '-' . $m[2] . '-' . $m[1];
		$ts = strtotime($raw);
		return $ts ? date('Y-m-d', $ts) : $fallback;
	}

	//list search — Wire Rope & Strand Scrap Report
	public function scrap_list()
	{
		$result['dept']  = $this->Base->get_scrap_dept();
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit']  = $this->Base->get_all_unit();
		$result['machines'] = $this->db->query("
			SELECT mc_id, name, process_stage, status
			FROM machine_list
			WHERE status IN ('Working', 'Under Maintenance') AND hide_status = 0
			  AND process_stage NOT IN ('Utility / Auxiliary')
			ORDER BY CAST(order_list AS UNSIGNED) ASC, mc_id ASC
		")->result_array();

		$d1_default = date('Y-m-01');
		$d2_default = date('Y-m-d');
		$d1 = $this->_normalize_scrap_date($_REQUEST['search_date1'] ?? '', $d1_default);
		$d2 = $this->_normalize_scrap_date($_REQUEST['search_date2'] ?? '', $d2_default);
		if ($d1 > $d2) { $tmp = $d1; $d1 = $d2; $d2 = $tmp; }

		$where = " AND A.entry_date BETWEEN '$d1' AND '$d2' ";
		$pe_where = " AND E.entry_date BETWEEN '$d1' AND '$d2' AND E.scrap_qty > 0 ";

		if (!empty($_REQUEST['mc_no'])) {
			$mc_no = intval($_REQUEST['mc_no']);
			$where .= " AND A.mc_no = $mc_no ";
			$pe_where .= " AND E.mc_id = $mc_no ";
		}
		if (!empty($_REQUEST['grade'])) {
			$grade = intval($_REQUEST['grade']);
			$where .= " AND A.grade = $grade ";
		}
		if (!empty($_REQUEST['material_type'])) {
			$mat = $this->db->escape_str(trim($_REQUEST['material_type']));
			$where .= " AND A.material_type = '$mat' ";
			$pe_where .= " AND E.material_grade LIKE '$mat%' ";
		}
		if (!empty($_REQUEST['process_stage'])) {
			$ps = $this->db->escape_str(trim($_REQUEST['process_stage']));
			$where .= " AND A.process_stage = '$ps' ";
		}
		if (!empty($_REQUEST['scrap_category'])) {
			$sc = $this->db->escape_str(trim($_REQUEST['scrap_category']));
			$where .= " AND A.scrap_category = '$sc' ";
		}
		if (!empty($_REQUEST['disposition'])) {
			$dp = $this->db->escape_str(trim($_REQUEST['disposition']));
			$where .= " AND A.disposition = '$dp' ";
		}
		if (!empty($_REQUEST['search_text'])) {
			$q = $this->db->escape_like_str(trim($_REQUEST['search_text']));
			$where .= " AND (A.scrap_no LIKE '%$q%' OR A.wire_dia LIKE '%$q%' OR A.scrap_category LIKE '%$q%' OR A.remarks LIKE '%$q%' OR I.name LIKE '%$q%' OR PR.name LIKE '%$q%' OR P.plan_code LIKE '%$q%') ";
		}

		$where .= " ORDER BY A.entry_date DESC, A.scrap_id DESC ";
		$result['search_date1'] = $d1;
		$result['search_date2'] = $d2;
		$result['res2'] = $this->Productionmodel->get_all_scrap_with_search($where);
		$result['prod_run_scrap'] = $this->db->query("
			SELECT E.entry_id, E.entry_date, E.shift, E.mc_id, E.spec_label, E.material_grade, E.operation,
			       E.total_qty, E.scrap_qty, E.operator_id, E.remarks,
			       M.name AS mc_name, P.plan_code,
			       TRIM(CONCAT(COALESCE(EMP.first_name,''), ' ', COALESCE(EMP.last_name,''))) AS op_name
			FROM production_entry E
			LEFT JOIN machine_list M ON M.mc_id = E.mc_id
			LEFT JOIN production_plan P ON P.plan_id = E.plan_id
			LEFT JOIN employee EMP ON EMP.emp_code = E.operator_id
			WHERE 1=1 $pe_where
			ORDER BY E.entry_date DESC, E.entry_id DESC
		")->result_array();

		if (isset($_REQUEST['search1'])) {
			$this->load->view('production/scrap/show_table', $result);
		} else {
			$this->load->view('production/scrap/show', $result);
		}
	}//function close

	public function scrap_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = (string)$this->session->userdata('login_emp_id');
		$cid = intval($this->session->userdata('company_id')) ?: 1;

		$id = intval($this->input->post('id'));
		$entry_date = $this->_normalize_scrap_date($this->input->post('entry_date'), date('Y-m-d'));
		$dept = intval($this->input->post('dept'));
		$mc_no = intval($this->input->post('mc_no'));
		$plan_id = intval($this->input->post('plan_id'));
		$product_id = intval($this->input->post('product_id'));
		$material_type = (strtoupper(trim((string)$this->input->post('material_type'))) === 'SS') ? 'SS' : 'GI';
		$grade = intval($this->input->post('grade'));
		$wire_dia = trim((string)$this->input->post('wire_dia'));
		$process_stage = trim((string)$this->input->post('process_stage')) ?: 'Stranding';
		$scrap_category = trim((string)$this->input->post('scrap_category')) ?: 'Wire Breakage';
		$scrap_condition = trim((string)$this->input->post('scrap_condition')) ?: 'Recyclable Scrap';
		$disposition = trim((string)$this->input->post('disposition')) ?: 'In Scrap Yard';

		$qty1 = round(max(0, floatval($this->input->post('qty1'))), 2);
		$person1 = trim((string)$this->input->post('person1'));
		$unit1 = intval($this->input->post('unit1')) ?: 1;
		$shift_inchage1 = trim((string)$this->input->post('shift_inchage1'));

		$qty2 = round(max(0, floatval($this->input->post('qty2'))), 2);
		$person2 = trim((string)$this->input->post('person2'));
		$unit2 = intval($this->input->post('unit2')) ?: 1;
		$shift_inchage2 = trim((string)$this->input->post('shift_inchage2'));

		$total_scrap = round($qty1 + $qty2, 2);
		$est_rate = round(max(0, floatval($this->input->post('est_rate'))), 2);
		$est_value = round($total_scrap * $est_rate, 2);
		$remarks = trim((string)$this->input->post('remarks'));

		header('Content-Type: application/json');
		if ($total_scrap <= 0) {
			echo json_encode(array('success' => false, 'message' => 'Enter Shift A or Shift B Scrap Quantity (Kg) greater than 0.'));
			return;
		}

		$data = array(
			'company_id'      => $cid,
			'entry_date'      => $entry_date,
			'dept'            => $dept,
			'mc_no'           => $mc_no,
			'plan_id'         => $plan_id,
			'product_id'      => $product_id,
			'material_type'   => $material_type,
			'grade'           => $grade,
			'wire_dia'        => $wire_dia,
			'process_stage'   => $process_stage,
			'scrap_category'  => $scrap_category,
			'scrap_condition' => $scrap_condition,
			'disposition'     => $disposition,
			'qty1'            => $qty1,
			'person1'         => $person1,
			'unit1'           => $unit1,
			'shift_inchage1'  => $shift_inchage1,
			'qty2'            => $qty2,
			'person2'         => $person2,
			'unit2'           => $unit2,
			'shift_inchage2'  => $shift_inchage2,
			'total_scrap'     => $total_scrap,
			'est_rate'        => $est_rate,
			'est_value'       => $est_value,
			'remarks'         => $remarks,
		);

		if ($id > 0) {
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->where('scrap_id', $id)->update('scrap_entry', $data);
			echo json_encode(array('success' => true, 'scrap_id' => $id, 'message' => 'Scrap entry updated successfully!'));
		} else {
			$ym = date('Ym', strtotime($entry_date));
			$prefix = 'SCR-' . $ym . '-';
			$last = $this->db->select('scrap_no')->like('scrap_no', $prefix, 'after')->order_by('scrap_id', 'DESC')->limit(1)->get('scrap_entry')->row_array();
			$seq = 1;
			if (!empty($last['scrap_no']) && preg_match('/(\d+)$/', $last['scrap_no'], $sm)) $seq = intval($sm[1]) + 1;
			$data['scrap_no'] = $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$this->db->insert('scrap_entry', $data);
			$new_id = intval($this->db->insert_id());
			echo json_encode(array('success' => true, 'scrap_id' => $new_id, 'scrap_no' => $data['scrap_no'], 'message' => 'Scrap entry saved: ' . $data['scrap_no']));
		}
	}//function close

	public function scrap_delete()
	{
		$id = intval($this->input->post('scrap_id'));
		header('Content-Type: application/json');
		if ($id <= 0) {
			echo json_encode(array('success' => false, 'message' => 'Invalid Scrap ID.'));
			return;
		}
		$this->db->where('scrap_id', $id)->delete('scrap_entry');
		echo json_encode(array('success' => true, 'message' => 'Scrap entry deleted.'));
	}






	//add /edit scrap entry
	public function add_short()
	{
		$result['dept']=$this->Base->get_scrap_dept();
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2']=$this->Productionmodel->get_short_data_with_id($id);
		}//strlen
		$this->load->view('production/short/entry',$result);
	}//function close

	//list search
	public function short_list()
	{
		$result['dept']=$this->Base->get_scrap_dept();
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.dept ='$dept'   ";}
			if(!empty($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];$where.=" and  A.mc_no='$mc_no'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade='$grade'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.="  ORDER by A.entry_date,J.name,I.name ASC ";
			$result['res2'] = $this->Productionmodel->get_all_short_with_search($where);
			$this->load->view('production/short/show_table',$result);
		}
		else
		{
			$search_date = $this->Base->add_no_of_days_in_date_ymd(date("Y-m-d"),'-1');
			$where=" and A.entry_date = '$search_date'  ORDER by A.entry_date,J.name,I.name ASC ";
			$result['res2']=$this->Productionmodel->get_all_short_with_search($where);
			$this->load->view('production/short/show',$result);
		}//search
	}//function close



	public function short_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}
		if(isset($_REQUEST['entry_date'])){$entry_date=$this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date='';}
		if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{$dept='';}
		if(isset($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];}else{$mc_no='';}
		if(isset($_REQUEST['grade'])){$grade=$_REQUEST['grade'];}else{$grade='';}
		
		if(isset($_REQUEST['qty1'])){$qty1=$_REQUEST['qty1'];}else{$qty1='';}
		if(isset($_REQUEST['person1'])){$person1=$_REQUEST['person1'];}else{$person1='';}
		if(isset($_REQUEST['unit1'])){$unit1=$_REQUEST['unit1'];}else{$unit1='';}
		if(isset($_REQUEST['shift_inchage1'])){$shift_inchage1=$_REQUEST['shift_inchage1'];}else{$shift_inchage1='';}

		if(isset($_REQUEST['qty2'])){$qty2=$_REQUEST['qty2'];}else{$qty2='';}
		if(isset($_REQUEST['person2'])){$person2=$_REQUEST['person2'];}else{$person2='';}
		if(isset($_REQUEST['unit2'])){$unit2=$_REQUEST['unit2'];}else{$unit2='';}
		if(isset($_REQUEST['shift_inchage2'])){$shift_inchage2=$_REQUEST['shift_inchage2'];}else{$shift_inchage2='';}
		
		$total_scrap = round($qty1+$qty2);
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['dept']))
		{
			$data=array(
						'entry_date'=>"$entry_date",
						'dept'=>"$dept",
						'mc_no'=>"$mc_no",
						'grade'=>"$grade",
						
						'qty1'=>"$qty1",
						'person1'=>"$person1",
						'unit1'=>"$unit1",
						'shift_inchage1'=>"$shift_inchage1",
						
						'qty2'=>"$qty2",
						'person2'=>"$person2",
						'unit2'=>"$unit2",
						'shift_inchage2'=>"$shift_inchage2",
						'total_scrap'=>"$total_scrap",
						
						'save_by'=>"$user_email",
						'save_date'=>"$today",
					);
			$id=$this->Mymodel->insertdata_withid('short_entry',$data);	
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['id']) and !empty($_REQUEST['dept']))
		{
			$data=array(
						'entry_date'=>"$entry_date",
						'dept'=>"$dept",
						'mc_no'=>"$mc_no",
						'grade'=>"$grade",
						
						'qty1'=>"$qty1",
						'person1'=>"$person1",
						'unit1'=>"$unit1",
						'shift_inchage1'=>"$shift_inchage1",
						
						'qty2'=>"$qty2",
						'person2'=>"$person2",
						'unit2'=>"$unit2",
						'shift_inchage2'=>"$shift_inchage2",
						'total_scrap'=>"$total_scrap",
						
						'update_by'=>"$user_email",
						'update_date'=>"$today",
					);
				$where=array('id'=>"$id");   
				$this->Mymodel->update('short_entry',$data,$where);
				echo "Update";
		}
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	}//function close




    
    //get all emp eff till date 
	public function fun_get_all_emp_eff_till_date_via_array()
	{
		$from_date = date('2021-01-01');
		$to_date = date('Y-m-d');
		
		$emp_list= array(
        		            1030,3208,3201,1035,3422,3438,
        		            3433,1054,1068,1053,1033,1034,1063,3316,2016,2065,1052,1058,2035,3317,3353,3378,3382,3361,3362,3360,3358,3427,2013,3428,3429
		                );
		
		foreach($emp_list as $e)
		{
		    $eff = $this->Productionmodel->get_emp_ef_till_date($e,$from_date,$to_date);
		    
		    echo $e.', '.$eff.'%<br>'; 
		    
		}//foreach
		
		
	
	    
	    
	    
	}//function close

















	//Production planing--------------------------------------------------------------------------------------------------------------------
	//Production planing--------------------------------------------------------------------------------------------------------------------
	private function get_rope_production_machines()
	{
		$sql = "SELECT M.mc_id, M.name AS mname, M.machine_code, M.type, M.process_stage, M.status AS mc_status,
		               M.no_of_bobbins, M.payoff_bobbin_size, M.takeup_bobbin_size,
		               M.supported_constructions, M.material_supported, M.line_speed_mpm,
		               M.min_base_size, M.max_base_size, M.min_finish_size, M.max_finish_size,
		               D.name AS dname
		        FROM machine_list AS M
		        LEFT JOIN department AS D ON D.department_id = M.dept
		        WHERE M.status IN ('Working', 'Under Maintenance')
		          AND M.hide_status = 0
		          AND M.process_stage IN ('Stranding', 'Rope Closing')
		        ORDER BY CAST(M.order_list AS UNSIGNED) ASC, M.mc_id ASC";
		return $this->db->query($sql)->result_array();
	}

	public function plan()
	{
		$this->load->model('Maintenancemodel');
		$this->load->model('Leanmodel');
		$result['bd_map'] = $this->Maintenancemodel->get_live_machine_breakdown_map();
		$result['lean_data'] = $this->Leanmodel->get_lean_analysis();
		$result['machines'] = $this->get_rope_production_machines();
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit'] = $this->Base->get_all_unit();
		$result['product_type'] = $this->Base->get_all_product_type();
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		
		// Fetch active plans (not Completed / Cancelled)
		$this->db->select('A.*, P_in.name as in_name, P_out.name as out_name, G.name as gname');
		$this->db->from('production_plan A');
		$this->db->join('product P_in', 'P_in.product_id = A.in_product_id', 'left');
		$this->db->join('product P_out', 'P_out.product_id = A.out_product_id', 'left');
		$this->db->join('product_grade G', 'G.id = A.grade_id', 'left');
		$this->db->where('A.status !=', 'Completed');
		$this->db->where('A.status !=', 'Cancelled');
		$this->db->order_by("FIELD(A.priority, 'Urgent', 'High', 'Normal', 'Low')", '', FALSE);
		$this->db->order_by('A.due_date', 'ASC');
		$this->db->order_by('A.plan_id', 'ASC');
		$result['plans'] = $this->db->get()->result_array();
		
		// Fetch all plans (including Completed / Cancelled) for Tracker & History
		$this->db->select('A.*, P_in.name as in_name, P_out.name as out_name, G.name as gname');
		$this->db->from('production_plan A');
		$this->db->join('product P_in', 'P_in.product_id = A.in_product_id', 'left');
		$this->db->join('product P_out', 'P_out.product_id = A.out_product_id', 'left');
		$this->db->join('product_grade G', 'G.id = A.grade_id', 'left');
		$this->db->order_by('A.plan_id', 'DESC');
		$result['all_plans'] = $this->db->get()->result_array();

		// Order Demand Command Center (Product-wise consolidated + Customer Urgent/Due/FIFO Queue)
		$result['order_dashboard'] = $this->Dispatchmodel->get_order_demand_dashboard(true);

		// Map linked Customer Orders per plan_id (from plan_order_map)
		$plan_order_links = array();
		$link_rows = $this->db->query("
			SELECT M.plan_id, M.schedule_details_id, M.allocated_qty,
			       S.customer_po, C.name AS customer_name, D.order_qty, D.send_qty,
			       COALESCE(NULLIF(D.priority,''), COALESCE(NULLIF(S.priority,''), 'Normal')) AS order_priority
			FROM plan_order_map M
			LEFT JOIN customer_schedule_details D ON D.details_id = M.schedule_details_id
			LEFT JOIN customer_schedule S ON S.schedule_id = D.schedule_id
			LEFT JOIN customer C ON C.id = S.customer_id
			ORDER BY M.map_id ASC
		")->result_array();
		foreach ($link_rows as $lr) {
			$pid_k = intval($lr['plan_id']);
			if (!isset($plan_order_links[$pid_k])) $plan_order_links[$pid_k] = array();
			$plan_order_links[$pid_k][] = $lr;
		}
		$result['plan_order_links'] = $plan_order_links;

		// Stage-by-Stage Product Design MRP Explosion (for Tab 4 Purchase Planner)
		$result['bom_mrp'] = $this->_build_stage_by_stage_mrp($result['plans']);

		$this->load->view('production/plan/show', $result);
	}

	private function _build_stage_by_stage_mrp($active_plans)
	{
		$this->load->model('Productdesignmodel');

		// 1. Preload all RM products for exact Grade-matched wire resolution
		$rm_all = $this->Productdesignmodel->get_rm_wires();
		$rm_by_mat_dia_grade = array();
		$rm_by_id = array();
		foreach ($rm_all as $rm) {
			$rm_by_id[(int)$rm['product_id']] = $rm;
			$dia_key = rtrim(rtrim(number_format((float)$rm['dia_mm'], 3, '.', ''), '0'), '.');
			$k = strtoupper($rm['material_type']) . '_' . $dia_key . '_' . strtoupper($rm['grade_name']);
			$rm_by_mat_dia_grade[$k] = $rm;
		}

		// 2. Preload Open Pending PO Qty per RM product_id
		$open_po_map = array();
		if ($this->db->table_exists('po_entry_details') && $this->db->table_exists('po_entry')) {
			$po_rows = $this->db->query("
				SELECT D.product_id,
				       SUM(GREATEST(0, CAST(COALESCE(NULLIF(D.qunt,''),'0') AS DECIMAL(12,2)) - CAST(COALESCE(NULLIF(D.rev_qunt,''),'0') AS DECIMAL(12,2)))) AS open_qty
				FROM po_entry_details D
				INNER JOIN po_entry P ON P.po_id = D.po_entry_id
				WHERE (P.status IS NULL OR P.status NOT IN ('Cancelled','Deleted','Rejected'))
				  AND P.stage IN ('1','2','4','5','11')
				GROUP BY D.product_id
			")->result_array();
			foreach ($po_rows as $pr) {
				$open_po_map[(int)$pr['product_id']] = round((float)$pr['open_qty'], 2);
			}
		}

		// 2b. Preload Incoming RM QC Pending Qty (already invoiced/arrived, awaiting qc_rm_inspection)
		$qc_pending_map = array();
		if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry') && $this->db->table_exists('qc_rm_inspection')) {
			$qcp_rows = $this->db->query("
				SELECT D.product_id,
				       SUM(CAST(COALESCE(NULLIF(D.net,''),'0') AS DECIMAL(12,2))) AS qc_pend_qty
				FROM product_invoice_entry_details D
				INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
				INNER JOIN product P ON P.product_id = D.product_id
				LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
				WHERE I.status = 'Active'
				  AND P.product_type IN ('RM', 'Raw Material')
				  AND Q.id IS NULL
				GROUP BY D.product_id
			")->result_array();
			foreach ($qcp_rows as $qr) {
				$qc_pending_map[(int)$qr['product_id']] = round((float)$qr['qc_pend_qty'], 2);
			}
		}

		$plan_breakdowns = array();
		$rm_purchase_agg = array();
		$sub_strand_agg  = array();
		$rm_ids_seen     = array();

		foreach ($active_plans as $p) {
			$rem_fg = max(0, round(floatval($p['target_qty']) - floatval($p['produced_qty']), 2));
			if ($rem_fg <= 0) continue;

			$pcode = !empty($p['plan_code']) ? $p['plan_code'] : ('P' . $p['plan_id']);
			$plan_grade_name = strtoupper(trim((string)($p['gname'] ?? '')));
			if ($plan_grade_name === '' && !empty($p['material_grade'])) {
				$parts = preg_split('/\s+/', trim((string)$p['material_grade']));
				if (count($parts) > 1) $plan_grade_name = strtoupper(end($parts));
			}

			$did = intval($p['design_id'] ?? 0);
			if ($did <= 0 && intval($p['out_product_id'] ?? 0) > 0) {
				$best = $this->Productdesignmodel->find_best_design_for_fg(intval($p['out_product_id']), intval($p['grade_id'] ?? 0));
				if (!empty($best['id'])) $did = (int)$best['id'];
			}

			$exploded = ($did > 0) ? $this->Productdesignmodel->explode_design($did) : null;
			$plan_subs = array();
			$plan_rms  = array();
			$scrap_pct = 2.0;
			$des_hdr   = null;

			if (!empty($exploded['design'])) {
				$des_hdr   = $exploded['design'];
				$scrap_pct = (float)($des_hdr['scrap_allowance_pct'] ?? 2.0);
				$mult      = 1.0 + ($scrap_pct / 100.0);
				$d_tot_wt  = max(0.0001, (float)$des_hdr['calc_wt_per_mtr_gm']);

				// Sub-stages (Stage 1 / Stage 2 intermediate strands)
				foreach (($exploded['sub_stages'] ?? array()) as $ss) {
					$share     = (float)$ss['wt_per_mtr_gm'] / $d_tot_wt;
					$gross_sub = round($rem_fg * $share * $mult, 2);
					$wip_sub   = (float)($ss['wip_stock'] ?? 0);
					$plan_subs[] = array(
						'design_id'   => (int)$ss['design_id'],
						'design_code' => $ss['design_code'],
						'design_name' => $ss['design_name'],
						'stage_no'    => (int)$ss['stage_no'],
						'construction'=> $ss['construction'],
						'machine'     => $ss['machine_type'],
						'qty_per_u'   => (int)$ss['qty_per_unit'],
						'req_kg'      => $gross_sub,
						'wip_kg'      => $wip_sub,
					);

					$sk = (int)$ss['design_id'];
					if (!isset($sub_strand_agg[$sk])) {
						$sub_strand_agg[$sk] = array(
							'design_id'   => $sk,
							'design_code' => $ss['design_code'],
							'design_name' => $ss['design_name'],
							'stage_no'    => (int)$ss['stage_no'],
							'construction'=> $ss['construction'],
							'machine'     => $ss['machine_type'],
							'req_kg'      => 0.0,
							'wip_kg'      => $wip_sub,
							'plans'       => array(),
						);
					}
					$sub_strand_agg[$sk]['req_kg'] = round($sub_strand_agg[$sk]['req_kg'] + $gross_sub, 2);
					if (!in_array($pcode, $sub_strand_agg[$sk]['plans'], true)) {
						$sub_strand_agg[$sk]['plans'][] = $pcode;
					}
				}

				// Exploded Base RM Single Wires (Grade-adjusted to Plan's actual Grade!)
				foreach (($exploded['rm_breakdown'] ?? array()) as $rm) {
					$rm_pid  = (int)$rm['rm_product_id'];
					$rm_name = $rm['rm_name'];
					$rm_dia  = (float)$rm['wire_dia_mm'];
					$rm_mat  = strtoupper($des_hdr['material_type']);

					// If Plan has a specific Grade (e.g. 52A/52B) different from Design default grade, match exact RM wire for Plan's Grade!
					if ($plan_grade_name !== '' && $rm_mat !== '' && $rm_dia > 0) {
						$dia_lookup_k = rtrim(rtrim(number_format($rm_dia, 3, '.', ''), '0'), '.');
						$lookup_k = $rm_mat . '_' . $dia_lookup_k . '_' . $plan_grade_name;
						if (isset($rm_by_mat_dia_grade[$lookup_k])) {
							$rm_pid  = (int)$rm_by_mat_dia_grade[$lookup_k]['product_id'];
							$rm_name = $rm_by_mat_dia_grade[$lookup_k]['name'];
						} elseif (stripos($rm_name, $plan_grade_name) === false) {
							$rm_pid  = 0; // No exact RM master entry for this grade yet
							$rm_name = $rm_mat . ' ' . $dia_lookup_k . ' ' . $plan_grade_name . ' (Not in RM Master)';
						}
					}

					$net_kg   = round($rem_fg * ((float)$rm['pct_share'] / 100.0), 2);
					$gross_kg = round($net_kg * $mult, 2);

					$plan_rms[] = array(
						'rm_product_id' => $rm_pid,
						'rm_name'       => $rm_name,
						'dia_mm'        => $rm_dia,
						'wires'         => (int)$rm['total_wire_count'],
						'pct_share'     => (float)$rm['pct_share'],
						'net_kg'        => $net_kg,
						'gross_kg'      => $gross_kg,
					);

					$rk = ($rm_pid > 0) ? ('P_' . $rm_pid) : ('N_' . strtoupper($rm_name));
					if ($rm_pid > 0) $rm_ids_seen[$rm_pid] = true;
					if (!isset($rm_purchase_agg[$rk])) {
						$rm_purchase_agg[$rk] = array(
							'rm_product_id' => $rm_pid,
							'rm_name'       => $rm_name,
							'dia_mm'        => $rm_dia,
							'material'      => $rm_mat . ($plan_grade_name ? ' ' . $plan_grade_name : ''),
							'net_kg'        => 0.0,
							'gross_kg'      => 0.0,
							'plan_tags'     => array(),
						);
					}
					$rm_purchase_agg[$rk]['net_kg']   = round($rm_purchase_agg[$rk]['net_kg'] + $net_kg, 2);
					$rm_purchase_agg[$rk]['gross_kg'] = round($rm_purchase_agg[$rk]['gross_kg'] + $gross_kg, 2);
					$ptag = $pcode . ' (' . ($p['spec_label'] ?: $p['out_name']) . ')';
					if (!in_array($ptag, $rm_purchase_agg[$rk]['plan_tags'], true)) {
						$rm_purchase_agg[$rk]['plan_tags'][] = $ptag;
					}
				}
			} else {
				// Fallback if plan has no Product Design
				$rm_pid  = intval($p['in_product_id'] ?? 0);
				$rm_name = !empty($p['in_name']) ? $p['in_name'] : (!empty($p['input_wire_dia']) ? $p['input_wire_dia'] : 'Unspecified RM');
				$net_kg   = $rem_fg;
				$gross_kg = round($rem_fg * 1.03, 2);
				if ($rm_pid > 0) $rm_ids_seen[$rm_pid] = true;
				$plan_rms[] = array('rm_product_id' => $rm_pid, 'rm_name' => $rm_name, 'dia_mm' => 0, 'wires' => intval($p['wire_count']), 'pct_share' => 100, 'net_kg' => $net_kg, 'gross_kg' => $gross_kg);

				$rk = ($rm_pid > 0) ? ('P_' . $rm_pid) : ('N_' . strtoupper($rm_name));
				if (!isset($rm_purchase_agg[$rk])) {
					$rm_purchase_agg[$rk] = array(
						'rm_product_id' => $rm_pid, 'rm_name' => $rm_name, 'dia_mm' => 0,
						'material' => trim((string)$p['material_grade']), 'net_kg' => 0.0, 'gross_kg' => 0.0, 'plan_tags' => array()
					);
				}
				$rm_purchase_agg[$rk]['net_kg']   = round($rm_purchase_agg[$rk]['net_kg'] + $net_kg, 2);
				$rm_purchase_agg[$rk]['gross_kg'] = round($rm_purchase_agg[$rk]['gross_kg'] + $gross_kg, 2);
				$rm_purchase_agg[$rk]['plan_tags'][] = $pcode;
			}

			$plan_breakdowns[] = array(
				'plan_id'    => (int)$p['plan_id'],
				'plan_code'  => $pcode,
				'status'     => $p['status'],
				'spec_label' => !empty($p['spec_label']) ? $p['spec_label'] : ($p['out_name'] ?: ('Plan #' . $p['plan_id'])),
				'grade_name' => $plan_grade_name ?: trim((string)$p['material_grade']),
				'rem_fg_kg'  => $rem_fg,
				'scrap_pct'  => $scrap_pct,
				'design'     => $des_hdr,
				'sub_stages' => $plan_subs,
				'rm_wires'   => $plan_rms,
			);
		}

		// Attach live Store Stock, WIP Stock & Pending Open PO Qty to Consolidated RM Purchase List
		$rm_id_list = array_keys($rm_ids_seen);
		$store_map  = $this->Productdesignmodel->get_rm_store_stock_map($rm_id_list);
		$wip_map    = $this->Productdesignmodel->get_rm_wip_stock_map($rm_id_list);

		$rm_purchase_list = array();
		foreach ($rm_purchase_agg as $row) {
			$pid = (int)$row['rm_product_id'];
			$st  = ($pid > 0 && isset($store_map[$pid])) ? max(0, (float)$store_map[$pid]) : 0.0;
			$wp  = ($pid > 0 && isset($wip_map[$pid])) ? max(0, (float)$wip_map[$pid]) : 0.0;
			$qcp = ($pid > 0 && isset($qc_pending_map[$pid])) ? max(0, (float)$qc_pending_map[$pid]) : 0.0;
			$po  = ($pid > 0 && isset($open_po_map[$pid])) ? max(0, (float)$open_po_map[$pid]) : 0.0;
			$buy = max(0, round($row['gross_kg'] - $st - $wp - $qcp - $po, 2));

			$row['store_kg']      = round($st, 2);
			$row['wip_kg']        = round($wp, 2);
			$row['qc_pending_kg'] = round($qcp, 2);
			$row['open_po_kg']    = round($po, 2);
			$row['to_buy_kg']     = $buy;
			$rm_purchase_list[] = $row;
		}

		usort($rm_purchase_list, function($a, $b) {
			if ($a['to_buy_kg'] != $b['to_buy_kg']) return ($b['to_buy_kg'] > $a['to_buy_kg']) ? 1 : -1;
			return strcmp($a['rm_name'], $b['rm_name']);
		});

		return array(
			'plan_breakdowns'    => $plan_breakdowns,
			'sub_strand_summary' => array_values($sub_strand_agg),
			'rm_purchase_list'   => $rm_purchase_list,
		);
	}

	public function planlist()
	{
		redirect('Production/plan');
	}

	public function plan_entry()
	{
		$plan_id = $this->input->post('plan_id');
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit'] = $this->Base->get_all_unit();
		$result['product_type'] = $this->Base->get_all_product_type();
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['machines'] = $this->get_rope_production_machines();
		$result['rm_products'] = $this->db->query("
			SELECT P.product_id, P.name, P.size, P.hsn_code,
			       COALESCE((SELECT SUM(PS.recive_stock_level) FROM product_stock PS WHERE PS.product_id = P.product_id), 0) AS store_stock_kg,
			       COALESCE((SELECT SUM(S.weight) FROM stock S WHERE S.stock_dept = 'WIP' AND S.product_id = P.product_id), 0) AS wip_stock_kg
			FROM product P
			WHERE P.status = 'Active' AND P.product_type IN ('RM', 'Raw Material')
			ORDER BY P.name ASC
		")->result_array();
		$result['fg_products'] = $this->db->query("SELECT product_id, name, size, hsn_code FROM product WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods') ORDER BY CAST(size AS DECIMAL(10,2)) ASC, name ASC")->result_array();

		// Pending Customer Orders available to link to this Production Plan
		// Filter OUT orders that are ALREADY fully planned in another active plan so they never repeat!
		$ord_dash = $this->Dispatchmodel->get_order_demand_dashboard(true);
		$all_q = isset($ord_dash['customer_queue']) ? $ord_dash['customer_queue'] : array();
		$result['linked_detail_ids'] = array();

		if (!empty($plan_id)) {
			$result['res2'] = $this->db->get_where('production_plan', array('plan_id' => (int)$plan_id))->result_array();
			$lrows = $this->db->select('schedule_details_id')->get_where('plan_order_map', array('plan_id' => (int)$plan_id))->result_array();
			foreach ($lrows as $lr) {
				$result['linked_detail_ids'][] = intval($lr['schedule_details_id']);
			}
		}

		$available_orders = array();
		$hidden_planned_cnt = 0;
		foreach ($all_q as $oq) {
			$did_i = intval($oq['details_id']);
			$belongs_here = in_array($did_i, $result['linked_detail_ids'], true);
			if ($belongs_here || empty($oq['is_fully_planned'])) {
				$available_orders[] = $oq;
			} else {
				$hidden_planned_cnt++;
			}
		}
		$result['pending_orders'] = $available_orders;
		$result['hidden_planned_count'] = $hidden_planned_cnt;

		// Optional 1-click prefill from Customer Orders Command Center
		$prefill_prod = intval($this->input->post('prefill_product_id'));
		if (empty($plan_id) && $prefill_prod > 0) {
			$prefill_dids = array_filter(array_map('intval', explode(',', (string)$this->input->post('prefill_detail_ids'))));
			$result['linked_detail_ids'] = $prefill_dids;
			$result['prefill'] = array(
				'product_id' => $prefill_prod,
				'grade_id' => intval($this->input->post('prefill_grade_id')),
				'grade_name' => trim((string)$this->input->post('prefill_grade_name')),
				'qty' => floatval($this->input->post('prefill_qty')),
				'priority' => trim((string)$this->input->post('prefill_priority')) ?: 'Normal',
				'due_date' => trim((string)$this->input->post('prefill_due_date')),
				'customer_id' => intval($this->input->post('prefill_customer_id')),
				'po_ref' => trim((string)$this->input->post('prefill_po_ref')),
				'packing' => trim((string)$this->input->post('prefill_packing')) ?: 'Wooden Reel',
				'detail_ids' => $prefill_dids
			);
		}
		
		$customer_pos_map = array();
		if ($this->db->table_exists('customer_schedule')) {
			$po_rows = $this->db->query("
				SELECT customer_id, TRIM(customer_po) AS customer_po
				FROM customer_schedule
				WHERE status = 'Active' AND TRIM(COALESCE(customer_po,'')) <> ''
				ORDER BY schedule_id DESC
			")->result_array();
			foreach ($po_rows as $pr) {
				$pcid = intval($pr['customer_id']);
				if (!isset($customer_pos_map[$pcid])) $customer_pos_map[$pcid] = array();
				if (!in_array($pr['customer_po'], $customer_pos_map[$pcid], true)) {
					$customer_pos_map[$pcid][] = $pr['customer_po'];
				}
			}
		}
		$result['customer_pos_map'] = $customer_pos_map;

		$this->load->view('production/plan/entry_form_ajax', $result);
	}

	public function plan_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');
		
		$plan_id = intval($this->input->post('plan_id'));
		$mc_id = trim((string)$this->input->post('mc_id'));
		$order_ref = trim((string)$this->input->post('order_ref'));
		$customer_id = intval($this->input->post('customer_id'));
		$customer_name = trim((string)$this->input->post('customer_name'));
		if ($customer_id > 0 && $customer_name === '') {
			$crow = $this->db->select('name')->get_where('customer', array('id' => $customer_id))->row_array();
			if (!empty($crow['name'])) $customer_name = $crow['name'];
		}
		$due_date_raw = trim((string)$this->input->post('due_date'));
		$due_date = !empty($due_date_raw) ? date('Y-m-d', strtotime($due_date_raw)) : NULL;
		$plan_shift = trim((string)$this->input->post('plan_shift')) ?: 'Both';
		$priority = trim((string)$this->input->post('priority')) ?: 'Normal';

		$item_category = trim((string)$this->input->post('item_category')) ?: 'Strand';
		$operation = trim((string)$this->input->post('operation')) ?: 'Finish';
		$material_grade = trim((string)$this->input->post('material_grade')) ?: 'SS';
		$construction = trim((string)$this->input->post('construction'));
		$spec_label = trim((string)$this->input->post('spec_label'));
		$input_wire_dia = trim((string)$this->input->post('input_wire_dia'));
		$wire_count = intval($this->input->post('wire_count'));
		$wt_mt = floatval($this->input->post('wt_mt'));
		$mc_speed = floatval($this->input->post('mc_speed'));
		$pitch = floatval($this->input->post('pitch'));
		$line_speed = floatval($this->input->post('line_speed'));
		if ($line_speed <= 0 && $mc_speed > 0 && $pitch > 0) {
			$line_speed = round(($mc_speed * $pitch) / 1000, 2);
		}
		$mc_capacity = floatval($this->input->post('mc_capacity'));
		if ($mc_capacity <= 0 && $line_speed > 0) {
			$mc_capacity = round($line_speed * 60, 1);
		}
		$shift_hours = floatval($this->input->post('shift_hours'));
		if ($shift_hours <= 0) $shift_hours = 11.50;
		$shift_target_100 = floatval($this->input->post('shift_target_100'));
		if ($shift_target_100 <= 0 && $mc_capacity > 0) {
			$shift_target_100 = round($mc_capacity * $shift_hours, 0);
		}
		$lay_length = trim((string)$this->input->post('lay_length'));
		if ($lay_length === '' && $pitch > 0) {
			$lay_length = $pitch . ' mm';
		}
		$lay_direction = trim((string)$this->input->post('lay_direction')) ?: 'RH (Z)';

		$in_product_id = intval($this->input->post('in_product_id'));
		$out_product_id = intval($this->input->post('out_product_id'));
		$design_id = intval($this->input->post('design_id'));
		$merge_into_plan_id = intval($this->input->post('merge_into_plan_id'));
		$auto_merge_open = intval($this->input->post('auto_merge_open'));
		if ($in_product_id > 0) {
			$rm_row = $this->db->select('name')->get_where('product', array('product_id' => $in_product_id))->row_array();
			if (!empty($rm_row['name'])) $input_wire_dia = $rm_row['name'];
		}
		$size = trim((string)$this->input->post('size'));
		$tolerance = trim((string)$this->input->post('tolerance'));
		$min_size = trim((string)$this->input->post('min_size'));
		$max_size = trim((string)$this->input->post('max_size'));
		$grade_id = intval($this->input->post('grade_id'));
		$grade_id = $this->Storemodel->resolve_grade_id_from_product($in_product_id, $grade_id, $material_grade . ' ' . $input_wire_dia);

		$target_qty = floatval($this->input->post('target_qty'));
		$qty_unit = trim((string)$this->input->post('qty_unit')) ?: 'Kg';
		$target_mtrs = floatval($this->input->post('target_mtrs'));
		if ($target_qty <= 0 && $target_mtrs > 0 && $wt_mt > 0) {
			$target_qty = round(($wt_mt * $target_mtrs) / 1000, 2);
		} elseif ($target_mtrs <= 0 && $target_qty > 0 && $wt_mt > 0) {
			$target_mtrs = round(($target_qty * 1000) / $wt_mt, 2);
		}
		$target_speed = floatval($this->input->post('target_speed'));
		if ($target_speed <= 0 && $mc_capacity > 0 && $wt_mt > 0) {
			$target_speed = round(($mc_capacity * $wt_mt) / 1000, 2);
		}
		if ($target_speed <= 0) $target_speed = 25.00;

		$uts_req = trim((string)$this->input->post('uts_req'));
		$breaking_load_req = trim((string)$this->input->post('breaking_load_req'));
		$dia = trim((string)$this->input->post('dia'));
		$spool_coil = trim((string)$this->input->post('spool_coil'));
		$spool_length = trim((string)$this->input->post('spool_length'));
		$process_stage = trim((string)$this->input->post('process_stage')) ?: ($item_category === 'Rope' ? 'Rope Closing' : 'Stranding');
		$other_demand = trim((string)$this->input->post('other_demand'));
		$start_date_time = trim((string)$this->input->post('start_date_time'));
		$status = trim((string)$this->input->post('status')) ?: 'Planned';

		if ($spec_label === '') {
			$parts = array();
			if ($size !== '') $parts[] = $size . ' mm';
			$parts[] = $item_category;
			if ($construction !== '') $parts[] = '(' . $construction . ')';
			if ($material_grade !== '') $parts[] = $material_grade;
			$spec_label = implode(' ', $parts);
		}
		if ($dia === '' && $size !== '') {
			$dia = $size . ' mm';
		}

		if ($target_qty <= 0) {
			echo "Target Quantity must be greater than 0.";
			return;
		}
		
		if (empty($start_date_time)) {
			$start_date_time = date('Y-m-d H:i:s');
		} else {
			$start_date_time = date('Y-m-d H:i:s', strtotime($start_date_time));
		}

		$stage_spooling = trim((string)$this->input->post('stage_spooling')) ?: 'Pending';
		$stage_stranding = trim((string)$this->input->post('stage_stranding')) ?: 'Pending';
		$default_closing = ($item_category === 'Rope') ? 'Pending' : 'N/A';
		$stage_closing = trim((string)$this->input->post('stage_closing')) ?: $default_closing;
		$stage_rewinding = trim((string)$this->input->post('stage_rewinding')) ?: 'Pending';
		$stage_qc = trim((string)$this->input->post('stage_qc')) ?: 'Pending';
		
		$plan_source = trim((string)$this->input->post('plan_source')) ?: 'Customer Order';
		$sched_detail_ids_raw = trim((string)$this->input->post('schedule_detail_ids'));
		$sched_detail_ids_arr = array_values(array_unique(array_filter(array_map('intval', explode(',', $sched_detail_ids_raw)))));
		if ($plan_source === 'Make-to-Stock') {
			$sched_detail_ids_arr = array();
		} elseif (!empty($sched_detail_ids_arr)) {
			$plan_source = 'Customer Order';
		} elseif ($customer_id <= 0 && $order_ref === '') {
			$plan_source = 'Make-to-Stock';
		}

		$data = array(
			'order_ref' => $order_ref,
			'plan_source' => $plan_source,
			'schedule_detail_ids' => implode(',', $sched_detail_ids_arr),
			'mc_id' => $mc_id,
			'in_product_id' => $in_product_id,
			'out_product_id' => $out_product_id,
			'design_id' => $design_id,
			'size' => $size,
			'tolerance' => $tolerance,
			'min_size' => $min_size,
			'max_size' => $max_size,
			'grade_id' => $grade_id,
			'target_qty' => $target_qty,
			'qty_unit' => $qty_unit,
			'target_mtrs' => $target_mtrs,
			'target_speed' => $target_speed,
			'customer_name' => $customer_name,
			'customer_id' => $customer_id,
			'due_date' => $due_date,
			'plan_shift' => $plan_shift,
			'priority' => $priority,
			'item_category' => $item_category,
			'operation' => $operation,
			'material_grade' => $material_grade,
			'construction' => $construction,
			'spec_label' => $spec_label,
			'input_wire_dia' => $input_wire_dia,
			'wire_count' => $wire_count,
			'wt_mt' => $wt_mt,
			'mc_speed' => $mc_speed,
			'pitch' => $pitch,
			'line_speed' => $line_speed,
			'mc_capacity' => $mc_capacity,
			'shift_hours' => $shift_hours,
			'shift_target_100' => $shift_target_100,
			'lay_length' => $lay_length,
			'lay_direction' => $lay_direction,
			'uts_req' => $uts_req,
			'breaking_load_req' => $breaking_load_req,
			'dia' => $dia,
			'spool_coil' => $spool_coil,
			'spool_length' => $spool_length,
			'process_stage' => $process_stage,
			'stage_spooling' => $stage_spooling,
			'stage_stranding' => $stage_stranding,
			'stage_closing' => $stage_closing,
			'stage_rewinding' => $stage_rewinding,
			'stage_qc' => $stage_qc,
			'other_demand' => $other_demand,
			'start_date_time' => $start_date_time,
			'status' => $status
		);
		
		if ($plan_id > 0) {
			$existing_plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
			$old_mcs = !empty($existing_plan['mc_id']) ? array_filter(explode(',', $existing_plan['mc_id'])) : array();
			$new_mcs = !empty($mc_id) ? array_filter(explode(',', $mc_id)) : array();

			// If mc_id was explicitly sent (even empty via form), update it
			$start_times_json = !empty($existing_plan['mc_start_times']) ? json_decode($existing_plan['mc_start_times'], true) : array();
			foreach ($new_mcs as $m_id) {
				if (!empty($m_id)) {
					$start_times_json[$m_id] = $start_date_time;
				}
			}
			$data['mc_start_times'] = json_encode($start_times_json);
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->update('production_plan', $data, array('plan_id' => $plan_id));
			$saved_plan_id = $plan_id;
			$this->sync_plan_order_map($saved_plan_id, $sched_detail_ids_arr, $target_qty);
			
			$all_affected = array_unique(array_merge($old_mcs, $new_mcs));
			foreach ($all_affected as $m_id) {
				if (!empty($m_id)) $this->recalculate_plan_times($m_id);
			}
			echo "Update";
		} else {
			// Smart Merge: If an open / running plan already exists for the exact same Product + Grade, append into it!
			$target_open_plan = null;
			if ($merge_into_plan_id > 0) {
				$cand = $this->db->get_where('production_plan', array('plan_id' => $merge_into_plan_id))->row_array();
				if (!empty($cand) && !in_array($cand['status'], array('Completed', 'Cancelled'), true)) {
					$target_open_plan = $cand;
				}
			} elseif ($auto_merge_open === 1 && $out_product_id > 0) {
				$this->db->from('production_plan');
				$this->db->where('out_product_id', $out_product_id);
				if ($grade_id > 0) $this->db->where('grade_id', $grade_id);
				$this->db->where_not_in('status', array('Completed', 'Cancelled'));
				$this->db->order_by("FIELD(status, 'Running', 'Planned', 'QC Pending', 'On Hold')", '', FALSE);
				$this->db->order_by('plan_id', 'DESC');
				$target_open_plan = $this->db->limit(1)->get()->row_array();
			}

			if (!empty($target_open_plan)) {
				$mid_plan_id = intval($target_open_plan['plan_id']);
				$new_target_qty = round(floatval($target_open_plan['target_qty']) + $target_qty, 2);
				$use_wt = ($wt_mt > 0) ? $wt_mt : floatval($target_open_plan['wt_mt']);
				$new_target_mtrs = ($use_wt > 0) ? round(($new_target_qty * 1000) / $use_wt, 2) : round(floatval($target_open_plan['target_mtrs']) + $target_mtrs, 2);

				// Merge customer names & PO refs cleanly without duplication
				$merged_cust = trim((string)$target_open_plan['customer_name']);
				if ($customer_name !== '' && stripos($merged_cust, $customer_name) === false) {
					$merged_cust = ($merged_cust !== '') ? ($merged_cust . ' + ' . $customer_name) : $customer_name;
				}
				$merged_ref = trim((string)$target_open_plan['order_ref']);
				if ($order_ref !== '' && stripos($merged_ref, $order_ref) === false) {
					$merged_ref = ($merged_ref !== '') ? ($merged_ref . ', ' . $order_ref) : $order_ref;
				}

				// Keep higher priority & earlier due date
				$pr_rank = array('Urgent' => 1, 'High' => 2, 'Normal' => 3, 'Low' => 4);
				$old_pr = !empty($target_open_plan['priority']) ? $target_open_plan['priority'] : 'Normal';
				$merged_pr = (($pr_rank[$priority] ?? 3) < ($pr_rank[$old_pr] ?? 3)) ? $priority : $old_pr;

				$merged_due = $target_open_plan['due_date'];
				if (!empty($due_date) && (empty($merged_due) || $due_date < $merged_due)) {
					$merged_due = $due_date;
				}

				// Merge linked schedule_detail_ids (keep all existing + append new!)
				$existing_map_rows = $this->db->select('schedule_details_id')->get_where('plan_order_map', array('plan_id' => $mid_plan_id))->result_array();
				$existing_dids = array();
				foreach ($existing_map_rows as $emr) {
					$existing_dids[] = intval($emr['schedule_details_id']);
				}
				$all_dids = array_values(array_unique(array_merge($existing_dids, $sched_detail_ids_arr)));

				$merge_upd = array(
					'target_qty' => $new_target_qty,
					'target_mtrs' => $new_target_mtrs,
					'customer_name' => $merged_cust,
					'order_ref' => $merged_ref,
					'priority' => $merged_pr,
					'due_date' => $merged_due,
					'schedule_detail_ids' => implode(',', $all_dids),
					'update_by' => $user_email,
					'update_date' => $today,
				);
				if ($design_id > 0 && intval($target_open_plan['design_id']) <= 0) {
					$merge_upd['design_id'] = $design_id;
				}
				$this->db->update('production_plan', $merge_upd, array('plan_id' => $mid_plan_id));
				$this->sync_plan_order_map($mid_plan_id, $all_dids, $new_target_qty);

				foreach (array_filter(explode(',', (string)$target_open_plan['mc_id'])) as $m_id) {
					if (!empty($m_id)) $this->recalculate_plan_times($m_id);
				}
				echo "Merged:" . ($target_open_plan['plan_code'] ?: ('P' . $mid_plan_id));
				return;
			}

			$prefix_code = 'RP-' . date('M') . '-';
			$max_num = 0;
			$existing_codes = $this->db->select('plan_code')->like('plan_code', $prefix_code, 'after')->get('production_plan')->result_array();
			foreach ($existing_codes as $ec) {
				if (preg_match('/(\d+)$/', (string)$ec['plan_code'], $cm)) {
					$n = intval($cm[1]);
					if ($n > $max_num) $max_num = $n;
				}
			}
			$data['plan_code'] = $prefix_code . str_pad($max_num + 1, 2, '0', STR_PAD_LEFT);
			
			$new_mcs = !empty($mc_id) ? array_filter(explode(',', $mc_id)) : array();
			if (!empty($new_mcs)) {
				$start_times_json = array();
				foreach ($new_mcs as $m_id) {
					$start_times_json[$m_id] = $start_date_time;
				}
				$data['mc_start_times'] = json_encode($start_times_json);
			}
			
			$data['plan_order'] = 1;
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$this->db->insert('production_plan', $data);
			$saved_plan_id = $this->db->insert_id();
			$this->sync_plan_order_map($saved_plan_id, $sched_detail_ids_arr, $target_qty);
			
			foreach ($new_mcs as $m_id) {
				if (!empty($m_id)) $this->recalculate_plan_times($m_id);
			}
			echo "Save";
		}
	}

	private function sync_plan_order_map($plan_id, $detail_ids, $target_qty)
	{
		$plan_id = intval($plan_id);
		if ($plan_id <= 0) return;
		$this->db->delete('plan_order_map', array('plan_id' => $plan_id));
		if (empty($detail_ids)) return;

		$rem_alloc = floatval($target_qty);
		$now = date('Y-m-d H:i:s');
		foreach ($detail_ids as $did) {
			$did = intval($did);
			if ($did <= 0) continue;
			$det = $this->db->select('schedule_id, order_qty, send_qty')->get_where('customer_schedule_details', array('details_id' => $did))->row_array();
			if (empty($det)) continue;
			$pend = max(0, floatval($det['order_qty']) - floatval($det['send_qty']));
			$alloc = ($rem_alloc > 0) ? min($pend, $rem_alloc) : 0;
			$rem_alloc = max(0, $rem_alloc - $alloc);
			$this->db->insert('plan_order_map', array(
				'plan_id' => $plan_id,
				'schedule_id' => intval($det['schedule_id']),
				'schedule_details_id' => $did,
				'allocated_qty' => round($alloc, 2),
				'save_date' => $now
			));
		}
	}

	public function plan_quick_update()
	{
		$plan_id = intval($this->input->post('plan_id'));
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) {
			echo "Plan not found";
			return;
		}

		$mode = $this->input->post('qty_mode') ?: 'add';
		$input_qty = floatval($this->input->post('qty_val'));
		$input_mtrs = floatval($this->input->post('mtrs_val'));

		if ($mode === 'set') {
			$new_produced_qty = max(0, $input_qty);
			$new_produced_mtrs = max(0, $input_mtrs);
		} elseif ($mode === 'sub') {
			$new_produced_qty = max(0, floatval($plan['produced_qty']) - $input_qty);
			$new_produced_mtrs = max(0, floatval($plan['produced_mtrs']) - $input_mtrs);
		} elseif ($mode === 'reset') {
			$new_produced_qty = 0;
			$new_produced_mtrs = 0;
		} else {
			$new_produced_qty = max(0, floatval($plan['produced_qty']) + $input_qty);
			$new_produced_mtrs = max(0, floatval($plan['produced_mtrs']) + $input_mtrs);
		}

		$status = trim((string)$this->input->post('status')) ?: $plan['status'];
		$process_stage = trim((string)$this->input->post('process_stage')) ?: $plan['process_stage'];
		$stage_spooling = trim((string)$this->input->post('stage_spooling')) ?: $plan['stage_spooling'];
		$stage_stranding = trim((string)$this->input->post('stage_stranding')) ?: $plan['stage_stranding'];
		$stage_closing = trim((string)$this->input->post('stage_closing')) ?: $plan['stage_closing'];
		$stage_rewinding = trim((string)$this->input->post('stage_rewinding')) ?: $plan['stage_rewinding'];
		$stage_qc = trim((string)$this->input->post('stage_qc')) ?: $plan['stage_qc'];

		if ($status === 'Planned' && ($new_produced_qty > 0 || $new_produced_mtrs > 0 || $stage_spooling === 'In Progress' || $stage_stranding === 'In Progress')) {
			$status = 'Running';
		}

		$upd = array(
			'produced_qty' => $new_produced_qty,
			'produced_mtrs' => $new_produced_mtrs,
			'status' => $status,
			'process_stage' => $process_stage,
			'stage_spooling' => $stage_spooling,
			'stage_stranding' => $stage_stranding,
			'stage_closing' => $stage_closing,
			'stage_rewinding' => $stage_rewinding,
			'stage_qc' => $stage_qc,
			'update_by' => $this->session->userdata('login_emp_id'),
			'update_date' => date('Y-m-d H:i:s'),
		);

		$this->db->update('production_plan', $upd, array('plan_id' => $plan_id));

		if (!empty($plan['mc_id'])) {
			foreach (array_filter(explode(',', $plan['mc_id'])) as $m_id) {
				$this->recalculate_plan_times($m_id);
			}
		}

		echo "Success";
	}

	public function plan_delete()
	{
		$plan_id = intval($this->input->post('plan_id'));
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (!empty($plan)) {
			$this->db->delete('plan_order_map', array('plan_id' => $plan_id));
			$this->db->delete('production_plan', array('plan_id' => $plan_id));
			if (!empty($plan['mc_id'])) {
				foreach (array_filter(explode(',', $plan['mc_id'])) as $m_id) {
					$this->recalculate_plan_times($m_id);
				}
			}
			echo "Success";
		} else {
			echo "Plan not found";
		}
	}

	public function plan_reorder()
	{
		$plan_id = $this->input->post('plan_id');
		$direction = $this->input->post('direction'); // 'up' or 'down'
		
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) {
			echo "Plan not found";
			return;
		}
		
		$mc_id = $plan['mc_id'];
		$curr_order = intval($plan['plan_order']);
		
		if ($direction === 'up') {
			// Find the plan just above this one
			$prev = $this->db->order_by('plan_order', 'DESC')
							 ->get_where('production_plan', array(
								 'mc_id' => $mc_id,
								 'plan_order <' => $curr_order,
								 'status !=' => 'Completed',
								 'status !=' => 'Cancelled'
							 ))->row_array();
			if (!empty($prev)) {
				$this->db->update('production_plan', array('plan_order' => $prev['plan_order']), array('plan_id' => $plan_id));
				$this->db->update('production_plan', array('plan_order' => $curr_order), array('plan_id' => $prev['plan_id']));
			}
		} else {
			// Find the plan just below this one
			$next = $this->db->order_by('plan_order', 'ASC')
							 ->get_where('production_plan', array(
								 'mc_id' => $mc_id,
								 'plan_order >' => $curr_order,
								 'status !=' => 'Completed',
								 'status !=' => 'Cancelled'
							 ))->row_array();
			if (!empty($next)) {
				$this->db->update('production_plan', array('plan_order' => $next['plan_order']), array('plan_id' => $plan_id));
				$this->db->update('production_plan', array('plan_order' => $curr_order), array('plan_id' => $next['plan_id']));
			}
		}
		
		$this->recalculate_plan_times($mc_id);
		echo "Success";
	}

	public function recalculate_plan_times($mc_id)
	{
		$this->db->where("FIND_IN_SET('$mc_id', mc_id) > 0");
		$this->db->where('status !=', 'Completed');
		$this->db->where('status !=', 'Cancelled');
		$plans = $this->db->get('production_plan')->result_array();
		
		// Sort plans in PHP using machine-specific order from mc_orders column
		usort($plans, function($a, $b) use ($mc_id) {
			$orders_a = !empty($a['mc_orders']) ? json_decode($a['mc_orders'], true) : array();
			$order_a = isset($orders_a[$mc_id]) ? intval($orders_a[$mc_id]) : intval($a['plan_order']);
			
			$orders_b = !empty($b['mc_orders']) ? json_decode($b['mc_orders'], true) : array();
			$order_b = isset($orders_b[$mc_id]) ? intval($orders_b[$mc_id]) : intval($b['plan_order']);
			
			if ($order_a == $order_b) {
				return intval($a['plan_id']) - intval($b['plan_id']);
			}
			return $order_a - $order_b;
		});
		
		$current_time = date('Y-m-d H:i:s');
		$previous_finish = $current_time;
		
		foreach($plans as $index => $p)
		{
			if ($index == 0) {
				$start_times_json = !empty($p['mc_start_times']) ? json_decode($p['mc_start_times'], true) : array();
				$mc_start = isset($start_times_json[$mc_id]) ? $start_times_json[$mc_id] : $p['start_date_time'];
				$start = !empty($mc_start) ? $mc_start : $current_time;
			} else {
				$start = $previous_finish;
			}
			
			$qty_to_produce = floatval($p['target_qty']) - floatval($p['produced_qty']);
			if ($qty_to_produce < 0) $qty_to_produce = 0;
			
			$speed = floatval($p['target_speed']);
			if ($speed <= 0) $speed = 20.00; // default speed fallback
			
			// Note: We calculate independently for each machine, so we do NOT multiply speed.
			// Each machine produces at its own speed.
			$duration_hours = $qty_to_produce / $speed;
			
			$start_ts = strtotime($start);
			$finish_ts = $start_ts + round($duration_hours * 3600);
			$finish = date('Y-m-d H:i:s', $finish_ts);
			
			// Save the machine-specific start and finish times
			$start_times_json = !empty($p['mc_start_times']) ? json_decode($p['mc_start_times'], true) : array();
			$start_times_json[$mc_id] = $start;
			
			$finish_times_json = !empty($p['mc_finish_times']) ? json_decode($p['mc_finish_times'], true) : array();
			$finish_times_json[$mc_id] = $finish;
			
			$current_mc_orders = !empty($p['mc_orders']) ? json_decode($p['mc_orders'], true) : array();
			$current_mc_orders[$mc_id] = $index + 1;
			
			$this->db->update('production_plan', array(
				'start_date_time' => $start,
				'finish_date_time' => $finish,
				'plan_order' => $index + 1,
				'mc_orders' => json_encode($current_mc_orders),
				'mc_start_times' => json_encode($start_times_json),
				'mc_finish_times' => json_encode($finish_times_json)
			), array('plan_id' => $p['plan_id']));
			
			$previous_finish = $finish;
		}
	}

	public function print_operator_plan()
	{
		$mc_id = $this->uri->segment(3);
		$result['machine'] = $this->db->get_where('machine_list', array('mc_id' => $mc_id))->row_array();
		
		$this->db->select('A.*, P_in.name as in_name, P_out.name as out_name, G.name as gname');
		$this->db->from('production_plan A');
		$this->db->join('product P_in', 'P_in.product_id = A.in_product_id', 'left');
		$this->db->join('product P_out', 'P_out.product_id = A.out_product_id', 'left');
		$this->db->join('product_grade G', 'G.id = A.grade_id', 'left');
		$this->db->where("FIND_IN_SET('$mc_id', A.mc_id) > 0");
		$this->db->where('A.status !=', 'Completed');
		$this->db->where('A.status !=', 'Cancelled');
		$plans = $this->db->get()->result_array();
		
		// Sort plans in PHP using machine-specific order from mc_orders column
		usort($plans, function($a, $b) use ($mc_id) {
			$orders_a = !empty($a['mc_orders']) ? json_decode($a['mc_orders'], true) : array();
			$order_a = isset($orders_a[$mc_id]) ? intval($orders_a[$mc_id]) : intval($a['plan_order']);
			
			$orders_b = !empty($b['mc_orders']) ? json_decode($b['mc_orders'], true) : array();
			$order_b = isset($orders_b[$mc_id]) ? intval($orders_b[$mc_id]) : intval($b['plan_order']);
			
			if ($order_a == $order_b) {
				return intval($a['plan_id']) - intval($b['plan_id']);
			}
			return $order_a - $order_b;
		});
		
		$result['plans'] = $plans;
		$this->load->view('production/plan/print_card', $result);
	}



	//get machine plan
	public function fun_machine_plan()
	{
		if(isset($_REQUEST['mc_id']))
		{
			$mc_id = $_REQUEST['mc_id'];
			$result = $this->Productionmodel->fun_get_machine_running_plan($mc_id);
			if(!empty($result)){
				?>
					<table class="table table-sm" style="margin-top: 10px;" >
						<tr style="background-color: #d4d5d6;">
							<th>Plan Rank</th>
							<th>Inlet - Outlet</th>
							<th>Order Qty</th>
							<th>Prod Qty</th>
							<th>Bal Qty</th>
							<th>Start Date</th>
							<th>End Date</th>
						</tr>
						<?php 
							foreach($result as $r)
							{
								$startDateTime = $this->Base->change_date_dmy_hisa($r['startDateTime']);
								$endDateTime = $this->Base->change_date_dmy_hisa($r['endDateTime']);
								?>
									<tr>
										<td><?php echo $r['planRank'];?></td>
										<td>
											<?php echo $r['in_size'].' - '.$r['out_size'];?>
											<br>
											<?php echo $r['grade_name'].' - '.$r['product_type_name'];?>
										</td>
										<td><?php echo $r['orderQty'];?></td>
										<td><?php echo $r['prodQty'];?></td>
										<td><?php echo $r['balQty'];?></td>
										<td><?php echo $startDateTime;?></td>
										<td><?php echo $endDateTime;?></td>
									</tr>
								<?php
							}
						?>
						<tr>
							<th colspan="8"><input type='radio' checked onclick="radio_function_for_startdate(this.value)" id='planRankRadio' value="end~<?php echo $startDateTime.'~'.$endDateTime;?>"> At End Previous</th>
						</tr>
					</table>
				<?php
			}
		}//strlen
	}//function close



	//get machine plan rank
	public function fun_machine_plan_rank()
	{
		if(isset($_REQUEST['mc_id']))
		{
			$mc_id = $_REQUEST['mc_id'];
			$result = $this->Productionmodel->fun_get_machine_running_plan_rank($mc_id);
			if(!empty($result)){
				echo $result[0]['planRank'];
			}
		}//strlen
	}//function close


	public function newProgramSave() 
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');

		// Get form data from POST request
		$planid = $this->input->post('planid');
		$dept = $this->input->post('dept');
		$mc_no = $this->input->post('mc_no');
		$mcSpeed = $this->input->post('mcSpeed');
		$orderNo = $this->input->post('orderNo'); 
		$planRank = $this->input->post('planRank');
		$oldPlanRank = $this->input->post('oldPlanRank');
		$coating = $this->input->post('coating');
		$inletGrade = $this->input->post('inletGrade');
		$inletSize = $this->input->post('inletSize');
		$outletgrade = $this->input->post('outletgrade');
		$outletSize = $this->input->post('outletSize');
		$reqUTS = $this->input->post('reqUTS');
		$tollness = $this->input->post('tollness');
		$orderQty = $this->input->post('orderQty');
		$prodQty = $this->input->post('prodQty');
		$balQty = $this->input->post('balQty');
		$readingMtr = $this->input->post('readingMtr');
		$oilDry = $this->input->post('oilDry');
		$coilWeight = $this->input->post('coilWeight');
		$currentSpeed = $this->input->post('currentSpeed');
		$pro100Per = $this->input->post('pro100Per');
		$pro75per = $this->input->post('pro75per');
		$partyName = $this->input->post('partyName');
		$useRodList = $this->input->post('useRodList');
		$remarks = $this->input->post('remarks');
		$hoursReq = $this->input->post('hoursReq');
		$oldhoursReq = $this->input->post('oldhoursReq');
		$DaysReq = $this->input->post('DaysReq');
		$oldstartDateTime = $this->input->post('oldstartDateTime');
		$startDateTime = $this->input->post('startDateTime');
		$endDateTime = $this->input->post('endDateTime');
		$status = $this->input->post('status');
	
		
		if(empty($_REQUEST['planid']) and !empty($_REQUEST['mc_no']))
		{
			$data = array(
				'dept' => $dept,
				'mc_no' => $mc_no,
				'mcSpeed' => $mcSpeed,
				'orderNo' => $orderNo,
				'planRank' => $planRank,
				'coating' => $coating,
				'inletGrade' => $inletGrade,
				'inletSize' => $inletSize,
				'outletgrade' => $outletgrade,
				'outletSize' => $outletSize,
				'reqUTS' => $reqUTS,
				'tollness' => $tollness,
				'orderQty' => $orderQty,
				'prodQty' => $prodQty,
				'balQty' => $balQty,
				'readingMtr' => $readingMtr,
				'oilDry' => $oilDry,
				'coilWeight' => $coilWeight,
				'currentSpeed' => $currentSpeed,
				'pro100Per' => $pro100Per,
				'pro75per' => $pro75per,
				'partyName' => $partyName,
				'useRodList' => $useRodList,
				'remarks' => $remarks,
				'hoursReq' => $hoursReq,
				'DaysReq' => $DaysReq,
				'startDateTime' => $startDateTime,
				'endDateTime' => $endDateTime,
				'status' => $status,

				'save_by' => $user_email,
				'save_date' => $today,
			);

			$production_id = $this->Mymodel->insertdata_withid('production_plan',$data);	
			echo "Save";
		}//save
		elseif(!empty($_REQUEST['planid']) and !empty($_REQUEST['mc_no']))
		{
			$data = array(
				'dept' => $dept,
				'mc_no' => $mc_no,
				'mcSpeed' => $mcSpeed,
				'orderNo' => $orderNo,
				'coating' => $coating,
				'inletGrade' => $inletGrade,
				'inletSize' => $inletSize,
				'outletgrade' => $outletgrade,
				'outletSize' => $outletSize,
				'reqUTS' => $reqUTS,
				'tollness' => $tollness,
				'orderQty' => $orderQty,
				'prodQty' => $prodQty,
				'balQty' => $balQty,
				'readingMtr' => $readingMtr,
				'oilDry' => $oilDry,
				'coilWeight' => $coilWeight,
				'currentSpeed' => $currentSpeed,
				'pro100Per' => $pro100Per,
				'pro75per' => $pro75per,
				'partyName' => $partyName,
				'useRodList' => $useRodList,
				'remarks' => $remarks,
				'hoursReq' => $hoursReq,
				'DaysReq' => $DaysReq,
				'startDateTime' => $startDateTime,
				'endDateTime' => $endDateTime,
				'status' => $status,

				'update_by' => $user_email,
				'update_date' => $today,
			);
			$where=array('planid'=>"$planid");   
			$this->Mymodel->update('production_plan',$data,$where);
			
			//if plan chnage
			if($planRank != $oldPlanRank){
				//chnage rank
				$this->Productionmodel->fun_plan_rank_change($mc_no,$oldPlanRank,$planRank);
			}//planRank

			if($hoursReq != $oldhoursReq){
				//chnage rank
				$this->Productionmodel->fun_hoursReq_change($mc_no); // update all date time
			}//planRank

			if($oldstartDateTime != $startDateTime){
				//chnage rank
				$this->Productionmodel->fun_hoursReq_change($mc_no); // update all date time
			}//planRank

			

			echo "Update";
		}//update
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit

		//print_r($data);
		
	}//function close
	



	//get plan model
	public function fun_plan_model()
	{
		$dept = $this->Base->get_all_production_dept();
		$grade = $this->Base->get_all_grade();
		$product_type = $this->Base->get_all_product_type();
		$customer = $this->Customermodel->get_all_active_customer();
		
		if(isset($_REQUEST['planid']))
		{
			$planid =  $_REQUEST['planid'];
			$res2 = $this->Productionmodel->fun_plan_with_id($planid);
		}
		?>
		
				<div class="modal-body">
					<div class="form-row">

						<input type="hidden"  id="planid" value="<?php if(isset($res2[0]['planid']))echo $res2[0]['planid'];?>"  >
						<input type="hidden"  id="oldPlanRank" value="<?php if(isset($res2[0]['planRank']))echo $res2[0]['planRank'];?>"  >
						
						<div class="col-md-2">
							<label >Department </label>
							<select class="form-control" id="dept" onChange="fun_get_machine_form_dept_id(this.value,'mc_no','diff_id')">
								<option value="">Select</option>
									<?php 
									foreach($dept as $d)
									{
									?>
										<option  <?php if(!empty($res2[0]['dept'])){if($res2[0]['dept']==$d['department_id']){echo 'selected';}}?> value="<?php echo $d['department_id'];?>"  ><?php echo $d['name'];?></option>
									<?php 
									}
									?>
							</select>
						</div>

						<div class="col-md-2">
							<label  >M/C</label>
							<select class="form-control" id="mc_no"  onChange="fun_machine_plan(this.value)" >
								<option value="">Select</option>
								<?php 
									if(!empty($res2[0]['dept']) and !empty($res2[0]['mc_no']))
									{
										$machine = $this->Machinemodel->fun_get_machine_form_dept_id($res2[0]['dept']);
										foreach($machine as $m)
										{
										?><option <?php if($m['mc_id'] == $res2[0]['mc_no']){ echo "selected";}?> value="<?php echo $m['mc_id'];?>"><?php echo $m['name'];?></option><?php 
										}
									}
								?>
								</select>
						</div>



						<div class="col-md-2">
							<label>M/C Speed</label>
							<input type="number" class="form-control" id="mcSpeed" value="<?php if(isset($res2[0]['mcSpeed']))echo $res2[0]['mcSpeed'];?>"  autocomplete="off">
						</div>

						<div class="col-md-2">
							<label>Order No.</label>
							<input type="text" class="form-control" id="orderNo" value="<?php if(isset($res2[0]['orderNo']))echo $res2[0]['orderNo'];?>"  autocomplete="off">
						</div>

						<div class="col-md-2">
							<label>Plan Rank</label>
							<select class="form-control" id="planRank">
								<option value="">Select</option>
									<?php 
									for($i=1;$i<=10;$i++)
									{
									?>
										<option  <?php if(!empty($res2[0]['planRank'])){if($res2[0]['planRank']==$i){echo 'selected';}}?> ><?php echo $i;?></option>
									<?php 
									}
									?>
							</select>
						</div>

						<div class="col-md-2">
							<label>Coating</label>
							<select class="form-control" id="coating">
								<option value="">Select</option>
								<option <?php if(isset($res2[0]['coating'])){if($res2[0]['coating']=='Phos+Borax'){echo 'selected';}}?>>Phos+Borax</option>
								<option <?php if(isset($res2[0]['coating'])){if($res2[0]['coating']=='Zinc'){echo 'selected';}}?>>Zinc</option>
							</select>
						</div>


					
						<div class="col-md-12" id='CurrentRuningDis'></div>
						<div class="col-md-12"><hr></div>



						<div class="col-md-2">
							<label>Inlet Grade</label>
							<select class="form-control" id="inletGrade" onchange="getRod()">
								<option value="">Select</option>
								<?php 
								foreach($grade as $u)
								{
									?>
									<option <?php if(isset($res2[0]['inletGrade'])){if($u['id']==$res2[0]['inletGrade']){ echo "selected";}}?> value="<?php echo $u['id'];?>" ><?php echo $u['name'];?></option>
									<?php
								}
								?>
							</select>
						</div>

						<div class="col-md-4" >
							<label>Inlet Size</label>
							<input type="text"    class="form-control"   id="inProductName_" onKeyUp="fun_get_product2(this.id,'inProductName_','inProductId_','inProductSize_')" value="<?php if(isset($res2[0]['in_product_name']))echo $res2[0]['in_product_name'];?>" autocomplete="off" />
							<input type="hidden"    id="inProductId_" value="<?php if(isset($res2[0]['inletSize']))echo $res2[0]['inletSize'];?>"  />
							<input type="hidden"   id="inProductSize_" value="<?php if(isset($res2[0]['in_size']))echo $res2[0]['in_size'];?>"  />
						</div>

						<div class="col-md-4" >
							<label>Outlet Size</label>
							<input type="text"    class="form-control"   id="outProductName_" onKeyUp="fun_get_product2(this.id,'outProductName_','outProductId_','outProductSize_')" value="<?php if(isset($res2[0]['out_product_name']))echo $res2[0]['out_product_name'];?>" autocomplete="off" />
							<input type="hidden"    id="outProductId_" value="<?php if(isset($res2[0]['outletSize']))echo $res2[0]['outletSize'];?>"  />
							<input type="hidden"   id="outProductSize_" value="<?php if(isset($res2[0]['out_size']))echo $res2[0]['out_size'];?>"  />
						</div>


						<div class="col-md-2">
							<label>Outlet Grade</label>
							<select class="form-control" id="outletgrade" onchange="getProductionQty()">
								<option value="">Select</option>
								<?php 
								foreach($product_type as $u)
								{
									?>
									<option <?php if(isset($res2[0]['outletgrade'])){if($u['id']==$res2[0]['outletgrade']){ echo "selected";}}?> value="<?php echo $u['id'];?>" ><?php echo $u['name'];?></option>
									<?php
								}
								?>
							</select>
						</div>

					
						<div class="col-md-12"><hr></div>
						
					
					

					
						
						<div class="col-md-2">
							<label>Req UTS (kg/mm2)</label>
							<input type="text" class="form-control" id="reqUTS" value="<?php if(isset($res2[0]['reqUTS']))echo $res2[0]['reqUTS'];?>" autocomplete="off" >
						</div>

						<div class="col-md-2">
							<label>Tol ±</label>
							<input type="text" class="form-control" id="tollness" value="<?php if(isset($res2[0]['tollness']))echo $res2[0]['tollness'];?>" autocomplete="off" >
						</div>

						<div class="col-md-3">
							<label>Order Qty. (kg)</label>
							<input type="text" class="form-control" id="orderQty" value="<?php if(isset($res2[0]['orderQty']))echo $res2[0]['orderQty'];?>" onKeyUp="get_calculation()" autocomplete="off">
						</div>

						<div class="col-md-3">
							<label title="Total Production from entry">Prod Qty. 
								<span id='productionDis' style="color:blue">
									<?php 
									if(isset($res2[0]['orderQty'])){
										
										
										$mc_no = $res2[0]['mc_no'];
										$in_product_id = $res2[0]['inletSize'];
										$out_product_id = $res2[0]['outletSize'];
										$grade = $res2[0]['inletGrade'];
										$product_type = $res2[0]['outletgrade'];
										$startDateTime = $res2[0]['startDateTime'];
										$endDateTime = $res2[0]['endDateTime'];
										$search_date1 = $this->Base->change_date_ymd($startDateTime);
										$search_date2 = $this->Base->change_date_ymd($endDateTime);
									 
										$where =" 	and  A.mc_id='$mc_no' 
													and A.in_product_id='$in_product_id'
													and  A.out_product_id='$out_product_id'
													 and  A.grade='$grade' 
													 and  A.product_type='$product_type'
										 			and A.entry_date between '$search_date1' and '$search_date2'  ";
										echo $this->Productionmodel->get_all_production_qty_search($where);
									}
									?>
								</span> (kg) 
							</label>
							<input type="text" class="form-control" id="prodQty" value="<?php if(isset($res2[0]['prodQty']))echo $res2[0]['prodQty'];?>" onKeyUp="get_calculation()" autocomplete="off" >
						</div>

						<div class="col-md-2">
							<label>Bal Qty. (kg)</label>
							<input type="text" class="form-control" id="balQty" value="<?php if(isset($res2[0]['balQty']))echo $res2[0]['balQty'];?>" autocomplete="off" >
						</div>

					
					
						<div class="col-md-12"><hr></div>
					

						<div class="col-md-2">
							<label>Oil / Dry</label>
							<select class="form-control" id="oilDry"   >
								<option value="">Select</option>
								<option <?php if(isset($res2[0]['oilDry'])){if($res2[0]['oilDry']=='Oil'){echo 'selected';}}?>>Oil</option>
								<option <?php if(isset($res2[0]['oilDry'])){if($res2[0]['oilDry']=='Dry'){echo 'selected';}}?>>Dry</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Current Speed</label>
							<input type="text" class="form-control" id="currentSpeed" value="<?php if(isset($res2[0]['currentSpeed']))echo $res2[0]['currentSpeed'];?>" onKeyUp="get_calculation()" autocomplete="off">
						</div>

						<div class="col-md-2">
							<label>Coil Wt. (kg)</label>
							<input type="text" class="form-control" id="coilWeight" value="<?php if(isset($res2[0]['coilWeight']))echo $res2[0]['coilWeight'];?>" onKeyUp="get_calculation()" autocomplete="off">
						</div>

						<div class="col-md-2">
							<label>Reading (mtr)</label>
							<input type="text" class="form-control" id="readingMtr" value="<?php if(isset($res2[0]['readingMtr']))echo $res2[0]['readingMtr'];?>" autocomplete="off" >
						</div>

						

					
					

						<div class="col-md-2">
							<label>Prod. 100%</label>
							<input type="text" class="form-control" id="pro100Per" value="<?php if(isset($res2[0]['pro100Per']))echo $res2[0]['pro100Per'];?>"  autocomplete="off">
						</div>

						<div class="col-md-2">
							<label>Prod. 75%</label>
							<input type="text" class="form-control" id="pro75per" value="<?php if(isset($res2[0]['pro75per']))echo $res2[0]['pro75per'];?>"  autocomplete="off">
						</div>




						<div class="col-md-12"><hr></div>
							<div class="col-md-12" id='rodDis'>
								<?php 
									if(!empty($res2[0]['in_size']) and !empty($res2[0]['inletGrade'])){
										$rolList = $this->Pomodel->fun_wire_rod_query(sprintf("%.3f", $res2[0]['in_size']),$res2[0]['inletGrade']);
										$this->Pomodel->fun_wire_rod_list($rolList,$res2[0]['useRodList']);
										//print_r($rolList);
									}
								?>
							</div>
							
						<div class="col-md-12"><hr></div>



						<div class="col-md-4">
							<label>Party Name</label>
							<select  class="form-control"   id="partyName" >
								<option   value="">Select</option>
									<?Php 
									foreach($customer as $c)
									{
										?>
											<option <?php if(isset($res2[0]['partyName'])){if($res2[0]['partyName']==$c['id']){ echo "selected";}}?>  value="<?php echo $c['id'];?>">
											<?php echo $c['name'];?>
											</option>
										<?php
									}//foreach
									?>		
							</select>
						</div>

						<div class="col-md-4">
							<label>USE ROD No.</label>
							<input type="text" class="form-control" id="useRodList" value="<?php if(isset($res2[0]['useRodList']))echo $res2[0]['useRodList'];?>"  autocomplete="off">
						</div>

						<div class="col-md-4">
							<label>Remarks </label>
							<input type="text" class="form-control" id="remarks" value="<?php if(isset($res2[0]['remarks']))echo $res2[0]['remarks'];?>"  autocomplete="off">
						</div>







						<div class="col-md-12"><hr></div>
					
						<div class="col-md-2">
							<label>Hours req</label>
							<input type="text" class="form-control" id="hoursReq" value="<?php if(isset($res2[0]['hoursReq']))echo $res2[0]['hoursReq'];?>"  autocomplete="off">
							<input type="hidden"  id="oldhoursReq" value="<?php if(isset($res2[0]['hoursReq']))echo $res2[0]['hoursReq'];?>"  >
						</div>

						<div class="col-md-2">
							<label>Days req </label>
							<input type="text" class="form-control" id="DaysReq" value="<?php if(isset($res2[0]['DaysReq']))echo $res2[0]['DaysReq'];?>"  autocomplete="off">
						</div>

						<div class="col-md-3">
							<label>Start Date & Time</label>
							<input type="datetime-local" class="form-control" id="startDateTime" value="<?php if(isset($res2[0]['startDateTime']))echo $res2[0]['startDateTime'];?>" onchange="get_end_hours()" onkeyup="get_end_hours()" autocomplete="off">
							<input type="hidden"  id="oldstartDateTime" value="<?php if(isset($res2[0]['startDateTime']))echo $res2[0]['startDateTime'];?>"  >
						</div>

						<div class="col-md-3">
							<label>End Date Date & Time </label>
							<input type="datetime-local" class="form-control" id="endDateTime" value="<?php if(isset($res2[0]['endDateTime']))echo $res2[0]['endDateTime'];?>" autocomplete="off" >
						</div>


						<div class="col-md-2">
							<label>Status</label>
							<select class="form-control" id="status"   >
								<option value="">Select</option>
								<option <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Pending'){echo 'selected';}}?>>Pending</option>
								<option <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Completed'){echo 'selected';}}?>>Completed</option>
								<option <?php if(isset($res2[0]['status'])){if($res2[0]['status']=='Cancelled'){echo 'selected';}}?>>Cancelled</option>
							</select>
						</div>

					


					</div>
				</div>
				<div class="modal-footer" style="margin-top: 50px;">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
					<button type="button" id="saveButton"  onclick="newProgramSave()" class="btn btn-warning">Save changes</button>
				</div>
				


			<script>
				
				function get_calculation(){
					let outSize = (+$('#outProductSize_').val());
					let orderQty = (+$('#orderQty').val());
					let prodQty = (+$('#prodQty').val());
					let coilWeight = (+$('#coilWeight').val());
					let currentSpeed = (+$('#currentSpeed').val());
					
					let balQty = (orderQty-prodQty); $('#balQty').val(balQty); //get balance qty
					let readingMtr = ((coilWeight*162.164)/(outSize*outSize)).toFixed(0); $('#readingMtr').val(readingMtr); //get reading
					let pro100Per = (outSize*outSize*currentSpeed*12*0.37).toFixed(0); $('#pro100Per').val(pro100Per); //100% production
					let pro75per = (pro100Per*75/100).toFixed(0); $('#pro75per').val(pro75per); //75% production
					let perHourProuduction = (pro75per/12).toFixed(0);
					//hours and day req
					if(pro75per > 0){
						let hoursReq = (balQty/perHourProuduction).toFixed(0);  $('#hoursReq').val(hoursReq); //hours
						let DaysReq = (hoursReq/24).toFixed(1);  $('#DaysReq').val(DaysReq); //days
						get_end_hours();
					}else{
						$('#hoursReq').val('');
						$('#DaysReq').val('');
						$('#endDateTime').val(endDateTime); 
					} 
				}//function close

			

				function get_end_hours() 
				{
					let startDateTime = document.getElementById('startDateTime').value;
					let hoursReq = document.getElementById('hoursReq').value;
					if (startDateTime && hoursReq) {
						//let hoursReq = 19;

						// Parse the ISO date-time format directly
						let startDate = new Date(startDateTime);

						// Add the required hours to the start date
						let endDate = new Date(startDate.getTime() + hoursReq * 60 * 60 * 1000);

						// Format the end date to the required format
						let endDay = endDate.getDate().toString().padStart(2, '0');
						let endMonth = (endDate.getMonth() + 1).toString().padStart(2, '0');
						let endYear = endDate.getFullYear();
						let endHours = endDate.getHours().toString().padStart(2, '0');
						let endMinutes = endDate.getMinutes().toString().padStart(2, '0');

						// Construct endDateTime in the same format as startDateTime
						let endDateTime = `${endYear}-${endMonth}-${endDay}T${endHours}:${endMinutes}`;

						// Update the endDateTime input field
						document.getElementById('endDateTime').value = endDateTime;
					} else {
						document.getElementById('endDateTime').value = "";
					}
				}//function close


				


				function convert_date_format(inputDateTime){
					
					// Use a regular expression to parse the date and time
					let dateTimeRegex = /^(\d{2})-(\d{2})-(\d{4}) (\d{2}):(\d{2}):(\d{2})\s?(AM|PM)?$/i;
					let match = inputDateTime.match(dateTimeRegex);

					if (match) {
						let [day, month, year, hours, minutes, seconds, period] = match.slice(1);

						day = parseInt(day, 10);
						month = parseInt(month, 10);
						year = parseInt(year, 10);
						hours = parseInt(hours, 10);
						minutes = parseInt(minutes, 10);
						seconds = parseInt(seconds, 10);

						// Convert the 12-hour time format to 24-hour format
						if (period && period.toUpperCase() === 'PM' && hours < 12) hours += 12;
						if (period && period.toUpperCase() === 'AM' && hours === 12) hours = 0;

						// Construct the date in ISO format
						let isoDateTime = `${year}-${month.toString().padStart(2, '0')}-${day.toString().padStart(2, '0')}T${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}`;

						return isoDateTime;
						//console.log(isoDateTime);
					} 
				}//function close


				//get machine current running plan
				function fun_machine_plan(mc_id){
					$('#CurrentRuningDis').html('');
					
					jQuery.post("<?php echo base_url().'index.php/Production/fun_machine_plan';?>", {mc_id:mc_id}, function(data) {
						$('#CurrentRuningDis').html(data);
						radio_function_for_startdate();
					});

					//online work in new plan
					let planid = $('#planid').val();
					if(planid <1 ){
						//no of plan
						jQuery.post("<?php echo base_url().'index.php/Production/fun_machine_plan_rank';?>", {mc_id:mc_id}, function(rank) {
							$('#planRank').val((+rank)+1);
							// Disable options less than rank
							$('#planRank option').each(function() {
								if (parseInt($(this).val(), 10) < rank) {
									$(this).prop('disabled', true);
								} else {
									$(this).prop('disabled', false); // Ensure others are enabled
								}
							});
						});
					}

				}//function close

				//set start date from last plan
				function radio_function_for_startdate() 
				{
					let value = $('#planRankRadio').val();
					if(value){
						let value2 = value.split("~");
						let place=value2[0];
						let startDate=value2[1];
						let endDate=value2[2];
						
						let inputDateTime = endDate;

						let endDateTime = convert_date_format(inputDateTime);
						if(endDateTime){$('#startDateTime').val(endDateTime);}
					}
				}//function close


				
				//get wire rod
				function getRod()
				{
					let size=(+$('#inProductSize_').val()).toFixed(3);;
					let grade=$('#inletGrade').val();
					let rodStatus='zero';
					let search1='1';
					
					$('#wait').show();
					$('#rodDis').html('Please wait...');
					jQuery.post("<?php echo base_url().'index.php/Qc/fun_get_rod_for_plan';?>", 
					{
						size:size,
						grade:grade,
						rodStatus:rodStatus,
						search1:search1,
					}, 
					function(data, textStatus)
					{	
						$('#rodDis').html(data);
						$('#wait').hide();
					});
				}//function close


				
				//get production from production entry
				function getProductionQty()
				{
					let in_product_id = $('#inProductId_').val();
					let grade = $('#inletGrade').val();
					let out_product_id = $('#outProductId_').val();
					let product_type = $('#outletgrade').val();
					let mc_no = $('#mc_no').val();
					let startDateTime = $('#startDateTime').val();
					let endDateTime = $('#endDateTime').val();
					let search1='1';
					
					$('#wait').show();
					$('#productionDis').html('Wait...');
					jQuery.post("<?php echo base_url().'index.php/Production/getProductionQty';?>", 
					{
						mc_no:mc_no,
						in_product_id:in_product_id,
						grade:grade,
						out_product_id:out_product_id,
						product_type:product_type,
						startDateTime:startDateTime,
						endDateTime:endDateTime,
						search1:search1,
					}, 
					function(data, textStatus)
					{	
						$('#productionDis').html(data);
						$('#wait').hide();
					});
				}//function close


				//-----------------------------Product Type to Search 
				function fun_get_product2(id,source_id,dest_id,dest_size)
				{
					let id2 = id.split("_");
					let id_no=id2[1];
					let source_id2 = '#'+source_id.concat(id_no);
					let source_val=$(source_id2).val();
					let dest_id2 = '#'+dest_id.concat(id_no);
					let dest_size2 = '#'+dest_size.concat(id_no);
					
					$(dest_id2).val('');
					$(dest_size2).val('');
					
					$(source_id2).autocomplete({
					source: '<?php echo base_url().'index.php';?>/Product/product_autocomplate_search/',
					autoFocus:true,
					select: function(event, ui) {
							event.preventDefault();
							$(source_id2).val(ui.item.label);
							$(dest_id2).val(ui.item.value);
							$(dest_size2).val(ui.item.size);
							getRod();
						},
					});
				}//function close



				function newProgramSave() {
					
					let mc_no=$('#mc_no').val(); if(mc_no==''){$('#mc_no').focus();fun_message('warning','Warning','Select Machine','toast-bottom-right');return false;}
					let orderNo=$('#orderNo').val(); if(orderNo==''){$('#orderNo').focus();fun_message('warning','Warning','Enter Order no','toast-bottom-right');return false;}

					let inletGrade=$('#inletGrade').val(); if(inletGrade==''){$('#inletGrade').focus();fun_message('warning','Warning','Select inletGrade','toast-bottom-right');return false;}
					let outletgrade=$('#outletgrade').val(); if(outletgrade==''){$('#outletgrade').focus();fun_message('warning','Warning','Select outletgrade','toast-bottom-right');return false;}
					let orderQty=$('#orderQty').val(); if(orderQty==''){$('#orderQty').focus();fun_message('warning','Warning','Select orderQty','toast-bottom-right');return false;}
					let coilWeight=$('#coilWeight').val(); if(coilWeight==''){$('#coilWeight').focus();fun_message('warning','Warning','Select coilWeight','toast-bottom-right');return false;}
					let currentSpeed=$('#currentSpeed').val(); if(currentSpeed==''){$('#currentSpeed').focus();fun_message('warning','Warning','Select currentSpeed','toast-bottom-right');return false;}
					let status=$('#status').val(); if(status==''){$('#status').focus();fun_message('warning','Warning','Select status','toast-bottom-right');return false;}

					let formData = {
							planid:$('#planid').val(),
							dept: $('#dept').val(),
							mc_no: $('#mc_no').val(),
							mcSpeed: $('#mcSpeed').val(),
							orderNo: $('#orderNo').val(),
							planRank: $('#planRank').val(), 
							oldPlanRank: $('#oldPlanRank').val(),

							coating: $('#coating').val(),
							inletGrade: $('#inletGrade').val(),
							inletSize: $('#inProductId_').val(),
							outletgrade: $('#outletgrade').val(),
							outletSize: $('#outProductId_').val(),
							reqUTS: $('#reqUTS').val(),
							tollness: $('#tollness').val(),
							orderQty: $('#orderQty').val(),

							prodQty: $('#prodQty').val(),
							balQty: $('#balQty').val(),
							readingMtr: $('#readingMtr').val(),
							oilDry: $('#oilDry').val(),
							coilWeight: $('#coilWeight').val(),

							currentSpeed: $('#currentSpeed').val(),
							pro100Per: $('#pro100Per').val(),
							pro75per: $('#pro75per').val(),
							partyName: $('#partyName').val(),
							useRodList: $('#useRodList').val(),
							remarks: $('#remarks').val(),

							hoursReq: $('#hoursReq').val(),
							oldhoursReq: $('#oldhoursReq').val(),
							DaysReq: $('#DaysReq').val(), 
							startDateTime: $('#startDateTime').val(),
							oldstartDateTime: $('#oldstartDateTime').val(),
							endDateTime: $('#endDateTime').val(),
							status: $('#status').val()
					};

				
					//Show loader
					$('.loader').show();
					$('#saveButton').hide();

					// Make AJAX request
					jQuery.post("<?php echo base_url().'index.php/Production/newProgramSave';?>", formData, function(data) {
						// Hide loader
						$('.loader').hide();
						if(data=='Save')
						{
							fun_message('success',data,'Save Successfully','toast-bottom-right');
							//showPage(url);
							$('.plan-modal-lg').modal('hide');
							location.reload();
						}
						else if(data=='Update')
						{
							fun_message('success',data,'Updated Successfully','toast-bottom-right');
							//showPage(url);
							$('.plan-modal-lg').modal('hide');
							location.reload();
						}
						else
						{
							fun_message('error','Error',data,'toast-bottom-right');
						}
						$('#loader').hide();
						$('#saveButton').show();
					});
				}
			</script>

		<?php
	}//function close




	//list search
	public function getProductionQty()
	{
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];$where.=" and  A.mc_id='$mc_no'   ";}
			if(!empty($_REQUEST['in_product_id'])){$in_product_id=$_REQUEST['in_product_id'];$where.=" and  A.in_product_id='$in_product_id'   ";}
			if(!empty($_REQUEST['out_product_id'])){$out_product_id=$_REQUEST['out_product_id'];$where.=" and  A.out_product_id='$out_product_id'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade='$grade'   ";}
			if(!empty($_REQUEST['product_type'])){$product_type=$_REQUEST['product_type'];$where.=" and  A.product_type='$product_type'   ";}
			
			if(!empty($_REQUEST['startDateTime']) and !empty($_REQUEST['endDateTime']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['startDateTime']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['endDateTime']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.="  ";
			echo $this->Productionmodel->get_all_production_qty_search($where);
		}
		
	}//function close

	public function save_production_entry()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');
		
		$entry_id = $this->input->post('entry_id');
		$plan_id = $this->input->post('plan_id');
		$entry_date = $this->Base->change_date_ymd($this->input->post('entry_date'));
		$shift = $this->input->post('shift');
		$operator_id = $this->input->post('operator_id');
		$helper_id = $this->input->post('helper_id');
		$shift_hours = $this->input->post('shift_hours');
		$down_time = $this->input->post('down_time');
		$down_reason = $this->input->post('down_reason');
		$remarks = $this->input->post('remarks');
		$current_speed = floatval($this->input->post('current_speed'));
		$production_target = floatval($this->input->post('production_target'));
		$eff_per = floatval($this->input->post('eff_per'));
		
		$spool_no = $this->input->post('spool_no');
		$actual_size = $this->input->post('actual_size');
		$spool_weight = $this->input->post('spool_weight');
		$tolerance = $this->input->post('tolerance');
		$surface = $this->input->post('surface');
		$uts = $this->input->post('uts');
		$breaking_load = $this->input->post('breaking_load');
		$spool_status = $this->input->post('spool_status');
		
		// Load Plan Info
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) {
			echo "Error: Plan not found";
			return;
		}
		
		// Sum weights if spool weights exist, otherwise use direct total_qty from post
		$total_qty = floatval($this->input->post('total_qty'));
		$no_of_spools = intval($this->input->post('no_of_spools'));
		
		if (!empty($spool_weight)) {
			$sum_spool_weight = 0;
			$count_spools = 0;
			foreach ($spool_weight as $w_val) {
				if ($w_val !== '') {
					$sum_spool_weight += floatval($w_val);
					$count_spools++;
				}
			}
			if ($sum_spool_weight > 0) {
				$total_qty = $sum_spool_weight;
				$no_of_spools = $count_spools;
			}
		}
		
		// Start database transaction
		$this->db->trans_start();
		
		$old_plan_id = '';
		// Reverse Old Stock Transactions if editing
		if (!empty($entry_id)) {
			$old_entry = $this->db->get_where('production_entry', array('entry_id' => $entry_id))->row_array();
			if (!empty($old_entry)) {
				$old_plan_id = $old_entry['plan_id'];
				$old_plan = $this->db->get_where('production_plan', array('plan_id' => $old_plan_id))->row_array();
				if (!empty($old_plan)) {
					$old_plan_code = !empty($old_plan['plan_code']) ? $old_plan['plan_code'] : ('P' . $old_plan['plan_id']);
					// 1. Add back the old quantity of input product to WIP stock
					$this->adjust_direct_stock('ADD', $old_plan['in_product_id'], $old_plan['grade_id'], $old_entry['total_qty'], $old_entry['no_of_spools'], 'WIP', $old_plan_code, $old_plan['dia'], $old_plan['spool_coil']);
					// 2. Subtract the old quantity of output product from FG stock
					$this->adjust_direct_stock('SUB', $old_plan['out_product_id'], $old_plan['grade_id'], $old_entry['total_qty'], $old_entry['no_of_spools'], 'FG', $old_plan_code, $old_plan['dia'], $old_plan['spool_coil']);
				}
			}
		}
		
		// Save production entry
		$total_machine_running_hrs = floatval($shift_hours) - floatval($down_time);
		if ($total_machine_running_hrs < 0) $total_machine_running_hrs = 0;

		$data = array(
			'plan_id' => $plan_id,
			'entry_date' => $entry_date,
			'shift' => $shift,
			'mc_id' => $plan['mc_id'],
			'operator_id' => $operator_id,
			'helper_id' => $helper_id,
			'shift_hours' => $shift_hours,
			'down_time' => $down_time,
			'down_reason' => $down_reason,
			'total_qty' => $total_qty,
			'no_of_spools' => $no_of_spools,
			'remarks' => $remarks,
			'current_speed' => $current_speed,
			'total_machine_runing_hrs' => $total_machine_running_hrs,
			'production_target' => $production_target,
			'eff_per' => $eff_per
		);
		
		if (!empty($entry_id)) {
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->update('production_entry', $data, array('entry_id' => $entry_id));
		} else {
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$this->db->insert('production_entry', $data);
			$entry_id = $this->db->insert_id();
		}
		
		// Adjust Stock for this entry
		$new_plan_code = !empty($plan['plan_code']) ? $plan['plan_code'] : ('P' . $plan['plan_id']);
		// 1. Subtract input product from WIP
		$this->adjust_direct_stock('SUB', $plan['in_product_id'], $plan['grade_id'], $total_qty, $no_of_spools, 'WIP', $new_plan_code, $plan['dia'], $plan['spool_coil']);
		// 2. Add output product to FG
		$this->adjust_direct_stock('ADD', $plan['out_product_id'], $plan['grade_id'], $total_qty, $no_of_spools, 'FG', $new_plan_code, $plan['dia'], $plan['spool_coil']);
		
		// Update produced qty in new plan
		$sum = $this->db->select_sum('total_qty')->get_where('production_entry', array('plan_id' => $plan_id))->row_array();
		$produced = !empty($sum['total_qty']) ? floatval($sum['total_qty']) : 0.00;
		
		$plan_status = $plan['status'];
		if ($produced >= floatval($plan['target_qty'])) {
			$plan_status = 'Completed';
		} else {
			$plan_status = 'Running';
		}
		
		$this->db->update('production_plan', array(
			'produced_qty' => $produced,
			'status' => $plan_status
		), array('plan_id' => $plan_id));

		// If the plan changed, recalculate and update the old plan's produced_qty and status as well!
		if (!empty($old_plan_id) && $old_plan_id != $plan_id) {
			$old_sum = $this->db->select_sum('total_qty')->get_where('production_entry', array('plan_id' => $old_plan_id))->row_array();
			$old_produced = !empty($old_sum['total_qty']) ? floatval($old_sum['total_qty']) : 0.00;
			
			$old_plan_rec = $this->db->get_where('production_plan', array('plan_id' => $old_plan_id))->row_array();
			if (!empty($old_plan_rec)) {
				$old_status = $old_plan_rec['status'];
				if ($old_produced >= floatval($old_plan_rec['target_qty'])) {
					$old_status = 'Completed';
				} else if ($old_produced > 0) {
					$old_status = 'Running';
				} else {
					$old_status = 'Planned';
				}
				
				$this->db->update('production_plan', array(
					'produced_qty' => $old_produced,
					'status' => $old_status
				), array('plan_id' => $old_plan_id));
			}
		}
		
		// Recalculate plan finish times for this machine
		$this->recalculate_plan_times($plan['mc_id']);
		
		$this->db->trans_complete();
		
		if ($this->db->trans_status() === FALSE) {
			echo "Error saving production entry.";
		} else {
			echo "Success";
		}
	}

	private function adjust_direct_stock($action, $product_id, $grade_id, $qty, $coils, $dept, $plan_code = '', $plan_dia = '', $plan_spool_coil = '')
	{
		$qty = floatval($qty);
		$coils = intval($coils);
		
		// Fetch product details for size and category_id
		$p = $this->db->get_where('product', array('product_id' => $product_id))->row_array();
		if (empty($p)) return;
		
		$size = $p['size'];
		$category_id = $p['category_id'];
		$unit = $p['unit_id'];
		
		// Look in stock table (by product_id, stock_dept, and optionally dia if FG)
		$where_stock = array(
			'product_id' => $product_id,
			'stock_dept' => $dept
		);
		if ($dept === 'FG') {
			$where_stock['dia'] = $plan_dia;
		}
		$stock = $this->db->get_where('stock', $where_stock)->row_array();
		
		if ($action === 'ADD') {
			if (!empty($stock)) {
				$new_qty = floatval($stock['weight']) + $qty;
				$new_coils = intval($stock['no_of_coils']) + $coils;
				$this->db->update('stock', array(
					'weight' => $new_qty,
					'no_of_coils' => $new_coils,
					'update_date' => date('Y-m-d H:i:s')
				), array('stock_id' => $stock['stock_id']));
			} else {
				$this->db->insert('stock', array(
					'product_id' => $product_id,
					'grade_id' => $grade_id,
					'stock_dept' => $dept,
					'size' => $size,
					'dia' => ($dept === 'FG') ? $plan_dia : '',
					'spool_coil' => ($dept === 'FG' && !empty($plan_spool_coil)) ? $plan_spool_coil : 'Coil',
					'product_type_id' => $category_id,
					'weight' => $qty,
					'no_of_coils' => $coils,
					'unit' => $unit,
					'save_date' => date('Y-m-d H:i:s')
				));
			}
		} else { // SUB
			if (!empty($stock)) {
				$new_qty = max(0, round(floatval($stock['weight']) - $qty, 2));
				$new_coils = max(0, intval($stock['no_of_coils']) - $coils);
				
				$this->db->update('stock', array(
					'weight' => $new_qty,
					'no_of_coils' => $new_coils,
					'update_date' => date('Y-m-d H:i:s')
				), array('stock_id' => $stock['stock_id']));
			} else {
				// Keep stock at 0 instead of inserting negative quantity
				$this->db->insert('stock', array(
					'product_id' => $product_id,
					'grade_id' => $grade_id,
					'stock_dept' => $dept,
					'size' => $size,
					'dia' => ($dept === 'FG') ? $plan_dia : '',
					'spool_coil' => ($dept === 'FG' && !empty($plan_spool_coil)) ? $plan_spool_coil : 'Coil',
					'product_type_id' => $category_id,
					'weight' => 0,
					'no_of_coils' => 0,
					'unit' => $unit,
					'save_date' => date('Y-m-d H:i:s')
				));
			}
		}

		// Insert history entry into stock_inout table
		$inout_action = 'IN';
		$in_from = 'Production';
		$out_to = $dept;
		$remarks = '';
		
		if ($action === 'ADD') {
			if ($dept === 'WIP') {
				// Reversal of consumption
				$inout_action = 'IN';
				$in_from = 'Production';
				$out_to = 'WIP';
				$remarks = 'Reversed consumption in Production' . ($plan_code ? ' (Plan ' . $plan_code . ')' : '');
			} else { // FG
				// Normal production addition
				$inout_action = 'IN';
				$in_from = 'Production';
				$out_to = 'FG';
				$remarks = 'Produced in Production' . ($plan_code ? ' (Plan ' . $plan_code . ')' : '');
			}
		} else { // SUB
			if ($dept === 'WIP') {
				// Normal consumption subtraction
				$inout_action = 'OUT';
				$in_from = 'WIP';
				$out_to = 'Production';
				$remarks = 'Consumed in Production' . ($plan_code ? ' (Plan ' . $plan_code . ')' : '');
			} else { // FG
				// Reversal of production
				$inout_action = 'OUT';
				$in_from = 'FG';
				$out_to = 'Production';
				$remarks = 'Reversed production in Production' . ($plan_code ? ' (Plan ' . $plan_code . ')' : '');
			}
		}

		$this->db->insert('stock_inout', array(
			'inout' => $inout_action,
			'in_from' => $in_from,
			'out_to' => $out_to,
			'entry_date' => date('Y-m-d'),
			'product_id' => $product_id,
			'stock_dept' => $dept,
			'size' => $size,
			'dia' => ($dept === 'FG') ? $plan_dia : '',
			'spool_coil' => ($dept === 'FG' && !empty($plan_spool_coil)) ? $plan_spool_coil : 'Coil',
			'grade_id' => $grade_id,
			'product_type_id' => $category_id,
			'weight' => $qty,
			'no_of_coils' => $coils,
			'unit' => $unit,
			'remarks' => $remarks,
			'save_by' => $this->session->userdata('login_emp_id') ? $this->session->userdata('login_emp_id') : 'System',
			'save_date' => date('Y-m-d H:i:s')
		));
	}

	public function fun_machine_active_plan_details()
	{
		$mc_id = $this->input->post('mc_id');
		$entry_plan_id = $this->input->post('entry_plan_id');
		
		$this->db->select('A.*, P_in.name as in_name, P_out.name as out_name, G.name as gname')
						 ->from('production_plan A')
						 ->join('product P_in', 'P_in.product_id = A.in_product_id', 'left')
						 ->join('product P_out', 'P_out.product_id = A.out_product_id', 'left')
						 ->join('product_grade G', 'G.id = A.grade_id', 'left')
						 ->group_start()
							 ->group_start()
								 ->where("FIND_IN_SET('$mc_id', A.mc_id) > 0")
								 ->where_in('A.status', array('Running', 'Planned'))
							 ->group_end();
		
		if (!empty($entry_plan_id)) {
			$this->db->or_where('A.plan_id', $entry_plan_id);
		}
		
		$plans = $this->db->group_end()
						 ->order_by("FIELD(A.status, 'Running', 'Planned', 'Completed', 'Cancelled')")
						 ->order_by('A.plan_order', 'ASC')
						 ->order_by('A.plan_id', 'ASC')
						 ->get()->result_array();
		
		echo json_encode($plans);
	}

	public function fun_plan_details()
	{
		$plan_id = $this->input->post('plan_id');
		
		$plan = $this->db->select('A.*, P_in.name as in_name, P_out.name as out_name, G.name as gname')
						 ->from('production_plan A')
						 ->join('product P_in', 'P_in.product_id = A.in_product_id', 'left')
						 ->join('product P_out', 'P_out.product_id = A.out_product_id', 'left')
						 ->join('product_grade G', 'G.id = A.grade_id', 'left')
						 ->where('A.plan_id', $plan_id)
						 ->get()->row_array();
		
		if (!empty($plan)) {
			// Query WIP stock for input product (matching product_id and stock_dept only)
			$wip_stock = $this->db->get_where('stock', array(
				'product_id' => $plan['in_product_id'],
				'stock_dept' => 'WIP'
			))->row_array();
			
			// Query FG stock for output product (matching product_id, stock_dept = FG, and dia)
			$fg_stock = $this->db->get_where('stock', array(
				'product_id' => $plan['out_product_id'],
				'stock_dept' => 'FG',
				'dia' => !empty($plan['dia']) ? $plan['dia'] : ''
			))->row_array();
			
			$plan['wip_weight'] = !empty($wip_stock) ? floatval($wip_stock['weight']) : 0.00;
			$plan['wip_coils'] = !empty($wip_stock) ? intval($wip_stock['no_of_coils']) : 0;
			$plan['fg_weight'] = !empty($fg_stock) ? floatval($fg_stock['weight']) : 0.00;
			
			echo json_encode($plan);
		} else {
			echo json_encode(null);
		}
	}

	public function plan_assign()
	{
		$plan_id = $this->input->post('plan_id');
		$mc_id = $this->input->post('mc_id');
		$action = $this->input->post('action'); // 'move' or 'add'
		
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) {
			echo "Error: Plan not found";
			return;
		}
		
		$old_mc_id = $plan['mc_id'];
		
		if ($action === 'move') {
			$this->db->update('production_plan', array('mc_id' => $mc_id), array('plan_id' => $plan_id));
		} else { // add
			if (empty($old_mc_id)) {
				$new_mc_id = $mc_id;
			} else {
				$m_ids = explode(',', $old_mc_id);
				if (!in_array($mc_id, $m_ids)) {
					$m_ids[] = $mc_id;
				}
				$new_mc_id = implode(',', $m_ids);
			}
			$this->db->update('production_plan', array('mc_id' => $new_mc_id), array('plan_id' => $plan_id));
		}
		
		// Recalculate plan finish times for new machine
		$this->recalculate_plan_times($mc_id);
		
		// Recalculate plan finish times for old machine if it was a move
		if ($action === 'move' && !empty($old_mc_id)) {
			$old_ids = explode(',', $old_mc_id);
			foreach ($old_ids as $o_id) {
				if (!empty($o_id)) $this->recalculate_plan_times($o_id);
			}
		}
		
		echo "Success";
	}

	public function plan_bulk_reorder()
	{
		$orders_json = $this->input->post('orders');
		$orders = json_decode($orders_json, true);
		
		if (empty($orders)) {
			echo "Error: Invalid orders data";
			return;
		}
		
		$this->db->trans_start();
		
		// Map plan_id => list of machines it is in
		$plan_machines = array();
		$machine_specific_orders = array(); // [plan_id][mc_id] => order
		
		// Track unassigned plans
		if (isset($orders['unassigned']) && is_array($orders['unassigned'])) {
			foreach ($orders['unassigned'] as $plan_id) {
				$plan_machines[$plan_id] = array();
			}
		}
		
		// Collect machine assignments and their machine-specific orders
		foreach ($orders as $key => $plan_ids) {
			if (strpos($key, 'mc_') === 0) {
				$mc_id = str_replace('mc_', '', $key);
				if (is_array($plan_ids)) {
					foreach ($plan_ids as $index => $plan_id) {
						if (!isset($plan_machines[$plan_id])) {
							$plan_machines[$plan_id] = array();
						}
						$plan_machines[$plan_id][] = $mc_id;
						$machine_specific_orders[$plan_id][$mc_id] = $index + 1;
					}
				}
			}
		}
		
		// Update each plan in DB
		foreach ($plan_machines as $plan_id => $m_ids) {
			$mc_id_str = implode(',', $m_ids);
			
			$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
			if (!empty($plan)) {
				$current_mc_orders = !empty($plan['mc_orders']) ? json_decode($plan['mc_orders'], true) : array();
				
				// Keep only current and active machine orders
				$new_mc_orders = array();
				foreach ($m_ids as $m_id) {
					if (isset($machine_specific_orders[$plan_id][$m_id])) {
						$new_mc_orders[$m_id] = $machine_specific_orders[$plan_id][$m_id];
					} elseif (isset($current_mc_orders[$m_id])) {
						$new_mc_orders[$m_id] = $current_mc_orders[$m_id];
					} else {
						$new_mc_orders[$m_id] = 1;
					}
				}
				
				$new_mc_orders_json = json_encode($new_mc_orders);
				
				$global_order = 1;
				if (!empty($m_ids)) {
					$first_mc = $m_ids[0];
					$global_order = isset($new_mc_orders[$first_mc]) ? $new_mc_orders[$first_mc] : 1;
				}
				
				$this->db->update('production_plan', array(
					'mc_id' => $mc_id_str,
					'plan_order' => $global_order,
					'mc_orders' => $new_mc_orders_json
				), array('plan_id' => $plan_id));
			}
		}
		
		// Recalculate plan times for all machines listed in the order
		foreach ($orders as $key => $plan_ids) {
			if (strpos($key, 'mc_') === 0) {
				$mc_id = str_replace('mc_', '', $key);
				if (!empty($mc_id)) {
					$this->recalculate_plan_times($mc_id);
				}
			}
		}
		
		$this->db->trans_complete();
		
		if ($this->db->trans_status() === FALSE) {
			echo "Error updating schedule";
		} else {
			echo "Success";
		}
	}

	public function plan_toggle_machine()
	{
		$plan_id = $this->input->post('plan_id');
		$mc_id = $this->input->post('mc_id');
		$checked = $this->input->post('checked'); // '1' or '0'
		
		$plan = $this->db->get_where('production_plan', array('plan_id' => $plan_id))->row_array();
		if (empty($plan)) {
			echo "Error: Plan not found";
			return;
		}
		
		$assigned_arr = !empty($plan['mc_id']) ? explode(',', $plan['mc_id']) : array();
		$current_mc_orders = !empty($plan['mc_orders']) ? json_decode($plan['mc_orders'], true) : array();
		
		if ($checked == '1') {
			if (!in_array($mc_id, $assigned_arr)) {
				$assigned_arr[] = $mc_id;
			}
			if (!isset($current_mc_orders[$mc_id])) {
				// Find max order on this machine to assign to the end
				$max_order = 0;
				$m_plans = $this->db->where("FIND_IN_SET('$mc_id', mc_id) > 0")->get('production_plan')->result_array();
				foreach($m_plans as $mp) {
					$mp_orders = !empty($mp['mc_orders']) ? json_decode($mp['mc_orders'], true) : array();
					$o = isset($mp_orders[$mc_id]) ? intval($mp_orders[$mc_id]) : intval($mp['plan_order']);
					if ($o > $max_order) $max_order = $o;
				}
				$current_mc_orders[$mc_id] = $max_order + 1;
			}
		} else {
			$assigned_arr = array_diff($assigned_arr, array($mc_id));
			unset($current_mc_orders[$mc_id]);
		}
		
		$assigned_arr = array_filter(array_unique($assigned_arr));
		$new_mc_id = implode(',', $assigned_arr);
		$new_mc_orders_json = json_encode($current_mc_orders);
		
		$res = $this->db->update('production_plan', array(
			'mc_id' => $new_mc_id,
			'mc_orders' => $new_mc_orders_json
		), array('plan_id' => $plan_id));
		
		// Recalculate plan finish times for the affected machine
		$this->recalculate_plan_times($mc_id);
		
		echo "Success";
	}

	public function qc_get_spools()
	{
		$entry_id = $this->input->post('entry_id');
		
		$entry = $this->db->get_where('production_entry', array('entry_id' => $entry_id))->row_array();
		if (empty($entry)) {
			echo "Error: Production entry not found.";
			return;
		}
		
		$plan = $this->db->get_where('production_plan', array('plan_id' => $entry['plan_id']))->row_array();
		$size = !empty($plan['size']) ? $plan['size'] : '';
		
		$existing = $this->db->order_by('spool_no', 'ASC')->get_where('production_spool_details', array('entry_id' => $entry_id))->result_array();
		
		$no_of_spools = intval($entry['no_of_spools']);
		$avg_weight = floatval($entry['total_qty']) / ($no_of_spools > 0 ? $no_of_spools : 1);
		
		$html = '<form id="qc_spools_form">';
		$html .= '<input type="hidden" name="qc_entry_id" value="' . $entry_id . '">';
		$html .= '<input type="hidden" name="qc_plan_id" value="' . $entry['plan_id'] . '">';
		$html .= '<div class="table-responsive" style="max-height: 450px; overflow-y: auto;">';
		$html .= '<table class="table table-bordered table-striped text-center table-sm m-0" style="font-size: 11px; width: 100% !important; color: #cbd5e1 !important; background-color: #333333 !important; border-color: #444444 !important;">';
		$html .= '<thead><tr style="background-color: #222222 !important; color: #f8fafc !important;">';
		$html .= '<th style="width: 50px;">Spool #</th>';
		$html .= '<th style="width: 120px;">Spool No <span class="text-danger">*</span></th>';
		$html .= '<th style="width: 100px;">Actual Size</th>';
		$html .= '<th style="width: 100px;">Breaking Load</th>';
		$html .= '<th style="width: 100px;">UTS</th>';
		$html .= '<th style="width: 100px;">Torsion</th>';
		$html .= '<th style="width: 100px;">Bend</th>';
		$html .= '<th style="width: 80px;">RA (%)</th>';
		$html .= '<th style="width: 140px;">Scratch/Brightness</th>';
		$html .= '<th style="width: 130px;">Coil Weight (Kgs)</th>';
		$html .= '<th style="width: 100px;">Status</th>';
		$html .= '<th>Remarks</th>';
		$html .= '</tr></thead>';
		$html .= '<tbody>';
		
		for ($i = 0; $i < $no_of_spools; $i++) {
			$spool_data = isset($existing[$i]) ? $existing[$i] : null;
			
			$spool_no_val = isset($spool_data['spool_no']) ? $spool_data['spool_no'] : '';
			$actual_size_val = isset($spool_data['actual_size']) ? $spool_data['actual_size'] : $size;
			$breaking_load_val = isset($spool_data['breaking_load']) ? $spool_data['breaking_load'] : '';
			$uts_val = isset($spool_data['uts']) ? $spool_data['uts'] : '';
			$torsion_test_val = isset($spool_data['torsion_test']) ? $spool_data['torsion_test'] : '';
			$bend_test_val = isset($spool_data['bend_test']) ? $spool_data['bend_test'] : '';
			$ra_per_val = isset($spool_data['ra_per']) ? $spool_data['ra_per'] : '';
			$scratch_brightness_val = isset($spool_data['scratch_brigitness']) ? $spool_data['scratch_brigitness'] : '';
			$remarks_val = isset($spool_data['remarks']) ? $spool_data['remarks'] : '';
			$coil_weight_val = isset($spool_data['coil_weight']) ? floatval($spool_data['coil_weight']) : round($avg_weight, 2);
			$status_val = isset($spool_data['status']) ? $spool_data['status'] : 'Pass';
			
			$html .= '<tr>';
			$html .= '<td class="align-middle font-weight-bold" style="background-color: #2c2c2c !important; color: #f8fafc !important;">' . ($i + 1) . '</td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_spool_no[]" required value="' . $spool_no_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_actual_size[]" value="' . $actual_size_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_breaking_load[]" value="' . $breaking_load_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_uts[]" value="' . $uts_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_torsion_test[]" value="' . $torsion_test_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_bend_test[]" value="' . $bend_test_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_ra_per[]" value="' . $ra_per_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="text" class="form-control form-control-sm text-center" name="qc_scratch_brightness[]" value="' . $scratch_brightness_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '<td><input type="number" step="any" class="form-control form-control-sm text-center" name="qc_coil_weight[]" value="' . $coil_weight_val . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			
			$html .= '<td><select class="form-control form-control-sm" name="qc_status[]" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;">';
			$html .= '<option ' . ($status_val === 'Pass' ? 'selected' : '') . ' value="Pass">Pass</option>';
			$html .= '<option ' . ($status_val === 'Fail' ? 'selected' : '') . ' value="Fail">Fail</option>';
			$html .= '</select></td>';
			
			$html .= '<td><input type="text" class="form-control form-control-sm text-left" name="qc_remarks[]" value="' . htmlspecialchars($remarks_val) . '" style="background-color: #222222 !important; color: #ffffff !important; border: 1px solid #555555 !important;"></td>';
			$html .= '</tr>';
		}
		
		$html .= '</tbody></table></div>';
		$html .= '</form>';
		
		echo $html;
	}

	public function qc_save_spools()
	{
		$entry_id = $this->input->post('qc_entry_id');
		$plan_id = $this->input->post('qc_plan_id');
		
		$spool_no = $this->input->post('qc_spool_no');
		$actual_size = $this->input->post('qc_actual_size');
		$breaking_load = $this->input->post('qc_breaking_load');
		$uts = $this->input->post('qc_uts');
		$torsion_test = $this->input->post('qc_torsion_test');
		$bend_test = $this->input->post('qc_bend_test');
		$ra_per = $this->input->post('qc_ra_per');
		$scratch_brightness = $this->input->post('qc_scratch_brightness');
		$remarks = $this->input->post('qc_remarks');
		$coil_weight = $this->input->post('qc_coil_weight');
		$status = $this->input->post('qc_status');
		
		if (empty($entry_id)) {
			echo "Error: Entry ID is required.";
			return;
		}
		
		$this->db->trans_start();
		
		// Clear old details
		$this->db->delete('production_spool_details', array('entry_id' => $entry_id));
		
		if (!empty($spool_no)) {
			for ($i = 0; $i < count($spool_no); $i++) {
				if ($spool_no[$i] === '') continue;
				
				$spool_data = array(
					'plan_id' => $plan_id,
					'entry_id' => $entry_id,
					'spool_no' => $spool_no[$i],
					'actual_size' => isset($actual_size[$i]) ? $actual_size[$i] : '',
					'breaking_load' => isset($breaking_load[$i]) ? $breaking_load[$i] : '',
					'uts' => isset($uts[$i]) ? $uts[$i] : '',
					'torsion_test' => isset($torsion_test[$i]) ? $torsion_test[$i] : '',
					'bend_test' => isset($bend_test[$i]) ? $bend_test[$i] : '',
					'ra_per' => isset($ra_per[$i]) ? $ra_per[$i] : '',
					'scratch_brigitness' => isset($scratch_brightness[$i]) ? $scratch_brightness[$i] : '',
					'remarks' => isset($remarks[$i]) ? $remarks[$i] : '',
					'coil_weight' => isset($coil_weight[$i]) ? floatval($coil_weight[$i]) : 0.00,
					'status' => isset($status[$i]) ? $status[$i] : 'Pass',
					'despatch_to_customer' => 0,
					'customer_id' => null
				);
				$this->db->insert('production_spool_details', $spool_data);
			}
		}
		
		$this->db->trans_complete();
		
		if ($this->db->trans_status() === FALSE) {
			echo "Error saving QC details.";
		} else {
			echo "Success";
		}
	}
}//close class