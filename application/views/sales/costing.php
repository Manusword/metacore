<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-hdr { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:10px; margin-bottom:14px; }
.mc-hdr h3 { margin:0; font-size:20px; font-weight:800; color:var(--erp-text-strong); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-card h5 { margin:0 0 12px; font-size:15px; font-weight:700; color:var(--erp-text-strong); display:flex; align-items:center; gap:8px; }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 10px; font-size:13px; }
.mc-inp:focus { border-color:var(--erp-accent); outline:none; }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px 10px; border-bottom:1px solid var(--erp-border); text-align:left; font-weight:700; white-space:nowrap; }
.mc-tbl td { padding:8px 10px; border-bottom:1px solid var(--erp-border-soft); color:var(--erp-text); vertical-align:middle; }
.mc-tbl tr:hover td { background:var(--erp-row-hover); }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.mc-badge.cyan { background:var(--erp-cyan-soft); color:var(--erp-cyan); }
.mc-tabs { display:flex; gap:8px; margin-bottom:14px; flex-wrap:wrap; }
.mc-tab { padding:8px 16px; border-radius:8px; border:1px solid var(--erp-border); background:var(--erp-surface-2); color:var(--erp-text); font-weight:700; font-size:13px; cursor:pointer; }
.mc-tab.active { background:var(--erp-accent); color:#fff; border-color:var(--erp-accent); }
</style>

<div class="mc-mod">
    <div class="mc-hdr">
        <div>
            <h3>💰 Wire Rope & Strand Costing & Margin Analysis</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Live BOM RM Rate + Energy kWh/Kg + Scrap % + Order-Wise Profit/Loss</div>
        </div>
        <div style="display:flex; gap:8px;">
            <button type="button" class="btn btn-sm btn-primary" onclick="showPage('Sales/quotation_add')">+ New Quotation</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="showPage('Productdesign/list_all')">🌳 Product Designs</button>
        </div>
    </div>

    <?php $init_profit_tab = ((isset($_GET['tab']) && $_GET['tab'] === 'profit') || (isset($open_tab) && $open_tab === 'profit')); ?>
    <div class="mc-tabs">
        <button type="button" id="cst_btn_calc" class="mc-tab <?php echo !$init_profit_tab ? 'active' : ''; ?>" onclick="cstTab('calc', this)">🧮 Costing Sheet Calculator</button>
        <button type="button" id="cst_btn_saved" class="mc-tab" onclick="cstTab('saved', this)">📋 Saved Costing Sheets (<?php echo count($costings); ?>)</button>
        <button type="button" id="cst_btn_profit" class="mc-tab <?php echo $init_profit_tab ? 'active' : ''; ?>" onclick="cstTab('profit', this)">📈 Order-Wise Profit / Loss (<?php echo count($profitability); ?>)</button>
    </div>

    <!-- TAB 1: CALCULATOR -->
    <div id="cst_tab_calc" style="<?php echo $init_profit_tab ? 'display:none;' : ''; ?>">
        <form id="cst_form" onsubmit="return saveCosting(event)">
            <input type="hidden" name="id" id="cst_id" value="0">
            <div class="row">
                <div class="col-lg-8">
                    <div class="mc-card">
                        <h5>1. Product & BOM Selection</h5>
                        <div class="row">
                            <div class="col-md-3 mb-2">
                                <label class="mc-lbl">Costing No</label>
                                <input type="text" name="costing_no" id="cst_no" class="mc-inp" value="<?php echo htmlspecialchars($next_no); ?>">
                            </div>
                            <div class="col-md-3 mb-2">
                                <label class="mc-lbl">Date</label>
                                <input type="date" name="costing_date" class="mc-inp" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label class="mc-lbl">Finished Wire Rope / Strand (FG) *</label>
                                <select name="product_id" id="cst_product_id" class="mc-inp" onchange="loadLiveBomCost()" required>
                                    <option value="">-- Select FG Product --</option>
                                    <?php foreach ($fg_products as $p): ?>
                                        <option value="<?php echo $p['product_id']; ?>" data-name="<?php echo htmlspecialchars($p['name']); ?>" data-rate="<?php echo $p['sales_rate']; ?>">
                                            <?php echo htmlspecialchars($p['name']); ?> (Rate: ₹<?php echo number_format($p['sales_rate'], 2); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="product_name" id="cst_product_name" value="">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Linked Product Design (3-Stage BOM)</label>
                                <select name="design_id" id="cst_design_id" class="mc-inp" onchange="loadLiveBomCost()">
                                    <option value="0">-- Auto-Detect from FG --</option>
                                    <?php foreach ($designs as $d): ?>
                                        <option value="<?php echo $d['id']; ?>" data-grade="<?php echo htmlspecialchars($d['grade_name']); ?>" data-const="<?php echo htmlspecialchars($d['construction']); ?>">
                                            <?php echo htmlspecialchars($d['design_code'] . ' — ' . $d['design_name'] . ' (Stg ' . $d['stage_no'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Grade</label>
                                <select name="grade_name" id="cst_grade" class="mc-inp">
                                    <option value="">-- Select Grade --</option>
                                    <?php foreach ($grades as $g): ?>
                                        <option value="<?php echo htmlspecialchars($g['name']); ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Construction (e.g. 1x19, 3x9, 7x7)</label>
                                <input type="text" name="construction" id="cst_const" class="mc-inp" placeholder="e.g. 1x19 / 7x7">
                            </div>
                        </div>

                        <div id="cst_bom_box" style="display:none; margin-top:10px; padding:10px; background:var(--erp-surface-2); border:1px dashed var(--erp-border); border-radius:8px; font-size:12px;"></div>
                    </div>

                    <div class="mc-card">
                        <h5>2. Manufacturing Cost Breakdown (per Kg)</h5>
                        <div class="row">
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Weighted RM Wire Cost (₹/Kg)</label>
                                <input type="number" step="0.01" name="rm_cost_per_kg" id="cst_rm" class="mc-inp" value="118.00" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Process / Scrap Loss (%)</label>
                                <input type="number" step="0.1" name="scrap_loss_pct" id="cst_scrap_pct" class="mc-inp" value="3.0" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Scrap Cost Impact (₹/Kg)</label>
                                <input type="text" id="cst_scrap_rs" class="mc-inp" readonly style="background:var(--erp-input-ro);">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Power Consumed (kWh / Kg)</label>
                                <input type="number" step="0.001" name="power_kwh_per_kg" id="cst_kwh" class="mc-inp" value="0.350" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Electricity Rate (₹ / kWh)</label>
                                <input type="number" step="0.01" name="power_rate_kwh" id="cst_kwh_rate" class="mc-inp" value="9.00" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Power Cost (₹/Kg)</label>
                                <input type="text" id="cst_pwr_rs" class="mc-inp" readonly style="background:var(--erp-input-ro);">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Direct Labour (₹/Kg)</label>
                                <input type="number" step="0.01" name="labour_cost_per_kg" id="cst_labour" class="mc-inp" value="6.50" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Packing / Spool / Reel (₹/Kg)</label>
                                <input type="number" step="0.01" name="packing_reel_per_kg" id="cst_packing" class="mc-inp" value="3.50" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Factory Overhead & Maint. (₹/Kg)</label>
                                <input type="number" step="0.01" name="overhead_per_kg" id="cst_oh" class="mc-inp" value="4.50" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Target Profit Margin (%)</label>
                                <input type="number" step="0.1" name="margin_pct" id="cst_margin" class="mc-inp" value="15.0" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Actual / Quoted Sale Rate (₹/Kg)</label>
                                <input type="number" step="0.01" name="actual_sale_rate" id="cst_actual_rate" class="mc-inp" value="0.00" oninput="recalcCost()">
                            </div>
                            <div class="col-md-4 mb-2">
                                <label class="mc-lbl">Remarks</label>
                                <input type="text" name="remarks" class="mc-inp" placeholder="Optional costing notes">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="mc-card">
                        <h5>3. Live Cost & Margin Summary</h5>
                        <div class="mc-kpi mb-2">
                            <div class="k-lbl">Total Landed Mfg Cost</div>
                            <div class="k-val" id="out_mfg">₹0.00 / Kg</div>
                        </div>
                        <div class="mc-kpi mb-2">
                            <div class="k-lbl">Suggested Selling Rate</div>
                            <div class="k-val" style="color:var(--erp-accent-text);" id="out_sugg">₹0.00 / Kg</div>
                        </div>
                        <div class="mc-kpi mb-2">
                            <div class="k-lbl">Net Profit at Actual Rate</div>
                            <div class="k-val" id="out_profit">₹0.00 / Kg</div>
                            <div id="out_margin_badge" style="margin-top:4px; font-size:12px; font-weight:700;"></div>
                        </div>
                        <div style="font-size:12px; color:var(--erp-text-muted); margin:10px 0;">
                            Per 1 MT (1,000 Kg) Batch Profit: <b id="out_mt_profit" style="color:var(--erp-green);">₹0</b>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block" style="width:100%; font-weight:700;">💾 Save Costing Sheet</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- TAB 2: SAVED COSTING SHEETS -->
    <div id="cst_tab_saved" style="display:none;">
        <div class="mc-card">
            <h5>📋 Saved Product Costing Sheets</h5>
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead>
                        <tr>
                            <th>Costing No</th><th>Date</th><th>Product & Grade</th><th>RM ₹/Kg</th><th>Scrap ₹</th><th>Power ₹</th><th>Lab+Pkg+OH</th><th>Total Mfg ₹/Kg</th><th>Suggested ₹</th><th>Actual ₹</th><th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($costings)): ?>
                            <tr><td colspan="11" style="text-align:center; color:var(--erp-text-muted); padding:20px;">No costing sheets saved yet. Calculate and save your first Wire Rope / Strand costing sheet above!</td></tr>
                        <?php else: foreach ($costings as $c): ?>
                            <tr>
                                <td><b><?php echo htmlspecialchars($c['costing_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($c['costing_date']); ?></td>
                                <td><b><?php echo htmlspecialchars($c['product_name']); ?></b><br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($c['grade_name'] . ' ' . $c['construction']); ?></small></td>
                                <td>₹<?php echo number_format($c['rm_cost_per_kg'], 2); ?></td>
                                <td>₹<?php echo number_format($c['scrap_cost_per_kg'], 2); ?> <small>(<?php echo $c['scrap_loss_pct']; ?>%)</small></td>
                                <td>₹<?php echo number_format($c['power_cost_per_kg'], 2); ?></td>
                                <td>₹<?php echo number_format($c['labour_cost_per_kg'] + $c['packing_reel_per_kg'] + $c['overhead_per_kg'], 2); ?></td>
                                <td><b style="color:var(--erp-cyan);">₹<?php echo number_format($c['total_mfg_cost_per_kg'], 2); ?></b></td>
                                <td><b style="color:var(--erp-accent-text);">₹<?php echo number_format($c['suggested_sale_rate'], 2); ?></b></td>
                                <td>₹<?php echo number_format($c['actual_sale_rate'], 2); ?></td>
                                <td><button type="button" class="btn btn-xs btn-outline-danger" onclick="delCosting(<?php echo $c['id']; ?>)">Del</button></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB 3: ORDER-WISE PROFITABILITY & MARGIN GUARD -->
    <div id="cst_tab_profit" style="<?php echo $init_profit_tab ? '' : 'display:none;'; ?>">
        <?php
            $tot_rev = 0; $tot_cst = 0; $tot_prf = 0; $loss_cnt = 0; $low_cnt = 0;
            foreach ($profitability as $pr) {
                $tot_rev += $pr['revenue']; $tot_cst += $pr['total_cost']; $tot_prf += $pr['net_profit'];
                if (($pr['guard_status'] ?? '') === 'LOSS') $loss_cnt++;
                elseif (($pr['guard_status'] ?? '') === 'LOW') $low_cnt++;
            }
            $ov_m = ($tot_rev > 0) ? round(($tot_prf / $tot_rev) * 100, 1) : 0;
        ?>
        <?php if ($loss_cnt > 0 || $low_cnt > 0): ?>
        <div style="background:rgba(239,68,68,0.12); border:1px solid rgba(239,68,68,0.4); border-left:4px solid #dc2626; border-radius:9px; padding:10px 14px; margin-bottom:12px; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px;">
            <div style="font-size:12.5px; font-weight:700; color:var(--erp-red);">
                🛡️ Margin Guard Alert:
                <?php if ($loss_cnt > 0): ?><strong><?php echo $loss_cnt; ?> order(s) in LOSS (&lt;0%)</strong><?php endif; ?>
                <?php if ($loss_cnt > 0 && $low_cnt > 0): ?> &bull; <?php endif; ?>
                <?php if ($low_cnt > 0): ?><span style="color:var(--erp-amber);"><strong><?php echo $low_cnt; ?> order(s) Low Margin (&lt;10%)</strong></span><?php endif; ?>
                — Review Sale Rate vs Live BOM RM + Scrap Cost!
            </div>
        </div>
        <?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Dispatched Revenue</div><div class="k-val">₹<?php echo ind_num($tot_rev, 0); ?></div></div></div>
            <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Actual / Live BOM Cost</div><div class="k-val">₹<?php echo ind_num($tot_cst, 0); ?></div></div></div>
            <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Net Profit</div><div class="k-val" style="color:<?php echo $tot_prf >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;">₹<?php echo ind_num($tot_prf, 0); ?></div></div></div>
            <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Avg Margin %</div><div class="k-val" style="color:var(--erp-accent-text);"><?php echo $ov_m; ?>%</div></div></div>
        </div>
        <div class="mc-card">
            <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px; margin-bottom:10px;">
                <h5 style="margin:0;">📈 Dispatch / Order-Wise Actual Profit Check (Margin Guard)</h5>
                <div style="display:flex; gap:5px; flex-wrap:wrap;">
                    <button type="button" class="btn btn-xs btn-primary mg-flt" onclick="mgFilter('ALL', this)">All (<?php echo count($profitability); ?>)</button>
                    <button type="button" class="btn btn-xs btn-outline-danger mg-flt" onclick="mgFilter('LOSS', this)">🔴 Loss (<?php echo $loss_cnt; ?>)</button>
                    <button type="button" class="btn btn-xs btn-outline-warning mg-flt" onclick="mgFilter('LOW', this)">🟠 Low &lt;10% (<?php echo $low_cnt; ?>)</button>
                    <button type="button" class="btn btn-xs btn-outline-success mg-flt" onclick="mgFilter('HEALTHY', this)">🟢 Healthy</button>
                </div>
            </div>
            <div style="overflow-x:auto;">
                <table class="mc-tbl">
                    <thead>
                        <tr><th>Date</th><th>Bill No</th><th>Customer</th><th>Product</th><th>Qty (Kg)</th><th>Sale ₹/Kg</th><th>Cost ₹/Kg</th><th>Profit ₹/Kg</th><th>Revenue</th><th>Net Profit</th><th>Margin Guard</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($profitability)): ?>
                            <tr><td colspan="11" style="text-align:center; color:var(--erp-text-muted); padding:20px;">No dispatch invoices found yet.</td></tr>
                        <?php else: foreach ($profitability as $r):
                            $gs = $r['guard_status'] ?? ($r['margin_pct'] >= 10 ? 'HEALTHY' : ($r['margin_pct'] >= 0 ? 'LOW' : 'LOSS'));
                            $cls = $gs === 'HEALTHY' ? 'green' : ($gs === 'LOW' ? 'amber' : 'red');
                            $glbl = $gs === 'HEALTHY' ? '🟢 ' . $r['margin_pct'] . '%' : ($gs === 'LOW' ? '🟠 LOW ' . $r['margin_pct'] . '%' : '🔴 LOSS ' . $r['margin_pct'] . '%');
                            $ppk = floatval($r['profit_per_kg'] ?? ($r['sale_rate'] - $r['mfg_cost_kg']));
                        ?>
                            <tr class="mg-row" data-gs="<?php echo $gs; ?>" style="<?php echo $gs === 'LOSS' ? 'background:rgba(239,68,68,0.08);' : ''; ?>">
                                <td><?php echo htmlspecialchars($r['entry_date']); ?></td>
                                <td><b><?php echo htmlspecialchars($r['dispatch_no']); ?></b></td>
                                <td><?php echo htmlspecialchars($r['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($r['product_name']); ?></td>
                                <td><?php echo ind_num($r['qty_kg'], 2); ?></td>
                                <td>₹<?php echo ind_num($r['sale_rate'], 2); ?></td>
                                <td>₹<?php echo ind_num($r['mfg_cost_kg'], 2); ?> <br><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['cost_source']); ?></small></td>
                                <td style="font-weight:800; color:<?php echo $ppk >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;">₹<?php echo ind_num($ppk, 2); ?></td>
                                <td>₹<?php echo ind_num($r['revenue'], 0); ?></td>
                                <td style="font-weight:700; color:<?php echo $r['net_profit'] >= 0 ? 'var(--erp-green)' : 'var(--erp-red)'; ?>;">₹<?php echo ind_num($r['net_profit'], 0); ?></td>
                                <td><span class="mc-badge <?php echo $cls; ?>"><?php echo $glbl; ?></span></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function mgFilter(gs, btn) {
    $('.mg-flt').removeClass('btn-primary').addClass('btn-outline-secondary');
    $(btn).removeClass('btn-outline-secondary').addClass('btn-primary');
    if (gs === 'ALL') { $('.mg-row').show(); return; }
    $('.mg-row').hide().filter('[data-gs="' + gs + '"]').show();
}
function cstTab(id, btn) {
    $('#cst_tab_calc,#cst_tab_saved,#cst_tab_profit').hide();
    $('#cst_tab_' + id).show();
    $('.mc-tab').removeClass('active');
    $(btn).addClass('active');
}
function loadLiveBomCost() {
    var sel = $('#cst_product_id option:selected');
    $('#cst_product_name').val(sel.data('name') || '');
    var pid = $('#cst_product_id').val() || 0;
    var did = $('#cst_design_id').val() || 0;
    if (!pid && !did) return;
    $.getJSON('<?php echo base_url("index.php/Sales/get_bom_cost_ajax"); ?>', { product_id: pid, design_id: did }, function(res) {
        if (!res || res.status !== 'success') return;
        var d = res.data;
        if (d.rm_cost_per_kg > 0) $('#cst_rm').val(d.rm_cost_per_kg.toFixed(2));
        if (d.scrap_loss_pct > 0) $('#cst_scrap_pct').val(parseFloat(d.scrap_loss_pct).toFixed(1));
        var kwhKg = parseFloat(d.power_kwh_per_kg || d.avg_kwh_per_kg || 0);
        var pwrRt = parseFloat(d.power_rate_kwh || d.avg_power_rate || 0);
        if (kwhKg > 0) $('#cst_kwh').val(kwhKg.toFixed(3));
        if (pwrRt > 0) $('#cst_kwh_rate').val(pwrRt.toFixed(2));
        if (d.sale_rate > 0) $('#cst_actual_rate').val(d.sale_rate.toFixed(2));
        if (d.design) {
            if (d.design.grade_name) $('#cst_grade').val(d.design.grade_name);
            if (d.design.construction) $('#cst_const').val(d.design.construction);
        }
        if (d.bom_lines && d.bom_lines.length) {
            var html = '<b>🌳 Live 3-Stage BOM Exploded RM Wires:</b><ul style="margin:6px 0 0 18px; padding:0;">';
            d.bom_lines.forEach(function(b) {
                html += '<li>' + b.rm_name + ' — ' + b.wire_count + ' wires (' + b.wt_gm + ' g/m) @ <b>₹' + b.rm_rate_kg + '/Kg</b></li>';
            });
            html += '</ul>';
            $('#cst_bom_box').html(html).show();
        } else {
            $('#cst_bom_box').hide();
        }
        recalcCost();
    });
}
function recalcCost() {
    var rm = parseFloat($('#cst_rm').val()) || 0;
    var sp = parseFloat($('#cst_scrap_pct').val()) || 0;
    var sc = rm * (sp / 100);
    var kwh = parseFloat($('#cst_kwh').val()) || 0;
    var kr = parseFloat($('#cst_kwh_rate').val()) || 0;
    var pwr = kwh * kr;
    var lab = parseFloat($('#cst_labour').val()) || 0;
    var pkg = parseFloat($('#cst_packing').val()) || 0;
    var oh  = parseFloat($('#cst_oh').val()) || 0;
    var mfg = rm + sc + pwr + lab + pkg + oh;
    var mp  = parseFloat($('#cst_margin').val()) || 0;
    var sugg = mfg * (1 + mp / 100);
    var act = parseFloat($('#cst_actual_rate').val()) || 0;
    if (act <= 0) act = sugg;
    var prf = act - mfg;
    var actPct = act > 0 ? ((prf / act) * 100) : 0;

    $('#cst_scrap_rs').val('₹' + sc.toFixed(2));
    $('#cst_pwr_rs').val('₹' + pwr.toFixed(2));
    $('#out_mfg').text('₹' + mfg.toFixed(2) + ' / Kg');
    $('#out_sugg').text('₹' + sugg.toFixed(2) + ' / Kg');
    $('#out_profit').text('₹' + prf.toFixed(2) + ' / Kg').css('color', prf >= 0 ? 'var(--erp-green)' : 'var(--erp-red)');
    $('#out_margin_badge').text('Actual Margin: ' + actPct.toFixed(1) + '%').css('color', actPct >= 10 ? 'var(--erp-green)' : (actPct >= 0 ? 'var(--erp-amber)' : 'var(--erp-red)'));
    $('#out_mt_profit').text('₹' + Math.round(prf * 1000).toLocaleString('en-IN'));
}
function saveCosting(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Sales/costing_save"); ?>', $('#cst_form').serialize(), function(res) {
        if (res && res.status === 'success') {
            if (typeof fun_message === 'function') fun_message('success', 'Saved', 'Costing ' + res.costing_no + ' saved!', 'toast-bottom-right');
            showPage('Sales/costing');
        } else {
            alert(res ? res.message : 'Save failed');
        }
    }, 'json');
    return false;
}
function delCosting(id) {
    if (!confirm('Delete this costing sheet?')) return;
    $.post('<?php echo base_url("index.php/Sales/costing_delete"); ?>', { id: id }, function() { showPage('Sales/costing'); }, 'json');
}
recalcCost();
if (window.location.href.indexOf('tab=profit') !== -1) {
    cstTab('profit', document.getElementById('cst_btn_profit'));
}
</script>
