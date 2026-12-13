<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Supplier extends CI_Controller {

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
	
	
	//checking fun_supplier_gst is exits or not
	public function fun_supplier_gst()
	{
		if(isset($_REQUEST['gst']) and strlen($_REQUEST['gst'])>0)
		{
			$gst=$_REQUEST['gst'];
			$res = $this->Suppliermodel->check_supplier_gst($gst);
			if(isset($res) and !empty($res))
			{
				echo "TRUE";
			}
		}
	}//function close


	//checking supplier gst type like he is in igst or cgst / sgst
	public function fun_get_supplier_gst_type()
	{
		if(isset($_REQUEST['id']) and strlen($_REQUEST['id'])>0)
		{
			$id = $_REQUEST['id'];
			echo $this->Suppliermodel->get_supplier_gst_type($id);
		}
	}//function close


	//geting supplier basic details at new po entry
	public function get_supplier_basic_details()
	{
		if(isset($_REQUEST['id']) and strlen($_REQUEST['id'])>0)
		{
			$id = $_REQUEST['id'];
			$res = $this->Suppliermodel->get_supplier_with_id($id);
			if (empty($res)) {
				echo '';
				return;
			}
			$s = $res[0];
			$gst_type = $this->Suppliermodel->get_supplier_gst_type($id);
			$sup_email = !empty($s['email']) ? $s['email'] : (isset($s['con_email1']) ? $s['con_email1'] : '');
			$sup_prod_type = isset($s['product_type']) ? $s['product_type'] : '';
			if ($sup_prod_type === 'Raw Material') {
				$sup_prod_type = 'RM';
			}
			echo implode('~', array(
				$gst_type,
				isset($s['payment_terms']) ? $s['payment_terms'] : '',
				isset($s['del_place']) ? $s['del_place'] : '',
				isset($s['mod_of_dis']) ? $s['mod_of_dis'] : '',
				isset($s['gst_no']) ? $s['gst_no'] : '',
				isset($s['gst_type']) ? $s['gst_type'] : 'Regular',
				isset($s['state']) ? $s['state'] : '',
				isset($s['con_name1']) ? $s['con_name1'] : '',
				isset($s['con_mob1']) ? $s['con_mob1'] : '',
				$sup_email,
				isset($s['credit_days']) ? $s['credit_days'] : '0',
				$sup_prod_type,
				isset($s['city']) ? $s['city'] : '',
			));
		}
	}//function close


	public function add()
	{
		$result['state']=$this->Base->get_all_state();
		$result['ledger'] = array();
		$curr_type = '';
		$selected_cat_id = '';

		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Suppliermodel->get_supplier_with_id($id);
			$result['ledger'] = $this->db->get_where('acc_ledgers', array('supplier_id' => $id))->row_array();

			if (!empty($result['res2'])) {
				$row = $result['res2'][0];
				$selected_cat_id = isset($row['category_id']) ? trim($row['category_id']) : '';
				if (isset($row['product_type']) && $row['product_type'] != '') {
					$curr_type = ($row['product_type'] == 'Raw Material') ? 'RM' : $row['product_type'];
				}
			}
		}//strlen

		$result['curr_product_type'] = $curr_type;
		if ($curr_type !== '') {
			$this->db->select('category_id, name, product_type');
			$this->db->from('category');
			$this->db->where('status', 'Active');
			$this->db->where('product_type', $curr_type);
			$this->db->order_by('name', 'ASC');
			$categories = $this->db->get()->result_array();

			if (!empty($selected_cat_id)) {
				$found = false;
				foreach ($categories as $cat) {
					if ((string)$cat['category_id'] === (string)$selected_cat_id) {
						$found = true;
						break;
					}
				}
				if (!$found) {
					$sel = $this->db->select('category_id, name, product_type')
						->from('category')
						->where('category_id', $selected_cat_id)
						->get()
						->row_array();
					if (!empty($sel)) {
						$categories[] = $sel;
					}
				}
			}
			$result['category'] = $categories;
		} else {
			$result['category'] = array();
		}

		$this->load->view('supplier/entry',$result);
	}//function close

	
	

	public function save()
	{
		
		$today=date("Y-m-d H:i:s");
		$login_username=$this->session->userdata('login_emp_id');
		
		$gst = isset($_REQUEST['gst']) ? strtoupper(trim($_REQUEST['gst'])) : '';
		$gst_type = isset($_REQUEST['gst_type']) && trim($_REQUEST['gst_type']) !== '' ? trim($_REQUEST['gst_type']) : 'Regular';
		if ($gst_type === 'Unregistered') {
			$gst = '';
		}
		$type = isset($_REQUEST['type']) ? trim($_REQUEST['type']) : '';
		$product_type = isset($_REQUEST['product_type']) ? trim($_REQUEST['product_type']) : '';
		$category_id = isset($_REQUEST['category_id']) ? trim($_REQUEST['category_id']) : '';
		$name = isset($_REQUEST['name']) ? trim($_REQUEST['name']) : '';
		$approved_no = isset($_REQUEST['approved_no']) ? trim($_REQUEST['approved_no']) : '';
		$telphone = isset($_REQUEST['telphone']) ? trim($_REQUEST['telphone']) : '';
		$email = isset($_REQUEST['email']) ? trim($_REQUEST['email']) : '';
		$state = isset($_REQUEST['state']) ? trim($_REQUEST['state']) : '';
		$city = isset($_REQUEST['city']) ? trim($_REQUEST['city']) : '';
		$address = isset($_REQUEST['address']) ? trim($_REQUEST['address']) : '';
		$country = isset($_REQUEST['country']) ? trim($_REQUEST['country']) : '';
		$zip = isset($_REQUEST['zip']) ? trim($_REQUEST['zip']) : '';

		$pan_no = isset($_REQUEST['pan_no']) ? strtoupper(trim($_REQUEST['pan_no'])) : '';
		$msme_no = isset($_REQUEST['msme_no']) ? strtoupper(trim($_REQUEST['msme_no'])) : '';
		$tds_applicable = (isset($_REQUEST['tds_applicable']) && $_REQUEST['tds_applicable'] == '1') ? 1 : 0;
		$tds_percent = ($tds_applicable === 1 && isset($_REQUEST['tds_percent']) && $_REQUEST['tds_percent'] !== '') ? floatval($_REQUEST['tds_percent']) : 0.00;
		
		$con_name1 = isset($_REQUEST['con_name1']) ? trim($_REQUEST['con_name1']) : '';
		$con_mob1 = isset($_REQUEST['con_mob1']) ? trim($_REQUEST['con_mob1']) : '';
		$con_email1 = isset($_REQUEST['con_email1']) ? trim($_REQUEST['con_email1']) : '';
		$designation1 = isset($_REQUEST['designation1']) ? trim($_REQUEST['designation1']) : '';
		
		$con_name2 = isset($_REQUEST['con_name2']) ? trim($_REQUEST['con_name2']) : '';
		$con_mob2 = isset($_REQUEST['con_mob2']) ? trim($_REQUEST['con_mob2']) : '';
		$con_email2 = isset($_REQUEST['con_email2']) ? trim($_REQUEST['con_email2']) : '';
		$designation2 = isset($_REQUEST['designation2']) ? trim($_REQUEST['designation2']) : '';
		
		$payment_terms = isset($_REQUEST['payment_terms']) ? trim($_REQUEST['payment_terms']) : '';
		$credit_days = (isset($_REQUEST['credit_days']) && $_REQUEST['credit_days'] !== '') ? intval($_REQUEST['credit_days']) : 0;
		$credit_limit = (isset($_REQUEST['credit_limit']) && $_REQUEST['credit_limit'] !== '') ? floatval($_REQUEST['credit_limit']) : 0.00;
		$del_place = isset($_REQUEST['del_place']) ? trim($_REQUEST['del_place']) : '';
		$mod_of_dis = isset($_REQUEST['mod_of_dis']) ? trim($_REQUEST['mod_of_dis']) : '';
		$logistrick = isset($_REQUEST['logistrick']) ? trim($_REQUEST['logistrick']) : '';

		$bank_name = isset($_REQUEST['bank_name']) ? trim($_REQUEST['bank_name']) : '';
		$bank_acc_holder = isset($_REQUEST['bank_acc_holder']) ? trim($_REQUEST['bank_acc_holder']) : '';
		$bank_acc_no = isset($_REQUEST['bank_acc_no']) ? trim($_REQUEST['bank_acc_no']) : '';
		$bank_ifsc = isset($_REQUEST['bank_ifsc']) ? strtoupper(trim($_REQUEST['bank_ifsc'])) : '';
		$bank_branch = isset($_REQUEST['bank_branch']) ? trim($_REQUEST['bank_branch']) : '';

		$opening_balance = (isset($_REQUEST['opening_balance']) && $_REQUEST['opening_balance'] !== '') ? floatval($_REQUEST['opening_balance']) : 0.00;
		$opening_type = (isset($_REQUEST['opening_type']) && in_array($_REQUEST['opening_type'], array('Dr', 'Cr'), true)) ? $_REQUEST['opening_type'] : 'Cr';

		$active = isset($_REQUEST['active']) ? trim($_REQUEST['active']) : 'Active';

		if ($name === '') {
			echo "Not Save. Try Again. No Data Found.";
			return;
		}
		if ($gst_type !== 'Unregistered' && $gst === '') {
			echo "Not Save. Enter GST Number or select Unregistered.";
			return;
		}
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']))
		{
			if ($gst !== '') {
				$gst_chk = $this->db->get_where('supplier', array('gst_no' => $gst))->row_array();
				if (!empty($gst_chk)) {
					echo "Not Save. $gst GST NO Already Available";
					return;
				}
			}

			if(strlen($approved_no)>0)
			{
				$app_chk = $this->db->get_where('supplier', array('approved_no' => $approved_no))->row_array();
				if(!empty($app_chk))
				{
					echo "Not Save. $approved_no Approved NO Already Available";
					return;
				}
			}

			$data=array(
				'type'            => $type,
				'product_type'    => $product_type,
				'category_id'     => $category_id,
				'name'            => $name,
				'approved_no'     => $approved_no,
				'telphone'        => $telphone,
				'email'           => $email,
				'address'         => $address,
				'city'            => $city,
				'state'           => $state,
				'country'         => $country,
				'zip'             => $zip,
				'gst_no'          => $gst,
				'gst_type'        => $gst_type,
				'pan_no'          => $pan_no,
				'msme_no'         => $msme_no,
				'tds_applicable'  => $tds_applicable,
				'tds_percent'     => $tds_percent,
				'con_name1'       => $con_name1,
				'con_mob1'        => $con_mob1,
				'con_email1'      => $con_email1,
				'designation1'    => $designation1,
				'con_name2'       => $con_name2,
				'con_mob2'        => $con_mob2,
				'con_email2'      => $con_email2,
				'designation2'    => $designation2,
				'payment_terms'   => $payment_terms,
				'credit_days'     => $credit_days,
				'credit_limit'    => $credit_limit,
				'del_place'       => $del_place,
				'mod_of_dis'      => $mod_of_dis,
				'logistrick'      => $logistrick,
				'bank_name'       => $bank_name,
				'bank_acc_holder' => $bank_acc_holder,
				'bank_acc_no'     => $bank_acc_no,
				'bank_ifsc'       => $bank_ifsc,
				'bank_branch'     => $bank_branch,
				'save_by'         => (string)$login_username,
				'save_date'       => $today,
				'status'          => $active,
			);
			$sup_id=$this->Mymodel->insertdata_withid('supplier',$data);
			if ($sup_id > 0) {
				$ledger_data = array(
					'name' => NULL,
					'group_id' => 8, // Sundry Creditors
					'opening_balance' => $opening_balance,
					'opening_type' => $opening_type,
					'supplier_id' => $sup_id,
					'description' => 'Auto-created supplier account'
				);
				$this->db->insert('acc_ledgers', $ledger_data);
			}
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		else
		{
			$id=$_REQUEST['id'];
			if ($gst !== '') {
				$gst_chk = $this->db->get_where('supplier', array('gst_no' => $gst))->row_array();
				if (!empty($gst_chk) && (string)$gst_chk['id'] !== (string)$id) {
					echo "Not Save. $gst GST NO Already Available";
					return;
				}
			}

			if(strlen($approved_no)>0)
			{
				$app_chk = $this->db->get_where('supplier', array('approved_no' => $approved_no))->row_array();
				if(!empty($app_chk) && (string)$app_chk['id'] !== (string)$id)
				{
					echo "Not Save. $approved_no Approved NO Already Available";
					return;
				}
			}

			$data=array(
				'type'            => $type,
				'product_type'    => $product_type,
				'category_id'     => $category_id,
				'name'            => $name,
				'approved_no'     => $approved_no,
				'telphone'        => $telphone,
				'email'           => $email,
				'address'         => $address,
				'city'            => $city,
				'state'           => $state,
				'country'         => $country,
				'zip'             => $zip,
				'gst_no'          => $gst,
				'gst_type'        => $gst_type,
				'pan_no'          => $pan_no,
				'msme_no'         => $msme_no,
				'tds_applicable'  => $tds_applicable,
				'tds_percent'     => $tds_percent,
				'con_name1'       => $con_name1,
				'con_mob1'        => $con_mob1,
				'con_email1'      => $con_email1,
				'designation1'    => $designation1,
				'con_name2'       => $con_name2,
				'con_mob2'        => $con_mob2,
				'con_email2'      => $con_email2,
				'designation2'    => $designation2,
				'payment_terms'   => $payment_terms,
				'credit_days'     => $credit_days,
				'credit_limit'    => $credit_limit,
				'del_place'       => $del_place,
				'mod_of_dis'      => $mod_of_dis,
				'logistrick'      => $logistrick,
				'bank_name'       => $bank_name,
				'bank_acc_holder' => $bank_acc_holder,
				'bank_acc_no'     => $bank_acc_no,
				'bank_ifsc'       => $bank_ifsc,
				'bank_branch'     => $bank_branch,
				'update_by'       => (string)$login_username,
				'update_date'     => $today,
				'status'          => $active,
			);
			$where=array('id'=>"$id");   
			$this->Mymodel->update('supplier',$data,$where);

			$existing_ledger = $this->db->get_where('acc_ledgers', array('supplier_id' => $id))->row_array();
			if (empty($existing_ledger)) {
				$ledger_data = array(
					'name' => NULL,
					'group_id' => 8, // Sundry Creditors
					'opening_balance' => $opening_balance,
					'opening_type' => $opening_type,
					'supplier_id' => $id,
					'description' => 'Auto-created supplier account'
				);
				$this->db->insert('acc_ledgers', $ledger_data);
			} else {
				$this->db->where('id', $existing_ledger['id'])->update('acc_ledgers', array(
					'opening_balance' => $opening_balance,
					'opening_type' => $opening_type
				));
			}
			echo "Update";
		}//update
	}//function close
	
	
	
	
	
	//supplier->list search
	public function list()
	{
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['type'])){$type=$_REQUEST['type'];$where.=" and  type='$type'   ";}
			if(!empty($_REQUEST['name'])){$name=$_REQUEST['name'];$where.=" and  name like '%$name%'   ";}
			if(!empty($_REQUEST['city'])){$city=$_REQUEST['city'];$where.=" and  city='$city'   ";}
			$where.=" ORDER by name ASC ";
			$result['res2'] = $this->Suppliermodel->get_all_supplier_with_search($where);
			$this->load->view('supplier/show_table',$result);
		}
		else
		{
			$where = " and id!='' ORDER by name ASC ";
			$result['res2'] = $this->Suppliermodel->get_all_supplier_with_search($where);
			$this->load->view('supplier/show',$result);
		}
	}//function close
	
	
	
	  
	  
	  
	  
	  
	  
	  
	public function supplier_rate_list()
	{
	 	if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['sup']=$id;
			
			//----name
			$query=" SELECT name FROM supplier WHERE id='$id' ";
			$out8=$this->Mymodel->query1($query);
			$result['cname']=$out8[0]['name'];
			
			$query=" SELECT `product_id` FROM `product_invoice_entry_details` WHERE `supplier_id`='$id' GROUP by `product_id` ";
			$result['out4']=$this->Mymodel->query1($query);
			
			$this->load->view('supplier/supplier_rate_list',$result);
			
			
		}//if 3 exits
		else
		{
			echo "NO Id Found";
		}
		
	}//function close
	
	
	
	
	
	
	
	  
	public function supplier_pcc()
	{
	 	$query=" SELECT * FROM company_setting WHERE id='16' ";
		$result['res2']=$this->Mymodel->query1($query);
		
		$this->load->view('supplier/supplier_ppc',$result);
		
	}//function close
	
	
	
	
	
	

	
	
	//-------------------------rate_diff
	 public function rate_diff()
	 {
		//--------------------------------------------------access
		//if(strlen($this->uri->segment(1))>0){$controler_name=$this->uri->segment(1);}else{$controler_name='';}
		//if(strlen($this->uri->segment(2))>0){$function_name=$this->uri->segment(2);}else{$function_name='';}
		//$this->Mymodel->access($controler_name,$function_name);
		//--------------------------------------------------access
			
			if(isset($_REQUEST['search']))
			{
				
				if(isset($_REQUEST['from_date'])){
					$test = new DateTime($_REQUEST['from_date']);
					$from_date= date_format($test, 'Y-m-d');	
				 }//from 
				 
				 if(isset($_REQUEST['to_date'])){
					
					$test = new DateTime($_REQUEST['to_date']);
					$to_date= date_format($test, 'Y-m-d');	
				 }//TO date
				
				if(isset($_REQUEST['category'])){$category=$_REQUEST['category'];}else{$category='';}
				if(isset($_REQUEST['group_by'])){$group_by=$_REQUEST['group_by'];}else{$group_by='';}
				
				 
				if(strlen($category)>0)
				{
					    $query2="
						SELECT 
								A.product_id,
								B.name as bname,
								B.details as bdetails,
								sum(A.net) as total_qty
								
						FROM product_invoice_entry_details as A
						
						LEFT JOIN product B ON A.product_id=B.product_id
						WHERE B.category_id='$category' and  A.details_save_date between '$from_date' and '$to_date'  GROUP BY A.product_id ;
						";

						$result['product_list']=$this->Mymodel->query1($query2);
						//print_r($result['product_list']);
				 
				}
				else
				{
					echo "Go back and select Category";
					exit;
				}
				
				 //search
				 $result['from_date2'] = $_REQUEST['from_date'];
				 $result['to_date2'] = $_REQUEST['to_date'];
				 $result['cat_id'] = $category;
				 $result['group_by'] = $group_by;
				
			}
			else
			{
				 $result['from_date2'] = date('01-m-Y');
				 $result['to_date2'] = date('d-m-Y');
				 $result['cat_id'] = '';
				 $result['product_list']=array();
				 $result['group_by'] = 'Yes';
			}
			
			
			
			
			$where="id='1' ";
			$result['company_setting']=$this->Mymodel->select_where('company_setting',$where);

			$where=" status='Active' ";
			$result['cat']=$this->Mymodel->select_where('category',$where);
			
			$this->load->view('supplier/rate_diff',$result);
		
		
		
	  }//function close	
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	  
	//----------------------------------------------------------------------update_training
	public function supplier_reg_form_upload()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('email');
		
		
		//search
		if(isset($_REQUEST['search']))
		{
			if(isset($_REQUEST['supplier_id'])){$id=$_REQUEST['supplier_id'];}else{$id='';}
		}
		
		
		//new entry save
		if(isset($_REQUEST['save']))
		{
			if(isset($_REQUEST['supplier_id'])){$id=$_REQUEST['supplier_id'];}else{$id='';}
			if(isset($_REQUEST['grade'])){$grade=$_REQUEST['grade'];}else{$grade='';}
			if(isset($_REQUEST['reg_form_remarks'])){$reg_form_remarks=$_REQUEST['reg_form_remarks'];}else{$reg_form_remarks='';}
			
			//update
			$data=array(
							'reg_grade'=>"$grade",
							'reg_form_remarks'=>"$reg_form_remarks",
						);
			 $where=array('id'=>"$id");   
			 $this->Mymodel->update('supplier',$data,$where);
			
			
			
			
			//insert
			if(isset($_FILES['img1']))
			{
				$img1 = $_FILES['img1'];
				$img_name = $img1['name'];
				$img_temp = $img1['tmp_name'];
			}
			else
			{
				$img_name='';
			}
			//----------------------------------------------------image
			$foldername1="supplier/$id";
			$foldername2="supplier/$id/training";
			if(!file_exists($foldername1)){mkdir($foldername1);}
			if(!file_exists($foldername2)){mkdir($foldername2);}
			if(strlen($img_name)>0)
			{
				$path1 = $foldername2.'/'.$img_name;  
				move_uploaded_file($img_temp,$path1);
				$data2=array('reg_form_pic'=>"$path1");
				$where2=array('id'=>"$id");   
				$this->Mymodel->update('supplier',$data2,$where2);
			}
			
			//redirect('Supplier/supplier_reg_form_upload');
			
		}//save
		
		
		if(isset($_REQUEST['supplier_id']))
		{
			$where=" id='$id' ";
			$result['res2']=$this->Mymodel->select_where('supplier',$where);
		}
		
		//select page details
		$where=" 1=1 ";
		$result['company_info']=$this->Mymodel->select_where('company_setting',$where);

		
		$where=" status='Active' ";
		$result['supplier']=$this->Mymodel->select_where('supplier',$where);
	
		
		$this->load->view('supplier/sup_reg',$result);
	
	}//function close
	
	  
	
	
	

	

}//close class