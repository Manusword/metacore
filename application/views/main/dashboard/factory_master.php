<?php
$from_date   = $dash['from_date'] ?? date('Y-m-d', strtotime('-29 days'));
$to_date     = $dash['to_date'] ?? date('Y-m-d');
$days_span   = (int)($dash['days_span'] ?? 30);
$po_store    = $dash['po_store'] ?? array();
$prod        = $dash['prod'] ?? array();
$disp        = $dash['disp'] ?? array();
$mach        = $dash['mach'] ?? array();
$energy      = $dash['energy'] ?? array();
$acc         = $dash['acc'] ?? array();
$daily_pulse = $dash['daily_pulse'] ?? array();

$po_kpi   = $po_store['po_kpi'] ?? array();
$buckets  = $po_store['buckets'] ?? array();
$pkpi     = $prod['kpi'] ?? array();
$dkpi     = $disp['kpi'] ?? array();
$mkpi     = $mach['kpi'] ?? array();
$ekpi     = $energy['kpi'] ?? array();

$rm_val   = floatval($buckets['RM']['est_val'] ?? 0);
$con_val  = floatval($buckets['Consumable']['est_val'] ?? 0);
$oth_val  = floatval($buckets['Other']['est_val'] ?? 0);
$store_val = $rm_val + $con_val + $oth_val;

$rm_kg    = floatval($buckets['RM']['store_qty'] ?? 0);
$wip_kg   = floatval($po_store['total_wip_kg'] ?? 0);
$fg_kg    = floatval($dkpi['total_fg_kg'] ?? 0);
$low_cnt  = count($po_store['low_stock_alerts'] ?? array());
$ret_cnt  = intval($dash['returns_cnt'] ?? 0);
$rgp_cnt  = intval($dash['rgp_open_cnt'] ?? 0);

