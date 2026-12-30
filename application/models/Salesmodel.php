<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Salesmodel extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Erpmodulesmodel');
        $this->Erpmodulesmodel->ensure_all_tables();
    }

    public function cid()
    {
        $c = intval($this->session->userdata('company_id'));
        return $c > 0 ? $c : 1;
    }

    public function get_masters()
    {
        $fg = $this->db->query("
            SELECT product_id, name, size, hsn_code, COALESCE(sales_rate, 0) AS sales_rate,
                   COALESCE(purchase_rate, 0) AS purchase_rate
            FROM product
            WHERE product_type = 'FG' AND (status IS NULL OR status != 'Deleted')
            ORDER BY name ASC
        ")->result_array();

        $grades = $this->db->query("SELECT id, name FROM product_grade WHERE status = 'Active' ORDER BY name ASC")->result_array();
        $customers = $this->db->query("
            SELECT id, name, gst_no, address, city, state, telphone, email
            FROM customer WHERE status = 'Active' ORDER BY name ASC
        ")->result_array();

        $cid = $this->cid();
        $designs = array();
        if ($this->db->table_exists('product_design')) {
            $designs = $this->db->query("
                SELECT id, design_code, design_name, stage_no, fg_product_id, material_type,
                       grade_name, construction, nominal_dia_mm, total_wires, calc_wt_per_mtr_gm
                FROM product_design
                WHERE (company_id = ? OR COALESCE(company_id, 0) = 0) AND status = 'Active'
                ORDER BY stage_no DESC, design_name ASC
            ", array($cid))->result_array();
        }

        return array(
            'fg_products' => $fg,
            'grades'      => $grades,
            'customers'   => $customers,
            'designs'     => $designs,
        );
    }

    /**
     * Compute live weighted RM Cost/Kg from 3-Stage Product Design BOM + latest purchase invoice rates,
     * plus live factory average Energy kWh/Kg from energy_gate_reading & production_entry.
     */
    public function get_live_bom_cost($product_id, $design_id = 0)
    {
        $cid        = $this->cid();
        $product_id = intval($product_id);
        $design_id  = intval($design_id);

        // Locate matching product design filtered by company_id
        $design = null;
        if ($this->db->table_exists('product_design')) {
            if ($design_id > 0) {
                $design = $this->db->query("
                    SELECT * FROM product_design
                    WHERE id = ? AND (company_id = ? OR COALESCE(company_id, 0) = 0)
                    LIMIT 1
                ", array($design_id, $cid))->row_array();
            } elseif ($product_id > 0) {
                $design = $this->db->query("
                    SELECT * FROM product_design
                    WHERE (company_id = ? OR COALESCE(company_id, 0) = 0)
                      AND fg_product_id = ? AND status = 'Active'
                    ORDER BY stage_no DESC, id DESC LIMIT 1
                ", array($cid, $product_id))->row_array();
            }
        }

        // Latest ACTIVE RM purchase rates map (excludes Cancelled / Returned GRNs)
        $rm_rates = array();
        $prods = $this->db->query("SELECT product_id, name, COALESCE(purchase_rate, 0) AS purchase_rate, COALESCE(sales_rate, 0) AS sales_rate FROM product")->result_array();
        $prod_map = array();
        foreach ($prods as $p) {
            $pid = intval($p['product_id']);
            $prod_map[$pid] = $p;
            $rm_rates[$pid] = floatval($p['purchase_rate']);
        }
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry')) {
            $inv_rates = $this->db->query("
                SELECT D.product_id, D.price AS rate
                FROM product_invoice_entry_details D
                INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                INNER JOIN (
                    SELECT D2.product_id, MAX(D2.details_id) AS max_id
                    FROM product_invoice_entry_details D2
                    INNER JOIN product_invoice_entry I2 ON I2.product_invoice_entry_id = D2.product_invoice_entry_id
                    WHERE I2.status = 'Active' AND CAST(D2.price AS DECIMAL(12,2)) > 0
                    GROUP BY D2.product_id
                ) X ON X.max_id = D.details_id
                WHERE I.status = 'Active'
            ")->result_array();
            foreach ($inv_rates as $ir) {
                $r = floatval($ir['rate']);
                if ($r > 0) $rm_rates[intval($ir['product_id'])] = $r;
            }
        }

        // Recursively explode design items to leaf RM wires (grams/meter)
        $bom_lines = array();
        $total_gm  = 0.0;
        $total_cost_gm = 0.0;

        if (!empty($design) && $this->db->table_exists('product_design_items')) {
            $explode = function($did, $mult = 1, $wt_mult = 1.0, $depth = 0) use (&$explode, &$bom_lines, &$total_gm, &$total_cost_gm, $rm_rates, $prod_map) {
                if ($depth >= 5) {
                    return;
                }
                $items = $this->db->query("SELECT * FROM product_design_items WHERE design_id = ? ORDER BY id ASC", array($did))->result_array();
                foreach ($items as $it) {
                    $sub_id = intval($it['sub_design_id'] ?? 0);
                    if ($sub_id > 0) {
                        $sub_qty = max(1, intval($it['wire_qty'] ?? 1));
                        $lf = (isset($it['lay_factor']) && floatval($it['lay_factor']) > 0) ? floatval($it['lay_factor']) : 1.0;
                        $explode($sub_id, $mult * $sub_qty, $wt_mult * $sub_qty * $lf, $depth + 1);
                    } else {
                        $cnt = max(1, intval($it['line_total_wires'] ?? ($it['wire_qty'] ?? 1))) * $mult;
                        $rm_pid = intval($it['rm_product_id'] ?? 0);
                        $wt_gm  = floatval($it['line_wt_per_mtr_gm'] ?? 0) * $wt_mult;
                        if ($wt_gm <= 0) $wt_gm = 1.0 * $cnt;
                        $rate = ($rm_pid > 0 && isset($rm_rates[$rm_pid]) && $rm_rates[$rm_pid] > 0) ? $rm_rates[$rm_pid] : 120.0;
                        $rm_name = ($rm_pid > 0 && isset($prod_map[$rm_pid])) ? $prod_map[$rm_pid]['name'] : (!empty($it['component_label']) ? $it['component_label'] : 'Fine Wire RM');
                        $total_gm += $wt_gm;
                        $total_cost_gm += ($wt_gm * $rate);
                        $bom_lines[] = array(
                            'rm_product_id' => $rm_pid,
                            'rm_name'       => $rm_name,
                            'wire_count'    => $cnt,
                            'wt_gm'         => round($wt_gm, 3),
                            'rm_rate_kg'    => round($rate, 2),
                        );
                    }
                }
            };
            $explode(intval($design['id']), 1, 1.0, 0);
        }

        $has_bom = ($total_gm > 0);
        $weighted_rm_rate = $has_bom ? round($total_cost_gm / $total_gm, 2) : 0.0;
        if ($weighted_rm_rate <= 0 && $product_id > 0 && isset($prod_map[$product_id])) {
            $p = $prod_map[$product_id];
            if (floatval($p['purchase_rate']) > 0) {
                $weighted_rm_rate = round(floatval($p['purchase_rate']), 2);
            } else {
                $is_ss = (stripos($p['name'], 'SS') !== false);
                $weighted_rm_rate = $is_ss ? 265.00 : 118.00;
            }
        }

        // Live avg kWh per Kg & scrap % over last 30 days (filtered by company_id on energy_gate_reading)
        $power_kwh_per_kg = 0.35;
        $power_rate_kwh   = 9.00;
        $scrap_loss_pct   = 2.5;
        $prod_kg_30d      = 0.0;

        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT COALESCE(SUM(CAST(total_qty AS DECIMAL(12,2))), 0) AS kg,
                       COALESCE(SUM(CAST(scrap_qty AS DECIMAL(12,2))), 0) AS scrap_kg
                FROM production_entry
                WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ")->row_array();
            $prod_kg_30d = floatval($pr['kg'] ?? 0);
            $scr_kg_30d  = floatval($pr['scrap_kg'] ?? 0);
            if (($prod_kg_30d + $scr_kg_30d) > 0 && $scr_kg_30d > 0) {
                $scrap_loss_pct = round(min(8.0, max(1.5, ($scr_kg_30d / ($prod_kg_30d + $scr_kg_30d)) * 100.0)), 1);
            }
        }

        if ($this->db->table_exists('energy_gate_reading')) {
            $en = $this->db->query("
                SELECT COALESCE(SUM(units_kwh), 0) AS kwh,
                       COALESCE(SUM(total_cost), 0) AS cost
                FROM energy_gate_reading
                WHERE company_id = ? AND reading_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ", array($cid))->row_array();
            $kwh = floatval($en['kwh'] ?? 0);
            $cst = floatval($en['cost'] ?? 0);
            if ($kwh > 0 && $cst > 0) {
                $power_rate_kwh = round($cst / $kwh, 2);
            }
            if ($kwh > 0 && $prod_kg_30d > 0) {
                $power_kwh_per_kg = round(min(5.0, max(0.05, $kwh / $prod_kg_30d)), 3);
            }
        }

        $scrap_cost_kg   = round($weighted_rm_rate * ($scrap_loss_pct / 100.0), 2);
        $power_cost_kg   = round($power_kwh_per_kg * $power_rate_kwh, 2);
        $conv_cost_kg    = 14.50; // Direct labour (6.50) + spool/packing (3.50) + factory overhead (4.50)
        $mfg_cost_per_kg = ($weighted_rm_rate > 0)
            ? round($weighted_rm_rate + $scrap_cost_kg + $power_cost_kg + $conv_cost_kg, 2)
            : 0.0;
        $min_healthy_rate = round($mfg_cost_per_kg * 1.10, 2);
        $cost_source = $has_bom
            ? ('Live BOM + Scrap (' . round($scrap_loss_pct, 1) . '%)')
            : 'Est. Benchmark';

        $sale_rate = ($product_id > 0 && isset($prod_map[$product_id])) ? floatval($prod_map[$product_id]['sales_rate']) : 0.0;

        return array(
            'design'           => $design,
            'bom_lines'        => $bom_lines,
            'rm_cost_per_kg'   => $weighted_rm_rate,
            'scrap_loss_pct'   => $scrap_loss_pct,
            'power_kwh_per_kg' => $power_kwh_per_kg,
            'power_rate_kwh'   => $power_rate_kwh,
            'mfg_cost_per_kg'  => $mfg_cost_per_kg,
            'min_healthy_rate' => $min_healthy_rate,
            'cost_source'      => $cost_source,
            'avg_kwh_per_kg'   => $power_kwh_per_kg,
            'avg_power_rate'   => $power_rate_kwh,
            'sale_rate'        => $sale_rate,
            'product_name'     => ($product_id > 0 && isset($prod_map[$product_id])) ? $prod_map[$product_id]['name'] : '',
        );
    }

    /**
     * Fast batch floor-cost Margin Guard map for all active FG products.
     * Returns [product_id => ['mfg_cost_kg' => ..., 'rm_cost_kg' => ..., 'min_rate_10pct' => ..., 'source' => ...]]
     */
    public function get_fg_margin_guard_map($cid = 0)
    {
        $cid = intval($cid) > 0 ? intval($cid) : $this->cid();
        $map = array();
        if (!$this->db->table_exists('product')) {
            return $map;
        }

        // 1. All products (RM + FG) for fast in-memory lookup
        $all_prods = $this->db->query("
            SELECT product_id, name, product_type, status,
                   COALESCE(purchase_rate, 0) AS purchase_rate,
                   COALESCE(sales_rate, 0) AS sales_rate
            FROM product
        ")->result_array();
        $rm_rates = array();
        $fg_prods = array();
        foreach ($all_prods as $p) {
            $pid = intval($p['product_id']);
            $rm_rates[$pid] = floatval($p['purchase_rate']);
            $ptype = trim((string)($p['product_type'] ?? ''));
            $pst   = trim((string)($p['status'] ?? 'Active'));
            if (in_array($ptype, array('FG', 'Finished Goods'), true) && !in_array($pst, array('Delete', 'Deleted', 'Cancelled', 'Inactive'), true)) {
                $fg_prods[$pid] = $p;
            }
        }
        if (empty($fg_prods)) {
            return $map;
        }

        // 2. Latest saved Costing Sheets per product_id
        $saved_cost = array();
        if ($this->db->table_exists('erp_product_costing')) {
            $crows = $this->db->query("
                SELECT C.product_id, C.rm_cost_per_kg, C.total_mfg_cost_per_kg
                FROM erp_product_costing C
                INNER JOIN (
                    SELECT product_id, MAX(id) AS max_id
                    FROM erp_product_costing
                    WHERE company_id = ? AND product_id > 0
                    GROUP BY product_id
                ) X ON X.max_id = C.id
            ", array($cid))->result_array();
            foreach ($crows as $cr) {
                $mfg = floatval($cr['total_mfg_cost_per_kg']);
                if ($mfg > 0) {
                    $saved_cost[intval($cr['product_id'])] = array(
                        'mfg' => round($mfg, 2),
                        'rm'  => round(floatval($cr['rm_cost_per_kg']), 2),
                    );
                }
            }
        }

        // 3. Latest ACTIVE RM GRN invoice rates (excluding Cancelled / Returned invoices)
        if ($this->db->table_exists('product_invoice_entry_details') && $this->db->table_exists('product_invoice_entry')) {
            $inv_rates = $this->db->query("
                SELECT D.product_id, D.price AS rate
                FROM product_invoice_entry_details D
                INNER JOIN product_invoice_entry I ON I.product_invoice_entry_id = D.product_invoice_entry_id
                INNER JOIN (
                    SELECT D2.product_id, MAX(D2.details_id) AS max_id
                    FROM product_invoice_entry_details D2
                    INNER JOIN product_invoice_entry I2 ON I2.product_invoice_entry_id = D2.product_invoice_entry_id
                    WHERE I2.status = 'Active' AND CAST(D2.price AS DECIMAL(12,2)) > 0
                    GROUP BY D2.product_id
                ) X ON X.max_id = D.details_id
                WHERE I.status = 'Active'
            ")->result_array();
            foreach ($inv_rates as $ir) {
                $r = floatval($ir['rate']);
                if ($r > 0) $rm_rates[intval($ir['product_id'])] = $r;
            }
        }

        // 4. Factory 30-day energy & scrap rates (1 batch query each)
        $power_kwh_per_kg = 0.35;
        $power_rate_kwh   = 9.00;
        $scrap_loss_pct   = 2.5;
        $prod_kg_30d      = 0.0;
        if ($this->db->table_exists('production_entry')) {
            $pr = $this->db->query("
                SELECT COALESCE(SUM(CAST(total_qty AS DECIMAL(12,2))), 0) AS kg,
                       COALESCE(SUM(CAST(scrap_qty AS DECIMAL(12,2))), 0) AS scrap_kg
                FROM production_entry
                WHERE entry_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ")->row_array();
            $prod_kg_30d = floatval($pr['kg'] ?? 0);
            $scr_kg_30d  = floatval($pr['scrap_kg'] ?? 0);
            if (($prod_kg_30d + $scr_kg_30d) > 0 && $scr_kg_30d > 0) {
                $scrap_loss_pct = round(min(8.0, max(1.5, ($scr_kg_30d / ($prod_kg_30d + $scr_kg_30d)) * 100.0)), 1);
            }
        }
        if ($this->db->table_exists('energy_gate_reading')) {
            $en = $this->db->query("
                SELECT COALESCE(SUM(units_kwh), 0) AS kwh,
                       COALESCE(SUM(total_cost), 0) AS cost
                FROM energy_gate_reading
                WHERE company_id = ? AND reading_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            ", array($cid))->row_array();
            $kwh = floatval($en['kwh'] ?? 0);
            $cst = floatval($en['cost'] ?? 0);
            if ($kwh > 0 && $cst > 0) {
                $power_rate_kwh = round($cst / $kwh, 2);
            }
            if ($kwh > 0 && $prod_kg_30d > 0) {
                $power_kwh_per_kg = round(min(5.0, max(0.05, $kwh / $prod_kg_30d)), 3);
            }
        }
        $power_cost_kg = round($power_kwh_per_kg * $power_rate_kwh, 2);
        $conv_cost_kg  = 14.50;

        // 5. Batch preload active Product Designs & BOM Items into memory (zero N+1 queries)
        $fg_design_map = array();
        $design_items  = array();
        if ($this->db->table_exists('product_design') && $this->db->table_exists('product_design_items')) {
            $drows = $this->db->query("
                SELECT id, fg_product_id, stage_no
                FROM product_design
                WHERE (company_id = ? OR COALESCE(company_id, 0) = 0) AND status = 'Active'
                ORDER BY stage_no DESC, id DESC
            ", array($cid))->result_array();
            foreach ($drows as $dr) {
                $fpid = intval($dr['fg_product_id']);
                if ($fpid > 0 && !isset($fg_design_map[$fpid])) {
                    $fg_design_map[$fpid] = intval($dr['id']);
                }
            }
            $irows = $this->db->query("
                SELECT design_id, sub_design_id, rm_product_id, wire_qty, line_total_wires, line_wt_per_mtr_gm, lay_factor
                FROM product_design_items
                ORDER BY id ASC
            ")->result_array();
            foreach ($irows as $it) {
                $design_items[intval($it['design_id'])][] = $it;
            }
        }

        $explode_mem = function($did, $mult = 1, $wt_mult = 1.0, $depth = 0) use (&$explode_mem, &$design_items, $rm_rates) {
            if ($depth >= 5 || empty($design_items[$did])) {
                return array(0.0, 0.0);
            }
            $tgm = 0.0;
            $tcost = 0.0;
            foreach ($design_items[$did] as $it) {
                $sub_id = intval($it['sub_design_id'] ?? 0);
                if ($sub_id > 0) {
                    $sub_qty = max(1, intval($it['wire_qty'] ?? 1));
                    $lf = (isset($it['lay_factor']) && floatval($it['lay_factor']) > 0) ? floatval($it['lay_factor']) : 1.0;
                    list($cg, $cc) = $explode_mem($sub_id, $mult * $sub_qty, $wt_mult * $sub_qty * $lf, $depth + 1);
                    $tgm += $cg;
                    $tcost += $cc;
                } else {
                    $cnt = max(1, intval($it['line_total_wires'] ?? ($it['wire_qty'] ?? 1))) * $mult;
                    $rm_pid = intval($it['rm_product_id'] ?? 0);
                    $wt_gm  = floatval($it['line_wt_per_mtr_gm'] ?? 0) * $wt_mult;
                    if ($wt_gm <= 0) $wt_gm = 1.0 * $cnt;
                    $rate = ($rm_pid > 0 && isset($rm_rates[$rm_pid]) && $rm_rates[$rm_pid] > 0) ? $rm_rates[$rm_pid] : 120.0;
                    $tgm += $wt_gm;
                    $tcost += ($wt_gm * $rate);
                }
            }
            return array($tgm, $tcost);
        };

        foreach ($fg_prods as $pid => $p) {
            if (isset($saved_cost[$pid])) {
                $mfg = $saved_cost[$pid]['mfg'];
                $rmc = $saved_cost[$pid]['rm'];
                $src = 'Costing Sheet';
            } else {
                $rmc = 0.0;
                $src = 'Est. Benchmark';
                if (isset($fg_design_map[$pid])) {
                    list($tgm, $tcost) = $explode_mem($fg_design_map[$pid], 1, 1.0, 0);
                    if ($tgm > 0) {
                        $rmc = round($tcost / $tgm, 2);
                        $src = 'Live BOM + Scrap (' . round($scrap_loss_pct, 1) . '%)';
                    }
                }
                if ($rmc <= 0) {
                    if (floatval($p['purchase_rate']) > 0) {
                        $rmc = round(floatval($p['purchase_rate']), 2);
                    } else {
                        $is_ss = (stripos((string)$p['name'], 'SS') !== false);
                        $rmc = $is_ss ? 265.00 : 118.00;
                    }
                }
                $scrap_rs = round($rmc * ($scrap_loss_pct / 100.0), 2);
                $mfg = round($rmc + $scrap_rs + $power_cost_kg + $conv_cost_kg, 2);
            }
            $map[$pid] = array(
                'mfg_cost_kg'    => round($mfg, 2),
                'rm_cost_kg'     => round($rmc, 2),
                'min_rate_10pct' => round($mfg * 1.10, 2),
                'source'         => $src,
            );
        }

        return $map;
    }

    public function get_costing_list()
    {
        $cid = $this->cid();
        return $this->db->query("
            SELECT * FROM erp_product_costing
            WHERE company_id = ?
            ORDER BY id DESC LIMIT 100
        ", array($cid))->result_array();
    }

    /**
     * Order-wise Profitability combining Dispatch Invoices & Latest Product Costing Sheets
     */
    public function get_order_profitability()
    {
        $cid = $this->cid();
        $fg_guard = $this->get_fg_margin_guard_map($cid);

        $rows = array();
        if ($this->db->table_exists('dispatch') && $this->db->table_exists('dispatch_details')) {
            $rows = $this->db->query("
                SELECT D.dispatch_id, D.dispatch_no, D.entry_date,
                       COALESCE(C.name, CONCAT('Customer #', D.customer_id)) AS customer_name,
                       DD.product_id, COALESCE(P.name, CONCAT('Product #', DD.product_id)) AS product_name,
                       CAST(DD.qty AS DECIMAL(12,2)) AS qty_kg,
                       CAST(DD.rate AS DECIMAL(12,2)) AS sale_rate
                FROM dispatch_details DD
                INNER JOIN dispatch D ON D.dispatch_id = DD.dispatch_id
                LEFT JOIN customer C ON C.id = D.customer_id
                LEFT JOIN product P ON P.product_id = DD.product_id
                WHERE D.is_it_cancel = '0'
                ORDER BY D.entry_date DESC, D.dispatch_id DESC
                LIMIT 60
            ")->result_array();
        }

        $bom_cache = array();
        foreach ($rows as &$r) {
            $pid = intval($r['product_id']);
            $qty = floatval($r['qty_kg']);
            $sr  = floatval($r['sale_rate']);
            $is_ss = (stripos($r['product_name'], 'SS') !== false);

            if (isset($fg_guard[$pid]) && floatval($fg_guard[$pid]['mfg_cost_kg']) > 0) {
                $mfg = floatval($fg_guard[$pid]['mfg_cost_kg']);
                $r['cost_source'] = $fg_guard[$pid]['source'];
            } else {
                if (!isset($bom_cache[$pid])) {
                    $bom_cache[$pid] = $this->get_live_bom_cost($pid, 0);
                }
                $bc = $bom_cache[$pid];
                $mfg_calc = floatval($bc['mfg_cost_per_kg'] ?? 0);
                if ($mfg_calc > 0) {
                    $mfg = $mfg_calc;
                    $r['cost_source'] = $bc['cost_source'] ?? ('Live BOM + Scrap (' . round(floatval($bc['scrap_loss_pct'] ?? 2.5), 1) . '%)');
                } else {
                    $rm_kg = floatval($bc['rm_cost_per_kg'] ?? 0);
                    if ($rm_kg > 0) {
                        $scrap_pct = floatval($bc['scrap_loss_pct'] ?? 2.5);
                        $scrap_rs  = $rm_kg * ($scrap_pct / 100.0);
                        $pwr_rs    = floatval($bc['power_kwh_per_kg'] ?? 0.35) * floatval($bc['power_rate_kwh'] ?? 9.0);
                        $mfg = $rm_kg + $scrap_rs + $pwr_rs + 14.50;
                        $r['cost_source'] = 'Live BOM + Scrap (' . round($scrap_pct, 1) . '%)';
                    } else {
                        $mfg = $is_ss ? 290.00 : 140.00;
                        $r['cost_source'] = 'Est. Benchmark';
                    }
                }
            }

            $r['mfg_cost_kg']   = round($mfg, 2);
            $r['profit_per_kg'] = round($sr - $mfg, 2);
            $r['revenue']       = round($qty * $sr, 2);
            $r['total_cost']    = round($qty * $mfg, 2);
            $r['net_profit']    = round($r['revenue'] - $r['total_cost'], 2);
            $r['margin_pct']    = ($r['revenue'] > 0) ? round(($r['net_profit'] / $r['revenue']) * 100, 1) : 0.0;
            $r['guard_status']  = ($r['margin_pct'] < 0) ? 'LOSS' : (($r['margin_pct'] < 10) ? 'LOW' : 'HEALTHY');
        }
        unset($r);
        return $rows;
    }

    public function next_doc_no($table, $col, $prefix)
    {
        $cid = $this->cid();
        $pfx = $prefix . '-' . date('Ym') . '-';
        $row = $this->db->query("SELECT COUNT(*) AS cnt FROM `$table` WHERE company_id = ? AND `$col` LIKE ?", array($cid, $pfx . '%'))->row_array();
        $num = intval($row['cnt'] ?? 0) + 1;
        while ($this->db->query("SELECT id FROM `$table` WHERE company_id = ? AND `$col` = ?", array($cid, $pfx . str_pad($num, 3, '0', STR_PAD_LEFT)))->num_rows() > 0) {
            $num++;
        }
        return $pfx . str_pad($num, 3, '0', STR_PAD_LEFT);
    }

    public function get_quotations($status = '')
    {
        $cid = $this->cid();
        $where = "Q.company_id = ?";
        $params = array($cid);
        if ($status !== '' && $status !== 'All') {
            $where .= " AND Q.status = ?";
            $params[] = $status;
        }
        return $this->db->query("
            SELECT Q.*,
                   (SELECT COUNT(*) FROM erp_quotation_items QI WHERE QI.quotation_id = Q.id) AS item_count,
                   (SELECT COALESCE(SUM(QI.qty_kg), 0) FROM erp_quotation_items QI WHERE QI.quotation_id = Q.id) AS total_kg
            FROM erp_quotations Q
            WHERE $where
            ORDER BY Q.id DESC
            LIMIT 120
        ", $params)->result_array();
    }

    public function get_quotation_full($id)
    {
        $cid = $this->cid();
        $hdr = $this->db->query("SELECT * FROM erp_quotations WHERE id = ? AND company_id = ? LIMIT 1", array(intval($id), $cid))->row_array();
        if (empty($hdr)) return null;
        $items = $this->db->query("SELECT * FROM erp_quotation_items WHERE quotation_id = ? ORDER BY id ASC", array(intval($id)))->result_array();
        return array('header' => $hdr, 'items' => $items);
    }

    /**
     * Fetch customer's assigned products, agreed rates, and custom invoice names from customer_rate (Customer/add)
     */
    public function get_customer_assigned_rates($customer_id)
    {
        $customer_id = intval($customer_id);
        if ($customer_id <= 0 || !$this->db->table_exists('customer_rate')) {
            return array();
        }
        return $this->db->query("
            SELECT CR.customer_rate_id, CR.customer_id, CR.product_id,
                   CAST(COALESCE(NULLIF(CR.rate,''), '0') AS DECIMAL(12,2)) AS rate,
                   COALESCE(CR.custname, '') AS custname,
                   COALESCE(P.name, CONCAT('Product #', CR.product_id)) AS product_name,
                   COALESCE(P.size, '') AS size
            FROM customer_rate CR
            LEFT JOIN product P ON P.product_id = CR.product_id
            WHERE CR.customer_id = ?
            ORDER BY CR.customer_rate_id ASC
        ", array($customer_id))->result_array();
    }

    /**
     * Two-way sync: upsert negotiated product rate & customer invoice name from Quotation back into customer_rate
     */
    public function sync_customer_rates_from_quote($customer_id, $items)
    {
        $customer_id = intval($customer_id);
        if ($customer_id <= 0 || empty($items) || !$this->db->table_exists('customer_rate')) {
            return 0;
        }
        $synced = 0;
        $user = (string)($this->session->userdata('login_emp_id') ?: '1');
        $today = date('Y-m-d');
        foreach ($items as $it) {
            $pid = intval($it['product_id'] ?? 0);
            $rate = floatval($it['rate_per_kg'] ?? 0);
            if ($pid <= 0 || $rate <= 0) continue;
            $inv_name = trim((string)($it['item_notes'] ?? ''));
            if ($inv_name === '') $inv_name = trim((string)($it['product_name'] ?? ''));
            $ex = $this->db->get_where('customer_rate', array('customer_id' => $customer_id, 'product_id' => $pid))->row_array();
            if (!empty($ex)) {
                $upd = array('rate' => (string)$rate, 'save_by' => $user, 'save_date' => $today);
                if ($inv_name !== '') $upd['custname'] = $inv_name;
                $this->db->where('customer_rate_id', $ex['customer_rate_id'])->update('customer_rate', $upd);
            } else {
                $this->db->insert('customer_rate', array(
                    'customer_id' => $customer_id,
                    'product_id'  => $pid,
                    'rate'        => (string)$rate,
                    'custname'    => $inv_name,
                    'save_by'     => $user,
                    'save_date'   => $today,
                ));
            }
            $synced++;
        }
        return $synced;
    }
}
