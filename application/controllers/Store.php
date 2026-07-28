<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Store extends CI_Controller {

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


	public function update_stock_with_all_product_with_zero_qty()
	{
		$where=" 1=1";
		$res = $this->Mymodel->select_where('product',$where);
		foreach($res as $r)
		{
			$product_id = $r['product_id'];
			$data7 = array($product_id,'','',0,0,0,0);
			$this->Storemodel->update_stock("NEW","New Product",$data7);
		}
		echo "done";
	}//function close


	//-------get grade list form product id
    function get_all_grade_list_with_product_id()
    {
        if(isset($_REQUEST['product_id']))
        {
            $product_id = $_REQUEST['product_id'];
            ?>
                <option value="">Select</option> 
                <option value="None">None</option> 
            <?php
			$out = $this->Storemodel->get_all_grade_list_with_product_id($product_id);
			foreach($out as $c)
            {
                ?>
					<option  value="<?php echo $c['product_grade_id'];?>">
						<?php echo $c['bname'].' (Qty : '.$c['qty'].')';?>
					</option>
				<?php
            }
        }//product id
    }//function close


	//-------get grade list form product id
	function get_all_lotno_list_with_product_id()
	{
		if(isset($_REQUEST['product_id']))
		{
			$product_id = $_REQUEST['product_id'];
			?>
				<option value="">Select</option> 
				<option value="None">None</option> 
			<?php
			//---------for lotno
			$out = $this->Storemodel->get_all_lotno_list_with_product_id($product_id);
			$i=1;
			foreach($out as $c)
			{
				?>
					<option <?php if($i!=1){echo "disabled";}?> value="<?php echo $c['lotno'];?>">
						<?php echo $c['lotno'].' '.$c['sname'].' (Qty : '.$c['qty'].')';?>
					</option>
				<?php
				$i++;
			}//foreach
		}//product id
	}//function close



	//-------get total qty form product id,grade,lotno
	function get_total_qty_with_product_id_grade_lotno()
	{
  		if(isset($_REQUEST['product_id']))
		{
			$product_id = $_REQUEST['product_id'];
			//$lotno_val = isset($_REQUEST['lotno_val']) ? $_REQUEST['lotno_val'] : '';
			//$grade_val = isset($_REQUEST['grade_val']) ? $_REQUEST['grade_val'] : '';
			
			// Build query dynamically based on parameters
			$this->db->select('SUM(recive_stock_level) as qty, SUM(pkg) as pkg');
			$this->db->where('product_id', $product_id);
			// if (!empty($lotno_val)) {
			// 	$this->db->where('lotno', $lotno_val);
			// }
			// if (!empty($grade_val)) {
			// 	$this->db->where('product_grade_id', $grade_val);
			// }
			$res = $this->db->get('product_stock')->row_array();
			
			if(!empty($res) && $res['qty'] !== null){
				$qty = $res['qty'];
				$pkg = intval($res['pkg']);
			}else{
				$qty = '0.00'; $pkg = 0;
			}
			echo $qty." (P: $pkg)";
		}//product id
	}//function close







	


	//store->list_stock 
	public function list_stock()
	{
		$result['cat2']=$this->Base->get_all_category();
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['cat'])){$cat=$_REQUEST['cat'];$where.=" and  P.category_id='$cat'   ";}
			if(!empty($_REQUEST['product_id'])){$product_id=$_REQUEST['product_id']; $where.="and A.product_id='$product_id'  ";}
			$where.=" GROUP by A.product_id ORDER by P.name,P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($where);
			$this->load->view('store/show_table',$result);
		}
		else
		{
			$default_category =  $this->Productmodel->get_default_category_product_search();
			$where = "  and P.category_id ='$default_category'   GROUP by A.product_id ORDER by P.name,P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($where);
			$this->load->view('store/show',$result);
		}
	}//function close


	//store->list_stock 
	public function list_stock2()
	{
		$result['cat2']=$this->Base->get_all_category();
		if(isset($_REQUEST['search1']))
		{
			// $where = "";
			// if(!empty($_REQUEST['cat'])){$cat=$_REQUEST['cat'];$where.=" and  P.category_id='$cat'   ";}
			// if(!empty($_REQUEST['product_id'])){$product_id=$_REQUEST['product_id']; $where.="and A.product_id='$product_id'  ";}
			// $where.=" GROUP by A.product_id,A.product_grade_id ORDER by P.name,P.size ASC ";
			// $result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($where);
			// $this->load->view('store/show_table3',$result);
		}
		else
		{
			$default_category =  $this->Productmodel->get_default_category_product_search();
			$where = "  and P.category_id ='$default_category'   GROUP by A.product_id ORDER by P.name,P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($where);
			$this->load->view('store/show3',$result);
		}
	}//function close


	//store->list_stock 
	public function raw_material_stock()
	{
		$result = array();
		$this->load->view('store/raw_material_stock',$result);
	}//function close



	//store->list_stock_update 
	public function list_stock_update()
	{
		$result['cat2']=$this->Base->get_all_category();
		$result['grade']=$this->Base->get_all_grade();
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['cat'])){$cat=$_REQUEST['cat'];$where.=" and  P.category_id='$cat'   ";}
			if(!empty($_REQUEST['product_id'])){$product_id=$_REQUEST['product_id']; $where.="and A.product_id='$product_id'  ";}
			$where.="  ORDER by P.name,P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search_without_group_by($where);
			$this->load->view('store/show_table2',$result);
		}
		else
		{
			$default_category =  $this->Productmodel->get_default_category_product_search();
			$where = "  and P.category_id ='$default_category'  ORDER by P.name,P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search_without_group_by($where);
			$this->load->view('store/show2',$result);
		}
	}//function close

	
	public function stock_update_direct_save()
	{
		if(isset($_REQUEST['productid_id']))
		{
			$productid_id = $_REQUEST['productid_id'];
			if(isset($_REQUEST['totalgrade_val'])){$totalgrade_val = $_REQUEST['totalgrade_val'];}else{$totalgrade_val ='';}
			if(isset($_REQUEST['totalqty_val'])){$totalqty_val = $_REQUEST['totalqty_val'];}else{$totalqty_val ='';}
			if(isset($_REQUEST['totalcost_val'])){$totalcost_val = $_REQUEST['totalcost_val'];}else{$totalcost_val ='';}
			if(isset($_REQUEST['totalpkg_val'])){$totalpkg_val = $_REQUEST['totalpkg_val'];}else{$totalpkg_val ='';}
			if(isset($_REQUEST['status_val'])){$status_val = $_REQUEST['status_val'];}else{$status_val ='';}
			
			$data = array($productid_id,'',$totalgrade_val,$totalqty_val,$totalcost_val,$totalpkg_val,$status_val);
			$this->Storemodel->update_stock("RESET","Reset direct via row",$data);
			echo "Save";
		}
		else{
			echo "No Row ID found.";
			exit;
		}
		
	}//function close





	



	//store->issue_list 
	public function issue_list()
	{
		$result['cat2']=$this->Base->get_all_category();
		$result['dept']=$this->Base->get_all_dept();
		$result['grade']=$this->Base->get_all_grade();
		if(isset($_REQUEST['search1']))
		{
			$where = ""; 
			if(!empty($_REQUEST['issue_no'])){$issue_no=$_REQUEST['issue_no'];$where.=" and  B.indent_no='$issue_no'   ";}
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  B.dept ='$dept'   ";}
			if(!empty($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];$where.=" and  B.mc_no ='$mc_no'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade ='$grade'   ";}
			if(!empty($_REQUEST['product_id'])){$product_id=$_REQUEST['product_id'];$where.=" and  A.product_id='$product_id'   ";}
			if(!empty($_REQUEST['req_by'])){$req_by=$_REQUEST['req_by'];$where.=" and  A.receivedby ='$req_by'   ";}
			if(!empty($_REQUEST['cat'])){$cat=$_REQUEST['cat'];$where.=" and  P.category_id ='$cat'   ";}
			if(!empty($_REQUEST['status'])){$status=$_REQUEST['status'];$where.=" and  B.stage ='$status'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and B.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" GROUP BY A.details_id ORDER by B.entry_date,B.indent_no DESC ";
			$result['res2'] = $this->Storemodel->store_indent_serach_query($where);
			$this->load->view('store/issue/show_table',$result);
		}
		else
		{
			$search_date1= date('Y-m-d');
			$search_date2= date('Y-m-d');
			$where = " and B.entry_date between '$search_date1' and '$search_date2' GROUP BY A.details_id ORDER by B.entry_date,B.indent_no DESC ";
			$result['res2'] = $this->Storemodel->store_indent_serach_query($where);
			$this->load->view('store/issue/show',$result);
		}
	}//function close

	//store->issue_list2
	public function issue_list2()
	{
		if(isset($_REQUEST['search_date']))
		{
			$result['search_date'] = $this->Base->change_date_ymd($_REQUEST['search_date']);
			$this->load->view('store/issue/list2',$result);
		}
	}//function close

	




	//issue form stock
	public function issue_request()
	{
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Storemodel->get_store_req_slip_with_id($id);
			$result['res3'] = $this->Storemodel->get_store_req_slip_details_with_id($id);
		}//strlen
		$result['dept']=$this->Base->get_all_dept();
		$result['grade']=$this->Base->get_all_grade();
		$this->load->view('store/issue/entry',$result);
	}//function close

	
	
	
	//store/issue/entry
	public function stock_issue_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		if(isset($_REQUEST['entry_date'])){$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date=date('Y-m-d');}
		$vr_no = $this->Storemodel->get_next_issue_slip_no();
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}else{$id='';}
		//if(!empty($_REQUEST['current_stage'])){echo $stage=$_REQUEST['current_stage'];}else{$stage='1';}
		$stage = 2;
		if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{$dept='';}
		if(isset($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];}else{$mc_no='';}
		if(isset($_REQUEST['comment'])){$comment=$_REQUEST['comment'];}else{$comment='';}
		if(isset($_REQUEST['indentor'])){$indentor=$_REQUEST['indentor'];}else{$indentor='';}
		if(isset($_REQUEST['request_by'])){$request_by=$_REQUEST['request_by'];}else{$request_by='';}
		if(isset($_REQUEST['issue_type'])){$issue_type=$_REQUEST['issue_type'];}else{$issue_type='RM';}
		//------------------row
		if(isset($_REQUEST['oldproductid'])){$oldproductid=explode('~',$_REQUEST['oldproductid']);}else{$oldproductid='';}
		if(isset($_REQUEST['oldlotno'])){$oldlotno=explode('~',$_REQUEST['oldlotno']);}else{$oldlotno='';}
		if(isset($_REQUEST['oldgrade'])){$oldgrade=explode('~',$_REQUEST['oldgrade']);}else{$oldgrade='';}
		if(isset($_REQUEST['oldqty'])){$oldqty=explode('~',$_REQUEST['oldqty']);}else{$oldqty='';}
		if(isset($_REQUEST['oldamt'])){$oldamt=explode('~',$_REQUEST['oldamt']);}else{$oldamt='';}
		if(isset($_REQUEST['oldpkg'])){$oldpkg=explode('~',$_REQUEST['oldpkg']);}else{$oldpkg='';}
		if(isset($_REQUEST['detailsid'])){$detailsid=explode('~',$_REQUEST['detailsid']);}else{$detailsid='';}
		if(isset($_REQUEST['goods'])){$goods=explode('~',$_REQUEST['goods']);$no_of_row=count($goods);}else{$goods='';$no_of_row=0;}
		if(isset($_REQUEST['goods2'])){$goods2=explode('~',$_REQUEST['goods2']);}else{$goods2='';}
		if(isset($_REQUEST['grade'])){$grade=explode('~',$_REQUEST['grade']);}else{$grade='';}
		if(isset($_REQUEST['lotno'])){$lotno=explode('~',$_REQUEST['lotno']);}else{$lotno='';}
		if(isset($_REQUEST['issueqty'])){$issueqty=explode('~',$_REQUEST['issueqty']);}else{$issueqty='';}
		if(isset($_REQUEST['issuepkg'])){$issuepkg=explode('~',$_REQUEST['issuepkg']);}else{$issuepkg='';}
		if(isset($_REQUEST['receivedby'])){$receivedby=explode('~',$_REQUEST['receivedby']);}else{$receivedby='';}
		

		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['dept']))
		{
				$data=array(
							  'indent_no'=>"$vr_no",
							  'entry_date'=>"$entry_date",
							  'dept'=>"$dept",
							  'mc_no'=>"$mc_no",
							  'comment'=>"$comment",
							  'indentor'=>"$indentor",
							  'request_by'=>"$request_by",
							  'stage'=>"$stage",
							  'save_by'=>"$user_email",
							  'save_date'=>"$today",
							  'issue_type'=>"$issue_type",
							);
				$store_req_id=$this->Mymodel->insertdata_withid('indent_store_req',$data);
				
				if($store_req_id>0)
				{
					for($i=0;$i<$no_of_row;$i++)
					{
						if($issueqty[$i]>0 and $goods[$i]>0)
						{
							$product_id = $goods[$i];
							if($lotno[$i]=='None'){$lotno2='';}else{$lotno2=$lotno[$i];}
							if($grade[$i]=='None'){$grade2='';}else{$grade2=$grade[$i];}
							//geting last rate or this item
							$last_rate = $this->Pomodel->get_product_last_rate_form_invoice($product_id,$lotno2,$grade2,'');
							if($last_rate>0){$amt = round(($issueqty[$i]*$last_rate));}else{$amt=0;}
							
							$data2=array();
							$data2=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$goods[$i]",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'issuequnt'=>"$issueqty[$i]",
											'receivedby'=>"$receivedby[$i]",
											'amt'=>"$amt",
											'pkg'=>"$issuepkg[$i]",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							$detailsid2 = $this->Mymodel->insertdata_withid('indent_store_req_details',$data2);
							
							//update into stock table
							if($stage==2){
								
								$data7 = array($product_id,'','',$issueqty[$i],$amt,$issuepkg[$i],0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								
								if ($issue_type === 'RM') {
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $issueqty[$i], 'WIP', $issuepkg[$i],'Coil');
								}
							}
						}//amount
					}//for loop
				}//id
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['id']) and !empty($_REQUEST['dept']))
		{
			$data=array(
						'entry_date'=>"$entry_date",
						'dept'=>"$dept",
						'mc_no'=>"$mc_no",
						'comment'=>"$comment",
						'indentor'=>"$indentor",
						'request_by'=>"$request_by",
						'stage'=>"$stage",
						'update_by'=>"$user_email",
						'update_date'=>"$today",
						'issue_type'=>"$issue_type",
					);
			$where=array('indent_store_req_id'=>"$id");   
			$this->Mymodel->update('indent_store_req',$data,$where);
			$store_req_id = $id;
			if($store_req_id>0)
			{
				for($i=0;$i<$no_of_row;$i++)
				{
					if($issueqty[$i]>0 and $goods[$i]>0)
					{
						$product_id = $goods[$i];
						if($lotno[$i]=='None'){$lotno2='';}else{$lotno2=$lotno[$i];}
						if($grade[$i]=='None'){$grade2='';}else{$grade2=$grade[$i];}
						//geting last rate or this item
						$last_rate = $this->Pomodel->get_product_last_rate_form_invoice($product_id,$lotno2,$grade2,'');
						if($last_rate>0){$amt = round(($issueqty[$i]*$last_rate));}else{$amt=0;}
						
						//update
						if($detailsid[$i]>0)
						{
							//update row
							$detailsid2 = $detailsid[$i];

							$oldproductid2 = $oldproductid[$i];
							$oldlotno2 = $oldlotno[$i];
							$oldgrade2 = $oldgrade[$i];
							$oldqty2 = $oldqty[$i];
							$oldamt2 = $oldamt[$i];
							$oldpkg2 = $oldpkg[$i];
							
							//add into stock table
							if($stage==2){
								$data7 = array($oldproductid2,$oldlotno2,$oldgrade2,$oldqty2,$oldamt2,$oldpkg2,0);
								$this->Storemodel->update_stock("ADD","Add form issue update time details no $detailsid2",$data7);
								if ($issue_type === 'RM') {
									$this->Storemodel->update_wip_stock("SUB", $oldproductid2, $oldgrade2, $oldqty2, $dept, $oldpkg2);
								}
							}

							$data3=array();
							$data3=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$goods[$i]",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'issuequnt'=>"$issueqty[$i]",
											'receivedby'=>"$receivedby[$i]",
											'amt'=>"$amt",
											'pkg'=>"$issuepkg[$i]",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							
							$where3 = array('details_id'=>"$detailsid2");   
							$this->Mymodel->update('indent_store_req_details',$data3,$where3);
							if($stage==2){
								//sub into stock table
								$data7 = array($product_id,$lotno2,$grade2,$issueqty[$i],$amt,$issuepkg[$i],0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								if ($issue_type === 'RM') {
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $issueqty[$i], $dept, $issuepkg[$i]);
								}
							}
						}
						else
						{
							//new insert 
							
							$data2=array();
							$data2=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$goods[$i]",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'issuequnt'=>"$issueqty[$i]",
											'receivedby'=>"$receivedby[$i]",
											'amt'=>"$amt",
											'pkg'=>"$issuepkg[$i]",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							$detailsid2 = $this->Mymodel->insertdata_withid('indent_store_req_details',$data2);
							//sub into stock table
							if($stage==2){
								$data7 = array($product_id,$lotno2,$grade2,$issueqty[$i],$amt,$issuepkg[$i],0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								if ($issue_type === 'RM') {
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $issueqty[$i], $dept, $issuepkg[$i]);
								}
							}
						}//if($detailsid[$i]>0)
					}//amount
				}//for loop
			}//id
			echo "Update";
		}//update
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	}//function close







	






	//------------------------------------------------------------------------------Stock
	//store->stocklist 
	public function stocklist()
	{
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.stock_dept='$dept'   ";}
			if(!empty($_REQUEST['size'])){$size=$_REQUEST['size'];$where.=" and  P.product_id='$size'   ";}
			if(!empty($_REQUEST['dia'])){$dia=$_REQUEST['dia'];$where.=" and  A.dia='$dia'   ";}
			if(!empty($_REQUEST['oil'])){$oil=$_REQUEST['oil'];$where.=" and  A.oil='$oil'   ";}
			if(!empty($_REQUEST['spool_coil'])){$spool_coil=$_REQUEST['spool_coil'];$where.=" and  A.spool_coil='$spool_coil'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade_id='$grade'   ";}
			if(!empty($_REQUEST['grade_text'])){$grade_text=$_REQUEST['grade_text'];$where.=" and  P.name LIKE '%$grade_text%'   ";}
			if(!empty($_REQUEST['unit'])){$unit=$_REQUEST['unit'];$where.=" and  A.unit='$unit'   ";}
			
			
			$where.="  ORDER by P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_stock_with_search($where);
			$this->load->view('stock/show_table',$result);
		}
		else
		{
			$where = "  and A.stock_dept ='FG'   ORDER by P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_stock_with_search($where);
			$this->load->view('stock/show',$result);
		}
	}//function close



	//delete stock 
	public function stockDelete()
	{
		if(isset($_REQUEST['search1']) and !empty($_REQUEST['stockid']))
		{
			$stockid = $_REQUEST['stockid'];
			$where9=array('stock_id'=>"$stockid");   
			$this->Mymodel->deletedata('stock',$where9);
			echo "Item Deleted";
		}
		else
		{
			echo "Id not found";
			exit;
		}
	}//function close





	//FG stock add
	public function update_stock_via_id($inout_id,$flag)
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');

		$out = $this->Storemodel->get_stockinout_id($inout_id);
		if(!empty($out)){
			$stock_dept = $out[0]['stock_dept'];
			$size = $out[0]['size'];
			$dia = $out[0]['dia'];
			$oil = $out[0]['oil'];
			$grade_id = $out[0]['grade_id'];
			$no_of_coils = $out[0]['no_of_coils'];
			$weight = $out[0]['weight'];
			$unit = $out[0]['unit'];

			//setect id form stock
			$where = " 	and stock_dept='$stock_dept' 
						and size='$size' 
						and dia='$dia' 
						and oil='$oil' 
						and grade_id='$grade_id' 
						and unit='$unit' 
						";
			$stock = $this->Storemodel->get_qty_stock_with_search($where);
			if(!empty($stock)){
				//update stock with add new qty
				$stock_id = $stock[0]['stock_id'];
				if($flag == 'ADD'){
					$updated_no_of_coils = (float)$stock[0]['no_of_coils'] + (float)$no_of_coils;
					$updated_weight = (float)$stock[0]['weight'] + (float)$weight;
				}
				else if($flag == 'SUB'){
					$updated_no_of_coils = (float)$stock[0]['no_of_coils'] - (float)$no_of_coils;
					$updated_weight = (float)$stock[0]['weight'] - (float)$weight;
				}
				//update stock
				$data=array(
					'no_of_coils'=>"$updated_no_of_coils",
					'weight'=>"$updated_weight",
					'update_by'=>"$user_email",
					'update_date'=>"$today",
				);
				$where=array('stock_id'=>"$stock_id");   
				$this->Mymodel->update('stock',$data,$where);
			}else{
				//new Entry 
				$data=array(
					'stock_dept'=>"$stock_dept",
					'size'=>"$size",
					'dia'=>"$dia",
					'oil'=>"$oil",
					'grade_id'=>"$grade_id",
					'no_of_coils'=>"$no_of_coils",
					'weight'=>"$weight",
					'unit'=>"$unit",
					'save_by'=>"$user_email",
					'save_date'=>"$today",
				);
				$this->Mymodel->insertdata('stock',$data);
			}//if(!empty($stock)){
		}//if(!empty($out)){
	}//function close





	//FG stock list
	public function receive_stock_entry()
	{
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Storemodel->get_stockinout_id($id);
		}//strlen
		$this->load->view('stock/inout/receive',$result);
	}//function close

	// Direct stock entry / adjustment for correcting stock table mismatches
	public function direct_stock_entry()
	{
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit'] = $this->Base->get_all_unit();
		if(strlen($this->uri->segment(3)) > 0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->db->get_where('stock', array('stock_id' => $id))->result_array();
		}
		$this->load->view('stock/direct_entry', $result);
	}

	public function direct_stock_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');
		
		$stock_id = $this->input->post('stock_id');
		$product_id = $this->input->post('product_id');
		$dept = $this->input->post('dept');
		$size = $this->input->post('size');
		$dia = $this->input->post('dia');
		$oil = $this->input->post('oil');
		$spool_coil = $this->input->post('spool_coil');
		$grade_id = $this->input->post('grade_id');
		$no_of_coils = $this->input->post('no_of_coils');
		$weight = $this->input->post('weight');
		$unit = $this->input->post('unit');
		
		// Find product category for product_type_id
		$p_cat = $this->db->select('category_id')->get_where('product', array('product_id' => $product_id))->row_array();
		$category_id = !empty($p_cat) ? $p_cat['category_id'] : 0;
		
		$data = array(
			'product_id' => $product_id,
			'stock_dept' => $dept,
			'size' => $size,
			'dia' => $dia,
			'oil' => $oil,
			'spool_coil' => $spool_coil,
			'grade_id' => $grade_id,
			'product_type_id' => $category_id,
			'no_of_coils' => $no_of_coils,
			'weight' => $weight,
			'unit' => $unit
		);
		
		if(!empty($stock_id))
		{
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->update('stock', $data, array('stock_id' => $stock_id));
			echo "Update";
		}
		else
		{
			$data['save_by'] = $user_email;
			$data['save_date'] = $today;
			$this->db->insert('stock', $data);
			echo "Save";
		}
	}


	//FG stock_inout list
	//store->stock->inout->show
	public function stockinoutlist()
	{
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.stock_dept='$dept'   ";}
			if(!empty($_REQUEST['inout'])){$inout=$_REQUEST['inout'];$where.=" and  A.inout='$inout'   ";}
			if(!empty($_REQUEST['in_from'])){$in_from=$_REQUEST['in_from'];$where.=" and  A.in_from='$in_from'   ";}
			if(!empty($_REQUEST['inout'])){$inout=$_REQUEST['inout'];$where.=" and  A.inout='$inout'   ";}
			if(!empty($_REQUEST['size'])){$size=$_REQUEST['size'];$where.=" and  P.product_id='$size'   ";}
			if(!empty($_REQUEST['dia'])){$dia=$_REQUEST['dia'];$where.=" and  A.dia='$dia'   ";}
			if(!empty($_REQUEST['oil'])){$oil=$_REQUEST['oil'];$where.=" and  A.oil='$oil'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade_id='$grade'   ";}
			if(!empty($_REQUEST['unit'])){$unit=$_REQUEST['unit'];$where.=" and  A.unit='$unit'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			
			$where.="  ORDER by A.entry_date,A.size,A.grade_id ASC ";
			$result['res2'] = $this->Storemodel->get_all_inout_stock_with_search($where);
			$this->load->view('stock/inout/show_table',$result);
		}
		else
		{
			$entry_date = date('Y-m-d');
			$where = " and A.entry_date= '$entry_date' and A.stock_dept ='FG'   ORDER by A.entry_date,A.size,A.grade_id ASC ";
			$result['res2'] = $this->Storemodel->get_all_inout_stock_with_search($where);
			$this->load->view('stock/inout/show',$result);
		}
	}//function close

	
	
	public function receive_stock_save()
	{
		
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['entry_date'])){$entry_date=$this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date='';}
		if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{ echo "Dept. Not Found";exit;}
		if(isset($_REQUEST['in_from'])){$in_from=$_REQUEST['in_from'];}else{ echo "Receive From. Not Found";exit;}
		if(isset($_REQUEST['size'])){$size=$_REQUEST['size'];}else{ echo "size. Not Found";exit;}
		if(isset($_REQUEST['dia'])){$dia=$_REQUEST['dia'];}else{ echo "dia. Not Found";exit;}
		if(isset($_REQUEST['grade'])){$grade=$_REQUEST['grade'];}else{ echo "grade. Not Found";exit;}
		if(isset($_REQUEST['oil'])){$oil=$_REQUEST['oil'];}else{ echo "oil. Not Found";exit;}
		if(isset($_REQUEST['no_of_coils'])){$no_of_coils=$_REQUEST['no_of_coils'];}else{ echo "no_of_coils. Not Found";exit;}
		if(isset($_REQUEST['weight'])){$weight=$_REQUEST['weight'];}else{ echo "weight. Not Found";exit;}
		if(isset($_REQUEST['unit'])){$unit=$_REQUEST['unit'];}else{ echo "unit. Not Found";exit;}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{ $remarks= '';}
		
		//checked coils
		if (isset($_REQUEST['allcheckBox'])) {$allcheckBox = $_REQUEST['allcheckBox'];} else {$allcheckBox = '';}
		if (isset($_REQUEST['checkedBox'])) {$checkedBox = $_REQUEST['checkedBox'];} else {$checkedBox = '';}
		
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['stock_inout_id']))
		{
			
			$data=array(
							'entry_date'=>"$entry_date",
							'inout'=>"IN",
							'stock_dept'=>"$dept",
							'in_from'=>"$in_from",
							'size'=>"$size",
							'dia'=>"$dia",
							'oil'=>"$oil",
							'grade_id'=>"$grade",
							'no_of_coils'=>"$no_of_coils",
							'weight'=>"$weight",
							'unit'=>"$unit",
							'remarks'=>"$remarks",
							
							'save_by'=>"$user_email",
							'save_date'=>"$today",
						);
				$stock_inout_id=$this->Mymodel->insertdata_withid('stock_inout',$data);
				$this->update_stock_via_id($stock_inout_id,'ADD');//add old qty in stock

				//update in QC table
				if(!empty($checkedBox)){
					$checkedBox_str2 = implode(",", $checkedBox);
					$data = array('issue_to_despatch' => "1",'stock_in_id' => "$stock_inout_id");
					$where = " id  in ($checkedBox_str2) ";
					$this->Mymodel->update('qc_test1', $data, $where);
				}
				echo "Save";
		}//insert
		
		
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['stock_inout_id']))
		{
			$stock_inout_id =$_REQUEST['stock_inout_id'];
			$this->update_stock_via_id($stock_inout_id,'SUB');//sub old qty in stock
			$data=array(
							'entry_date'=>"$entry_date",
							'stock_dept'=>"$dept",
							'in_from'=>"$in_from",
							'size'=>"$size",
							'dia'=>"$dia",
							'oil'=>"$oil",
							'grade_id'=>"$grade",
							'no_of_coils'=>"$no_of_coils",
							'weight'=>"$weight",
							'unit'=>"$unit",
							'remarks'=>"$remarks",
							  
							'update_by'=>"$user_email",
							'update_date'=>"$today",
						);
				$where=array('stock_inout_id'=>"$stock_inout_id");   
				$this->Mymodel->update('stock_inout',$data,$where);
				$this->update_stock_via_id($stock_inout_id,'ADD');//add old qty in stock
				
				//unckeck all  in QC table
				if(!empty($allcheckBox)){
					$allcheckBox_str = implode(",", $allcheckBox);
					$data = array('issue_to_despatch' => "0",'stock_in_id' => "");
					$where = " id  in ($allcheckBox_str) ";
					$this->Mymodel->update('qc_test1', $data, $where);
				}
				

				//update in QC table
				if(!empty($checkedBox)){
					$checkedBox_str2 = implode(",", $checkedBox);
					$data = array('issue_to_despatch' => "1",'stock_in_id' => "$stock_inout_id");
					$where = " id  in ($checkedBox_str2) ";
					$this->Mymodel->update('qc_test1', $data, $where);
				}
				
				echo "Update";
		}//update
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	
	}//function close






	
	//FG stock list
	public function despatch_stock_entry()
	{
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Storemodel->get_stockinout_id($id);
		}//strlen
		$this->load->view('stock/inout/despatch',$result);
	}//function close

	public function despatch_stock_save()
	{
		
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['entry_date'])){$entry_date=$this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date='';}
		
		
		if(isset($_REQUEST['dept'])){$dept=$_REQUEST['dept'];}else{ echo "Dept. Not Found";exit;}
		if(isset($_REQUEST['out_to'])){$out_to=$_REQUEST['out_to'];}else{ echo "Despatch To Not Found";exit;}
		if(isset($_REQUEST['size'])){$size=$_REQUEST['size'];}else{ echo "size. Not Found";exit;}
		if(isset($_REQUEST['dia'])){$dia=$_REQUEST['dia'];}else{ echo "dia. Not Found";exit;}
		if(isset($_REQUEST['grade'])){$grade=$_REQUEST['grade'];}else{ echo "grade. Not Found";exit;}
		if(isset($_REQUEST['oil'])){$oil=$_REQUEST['oil'];}else{ echo "oil. Not Found";exit;}
		if(isset($_REQUEST['no_of_coils'])){$no_of_coils=$_REQUEST['no_of_coils'];}else{ echo "no_of_coils. Not Found";exit;}
		if(isset($_REQUEST['weight'])){$weight=$_REQUEST['weight'];}else{ echo "weight. Not Found";exit;}
		if(isset($_REQUEST['unit'])){$unit=$_REQUEST['unit'];}else{ echo "unit. Not Found";exit;}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{ $remarks= '';}
		
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['stock_inout_id']))
		{
			
			$data=array(
							'entry_date'=>"$entry_date",
							'inout'=>"OUT",
							'stock_dept'=>"$dept",
							'out_to'=>"$out_to",
							'size'=>"$size",
							'dia'=>"$dia",
							'oil'=>"$oil",
							'grade_id'=>"$grade",
							'no_of_coils'=>"$no_of_coils",
							'weight'=>"$weight",
							'unit'=>"$unit",
							'remarks'=>"$remarks",
							
							'save_by'=>"$user_email",
							'save_date'=>"$today",
						);
				$stock_inout_id=$this->Mymodel->insertdata_withid('stock_inout',$data);
				$this->update_stock_via_id($stock_inout_id,'SUB');//add old qty in stock
				echo "Save";
		}//insert
		
		
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['stock_inout_id']))
		{
			$stock_inout_id =$_REQUEST['stock_inout_id'];
			$this->update_stock_via_id($stock_inout_id,'ADD');//sub old qty in stock
			$data=array(
							'entry_date'=>"$entry_date",
							'stock_dept'=>"$dept",
							'out_to'=>"$out_to",
							'size'=>"$size",
							'dia'=>"$dia",
							'oil'=>"$oil",
							'grade_id'=>"$grade",
							'no_of_coils'=>"$no_of_coils",
							'weight'=>"$weight",
							'unit'=>"$unit",
							'remarks'=>"$remarks",
							  
							'update_by'=>"$user_email",
							'update_date'=>"$today",
						);
				$where=array('stock_inout_id'=>"$stock_inout_id");   
				$this->Mymodel->update('stock_inout',$data,$where);
				$this->update_stock_via_id($stock_inout_id,'SUB');//add old qty in stock
				echo "Update";
		}//update
		else
		{
			//exit
			echo "Not Save. Try Again. No Data Found.";
		}//exit
	
	}//function close
	
	public function issue_consumption_report()
	{
		$search_date1 = isset($_REQUEST['search_date1']) ? $_REQUEST['search_date1'] : date('01-m-Y');
		$search_date2 = isset($_REQUEST['search_date2']) ? $_REQUEST['search_date2'] : date('t-m-Y');

		$first_date = $this->Base->change_date_ymd($search_date1);
		$last_date = $this->Base->change_date_ymd($search_date2);

		// Calculate 3 months range
		$first_dt_obj = new DateTime($first_date);
		$first_day_curr_month = $first_dt_obj->format('Y-m-01');
		$three_months_start = date('Y-m-d', strtotime('-3 month', strtotime($first_day_curr_month)));
		$three_months_end = date('Y-m-d', strtotime('-1 day', strtotime($first_day_curr_month)));

		// Calculate last month range
		$last_month_start = date('Y-m-d', strtotime('-1 month', strtotime($first_day_curr_month)));
		$last_month_end = date('Y-m-d', strtotime('-1 day', strtotime($first_day_curr_month)));

		// 1. Fetch 3 Month issue sums
		$query_3m = $this->db->query("
			SELECT A.product_id, SUM(A.issuequnt) as qty 
			FROM indent_store_req_details as A 
			LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN '$three_months_start' AND '$three_months_end'
			GROUP BY A.product_id
		")->result_array();
		$map_3m = [];
		foreach ($query_3m as $row) {
			$map_3m[$row['product_id']] = floatval($row['qty']);
		}

		// 2. Fetch Last Month issue sums
		$query_1m = $this->db->query("
			SELECT A.product_id, SUM(A.issuequnt) as qty 
			FROM indent_store_req_details as A 
			LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN '$last_month_start' AND '$last_month_end'
			GROUP BY A.product_id
		")->result_array();
		$map_1m = [];
		foreach ($query_1m as $row) {
			$map_1m[$row['product_id']] = floatval($row['qty']);
		}

		// 3. Fetch Current Period issues per date
		$query_curr = $this->db->query("
			SELECT A.product_id, B.entry_date, SUM(A.issuequnt) as qty 
			FROM indent_store_req_details as A 
			LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN '$first_date' AND '$last_date'
			GROUP BY A.product_id, B.entry_date
		")->result_array();
		$map_curr = [];
		$map_curr_totals = [];
		foreach ($query_curr as $row) {
			$map_curr[$row['product_id']][$row['entry_date']] = floatval($row['qty']);
			if (!isset($map_curr_totals[$row['product_id']])) {
				$map_curr_totals[$row['product_id']] = 0;
			}
			$map_curr_totals[$row['product_id']] += floatval($row['qty']);
		}

		// 4. Fetch Current Stocks
		$query_stock = $this->db->query("
			SELECT product_id, SUM(recive_stock_level) as stock 
			FROM product_stock 
			GROUP BY product_id
		")->result_array();
		$map_stock = [];
		foreach ($query_stock as $row) {
			$map_stock[$row['product_id']] = floatval($row['stock']);
		}

		// 5. Fetch all active products
		$products = $this->db->query("
			SELECT product_id, name, reorder, economic, max_level, product_type, row_mat_puc, con_mat_puc 
			FROM product 
			WHERE status='Active' 
			ORDER BY name ASC
		")->result_array();

		// Compile list of dates in the range
		$period = new DatePeriod(
			new DateTime($first_date),
			new DateInterval('P1D'),
			(new DateTime($last_date))->modify('+1 day')
		);
		$dates_list = [];
		foreach ($period as $date_val) {
			$dates_list[] = $date_val->format('Y-m-d');
		}

		// Separate products into tabs
		$tabs = [
			'RM' => [],
			'Consumable' => [],
			'Other' => []
		];

		foreach ($products as $p) {
			$pid = $p['product_id'];
			
			// Determine product tab category
			$type = 'Other';
			if ($p['row_mat_puc'] == 1 || $p['product_type'] == 'RM') {
				$type = 'RM';
			} elseif ($p['con_mat_puc'] == 1 || $p['product_type'] == 'Consumable') {
				$type = 'Consumable';
			}

			// Compile calculations
			$three_month_avg = isset($map_3m[$pid]) ? round($map_3m[$pid] / 3, 2) : 0.00;
			$last_month_qty = isset($map_1m[$pid]) ? $map_1m[$pid] : 0.00;
			$current_total = isset($map_curr_totals[$pid]) ? $map_curr_totals[$pid] : 0.00;
			
			// Comparison
			$diff = $current_total - $three_month_avg;
			if ($three_month_avg > 0) {
				$change_pct = round(($diff / $three_month_avg) * 100, 2);
				$comparison_text = ($diff > 0) ? "Higher (+$change_pct%)" : "Lower ($change_pct%)";
				$comparison_class = ($diff > 0) ? "text-warning font-weight-bold" : "text-success";
			} else {
				$comparison_text = ($current_total > 0) ? "Higher (+100%)" : "Normal";
				$comparison_class = ($current_total > 0) ? "text-warning font-weight-bold" : "text-muted";
			}

			// Current stock
			$current_stock = isset($map_stock[$pid]) ? $map_stock[$pid] : 0.00;

			// Daily avg for stock duration
			$daily_avg = 0.00;
			if ($three_month_avg > 0) {
				$daily_avg = $three_month_avg / 30;
			} elseif ($current_total > 0) {
				$days_in_period = count($dates_list);
				if ($days_in_period > 0) {
					$daily_avg = $current_total / $days_in_period;
				}
			}

			// Days left
			$days_left = 'N/A';
			if ($daily_avg > 0) {
				$days_left = round($current_stock / $daily_avg, 1);
			}

			// Reorder recommendation
			$reorder_level = floatval($p['reorder']);
			
			// Assess levels
			$is_days_low = ($days_left !== 'N/A' && $days_left < 7);
			$is_stock_low = ($reorder_level > 0 && $current_stock <= $reorder_level);

			if ($is_days_low && $is_stock_low) {
				$reorder_status = 'critical';
				$badge_text = 'CRITICAL REORDER';
				$badge_class = 'badge-danger';
				$badge_style = 'animation: pulse 2s infinite; font-weight: bold; text-transform: uppercase; background-color: #ef4444 !important; color: #ffffff !important;';
			} elseif ($is_stock_low) {
				$reorder_status = 'low_stock';
				$badge_text = 'LOW STOCK';
				$badge_class = 'badge-warning';
				$badge_style = 'font-weight: bold; text-transform: uppercase; background-color: #f97316 !important; color: #ffffff !important;'; // Orange
			} elseif ($is_days_low) {
				$reorder_status = 'low_days';
				$badge_text = 'LOW DAYS';
				$badge_class = 'badge-info';
				$badge_style = 'font-weight: bold; text-transform: uppercase; background-color: #3b82f6 !important; color: #ffffff !important;'; // Blue
			} else {
				$reorder_status = 'safe';
				$badge_text = 'SAFE';
				$badge_class = 'badge-success';
				$badge_style = 'font-weight: bold; text-transform: uppercase; background-color: #10b981 !important; color: #ffffff !important;'; // Green
			}

			$tabs[$type][] = [
				'product_id' => $pid,
				'name' => $p['name'],
				'reorder' => $reorder_level,
				'economic' => $p['economic'],
				'max_level' => $p['max_level'],
				'three_month_avg' => $three_month_avg,
				'last_month_qty' => $last_month_qty,
				'current_total' => $current_total,
				'comparison_text' => $comparison_text,
				'comparison_class' => $comparison_class,
				'current_stock' => $current_stock,
				'days_left' => $days_left,
				'reorder_status' => $reorder_status,
				'badge_text' => $badge_text,
				'badge_class' => $badge_class,
				'badge_style' => $badge_style,
				'daily_issues' => isset($map_curr[$pid]) ? $map_curr[$pid] : []
			];
		}

		$result['tabs'] = $tabs;
		$result['dates_list'] = $dates_list;
		$result['search_date1'] = $search_date1;
		$result['search_date2'] = $search_date2;

		$this->load->view('store/issue/consumption_report', $result);
	}

}//close class
