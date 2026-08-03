<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Brs extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('account/Account_model', 'Acc');
        $user_email = $this->session->userdata('login_username');
        if (!$user_email) redirect('Welcome/');
    }

    // ------- BRS List (filter by bank ledger & date)
    public function index() {
        // Get all bank-type ledgers (Group 1 = Cash & Bank, or simply all ledgers)
        $result['ledgers']    = $this->Acc->get_ledgers();
        $result['entries']    = [];
        $result['from_date']  = date('Y-m-01');
        $result['to_date']    = date('Y-m-t');
        $result['ledger_id']  = '';
        $this->load->view('account/brs', $result);
    }

    // ------- BRS filtered (AJAX POST)
    public function filter() {
        $ledger_id = $this->input->post('ledger_id');
        $from_date = $this->input->post('from_date') ?: date('Y-m-01');
        $to_date   = $this->input->post('to_date')   ?: date('Y-m-t');

        $result['ledgers']   = $this->Acc->get_ledgers();
        $result['entries']   = $ledger_id ? $this->Acc->get_brs_entries($ledger_id, $from_date, $to_date) : [];
        $result['from_date'] = $from_date;
        $result['to_date']   = $to_date;
        $result['ledger_id'] = $ledger_id;
        $this->load->view('account/brs', $result);
    }

    // ------- Save clearance date for an entry (AJAX POST)
    public function save_clearance() {
        $entry_id      = $this->input->post('entry_id');
        $clearance_date= $this->input->post('clearance_date');
        if (!$entry_id) { echo "Invalid"; return; }
        $ok = $this->Acc->save_brs_clearance($entry_id, $clearance_date);
        echo $ok ? "Saved" : "Error";
    }
}
