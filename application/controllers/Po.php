<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Po extends CI_Controller {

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


	//geting last purchase deatisl at new po entry
	public function get_product_last_purchase_details()
	{
		if(isset($_REQUEST['product_id']) and isset($_REQUEST['supplier_id']))
		{
			$product_id = $_REQUEST['product_id'];
			$supplier_id = $_REQUEST['supplier_id'];
			
			// 1. Determine intra-state (CGST+SGST) vs inter-state (IGST) dynamically against active company
			$gst_type_label = $this->Suppliermodel->get_supplier_gst_type($supplier_id);
			$is_same_state = ($gst_type_label === 'SGST & CGST');
			
			// 2. Fetch product HSN, base GST percentages, purchase rate, unit, and save_date from product table
			$prod_query = $this->db->query("SELECT hsn_code, sgst, cgst, igst, purchase_rate, unit_id, save_date FROM product WHERE product_id = ?", array($product_id));
			$prod_data = $prod_query->result_array();
			
			$hsn = '';
			$prod_sgst = 0.00;
			$prod_cgst = 0.00;
			$prod_igst = 0.00;
			$base_purchase_rate = 0.00;
			$base_unit = '';
			$prod_save_date = '';
			
			if (!empty($prod_data)) {
				$hsn = $prod_data[0]['hsn_code'];
				$prod_sgst = (float)$prod_data[0]['sgst'];
				$prod_cgst = (float)$prod_data[0]['cgst'];
				$prod_igst = (float)$prod_data[0]['igst'];
				$base_purchase_rate = (float)$prod_data[0]['purchase_rate'];
				$base_unit = $prod_data[0]['unit_id'];
				$prod_save_date = isset($prod_data[0]['save_date']) ? trim($prod_data[0]['save_date']) : '';
			}
			
			// Determine tax rates based on active company vs supplier state
			if ($is_same_state) {
				$itemsgst = $prod_sgst;
				$itemcgst = $prod_cgst;
				$itemigst = 0.00;
			} else {
				$itemsgst = 0.00;
				$itemcgst = 0.00;
				$itemigst = $prod_igst;
			}
			
			// Only consider active parent invoices saved on/after this product was created (prevents stale/orphan IDs)
			$date_filter_sql = '';
			$this_sup_params = array($supplier_id, $product_id);
			$other_sup_params = array($supplier_id, $product_id);
			if ($prod_save_date !== '' && $prod_save_date !== '0000-00-00 00:00:00') {
				$date_filter_sql = " AND pie.save_date >= ? ";
				$this_sup_params[] = $prod_save_date;
				$other_sup_params[] = $prod_save_date;
			}
			
			// 3. Last purchase from this supplier in product_invoice_entry_details
			$this_sup_query = $this->db->query("
				SELECT d.price as rate, d.discount as disc, d.net as qty, d.unitname_id, d.invoice_date as po_date, d.invoice_no as po_no, d.poid, COALESCE(ped.po_entry_id, 0) AS resolved_po_id
				FROM product_invoice_entry_details AS d
				INNER JOIN product_invoice_entry AS pie ON pie.product_invoice_entry_id = d.product_invoice_entry_id
				LEFT JOIN po_entry_details AS ped ON ped.po_entry_details_id = CAST(COALESCE(NULLIF(d.poid,''),'0') AS UNSIGNED)
				WHERE d.supplier_id = ? AND d.product_id = ? AND pie.status = 'Active' $date_filter_sql
				ORDER BY d.details_id DESC LIMIT 1
			", $this_sup_params);
			$this_sup_data = $this_sup_query->result_array();
			
			// Last purchase from other suppliers in product_invoice_entry_details
			$other_sup_query = $this->db->query("
				SELECT d.price as rate, d.discount as disc, d.net as qty, d.unitname_id, d.invoice_date as po_date, d.invoice_no as po_no, d.poid, COALESCE(ped.po_entry_id, 0) AS resolved_po_id, d.supplier_id
				FROM product_invoice_entry_details AS d
				INNER JOIN product_invoice_entry AS pie ON pie.product_invoice_entry_id = d.product_invoice_entry_id
				LEFT JOIN po_entry_details AS ped ON ped.po_entry_details_id = CAST(COALESCE(NULLIF(d.poid,''),'0') AS UNSIGNED)
				WHERE d.supplier_id != ? AND d.product_id = ? AND pie.status = 'Active' $date_filter_sql
				ORDER BY d.details_id DESC LIMIT 1
			", $other_sup_params);
			$other_sup_data = $other_sup_query->result_array();
			
			// Determine rate, discount, net, unit, and PCC status
			$rate = '';
			$rate_disc = '';
			$rate_net = '';
			$product_unit = '';
			$pcc_img_status = 'NO';
			
			if (!empty($this_sup_data)) {
				$rate = $this_sup_data[0]['rate'];
				$rate_disc = $this_sup_data[0]['disc'];
				$product_unit = !empty($this_sup_data[0]['unitname_id']) ? $this_sup_data[0]['unitname_id'] : $base_unit;
				$rate_net = (float)$rate - ((float)$rate * (float)$rate_disc / 100);
				
				$poid = intval($this_sup_data[0]['resolved_po_id']);
				$pcc_img_status = ($poid > 0) ? $this->Pomodel->get_pcc_image_details_with_id($poid) : 'NO';
			} elseif (!empty($other_sup_data)) {
				$rate = $other_sup_data[0]['rate'];
				$rate_disc = $other_sup_data[0]['disc'];
				$product_unit = !empty($other_sup_data[0]['unitname_id']) ? $other_sup_data[0]['unitname_id'] : $base_unit;
				$rate_net = (float)$rate - ((float)$rate * (float)$rate_disc / 100);
				
				$poid = intval($other_sup_data[0]['resolved_po_id']);
				$pcc_img_status = ($poid > 0) ? $this->Pomodel->get_pcc_image_details_with_id($poid) : 'NO';
			} else {
				$rate = ($base_purchase_rate > 0) ? $base_purchase_rate : '';
				$rate_disc = 0;
				$rate_net = ($base_purchase_rate > 0) ? $base_purchase_rate : '';
				$product_unit = $base_unit;
			}
			
			// Build Supplier information strings for row INFO field (rowdiv)
			$this_sup_info = "This Sup: None";
			if (!empty($this_sup_data)) {
				$this_sup_info = "This Sup: Rs " . $this_sup_data[0]['rate'] . " (" . $this_sup_data[0]['po_date'] . ")";
			}
			
			$other_sup_info = "Other: None";
			if (!empty($other_sup_data)) {
				$other_sup_name = '';
				$other_sup_id = $other_sup_data[0]['supplier_id'];
				$other_sup_data_query = $this->db->query("SELECT name FROM supplier WHERE id = ?", array($other_sup_id));
				$other_sup_data_res = $other_sup_data_query->result_array();
				if (!empty($other_sup_data_res)) {
					$other_sup_name = $other_sup_data_res[0]['name'];
				}
				$other_sup_info = "Other: Rs " . $other_sup_data[0]['rate'] . " (" . $other_sup_data[0]['po_date'] . ", Qty: " . $other_sup_data[0]['qty'] . ", Sup: " . $other_sup_name . ")";
			}
			
			$gst_details = "$this_sup_info | $other_sup_info";
			
			echo $product_unit.'~'.$rate.'~'.$pcc_img_status.'~'.$hsn.'~'.$gst_details.'~'.$rate_disc.'~'.$rate_net.'~'.$itemsgst.'~'.$itemcgst.'~'.$itemigst;
		}
	}


	//get product list form po when po invoice entry time
	function get_product_form_po_details_with_supplier_id()
	{
		if(isset($_REQUEST['id']))
		{
			$supplier_id = $_REQUEST['id'];
			$validity_permisson = $this->Company->po_invoice_entry_details_validation();
			$out = $this->Pomodel->get_product_form_po_details_with_supplier_id($supplier_id,$validity_permisson,'');
			?>
				<option value="">Select</option>
			<?php
			if(!empty($out))
			{
				foreach($out as $r)
				{
					?><option value="<?php echo $r['product_id'];?>"><?php echo $r['name'];?></option><?php
				}
			}//else
		}//get id
	}//function close


	//get po no  list form po when po invoice entry time
	function get_pono_form_po_details_with_supplier_id_and_product_id()
	{
		if(isset($_REQUEST['supplier_id']) and isset($_REQUEST['product_id']))
		{
			$supplier_id = $_REQUEST['supplier_id'];
			$product_id = $_REQUEST['product_id'];
			$validity_permisson = $this->Company->po_invoice_entry_details_validation();
			$out = $this->Pomodel->get_pono_form_po_details_with_supplier_id_and_product_id($supplier_id,$product_id,$validity_permisson,'');
			?>
				<option value="">Select</option>
			<?php
			if(!empty($out))
			{
				foreach($out as $r)
				{
					?><option value="<?php echo $r['po_entry_details_id'];?>"><?php echo $r['po_no'];?></option><?php
				}
			}//else
		}//get id
	}//function close


	//po full details form po details id
	public function get_po_details()
	{
		if(isset($_REQUEST['poid_details_id']))
		{
			if(strlen($_REQUEST['poid_details_id'])>0 and $_REQUEST['poid_details_id']!='Direct')
			{
				$poid_details_id = $_REQUEST['poid_details_id'];
				$product = $this->Pomodel->get_po_product_details_with_podetails_id($poid_details_id);
				if (!empty($product)) {
					$row = $product[0];
					$qty = floatval($row['qunt']);
					$rec = ($row['rev_qunt'] !== '' && $row['rev_qunt'] !== NULL) ? floatval($row['rev_qunt']) : 0;
					$rem = max(0, $qty - $rec);
					$sgst = ($row['itemsgst'] !== '' && $row['itemsgst'] !== NULL) ? $row['itemsgst'] : '0';
					$cgst = ($row['itemcgst'] !== '' && $row['itemcgst'] !== NULL) ? $row['itemcgst'] : '0';
					$igst = ($row['itemigst'] !== '' && $row['itemigst'] !== NULL) ? $row['itemigst'] : '0';
					echo $qty.'~'.$rec.'~'.$rem.'~'.$row['unitname_id'].'~'.$row['hsn'].'~'.$row['net'].'~'.$sgst.'~'.$cgst.'~'.$igst;
				}
			}
		}
	}//function close

	private function is_owner_or_admin()
	{
		$adm = strtolower(trim((string)$this->session->userdata('admin')));
		if (in_array($adm, array('1', 'yes', 'true', 'admin', 'owner'), true)) {
			return true;
		}
		if (intval($this->session->userdata('login_emp_id')) === 1) {
			return true;
		}
		if ($this->db->table_exists('employee')) {
			$has_marked_owner = $this->db->query("SELECT COUNT(*) AS c FROM employee WHERE LOWER(TRIM(COALESCE(owner,''))) IN ('1','yes','true','admin','owner')")->row_array();
			if (intval($has_marked_owner['c'] ?? 0) === 0) {
				return true;
			}
		}
		return false;
	}

	// AJAX for invoice/entry_via_po.php: list Approved (stage 4) & Sent (stage 5) POs with pending qty
	public function get_active_pos_for_supplier()
	{
		$supplier_id = intval($this->input->post_get('supplier_id'));
		echo '<option value="">Select PO</option>';
		if ($supplier_id <= 0) {
			return;
		}
		$validity_permisson = $this->Company->po_invoice_entry_details_validation();
		$today = date('Y-m-d');
		$sql = "
			SELECT PE.po_id, PE.po_no
			FROM po_entry PE
			WHERE PE.supplier_id = ?
			  AND PE.status = 'Active'
			  AND PE.stage IN ('4', '5')
			  AND COALESCE(PE.invoice_entry_disable, 0) != 1
		";
		$params = array($supplier_id);
		if ($validity_permisson !== 'Yes') {
			$sql .= " AND PE.po_validity >= ? ";
			$params[] = $today;
		}
		$sql .= "
			  AND EXISTS (
			      SELECT 1 FROM po_entry_details PED
			      WHERE PED.po_entry_id = PE.po_id
			        AND PED.stage = '0'
			        AND CAST(PED.qunt AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(PED.rev_qunt,''),'0') AS DECIMAL(12,2))
			  )
			ORDER BY PE.po_no DESC
		";
		$rows = $this->db->query($sql, $params)->result_array();
		foreach ($rows as $r) {
			echo '<option value="' . intval($r['po_id']) . '">' . htmlspecialchars($r['po_no'], ENT_QUOTES, 'UTF-8') . '</option>';
		}
	}

	// AJAX for invoice/entry_via_po.php: list pending products on selected PO
	public function get_pending_products_for_po()
	{
		$po_id = intval($this->input->post_get('po_id'));
		echo '<option value="">Select Product</option>';
		if ($po_id <= 0) {
			return;
		}
		$rows = $this->db->query("
			SELECT A.po_entry_details_id, A.product_id, COALESCE(B.name, CONCAT('Product #', A.product_id)) AS name
			FROM po_entry_details A
			LEFT JOIN product B ON B.product_id = A.product_id
			WHERE A.po_entry_id = ?
			  AND A.stage = '0'
			  AND CAST(A.qunt AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.rev_qunt,''),'0') AS DECIMAL(12,2))
			ORDER BY B.name ASC
		", array($po_id))->result_array();
		foreach ($rows as $r) {
			echo '<option value="' . intval($r['product_id']) . '" data-po-details-id="' . intval($r['po_entry_details_id']) . '">' . htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') . '</option>';
		}
	}







	//-delete product form po
	public function delete_po_product()
	{
		if(isset($_REQUEST['po_details_val2']) and $_REQUEST['po_details_val2']>0)
		{
			$po_entry_details_id = $_REQUEST['po_details_val2'];
			echo $this->Pomodel->delete_po_product_with_id($po_entry_details_id);
		}
		else
		{
			echo "No Id Found.";
		}//if
	}//function close


	
	



















	//-------------------------------new po
	public function add()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['unit'] = $this->Base->get_all_unit();
		$result['selected_supplier'] = array();

		// Active company settings from company table
		$company_id = $this->session->userdata('company_id');
		$comp = $this->db->select('po_print_term_condition_status, po_print_term_condition, po_expire_after_days')
			->from('company')
			->where('company_id', $company_id)
			->get()
			->row_array();
		$result['default_terms'] = (!empty($comp) && isset($comp['po_print_term_condition_status']) && $comp['po_print_term_condition_status'] === 'Yes' && !empty($comp['po_print_term_condition']))
			? $comp['po_print_term_condition']
			: '';
		$result['po_expire_days'] = (!empty($comp) && !empty($comp['po_expire_after_days']) && intval($comp['po_expire_after_days']) > 0)
			? intval($comp['po_expire_after_days'])
			: 28;
		$result['is_owner_admin'] = $this->is_owner_or_admin();

		// Preload latest active RM purchase rates for Supplier Rate Spike Guard
		$rm_last_rate_map = array();
		if ($this->db->table_exists('product')) {
			$pr_rows = $this->db->query("SELECT product_id, COALESCE(purchase_rate, 0) AS pr FROM product WHERE COALESCE(purchase_rate, 0) > 0")->result_array();
			foreach ($pr_rows as $prr) {
				$rm_last_rate_map[intval($prr['product_id'])] = round(floatval($prr['pr']), 2);
			}
		}
		if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry')) {
			$ir_rows = $this->db->query("
				SELECT D.product_id, D.price AS rate
				FROM product_invoice_entry_details D
				INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
				INNER JOIN (
					SELECT D2.product_id, MAX(D2.details_id) AS max_id
					FROM product_invoice_entry_details D2
					INNER JOIN product_invoice_entry I2 ON I2.product_invoice_entry_id = D2.product_invoice_entry_id
					WHERE I2.status = 'Active' AND CAST(D2.price AS DECIMAL(12,2)) > 0
					GROUP BY D2.product_id
				) X ON X.max_id = D.details_id
				WHERE I.status = 'Active'
			")->result_array();
			foreach ($ir_rows as $irr) {
				$rv = floatval($irr['rate']);
				if ($rv > 0) {
					$rm_last_rate_map[intval($irr['product_id'])] = round($rv, 2);
				}
			}
		}
		$result['rm_last_rate_map'] = $rm_last_rate_map;

		// Load supplier RFQ / Quotation / Indent lists for picker popup
		$result['rfq_list'] = array();
		if ($this->db->table_exists('erp_rfq_comparisons')) {
			$result['rfq_list'] = $this->db->query("
				SELECT R.*,
				       COALESCE(P.name, R.product_name, '') AS prod_label,
				       COALESCE(P.hsn_code, '7217') AS prod_hsn,
				       COALESCE(P.unit_id, 1) AS prod_unit_id,
				       COALESCE(P.product_type, 'RM') AS prod_type
				FROM erp_rfq_comparisons R
				LEFT JOIN product P ON P.product_id = R.product_id
				WHERE R.company_id = ?
				ORDER BY R.id DESC
				LIMIT 100
			", array(intval($company_id)))->result_array();
		}
		$result['sales_quote_list'] = array();
		if ($this->db->table_exists('erp_quotations')) {
			$result['sales_quote_list'] = $this->db->query("
				SELECT id, quote_no, quote_date, customer_name, grand_total, status, remarks
				FROM erp_quotations
				WHERE company_id = ?
				ORDER BY id DESC
				LIMIT 100
			", array(intval($company_id)))->result_array();
		}
		$result['indent_list'] = array();
		if ($this->db->table_exists('erp_purchase_indents')) {
			$result['indent_list'] = $this->db->query("
				SELECT id, indent_no, indent_date, product_name, grade_name, req_qty, needed_by, status, linked_po_no
				FROM erp_purchase_indents
				WHERE company_id = ?
				ORDER BY id DESC
				LIMIT 100
			", array(intval($company_id)))->result_array();
		}

		$seg3 = (string)$this->uri->segment(3);
		$seg4 = intval($this->uri->segment(4));

		if ($seg3 === 'indent' && $seg4 > 0 && $this->db->table_exists('erp_purchase_indents'))
		{
			$ind = $this->db->get_where('erp_purchase_indents', array('id' => $seg4))->row_array();
			if (!empty($ind)) {
				$pid = intval($ind['product_id']);
				$prod = ($pid > 0) ? $this->db->get_where('product', array('product_id' => $pid))->row_array() : array();
				$ptype = !empty($prod['product_type']) ? $prod['product_type'] : 'RM';
				$rate  = !empty($prod['purchase_rate']) ? floatval($prod['purchase_rate']) : 0.0;
				$qty   = floatval($ind['req_qty']);
				$amt   = round($qty * $rate, 2);
				$gst_amt = round($amt * 0.18, 2);
				$unit_id = !empty($prod['unit_id']) ? intval($prod['unit_id']) : 1;

				$result['res2'] = array(array(
					'po_type'                => $ptype,
					'indent_ref'             => $ind['indent_no'],
					'expected_delivery_date' => $ind['needed_by'] ?: '',
					'remarks'                => trim('From Indent ' . $ind['indent_no'] . ($ind['remarks'] ? (' — ' . $ind['remarks']) : '')),
				));
				$result['res3'] = array(array(
					'po_entry_details_id' => 0,
					'product_id'          => $pid,
					'goodsdetails'        => trim(($ind['grade_name'] ? ('Grade: ' . $ind['grade_name'] . ' ') : '') . ($ind['remarks'] ?: '')),
					'hsn'                 => !empty($prod['hsn_code']) ? $prod['hsn_code'] : '7217',
					'unitname_id'         => $unit_id,
					'qunt'                => $qty,
					'rate'                => $rate,
					'disc'                => 0,
					'net'                 => $rate,
					'amount'              => $amt,
					'itemsgst'            => 9,
					'itemcgst'            => 9,
					'itemigst'            => 0,
					'itemgstrs'           => $gst_amt,
				));
				$result['prefill_notice'] = 'Pre-filled from Approved Purchase Indent ' . $ind['indent_no'] . ' — please select Supplier & verify rate.';
			}
		}
		elseif ($seg3 === 'rfq' && $seg4 > 0 && $this->db->table_exists('erp_rfq_comparisons'))
		{
			$rfq = $this->db->get_where('erp_rfq_comparisons', array('id' => $seg4))->row_array();
			if (!empty($rfq)) {
				$pid = intval($rfq['product_id']);
				$sid = intval($rfq['selected_supplier_id']);
				$prod = ($pid > 0) ? $this->db->get_where('product', array('product_id' => $pid))->row_array() : array();
				$ptype = !empty($prod['product_type']) ? $prod['product_type'] : 'RM';
				$rate  = floatval($rfq['selected_rate']);
				$qty   = floatval($rfq['qty_kg']);
				$amt   = round($qty * $rate, 2);
				$gst_amt = round($amt * 0.18, 2);
				$unit_id = !empty($prod['unit_id']) ? intval($prod['unit_id']) : 1;

				$gst_type = 'CGST_SGST';
				if ($sid > 0) {
					$sup_res = $this->Suppliermodel->get_supplier_with_id($sid);
					if (!empty($sup_res)) {
						$result['selected_supplier'] = $sup_res[0];
						$gst_type = $this->Suppliermodel->get_supplier_gst_type($sid);
						$result['selected_supplier']['computed_gst_type'] = $gst_type;
					}
				}
				$is_igst = (stripos((string)$gst_type, 'IGST') !== false);

				$result['res2'] = array(array(
					'supplier_id'    => $sid > 0 ? $sid : '',
					'po_type'        => $ptype,
					'quotation_ref'  => $rfq['rfq_no'],
					'quotation_date' => $rfq['rfq_date'],
					'gst_type'       => $gst_type,
					'remarks'        => trim('From L1 RFQ ' . $rfq['rfq_no'] . ' (' . $rfq['selected_supplier_name'] . ') ' . ($rfq['remarks'] ?: '')),
				));
				$result['res3'] = array(array(
					'po_entry_details_id' => 0,
					'product_id'          => $pid,
					'goodsdetails'        => trim(($rfq['grade_name'] ? ('Grade: ' . $rfq['grade_name'] . ' ') : '') . ($rfq['remarks'] ?: '')),
					'hsn'                 => !empty($prod['hsn_code']) ? $prod['hsn_code'] : '7217',
					'unitname_id'         => $unit_id,
					'qunt'                => $qty,
					'rate'                => $rate,
					'disc'                => 0,
					'net'                 => $rate,
					'amount'              => $amt,
					'itemsgst'            => $is_igst ? 0 : 9,
					'itemcgst'            => $is_igst ? 0 : 9,
					'itemigst'            => $is_igst ? 18 : 0,
					'itemgstrs'           => $gst_amt,
				));
				$result['prefill_notice'] = 'Pre-filled from L1 RFQ ' . $rfq['rfq_no'] . ' (Winner: ' . $rfq['selected_supplier_name'] . ' @ ₹' . number_format($rate, 2) . '/Kg).';
			}
		}
		elseif(strlen($seg3)>0 && is_numeric($seg3))
		{
			$id = $seg3;
			$result['res2'] = $this->Pomodel->get_po_details_with_id($id);
			$result['res3'] = $this->Pomodel->get_po_product_details_with_id($id);
			if (!empty($result['res2']) && !empty($result['res2'][0]['supplier_id'])) {
				$sup_res = $this->Suppliermodel->get_supplier_with_id($result['res2'][0]['supplier_id']);
				if (!empty($sup_res)) {
					$result['selected_supplier'] = $sup_res[0];
					$result['selected_supplier']['computed_gst_type'] = $this->Suppliermodel->get_supplier_gst_type($result['res2'][0]['supplier_id']);
				}
			}
		}
		elseif (empty($result['res3']) && $this->session->userdata('po_prefill_rm'))
		{
			$rm_items = $this->session->userdata('po_prefill_rm');
			$this->session->unset_userdata('po_prefill_rm');
			if (is_array($rm_items) && !empty($rm_items)) {
				$built = array();
				$names = array();
				foreach ($rm_items as $ri) {
					$pid = intval($ri['product_id'] ?? 0);
					$qty = round(floatval($ri['qty'] ?? 0), 2);
					$nm  = trim((string)($ri['name'] ?? ''));
					if ($qty <= 0) continue;
					$p = ($pid > 0) ? $this->db->get_where('product', array('product_id' => $pid))->row_array() : null;
					if (empty($p) && $nm !== '') {
						$clean_nm = trim(preg_replace('/\s*\(Not in RM Master\)\s*$/i', '', $nm));
						$p = $this->db->query("SELECT * FROM product WHERE UPPER(TRIM(name)) = UPPER(?) LIMIT 1", array($clean_nm))->row_array();
						if (!empty($p)) $pid = intval($p['product_id']);
					}
					$names[] = !empty($p['name']) ? $p['name'] : $nm;
					$built[] = array(
						'product_id'   => $pid,
						'goodsdetails' => $p['details'] ?? $nm,
						'hsn'          => $p['hsn_code'] ?? '7217',
						'unitname_id'  => intval($p['unit_id'] ?? 1),
						'qunt'         => $qty,
						'rate'         => floatval($p['purchase_rate'] ?? 0),
						'disc'         => 0,
						'net'          => floatval($p['purchase_rate'] ?? 0),
						'amount'       => round($qty * floatval($p['purchase_rate'] ?? 0), 2),
						'itemsgst'     => 0,
						'itemcgst'     => 0,
						'itemigst'     => 0,
						'itemgstrs'    => 0,
					);
				}
				if (!empty($built)) {
					$result['res3'] = $built;
					$result['prefill_notice'] = 'Pre-filled ' . count($built) . ' RM wire(s) from Production Plan MRP: ' . implode(', ', $names);
				}
			}
		}
		$this->load->view('po/new_po',$result);
	}//function close

	// Store selected MRP RM rows in session so Welcome/home?Po/add opens pre-filled cleanly in a new tab
	public function set_prefill_rm()
	{
		header('Content-Type: application/json');
		$raw = (string)$this->input->post('items');
		$items = json_decode($raw, true);
		if (!is_array($items) || empty($items)) {
			echo json_encode(array('status' => 'error', 'message' => 'No RM items selected.'));
			return;
		}
		$this->session->set_userdata('po_prefill_rm', $items);
		echo json_encode(array('status' => 'success', 'count' => count($items)));
	}


	//Po Save
	public function save()
	{
		
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['supplier_id'])){ $supplier_id=$_REQUEST['supplier_id'];}else{ echo "No supplier found";exit;}
		if(isset($_REQUEST['po_date']))
		{ 
			$po_date1 = $this->Base->change_date_ymd($_REQUEST['po_date']);
			$po_save_no = $this->Pomodel->get_next_po_no($po_date1);
		}
		if(isset($_REQUEST['po_valid'])){ $po_valid = $this->Base->change_date_ymd($_REQUEST['po_valid']);}
		$po_type = isset($_REQUEST['po_type']) ? trim($_REQUEST['po_type']) : '';
		$com_qut_ref = isset($_REQUEST['com_qut_ref']) ? trim($_REQUEST['com_qut_ref']) : '';
		$quotation_date = (!empty($_REQUEST['quotation_date'])) ? $this->Base->change_date_ymd($_REQUEST['quotation_date']) : NULL;
		$com_indent_ref = isset($_REQUEST['com_indent_ref']) ? trim($_REQUEST['com_indent_ref']) : '';
		$expected_delivery_date = (!empty($_REQUEST['expected_delivery_date'])) ? $this->Base->change_date_ymd($_REQUEST['expected_delivery_date']) : NULL;
		if(!empty($_REQUEST['current_stage'])){$current_stage=$_REQUEST['current_stage'];}else{$current_stage='1';}
		$direct_approve = (isset($_REQUEST['direct_approve']) && intval($_REQUEST['direct_approve']) === 1 && $this->is_owner_or_admin());

		// Snapshot supplier details & contact person
		$sup_row = $this->Suppliermodel->get_supplier_with_id($supplier_id);
		$s_name = !empty($sup_row[0]['name']) ? $sup_row[0]['name'] : '';
		$s_address = !empty($sup_row[0]['address']) ? $sup_row[0]['address'] : '';
		$s_city = !empty($sup_row[0]['city']) ? $sup_row[0]['city'] : '';
		$s_person_name = isset($_REQUEST['s_person_name']) ? trim($_REQUEST['s_person_name']) : (!empty($sup_row[0]['con_name1']) ? $sup_row[0]['con_name1'] : '');
		$s_person_mob = isset($_REQUEST['s_person_mob']) ? trim($_REQUEST['s_person_mob']) : (!empty($sup_row[0]['con_mob1']) ? $sup_row[0]['con_mob1'] : '');
		$s_email = isset($_REQUEST['s_email']) ? trim($_REQUEST['s_email']) : (!empty($sup_row[0]['email']) ? $sup_row[0]['email'] : (!empty($sup_row[0]['con_email1']) ? $sup_row[0]['con_email1'] : ''));

		//--------------------------------------row
		if(isset($_REQUEST['po_details_id'])){$po_details_id=explode('~',$_REQUEST['po_details_id']);}else{$po_details_id='';}
		if(isset($_REQUEST['goods'])){$goods=explode('~',$_REQUEST['goods']);}else{$goods='';}
		if(isset($_REQUEST['goodsdetails'])){$goodsdetails=explode('~',$_REQUEST['goodsdetails']);}else{$goodsdetails='';}
		if(isset($_REQUEST['hsn'])){$hsn=explode('~',$_REQUEST['hsn']);}else{$hsn='';}
		if(isset($_REQUEST['unitname'])){$unitname=explode('~',$_REQUEST['unitname']);}else{$unitname='';}
		if(isset($_REQUEST['qunt'])){$qunt=explode('~',$_REQUEST['qunt']);}else{$qunt='';}
		if(isset($_REQUEST['rate'])){$rate=explode('~',$_REQUEST['rate']);}else{$rate='';}
		if(isset($_REQUEST['disc'])){$disc=explode('~',$_REQUEST['disc']);}else{$disc='';}
		if(isset($_REQUEST['net'])){$net=explode('~',$_REQUEST['net']);}else{$net='';}
		if(isset($_REQUEST['total_amount'])){$amount=explode('~',$_REQUEST['total_amount']);$no_of_row=count($amount);}else{$amount='';$no_of_row=0;}
		if(isset($_REQUEST['itemsgst'])){$itemsgst=explode('~',$_REQUEST['itemsgst']);}else{$itemsgst='';}
		if(isset($_REQUEST['itemcgst'])){$itemcgst=explode('~',$_REQUEST['itemcgst']);}else{$itemcgst='';}
		if(isset($_REQUEST['itemigst'])){$itemigst=explode('~',$_REQUEST['itemigst']);}else{$itemigst='';}
		if(isset($_REQUEST['itemgstrs'])){$itemgstrs=explode('~',$_REQUEST['itemgstrs']);}else{$itemgstrs='';}
		//--------------------------------------row
		if(isset($_REQUEST['total_old'])){$total_old=$_REQUEST['total_old'];}else{$total_old='';}
		if(isset($_REQUEST['dis_per'])){$dis_per=$_REQUEST['dis_per'];}else{$dis_per='';}
		if(isset($_REQUEST['dis_amt'])){$dis_amt=$_REQUEST['dis_amt'];}else{$dis_amt='';}
		if(isset($_REQUEST['total'])){$total=$_REQUEST['total'];}else{$total='';}
		if(isset($_REQUEST['ffc_charge'])){$ffc_charge=$_REQUEST['ffc_charge'];}else{$ffc_charge='';}
		if(isset($_REQUEST['ffc_gst_per'])){$ffc_gst_per=$_REQUEST['ffc_gst_per'];}else{$ffc_gst_per='';}
		if(isset($_REQUEST['ffc_gst_amt'])){$ffc_gst_amt=$_REQUEST['ffc_gst_amt'];}else{$ffc_gst_amt='';}
		if(isset($_REQUEST['ffc_amt'])){$ffc_amt=$_REQUEST['ffc_amt'];}else{$ffc_amt='';}
		if(isset($_REQUEST['gst_type'])){$gst_type=$_REQUEST['gst_type'];}else{$gst_type='';}
		if(isset($_REQUEST['gstval'])){$gstval=$_REQUEST['gstval'];}else{$gstval='';}
		if(isset($_REQUEST['gstcharge'])){$gstcharge=$_REQUEST['gstcharge'];}else{$gstcharge='';}
		if(isset($_REQUEST['gstval2'])){$gstval2=$_REQUEST['gstval2'];}else{$gstval2='';}
		if(isset($_REQUEST['gstcharge2'])){$gstcharge2=$_REQUEST['gstcharge2'];}else{$gstcharge2='';}
		if(isset($_REQUEST['gstval3'])){$gstval3=$_REQUEST['gstval3'];}else{$gstval3='';}
		if(isset($_REQUEST['gstcharge3'])){$gstcharge3=$_REQUEST['gstcharge3'];}else{$gstcharge3='';}
		$sgst_total = (isset($_REQUEST['sgst_total']) && $_REQUEST['sgst_total'] !== '') ? floatval($_REQUEST['sgst_total']) : 0.00;
		$cgst_total = (isset($_REQUEST['cgst_total']) && $_REQUEST['cgst_total'] !== '') ? floatval($_REQUEST['cgst_total']) : 0.00;
		$igst_total = (isset($_REQUEST['igst_total']) && $_REQUEST['igst_total'] !== '') ? floatval($_REQUEST['igst_total']) : 0.00;
		if(isset($_REQUEST['roundoff'])){$roundoff=$_REQUEST['roundoff'];}else{$roundoff='';}
		if(isset($_REQUEST['rs_word'])){$rs_word=$_REQUEST['rs_word'];}else{$rs_word='';}
		if(isset($_REQUEST['grandtotal'])){$grandtotal=$_REQUEST['grandtotal'];}else{$grandtotal='';}
		if(isset($_REQUEST['del_schedule'])){$del_schedule=$_REQUEST['del_schedule'];}else{$del_schedule='';}
		if(isset($_REQUEST['payment_terms'])){$payment_terms=$_REQUEST['payment_terms'];}else{$payment_terms='';}
		if(isset($_REQUEST['del_place'])){$del_place=$_REQUEST['del_place'];}else{$del_place='';}
		if(isset($_REQUEST['mod_of_dis'])){$mod_of_dis=$_REQUEST['mod_of_dis'];}else{$mod_of_dis='';}
		if(isset($_REQUEST['loading_charge'])){$loading_charge=$_REQUEST['loading_charge'];}else{$loading_charge='';}
		$mtc_required = (isset($_REQUEST['mtc_required']) && $_REQUEST['mtc_required'] === 'Yes') ? 'Yes' : 'No';
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{$remarks='';}
		$terms_conditions = isset($_REQUEST['terms_conditions']) ? trim($_REQUEST['terms_conditions']) : '';
		if(isset($_REQUEST['order_by'])){$order_by=$_REQUEST['order_by'];}else{$order_by='';}
		if(isset($_REQUEST['department'])){$department=$_REQUEST['department'];}else{$department='';}
		if(isset($_REQUEST['mc_no'])){$mc_no=$_REQUEST['mc_no'];}else{$mc_no='';}
		
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['supplier_id']))
		{
				$insert_stage = $direct_approve ? '4' : (string)$current_stage;
				$data=array(
							 	'po_no'=>"$po_save_no",
								'po_type'=>"$po_type",
								'po_date'=>"$po_date1",
								'po_validity'=>"$po_valid",
								'quotation_ref'=>"$com_qut_ref",
								'quotation_date'=>$quotation_date,
								'indent_ref'=>"$com_indent_ref",
								'supplier_id'=>"$supplier_id",
								's_name'=>"$s_name",
								's_address'=>"$s_address",
								's_city'=>"$s_city",
								's_person_name'=>"$s_person_name",
								's_person_mob'=>"$s_person_mob",
								's_email'=>"$s_email",
								'total_old'=>"$total_old",
								'dis_per'=>"$dis_per",
								'dis_amt'=>"$dis_amt",
								'total'=>"$total",
								'ffc_charge'=>"$ffc_charge",
								'ffc_gst_per'=>"$ffc_gst_per",
								'ffc_gst_amt'=>"$ffc_gst_amt",
								'ffc_amt'=>"$ffc_amt",
								'gstcharge'=>"$gstcharge",
								'sgst_total'=>$sgst_total,
								'cgst_total'=>$cgst_total,
								'igst_total'=>$igst_total,
								'gst_type'=>"$gst_type",
								'roundoff'=>"$roundoff",
								'amount_word'=>"$rs_word",
								'grandtotal'=>"$grandtotal",
								'del_schedule'=>"$del_schedule",
								'expected_delivery_date'=>$expected_delivery_date,
								'payment_terms'=>"$payment_terms",
								'del_place'=>"$del_place",
								'mod_of_dis'=>"$mod_of_dis",
								'loading_charge'=>"$loading_charge",
								'mtc_required'=>"$mtc_required",
								'remarks'=>"$remarks",
								'terms_conditions'=>"$terms_conditions",
								'stage'=>"$insert_stage",
								'created_by'=>"$user_email",
								'created_date'=>"$today",
								'status'=>"Active",
							  	'order_by'=>"$order_by",
							 	'department'=>"$department",
							 	'mc_no'=>"$mc_no",
							 	'save_by'=>"$user_email",
							  	'save_date'=>"$today",
							);
				if ($direct_approve) {
					$data['dept_aproved_by']   = "$user_email";
					$data['dept_aproved_date'] = "$today";
					$data['aproved_by']        = "$user_email";
					$data['aproved_date']      = "$today";
				}
				$po_entry_id=$this->Mymodel->insertdata_withid('po_entry',$data);
				
				if($po_entry_id>0)
				{
					for($i=0;$i<$no_of_row;$i++)
					{
						if($goods[$i]>0 and $qunt[$i]>0 and $net[$i]>0 and $amount[$i]>0)
						{
							$data2=array();
							$data2=array(
											'po_entry_id'=>"$po_entry_id",
											'po_no'=>"$po_save_no",
											'po_date'=>"$po_date1",
											'supplier_id'=>"$supplier_id",
											'product_id'=>"$goods[$i]",
											'goodsdetails'=>"$goodsdetails[$i]",
											'hsn'=>"$hsn[$i]",
											'unitname_id'=>"$unitname[$i]",
											'qunt'=>"$qunt[$i]",
											'rate'=>"$rate[$i]",
											'disc'=>"$disc[$i]",
											'net'=>"$net[$i]",
											'amount'=>"$amount[$i]",
											'itemsgst'=>"$itemsgst[$i]",
											'itemcgst'=>"$itemcgst[$i]",
											'itemigst'=>"$itemigst[$i]",
											'itemgstrs'=>"$itemgstrs[$i]",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							$this->Mymodel->insertdata('po_entry_details',$data2);
						}//amount
					}//for loop
				}//id

			// Auto-link created PO back to Purchase Indent / RFQ Comparison (Commercial/procurement)
			if ($po_entry_id > 0) {
				if ($com_indent_ref !== '' && $this->db->table_exists('erp_purchase_indents')) {
					$this->db->where('indent_no', $com_indent_ref)->update('erp_purchase_indents', array(
						'status'       => 'PO Created',
						'linked_po_no' => (string)$po_save_no,
					));
				}
				if ($com_qut_ref !== '' && $this->db->table_exists('erp_rfq_comparisons')) {
					$this->db->where('rfq_no', $com_qut_ref)->update('erp_rfq_comparisons', array(
						'status' => 'PO Created (' . $po_save_no . ')',
					));
				}
			}

			//send mail
			//po email list
			//$po_email_list = $this->Company->po_email_list();
			//$store_head_list = $po_email_list[0]['details2'];
			//$this->Pomodel->po_action_email($po_entry_id,0,1,3,$user_email,$store_head_list);
			echo "Save";
		}//insert
		
		
		
		
		
		//------------------------------------------------------------------update
		elseif(!empty($_REQUEST['id']) and !empty($_REQUEST['supplier_id']))
		{
				$id=$_REQUEST['id'];
				if(isset($_REQUEST['po_no2'])){$po_no=$_REQUEST['po_no2'];}else{$po_no='';}

				$db_po_row = $this->db->select('stage')->get_where('po_entry', array('po_id' => intval($id)))->row_array();
				$real_stage = (!empty($db_po_row) && isset($db_po_row['stage']) && $db_po_row['stage'] !== '') ? (string)$db_po_row['stage'] : (string)$current_stage;

				if(intval($real_stage)>=5)
				{
					$text_edited=2;
				}
				else
				{
					$text_edited=1;
				}

				// Never demote an already-approved (stage 4) or sent (stage 5) PO back to stage 2 on edit!
				if ($direct_approve) {
					$current_stage2 = ($real_stage === '5') ? '5' : '4';
				} elseif (in_array($real_stage, array('4', '5'), true)) {
					$current_stage2 = $real_stage;
				} elseif (intval($real_stage) >= 2) {
					$current_stage2 = '2';
				} else {
					$current_stage2 = $real_stage;
				}
				
				
				$data=array(
								'po_type'=>"$po_type",
								'po_date'=>"$po_date1",
								'po_validity'=>"$po_valid",
								'quotation_ref'=>"$com_qut_ref",
								'quotation_date'=>$quotation_date,
								'indent_ref'=>"$com_indent_ref",
								'supplier_id'=>"$supplier_id",
								's_name'=>"$s_name",
								's_address'=>"$s_address",
								's_city'=>"$s_city",
								's_person_name'=>"$s_person_name",
								's_person_mob'=>"$s_person_mob",
								's_email'=>"$s_email",
								'total_old'=>"$total_old",
								'dis_per'=>"$dis_per",
								'dis_amt'=>"$dis_amt",
								'total'=>"$total",
								'ffc_charge'=>"$ffc_charge",
								'ffc_gst_per'=>"$ffc_gst_per",
								'ffc_gst_amt'=>"$ffc_gst_amt",
								'ffc_amt'=>"$ffc_amt",
								'gstval'=>"$gstval",
								'gstcharge'=>"$gstcharge",
								'sgst_total'=>$sgst_total,
								'cgst_total'=>$cgst_total,
								'igst_total'=>$igst_total,
								'gstval2'=>"$gstval2",
								'gstcharge2'=>"$gstcharge2",
								'gstval3'=>"$gstval3",
								'gstcharge3'=>"$gstcharge3",
								'gst_type'=>"$gst_type",
								'roundoff'=>"$roundoff",
								'amount_word'=>"$rs_word",
								'grandtotal'=>"$grandtotal",
								'del_schedule'=>"$del_schedule",
								'expected_delivery_date'=>$expected_delivery_date,
								'payment_terms'=>"$payment_terms",
								'del_place'=>"$del_place",
								'mod_of_dis'=>"$mod_of_dis",
								'loading_charge'=>"$loading_charge",
								'mtc_required'=>"$mtc_required",
								'remarks'=>"$remarks",
								'terms_conditions'=>"$terms_conditions",
								'update_by'=>"$user_email",
								'update_date'=>"$today",
								'status'=>"Active",
								'text_edited'=>"$text_edited",
								'out_print_option_set'=>"0",
								'no_of_page'=>"",
								'order_by'=>"$order_by",
								'department'=>"$department",
								'mc_no'=>"$mc_no",
								'save_by'=>"$user_email",
								'save_date'=>"$today",
								'stage'=>"$current_stage2",
							);
						if ($direct_approve && !in_array($real_stage, array('4', '5'), true)) {
							$data['dept_aproved_by']   = "$user_email";
							$data['dept_aproved_date'] = "$today";
							$data['aproved_by']        = "$user_email";
							$data['aproved_date']      = "$today";
						}
						$where=array('po_id'=>"$id");   
						$this->Mymodel->update('po_entry',$data,$where);
						
						//-------------------------delete
						//$where9=array('po_entry_id'=>"$id");   
						//$this->Mymodel->deletedata('po_entry_details',$where9);
						//-------------------------delete
				
						if($id>0)
						{
							for($i=0;$i<$no_of_row;$i++)
							{
								if($goods[$i]>0 and $qunt[$i]>0 and $net[$i]>0 and $amount[$i]>0)
								{
										//update
										if($po_details_id[$i]>0)
										{
											
											$data3=array(
														'po_entry_id'=>"$id",
														'po_no'=>"$po_no",
														'po_date'=>"$po_date1",
														'supplier_id'=>"$supplier_id",
														'product_id'=>"$goods[$i]",
														'goodsdetails'=>"$goodsdetails[$i]",
														'hsn'=>"$hsn[$i]",
														'unitname_id'=>"$unitname[$i]",
														'qunt'=>"$qunt[$i]",
														'rate'=>"$rate[$i]",
														'disc'=>"$disc[$i]",
														'net'=>"$net[$i]",
														'amount'=>"$amount[$i]",
														'itemsgst'=>"$itemsgst[$i]",
														'itemcgst'=>"$itemcgst[$i]",
														'itemigst'=>"$itemigst[$i]",
														'itemgstrs'=>"$itemgstrs[$i]",
														'update_by'=>"$user_email",
														'update_date'=>"$today",
													);
											$po_details_id2=$po_details_id[$i];
											$where3=array('po_entry_details_id'=>"$po_details_id2");   
											$this->Mymodel->update('po_entry_details',$data3,$where3);
										}//update
										else
										{
											//new entry
											$data2=array(
														'po_entry_id'=>"$id",
														'po_no'=>"$po_no",
														'po_date'=>"$po_date1",
														'supplier_id'=>"$supplier_id",
														'product_id'=>"$goods[$i]",
														'goodsdetails'=>"$goodsdetails[$i]",
														'hsn'=>"$hsn[$i]",
														'unitname_id'=>"$unitname[$i]",
														'qunt'=>"$qunt[$i]",
														'rate'=>"$rate[$i]",
														'disc'=>"$disc[$i]",
														'net'=>"$net[$i]",
														'amount'=>"$amount[$i]",
														'itemsgst'=>"$itemsgst[$i]",
														'itemcgst'=>"$itemcgst[$i]",
														'itemigst'=>"$itemigst[$i]",
														'itemgstrs'=>"$itemgstrs[$i]",
														'save_by'=>"$user_email",
														'save_date'=>"$today",
													);
											$this->Mymodel->insertdata('po_entry_details',$data2);
										}//new
										
										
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
	
	
	
	public function new_po_list()
	{
		$stage = 'ALL'; // Unified PO Register: shows Pending, Approved, Sent, Rejected on one page
		$result['po_search_stage'] = $stage;
		$result['unified_mode'] = true;
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['res2'] = $this->Pomodel->get_po_list_from_stage($stage);
		$this->load->view('po/new_po_list', $result);
	}//function close
	
	public function po_reject_display()
	{
		$stage = 3;//reject stage
		$result['po_search_stage']=$stage;
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['res2']=$this->Pomodel->get_po_list_from_stage($stage);
		$this->load->view('po/new_po_list',$result);
	}//function close
	
	public function gm_po_list()
	{
		$stage = 2; //gm stage
		$result['po_search_stage']=$stage;
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['res2']=$this->Pomodel->get_po_list_from_stage($stage);
		$this->load->view('po/new_po_list',$result);
	}//function close

	public function mp_po_list()
	{
		$stage = 11;//md stage
		$result['po_search_stage']=$stage;
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['res2']=$this->Pomodel->get_po_list_from_stage($stage);
		$this->load->view('po/new_po_list',$result);
	}//function close
	
	public function po_approved_list_by_mp()
	{
		$stage = 4;//approved by all
		$result['po_search_stage']=$stage;
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['res2']=$this->Pomodel->get_po_list_from_stage($stage);
		$this->load->view('po/new_po_list',$result);
	}//function close
	
	public function po_send_to_customer()
	{
		$stage = 5;//approved by all
		$result['po_search_stage']=$stage;
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['res2'] = $this->Pomodel->get_product_total_order_total_rec_in_no(date('Y-m-d'),date('Y-m-d'));
		$this->load->view('po/new_po_list',$result);
	}//function close
	
	
	
	
	
	
	
	
	public function po_search()
	{
		$today=date("Y-m-d");
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		$result['unified_mode'] = (!empty($_REQUEST['unified_mode']) && $_REQUEST['unified_mode'] == '1');
		if(isset($_REQUEST['search1']))
		{
			$where = " and A.status='Active' ";
			$po_search_stage = isset($_REQUEST['po_search_stage']) ? trim((string)$_REQUEST['po_search_stage']) : '';
			$result['po_search_stage'] = $po_search_stage;
			if ($po_search_stage === 'PENDING') {
				$where .= " and A.stage IN ('1','2','11') ";
			} elseif ($po_search_stage !== '' && strtoupper($po_search_stage) !== 'ALL') {
				$st_esc = $this->db->escape_str($po_search_stage);
				$where .= " and A.stage='$st_esc' ";
			}
			if(!empty($_REQUEST['po_type'])){$po_type=$this->db->escape_str(trim($_REQUEST['po_type']));$where.=" and A.po_type='$po_type' ";}
			if(!empty($_REQUEST['pono'])){$pono=$this->db->escape_like_str(trim($_REQUEST['pono']));$where.=" and  A.po_no LIKE '%$pono%'   ";}
			if(!empty($_REQUEST['name'])){$name=$this->db->escape_str($_REQUEST['name']);$where.=" and  A.supplier_id ='$name'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.po_date between '$search_date1' and '$search_date2'  ";
			}
			$where.=" GROUP BY A.po_id ORDER by A.po_date DESC, A.po_id DESC ";
			$result['res2'] = $this->Pomodel->po_serach_query($where);
			$this->load->view('po/show_table',$result);
		}
		else
		{
			$result['po_search_stage'] = 'ALL';
			$where = " and A.status='Active' GROUP BY A.po_id ORDER by A.po_date DESC, A.po_id DESC ";
			$result['res2'] = $this->Pomodel->po_serach_query($where);
			$this->load->view('po/show_table',$result);
		}
	}//function close

	/**
	 * Inline one-click PO Status Action (Approve / Reject / Send to Supplier)
	 * Keeps PO on Po/new_po_list without bouncing across separate pages.
	 * Approval always bypasses stage 11 (MD) and goes straight to stage 4 (Approved).
	 */
	public function quick_po_status_action()
	{
		header('Content-Type: application/json; charset=utf-8');
		$po_id   = intval($this->input->post('po_id'));
		$op      = strtolower(trim((string)$this->input->post('op')));
		$comment = trim((string)$this->input->post('comment'));
		$emp_id  = $this->session->userdata('login_emp_id');
		$uname   = (string)$this->session->userdata('login_username');
		$now     = date('Y-m-d H:i:s');

		if ($po_id <= 0 || !in_array($op, array('approve', 'reject', 'send_supplier'), true)) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid PO action request.'));
			return;
		}
		$po_rows = $this->Pomodel->get_po_details_with_id($po_id);
		if (empty($po_rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'PO not found.'));
			return;
		}
		$po = $po_rows[0];
		$po_no = !empty($po['po_no']) ? $po['po_no'] : ('#' . $po_id);

		if ($op === 'approve') {
			// Direct approval -> stage 4 (bypasses stage 11 per project rules)
			$upd = array(
				'stage'             => '4',
				'dept_aproved_by'   => (string)$emp_id,
				'dept_aproved_date' => $now,
				'aproved_by'        => (string)$emp_id,
				'aproved_date'      => $now,
				'comment'           => $comment !== '' ? $comment : (string)($po['comment'] ?? ''),
				'update_by'         => (string)$emp_id,
				'update_date'       => $now,
			);
			$this->Mymodel->update('po_entry', $upd, array('po_id' => (string)$po_id));
			$msg = 'PO #' . $po_no . ' Approved! Ready to Send to Supplier.';
			$new_stage = 4;
		} elseif ($op === 'reject') {
			$upd = array(
				'stage'       => '3',
				'reject_by'   => $uname !== '' ? $uname : (string)$emp_id,
				'reject_date' => $now,
				'comment'     => $comment !== '' ? $comment : 'Rejected',
				'update_by'   => (string)$emp_id,
				'update_date' => $now,
			);
			$this->Mymodel->update('po_entry', $upd, array('po_id' => (string)$po_id));
			$msg = 'PO #' . $po_no . ' Rejected.';
			$new_stage = 3;
		} else {
			// send_supplier -> stage 5
			$upd = array(
				'stage'          => '5',
				'mail_send_by'   => (string)$emp_id,
				'mail_send_date' => $now,
				'update_by'      => (string)$emp_id,
				'update_date'    => $now,
			);
			$this->Mymodel->update('po_entry', $upd, array('po_id' => (string)$po_id));
			$msg = 'PO #' . $po_no . ' Sent to Supplier!';
			$new_stage = 5;
		}

		// Audit log if available
		if ($this->db->table_exists('erp_global_audit_log')) {
			$this->load->model('Erpmodulesmodel');
			$this->Erpmodulesmodel->log_audit('PO', strtoupper($op), 'PO #' . $po_no, 'Stage -> ' . $new_stage . ($comment !== '' ? (' (' . $comment . ')') : ''));
		}

		echo json_encode(array(
			'status'    => 'success',
			'op'        => $op,
			'po_id'     => $po_id,
			'po_no'     => $po_no,
			'new_stage' => $new_stage,
			'message'   => $msg,
			'print_url' => base_url('index.php/Welcome/print_po/' . $po_id),
		));
	}//function close

	/**
	 * Fetch supplier details, default subject/note, SMTP status & preview URL for Send PO Email Modal.
	 */
	public function get_po_send_email_data($po_id = 0)
	{
		header('Content-Type: application/json; charset=utf-8');
		$po_id = intval($po_id ?: $this->input->post('po_id'));
		if ($po_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid PO ID.'));
			return;
		}
		$po_rows = $this->Pomodel->get_po_details_with_id($po_id);
		if (empty($po_rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'Purchase Order not found.'));
			return;
		}
		$po = $po_rows[0];
		$sid = intval($po['supplier_id']);
		$sup_rows = ($sid > 0) ? $this->Suppliermodel->get_supplier_with_id($sid) : array();
		$sup = !empty($sup_rows[0]) ? $sup_rows[0] : array();

		$this->load->model('Erpmailmodel');
		$mail_cfg = $this->Erpmailmodel->get_settings();
		$po_mail_enabled = $this->Erpmailmodel->is_module_enabled('send_po');

		$sup_name  = !empty($sup['name']) ? $sup['name'] : (string)($po['s_name'] ?? '');
		$sup_per   = !empty($po['s_person_name']) ? $po['s_person_name'] : (string)($sup['con_name1'] ?? '');
		$sup_mob   = !empty($po['s_person_mob']) ? $po['s_person_mob'] : (string)($sup['con_mob1'] ?? ($sup['telphone'] ?? ''));
		$sup_email = !empty($po['s_email']) ? $po['s_email'] : (!empty($sup['email']) ? $sup['email'] : (string)($sup['con_email1'] ?? ''));
		$sup_gst   = (string)($sup['gst_no'] ?? '');
		$sup_city  = trim((string)($sup['city'] ?? '') . (!empty($sup['state']) ? ', ' . $sup['state'] : ''));

		$po_no   = (string)($po['po_no'] ?? $po_id);
		$po_date = (!empty($po['po_date']) && $po['po_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['po_date']) : '-';
		$po_val  = (!empty($po['po_validity']) && $po['po_validity'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['po_validity']) : '';
		$exp_del = (!empty($po['expected_delivery_date']) && $po['expected_delivery_date'] !== '0000-00-00') ? $this->Base->change_date_dmy($po['expected_delivery_date']) : '';
		$pay_trm = trim((string)($po['payment_terms'] ?? ''));
		$del_plc = trim((string)($po['del_place'] ?? ''));
		$grand   = number_format(floatval($po['grandtotal'] ?? 0), 2);
		$comp_name = $mail_cfg['company_name'];

		// Fetch company phone/email from company table for clean signature
		$comp_row = $this->db->select('mob1, email')->from('company')->where('company_id', $mail_cfg['company_id'])->get()->row_array();
		$comp_sig_bits = array();
		if (!empty($comp_row['mob1']))  $comp_sig_bits[] = 'Phone: ' . $comp_row['mob1'];
		if (!empty($comp_row['email'])) $comp_sig_bits[] = 'Email: ' . $comp_row['email'];
		elseif (!empty($mail_cfg['username'])) $comp_sig_bits[] = 'Email: ' . $mail_cfg['username'];

		$default_subject = "Purchase Order #{$po_no} (Date: {$po_date}) - {$comp_name}";
		$note_lines = array(
			"Dear Sir,",
			"",
			"Please find attached our official Purchase Order #{$po_no} (PDF) with the following key details:",
			"• PO Number       : #{$po_no}",
			"• PO Date         : {$po_date}" . ($po_val !== '' ? " (Valid Upto: {$po_val})" : ""),
			"• Grand Total     : Rs. {$grand}",
		);
		if ($exp_del !== '') $note_lines[] = "• Expected Delivery: {$exp_del}";
		if ($pay_trm !== '') $note_lines[] = "• Payment Terms   : {$pay_trm}";
		if ($del_plc !== '') $note_lines[] = "• Delivery Place  : {$del_plc}";
		$note_lines[] = "";
		$note_lines[] = "Kindly review the attached PO PDF, acknowledge receipt by return email, and confirm your dispatch schedule. Please mention PO No. #{$po_no} on all invoices, packing slips, and Material Test Certificates (MTC).";
		$note_lines[] = "";
		$note_lines[] = "Warm Regards,";
		$note_lines[] = $comp_name;
		if (!empty($comp_sig_bits)) {
			$note_lines[] = implode(' | ', $comp_sig_bits);
		}
		$default_note = implode("\n", $note_lines);

		echo json_encode(array(
			'status'          => 'success',
			'po_id'           => $po_id,
			'po_no'           => $po_no,
			'po_date'         => $po_date,
			'po_stage'        => intval($po['stage'] ?? 1),
			'grandtotal'      => $grand,
			'supplier_name'   => $sup_name,
			'contact_person'  => $sup_per,
			'supplier_mob'    => $sup_mob,
			'supplier_email'  => trim($sup_email),
			'supplier_gst'    => $sup_gst,
			'supplier_city'   => $sup_city,
			'default_subject' => $default_subject,
			'default_note'    => $default_note,
			'mail_enabled'    => $po_mail_enabled,
			'from_email'      => $mail_cfg['username'],
			'preview_url'     => base_url('index.php/Po/po_email_body_preview/' . $po_id),
			'print_url'       => base_url('index.php/Welcome/print_po/' . $po_id),
		));
	}//function close

	/**
	 * Renders clean full PO Print HTML (without toolbar) for iframe preview inside Send PO Email modal.
	 */
	public function po_email_body_preview($po_id = 0)
	{
		$po_id = intval($po_id);
		$html = $this->Pomodel->render_po_print_html($po_id, true, '');
		if ($html === '') {
			echo '<p style="font-family:sans-serif;padding:20px;color:#dc2626;">PO not found.</p>';
			return;
		}
		echo $html;
	}//function close

	/**
	 * Sends clean email body + in-memory PO PDF attachment via SMTP (zero disk save) and marks PO Sent (stage = 5).
	 */
	public function send_po_email_to_supplier()
	{
		header('Content-Type: application/json; charset=utf-8');
		$po_id      = intval($this->input->post('po_id'));
		$to_email   = trim((string)$this->input->post('to_email'));
		$cc_email   = trim((string)$this->input->post('cc_email'));
		$subject    = trim((string)$this->input->post('subject'));
		$intro_note = trim((string)$this->input->post('intro_note'));
		$pdf_b64    = (string)$this->input->post('pdf_base64');
		$skip_email = intval($this->input->post('skip_email')) === 1;

		if ($po_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid PO ID.'));
			return;
		}
		$po_rows = $this->Pomodel->get_po_details_with_id($po_id);
		if (empty($po_rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'Purchase Order not found.'));
			return;
		}
		$po    = $po_rows[0];
		$po_no = (string)($po['po_no'] ?? $po_id);
		$emp_id = (string)$this->session->userdata('login_emp_id');
		$now    = date('Y-m-d H:i:s');

		$mail_msg = '';
		if (!$skip_email) {
			$this->load->model('Erpmailmodel');
			$mail_cfg = $this->Erpmailmodel->get_settings();
			$comp_name = htmlspecialchars($mail_cfg['company_name'], ENT_QUOTES, 'UTF-8');

			// Decode in-memory PDF attachment (no file written to server disk)
			$attachments = array();
			$safe_po_no = preg_replace('/[^A-Za-z0-9_\-]/', '_', $po_no);
			$pdf_filename = 'PO_' . $safe_po_no . '.pdf';

			if ($pdf_b64 !== '') {
				if (strpos($pdf_b64, ',') !== false) {
					$pdf_b64 = substr($pdf_b64, strpos($pdf_b64, ',') + 1);
				}
				$pdf_bytes = base64_decode($pdf_b64, true);
				if ($pdf_bytes === false || strlen($pdf_bytes) < 500 || substr($pdf_bytes, 0, 4) !== '%PDF') {
					echo json_encode(array('status' => 'error', 'message' => 'PO PDF generation failed. Please wait for PO preview to finish loading and try again.'));
					return;
				}
				$attachments[] = array(
					'filename' => $pdf_filename,
					'content'  => $pdf_bytes,
					'mime'     => 'application/pdf',
				);
			} else {
				echo json_encode(array('status' => 'error', 'message' => 'PO PDF attachment is missing. Please wait 1 second for preview to load and click Send again.'));
				return;
			}

			// Clean, professional HTML email body from the user's message textarea
			$msg_html = nl2br(htmlspecialchars($intro_note !== '' ? $intro_note : ("Please find attached Purchase Order #{$po_no}."), ENT_QUOTES, 'UTF-8'));
			$po_no_esc = htmlspecialchars($po_no, ENT_QUOTES, 'UTF-8');
			$html_body = '<!DOCTYPE html><html><head><meta charset="utf-8"></head>'
				. '<body style="margin:0;padding:20px;background:#f1f5f9;font-family:\'Segoe UI\',Arial,Helvetica,sans-serif;color:#0f172a;">'
				. '<div style="max-width:680px;margin:0 auto;background:#ffffff;border:1px solid #cbd5e1;border-radius:8px;overflow:hidden;">'
				. '<div style="background:#0f172a;padding:14px 20px;border-bottom:3px solid #e37209;">'
				. '<div style="font-size:17px;font-weight:800;color:#ffffff;letter-spacing:0.3px;">' . $comp_name . '</div>'
				. '<div style="font-size:12px;color:#fb923c;font-weight:600;margin-top:2px;">Official Purchase Order #' . $po_no_esc . '</div>'
				. '</div>'
				. '<div style="padding:20px 22px;font-size:13.5px;line-height:1.65;color:#1e293b;">' . $msg_html . '</div>'
				. '<div style="margin:0 22px 18px;padding:10px 14px;background:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #e37209;border-radius:5px;font-size:12.5px;color:#334155;">'
				. '<strong>&#128206; Attachment Included:</strong> ' . htmlspecialchars($pdf_filename, ENT_QUOTES, 'UTF-8') . ' (Purchase Order PDF)'
				. '</div>'
				. '<div style="padding:10px 22px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:11px;color:#64748b;">'
				. 'Sent via ' . $comp_name . ' ERP &bull; Please reply to this email for PO confirmation or dispatch updates.'
				. '</div>'
				. '</div></body></html>';

			$send_res = $this->Erpmailmodel->send_mail($to_email, $subject, $html_body, array(
				'module_key'  => 'send_po',
				'ref_no'      => $po_no,
				'cc'          => $cc_email,
				'attachments' => $attachments,
			));
			if (!$send_res['ok']) {
				echo json_encode(array('status' => 'error', 'message' => $send_res['error']));
				return;
			}
			$mail_msg = $send_res['message'] . " (PDF: {$pdf_filename})";
		}

		// Mark PO as Sent to Supplier (stage = 5) & store latest email if edited
		$upd = array(
			'stage'          => '5',
			'mail_send_by'   => $emp_id,
			'mail_send_date' => $now,
			'update_by'      => $emp_id,
			'update_date'    => $now,
		);
		if ($to_email !== '' && empty($po['s_email'])) {
			$upd['s_email'] = $to_email;
		}
		$this->Mymodel->update('po_entry', $upd, array('po_id' => (string)$po_id));

		if ($this->db->table_exists('erp_global_audit_log')) {
			$this->load->model('Erpmodulesmodel');
			$this->Erpmodulesmodel->log_audit('PO', $skip_email ? 'MARK_SENT' : 'EMAIL_SENT', 'PO #' . $po_no, $skip_email ? 'Marked Sent (no email)' : ('Emailed to ' . $to_email));
		}

		echo json_encode(array(
			'status'    => 'success',
			'po_id'     => $po_id,
			'po_no'     => $po_no,
			'new_stage' => 5,
			'message'   => $skip_email ? ("PO #{$po_no} marked as Sent to Supplier.") : ("PO #{$po_no} sent to supplier! " . $mail_msg),
			'print_url' => base_url('index.php/Welcome/print_po/' . $po_id),
		));
	}//function close


	public function po_product_status()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['products'] = $this->db->select('product_id, name')->from('product')->where('status', 'Active')->order_by('name', 'ASC')->get()->result_array();
		$result['filter_product_id'] = '';
		$result['filter_product_text'] = '';

		if(isset($_REQUEST['search1']))
		{
			$where = "";
			$po_stage = isset($_REQUEST['po_stage']) ? trim($_REQUEST['po_stage']) : 'all';
			if ($po_stage === '5') {
				$where .= " and B.stage = '5' ";
			} elseif ($po_stage === 'pending_approval') {
				$where .= " and B.stage IN ('1','2','11') ";
			} elseif ($po_stage === '4') {
				$where .= " and B.stage = '4' ";
			} elseif ($po_stage === '3') {
				$where .= " and B.stage = '3' ";
			}
			if(!empty($_REQUEST['supplier'])){
				$supplier = $this->db->escape_str(trim($_REQUEST['supplier']));
				$where .= " and B.supplier_id = '$supplier' ";
			}
			if(!empty($_REQUEST['po_type'])){
				$pt = $this->db->escape_str(trim($_REQUEST['po_type']));
				$where .= " and B.po_type = '$pt' ";
			}
			if(!empty($_REQUEST['po_no'])){
				$pno = $this->db->escape_like_str(trim($_REQUEST['po_no']));
				$where .= " and B.po_no LIKE '%$pno%' ";
			}
			if(!empty($_REQUEST['product'])){
				$product = (int)$_REQUEST['product'];
				$result['filter_product_id'] = $product;
				$where .= " and A.product_id = $product ";
			} elseif(!empty($_REQUEST['product_text'])){
				$ptxt = $this->db->escape_like_str(trim($_REQUEST['product_text']));
				$result['filter_product_text'] = trim($_REQUEST['product_text']);
				$where .= " and (P.name LIKE '%$ptxt%' OR A.hsn LIKE '%$ptxt%') ";
			}
			$del_status = isset($_REQUEST['delivery_status']) ? trim($_REQUEST['delivery_status']) : '';
			if ($del_status === 'pending') {
				$where .= " and CAST(A.qunt AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(12,2)) ";
			} elseif ($del_status === 'partial') {
				$where .= " and CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(12,2)) > 0 and CAST(A.qunt AS DECIMAL(12,2)) > CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(12,2)) ";
			} elseif ($del_status === 'completed') {
				$where .= " and CAST(A.qunt AS DECIMAL(12,2)) <= CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(12,2)) ";
			}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " and B.po_date between '$search_date1' and '$search_date2' ";
			}
			$where .= " ORDER by B.po_date DESC, B.po_id DESC, A.po_entry_details_id ASC ";
			$result['res2'] = $this->Pomodel->po_product_serach_query($where);
			$result['report_type'] = isset($_REQUEST['report_type']) ? $_REQUEST['report_type'] : 'table_expand';
			$this->load->view('po/show_table_product',$result);
		}
		else
		{
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			$result['search_date1'] = date('01-m-Y');
			$result['search_date2'] = date('d-m-Y');
			$where = " and B.po_date between '$search_date1' and '$search_date2' ORDER by B.po_date DESC, B.po_id DESC, A.po_entry_details_id ASC ";
			$result['res2'] = $this->Pomodel->po_product_serach_query($where);
			$result['report_type'] = 'table_expand';
			$this->load->view('po/display_product_wise',$result);
		}
	}//function close
 
	
	
	public function po_action()
	{
		$emp_id=$this->session->userdata('login_emp_id');
		if(strlen($this->uri->segment(3)>0))
		{
			$po_id = $this->uri->segment(3);
			$result['po'] = $this->Pomodel->get_po_details_with_id($po_id);
			if(isset($result['po']) and count($result['po'])>0)
			{
				//----------if url comes form after editing
				if(strlen($this->uri->segment(5))>0){
						 
					$last_stage_befor_edit = $this->uri->segment(5);
					$result['po2']=$this->Pomodel->get_po_product_details_with_id($po_id);
					$this->load->view('po/po_action',$result);
				}
				else //seg 5 url comes form edit;
				{
					$stage=$result['po'][0]['stage'];
					if($stage=='1' or $stage=='3')
					{
						$stage_no=2;
					}
					elseif($stage=='2')
					{
						$stage_no=4;//stage ko ready kr dega mail send krne k liye
					} 
					elseif($stage=='11')
					{
						$stage_no=16;//stage ko ready kr dega mail send krne k liye
					}
					elseif($stage=='4')
					{
						$stage_no=5;//mail Sended to customer
					}
					/*					
						$where=" emp_id='$emp_id' and access_name='$stage_no'  ";
						$access=$this->Mymodel->select_where('emp_access',$where);
						if(isset($access) and count($access)>0)
						{
							$result['po2']=$this->Pomodel->get_po_product_details_with_id($po_id);
							$this->load->view('po/po_action',$result);
						}//not access
						else
						{
							redirect('control/');
						}
					*/
					$result['po2']=$this->Pomodel->get_po_product_details_with_id($po_id);
					$this->load->view('po/po_action',$result);
				}//seg 5 url comes form edit;
			}//po
		}//id
	
	}//function close
	
	
	
	public function po_action_save()
	{
		$today_date=date("Y-m-d H:i:s");
		$iduser=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['current_status'])){$current_status=$_REQUEST['current_status'];}
		if(isset($_REQUEST['po_id'])){$po_id=$_REQUEST['po_id'];}else{echo "No PO ID Found.";exit;}
		if(isset($_REQUEST['comment'])){$comment=$_REQUEST['comment'];}else{$comment='';}
		if(isset($_REQUEST['action'])){$action=$_REQUEST['action'];}else{$action='';}
		//getting amt
		$out = $this->Pomodel->get_po_all_amt_form_id($po_id);
		if(isset($out) and count($out)>0){$total_amt=$out[0]['total'];}else{echo "No Amount Found.";exit;}
		//getting limit amount
		$approved_amt_by_gm = $this->Company->po_approval_limit_amt_for_gm();
		
		//po email list
		$po_email_list = $this->Company->po_email_list();
		$store_person_list = $po_email_list[0]['details1'];
		$store_head_list = $po_email_list[0]['details2'];
		$gm_list = $po_email_list[0]['details3'];
		$md_list = $po_email_list[0]['details4'];
		
		if(!empty($po_id) and !empty($current_status))
		{
			if($action=='accept')
			{
				if($current_status==1)
				{
					$data2=array(
								'stage'=>"4",
								'dept_aproved_by'=>"$iduser",
								'dept_aproved_date'=>"$today_date",
								'comment'=>"$comment",
								'update_by'=>"$iduser",
								'update_date'=>"$today_date",
							);
					//$this->Pomodel->po_action_email($po_id,2,11,3,$iduser,$gm_list);			
				}//satge1
				if($current_status==3)
				{
					$data2=array(
								'stage'=>"2",
								'dept_aproved_by'=>"$iduser",
								'dept_aproved_date'=>"$today_date",
								'comment'=>"$comment",
								'update_by'=>"$iduser",
								'update_date'=>"$today_date",
							);
					//$this->Pomodel->po_action_email($po_id,2,11,3,$iduser,$gm_list);			
				}//satge3
				//////////////-----------------------------------Approved with GM
				if($current_status==2)
				{
					////direct approved (always set stage to 4 directly)
					$data2=array(
							'stage'=>"4",
							'aproved_by'=>"$iduser",
							'aproved_date'=>"$today_date",
							'comment'=>"$comment",
							'update_by'=>"$iduser",
							'update_date'=>"$today_date",
						);
					//$this->Pomodel->po_action_email($po_id,4,5,3,$iduser,$store_person_list);			
				}//satge2
				if($current_status==11)
				{
					$data2=array(
								'stage'=>"4",
								'aproved_by'=>"$iduser",
								'aproved_date'=>"$today_date",
								'comment'=>"$comment",
								'update_by'=>"$iduser",
								'update_date'=>"$today_date",
							);
					//$this->Pomodel->po_action_email_to_creater($po_id,$iduser);	
					$this->Pomodel->po_action_email($po_id,4,5,3,$iduser,$store_person_list);	
				}//satge2
				if($current_status==4)
				{
					$data2=array(
								'stage'=>"5",
								'mail_send_by'=>"$iduser",
								'mail_send_date'=>"$today_date",
								'comment'=>"$comment",
								'update_by'=>"$iduser",
								'update_date'=>"$today_date",
							);	
				}//satge2
				//----------------------------------update				
				if (!empty($data2)) {
					$where2=array('po_id'=>"$po_id");   
					$this->Mymodel->update('po_entry',$data2,$where2);
					echo "Save";
				} else {
					echo "Not Save. Invalid PO Stage.";
				}
				
			}//accept
				
			if($action=='reject')
			{
				$data2=array(
								'stage'=>"3",
								'reject_by'=>"$iduser",
								'reject_date'=>"$today_date",
								'comment'=>"$comment",
								'update_by'=>"$iduser",
								'update_date'=>"$today_date",
							);
				$where2=array('po_id'=>"$po_id");   
				$this->Mymodel->update('po_entry',$data2,$where2);
				echo "Save";
			}
		}//reject
		else
		{
			echo "Not Save. No Id Found.";
			exit;
		}
	}//function close

	
	
	
	
	
	
	
	
	
	//print
	public function po_print()
	{
		if(strlen($this->uri->segment(3))>0){
			$id = intval($this->uri->segment(3));
			redirect('Welcome/print_po/' . $id);
		}
		else{redirect('Welcome/');}
	}//function close

	// Printable Full PO Material Receipt, Invoice Breakdown & Incoming RM QC Status Sheet (Next Tab)
	public function po_tracking_print($po_id = 0)
	{
		$id = intval($po_id ?: $this->uri->segment(3));
		if ($id <= 0) {
			show_error('Invalid PO ID.', 404);
			return;
		}
		$report = $this->Pomodel->get_po_full_tracking_report($id);
		if (empty($report)) {
			show_error('Purchase Order not found.', 404);
			return;
		}
		$cid = intval($this->session->userdata('company_id')) ?: 1;
		$comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
		if (empty($comp)) {
			$comp = $this->db->limit(1)->get('company')->row_array();
		}
		$report['company'] = $comp ?: array();
		$this->load->view('po/print/po_tracking_print', $report);
	}//function close

























	//---------------------Invoice without PO
	public function add_invoice()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['unit'] = $this->Base->get_all_unit();
		$result['selected_supplier'] = array();
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Pomodel->get_po_invoice_details_with_id($id);
			$result['res3'] = $this->Pomodel->get_po_invoice_product_details_with_id($id);
			if (!empty($result['res2']) && !empty($result['res2'][0]['supplier_id'])) {
				$sup_res = $this->Suppliermodel->get_supplier_with_id($result['res2'][0]['supplier_id']);
				if (!empty($sup_res)) {
					$result['selected_supplier'] = $sup_res[0];
					$result['selected_supplier']['computed_gst_type'] = $this->Suppliermodel->get_supplier_gst_type($result['res2'][0]['supplier_id']);
				}
			}
		}
		$this->load->view('po/invoice/entry2',$result);
	}//function close

	//---------------------Invoice with PO
	public function add_invoice2()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['unit'] = $this->Base->get_all_unit();
		$result['selected_supplier'] = array();
		if(strlen($this->uri->segment(3))>0)
		{
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Pomodel->get_po_invoice_details_with_id($id);
			$result['res3'] = $this->Pomodel->get_po_invoice_product_details_with_id($id);
			if (!empty($result['res2']) && !empty($result['res2'][0]['supplier_id'])) {
				$sup_res = $this->Suppliermodel->get_supplier_with_id($result['res2'][0]['supplier_id']);
				if (!empty($sup_res)) {
					$result['selected_supplier'] = $sup_res[0];
					$result['selected_supplier']['computed_gst_type'] = $this->Suppliermodel->get_supplier_gst_type($result['res2'][0]['supplier_id']);
				}
			}
		}
		$this->load->view('po/invoice/entry',$result);
	}//function close


	public function add_invoice_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		
		if(isset($_REQUEST['id'])){$id=$_REQUEST['id'];}else{$id='';}
		if(isset($_REQUEST['old_entry_date'])){$old_entry_date=$_REQUEST['old_entry_date'];}else{$old_entry_date='';}
		if(isset($_REQUEST['old_invoice_no'])){$old_invoice_no=$_REQUEST['old_invoice_no'];}else{$old_invoice_no='';}
		if(isset($_REQUEST['supplier_id'])){$supplier_id=$_REQUEST['supplier_id'];}else{$supplier_id='';}
		if(isset($_REQUEST['product_invoice_save_date']))
		{ 
			$product_invoice_save_date1 = $this->Base->change_date_ymd($_REQUEST['product_invoice_save_date']);
			$product_invoice_save_no = $this->Pomodel->get_next_invoice_no($product_invoice_save_date1); 
		}else{$product_invoice_save_date1 = date('Y-m-d');$product_invoice_save_no = date('Ymd').'01';}
		if(isset($_REQUEST['invoice_no'])){$invoice_no=$_REQUEST['invoice_no'];}else{$invoice_no='';}
		if(isset($_REQUEST['type'])){$type=$_REQUEST['type'];}else{$type='';}
		$status = isset($_REQUEST['status']) ? $_REQUEST['status'] : 'Active';
		if(isset($_REQUEST['raw_material_from'])){$raw_material_from=$_REQUEST['raw_material_from'];}else{$raw_material_from='';}
		
		if(isset($_REQUEST['invoice_date'])){
			$invoice_date1 = $this->Base->change_date_ymd($_REQUEST['invoice_date']);
		}else{$invoice_date1='';}
		$due_date1 = (!empty($_REQUEST['due_date'])) ? $this->Base->change_date_ymd($_REQUEST['due_date']) : NULL;
		if(isset($_REQUEST['transport_mode'])){$transport_mode=$_REQUEST['transport_mode'];}else{$transport_mode='';}
		if(isset($_REQUEST['vehicle_no'])){$vehicle_no=$_REQUEST['vehicle_no'];}else{$vehicle_no='';}
		if(isset($_REQUEST['gate_pass_no'])){$gate_pass_no=$_REQUEST['gate_pass_no'];}else{$gate_pass_no='';}
		$eway_bill_no = isset($_REQUEST['eway_bill_no']) ? trim($_REQUEST['eway_bill_no']) : '';
		$lr_no = isset($_REQUEST['lr_no']) ? trim($_REQUEST['lr_no']) : '';
		$po_ref_no = isset($_REQUEST['po_ref_no']) ? trim($_REQUEST['po_ref_no']) : '';
		if(isset($_REQUEST['same_company'])){$same_company=$_REQUEST['same_company'];}else{$same_company='';}
		if(isset($_REQUEST['total_old'])){$total_old=$_REQUEST['total_old'];}else{$total_old='';}
		if(isset($_REQUEST['dis_per'])){$dis_per=$_REQUEST['dis_per'];}else{$dis_per='';}
		if(isset($_REQUEST['dis_amt'])){$dis_amt=$_REQUEST['dis_amt'];}else{$dis_amt='';}
		if(isset($_REQUEST['total'])){$total=$_REQUEST['total'];}else{$total='';}
		if(isset($_REQUEST['ffc_charge'])){$ffc_charge=$_REQUEST['ffc_charge'];}else{$ffc_charge='';}
		if(isset($_REQUEST['ffc_gst_per'])){$ffc_gst_per=$_REQUEST['ffc_gst_per'];}else{$ffc_gst_per='';}
		if(isset($_REQUEST['ffc_gst_amt'])){$ffc_gst_amt=$_REQUEST['ffc_gst_amt'];}else{$ffc_gst_amt='';}
		if(isset($_REQUEST['ffc_amt'])){$ffc_amt=$_REQUEST['ffc_amt'];}else{$ffc_amt='';}
		if(isset($_REQUEST['gstval'])){$gstval=$_REQUEST['gstval'];}else{$gstval='';}
		if(isset($_REQUEST['gstcharge'])){$gstcharge=$_REQUEST['gstcharge'];}else{$gstcharge='';}
		$sgst_total = (isset($_REQUEST['sgst_total']) && $_REQUEST['sgst_total'] !== '') ? floatval($_REQUEST['sgst_total']) : 0.00;
		$cgst_total = (isset($_REQUEST['cgst_total']) && $_REQUEST['cgst_total'] !== '') ? floatval($_REQUEST['cgst_total']) : 0.00;
		$igst_total = (isset($_REQUEST['igst_total']) && $_REQUEST['igst_total'] !== '') ? floatval($_REQUEST['igst_total']) : 0.00;
		if(isset($_REQUEST['gst_type'])){$gst_type=$_REQUEST['gst_type'];}else{$gst_type='';}
		if(isset($_REQUEST['gstval2'])){$gstval2=$_REQUEST['gstval2'];}else{$gstval2='';}
		if(isset($_REQUEST['gstcharge2'])){$gstcharge2=$_REQUEST['gstcharge2'];}else{$gstcharge2='';}
		if(isset($_REQUEST['gstval3'])){$gstval3=$_REQUEST['gstval3'];}else{$gstval3='';}
		if(isset($_REQUEST['gstcharge3'])){$gstcharge3=$_REQUEST['gstcharge3'];}else{$gstcharge3='';}
		if(isset($_REQUEST['roundoff'])){$roundoff=$_REQUEST['roundoff'];}else{$roundoff='';}
		if(isset($_REQUEST['amount_weight_sum'])){$amount_weight_sum=$_REQUEST['amount_weight_sum'];}else{$amount_weight_sum='';}
		if(isset($_REQUEST['grandtotal'])){$grandtotal=$_REQUEST['grandtotal'];}else{$grandtotal='';}
		if(isset($_REQUEST['remarks'])){$remarks=$_REQUEST['remarks'];}else{$remarks='';}

		if(isset($_REQUEST['ext_weight_bridge'])){$ext_weight_bridge=$_REQUEST['ext_weight_bridge'];}else{$ext_weight_bridge='';}
		if(isset($_REQUEST['int_weight_bridge'])){$int_weight_bridge=$_REQUEST['int_weight_bridge'];}else{$int_weight_bridge='';}
		if(isset($_REQUEST['diff_weight_bridge'])){$diff_weight_bridge=$_REQUEST['diff_weight_bridge'];}else{$diff_weight_bridge='';}
		if(isset($_REQUEST['coil_wise_details'])){$coil_wise_details=$_REQUEST['coil_wise_details'];}else{$coil_wise_details='';}
		//--------------------------------------row
		if(isset($_REQUEST['details_id'])){$details_id=explode('~',$_REQUEST['details_id']);}else{$details_id='';}
		if(isset($_REQUEST['oldqty'])){$oldqty=explode('~',$_REQUEST['oldqty']);}else{$oldqty='';}
		if(isset($_REQUEST['oldamt'])){$oldamt=explode('~',$_REQUEST['oldamt']);}else{$oldamt='';}
		if(isset($_REQUEST['oldlot'])){$oldlot=explode('~',$_REQUEST['oldlot']);}else{$oldlot='';}
		if(isset($_REQUEST['oldgrade'])){$oldgrade=explode('~',$_REQUEST['oldgrade']);}else{$oldgrade='';}
		if(isset($_REQUEST['oldpoid'])){$oldpoid=explode('~',$_REQUEST['oldpoid']);}else{$oldpoid='';}
		if(isset($_REQUEST['oldqc'])){$oldqc=explode('~',$_REQUEST['oldqc']);}else{$oldqc='';}
		if(isset($_REQUEST['oldproduct'])){$oldproduct=explode('~',$_REQUEST['oldproduct']);}else{$oldproduct='';}
		if(isset($_REQUEST['oldpkg'])){$oldpkg=explode('~',$_REQUEST['oldpkg']);}else{$oldpkg='';}
		if(isset($_REQUEST['goods'])){$goods=explode('~',$_REQUEST['goods']);}else{$goods='';}
		if(isset($_REQUEST['poid'])){$poid=explode('~',$_REQUEST['poid']);}else{$poid='';}
		if(isset($_REQUEST['totalqty'])){$totalqty=explode('~',$_REQUEST['totalqty']);}else{$totalqty='';}
		if(isset($_REQUEST['recqty'])){$recqty=explode('~',$_REQUEST['recqty']);}else{$recqty='';}
		if(isset($_REQUEST['amount_weight'])){$net=explode('~',$_REQUEST['amount_weight']);}else{$net='';}
		if(isset($_REQUEST['unitname'])){$unitname=explode('~',$_REQUEST['unitname']);}else{$unitname='';}
		if(isset($_REQUEST['hsn'])){$hsn=explode('~',$_REQUEST['hsn']);}else{$hsn='';}
		if(isset($_REQUEST['package'])){$package=explode('~',$_REQUEST['package']);}else{$package='';}
		if(isset($_REQUEST['lotno'])){
			$lotno = is_array($_REQUEST['lotno']) ? $_REQUEST['lotno'] : explode('~', (string)$_REQUEST['lotno']);
		}else{$lotno=array();}
		
		if(isset($_REQUEST['prePrice'])){$prePrice=explode('~',$_REQUEST['prePrice']);}else{$prePrice='';}
		if(isset($_REQUEST['discount'])){$discount=explode('~',$_REQUEST['discount']);}else{$discount='';}
		if(isset($_REQUEST['price'])){$price=explode('~',$_REQUEST['price']);}else{$price='';}
		
		if(isset($_REQUEST['total_amount'])){$amount=explode('~',$_REQUEST['total_amount']);$no_of_row=count($amount);}else{$amount='';$no_of_row='';}
		if(isset($_REQUEST['itemsgst'])){$itemsgst=explode('~',$_REQUEST['itemsgst']);}else{$itemsgst='';}
		if(isset($_REQUEST['itemcgst'])){$itemcgst=explode('~',$_REQUEST['itemcgst']);}else{$itemcgst='';}
		if(isset($_REQUEST['itemigst'])){$itemigst=explode('~',$_REQUEST['itemigst']);}else{$itemigst='';}
		if(isset($_REQUEST['itemgstrs'])){$itemgstrs=explode('~',$_REQUEST['itemgstrs']);}else{$itemgstrs='';}
		if(isset($_REQUEST['notrepeat'])){$notrepeat=explode('~',$_REQUEST['notrepeat']);}else{$notrepeat='';}
		//--------------------------------------row
		
		
		//----------------------------------------------------------------------insert
		if(empty($_REQUEST['id']) and !empty($_REQUEST['supplier_id']))
		{
			//-------------------------------------------------checking invoice is already exites or not start
			$where3=" supplier_id='$supplier_id' and invoice_no='$invoice_no' and invoice_date='$invoice_date1'    ";
			$out=$this->Mymodel->select_where('product_invoice_entry',$where3);
			if(!empty($out))
			{
				echo "Not Save. Invoice No: $invoice_no and Invoice date $invoice_date1 is Already Exits.";
				exit;
			}
			//-------------------------------------------------checking invoice is already exites or not end
			
			$data = array(
							'type'=>"$type",
							'supplier_id'=>"$supplier_id",
							'invoice_no'=>"$invoice_no",
							'invoice_date'=>"$invoice_date1",
							'due_date'=>$due_date1,
							'transport_mode'=>"$transport_mode",
							'vehicle_no'=>"$vehicle_no", 
							'raw_material_from'=>"$raw_material_from",
							'gate_pass_no'=>"$gate_pass_no",
							'eway_bill_no'=>"$eway_bill_no",
							'lr_no'=>"$lr_no",
							'po_ref_no'=>"$po_ref_no",
							'purchase_dept'=>"",
							'product_invoice_save_date'=>"$product_invoice_save_date1",
							'product_invoice_save_no'=>"$product_invoice_save_no",
							'total_old'=>"$total_old",
							'dis_per'=>"$dis_per",
							'dis_amt'=>"$dis_amt",
							'total'=>"$total",
							'ffc_charge'=>"$ffc_charge",
							'ffc_gst_per'=>"$ffc_gst_per",
							'ffc_gst_amt'=>"$ffc_gst_amt",
							'ffc_amt'=>"$ffc_amt",
							'gst_type'=>"$gst_type",
							'gstcharge'=>"$gstcharge",
							'sgst_total'=>$sgst_total,
							'cgst_total'=>$cgst_total,
							'igst_total'=>$igst_total,
							'roundoff'=>"$roundoff",
							'amount_weight_sum'=>"$amount_weight_sum",
							'grandtotal'=>"$grandtotal",
							'save_by'=>"$user_email",
							'save_date'=>"$today",
							'status'=>"Active",
							'ext_weight_bridge'=>"$ext_weight_bridge",
							'int_weight_bridge'=>"$int_weight_bridge",
							'diff_weight_bridge'=>"$diff_weight_bridge",
							'coil_wise_details'=>"$coil_wise_details",
							'remarks'=>"$remarks",
							'same_company'=>"$same_company",
					);
			$product_invoice_entry_id=$this->Mymodel->insertdata_withid('product_invoice_entry',$data);
			if($product_invoice_entry_id>0)
			{
				for($i=0;$i<$no_of_row;$i++)
				{
					$row_net = isset($net[$i]) ? $net[$i] : 0;
					$row_goods = isset($goods[$i]) ? $goods[$i] : 0;
					
					if($row_net>0 and $row_goods>0)
					{
						$row_notrepeat = isset($notrepeat[$i]) ? $notrepeat[$i] : 0;
						$row_package = isset($package[$i]) ? $package[$i] : '';
						$row_lotno = isset($lotno[$i]) ? trim((string)$lotno[$i]) : '';
						$row_poid = isset($poid[$i]) ? $poid[$i] : '';
						$row_totalqty = isset($totalqty[$i]) ? $totalqty[$i] : '';
						$row_recqty = isset($recqty[$i]) ? $recqty[$i] : '';
						$row_hsn = isset($hsn[$i]) ? $hsn[$i] : '';
						$row_unitname = isset($unitname[$i]) ? $unitname[$i] : '';
						$row_prePrice = isset($prePrice[$i]) ? $prePrice[$i] : '';
						$row_discount = isset($discount[$i]) ? $discount[$i] : '';
						$row_price = isset($price[$i]) ? $price[$i] : '';
						$row_amount = isset($amount[$i]) ? $amount[$i] : '';
						$row_itemsgst = isset($itemsgst[$i]) ? $itemsgst[$i] : '';
						$row_itemcgst = isset($itemcgst[$i]) ? $itemcgst[$i] : '';
						$row_itemigst = isset($itemigst[$i]) ? $itemigst[$i] : '';
						$row_itemgstrs = isset($itemgstrs[$i]) ? $itemgstrs[$i] : '';

						//item repeated or not
						if($row_notrepeat!=1){$randam_no=$i+1;}else{$randam_no=0;}
						
						// Raw Material (RM) QC Gate: RM goes to Incoming RM QC before entering Store Stock!
						$out7 = $this->Productmodel->get_product_data_with_id($row_goods);
						$pt_chk = !empty($out7[0]['product_type']) ? strtolower(trim((string)$out7[0]['product_type'])) : '';
						$is_it_row_mat = ($pt_chk === 'rm' || $pt_chk === 'raw material' || (!empty($out7[0]['row_mat_puc']) && intval($out7[0]['row_mat_puc']) === 1)) ? 1 : 0;

						// Always update PO received qty so PO reflects gate receipt
						if(!empty($row_poid))
						{
							$this->Pomodel->recieve_qty_amount($row_poid,$row_net,$row_amount);
						}
						// Non-RM items (Consumable/Other/Spares) enter Store Stock immediately; RM waits for Incoming RM QC Pass/Deviation!
						if($is_it_row_mat != 1)
						{
							$data7 = array($row_goods,$row_lotno,'',$row_net,$row_amount,$row_package,0);
							$this->Storemodel->update_stock("ADD","Invoice Entry $product_invoice_entry_id",$data7);
						}
						if(!empty($row_poid)){$poid_save = $row_poid; }else{$poid_save = '';}
						if(!empty($row_totalqty)){$totalqty_save = $row_totalqty; }else{$totalqty_save = '';}
						if(!empty($row_recqty)){$recqty_save = $row_recqty; }else{$recqty_save = '';}
					
						$data2=array();
						$data2=array(
										'product_invoice_entry_id'=>"$product_invoice_entry_id",
										'product_invoice_save_no'=>"$product_invoice_save_no",
										'invoice_no'=>"$invoice_no",
										'invoice_date'=>"$invoice_date1",
										'supplier_id'=>"$supplier_id",
										'product_id'=>"$row_goods",
										'lotno'=>"$row_lotno",
										'hsn'=>"$row_hsn",
										'package'=>"$row_package",
										'net'=>"$row_net",
										'unitname_id'=>"$row_unitname",
										'prePrice'=>"$row_prePrice",
										'discount'=>"$row_discount",
										'price'=>"$row_price",
										'amount'=>"$row_amount",
										'notrepeat'=>"$randam_no",
										'poid'=>"$poid_save",
										'total_po_qty'=>"$totalqty_save",
										'total_rec'=>"$recqty_save",
										'qc_check'=>"$is_it_row_mat",
										'itemsgst'=>"$row_itemsgst",
										'itemcgst'=>"$row_itemcgst",
										'itemigst'=>"$row_itemigst",
										'itemgstrs'=>"$row_itemgstrs",
										'details_save_date'=>"$product_invoice_save_date1",
										'save_by'=>"$user_email",
										'save_date'=>"$today",
						);
						$this->Mymodel->insertdata('product_invoice_entry_details',$data2);
					}//amount
				}//for loop
				
				// Sync with Accounting Voucher
				$this->load->model('account/Account_model', 'Acc');
				$this->Acc->sync_invoice_voucher($product_invoice_entry_id, $supplier_id, $invoice_date1, $invoice_no, $grandtotal);
			}//product_invoice_entry_id
			
			echo "Save";
		}//insert
		
		
	
		
		//----------------------------------------------------------------------update
		if(!empty($_REQUEST['id']) and !empty($_REQUEST['supplier_id']))
		{
			$old_invoice = $this->db->get_where('product_invoice_entry', array('product_invoice_entry_id' => $id))->row_array();
			if (!empty($old_invoice) && $old_invoice['status'] == 'Active' && ($status == 'Cancelled' || $status == 'Returned')) {
				// 1. Revert Stock, RM QC, Coil Debit Note/Refund Vouchers and PO received qty/amt
				$this->load->model('account/Account_model', 'Acc');
				$details = $this->db->get_where('product_invoice_entry_details', array('product_invoice_entry_id' => $id))->result_array();
				foreach ($details as $det) {
					$already_reopened_qty = 0.0;
					$already_reopened_amt = 0.0;
					if ($det['qc_check'] != 1) {
						// Non-RM: Subtract directly from store stock
						$data7 = array($det['product_id'], '', '', $det['net'], $det['amount'], $det['package'], 0);
						$this->Storemodel->update_stock("SUB", "Invoice Cancelled/Returned $id", $data7);
					} else {
						// RM: Reverse posted store qty, cancel RM QC batch (even if posted_store_qty=0) & clean coil vouchers
						$rmqs = $this->db->get_where('qc_rm_inspection', array('invoice_details_id' => intval($det['details_id']), 'status' => 'Active'))->result_array();
						foreach ($rmqs as $rmq) {
							if (floatval($rmq['posted_store_qty']) > 0) {
								$rm_heat = trim((string)($rmq['heat_no'] ?? ($det['lotno'] ?? '')));
								$data7 = array($det['product_id'], $rm_heat, (string)intval($rmq['grade_id']), floatval($rmq['posted_store_qty']), floatval($rmq['posted_store_amt']), 0, 0);
								$this->Storemodel->update_stock("SUB", "RM Invoice Cancelled $id", $data7);
							}
							$coils = $this->db->get_where('qc_rm_inspection_coils', array('rm_qc_id' => intval($rmq['id'])))->result_array();
							foreach ($coils as $c) {
								$this->Acc->delete_purchase_return_vouchers(intval($c['id']));
								if (intval($c['po_reopened']) === 1) {
									$already_reopened_qty += floatval($c['coil_weight']);
									$already_reopened_amt += round(floatval($c['coil_weight']) * floatval($rmq['unit_rate']), 2);
								}
							}
							$this->db->where('id', intval($rmq['id']))->update('qc_rm_inspection', array('posted_store_qty' => 0, 'posted_store_amt' => 0, 'status' => 'Cancelled'));
						}
					}
					// Subtract from PO received qty (minus any coil already reopened)
					$po_sub_qty = max(0, round(floatval($det['net']) - $already_reopened_qty, 2));
					$po_sub_amt = max(0, round(floatval($det['amount']) - $already_reopened_amt, 2));
					if (!empty($det['poid']) && $po_sub_qty > 0) {
						$this->Pomodel->min_recieve_qty_amount($det['poid'], $po_sub_qty, $po_sub_amt);
					}
				}
				
				// 2. Delete Purchase Accounts Voucher
				$this->Acc->delete_invoice_voucher($id);

				// 3. Update invoice header status
				$this->Mymodel->update('product_invoice_entry', array('status' => $status, 'update_by' => $user_email, 'update_date' => $today), array('product_invoice_entry_id' => $id));
				
				echo "Update";
				return;
			}

			//-------------------------------------------------checking invoice is already exites or not start
			$where3=" supplier_id='$supplier_id' and invoice_no='$invoice_no' and invoice_date='$invoice_date1'    ";
			$out=$this->Mymodel->select_where('product_invoice_entry',$where3);
			if(!empty($out) and $out[0]['product_invoice_entry_id'] != $_REQUEST['id'])
			{
				echo "Not Save. Invoice No: $invoice_no and Invoice date $invoice_date1 is Already Exits.";
				exit;
			}
			
			$data = array(
							'type'=>"$type",
							'supplier_id'=>"$supplier_id",
							'invoice_no'=>"$invoice_no",
							'invoice_date'=>"$invoice_date1",
							'due_date'=>$due_date1,
							'transport_mode'=>"$transport_mode",
							'vehicle_no'=>"$vehicle_no",
							'gate_pass_no'=>"$gate_pass_no",
							'eway_bill_no'=>"$eway_bill_no",
							'lr_no'=>"$lr_no",
							'po_ref_no'=>"$po_ref_no",
							'raw_material_from'=>"$raw_material_from",
							'purchase_dept'=>"",
							'total_old'=>"$total_old",
							'dis_per'=>"$dis_per",
							'dis_amt'=>"$dis_amt",
							'total'=>"$total",
							'ffc_charge'=>"$ffc_charge",
							'ffc_gst_per'=>"$ffc_gst_per",
							'ffc_gst_amt'=>"$ffc_gst_amt",
							'ffc_amt'=>"$ffc_amt",
							'gst_type'=>"$gst_type",
							'gstcharge'=>"$gstcharge",
							'sgst_total'=>$sgst_total,
							'cgst_total'=>$cgst_total,
							'igst_total'=>$igst_total,
							'roundoff'=>"$roundoff",
							'amount_weight_sum'=>"$amount_weight_sum",
							'grandtotal'=>"$grandtotal",
							'update_by'=>"$user_email",
							'update_date'=>"$today",
							'remarks'=>"$remarks",
							'ext_weight_bridge'=>"$ext_weight_bridge",
							'int_weight_bridge'=>"$int_weight_bridge",
							'diff_weight_bridge'=>"$diff_weight_bridge",
							'coil_wise_details'=>"$coil_wise_details",
							'same_company'=>"$same_company",
							'status'=>"$status",
					);
			$where=array('product_invoice_entry_id'=>"$id");   
			$this->Mymodel->update('product_invoice_entry',$data,$where);
			$product_invoice_entry_id=$id;//--------------------------------------------new no
			$product_invoice_save_date1=$old_entry_date;//------------------------------new date
			$product_invoice_save_no=$old_invoice_no;//---------------------------------new invoice no
			if($product_invoice_entry_id>0)
			{
				for($i=0;$i<$no_of_row;$i++)
				{
					// Safe array variables mapping to prevent warnings in PHP 8
					$row_goods = isset($goods[$i]) ? $goods[$i] : '';
					$row_net = isset($net[$i]) ? floatval($net[$i]) : 0;
					$row_package = isset($package[$i]) ? $package[$i] : '';
					$row_lotno = isset($lotno[$i]) ? trim((string)$lotno[$i]) : (isset($oldlot[$i]) && $oldlot[$i] !== '0' ? trim((string)$oldlot[$i]) : '');
					$row_poid = isset($poid[$i]) ? $poid[$i] : '';
					$row_totalqty = isset($totalqty[$i]) ? $totalqty[$i] : '';
					$row_recqty = isset($recqty[$i]) ? $recqty[$i] : '';
					$row_hsn = isset($hsn[$i]) ? $hsn[$i] : '';
					$row_unitname = isset($unitname[$i]) ? $unitname[$i] : '';
					$row_prePrice = isset($prePrice[$i]) ? $prePrice[$i] : '';
					$row_discount = isset($discount[$i]) ? $discount[$i] : '';
					$row_price = isset($price[$i]) ? $price[$i] : '';
					$row_amount = isset($amount[$i]) ? $amount[$i] : '';
					$row_itemsgst = isset($itemsgst[$i]) ? $itemsgst[$i] : '';
					$row_itemcgst = isset($itemcgst[$i]) ? $itemcgst[$i] : '';
					$row_itemigst = isset($itemigst[$i]) ? $itemigst[$i] : '';
					$row_itemgstrs = isset($itemgstrs[$i]) ? $itemgstrs[$i] : '';
					$row_notrepeat = isset($notrepeat[$i]) ? $notrepeat[$i] : '';

					if($row_net>0 and $row_goods>0)
					{
						if(!empty($row_poid)){$poid_save = $row_poid; }else{$poid_save = '';}
						if(!empty($row_totalqty)){$totalqty_save = $row_totalqty; }else{$totalqty_save = '';}
						if(!empty($row_recqty)){$recqty_save = $row_recqty; }else{$recqty_save = '';}

						//update
						$data2=array();
						if($details_id[$i]>0)
						{
							$id2=$details_id[$i];
							$data2=array(
										'invoice_no'=>"$invoice_no",
							 			'invoice_date'=>"$invoice_date1",
										'supplier_id'=>"$supplier_id",
										
										'product_id'=>"$row_goods",
										'lotno'=>"$row_lotno",
										'hsn'=>"$row_hsn",
										'package'=>"$row_package",
										'net'=>"$row_net",
										'unitname_id'=>"$row_unitname",
										'prePrice'=>"$row_prePrice",
										'discount'=>"$row_discount",
										'price'=>"$row_price",
										'amount'=>"$row_amount",
										
										'poid'=>"$poid_save",
										'total_po_qty'=>"$totalqty_save",
										'total_rec'=>"$recqty_save",

										'itemsgst'=>"$row_itemsgst",
										'itemcgst'=>"$row_itemcgst",
										'itemigst'=>"$row_itemigst",
										'itemgstrs'=>"$row_itemgstrs",
										
										'details_save_date'=>"$product_invoice_save_date1",
										'update_by'=>"$user_email",
										'update_date'=>"$today",
									);
								$where2=array('details_id'=>"$id2");   
								$this->Mymodel->update('product_invoice_entry_details',$data2,$where2);

								// Always update PO received qty & amount (both RM & Non-RM GRNs!)
								$prev_poid = !empty($oldpoid[$i]) ? $oldpoid[$i] : '';
								if (!empty($prev_poid)) {
									$this->Pomodel->min_recieve_qty_amount($prev_poid, floatval($oldqty[$i] ?? 0), floatval($oldamt[$i] ?? 0));
								}
								if (!empty($row_poid)) {
									$this->Pomodel->recieve_qty_amount($row_poid, $row_net, floatval($row_amount));
								}

								// Non-RM items update Store stock directly; RM stock is managed by Incoming RM QC
								if($oldqc[$i]!=1)
								{
									$data7 = array($oldproduct[$i],$oldlot[$i],$oldgrade[$i],$oldqty[$i],$oldamt[$i],$oldpkg[$i],0);
									$this->Storemodel->update_stock("SUB","SUB Invoice update $product_invoice_entry_id",$data7);

									$data7 = array($row_goods,$row_lotno,$oldgrade[$i],$row_net,$row_amount,$row_package,0);
									$this->Storemodel->update_stock("ADD","add Invoice update $product_invoice_entry_id",$data7);
								}
								
						}//update
						else
						{
							//new entry
								
								//item repeated or not
								if($row_notrepeat!=1){$randam_no=$i+1;}else{$randam_no=0;}
								
								// Raw Material (RM) QC Gate
								$out7 = $this->Productmodel->get_product_data_with_id($row_goods);
								$pt_chk = !empty($out7[0]['product_type']) ? strtolower(trim((string)$out7[0]['product_type'])) : '';
								$is_it_row_mat = ($pt_chk === 'rm' || $pt_chk === 'raw material' || (!empty($out7[0]['row_mat_puc']) && intval($out7[0]['row_mat_puc']) === 1)) ? 1 : 0;
								if(!empty($row_poid))
								{
									$this->Pomodel->recieve_qty_amount($row_poid,$row_net,$row_amount);
								}
								if($is_it_row_mat != 1)
								{
									$data7 = array($row_goods,$row_lotno,'',$row_net,$row_amount,$row_package,0);
									$this->Storemodel->update_stock("ADD","Invoice Entry $product_invoice_entry_id",$data7);
								}
								
								$data2=array();
								$data2=array(
												'product_invoice_entry_id'=>"$product_invoice_entry_id",
												'product_invoice_save_no'=>"$product_invoice_save_no",
												'invoice_no'=>"$invoice_no",
												'invoice_date'=>"$invoice_date1",
												'supplier_id'=>"$supplier_id",
												'product_id'=>"$row_goods",
												'lotno'=>"$row_lotno",
												'hsn'=>"$row_hsn",
												'package'=>"$row_package",
												'net'=>"$row_net",
												'unitname_id'=>"$row_unitname",
												'prePrice'=>"$row_prePrice",
												'discount'=>"$row_discount",
												'price'=>"$row_price",
												'amount'=>"$row_amount",
												'notrepeat'=>"$randam_no",
												
												'poid'=>"$poid_save",
												'total_po_qty'=>"$totalqty_save",
												'total_rec'=>"$recqty_save",
												
												'qc_check'=>"$is_it_row_mat",
												'itemsgst'=>"$row_itemsgst",
												'itemcgst'=>"$row_itemcgst",
												'itemigst'=>"$row_itemigst",
												'itemgstrs'=>"$row_itemgstrs",
												'details_save_date'=>"$product_invoice_save_date1",
												'save_by'=>"$user_email",
												'save_date'=>"$today",
								);
							$this->Mymodel->insertdata('product_invoice_entry_details',$data2);
						}//new insert
					}//amount
				}//for//for
				
				// Sync with Accounting Voucher
				$this->load->model('account/Account_model', 'Acc');
				$this->Acc->sync_invoice_voucher($product_invoice_entry_id, $supplier_id, $invoice_date1, $invoice_no, $grandtotal);
			}//id
			
			echo "Update";
		}//update
		
		
	}//function close



	public function invoice_list()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		$result['products'] = $this->db->select('product_id, name')->from('product')->where('status', 'Active')->order_by('name', 'ASC')->get()->result_array();
		$result['filter_product_id'] = '';
		$result['filter_product_text'] = '';

		if(isset($_REQUEST['search1']))
		{
			$where = "";
			$status_filter = isset($_REQUEST['status']) ? trim($_REQUEST['status']) : 'Active';
			if ($status_filter !== '' && $status_filter !== 'All') {
				if ($status_filter === 'Returned') {
					$where .= " and (A.status = 'Returned' OR EXISTS (SELECT 1 FROM qc_rm_inspection Q INNER JOIN qc_rm_inspection_coils C ON C.rm_qc_id = Q.id WHERE Q.invoice_id = A.product_invoice_entry_id AND Q.status = 'Active' AND C.qc_decision = 'Reject' AND C.return_status = 'Returned')) ";
				} else {
					$st = $this->db->escape_str($status_filter);
					$where .= " and A.status = '$st' ";
				}
			}
			if(!empty($_REQUEST['supplier'])){
				$supplier = $this->db->escape_str(trim($_REQUEST['supplier']));
				$where .= " and A.supplier_id = '$supplier' ";
			}
			if(!empty($_REQUEST['bill_type'])){
				$bt = $this->db->escape_str(trim($_REQUEST['bill_type']));
				$where .= " and A.type = '$bt' ";
			}
			if(!empty($_REQUEST['invoice_no'])){
				$invoice_no = $this->db->escape_like_str(trim($_REQUEST['invoice_no']));
				$where .= " and A.invoice_no LIKE '%$invoice_no%' ";
			}
			if(!empty($_REQUEST['gate_pass'])){
				$gate_pass = $this->db->escape_like_str(trim($_REQUEST['gate_pass']));
				$where .= " and A.gate_pass_no LIKE '%$gate_pass%' ";
			}
			if(!empty($_REQUEST['product_type'])){
				$pt_raw = trim($_REQUEST['product_type']);
				$pt_esc = $this->db->escape_str($pt_raw);
				if (strtoupper($pt_raw) === 'RM') {
					$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D INNER JOIN product P ON P.product_id = D.product_id WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND P.product_type IN ('RM','Raw Material')) ";
				} elseif (strtoupper($pt_raw) === 'FG') {
					$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D INNER JOIN product P ON P.product_id = D.product_id WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND P.product_type IN ('FG','Finished Goods')) ";
				} elseif (strtolower($pt_raw) === 'other') {
					$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D INNER JOIN product P ON P.product_id = D.product_id WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND (P.product_type = 'Other' OR P.product_type = '' OR P.product_type IS NULL)) ";
				} else {
					$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D INNER JOIN product P ON P.product_id = D.product_id WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND P.product_type = '$pt_esc') ";
				}
			}
			if(!empty($_REQUEST['product_id'])){
				$pid = (int)$_REQUEST['product_id'];
				$result['filter_product_id'] = $pid;
				$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND D.product_id = $pid) ";
			} elseif(!empty($_REQUEST['product_text'])){
				$ptxt = $this->db->escape_like_str(trim($_REQUEST['product_text']));
				$result['filter_product_text'] = trim($_REQUEST['product_text']);
				$where .= " and EXISTS (SELECT 1 FROM product_invoice_entry_details D LEFT JOIN product P ON P.product_id = D.product_id WHERE D.product_invoice_entry_id = A.product_invoice_entry_id AND (P.name LIKE '%$ptxt%' OR D.hsn LIKE '%$ptxt%')) ";
			}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " and A.product_invoice_save_date between '$search_date1' and '$search_date2' ";
			}
			$where .= " ORDER by A.product_invoice_save_date DESC, A.product_invoice_entry_id DESC ";
			$result['res2'] = $this->Pomodel->po_invoice_serach_query($where);
			$inv_ids = array();
			foreach ($result['res2'] as $row) { $inv_ids[] = $row['product_invoice_entry_id']; }
			$result['items_map'] = $this->Pomodel->get_invoice_items_map($inv_ids);
			$result['inv_qc_map'] = $this->Pomodel->get_invoice_rm_qc_map($inv_ids);
			$this->load->view('po/invoice/show_table',$result);
		}
		else
		{
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			$result['search_date1'] = date('01-m-Y');
			$result['search_date2'] = date('d-m-Y');
			$where = " and A.status='Active' and A.product_invoice_save_date between '$search_date1' and '$search_date2' ORDER by A.product_invoice_save_date DESC, A.product_invoice_entry_id DESC ";
			$result['res2'] = $this->Pomodel->po_invoice_serach_query($where);
			$inv_ids = array();
			foreach ($result['res2'] as $row) { $inv_ids[] = $row['product_invoice_entry_id']; }
			$result['items_map'] = $this->Pomodel->get_invoice_items_map($inv_ids);
			$result['inv_qc_map'] = $this->Pomodel->get_invoice_rm_qc_map($inv_ids);
			// Product-type invoice counts for quick tabs
			$pt_counts = array('All' => 0, 'RM' => 0, 'Consumable' => 0, 'Other' => 0, 'FG' => 0);
			$pt_rows = $this->db->query("
				SELECT CASE
						 WHEN P.product_type IN ('RM','Raw Material') THEN 'RM'
						 WHEN P.product_type = 'Consumable' THEN 'Consumable'
						 WHEN P.product_type IN ('FG','Finished Goods') THEN 'FG'
						 ELSE 'Other'
					   END AS pt_bucket,
					   COUNT(DISTINCT A.product_invoice_entry_id) AS cnt
				FROM product_invoice_entry A
				INNER JOIN product_invoice_entry_details D ON D.product_invoice_entry_id = A.product_invoice_entry_id
				INNER JOIN product P ON P.product_id = D.product_id
				WHERE A.status = 'Active'
				GROUP BY pt_bucket
			")->result_array();
			foreach ($pt_rows as $pr) {
				if (isset($pt_counts[$pr['pt_bucket']])) $pt_counts[$pr['pt_bucket']] = intval($pr['cnt']);
			}
			$all_cnt_row = $this->db->query("SELECT COUNT(*) AS cnt FROM product_invoice_entry WHERE status = 'Active'")->row_array();
			$pt_counts['All'] = intval(isset($all_cnt_row['cnt']) ? $all_cnt_row['cnt'] : 0);
			$result['pt_counts'] = $pt_counts;
			$this->load->view('po/invoice/show',$result);
		}
	}//function close

	public function invoice_receive_print($id = '')
	{
		$inv_id = intval($id !== '' ? $id : $this->uri->segment(3));
		if ($inv_id > 0)
		{
			$this->db->where('product_invoice_entry_id', $inv_id)->update('product_invoice_entry', array('print_status' => 1));

			$inv_rows = $this->db->get_where('product_invoice_entry', array('product_invoice_entry_id' => $inv_id))->result_array();
			if (empty($inv_rows)) {
				show_error('Purchase Invoice not found.', 404);
				return;
			}

			$cid = intval($this->session->userdata('company_id'));
			$comp = array();
			if ($cid > 0) {
				$comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
			}
			if (empty($comp)) {
				$comp = $this->db->order_by('prime_company', 'DESC')->order_by('company_id', 'ASC')->get_where('company', array('status' => 'Active'))->row_array();
			}

			$items_map = $this->Pomodel->get_invoice_items_map(array($inv_id));
			$qc_map    = $this->Pomodel->get_invoice_rm_qc_map(array($inv_id));

			$supplier_id = intval($inv_rows[0]['supplier_id']);
			$result['company']  = !empty($comp) ? $comp : array();
			$result['res2']     = $inv_rows;
			$result['items']    = isset($items_map[$inv_id]) ? $items_map[$inv_id] : array();
			$result['inv_qc']   = isset($qc_map['by_invoice'][$inv_id]) ? $qc_map['by_invoice'][$inv_id] : null;
			$result['det_qc']   = isset($qc_map['by_detail']) ? $qc_map['by_detail'] : array();
			$result['supplier'] = $this->db->get_where('supplier', array('id' => $supplier_id))->result_array();
			$this->load->view('invoice/invoice_receive_print', $result);
		}
		else
		{
			redirect('welcome/');
		}
	}



	public function invoice_list_product()
	{
		$today=date("Y-m-d");
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		if(isset($_REQUEST['search1']))
		{
			$where = "   "; 
			if(!empty($_REQUEST['supplier'])){$supplier=$_REQUEST['supplier'];$where.=" and  B.supplier_id='$supplier'   ";}
			if(!empty($_REQUEST['product'])){$product=$_REQUEST['product'];$where.=" and  A.product_id ='$product'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.details_save_date between '$search_date1' and '$search_date2'  ";
			}
			$where.="   ";
			$result['res2'] = $this->Pomodel->product_group_by_rate($where);
			$this->load->view('po/invoice/show_table2',$result);
		}
		else
		{
			$search_date1= date('Y-m-d');
			$search_date2= date('Y-m-d');
			$where="  and A.details_save_date between '$search_date1' and '$search_date2'   ";
			$result['res2']=$this->Pomodel->product_group_by_rate($where);
			$this->load->view('po/invoice/show2',$result);
		}
	}//function close


	
	public function invoice_list_product_for_rod()
	{
		$today=date("Y-m-d");
		$result['supplier']=$this->Suppliermodel->get_all_active_supplier();
		if(isset($_REQUEST['search1']))
		{
			$where = "   "; 
			if(!empty($_REQUEST['supplier'])){$supplier=$_REQUEST['supplier'];$where.=" and  B.supplier_id='$supplier'   ";}
			if(!empty($_REQUEST['product'])){$product=$_REQUEST['product'];$where.=" and  A.product_id ='$product'   ";}
			if(!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where.="  and A.details_save_date between '$search_date1' and '$search_date2'  ";
			}
			$where.="   ";
			$result['res2'] = $this->Pomodel->product_group_by_rod($where);
			$result['issue']=$_REQUEST['issue'];
			$this->load->view('po/rod/show_table2',$result);
		}
		else
		{
			$search_date1= date('Y-m-d');
			$search_date2= date('Y-m-d');
			$result['issue']="YES";
			$where="  and A.details_save_date between '$search_date1' and '$search_date2'   ";
			$result['res2']=$this->Pomodel->product_group_by_rod($where);
			$this->load->view('po/rod/show2',$result);
		}
	}//function close



	
	
	
	function fun_get_get_all_coil_made_by_baseCoil_id_popop_wireRod_list()
	{
		if(isset($_REQUEST['rodid']))
		{
			$rodid = $_REQUEST['rodid'];
			$this->Qcmodel->getAllWdCoilsList_from_base_rodid($rodid);
		}
	}//function close

	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	
	 

}//close class