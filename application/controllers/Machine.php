<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Machine extends CI_Controller {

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



	//---get machine form dept_id in list format
	public function fun_get_machine_form_dept_id()
	{
		if(!empty($_REQUEST['dept_id']))
		{
			$dept_id = $_REQUEST['dept_id'];
			$machine = $this->Machinemodel->fun_get_machine_form_dept_id($dept_id);
				?><option value="">Select</option><?php 
			foreach($machine as $m)
			{
				?><option value="<?php echo $m['mc_id'];?>"><?php echo $m['name'];?></option><?php 
			}
		}
	}//function close





	

	//add /edit new machine
	public function add()
	{
		$result['dept'] = $this->Base->get_all_production_dept();
		if (empty($result['dept'])) {
			$result['dept'] = $this->Base->get_all_dept();
		}
		if(strlen($this->uri->segment(3))>0)
		{
			$id = (int)$this->uri->segment(3);
			$result['res2']=$this->Machinemodel->get_machine_details_with_id($id);
			$result['ropes_mc_tools']=$this->Machinemodel->fun_get_machine_pro_tool_target($id);
			$result['res3']=$this->Machinemodel->fun_get_machine_pro_capicity_target($id);
		}//strlen
		$this->load->view('machine/entry',$result);
	}//function close

	//list search
	public function list()
	{
		$this->load->model('Maintenancemodel');
		$result['dept'] = $this->Base->get_all_production_dept();
		if (empty($result['dept'])) {
			$result['dept'] = $this->Base->get_all_dept();
		}
		$result['bd_map'] = $this->Maintenancemodel->get_live_machine_breakdown_map();

		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['status'])){
				$status = $this->db->escape_str(trim($_REQUEST['status']));
				$where .= " AND A.status='$status' ";
			}
			if(isset($_REQUEST['hide_status']) && $_REQUEST['hide_status'] !== ''){
				$hide_status = (int)$_REQUEST['hide_status'];
				$where .= " AND A.hide_status=$hide_status ";
			}
			if(!empty($_REQUEST['dept'])){
				$dept = (int)$_REQUEST['dept'];
				$where .= " AND A.dept=$dept ";
			}
			if(!empty($_REQUEST['type'])){
				$type = $this->db->escape_str(trim($_REQUEST['type']));
				$where .= " AND A.type='$type' ";
			}
			if(!empty($_REQUEST['process_stage'])){
				$ps = $this->db->escape_str(trim($_REQUEST['process_stage']));
				$where .= " AND A.process_stage='$ps' ";
			}
			if(!empty($_REQUEST['material_supported'])){
				$mat = $this->db->escape_str(trim($_REQUEST['material_supported']));
				$where .= " AND A.material_supported='$mat' ";
			}
			if(!empty($_REQUEST['name'])){
				$name = $this->db->escape_like_str(trim($_REQUEST['name']));
				$where .= " AND (A.name LIKE '%$name%' OR A.machine_code LIKE '%$name%' OR A.supported_constructions LIKE '%$name%' OR A.type LIKE '%$name%') ";
			}
			
			$where .= " ORDER BY B.name ASC, A.process_stage ASC, A.name ASC ";
			$result['res2'] = $this->Machinemodel->get_all_machine_with_search($where);
			$this->load->view('machine/show_table',$result);
		}
		else
		{
			$where = " AND A.status != 'Rejected' AND A.hide_status=0 ORDER BY B.name ASC, A.process_stage ASC, A.name ASC ";
			$result['res2'] = $this->Machinemodel->get_all_machine_with_search($where);
			$this->load->view('machine/show',$result);
		}//search
	}//function close

	public function gear_chart($mc_id = 0)
	{
		$mc_id = intval($mc_id ?: $this->uri->segment(3));
		$mc = $this->db->get_where('machine_list', array('mc_id' => $mc_id))->row_array();
		$code = !empty($mc['gear_chart_code']) ? $mc['gear_chart_code'] : 'GEAR-165';
		$chart = $this->db->table_exists('machine_gear_charts')
			? $this->db->get_where('machine_gear_charts', array('chart_code' => $code))->row_array()
			: array();
		$this->load->model('Isomodel');
		$data = array(
			'company' => $this->Isomodel->get_company_info(),
			'machine' => $mc ?: array(),
			'chart'   => $chart ?: array(),
		);
		$this->load->view('machine/gear_chart', $data);
	}

	// Full Dedicated Page: Machine Lifecycle Timeline (Breakdowns + Parts + Production + QC)
	public function history($mc_id = 0)
	{
		$this->load->model('Maintenancemodel');
		$mc_id = intval($mc_id ?: $this->uri->segment(3));
		$all_machines = $this->db->query("
			SELECT mc_id, name, process_stage, status
			FROM machine_list
			WHERE status != 'Rejected'
			ORDER BY FIELD(process_stage, 'Stranding', 'Rope Closing', 'Bobbin Winding', 'Rewinding / Packing', 'Testing / QC', 'Utility / Auxiliary'), name ASC
		")->result_array();

		if ($mc_id <= 0 && !empty($all_machines)) {
			$mc_id = intval($all_machines[0]['mc_id']);
		}
		$data = $this->Maintenancemodel->get_machine_lifecycle_timeline($mc_id);
		if (empty($data)) {
			echo '<div class="main-content p-4 text-center" style="color:var(--erp-red);">Machine not found.</div>';
			return;
		}
		$data['all_machines'] = $all_machines;
		$this->load->view('machine/history_page', $data);
	}

	// AJAX: Machine Lifecycle Timeline Modal (Breakdowns + Parts + Post-Repair Production + QC Hook)
	public function history_timeline($mc_id = 0)
	{
		$this->load->model('Maintenancemodel');
		$mc_id = intval($mc_id ?: $this->input->post('mc_id') ?: $this->input->get('mc_id'));
		$data = $this->Maintenancemodel->get_machine_lifecycle_timeline($mc_id);
		if (empty($data)) {
			echo '<div class="p-4 text-center" style="color:var(--erp-red);">Machine not found.</div>';
			return;
		}
		$this->load->view('machine/history_timeline_modal', $data);
	}


	


	public function save()
	{
		$today = date("Y-m-d");
		$user_email = $this->session->userdata('login_emp_id');
		$company_id = $this->session->userdata('company_id') ? (int)$this->session->userdata('company_id') : 1;

		$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
		$dept = isset($_REQUEST['dept']) ? intval($_REQUEST['dept']) : 0;
		$name = isset($_REQUEST['name']) ? trim($_REQUEST['name']) : '';
		$machine_code = isset($_REQUEST['machine_code']) ? strtoupper(trim($_REQUEST['machine_code'])) : '';
		$type = isset($_REQUEST['type']) ? trim($_REQUEST['type']) : '';
		$process_stage = isset($_REQUEST['process_stage']) ? trim($_REQUEST['process_stage']) : '';
		$no_of_bobbins = isset($_REQUEST['no_of_bobbins']) && $_REQUEST['no_of_bobbins'] !== '' ? intval($_REQUEST['no_of_bobbins']) : 0;
		$payoff_bobbin_size = isset($_REQUEST['payoff_bobbin_size']) ? trim($_REQUEST['payoff_bobbin_size']) : '';
		$takeup_bobbin_size = isset($_REQUEST['takeup_bobbin_size']) ? trim($_REQUEST['takeup_bobbin_size']) : '';
		$supported_constructions = isset($_REQUEST['supported_constructions']) ? trim($_REQUEST['supported_constructions']) : '';
		$material_supported = isset($_REQUEST['material_supported']) && !empty($_REQUEST['material_supported']) ? trim($_REQUEST['material_supported']) : 'SS / GI';
		$lay_length_min = isset($_REQUEST['lay_length_min']) ? trim($_REQUEST['lay_length_min']) : '';
		$lay_length_max = isset($_REQUEST['lay_length_max']) ? trim($_REQUEST['lay_length_max']) : '';
		$lay_direction = isset($_REQUEST['lay_direction']) && !empty($_REQUEST['lay_direction']) ? trim($_REQUEST['lay_direction']) : 'Both (RH/LH)';
		$capstan = isset($_REQUEST['capstan']) ? trim($_REQUEST['capstan']) : '';
		$max_speed = isset($_REQUEST['max_speed']) ? trim($_REQUEST['max_speed']) : '';
		$line_speed_mpm = isset($_REQUEST['line_speed_mpm']) ? trim($_REQUEST['line_speed_mpm']) : '';
		$motor_hp = isset($_REQUEST['motor_hp']) ? trim($_REQUEST['motor_hp']) : '';
		$preforming_unit = isset($_REQUEST['preforming_unit']) && !empty($_REQUEST['preforming_unit']) ? trim($_REQUEST['preforming_unit']) : 'Yes';
		$min_base_size = isset($_REQUEST['min_base_size']) ? trim($_REQUEST['min_base_size']) : '';
		$max_base_size = isset($_REQUEST['max_base_size']) ? trim($_REQUEST['max_base_size']) : '';
		$min_finish_size = isset($_REQUEST['min_finish_size']) ? trim($_REQUEST['min_finish_size']) : '';
		$max_finish_size = isset($_REQUEST['max_finish_size']) ? trim($_REQUEST['max_finish_size']) : '';
		$status = isset($_REQUEST['status']) && !empty($_REQUEST['status']) ? trim($_REQUEST['status']) : 'Working';
		$hide_status = isset($_REQUEST['hide_status']) && $_REQUEST['hide_status'] !== '' ? intval($_REQUEST['hide_status']) : 0;
		$remarks = isset($_REQUEST['remarks']) ? trim($_REQUEST['remarks']) : '';

		//--------------------------------------row
		$machine_pro_tool_target_id = isset($_REQUEST['machine_pro_tool_target_id']) ? explode('~',$_REQUEST['machine_pro_tool_target_id']) : array();
		$tool_id = isset($_REQUEST['tool_id']) ? explode('~',$_REQUEST['tool_id']) : array();
		$no_of_row = count($tool_id);
		$lenght = isset($_REQUEST['lenght']) ? explode('~',$_REQUEST['lenght']) : array();

		$goods = isset($_REQUEST['goods']) ? explode('~',$_REQUEST['goods']) : array();
		$no_of_row2 = count($goods);
		$details_id = isset($_REQUEST['details_id']) ? explode('~',$_REQUEST['details_id']) : array();
		$hours = isset($_REQUEST['hours']) ? explode('~',$_REQUEST['hours']) : array();
		$qunt = isset($_REQUEST['qunt']) ? explode('~',$_REQUEST['qunt']) : array();
		$eff = isset($_REQUEST['eff']) ? explode('~',$_REQUEST['eff']) : array();

		if ($name === '' || $dept <= 0) {
			echo "Not Save. Department and Machine Name are required.";
			return;
		}

		//----------------------------------------------------------------------insert
		if($id === 0)
		{
			$name_esc = $this->db->escape_str($name);
			$res_chk = $this->Mymodel->select_where('machine_list', " dept='$dept' AND name='$name_esc' ");
			if(!empty($res_chk))
			{
				echo "Not Save. $name M/C NO Already Available";
				return;
			}

			$data = array(
				'company_id' => $company_id,
				'dept' => $dept,
				'type' => $type,
				'process_stage' => $process_stage,
				'no_of_bobbins' => $no_of_bobbins,
				'payoff_bobbin_size' => $payoff_bobbin_size,
				'takeup_bobbin_size' => $takeup_bobbin_size,
				'supported_constructions' => $supported_constructions,
				'material_supported' => $material_supported,
				'lay_length_min' => $lay_length_min,
				'lay_length_max' => $lay_length_max,
				'lay_direction' => $lay_direction,
				'name' => $name,
				'machine_code' => $machine_code,
				'capstan' => $capstan,
				'max_speed' => $max_speed,
				'line_speed_mpm' => $line_speed_mpm,
				'motor_hp' => $motor_hp,
				'preforming_unit' => $preforming_unit,
				'min_base_size' => $min_base_size,
				'max_base_size' => $max_base_size,
				'min_finish_size' => $min_finish_size,
				'max_finish_size' => $max_finish_size,
				'remarks' => $remarks,
				'status' => $status,
				'hide_status' => $hide_status,
				'save_by' => $user_email,
				'save_date' => $today,
			);
			$save_id = $this->Mymodel->insertdata_withid('machine_list', $data);
			if($save_id > 0 && $no_of_row > 0 && $this->db->table_exists('machine_pro_tool_target'))
			{
				for($i=0; $i<$no_of_row; $i++)
				{
					$cur_len = isset($lenght[$i]) ? floatval($lenght[$i]) : 0;
					$cur_tid = isset($tool_id[$i]) ? intval($tool_id[$i]) : 0;
					if($cur_len > 0 && $cur_tid > 0)
					{
						$data2 = array(
							'mc_id' => $save_id,
							'tool_id' => $cur_tid,
							'lenght' => $cur_len,
							'save_by' => $user_email,
							'save_date' => $today,
						);
						$this->Mymodel->insertdata('machine_pro_tool_target', $data2);
					}
				}
			}
			
			//---------------------------------------------------------capacity targets
			if($save_id > 0)
			{
				for($i=0; $i<$no_of_row2; $i++)
				{
					$cur_qty = isset($qunt[$i]) ? floatval($qunt[$i]) : 0;
					$cur_prod = isset($goods[$i]) ? intval($goods[$i]) : 0;
					$cur_hr = isset($hours[$i]) ? floatval($hours[$i]) : 24;
					$cur_eff = isset($eff[$i]) ? floatval($eff[$i]) : round($cur_qty * 0.8);
					if($cur_qty > 0 && $cur_prod > 0)
					{
						$data2 = array(
							'mc_id' => $save_id,
							'product_id' => $cur_prod,
							'total_hour' => $cur_hr,
							'total_pro' => $cur_qty,
							'pro_eff' => $cur_eff,
							'save_by' => $user_email,
							'save_date' => $today,
						);
						$this->Mymodel->insertdata('machine_pro_eff_target', $data2);
					}
				}
			}
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		else
		{
			$name_esc = $this->db->escape_str($name);
			$res_chk = $this->Mymodel->select_where('machine_list', " dept='$dept' AND name='$name_esc' AND mc_id != '$id' ");
			if(!empty($res_chk))
			{
				echo "Not Save. $name M/C NO Already Available";
				return;
			}

			$data = array(
				'dept' => $dept,
				'type' => $type,
				'process_stage' => $process_stage,
				'no_of_bobbins' => $no_of_bobbins,
				'payoff_bobbin_size' => $payoff_bobbin_size,
				'takeup_bobbin_size' => $takeup_bobbin_size,
				'supported_constructions' => $supported_constructions,
				'material_supported' => $material_supported,
				'lay_length_min' => $lay_length_min,
				'lay_length_max' => $lay_length_max,
				'lay_direction' => $lay_direction,
				'name' => $name,
				'machine_code' => $machine_code,
				'capstan' => $capstan,
				'max_speed' => $max_speed,
				'line_speed_mpm' => $line_speed_mpm,
				'motor_hp' => $motor_hp,
				'preforming_unit' => $preforming_unit,
				'min_base_size' => $min_base_size,
				'max_base_size' => $max_base_size,
				'min_finish_size' => $min_finish_size,
				'max_finish_size' => $max_finish_size,
				'remarks' => $remarks,
				'status' => $status,
				'hide_status' => $hide_status,
				'update_by' => $user_email,
				'update_date' => $today,
			);
			$where = array('mc_id' => $id);   
			$this->Mymodel->update('machine_list', $data, $where);

			//-------------------------------------------------update tool life
			if($no_of_row > 0 && $this->db->table_exists('machine_pro_tool_target'))
			{
				for($i=0; $i<$no_of_row; $i++)
				{
					$cur_len = isset($lenght[$i]) ? floatval($lenght[$i]) : 0;
					$cur_tid = isset($tool_id[$i]) ? intval($tool_id[$i]) : 0;
					$cur_mtt_id = isset($machine_pro_tool_target_id[$i]) ? intval($machine_pro_tool_target_id[$i]) : 0;
					if($cur_len > 0 && $cur_tid > 0)
					{
						if($cur_mtt_id > 0)
						{
							$data2 = array(
								'mc_id' => $id,
								'tool_id' => $cur_tid,
								'lenght' => $cur_len,
								'update_by' => $user_email,
								'update_date' => $today,
							);
							$this->Mymodel->update('machine_pro_tool_target', $data2, array('mc_tool_id' => $cur_mtt_id));
						}
						else
						{
							$data2 = array(
								'mc_id' => $id,
								'tool_id' => $cur_tid,
								'lenght' => $cur_len,
								'save_by' => $user_email,
								'save_date' => $today,
							);
							$this->Mymodel->insertdata('machine_pro_tool_target', $data2);
						}
					}
				}
			}
			
			//-------------------------------------------------update capacity targets
			$this->Mymodel->deletedata('machine_pro_eff_target', array('mc_id' => $id));
			if($id > 0)
			{
				for($i=0; $i<$no_of_row2; $i++)
				{
					$cur_qty = isset($qunt[$i]) ? floatval($qunt[$i]) : 0;
					$cur_prod = isset($goods[$i]) ? intval($goods[$i]) : 0;
					$cur_hr = isset($hours[$i]) ? floatval($hours[$i]) : 24;
					$cur_eff = isset($eff[$i]) ? floatval($eff[$i]) : round($cur_qty * 0.8);
					if($cur_qty > 0 && $cur_prod > 0)
					{
						$data2 = array(
							'mc_id' => $id,
							'product_id' => $cur_prod,
							'total_hour' => $cur_hr,
							'total_pro' => $cur_qty,
							'pro_eff' => $cur_eff,
							'save_by' => $user_email,
							'save_date' => $today,
						);
						$this->Mymodel->insertdata('machine_pro_eff_target', $data2);
					}
				}
			}
			echo "Update";
		}
	}//function close
	
	
	
	
	
	
	
	

}//close class