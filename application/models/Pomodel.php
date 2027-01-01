<?php
class Pomodel extends CI_Model
{
    //get PO details form ID
	public function get_po_details_with_id($po_id)
	{
        $sql = "SELECT A.*,B.name as s_name FROM po_entry as A LEFT JOIN supplier as B ON A.supplier_id = B.id where  A.po_id='$po_id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    
    //get total purchase rs date wise
    public function get_total_purchase_in_rs($product_type,$from_date,$to_date)
	{
        $sql="  SELECT sum(total) as total_rs,sum(grandtotal) as grandtotal_rs
        FROM product_invoice_entry as A
        LEFT JOIN supplier as B  ON B.id = A.supplier_id
        WHERE  A.invoice_date between '$from_date' and '$to_date'  ";

        if($product_type != 'All')
        {
            if ($product_type == 'Raw Material' || $product_type == 'RM') {
                $sql.= " and B.product_type IN ('RM', 'Raw Material') ";
            } else {
                $sql.= " and B.product_type='$product_type' ";
            }
        }
        //echo $sql;
        $query = $this->db->query($sql);
        return $res = $query->result_array();
    }//function close


   


    //get PO list form stage (supports 'ALL', 'PENDING', or numeric stage)
	public function get_po_list_from_stage($stage = 'ALL')
	{
        $stage_cond = '';
        if ($stage === 'PENDING') {
            $stage_cond = " AND A.stage IN ('1','2','11') ";
        } elseif ($stage !== 'ALL' && $stage !== '' && $stage !== null) {
            $st = $this->db->escape_str((string)$stage);
            $stage_cond = " AND A.stage='$st' ";
        }
        $mail_dt_col = $this->db->table_exists('erp_email_log')
            ? "(SELECT MAX(sent_at) FROM erp_email_log WHERE module_key = 'send_po' AND ref_no = A.po_no AND status = 'Sent') AS last_mail_sent_at,"
            : "NULL AS last_mail_sent_at,";
        $sql = "   SELECT A.*, B.name as sname,
                   COALESCE(NULLIF(A.s_person_mob,''), B.con_mob1, '') AS supplier_tel,
                   COALESCE(NULLIF(A.s_email,''), B.email, B.con_email1, '') AS supplier_email,
                   {$mail_dt_col}
                   (SELECT COUNT(*) FROM po_entry_details WHERE po_entry_id = A.po_id) AS total_item,
                   (SELECT COUNT(*) FROM po_entry_details WHERE po_entry_id = A.po_id AND stage = 1) AS rec_item
                   FROM po_entry as A
                   LEFT JOIN supplier as B ON A.supplier_id = B.id
                   WHERE A.status='Active' {$stage_cond}
                   ORDER BY A.po_date DESC, A.po_id DESC
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    
    //next po no
	public function get_next_po_no($date)
	{
		$sql = "SELECT po_no FROM po_entry where  po_date='$date' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))
        {
            $next_no = ((int)$res[0]['po_no'])+1;
        }
        else
        {
            $join_date = $this->Base->change_date_join_ymd($date);
            $next_no = $join_date.'01';
        }
        return $next_no;
    }//function close


    //get PO amt form po id
	public function get_po_all_amt_form_id($po_id)
	{
        $sql = "SELECT total FROM po_entry WHERE po_id='$po_id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close
    
   


    //get PO PCC photo exits or not
	public function get_pcc_image_details_with_id($po_id)
	{
        $sql = "SELECT pcc_img_status FROM po_entry where  po_id='$po_id'  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res) and  $res[0]['pcc_img_status']==1)
        {
            $msg = "YES";
        }
        else
        {
            $msg = "NO";
        }
        return $msg;
    }//function close

















    //---------------------------------------------------------PO Product
    //get PO product details form ID
	public function get_po_product_details_with_id($po_id)
	{
        $sql = "SELECT * FROM po_entry_details where  po_entry_id='$po_id' ORDER by po_entry_details_id ASC  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //Batch fetch PO items grouped by po_entry_id (for expandable items drawer in PO list)
    public function get_po_items_grouped_by_po_ids($po_ids)
    {
        $grouped = array();
        if (empty($po_ids) || !is_array($po_ids)) {
            return $grouped;
        }
        $clean_ids = array();
        foreach ($po_ids as $id) {
            $i = intval($id);
            if ($i > 0) $clean_ids[$i] = $i;
        }
        if (empty($clean_ids)) {
            return $grouped;
        }
        $in_list = implode(',', $clean_ids);
        $sql = "
            SELECT A.po_entry_id, A.po_entry_details_id, A.product_id, A.goodsdetails, A.hsn,
                   A.qunt, A.rate, A.disc, A.net, A.amount, A.rev_qunt, A.rev_amount,
                   A.itemsgst, A.itemcgst, A.itemigst, A.itemgstrs, A.stage AS item_stage,
                   COALESCE(P.name, CONCAT('Product #', A.product_id)) AS pname,
                   COALESCE(U.name, '') AS uname
            FROM po_entry_details A
            LEFT JOIN product P ON P.product_id = A.product_id
            LEFT JOIN unit U ON U.unit_id = A.unitname_id
            WHERE A.po_entry_id IN ($in_list)
            ORDER BY A.po_entry_id ASC, A.po_entry_details_id ASC
        ";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as $r) {
            $pid = intval($r['po_entry_id']);
            if (!isset($grouped[$pid])) $grouped[$pid] = array();
            $grouped[$pid][] = $r;
        }
        return $grouped;
    }//function close

    /**
     * Batch fetch live Invoice/GRN receipt & Incoming RM QC split (Approved vs Pending QC vs Rejected)
     * per PO and per (PO, Product) so PO List never mixes QC-pending qty into Store-approved qty.
     */
    public function get_po_qc_receipt_summary_map($po_ids)
    {
        $by_po   = array();
        $by_item = array();
        if (empty($po_ids) || !is_array($po_ids)) {
            return array('by_po' => $by_po, 'by_item' => $by_item);
        }
        $clean = array();
        foreach ($po_ids as $id) {
            $i = intval($id);
            if ($i > 0) $clean[$i] = $i;
        }
        if (empty($clean)) {
            return array('by_po' => $by_po, 'by_item' => $by_item);
        }
        $in_list = implode(',', $clean);
        $has_rmqc = $this->db->table_exists('qc_rm_inspection');

        $sql = "
            SELECT PED.po_entry_id AS po_id,
                   PED.po_entry_details_id,
                   D.details_id, D.product_invoice_entry_id AS invoice_id, D.invoice_no, D.invoice_date,
                   D.product_id, CAST(COALESCE(NULLIF(D.net,''),'0') AS DECIMAL(14,2)) AS inv_qty,
                   D.qc_check, D.lotno,
                   COALESCE(P.product_type, '') AS product_type,
                   COALESCE(P.category_id, 0) AS category_id
                   " . ($has_rmqc ? ",
                   Q.id AS rm_qc_id, Q.rm_qc_no, Q.overall_status AS rm_qc_status,
                   COALESCE(Q.posted_store_qty, 0) AS posted_store_qty,
                   COALESCE(Q.pass_qty, 0) AS pass_qty,
                   COALESCE(Q.deviation_qty, 0) AS deviation_qty,
                   COALESCE(Q.reject_qty, 0) AS reject_qty" : "") . "
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            INNER JOIN po_entry_details PED ON PED.po_entry_details_id = CAST(COALESCE(NULLIF(D.poid,''),'0') AS UNSIGNED)
            LEFT JOIN product P ON P.product_id = D.product_id
            " . ($has_rmqc ? "LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND COALESCE(Q.status,'Active') = 'Active'" : "") . "
            WHERE COALESCE(I.status, 'Active') = 'Active'
              AND PED.po_entry_id IN ($in_list)
            ORDER BY D.details_id ASC
        ";
        $rows = $this->db->query($sql)->result_array();
        $seen_inv_by_po = array();

        foreach ($rows as $r) {
            $po_id = intval($r['po_id']);
            $prod_id = intval($r['product_id']);
            if ($po_id <= 0) continue;

            $inv_qty = floatval($r['inv_qty']);
            $pt_up = strtoupper(trim((string)($r['product_type'] ?? '')));
            $is_rm = (intval($r['qc_check']) === 1 || in_array($pt_up, array('RM', 'RAW MATERIAL'), true) || intval($r['category_id']) === 111);
            $has_qc = ($has_rmqc && !empty($r['rm_qc_id']));

            $approved_q = 0.0;
            $pending_q  = 0.0;
            $rejected_q = 0.0;

            if ($is_rm) {
                if ($has_qc) {
                    $approved_q = floatval($r['posted_store_qty']);
                    $rejected_q = floatval($r['reject_qty']);
                } else {
                    $pending_q  = $inv_qty;
                }
            } else {
                $approved_q = $inv_qty;
            }

            if (!isset($by_po[$po_id])) {
                $by_po[$po_id] = array(
                    'invoiced_qty'         => 0.0,
                    'approved_qty'         => 0.0,
                    'pending_qc_qty'       => 0.0,
                    'rejected_qty'         => 0.0,
                    'inv_count'            => 0,
                    'pending_qc_inv_count' => 0,
                    'first_pending_det_id' => 0,
                );
                $seen_inv_by_po[$po_id] = array();
            }
            $by_po[$po_id]['invoiced_qty']   += $inv_qty;
            $by_po[$po_id]['approved_qty']   += $approved_q;
            $by_po[$po_id]['pending_qc_qty'] += $pending_q;
            $by_po[$po_id]['rejected_qty']   += $rejected_q;
            $iid = intval($r['invoice_id']);
            if ($iid > 0 && !isset($seen_inv_by_po[$po_id][$iid])) {
                $seen_inv_by_po[$po_id][$iid] = true;
                $by_po[$po_id]['inv_count']++;
            }
            if ($pending_q > 0) {
                $by_po[$po_id]['pending_qc_inv_count']++;
                if ($by_po[$po_id]['first_pending_det_id'] === 0) {
                    $by_po[$po_id]['first_pending_det_id'] = intval($r['details_id']);
                }
            }

            $ikey = $po_id . ':' . $prod_id;
            if (!isset($by_item[$ikey])) {
                $by_item[$ikey] = array(
                    'invoiced_qty'         => 0.0,
                    'approved_qty'         => 0.0,
                    'pending_qc_qty'       => 0.0,
                    'rejected_qty'         => 0.0,
                    'is_rm'                => $is_rm,
                    'first_pending_det_id' => 0,
                );
            }
            $by_item[$ikey]['invoiced_qty']   += $inv_qty;
            $by_item[$ikey]['approved_qty']   += $approved_q;
            $by_item[$ikey]['pending_qc_qty'] += $pending_q;
            $by_item[$ikey]['rejected_qty']   += $rejected_q;
            if ($pending_q > 0 && $by_item[$ikey]['first_pending_det_id'] === 0) {
                $by_item[$ikey]['first_pending_det_id'] = intval($r['details_id']);
            }
        }

        return array('by_po' => $by_po, 'by_item' => $by_item);
    }

    /**
     * Full printable PO Receipt, Invoice-wise & Incoming RM QC Status report for Po/po_tracking_print/{po_id}
     */
    public function get_po_full_tracking_report($po_id)
    {
        $po_id = intval($po_id);
        if ($po_id <= 0) return null;

        $po = $this->db->query("
            SELECT A.*, COALESCE(S.name, A.s_name) AS supplier_name,
                   COALESCE(S.gst_no, '') AS supplier_gst,
                   COALESCE(S.address, A.s_address) AS supplier_address,
                   COALESCE(S.city, A.s_city) AS supplier_city,
                   COALESCE(S.telphone, A.s_person_mob) AS supplier_mob,
                   COALESCE(S.email, A.s_email) AS supplier_email
            FROM po_entry A
            LEFT JOIN supplier S ON S.id = A.supplier_id
            WHERE A.po_id = ?
            LIMIT 1
        ", array($po_id))->row_array();
        if (empty($po)) return null;

        $items = $this->db->query("
            SELECT A.*, COALESCE(P.name, CONCAT('Product #', A.product_id)) AS pname,
                   COALESCE(P.product_type, '') AS product_type,
                   COALESCE(P.category_id, 0) AS category_id,
                   COALESCE(U.name, '') AS uname
            FROM po_entry_details A
            LEFT JOIN product P ON P.product_id = A.product_id
            LEFT JOIN unit U ON U.unit_id = A.unitname_id
            WHERE A.po_entry_id = ?
            ORDER BY A.po_entry_details_id ASC
        ", array($po_id))->result_array();

        $has_rmqc  = $this->db->table_exists('qc_rm_inspection');
        $has_coils = $this->db->table_exists('qc_rm_inspection_coils');

        $inv_lines = $this->db->query("
            SELECT D.*, I.product_invoice_save_no, I.product_invoice_save_date, I.invoice_no AS hdr_inv_no,
                   I.invoice_date AS hdr_inv_date, I.vehicle_no, I.lr_no, I.transport_mode,
                   I.eway_bill_no, I.gate_pass_no, I.ext_weight_bridge, I.int_weight_bridge, I.diff_weight_bridge,
                   I.grandtotal AS inv_grandtotal, I.status AS inv_status,
                   COALESCE(P.name, CONCAT('Product #', D.product_id)) AS pname,
                   COALESCE(P.product_type, '') AS product_type,
                   COALESCE(P.category_id, 0) AS category_id,
                   COALESCE(U.name, '') AS uname
                   " . ($has_rmqc ? ",
                   Q.id AS rm_qc_id, Q.rm_qc_no, Q.inspection_date, Q.inspector_name, Q.tc_no,
                   Q.heat_no AS qc_heat_no, Q.chem_status, Q.overall_status AS rm_qc_status,
                   Q.total_coils, Q.pass_coils, Q.pass_qty, Q.deviation_coils, Q.deviation_qty,
                   Q.reject_coils, Q.reject_qty, Q.posted_store_qty, Q.remarks AS qc_remarks" : "") . "
            FROM product_invoice_entry_details D
            INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
            INNER JOIN po_entry_details PED ON PED.po_entry_details_id = CAST(COALESCE(NULLIF(D.poid,''),'0') AS UNSIGNED)
            LEFT JOIN product P ON P.product_id = D.product_id
            LEFT JOIN unit U ON U.unit_id = D.unitname_id
            " . ($has_rmqc ? "LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND COALESCE(Q.status,'Active') = 'Active'" : "") . "
            WHERE COALESCE(I.status, 'Active') = 'Active'
              AND PED.po_entry_id = ?
            ORDER BY I.invoice_date ASC, I.product_invoice_entry_id ASC, D.details_id ASC
        ", array($po_id))->result_array();

        $qc_coils_map = array();
        if ($has_rmqc && $has_coils && !empty($inv_lines)) {
            $qids = array();
            foreach ($inv_lines as $il) {
                if (!empty($il['rm_qc_id'])) $qids[intval($il['rm_qc_id'])] = intval($il['rm_qc_id']);
            }
            if (!empty($qids)) {
                $crows = $this->db->query("SELECT * FROM qc_rm_inspection_coils WHERE rm_qc_id IN (" . implode(',', $qids) . ") ORDER BY id ASC")->result_array();
                foreach ($crows as $cr) {
                    $qid = intval($cr['rm_qc_id']);
                    if (!isset($qc_coils_map[$qid])) $qc_coils_map[$qid] = array();
                    $qc_coils_map[$qid][] = $cr;
                }
            }
        }

        $qc_summary = $this->get_po_qc_receipt_summary_map(array($po_id));

        return array(
            'po'           => $po,
            'items'        => $items,
            'inv_lines'    => $inv_lines,
            'qc_coils_map' => $qc_coils_map,
            'qc_by_po'     => $qc_summary['by_po'][$po_id] ?? array('invoiced_qty'=>0,'approved_qty'=>0,'pending_qc_qty'=>0,'rejected_qty'=>0,'inv_count'=>0,'pending_qc_inv_count'=>0),
            'qc_by_item'   => $qc_summary['by_item'],
        );
    }


    //get PO product details form po_entry_details_id
	public function get_po_product_details_with_podetails_id($po_entry_details_id)
	{
        $sql = "SELECT * FROM po_entry_details where  po_entry_details_id='$po_entry_details_id' ORDER by po_entry_details_id ASC  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //get PO  details form supplier_id
	public function get_po_details_with_supplier_id($supplier_id)
	{
        $sql = "SELECT * FROM po_entry_details where  supplier_id='$supplier_id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    
    
    //get product details form form last purchase
	public function get_product_data_with_id_all($supplier_id,$product_id)
	{
        $sql = "SELECT * FROM po_entry_details where supplier_id='$supplier_id' and  product_id='$product_id'   ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close
    //get product details form form last purchase
	public function get_product_data_with_id($supplier_id,$product_id)
	{
        if($supplier_id == 'All')
        {
            //for get data form all supllier
            $sql = "SELECT * FROM po_entry_details where  product_id='$product_id' ORDER BY po_no DESC LIMIT 1  ";
        }
        else
        {
            //for get data form one supllier
            $sql = "SELECT * FROM po_entry_details where supplier_id='$supplier_id' and  product_id='$product_id' ORDER BY po_no DESC LIMIT 1  ";
        }//all
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    //get_product_unit_form_last_purchase
    public function get_product_unit_form_last_purchase($product_id)
	{
        $sql = "SELECT unitname_id FROM po_entry_details where product_id='$product_id' and unitname_id!='' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))return $res[0]['unitname_id'];
    }//function close

    //get_product_hsn_form_last_purchase
    public function get_product_hsn_form_last_purchase($product_id)
	{
        $sql = "SELECT hsn FROM po_entry_details where product_id='$product_id' and hsn!='' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))return $res[0]['hsn'];
    }//function close

    //get_product_igst_per_form_last_purchase
    public function get_product_igst_per_form_last_purchase($product_id)
	{
        $sql = "SELECT itemigst FROM po_entry_details where product_id='$product_id' and itemigst!='' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))return $res[0]['itemigst'];
    }//function close

    //get_product_cgst_per_form_last_purchase
    public function get_product_cgst_per_form_last_purchase($product_id)
	{
        $sql = "SELECT itemcgst FROM po_entry_details where product_id='$product_id' and itemcgst!='' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))return $res[0]['itemcgst'];
    }//function close

    //get_product_sgst_per_form_last_purchase
    public function get_product_sgst_per_form_last_purchase($product_id)
	{
        $sql = "SELECT itemsgst FROM po_entry_details where product_id='$product_id' and itemsgst!='' ORDER BY po_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))return $res[0]['itemsgst'];
    }//function close












    //--------------------------------------------------------both po table query
    //get PO total product and rec product
    public function get_product_total_order_total_rec_in_no($fdate,$tdate)
	{
        $sql = "    SELECT  
					A.po_id,A.po_date,A.po_validity,A.expected_delivery_date,A.po_no,A.po_type,A.supplier_id,
					A.total,A.gstcharge,A.gst_type,A.grandtotal,A.stage,A.out_print_option_set,
					A.order_by,A.department,A.text_edited,A.invoice_entry_disable,S.name as sname,
                    (select count(*) from po_entry_details WHERE po_entry_id=A.po_id ) AS total_item,
                    (select count(*) from po_entry_details WHERE po_entry_id=A.po_id and stage=1 ) AS rec_item
                    FROM po_entry as A 
                    LEFT JOIN po_entry_details B ON B.po_entry_id=A.po_id
                    LEFT JOIN supplier as S ON A.supplier_id = S.id
                    WHERE  A.status='Active' and A.stage='5'  and A.po_date between '$fdate' and '$tdate'  GROUP BY A.po_id ORDER by A.po_no DESC  
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //PO search
    public function po_serach_query($search)
    {
        $mail_dt_col = $this->db->table_exists('erp_email_log')
            ? "(SELECT MAX(sent_at) FROM erp_email_log WHERE module_key = 'send_po' AND ref_no = A.po_no AND status = 'Sent') AS last_mail_sent_at,"
            : "NULL AS last_mail_sent_at,";
        $sql="  SELECT  
                A.po_id,A.po_date,A.po_validity,A.expected_delivery_date,A.po_no,A.po_type,A.supplier_id,
                A.indent_ref,A.quotation_ref,A.quotation_date,A.s_person_name,A.s_person_mob,A.s_email,
                A.mail_send_date,A.mail_send_by,
                A.total,A.gstcharge,A.gst_type,A.grandtotal,A.stage,A.out_print_option_set,
                A.reject_by,A.comment,A.order_by,A.department,A.text_edited,A.invoice_entry_disable,
                S.name as sname,
                COALESCE(NULLIF(A.s_person_mob,''), S.con_mob1, '') AS supplier_tel,
                COALESCE(NULLIF(A.s_email,''), S.email, S.con_email1, '') AS supplier_email,
                {$mail_dt_col}
                (select count(*) from po_entry_details WHERE po_entry_id=A.po_id ) AS total_item,
                (select count(*) from po_entry_details WHERE po_entry_id=A.po_id and stage=1 ) AS rec_item
                FROM po_entry as A 
                LEFT JOIN po_entry_details B ON B.po_entry_id=A.po_id
                LEFT JOIN supplier as S ON A.supplier_id = S.id
                WHERE 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //PO product list form supplier while invoice entry (PO controler)
    public function get_product_form_po_details_with_supplier_id($supplier_id,$validity,$data)
    {
        $today=date("Y-m-d");
        $supplier_id = $this->db->escape_str($supplier_id);
        $sql="  SELECT A.product_id, B.name
                FROM po_entry_details as A
                INNER JOIN product B ON B.product_id = A.product_id
                INNER JOIN po_entry P ON P.po_id = A.po_entry_id
                WHERE A.supplier_id='$supplier_id'
                  AND A.stage='0'
                  AND P.status='Active'
                  AND P.stage IN ('4','5')
                  AND P.invoice_entry_disable!=1
                  AND B.name IS NOT NULL AND B.name != ''
                  AND CAST(A.qunt AS DECIMAL(10,2)) > CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(10,2))
            ";
        //validity
        if($validity != 'Yes'){$sql = $sql." and P.po_validity >= '$today' ";}
        $sql = $sql." GROUP BY A.product_id, B.name ORDER BY B.name ASC ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //PO po no list form supplier while invoice entry (PO controler)
    public function get_pono_form_po_details_with_supplier_id_and_product_id($supplier_id,$product_id,$validity,$data)
    {
        $today=date("Y-m-d");
        $supplier_id = $this->db->escape_str($supplier_id);
        $product_id = $this->db->escape_str($product_id);
        $sql="  SELECT A.po_entry_details_id, P.po_no
                FROM po_entry_details as A
                INNER JOIN product B ON B.product_id = A.product_id
                INNER JOIN po_entry P ON P.po_id = A.po_entry_id
                WHERE A.supplier_id='$supplier_id'
                  AND A.product_id='$product_id'
                  AND A.stage='0'
                  AND P.status='Active'
                  AND P.stage IN ('4','5')
                  AND P.invoice_entry_disable!=1
                  AND CAST(A.qunt AS DECIMAL(10,2)) > CAST(COALESCE(NULLIF(A.rev_qunt, ''), '0') AS DECIMAL(10,2))
            ";
        //validity
        if($validity != 'Yes'){$sql = $sql." and P.po_validity >= '$today' ";}
        $sql = $sql." GROUP BY A.po_entry_details_id, P.po_no ORDER BY P.po_no ASC ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close




    
    //PO product search
    public function po_product_serach_query($search)
    {
        $sql="
                SELECT
                A.po_entry_details_id, A.po_date, A.po_no, A.supplier_id, A.product_id, A.unitname_id,
                A.hsn, A.qunt, A.rate, A.disc, A.net, A.amount, A.rev_qunt, A.rev_amount,
                A.itemsgst, A.itemcgst, A.itemigst, A.itemgstrs,
                S.name as sname, S.telphone, S.con_name1, S.con_mob1, S.email as sup_email, S.con_email1,
                S.gst_no as sup_gst, S.address, S.city, S.state, S.zip,
                P.name as pname, P.details as pdetails,
                U.name as uname,
                B.out_print_option_set, B.po_id, B.po_type, B.po_validity, B.expected_delivery_date,
                B.stage as po_stage, B.grandtotal, B.order_by, B.department,
                B.s_person_name, B.s_person_mob, B.s_email
                FROM po_entry_details as A
                INNER JOIN po_entry B ON A.po_entry_id = B.po_id
                LEFT JOIN supplier S ON S.id = A.supplier_id
                INNER JOIN product P ON A.product_id = P.product_id
                LEFT JOIN unit U ON A.unitname_id = U.unit_id
                WHERE B.status = 'Active' $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close




    //----------------------------------------------------PO Print
    public function render_po_print_html($id, $email_mode = false, $intro_note = '')
    {
        $id = intval($id);
        if ($id <= 0) {
            return '';
        }
        $result['res2'] = $this->Pomodel->get_po_details_with_id($id);
        if (empty($result['res2'])) {
            return '';
        }
        $result['res3'] = $this->Pomodel->get_po_product_details_with_id($id);
        $supplier_id = intval($result['res2'][0]['supplier_id']);
        $result['sup'] = $this->Suppliermodel->get_supplier_with_id($supplier_id);

        // Active company strictly from company table matching session company_id
        $company_id = intval($this->session->userdata('company_id'));
        $comp = ($company_id > 0) ? $this->db->get_where('company', array('company_id' => $company_id))->row_array() : array();
        if (empty($comp)) {
            $comp = $this->db->get_where('company', array('prime_company' => 1))->row_array();
        }
        $result['company_row'] = !empty($comp) ? $comp : array();
        $result['email_mode'] = (bool)$email_mode;
        $result['email_intro_note'] = (string)$intro_note;

        return $this->load->view('po/print/print', $result, true);
    }//function close

    public function print_po($id)
	{
		$id = intval($id);
        if ($id > 0) {
            $html = $this->render_po_print_html($id, false, '');
            if ($html === '') {
                echo '<h3 style="font-family:sans-serif;padding:24px;color:#dc2626;">Purchase Order #' . $id . ' not found.</h3>';
                return;
            }
            echo $html;
        }
    }//function close


    public function po_action_email($id,$current_status,$after_accept_action_no,$after_reject_action_no,$from,$to_list)
	{
        if($id>0)
		{
            $result['res2'] = $this->Pomodel->get_po_details_with_id($id);
            if (empty($result['res2'])) {
                return;
            }
            $result['res3'] = $this->Pomodel->get_po_product_details_with_id($id);
            //supplier details
            $supplier_id = $result['res2'][0]['supplier_id'];
            $po_no = $result['res2'][0]['po_no'];
            $result['sup'] = $this->Suppliermodel->get_supplier_with_id($supplier_id);
            $sup_name = !empty($result['sup'][0]['name']) ? $result['sup'][0]['name'] : ($result['res2'][0]['s_name'] ?? '');

            // Always read active company strictly from company table matching session company_id
            $company_id = intval($this->session->userdata('company_id'));
            $comp = ($company_id > 0) ? $this->db->get_where('company', array('company_id' => $company_id))->row_array() : array();
            if (empty($comp)) {
                $comp = $this->db->get_where('company', array('prime_company' => 1))->row_array();
            }
            $result['company_row'] = !empty($comp) ? $comp : array();

            // Enforce PO rule: Stage 2 (GM Approval) always bypasses Stage 11 (MD) -> Stage 4 (Approved)
            if ((string)$current_status === '2' || (string)$after_accept_action_no === '11') {
                $after_accept_action_no = 4;
            }
            
            $body = $this->load->view('po/print/print',$result,true);
            $body_footer2="<br><br> Thank You.";
            $body_footer2=$body_footer2."<br><br><span style='color:red;'>This is system generated email. No need to reply.</span>";

            if($current_status == 4 and $after_accept_action_no == 5 )
            {
                //po approved sending to store
                $sub= "<br><br><span style='color:green;'>PO Approved</span>";
                $body2 = $sub.$body.$body_footer2;
            }
            else
            {
                $sub= "<br><br><span style='color:red;'>New PO</span>";
                $url1=base_url();
                $url2=base_url()."index.php/Welcome/po_approved_by_email?po_id=$id&email=$from&newstage=$after_accept_action_no&current_status=$current_status";
                $url3=base_url()."index.php/Welcome/po_reject_by_email?po_id=$id&email=$from&newstage=$after_reject_action_no&current_status=$current_status";
                
                $login_button="<br><br><a href='$url1'><button style='width:100px; height:30px; margin-left:40px; background-color:blue;color:white'>Login</button></a>";
                $approve_button="<br><br><a href='$url2'><button style='width:100px; height:30px; margin-left:40px; background-color:green;color:white'>Approve</button></a>";
                $Reject_button="<br><br><a href='$url3'><button style='width:100px; height:30px; margin-left:40px; background-color:red;color:white'>Reject</button></a>";
                $body2 = $sub.$body.$login_button.$approve_button.$Reject_button.$body_footer2;
            }

            
            
            $tolist = explode(",",$to_list);
            if(!empty($tolist))
            {
                foreach($tolist as $to)
                {
                   $this->Base->send_po_mail($to,"PO: $po_no: $sup_name",$body2);
                }
            }

        }
    }//function close



























    //-----------------------------------------------------------DELETE
    //delete product form po
	public function delete_po_product_with_id($po_entry_details_id)
	{
        $sql = "DELETE FROM po_entry_details WHERE po_entry_details_id='$po_entry_details_id'  ";
        $this->db->query($sql);
        return "Deleted";
    }//function close
























    //-----------------------------------------------------PO Invoice
    //next invoice no
	public function get_next_invoice_no($date)
	{
		$sql = "SELECT product_invoice_save_no FROM product_invoice_entry where  product_invoice_save_date='$date' ORDER BY product_invoice_save_no DESC LIMIT 1  ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(isset($res) and !empty($res))
        {
            $next_no = ((int)$res[0]['product_invoice_save_no'])+1;
        }
        else
        {
            $join_date = $this->Base->change_date_join_ymd($date);
            $next_no = $join_date.'01';
        }
        return $next_no;
    }//function close

    //get PO invoice details form ID
	public function get_po_invoice_details_with_id($id)
	{
        $sql = "SELECT A.*,B.name as sname FROM product_invoice_entry as A LEFT JOIN supplier as B ON A.supplier_id = B.id where  A.product_invoice_entry_id='$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //get PO Invoice product details form ID
	public function get_po_invoice_product_details_with_id($product_invoice_entry_id)
	{
        $sql = "SELECT * FROM product_invoice_entry_details where  product_invoice_entry_id='$product_invoice_entry_id' ORDER by product_invoice_entry_id ASC  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get PO Invoice product details form po_entry_details_id
	public function get_po_invoice_product_details_with_podetails_id($details_id)
	{
        $sql = "SELECT A.*,P.name as pname FROM product_invoice_entry_details as A
         LEFT JOIN product as P ON A.product_id = P.product_id
        where  details_id='$details_id' ORDER by details_id ASC  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //get PO Invoice product get_po_invoice_qc_row_heat_with_invoice_id form po_entry_details_id
	public function get_po_invoice_qc_row_heat_with_invoice_id($invoice_deatils_id)
	{
        $sql = "SELECT * FROM product_invoice_row_heatdeatils where  invoice_deatils_id='$invoice_deatils_id' ORDER by finish_size ASC  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //invoice search
    public function po_invoice_serach_query($search)
    {
        $sql="  SELECT 
                A.*, B.name as sname, B.gst_no as supplier_gst
                FROM product_invoice_entry as A 
                LEFT JOIN supplier as B ON A.supplier_id = B.id 
                where 1=1 $search
            ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //batch fetch invoice item rows keyed by product_invoice_entry_id
    public function get_invoice_items_map($invoice_ids)
    {
        $map = array();
        if (empty($invoice_ids) || !is_array($invoice_ids)) {
            return $map;
        }
        $clean_ids = array();
        foreach ($invoice_ids as $iid) {
            $iid = (int)$iid;
            if ($iid > 0) $clean_ids[] = $iid;
        }
        if (empty($clean_ids)) {
            return $map;
        }
        $id_list = implode(',', array_unique($clean_ids));
        $sql = "SELECT D.*, P.name as product_name, P.details as product_details, P.product_type as product_type, U.name as unit_name, PED.po_no as linked_po_no
                FROM product_invoice_entry_details AS D
                LEFT JOIN product AS P ON P.product_id = D.product_id
                LEFT JOIN unit AS U ON U.unit_id = D.unitname_id
                LEFT JOIN po_entry_details AS PED ON PED.po_entry_details_id = D.poid
                WHERE D.product_invoice_entry_id IN ($id_list)
                ORDER BY D.details_id ASC";
        $rows = $this->db->query($sql)->result_array();
        foreach ($rows as $row) {
            $map[$row['product_invoice_entry_id']][] = $row;
        }
        return $map;
    }//function close

    // Batch fetch Incoming RM QC & Supplier Material Return breakdown keyed by invoice_id and details_id
    public function get_invoice_rm_qc_map($invoice_ids)
    {
        $res = array('by_invoice' => array(), 'by_detail' => array());
        if (empty($invoice_ids) || !is_array($invoice_ids)) return $res;
        $clean = array();
        foreach ($invoice_ids as $iid) {
            $iid = (int)$iid;
            if ($iid > 0) $clean[] = $iid;
        }
        if (empty($clean)) return $res;
        $id_list = implode(',', array_unique($clean));

        $rows = $this->db->query("
            SELECT Q.id AS rm_qc_id, Q.rm_qc_no, Q.heat_no, Q.invoice_id, Q.invoice_details_id, Q.unit_rate,
                   Q.pass_qty, Q.deviation_qty, Q.reject_qty, Q.posted_store_qty,
                   COALESCE(SUM(CASE WHEN C.qc_decision = 'Reject' AND C.return_status = 'Returned' THEN C.coil_weight ELSE 0 END), 0) AS returned_qty,
                   COALESCE(SUM(CASE WHEN C.qc_decision = 'Reject' AND C.return_status != 'Returned' THEN C.coil_weight ELSE 0 END), 0) AS pending_return_qty,
                   MAX(CASE WHEN C.return_status = 'Returned' THEN C.return_date END) AS last_return_date,
                   GROUP_CONCAT(DISTINCT CASE WHEN C.qc_decision = 'Reject' AND C.return_status = 'Returned' THEN CONCAT(
                       IF(C.return_challan_no != '', CONCAT('RGP:', C.return_challan_no), ''),
                       IF(C.debit_note_no != '', CONCAT(IF(C.return_challan_no != '', ' / ', ''), 'DN:', C.debit_note_no), '')
                   ) END SEPARATOR ', ') AS return_refs
            FROM qc_rm_inspection Q
            LEFT JOIN qc_rm_inspection_coils C ON C.rm_qc_id = Q.id
            WHERE Q.status = 'Active' AND Q.invoice_id IN ($id_list)
            GROUP BY Q.id
        ")->result_array();

        foreach ($rows as $r) {
            $iid = (int)$r['invoice_id'];
            $did = (int)$r['invoice_details_id'];
            $ret_q = floatval($r['returned_qty']);
            $ret_amt = round($ret_q * floatval($r['unit_rate']), 2);
            $refs = trim((string)$r['return_refs'], ' ,');

            $res['by_detail'][$did] = array(
                'rm_qc_id'           => (int)$r['rm_qc_id'],
                'rm_qc_no'           => $r['rm_qc_no'],
                'heat_no'            => trim((string)($r['heat_no'] ?? '')),
                'pass_qty'           => floatval($r['pass_qty']),
                'dev_qty'            => floatval($r['deviation_qty']),
                'fail_qty'           => floatval($r['reject_qty']),
                'returned_qty'       => $ret_q,
                'returned_amt'       => $ret_amt,
                'pending_return_qty' => floatval($r['pending_return_qty']),
                'return_refs'        => $refs,
                'last_return_date'   => $r['last_return_date'],
            );

            if (!isset($res['by_invoice'][$iid])) {
                $res['by_invoice'][$iid] = array(
                    'pass_qty' => 0.0, 'dev_qty' => 0.0, 'fail_qty' => 0.0,
                    'returned_qty' => 0.0, 'returned_amt' => 0.0, 'pending_return_qty' => 0.0,
                    'refs_arr' => array(), 'return_refs' => ''
                );
            }
            $res['by_invoice'][$iid]['pass_qty']           += floatval($r['pass_qty']);
            $res['by_invoice'][$iid]['dev_qty']            += floatval($r['deviation_qty']);
            $res['by_invoice'][$iid]['fail_qty']           += floatval($r['reject_qty']);
            $res['by_invoice'][$iid]['returned_qty']       += $ret_q;
            $res['by_invoice'][$iid]['returned_amt']       += $ret_amt;
            $res['by_invoice'][$iid]['pending_return_qty'] += floatval($r['pending_return_qty']);
            if ($refs !== '') $res['by_invoice'][$iid]['refs_arr'][] = $refs;
        }

        foreach ($res['by_invoice'] as $iid => $v) {
            $res['by_invoice'][$iid]['return_refs'] = implode(', ', array_unique($v['refs_arr']));
            unset($res['by_invoice'][$iid]['refs_arr']);
        }
        return $res;
    }


    //po invoice product search
    function product_group_by_rate($search)
    {
        $sql="	SELECT A.*,
                    SUM(A.net) as total_qty_list,
                    SUM(A.amount) as total_amount_list,
                    SUM(A.package) as total_package_list,
                    B.raw_material_from,
                    S.name as sname,
                    P.name as pname,
                    U.name as uname	

                    FROM product_invoice_entry_details  as A
                    LEFT JOIN product_invoice_entry as B ON A.product_invoice_entry_id = B.product_invoice_entry_id 
                    LEFT JOIN supplier as S ON B.supplier_id = S.id
                    LEFT JOIN product as P ON A.product_id = P.product_id
                    LEFT JOIN unit as U ON A.unitname_id = U.unit_id
                    
                    where 1=1  $search     
                    GROUP BY A.product_invoice_entry_id,A.product_id,A.price,A.notrepeat
                ";	
        $query = $this->db->query($sql);
        return $query->result_array();	
    }//function close





    public function get_product_last_rate_form_invoice($product_id,$lotno,$grade,$data)
	{
        //-----------geting last price of an item
        $sql = "SELECT price FROM product_invoice_entry_details WHERE product_id = ? AND lotno = ? AND product_grade_id = ? ORDER BY product_invoice_save_no DESC LIMIT 1";
        $query = $this->db->query($sql, array((string)$product_id, (string)$lotno, (string)$grade));
        $out3 = $query->result_array();
        if(!empty($out3) and strlen($out3[0]['price'])>0)
        {
            $price=$out3[0]['price'];
        }
        else
        {
            $sql2 = "SELECT SUM(recive_stock_level_cost) AS total_cost, SUM(recive_stock_level) AS total_qty FROM product_stock WHERE product_id = ? AND lotno = ? AND product_grade_id = ?";
            $query = $this->db->query($sql2, array((string)$product_id, (string)$lotno, (string)$grade));
            $out4 = $query->result_array();
            if (!empty($out4) && floatval($out4[0]['total_qty']) > 0 && floatval($out4[0]['total_cost']) > 0) {
                $price = round(floatval($out4[0]['total_cost']) / floatval($out4[0]['total_qty']), 2);
            } else {
                $prow = $this->db->select('purchase_rate')->get_where('product', array('product_id' => intval($product_id)))->row_array();
                $price = (!empty($prow['purchase_rate']) && floatval($prow['purchase_rate']) > 0) ? floatval($prow['purchase_rate']) : '0';
            }
        }
        
        if($price>0){return $price;}else{return '0';}
    }//function close


    //save po rec qty when invoice enter
    function recieve_qty_amount($id,$qty,$cost)
    {
        $today=date("Y-m-d H:i:s");
        $user_email = $this->session->userdata('login_emp_id');
        
        $where7=" po_entry_details_id='$id'   ";
        $qry = $this->db->select('*')->where($where7)->get('po_entry_details');$out7= $qry->result_array();
        if(!empty($out7) and count($out7)>0)
        {
            $rev_qunt = round(floatval($out7[0]['rev_qunt']) + floatval($qty), 2);
            $rev_amount = round(floatval($out7[0]['rev_amount']) + floatval($cost), 2);
            $total = floatval($out7[0]['qunt']);
            if($rev_qunt>=$total){$stage=1;}else{$stage=0;}
            
            //--------------------------update PO
            $data3=array(
                            'rev_qunt'=>"$rev_qunt",
                            'rev_amount'=>"$rev_amount",
                            'stage'=>"$stage",
                            'update_by'=>"$user_email",
                            'update_date'=>"$today",
                        );
            $this->db->update('po_entry_details',$data3,$where7);
        }	
    
    }//function close

    //---------------------------------------save opening balance
    function min_recieve_qty_amount($id,$qty,$cost)
    {
        $today=date("Y-m-d H:i:s");
        $user_email=$this->session->userdata('login_emp_id');
        
        $where7=" po_entry_details_id='$id'   ";
        $qry = $this->db->select('*')->where($where7)->get('po_entry_details');
        $out7= $qry->result_array();
        if(!empty($out7) and count($out7)>0)
        {
            $rev_qunt = max(0, round(floatval($out7[0]['rev_qunt']) - floatval($qty), 2));
            $rev_amount = max(0, round(floatval($out7[0]['rev_amount']) - floatval($cost), 2));
            $total = floatval($out7[0]['qunt']);
            if($rev_qunt>=$total){$stage=1;}else{$stage=0;}
            
            //--------------------------update PO
            $data3=array(
                            'rev_qunt'=>"$rev_qunt",
                            'rev_amount'=>"$rev_amount",
                            'stage'=>"$stage",
                            'update_by'=>"$user_email",
                            'update_date'=>"$today",
                        );
            $this->db->update('po_entry_details',$data3,$where7);
        }	
    
    }//function close


    
    







    //get_po_invoice_qc_row_test_with_invoice_id search
    public function get_po_invoice_qc_row_test_with_invoice_id($invoice_deatils_id)
	{
        $sql = "SELECT Q.*,
            S.name as sname,
            P.name as pname,
            U.name as uname	
            FROM product_invoice_row_qc_test as Q
            LEFT JOIN product_invoice_entry_details as A ON  Q.invoice_deatils_id = A.details_id
            LEFT JOIN product_invoice_entry as B ON A.product_invoice_entry_id = B.product_invoice_entry_id
            LEFT JOIN supplier as S ON B.supplier_id = S.id
            LEFT JOIN product as P ON A.product_id = P.product_id
            LEFT JOIN unit as U ON A.unitname_id = U.unit_id
            where  Q.invoice_deatils_id='$invoice_deatils_id' 
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    
     //po invoice product search
     function product_group_by_rod($search)
     {
         $sql="	SELECT A.*,Q.*,
                     SUM(A.net) as total_qty_list,
                     SUM(A.amount) as total_amount_list,
                     SUM(A.package) as total_package_list,
                     B.raw_material_from,
                     B.invoice_no,
                     S.name as sname,
                     P.name as pname,
                     U.name as uname,
                     G.name as gname	
 
                    FROM product_invoice_entry_details  as A
                    LEFT JOIN product_invoice_entry as B ON A.product_invoice_entry_id = B.product_invoice_entry_id 
                    LEFT JOIN supplier as S ON B.supplier_id = S.id
                    LEFT JOIN product as P ON A.product_id = P.product_id
                    LEFT JOIN unit as U ON A.unitname_id = U.unit_id
                    LEFT JOIN product_invoice_row_qc_test as Q ON  Q.invoice_deatils_id = A.details_id
                    LEFT JOIN product_grade as G ON G.id = Q.product_grade
                     
                    where 1=1  $search     
                    GROUP BY A.product_invoice_entry_id,A.product_id,A.price,A.notrepeat
                 ";	
        $query = $this->db->query($sql);
        return $query->result_array();	
     }//function close

    public function po_rod_show_table($details_id,$min_bl,$max_bl,$rod_category,$issued)
    {
        $blres = $this->Base->get_breakingload_category($min_bl,$max_bl,0);
        if(!empty($blres)){
            $minMaxBL = $this->Base->get_breakingload_min_max($blres[2],$blres[3],$blres[4],$blres[5],$rod_category);
        }else{$minMaxBL ="NaN";}
        //print_r($blres);//find min max is aviavle in product_invoice_row_qc_test

        //getting 10% of min & max BL
        $min_bl_per_val = 0;
        $max_bl_per_val = 0;
        $per = 5;
        if($min_bl >0 ){$min_bl_per_val = round($min_bl + ($per/100*$min_bl));}
        if($max_bl >0 ){$max_bl_per_val = round($max_bl - ($per/100*$max_bl));}

        // echo $min_bl.', '.$min_bl_per_val;
        // echo "<br>";
        // echo $max_bl_per_val.', '.$max_bl;
        
        if($issued == "YES"){
            $rods = $this->Pomodel->get_po_invoice_qc_row_test_coils_with_category_coilsno_not_issue($details_id,$rod_category);
        }else{
            $rods = $this->Pomodel->get_po_invoice_qc_row_test_coils_with_category_coilsno($details_id,$rod_category);
        }
        
        if(!empty($rods)){
            $no_of_rods = count($rods);
            $coilList = "";
            foreach($rods as $rod)
            {
                $minArrow = ""; 
                $maxArrow = "";
                if($min_bl > 0 && $min_bl_per_val >0 && $rod['breaking_load'] > 0 && $rod['breaking_load'] >= $min_bl && $rod['breaking_load'] <= $min_bl_per_val){
                    $minArrow="<i class='i-Left text-danger font-weight-bold'></i> ";
                }
                if($max_bl > 0 && $max_bl_per_val >0 && $rod['breaking_load'] > 0 && $rod['breaking_load'] <= $max_bl && $rod['breaking_load'] >= $max_bl_per_val){
                    $maxArrow="<i class='i-Right text-danger font-weight-bold'></i> ";
                }
                
                
                $coilList.= $minArrow.$rod['coil_no']." (B.L: ". $rod['breaking_load'].") ".$maxArrow."~". $rod['coil_test_d'].", " ;
            }
            // echo $coilList;
        }else{
            $no_of_rods = "";
            $coilList = "";
        }

        return array($minMaxBL, $no_of_rods, $coilList);
    }//function close

    public function po_rod_show_table_display_rod_box($rods_result)
    {
        $rodList = explode(",",$rods_result[2]);
        ?>
            <ul style="list-style-type: none;margin: 0;padding: 0;">
                <li>B.L Min-Max: <span style="color:blue"><?php echo $rods_result[0];?></span></li>
                <li>No of Rods: <span style="color:blue"><?php echo $rods_result[1];?></span></li>
                <li>Rod List: 
                    <ul style="margin: 0;">
                        <?php 
                            foreach($rodList as $rl){
                                if(strlen($rl) < 2)continue;
                                $r = explode("~",$rl);
                                $base_rod_id = $r[1];
                                $coilsList = $this->Qcmodel->getAllWdCoilsList_from_base_rodid_onlycount($base_rod_id);
                                ?>
                                    <li <?php if($coilsList >0){?> style=' color:gray; text-decoration: underline overline dotted red;' <?php }else{?>style='font-weight:bold' <?php }?> >
                                        <?php 
                                            echo $r[0];
                                            if($coilsList >0){
                                            ?>
                                                <button  style="background-color:<?php echo $this->Company->table_bg_color();?>; color:<?php echo $this->Company->table_ft_color();?>;" type="button" data-toggle="modal" id="<?php echo $base_rod_id;?>"  onclick='fun_get_cust_details(this.id)'  data-target="#exampleModal"><?php echo $coilsList;?></button>
                                                <?php 
                                            }?>
                                    </li>
                                <?php
                            }
                        ?>
                    </ul>  
                </li>
            </ul>
        <?php
    }//function close



    public function get_po_invoice_qc_row_test_coils_with_invoice_id($invoice_deatils_id)
	{
        $sql = "SELECT A.*
            FROM product_invoice_row_qc_test_coilswise as A
            where  A.invoice_deatils_id='$invoice_deatils_id' 
            ORDER BY A.coil_no
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_po_invoice_qc_row_test_coils_with_category($invoice_deatils_id)
	{
        $sql = "SELECT count(A.coil_test_d) no_of_coils,A.coil_no,A.bl_category,A.bl_color
            FROM product_invoice_row_qc_test_coilswise as A
            where  A.invoice_deatils_id='$invoice_deatils_id' 
            GROUP BY A.bl_category
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    public function get_po_invoice_qc_row_test_coils_with_category_coilsno($invoice_deatils_id,$category)
	{
        $sql = "SELECT A.coil_test_d,A.coil_no,A.breaking_load
            FROM product_invoice_row_qc_test_coilswise as A
            where  A.invoice_deatils_id='$invoice_deatils_id' and A.bl_category= '$category'
            GROUP BY A.coil_no
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_po_invoice_qc_row_test_coils_with_category_coilsno_not_issue($invoice_deatils_id,$category)
	{
        $sql = "SELECT A.coil_test_d,A.coil_no,A.breaking_load
            FROM product_invoice_row_qc_test_coilswise as A
            where  A.invoice_deatils_id='$invoice_deatils_id' and A.bl_category= '$category' and coil_issue < 1
            GROUP BY A.coil_no
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    public function get_all_heatno_colino_from_fsize_grade($fsize,$grade)
	{
        $sql = "SELECT A.coil_test_d,A.heat_no,A.coil_no,L.name as lotname
            FROM product_invoice_row_qc_test_coilswise as A
            LEFT JOIN product_invoice_row_qc_test as B ON A.invoice_deatils_id = B.invoice_deatils_id
            LEFT JOIN pickling_production as P ON P.coil_test_d = A.coil_test_d
            LEFT JOIN product_lotno as L ON L.id = P.lotno
            where  A.finish_size='$fsize' and B.product_grade='$grade' and coil_issue=1 and coil_used < 1
            GROUP BY A.heat_no,A.coil_no ORDER BY A.coil_no,A.heat_no
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_all_heatno_colino_from_coil_id($coil_test_d)
	{
        $sql = "SELECT A.coil_test_d,A.finish_size,A.heat_no,A.coil_no,B.min_bl,B.max_bl,B.invoice_deatils_id,A.breaking_load,A.uts,A.bl_category,A.bl_color,
                        B.qc_row_test_date,A.torsion_test,A.bend_test,A.ra_per,A.rdarea,G.name as gname,L.name as lotname
            FROM product_invoice_row_qc_test_coilswise as A
            LEFT JOIN product_invoice_row_qc_test as B ON A.invoice_deatils_id = B.invoice_deatils_id
            LEFT JOIN product_grade as G ON G.id = B.product_grade
            LEFT JOIN pickling_production as P ON P.coil_test_d = A.coil_test_d
            LEFT JOIN product_lotno as L ON L.id = P.lotno
            where  A.coil_test_d = '$coil_test_d'
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    public function get_all_heatno_colino_from_rodSize($rodSize,$fdate,$tdate)
    {
        if (!is_array($rodSize)) {
            $rodSize = array_filter(array_map('trim', explode(',', (string)$rodSize)), function($v){ return $v !== ''; });
        } else {
            $rodSize = array_map('trim', $rodSize);
            $rodSize = array_filter($rodSize, function($v){ return $v !== ''; });
        }

        if (empty($rodSize)) {
            return [];
        }

        // escape each value to avoid SQL injection
        $escapedValues = array_map([$this->db, 'escape'], $rodSize);

        $sql = "SELECT A.coil_test_d, A.finish_size, A.invoice_deatils_id
                FROM product_invoice_row_qc_test_coilswise AS A
                LEFT JOIN product_invoice_entry_details AS B ON A.invoice_deatils_id = B.details_id
                WHERE B.invoice_date BETWEEN '$fdate' AND '$tdate' and  A.finish_size IN (" . implode(',', $escapedValues) . ")";

        $query = $this->db->query($sql);
        return $query->result_array();
    }


    


    //log search 
    public function get_all_not_issue_colino_search($search)
    {
        ///$sql = " SELECT * FROM qc_pickling_test as A   WHERE 1=1  $search   ";
        $sql = "SELECT A.*
            FROM product_invoice_row_qc_test_coilswise as A
            LEFT JOIN product_invoice_row_qc_test as B ON A.invoice_deatils_id = B.invoice_deatils_id
            WHERE  1=1  $search 
            
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    } //function close


    //rod coilno size wise
    public function get_all_not_issue_colino_groupby_size($coil_issue)
	{
        if(!empty($coil_issue) && $coil_issue == 'ALL'){ $coil_filter = "1=1";}else{ $coil_filter = " A.coil_issue = '$coil_issue' ";}
        $sql = "SELECT A.finish_size
            FROM product_invoice_row_qc_test_coilswise as A
            WHERE   $coil_filter
            GROUP BY A.finish_size ORDER BY A.finish_size ASC
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //rod coilno heat_no wise
    public function get_all_not_issue_colino_groupby_heat($coil_issue)
	{
        if(!empty($coil_issue) && $coil_issue == 'ALL'){ $coil_filter = "1=1";}else{ $coil_filter = " A.coil_issue = '$coil_issue' ";}
        $sql = "SELECT A.heat_no
            FROM product_invoice_row_qc_test_coilswise as A
            WHERE   $coil_filter
            GROUP BY A.heat_no ORDER BY A.heat_no ASC
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    //rod coilno grade wise
    public function get_all_not_issue_colino_groupby_grade($coil_issue)
	{
        if(!empty($coil_issue) && $coil_issue == 'ALL'){ $coil_filter = "1=1";}else{ $coil_filter = " A.coil_issue = '$coil_issue' ";}
        $sql = "SELECT B.product_grade,G.name as gname
            FROM product_invoice_row_qc_test_coilswise as A
            LEFT JOIN product_invoice_row_qc_test as B ON A.invoice_deatils_id = B.invoice_deatils_id
            LEFT JOIN product_grade as G ON G.id =B.product_grade
            WHERE   $coil_filter
            GROUP BY B.product_grade ORDER BY G.name ASC
        ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    

    //get rod
    public function fun_wire_rod_query($size,$grade)
	{
        $where = "  and  A.finish_size='$size'  and  B.product_grade ='$grade' and  A.coil_issue <1 ORDER BY A.bl_category ASC  ";
		return $this->get_all_not_issue_colino_search($where);
    }//function close

    public function fun_wire_rod_size_grade_wise_query()
	{
        $sql = "SELECT 
                    G.name AS gname,
                    A.finish_size,
                    COUNT(A.coil_test_d) AS nos,
                    GROUP_CONCAT(A.coil_no ORDER BY A.coil_no ASC SEPARATOR ', ') AS coil_numbers
                FROM product_invoice_row_qc_test_coilswise AS A
                LEFT JOIN product_invoice_row_qc_test AS B 
                    ON A.invoice_deatils_id = B.invoice_deatils_id
                LEFT JOIN product_grade AS G 
                    ON G.id = B.product_grade
                WHERE A.coil_issue < 1 
                GROUP BY A.finish_size, B.product_grade  
                ORDER BY A.finish_size ASC;  
        ";
        $query = $this->db->query($sql);
        return $result =  $query->result_array();
    }//function close

    //count rod
    public function count_all_not_issue_colino($size,$grade)
    {
        ///$sql = " SELECT * FROM qc_pickling_test as A   WHERE 1=1  $search   ";
        $sql = "SELECT count(A.coil_test_d) as nos
            FROM product_invoice_row_qc_test_coilswise as A
            LEFT JOIN product_invoice_row_qc_test as B ON A.invoice_deatils_id = B.invoice_deatils_id
            WHERE A.finish_size='$size'  and  B.product_grade ='$grade' and  A.coil_issue <1 
        ";
        $query = $this->db->query($sql);
        $result =  $query->result_array();
        return $result[0]['nos'];
    } //function close




    public function fun_wire_rod_list($result,$rods)
	{
        $rod = explode(',',$rods);
        ?>
            <table border="1" width="100%">
                <tr style="background-color: #d4d5d6;">
                    <th>Sno</th>
                    <th>Choose</th>
                    <th>Coil No</th>
                    <th>Heat No</th>
                    <th>Size</th>
                    <th>B.L.</th>
                    <th>BL Category</th>
                    
                    <th>Torsion Test</th>
                    <th>Band Test</th>
                    <th>RD (mm)</th>
                    <th>% RA</th>
                </tr>
                <?php 
                    $i=1;
                    foreach($result as $r){
                        if(isset($r['issue_date']) && $r['issue_date'] != '0000-00-00'){$issue_date=$this->Base->change_date_dmy($r['issue_date']);}else{$issue_date='';}
                        ?>
                            <tr >
                                <td><?php echo $i;?></td>
                                <td title="<?php echo $r['coil_test_d'];?>"> <input type="checkbox" <?php if(in_array($r['coil_no'], $rod)){echo "checked";}?>  name='coilId' value="<?php echo $r['coil_no'];?>"> </td>
                                <td><?php echo $r['coil_no'];?></td>
                                <td><?php echo $r['heat_no'];?></td>
                                <td><?php echo $r['finish_size'];?></td>
                                <td><?php echo $r['breaking_load'];?></td>

                                <td  style="background-color:<?php echo $r['bl_color'];?>;color:white;"><?php echo $r['bl_category'];?></td>
                                <td><?php echo $r['torsion_test'];?></td>
                                <td><?php echo $r['bend_test'];?></td>
                                <td><?php echo $r['ra_per'];?></td>
                                <td><?php echo $r['rdarea'];?></td>
                            </tr>
                        <?php
                        $i++;
                    }
                ?>
            </table>

            <script>
                function handleCheckboxClick(checkbox) {
                    let checkedBox = Array.from(document.querySelectorAll("input[type=checkbox][name=coilId]:checked"), e => e.value);
                    //console.log(checkedBox);
                    $('#useRodList').val(checkedBox);
                }

                // Get all checkboxes with name='coilId' and add onclick event listener
                document.getElementsByName('coilId').forEach(function(checkbox) {
                    checkbox.addEventListener('click', function() {
                        handleCheckboxClick(this);
                    });
                });

                
            </script>
        <?php
    }//function close




    public function fun_wire_rod_list_group_by_grade_size($result)
	{
        $totalArray= array();
        ?>
            <h4>Available Rod:</h4>
            <table border="1" width="100%">
                <tr style="background-color: #d4d5d6;">
                    <th>Sno</th>
                    <th>Size</th>
                    <th>Grade</th>
                    <th>No Of Rod</th>
                    <th>Rod List</th>
                </tr>
                <?php 
                    $i=1;
                    foreach($result as $r){
                        if(isset($r['issue_date']) && $r['issue_date'] != '0000-00-00'){$issue_date=$this->Base->change_date_dmy($r['issue_date']);}else{$issue_date='';}
                        ?>
                            <tr >
                                <td><?php echo $i;?></td>
                                <td><?php echo $r['finish_size'];?></td>
                                <td><?php echo $r['gname'];?></td>
                                <td><?php echo $totalArray[]=  $r['nos'];?></td>
                                <td><?php echo $r['coil_numbers'];?></td>
                            </tr>
                        <?php
                        $i++;
                    }
                ?>
                <tr >
                    <td>Total</td>
                    <td></td>
                    <td></td>
                    <td><?php if(!empty($totalArray))echo array_sum($totalArray);?></td>
                    <td></td>
                </tr>
            </table>

           
        <?php
    }//function close

  













}//class close



