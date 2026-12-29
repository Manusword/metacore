<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Iso extends CI_Controller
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
        $this->load->model('Isomodel');
        $this->load->model('Erpmodulesmodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    private function actor()
    {
        return (string)($this->session->userdata('login_username') ?: 'Admin');
    }

    public function index()
    {
        $this->dashboard();
    }

    /* ================= 1. ISO 9001:2015 COMPLIANCE HUB ================= */
    public function dashboard()
    {
        $this->ensure_spa('Iso/dashboard');
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'summary' => $this->Isomodel->get_dashboard_summary(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-QM-01'),
        );
        $this->load->view('iso/dashboard', $data);
    }

    /* ================= 2. DOCUMENT CONTROL & SOP VAULT (MCI-QMS-SOP-01) ================= */
    public function documents()
    {
        $this->ensure_spa('Iso/documents');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-SOP-01'),
            'rows'    => $this->db->where('company_id', $cid)->order_by('doc_no', 'ASC')->get('iso_documents')->result_array(),
        );
        $this->load->view('iso/documents', $data);
    }

    public function doc_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $doc_no = strtoupper(trim((string)$this->input->post('doc_no')));
        $doc_title = trim((string)$this->input->post('doc_title'));
        if ($doc_no === '' || $doc_title === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Document No. and Title are required.'));
            return;
        }
        $payload = array(
            'company_id'     => $cid,
            'doc_no'         => $doc_no,
            'doc_title'      => $doc_title,
            'doc_type'       => trim((string)$this->input->post('doc_type')) ?: 'Form',
            'clause_ref'     => trim((string)$this->input->post('clause_ref')),
            'department'     => trim((string)$this->input->post('department')) ?: 'Quality',
            'rev_no'         => trim((string)$this->input->post('rev_no')) ?: '00',
            'effective_date' => trim((string)$this->input->post('effective_date')) ?: date('Y-m-d'),
            'erp_route'      => trim((string)$this->input->post('erp_route')),
            'owner_name'     => trim((string)$this->input->post('owner_name')) ?: $this->actor(),
            'status'         => trim((string)$this->input->post('status')) ?: 'Controlled',
            'notes'          => trim((string)$this->input->post('notes')),
            'updated_by'     => $this->actor(),
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('iso_documents', $payload);
        } else {
            $ex = $this->db->get_where('iso_documents', array('company_id' => $cid, 'doc_no' => $doc_no))->row_array();
            if (!empty($ex)) {
                $this->db->where('id', intval($ex['id']))->update('iso_documents', $payload);
            } else {
                $this->db->insert('iso_documents', $payload);
            }
        }
        $this->Erpmodulesmodel->log_audit('ISO-QMS', 'DOC_SAVE', $doc_no, "Saved controlled document {$doc_no} Rev {$payload['rev_no']}");
        echo json_encode(array('status' => 'success', 'message' => 'Controlled document saved!'));
    }

    public function doc_delete()
    {
        header('Content-Type: application/json');
        $id = intval($this->input->post('id'));
        $this->db->where('id', $id)->where('company_id', $this->Isomodel->cid())->delete('iso_documents');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 3. CALIBRATION REGISTER (MCI-QMS-F-09) — Unified with Maintenance/instruments ================= */
    public function calibration()
    {
        $this->ensure_spa('Iso/calibration');
        $this->load->model('Instrumentmodel');
        $q = trim((string)$this->input->get('q'));
        $res = $this->Instrumentmodel->get_list($q);
        $res['q'] = $q;
        $res['doc'] = $this->Isomodel->get_doc_meta('MCI-QMS-F-09');
        $this->load->view('maintenance/instruments', $res);
    }

    public function calib_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $code = strtoupper(trim((string)$this->input->post('equip_code')));
        $name = trim((string)$this->input->post('equip_name'));
        if ($code === '' || $name === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Equipment Code and Name are required.'));
            return;
        }
        $calib_dt = trim((string)$this->input->post('calib_date')) ?: date('Y-m-d');
        $freq = max(1, intval($this->input->post('freq_months') ?: 12));
        $next_dt = trim((string)$this->input->post('next_due_date'));
        if ($next_dt === '') {
            $next_dt = date('Y-m-d', strtotime("+{$freq} months", strtotime($calib_dt)));
        }
        $payload = array(
            'company_id'    => $cid,
            'equip_code'    => $code,
            'equip_name'    => $name,
            'make_model'    => trim((string)$this->input->post('make_model')),
            'serial_no'     => trim((string)$this->input->post('serial_no')),
            'range_lc'      => trim((string)$this->input->post('range_lc')),
            'location'      => trim((string)$this->input->post('location')) ?: 'QC Lab',
            'calib_date'    => $calib_dt,
            'freq_months'   => $freq,
            'next_due_date' => $next_dt,
            'agency'        => trim((string)$this->input->post('agency')),
            'cert_no'       => trim((string)$this->input->post('cert_no')),
            'result_status' => trim((string)$this->input->post('result_status')) ?: 'Pass',
            'remarks'       => trim((string)$this->input->post('remarks')),
            'created_by'    => $this->actor(),
        );
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('iso_calibration', $payload);
        } else {
            $this->db->insert('iso_calibration', $payload);
        }
        $this->Erpmodulesmodel->log_audit('ISO-QMS', 'CALIB_SAVE', $code, "Calibration recorded for {$name} (Due: {$next_dt})");
        // Auto-sync Calibration due reminder into Meeting/list_mom + Telegram alert if due soon/overdue
        if ($id === 0) {
            $this->Isomodel->sync_to_mom(
                'Reminder',
                "Calibration Due: {$code} — {$name}",
                "ISO 9001:2015 (MCI-QMS-F-09) • Agency: {$payload['agency']} • Cert: {$payload['cert_no']} • Location: {$payload['location']}",
                $next_dt, 'Quality', $this->actor(), 'High'
            );
        }
        if ($next_dt <= date('Y-m-d', strtotime('+30 days'))) {
            $this->Isomodel->send_iso_telegram("📏 <b>Calibration Alert (MCI-QMS-F-09)</b>\n<b>{$code}</b> — {$name}\nDue Date: <b>" . date('d M Y', strtotime($next_dt)) . "</b>\nLocation: {$payload['location']}");
        }
        echo json_encode(array('status' => 'success', 'message' => 'Calibration record saved & synced to Tasks!'));
    }

    public function calib_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_calibration');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 4. SUPPLIER EVALUATION SCORECARD (MCI-QMS-F-10) ================= */
    public function supplier_scorecard()
    {
        $this->ensure_spa('Iso/supplier_scorecard');
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-F-10'),
            'rows'    => $this->Isomodel->get_supplier_scorecard(),
        );
        $this->load->view('iso/supplier_scorecard', $data);
    }

    /* ================= 5. INTERNAL AUDIT & MRM REGISTER (MCI-QMS-F-11 / F-12) ================= */
    public function audits()
    {
        $this->ensure_spa('Iso/audits');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-F-11'),
            'rows'    => $this->db->where('company_id', $cid)->order_by('audit_date', 'DESC')->order_by('id', 'DESC')->get('iso_audits')->result_array(),
        );
        $this->load->view('iso/audits', $data);
    }

    public function audit_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $rtype = trim((string)$this->input->post('record_type')) ?: 'Internal Audit';
        $ano = trim((string)$this->input->post('audit_no'));
        if ($ano === '') $ano = ($rtype === 'Management Review (MRM)' ? 'MRM-' : 'IA-') . date('Ymd-His');
        $payload = array(
            'company_id'        => $cid,
            'record_type'       => $rtype,
            'audit_no'          => $ano,
            'audit_date'        => trim((string)$this->input->post('audit_date')) ?: date('Y-m-d'),
            'department'        => trim((string)$this->input->post('department')),
            'clause_ref'        => trim((string)$this->input->post('clause_ref')),
            'auditor'           => trim((string)$this->input->post('auditor')) ?: $this->actor(),
            'auditee'           => trim((string)$this->input->post('auditee')),
            'finding_type'      => trim((string)$this->input->post('finding_type')) ?: 'Observation',
            'finding_text'      => trim((string)$this->input->post('finding_text')),
            'root_cause'        => trim((string)$this->input->post('root_cause')),
            'corrective_action' => trim((string)$this->input->post('corrective_action')),
            'target_date'       => trim((string)$this->input->post('target_date')) ?: NULL,
            'status'            => trim((string)$this->input->post('status')) ?: 'Open',
            'created_by'        => $this->actor(),
        );
        if ($payload['status'] === 'Closed') $payload['closed_date'] = date('Y-m-d');
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('iso_audits', $payload);
        } else {
            $this->db->insert('iso_audits', $payload);
        }
        $this->Erpmodulesmodel->log_audit('ISO-QMS', 'AUDIT_SAVE', $ano, "{$rtype}: {$payload['finding_type']} ({$payload['department']})");
        // Auto-sync Audit / MRM into Meeting/list_mom + Telegram alert
        if ($id === 0) {
            $mom_type = (stripos($rtype, 'MRM') !== false || stripos($rtype, 'Management') !== false) ? 'Meeting' : 'Audit';
            $this->Isomodel->sync_to_mom(
                $mom_type,
                "{$rtype} ({$ano}) — {$payload['finding_type']}",
                "ISO 9001:2015 • Dept: {$payload['department']} • Clause: {$payload['clause_ref']}\nFinding: {$payload['finding_text']}\nAction: {$payload['corrective_action']}",
                $payload['target_date'] ?: date('Y-m-d'),
                $payload['department'] ?: 'Quality',
                $payload['auditor'] ?: $this->actor(),
                in_array($payload['finding_type'], array('Major NC', 'Minor NC'), true) ? 'Urgent' : 'Normal'
            );
        }
        if ($payload['status'] !== 'Closed') {
            $this->Isomodel->send_iso_telegram("🕵 <b>ISO {$rtype} Logged ({$ano})</b>\nType: <b>{$payload['finding_type']}</b> | Dept: {$payload['department']}\nFinding: " . htmlspecialchars(mb_strimwidth((string)$payload['finding_text'], 0, 120, '...')));
        }
        echo json_encode(array('status' => 'success', 'message' => 'Audit / MRM record saved & synced to Tasks!'));
    }

    public function audit_close()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())
                 ->update('iso_audits', array('status' => 'Closed', 'closed_date' => date('Y-m-d')));
        echo json_encode(array('status' => 'success'));
    }

    public function audit_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_audits');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 6. RISK REGISTER & QUALITY OBJECTIVES (MCI-QMS-F-13 / F-14) ================= */
    public function risk_objectives()
    {
        $this->ensure_spa('Iso/risk_objectives');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company'    => $this->Isomodel->get_company_info(),
            'doc_risk'   => $this->Isomodel->get_doc_meta('MCI-QMS-F-13'),
            'doc_obj'    => $this->Isomodel->get_doc_meta('MCI-QMS-F-14'),
            'risks'      => $this->db->where('company_id', $cid)->order_by('rpn_score', 'DESC')->get('iso_risks')->result_array(),
            'objectives' => $this->db->where('company_id', $cid)->order_by('obj_no', 'ASC')->get('iso_objectives')->result_array(),
        );
        $this->load->view('iso/risk_objectives', $data);
    }

    public function risk_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $sev = max(1, min(5, intval($this->input->post('severity') ?: 3)));
        $lik = max(1, min(5, intval($this->input->post('likelihood') ?: 3)));
        $desc = trim((string)$this->input->post('risk_desc'));
        if ($desc === '') { echo json_encode(array('status' => 'error', 'message' => 'Description is required.')); return; }
        $rno = trim((string)$this->input->post('risk_no')) ?: ('RSK-' . rand(100, 999));
        $payload = array(
            'company_id'      => $cid,
            'risk_no'         => $rno,
            'process_area'    => trim((string)$this->input->post('process_area')) ?: 'Production',
            'impact_type'     => trim((string)$this->input->post('impact_type')) ?: 'Risk',
            'risk_desc'       => $desc,
            'severity'        => $sev,
            'likelihood'      => $lik,
            'rpn_score'       => $sev * $lik,
            'mitigation_plan' => trim((string)$this->input->post('mitigation_plan')),
            'owner_name'      => trim((string)$this->input->post('owner_name')) ?: $this->actor(),
            'review_date'     => trim((string)$this->input->post('review_date')) ?: date('Y-m-d'),
            'status'          => trim((string)$this->input->post('status')) ?: 'Active',
        );
        if ($id > 0) $this->db->where('id', $id)->where('company_id', $cid)->update('iso_risks', $payload);
        else $this->db->insert('iso_risks', $payload);
        echo json_encode(array('status' => 'success', 'message' => 'Risk / Opportunity saved!'));
    }

    public function risk_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_risks');
        echo json_encode(array('status' => 'success'));
    }

    public function objective_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $title = trim((string)$this->input->post('objective_title'));
        if ($title === '') { echo json_encode(array('status' => 'error', 'message' => 'Objective title is required.')); return; }
        $payload = array(
            'company_id'      => $cid,
            'obj_no'          => trim((string)$this->input->post('obj_no')) ?: ('OBJ-' . rand(10, 99)),
            'department'      => trim((string)$this->input->post('department')) ?: 'Quality',
            'objective_title' => $title,
            'clause_ref'      => trim((string)$this->input->post('clause_ref')) ?: '6.2',
            'target_val'      => trim((string)$this->input->post('target_val')),
            'actual_val'      => trim((string)$this->input->post('actual_val')),
            'unit'            => trim((string)$this->input->post('unit')) ?: '%',
            'frequency'       => trim((string)$this->input->post('frequency')) ?: 'Monthly',
            'owner_name'      => trim((string)$this->input->post('owner_name')) ?: $this->actor(),
            'status'          => trim((string)$this->input->post('status')) ?: 'On Track',
            'review_date'     => date('Y-m-d'),
        );
        if ($id > 0) $this->db->where('id', $id)->where('company_id', $cid)->update('iso_objectives', $payload);
        else $this->db->insert('iso_objectives', $payload);
        echo json_encode(array('status' => 'success', 'message' => 'Quality objective saved!'));
    }

    public function objective_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_objectives');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 7. CUSTOMER FEEDBACK & TRAINING (MCI-QMS-F-15 / F-16) ================= */
    public function feedback_training()
    {
        $this->ensure_spa('Iso/feedback_training');
        $cid = $this->Isomodel->cid();
        $customers = $this->db->table_exists('customer')
            ? $this->db->select('id, name')->where('status', 'Active')->order_by('name', 'ASC')->get('customer')->result_array()
            : array();
        $data = array(
            'company'      => $this->Isomodel->get_company_info(),
            'doc_fb'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-15'),
            'doc_tr'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-16'),
            'customers'    => $customers,
            'feedbacks'    => $this->db->where('company_id', $cid)->order_by('feedback_date', 'DESC')->order_by('id', 'DESC')->get('iso_feedback')->result_array(),
            'trainings'    => $this->db->where('company_id', $cid)->order_by('training_date', 'DESC')->order_by('id', 'DESC')->get('iso_training')->result_array(),
            'skill_matrix' => $this->get_skill_matrix_data($cid),
            'only_section' => 'both',
        );
        $this->load->view('iso/feedback_training', $data);
    }

    public function customer_feedback()
    {
        $this->ensure_spa('Iso/customer_feedback');
        $cid = $this->Isomodel->cid();
        $customers = $this->db->table_exists('customer')
            ? $this->db->select('id, name')->where('status', 'Active')->order_by('name', 'ASC')->get('customer')->result_array()
            : array();
        $data = array(
            'company'      => $this->Isomodel->get_company_info(),
            'doc_fb'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-15'),
            'doc_tr'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-16'),
            'customers'    => $customers,
            'feedbacks'    => $this->db->where('company_id', $cid)->order_by('feedback_date', 'DESC')->order_by('id', 'DESC')->get('iso_feedback')->result_array(),
            'trainings'    => array(),
            'only_section' => 'feedback',
        );
        $this->load->view('iso/feedback_training', $data);
    }

    public function employee_training()
    {
        $this->ensure_spa('Iso/employee_training');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company'      => $this->Isomodel->get_company_info(),
            'doc_fb'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-15'),
            'doc_tr'       => $this->Isomodel->get_doc_meta('MCI-QMS-F-16'),
            'customers'    => array(),
            'feedbacks'    => array(),
            'trainings'    => $this->db->where('company_id', $cid)->order_by('training_date', 'DESC')->order_by('id', 'DESC')->get('iso_training')->result_array(),
            'skill_matrix' => $this->get_skill_matrix_data($cid),
            'only_section' => 'training',
        );
        $this->load->view('iso/feedback_training', $data);
    }

    public function send_reminders_telegram()
    {
        header('Content-Type: application/json');
        echo json_encode($this->Isomodel->send_iso_digest_telegram());
    }

    public function feedback_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $cname = trim((string)$this->input->post('customer_name'));
        if ($cname === '') { echo json_encode(array('status' => 'error', 'message' => 'Customer name is required.')); return; }
        $q = max(1, min(5, intval($this->input->post('quality_score') ?: 5)));
        $d = max(1, min(5, intval($this->input->post('delivery_score') ?: 5)));
        $p = max(1, min(5, intval($this->input->post('packing_score') ?: 5)));
        $s = max(1, min(5, intval($this->input->post('service_score') ?: 5)));
        $pct = round((($q + $d + $p + $s) / 20.0) * 100, 1);

        $this->db->insert('iso_feedback', array(
            'company_id'     => $cid,
            'feedback_date'  => trim((string)$this->input->post('feedback_date')) ?: date('Y-m-d'),
            'customer_id'    => intval($this->input->post('customer_id')),
            'customer_name'  => $cname,
            'contact_person' => trim((string)$this->input->post('contact_person')),
            'quality_score'  => $q,
            'delivery_score' => $d,
            'packing_score'  => $p,
            'service_score'  => $s,
            'overall_pct'    => $pct,
            'comments'       => trim((string)$this->input->post('comments')),
            'action_taken'   => trim((string)$this->input->post('action_taken')),
            'created_by'     => $this->actor(),
        ));
        $icon = ($pct < 70) ? '⚠️ LOW CSAT' : '😊';
        $this->Isomodel->send_iso_telegram("{$icon} <b>Customer Feedback Saved (MCI-QMS-F-15)</b>\nCustomer: <b>" . htmlspecialchars($cname) . "</b>\nScore: <b>{$pct}%</b> (Q:{$q} D:{$d} P:{$p} S:{$s})");
        echo json_encode(array('status' => 'success', 'message' => 'Customer feedback saved & sent to Telegram!'));
    }

    public function feedback_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_feedback');
        echo json_encode(array('status' => 'success'));
    }

    public function training_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $topic = trim((string)$this->input->post('topic'));
        if ($topic === '') { echo json_encode(array('status' => 'error', 'message' => 'Training topic is required.')); return; }
        $att_txt = trim((string)$this->input->post('attendees'));
        $att_cnt = intval($this->input->post('attendee_count'));
        if ($att_cnt <= 0 && $att_txt !== '') {
            $att_cnt = count(array_filter(array_map('trim', explode(',', $att_txt))));
        }
        $this->db->insert('iso_training', array(
            'company_id'     => $cid,
            'training_date'  => trim((string)$this->input->post('training_date')) ?: date('Y-m-d'),
            'topic'          => $topic,
            'training_type'  => trim((string)$this->input->post('training_type')) ?: 'Quality / QC',
            'department'     => trim((string)$this->input->post('department')) ?: 'Production',
            'trainer_name'   => trim((string)$this->input->post('trainer_name')) ?: $this->actor(),
            'attendees'      => $att_txt,
            'attendee_count' => $att_cnt,
            'duration_hrs'   => floatval($this->input->post('duration_hrs') ?: 1.0),
            'effectiveness'  => trim((string)$this->input->post('effectiveness')) ?: 'Effective',
            'remarks'        => trim((string)$this->input->post('remarks')),
            'created_by'     => $this->actor(),
        ));
        $this->Isomodel->send_iso_telegram("🎓 <b>Employee Training Logged (MCI-QMS-F-16)</b>\nTopic: <b>" . htmlspecialchars($topic) . "</b>\nAttendees: <b>{$att_cnt}</b> | Type: " . htmlspecialchars($this->input->post('training_type') ?: 'Quality / QC'));
        echo json_encode(array('status' => 'success', 'message' => 'Training record saved & sent to Telegram!'));
    }

    public function training_delete()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_training');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 8. FORMAL A4 ISO PRINTABLE REPORTS ================= */
    public function print_report($type = 'documents')
    {
        $cid = $this->Isomodel->cid();
        $company = $this->Isomodel->get_company_info();
        $map = array(
            'documents'  => array('doc_no' => 'MCI-QMS-SOP-01', 'title' => 'Master List of Controlled Documents & SOPs', 'rows' => $this->db->where('company_id', $cid)->order_by('doc_no', 'ASC')->get('iso_documents')->result_array()),
            'calibration'=> array('doc_no' => 'MCI-QMS-F-09',   'title' => 'Measuring Equipment Calibration Register',   'rows' => $this->db->where('company_id', $cid)->order_by('next_due_date', 'ASC')->get('iso_calibration')->result_array()),
            'suppliers'  => array('doc_no' => 'MCI-QMS-F-10',   'title' => 'Approved Supplier Evaluation Scorecard',     'rows' => $this->Isomodel->get_supplier_scorecard()),
            'audits'     => array('doc_no' => 'MCI-QMS-F-11',   'title' => 'Internal Audit & MRM Findings Report',       'rows' => $this->db->where('company_id', $cid)->order_by('audit_date', 'DESC')->get('iso_audits')->result_array()),
            'risks'      => array('doc_no' => 'MCI-QMS-F-13',   'title' => 'Risk & Opportunity Register',                'rows' => $this->db->where('company_id', $cid)->order_by('rpn_score', 'DESC')->get('iso_risks')->result_array()),
            'objectives' => array('doc_no' => 'MCI-QMS-F-14',   'title' => 'Quality Objectives & KPI Monitoring Sheet',  'rows' => $this->db->where('company_id', $cid)->order_by('obj_no', 'ASC')->get('iso_objectives')->result_array()),
            'feedback'   => array('doc_no' => 'MCI-QMS-F-15',   'title' => 'Customer Satisfaction & Feedback Register',  'rows' => $this->db->where('company_id', $cid)->order_by('feedback_date', 'DESC')->get('iso_feedback')->result_array()),
            'training'   => array('doc_no' => 'MCI-QMS-F-16',   'title' => 'Employee Training & Competence Record',      'rows' => $this->db->where('company_id', $cid)->order_by('training_date', 'DESC')->get('iso_training')->result_array()),
        );
        if (!isset($map[$type])) $type = 'documents';
        $meta = $this->Isomodel->get_doc_meta($map[$type]['doc_no']);
        $data = array(
            'type'    => $type,
            'company' => $company,
            'title'   => $map[$type]['title'],
            'doc'     => $meta,
            'rows'    => $map[$type]['rows'],
        );
        $this->load->view('iso/print_report', $data);
    }

    /* ================= 9. 5S AUDIT, SAFETY/NEAR-MISS & KAIZEN (MCI-QMS-F-17) ================= */
    public function shopfloor_5s()
    {
        $this->ensure_spa('Iso/shopfloor_5s');
        $cid = $this->Isomodel->cid();
        $this->ensure_fire_table();
        $data = array(
            'company'    => $this->Isomodel->get_company_info(),
            'doc'        => $this->Isomodel->get_doc_meta('MCI-QMS-F-17'),
            'safe_days'  => $this->Isomodel->get_safe_days(),
            'audits_5s'  => $this->db->where('company_id', $cid)->order_by('audit_date', 'DESC')->order_by('id', 'DESC')->get('iso_5s_audits')->result_array(),
            'safety'     => $this->db->where('company_id', $cid)->order_by('event_date', 'DESC')->order_by('id', 'DESC')->get('iso_safety_logs')->result_array(),
            'fire_items' => $this->db->where('company_id', $cid)->order_by('next_refill_due', 'ASC')->order_by('id', 'DESC')->get('iso_fire_safety')->result_array(),
            'kaizens'    => $this->db->where('company_id', $cid)->order_by('kaizen_date', 'DESC')->order_by('id', 'DESC')->get('iso_kaizen')->result_array(),
        );
        $this->load->view('iso/shopfloor_5s', $data);
    }

    private function ensure_fire_table()
    {
        if (!$this->db->table_exists('iso_fire_safety')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `iso_fire_safety` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `equip_code` VARCHAR(40) NOT NULL,
                    `equip_type` VARCHAR(80) NOT NULL DEFAULT 'Fire Extinguisher (ABC)',
                    `location` VARCHAR(100) NOT NULL DEFAULT 'Production Floor',
                    `last_check_date` DATE NULL,
                    `next_refill_due` DATE NOT NULL,
                    `remarks` VARCHAR(255) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_fs_cid` (`company_id`, `next_refill_due`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function save_fire_safety()
    {
        header('Content-Type: application/json');
        $this->ensure_fire_table();
        $cid  = $this->Isomodel->cid();
        $code = strtoupper(trim((string)$this->input->post('equip_code'))) ?: ('FE-' . date('His'));
        $type = trim((string)$this->input->post('equip_type')) ?: 'Fire Extinguisher (ABC)';
        $loc  = trim((string)$this->input->post('location')) ?: 'Production Floor';
        $last = trim((string)$this->input->post('last_check_date')) ?: date('Y-m-d');
        $due  = trim((string)$this->input->post('next_refill_due')) ?: date('Y-m-d', strtotime('+12 months'));
        $rem  = trim((string)$this->input->post('remarks'));
        $this->db->insert('iso_fire_safety', array(
            'company_id'      => $cid,
            'equip_code'      => $code,
            'equip_type'      => $type,
            'location'        => $loc,
            'last_check_date' => $last,
            'next_refill_due' => $due,
            'remarks'         => $rem,
        ));
        // Auto-sync refill due date into Reminders (mom)
        $this->Isomodel->sync_to_mom(
            'Reminder',
            "Safety Refill/Check Due: {$code} ({$type})",
            "Location: {$loc} • Last Check: {$last}" . ($rem ? " • {$rem}" : ''),
            $due, 'Safety / SHE', $this->actor(), 'High'
        );
        echo json_encode(array('status' => 'success'));
    }

    public function delete_fire_safety()
    {
        header('Content-Type: application/json');
        $this->ensure_fire_table();
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_fire_safety');
        echo json_encode(array('status' => 'success'));
    }

    private function ensure_skill_table()
    {
        if (!$this->db->table_exists('iso_skill_matrix')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `iso_skill_matrix` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `emp_id` INT(11) NOT NULL,
                    `mc_id` INT(11) NOT NULL,
                    `skill_level` TINYINT(1) NOT NULL DEFAULT 0,
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_sm` (`company_id`, `emp_id`, `mc_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    private function get_skill_matrix_data($cid)
    {
        $this->ensure_skill_table();
        $emps = $this->db->table_exists('employee')
            ? $this->db->query("SELECT id, emp_code, TRIM(CONCAT(COALESCE(first_name,''),' ',COALESCE(last_name,''))) AS emp_name FROM employee WHERE COALESCE(status,'Active')='Active' ORDER BY first_name ASC LIMIT 60")->result_array()
            : array();
        $mcs = $this->db->table_exists('machine_list')
            ? $this->db->query("SELECT mc_id, name, machine_code FROM machine_list WHERE COALESCE(status,'Active')='Active' AND COALESCE(hide_status,'') != 'Hide' ORDER BY order_list ASC, mc_id ASC LIMIT 30")->result_array()
            : array();
        $rows = $this->db->where('company_id', $cid)->get('iso_skill_matrix')->result_array();
        $map = array();
        foreach ($rows as $r) {
            $map[intval($r['emp_id']) . '|' . intval($r['mc_id'])] = intval($r['skill_level']);
        }
        return array('emps' => $emps, 'mcs' => $mcs, 'map' => $map);
    }

    public function skill_matrix_save()
    {
        header('Content-Type: application/json');
        $this->ensure_skill_table();
        $cid   = $this->Isomodel->cid();
        $emp   = intval($this->input->post('emp_id'));
        $mc    = intval($this->input->post('mc_id'));
        $level = max(0, min(4, intval($this->input->post('skill_level'))));
        if ($emp <= 0 || $mc <= 0) {
            echo json_encode(array('ok' => false));
            return;
        }
        $this->db->query("
            INSERT INTO iso_skill_matrix (company_id, emp_id, mc_id, skill_level)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE skill_level = VALUES(skill_level), updated_at = NOW()
        ", array($cid, $emp, $mc, $level));
        echo json_encode(array('ok' => true, 'skill_level' => $level));
    }

    public function save_5s()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $s1 = max(1, min(5, intval($this->input->post('s1_sort') ?: 4)));
        $s2 = max(1, min(5, intval($this->input->post('s2_set') ?: 4)));
        $s3 = max(1, min(5, intval($this->input->post('s3_shine') ?: 4)));
        $s4 = max(1, min(5, intval($this->input->post('s4_standardize') ?: 4)));
        $s5 = max(1, min(5, intval($this->input->post('s5_sustain') ?: 4)));
        $tot = $s1 + $s2 + $s3 + $s4 + $s5;
        $pct = round(($tot / 25.0) * 100, 1);
        $area = trim((string)$this->input->post('area_name')) ?: 'Production Floor';
        $this->db->insert('iso_5s_audits', array(
            'company_id'     => $cid,
            'audit_date'     => trim((string)$this->input->post('audit_date')) ?: date('Y-m-d'),
            'area_name'      => $area,
            'auditor_name'   => trim((string)$this->input->post('auditor_name')) ?: $this->actor(),
            's1_sort' => $s1, 's2_set' => $s2, 's3_shine' => $s3, 's4_standardize' => $s4, 's5_sustain' => $s5,
            'total_score'    => $tot, 'score_pct' => $pct,
            'remarks'        => trim((string)$this->input->post('remarks')),
            'created_by'     => $this->actor(),
        ));
        $icon = $pct >= 80 ? '🟢' : ($pct >= 60 ? '🟡' : '🔴');
        $this->Isomodel->send_iso_telegram("{$icon} <b>5S Audit Completed (MCI-QMS-F-17)</b>\nArea: <b>" . htmlspecialchars($area) . "</b>\nScore: <b>{$tot}/25 ({$pct}%)</b>");
        echo json_encode(array('status' => 'success', 'score_pct' => $pct));
    }

    public function delete_5s()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_5s_audits');
        echo json_encode(array('status' => 'success'));
    }

    public function save_safety()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $desc = trim((string)$this->input->post('description'));
        if ($desc === '') { echo json_encode(array('status' => 'error', 'message' => 'Description is required.')); return; }
        $etype = trim((string)$this->input->post('event_type')) ?: 'Near Miss';
        $this->db->insert('iso_safety_logs', array(
            'company_id'   => $cid,
            'event_date'   => trim((string)$this->input->post('event_date')) ?: date('Y-m-d'),
            'event_type'   => $etype,
            'area_name'    => trim((string)$this->input->post('area_name')) ?: 'Production',
            'person_name'  => trim((string)$this->input->post('person_name')),
            'severity'     => trim((string)$this->input->post('severity')) ?: 'Low',
            'description'  => $desc,
            'action_taken' => trim((string)$this->input->post('action_taken')),
            'status'       => 'Open',
            'created_by'   => $this->actor(),
        ));
        $this->Isomodel->send_iso_telegram("🦺 <b>Safety / {$etype} Logged</b>\nArea: " . htmlspecialchars($this->input->post('area_name') ?: 'Production') . "\nDetails: " . htmlspecialchars($desc));
        echo json_encode(array('status' => 'success'));
    }

    public function delete_safety()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_safety_logs');
        echo json_encode(array('status' => 'success'));
    }

    public function save_kaizen()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $title = trim((string)$this->input->post('idea_title'));
        if ($title === '') { echo json_encode(array('status' => 'error', 'message' => 'Idea title is required.')); return; }
        $sav = floatval($this->input->post('est_saving_rs'));
        $this->db->insert('iso_kaizen', array(
            'company_id'    => $cid,
            'kaizen_date'   => trim((string)$this->input->post('kaizen_date')) ?: date('Y-m-d'),
            'idea_title'    => $title,
            'department'    => trim((string)$this->input->post('department')) ?: 'Production',
            'submitted_by'  => trim((string)$this->input->post('submitted_by')) ?: $this->actor(),
            'benefit_type'  => trim((string)$this->input->post('benefit_type')) ?: 'Scrap Reduction',
            'est_saving_rs' => $sav,
            'details'       => trim((string)$this->input->post('details')),
            'status'        => trim((string)$this->input->post('status')) ?: 'Submitted',
            'created_by'    => $this->actor(),
        ));
        $this->Isomodel->send_iso_telegram("💡 <b>New Kaizen Idea</b>\n<b>" . htmlspecialchars($title) . "</b>\nEst. Saving: ₹" . number_format($sav, 0));
        echo json_encode(array('status' => 'success'));
    }

    public function delete_kaizen()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_kaizen');
        echo json_encode(array('status' => 'success'));
    }

    /* ================= 10. AUTO FIFO STOCK AGE & MTBF/MTTR RELIABILITY (MCI-QMS-F-18) ================= */
    public function reliability_fifo()
    {
        $this->ensure_spa('Iso/reliability_fifo');
        $days = max(30, intval($this->input->get('days') ?: 90));
        $data = array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-QMS-F-18'),
            'days'     => $days,
            'fifo'     => $this->Isomodel->get_fifo_stock_alerts(),
            'mtbf'     => $this->Isomodel->get_machine_reliability($days),
            'only_tab' => 'both',
        );
        $this->load->view('iso/reliability_fifo', $data);
    }

    public function fifo_alerts()
    {
        $this->ensure_spa('Iso/fifo_alerts');
        $data = array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-QMS-F-18'),
            'days'     => 90,
            'fifo'     => $this->Isomodel->get_fifo_stock_alerts(),
            'mtbf'     => array(),
            'only_tab' => 'fifo',
        );
        $this->load->view('iso/reliability_fifo', $data);
    }

    public function machine_reliability()
    {
        $this->ensure_spa('Iso/machine_reliability');
        $days = max(30, intval($this->input->get('days') ?: 90));
        $data = array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-QMS-F-18'),
            'days'     => $days,
            'fifo'     => array(),
            'mtbf'     => $this->Isomodel->get_machine_reliability($days),
            'only_tab' => 'mtbf',
        );
        $this->load->view('iso/reliability_fifo', $data);
    }

    /* ================= 11. QMS EXACT-FORMAT PRINTABLE REPORTS ================= */
    public function qms_quality_objectives()
    {
        $cid = $this->Isomodel->cid();
        $rows = $this->db->query("
            SELECT * FROM iso_objectives
            WHERE company_id = ? AND obj_no LIKE 'QO-%'
            ORDER BY obj_no ASC
        ", array($cid))->result_array();
        if (empty($rows)) {
            $rows = $this->db->where('company_id', $cid)->order_by('obj_no', 'ASC')->get('iso_objectives')->result_array();
        }
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-POL-002'),
            'rows'    => $rows,
        );
        $this->load->view('iso/print_quality_objectives', $data);
    }

    public function qms_quality_policy()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-POL-01'),
        );
        $this->load->view('iso/print_quality_policy', $data);
    }

    public function qms_material_issue()
    {
        $from = trim((string)$this->input->get('from')) ?: date('Y-m-01');
        $to   = trim((string)$this->input->get('to'))   ?: date('Y-m-d');
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-STR-01'),
            'from'    => $from,
            'to'      => $to,
            'rows'    => $this->Isomodel->get_material_issue_rows($from, $to),
        );
        $this->load->view('iso/print_material_issue', $data);
    }

    public function qms_rm_register()
    {
        $month = intval($this->input->get('month') ?: date('n'));
        $year  = intval($this->input->get('year')  ?: date('Y'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-STR-02'),
            'reg'     => $this->Isomodel->get_rm_monthly_register($month, $year),
        );
        $this->load->view('iso/print_rm_register', $data);
    }

    public function qms_rm_purchase()
    {
        $sid  = intval($this->input->get('supplier_id'));
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-QMS-PUR-01'),
            'suppliers'   => $this->Isomodel->get_active_suppliers(),
            'supplier_id' => $sid,
            'from'        => $from,
            'to'          => $to,
            'rows'        => $this->Isomodel->get_rm_purchase_details($sid, $from, $to),
        );
        $this->load->view('iso/print_rm_purchase', $data);
    }

    public function qms_approved_suppliers()
    {
        $data = array(
            'company'   => $this->Isomodel->get_company_info(),
            'doc'       => $this->Isomodel->get_doc_meta('MCI-QMS-FRM-06'),
            'suppliers' => $this->Isomodel->get_active_suppliers(),
        );
        $this->load->view('iso/print_approved_suppliers', $data);
    }

    public function qms_supplier_eval()
    {
        $sid = intval($this->input->get('supplier_id'));
        $data = array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-QMS-FRM-07'),
            'suppliers'   => $this->Isomodel->get_active_suppliers(),
            'supplier_id' => $sid,
            'eval'        => $this->Isomodel->get_supplier_eval_data($sid),
        );
        $this->load->view('iso/print_supplier_eval', $data);
    }

    public function qms_incoming_inspection()
    {
        $cid      = $this->Isomodel->cid();
        $req_id   = intval($this->input->get('id'));
        $sid      = intval($this->input->get('supplier_id'));
        $req_date = trim((string)$this->input->get('inspection_date'));
        $is_new   = intval($this->input->get('new')) === 1;

        $rm_suppliers = $this->Isomodel->get_rm_suppliers();
        $record = array();
        if (!$is_new && $this->db->table_exists('iso_incoming_inspections')) {
            if ($req_id > 0) {
                $record = $this->db->get_where('iso_incoming_inspections', array('id' => $req_id, 'company_id' => $cid))->row_array();
                if (!empty($record) && $sid <= 0) $sid = intval($record['supplier_id']);
            } elseif ($sid > 0 && $req_date !== '') {
                $record = $this->db->where('company_id', $cid)->where('supplier_id', $sid)->where('inspection_date', $req_date)
                    ->order_by('id', 'DESC')->limit(1)->get('iso_incoming_inspections')->row_array();
            } elseif ($sid > 0) {
                $record = $this->db->where('company_id', $cid)->where('supplier_id', $sid)
                    ->order_by('inspection_date', 'DESC')->order_by('id', 'DESC')->limit(1)->get('iso_incoming_inspections')->row_array();
            } else {
                $record = $this->db->where('company_id', $cid)
                    ->order_by('updated_at', 'DESC')->order_by('id', 'DESC')->limit(1)->get('iso_incoming_inspections')->row_array();
                if (!empty($record) && $sid <= 0) $sid = intval($record['supplier_id']);
            }
        }

        $sup = ($sid > 0 && $this->db->table_exists('supplier')) ? $this->db->get_where('supplier', array('id' => $sid))->row_array() : array();

        // Pre-fill latest invoice info for selected RM supplier when starting a new blank entry
        $latest_inv = array();
        if (empty($record) && $sid > 0 && $this->db->table_exists('product_invoice_entry_details')) {
            $latest_inv = $this->db->query("
                SELECT D.invoice_no, D.invoice_date, D.lotno, D.net, D.package,
                       COALESCE(NULLIF(P.size,''), NULLIF(P.outer_dia_1,''), P.name, '') AS size_mm,
                       COALESCE(G.name, '') AS grade_name
                FROM product_invoice_entry_details D
                LEFT JOIN product P ON P.product_id = D.product_id
                LEFT JOIN product_grade G ON G.id = D.product_grade_id
                WHERE D.supplier_id = ? AND UPPER(TRIM(COALESCE(P.product_type,''))) = 'RM'
                ORDER BY D.invoice_date DESC, D.details_id DESC LIMIT 1
            ", array($sid))->row_array();
        }

        $history = array();
        if ($this->db->table_exists('iso_incoming_inspections')) {
            $this->db->where('company_id', $cid);
            if ($sid > 0 && intval($this->input->get('all_history')) !== 1) {
                $this->db->where('supplier_id', $sid);
            }
            $history = $this->db->order_by('inspection_date', 'DESC')->order_by('id', 'DESC')->limit(100)
                ->get('iso_incoming_inspections')->result_array();
        }

        $data = array(
            'company'         => $this->Isomodel->get_company_info(),
            'doc'             => $this->Isomodel->get_doc_meta('MCI-QMS-FRM-08'),
            'suppliers'       => $rm_suppliers,
            'sup'             => $sup ?: array(),
            'record'          => $record ?: array(),
            'latest_inv'      => $latest_inv ?: array(),
            'history'         => $history,
            'inspection_date' => !empty($record['inspection_date']) ? $record['inspection_date'] : ($req_date !== '' ? $req_date : date('Y-m-d')),
        );
        $this->load->view('iso/print_incoming_inspection', $data);
    }

    public function incoming_inspection_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id  = intval($this->input->post('id'));
        $sid = intval($this->input->post('supplier_id'));
        $sup_name = trim((string)$this->input->post('supplier_name'));
        if ($sid > 0 && $sup_name === '' && $this->db->table_exists('supplier')) {
            $sr = $this->db->get_where('supplier', array('id' => $sid))->row_array();
            if (!empty($sr['name'])) $sup_name = $sr['name'];
        }
        $insp_date = trim((string)$this->input->post('inspection_date'));
        if ($insp_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $insp_date)) {
            $insp_date = date('Y-m-d');
        }
        $payload = array(
            'company_id'      => $cid,
            'supplier_id'     => $sid,
            'supplier_name'   => $sup_name,
            'inspection_date' => $insp_date,
            'report_no'       => trim((string)$this->input->post('report_no')),
            'invoice_no'      => trim((string)$this->input->post('invoice_no')),
            'invoice_date'    => trim((string)$this->input->post('invoice_date')),
            'po_no_date'      => trim((string)$this->input->post('po_no_date')),
            'grn_no'          => trim((string)$this->input->post('grn_no')),
            'material_grade'  => trim((string)$this->input->post('material_grade')),
            'wire_size'       => trim((string)$this->input->post('wire_size')),
            'lot_no'          => trim((string)$this->input->post('lot_no')),
            'received_qty'    => trim((string)$this->input->post('received_qty')),
            'checks_json'     => (string)$this->input->post('checks_json'),
            'decision'        => trim((string)$this->input->post('decision')),
            'remarks'         => trim((string)$this->input->post('remarks')),
            'updated_by'      => $this->actor(),
        );
        if ($id > 0) {
            $ex = $this->db->get_where('iso_incoming_inspections', array('id' => $id, 'company_id' => $cid))->row_array();
            if (!empty($ex)) {
                $this->db->where('id', $id)->where('company_id', $cid)->update('iso_incoming_inspections', $payload);
            } else {
                $this->db->insert('iso_incoming_inspections', $payload);
                $id = intval($this->db->insert_id());
            }
        } else {
            $this->db->insert('iso_incoming_inspections', $payload);
            $id = intval($this->db->insert_id());
        }
        $saved = $this->db->get_where('iso_incoming_inspections', array('id' => $id, 'company_id' => $cid))->row_array();
        echo json_encode(array(
            'status'     => 'success',
            'id'         => $id,
            'updated_at' => !empty($saved['updated_at']) ? date('d-m-Y h:i A', strtotime($saved['updated_at'])) : date('d-m-Y h:i A'),
        ));
    }

    public function incoming_inspection_delete()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id  = intval($this->input->post('id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->delete('iso_incoming_inspections');
        }
        echo json_encode(array('status' => 'success'));
    }

    public function qms_wi_rm_receipt()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-WI-01'),
        );
        $this->load->view('iso/print_wi_rm_receipt', $data);
    }

    public function qms_process_flow()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-PFD-01'),
        );
        $this->load->view('iso/print_process_flow', $data);
    }

    public function qms_rm_chem_spec()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-RMS-01'),
            'chem'    => $this->Isomodel->get_rm_chem_specs(),
        );
        $this->load->view('iso/print_rm_chem_spec', $data);
    }

    public function qms_rm_phys_spec()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-RMS-02'),
            'rows'    => $this->Isomodel->get_rm_phys_specs(),
        );
        $this->load->view('iso/print_rm_phys_spec', $data);
    }

    public function qms_rm_nc_record()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-NCR-01'),
            'rows'    => $this->Isomodel->get_rm_nc_records(),
        );
        $this->load->view('iso/print_rm_nc_record', $data);
    }

    public function qms_rm_test_record()
    {
        $qc_id = intval($this->input->get('qc_id'));
        $rec   = $this->Isomodel->get_rm_test_records($qc_id);
        $data  = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-QCF-01'),
            'qc_id'   => $qc_id,
            'list'    => $rec['list'],
            'hdr'     => $rec['hdr'],
            'coils'   => $rec['coils'],
        );
        $this->load->view('iso/print_rm_test_record', $data);
    }

    public function qms_wire_receipt()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $sid  = intval($this->input->get('supplier_id'));
        $data = array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-QMS-STR-03'),
            'from'        => $from,
            'to'          => $to,
            'supplier_id' => $sid,
            'suppliers'   => $this->Isomodel->get_rm_suppliers(),
            'rows'        => $this->Isomodel->get_wire_receipt_records($from, $to, $sid),
        );
        $this->load->view('iso/print_wire_receipt', $data);
    }

    /* ================= 12. REWINDING M/C DAILY CHECK SHEET (MCI-PROD-WR-02) ================= */
    public function rewinding_checksheet()
    {
        $this->ensure_spa('Iso/rewinding_checksheet');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-WR-02'),
            'rows'    => $this->db->table_exists('iso_rewinding_checksheet')
                ? $this->db->where('company_id', $cid)->order_by('check_date', 'DESC')->order_by('id', 'DESC')->limit(100)->get('iso_rewinding_checksheet')->result_array()
                : array(),
        );
        $this->load->view('iso/rewinding_checksheet', $data);
    }

    public function save_rewinding_check()
    {
        header('Content-Type: application/json');
        $this->Isomodel->ensure_tables();
        $cid = $this->Isomodel->cid();
        $this->db->insert('iso_rewinding_checksheet', array(
            'company_id'     => $cid,
            'check_date'     => trim((string)$this->input->post('check_date')) ?: date('Y-m-d'),
            'check_time'     => trim((string)$this->input->post('check_time')) ?: date('H:i'),
            'traverse_ok'    => trim((string)$this->input->post('traverse_ok')) ?: 'OK',
            'killing_plate'  => trim((string)$this->input->post('killing_plate')) ?: 'OK',
            'mc_cleaning'    => trim((string)$this->input->post('mc_cleaning')) ?: 'OK',
            'roll_greasing'  => trim((string)$this->input->post('roll_greasing')) ?: 'OK',
            'checked_by'     => trim((string)$this->input->post('checked_by')) ?: $this->actor(),
            'remarks'        => trim((string)$this->input->post('remarks')),
            'created_by'     => $this->actor(),
        ));
        echo json_encode(array('status' => 'success'));
    }

    public function delete_rewinding_check()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_rewinding_checksheet');
        echo json_encode(array('status' => 'success'));
    }

    public function print_rewinding_check()
    {
        $cid = $this->Isomodel->cid();
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-WR-02'),
            'rows'    => $this->db->table_exists('iso_rewinding_checksheet')
                ? $this->db->where('company_id', $cid)->order_by('check_date', 'DESC')->order_by('id', 'DESC')->limit(30)->get('iso_rewinding_checksheet')->result_array()
                : array(),
        );
        $this->load->view('iso/print_rewinding_check', $data);
    }

    /* ================= 13. MACHINE WORK & SAFETY INSTRUCTIONS (CLEAN UNICODE HINDI + ENGLISH) ================= */
    public function wi_rope_machine()
    {
        $data = array('company' => $this->Isomodel->get_company_info(), 'doc' => $this->Isomodel->get_doc_meta('MCI-QMS-WI-23'), 'wi_key' => 'rope_mc');
        $this->load->view('iso/print_machine_wi', $data);
    }

    public function wi_spooling_machine()
    {
        $data = array('company' => $this->Isomodel->get_company_info(), 'doc' => $this->Isomodel->get_doc_meta('MCI-QMS-WI-24'), 'wi_key' => 'spooling_mc');
        $this->load->view('iso/print_machine_wi', $data);
    }

    public function wi_rope_finish()
    {
        $data = array('company' => $this->Isomodel->get_company_info(), 'doc' => $this->Isomodel->get_doc_meta('MCI-QMS-WI-26'), 'wi_key' => 'rope_finish');
        $this->load->view('iso/print_machine_wi', $data);
    }

    public function qms_fg_testing_sheet()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-QCF-02'),
            'from'    => $from,
            'to'      => $to,
            'rows'    => $this->Isomodel->get_fg_testing_sheet($from, $to),
        );
        $this->load->view('iso/print_fg_testing_sheet', $data);
    }

    public function qms_breakdown_sheet()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-MNT-BD-01'),
            'from'    => $from,
            'to'      => $to,
            'rows'    => $this->Isomodel->get_breakdown_sheet($from, $to),
        );
        $this->load->view('iso/print_breakdown_sheet', $data);
    }

    public function qms_tpm_sheet()
    {
        $mc_no = trim((string)$this->input->get('mc_no'));
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->query("SELECT mc_id, name FROM machine_list WHERE hide_status = 0 ORDER BY order_list ASC, name ASC")->result_array()
            : array();
        $data = array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-MNT-TPM-02'),
            'machines' => $machines,
            'mc_no'    => $mc_no,
        );
        $this->load->view('iso/print_tpm_sheet', $data);
    }

    /* ================= 14. PLANNING, SETUP APPROVAL, DAILY PROD & REWINDING PROD ================= */
    public function qms_order_wire_planning()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PUR-PLN-01'),
            'from'    => $from, 'to' => $to,
            'rows'    => $this->Isomodel->get_planning_sheet_rows($from, $to),
        );
        $this->load->view('iso/print_order_wire_planning', $data);
    }

    public function qms_mc_planning()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-PLN-01'),
            'from'    => $from, 'to' => $to,
            'rows'    => $this->Isomodel->get_planning_sheet_rows($from, $to),
        );
        $this->load->view('iso/print_mc_planning', $data);
    }

    public function qms_setup_approval()
    {
        $cid   = $this->Isomodel->cid();
        $mc_no = trim((string)$this->input->get('mc_no'));
        $req_id = intval($this->input->get('id'));
        $req_date = trim((string)$this->input->get('setup_date'));
        $is_new = intval($this->input->get('new')) === 1;

        $machines = $this->db->table_exists('machine_list')
            ? $this->db->query("SELECT mc_id, name FROM machine_list WHERE hide_status = 0 ORDER BY order_list ASC, name ASC")->result_array()
            : array();

        $record = array();
        if (!$is_new && $this->db->table_exists('iso_setup_approvals')) {
            if ($req_id > 0) {
                $record = $this->db->get_where('iso_setup_approvals', array('id' => $req_id, 'company_id' => $cid))->row_array();
                if (!empty($record) && $mc_no === '') $mc_no = $record['mc_no'];
            } elseif ($mc_no !== '' && $req_date !== '') {
                $record = $this->db->where('company_id', $cid)->where('mc_no', $mc_no)->where('setup_date', $req_date)
                    ->order_by('id', 'DESC')->limit(1)->get('iso_setup_approvals')->row_array();
            } elseif ($mc_no !== '') {
                $record = $this->db->where('company_id', $cid)->where('mc_no', $mc_no)
                    ->order_by('setup_date', 'DESC')->order_by('id', 'DESC')->limit(1)->get('iso_setup_approvals')->row_array();
            } else {
                $record = $this->db->where('company_id', $cid)
                    ->order_by('updated_at', 'DESC')->order_by('id', 'DESC')->limit(1)->get('iso_setup_approvals')->row_array();
                if (!empty($record)) $mc_no = $record['mc_no'];
            }
        }

        $history = array();
        if ($this->db->table_exists('iso_setup_approvals')) {
            $this->db->where('company_id', $cid);
            if ($mc_no !== '' && intval($this->input->get('all_history')) !== 1) {
                $this->db->where('mc_no', $mc_no);
            }
            $history = $this->db->order_by('setup_date', 'DESC')->order_by('id', 'DESC')->limit(100)
                ->get('iso_setup_approvals')->result_array();
        }

        $data = array(
            'company'    => $this->Isomodel->get_company_info(),
            'doc'        => $this->Isomodel->get_doc_meta('MCI-PROD-SUA-03'),
            'machines'   => $machines,
            'mc_no'      => $mc_no,
            'setup_date' => !empty($record['setup_date']) ? $record['setup_date'] : ($req_date !== '' ? $req_date : date('Y-m-d')),
            'record'     => $record ?: array(),
            'history'    => $history,
            'is_new'     => $is_new,
        );
        $this->load->view('iso/print_setup_approval', $data);
    }

    public function setup_approval_save()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        $mc_no = trim((string)$this->input->post('mc_no'));
        $setup_date = trim((string)$this->input->post('setup_date'));
        if ($setup_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $setup_date)) {
            $setup_date = date('Y-m-d');
        }
        $payload = array(
            'company_id'    => $cid,
            'mc_no'         => $mc_no,
            'setup_date'    => $setup_date,
            'shift'         => trim((string)$this->input->post('shift')),
            'product_type'  => trim((string)$this->input->post('product_type')),
            'part_name'     => trim((string)$this->input->post('part_name')),
            'part_no'       => trim((string)$this->input->post('part_no')),
            'operator_name' => trim((string)$this->input->post('operator_name')),
            'lot_no'        => trim((string)$this->input->post('lot_no')),
            'pitch_area'    => trim((string)$this->input->post('pitch_area')),
            'gear_set'      => trim((string)$this->input->post('gear_set')),
            'data_json'     => (string)$this->input->post('data_json'),
            'updated_by'    => $this->actor(),
        );
        if ($id > 0) {
            $exists = $this->db->get_where('iso_setup_approvals', array('id' => $id, 'company_id' => $cid))->row_array();
            if (!empty($exists)) {
                $this->db->where('id', $id)->where('company_id', $cid)->update('iso_setup_approvals', $payload);
            } else {
                $this->db->insert('iso_setup_approvals', $payload);
                $id = intval($this->db->insert_id());
            }
        } else {
            $this->db->insert('iso_setup_approvals', $payload);
            $id = intval($this->db->insert_id());
        }
        $saved_row = $this->db->get_where('iso_setup_approvals', array('id' => $id, 'company_id' => $cid))->row_array();
        echo json_encode(array(
            'status'     => 'success',
            'id'         => $id,
            'updated_at' => !empty($saved_row['updated_at']) ? date('d-m-Y h:i A', strtotime($saved_row['updated_at'])) : date('d-m-Y h:i A'),
            'updated_by' => $payload['updated_by'],
        ));
    }

    public function setup_approval_delete()
    {
        header('Content-Type: application/json');
        $cid = $this->Isomodel->cid();
        $id = intval($this->input->post('id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->delete('iso_setup_approvals');
        }
        echo json_encode(array('status' => 'success'));
    }

    public function qms_daily_prod_report()
    {
        $cid  = $this->Isomodel->cid();
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $rw_rows = array();
        if ($this->db->table_exists('iso_rewinding_production')) {
            $this->db->where('company_id', $cid);
            if ($from !== '') $this->db->where('prod_date >=', $from);
            if ($to !== '')   $this->db->where('prod_date <=', $to);
            $rw_rows = $this->db->order_by('prod_date', 'DESC')->order_by('id', 'DESC')->limit(100)->get('iso_rewinding_production')->result_array();
        }
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-DPR-01'),
            'from'    => $from, 'to' => $to,
            'rows'    => $this->Isomodel->get_daily_prod_rows($from, $to),
            'rw_rows' => $rw_rows,
        );
        $this->load->view('iso/print_daily_prod_report', $data);
    }

    public function qms_daily_prod_entry()
    {
        $prod_date = trim((string)$this->input->get('prod_date')) ?: date('Y-m-d');
        $shift     = trim((string)$this->input->get('shift'));
        $mode      = trim((string)$this->input->get('mode')) ?: 'machines';
        $machines  = $this->db->table_exists('machine_list')
            ? $this->db->query("
                SELECT mc_id, name, process_stage
                FROM machine_list
                WHERE hide_status = 0
                  AND LOWER(name) NOT LIKE '%compressor%'
                  AND LOWER(name) NOT LIKE '%ttm%'
                ORDER BY
                    CASE
                        WHEN LOWER(name) LIKE '%rewinding%' THEN 2
                        WHEN LOWER(name) LIKE '%spooling%'  THEN 3
                        ELSE 1
                    END ASC,
                    order_list ASC,
                    name ASC
            ")->result_array()
            : array();

        // Fetch existing production entries for selected date & shift
        $entries_by_mc = array();
        if ($mode !== 'blank' && $this->db->table_exists('production_entry')) {
            $params = array($prod_date);
            $sh_sql = '';
            if ($shift !== '') {
                $sh_sql = " AND UPPER(TRIM(COALESCE(P.shift,''))) = ? ";
                $params[] = strtoupper($shift);
            }
            $emp_join = $this->db->table_exists('employee') ? "LEFT JOIN employee E ON (E.emp_code = P.operator_id OR CAST(E.id AS CHAR) = P.operator_id)" : "";
            $emp_sel  = $this->db->table_exists('employee') ? "COALESCE(NULLIF(CONCAT_WS(' ', E.first_name, E.last_name),''), P.operator_id, '')" : "COALESCE(P.operator_id, '')";
            $prows = $this->db->query("
                SELECT P.*, {$emp_sel} AS operator_name
                FROM production_entry P
                {$emp_join}
                WHERE P.entry_date = ? {$sh_sql}
                ORDER BY P.entry_id ASC
            ", $params)->result_array();
            foreach ($prows as $pr) {
                $entries_by_mc[intval($pr['mc_id'])][] = $pr;
            }
        }

        $data = array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-PROD-DPE-05'),
            'prod_date'     => $prod_date,
            'shift'         => $shift,
            'mode'          => $mode,
            'machines'      => $machines,
            'entries_by_mc' => $entries_by_mc,
        );
        $this->load->view('iso/print_daily_prod_entry', $data);
    }

    public function qms_spool_qc_entry()
    {
        $test_date = trim((string)$this->input->get('test_date')) ?: date('Y-m-d');
        $shift     = trim((string)$this->input->get('shift'));
        $qc_rows   = array();
        if ($this->db->table_exists('qc_test1') && $this->db->table_exists('qc_log_test')) {
            $params = array($test_date);
            $sh_sql = '';
            if ($shift !== '') {
                $sh_sql = " AND UPPER(TRIM(COALESCE(L.shift,''))) = ? ";
                $params[] = strtoupper($shift);
            }
            $m_join = $this->db->table_exists('machine_list') ? "LEFT JOIN machine_list M ON M.mc_id = L.mc_no" : "";
            $m_sel  = $this->db->table_exists('machine_list') ? "COALESCE(M.name, '')" : "''";
            $g_join = $this->db->table_exists('product_grade') ? "LEFT JOIN product_grade G ON G.id = L.product_grade" : "";
            $g_sel  = $this->db->table_exists('product_grade') ? "COALESCE(G.name, '')" : "''";
            $qc_rows = $this->db->query("
                SELECT T.*, L.entry_date, L.shift, L.construction, L.finish_size AS hdr_size,
                       L.inspector_name, L.qc_batch_no,
                       {$m_sel} AS mc_name,
                       {$g_sel} AS grade_name
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                {$m_join}
                {$g_join}
                WHERE L.entry_date = ? {$sh_sql}
                ORDER BY T.id ASC
            ", $params)->result_array();
        }
        $data = array(
            'company'   => $this->Isomodel->get_company_info(),
            'doc'       => $this->Isomodel->get_doc_meta('MCI-QC-SPT-04'),
            'test_date' => $test_date,
            'shift'     => $shift,
            'qc_rows'   => $qc_rows,
        );
        $this->load->view('iso/print_spool_qc_entry', $data);
    }

    public function rewinding_production()
    {
        $this->ensure_spa('Iso/rewinding_production');
        $cid = $this->Isomodel->cid();
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-RWP-01'),
            'rows'    => $this->db->table_exists('iso_rewinding_production')
                ? $this->db->where('company_id', $cid)->order_by('prod_date', 'DESC')->order_by('id', 'DESC')->limit(150)->get('iso_rewinding_production')->result_array()
                : array(),
        );
        $this->load->view('iso/rewinding_production', $data);
    }

    public function save_rewinding_prod()
    {
        header('Content-Type: application/json');
        $this->Isomodel->ensure_tables();
        $cid = $this->Isomodel->cid();
        $wt  = floatval($this->input->post('wt_per_mtr'));
        $qty = floatval($this->input->post('qty_mtr'));
        $tgt = floatval($this->input->post('target_12hr'));
        $cons = round(($qty * $wt) / 1000.0, 2);
        $min90 = $tgt * 0.9;
        $eff = ($min90 > 0) ? round(($qty / $min90) * 100.0, 2) : 0;
        $this->db->insert('iso_rewinding_production', array(
            'company_id'    => $cid,
            'mc_no'         => trim((string)$this->input->post('mc_no')) ?: 'R-01',
            'prod_date'     => trim((string)$this->input->post('prod_date')) ?: date('Y-m-d'),
            'shift'         => trim((string)$this->input->post('shift')) ?: 'A',
            'operator_name' => trim((string)$this->input->post('operator_name')),
            'size_mm'       => trim((string)$this->input->post('size_mm')),
            'construction'  => trim((string)$this->input->post('construction')),
            'grade'         => trim((string)$this->input->post('grade')) ?: 'GI',
            'wt_per_mtr'    => $wt,
            'target_12hr'   => $tgt,
            'qty_mtr'       => $qty,
            'consumed_kg'   => $cons,
            'eff_pct'       => $eff,
            'scrap_gi'      => floatval($this->input->post('scrap_gi')),
            'scrap_ss'      => floatval($this->input->post('scrap_ss')),
            'scrap_blk'     => floatval($this->input->post('scrap_blk')),
            'bobbins'       => intval($this->input->post('bobbins')),
            'remarks'       => trim((string)$this->input->post('remarks')),
            'created_by'    => $this->actor(),
        ));
        echo json_encode(array('status' => 'success', 'consumed_kg' => $cons, 'eff_pct' => $eff));
    }

    public function delete_rewinding_prod()
    {
        header('Content-Type: application/json');
        $this->db->where('id', intval($this->input->post('id')))->where('company_id', $this->Isomodel->cid())->delete('iso_rewinding_production');
        echo json_encode(array('status' => 'success'));
    }

    public function qms_rope_defect_sheet()
    {
        $from = trim((string)$this->input->get('from'));
        $to   = trim((string)$this->input->get('to'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-QA-09'),
            'from'    => $from,
            'to'      => $to,
            'rows'    => $this->Isomodel->get_rope_defect_spools($from, $to),
        );
        $this->load->view('iso/print_rope_defect_sheet', $data);
    }

    public function wi_wire_rope_procedure()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-WI-06'),
        );
        $this->load->view('iso/print_wire_rope_procedure', $data);
    }

    public function qms_finish_checkpoints()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-CHK-01'),
        );
        $this->load->view('iso/print_finish_checkpoints', $data);
    }

    public function qms_rope_finish_nc()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-NCR-02'),
            'rows'    => $this->Isomodel->get_fg_nc_records(),
        );
        $this->load->view('iso/print_rope_finish_nc', $data);
    }

    public function qms_pfc_matrix()
    {
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-PFC-02'),
            'size'    => trim((string)$this->input->get('size')),
            'grade'   => trim((string)$this->input->get('grade')),
        );
        $this->load->view('iso/print_pfc_matrix', $data);
    }

    public function qms_daily_rm_req()
    {
        $this->Isomodel->ensure_tables();
        $month  = trim((string)$this->input->get('month'));
        if ($month === '') $month = 'all';
        $status = trim((string)$this->input->get('status'));
        if ($status === '') $status = 'active';
        $plan_id = intval($this->input->get('plan_id'));
        $data = array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-PROD-RMR-01'),
            'month'   => $month,
            'status'  => $status,
            'plan_id' => $plan_id,
            'report'  => $this->Isomodel->get_daily_rm_requirement($month, $status, $plan_id),
        );
        $this->load->view('iso/print_daily_rm_req', $data);
    }

    public function create_rm_indent()
    {
        header('Content-Type: application/json');
        $this->db->query("
            CREATE TABLE IF NOT EXISTS auto_rm_indents (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                indent_no VARCHAR(30) NOT NULL,
                indent_date DATE NOT NULL,
                material VARCHAR(15) NOT NULL,
                wire_dia VARCHAR(20) NOT NULL,
                qty_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
                reason VARCHAR(200) DEFAULT 'Auto from MCI-PROD-RMR-01 Shortage',
                status VARCHAR(25) NOT NULL DEFAULT 'Open',
                created_by VARCHAR(100) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $mat = trim((string)$this->input->post('material')) ?: 'GI';
        $dia = trim((string)$this->input->post('wire_dia'));
        $qty = round(abs(floatval($this->input->post('qty_kg'))), 2);
        if ($dia === '' || $qty <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid wire size or shortage qty.'));
            return;
        }
        $ino = 'IND-' . date('ym') . '-' . rand(100, 999);
        $this->db->insert('auto_rm_indents', array(
            'company_id'  => $this->Isomodel->cid(),
            'indent_no'   => $ino,
            'indent_date' => date('Y-m-d'),
            'material'    => $mat,
            'wire_dia'    => $dia,
            'qty_kg'      => $qty,
            'reason'      => 'Auto Indent from Daily Wise RM Req (MCI-PROD-RMR-01)',
            'status'      => 'Open',
            'created_by'  => $this->actor(),
        ));
        echo json_encode(array('status' => 'success', 'indent_no' => $ino, 'message' => "PO Indent {$ino} created for {$mat} {$dia} mm ({$qty} Kg)!"));
    }

    public function qms_machine_programme()
    {
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->where('status !=', 'Delete')->order_by('order_list', 'ASC')->get('machine_list')->result_array()
            : array();
        $mc_id = intval($this->input->get('mc_id'));
        $sel_mc = null; $latest_plan = array();
        if ($mc_id > 0) {
            foreach ($machines as $m) { if (intval($m['mc_id']) === $mc_id) { $sel_mc = $m; break; } }
            if ($this->db->table_exists('production_plan')) {
                $latest_plan = $this->db->query("SELECT * FROM production_plan WHERE mc_id = ? ORDER BY plan_id DESC LIMIT 1", array($mc_id))->row_array() ?: array();
            }
        }
        $this->load->view('iso/print_machine_programme', array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-PROD-MPS-02'),
            'machines'    => $machines,
            'sel_mc'      => $sel_mc,
            'latest_plan' => $latest_plan,
        ));
    }

    public function qms_daily_line_audit()
    {
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->where('status !=', 'Delete')->order_by('order_list', 'ASC')->get('machine_list')->result_array()
            : array();
        $this->load->view('iso/print_daily_line_audit', array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-PROD-LAC-01'),
            'machines' => $machines,
            'month'    => trim((string)$this->input->get('month')) ?: date('Y-m'),
            'mc_name'  => trim((string)$this->input->get('mc_name')),
        ));
    }

    public function qms_machine_labels()
    {
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->where('status !=', 'Delete')->order_by('order_list', 'ASC')->get('machine_list')->result_array()
            : array();
        $this->load->view('iso/print_machine_labels', array(
            'company'  => $this->Isomodel->get_company_info(),
            'machines' => $machines,
        ));
    }

    public function qms_machine_checksheet()
    {
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->where('status !=', 'Delete')->order_by('order_list', 'ASC')->get('machine_list')->result_array()
            : array();
        $this->load->view('iso/print_machine_checksheet', array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-PROD-MC-04'),
            'machines' => $machines,
            'month'    => trim((string)$this->input->get('month')) ?: date('Y-m'),
            'mc_name'  => trim((string)$this->input->get('mc_name')),
        ));
    }

    public function qms_clit_sheet()
    {
        $machines = $this->db->table_exists('machine_list')
            ? $this->db->where('status !=', 'Delete')->where('hide_status', 0)->order_by('order_list', 'ASC')->get('machine_list')->result_array()
            : array();
        $this->load->view('iso/print_clit_sheet', array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-MNT-CLIT-01'),
            'machines' => $machines,
            'month'    => trim((string)$this->input->get('month')) ?: date('Y-m'),
            'mc_name'  => trim((string)$this->input->get('mc_name')),
        ));
    }

    public function qms_swot_analysis()
    {
        $cid = $this->Isomodel->cid();
        $mc_cnt   = $this->db->table_exists('machine_list') ? intval($this->db->where('status !=', 'Delete')->count_all_results('machine_list')) : 0;
        $bom_cnt  = $this->db->table_exists('product_design') ? intval($this->db->count_all_results('product_design')) : 0;
        $doc_cnt  = $this->db->table_exists('iso_documents') ? intval($this->db->where('company_id', $cid)->count_all_results('iso_documents')) : 0;
        $emp_cnt  = $this->db->table_exists('employee') ? intval($this->db->where('status', 'Active')->count_all_results('employee')) : 0;
        $cal_exp  = $this->db->table_exists('iso_calibration') ? intval($this->db->query("SELECT COUNT(*) c FROM iso_calibration WHERE company_id=? AND next_due_date < CURDATE()", array($cid))->row_array()['c'] ?? 0) : 0;
        $capa_op  = $this->db->table_exists('erp_capa_complaints') ? intval($this->db->query("SELECT COUNT(*) c FROM erp_capa_complaints WHERE COALESCE(status,'Open') NOT IN ('Closed','Completed')")->row_array()['c'] ?? 0) : 0;
        $bd_cnt   = $this->db->table_exists('maint_problem') ? intval($this->db->query("SELECT COUNT(*) c FROM maint_problem WHERE COALESCE(active,'')!='Delete' AND entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->row_array()['c'] ?? 0) : 0;
        $rm_cnt   = $this->db->table_exists('product_stock') ? intval($this->db->count_all_results('product_stock')) : 0;

        $strengths = array(
            "<strong>{$mc_cnt} Active Machines</strong> supporting SS &amp; GI Wire Rope/Strand manufacturing.",
            "<strong>{$bom_cnt} Standardized BOM Designs</strong> with wire-level weight &amp; scrap control.",
            "<strong>{$doc_cnt} ISO 9001:2015 Controlled Documents</strong> live inside Metalcore ERP.",
            "Digital tracking across <strong>Takt/Cycle/Lead Time, KPI, COQ, SPC &amp; Auto RM Indents</strong>.",
        );
        $weaknesses = array();
        $actions = array();
        if ($emp_cnt < 15) {
            $weaknesses[] = "<strong>Limited Workforce ({$emp_cnt} active employees):</strong> Risk of dependence on key operators.";
            $actions[] = array('issue' => 'Key Operator Dependence', 'action' => 'Run cross-training program & track skill matrix via HR Training.', 'priority' => 'High', 'owner' => 'HR / Prod');
        }
        if ($cal_exp > 0) {
            $weaknesses[] = "<strong>{$cal_exp} Overdue Calibration Gauge(s):</strong> Risk of inaccurate QC measurement.";
            $actions[] = array('issue' => "{$cal_exp} Expired Gauge(s)", 'action' => 'Send overdue gauges for NABL calibration immediately & block QC use.', 'priority' => 'High', 'owner' => 'QC Head');
        } else {
            $strengths[] = "<strong>Zero Overdue Calibration Gauges</strong> — QC lab measurement reliability OK.";
        }
        if ($bd_cnt > 0) {
            $weaknesses[] = "<strong>{$bd_cnt} Machine Breakdown(s) in last 30 days:</strong> Impacts OEE &amp; delivery lead time.";
            $actions[] = array('issue' => 'Machine Breakdown Loss', 'action' => 'Enforce TPM sheet, daily check sheet & AMC preventive visits.', 'priority' => 'High', 'owner' => 'Maint.');
        }
        if ($rm_cnt < 5) {
            $weaknesses[] = "<strong>Limited RM Store Stock Entries ({$rm_cnt}):</strong> Keep daily store stock updated for accurate RM Req.";
            $actions[] = array('issue' => 'Incomplete Store Stock Data', 'action' => 'Record all GI/SS wire coils in Store with lot numbers.', 'priority' => 'Medium', 'owner' => 'Store');
        }
        if (empty($weaknesses)) $weaknesses[] = "Monitor daily scrap % &amp; operator efficiency variance closely.";

        $opportunities = array(
            "<strong>ISO 9001 Certification Readiness:</strong> Qualify for OEM / automotive &amp; industrial customers.",
            "<strong>Profitability Optimization:</strong> Use Customer Margin &amp; COQ reports to drop low-margin sizes.",
            "<strong>Automation &amp; Alerts:</strong> Leverage Telegram MIS Digest, Poka-Yoke &amp; 1-Click Auto PO Indents.",
            "<strong>Product Mix Expansion:</strong> Grow higher-margin SS 304 / 316 rope lines (7×7, 7×19).",
        );
        $threats = array(
            "<strong>Raw Material Price Volatility:</strong> Fluctuation in GI &amp; SS wire rates (tracked in Wire Price Trend).",
            "<strong>Growing Market Competition:</strong> Price pressure from organized wire rope manufacturers.",
            $capa_op > 0 ? "<strong>{$capa_op} Open Customer Complaint/CAPA:</strong> Risk to customer retention if delayed." : "<strong>Supplier Delivery Delays:</strong> Single-source RM risk — maintain 2+ approved vendors.",
            "<strong>Unplanned Downtime / Power Cost:</strong> Monitor EB kWh/Kg reconciliation monthly.",
        );
        if ($capa_op > 0) {
            $actions[] = array('issue' => "{$capa_op} Open CAPA(s)", 'action' => 'Close root-cause & 8D preventive actions before target due date.', 'priority' => 'High', 'owner' => 'QMR / QC');
        }
        $actions[] = array('issue' => 'RM Price & Supply Risk', 'action' => 'Develop multiple approved GI/SS wire suppliers via Supplier Scorecard.', 'priority' => 'Medium', 'owner' => 'Purchase');

        $this->load->view('iso/print_swot_analysis', array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-SWOT-01'),
            'swot'    => compact('strengths', 'weaknesses', 'opportunities', 'threats', 'actions'),
        ));
    }

    public function qms_org_chart()
    {
        $emps = array();
        if ($this->db->table_exists('employee')) {
            $emps = $this->db->query("
                SELECT TRIM(CONCAT(COALESCE(E.first_name,''),' ',COALESCE(E.last_name,''))) AS full_name,
                       COALESCE(NULLIF(E.join_desig,''), NULLIF(E.role_in_department,''), NULLIF(E.company_role,''), 'Staff') AS role,
                       COALESCE(D.name, '') AS dept
                FROM employee E
                LEFT JOIN department D ON D.department_id = E.department_id
                WHERE COALESCE(E.status,'Active')='Active'
                ORDER BY E.id ASC LIMIT 24
            ")->result_array();
        }
        $this->load->view('iso/print_org_chart', array(
            'company'   => $this->Isomodel->get_company_info(),
            'doc'       => $this->Isomodel->get_doc_meta('MCI-QMS-ORG-01'),
            'employees' => $emps,
        ));
    }

    public function wi_wire_inspection()
    {
        $this->load->view('iso/print_wire_inspection', array(
            'company' => $this->Isomodel->get_company_info(),
            'doc'     => $this->Isomodel->get_doc_meta('MCI-QMS-WI-02'),
        ));
    }
}
