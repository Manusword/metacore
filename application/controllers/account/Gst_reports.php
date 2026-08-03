<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gst_reports extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('account/Account_model', 'Acc');
        $user_email = $this->session->userdata('login_username');
        if (!$user_email) redirect('Welcome/');
    }

    // ------- GSTR-1 B2B Summary (Outward Sales with GSTIN customers)
    public function gstr1() {
        $from_date = $this->input->post('from_date') ?: date('Y-m-01');
        $to_date   = $this->input->post('to_date')   ?: date('Y-m-t');

        $result['from_date'] = $from_date;
        $result['to_date']   = $to_date;
        $result['b2b']       = $this->Acc->get_gst_b2b_summary($from_date, $to_date);
        $result['hsn']       = $this->Acc->get_gst_hsn_summary($from_date, $to_date);

        $this->load->view('account/gst_reports', $result);
    }
}
