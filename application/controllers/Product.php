<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Product extends CI_Controller {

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


	//checking product is exits or not
	public function fun_check_product()
	{
		if(isset($_REQUEST['name']) and strlen($_REQUEST['name'])>0 and isset($_REQUEST['category_id']) and strlen($_REQUEST['category_id'])>0)
		{
			$name = $_REQUEST['name'];
			$category_id = $_REQUEST['category_id'];
			$res = $this->Productmodel->get_product_data_with_name_and_category($name,$category_id);
			if(isset($res) and !empty($res))
			{
				echo "TRUE";
			}
		}
	}//function close

	//product_autocomplate_search 
	public function product_autocomplate_search()
	{
		$name =$_REQUEST['term'];
		echo  json_encode($this->Productmodel->product_autocomplate_search_via_name($name));
	}//function close



	//all product unit
    public function get_unit_name_from_id()
    {
        if(isset($_REQUEST['product_id']))
        {
			$product_id = $_REQUEST['product_id'];
			
			$pro = $this->Productmodel->get_product_column_data_with_id($product_id,'unit_id');
			$unit_id = $pro[0]['unit_id']; 
			echo $this->Base->get_unit_name_from_id($unit_id);
		}
		
	}//function close



	//add /edit new product
	public function add()
	{
		$curr_type = '';
		$selected_cat_id = '';
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2']=$this->Productmodel->get_product_data_with_id($id);
			if (!empty($result['res2'])) {
				$row = $result['res2'][0];
				$selected_cat_id = isset($row['category_id']) ? $row['category_id'] : '';
				if (isset($row['product_type']) && $row['product_type'] != '') {
					$curr_type = $row['product_type'];
				} elseif (isset($row['row_mat_puc']) && $row['row_mat_puc'] == 1) {
					$curr_type = 'RM';
				} elseif (isset($row['con_mat_puc']) && $row['con_mat_puc'] == 1) {
					$curr_type = 'Consumable';
				} else {
					$curr_type = 'Other';
				}
			}
		}//strlen

		$result['curr_product_type'] = $curr_type;
		if ($curr_type !== '') {
			$result['category'] = $this->_fetch_categories_by_type($curr_type, $selected_cat_id);
		} else {
			$result['category'] = array();
		}
		$result['unit']=$this->Base->get_all_unit();
		$result['grade']=$this->Base->get_all_grade();
		$this->load->view('product/entry',$result);
	}//function close

	//helper to fetch active categories by product_type (optionally keeping a selected legacy category)
	private function _fetch_categories_by_type($product_type, $selected_cat_id = '')
	{
		$this->db->select('category_id, name, product_type');
		$this->db->from('category');
		$this->db->where('status', 'Active');
		$this->db->where('product_type', $product_type);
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

		return $categories;
	}

	//AJAX: get categories filtered by product_type
	public function get_categories_by_type()
	{
		header('Content-Type: application/json');
		$product_type = isset($_REQUEST['product_type']) ? trim($_REQUEST['product_type']) : '';
		$selected_cat_id = isset($_REQUEST['selected_cat_id']) ? trim($_REQUEST['selected_cat_id']) : '';

		if ($product_type === '') {
			echo json_encode(array('status' => 'success', 'categories' => array()));
			return;
		}

		$categories = $this->_fetch_categories_by_type($product_type, $selected_cat_id);
		echo json_encode(array(
			'status' => 'success',
			'categories' => $categories
		));
	}//function close

	//quick add new category from Product/add
	public function save_category()
	{
		header('Content-Type: application/json');

		$product_type = isset($_REQUEST['product_type']) ? trim($_REQUEST['product_type']) : '';
		$name = isset($_REQUEST['name']) ? trim($_REQUEST['name']) : '';
		$short_name = isset($_REQUEST['short_name']) ? trim($_REQUEST['short_name']) : '';

		$allowed_types = array('RM', 'Consumable', 'FG', 'Other');
		if ($product_type === '' || !in_array($product_type, $allowed_types, true)) {
			echo json_encode(array(
				'status' => 'error',
				'message' => 'Please select a valid product type.'
			));
			return;
		}

		if ($name === '') {
			echo json_encode(array(
				'status' => 'error',
				'message' => 'Please enter category name.'
			));
			return;
		}

		if (strlen($short_name) > 30) {
			$short_name = substr($short_name, 0, 30);
		}

		$existing = $this->db
			->where('LOWER(name)', strtolower($name))
			->where('product_type', $product_type)
			->get('category')
			->row_array();

		if (!empty($existing)) {
			if (isset($existing['status']) && $existing['status'] === 'Active') {
				echo json_encode(array(
					'status' => 'exists',
					'category_id' => $existing['category_id'],
					'name' => $existing['name'],
					'product_type' => $existing['product_type'],
					'message' => $existing['name'] . ' category already exists for ' . $product_type . '.'
				));
				return;
			}
			echo json_encode(array(
				'status' => 'error',
				'message' => $existing['name'] . ' category already exists (Status: ' . $existing['status'] . ').'
			));
			return;
		}

		$today = date("Y-m-d H:i:s");
		$login_user = $this->session->userdata('login_emp_id');
		if (empty($login_user)) {
			$login_user = $this->session->userdata('login_username');
		}

		$data = array(
			'name' => $name,
			'product_type' => $product_type,
			'short_name' => $short_name,
			'component_enrty_columns' => '',
			'main_category' => 0,
			'status' => 'Active',
			'sales_target' => 0,
			'show_in_dashbord' => 0,
			'save_by' => (string)$login_user,
			'save_date' => $today,
			'update_by' => (string)$login_user,
			'update_date' => $today,
		);

		$category_id = $this->Mymodel->insertdata_withid('category', $data);

		if ($category_id > 0) {
			echo json_encode(array(
				'status' => 'success',
				'category_id' => $category_id,
				'name' => $name,
				'product_type' => $product_type,
				'message' => 'Category added successfully.'
			));
		} else {
			echo json_encode(array(
				'status' => 'error',
				'message' => 'Unable to save category. Please try again.'
			));
		}
	}//function close

	
	
	//product->list search
	private function _attach_product_list_enrichment(&$result)
	{
		$this->load->model('Productdesignmodel');
		$desMap = $this->Productdesignmodel->get_fg_design_map();
		$result['design_by_prod'] = $desMap['by_prod'] ?? array();

		// Global counts by product_type for tabs
		$cnt_rows = $this->db->query("
			SELECT
				COUNT(*) AS all_cnt,
				SUM(CASE WHEN product_type = 'FG' THEN 1 ELSE 0 END) AS fg_cnt,
				SUM(CASE WHEN product_type = 'RM' THEN 1 ELSE 0 END) AS rm_cnt,
				SUM(CASE WHEN product_type = 'Consumable' THEN 1 ELSE 0 END) AS con_cnt,
				SUM(CASE WHEN product_type NOT IN ('FG','RM','Consumable') OR product_type IS NULL OR product_type = '' THEN 1 ELSE 0 END) AS oth_cnt
			FROM product
			WHERE status IS NULL OR status != 'Deleted'
		")->row_array();
		$result['type_counts'] = $cnt_rows ?: array('all_cnt' => 0, 'fg_cnt' => 0, 'rm_cnt' => 0, 'con_cnt' => 0, 'oth_cnt' => 0);

		// Live stock maps (Store + WIP + FG)
		$store_map = array();
		if ($this->db->table_exists('product_stock')) {
			$srows = $this->db->query("SELECT product_id, COALESCE(SUM(recive_stock_level), 0) AS qty FROM product_stock GROUP BY product_id")->result_array();
			foreach ($srows as $sr) $store_map[(int)$sr['product_id']] = round((float)$sr['qty'], 2);
		}
		$fg_map = array();
		$wip_map = array();
		if ($this->db->table_exists('stock')) {
			$frows = $this->db->query("SELECT product_id, stock_dept, COALESCE(SUM(weight), 0) AS qty FROM stock WHERE product_id > 0 GROUP BY product_id, stock_dept")->result_array();
			foreach ($frows as $fr) {
				$pid = (int)$fr['product_id'];
				if ($fr['stock_dept'] === 'FG') $fg_map[$pid] = round(max(0, (float)$fr['qty']), 2);
				elseif ($fr['stock_dept'] === 'WIP') $wip_map[$pid] = round((float)$fr['qty'], 2);
			}
		}
		$result['store_stock_map'] = $store_map;
		$result['fg_stock_map']    = $fg_map;
		$result['wip_stock_map']   = $wip_map;
	}

	public function list()
	{
		$result['cat2'] = $this->Base->get_all_category();
		$this->_attach_product_list_enrichment($result);

		if (isset($_REQUEST['search1'])) {
			$where = "";
			if (!empty($_REQUEST['product_type'])) {
				$pt = $this->db->escape_str(trim($_REQUEST['product_type']));
				if ($pt === 'Other') {
					$where .= " AND (A.product_type NOT IN ('FG','RM','Consumable') OR A.product_type IS NULL OR A.product_type = '') ";
				} else {
					$where .= " AND A.product_type = '$pt' ";
				}
			}
			if (!empty($_REQUEST['cat'])) {
				$cat = $this->db->escape_str(trim($_REQUEST['cat']));
				$where .= " AND A.category_id = '$cat' ";
			}
			if (!empty($_REQUEST['status'])) {
				$st = $this->db->escape_str(trim($_REQUEST['status']));
				$where .= " AND A.status = '$st' ";
			}
			if (!empty($_REQUEST['material'])) {
				$mat = strtoupper(trim($_REQUEST['material']));
				if ($mat === 'SS') {
					$where .= " AND (A.name LIKE 'SS %' OR A.name LIKE '% SS' OR A.name LIKE '%SS %' OR A.details LIKE '%Stainless%') ";
				} elseif ($mat === 'GI') {
					$where .= " AND (A.name LIKE 'GI %' OR A.name LIKE '% GI' OR A.name LIKE '%GI %' OR A.details LIKE '%Galvanized%') ";
				}
			}
			if (!empty($_REQUEST['product_id'])) {
				$product_id = $this->db->escape_str(trim($_REQUEST['product_id']));
				$where .= " AND A.product_id = '$product_id' ";
			}
			if (!empty($_REQUEST['search_text'])) {
				$txt = $this->db->escape_like_str(trim($_REQUEST['search_text']));
				$where .= " AND (A.name LIKE '%$txt%' OR A.details LIKE '%$txt%' OR A.hsn_code LIKE '%$txt%' OR A.brand LIKE '%$txt%' OR A.size LIKE '%$txt%') ";
			}
			$where .= " ORDER BY FIELD(A.product_type, 'FG', 'RM', 'Consumable', 'Other'), B.name ASC, CAST(COALESCE(NULLIF(A.size,''),'0') AS DECIMAL(10,2)) ASC, A.name ASC ";
			$result['res2'] = $this->Productmodel->get_all_product_with_search($where);
			$this->load->view('product/show_table', $result);
		} else {
			$where = " ORDER BY FIELD(A.product_type, 'FG', 'RM', 'Consumable', 'Other'), B.name ASC, CAST(COALESCE(NULLIF(A.size,''),'0') AS DECIMAL(10,2)) ASC, A.name ASC ";
			$result['res2'] = $this->Productmodel->get_all_product_with_search($where);
			$this->load->view('product/show', $result);
		}
	}//function close

	public function toggle_status()
	{
		$pid = intval($this->input->post('product_id'));
		$row = $this->db->get_where('product', array('product_id' => $pid))->row_array();
		header('Content-Type: application/json');
		if (empty($row)) {
			echo json_encode(array('success' => false, 'message' => 'Product not found.'));
			return;
		}
		$new_st = ($row['status'] === 'Active') ? 'Deactive' : 'Active';
		$this->db->update('product', array(
			'status'      => $new_st,
			'update_by'   => (string)$this->session->userdata('login_emp_id'),
			'update_date' => date('Y-m-d H:i:s'),
		), array('product_id' => $pid));
		echo json_encode(array('success' => true, 'status' => $new_st, 'message' => 'Product marked ' . $new_st));
	}


	
	//save new product
	public function save()
	{
		$today=date("Y-m-d H:i:s");
		$login_username=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}else{$id='';}
		if(isset($_REQUEST['name'])){$name=$_REQUEST['name'];}else{$name='';}
		if(isset($_REQUEST['details'])){$details=$_REQUEST['details'];}else{$details='';}
		if(isset($_REQUEST['product_cat'])){$product_cat=$_REQUEST['product_cat'];$result['selected_product']=$product_cat;}else{$product_cat='';}
		if(isset($_REQUEST['unit1'])){$unit=$_REQUEST['unit1'];$result['selected_unit']=$unit;}else{$unit='';}
		if(isset($_REQUEST['no_of_days'])){$no_of_days=$_REQUEST['no_of_days'];}else{$no_of_days='';}
		if(isset($_REQUEST['reorder'])){$reorder=$_REQUEST['reorder'];}else{$reorder='';}
		if(isset($_REQUEST['economic'])){$economic=$_REQUEST['economic'];}else{$economic='';}
		if(isset($_REQUEST['max_level'])){$max_level=$_REQUEST['max_level'];}else{$max_level='';}
		if(isset($_REQUEST['active'])){$active=$_REQUEST['active'];}else{$active='';}	
		if(isset($_REQUEST['size'])){$size=$_REQUEST['size'];}else{$size='';}	
		if(isset($_REQUEST['is_repeated'])){$is_repeated=$_REQUEST['is_repeated'];}else{$is_repeated='';}	
		if(isset($_REQUEST['product_type'])){$product_type=$_REQUEST['product_type'];}else{$product_type='Other';}	
		if(isset($_REQUEST['hsn_code'])){$hsn_code=$_REQUEST['hsn_code'];}else{$hsn_code='';}	
		if(isset($_REQUEST['sgst'])){$sgst=$_REQUEST['sgst'];}else{$sgst=0.00;}	
		if(isset($_REQUEST['cgst'])){$cgst=$_REQUEST['cgst'];}else{$cgst=0.00;}	
		if(isset($_REQUEST['igst'])){$igst=$_REQUEST['igst'];}else{$igst=0.00;}	
		if(isset($_REQUEST['brand'])){$brand=$_REQUEST['brand'];}else{$brand='';}	
		if(isset($_REQUEST['purchase_rate'])){$purchase_rate=$_REQUEST['purchase_rate'];}else{$purchase_rate=0.00;}	
		if(isset($_REQUEST['sales_rate'])){$sales_rate=$_REQUEST['sales_rate'];}else{$sales_rate=0.00;}	
		
		$row_mat_puc = ($product_type === 'RM') ? 1 : 0;
		$con_mat_puc = ($product_type === 'Consumable') ? 1 : 0;
		
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['name']))
		{
			$where=" category_id='$product_cat' and name='$name' ";
			$res_chk=$this->Mymodel->select_where('product',$where);
			if(isset($res_chk) and count($res_chk)>0){$id2=$res_chk[0]['product_id'];}
			if(isset($id2))
			{
				echo "$name Product Already Available";
			}
			else
			{
				$data=array(
							  'category_id'=>"$product_cat",
							  'name'=>"$name",
							  'details'=>"$details",
							  'unit_id'=>"$unit",
							  
							  'no_of_days'=>"$no_of_days",
							  'reorder'=>"$reorder",
							  'economic'=>"$economic",
							  'max_level'=>"$max_level",
							  'size'=>"$size",
							  'repeated'=>"$is_repeated",
							  'row_mat_puc'=>"$row_mat_puc",
							  'con_mat_puc'=>"$con_mat_puc",
							  'product_type'=>"$product_type",
							  'hsn_code'=>"$hsn_code",
							  'sgst'=>"$sgst",
							  'cgst'=>"$cgst",
							  'igst'=>"$igst",
							  'brand'=>"$brand",
							  'purchase_rate'=>"$purchase_rate",
							  'sales_rate'=>"$sales_rate",
							  
							  'save_by'=>"$login_username",
							  'save_date'=>"$today",
							  'status'=>"$active",
							);
				$product_id=$this->Mymodel->insertdata_withid('product',$data);
				//update into stock
				$data7 = array($product_id,'','',0,0,0,0);
				$this->Storemodel->update_stock("NEW","New Product",$data7);
				echo "Save";
			}
			
		}//insert
		
		
		
		
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['id']) and !empty($_REQUEST['name']))
		{
			$where=" category_id='$product_cat' and name='$name' ";
			$res_chk=$this->Mymodel->select_where('product',$where);
			if(isset($res_chk) and count($res_chk)>0){$id2=$res_chk[0]['product_id'];}
			if(isset($id2) and $id!=$id2)
			{
				echo "$name Product Already Available";
			}
			else
			{
				$data=array(
							  'category_id'=>"$product_cat",
							  'name'=>"$name",
							  'details'=>"$details",
							  'unit_id'=>"$unit",
							 
							  'no_of_days'=>"$no_of_days",
							  'reorder'=>"$reorder",
							  'economic'=>"$economic",
							  'max_level'=>"$max_level",
							  
							  'size'=>"$size",
							  'repeated'=>"$is_repeated",
							  'row_mat_puc'=>"$row_mat_puc",
							  'con_mat_puc'=>"$con_mat_puc",
							  'product_type'=>"$product_type",
							  'hsn_code'=>"$hsn_code",
							  'sgst'=>"$sgst",
							  'cgst'=>"$cgst",
							  'igst'=>"$igst",
							  'brand'=>"$brand",
							  'purchase_rate'=>"$purchase_rate",
							  'sales_rate'=>"$sales_rate",
							  
							  'update_by'=>"$login_username",
							  'update_date'=>"$today",
							  'status'=>"$active",
							);
				$where=array('product_id'=>"$id");   
				$this->Mymodel->update('product',$data,$where);
				echo "Update";
			}//not repeat
		}
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
		
	}//function close
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	


	
	
	
	
	
	
	
	
	
	
	
	  
	  
	  
	  
	  
	  
	  
	  





























	/*
	  
	public function product_drawing()
		{
			$today=date("Y-m-d H:i:s");
			$user_email=$this->session->userdata('email');
			
			
			//search
			if(isset($_REQUEST['search']))
			{
				if(isset($_REQUEST['year'])){$year=$_REQUEST['year'];}else{$year=date('Y');}
				if(isset($_REQUEST['staff'])){$staff=$_REQUEST['staff'];}else{$staff=1;}
				
				$result['staff1']=$staff;
				$result['year1']=$year;
				
				//geting training_ list
				$query=" SELECT 
							A.emp_training_table1_id,A.name
							
							FROM emp_training_list as A 
							WHERE   A.status='active' and A.for_staff='$staff'   ";
				$result['training_list']=$this->Mymodel->query1($query);
			}//search
			
			
			
			elseif(isset($_REQUEST['upload']))
			{
					if(isset($_REQUEST['product'])){$product=$_REQUEST['product'];}else{$product='';$result['msg']= "<span style='color:red'>Select Partname</span>";}
					$query=" SELECT id FROM product_drawing  WHERE product_id='$product'  ";
					$out=$this->Mymodel->query1($query);
					if(!empty($out))
					{
						//update
						$last_id=$out[0]['id'];
					}
					else
					{
						//insert
						$data=array(
								'product_id'=>"$product",
								'save_by'=>"$user_email",
								'save_date'=>"$today",
							  );
					 	$last_id=$this->Mymodel->insertdata_withid('product_drawing',$data);	
					}//$out
					
					
					if($last_id>0)
					{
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
						$foldername1="product/$last_id";
						if(!file_exists($foldername1)){mkdir($foldername1);}
						
						if(strlen($img_name)>0)
						{
							$path1 = $foldername1.'/'.$img_name;  
							move_uploaded_file($img_temp,$path1);
							$data2=array('pic1'=>"$path1");
							$where2=array('id'=>"$last_id");   
							$this->Mymodel->update('product_drawing',$data2,$where2);
							$result['msg']= "<span style='color:green'>file Uploaded successful</span>";
							redirect('Product/product_drawing');
						}//img name/
						else
						{
							$result['msg']= "<span style='color:red'>No Drawing Found</span>";
						}
					}//$last_id
					
					
					$result['training_list']=array();
			}//upload
			else
			{
				$result['training_list']=array();
			}
			
			$query=" SELECT 
					A.id,A.product_id,A.pic1,A.pic2,
					P.name as pname
					
					FROM product_drawing as A 
					LEFT JOIN product as P ON P.product_id = A.product_id
					WHERE  A.product_id!='' ORDER BY P.name ";
			$result['res2']=$this->Mymodel->query1($query);
			
			$this->load->view('product/pic',$result);
		}//function close
	  
	
	






		//Function get priduction of product producttion
		public function prediction_of_product_production()
		{
			$today=date("Y-m-d");
			$user_email=$this->session->userdata('email');

			$this_month_from = date("Y-m-01");
			$this_month_to =  date("Y-m-t", strtotime($this_month_from));

			$yesterday = date('Y-m-d', strtotime('-1 day')); 
			
			//Emp code 
			$where=" status='Active'   ";
			$result['company_role']=$this->Mymodel->select_where('company_role',$where);
			
			//search
			if(isset($_REQUEST['search']))
			{
				if(isset($_REQUEST['product_id'])){$product_id=$_REQUEST['product_id'];}else{$product_id='';}
				$result['product_id']=$product_id;
			
				$query=" SELECT name FROM product WHERE product_id='$product_id' ";
				$result['pro_name']=$this->Mymodel->query1($query);
				
				
			
				//getting total order 
				$query=" SELECT 
						 sum(A.order_qty) as order_qty, sum(A.send_qty) as send_qty ,
						 P.name as pname,P.details,
						 U.name as uname
						 FROM customer_schedule_details as A
						 LEFT JOIN product as P ON P.product_id = A.product_id
						 LEFT JOIN unit as U ON U.unit_id = P.unit_id
						 WHERE A.product_id='$product_id' and A.from_date between '$this_month_from' and '$this_month_to' GROUP BY A.product_id
						";
				$result['total_order']=$this->Mymodel->query1($query);

			

				// current running on machine 
				$query=" SELECT 
						 A.total_qty_mtr,
						 A.mc_id,
						 M.name as mc_name
						 FROM rope_mc_production as A
						 LEFT JOIN rope_mc as M ON M.mc_id = A.mc_id
						 WHERE A.outward='$product_id' and A.entry_date = '$yesterday'  GROUP BY A.mc_id
						";
				$result['current_mc']=$this->Mymodel->query1($query);




				// old running on machine details
				$query=" SELECT 
						 A.entry_date,
						 A.mc_id,
						 M.name as mc_name
						 FROM rope_mc_production as A
						 LEFT JOIN rope_mc as M ON M.mc_id = A.mc_id
						 WHERE A.outward='$product_id' and A.entry_date != '$yesterday'  GROUP BY A.mc_id
						";
				$result['old_mc']=$this->Mymodel->query1($query);

				//print_r($result['current_mc']);

			}//search
			else
			{
				$result['res2']=array();
			}
			
			$this->load->view('product/prediction/page1',$result);
		
		}//function close



		*/









	
	
	
	

	// Quick-create a missing RM wire product from Production Plan MRP using an existing RM row as template
	public function quick_add_rm()
	{
		header('Content-Type: application/json');
		$raw_name = trim((string)$this->input->post('name'));
		$clean_name = trim(preg_replace('/\s*\(Not in RM Master\)\s*$/i', '', $raw_name));
		$dia = floatval($this->input->post('dia_mm'));
		$material = trim((string)$this->input->post('material'));
		if ($clean_name === '') {
			echo json_encode(array('status' => 'error', 'message' => 'RM name is required.'));
			return;
		}
		$ex = $this->db->query("SELECT product_id, name FROM product WHERE UPPER(TRIM(name)) = UPPER(?) LIMIT 1", array($clean_name))->row_array();
		if (!empty($ex)) {
			echo json_encode(array('status' => 'exists', 'product_id' => intval($ex['product_id']), 'name' => $ex['name'], 'message' => 'Already exists in RM Master!'));
			return;
		}
		$is_ss = (stripos($clean_name, 'SS') === 0 || stripos($material, 'SS') === 0);
		$prefix = $is_ss ? 'SS %' : 'GI %';
		$ref = $this->db->query("SELECT * FROM product WHERE UPPER(TRIM(COALESCE(product_type,'')))='RM' AND UPPER(name) LIKE ? ORDER BY product_id ASC LIMIT 1", array($prefix))->row_array();
		if (empty($ref)) {
			$ref = $this->db->query("SELECT * FROM product WHERE UPPER(TRIM(COALESCE(product_type,'')))='RM' ORDER BY product_id ASC LIMIT 1")->row_array();
		}
		$size_str = $dia > 0 ? rtrim(rtrim(number_format($dia, 3, '.', ''), '0'), '.') : '';
		if ($dia > 0 && strlen(substr(strrchr($size_str, '.'), 1)) < 2) $size_str = number_format($dia, 2, '.', '');
		$hsn = $is_ss ? '7223' : '7217';
		$data = array(
			'category_id'   => intval($ref['category_id'] ?? 111),
			'name'          => $clean_name,
			'product_code2' => '',
			'details'       => ($is_ss ? 'SS' : 'GI') . ' Fine Wire ' . ($size_str ? ($size_str . ' mm ') : '') . ($material !== '' ? ('Grade ' . $material) : ''),
			'unit_id'       => intval($ref['unit_id'] ?? 1),
			'no_of_days'    => intval($ref['no_of_days'] ?? 7),
			'reorder'       => $ref['reorder'] ?? '200',
			'economic'      => $ref['economic'] ?? '100',
			'max_level'     => $ref['max_level'] ?? '1000',
			'size'          => $size_str,
			'row_mat_puc'   => 1,
			'con_mat_puc'   => 0,
			'repeated'      => 1,
			'save_by'       => (string)($this->session->userdata('login_emp_id') ?: '1'),
			'save_date'     => date('Y-m-d H:i:s'),
			'update_by'     => '',
			'update_date'   => '0000-00-00 00:00:00',
			'status'        => 'Active',
			'save_in_store' => 0,
			'product_type'  => 'RM',
			'hsn_code'      => !empty($ref['hsn_code']) ? $ref['hsn_code'] : $hsn,
			'sgst'          => $ref['sgst'] ?? '9.00',
			'cgst'          => $ref['cgst'] ?? '9.00',
			'igst'          => $ref['igst'] ?? '18.00',
			'brand'         => '',
			'purchase_rate' => '0.00',
			'sales_rate'    => '0.00',
		);
		$this->db->insert('product', $data);
		$new_id = intval($this->db->insert_id());
		echo json_encode(array('status' => 'success', 'product_id' => $new_id, 'name' => $clean_name, 'message' => "Added '{$clean_name}' to RM Master (#{$new_id})!"));
	}

}//close class
