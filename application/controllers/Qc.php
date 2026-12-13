<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Qc extends CI_Controller
{

	public function __construct()
	{
		parent::__construct();
		$this->load->model('Base');

		$user_email = $this->session->userdata('login_username');
		if (!$user_email > 0) {
			redirect('welcome/');
		}
	} //function close

	public function index()
	{
		redirect("welcome/");
	} //function close




	//add /edit spec (1 Master Record per Product & Grade: Internal Standard + Multiple Customer Standards together)
	public function spec1_add($id = '')
	{
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
			$seg = ($id !== '') ? ('/' . intval($id)) : '';
			redirect('Welcome/home?Qc/spec1_add' . $seg);
			return;
		}
		$this->load->model('Qcmodel');
		$result = array();
		$edit_id = intval($id !== '' ? $id : $this->uri->segment(3));

		if ($edit_id > 0) {
			$result['res2'] = $this->Qcmodel->get_sepc1_data_with_id($edit_id);
			$result['customer_specs'] = $this->Qcmodel->get_spec1_customer_rows($edit_id);
		} else {
			$result['res2'] = array();
			$result['customer_specs'] = array();
		}

		$result['grade'] = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
		$result['fg_products'] = $this->db->query("SELECT product_id, name, size, product_type, hsn_code FROM product WHERE status = 'Active' AND product_type IN ('FG','Finished Goods') ORDER BY CAST(size AS DECIMAL(10,3)) ASC, name ASC")->result_array();
		$result['rm_products'] = $this->db->query("SELECT product_id, name, size, product_type, hsn_code FROM product WHERE status = 'Active' AND product_type IN ('RM','Raw Material') ORDER BY name ASC")->result_array();
		$result['customers'] = $this->db->query("SELECT id, name, city FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
		$this->load->view('qc/entry', $result);
	} //function close

	public function check_spec1_exists()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$pid = intval($this->input->get_post('product_id'));
		$gid = intval($this->input->get_post('product_grade'));
		$con = trim((string)$this->input->get_post('construction'));
		$eid = intval($this->input->get_post('exclude_id'));
		if ($pid <= 0 || $gid <= 0 || $con === '') {
			echo json_encode(array('exists' => false));
			return;
		}
		$row = $this->Qcmodel->find_spec1_by_product_grade($pid, $gid, $con, $eid);
		if (!empty($row)) {
			echo json_encode(array('exists' => true, 'id' => intval($row['id']), 'spec_code' => $row['spec_code'], 'product_name' => $row['product_name'], 'construction' => $row['construction']));
		} else {
			echo json_encode(array('exists' => false));
		}
	}



	//list search (View, Filter, Edit & Delete Spec Standards)
	public function list_spec1()
	{
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Qc/list_spec1');
			return;
		}
		$this->load->model('Qcmodel');
		$filters = array(
			'standard_type' => trim((string)$this->input->get_post('standard_type')),
			'customer_id'   => intval($this->input->get_post('customer_id')),
			'product_id'    => intval($this->input->get_post('product_id')),
			'material_type' => trim((string)$this->input->get_post('material_type')),
			'product_grade' => intval($this->input->get_post('product_grade')),
			'status'        => trim((string)$this->input->get_post('status')) ?: 'Active',
			'q'             => trim((string)$this->input->get_post('q')),
		);
		$result['res2'] = $this->Qcmodel->get_spec1_list($filters);
		$result['filters'] = $filters;

		if (isset($_REQUEST['search1'])) {
			$this->load->view('qc/show_table', $result);
		} else {
			$result['summary'] = $this->Qcmodel->get_spec1_summary();
			$result['grade'] = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
			$result['fg_products'] = $this->db->query("SELECT product_id, name, size FROM product WHERE status = 'Active' AND product_type IN ('FG','Finished Goods','RM','Raw Material') ORDER BY product_type ASC, name ASC")->result_array();
			$result['customers'] = $this->db->query("SELECT id, name FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
			$this->load->view('qc/show', $result);
		}
	} //function close



	//save / update 1 Master Record per Product & Grade (Internal + Multiple Customer Standards)
	public function spec1_save()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$today = date("Y-m-d H:i:s");
		$login_username = (string)$this->session->userdata('login_emp_id');

		$id             = intval($this->input->post('id'));
		$product_id     = intval($this->input->post('product_id'));
		$product_name   = trim((string)$this->input->post('product_name'));
		$material_type  = (strtoupper(trim((string)$this->input->post('material_type'))) === 'SS') ? 'SS' : 'GI';
		$product_grade  = intval($this->input->post('product_grade'));
		$item_category  = trim((string)$this->input->post('item_category')) ?: 'Strand';
		$construction   = trim((string)$this->input->post('construction'));
		$wire_count     = max(1, intval($this->input->post('wire_count')));
		$input_wire_dia = round(floatval($this->input->post('input_wire_dia')), 3);
		$fill_factor    = round(floatval($this->input->post('fill_factor')), 4);
		if ($fill_factor <= 0) $fill_factor = 0.76;
		$metallic_area  = round(floatval($this->input->post('metallic_area')), 4);
		$ref_standard   = trim((string)$this->input->post('ref_standard'));

		$size           = round(floatval($this->input->post('size')), 3);
		$min_tole       = round(floatval($this->input->post('min_tole')), 3);
		$min_size       = round(floatval($this->input->post('min_size')), 3);
		$max_tole       = round(floatval($this->input->post('max_tole')), 3);
		$max_size       = round(floatval($this->input->post('max_size')), 3);
		$ovality_max    = round(floatval($this->input->post('ovality_max')), 3);
		$ovality_size_max = round(floatval($this->input->post('ovality_size_max')), 3);

		$lay_length_min = round(floatval($this->input->post('lay_length_min')), 2);
		$lay_length_max = round(floatval($this->input->post('lay_length_max')), 2);
		$lay_direction  = trim((string)$this->input->post('lay_direction')) ?: 'RH (Z)';
		$wt_per_mtr     = round(floatval($this->input->post('wt_per_mtr')), 3);
		$wt_tol_pct     = round(floatval($this->input->post('wt_tol_pct')), 2);

		$uts_min        = round(floatval($this->input->post('uts_min')), 2);
		$uts_max        = round(floatval($this->input->post('uts_max')), 2);
		$bl_min_kn      = round(floatval($this->input->post('bl_min_kn')), 3);
		$bl_max_kn      = round(floatval($this->input->post('bl_max_kn')), 3);
		$bl_min_kgf     = round(floatval($this->input->post('bl_min_kgf')), 2);
		$bl_max_kgf     = round(floatval($this->input->post('bl_max_kgf')), 2);

		$elongation_min   = round(floatval($this->input->post('elongation_min')), 2);
		$elongation_max   = round(floatval($this->input->post('elongation_max')), 2);
		$torsion_min      = intval($this->input->post('torsion_min'));
		$bend_min         = intval($this->input->post('bend_min'));
		$zinc_coating_min = round(floatval($this->input->post('zinc_coating_min')), 2);
		$surface_finish   = trim((string)$this->input->post('surface_finish')) ?: 'Bright / Clean';
		$lubrication      = trim((string)$this->input->post('lubrication')) ?: 'Dry / Light Oil';
		$remarks          = trim((string)$this->input->post('remarks'));
		$status           = ($this->input->post('status') === 'Inactive') ? 'Inactive' : 'Active';

		$prod_type_str = 'FG';
		if ($product_id > 0) {
			$prow = $this->db->select('name, product_type')->get_where('product', array('product_id' => $product_id))->row_array();
			if (!empty($prow)) {
				if ($product_name === '') $product_name = $prow['name'];
				$prod_type_str = $prow['product_type'] ?: 'FG';
			}
		}

		// Validations (1 entry per Product + Grade)
		if ($product_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select a Wire Rope / Strand product.'));
			return;
		}
		if ($product_grade <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select Material Grade.'));
			return;
		}
		if ($construction === '') {
			echo json_encode(array('status' => 'error', 'message' => 'Please select Construction.'));
			return;
		}
		if ($size <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please enter valid Nominal Diameter (mm).'));
			return;
		}
		if ($uts_min <= 0 && $bl_min_kn <= 0 && $bl_min_kgf <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please enter Internal Required UTS or Breaking Load (BL).'));
			return;
		}

		// Strict 1-record-per-(Product + Grade + Construction) enforcement
		$dup = $this->Qcmodel->find_spec1_by_product_grade($product_id, $product_grade, $construction, $id);
		if (!empty($dup)) {
			echo json_encode(array(
				'status' => 'error',
				'existing_id' => intval($dup['id']),
				'message' => 'Specification Standard (' . $dup['spec_code'] . ') already exists for this Product + Grade + Construction (' . $construction . ')! Please edit it to add or update customers.'
			));
			return;
		}

		// Ensure metallic area & synced UTS <-> BL for Internal
		if ($metallic_area <= 0) {
			if ($input_wire_dia > 0 && $wire_count > 0) {
				$metallic_area = round($wire_count * (M_PI / 4) * $input_wire_dia * $input_wire_dia, 4);
			} else {
				$metallic_area = round($fill_factor * (M_PI / 4) * $size * $size, 4);
			}
		}
		if ($metallic_area > 0) {
			if ($uts_min > 0 && $bl_min_kn <= 0) $bl_min_kn = round(($uts_min * $metallic_area) / 1000, 3);
			elseif ($bl_min_kn > 0 && $uts_min <= 0) $uts_min = round(($bl_min_kn * 1000) / $metallic_area, 2);
			if ($bl_min_kn > 0 && $bl_min_kgf <= 0) $bl_min_kgf = round($bl_min_kn * 101.97162, 2);

			if ($uts_max > 0 && $bl_max_kn <= 0) $bl_max_kn = round(($uts_max * $metallic_area) / 1000, 3);
			elseif ($bl_max_kn > 0 && $uts_max <= 0) $uts_max = round(($bl_max_kn * 1000) / $metallic_area, 2);
			if ($bl_max_kn > 0 && $bl_max_kgf <= 0) $bl_max_kgf = round($bl_max_kn * 101.97162, 2);
		}

		// Parse & validate External Customer Standard rows
		$cust_ids       = $this->input->post('cust_customer_id');
		$cust_refs      = $this->input->post('cust_ref_standard');
		$cust_min_sz    = $this->input->post('cust_min_size');
		$cust_max_sz    = $this->input->post('cust_max_size');
		$cust_oval      = $this->input->post('cust_ovality_max');
		$cust_lay_min   = $this->input->post('cust_lay_min');
		$cust_lay_max   = $this->input->post('cust_lay_max');
		$cust_lay_dir   = $this->input->post('cust_lay_direction');
		$cust_uts_min   = $this->input->post('cust_uts_min');
		$cust_uts_max   = $this->input->post('cust_uts_max');
		$cust_bl_min_kn = $this->input->post('cust_bl_min_kn');
		$cust_bl_max_kn = $this->input->post('cust_bl_max_kn');
		$cust_bl_min_kg = $this->input->post('cust_bl_min_kgf');
		$cust_bl_max_kg = $this->input->post('cust_bl_max_kgf');
		$cust_zinc      = $this->input->post('cust_zinc_min');
		$cust_remarks   = $this->input->post('cust_remarks');

		$clean_cust_rows = array();
		$seen_cust = array();
		if (is_array($cust_ids)) {
			foreach ($cust_ids as $idx => $cid_raw) {
				$cid = intval($cid_raw);
				if ($cid <= 0) continue;
				if (isset($seen_cust[$cid])) {
					echo json_encode(array('status' => 'error', 'message' => 'Same customer cannot be added twice for the same Product & Grade.'));
					return;
				}
				$seen_cust[$cid] = true;

				$c_umin = round(floatval(isset($cust_uts_min[$idx]) ? $cust_uts_min[$idx] : 0), 2);
				$c_umax = round(floatval(isset($cust_uts_max[$idx]) ? $cust_uts_max[$idx] : 0), 2);
				$c_kmin = round(floatval(isset($cust_bl_min_kn[$idx]) ? $cust_bl_min_kn[$idx] : 0), 3);
				$c_kmax = round(floatval(isset($cust_bl_max_kn[$idx]) ? $cust_bl_max_kn[$idx] : 0), 3);
				$c_gmin = round(floatval(isset($cust_bl_min_kg[$idx]) ? $cust_bl_min_kg[$idx] : 0), 2);
				$c_gmax = round(floatval(isset($cust_bl_max_kg[$idx]) ? $cust_bl_max_kg[$idx] : 0), 2);

				if ($metallic_area > 0) {
					if ($c_umin > 0 && $c_kmin <= 0) $c_kmin = round(($c_umin * $metallic_area) / 1000, 3);
					elseif ($c_kmin > 0 && $c_umin <= 0) $c_umin = round(($c_kmin * 1000) / $metallic_area, 2);
					if ($c_kmin > 0 && $c_gmin <= 0) $c_gmin = round($c_kmin * 101.97162, 2);

					if ($c_umax > 0 && $c_kmax <= 0) $c_kmax = round(($c_umax * $metallic_area) / 1000, 3);
					elseif ($c_kmax > 0 && $c_umax <= 0) $c_umax = round(($c_kmax * 1000) / $metallic_area, 2);
					if ($c_kmax > 0 && $c_gmax <= 0) $c_gmax = round($c_kmax * 101.97162, 2);
				}

				$c_msz = round(floatval(isset($cust_min_sz[$idx]) ? $cust_min_sz[$idx] : $min_size), 3);
				$c_xsz = round(floatval(isset($cust_max_sz[$idx]) ? $cust_max_sz[$idx] : $max_size), 3);

				$clean_cust_rows[] = array(
					'customer_id'      => $cid,
					'ref_standard'     => trim((string)(isset($cust_refs[$idx]) ? $cust_refs[$idx] : '')),
					'min_tole'         => max(0, round($size - $c_msz, 3)),
					'min_size'         => $c_msz,
					'max_tole'         => max(0, round($c_xsz - $size, 3)),
					'max_size'         => $c_xsz,
					'ovality_max'      => round(floatval(isset($cust_oval[$idx]) ? $cust_oval[$idx] : $ovality_max), 3),
					'lay_length_min'   => round(floatval(isset($cust_lay_min[$idx]) ? $cust_lay_min[$idx] : $lay_length_min), 2),
					'lay_length_max'   => round(floatval(isset($cust_lay_max[$idx]) ? $cust_lay_max[$idx] : $lay_length_max), 2),
					'lay_direction'    => trim((string)(isset($cust_lay_dir[$idx]) ? $cust_lay_dir[$idx] : $lay_direction)) ?: $lay_direction,
					'uts_min'          => $c_umin,
					'uts_max'          => $c_umax,
					'bl_min_kn'        => $c_kmin,
					'bl_max_kn'        => $c_kmax,
					'bl_min_kgf'       => $c_gmin,
					'bl_max_kgf'       => $c_gmax,
					'elongation_min'   => $elongation_min,
					'elongation_max'   => $elongation_max,
					'torsion_min'      => $torsion_min,
					'bend_min'         => $bend_min,
					'zinc_coating_min' => round(floatval(isset($cust_zinc[$idx]) ? $cust_zinc[$idx] : $zinc_coating_min), 2),
					'surface_finish'   => $surface_finish,
					'lubrication'      => $lubrication,
					'remarks'          => trim((string)(isset($cust_remarks[$idx]) ? $cust_remarks[$idx] : '')),
					'status'           => 'Active'
				);
			}
		}

		$spec_code = trim((string)$this->input->post('spec_code'));
		if ($spec_code === '') {
			$spec_code = $this->Qcmodel->generate_spec_code('Internal', $material_type);
		}

		$data = array(
			'spec_code'        => $spec_code,
			'standard_type'    => 'Internal',
			'customer_id'      => 0,
			'product_id'       => $product_id,
			'product_name'     => $product_name,
			'material_type'    => $material_type,
			'product_grade'    => $product_grade,
			'item_category'    => $item_category,
			'construction'     => $construction,
			'wire_count'       => $wire_count,
			'input_wire_dia'   => $input_wire_dia,
			'fill_factor'      => $fill_factor,
			'metallic_area'    => $metallic_area,
			'ref_standard'     => $ref_standard,
			'size'             => $size,
			'min_tole'         => $min_tole,
			'min_size'         => $min_size,
			'max_tole'         => $max_tole,
			'max_size'         => $max_size,
			'ovality_max'      => $ovality_max,
			'ovality_size_max' => $ovality_size_max,
			'lay_length_min'   => $lay_length_min,
			'lay_length_max'   => $lay_length_max,
			'lay_direction'    => $lay_direction,
			'wt_per_mtr'       => $wt_per_mtr,
			'wt_tol_pct'       => $wt_tol_pct,
			'uts_min'          => $uts_min,
			'uts_max'          => $uts_max,
			'bl_min_kn'        => $bl_min_kn,
			'bl_max_kn'        => $bl_max_kn,
			'bl_min_kgf'       => $bl_min_kgf,
			'bl_max_kgf'       => $bl_max_kgf,
			'elongation_min'   => $elongation_min,
			'elongation_max'   => $elongation_max,
			'torsion_min'      => $torsion_min,
			'bend_min'         => $bend_min,
			'zinc_coating_min' => $zinc_coating_min,
			'surface_finish'   => $surface_finish,
			'lubrication'      => $lubrication,
			'type1'            => 'Internal',
			'type2'            => $material_type,
			'product_type'     => $prod_type_str,
			'ts_min_ss1'       => (string)$uts_min,
			'ts_max_ss1'       => (string)$uts_max,
			'remarks'          => $remarks,
			'status'           => $status,
		);

		$this->db->trans_start();
		if ($id > 0) {
			$data['update_by'] = $login_username;
			$data['update_date'] = $today;
			$this->db->where('id', $id)->update('qc_spec1', $data);
			$master_id = $id;
			$action = 'Update';
		} else {
			$data['save_by'] = $login_username;
			$data['save_date'] = $today;
			$this->db->insert('qc_spec1', $data);
			$master_id = $this->db->insert_id();
			$action = 'Save';
		}

		// Sync child customer specs
		$this->db->where('spec_id', $master_id)->delete('qc_spec1_customer');
		foreach ($clean_cust_rows as $cr) {
			$cr['spec_id'] = $master_id;
			$this->db->insert('qc_spec1_customer', $cr);
		}
		$this->db->trans_complete();

		$ccnt = count($clean_cust_rows);
		echo json_encode(array(
			'status'    => 'success',
			'action'    => $action,
			'id'        => $master_id,
			'spec_code' => $spec_code,
			'message'   => 'Specification ' . $spec_code . ' ' . ($action === 'Update' ? 'updated' : 'saved') . ' (Internal + ' . $ccnt . ' Customer standard' . ($ccnt === 1 ? '' : 's') . ').'
		));
	} //function close

	public function spec1_delete()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$id = intval($this->input->post('id'));
		if ($id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Invalid Specification ID.'));
			return;
		}
		$this->Qcmodel->delete_spec1($id);
		echo json_encode(array('status' => 'success', 'message' => 'Specification & its customer standards deleted successfully.'));
	}

	public function spec1_view_json($id = 0)
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$id = intval($id);
		$rows = $this->Qcmodel->get_sepc1_data_with_id($id);
		if (empty($rows)) {
			echo json_encode(array('status' => 'error', 'message' => 'Specification not found.'));
			return;
		}
		$custs = $this->Qcmodel->get_spec1_customer_rows($id);
		echo json_encode(array('status' => 'success', 'data' => $rows[0], 'customers' => $custs));
	}













	// =========================================================================
	// UNIFIED PRODUCTION-LINKED SPOOL / COIL QC INSPECTION (COMBINED FORM)
	// =========================================================================

	// Unified Spool / Coil QC Entry (replaces separate long_test_add + test1_add)
	public function long_test_add($id = '', $prod_id = '')
	{
		$edit_id = intval($id !== '' ? $id : $this->uri->segment(3));
		$prod_entry_id = intval($prod_id !== '' ? $prod_id : ($this->uri->segment(4) ?: $this->input->get('prod_entry_id')));

		if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
			$seg = ($edit_id > 0 || $prod_entry_id > 0) ? ('/' . $edit_id . ($prod_entry_id > 0 ? '/' . $prod_entry_id : '')) : '';
			redirect('Welcome/home?Qc/long_test_add' . $seg);
			return;
		}
		$this->load->model('Qcmodel');

		// If prod_entry_id already has a saved QC batch, open it directly for editing
		if ($edit_id <= 0 && $prod_entry_id > 0) {
			$ex = $this->db->select('id')->get_where('qc_log_test', array('prod_entry_id' => $prod_entry_id, 'status' => 'Active'))->row_array();
			if (!empty($ex)) $edit_id = intval($ex['id']);
		}

		$result = array();
		$result['edit_id'] = $edit_id;
		$result['prefill_prod_id'] = $prod_entry_id;
		$result['batch'] = ($edit_id > 0) ? $this->Qcmodel->get_qc_batch_full($edit_id) : null;
		$inc_prod_id = !empty($result['batch']['header']['prod_entry_id']) ? intval($result['batch']['header']['prod_entry_id']) : $prod_entry_id;
		$result['prod_entries'] = $this->Qcmodel->get_production_entries_for_qc(60, $inc_prod_id);
		$result['machines'] = $this->db->query("SELECT mc_id, name, process_stage FROM machine_list WHERE status != 'Rejected' ORDER BY name ASC")->result_array();
		$result['fg_products'] = $this->db->query("SELECT product_id, name, size FROM product WHERE status = 'Active' AND product_type IN ('FG','Finished Goods') ORDER BY CAST(size AS DECIMAL(10,3)) ASC, name ASC")->result_array();
		$result['grade'] = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
		$result['customers'] = $this->db->query("SELECT id, name FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
		$this->load->view('qc/long/entry', $result);
	} //function close

	// Redirect legacy test1_add directly into unified long_test_add
	public function test1_add($id = '')
	{
		$this->long_test_add($id);
	} //function close

	public function get_prod_qc_context()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$pid = intval($this->input->get_post('prod_entry_id'));
		$ctx = $this->Qcmodel->get_production_context_for_qc($pid);
		if (empty($ctx)) {
			echo json_encode(array('status' => 'error', 'message' => 'Production entry not found.'));
			return;
		}
		echo json_encode(array('status' => 'success', 'data' => $ctx));
	}

	public function get_spec_for_qc()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$pid  = intval($this->input->get_post('product_id'));
		$gid  = intval($this->input->get_post('product_grade'));
		$cons = trim((string)$this->input->get_post('construction'));
		$size = floatval($this->input->get_post('size'));
		$pack = $this->Qcmodel->lookup_spec_for_qc($pid, $gid, $cons, $size);
		echo json_encode(array('status' => 'success', 'spec' => $pack));
	}

	// Unified Save: Inspection Batch Header + All Spool/Coil Test Rows (Pass / Deviation / Fail)
	public function log_test_save()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$today = date("Y-m-d H:i:s");
		$login_username = (string)$this->session->userdata('login_emp_id');

		$id            = intval($this->input->post('id'));
		$prod_entry_id = intval($this->input->post('prod_entry_id'));
		$plan_id       = intval($this->input->post('plan_id'));
		$spec_id       = intval($this->input->post('spec_id'));
		$customer_id   = intval($this->input->post('customer_id'));
		$entry_date    = trim((string)$this->input->post('entry_date')) ?: date('Y-m-d');
		$shift         = trim((string)$this->input->post('shift')) ?: 'A';
		$mc_no         = intval($this->input->post('mc_no'));
		$product_id    = intval($this->input->post('product_id'));
		$product_grade = intval($this->input->post('product_grade'));
		$material_type = (strtoupper(trim((string)$this->input->post('material_type'))) === 'SS') ? 'SS' : 'GI';
		$construction  = trim((string)$this->input->post('construction'));
		$finish_size   = round(floatval($this->input->post('finish_size')), 3);
		$metallic_area = round(floatval($this->input->post('metallic_area')), 4);
		$operator1     = trim((string)$this->input->post('operator1'));
		$inspector     = trim((string)$this->input->post('inspector_name'));
		$remarks       = trim((string)$this->input->post('remarks'));

		if ($mc_no <= 0 && $product_id <= 0) {
			echo json_encode(array('status' => 'error', 'message' => 'Please select a Production Entry or Machine & Product.'));
			return;
		}

		// Resolve spec for server-side Internal & External compliance snapshot
		$spec_pack = $this->Qcmodel->lookup_spec_for_qc($product_id, $product_grade, $construction, $finish_size);
		$int_spec  = $spec_pack['internal'];
		if ($spec_id <= 0 && !empty($int_spec)) $spec_id = intval($int_spec['id']);
		if ($metallic_area <= 0 && !empty($int_spec)) $metallic_area = floatval($int_spec['metallic_area']);

		$ext_spec = null;
		if ($customer_id > 0 && !empty($spec_pack['customers'])) {
			foreach ($spec_pack['customers'] as $cs) {
				if (intval($cs['customer_id']) === $customer_id) { $ext_spec = $cs; break; }
			}
		}

		// Parse coil rows
		$coil_nos   = $this->input->post('coil_no');
		$coil_wts   = $this->input->post('coil_weight');
		$coil_lens  = $this->input->post('coil_length');
		$coil_jnts  = $this->input->post('coil_joints');
		$coil_dias  = $this->input->post('coil_dia');
		$coil_lays  = $this->input->post('coil_lay');
		$coil_blkn  = $this->input->post('coil_bl_kn');
		$coil_blkg  = $this->input->post('coil_bl_kgf');
		$coil_uts   = $this->input->post('coil_uts');
		$coil_elong = $this->input->post('coil_elong');
		$coil_tors  = $this->input->post('coil_torsion');
		$coil_bend  = $this->input->post('coil_bend');
		$coil_zinc  = $this->input->post('coil_zinc');
		$coil_surf  = $this->input->post('coil_surface');
		$coil_dec   = $this->input->post('coil_decision');
		$coil_devc  = $this->input->post('coil_dev_customer_id');
		$coil_ncr   = $this->input->post('coil_nc_reason');
		$coil_rem   = $this->input->post('coil_remarks');

		$rows_to_save = array();
		$tot_pass = 0; $tot_dev = 0; $tot_fail = 0; $tot_wt = 0.0;
		$first_sp = ''; $last_sp = '';

		if (is_array($coil_nos)) {
			foreach ($coil_nos as $i => $cno_raw) {
				$cno = trim((string)$cno_raw);
				$cdia = round(floatval(isset($coil_dias[$i]) ? $coil_dias[$i] : 0), 3);
				$cblkn = round(floatval(isset($coil_blkn[$i]) ? $coil_blkn[$i] : 0), 3);
				$cblkg = round(floatval(isset($coil_blkg[$i]) ? $coil_blkg[$i] : 0), 2);
				$cuts = round(floatval(isset($coil_uts[$i]) ? $coil_uts[$i] : 0), 2);
				$cwt = round(floatval(isset($coil_wts[$i]) ? $coil_wts[$i] : 0), 2);

				if ($cno === '' && $cdia <= 0 && $cblkn <= 0 && $cblkg <= 0 && $cuts <= 0) continue;
				if ($cno === '') $cno = 'SP-' . str_pad($i + 1, 2, '0', STR_PAD_LEFT);

				// Sync BL (kgf <-> kN <-> UTS MPa) if any entered
				if ($cblkg > 0 && $cblkn <= 0) $cblkn = round($cblkg / 101.97162, 3);
				elseif ($cblkn > 0 && $cblkg <= 0) $cblkg = round($cblkn * 101.97162, 2);
				if ($metallic_area > 0) {
					if ($cblkn > 0 && $cuts <= 0) $cuts = round(($cblkn * 1000) / $metallic_area, 2);
					elseif ($cuts > 0 && $cblkn <= 0) {
						$cblkn = round(($cuts * $metallic_area) / 1000, 3);
						$cblkg = round($cblkn * 101.97162, 2);
					}
				}

				$dec = trim((string)(isset($coil_dec[$i]) ? $coil_dec[$i] : 'Pass'));
				if (!in_array($dec, array('Pass', 'Deviation', 'Fail'), true)) $dec = 'Pass';

				$row_data = array(
					'prod_entry_id'         => $prod_entry_id,
					'coil_no'               => $cno,
					'coil_weight'           => $cwt,
					'length_mtr'            => round(floatval(isset($coil_lens[$i]) ? $coil_lens[$i] : 0), 2),
					'no_of_joints'          => max(0, intval(isset($coil_jnts[$i]) ? $coil_jnts[$i] : 0)),
					'finish_size'           => $cdia,
					'lay_length'            => round(floatval(isset($coil_lays[$i]) ? $coil_lays[$i] : 0), 2),
					'breaking_load_kn'      => $cblkn,
					'breaking_load'         => $cblkg,
					'uts'                   => $cuts,
					'elongation_pct'        => round(floatval(isset($coil_elong[$i]) ? $coil_elong[$i] : 0), 2),
					'torsion_test'          => intval(isset($coil_tors[$i]) ? $coil_tors[$i] : 0),
					'bend_test'             => intval(isset($coil_bend[$i]) ? $coil_bend[$i] : 0),
					'zinc_coating'          => round(floatval(isset($coil_zinc[$i]) ? $coil_zinc[$i] : 0), 2),
					'surface_check'         => trim((string)(isset($coil_surf[$i]) ? $coil_surf[$i] : 'OK')) ?: 'OK',
					'qc_decision'           => $dec,
					'deviation_customer_id' => intval(isset($coil_devc[$i]) ? $coil_devc[$i] : 0),
					'nc_reason'             => trim((string)(isset($coil_ncr[$i]) ? $coil_ncr[$i] : '')),
					'remarks'               => trim((string)(isset($coil_rem[$i]) ? $coil_rem[$i] : '')),
					'save_by'               => $login_username,
					'save_date'             => $today,
				);

				$int_eval = $this->Qcmodel->evaluate_coil_against_spec($row_data, $int_spec);
				$ext_eval = $this->Qcmodel->evaluate_coil_against_spec($row_data, $ext_spec);
				$row_data['internal_status'] = $int_eval['status'];
				$row_data['external_status'] = $ext_eval['status'];

				if ($first_sp === '') $first_sp = $cno;
				$last_sp = $cno;
				if ($dec === 'Pass') $tot_pass++;
				elseif ($dec === 'Deviation') $tot_dev++;
				else $tot_fail++;
				$tot_wt += $cwt;

				$rows_to_save[] = $row_data;
			}
		}

		if (empty($rows_to_save)) {
			echo json_encode(array('status' => 'error', 'message' => 'Please enter at least one Spool / Coil test reading.'));
			return;
		}

		$qc_batch_no = trim((string)$this->input->post('qc_batch_no'));
		if ($qc_batch_no === '') $qc_batch_no = $this->Qcmodel->generate_qc_batch_no();

		$hdr = array(
			'qc_batch_no'           => $qc_batch_no,
			'prod_entry_id'         => $prod_entry_id,
			'plan_id'               => $plan_id,
			'spec_id'               => $spec_id,
			'customer_id'           => $customer_id,
			'entry_date'            => $entry_date,
			'shift'                 => $shift,
			'mc_no'                 => $mc_no,
			'product_id'            => $product_id,
			'product_grade'         => $product_grade,
			'material_type'         => $material_type,
			'construction'          => $construction,
			'finish_size'           => $finish_size,
			'metallic_area'         => $metallic_area,
			'operator1'             => $operator1,
			'inspector_name'        => $inspector,
			'spool_from'            => $first_sp,
			'spool_to'              => $last_sp,
			'total_coils'           => count($rows_to_save),
			'total_pass_coils'      => $tot_pass,
			'total_deviation_coils' => $tot_dev,
			'total_fail_coils'      => $tot_fail,
			'total_weight_kg'       => round($tot_wt, 2),
			'remarks'               => $remarks,
			'status'                => 'Active',
		);

		$this->db->trans_start();
		if ($id > 0) {
			$hdr['update_by'] = $login_username;
			$hdr['update_date'] = $today;
			$this->db->where('id', $id)->update('qc_log_test', $hdr);
			$log_id = $id;
			$action = 'Update';
		} else {
			$hdr['save_by'] = $login_username;
			$hdr['save_date'] = $today;
			$this->db->insert('qc_log_test', $hdr);
			$log_id = $this->db->insert_id();
			$action = 'Save';
		}

		$this->db->where('qc_log_test_id', $log_id)->delete('qc_test1');
		foreach ($rows_to_save as $rw) {
			$rw['qc_log_test_id'] = $log_id;
			$this->db->insert('qc_test1', $rw);
		}
		$this->db->trans_complete();

		echo json_encode(array(
			'status'      => 'success',
			'action'      => $action,
			'id'          => $log_id,
			'qc_batch_no' => $qc_batch_no,
			'message'     => 'QC Batch ' . $qc_batch_no . ' saved: ' . count($rows_to_save) . ' spools (' . $tot_pass . ' Pass, ' . $tot_dev . ' Deviation, ' . $tot_fail . ' Fail).'
		));
	} //function close

	public function test1_save()
	{
		$this->log_test_save();
	}

	// Unified QC Inspection Report (Spool-wise Internal vs External Spec Comparison + Batch View)
	public function list_test1()
	{
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Qc/list_test1');
			return;
		}
		$this->load->model('Qcmodel');
		$from_date = trim((string)$this->input->get_post('from_date'));
		$to_date   = trim((string)$this->input->get_post('to_date'));
		if ($from_date === '' && !isset($_REQUEST['search1'])) $from_date = date('Y-m-01');
		if ($to_date === '' && !isset($_REQUEST['search1'])) $to_date = date('Y-m-d');

		$filters = array(
			'from_date'     => $from_date,
			'to_date'       => $to_date,
			'mc_no'         => intval($this->input->get_post('mc_no')),
			'product_id'    => intval($this->input->get_post('product_id')),
			'product_grade' => intval($this->input->get_post('product_grade')),
			'customer_id'   => intval($this->input->get_post('customer_id')),
			'qc_decision'   => trim((string)$this->input->get_post('qc_decision')),
			'q'             => trim((string)$this->input->get_post('q')),
		);
		$rep = $this->Qcmodel->get_qc_coil_report($filters);
		$result['coils']   = $rep['coils'];
		$result['batches'] = $rep['batches'];
		$result['summary'] = $rep['summary'];
		$result['filters'] = $filters;

		if (isset($_REQUEST['search1'])) {
			$this->load->view('qc/test/show_table', $result);
		} else {
			$result['machines'] = $this->db->query("SELECT mc_id, name FROM machine_list WHERE status != 'Rejected' ORDER BY name ASC")->result_array();
			$result['fg_products'] = $this->db->query("SELECT product_id, name FROM product WHERE status = 'Active' AND product_type IN ('FG','Finished Goods') ORDER BY name ASC")->result_array();
			$result['grade'] = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
			$result['customers'] = $this->db->query("SELECT id, name FROM customer WHERE status = 'Active' ORDER BY name ASC")->result_array();
			$this->load->view('qc/test/show', $result);
		}
	} //function close

	// Route list_log_test directly to the same unified QC report so old menu links work seamlessly
	public function list_log_test()
	{
		$this->list_test1();
	}

	public function qc_batch_delete()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$id = intval($this->input->post('id'));
		if ($id <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid Batch ID')); return; }
		$this->Qcmodel->delete_qc_batch($id);
		echo json_encode(array('status' => 'success', 'message' => 'QC Batch & all its spool tests deleted.'));
	}

	public function qc_coil_delete()
	{
		header('Content-Type: application/json');
		$this->load->model('Qcmodel');
		$id = intval($this->input->post('id'));
		if ($id <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid Spool Test ID')); return; }
		$this->Qcmodel->delete_qc_coil($id);
		echo json_encode(array('status' => 'success', 'message' => 'Spool test record deleted.'));
	}




































	//----------------------------------------------------------------TC
	//qc tc spec form qc.js page 
	public function get_tc_spec_data()
	{
		if (isset($_REQUEST['product_type']) and isset($_REQUEST['size'])) {

			$product_type = $_REQUEST['product_type'];
			$size = $_REQUEST['size'];

			$res = $this->Qcmodel->get_tc_spec_data($product_type, $size);
			//print_r($res);
			if (!empty($res)) {
				echo $res[0]['c1'] . '~' .
					$res[0]['c2'] . '~' .
					$res[0]['mn1'] . '~' .
					$res[0]['mn2'] . '~' .
					$res[0]['si1'] . '~' .
					$res[0]['si2'] . '~' .
					$res[0]['p1'] . '~' .
					$res[0]['p2'] . '~' .
					$res[0]['s1'] . '~' .
					$res[0]['s2'] . '~' .
					$res[0]['dia1'] . '~' .
					$res[0]['dia2'] . '~' .
					$res[0]['uts1'] . '~' .
					$res[0]['uts2'] . '~' .
					$res[0]['tor1'] . '~' .
					$res[0]['tor2'] . '~' .
					$res[0]['ra1'] . '~' .
					$res[0]['ra2'] . '~' .
					$res[0]['zinc1'] . '~' .
					$res[0]['zinc2'] . '~' .
					$res[0]['bend1'] . '~' .
					$res[0]['bend2'] . '~' .
					$res[0]['surface1'] . '~' .
					$res[0]['surface2'] . '~' .
					$res[0]['remarks1'] . '~' .
					$res[0]['remarks2'] . '~' .
					$res[0]['size'];
			}

		}

	} //function close


	//add /edit new TC
	public function tc_add()
	{

		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_tc_data_with_id($id);
			$result['res3'] = $this->Qcmodel->get_tc_spec_data_with_tc_id($id);
		} //strlen
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['product_type'] = $this->Base->get_all_product_type();
		$this->load->view('qc/tc/entry', $result);
	} //function close

	//print new TC
	public function tc_print()
	{
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_tc_data_with_id($id);
			$result['res3'] = $this->Qcmodel->get_tc_spec_data_with_tc_id($id);
			$this->load->view('qc/tc/tc_print', $result);
		} //strlen
	} //function close

	//list search
	public function list_tc()
	{
		$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['product_type'] = $this->Base->get_all_product_type();
		if (isset($_REQUEST['search1'])) {
			$where = " ";
			if (!empty($_REQUEST['customer_id'])) {
				$customer_id = $_REQUEST['customer_id'];
				$where .= " and  A.customer_id='$customer_id'   ";
			}
			if (!empty($_REQUEST['invoice_no'])) {
				$invoice_no = $_REQUEST['invoice_no'];
				$where .= " and  A.invoice_no='$invoice_no'   ";
			}
			if (!empty($_REQUEST['certificate_no'])) {
				$certificate_no = $_REQUEST['certificate_no'];
				$where .= " and  A.certificate_no='$certificate_no'   ";
			}
			if (!empty($_REQUEST['product_type'])) {
				$product_type = $_REQUEST['product_type'];
				$where .= " and  A.product_type='$product_type'   ";
			}
			if (!empty($_REQUEST['product_name'])) {
				$product_name = $_REQUEST['product_name'];
				$where .= " and  A.product_name like '%$product_name%'   ";
			}
			if (!empty($_REQUEST['size'])) {
				$size = number_format((float) $_REQUEST['size'], 3);
				$where .= " and  A.size='$size'   ";
			}
			if (!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= "  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where .= "  GROUP BY A.tc_id ORDER by A.entry_date,C.name ";

			$result['res2'] = $this->Qcmodel->get_all_tc_with_search($where);
			//print_r($result['res2']);
			$this->load->view('qc/tc/show_table', $result);
		} else {
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			$where = " and A.entry_date between '$search_date1' and '$search_date2' GROUP BY A.tc_id  ORDER by A.entry_date,C.name  ";
			$result['res2'] = $this->Qcmodel->get_all_tc_with_search($where);
			$this->load->view('qc/tc/show', $result);
		} //search
	} //function close


	//save new tc_save
	public function tc_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');

		if (isset($_REQUEST['tc_id'])) {
			$tc_id = $_REQUEST['tc_id'];
		} else {
			$tc_id = '';
		}
		if (isset($_REQUEST['customer_id'])) {
			$customer_id = $_REQUEST['customer_id'];
		} else {
			$customer_id = '';
		}
		if (isset($_REQUEST['entry_date'])) {
			$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);
		} else {
			$entry_date = date('Y-m-d');
		}
		if (isset($_REQUEST['invoice_no'])) {
			$invoice_no = $_REQUEST['invoice_no'];
		} else {
			$invoice_no = '';
		}
		if (isset($_REQUEST['certificate_no'])) {
			$certificate_no = $_REQUEST['certificate_no'];
		} else {
			$certificate_no = '';
		}
		if (isset($_REQUEST['no_coil'])) {
			$no_coil = $_REQUEST['no_coil'];
		} else {
			$no_coil = '';
		}
		if (isset($_REQUEST['size'])) {
			$size = number_format((float) $_REQUEST['size'], 3);
		} else {
			$size = '';
		}
		if (isset($_REQUEST['weight'])) {
			$weight = $_REQUEST['weight'];
		} else {
			$weight = '';
		}
		if (isset($_REQUEST['product_type'])) {
			$product_type = $_REQUEST['product_type'];
		} else {
			$product_type = '';
		}
		if (isset($_REQUEST['product_name'])) {
			$product_name = $_REQUEST['product_name'];
		} else {
			$product_name = '';
		}
		if (isset($_REQUEST['invoice_date'])) {
			$invoice_date = $this->Base->change_date_ymd($_REQUEST['invoice_date']);
		} else {
			$entry_date = date('Y-m-d');
		}

		if (isset($_REQUEST['c_min'])) {
			$c_min = number_format((float) $_REQUEST['c_min'], 3);
		} else {
			$c_min = '';
		}
		if (isset($_REQUEST['mn_min'])) {
			$mn_min = number_format((float) $_REQUEST['mn_min'], 3);
		} else {
			$mn_min = '';
		}
		if (isset($_REQUEST['si_min'])) {
			$si_min = number_format((float) $_REQUEST['si_min'], 3);
		} else {
			$si_min = '';
		}
		if (isset($_REQUEST['p_min'])) {
			$p_min = number_format((float) $_REQUEST['p_min'], 3);
		} else {
			$p_min = '';
		}
		if (isset($_REQUEST['s_min'])) {
			$s_min = number_format((float) $_REQUEST['s_min'], 3);
		} else {
			$s_min = '';
		}
		if (isset($_REQUEST['heatno_1'])) {
			$heatno_1 = $_REQUEST['heatno_1'];
		} else {
			$heatno_1 = '';
		}



		if (isset($_REQUEST['c_max'])) {
			$c_max = number_format((float) $_REQUEST['c_max'], 3);
		} else {
			$c_max = '';
		}
		if (isset($_REQUEST['mn_max'])) {
			$mn_max = number_format((float) $_REQUEST['mn_max'], 3);
		} else {
			$mn_max = '';
		}
		if (isset($_REQUEST['si_max'])) {
			$si_max = number_format((float) $_REQUEST['si_max'], 3);
		} else {
			$si_max = '';
		}
		if (isset($_REQUEST['p_max'])) {
			$p_max = number_format((float) $_REQUEST['p_max'], 3);
		} else {
			$p_max = '';
		}
		if (isset($_REQUEST['s_max'])) {
			$s_max = number_format((float) $_REQUEST['s_max'], 3);
		} else {
			$s_max = '';
		}
		if (isset($_REQUEST['heatno_2'])) {
			$heatno_2 = $_REQUEST['heatno_2'];
		} else {
			$heatno_2 = '';
		}

		if (isset($_REQUEST['c_obs'])) {
			$c_obs = number_format((float) $_REQUEST['c_obs'], 3);
		} else {
			$c_obs = '';
		}
		if (isset($_REQUEST['mn_obs'])) {
			$mn_obs = number_format((float) $_REQUEST['mn_obs'], 3);
		} else {
			$mn_obs = '';
		}
		if (isset($_REQUEST['si_obs'])) {
			$si_obs = number_format((float) $_REQUEST['si_obs'], 3);
		} else {
			$si_obs = '';
		}
		if (isset($_REQUEST['p_obs'])) {
			$p_obs = number_format((float) $_REQUEST['p_obs'], 3);
		} else {
			$p_obs = '';
		}
		if (isset($_REQUEST['s_obs'])) {
			$s_obs = number_format((float) $_REQUEST['s_obs'], 3);
		} else {
			$s_obs = '';
		}
		if (isset($_REQUEST['heatno_3'])) {
			$heatno_3 = $_REQUEST['heatno_3'];
		} else {
			$heatno_3 = '';
		}


		// //------------------row
		if (isset($_REQUEST['coilno'])) {
			$coilno = explode('~', $_REQUEST['coilno']);
			$no_of_row = count($coilno);
		} else {
			$coilno = '';
			$no_of_row = 0;
		}
		if (isset($_REQUEST['diameter'])) {
			$diameter = explode('~', $_REQUEST['diameter']);
		} else {
			$diameter = '';
		}
		if (isset($_REQUEST['uts'])) {
			$uts = explode('~', $_REQUEST['uts']);
		} else {
			$uts = '';
		}
		if (isset($_REQUEST['torsiontest'])) {
			$torsiontest = explode('~', $_REQUEST['torsiontest']);
		} else {
			$torsiontest = '';
		}
		if (isset($_REQUEST['raper'])) {
			$raper = explode('~', $_REQUEST['raper']);
		} else {
			$raper = '';
		}
		if (isset($_REQUEST['zinc'])) {
			$zinc = explode('~', $_REQUEST['zinc']);
		} else {
			$zinc = '';
		}
		if (isset($_REQUEST['bend'])) {
			$bend = explode('~', $_REQUEST['bend']);
		} else {
			$bend = '';
		}
		if (isset($_REQUEST['surface'])) {
			$surface = explode('~', $_REQUEST['surface']);
		} else {
			$surface = '';
		}
		if (isset($_REQUEST['remarks'])) {
			$remarks = explode('~', $_REQUEST['remarks']);
		} else {
			$remarks = '';
		}




		//delete
		$where2 = array('tc_id' => $tc_id);
		$this->Mymodel->deletedata('qc_tc_spec', $where2);

		//save into qc spac
		$where = " product_type='$product_type' and size='$size' ";
		$res_chk = $this->Mymodel->select_where('qc_chemical_mech_properties', $where);
		if (isset($res_chk) and count($res_chk) > 0) {
			$cm_id = $res_chk[0]['cm_id'];
		}
		if (isset($cm_id)) {
			// no entry
			$qc_spec_id = 0;
		} else {
			//product not found so new entry
			$data = array(
				'product_type' => "$product_type",
				'size' => "$size",
				'c1' => "$c_min",
				'c2' => "$c_max",
				'mn1' => "$mn_min",
				'mn2' => "$mn_max",
				'si1' => "$si_min",
				'si2' => "$product_type",
				'p1' => "$p_min",
				'p2' => "$p_max",
				's1' => "$s_min",
				's2' => "$s_max",
			);
			$qc_spec_id = $this->Mymodel->insertdata_withid('qc_chemical_mech_properties', $data);
		} //qc spec



		//----------------------------------------------------------------------insert
		if (empty($_REQUEST['tc_id']) and !empty($_REQUEST['customer_id'])) {
			$where = " customer_id='$customer_id' and entry_date='$entry_date' and invoice_no='$invoice_no' and certificate_no='$certificate_no' ";
			$res_chk = $this->Mymodel->select_where('qc_tc', $where);
			if (isset($res_chk) and count($res_chk) > 0) {
				$id2 = $res_chk[0]['tc_id'];
			}
			if (isset($id2)) {
				echo "$invoice_no with $certificate_no on $entry_date with same customer are Already Available";
			} else {
				$data = array(
					'customer_id' => "$customer_id",
					'entry_date' => "$entry_date",
					'invoice_no' => "$invoice_no",
					'certificate_no' => "$certificate_no",
					'no_coil' => "$no_coil",
					'size' => "$size",
					'weight' => "$weight",
					'product_type' => "$product_type",
					'product_name' => "$product_name",
					'invoice_date' => "$invoice_date",

					'c_min' => "$c_min",
					'mn_min' => "$mn_min",
					'si_min' => "$si_min",
					'p_min' => "$p_min",
					's_min' => "$s_min",
					'heatno_1' => "$heatno_1",

					'c_max' => "$c_max",
					'mn_max' => "$mn_max",
					'si_max' => "$si_max",
					'p_max' => "$p_max",
					's_max' => "$s_max",
					'heatno_2' => "$heatno_2",

					'c_obs' => "$c_obs",
					'mn_obs' => "$mn_obs",
					'si_obs' => "$si_obs",
					'p_obs' => "$p_obs",
					's_obs' => "$s_obs",
					'heatno_3' => "$heatno_3",

					'save_by' => "$user_email",
					'save_date' => "$today",

				);
				$qc_tc_id = $this->Mymodel->insertdata_withid('qc_tc', $data);
				//insert
				$i = 0;
				if (!empty($coilno)) {
					foreach ($coilno as $c) {

						if (!empty($coilno[$i])) {
							if (!empty($diameter[$i])) {
								$diameter2 = number_format((float) $diameter[$i], 3);
							} else {
								$diameter2 = "";
							}
							if (!empty($uts[$i])) {
								$uts2 = number_format((float) $uts[$i], 2);
							} else {
								$uts2 = "";
							}

							$data2 = array(
								'tc_id' => "$qc_tc_id",
								'coilno' => "$coilno[$i]",
								'diameter' => "$diameter2",
								'uts' => "$uts2",
								'torsiontest' => "$torsiontest[$i]",
								'raper' => "$raper[$i]",
								'zinc' => "$zinc[$i]",
								'bend' => "$bend[$i]",
								'surface' => "$surface[$i]",
								'remarks' => "$remarks[$i]",
							);
							$this->Mymodel->insertdata('qc_tc_spec', $data2);



							//---------------------------------update entry into qc spec
							if ($qc_spec_id > 0) {
								if ($coilno[$i] == 'Min') {
									$data4 = array(
										'dia1' => "$diameter2",
										'uts1' => "$uts2",
										'tor1' => "$torsiontest[$i]",
										'ra1' => "$raper[$i]",
										'zinc1' => "$zinc[$i]",
										'bend1' => "$bend[$i]",
										'surface1' => "$surface[$i]",
										'remarks1' => "$remarks[$i]",
									);
									$where4 = array('cm_id ' => "$qc_spec_id");
									$this->Mymodel->update('qc_chemical_mech_properties', $data4, $where4);
								} else if ($coilno[$i] == 'Max') {
									$data4 = array(
										'dia2' => "$diameter2",
										'uts2' => "$uts2",
										'tor2' => "$torsiontest[$i]",
										'ra2' => "$raper[$i]",
										'zinc2' => "$zinc[$i]",
										'bend2' => "$bend[$i]",
										'surface2' => "$surface[$i]",
										'remarks2' => "$remarks[$i]",
									);
									$where4 = array('cm_id ' => "$qc_spec_id");
									$this->Mymodel->update('qc_chemical_mech_properties', $data4, $where4);
								}
							} //if($qc_spec_id > 0){
							//-----------------end----------------update entry into qc spec
						} //!empty

						$i++;
					} //foeach
				}

				echo "Save";
			}

		} //insert




		//------------------------------------------------------------------update
		elseif (!empty($_REQUEST['tc_id']) and !empty($_REQUEST['customer_id'])) {

			$where = " customer_id='$customer_id' and entry_date='$entry_date' and invoice_no='$invoice_no' and certificate_no='$certificate_no' ";
			$res_chk = $this->Mymodel->select_where('qc_tc', $where);
			if (isset($res_chk) and count($res_chk) > 0) {
				$id2 = $res_chk[0]['tc_id'];
			}
			if (isset($id2) and $tc_id != $id2) {
				echo "$invoice_no with $certificate_no on $entry_date with same customer are Already Available";
			} else {
				$data = array(
					'customer_id' => "$customer_id",
					'entry_date' => "$entry_date",
					'invoice_no' => "$invoice_no",
					'certificate_no' => "$certificate_no",
					'no_coil' => "$no_coil",
					'size' => "$size",
					'weight' => "$weight",
					'product_type' => "$product_type",
					'product_name' => "$product_name",
					'invoice_date' => "$invoice_date",

					'c_min' => "$c_min",
					'mn_min' => "$mn_min",
					'si_min' => "$si_min",
					'p_min' => "$p_min",
					's_min' => "$s_min",
					'heatno_1' => "$heatno_1",

					'c_max' => "$c_max",
					'mn_max' => "$mn_max",
					'si_max' => "$si_max",
					'p_max' => "$p_max",
					's_max' => "$s_max",
					'heatno_2' => "$heatno_2",

					'c_obs' => "$c_obs",
					'mn_obs' => "$mn_obs",
					'si_obs' => "$si_obs",
					'p_obs' => "$p_obs",
					's_obs' => "$s_obs",
					'heatno_3' => "$heatno_3",

					'update_by' => "$user_email",
					'update_date' => "$today",

				);
				$where = array('tc_id' => "$tc_id");
				$this->Mymodel->update('qc_tc', $data, $where);

				//insert
				$qc_tc_id = $tc_id;
				$i = 0;
				if (!empty($coilno)) {
					foreach ($coilno as $c) {

						if (!empty($coilno[$i])) {
							if (!empty($diameter[$i])) {
								$diameter2 = number_format((float) $diameter[$i], 3);
							} else {
								$diameter2 = "";
							}
							if (!empty($uts[$i])) {
								$uts2 = number_format((float) $uts[$i], 2);
							} else {
								$uts2 = "";
							}

							$data2 = array(
								'tc_id' => "$qc_tc_id",
								'coilno' => "$coilno[$i]",
								'diameter' => "$diameter2",
								'uts' => "$uts2",
								'torsiontest' => "$torsiontest[$i]",
								'raper' => "$raper[$i]",
								'zinc' => "$zinc[$i]",
								'bend' => "$bend[$i]",
								'surface' => "$surface[$i]",
								'remarks' => "$remarks[$i]",
							);
							$this->Mymodel->insertdata('qc_tc_spec', $data2);

							//---------------------------------update entry into qc spec
							if ($qc_spec_id > 0) {
								if ($coilno[$i] == 'Min') {
									$data4 = array(
										'dia1' => "$diameter2",
										'uts1' => "$uts2",
										'tor1' => "$torsiontest[$i]",
										'ra1' => "$raper[$i]",
										'zinc1' => "$zinc[$i]",
										'bend1' => "$bend[$i]",
										'surface1' => "$surface[$i]",
										'remarks1' => "$remarks[$i]",
									);
									$where4 = array('cm_id ' => "$qc_spec_id");
									$this->Mymodel->update('qc_chemical_mech_properties', $data4, $where4);
								} else if ($coilno[$i] == 'Max') {
									$data4 = array(
										'dia2' => "$diameter2",
										'uts2' => "$uts2",
										'tor2' => "$torsiontest[$i]",
										'ra2' => "$raper[$i]",
										'zinc2' => "$zinc[$i]",
										'bend2' => "$bend[$i]",
										'surface2' => "$surface[$i]",
										'remarks2' => "$remarks[$i]",
									);
									$where4 = array('cm_id ' => "$qc_spec_id");
									$this->Mymodel->update('qc_chemical_mech_properties', $data4, $where4);
								}
							} //if($qc_spec_id > 0){
							//-----------------end----------------update entry into qc spec
						} //!empty

						$i++;
					} //foeach
				} //if

				echo "Update";
			} //not repeat
		} else {
			//exit
			echo "Not Save. Try Again. No Data Found.";
		} //exit

	} //function close






	//add /edit new pickling
	public function pickling_test_add()
	{
		
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_pickling_test_data_with_id($id);
		} //strlen
		else{
			$result['res2'] =  "";
		}
		$this->load->view('qc/pickling/entry', $result);
	} //function close


	//list search
	public function list_pickling_test()
	{
		if (isset($_REQUEST['search1'])) {
			$where = " ";
			if (!empty($_REQUEST['shift'])) {$shift = $_REQUEST['shift'];$where .= " and  A.shift='$shift'   ";}
			if (!empty($_REQUEST['show_type'])) {$show_type = $_REQUEST['show_type'];}else{$show_type =1;}
			
			
			if (!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= "  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where .= "  ORDER by A.entry_date,shift ";

			$result['res2'] = $this->Qcmodel->get_pickling_test_with_search($where);
			//print_r($result['res2']);
			if($show_type == 1){$this->load->view('qc/pickling/show_table', $result);}else{$this->load->view('qc/pickling/show_table2', $result);}
			
		} else {
			$search_date1 = date('Y-m-d');
			$search_date2 = date('Y-m-d');
			$where = " and A.entry_date between '$search_date1' and '$search_date2'   ORDER by A.entry_date,shift  ";
			$result['res2'] = $this->Qcmodel->get_pickling_test_with_search($where);
			$this->load->view('qc/pickling/show', $result);
		} //search
	} //function close



	
	
	//save pickling_test_save
	public function pickling_test_save()
	{
		$today = date("Y-m-d H:i:s");
		$login_username = $this->session->userdata('login_emp_id');

		if (isset($_REQUEST['id'])) {$id = $_REQUEST['id'];} else {$id = '';}
		if (isset($_REQUEST['entry_date'])) {$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);} else {$entry_date = date('Y-m-d');}
		if (isset($_REQUEST['shift'])) {$shift = $_REQUEST['shift'];} else {$shift = '';}

		if (isset($_REQUEST['qc_person'])) {$qc_person = $_REQUEST['qc_person'];} else {$qc_person = '';}
		if (isset($_REQUEST['tank1_connc'])) {$tank1_connc = $_REQUEST['tank1_connc'];} else {$tank1_connc = '';}
		if (isset($_REQUEST['tank1_fe'])) {$tank1_fe = $_REQUEST['tank1_fe'];} else {$tank1_fe = '';}

		if (isset($_REQUEST['tank2_connc'])) {$tank2_connc = $_REQUEST['tank2_connc'];} else {$tank2_connc = '';}
		if (isset($_REQUEST['tank2_fe'])) {$tank2_fe = $_REQUEST['tank2_fe'];} else {$tank2_fe = '';}
		if (isset($_REQUEST['tank3_connc'])) {$tank3_connc = $_REQUEST['tank3_connc'];} else {$tank3_connc = '';}
		if (isset($_REQUEST['tank3_fe'])) {$tank3_fe = $_REQUEST['tank3_fe'];} else {$tank3_fe = '';}
		if (isset($_REQUEST['gl_tank1_connc'])) {$gl_tank1_connc = $_REQUEST['gl_tank1_connc'];} else {$gl_tank1_connc = '';}
		if (isset($_REQUEST['gl_tank1_fe'])) {$gl_tank1_fe = $_REQUEST['gl_tank1_fe'];} else {$gl_tank1_fe = '';}

		if (isset($_REQUEST['gl_tank2_connc'])) {$gl_tank2_connc = $_REQUEST['gl_tank2_connc'];} else {$gl_tank2_connc = '';}
		if (isset($_REQUEST['gl_tank2_fe'])) {$gl_tank2_fe = $_REQUEST['gl_tank2_fe'];} else {$gl_tank2_fe = '';}
		if (isset($_REQUEST['flux_gravity'])) {$flux_gravity = $_REQUEST['flux_gravity'];} else {$flux_gravity = '';}

		if (isset($_REQUEST['flux_temp'])) {$flux_temp = $_REQUEST['flux_temp'];} else {$flux_temp = '';}
		if (isset($_REQUEST['water_ph'])) {$water_ph = $_REQUEST['water_ph'];} else {$water_ph = '';}
		if (isset($_REQUEST['phos_connc'])) {$phos_connc = $_REQUEST['phos_connc'];} else {$phos_connc = '';}
		if (isset($_REQUEST['phos_fe'])) {$phos_fe = $_REQUEST['phos_fe'];} else {$phos_fe = '';}
		if (isset($_REQUEST['phos_fa'])) {$phos_fa = $_REQUEST['phos_fa'];} else {$phos_fa = '';}
		if (isset($_REQUEST['phos_acc'])) {$phos_acc = $_REQUEST['phos_acc'];} else {$phos_acc = '';}

		if (isset($_REQUEST['phos_cl'])) {$phos_cl = $_REQUEST['phos_cl'];} else {$phos_cl = '';}
		if (isset($_REQUEST['phos_temp'])) {$phos_temp = $_REQUEST['phos_temp'];} else {$phos_temp = '';}
		if (isset($_REQUEST['borex_conc'])) {$borex_conc = $_REQUEST['borex_conc'];} else {$borex_conc = '';}
		if (isset($_REQUEST['borex_temp'])) {$borex_temp = $_REQUEST['borex_temp'];} else {$borex_temp = '';}
		

		//----------------------------------------------------------------------insert
		if (empty($_REQUEST['id']) and !empty($_REQUEST['entry_date']) and !empty($_REQUEST['shift']) and !empty($_REQUEST['qc_person'])) {
			
				$data = array(
					'entry_date' => "$entry_date",
					'shift' => "$shift",
					
					'qc_person' => "$qc_person",
					'tank1_connc' => "$tank1_connc",
					'tank1_fe' => "$tank1_fe",

					'tank2_connc' => "$tank2_connc",
					'tank2_fe' => "$tank2_fe",
					'tank3_connc' => "$tank3_connc",

					'tank3_fe' => "$tank3_fe",
					'gl_tank1_connc' => "$gl_tank1_connc",
					'gl_tank1_fe' => "$gl_tank1_fe",

					'gl_tank2_connc' => "$gl_tank2_connc",
					'gl_tank2_fe' => "$gl_tank2_fe",
					'flux_gravity' => "$flux_gravity",

					'flux_temp' => "$flux_temp",
					'water_ph' => "$water_ph",
					'phos_connc' => "$phos_connc",

					'phos_fe' => "$phos_fe",
					'phos_fa' => "$phos_fa",
					'phos_acc' => "$phos_acc",
					
					'phos_cl' => "$phos_cl",
					'phos_temp' => "$phos_temp",
					'borex_conc' => "$borex_conc",
					'borex_temp' => "$borex_temp",

					'save_by' => "$login_username",
					'save_date' => "$today",

				);
				$qc_spec1_id = $this->Mymodel->insertdata_withid('qc_pickling_test', $data);
				echo "Save";
			

		} //insert




		//------------------------------------------------------------------update
		elseif (!empty($_REQUEST['id']) and !empty($_REQUEST['entry_date']) and !empty($_REQUEST['shift']) and !empty($_REQUEST['qc_person'])) {
				$data = array(
					'entry_date' => "$entry_date",
					'shift' => "$shift",
					
					'qc_person' => "$qc_person",
					'tank1_connc' => "$tank1_connc",
					'tank1_fe' => "$tank1_fe",

					'tank2_connc' => "$tank2_connc",
					'tank2_fe' => "$tank2_fe",
					'tank3_connc' => "$tank3_connc",

					'tank3_fe' => "$tank3_fe",
					'gl_tank1_connc' => "$gl_tank1_connc",
					'gl_tank1_fe' => "$gl_tank1_fe",

					'gl_tank2_connc' => "$gl_tank2_connc",
					'gl_tank2_fe' => "$gl_tank2_fe",
					'flux_gravity' => "$flux_gravity",

					'flux_temp' => "$flux_temp",
					'water_ph' => "$water_ph",
					'phos_connc' => "$phos_connc",

					'phos_fe' => "$phos_fe",
					'phos_fa' => "$phos_fa",
					'phos_acc' => "$phos_acc",
					
					'phos_cl' => "$phos_cl",
					'phos_temp' => "$phos_temp",
					'borex_conc' => "$borex_conc",
					'borex_temp' => "$borex_temp",

					'update_by' => "$login_username",
					'update_date' => "$today",

				);
				$where = array('id' => "$id");
				$this->Mymodel->update('qc_pickling_test', $data, $where);
				echo "Update";
			
		} else {
			//exit
			echo "Not Save. Try Again. No Data Found.";
		} //exit

	} //function close









	//Qc incoming materail test
	public function add_incoming_qc_test()
	{
		$result['supplier'] = $this->Suppliermodel->get_all_active_supplier();
		if (strlen($this->uri->segment(3)) > 0) {
			$invoice_deatils_id = $this->uri->segment(3);
			//$result['res2'] = $this->Pomodel->get_po_invoice_details_with_id($id);
			$result['res3'] = $this->Pomodel->get_po_invoice_product_details_with_podetails_id($invoice_deatils_id);
			$result['res4'] = $this->Pomodel->get_po_invoice_qc_row_test_with_invoice_id($invoice_deatils_id);
			$result['res5'] = $this->Pomodel->get_po_invoice_qc_row_test_coils_with_invoice_id($invoice_deatils_id);
			$result['heat'] = $this->Pomodel->get_po_invoice_qc_row_heat_with_invoice_id($invoice_deatils_id);
		} //strlen
		//$result['customer'] = $this->Customermodel->get_all_active_customer();
		$result['grade'] = $this->Base->get_all_grade();
		$result['product_type'] = $this->Base->get_all_product_type();
		$this->load->view('qc/in_row_test/entry', $result);
	} //function close


	//save new incoming materail test save
	public function in_row_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');

		if (isset($_REQUEST['invoice_deatils_id'])) {$invoice_deatils_id = $_REQUEST['invoice_deatils_id'];} else {$invoice_deatils_id = '';}
		if (isset($_REQUEST['entry_date'])) {$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);} else {$entry_date = date('Y-m-d');}
		if (isset($_REQUEST['product_grade'])) {$product_grade = $_REQUEST['product_grade'];} else {$product_grade = '';}

		if (isset($_REQUEST['product_type'])) {$product_type = $_REQUEST['product_type'];} else {$product_type = '';}
		
		if (isset($_REQUEST['finish_size'])) {$finish_size = $_REQUEST['finish_size'];} else {$finish_size = '';}
		if (isset($_REQUEST['total_coils'])) {$total_coils = $_REQUEST['total_coils'];} else {$total_coils = '';}

		if (isset($_REQUEST['min_bl'])) {$min_bl = $_REQUEST['min_bl'];} else {$min_bl = '';}
		if (isset($_REQUEST['max_bl'])) {$max_bl = $_REQUEST['max_bl'];} else {$max_bl = '';}
		
		$finish_size2 = number_format((float) $finish_size, 3);


		/*
		if (isset($_REQUEST['c_val'])) {$c_val = $_REQUEST['c_val'];} else {$c_val = '';}
		if (isset($_REQUEST['mn_val'])) {$mn_val = $_REQUEST['mn_val'];} else {$mn_val = '';}
		if (isset($_REQUEST['p_val'])) {$p_val = $_REQUEST['p_val'];} else {$p_val = '';}
		if (isset($_REQUEST['s_val'])) {$s_val = $_REQUEST['s_val'];} else {$s_val = '';}
		if (isset($_REQUEST['si_val'])) {$si_val = $_REQUEST['si_val'];} else {$si_val = '';}
		if (isset($_REQUEST['total_al'])) {$total_al = $_REQUEST['total_al'];} else {$total_al = '';}
		if (isset($_REQUEST['cr_val'])) {$cr_val = $_REQUEST['cr_val'];} else {$cr_val = '';}
		if (isset($_REQUEST['co_val'])) {$co_val = $_REQUEST['co_val'];} else {$co_val = '';}
		if (isset($_REQUEST['ni_val'])) {$ni_val = $_REQUEST['ni_val'];} else {$ni_val = '';}
		if (isset($_REQUEST['mo_val'])) {$mo_val = $_REQUEST['mo_val'];} else {$mo_val = '';}
		if (isset($_REQUEST['ceq_val'])) {$ceq_val = $_REQUEST['ceq_val'];} else {$ceq_val = '';}
		if (isset($_REQUEST['n2_val'])) {$n2_val = $_REQUEST['n2_val'];} else {$n2_val = '';}
		if (isset($_REQUEST['is_grade'])) {$is_grade = $_REQUEST['is_grade'];} else {$is_grade = '';}
		if (isset($_REQUEST['equivalent'])) {$equivalent = $_REQUEST['equivalent'];} else {$equivalent = '';}
		*/

		//row
		//------------------row
		if (isset($_REQUEST['qcheatId'])) {$qcheatId = explode('~', $_REQUEST['qcheatId']);} else {$qcheatId = '';}
		if (isset($_REQUEST['heatnolist'])) {$heatnolist = explode('~', $_REQUEST['heatnolist']);$no_of_row2 = count($heatnolist);} else {$heatnolist = '';$no_of_row2 = 0;}
		if (isset($_REQUEST['cval'])) {$cval = explode('~', $_REQUEST['cval']);} else {$cval = '';}
		if (isset($_REQUEST['mnval'])) {$mnval = explode('~', $_REQUEST['mnval']);} else {$mnval = '';}
		if (isset($_REQUEST['pval'])) {$pval = explode('~', $_REQUEST['pval']);} else {$pval = '';}
		if (isset($_REQUEST['sval'])) {$sval = explode('~', $_REQUEST['sval']);} else {$sval = '';}
		if (isset($_REQUEST['sival'])) {$sival = explode('~', $_REQUEST['sival']);} else {$sival = '';}
		if (isset($_REQUEST['totalal'])) {$totalal = explode('~', $_REQUEST['totalal']);} else {$totalal = '';}
		if (isset($_REQUEST['crval'])) {$crval = explode('~', $_REQUEST['crval']);} else {$crval = '';}
		if (isset($_REQUEST['coval'])) {$coval = explode('~', $_REQUEST['coval']);} else {$coval = '';}
		if (isset($_REQUEST['nival'])) {$nival = explode('~', $_REQUEST['nival']);} else {$nival = '';}
		if (isset($_REQUEST['moval'])) {$moval = explode('~', $_REQUEST['moval']);} else {$moval = '';}
		if (isset($_REQUEST['ceqval'])) {$ceqval = explode('~', $_REQUEST['ceqval']);} else {$ceqval = '';}
		if (isset($_REQUEST['n2val'])) {$n2val = explode('~', $_REQUEST['n2val']);} else {$n2val = '';}
		if (isset($_REQUEST['isgrade'])) {$isgrade = explode('~', $_REQUEST['isgrade']);} else {$isgrade = '';}
		if (isset($_REQUEST['equivalent'])) {$equivalent = explode('~', $_REQUEST['equivalent']);} else {$equivalent = '';}

		if (isset($_REQUEST['ysval'])) {$ysval = explode('~', $_REQUEST['ysval']);} else {$ysval = '';}
		if (isset($_REQUEST['utsval'])) {$utsval = explode('~', $_REQUEST['utsval']);} else {$utsval = '';}
		if (isset($_REQUEST['elval'])) {$elval = explode('~', $_REQUEST['elval']);} else {$elval = '';}
		if (isset($_REQUEST['raval'])) {$raval = explode('~', $_REQUEST['raval']);} else {$raval = '';}



		
		//row
		//------------------row
		if (isset($_REQUEST['coilno'])) {$coilno = explode('~', $_REQUEST['coilno']);$no_of_row = count($coilno);} else {$coilno = '';$no_of_row = 0;}
		if (isset($_REQUEST['heatno'])) {$heatno = explode('~', $_REQUEST['heatno']);} else {$heatno = '';}
		if (isset($_REQUEST['qcTestId'])) {$qcTestId = explode('~', $_REQUEST['qcTestId']);} else {$qcTestId = '';}
		if (isset($_REQUEST['finishsize'])) {$finishsize = explode('~', $_REQUEST['finishsize']);} else {$finishsize = '';}
		if (isset($_REQUEST['breakingload'])) {$breakingload = explode('~', $_REQUEST['breakingload']);} else {$breakingload = '';}
		if (isset($_REQUEST['uts'])) {$uts = explode('~', $_REQUEST['uts']);} else {$uts = '';}
		if (isset($_REQUEST['torsiontest'])) {$torsiontest = explode('~', $_REQUEST['torsiontest']);} else {$torsiontest = '';}
		if (isset($_REQUEST['bendtest'])) {$bendtest = explode('~', $_REQUEST['bendtest']);} else {$bendtest = '';}
		if (isset($_REQUEST['raper'])) {$raper = explode('~', $_REQUEST['raper']);} else {$raper = '';}
		if (isset($_REQUEST['rdarea'])) {$rdarea = explode('~', $_REQUEST['rdarea']);} else {$rdarea = '';}
		if (isset($_REQUEST['remarks'])) {$remarks = explode('~', $_REQUEST['remarks']);} else {$remarks = '';}

		
		
		//------------------------------------------------------------------update
		if (!empty($_REQUEST['invoice_deatils_id']) ) {
			
				$data = array(
					'invoice_deatils_id' => "$invoice_deatils_id",
					'qc_row_test_date' => "$entry_date",
					'product_grade' => "$product_grade",
					'product_type' => "$product_type",
					
					'finish_size' => "$finish_size2",
					'total_coils' => "$total_coils",
					'min_bl' => "$min_bl",
					'max_bl' => "$max_bl",
					
					'update_by' => "$user_email",
					'update_date' => "$today",
				);
				
				$where = " invoice_deatils_id='$invoice_deatils_id'  ";
				$res_chk = $this->Mymodel->select_where('product_invoice_row_qc_test', $where);
				if (isset($res_chk) and count($res_chk) > 0) {
					//update
					$where = array('invoice_deatils_id' => "$invoice_deatils_id");
					$this->Mymodel->update('product_invoice_row_qc_test', $data, $where);
				}else{
					//new entry
					$this->Mymodel->insertdata('product_invoice_row_qc_test', $data);
				}
				


				//insert ------------------------------------------------------------------------------heatno details  
				$i = 0;
				foreach ($heatnolist as $c) {
					if (!empty($heatnolist[$i])) {
						$newHeatNoid = strtoupper($heatnolist[$i]);
						$data3 = array(
							'invoice_deatils_id' => "$invoice_deatils_id",
							'heatno' => "$newHeatNoid",
							'product_grade' => "$product_grade",
							'product_type' => "$product_type",
							'finish_size' => "$finish_size2",
							'c_val' => "$cval[$i]",
							'mn_val' => "$mnval[$i]",
							'p_val' => "$pval[$i]",
							's_val' => "$sval[$i]",
							'si_val' => "$sival[$i]",
							'total_al' => "$totalal[$i]",
							'cr_val' => "$crval[$i]",
							'co_val' => "$coval[$i]",
							'ni_val' => "$nival[$i]",
							'mo_val' => "$moval[$i]",
							'ceq_val' => "$ceqval[$i]",
							'n2_val' => "$n2val[$i]",
							'is_grade' => "$isgrade[$i]",
							'equivalent' => "$equivalent[$i]",
							'ys_val' => "$ysval[$i]",
							'uts_val' => "$utsval[$i]",
							'el_val' => "$elval[$i]",
							'ra_val' => "$raval[$i]",
						);

						if ($qcheatId[$i] > 0) {
							//update
							$where3 = array('row_qc_heat_id' => "$qcheatId[$i]");
							$this->Mymodel->update('product_invoice_row_heatdeatils', $data3, $where3);
						}else{
							//new
							$this->Mymodel->insertdata('product_invoice_row_heatdeatils', $data3);
						}//if ($qcTestId[$i] > 0) {

						/*
						$where = " invoice_deatils_id='$invoice_deatils_id' and heatno='$newHeatNoid' and product_grade='$product_grade' and product_type='$product_type' and finish_size= '$finish_size2'  ";
						$res_chk = $this->Mymodel->select_where('product_invoice_row_heatdeatils', $where);
						if (isset($res_chk) and count($res_chk) > 0) {
							//update
							$where3 = array(
												'invoice_deatils_id' => "$invoice_deatils_id",
												'heatno' => "$newHeatNoid",
												'product_grade' => "$product_grade",
												'product_type' => "$product_type",
												'finish_size' => "$finish_size",
											);
							$this->Mymodel->update('product_invoice_row_heatdeatils', $data3, $where3);
						}else{
							//new entry
							$this->Mymodel->insertdata('product_invoice_row_heatdeatils', $data3);
						}
						*/
						
					}//if ($heatnolist[$i] > 0) {
					$i++;
				} //foeach
				

				//insert -------------------------------------------------------------------------------------coil wise test 
				$i = 0;
				foreach ($coilno as $c) {
					if ($breakingload[$i] > 0) {
						
						$bl_category = $this->Base->get_breakingload_category($min_bl,$max_bl,$breakingload[$i]);//getting stage of bl
						$bl_color = $this->Base->get_breakingload_color($bl_category[6]);
						$uts2 = $this->Base->get_uts_from_breakingload_size($breakingload[$i], $finish_size2);
						$newHeatNoid2 = strtoupper($heatno[$i]);
						$data2 = array(
							'invoice_deatils_id' => "$invoice_deatils_id",
							'heat_no' => "$newHeatNoid2",
							'coil_no' => "$c",
							'finish_size' => "$finish_size2",
							'breaking_load' => "$breakingload[$i]",
							'uts' => "$uts2",
							'torsion_test' => "$torsiontest[$i]",
							'bend_test' => "$bendtest[$i]",
							'ra_per' => "$raper[$i]",
							'rdarea' => "$rdarea[$i]",
							'remarks' => "$remarks[$i]",
							'bl_category' => "$bl_category[6]",
							'bl_color' => "$bl_color",
							'coil_issue' => "0",
						);

						if ($qcTestId[$i] > 0) {
							//update
							$where2 = array('coil_test_d' => "$qcTestId[$i]");
							$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data2, $where2);
						}else{
							//new
							$this->Mymodel->insertdata('product_invoice_row_qc_test_coilswise', $data2);
						}//if ($qcTestId[$i] > 0) {
						
					}//if ($breakingload[$i] > 0) {
					$i++;
				} //foeach


				echo "Update";
			
		} else {
			//exit
			echo "Not Save. Try Again. No Data Found.";
		} //exit

	} //function close



	//add /edit new pickling
	public function pickling_production_entry()
	{
		$result['size'] = $this->Pomodel->get_all_not_issue_colino_groupby_size('ALL');//ALL means all, 0=not issue, 1=issued
		$result['heat'] = $this->Pomodel->get_all_not_issue_colino_groupby_heat('ALL');//ALL means all, 0=not issue, 1=issued
		$result['grade'] = $this->Pomodel->get_all_not_issue_colino_groupby_grade('ALL');//ALL means all, 0=not issue, 1=issued
		
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_pickling_test_data_with_id($id);
		} //strlen
		else{
			$result['res2'] =  "";
		}
		$this->load->view('qc/pickling/production/entry', $result);
	} //function close


	//add /edit new pickling 2
	public function pickling_production_entry2()
	{
		$result['size'] = $this->Pomodel->get_all_not_issue_colino_groupby_size('ALL');//ALL means all, 0=not issue, 1=issued
		$result['heat'] = $this->Pomodel->get_all_not_issue_colino_groupby_heat('ALL');//ALL means all, 0=not issue, 1=issued
		$result['grade'] = $this->Pomodel->get_all_not_issue_colino_groupby_grade('ALL');//ALL means all, 0=not issue, 1=issued
		
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_pickle_rod_data_with_id($id);
		} //strlen
		else{
			$result['res2'] =  array();
		}
		$this->load->view('qc/pickling/production/entry2', $result);
	} //function close
	//list search
	public function pickling_production_list()
	{
		$result['grade'] = $this->Base->get_all_grade();
		if (isset($_REQUEST['search1'])) {
			$where = " ";
			if (!empty($_REQUEST['actual_size'])) {
				$actual_size = $_REQUEST['actual_size'];
				$actual_size = number_format((float) $actual_size, 3);
				$where .= " and  P.finish_size='$actual_size'   ";
			}
			if (!empty($_REQUEST['product_grade'])) {$product_grade = $_REQUEST['product_grade'];$where .= " and  B.product_grade='$product_grade'   ";}
			
			if (!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= "  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where .= " ORDER by A.entry_date,L.name,P.coil_no  ";

			$result['res2'] = $this->Qcmodel->get_all_pickling_production_with_search($where);
			$this->load->view('qc/pickling/production//show_table', $result);
		} else {
			$search_date1 = date('Y-m-d');
			$search_date2 = date('Y-m-d');
			$where = " and A.entry_date between '$search_date1' and '$search_date2'  ORDER by A.entry_date,L.name,P.coil_no  ";
			$result['res2'] = $this->Qcmodel->get_all_pickling_production_with_search($where);
			$this->load->view('qc/pickling/production//show', $result);
		} //search
	} //function close



	//get road data
	public function fun_get_rod_search()
	{
		if (isset($_REQUEST['search1']) && !empty($_REQUEST['size']) && !empty($_REQUEST['grade']) ) {
			
			$where = " ";
			if (!empty($_REQUEST['size'])) {$size = $_REQUEST['size'];$where .= " and  A.finish_size='$size'   ";}
			if (!empty($_REQUEST['grade'])) {$grade = $_REQUEST['grade'];$where .= " and  B.product_grade ='$grade'   ";}
			if (!empty($_REQUEST['heat']) && $_REQUEST['heat'] != "ALL") {$heat = $_REQUEST['heat'];$where .= " and  A.heat_no ='$heat'   ";}
			if (!empty($_REQUEST['blcategory'])  && $_REQUEST['blcategory'] != "ALL") {$blcategory = $_REQUEST['blcategory'];$where .= " and  A.bl_category ='$blcategory'   ";}
			
			if (!empty($_REQUEST['rodStatus'])) {
				$coil_issue = $_REQUEST['rodStatus'];
				if($coil_issue == 'zero'){ $where .= " and  A.coil_issue <1   ";  }
				elseif($coil_issue == 'one'){ $where .= " and  A.coil_issue = 1   ";  }
				else{  }
			}
			
			$where .= " ORDER BY A.coil_no,A.heat_no  ";
			//echo "<br><br><br>";
			$result = $this->Pomodel->get_all_not_issue_colino_search($where);
			if(!empty($result)){
				//print_r($result);
				?>
					<table border="1" width="100%">
						<tr>
							<th>Sno</th>
							<th>Choose Pickile Coil's</th>
							<th>Coil No</th>
							<th>Heat No</th>
							<th>Size</th>
							<th>BL Category</th>
							<th>Issue ?</th>
							<th>Issue Date</th>
							<th>Used in WD</th>
						</tr>
						<?php 
							$i=1;
							foreach($result as $r){
								if(isset($r['issue_date']) && $r['issue_date'] != '0000-00-00'){$issue_date=$this->Base->change_date_dmy($r['issue_date']);}else{$issue_date='';}
								?>
									<tr style="color:<?php if($r['coil_issue'] == 1){echo 'red';}?>; background-color:<?php if($r['coil_used'] == 1){echo 'pink';}?>" >
										<td><?php echo $i;?></td>
										<td> <input type="checkbox" <?php if($r['coil_issue'] == 1){echo "checked";}?>  name='coilId' value="<?php echo $r['coil_test_d'];?>"> </td>
										<td><?php echo $r['coil_no'];?></td>
										<td><?php echo $r['heat_no'];?></td>
										<td><?php echo $r['finish_size'];?></td>
										<td><?php echo $r['bl_category'];?></td>
										<td><?php if($r['coil_issue'] == 1){echo "Coil issued";}else{echo "Not issue ";}?></td>
										<td><?php echo $issue_date;?></td>
										<td style="color:black; ">
											<input type="checkbox" <?php if($r['coil_used'] == 1){echo "checked";}?>  name='coilUsedId' value="<?php echo $r['coil_test_d'];?>">
											<?php if($r['coil_used'] == 1){echo "Used";}?>
										</td>
									</tr>
								<?php
								$i++;
							}
						?>
					</table>
				<?php
			}//if(!empty($result)){
			else{
				echo "No data Found in this filter";
				exit;
			}
		} else {
			echo "Filter are required";
			exit;
		} //search
	} //function close


	//get road data
	public function fun_get_rod_search2()
	{
		?><option value="" >Select</option><?php
		if (isset($_REQUEST['search1']) && !empty($_REQUEST['size']) && !empty($_REQUEST['grade']) ) {
			
			$where = " ";
			if (!empty($_REQUEST['size'])) {$size = $_REQUEST['size'];$where .= " and  A.finish_size='$size'   ";}
			if (!empty($_REQUEST['grade'])) {$grade = $_REQUEST['grade'];$where .= " and  B.product_grade ='$grade'   ";}
			if (!empty($_REQUEST['heat']) && $_REQUEST['heat'] != "ALL") {$heat = $_REQUEST['heat'];$where .= " and  A.heat_no ='$heat'   ";}
			if (!empty($_REQUEST['blcategory'])  && $_REQUEST['blcategory'] != "ALL") {$blcategory = $_REQUEST['blcategory'];$where .= " and  A.bl_category ='$blcategory'   ";}
			
			if (!empty($_REQUEST['rodStatus'])) {
				$coil_issue = $_REQUEST['rodStatus'];
				if($coil_issue == 'zero'){ $where .= " and  A.coil_issue <1   ";  }
				elseif($coil_issue == 'one'){ $where .= " and  A.coil_issue = 1   ";  }
				else{  }
			}
			
			$where .= " ORDER BY A.coil_no,A.heat_no  ";
			//echo "<br><br><br>";
			$result = $this->Pomodel->get_all_not_issue_colino_search($where);
			if(!empty($result)){
				//print_r($result);
				
				foreach($result as $h)
				{
					?>
						<option value="<?php echo $h['coil_test_d'];?>" ><?php echo $h['coil_no'];?></option>
					<?php
				}
			}//if(!empty($result)){
			else{
				echo "No data Found in this filter";
				exit;
			}
		} else {
			echo "Filter are required";
			exit;
		} //search
	} //function close


	//get road data from plan //only use in plan page
	public function fun_get_rod_for_plan()
	{
		if (isset($_REQUEST['search1']) && !empty($_REQUEST['size']) && !empty($_REQUEST['grade']) ) {
			
			$where = " ";
			if (!empty($_REQUEST['size'])) {$size = $_REQUEST['size'];$where .= " and  A.finish_size='$size'   ";}
			if (!empty($_REQUEST['grade'])) {$grade = $_REQUEST['grade'];$where .= " and  B.product_grade ='$grade'   ";}
			
			if (!empty($_REQUEST['rodStatus'])) {
				$coil_issue = $_REQUEST['rodStatus'];
				if($coil_issue == 'zero'){ $where .= " and  A.coil_issue <1   ";  }
				elseif($coil_issue == 'one'){ $where .= " and  A.coil_issue = 1   ";  }
				else{  }
			}
			
			$where .= " ORDER BY A.bl_category ASC ";
			//echo "<br><br><br>";
			$result = $this->Pomodel->get_all_not_issue_colino_search($where);
			if(!empty($result)){
				//print_r($result);
				$this->Pomodel->fun_wire_rod_list($result,'');//'' is checked rod list
			}//if(!empty($result)){
			else{
				echo "No data Found in this filter";
				exit;
			}
		} else {
			echo "Filter are required";
			exit;
		} //search
	} //function close



	
	//get rod data 
	public function getAllWdCoils()
	{
		if (isset($_REQUEST['search1']) && !empty($_REQUEST['productid']) ) {
			
			$where = " ";
			if (!empty($_REQUEST['productid'])) { $productid = $_REQUEST['productid'];$where .= " and  P.product_id='$productid'   ";}
			
			//$product_data =  $this->Productmodel->get_product_data_with_id($productid);
			//if(!empty($product_data)){
				//$size = number_format((float) $product_data[0]['size'], 3);$where.=" and  P.product_id='$size'   ";
				
				//same qyery is in Stock->stocklist;
			if(!empty($_REQUEST['dept'])){$dept=$_REQUEST['dept'];$where.=" and  A.stock_dept='$dept'   ";}
			if(!empty($_REQUEST['dia'])){$dia=$_REQUEST['dia'];$where.=" and  A.dia='$dia'   ";}
			if(!empty($_REQUEST['oil'])){$oil=$_REQUEST['oil'];$where.=" and  A.oil='$oil'   ";}
			if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  A.grade_id='$grade'   ";}
			if(!empty($_REQUEST['unit'])){$unit=$_REQUEST['unit'];$where.=" and  A.unit='$unit'   ";}
			
			
			$where.="  ORDER by P.size ASC ";
			$stock = $this->Storemodel->get_all_stock_coils_weight_with_search($where);
			//print_r($stock);
			if(!empty($stock)){
				?>
					<h4>Stock Details => Coils: <?php if(!empty( $stock[0]['no_of_coils']))echo $stock[0]['no_of_coils']; ?>, Weight: <?php if(!empty( $stock[0]['weight']))echo $stock[0]['weight']; ?></h4>
				<?php
			}//if(!empty($product_data)){
			else {echo "No data Found in Stock";exit;}
			
			//}//if(!empty($product_data)){
			//else {echo "Proper size not found";exit;}
		
		} else {echo "Filter are required";exit;} //search
	} //function close

	//get rod data coil no wise
	public function getAllWdCoilsList()
	{
		/*
		if (isset($_REQUEST['search1']) && !empty($_REQUEST['productid']) ) {
			
			$where = " ";
			$productid = $_REQUEST['productid'];
			$product_data =  $this->Productmodel->get_product_data_with_id($productid);
			
			if(!empty($product_data)){
				$size = number_format((float) $product_data[0]['size'], 3);$where.=" and  B.finish_size='$size'   ";
				if(!empty($_REQUEST['dia'])){$dia=$_REQUEST['dia'];$where.=" and  B.coil_dia='$dia'   ";}
				//if(!empty($_REQUEST['grade'])){$grade=$_REQUEST['grade'];$where.=" and  B.product_grade='$grade'   ";}
				
				$where .= " and issue_to_despatch < 1 ORDER by B.entry_date,B.dept,B.mc_no,A.coil_no ";
				$coilList = $this->Qcmodel->get_all_test1_with_search($where);
				
				//print_r($coilList);
				if(!empty($coilList)){
					//print table
					$this->Qcmodel->getAllWdCoilsList_print_table($coilList);
				}//if(!empty($product_data)){
				else {echo "No data Found in Qc coil Test";exit;}
			
			}//if(!empty($product_data)){
			else {echo "Proper size not found";exit;}
		
		} else {echo "Filter are required";exit;} //search
		*/
	} //function close



	
	//save new incoming materail Pickling test
	public function pickling_coil_test_save()
	{
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');

		if (isset($_REQUEST['entry_date'])) {$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);} else {$entry_date = date('Y-m-d');}
		if (isset($_REQUEST['allcheckBox'])) {$allcheckBox = $_REQUEST['allcheckBox'];} else {$allcheckBox = '';}
		if (isset($_REQUEST['checkedBox'])) {$checkedBox = $_REQUEST['checkedBox'];} else {$checkedBox = '';}
		if (isset($_REQUEST['usedcheckedBox'])) {$usedcheckedBox = $_REQUEST['usedcheckedBox'];} else {$usedcheckedBox = '';}

		
		
		//------------------------------------------------------------------update
		if (!empty($_REQUEST['search1']) ) {
			
			//unckeck all 
			$allcheckBox_str = implode(",", $allcheckBox);
			//$data = array('coil_issue' => "0",'issue_date' => "0000-00-00",'coil_used' => "0",);
			$data = array('coil_issue' => "0",'coil_used' => "0",);
			$where = " coil_test_d  in ($allcheckBox_str) ";
			$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);

			//issue all selected coil
			
			if(!empty($checkedBox)){
				$checkedBox_str2 = implode(",", $checkedBox);
				//$data = array('coil_issue' => "1",'issue_date' => "$entry_date");
				$data = array('coil_issue' => "1");
				$where = " coil_test_d  in ($checkedBox_str2) ";
				$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);
			}
			


			//used all selected coil
			
			if(!empty($usedcheckedBox)){
				$usedcheckedBox_str2 = implode(",", $usedcheckedBox);
				$data = array('coil_used' => "1");
				$where = " coil_test_d  in ($usedcheckedBox_str2) ";
				$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);
			}
			
			

			echo "Save";
			
		} else {
			//exit
			echo "Not Save. Try Again. No Data Found.";
		} //exit

	} //function close




	public function pickling_coil_test_save2()
	{
		$today          = date("Y-m-d H:i:s");
		$login_username = $this->session->userdata('login_emp_id');
		$id             = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
		$old_coil_test_d = isset($_REQUEST['old_coil_test_d']) ? $_REQUEST['old_coil_test_d'] : '';
		$lotno             = isset($_REQUEST['lotno']) ? $_REQUEST['lotno'] : '';
		

		if(isset($_REQUEST['entry_date'])) {$entry_date = $this->Base->change_date_ymd_hisa($_REQUEST['entry_date']);} else {$entry_date = date('Y-m-d');}
		if(isset($_REQUEST['heater_on'])) {$heater_on = $this->Base->change_date_ymd_hisa($_REQUEST['heater_on']);} else {$heater_on = '';}
		
		if(isset($_REQUEST['washing_time1'])) {$washing_time1 = $this->Base->change_date_ymd_hisa($_REQUEST['washing_time1']);} else {$washing_time1 = '';}
		if(isset($_REQUEST['hcl_in'])) {$hcl_in = $this->Base->change_date_ymd_hisa($_REQUEST['hcl_in']);} else {$hcl_in = '';}
		if(isset($_REQUEST['hcl_out'])) {$hcl_out = $this->Base->change_date_ymd_hisa($_REQUEST['hcl_out']);} else {$hcl_out = '';}

		if(isset($_REQUEST['washing_time2'])) {$washing_time2 = $this->Base->change_date_ymd_hisa($_REQUEST['washing_time2']);} else {$washing_time2 = '';}
		if(isset($_REQUEST['phos_in'])) {$phos_in = $this->Base->change_date_ymd_hisa($_REQUEST['phos_in']);} else {$phos_in = '';}
		if(isset($_REQUEST['phos_out'])) {$phos_out = $this->Base->change_date_ymd_hisa($_REQUEST['phos_out']);} else {$phos_out = '';}
		if(isset($_REQUEST['borax_in'])) {$borax_in = $this->Base->change_date_ymd_hisa($_REQUEST['borax_in']);} else {$borax_in = '';}
		if(isset($_REQUEST['borax_out'])) {$borax_out = $this->Base->change_date_ymd_hisa($_REQUEST['borax_out']);} else {$borax_out = '';}
		if(isset($_REQUEST['heater_off'])) {$heater_off = $this->Base->change_date_ymd_hisa($_REQUEST['heater_off']);} else {$heater_off = '';}
		
		if(!empty($washing_time2) and !empty($phos_in)){
			$washing2_total_time = $this->Base->get_minute_diff_bw_two_dates($washing_time2,$phos_in)-1;
		}else{
			$washing2_total_time = 0;
		}
		
		if (empty($_REQUEST['rod_id']) && empty($_REQUEST['other_details'])) {
			echo "Please select Rod ID or enter other details.";
			exit;
		}

		$new_rod_id = $_REQUEST['rod_id'] ?? '';

		// CASE: Existing rod issued previously
		if (!empty($old_coil_test_d)) {
			if (empty($new_rod_id)) {
				// No new rod selected, but old exists and no other details
				if (empty($_REQUEST['other_details'])) {
					echo "Please select Rod ID or enter other details.";
					exit;
				}
			}

			if (!empty($new_rod_id) && $old_coil_test_d != $new_rod_id) {
				//echo "Rod changed.";
				//old rod unissue
				/*
				$data = array('coil_issue' => "0",'coil_used' => "0",);
				$where = " coil_test_d  in ($old_coil_test_d) ";
				$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);
				*/
				
				//new rod issue
				$data = array('coil_issue' => "1",'issue_date' => "$entry_date");
				$where = " coil_test_d  ='$new_rod_id' ";
				$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);
			} else {
				// echo $old_coil_test_d;
				// echo "Same coil. So no entry.";
				// echo $new_rod_id;
			}
		}
		// CASE: First time issuing a rod
		elseif (empty($old_coil_test_d) && !empty($new_rod_id)) {
			//echo "1st time issue";
			$data = array('coil_issue' => "1",'issue_date' => "$entry_date");
			$where = " coil_test_d  ='$new_rod_id' ";
			$this->Mymodel->update('product_invoice_row_qc_test_coilswise', $data, $where);
		}


		

		// Collect all POST data
		$data = array(
			'entry_date'             => $entry_date ?? null,
			'coil_test_d'           => $_REQUEST['rod_id'] ?? null,
			'lotno'           		=> $lotno ,
			'other_details'          => $_REQUEST['other_details'] ?? null,
			'rank'          		=> $_REQUEST['rank'] ?? null,
			'heater_on'              => $heater_on ?? null,
			'washing_time1'          => $washing_time1 ?? null,
			'hcl_in'                 => $hcl_in ?? null,
			'hcl_out'                => $hcl_out ?? null,
			'hcl_total_time'         => $_REQUEST['hcl_total_time'] ?? null,
			'washing_time2'          => $washing_time2 ?? null,
			'washing2_total_time'    => $washing2_total_time ?? null,
			'phos_in'                => $phos_in ?? null,
			'phos_out'               => $phos_out ?? null,
			'phos_total_time'        => $_REQUEST['phos_total_time'] ?? null,
			'phos_in_temp'           => $_REQUEST['phos_in_temp'] ?? null,
			'phos_out_temp'          => $_REQUEST['phos_out_temp'] ?? null,
			'phos_temp_diff'         => $_REQUEST['phos_temp_diff'] ?? null,
			'borax_in'               => $borax_in ?? null,
			'borax_out'              => $borax_out ?? null,
			'borax_total_time'       => $_REQUEST['borax_total_time'] ?? null,
			'borax_in_temp'          => $_REQUEST['borax_in_temp'] ?? null,
			'borax_out_temp'         => $_REQUEST['borax_out_temp'] ?? null,
			'borax_temp_diff'        => $_REQUEST['borax_temp_diff'] ?? null,
			'wash_to_borex_out_time' => $_REQUEST['wash_to_borex_out_time'] ?? null,
			'sup_id'                 => $_REQUEST['sup_id'] ?? null,
			'op_id'                  => $_REQUEST['op_id'] ?? null,
			'hel1_id'                => $_REQUEST['hel1_id'] ?? null,
			'hel2_id'                => $_REQUEST['hel2_id'] ?? null,
			'heater_off'             => $heater_off ?? null, 
			'remarks'                => $_REQUEST['remarks'] ?? null,
		);

		//----------------------------------------------------------------------insert
		if (empty($id)) {
			$data['save_by']   = $login_username;
			$data['save_date'] = $today;

			$qc_spec1_id = $this->Mymodel->insertdata_withid('pickling_production', $data);
			echo "Save";
		}
		//----------------------------------------------------------------------update
		elseif (!empty($id)) {
			$data['update_by']   = $login_username;
			$data['update_date'] = $today;

			$where = array('id' => $id);
			$this->Mymodel->update('pickling_production', $data, $where);
			echo "Update";
		} else {
			echo "Not Save. Try Again. No Data Found.";
		}
	} //function close




	


	//track rod
	public function track_finish_rod_form()
	{
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$type = $this->uri->segment(4);
			$result['qc_test1_id'] = $id;
			$result['type'] = $type;
		}else{
			$result['qc_test1_id'] = 0;
			$result['type'] = '';
		}

		$this->load->view('qc/track', $result);
	} //function close


	//track rod
	public function get_track_from_finish_to_base_rod()
	{
		
		if (!empty($_REQUEST['search1']) ) {

			if (!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2']) and !empty($_REQUEST['fsize'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$fsize = $_REQUEST['fsize'];
				$type = $_REQUEST['type'];
				$link = $_REQUEST['link'];
				

				
				if($type == "Simi"){
					
					$simi_base_rod = $this->Qcmodel->get_wet_mini_prod_lotno_from_size($fsize, $search_date1, $search_date2);
					
					if($link =="Yes"){
						// Step 1: Group by lotno
							$grouped = [];
							foreach ($simi_base_rod as $row) {
								$grouped[$row['lotno']][] = $row;
							}

							// Step 2: Render
							foreach ($grouped as $lotno => $records) {
								$lotname = $this->Base->get_all_lotno_with_id($lotno);
								if(!empty($lotname)){
									echo "<h5>Lotno: <span style='color:red'>".$lotname[0]['name']."</span></h5>";
									echo $this->Qcmodel->finish_coil_list($records);
									//print_r($records);
									
									$baseCoillist = $this->Qcmodel->get_baseCoilId_from_lotno($lotno,$records[0]['actual_size']);
									//print_r($baseCoillist);
									
									echo "<h5 style='margin-top:100px'>Simi Base Coil List</h5>";
									$this->Qcmodel->get_baseCoilID_from_finishid_table_data($baseCoillist);
									
									// Extract unique baseCoilId values
									$baseCoilIds = array_unique(array_column($baseCoillist, 'baseCoilId'));
									echo "<h5 style='margin-top:100px'>Wire Rod List</h5>";
									$this->Qcmodel->get_baseCoilID_from_finishid_html_table($baseCoilIds);
								}
							}//foreach
					}else{
						//print_r($simi_base_rod);
						echo $this->Qcmodel->finish_coil_list($simi_base_rod);
						$baseCoillist = $this->Qcmodel->get_baseCoilId_from_finishSize($simi_base_rod[0]['base_size'], $search_date1, $search_date2);
						//print_r($baseCoillist);
						echo "<h5 style='margin-top:100px'>Simi Base Coil List</h5>";
						$this->Qcmodel->get_baseCoilID_from_finishid_table_data($baseCoillist);
						// Extract unique size values
						$unique_Size = array_unique(array_column($baseCoillist, 'base_size'));
						
						$rodList = $this->Pomodel->get_all_heatno_colino_from_rodSize($unique_Size,$search_date1, $search_date2);
						//print_r($rodList);
						$baseCoilIds = array_unique(array_column($rodList, 'coil_test_d'));
						echo "<h5 style='margin-top:100px'>Wire Rod List</h5>";
						$this->Qcmodel->get_baseCoilID_from_finishid_html_table($baseCoilIds);
					}//if($link =="Yes"){
					
				}else{

					if($link =="Yes"){
							$baseCoil = $this->Qcmodel->get_baseCoilId_from_size($fsize,$search_date1,$search_date2);
							$this->Qcmodel->get_baseCoilID_from_finishid_table_data($baseCoil);

							// Extract unique baseCoilId values
							$baseCoilIds = array_unique(array_column($baseCoil, 'baseCoilId'));
					}else{
							$baseCoil = $this->Qcmodel->get_baseCoilId_from_size_wihout_rod($fsize,$search_date1,$search_date2);
							$this->Qcmodel->get_baseCoilID_from_finishid_table_data($baseCoil);
							
							
							// Extract unique size values
							$unique_Size = array_unique(array_column($baseCoil, 'base_size'));
							$rodList = $this->Pomodel->get_all_heatno_colino_from_rodSize($unique_Size,$search_date1, $search_date2);
							$baseCoilIds = array_unique(array_column($rodList, 'coil_test_d'));
							
					}
					echo "<h5 style='margin-top:100px'>Wire Rod List</h5>";
					$this->Qcmodel->get_baseCoilID_from_finishid_html_table($baseCoilIds);
					
				}//else
				

				
				
			}//!empty
			else{
				echo "Not Save. Try Again. No Data Found.";
			}

		} else {
			//exit
			echo "Not Save. Try Again. No Data Found.";
		} //exit
		
	} //function close




	//furnace
	public function furnace_add()
	{
		$result['grade'] = $this->Base->get_all_grade();
		if (strlen($this->uri->segment(3)) > 0) {
			$id = $this->uri->segment(3);
			$result['res2'] = $this->Qcmodel->get_furnace_data_with_id($id);
		} //strlen
		$this->load->view('qc/furnace/entry', $result);
	} //function close

	//list search
	public function furnace_list()
	{
		$result['grade'] = $this->Base->get_all_grade();
		if (isset($_REQUEST['search1'])) {
			$where = " ";
			if (!empty($_REQUEST['actual_size'])) {
				$actual_size = $_REQUEST['actual_size'];
				$actual_size = number_format((float) $actual_size, 3);
				$where .= " and  A.actual_size='$actual_size'   ";
			}
			if (!empty($_REQUEST['product_grade'])) {$product_grade = $_REQUEST['product_grade'];$where .= " and  A.product_grade='$product_grade'   ";}
			
			if (!empty($_REQUEST['search_date1']) and !empty($_REQUEST['search_date2'])) {
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= "  and A.entry_date between '$search_date1' and '$search_date2'  ";
			}
			$where .= " ORDER by A.entry_date,A.lotno,A.new_coil_no ";

			$result['res2'] = $this->Qcmodel->get_all_furnace_with_search($where);
			$this->load->view('qc/furnace/show_table', $result);
		} else {
			$search_date1 = date('Y-m-d');
			$search_date2 = date('Y-m-d');
			$where = " and A.entry_date between '$search_date1' and '$search_date2'  ORDER by A.entry_date,A.lotno,A.new_coil_no  ";
			$result['res2'] = $this->Qcmodel->get_all_furnace_with_search($where);
			$this->load->view('qc/furnace/show', $result);
		} //search
	} //function close

	//save new product
	public function furnace_save()
	{
		$today = date("Y-m-d H:i:s");
		$login_username = $this->session->userdata('login_emp_id');

		if (isset($_REQUEST['entry_date'])) {$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);}
		if (isset($_REQUEST['actual_size'])) {$actual_size = $_REQUEST['actual_size'];} else {$actual_size = '';}
		if (isset($_REQUEST['product_grade'])) {$product_grade = $_REQUEST['product_grade'];} else {$product_grade = '';}
		if (isset($_REQUEST['lotno'])) {$lotno = $_REQUEST['lotno'];} else {$lotno = '';}
		
		if(empty($_REQUEST['actual_size']) and empty($_REQUEST['product_grade']) and empty($_REQUEST['entry_date'])){
			echo "No data to save";exit;
		}

		$actual_size = number_format((float) $actual_size, 3);
		
		// Detail arrays (make sure your inputs are named as arrays in the form: name="newCoilNo[]", etc.)
		$rowID   = (array) $this->input->post('rowID');
		$newCoilNo   = (array) $this->input->post('newCoilNo');
		$lotNo       = (array) $this->input->post('lotNo');
		$baseSize    = (array) $this->input->post('baseSize');
		$finishSize  = (array) $this->input->post('finishSize');
		$breakLoad   = (array) $this->input->post('BreaklingLoad'); // keep your original key if that's what comes from JS
		$uts         = (array) $this->input->post('uts');
		$zinc        = (array) $this->input->post('zinc');
		$raPer       = (array) $this->input->post('raPer');
		$tempInC     = (array) $this->input->post('tempInC');
		$speed       = (array) $this->input->post('speed');
		$remarks     = (array) $this->input->post('remarks');
		
		$rows = count($newCoilNo);

		for ($i = 0; $i < $rows; $i++) {
			if ($newCoilNo[$i] >0){
					if( $baseSize[$i] > 0){$baseSize = number_format((float) $baseSize[$i], 3);}else{$baseSize ='';}
					if( $finishSize[$i] > 0){$finishSize = number_format((float) $finishSize[$i], 3);}else{$finishSize ='';}
					//insert
					$data = array(
						'entry_date' => "$entry_date",
						'actual_size' => "$actual_size",
						'product_grade' => "$product_grade",
						'lotno' => "$lotno",
						'new_coil_no' => "$newCoilNo[$i]",
						'base_size' => "$baseSize",
						'finish_size' => "$finishSize",
						'bl' => "$breakLoad[$i]",
						'uts' => "$uts[$i]",
						'zinc' => "$zinc[$i]",
						'ra' => "$raPer[$i]",
						'temp' => "$tempInC[$i]",
						'speed' => "$speed[$i]",
						'remarks' => "$remarks[$i]",
						'update_by' => "$login_username",
						'update_date' => "$today",
					);
					$where = array('id ' => $rowID[$i]);
					$this->Mymodel->update('furnace_production', $data, $where);
					
					if($rowID[$i] > 0) 
					{
						//update
						$where = array('id ' => $rowID[$i]);
						$this->Mymodel->update('furnace_production', $data, $where);
					}else{
						//new
						$this->Mymodel->insertdata('furnace_production', $data);
					}//if ($qcTestId[$i] > 0) {
			}//if
		}//for
		echo "Save";

	} //function close
































} //close class