<?php
class Productmodel extends CI_Model
{
	//get product details form id
	public function get_product_data_with_id($id)
	{
        $sql = "SELECT A.*,C.name as cname,U.name as uname 
                FROM product as A 
                LEFT JOIN category C ON C.category_id=A.category_id
                LEFT JOIN unit as U ON U.unit_id = A.unit_id
                where A.product_id = '$id'
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //all row matrial list
    public function get_row_product_list()
	{
        $sql = "SELECT A.*,C.name as cname,U.name as uname FROM product as A 
                LEFT JOIN category C ON C.category_id=A.category_id
                LEFT JOIN unit as U ON U.unit_id = A.unit_id
                where A.row_mat_puc =1  
                ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get product details form id
	public function get_product_column_data_with_id($id,$field)
	{
        $sql = "SELECT $field FROM product where product_id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get product details form cat and name
    public function get_product_data_with_name_and_category($name,$category_id)
	{
        $sql = "SELECT * FROM product where name = '$name' and   category_id='$category_id' ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get_default_category_product_search
    public function get_default_category_product_search()
	{
        $row = $this->db->query(
            "SELECT category_id FROM category WHERE product_type = 'FG' AND status = 'Active' ORDER BY category_id ASC LIMIT 1"
        )->row_array();
        if (!empty($row['category_id'])) {
            return (string)$row['category_id'];
        }
        return '8';
    }//function close

    


    //product search with category and product name
    public function get_all_product_with_search($search)
	{
        $sql="
					SELECT  
					A.no_of_days,A.product_id,A.size,A.name,A.economic,A.reorder,A.max_level,A.status,A.repeated,A.row_mat_puc,A.details,A.con_mat_puc,
					A.product_type,A.hsn_code,A.sgst,A.cgst,A.igst,A.brand,A.purchase_rate,A.sales_rate,
					B.name as cat,
					C.name as unit
					FROM product as A 
                    LEFT JOIN category B ON B.category_id=A.category_id
					LEFT JOIN unit as C ON C.unit_id = A.unit_id
					WHERE 1=1  $search 
				";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close



    //product_autocomplate_search
    public function product_autocomplate_search_via_name($name)
	{
        $clean = trim((string)$name);
        $this->db->select('product_id, name, size');
        $this->db->from('product');
        $this->db->where('status', 'Active');

        if ($clean !== '') {
            $tokens = preg_split('/\s+/', $clean);
            foreach ($tokens as $tok) {
                $tok = trim($tok);
                if ($tok === '') continue;
                $this->db->group_start();
                $this->db->like('name', $tok);
                $this->db->or_like('size', $tok);
                $this->db->or_like('details', $tok);
                $this->db->or_like('hsn_code', $tok);
                $this->db->group_end();
            }
        }

        $this->db->order_by('name', 'ASC');
        $this->db->limit(25);
        $result = $this->db->get()->result_array();

        $output = array();
		foreach($result as $row)
		{
			$output[] = array("value" => $row['product_id'], "label" => $row['name'], "size" => $row['size']);
		}
        return $output;
    }//function close





}//class close



