<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Balance_sheet extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('account/Account_model', 'Acc');
        $user_email = $this->session->userdata('login_username');
        if (!$user_email) redirect('Welcome/');
    }

    public function index() {
        $result = $this->Acc->get_balance_sheet();
        $result['closing_stock'] = $this->Acc->get_closing_stock_value();
        $this->load->view('account/balance_sheet', $result);
    }
}
