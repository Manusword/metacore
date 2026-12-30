<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore Industries — Unified Mobile App & Factory IoT Device REST API v1 Model
 * Domain: Wire Rope & Strand Manufacturing ERP
 *
 * Capabilities:
 * - True Hardware/Mobile Idempotency (`erp_api_idempotency` keyed by `(company_id, event_uid)`)
 * - Factory IoT Hardware Telemetry & ERP Sync (`erp_iot_events`, `erp_iot_scale_live`, `erp_iot_plc_shifts`):
 *     * Digital Weighing Scales -> live weight cache + auto-sync undispatched `qc_test1.coil_weight`
 *     * Tubular Strander / Buncher / Rope Closer PLCs -> live shift counter + `commit_shift` -> `production_entry`
 *     * Modbus Smart Energy Meters -> direct `energy_gate_reading` kWh / kVAh / PF / Cost sync
 *     * 2D QR / Barcode Guns -> FG Spool & 8-stage Finish-to-RM Traceability lookup
 * - Mobile App Backend:
 *     * Owner Executive Dashboard, DWM Checklist & Toggle, PO/Indent Approvals (PO approve -> stage='4', reject -> stage='3'),
 *       RM/WIP/FG Stock, Shop-Floor Production, Spool QC, Dispatch Bay Scan, HR Attendance
 */
class Apimodel extends CI_Model
{
    private static $schema_ready = false;
    private $active_cid = 0;

    public function set_active_cid($cid)
    {
        $this->active_cid = max(0, intval($cid));
    }

    public function cid()
    {
        if ($this->active_cid > 0) {
            return $this->active_cid;
        }
        if (!empty($_SESSION['company_id']) && intval($_SESSION['company_id']) > 0) {
            return intval($_SESSION['company_id']);
        }
        $c = isset($this->session) ? intval($this->session->userdata('company_id')) : 0;
        return $c > 0 ? $c : 1;
    }

    private function safe_str($v, $default = '')
    {
        if ($v === null || is_array($v) || is_object($v)) return $default;
        $s = trim((string)$v);
        return $s !== '' ? $s : $default;
    }

    private function safe_num($v, $default = 0.0)
    {
        if ($v === null || $v === '' || is_array($v)) return (float)$default;
        if (is_string($v)) {
            $v = str_replace(array(',', '₹', 'Rs.', 'Rs', 'Kg', 'kg', ' '), '', $v);
        }
        return is_numeric($v) ? (float)$v : (float)$default;
    }

    private function safe_bool($v, $default = false)
    {
        if ($v === null || $v === '') return (bool)$default;
        if (is_bool($v)) return $v;
        if (is_numeric($v)) return intval($v) !== 0;
        $s = strtolower(trim((string)$v));
        if (in_array($s, array('true', 'yes', 'y', 'on', 'stable', '1'), true)) return true;
        if (in_array($s, array('false', 'no', 'n', 'off', 'unstable', '0'), true)) return false;
        return (bool)$default;
    }

