<?php
class Storemodel extends CI_Model
{
    
    // Resolve product_grade.id from explicit grade_id OR product name / text hint (SS G304, GI 38B/51A/52B/62A/62B)
    public function resolve_grade_id_from_product($product_id = 0, $grade_id = '', $text_hint = '')
    {
        // Load active grade lookup map once per request
        static $grade_map = null;
        static $id_to_name = null;
        if ($grade_map === null) {
            $grade_map = array();
            $id_to_name = array();
            $rows = $this->db->query("SELECT id, name FROM product_grade ORDER BY FIELD(status,'Active','Deactive'), id ASC")->result_array();
            foreach ($rows as $gr) {
                $gid_i = (int)$gr['id'];
                $k = strtoupper(trim((string)$gr['name']));
                $id_to_name[$gid_i] = $k;
                if ($k !== '' && !isset($grade_map[$k])) {
                    $grade_map[$k] = $gid_i;
                }
            }
        }

        // First check if the product itself carries a specific wire grade (G304, 38B, 51A, 52B, 62A, 62B) in its SKU name
        $pid = (int)$product_id;
        $prod_specific_gid = 0;
        $prow = null;
        if ($pid > 0) {
            $prow = $this->db->select('name, details, product_type')->get_where('product', array('product_id' => $pid))->row_array();
            if (!empty($prow['name'])) {
                $p_up = strtoupper(trim((string)$prow['name']));
                foreach (array('G304', 'G316', '38B', '51A', '52A', '52B', '62A', '62B') as $sp_code) {
                    if (isset($grade_map[$sp_code]) && preg_match('/\b' . preg_quote($sp_code, '/') . '\b/', $p_up)) {
                        $prod_specific_gid = $grade_map[$sp_code];
                        break;
                    }
                }
            }
        }

        $grade_raw = trim((string)$grade_id);
        if (is_numeric($grade_raw) && (int)$grade_raw > 0) {
            $passed_gid = (int)$grade_raw;
            $passed_gname = isset($id_to_name[$passed_gid]) ? $id_to_name[$passed_gid] : '';
            // If product is a grade-specific RM wire (e.g. GI 0.370 62A -> grade 1) but caller passed generic family 'GI' or 'SS' (e.g. BOM grade 89), use the product's real grade so WIP rows never split!
            if ($prod_specific_gid > 0 && in_array($passed_gname, array('GI', 'SS', 'HCW', 'COMMERCIAL'), true)) {
                return $prod_specific_gid;
            }
            return $passed_gid;
        }
        if ($prod_specific_gid > 0) {
            return $prod_specific_gid;
        }

        $haystacks = array();
        if ($grade_raw !== '' && strtoupper($grade_raw) !== 'NONE') {
            $haystacks[] = strtoupper($grade_raw);
        }
        if (trim((string)$text_hint) !== '') {
            $haystacks[] = strtoupper(trim((string)$text_hint));
        }
        if (!empty($prow['name'])) $haystacks[] = strtoupper(trim((string)$prow['name']));
        if (!empty($prow['details'])) $haystacks[] = strtoupper(trim((string)$prow['details']));

        $known_codes = array_keys($grade_map);
        usort($known_codes, function($a, $b) { return strlen($b) - strlen($a); });
        foreach ($haystacks as $h) {
            if (isset($grade_map[$h])) {
                return $grade_map[$h];
            }
            foreach ($known_codes as $code) {
                if (strlen($code) < 2) continue;
                if (preg_match('/\b' . preg_quote($code, '/') . '\b/', $h)) {
                    return $grade_map[$code];
                }
            }
            // SS without explicit grade defaults to G304
            if (preg_match('/\bSS\b/', $h) && isset($grade_map['G304'])) {
                return $grade_map['G304'];
            }
        }

        return 0;
    }

