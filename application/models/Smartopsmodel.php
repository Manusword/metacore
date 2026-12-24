<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Smart Factory Operations Hub Model
 * Combines: Profitability & Margin | SPC Control Chart | Energy->COQ Sync |
 * Die/Tooling Life | Poka-Yoke & 1-Click Lot Traceability | Telegram Daily MIS Digest
 */
class Smartopsmodel extends CI_Model
{
    private static $ready = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    public function cid()
    {
        return intval($this->session->userdata('company_id')) ?: 1;
    }

    public function ensure_tables()
    {
        if (self::$ready) return true;
        self::$ready = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS erp_tooling_life (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                tool_code VARCHAR(40) NOT NULL,
                tool_name VARCHAR(120) NOT NULL,
                machine_name VARCHAR(80) DEFAULT '',
                rated_life_mtr DECIMAL(14,0) NOT NULL DEFAULT 500000,
                used_mtr DECIMAL(14,0) NOT NULL DEFAULT 0,
                installed_date DATE NULL,
                status VARCHAR(25) NOT NULL DEFAULT 'Active',
                remarks VARCHAR(200) DEFAULT '',
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS erp_energy_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                company_id INT NOT NULL DEFAULT 1,
                log_month VARCHAR(7) NOT NULL,
                units_kwh DECIMAL(12,2) NOT NULL DEFAULT 0,
                rate_per_kwh DECIMAL(8,2) NOT NULL DEFAULT 8.50,
                total_bill DECIMAL(12,2) NOT NULL DEFAULT 0,
                prod_kg DECIMAL(12,2) NOT NULL DEFAULT 0,
                cost_per_kg DECIMAL(8,2) NOT NULL DEFAULT 0,
                notes VARCHAR(200) DEFAULT '',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_energy_mo (company_id, log_month)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        // Seed starter tooling items if empty
        $cid = $this->cid();
        if (intval($this->db->where('company_id', $cid)->count_all_results('erp_tooling_life')) === 0) {
            $seeds = array(
                array('DIE-CL-150', 'Closing Die 1.50 mm (TC)',   '250/6 TS-01', 600000, 145000),
                array('KPL-165-01', 'Killing Plate 165/6',         '165/6 TS-01', 400000, 290000),
                array('ROL-STR-01', 'Straightening Roller Set',    '165/6 TS-02', 800000, 740000),
            );
            foreach ($seeds as $s) {
                $this->db->insert('erp_tooling_life', array(
                    'company_id'     => $cid,
                    'tool_code'      => $s[0],
                    'tool_name'      => $s[1],
                    'machine_name'   => $s[2],
                    'rated_life_mtr' => $s[3],
                    'used_mtr'       => $s[4],
                    'installed_date' => date('Y-m-d', strtotime('-45 days')),
                    'status'         => 'Active',
                ));
            }
        }
        return true;
    }

    public function get_hub_data($month = '')
    {
        $this->ensure_tables();
        $cid = $this->cid();
        if ($month === '' || !preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));

        // Load COQ base rates for margin calculation
        $rm_gi = 100.70; $rm_ss = 235.00; $conv_kg = 24.50;
        if ($this->db->table_exists('coq_settings')) {
            $cfg = $this->db->get_where('coq_settings', array('company_id' => $cid))->row_array();
            if (!empty($cfg)) {
                $rm_gi = floatval($cfg['rm_gi_rate']);
                $rm_ss = floatval($cfg['rm_ss_rate']);
                $conv_kg = floatval($cfg['labor_per_kg']) + floatval($cfg['power_per_kg']) + floatval($cfg['packing_per_kg']) + floatval($cfg['overhead_per_kg']);
            }
        }

        // 1. Customer-Wise Profitability & Real Margin
        $profit_rows = array();
        if ($this->db->table_exists('customer_schedule_details') && $this->db->table_exists('customer_schedule')) {
            $sr = $this->db->query("
                SELECT C.name AS customer_name, P.name AS product_name,
                       SUM(CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2))) AS qty_kg,
                       AVG(CAST(COALESCE(NULLIF(A.rate,''),'0') AS DECIMAL(12,2))) AS sale_rate
                FROM customer_schedule_details A
                INNER JOIN customer_schedule B ON B.schedule_id = A.schedule_id
                LEFT JOIN customer C ON C.id = B.customer_id
                LEFT JOIN product P ON P.product_id = A.product_id
                WHERE B.status = 'Active' AND CAST(COALESCE(NULLIF(A.order_qty,''),'0') AS DECIMAL(12,2)) > 0
                GROUP BY C.name, P.name
                ORDER BY qty_kg DESC
                LIMIT 25
            ")->result_array();
            foreach ($sr as $r) {
                $qty  = floatval($r['qty_kg']);
                $sale = floatval($r['sale_rate']);
                $is_ss = (stripos((string)$r['product_name'], 'SS') !== false || stripos((string)$r['product_name'], '304') !== false || stripos((string)$r['product_name'], '316') !== false);
                $est_cost = ($is_ss ? $rm_ss : $rm_gi) + $conv_kg;
                $margin_kg = ($sale > 0) ? round($sale - $est_cost, 2) : 0;
                $margin_pct = ($sale > 0) ? round(($margin_kg / $sale) * 100, 1) : 0;
                $profit_rows[] = array(
                    'customer'   => $r['customer_name'] ?: 'Customer',
                    'product'    => $r['product_name'] ?: 'Wire Rope',
                    'mat'        => $is_ss ? 'SS' : 'GI',
                    'qty_kg'     => round($qty, 1),
                    'sale_rate'  => round($sale, 2),
                    'est_cost'   => round($est_cost, 2),
                    'margin_kg'  => $margin_kg,
                    'margin_pct' => $margin_pct,
                    'total_pl'   => round($margin_kg * $qty, 0),
                );
            }
        }

