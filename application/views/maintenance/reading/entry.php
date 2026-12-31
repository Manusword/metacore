<?php
$is_edit = !empty($edit_row['id']);
$r = $is_edit ? $edit_row : array();
$p = (!empty($prev_row) && is_array($prev_row)) ? $prev_row : array();

$id          = $r['id'] ?? '';
$rdate       = $r['reading_date'] ?? date('Y-m-d');
$rtime       = $r['reading_time'] ?? '08:00';
$meter_name  = $r['meter_name'] ?? 'Main Gate Meter (Grid)';
$prev_kwh    = $is_edit ? ($r['prev_kwh'] ?? '0') : ($p['curr_kwh'] ?? '0');
$curr_kwh    = $r['curr_kwh'] ?? '';
$mf          = $is_edit ? ($r['multiplying_factor'] ?? '1.00') : ($p['multiplying_factor'] ?? '1.00');
$prev_kvah   = $is_edit ? ($r['prev_kvah'] ?? '0') : ($p['curr_kvah'] ?? '0');
$curr_kvah   = $r['curr_kvah'] ?? '';
$pf          = $r['power_factor'] ?? '0.980';
$md_kva      = $r['max_demand_kva'] ?? '';
$dg_hours    = $r['dg_hours'] ?? '0';
$dg_units    = $r['dg_units_kwh'] ?? '0';
$dg_diesel   = $r['dg_diesel_ltr'] ?? '0';
$rate        = $is_edit ? ($r['rate_per_unit'] ?? '8.50') : ($p['rate_per_unit'] ?? '8.50');
$rec_by      = $r['recorded_by'] ?? '';
$remarks     = $r['remarks'] ?? '';
$day_prod_kg = floatval($day_prod_kg ?? 0);
?>

