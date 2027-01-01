<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Store extends CI_Controller {

	function __construct() 
	{
        parent::__construct();
		$this->load->model('Base');
		
		$user_email=$this->session->userdata('login_username');
		if(empty($user_email)){redirect('Welcome/');}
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
			foreach($out as $c)
			{
				$l_qty = round(floatval($c['qty'] ?? 0), 2);
				$l_pkg = round(floatval($c['pkg'] ?? 0), 2);
				$l_grd = intval($c['product_grade_id'] ?? 0);
				?>
					<option value="<?php echo htmlspecialchars($c['lotno']);?>" data-qty="<?php echo $l_qty;?>" data-pkg="<?php echo $l_pkg;?>" data-grade="<?php echo $l_grd;?>">
						<?php echo htmlspecialchars($c['lotno'] . (!empty($c['sname']) ? ' ' . $c['sname'] : '') . ' (Qty : ' . number_format($l_qty, 2) . ' Kg | Pkg : ' . $l_pkg . ')');?>
					</option>
				<?php
			}//foreach
		}//product id
	}//function close



	//-------get total qty form product id,grade,lotno
	function get_total_qty_with_product_id_grade_lotno()
	{
  		if(isset($_REQUEST['product_id']))
		{
			$product_id = intval($_REQUEST['product_id']);
			$lotno_val = isset($_REQUEST['lotno_val']) ? trim((string)$_REQUEST['lotno_val']) : '';
			
			// Build query dynamically based on parameters
			$this->db->select('SUM(recive_stock_level) as qty, SUM(COALESCE(pkg, 0)) as pkg');
			$this->db->where('product_id', $product_id);
			if ($lotno_val !== '') {
				$this->db->where('lotno', $lotno_val);
			}
			$res = $this->db->get('product_stock')->row_array();
			
			if(!empty($res) && $res['qty'] !== null){
				$qty = number_format(round(floatval($res['qty']), 2), 2, '.', '');
				$pkg = round(floatval($res['pkg']), 2);
			}else{
				$qty = '0.00'; $pkg = 0;
			}
			echo $qty." (P: $pkg)";
		}//product id
	}//function close

	// AJAX: Fetch active Heat / Lot No. options (with qty & pkg) + UOM unit_id for a Store Product
	public function get_product_lotno_options_json()
	{
		header('Content-Type: application/json');
		$pid = intval($this->input->get_post('product_id'));
		if ($pid <= 0) {
			echo json_encode(array('lots' => array(), 'default_lot' => '', 'unit_id' => 0, 'total_qty' => 0, 'total_pkg' => 0));
			return;
		}

		// Resolve unit_id: prefer latest purchase invoice entry unitname_id, fallback to product.unit_id
		$unit_id = 0;
		if ($this->db->table_exists('product_invoice_entry_details')) {
			$inv_u = $this->db->query("
				SELECT unitname_id FROM product_invoice_entry_details
				WHERE product_id = ? AND COALESCE(unitname_id, 0) > 0
				ORDER BY details_id DESC LIMIT 1
			", array($pid))->row_array();
			if (!empty($inv_u['unitname_id'])) $unit_id = intval($inv_u['unitname_id']);
		}
		if ($unit_id <= 0 && $this->db->table_exists('product')) {
			$pu = $this->db->select('unit_id')->from('product')->where('product_id', $pid)->get()->row_array();
			if (!empty($pu['unit_id'])) $unit_id = intval($pu['unit_id']);
		}

		$tot_row = $this->db->select('SUM(recive_stock_level) AS qty, SUM(COALESCE(pkg, 0)) AS pkg')
			->from('product_stock')->where('product_id', $pid)->get()->row_array();
		$total_qty = !empty($tot_row['qty']) ? round(floatval($tot_row['qty']), 2) : 0;
		$total_pkg = !empty($tot_row['pkg']) ? round(floatval($tot_row['pkg']), 2) : 0;

		$rows = $this->Storemodel->get_all_lotno_list_with_product_id($pid);
		// Map tested RM Wire UTS (kgf/mm2) by lotno if Incoming RM QC exists
		$uts_by_lot = array();
		if ($this->db->table_exists('qc_rm_inspection') && $this->db->table_exists('qc_rm_inspection_coils')) {
			$urows = $this->db->query("
				SELECT COALESCE(NULLIF(TRIM(D.lotno),''), TRIM(Q.heat_no)) AS lot_key,
				       AVG(CASE WHEN C.uts_kgf_mm2 > 0 THEN C.uts_kgf_mm2 END) AS avg_uts
				FROM qc_rm_inspection Q
				LEFT JOIN product_invoice_entry_details D ON D.details_id = Q.invoice_details_id
				LEFT JOIN qc_rm_inspection_coils C ON C.rm_qc_id = Q.id AND LOWER(COALESCE(C.qc_decision,'pass')) != 'reject'
				WHERE Q.product_id = ? AND Q.status = 'Active'
				GROUP BY Q.id
			", array($pid))->result_array();
			foreach ($urows as $ur) {
				$lk = strtolower(trim((string)($ur['lot_key'] ?? '')));
				if ($lk !== '' && floatval($ur['avg_uts'] ?? 0) > 0) {
					$uts_by_lot[$lk] = round(floatval($ur['avg_uts']), 1);
				}
			}
		}

		$lots = array();
		$seen = array();
		$default_grade_id = 0;
		foreach ($rows as $r) {
			$ln = trim((string)($r['lotno'] ?? ''));
			$lgrd = intval($r['product_grade_id'] ?? 0);
			if ($default_grade_id <= 0 && $lgrd > 0) $default_grade_id = $lgrd;
			if ($ln !== '' && !isset($seen[strtolower($ln)])) {
				$seen[strtolower($ln)] = true;
				$lqty = round(floatval($r['qty'] ?? 0), 2);
				$lpkg = round(floatval($r['pkg'] ?? 0), 2);
				$uts_v = isset($uts_by_lot[strtolower($ln)]) ? $uts_by_lot[strtolower($ln)] : 0;
				$uts_txt = $uts_v > 0 ? (' | UTS ' . $uts_v . ' kgf/mm²') : '';
				$lots[] = array(
					'lotno'    => $ln,
					'qty'      => $lqty,
					'pkg'      => $lpkg,
					'grade_id' => $lgrd,
					'uts_kgf'  => $uts_v,
					'label'    => $ln . ' — ' . number_format($lqty, 2) . ' Kg | ' . $lpkg . ' Coil/Pkg' . $uts_txt . (!empty($r['sname']) ? ' (' . $r['sname'] . ')' : ''),
				);
			}
		}
		// Fallback to recent active Incoming RM QC Heat Nos for this product if legacy product_stock rows had blank lotno
		if (empty($lots) && $this->db->table_exists('qc_rm_inspection')) {
			$qrows = $this->db->query("
				SELECT Q.id, Q.heat_no, Q.rm_qc_no, Q.posted_store_qty, Q.pass_qty,
				       COALESCE(S.name, '') AS sname
				FROM qc_rm_inspection Q
				LEFT JOIN supplier S ON S.id = Q.supplier_id
				WHERE Q.product_id = ? AND Q.status = 'Active' AND Q.overall_status != 'Reject'
				ORDER BY Q.inspection_date DESC, Q.id DESC
				LIMIT 10
			", array($pid))->result_array();
			foreach ($qrows as $qr) {
				$hn = trim((string)($qr['heat_no'] ?? ''));
				if ($hn === '' && $this->db->table_exists('qc_rm_inspection_coils')) {
					$ch = $this->db->query("SELECT TRIM(heat_no) AS heat_no FROM qc_rm_inspection_coils WHERE rm_qc_id = ? AND TRIM(COALESCE(heat_no,'')) != '' LIMIT 1", array(intval($qr['id'])))->row_array();
					if (!empty($ch['heat_no'])) $hn = $ch['heat_no'];
				}
				if ($hn !== '' && !isset($seen[strtolower($hn)])) {
					$seen[strtolower($hn)] = true;
					$q_wt = floatval($qr['posted_store_qty'] ?? 0) ?: floatval($qr['pass_qty'] ?? 0);
					$lots[] = array(
						'lotno' => $hn,
						'qty'   => round($q_wt, 2),
						'pkg'   => 0,
						'label' => $hn . ' — ' . number_format($q_wt, 2) . ' Kg | 0 Coil/Pkg (' . $qr['rm_qc_no'] . ')',
					);
				}
			}
		}
		// 4. Fetch live Floor WIP / FG Stock (from `stock` table shown in Store/stocklist) after consolidating any split rows
		$this->Storemodel->consolidate_duplicate_stock_rows($pid);
		$floor_wip_qty = 0.0;
		$floor_wip_pkg = 0;
		$floor_wip_types = array();
		$floor_fg_qty = 0.0;
		$floor_fg_pkg = 0;
		$floor_fg_types = array();
		$floor_rows = array();
		if ($this->db->table_exists('stock')) {
			$pname_row = $this->db->select('name')->get_where('product', array('product_id' => $pid))->row_array();
			$pname_m = !empty($pname_row['name']) ? trim((string)$pname_row['name']) : '';
			$f_sql = "SELECT stock_dept, COALESCE(NULLIF(TRIM(spool_coil),''), 'Coil') AS spool_coil,
			                 SUM(CAST(weight AS DECIMAL(14,2))) AS wt, SUM(CAST(no_of_coils AS SIGNED)) AS coils,
			                 MAX(TRIM(COALESCE(lot_no,''))) AS lot_no
			          FROM stock
			          WHERE (product_id = ?" . ($pname_m !== '' ? " OR (COALESCE(product_id,0)=0 AND UPPER(TRIM(spec_label))=UPPER(TRIM(?)))" : "") . ")
			            AND (CAST(weight AS DECIMAL(14,2)) > 0 OR CAST(no_of_coils AS SIGNED) > 0)
			          GROUP BY stock_dept, COALESCE(NULLIF(TRIM(spool_coil),''), 'Coil')";
			$f_args = $pname_m !== '' ? array($pid, $pname_m) : array($pid);
			$f_res = $this->db->query($f_sql, $f_args)->result_array();
			foreach ($f_res as $fr) {
				$f_wt = round(floatval($fr['wt'] ?? 0), 2);
				$f_pk = max(0, intval($fr['coils'] ?? 0));
				$f_tp = trim((string)($fr['spool_coil'] ?: 'Coil'));
				$f_dp = strtoupper(trim((string)($fr['stock_dept'] ?: 'WIP')));
				$floor_rows[] = array(
					'dept'       => $f_dp,
					'spool_coil' => $f_tp,
					'qty'        => $f_wt,
					'pkg'        => $f_pk,
					'lot_no'     => (string)($fr['lot_no'] ?? ''),
				);
				if ($f_dp === 'FG') {
					$floor_fg_qty += $f_wt;
					$floor_fg_pkg += $f_pk;
					if (!in_array($f_tp, $floor_fg_types, true)) $floor_fg_types[] = $f_tp;
				} else {
					$floor_wip_qty += $f_wt;
					$floor_wip_pkg += $f_pk;
					if (!in_array($f_tp, $floor_wip_types, true)) $floor_wip_types[] = $f_tp;
				}
			}
		}

		echo json_encode(array(
			'lots'        => $lots,
			'default_lot' => !empty($lots[0]['lotno']) ? $lots[0]['lotno'] : '',
			'grade_id'    => $default_grade_id,
			'unit_id'     => $unit_id,
			'total_qty'   => $total_qty,
			'total_pkg'   => $total_pkg,
			'floor_stock' => array(
				'wip_qty'      => round($floor_wip_qty, 2),
				'wip_pkg'      => $floor_wip_pkg,
				'wip_types'    => $floor_wip_types,
				'default_type' => !empty($floor_wip_types[0]) ? $floor_wip_types[0] : 'Coil',
				'fg_qty'       => round($floor_fg_qty, 2),
				'fg_pkg'       => $floor_fg_pkg,
				'fg_types'     => $floor_fg_types,
				'rows'         => $floor_rows,
			),
		));
	}







	


	//store->list_stock 
	public function list_stock()
	{
		$result['cat2'] = $this->Base->get_all_category();
		$result['products'] = $this->db->select('product_id, name')->from('product')->where('status', 'Active')->order_by('name', 'ASC')->get()->result_array();

		$where = "";
		$having = "";

		if(isset($_REQUEST['search1']))
		{
			if(!empty($_REQUEST['product_type'])){
				$pt_raw = trim($_REQUEST['product_type']);
				$pt = $this->db->escape_str($pt_raw);
				if (strtoupper($pt_raw) === 'RM') {
					$where .= " and P.product_type IN ('RM','Raw Material') ";
				} elseif (strtoupper($pt_raw) === 'FG') {
					$where .= " and P.product_type IN ('FG','Finished Goods') ";
				} elseif (strtolower($pt_raw) === 'other') {
					$where .= " and (P.product_type = 'Other' OR P.product_type = '' OR P.product_type IS NULL) ";
				} else {
					$where .= " and P.product_type = '$pt' ";
				}
			}
			if(!empty($_REQUEST['cat'])){
				$cat = $this->db->escape_str(trim($_REQUEST['cat']));
				$where .= " and P.category_id = '$cat' ";
			}
			if(!empty($_REQUEST['product_id'])){
				$product_id = (int)$_REQUEST['product_id'];
				$where .= " and A.product_id = $product_id ";
			} elseif(!empty($_REQUEST['search_text'])){
				$txt = $this->db->escape_like_str(trim($_REQUEST['search_text']));
				$where .= " and (P.name LIKE '%$txt%' OR P.details LIKE '%$txt%' OR P.hsn_code LIKE '%$txt%' OR P.brand LIKE '%$txt%') ";
			}

			$stock_status = isset($_REQUEST['stock_status']) ? trim($_REQUEST['stock_status']) : '';
			if ($stock_status === 'in_stock') {
				$having = " HAVING total_qty > 0 ";
			} elseif ($stock_status === 'out_of_stock') {
				$having = " HAVING total_qty <= 0 ";
			} elseif ($stock_status === 'low_stock') {
				$having = " HAVING total_qty > 0 AND total_qty <= P.reorder ";
			} elseif ($stock_status === 'overstock') {
				$having = " HAVING P.max_level > 0 AND total_qty > P.max_level ";
			} elseif ($stock_status === 'pending_po') {
				$having = " HAVING pending_po_qty > 0 ";
			}

			$sql_tail = $where . " GROUP BY A.product_id " . $having . " ORDER BY C.name ASC, P.name ASC, P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($sql_tail);
			$pids = array();
			foreach ($result['res2'] as $row) { $pids[] = $row['product_id']; }
			$result['history_map'] = $this->Storemodel->get_store_stock_history_map($pids);
			$result['lot_map'] = $this->Storemodel->get_store_lot_breakdown_map($pids);
			$result['rm_qc_map'] = $this->Storemodel->get_rm_qc_stock_reconciliation_map($pids);
			$this->load->view('store/show_table',$result);
		}
		else
		{
			$sql_tail = " GROUP BY A.product_id ORDER BY C.name ASC, P.name ASC, P.size ASC ";
			$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search($sql_tail);
			$pids = array();
			foreach ($result['res2'] as $row) { $pids[] = $row['product_id']; }
			$result['history_map'] = $this->Storemodel->get_store_stock_history_map($pids);
			$result['lot_map'] = $this->Storemodel->get_store_lot_breakdown_map($pids);
			$result['rm_qc_map'] = $this->Storemodel->get_rm_qc_stock_reconciliation_map($pids);

			// Product-type SKU counts for quick tabs
			$pt_counts = array('All' => count($result['res2']), 'RM' => 0, 'Consumable' => 0, 'FG' => 0, 'Other' => 0);
			foreach ($result['res2'] as $row) {
				$pt = strtoupper(trim(isset($row['product_type']) ? (string)$row['product_type'] : ''));
				if ($pt === 'RM' || $pt === 'RAW MATERIAL') $pt_counts['RM']++;
				elseif ($pt === 'CONSUMABLE') $pt_counts['Consumable']++;
				elseif ($pt === 'FG' || $pt === 'FINISHED GOODS') $pt_counts['FG']++;
				else $pt_counts['Other']++;
			}
			$result['pt_counts'] = $pt_counts;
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


	//store->raw_material_stock (Grade-wise RM Stock Matrix)
	public function raw_material_stock()
	{
		$grades = $this->db->query("SELECT id, name FROM product_grade WHERE COALESCE(status,'Active') != 'Delete' ORDER BY name ASC")->result_array();
		$grade_by_id = array();
		$grade_by_name = array();
		foreach ($grades as $g) {
			$gn = strtoupper(trim((string)$g['name']));
			if ($gn === '') continue;
			$grade_by_id[intval($g['id'])] = $gn;
			$grade_by_name[$gn] = intval($g['id']);
		}

		// Ensure core Wire Rope & Strand RM grades exist in columns even if not yet in product_grade
		$core_grades = array('G304', '38B', '51A', '52B', '62A', '62B');
		$col_grades = array();
		foreach ($core_grades as $cg) {
			$col_grades[$cg] = $cg;
		}
		foreach ($grade_by_id as $gn) {
			if (!isset($col_grades[$gn])) $col_grades[$gn] = $gn;
		}

		// Single fast query for all active RM products + their stock rows
		$rm_products = $this->db->query("
			SELECT P.product_id, P.name, P.size, P.outer_dia_1, P.hsn_code, P.product_type,
			       P.reorder, P.economic, P.max_level, COALESCE(U.name, 'Kg') AS uname
			FROM product P
			LEFT JOIN unit U ON U.unit_id = P.unit_id
			WHERE P.status = 'Active'
			  AND (P.product_type IN ('RM', 'Raw Material') OR P.row_mat_puc = 1)
			ORDER BY P.name ASC
		")->result_array();

		$stock_rows = $this->db->query("
			SELECT S.product_id, S.product_grade_id, S.lotno,
			       ROUND(SUM(COALESCE(S.recive_stock_level, 0)), 2) AS qty,
			       ROUND(SUM(COALESCE(S.pkg, 0)), 2) AS pkg,
			       ROUND(SUM(COALESCE(S.recive_stock_level_cost, 0)), 2) AS cost
			FROM product_stock S
			INNER JOIN product P ON P.product_id = S.product_id
			WHERE P.status = 'Active'
			  AND (P.product_type IN ('RM', 'Raw Material') OR P.row_mat_puc = 1)
			  AND COALESCE(S.status, 0) = 0
			GROUP BY S.product_id, S.product_grade_id, S.lotno
		")->result_array();

		$stock_by_prod = array();
		foreach ($stock_rows as $sr) {
			$stock_by_prod[intval($sr['product_id'])][] = $sr;
		}

		$matrix = array();
		$col_totals = array();
		$col_pkgs   = array();
		foreach ($col_grades as $cg) {
			$col_totals[$cg] = 0.0;
			$col_pkgs[$cg]   = 0.0;
		}
		$tot_ss = 0.0; $tot_gi = 0.0; $tot_all = 0.0; $tot_pkg = 0.0; $tot_cost = 0.0;
		$used_grades = array();

		foreach ($rm_products as $p) {
			$pid = intval($p['product_id']);
			$pname = trim((string)$p['name']);
			$mat_type = (stripos($pname, 'SS') === 0 || stripos($pname, 'G304') !== false || stripos($pname, '304') !== false || stripos($pname, '316') !== false) ? 'SS' : 'GI';

			// Detect grade embedded in product name (e.g. "GI 0.370 62A" -> "62A", "SS 0.30 G304" -> "G304")
			$embedded_grade = '';
			foreach ($col_grades as $cg) {
				if (preg_match('/\b' . preg_quote($cg, '/') . '\b/i', $pname)) {
					$embedded_grade = $cg;
					break;
				}
			}

			$cells = array();
			$row_qty = 0.0; $row_pkg = 0.0; $row_cost = 0.0;
			$lots = array();
			$slist = isset($stock_by_prod[$pid]) ? $stock_by_prod[$pid] : array();

			foreach ($slist as $sr) {
				$q = floatval($sr['qty']);
				$pk = floatval($sr['pkg']);
				$cs = floatval($sr['cost']);
				$gid = intval($sr['product_grade_id']);
				$gname = isset($grade_by_id[$gid]) ? $grade_by_id[$gid] : ($embedded_grade !== '' ? $embedded_grade : 'Other');
				if (!isset($col_grades[$gname])) {
					$col_grades[$gname] = $gname;
					$col_totals[$gname] = 0.0;
					$col_pkgs[$gname]   = 0.0;
				}
				if (!isset($cells[$gname])) $cells[$gname] = array('qty' => 0.0, 'pkg' => 0.0);
				$cells[$gname]['qty'] += $q;
				$cells[$gname]['pkg'] += $pk;
				if ($q > 0) $used_grades[$gname] = true;

				$col_totals[$gname] += $q;
				$col_pkgs[$gname]   += $pk;
				$row_qty += $q;
				$row_pkg += $pk;
				$row_cost += $cs;

				$ln = trim((string)($sr['lotno'] ?? ''));
				if ($ln !== '' && $q > 0) $lots[$ln] = $ln;
			}

			$tot_all  += $row_qty;
			$tot_pkg  += $row_pkg;
			$tot_cost += $row_cost;
			if ($mat_type === 'SS') $tot_ss += $row_qty;
			else $tot_gi += $row_qty;

			$matrix[] = array(
				'product_id' => $pid,
				'name'       => $pname,
				'mat_type'   => $mat_type,
				'dia'        => !empty($p['outer_dia_1']) ? $p['outer_dia_1'] : $p['size'],
				'hsn'        => $p['hsn_code'],
				'uname'      => $p['uname'],
				'reorder'    => floatval($p['reorder']),
				'grade_tag'  => $embedded_grade,
				'cells'      => $cells,
				'total_qty'  => round($row_qty, 2),
				'total_pkg'  => round($row_pkg, 2),
				'total_cost' => round($row_cost, 2),
				'lots'       => array_values($lots),
			);
		}

		// Show core grades + any extra grade that actually has stock
		$display_grades = array();
		foreach ($col_grades as $cg) {
			if (in_array($cg, $core_grades, true) || !empty($used_grades[$cg])) {
				$display_grades[] = $cg;
			}
		}

		$result = array(
			'display_grades' => $display_grades,
			'matrix'         => $matrix,
			'col_totals'     => $col_totals,
			'col_pkgs'       => $col_pkgs,
			'kpi'            => array(
				'total_skus' => count($matrix),
				'total_qty'  => round($tot_all, 2),
				'ss_qty'     => round($tot_ss, 2),
				'gi_qty'     => round($tot_gi, 2),
				'total_pkg'  => round($tot_pkg, 2),
				'total_cost' => round($tot_cost, 2),
			),
		);
		$this->load->view('store/raw_material_stock', $result);
	}//function close



	//store->list_stock_update 
	public function list_stock_update()
	{
		$result['cat2']  = $this->Base->get_all_category();
		$result['grade'] = $this->Base->get_all_grade();
		$where = "";
		if (!empty($_REQUEST['product_type'])) {
			$pt_raw = trim((string)$_REQUEST['product_type']);
			$pt = $this->db->escape_str($pt_raw);
			if (strtoupper($pt_raw) === 'RM') {
				$where .= " AND (P.product_type IN ('RM','Raw Material') OR P.row_mat_puc = 1) ";
			} elseif (strtoupper($pt_raw) === 'FG') {
				$where .= " AND P.product_type IN ('FG','Finished Goods') ";
			} elseif (strtolower($pt_raw) === 'other') {
				$where .= " AND (P.product_type = 'Other' OR P.product_type = '' OR P.product_type IS NULL) ";
			} else {
				$where .= " AND P.product_type = '$pt' ";
			}
		}
		if (!empty($_REQUEST['cat'])) {
			$cat = intval($_REQUEST['cat']);
			$where .= " AND P.category_id = $cat ";
		}
		if (!empty($_REQUEST['product_id'])) {
			$product_id = intval($_REQUEST['product_id']);
			$where .= " AND A.product_id = $product_id ";
		} elseif (!empty($_REQUEST['search_text'])) {
			$st = $this->db->escape_like_str(trim((string)$_REQUEST['search_text']));
			$where .= " AND (P.name LIKE '%$st%' OR A.lotno LIKE '%$st%' OR P.details LIKE '%$st%') ";
		}
		if (!empty($_REQUEST['hide_zero']) && intval($_REQUEST['hide_zero']) === 1) {
			$where .= " AND COALESCE(A.recive_stock_level, 0) > 0 ";
		}
		$where .= " ORDER BY P.name ASC, A.lotno ASC, A.product_stock_id ASC ";
		$result['res2'] = $this->Storemodel->get_all_product_form_store_with_search_without_group_by($where);

		if (isset($_REQUEST['search1'])) {
			$this->load->view('store/show_table2', $result);
		} else {
			$this->load->view('store/show2', $result);
		}
	}//function close

	
	public function stock_update_direct_save()
	{
		$stock_id      = isset($_REQUEST['stock_id']) ? intval($_REQUEST['stock_id']) : 0;
		$productid_id  = isset($_REQUEST['productid_id']) ? intval($_REQUEST['productid_id']) : 0;
		$lotno_val     = isset($_REQUEST['lotno_val']) ? trim((string)$_REQUEST['lotno_val']) : '';
		$totalgrade_val = isset($_REQUEST['totalgrade_val']) ? trim((string)$_REQUEST['totalgrade_val']) : '';
		$totalqty_val  = isset($_REQUEST['totalqty_val']) ? round(floatval($_REQUEST['totalqty_val']), 2) : 0.0;
		$totalcost_val = isset($_REQUEST['totalcost_val']) ? round(floatval($_REQUEST['totalcost_val']), 2) : 0.0;
		$totalpkg_val  = isset($_REQUEST['totalpkg_val']) ? round(floatval($_REQUEST['totalpkg_val']), 2) : 0.0;
		$status_val    = isset($_REQUEST['status_val']) ? intval($_REQUEST['status_val']) : 0;
		$remark_val    = isset($_REQUEST['remark_val']) ? trim((string)$_REQUEST['remark_val']) : '';

		if ($stock_id > 0) {
			$old = $this->db->get_where('product_stock', array('product_stock_id' => $stock_id))->row_array();
			if (empty($old)) {
				echo "Stock row not found.";
				return;
			}
			$now = date('Y-m-d H:i:s');
			$uid = (string)($this->session->userdata('login_emp_id') ?: 'Owner');
			$this->db->where('product_stock_id', $stock_id)->update('product_stock', array(
				'product_grade_id'        => $totalgrade_val,
				'lotno'                   => $lotno_val,
				'recive_stock_level'      => $totalqty_val,
				'recive_stock_level_cost' => $totalcost_val,
				'pkg'                     => $totalpkg_val,
				'status'                  => $status_val,
				'update_by'               => $uid,
				'update_date'             => $now,
			));
			if ($this->db->table_exists('product_stock_details')) {
				$note = 'Manual Stock Adjust (Row #' . $stock_id . '): Qty ' . floatval($old['recive_stock_level']) . '->' . $totalqty_val
					. ', Cost ₹' . floatval($old['recive_stock_level_cost']) . '->₹' . $totalcost_val
					. ', Pkg ' . floatval($old['pkg']) . '->' . $totalpkg_val
					. ($remark_val !== '' ? (' | ' . $remark_val) : '');
				$this->db->insert('product_stock_details', array(
					'product_id'              => intval($old['product_id']),
					'lotno'                   => $lotno_val,
					'product_grade_id'        => $totalgrade_val,
					'recive_stock_level'      => $totalqty_val,
					'recive_stock_level_cost' => $totalcost_val,
					'pkg'                     => $totalpkg_val,
					'task_status'             => 'UPDATE',
					'comment_status'          => $note,
					'save_by'                 => $uid,
					'save_date'               => date('Y-m-d'),
				));
			}
			echo "Save";
			return;
		}

		if ($productid_id > 0) {
			$data = array($productid_id, $lotno_val, $totalgrade_val, $totalqty_val, $totalcost_val, $totalpkg_val, $status_val);
			$this->Storemodel->update_stock("RESET", "Reset direct via row", $data);
			echo "Save";
		} else {
			echo "No Row ID found.";
		}
	}//function close





	



	//store->issue_list 
	public function issue_list()
	{
		$result['cat2']=$this->Base->get_all_category();
		$result['dept']=$this->Base->get_all_dept();
		$result['grade']=$this->Base->get_all_grade();
		$result['products'] = $this->db->query("SELECT product_id, name, hsn_code FROM product WHERE status = 'Active' ORDER BY name ASC")->result_array();
		if(isset($_REQUEST['search1']))
		{
			$where = ""; 
			if(!empty($_REQUEST['issue_no'])){
				$issue_no = $this->db->escape_like_str(trim($_REQUEST['issue_no']));
				$where .= " AND (B.indent_no LIKE '%$issue_no%' OR B.work_order_no LIKE '%$issue_no%') ";
			}
			if(!empty($_REQUEST['issue_type'])){
				$issue_type = $this->db->escape_str(trim($_REQUEST['issue_type']));
				$where .= " AND B.issue_type = '$issue_type' ";
			}
			if(!empty($_REQUEST['purpose'])){
				$purpose = $this->db->escape_str(trim($_REQUEST['purpose']));
				$where .= " AND B.purpose = '$purpose' ";
			}
			if(!empty($_REQUEST['shift'])){
				$shift = $this->db->escape_str(trim($_REQUEST['shift']));
				$where .= " AND B.shift = '$shift' ";
			}
			if(!empty($_REQUEST['dept'])){
				$dept = $this->db->escape_str(trim($_REQUEST['dept']));
				$where .= " AND B.dept = '$dept' ";
			}
			if(!empty($_REQUEST['mc_no'])){
				$mc_no = $this->db->escape_str(trim($_REQUEST['mc_no']));
				$where .= " AND B.mc_no = '$mc_no' ";
			}
			if(!empty($_REQUEST['grade'])){
				$grade = $this->db->escape_str(trim($_REQUEST['grade']));
				$where .= " AND A.grade = '$grade' ";
			}
			if(!empty($_REQUEST['product_id'])){
				$product_id = (int)$_REQUEST['product_id'];
				$where .= " AND A.product_id = $product_id ";
			}
			if(!empty($_REQUEST['product_text'])){
				$pt = $this->db->escape_like_str(trim($_REQUEST['product_text']));
				$where .= " AND (P.name LIKE '%$pt%' OR P.hsn_code LIKE '%$pt%' OR A.rowremrks LIKE '%$pt%' OR B.comment LIKE '%$pt%') ";
			}
			if(!empty($_REQUEST['req_by'])){
				$req_by = $this->db->escape_like_str(trim($_REQUEST['req_by']));
				$where .= " AND (A.receivedby LIKE '%$req_by%' OR H.first_name LIKE '%$req_by%' OR B.indentor LIKE '%$req_by%' OR E.first_name LIKE '%$req_by%' OR B.request_by LIKE '%$req_by%' OR F.first_name LIKE '%$req_by%') ";
			}
			if(!empty($_REQUEST['cat'])){
				$cat = (int)$_REQUEST['cat'];
				$where .= " AND P.category_id = $cat ";
			}
			if(!empty($_REQUEST['status'])){
				$status = (int)$_REQUEST['status'];
				$where .= " AND B.stage = $status ";
			}
			if(!empty($_REQUEST['incomplete_only']) && intval($_REQUEST['incomplete_only']) === 1){
				$where .= " AND (
					B.stage = 1
					OR (UPPER(COALESCE(B.issue_type,'RM')) = 'RM' AND TRIM(COALESCE(A.lotno,'')) = '')
					OR (UPPER(COALESCE(B.issue_type,'RM')) = 'RM' AND LOWER(COALESCE(B.purpose,'')) = 'production' AND TRIM(COALESCE(B.work_order_no,'')) = '')
					OR (B.stage = 2 AND TRIM(COALESCE(A.receivedby,'')) = '')
					OR (LOWER(COALESCE(B.purpose,'')) IN ('production','maintenance') AND COALESCE(B.mc_no,0) <= 0)
				) ";
			}
			if(!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND B.entry_date BETWEEN '$search_date1' AND '$search_date2' ";
			}
			elseif(!empty($_REQUEST['search_date1']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$where .= " AND B.entry_date >= '$search_date1' ";
			}
			elseif(!empty($_REQUEST['search_date2']))
			{
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND B.entry_date <= '$search_date2' ";
			}
			$where .= " GROUP BY A.details_id ORDER BY B.entry_date DESC, B.indent_store_req_id DESC, A.details_id ASC ";
			$result['res2'] = $this->Storemodel->store_indent_serach_query($where);
			$this->load->view('store/issue/show_table',$result);
		}
		else
		{
			$search_date1 = date('Y-m-01');
			$search_date2 = date('Y-m-d');
			$result['from_date'] = date('01-m-Y');
			$result['to_date'] = date('d-m-Y');
			$where = " AND B.entry_date BETWEEN '$search_date1' AND '$search_date2' GROUP BY A.details_id ORDER BY B.entry_date DESC, B.indent_store_req_id DESC, A.details_id ASC ";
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
		$result['unit']=$this->Base->get_all_unit();
		$result['active_employees'] = $this->db->table_exists('employee')
			? $this->db->query("SELECT id, emp_code, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS emp_name FROM employee WHERE status = 'Active' ORDER BY first_name ASC, last_name ASC")->result_array()
			: array();
		$this->load->view('store/issue/entry',$result);
	}//function close

	
	
	
	//store/issue/entry
	public function stock_issue_save()
	{
		$today=date("Y-m-d H:i:s");
		$user_email=$this->session->userdata('login_emp_id');
		if(isset($_REQUEST['entry_date']) && !empty($_REQUEST['entry_date'])){$entry_date = $this->Base->change_date_ymd($_REQUEST['entry_date']);}else{$entry_date=date('Y-m-d');}
		$vr_no = $this->Storemodel->get_next_issue_slip_no();
		$id = isset($_REQUEST['id']) ? trim($_REQUEST['id']) : '';
		$stage = isset($_REQUEST['current_stage']) && $_REQUEST['current_stage'] !== '' ? intval($_REQUEST['current_stage']) : 2;
		$dept = isset($_REQUEST['dept']) ? trim($_REQUEST['dept']) : '';
		$mc_no = isset($_REQUEST['mc_no']) && $_REQUEST['mc_no'] !== '' ? intval($_REQUEST['mc_no']) : 0;
		$comment = isset($_REQUEST['comment']) ? trim($_REQUEST['comment']) : '';
		$default_actor = trim((string)$this->session->userdata('login_emp_name'));
		if ($default_actor === '') $default_actor = trim((string)$this->session->userdata('user_name'));
		if ($default_actor === '') $default_actor = trim((string)$user_email) ?: 'Owner';
		$indentor = isset($_REQUEST['indentor']) && trim($_REQUEST['indentor']) !== '' ? trim($_REQUEST['indentor']) : $default_actor;
		$request_by = isset($_REQUEST['request_by']) && trim($_REQUEST['request_by']) !== '' ? trim($_REQUEST['request_by']) : $indentor;
		$issue_type = isset($_REQUEST['issue_type']) && !empty($_REQUEST['issue_type']) ? trim($_REQUEST['issue_type']) : 'RM';
		$purpose = isset($_REQUEST['purpose']) ? trim($_REQUEST['purpose']) : '';
		$shift = isset($_REQUEST['shift']) ? trim($_REQUEST['shift']) : '';
		$work_order_no = isset($_REQUEST['work_order_no']) ? trim($_REQUEST['work_order_no']) : '';

		//------------------row
		$oldproductid = isset($_REQUEST['oldproductid']) ? explode('~',$_REQUEST['oldproductid']) : array();
		$oldlotno = isset($_REQUEST['oldlotno']) ? explode('~',$_REQUEST['oldlotno']) : array();
		$oldgrade = isset($_REQUEST['oldgrade']) ? explode('~',$_REQUEST['oldgrade']) : array();
		$oldqty = isset($_REQUEST['oldqty']) ? explode('~',$_REQUEST['oldqty']) : array();
		$oldamt = isset($_REQUEST['oldamt']) ? explode('~',$_REQUEST['oldamt']) : array();
		$oldpkg = isset($_REQUEST['oldpkg']) ? explode('~',$_REQUEST['oldpkg']) : array();
		$detailsid = isset($_REQUEST['detailsid']) ? explode('~',$_REQUEST['detailsid']) : array();
		$goods = isset($_REQUEST['goods']) ? explode('~',$_REQUEST['goods']) : array();
		$no_of_row = count($goods);
		$goods2 = isset($_REQUEST['goods2']) ? explode('~',$_REQUEST['goods2']) : array();
		$grade = isset($_REQUEST['grade']) ? explode('~',$_REQUEST['grade']) : array();
		$lotno = isset($_REQUEST['lotno']) ? explode('~',$_REQUEST['lotno']) : array();
		$reqqty = isset($_REQUEST['reqqty']) ? explode('~',$_REQUEST['reqqty']) : array();
		$issueqty = isset($_REQUEST['issueqty']) ? explode('~',$_REQUEST['issueqty']) : array();
		$issuepkg = isset($_REQUEST['issuepkg']) ? explode('~',$_REQUEST['issuepkg']) : array();
		$pkgtype = isset($_REQUEST['pkgtype']) ? explode('~',$_REQUEST['pkgtype']) : array();
		$receivedby = isset($_REQUEST['receivedby']) ? explode('~',$_REQUEST['receivedby']) : array();
		$rowremrks = isset($_REQUEST['rowremrks']) ? explode('~',$_REQUEST['rowremrks']) : array();
		
		//----------------------------------------------------------------------insert
		if(empty($id) && !empty($dept))
		{
				$data=array(
							  'indent_no'=>"$vr_no",
							  'entry_date'=>"$entry_date",
							  'dept'=>"$dept",
							  'mc_no'=>$mc_no,
							  'comment'=>"$comment",
							  'indentor'=>"$indentor",
							  'request_by'=>"$request_by",
							  'stage'=>"$stage",
							  'save_by'=>"$user_email",
							  'save_date'=>"$today",
							  'issue_type'=>"$issue_type",
							  'purpose'=>"$purpose",
							  'shift'=>"$shift",
							  'work_order_no'=>"$work_order_no",
							);
				$store_req_id=$this->Mymodel->insertdata_withid('indent_store_req',$data);
				
				if($store_req_id>0)
				{
					for($i=0;$i<$no_of_row;$i++)
					{
						$cur_qty = isset($issueqty[$i]) ? floatval($issueqty[$i]) : 0;
						$cur_prod = isset($goods[$i]) ? intval($goods[$i]) : 0;
						if($cur_qty > 0 && $cur_prod > 0)
						{
							$product_id = $cur_prod;
							$lot_raw = isset($lotno[$i]) ? trim($lotno[$i]) : '';
							$grade_raw = isset($grade[$i]) ? trim($grade[$i]) : '';
							$lotno2 = ($issue_type === 'RM' && $lot_raw !== 'None') ? $lot_raw : '';
							$grade2 = ($grade_raw == 'None') ? '' : $grade_raw;
							if ($grade2 === '') {
								$auto_gid = $this->Storemodel->resolve_grade_id_from_product($product_id, '');
								if ($auto_gid > 0) $grade2 = (string)$auto_gid;
							}
							$cur_req_qty = isset($reqqty[$i]) && $reqqty[$i] !== '' ? trim($reqqty[$i]) : (string)$cur_qty;
							$cur_pkg = isset($issuepkg[$i]) && $issuepkg[$i] !== '' ? floatval($issuepkg[$i]) : 0;
							$cur_rec = isset($receivedby[$i]) ? trim($receivedby[$i]) : '';
							$cur_rem = isset($rowremrks[$i]) ? trim($rowremrks[$i]) : '';

							//geting last rate for this item
							$last_rate = $this->Pomodel->get_product_last_rate_form_invoice($product_id,$lotno2,$grade2,'');
							if($last_rate>0){$amt = round(($cur_qty*$last_rate), 2);}else{$amt=0;}
							
							$data2=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$product_id",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'qunt'=>"$cur_req_qty",
											'issuequnt'=>"$cur_qty",
											'receivedby'=>"$cur_rec",
											'amt'=>"$amt",
											'pkg'=>"$cur_pkg",
											'rowremrks'=>"$cur_rem",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							$detailsid2 = $this->Mymodel->insertdata_withid('indent_store_req_details',$data2);
							
							//update into stock table
							if($stage==2){
								
								$data7 = array($product_id,$lotno2,$grade2,$cur_qty,$amt,$cur_pkg,0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								
								if ($issue_type === 'RM') {
									$cur_ptype = isset($pkgtype[$i]) ? trim((string)$pkgtype[$i]) : '';
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $cur_qty, 'WIP', $cur_pkg, $cur_ptype, $lotno2);
								}
							}
						}//amount
					}//for loop
				}//id
			echo "Save";
		}//insert
		//------------------------------------------------------------------update
		elseif(!empty($id) && !empty($dept))
		{
			$prev_hdr = $this->db->get_where('indent_store_req', array('indent_store_req_id' => $id))->row_array();
			$prev_issue_type = !empty($prev_hdr['issue_type']) ? trim((string)$prev_hdr['issue_type']) : 'RM';
			$prev_stage = isset($prev_hdr['stage']) ? intval($prev_hdr['stage']) : 2;

			$data=array(
						'entry_date'=>"$entry_date",
						'dept'=>"$dept",
						'mc_no'=>$mc_no,
						'comment'=>"$comment",
						'indentor'=>"$indentor",
						'request_by'=>"$request_by",
						'stage'=>"$stage",
						'update_by'=>"$user_email",
						'update_date'=>"$today",
						'issue_type'=>"$issue_type",
						'purpose'=>"$purpose",
						'shift'=>"$shift",
						'work_order_no'=>"$work_order_no",
					);
			$where=array('indent_store_req_id'=>"$id");   
			$this->Mymodel->update('indent_store_req',$data,$where);
			$store_req_id = $id;
			if($store_req_id>0)
			{
				// Load authoritative existing DB rows so any edited, replaced, zeroed, or deleted item reverses Store & WIP stock 100% accurately
				$existing_db_rows = $this->db->get_where('indent_store_req_details', array('indent_store_req_id' => $store_req_id))->result_array();
				$existing_by_id = array();
				foreach ($existing_db_rows as $erow) {
					$existing_by_id[intval($erow['details_id'])] = $erow;
				}
				$processed_det_ids = array();

				for($i=0;$i<$no_of_row;$i++)
				{
					$cur_qty = isset($issueqty[$i]) ? floatval($issueqty[$i]) : 0;
					$cur_prod = isset($goods[$i]) ? intval($goods[$i]) : 0;
					$cur_det_id = isset($detailsid[$i]) ? intval($detailsid[$i]) : 0;
					if($cur_qty > 0 && $cur_prod > 0)
					{
						$product_id = $cur_prod;
						$lot_raw = isset($lotno[$i]) ? trim($lotno[$i]) : '';
						$grade_raw = isset($grade[$i]) ? trim($grade[$i]) : '';
						$lotno2 = ($issue_type === 'RM' && $lot_raw !== 'None') ? $lot_raw : '';
						$grade2 = ($grade_raw == 'None') ? '' : $grade_raw;
						if ($grade2 === '') {
							$auto_gid = $this->Storemodel->resolve_grade_id_from_product($product_id, '');
							if ($auto_gid > 0) $grade2 = (string)$auto_gid;
						}
						$cur_req_qty = isset($reqqty[$i]) && $reqqty[$i] !== '' ? trim($reqqty[$i]) : (string)$cur_qty;
						$cur_pkg = isset($issuepkg[$i]) && $issuepkg[$i] !== '' ? floatval($issuepkg[$i]) : 0;
						$cur_rec = isset($receivedby[$i]) ? trim($receivedby[$i]) : '';
						$cur_rem = isset($rowremrks[$i]) ? trim($rowremrks[$i]) : '';

						//geting last rate for this item
						$last_rate = $this->Pomodel->get_product_last_rate_form_invoice($product_id,$lotno2,$grade2,'');
						if($last_rate>0){$amt = round(($cur_qty*$last_rate), 2);}else{$amt=0;}
						
						//update existing row
						if($cur_det_id > 0 && isset($existing_by_id[$cur_det_id]))
						{
							$detailsid2 = $cur_det_id;
							$processed_det_ids[$detailsid2] = true;
							$db_old = $existing_by_id[$detailsid2];

							$oldproductid2 = intval($db_old['product_id'] ?? 0);
							$oldlotno2 = trim((string)($db_old['lotno'] ?? ''));
							$oldgrade2 = trim((string)($db_old['grade'] ?? ''));
							$oldqty2 = floatval($db_old['issuequnt'] ?? 0);
							$oldamt2 = floatval($db_old['amt'] ?? 0);
							$oldpkg2 = floatval($db_old['pkg'] ?? 0);
							
							// Reverse previous stock & WIP using authoritative DB values + exact product_stock_his bucket
							if($prev_stage==2 && $oldproductid2 > 0 && $oldqty2 > 0){
								$rev_lot   = $oldlotno2;
								$rev_grade = $oldgrade2;
								$rev_pkg   = $oldpkg2;
								if ($this->db->table_exists('product_stock_his')) {
									$sub_his = $this->db->query(
										"SELECT product_stock_his, product_stock_id, lotno, product_grade_id, pkg
										 FROM product_stock_his
										 WHERE product_id = ? AND task_status = 'SUB' AND comment_status = ?
										 ORDER BY product_stock_his DESC LIMIT 1",
										array($oldproductid2, "Sub form issue update time details no $detailsid2")
									)->row_array();
									if (!empty($sub_his)) {
										$rev_lot   = (string)$sub_his['lotno'];
										$rev_grade = (string)$sub_his['product_grade_id'];
										if (intval($sub_his['product_stock_id']) > 0) {
											$prev_his = $this->db->query(
												"SELECT pkg FROM product_stock_his
												 WHERE product_stock_id = ? AND product_stock_his < ?
												 ORDER BY product_stock_his DESC LIMIT 1",
												array(intval($sub_his['product_stock_id']), intval($sub_his['product_stock_his']))
											)->row_array();
											if (!empty($prev_his)) {
												$rev_pkg = max(0, intval($prev_his['pkg']) - intval($sub_his['pkg']));
											}
										}
									}
								}
								$data7 = array($oldproductid2,$rev_lot,$rev_grade,$oldqty2,$oldamt2,$rev_pkg,0);
								$this->Storemodel->update_stock("ADD","Reversed on issue edit details no $detailsid2",$data7);
								if ($prev_issue_type === 'RM') {
									$this->Storemodel->update_wip_stock("SUB", $oldproductid2, $oldgrade2, $oldqty2, 'WIP', $oldpkg2, '', $oldlotno2);
								}
							}

							$data3=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$product_id",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'qunt'=>"$cur_req_qty",
											'issuequnt'=>"$cur_qty",
											'receivedby'=>"$cur_rec",
											'amt'=>"$amt",
											'pkg'=>"$cur_pkg",
											'rowremrks'=>"$cur_rem",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							
							$where3 = array('details_id'=>"$detailsid2");   
							$this->Mymodel->update('indent_store_req_details',$data3,$where3);
							if($stage==2){
								//sub into stock table
								$data7 = array($product_id,$lotno2,$grade2,$cur_qty,$amt,$cur_pkg,0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								if ($issue_type === 'RM') {
									$cur_ptype = isset($pkgtype[$i]) ? trim((string)$pkgtype[$i]) : '';
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $cur_qty, 'WIP', $cur_pkg, $cur_ptype, $lotno2);
								}
							}
						}
						else
						{
							//new insert 
							$data2=array(
											'indent_store_req_id'=>"$store_req_id",
											'product_id'=>"$product_id",
											'grade'=>"$grade2",
											'lotno'=>"$lotno2",
											'qunt'=>"$cur_req_qty",
											'issuequnt'=>"$cur_qty",
											'receivedby'=>"$cur_rec",
											'amt'=>"$amt",
											'pkg'=>"$cur_pkg",
											'rowremrks'=>"$cur_rem",
											'save_by'=>"$user_email",
											'save_date'=>"$today",
										);
							$detailsid2 = $this->Mymodel->insertdata_withid('indent_store_req_details',$data2);
							//sub into stock table
							if($stage==2){
								$data7 = array($product_id,$lotno2,$grade2,$cur_qty,$amt,$cur_pkg,0);
								$this->Storemodel->update_stock("SUB","Sub form issue update time details no $detailsid2",$data7);
								if ($issue_type === 'RM') {
									$cur_ptype = isset($pkgtype[$i]) ? trim((string)$pkgtype[$i]) : '';
									$this->Storemodel->update_wip_stock("ADD", $product_id, $grade2, $cur_qty, 'WIP', $cur_pkg, $cur_ptype, $lotno2);
								}
							}
						}//if($cur_det_id>0)
					}//amount
				}//for loop

				// Reverse Store & WIP stock and delete any previously saved item rows that were removed or zeroed out during edit
				foreach ($existing_by_id as $del_det_id => $db_old) {
					if (isset($processed_det_ids[$del_det_id])) continue;
					$oldproductid2 = intval($db_old['product_id'] ?? 0);
					$oldlotno2 = trim((string)($db_old['lotno'] ?? ''));
					$oldgrade2 = trim((string)($db_old['grade'] ?? ''));
					$oldqty2 = floatval($db_old['issuequnt'] ?? 0);
					$oldamt2 = floatval($db_old['amt'] ?? 0);
					$oldpkg2 = floatval($db_old['pkg'] ?? 0);
					if ($prev_stage == 2 && $oldproductid2 > 0 && $oldqty2 > 0) {
						$rev_lot   = $oldlotno2;
						$rev_grade = $oldgrade2;
						$rev_pkg   = $oldpkg2;
						if ($this->db->table_exists('product_stock_his')) {
							$sub_his = $this->db->query(
								"SELECT product_stock_his, product_stock_id, lotno, product_grade_id, pkg
								 FROM product_stock_his
								 WHERE product_id = ? AND task_status = 'SUB' AND comment_status = ?
								 ORDER BY product_stock_his DESC LIMIT 1",
								array($oldproductid2, "Sub form issue update time details no $del_det_id")
							)->row_array();
							if (!empty($sub_his)) {
								$rev_lot   = (string)$sub_his['lotno'];
								$rev_grade = (string)$sub_his['product_grade_id'];
								if (intval($sub_his['product_stock_id']) > 0) {
									$prev_his = $this->db->query(
										"SELECT pkg FROM product_stock_his
										 WHERE product_stock_id = ? AND product_stock_his < ?
										 ORDER BY product_stock_his DESC LIMIT 1",
										array(intval($sub_his['product_stock_id']), intval($sub_his['product_stock_his']))
									)->row_array();
									if (!empty($prev_his)) {
										$rev_pkg = max(0, intval($prev_his['pkg']) - intval($sub_his['pkg']));
									}
								}
							}
						}
						$data7 = array($oldproductid2, $rev_lot, $rev_grade, $oldqty2, $oldamt2, $rev_pkg, 0);
						$this->Storemodel->update_stock("ADD", "Reversed deleted row on issue edit details no $del_det_id", $data7);
						if ($prev_issue_type === 'RM') {
							$this->Storemodel->update_wip_stock("SUB", $oldproductid2, $oldgrade2, $oldqty2, 'WIP', $oldpkg2, '', $oldlotno2);
						}
					}
					$this->db->where('details_id', $del_det_id)->delete('indent_store_req_details');
				}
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
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Store/stocklist');
			return;
		}
		$this->Storemodel->ensure_stock_inout_table();
		$this->Storemodel->consolidate_duplicate_stock_rows();
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		$result['products'] = $this->db->select('product_id, name, size, outer_dia_1, unit_id, category_id, product_type')
			->from('product')
			->where('status !=', 'Delete')
			->order_by('name', 'ASC')
			->get()->result_array();
		$result['recent_moves'] = $this->db->query("
			SELECT I.stock_inout_id, I.inout, I.in_from, I.out_to, I.entry_date, I.stock_dept, I.spec_label,
			       I.size, I.spool_coil, I.no_of_coils, I.weight, I.remarks, I.save_date,
			       P.name AS pname, G.name AS gname, U.name AS uname
			FROM stock_inout I
			LEFT JOIN product P ON P.product_id = I.product_id
			LEFT JOIN product_grade G ON G.id = I.grade_id
			LEFT JOIN unit U ON U.unit_id = I.unit
			ORDER BY I.stock_inout_id DESC
			LIMIT 25
		")->result_array();
		
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept']) && strtoupper($_REQUEST['dept']) !== 'ALL'){
				$dept = $this->db->escape_str(trim($_REQUEST['dept']));
				$where .= " AND A.stock_dept = '$dept' ";
			}
			if(!empty($_REQUEST['size'])){
				$size = (int)$_REQUEST['size'];
				$where .= " AND P.product_id = $size ";
			}
			if(!empty($_REQUEST['dia'])){
				$dia = $this->db->escape_like_str(trim($_REQUEST['dia']));
				$where .= " AND (A.size LIKE '%$dia%' OR A.dia LIKE '%$dia%' OR P.size LIKE '%$dia%') ";
			}
			if(!empty($_REQUEST['spool_coil'])){
				$spool_coil = $this->db->escape_str(trim($_REQUEST['spool_coil']));
				$where .= " AND A.spool_coil = '$spool_coil' ";
			}
			if(!empty($_REQUEST['grade'])){
				$grade = (int)$_REQUEST['grade'];
				$where .= " AND A.grade_id = $grade ";
			}
			if(!empty($_REQUEST['grade_text'])){
				$q = $this->db->escape_like_str(trim($_REQUEST['grade_text']));
				$where .= " AND (P.name LIKE '%$q%' OR A.spec_label LIKE '%$q%' OR G.name LIKE '%$q%' OR A.size LIKE '%$q%') ";
			}
			if(!empty($_REQUEST['material_filter'])){
				$mf = strtoupper(trim($_REQUEST['material_filter']));
				if ($mf === 'SS') {
					$where .= " AND (P.name LIKE '%SS%' OR A.spec_label LIKE '%SS%' OR G.name LIKE 'G3%') ";
				} elseif ($mf === 'GI') {
					$where .= " AND (P.name LIKE '%GI%' OR A.spec_label LIKE '%GI%' OR G.name IN ('38B','51A','52A','52B','62A','62B')) ";
				}
			}
			if(!empty($_REQUEST['unit'])){
				$unit = (int)$_REQUEST['unit'];
				$where .= " AND A.unit = $unit ";
			}
			
			$where .= " ORDER BY FIELD(A.stock_dept, 'FG', 'WIP'), CAST(COALESCE(NULLIF(P.size,''), NULLIF(A.size,''), '0') AS DECIMAL(10,3)) ASC, A.stock_id DESC ";
			$result['res2'] = $this->Storemodel->get_all_stock_with_search($where);
			$this->load->view('stock/show_table',$result);
		}
		else
		{
			$where = " AND A.stock_dept = 'FG' ORDER BY CAST(COALESCE(NULLIF(P.size,''), NULLIF(A.size,''), '0') AS DECIMAL(10,3)) ASC, A.stock_id DESC ";
			$result['res2'] = $this->Storemodel->get_all_stock_with_search($where);
			$this->load->model('Salesreturnmodel');
			$result['quarantine_items'] = $this->Salesreturnmodel->get_quarantine_items(false);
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
					$updated_no_of_coils = max(0, (float)$stock[0]['no_of_coils'] + (float)$no_of_coils);
					$updated_weight = max(0, round((float)$stock[0]['weight'] + (float)$weight, 2));
				}
				else if($flag == 'SUB'){
					$updated_no_of_coils = max(0, (float)$stock[0]['no_of_coils'] - (float)$no_of_coils);
					$updated_weight = max(0, round((float)$stock[0]['weight'] - (float)$weight, 2));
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
				//new Entry (never insert negative stock on SUB)
				$init_coils = ($flag == 'SUB') ? 0 : max(0, (float)$no_of_coils);
				$init_weight = ($flag == 'SUB') ? 0 : max(0, round((float)$weight, 2));
				$data=array(
					'stock_dept'=>"$stock_dept",
					'size'=>"$size",
					'dia'=>"$dia",
					'oil'=>"$oil",
					'grade_id'=>"$grade_id",
					'no_of_coils'=>"$init_coils",
					'weight'=>"$init_weight",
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
		$seg_id = $this->uri->segment(3);
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Store/direct_stock_entry' . ($seg_id ? '/' . intval($seg_id) : ''));
			return;
		}
		$this->Storemodel->ensure_stock_inout_table();
		$result['grade'] = $this->Base->get_all_grade();
		$result['unit'] = $this->Base->get_all_unit();
		$result['products'] = $this->db->select('product_id, name, size, outer_dia_1, unit_id, category_id, product_type')
			->from('product')
			->where('status !=', 'Delete')
			->order_by('name', 'ASC')
			->get()->result_array();
		if(strlen((string)$seg_id) > 0)
		{
			$id = intval($seg_id);
			$result['res2'] = $this->db->get_where('stock', array('stock_id' => $id))->result_array();
		}
		$this->load->view('stock/direct_entry', $result);
	}

	public function direct_stock_save()
	{
		$this->Storemodel->ensure_stock_inout_table();
		$today = date("Y-m-d H:i:s");
		$user_email = $this->session->userdata('login_emp_id');
		
		$stock_id = intval($this->input->post('stock_id'));
		$product_id = intval($this->input->post('product_id'));
		$spec_label = trim((string)$this->input->post('spec_label'));
		$dept = strtoupper(trim((string)$this->input->post('dept')));
		if ($dept !== 'FG' && $dept !== 'WIP') $dept = 'WIP';
		$size = trim((string)$this->input->post('size'));
		$dia = trim((string)$this->input->post('dia'));
		$oil = trim((string)$this->input->post('oil'));
		$spool_coil = trim((string)$this->input->post('spool_coil'));
		if ($spool_coil === '') $spool_coil = ($dept === 'FG') ? 'Wooden Reel' : 'Bobbin';
		$grade_id = intval($this->input->post('grade_id'));
		$no_of_coils = max(0, intval($this->input->post('no_of_coils')));
		$weight = max(0, round(floatval($this->input->post('weight')), 2));
		$unit = intval($this->input->post('unit'));
		if ($unit <= 0) $unit = 1;
		$remarks = trim((string)$this->input->post('remarks'));
		$add_mode = trim((string)$this->input->post('add_mode'));

		// Fetch product details if product_id provided
		$category_id = 0;
		if ($product_id > 0) {
			$p_row = $this->db->select('name, size, outer_dia_1, category_id, unit_id')->get_where('product', array('product_id' => $product_id))->row_array();
			if (!empty($p_row)) {
				$category_id = intval($p_row['category_id']);
				if ($spec_label === '' && !empty($p_row['name'])) $spec_label = trim((string)$p_row['name']);
				if ($size === '' && !empty($p_row['size'])) $size = trim((string)$p_row['size']);
				if ($dia === '' && !empty($p_row['outer_dia_1'])) $dia = trim((string)$p_row['outer_dia_1']);
				if ($unit <= 0 && !empty($p_row['unit_id'])) $unit = intval($p_row['unit_id']);
			}
		}
		if ($dia === '') $dia = $size;
		if ($product_id <= 0 && $spec_label === '') {
			echo "Please select a Product or enter an Item / Spec Name.";
			return;
		}
		// Auto-resolve grade_id from product name/spec if left unspecified
		if ($grade_id <= 0) {
			$grade_id = $this->Storemodel->resolve_grade_id_from_product($product_id, $grade_id, $spec_label);
		}
		
		$data = array(
			'product_id' => $product_id,
			'spec_label' => $spec_label,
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
		
		if($stock_id > 0)
		{
			$old = $this->db->get_where('stock', array('stock_id' => $stock_id))->row_array();
			$data['update_by'] = $user_email;
			$data['update_date'] = $today;
			$this->db->update('stock', $data, array('stock_id' => $stock_id));

			$old_wt = !empty($old) ? floatval($old['weight']) : 0.0;
			$old_coils = !empty($old) ? intval($old['no_of_coils']) : 0;
			$diff_wt = round($weight - $old_wt, 2);
			$diff_coils = $no_of_coils - $old_coils;
			if (abs($diff_wt) > 0.001 || $diff_coils !== 0) {
				$is_in = ($diff_wt >= 0);
				$this->db->insert('stock_inout', array(
					'inout' => $is_in ? 'IN' : 'OUT',
					'in_from' => $is_in ? 'Manual Adjustment' : $dept,
					'out_to' => $is_in ? $dept : 'Manual Adjustment',
					'entry_date' => date('Y-m-d'),
					'product_id' => $product_id,
					'spec_label' => $spec_label,
					'stock_dept' => $dept,
					'size' => $size,
					'dia' => $dia,
					'oil' => $oil,
					'spool_coil' => $spool_coil,
					'grade_id' => $grade_id,
					'product_type_id' => $category_id,
					'no_of_coils' => abs($diff_coils),
					'weight' => abs($diff_wt),
					'unit' => $unit,
					'remarks' => ($remarks !== '' ? $remarks : 'Stock corrected') . ' (Old: ' . number_format($old_wt, 2) . ' -> New: ' . number_format($weight, 2) . ' Kg)',
					'save_by' => $user_email,
					'save_date' => $today,
					'update_by' => $user_email,
					'update_date' => $today
				));
				try {
					$this->load->model('Digestmodel');
					$this->Digestmodel->send_instant_alert(
						"Manual {$dept} Stock Adjusted",
						"Item: {$spec_label}\nOld: " . number_format($old_wt, 2) . " Kg -> New: " . number_format($weight, 2) . " Kg" . ($remarks !== '' ? "\nRemarks: {$remarks}" : ""),
						intval($this->session->userdata('company_id')) ?: 1
					);
				} catch (Throwable $e) {}
			}
			echo "Update";
		}
		else
		{
			// If adding new stock for a product+dept+grade that already exists, merge (ADD) instead of creating duplicate row
			$existing = null;
			if ($product_id > 0) {
				$existing = $this->db->get_where('stock', array(
					'stock_dept' => $dept,
					'product_id' => $product_id,
					'grade_id' => $grade_id
				))->row_array();
			} elseif ($spec_label !== '') {
				$existing = $this->db->get_where('stock', array(
					'stock_dept' => $dept,
					'product_id' => 0,
					'spec_label' => $spec_label,
					'grade_id' => $grade_id
				))->row_array();
			}

			if (!empty($existing)) {
				$new_wt = max(0, round(floatval($existing['weight']) + $weight, 2));
				$new_coils = max(0, intval($existing['no_of_coils']) + $no_of_coils);
				$this->db->update('stock', array(
					'spec_label' => $spec_label,
					'size' => ($size !== '' ? $size : $existing['size']),
					'dia' => ($dia !== '' ? $dia : $existing['dia']),
					'spool_coil' => $spool_coil,
					'weight' => $new_wt,
					'no_of_coils' => $new_coils,
					'unit' => $unit,
					'update_by' => $user_email,
					'update_date' => $today
				), array('stock_id' => $existing['stock_id']));
			} else {
				$data['save_by'] = $user_email;
				$data['save_date'] = $today;
				$data['update_by'] = 0;
				$data['update_date'] = '0000-00-00 00:00:00';
				$this->db->insert('stock', $data);
			}

			if ($weight > 0 || $no_of_coils > 0) {
				$this->db->insert('stock_inout', array(
					'inout' => 'IN',
					'in_from' => 'Direct Entry',
					'out_to' => $dept,
					'entry_date' => date('Y-m-d'),
					'product_id' => $product_id,
					'spec_label' => $spec_label,
					'stock_dept' => $dept,
					'size' => $size,
					'dia' => $dia,
					'oil' => $oil,
					'spool_coil' => $spool_coil,
					'grade_id' => $grade_id,
					'product_type_id' => $category_id,
					'no_of_coils' => $no_of_coils,
					'weight' => $weight,
					'unit' => $unit,
					'remarks' => $remarks !== '' ? $remarks : ('Direct stock added to ' . $dept),
					'save_by' => $user_email,
					'save_date' => $today,
					'update_by' => 0,
					'update_date' => '0000-00-00 00:00:00'
				));
			}
			echo "Save";
		}
	}


	//FG stock_inout list
	//store->stock->inout->show
	public function stockinoutlist()
	{
		if (!$this->input->is_ajax_request() && !isset($_REQUEST['search1']) && !isset($_REQUEST['standalone'])) {
			redirect('Welcome/home?Store/stockinoutlist');
			return;
		}
		$this->Storemodel->ensure_stock_inout_table();
		$this->Storemodel->consolidate_duplicate_stock_rows();
		$result['grade']=$this->Base->get_all_grade();
		$result['unit']=$this->Base->get_all_unit();
		$result['products'] = $this->db->select('product_id, name, size, outer_dia_1, unit_id, category_id, product_type')
			->from('product')
			->where('status !=', 'Delete')
			->order_by('name', 'ASC')
			->get()->result_array();
		
		if(isset($_REQUEST['search1']))
		{
			$where = "";
			if(!empty($_REQUEST['dept']) && strtoupper(trim((string)$_REQUEST['dept'])) !== 'ALL'){
				$dept = $this->db->escape_str(trim((string)$_REQUEST['dept']));
				$where .= " AND A.stock_dept = '$dept' ";
			}
			if(!empty($_REQUEST['inout'])){
				$inout = $this->db->escape_str(trim((string)$_REQUEST['inout']));
				$where .= " AND A.inout = '$inout' ";
			}
			if(!empty($_REQUEST['in_from'])){
				$in_from = $this->db->escape_str(trim((string)$_REQUEST['in_from']));
				$where .= " AND (A.in_from = '$in_from' OR A.out_to = '$in_from') ";
			}
			if(!empty($_REQUEST['size'])){
				$size = intval($_REQUEST['size']);
				$where .= " AND A.product_id = $size ";
			}
			if(!empty($_REQUEST['dia'])){
				$dia = $this->db->escape_like_str(trim((string)$_REQUEST['dia']));
				$where .= " AND (A.dia LIKE '%$dia%' OR A.size LIKE '%$dia%' OR A.spec_label LIKE '%$dia%' OR P.name LIKE '%$dia%') ";
			}
			if(!empty($_REQUEST['oil'])){
				$oil = $this->db->escape_str(trim((string)$_REQUEST['oil']));
				$where .= " AND A.spool_coil = '$oil' ";
			}
			if(!empty($_REQUEST['grade'])){
				$grade = intval($_REQUEST['grade']);
				$where .= " AND A.grade_id = $grade ";
			}
			if(!empty($_REQUEST['unit'])){
				$unit = intval($_REQUEST['unit']);
				$where .= " AND A.unit = $unit ";
			}
			if(!empty($_REQUEST['search_date1']) && !empty($_REQUEST['search_date2']))
			{
				$search_date1 = $this->Base->change_date_ymd($_REQUEST['search_date1']);
				$search_date2 = $this->Base->change_date_ymd($_REQUEST['search_date2']);
				$where .= " AND A.entry_date BETWEEN '$search_date1' AND '$search_date2' ";
			}
			
			$where .= " ORDER BY A.entry_date DESC, A.stock_inout_id DESC ";
			$result['res2'] = $this->Storemodel->get_all_inout_stock_with_search($where);
			$this->load->view('stock/inout/show_table',$result);
		}
		else
		{
			$from_date = date('Y-m-01');
			$to_date   = date('Y-m-d');
			$result['from_date'] = date('01-m-Y');
			$result['to_date']   = date('d-m-Y');
			$where = " AND A.entry_date BETWEEN '$from_date' AND '$to_date' ORDER BY A.entry_date DESC, A.stock_inout_id DESC ";
			$result['res2'] = $this->Storemodel->get_all_inout_stock_with_search($where);
			$this->load->view('stock/inout/show',$result);
		}
	}//function close

	
	
	public function receive_stock_save()
	{
		$this->Storemodel->ensure_stock_inout_table();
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
		$this->Storemodel->ensure_stock_inout_table();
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
		$sel_month = isset($_REQUEST['month']) && intval($_REQUEST['month']) >= 1 && intval($_REQUEST['month']) <= 12
			? intval($_REQUEST['month'])
			: intval(date('m'));
		$sel_year = isset($_REQUEST['year']) && intval($_REQUEST['year']) >= 2020 && intval($_REQUEST['year']) <= 2035
			? intval($_REQUEST['year'])
			: intval(date('Y'));
		$sel_ptype = isset($_REQUEST['product_type']) ? trim((string)$_REQUEST['product_type']) : 'All';
		if (!in_array($sel_ptype, array('All', 'RM', 'Consumable', 'FG', 'Other'), true)) {
			$sel_ptype = 'All';
		}
		$sel_cat = isset($_REQUEST['category_id']) ? intval($_REQUEST['category_id']) : 0;

		$first_date = sprintf('%04d-%02d-01', $sel_year, $sel_month);
		$last_date  = date('Y-m-t', strtotime($first_date));

		$three_months_start = date('Y-m-d', strtotime('-3 month', strtotime($first_date)));
		$three_months_end   = date('Y-m-d', strtotime('-1 day', strtotime($first_date)));
		$last_month_start   = date('Y-m-d', strtotime('-1 month', strtotime($first_date)));
		$last_month_end     = date('Y-m-d', strtotime('-1 day', strtotime($first_date)));

		// 1. Fetch 3 Month issue sums
		$query_3m = $this->db->query("
			SELECT A.product_id, SUM(A.issuequnt) AS qty
			FROM indent_store_req_details AS A
			LEFT JOIN indent_store_req AS B ON B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN ? AND ? AND COALESCE(B.stage, 2) != 9
			GROUP BY A.product_id
		", array($three_months_start, $three_months_end))->result_array();
		$map_3m = array();
		foreach ($query_3m as $row) $map_3m[intval($row['product_id'])] = floatval($row['qty']);

		// 2. Fetch Last Month issue sums
		$query_1m = $this->db->query("
			SELECT A.product_id, SUM(A.issuequnt) AS qty
			FROM indent_store_req_details AS A
			LEFT JOIN indent_store_req AS B ON B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN ? AND ? AND COALESCE(B.stage, 2) != 9
			GROUP BY A.product_id
		", array($last_month_start, $last_month_end))->result_array();
		$map_1m = array();
		foreach ($query_1m as $row) $map_1m[intval($row['product_id'])] = floatval($row['qty']);

		// 3. Fetch Selected Month issues per date
		$query_curr = $this->db->query("
			SELECT A.product_id, B.entry_date, SUM(A.issuequnt) AS qty
			FROM indent_store_req_details AS A
			LEFT JOIN indent_store_req AS B ON B.indent_store_req_id = A.indent_store_req_id
			WHERE B.entry_date BETWEEN ? AND ? AND COALESCE(B.stage, 2) != 9
			GROUP BY A.product_id, B.entry_date
		", array($first_date, $last_date))->result_array();
		$map_curr = array();
		$map_curr_totals = array();
		foreach ($query_curr as $row) {
			$pid = intval($row['product_id']);
			$map_curr[$pid][$row['entry_date']] = floatval($row['qty']);
			if (!isset($map_curr_totals[$pid])) $map_curr_totals[$pid] = 0.0;
			$map_curr_totals[$pid] += floatval($row['qty']);
		}

		// 4. Fetch Current Store Stock
		$query_stock = $this->db->query("
			SELECT product_id, SUM(COALESCE(recive_stock_level, 0)) AS stock
			FROM product_stock
			WHERE COALESCE(status, 0) = 0
			GROUP BY product_id
		")->result_array();
		$map_stock = array();
		foreach ($query_stock as $row) $map_stock[intval($row['product_id'])] = floatval($row['stock']);

		// 5. Fetch active products with category & unit
		$products = $this->db->query("
			SELECT P.product_id, P.name, P.reorder, P.economic, P.max_level,
			       P.product_type, P.category_id, P.row_mat_puc, P.con_mat_puc,
			       COALESCE(C.name, 'Uncategorized') AS category_name,
			       COALESCE(U.name, '') AS unit_name
			FROM product P
			LEFT JOIN category C ON C.category_id = P.category_id
			LEFT JOIN unit U ON U.unit_id = P.unit_id
			WHERE P.status = 'Active'
			ORDER BY P.name ASC
		")->result_array();

		$period = new DatePeriod(
			new DateTime($first_date),
			new DateInterval('P1D'),
			(new DateTime($last_date))->modify('+1 day')
		);
		$dates_list = array();
		foreach ($period as $date_val) $dates_list[] = $date_val->format('Y-m-d');
		$days_in_period = max(1, count($dates_list));

		$rows = array();
		$type_counts = array('All' => 0, 'RM' => 0, 'Consumable' => 0, 'FG' => 0, 'Other' => 0);
		$kpi = array('skus' => 0, 'month_issued' => 0.0, 'curr_stock' => 0.0, 'alerts' => 0);

		foreach ($products as $p) {
			$pid = intval($p['product_id']);
			$pt_raw = strtoupper(trim((string)($p['product_type'] ?? '')));
			if ($pt_raw === 'RM' || $pt_raw === 'RAW MATERIAL' || intval($p['row_mat_puc']) === 1) {
				$norm_type = 'RM';
			} elseif ($pt_raw === 'FG' || $pt_raw === 'FINISHED GOODS') {
				$norm_type = 'FG';
			} elseif ($pt_raw === 'CONSUMABLE' || intval($p['con_mat_puc']) === 1) {
				$norm_type = 'Consumable';
			} else {
				$norm_type = 'Other';
			}

			$type_counts['All']++;
			$type_counts[$norm_type]++;

			if ($sel_ptype !== 'All' && $norm_type !== $sel_ptype) continue;
			if ($sel_cat > 0 && intval($p['category_id']) !== $sel_cat) continue;

			$three_month_avg = isset($map_3m[$pid]) ? round($map_3m[$pid] / 3, 2) : 0.00;
			$last_month_qty  = isset($map_1m[$pid]) ? round($map_1m[$pid], 2) : 0.00;
			$current_total   = isset($map_curr_totals[$pid]) ? round($map_curr_totals[$pid], 2) : 0.00;
			$current_stock   = isset($map_stock[$pid]) ? round($map_stock[$pid], 2) : 0.00;

			$diff = $current_total - $three_month_avg;
			if ($three_month_avg > 0) {
				$change_pct = round(($diff / $three_month_avg) * 100, 1);
				$comparison_text  = ($diff > 0) ? ("+$change_pct%") : ("$change_pct%");
				$comparison_state = ($diff > 0) ? 'up' : 'down';
			} else {
				$comparison_text  = ($current_total > 0) ? 'New' : 'Normal';
				$comparison_state = ($current_total > 0) ? 'up' : 'flat';
			}

			$daily_avg = ($three_month_avg > 0) ? ($three_month_avg / 30) : (($current_total > 0) ? ($current_total / $days_in_period) : 0.0);
			$days_left = ($daily_avg > 0) ? round($current_stock / $daily_avg, 1) : 'N/A';

			$reorder_level = floatval($p['reorder']);
			$is_days_low   = ($days_left !== 'N/A' && $days_left < 7);
			$is_stock_low  = ($reorder_level > 0 && $current_stock <= $reorder_level);

			if ($is_days_low && $is_stock_low) {
				$reorder_status = 'critical';
				$badge_text     = 'CRITICAL';
			} elseif ($is_stock_low) {
				$reorder_status = 'low_stock';
				$badge_text     = 'LOW STOCK';
			} elseif ($is_days_low) {
				$reorder_status = 'low_days';
				$badge_text     = 'LOW DAYS';
			} else {
				$reorder_status = 'safe';
				$badge_text     = 'SAFE';
			}

			$kpi['skus']++;
			$kpi['month_issued'] += $current_total;
			$kpi['curr_stock']   += $current_stock;
			if ($reorder_status !== 'safe') $kpi['alerts']++;

			$rows[] = array(
				'product_id'       => $pid,
				'name'             => $p['name'],
				'product_type'     => $norm_type,
				'category_id'      => intval($p['category_id']),
				'category_name'    => $p['category_name'],
				'unit_name'        => $p['unit_name'],
				'reorder'          => $reorder_level,
				'economic'         => floatval($p['economic']),
				'max_level'        => floatval($p['max_level']),
				'three_month_avg'  => $three_month_avg,
				'last_month_qty'   => $last_month_qty,
				'current_total'    => $current_total,
				'comparison_text'  => $comparison_text,
				'comparison_state' => $comparison_state,
				'current_stock'    => $current_stock,
				'days_left'        => $days_left,
				'reorder_status'   => $reorder_status,
				'badge_text'       => $badge_text,
				'daily_issues'     => isset($map_curr[$pid]) ? $map_curr[$pid] : array(),
			);
		}

		$result = array(
			'rows'                  => $rows,
			'dates_list'            => $dates_list,
			'categories'            => $this->Base->get_all_category(),
			'selected_month'        => $sel_month,
			'selected_year'         => $sel_year,
			'selected_product_type' => $sel_ptype,
			'selected_category_id'  => $sel_cat,
			'month_label'           => date('F Y', strtotime($first_date)),
			'type_counts'           => $type_counts,
			'kpi'                   => $kpi,
		);
		$this->load->view('store/issue/consumption_report', $result);
	}

}//close class
