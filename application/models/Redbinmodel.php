<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Redbinmodel extends CI_Model
{
    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function get_company_info()
    {
        $cid = $this->cid();
        $row = array();
        if ($this->db->table_exists('company')) {
            $row = $this->db->get_where('company', array('company_id' => $cid))->row_array() ?: array();
            if (empty($row)) {
                $row = $this->db->limit(1)->get('company')->row_array() ?: array();
            }
        }
        return $row;
    }

    public function ensure_table()
    {
        if (!$this->db->table_exists('erp_red_bin_logs')) {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS `erp_red_bin_logs` (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `company_id` INT(11) NOT NULL DEFAULT 1,
                    `entry_date` DATE NOT NULL,
                    `shift` VARCHAR(10) NOT NULL DEFAULT 'A',
                    `mc_id` INT(11) NOT NULL DEFAULT 0,
                    `mc_name` VARCHAR(100) NOT NULL DEFAULT '',
                    `product_id` INT(11) NOT NULL DEFAULT 0,
                    `product_name` VARCHAR(180) NOT NULL DEFAULT '',
                    `grade_name` VARCHAR(40) NOT NULL DEFAULT '',
                    `spool_lot_no` VARCHAR(80) NOT NULL DEFAULT '',
                    `defect_category` VARCHAR(100) NOT NULL DEFAULT 'Other',
                    `qty_kg` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                    `spool_count` INT(11) NOT NULL DEFAULT 1,
                    `disposition` VARCHAR(40) NOT NULL DEFAULT 'Scrap',
                    `root_cause` TEXT NULL,
                    `corrective_action` TEXT NULL,
                    `status` VARCHAR(20) NOT NULL DEFAULT 'Open',
                    `closed_date` DATE NULL,
                    `recorded_by` VARCHAR(80) NOT NULL DEFAULT '',
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    KEY `idx_rb_dt` (`company_id`, `entry_date`),
                    KEY `idx_rb_mc` (`mc_id`),
                    KEY `idx_rb_def` (`defect_category`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
        }
    }

    public function get_defect_categories()
    {
        return array(
            'Dia Out of Spec',
            'Loose Lay / Birdcaging',
            'Wire Breakage',
            'Low Breaking Load / UTS',
            'Rust / Poor Zinc Coating',
            'Joint / Weld Defect',
            'Spool / Packing Damage',
            'Surface Scratch / Burr',
            'Wrong Construction / Lay',
            'Other',
        );
    }

    public function get_machines()
    {
        if (!$this->db->table_exists('machine_list')) return array();
        return $this->db->query("
            SELECT mc_id, name, process_stage
            FROM machine_list
            WHERE hide_status = 0 AND COALESCE(status,'') != 'Delete'
            ORDER BY CAST(order_list AS UNSIGNED) ASC, name ASC
        ")->result_array();
    }

    public function get_fg_products()
    {
        if (!$this->db->table_exists('product')) return array();
        return $this->db->query("
            SELECT product_id, name, size
            FROM product
            WHERE status = 'Active' AND product_type IN ('FG', 'Finished Goods')
            ORDER BY name ASC
        ")->result_array();
    }

    public function get_dashboard($from_date = '', $to_date = '', $filters = array())
    {
        $this->ensure_table();
        $cid = $this->cid();
        if ($from_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
            $from_date = date('Y-m-d', strtotime('-29 days'));
        }
        if ($to_date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
            $to_date = date('Y-m-d');
        }
        if ($from_date > $to_date) {
            $tmp = $from_date; $from_date = $to_date; $to_date = $tmp;
        }

        // 1. Manual Red Bin Register rows
        $sql = "SELECT * FROM erp_red_bin_logs WHERE company_id = ? AND entry_date BETWEEN ? AND ?";
        $params = array($cid, $from_date, $to_date);
        if (!empty($filters['mc_id'])) {
            $sql .= " AND mc_id = ?";
            $params[] = intval($filters['mc_id']);
        }
        if (!empty($filters['defect_category'])) {
            $sql .= " AND defect_category = ?";
            $params[] = trim((string)$filters['defect_category']);
        }
        if (!empty($filters['status'])) {
            $sql .= " AND status = ?";
            $params[] = trim((string)$filters['status']);
        }
        $sql .= " ORDER BY entry_date DESC, id DESC";
        $logs = $this->db->query($sql, $params)->result_array();

        // 2. Live Failed / Rejected FG Spools from qc_test1
        $qc_failed = array();
        if ($this->db->table_exists('qc_test1') && $this->db->table_exists('qc_log_test')) {
            $qc_failed = $this->db->query("
                SELECT T.id, T.coil_no, T.coil_weight, T.finish_size, T.breaking_load_kn, T.qc_decision, T.nc_reason,
                       L.entry_date, L.shift, L.mc_no, L.qc_batch_no, L.product_id, L.construction,
                       COALESCE(M.name, CONCAT('M/C #', L.mc_no)) AS mc_name,
                       COALESCE(P.name, L.construction) AS product_name,
                       COALESCE(G.name, '') AS grade_name
                FROM qc_test1 T
                INNER JOIN qc_log_test L ON L.id = T.qc_log_test_id
                LEFT JOIN machine_list M ON M.mc_id = L.mc_no
                LEFT JOIN product P ON P.product_id = L.product_id
                LEFT JOIN product_grade G ON G.id = L.product_grade
                WHERE L.entry_date BETWEEN ? AND ?
                  AND T.qc_decision IN ('Fail', 'Reject', 'Rejected', 'NC')
                ORDER BY L.entry_date DESC, T.id DESC
                LIMIT 60
            ", array($from_date, $to_date))->result_array();
        }

        // 3. Live Production Scrap & Total Produced from production_entry
        $prod_scrap_kg = 0.0;
        $prod_good_kg  = 0.0;
        $prod_scrap_by_mc = array();
        if ($this->db->table_exists('production_entry')) {
            $ptot = $this->db->query("SELECT COALESCE(SUM(total_qty),0) gq, COALESCE(SUM(scrap_qty),0) sq FROM production_entry WHERE entry_date BETWEEN ? AND ?", array($from_date, $to_date))->row_array();
            $prod_good_kg = round(floatval($ptot['gq'] ?? 0), 2);
            $ps_rows = $this->db->query("
                SELECT PE.mc_id, COALESCE(M.name, CONCAT('M/C #', PE.mc_id)) AS mc_name,
                       COALESCE(SUM(PE.scrap_qty), 0) AS scrap_kg,
                       COALESCE(SUM(PE.total_qty), 0) AS good_kg
                FROM production_entry PE
                LEFT JOIN machine_list M ON M.mc_id = PE.mc_id
                WHERE PE.entry_date BETWEEN ? AND ? AND PE.scrap_qty > 0
                GROUP BY PE.mc_id, M.name
                ORDER BY scrap_kg DESC
            ", array($from_date, $to_date))->result_array();
            foreach ($ps_rows as $pr) {
                $sk = round(floatval($pr['scrap_kg']), 2);
                $prod_scrap_kg += $sk;
                $prod_scrap_by_mc[$pr['mc_name']] = $sk;
            }
        }

        // Aggregate KPIs & Pareto
        $rb_kg = 0.0;
        $rb_spools = 0;
        $rework_kg = 0.0;
        $open_cnt = 0;
        $closed_cnt = 0;
        $by_defect = array();
        $by_machine = array();
        $by_disp = array('Scrap' => 0.0, 'Rework / Rewind' => 0.0, 'Downgrade' => 0.0, 'Hold / MRB' => 0.0);

        foreach ($logs as $l) {
            $kg = floatval($l['qty_kg']);
            $sp = intval($l['spool_count']);
            $def = trim((string)$l['defect_category']) ?: 'Other';
            $mc  = trim((string)$l['mc_name']) ?: 'Unassigned';
            $dsp = trim((string)$l['disposition']) ?: 'Scrap';

            $rb_kg += $kg;
            $rb_spools += $sp;
            if (stripos($dsp, 'Rework') !== false) $rework_kg += $kg;
            if (strcasecmp($l['status'], 'Closed') === 0) $closed_cnt++; else $open_cnt++;

            if (!isset($by_defect[$def])) $by_defect[$def] = array('kg' => 0.0, 'cnt' => 0);
            $by_defect[$def]['kg']  += $kg;
            $by_defect[$def]['cnt'] += max(1, $sp);

            if (!isset($by_machine[$mc])) $by_machine[$mc] = 0.0;
            $by_machine[$mc] += $kg;

            if (!isset($by_disp[$dsp])) $by_disp[$dsp] = 0.0;
            $by_disp[$dsp] += $kg;
        }

        // Include Live QC Failed spools in Pareto if not already logged
        $qc_fail_kg = 0.0;
        $logged_lots = array();
        foreach ($logs as $l) {
            if (trim((string)$l['spool_lot_no']) !== '') {
                $logged_lots[strtolower(trim((string)$l['spool_lot_no']))] = true;
            }
        }
        foreach ($qc_failed as $qf) {
            $kg = floatval($qf['coil_weight']);
            $qc_fail_kg += $kg;
            $lot_k = strtolower(trim((string)$qf['coil_no']));
            if ($lot_k !== '' && isset($logged_lots[$lot_k])) continue;
            $def = trim((string)$qf['nc_reason']) ?: 'QC Failed Spool';
            $mc  = trim((string)$qf['mc_name']) ?: 'Unassigned';
            if (!isset($by_defect[$def])) $by_defect[$def] = array('kg' => 0.0, 'cnt' => 0);
            $by_defect[$def]['kg']  += $kg;
            $by_defect[$def]['cnt'] += 1;
            if (!isset($by_machine[$mc])) $by_machine[$mc] = 0.0;
            $by_machine[$mc] += $kg;
        }

        // Merge production scrap by machine into machine chart when no red bin kg exists for it
        foreach ($prod_scrap_by_mc as $mc_nm => $skg) {
            if (!isset($by_machine[$mc_nm])) $by_machine[$mc_nm] = 0.0;
            $by_machine[$mc_nm] += $skg;
        }

        uasort($by_defect, function ($a, $b) {
            return ($b['kg'] <=> $a['kg']);
        });
        arsort($by_machine);

        // Compute Pareto cumulative %
        $pareto = array();
        $tot_def_kg = 0.0;
        foreach ($by_defect as $v) $tot_def_kg += $v['kg'];
        $cum = 0.0;
        foreach ($by_defect as $def_name => $v) {
            $cum += $v['kg'];
            $pareto[] = array(
                'defect'  => $def_name,
                'kg'      => round($v['kg'], 2),
                'cnt'     => intval($v['cnt']),
                'pct'     => ($tot_def_kg > 0) ? round(($v['kg'] / $tot_def_kg) * 100, 1) : 0.0,
                'cum_pct' => ($tot_def_kg > 0) ? round(($cum / $tot_def_kg) * 100, 1) : 0.0,
            );
        }

        $top_defect = !empty($pareto) ? $pareto[0]['defect'] : 'None';
        $top_mc_keys = array_keys($by_machine);
        $top_mc = !empty($top_mc_keys) ? $top_mc_keys[0] : 'None';
        $int_rej_total = $prod_scrap_kg + max(0, $rb_kg - $rework_kg);
        $internal_ppm = ($prod_good_kg + $prod_scrap_kg) > 0 ? (int)round(($int_rej_total / ($prod_good_kg + $prod_scrap_kg)) * 1000000) : 0;

        return array(
            'from_date'  => $from_date,
            'to_date'    => $to_date,
            'kpi'        => array(
                'red_bin_kg'     => round($rb_kg, 2),
                'red_bin_spools' => $rb_spools,
                'qc_fail_cnt'    => count($qc_failed),
                'qc_fail_kg'     => round($qc_fail_kg, 2),
                'prod_scrap_kg'  => round($prod_scrap_kg, 2),
                'rework_kg'      => round($rework_kg, 2),
                'internal_ppm'   => $internal_ppm,
                'open_cnt'       => $open_cnt,
                'closed_cnt'     => $closed_cnt,
                'top_defect'     => $top_defect,
                'top_machine'    => $top_mc,
            ),
            'logs'       => $logs,
            'qc_failed'  => $qc_failed,
            'pareto'     => $pareto,
            'by_machine' => $by_machine,
            'by_disp'    => $by_disp,
            'machines'   => $this->get_machines(),
            'products'   => $this->get_fg_products(),
            'defects'    => $this->get_defect_categories(),
        );
    }

    public function save_entry($post)
    {
        $this->ensure_table();
        $cid = $this->cid();
        $id  = intval($post['id'] ?? 0);
        $mc_id = intval($post['mc_id'] ?? 0);
        $mc_name = trim((string)($post['mc_name'] ?? ''));
        if ($mc_id > 0 && $mc_name === '' && $this->db->table_exists('machine_list')) {
            $m = $this->db->select('name')->get_where('machine_list', array('mc_id' => $mc_id))->row_array();
            if (!empty($m['name'])) $mc_name = $m['name'];
        }
        $pid = intval($post['product_id'] ?? 0);
        $pname = trim((string)($post['product_name'] ?? ''));
        if ($pid > 0 && $pname === '' && $this->db->table_exists('product')) {
            $p = $this->db->select('name')->get_where('product', array('product_id' => $pid))->row_array();
            if (!empty($p['name'])) $pname = $p['name'];
        }

        $dt = trim((string)($post['entry_date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) $dt = date('Y-m-d');
        $status = trim((string)($post['status'] ?? 'Open'));
        if (!in_array($status, array('Open', 'Closed'), true)) $status = 'Open';

        $row = array(
            'company_id'        => $cid,
            'entry_date'        => $dt,
            'shift'             => in_array(strtoupper(trim((string)($post['shift'] ?? 'A'))), array('A', 'B'), true) ? strtoupper(trim((string)$post['shift'])) : 'A',
            'mc_id'             => $mc_id,
            'mc_name'           => $mc_name,
            'product_id'        => $pid,
            'product_name'      => $pname,
            'grade_name'        => trim((string)($post['grade_name'] ?? '')),
            'spool_lot_no'      => trim((string)($post['spool_lot_no'] ?? '')),
            'defect_category'   => trim((string)($post['defect_category'] ?? 'Other')) ?: 'Other',
            'qty_kg'            => max(0, round(floatval($post['qty_kg'] ?? 0), 2)),
            'spool_count'       => max(1, intval($post['spool_count'] ?? 1)),
            'disposition'       => trim((string)($post['disposition'] ?? 'Scrap')) ?: 'Scrap',
            'root_cause'        => trim((string)($post['root_cause'] ?? '')),
            'corrective_action' => trim((string)($post['corrective_action'] ?? '')),
            'status'            => $status,
            'closed_date'       => ($status === 'Closed') ? date('Y-m-d') : null,
            'recorded_by'       => trim((string)($this->session->userdata('login_username') ?: 'User')),
        );

        if ($id > 0) {
            $this->db->where('id', $id)->where('company_id', $cid)->update('erp_red_bin_logs', $row);
            return array('ok' => true, 'id' => $id, 'message' => 'Red Bin entry updated.');
        }
        $this->db->insert('erp_red_bin_logs', $row);
        return array('ok' => true, 'id' => intval($this->db->insert_id()), 'message' => 'Red Bin entry saved.');
    }

    public function close_entry($id, $action_text = '')
    {
        $this->ensure_table();
        $cid = $this->cid();
        $id = intval($id);
        if ($id <= 0) return array('ok' => false, 'message' => 'Invalid ID');
        $upd = array('status' => 'Closed', 'closed_date' => date('Y-m-d'));
        if (trim((string)$action_text) !== '') {
            $upd['corrective_action'] = trim((string)$action_text);
        }
        $this->db->where('id', $id)->where('company_id', $cid)->update('erp_red_bin_logs', $upd);
        return array('ok' => true, 'message' => 'Red Bin action marked Closed.');
    }

    public function delete_entry($id)
    {
        $this->ensure_table();
        $cid = $this->cid();
        $id = intval($id);
        if ($id <= 0) return array('ok' => false, 'message' => 'Invalid ID');
        $this->db->where('id', $id)->where('company_id', $cid)->delete('erp_red_bin_logs');
        return array('ok' => true, 'message' => 'Red Bin entry deleted.');
    }
}
