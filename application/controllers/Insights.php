<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Insights extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Insightsmodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /* ================= 1. OPERATOR SKILL MATRIX & INCENTIVE ================= */
    public function operator_incentive()
    {
        $this->ensure_spa('Insights/operator_incentive');
        $from = trim((string)$this->input->get_post('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get_post('to_date')) ?: date('Y-m-d');
        $data = $this->Insightsmodel->get_operator_incentive_report($from, $to);
        $data['from_date'] = $from;
        $data['to_date']   = $to;
        $this->load->view('insights/operator_incentive', $data);
    }

    public function incentive_rules_save()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $cid = $this->Insightsmodel->cid();
        $this->db->query("
            INSERT INTO erp_incentive_rules (company_id, rate_per_kg, scrap_free_pct, scrap_penalty_per_kg, qc_pass_bonus_pct, qc_bonus_amt, min_monthly_kg)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                rate_per_kg = VALUES(rate_per_kg),
                scrap_free_pct = VALUES(scrap_free_pct),
                scrap_penalty_per_kg = VALUES(scrap_penalty_per_kg),
                qc_pass_bonus_pct = VALUES(qc_pass_bonus_pct),
                qc_bonus_amt = VALUES(qc_bonus_amt),
                min_monthly_kg = VALUES(min_monthly_kg)
        ", array(
            $cid,
            max(0, floatval($this->input->post('rate_per_kg'))),
            max(0, floatval($this->input->post('scrap_free_pct'))),
            max(0, floatval($this->input->post('scrap_penalty_per_kg'))),
            max(0, floatval($this->input->post('qc_pass_bonus_pct'))),
            max(0, floatval($this->input->post('qc_bonus_amt'))),
            max(0, floatval($this->input->post('min_monthly_kg'))),
        ));
        echo json_encode(array('status' => 'success'));
    }

    public function operator_skill_save()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $cid = $this->Insightsmodel->cid();
        $eid = intval($this->input->post('emp_id'));
        if ($eid <= 0) { echo json_encode(array('status' => 'error', 'message' => 'Invalid employee.')); return; }

        $this->db->query("
            INSERT INTO erp_operator_skills (company_id, emp_id, skill_level, machine_types, winding_rating, stranding_rating, closing_rating, qc_awareness, certified_by, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                skill_level = VALUES(skill_level),
                machine_types = VALUES(machine_types),
                winding_rating = VALUES(winding_rating),
                stranding_rating = VALUES(stranding_rating),
                closing_rating = VALUES(closing_rating),
                qc_awareness = VALUES(qc_awareness),
                certified_by = VALUES(certified_by),
                remarks = VALUES(remarks)
        ", array(
            $cid, $eid,
            trim((string)$this->input->post('skill_level')) ?: 'B',
            trim((string)$this->input->post('machine_types')),
            max(1, min(5, intval($this->input->post('winding_rating') ?: 3))),
            max(1, min(5, intval($this->input->post('stranding_rating') ?: 3))),
            max(1, min(5, intval($this->input->post('closing_rating') ?: 3))),
            max(1, min(5, intval($this->input->post('qc_awareness') ?: 3))),
            (string)($this->session->userdata('login_username') ?: 'Supervisor'),
            trim((string)$this->input->post('remarks')),
        ));
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 2. SCRAP PARETO & RECOVERY VALUE ================= */
    public function scrap_pareto()
    {
        $this->ensure_spa('Insights/scrap_pareto');
        $from = trim((string)$this->input->get_post('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get_post('to_date')) ?: date('Y-m-d');
        $data = $this->Insightsmodel->get_scrap_pareto($from, $to);
        $data['from_date'] = $from;
        $data['to_date']   = $to;
        $this->load->view('insights/scrap_pareto', $data);
    }

    public function scrap_recovery_save()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $qty  = floatval($this->input->post('qty_kg'));
        $rate = floatval($this->input->post('rate_per_kg'));
        $buyer = trim((string)$this->input->post('buyer_name'));
        if ($buyer === '' || $qty <= 0 || $rate <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Buyer, Qty and Rate are required.'));
            return;
        }
        $tot = round($qty * $rate, 2);
        $this->db->insert('erp_scrap_recoveries', array(
            'company_id'    => $this->Insightsmodel->cid(),
            'sale_date'     => trim((string)$this->input->post('sale_date')) ?: date('Y-m-d'),
            'buyer_name'    => $buyer,
            'invoice_no'    => trim((string)$this->input->post('invoice_no')),
            'material_type' => trim((string)$this->input->post('material_type')) ?: 'GI',
            'grade_name'    => trim((string)$this->input->post('grade_name')),
            'qty_kg'        => $qty,
            'rate_per_kg'   => $rate,
            'total_amount'  => $tot,
            'payment_mode'  => trim((string)$this->input->post('payment_mode')) ?: 'Bank / RTGS',
            'remarks'       => trim((string)$this->input->post('remarks')),
            'created_by'    => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        $this->Erpmodulesmodel->log_audit('ScrapRecovery', 'CREATE', $buyer, "Sold {$qty} Kg scrap @ Rs.{$rate}/Kg = Rs.{$tot}");
        echo json_encode(array('status' => 'success', 'total' => $tot));
    }

    /* ================= 3. WIRE PRICE TREND, VARIANCE ALERT & LANDED COST ================= */
    public function wire_price_trend()
    {
        $this->ensure_spa('Insights/wire_price_trend');
        $data = $this->Insightsmodel->get_wire_price_trends();
        $this->load->view('insights/wire_price_trend', $data);
    }

    public function landed_cost_save()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $qty = floatval($this->input->post('total_qty_kg'));
        $basic = floatval($this->input->post('basic_amount'));
        if ($qty <= 0 || $basic <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Total Qty (Kg) and Basic Amount are required.'));
            return;
        }
        $freight   = max(0, floatval($this->input->post('freight_amt')));
        $unloading = max(0, floatval($this->input->post('unloading_amt')));
        $other     = max(0, floatval($this->input->post('other_charges')));
        $tds_pct   = max(0, floatval($this->input->post('tds_pct')));

        $tds_amt   = round($basic * ($tds_pct / 100.0), 2);
        $overhead  = $freight + $unloading + $other;
        $net_pay   = round($basic + $overhead - $tds_amt, 2);
        $basic_kg  = round($basic / $qty, 2);
        $ovh_kg    = round($overhead / $qty, 2);
        $landed_kg = round(($basic + $overhead) / $qty, 2);

        $this->db->insert('erp_landed_cost_log', array(
            'company_id'         => $this->Insightsmodel->cid(),
            'invoice_entry_id'   => intval($this->input->post('invoice_entry_id')),
            'invoice_no'         => trim((string)$this->input->post('invoice_no')),
            'supplier_name'      => trim((string)$this->input->post('supplier_name')),
            'calc_date'          => date('Y-m-d'),
            'total_qty_kg'       => $qty,
            'basic_amount'       => $basic,
            'freight_amt'        => $freight,
            'unloading_amt'      => $unloading,
            'other_charges'      => $other,
            'tds_pct'            => $tds_pct,
            'tds_amount'         => $tds_amt,
            'net_payable'        => $net_pay,
            'basic_rate_per_kg'  => $basic_kg,
            'overhead_per_kg'    => $ovh_kg,
            'landed_rate_per_kg' => $landed_kg,
            'remarks'            => trim((string)$this->input->post('remarks')),
            'created_by'         => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        echo json_encode(array('status' => 'success', 'landed_rate_per_kg' => $landed_kg, 'tds_amount' => $tds_amt, 'net_payable' => $net_pay));
    }

    public function send_price_alert_tg()
    {
        header('Content-Type: application/json');
        $item = trim((string)$this->input->post('product_name'));
        $avg  = floatval($this->input->post('avg_rate'));
        $lat  = floatval($this->input->post('latest_rate'));
        $pct  = floatval($this->input->post('diff_pct'));
        $this->load->model('Digestmodel');
        $sent = $this->Digestmodel->send_instant_alert(
            "Raw Wire Price Spike (+{$pct}%)",
            "Wire: {$item}\nAvg Rate: ₹{$avg}/Kg\nLatest Rate: ₹{$lat}/Kg (+" . round($lat - $avg, 2) . "/Kg)",
            $this->Insightsmodel->cid()
        );
        echo json_encode(array('status' => 'success', 'sent' => $sent));
    }

    /* ================= 4. CASH FLOW FORECAST & DAILY KARCHA / KAMAI ================= */
    public function cashflow_daily()
    {
        $this->ensure_spa('Insights/cashflow_daily');
        $from = trim((string)$this->input->get_post('from_date')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get_post('to_date')) ?: date('Y-m-d');
        $data = $this->Insightsmodel->get_cashflow_and_daily($from, $to);
        $data['from_date'] = $from;
        $data['to_date']   = $to;
        $this->load->view('insights/cashflow_daily', $data);
    }

    public function cashbook_save()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $title = trim((string)$this->input->post('party_or_title'));
        $amt   = floatval($this->input->post('amount'));
        if ($title === '' || $amt <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Description and Amount > 0 are required.'));
            return;
        }
        $type = (strcasecmp(trim((string)$this->input->post('entry_type')), 'Income') === 0) ? 'Income' : 'Expense';
        $this->db->insert('erp_daily_cashbook', array(
            'company_id'     => $this->Insightsmodel->cid(),
            'entry_date'     => trim((string)$this->input->post('entry_date')) ?: date('Y-m-d'),
            'entry_type'     => $type,
            'category'       => trim((string)$this->input->post('category')) ?: ($type === 'Income' ? 'Sales Receipt' : 'Factory Expense'),
            'party_or_title' => $title,
            'amount'         => round($amt, 2),
            'payment_mode'   => trim((string)$this->input->post('payment_mode')) ?: 'Cash',
            'ref_no'         => trim((string)$this->input->post('ref_no')),
            'remarks'        => trim((string)$this->input->post('remarks')),
            'created_by'     => (string)($this->session->userdata('login_username') ?: 'Admin'),
        ));
        echo json_encode(array('status' => 'success'));
    }

    public function cashbook_delete()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $this->Insightsmodel->cid())->delete('erp_daily_cashbook');
        }
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 5. APPROVAL WORKFLOW MATRIX (ERP + TELEGRAM) ================= */
    public function approvals()
    {
        $this->ensure_spa('Insights/approvals');
        $data = $this->Insightsmodel->get_pending_approvals();
        $this->load->view('insights/approvals', $data);
    }

    public function approval_action()
    {
        header('Content-Type: application/json');
        $type = trim((string)$this->input->post('type'));
        $id   = intval($this->input->post('id'));
        $dec  = trim((string)$this->input->post('decision'));
        $actor = (string)($this->session->userdata('login_username') ?: 'Admin');
        $res = $this->Insightsmodel->apply_approval_action($type, $id, $dec, $actor);
        echo json_encode($res);
    }

    public function approval_push_tg()
    {
        header('Content-Type: application/json');
        $type = trim((string)$this->input->post('type'));
        $id   = intval($this->input->post('id'));
        $res = $this->Insightsmodel->send_approval_to_telegram($type, $id, $this->Insightsmodel->cid());
        echo json_encode($res);
    }

    /* ================= 6. CCTV / GATE DISPATCH PHOTO PROOF ================= */
    public function media_list()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $mt = preg_replace('/[^a-z0-9_]/i', '', (string)$this->input->get_post('module_type')) ?: 'dispatch';
        $rid = intval($this->input->get_post('ref_id'));
        $rows = $this->db->query("
            SELECT id, photo_label, file_path, uploaded_by, uploaded_at
            FROM erp_media_proofs
            WHERE module_type = ? AND ref_id = ?
            ORDER BY id DESC
        ", array($mt, $rid))->result_array();
        foreach ($rows as &$r) {
            $r['url'] = base_url($r['file_path']);
        }
        unset($r);
        echo json_encode(array('status' => 'success', 'rows' => $rows));
    }

    public function media_upload()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $mt = preg_replace('/[^a-z0-9_]/i', '', (string)$this->input->post('module_type')) ?: 'dispatch';
        $rid = intval($this->input->post('ref_id'));
        $lbl = trim((string)$this->input->post('photo_label')) ?: 'Loading Photo';
        if ($rid <= 0 || empty($_FILES['photo']['tmp_name'])) {
            echo json_encode(array('status' => 'error', 'message' => 'Please select a photo to upload.'));
            return;
        }
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION) ?: 'jpg');
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'Only JPG, PNG, or WEBP images allowed.'));
            return;
        }
        $dir = FCPATH . 'uploads/proofs/';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $fname = $mt . '_' . $rid . '_' . date('Ymd_His') . '_' . substr(md5(uniqid()), 0, 5) . '.' . $ext;
        if (!@move_uploaded_file($_FILES['photo']['tmp_name'], $dir . $fname)) {
            echo json_encode(array('status' => 'error', 'message' => 'Failed saving photo file on server.'));
            return;
        }
        $rel = 'uploads/proofs/' . $fname;
        $this->db->insert('erp_media_proofs', array(
            'company_id'  => $this->Insightsmodel->cid(),
            'module_type' => $mt,
            'ref_id'      => $rid,
            'photo_label' => $lbl,
            'file_path'   => $rel,
            'uploaded_by' => (string)($this->session->userdata('login_username') ?: 'Gate'),
        ));
        echo json_encode(array('status' => 'success', 'url' => base_url($rel), 'message' => 'Photo proof uploaded!'));
    }

    public function media_delete()
    {
        header('Content-Type: application/json');
        $this->Insightsmodel->ensure_tables();
        $id = intval($this->input->post('id'));
        $row = $this->db->get_where('erp_media_proofs', array('id' => $id))->row_array();
        if ($row) {
            $full = FCPATH . ltrim((string)$row['file_path'], '/\\');
            if (is_file($full)) @unlink($full);
            $this->db->where('id', $id)->delete('erp_media_proofs');
        }
        echo json_encode(array('status' => 'success'));
    }
}