        // 2. SPC Control Chart (Breaking Load / Size from qc_test1)
        $spc_pts = array(); $spc_mean = 0; $spc_ucl = 0; $spc_lcl = 0; $spc_ooc = 0;
        if ($this->db->table_exists('qc_test1')) {
            $qrows = $this->db->query("
                SELECT id, coil_no, finish_size, CAST(COALESCE(NULLIF(breaking_load,''),'0') AS DECIMAL(12,2)) AS bl, save_date
                FROM qc_test1
                WHERE CAST(COALESCE(NULLIF(breaking_load,''),'0') AS DECIMAL(12,2)) > 0
                ORDER BY id DESC LIMIT 25
            ")->result_array();
            $qrows = array_reverse($qrows);
            $vals = array_map(function($x){ return floatval($x['bl']); }, $qrows);
            if (!empty($vals)) {
                $n = count($vals);
                $spc_mean = round(array_sum($vals) / $n, 1);
                $var = 0;
                foreach ($vals as $v) $var += pow($v - $spc_mean, 2);
                $sd = ($n > 1) ? sqrt($var / ($n - 1)) : 0;
                $spc_ucl = round($spc_mean + (3 * $sd), 1);
                $spc_lcl = max(0, round($spc_mean - (3 * $sd), 1));
                foreach ($qrows as $q) {
                    $bl = floatval($q['bl']);
                    $ooc = ($sd > 0 && ($bl > $spc_ucl || $bl < $spc_lcl));
                    if ($ooc) $spc_ooc++;
                    $spc_pts[] = array(
                        'label' => ($q['coil_no'] ?: ('#' . $q['id'])),
                        'bl'    => $bl,
                        'size'  => $q['finish_size'],
                        'ooc'   => $ooc,
                    );
                }
            }
        }

        // 3. Energy Logs + Daily Gate Meter Reading Reconciliation (from Maintenance/add_meter_reading)
        $energy_logs = $this->db->where('company_id', $cid)->order_by('log_month', 'DESC')->limit(12)->get('erp_energy_logs')->result_array();
        $daily_meter_map = array();
        if ($this->db->table_exists('energy_gate_reading')) {
            $dmr = $this->db->query("
                SELECT DATE_FORMAT(reading_date,'%Y-%m') AS ym, COUNT(*) AS cnt,
                       COALESCE(SUM(units_kwh),0) AS sum_kwh, COALESCE(SUM(total_cost),0) AS sum_cost
                FROM energy_gate_reading WHERE company_id = ?
                GROUP BY DATE_FORMAT(reading_date,'%Y-%m')
            ", array($cid))->result_array();
            foreach ($dmr as $dr) $daily_meter_map[$dr['ym']] = $dr;
        }
        $bill_by_mo = array();
        foreach ($energy_logs as $el) $bill_by_mo[$el['log_month']] = $el;
        $emo = array_unique(array_merge(array_keys($daily_meter_map), array_keys($bill_by_mo)));
        rsort($emo);
        $energy_recon = array();
        foreach ($emo as $ym) {
            $d = $daily_meter_map[$ym] ?? null;
            $b = $bill_by_mo[$ym] ?? null;
            $dk = $d ? round(floatval($d['sum_kwh']), 1) : 0.0;
            $bk = $b ? round(floatval($b['units_kwh']), 1) : 0.0;
            $energy_recon[] = array(
                'month'     => $ym,
                'day_cnt'   => $d ? intval($d['cnt']) : 0,
                'daily_kwh' => $dk,
                'has_bill'  => !empty($b),
                'bill_no'   => $b ? ($b['bill_no'] ?? '') : '',
                'bill_kwh'  => $bk,
                'bill_amt'  => $b ? round(floatval($b['total_bill']), 0) : 0,
                'diff_kwh'  => ($b && $d) ? round($bk - $dk, 1) : 0,
                'cost_kg'   => $b ? floatval($b['cost_per_kg']) : 0,
            );
        }
        $month_prod_kg = 0;
        if ($this->db->table_exists('production_entry')) {
            $mp = $this->db->query("SELECT COALESCE(SUM(total_qty),0) kg FROM production_entry WHERE entry_date BETWEEN ? AND ?", array($from, $to))->row_array();
            $month_prod_kg = round(floatval($mp['kg'] ?? 0), 1);
        }

        // 4. Tooling Life Tracker
        $tooling = $this->db->where('company_id', $cid)->order_by('id', 'ASC')->get('erp_tooling_life')->result_array();

        // 5. Poka-Yoke Alerts (Expired Calibration Gauges + Rejected RM Lots)
        $poka_alerts = array();
        if ($this->db->table_exists('iso_calibration')) {
            $exp = $this->db->query("SELECT equip_code, equip_name, next_due_date FROM iso_calibration WHERE company_id=? AND next_due_date < CURDATE() ORDER BY next_due_date ASC LIMIT 10", array($cid))->result_array();
            foreach ($exp as $e) {
                $poka_alerts[] = array('type' => 'Calibration Expired', 'level' => 'bad', 'msg' => "{$e['equip_code']} — {$e['equip_name']} expired on " . date('d-m-Y', strtotime($e['next_due_date'])) . " (Do not use for QC release!)");
            }
        }
        if ($this->db->table_exists('qc_rm_inspection')) {
            $rj = $this->db->query("SELECT rm_qc_no, invoice_no, overall_status FROM qc_rm_inspection WHERE UPPER(COALESCE(overall_status,'')) IN ('REJECT','REJECTED','FAIL','HOLD') ORDER BY id DESC LIMIT 5")->result_array();
            foreach ($rj as $r) {
                $poka_alerts[] = array('type' => 'RM Lot Blocked', 'level' => 'warn', 'msg' => "QC #{$r['rm_qc_no']} (Inv {$r['invoice_no']}) is {$r['overall_status']} — block issue to Stranding!");
            }
        }

        // 6. Auto PO Indents Log
        $indents = $this->db->table_exists('auto_rm_indents')
            ? $this->db->where('company_id', $cid)->order_by('id', 'DESC')->limit(15)->get('auto_rm_indents')->result_array()
            : array();

        // 7. Telegram Daily MIS Digest Preview
        $bd_today = $this->db->table_exists('maint_problem')
            ? intval($this->db->query("SELECT COUNT(*) c FROM maint_problem WHERE entry_date = CURDATE() AND COALESCE(active,'')!='Delete'")->row_array()['c'] ?? 0)
            : 0;
        $mis_text = "📊 <b>Metalcore Daily MIS Digest (" . date('d M Y') . ")</b>\n"
            . "🏭 Month Output: <b>" . number_format($month_prod_kg, 1) . " Kg</b>\n"
            . "🔬 SPC OOC Points: <b>{$spc_ooc}</b>\n"
            . "🛠 Today Breakdowns: <b>{$bd_today}</b>\n"
            . "🛡 Poka-Yoke Alerts: <b>" . count($poka_alerts) . "</b>\n"
            . "🛒 Auto RM Indents: <b>" . count($indents) . "</b>";

        return array(
            'month'         => $month,
            'month_prod_kg' => $month_prod_kg,
            'profit_rows'   => $profit_rows,
            'spc'           => array('points' => $spc_pts, 'mean' => $spc_mean, 'ucl' => $spc_ucl, 'lcl' => $spc_lcl, 'ooc' => $spc_ooc),
            'energy_logs'   => $energy_logs,
            'energy_recon'  => $energy_recon,
            'tooling'       => $tooling,
            'poka_alerts'   => $poka_alerts,
            'indents'       => $indents,
            'mis_text'      => $mis_text,
        );
    }

    public function trace_lot($q = '')
    {
        $q = trim((string)$q);
        $out = array('query' => $q, 'rm' => array(), 'prod' => array(), 'qc' => array());
        if ($q === '') return $out;
        $like = '%' . $this->db->escape_like_str($q) . '%';
        if ($this->db->table_exists('product_invoice_entry_details')) {
            $out['rm'] = $this->db->query("SELECT invoice_no, invoice_date, lotno, net FROM product_invoice_entry_details WHERE lotno LIKE ? OR invoice_no LIKE ? LIMIT 10", array($like, $like))->result_array();
        }
        if ($this->db->table_exists('production_entry')) {
            $out['prod'] = $this->db->query("SELECT entry_id, entry_date, shift, mc_id, spec_label, total_qty, qty_in_meter, input_wire_dia FROM production_entry WHERE spec_label LIKE ? OR input_wire_dia LIKE ? OR remarks LIKE ? ORDER BY entry_date DESC LIMIT 10", array($like, $like, $like))->result_array();
        }
        if ($this->db->table_exists('qc_test1')) {
            $out['qc'] = $this->db->query("SELECT id, coil_no, finish_size, breaking_load, qc_decision, save_date FROM qc_test1 WHERE coil_no LIKE ? OR finish_size LIKE ? OR remarks LIKE ? ORDER BY id DESC LIMIT 10", array($like, $like, $like))->result_array();
        }
        return $out;
    }
}
