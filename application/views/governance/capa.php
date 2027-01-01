<?php defined('BASEPATH') OR exit('No direct script access allowed');
$open_c = 0; $crit_c = 0; $closed_c = 0;
foreach ($capas as $c) { if ($c['status'] === 'Closed') $closed_c++; else { $open_c++; if ($c['severity'] === 'Critical') $crit_c++; } }
?>
<style>
.mc-mod { padding: 14px; color: var(--erp-text); }
.mc-card { background:var(--erp-surface-card); border:1px solid var(--erp-border); border-radius:10px; padding:16px; margin-bottom:14px; box-shadow:var(--erp-shadow); }
.mc-lbl { font-size:12px; font-weight:600; color:var(--erp-text-label); margin-bottom:4px; display:block; }
.mc-inp { width:100%; background:var(--erp-input-bg); color:var(--erp-text-strong); border:1px solid var(--erp-border); border-radius:6px; padding:7px 9px; font-size:13px; }
.mc-kpi { background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; text-align:center; }
.mc-kpi .k-lbl { font-size:11px; color:var(--erp-text-muted); text-transform:uppercase; font-weight:700; }
.mc-kpi .k-val { font-size:20px; font-weight:800; color:var(--erp-text-strong); margin-top:4px; }
.mc-tbl { width:100%; border-collapse:collapse; font-size:12.5px; }
.mc-tbl th { background:var(--erp-thead-bg); color:var(--erp-text-strong); padding:8px; border-bottom:1px solid var(--erp-border); text-align:left; }
.mc-tbl td { padding:8px; border-bottom:1px solid var(--erp-border-soft); vertical-align:middle; }
.mc-badge { display:inline-block; padding:2px 8px; border-radius:999px; font-size:11px; font-weight:700; }
.mc-badge.green { background:var(--erp-green-soft); color:var(--erp-green); }
.mc-badge.amber { background:var(--erp-amber-soft); color:var(--erp-amber); }
.mc-badge.red { background:var(--erp-red-soft); color:var(--erp-red); }
.capa-act-grid {
    display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:3px; min-width:152px; max-width:168px;
}
.capa-act-btn {
    display:inline-flex; align-items:center; justify-content:center; gap:3px;
    padding:3px 6px; border-radius:5px; font-size:10.5px; font-weight:700; line-height:1.25;
    border:1px solid var(--erp-border-strong); background:var(--erp-surface-2);
    color:var(--erp-text-strong) !important; text-decoration:none !important; cursor:pointer;
    white-space:nowrap; transition:all 0.14s ease;
}
.capa-act-btn:hover { filter:brightness(1.08); transform:translateY(-0.5px); }
.capa-act-btn.edit { border-color:rgba(100,116,139,0.55); background:rgba(100,116,139,0.12); }
.capa-act-btn.pdf  { border-color:rgba(14,165,233,0.5); background:rgba(14,165,233,0.12); color:#0284c7 !important; }
.capa-act-btn.why  { border-color:rgba(245,158,11,0.55); background:rgba(245,158,11,0.14); color:#b45309 !important; }
.capa-act-btn.fish { border-color:rgba(99,102,241,0.5); background:rgba(99,102,241,0.12); color:#4f46e5 !important; }
.capa-act-btn.trc  { border-color:rgba(6,182,212,0.5); background:rgba(6,182,212,0.12); color:#0891b2 !important; }
.capa-act-btn.cls  { border-color:rgba(22,163,74,0.55); background:rgba(22,163,74,0.14); color:#15803d !important; }
html[data-theme="dark"] .capa-act-btn.pdf  { color:#38bdf8 !important; }
html[data-theme="dark"] .capa-act-btn.why  { color:#fbbf24 !important; }
html[data-theme="dark"] .capa-act-btn.fish { color:#818cf8 !important; }
html[data-theme="dark"] .capa-act-btn.trc  { color:#22d3ee !important; }
html[data-theme="dark"] .capa-act-btn.cls  { color:#4ade80 !important; }
.capa-txt-cell { min-width:190px; max-width:290px; font-size:12px; line-height:1.4; vertical-align:top !important; }
.capa-txt-sub { font-size:11px; color:var(--erp-text-muted); margin-top:3px; line-height:1.35; }

/* Wide, Modern Dual-Theme Modals for 8D CAPA & 6M Fishbone */
#capaAddModal .modal-dialog { max-width: 1360px !important; width: 96vw !important; margin: 1.25rem auto !important; }
#fishboneModal .modal-dialog { max-width: 1440px !important; width: 96vw !important; margin: 1rem auto !important; }
.capa-m-sec {
    background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 10px;
    padding: 12px 14px; margin-bottom: 12px;
}
.capa-m-sec-hd {
    font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.45px;
    color: var(--erp-accent-text, #e37209); margin-bottom: 10px; padding-bottom: 6px;
    border-bottom: 1px solid var(--erp-border); display: flex; align-items: center; justify-content: space-between;
}
.capa-d-card {
    background: var(--erp-surface); border: 1px solid var(--erp-border-strong); border-radius: 8px;
    padding: 9px 11px; height: 100%;
}
.capa-d-card label {
    display: flex; align-items: center; gap: 6px; font-size: 11.5px; font-weight: 800;
    color: var(--erp-text-strong); margin-bottom: 5px;
}
.capa-d-pill {
    display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 10px; font-weight: 900;
    background: rgba(227,114,9,0.16); color: #e37209; border: 1px solid rgba(227,114,9,0.38);
}
.fb-m-card {
    background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-top: 3px solid #64748b;
    border-radius: 8px; padding: 8px 10px; height: 100%;
}
.fb-m-card label { font-size: 11.5px; font-weight: 800; margin-bottom: 4px; display: block; }
.fb-m-card textarea, #fishboneModal .form-control {
    background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
    border: 1px solid var(--erp-border-strong) !important; border-radius: 6px !important; font-size: 12.5px !important;
}
.mc-inp:focus, #fishboneModal .form-control:focus {
    border-color: #e37209 !important; box-shadow: 0 0 0 2px rgba(227,114,9,0.2) !important; outline: none;
}
</style>

<div class="mc-mod">
    <div style="display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; margin-bottom:12px;">
        <div>
            <h3 style="margin:0 0 3px; font-size:20px; font-weight:800; color:var(--erp-text-strong);">🎯 Customer Complaint &amp; ISO 8D / CAPA Tracker</h3>
            <div style="font-size:12px; color:var(--erp-text-muted);">Log OEM Customer Quality Complaints → Containment → 6M Fishbone &amp; 5-Why Root Cause → CAPA → Print 8D Report</div>
        </div>
        <button type="button" class="btn btn-sm btn-primary" style="font-weight:700; padding:6px 14px;" onclick="openNewCapaModal()">+ New Complaint / 8D CAPA</button>
    </div>

    <div class="row mb-3">
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Total Complaints</div><div class="k-val"><?php echo count($capas); ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Open CAPAs</div><div class="k-val" style="color:var(--erp-amber);"><?php echo $open_c; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Critical Open</div><div class="k-val" style="color:var(--erp-red);"><?php echo $crit_c; ?></div></div></div>
        <div class="col-md-3 mb-2"><div class="mc-kpi"><div class="k-lbl">Closed CAPAs</div><div class="k-val" style="color:var(--erp-green);"><?php echo $closed_c; ?></div></div></div>
    </div>

    <!-- Modal Popup: Register Customer Complaint / 8D CAPA -->
    <div class="modal fade" id="capaAddModal" tabindex="-1" role="dialog" aria-hidden="true">
      <div class="modal-dialog modal-dialog-scrollable" role="document" style="max-width:1360px; width:96vw; margin:1.25rem auto;">
        <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px; box-shadow:0 24px 60px rgba(0,0,0,0.45);">
          <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:12px 18px;">
            <div>
              <h5 class="modal-title" style="margin:0; font-size:16px; font-weight:800; color:var(--erp-text-strong);">+ Register Customer Complaint / 8D CAPA</h5>
              <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">ISO 9001:2015 Clause 10.2 • Link Customer, Spool &amp; Invoice for Instant Production/QC Traceability</div>
            </div>
            <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text); font-size:24px;">&times;</button>
          </div>
          <form id="capa_form" onsubmit="return saveCapa(event)">
            <input type="hidden" name="id" id="capa_edit_id" value="0">
            <input type="hidden" name="capa_no" id="capa_edit_no" value="">
            <div class="modal-body" style="padding:14px 18px; max-height:76vh; overflow-y:auto;">

              <!-- Section 1: Customer, Material & Spool Traceability -->
              <div class="capa-m-sec">
                <div class="capa-m-sec-hd">
                  <span>1. Customer, Material &amp; Spool Traceability (D1)</span>
                  <button type="button" class="btn btn-xs btn-info" style="font-weight:700; padding:3px 10px;" onclick="openCapaTrace(0, $('#capa_spool').val(), $('#capa_inv').val(), $('select[name=product_name]').val(), $('#capa_grade').val())">🔍 Trace Production &amp; Neighboring Bobbins</button>
                </div>
                <div class="row">
                  <div class="col-lg-3 col-md-4 mb-2">
                      <label class="mc-lbl">Customer *</label>
                      <select name="customer_id" class="mc-inp" onchange="$('#capa_cname').val($(this).find('option:selected').text())">
                          <option value="0">-- Select Customer --</option>
                          <?php foreach ($customers as $cu): ?><option value="<?php echo $cu['id']; ?>"><?php echo htmlspecialchars($cu['name']); ?></option><?php endforeach; ?>
                      </select>
                      <input type="hidden" name="customer_name" id="capa_cname" value="">
                  </div>
                  <div class="col-lg-3 col-md-4 mb-2">
                      <label class="mc-lbl">Product (Wire Rope / Strand)</label>
                      <select name="product_name" class="mc-inp"><option value="">-- Select --</option><?php foreach ($products as $p): ?><option><?php echo htmlspecialchars($p['name']); ?></option><?php endforeach; ?></select>
                  </div>
                  <div class="col-lg-1 col-md-2 mb-2"><label class="mc-lbl">Grade</label><select name="grade_name" id="capa_grade" class="mc-inp"><option value="">--</option><?php foreach ($grades as $g): ?><option><?php echo htmlspecialchars($g['name']); ?></option><?php endforeach; ?></select></div>
                  <div class="col-lg-2 col-md-3 mb-2"><label class="mc-lbl">Dispatch Invoice No</label><input type="text" name="invoice_no" id="capa_inv" class="mc-inp" placeholder="e.g. INV-0001"></div>
                  <div class="col-lg-2 col-md-3 mb-2">
                      <label class="mc-lbl">Bobbin / Spool No (Trace)</label>
                      <input type="text" name="spool_batch_no" id="capa_spool" list="capa_spool_dl" class="mc-inp" placeholder="e.g. SP-01">
                      <datalist id="capa_spool_dl">
                          <?php if (!empty($spools)): foreach ($spools as $sp): ?>
                              <option value="<?php echo htmlspecialchars($sp['coil_no'] ?: $sp['id']); ?>"><?php echo htmlspecialchars('Spool #' . $sp['id'] . ' • ' . $sp['qc_batch_no'] . ' • ' . $sp['product_name'] . ' (' . $sp['grade_name'] . ') • ' . $sp['qc_decision'] . ($sp['dispatch_no'] ? (' • Inv#' . $sp['dispatch_no']) : '')); ?></option>
                          <?php endforeach; endif; ?>
                      </datalist>
                  </div>
                  <div class="col-lg-1 col-md-2 mb-2"><label class="mc-lbl">Qty (Kg)</label><input type="number" step="0.1" name="affected_qty_kg" class="mc-inp" value="0"></div>
                </div>
              </div>

              <!-- Section 2: Defect Classification, Severity & Ownership -->
              <div class="capa-m-sec">
                <div class="capa-m-sec-hd"><span>2. Defect Classification, Owner &amp; Closure Schedule</span></div>
                <div class="row">
                  <div class="col-lg-3 col-md-4 mb-2">
                      <label class="mc-lbl">Defect Category</label>
                      <select name="defect_category" class="mc-inp"><option>Tensile / Breaking Load</option><option>Diameter Oversize/Undersize</option><option>Loose Strands / Lay Length</option><option>Rust / Surface / Zinc</option><option>Excess Joints / Length Short</option><option>Packing / Reel Damage</option></select>
                  </div>
                  <div class="col-lg-2 col-md-4 mb-2">
                      <label class="mc-lbl">Severity</label>
                      <select name="severity" class="mc-inp"><option>Major</option><option>Critical</option><option>Minor</option></select>
                  </div>
                  <div class="col-lg-3 col-md-4 mb-2"><label class="mc-lbl">CAPA Owner</label><input type="text" name="owner_name" class="mc-inp" value="QC Head"></div>
                  <div class="col-lg-2 col-md-6 mb-2"><label class="mc-lbl">Target Close Date</label><input type="date" name="target_close_date" class="mc-inp" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>"></div>
                  <div class="col-lg-2 col-md-6 mb-2"><label class="mc-lbl">Status</label><select name="status" class="mc-inp"><option>Open</option><option>In Progress</option><option>Closed</option></select></div>
                </div>
              </div>

              <!-- Section 3: ISO 8D Investigation & Action Plan (D2 -> D6) -->
              <div class="capa-m-sec" style="margin-bottom:0;">
                <div class="capa-m-sec-hd"><span>3. ISO 8D Investigation, Root Cause &amp; Action Plan (D2 – D6)</span></div>
                <div class="row">
                  <div class="col-md-6 mb-2">
                    <div class="capa-d-card">
                      <label><span class="capa-d-pill">D2</span> Problem Description</label>
                      <textarea name="d2_problem_desc" class="mc-inp" rows="3" placeholder="Describe exact customer complaint, observed defect &amp; affected lot..."></textarea>
                    </div>
                  </div>
                  <div class="col-md-6 mb-2">
                    <div class="capa-d-card">
                      <label><span class="capa-d-pill">D3</span> Immediate Containment Action</label>
                      <textarea name="d3_containment" class="mc-inp" rows="3" placeholder="Quarantine affected batch, sort FG stock, replace spools immediately..."></textarea>
                    </div>
                  </div>
                  <div class="col-md-4 mb-2">
                    <div class="capa-d-card" style="border-top:3px solid #dc2626;">
                      <label><span class="capa-d-pill" style="background:rgba(220,38,38,0.14);color:#dc2626;border-color:rgba(220,38,38,0.35);">D4</span> Root Cause (5-Why / 6M)</label>
                      <textarea name="d4_root_cause" class="mc-inp" rows="3" placeholder="Verified root cause from 5-Why / 6M Fishbone..."></textarea>
                    </div>
                  </div>
                  <div class="col-md-4 mb-2">
                    <div class="capa-d-card" style="border-top:3px solid #0284c7;">
                      <label><span class="capa-d-pill" style="background:rgba(2,132,199,0.14);color:#0284c7;border-color:rgba(2,132,199,0.35);">D5</span> Permanent Corrective Action</label>
                      <textarea name="d5_corrective_action" class="mc-inp" rows="3" placeholder="Permanent fix on machine, closing die, tension, or RM spec..."></textarea>
                    </div>
                  </div>
                  <div class="col-md-4 mb-2">
                    <div class="capa-d-card" style="border-top:3px solid #16a34a;">
                      <label><span class="capa-d-pill" style="background:rgba(22,163,74,0.14);color:#16a34a;border-color:rgba(22,163,74,0.35);">D6</span> Preventive Action (System Update)</label>
                      <textarea name="d6_preventive_action" class="mc-inp" rows="3" placeholder="Update SOP, QC Checksheet, Control Plan, or Operator Training..."></textarea>
                    </div>
                  </div>
                </div>
              </div>

            </div>
            <div class="modal-footer" style="padding:10px 18px; border-top:1px solid var(--erp-border); background:var(--erp-surface-2);">
              <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
              <button type="submit" class="btn btn-sm btn-primary" style="font-weight:700; padding:6px 18px;">💾 Save 8D CAPA Report</button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="mc-card">
        <div style="overflow-x:auto;">
            <table class="mc-tbl">
                <thead>
                    <tr>
                        <th style="white-space:nowrap;">CAPA No &amp; Date</th>
                        <th>Customer &amp; Product</th>
                        <th>Defect &amp; Severity</th>
                        <th>Root Cause (D4)</th>
                        <th>Corrective Action (D5)</th>
                        <th style="white-space:nowrap;">Target / Owner</th>
                        <th>Status</th>
                        <th style="width:162px; text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($capas)): ?>
                        <tr><td colspan="8" style="text-align:center; padding:18px; color:var(--erp-text-muted);">Zero customer complaints recorded. Log any OEM quality issue above for ISO 8D traceability.</td></tr>
                    <?php else: foreach ($capas as $c):
                        $scls = $c['severity'] === 'Critical' ? 'red' : ($c['severity'] === 'Major' ? 'amber' : 'green');
                        $is_open = ($c['status'] !== 'Closed');
                        $d2_txt = trim((string)($c['d2_problem_desc'] ?? ''));
                        $d3_txt = trim((string)($c['d3_containment'] ?? ''));
                        $d4_txt = trim((string)($c['d4_root_cause'] ?? ''));
                        $d5_txt = trim((string)($c['d5_corrective_action'] ?? ''));
                        $d6_txt = trim((string)($c['d6_preventive_action'] ?? ''));
                        $miss_d3 = ($is_open && $d3_txt === '');
                        $miss_d4 = ($is_open && $d4_txt === '');
                        $miss_d5 = ($is_open && $d5_txt === '');
                        $is_over = ($is_open && !empty($c['target_close_date']) && $c['target_close_date'] < date('Y-m-d'));
                        $prob_lbl = $d2_txt ?: trim((string)($c['defect_category'] ?? ''));
                    ?>
                        <tr<?php if ($miss_d4 || $miss_d5 || $is_over) echo ' style="border-left:3px solid #d97706;"'; ?>>
                            <td style="white-space:nowrap;">
                                <b><?php echo htmlspecialchars($c['capa_no']); ?></b>
                                <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($c['complaint_date']); ?></div>
                            </td>
                            <td>
                                <b><?php echo htmlspecialchars($c['customer_name']); ?></b>
                                <div style="font-size:11.5px; color:var(--erp-text-muted);">
                                    <?php echo htmlspecialchars(trim($c['product_name'] . ' ' . $c['grade_name'])); ?>
                                    <?php if (!empty($c['spool_batch_no'])): ?>
                                        &bull; <b style="color:var(--erp-cyan);">Spool: <?php echo htmlspecialchars($c['spool_batch_no']); ?></b>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="font-weight:600;"><?php echo htmlspecialchars($c['defect_category']); ?></div>
                                <span class="mc-badge <?php echo $scls; ?>"><?php echo htmlspecialchars($c['severity']); ?></span>
                            </td>
                            <td class="capa-txt-cell">
                                <?php if ($d4_txt !== ''): ?>
                                    <div style="color:var(--erp-text-strong); font-weight:600;"><?php echo htmlspecialchars($d4_txt); ?></div>
                                <?php elseif ($miss_d4): ?>
                                    <span class="mc-badge red">&#9888; D4 Root Cause Missing</span>
                                <?php else: ?>
                                    <span style="color:var(--erp-text-muted);">—</span>
                                <?php endif; ?>
                                <?php if ($d2_txt !== ''): ?>
                                    <div class="capa-txt-sub"><b>D2 Problem:</b> <?php echo htmlspecialchars($d2_txt); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="capa-txt-cell">
                                <?php if ($d5_txt !== ''): ?>
                                    <div style="color:var(--erp-text-strong); font-weight:600;"><?php echo htmlspecialchars($d5_txt); ?></div>
                                <?php elseif ($miss_d5): ?>
                                    <span class="mc-badge amber">&#9888; D5 Action Missing</span>
                                <?php else: ?>
                                    <span style="color:var(--erp-text-muted);">—</span>
                                <?php endif; ?>
                                <?php if ($d3_txt !== ''): ?>
                                    <div class="capa-txt-sub"><b>D3 Contain:</b> <?php echo htmlspecialchars($d3_txt); ?></div>
                                <?php elseif ($miss_d3): ?>
                                    <div style="margin-top:4px;"><span class="mc-badge amber">&#9888; D3 Containment Pending</span></div>
                                <?php endif; ?>
                                <?php if ($d6_txt !== ''): ?>
                                    <div class="capa-txt-sub"><b>D6 Prevent:</b> <?php echo htmlspecialchars($d6_txt); ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="white-space:nowrap;">
                                <?php echo htmlspecialchars($c['target_close_date']); ?>
                                <?php if ($is_over): ?><div><span class="mc-badge red">&#9888; Overdue</span></div><?php endif; ?>
                                <div style="font-size:11px; color:var(--erp-text-muted);"><?php echo htmlspecialchars($c['owner_name']); ?></div>
                            </td>
                            <td><span class="mc-badge <?php echo $c['status'] === 'Closed' ? 'green' : 'amber'; ?>"><?php echo htmlspecialchars($c['status']); ?></span></td>
                            <td>
                                <div class="capa-act-grid">
                                    <button type="button" class="capa-act-btn edit" onclick='openEditCapaModal(<?php echo htmlspecialchars(json_encode($c), ENT_QUOTES); ?>)' title="Edit 8D CAPA">✏ Edit</button>
                                    <a class="capa-act-btn pdf" target="_blank" href="<?php echo base_url('index.php/Governance/capa_print/' . $c['id']); ?>" title="Print ISO 8D PDF Report">🖨 8D PDF</a>
                                    <button type="button" class="capa-act-btn why" onclick='openWhyWhyModal("capa", <?php echo intval($c["id"]); ?>, <?php echo json_encode($prob_lbl); ?>, <?php echo json_encode($c["product_name"] ?? ""); ?>)' title="Open 5-Why Root Cause Analysis">🔍 5-Why</button>
                                    <button type="button" class="capa-act-btn fish" onclick='openFishboneModal(<?php echo intval($c["id"]); ?>, <?php echo json_encode($prob_lbl); ?>, <?php echo json_encode($c["product_name"] ?? ""); ?>)' title="Open 6M Fishbone Diagram">🐟 Fishbone</button>
                                    <button type="button" class="capa-act-btn trc" <?php if ($c['status'] === 'Closed') echo 'style="grid-column:1 / -1;"'; ?> onclick="openCapaTrace(<?php echo intval($c['id']); ?>, '', '', '', '')" title="Trace Production, QC &amp; Neighboring Bobbins">🔗 Trace</button>
                                    <?php if ($c['status'] !== 'Closed'): ?>
                                        <button type="button" class="capa-act-btn cls" onclick="closeCapa(<?php echo $c['id']; ?>)" title="Mark CAPA Closed">✓ Close</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Deep Production, QC & Neighboring Bobbins Traceability Popup -->
<div id="capa_trace_modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.68); z-index:9999; align-items:center; justify-content:center; padding:14px;">
    <div style="background:var(--erp-surface-card); color:var(--erp-text); border:1px solid var(--erp-border); border-radius:12px; width:96%; max-width:1050px; max-height:90vh; overflow-y:auto; padding:18px; box-shadow:0 24px 60px rgba(0,0,0,0.5);">
        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--erp-border); padding-bottom:10px; margin-bottom:12px;">
            <div>
                <h5 style="margin:0; font-weight:800; color:var(--erp-text-strong);">🔍 Production, QC &amp; Neighboring Bobbins Traceability</h5>
                <div id="ct_reason" style="font-size:12px; color:var(--erp-cyan); margin-top:2px;"></div>
            </div>
            <button type="button" onclick="$('#capa_trace_modal').hide();" style="background:none; border:none; font-size:24px; color:var(--erp-text-muted); cursor:pointer;">&times;</button>
        </div>
        <div id="ct_body">Loading traceability...</div>
    </div>
</div>

<script>
function openNewCapaModal() {
    if ($('#capaAddModal').parent()[0] !== document.body) {
        $('body > #capaAddModal').remove();
        $('#capaAddModal').appendTo('body');
    }
    $('#capa_form')[0].reset();
    $('#capa_edit_id').val('0');
    $('#capa_edit_no').val('');
    $('#capa_cname').val('');
    $('#capaAddModal .modal-title').text('+ Register Customer Complaint / 8D CAPA');
    $('#capaAddModal').modal('show');
}
function openEditCapaModal(c) {
    if ($('#capaAddModal').parent()[0] !== document.body) {
        $('body > #capaAddModal').remove();
        $('#capaAddModal').appendTo('body');
    }
    $('#capa_form')[0].reset();
    $('#capa_edit_id').val(c.id || 0);
    $('#capa_edit_no').val(c.capa_no || '');
    $('#capa_form [name=customer_id]').val(c.customer_id || 0);
    $('#capa_cname').val(c.customer_name || '');
    $('#capa_form [name=product_name]').val(c.product_name || '');
    $('#capa_grade').val(c.grade_name || '');
    $('#capa_inv').val(c.invoice_no || '');
    $('#capa_spool').val(c.spool_batch_no || '');
    $('#capa_form [name=affected_qty_kg]').val(c.affected_qty_kg || 0);
    $('#capa_form [name=severity]').val(c.severity || 'Major');
    $('#capa_form [name=defect_category]').val(c.defect_category || 'Tensile / Breaking Load');
    $('#capa_form [name=owner_name]').val(c.owner_name || 'QC Head');
    $('#capa_form [name=target_close_date]').val(c.target_close_date || '');
    $('#capa_form [name=status]').val(c.status || 'Open');
    $('#capa_form [name=d2_problem_desc]').val(c.d2_problem_desc || '');
    $('#capa_form [name=d3_containment]').val(c.d3_containment || '');
    $('#capa_form [name=d4_root_cause]').val(c.d4_root_cause || '');
    $('#capa_form [name=d5_corrective_action]').val(c.d5_corrective_action || '');
    $('#capa_form [name=d6_preventive_action]').val(c.d6_preventive_action || '');
    $('#capaAddModal .modal-title').text('✏ Edit 8D CAPA — ' + (c.capa_no || ('#' + c.id)));
    $('#capaAddModal').modal('show');
}
function saveCapa(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Governance/capa_save"); ?>', $('#capa_form').serialize(), function(r) {
        if (r && r.status === 'success') { $('#capaAddModal').modal('hide'); $('.modal-backdrop').remove(); showPage('Governance/capa'); }
        else alert(r ? r.message : 'Failed');
    }, 'json');
    return false;
}
function closeCapa(id) {
    var rc = prompt('Final Root Cause Summary (optional):', ''); if (rc === null) return;
    var ca = prompt('Verified Corrective Action (optional):', ''); if (ca === null) return;
    $.post('<?php echo base_url("index.php/Governance/capa_close"); ?>', { id: id, root_cause: rc, corrective: ca }, function() { showPage('Governance/capa'); }, 'json');
}
function ctEsc(s) { return $('<div>').text(s == null ? '' : String(s)).html(); }
function openCapaTrace(capaId, spoolNo, invNo, prodName, gradeName) {
    $('#capa_trace_modal').css('display', 'flex');
    $('#ct_reason').text('Searching Production & QC records...');
    $('#ct_body').html('<div style="padding:20px; text-align:center; color:var(--erp-text-muted);">Loading...</div>');
    $.getJSON('<?php echo base_url("index.php/Governance/capa_trace_ajax"); ?>', {
        capa_id: capaId, spool_no: spoolNo, invoice_no: invNo, product_name: prodName, grade_name: gradeName
    }, function(res) {
        if (!res || !res.found) {
            $('#ct_reason').text('Not Found');
            $('#ct_body').html('<div class="alert alert-warning">' + ctEsc(res ? res.message : 'No linked Production/QC record found.') + '</div>');
            return;
        }
        $('#ct_reason').text(res.match_reason || 'Traceability Linked');
        var q = res.qc_log || {};
        var p = res.production || null;
        var html = '<div class="row mb-3">';
        // Card 1: Production Run
        html += '<div class="col-md-6 mb-2"><div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; height:100%;">';
        html += '<div style="font-size:12px; font-weight:800; color:var(--erp-accent-text); text-transform:uppercase; margin-bottom:8px;">🏭 1. Production Run Details (Kisne &amp; Kis Machine Par Banaya)</div>';
        if (p) {
            html += '<div style="font-size:12.5px; line-height:1.7;">' +
                '<b>Machine:</b> ' + ctEsc((p.machine_code ? p.machine_code + ' — ' : '') + (p.machine_name || ('M/C #' + p.mc_id))) + '<br>' +
                '<b>Operator:</b> <span style="color:var(--erp-cyan); font-weight:700;">' + ctEsc(p.operator_name || p.operator_id || q.operator1 || '-') + '</span>' + (p.helper_name ? (' &nbsp;|&nbsp; <b>Helper:</b> ' + ctEsc(p.helper_name)) : '') + '<br>' +
                '<b>Production Date / Shift:</b> ' + ctEsc(p.entry_date) + ' • Shift <b>' + ctEsc(p.shift) + '</b><br>' +
                '<b>Output:</b> ' + ctEsc(p.total_qty) + ' Kg (' + ctEsc(p.no_of_spools) + ' spools) • <b>Eff:</b> ' + ctEsc(p.eff_per) + '% • <b>Scrap:</b> ' + ctEsc(p.scrap_qty) + ' Kg<br>' +
                (parseFloat(p.down_time || 0) > 0 ? ('<span style="color:var(--erp-red);"><b>Downtime:</b> ' + ctEsc(p.down_time) + ' hrs (' + ctEsc(p.down_type + ' ' + (p.down_reason || '')) + ')</span>') : '<span style="color:var(--erp-green);">No Machine Breakdown / Downtime recorded</span>') +
                '</div>';
        } else {
            html += '<div style="font-size:12.5px; line-height:1.7;">' +
                '<b>Machine (from QC):</b> ' + ctEsc((q.machine_code ? q.machine_code + ' — ' : '') + (q.machine_name || '-')) + '<br>' +
                '<b>Operator (from QC):</b> ' + ctEsc(q.operator1 || '-') + '<br>' +
                '<b>Date / Shift:</b> ' + ctEsc(q.entry_date || '-') + ' • Shift ' + ctEsc(q.shift || '-') +
                '</div>';
        }
        html += '</div></div>';

        // Card 2: QC Batch
        html += '<div class="col-md-6 mb-2"><div style="background:var(--erp-surface-2); border:1px solid var(--erp-border); border-radius:8px; padding:12px; height:100%;">';
        html += '<div style="font-size:12px; font-weight:800; color:var(--erp-cyan); text-transform:uppercase; margin-bottom:8px;">🔬 2. QC Batch &amp; Inspection Summary</div>';
        html += '<div style="font-size:12.5px; line-height:1.7;">' +
            '<b>QC Batch No:</b> ' + ctEsc(q.qc_batch_no || '-') + ' &nbsp;|&nbsp; <b>QC Date:</b> ' + ctEsc(q.entry_date || '-') + '<br>' +
            '<b>Product &amp; Grade:</b> ' + ctEsc(q.product_name || '-') + ' (<b>' + ctEsc(q.grade_name || '-') + '</b> • ' + ctEsc(q.construction || '') + ')<br>' +
            '<b>QC Inspector:</b> <span style="color:var(--erp-green); font-weight:700;">' + ctEsc(q.inspector_name || q.save_by || '-') + '</span><br>' +
            '<b>Batch Spools (' + (res.batch_total || 0) + '):</b> <span style="color:var(--erp-green);">' + (q.total_pass_coils || 0) + ' Pass</span> / <span style="color:var(--erp-amber);">' + (q.total_deviation_coils || 0) + ' Dev</span> / <span style="color:var(--erp-red);">' + (q.total_fail_coils || 0) + ' Fail</span>' +
            '</div>';
        html += '</div></div></div>';

        // Section 3: Complained Bobbin + Neighboring Bobbins Table (Previous 3 + Target + Next 3)
        html += '<div style="font-size:12.5px; font-weight:800; color:var(--erp-text-strong); margin:8px 0;">🧵 3. Target Bobbin &amp; Neighboring Bobbins (Is Bobbin + Aage-Piche Wale Bobbins — Same Production Batch)</div>';
        html += '<div style="overflow-x:auto;"><table class="mc-tbl"><thead><tr><th>Position</th><th>Bobbin / Spool</th><th>Wt (Kg)</th><th>Len (m) / Jnt</th><th>Dia (mm)</th><th>BL (kN / kgf)</th><th>UTS</th><th>Elong / Zinc</th><th>QC Result</th><th>Dispatch / Customer (Recall Check)</th></tr></thead><tbody>';
        (res.neighbors || []).forEach(function(n) {
            var isT = !!n.is_target;
            var d = (n.qc_decision || 'Pass');
            var bcls = d === 'Pass' ? 'green' : (d === 'Deviation' ? 'amber' : 'red');
            var bg = isT ? 'background:rgba(227,114,9,0.16); border-left:4px solid #e37209;' : '';
            html += '<tr style="' + bg + '">' +
                '<td><b>' + (isT ? '★ TARGET' : ctEsc(n.rel_pos)) + '</b></td>' +
                '<td><b>#' + ctEsc(n.coil_no || n.id) + '</b> <small>(ID ' + n.id + ')</small></td>' +
                '<td>' + parseFloat(n.coil_weight || 0).toFixed(2) + '</td>' +
                '<td>' + parseFloat(n.length_mtr || 0).toFixed(0) + 'm / ' + (n.no_of_joints || 0) + 'j</td>' +
                '<td>' + parseFloat(n.finish_size || 0).toFixed(3) + '</td>' +
                '<td>' + parseFloat(n.breaking_load_kn || 0).toFixed(2) + ' kN<br><small>' + parseFloat(n.breaking_load || 0).toFixed(0) + ' kgf</small></td>' +
                '<td>' + parseFloat(n.uts || 0).toFixed(0) + '</td>' +
                '<td>' + parseFloat(n.elongation_pct || 0).toFixed(1) + '% / ' + parseFloat(n.zinc_coating || 0).toFixed(0) + '</td>' +
                '<td><span class="mc-badge ' + bcls + '">' + ctEsc(d) + '</span>' + (n.nc_reason ? ('<br><small style="color:var(--erp-red);">' + ctEsc(n.nc_reason) + '</small>') : '') + '</td>' +
                '<td>' + (n.disp_no ? ('<b>Inv #' + ctEsc(n.disp_no) + '</b><br><small>' + ctEsc(n.disp_customer) + '</small>') : '<span style="color:var(--erp-green);">In Plant FG Stock</span>') + '</td>' +
            '</tr>';
        });
        html += '</tbody></table></div>';
        $('#ct_body').html(html);
    });
}

// 6M Cause & Effect (Fishbone) Modal for Customer Complaint / CAPA
function openFishboneModal(capaId, title, mc) {
    if (!document.getElementById('fishboneModal')) {
        var m = ''
        + '<div class="modal fade" id="fishboneModal" tabindex="-1" role="dialog" aria-hidden="true">'
        + '  <div class="modal-dialog modal-dialog-scrollable" role="document" style="max-width:1440px; width:96vw; margin:1rem auto;">'
        + '    <div class="modal-content" style="background:var(--erp-surface); color:var(--erp-text); border:1px solid var(--erp-border-strong); border-radius:12px; box-shadow:0 24px 60px rgba(0,0,0,0.45);">'
        + '      <div class="modal-header" style="background:var(--erp-surface-2); border-bottom:1px solid var(--erp-border); padding:12px 18px; align-items:center;">'
        + '        <div>'
        + '          <h5 class="modal-title" style="font-size:16px; font-weight:800; color:var(--erp-text-strong); margin:0;">🐟 6M Cause &amp; Effect (Fishbone) Diagram — MCI-QMS-CE-01</h5>'
        + '          <div style="font-size:11.5px; color:var(--erp-text-muted); margin-top:2px;">Write 1 cause per line under each 6M category — live Ishikawa Fishbone diagram updates automatically</div>'
        + '        </div>'
        + '        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">'
        + '          <button type="button" id="fbAiBtn" class="btn btn-sm btn-warning" style="font-weight:700;" onclick="fbRunAiSuggest()">✨ AI Suggest 6M</button>'
        + '          <a id="fbPrintBtn" href="#" target="_blank" class="btn btn-sm btn-info" style="font-weight:700;">🖨 Print A4 Landscape</a>'
        + '          <button type="button" class="close" data-dismiss="modal" style="color:var(--erp-text); font-size:24px; margin-left:4px;">&times;</button>'
        + '        </div>'
        + '      </div>'
        + '      <form id="fishboneForm" onsubmit="return saveFishboneForm(event);">'
        + '        <div class="modal-body" style="padding:14px 18px; max-height:78vh; overflow-y:auto;">'
        + '          <input type="hidden" name="capa_id" id="fb_capa_id">'
        + '          <div id="fbEvBox" style="display:none; background:rgba(2,132,199,0.10); border:1px solid rgba(2,132,199,0.35); border-radius:8px; padding:8px 12px; margin-bottom:10px; font-size:11.5px;"></div>'
        + '          <div class="capa-m-sec" style="padding:10px 12px; margin-bottom:10px;">'
        + '            <div class="form-row">'
        + '              <div class="col-md-6 mb-1"><label style="font-size:11.5px;font-weight:800;margin-bottom:3px;color:var(--erp-text-strong);">Effect / Customer Complaint *</label><input name="effect_title" id="fb_effect" class="form-control form-control-sm" required oninput="fbDrawPreview()"></div>'
        + '              <div class="col-md-4 mb-1"><label style="font-size:11.5px;font-weight:800;margin-bottom:3px;color:var(--erp-text-strong);">Product / Machine</label><input name="mc_or_item" id="fb_mc" class="form-control form-control-sm"></div>'
        + '              <div class="col-md-2 mb-1"><label style="font-size:11.5px;font-weight:800;margin-bottom:3px;color:var(--erp-text-strong);">Date</label><input type="date" name="entry_date" id="fb_dt" class="form-control form-control-sm"></div>'
        + '            </div>'
        + '          </div>'
        + '          <div id="fbSvgPreview" style="border:1.5px solid var(--erp-border-strong); border-radius:10px; background:#ffffff; padding:8px; margin-bottom:12px;"></div>'
        + '          <div class="form-row">'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#2563eb;"><label style="color:#2563eb;">1. MAN (Operator / Skill)</label><textarea name="man_causes" id="fb_man" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#e37209;"><label style="color:#e37209;">2. MACHINE (Strander / Closer / Die)</label><textarea name="machine_causes" id="fb_mac" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#7c3aed;"><label style="color:#7c3aed;">3. MATERIAL (RM Fine Wire / Zinc)</label><textarea name="material_causes" id="fb_mat" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#059669;"><label style="color:#059669;">4. METHOD (Pitch / Tension / SOP)</label><textarea name="method_causes" id="fb_met" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#db2777;"><label style="color:#db2777;">5. MEASUREMENT (TTM / Micrometer / QC)</label><textarea name="measurement_causes" id="fb_mea" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-4 mb-2"><div class="fb-m-card" style="border-top-color:#0891b2;"><label style="color:#0891b2;">6. ENVIRONMENT (Humidity / Storage)</label><textarea name="env_causes" id="fb_env" rows="3" class="form-control form-control-sm" oninput="fbDrawPreview()" placeholder="One cause per line..."></textarea></div></div>'
        + '            <div class="col-md-12 mt-1"><div class="fb-m-card" style="border-top-color:#16a34a; background:rgba(22,163,74,0.08);"><label style="color:#16a34a;">🎯 Most Probable / Suspected Root Cause (Verify in 5-Why)</label><input name="suspected_root" id="fb_root" class="form-control form-control-sm" placeholder="Highlight the main suspected cause to verify with 5-Why"></div></div>'
        + '          </div>'
        + '        </div>'
        + '        <div class="modal-footer" style="padding:10px 18px; border-top:1px solid var(--erp-border); background:var(--erp-surface-2);">'
        + '          <span id="fbMsg" style="margin-right:auto; font-size:12px; font-weight:700; color:#16a34a;"></span>'
        + '          <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Close</button>'
        + '          <button type="submit" class="btn btn-sm btn-primary" style="font-weight:700; padding:6px 18px;">💾 Save Fishbone</button>'
        + '        </div>'
        + '      </form>'
        + '    </div>'
        + '  </div>'
        + '</div>';
        $('body').append(m);
    }
    var base = '<?php echo base_url("index.php/Whywhy/"); ?>';
    $('#fbMsg').text('');
    $('#fbEvBox').hide().html('');
    $('#fb_capa_id').val(capaId || 0);
    $('#fbPrintBtn').attr('href', base + 'fishbone_print/' + (capaId || 0));
    $('#fishboneModal').modal('show');
    $.getJSON(base + 'fishbone_get?capa_id=' + encodeURIComponent(capaId || 0) + '&title=' + encodeURIComponent(title || '') + '&mc=' + encodeURIComponent(mc || ''), function(res) {
        if (!res || !res.ok || !res.data) return;
        var d = res.data;
        $('#fb_effect').val(d.effect_title || title || '');
        $('#fb_mc').val(d.mc_or_item || mc || '');
        $('#fb_dt').val(d.entry_date || '<?php echo date("Y-m-d"); ?>');
        $('#fb_man').val(d.man_causes || '');
        $('#fb_mac').val(d.machine_causes || '');
        $('#fb_mat').val(d.material_causes || '');
        $('#fb_met').val(d.method_causes || '');
        $('#fb_mea').val(d.measurement_causes || '');
        $('#fb_env').val(d.env_causes || '');
        $('#fb_root').val(d.suspected_root || '');
        fbDrawPreview();
    });
}
function fbDrawPreview() {
    var esc = function(s){ return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); };
    var lines = function(id){ return String($(id).val()||'').split(/\r?\n/).map(function(x){return x.replace(/^[-•*\s]+/,'').trim();}).filter(Boolean).slice(0,3); };
    var eff = String($('#fb_effect').val() || 'Effect / Problem').slice(0, 44);
    var tops = [
        {x1:145,x2:235,lbl:'MAN',col:'#2563eb',it:lines('#fb_man')},
        {x1:385,x2:475,lbl:'MACHINE',col:'#e37209',it:lines('#fb_mac')},
        {x1:625,x2:715,lbl:'MATERIAL',col:'#7c3aed',it:lines('#fb_mat')}
    ];
    var bots = [
        {x1:145,x2:235,lbl:'METHOD',col:'#059669',it:lines('#fb_met')},
        {x1:385,x2:475,lbl:'MEASUREMENT',col:'#db2777',it:lines('#fb_mea')},
        {x1:625,x2:715,lbl:'ENVIRONMENT',col:'#0891b2',it:lines('#fb_env')}
    ];
    var svg = '<svg viewBox="0 0 1000 300" width="100%" style="display:block;max-height:270px;">'
        + '<line x1="25" y1="150" x2="770" y2="150" stroke="#0f172a" stroke-width="3.5"/>'
        + '<polygon points="775,150 762,143 762,157" fill="#0f172a"/>'
        + '<rect x="780" y="112" width="205" height="76" rx="8" fill="#fef2f2" stroke="#dc2626" stroke-width="2"/>'
        + '<text x="882" y="133" text-anchor="middle" font-size="10.5" font-weight="800" fill="#b91c1c">EFFECT (PROBLEM)</text>'
        + '<text x="882" y="156" text-anchor="middle" font-size="11" font-weight="700" fill="#111">' + esc(eff.slice(0,26)) + '</text>'
        + (eff.length > 26 ? '<text x="882" y="172" text-anchor="middle" font-size="10.5" font-weight="700" fill="#111">' + esc(eff.slice(26)) + '</text>' : '');
    tops.forEach(function(b){
        svg += '<rect x="'+(b.x1-52)+'" y="6" width="104" height="20" rx="4" fill="'+b.col+'"/>'
             + '<text x="'+b.x1+'" y="20" text-anchor="middle" font-size="10.5" font-weight="800" fill="#fff">'+b.lbl+'</text>'
             + '<line x1="'+b.x1+'" y1="26" x2="'+b.x2+'" y2="150" stroke="'+b.col+'" stroke-width="2.2"/>';
        b.it.forEach(function(t,i){
            var y = 52 + i*30, bx = b.x1 + ((y-26)/124)*(b.x2-b.x1);
            svg += '<line x1="'+Math.round(bx-110)+'" y1="'+y+'" x2="'+Math.round(bx)+'" y2="'+y+'" stroke="#94a3b8" stroke-width="1"/>'
                 + '<text x="'+Math.round(bx-5)+'" y="'+(y-3)+'" text-anchor="end" font-size="9.5" fill="#1e293b">'+esc(t.slice(0,26))+'</text>';
        });
    });
    bots.forEach(function(b){
        svg += '<rect x="'+(b.x1-52)+'" y="274" width="104" height="20" rx="4" fill="'+b.col+'"/>'
             + '<text x="'+b.x1+'" y="288" text-anchor="middle" font-size="10.5" font-weight="800" fill="#fff">'+b.lbl+'</text>'
             + '<line x1="'+b.x1+'" y1="274" x2="'+b.x2+'" y2="150" stroke="'+b.col+'" stroke-width="2.2"/>';
        b.it.forEach(function(t,i){
            var y = 178 + i*30, bx = b.x2 - ((y-150)/124)*(b.x2-b.x1);
            svg += '<line x1="'+Math.round(bx-110)+'" y1="'+y+'" x2="'+Math.round(bx)+'" y2="'+y+'" stroke="#94a3b8" stroke-width="1"/>'
                 + '<text x="'+Math.round(bx-5)+'" y="'+(y-3)+'" text-anchor="end" font-size="9.5" fill="#1e293b">'+esc(t.slice(0,26))+'</text>';
        });
    });
    svg += '</svg>';
    $('#fbSvgPreview').html(svg);
}
function fbRunAiSuggest() {
    var $btn = $('#fbAiBtn');
    $btn.prop('disabled', true).text('⏳ Analyzing...');
    $.post('<?php echo base_url("index.php/Whywhy/fishbone_ai_suggest"); ?>', {
        capa_id: $('#fb_capa_id').val(),
        effect_title: $('#fb_effect').val(),
        mc_or_item: $('#fb_mc').val()
    }, function(res) {
        $btn.prop('disabled', false).text('✨ AI Suggest 6M');
        if (!res || !res.ok) { alert((res && res.message) || 'Could not analyze'); return; }
        var evs = res.evidence || [];
        if (evs.length) {
            var eh = '<strong style="color:#0284c7;">🔎 ERP Clues (' + (res.mode==='ai_llm'?'AI + ERP':'Smart ERP') + '):</strong> ' + evs.slice(0,3).map(function(x){return $('<div>').text(x).html();}).join(' • ');
            $('#fbEvBox').html(eh).show();
        }
        var d = res.draft || {};
        if (d.man_causes) $('#fb_man').val(d.man_causes);
        if (d.machine_causes) $('#fb_mac').val(d.machine_causes);
        if (d.material_causes) $('#fb_mat').val(d.material_causes);
        if (d.method_causes) $('#fb_met').val(d.method_causes);
        if (d.measurement_causes) $('#fb_mea').val(d.measurement_causes);
        if (d.env_causes) $('#fb_env').val(d.env_causes);
        if (d.suspected_root) $('#fb_root').val(d.suspected_root);
        fbDrawPreview();
        $('#fbMsg').text('✨ 6M causes drafted! Review & Save.');
    }, 'json').fail(function(){ $btn.prop('disabled', false).text('✨ AI Suggest 6M'); });
}
function saveFishboneForm(e) {
    e.preventDefault();
    $.post('<?php echo base_url("index.php/Whywhy/fishbone_save"); ?>', $('#fishboneForm').serialize(), function(res) {
        if (res && res.ok) {
            $('#fbMsg').text('✔ ' + (res.message || 'Saved!'));
            if (res.print_url) $('#fbPrintBtn').attr('href', res.print_url);
        } else {
            alert((res && res.message) || 'Could not save');
        }
    }, 'json');
    return false;
}
</script>
