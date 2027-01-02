<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dispatch extends CI_Controller {

	function __construct() 
	{
        parent::__construct();
		$this->load->model('Base');
		$this->load->model('Storemodel');
		
		$user_email=$this->session->userdata('login_username');
		if(!$user_email>0){redirect('welcome/');}
	}//function close

	public function index()
	{
		redirect("welcome/");
	}//function close



	
	//get all schedule list of this customer
	public function dispatch_get_po_no()
	{
		if(isset($_REQUEST['customer_id']))
		{
			$customer_id = $_REQUEST['customer_id'];
			$out1 = $this->Dispatchmodel->get_customer_schedule_list($customer_id,date('Y-m-01'),date('Y-m-31'));
			if(!empty($out1))
			{
				?>
				<option value="">Select</option>
				<?php
				foreach($out1 as $o)
				{
					$po_disp = trim((string)$o['customer_po']) !== '' ? $o['customer_po'] : ('Order #' . $o['schedule_id'] . ' (PO Blank)');
					?><option value="<?php echo $o['schedule_id'];?>"><?php echo htmlspecialchars($po_disp);?></option><?php
				}
			}
			else
			{
				?><option value="">No Po Found</option><?php
			}//if(!empty($out1))
		}//if(isset($_REQUEST['str']))
	}//function close




	//get customer gts %
	public function dispatch_get_cust_gst()
	{
		if(isset($_REQUEST['customer_id']))
		{
			$customer_id = $_REQUEST['customer_id'];
			//tcs charge
			$out2 = $this->Customermodel->get_customer_with_id($customer_id);
			if(!empty($out2))
			{ 
				if($out2[0]['is_tcs'] == 1){ $tcs_per =  $this->Company->dispatch_entry_charge_apply_tcs_val();}else{$tcs_per =0;}
			}else{$tcs_per = 0;}

			//last bill gst %
			$out1 = $this->Dispatchmodel->get_customer_last_gst_per_with_id($customer_id);
			if(!empty($out1))
			{
				if($out1[0]['sgst_per']>0){$sgst=$out1[0]['sgst_per'];}else{$sgst='0';}
				if($out1[0]['cgst_per']>0){$cgst=$out1[0]['cgst_per'];}else{$cgst='0';}
				if($out1[0]['igst_per']>0){$igst=$out1[0]['igst_per'];}else{$igst='0';}
				echo $out1[0]['place_of_supply'].'~'.$sgst.'~'.$cgst.'~'.$igst.'~'.$tcs_per;
			}
			else
			{
				echo '~~~~'.$tcs_per;	
			}//if(!empty($out1))
			
		}//if(isset($_REQUEST['str']))
		
	}//function close



	//getting all product on this schedule and customer id
	public function dispatch_get_product()
	{
		if(isset($_REQUEST['schedule_id']))
		{
			$schedule_id = $_REQUEST['schedule_id'];
			$customer_id= $_REQUEST['customer_id'];
			
			$out1=$this->Dispatchmodel->get_customer_schedule_list_with_schedule_id($schedule_id,date('Y-m-01'),date('Y-m-31'));
			if(!empty($out1))
			{
				?><option value="">Select</option><?php
				foreach($out1 as $o)
				{
					$product_id = $o['product_id'];
					
					$grade = $this->Base->get_grade_name_from_id($o['product_grade']);
					$pro = $this->Productmodel->get_product_data_with_id($o['product_id']);

					//---------getting customer custom product alias safely (PHP 8 safe)
					$rate_det = $this->Customermodel->get_customer_product_rate_detials($customer_id, $product_id);
					if (!empty($rate_det) && is_array($rate_det) && !empty($rate_det[0]['custname'])) {
						$custname = ' "' . $rate_det[0]['custname'] . '"';
					} else {
						$custname = '';
					}
					?>
						<option value="<?php echo $o['details_id'];?>">
							<?php echo $pro[0]['name'].' : '.$grade.' : '.$custname.', (Rate: '.$o['rate'].', Qty: '.$o['order_qty'].')';?>
						</option>
					<?php 
				}//foreach
				
			}//if(!empty($out1))
		}
	}//function close


	//getting all pending order items for this customer (sorted Urgent -> Due Date -> FIFO, with live FG stock)
	public function dispatch_get_product2()
	{
		if(isset($_REQUEST['customer_id']))
		{
			$customer_id = intval($_REQUEST['customer_id']);
			$sch = $this->Dispatchmodel->get_customer_schedule_list($customer_id);
			echo '<option value="">-- Select Pending Order Item (Urgent / FIFO) --</option>';
			if(!empty($sch)){
				foreach($sch as $s){
					$schedule_id = intval($s['schedule_id']);
					$out1 = $this->Dispatchmodel->get_customer_schedule_list_with_schedule_id($schedule_id);
					if(!empty($out1))
					{
						$po_lbl = 'PO: ' . ($s['customer_po'] ?: ('#' . $schedule_id)) . ' (' . date('d-m-Y', strtotime($s['customer_po_date'])) . ')';
						echo '<option value="" disabled style="font-weight:bold;">--- ' . htmlspecialchars($po_lbl) . ' ---</option>';
						foreach($out1 as $o)
						{
							$product_id = intval($o['product_id']);
							$grade_id = intval($o['product_grade']);
							$grade = $this->Base->get_grade_name_from_id($grade_id);
							$pro = $this->Productmodel->get_product_data_with_id($product_id);
							$pname = !empty($pro[0]['name']) ? $pro[0]['name'] : ('Product #' . $product_id);
							$rem_qty = max(0, round(floatval($o['order_qty']) - floatval($o['send_qty']), 2));
							$prio = !empty($o['priority']) ? $o['priority'] : 'Normal';
							$due_txt = !empty($o['to_date']) ? date('d M', strtotime($o['to_date'])) : '-';

							$fg_row = $this->db->query("SELECT COALESCE(SUM(weight),0) AS fg FROM stock WHERE stock_dept='FG' AND product_id=$product_id AND grade_id=$grade_id")->row_array();
							$fg_kg = round(floatval($fg_row['fg']), 2);
							$pack = !empty($o['packing_type']) ? $o['packing_type'] : (!empty($o['oil']) ? $o['oil'] : 'Reel');

							$label = '[' . strtoupper($prio) . '] ' . $pname
								. ($grade ? ' (' . $grade . ')' : '')
								. ' | Bal: ' . $rem_qty . ' Kg | FG Ready: ' . $fg_kg . ' Kg | Due: ' . $due_txt
								. ' | Rate: ' . $o['rate'] . ' (' . $pack . ')';
							echo '<option value="' . intval($o['details_id']) . '">' . htmlspecialchars($label) . '</option>';
						}
					}
				}
			}
		}
	}//function close




	//get all product details form schedule
	public function dispatch_get_product_details()
	{
	   	if(isset($_REQUEST['cust_sech_details_id']))
	   	{
			$cust_sech_details_id = $_REQUEST['cust_sech_details_id'];
			$customer_id = $_REQUEST['customer_id'];
			//$po_no = $_REQUEST['po_no'];
			$bill_type = $_REQUEST['bill_type'];
			$discount_offer = $_REQUEST['discount_offer'];
			
			//geting customer order details
			$out1=$this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($cust_sech_details_id);
			if(!empty($out1))
			{
				$order_qty= $out1[0]['order_qty'];
				$send_qty=$out1[0]['send_qty'];
				$schedule_rate = $out1[0]['rate'];
				$product_id=$out1[0]['product_id'];
				$unit= $out1[0]['unit'];
				
				
				//geting HSN Code 
				$hsn_code='';
				$sgst='';
				$cgst='';
				$igst='';

				$out9 = $this->Productmodel->get_product_data_with_id($product_id);
				if(!empty($out9)){
					$hsn_code=$out9[0]['hsn_code'];
					$sgst=$out9[0]['sgst'];
					$cgst=$out9[0]['cgst'];
					$igst=$out9[0]['igst'];
				}

				//$out9 = $this->Dispatchmodel->get_last_dispatch_from_product_hsn($product_id);
				//if(!empty($out9)){$hsn_code=$out9[0]['hsn'];}else{$hsn_code='72171010';}

				//geting unit Name of this customer
				//$out9 = $this->Dispatchmodel->get_last_dispatch_from_product_unit($customer_id,$product_id);
				//if(!empty($out9)){$unit_name = $out9[0]['unit_name'];}else{$unit_name = $this->Company->dispatch_entry_get_deafult_unit();}
				
				//---------getting product rate by customer 
				$rate = $this->Customermodel->get_customer_product_rate($customer_id,$product_id);
				if(!empty($rate))
				{
					//checking rate come form custmore rate table or schedule table
					if($this->Company->dispatch_entry_get_deafult_rate_come() == 1){$custname_rate = $rate;}else{ $custname_rate = $schedule_rate; }
				}else{ $custname_rate = $schedule_rate;}

				//---------compare customer state / GST state code against active session company
				$company_id = intval($this->session->userdata('company_id'));
				$comp = ($company_id > 0) ? $this->db->get_where('company', array('company_id' => $company_id))->row_array() : array();
				if (empty($comp)) {
					$comp = $this->db->get_where('company', array('prime_company' => 1))->row_array();
				}
				$comp_state = !empty($comp['state']) ? strtolower(trim((string)$comp['state'])) : 'rajasthan';
				$comp_gst_code = !empty($comp['gstno']) ? substr(trim((string)$comp['gstno']), 0, 2) : (!empty($comp['state_code']) ? trim((string)$comp['state_code']) : '08');

				$cus_query = $this->db->query("SELECT state, gst_no FROM customer WHERE id = ?", array($customer_id));
				$cus_data = $cus_query->result_array();
				$is_intra_state = "No";
				if (!empty($cus_data)) {
					$state = strtolower(trim((string)$cus_data[0]['state']));
					$gst_no = trim((string)$cus_data[0]['gst_no']);
					$state_code = substr($gst_no, 0, 2);
					if (($state !== '' && $state === $comp_state) || ($state_code !== '' && $state_code === $comp_gst_code)) {
						$is_intra_state = "Yes";
					}
				}
	
				$pack_type = !empty($out1[0]['packing_type']) ? $out1[0]['packing_type'] : (!empty($out1[0]['oil']) ? $out1[0]['oil'] : 'Wooden Reel');
				$grade_id_i = intval($out1[0]['product_grade']);
				$fg_r = $this->db->query("SELECT COALESCE(SUM(weight),0) AS fg FROM stock WHERE stock_dept='FG' AND product_id=" . intval($product_id) . " AND grade_id=$grade_id_i")->row_array();
				$fg_avail = round(floatval($fg_r['fg']), 2);
				if ($hsn_code === '') $hsn_code = '7312';
				if ($unit === '') $unit = 'Kgs';

				$this->load->model('Salesmodel');
				$fg_cost_map = $this->Salesmodel->get_fg_margin_guard_map($company_id > 0 ? $company_id : 1);
				$mfg_cost_kg = isset($fg_cost_map[intval($product_id)]) ? floatval($fg_cost_map[intval($product_id)]['mfg_cost_kg']) : 0.0;

				echo $order_qty.'~'.$send_qty.'~'.$custname_rate.'~'.$hsn_code.'~'.$unit.'~'.$sgst.'~'.$cgst.'~'.$igst.'~'.$is_intra_state.'~'.$pack_type.'~'.$fg_avail.'~'.$mfg_cost_kg.'~'.intval($product_id);
	
			}else{ echo "No Customer Schedule Found";exit;}
	
		}//if(isset($_REQUEST['cust_sech_details_id']))
	
	}//function close



	




















	//------------------------------------------------------------------Schedule / Customer Orders
	public function get_customer_assigned_products()
	{
		$customer_id = isset($_REQUEST['customer_id']) ? intval($_REQUEST['customer_id']) : 0;
		$rate_map = array();
		if ($customer_id > 0) {
			$rates = $this->Customermodel->get_customer_rate_with_id($customer_id);
			foreach ($rates as $r) {
				$rate_map[intval($r['product_id'])] = floatval($r['rate']);
			}
		}

		$fg_list = $this->db->query("
			SELECT product_id, name, size, sales_rate
			FROM product
			WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods')
			ORDER BY CAST(COALESCE(NULLIF(size,''),'0') AS DECIMAL(10,2)) ASC, name ASC
		")->result_array();

		$options = '<option value="">-- Select Rope / Strand FG Product --</option>';
		foreach ($fg_list as $p) {
			$pid = intval($p['product_id']);
			$eff_rate = isset($rate_map[$pid]) ? $rate_map[$pid] : floatval($p['sales_rate']);
			$tag = isset($rate_map[$pid]) ? ' ★' : '';
			$options .= '<option value="' . $pid . '" data-rate="' . $eff_rate . '" data-name="' . htmlspecialchars($p['name']) . '">' . htmlspecialchars($p['name'] . $tag) . '</option>';
		}
		echo $options;
	}

	// Quick 1-click priority toggle from Order List or Production Plan Command Center
	public function update_order_priority()
	{
		header('Content-Type: application/json');
		$details_id = intval($this->input->post('details_id'));
		$priority = trim((string)$this->input->post('priority'));
		if (!in_array($priority, array('Urgent', 'High', 'Normal', 'Low'), true) || $details_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid input'));
			return;
		}
		$this->db->update('customer_schedule_details', array(
			'priority' => $priority,
			'update_by' => $this->session->userdata('login_emp_id'),
			'update_date' => date('Y-m-d H:i:s')
		), array('details_id' => $details_id));
		echo json_encode(array('status' => 'success', 'priority' => $priority));
	}

	//new add_schedule (Customer Order Form)
	public function add_schedule()
	{
		$result['grade'] = $this->Base->get_all_grade();
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['fg_products'] = $this->db->query("
			SELECT product_id, name, size, sales_rate
			FROM product
			WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods')
			ORDER BY CAST(COALESCE(NULLIF(size,''),'0') AS DECIMAL(10,2)) ASC, name ASC
		")->result_array();
		$company_id = intval($this->session->userdata('company_id')) ?: 1;
		$fg_wt_gm_map = array();
		if ($this->db->table_exists('product_design')) {
			$drows = $this->db->query("
				SELECT fg_product_id, calc_wt_per_mtr_gm
				FROM product_design
				WHERE (company_id = ? OR COALESCE(company_id, 0) = 0)
				  AND status = 'Active' AND fg_product_id > 0 AND calc_wt_per_mtr_gm > 0
				ORDER BY stage_no DESC, id DESC
			", array($company_id))->result_array();
			foreach ($drows as $dr) {
				$fpid = intval($dr['fg_product_id']);
				if (!isset($fg_wt_gm_map[$fpid])) $fg_wt_gm_map[$fpid] = floatval($dr['calc_wt_per_mtr_gm']);
			}
		}
		$result['fg_wt_gm_map'] = $fg_wt_gm_map;
		$this->load->model('Salesmodel');
		$result['fg_cost_map'] = $this->Salesmodel->get_fg_margin_guard_map($company_id);

		if(strlen($this->uri->segment(3))>0)
		{
			$id = intval($this->uri->segment(3));
			$result['res2'] = $this->Dispatchmodel->get_customer_schedule_data_with_id($id);
			$result['res3'] = $this->Dispatchmodel->get_customer_schedule_details_data_with_id($id);
		}
		$this->load->view('dispatch/schedule/entry',$result);
	}//function close

	//dispatch/scheule->schedule_list (Customer Orders & Planning Status)
	public function schedule_list()
	{
		$result['grade'] = $this->Base->get_all_grade();
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['fg_products'] = $this->db->query("
			SELECT product_id, name, size
			FROM product
			WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods')
			ORDER BY CAST(COALESCE(NULLIF(size,''),'0') AS DECIMAL(10,2)) ASC, name ASC
		")->result_array();

		$company_id = intval($this->session->userdata('company_id')) ?: 1;
		$this->load->model('Salesmodel');
		$result['fg_cost_map'] = $this->Salesmodel->get_fg_margin_guard_map($company_id);

		if(isset($_REQUEST['search1']))
		{
			$where = " AND B.status = 'Active' ";
			if(!empty($_REQUEST['customer'])){ $c = intval($_REQUEST['customer']); $where .= " AND B.customer_id = $c "; }
			if(!empty($_REQUEST['type_of_bill'])){ $tb = $this->db->escape_str(trim($_REQUEST['type_of_bill'])); $where .= " AND B.type_of_bill = '$tb' "; }
			if(!empty($_REQUEST['product'])){ $p = intval($_REQUEST['product']); $where .= " AND A.product_id = $p "; $result['product1'] = $p; }
			if(!empty($_REQUEST['po_no'])){ $po = $this->db->escape_like_str(trim($_REQUEST['po_no'])); $where .= " AND B.customer_po LIKE '%$po%' "; }
			if(!empty($_REQUEST['grade'])){ $g = intval($_REQUEST['grade']); $where .= " AND A.product_grade = $g "; }
			if(!empty($_REQUEST['priority'])){ $pr = $this->db->escape_str(trim($_REQUEST['priority'])); $where .= " AND COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')) = '$pr' "; }
			if(!empty($_REQUEST['order_state'])){
				$os = trim($_REQUEST['order_state']);
				if ($os === 'pending') {
					$where .= " AND CAST(A.order_qty AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2)) ";
				} elseif ($os === 'dispatched') {
					$where .= " AND CAST(A.order_qty AS DECIMAL(12,2)) <= CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2)) ";
				}
			}
			if(!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND B.customer_po_date BETWEEN '$search_date1' AND '$search_date2' ";
			}
			$where .= " ORDER BY FIELD(COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')), 'Urgent','High','Normal','Low'), A.to_date ASC, B.customer_po_date ASC, A.details_id DESC ";
			$result['res2'] = $this->Dispatchmodel->schedule_serach_query2($where);
			$result['demand_data'] = $this->Dispatchmodel->get_order_demand_dashboard(false);
			$this->load->model('Leanmodel');
			$result['lean_data'] = $this->Leanmodel->get_lean_analysis();
			$this->load->view('dispatch/schedule/show_table',$result);
		}
		else
		{
			$where = " AND B.status = 'Active' ORDER BY FIELD(COALESCE(NULLIF(A.priority,''), COALESCE(NULLIF(B.priority,''), 'Normal')), 'Urgent','High','Normal','Low'), A.to_date ASC, B.customer_po_date ASC, A.details_id DESC ";
			$result['res2'] = $this->Dispatchmodel->schedule_serach_query2($where);
			$result['demand_data'] = $this->Dispatchmodel->get_order_demand_dashboard(false);
			$this->load->model('Leanmodel');
			$result['lean_data'] = $this->Leanmodel->get_lean_analysis();
			$this->load->view('dispatch/schedule/show',$result);
		}
	}//function close

	//schedule save (Customer Order Save / Update with Priority, Packing & Auto-Grade)
	public function add_schedule_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');
		$entry_date = !empty($_REQUEST['entry_date']) ? $this->Base->change_date_ymd($_REQUEST['entry_date']) : date('Y-m-d');
		$po_date = !empty($_REQUEST['po_date']) ? $this->Base->change_date_ymd($_REQUEST['po_date']) : date('Y-m-d');
		$id = isset($_REQUEST['id']) ? intval($_REQUEST['id']) : 0;
		$customer = isset($_REQUEST['customer']) ? intval($_REQUEST['customer']) : 0;
		$po_no = isset($_REQUEST['po_no']) ? trim($_REQUEST['po_no']) : '';
		$actual_month = !empty($_REQUEST['actual_month']) ? trim($_REQUEST['actual_month']) : date('Ym', strtotime($po_date));
		$supply = isset($_REQUEST['supply']) ? trim($_REQUEST['supply']) : '0';
		$type_of_bill = !empty($_REQUEST['type_of_bill']) ? trim($_REQUEST['type_of_bill']) : 'Tax Invoice';
		$discount_offer = isset($_REQUEST['discount_offer']) ? trim($_REQUEST['discount_offer']) : '';
		$comment = isset($_REQUEST['comment']) ? trim($_REQUEST['comment']) : '';
		$header_priority = !empty($_REQUEST['priority']) ? trim($_REQUEST['priority']) : 'Normal';

		//------------------row arrays
		$details_id = isset($_REQUEST['details_id']) ? explode('~', $_REQUEST['details_id']) : array();
		$goods = isset($_REQUEST['goods']) ? explode('~', $_REQUEST['goods']) : array();
		$no_of_row = count($goods);
		$rate = isset($_REQUEST['rate']) ? explode('~', $_REQUEST['rate']) : array();
		$grade = isset($_REQUEST['grade']) ? explode('~', $_REQUEST['grade']) : array();
		$order = isset($_REQUEST['order']) ? explode('~', $_REQUEST['order']) : array();
		$order_mtr = isset($_REQUEST['order_mtr']) ? explode('~', $_REQUEST['order_mtr']) : array();
		$unit = isset($_REQUEST['unit']) ? explode('~', $_REQUEST['unit']) : array();
		$forecast = isset($_REQUEST['forecast']) ? explode('~', $_REQUEST['forecast']) : array();
		$cost = isset($_REQUEST['cost']) ? explode('~', $_REQUEST['cost']) : array();
		$fromdate = isset($_REQUEST['fromdate']) ? explode('~', $_REQUEST['fromdate']) : array();
		$todate = isset($_REQUEST['todate']) ? explode('~', $_REQUEST['todate']) : array();
		$oil = isset($_REQUEST['oil']) ? explode('~', $_REQUEST['oil']) : array();
		$row_priority = isset($_REQUEST['row_priority']) ? explode('~', $_REQUEST['row_priority']) : array();
		$proremarks = isset($_REQUEST['proremarks']) ? explode('~', $_REQUEST['proremarks']) : array();

		if ($customer <= 0) {
			echo "Please select a Customer.";
			return;
		}

		$grand_amt = 0;
		$valid_rows = 0;
		for ($i = 0; $i < $no_of_row; $i++) {
			$pid = isset($goods[$i]) ? intval($goods[$i]) : 0;
			$oqty = isset($order[$i]) ? floatval($order[$i]) : 0;
			if ($pid > 0 && $oqty > 0) {
				$valid_rows++;
				$r_rate = isset($rate[$i]) ? floatval($rate[$i]) : 0;
				$r_amt = (isset($cost[$i]) && floatval($cost[$i]) > 0) ? floatval($cost[$i]) : round($oqty * $r_rate, 2);
				$grand_amt += $r_amt;
			}
		}
		if ($valid_rows === 0) {
			echo "Please add at least one Rope / Strand product with Order Qty > 0.";
			return;
		}

		if (!$this->db->field_exists('order_mtr', 'customer_schedule_details')) {
			$this->db->query("ALTER TABLE customer_schedule_details ADD COLUMN order_mtr DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER order_qty");
		}

		// Preserve blank $po_no when user intentionally books a verbal/urgent order without Customer PO
		// (UI provides explicit "⚡ Auto" button if user wants an auto SO-YYYYMMDD-XX reference).

		//----------------------------------------------------------------------insert
		if ($id <= 0)
		{
			$data = array(
				'schedule_save_date' => $entry_date,
				'customer_id' => $customer,
				'customer_po' => $po_no,
				'actual_month' => $actual_month,
				'customer_po_date' => $po_date,
				'type_of_bill' => $type_of_bill,
				'discount_offer' => $discount_offer,
				'remarks' => $comment,
				'priority' => $header_priority,
				'total_amt' => round($grand_amt, 2),
				'stage' => '0',
				'sch_edit' => '0',
				'status' => 'Active',
				'plan_remarks' => '',
				'supply' => $supply,
				'save_by' => $user_email,
				'save_date' => $today,
				'update_by' => '',
				'update_date' => '0000-00-00 00:00:00',
			);
			$new_id = $this->Mymodel->insertdata_withid('customer_schedule', $data);

			if ($new_id > 0) {
				for ($i = 0; $i < $no_of_row; $i++) {
					$pid = isset($goods[$i]) ? intval($goods[$i]) : 0;
					$oqty = isset($order[$i]) ? floatval($order[$i]) : 0;
					if ($pid > 0 && $oqty > 0) {
						$fromdate1 = !empty($fromdate[$i]) ? $this->Base->change_date_ymd($fromdate[$i]) : $po_date;
						$todate1 = !empty($todate[$i]) ? $this->Base->change_date_ymd($todate[$i]) : date('Y-m-d', strtotime('+10 days'));
						$r_rate = isset($rate[$i]) ? floatval($rate[$i]) : 0;
						$r_amt = (isset($cost[$i]) && floatval($cost[$i]) > 0) ? floatval($cost[$i]) : round($oqty * $r_rate, 2);
						$r_grade = isset($grade[$i]) ? trim($grade[$i]) : '';
						if ($r_grade === '' || $r_grade === '0') {
							$r_grade = (string)$this->Storemodel->resolve_grade_id_from_product($pid, '');
						}
						$r_pack = !empty($oil[$i]) ? trim($oil[$i]) : 'Wooden Reel';
						$r_prio = !empty($row_priority[$i]) ? trim($row_priority[$i]) : $header_priority;

						$this->Mymodel->insertdata('customer_schedule_details', array(
							'schedule_id' => $new_id,
							'customer_id' => $customer,
							'product_id' => $pid,
							'rate' => $r_rate,
							'product_grade' => $r_grade,
							'forecast_qty' => isset($forecast[$i]) ? $forecast[$i] : '',
							'order_qty' => $oqty,
							'order_mtr' => isset($order_mtr[$i]) ? floatval($order_mtr[$i]) : 0,
							'unit' => !empty($unit[$i]) ? trim($unit[$i]) : 'Kgs',
							'amt' => $r_amt,
							'from_date' => $fromdate1,
							'to_date' => $todate1,
							'send_qty' => '0',
							'send_amt' => '0',
							'oil' => $r_pack,
							'packing_type' => $r_pack,
							'priority' => $r_prio,
							'proremarks' => isset($proremarks[$i]) ? trim($proremarks[$i]) : '',
							'plan_remarks' => '',
							'stage' => '0',
							'save_by' => $user_email,
							'save_date' => $today,
							'update_by' => '',
							'update_date' => '0000-00-00 00:00:00',
						));
					}
				}
			}
			echo "Save";
		}
		//----------------------------------------------------------------------update
		else
		{
			$data = array(
				'schedule_save_date' => $entry_date,
				'customer_id' => $customer,
				'customer_po' => $po_no,
				'actual_month' => $actual_month,
				'customer_po_date' => $po_date,
				'type_of_bill' => $type_of_bill,
				'discount_offer' => $discount_offer,
				'remarks' => $comment,
				'priority' => $header_priority,
				'total_amt' => round($grand_amt, 2),
				'sch_edit' => '1',
				'supply' => $supply,
				'update_by' => $user_email,
				'update_date' => $today,
			);
			$this->Mymodel->update('customer_schedule', $data, array('schedule_id' => $id));

			$kept_det_ids = array();
			for ($i = 0; $i < $no_of_row; $i++) {
				$pid = isset($goods[$i]) ? intval($goods[$i]) : 0;
				$oqty = isset($order[$i]) ? floatval($order[$i]) : 0;
				if ($pid > 0 && $oqty > 0) {
					$fromdate1 = !empty($fromdate[$i]) ? $this->Base->change_date_ymd($fromdate[$i]) : $po_date;
					$todate1 = !empty($todate[$i]) ? $this->Base->change_date_ymd($todate[$i]) : date('Y-m-d', strtotime('+10 days'));
					$r_rate = isset($rate[$i]) ? floatval($rate[$i]) : 0;
					$r_amt = (isset($cost[$i]) && floatval($cost[$i]) > 0) ? floatval($cost[$i]) : round($oqty * $r_rate, 2);
					$r_grade = isset($grade[$i]) ? trim($grade[$i]) : '';
					if ($r_grade === '' || $r_grade === '0') {
						$r_grade = (string)$this->Storemodel->resolve_grade_id_from_product($pid, '');
					}
					$r_pack = !empty($oil[$i]) ? trim($oil[$i]) : 'Wooden Reel';
					$r_prio = !empty($row_priority[$i]) ? trim($row_priority[$i]) : $header_priority;
					$det_id = isset($details_id[$i]) ? intval($details_id[$i]) : 0;

					if ($det_id > 0) {
						$kept_det_ids[] = $det_id;
						$out = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($det_id);
						$sent = (!empty($out[0]['send_qty'])) ? floatval($out[0]['send_qty']) : 0.0;
						$stage = ($sent >= $oqty) ? '1' : '0';

						$this->Mymodel->update('customer_schedule_details', array(
							'customer_id' => $customer,
							'product_id' => $pid,
							'rate' => $r_rate,
							'product_grade' => $r_grade,
							'forecast_qty' => isset($forecast[$i]) ? $forecast[$i] : '',
							'order_qty' => $oqty,
							'order_mtr' => isset($order_mtr[$i]) ? floatval($order_mtr[$i]) : 0,
							'unit' => !empty($unit[$i]) ? trim($unit[$i]) : 'Kgs',
							'amt' => $r_amt,
							'from_date' => $fromdate1,
							'to_date' => $todate1,
							'oil' => $r_pack,
							'packing_type' => $r_pack,
							'priority' => $r_prio,
							'proremarks' => isset($proremarks[$i]) ? trim($proremarks[$i]) : '',
							'stage' => $stage,
							'update_by' => $user_email,
							'update_date' => $today,
						), array('details_id' => $det_id));
					} else {
						$ins_det_id = $this->Mymodel->insertdata_withid('customer_schedule_details', array(
							'schedule_id' => $id,
							'customer_id' => $customer,
							'product_id' => $pid,
							'rate' => $r_rate,
							'product_grade' => $r_grade,
							'forecast_qty' => isset($forecast[$i]) ? $forecast[$i] : '',
							'order_qty' => $oqty,
							'order_mtr' => isset($order_mtr[$i]) ? floatval($order_mtr[$i]) : 0,
							'unit' => !empty($unit[$i]) ? trim($unit[$i]) : 'Kgs',
							'amt' => $r_amt,
							'from_date' => $fromdate1,
							'to_date' => $todate1,
							'send_qty' => '0',
							'send_amt' => '0',
							'oil' => $r_pack,
							'packing_type' => $r_pack,
							'priority' => $r_prio,
							'proremarks' => isset($proremarks[$i]) ? trim($proremarks[$i]) : '',
							'plan_remarks' => '',
							'stage' => '0',
							'save_by' => $user_email,
							'save_date' => $today,
							'update_by' => '',
							'update_date' => '0000-00-00 00:00:00',
						));
						if (intval($ins_det_id) > 0) {
							$kept_det_ids[] = intval($ins_det_id);
						}
					}
				}
			}

			// Delete any undispatched line items removed by user during edit
			if (!empty($kept_det_ids)) {
				$in_list = implode(',', array_unique(array_map('intval', $kept_det_ids)));
				if ($this->db->table_exists('plan_order_map')) {
					$this->db->query("
						DELETE FROM plan_order_map
						WHERE schedule_details_id IN (
							SELECT details_id FROM customer_schedule_details
							WHERE schedule_id = ? AND details_id NOT IN ($in_list)
							  AND CAST(COALESCE(NULLIF(send_qty,''),'0') AS DECIMAL(12,2)) <= 0
						)
					", array($id));
				}
				$this->db->query("
					DELETE FROM customer_schedule_details
					WHERE schedule_id = ? AND details_id NOT IN ($in_list)
					  AND CAST(COALESCE(NULLIF(send_qty,''),'0') AS DECIMAL(12,2)) <= 0
				", array($id));
			}
			echo "Update";
		}
	}//function close















	//-----------------------------------------------------------------DISPATCH
	// AJAX: Customer profile for Dispatch auto-fill (Place of Supply, Transporter, Payment Terms, Intra/Inter-State GST)
	public function get_customer_dispatch_profile()
	{
		header('Content-Type: application/json');
		$cid = intval($this->input->post('customer_id'));
		if ($cid <= 0) {
			echo json_encode(array('status' => 'error'));
			return;
		}
		$c = $this->db->get_where('customer', array('id' => $cid))->row_array();
		if (empty($c)) {
			echo json_encode(array('status' => 'error'));
			return;
		}
		$company_id = intval($this->session->userdata('company_id'));
		$comp = ($company_id > 0) ? $this->db->get_where('company', array('company_id' => $company_id))->row_array() : array();
		if (empty($comp)) {
			$comp = $this->db->get_where('company', array('prime_company' => 1))->row_array();
		}
		$comp_state = !empty($comp['state']) ? strtolower(trim($comp['state'])) : 'rajasthan';
		$comp_gst_code = !empty($comp['gstno']) ? substr(trim($comp['gstno']), 0, 2) : (!empty($comp['state_code']) ? trim($comp['state_code']) : '08');

		$cust_state = !empty($c['state']) ? strtolower(trim($c['state'])) : '';
		$cust_gst_code = !empty($c['gst_no']) ? substr(trim($c['gst_no']), 0, 2) : '';
		$is_intra = (($cust_state !== '' && $cust_state === $comp_state) || ($cust_gst_code !== '' && $cust_gst_code === $comp_gst_code));

		$tcs_per = (!empty($c['is_tcs']) && intval($c['is_tcs']) === 1) ? $this->Company->dispatch_entry_charge_apply_tcs_val() : 0;
		$place = trim((!empty($c['city']) ? $c['city'] : '') . (!empty($c['state']) ? ((!empty($c['city']) ? ', ' : '') . $c['state']) : ''));

		echo json_encode(array(
			'status' => 'success',
			'name' => isset($c['name']) ? $c['name'] : '',
			'gst_no' => isset($c['gst_no']) ? $c['gst_no'] : '',
			'state' => isset($c['state']) ? $c['state'] : '',
			'city' => isset($c['city']) ? $c['city'] : '',
			'place_of_supply' => $place,
			'transporter_name' => isset($c['transporter_name']) ? $c['transporter_name'] : '',
			'payment_terms' => isset($c['payment_terms']) ? $c['payment_terms'] : '',
			'telphone' => isset($c['telphone']) ? $c['telphone'] : '',
			'is_intra_state' => $is_intra ? 1 : 0,
			'tcs_per' => $tcs_per
		));
	}

	// AJAX: Customer-filtered Smart Dispatch Queue (Urgent -> Due Date -> FIFO) for multi-checkbox pick
	public function get_customer_dispatch_queue()
	{
		header('Content-Type: application/json');
		$cid = intval($this->input->post('customer_id') ?: $this->input->get('customer_id'));
		if ($cid <= 0) {
			echo json_encode(array('status' => 'success', 'queue' => array()));
			return;
		}
		$sql = "
			SELECT
				d.details_id,
				d.schedule_id,
				s.customer_po,
				s.customer_po_date,
				d.product_id,
				COALESCE(p.name, CONCAT('Product #', d.product_id)) AS product_name,
				CAST(COALESCE(NULLIF(d.product_grade,''),'0') AS UNSIGNED) AS grade_id,
				COALESCE(g.name, '') AS grade_name,
				COALESCE(NULLIF(d.priority,''), NULLIF(s.priority,''), 'Normal') AS priority,
				d.to_date AS due_date,
				CAST(COALESCE(NULLIF(d.order_qty,''),'0') AS DECIMAL(12,2)) AS order_qty,
				CAST(COALESCE(NULLIF(d.send_qty,''),'0') AS DECIMAL(12,2)) AS send_qty,
				GREATEST(0, CAST(COALESCE(NULLIF(d.order_qty,''),'0') AS DECIMAL(12,2)) - CAST(COALESCE(NULLIF(d.send_qty,''),'0') AS DECIMAL(12,2))) AS balance_qty,
				CAST(COALESCE(NULLIF(d.rate,''),'0') AS DECIMAL(12,2)) AS rate,
				COALESCE(NULLIF(d.packing_type,''), NULLIF(d.oil,''), 'Wooden Reel') AS packing_type
			FROM customer_schedule_details d
			INNER JOIN customer_schedule s ON s.schedule_id = d.schedule_id
			LEFT JOIN product p ON p.product_id = d.product_id
			LEFT JOIN product_grade g ON g.id = CAST(COALESCE(NULLIF(d.product_grade,''),'0') AS UNSIGNED)
			WHERE s.customer_id = ?
			  AND s.status = 'Active'
			  AND d.stage = '0'
			  AND CAST(COALESCE(NULLIF(d.order_qty,''),'0') AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(d.send_qty,''),'0') AS DECIMAL(12,2))
			ORDER BY
				FIELD(COALESCE(NULLIF(d.priority,''), NULLIF(s.priority,''), 'Normal'), 'Urgent', 'High', 'Normal', 'Low'),
				CASE WHEN d.to_date IS NULL OR d.to_date = '0000-00-00' THEN '9999-12-31' ELSE d.to_date END ASC,
				s.customer_po_date ASC,
				d.details_id ASC
		";
		$rows = $this->db->query($sql, array($cid))->result_array();

		// Preload FG stock per (product_id, grade_id)
		$fg_rows = $this->db->query("SELECT product_id, grade_id, COALESCE(SUM(weight),0) AS fg FROM stock WHERE stock_dept = 'FG' GROUP BY product_id, grade_id")->result_array();
		$fg_map = array();
		foreach ($fg_rows as $fr) {
			$fg_map[intval($fr['product_id']) . '_' . intval($fr['grade_id'])] = round(floatval($fr['fg']), 2);
		}

		$today = date('Y-m-d');
		foreach ($rows as &$r) {
			$key = intval($r['product_id']) . '_' . intval($r['grade_id']);
			$r['fg_stock'] = isset($fg_map[$key]) ? $fg_map[$key] : 0;
			$r['due_date_fmt'] = (!empty($r['due_date']) && $r['due_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($r['due_date'])) : '-';
			$r['is_overdue'] = (!empty($r['due_date']) && $r['due_date'] !== '0000-00-00' && $r['due_date'] < $today) ? 1 : 0;
			$r['po_date_fmt'] = (!empty($r['customer_po_date']) && $r['customer_po_date'] !== '0000-00-00') ? date('d-m-Y', strtotime($r['customer_po_date'])) : '';
		}
		unset($r);

		echo json_encode(array('status' => 'success', 'queue' => $rows));
	}

	//new add_dispatch
	public function add_dispatch()
	{
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$company_id = intval($this->session->userdata('company_id'));
		if ($company_id <= 0) $company_id = 1;
		$result['transports'] = $this->db
			->where('status', 'Active')
			->where('(company_id = ' . $company_id . ' OR company_id = 0)', null, false)
			->order_by('transporter_name', 'ASC')
			->get('transport_master')
			->result_array();
		$this->load->model('Plantopsmodel');
		$result['reels_master'] = $this->Plantopsmodel->get_reels();
		$result['linked_reel'] = array();
		$result['next_invoice_no'] = $this->Dispatchmodel->get_next_bill_no(date('Y-m-d'));
		$fg_wt_gm_map = array();
		if ($this->db->table_exists('product_design')) {
			$drows = $this->db->query("
				SELECT fg_product_id, calc_wt_per_mtr_gm
				FROM product_design
				WHERE (company_id = ? OR COALESCE(company_id, 0) = 0)
				  AND status = 'Active' AND fg_product_id > 0 AND calc_wt_per_mtr_gm > 0
				ORDER BY stage_no DESC, id DESC
			", array($company_id))->result_array();
			foreach ($drows as $dr) {
				$fpid = intval($dr['fg_product_id']);
				if (!isset($fg_wt_gm_map[$fpid])) $fg_wt_gm_map[$fpid] = floatval($dr['calc_wt_per_mtr_gm']);
			}
		}
		$result['fg_wt_gm_map'] = $fg_wt_gm_map;
		$this->load->model('Salesmodel');
		$result['fg_cost_map'] = $this->Salesmodel->get_fg_margin_guard_map($company_id);

		if(strlen($this->uri->segment(3))>0)
		{
			$id = intval($this->uri->segment(3));
			$result['res2'] = $this->Dispatchmodel->get_customer_dispatch_data_with_id($id);
			$result['res3'] = $this->Dispatchmodel->get_customer_dispatch_details_data_with_id($id);
			if (!empty($result['res2'])) {
				$dno_ref = (string)($result['res2'][0]['dispatch_no'] ?? '');
				$lr = $this->db->query("SELECT * FROM erp_reel_movements WHERE company_id = ? AND move_type = 'Issue to Customer' AND (remarks LIKE ? OR ref_invoice_no = ?) ORDER BY id DESC LIMIT 1", array($company_id, '%Dispatch #' . $id . '%', $dno_ref))->row_array();
				if (!empty($lr)) $result['linked_reel'] = $lr;
			}
		}
		$this->load->view('dispatch/dispatch/entry',$result);
	}//function close

	private function sync_dispatch_reels($dispatch_id, $dispatch_no, $customer_id, $entry_date, $reel_id, $reel_qty, $due_date = '')
	{
		$this->load->model('Erpmodulesmodel');
		$this->Erpmodulesmodel->ensure_all_tables();
		$cid = intval($this->session->userdata('company_id')) ?: 1;
		$tag = 'Dispatch #' . intval($dispatch_id);

		// 1. Revert any previously auto-linked reel issue for this dispatch (safe for edits & cancellations)
		$prev_rows = $this->db->query("SELECT * FROM erp_reel_movements WHERE company_id = ? AND move_type = 'Issue to Customer' AND remarks LIKE ?", array($cid, '%' . $tag . '%'))->result_array();
		foreach ($prev_rows as $pr) {
			$old_rid = intval($pr['reel_id']);
			$old_q   = intval($pr['qty']);
			if ($old_rid > 0 && $old_q > 0) {
				$this->db->query("UPDATE erp_reel_master SET in_plant_qty = in_plant_qty + ?, with_customer_qty = GREATEST(0, with_customer_qty - ?) WHERE id = ?", array($old_q, $old_q, $old_rid));
			}
			$this->db->delete('erp_reel_movements', array('id' => intval($pr['id'])));
		}

		// 2. Record new reel issue if reel_id & reel_qty provided
		$reel_id = intval($reel_id);
		$reel_qty = intval($reel_qty);
		if ($reel_id <= 0 || $reel_qty <= 0) return;

		$reel = $this->db->get_where('erp_reel_master', array('id' => $reel_id, 'company_id' => $cid))->row_array();
		if (empty($reel)) return;

		$cust = $this->db->select('name')->get_where('customer', array('id' => intval($customer_id)))->row_array();
		$cust_name = $cust['name'] ?? ('Customer #' . intval($customer_id));

		$this->db->query("UPDATE erp_reel_master SET in_plant_qty = GREATEST(0, in_plant_qty - ?), with_customer_qty = with_customer_qty + ? WHERE id = ?", array($reel_qty, $reel_qty, $reel_id));
		$this->db->insert('erp_reel_movements', array(
			'company_id'      => $cid,
			'move_date'       => $entry_date ?: date('Y-m-d'),
			'move_type'       => 'Issue to Customer',
			'reel_id'         => $reel_id,
			'customer_id'     => intval($customer_id),
			'customer_name'   => $cust_name,
			'ref_invoice_no'  => (string)$dispatch_no,
			'qty'             => $reel_qty,
			'due_return_date' => ($due_date !== '') ? $due_date : date('Y-m-d', strtotime(($entry_date ?: date('Y-m-d')) . ' +30 days')),
			'deposit_amount'  => floatval($reel['deposit_value']) * $reel_qty,
			'remarks'         => 'Auto-linked from ' . $tag,
			'created_by'      => (string)($this->session->userdata('login_username') ?: 'Dispatch'),
		));
		$this->Erpmodulesmodel->log_audit('Reels', 'DISPATCH_ISSUE', (string)$dispatch_no, "Issued $reel_qty x {$reel['reel_name']} to $cust_name ($tag)");
	}

	// AJAX: Get QC-tested available spools for an order item (Product + Grade) sorted ascending,
	// live-compared against Internal & selected Customer External QC Standards (Green / Orange / Red)
	public function get_available_spools()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$sdid = intval($this->input->get_post('schedule_details_id'));
		$customer_id = intval($this->input->get_post('customer_id'));
		$dispatch_id = intval($this->input->get_post('dispatch_id'));

		if ($sdid <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select a Pending Customer Order Item first.'));
			return;
		}
		$sch = $this->db->query("
			SELECT SD.product_id, CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED) AS grade_id,
			       COALESCE(P.name, CONCAT('Product #', SD.product_id)) AS product_name,
			       COALESCE(G.name, '') AS grade_name,
			       P.size AS product_size
			FROM customer_schedule_details SD
			LEFT JOIN product P ON P.product_id = SD.product_id
			LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
			WHERE SD.details_id = ?
			LIMIT 1
		", array($sdid))->row_array();

		if (empty($sch)) {
			echo json_encode(array('status' => 'error', 'message' => 'Order item details not found.'));
			return;
		}
		$pid = intval($sch['product_id']);
		$gid = intval($sch['grade_id']);

		$cust_name = '';
		if ($customer_id > 0) {
			$crow = $this->db->select('name')->get_where('customer', array('id' => $customer_id))->row_array();
			if (!empty($crow)) $cust_name = $crow['name'];
		}

		// Extract construction hint from product name e.g. (1x19)
		$cons_hint = '';
		if (preg_match('/\(([^)]+)\)/', (string)$sch['product_name'], $m)) {
			$cons_hint = str_replace(array(' ', '*'), array('', 'x'), $m[1]);
		}

		// Fetch Internal + External Customer Spec for this Product + Grade
		$spec_pack = $this->Qcmodel->lookup_spec_for_qc($pid, $gid, $cons_hint, floatval($sch['product_size']));
		$int_spec = $spec_pack['internal'];
		$ext_spec = null;
		if ($customer_id > 0 && !empty($spec_pack['customers'])) {
			foreach ($spec_pack['customers'] as $cs) {
				if (intval($cs['customer_id']) === $customer_id) { $ext_spec = $cs; break; }
			}
		}

		// Fetch all undispatched spools (dispatch_id = 0) OR spools already attached to THIS dispatch (for Edit mode)
		$rows = $this->db->query("
			SELECT T.id, T.qc_log_test_id, T.coil_no, T.coil_weight, T.length_mtr, T.no_of_joints,
			       T.finish_size, T.lay_length, T.breaking_load_kn, T.breaking_load, T.uts, T.elongation_pct, T.zinc_coating,
			       T.surface_check, T.qc_decision, T.nc_reason, T.dispatch_id, T.dispatch_details_id,
			       L.qc_batch_no, L.entry_date, L.shift, L.construction,
			       COALESCE(M.name, CONCAT('M/C #', L.mc_no)) AS mc_name
			FROM qc_test1 T
			INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
			LEFT JOIN machine_list M ON M.mc_id = L.mc_no
			WHERE L.status = 'Active'
			  AND L.product_id = ?
			  AND (? <= 0 OR L.product_grade = ?)
			  AND (T.dispatch_id = 0 OR (? > 0 AND T.dispatch_id = ?))
		", array($pid, $gid, $gid, $dispatch_id, $dispatch_id))->result_array();

		// Natural ascending sort by Spool No. (so 2 < 12 < 24 < 58 and SP-01 < SP-02 < SP-10)
		usort($rows, function($a, $b) {
			$cmp = strnatcasecmp((string)$a['coil_no'], (string)$b['coil_no']);
			return ($cmp !== 0) ? $cmp : (intval($a['id']) - intval($b['id']));
		});

		$spools = array();
		foreach ($rows as $r) {
			$int_ev = $this->Qcmodel->evaluate_coil_against_spec($r, $int_spec);
			$ext_ev = $this->Qcmodel->evaluate_coil_against_spec($r, $ext_spec);

			$dec = $r['qc_decision'] ?: 'Pass';
			$notes = array();
			if (!empty($int_ev['reasons'])) $notes[] = 'Int: ' . implode(', ', $int_ev['reasons']);
			if (!empty($ext_ev['reasons'])) $notes[] = ($cust_name ?: 'Cust') . ': ' . implode(', ', $ext_ev['reasons']);
			if (!empty($r['nc_reason'])) $notes[] = $r['nc_reason'];

			// Red / Orange / Green determination for this customer
			if ($dec === 'Fail' || $int_ev['status'] === 'Fail') {
				$color = 'red';
				$color_label = 'FAIL / Hold';
			} elseif ($ext_ev['status'] === 'Fail') {
				$color = 'orange';
				$color_label = 'Below ' . ($cust_name ?: 'Cust') . ' Spec';
			} elseif ($dec === 'Deviation') {
				$color = 'orange';
				$color_label = 'Deviation';
			} else {
				$color = 'green';
				$color_label = !empty($ext_spec) ? ($cust_name . ' Spec OK') : 'Internal Spec OK';
			}

			$spools[] = array(
				'id'               => intval($r['id']),
				'coil_no'          => (string)$r['coil_no'],
				'coil_weight'      => round(floatval($r['coil_weight']), 2),
				'length_mtr'       => round(floatval($r['length_mtr']), 1),
				'no_of_joints'     => intval($r['no_of_joints']),
				'finish_size'      => number_format(floatval($r['finish_size']), 3, '.', ''),
				'lay_length'       => round(floatval($r['lay_length']), 1),
				'breaking_load_kn' => number_format(floatval($r['breaking_load_kn']), 3, '.', ''),
				'breaking_load'    => number_format(floatval($r['breaking_load']), 1, '.', ''),
				'uts'              => round(floatval($r['uts']), 1),
				'zinc_coating'     => round(floatval($r['zinc_coating']), 1),
				'surface_check'    => $r['surface_check'] ?: 'OK',
				'qc_decision'      => $dec,
				'qc_batch_no'      => $r['qc_batch_no'],
				'entry_date'       => !empty($r['entry_date']) ? date('d M Y', strtotime($r['entry_date'])) : '-',
				'mc_name'          => $r['mc_name'],
				'dispatch_id'      => intval($r['dispatch_id']),
				'int_status'       => $int_ev['status'],
				'ext_status'       => $ext_ev['status'],
				'color'            => $color,
				'color_label'      => $color_label,
				'compare_notes'    => implode(' | ', array_unique($notes)),
			);
		}

		echo json_encode(array(
			'status'        => 'success',
			'product_id'    => $pid,
			'grade_id'      => $gid,
			'product_name'  => $sch['product_name'],
			'grade_name'    => $sch['grade_name'],
			'customer_name' => $cust_name,
			'int_spec'      => $int_spec,
			'ext_spec'      => $ext_spec,
			'spools'        => $spools,
		));
	}

	// Helper: Release previous spools of a dispatch and lock newly selected spools in qc_test1
	private function sync_dispatched_spools($dispatch_id, $entry_date, $row_spool_map = array())
	{
		$dispatch_id = intval($dispatch_id);
		if ($dispatch_id <= 0) return;

		// 1. Release all spools previously tagged to this dispatch (safe for Edit & Cancel)
		$this->db->where('dispatch_id', $dispatch_id)->update('qc_test1', array(
			'dispatch_id'         => 0,
			'dispatch_details_id' => 0,
			'dispatched_date'     => NULL,
		));

		// 2. Lock newly selected spools (only if free or belonged to this dispatch)
		foreach ($row_spool_map as $dd_id => $id_csv) {
			$dd_id = intval($dd_id);
			$parts = array_filter(array_map('intval', explode(',', (string)$id_csv)));
			if ($dd_id > 0 && !empty($parts)) {
				$this->db->where_in('id', $parts)
					->where('dispatch_id', 0)
					->update('qc_test1', array(
						'dispatch_id'         => $dispatch_id,
						'dispatch_details_id' => $dd_id,
						'dispatched_date'     => $entry_date,
					));
			}
		}
	}







	//dispatch/dispatch->dispatch_list group by customer
	public function dispatch_list4()
	{
		if(isset($_REQUEST['search1']))
		{
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
			}
			else
			{
				$search_date1= date('Y-m-01');
				$search_date2= date('Y-m-t');
			}
			$result['search_date1'] = $search_date1;
			$result['search_date2'] = $search_date2;
			$result['res2'] = $this->Base->get_all_grade_sale_type1();
			$this->load->view('dispatch/dispatch/show_table4',$result);
		}
		else
		{
			$search_date1= date('Y-m-01');
			$search_date2= date('Y-m-t');
			$result['search_date1'] = $search_date1;
			$result['search_date2'] = $search_date2;
			$result['res2'] = $this->Base->get_all_grade_sale_type1();
			$this->load->view('dispatch/dispatch/show4',$result);
		}
	}//function close






	//dispatch/dispatch->dispatch_list group by customer
	public function dispatch_list3()
	{
		if(isset($_REQUEST['search1']))
		{
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
			}
			else
			{
				$search_date1= date('Y-m-01');
				$search_date2= date('Y-m-t');
			}
			$result['search_date1'] = $search_date1;
			$result['search_date2'] = $search_date2;
			$result['state_wise'] = $this->Dispatchmodel->state_wise_sales_schedule($search_date1,$search_date2);
			$result['com_type_wise'] = $this->Dispatchmodel->company_type_wise_sales_schedule($search_date1,$search_date2);
			$result['person_wise'] = $this->Dispatchmodel->sales_person_wise_sales_from_schedule($search_date1,$search_date2);
			$result['product_wise'] = $this->Dispatchmodel->product_wise_sales_from_schedule($search_date1,$search_date2);
			$result['all_customers_wise'] = $this->Dispatchmodel->all_customers_sales_from_schedule($search_date1,$search_date2);
			$result['customer_wise1'] = $this->Dispatchmodel->customer_wise_sales_from_schedule($search_date1,$search_date2,'Manufacturer');
			$result['customer_wise2'] = $this->Dispatchmodel->customer_wise_sales_from_schedule($search_date1,$search_date2,'Trader');
			$result['grade_wise'] = $this->Dispatchmodel->grade_wise_sales_from_schedule($search_date1,$search_date2);
			$result['product_grade_wise'] = $this->Dispatchmodel->product_grade_wise_sales_from_schedule($search_date1,$search_date2);
			$result['grade_product_wise'] = $this->Dispatchmodel->grade_product_wise_sales_from_schedule($search_date1,$search_date2);
			$result['sscp_wise'] = $this->Dispatchmodel->sscp_wise_sales_from_schedule($search_date1,$search_date2);
			$this->load->view('dispatch/dispatch/show_table3',$result);
		}
		else
		{
			$search_date1= date('Y-m-01');
			$search_date2= date('Y-m-t');
			$result['res2']['search_date1'] = $search_date1;
			$result['res2']['search_date2'] = $search_date2;
			$result['res2']['state_wise'] = $this->Dispatchmodel->state_wise_sales_schedule($search_date1,$search_date2);
			$result['res2']['com_type_wise'] = $this->Dispatchmodel->company_type_wise_sales_schedule($search_date1,$search_date2);
			$result['res2']['person_wise'] = $this->Dispatchmodel->sales_person_wise_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['product_wise'] = $this->Dispatchmodel->product_wise_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['all_customers_wise'] = $this->Dispatchmodel->all_customers_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['customer_wise1'] = $this->Dispatchmodel->customer_wise_sales_from_schedule($search_date1,$search_date2,'Manufacturer');
			$result['res2']['customer_wise2'] = $this->Dispatchmodel->customer_wise_sales_from_schedule($search_date1,$search_date2,'Trader');
			$result['res2']['grade_wise'] = $this->Dispatchmodel->grade_wise_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['product_grade_wise'] = $this->Dispatchmodel->product_grade_wise_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['grade_product_wise'] = $this->Dispatchmodel->grade_product_wise_sales_from_schedule($search_date1,$search_date2);
			$result['res2']['sscp_wise'] = $this->Dispatchmodel->sscp_wise_sales_from_schedule($search_date1,$search_date2);
			$this->load->view('dispatch/dispatch/show3',$result);
		}
	}//function close











	//dispatch/dispatch->dispatch_list group by customer
	public function dispatch_list2()
	{
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['grade'] = $this->Base->get_all_grade();
		if(isset($_REQUEST['search1']))
		{
			$where = ""; 
			//if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  B.dispatch_no='$grade'   ";}
			if(!empty($_REQUEST['customer'])){$customer=$_REQUEST['customer'];$where.=" and  A.customer_id ='$customer'   ";}
			if(!empty($_REQUEST['product'])){$product=$_REQUEST['product'];$where.=" and  B.product_id ='$product'   ";}else{$product='';}
			
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" and  A.type_of_bill='Tax Invoice' and A.is_it_cancel=0  GROUP BY A.customer_id,B.product_id ORDER by C.name  ";
			$result['product1'] = $product;
			$result['customer_hide'] = "No";
			$result['res2'] = $this->Dispatchmodel->dispatch_serach_group_customer_query($where);
			$this->load->view('dispatch/dispatch/show_table2',$result);
		}
		else
		{
			$search_date1= date('Y-m-01');
			$search_date2= date('Y-m-t');
			$result['customer_hide'] = "Yes";
			$where = " and A.entry_date between '$search_date1' and '$search_date2'  and  A.type_of_bill='Tax Invoice' and A.is_it_cancel=0  GROUP BY B.product_id  ORDER by P.name    ";
			$result['res2'] = $this->Dispatchmodel->dispatch_serach_group_customer_query($where);
			$this->load->view('dispatch/dispatch/show2',$result);
		}
	}//function close


	// Helper: preload dispatch_details with product, grade, schedule PO/rate for a list of dispatch rows
	private function build_dispatch_details_map($dispatches, $filter_product_id = 0)
	{
		$map = array();
		if (empty($dispatches)) return $map;
		$ids = array();
		foreach ($dispatches as $d) {
			$ids[] = intval($d['dispatch_id']);
		}
		$ids_str = implode(',', array_unique($ids));
		$prod_sql = ($filter_product_id > 0) ? (' AND D.product_id = ' . intval($filter_product_id)) : '';
		$rows = $this->db->query("
			SELECT D.*,
			       COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
			       COALESCE(G.name, '') AS grade_name,
			       COALESCE(S.customer_po, '') AS customer_po,
			       COALESCE(SD.rate, '') AS sch_rate
			FROM dispatch_details D
			LEFT JOIN product P ON P.product_id = D.product_id
			LEFT JOIN customer_schedule_details SD ON SD.details_id = D.customer_schedule_details_id
			LEFT JOIN customer_schedule S ON S.schedule_id = D.customer_schedule_id
			LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
			WHERE D.dispatch_id IN ($ids_str) $prod_sql
			ORDER BY D.dispatch_details_id ASC
		")->result_array();
		foreach ($rows as $r) {
			$did = intval($r['dispatch_id']);
			if (!isset($map[$did])) $map[$did] = array();
			$map[$did][] = $r;
		}
		return $map;
	}

	//dispatch/dispatch->dispatch_list 
	public function dispatch_list()
	{
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['fg_products'] = $this->db->query("
			SELECT product_id, name, size
			FROM product
			WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods')
			ORDER BY CAST(COALESCE(NULLIF(size,''),'0') AS DECIMAL(10,2)) ASC, name ASC
		")->result_array();

		if (isset($_REQUEST['search1'])) {
			$where = "";
			if (!empty($_REQUEST['no'])) {
				$no = $this->db->escape_like_str(trim($_REQUEST['no']));
				$where .= " AND (A.dispatch_no LIKE '%$no%' OR A.vehicle_no LIKE '%$no%' OR A.transporter_name LIKE '%$no%' OR A.lr_no LIKE '%$no%' OR A.eway_bill_no LIKE '%$no%') ";
			}
			if (!empty($_REQUEST['customer'])) {
				$customer = intval($_REQUEST['customer']);
				$where .= " AND A.customer_id = $customer ";
			}
			$product = !empty($_REQUEST['product']) ? intval($_REQUEST['product']) : 0;
			if ($product > 0) {
				$where .= " AND B.product_id = $product ";
			}
			if (!empty($_REQUEST['type_of_bill']) && $_REQUEST['type_of_bill'] !== 'All') {
				$type_of_bill = $this->db->escape($_REQUEST['type_of_bill']);
				$where .= " AND A.type_of_bill = $type_of_bill ";
			}
			if (isset($_REQUEST['cancel_status']) && $_REQUEST['cancel_status'] !== '' && $_REQUEST['cancel_status'] !== 'All') {
				$cs = trim((string)$_REQUEST['cancel_status']);
				if ($cs === '0' || $cs === '2' && !isset($_REQUEST['v2'])) {
					// backward compat: legacy '2' meant Active/Uncancelled; new '0' = Active, '1' = Cancelled, '2' = Returned
					$where .= ($cs === '0') ? " AND A.is_it_cancel = '0' " : " AND A.is_it_cancel = '0' ";
				} elseif ($cs === '1') {
					$where .= " AND A.is_it_cancel = '1' ";
				} elseif ($cs === 'returned' || ($cs === '2' && isset($_REQUEST['v2']))) {
					$where .= " AND A.is_it_cancel = '2' ";
				}
			}
			if (!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND A.entry_date BETWEEN '$search_date1' AND '$search_date2' ";
			}
			$where .= " GROUP BY A.dispatch_id ORDER BY A.entry_date DESC, CAST(A.dispatch_no AS UNSIGNED) DESC, A.dispatch_id DESC ";
			$result['product1'] = $product;
			$result['res2'] = $this->Dispatchmodel->dispatch_serach_query($where);
			$result['details_map'] = $this->build_dispatch_details_map($result['res2'], $product);
			$this->load->model('Salesreturnmodel');
			$dids_ret = array();
			foreach ($result['res2'] as $rr) $dids_ret[] = intval($rr['dispatch_id']);
			$result['return_map'] = $this->Salesreturnmodel->get_dispatch_return_summary_map($dids_ret);
			$result['mail_log_map'] = $this->_build_dispatch_mail_log_map($result['res2']);
			$this->load->view('dispatch/dispatch/show_table', $result);
		} else {
			// Default initial view: This Month so recent dispatches are visible immediately
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			$where = " AND A.entry_date BETWEEN '$search_date1' AND '$search_date2' GROUP BY A.dispatch_id ORDER BY A.entry_date DESC, CAST(A.dispatch_no AS UNSIGNED) DESC, A.dispatch_id DESC ";
			$result['product1'] = 0;
			$result['res2'] = $this->Dispatchmodel->dispatch_serach_query($where);
			$result['details_map'] = $this->build_dispatch_details_map($result['res2'], 0);
			$this->load->model('Salesreturnmodel');
			$dids_ret = array();
			foreach ($result['res2'] as $rr) $dids_ret[] = intval($rr['dispatch_id']);
			$result['return_map'] = $this->Salesreturnmodel->get_dispatch_return_summary_map($dids_ret);
			$result['mail_log_map'] = $this->_build_dispatch_mail_log_map($result['res2']);
			$this->load->view('dispatch/dispatch/show', $result);
		}
	}//function close

	private function _build_dispatch_mail_log_map($rows)
	{
		$map = array();
		if (empty($rows) || !$this->db->table_exists('erp_email_log')) {
			return $map;
		}
		$refs = array();
		foreach ($rows as $r) {
			$did = intval($r['dispatch_id'] ?? 0);
			$dno = trim((string)($r['dispatch_no'] ?? ''));
			if ($did > 0) $refs['INV#' . $did] = $did;
			if ($dno !== '') $refs[$dno] = $did;
		}
		if (empty($refs)) return $map;
		$esc = array();
		foreach (array_keys($refs) as $rk) {
			$esc[] = "'" . $this->db->escape_str($rk) . "'";
		}
		$logs = $this->db->query("
			SELECT ref_no, MAX(sent_at) AS last_sent_at, COUNT(*) AS sent_cnt
			FROM erp_email_log
			WHERE module_key = 'send_dispatch_invoice' AND status = 'Sent' AND ref_no IN (" . implode(',', $esc) . ")
			GROUP BY ref_no
		")->result_array();
		foreach ($logs as $lg) {
			$rk = (string)$lg['ref_no'];
			if (isset($refs[$rk])) {
				$did = $refs[$rk];
				if (!isset($map[$did]) || $lg['last_sent_at'] > $map[$did]['last_sent_at']) {
					$map[$did] = array(
						'last_sent_at' => $lg['last_sent_at'],
						'sent_cnt'     => intval($lg['sent_cnt']),
					);
				}
			}
		}
		return $map;
	}

	/**
	 * Fetch customer details, default subject/message, enabled email modules & preview URL for Dispatch Email Modal.
	 */
	public function get_dispatch_send_email_data($dispatch_id = 0)
	{
		header('Content-Type: application/json; charset=utf-8');
		$did = intval($dispatch_id ?: $this->input->post('dispatch_id'));
		if ($did <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid Dispatch ID.'));
			return;
		}
		$disp_rows = $this->Dispatchmodel->get_customer_dispatch_data_with_id($did);
		if (empty($disp_rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'Dispatch Invoice not found.'));
			return;
		}
		$inv = $disp_rows[0];
		$cid = intval($inv['customer_id']);
		$cust_rows = ($cid > 0) ? $this->Customermodel->get_customer_with_id($cid) : array();
		$cust = !empty($cust_rows[0]) ? $cust_rows[0] : array();

		$this->load->model('Erpmailmodel');
		$mail_cfg = $this->Erpmailmodel->get_settings();
		$mods = $mail_cfg['modules'];

		$inv_no = $this->Dispatchmodel->get_next_bill_no_display($did);
		if (trim((string)$inv_no) === '') $inv_no = (string)($inv['dispatch_no'] ?? $did);
		$inv_date = (!empty($inv['entry_date']) && $inv['entry_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($inv['entry_date']) : '-';
		$grand = number_format(floatval($inv['grandtotal2'] ?? ($inv['grandtotal'] ?? 0)), 2);

		$cname  = !empty($cust['name']) ? $cust['name'] : 'Customer';
		$cper   = !empty($cust['con_name1']) ? $cust['con_name1'] : '';
		$cmob   = !empty($cust['con_mob1']) ? $cust['con_mob1'] : (string)($cust['telphone'] ?? '');
		$cemail = !empty($cust['email']) ? $cust['email'] : (string)($cust['con_email1'] ?? '');
		$cgst   = (string)($cust['gst_no'] ?? '');
		$ccity  = trim((string)($cust['city'] ?? '') . (!empty($cust['state']) ? ', ' . $cust['state'] : ''));

		$comp_name = $mail_cfg['company_name'];
		$comp_row = $this->db->select('mob1, email')->from('company')->where('company_id', $mail_cfg['company_id'])->get()->row_array();
		$comp_sig_bits = array();
		if (!empty($comp_row['mob1']))  $comp_sig_bits[] = 'Phone: ' . $comp_row['mob1'];
		if (!empty($comp_row['email'])) $comp_sig_bits[] = 'Email: ' . $comp_row['email'];
		elseif (!empty($mail_cfg['username'])) $comp_sig_bits[] = 'Email: ' . $mail_cfg['username'];

		// Fetch dispatched line items for clear email body summary
		$disp_items = $this->db->query("
			SELECT D.qty, D.unit_name, D.rate, D.total_amt, D.package_no, D.spool_ids,
			       COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
			       COALESCE(G.name, '') AS grade_name,
			       COALESCE(S.customer_po, '') AS customer_po
			FROM dispatch_details D
			LEFT JOIN product P ON P.product_id = D.product_id
			LEFT JOIN customer_schedule_details SD ON SD.details_id = D.customer_schedule_details_id
			LEFT JOIN customer_schedule S ON S.schedule_id = D.customer_schedule_id
			LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
			WHERE D.dispatch_id = ?
			ORDER BY D.dispatch_details_id ASC
		", array($did))->result_array();

		$spool_cnt = 0;
		$sp_ids_chk = array();
		foreach ($disp_items as $di_c) {
			if (!empty($di_c['spool_ids'])) {
				foreach (explode(',', (string)$di_c['spool_ids']) as $sp_x) {
					$sp_i = intval(trim($sp_x));
					if ($sp_i > 0) $sp_ids_chk[$sp_i] = $sp_i;
				}
			}
		}
		if ($this->db->table_exists('qc_test1')) {
			$cond_sp = "dispatch_id = " . $did;
			if (!empty($sp_ids_chk)) $cond_sp .= " OR id IN (" . implode(',', $sp_ids_chk) . ")";
			$sp_q = $this->db->query("SELECT COUNT(*) AS cnt FROM qc_test1 WHERE ({$cond_sp})")->row_array();
			$spool_cnt = intval($sp_q['cnt'] ?? 0);
		}
		$tc_no_lbl = !empty($inv['tc_no']) ? trim((string)$inv['tc_no']) : ('MTC/' . date('Y') . '/' . preg_replace('/[^A-Za-z0-9\-]/', '', (string)$inv_no));

		$default_subject = "Tax Invoice #{$inv_no} (Date: {$inv_date}) & Dispatch Details - {$comp_name}";
		$note_lines = array(
			"Dear Sir,",
			"",
			"Please note that your material has been dispatched against Tax Invoice #{$inv_no} dated {$inv_date} (Bill Total: Rs. {$grand}).",
		);
		$log_bits = array();
		if (!empty($inv['vehicle_no'])) $log_bits[] = "Vehicle: " . strtoupper($inv['vehicle_no']);
		if (!empty($inv['lr_no']))      $log_bits[] = "LR No: " . $inv['lr_no'];
		if (!empty($inv['eway_bill_no'])) $log_bits[] = "E-Way Bill: " . $inv['eway_bill_no'];
		if (!empty($log_bits)) {
			$note_lines[] = "Dispatch Details: " . implode(' | ', $log_bits);
		}
		if (!empty($disp_items)) {
			$note_lines[] = "";
			$note_lines[] = "Dispatched Material Summary:";
			$idx_i = 1;
			foreach ($disp_items as $di) {
				$pname_i = $di['product_name'] . (!empty($di['grade_name']) ? (' (' . $di['grade_name'] . ')') : '');
				$po_i    = !empty($di['customer_po']) ? (" [PO: {$di['customer_po']}]") : '';
				$qty_i   = number_format(floatval($di['qty']), 2) . ' ' . ($di['unit_name'] ?: 'Kg');
				$rate_i  = number_format(floatval($di['rate']), 2);
				$amt_i   = number_format(floatval($di['total_amt']), 2);
				$note_lines[] = "{$idx_i}. {$pname_i}{$po_i} — Qty: {$qty_i} @ Rs. {$rate_i} = Rs. {$amt_i}";
				$idx_i++;
			}
		}
		$note_lines[] = "";
		$note_lines[] = "Complete item breakdown, this month's Order Schedule vs Supply status, and the selected PDF document(s) are included with this email.";
		$note_lines[] = "Kindly confirm safe receipt of material upon delivery.";
		$note_lines[] = "";
		$note_lines[] = "Warm Regards,";
		$note_lines[] = $comp_name;
		if (!empty($comp_sig_bits)) {
			$note_lines[] = implode(' | ', $comp_sig_bits);
		}
		$default_note = implode("\n", $note_lines);

		echo json_encode(array(
			'status'          => 'success',
			'dispatch_id'     => $did,
			'invoice_no'      => $inv_no,
			'invoice_date'    => $inv_date,
			'grandtotal'      => $grand,
			'vehicle_no'      => strtoupper((string)($inv['vehicle_no'] ?? '')),
			'spool_count'     => $spool_cnt,
			'tc_no'           => $tc_no_lbl,
			'customer_name'   => $cname,
			'contact_person'  => $cper,
			'customer_mob'    => $cmob,
			'customer_email'  => trim($cemail),
			'customer_gst'    => $cgst,
			'customer_city'   => $ccity,
			'default_subject' => $default_subject,
			'default_note'    => $default_note,
			'master_enabled'  => (bool)$mail_cfg['enabled'],
			'mod_invoice'     => !empty($mods['send_dispatch_invoice']),
			'mod_schedule'    => !empty($mods['send_schedule_vs_supply']),
			'mod_bobbins'     => !empty($mods['send_bobbin_details']),
			'mod_tc'          => !empty($mods['send_tc']),
			'from_email'      => $mail_cfg['username'],
			'preview_base'    => base_url('index.php/Dispatch/dispatch_email_body_preview/' . $did),
			'print_url'       => base_url('index.php/Welcome/print_dispatch/' . $did . '?copy=4'),
		));
	}

	/**
	 * Renders live HTML preview for Dispatch Email modal based on selected checkboxes.
	 */
	public function dispatch_email_body_preview($dispatch_id = 0)
	{
		$did = intval($dispatch_id);
		$inc_invoice  = isset($_GET['inc_invoice']) ? (intval($_GET['inc_invoice']) === 1) : true;
		$inc_schedule = isset($_GET['inc_schedule']) ? (intval($_GET['inc_schedule']) === 1) : true;
		$inc_packing  = isset($_GET['inc_packing']) ? (intval($_GET['inc_packing']) === 1) : false;
		$inc_bobbins  = isset($_GET['inc_bobbins']) ? (intval($_GET['inc_bobbins']) === 1) : false;
		$inc_tc       = isset($_GET['inc_tc']) ? (intval($_GET['inc_tc']) === 1) : false;

		if (!$inc_invoice && !$inc_schedule && !$inc_packing && !$inc_bobbins && !$inc_tc) {
			echo '<div style="font-family:sans-serif;padding:30px;text-align:center;color:#64748b;">Select at least one section above (Sale Invoice, Schedule vs Supply, Packing List, Bobbin Details, or TC) to preview email body.</div>';
			return;
		}
		$html = $this->Dispatchmodel->render_dispatch_print_html($did, array(
			'email_mode'   => true,
			'intro_note'   => '',
			'inc_invoice'  => $inc_invoice,
			'inc_schedule' => $inc_schedule,
			'inc_packing'  => $inc_packing,
			'inc_bobbins'  => $inc_bobbins,
			'inc_tc'       => $inc_tc,
		));
		if ($html === '') {
			echo '<p style="font-family:sans-serif;padding:20px;color:#dc2626;">Dispatch Invoice not found.</p>';
			return;
		}
		echo $html;
	}

	/**
	 * Sends rich HTML Dispatch Email Body (Item breakdown + Schedule vs Supply table + Attachment details)
	 * with separate in-memory PDF attachments for Invoice, Spools, and TC (zero disk save; Schedule vs Supply stays in body only).
	 */
	public function send_dispatch_email_to_customer()
	{
		header('Content-Type: application/json; charset=utf-8');
		$did          = intval($this->input->post('dispatch_id'));
		$to_email     = trim((string)$this->input->post('to_email'));
		$cc_email     = trim((string)$this->input->post('cc_email'));
		$subject      = trim((string)$this->input->post('subject'));
		$intro_note   = trim((string)$this->input->post('intro_note'));
		$inc_invoice  = intval($this->input->post('inc_invoice')) === 1;
		$inc_schedule = intval($this->input->post('inc_schedule')) === 1;
		$inc_packing  = intval($this->input->post('inc_packing')) === 1;
		$inc_bobbins  = intval($this->input->post('inc_bobbins')) === 1;
		$inc_tc       = intval($this->input->post('inc_tc')) === 1;
		$pdf_json_raw = (string)$this->input->post('pdf_attachments_json');

		if ($did <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid Dispatch ID.'));
			return;
		}
		if (!$inc_invoice && !$inc_schedule && !$inc_packing && !$inc_bobbins && !$inc_tc) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select at least one document section to include in the email.'));
			return;
		}
		$disp_rows = $this->Dispatchmodel->get_customer_dispatch_data_with_id($did);
		if (empty($disp_rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'Dispatch Invoice not found.'));
			return;
		}
		$inv = $disp_rows[0];
		$cid = intval($inv['customer_id']);
		$cust_rows = ($cid > 0) ? $this->Customermodel->get_customer_with_id($cid) : array();
		$cust = !empty($cust_rows[0]) ? $cust_rows[0] : array();
		$inv_no = $this->Dispatchmodel->get_next_bill_no_display($did);
		if (trim((string)$inv_no) === '') $inv_no = (string)($inv['dispatch_no'] ?? $did);
		$inv_date = (!empty($inv['entry_date']) && $inv['entry_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($inv['entry_date']) : '-';

		$this->load->model('Erpmailmodel');
		$cfg = $this->Erpmailmodel->get_settings();
		if (!$cfg['enabled']) {
			echo json_encode(array('status' => 'error', 'message' => 'Master Email is disabled in Settings → Email.'));
			return;
		}
		$mods = $cfg['modules'];
		$any_disp_enabled = !empty($mods['send_dispatch_invoice']) || !empty($mods['send_schedule_vs_supply']) || !empty($mods['send_bobbin_details']) || !empty($mods['send_tc']);
		if (!$any_disp_enabled) {
			echo json_encode(array('status' => 'error', 'message' => 'Please enable Dispatch Sale Invoice / Schedule vs Supply email in Settings → Email first.'));
			return;
		}

		// Decode in-memory PDF attachments (Invoice, Spools, TC — NEVER Schedule vs Supply; ZERO disk save)
		$attachments = array();
		$attached_names = array();
		$need_any_pdf = ($inc_invoice || $inc_packing || $inc_bobbins || $inc_tc);
		if ($need_any_pdf) {
			$pdf_arr = json_decode($pdf_json_raw, true);
			if (!is_array($pdf_arr) || empty($pdf_arr)) {
				echo json_encode(array('status' => 'error', 'message' => 'PDF attachment(s) could not be generated. Please wait for preview to finish loading and click Send again.'));
				return;
			}
			foreach ($pdf_arr as $pa) {
				$fname = preg_replace('/[^A-Za-z0-9._\-]/', '_', (string)($pa['filename'] ?? 'Document.pdf'));
				$b64   = (string)($pa['base64'] ?? '');
				if (strpos($b64, ',') !== false) {
					$b64 = substr($b64, strpos($b64, ',') + 1);
				}
				$bytes = base64_decode($b64, true);
				if ($bytes === false || strlen($bytes) < 500 || substr($bytes, 0, 4) !== '%PDF') {
					echo json_encode(array('status' => 'error', 'message' => "Invalid PDF generated for {$fname}. Please retry."));
					return;
				}
				$attachments[] = array(
					'filename' => $fname,
					'content'  => $bytes,
					'mime'     => 'application/pdf',
				);
				$attached_names[] = $fname;
			}
		}

		// Fetch dispatched line items for the HTML Email Body Table
		$disp_items = $this->db->query("
			SELECT D.*,
			       COALESCE(P.name, CONCAT('Product #', D.product_id)) AS product_name,
			       COALESCE(G.name, '') AS grade_name,
			       COALESCE(S.customer_po, '') AS customer_po
			FROM dispatch_details D
			LEFT JOIN product P ON P.product_id = D.product_id
			LEFT JOIN customer_schedule_details SD ON SD.details_id = D.customer_schedule_details_id
			LEFT JOIN customer_schedule S ON S.schedule_id = D.customer_schedule_id
			LEFT JOIN product_grade G ON G.id = CAST(COALESCE(NULLIF(SD.product_grade,''),'0') AS UNSIGNED)
			WHERE D.dispatch_id = ?
			ORDER BY D.dispatch_details_id ASC
		", array($did))->result_array();

		// Spool summary (for body summary when Bobbin Details PDF is included)
		$sp_cnt = 0; $sp_wt = 0.0; $sp_len = 0.0;
		if ($inc_bobbins && $this->db->table_exists('qc_test1')) {
			$sp_ids = array();
			foreach ($disp_items as $di_s) {
				if (!empty($di_s['spool_ids'])) {
					foreach (explode(',', (string)$di_s['spool_ids']) as $sx) {
						$si = intval(trim($sx));
						if ($si > 0) $sp_ids[$si] = $si;
					}
				}
			}
			$sp_cond = "dispatch_id = {$did}" . (!empty($sp_ids) ? (" OR id IN (" . implode(',', $sp_ids) . ")") : '');
			$sp_row = $this->db->query("SELECT COUNT(*) AS c, COALESCE(SUM(coil_weight),0) AS w, COALESCE(SUM(length_mtr),0) AS l FROM qc_test1 WHERE ({$sp_cond})")->row_array();
			$sp_cnt = intval($sp_row['c'] ?? 0);
			$sp_wt  = floatval($sp_row['w'] ?? 0);
			$sp_len = floatval($sp_row['l'] ?? 0);
		}

		// Build HTML Email Body
		$comp_name = htmlspecialchars($cfg['company_name'], ENT_QUOTES, 'UTF-8');
		$inv_no_e  = htmlspecialchars($inv_no, ENT_QUOTES, 'UTF-8');
		$cust_name_e = htmlspecialchars(!empty($cust['name']) ? $cust['name'] : 'Customer', ENT_QUOTES, 'UTF-8');
		$msg_html  = nl2br(htmlspecialchars($intro_note !== '' ? $intro_note : ("Please find dispatch details for Tax Invoice #{$inv_no}."), ENT_QUOTES, 'UTF-8'));

		$taxable_v = floatval($inv['total'] ?? 0);
		$gst_v     = floatval($inv['cgst_val'] ?? 0) + floatval($inv['sgst_val'] ?? 0) + floatval($inv['igst_val'] ?? 0);
		$grand_v   = floatval($inv['grandtotal2'] ?? ($inv['grandtotal'] ?? 0));
		$tc_no_lbl = !empty($inv['tc_no']) ? trim((string)$inv['tc_no']) : ('MTC/' . date('Y') . '/' . preg_replace('/[^A-Za-z0-9\-]/', '', (string)$inv_no));

		$items_html = '';
		$tot_qty_b = 0.0; $tot_amt_b = 0.0; $sn_b = 1;
		foreach ($disp_items as $di) {
			$q_b = floatval($di['qty'] ?? 0);
			$r_b = floatval($di['rate'] ?? 0);
			$a_b = floatval($di['total_amt'] ?? ($q_b * $r_b));
			$tot_qty_b += $q_b;
			$tot_amt_b += $a_b;
			$pn_b = htmlspecialchars((string)$di['product_name'], ENT_QUOTES, 'UTF-8');
			$gr_b = !empty($di['grade_name']) ? (' <span style="color:#0284c7;font-weight:700;">(' . htmlspecialchars($di['grade_name'], ENT_QUOTES, 'UTF-8') . ')</span>') : '';
			$po_b = htmlspecialchars(!empty($di['customer_po']) ? $di['customer_po'] : '-', ENT_QUOTES, 'UTF-8');
			$un_b = htmlspecialchars(!empty($di['unit_name']) ? $di['unit_name'] : 'Kg', ENT_QUOTES, 'UTF-8');
			$pk_b = intval($di['package_no'] ?? 0);
			$items_html .= '<tr>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;text-align:center;">' . ($sn_b++) . '</td>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;font-weight:700;color:#b45309;">' . $po_b . '</td>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;"><strong>' . $pn_b . '</strong>' . $gr_b . ($pk_b > 0 ? '<div style="font-size:11px;color:#64748b;">Reels/Pkgs: ' . $pk_b . '</div>' : '') . '</td>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;font-weight:700;">' . number_format($q_b, 2) . ' ' . $un_b . '</td>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;">&#8377;' . number_format($r_b, 2) . '</td>'
				. '<td style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;font-weight:700;">&#8377;' . number_format($a_b, 2) . '</td>'
				. '</tr>';
		}

		// Schedule vs Supply HTML block directly in Email Body (NO PDF!)
		$schedule_body_html = '';
		if ($inc_schedule) {
			$sch = $this->Dispatchmodel->get_customer_month_schedule_vs_supply($cid, (string)($inv['entry_date'] ?? ''));
			$svs_rows  = $sch['rows'];
			$svs_month = htmlspecialchars($sch['month_label'] ?: date('F Y'), ENT_QUOTES, 'UTF-8');
			$svs_tot_ord = 0.0; $svs_tot_snd = 0.0; $svs_tot_rem = 0.0;
			$svs_by_po = array();
			foreach ($svs_rows as $sr) {
				$pk = trim((string)($sr['customer_po'] ?? '')) ?: ('SCH-' . intval($sr['schedule_id']));
				if (!isset($svs_by_po[$pk])) {
					$svs_by_po[$pk] = array(
						'po_no'   => $pk,
						'po_date' => (!empty($sr['customer_po_date']) && $sr['customer_po_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($sr['customer_po_date']) : '-',
						'ord' => 0.0, 'snd' => 0.0, 'rem' => 0.0, 'items' => array(),
					);
				}
				$oq = floatval($sr['order_qty']); $sq = floatval($sr['send_qty']); $rq = max(0, round($oq - $sq, 2));
				$svs_by_po[$pk]['ord'] += $oq; $svs_by_po[$pk]['snd'] += $sq; $svs_by_po[$pk]['rem'] += $rq;
				$svs_by_po[$pk]['items'][] = $sr;
				$svs_tot_ord += $oq; $svs_tot_snd += $sq; $svs_tot_rem += $rq;
			}
			$svs_tot_pct = ($svs_tot_ord > 0) ? min(100, round(($svs_tot_snd / $svs_tot_ord) * 100, 1)) : 0;

			$svs_trs = '';
			$sn_sv = 1;
			foreach ($svs_by_po as $pg) {
				$pg_pct = ($pg['ord'] > 0) ? min(100, round(($pg['snd'] / $pg['ord']) * 100, 1)) : 0;
				foreach ($pg['items'] as $sr) {
					$oq = floatval($sr['order_qty']); $sq = floatval($sr['send_qty']); $rq = max(0, round($oq - $sq, 2));
					$ipct = ($oq > 0) ? min(100, round(($sq / $oq) * 100, 1)) : 0;
					$pclr = ($ipct >= 100) ? '#16a34a' : (($ipct >= 50) ? '#d97706' : '#dc2626');
					$due_s = (!empty($sr['to_date']) && $sr['to_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($sr['to_date']) : '-';
					$svs_trs .= '<tr>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:center;">' . ($sn_sv++) . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;"><strong>' . htmlspecialchars($pg['po_no'], ENT_QUOTES, 'UTF-8') . '</strong><div style="font-size:10px;color:#64748b;">' . htmlspecialchars($pg['po_date'], ENT_QUOTES, 'UTF-8') . '</div></td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;"><strong>' . htmlspecialchars($sr['pname'] ?: ('Product #' . $sr['product_id']), ENT_QUOTES, 'UTF-8') . '</strong>' . (!empty($sr['grade_name']) ? (' <span style="color:#0284c7;font-weight:700;">(' . htmlspecialchars($sr['grade_name'], ENT_QUOTES, 'UTF-8') . ')</span>') : '') . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:center;">' . htmlspecialchars($due_s, ENT_QUOTES, 'UTF-8') . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:700;">' . number_format($oq, 2) . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:700;color:#15803d;">' . number_format($sq, 2) . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:700;color:' . ($rq > 0 ? '#dc2626' : '#15803d') . ';">' . number_format($rq, 2) . '</td>'
						. '<td style="padding:6px 7px;border:1px solid #cbd5e1;text-align:center;font-weight:800;color:' . $pclr . ';">' . $ipct . '%</td>'
						. '</tr>';
				}
				if (count($pg['items']) > 1) {
					$svs_trs .= '<tr style="background:#f1f5f9;">'
						. '<td colspan="4" style="padding:5px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:700;font-size:11px;">PO #' . htmlspecialchars($pg['po_no'], ENT_QUOTES, 'UTF-8') . ' Subtotal:</td>'
						. '<td style="padding:5px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:800;">' . number_format($pg['ord'], 2) . '</td>'
						. '<td style="padding:5px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:800;color:#15803d;">' . number_format($pg['snd'], 2) . '</td>'
						. '<td style="padding:5px 7px;border:1px solid #cbd5e1;text-align:right;font-weight:800;color:#dc2626;">' . number_format($pg['rem'], 2) . '</td>'
						. '<td style="padding:5px 7px;border:1px solid #cbd5e1;text-align:center;font-weight:800;color:#0284c7;">' . $pg_pct . '%</td>'
						. '</tr>';
				}
			}
			if ($svs_trs === '') {
				$svs_trs = '<tr><td colspan="8" style="padding:12px;border:1px solid #cbd5e1;text-align:center;color:#64748b;">No active schedule orders found for ' . $svs_month . '.</td></tr>';
			}

			$schedule_body_html = '<div style="margin-top:20px;">'
				. '<div style="font-size:13px;font-weight:800;color:#0f172a;text-transform:uppercase;border-bottom:2px solid #e37209;padding-bottom:5px;margin-bottom:8px;">'
				. 'Order Schedule vs Supply Status (' . $svs_month . ') &mdash; <span style="color:#0284c7;">' . $svs_tot_pct . '% Supplied</span></div>'
				. '<table style="width:100%;border-collapse:collapse;font-size:12px;">'
				. '<thead><tr style="background:#f8fafc;color:#334155;">'
				. '<th style="padding:7px;border:1px solid #cbd5e1;">#</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;text-align:left;">PO No. &amp; Date</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;text-align:left;">Product &amp; Grade</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;">Due</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;text-align:right;">Order (Kg)</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;text-align:right;">Sent (Kg)</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;text-align:right;">Pending (Kg)</th>'
				. '<th style="padding:7px;border:1px solid #cbd5e1;">Supply %</th>'
				. '</tr></thead><tbody>' . $svs_trs . '</tbody>'
				. '<tfoot><tr style="background:#0f172a;color:#ffffff;font-weight:800;">'
				. '<td colspan="4" style="padding:7px;border:1px solid #0f172a;text-align:right;">TOTAL (' . count($svs_by_po) . ' POs):</td>'
				. '<td style="padding:7px;border:1px solid #0f172a;text-align:right;">' . number_format($svs_tot_ord, 2) . '</td>'
				. '<td style="padding:7px;border:1px solid #0f172a;text-align:right;color:#4ade80;">' . number_format($svs_tot_snd, 2) . '</td>'
				. '<td style="padding:7px;border:1px solid #0f172a;text-align:right;color:#fb923c;">' . number_format($svs_tot_rem, 2) . '</td>'
				. '<td style="padding:7px;border:1px solid #0f172a;text-align:center;color:#38bdf8;">' . $svs_tot_pct . '%</td>'
				. '</tr></tfoot></table></div>';
		}

		// Attached PDFs Summary Details Box inside Email Body
		$att_details_lines = array();
		if ($inc_invoice) {
			$att_details_lines[] = '<li><strong>Tax Invoice PDF</strong> (<code>Invoice_' . htmlspecialchars(preg_replace('/[^A-Za-z0-9_\-]/', '_', $inv_no), ENT_QUOTES, 'UTF-8') . '.pdf</code>) &mdash; Invoice #' . $inv_no_e . ', Date: ' . htmlspecialchars($inv_date, ENT_QUOTES, 'UTF-8') . ', Grand Total: <strong>&#8377;' . number_format($grand_v, 2) . '</strong></li>';
		}
		if ($inc_packing) {
			$att_details_lines[] = '<li><strong>Packing List PDF</strong> (<code>Packing_List_' . htmlspecialchars(preg_replace('/[^A-Za-z0-9_\-]/', '_', $inv_no), ENT_QUOTES, 'UTF-8') . '.pdf</code>) &mdash; Net / Gross / Tare Weight &amp; Spool-wise Packing Details (Non-Financial)</li>';
		}
		if ($inc_bobbins) {
			$sp_txt = ($sp_cnt > 0) ? ("{$sp_cnt} Spool(s), Net Wt: " . number_format($sp_wt, 2) . " Kg" . ($sp_len > 0 ? (", Length: " . number_format($sp_len, 0) . " m") : '')) : 'Spool / Bobbin Packing & QC Annexure';
			$att_details_lines[] = '<li><strong>Bobbin / Spool Details PDF</strong> (<code>Spool_Details_' . htmlspecialchars(preg_replace('/[^A-Za-z0-9_\-]/', '_', $inv_no), ENT_QUOTES, 'UTF-8') . '.pdf</code>) &mdash; ' . htmlspecialchars($sp_txt, ENT_QUOTES, 'UTF-8') . '</li>';
		}
		if ($inc_tc) {
			$att_details_lines[] = '<li><strong>Mill Test Certificate (TC) PDF</strong> (<code>Test_Certificate_' . htmlspecialchars(preg_replace('/[^A-Za-z0-9_\-]/', '_', $inv_no), ENT_QUOTES, 'UTF-8') . '.pdf</code>) &mdash; Cert No: <strong>' . htmlspecialchars($tc_no_lbl, ENT_QUOTES, 'UTF-8') . '</strong> (Chemical &amp; Mechanical QC Conformance)</li>';
		}
		$att_box_html = '';
		if (!empty($att_details_lines)) {
			$att_box_html = '<div style="margin-top:18px;padding:12px 15px;background:#f8fafc;border:1px solid #cbd5e1;border-left:4px solid #e37209;border-radius:6px;font-size:12.5px;color:#1e293b;">'
				. '<div style="font-weight:800;color:#0f172a;margin-bottom:6px;">&#128206; Attached PDF Document(s) With This Email:</div>'
				. '<ul style="margin:0;padding-left:18px;line-height:1.6;">' . implode('', $att_details_lines) . '</ul></div>';
		}

		$logistics_meta = array();
		if (!empty($inv['vehicle_no']))   $logistics_meta[] = 'Vehicle: <strong>' . htmlspecialchars(strtoupper($inv['vehicle_no']), ENT_QUOTES, 'UTF-8') . '</strong>';
		if (!empty($inv['lr_no']))        $logistics_meta[] = 'LR No: <strong>' . htmlspecialchars($inv['lr_no'], ENT_QUOTES, 'UTF-8') . '</strong>';
		if (!empty($inv['eway_bill_no'])) $logistics_meta[] = 'E-Way Bill: <strong>' . htmlspecialchars($inv['eway_bill_no'], ENT_QUOTES, 'UTF-8') . '</strong>';

		$html_body = '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
			. '<body style="margin:0;padding:18px;background:#f1f5f9;font-family:\'Segoe UI\',Arial,Helvetica,sans-serif;color:#0f172a;">'
			. '<div style="max-width:780px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;">'
			. '<div style="background:#0f172a;padding:14px 20px;border-bottom:3px solid #e37209;">'
			. '<div style="font-size:18px;font-weight:800;color:#ffffff;">' . $comp_name . '</div>'
			. '<div style="font-size:12px;color:#fb923c;font-weight:600;margin-top:2px;">Dispatch Notification &bull; Tax Invoice #' . $inv_no_e . ' (Date: ' . htmlspecialchars($inv_date, ENT_QUOTES, 'UTF-8') . ') &bull; ' . $cust_name_e . '</div>'
			. '</div>'
			. '<div style="padding:18px 20px;">'
			. '<div style="font-size:13.5px;line-height:1.6;color:#1e293b;margin-bottom:16px;">' . $msg_html . '</div>'
			. (!empty($logistics_meta) ? ('<div style="padding:8px 12px;margin-bottom:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:5px;font-size:12px;color:#334155;">' . implode(' &nbsp;|&nbsp; ', $logistics_meta) . '</div>') : '')
			. '<div style="font-size:13px;font-weight:800;color:#0f172a;text-transform:uppercase;border-bottom:2px solid #e37209;padding-bottom:5px;margin-bottom:8px;">Dispatched Material Details (Invoice #' . $inv_no_e . ')</div>'
			. '<table style="width:100%;border-collapse:collapse;font-size:12.5px;">'
			. '<thead><tr style="background:#f8fafc;color:#334155;">'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;width:32px;">#</th>'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;text-align:left;">PO No.</th>'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;text-align:left;">Item / Product &amp; Grade</th>'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;">Qty</th>'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;">Rate (&#8377;)</th>'
			. '<th style="padding:7px 8px;border:1px solid #cbd5e1;text-align:right;">Amount (&#8377;)</th>'
			. '</tr></thead><tbody>' . $items_html . '</tbody>'
			. '<tfoot>'
			. '<tr style="background:#f8fafc;"><td colspan="3" style="padding:6px 8px;border:1px solid #cbd5e1;text-align:right;font-weight:700;">Taxable Total (' . number_format($tot_qty_b, 2) . ' Kg)</td><td colspan="2" style="padding:6px 8px;border:1px solid #cbd5e1;text-align:right;">GST: &#8377;' . number_format($gst_v, 2) . '</td><td style="padding:6px 8px;border:1px solid #cbd5e1;text-align:right;font-weight:700;">&#8377;' . number_format($taxable_v ?: $tot_amt_b, 2) . '</td></tr>'
			. '<tr style="background:#0f172a;color:#ffffff;font-weight:800;"><td colspan="5" style="padding:8px;border:1px solid #0f172a;text-align:right;">GRAND TOTAL</td><td style="padding:8px;border:1px solid #0f172a;text-align:right;color:#4ade80;font-size:14px;">&#8377;' . number_format($grand_v, 2) . '</td></tr>'
			. '</tfoot></table>'
			. $schedule_body_html
			. $att_box_html
			. '</div>'
			. '<div style="padding:10px 20px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;">'
			. 'Sent via ' . $comp_name . ' ERP &bull; Please reply to this email for any queries or delivery confirmation.'
			. '</div></div></body></html>';

		$send_res = $this->Erpmailmodel->send_mail($to_email, $subject, $html_body, array(
			'module_key'  => '',
			'ref_no'      => (string)$inv['dispatch_no'],
			'cc'          => $cc_email,
			'attachments' => $attachments,
		));
		if (!$send_res['ok']) {
			echo json_encode(array('status' => 'error', 'message' => $send_res['error']));
			return;
		}

		// Tag latest log row with module_key = 'send_dispatch_invoice' + included parts
		$parts_list = array();
		if ($inc_invoice)  $parts_list[] = 'Invoice PDF';
		if ($inc_schedule) $parts_list[] = 'Schedule vs Supply (Body)';
		if ($inc_packing)  $parts_list[] = 'Packing List PDF';
		if ($inc_bobbins)  $parts_list[] = 'Spools PDF';
		if ($inc_tc)       $parts_list[] = 'TC PDF';
		$parts_str = implode(', ', $parts_list);

		$last_log = $this->db->select('id')->order_by('id', 'DESC')->limit(1)->get('erp_email_log')->row_array();
		if (!empty($last_log['id'])) {
			$this->db->where('id', intval($last_log['id']))->update('erp_email_log', array(
				'module_key' => 'send_dispatch_invoice',
				'ref_no'     => (string)($inv['dispatch_no'] ?: ('INV#' . $did)),
				'error_msg'  => 'Included: ' . $parts_str,
			));
		}

		if ($this->db->table_exists('erp_global_audit_log')) {
			$this->load->model('Erpmodulesmodel');
			$this->Erpmodulesmodel->log_audit('DISPATCH', 'EMAIL_SENT', 'Invoice #' . $inv_no, "({$parts_str}) emailed to {$to_email}");
		}

		echo json_encode(array(
			'status'      => 'success',
			'dispatch_id' => $did,
			'invoice_no'  => $inv_no,
			'message'     => "Dispatch Invoice #{$inv_no} ({$parts_str}) sent to {$to_email}! " . (!empty($send_res['imap_synced']) ? '(Saved in Sent folder)' : ''),
		));
	}



	//--------dispatch save start
	public function add_dispatch_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		///geting fin year
		$fin_year = $this->Company->get_fin_year();
		$bill_no_data = $this->Company->get_extra_dispatch_qty_per();
		if(!empty($bill_no_data[0]['details6'])){ $per_send = $bill_no_data[0]['details6'];}else{$per_send = 1;}
		
		if(isset($_REQUEST['entry_date'])){$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date=date('Y-m-d');}
		if(!empty($_REQUEST['invoice_no'])){$vr_no=$_REQUEST['invoice_no'];}else{$vr_no = $this->Dispatchmodel->get_next_bill_no($entry_date);} 
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}else{$id='';}
		$is_it_cancel = isset($_REQUEST['is_it_cancel']) ? $_REQUEST['is_it_cancel'] : '0';
		if(isset($_REQUEST['old_grand_total_amt'])){$old_grand_total_amt=$_REQUEST['old_grand_total_amt'];}else{$old_grand_total_amt='';}
		if(isset($_REQUEST['type_of_bill'])){$type_of_bill=$_REQUEST['type_of_bill'];}else{$type_of_bill='';}
		if(isset($_REQUEST['customer_id'])){$customer_id=$_REQUEST['customer_id'];}else{$customer_id='';}
		if(isset($_REQUEST['po_no'])){$po_no=$_REQUEST['po_no'];}else{$po_no='';}
		if(isset($_REQUEST['transport_mode'])){$transport_mode=$_REQUEST['transport_mode'];}else{$transport_mode='';}
		$transport_id = isset($_REQUEST['transport_id']) ? intval($_REQUEST['transport_id']) : 0;
		if(isset($_REQUEST['vehicle_no'])){$vehicle_no=$_REQUEST['vehicle_no'];}else{$vehicle_no='';}
		if(isset($_REQUEST['place_of_supply'])){$place_of_supply=$_REQUEST['place_of_supply'];}else{$place_of_supply='';}
		$transporter_name = isset($_REQUEST['transporter_name']) ? trim($_REQUEST['transporter_name']) : '';
		$lr_no = isset($_REQUEST['lr_no']) ? trim($_REQUEST['lr_no']) : '';
		$lr_date_raw = isset($_REQUEST['lr_date']) ? trim($_REQUEST['lr_date']) : '';
		$lr_date = ($lr_date_raw !== '') ? $this->Base->change_date_ymd($lr_date_raw) : NULL;
		$eway_bill_no = isset($_REQUEST['eway_bill_no']) ? trim($_REQUEST['eway_bill_no']) : '';
		$driver_name = isset($_REQUEST['driver_name']) ? trim($_REQUEST['driver_name']) : '';
		$driver_phone = isset($_REQUEST['driver_phone']) ? trim($_REQUEST['driver_phone']) : '';
		$freight_type = !empty($_REQUEST['freight_type']) ? trim($_REQUEST['freight_type']) : 'To Pay';
		$payment_terms = isset($_REQUEST['payment_terms']) ? trim($_REQUEST['payment_terms']) : '';
		$tc_no = isset($_REQUEST['tc_no']) ? trim($_REQUEST['tc_no']) : '';
		if(isset($_REQUEST['discount_offer'])){$discount_offer=$_REQUEST['discount_offer'];}else{$discount_offer='';}
		if(isset($_REQUEST['isexport'])){$isexport=$_REQUEST['isexport'];}else{$isexport='';}//------------------------------Rem save into database
		if(isset($_REQUEST['tod_per'])){$tod_per=$_REQUEST['tod_per'];}else{$tod_per='';}
		if(isset($_REQUEST['tod_cost_val'])){$tod_cost_val=$_REQUEST['tod_cost_val'];}else{$tod_cost_val='';}
		if(isset($_REQUEST['amortisation_cost_per'])){$amortisation_cost_per=$_REQUEST['amortisation_cost_per'];}else{$amortisation_cost_per='';}
		if(isset($_REQUEST['amortisation_cost_val'])){$amortisation_cost_val=$_REQUEST['amortisation_cost_val'];}else{$amortisation_cost_val='';}
		//------------------row
		$dispatch_details_id = isset($_REQUEST['dispatch_details_id']) ? explode('~', $_REQUEST['dispatch_details_id']) : array();
		$oldgoodsid = isset($_REQUEST['oldgoodsid']) ? explode('~', $_REQUEST['oldgoodsid']) : array();
		$oldqty = isset($_REQUEST['oldqty']) ? explode('~', $_REQUEST['oldqty']) : array();
		$oldamt = isset($_REQUEST['oldamt']) ? explode('~', $_REQUEST['oldamt']) : array();
		$goods = isset($_REQUEST['goods']) ? explode('~', $_REQUEST['goods']) : array();
		$net = isset($_REQUEST['amount_weight']) ? explode('~', $_REQUEST['amount_weight']) : array();
		$unitname = isset($_REQUEST['unitname']) ? explode('~', $_REQUEST['unitname']) : array();
		$hsn = isset($_REQUEST['hsn']) ? explode('~', $_REQUEST['hsn']) : array();
		$package = isset($_REQUEST['package']) ? explode('~', $_REQUEST['package']) : array();
		$packing_type = isset($_REQUEST['packing_type']) ? explode('~', $_REQUEST['packing_type']) : array();
		$gross_weight = isset($_REQUEST['gross_weight']) ? explode('~', $_REQUEST['gross_weight']) : array();
		$spool_batch_no = isset($_REQUEST['spool_batch_no']) ? explode('~', $_REQUEST['spool_batch_no']) : array();
		$spool_ids_arr = isset($_REQUEST['spool_ids']) ? explode('~', $_REQUEST['spool_ids']) : array();
		$spool_nos_arr = isset($_REQUEST['spool_nos']) ? explode('~', $_REQUEST['spool_nos']) : array();
		$price = isset($_REQUEST['price']) ? explode('~', $_REQUEST['price']) : array();
		$total_amount = isset($_REQUEST['total_amount']) ? explode('~', $_REQUEST['total_amount']) : array();
		$no_of_row = max(count($goods), count($net), count($total_amount));
		$today_date_only = date('Y-m-d');
		//----row end
		if(isset($_REQUEST['total_old'])){$total_before_dis=$_REQUEST['total_old'];}else{$total_before_dis='';}
		if(isset($_REQUEST['other_discount_per'])){$other_discount_per=$_REQUEST['other_discount_per'];}else{$other_discount_per='';}
		if(isset($_REQUEST['discount'])){$discount=$_REQUEST['discount'];}else{$discount='';}
		if(isset($_REQUEST['taxable_amt'])){$total=$_REQUEST['taxable_amt'];}else{$total='';}
		if(isset($_REQUEST['scheme'])){$scheme=$_REQUEST['scheme'];}else{$scheme='';}
		if(isset($_REQUEST['ffc_amt'])){$ffc_amt=$_REQUEST['ffc_amt'];}else{$ffc_amt='';}
		if(isset($_REQUEST['laber_charge'])){$laber_charge=$_REQUEST['laber_charge'];}else{$laber_charge='';}
		if(isset($_REQUEST['sgst_per'])){$sgst_per=$_REQUEST['sgst_per'];}else{$sgst_per='';}
		if(isset($_REQUEST['cgst_per'])){$cgst_per=$_REQUEST['cgst_per'];}else{$cgst_per='';}
		if(isset($_REQUEST['igst_per'])){$igst_per=$_REQUEST['igst_per'];}else{$igst_per='';}
		if(isset($_REQUEST['sgst_val'])){$sgst_val=$_REQUEST['sgst_val'];}else{$sgst_val='';}
		if(isset($_REQUEST['cgst_val'])){$cgst_val=$_REQUEST['cgst_val'];}else{$cgst_val='';}
		if(isset($_REQUEST['igst_val'])){$igst_val=$_REQUEST['igst_val'];}else{$igst_val='';}
		if(isset($_REQUEST['tds_per'])){$tds_per=$_REQUEST['tds_per'];}else{$tds_per='';}
		if(isset($_REQUEST['tds_val'])){$tds_val=$_REQUEST['tds_val'];}else{$tds_val='';}
		if(isset($_REQUEST['roundoff'])){$roundoff=$_REQUEST['roundoff'];}else{$roundoff='';}
		if(isset($_REQUEST['grandtotal'])){$grandtotal=$_REQUEST['grandtotal'];}else{$grandtotal='';}
		if(isset($_REQUEST['grandtotal2'])){$grandtotal2=$_REQUEST['grandtotal2'];}else{$grandtotal2='';}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{$remarks='';}
		
		
		
		if (!$this->db->field_exists('order_mtr', 'customer_schedule_details')) {
			$this->db->query("ALTER TABLE customer_schedule_details ADD COLUMN order_mtr DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER order_qty");
		}

		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['customer_id']))
		{ 
			//-----------------------checking invoice alredy exits or not
			$where=" fin_year='$fin_year' and dispatch_no='$vr_no' ";
			$out2=$this->Mymodel->select_where('dispatch',$where);
			if(!empty($out2))
			{
				echo "Invoice No $vr_no Already exits. ";
				exit;
			}//if(!empty($out2))	
				
			// Over-order qty check removed so physical outgoing dispatch bills are never blocked from saving.
				
			
			$data=array(
							'entry_date'=>"$entry_date",
							'type_of_bill'=>"$type_of_bill",
							'dispatch_no'=>"$vr_no",
							'customer_id'=>"$customer_id",
							'customer_schedule_id'=>"$po_no",
							'transport_mode'=>"$transport_mode",
							'transport_id'=>$transport_id,
							'vehicle_no'=>"$vehicle_no",
							'place_of_supply'=>"$place_of_supply",
							'transporter_name'=>"$transporter_name",
							'lr_no'=>"$lr_no",
							'lr_date'=>$lr_date,
							'eway_bill_no'=>"$eway_bill_no",
							'driver_name'=>"$driver_name",
							'driver_phone'=>"$driver_phone",
							'freight_type'=>"$freight_type",
							'payment_terms'=>"$payment_terms",
							'tc_no'=>"$tc_no",
							'discount_offer'=>"$discount_offer",
							'isexport'=>"$isexport",
							'total_before_dis'=>"$total_before_dis",
							'other_discount_per'=>"$other_discount_per",
							'discount'=>"$discount",
							'tod_per'=>"$tod_per",
							'tod_cost_val'=>"$tod_cost_val",
							'amortisation_cost_per'=>"$amortisation_cost_per",
							'amortisation_cost_val'=>"$amortisation_cost_val",
							'total'=>"$total",
							'scheme'=>"$scheme",
							'ffc_amt'=>"$ffc_amt",
							'laber_charge'=>"$laber_charge",
							'sgst_per'=>"$sgst_per",
							'sgst_val'=>"$sgst_val",
							'cgst_per'=>"$cgst_per",
							'cgst_val'=>"$cgst_val",
							'igst_per'=>"$igst_per",
							'igst_val'=>"$igst_val",
							'tds_per'=>"$tds_per",
							'tds_val'=>"$tds_val",
							'roundoff'=>"$roundoff",
							'grandtotal'=>"$grandtotal",
							'grandtotal2'=>"$grandtotal2",
							'remarks'=>"$remarks",
							'fin_year'=>"$fin_year",
							'save_by'=>"$user_email",
							'save_date'=>"$today",
						);
			$new_id=$this->Mymodel->insertdata_withid('dispatch',$data);

				
			$row_spool_map = array();
			if($new_id>0)
			{
				for($i=0;$i<$no_of_row;$i++)
				{
					$row_gid = isset($goods[$i]) ? intval($goods[$i]) : 0;
					$row_net = isset($net[$i]) ? floatval($net[$i]) : 0;
					$row_rate = isset($price[$i]) ? floatval($price[$i]) : 0;
					$row_amt = isset($total_amount[$i]) ? floatval($total_amount[$i]) : round($row_net * $row_rate, 2);
					if($row_gid > 0 && $row_net > 0)
					{
						$out = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($row_gid);
						if(empty($out)) continue;
						$customer_schedule_details_id = $row_gid;
						$product_id=$out[0]['product_id'];
						$po_no=$out[0]['schedule_id'];
						
						$order_qty=$out[0]['order_qty'];
						$new_qty=round((float)$out[0]['send_qty'],3)+round($row_net,3);
						$new_amt=round((float)$out[0]['send_amt'],3)+round($row_amt,3);
						if($new_qty>=$order_qty){$stage='1';}else{$stage='0';}
						$r_sp_ids = isset($spool_ids_arr[$i]) ? trim($spool_ids_arr[$i]) : '';
						$r_sp_nos = isset($spool_nos_arr[$i]) ? trim($spool_nos_arr[$i]) : '';
						$r_batch  = isset($spool_batch_no[$i]) ? trim($spool_batch_no[$i]) : '';
						if ($r_batch === '' && $r_sp_nos !== '') $r_batch = $r_sp_nos;
						
						$data2=array(
										'dispatch_id'=>"$new_id",
										'customer_schedule_id'=>"$po_no",
										'customer_schedule_details_id'=>"$customer_schedule_details_id",
										'product_id'=>"$product_id",
										'qty'=>"$row_net",
										'unit_name'=>!empty($unitname[$i]) ? $unitname[$i] : 'Kgs',
										'hsn'=>!empty($hsn[$i]) ? $hsn[$i] : '7312',
										'package_no'=>isset($package[$i]) && $package[$i] !== '' ? $package[$i] : '0',
										'packing_type'=>!empty($packing_type[$i]) ? trim($packing_type[$i]) : 'Wooden Reel',
										'gross_weight'=>isset($gross_weight[$i]) ? floatval($gross_weight[$i]) : 0,
										'spool_batch_no'=>$r_batch,
										'spool_ids'=>$r_sp_ids,
										'spool_nos'=>$r_sp_nos,
										'rate'=>"$row_rate",
										'total_amt'=>number_format($row_amt, 2, '.', ''),
										'save_by'=>"$user_email",
										'save_date'=>"$today_date_only",
										'update_by'=>'',
										'update_date'=>'0000-00-00',
									);
						$inserted_dd_id=$this->Mymodel->insertdata_withid('dispatch_details',$data2);
						if ($inserted_dd_id > 0 && $r_sp_ids !== '') {
							$row_spool_map[$inserted_dd_id] = $r_sp_ids;
						}
						
						//customer_schedule update
						$data4=array('send_qty'=>"$new_qty",'send_amt'=>"$new_amt",'stage'=>"$stage");
						$where4=array('details_id'=>"$customer_schedule_details_id");   
						$this->Mymodel->update('customer_schedule_details',$data4,$where4);

						//--- sub update stock and balance
						$this->Mymodel->adjust_dispatch_stock('SUB', $product_id, $out[0]['product_grade'], $out[0]['oil'], $row_net, isset($package[$i]) ? $package[$i] : 0, $user_email, $today);
						
					}//row valid
					
				}//for loop
				$this->sync_dispatched_spools($new_id, $entry_date, $row_spool_map);
			}//id
			
			
			// Sync with Accounting Voucher
			$this->load->model('account/Account_model', 'Acc');
			$this->Acc->sync_dispatch_voucher($new_id, $customer_id, $entry_date, $vr_no, $grandtotal2);

			// Sync Returnable Bobbins / Reels Sent with Plantops/reels ledger
			$this->sync_dispatch_reels(
				$new_id, $vr_no, $customer_id, $entry_date,
				intval($this->input->post('reel_id')),
				intval($this->input->post('reel_qty')),
				trim((string)$this->input->post('reel_due_date'))
			);

			//-----------------Mail
			//if($type_of_bill=='Tax Invoice'){ $this->Dispatchmodel->mail_dispatch($new_id,'New');}
			echo "Save";
		}//insert
		

	
		
		
		//----------------------------------------------------------------------update
		if(!empty($_REQUEST['id']) and !empty($_REQUEST['customer_id']))
		{
				// Check transition to Cancelled/Returned
				$old_dispatch = $this->db->get_where('dispatch', array('dispatch_id' => $id))->row_array();
				if (!empty($old_dispatch) && $old_dispatch['is_it_cancel'] == '0' && ($is_it_cancel == '1' || $is_it_cancel == '2')) {
					// 1. Revert Stock and Schedule
					$details = $this->db->get_where('dispatch_details', array('dispatch_id' => $id))->result_array();
					foreach ($details as $det) {
						$sch = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($det['customer_schedule_details_id']);
						if (!empty($sch)) {
							$grade_id = $sch[0]['product_grade'];
							$spool_coil = $sch[0]['oil'];
							
							// Revert stock (ADD back)
							$this->Mymodel->adjust_dispatch_stock('ADD', $det['product_id'], $grade_id, $spool_coil, $det['qty'], $det['package_no'], $user_email, $today);
							
							// Revert schedule dispatched qty/amt
							$new_send_qty = round((float)$sch[0]['send_qty'] - (float)$det['qty'], 3);
							$new_send_amt = round((float)$sch[0]['send_amt'] - (float)$det['total_amt'], 3);
							$stage = ($new_send_qty >= $sch[0]['order_qty']) ? '1' : '0';
							
							$this->Mymodel->update('customer_schedule_details', array(
								'send_qty' => $new_send_qty,
								'send_amt' => $new_send_amt,
								'stage' => $stage
							), array('details_id' => $det['customer_schedule_details_id']));
						}
					}
					
					// 2. Release all QC spools tagged to this cancelled/returned dispatch
					$this->sync_dispatched_spools($id, $entry_date, array());
					// 2b. Revert any returnable reels issued on this cancelled dispatch
					$this->sync_dispatch_reels($id, $vr_no, $customer_id, $entry_date, 0, 0, '');

					// 3. Delete Accounts Voucher
					$this->load->model('account/Account_model', 'Acc');
					$this->Acc->delete_dispatch_voucher($id);

					// 3. Update dispatch header status
					$this->Mymodel->update('dispatch', array('is_it_cancel' => $is_it_cancel, 'update_by' => $user_email, 'update_date' => $today), array('dispatch_id' => $id));
					
					echo "Update";
					return;
				}

				// Over-order qty check removed so physical outgoing dispatch bills are never blocked from updating.
				
				
				
				$data=array(
								'entry_date'=>"$entry_date",
								'type_of_bill'=>"$type_of_bill",
								'dispatch_no'=>"$vr_no",
								'customer_id'=>"$customer_id",
								'customer_schedule_id'=>"",
								'transport_mode'=>"$transport_mode",
								'transport_id'=>$transport_id,
								'vehicle_no'=>"$vehicle_no",
								'place_of_supply'=>"$place_of_supply",
								'transporter_name'=>"$transporter_name",
								'lr_no'=>"$lr_no",
								'lr_date'=>$lr_date,
								'eway_bill_no'=>"$eway_bill_no",
								'driver_name'=>"$driver_name",
								'driver_phone'=>"$driver_phone",
								'freight_type'=>"$freight_type",
								'payment_terms'=>"$payment_terms",
								'tc_no'=>"$tc_no",
								'discount_offer'=>"$discount_offer",
								'isexport'=>"$isexport",
								'total_before_dis'=>"$total_before_dis",
								'other_discount_per'=>"$other_discount_per",
								'discount'=>"$discount",
								'tod_per'=>"$tod_per",
								'tod_cost_val'=>"$tod_cost_val",
								'amortisation_cost_per'=>"$amortisation_cost_per",
								'amortisation_cost_val'=>"$amortisation_cost_val",
								'total'=>"$total",
								'scheme'=>"$scheme",
								'ffc_amt'=>"$ffc_amt",
								'laber_charge'=>"$laber_charge",
								'sgst_per'=>"$sgst_per",
								'sgst_val'=>"$sgst_val",
								'cgst_per'=>"$cgst_per",
								'cgst_val'=>"$cgst_val",
								'igst_per'=>"$igst_per",
								'igst_val'=>"$igst_val",
								'tds_per'=>"$tds_per",
								'tds_val'=>"$tds_val",
								'roundoff'=>"$roundoff",
								'grandtotal'=>"$grandtotal",
								'grandtotal2'=>"$grandtotal2",
								'remarks'=>"$remarks",
								'is_it_cancel'=>"$is_it_cancel",
								'update_by'=>"$user_email",
								'update_date'=>"$today",
							);
				// $new_id=$this->Mymodel->insertdata_withid('dispatch',$data);
				 $where=array('dispatch_id'=>"$id");   
				 $this->Mymodel->update('dispatch',$data,$where);
				 $new_id=$id;

				if($new_id>0)
				{
					$keep_detail_ids = array();
					$row_spool_map = array();
					for($i=0;$i<$no_of_row;$i++)
					{
						$row_gid = isset($goods[$i]) ? intval($goods[$i]) : 0;
						$row_net = isset($net[$i]) ? floatval($net[$i]) : 0;
						$row_rate = isset($price[$i]) ? floatval($price[$i]) : 0;
						$row_amt = isset($total_amount[$i]) ? floatval($total_amount[$i]) : round($row_net * $row_rate, 2);
						$cur_dd_id = isset($dispatch_details_id[$i]) ? intval($dispatch_details_id[$i]) : 0;
						$r_sp_ids = isset($spool_ids_arr[$i]) ? trim($spool_ids_arr[$i]) : '';
						$r_sp_nos = isset($spool_nos_arr[$i]) ? trim($spool_nos_arr[$i]) : '';
						$r_batch  = isset($spool_batch_no[$i]) ? trim($spool_batch_no[$i]) : '';
						if ($r_batch === '' && $r_sp_nos !== '') $r_batch = $r_sp_nos;

						if($row_gid > 0 && $row_net > 0)
						{
							if($cur_dd_id > 0)
							{
								// Update existing dispatch detail row: revert previous schedule qty & FG stock first
								$old_detail = $this->db->get_where('dispatch_details', array('dispatch_details_id' => $cur_dd_id))->row_array();
								$prev_sdid = !empty($old_detail['customer_schedule_details_id']) ? intval($old_detail['customer_schedule_details_id']) : (isset($oldgoodsid[$i]) ? intval($oldgoodsid[$i]) : 0);
								$prev_qty = !empty($old_detail) ? floatval($old_detail['qty']) : (isset($oldqty[$i]) ? floatval($oldqty[$i]) : 0);
								$prev_amt = !empty($old_detail) ? floatval($old_detail['total_amt']) : (isset($oldamt[$i]) ? floatval($oldamt[$i]) : 0);

								if ($prev_sdid > 0) {
									$out_prev = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($prev_sdid);
									if (!empty($out_prev)) {
										$rev_qty = max(0, round((float)$out_prev[0]['send_qty'] - $prev_qty, 3));
										$rev_amt = max(0, round((float)$out_prev[0]['send_amt'] - $prev_amt, 3));
										$rev_stage = ($rev_qty >= floatval($out_prev[0]['order_qty'])) ? '1' : '0';
										$this->Mymodel->update('customer_schedule_details', array('send_qty' => "$rev_qty", 'send_amt' => "$rev_amt", 'stage' => "$rev_stage"), array('details_id' => "$prev_sdid"));
									}
								}
								// Apply updated row values
								$out = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($row_gid);
								if (empty($out)) continue;
								$customer_schedule_details_id = $row_gid;
								$product_id = $out[0]['product_id'];
								$po_no = $out[0]['schedule_id'];
								$order_qty = $out[0]['order_qty'];
								$new_qty = round((float)$out[0]['send_qty'], 3) + round($row_net, 3);
								$new_amt = round((float)$out[0]['send_amt'], 3) + round($row_amt, 3);
								$stage = ($new_qty >= $order_qty) ? '1' : '0';
								$new_pkg_i = (isset($package[$i]) && $package[$i] !== '') ? intval($package[$i]) : 0;

								$same_stock_bucket = false;
								$old_grade_id = 0;
								$old_spool_coil = '';
								if (!empty($old_detail)) {
									$old_sch = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($old_detail['customer_schedule_details_id']);
									$old_grade_id = !empty($old_sch) ? $old_sch[0]['product_grade'] : 0;
									$old_spool_coil = !empty($old_sch) ? $old_sch[0]['oil'] : '';
									$same_stock_bucket = (intval($old_detail['product_id']) === intval($product_id) && intval($old_grade_id) === intval($out[0]['product_grade']));
									if (!$same_stock_bucket) {
										$this->Mymodel->adjust_dispatch_stock('ADD', $old_detail['product_id'], $old_grade_id, $old_spool_coil, $old_detail['qty'], $old_detail['package_no'], $user_email, $today);
									}
								}

								$data2 = array(
									'dispatch_id' => "$new_id",
									'customer_schedule_id' => "$po_no",
									'customer_schedule_details_id' => "$customer_schedule_details_id",
									'product_id' => "$product_id",
									'qty' => "$row_net",
									'unit_name' => !empty($unitname[$i]) ? $unitname[$i] : 'Kgs',
									'hsn' => !empty($hsn[$i]) ? $hsn[$i] : '7312',
									'package_no' => isset($package[$i]) && $package[$i] !== '' ? $package[$i] : '0',
									'packing_type' => !empty($packing_type[$i]) ? trim($packing_type[$i]) : 'Wooden Reel',
									'gross_weight' => isset($gross_weight[$i]) ? floatval($gross_weight[$i]) : 0,
									'spool_batch_no' => $r_batch,
									'spool_ids' => $r_sp_ids,
									'spool_nos' => $r_sp_nos,
									'rate' => "$row_rate",
									'total_amt' => number_format($row_amt, 2, '.', ''),
									'update_by' => "$user_email",
									'update_date' => "$today_date_only",
								);
								$this->Mymodel->update('dispatch_details', $data2, array('dispatch_details_id' => $cur_dd_id));
								$keep_detail_ids[] = $cur_dd_id;
								if ($r_sp_ids !== '') $row_spool_map[$cur_dd_id] = $r_sp_ids;

								$this->Mymodel->update('customer_schedule_details', array('send_qty' => "$new_qty", 'send_amt' => "$new_amt", 'stage' => "$stage"), array('details_id' => "$customer_schedule_details_id"));
								if ($same_stock_bucket && !empty($old_detail)) {
									$diff_wt = round($row_net - floatval($old_detail['qty']), 2);
									$diff_pk = $new_pkg_i - intval($old_detail['package_no']);
									if (abs($diff_wt) >= 0.01 || $diff_pk !== 0) {
										if ($diff_wt >= 0) {
											$this->Mymodel->adjust_dispatch_stock('SUB', $product_id, $out[0]['product_grade'], $out[0]['oil'], $diff_wt, max(0, $diff_pk), $user_email, $today);
										} else {
											$this->Mymodel->adjust_dispatch_stock('ADD', $product_id, $out[0]['product_grade'], $out[0]['oil'], abs($diff_wt), max(0, -$diff_pk), $user_email, $today);
										}
									}
								} else {
									$this->Mymodel->adjust_dispatch_stock('SUB', $product_id, $out[0]['product_grade'], $out[0]['oil'], $row_net, $new_pkg_i, $user_email, $today);
								}
							}
							else
							{
								// Insert brand-new row added during Edit
								$out = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($row_gid);
								if (empty($out)) continue;
								$customer_schedule_details_id = $row_gid;
								$product_id = $out[0]['product_id'];
								$po_no = $out[0]['schedule_id'];
								$order_qty = $out[0]['order_qty'];
								$new_qty = round((float)$out[0]['send_qty'], 3) + round($row_net, 3);
								$new_amt = round((float)$out[0]['send_amt'], 3) + round($row_amt, 3);
								$stage = ($new_qty >= $order_qty) ? '1' : '0';

								$data2 = array(
									'dispatch_id' => "$new_id",
									'customer_schedule_id' => "$po_no",
									'customer_schedule_details_id' => "$customer_schedule_details_id",
									'product_id' => "$product_id",
									'qty' => "$row_net",
									'unit_name' => !empty($unitname[$i]) ? $unitname[$i] : 'Kgs',
									'hsn' => !empty($hsn[$i]) ? $hsn[$i] : '7312',
									'package_no' => isset($package[$i]) && $package[$i] !== '' ? $package[$i] : '0',
									'packing_type' => !empty($packing_type[$i]) ? trim($packing_type[$i]) : 'Wooden Reel',
									'gross_weight' => isset($gross_weight[$i]) ? floatval($gross_weight[$i]) : 0,
									'spool_batch_no' => $r_batch,
									'spool_ids' => $r_sp_ids,
									'spool_nos' => $r_sp_nos,
									'rate' => "$row_rate",
									'total_amt' => number_format($row_amt, 2, '.', ''),
									'save_by' => "$user_email",
									'save_date' => "$today_date_only",
									'update_by' => "$user_email",
									'update_date' => "$today_date_only",
								);
								$inserted_dd_id = $this->Mymodel->insertdata_withid('dispatch_details', $data2);
								if ($inserted_dd_id > 0) {
									$keep_detail_ids[] = intval($inserted_dd_id);
									if ($r_sp_ids !== '') $row_spool_map[intval($inserted_dd_id)] = $r_sp_ids;
								}

								$this->Mymodel->update('customer_schedule_details', array('send_qty' => "$new_qty", 'send_amt' => "$new_amt", 'stage' => "$stage"), array('details_id' => "$customer_schedule_details_id"));
								$this->Mymodel->adjust_dispatch_stock('SUB', $product_id, $out[0]['product_grade'], $out[0]['oil'], $row_net, isset($package[$i]) ? $package[$i] : 0, $user_email, $today);
							}
						}//row valid
					}//for loop

					// Revert & delete any old detail rows that were removed by the user during Edit
					$existing_all = $this->db->get_where('dispatch_details', array('dispatch_id' => $new_id))->result_array();
					foreach ($existing_all as $ex) {
						$ex_id = intval($ex['dispatch_details_id']);
						if (!in_array($ex_id, $keep_detail_ids, true)) {
							$ex_sch = $this->Dispatchmodel->get_customer_schedule_details_data_with_details_id($ex['customer_schedule_details_id']);
							if (!empty($ex_sch)) {
								$rev_q = max(0, round((float)$ex_sch[0]['send_qty'] - floatval($ex['qty']), 3));
								$rev_a = max(0, round((float)$ex_sch[0]['send_amt'] - floatval($ex['total_amt']), 3));
								$rev_s = ($rev_q >= floatval($ex_sch[0]['order_qty'])) ? '1' : '0';
								$this->Mymodel->update('customer_schedule_details', array('send_qty' => "$rev_q", 'send_amt' => "$rev_a", 'stage' => "$rev_s"), array('details_id' => $ex['customer_schedule_details_id']));
								$this->Mymodel->adjust_dispatch_stock('ADD', $ex['product_id'], $ex_sch[0]['product_grade'], $ex_sch[0]['oil'], $ex['qty'], $ex['package_no'], $user_email, $today);
							}
							$this->db->delete('dispatch_details', array('dispatch_details_id' => $ex_id));
						}
					}
					// Sync QC spools (frees deselected/removed spools & locks newly selected spools)
					$this->sync_dispatched_spools($new_id, $entry_date, $row_spool_map);
				}//id
			
			// Sync with Accounting Voucher
			$this->load->model('account/Account_model', 'Acc');
			$this->Acc->sync_dispatch_voucher($id, $customer_id, $entry_date, $vr_no, $grandtotal2);

			// Sync Returnable Bobbins / Reels Sent with Plantops/reels ledger
			$this->sync_dispatch_reels(
				$id, $vr_no, $customer_id, $entry_date,
				intval($this->input->post('reel_id')),
				intval($this->input->post('reel_qty')),
				trim((string)$this->input->post('reel_due_date'))
			);

			//-----------------Mail
			//if($type_of_bill=='Tax Invoice'){ $this->Dispatchmodel->mail_dispatch($new_id,'Update');}
			echo "Update";
		}//insert

		
	}//function close
	//--------dispatch save end






	//list4 search
	public function supply_grade_wise()
	{
		if(isset($_REQUEST['search1']))
		{
			if(isset($_REQUEST['sales_person'])){ $sales_person = $_REQUEST['sales_person'];}else{$sales_person='No';}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				
				if($sales_person == 'Yes'){
					$this->Dispatchmodel->get_sch_vs_sup_grade_sales_person($search_date1,$search_date2);
				}
				else{
					$this->Dispatchmodel->get_sch_vs_sup_grade($search_date1,$search_date2);
				}
			}
		}
		else
		{
			$result = array();
			$this->load->view('dispatch/schedule/show2',$result);
		}//search
	}//function close


	///disparch me schedule list -> show_table 
	public function fun_save_schedule_remarks2()
	{
	   if(isset($_REQUEST['id_no']))
	   {
		   	echo $id_no=$_REQUEST['id_no'];
			$val=$_REQUEST['val'];
		   
		   	$data3=array('plan_remarks'=>"$val");   
		   	$where3=array('details_id'=>"$id_no");   
		  	$this->Mymodel->update('customer_schedule_details',$data3,$where3);
		   
	   }//if
	}//function close

	 ///disparch me schedule list -> show_table 
	 public function popup_product_his_fun()
	 {
		if(isset($_REQUEST['id_no']))
		{
			$details_id=$_REQUEST['id_no'];
			$where3=" details_id='$details_id' ";
			$res=$this->Mymodel->select_where('customer_schedule_details',$where3);
			
			$id_no=$res[0]['product_id'];
			$customer_id=$res[0]['customer_id'];
			$order_qty=(int)$res[0]['order_qty'];
			$send_qty=(int)$res[0]['send_qty'];
			$rem = round($order_qty-$send_qty);
			$from_date=$res[0]['from_date'];
		    $test = new DateTime($from_date);
            $m= date_format($test, 'm');
			$m2= date_format($test, 'M');
			$y= date_format($test, 'Y');

			$last_day_of_month = date_format($test, 't');
			
			$where3=" product_id='$id_no' ";
			$out2=$this->Mymodel->select_where('product',$where3);

			$where3=" id='$customer_id' ";
			$out3=$this->Mymodel->select_where('customer',$where3);
			$cname = $out3[0]['name'];
			
			$sum_qty1=array();
			$sum_qty2=array();
			$sum_qty3=array();
			?>
			<input type="hidden" id="customer_schedule_details_id" value="<?php echo $details_id;?>">
            <h2 align="center"><?php echo $cname;?></h2>
			<h3 align="center"><?php echo $out2[0]['name'];?> In <?php echo "$m2 $y";?></h3>
			<h4 align="center"> In <?php echo "$m2 $y";?></h4>
			<h3 align="center"> In <?php echo "Order Qty : $order_qty, Send Qty : $send_qty, Rem. : $rem  ";?></h3>
            <table border="1" width="100%" class="table-hover">
            	<tr>
                	<th>Date</th>
                    
                    <th>Total Dispatch to all customer</th>
                    <th>Dispatch to this customer</th>
					
                </tr>
           		
					<?php
                    for($i=1;$i<=$last_day_of_month;$i++)
                    {
                        $test = new DateTime("$i-$m-$y");
                        $new_date= date_format($test, 'Y-m-d');
                         
						
						 
						//total dispatch
						$query2="
							SELECT 
							sum(qty) as qty
							FROM dispatch_details as A
							LEFT JOIN dispatch as B ON B.dispatch_id = A.dispatch_id
							WHERE A.product_id='$id_no' and entry_date = '$new_date'
						";
						$out3=$this->Mymodel->query1($query2);
						$dis_total=round($out3[0]['qty']);
						
						//dispatch customer
						$query2="
							SELECT 
							sum(qty) as qty
							FROM dispatch_details as A
							LEFT JOIN dispatch as B ON B.dispatch_id = A.dispatch_id
							WHERE A.product_id='$id_no' and B.customer_id='$customer_id' and B.entry_date = '$new_date'
						";
						$out3=$this->Mymodel->query1($query2);
						$dis=round($out3[0]['qty']);

						//plan
						/*
						<th>Enter / View Plan</th>
						$column_name = "p$i";
						$query="SELECT $column_name as plan FROM customer_schedule_dispatch_plan where  customer_schedule_details_id = '$details_id' ";
                        $rope_qty=$this->Mymodel->query1($query);
						if(!empty($rope_qty))
						{
							$plan_qty=round($rope_qty[0]['plan']);
						}
						else
						{
							$plan_qty=0;
						}
						<td><input type='tel' class="form-control plan_qty" style="height:20px" value="<?php if(!empty($plan_qty))echo $sum_qty4[]=$plan_qty;?>" ></td>
						*/
						
						 
						 ?>
                         <tr>
                         		<td><?php echo $i;?></td>
                                
                                <td><?php if(!empty($dis_total))echo $sum_qty2[]=$dis_total;?></td>
                                <td><?php if(!empty($dis))echo $sum_qty3[]=$dis;?></td>
								
                         </tr>
                         <?php
                    }//for
					?>
                    
                    	 <tr>
                         		<td>Total</td>
                                
                                <td><b><?php if(!empty($sum_qty2)){ echo array_sum($sum_qty2);}?></b></td>
                                <td><b><?php if(!empty($sum_qty3)){ echo array_sum($sum_qty3);}?></b></td>
								<td><b><?php if(!empty($sum_qty4)){ echo array_sum($sum_qty4);}?></b></td>
                         </tr>
                    
            </table>
			
			
			<?php
		}//if
	 }//function close






	
	
	
	

	// =========================================================================
	// CUSTOMER SALES RETURN, PICKUP/RECEIPT, CREDIT NOTE/REFUND & FG QUARANTINE
	// =========================================================================

	public function sales_return_add($id = '', $dispatch_id = '')
	{
		$edit_id = intval($id !== '' ? $id : $this->uri->segment(3));
		$prefill_disp = intval($dispatch_id !== '' ? $dispatch_id : ($this->uri->segment(4) ?: $this->input->get('dispatch_id')));
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
			$seg = ($edit_id > 0 || $prefill_disp > 0) ? ('/' . $edit_id . ($prefill_disp > 0 ? '/' . $prefill_disp : '')) : '';
			redirect('Welcome/home?Dispatch/sales_return_add' . $seg);
			return;
		}
		$this->load->model('Salesreturnmodel');
		$srn = ($edit_id > 0) ? $this->Salesreturnmodel->get_sales_return_full($edit_id) : null;
		if (!empty($srn['header']['dispatch_id'])) $prefill_disp = intval($srn['header']['dispatch_id']);

		$result = array(
			'edit_id'          => $edit_id,
			'prefill_disp_id'  => $prefill_disp,
			'srn'              => $srn,
			'dispatches'       => $this->Salesreturnmodel->get_active_dispatches_for_return(),
			'bank_ledgers'     => $this->db->query("SELECT id, name FROM acc_ledgers WHERE group_id IN (12, 13) AND name IS NOT NULL ORDER BY id ASC")->result_array(),
		);
		$this->load->view('dispatch/sales_return/entry', $result);
	}

	public function get_dispatch_return_context()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$did = intval($this->input->get_post('dispatch_id'));
		$excl = intval($this->input->get_post('exclude_srn_id'));
		$ctx = $this->Salesreturnmodel->get_dispatch_return_context($did, $excl);
		if (empty($ctx)) {
			echo json_encode(array('status' => 'error', 'message' => 'Dispatch Invoice not found.'));
			return;
		}
		echo json_encode(array('status' => 'success', 'data' => $ctx));
	}

	public function sales_return_save()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$now = date('Y-m-d H:i:s');
		$user = (string)$this->session->userdata('login_emp_id');

		$id          = intval($this->input->post('id'));
		$dispatch_id = intval($this->input->post('dispatch_id'));
		if ($dispatch_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select a Customer Sales Invoice first.'));
			return;
		}

		$ctx = $this->Salesreturnmodel->get_dispatch_return_context($dispatch_id, $id);
		if (empty($ctx)) {
			echo json_encode(array('status' => 'error', 'message' => 'Selected Dispatch Invoice not found.'));
			return;
		}
		$disp = $ctx['dispatch'];

		$dd_ids     = $this->input->post('item_dd_id');
		$prod_ids   = $this->input->post('item_product_id');
		$grade_ids  = $this->input->post('item_grade_id');
		$prod_names = $this->input->post('item_product_name');
		$grade_nms  = $this->input->post('item_grade_name');
		$hsns       = $this->input->post('item_hsn');
		$disp_qtys  = $this->input->post('item_dispatched_qty');
		$ret_qtys   = $this->input->post('item_return_qty');
		$units      = $this->input->post('item_unit');
		$rates      = $this->input->post('item_rate');
		$sp_ids     = $this->input->post('item_spool_ids');
		$sp_nos     = $this->input->post('item_spool_nos');
		$def_cats   = $this->input->post('item_defect_category');
		$def_dets   = $this->input->post('item_defect_details');

		$mat_status = trim((string)$this->input->post('material_status'));
		if (!in_array($mat_status, array('At Customer End', 'In Transit', 'Received at Factory'), true)) {
			$mat_status = 'At Customer End';
		}
		$init_disp_stat = ($mat_status === 'Received at Factory') ? 'Pending Action' : 'Not Received';

		$save_items = array();
		$tot_ret_qty = 0.0;
		$taxable = 0.0;
		$total_inv_qty = 0.0;
		$returned_line_cnt = 0;

		if (is_array($dd_ids)) {
			foreach ($dd_ids as $i => $ddid_raw) {
				$dq = floatval(isset($disp_qtys[$i]) ? $disp_qtys[$i] : 0);
				$total_inv_qty += $dq;
				$rq = round(floatval(isset($ret_qtys[$i]) ? $ret_qtys[$i] : 0), 2);
				if ($rq <= 0) continue;
				$returned_line_cnt++;
				$rt = round(floatval(isset($rates[$i]) ? $rates[$i] : 0), 2);
				$amt = round($rq * $rt, 2);
				$tot_ret_qty += $rq;
				$taxable += $amt;

				$save_items[] = array(
					'dispatch_details_id' => intval($ddid_raw),
					'product_id'          => intval(isset($prod_ids[$i]) ? $prod_ids[$i] : 0),
					'grade_id'            => intval(isset($grade_ids[$i]) ? $grade_ids[$i] : 0),
					'product_name'        => trim((string)(isset($prod_names[$i]) ? $prod_names[$i] : '')),
					'grade_name'          => trim((string)(isset($grade_nms[$i]) ? $grade_nms[$i] : '')),
					'hsn'                 => trim((string)(isset($hsns[$i]) ? $hsns[$i] : '7312')) ?: '7312',
					'dispatched_qty'      => $dq,
					'return_qty'          => $rq,
					'unit_name'           => trim((string)(isset($units[$i]) ? $units[$i] : 'Kgs')) ?: 'Kgs',
					'rate'                => $rt,
					'amount'              => $amt,
					'returned_spool_ids'  => trim((string)(isset($sp_ids[$i]) ? $sp_ids[$i] : '')),
					'returned_spool_nos'  => trim((string)(isset($sp_nos[$i]) ? $sp_nos[$i] : '')),
					'defect_category'     => trim((string)(isset($def_cats[$i]) ? $def_cats[$i] : 'Quality Defect')),
					'defect_details'      => trim((string)(isset($def_dets[$i]) ? $def_dets[$i] : '')),
					'disposition_status'  => $init_disp_stat,
				);
			}
		}

		if (empty($save_items)) {
			echo json_encode(array('status' => 'error', 'message' => 'Please enter Return Qty (or tick Spools) for at least one item.'));
			return;
		}

		// Determine Return Scope automatically
		if ($total_inv_qty > 0 && abs($tot_ret_qty - $total_inv_qty) < 0.05) {
			$return_scope = 'Full Invoice';
		} elseif ($returned_line_cnt === 1 && abs($save_items[0]['return_qty'] - $save_items[0]['dispatched_qty']) < 0.05) {
			$return_scope = 'Specific Item(s)';
		} else {
			$return_scope = 'Partial / Spool-Wise';
		}

		// Proportional GST from original invoice
		$cgst_p = floatval(isset($disp['cgst_per']) ? $disp['cgst_per'] : 0);
		$sgst_p = floatval(isset($disp['sgst_per']) ? $disp['sgst_per'] : 0);
		$igst_p = floatval(isset($disp['igst_per']) ? $disp['igst_per'] : 0);
		$cgst_v = round($taxable * $cgst_p / 100, 2);
		$sgst_v = round($taxable * $sgst_p / 100, 2);
		$igst_v = round($taxable * $igst_p / 100, 2);
		$grand  = round($taxable + $cgst_v + $sgst_v + $igst_v, 2);

		$res_type = ($this->input->post('resolution_type') === 'Replacement') ? 'Replacement' : 'Credit Note / Refund';
		$pay_stat = trim((string)$this->input->post('payment_status'));
		if (!in_array($pay_stat, array('Unpaid', 'Partial Paid', 'Paid'), true)) $pay_stat = 'Unpaid';

		$srn_no = trim((string)$this->input->post('srn_no'));
		if ($srn_no === '') $srn_no = $this->Salesreturnmodel->generate_srn_no();

		$ret_date = trim((string)$this->input->post('return_date')) ?: date('Y-m-d');
		$pick_dt  = trim((string)$this->input->post('pickup_requested_date'));
		$rec_dt   = trim((string)$this->input->post('received_date'));
		if ($mat_status === 'Received at Factory' && $rec_dt === '') $rec_dt = $ret_date;

		$hdr = array(
			'srn_no'                => $srn_no,
			'return_date'           => $ret_date,
			'dispatch_id'           => $dispatch_id,
			'dispatch_no'           => (string)$disp['bill_no_display'],
			'customer_id'           => intval($disp['customer_id']),
			'return_scope'          => $return_scope,
			'material_status'       => $mat_status,
			'pickup_requested_date' => ($pick_dt !== '') ? $pick_dt : NULL,
			'pickup_vehicle_no'     => strtoupper(trim((string)$this->input->post('pickup_vehicle_no'))),
			'pickup_transporter'    => trim((string)$this->input->post('pickup_transporter')),
			'pickup_lr_no'          => trim((string)$this->input->post('pickup_lr_no')),
			'received_date'         => ($rec_dt !== '') ? $rec_dt : NULL,
			'received_gate_pass'    => trim((string)$this->input->post('received_gate_pass')),
			'received_net_wt'       => ($mat_status === 'Received at Factory') ? (floatval($this->input->post('received_net_wt')) > 0 ? floatval($this->input->post('received_net_wt')) : $tot_ret_qty) : 0,
			'received_remarks'      => trim((string)$this->input->post('received_remarks')),
			'resolution_type'       => $res_type,
			'payment_status'        => $pay_stat,
			'total_return_qty'      => round($tot_ret_qty, 2),
			'taxable_amount'        => round($taxable, 2),
			'cgst_per'              => $cgst_p, 'cgst_val' => $cgst_v,
			'sgst_per'              => $sgst_p, 'sgst_val' => $sgst_v,
			'igst_per'              => $igst_p, 'igst_val' => $igst_v,
			'grand_total'           => $grand,
			'overall_defect'        => trim((string)$this->input->post('overall_defect')) ?: $save_items[0]['defect_category'],
			'remarks'               => trim((string)$this->input->post('remarks')),
			'status'                => 'Active',
		);

		$old_srn = ($id > 0) ? $this->db->get_where('sales_return', array('id' => $id))->row_array() : null;
		$old_items_by_dd = array();
		if ($id > 0) {
			$oits = $this->db->get_where('sales_return_items', array('srn_id' => $id))->result_array();
			foreach ($oits as $oi) {
				$old_items_by_dd[intval($oi['dispatch_details_id'])] = $oi;
			}
			// Guard: do not allow shrinking return_qty below already-disposed Quarantine qty
			foreach ($save_items as &$si) {
				$ddk = intval($si['dispatch_details_id']);
				if (isset($old_items_by_dd[$ddk])) {
					$oi = $old_items_by_dd[$ddk];
					$used = round(floatval($oi['restocked_qty']) + floatval($oi['rework_qty']) + floatval($oi['scrap_qty']), 2);
					if ($si['return_qty'] < $used - 0.01) {
						echo json_encode(array('status' => 'error', 'message' => 'Cannot reduce Return Qty for ' . $si['product_name'] . ' below ' . number_format($used, 2) . ' Kg already processed in Quarantine (Restock/Rework/Scrap).'));
						return;
					}
					$si['restocked_qty']              = floatval($oi['restocked_qty']);
					$si['rework_qty']                 = floatval($oi['rework_qty']);
					$si['rework_target_product_id']   = intval($oi['rework_target_product_id']);
					$si['rework_target_product_name'] = (string)$oi['rework_target_product_name'];
					$si['scrap_qty']                  = floatval($oi['scrap_qty']);
					$si['scrap_rate']                 = floatval($oi['scrap_rate']);
					$si['scrap_value']                = floatval($oi['scrap_value']);
					$si['disposition_date']           = $oi['disposition_date'];
					$si['disposition_remarks']        = $oi['disposition_remarks'];
					if ($mat_status === 'Received at Factory') {
						$rem_new = round($si['return_qty'] - $used, 2);
						if ($used <= 0.01) $si['disposition_status'] = 'Pending Action';
						elseif ($rem_new > 0.01) $si['disposition_status'] = 'Partial Action';
						else $si['disposition_status'] = $oi['disposition_status'] ?: 'Closed';
					}
				}
			}
			unset($si);
		}

		$this->db->trans_start();
		if ($id > 0) {
			$hdr['update_by'] = $user;
			$hdr['update_date'] = $now;
			$this->db->where('id', $id)->update('sales_return', $hdr);
			$srn_id = $id;
			$this->db->where('srn_id', $srn_id)->delete('sales_return_items');
		} else {
			$hdr['settlement_mode'] = 'Pending';
			$hdr['save_by'] = $user;
			$hdr['save_date'] = $now;
			$this->db->insert('sales_return', $hdr);
			$srn_id = $this->db->insert_id();
		}
		foreach ($save_items as $si) {
			$si['srn_id'] = $srn_id;
			$this->db->insert('sales_return_items', $si);
		}
		$this->db->trans_complete();

		$extra_msgs = array();
		// If Editing an SRN that ALREADY has a Credit Note Voucher, re-sync its voucher amount (or remove if switched to Replacement)
		if ($id > 0 && !empty($old_srn) && intval($old_srn['credit_note_voucher_id']) > 0) {
			$cn_vid = intval($old_srn['credit_note_voucher_id']);
			if ($res_type === 'Credit Note / Refund') {
				$this->db->where('id', $cn_vid)->update('acc_vouchers', array(
					'date' => $ret_date,
					'total_amount' => $grand,
					'narration' => 'Sales Return Credit Note ' . $old_srn['credit_note_no'] . ' | SRN: ' . $srn_no . ' | Against Inv: ' . $disp['bill_no_display'] . ' (' . $pay_stat . ')',
				));
				$this->db->where('voucher_id', $cn_vid)->update('acc_voucher_entries', array('amount' => $grand));
				$smode_upd = (floatval($old_srn['refund_amount']) > 0) ? 'Refund Paid' : (($pay_stat === 'Paid') ? 'Adjust in Next Bill' : 'Credit Note Adjusted');
				$this->db->where('id', $srn_id)->update('sales_return', array('settlement_mode' => $smode_upd));
				$extra_msgs[] = 'Credit Note ' . $old_srn['credit_note_no'] . ' & Accounts Voucher auto-updated to ₹' . number_format($grand, 2) . '.';
			} else {
				$this->db->where('voucher_id', $cn_vid)->delete('acc_voucher_entries');
				$this->db->where('id', $cn_vid)->delete('acc_vouchers');
				$this->db->where('id', $srn_id)->update('sales_return', array('credit_note_no' => '', 'credit_note_date' => NULL, 'credit_note_voucher_id' => 0, 'settlement_mode' => (intval($old_srn['replacement_schedule_id']) > 0 ? 'Replacement Issued' : 'Pending')));
				$extra_msgs[] = 'Previous Credit Note voucher reversed (switched to Replacement).';
			}
		} elseif ($res_type === 'Credit Note / Refund' && intval($this->input->post('auto_issue_cn')) === 1) {
			$cnr = $this->Salesreturnmodel->post_credit_note_voucher($srn_id, $ret_date);
			if (!empty($cnr['message'])) $extra_msgs[] = $cnr['message'];
		}
		// Auto-create Urgent Replacement Order if checked
		if ($res_type === 'Replacement' && intval($this->input->post('auto_create_replacement')) === 1 && (empty($old_srn) || intval($old_srn['replacement_schedule_id']) <= 0)) {
			$rpr = $this->Salesreturnmodel->create_replacement_schedule($srn_id);
			if (!empty($rpr['message'])) $extra_msgs[] = $rpr['message'];
		}

		$msg = 'Sales Return ' . $srn_no . ($id > 0 ? ' updated' : ' saved') . ' (' . $return_scope . ': ' . number_format($tot_ret_qty, 2) . ' Kg | ₹' . number_format($grand, 2) . ' | ' . $mat_status . ').';
		if (!empty($extra_msgs)) $msg .= "\n" . implode("\n", $extra_msgs);
		echo json_encode(array('status' => 'success', 'id' => $srn_id, 'srn_no' => $srn_no, 'message' => $msg));
	}

	public function sales_return_list()
	{
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Dispatch/sales_return_list');
			return;
		}
		$this->load->model('Salesreturnmodel');
		$filters = array(
			'customer_id'     => intval($this->input->get_post('customer_id')),
			'material_status' => trim((string)$this->input->get_post('material_status')) ?: 'All',
			'resolution_type' => trim((string)$this->input->get_post('resolution_type')) ?: 'All',
			'q'               => trim((string)$this->input->get_post('q')),
		);
		$rep = $this->Salesreturnmodel->get_sales_return_list($filters);
		$result['returns'] = $rep['returns'];
		$result['summary'] = $rep['summary'];
		$result['quarantine'] = $this->Salesreturnmodel->get_quarantine_items(false);
		$result['filters'] = $filters;

		if (isset($_REQUEST['search1'])) {
			$this->load->view('dispatch/sales_return/show_table', $result);
		} else {
			$result['customers'] = $this->db->query("SELECT id, name FROM customer WHERE status='Active' ORDER BY name ASC")->result_array();
			$result['fg_products'] = $this->db->query("SELECT product_id, name FROM product WHERE status='Active' AND product_type IN ('FG','Finished Goods') ORDER BY name ASC")->result_array();
			$result['bank_ledgers'] = $this->db->query("SELECT id, name FROM acc_ledgers WHERE group_id IN (12, 13) AND name IS NOT NULL ORDER BY id ASC")->result_array();
			$this->load->view('dispatch/sales_return/show', $result);
		}
	}

	public function sales_return_update_receipt()
	{
		header('Content-Type: application/json');
		$srn_id = intval($this->input->post('srn_id'));
		$status = trim((string)$this->input->post('material_status'));
		if ($srn_id <= 0 || !in_array($status, array('At Customer End', 'In Transit', 'Received at Factory'), true)) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid Sales Return or status.'));
			return;
		}
		$upd = array(
			'material_status'    => $status,
			'pickup_vehicle_no'  => strtoupper(trim((string)$this->input->post('pickup_vehicle_no'))),
			'pickup_transporter' => trim((string)$this->input->post('pickup_transporter')),
			'pickup_lr_no'       => trim((string)$this->input->post('pickup_lr_no')),
			'update_by'          => (string)$this->session->userdata('login_emp_id'),
			'update_date'        => date('Y-m-d H:i:s'),
		);
		if ($status === 'Received at Factory') {
			$upd['received_date']      = trim((string)$this->input->post('received_date')) ?: date('Y-m-d');
			$upd['received_gate_pass'] = trim((string)$this->input->post('received_gate_pass'));
			$upd['received_net_wt']    = floatval($this->input->post('received_net_wt'));
			$upd['received_remarks']   = trim((string)$this->input->post('received_remarks'));
		}
		$this->db->where('id', $srn_id)->update('sales_return', $upd);

		if ($status === 'Received at Factory') {
			// Move all Not Received items into Returned FG Quarantine (Pending Action)
			$this->db->where('srn_id', $srn_id)->where('disposition_status', 'Not Received')
				->update('sales_return_items', array('disposition_status' => 'Pending Action'));
			echo json_encode(array('status' => 'success', 'message' => 'Material marked RECEIVED AT FACTORY! Items are now visible in Returned FG Quarantine (separate from Good FG).'));
		} else {
			echo json_encode(array('status' => 'success', 'message' => 'Material pickup / transit status updated to "' . $status . '".'));
		}
	}

	public function sales_return_issue_cn()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$srn_id = intval($this->input->post('srn_id'));
		$res = $this->Salesreturnmodel->post_credit_note_voucher($srn_id, trim((string)$this->input->post('cn_date')));
		echo json_encode($res);
	}

	public function sales_return_record_refund()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$res = $this->Salesreturnmodel->post_refund_voucher(
			intval($this->input->post('srn_id')),
			floatval($this->input->post('refund_amount')),
			trim((string)$this->input->post('refund_date')),
			trim((string)$this->input->post('refund_mode')) ?: 'NEFT/RTGS',
			trim((string)$this->input->post('refund_ref_no')),
			intval($this->input->post('refund_ledger_id'))
		);
		echo json_encode($res);
	}

	public function sales_return_create_replacement()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$res = $this->Salesreturnmodel->create_replacement_schedule(intval($this->input->post('srn_id')));
		echo json_encode($res);
	}

	public function sales_return_disposition()
	{
		header('Content-Type: application/json');
		$this->load->model('Salesreturnmodel');
		$res = $this->Salesreturnmodel->apply_quarantine_disposition(
			intval($this->input->post('item_id')),
			trim((string)$this->input->post('action')),
			floatval($this->input->post('qty')),
			array(
				'target_product_id' => intval($this->input->post('target_product_id')),
				'scrap_rate'        => floatval($this->input->post('scrap_rate')),
				'remarks'           => trim((string)$this->input->post('remarks')),
			)
		);
		echo json_encode($res);
	}

	public function sales_return_delete()
	{
		header('Content-Type: application/json');
		$id = intval($this->input->post('id'));
		$srn = $this->db->get_where('sales_return', array('id' => $id))->row_array();
		if (empty($srn)) { echo json_encode(array('status' => 'error', 'message' => 'Sales Return not found.')); return; }

		// Prevent delete if Quarantine disposition already moved stock
		$acted = $this->db->query("SELECT COUNT(*) AS cnt FROM sales_return_items WHERE srn_id = ? AND (restocked_qty > 0 OR rework_qty > 0 OR scrap_qty > 0)", array($id))->row_array();
		if (intval($acted['cnt']) > 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Cannot delete: Quarantine FG disposition (Restock/Rework/Scrap) has already been processed for this return.'));
			return;
		}
		if (intval($srn['credit_note_voucher_id']) > 0) {
			$this->db->where('voucher_id', intval($srn['credit_note_voucher_id']))->delete('acc_voucher_entries');
			$this->db->where('id', intval($srn['credit_note_voucher_id']))->delete('acc_vouchers');
		}
		if (intval($srn['refund_voucher_id']) > 0) {
			$this->db->where('voucher_id', intval($srn['refund_voucher_id']))->delete('acc_voucher_entries');
			$this->db->where('id', intval($srn['refund_voucher_id']))->delete('acc_vouchers');
		}
		$this->db->where('srn_id', $id)->delete('sales_return_items');
		$this->db->where('id', $id)->delete('sales_return');
		echo json_encode(array('status' => 'success', 'message' => 'Sales Return deleted & any linked vouchers reversed.'));
	}

	public function sales_return_print($id = '')
	{
		$srn_id = intval($id !== '' ? $id : $this->uri->segment(3));
		$this->load->model('Salesreturnmodel');
		$full = $this->Salesreturnmodel->get_sales_return_full($srn_id);
		if (empty($full)) {
			show_error('Sales Return not found.', 404);
			return;
		}
		$comp_id = intval($this->session->userdata('company_id'));
		$comp = ($comp_id > 0) ? $this->db->get_where('company', array('company_id' => $comp_id))->row_array() : array();
		if (empty($comp)) {
			$comp = $this->db->order_by('prime_company', 'DESC')->order_by('company_id', 'ASC')->get_where('company', array('status' => 'Active'))->row_array();
		}
		$this->load->view('dispatch/sales_return/print', array(
			'company' => !empty($comp) ? $comp : array(),
			'hdr'     => $full['header'],
			'items'   => $full['items'],
		));
	}

	public function print_packing($id = 0)
	{
		$this->_render_packing_or_dc(intval($id ?: $this->uri->segment(3)), 'packing');
	}

	public function print_dc($id = 0)
	{
		$this->_render_packing_or_dc(intval($id ?: $this->uri->segment(3)), 'dc');
	}

	private function _render_packing_or_dc($dispatch_id, $mode = 'packing')
	{
		if ($dispatch_id <= 0) { show_404(); return; }
		$hdr = $this->db->query("
			SELECT D.*, C.name AS customer_name, C.gst_no AS customer_gst, C.address AS customer_address,
			       C.city AS customer_city, C.state AS customer_state, COALESCE(C.con_mob1, C.telphone, '') AS customer_mob
			FROM dispatch D
			LEFT JOIN customer C ON C.id = D.customer_id
			WHERE D.dispatch_id = ? LIMIT 1
		", array($dispatch_id))->row_array();
		if (empty($hdr)) { show_404(); return; }

		$items = $this->db->query("
			SELECT DD.*, COALESCE(P.name, '') AS product_name, COALESCE(P.size, '') AS product_size,
			       COALESCE(G.name, '') AS grade_name
			FROM dispatch_details DD
			LEFT JOIN product P ON P.product_id = DD.product_id
			LEFT JOIN customer_schedule_details CSD ON CSD.details_id = DD.customer_schedule_details_id
			LEFT JOIN product_grade G ON G.id = CSD.product_grade
			WHERE DD.dispatch_id = ?
			ORDER BY DD.dispatch_details_id ASC
		", array($dispatch_id))->result_array();

		$spools = array();
		if ($this->db->table_exists('qc_test1')) {
			$sp_ids = array();
			foreach ($items as $it) {
				if (!empty($it['spool_ids'])) {
					foreach (explode(',', (string)$it['spool_ids']) as $sid) {
						$si = intval(trim($sid));
						if ($si > 0) $sp_ids[$si] = $si;
					}
				}
			}
			$cond = "T.dispatch_id = " . $dispatch_id;
			if (!empty($sp_ids)) $cond .= " OR T.id IN (" . implode(',', $sp_ids) . ")";
			$spools = $this->db->query("
				SELECT T.*, L.qc_batch_no AS lot_no, COALESCE(P.name, L.construction) AS product_name,
				       COALESCE(G.name, '') AS grade_name
				FROM qc_test1 T
				INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
				LEFT JOIN product P ON P.product_id = L.product_id
				LEFT JOIN product_grade G ON G.id = L.product_grade
				WHERE ({$cond})
				ORDER BY T.id ASC
			")->result_array();
		}

		$comp_id = intval($this->session->userdata('company_id')) ?: 1;
		$comp = $this->db->get_where('company', array('company_id' => $comp_id))->row_array();
		if (empty($comp)) $comp = $this->db->limit(1)->get('company')->row_array();

		$this->load->view('dispatch/print_packing_dc', array(
			'mode'    => $mode,
			'company' => $comp ?: array(),
			'hdr'     => $hdr,
			'items'   => $items,
			'spools'  => $spools,
		));
	}

	/**
	 * Inline Type-to-Save endpoint for Packing List, Test Certificate (TC), and PDIR print pages.
	 * Strictly whitelisted to real tables & columns.
	 */
	public function save_print_inline_edit()
	{
		header('Content-Type: application/json');
		if (!$this->session->userdata('login_emp_id')) {
			echo json_encode(array('status' => 'error', 'message' => 'Session expired. Please login again.'));
			return;
		}
		$table = trim((string)$this->input->post('table'));
		$id    = intval($this->input->post('id'));
		$field = trim((string)$this->input->post('field'));
		$raw   = trim((string)$this->input->post('value'));

		if ($id <= 0 || $table === '' || $field === '') {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid target record.'));
			return;
		}

		$schema = array(
			'qc_rm_inspection' => array(
				'pk' => 'id',
				'numeric' => array('c_obs', 'mn_obs', 'si_obs', 'p_obs', 's_obs', 'cr_obs', 'ni_obs'),
				'text'    => array('tc_no', 'heat_no', 'chem_status'),
				'audit'   => true,
			),
			'qc_test1' => array(
				'pk' => 'id',
				'numeric' => array('coil_weight', 'length_mtr', 'no_of_joints', 'finish_size', 'breaking_load_kn', 'breaking_load', 'uts', 'elongation_pct', 'lay_length', 'torsion_test', 'bend_test', 'zinc_coating'),
				'text'    => array('surface_check', 'qc_decision', 'coil_no'),
				'audit'   => true,
			),
			'dispatch_details' => array(
				'pk' => 'dispatch_details_id',
				'numeric' => array('package_no', 'qty', 'gross_weight'),
				'text'    => array('packing_type', 'spool_nos'),
				'audit'   => false,
			),
			'qc_spec1' => array(
				'pk' => 'id',
				'numeric' => array('bl_min_kgf', 'bl_min_kn'),
				'text'    => array('construction', 'lay_direction', 'remarks'),
				'audit'   => false,
			),
		);

		if (!isset($schema[$table])) {
			echo json_encode(array('status' => 'error', 'message' => 'Table not allowed.'));
			return;
		}
		$cfg = $schema[$table];
		$is_num = in_array($field, $cfg['numeric'], true);
		$is_txt = in_array($field, $cfg['text'], true);
		if (!$is_num && !$is_txt) {
			echo json_encode(array('status' => 'error', 'message' => 'Field not editable.'));
			return;
		}

		$clean_val = $raw;
		if ($is_num) {
			$stripped = str_replace(array(',', '%', 'mm', 'Mm', 'kg', 'Kg', 'kN', 'kgf', ' '), '', $raw);
			if ($stripped === '' || $stripped === '-') {
				$clean_val = ($table === 'qc_rm_inspection') ? null : 0;
			} elseif (is_numeric($stripped)) {
				$clean_val = (float)$stripped;
			} else {
				echo json_encode(array('status' => 'error', 'message' => 'Please enter a valid number.'));
				return;
			}
		}

		$upd = array($field => $clean_val);
		if (!empty($cfg['audit'])) {
			$uid = (string)$this->session->userdata('login_emp_id');
			if ($this->db->field_exists('update_by', $table)) $upd['update_by'] = $uid;
			if ($this->db->field_exists('update_date', $table)) $upd['update_date'] = date('Y-m-d H:i:s');
		}

		$this->db->where($cfg['pk'], $id)->update($table, $upd);
		echo json_encode(array('status' => 'ok', 'value' => $clean_val));
	}

	// Quick Customer Contact & Pending Orders Popup (used on Dispatch/schedule_list)
	public function customer_quick_info()
	{
		$cid = intval($this->input->get_post('customer_id'));
		if ($cid <= 0) {
			echo '<div class="p-3 text-danger">Invalid Customer ID.</div>';
			return;
		}
		$c = $this->db->where('id', $cid)->get('customer')->row_array();
		if (empty($c)) {
			echo '<div class="p-3 text-danger">Customer record not found.</div>';
			return;
		}
		$comp_id = intval($this->session->userdata('company_id')) ?: 1;
		$cc = array();
		if ($this->db->table_exists('erp_customer_credit')) {
			$cc = $this->db->get_where('erp_customer_credit', array('company_id' => $comp_id, 'customer_id' => $cid))->row_array() ?: array();
		}
		$credit_days = intval($cc['credit_days'] ?? 0);
		if ($credit_days <= 0) $credit_days = intval($c['limit_of_days'] ?? 0);
		if ($credit_days <= 0 && !empty($c['payment_terms']) && preg_match('/(\d+)/', $c['payment_terms'], $m_days)) {
			$credit_days = intval($m_days[1]);
		}
		if ($credit_days <= 0) $credit_days = 30;
		$credit_limit = floatval($cc['credit_limit'] ?? ($c['limit_of_dis'] ?? 0));

		// Dispatch Ageing Summary & Recent Dispatches
		$age_sum = array('b0_30' => 0, 'b31_60' => 0, 'b61_90' => 0, 'b90_plus' => 0, 'overdue_term' => 0, 'total_billed' => 0, 'bill_cnt' => 0, 'max_age' => 0);
		$recent_dispatches = array();
		if ($this->db->table_exists('dispatch')) {
			$as_row = $this->db->query("
				SELECT
					COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) <= 30 THEN CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) ELSE 0 END), 0) AS b0_30,
					COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) BETWEEN 31 AND 60 THEN CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) ELSE 0 END), 0) AS b31_60,
					COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) BETWEEN 61 AND 90 THEN CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) ELSE 0 END), 0) AS b61_90,
					COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) > 90 THEN CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) ELSE 0 END), 0) AS b90_plus,
					COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(), D.entry_date) > ? THEN CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) ELSE 0 END), 0) AS overdue_term,
					COALESCE(SUM(CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2))), 0) AS total_billed,
					COUNT(*) AS bill_cnt,
					COALESCE(MAX(DATEDIFF(CURDATE(), D.entry_date)), 0) AS max_age
				FROM dispatch D
				WHERE D.customer_id = ? AND COALESCE(D.is_it_cancel, 0) = 0
			", array($credit_days, $cid))->row_array();
			if (!empty($as_row)) $age_sum = $as_row;

			$recent_dispatches = $this->db->query("
				SELECT D.dispatch_id, D.dispatch_no, D.entry_date, D.payment_terms,
				       CAST(COALESCE(NULLIF(D.grandtotal,''),'0') AS DECIMAL(14,2)) AS amt,
				       DATEDIFF(CURDATE(), D.entry_date) AS age_days
				FROM dispatch D
				WHERE D.customer_id = ? AND COALESCE(D.is_it_cancel, 0) = 0
				ORDER BY D.entry_date DESC, D.dispatch_id DESC
				LIMIT 8
			", array($cid))->result_array();
		}

		$pending_rows = $this->db->query("
			SELECT B.schedule_id, B.customer_po, B.customer_po_date, A.to_date,
			       P.name AS pname, G.name AS grade_name,
			       CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2)) AS order_qty,
			       CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2)) AS send_qty
			FROM customer_schedule_details A
			INNER JOIN customer_schedule B ON B.schedule_id = A.schedule_id
			LEFT JOIN product P ON P.product_id = A.product_id
			LEFT JOIN product_grade G ON G.id = A.product_grade
			WHERE B.status = 'Active' AND B.customer_id = ?
			  AND CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.send_qty,''),'0') AS DECIMAL(12,2))
			ORDER BY A.to_date ASC, B.schedule_id DESC
			LIMIT 15
		", array($cid))->result_array();

		$phone_primary = trim((string)($c['con_mob1'] ?: $c['telphone']));
		$wa_raw = preg_replace('/[^0-9]/', '', (string)($c['whatsapp_no'] ?: $phone_primary));
		if (strlen($wa_raw) === 10) $wa_raw = '91' . $wa_raw;
		$tel_clean = preg_replace('/[^0-9+]/', '', $phone_primary);
		$mob2_clean = preg_replace('/[^0-9+]/', '', (string)($c['con_mob2'] ?? ''));

		$fmt_inr = function($val) {
			return function_exists('ind_num') ? ind_num(floatval($val), 0) : number_format(floatval($val), 0);
		};

		$h = '<div style="font-size:12px; color:var(--erp-text);">';
		$h .= '<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-2" style="border-bottom:1px solid var(--erp-border); gap:10px;">';
		$h .= '<div>';
		$h .= '<div style="font-size:16px; font-weight:800; color:var(--erp-text-strong);">' . htmlspecialchars($c['name']) . '</div>';
		$sub_bits = array_filter(array($c['customer_code'] ? ('Code: ' . $c['customer_code']) : '', $c['area_location'], $c['city'], $c['state']));
		if (!empty($sub_bits)) $h .= '<div style="font-size:11.5px; color:var(--erp-text-muted);">' . htmlspecialchars(implode(' • ', $sub_bits)) . '</div>';
		$h .= '</div>';
		$h .= '<div class="d-flex flex-wrap" style="gap:6px;">';
		if ($tel_clean !== '') {
			$h .= '<a href="tel:' . htmlspecialchars($tel_clean) . '" class="btn btn-sm font-weight-bold" style="background:#0284c7; color:#fff; border-radius:6px; font-size:11.5px; padding:4px 10px;">📞 Call ' . htmlspecialchars($phone_primary) . '</a>';
		}
		if ($wa_raw !== '') {
			$wa_msg = rawurlencode('Hello ' . $c['name'] . ', regarding your pending Wire Rope / Strand order schedule.');
			$h .= '<a href="https://wa.me/' . htmlspecialchars($wa_raw) . '?text=' . $wa_msg . '" target="_blank" class="btn btn-sm font-weight-bold" style="background:#16a34a; color:#fff; border-radius:6px; font-size:11.5px; padding:4px 10px;">💬 WhatsApp</a>';
		}
		$h .= '</div></div>';

		// Contact Person 1, Contact Person 2 & Commercial Info (3 clean cards)
		$h .= '<div class="row">';
		$h .= '<div class="col-md-4 mb-2"><div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-top:3px solid #0284c7; border-radius:8px; padding:9px 11px; height:100%;">';
		$h .= '<div style="font-size:10.5px; font-weight:800; text-transform:uppercase; color:#0284c7; margin-bottom:5px;">Contact Person 1</div>';
		$h .= '<div><b>Name:</b> ' . htmlspecialchars($c['con_name1'] ?: '—') . '</div>';
		$h .= '<div><b>Designation:</b> ' . htmlspecialchars($c['designation1'] ?: '—') . '</div>';
		$h .= '<div><b>Mobile:</b> ' . (!empty($c['con_mob1']) ? '<a href="tel:' . htmlspecialchars(preg_replace('/[^0-9+]/', '', $c['con_mob1'])) . '" style="font-weight:700; color:var(--erp-cyan);">' . htmlspecialchars($c['con_mob1']) . '</a>' : '—') . '</div>';
		$h .= '<div><b>Office Tel:</b> ' . (!empty($c['telphone']) ? '<a href="tel:' . htmlspecialchars(preg_replace('/[^0-9+]/', '', $c['telphone'])) . '" style="color:var(--erp-cyan);">' . htmlspecialchars($c['telphone']) . '</a>' : '—') . '</div>';
		$h .= '<div><b>WhatsApp:</b> ' . htmlspecialchars($c['whatsapp_no'] ?: '—') . '</div>';
		$h .= '<div><b>Email:</b> ' . (!empty($c['con_email1'] ?: $c['email']) ? '<a href="mailto:' . htmlspecialchars($c['con_email1'] ?: $c['email']) . '" style="color:var(--erp-cyan); word-break:break-all;">' . htmlspecialchars($c['con_email1'] ?: $c['email']) . '</a>' : '—') . '</div>';
		$h .= '</div></div>';

		$h .= '<div class="col-md-4 mb-2"><div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-top:3px solid #7c3aed; border-radius:8px; padding:9px 11px; height:100%;">';
		$h .= '<div style="font-size:10.5px; font-weight:800; text-transform:uppercase; color:#7c3aed; margin-bottom:5px;">Contact Person 2</div>';
		$h .= '<div><b>Name:</b> ' . htmlspecialchars($c['con_name2'] ?: '—') . '</div>';
		$h .= '<div><b>Designation:</b> ' . htmlspecialchars($c['designation2'] ?: '—') . '</div>';
		$h .= '<div><b>Mobile:</b> ' . ($mob2_clean !== '' ? '<a href="tel:' . htmlspecialchars($mob2_clean) . '" style="font-weight:700; color:var(--erp-cyan);">' . htmlspecialchars($c['con_mob2']) . '</a>' : '—') . '</div>';
		$h .= '<div><b>Email:</b> ' . (!empty($c['con_email2']) ? '<a href="mailto:' . htmlspecialchars($c['con_email2']) . '" style="color:var(--erp-cyan); word-break:break-all;">' . htmlspecialchars($c['con_email2']) . '</a>' : '—') . '</div>';
		$h .= '</div></div>';

		$h .= '<div class="col-md-4 mb-2"><div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-top:3px solid #e37209; border-radius:8px; padding:9px 11px; height:100%;">';
		$h .= '<div style="font-size:10.5px; font-weight:800; text-transform:uppercase; color:var(--erp-accent-text); margin-bottom:5px;">Commercial &amp; Terms</div>';
		$h .= '<div><b>GSTIN:</b> <span style="font-family:monospace; font-weight:700;">' . htmlspecialchars($c['gst_no'] ?: '—') . '</span></div>';
		$h .= '<div><b>Payment Term:</b> <b style="color:var(--erp-text-strong);">' . htmlspecialchars($c['payment_terms'] ?: ($credit_days . ' Days')) . '</b> <span style="font-size:10.5px; color:var(--erp-text-muted);">(' . $credit_days . 'd limit)</span></div>';
		if ($credit_limit > 0) $h .= '<div><b>Credit Limit:</b> ₹' . $fmt_inr($credit_limit) . '</div>';
		$h .= '<div><b>Transporter:</b> ' . htmlspecialchars($c['transporter_name'] ?: '—') . '</div>';
		$addr = trim(implode(', ', array_filter(array($c['address'], $c['city'], $c['state'], $c['zip']))));
		$h .= '<div><b>Address:</b> <span style="color:var(--erp-text-muted);">' . htmlspecialchars($addr ?: '—') . '</span></div>';
		$h .= '</div></div>';
		$h .= '</div>';

		// Payment Term & Dispatch Ageing Strip
		$over_amt = floatval($age_sum['overdue_term']);
		$h .= '<div class="mt-2 p-2" style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px;">';
		$h .= '<div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap:6px;">';
		$h .= '<span style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--erp-accent-text);">Dispatch Ageing (Term: ' . $credit_days . ' Days &bull; ' . intval($age_sum['bill_cnt']) . ' Bill(s))</span>';
		$h .= '<span style="font-size:11px; font-weight:800; color:' . ($over_amt > 0 ? 'var(--erp-red)' : 'var(--erp-green)') . ';">' . ($over_amt > 0 ? ('⚠ Overdue (&gt;' . $credit_days . 'd): ₹' . $fmt_inr($over_amt)) : '✓ All Within ' . $credit_days . 'd Term') . '</span>';
		$h .= '</div>';
		$h .= '<div class="d-flex flex-wrap" style="gap:6px;">';
		$buckets = array(
			array('lbl' => '0–30 Days', 'val' => $age_sum['b0_30'], 'col' => 'var(--erp-green)'),
			array('lbl' => '31–60 Days', 'val' => $age_sum['b31_60'], 'col' => 'var(--erp-amber)'),
			array('lbl' => '61–90 Days', 'val' => $age_sum['b61_90'], 'col' => '#ea580c'),
			array('lbl' => '90+ Days', 'val' => $age_sum['b90_plus'], 'col' => 'var(--erp-red)'),
			array('lbl' => 'Total Billed', 'val' => $age_sum['total_billed'], 'col' => 'var(--erp-text-strong)'),
		);
		foreach ($buckets as $bk) {
			$h .= '<div style="flex:1; min-width:105px; background:var(--erp-surface); border:1px solid var(--erp-border); border-radius:6px; padding:5px 8px; text-align:center;">';
			$h .= '<div style="font-size:9.5px; color:var(--erp-text-muted); font-weight:700; text-transform:uppercase;">' . $bk['lbl'] . '</div>';
			$h .= '<div style="font-size:13px; font-weight:800; color:' . $bk['col'] . ';">₹' . $fmt_inr($bk['val']) . '</div>';
			$h .= '</div>';
		}
		$h .= '</div>';

		if (!empty($recent_dispatches)) {
			$h .= '<div class="table-responsive mt-2"><table class="table table-sm table-bordered mb-0" style="font-size:11px;">';
			$h .= '<thead><tr style="background:var(--erp-surface);"><th>Invoice / Dispatch #</th><th class="text-center">Dispatch Date</th><th class="text-right">Bill Amt (₹)</th><th class="text-center">Age (Days)</th><th class="text-center">Term Status (' . $credit_days . 'd)</th></tr></thead><tbody>';
			foreach ($recent_dispatches as $rd) {
				$age = max(0, intval($rd['age_days']));
				$is_ov = ($age > $credit_days);
				$st_badge = $is_ov
					? '<span style="background:var(--erp-red-soft,rgba(239,68,68,0.16)); color:var(--erp-red); padding:1px 6px; border-radius:4px; font-weight:700;">Overdue +' . ($age - $credit_days) . 'd</span>'
					: '<span style="background:var(--erp-green-soft,rgba(34,197,94,0.14)); color:var(--erp-green); padding:1px 6px; border-radius:4px; font-weight:700;">Within Term (' . ($credit_days - $age) . 'd left)</span>';
				$h .= '<tr>';
				$h .= '<td><b>#' . htmlspecialchars($rd['dispatch_no'] ?: $rd['dispatch_id']) . '</b></td>';
				$h .= '<td class="text-center">' . (!empty($rd['entry_date']) && $rd['entry_date'] !== '0000-00-00' ? date('d M Y', strtotime($rd['entry_date'])) : '—') . '</td>';
				$h .= '<td class="text-right" style="font-weight:700;">₹' . $fmt_inr($rd['amt']) . '</td>';
				$h .= '<td class="text-center" style="font-weight:800; color:' . ($is_ov ? 'var(--erp-red)' : 'var(--erp-text-strong)') . ';">' . $age . ' d</td>';
				$h .= '<td class="text-center">' . $st_badge . '</td>';
				$h .= '</tr>';
			}
			$h .= '</tbody></table></div>';
		}
		$h .= '</div>';

		if (!empty($pending_rows)) {
			$h .= '<div class="mt-2"><div style="font-size:11px; font-weight:800; text-transform:uppercase; color:var(--erp-accent-text); margin-bottom:6px;">Pending Orders (' . count($pending_rows) . ')</div>';
			$h .= '<div class="table-responsive"><table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">';
			$h .= '<thead><tr style="background:var(--erp-surface-2);"><th>PO No</th><th>Product</th><th class="text-center">Grade</th><th class="text-right">Pending (Kg)</th><th class="text-center">Due Date</th></tr></thead><tbody>';
			foreach ($pending_rows as $pr) {
				$rem = max(0, round(floatval($pr['order_qty']) - floatval($pr['send_qty']), 2));
				$h .= '<tr>';
				$h .= '<td><b>' . htmlspecialchars($pr['customer_po'] ?: ('SCH-' . $pr['schedule_id'])) . '</b></td>';
				$h .= '<td>' . htmlspecialchars($pr['pname'] ?: '—') . '</td>';
				$h .= '<td class="text-center">' . htmlspecialchars($pr['grade_name'] ?: '—') . '</td>';
				$h .= '<td class="text-right" style="font-weight:700; color:var(--erp-red);">' . number_format($rem, 2) . '</td>';
				$h .= '<td class="text-center">' . (!empty($pr['to_date']) && $pr['to_date'] !== '0000-00-00' ? date('d M Y', strtotime($pr['to_date'])) : '—') . '</td>';
				$h .= '</tr>';
			}
			$h .= '</tbody></table></div></div>';
		}
		$h .= '</div>';
		echo $h;
	}

	// Day-by-Day Monthly Production & Dispatch Ledger Popup for any Item (Day 1..Last Day)
	public function item_monthly_ledger()
	{
		$pid = intval($this->input->get_post('product_id'));
		$cid = intval($this->input->get_post('customer_id'));
		$month = trim((string)$this->input->get_post('month'));
		if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
			$month = date('Y-m');
		}
		if ($pid <= 0) {
			echo '<div class="p-3 text-danger">Invalid Product ID.</div>';
			return;
		}
		$prod = $this->db->where('product_id', $pid)->get('product')->row_array();
		$pname = !empty($prod['name']) ? $prod['name'] : ('Product #' . $pid);

		$customers = $this->db->query("SELECT id, name FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
		$cust_name = 'Selected Customer';
		foreach ($customers as $cr) {
			if (intval($cr['id']) === $cid) { $cust_name = $cr['name']; break; }
		}

		$m_start = $month . '-01';
		$days_in_month = intval(date('t', strtotime($m_start)));
		$m_end = $month . '-' . str_pad((string)$days_in_month, 2, '0', STR_PAD_LEFT);

		// 1. Daily FG Production from production_entry
		$prod_by_day = array();
		$prod_rows = $this->db->query("
			SELECT pe.entry_date, COALESCE(SUM(pe.total_qty), 0) AS qty
			FROM production_entry pe
			LEFT JOIN production_plan pp ON pp.plan_id = pe.plan_id
			LEFT JOIN product_design pd ON pd.id = pe.design_id
			WHERE pe.entry_date BETWEEN ? AND ?
			  AND COALESCE(pe.stock_target, 'FG') = 'FG'
			  AND (
			      pp.out_product_id = ?
			      OR pd.fg_product_id = ?
			      OR (COALESCE(pe.plan_id, 0) = 0 AND COALESCE(pe.design_id, 0) = 0 AND LOWER(pe.spec_label) LIKE CONCAT(LOWER(?), '%'))
			  )
			GROUP BY pe.entry_date
		", array($m_start, $m_end, $pid, $pid, $pname))->result_array();
		foreach ($prod_rows as $pr) {
			$prod_by_day[$pr['entry_date']] = floatval($pr['qty']);
		}

		// 2. Daily Dispatch split: This Customer vs Other Customers
		$disp_cust_day = array();
		$disp_other_day = array();
		$disp_rows = $this->db->query("
			SELECT d.entry_date, d.customer_id, COALESCE(SUM(CAST(COALESCE(NULLIF(dd.qty,''),'0') AS DECIMAL(12,2))), 0) AS qty
			FROM dispatch_details dd
			INNER JOIN dispatch d ON d.dispatch_id = dd.dispatch_id
			WHERE COALESCE(d.is_it_cancel, 0) = 0
			  AND dd.product_id = ?
			  AND d.entry_date BETWEEN ? AND ?
			GROUP BY d.entry_date, d.customer_id
		", array($pid, $m_start, $m_end))->result_array();
		foreach ($disp_rows as $dr) {
			$dt = $dr['entry_date'];
			$q = floatval($dr['qty']);
			if ($cid > 0 && intval($dr['customer_id']) === $cid) {
				$disp_cust_day[$dt] = ($disp_cust_day[$dt] ?? 0.0) + $q;
			} else {
				$disp_other_day[$dt] = ($disp_other_day[$dt] ?? 0.0) + $q;
			}
		}

		// 3. Ready FG Stock
		$fg_row = $this->db->query("SELECT COALESCE(SUM(weight), 0) AS fg_kg FROM stock WHERE stock_dept = 'FG' AND product_id = ? AND weight > 0", array($pid))->row_array();
		$fg_stock = floatval($fg_row['fg_kg'] ?? 0);

		$tot_prod = 0.0; $tot_cust = 0.0; $tot_other = 0.0; $tot_disp = 0.0;
		for ($d = 1; $d <= $days_in_month; $d++) {
			$ymd = $month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
			$p_q = $prod_by_day[$ymd] ?? 0.0;
			$c_q = $disp_cust_day[$ymd] ?? 0.0;
			$o_q = $disp_other_day[$ymd] ?? 0.0;
			$tot_prod += $p_q;
			$tot_cust += $c_q;
			$tot_other += $o_q;
			$tot_disp += ($c_q + $o_q);
		}

		$h = '<div style="font-size:12px; color:var(--erp-text);">';
		// Filter Bar inside modal
		$h .= '<div class="d-flex flex-wrap align-items-center justify-content-between mb-2 p-2" style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; gap:8px;">';
		$h .= '<div class="d-flex flex-wrap align-items-center" style="gap:8px;">';
		$h .= '<label class="mb-0" style="font-size:11px; font-weight:700; color:var(--erp-text-muted);">Month:</label>';
		$h .= '<input type="month" id="il_month_inp" class="form-control form-control-sm" style="width:145px; font-size:11.5px;" value="' . htmlspecialchars($month) . '" onchange="reloadSchItemLedger()">';
		$h .= '<label class="mb-0 ml-1" style="font-size:11px; font-weight:700; color:var(--erp-text-muted);">Customer:</label>';
		$h .= '<select id="il_cust_sel" class="form-control form-control-sm" style="width:200px; font-size:11.5px;" onchange="reloadSchItemLedger()">';
		$h .= '<option value="0">-- All Customers (None Selected) --</option>';
		foreach ($customers as $cr) {
			$sel = (intval($cr['id']) === $cid) ? ' selected' : '';
			$h .= '<option value="' . intval($cr['id']) . '"' . $sel . '>' . htmlspecialchars($cr['name']) . '</option>';
		}
		$h .= '</select>';
		$h .= '</div>';
		$h .= '<div style="font-size:11.5px; font-weight:700; color:var(--erp-green);">Ready FG Stock: ' . number_format($fg_stock, 2) . ' Kg</div>';
		$h .= '</div>';

		// KPI Strip
		$h .= '<div class="d-flex flex-wrap mb-2" style="gap:8px;">';
		$h .= '<div style="flex:1; min-width:140px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-left:3px solid #38bdf8; border-radius:7px; padding:7px 10px;"><div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700;">Month Production</div><div style="font-size:15px; font-weight:800; color:var(--erp-cyan);">' . number_format($tot_prod, 2) . ' Kg</div></div>';
		$h .= '<div style="flex:1; min-width:140px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-left:3px solid #22c55e; border-radius:7px; padding:7px 10px;"><div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700;">Dispatch (' . htmlspecialchars($cid > 0 ? $cust_name : 'This Cust') . ')</div><div style="font-size:15px; font-weight:800; color:var(--erp-green);">' . number_format($tot_cust, 2) . ' Kg</div></div>';
		$h .= '<div style="flex:1; min-width:140px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-left:3px solid #f59e0b; border-radius:7px; padding:7px 10px;"><div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700;">Dispatch (Other Cust)</div><div style="font-size:15px; font-weight:800; color:var(--erp-amber);">' . number_format($tot_other, 2) . ' Kg</div></div>';
		$h .= '<div style="flex:1; min-width:140px; background:var(--erp-surface-2); border:1px solid var(--erp-border); border-left:3px solid #e37209; border-radius:7px; padding:7px 10px;"><div style="font-size:10px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700;">Total Dispatch</div><div style="font-size:15px; font-weight:800; color:var(--erp-accent-text);">' . number_format($tot_disp, 2) . ' Kg</div></div>';
		$h .= '</div>';

		// Day 1 to Last Day Table
		$h .= '<div class="table-responsive" style="max-height:54vh; overflow-y:auto; border:1px solid var(--erp-border); border-radius:7px;">';
		$h .= '<table class="table table-sm table-bordered mb-0" style="font-size:11.5px;">';
		$h .= '<thead style="position:sticky; top:0; z-index:2; background:var(--erp-surface-2);"><tr>';
		$h .= '<th style="width:110px;">Date</th>';
		$h .= '<th style="width:55px;" class="text-center">Day</th>';
		$h .= '<th class="text-right">Production (Kg)</th>';
		$h .= '<th class="text-right">Dispatch to ' . htmlspecialchars($cid > 0 ? $cust_name : 'This Customer') . ' (Kg)</th>';
		$h .= '<th class="text-right">Dispatch to Other Customers (Kg)</th>';
		$h .= '<th class="text-right">Total Dispatch (Kg)</th>';
		$h .= '</tr></thead><tbody>';

		$today_ymd = date('Y-m-d');
		for ($d = 1; $d <= $days_in_month; $d++) {
			$ymd = $month . '-' . str_pad((string)$d, 2, '0', STR_PAD_LEFT);
			$ts = strtotime($ymd);
			$p_q = $prod_by_day[$ymd] ?? 0.0;
			$c_q = $disp_cust_day[$ymd] ?? 0.0;
			$o_q = $disp_other_day[$ymd] ?? 0.0;
			$t_q = $c_q + $o_q;
			$has_act = ($p_q > 0 || $t_q > 0);
			$is_today = ($ymd === $today_ymd);
			$row_bg = $has_act ? 'background:rgba(56,189,248,0.08);' : ($is_today ? 'background:rgba(227,114,9,0.07);' : '');

			$h .= '<tr style="' . $row_bg . '">';
			$h .= '<td style="font-weight:' . ($has_act || $is_today ? '700' : '500') . '; white-space:nowrap;">' . date('d M Y', $ts) . ($is_today ? ' <span style="font-size:9.5px; color:var(--erp-accent-text); font-weight:800;">(Today)</span>' : '') . '</td>';
			$h .= '<td class="text-center" style="color:var(--erp-text-muted);">' . date('D', $ts) . '</td>';
			$h .= '<td class="text-right" style="' . ($p_q > 0 ? 'font-weight:700; color:var(--erp-cyan);' : 'color:var(--erp-text-muted);') . '">' . ($p_q > 0 ? number_format($p_q, 2) : '—') . '</td>';
			$h .= '<td class="text-right" style="' . ($c_q > 0 ? 'font-weight:700; color:var(--erp-green);' : 'color:var(--erp-text-muted);') . '">' . ($c_q > 0 ? number_format($c_q, 2) : '—') . '</td>';
			$h .= '<td class="text-right" style="' . ($o_q > 0 ? 'font-weight:700; color:var(--erp-amber);' : 'color:var(--erp-text-muted);') . '">' . ($o_q > 0 ? number_format($o_q, 2) : '—') . '</td>';
			$h .= '<td class="text-right" style="' . ($t_q > 0 ? 'font-weight:800; color:var(--erp-text-strong);' : 'color:var(--erp-text-muted);') . '">' . ($t_q > 0 ? number_format($t_q, 2) : '—') . '</td>';
			$h .= '</tr>';
		}

		$h .= '</tbody><tfoot style="position:sticky; bottom:0; background:var(--erp-surface-2); font-weight:800;"><tr>';
		$h .= '<td colspan="2" class="text-right">MONTH TOTAL:</td>';
		$h .= '<td class="text-right" style="color:var(--erp-cyan);">' . number_format($tot_prod, 2) . '</td>';
		$h .= '<td class="text-right" style="color:var(--erp-green);">' . number_format($tot_cust, 2) . '</td>';
		$h .= '<td class="text-right" style="color:var(--erp-amber);">' . number_format($tot_other, 2) . '</td>';
		$h .= '<td class="text-right" style="color:var(--erp-accent-text);">' . number_format($tot_disp, 2) . '</td>';
		$h .= '</tr></tfoot></table></div></div>';
		echo $h;
	}

}//close class
