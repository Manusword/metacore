<?php
$rows = $rows ?? array();
$k    = $kpi ?? array();
$q    = $q ?? '';
?>
<style>
.ins-wrap { padding: 12px 14px 30px; color: var(--erp-text); }
.ins-hero {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 4px solid #e37209;
    border-radius: 12px; padding: 12px 16px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
}
.ins-hero h4 { margin: 0; font-size: 17px; font-weight: 800; color: var(--erp-text-strong); }
.ins-hero p  { margin: 2px 0 0; font-size: 11.5px; color: var(--erp-text-muted); }
.ins-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; margin-bottom: 14px; }
@media (max-width: 1100px) { .ins-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 650px)  { .ins-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
.ins-kpi {
    background: var(--erp-surface); border: 1px solid var(--erp-border); border-left: 3px solid #e37209;
    border-radius: 10px; padding: 10px 13px; box-shadow: var(--erp-shadow);
}
.ins-kpi.red   { border-left-color: #dc2626; }
.ins-kpi.amber { border-left-color: #f59e0b; }
.ins-kpi.cyan  { border-left-color: #06b6d4; }
.ins-kpi.green { border-left-color: #10b981; }
.ins-kpi .kl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
.ins-kpi .kv { font-size: 19px; font-weight: 800; color: var(--erp-text-strong); margin: 3px 0 1px; }
.ins-kpi .ks { font-size: 10.5px; color: var(--erp-text-muted); }

.ins-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border);
    border-radius: 12px; padding: 13px 15px; margin-bottom: 14px; box-shadow: var(--erp-shadow);
}
.ins-tbl { width: 100%; border-collapse: collapse; font-size: 11.8px; }
.ins-tbl th {
    background: var(--erp-thead-bg); color: var(--erp-text-strong); font-size: 10.5px;
    font-weight: 800; text-transform: uppercase; padding: 7px 8px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
}
.ins-tbl td { padding: 7px 8px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; }
.ins-b { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 10px; font-weight: 800; white-space: nowrap; }
.ins-b.ok       { background: var(--erp-green-soft); color: var(--erp-green); }
.ins-b.due_soon { background: var(--erp-amber-soft); color: var(--erp-amber); }
.ins-b.overdue  { background: var(--erp-red-soft);   color: var(--erp-red); }
.ins-b.var      { background: rgba(2,132,199,0.18); color: #38bdf8; }
.ins-b.attr     { background: rgba(139,92,246,0.20); color: #c4b5fd; }
html[data-theme="light"] .ins-b.var  { background: #e0f2fe; color: #0369a1; }
html[data-theme="light"] .ins-b.attr { background: #ede9fe; color: #6d28d9; }
.ins-tbl tr.ins-row-ovd td  { background: rgba(239,68,68,0.07); }
.ins-tbl tr.ins-row-ovd td:first-child { border-left: 3px solid #ef4444; }
.ins-tbl tr.ins-row-warn td { background: rgba(245,158,11,0.06); }
.ins-tbl tr.ins-row-warn td:first-child { border-left: 3px solid #f59e0b; }
html[data-theme="light"] .ins-tbl tr.ins-row-ovd td  { background: #fef2f2; }
html[data-theme="light"] .ins-tbl tr.ins-row-warn td { background: #fffbeb; }
</style>

<div class="main-content ins-wrap">
    <div class="ins-hero">
        <div>
            <h4>📏 Measuring Instruments, Calibration &amp; MSA Tracker</h4>
            <p>Unified Register (ISO MCI-QMS-F-09) — Variable &amp; Attribute MSA, auto-scheduled reminders, check logs &amp; full audit history</p>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:7px;">
            <input type="text" id="ins_search" class="form-control form-control-sm" style="width:200px;" placeholder="Search instrument / code..." value="<?php echo htmlspecialchars($q); ?>" onkeydown="if(event.key==='Enter') insReload();">
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="insReload()">Search</button>
            <a href="<?php echo base_url('index.php/Iso/print_doc/calibration'); ?>" target="_blank" class="btn btn-sm btn-outline-dark">🖨 Print ISO Register</a>
            <button type="button" class="btn btn-sm btn-primary" onclick="insOpenForm(null)">+ Add Instrument</button>
        </div>
    </div>

    <div class="ins-kpis">
        <div class="ins-kpi">
            <div class="kl">Total Instruments</div>
            <div class="kv"><?php echo ind_num($k['total'] ?? 0); ?></div>
            <div class="ks">Active lab &amp; floor gauges</div>
        </div>
        <div class="ins-kpi red">
            <div class="kl">MSA Due / Overdue</div>
            <div class="kv" style="color:<?php echo intval($k['msa_due'] ?? 0) > 0 ? 'var(--erp-red)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($k['msa_due'] ?? 0); ?></div>
            <div class="ks">Auto-reminder in Bell &amp; Telegram</div>
        </div>
        <div class="ins-kpi amber">
            <div class="kl">Calibration Due (7d)</div>
            <div class="kv" style="color:<?php echo intval($k['cal_due'] ?? 0) > 0 ? 'var(--erp-amber)' : 'var(--erp-green)'; ?>;"><?php echo ind_num($k['cal_due'] ?? 0); ?></div>
            <div class="ks">External / NABL calibration</div>
        </div>
        <div class="ins-kpi cyan">
            <div class="kl">Variable Instruments</div>
            <div class="kv"><?php echo ind_num($k['variable'] ?? 0); ?></div>
            <div class="ks">Gauge R&amp;R (Micrometer, UTM...)</div>
        </div>
        <div class="ins-kpi green">
            <div class="kl">Attribute Gauges</div>
            <div class="kv"><?php echo ind_num($k['attribute'] ?? 0); ?></div>
            <div class="ks">Kappa / Visual / Go-NoGo</div>
        </div>
    </div>

    <div class="ins-card">
        <div class="table-responsive">
            <table class="ins-tbl">
                <thead>
                    <tr>
                        <th>#</th><th>Code &amp; Instrument</th><th>Type</th><th>Dept / Serial</th>
                        <th>Calibration Due</th><th>MSA Cycle &amp; Next Due</th><th>Last MSA Result</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center" style="padding:28px; color:var(--erp-text-muted);">No instruments added yet. Click <b>"+ Add Instrument"</b> to add your Micrometers, Vernier, UTM, Weighing Scales &amp; Gauges.</td></tr>
                    <?php else: $sn = 1; $today_ymd = date('Y-m-d'); foreach ($rows as $r):
                        $rt = $r['reading_type'] ?: 'Variable';
                        $m_st = $r['msa_state'] ?? 'none';
                        $c_st = $r['cal_state'] ?? 'ok';
                        $cert_v = trim((string)($r['cert_no'] ?? ''));
                        $no_cert = ($cert_v === '' || strtoupper($cert_v) === 'PENDING-UPDATE');
                        $no_ser  = (trim((string)($r['serial_no'] ?? '')) === '');
                        $cal_days = (!empty($r['due_date']) && $r['due_date'] !== '0000-00-00')
                            ? (int)floor((strtotime($r['due_date']) - strtotime($today_ymd)) / 86400) : 999;
                        $is_ovd_row = ($c_st === 'overdue' || $m_st === 'overdue');
                        $is_warn_row = (!$is_ovd_row && ($c_st === 'due_soon' || $m_st === 'due_soon' || $no_cert || $no_ser));
                        $tr_cls = $is_ovd_row ? 'ins-row-ovd' : ($is_warn_row ? 'ins-row-warn' : '');
                    ?>
                        <tr class="<?php echo $tr_cls; ?>">
                            <td><?php echo $sn++; ?></td>
                            <td>
                                <code style="font-weight:800; color:#e37209;"><?php echo htmlspecialchars($r['instrument_code']); ?></code>
                                <div style="font-weight:700; color:var(--erp-text-strong);"><?php echo htmlspecialchars($r['instrument_name']); ?></div>
                                <?php if (!empty($r['range_accuracy'])): ?><small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars($r['range_accuracy']); ?></small><?php endif; ?>
                                <?php if ($no_cert || $no_ser): ?>
                                    <div style="margin-top:3px;">
                                        <?php if ($no_cert): ?><span class="ins-b due_soon">⚠ Cert Ref Missing</span><?php endif; ?>
                                        <?php if ($no_ser): ?><span class="ins-b due_soon">⚠ Serial Blank</span><?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><span class="ins-b <?php echo strcasecmp($rt, 'Attribute') === 0 ? 'attr' : 'var'; ?>"><?php echo htmlspecialchars($rt); ?></span></td>
                            <td>
                                <div><?php echo htmlspecialchars($r['department'] ?: 'QC Lab'); ?></div>
                                <?php if (!empty($r['make_model']) || !empty($r['serial_no'])): ?>
                                    <small style="color:var(--erp-text-muted);"><?php echo htmlspecialchars(trim(($r['make_model'] ?? '') . ' ' . ($r['serial_no'] ? '#' . $r['serial_no'] : ''))); ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <span class="ins-b <?php echo $c_st; ?>">
                                    <?php echo !empty($r['due_date']) ? date('d-m-Y', strtotime($r['due_date'])) : '-'; ?>
                                    <?php if ($c_st === 'overdue'): ?> (⚠ OVERDUE)<?php elseif ($c_st === 'due_soon'): ?> (⚠ <?php echo max(0, $cal_days); ?>d left)<?php endif; ?>
                                </span>
                                <div style="font-size:10px; color:var(--erp-text-muted);">
                                    Every <?php echo intval($r['frequency_months']); ?>m
                                    <?php if (!$no_cert): ?> &bull; <strong style="color:var(--erp-green);">Cert: <?php echo htmlspecialchars($cert_v); ?></strong><?php endif; ?>
                                </div>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php if (!empty($r['next_msa_due_date']) && $r['next_msa_due_date'] !== '0000-00-00'): ?>
                                    <span class="ins-b <?php echo $m_st; ?>"><?php echo date('d-m-Y', strtotime($r['next_msa_due_date'])); ?></span>
                                    <div style="font-size:10px; color:var(--erp-text-muted);">Every <?php echo intval($r['msa_freq_months']); ?>m</div>
                                <?php else: ?>
                                    <span style="color:var(--erp-text-muted);">Not set</span>
                                <?php endif; ?>
                            </td>
                            <td style="font-size:11px;">
                                <?php if (!empty($r['last_msa_result'])): ?>
                                    <strong><?php echo htmlspecialchars($r['last_msa_result']); ?></strong>
                                    <?php if (!empty($r['last_msa_date'])): ?><br><small style="color:var(--erp-text-muted);"><?php echo date('d-m-Y', strtotime($r['last_msa_date'])); ?></small><?php endif; ?>
                                <?php else: ?>
                                    <span style="color:var(--erp-text-muted);">No MSA logged</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="white-space:nowrap;">
                                <button type="button" class="btn btn-xs btn-success" onclick='insOpenLog(<?php echo json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>✓ Log MSA/Cal</button>
                                <button type="button" class="btn btn-xs btn-outline-info" onclick='insOpenHistory(<?php echo intval($r['id']); ?>, <?php echo json_encode($r['instrument_name']); ?>)'>History (<?php echo intval($r['history_cnt']); ?>)</button>
                                <button type="button" class="btn btn-xs btn-outline-warning" onclick='insOpenForm(<?php echo json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Edit</button>
                                <button type="button" class="btn btn-xs btn-outline-danger" onclick="insDelete(<?php echo intval($r['id']); ?>)">&times;</button>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Instrument Modal -->
<div class="modal fade" id="insFormModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised, var(--erp-surface)); color:var(--erp-text);">
      <form id="ins_form" onsubmit="return insSave(event);">
        <div class="modal-header">
          <h5 class="modal-title" id="ins_modal_title" style="font-weight:800;">+ Add Instrument</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="if_id" value="0">
          <div class="form-row">
            <div class="col-md-3 mb-2">
              <label style="font-size:11px;font-weight:700;">Instrument Code *</label>
              <input type="text" name="instrument_code" id="if_code" class="form-control form-control-sm" placeholder="e.g. MCI-MIC-01" required>
            </div>
            <div class="col-md-5 mb-2">
              <label style="font-size:11px;font-weight:700;">Instrument Name *</label>
              <input type="text" name="instrument_name" id="if_name" class="form-control form-control-sm" placeholder="e.g. Digital Micrometer 0-25mm" required>
            </div>
            <div class="col-md-2 mb-2">
              <label style="font-size:11px;font-weight:700;">Reading Type</label>
              <select name="reading_type" id="if_rtype" class="form-control form-control-sm">
                <option value="Variable">Variable (GRR)</option>
                <option value="Attribute">Attribute (Kappa)</option>
              </select>
            </div>
            <div class="col-md-2 mb-2">
              <label style="font-size:11px;font-weight:700;">Department</label>
              <input type="text" name="department" id="if_dept" class="form-control form-control-sm" value="QC Lab">
            </div>

            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Make / Model</label>
              <input type="text" name="make_model" id="if_make" class="form-control form-control-sm" placeholder="Mitutoyo / Insize">
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Serial No.</label>
              <input type="text" name="serial_no" id="if_serial" class="form-control form-control-sm">
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Range / Least Count</label>
              <input type="text" name="range_accuracy" id="if_range" class="form-control form-control-sm" placeholder="0-25mm / 0.001mm">
            </div>

            <div class="col-md-3 mb-2">
              <label style="font-size:11px;font-weight:700;">Last Cal Date</label>
              <input type="date" name="last_cal_date" id="if_lcal" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-2 mb-2">
              <label style="font-size:11px;font-weight:700;">Cal Freq (Months)</label>
              <input type="number" min="1" name="frequency_months" id="if_cfreq" class="form-control form-control-sm" value="12">
            </div>
            <div class="col-md-3 mb-2">
              <label style="font-size:11px;font-weight:700;">Next Cal Due Date</label>
              <input type="date" name="due_date" id="if_cdue" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 mb-2">
              <label style="font-size:11px;font-weight:700;">Cal Agency</label>
              <input type="text" name="cal_agency" id="if_agency" class="form-control form-control-sm" placeholder="NABL Lab">
            </div>
            <div class="col-md-2 mb-2">
              <label style="font-size:11px;font-weight:700;">Cert Ref No.</label>
              <input type="text" name="cert_no" id="if_cert" class="form-control form-control-sm" placeholder="NABL/2027/01">
            </div>

            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;color:#e37209;">MSA Frequency (Months — Auto Reminder)</label>
              <select name="msa_freq_months" id="if_mfreq" class="form-control form-control-sm">
                <option value="12">Every 12 Months (Yearly)</option>
                <option value="6">Every 6 Months (Half-Yearly)</option>
                <option value="3">Every 3 Months (Quarterly)</option>
                <option value="1">Every 1 Month</option>
                <option value="0">No MSA Reminder</option>
              </select>
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Last MSA Date</label>
              <input type="date" name="last_msa_date" id="if_lmsa" class="form-control form-control-sm">
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;color:#e37209;">Next MSA Due (Auto-calculated if blank)</label>
              <input type="date" name="next_msa_due_date" id="if_mdue" class="form-control form-control-sm">
            </div>

            <div class="col-md-12">
              <label style="font-size:11px;font-weight:700;">Remarks</label>
              <input type="text" name="remarks" id="if_rem" class="form-control form-control-sm">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-primary">💾 Save Instrument &amp; Set Reminder</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Log MSA / Calibration Check Modal -->
<div class="modal fade" id="insLogModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised, var(--erp-surface)); color:var(--erp-text);">
      <form id="ins_log_form" onsubmit="return insSaveLog(event);">
        <div class="modal-header">
          <h5 class="modal-title" id="il_title" style="font-weight:800;">✓ Log MSA / Calibration Check</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="instrument_id" id="il_inst_id" value="0">
          <div class="form-row">
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Check Type</label>
              <select name="test_type" id="il_type" class="form-control form-control-sm">
                <option value="MSA - Variable (Gauge R&R)">MSA - Variable (Gauge R&amp;R)</option>
                <option value="MSA - Attribute (Kappa)">MSA - Attribute (Kappa)</option>
                <option value="Calibration">External / Internal Calibration</option>
              </select>
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Test / Check Date *</label>
              <input type="date" name="test_date" id="il_date" class="form-control form-control-sm" value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">%GRR (Variable &lt;10%)</label>
              <input type="number" step="0.01" name="grr_pct" id="il_grr" class="form-control form-control-sm" placeholder="e.g. 6.4">
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Kappa (Attribute &gt;0.75)</label>
              <input type="number" step="0.001" name="kappa_val" id="il_kappa" class="form-control form-control-sm" placeholder="e.g. 0.88">
            </div>
            <div class="col-md-4 mb-2">
              <label style="font-size:11px;font-weight:700;">Result *</label>
              <select name="result_status" id="il_res" class="form-control form-control-sm">
                <option value="Pass">Pass</option>
                <option value="Conditional">Conditional (10–30%)</option>
                <option value="Fail">Fail (Action Required)</option>
              </select>
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Tested By</label>
              <input type="text" name="tested_by" id="il_by" class="form-control form-control-sm" placeholder="QC Inspector / Agency">
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Report / Cert No.</label>
              <input type="text" name="cert_report_no" id="il_cert" class="form-control form-control-sm">
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;color:#16a34a;">Next Due (Leave blank = auto-set!)</label>
              <input type="date" name="next_due_date" id="il_next" class="form-control form-control-sm">
            </div>
            <div class="col-md-6 mb-2">
              <label style="font-size:11px;font-weight:700;">Remarks</label>
              <input type="text" name="remarks" id="il_rem" class="form-control form-control-sm">
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-sm btn-success">💾 Save Check &amp; Auto-Set Next Reminder</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- History Modal -->
<div class="modal fade" id="insHistModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="background:var(--erp-surface-raised, var(--erp-surface)); color:var(--erp-text);">
      <div class="modal-header">
        <h5 class="modal-title" id="ih_title" style="font-weight:800;">MSA &amp; Calibration History</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="ih_body" style="max-height:60vh; overflow-y:auto;">Loading...</div>
      <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>

<script>
function insReload() {
    var q = $('#ins_search').val() || '';
    showPage('Maintenance/instruments?q=' + encodeURIComponent(q));
}
function insOpenForm(r) {
    $('#ins_form')[0].reset();
    if (r) {
        $('#ins_modal_title').text('✏ Edit Instrument — ' + r.instrument_code);
        $('#if_id').val(r.id);
        $('#if_code').val(r.instrument_code || '');
        $('#if_name').val(r.instrument_name || '');
        $('#if_rtype').val(r.reading_type || 'Variable');
        $('#if_dept').val(r.department || 'QC Lab');
        $('#if_make').val(r.make_model || '');
        $('#if_serial').val(r.serial_no || '');
        $('#if_range').val(r.range_accuracy || '');
        $('#if_lcal').val((r.last_cal_date && r.last_cal_date !== '0000-00-00') ? r.last_cal_date : '');
        $('#if_cfreq').val(r.frequency_months || 12);
        $('#if_cdue').val((r.due_date && r.due_date !== '0000-00-00') ? r.due_date : '');
        $('#if_agency').val(r.cal_agency || '');
        $('#if_cert').val((r.cert_no && r.cert_no !== 'PENDING-UPDATE') ? r.cert_no : '');
        $('#if_mfreq').val(typeof r.msa_freq_months !== 'undefined' ? r.msa_freq_months : 12);
        $('#if_lmsa').val((r.last_msa_date && r.last_msa_date !== '0000-00-00') ? r.last_msa_date : '');
        $('#if_mdue').val((r.next_msa_due_date && r.next_msa_due_date !== '0000-00-00') ? r.next_msa_due_date : '');
        $('#if_rem').val(r.remarks || '');
    } else {
        $('#ins_modal_title').text('+ Add Instrument');
        $('#if_id').val(0);
    }
    $('#insFormModal').modal('show');
}
function insSave(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Maintenance/instrument_save"); ?>', $('#ins_form').serialize(), function(res) {
        if (res && res.ok) { $('#insFormModal').modal('hide'); setTimeout(insReload, 250); }
        else alert((res && res.message) ? res.message : 'Save failed');
    }, 'json').fail(function(){ alert('Network error'); });
    return false;
}
function insOpenLog(r) {
    $('#ins_log_form')[0].reset();
    $('#il_inst_id').val(r.id);
    $('#il_title').text('✓ Log MSA / Calibration — ' + r.instrument_name);
    $('#il_type').val((r.reading_type === 'Attribute') ? 'MSA - Attribute (Kappa)' : 'MSA - Variable (Gauge R&R)');
    $('#insLogModal').modal('show');
}
function insSaveLog(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Maintenance/instrument_log_msa"); ?>', $('#ins_log_form').serialize(), function(res) {
        if (res && res.ok) {
            $('#insLogModal').modal('hide');
            alert('✅ ' + res.message);
            setTimeout(insReload, 250);
        } else alert((res && res.message) ? res.message : 'Failed');
    }, 'json').fail(function(){ alert('Network error'); });
    return false;
}
function insOpenHistory(id, name) {
    $('#ih_title').text('📜 MSA & Calibration History — ' + name);
    $('#ih_body').html('<div class="text-center py-4 text-muted">Loading history...</div>');
    $('#insHistModal').modal('show');
    $.getJSON('<?php echo base_url("index.php/Maintenance/instrument_history/"); ?>' + id, function(rows) {
        if (!rows || !rows.length) {
            $('#ih_body').html('<div class="text-center py-4 text-muted">No MSA or Calibration checks logged yet for this instrument.</div>');
            return;
        }
        var h = '<table class="table table-sm table-bordered mb-0" style="font-size:11.8px;"><thead style="background:var(--erp-surface-2);"><tr>'
              + '<th>Date</th><th>Test Type</th><th>%GRR / Kappa</th><th>Result</th><th>Next Due</th><th>Tested By / Report</th><th>Remarks</th></tr></thead><tbody>';
        for (var i = 0; i < rows.length; i++) {
            var x = rows[i];
            var metric = (x.grr_pct !== null && x.grr_pct !== '') ? ('%GRR: ' + x.grr_pct + '%') : ((x.kappa_val !== null && x.kappa_val !== '') ? ('Kappa: ' + x.kappa_val) : '-');
            var clr = (x.result_status === 'Pass') ? '#16a34a' : ((x.result_status === 'Fail') ? '#dc2626' : '#d97706');
            h += '<tr><td>' + $('<div>').text(x.test_date).html() + '</td>'
               + '<td><strong>' + $('<div>').text(x.test_type).html() + '</strong></td>'
               + '<td>' + $('<div>').text(metric).html() + '</td>'
               + '<td style="font-weight:800;color:' + clr + ';">' + $('<div>').text(x.result_status).html() + '</td>'
               + '<td>' + $('<div>').text(x.next_due_date || '-').html() + '</td>'
               + '<td>' + $('<div>').text((x.tested_by || '-') + (x.cert_report_no ? ' (' + x.cert_report_no + ')' : '')).html() + '</td>'
               + '<td>' + $('<div>').text(x.remarks || '-').html() + '</td></tr>';
        }
        h += '</tbody></table>';
        $('#ih_body').html(h);
    });
}
function insDelete(id) {
    if (!confirm('Remove this instrument?')) return;
    $.post('<?php echo base_url("index.php/Maintenance/instrument_delete"); ?>', { id: id }, function(res) {
        if (res && res.ok) insReload();
    }, 'json');
}
</script>