<style>
.eng-page { padding: 4px 2px 26px; color: var(--erp-text); }
.eng-hero {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 15px 20px; margin-bottom: 14px;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    box-shadow: var(--erp-shadow);
}
.eng-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
.eng-hero .sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 3px; }
.eng-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    padding: 7px 14px; border-radius: 8px; font-size: 12.5px; font-weight: 700;
    cursor: pointer; text-decoration: none !important;
    border: 1px solid var(--erp-border-strong);
    background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
}
.eng-btn:hover { border-color: #e37209; color: var(--erp-accent-text) !important; }
.eng-btn.primary { background: #e37209 !important; border-color: #e37209 !important; color: #ffffff !important; }
.eng-btn.success { background: #15803d !important; border-color: #166534 !important; color: #ffffff !important; }
.eng-btn.info    { background: #0284c7 !important; border-color: #0369a1 !important; color: #ffffff !important; }

.eng-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 14px; padding: 16px 18px; margin-bottom: 14px;
    box-shadow: var(--erp-shadow);
}
.eng-sec-title {
    font-size: 12.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.45px;
    color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px;
    border-bottom: 1px dashed var(--erp-border);
    display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
}
.eng-grid {
    display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
    gap: 12px 14px;
}
.eng-grid .fg.span-2 { grid-column: span 2; }
@media (max-width: 768px) { .eng-grid .fg.span-2 { grid-column: span 1; } }
.eng-grid label {
    display: block; font-size: 11px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.35px; color: var(--erp-text-label); margin-bottom: 4px;
}
.eng-grid .form-control {
    height: 36px; font-size: 13px; border-radius: 8px;
    background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important;
}
.eng-grid .form-control:focus {
    border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227, 114, 9, 0.18) !important;
}

.eng-live-strip {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr)); gap: 10px;
    background: var(--erp-surface-2); border: 1px solid var(--erp-border);
    border-radius: 11px; padding: 13px 15px; margin-top: 14px;
}
.eng-live-box .l { font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
.eng-live-box .v { font-size: 20px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
.eng-live-box .s { font-size: 10.5px; color: var(--erp-text-muted); margin-top: 2px; }

.eng-ref-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
.eng-ref-tbl th {
    background: var(--erp-thead-bg); color: var(--erp-text-strong); border: 1px solid var(--erp-border);
    padding: 7px 8px; font-size: 10.5px; text-transform: uppercase; font-weight: 800;
}
.eng-ref-tbl td { border: 1px solid var(--erp-border); padding: 6px 8px; vertical-align: middle; }
</style>

<div class="main-content eng-page">
    <div class="eng-hero">
        <div>
            <h3>
                <i class="i-Flash text-warning"></i>
                <?php echo $is_edit ? ('Edit Gate Energy Reading — ' . date('d-m-Y', strtotime($rdate))) : 'Daily Gate Energy Meter Reading Entry'; ?>
            </h3>
            <div class="sub">Record daily Main Gate electricity meter kWh, kVAh, Power Factor, Max Demand (kVA) &amp; DG backup — auto-calculates daily units, cost &amp; kWh/Kg.</div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="<?php echo base_url('index.php/Welcome/home?Welcome/energy_dashboard'); ?>" class="eng-btn info">📊 Energy Dashboard (30-Day Graph)</a>
            <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>" class="eng-btn">📋 Energy Report</a>
        </div>
    </div>

    <form id="energyReadingForm">
        <input type="hidden" name="id" id="eng_id" value="<?php echo htmlspecialchars($id); ?>">
        <input type="hidden" id="eng_day_prod_kg" value="<?php echo $day_prod_kg; ?>">

        <div class="eng-card">
            <div class="eng-sec-title">
                <span>1. Gate Meter Reading (kWh &amp; kVAh)</span>
                <span id="eng_prev_hint" style="font-size:11px; color:var(--erp-cyan); text-transform:none; font-weight:700;">
                    <?php if (!empty($p['reading_date'])): ?>
                        Last Reading: <?php echo date('d-m-Y', strtotime($p['reading_date'])); ?> &rarr; <?php echo number_format((float)$p['curr_kwh'], 2); ?> kWh
                    <?php endif; ?>
                </span>
            </div>

            <div class="eng-grid">
                <div class="fg">
                    <label>Reading Date *</label>
                    <input type="date" class="form-control" name="reading_date" id="eng_date" value="<?php echo htmlspecialchars($rdate); ?>" onchange="fetchPrevReading()" required>
                </div>
                <div class="fg">
                    <label>Reading Time</label>
                    <input type="time" class="form-control" name="reading_time" id="eng_time" value="<?php echo htmlspecialchars($rtime); ?>">
                </div>
                <div class="fg span-2">
                    <label>Meter Location / Name *</label>
                    <select class="form-control" name="meter_name" id="eng_meter" onchange="fetchPrevReading()">
                        <?php foreach (($meters ?? []) as $m): ?>
                            <option value="<?php echo htmlspecialchars($m); ?>" <?php echo ($meter_name === $m) ? 'selected' : ''; ?>><?php echo htmlspecialchars($m); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg">
                    <label>Opening Reading (Prev kWh)</label>
                    <input type="number" step="0.01" class="form-control" name="prev_kwh" id="eng_prev_kwh" value="<?php echo htmlspecialchars($prev_kwh); ?>" oninput="recalcEnergyLive()">
                </div>
                <div class="fg">
                    <label>Today's Gate Reading (Curr kWh) *</label>
                    <input type="number" step="0.01" class="form-control" name="curr_kwh" id="eng_curr_kwh" value="<?php echo htmlspecialchars($curr_kwh); ?>" placeholder="Enter gate meter kWh" style="border-color:#e37209 !important; font-weight:800;" oninput="recalcEnergyLive()" required>
                </div>
                <div class="fg">
                    <label>Multiplying Factor (MF)</label>
                    <input type="number" step="0.01" min="0.01" class="form-control" name="multiplying_factor" id="eng_mf" value="<?php echo htmlspecialchars($mf); ?>" oninput="recalcEnergyLive()">
                </div>
                <div class="fg">
                    <label>Tariff Rate (₹ / kWh)</label>
                    <input type="number" step="0.05" min="0" class="form-control" name="rate_per_unit" id="eng_rate" value="<?php echo htmlspecialchars($rate); ?>" oninput="recalcEnergyLive()">
                </div>

                <div class="fg">
                    <label>Opening kVAh (Optional)</label>
                    <input type="number" step="0.01" class="form-control" name="prev_kvah" id="eng_prev_kvah" value="<?php echo htmlspecialchars($prev_kvah); ?>" oninput="recalcEnergyLive()">
                </div>
                <div class="fg">
                    <label>Closing kVAh (Optional)</label>
                    <input type="number" step="0.01" class="form-control" name="curr_kvah" id="eng_curr_kvah" value="<?php echo htmlspecialchars($curr_kvah); ?>" placeholder="Auto-calcs PF" oninput="recalcEnergyLive()">
                </div>
                <div class="fg">
                    <label>Power Factor (PF)</label>
                    <input type="number" step="0.001" min="0.1" max="1" class="form-control" name="power_factor" id="eng_pf" value="<?php echo htmlspecialchars($pf); ?>">
                </div>
                <div class="fg">
                    <label>Peak Max Demand (kVA)</label>
                    <input type="number" step="0.1" min="0" class="form-control" name="max_demand_kva" id="eng_md" value="<?php echo htmlspecialchars($md_kva); ?>" placeholder="e.g. 92.5">
                </div>
            </div>
        </div>

        <div class="eng-card">
            <div class="eng-sec-title"><span>2. DG Backup (If Power Cut) &amp; Verification</span></div>
            <div class="eng-grid">
                <div class="fg">
                    <label>DG Run Hours</label>
                    <input type="number" step="0.25" min="0" class="form-control" name="dg_hours" id="eng_dg_hrs" value="<?php echo htmlspecialchars($dg_hours); ?>">
                </div>
                <div class="fg">
                    <label>DG Units Generated (kWh)</label>
                    <input type="number" step="0.1" min="0" class="form-control" name="dg_units_kwh" id="eng_dg_units" value="<?php echo htmlspecialchars($dg_units); ?>">
                </div>
                <div class="fg">
                    <label>DG Diesel Used (Ltrs)</label>
                    <input type="number" step="0.1" min="0" class="form-control" name="dg_diesel_ltr" id="eng_dg_diesel" value="<?php echo htmlspecialchars($dg_diesel); ?>">
                </div>
                <div class="fg">
                    <label>Recorded By (Guard / Maint.)</label>
                    <select class="form-control" name="recorded_by" id="eng_rec_by">
                        <option value="">-- Select Employee --</option>
                        <?php foreach (($employees ?? []) as $e): ?>
                            <option value="<?php echo htmlspecialchars($e['emp_code']); ?>" <?php echo ($rec_by === $e['emp_code']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($e['full_name'] . ' (' . $e['emp_code'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="fg span-2">
                    <label>Remarks / Grid Outage Note</label>
                    <input type="text" class="form-control" name="remarks" id="eng_remarks" value="<?php echo htmlspecialchars($remarks); ?>" placeholder="e.g. Normal 2-shift run, 30 min grid trip at 14:00...">
                </div>
            </div>

            <!-- Live Calculation Strip -->
            <div class="eng-live-strip">
                <div class="eng-live-box">
                    <div class="l">Net Daily Units (kWh)</div>
                    <div class="v" style="color:var(--erp-accent-text);" id="liveUnits">0.0 kWh</div>
                    <div class="s">(Curr &minus; Prev) &times; MF</div>
                </div>
                <div class="eng-live-box">
                    <div class="l">Est. Daily Power Cost</div>
                    <div class="v" style="color:var(--erp-green);" id="liveCost">₹0</div>
                    <div class="s">At Tariff Rate</div>
                </div>
                <div class="eng-live-box">
                    <div class="l">Day's Production Output</div>
                    <div class="v" style="color:var(--erp-cyan);" id="liveProd"><?php echo number_format($day_prod_kg, 1); ?> Kg</div>
                    <div class="s">From Production Entries</div>
                </div>
                <div class="eng-live-box">
                    <div class="l">Specific Energy (kWh / Kg)</div>
                    <div class="v" id="liveKwhKg">—</div>
                    <div class="s" id="liveCostKg">Power Cost / Kg: —</div>
                </div>
            </div>

            <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:10px; flex-wrap:wrap;">
                <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>" class="eng-btn">Cancel</a>
                <button type="button" class="eng-btn primary" id="btnEngSave" onclick="saveEnergyReading()">
                    💾 <?php echo $is_edit ? 'Update Gate Reading' : 'Save Gate Reading'; ?>
                </button>
            </div>
        </div>
    </form>

    <!-- Recent 7 Readings Reference -->
    <?php if (!empty($recent_readings)): ?>
    <div class="eng-card">
        <div class="eng-sec-title">
            <span>Recent 7 Gate Meter Readings (Quick Reference)</span>
            <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>" style="font-size:11px; color:var(--erp-cyan); text-decoration:none; text-transform:none;">View Full Report &rarr;</a>
        </div>
        <div class="table-responsive">
            <table class="eng-ref-tbl">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Meter</th>
                        <th class="text-right">Opening kWh</th>
                        <th class="text-right">Closing kWh</th>
                        <th class="text-right">Net Units (kWh)</th>
                        <th class="text-center">PF</th>
                        <th class="text-right">Peak MD (kVA)</th>
                        <th class="text-right">Est. Cost (₹)</th>
                        <th class="text-center">Edit</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_readings as $rr): ?>
                    <tr>
                        <td style="font-weight:700;"><?php echo date('d-m-Y', strtotime($rr['reading_date'])); ?></td>
                        <td><?php echo htmlspecialchars($rr['meter_name']); ?></td>
                        <td class="text-right"><?php echo number_format((float)$rr['prev_kwh'], 1); ?></td>
                        <td class="text-right" style="font-weight:700;"><?php echo number_format((float)$rr['curr_kwh'], 1); ?></td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo number_format((float)$rr['units_kwh'], 1); ?> kWh</td>
                        <td class="text-center" style="font-weight:700;"><?php echo number_format((float)$rr['power_factor'], 2); ?></td>
                        <td class="text-right"><?php echo number_format((float)$rr['max_demand_kva'], 1); ?></td>
                        <td class="text-right" style="color:var(--erp-green); font-weight:700;">₹<?php echo number_format((float)$rr['total_cost'], 0); ?></td>
                        <td class="text-center">
                            <a href="<?php echo base_url('index.php/Welcome/home?Maintenance/add_meter_reading/' . (int)$rr['id']); ?>" class="eng-btn primary" style="padding:2px 8px; font-size:11px;">✏ Edit</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- Monthly Final Electricity Bill vs Daily Meter Reading Reconciliation -->
    <div class="eng-card" style="margin-top:14px; border-top:4px solid #e37209;">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
            <div>
                <h5 style="margin:0; font-size:14px; font-weight:800; color:var(--erp-text-strong);">&#128196; Monthly Final Electricity Bill vs Daily Meter Reading</h5>
                <div style="font-size:11.5px; color:var(--erp-text-muted);">Final EB Bill ka monthly unit &amp; amount yaha enter karo — Daily Meter sum se difference auto-calculate hoga aur Power ₹/Kg <strong>COQ Dashboard</strong> me sync ho jayega.</div>
            </div>
        </div>
        <form id="monthlyEbBillForm" onsubmit="return saveMonthlyEbBill(event);" class="form-row mb-3">
            <div class="col-md-2 mb-2">
                <label style="font-size:11px;font-weight:700;">Bill Month *</label>
                <input type="month" name="log_month" id="eb_month" class="form-control form-control-sm" value="<?php echo htmlspecialchars($bill_month ?? date('Y-m')); ?>" required>
            </div>
            <div class="col-md-2 mb-2">
                <label style="font-size:11px;font-weight:700;">EB Bill No.</label>
                <input type="text" name="bill_no" id="eb_bill_no" class="form-control form-control-sm" placeholder="e.g. EB/26-27/104">
            </div>
            <div class="col-md-2 mb-2">
                <label style="font-size:11px;font-weight:700;">Final Bill Units (kWh) *</label>
                <input type="number" step="0.01" name="units_kwh" id="eb_units" class="form-control form-control-sm" placeholder="e.g. 4250" required>
            </div>
            <div class="col-md-2 mb-2">
                <label style="font-size:11px;font-weight:700;">Final Bill Amount (₹) *</label>
                <input type="number" step="0.01" name="total_bill" id="eb_amt" class="form-control form-control-sm" placeholder="e.g. 38250" required>
            </div>
            <div class="col-md-2 mb-2">
                <label style="font-size:11px;font-weight:700;">Remarks</label>
                <input type="text" name="notes" id="eb_notes" class="form-control form-control-sm" placeholder="Optional note">
            </div>
            <div class="col-md-2 mb-2 d-flex align-items-end">
                <button type="submit" id="btnEbSave" class="eng-btn primary" style="width:100%; justify-content:center; padding:6px 10px;">&#128190; Save EB Bill</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="eng-ref-tbl">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th class="text-center">Days Logged</th>
                        <th class="text-right">Daily Meter Total (kWh)</th>
                        <th>EB Bill No.</th>
                        <th class="text-right">Final Bill (kWh)</th>
                        <th class="text-right">Diff (Bill − Daily)</th>
                        <th class="text-right">Bill Amt (₹)</th>
                        <th class="text-right">Prod (Kg)</th>
                        <th class="text-right">Power ₹/Kg (COQ)</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($monthly_recon)): ?>
                    <tr><td colspan="9" class="text-center" style="padding:12px;color:var(--erp-text-muted);">No monthly readings or bills recorded yet.</td></tr>
                <?php else: foreach ($monthly_recon as $mr):
                    $has_b = !empty($mr['has_bill']);
                    $diff  = floatval($mr['diff_kwh']);
                    $diff_pct = ($mr['daily_kwh'] > 0 && $has_b) ? abs($diff / $mr['daily_kwh']) * 100 : 0;
                    $d_col = !$has_b ? 'var(--erp-text-muted)' : ($diff_pct <= 2 ? '#16a34a' : ($diff_pct <= 5 ? '#d97706' : '#dc2626'));
                ?>
                    <tr>
                        <td style="font-weight:800;"><?php echo date('M Y', strtotime($mr['month'] . '-01')); ?></td>
                        <td class="text-center"><?php echo intval($mr['day_cnt']); ?> d</td>
                        <td class="text-right" style="font-weight:700;"><?php echo number_format($mr['daily_kwh'], 1); ?> kWh</td>
                        <td><?php echo $mr['bill_no'] !== '' ? htmlspecialchars($mr['bill_no']) : '<span class="text-muted">—</span>'; ?></td>
                        <td class="text-right" style="font-weight:800;"><?php echo $has_b ? number_format($mr['bill_kwh'], 1) . ' kWh' : '<span class="text-muted">Pending</span>'; ?></td>
                        <td class="text-right" style="font-weight:800; color:<?php echo $d_col; ?>;">
                            <?php if ($has_b): ?>
                                <?php echo ($diff > 0 ? '+' : '') . number_format($diff, 1); ?> kWh
                                <?php if ($diff_pct > 2): ?><br><small>(<?php echo round($diff_pct, 1); ?>% diff)</small><?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?php echo $has_b ? '₹' . number_format($mr['bill_amt'], 0) : '—'; ?></td>
                        <td class="text-right"><?php echo number_format($mr['prod_kg'], 1); ?> Kg</td>
                        <td class="text-right" style="font-weight:800; color:var(--erp-accent-text);"><?php echo $mr['cost_kg'] > 0 ? '₹' . number_format($mr['cost_kg'], 2) . '/Kg' : '—'; ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function saveMonthlyEbBill(e) {
    e.preventDefault();
    $('#btnEbSave').prop('disabled', true).text('Saving...');
    $.post("<?php echo base_url('index.php/Maintenance/save_monthly_eb_bill'); ?>", $('#monthlyEbBillForm').serialize(), function(res) {
        $('#btnEbSave').prop('disabled', false).text('💾 Save EB Bill');
        if (res && res.success) {
            if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
            if (typeof fun_message === 'function') fun_message('success', 'Saved', res.message, 'toast-bottom-right');
            else alert(res.message);
            if (typeof showPage === 'function') showPage('Maintenance/add_meter_reading');
            else window.location.reload();
        } else {
            alert((res && res.message) || 'Failed to save EB bill.');
        }
    }, 'json');
    return false;
}
function fetchPrevReading() {
    var dt = $('#eng_date').val();
    var mt = $('#eng_meter').val();
    if (!dt) return;
    $.post("<?php echo base_url('index.php/Maintenance/get_prev_meter_reading'); ?>", {
        reading_date: dt,
        meter_name: mt
    }, function(res) {
        if (!res) return;
        $('#eng_day_prod_kg').val(res.prod_kg || 0);
        $('#liveProd').text((parseFloat(res.prod_kg) || 0).toFixed(1) + ' Kg');
        if (res.prev && !$('#eng_id').val()) {
            $('#eng_prev_kwh').val(res.prev.curr_kwh || 0);
            $('#eng_prev_kvah').val(res.prev.curr_kvah || 0);
            if (parseFloat(res.prev.multiplying_factor) > 0) $('#eng_mf').val(res.prev.multiplying_factor);
            if (parseFloat(res.prev.rate_per_unit) > 0) $('#eng_rate').val(res.prev.rate_per_unit);
            $('#eng_prev_hint').text('Auto-filled Opening from ' + res.prev.reading_date + ' (' + res.prev.curr_kwh + ' kWh)');
        }
        recalcEnergyLive();
    }, 'json');
}

function recalcEnergyLive() {
    var pk   = parseFloat($('#eng_prev_kwh').val()) || 0;
    var ck   = parseFloat($('#eng_curr_kwh').val()) || 0;
    var mf   = parseFloat($('#eng_mf').val()) || 1;
    var rate = parseFloat($('#eng_rate').val()) || 0;
    var units = (ck > pk && pk > 0) ? ((ck - pk) * mf) : (pk === 0 && ck > 0 ? ck : 0);

    var pva = parseFloat($('#eng_prev_kvah').val()) || 0;
    var cva = parseFloat($('#eng_curr_kvah').val()) || 0;
    if (cva > pva && pva > 0 && units > 0) {
        var uva = (cva - pva) * mf;
        if (uva > 0) {
            var pfCalc = Math.min(1, units / uva);
            $('#eng_pf').val(pfCalc.toFixed(3));
        }
    }

    var cost = units * rate;
    var prodKg = parseFloat($('#eng_day_prod_kg').val()) || 0;

    $('#liveUnits').text(units.toFixed(1) + ' kWh');
    $('#liveCost').text('₹' + Math.round(cost).toLocaleString('en-IN'));
    if (prodKg > 0 && units > 0) {
        $('#liveKwhKg').text((units / prodKg).toFixed(2) + ' kWh/Kg');
        $('#liveCostKg').text('Power Cost / Kg: ₹' + (cost / prodKg).toFixed(2));
    } else {
        $('#liveKwhKg').text('—');
        $('#liveCostKg').text(prodKg > 0 ? 'Enter Curr kWh' : 'No production logged on this date');
    }
}

function saveEnergyReading() {
    var ck = parseFloat($('#eng_curr_kwh').val()) || 0;
    if (ck <= 0) {
        if (typeof fun_message === 'function') fun_message('warning', 'Warning', 'Enter Today\'s Gate Meter Reading (kWh).', 'toast-bottom-right');
        else alert('Enter Today\'s Gate Meter Reading (kWh).');
        $('#eng_curr_kwh').focus();
        return;
    }
    $('#btnEngSave').prop('disabled', true).text('Saving...');
    $.post("<?php echo base_url('index.php/Maintenance/meter_reading_save'); ?>", $('#energyReadingForm').serialize(), function(res) {
        $('#btnEngSave').prop('disabled', false).text('💾 Save Gate Reading');
        if (res && res.success) {
            if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
            if (typeof fun_message === 'function') fun_message('success', 'Saved', res.message, 'toast-bottom-right');
            setTimeout(function() {
                window.location.href = "<?php echo base_url('index.php/Welcome/home?Maintenance/list_meter_reading'); ?>";
            }, 400);
        } else {
            var msg = (res && res.message) ? res.message : 'Could not save reading.';
            if (typeof fun_message === 'function') fun_message('error', 'Error', msg, 'toast-bottom-right');
            else alert(msg);
        }
    }, 'json').fail(function() {
        $('#btnEngSave').prop('disabled', false).text('💾 Save Gate Reading');
        alert('Network error while saving energy reading.');
    });
}
recalcEnergyLive();
</script>
