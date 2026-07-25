<?php
class Invoice_model extends CI_Model {
    public function __construct() {
        parent::__construct();
    }

    public function product_group_by_rate($search) {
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
    }

    public function qc_product_group_by_rate($search) {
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
    }
}
