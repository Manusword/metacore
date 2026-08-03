<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Audit_log extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('account/Account_model', 'Acc');
        $user_email = $this->session->userdata('login_username');
        if (!$user_email) redirect('Welcome/');
    }

    public function index() {
        $result['logs'] = $this->Acc->get_audit_log(500);
        $this->load->view('account/audit_log', $result);
    }
}
