<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Voucher extends CI_Controller {

    public function __construct() {
        parent::__construct();
        $this->load->model('account/Account_model', 'Acc');
        $user_email = $this->session->userdata('login_username');
        if (!$user_email) redirect('Welcome/');
    }

    // ------- New Voucher Entry Form
    public function index() {
        $result['ledgers'] = $this->Acc->get_ledgers();
        $this->load->view('account/voucher', $result);
    }

    // ------- Save new voucher (AJAX)
    public function save() {
        $date     = $this->input->post('date');
        $type     = $this->input->post('type');
        $narration= $this->input->post('narration');
        $entries  = $this->input->post('entries');

        if (empty($date) || empty($type) || empty($entries) || !is_array($entries)) {
            echo "Invalid voucher data or missing entries.";
            return;
        }

        $res = $this->Acc->save_voucher($date, $type, $narration, $entries);
        if ($res['status'] === 'success') {
            echo "Save~" . $res['voucher_no'];
        } else {
            echo $res['message'];
        }
    }

    // ------- Voucher List
    public function voucher_list() {
        $from_date = $this->input->post('from_date') ?: date('Y-m-01');
        $to_date   = $this->input->post('to_date')   ?: date('Y-m-t');
        $type      = $this->input->post('vtype')     ?: null;

        $result['from_date'] = $from_date;
        $result['to_date']   = $to_date;
        $result['vtype']     = $type;
        $result['vouchers']  = $this->Acc->get_voucher_list($from_date, $to_date, $type);

        $this->load->view('account/voucher_list', $result);
    }

    // ------- Edit Voucher Form (GET/POST)
    public function edit($voucher_id = null) {
        if (!$voucher_id) show_404();

        $result['voucher_id'] = $voucher_id;
        $result['detail']     = $this->Acc->get_voucher_detail($voucher_id);
        $result['ledgers']    = $this->Acc->get_ledgers();

        if (!$result['detail']) {
            show_error('Voucher not found.');
            return;
        }

        $this->load->view('account/voucher_edit', $result);
    }

    // ------- Update Voucher (AJAX)
    public function update() {
        $voucher_id = $this->input->post('voucher_id');
        $date       = $this->input->post('date');
        $narration  = $this->input->post('narration');
        $amount     = $this->input->post('amount');
        $entries    = $this->input->post('entries');

        if (!$voucher_id || !$date || !is_array($entries)) {
            echo "Invalid data.";
            return;
        }

        $ok = $this->Acc->update_voucher($voucher_id, $date, $narration, $amount, $entries);
        echo $ok ? "Updated" : "Error: Period may be locked or DB error.";
    }

    // ------- Cancel Voucher (AJAX)
    public function cancel() {
        $voucher_id = $this->input->post('voucher_id');
        if (!$voucher_id) { echo "Invalid"; return; }
        $ok = $this->Acc->cancel_voucher($voucher_id);
        echo $ok ? "Cancelled" : "Error: Voucher may be in a locked period or does not exist.";
    }

    // ------- Delete Voucher (AJAX)
    public function delete() {
        $voucher_id = $this->input->post('voucher_id');
        if (!$voucher_id) { echo "Invalid"; return; }
        $ok = $this->Acc->delete_voucher_by_id($voucher_id);
        echo $ok ? "Deleted" : "Error: Voucher may be in a locked period, does not exist, or is auto-generated.";
    }
}
