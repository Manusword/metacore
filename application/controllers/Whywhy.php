<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Whywhy extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('ok' => false, 'message' => 'Not logged in'));
                exit;
            }
            redirect('Welcome');
        }
    }

    private function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    private function ensure_table()
    {
        if (!$this->db->table_exists('erp_why_why')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_why_why` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `source_type` VARCHAR(30) NOT NULL DEFAULT 'general',
                    `source_id` INT(11) NOT NULL DEFAULT 0,
                    `problem_title` VARCHAR(255) NOT NULL DEFAULT '',
                    `entry_date` DATE NULL,
                    `dept` VARCHAR(60) NOT NULL DEFAULT 'Quality',
                    `mc_or_item` VARCHAR(180) NOT NULL DEFAULT '',
                    `why1` TEXT NULL,
                    `why2` TEXT NULL,
                    `why3` TEXT NULL,
                    `why4` TEXT NULL,
                    `why5` TEXT NULL,
                    `root_cause` TEXT NULL,
                    `countermeasure` TEXT NULL,
                    `responsibility` VARCHAR(100) NOT NULL DEFAULT '',
                    `target_date` DATE NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Open',
                    `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_ww` (`company_id`, `source_type`, `source_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function get()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $this->ensure_table();
        $cid = $this->cid();
        $st  = strtolower(trim((string)$this->input->get('source_type'))) ?: 'general';
        $sid = intval($this->input->get('source_id'));

        $row = $this->db->get_where('erp_why_why', array(
            'company_id'  => $cid,
            'source_type' => $st,
            'source_id'   => $sid,
        ))->row_array();

        if (empty($row)) {
            $row = array(
                'source_type'    => $st,
                'source_id'      => $sid,
                'problem_title'  => trim((string)$this->input->get('title')),
                'entry_date'     => date('Y-m-d'),
                'dept'           => ($st === 'breakdown' ? 'Maintenance' : 'Quality'),
                'mc_or_item'     => trim((string)$this->input->get('mc')),
                'why1'           => '',
                'why2'           => '',
                'why3'           => '',
                'why4'           => '',
                'why5'           => '',
                'root_cause'     => '',
                'countermeasure' => '',
                'responsibility' => trim((string)($this->session->userdata('login_username') ?: '')),
                'target_date'    => '',
                'status'         => 'Open',
            );
            // Prefill existing root cause / corrective action from parent record if present
            if ($st === 'capa' && $sid > 0 && $this->db->table_exists('erp_capa')) {
                $p = $this->db->get_where('erp_capa', array('id' => $sid))->row_array();
                if (!empty($p)) {
                    $row['problem_title']  = $row['problem_title'] ?: ($p['defect_desc'] ?? '');
                    $row['root_cause']     = $p['d4_root_cause'] ?? '';
                    $row['countermeasure'] = $p['d5_corrective_action'] ?? '';
                }
            } elseif ($st === 'redbin' && $sid > 0 && $this->db->table_exists('erp_red_bin_logs')) {
                $p = $this->db->get_where('erp_red_bin_logs', array('id' => $sid))->row_array();
                if (!empty($p)) {
                    $row['problem_title']  = $row['problem_title'] ?: trim(($p['defect_category'] ?? '') . ' - ' . ($p['product_name'] ?? ''));
                    $row['mc_or_item']     = $row['mc_or_item'] ?: ($p['mc_name'] ?? '');
                    $row['root_cause']     = $p['root_cause'] ?? '';
                    $row['countermeasure'] = $p['corrective_action'] ?? '';
                }
            } elseif ($st === 'breakdown' && $sid > 0 && $this->db->table_exists('maint_problem')) {
                $p = $this->db->get_where('maint_problem', array('maint_problem_id' => $sid))->row_array();
                if (!empty($p)) {
                    $row['problem_title']  = $row['problem_title'] ?: ($p['problem'] ?? '');
                    $row['root_cause']     = $p['root_cause'] ?? '';
                    $row['countermeasure'] = $p['action_taken'] ?? '';
                }
            }
        }

        echo json_encode(array('ok' => true, 'data' => $row));
    }

    public function save()
    {
        header('Content-Type: application/json');
        $this->ensure_table();
        $cid = $this->cid();
        $st  = strtolower(trim((string)$this->input->post('source_type'))) ?: 'general';
        $sid = intval($this->input->post('source_id'));
        $prob = trim((string)$this->input->post('problem_title'));
        if ($prob === '') {
            echo json_encode(array('ok' => false, 'message' => 'Problem Statement is required.'));
            return;
        }

        $w1 = trim((string)$this->input->post('why1'));
        $w2 = trim((string)$this->input->post('why2'));
        $w3 = trim((string)$this->input->post('why3'));
        $w4 = trim((string)$this->input->post('why4'));
        $w5 = trim((string)$this->input->post('why5'));
        $rc = trim((string)$this->input->post('root_cause'));
        $cm = trim((string)$this->input->post('countermeasure'));
        $resp = trim((string)$this->input->post('responsibility'));
        $td = trim((string)$this->input->post('target_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $td)) $td = null;
        $status = (strcasecmp(trim((string)$this->input->post('status')), 'Closed') === 0) ? 'Closed' : 'Open';
        $user = trim((string)($this->session->userdata('login_username') ?: 'Owner'));

        // Auto-derive root cause from last non-empty Why if blank
        if ($rc === '') {
            foreach (array($w5, $w4, $w3, $w2, $w1) as $w) {
                if ($w !== '') { $rc = $w; break; }
            }
        }

        $dt = trim((string)$this->input->post('entry_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) $dt = date('Y-m-d');
        $dept = trim((string)$this->input->post('dept')) ?: ($st === 'breakdown' ? 'Maintenance' : 'Quality');
        $mci  = trim((string)$this->input->post('mc_or_item'));

        $this->db->query("
            INSERT INTO erp_why_why
                (company_id, source_type, source_id, problem_title, entry_date, dept, mc_or_item,
                 why1, why2, why3, why4, why5, root_cause, countermeasure, responsibility, target_date, status, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                problem_title = VALUES(problem_title), entry_date = VALUES(entry_date),
                dept = VALUES(dept), mc_or_item = VALUES(mc_or_item),
                why1 = VALUES(why1), why2 = VALUES(why2), why3 = VALUES(why3),
                why4 = VALUES(why4), why5 = VALUES(why5),
                root_cause = VALUES(root_cause), countermeasure = VALUES(countermeasure),
                responsibility = VALUES(responsibility), target_date = VALUES(target_date),
                status = VALUES(status), updated_by = VALUES(updated_by), updated_at = NOW()
        ", array($cid, $st, $sid, $prob, $dt, $dept, $mci, $w1, $w2, $w3, $w4, $w5, $rc, $cm, $resp, $td, $status, $user));

        // Sync Root Cause & Countermeasure back to parent record so ERP stays unified
        if ($sid > 0 && ($rc !== '' || $cm !== '')) {
            $summary = $rc;
            if ($w1 !== '') {
                $parts = array_filter(array($w1 ? "W1: $w1" : '', $w2 ? "W2: $w2" : '', $w3 ? "W3: $w3" : '', $w4 ? "W4: $w4" : '', $w5 ? "W5: $w5" : ''));
                $summary = implode(" -> ", $parts) . ($rc !== '' ? "\nRoot Cause: {$rc}" : '');
            }
            if ($st === 'capa' && $this->db->table_exists('erp_capa')) {
                $upd = array();
                if ($summary !== '') $upd['d4_root_cause'] = $summary;
                if ($cm !== '') $upd['d5_corrective_action'] = $cm;
                if (!empty($upd)) $this->db->where('id', $sid)->update('erp_capa', $upd);
            } elseif ($st === 'redbin' && $this->db->table_exists('erp_red_bin_logs')) {
                $upd = array();
                if ($rc !== '') $upd['root_cause'] = $rc;
                if ($cm !== '') $upd['corrective_action'] = $cm;
                if (!empty($upd)) $this->db->where('id', $sid)->update('erp_red_bin_logs', $upd);
            } elseif ($st === 'breakdown' && $this->db->table_exists('maint_problem')) {
                $upd = array();
                if ($rc !== '') $upd['root_cause'] = $rc;
                if ($cm !== '') $upd['action_taken'] = $cm;
                if (!empty($upd)) $this->db->where('maint_problem_id', $sid)->update('maint_problem', $upd);
            }
        }

        echo json_encode(array(
            'ok' => true,
            'message' => '5-Why Analysis saved & synced!',
            'print_url' => base_url("index.php/Whywhy/print_sheet/{$st}/{$sid}"),
        ));
    }

    public function print_sheet($source_type = 'general', $source_id = 0)
    {
        $this->ensure_table();
        $cid = $this->cid();
        $st  = strtolower(trim((string)$source_type)) ?: 'general';
        $sid = intval($source_id);

        $company = $this->db->get_where('company', array('company_id' => $cid))->row_array();
        if (empty($company)) {
            $company = $this->db->limit(1)->get('company')->row_array() ?: array();
        }

        $row = $this->db->get_where('erp_why_why', array(
            'company_id'  => $cid,
            'source_type' => $st,
            'source_id'   => $sid,
        ))->row_array();

        $data = array(
            'company' => $company,
            'ww'      => $row ?: array(),
            'st'      => $st,
            'sid'     => $sid,
        );
        $this->load->view('whywhy/print_sheet', $data);
    }
}
