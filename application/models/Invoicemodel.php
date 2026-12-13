<?php
class Invoicemodel extends CI_Model
{
	//get total stock qty with product id
	public function get_product_last_invoice_entry_rate($product_id,$supplier_id,$val)
	{
        $sup_op = ($val == 'same_supplier') ? '=' : '!=';
        $sql = "SELECT A.price, A.invoice_date, A.details_id, S.name as sname
                FROM product_invoice_entry_details AS A
                INNER JOIN product_invoice_entry AS PIE ON PIE.product_invoice_entry_id = A.product_invoice_entry_id
                INNER JOIN product AS P ON P.product_id = A.product_id
                LEFT JOIN supplier AS S ON A.supplier_id = S.id
                WHERE A.product_id = ?
                  AND A.supplier_id $sup_op ?
                  AND PIE.status = 'Active'
                  AND (P.save_date IS NULL OR P.save_date = '0000-00-00 00:00:00' OR PIE.save_date >= P.save_date)
                ORDER BY A.invoice_date DESC, A.details_id DESC
                LIMIT 1";
        $query = $this->db->query($sql, array($product_id, $supplier_id));
        return $query->result_array();
    }//function close





}//class close



