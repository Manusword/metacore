<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Instrumentmodel extends CI_Model
{
    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function ensure_tables()
    {
        if (!$this->db->table_exists('erp_calibrations')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_calibrations` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `instrument_code` VARCHAR(50) NOT NULL,
                    `instrument_name` VARCHAR(180) NOT NULL,
                    `department` VARCHAR(80) DEFAULT 'QC Lab',
                    `make_model` VARCHAR(120) DEFAULT '',
                    `serial_no` VARCHAR(80) DEFAULT '',
                    `range_accuracy` VARCHAR(100) DEFAULT '',
                    `cal_agency` VARCHAR(150) DEFAULT '',
                    `cert_no` VARCHAR(80) DEFAULT '',
                    `last_cal_date` DATE NULL,
                    `due_date` DATE NOT NULL,
                    `frequency_months` INT(11) NOT NULL DEFAULT 12,
                    `status` VARCHAR(25) NOT NULL DEFAULT 'Valid',
                    `remarks` TEXT NULL,
                    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
        if (!$this->db->field_exists('reading_type', 'erp_calibrations')) {
            @$this->db->query("ALTER TABLE `erp_calibrations` ADD COLUMN `reading_type` VARCHAR(20) NOT NULL DEFAULT 'Variable' AFTER `instrument_name`");
        }
        if (!$this->db->field_exists('msa_freq_months', 'erp_calibrations')) {
            @$this->db->query("ALTER TABLE `erp_calibrations` ADD COLUMN `msa_freq_months` INT(11) NOT NULL DEFAULT 12 AFTER `frequency_months`");
        }
        if (!$this->db->field_exists('last_msa_date', 'erp_calibrations')) {
            @$this->db->query("ALTER TABLE `erp_calibrations` ADD COLUMN `last_msa_date` DATE NULL AFTER `msa_freq_months`");
        }
        if (!$this->db->field_exists('next_msa_due_date', 'erp_calibrations')) {
            @$this->db->query("ALTER TABLE `erp_calibrations` ADD COLUMN `next_msa_due_date` DATE NULL AFTER `last_msa_date`");
        }
        if (!$this->db->field_exists('last_msa_result', 'erp_calibrations')) {
            @$this->db->query("ALTER TABLE `erp_calibrations` ADD COLUMN `last_msa_result` VARCHAR(80) NOT NULL DEFAULT '' AFTER `next_msa_due_date`");
        }

        if (!$this->db->table_exists('erp_msa_history')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_msa_history` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `instrument_id` INT(11) NOT NULL,
                    `test_date` DATE NOT NULL,
                    `test_type` VARCHAR(50) NOT NULL DEFAULT 'MSA - Variable (Gauge R&R)',
                    `reading_type` VARCHAR(20) NOT NULL DEFAULT 'Variable',
                    `grr_pct` DECIMAL(6,2) NULL,
                    `kappa_val` DECIMAL(5,3) NULL,
                    `result_status` VARCHAR(25) NOT NULL DEFAULT 'Pass',
                    `next_due_date` DATE NULL,
                    `tested_by` VARCHAR(100) NOT NULL DEFAULT '',
                    `cert_report_no` VARCHAR(80) NOT NULL DEFAULT '',
                    `remarks` TEXT NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_msah_inst` (`instrument_id`, `test_date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }

        // One-time auto-import from legacy iso_calibration so there is only ONE unified register
        if ($this->db->table_exists('iso_calibration')) {
            $cid = $this->cid();
            $legacy = $this->db->query("
                SELECT I.* FROM iso_calibration I
                LEFT JOIN erp_calibrations C
                  ON C.company_id = I.company_id AND C.instrument_code = I.equip_code
                WHERE I.company_id = ? AND C.id IS NULL
            ", array($cid))->result_array();
            foreach ($legacy as $r) {
                $cal_dt = (!empty($r['calib_date']) && $r['calib_date'] !== '0000-00-00') ? $r['calib_date'] : date('Y-m-d');
                $freq   = max(1, intval($r['freq_months'] ?? 12));
                $due_dt = (!empty($r['next_due_date']) && $r['next_due_date'] !== '0000-00-00')
                    ? $r['next_due_date']
                    : date('Y-m-d', strtotime($cal_dt . " +{$freq} months"));
                $this->db->insert('erp_calibrations', array(
                    'company_id'        => $cid,
                    'instrument_code'   => $r['equip_code'],
                    'instrument_name'   => $r['equip_name'],
                    'reading_type'      => 'Variable',
                    'department'        => $r['location'] ?: 'QC Lab',
                    'make_model'        => $r['make_model'] ?? '',
                    'serial_no'         => $r['serial_no'] ?? '',
                    'range_accuracy'    => $r['range_lc'] ?? '',
                    'cal_agency'        => $r['agency'] ?? '',
                    'cert_no'           => $r['cert_no'] ?? '',
                    'last_cal_date'     => $cal_dt,
                    'due_date'          => $due_dt,
                    'frequency_months'  => $freq,
                    'msa_freq_months'   => 12,
                    'last_msa_date'     => null,
                    'next_msa_due_date' => $due_dt,
                    'last_msa_result'   => '',
                    'status'            => 'Valid',
                    'remarks'           => $r['remarks'] ?? '',
                ));
            }
        }
    }

    public function get_list($q = '')
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $sql = "
            SELECT C.*,
                   (SELECT COUNT(*) FROM erp_msa_history H WHERE H.instrument_id = C.id) AS history_cnt
            FROM erp_calibrations C
            WHERE C.company_id = ? AND COALESCE(C.status,'Valid') != 'Inactive'
        ";
        $params = array($cid);
        $q = trim((string)$q);
        if ($q !== '') {
            $like = '%' . $q . '%';
            $sql .= " AND (C.instrument_code LIKE ? OR C.instrument_name LIKE ? OR C.department LIKE ? OR C.serial_no LIKE ? OR C.make_model LIKE ?)";
            array_push($params, $like, $like, $like, $like, $like);
        }
        $sql .= " ORDER BY (CASE WHEN C.next_msa_due_date IS NOT NULL AND C.next_msa_due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 0 ELSE 1 END), C.due_date ASC, C.id DESC";
        $rows = $this->db->query($sql, $params)->result_array();

        $today = date('Y-m-d');
        $plus7 = date('Y-m-d', strtotime('+7 days'));
        $kpi = array('total' => count($rows), 'variable' => 0, 'attribute' => 0, 'msa_due' => 0, 'cal_due' => 0);

        foreach ($rows as &$r) {
            $rt = trim((string)($r['reading_type'] ?? 'Variable')) ?: 'Variable';
            if (strcasecmp($rt, 'Attribute') === 0) $kpi['attribute']++; else $kpi['variable']++;

            $mdue = !empty($r['next_msa_due_date']) && $r['next_msa_due_date'] !== '0000-00-00' ? $r['next_msa_due_date'] : '';
            $cdue = !empty($r['due_date']) && $r['due_date'] !== '0000-00-00' ? $r['due_date'] : '';

            if ($mdue !== '' && $mdue < $today) { $r['msa_state'] = 'overdue'; $kpi['msa_due']++; }
            elseif ($mdue !== '' && $mdue <= $plus7) { $r['msa_state'] = 'due_soon'; $kpi['msa_due']++; }
            elseif ($mdue !== '') { $r['msa_state'] = 'ok'; }
            else { $r['msa_state'] = 'none'; }

            if ($cdue !== '' && $cdue < $today) { $r['cal_state'] = 'overdue'; $kpi['cal_due']++; }
            elseif ($cdue !== '' && $cdue <= $plus7) { $r['cal_state'] = 'due_soon'; $kpi['cal_due']++; }
            else { $r['cal_state'] = 'ok'; }
        }
        unset($r);

        return array('rows' => $rows, 'kpi' => $kpi);
    }

    public function save_instrument($post)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $id  = intval($post['id'] ?? 0);

        $code = trim((string)($post['instrument_code'] ?? ''));
        $name = trim((string)($post['instrument_name'] ?? ''));
        if ($name === '') return array('ok' => false, 'message' => 'Instrument Name is required.');
        if ($code === '') $code = 'INST-' . date('ymd-His');

        $cal_freq = max(1, intval($post['frequency_months'] ?? 12));
        $last_cal = trim((string)($post['last_cal_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $last_cal)) $last_cal = date('Y-m-d');
        $due_date = trim((string)($post['due_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due_date)) {
            $due_date = date('Y-m-d', strtotime($last_cal . " +{$cal_freq} months"));
        }

        $msa_freq = max(0, intval($post['msa_freq_months'] ?? 12));
        $last_msa = trim((string)($post['last_msa_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $last_msa)) $last_msa = null;
        $next_msa = trim((string)($post['next_msa_due_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $next_msa)) {
            if ($msa_freq > 0) {
                $base_m = $last_msa ?: date('Y-m-d');
                $next_msa = date('Y-m-d', strtotime($base_m . " +{$msa_freq} months"));
            } else {
                $next_msa = null;
            }
        }

        $reading_type = (strcasecmp(trim((string)($post['reading_type'] ?? 'Variable')), 'Attribute') === 0) ? 'Attribute' : 'Variable';

        $data = array(
            'company_id'        => $cid,
            'instrument_code'   => $code,
            'instrument_name'   => $name,
            'reading_type'      => $reading_type,
            'department'        => trim((string)($post['department'] ?? 'QC Lab')) ?: 'QC Lab',
            'make_model'        => trim((string)($post['make_model'] ?? '')),
            'serial_no'         => trim((string)($post['serial_no'] ?? '')),
            'range_accuracy'    => trim((string)($post['range_accuracy'] ?? '')),
            'cal_agency'        => trim((string)($post['cal_agency'] ?? '')),
            'cert_no'           => trim((string)($post['cert_no'] ?? '')),
            'last_cal_date'     => $last_cal,
            'due_date'          => $due_date,
            'frequency_months'  => $cal_freq,
            'msa_freq_months'   => $msa_freq,
            'last_msa_date'     => $last_msa,
            'next_msa_due_date' => $next_msa,
            'status'            => 'Valid',
            'remarks'           => trim((string)($post['remarks'] ?? '')),
        );

        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_calibrations', $data);
        } else {
            $this->db->insert('erp_calibrations', $data);
            $id = intval($this->db->insert_id());
        }

        // Auto-sync MSA Reminder in `mom` (Meeting/list_mom Reminders)
        if ($next_msa) {
            $this->sync_msa_reminder($id, $code, $name, $reading_type, $next_msa);
        }
        // Keep ISO Calibration Register table (iso_calibration) synced for ISO prints & KPIs
        $this->sync_to_iso_calibration($id);

        return array('ok' => true, 'id' => $id, 'message' => 'Instrument & MSA schedule saved!');
    }

    public function log_msa_or_cal($post)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $inst_id = intval($post['instrument_id'] ?? 0);
        if ($inst_id <= 0) return array('ok' => false, 'message' => 'Invalid instrument.');

        $inst = $this->db->get_where('erp_calibrations', array('id' => $inst_id, 'company_id' => $cid))->row_array();
        if (empty($inst)) return array('ok' => false, 'message' => 'Instrument not found.');

        $test_date = trim((string)($post['test_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $test_date)) $test_date = date('Y-m-d');

        $test_type = trim((string)($post['test_type'] ?? 'MSA'));
        $reading_type = trim((string)($inst['reading_type'] ?? 'Variable')) ?: 'Variable';
        $result_status = trim((string)($post['result_status'] ?? 'Pass')) ?: 'Pass';
        $grr = ($post['grr_pct'] !== '' && $post['grr_pct'] !== null) ? round(floatval($post['grr_pct']), 2) : null;
        $kap = ($post['kappa_val'] !== '' && $post['kappa_val'] !== null) ? round(floatval($post['kappa_val']), 3) : null;
        $tested_by = trim((string)($post['tested_by'] ?? '')) ?: trim((string)($this->session->userdata('login_username') ?: 'QC'));
        $cert_no = trim((string)($post['cert_report_no'] ?? ''));
        $remarks = trim((string)($post['remarks'] ?? ''));

        $is_cal = (stripos($test_type, 'Calibration') !== false);
        $freq = $is_cal ? max(1, intval($inst['frequency_months'] ?? 12)) : max(1, intval($inst['msa_freq_months'] ?? 12));
        $next_due = trim((string)($post['next_due_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $next_due)) {
            $next_due = date('Y-m-d', strtotime($test_date . " +{$freq} months"));
        }

        // 1. Insert History Row
        $this->db->insert('erp_msa_history', array(
            'company_id'     => $cid,
            'instrument_id'  => $inst_id,
            'test_date'      => $test_date,
            'test_type'      => $test_type,
            'reading_type'   => $reading_type,
            'grr_pct'        => $grr,
            'kappa_val'      => $kap,
            'result_status'  => $result_status,
            'next_due_date'  => $next_due,
            'tested_by'      => $tested_by,
            'cert_report_no' => $cert_no,
            'remarks'        => $remarks,
        ));

        // 2. Auto-advance instrument's next due date + last result
        if ($is_cal) {
            $upd = array('last_cal_date' => $test_date, 'due_date' => $next_due);
            if ($cert_no !== '') $upd['cert_no'] = $cert_no;
            $this->db->where('id', $inst_id)->update('erp_calibrations', $upd);
            $this->sync_to_iso_calibration($inst_id);
        } else {
            $res_lbl = $result_status;
            if ($grr !== null) $res_lbl .= " (%GRR {$grr}%)";
            elseif ($kap !== null) $res_lbl .= " (Kappa {$kap})";
            $this->db->where('id', $inst_id)->update('erp_calibrations', array(
                'last_msa_date'     => $test_date,
                'next_msa_due_date' => $next_due,
                'last_msa_result'   => $res_lbl,
            ));
            // Auto-complete previous reminder & create next cycle reminder!
            $this->sync_msa_reminder($inst_id, $inst['instrument_code'], $inst['instrument_name'], $reading_type, $next_due, true);
        }

        return array(
            'ok'            => true,
            'next_due_date' => $next_due,
            'message'       => "{$test_type} recorded! Next due auto-set to " . date('d-m-Y', strtotime($next_due)),
        );
    }

    public function get_history($inst_id)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        return $this->db->query("
            SELECT * FROM erp_msa_history
            WHERE company_id = ? AND instrument_id = ?
            ORDER BY test_date DESC, id DESC
        ", array($cid, intval($inst_id)))->result_array();
    }

    public function delete_instrument($id)
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $row = $this->db->get_where('erp_calibrations', array('id' => intval($id), 'company_id' => $cid))->row_array();
        $this->db->where('id', intval($id))->where('company_id', $cid)->update('erp_calibrations', array('status' => 'Inactive'));
        if (!empty($row) && $this->db->table_exists('iso_calibration')) {
            $this->db->where('company_id', $cid)->where('equip_code', $row['instrument_code'])->delete('iso_calibration');
        }
        return array('ok' => true, 'message' => 'Instrument removed.');
    }

    private function sync_to_iso_calibration($inst_id)
    {
        if (!$this->db->table_exists('iso_calibration')) return;
        $cid = $this->cid();
        $r = $this->db->get_where('erp_calibrations', array('id' => intval($inst_id), 'company_id' => $cid))->row_array();
        if (empty($r)) return;
        $payload = array(
            'company_id'    => $cid,
            'equip_code'    => $r['instrument_code'],
            'equip_name'    => $r['instrument_name'],
            'make_model'    => $r['make_model'] ?? '',
            'serial_no'     => $r['serial_no'] ?? '',
            'range_lc'      => $r['range_accuracy'] ?? '',
            'location'      => $r['department'] ?: 'QC Lab',
            'calib_date'    => $r['last_cal_date'] ?: date('Y-m-d'),
            'freq_months'   => max(1, intval($r['frequency_months'] ?? 12)),
            'next_due_date' => $r['due_date'] ?: date('Y-m-d', strtotime('+12 months')),
            'agency'        => $r['cal_agency'] ?? '',
            'cert_no'       => $r['cert_no'] ?? '',
            'result_status' => 'Pass',
            'remarks'       => $r['remarks'] ?? '',
            'created_by'    => trim((string)($this->session->userdata('login_username') ?: 'System')),
        );
        $ex = $this->db->get_where('iso_calibration', array('company_id' => $cid, 'equip_code' => $r['instrument_code']))->row_array();
        if (!empty($ex)) {
            $this->db->where('id', intval($ex['id']))->update('iso_calibration', $payload);
        } else {
            $this->db->insert('iso_calibration', $payload);
        }
    }

    private function sync_msa_reminder($inst_id, $code, $name, $reading_type, $next_due_date, $close_prev = false)
    {
        if (!$this->db->table_exists('mom')) return;
        $cid = $this->cid();
        $tag = "[MSA-INST-{$inst_id}]";
        $today = date('Y-m-d');
        $user = trim((string)($this->session->userdata('login_username') ?: 'System'));

        if ($close_prev) {
            @$this->db->query(
                "UPDATE mom SET status = 'Completed', comp_date = ?, update_by = ?, update_date = ?
                 WHERE company_id = ? AND title LIKE ? AND COALESCE(status,'') NOT IN ('Completed','Done','Closed')",
                array($today, $user, $today, $cid, '%' . $tag . '%')
            );
        }

        $exists = $this->db->query(
            "SELECT mom_id FROM mom
             WHERE company_id = ? AND title LIKE ? AND target_date = ?
               AND COALESCE(status,'') NOT IN ('Completed','Done','Closed','Delete')
             LIMIT 1",
            array($cid, '%' . $tag . '%', $next_due_date)
        )->row_array();
        if (!empty($exists)) return;

        $title = "MSA Test Due: {$name} ({$code}) - {$reading_type} {$tag}";
        $review = "Auto-scheduled MSA ({$reading_type}) reminder for {$name} ({$code}). Open Maintenance -> Instruments & MSA to log check.";

        $row = array(
            'company_id'     => $cid,
            'entry_type'     => 'Reminder',
            'title'          => $title,
            'department'     => 'Maintenance / QC',
            'entry_date'     => $today,
            'chair_person'   => $user,
            'participants'   => 'QC / Maintenance',
            'review'         => $review,
            'current_status' => 'Scheduled',
            'action_taken'   => '',
            'resp'           => 'QC / Maintenance',
            'target_date'    => $next_due_date,
            'reminder_time'  => '09:00',
            'comp_date'      => '0000-00-00',
            'status'         => 'Pending',
            'md_review'      => '',
            'priority'       => 2,
            'priority_label' => 'High',
            'save_by'        => $user,
            'save_date'      => $today,
            'update_by'      => $user,
            'update_date'    => $today,
        );
        @$this->db->insert('mom', $row);
    }
}