    private function safe_date($v, $default = '')
    {
        $s = trim((string)($v ?? ''));
        if ($s === '') return $default !== '' ? $default : date('Y-m-d');
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $s, $m)) {
            $s = $m[3] . '-' . str_pad($m[2], 2, '0', STR_PAD_LEFT) . '-' . str_pad($m[1], 2, '0', STR_PAD_LEFT);
        }
        $ts = strtotime($s);
        return $ts ? date('Y-m-d', $ts) : ($default !== '' ? $default : date('Y-m-d'));
    }

    /* =====================================================================
     * 1. AUTO-SCHEMA INITIALIZATION & COMPANY PROFILE (`company` TABLE)
     * ===================================================================== */
    public function ensure_tables()
    {
        if (self::$schema_ready) {
            return true;
        }
        self::$schema_ready = true;

        $ddl = array(
            "CREATE TABLE IF NOT EXISTS erp_api_idempotency (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                event_uid VARCHAR(120) NOT NULL,
                endpoint VARCHAR(120) NOT NULL DEFAULT '',
                device_id VARCHAR(80) NOT NULL DEFAULT '',
                request_hash VARCHAR(64) NOT NULL DEFAULT '',
                http_status SMALLINT NOT NULL DEFAULT 200,
                response_json LONGTEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_api_idem (company_id, event_uid),
                INDEX idx_idem_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_iot_events (
                id BIGINT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                event_uid VARCHAR(120) NOT NULL DEFAULT '',
                device_type VARCHAR(40) NOT NULL DEFAULT 'IOT',
                device_id VARCHAR(80) NOT NULL DEFAULT '',
                endpoint VARCHAR(100) NOT NULL DEFAULT '',
                ref_type VARCHAR(40) NOT NULL DEFAULT '',
                ref_code VARCHAR(100) NOT NULL DEFAULT '',
                numeric_val DECIMAL(14,3) NOT NULL DEFAULT 0.000,
                unit VARCHAR(20) NOT NULL DEFAULT '',
                status_flag VARCHAR(30) NOT NULL DEFAULT 'OK',
                payload_json LONGTEXT,
                actor VARCHAR(80) NOT NULL DEFAULT '',
                ip_addr VARCHAR(50) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_iot_co_time (company_id, created_at),
                INDEX idx_iot_dev (company_id, device_type, device_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_iot_scale_live (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                scale_id VARCHAR(80) NOT NULL,
                location_dept VARCHAR(60) NOT NULL DEFAULT 'QC / Packing',
                gross_wt_kg DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                tare_wt_kg DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                net_wt_kg DECIMAL(12,3) NOT NULL DEFAULT 0.000,
                unit VARCHAR(10) NOT NULL DEFAULT 'Kg',
                is_stable TINYINT(1) NOT NULL DEFAULT 1,
                ref_type VARCHAR(40) NOT NULL DEFAULT '',
                ref_code VARCHAR(100) NOT NULL DEFAULT '',
                synced_spool_id INT NOT NULL DEFAULT 0,
                event_uid VARCHAR(120) NOT NULL DEFAULT '',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_scale_co (company_id, scale_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS erp_iot_plc_shifts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                device_id VARCHAR(80) NOT NULL DEFAULT '',
                mc_id INT NOT NULL DEFAULT 0,
                machine_name VARCHAR(120) NOT NULL DEFAULT '',
                entry_date DATE NOT NULL,
                shift VARCHAR(5) NOT NULL DEFAULT 'A',
                plan_id INT NOT NULL DEFAULT 0,
                product_id INT NOT NULL DEFAULT 0,
                spec_label VARCHAR(180) NOT NULL DEFAULT '',
                machine_state VARCHAR(30) NOT NULL DEFAULT 'RUNNING',
                rpm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                line_speed_mpm DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                length_mtr DECIMAL(14,2) NOT NULL DEFAULT 0.00,
                weight_kg DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                spools_done INT NOT NULL DEFAULT 0,
                wire_breaks INT NOT NULL DEFAULT 0,
                run_minutes DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                down_minutes DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                committed_entry_id INT NOT NULL DEFAULT 0,
                pulse_count INT NOT NULL DEFAULT 1,
                last_event_uid VARCHAR(120) NOT NULL DEFAULT '',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_plc_mc_shift (company_id, mc_id, entry_date, shift),
                INDEX idx_plc_dev (company_id, device_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );

        foreach ($ddl as $sql) {
            $this->db->query($sql);
        }
        return true;
    }

    public function get_company_info($company_id = 0)
    {
        $cid = $company_id > 0 ? intval($company_id) : $this->cid();
        $row = array();
        if ($this->db->table_exists('company')) {
            $row = $this->db->select('company_id, full_name, short_name, city, state, gstno, po_approval_limit_amt_for_gm, po_expire_after_days, fin_year')
                ->from('company')
                ->where('company_id', $cid)
                ->get()
                ->row_array() ?: array();
        }
        $full = trim((string)($row['full_name'] ?? ''));
        $short = trim((string)($row['short_name'] ?? ''));
        return array(
            'company_id'          => $cid,
            'full_name'           => $full !== '' ? $full : ($short !== '' ? $short : 'Metalcore Industries'),
            'short_name'          => $short !== '' ? $short : 'Metalcore',
            'city'                => trim((string)($row['city'] ?? '')),
            'state'               => trim((string)($row['state'] ?? '')),
            'gstno'               => trim((string)($row['gstno'] ?? '')),
            'po_gm_limit_amt'     => floatval($row['po_approval_limit_amt_for_gm'] ?? 0),
            'po_expire_days'      => intval($row['po_expire_after_days'] ?? 30) ?: 30,
            'fin_year'            => trim((string)($row['fin_year'] ?? date('Y'))),
        );
    }

    /* =====================================================================
     * 2. TRUE IDEMPOTENCY ENGINE & TELEMETRY LOGGER
     * ===================================================================== */
    public function get_idempotent_response($company_id, $event_uid)
    {
        $this->ensure_tables();
        $cid = intval($company_id) > 0 ? intval($company_id) : $this->cid();
        $uid = substr(trim((string)$event_uid), 0, 120);
        if ($uid === '') return null;
        return $this->db->get_where('erp_api_idempotency', array(
            'company_id' => $cid,
            'event_uid'  => $uid,
        ))->row_array() ?: null;
    }

    public function save_idempotent_response($company_id, $event_uid, $endpoint, $device_id, $request_hash, $http_status, $envelope)
    {
        $this->ensure_tables();
        $cid = intval($company_id) > 0 ? intval($company_id) : $this->cid();
        $uid = substr(trim((string)$event_uid), 0, 120);
        if ($uid === '') return false;
        $json = is_string($envelope) ? $envelope : json_encode($envelope, JSON_UNESCAPED_UNICODE);
        $now  = date('Y-m-d H:i:s');
        $this->db->query("
            INSERT INTO erp_api_idempotency
                (company_id, event_uid, endpoint, device_id, request_hash, http_status, response_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                http_status = VALUES(http_status)
        ", array(
            $cid,
            $uid,
            substr((string)$endpoint, 0, 120),
            substr((string)$device_id, 0, 80),
            substr((string)$request_hash, 0, 64),
            intval($http_status) ?: 200,
            $json,
            $now,
        ));
        return true;
    }

    public function log_iot_event($info)
    {
        $this->ensure_tables();
        $row = array(
            'company_id'   => intval($info['company_id'] ?? $this->cid()),
            'event_uid'    => substr($this->safe_str($info['event_uid'] ?? ''), 0, 120),
            'device_type'  => substr($this->safe_str($info['device_type'] ?? 'IOT', 'IOT'), 0, 40),
            'device_id'    => substr($this->safe_str($info['device_id'] ?? ''), 0, 80),
            'endpoint'     => substr($this->safe_str($info['endpoint'] ?? ''), 0, 100),
            'ref_type'     => substr($this->safe_str($info['ref_type'] ?? ''), 0, 40),
            'ref_code'     => substr($this->safe_str($info['ref_code'] ?? ''), 0, 100),
            'numeric_val'  => round($this->safe_num($info['numeric_val'] ?? 0), 3),
            'unit'         => substr($this->safe_str($info['unit'] ?? ''), 0, 20),
            'status_flag'  => substr($this->safe_str($info['status_flag'] ?? 'OK', 'OK'), 0, 30),
            'payload_json' => is_string($info['payload'] ?? null) ? $info['payload'] : json_encode($info['payload'] ?? array(), JSON_UNESCAPED_UNICODE),
            'actor'        => substr($this->safe_str($info['actor'] ?? 'IoT'), 0, 80),
            'ip_addr'      => substr($this->safe_str($info['ip_addr'] ?? ''), 0, 50),
            'created_at'   => date('Y-m-d H:i:s'),
        );
        $this->db->insert('erp_iot_events', $row);
        return intval($this->db->insert_id());
    }

    /* =====================================================================
     * 3. FACTORY IoT HARDWARE ENDPOINTS
     * ===================================================================== */

    /**
     * POST /api/v1/iot/scale/weight
     * Live digital weighing scale push (auto-updates undispatched qc_test1.coil_weight if ref_type='spool' & is_stable=true).
     */
    public function push_scale_weight($p, $actor = 'IoT Scale', $event_uid = '', $ip = '')
    {
        $this->ensure_tables();
        $cid      = $this->cid();
        $scale_id = $this->safe_str($p['scale_id'] ?? ($p['device_id'] ?? 'SCALE-01'), 'SCALE-01');
        $dept     = $this->safe_str($p['location_dept'] ?? ($p['department'] ?? 'QC / Packing'), 'QC / Packing');
        $raw_unit = strtolower($this->safe_str($p['unit'] ?? 'Kg', 'Kg'));
        $is_gram  = in_array($raw_unit, array('g', 'gm', 'gram', 'grams'), true);
        $div      = $is_gram ? 1000.0 : 1.0;

        $tare  = round(max(0.0, $this->safe_num($p['tare_wt_kg'] ?? ($p['tare_weight'] ?? ($p['tare'] ?? 0))) / $div), 3);
        $gross = round(max(0.0, $this->safe_num($p['gross_wt_kg'] ?? ($p['gross_weight'] ?? ($p['gross'] ?? 0))) / $div), 3);
        $net   = round(max(0.0, $this->safe_num($p['net_wt_kg'] ?? ($p['weight_kg'] ?? ($p['weight'] ?? 0))) / $div), 3);

        if ($net <= 0 && $gross > 0) {
            $net = round(max(0.0, $gross - $tare), 3);
        } elseif ($gross <= 0 && $net > 0) {
            $gross = round($net + $tare, 3);
        }

        if ($net <= 0 && $gross <= 0) {
            return array('ok' => false, 'error' => 'weight_kg / net_wt_kg must be > 0.', 'status' => 422);
        }

        $is_stable = $this->safe_bool($p['is_stable'] ?? true, true);
        $ref_type  = strtolower($this->safe_str($p['ref_type'] ?? ''));
        $ref_code  = $this->safe_str($p['ref_code'] ?? ($p['coil_no'] ?? ($p['spool_no'] ?? '')));
        if ($ref_type === '' && (!empty($p['coil_no']) || !empty($p['spool_no']))) {
            $ref_type = 'spool';
        }

        $spool_sync = array('attempted' => false, 'synced' => false);
        $synced_spool_id = 0;

        // Auto-update undispatched FG spool weight when ref_type='spool' and scale reading is stable
        if ($ref_type === 'spool' && $is_stable && $net > 0 && $ref_code !== '') {
            $spool_sync['attempted'] = true;
            $spool_sync['ref_code']  = $ref_code;
            $this->load->model('Plantopsmodel');
            $sp = $this->Plantopsmodel->lookup_spool_by_code($ref_code);
            if ($sp) {
                $disp_id = intval($sp['dispatch_id'] ?? 0);
                if ($disp_id > 0) {
                    $spool_sync['reason'] = "Spool {$sp['coil_no']} is already dispatched (Dispatch #{$disp_id}) — weight locked.";
                } else {
                    $sp_id   = intval($sp['id']);
                    $old_wt  = floatval($sp['coil_weight'] ?? 0);
                    $new_wt  = round($net, 2);
                    $now_ts  = date('Y-m-d H:i:s');
                    $this->db->where('id', $sp_id)->update('qc_test1', array(
                        'coil_weight' => $new_wt,
                        'update_by'   => $actor,
                        'update_date' => $now_ts,
                    ));
                    // Recalculate parent qc_log_test total_weight_kg
                    $log_id = intval($sp['qc_log_test_id'] ?? 0);
                    if ($log_id > 0 && $this->db->table_exists('qc_log_test')) {
                        $sum_row = $this->db->query("SELECT COALESCE(SUM(coil_weight), 0) AS wt FROM qc_test1 WHERE qc_log_test_id = ?", array($log_id))->row_array();
                        $this->db->where('id', $log_id)->update('qc_log_test', array(
                            'total_weight_kg' => round(floatval($sum_row['wt'] ?? 0), 2),
                            'update_by'       => $actor,
                            'update_date'     => $now_ts,
                        ));
                    }
                    $synced_spool_id = $sp_id;
                    $spool_sync = array(
                        'attempted'     => true,
                        'synced'        => true,
                        'spool_id'      => $sp_id,
                        'coil_no'       => $sp['coil_no'],
                        'qc_batch_no'   => $sp['qc_batch_no'] ?? '',
                        'product_name'  => $sp['product_name'] ?? '',
                        'old_weight_kg' => $old_wt,
                        'new_weight_kg' => $new_wt,
                    );
                }
            } else {
                $spool_sync['reason'] = "No undispatched QC spool found matching '{$ref_code}' (live scale weight still cached).";
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->query("
            INSERT INTO erp_iot_scale_live
                (company_id, scale_id, location_dept, gross_wt_kg, tare_wt_kg, net_wt_kg, unit, is_stable, ref_type, ref_code, synced_spool_id, event_uid, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, 'Kg', ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                location_dept   = VALUES(location_dept),
                gross_wt_kg     = VALUES(gross_wt_kg),
                tare_wt_kg      = VALUES(tare_wt_kg),
                net_wt_kg       = VALUES(net_wt_kg),
                unit            = 'Kg',
                is_stable       = VALUES(is_stable),
                ref_type        = VALUES(ref_type),
                ref_code        = VALUES(ref_code),
                synced_spool_id = VALUES(synced_spool_id),
                event_uid       = VALUES(event_uid),
                updated_at      = VALUES(updated_at)
        ", array(
            $cid, substr($scale_id, 0, 80), substr($dept, 0, 60),
            $gross, $tare, $net, $is_stable ? 1 : 0,
            substr($ref_type, 0, 40), substr($ref_code, 0, 100),
            $synced_spool_id, substr((string)$event_uid, 0, 120), $now
        ));

        $ev_id = $this->log_iot_event(array(
            'company_id'  => $cid,
            'event_uid'   => $event_uid,
            'device_type' => 'SCALE',
            'device_id'   => $scale_id,
            'endpoint'    => '/api/v1/iot/scale/weight',
            'ref_type'    => $ref_type,
            'ref_code'    => $ref_code,
            'numeric_val' => $net,
            'unit'        => 'Kg',
            'status_flag' => $is_stable ? ($synced_spool_id > 0 ? 'SYNCED_SPOOL' : 'STABLE') : 'UNSTABLE',
            'payload'     => $p,
            'actor'       => $actor,
            'ip_addr'     => $ip,
        ));

        return array(
            'ok'      => true,
            'message' => "Scale {$scale_id} reading {$net} Kg (" . ($is_stable ? 'Stable' : 'Unstable') . ") recorded" . ($synced_spool_id > 0 ? " & synced to Spool #{$synced_spool_id}" : '') . '.',
            'data'    => array(
                'event_id'      => $ev_id,
                'scale_id'      => $scale_id,
                'location_dept' => $dept,
                'gross_wt_kg'   => $gross,
                'tare_wt_kg'    => $tare,
                'net_wt_kg'     => $net,
                'unit'          => 'Kg',
                'is_stable'     => $is_stable,
                'ref_type'      => $ref_type,
                'ref_code'      => $ref_code,
                'spool_sync'    => $spool_sync,
                'updated_at'    => $now,
            ),
        );
    }

    /**
     * GET /api/v1/iot/scale/latest
     */
    public function get_scale_latest($scale_id = '')
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $sid = trim((string)$scale_id);
        if ($sid !== '') {
            $rows = $this->db->query("SELECT * FROM erp_iot_scale_live WHERE company_id = ? AND scale_id = ? LIMIT 1", array($cid, $sid))->result_array();
        } else {
            $rows = $this->db->query("SELECT * FROM erp_iot_scale_live WHERE company_id = ? ORDER BY updated_at DESC LIMIT 20", array($cid))->result_array();
        }
        $now_ts = time();
        foreach ($rows as &$r) {
            $age = max(0, $now_ts - intval(strtotime($r['updated_at'])));
            $r['gross_wt_kg']     = floatval($r['gross_wt_kg']);
            $r['tare_wt_kg']      = floatval($r['tare_wt_kg']);
            $r['net_wt_kg']       = floatval($r['net_wt_kg']);
            $r['is_stable']       = intval($r['is_stable']) === 1;
            $r['synced_spool_id'] = intval($r['synced_spool_id']);
            $r['age_seconds']     = $age;
            $r['is_fresh']        = ($age <= 60);
        }
        unset($r);

        return array(
            'count'  => count($rows),
            'latest' => !empty($rows) ? $rows[0] : null,
            'scales' => $rows,
        );
    }

    /**
     * POST /api/v1/iot/plc/pulse
     * Strander / Double-Twist Buncher / Rope Closer PLC telemetry & shift counter.
     * When commit_shift=true, auto-logs `production_entry` via `Aimodel::execute_action`.
     */
    public function push_plc_pulse($p, $actor = 'IoT PLC', $event_uid = '', $ip = '')
    {
        $this->ensure_tables();
        $this->load->model('Aimodel');
        $cid = $this->cid();
        $this->Aimodel->set_active_cid($cid);

        $mc_input = $p['mc_id'] ?? ($p['machine_name'] ?? ($p['machine'] ?? ''));
        $mc = $this->Aimodel->resolve_machine($mc_input);
        if (!$mc) {
            return array('ok' => false, 'error' => 'Machine not found in ERP machine_list. Pass valid mc_id or machine_name (e.g. "165/6 TS-01").', 'status' => 422);
        }

        $device_id = $this->safe_str($p['device_id'] ?? ('PLC-MC-' . intval($mc['mc_id'])));
        $dt        = $this->safe_date($p['entry_date'] ?? '', date('Y-m-d'));
        $hr        = intval(date('G'));
        $def_shift = ($hr >= 8 && $hr < 20) ? 'A' : 'B';
        $shift     = strtoupper($this->safe_str($p['shift'] ?? $def_shift, $def_shift));
        if ($shift === 'DAY') $shift = 'A';
        if ($shift === 'NIGHT') $shift = 'B';
        if (!in_array($shift, array('A', 'B', 'C'), true)) $shift = 'A';

        $plan = $this->Aimodel->resolve_plan($p['plan_id'] ?? ($p['plan_code'] ?? ''));
        $prod = $this->Aimodel->resolve_product($p['product_id'] ?? ($p['product_name'] ?? ($plan ? $plan['out_product_id'] : '')));
        if (!$plan && $this->db->table_exists('production_plan')) {
            // Auto-attach active running/planned plan on this machine if not explicitly sent
            $plan = $this->db->query("
                SELECT * FROM production_plan
                WHERE mc_id = ? AND status NOT IN ('Completed', 'Cancelled')
                ORDER BY FIELD(status, 'Running', 'Planned'), plan_id DESC LIMIT 1
            ", array((string)$mc['mc_id']))->row_array();
            if ($plan && !$prod && intval($plan['out_product_id']) > 0) {
                $prod = $this->Aimodel->resolve_product(intval($plan['out_product_id']));
            }
        }

        $ex = $this->db->get_where('erp_iot_plc_shifts', array(
            'company_id' => $cid,
            'mc_id'      => intval($mc['mc_id']),
            'entry_date' => $dt,
            'shift'      => $shift,
        ))->row_array();

        $is_delta = (strtolower($this->safe_str($p['counter_mode'] ?? '')) === 'delta')
            || isset($p['delta_length_mtr'])
            || isset($p['delta_weight_kg']);

        if ($is_delta && $ex) {
            $len_mtr = round(floatval($ex['length_mtr']) + max(0.0, $this->safe_num($p['delta_length_mtr'] ?? ($p['length_mtr'] ?? 0))), 2);
            $wt_kg   = round(floatval($ex['weight_kg']) + max(0.0, $this->safe_num($p['delta_weight_kg'] ?? ($p['weight_kg'] ?? 0))), 2);
            $spools  = intval($ex['spools_done']) + max(0, intval($p['delta_spools'] ?? ($p['spools_done'] ?? 0)));
            $breaks  = intval($ex['wire_breaks']) + max(0, intval($p['delta_wire_breaks'] ?? ($p['wire_breaks'] ?? 0)));
            $run_m   = round(floatval($ex['run_minutes']) + max(0.0, $this->safe_num($p['delta_run_minutes'] ?? ($p['run_minutes'] ?? 0))), 2);
            $down_m  = round(floatval($ex['down_minutes']) + max(0.0, $this->safe_num($p['delta_down_minutes'] ?? ($p['down_minutes'] ?? 0))), 2);
        } else {
            $len_mtr = round(max(0.0, $this->safe_num($p['length_mtr'] ?? ($p['delta_length_mtr'] ?? ($ex['length_mtr'] ?? 0)))), 2);
            $wt_kg   = round(max(0.0, $this->safe_num($p['weight_kg'] ?? ($p['delta_weight_kg'] ?? ($ex['weight_kg'] ?? 0)))), 2);
            $spools  = max(0, intval($p['spools_done'] ?? ($p['no_of_spools'] ?? ($p['delta_spools'] ?? ($ex['spools_done'] ?? 0)))));
            $breaks  = max(0, intval($p['wire_breaks'] ?? ($ex['wire_breaks'] ?? 0)));
            $run_m   = round(max(0.0, $this->safe_num($p['run_minutes'] ?? ($ex['run_minutes'] ?? 0))), 2);
            $down_m  = round(max(0.0, $this->safe_num($p['down_minutes'] ?? ($ex['down_minutes'] ?? 0))), 2);
        }

        $state = strtoupper($this->safe_str($p['machine_state'] ?? ($p['state'] ?? 'RUNNING'), 'RUNNING'));
        $rpm   = round(max(0.0, $this->safe_num($p['rpm'] ?? ($ex['rpm'] ?? 0))), 2);
        $speed = round(max(0.0, $this->safe_num($p['line_speed_mpm'] ?? ($ex['line_speed_mpm'] ?? 0))), 2);
        $spec  = $prod ? $prod['name'] : ($plan ? $plan['spec_label'] : $this->safe_str($p['spec_label'] ?? ($ex['spec_label'] ?? 'Wire Strand / Rope')));
        $pid   = $prod ? intval($prod['product_id']) : intval($ex['product_id'] ?? 0);
        $plid  = $plan ? intval($plan['plan_id']) : intval($ex['plan_id'] ?? 0);
        $pulses = ($ex ? intval($ex['pulse_count']) : 0) + 1;
        $committed_id = $ex ? intval($ex['committed_entry_id']) : 0;
        $now = date('Y-m-d H:i:s');

        $row_data = array(
            'company_id'         => $cid,
            'device_id'          => substr($device_id, 0, 80),
            'mc_id'              => intval($mc['mc_id']),
            'machine_name'       => substr((string)$mc['name'], 0, 120),
            'entry_date'         => $dt,
            'shift'              => $shift,
            'plan_id'            => $plid,
            'product_id'         => $pid,
            'spec_label'         => substr($spec, 0, 180),
            'machine_state'      => substr($state, 0, 30),
            'rpm'                => $rpm,
            'line_speed_mpm'     => $speed,
            'length_mtr'         => $len_mtr,
            'weight_kg'          => $wt_kg,
            'spools_done'        => $spools,
            'wire_breaks'        => $breaks,
            'run_minutes'        => $run_m,
            'down_minutes'       => $down_m,
            'committed_entry_id' => $committed_id,
            'pulse_count'        => $pulses,
            'last_event_uid'     => substr((string)$event_uid, 0, 120),
            'updated_at'         => $now,
        );

        if ($ex) {
            $this->db->where('id', $ex['id'])->update('erp_iot_plc_shifts', $row_data);
            $plc_row_id = intval($ex['id']);
        } else {
            $this->db->insert('erp_iot_plc_shifts', $row_data);
            $plc_row_id = intval($this->db->insert_id());
        }

        $commit_info = array('requested' => false, 'committed' => false);
        if ($this->safe_bool($p['commit_shift'] ?? false, false)) {
            $commit_info['requested'] = true;
            if ($committed_id > 0) {
                $commit_info['already_committed']   = true;
                $commit_info['production_entry_id'] = $committed_id;
            } else {
                // Ensure a fallback FG product if neither plan nor product was resolved yet
                if ($pid <= 0 && $plid <= 0) {
                    $fg_fallback = $this->db->query("SELECT product_id, name FROM product WHERE status = 'Active' ORDER BY FIELD(product_type, 'FG', 'WIP', 'RM'), product_id ASC LIMIT 1")->row_array();
                    if ($fg_fallback) {
                        $pid  = intval($fg_fallback['product_id']);
                        $spec = $fg_fallback['name'];
                    }
                }
                $prod_payload = array(
                    'mc_id'         => intval($mc['mc_id']),
                    'plan_id'       => $plid,
                    'product_id'    => $pid,
                    'product_name'  => $spec,
                    'entry_date'    => $dt,
                    'shift'         => $shift,
                    'total_qty'     => $wt_kg,
                    'qty_in_meter'  => $len_mtr > 0 ? $len_mtr : round($wt_kg * 85, 0),
                    'no_of_spools'  => max(1, $spools),
                    'down_time'     => round($down_m / 60.0, 2),
                    'scrap_qty'     => $this->safe_num($p['scrap_qty'] ?? 0),
                    'stock_target'  => $this->safe_str($p['stock_target'] ?? 'FG', 'FG'),
                    'operator_id'   => $this->safe_str($p['operator_id'] ?? ($p['operator_code'] ?? '')),
                    'remarks'       => "Auto-committed by IoT PLC {$device_id} ({$pulses} pulses, {$breaks} wire breaks)",
                );
                $act_res = $this->Aimodel->execute_action('create_production_entry', $prod_payload, 'commit', 'IoT PLC Gateway', $actor);
                if (!empty($act_res['ok']) && intval($act_res['record_id'] ?? 0) > 0) {
                    $committed_id = intval($act_res['record_id']);
                    $this->db->where('id', $plc_row_id)->update('erp_iot_plc_shifts', array('committed_entry_id' => $committed_id));
                    $commit_info = array(
                        'requested'           => true,
                        'committed'           => true,
                        'production_entry_id' => $committed_id,
                        'summary'             => $act_res['summary'] ?? '',
                    );
                } else {
                    $commit_info = array(
                        'requested' => true,
                        'committed' => false,
                        'error'     => $act_res['error'] ?? 'Could not commit shift to production_entry.',
                    );
                }
            }
        }

        $ev_id = $this->log_iot_event(array(
            'company_id'  => $cid,
            'event_uid'   => $event_uid,
            'device_type' => 'PLC',
            'device_id'   => $device_id,
            'endpoint'    => '/api/v1/iot/plc/pulse',
            'ref_type'    => 'machine',
            'ref_code'    => (string)$mc['name'],
            'numeric_val' => $len_mtr > 0 ? $len_mtr : $wt_kg,
            'unit'        => $len_mtr > 0 ? 'mtr' : 'Kg',
            'status_flag' => !empty($commit_info['committed']) ? 'COMMITTED_SHIFT' : $state,
            'payload'     => $p,
            'actor'       => $actor,
            'ip_addr'     => $ip,
        ));

        $row_data['id']                 = $plc_row_id;
        $row_data['committed_entry_id'] = $committed_id;

        return array(
            'ok'      => true,
            'message' => "PLC pulse #{$pulses} recorded for {$mc['name']} ({$dt} Shift {$shift}: {$wt_kg} Kg, {$len_mtr} m, {$state})" . (!empty($commit_info['committed']) ? " — Committed Production Run #{$committed_id}!" : '.'),
            'data'    => array(
                'event_id'     => $ev_id,
                'plc_shift'    => $row_data,
                'shift_commit' => $commit_info,
            ),
        );
    }

    /**
     * POST /api/v1/iot/energy/meter
     * Modbus / Smart Energy Meter push directly into `energy_gate_reading`.
     */
    public function push_energy_meter($p, $actor = 'IoT Energy Meter', $event_uid = '', $ip = '')
    {
        $this->ensure_tables();
        $cid        = $this->cid();
        $meter_name = $this->safe_str($p['meter_name'] ?? ($p['device_name'] ?? 'Main Gate Meter (Grid)'), 'Main Gate Meter (Grid)');
        $device_id  = $this->safe_str($p['device_id'] ?? 'METER-GATE-01', 'METER-GATE-01');
        $dt         = $this->safe_date($p['reading_date'] ?? '', date('Y-m-d'));
        $tm         = $this->safe_str($p['reading_time'] ?? date('H:i'), date('H:i'));
        $curr_kwh   = round($this->safe_num($p['curr_kwh'] ?? ($p['kwh'] ?? 0)), 2);

        if ($curr_kwh <= 0) {
            return array('ok' => false, 'error' => 'curr_kwh (cumulative meter kWh reading) must be > 0.', 'status' => 422);
        }

        $last = $this->db->query("
            SELECT id, reading_date, curr_kwh, curr_kvah, rate_per_unit
            FROM energy_gate_reading
            WHERE company_id = ? AND meter_name = ? AND reading_date <= ?
            ORDER BY reading_date DESC, id DESC LIMIT 1
        ", array($cid, $meter_name, $dt))->row_array();

        $prev_kwh = isset($p['prev_kwh']) && $this->safe_num($p['prev_kwh']) > 0
            ? round($this->safe_num($p['prev_kwh']), 2)
            : ($last ? floatval($last['curr_kwh']) : $curr_kwh);

        if ($curr_kwh < $prev_kwh && !$this->safe_bool($p['meter_reset'] ?? false, false)) {
            return array(
                'ok'     => false,
                'error'  => "curr_kwh ({$curr_kwh}) cannot be less than previous reading ({$prev_kwh}) on {$meter_name}. Pass meter_reset=true if physical meter was replaced.",
                'status' => 422,
            );
        }

        $mf         = max(0.01, round($this->safe_num($p['multiplying_factor'] ?? 1.0, 1.0), 2));
        $units_kwh  = round(max(0.0, ($curr_kwh - $prev_kwh) * $mf), 2);
        $curr_kvah  = round($this->safe_num($p['curr_kvah'] ?? ($p['kvah'] ?? 0)), 2);
        $prev_kvah  = isset($p['prev_kvah']) && $this->safe_num($p['prev_kvah']) > 0
            ? round($this->safe_num($p['prev_kvah']), 2)
            : ($last && floatval($last['curr_kvah'] ?? 0) > 0 ? floatval($last['curr_kvah']) : ($curr_kvah > 0 ? $curr_kvah : 0.0));
        $units_kvah = ($curr_kvah > 0 && $curr_kvah >= $prev_kvah) ? round(($curr_kvah - $prev_kvah) * $mf, 2) : 0.0;

        $pf = $this->safe_num($p['power_factor'] ?? ($p['pf'] ?? 0));
        if ($pf <= 0) {
            $pf = ($units_kvah > 0 && $units_kwh > 0) ? round(min(1.0, max(0.5, $units_kwh / $units_kvah)), 3) : 0.980;
        } else {
            $pf = round(min(1.0, max(0.1, $pf)), 3);
        }

        $rate = $this->safe_num($p['rate_per_unit'] ?? 0);
        if ($rate <= 0) {
            $rate = ($last && floatval($last['rate_per_unit']) > 0) ? floatval($last['rate_per_unit']) : 8.50;
        }
        $total_cost = round($units_kwh * $rate, 2);
        $now        = date('Y-m-d H:i:s');

        $ins = array(
            'company_id'         => $cid,
            'reading_date'       => $dt,
            'reading_time'       => substr($tm, 0, 20),
            'meter_name'         => substr($meter_name, 0, 90),
            'prev_kwh'           => $prev_kwh,
            'curr_kwh'           => $curr_kwh,
            'multiplying_factor' => $mf,
            'units_kwh'          => $units_kwh,
            'prev_kvah'          => $prev_kvah,
            'curr_kvah'          => $curr_kvah,
            'units_kvah'         => $units_kvah,
            'power_factor'       => $pf,
            'max_demand_kva'     => round($this->safe_num($p['max_demand_kva'] ?? ($p['demand_kva'] ?? 0)), 2),
            'dg_hours'           => round($this->safe_num($p['dg_hours'] ?? 0), 2),
            'dg_units_kwh'       => round($this->safe_num($p['dg_units_kwh'] ?? 0), 2),
            'dg_diesel_ltr'      => round($this->safe_num($p['dg_diesel_ltr'] ?? 0), 2),
            'rate_per_unit'      => $rate,
            'total_cost'         => $total_cost,
            'recorded_by'        => substr($actor, 0, 100),
            'remarks'            => $this->safe_str($p['remarks'] ?? "IoT Smart Meter Push ({$device_id})"),
            'save_by'            => substr($actor, 0, 100),
            'save_date'          => $now,
            'update_by'          => substr($actor, 0, 100),
            'update_date'        => $now,
        );
        // Filter against actual columns in energy_gate_reading for 100% schema safety
        $egr_cols = array_flip($this->db->list_fields('energy_gate_reading'));
        $clean_ins = array();
        foreach ($ins as $k => $v) {
            if (isset($egr_cols[$k])) $clean_ins[$k] = $v;
        }
        $this->db->insert('energy_gate_reading', $clean_ins);
        $reading_id = intval($this->db->insert_id());

        $ev_id = $this->log_iot_event(array(
            'company_id'  => $cid,
            'event_uid'   => $event_uid,
            'device_type' => 'ENERGY_METER',
            'device_id'   => $device_id,
            'endpoint'    => '/api/v1/iot/energy/meter',
            'ref_type'    => 'energy_gate_reading',
            'ref_code'    => (string)$reading_id,
            'numeric_val' => $curr_kwh,
            'unit'        => 'kWh',
            'status_flag' => 'RECORDED',
            'payload'     => $p,
            'actor'       => $actor,
            'ip_addr'     => $ip,
        ));

        return array(
            'ok'      => true,
            'message' => "{$meter_name} reading #{$reading_id} saved ({$prev_kwh} → {$curr_kwh} = {$units_kwh} kWh, PF {$pf}, ₹" . number_format($total_cost, 2) . ").",
            'data'    => array(
                'reading_id'         => $reading_id,
                'event_id'           => $ev_id,
                'device_id'          => $device_id,
                'meter_name'         => $meter_name,
                'reading_date'       => $dt,
                'reading_time'       => $tm,
                'prev_kwh'           => $prev_kwh,
                'curr_kwh'           => $curr_kwh,
                'units_kwh'          => $units_kwh,
                'prev_kvah'          => $prev_kvah,
                'curr_kvah'          => $curr_kvah,
                'units_kvah'         => $units_kvah,
                'multiplying_factor' => $mf,
                'power_factor'       => $pf,
                'rate_per_unit'      => $rate,
                'total_cost'         => $total_cost,
            ),
        );
    }

    /**
     * GET/POST /api/v1/iot/scanner/scan
     * 2D Industrial QR / Barcode Gun lookup + Finish-to-RM Traceability chain.
     */
    public function scan_barcode_qr($p, $actor = 'IoT Scanner', $event_uid = '', $ip = '', $log_event = true)
    {
        $this->ensure_tables();
        $cid     = $this->cid();
        $code    = $this->safe_str($p['code'] ?? ($p['qr'] ?? ($p['barcode'] ?? ($p['q'] ?? ''))));
        $station = strtoupper($this->safe_str($p['station'] ?? 'SHOPFLOOR', 'SHOPFLOOR'));
        $dev_id  = $this->safe_str($p['device_id'] ?? ('SCANNER-' . $station));
        $inc_tr  = $this->safe_bool($p['include_trace'] ?? true, true);

        if ($code === '') {
            return array('ok' => false, 'error' => 'Missing scanned barcode/QR code parameter (`code`).', 'status' => 400);
        }

        $this->load->model('Plantopsmodel');
        $this->load->model('Traceabilitymodel');

        $spool      = $this->Plantopsmodel->lookup_spool_by_code($code);
        $candidates = $this->Traceabilitymodel->search_candidates($code);

        $seed_type = '';
        $seed_id   = 0;
        if ($spool) {
            $seed_type = 'spool';
            $seed_id   = intval($spool['id']);
        } elseif (!empty($candidates)) {
            $seed_type = (string)$candidates[0]['seed_type'];
            $seed_id   = intval($candidates[0]['seed_id']);
        }

        $trace = null;
        if ($inc_tr && $seed_type !== '' && $seed_id > 0) {
            $chain = $this->Traceabilitymodel->build_trace_chain($seed_type, $seed_id);
            $flat_gaps = array();
            if (!empty($chain['stages']) && is_array($chain['stages'])) {
                foreach ($chain['stages'] as $st) {
                    if (!empty($st['gaps']) && is_array($st['gaps'])) {
                        foreach ($st['gaps'] as $gp) {
                            $flat_gaps[] = $gp;
                        }
                    }
                }
            }
            $trace = array(
                'seed_type'        => $seed_type,
                'seed_id'          => $seed_id,
                'connected_stages' => intval($chain['connected_stages'] ?? 0),
                'total_stages'     => intval($chain['total_stages'] ?? 8),
                'overall_status'   => $chain['overall_status'] ?? '',
                'overall_label'    => $chain['overall_label'] ?? '',
                'red_gaps'         => intval($chain['red_gaps'] ?? 0),
                'amber_gaps'       => intval($chain['amber_gaps'] ?? 0),
                'mass_balance'     => $chain['mass_balance'] ?? array(),
                'gaps'             => $flat_gaps,
                'stages'           => $chain['stages'] ?? $chain,
            );
        }

        $matched = ($spool !== null || !empty($candidates));
        if ($log_event) {
            $this->log_iot_event(array(
                'company_id'  => $cid,
                'event_uid'   => $event_uid,
                'device_type' => 'SCANNER',
                'device_id'   => $dev_id,
                'endpoint'    => '/api/v1/iot/scanner/scan',
                'ref_type'    => $seed_type ?: 'unknown',
                'ref_code'    => $code,
                'numeric_val' => $spool ? floatval($spool['coil_weight'] ?? 0) : 0,
                'unit'        => $spool ? 'Kg' : '',
                'status_flag' => $matched ? 'MATCHED' : 'NOT_FOUND',
                'payload'     => $p,
                'actor'       => $actor,
                'ip_addr'     => $ip,
            ));
        }

        return array(
            'ok'      => true,
            'message' => $matched
                ? ($spool ? "Matched FG Spool {$spool['coil_no']} ({$spool['product_name']}, {$spool['coil_weight']} Kg, QC: {$spool['qc_decision']})." : ("Matched {$candidates[0]['badge']}: {$candidates[0]['title']}"))
                : "No ERP spool, lot, heat, or invoice found matching '{$code}'.",
            'data'    => array(
                'scanned_code' => $code,
                'station'      => $station,
                'matched'      => $matched,
                'entity_type'  => $seed_type ?: null,
                'entity_id'    => $seed_id ?: null,
                'spool'        => $spool,
                'candidates'   => array_slice($candidates, 0, 8),
                'traceability' => $trace,
            ),
        );
    }

    /**
     * GET /api/v1/iot/events
     */
    public function get_iot_events($filters = array())
    {
        $this->ensure_tables();
        $cid   = $this->cid();
        $limit = max(1, min(200, intval($filters['limit'] ?? 40)));
        $dtype = strtoupper($this->safe_str($filters['device_type'] ?? ''));
        $did   = $this->safe_str($filters['device_id'] ?? '');

        $where = array('company_id = ?');
        $bind  = array($cid);
        if ($dtype !== '' && $dtype !== 'ALL') {
            $where[] = 'device_type = ?';
            $bind[]  = $dtype;
        }
        if ($did !== '') {
            $where[] = 'device_id = ?';
            $bind[]  = $did;
        }
        $wsql = implode(' AND ', $where);
        $events = $this->db->query("
            SELECT id, event_uid, device_type, device_id, endpoint, ref_type, ref_code,
                   numeric_val, unit, status_flag, actor, ip_addr, created_at
            FROM erp_iot_events
            WHERE {$wsql}
            ORDER BY id DESC
            LIMIT {$limit}
        ", $bind)->result_array();

        $plc_today = $this->db->query("
            SELECT * FROM erp_iot_plc_shifts
            WHERE company_id = ? AND entry_date = ?
            ORDER BY updated_at DESC
        ", array($cid, date('Y-m-d')))->result_array();

        return array(
            'events_count' => count($events),
            'scales_live'  => $this->get_scale_latest()['scales'],
            'plc_today'    => $plc_today,
            'events'       => $events,
        );
    }

    /**
     * GET /api/v1/trace
     * Finish-to-RM 8-Stage Wire Rope & Strand Traceability Explorer JSON
     */
    public function get_traceability($params = array())
    {
        $this->load->model('Traceabilitymodel');
        $q         = $this->safe_str($params['q'] ?? ($params['code'] ?? ''));
        $seed_type = strtolower($this->safe_str($params['seed_type'] ?? ''));
        $seed_id   = intval($params['seed_id'] ?? 0);

        $candidates = array();
        if ($seed_type === '' || $seed_id <= 0) {
            if ($q !== '') {
                $candidates = $this->Traceabilitymodel->search_candidates($q);
                if (!empty($candidates)) {
                    $seed_type = (string)$candidates[0]['seed_type'];
                    $seed_id   = intval($candidates[0]['seed_id']);
                }
            } else {
                $def = $this->Traceabilitymodel->get_default_seed();
                if ($def) {
                    $seed_type = (string)$def['seed_type'];
                    $seed_id   = intval($def['seed_id']);
                    $q         = (string)$def['query'];
                }
            }
        }

        if ($seed_type === '' || $seed_id <= 0) {
            return array(
                'matched'      => false,
                'query'        => $q,
                'candidates'   => $candidates,
                'recent_chips' => $this->Traceabilitymodel->get_recent_chips(),
                'chain'        => null,
            );
        }

        return array(
            'matched'      => true,
            'query'        => $q,
            'seed_type'    => $seed_type,
            'seed_id'      => $seed_id,
            'company'      => $this->get_company_info(),
            'candidates'   => $candidates,
            'chain'        => $this->Traceabilitymodel->build_trace_chain($seed_type, $seed_id),
        );
    }

    /* =====================================================================
     * 4. MOBILE APP ENDPOINTS
     * ===================================================================== */

    /**
     * GET /api/v1/mobile/dashboard
     */
    public function get_mobile_dashboard()
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $this->load->model('Owneraimodel');
        $this->load->model('Dwmmodel');

        $cmd = $this->Owneraimodel->get_owner_command_data($cid);
        $dwm = $this->Dwmmodel->get_today_checklist();

        $pending_po_cnt = 0;
        if ($this->db->table_exists('po_entry')) {
            $r = $this->db->query("SELECT COUNT(*) AS c FROM po_entry WHERE status = 'Active' AND stage IN ('1', '2', '11')")->row_array();
            $pending_po_cnt = intval($r['c'] ?? 0);
        }

        $iot_today_cnt = intval($this->db->query("SELECT COUNT(*) AS c FROM erp_iot_events WHERE company_id = ? AND DATE(created_at) = ?", array($cid, date('Y-m-d')))->row()->c ?? 0);

        return array(
            'company'           => $this->get_company_info($cid),
            'today'             => date('Y-m-d'),
            'overall_score'     => $cmd['overall_score'] ?? ($cmd['health_score'] ?? 100),
            'dwm_summary'       => array(
                'total'   => intval($dwm['total_cnt'] ?? 0),
                'done'    => intval($dwm['done_cnt'] ?? 0),
                'pending' => intval($dwm['pending_cnt'] ?? 0),
            ),
            'pending_approvals' => array(
                'po_count' => $pending_po_cnt,
            ),
            'iot_telemetry'     => array(
                'events_today' => $iot_today_cnt,
                'scales_live'  => $this->get_scale_latest()['scales'],
            ),
            'command_center'    => $cmd,
        );
    }

    /**
     * GET /api/v1/mobile/dwm
     */
    public function get_mobile_dwm($date = '')
    {
        $this->load->model('Dwmmodel');
        $dt = trim((string)$date) !== '' ? $this->safe_date($date) : date('Y-m-d');
        return $this->Dwmmodel->get_today_checklist($dt);
    }

    /**
     * POST /api/v1/mobile/dwm/toggle
     */
    public function toggle_mobile_dwm($p, $actor = 'Mobile User')
    {
        $this->load->model('Dwmmodel');
        $cid     = $this->cid();
        $tid     = intval($p['task_id'] ?? ($p['id'] ?? 0));
        $checked = $this->safe_bool($p['checked'] ?? ($p['is_done'] ?? true), true) ? 1 : 0;
        if ($tid <= 0) {
            return array('ok' => false, 'error' => 'Valid task_id is required.', 'status' => 422);
        }

        $today_list = $this->Dwmmodel->get_today_checklist();
        $pk         = trim((string)($p['period_key'] ?? ''));
        $sched_dt   = trim((string)($p['scheduled_date'] ?? ''));
        if ($pk === '' || $sched_dt === '') {
            foreach (($today_list['items'] ?? array()) as $it) {
                if (intval($it['task_id']) === $tid) {
                    if ($pk === '') $pk = (string)$it['period_key'];
                    if ($sched_dt === '') $sched_dt = (string)$it['scheduled_date'];
                    break;
                }
            }
        }
        if ($pk === '') $pk = date('Y-m-d');
        if ($sched_dt === '') $sched_dt = date('Y-m-d');

        if ($checked === 1) {
            $now = date('Y-m-d H:i:s');
            $this->db->query("
                INSERT INTO erp_dwm_logs (company_id, task_id, period_key, scheduled_date, completed_at, completed_by)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE completed_at = VALUES(completed_at), completed_by = VALUES(completed_by)
            ", array($cid, $tid, $pk, $sched_dt, $now, substr($actor, 0, 80)));
        } else {
            $this->db->where('company_id', $cid)->where('task_id', $tid)->where('period_key', $pk)->delete('erp_dwm_logs');
        }

        $updated = $this->Dwmmodel->get_today_checklist();
        return array(
            'ok'      => true,
            'message' => "DWM Task #{$tid} marked " . ($checked ? 'Done ✓' : 'Pending') . " ({$updated['done_cnt']}/{$updated['total_cnt']} completed).",
            'data'    => array(
                'toggled_task_id' => $tid,
                'period_key'      => $pk,
                'is_done'         => ($checked === 1),
                'checklist'       => $updated,
            ),
        );
    }

    /**
     * GET /api/v1/mobile/approvals
     */
    public function get_mobile_approvals()
    {
        $cid  = $this->cid();
        $comp = $this->get_company_info($cid);

        $pos = array();
        if ($this->db->table_exists('po_entry')) {
            $pos = $this->db->query("
                SELECT P.po_id, P.po_no, P.po_type, P.po_date, P.supplier_id, P.s_name AS supplier_name,
                       P.total, P.grandtotal, P.stage, P.payment_terms, P.remarks, P.created_by,
                       CASE P.stage
                           WHEN '1' THEN 'Stage 1 — Dept Pending'
                           WHEN '2' THEN 'Stage 2 — GM Approval Pending'
                           WHEN '11' THEN 'Stage 11 — MD Approval Pending'
                           ELSE CONCAT('Stage ', P.stage)
                       END AS stage_label
                FROM po_entry P
                WHERE P.status = 'Active' AND P.stage IN ('1', '2', '11')
                ORDER BY P.po_id DESC
                LIMIT 50
            ")->result_array();

            if (!empty($pos) && $this->db->table_exists('po_entry_details')) {
                $ids = array_map(function ($r) { return intval($r['po_id']); }, $pos);
                $det_rows = $this->db->query("
                    SELECT po_entry_id, product_id, goodsdetails AS product_name, hsn, qunt AS qty, rate, amount
                    FROM po_entry_details
                    WHERE po_entry_id IN (" . implode(',', $ids) . ")
                ")->result_array();
                $by_po = array();
                foreach ($det_rows as $d) {
                    $by_po[intval($d['po_entry_id'])][] = $d;
                }
                foreach ($pos as &$pr) {
                    $pr['items'] = $by_po[intval($pr['po_id'])] ?? array();
                }
                unset($pr);
            }
        }

        $indents = array();
        if ($this->db->table_exists('erp_purchase_indents')) {
            $indents = $this->db->query("
                SELECT id, indent_no, indent_date, department, requested_by, product_id, product_name,
                       grade_name, req_qty, unit_name, needed_by, priority, status, remarks
                FROM erp_purchase_indents
                WHERE company_id = ? AND status = 'Pending'
                ORDER BY id DESC LIMIT 40
            ", array($cid))->result_array();
        }

        $pending_rm_qc = array();
        if (file_exists(APPPATH . 'models/Qcmodel.php')) {
            $this->load->model('Qcmodel');
            if (method_exists($this->Qcmodel, 'get_pending_rm_invoices_for_qc')) {
                $pending_rm_qc = array_slice($this->Qcmodel->get_pending_rm_invoices_for_qc(), 0, 25);
            }
        }

        return array(
            'company'            => $comp,
            'approval_rule_note' => 'PO approval transitions directly to Stage 4 (Approved), bypassing Stage 11; rejection sets Stage 3.',
            'counts'             => array(
                'pending_pos'     => count($pos),
                'pending_indents' => count($indents),
                'pending_rm_qc'   => count($pending_rm_qc),
            ),
            'purchase_orders'    => $pos,
            'purchase_indents'   => $indents,
            'pending_rm_qc'      => $pending_rm_qc,
        );
    }

    /**
     * POST /api/v1/mobile/approvals/action
     * CRITICAL RULE (.agents/AGENTS.md):
     *   PO approve -> stage = '4' (ALWAYS bypasses stage 11!)
     *   PO reject  -> stage = '3'
     */
    public function act_mobile_approval($p, $actor = 'Mobile Approver')
    {
        $cid      = $this->cid();
        $type     = strtolower($this->safe_str($p['type'] ?? 'po', 'po'));
        $decision = strtolower($this->safe_str($p['decision'] ?? ($p['action'] ?? '')));
        $remarks  = $this->safe_str($p['remarks'] ?? ($p['comment'] ?? ''));

        $is_approve = in_array($decision, array('approve', 'approved', 'accept', '4'), true);
        $is_reject  = in_array($decision, array('reject', 'rejected', 'decline', '3'), true);
        if (!$is_approve && !$is_reject) {
            return array('ok' => false, 'error' => "Invalid decision '{$decision}'. Use 'approve' or 'reject'.", 'status' => 422);
        }

        if ($type === 'indent') {
            $ind_id = intval($p['id'] ?? ($p['indent_id'] ?? 0));
            if ($ind_id <= 0 || !$this->db->table_exists('erp_purchase_indents')) {
                return array('ok' => false, 'error' => 'Valid indent id is required.', 'status' => 422);
            }
            $ind = $this->db->get_where('erp_purchase_indents', array('id' => $ind_id, 'company_id' => $cid))->row_array();
            if (!$ind) {
                return array('ok' => false, 'error' => "Purchase Indent #{$ind_id} not found.", 'status' => 404);
            }
            $new_st = $is_approve ? 'Approved' : 'Rejected';
            $upd = array('status' => $new_st);
            if ($remarks !== '') {
                $upd['remarks'] = trim(($ind['remarks'] ? $ind['remarks'] . ' | ' : '') . "{$new_st} by {$actor}: {$remarks}");
            }
            $this->db->where('id', $ind_id)->update('erp_purchase_indents', $upd);
            return array(
                'ok'      => true,
                'message' => "Purchase Indent {$ind['indent_no']} {$new_st} by {$actor}.",
                'data'    => array('type' => 'indent', 'id' => $ind_id, 'indent_no' => $ind['indent_no'], 'new_status' => $new_st),
            );
        }

        // Default: Purchase Order (`po_entry`)
        $po_id = intval($p['po_id'] ?? ($p['id'] ?? 0));
        $po_no = $this->safe_str($p['po_no'] ?? '');
        $po    = null;
        if ($po_id > 0) {
            $po = $this->db->get_where('po_entry', array('po_id' => $po_id))->row_array();
        } elseif ($po_no !== '') {
            $po = $this->db->query("SELECT * FROM po_entry WHERE LOWER(po_no) = LOWER(?) ORDER BY po_id DESC LIMIT 1", array($po_no))->row_array();
        }
        if (!$po) {
            return array('ok' => false, 'error' => 'Purchase Order not found. Provide valid po_id or po_no.', 'status' => 404);
        }

        $po_id      = intval($po['po_id']);
        $prev_stage = (string)$po['stage'];
        $now_dt     = date('Y-m-d');
        $now_dtm    = date('Y-m-d H:i:s');

        if ($is_approve) {
            // ALWAYS set stage = '4' (Direct Approved, bypassing stage 11 MD Approval per company rule!)
            $new_stage = '4';
            $upd = array(
                'stage'       => '4',
                'aproved_by'  => $actor,
                'aproved_date'=> $now_dtm,
                'update_by'   => $actor,
                'update_date' => $now_dt,
            );
            if (empty($po['dept_aproved_by'])) {
                $upd['dept_aproved_by']   = $actor;
                $upd['dept_aproved_date'] = $now_dtm;
            }
            if ($remarks !== '') {
                $upd['comment'] = $remarks;
            }
            $this->db->where('po_id', $po_id)->update('po_entry', $upd);
            return array(
                'ok'      => true,
                'message' => "PO {$po['po_no']} Approved directly to Stage 4 by {$actor} (bypassed Stage 11).",
                'data'    => array(
                    'type'           => 'po',
                    'po_id'          => $po_id,
                    'po_no'          => $po['po_no'],
                    'supplier_name'  => $po['s_name'],
                    'grandtotal'     => floatval($po['grandtotal']),
                    'previous_stage' => $prev_stage,
                    'new_stage'      => $new_stage,
                    'stage_label'    => 'Approved (Stage 4)',
                    'acted_by'       => $actor,
                    'acted_at'       => $now_dtm,
                ),
            );
        } else {
            $new_stage = '3';
            $upd = array(
                'stage'       => '3',
                'reject_by'   => $actor,
                'reject_date' => $now_dt,
                'update_by'   => $actor,
                'update_date' => $now_dt,
            );
            if ($remarks !== '') {
                $upd['comment'] = $remarks;
            }
            $this->db->where('po_id', $po_id)->update('po_entry', $upd);
            return array(
                'ok'      => true,
                'message' => "PO {$po['po_no']} Rejected (Stage 3) by {$actor}.",
                'data'    => array(
                    'type'           => 'po',
                    'po_id'          => $po_id,
                    'po_no'          => $po['po_no'],
                    'supplier_name'  => $po['s_name'],
                    'grandtotal'     => floatval($po['grandtotal']),
                    'previous_stage' => $prev_stage,
                    'new_stage'      => $new_stage,
                    'stage_label'    => 'Rejected (Stage 3)',
                    'acted_by'       => $actor,
                    'acted_at'       => $now_dtm,
                ),
            );
        }
    }

    /**
     * GET /api/v1/mobile/stock
     */
    public function get_mobile_stock($category = 'ALL', $q = '')
    {
        $cat  = strtoupper(trim((string)$category));
        $q    = trim((string)$q);
        $like = '%' . $this->db->escape_like_str($q) . '%';

        // 1. Store RM & Consumables (`product_stock`)
        $store_rows = array();
        $low_alerts = array();
        if ($cat === 'ALL' || $cat === '' || in_array($cat, array('RM', 'STORE', 'CONSUMABLE'), true)) {
            $bind = array();
            $w    = "P.status = 'Active'";
            if ($cat === 'RM') {
                $w .= " AND P.product_type IN ('RM', 'Raw Material')";
            } elseif ($cat === 'CONSUMABLE') {
                $w .= " AND P.product_type IN ('Consumable', 'Other')";
            }
            if ($q !== '') {
                $w .= " AND (P.name LIKE ? ESCAPE '!' OR P.size LIKE ? ESCAPE '!')";
                $bind[] = $like;
                $bind[] = $like;
            }
            $store_rows = $this->db->query("
                SELECT P.product_id, P.name AS product_name, P.product_type, P.size, P.hsn_code,
                       P.reorder, P.purchase_rate,
                       COALESCE(SUM(GREATEST(0, PS.recive_stock_level)), 0) AS stock_qty_kg,
                       COALESCE(SUM(GREATEST(0, CAST(PS.pkg AS DECIMAL(12,0)))), 0) AS packages
                FROM product P
                LEFT JOIN product_stock PS ON PS.product_id = P.product_id
                WHERE {$w}
                GROUP BY P.product_id
                HAVING stock_qty_kg > 0 OR P.product_type IN ('RM', 'Raw Material')
                ORDER BY stock_qty_kg DESC, P.name ASC
                LIMIT 150
            ", $bind)->result_array();

            foreach ($store_rows as $sr) {
                $qty = floatval($sr['stock_qty_kg']);
                $reo = floatval($sr['reorder']);
                if ($reo > 0 && $qty <= $reo) {
                    $low_alerts[] = array(
                        'product_id'   => intval($sr['product_id']),
                        'product_name' => $sr['product_name'],
                        'product_type' => $sr['product_type'],
                        'stock_qty_kg' => $qty,
                        'reorder_lvl'  => $reo,
                    );
                }
            }
        }

        // 2. Floor WIP & FG Stock (`stock`)
        $floor_rows = array();
        if ($cat === 'ALL' || $cat === '' || in_array($cat, array('WIP', 'FG', 'FLOOR'), true)) {
            $bind = array();
            $w    = "S.weight > 0";
            if ($cat === 'WIP' || $cat === 'FG') {
                $w .= " AND S.stock_dept = ?";
                $bind[] = $cat;
            }
            if ($q !== '') {
                $w .= " AND (COALESCE(P.name, S.spec_label) LIKE ? ESCAPE '!' OR COALESCE(G.name, '') LIKE ? ESCAPE '!')";
                $bind[] = $like;
                $bind[] = $like;
            }
            $floor_rows = $this->db->query("
                SELECT S.stock_dept, S.product_id, COALESCE(P.name, S.spec_label) AS product_name,
                       COALESCE(G.name, '') AS grade_name,
                       ROUND(SUM(GREATEST(0, S.weight)), 2) AS weight_kg,
                       SUM(GREATEST(0, S.no_of_coils)) AS spools
                FROM stock S
                LEFT JOIN product P ON P.product_id = S.product_id
                LEFT JOIN product_grade G ON G.id = S.grade_id
                WHERE {$w}
                GROUP BY S.stock_dept, S.product_id, S.grade_id, S.spec_label
                ORDER BY S.stock_dept ASC, weight_kg DESC
                LIMIT 150
            ", $bind)->result_array();
        }

        // 3. Ready Undispatched QC-Passed FG Spools (`qc_test1`)
        $ready_spools = array('count' => 0, 'total_weight_kg' => 0.0);
        if ($this->db->table_exists('qc_test1') && $this->db->table_exists('qc_log_test')) {
            $rs = $this->db->query("
                SELECT COUNT(*) AS cnt, COALESCE(SUM(T.coil_weight), 0) AS wt
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                WHERE L.status = 'Active'
                  AND COALESCE(T.dispatch_id, 0) = 0
                  AND T.qc_decision IN ('Pass', 'Deviation')
            ")->row_array();
            $ready_spools = array(
                'count'           => intval($rs['cnt'] ?? 0),
                'total_weight_kg' => round(floatval($rs['wt'] ?? 0), 2),
            );
        }

        return array(
            'filter_category'  => $cat ?: 'ALL',
            'ready_qc_spools'  => $ready_spools,
            'low_stock_alerts' => $low_alerts,
            'store_stock'      => $store_rows,
            'floor_wip_fg'     => $floor_rows,
        );
    }

    /**
     * GET /api/v1/mobile/production
     */
    public function get_mobile_production($date = '')
    {
        $this->ensure_tables();
        $cid = $this->cid();
        $dt  = trim((string)$date) !== '' ? $this->safe_date($date) : date('Y-m-d');

        $runs = $this->db->query("
            SELECT E.entry_id, E.entry_date, E.shift, E.mc_id, COALESCE(M.name, '') AS machine_name,
                   E.plan_id, E.spec_label, E.construction, E.material_grade, E.size,
                   E.total_qty AS weight_kg, E.qty_in_meter AS length_mtr, E.no_of_spools,
                   E.scrap_qty, E.eff_per, E.stock_target, E.operator_id
            FROM production_entry E
            LEFT JOIN machine_list M ON M.mc_id = E.mc_id
            WHERE E.entry_date = ?
            ORDER BY E.entry_id DESC
            LIMIT 60
        ", array($dt))->result_array();

        $plans = $this->db->query("
            SELECT P.plan_id, P.plan_code, P.spec_label, P.customer_name, P.target_qty, P.produced_qty,
                   P.priority, P.due_date, P.status, COALESCE(G.name, P.material_grade, '') AS grade_name
            FROM production_plan P
            LEFT JOIN product_grade G ON G.id = P.grade_id
            WHERE P.status NOT IN ('Completed', 'Cancelled')
            ORDER BY P.plan_id DESC LIMIT 30
        ")->result_array();

        $plc_live = $this->db->query("
            SELECT * FROM erp_iot_plc_shifts
            WHERE company_id = ? AND entry_date = ?
            ORDER BY updated_at DESC
        ", array($cid, $dt))->result_array();

        return array(
            'date'         => $dt,
            'runs_count'   => count($runs),
            'runs'         => $runs,
            'active_plans' => $plans,
            'plc_live'     => $plc_live,
        );
    }

    /**
     * POST /api/v1/mobile/production
     */
    public function post_mobile_production($p, $actor = 'Mobile Operator')
    {
        $this->load->model('Aimodel');
        $this->Aimodel->set_active_cid($this->cid());
        $mode = strtolower($this->safe_str($p['mode'] ?? 'commit', 'commit')) === 'preview' ? 'preview' : 'commit';
        if (empty($p['entry_date'])) $p['entry_date'] = date('Y-m-d');
        $res = $this->Aimodel->execute_action('create_production_entry', $p, $mode, 'Mobile Production App', $actor);
        if (empty($res['ok'])) {
            return array('ok' => false, 'error' => $res['error'] ?? 'Validation failed', 'details' => $res, 'status' => 422);
        }
        return array('ok' => true, 'message' => $res['summary'] ?? 'Production entry saved.', 'data' => $res);
    }

    /**
     * GET /api/v1/mobile/qc/spool
     */
    public function get_mobile_qc_spool($code = '')
    {
        $c = trim((string)$code);
        if ($c !== '') {
            $this->load->model('Plantopsmodel');
            $sp = $this->Plantopsmodel->lookup_spool_by_code($c);
            return array(
                'lookup_code' => $c,
                'found'       => ($sp !== null),
                'spool'       => $sp,
            );
        }

        $recent = $this->db->query("
            SELECT T.id AS spool_id, T.coil_no, T.coil_weight, T.length_mtr, T.finish_size,
                   T.breaking_load, T.uts, T.qc_decision, T.dispatch_id,
                   L.qc_batch_no, L.entry_date, L.shift, COALESCE(P.name, '') AS product_name,
                   COALESCE(G.name, '') AS grade_name, COALESCE(M.name, '') AS machine_name
            FROM qc_test1 T
            INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
            LEFT JOIN product P ON P.product_id = L.product_id
            LEFT JOIN product_grade G ON G.id = L.product_grade
            LEFT JOIN machine_list M ON M.mc_id = L.mc_no
            WHERE L.status = 'Active'
            ORDER BY T.id DESC LIMIT 30
        ")->result_array();

        $pending_runs = array();
        if (file_exists(APPPATH . 'models/Qcmodel.php')) {
            $this->load->model('Qcmodel');
            if (method_exists($this->Qcmodel, 'get_production_entries_for_qc')) {
                $pending_runs = $this->Qcmodel->get_production_entries_for_qc(20);
            }
        }

        return array(
            'recent_spools'             => $recent,
            'pending_production_for_qc' => $pending_runs,
        );
    }

    /**
     * POST /api/v1/mobile/qc/spool
     */
    public function post_mobile_qc_spool($p, $actor = 'Mobile QC Inspector')
    {
        $this->load->model('Aimodel');
        $this->Aimodel->set_active_cid($this->cid());
        $mode = strtolower($this->safe_str($p['mode'] ?? 'commit', 'commit')) === 'preview' ? 'preview' : 'commit';
        if (empty($p['entry_date'])) $p['entry_date'] = date('Y-m-d');
        if (empty($p['shift'])) $p['shift'] = 'A';
        // Support single-spool mobile form shorthand seamlessly
        if (empty($p['spools']) && (!empty($p['coil_no']) || !empty($p['spool_no']))) {
            $p['spools'] = array(array(
                'coil_no'       => $p['coil_no'] ?? $p['spool_no'],
                'coil_weight'   => $p['coil_weight'] ?? ($p['weight_kg'] ?? ($p['weight'] ?? 0)),
                'length_mtr'    => $p['length_mtr'] ?? ($p['length'] ?? 0),
                'no_of_joints'  => $p['no_of_joints'] ?? ($p['joints'] ?? 0),
                'finish_size'   => $p['finish_size'] ?? ($p['dia'] ?? 0),
                'breaking_load' => $p['breaking_load'] ?? 0,
                'uts'           => $p['uts'] ?? 0,
                'qc_decision'   => $p['qc_decision'] ?? 'Pass',
                'remarks'       => $p['remarks'] ?? '',
            ));
        }
        $res = $this->Aimodel->execute_action('create_qc_fg_test', $p, $mode, 'Mobile QC App', $actor);
        if (empty($res['ok'])) {
            return array('ok' => false, 'error' => $res['error'] ?? 'QC validation failed', 'details' => $res, 'status' => 422);
        }
        return array('ok' => true, 'message' => $res['summary'] ?? 'FG Spool QC saved.', 'data' => $res);
    }

    /**
     * POST /api/v1/mobile/dispatch/scan
     * Loading-bay barcode/QR gun scan: verifies QC eligibility & undispatched state, optionally binds spool to dispatch_id.
     */
    public function post_mobile_dispatch_scan($p, $actor = 'Dispatch Scanner', $event_uid = '', $ip = '')
    {
        $this->ensure_tables();
        $code = $this->safe_str($p['code'] ?? ($p['spool_code'] ?? ($p['coil_no'] ?? '')));
        if ($code === '') {
            return array('ok' => false, 'error' => 'Provide scanned spool `code` or `coil_no`.', 'status' => 400);
        }

        $this->load->model('Plantopsmodel');
        $sp = $this->Plantopsmodel->lookup_spool_by_code($code);
        if (!$sp) {
            $this->log_iot_event(array(
                'device_type' => 'DISPATCH_SCAN', 'device_id' => $this->safe_str($p['device_id'] ?? 'DISP-BAY'),
                'endpoint' => '/api/v1/mobile/dispatch/scan', 'ref_type' => 'spool', 'ref_code' => $code,
                'status_flag' => 'NOT_FOUND', 'payload' => $p, 'actor' => $actor, 'ip_addr' => $ip, 'event_uid' => $event_uid,
            ));
            return array(
                'ok'   => true,
                'message' => "Spool '{$code}' not found in FG QC Register.",
                'data' => array('scanned_code' => $code, 'found' => false, 'eligible_for_dispatch' => false, 'block_reason' => 'NOT_IN_QC_REGISTER'),
            );
        }

        $sp_id     = intval($sp['id']);
        $dec       = (string)($sp['qc_decision'] ?? 'Pass');
        $disp_id   = intval($sp['dispatch_id'] ?? 0);
        $eligible  = true;
        $block_rsn = '';

        if ($dec === 'Fail') {
            $eligible  = false;
            $block_rsn = 'QC_FAILED_QUARANTINE';
        } elseif ($disp_id > 0) {
            $eligible  = false;
            $block_rsn = "ALREADY_DISPATCHED_ON_ID_{$disp_id}";
        }

        $bound_to = 0;
        $target_disp = intval($p['dispatch_id'] ?? 0);
        $do_bind     = $this->safe_bool($p['bind_to_dispatch'] ?? false, false);

        if ($eligible && $do_bind && $target_disp > 0 && $this->db->table_exists('dispatch')) {
            $drow = $this->db->get_where('dispatch', array('dispatch_id' => $target_disp))->row_array();
            if ($drow && intval($drow['is_it_cancel'] ?? 0) === 0) {
                $det = $this->db->query("
                    SELECT dispatch_details_id, spool_ids, spool_nos
                    FROM dispatch_details
                    WHERE dispatch_id = ?
                    ORDER BY dispatch_details_id ASC LIMIT 1
                ", array($target_disp))->row_array();

                $det_id = $det ? intval($det['dispatch_details_id']) : 0;
                $this->db->where('id', $sp_id)->update('qc_test1', array(
                    'dispatch_id'         => $target_disp,
                    'dispatch_details_id' => $det_id,
                    'dispatched_date'     => date('Y-m-d'),
                    'update_by'           => $actor,
                    'update_date'         => date('Y-m-d H:i:s'),
                ));

                if ($det) {
                    $ids_arr = array_filter(array_map('trim', explode(',', (string)($det['spool_ids'] ?? ''))));
                    $nos_arr = array_filter(array_map('trim', explode(',', (string)($det['spool_nos'] ?? ''))));
                    if (!in_array((string)$sp_id, $ids_arr, true)) $ids_arr[] = (string)$sp_id;
                    if (!in_array((string)$sp['coil_no'], $nos_arr, true)) $nos_arr[] = (string)$sp['coil_no'];
                    $this->db->where('dispatch_details_id', $det_id)->update('dispatch_details', array(
                        'spool_ids' => implode(',', $ids_arr),
                        'spool_nos' => implode(', ', $nos_arr),
                    ));
                }
                $bound_to = $target_disp;
            }
        }

        $this->log_iot_event(array(
            'device_type' => 'DISPATCH_SCAN', 'device_id' => $this->safe_str($p['device_id'] ?? 'DISP-BAY'),
            'endpoint' => '/api/v1/mobile/dispatch/scan', 'ref_type' => 'spool', 'ref_code' => (string)$sp['coil_no'],
            'numeric_val' => floatval($sp['coil_weight'] ?? 0), 'unit' => 'Kg',
            'status_flag' => $bound_to > 0 ? 'BOUND_DISPATCH' : ($eligible ? 'ELIGIBLE' : $block_rsn),
            'payload' => $p, 'actor' => $actor, 'ip_addr' => $ip, 'event_uid' => $event_uid,
        ));

        return array(
            'ok'      => true,
            'message' => $eligible
                ? ("Spool {$sp['coil_no']} ({$sp['product_name']}, {$sp['coil_weight']} Kg, QC {$dec}) is READY for dispatch" . ($bound_to > 0 ? " & linked to Dispatch #{$bound_to}!" : '.'))
                : ("Spool {$sp['coil_no']} BLOCKED from dispatch: {$block_rsn}."),
            'data'    => array(
                'scanned_code'          => $code,
                'found'                 => true,
                'eligible_for_dispatch' => $eligible,
                'block_reason'          => $block_rsn,
                'bound_dispatch_id'     => $bound_to,
                'spool'                 => $sp,
            ),
        );
    }

    /**
     * GET /api/v1/mobile/attendance
     */
    public function get_mobile_attendance($date = '')
    {
        $cid = $this->cid();
        $dt  = trim((string)$date) !== '' ? $this->safe_date($date) : date('Y-m-d');

        $total_emp = intval($this->db->query("SELECT COUNT(*) AS c FROM employee WHERE active = 'Active' AND (company_id = ? OR COALESCE(company_id, 0) = 0)", array($cid))->row()->c ?? 0);
        $rows = $this->db->query("
            SELECT A.id, A.entry_date, A.emp_code,
                   TRIM(CONCAT(COALESCE(E.first_name,''), ' ', COALESCE(E.last_name,''))) AS employee_name,
                   COALESCE(D.name, '') AS department,
                   A.shift, A.duty_type, A.in_time, A.out_time, A.ot_hours, A.save_from
            FROM daily_attendance A
            LEFT JOIN employee E ON E.emp_code = A.emp_code
            LEFT JOIN department D ON D.department_id = E.department_id
            WHERE A.entry_date = ?
            ORDER BY A.emp_code ASC
        ", array($dt))->result_array();

        $present = 0; $absent = 0; $leave = 0; $ot_sum = 0.0;
        foreach ($rows as $r) {
            $dtp = strtoupper(trim((string)$r['duty_type']));
            if (in_array($dtp, array('P', 'HA', 'OD'), true)) $present++;
            elseif ($dtp === 'A') $absent++;
            else $leave++;
            $ot_sum += floatval($r['ot_hours'] ?? 0);
        }

        return array(
            'date'    => $dt,
            'summary' => array(
                'active_employees' => $total_emp,
                'punched_records'  => count($rows),
                'present'          => $present,
                'absent'           => $absent,
                'leave_off'        => $leave,
                'unmarked'         => max(0, $total_emp - count($rows)),
                'total_ot_hours'   => round($ot_sum, 2),
            ),
            'records' => $rows,
        );
    }

    /**
     * POST /api/v1/mobile/attendance
     */
    public function post_mobile_attendance($p, $actor = 'Mobile HR')
    {
        $this->load->model('Aimodel');
        $this->Aimodel->set_active_cid($this->cid());
        $mode = strtolower($this->safe_str($p['mode'] ?? 'commit', 'commit')) === 'preview' ? 'preview' : 'commit';
        if (empty($p['entry_date'])) $p['entry_date'] = date('Y-m-d');
        $res = $this->Aimodel->execute_action('create_hr_attendance', $p, $mode, 'Mobile HR App', $actor);
        if (empty($res['ok'])) {
            return array('ok' => false, 'error' => $res['error'] ?? 'Attendance validation failed', 'details' => $res, 'status' => 422);
        }
        return array('ok' => true, 'message' => $res['summary'] ?? 'Attendance saved.', 'data' => $res);
    }

    /* =====================================================================
     * 5. OPENAPI 3.1 / SELF-DOCUMENTING SPEC FOR /api/v1/docs
     * ===================================================================== */
    public function get_v1_docs_spec($base_url)
    {
        $v1_base = rtrim($base_url, '/') . '/index.php/api/v1';
        return array(
            'openapi' => '3.1.0',
            'info'    => array(
                'title'       => 'Metalcore Wire Rope & Strand ERP — Unified Mobile App & Factory IoT Hardware REST API v1',
                'version'     => '1.0.0',
                'description' => 'Stateless, idempotent REST API v1 for Android/iOS Owner & Shop-Floor Mobile Apps, RS232/TCP Digital Weighing Scales, Tubular Strander / Rope Closer PLCs, Modbus Smart Energy Meters, and 2D QR/Barcode Scanners.',
            ),
            'servers' => array(array('url' => $v1_base)),
            'authentication' => array(
                'headers' => array(
                    'X-API-Key'          => 'Inbound API Key from AI Settings (`ai_settings.inbound_api_key` with `inbound_enabled = 1`), OR `Authorization: Bearer <key>`, OR active ERP Web Session.',
                    'X-Idempotency-Key'  => 'Unique hardware/mobile event UUID (`X-Idempotency-Key`, `X-Event-UID`, or JSON `event_uid`). Retries replay cached `200 OK` with `"idempotent_replay": true`.',
                    'X-Device-ID'        => 'Optional hardware identifier (e.g. `SCALE-QC-01`, `PLC-TS-01`, `METER-GATE-01`, `QR-GUN-DISP-01`).',
                ),
            ),
            'endpoints' => array(
                array('method' => 'GET',      'path' => '/health',                  'group' => 'System',  'summary' => 'Public API & MySQL health check'),
                array('method' => 'GET',      'path' => '/docs',                    'group' => 'System',  'summary' => 'OpenAPI 3.1 & endpoint catalog'),
                array('method' => 'GET',      'path' => '/mobile/dashboard',        'group' => 'Mobile',  'summary' => 'Owner & Plant Manager live KPIs, DWM count, pending PO approvals & IoT live feed'),
                array('method' => 'GET',      'path' => '/mobile/dwm',              'group' => 'Mobile',  'summary' => 'Today Daily/Weekly/Monthly shop-floor & ISO checklist'),
                array('method' => 'POST',     'path' => '/mobile/dwm/toggle',       'group' => 'Mobile',  'summary' => 'Mark DWM task Done/Pending (idempotent)'),
                array('method' => 'GET',      'path' => '/mobile/approvals',        'group' => 'Mobile',  'summary' => 'Pending POs, Purchase Indents & RM QC queue'),
                array('method' => 'POST',     'path' => '/mobile/approvals/action', 'group' => 'Mobile',  'summary' => 'Approve PO (straight to Stage 4) or Reject PO (Stage 3) / Indent'),
                array('method' => 'GET',      'path' => '/mobile/stock',            'group' => 'Mobile',  'summary' => 'Live Store RM/Consumables, Floor WIP/FG Wire Rope stock & ready QC spools'),
                array('method' => 'GET|POST', 'path' => '/mobile/production',       'group' => 'Mobile',  'summary' => 'List today production runs & active plans, or submit new Wire Rope/Strand run'),
                array('method' => 'GET|POST', 'path' => '/mobile/qc/spool',         'group' => 'Mobile',  'summary' => 'Lookup spool QC or submit Bobbin/Spool-wise FG QC inspection'),
                array('method' => 'POST',     'path' => '/mobile/dispatch/scan',    'group' => 'Mobile',  'summary' => 'Loading-bay QR scan eligibility check & optional bind to Dispatch Invoice'),
                array('method' => 'GET|POST', 'path' => '/mobile/attendance',       'group' => 'Mobile',  'summary' => 'Daily attendance summary & punches or mark employee attendance'),
                array('method' => 'POST',     'path' => '/iot/scale/weight',        'group' => 'IoT',     'summary' => 'Push digital weighing scale reading (auto-updates undispatched qc_test1.coil_weight when ref_type=spool & is_stable=true)'),
                array('method' => 'GET',      'path' => '/iot/scale/latest',        'group' => 'IoT',     'summary' => 'Read latest live digital scale weight & freshness'),
                array('method' => 'POST',     'path' => '/iot/plc/pulse',           'group' => 'IoT',     'summary' => 'Push Strander/Closer PLC length/weight/RPM/state counter (`commit_shift=true` auto-logs production_entry)'),
                array('method' => 'POST',     'path' => '/iot/energy/meter',        'group' => 'IoT',     'summary' => 'Push Modbus/Smart Meter kWh/kVAh/PF directly into energy_gate_reading'),
                array('method' => 'GET|POST', 'path' => '/iot/scanner/scan',        'group' => 'IoT',     'summary' => '2D QR/Barcode gun spool lookup + 8-stage Finish-to-RM traceability'),
                array('method' => 'GET',      'path' => '/iot/events',              'group' => 'IoT',     'summary' => 'Live IoT hardware telemetry audit stream, active scales & PLC shift counters'),
                array('method' => 'GET',      'path' => '/trace',                   'group' => 'Trace',   'summary' => '8-Stage Finish-to-RM Wire Rope & Strand Traceability Explorer JSON (`?q=SP-101`)'),
            ),
        );
    }
}
