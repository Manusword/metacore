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
            if ($st === 'capa' && $sid > 0 && $this->db->table_exists('erp_capa_complaints')) {
                $p = $this->db->get_where('erp_capa_complaints', array('id' => $sid))->row_array();
                if (!empty($p)) {
                    $row['problem_title']  = $row['problem_title'] ?: ($p['d2_problem_desc'] ?? ($p['defect_category'] ?? ''));
                    $row['mc_or_item']     = $row['mc_or_item'] ?: ($p['product_name'] ?? '');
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
            if ($st === 'capa' && $this->db->table_exists('erp_capa_complaints')) {
                $upd = array();
                if ($summary !== '') $upd['d4_root_cause'] = $summary;
                if ($cm !== '') $upd['d5_corrective_action'] = $cm;
                if (!empty($upd)) $this->db->where('id', $sid)->update('erp_capa_complaints', $upd);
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
        $this->load->model('Isomodel');
        $cid = $this->cid();

        $filter_type = strtolower(trim((string)$this->input->get('filter_type')));
        $search_q    = trim((string)$this->input->get('q'));
        $pick_id     = intval($this->input->get('ww_id'));

        $st  = strtolower(trim((string)$source_type)) ?: 'general';
        $sid = intval($source_id);

        // Fetch saved 5-Why records list for header dropdown filter
        $sql = "SELECT id, source_type, source_id, problem_title, mc_or_item, entry_date, status
                FROM erp_why_why WHERE company_id = ?";
        $params = array($cid);
        if ($filter_type !== '' && $filter_type !== 'all') {
            $sql .= " AND source_type = ?";
            $params[] = $filter_type;
        }
        if ($search_q !== '') {
            $like = '%' . $search_q . '%';
            $sql .= " AND (problem_title LIKE ? OR mc_or_item LIKE ? OR root_cause LIKE ? OR countermeasure LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }
        $sql .= " ORDER BY entry_date DESC, id DESC LIMIT 100";
        $saved_list = $this->db->query($sql, $params)->result_array();

        $row = array();
        if ($pick_id > 0) {
            $row = $this->db->get_where('erp_why_why', array('company_id' => $cid, 'id' => $pick_id))->row_array() ?: array();
            if (!empty($row)) {
                $st  = $row['source_type'];
                $sid = intval($row['source_id']);
            }
        } elseif ($sid > 0) {
            $row = $this->db->get_where('erp_why_why', array(
                'company_id'  => $cid,
                'source_type' => $st,
                'source_id'   => $sid,
            ))->row_array() ?: array();
        } elseif (($filter_type !== '' || $search_q !== '') && !empty($saved_list)) {
            $first_id = intval($saved_list[0]['id']);
            $row = $this->db->get_where('erp_why_why', array('company_id' => $cid, 'id' => $first_id))->row_array() ?: array();
            if (!empty($row)) {
                $st  = $row['source_type'];
                $sid = intval($row['source_id']);
                $pick_id = $first_id;
            }
        }

        $data = array(
            'company'     => $this->Isomodel->get_company_info(),
            'doc'         => $this->Isomodel->get_doc_meta('MCI-QMS-WWA-01'),
            'ww'          => $row,
            'st'          => $st,
            'sid'         => $sid,
            'saved_list'  => $saved_list,
            'filter_type' => $filter_type,
            'search_q'    => $search_q,
            'pick_id'     => $pick_id ?: intval($row['id'] ?? 0),
        );
        $this->load->view('whywhy/print_sheet', $data);
    }

    /**
     * Collect live ERP clues (Breakdowns, Production/Scrap, QC, Calibration/MSA, Red Bin, Skill Matrix)
     * and ask configured LLM (or smart deterministic fallback) to draft Why 1..5 + Root Cause + Countermeasure.
     */
    public function ai_suggest()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $this->ensure_table();

        $cid  = $this->cid();
        $st   = strtolower(trim((string)$this->input->post('source_type'))) ?: 'general';
        $sid  = intval($this->input->post('source_id'));
        $prob = trim((string)$this->input->post('problem_title'));
        $mci  = trim((string)$this->input->post('mc_or_item'));

        if ($prob === '') {
            echo json_encode(array('ok' => false, 'message' => 'Enter a Problem Statement first so ERP & AI can analyze it.'));
            return;
        }

        $ev = $this->collect_erp_evidence($cid, $st, $sid, $prob, $mci);

        // Try configured LLM via Aimodel
        $ai_out = null;
        $mode   = 'offline_erp';
        if ($this->db->table_exists('ai_settings')) {
            try {
                $this->load->model('Aimodel');
                $cfg      = $this->Aimodel->get_settings($cid);
                $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
                $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
                $model    = trim((string)($cfg['llm_model'] ?? 'gemini-2.5-flash'));
                $base_url = trim((string)($cfg['llm_base_url'] ?? ''));

                if ($api_key !== '') {
                    $sys = "You are a Senior Quality & Maintenance Engineer in a Wire Rope & Strand Manufacturing Factory "
                         . "(Purchased RM: 0.30-0.60mm SS G304 & GI 38B/51A/52B/62A/62B fine wire; Processes: Bobbin Winding, "
                         . "Tubular Stranding 1x7/1x19/3x9, Rope Closing 7x7, Rewinding/Spooling, QC Dia/Lay Length/Breaking Load).\n"
                         . "Perform a crisp, practical 5-Why Root Cause Analysis using the Problem Statement AND the Live ERP Evidence provided.\n"
                         . "Cite real clues from the ERP evidence wherever relevant (do NOT invent fake numbers).\n"
                         . "Keep each Why short (1 crisp sentence in clear English).\n"
                         . "Return ONLY a valid JSON object (no markdown fences) with exact keys:\n"
                         . "{\"why1\":\"...\",\"why2\":\"...\",\"why3\":\"...\",\"why4\":\"...\",\"why5\":\"...\",\"root_cause\":\"...\",\"countermeasure\":\"...\"}";

                    $usr = "Source: " . strtoupper($st) . " #{$sid}\n"
                         . "Problem Statement: {$prob}\n"
                         . "Machine / Item: " . ($mci ?: 'Not specified') . "\n\n"
                         . "Live ERP Evidence:\n- " . implode("\n- ", $ev['bullets']);

                    $res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys, $usr, '', '', $base_url);
                    if (!empty($res['ok']) && trim((string)($res['text'] ?? '')) !== '') {
                        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim((string)$res['text']));
                        $clean = preg_replace('/\s*```$/', '', (string)$clean);
                        $parsed = json_decode((string)$clean, true);
                        if (is_array($parsed) && !empty($parsed['why1'])) {
                            $ai_out = $parsed;
                            $mode   = 'ai_llm';
                        }
                    }
                }
            } catch (Throwable $e) {
                $ai_out = null;
            }
        }

        // Deterministic smart ERP fallback if LLM key missing or unreachable
        if ($ai_out === null) {
            $ai_out = $this->build_deterministic_5why($st, $prob, $mci, $ev);
        }

        echo json_encode(array(
            'ok'       => true,
            'mode'     => $mode,
            'evidence' => $ev['bullets'],
            'draft'    => array(
                'why1'           => (string)($ai_out['why1'] ?? ''),
                'why2'           => (string)($ai_out['why2'] ?? ''),
                'why3'           => (string)($ai_out['why3'] ?? ''),
                'why4'           => (string)($ai_out['why4'] ?? ''),
                'why5'           => (string)($ai_out['why5'] ?? ''),
                'root_cause'     => (string)($ai_out['root_cause'] ?? ''),
                'countermeasure' => (string)($ai_out['countermeasure'] ?? ''),
            ),
        ));
    }

    private function collect_erp_evidence($cid, $st, $sid, $prob, $mci)
    {
        $bullets = array();
        $flags   = array('repeat_bd' => 0, 'overdue_cal' => 0, 'qc_fails' => 0, 'low_skill' => 0, 'high_scrap' => 0, 'repeat_rb' => 0);
        $d60 = date('Y-m-d', strtotime('-60 days'));
        $d30 = date('Y-m-d', strtotime('-30 days'));
        $today = date('Y-m-d');
        $mc_id = 0;

        // 1. Parent context
        if ($st === 'breakdown' && $sid > 0 && $this->db->table_exists('maint_problem')) {
            $p = $this->db->get_where('maint_problem', array('maint_problem_id' => $sid))->row_array();
            if (!empty($p)) {
                $mc_id = intval($p['mc_no'] ?? 0);
                $bullets[] = "Breakdown Record #{$sid}: Date {$p['break_down_date']}, Downtime " . intval($p['breakdown_total_time_in_min'] ?? 0) . " min" . (!empty($p['part_change']) ? ", Part Changed: {$p['part_change']}" : '');
            }
        } elseif ($st === 'redbin' && $sid > 0 && $this->db->table_exists('erp_red_bin_logs')) {
            $p = $this->db->get_where('erp_red_bin_logs', array('id' => $sid))->row_array();
            if (!empty($p)) {
                $mc_id = intval($p['mc_id'] ?? 0);
                $bullets[] = "Red Bin #{$sid}: Defect '{$p['defect_category']}', Product '{$p['product_name']}', Rejected {$p['qty_kg']} Kg ({$p['spool_count']} spool), Disposition: {$p['disposition']}";
            }
        } elseif ($st === 'capa' && $sid > 0 && $this->db->table_exists('erp_capa_complaints')) {
            $p = $this->db->get_where('erp_capa_complaints', array('id' => $sid))->row_array();
            if (!empty($p)) {
                $def_txt = trim((string)($p['d2_problem_desc'] ?? '')) ?: trim((string)($p['defect_category'] ?? ''));
                $bullets[] = "Customer CAPA #{$sid} ({$p['capa_no']}): Severity '{$p['severity']}', Defect '{$def_txt}', Status '{$p['status']}'";
            }
        }

        // Try resolving machine by name if mc_id not set
        if ($mc_id === 0 && $mci !== '' && $this->db->table_exists('machine_list')) {
            $mrow = $this->db->query("SELECT mc_id, name FROM machine_list WHERE name LIKE ? OR machine_code LIKE ? LIMIT 1", array('%' . $mci . '%', '%' . $mci . '%'))->row_array();
            if (!empty($mrow)) $mc_id = intval($mrow['mc_id']);
        }

        // 2. Machine Breakdown repeat history (60d)
        if ($this->db->table_exists('maint_problem')) {
            if ($mc_id > 0) {
                $bd = $this->db->query("SELECT COUNT(*) c, SUM(COALESCE(breakdown_total_time_in_min,0)) m FROM maint_problem WHERE company_id=? AND mc_no=? AND COALESCE(NULLIF(break_down_date,'0000-00-00'), entry_date) >= ?", array($cid, $mc_id, $d60))->row_array();
                $c = intval($bd['c'] ?? 0);
                $flags['repeat_bd'] = $c;
                $bullets[] = "Machine Breakdown History (60d): {$c} breakdown(s) on this machine, total downtime " . round(intval($bd['m'] ?? 0) / 60, 1) . " hrs.";
            } else {
                $bd = $this->db->query("SELECT COUNT(*) c FROM maint_problem WHERE company_id=? AND COALESCE(NULLIF(break_down_date,'0000-00-00'), entry_date) >= ?", array($cid, $d30))->row_array();
                $bullets[] = "Plant Breakdowns (30d): " . intval($bd['c'] ?? 0) . " logged across machines.";
            }
        }

        // 3. Production & Scrap check (30d)
        if ($this->db->table_exists('production_entry')) {
            $w = $mc_id > 0 ? " AND mc_id = " . intval($mc_id) : "";
            $pr = $this->db->query("SELECT COUNT(*) c, COALESCE(SUM(CAST(total_qty AS DECIMAL(15,2))),0) kg, COALESCE(SUM(CAST(scrap_qty AS DECIMAL(15,2))),0) skg FROM production_entry WHERE entry_date >= ?{$w}", array($d30))->row_array();
            $kg = floatval($pr['kg'] ?? 0); $skg = floatval($pr['skg'] ?? 0);
            $spct = $kg > 0 ? round(($skg / $kg) * 100, 2) : 0;
            if ($spct >= 3.0) $flags['high_scrap'] = 1;
            if (intval($pr['c'] ?? 0) > 0) {
                $bullets[] = "Production & Scrap (30d): " . intval($pr['c']) . " runs, " . number_format($kg, 1) . " Kg produced, Scrap " . number_format($skg, 1) . " Kg ({$spct}%).";
            }
        }

        // 4. Operator Skill Matrix coverage for this machine
        if ($mc_id > 0 && $this->db->table_exists('iso_skill_matrix')) {
            $sm = $this->db->query("SELECT COUNT(*) c FROM iso_skill_matrix WHERE company_id=? AND mc_id=? AND skill_level >= 2", array($cid, $mc_id))->row_array();
            $trained = intval($sm['c'] ?? 0);
            if ($trained < 2) {
                $flags['low_skill'] = 1;
                $bullets[] = "Skill Matrix Warning: Only {$trained} operator(s) rated L2+ (Can Run) for this machine (low backup / training gap).";
            } else {
                $bullets[] = "Skill Matrix: {$trained} operators rated L2+ for this machine.";
            }
        }

        // 5. Overdue Calibration / MSA Instruments
        if ($this->db->table_exists('erp_calibrations')) {
            $cal = $this->db->query("SELECT COUNT(*) c FROM erp_calibrations WHERE company_id=? AND COALESCE(status,'Valid')!='Inactive' AND (due_date < ? OR (next_msa_due_date IS NOT NULL AND next_msa_due_date != '0000-00-00' AND next_msa_due_date < ?))", array($cid, $today, $today))->row_array();
            $oc = intval($cal['c'] ?? 0);
            $flags['overdue_cal'] = $oc;
            if ($oc > 0) {
                $bullets[] = "Calibration / MSA Alert: {$oc} measuring instrument(s) currently OVERDUE (possible measurement / gauge error).";
            } else {
                $bullets[] = "Calibration / MSA: All active instruments are within due dates.";
            }
        }

        // 6. Recent Spool QC & RM QC Fails (30d)
        if ($this->db->table_exists('qc_rm_inspection')) {
            $rq = $this->db->query("SELECT COUNT(*) c FROM qc_rm_inspection WHERE inspection_date >= ? AND (COALESCE(overall_status,'') IN ('Reject','Deviation','Partial') OR COALESCE(reject_coils,0) > 0 OR COALESCE(deviation_coils,0) > 0)", array($d30))->row_array();
            $rc = intval($rq['c'] ?? 0);
            $flags['qc_fails'] += $rc;
            if ($rc > 0) $bullets[] = "Incoming RM QC (30d): {$rc} raw wire lot(s) had Reject/Deviation status.";
        }
        if ($this->db->table_exists('erp_red_bin_logs')) {
            $rb = $this->db->query("SELECT COUNT(*) c, COALESCE(SUM(qty_kg),0) kg FROM erp_red_bin_logs WHERE company_id=? AND entry_date >= ?", array($cid, $d60))->row_array();
            $rbc = intval($rb['c'] ?? 0);
            $flags['repeat_rb'] = $rbc;
            if ($rbc > 0) $bullets[] = "Red Bin History (60d): {$rbc} internal rejection log(s), total " . number_format(floatval($rb['kg'] ?? 0), 1) . " Kg.";
        }

        if (empty($bullets)) {
            $bullets[] = "No prior historical anomalies found in last 30–60 days; analyzing based on problem description & Wire Rope manufacturing best practices.";
        }

        return array('bullets' => $bullets, 'flags' => $flags);
    }

    private function build_deterministic_5why($st, $prob, $mci, $ev)
    {
        $f = $ev['flags'] ?? array();
        $target = $mci ?: 'machine / process';
        if ($st === 'breakdown') {
            $w1 = "Machine ({$target}) stopped due to: {$prob}.";
            $w2 = ($f['repeat_bd'] >= 2)
                ? "Component wear / stress recurred ({$f['repeat_bd']} breakdowns logged in last 60 days)."
                : "Abnormal wear, looseness, or lubrication shortage developed during running.";
            $w3 = "Early warning signs (vibration, heat, tension or oil level) were not caught before failure.";
            $w4 = ($f['low_skill'] > 0)
                ? "Operator skill coverage on {$target} is low and daily CLIT check was not strictly verified."
                : "Daily CLIT (Cleaning, Lubrication, Inspection, Tightening) and scheduled PM check missed this checkpoint.";
            $w5 = "No mandatory supervisor verification of CLIT / PM checklist & critical spare replacement interval.";
            $rc = "Missed preventive CLIT / lubrication checkpoint and lack of scheduled wear-part replacement on {$target}.";
            $cm = "Add this checkpoint to Machine CLIT Sheet (MCI-MNT-CLIT-01), stock critical spare part, and enforce weekly PM sign-off.";
        } else {
            $w1 = "Defect observed on {$target}: {$prob}.";
            $w2 = ($f['qc_fails'] > 0)
                ? "Input raw wire variation (recent RM QC Fail/Hold lots detected) or stranding tension/lay pitch drifted out of tolerance."
                : "Process setting (wire tension, bobbin brake, die/lay pitch, or spooling alignment) drifted out of spec during the run.";
            $w3 = ($f['overdue_cal'] > 0)
                ? "In-process check did not catch drift early ({$f['overdue_cal']} overdue Calibration/MSA instrument(s) also found)."
                : "First-off setup approval and periodic in-process gauge check were not verified at shift start.";
            $w4 = ($f['low_skill'] > 0)
                ? "Operator skill gap on {$target} (low L2+ Skill Matrix coverage) led to inconsistent setup adjustment."
                : "Standard machine parameter card & Red Bin escalation trigger were not enforced during the shift.";
            $w5 = "Lack of mandatory First-Off Setup Approval (MCI-PROD-SUA-03) + shift-wise in-process QC audit.";
            $rc = "Process/tension drift went undetected due to missing first-off setup verification and in-process parameter check.";
            $cm = "Mandate First-Off Setup Approval before full run, verify gauge calibration/MSA, and train backup operator (L2+) on {$target}.";
        }
        return array(
            'why1' => $w1, 'why2' => $w2, 'why3' => $w3, 'why4' => $w4, 'why5' => $w5,
            'root_cause' => $rc, 'countermeasure' => $cm,
        );
    }

    /* ================= 6M CAUSE & EFFECT (FISHBONE) DIAGRAM (MCI-QMS-CE-01) ================= */
    private function ensure_fishbone_table()
    {
        if (!$this->db->table_exists('erp_fishbone')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_fishbone` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `capa_id` INT(11) NOT NULL DEFAULT 0,
                    `effect_title` VARCHAR(255) NOT NULL DEFAULT '',
                    `entry_date` DATE NULL,
                    `mc_or_item` VARCHAR(180) NOT NULL DEFAULT '',
                    `man_causes` TEXT NULL,
                    `machine_causes` TEXT NULL,
                    `material_causes` TEXT NULL,
                    `method_causes` TEXT NULL,
                    `measurement_causes` TEXT NULL,
                    `env_causes` TEXT NULL,
                    `suspected_root` TEXT NULL,
                    `updated_by` VARCHAR(100) NOT NULL DEFAULT '',
                    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_fb` (`company_id`, `capa_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function fishbone_get()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $this->ensure_fishbone_table();
        $cid = $this->cid();
        $capa_id = intval($this->input->get('capa_id'));

        $row = $this->db->get_where('erp_fishbone', array('company_id' => $cid, 'capa_id' => $capa_id))->row_array();
        if (empty($row)) {
            $row = array(
                'capa_id'            => $capa_id,
                'effect_title'       => trim((string)$this->input->get('title')),
                'entry_date'         => date('Y-m-d'),
                'mc_or_item'         => trim((string)$this->input->get('mc')),
                'man_causes'         => '',
                'machine_causes'     => '',
                'material_causes'    => '',
                'method_causes'      => '',
                'measurement_causes' => '',
                'env_causes'         => '',
                'suspected_root'     => '',
            );
            if ($capa_id > 0 && $this->db->table_exists('erp_capa_complaints')) {
                $p = $this->db->get_where('erp_capa_complaints', array('id' => $capa_id))->row_array();
                if (!empty($p)) {
                    $row['effect_title']   = $row['effect_title'] ?: ($p['d2_problem_desc'] ?? ($p['defect_category'] ?? ''));
                    $row['mc_or_item']     = $row['mc_or_item'] ?: ($p['product_name'] ?? '');
                    $row['suspected_root'] = $p['d4_root_cause'] ?? '';
                }
            }
        }
        echo json_encode(array('ok' => true, 'data' => $row));
    }

    public function fishbone_save()
    {
        header('Content-Type: application/json');
        $this->ensure_fishbone_table();
        $cid     = $this->cid();
        $capa_id = intval($this->input->post('capa_id'));
        $effect  = trim((string)$this->input->post('effect_title'));
        if ($effect === '') {
            echo json_encode(array('ok' => false, 'message' => 'Effect / Problem Statement is required.'));
            return;
        }
        $dt   = trim((string)$this->input->post('entry_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) $dt = date('Y-m-d');
        $mci  = trim((string)$this->input->post('mc_or_item'));
        $man  = trim((string)$this->input->post('man_causes'));
        $mac  = trim((string)$this->input->post('machine_causes'));
        $mat  = trim((string)$this->input->post('material_causes'));
        $met  = trim((string)$this->input->post('method_causes'));
        $mea  = trim((string)$this->input->post('measurement_causes'));
        $env  = trim((string)$this->input->post('env_causes'));
        $root = trim((string)$this->input->post('suspected_root'));
        $user = trim((string)($this->session->userdata('login_username') ?: 'Owner'));

        $this->db->query("
            INSERT INTO erp_fishbone
                (company_id, capa_id, effect_title, entry_date, mc_or_item,
                 man_causes, machine_causes, material_causes, method_causes, measurement_causes, env_causes,
                 suspected_root, updated_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                effect_title = VALUES(effect_title), entry_date = VALUES(entry_date), mc_or_item = VALUES(mc_or_item),
                man_causes = VALUES(man_causes), machine_causes = VALUES(machine_causes),
                material_causes = VALUES(material_causes), method_causes = VALUES(method_causes),
                measurement_causes = VALUES(measurement_causes), env_causes = VALUES(env_causes),
                suspected_root = VALUES(suspected_root), updated_by = VALUES(updated_by), updated_at = NOW()
        ", array($cid, $capa_id, $effect, $dt, $mci, $man, $mac, $mat, $met, $mea, $env, $root, $user));

        echo json_encode(array(
            'ok'        => true,
            'message'   => '6M Fishbone Diagram saved!',
            'print_url' => base_url("index.php/Whywhy/fishbone_print/{$capa_id}"),
        ));
    }

    public function fishbone_ai_suggest()
    {
        @session_write_close();
        header('Content-Type: application/json');
        $this->ensure_fishbone_table();
        $cid     = $this->cid();
        $capa_id = intval($this->input->post('capa_id'));
        $effect  = trim((string)$this->input->post('effect_title'));
        $mci     = trim((string)$this->input->post('mc_or_item'));

        if ($effect === '') {
            echo json_encode(array('ok' => false, 'message' => 'Enter Effect / Problem Statement first.'));
            return;
        }

        $ev = $this->collect_erp_evidence($cid, 'capa', $capa_id, $effect, $mci);
        $ai_out = null;
        $mode   = 'offline_erp';

        if ($this->db->table_exists('ai_settings')) {
            try {
                $this->load->model('Aimodel');
                $cfg      = $this->Aimodel->get_settings($cid);
                $api_key  = trim((string)($cfg['llm_api_key'] ?? ''));
                $provider = strtolower(trim((string)($cfg['llm_provider'] ?? 'gemini')));
                $model    = trim((string)($cfg['llm_model'] ?? 'gemini-2.5-flash'));
                $base_url = trim((string)($cfg['llm_base_url'] ?? ''));

                if ($api_key !== '') {
                    $sys = "You are a Senior Quality Engineer in a Wire Rope & Strand Manufacturing Factory "
                         . "(0.30-0.60mm SS G304 & GI fine wire; Bobbin Winding, Tubular Stranding 1x7/1x19/3x9, Rope Closing 7x7, Rewinding/Spooling, QC Dia/Lay Length/Breaking Load).\n"
                         . "Generate a crisp 6M Cause & Effect (Fishbone / Ishikawa) analysis using the Effect and Live ERP Evidence.\n"
                         . "For each of the 6M keys, write 2-3 short causes separated by newline (\\n).\n"
                         . "Return ONLY a valid JSON object (no markdown fences) with exact keys:\n"
                         . "{\"man_causes\":\"...\",\"machine_causes\":\"...\",\"material_causes\":\"...\",\"method_causes\":\"...\",\"measurement_causes\":\"...\",\"env_causes\":\"...\",\"suspected_root\":\"...\"}";

                    $usr = "Customer Complaint / Effect: {$effect}\nItem / Machine: " . ($mci ?: 'Wire Rope / Strand')
                         . "\n\nLive ERP Evidence:\n- " . implode("\n- ", $ev['bullets']);

                    $res = $this->Aimodel->call_llm_provider($provider, $model, $api_key, $sys, $usr, '', '', $base_url);
                    if (!empty($res['ok']) && trim((string)($res['text'] ?? '')) !== '') {
                        $clean = preg_replace('/^```(?:json)?\s*/i', '', trim((string)$res['text']));
                        $clean = preg_replace('/\s*```$/', '', (string)$clean);
                        $parsed = json_decode((string)$clean, true);
                        if (is_array($parsed) && !empty($parsed['machine_causes'])) {
                            $ai_out = $parsed;
                            $mode   = 'ai_llm';
                        }
                    }
                }
            } catch (Throwable $e) {
                $ai_out = null;
            }
        }

        if ($ai_out === null) {
            $f = $ev['flags'] ?? array();
            $ai_out = array(
                'man_causes'         => ($f['low_skill'] > 0 ? "Low L2+ operator skill coverage on machine\n" : "Inconsistent tension adjustment across shifts\n") . "CLIT / first-off check skipped during changeover",
                'machine_causes'     => ($f['repeat_bd'] >= 2 ? "Repeat machine breakdowns ({$f['repeat_bd']} in 60d)\n" : "Bobbin brake / back-tension uneven\n") . "Worn stranding die or preforming roller",
                'material_causes'    => ($f['qc_fails'] > 0 ? "Recent incoming RM wire QC Fail/Hold lots\n" : "0.30-0.60mm wire dia / UTS variation\n") . "Surface oil, rust, or GI/SS coil mix-up risk",
                'method_causes'      => "Wrong lay length / pitch gear setting\nFirst-off setup approval (MCI-PROD-SUA-03) not verified",
                'measurement_causes' => ($f['overdue_cal'] > 0 ? "{$f['overdue_cal']} overdue Calibration/MSA gauge(s)\n" : "Micrometer / UTM zero-check missed\n") . "In-process spool check frequency insufficient",
                'env_causes'         => "High shop-floor humidity causing wire oxidation\nDust / oil contamination near payoff bobbins",
                'suspected_root'     => "Uneven wire tension / die wear combined with missed first-off & in-process QC verification.",
            );
        }

        echo json_encode(array('ok' => true, 'mode' => $mode, 'evidence' => $ev['bullets'], 'draft' => $ai_out));
    }

    public function fishbone_print($capa_id = 0)
    {
        $this->ensure_fishbone_table();
        $this->load->model('Isomodel');
        $cid = $this->cid();
        $cid_pick = intval($this->input->get('fb_id'));
        $search_q = trim((string)$this->input->get('q'));
        $capa_id  = intval($capa_id);

        $sql = "SELECT id, capa_id, effect_title, entry_date FROM erp_fishbone WHERE company_id = ?";
        $params = array($cid);
        if ($search_q !== '') {
            $like = '%' . $search_q . '%';
            $sql .= " AND (effect_title LIKE ? OR mc_or_item LIKE ? OR suspected_root LIKE ?)";
            array_push($params, $like, $like, $like);
        }
        $sql .= " ORDER BY entry_date DESC, id DESC LIMIT 100";
        $saved_list = $this->db->query($sql, $params)->result_array();

        $row = array();
        if ($cid_pick > 0) {
            $row = $this->db->get_where('erp_fishbone', array('company_id' => $cid, 'id' => $cid_pick))->row_array() ?: array();
            if (!empty($row)) $capa_id = intval($row['capa_id']);
        } elseif ($capa_id > 0) {
            $row = $this->db->get_where('erp_fishbone', array('company_id' => $cid, 'capa_id' => $capa_id))->row_array() ?: array();
        } elseif ($search_q !== '' && !empty($saved_list)) {
            $row = $this->db->get_where('erp_fishbone', array('company_id' => $cid, 'id' => intval($saved_list[0]['id'])))->row_array() ?: array();
            if (!empty($row)) { $capa_id = intval($row['capa_id']); $cid_pick = intval($row['id']); }
        }

        $data = array(
            'company'    => $this->Isomodel->get_company_info(),
            'doc'        => $this->Isomodel->get_doc_meta('MCI-QMS-CE-01'),
            'fb'         => $row,
            'capa_id'    => $capa_id,
            'saved_list' => $saved_list,
            'search_q'   => $search_q,
            'pick_id'    => $cid_pick ?: intval($row['id'] ?? 0),
        );
        $this->load->view('whywhy/fishbone_print', $data);
    }
}