$todayYmd   = date('Y-m-d');
$last7Ymd   = date('Y-m-d', strtotime('-6 days'));
$last30Ymd  = date('Y-m-d', strtotime('-29 days'));
$last60Ymd  = date('Y-m-d', strtotime('-59 days'));
$monthStart = date('Y-m-01');
?>
<style>
    .fmd-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .fmd-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 14px 18px; margin-bottom: 14px;
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        box-shadow: var(--erp-shadow);
    }
    .fmd-hero h4 { margin: 0; font-size: 18px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .fmd-hero p  { margin: 2px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .fmd-filter  { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .fmd-filter input[type="date"] {
        background: var(--erp-surface-2); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong);
        border-radius: 8px; padding: 5px 9px; font-size: 12px;
    }
    .fmd-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
        font-size: 12px; font-weight: 700; text-decoration: none !important; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong) !important; cursor: pointer;
    }
    .fmd-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
    .fmd-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
    .fmd-chip {
        padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text);
    }
    .fmd-chip.active, .fmd-chip:hover { background: #e37209; border-color: #e37209; color: #fff; }

    .fmd-navstrip {
        display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 14px;
    }
    .fmd-navpill {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px;
        font-size: 11.5px; font-weight: 700; text-decoration: none !important;
        background: var(--erp-surface); border: 1px solid var(--erp-border-strong); color: var(--erp-text-strong) !important;
        box-shadow: var(--erp-shadow);
    }
    .fmd-navpill:hover { border-color: #e37209; color: var(--erp-accent-text) !important; transform: translateY(-1px); }
    .fmd-navpill .dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }

    .fmd-kpis { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1250px) { .fmd-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .fmd-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .fmd-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 13px 15px; border-left: 4px solid #e37209; box-shadow: var(--erp-shadow);
    }
    .fmd-kpi.green  { border-left-color: #10b981; }
    .fmd-kpi.cyan   { border-left-color: #06b6d4; }
    .fmd-kpi.amber  { border-left-color: #f59e0b; }
    .fmd-kpi.purple { border-left-color: #8b5cf6; }
    .fmd-kpi.red    { border-left-color: #ef4444; }
    .fmd-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .fmd-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 4px 0 2px; line-height: 1.15; }
    .fmd-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .fmd-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border);
        border-radius: 14px; padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .fmd-sec {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
        font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: .55px;
        color: var(--erp-text-strong); margin-bottom: 12px; padding-bottom: 8px;
        border-bottom: 1px solid var(--erp-border);
    }
    .fmd-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .fmd-tbl th {
        background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
        text-transform: uppercase; font-weight: 800; padding: 8px 9px;
        border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .fmd-tbl td { padding: 7px 9px; border-bottom: 1px solid var(--erp-border); color: var(--erp-text); vertical-align: middle; }
    .fmd-tbl tr:hover td { background: var(--erp-row-hover); }
    .fmd-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .fmd-b.ok   { background: var(--erp-green-soft); color: var(--erp-green); }
    .fmd-b.warn { background: var(--erp-amber-soft); color: var(--erp-amber); }
    .fmd-b.bad  { background: var(--erp-red-soft);   color: var(--erp-red); }
    .fmd-b.info { background: var(--erp-cyan-soft);  color: var(--erp-cyan); }
    .fmd-card .apexcharts-tooltip {
        background: #0f172a !important;
        color: #f8fafc !important;
        border: 1px solid #334155 !important;
        box-shadow: 0 10px 26px rgba(0,0,0,0.42) !important;
        z-index: 99 !important;
        opacity: 1 !important;
    }
    html[data-theme="light"] .fmd-card .apexcharts-tooltip {
        background: #ffffff !important;
        color: #0f172a !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: 0 10px 24px rgba(15,23,42,0.16) !important;
    }
    .fmd-card .apexcharts-tooltip * { color: inherit !important; }
</style>

<div class="main-content fmd-wrap">
    <!-- Hero Header -->
    <div class="fmd-hero">
        <div>
            <h4><i class="i-Bar-Chart text-warning"></i> Factory Dashboard</h4>
            <p><?php echo $days_span; ?>-Day Live Plant Overview</p>
        </div>
        <div class="fmd-filter">
            <a href="<?php echo base_url('index.php/Iso/qms_swot_analysis'); ?>" target="_blank" rel="noopener" class="iso-link-btn" title="Open AI SWOT Analysis Report">🧠 SWOT Analysis</a>
            <button type="button" class="fmd-chip <?php echo ($from_date === $last7Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickFmDash('<?php echo $last7Ymd; ?>','<?php echo $todayYmd; ?>')">7D</button>
            <button type="button" class="fmd-chip <?php echo ($from_date === $last30Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickFmDash('<?php echo $last30Ymd; ?>','<?php echo $todayYmd; ?>')">Last 30 Days</button>
            <button type="button" class="fmd-chip <?php echo ($from_date === $monthStart && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickFmDash('<?php echo $monthStart; ?>','<?php echo $todayYmd; ?>')">This Month</button>
            <button type="button" class="fmd-chip <?php echo ($from_date === $last60Ymd && $to_date === $todayYmd) ? 'active' : ''; ?>" onclick="quickFmDash('<?php echo $last60Ymd; ?>','<?php echo $todayYmd; ?>')">60D</button>
            <input type="date" id="fmd_fdate" value="<?php echo htmlspecialchars($from_date); ?>">
            <span style="color:var(--erp-text-muted); font-size:11.5px;">to</span>
            <input type="date" id="fmd_tdate" value="<?php echo htmlspecialchars($to_date); ?>">
            <button type="button" class="fmd-btn primary" onclick="reloadFmDash()">Apply</button>
        </div>
    </div>

    <!-- Quick Sub-Dashboard Navigation Pills -->
    <div class="fmd-navstrip">
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Dwm/calendar'); ?>"><span class="dot" style="background:#f59e0b;"></span> 📅 Factory Calendar</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/production_dashboard'); ?>"><span class="dot" style="background:#10b981;"></span> Production</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/dispatch_dashboard'); ?>"><span class="dot" style="background:#06b6d4;"></span> Dispatch &amp; FG</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/po_store_dashboard'); ?>"><span class="dot" style="background:#e37209;"></span> PO &amp; Store Stock</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/machine_dashboard'); ?>"><span class="dot" style="background:#ef4444;"></span> Machines &amp; Maint.</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/energy_dashboard'); ?>"><span class="dot" style="background:#f59e0b;"></span> Energy</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/returns_dashboard'); ?>"><span class="dot" style="background:#8b5cf6;"></span> Returns &amp; RGP (<?php echo $ret_cnt; ?>)</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?account/dashboard'); ?>"><span class="dot" style="background:#22c55e;"></span> Accounts</a>
        <a class="fmd-navpill" href="<?php echo base_url('index.php/Welcome/home?Welcome/hr2'); ?>"><span class="dot" style="background:#38bdf8;"></span> HR (<?php echo intval($dash['active_employees'] ?? 0); ?> Staff)</a>
    </div>

    <!-- 6 Executive KPI Cards -->
    <div class="fmd-kpis">
        <div class="fmd-kpi green">
            <div class="kl">Wire Production</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo number_format(floatval($pkpi['total_kg'] ?? 0), 1); ?> Kg</div>
            <div class="ks">Eff: <b><?php echo number_format(floatval($pkpi['avg_eff'] ?? 0), 1); ?>%</b> &bull; Scrap: <?php echo number_format(floatval($pkpi['total_scrap'] ?? 0), 1); ?> Kg</div>
        </div>
        <div class="fmd-kpi cyan">
            <div class="kl">Dispatched &amp; Sales</div>
            <div class="kv" style="color:var(--erp-cyan);">₹<?php echo number_format(floatval($dkpi['grand_amt'] ?? 0), 0); ?></div>
            <div class="ks"><?php echo number_format(floatval($dkpi['net_kg'] ?? 0), 1); ?> Kg &bull; <?php echo intval($dkpi['bills_cnt'] ?? 0); ?> Bills</div>
        </div>
        <div class="fmd-kpi">
            <div class="kl">Order Backlog &amp; FG</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo number_format(floatval($dkpi['total_pending_kg'] ?? 0), 0); ?> Kg</div>
            <div class="ks">FG Ready: <b><?php echo number_format($fg_kg, 0); ?> Kg</b> &bull; Short: <?php echo number_format(floatval($dkpi['total_shortage_kg'] ?? 0), 0); ?> Kg</div>
        </div>
        <div class="fmd-kpi amber">
            <div class="kl">Store Inventory Value</div>
            <div class="kv" style="color:var(--erp-amber);">₹<?php echo number_format($store_val, 0); ?></div>
            <div class="ks">RM: <?php echo number_format($rm_kg, 0); ?> Kg &bull; WIP: <?php echo number_format($wip_kg, 0); ?> Kg &bull; <?php echo $low_cnt; ?> Low</div>
        </div>
        <div class="fmd-kpi red">
            <div class="kl">Machine Availability</div>
            <div class="kv" style="color:<?php echo floatval($mkpi['avail_pct'] ?? 100) >= 85 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;"><?php echo number_format(floatval($mkpi['avail_pct'] ?? 100), 1); ?>%</div>
            <div class="ks"><?php echo intval($mkpi['working_mc'] ?? 0); ?>/<?php echo intval($mkpi['total_mc'] ?? 0); ?> Running &bull; <?php echo intval($mkpi['open_bds_cnt'] ?? 0); ?> Open BD</div>
        </div>
        <div class="fmd-kpi purple">
            <div class="kl">Power &amp; Cash Pulse</div>
            <div class="kv"><?php echo number_format(floatval($ekpi['total_kwh'] ?? 0), 0); ?> kWh</div>
            <div class="ks">Cash: <b>₹<?php echo number_format(floatval($acc['net_cash'] ?? 0), 0); ?></b> &bull; Open Actions: <?php echo $ret_cnt; ?></div>
        </div>
    </div>

    <!-- Live Smart Controls & Cashbook Strip -->
    <?php
        $fm_cid = intval($this->session->userdata('company_id')) ?: 1;
        $fm_today = date('Y-m-d');
        $fm_kamai = 0.0; $fm_karcha = 0.0;
        if ($this->db->table_exists('erp_daily_cashbook')) {
            $cbr = $this->db->query("
                SELECT COALESCE(SUM(CASE WHEN entry_type='Income' THEN amount ELSE 0 END),0) AS inc,
                       COALESCE(SUM(CASE WHEN entry_type='Expense' THEN amount ELSE 0 END),0) AS exp
                FROM erp_daily_cashbook WHERE company_id = ? AND entry_date = ?
            ", array($fm_cid, $fm_today))->row_array();
            $fm_kamai = floatval($cbr['inc'] ?? 0);
            $fm_karcha = floatval($cbr['exp'] ?? 0);
        }
        // Include today's actual Dispatch Sales & Purchase Invoices + period totals
        $fm_p_kamai = 0.0; $fm_p_karcha = 0.0;
        if ($this->db->table_exists('dispatch')) {
            $sdr = $this->db->query("SELECT COALESCE(SUM(grandtotal2),0) AS amt FROM dispatch WHERE DATE(entry_date) = ? AND COALESCE(is_it_cancel,0) = 0", array($fm_today))->row_array();
            $fm_kamai += floatval($sdr['amt'] ?? 0);
            $sdpr = $this->db->query("SELECT COALESCE(SUM(grandtotal2),0) AS amt FROM dispatch WHERE DATE(entry_date) BETWEEN ? AND ? AND COALESCE(is_it_cancel,0) = 0", array($from_date, $to_date))->row_array();
            $fm_p_kamai += floatval($sdpr['amt'] ?? 0);
        }
        if ($this->db->table_exists('product_invoice_entry')) {
            $pir = $this->db->query("SELECT COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))),0) AS amt FROM product_invoice_entry WHERE invoice_date = ? AND status = 'Active'", array($fm_today))->row_array();
            $fm_karcha += floatval($pir['amt'] ?? 0);
            $pipr = $this->db->query("SELECT COALESCE(SUM(CAST(COALESCE(NULLIF(grandtotal,''),'0') AS DECIMAL(15,2))),0) AS amt FROM product_invoice_entry WHERE invoice_date BETWEEN ? AND ? AND status = 'Active'", array($from_date, $to_date))->row_array();
            $fm_p_karcha += floatval($pipr['amt'] ?? 0);
        }
        $fm_scr_rec = 0.0;
        if ($this->db->table_exists('erp_scrap_recoveries')) {
            $srr = $this->db->query("SELECT COALESCE(SUM(total_amount),0) AS amt FROM erp_scrap_recoveries WHERE company_id = ? AND sale_date BETWEEN ? AND ?", array($fm_cid, $from_date, $to_date))->row_array();
            $fm_scr_rec = floatval($srr['amt'] ?? 0);
        }
        $fm_apv_po = $this->db->table_exists('po_entry') ? intval($this->db->query("SELECT COUNT(*) AS c FROM po_entry WHERE stage IN (1,2) AND COALESCE(status,'')!='Delete'")->row_array()['c'] ?? 0) : 0;
        $fm_apv_adv = $this->db->table_exists('emp_advance') ? intval($this->db->query("SELECT COUNT(*) AS c FROM emp_advance WHERE COALESCE(status,'') IN ('','Pending')")->row_array()['c'] ?? 0) : 0;
        $fm_apv_lv = $this->db->table_exists('emp_leave') ? intval($this->db->query("SELECT COUNT(*) AS c FROM emp_leave WHERE COALESCE(status,'') IN ('','Pending')")->row_array()['c'] ?? 0) : 0;
        $fm_apv_tot = $fm_apv_po + $fm_apv_adv + $fm_apv_lv;
    ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:10px; margin-bottom:14px;">
        <a href="javascript:void(0)" onclick="showPage('Insights/cashflow_daily')" class="fmd-kpi green" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">💰 Aaj Kamai / Karcha</div>
            <div class="kv" style="font-size:15px;">
                <span style="color:var(--erp-green);">+₹<?php echo number_format($fm_kamai, 0); ?></span>
                <span style="color:var(--erp-text-muted);font-weight:400;"> / </span>
                <span style="color:var(--erp-red);">-₹<?php echo number_format($fm_karcha, 0); ?></span>
            </div>
            <div class="ks">Period: +₹<?php echo number_format($fm_p_kamai, 0); ?> / -₹<?php echo number_format($fm_p_karcha, 0); ?> &rarr;</div>
        </a>
        <a href="javascript:void(0)" onclick="showPage('Insights/approvals')" class="fmd-kpi <?php echo $fm_apv_tot > 0 ? 'red' : 'green'; ?>" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">✅ Pending Approvals</div>
            <div class="kv" style="font-size:17px; color:<?php echo $fm_apv_tot > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo $fm_apv_tot; ?> Pending</div>
            <div class="ks">PO: <?php echo $fm_apv_po; ?> &bull; Adv: <?php echo $fm_apv_adv; ?> &bull; Leave: <?php echo $fm_apv_lv; ?> &rarr;</div>
        </a>
        <a href="javascript:void(0)" onclick="showPage('Insights/scrap_pareto')" class="fmd-kpi amber" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">♻️ Scrap Recovery</div>
            <div class="kv" style="font-size:16px; color:var(--erp-green);">₹<?php echo number_format($fm_scr_rec, 0); ?></div>
            <div class="ks">Pareto Chart &amp; Sale Log &rarr;</div>
        </a>
        <a href="javascript:void(0)" onclick="showPage('Insights/operator_incentive')" class="fmd-kpi cyan" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">👷 Operator Incentive</div>
            <div class="kv" style="font-size:15px; color:var(--erp-cyan);">Skill Matrix</div>
            <div class="ks">Output, Scrap &amp; QC Bonus &rarr;</div>
        </a>
        <a href="javascript:void(0)" onclick="showPage('Insights/wire_price_trend')" class="fmd-kpi" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">📈 Wire Price &amp; TDS</div>
            <div class="kv" style="font-size:15px; color:var(--erp-accent-text);">Landed Cost</div>
            <div class="ks">Rate Trends &amp; Spike Alerts &rarr;</div>
        </a>
        <a href="javascript:void(0)" onclick="showPage('Plantops/oee')" class="fmd-kpi purple" style="text-decoration:none; padding:10px 13px;">
            <div class="kl">⚙️ Machine OEE</div>
            <div class="kv" style="font-size:15px; color:var(--erp-purple);">9 Strander/Closer</div>
            <div class="ks">Targets vs Actual &amp; Floor Hub &rarr;</div>
        </a>
    </div>

    <!-- HERO CHART: Daily Factory Pulse (Production vs Dispatch vs Gate Energy) -->
    <div class="fmd-card">
        <div class="fmd-sec">
            <span>🏭 <?php echo $days_span; ?>-Day Plant Pulse — Daily Wire Production (Kg) vs Dispatch (Kg) vs Gate Energy (kWh)</span>
            <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Green Bars = Production (Kg) &bull; Cyan Bars = Dispatch (Kg) &bull; Orange Line = Power (kWh)</span>
        </div>
        <div id="fmPulseChart" style="min-height:330px;"></div>
    </div>

    <!-- Row 2: 3 Visual Breakdown Charts -->
    <div class="row">
        <div class="col-lg-4 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>Inventory Pool (RM / WIP / FG)</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Stock Weight (Kg)</span>
                </div>
                <div id="fmStockDonut" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>Order Fulfillment Coverage</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Ready vs Planned vs Shortage</span>
                </div>
                <div id="fmOrderDonut" style="min-height:255px;"></div>
            </div>
        </div>
        <div class="col-lg-4 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>Finance &amp; Working Capital</span>
                    <span style="font-size:11px; color:var(--erp-text-muted); text-transform:none;">Cash / Receivables / Payables</span>
                </div>
                <div id="fmFinanceBar" style="min-height:255px;"></div>
            </div>
        </div>
    </div>

    <!-- Row 3: Actionable Executive Tables -->
    <div class="row">
        <div class="col-lg-6 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>Priority Customer Orders &amp; Active Plans</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Production/plan'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Open Plan Console &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="fmd-tbl">
                        <thead>
                            <tr><th>Plan / Customer</th><th>Product</th><th class="text-right">Target</th><th class="text-right">Done</th><th class="text-center">Progress</th></tr>
                        </thead>
                        <tbody>
                            <?php $ap_rows = array_slice($prod['active_plans'] ?? array(), 0, 8); if (!empty($ap_rows)): foreach ($ap_rows as $ap):
                                $tgt = max(0.01, floatval($ap['target_qty']));
                                $dn  = floatval($ap['produced_qty']);
                                $pct = min(100, round(($dn / $tgt) * 100));
                            ?>
                            <tr>
                                <td>
                                    <div style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($ap['plan_code']); ?></div>
                                    <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($ap['customer_name'] ?: 'Stock Plan'); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars(trim(($ap['spec_label'] ?? ($ap['size'] ?? '')) . (!empty($ap['grade_name']) ? ' (' . $ap['grade_name'] . ')' : ''))); ?></td>
                                <td class="text-right"><?php echo number_format($tgt, 0); ?> Kg</td>
                                <td class="text-right" style="font-weight:800; color:var(--erp-green);"><?php echo number_format($dn, 0); ?> Kg</td>
                                <td class="text-center"><span class="fmd-b <?php echo $pct >= 80 ? 'ok' : ($pct >= 30 ? 'info' : 'warn'); ?>"><?php echo $pct; ?>%</span></td>
                            </tr>
                            <?php endforeach; else: ?>
                            <tr><td colspan="5" class="text-center" style="padding:20px; color:var(--erp-text-muted);">No active production plans right now.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>Plant Attention Radar (Open Breakdowns &amp; Low Stock)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_breakdown'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">Open Maintenance &rarr;</a>
                </div>
                <div class="table-responsive" style="max-height:290px; overflow-y:auto;">
                    <table class="fmd-tbl">
                        <thead>
                            <tr><th>Alert Type</th><th>Machine / Item</th><th>Details</th><th class="text-center">Status</th></tr>
                        </thead>
                        <tbody>
                            <?php
                            $has_alert = false;
                            foreach (array_slice($mach['open_bds'] ?? array(), 0, 5) as $bd): $has_alert = true; ?>
                            <tr>
                                <td><span class="fmd-b bad">Breakdown</span></td>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($bd['mname'] ?: ('M/C #' . $bd['mc_no'])); ?></td>
                                <td style="font-size:11.5px;"><?php echo htmlspecialchars(mb_strimwidth((string)$bd['problem'], 0, 48, '...')); ?></td>
                                <td class="text-center"><span class="fmd-b warn"><?php echo htmlspecialchars($bd['active']); ?></span></td>
                            </tr>
                            <?php endforeach;
                            foreach (array_slice($po_store['low_stock_alerts'] ?? array(), 0, 5) as $ls): $has_alert = true; ?>
                            <tr>
                                <td><span class="fmd-b warn">Low Stock</span></td>
                                <td style="font-weight:800; color:var(--erp-text-strong);"><?php echo htmlspecialchars($ls['name']); ?></td>
                                <td style="font-size:11.5px;">Stock: <b><?php echo number_format(floatval($ls['store_qty']), 1); ?></b> / Reorder: <?php echo number_format(floatval($ls['reorder']), 1); ?></td>
                                <td class="text-center"><span class="fmd-b bad">Reorder</span></td>
                            </tr>
                            <?php endforeach;
                            if (!$has_alert): ?>
                            <tr><td colspan="4" class="text-center" style="padding:20px; color:var(--erp-green); font-weight:700;">All systems healthy — no open breakdowns or low stock alerts!</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
    <!-- ISO 9001:2015 Risks, Opportunities & Quality Objectives Charts -->
    <?php $iso_d = isset($iso) && is_array($iso) ? $iso : array('obj_on_track'=>0,'obj_achieved'=>0,'obj_at_risk'=>0,'risk_high'=>0,'risk_med'=>0,'risk_low'=>0,'top_risks'=>array()); ?>
    <div class="row">
        <div class="col-lg-5 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>ISO Quality Objectives Status (MC-QMS-F-14)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Iso/risk_objectives'); ?>" class="iso-link-btn" style="padding:3px 9px !important;font-size:10.5px !important;">Open Objectives</a>
                </div>
                <div id="fmIsoObjDonut" style="min-height:220px;"></div>
            </div>
        </div>
        <div class="col-lg-7 mb-3">
            <div class="fmd-card h-100 mb-0">
                <div class="fmd-sec">
                    <span>ISO Risks &amp; Opportunities (RPN Score • MC-QMS-F-13)</span>
                    <a href="<?php echo base_url('index.php/Welcome/home?Iso/risk_objectives'); ?>" class="iso-link-btn" style="padding:3px 9px !important;font-size:10.5px !important;">Manage Risks</a>
                </div>
                <div id="fmIsoRiskBar" style="min-height:220px;"></div>
            </div>
        </div>
    </div>
</div>

<script>
function quickFmDash(f, t) {
    $('#fmd_fdate').val(f); $('#fmd_tdate').val(t); reloadFmDash();
}
function reloadFmDash() {
    var f = $('#fmd_fdate').val(), t = $('#fmd_tdate').val();
    if (typeof showPage === 'function') {
        showPage('Welcome/factory_dashboard?from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t));
    } else {
        window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?Welcome/factory_dashboard&from_date=' + encodeURIComponent(f) + '&to_date=' + encodeURIComponent(t);
    }
}

(function initMasterCharts() {
    if (typeof ApexCharts === 'undefined') return;
    var isLight = (document.documentElement.getAttribute('data-theme') === 'light');
    var gridClr = isLight ? '#e2e8f0' : 'rgba(255,255,255,0.08)';
    var pulse   = <?php echo json_encode($daily_pulse); ?>;

    // 1. Hero Factory Pulse Combo Chart (shared left Y-axis scale for Production & Dispatch)
    var el1 = document.querySelector('#fmPulseChart');
    if (el1 && pulse && pulse.length) {
        var kgMax = Math.max(10, Math.max.apply(null, pulse.map(function(r){ return Math.max(parseFloat(r.prod_kg || 0), parseFloat(r.dispatch_kg || 0)); }))) * 1.15;
        kgMax = Math.ceil(kgMax / 10) * 10;
        new ApexCharts(el1, {
            chart: { type: 'line', height: 330, toolbar: { show: true }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [
                { name: 'Production (Kg)', type: 'column', data: pulse.map(function(r){ return parseFloat(r.prod_kg || 0); }) },
                { name: 'Dispatch (Kg)',   type: 'column', data: pulse.map(function(r){ return parseFloat(r.dispatch_kg || 0); }) },
                { name: 'Gate Energy (kWh)', type: 'line', data: pulse.map(function(r){ return parseFloat(r.energy_kwh || 0); }) }
            ],
            colors: ['#10b981', '#06b6d4', '#e37209'],
            stroke: { width: [0, 0, 3], curve: 'smooth' },
            plotOptions: { bar: { borderRadius: 4, columnWidth: '60%' } },
            markers: { size: [0, 0, 3.5] },
            dataLabels: { enabled: false },
            xaxis: { categories: pulse.map(function(r){ return r.label; }), labels: { rotate: -45, style: { fontSize: '10px' } } },
            yaxis: [
                { title: { text: 'Production / Dispatch (Kg)' }, min: 0, max: kgMax },
                { show: false, min: 0, max: kgMax },
                { opposite: true, title: { text: 'Energy (kWh)' }, min: 0 }
            ],
            tooltip: {
                shared: true, intersect: false,
                custom: function({ dataPointIndex }) {
                    var d = pulse[dataPointIndex];
                    if (!d) return '';
                    return '<div style="padding:8px 10px; font-size:11.5px; line-height:1.5;">' +
                           '<div style="font-weight:800; margin-bottom:4px;">' + d.date + '</div>' +
                           '<div>⚙ Production: <b style="color:#10b981;">' + d.prod_kg.toFixed(1) + ' Kg</b> (Scrap: ' + d.scrap_kg.toFixed(1) + ' Kg)</div>' +
                           '<div>🚚 Dispatch: <b style="color:#06b6d4;">' + d.dispatch_kg.toFixed(1) + ' Kg</b> (₹' + Math.round(d.dispatch_rs).toLocaleString('en-IN') + ')</div>' +
                           '<div>⚡ Gate Energy: <b style="color:#e37209;">' + d.energy_kwh.toFixed(1) + ' kWh</b></div>' +
                           '<div>🔧 Breakdowns: <b>' + d.bd_cnt + '</b></div></div>';
                }
            },
            grid: { borderColor: gridClr },
            legend: { position: 'top' }
        }).render();
    }

    // Helper for guaranteed-visible rich Donut hover tooltip (works in all ApexCharts versions & both themes)
    function makeDonutTooltip(unitSuffix) {
        return {
            enabled: true,
            fillSeriesColor: false,
            theme: isLight ? 'light' : 'dark',
            custom: function(opts) {
                var idx = opts.seriesIndex;
                var val = parseFloat((opts.series && opts.series[idx]) || 0);
                var tot = (opts.series || []).reduce(function(a, b){ return a + (parseFloat(b) || 0); }, 0);
                var pct = tot > 0 ? ((val / tot) * 100).toFixed(1) : '0.0';
                var lbl = (opts.w && opts.w.globals && opts.w.globals.labels && opts.w.globals.labels[idx]) ? opts.w.globals.labels[idx] : '';
                var clr = (opts.w && opts.w.globals && opts.w.globals.colors && opts.w.globals.colors[idx]) ? opts.w.globals.colors[idx] : '#e37209';
                var valStr = (unitSuffix === 'Kg') ? (val.toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg') : (Math.round(val).toLocaleString('en-IN') + (unitSuffix ? ' ' + unitSuffix : ''));
                return '<div style="padding:8px 11px; font-size:12px; line-height:1.45;">' +
                       '<div style="display:flex; align-items:center; gap:6px; font-weight:800; margin-bottom:2px;">' +
                       '<span style="width:9px; height:9px; border-radius:50%; background:' + clr + '; display:inline-block;"></span>' +
                       '<span>' + lbl + '</span></div>' +
                       '<div>Value: <b style="color:' + clr + ';">' + valStr + '</b> &bull; Share: <b>' + pct + '%</b></div>' +
                       '<div style="font-size:10.5px; opacity:0.75;">Total Pool: ' + (unitSuffix === 'Kg' ? tot.toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg' : Math.round(tot).toLocaleString('en-IN')) + '</div>' +
                       '</div>';
            }
        };
    }

    // 2. Inventory Pool Donut (RM / WIP / FG)
    var el2 = document.querySelector('#fmStockDonut');
    if (el2) {
        var sVals = [<?php echo round($rm_kg, 1); ?>, <?php echo round($wip_kg, 1); ?>, <?php echo round($fg_kg, 1); ?>];
        if (sVals[0] + sVals[1] + sVals[2] > 0) {
            new ApexCharts(el2, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: sVals,
                labels: ['RM Store (Kg)', 'WIP Floor (Kg)', 'FG Ready (Kg)'],
                colors: ['#e37209', '#f59e0b', '#10b981'],
                legend: { position: 'bottom' },
                dataLabels: { enabled: true },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '62%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '12px', fontWeight: 700 },
                                value: { show: true, fontSize: '15px', fontWeight: 800, formatter: function(v){ return parseFloat(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg'; } },
                                total: { show: true, label: 'Total Stock', formatter: function(w){ var t = w.globals.seriesTotals.reduce(function(a,b){ return a + b; }, 0); return t.toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg'; } }
                            }
                        }
                    }
                },
                tooltip: makeDonutTooltip('Kg')
            }).render();
        } else {
            el2.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No stock recorded yet.</div>';
        }
    }

    // 3. Order Fulfillment Coverage Donut
    var el3 = document.querySelector('#fmOrderDonut');
    if (el3) {
        var fSplit = <?php echo json_encode($disp['fulfillment_split'] ?? array('fg_ready'=>0,'in_plan'=>0,'net_shortage'=>0)); ?>;
        var oVals = [parseFloat(fSplit.fg_ready || 0), parseFloat(fSplit.in_plan || 0), parseFloat(fSplit.net_shortage || 0)];
        if (oVals[0] + oVals[1] + oVals[2] > 0) {
            new ApexCharts(el3, {
                chart: { type: 'donut', height: 255, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: oVals,
                labels: ['Covered by FG Ready', 'In Running Plan', 'Net Shortage (Unplanned)'],
                colors: ['#10b981', '#06b6d4', '#ef4444'],
                legend: { position: 'bottom' },
                dataLabels: { enabled: true },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '62%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '12px', fontWeight: 700 },
                                value: { show: true, fontSize: '15px', fontWeight: 800, formatter: function(v){ return parseFloat(v || 0).toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg'; } },
                                total: { show: true, label: 'Pending Orders', formatter: function(w){ var t = w.globals.seriesTotals.reduce(function(a,b){ return a + b; }, 0); return t.toLocaleString('en-IN', { maximumFractionDigits: 1 }) + ' Kg'; } }
                            }
                        }
                    }
                },
                tooltip: makeDonutTooltip('Kg')
            }).render();
        } else {
            el3.innerHTML = '<div style="text-align:center; padding:60px 10px; color:var(--erp-text-muted); font-size:12px;">No pending customer orders.</div>';
        }
    }

    // 4. Finance Snapshot Horizontal Bar
    var el4 = document.querySelector('#fmFinanceBar');
    if (el4) {
        new ApexCharts(el4, {
            chart: { type: 'bar', height: 255, toolbar: { show: false }, background: 'transparent' },
            theme: { mode: isLight ? 'light' : 'dark' },
            series: [{ name: 'Amount (₹)', data: [
                Math.round(<?php echo floatval($acc['net_cash'] ?? 0); ?>),
                Math.round(<?php echo floatval($acc['receivables'] ?? 0); ?>),
                Math.round(<?php echo floatval($acc['payables'] ?? 0); ?>),
                Math.round(<?php echo floatval($store_val); ?>)
            ] }],
            colors: ['#10b981', '#06b6d4', '#ef4444', '#f59e0b'],
            plotOptions: { bar: { horizontal: true, distributed: true, borderRadius: 5, barHeight: '58%' } },
            legend: { show: false },
            dataLabels: { enabled: false },
            xaxis: { categories: ['Net Cash', 'Receivables', 'Payables', 'Store Stock'] },
            tooltip: { y: { formatter: function(v){ return '₹' + Math.round(v).toLocaleString('en-IN'); } } },
            grid: { borderColor: gridClr }
        }).render();
    }

    // 5. ISO 9001 Quality Objectives Donut
    var elIsoObj = document.querySelector('#fmIsoObjDonut');
    if (elIsoObj) {
        var oOn = <?php echo intval($iso_d['obj_on_track'] ?? 0); ?>;
        var oAch = <?php echo intval($iso_d['obj_achieved'] ?? 0); ?>;
        var oRisk = <?php echo intval($iso_d['obj_at_risk'] ?? 0); ?>;
        if (oOn + oAch + oRisk > 0) {
            new ApexCharts(elIsoObj, {
                chart: { type: 'donut', height: 220, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [oOn, oAch, oRisk],
                labels: ['On Track', 'Achieved', 'At Risk'],
                colors: ['#0ea5e9', '#10b981', '#ef4444'],
                legend: { position: 'bottom' },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '62%',
                            labels: {
                                show: true,
                                name: { show: true, fontSize: '11.5px', fontWeight: 700 },
                                value: { show: true, fontSize: '14px', fontWeight: 800 },
                                total: { show: true, label: 'Objectives' }
                            }
                        }
                    }
                },
                tooltip: makeDonutTooltip('KPIs')
            }).render();
        } else {
            elIsoObj.innerHTML = '<div style="text-align:center; padding:55px 10px; color:var(--erp-text-muted); font-size:12px;">No ISO objectives logged yet.</div>';
        }
    }

    // 6. ISO 9001 Risks & Opportunities RPN Bar
    var elIsoRisk = document.querySelector('#fmIsoRiskBar');
    if (elIsoRisk) {
        var topRisks = <?php echo json_encode($iso_d['top_risks'] ?? array()); ?>;
        if (topRisks.length > 0) {
            new ApexCharts(elIsoRisk, {
                chart: { type: 'bar', height: 220, toolbar: { show: false }, background: 'transparent' },
                theme: { mode: isLight ? 'light' : 'dark' },
                series: [{ name: 'RPN Score (S×L)', data: topRisks.map(function(x){ return parseInt(x.rpn_score || 0, 10); }) }],
                colors: topRisks.map(function(x){ var sc = parseInt(x.rpn_score||0,10); return sc>=15?'#ef4444':(sc>=8?'#f59e0b':'#10b981'); }),
                plotOptions: { bar: { distributed: true, borderRadius: 5, columnWidth: '48%' } },
                legend: { show: false },
                xaxis: { categories: topRisks.map(function(x){ return (x.risk_no || '') + ' ' + (x.process_area || ''); }) },
                yaxis: { max: 25 },
                grid: { borderColor: gridClr }
            }).render();
        } else {
            elIsoRisk.innerHTML = '<div style="text-align:center; padding:55px 10px; color:var(--erp-text-muted); font-size:12px;">No active ISO risks added yet. Click <b>Manage Risks</b> to add.</div>';
        }
    }
})();
</script>
