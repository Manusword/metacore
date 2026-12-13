<?php
class Suppliermodel extends CI_Model
{
	//gst
	public function check_supplier_gst($gst)
	{
        $sql = "SELECT * FROM supplier where gst_no='$gst'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //get supplier details 
    public function get_supplier_with_id($id)
	{
        $sql = "SELECT * FROM supplier where id = '$id'  ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close

    
    //all supplier list
    public function get_all_active_supplier()
	{
        $sql = "SELECT * FROM supplier WHERE  status='Active'  ORDER by name ASC ";
        $query = $this->db->query($sql);
        return  $query->result_array();
    }//function close



    //supplier approved or not
    public function is_supplier_approved($id)
	{
        $sql = "SELECT approved_no FROM supplier WHERE  id = '$id' ";
        $query = $this->db->query($sql);
        $res = $query->result_array();
        if(!empty($res) and $res[0]['approved_no']>0){return $res[0]['approved_no'];}else{return "FALSE";}
    }//function close



    
    //supplier search
    public function get_all_supplier_with_search($search)
	{
        $sql="SELECT * FROM supplier WHERE 1=1  $search ";
        $query = $this->db->query($sql);
        return $query->result_array();
    }//function close


    //supplier gst type (intra-state vs inter-state against active company)
    public function get_supplier_gst_type($id)
	{
        $company_id = $this->session->userdata('company_id');
        $comp = $this->db->select('gstno, state, state_code')
            ->from('company')
            ->where('company_id', $company_id)
            ->get()
            ->row_array();

        $our_state_code = '';
        $our_state_name = '';
        if (!empty($comp)) {
            if (!empty($comp['state_code'])) {
                $our_state_code = str_pad(trim($comp['state_code']), 2, '0', STR_PAD_LEFT);
            } elseif (!empty($comp['gstno'])) {
                $our_state_code = substr(trim($comp['gstno']), 0, 2);
            }
            $our_state_name = strtolower(trim(isset($comp['state']) ? $comp['state'] : ''));
        }

        $res = $this->get_supplier_with_id($id);
        if (empty($res)) {
            return 'IGST';
        }

        $sup_gst = trim(isset($res[0]['gst_no']) ? $res[0]['gst_no'] : '');
        $sup_state = trim(isset($res[0]['state']) ? $res[0]['state'] : '');
        $sup_code = '';
        if (strlen($sup_gst) >= 2 && ctype_digit(substr($sup_gst, 0, 2))) {
            $sup_code = substr($sup_gst, 0, 2);
        } elseif (preg_match('/\((\d{1,2})\)/', $sup_state, $m)) {
            $sup_code = str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }

        $sup_state_clean = strtolower(trim(preg_replace('/\s*\([^)]*\)/', '', $sup_state)));

        if (($our_state_code !== '' && $sup_code !== '' && $sup_code === $our_state_code) ||
            ($our_state_name !== '' && $sup_state_clean !== '' && $sup_state_clean === $our_state_name)) {
            return "SGST & CGST";
        }
        return "IGST";
    }//function close





}//class close



