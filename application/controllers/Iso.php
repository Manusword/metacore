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

    private function _ensure_quality_policy_columns()
    {
        if (!$this->db->table_exists('company')) return;
        $cols = array(
            'quality_policy_en'        => "TEXT NULL",
            'quality_policy_points_en' => "TEXT NULL",
            'quality_policy_hi'        => "TEXT NULL",
            'quality_policy_points_hi' => "TEXT NULL",
            'quality_policy_rev_no'    => "VARCHAR(20) NOT NULL DEFAULT '00'",
            'quality_policy_eff_date'  => "DATE NULL",
            'quality_policy_signatory' => "VARCHAR(160) NOT NULL DEFAULT 'Authorized Signatory / Director'",
        );
        foreach ($cols as $col => $ddl) {
            if (!$this->db->field_exists($col, 'company')) {
                $this->db->query("ALTER TABLE `company` ADD COLUMN `{$col}` {$ddl}");
            }
        }
    }

    private function _default_quality_policy($comp_name)
    {
        $cn = trim((string)$comp_name) ?: 'Metalcore Industries';
        return array(
            'en_intro'  => "{$cn} is committed to manufacturing and supplying high-quality Galvanized (GI) and Stainless Steel (SS) Wire Strands and Wire Ropes that meet customer requirements and applicable standards.",
            'en_points' => implode("\n", array(
                'Supplying quality products to our customers.',
                'Delivering products on time.',
                'Following the requirements of ISO 9001:2015.',
                'Continually improving our Quality Management System.',
                'Providing a safe and positive working environment for our employees.',
                'Enhancing customer satisfaction through consistent quality and service.',
            )),
            'hi_intro'  => "{$cn} उच्च गुणवत्ता वाले गैल्वनाइज्ड (GI) और स्टेनलेस स्टील (SS) वायर स्ट्रैंड तथा वायर रोप के निर्माण और आपूर्ति के लिए प्रतिबद्ध है, जो ग्राहकों की आवश्यकताओं और लागू मानकों को पूरा करते हैं।",
            'hi_points' => implode("\n", array(
                'ग्राहकों को गुणवत्तापूर्ण उत्पाद उपलब्ध कराना।',
                'उत्पादों की समय पर डिलीवरी सुनिश्चित करना।',
                'ISO 9001:2015 की सभी आवश्यकताओं का पालन करना।',
                'अपने गुणवत्ता प्रबंधन तंत्र (QMS) में निरंतर सुधार करना।',
                'कर्मचारियों को सुरक्षित और सकारात्मक कार्य वातावरण देना।',
                'निरंतर गुणवत्ता और सेवा द्वारा ग्राहक संतुष्टि बढ़ाना।',
            )),
            'rev_no'    => '00',
            'eff_date'  => date('Y-m-d'),
            'signatory' => 'Authorized Signatory / Director | अधिकृत हस्ताक्षरकर्ता / निदेशक',
        );
    }

    public function qms_quality_policy()
    {
        $this->_ensure_quality_policy_columns();
        $cid  = intval($this->session->userdata('company_id')) ?: $this->Isomodel->cid();
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        $info = $this->Isomodel->get_company_info();
        if (!empty($comp)) $info = array_merge($info, $comp);
        $defs = $this->_default_quality_policy($info['full_name'] ?? ($info['short_name'] ?? 'Metalcore Industries'));
        $doc  = $this->Isomodel->get_doc_meta('MCI-QMS-POL-01');

        $data = array(
            'company' => $info,
            'doc'     => $doc,
            'qp'      => array(
                'en_intro'  => trim((string)($info['quality_policy_en'] ?? '')) ?: $defs['en_intro'],
                'en_points' => trim((string)($info['quality_policy_points_en'] ?? '')) ?: $defs['en_points'],
                'hi_intro'  => trim((string)($info['quality_policy_hi'] ?? '')) ?: $defs['hi_intro'],
                'hi_points' => trim((string)($info['quality_policy_points_hi'] ?? '')) ?: $defs['hi_points'],
                'rev_no'    => trim((string)($info['quality_policy_rev_no'] ?? '')) !== '' ? $info['quality_policy_rev_no'] : ($doc['rev_no'] ?? '00'),
                'eff_date'  => (!empty($info['quality_policy_eff_date']) && $info['quality_policy_eff_date'] !== '0000-00-00') ? $info['quality_policy_eff_date'] : ($doc['effective_date'] ?? date('Y-m-d')),
                'signatory' => trim((string)($info['quality_policy_signatory'] ?? '')) ?: $defs['signatory'],
            ),
        );
        $this->load->view('iso/print_quality_policy', $data);
    }

    public function quality_policy_setting()
    {
        $this->ensure_spa('Iso/quality_policy_setting');
        $this->_ensure_quality_policy_columns();
        $cid  = intval($this->session->userdata('company_id')) ?: $this->Isomodel->cid();
        $comp = $this->db->get_where('company', array('company_id' => $cid))->row_array() ?: array();
        $defs = $this->_default_quality_policy($comp['full_name'] ?? ($comp['short_name'] ?? 'Metalcore Industries'));
        $doc  = $this->Isomodel->get_doc_meta('MCI-QMS-POL-01');

        $this->load->view('iso/quality_policy_setting', array(
            'company'  => $comp,
            'doc'      => $doc,
            'defaults' => $defs,
            'qp'       => array(
                'en_intro'  => trim((string)($comp['quality_policy_en'] ?? '')) ?: $defs['en_intro'],
                'en_points' => trim((string)($comp['quality_policy_points_en'] ?? '')) ?: $defs['en_points'],
                'hi_intro'  => trim((string)($comp['quality_policy_hi'] ?? '')) ?: $defs['hi_intro'],
                'hi_points' => trim((string)($comp['quality_policy_points_hi'] ?? '')) ?: $defs['hi_points'],
                'rev_no'    => trim((string)($comp['quality_policy_rev_no'] ?? '')) !== '' ? $comp['quality_policy_rev_no'] : ($doc['rev_no'] ?? '00'),
                'eff_date'  => (!empty($comp['quality_policy_eff_date']) && $comp['quality_policy_eff_date'] !== '0000-00-00') ? $comp['quality_policy_eff_date'] : ($doc['effective_date'] ?? date('Y-m-d')),
                'signatory' => trim((string)($comp['quality_policy_signatory'] ?? '')) ?: $defs['signatory'],
            ),
        ));
    }

    public function quality_policy_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_quality_policy_columns();
        $cid = intval($this->session->userdata('company_id')) ?: $this->Isomodel->cid();
        $eff = trim((string)$this->input->post('eff_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $eff)) $eff = date('Y-m-d');
        $rev = trim((string)$this->input->post('rev_no'));
        if ($rev === '') $rev = '00';

        $upd = array(
            'quality_policy_en'        => trim((string)$this->input->post('en_intro')),
            'quality_policy_points_en' => trim((string)$this->input->post('en_points')),
            'quality_policy_hi'        => trim((string)$this->input->post('hi_intro')),
            'quality_policy_points_hi' => trim((string)$this->input->post('hi_points')),
            'quality_policy_rev_no'    => $rev,
            'quality_policy_eff_date'  => $eff,
            'quality_policy_signatory' => trim((string)$this->input->post('signatory')) ?: 'Authorized Signatory / Director',
        );
        $this->db->where('company_id', $cid)->update('company', $upd);

        // Also keep iso_documents MCI-QMS-POL-01 revision & effective date in sync
        if ($this->db->table_exists('iso_documents')) {
            $this->db->where('company_id', $cid)->where('doc_no', 'MCI-QMS-POL-01')->update('iso_documents', array(
                'rev_no'         => $rev,
                'effective_date' => $eff,
            ));
        }

        echo json_encode(array('status' => 'success', 'message' => 'Quality Policy saved to Company Settings successfully!'));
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
        $inv_did  = intval($this->input->get('details_id'));
        $req_date = trim((string)$this->input->get('inspection_date'));
        $is_new   = intval($this->input->get('new')) === 1;

        $rm_suppliers = $this->Isomodel->get_rm_suppliers();
        $record = array();
        if (!$is_new && $inv_did <= 0 && $this->db->table_exists('iso_incoming_inspections')) {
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

        // Fetch all RM Purchase Invoice lines (+ linked Incoming RM QC & Coil readings) for this supplier (or all RM suppliers)
        $supplier_invoices = array();
        $latest_inv = array();
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry')) {
            $sup_where = ($sid > 0) ? " AND COALESCE(NULLIF(I.supplier_id,0), D.supplier_id) = " . intval($sid) . " " : "";
            $supplier_invoices = $this->db->query("
                SELECT D.details_id,
                       COALESCE(NULLIF(I.supplier_id,0), D.supplier_id) AS eff_supplier_id,
                       COALESCE(S.name, '') AS supplier_name,
                       COALESCE(NULLIF(I.invoice_no,''), D.invoice_no, '') AS invoice_no,
                       COALESCE(NULLIF(I.invoice_date,'0000-00-00'), NULLIF(D.invoice_date,'0000-00-00')) AS invoice_date,
                       COALESCE(I.product_invoice_save_no, '') AS grn_save_no,
                       COALESCE(I.gate_pass_no, '') AS gate_pass_no,
                       COALESCE(PED.po_no, I.po_ref_no, '') AS po_no,
                       COALESCE(NULLIF(PED.po_date,'0000-00-00'), PE.po_date) AS po_date,
                       COALESCE(NULLIF(D.lotno,''), NULLIF(Q.heat_no,''), '') AS lotno,
                       D.net, D.package,
                       P.name AS product_name,
                       COALESCE(NULLIF(P.outer_dia_1,''), NULLIF(P.size,''), '') AS size_mm,
                       COALESCE(NULLIF(GQ.name,''), NULLIF(G.name,''), NULLIF(Q.material_type,''), '') AS grade_name,
                       Q.id AS rm_qc_id, Q.rm_qc_no, Q.inspection_date AS qc_insp_date,
                       Q.tc_no, Q.heat_no, Q.overall_status, Q.chem_status,
                       Q.pass_qty, Q.deviation_qty, Q.reject_qty, Q.remarks AS qc_remarks,
                       Q.inspector_name, Q.nominal_dia, Q.dia_min, Q.dia_max
                FROM product_invoice_entry_details D
                INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                LEFT JOIN product P ON P.product_id = D.product_id
                LEFT JOIN product_grade G ON G.id = D.product_grade_id
                LEFT JOIN supplier S ON S.id = COALESCE(NULLIF(I.supplier_id,0), D.supplier_id)
                LEFT JOIN po_entry_details PED ON PED.po_entry_details_id = D.poid
                LEFT JOIN po_entry PE ON PE.po_id = PED.po_entry_id
                LEFT JOIN qc_rm_inspection Q ON Q.invoice_details_id = D.details_id AND Q.status = 'Active'
                LEFT JOIN product_grade GQ ON GQ.id = Q.grade_id
                WHERE COALESCE(I.status, 'Active') != 'Cancelled'
                  AND (UPPER(TRIM(COALESCE(P.product_type,''))) IN ('RM','RAW MATERIAL') OR COALESCE(P.row_mat_puc,0) = 1 OR COALESCE(D.qc_check,0) = 1)
                  $sup_where
                ORDER BY COALESCE(NULLIF(I.invoice_date,'0000-00-00'), I.product_invoice_save_date) DESC, D.details_id DESC
                LIMIT 50
            ")->result_array();

            if ($inv_did > 0) {
                foreach ($supplier_invoices as $sinv) {
                    if (intval($sinv['details_id']) === $inv_did) { $latest_inv = $sinv; break; }
                }
            }
            if (empty($latest_inv) && !empty($supplier_invoices)) {
                $latest_inv = $supplier_invoices[0];
            }
            if (!empty($latest_inv) && $sid <= 0 && !empty($latest_inv['eff_supplier_id'])) {
                $sid = intval($latest_inv['eff_supplier_id']);
                $sup = $this->db->get_where('supplier', array('id' => $sid))->row_array();
            }
        }

        // Enrich $latest_inv with auto-extracted grade/size & coil physical summary from qc_rm_inspection_coils
        if (!empty($latest_inv)) {
            $pname_li = trim((string)($latest_inv['product_name'] ?? ''));
            if (empty($latest_inv['grade_name']) && $pname_li !== '') {
                if (preg_match('/\b(G304|304|316|38B|51A|52B|62A|62B)\b/i', $pname_li, $gm)) {
                    $latest_inv['grade_name'] = strtoupper($gm[1]);
                }
            }
            if ((empty($latest_inv['size_mm']) || $latest_inv['size_mm'] === '0') && $pname_li !== '') {
                if (preg_match('/(\d+\.\d+)/', $pname_li, $sm)) {
                    $latest_inv['size_mm'] = $sm[1] . ' mm';
                }
            }
            $auto_checks = array();
            if (!empty($latest_inv['rm_qc_id']) && $this->db->table_exists('qc_rm_inspection_coils')) {
                $crows = $this->db->get_where('qc_rm_inspection_coils', array('rm_qc_id' => intval($latest_inv['rm_qc_id'])))->result_array();
                if (!empty($crows)) {
                    $dias = array(); $uts = array(); $surfs = array(); $wraps = array(); $ng_cnt = 0;
                    foreach ($crows as $cr) {
                        if (floatval($cr['obs_dia']) > 0) $dias[] = floatval($cr['obs_dia']);
                        if (floatval($cr['uts_kgf_mm2']) > 0) $uts[] = floatval($cr['uts_kgf_mm2']);
                        if (!empty($cr['surface'])) $surfs[$cr['surface']] = true;
                        if (!empty($cr['wrap_test'])) $wraps[$cr['wrap_test']] = true;
                        if (strtoupper((string)$cr['qc_decision']) === 'REJECT') $ng_cnt++;
                    }
                    $dia_obs = !empty($dias) ? (min($dias) === max($dias) ? number_format(min($dias), 3) . ' mm' : number_format(min($dias), 3) . '–' . number_format(max($dias), 3) . ' mm') : 'Checked OK';
                    $uts_obs = !empty($uts) ? ('UTS ' . number_format(min($uts), 1) . '–' . number_format(max($uts), 1) . ' kgf/mm²') : '';
                    $surf_ok = !isset($surfs['Minor Rust']) && !isset($surfs['Scratches']) && !isset($surfs['Flaking/Dull']);
                    $wrap_ok = !isset($wraps['Crack/Peel']);
                    $auto_checks = array(
                        0 => array('obs' => $dia_obs, 'status' => ($ng_cnt > 0 ? 'NG' : 'OK'), 'remarks' => $uts_obs),
                        1 => array('obs' => !empty($surfs) ? implode(', ', array_keys($surfs)) : 'Smooth OK', 'status' => ($surf_ok ? 'OK' : 'NG'), 'remarks' => ''),
                        2 => array('obs' => isset($surfs['Minor Rust']) ? 'Minor Rust' : 'No Rust', 'status' => (isset($surfs['Minor Rust']) ? 'NG' : 'OK'), 'remarks' => ''),
                        3 => array('obs' => count($crows) . ' Coils (' . (!empty($wraps) ? implode(',', array_keys($wraps)) : 'OK') . ')', 'status' => ($wrap_ok ? 'OK' : 'NG'), 'remarks' => ''),
                        4 => array('obs' => number_format(floatval($latest_inv['net'] ?? 0), 2) . ' Kg', 'status' => 'OK', 'remarks' => 'Matches Bill'),
                        5 => array('obs' => trim(($latest_inv['grade_name'] ?? '') . ' / ' . ($latest_inv['lotno'] ?? ''), ' /'), 'status' => (!empty($latest_inv['lotno']) ? 'OK' : 'NG'), 'remarks' => ''),
                        6 => array('obs' => 'Clean & Dry', 'status' => 'OK', 'remarks' => ''),
                        7 => array('obs' => !empty($latest_inv['tc_no']) ? ('TC: ' . $latest_inv['tc_no']) : ('Chem: ' . ($latest_inv['chem_status'] ?: 'Verified')), 'status' => (($latest_inv['chem_status'] ?? 'Pass') === 'Fail' ? 'NG' : 'OK'), 'remarks' => ''),
                    );
                }
            }
            $latest_inv['auto_checks'] = $auto_checks;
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
            'company'           => $this->Isomodel->get_company_info(),
            'doc'               => $this->Isomodel->get_doc_meta('MCI-QMS-FRM-08'),
            'suppliers'         => $rm_suppliers,
            'supplier_invoices' => $supplier_invoices,
            'selected_det_id'   => $inv_did,
            'sup'               => $sup ?: array(),
            'record'            => $record ?: array(),
            'latest_inv'        => $latest_inv ?: array(),
            'history'           => $history,
            'inspection_date'   => !empty($record['inspection_date']) ? $record['inspection_date'] : ($req_date !== '' ? $req_date : (!empty($latest_inv['qc_insp_date']) ? $latest_inv['qc_insp_date'] : date('Y-m-d'))),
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

    private function _ensure_rm_nc_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `iso_rm_nc_actions` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `coil_id` INT(11) NOT NULL DEFAULT 0,
                `entry_date` DATE NULL,
                `supplier_name` VARCHAR(180) NOT NULL DEFAULT '',
                `invoice_no` VARCHAR(80) NOT NULL DEFAULT '',
                `invoice_date` DATE NULL,
                `coil_no` VARCHAR(80) NOT NULL DEFAULT '',
                `wire_grade_size` VARCHAR(120) NOT NULL DEFAULT '',
                `obs_uts` VARCHAR(40) NOT NULL DEFAULT '',
                `obs_zinc` VARCHAR(40) NOT NULL DEFAULT '',
                `nc_reason` VARCHAR(255) NOT NULL DEFAULT '',
                `corrective_action` VARCHAR(255) NOT NULL DEFAULT '',
                `disposal` VARCHAR(100) NOT NULL DEFAULT '',
                `auth_sign` VARCHAR(100) NOT NULL DEFAULT '',
                `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_coil` (`company_id`, `coil_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function qms_rm_nc_record()
    {
        $this->_ensure_rm_nc_table();
        $cid = $this->Isomodel->cid();
        $auto_rows = $this->Isomodel->get_rm_nc_records();
        $saved_map = array();
        $manual_rows = array();
        $saved_all = $this->db->where('company_id', $cid)->order_by('entry_date', 'DESC')->order_by('id', 'DESC')->get('iso_rm_nc_actions')->result_array();
        foreach ($saved_all as $sa) {
            if (intval($sa['coil_id']) > 0) {
                $saved_map[intval($sa['coil_id'])] = $sa;
            } else {
                $manual_rows[] = array(
                    'manual_id'         => intval($sa['id']),
                    'coil_id'           => 0,
                    'entry_date'        => $sa['entry_date'],
                    'supplier_name'     => $sa['supplier_name'],
                    'invoice_no'        => $sa['invoice_no'],
                    'invoice_date'      => $sa['invoice_date'],
                    'coil_no'           => $sa['coil_no'],
                    'product_name'      => $sa['wire_grade_size'],
                    'obs_uts'           => $sa['obs_uts'],
                    'obs_zinc'          => $sa['obs_zinc'],
                    'remarks'           => $sa['nc_reason'],
                    'corrective_action' => $sa['corrective_action'],
                    'disposal'          => $sa['disposal'],
                    'auth_sign'         => $sa['auth_sign'],
                    'qc_decision'       => $sa['disposal'] ?: 'NC',
                );
            }
        }
        foreach ($auto_rows as &$ar) {
            $cid_k = intval($ar['coil_id'] ?? 0);
            $ov = ($cid_k > 0 && isset($saved_map[$cid_k])) ? $saved_map[$cid_k] : array();
            $ar['manual_id'] = intval($ov['id'] ?? 0);
            $ar['corrective_action'] = !empty($ov['corrective_action']) ? $ov['corrective_action'] : (!empty($ar['return_challan_no']) ? ('RGP #' . $ar['return_challan_no']) : '');
            $ar['disposal']          = !empty($ov['disposal']) ? $ov['disposal'] : (!empty($ar['return_status']) && $ar['return_status'] === 'Returned' ? 'Returned to Supplier' : ($ar['qc_decision'] ?? 'Hold'));
            $ar['auth_sign']         = !empty($ov['auth_sign']) ? $ov['auth_sign'] : ($ar['inspector_name'] ?? '');
            if (!empty($ov['nc_reason'])) $ar['remarks'] = $ov['nc_reason'];
        }
        unset($ar);

        $merged = array_merge($auto_rows, $manual_rows);
        $total_qc_inspected = $this->db->table_exists('qc_rm_inspection')
            ? intval($this->db->where('status', 'Active')->count_all_results('qc_rm_inspection'))
            : 0;

        $data = array(
            'company'            => $this->Isomodel->get_company_info(),
            'doc'                => $this->Isomodel->get_doc_meta('MCI-QMS-NCR-01'),
            'rows'               => $merged,
            'total_qc_inspected' => $total_qc_inspected,
        );
        $this->load->view('iso/print_rm_nc_record', $data);
    }

    public function rm_nc_record_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_rm_nc_table();
        $cid   = $this->Isomodel->cid();
        $items = json_decode((string)$this->input->post('rows_json'), true);
        if (!is_array($items)) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid NC rows payload.'));
            return;
        }
        $actor = $this->actor();
        $saved_cnt = 0;
        foreach ($items as $it) {
            $coil_id   = intval($it['coil_id'] ?? 0);
            $manual_id = intval($it['manual_id'] ?? 0);
            $sup       = trim((string)($it['supplier_name'] ?? ''));
            $reason    = trim((string)($it['nc_reason'] ?? ''));
            $ca        = trim((string)($it['corrective_action'] ?? ''));
            $disp      = trim((string)($it['disposal'] ?? ''));
            $sig       = trim((string)($it['auth_sign'] ?? ''));
            if ($coil_id <= 0 && $manual_id <= 0 && $sup === '' && $reason === '' && $ca === '') continue;

            $payload = array(
                'company_id'        => $cid,
                'coil_id'           => $coil_id,
                'entry_date'        => !empty($it['entry_date']) ? $it['entry_date'] : date('Y-m-d'),
                'supplier_name'     => $sup,
                'invoice_no'        => trim((string)($it['invoice_no'] ?? '')),
                'invoice_date'      => !empty($it['invoice_date']) ? $it['invoice_date'] : null,
                'coil_no'           => trim((string)($it['coil_no'] ?? '')),
                'wire_grade_size'   => trim((string)($it['wire_grade_size'] ?? '')),
                'obs_uts'           => trim((string)($it['obs_uts'] ?? '')),
                'obs_zinc'          => trim((string)($it['obs_zinc'] ?? '')),
                'nc_reason'         => $reason,
                'corrective_action' => $ca,
                'disposal'          => $disp,
                'auth_sign'         => $sig,
                'updated_by'        => $actor,
            );

            if ($coil_id > 0) {
                $ex = $this->db->get_where('iso_rm_nc_actions', array('company_id' => $cid, 'coil_id' => $coil_id))->row_array();
                if (!empty($ex)) {
                    $this->db->where('id', intval($ex['id']))->update('iso_rm_nc_actions', $payload);
                } else {
                    $this->db->insert('iso_rm_nc_actions', $payload);
                }
                $saved_cnt++;
            } elseif ($manual_id > 0) {
                $this->db->where('id', $manual_id)->where('company_id', $cid)->update('iso_rm_nc_actions', $payload);
                $saved_cnt++;
            } else {
                $this->db->insert('iso_rm_nc_actions', $payload);
                $saved_cnt++;
            }
        }
        echo json_encode(array('status' => 'success', 'saved' => $saved_cnt, 'message' => 'RM NC Record actions saved successfully!'));
    }

    public function rm_nc_record_delete()
    {
        header('Content-Type: application/json');
        $this->_ensure_rm_nc_table();
        $id = intval($this->input->post('manual_id'));
        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $this->Isomodel->cid())->where('coil_id', 0)->delete('iso_rm_nc_actions');
        }
        echo json_encode(array('status' => 'success'));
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
        $this->_ensure_daily_machine_check_table();
        $this->Isomodel->ensure_tables();
        $cid   = $this->Isomodel->cid();
        $month = trim((string)$this->input->get('month'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');

        $all_mcs = $this->_get_shopfloor_machines();
        $rw_mcs  = array();
        foreach ($all_mcs as $m) {
            $nm = strtolower((string)($m['name'] ?? ''));
            $ps = strtolower((string)($m['process_stage'] ?? ''));
            if (strpos($nm, 'rewind') !== false || strpos($nm, 'spool') !== false || strpos($ps, 'rewind') !== false || strpos($ps, 'bobbin') !== false) {
                $rw_mcs[] = $m;
            }
        }
        if (empty($rw_mcs)) $rw_mcs = $all_mcs;

        $raw_mc  = $this->input->get('mc_name');
        $mc_name = trim((string)$raw_mc);

        $pages = $this->_build_monthly_sheet_pages('general_5s', $month, $mc_name, $rw_mcs, $raw_mc, false);

        // Also overlay legacy/direct entries from iso_rewinding_checksheet onto Rewinding M/C page(s)
        if ($mc_name !== '__blank__' && $this->db->table_exists('iso_rewinding_checksheet')) {
            $legacy = $this->db->query("
                SELECT DAY(check_date) AS d, check_date, traverse_ok, killing_plate, mc_cleaning, roll_greasing, checked_by, remarks
                FROM iso_rewinding_checksheet
                WHERE company_id = ? AND check_date LIKE ?
                ORDER BY check_date ASC, id ASC
            ", array($cid, $month . '-%'))->result_array();

            if (!empty($legacy)) {
                $map_st = function($v) {
                    $u = strtoupper(trim((string)$v));
                    if ($u === '' ) return '';
                    if (strpos($u, 'NOT') !== false || strpos($u, 'NG') !== false || strpos($u, 'PEND') !== false || strpos($u, 'FAIL') !== false) return 'NG';
                    if ($u === 'OFF') return 'OFF';
                    return 'OK';
                };
                foreach ($pages as &$pg) {
                    $pmn = strtolower(trim((string)($pg['mc_name'] ?? '')));
                    // Apply direct rewinding form entries to Rewinding M/C (or single selected page)
                    if ($pmn !== '' && count($pages) > 1 && strpos($pmn, 'rewind') === false) continue;
                    foreach ($legacy as $lr) {
                        $d = intval($lr['d']);
                        $cols = array(
                            1 => $map_st($lr['traverse_ok'] ?? ''),
                            2 => $map_st($lr['killing_plate'] ?? ''),
                            3 => $map_st($lr['mc_cleaning'] ?? ''),
                            4 => $map_st($lr['roll_greasing'] ?? ''),
                        );
                        foreach ($cols as $idx => $st_v) {
                            if ($st_v === '') continue;
                            $k = $idx . '|' . $d;
                            if (empty($pg['data']['marks'][$k])) {
                                $pg['data']['marks'][$k] = $st_v;
                            }
                        }
                        if (!empty($lr['checked_by']) && empty($pg['data']['op_init'][(string)$d])) {
                            $pg['data']['op_init'][(string)$d] = $this->_short_initial($lr['checked_by']);
                        }
                        $rm = trim((string)($lr['remarks'] ?? ''));
                        if ($rm !== '') {
                            $lbl = date('d/m', strtotime($lr['check_date'])) . ': ' . $rm;
                            if (!in_array($lbl, $pg['data']['remarks_arr'], true)) {
                                $pg['data']['remarks_arr'][] = $lbl;
                            }
                        }
                    }
                }
                unset($pg);

                // If user opened directly without ?mc_name= and only iso_rewinding_checksheet had data, show Rewinding M/C instead of blank
                if ($raw_mc === null && $mc_name === '__blank__' && !empty($rw_mcs)) {
                    $def_rw = $rw_mcs[0]['name'];
                    foreach ($rw_mcs as $rmc) {
                        if (stripos($rmc['name'], 'rewind') !== false) { $def_rw = $rmc['name']; break; }
                    }
                    $mc_name = $def_rw;
                    $pages = $this->_build_monthly_sheet_pages('general_5s', $month, $mc_name, $rw_mcs, $mc_name, false);
                    foreach ($legacy as $lr) {
                        $d = intval($lr['d']);
                        $pages[0]['data']['marks']['1|' . $d] = $map_st($lr['traverse_ok'] ?? '');
                        $pages[0]['data']['marks']['2|' . $d] = $map_st($lr['killing_plate'] ?? '');
                        $pages[0]['data']['marks']['3|' . $d] = $map_st($lr['mc_cleaning'] ?? '');
                        $pages[0]['data']['marks']['4|' . $d] = $map_st($lr['roll_greasing'] ?? '');
                        if (!empty($lr['checked_by'])) {
                            $pages[0]['data']['op_init'][(string)$d] = $this->_short_initial($lr['checked_by']);
                        }
                    }
                }
            }
        }

        $data = array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-PROD-WR-02'),
            'month'         => $month,
            'mc_name'       => $mc_name,
            'machines'      => $rw_mcs,
            'sheet_pages'   => $pages,
            'sheet_code'    => 'general_5s',
            'active_points' => $this->_get_sheet_points('general_5s', true),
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
        $machines = $this->_get_shopfloor_machines();
        $month    = trim((string)$this->input->get('month'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');

        $raw_get = $this->input->get('mc_name');
        if ($raw_get === null) $raw_get = $this->input->get('mc_no');
        $mc_name = trim((string)$raw_get);

        $pages = $this->_build_monthly_sheet_pages('tpm', $month, $mc_name, $machines, $raw_get, false);

        $this->load->view('iso/print_tpm_sheet', array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-MNT-TPM-02'),
            'machines'      => $machines,
            'month'         => $month,
            'mc_name'       => $mc_name,
            'sheet_pages'   => $pages,
            'sheet_code'    => 'tpm',
            'active_points' => $this->_get_sheet_points('tpm', true),
        ));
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
        $sel_mc_id = intval($this->input->get('mc_id'));
        $all_machines = $this->db->table_exists('machine_list')
            ? $this->db->query("
                SELECT mc_id, name, process_stage
                FROM machine_list
                WHERE hide_status = 0
                  AND COALESCE(status,'') != 'Delete'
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

        $machines = $all_machines;
        if ($mode === 'single' && $sel_mc_id > 0) {
            $machines = array_values(array_filter($all_machines, function($m) use ($sel_mc_id) {
                return intval($m['mc_id']) === $sel_mc_id;
            }));
        }

        // Fetch existing production entries for selected date & shift
        $entries_by_mc = array();
        if ($mode !== 'blank' && $this->db->table_exists('production_entry')) {
            $params = array($prod_date);
            $sh_sql = '';
            if ($shift !== '') {
                $sh_sql = " AND UPPER(TRIM(COALESCE(P.shift,''))) = ? ";
                $params[] = strtoupper($shift);
            }
            if ($mode === 'single' && $sel_mc_id > 0) {
                $sh_sql .= " AND P.mc_id = ? ";
                $params[] = $sel_mc_id;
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
            'sel_mc_id'     => $sel_mc_id,
            'all_machines'  => $all_machines,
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

    private function _ensure_pfc_history_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `iso_pfc_matrix_history` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `rev_no` VARCHAR(20) NOT NULL DEFAULT '01',
                `size_val` VARCHAR(80) NOT NULL DEFAULT '',
                `grade_val` VARCHAR(80) NOT NULL DEFAULT '',
                `ops_json` LONGTEXT NOT NULL,
                `change_summary` VARCHAR(500) NOT NULL DEFAULT '',
                `saved_by` VARCHAR(120) NOT NULL DEFAULT '',
                `saved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_comp` (`company_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function qms_pfc_matrix()
    {
        $this->_ensure_pfc_history_table();
        $cid     = $this->Isomodel->cid();
        $hist_id = intval($this->input->get('version_id'));
        $history = $this->db->select('id, rev_no, size_val, grade_val, change_summary, saved_by, saved_at')
            ->where('company_id', $cid)->order_by('id', 'DESC')->limit(50)->get('iso_pfc_matrix_history')->result_array();

        $current = array();
        if ($hist_id > 0) {
            $current = $this->db->get_where('iso_pfc_matrix_history', array('id' => $hist_id, 'company_id' => $cid))->row_array() ?: array();
        }
        if (empty($current) && !empty($history)) {
            $current = $this->db->get_where('iso_pfc_matrix_history', array('id' => intval($history[0]['id']), 'company_id' => $cid))->row_array() ?: array();
        }

        $saved_ops = array();
        if (!empty($current['ops_json'])) {
            $dec = json_decode($current['ops_json'], true);
            if (is_array($dec)) $saved_ops = $dec;
        }

        $req_sz = trim((string)$this->input->get('size'));
        $req_gr = trim((string)$this->input->get('grade'));

        $data = array(
            'company'   => $this->Isomodel->get_company_info(),
            'doc'       => $this->Isomodel->get_doc_meta('MCI-QMS-PFC-02'),
            'size'      => $req_sz !== '' ? $req_sz : ($current['size_val'] ?? ''),
            'grade'     => $req_gr !== '' ? $req_gr : ($current['grade_val'] ?? ''),
            'rev_no'    => !empty($current['rev_no']) ? $current['rev_no'] : '',
            'saved_ops' => $saved_ops,
            'history'   => $history,
            'loaded_id' => intval($current['id'] ?? 0),
        );
        $this->load->view('iso/print_pfc_matrix', $data);
    }

    public function pfc_matrix_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_pfc_history_table();
        $cid      = $this->Isomodel->cid();
        $ops_raw  = (string)$this->input->post('ops_json');
        $ops_arr  = json_decode($ops_raw, true);
        if (!is_array($ops_arr) || empty($ops_arr)) {
            echo json_encode(array('status' => 'error', 'message' => 'PFC Matrix must contain at least one operation row.'));
            return;
        }
        $size_val  = trim((string)$this->input->post('size_val'));
        $grade_val = trim((string)$this->input->post('grade_val'));
        $note      = trim((string)$this->input->post('change_summary'));

        $prev = $this->db->where('company_id', $cid)->order_by('id', 'DESC')->limit(1)->get('iso_pfc_matrix_history')->row_array();
        $next_num = !empty($prev) ? (intval($prev['rev_no']) + 1) : 1;
        $rev_str  = str_pad((string)$next_num, 2, '0', STR_PAD_LEFT);

        if ($note === '') {
            $note = 'Updated PFC Matrix (' . count($ops_arr) . ' steps)';
        }

        $this->db->insert('iso_pfc_matrix_history', array(
            'company_id'     => $cid,
            'rev_no'         => $rev_str,
            'size_val'       => $size_val,
            'grade_val'      => $grade_val,
            'ops_json'       => json_encode($ops_arr, JSON_UNESCAPED_UNICODE),
            'change_summary' => substr($note, 0, 490),
            'saved_by'       => $this->actor(),
            'saved_at'       => date('Y-m-d H:i:s'),
        ));
        $new_id = intval($this->db->insert_id());

        if ($this->db->table_exists('iso_documents')) {
            $this->db->where('company_id', $cid)->where('doc_no', 'MCI-QMS-PFC-02')->update('iso_documents', array(
                'rev_no'         => $rev_str,
                'effective_date' => date('Y-m-d'),
            ));
        }

        echo json_encode(array(
            'status'  => 'success',
            'id'      => $new_id,
            'rev_no'  => $rev_str,
            'message' => 'PFC Matrix saved (Rev ' . $rev_str . ') & logged to history!',
        ));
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
        $machines = $this->_get_shopfloor_machines();
        $raw_mc   = $this->input->get('mc_id');
        $mc_param = ($raw_mc === null) ? '0' : trim((string)$raw_mc);

        $latest_plans_by_mc = array();
        if ($this->db->table_exists('production_plan')) {
            $prows = $this->db->query("
                SELECT P.*
                FROM production_plan P
                INNER JOIN (
                    SELECT mc_id, MAX(plan_id) AS max_pid
                    FROM production_plan
                    GROUP BY mc_id
                ) X ON X.max_pid = P.plan_id
            ")->result_array();
            foreach ($prows as $pr) {
                $latest_plans_by_mc[intval($pr['mc_id'])] = $pr;
            }
        }

        $pages = array();
        if (strcasecmp($mc_param, 'ALL') === 0) {
            foreach ($machines as $m) {
                $mid = intval($m['mc_id']);
                $pages[] = array(
                    'mc'   => $m,
                    'plan' => $latest_plans_by_mc[$mid] ?? array(),
                );
            }
        } elseif ($mc_param === '0' || $mc_param === '' || $mc_param === '__blank__') {
            $mc_param = '0';
            $pages[] = array('mc' => null, 'plan' => array());
        } else {
            $mid = intval($mc_param);
            $sel_mc = null;
            foreach ($machines as $m) { if (intval($m['mc_id']) === $mid) { $sel_mc = $m; break; } }
            $pages[] = array(
                'mc'   => $sel_mc,
                'plan' => $latest_plans_by_mc[$mid] ?? array(),
            );
        }

        $this->load->view('iso/print_machine_programme', array(
            'company'  => $this->Isomodel->get_company_info(),
            'doc'      => $this->Isomodel->get_doc_meta('MCI-PROD-MPS-02'),
            'machines' => $machines,
            'mc_param' => $mc_param,
            'pages'    => $pages,
        ));
    }

    private function _ensure_daily_machine_check_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `iso_daily_machine_checks` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `check_date` DATE NOT NULL,
                `shift` VARCHAR(5) NOT NULL DEFAULT 'A',
                `sheet_code` VARCHAR(30) NOT NULL,
                `item_idx` INT(11) NOT NULL DEFAULT 1,
                `mc_id` INT(11) NOT NULL DEFAULT 0,
                `mc_name` VARCHAR(100) NOT NULL DEFAULT '',
                `status_val` VARCHAR(12) NOT NULL DEFAULT 'OK',
                `checked_by` VARCHAR(100) NOT NULL DEFAULT '',
                `verified_by` VARCHAR(100) NOT NULL DEFAULT '',
                `remarks` VARCHAR(255) NOT NULL DEFAULT '',
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_dmc` (`company_id`, `check_date`, `shift`, `sheet_code`, `item_idx`, `mc_id`),
                KEY `idx_dmc_lookup` (`company_id`, `sheet_code`, `check_date`, `mc_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    private function _get_shopfloor_machines()
    {
        if (!$this->db->table_exists('machine_list')) return array();
        return $this->db->query("
            SELECT mc_id, name, machine_code, process_stage
            FROM machine_list
            WHERE COALESCE(status, '') != 'Delete'
              AND COALESCE(hide_status, 0) = 0
            ORDER BY
                CASE
                    WHEN LOWER(COALESCE(process_stage,'')) LIKE '%bobbin%' OR LOWER(name) LIKE '%spooling%' THEN 1
                    WHEN LOWER(COALESCE(process_stage,'')) LIKE '%strand%' THEN 2
                    WHEN LOWER(COALESCE(process_stage,'')) LIKE '%rope%' OR LOWER(COALESCE(process_stage,'')) LIKE '%clos%' THEN 3
                    WHEN LOWER(COALESCE(process_stage,'')) LIKE '%rewind%' OR LOWER(name) LIKE '%rewind%' THEN 4
                    WHEN LOWER(COALESCE(process_stage,'')) LIKE '%test%' OR LOWER(name) LIKE '%ttm%' THEN 5
                    ELSE 6
                END ASC,
                order_list ASC,
                mc_id ASC
        ")->result_array();
    }

    private function _default_checksheet_definitions()
    {
        return array(
            'mc_check' => array(
                'code'     => 'mc_check',
                'doc_no'   => 'MCI-PROD-MC-04',
                'title'    => '1. Machine Daily Check Sheet (मशीन दैनिक चेक शीट)',
                'subtitle' => 'Shift A & Shift B • Syncs directly to Iso/qms_machine_checksheet',
                'route'    => 'Iso/qms_machine_checksheet',
                'color'    => '#0284c7',
                'has_cat'  => false,
                'has_std'  => false,
                'items'    => array(
                    1 => array('tag' => 'Daily', 'work' => 'ट्यूब के अंदर की सफाई (हफ्ते में एक बार) व बाहर की सफाई रोज़ करना। (Inside tube weekly & outside daily cleaning.)'),
                    2 => array('tag' => 'Daily', 'work' => 'डाई की सेटिंग और डाई का वायर से एलाइनमेंट चेक करना। (Check die setting & wire alignment.)'),
                    3 => array('tag' => 'Daily', 'work' => 'हेड व ट्यूब पर अंदर लगे बुश चेक करना — बुश कटे नहीं होने चाहिए। (Check head & tube bushes for wear.)'),
                    4 => array('tag' => 'Daily', 'work' => 'बिजली के उपकरण जैसे सेंसर (रिंग/लूप सेंसर) और ऑटोमैटिक ब्रेक चेक करें। (Check sensors & auto brake.)'),
                    5 => array('tag' => 'Daily', 'work' => 'बेयरिंग एलाइनमेंट व उसकी स्थिति जांच लें। (Check bearing alignment & condition.)'),
                    6 => array('tag' => 'Daily', 'work' => 'क्लच प्लेट की जांच करना — बहुत ज्यादा टाइट या ढीली न हो। (Check clutch plate tension.)'),
                    7 => array('tag' => 'Daily', 'work' => 'मशीन की ट्यूब पर लगे बेयरिंग में ऑयल का लेवल चेक करना। (Check bearing oil level on tube.)'),
                ),
            ),
            'clit' => array(
                'code'     => 'clit',
                'doc_no'   => 'MCI-MNT-CLIT-01',
                'title'    => '2. CLIT Autonomous Maintenance Check Sheet (Cleaning • Lubrication • Inspection • Tightening)',
                'subtitle' => 'Daily & Weekly C-L-I-T • Syncs directly to Iso/qms_clit_sheet',
                'route'    => 'Iso/qms_clit_sheet',
                'color'    => '#d97706',
                'has_cat'  => true,
                'cat_hint' => 'C / L / I / T',
                'has_std'  => true,
                'items'    => array(
                    1  => array('cat' => 'C', 'tag' => 'Daily',  'std' => 'Clean, no dust / wire scrap',     'work' => 'Machine body, frame, bobbin cradle & floor cleaning (मशीन बॉडी व फर्श सफ़ाई)'),
                    2  => array('cat' => 'C', 'tag' => 'Daily',  'std' => 'Free of zinc dust / burr',        'work' => 'Die box, ceramic/carbide guides & wire path cleaning (डाई बॉक्स व गाइड सफ़ाई)'),
                    3  => array('cat' => 'C', 'tag' => 'Weekly', 'std' => 'Clean, unobstructed airflow',     'work' => 'Motor cooling fins, fan mesh & control panel exterior (मोटर फिन व पैनल सफ़ाई)'),
                    4  => array('cat' => 'C', 'tag' => 'Daily',  'std' => 'Clear visibility & smooth slide', 'work' => 'Safety guard glass, door tracks & sensor lens cleaning (सेफ़्टी गार्ड व सेंसर)'),
                    5  => array('cat' => 'L', 'tag' => 'Daily',  'std' => 'Within sight-glass mark',         'work' => 'Main gearbox oil level & oil condition check (गियरबॉक्स ऑयल लेवल जाँच)'),
                    6  => array('cat' => 'L', 'tag' => 'Weekly', 'std' => 'Proper grease, no dry run',       'work' => 'Cradle / rotor bearings & trunnion greasing (बियरिंग ग्रीसिंग)'),
                    7  => array('cat' => 'L', 'tag' => 'Daily',  'std' => 'Smooth movement, light oil film', 'work' => 'Take-up traverse screw, lead screw & guide rods oiling (ट्रैवर्स स्क्रू ऑयलिंग)'),
                    8  => array('cat' => 'L', 'tag' => 'Daily',  'std' => 'FRL oil > 50%, chain lubricated', 'work' => 'Chain / drive & pneumatic FRL lubricator oil level (चेन व FRL ऑयल लेवल)'),
                    9  => array('cat' => 'I', 'tag' => 'Daily',  'std' => 'Immediate stop on trigger',       'work' => 'Emergency stop button, safety door interlock & brake (इमरजेंसी स्टॉप व ब्रेक)'),
                    10 => array('cat' => 'I', 'tag' => 'Daily',  'std' => 'Normal sound & temp (< 65°C)',    'work' => 'Abnormal noise, vibration or bearing/motor heating (शोर, वाइब्रेशन व हीटिंग)'),
                    11 => array('cat' => 'I', 'tag' => 'Daily',  'std' => 'No groove cut / wire slip',       'work' => 'Wire tensioner, pay-off brake pads & pulley grooves (टेंशनर व पुली ग्रूव)'),
                    12 => array('cat' => 'I', 'tag' => 'Weekly', 'std' => 'No crack, leak or belt slip',     'work' => 'V-belts / timing belts tension, air pressure & oil leak (बेल्ट, एयर व लीकेज)'),
                    13 => array('cat' => 'T', 'tag' => 'Daily',  'std' => 'Fully locked, zero play',         'work' => 'Bobbin lock pins, pintles & spindle clamping nuts (बॉबिन लॉक पिन व नट)'),
                    14 => array('cat' => 'T', 'tag' => 'Daily',  'std' => 'Tight & properly aligned',        'work' => 'Die holder bolts, closing die clamp & capstan bolts (डाई होल्डर व कैपस्टन बोल्ट)'),
                    15 => array('cat' => 'T', 'tag' => 'Weekly', 'std' => 'No loose nut / bolt',             'work' => 'Motor foundation bolts, gearbox base & guard bolts (फाउंडेशन व गार्ड बोल्ट)'),
                    16 => array('cat' => 'T', 'tag' => 'Weekly', 'std' => 'Secure & intact',                 'work' => 'Electrical terminal box cover, earthing & cable glands (अर्थिंग व केबल ग्लैंड)'),
                ),
            ),
            'line_audit' => array(
                'code'     => 'line_audit',
                'doc_no'   => 'MCI-PROD-LAC-01',
                'title'    => '3. Daily Line Audit Check Sheet (दैनिक लाइन ऑडिट — SOP • 5S • PPE • Parameters)',
                'subtitle' => 'Process discipline & safety audit • Syncs directly to Iso/qms_daily_line_audit',
                'route'    => 'Iso/qms_daily_line_audit',
                'color'    => '#059669',
                'has_cat'  => false,
                'has_std'  => false,
                'items'    => array(
                    1  => array('tag' => 'Daily', 'work' => 'कार्य करने की विधि मशीन पर है? (Work instruction available at machine?)'),
                    2  => array('tag' => 'Daily', 'work' => 'ऑपरेटर कार्यविधि अनुसार कार्य करता है? (Operator follows work instruction?)'),
                    3  => array('tag' => 'Daily', 'work' => 'चेक शीट मशीन पर उपलब्ध है? (Check sheet available on machine?)'),
                    4  => array('tag' => 'Daily', 'work' => 'ऑपरेटर चेक शीट में दिए गए कार्य करता है? (Operator fills & follows check sheet?)'),
                    5  => array('tag' => 'Daily', 'work' => 'आवश्यकतानुसार बिन्स कार्य स्थल पर उपलब्ध हैं? (Required bins available at workstation?)'),
                    6  => array('tag' => 'Daily', 'work' => 'ऑपरेटर द्वारा बिन्स का इस्तेमाल किया जाता है? (Operator uses bins properly?)'),
                    7  => array('tag' => 'Daily', 'work' => 'ऑपरेटर द्वारा व्यक्तिगत सुरक्षा उपकरणों (PPE) का इस्तेमाल होता है? (Operator wears PPE?)'),
                    8  => array('tag' => 'Daily', 'work' => 'मशीनों पर जरूरत के अनुसार पैरामीटर सेट किया जाता है? (Machine parameters set as required?)'),
                    9  => array('tag' => 'Daily', 'work' => 'ऑपरेटर द्वारा मशीनों की सफाई की जाती है? (Operator keeps machine clean?)'),
                    10 => array('tag' => 'Daily', 'work' => 'ऑपरेटर द्वारा मशीनों पर लगी शीटों को फॉलो किया जाता है? (Operator follows displayed sheets?)'),
                ),
            ),
            'general_5s' => array(
                'code'     => 'general_5s',
                'doc_no'   => 'MCI-PROD-WR-02',
                'title'    => '4. Rewinding, Gauges, Tools & Shopfloor 5S / Safety Daily Check',
                'subtitle' => 'Rewinding M/C auto-syncs to Iso/print_rewinding_check • Covers Micrometer/TTM/Compressor/Fire Safety',
                'route'    => 'Iso/print_rewinding_check',
                'color'    => '#7c3aed',
                'has_cat'  => false,
                'has_std'  => true,
                'items'    => array(
                    1 => array('tag' => 'Daily', 'std' => 'Smooth pitch, uniform layer winding', 'work' => 'Traverse Mechanism & Spool Layer Winding Smoothness (ट्रैवर्स मैकेनिज्म व स्पूल लेयर वाइंडिंग जाँच)'),
                    2 => array('tag' => 'Daily', 'std' => 'No groove cut, proper wire killing',  'work' => 'Killing Plate / Preformer Rollers Alignment & Surface (किलिंग प्लेट व प्रीफ़ॉर्मर रोलर स्थिति)'),
                    3 => array('tag' => 'Daily', 'std' => 'Clean machine & segregated scrap bin','work' => 'Machine Bed Cleaning & 5S Scrap Wire Bin (मशीन की सफ़ाई व 5S स्क्रैप वायर बिन)'),
                    4 => array('tag' => 'Daily', 'std' => 'Proper grease, free smooth rotation', 'work' => 'Killing Roll & Guide Rollers Greasing / Rotation (किलिंग रोल व गाइड रोलर ग्रीसिंग)'),
                    5 => array('tag' => 'Daily', 'std' => 'Zero reset verified before run',      'work' => 'Digital Length Counter & Micrometer Zero-Error Check (डिजिटल लेंथ काउंटर व माइक्रोमीटर ज़ीरो जाँच)'),
                    6 => array('tag' => 'Daily', 'std' => 'Intact guard & instant brake stop',   'work' => 'Safety Guard, Tension Brake & Emergency Stop Switch (सेफ़्टी गार्ड, ब्रेक व इमरजेंसी स्टॉप जाँच)'),
                ),
            ),
            'tpm' => array(
                'code'        => 'tpm',
                'doc_no'      => 'MCI-MNT-TPM-02',
                'title'       => '5. 15-Day Total Productive Maintenance (TPM) Sheet (पंद्रह दिवसीय TPM जाँच)',
                'subtitle'    => '15-Day Frequency (1st & 15th of Month) • Syncs directly to Iso/qms_tpm_sheet',
                'route'       => 'Iso/qms_tpm_sheet',
                'color'       => '#be123c',
                'collapsible' => true,
                'has_cat'     => true,
                'cat_hint'    => 'Brake / Drive / Process / Lubric. / Gear',
                'has_std'     => true,
                'items'       => array(
                    1  => array('cat' => 'Brake',   'tag' => '15 Days', 'std' => 'Instant stop within safe limit', 'work' => 'Brake System — Brake Time Response (ब्रेक रुकने का समय)'),
                    2  => array('cat' => 'Brake',   'tag' => '15 Days', 'std' => 'Sensor triggers immediate stop', 'work' => 'Brake System — Wire Break Auto-Stop System (वायर टूटने पर ऑटो-ब्रेक)'),
                    3  => array('cat' => 'Brake',   'tag' => '15 Days', 'std' => 'Smooth actuation, zero air leak','work' => 'Brake System — Solenoid Valve Operation (सोलनॉइड वाल्व जाँच)'),
                    4  => array('cat' => 'Brake',   'tag' => '15 Days', 'std' => 'Liner thickness OK, no oil',     'work' => 'Brake System — Brake Shoe / Liner Wear (ब्रेक शू / लाइनर घिसावट)'),
                    5  => array('cat' => 'Drive',   'tag' => '15 Days', 'std' => 'No slip / burning smell',        'work' => 'Clutch Pad Friction & Gap Check (क्लच पैड स्थिति व गैप जाँच)'),
                    6  => array('cat' => 'Drive',   'tag' => '15 Days', 'std' => 'Proper tension, zero cracks',    'work' => 'V-Belts / Timing Belts Condition & Tension (बेल्ट स्थिति व टाइटनेस)'),
                    7  => array('cat' => 'Process', 'tag' => '15 Days', 'std' => 'Free rotation, no wire groove',  'work' => 'Killing Roll Bearings & Groove Check (किलिंग रोल बियरिंग व ग्रूव जाँच)'),
                    8  => array('cat' => 'Process', 'tag' => '15 Days', 'std' => 'Zero cut mark / wobble',         'work' => 'Bush & Pulley Groove Wear Check (बुश व पुली ग्रूव घिसावट जाँच)'),
                    9  => array('cat' => 'Lubric.', 'tag' => '15 Days', 'std' => 'All grease nipples serviced',    'work' => 'Ghula / Cradle Greasing & Lubrication (घुला / क्रेडल ग्रीसिंग)'),
                    10 => array('cat' => 'Gear',    'tag' => '15 Days', 'std' => 'Tight mesh & proper lubrication','work' => 'Lay Length Gear Setting & Backlash Check (गियर सेटिंग व बैकलैश जाँच)'),
                ),
            ),
        );
    }

    private function _ensure_checksheet_points_seeded($only_sheet = null)
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `iso_checksheet_points` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `sheet_code` VARCHAR(30) NOT NULL,
                `item_idx` INT(11) NOT NULL DEFAULT 1,
                `cat_tag` VARCHAR(30) NOT NULL DEFAULT '',
                `work_text` VARCHAR(500) NOT NULL,
                `std_method` VARCHAR(220) NOT NULL DEFAULT '',
                `freq_tag` VARCHAR(30) NOT NULL DEFAULT 'Daily',
                `photo_path` VARCHAR(255) NOT NULL DEFAULT '',
                `sort_order` INT(11) NOT NULL DEFAULT 10,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_icp` (`company_id`, `sheet_code`, `item_idx`),
                KEY `idx_icp_sheet` (`company_id`, `sheet_code`, `is_active`, `sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $cid  = $this->Isomodel->cid();
        $defs = $this->_default_checksheet_definitions();
        foreach ($defs as $scode => $sec) {
            if ($only_sheet !== null && $only_sheet !== $scode) continue;
            $cnt = intval($this->db->where('company_id', $cid)->where('sheet_code', $scode)->count_all_results('iso_checksheet_points'));
            if ($cnt === 0 && !empty($sec['items'])) {
                $batch = array();
                foreach ($sec['items'] as $idx => $it) {
                    $batch[] = array(
                        'company_id' => $cid,
                        'sheet_code' => $scode,
                        'item_idx'   => intval($idx),
                        'cat_tag'    => trim((string)($it['cat'] ?? '')),
                        'work_text'  => trim((string)($it['work'] ?? '')),
                        'std_method' => trim((string)($it['std'] ?? '')),
                        'freq_tag'   => trim((string)($it['tag'] ?? 'Daily')),
                        'photo_path' => '',
                        'sort_order' => intval($idx) * 10,
                        'is_active'  => 1,
                        'updated_by' => 'System Seed',
                    );
                }
                if (!empty($batch)) {
                    $this->db->insert_batch('iso_checksheet_points', $batch);
                }
            }
        }
    }

    private function _get_sheet_points($sheet_code, $only_active = true)
    {
        $this->_ensure_checksheet_points_seeded($sheet_code);
        $cid = $this->Isomodel->cid();
        $this->db->where('company_id', $cid)->where('sheet_code', $sheet_code);
        if ($only_active) {
            $this->db->where('is_active', 1);
        }
        $rows = $this->db->order_by('sort_order', 'ASC')->order_by('item_idx', 'ASC')->get('iso_checksheet_points')->result_array();
        foreach ($rows as &$r) {
            $p = trim((string)($r['photo_path'] ?? ''));
            $r['photo_url'] = ($p !== '') ? base_url(ltrim($p, '/')) : '';
            $r['cat']  = $r['cat_tag'];
            $r['work'] = $r['work_text'];
            $r['std']  = $r['std_method'];
            $r['tag']  = $r['freq_tag'];
        }
        unset($r);
        return $rows;
    }

    private function _get_daily_checksheet_definitions()
    {
        $this->_ensure_checksheet_points_seeded();
        $defs = $this->_default_checksheet_definitions();
        foreach ($defs as $scode => &$sec) {
            $pts = $this->_get_sheet_points($scode, true);
            $active_items = array();
            foreach ($pts as $pt) {
                $idx = intval($pt['item_idx']);
                $active_items[$idx] = array(
                    'id'         => intval($pt['id']),
                    'item_idx'   => $idx,
                    'cat'        => $pt['cat_tag'],
                    'tag'        => $pt['freq_tag'] ?: 'Daily',
                    'std'        => $pt['std_method'],
                    'work'       => $pt['work_text'],
                    'photo_path' => $pt['photo_path'],
                    'photo_url'  => $pt['photo_url'],
                );
            }
            $sec['items'] = $active_items;
        }
        unset($sec);
        return $defs;
    }

    public function checksheet_points_list()
    {
        header('Content-Type: application/json');
        $scode = trim((string)$this->input->get('sheet_code'));
        $defs  = $this->_default_checksheet_definitions();
        if (!isset($defs[$scode])) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid sheet code.'));
            return;
        }
        $pts = $this->_get_sheet_points($scode, false);
        echo json_encode(array(
            'status' => 'success',
            'meta'   => array(
                'code'     => $scode,
                'title'    => $defs[$scode]['title'],
                'doc_no'   => $defs[$scode]['doc_no'],
                'has_cat'  => !empty($defs[$scode]['has_cat']),
                'cat_hint' => $defs[$scode]['cat_hint'] ?? '',
                'has_std'  => !empty($defs[$scode]['has_std']),
            ),
            'points' => $pts,
        ));
    }

    public function checksheet_point_save()
    {
        header('Content-Type: application/json');
        $scode = trim((string)$this->input->post('sheet_code'));
        $defs  = $this->_default_checksheet_definitions();
        if (!isset($defs[$scode])) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid checksheet code.'));
            return;
        }
        $this->_ensure_checksheet_points_seeded($scode);
        $cid       = $this->Isomodel->cid();
        $id        = intval($this->input->post('id'));
        $work_text = trim((string)$this->input->post('work_text'));
        if ($work_text === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Check point work description is required.'));
            return;
        }

        $cat_tag    = trim((string)$this->input->post('cat_tag'));
        $std_method = trim((string)$this->input->post('std_method'));
        $freq_tag   = trim((string)$this->input->post('freq_tag')) ?: 'Daily';
        $sort_order = intval($this->input->post('sort_order'));
        $is_active  = ($this->input->post('is_active') !== null) ? (intval($this->input->post('is_active')) ? 1 : 0) : 1;
        $rem_photo  = intval($this->input->post('remove_photo')) === 1;

        $existing = null;
        if ($id > 0) {
            $existing = $this->db->get_where('iso_checksheet_points', array('id' => $id, 'company_id' => $cid, 'sheet_code' => $scode))->row_array();
            if (empty($existing)) {
                echo json_encode(array('status' => 'error', 'message' => 'Check point not found.'));
                return;
            }
        }

        $photo_path = $existing ? trim((string)$existing['photo_path']) : '';
        if ($rem_photo && $photo_path !== '') {
            $abs_old = FCPATH . ltrim(str_replace(array('..', '\\'), array('', '/'), $photo_path), '/');
            if (is_file($abs_old)) @unlink($abs_old);
            $photo_path = '';
        }

        // Save compressed photo (from client Canvas compressed Base64 JPEG or raw multipart fallback)
        $b64 = trim((string)$this->input->post('compressed_photo_b64'));
        $img_bytes = '';
        $ext = 'jpg';
        if ($b64 !== '' && preg_match('/^data:image\/(jpeg|jpg|png|webp);base64,(.+)$/i', $b64, $m)) {
            $ext = strtolower($m[1]) === 'png' ? 'png' : (strtolower($m[1]) === 'webp' ? 'webp' : 'jpg');
            $dec = base64_decode($m[2]);
            if ($dec !== false && strlen($dec) > 50 && strlen($dec) <= 3 * 1024 * 1024) {
                $img_bytes = $dec;
            }
        } elseif (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
            $mime = @mime_content_type($_FILES['photo']['tmp_name']);
            if (in_array($mime, array('image/jpeg', 'image/png', 'image/webp'), true)) {
                $img_bytes = (string)@file_get_contents($_FILES['photo']['tmp_name']);
                $ext = ($mime === 'image/png') ? 'png' : (($mime === 'image/webp') ? 'webp' : 'jpg');
            }
        }

        if ($img_bytes !== '') {
            // Optional extra server-side GD compression if GD is enabled on live host
            if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
                $im = @imagecreatefromstring($img_bytes);
                if ($im !== false) {
                    $w = imagesx($im);
                    $h = imagesy($im);
                    $max_d = 460;
                    if ($w > $max_d || $h > $max_d) {
                        $ratio = min($max_d / max(1, $w), $max_d / max(1, $h));
                        $nw = max(1, (int)round($w * $ratio));
                        $nh = max(1, (int)round($h * $ratio));
                        $dst = imagecreatetruecolor($nw, $nh);
                        $white = imagecolorallocate($dst, 255, 255, 255);
                        imagefilledrectangle($dst, 0, 0, $nw, $nh, $white);
                        imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
                        imagedestroy($im);
                        $im = $dst;
                    }
                    ob_start();
                    imagejpeg($im, null, 74);
                    $gd_bytes = ob_get_clean();
                    imagedestroy($im);
                    if ($gd_bytes !== false && strlen($gd_bytes) > 50) {
                        $img_bytes = $gd_bytes;
                        $ext = 'jpg';
                    }
                }
            }

            $rel_dir = 'uploads/iso_checkpoints';
            $abs_dir = FCPATH . $rel_dir;
            if (!is_dir($abs_dir)) @mkdir($abs_dir, 0775, true);

            if ($photo_path !== '') {
                $abs_old2 = FCPATH . ltrim(str_replace(array('..', '\\'), array('', '/'), $photo_path), '/');
                if (is_file($abs_old2)) @unlink($abs_old2);
            }

            $fname = 'cp_' . preg_replace('/[^a-z0-9_]/i', '', $scode) . '_' . date('YmdHis') . '_' . mt_rand(100, 999) . '.' . $ext;
            if (@file_put_contents($abs_dir . '/' . $fname, $img_bytes) !== false) {
                $photo_path = $rel_dir . '/' . $fname;
            }
        }

        if ($existing) {
            if ($sort_order <= 0) $sort_order = intval($existing['sort_order']);
            $this->db->where('id', $id)->update('iso_checksheet_points', array(
                'cat_tag'    => substr($cat_tag, 0, 28),
                'work_text'  => substr($work_text, 0, 495),
                'std_method' => substr($std_method, 0, 215),
                'freq_tag'   => substr($freq_tag, 0, 28),
                'photo_path' => $photo_path,
                'sort_order' => $sort_order,
                'is_active'  => $is_active,
                'updated_by' => $this->actor(),
            ));
        } else {
            $mx = $this->db->query("
                SELECT COALESCE(MAX(item_idx), 0) AS max_idx, COALESCE(MAX(sort_order), 0) AS max_ord
                FROM iso_checksheet_points
                WHERE company_id = ? AND sheet_code = ?
            ", array($cid, $scode))->row_array();
            $next_idx = intval($mx['max_idx'] ?? 0) + 1;
            if ($sort_order <= 0) $sort_order = intval($mx['max_ord'] ?? 0) + 10;

            $this->db->insert('iso_checksheet_points', array(
                'company_id' => $cid,
                'sheet_code' => $scode,
                'item_idx'   => $next_idx,
                'cat_tag'    => substr($cat_tag, 0, 28),
                'work_text'  => substr($work_text, 0, 495),
                'std_method' => substr($std_method, 0, 215),
                'freq_tag'   => substr($freq_tag, 0, 28),
                'photo_path' => $photo_path,
                'sort_order' => $sort_order,
                'is_active'  => $is_active,
                'updated_by' => $this->actor(),
            ));
            $id = intval($this->db->insert_id());
        }

        echo json_encode(array(
            'status'  => 'success',
            'id'      => $id,
            'points'  => $this->_get_sheet_points($scode, false),
            'message' => 'Check point saved successfully!',
        ));
    }

    public function checksheet_point_toggle()
    {
        header('Content-Type: application/json');
        $scode = trim((string)$this->input->post('sheet_code'));
        $id    = intval($this->input->post('id'));
        $act   = intval($this->input->post('is_active')) ? 1 : 0;
        $cid   = $this->Isomodel->cid();
        if ($id <= 0 || $scode === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid point ID.'));
            return;
        }
        $this->db->where('id', $id)->where('company_id', $cid)->where('sheet_code', $scode)
                 ->update('iso_checksheet_points', array('is_active' => $act, 'updated_by' => $this->actor()));
        echo json_encode(array(
            'status' => 'success',
            'points' => $this->_get_sheet_points($scode, false),
        ));
    }

    private function _short_initial($name)
    {
        $n = trim(preg_replace('/\([^)]*\)/', '', (string)$name));
        if ($n === '') return '';
        $parts = preg_split('/\s+/', $n);
        if (count($parts) >= 2) {
            return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
        }
        return ucfirst(substr($parts[0], 0, 3));
    }

    private function _build_monthly_sheet_pages($sheet_code, $month, &$mc_name, $machines, $raw_mc_get, $by_shift = false)
    {
        $this->_ensure_daily_machine_check_table();
        $cid = $this->Isomodel->cid();
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');

        // Default when opened directly without ?mc_name=
        if ($raw_mc_get === null && $mc_name === '') {
            $cnt_saved = intval($this->db->query("
                SELECT COUNT(DISTINCT mc_name) AS c FROM iso_daily_machine_checks
                WHERE company_id = ? AND sheet_code = ? AND check_date LIKE ?
            ", array($cid, $sheet_code, $month . '-%'))->row_array()['c'] ?? 0);
            if ($cnt_saved > 1) {
                $mc_name = 'ALL';
            } elseif ($cnt_saved === 1) {
                $first = $this->db->query("
                    SELECT mc_name FROM iso_daily_machine_checks
                    WHERE company_id = ? AND sheet_code = ? AND check_date LIKE ?
                    ORDER BY mc_id ASC LIMIT 1
                ", array($cid, $sheet_code, $month . '-%'))->row_array();
                $mc_name = !empty($first['mc_name']) ? $first['mc_name'] : '__blank__';
            } else {
                $mc_name = '__blank__';
            }
        } elseif ($mc_name === '') {
            $mc_name = '__blank__';
        }

        $empty_bucket = array(
            'marks'       => array(),
            'op_init'     => array(),
            'sup_init'    => array(),
            'remarks_arr' => array(),
        );

        if ($mc_name === '__blank__') {
            return array(
                array('mc_name' => '', 'process_stage' => '', 'data' => $empty_bucket),
            );
        }

        $params = array($cid, $sheet_code, $month . '-%');
        $mc_sql = '';
        if (strcasecmp($mc_name, 'ALL') !== 0) {
            $mc_sql = ' AND mc_name = ? ';
            $params[] = $mc_name;
        }

        $rows = $this->db->query("
            SELECT DAY(check_date) AS d, check_date, shift, item_idx, mc_name, status_val, checked_by, verified_by, remarks
            FROM iso_daily_machine_checks
            WHERE company_id = ? AND sheet_code = ? AND check_date LIKE ? {$mc_sql}
            ORDER BY mc_id ASC, check_date ASC, shift ASC
        ", $params)->result_array();

        $by_mc = array();
        $rem_by_mc = array();
        foreach ($rows as $r) {
            $mn  = trim((string)$r['mc_name']);
            if (!isset($by_mc[$mn])) {
                $by_mc[$mn] = $empty_bucket;
                $rem_by_mc[$mn] = array();
            }
            $d   = intval($r['d']);
            $sh  = strtoupper(trim((string)$r['shift'])) === 'B' ? 'B' : 'A';
            $idx = intval($r['item_idx']);
            $st  = strtoupper(trim((string)$r['status_val']));
            $key = $by_shift ? ($idx . '|' . $sh . '|' . $d) : ($idx . '|' . $d);

            if (!isset($by_mc[$mn]['marks'][$key])) {
                $by_mc[$mn]['marks'][$key] = $st;
            } else {
                $cur = $by_mc[$mn]['marks'][$key];
                if ($st === 'NG' || ($st === 'OK' && $cur === 'OFF')) {
                    $by_mc[$mn]['marks'][$key] = $st;
                }
            }

            $ikey = $by_shift ? ($sh . '|' . $d) : (string)$d;
            if (!empty($r['checked_by']) && empty($by_mc[$mn]['op_init'][$ikey])) {
                $by_mc[$mn]['op_init'][$ikey] = $this->_short_initial($r['checked_by']);
            }
            if (!empty($r['verified_by']) && empty($by_mc[$mn]['sup_init'][$ikey])) {
                $by_mc[$mn]['sup_init'][$ikey] = $this->_short_initial($r['verified_by']);
            }
            $rm = trim((string)$r['remarks']);
            if ($rm !== '') {
                $rem_by_mc[$mn][$r['check_date'] . ' (' . $sh . ')'] = date('d/m', strtotime($r['check_date'])) . ' [' . $sh . ']: ' . $rm;
            }
        }
        foreach ($rem_by_mc as $mn => $rmap) {
            $by_mc[$mn]['remarks_arr'] = array_values($rmap);
        }

        $pages = array();
        if (strcasecmp($mc_name, 'ALL') === 0) {
            foreach ($machines as $m) {
                $mn = trim((string)$m['name']);
                $pages[] = array(
                    'mc_name'       => $mn,
                    'process_stage' => trim((string)($m['process_stage'] ?? '')),
                    'data'          => $by_mc[$mn] ?? $empty_bucket,
                );
            }
            if (empty($pages)) {
                $pages[] = array('mc_name' => '', 'process_stage' => '', 'data' => $empty_bucket);
            }
        } else {
            $st_found = '';
            foreach ($machines as $m) {
                if (strcasecmp(trim((string)$m['name']), $mc_name) === 0) {
                    $st_found = trim((string)($m['process_stage'] ?? ''));
                    break;
                }
            }
            $pages[] = array(
                'mc_name'       => $mc_name,
                'process_stage' => $st_found,
                'data'          => $by_mc[$mc_name] ?? $empty_bucket,
            );
        }
        return $pages;
    }

    public function daily_shopfloor_entry()
    {
        $this->_ensure_daily_machine_check_table();
        $cid        = $this->Isomodel->cid();
        $check_date = trim((string)$this->input->get('date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_date)) $check_date = date('Y-m-d');
        $shift = strtoupper(trim((string)$this->input->get('shift')));
        if (!in_array($shift, array('A', 'B'), true)) $shift = 'A';

        $machines = $this->_get_shopfloor_machines();
        $sheets   = $this->_get_daily_checksheet_definitions();

        // Active employees for Checked By & Supervisor Verified By (clean names without emp_code)
        $employees = array();
        if ($this->db->table_exists('employee')) {
            $erows = $this->db->query("
                SELECT id, TRIM(CONCAT(COALESCE(first_name,''), ' ', COALESCE(last_name,''))) AS full_name
                FROM employee
                WHERE COALESCE(status, 'Active') = 'Active'
                ORDER BY first_name ASC, last_name ASC
            ")->result_array();
            foreach ($erows as $er) {
                if ($er['full_name'] !== '') $employees[] = $er['full_name'];
            }
        }
        $default_actor = trim(preg_replace('/\([^)]*\)/', '', $this->actor()));
        $login_emp_id  = intval($this->session->userdata('login_emp_id'));
        if ($login_emp_id > 0 && $this->db->table_exists('employee')) {
            $me = $this->db->select('first_name, last_name')->get_where('employee', array('id' => $login_emp_id))->row_array();
            if (!empty($me)) {
                $mn = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));
                if ($mn !== '') $default_actor = $mn;
            }
        }

        // Load existing saved checks for (company_id, check_date, shift)
        $saved_rows = $this->db->get_where('iso_daily_machine_checks', array(
            'company_id' => $cid,
            'check_date' => $check_date,
            'shift'      => $shift,
        ))->result_array();

        $cell_map    = array();
        $checked_by  = $default_actor;
        $verified_by = $default_actor;
        $remarks     = '';
        $last_saved  = '';

        foreach ($saved_rows as $sr) {
            $k = $sr['sheet_code'] . '|' . intval($sr['item_idx']) . '|' . intval($sr['mc_id']);
            $cell_map[$k] = strtoupper(trim((string)$sr['status_val']));
            if (!empty($sr['checked_by']))  $checked_by  = $sr['checked_by'];
            if (!empty($sr['verified_by'])) $verified_by = $sr['verified_by'];
            if (!empty($sr['remarks']))     $remarks     = $sr['remarks'];
            if (!empty($sr['updated_at']) && $sr['updated_at'] > $last_saved) $last_saved = $sr['updated_at'];
        }

        // Also check whether Shift A & Shift B have entries on this date (for quick status pill)
        $shift_counts = array('A' => 0, 'B' => 0);
        $sc_rows = $this->db->query("
            SELECT shift, COUNT(*) AS cnt
            FROM iso_daily_machine_checks
            WHERE company_id = ? AND check_date = ?
            GROUP BY shift
        ", array($cid, $check_date))->result_array();
        foreach ($sc_rows as $scr) {
            $sh_k = strtoupper(trim((string)$scr['shift']));
            if (isset($shift_counts[$sh_k])) $shift_counts[$sh_k] = intval($scr['cnt']);
        }

        $this->load->view('iso/daily_shopfloor_entry', array(
            'company'       => $this->Isomodel->get_company_info(),
            'check_date'    => $check_date,
            'shift'         => $shift,
            'machines'      => $machines,
            'sheets'        => $sheets,
            'employees'     => $employees,
            'default_actor' => $default_actor,
            'checked_by'    => $checked_by,
            'verified_by'   => $verified_by,
            'remarks'       => $remarks,
            'cell_map'      => $cell_map,
            'saved_count'   => count($saved_rows),
            'last_saved'    => $last_saved,
            'shift_counts'  => $shift_counts,
        ));
    }

    public function daily_shopfloor_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_daily_machine_check_table();
        $cid        = $this->Isomodel->cid();
        $check_date = trim((string)$this->input->post('check_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $check_date)) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid check date.'));
            return;
        }
        $shift = strtoupper(trim((string)$this->input->post('shift')));
        if (!in_array($shift, array('A', 'B'), true)) $shift = 'A';

        $checked_by  = trim(preg_replace('/\([^)]*\)/', '', (string)$this->input->post('checked_by'))) ?: $this->actor();
        $verified_by = trim(preg_replace('/\([^)]*\)/', '', (string)$this->input->post('verified_by'))) ?: $checked_by;
        $remarks     = trim((string)$this->input->post('remarks'));
        $cells       = json_decode((string)$this->input->post('cells_json'), true);

        if (!is_array($cells)) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid checksheet payload.'));
            return;
        }

        $machines = $this->_get_shopfloor_machines();
        $mc_map   = array();
        $rw_mc_id = 0;
        foreach ($machines as $m) {
            $mid = intval($m['mc_id']);
            $mc_map[$mid] = trim((string)$m['name']);
            if ($rw_mc_id === 0 && stripos($m['name'], 'rewind') !== false) {
                $rw_mc_id = $mid;
            }
        }

        $this->db->trans_start();
        // Replace current date + shift cells cleanly so cleared cells are removed too
        $this->db->where('company_id', $cid)->where('check_date', $check_date)->where('shift', $shift)->delete('iso_daily_machine_checks');

        $batch = array();
        $rw_vals = array();
        $ok_cnt = 0; $ng_cnt = 0; $off_cnt = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($cells as $k => $st_raw) {
            $st = strtoupper(trim((string)$st_raw));
            if (!in_array($st, array('OK', 'NG', 'OFF'), true)) continue;
            $parts = explode('|', (string)$k);
            if (count($parts) !== 3) continue;
            $scode = trim($parts[0]);
            $iidx  = intval($parts[1]);
            $mid   = intval($parts[2]);
            if ($scode === '' || $iidx <= 0 || !isset($mc_map[$mid])) continue;

            if ($st === 'OK') $ok_cnt++;
            elseif ($st === 'NG') $ng_cnt++;
            else $off_cnt++;

            $batch[] = array(
                'company_id'  => $cid,
                'check_date'  => $check_date,
                'shift'       => $shift,
                'sheet_code'  => $scode,
                'item_idx'    => $iidx,
                'mc_id'       => $mid,
                'mc_name'     => $mc_map[$mid],
                'status_val'  => $st,
                'checked_by'  => $checked_by,
                'verified_by' => $verified_by,
                'remarks'     => $remarks,
                'updated_at'  => $now,
            );

            if ($scode === 'general_5s' && $mid === $rw_mc_id && $iidx >= 1 && $iidx <= 4) {
                $rw_vals[$iidx] = ($st === 'NG') ? 'Not OK' : 'OK';
            }
        }

        if (!empty($batch)) {
            $this->db->insert_batch('iso_daily_machine_checks', $batch);
        }

        // Auto-sync Rewinding Machine checks into iso_rewinding_checksheet (MCI-PROD-WR-02)
        $this->Isomodel->ensure_tables();
        if (!empty($rw_vals) && $this->db->table_exists('iso_rewinding_checksheet')) {
            $rw_payload = array(
                'company_id'    => $cid,
                'check_date'    => $check_date,
                'check_time'    => ($shift === 'B') ? '20:00' : '09:30',
                'traverse_ok'   => $rw_vals[1] ?? 'OK',
                'killing_plate' => $rw_vals[2] ?? 'OK',
                'mc_cleaning'   => ($rw_vals[3] ?? 'OK') === 'Not OK' ? 'Pending' : 'OK',
                'roll_greasing' => ($rw_vals[4] ?? 'OK') === 'Not OK' ? 'Pending' : 'OK',
                'checked_by'    => $checked_by,
                'remarks'       => trim(($remarks !== '' ? $remarks . ' ' : '') . '[Shift ' . $shift . ']'),
                'created_by'    => $this->actor(),
            );
            $ex_rw = $this->db->get_where('iso_rewinding_checksheet', array(
                'company_id' => $cid,
                'check_date' => $check_date,
                'check_time' => $rw_payload['check_time'],
            ))->row_array();
            if (!empty($ex_rw)) {
                $this->db->where('id', intval($ex_rw['id']))->update('iso_rewinding_checksheet', $rw_payload);
            } else {
                $this->db->insert('iso_rewinding_checksheet', $rw_payload);
            }
        }

        // Auto-complete today's DWM Daily Checksheet task(s) when at least 1 check is saved!
        if (!empty($batch) && $this->db->table_exists('erp_dwm_tasks') && $this->db->table_exists('erp_dwm_logs')) {
            $dwm_tasks = $this->db->query("
                SELECT id FROM erp_dwm_tasks
                WHERE company_id = ? AND is_active = 1 AND frequency = 'Daily'
                  AND route IN ('Iso/daily_shopfloor_entry', 'Iso/qms_clit_sheet', 'Iso/qms_machine_checksheet', 'Iso/qms_daily_line_audit')
            ", array($cid))->result_array();
            foreach ($dwm_tasks as $dt) {
                $this->db->query("
                    INSERT INTO erp_dwm_logs (company_id, task_id, period_key, scheduled_date, completed_at, completed_by)
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE completed_at = COALESCE(completed_at, VALUES(completed_at)), completed_by = VALUES(completed_by)
                ", array($cid, intval($dt['id']), $check_date, $check_date, $now, $checked_by));
            }
        }

        $this->db->trans_complete();

        echo json_encode(array(
            'status'      => 'success',
            'saved_cells' => count($batch),
            'ok_cnt'      => $ok_cnt,
            'ng_cnt'      => $ng_cnt,
            'off_cnt'     => $off_cnt,
            'saved_at'    => date('d-m-Y h:i A', strtotime($now)),
            'message'     => "Saved {$check_date} (Shift {$shift}): {$ok_cnt} OK, {$ng_cnt} NG, {$off_cnt} OFF — Synced to CLIT, Machine Checksheet, Line Audit, Rewinding & DWM!",
        ));
    }

    public function qms_daily_line_audit()
    {
        $machines = $this->_get_shopfloor_machines();
        $month    = trim((string)$this->input->get('month')) ?: date('Y-m');
        $raw_get  = $this->input->get('mc_name');
        $mc_name  = trim((string)$raw_get);
        $pages    = $this->_build_monthly_sheet_pages('line_audit', $month, $mc_name, $machines, $raw_get, false);
        $this->load->view('iso/print_daily_line_audit', array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-PROD-LAC-01'),
            'machines'      => $machines,
            'month'         => $month,
            'mc_name'       => $mc_name,
            'sheet_pages'   => $pages,
            'sheet_code'    => 'line_audit',
            'active_points' => $this->_get_sheet_points('line_audit', true),
        ));
    }

    public function qms_machine_labels()
    {
        $machines = $this->_get_shopfloor_machines();
        $raw_mc   = $this->input->get('mc_name');
        $mc_name  = ($raw_mc === null || trim((string)$raw_mc) === '') ? 'ALL' : trim((string)$raw_mc);
        $this->load->view('iso/print_machine_labels', array(
            'company'  => $this->Isomodel->get_company_info(),
            'machines' => $machines,
            'mc_name'  => $mc_name,
        ));
    }

    public function qms_machine_checksheet()
    {
        $machines = $this->_get_shopfloor_machines();
        $month    = trim((string)$this->input->get('month')) ?: date('Y-m');
        $raw_get  = $this->input->get('mc_name');
        $mc_name  = trim((string)$raw_get);
        $pages    = $this->_build_monthly_sheet_pages('mc_check', $month, $mc_name, $machines, $raw_get, true);
        $this->load->view('iso/print_machine_checksheet', array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-PROD-MC-04'),
            'machines'      => $machines,
            'month'         => $month,
            'mc_name'       => $mc_name,
            'sheet_pages'   => $pages,
            'sheet_code'    => 'mc_check',
            'active_points' => $this->_get_sheet_points('mc_check', true),
        ));
    }

    public function qms_clit_sheet()
    {
        $machines = $this->_get_shopfloor_machines();
        $month    = trim((string)$this->input->get('month')) ?: date('Y-m');
        $raw_get  = $this->input->get('mc_name');
        $mc_name  = trim((string)$raw_get);
        $pages    = $this->_build_monthly_sheet_pages('clit', $month, $mc_name, $machines, $raw_get, false);
        $this->load->view('iso/print_clit_sheet', array(
            'company'       => $this->Isomodel->get_company_info(),
            'doc'           => $this->Isomodel->get_doc_meta('MCI-MNT-CLIT-01'),
            'machines'      => $machines,
            'month'         => $month,
            'mc_name'       => $mc_name,
            'sheet_pages'   => $pages,
            'sheet_code'    => 'clit',
            'active_points' => $this->_get_sheet_points('clit', true),
        ));
    }

    public function save_page_zoom()
    {
        header('Content-Type: application/json');
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `erp_user_page_zoom` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `emp_id` INT(11) NOT NULL DEFAULT 0,
                `page_key` VARCHAR(160) NOT NULL,
                `zoom_pct` INT(11) NOT NULL DEFAULT 100,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_upz` (`company_id`, `emp_id`, `page_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $cid      = intval($this->session->userdata('company_id')) ?: 1;
        $emp_id   = intval($this->session->userdata('login_emp_id')) ?: 0;
        $page_key = strtolower(trim((string)$this->input->post('page_key')));
        $zoom_pct = max(50, min(200, intval($this->input->post('zoom_pct') ?: 100)));
        if ($page_key === '') {
            echo json_encode(array('status' => 'error', 'message' => 'Missing page key.'));
            return;
        }
        $this->db->query("
            INSERT INTO erp_user_page_zoom (company_id, emp_id, page_key, zoom_pct)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE zoom_pct = VALUES(zoom_pct), updated_at = NOW()
        ", array($cid, $emp_id, substr($page_key, 0, 155), $zoom_pct));
        echo json_encode(array('status' => 'success', 'zoom_pct' => $zoom_pct));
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

    private function _ensure_org_chart_table()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `iso_org_chart_history` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `company_id` INT(11) NOT NULL DEFAULT 1,
                `rev_no` VARCHAR(20) NOT NULL DEFAULT '01',
                `chart_json` LONGTEXT NOT NULL,
                `change_summary` VARCHAR(500) NOT NULL DEFAULT '',
                `saved_by` VARCHAR(120) NOT NULL DEFAULT '',
                `saved_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_comp` (`company_id`, `id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function qms_org_chart()
    {
        $this->_ensure_org_chart_table();
        $cid     = $this->Isomodel->cid();
        $ver_id  = intval($this->input->get('version_id'));
        $history = $this->db->select('id, rev_no, change_summary, saved_by, saved_at')
            ->where('company_id', $cid)->order_by('id', 'DESC')->limit(50)->get('iso_org_chart_history')->result_array();

        $current = array();
        if ($ver_id > 0) {
            $current = $this->db->get_where('iso_org_chart_history', array('id' => $ver_id, 'company_id' => $cid))->row_array() ?: array();
        }
        if (empty($current) && !empty($history)) {
            $current = $this->db->get_where('iso_org_chart_history', array('id' => intval($history[0]['id']), 'company_id' => $cid))->row_array() ?: array();
        }

        $saved_chart = array();
        if (!empty($current['chart_json'])) {
            $dec = json_decode($current['chart_json'], true);
            if (is_array($dec)) $saved_chart = $dec;
        }

        $emps = array();
        if ($this->db->table_exists('employee')) {
            $emps = $this->db->query("
                SELECT TRIM(CONCAT(COALESCE(E.first_name,''),' ',COALESCE(E.last_name,''))) AS full_name,
                       COALESCE(NULLIF(E.join_desig,''), NULLIF(E.role_in_department,''), NULLIF(E.company_role,''), 'Staff') AS role,
                       COALESCE(D.name, '') AS dept
                FROM employee E
                LEFT JOIN department D ON D.department_id = E.department_id
                WHERE COALESCE(E.status,'Active')='Active'
                ORDER BY E.id ASC LIMIT 40
            ")->result_array();
        }
        $this->load->view('iso/print_org_chart', array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-QMS-ORG-01'),
            'employees'   => $emps,
            'saved_chart' => $saved_chart,
            'rev_no'      => !empty($current['rev_no']) ? $current['rev_no'] : '',
            'history'     => $history,
            'loaded_id'   => intval($current['id'] ?? 0),
        ));
    }

    public function org_chart_save()
    {
        header('Content-Type: application/json');
        $this->_ensure_org_chart_table();
        $cid       = $this->Isomodel->cid();
        $chart_raw = (string)$this->input->post('chart_json');
        $chart_arr = json_decode($chart_raw, true);
        if (!is_array($chart_arr) || empty($chart_arr['branches'])) {
            echo json_encode(array('status' => 'error', 'message' => 'Invalid Organization Chart structure.'));
            return;
        }
        $note = trim((string)$this->input->post('change_summary'));
        $prev = $this->db->where('company_id', $cid)->order_by('id', 'DESC')->limit(1)->get('iso_org_chart_history')->row_array();
        $next_num = !empty($prev) ? (intval($prev['rev_no']) + 1) : 1;
        $rev_str  = str_pad((string)$next_num, 2, '0', STR_PAD_LEFT);

        if ($note === '') {
            $p_cnt = 0;
            foreach ($chart_arr['branches'] as $br) $p_cnt += count($br['people'] ?? array());
            $note = 'Updated Org Chart (' . count($chart_arr['branches']) . ' Depts, ' . $p_cnt . ' Roles)';
        }

        $this->db->insert('iso_org_chart_history', array(
            'company_id'     => $cid,
            'rev_no'         => $rev_str,
            'chart_json'      => json_encode($chart_arr, JSON_UNESCAPED_UNICODE),
            'change_summary' => substr($note, 0, 490),
            'saved_by'       => $this->actor(),
            'saved_at'       => date('Y-m-d H:i:s'),
        ));
        $new_id = intval($this->db->insert_id());

        if ($this->db->table_exists('iso_documents')) {
            $this->db->where('company_id', $cid)->where('doc_no', 'MCI-QMS-ORG-01')->update('iso_documents', array(
                'rev_no'         => $rev_str,
                'effective_date' => date('Y-m-d'),
            ));
        }

        echo json_encode(array(
            'status'  => 'success',
            'id'      => $new_id,
            'rev_no'  => $rev_str,
            'message' => 'Organization Chart saved (Rev ' . $rev_str . ') & logged to history!',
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