    //update_stock
    public function update_stock($task,$comment,$value)
	{
        $today=date("Y-m-d H:i:s");
        $user_email=(string)($this->session->userdata('login_emp_id') ?: ($this->session->userdata('login_username') ?: '0'));
        
        if(!empty($value[0])){$product_id = (int)$value[0];}else{$product_id = '';}
        if(!empty($value[1])){$lotno = trim((string)$value[1]);}else{$lotno = '';}
        if(!empty($value[2])){$grade = trim((string)$value[2]);}else{$grade = '';}
        if(!empty($value[3])){$qty = round(floatval($value[3]), 2);}else{$qty = 0.0;}
        if(!empty($value[4])){$cost = round(floatval($value[4]), 2);}else{$cost = 0.0;}
        if(!empty($value[5])){$pkg = (int)round(floatval($value[5]));}else{$pkg = 0;}
        if(!empty($value[6])){$status = (int)$value[6];}else{$status = 0;}
        
        if(!empty($product_id) and $product_id>0)
        {
            // Auto-resolve grade from product name (e.g. SS 0.30 G304 -> G304, GI 0.30 38B -> 38B)
            $resolved_grade = $this->resolve_grade_id_from_product($product_id, $grade);
            if ($grade === '' && $resolved_grade > 0) {
                $grade = (string)$resolved_grade;
            }

            if (empty($lotno) && empty($grade)) {
                $existing_stock = $this->db->order_by('recive_stock_level', 'DESC')
                                           ->get_where('product_stock', array('product_id' => $product_id))
                                           ->row_array();
                if (!empty($existing_stock)) {
                    $lotno = $existing_stock['lotno'];
                    $grade = $existing_stock['product_grade_id'];
                }
            } elseif (empty($lotno)) {
                $existing_stock = $this->db->order_by('recive_stock_level', 'DESC')
                                           ->get_where('product_stock', array('product_id' => $product_id, 'product_grade_id' => $grade))
                                           ->row_array();
                if (empty($existing_stock) && $task === "SUB") {
                    // Fallback to legacy empty-grade row when deducting stock
                    $existing_stock = $this->db->order_by('recive_stock_level', 'DESC')
                                               ->get_where('product_stock', array('product_id' => $product_id))
                                               ->row_array();
                    if (!empty($existing_stock)) {
                        $grade = $existing_stock['product_grade_id'];
                    }
                }
                if (!empty($existing_stock)) {
                    $lotno = $existing_stock['lotno'];
                }
            }
            //check product is exits or not
            $res = $this->get_stock_product_lot_grade($product_id,$lotno,$grade);
            if (empty($res) && $lotno !== '' && ($task === "SUB" || ($task === "ADD" && stripos((string)$comment, 'Reversed') !== false))) {
                // If deducting (or reversing a prior deduction) against legacy/fallback lot stock, match largest row for this product/grade
                $fb_stock = $this->db->order_by('recive_stock_level', 'DESC')
                                     ->get_where('product_stock', array('product_id' => $product_id, 'product_grade_id' => $grade))
                                     ->row_array();
                if (empty($fb_stock)) {
                    $fb_stock = $this->db->order_by('recive_stock_level', 'DESC')
                                         ->get_where('product_stock', array('product_id' => $product_id))
                                         ->row_array();
                }
                if (!empty($fb_stock) && ($task === "ADD" || floatval($fb_stock['recive_stock_level']) > 0)) {
                    $lotno = $fb_stock['lotno'];
                    $grade = $fb_stock['product_grade_id'];
                    $res = array($fb_stock);
                }
            }
            if(!empty($res) and $res[0]['product_stock_id']>0)
            {
                    //update stock
                        //old stock details
                        $product_stock_id = $res[0]['product_stock_id'];
                        $old_qty = round(floatval($res[0]['recive_stock_level']), 2);
                        $old_cost = round(floatval($res[0]['recive_stock_level_cost']), 2);
                        $old_pkg = (int)round(floatval($res[0]['pkg']));
                        
                        //task action
                        if($task == "ADD")
                        {
                            $now_qty = round($old_qty + $qty, 2); 
                            $now_cost = round($old_cost + $cost, 2); 
                            $now_pkg = (int)round($old_pkg + $pkg);
                        }
                        elseif($task == "SUB")
                        {
                            $now_qty = round($old_qty - $qty, 2); 
                            $now_cost = round($old_cost - $cost, 2); 
                            $now_pkg = (int)round($old_pkg - $pkg); 
                            
                        }
                        else
                        {
                            $now_qty = round($qty, 2);
                            $now_cost = round($cost, 2);
                            $now_pkg = (int)$pkg;
                        }
                        
                        if($now_qty < 0){$now_qty = 0.0;}
                        if($now_cost < 0){$now_cost = 0.0;}
                        if($now_pkg < 0){$now_pkg = 0;}

                        //updating stock table
                        $data=array(
                            'recive_stock_level'=>number_format($now_qty, 2, '.', ''),
                            'recive_stock_level_cost'=>number_format($now_cost, 2, '.', ''),
                            'pkg'=>"$now_pkg",
                            'status'=>"$status",
                            'update_by'=>"$user_email",
                            'update_date'=>"$today",
                        );
                        $where = array('product_id'=>"$product_id",'lotno'=>"$lotno",'product_grade_id'=>"$grade",);
                        $this->db->update('product_stock',$data,$where);
                       
            }
            else
            {
                    //new entry in stock (never allow negative values; SUB without existing stock stays at 0)
                    if ($task == "SUB") {
                        $now_qty = 0.0;
                        $now_cost = 0.0;
                        $now_pkg = 0;
                    } else {
                        $now_qty = max(0, round((float)$qty, 2));
                        $now_cost = max(0, round((float)$cost, 2));
                        $now_pkg = max(0, (int)$pkg);
                    }

                    $data=array(
                        'product_id'=>"$product_id",
                        'lotno'=>"$lotno",
                        'product_grade_id'=>"$grade",
                        'recive_stock_level'=>number_format($now_qty, 2, '.', ''),
                        'recive_stock_level_cost'=>number_format($now_cost, 2, '.', ''),
                        'pkg'=>"$now_pkg",
                        'status'=>"$status",
                        'save_by'=>"$user_email",
                        'save_date'=>"$today",
                        'update_by'=>"$user_email",
                        'update_date'=>"$today",
                    );
                    $this->db->insert('product_stock', $data);
                    $product_stock_id = intval($this->db->insert_id());
            }// if(!empty($res) and $res[0]['product_stock_id ']>0){


            //---------------stock history
            $data=array(
                'product_stock_id'=>"$product_stock_id",
                'task_status'=>"$task",
                'comment_status'=>"$comment",
                'product_id'=>"$product_id",
                'lotno'=>"$lotno",
                'product_grade_id'=>"$grade",
                'recive_stock_level'=>number_format($now_qty, 2, '.', ''),
                'recive_stock_level_cost'=>number_format($now_cost, 2, '.', ''),
                'pkg'=>"$now_pkg",
                'status'=>"$status",
                'save_by'=>"$user_email",
                'save_date'=>"$today",
            );
            $this->db->insert('product_stock_his', $data);

        }
        else
        {
            echo "Product not found while updateing stock.";
            exit;
        }//product not found
    }//function close
    
    
    
    
    
    
    //-------------------------------------------------------rec stock from invoice
	public function get_rec_qty_from_bill($id,$first_date,$last_date)
	{
        $sql = "SELECT sum(net) qty FROM product_invoice_entry_details WHERE product_id='$id' and invoice_date between '$first_date' and '$last_date'    ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //-------------------------------------------------------issue stock from invoice
	public function get_issue_qty_from_bill($id,$first_date,$last_date)
	{
        $sql = "SELECT sum(A.issuequnt) qty 
                FROM indent_store_req_details as A 
                LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
                WHERE A.product_id='$id' and B.entry_date between '$first_date' and '$last_date'    ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //-------------------------------------------------------issue dept stock from invoice 
	public function get_issue_qty_from_bill_dept_wise($id,$first_date,$last_date,$dept)
	{
       if($dept == 'Other')
       {
            $sql = "SELECT sum(A.issuequnt) qty 
            FROM indent_store_req_details as A 
            LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
            WHERE A.product_id='$id' and B.dept not in (5,6,28,29,31,32) and B.entry_date between '$first_date' and '$last_date'    ";
       }
       else
       {
            $sql = "SELECT sum(A.issuequnt) qty 
            FROM indent_store_req_details as A 
            LEFT JOIN indent_store_req as B on B.indent_store_req_id = A.indent_store_req_id
            WHERE A.product_id='$id' and B.dept = '$dept' and B.entry_date between '$first_date' and '$last_date'    ";
       }
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    
    
    
    
    //-------------------------------------------------------get
    //get total stock qty with product id
	public function get_stock_product_id($id)
	{
        $sql = "SELECT sum(recive_stock_level) total_qty,sum(recive_stock_level_cost) total_amt,sum(pkg) total_pkg FROM product_stock WHERE product_id='$id'";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get total stock qty with product id, date
	public function item_details($id,$date)
	{
      $search_date = $this->Base->change_date_ymd($date);
      $month = $this->Base->change_date_into_month($date);
      $year = $this->Base->change_date_into_year($date);
      $first_date = $this->Base->get_first_full_date_of_month_ymd($month,$year);
      $last_date = $this->Base->get_last_full_date_of_month_ymd($month,$year);
    
        //current stock
        $out = $this->get_stock_product_id($id);
        $current_stock = $out[0]['total_qty'];
      
        
        //rec this month
        $out2 = $this->get_rec_qty_from_bill($id,$first_date,$last_date);
        $rec_this_month = (float)$out2[0]['qty'];
        
        //issue this month
        $out3 = $this->get_issue_qty_from_bill($id,$first_date,$last_date);
        $issue_this_month = (float)$out3[0]['qty'];
        
        //monthly opening balance
        $monthly_openning_balance = round($current_stock - $rec_this_month + $issue_this_month);


        //issue today
        $out4 = $this->get_issue_qty_from_bill($id,$search_date,$search_date);
        $issue_today = (float)$out4[0]['qty'];
        
        //rec today
        $out5 = $this->get_rec_qty_from_bill($id,$search_date,$search_date);
        $rec_today = (float)$out5[0]['qty'];

        //today opening balance
        $today_openning_balance = round($current_stock - $rec_today + $issue_today);

        //dept wise issue
        //ph
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,31);
        $ph_issue_today = (float)$out5[0]['qty'];
        //dry
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,6);
        $dry_issue_today = (float)$out5[0]['qty'];
        //min
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,28);
        $min_issue_today = (float)$out5[0]['qty'];
        //wet
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,5);
        $wet_issue_today = (float)$out5[0]['qty'];
        //GI
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,32);
        $gi_issue_today = (float)$out5[0]['qty'];
        //patt
        $out5 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,29);
        $patt_issue_today = (float)$out5[0]['qty'];
        //other dept
        $out6 = $this->get_issue_qty_from_bill_dept_wise($id,$search_date,$search_date,'Other');
        $other_issue_today = (float)$out6[0]['qty'];
           
        if($rec_this_month <1){$rec_this_month ='';}
        if($issue_this_month <1){$issue_this_month ='';}
        if($rec_today <1){$rec_today ='';}
        if($ph_issue_today <1){$ph_issue_today ='';}
        if($dry_issue_today <1){$dry_issue_today ='';}
        if($min_issue_today <1){$min_issue_today ='';}
        if($wet_issue_today <1){$wet_issue_today ='';}
        if($gi_issue_today <1){$gi_issue_today ='';}
        if($patt_issue_today <1){$patt_issue_today ='';}
        if($other_issue_today <1){$other_issue_today ='';}

        return $result  = array(
                        'current_stock' => $current_stock,
                        'rec_this_month' => $rec_this_month,
                        'issue_this_month' => $issue_this_month,
                        'monthly_openning_balance' => $monthly_openning_balance,
                        'issue_today' => $issue_today,
                        'rec_today' => $rec_today,
                        'today_openning_balance' => $today_openning_balance,
                        'ph_issue_today' => $ph_issue_today,
                        'dry_issue_today' => $dry_issue_today,
                        'min_issue_today' => $min_issue_today,
                        'wet_issue_today' => $wet_issue_today,
                        'gi_issue_today' => $gi_issue_today,
                        'patt_issue_today' => $patt_issue_today,
                        'other_issue_today' => $other_issue_today
                    );

    }//function close


    //get total sum stock qty with product id lotno or grade
    public function get_stock_qty_from_plg($product_id,$lotno,$grade)
	{
        $sql = "SELECT sum(recive_stock_level) as qty FROM product_stock WHERE product_id='$product_id' and lotno='$lotno' and product_grade_id='$grade' ";
        $query = $this->db->query($sql);
        $out = $query->result_array();
        if(!empty($out))
        {
            return $out[0]['qty'];
        }
        else{return 0;}
    }//function close


    //get total stock qty with product id lotno or grade
    public function get_stock_product_lot_grade($product_id,$lotno,$grade)
	{
        $sql = "SELECT * FROM product_stock WHERE product_id='$product_id' and lotno='$lotno' and product_grade_id='$grade' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    //-------get grade list form product id
    public function get_all_grade_list_with_product_id($product_id)
	{
        $sql = "SELECT  A.product_grade_id,sum(A.recive_stock_level) as qty,B.name as bname 
        FROM product_stock as A 
        LEFT JOIN product_grade as B ON A.product_grade_id = B.id
        WHERE A.product_id='$product_id' and recive_stock_level>'0'  GROUP BY A.product_grade_id ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //-------get lotno list form product id (no join fan-out!)
    public function get_all_lotno_list_with_product_id($product_id)
	{
        $pid = (int)$product_id;
        $sql = "SELECT A.lotno, A.product_grade_id, A.qty, A.pkg, S.name AS sname, B.invoice_date
                FROM (
                    SELECT product_id, lotno, MAX(product_grade_id) AS product_grade_id,
                           ROUND(SUM(recive_stock_level), 2) AS qty,
                           ROUND(SUM(COALESCE(pkg, 0)), 2) AS pkg
                    FROM product_stock
                    WHERE product_id = '$pid' AND recive_stock_level > 0
                    GROUP BY product_id, lotno
                ) AS A
                LEFT JOIN (
                    SELECT D.product_id, D.lotno,
                           MIN(COALESCE(I.invoice_date, D.invoice_date)) AS invoice_date,
                           MAX(COALESCE(I.supplier_id, D.supplier_id)) AS supplier_id
                    FROM product_invoice_entry_details D
                    LEFT JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                    WHERE D.product_id = '$pid' AND COALESCE(D.lotno, '') != ''
                    GROUP BY D.product_id, D.lotno
                ) AS B ON B.lotno = A.lotno AND B.product_id = A.product_id
                LEFT JOIN supplier AS S ON S.id = B.supplier_id
                ORDER BY (CASE WHEN COALESCE(A.lotno, '') = '' THEN 1 ELSE 0 END) ASC, B.invoice_date ASC, A.lotno ASC";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    
    
    //next stroe issue slip no
	public function get_next_issue_slip_no()
	{
		$sql = "SELECT indent_store_req_id FROM indent_store_req Where indent_store_req_id!='' ORDER BY indent_store_req_id DESC LIMIT 1   ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))
        {
            $next_no = ((int)$res[0]['indent_store_req_id'])+1;
        }
        else
        {
            $next_no = '01';
        }
        return $next_no;
    }//function close





    //stock search with category and product name GROUP BY
    public function get_all_product_form_store_with_search($search)
	{
        $sql="
					SELECT 
					A.product_stock_id, A.product_id, A.product_grade_id, A.lotno,
					SUM(A.recive_stock_level) as total_qty,
					SUM(A.recive_stock_level_cost) as total_cost,
					SUM(A.pkg) as total_pkg,
					MAX(A.update_date) as last_updated,
					P.name as pname, P.economic, P.reorder, P.max_level, P.details, P.size, P.no_of_days,
					P.product_type, P.hsn_code, P.brand, P.purchase_rate, P.sales_rate, P.status as prod_status,
					C.name as cname, C.category_id,
					U.name as uname,
					G.name as gname,
					COALESCE((
						SELECT SUM(GREATEST(0, CAST(PED.qunt AS DECIMAL(12,2)) - CAST(COALESCE(NULLIF(PED.rev_qunt, ''), '0') AS DECIMAL(12,2))))
						FROM po_entry_details PED
						INNER JOIN po_entry PE ON PE.po_id = PED.po_entry_id
						WHERE PED.product_id = A.product_id AND PED.stage = '0' AND PE.status = 'Active' AND PE.stage = '5' AND PE.invoice_entry_disable != 1
					), 0) AS pending_po_qty,
					COALESCE((
						SELECT SUM(CAST(PID.net AS DECIMAL(12,2)))
						FROM product_invoice_entry_details PID
						INNER JOIN product_invoice_entry PIE ON PIE.product_invoice_entry_id = PID.product_invoice_entry_id
						WHERE PID.product_id = A.product_id AND PIE.status = 'Active'
						  AND (P.save_date IS NULL OR P.save_date = '0000-00-00 00:00:00' OR PIE.save_date >= P.save_date)
					), 0) AS total_in_qty,
					COALESCE((
						SELECT SUM(CAST(IRD.issuequnt AS DECIMAL(12,2)))
						FROM indent_store_req_details IRD
						INNER JOIN indent_store_req IR ON IR.indent_store_req_id = IRD.indent_store_req_id
						WHERE IRD.product_id = A.product_id
						  AND (P.save_date IS NULL OR P.save_date = '0000-00-00 00:00:00' OR IR.entry_date >= DATE(P.save_date))
					), 0) AS total_out_qty
					FROM product_stock as A 
					INNER JOIN product as P ON P.product_id = A.product_id
					LEFT JOIN category C ON C.category_id = P.category_id
					LEFT JOIN unit U ON U.unit_id = P.unit_id
					LEFT JOIN product_grade G ON G.id = A.product_grade_id
					WHERE A.status = '0' $search 
				";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //batch fetch recent stock movement history keyed by product_id
    public function get_store_stock_history_map($product_ids)
    {
        $map = array();
        if (empty($product_ids) || !is_array($product_ids)) return $map;
        $clean = array();
        foreach ($product_ids as $pid) {
            $pid = (int)$pid;
            if ($pid > 0) $clean[] = $pid;
        }
        if (empty($clean)) return $map;
        $id_list = implode(',', array_unique($clean));
        $sql = "SELECT H.product_stock_his, H.product_id, H.task_status, H.comment_status, H.lotno,
                       H.recive_stock_level, H.recive_stock_level_cost, H.pkg, H.save_date
                FROM product_stock_his AS H
                INNER JOIN product AS P ON P.product_id = H.product_id
                WHERE H.product_id IN ($id_list)
                  AND (P.save_date IS NULL OR P.save_date = '0000-00-00 00:00:00' OR H.save_date >= DATE(P.save_date))
                ORDER BY H.product_stock_his DESC";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as $row) {
            $pid = $row['product_id'];
            if (!isset($map[$pid])) $map[$pid] = array();
            if (count($map[$pid]) < 10) {
                $map[$pid][] = $row;
            }
        }
        return $map;
    }//function close

    //batch fetch lot/grade breakdown rows from product_stock keyed by product_id
    public function get_store_lot_breakdown_map($product_ids)
    {
        $map = array();
        if (empty($product_ids) || !is_array($product_ids)) return $map;
        $clean = array();
        foreach ($product_ids as $pid) {
            $pid = (int)$pid;
            if ($pid > 0) $clean[] = $pid;
        }
        if (empty($clean)) return $map;
        $id_list = implode(',', array_unique($clean));
        $sql = "SELECT S.product_stock_id, S.product_id, S.lotno, S.product_grade_id, G.name as grade_name,
                       S.recive_stock_level, S.recive_stock_level_cost, S.pkg, S.update_date
                FROM product_stock AS S
                LEFT JOIN product_grade AS G ON G.id = S.product_grade_id
                WHERE S.status = '0' AND S.product_id IN ($id_list)
                ORDER BY S.recive_stock_level DESC, S.product_stock_id DESC";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as $row) {
            $map[$row['product_id']][] = $row;
        }
        return $map;
    }//function close

    // Batch fetch Incoming RM QC reconciliation (Pass / Deviation / Fail-Reject / Pending QC) keyed by product_id
    public function get_rm_qc_stock_reconciliation_map($product_ids)
    {
        $map = array();
        if (empty($product_ids) || !is_array($product_ids)) return $map;
        $clean = array();
        foreach ($product_ids as $pid) {
            $pid = (int)$pid;
            if ($pid > 0) $clean[] = $pid;
        }
        if (empty($clean)) return $map;
        $id_list = implode(',', array_unique($clean));

        // 1. Inspected RM QC totals
        $qrows = $this->db->query("
            SELECT product_id,
                   COALESCE(SUM(invoiced_qty), 0) AS qc_invoiced,
                   COALESCE(SUM(pass_qty), 0) AS qc_pass,
                   COALESCE(SUM(deviation_qty), 0) AS qc_dev,
                   COALESCE(SUM(reject_qty), 0) AS qc_fail,
                   COALESCE(SUM(posted_store_qty), 0) AS qc_posted
            FROM qc_rm_inspection
            WHERE status = 'Active' AND product_id IN ($id_list)
            GROUP BY product_id
        ")->result_array();
        foreach ($qrows as $qr) {
            $pid = (int)$qr['product_id'];
            $map[$pid] = array(
                'qc_invoiced'       => floatval($qr['qc_invoiced']),
                'qc_pass'           => floatval($qr['qc_pass']),
                'qc_dev'            => floatval($qr['qc_dev']),
                'qc_fail'           => floatval($qr['qc_fail']),
                'qc_posted'         => floatval($qr['qc_posted']),
                'qc_returned'       => 0.0,
                'qc_pending_return' => floatval($qr['qc_fail']),
                'return_refs'       => '',
                'qc_pending'        => 0.0,
            );
        }

        // 1b. Returned vs Pending-Return rejected coil breakdown
        $rrows = $this->db->query("
            SELECT Q.product_id,
                   COALESCE(SUM(CASE WHEN C.return_status = 'Returned' THEN C.coil_weight ELSE 0 END), 0) AS returned_qty,
                   COALESCE(SUM(CASE WHEN C.return_status != 'Returned' THEN C.coil_weight ELSE 0 END), 0) AS pend_ret_qty,
                   GROUP_CONCAT(DISTINCT CASE WHEN C.return_status = 'Returned' THEN CONCAT(
                       IF(C.return_challan_no != '', CONCAT('RGP:', C.return_challan_no), ''),
                       IF(C.debit_note_no != '', CONCAT(IF(C.return_challan_no != '', ' / ', ''), 'DN:', C.debit_note_no), '')
                   ) END SEPARATOR ', ') AS ret_refs
            FROM qc_rm_inspection_coils C
            INNER JOIN qc_rm_inspection Q ON Q.id = C.rm_qc_id
            WHERE Q.status = 'Active' AND C.qc_decision = 'Reject' AND Q.product_id IN ($id_list)
            GROUP BY Q.product_id
        ")->result_array();
        foreach ($rrows as $rr) {
            $pid = (int)$rr['product_id'];
            if (!isset($map[$pid])) {
                $map[$pid] = array('qc_invoiced'=>0.0,'qc_pass'=>0.0,'qc_dev'=>0.0,'qc_fail'=>0.0,'qc_posted'=>0.0,'qc_returned'=>0.0,'qc_pending_return'=>0.0,'return_refs'=>'','qc_pending'=>0.0);
            }
            $map[$pid]['qc_returned']       = floatval($rr['returned_qty']);
            $map[$pid]['qc_pending_return'] = floatval($rr['pend_ret_qty']);
            $map[$pid]['return_refs']       = trim((string)$rr['ret_refs'], ' ,');
        }

        // 2. Pending RM QC (invoiced with qc_check=1, not yet inspected in qc_rm_inspection)
        $prows = $this->db->query("
            SELECT D.product_id, COALESCE(SUM(CAST(D.net AS DECIMAL(12,2))), 0) AS pending_qty
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
            WHERE I.status = 'Active' AND D.qc_check = 1 AND Q.id IS NULL AND D.product_id IN ($id_list)
            GROUP BY D.product_id
        ")->result_array();
        foreach ($prows as $pr) {
            $pid = (int)$pr['product_id'];
            if (!isset($map[$pid])) {
                $map[$pid] = array('qc_invoiced'=>0.0,'qc_pass'=>0.0,'qc_dev'=>0.0,'qc_fail'=>0.0,'qc_posted'=>0.0,'qc_returned'=>0.0,'qc_pending_return'=>0.0,'return_refs'=>'','qc_pending'=>0.0);
            }
            $map[$pid]['qc_pending'] = floatval($pr['pending_qty']);
        }
        return $map;
    }



    //stock search with category and product name ------------------------WITH OUT GROUP BY
    public function get_all_product_form_store_with_search_without_group_by($search)
	{
        $sql="
					SELECT 
					
                    A.product_stock_id,A.product_id,A.product_grade_id,A.lotno,A.recive_stock_level,A.recive_stock_level_cost,A.pkg,A.status,
                    P.name as pname,P.product_type,P.economic,P.reorder,P.max_level,P.details,P.size,P.no_of_days,
					C.name as cname,C.category_id,
					U.name as uname
					
					FROM product_stock as A 
					
					LEFT JOIN product as P ON P.product_id = A.product_id
					LEFT JOIN category C ON C.category_id=P.category_id
					LEFT JOIN unit U ON U.unit_id=P.unit_id
					
					   
					WHERE 1=1 $search 
				";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    
    //get_compair_graph
	public function get_compair_graph($qty,$min,$re,$max)
	{
        if($qty>0 and $max>0)
        {
            $per = round(($qty/$max)*100);
            
            if( $qty<=$min)
            {
                $color =  "danger";
            }
            elseif($qty>$min and $qty<=$re)
            {
                $color =  "warning";
            }
            elseif($qty>$re and $qty<=$max)
            {
                $color =  "success";
            }
            elseif($qty>$max)
            {
                $color =  "info";
            }
        }
        else
        {
            $per = 0;
            $color =  "info";
        }
        
        return $data =array($per,$color);

    }//function close



































    //-------------------------------------------------------INDENT table REQUEST-------------------------------
    //get_store_req_slip_with_id
	public function get_store_req_slip_with_id($id)
	{
        $sql = "SELECT * FROM indent_store_req WHERE indent_store_req_id='$id'";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    //get_store_req_slip_details_with_id
	public function get_store_req_slip_details_with_id($id)
	{
        $sql = "SELECT * FROM indent_store_req_details WHERE indent_store_req_id='$id'";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


     //store indent  ------------------------WITH OUT GROUP BY
     public function store_indent_serach_query($search)
     {
         $sql="
                    SELECT 
                    A.details_id,
                    A.indent_store_req_id,
                    A.product_id,
                    A.lotno,
                    A.grade,
                    A.qunt as req_qty,
                    A.issuequnt,
                    A.amt,
                    A.pkg,
                    A.receivedby,
                    A.rowremrks,
                    B.entry_date,
                    B.indent_no,
                    B.indentor,
                    B.request_by,
                    B.stage,
                    B.issue_type,
                    B.purpose,
                    B.shift,
                    B.work_order_no,
                    B.comment,
                    B.dept,
                    B.mc_no,
                    B.save_date,
                    P.name as pname,
                    P.hsn_code,
                    P.product_type,
                    C.name as cname,
                    C.category_id,
                    U.name as unit_name,
                    D.name as dept_name,
                    M.name as mc_name,
                    E.first_name as indentor_name,
                    F.first_name as request_by_name,
                    H.first_name as receivedby_name,
                    G.name as grade_name

                    FROM indent_store_req_details as A 
                    
                    INNER JOIN indent_store_req as B ON B.indent_store_req_id = A.indent_store_req_id
                    LEFT JOIN product as P ON P.product_id = A.product_id
                    LEFT JOIN category C ON C.category_id=P.category_id
                    LEFT JOIN unit U ON U.unit_id=P.unit_id
                    LEFT JOIN department D ON D.department_id = B.dept
                    LEFT JOIN machine_list M ON M.mc_id = B.mc_no
                    
                    LEFT JOIN employee E ON E.emp_code = B.indentor
                    LEFT JOIN employee F ON F.emp_code = B.request_by
                    LEFT JOIN employee H ON H.emp_code = A.receivedby
                    
                    LEFT JOIN product_grade G ON G.id = A.grade
                    
                    WHERE 1=1 $search 
                 ";
         $query = $this->db->query($sql);
         return $query->result_array();
    }//function close


    //store->issue_list Dashboard
	public function issue_list_dashboard($search_date1,$search_date2,$avg_month)
	{
		$sql=" SELECT  P.name as product_name,	D.name as dept_name, C.name as category_name,
						SUM(A.issuequnt) as issue_qty,
						(
							SELECT SUM(sub.issuequnt)
							FROM indent_store_req_details AS sub
							LEFT JOIN indent_store_req AS sub_req ON sub_req.indent_store_req_id = sub.indent_store_req_id
							WHERE 
								sub.product_id = A.product_id
								AND sub_req.entry_date BETWEEN DATE_SUB('$search_date1', INTERVAL $avg_month MONTH) AND '$search_date1'
						) AS sum_issue_qty_3_months
                   
                    FROM indent_store_req_details as A 
                    
                    LEFT JOIN indent_store_req as B ON B.indent_store_req_id = A.indent_store_req_id
                    LEFT JOIN product as P ON P.product_id = A.product_id
                   	LEFT JOIN department D ON D.department_id = B.dept
                    LEFT JOIN category C ON C.category_id=P.category_id
                   	WHERE  B.entry_date between '$search_date1' and '$search_date2' GROUP BY A.product_id ORDER BY C.name,P.name
                 ";
        $query = $this->db->query($sql);
        return $query->result_array();
	}//function close

    
	//store->issue_list Dashboard
	public function issue_list_category_wise_issue($raw_data)
	{
			$category_data = [];
			$departments = [];

			foreach ($raw_data as $row) {
				$cat = $row['category_name'];
				$dept = $row['dept_name'];
				$issue = floatval($row['issue_qty']);
				$sum = floatval($row['sum_issue_qty_3_months']);

				// Collect unique departments
				if (!in_array($dept, $departments)) {
					$departments[] = $dept;
				}

				// Initialize category if not exists
				if (!isset($category_data[$cat])) {
					$category_data[$cat] = [
						'category' => $cat,
						'total_issue' => 0,
						'total_sum' => 0,
					];
				}

				// Sum total
				$category_data[$cat]['total_issue'] += $issue;
				$category_data[$cat]['total_sum'] += $sum;

				// Store department-wise issue
				if (!isset($category_data[$cat][$dept])) {
					$category_data[$cat][$dept] = 0;
				}
				$category_data[$cat][$dept] += $issue;
			}

			// Sort departments
			sort($departments);

			?>
				<div >
					<h4 class="mb-3">Product Issue From Store (Category wise)</h4>

					<table class="table table-bordered table-striped table-sm">
						<thead>
							<tr style="background-color:#eee">
								<th>S.No.</th>
								<th>Category</th>
								<th>3 Month Total</th>
                                <th>3 Month Avg</th>
								<th>Total Issue</th>
								<?php foreach ($departments as $dept): ?>
									<th><?= $dept ?></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php $sno = 1; foreach ($category_data as $cat => $data): ?>
								<tr>
									<td><?= $sno++ ?></td>
									<td><?= $data['category'] ?></td>
									<td><?= round($data['total_sum']) ?></td>
                                    <td><?= $avg = round($data['total_sum']/3) ?></td>
									<td <?= ($data['total_issue'] > $avg) ? 'style="color:red; font-weight:bold;"' : '' ?>>
										<?= round($data['total_issue']) ?>
									</td>
									<?php foreach ($departments as $dept): ?>
										<?php $val = isset($data[$dept]) ? $data[$dept] : 0; ?>
										<td><?= ($val > 0 ? $val : '') ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php
	}//function close

    //store->issue_list Dashboard
	public function issue_list_product_wise_issue($raw_data)
    {
        // Pivoting data
        $pivot = [];
        $departments = [];

        foreach ($raw_data as $row) {
            $product = $row['product_name'];
            $category = $row['category_name'];
            $dept = $row['dept_name'];
            $sum = round($row['sum_issue_qty_3_months'], 2);
            $qty = $row['issue_qty'];

            // Collect unique departments
            if (!in_array($dept, $departments)) {
                $departments[] = $dept;
            }

            // Initialize product entry
            if (!isset($pivot[$product])) {
                $pivot[$product] = [
                    'sum' => $sum,
                    'product' => $product,
                    'category' => $category,
                    'total' => 0
                ];
            }

            $pivot[$product][$dept] = $qty;
            $pivot[$product]['total'] += $qty;
        }

        // Sort departments alphabetically
        sort($departments);
        ?>

        <div >
            <h4 class="mb-3">Product Issue From Store </h4>

            <table class="table table-bordered table-striped table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>S.No.</th>
                        <th>Category</th>
                        <th>Product</th>
                        <th>3 Month Total</th>
                        <th>3 Month Avg</th>
                        <th>Total Issue</th>
                        <?php foreach ($departments as $dept): ?>
                            <th><?= htmlspecialchars($dept) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $sno = 1; ?>
                    <?php foreach ($pivot as $product => $data): ?>
                        <tr>
                            <td><?= $sno++ ?></td>
                            <td><?= htmlspecialchars($data['category']) ?></td>
                            <td><?= htmlspecialchars($data['product']) ?></td>
                            <td><?= round($data['sum']) ?></td>
                            <td><?= $avg = round($data['sum']/3) ?></td>
                            <td <?= ($data['total'] > $avg) ? 'style="color:red; font-weight:bold;"' : '' ?>>
                                <?= $data['total'] ?>
                            </td>
                            <?php foreach ($departments as $dept): ?>
                                <?php $val = isset($data[$dept]) ? $data[$dept] : 0; ?>
                                <td><?= ($val > 0 ? $val : '') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php
    } // function close


    
    
    
    
    
    
    //store issue form date to date on machine with amt
	public function issue_list_to_machine($mc_id,$from_date,$to_date)
	{
        $sql="  SELECT  count(B.indent_store_req_id) as total_slip, 
                        count(A.details_id) as total_item, 
                        sum(A.issuequnt) as qty, 
                        sum(A.amt) as amt, 
                        sum(A.pkg) as pkg
                FROM indent_store_req_details as A 
                LEFT JOIN indent_store_req as B ON B.indent_store_req_id = A.indent_store_req_id
                WHERE B.entry_date between '$from_date' and '$to_date' and B.mc_no = '$mc_id'
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
	}//function close


    





    //--------------------------------------------------------Stock
    public function get_qty_stock_with_search($search)
    {
        $sql="SELECT 
                    stock_id,no_of_coils,weight
                    FROM stock 
                    WHERE 1=1 $search 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //stock with search
    public function get_all_stock_with_search($search)
    {
        $sql="
                    SELECT 
                    A.stock_id,A.stock_dept,A.spec_label,A.size,A.dia,A.oil,A.spool_coil,A.grade_id,A.no_of_coils,A.weight,A.unit,
                    A.save_date,A.update_date,
                    P.product_id,P.name as pname,P.size as psize,P.product_type,P.hsn_code,
                    G.name as gname,
                    U.name as uname
                    FROM stock as A 
                    LEFT JOIN product P ON P.product_id=A.product_id
                    LEFT JOIN product_grade G ON G.id=A.grade_id
                    LEFT JOIN unit U ON U.unit_id=A.unit
                    WHERE 1=1 $search 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    public function get_all_stock_coils_weight_with_search($search)
    {
        $sql="  SELECT  SUM(A.no_of_coils) as no_of_coils,SUM(A.weight) as weight
                    FROM stock as A 
                    LEFT JOIN product P ON P.product_id=A.product_id
                    LEFT JOIN product_grade G ON G.id=A.grade_id
                    LEFT JOIN unit U ON U.unit_id=A.unit
                    WHERE 1=1 $search 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    private static $stock_inout_ready = false;

    /**
     * Auto-create stock_inout audit ledger table (and ensure modern Wire Rope columns exist)
     * so Store/stocklist, Store/stockinoutlist, WIP/FG production & dispatch never fail on fresh or legacy DBs.
     */
    public function ensure_stock_inout_table()
    {
        if (self::$stock_inout_ready) {
            return true;
        }
        self::$stock_inout_ready = true;

        $this->db->query("CREATE TABLE IF NOT EXISTS stock_inout (
            stock_inout_id INT(11) NOT NULL AUTO_INCREMENT,
            `inout` VARCHAR(10) NOT NULL DEFAULT '',
            in_from VARCHAR(80) NOT NULL DEFAULT '',
            out_to VARCHAR(80) NOT NULL DEFAULT '',
            entry_date DATE NULL DEFAULT NULL,
            product_id INT(11) NOT NULL DEFAULT 0,
            spec_label VARCHAR(255) NOT NULL DEFAULT '',
            stock_dept VARCHAR(20) NOT NULL DEFAULT 'FG',
            size VARCHAR(50) NOT NULL DEFAULT '',
            dia VARCHAR(30) NOT NULL DEFAULT '',
            oil VARCHAR(30) NOT NULL DEFAULT '',
            spool_coil VARCHAR(40) NOT NULL DEFAULT 'Coil',
            grade_id INT(11) NOT NULL DEFAULT 0,
            product_type_id INT(11) NOT NULL DEFAULT 0,
            no_of_coils INT(11) NOT NULL DEFAULT 0,
            weight DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            unit INT(11) NOT NULL DEFAULT 1,
            lot_no VARCHAR(100) NOT NULL DEFAULT '',
            remarks TEXT NULL,
            save_by VARCHAR(50) NOT NULL DEFAULT '',
            save_date DATETIME NULL DEFAULT NULL,
            update_by VARCHAR(50) NOT NULL DEFAULT '',
            update_date DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (stock_inout_id),
            KEY idx_si_dept_date (stock_dept, entry_date),
            KEY idx_si_prod_grade (product_id, grade_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Ensure modern columns exist if table came from an older ERP dump
        $cols = array();
        $res = $this->db->query("SHOW COLUMNS FROM stock_inout");
        if ($res) {
            foreach ($res->result_array() as $c) {
                $cols[strtolower($c['Field'])] = true;
            }
        }
        $add_cols = array(
            'product_id'      => "INT(11) NOT NULL DEFAULT 0 AFTER entry_date",
            'spec_label'      => "VARCHAR(255) NOT NULL DEFAULT '' AFTER product_id",
            'spool_coil'      => "VARCHAR(40) NOT NULL DEFAULT 'Coil' AFTER oil",
            'product_type_id' => "INT(11) NOT NULL DEFAULT 0 AFTER grade_id",
            'lot_no'          => "VARCHAR(100) NOT NULL DEFAULT '' AFTER unit",
            'remarks'         => "TEXT NULL AFTER lot_no",
            'update_by'       => "VARCHAR(50) NOT NULL DEFAULT '' AFTER save_date",
            'update_date'     => "DATETIME NULL DEFAULT NULL AFTER update_by",
        );
        foreach ($add_cols as $col => $def) {
            if (empty($cols[$col])) {
                $this->db->query("ALTER TABLE stock_inout ADD COLUMN `$col` $def");
            }
        }

        // Normalize any legacy negative stock balances to 0 (stock must never go below 0)
        $this->db->query("UPDATE stock SET weight = 0 WHERE CAST(weight AS DECIMAL(12,2)) < 0");
        $this->db->query("UPDATE stock SET no_of_coils = 0 WHERE CAST(no_of_coils AS SIGNED) < 0");
        $this->db->query("UPDATE product_stock SET recive_stock_level = 0 WHERE CAST(recive_stock_level AS DECIMAL(12,2)) < 0");
        $this->db->query("UPDATE product_stock SET pkg = 0 WHERE CAST(pkg AS SIGNED) < 0");
        return true;
    }

    //--------------------------------Stock In out
     //stock_inout with id
     public function get_stockinout_id($id)
     {
         $this->ensure_stock_inout_table();
         $sql = "SELECT A.*,P.product_id,P.name as pname,P.size as psize FROM stock_inout as A  
         LEFT JOIN product P ON P.product_id=A.product_id
         WHERE A.stock_inout_id ='$id'";
         $query = $this->db->query($sql);
         return $query->result_array();
     }//function close

     //stock with search
    public function get_all_inout_stock_with_search($search)
    {
        $this->ensure_stock_inout_table();
        $sql="
                    SELECT 
                    A.stock_inout_id,A.inout,A.in_from,A.out_to,A.entry_date,A.stock_dept,A.spec_label,A.size,A.dia,A.oil,A.spool_coil,A.grade_id,A.no_of_coils,A.weight,A.unit,A.lot_no,A.remarks,A.save_date,
                    P.product_id,P.name as pname,P.size as psize,
                    G.name as gname,
                    U.name as uname
                    FROM stock_inout as A 
                    LEFT JOIN product P ON P.product_id=A.product_id
                    LEFT JOIN product_grade G ON G.id=A.grade_id
                    LEFT JOIN unit U ON U.unit_id=A.unit
                    WHERE 1=1 $search 
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    /**
     * Consolidate duplicate WIP / FG rows in `stock` table (e.g. when the same RM product GI 0.370 62A
     * had one row in 'Bobbin' with BOM grade_id=89 and another row in 'Coil' with grade_id=1).
     */
    public function consolidate_duplicate_stock_rows($product_id = 0, $dept = '')
    {
        if (!$this->db->table_exists('stock')) return;
        $product_id = (int)$product_id;
        $dept = strtoupper(trim((string)$dept));

        // 1. Backfill product_id=0 rows whose spec_label matches an active product name
        $this->db->query("
            UPDATE stock S
            INNER JOIN product P ON UPPER(TRIM(P.name)) = UPPER(TRIM(S.spec_label)) AND P.status = 'Active'
            SET S.product_id = P.product_id
            WHERE COALESCE(S.product_id, 0) = 0 AND TRIM(COALESCE(S.spec_label, '')) != ''
        ");

        // 2. Find any (stock_dept, product_id) groups in WIP (or RM products) that have >1 row and merge them
        $where_sql = "COALESCE(S.product_id, 0) > 0";
        if ($product_id > 0) {
            $where_sql .= " AND S.product_id = " . $product_id;
        }
        if ($dept === 'WIP' || $dept === 'FG') {
            $where_sql .= " AND S.stock_dept = " . $this->db->escape($dept);
        }

        $dups = $this->db->query("
            SELECT S.stock_dept, S.product_id, P.product_type, P.name AS pname, COUNT(*) AS cnt
            FROM stock S
            LEFT JOIN product P ON P.product_id = S.product_id
            WHERE $where_sql
            GROUP BY S.stock_dept, S.product_id
            HAVING COUNT(*) > 1
        ")->result_array();

        foreach ($dups as $grp) {
            $g_dept = $grp['stock_dept'];
            $g_pid  = (int)$grp['product_id'];
            $is_rm  = in_array(strtoupper(trim((string)($grp['product_type'] ?? ''))), array('RM', 'RAW MATERIAL'), true);

            $rows = $this->db->query("
                SELECT * FROM stock
                WHERE stock_dept = ? AND product_id = ?
                ORDER BY (weight > 0) DESC, stock_id ASC
            ", array($g_dept, $g_pid))->result_array();

            if (count($rows) < 2) continue;

            // Group by resolved_grade_id (for RM SKU like GI 0.370 62A, all rows resolve to the same grade!)
            $buckets = array();
            foreach ($rows as $r) {
                $res_gid = $is_rm
                    ? $this->resolve_grade_id_from_product($g_pid, 0, $grp['pname'] ?? $r['spec_label'])
                    : $this->resolve_grade_id_from_product($g_pid, $r['grade_id'], $r['spec_label']);
                $bkey = $is_rm ? 'RM_ALL' : ('G_' . $res_gid . '_' . strtoupper(trim((string)$r['spec_label'])));
                $buckets[$bkey][] = array('row' => $r, 'res_gid' => $res_gid);
            }

            foreach ($buckets as $items) {
                if (count($items) < 2) continue;
                $keep = $items[0]['row'];
                $keep_id = (int)$keep['stock_id'];
                $sum_wt = 0.0;
                $sum_coils = 0;
                $best_lot = trim((string)($keep['lot_no'] ?? ''));
                // Prefer non-empty packing type from the row with highest weight (or 'Coil' for RM if mixed with 0-coil Bobbin placeholder)
                $best_pack = trim((string)($keep['spool_coil'] ?? ''));
                $res_gid = (int)$items[0]['res_gid'];
                $del_ids = array();

                foreach ($items as $idx => $it) {
                    $rw = $it['row'];
                    $sum_wt += max(0.0, floatval($rw['weight']));
                    $sum_coils += max(0, intval($rw['no_of_coils']));
                    if ($best_lot === '' && trim((string)($rw['lot_no'] ?? '')) !== '') {
                        $best_lot = trim((string)$rw['lot_no']);
                    }
                    if ($is_rm && strcasecmp(trim((string)$rw['spool_coil']), 'Coil') === 0 && intval($rw['no_of_coils']) > 0) {
                        $best_pack = 'Coil';
                    } elseif ($best_pack === '' && trim((string)$rw['spool_coil']) !== '') {
                        $best_pack = trim((string)$rw['spool_coil']);
                    }
                    if ($idx > 0) {
                        $del_ids[] = (int)$rw['stock_id'];
                    }
                }

                $upd_keep = array(
                    'weight'      => round($sum_wt, 2),
                    'no_of_coils' => $sum_coils,
                    'spool_coil'  => $best_pack !== '' ? $best_pack : ($is_rm ? 'Coil' : 'Wooden Reel'),
                    'lot_no'      => $best_lot,
                );
                if ($res_gid > 0) $upd_keep['grade_id'] = $res_gid;
                if (!empty($grp['pname']) && $is_rm) $upd_keep['spec_label'] = trim((string)$grp['pname']);

                $this->db->where('stock_id', $keep_id)->update('stock', $upd_keep);
                if (!empty($del_ids)) {
                    $this->db->where_in('stock_id', $del_ids)->delete('stock');
                }
            }
        }
    }

    public function update_wip_stock($task, $product_id, $grade_id, $qty, $dept, $pkg, $spool_coil = '', $lot_no = '', $custom_remarks = '') {
        $today = date("Y-m-d H:i:s");
        $emp_id = intval($this->session->userdata('login_emp_id') ?: 0);
        $user_str = (string)($emp_id > 0 ? $emp_id : ($this->session->userdata('login_username') ?: 'API'));
        $product_id = (int)$product_id;
        $lot_no = substr(trim((string)$lot_no), 0, 100);
        if ($product_id <= 0 || floatval($qty) <= 0) return;

        // Normalize dept — RM issue from Store always lands in WIP
        $dept = strtoupper(trim((string)$dept));
        if ($dept !== 'FG' && $dept !== 'WIP') {
            $dept = 'WIP';
        }
        $explicit_pack = trim((string)$spool_coil);

        // Fetch product details
        $this->db->select('name, size, outer_dia_1, category_id, unit_id, product_type');
        $prod = $this->db->get_where('product', array('product_id' => $product_id))->row_array();
        
        $spec_label = !empty($prod['name']) ? trim((string)$prod['name']) : '';
        $size = !empty($prod['size']) ? trim((string)$prod['size']) : '0';
        $dia = !empty($prod['outer_dia_1']) ? trim((string)$prod['outer_dia_1']) : $size;
        $category_id = !empty($prod['category_id']) ? (int)$prod['category_id'] : 0;
        $unit = !empty($prod['unit_id']) ? (int)$prod['unit_id'] : 1;
        $is_rm_prod = in_array(strtoupper(trim((string)($prod['product_type'] ?? ''))), array('RM', 'RAW MATERIAL'), true);

        // Auto-resolve exact product_grade.id from product name (overrides generic 'GI'/'SS' for grade-specific RM SKUs!)
        $grade_id = $this->resolve_grade_id_from_product($product_id, $grade_id, $spec_label);

        // Consolidate any pre-existing split rows (e.g. Bobbin vs Coil for same RM SKU) first
        $this->consolidate_duplicate_stock_rows($product_id, $dept);
       
        // 1. Match stock cleanly by (stock_dept, product_id, grade_id), then any row for same RM product_id, then spec_label
        $existing = $this->db->get_where('stock', array(
            'stock_dept' => $dept,
            'product_id' => $product_id,
            'grade_id'   => $grade_id
        ))->row_array();
        if (empty($existing) && ($is_rm_prod || $grade_id > 0)) {
            $existing = $this->db->order_by('weight', 'DESC')->get_where('stock', array(
                'stock_dept' => $dept,
                'product_id' => $product_id
            ))->row_array();
        }
        if (empty($existing) && $spec_label !== '') {
            $existing = $this->db->query("
                SELECT * FROM stock
                WHERE stock_dept = ? AND COALESCE(product_id, 0) = 0 AND UPPER(TRIM(spec_label)) = UPPER(TRIM(?))
                LIMIT 1
            ", array($dept, $spec_label))->row_array();
        }

        $eff_spool_coil = $explicit_pack !== ''
            ? $explicit_pack
            : (!empty($existing['spool_coil']) ? trim((string)$existing['spool_coil']) : 'Coil');
        
        if (!empty($existing)) {
            $old_weight = floatval($existing['weight']);
            $old_coils = intval($existing['no_of_coils']);
            
            if ($task === "ADD") {
                $new_weight = round($old_weight + floatval($qty), 2);
                $new_coils = $old_coils + intval($pkg);
            } else { // SUB
                $new_weight = round($old_weight - floatval($qty), 2);
                $new_coils = $old_coils - intval($pkg);
            }
            
            if ($new_weight < 0) { $new_weight = 0; }
            if ($new_coils < 0) { $new_coils = 0; }
            
            $upd = array(
                'product_id'  => $product_id,
                'weight'      => $new_weight,
                'no_of_coils' => $new_coils,
                'spool_coil'  => $eff_spool_coil,
                'update_by'   => $emp_id,
                'update_date' => $today
            );
            if ($spec_label !== '') $upd['spec_label'] = $spec_label;
            if ($grade_id > 0) $upd['grade_id'] = $grade_id;
            if ($task === "ADD" && $lot_no !== '') $upd['lot_no'] = $lot_no;

            $this->db->where('stock_id', $existing['stock_id']);
            $this->db->update('stock', $upd);
        } else {
            if ($task === "ADD") {
                $ins_stk = array(
                    'stock_dept' => $dept,
                    'product_id' => $product_id,
                    'spec_label' => $spec_label,
                    'size' => $size,
                    'dia' => $dia,
                    'oil' => '',
                    'grade_id' => $grade_id,
                    'spool_coil' => $eff_spool_coil,
                    'product_type_id' => $category_id,
                    'weight' => round(floatval($qty), 2),
                    'no_of_coils' => intval($pkg),
                    'unit' => $unit,
                    'lot_no' => $lot_no,
                    'save_by' => $emp_id,
                    'save_date' => $today,
                    'update_by' => 0,
                    'update_date' => '0000-00-00 00:00:00'
                );
                $this->db->insert('stock', $ins_stk);
            }
        }
        
        // 2. Insert stock_inout (preserving lot_no & exact remarks)
        $this->ensure_stock_inout_table();
        $eff_lot = $lot_no !== '' ? $lot_no : (!empty($existing['lot_no']) ? trim((string)$existing['lot_no']) : '');
        $rem_str = trim((string)$custom_remarks);
        if ($rem_str === '') {
            $rem_str = ($task === "ADD")
                ? ('Issued from Store to ' . $dept . ($eff_lot !== '' ? ' [Heat/Lot: ' . $eff_lot . ']' : ''))
                : ('Reversed Store Issue from ' . $dept . ($eff_lot !== '' ? ' [Heat/Lot: ' . $eff_lot . ']' : ''));
        }
        $inout_data = array(
            'inout' => ($task === "ADD") ? 'IN' : 'OUT',
            'in_from' => ($task === "ADD") ? 'Store' : $dept,
            'out_to' => ($task === "ADD") ? $dept : 'Store',
            'entry_date' => date('Y-m-d'),
            'product_id' => $product_id,
            'spec_label' => $spec_label,
            'stock_dept' => $dept,
            'size' => $size,
            'dia' => $dia,
            'oil' => '',
            'spool_coil' => $eff_spool_coil,
            'grade_id' => $grade_id,
            'product_type_id' => $category_id,
            'weight' => round(floatval($qty), 2),
            'no_of_coils' => intval($pkg),
            'unit' => $unit,
            'lot_no' => $eff_lot,
            'remarks' => $rem_str,
            'save_by' => $user_str,
            'save_date' => $today,
            'update_by' => 0,
            'update_date' => '0000-00-00 00:00:00'
        );
        $this->db->insert('stock_inout', $inout_data);
       
    }

}//class close
