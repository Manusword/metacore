<?php
$hdr = !empty($rm_qc['header']) ? $rm_qc['header'] : array();
$coils = !empty($rm_qc['coils']) ? $rm_qc['coils'] : array();
$is_edit = !empty($hdr['id']);
$selected_det_id = $is_edit ? intval($hdr['invoice_details_id']) : intval($prefill_det_id);
$cur_user_name = trim((string)$this->session->userdata('login_emp_name'));
if ($cur_user_name === '') $cur_user_name = 'QC Inspector';
?>
<style>
.rmqc-wrap { padding: 14px 16px 36px; }
.rmqc-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: 12px; margin-bottom: 14px;
    padding: 14px 18px; border-radius: 12px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmqc-title { font-size: 19px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; gap: 10px; }
.rmqc-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.rmqc-pill { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
.rmqc-pill-org { background: rgba(227,114,9,0.12); color: #c25e00; border: 1px solid rgba(227,114,9,0.3); }
html[data-theme="dark"] .rmqc-pill-org { color: #fb923c; }
.rmqc-pill-grn { background: rgba(22,163,74,0.12); color: #15803d; border: 1px solid rgba(22,163,74,0.3); }
html[data-theme="dark"] .rmqc-pill-grn { color: #4ade80; }
.rmqc-pill-red { background: rgba(220,38,38,0.12); color: #b91c1c; border: 1px solid rgba(220,38,38,0.3); }
html[data-theme="dark"] .rmqc-pill-red { color: #f87171; }
.rmqc-pill-amb { background: rgba(217,119,6,0.14); color: #b45309; border: 1px solid rgba(217,119,6,0.35); }
html[data-theme="dark"] .rmqc-pill-amb { color: #fbbf24; }

.rmqc-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface, #fff); color: var(--erp-text-strong, #1e293b); transition: all .15s;
}
.rmqc-btn:hover { border-color: #e37209; color: #e37209; }
.rmqc-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.rmqc-btn-primary:hover { background: #c25e00; border-color: #c25e00; color: #fff !important; }
.rmqc-btn-green { background: #16a34a; border-color: #16a34a; color: #fff !important; }
.rmqc-btn-green:hover { background: #15803d; }

.rmqc-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 16px 18px; margin-bottom: 14px;
}
.rmqc-card-hd {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
    gap: 10px; padding-bottom: 10px; margin-bottom: 12px;
    border-bottom: 1px solid var(--erp-border, #e2e8f0);
}
.rmqc-card-hd h4 { margin: 0; font-size: 14px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 8px; }
.rmqc-step-num {
    width: 22px; height: 22px; border-radius: 6px; background: #e37209; color: #fff;
    font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;
}

.rmqc-lbl { font-size: 11px; font-weight: 700; color: var(--erp-text-muted, #475569); text-transform: uppercase; letter-spacing: .3px; margin-bottom: 4px; display: block; }
.rmqc-inp {
    width: 100%; height: 34px; padding: 4px 10px; font-size: 13px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1); outline: none;
}
.rmqc-inp:focus { border-color: #e37209; box-shadow: 0 0 0 2px rgba(227,114,9,0.15); }
.rmqc-inp-sm { height: 30px; padding: 2px 6px; font-size: 12px; border-radius: 6px; }

.rmqc-ctx-bar {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;
    padding: 12px 14px; border-radius: 10px; margin-top: 12px;
    background: var(--erp-surface-2, #f8fafc); border: 1px dashed var(--erp-border-strong, #cbd5e1);
}
.rmqc-ctx-item .k { font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rmqc-ctx-item .v { font-size: 13px; font-weight: 800; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }

.rmqc-tbl-wrap { overflow-x: auto; border: 1px solid var(--erp-border, #e2e8f0); border-radius: 9px; }
.rmqc-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.rmqc-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-weight: 800; font-size: 11px; text-transform: uppercase; letter-spacing: .25px;
    padding: 8px 6px; border-bottom: 1px solid var(--erp-border-strong, #cbd5e1);
    text-align: center; white-space: nowrap;
}
.rmqc-tbl td { padding: 5px 4px; border-bottom: 1px solid var(--erp-border, #e2e8f0); vertical-align: middle; }
.rmqc-tbl tr:last-child td { border-bottom: none; }
.rmqc-tbl input.rmqc-cell, .rmqc-tbl select.rmqc-cell {
    width: 100%; min-width: 58px; height: 29px; padding: 2px 5px; font-size: 12px;
    border-radius: 5px; background: var(--erp-input-bg, #fff); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1); text-align: center;
}
.rmqc-tbl input.rmqc-cell:focus, .rmqc-tbl select.rmqc-cell:focus { border-color: #e37209; outline: none; }
.rmqc-cell-ok  { border: 2px solid #16a34a !important; background: rgba(22,163,74,0.10) !important; box-shadow: 0 0 0 1px rgba(22,163,74,0.18); }
.rmqc-cell-bad { border: 2px solid #dc2626 !important; background: rgba(220,38,38,0.13) !important; color: #b91c1c !important; font-weight: 800; box-shadow: 0 0 0 2px rgba(220,38,38,0.18); }
html[data-theme="dark"] .rmqc-cell-bad { color: #fca5a5 !important; }
.rmqc-dec-pass { border: 2px solid #16a34a !important; color: #15803d !important; font-weight: 800; background: rgba(22,163,74,0.12) !important; }
.rmqc-dec-dev  { border: 2px solid #d97706 !important; color: #b45309 !important; font-weight: 800; background: rgba(217,119,6,0.14) !important; }
.rmqc-dec-rej  { border: 2px solid #dc2626 !important; color: #b91c1c !important; font-weight: 800; background: rgba(220,38,38,0.14) !important; }
html[data-theme="dark"] .rmqc-dec-pass { color: #4ade80 !important; }
html[data-theme="dark"] .rmqc-dec-dev  { color: #fbbf24 !important; }
html[data-theme="dark"] .rmqc-dec-rej  { color: #f87171 !important; }

.rmqc-spec-bar {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(110px, 1fr)); gap: 8px;
    padding: 10px 12px; border-radius: 9px; margin-bottom: 12px;
    background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0);
}
.rmqc-spec-bar label { font-size: 10px; font-weight: 700; color: var(--erp-text-muted, #64748b); display: block; margin-bottom: 2px; }

.rmqc-summary-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 10px;
    margin-bottom: 14px;
}
.rmqc-sum-box {
    padding: 12px 14px; border-radius: 10px; border: 1px solid var(--erp-border, #e2e8f0);
    background: var(--erp-surface-2, #f8fafc);
}
.rmqc-sum-box .lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.rmqc-sum-box .val { font-size: 20px; font-weight: 900; margin-top: 3px; color: var(--erp-text-strong, #0f172a); }
.rmqc-sum-box .sub { font-size: 11px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }
.rmqc-sum-pass { border-left: 4px solid #16a34a; }
.rmqc-sum-dev  { border-left: 4px solid #d97706; }
.rmqc-sum-rej  { border-left: 4px solid #dc2626; }
.rmqc-sum-store{ border-left: 4px solid #e37209; }
.rmqc-ss-col { transition: opacity .2s; }
.rmqc-ss-dim { opacity: 0.45; }
.rmqc-pill-red {
    background: #fee2e2 !important;
    color: #b91c1c !important;
    border: 1.5px solid #dc2626 !important;
    font-weight: 800 !important;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.16);
}
html[data-theme="dark"] .rmqc-pill-red {
    background: rgba(220, 38, 38, 0.24) !important;
    color: #fca5a5 !important;
    border: 1.5px solid #ef4444 !important;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.22);
}
</style>

<div class="main-content rmqc-wrap">
    <!-- Top Bar -->
    <div class="rmqc-top">
        <div>
            <h2 class="rmqc-title">
                <i class="i-Check" style="color:#e37209;"></i>
                Incoming Raw Material (RM) QC Inspection
                <?php if ($is_edit): ?>
                    <span class="rmqc-pill rmqc-pill-org">Editing: <?php echo htmlspecialchars($hdr['rm_qc_no']); ?></span>
                <?php else:
                    $rmqc_inv_ids = array();
                    foreach ($pending_invoices as $_pi) {
                        if (!empty($_pi['invoice_id'])) $rmqc_inv_ids[intval($_pi['invoice_id'])] = true;
                    }
                    $rmqc_inv_cnt = count($rmqc_inv_ids);
                    $rmqc_item_cnt = count($pending_invoices);
                ?>
                    <span class="rmqc-pill <?php echo ($rmqc_inv_cnt > 0) ? 'rmqc-pill-red' : 'rmqc-pill-grn'; ?>"><?php echo $rmqc_inv_cnt; ?> Pending Invoice(s)<?php if ($rmqc_item_cnt > $rmqc_inv_cnt): ?> (<?php echo $rmqc_item_cnt; ?> items)<?php endif; ?></span>
                <?php endif; ?>
            </h2>
            <p class="rmqc-sub">Supplier TC Chemical Composition + Coil-Wise Physical &amp; Mechanical Testing &bull; <strong>Pass &amp; Deviation &rarr; Store Stock</strong> &bull; <strong>Reject &rarr; Material Return (Held Out of Store)</strong></p>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:8px;">
            <button type="button" class="rmqc-btn" onclick="showPage('Po/add_invoice2')"><i class="i-Receipt-3"></i> + Purchase Invoice</button>
            <button type="button" class="rmqc-btn" onclick="showPage('Qc/rm_qc_list')"><i class="i-File-Clipboard-File--Text"></i> RM QC Report</button>
            <button type="button" class="rmqc-btn" onclick="showPage('Qc/rm_reject_list')"><i class="i-Remove-Basket"></i> Rejected RM &amp; Return</button>
        </div>
    </div>

    <form id="rmQcForm" onsubmit="return saveRmQcForm(event);">
        <input type="hidden" name="id" id="rmqc_id" value="<?php echo $is_edit ? intval($hdr['id']) : 0; ?>">
        <input type="hidden" id="rmqc_invoiced_qty_val" value="<?php echo $is_edit ? floatval($hdr['invoiced_qty']) : 0; ?>">
        <input type="hidden" id="rmqc_material_type" value="<?php echo $is_edit ? htmlspecialchars($hdr['material_type']) : ''; ?>">
        <input type="hidden" id="rmqc_nominal_dia" value="<?php echo $is_edit ? floatval($hdr['nominal_dia']) : 0; ?>">

        <!-- SECTION 1: Pending RM Invoice & TC Header -->
        <div class="rmqc-card">
            <div class="rmqc-card-hd">
                <h4><span class="rmqc-step-num">1</span> Select Pending RM Purchase Invoice &amp; Supplier TC Details</h4>
                <span class="rmqc-pill rmqc-pill-org" id="rmqc_grade_badge"><?php echo $is_edit ? htmlspecialchars($hdr['material_type'] . ' • Grade ' . ($hdr['grade_name'] ?: '-')) : 'Auto-loads Grade TC Spec'; ?></span>
            </div>

            <div class="row" style="row-gap:10px;">
                <div class="col-md-7">
                    <label class="rmqc-lbl">Pending RM Purchase Invoice Line <span style="color:#dc2626;">*</span> <small style="text-transform:none;font-weight:500;">(Already QC-inspected lines auto-hide)</small></label>
                    <select name="invoice_details_id" id="rmqc_inv_det_id" class="rmqc-inp" onchange="onRmInvoiceSelect(this.value)" <?php echo $is_edit ? '' : 'required'; ?>>
                        <option value="">-- Select Incoming RM Purchase Invoice Item --</option>
                        <?php foreach ($pending_invoices as $pi):
                            $dt = (!empty($pi['invoice_date']) && $pi['invoice_date'] !== '0000-00-00') ? date('d M Y', strtotime($pi['invoice_date'])) : '';
                            $sel = (intval($pi['details_id']) === $selected_det_id) ? 'selected' : '';
                            $lbl = 'Inv #' . $pi['invoice_no'] . ($dt ? ' (' . $dt . ')' : '') . ' • ' . $pi['supplier_name'] . ' — ' . $pi['product_name'] . ' [' . number_format(floatval($pi['net']), 2) . ' Kg @ ₹' . number_format(floatval($pi['price']), 2) . ']';
                            if (!empty($pi['rm_qc_no'])) $lbl .= ' [QC: ' . $pi['rm_qc_no'] . ']';
                        ?>
                            <option value="<?php echo intval($pi['details_id']); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($lbl); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="rmqc-lbl">RM QC No.</label>
                    <input type="text" name="rm_qc_no" id="rmqc_no" class="rmqc-inp" placeholder="Auto (RMQC-...)" value="<?php echo $is_edit ? htmlspecialchars($hdr['rm_qc_no']) : ''; ?>">
                </div>
                <div class="col-md-3">
                    <label class="rmqc-lbl">Inspection Date <span style="color:#dc2626;">*</span></label>
                    <input type="date" name="inspection_date" id="rmqc_insp_date" class="rmqc-inp" value="<?php echo $is_edit && !empty($hdr['inspection_date']) ? htmlspecialchars($hdr['inspection_date']) : date('Y-m-d'); ?>" required>
                </div>

                <div class="col-md-3">
                    <label class="rmqc-lbl">Supplier TC No.</label>
                    <input type="text" name="tc_no" id="rmqc_tc_no" class="rmqc-inp" placeholder="e.g. TC/2026/0412" value="<?php echo $is_edit ? htmlspecialchars($hdr['tc_no']) : ''; ?>">
                </div>
                <div class="col-md-2">
                    <label class="rmqc-lbl">TC Date</label>
                    <input type="date" name="tc_date" id="rmqc_tc_date" class="rmqc-inp" value="<?php echo ($is_edit && !empty($hdr['tc_date'])) ? htmlspecialchars($hdr['tc_date']) : date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="rmqc-lbl">Master Heat No. <a href="javascript:void(0)" onclick="copyHeatToCoils()" style="font-size:10px;text-transform:none;margin-left:6px;">Apply to all coils</a></label>
                    <input type="text" name="heat_no" id="rmqc_heat_no" class="rmqc-inp" placeholder="e.g. HT-88421" value="<?php echo $is_edit ? htmlspecialchars($hdr['heat_no']) : ''; ?>">
                </div>
                <div class="col-md-4">
                    <label class="rmqc-lbl">QC Inspector Name</label>
                    <input type="text" name="inspector_name" id="rmqc_inspector" class="rmqc-inp" value="<?php echo $is_edit ? htmlspecialchars($hdr['inspector_name']) : htmlspecialchars($cur_user_name); ?>">
                </div>
            </div>

            <!-- Auto-populated Invoice Context Strip -->
            <div class="rmqc-ctx-bar" id="rmqc_ctx_bar" style="<?php echo $is_edit ? '' : 'display:none;'; ?>">
                <div class="rmqc-ctx-item"><div class="k">Supplier</div><div class="v" id="ctx_supplier"><?php echo $is_edit ? htmlspecialchars($hdr['supplier_name']) : '-'; ?></div></div>
                <div class="rmqc-ctx-item"><div class="k">Invoice No. &amp; Date</div><div class="v" id="ctx_invoice"><?php echo $is_edit ? htmlspecialchars($hdr['invoice_no'] . ($hdr['invoice_date'] ? ' (' . date('d M Y', strtotime($hdr['invoice_date'])) . ')' : '')) : '-'; ?></div></div>
                <div class="rmqc-ctx-item"><div class="k">RM Wire Product</div><div class="v" id="ctx_product"><?php echo $is_edit ? htmlspecialchars($hdr['product_name']) : '-'; ?></div></div>
                <div class="rmqc-ctx-item"><div class="k">Material / Grade / Dia</div><div class="v" id="ctx_grade"><?php echo $is_edit ? htmlspecialchars($hdr['material_type'] . ' • ' . ($hdr['grade_name'] ?: '-') . ' • ' . number_format(floatval($hdr['nominal_dia']), 2) . ' mm') : '-'; ?></div></div>
                <div class="rmqc-ctx-item"><div class="k">Invoiced Net Wt</div><div class="v" id="ctx_wt" style="color:#e37209;"><?php echo $is_edit ? number_format(floatval($hdr['invoiced_qty']), 2) . ' Kg' : '0.00 Kg'; ?></div></div>
                <div class="rmqc-ctx-item"><div class="k">Rate &amp; Vehicle</div><div class="v" id="ctx_veh"><?php echo $is_edit ? ('₹' . number_format(floatval($hdr['unit_rate']), 2) . '/Kg' . (!empty($hdr['vehicle_no']) ? ' • ' . htmlspecialchars($hdr['vehicle_no']) : '')) : '-'; ?></div></div>
            </div>
        </div>

        <!-- SECTION 2: Chemical Composition (TC Verification) -->
        <div class="rmqc-card">
            <div class="rmqc-card-hd">
                <h4><span class="rmqc-step-num">2</span> Chemical Composition (Supplier TC Verification)</h4>
                <div style="display:flex;align-items:center;gap:10px;">
                    <span style="font-size:11px;color:var(--erp-text-muted,#64748b);">Cr% &amp; Ni% apply for SS G304</span>
                    <select name="chem_status" id="rmqc_chem_status" class="rmqc-inp rmqc-inp-sm" style="width:140px;font-weight:700;">
                        <?php $cs = $is_edit ? $hdr['chem_status'] : 'Pass'; ?>
                        <option value="Pass" <?php echo ($cs === 'Pass') ? 'selected' : ''; ?>>Chemical: Pass</option>
                        <option value="Deviation" <?php echo ($cs === 'Deviation') ? 'selected' : ''; ?>>Chemical: Deviation</option>
                        <option value="Fail" <?php echo ($cs === 'Fail') ? 'selected' : ''; ?>>Chemical: Fail</option>
                    </select>
                </div>
            </div>

            <div class="rmqc-tbl-wrap">
                <table class="rmqc-tbl">
                    <thead>
                        <tr>
                            <th style="width:150px;text-align:left;padding-left:10px;">Elements</th>
                            <th>C %</th>
                            <th>Mn %</th>
                            <th>Si %</th>
                            <th>P %</th>
                            <th>S %</th>
                            <th class="rmqc-ss-col">Cr % <small>(SS)</small></th>
                            <th class="rmqc-ss-col">Ni % <small>(SS)</small></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-weight:700;padding-left:10px;color:var(--erp-text-muted,#475569);">Grade Min</td>
                            <td><input type="number" step="0.001" name="c_min"  id="c_min"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['c_min'] !== null) ? $hdr['c_min'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="mn_min" id="mn_min" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['mn_min'] !== null) ? $hdr['mn_min'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="si_min" id="si_min" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['si_min'] !== null) ? $hdr['si_min'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="p_min"  id="p_min"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['p_min'] !== null) ? $hdr['p_min'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="s_min"  id="s_min"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['s_min'] !== null) ? $hdr['s_min'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="cr_min" id="cr_min" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['cr_min'] !== null) ? $hdr['cr_min'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="ni_min" id="ni_min" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['ni_min'] !== null) ? $hdr['ni_min'] : ''; ?>"></td>
                        </tr>
                        <tr>
                            <td style="font-weight:700;padding-left:10px;color:var(--erp-text-muted,#475569);">Grade Max</td>
                            <td><input type="number" step="0.001" name="c_max"  id="c_max"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['c_max'] !== null) ? $hdr['c_max'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="mn_max" id="mn_max" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['mn_max'] !== null) ? $hdr['mn_max'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="si_max" id="si_max" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['si_max'] !== null) ? $hdr['si_max'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="p_max"  id="p_max"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['p_max'] !== null) ? $hdr['p_max'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="s_max"  id="s_max"  class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['s_max'] !== null) ? $hdr['s_max'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="cr_max" id="cr_max" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['cr_max'] !== null) ? $hdr['cr_max'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="ni_max" id="ni_max" class="rmqc-cell" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['ni_max'] !== null) ? $hdr['ni_max'] : ''; ?>"></td>
                        </tr>
                        <tr>
                            <td style="font-weight:800;padding-left:10px;color:var(--erp-text-strong,#0f172a);">Observed Value (TC)</td>
                            <td><input type="number" step="0.001" name="c_obs"  id="c_obs"  class="rmqc-cell" placeholder="0.000" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['c_obs'] !== null) ? $hdr['c_obs'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="mn_obs" id="mn_obs" class="rmqc-cell" placeholder="0.000" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['mn_obs'] !== null) ? $hdr['mn_obs'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="si_obs" id="si_obs" class="rmqc-cell" placeholder="0.000" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['si_obs'] !== null) ? $hdr['si_obs'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="p_obs"  id="p_obs"  class="rmqc-cell" placeholder="0.000" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['p_obs'] !== null) ? $hdr['p_obs'] : ''; ?>"></td>
                            <td><input type="number" step="0.001" name="s_obs"  id="s_obs"  class="rmqc-cell" placeholder="0.000" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['s_obs'] !== null) ? $hdr['s_obs'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="cr_obs" id="cr_obs" class="rmqc-cell" placeholder="0.00" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['cr_obs'] !== null) ? $hdr['cr_obs'] : ''; ?>"></td>
                            <td class="rmqc-ss-col"><input type="number" step="0.01" name="ni_obs" id="ni_obs" class="rmqc-cell" placeholder="0.00" oninput="checkChem()" value="<?php echo ($is_edit && $hdr['ni_obs'] !== null) ? $hdr['ni_obs'] : ''; ?>"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 3: Physical & Mechanical Properties (Coil-Wise) -->
        <div class="rmqc-card">
            <div class="rmqc-card-hd">
                <h4><span class="rmqc-step-num">3</span> Physical &amp; Mechanical Properties (Coil / Bobbin-Wise)</h4>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <button type="button" class="rmqc-btn" onclick="addRmCoilRow()">+ Add Coil</button>
                    <button type="button" class="rmqc-btn" onclick="for(var i=0;i<3;i++)addRmCoilRow();">+ 3 Coils</button>
                    <button type="button" class="rmqc-btn" onclick="copyFirstRmCoilReadingsToAll()" title="Copy Row #1 Dia, Ovality, BL, UTS, Torsion, %RA, Zinc, Bend, Elong, Wrap &amp; Surface to all coils">Copy Row #1 Readings to All</button>
                    <button type="button" class="rmqc-btn" onclick="splitInvoicedWeight()">Split Invoiced Wt</button>
                    <button type="button" class="rmqc-btn" onclick="autoEvalAllCoils()">Auto-Check Spec</button>
                </div>
            </div>

            <?php $init_oval_max = (isset($spec_ovality_max) && floatval($spec_ovality_max) > 0) ? number_format(floatval($spec_ovality_max), 3, '.', '') : '0.005'; ?>

            <style>
                #rmCoilTable tbody td.rm-cp-td { position: relative; }
                .rmqc-cell-cp {
                    display: none;
                    position: absolute;
                    top: 2px;
                    right: 2px;
                    z-index: 5;
                    width: 15px;
                    height: 15px;
                    padding: 0;
                    line-height: 13px;
                    text-align: center;
                    border-radius: 3px;
                    border: 1px solid rgba(227,114,9,0.55);
                    background: #fff7ed;
                    color: #e37209;
                    font-size: 10px;
                    font-weight: 900;
                    cursor: pointer;
                    box-shadow: 0 1px 3px rgba(0,0,0,0.18);
                }
                html[data-theme="dark"] .rmqc-cell-cp { background: #1e293b; color: #fb923c; }
                .rmqc-cell-cp:hover { background: #e37209 !important; color: #fff !important; }
                #rmCoilTable tbody tr.rm-coil-row:not(:first-child) td.rm-cp-td:hover .rmqc-cell-cp,
                #rmCoilTable tbody tr.rm-coil-row:not(:first-child) td.rm-cp-td:focus-within .rmqc-cell-cp {
                    display: inline-block;
                }
                .rmqc-row-cp, .rmqc-row-undo {
                    border-radius: 4px; padding: 1px 5px;
                    font-size: 10.5px; font-weight: 800; cursor: pointer; line-height: 1.2;
                }
                .rmqc-row-cp {
                    border: 1px solid rgba(14,165,233,0.45); background: rgba(14,165,233,0.12);
                    color: #0284c7;
                }
                .rmqc-row-cp:hover { background: #0284c7; color: #fff; }
                html[data-theme="dark"] .rmqc-row-cp { color: #38bdf8; }
                .rmqc-row-undo {
                    border: 1px solid rgba(245,158,11,0.55); background: rgba(245,158,11,0.16);
                    color: #d97706; display: none;
                }
                .rmqc-row-undo:hover { background: #d97706; color: #fff; }
                html[data-theme="dark"] .rmqc-row-undo { color: #fbbf24; }

                /* Inline Spec Row inside #rmCoilTable thead */
                #rmCoilTable thead tr.rmqc-spec-row th {
                    background: rgba(227, 114, 9, 0.09);
                    padding: 4px 3px;
                    border-bottom: 2px solid rgba(227, 114, 9, 0.35);
                    font-size: 10.5px;
                    font-weight: 700;
                    text-transform: none;
                    letter-spacing: 0;
                    vertical-align: middle;
                }
                html[data-theme="dark"] #rmCoilTable thead tr.rmqc-spec-row th {
                    background: rgba(227, 114, 9, 0.16);
                    border-bottom-color: rgba(251, 146, 60, 0.4);
                }
                .rmqc-spec-pair {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    gap: 2px;
                    white-space: nowrap;
                }
                .rmqc-spec-sym {
                    font-size: 10px;
                    font-weight: 800;
                    color: #c25e00;
                    user-select: none;
                }
                html[data-theme="dark"] .rmqc-spec-sym { color: #fb923c; }
                .rmqc-spec-mini {
                    width: 48px;
                    height: 22px;
                    padding: 1px 3px;
                    font-size: 11px;
                    font-weight: 800;
                    text-align: center;
                    border-radius: 4px;
                    border: 1px solid rgba(227, 114, 9, 0.38);
                    background: var(--erp-input-bg, #fff);
                    color: var(--erp-text-strong, #0f172a);
                    -moz-appearance: textfield;
                }
                .rmqc-spec-mini::-webkit-outer-spin-button,
                .rmqc-spec-mini::-webkit-inner-spin-button {
                    -webkit-appearance: none;
                    margin: 0;
                }
                .rmqc-spec-mini:focus {
                    border-color: #e37209;
                    outline: none;
                    box-shadow: 0 0 0 1.5px rgba(227, 114, 9, 0.25);
                }
                .rmqc-spec-mini-sm { width: 42px; }
                .rmqc-spec-ro {
                    font-size: 10.5px;
                    font-weight: 700;
                    color: var(--erp-text-muted, #64748b);
                }
            </style>

            <div class="rmqc-tbl-wrap">
                <table class="rmqc-tbl" id="rmCoilTable">
                    <thead>
                        <tr>
                            <th style="width:28px;">#</th>
                            <th style="min-width:86px;">Coil No. *</th>
                            <th style="min-width:86px;">Heat No.</th>
                            <th style="min-width:74px;">Wt (Kg) *</th>
                            <th style="min-width:106px;">Dia (mm)</th>
                            <th style="min-width:68px;">Ovality</th>
                            <th style="min-width:68px;">BL (kgf)</th>
                            <th style="min-width:102px;">UTS<br>(kgf/mm²)</th>
                            <th style="min-width:78px;">UTS<br>(MPa)</th>
                            <th style="min-width:64px;">Torsion<br>(Turns)</th>
                            <th style="min-width:60px;">% RA</th>
                            <th style="min-width:68px;">Zinc<br>(g/m²)</th>
                            <th style="min-width:58px;">Bend</th>
                            <th style="min-width:62px;">Elong %</th>
                            <th style="min-width:76px;">Wrap Test</th>
                            <th style="min-width:96px;">Surface</th>
                            <th style="min-width:110px;">QC Decision *</th>
                            <th style="min-width:120px;">Remarks / Reason</th>
                            <th style="width:72px;" title="Copy row from above / Undo / Delete row">Act</th>
                        </tr>
                        <tr class="rmqc-spec-row" title="Spec limits loaded from RM Physical Spec (editable)">
                            <th colspan="4" style="text-align:left;padding-left:10px;color:#c25e00;">
                                <span class="rmqc-spec-sym">📏 Spec (Min–Max)</span>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <input type="number" step="0.001" name="dia_min" id="dia_min" class="rmqc-spec-mini" placeholder="Min" title="Dia Min (mm)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['dia_min'] !== null) ? $hdr['dia_min'] : ''; ?>">
                                    <span class="rmqc-spec-sym">-</span>
                                    <input type="number" step="0.001" name="dia_max" id="dia_max" class="rmqc-spec-mini" placeholder="Max" title="Dia Max (mm)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['dia_max'] !== null) ? $hdr['dia_max'] : ''; ?>">
                                </div>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&le;</span>
                                    <input type="number" step="0.001" id="ovality_max" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="0.005" title="Ovality Max (mm)" oninput="recheckAllCoils()" value="<?php echo $init_oval_max; ?>">
                                </div>
                            </th>
                            <th><span class="rmqc-spec-ro">Auto</span></th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <input type="number" step="0.1" name="uts_min_kgf" id="uts_min_kgf" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="UTS Min (kgf/mm²)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['uts_min_kgf'] !== null) ? $hdr['uts_min_kgf'] : ''; ?>">
                                    <span class="rmqc-spec-sym">-</span>
                                    <input type="number" step="0.1" name="uts_max_kgf" id="uts_max_kgf" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Max" title="UTS Max (kgf/mm²)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['uts_max_kgf'] !== null) ? $hdr['uts_max_kgf'] : ''; ?>">
                                </div>
                            </th>
                            <th><span id="rmqc_uts_mpa_spec" class="rmqc-spec-ro">—</span></th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&ge;</span>
                                    <input type="number" step="1" name="torsion_min" id="torsion_min" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="Torsion Min (Turns)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['torsion_min'] !== null) ? $hdr['torsion_min'] : ''; ?>">
                                </div>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&ge;</span>
                                    <input type="number" step="0.5" name="ra_min" id="ra_min" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="% RA Min" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['ra_min'] !== null) ? $hdr['ra_min'] : ''; ?>">
                                </div>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&ge;</span>
                                    <input type="number" step="1" name="zinc_min" id="zinc_min" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="Zinc Min (g/m²)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['zinc_min'] !== null) ? $hdr['zinc_min'] : ''; ?>">
                                </div>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&ge;</span>
                                    <input type="number" step="1" name="bend_min" id="bend_min" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="Bend Min" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['bend_min'] !== null) ? $hdr['bend_min'] : ''; ?>">
                                </div>
                            </th>
                            <th>
                                <div class="rmqc-spec-pair">
                                    <span class="rmqc-spec-sym">&ge;</span>
                                    <input type="number" step="0.1" name="elong_min" id="elong_min" class="rmqc-spec-mini rmqc-spec-mini-sm" placeholder="Min" title="Elong Min (%)" oninput="recheckAllCoils()" value="<?php echo ($is_edit && $hdr['elong_min'] !== null) ? $hdr['elong_min'] : ''; ?>">
                                </div>
                            </th>
                            <th><span class="rmqc-spec-ro">OK</span></th>
                            <th><span class="rmqc-spec-ro">OK</span></th>
                            <th colspan="3"><span class="rmqc-spec-ro">Auto-check: Green = OK, Red = Out of Spec</span></th>
                        </tr>
                    </thead>
                    <tbody id="rmCoilBody">
                        <?php if (!empty($coils)): foreach ($coils as $idx => $c): ?>
                            <?php $dc = $c['qc_decision']; $dcls = ($dc === 'Pass') ? 'rmqc-dec-pass' : (($dc === 'Deviation') ? 'rmqc-dec-dev' : 'rmqc-dec-rej'); ?>
                            <tr class="rm-coil-row">
                                <td class="text-center rm-sno" style="font-weight:700;"><?php echo $idx + 1; ?></td>
                                <td><input type="text" name="coil_no[]" class="rmqc-cell" value="<?php echo htmlspecialchars($c['coil_no']); ?>" required></td>
                                <td><input type="text" name="coil_heat[]" class="rmqc-cell rm-heat" value="<?php echo htmlspecialchars($c['heat_no']); ?>"></td>
                                <td><input type="number" step="0.01" name="coil_weight[]" class="rmqc-cell rm-wt" oninput="recalcRmSummary()" value="<?php echo floatval($c['coil_weight']); ?>"></td>
                                <td><input type="number" step="0.001" name="coil_dia[]" class="rmqc-cell rm-dia" oninput="onRmRowCalc(this,'dia')" value="<?php echo floatval($c['obs_dia']) > 0 ? $c['obs_dia'] : ''; ?>"></td>
                                <td><input type="number" step="0.001" name="coil_ovality[]" class="rmqc-cell rm-oval" oninput="checkCoilRow(this.closest('tr'), true)" placeholder="<?php echo $init_oval_max; ?>" value="<?php echo floatval($c['ovality']) > 0 ? $c['ovality'] : $init_oval_max; ?>"></td>
                                <td><input type="number" step="0.01" name="coil_bl_kgf[]" class="rmqc-cell rm-bl" oninput="onRmRowCalc(this,'bl')" value="<?php echo floatval($c['breaking_load_kgf']) > 0 ? $c['breaking_load_kgf'] : ''; ?>"></td>
                                <td><input type="number" step="0.1" name="coil_uts_kgf[]" class="rmqc-cell rm-utsk" oninput="onRmRowCalc(this,'utsk')" value="<?php echo floatval($c['uts_kgf_mm2']) > 0 ? $c['uts_kgf_mm2'] : ''; ?>"></td>
                                <td><input type="number" step="0.1" name="coil_uts_mpa[]" class="rmqc-cell rm-utsm" oninput="onRmRowCalc(this,'utsm')" value="<?php echo floatval($c['uts_mpa']) > 0 ? $c['uts_mpa'] : ''; ?>"></td>
                                <td><input type="number" step="1" name="coil_torsion[]" class="rmqc-cell rm-tor" oninput="checkCoilRow(this.closest('tr'), true)" value="<?php echo intval($c['torsion_turns']) > 0 ? intval($c['torsion_turns']) : ''; ?>"></td>
                                <td><input type="number" step="0.1" name="coil_ra[]" class="rmqc-cell rm-ra" oninput="checkCoilRow(this.closest('tr'), true)" value="<?php echo floatval($c['ra_per']) > 0 ? $c['ra_per'] : ''; ?>"></td>
                                <td><input type="number" step="0.1" name="coil_zinc[]" class="rmqc-cell rm-zn" oninput="checkCoilRow(this.closest('tr'), true)" value="<?php echo floatval($c['zinc_coating']) > 0 ? $c['zinc_coating'] : ''; ?>"></td>
                                <td><input type="number" step="1" name="coil_bend[]" class="rmqc-cell rm-bend" oninput="checkCoilRow(this.closest('tr'), true)" value="<?php echo intval($c['bend_test']) > 0 ? intval($c['bend_test']) : ''; ?>"></td>
                                <td><input type="number" step="0.1" name="coil_elong[]" class="rmqc-cell rm-el" oninput="checkCoilRow(this.closest('tr'), true)" value="<?php echo floatval($c['elongation_pct']) > 0 ? $c['elongation_pct'] : ''; ?>"></td>
                                <td>
                                    <select name="coil_wrap[]" class="rmqc-cell rm-wrap" onchange="checkCoilRow(this.closest('tr'), true)">
                                        <option value="OK" <?php echo ($c['wrap_test'] === 'OK') ? 'selected' : ''; ?>>OK</option>
                                        <option value="Crack/Peel" <?php echo ($c['wrap_test'] === 'Crack/Peel') ? 'selected' : ''; ?>>Crack/Peel</option>
                                        <option value="N/A" <?php echo ($c['wrap_test'] === 'N/A') ? 'selected' : ''; ?>>N/A</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="coil_surface[]" class="rmqc-cell rm-surf" onchange="checkCoilRow(this.closest('tr'), true)">
                                        <?php foreach (array('Bright OK', 'Smooth GI OK', 'Minor Rust', 'Scratches', 'Flaking/Dull', 'Oil Stain') as $sf): ?>
                                            <option value="<?php echo $sf; ?>" <?php echo ($c['surface'] === $sf) ? 'selected' : ''; ?>><?php echo $sf; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="coil_decision[]" class="rmqc-cell rm-dec <?php echo $dcls; ?>" onchange="onDecisionChange(this)">
                                        <option value="Pass" <?php echo ($dc === 'Pass') ? 'selected' : ''; ?>>Pass</option>
                                        <option value="Deviation" <?php echo ($dc === 'Deviation') ? 'selected' : ''; ?>>Deviation</option>
                                        <option value="Reject" <?php echo ($dc === 'Reject') ? 'selected' : ''; ?>>Reject</option>
                                    </select>
                                </td>
                                <td><input type="text" name="coil_remarks[]" class="rmqc-cell" style="text-align:left;" placeholder="Reason / note" value="<?php echo htmlspecialchars($c['remarks']); ?>"></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <button type="button" class="rmqc-row-cp" onclick="copyRmRowFromAbove(this)" title="Copy all values from row above (except Coil No.)" style="<?php echo ($idx === 0) ? 'visibility:hidden;' : ''; ?>">&#8679;</button>
                                    <button type="button" class="rmqc-row-undo" onclick="undoRmRowCopy(this)" title="Undo last copy &amp; restore original row values">&#8617;</button>
                                    <button type="button" onclick="removeRmCoilRow(this)" style="border:none;background:none;color:#dc2626;font-weight:900;cursor:pointer;" title="Remove">&times;</button>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <div style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:8px;">
                <strong>Auto-Formula:</strong> Enter <strong>Dia + BL (kgf)</strong> or <strong>UTS (kgf/mm²)</strong> or <strong>UTS (MPa)</strong> &mdash; all 3 sync automatically. &bull; <strong>Quick Copy &amp; Undo:</strong> Hover/focus any cell (Row 2+) &amp; click <b>&#8595;</b> (or press <b>Ctrl+D</b>) to copy <b>ONLY</b> from the cell right above it without touching other rows; click <b>&#8679;</b> to copy the full upper row (except Coil No.), and click <b>&#8617;</b> anytime to restore the row's original values.
            </div>
        </div>

        <!-- SECTION 4: Live Store-Gate Summary & Save -->
        <div class="rmqc-card">
            <div class="rmqc-summary-grid">
                <div class="rmqc-sum-box rmqc-sum-pass">
                    <div class="lbl">Pass &rarr; Store Stock</div>
                    <div class="val" id="sum_pass_wt" style="color:#16a34a;">0.00 Kg</div>
                    <div class="sub" id="sum_pass_cnt">0 Coils Accepted</div>
                </div>
                <div class="rmqc-sum-box rmqc-sum-dev">
                    <div class="lbl">Deviation &rarr; Store (Watch)</div>
                    <div class="val" id="sum_dev_wt" style="color:#d97706;">0.00 Kg</div>
                    <div class="sub" id="sum_dev_cnt">0 Coils (Can Reject later if failed)</div>
                </div>
                <div class="rmqc-sum-box rmqc-sum-rej">
                    <div class="lbl">Reject &rarr; Return Report</div>
                    <div class="val" id="sum_rej_wt" style="color:#dc2626;">0.00 Kg</div>
                    <div class="sub" id="sum_rej_cnt">0 Coils (NOT added to Store)</div>
                </div>
                <div class="rmqc-sum-box rmqc-sum-store">
                    <div class="lbl">Net Posted to Store</div>
                    <div class="val" id="sum_store_wt" style="color:#e37209;">0.00 Kg</div>
                    <div class="sub" id="sum_store_sub">Pass + Deviation</div>
                </div>
                <div class="rmqc-sum-box" id="sum_total_box" style="border-left:4px solid #0284c7;">
                    <div class="lbl">Total (Pass + Dev + Reject)</div>
                    <div class="val" id="sum_total_wt" style="color:#0284c7;">0.00 Kg</div>
                    <div class="sub" id="sum_vs_inv">Must equal Invoiced Wt: 0.00 Kg</div>
                </div>
            </div>

            <div class="row align-items-end" style="row-gap:10px;">
                <div class="col-md-8">
                    <label class="rmqc-lbl">Overall QC Remarks / Deviation Approval Notes</label>
                    <input type="text" name="remarks" id="rmqc_remarks" class="rmqc-inp" placeholder="e.g. TC verified against mill heat no. Coil #3 accepted on deviation for trial run..." value="<?php echo $is_edit ? htmlspecialchars($hdr['remarks']) : ''; ?>">
                </div>
                <div class="col-md-4 text-right">
                    <button type="submit" class="rmqc-btn rmqc-btn-primary" id="rmqcSaveBtn" style="height:38px;padding:0 22px;font-size:13px;">
                        <i class="i-Yes"></i> <?php echo $is_edit ? 'Update RM QC & Re-Sync Store' : 'Save RM QC & Post to Store'; ?>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
    var RM_URL_CTX  = "<?php echo site_url('Qc/get_rm_invoice_context'); ?>";
    var RM_URL_SAVE = "<?php echo site_url('Qc/rm_qc_save'); ?>";
    var IS_EDIT_MODE = <?php echo $is_edit ? 'true' : 'false'; ?>;
    var PREFILL_DET = <?php echo intval($selected_det_id); ?>;

    function numVal(id) {
        var el = document.getElementById(id);
        if (!el || el.value === '') return null;
        var v = parseFloat(el.value);
        return isNaN(v) ? null : v;
    }

    function setVal(id, v) {
        var el = document.getElementById(id);
        if (el) el.value = (v === null || v === undefined || v === '') ? '' : v;
    }

    window.resetRmQcForm = function() {
        document.getElementById('rmqc_ctx_bar').style.display = 'none';
        document.getElementById('rmqc_grade_badge').textContent = 'Auto-loads Grade TC Spec';
        setVal('rmqc_invoiced_qty_val', 0);
        setVal('rmqc_material_type', '');
        setVal('rmqc_nominal_dia', 0);
        setVal('rmqc_tc_no', '');
        setVal('rmqc_heat_no', '');
        var chemIds = ['c_min','c_max','c_obs','mn_min','mn_max','mn_obs','si_min','si_max','si_obs','p_min','p_max','p_obs','s_min','s_max','s_obs','cr_min','cr_max','cr_obs','ni_min','ni_max','ni_obs'];
        chemIds.forEach(function(id){ setVal(id, ''); });
        var specIds = ['dia_min','dia_max','uts_min_kgf','uts_max_kgf','torsion_min','ra_min','zinc_min','bend_min','elong_min'];
        specIds.forEach(function(id){ setVal(id, ''); });
        if (typeof updateUtsMpaSpecBadge === 'function') updateUtsMpaSpecBadge();
        document.getElementById('rmCoilBody').innerHTML = '';
        addRmCoilRow();
        recalcRmSummary();
    };

    window.onRmInvoiceSelect = function(detId) {
        if (!detId) {
            resetRmQcForm();
            return;
        }
        $.getJSON(RM_URL_CTX, { invoice_details_id: detId }, function(res) {
            if (!res || res.status !== 'success' || !res.data) {
                alert((res && res.message) ? res.message : 'Unable to load RM invoice details.');
                return;
            }
            var d = res.data;
            var inv = d.invoice || {};
            var p = d.preset || {};
            var mat = d.material_type || 'GI';
            var dia = parseFloat(d.nominal_dia || 0);

            document.getElementById('rmqc_ctx_bar').style.display = '';
            document.getElementById('ctx_supplier').textContent = inv.supplier_name || '-';
            document.getElementById('ctx_invoice').textContent  = (inv.invoice_no || '-') + (inv.invoice_date ? ' (' + inv.invoice_date + ')' : '');
            document.getElementById('ctx_product').textContent  = inv.product_name || '-';
            document.getElementById('ctx_grade').textContent    = mat + ' • Grade ' + (d.grade_name || '-') + ' • ' + (dia > 0 ? dia.toFixed(2) + ' mm' : '-');
            document.getElementById('ctx_wt').textContent       = parseFloat(inv.net || 0).toFixed(2) + ' Kg';
            document.getElementById('ctx_veh').textContent      = '₹' + parseFloat(inv.price || 0).toFixed(2) + '/Kg' + (inv.vehicle_no ? ' • ' + inv.vehicle_no : '');
            document.getElementById('rmqc_grade_badge').textContent = d.spec_source ? d.spec_source : (mat + ' • Grade ' + (d.grade_name || 'Std') + ' Preset Loaded');

            setVal('rmqc_invoiced_qty_val', parseFloat(inv.net || 0));
            setVal('rmqc_material_type', mat);
            setVal('rmqc_nominal_dia', dia);

            // Highlight/dim Cr & Ni for SS vs GI
            var ssCols = document.querySelectorAll('.rmqc-ss-col');
            ssCols.forEach(function(el){
                if (mat === 'SS') el.classList.remove('rmqc-ss-dim');
                else el.classList.add('rmqc-ss-dim');
            });

            // Fill chemical min/max from DB RM Spec / preset
            setVal('c_min',  p.c_min);  setVal('c_max',  p.c_max);
            setVal('mn_min', p.mn_min); setVal('mn_max', p.mn_max);
            setVal('si_min', p.si_min); setVal('si_max', p.si_max);
            setVal('p_min',  p.p_min);  setVal('p_max',  p.p_max);
            setVal('s_min',  p.s_min);  setVal('s_max',  p.s_max);
            setVal('cr_min', mat === 'SS' ? p.cr_min : ''); setVal('cr_max', mat === 'SS' ? p.cr_max : '');
            setVal('ni_min', mat === 'SS' ? p.ni_min : ''); setVal('ni_max', mat === 'SS' ? p.ni_max : '');

            // Fill physical min/max from DB RM Spec / preset
            if (p.dia_min && p.dia_max) {
                setVal('dia_min', parseFloat(p.dia_min).toFixed(3));
                setVal('dia_max', parseFloat(p.dia_max).toFixed(3));
            } else if (dia > 0) {
                setVal('dia_min', Math.max(0.05, (dia - 0.015)).toFixed(3));
                setVal('dia_max', (dia + 0.015).toFixed(3));
            }
            setVal('uts_min_kgf', p.uts_min);
            setVal('uts_max_kgf', p.uts_max);
            setVal('ovality_max', (p.ovality_max && parseFloat(p.ovality_max) > 0) ? parseFloat(p.ovality_max).toFixed(3) : '0.005');
            setVal('torsion_min', p.torsion);
            setVal('ra_min',      p.ra);
            setVal('zinc_min',    mat === 'SS' ? 0 : p.zinc);
            setVal('bend_min',    p.bend);
            setVal('elong_min',   p.elong);
            if (typeof updateUtsMpaSpecBadge === 'function') updateUtsMpaSpecBadge();

            // Reset coil table cleanly with starter rows matching exact invoiced weight (never exceeds inv.net)
            var tbody = document.getElementById('rmCoilBody');
            tbody.innerHTML = '';
            var pkgCnt = parseInt(inv.package || 0, 10);
            var numRows = (pkgCnt >= 1 && pkgCnt <= 10) ? pkgCnt : 3;
            var invNetVal = parseFloat(inv.net || 0);
            var eachWt = invNetVal > 0 ? (Math.floor((invNetVal / numRows) * 100) / 100) : 0;
            var lastWt = invNetVal > 0 ? +(invNetVal - eachWt * (numRows - 1)).toFixed(2) : 0;
            var specOval = (p.ovality_max && parseFloat(p.ovality_max) > 0) ? parseFloat(p.ovality_max).toFixed(3) : '0.005';
            for (var r = 0; r < numRows; r++) {
                var rowWtStr = invNetVal > 0 ? ((r === numRows - 1) ? lastWt.toFixed(2) : eachWt.toFixed(2)) : '';
                addRmCoilRow({
                    coil_no: 'RM-C' + String(r + 1).padStart(2, '0'),
                    heat_no: inv.lotno || '',
                    coil_weight: rowWtStr,
                    obs_dia: dia > 0 ? dia.toFixed(3) : '',
                    ovality: specOval,
                    surface: mat === 'SS' ? 'Bright OK' : 'Smooth GI OK'
                });
            }
            checkChem();
            recalcRmSummary();
        });
    };

    function getSpecOvalityDefault() {
        var ov = numVal('ovality_max');
        return (ov !== null && ov > 0) ? ov.toFixed(3) : '0.005';
    }

    function refreshRowCopyButtons() {
        document.querySelectorAll('#rmCoilBody tr.rm-coil-row').forEach(function(tr, i){
            var s = tr.querySelector('.rm-sno');
            if (s) s.textContent = i + 1;
            var cp = tr.querySelector('.rmqc-row-cp');
            if (cp) cp.style.visibility = (i === 0) ? 'hidden' : 'visible';
        });
    }

    window.addRmCoilRow = function(pref) {
        pref = pref || {};
        var tbody = document.getElementById('rmCoilBody');
        var idx = tbody.querySelectorAll('tr.rm-coil-row').length + 1;
        var defHeat = pref.heat_no || (document.getElementById('rmqc_heat_no') ? document.getElementById('rmqc_heat_no').value : '');
        var defDia  = pref.obs_dia || (parseFloat(document.getElementById('rmqc_nominal_dia').value || 0) > 0 ? parseFloat(document.getElementById('rmqc_nominal_dia').value).toFixed(3) : '');
        var defOval = (pref.ovality !== undefined && pref.ovality !== '') ? pref.ovality : getSpecOvalityDefault();
        var defSurf = pref.surface || ((document.getElementById('rmqc_material_type').value === 'SS') ? 'Bright OK' : 'Smooth GI OK');
        var cno = pref.coil_no || ('RM-C' + String(idx).padStart(2, '0'));

        var tr = document.createElement('tr');
        tr.className = 'rm-coil-row';
        tr.innerHTML =
            '<td class="text-center rm-sno" style="font-weight:700;">' + idx + '</td>' +
            '<td><input type="text" name="coil_no[]" class="rmqc-cell" value="' + cno + '" required></td>' +
            '<td><input type="text" name="coil_heat[]" class="rmqc-cell rm-heat" value="' + defHeat + '"></td>' +
            '<td><input type="number" step="0.01" name="coil_weight[]" class="rmqc-cell rm-wt" oninput="recalcRmSummary()" value="' + (pref.coil_weight || '') + '"></td>' +
            '<td><input type="number" step="0.001" name="coil_dia[]" class="rmqc-cell rm-dia" oninput="onRmRowCalc(this,\'dia\')" value="' + defDia + '"></td>' +
            '<td><input type="number" step="0.001" name="coil_ovality[]" class="rmqc-cell rm-oval" oninput="checkCoilRow(this.closest(\'tr\'), true)" placeholder="' + getSpecOvalityDefault() + '" value="' + defOval + '"></td>' +
            '<td><input type="number" step="0.01" name="coil_bl_kgf[]" class="rmqc-cell rm-bl" oninput="onRmRowCalc(this,\'bl\')" placeholder="kgf"></td>' +
            '<td><input type="number" step="0.1" name="coil_uts_kgf[]" class="rmqc-cell rm-utsk" oninput="onRmRowCalc(this,\'utsk\')" placeholder="kgf/mm²"></td>' +
            '<td><input type="number" step="0.1" name="coil_uts_mpa[]" class="rmqc-cell rm-utsm" oninput="onRmRowCalc(this,\'utsm\')" placeholder="MPa"></td>' +
            '<td><input type="number" step="1" name="coil_torsion[]" class="rmqc-cell rm-tor" oninput="checkCoilRow(this.closest(\'tr\'), true)"></td>' +
            '<td><input type="number" step="0.1" name="coil_ra[]" class="rmqc-cell rm-ra" oninput="checkCoilRow(this.closest(\'tr\'), true)"></td>' +
            '<td><input type="number" step="0.1" name="coil_zinc[]" class="rmqc-cell rm-zn" oninput="checkCoilRow(this.closest(\'tr\'), true)"></td>' +
            '<td><input type="number" step="1" name="coil_bend[]" class="rmqc-cell rm-bend" oninput="checkCoilRow(this.closest(\'tr\'), true)"></td>' +
            '<td><input type="number" step="0.1" name="coil_elong[]" class="rmqc-cell rm-el" oninput="checkCoilRow(this.closest(\'tr\'), true)"></td>' +
            '<td><select name="coil_wrap[]" class="rmqc-cell rm-wrap" onchange="checkCoilRow(this.closest(\'tr\'), true)"><option value="OK">OK</option><option value="Crack/Peel">Crack/Peel</option><option value="N/A">N/A</option></select></td>' +
            '<td><select name="coil_surface[]" class="rmqc-cell rm-surf" onchange="checkCoilRow(this.closest(\'tr\'), true)">' +
                ['Bright OK','Smooth GI OK','Minor Rust','Scratches','Flaking/Dull','Oil Stain'].map(function(s){
                    return '<option value="'+s+'"'+(s===defSurf?' selected':'')+'>'+s+'</option>';
                }).join('') +
            '</select></td>' +
            '<td><select name="coil_decision[]" class="rmqc-cell rm-dec rmqc-dec-pass" onchange="onDecisionChange(this)">' +
                '<option value="Pass">Pass</option><option value="Deviation">Deviation</option><option value="Reject">Reject</option>' +
            '</select></td>' +
            '<td><input type="text" name="coil_remarks[]" class="rmqc-cell" style="text-align:left;" placeholder="Reason / note"></td>' +
            '<td class="text-center" style="white-space:nowrap;">' +
                '<button type="button" class="rmqc-row-cp" onclick="copyRmRowFromAbove(this)" title="Copy all values from row above (except Coil No.)" style="' + (idx === 1 ? 'visibility:hidden;' : '') + '">&#8679;</button> ' +
                '<button type="button" class="rmqc-row-undo" onclick="undoRmRowCopy(this)" title="Undo last copy &amp; restore original row values">&#8617;</button> ' +
                '<button type="button" onclick="removeRmCoilRow(this)" style="border:none;background:none;color:#dc2626;font-weight:900;cursor:pointer;">&times;</button>' +
            '</td>';
        tbody.appendChild(tr);
        attachRmCellCopyIcons(tr);
        checkCoilRow(tr, false);
        recalcRmSummary();
    };

    window.removeRmCoilRow = function(btn) {
        var tbody = document.getElementById('rmCoilBody');
        if (tbody.querySelectorAll('tr.rm-coil-row').length <= 1) return;
        btn.closest('tr').remove();
        refreshRowCopyButtons();
        recalcRmSummary();
    };

    var RM_COPY_FIELDS = [
        'coil_heat[]','coil_weight[]','coil_dia[]','coil_ovality[]',
        'coil_bl_kgf[]','coil_uts_kgf[]','coil_uts_mpa[]',
        'coil_torsion[]','coil_ra[]','coil_zinc[]','coil_bend[]','coil_elong[]',
        'coil_wrap[]','coil_surface[]','coil_decision[]','coil_remarks[]'
    ];

    function saveRmRowSnapshot(tr) {
        if (!tr) return;
        var snap = {};
        RM_COPY_FIELDS.forEach(function(fn){
            var el = tr.querySelector('[name="' + fn + '"]');
            if (el) snap[fn] = el.value;
        });
        tr._rmPrevSnap = snap;
        var uBtn = tr.querySelector('.rmqc-row-undo');
        if (uBtn) uBtn.style.display = 'inline-block';
    }

    function applySingleCellCopy(curTr, fieldName) {
        if (!curTr || !fieldName || fieldName === 'coil_no[]') return;
        var prevTr = curTr.previousElementSibling;
        if (!prevTr || !prevTr.classList.contains('rm-coil-row')) return;
        var prevEl = prevTr.querySelector('[name="' + fieldName + '"]');
        var curEl  = curTr.querySelector('[name="' + fieldName + '"]');
        if (!prevEl || !curEl) return;

        saveRmRowSnapshot(curTr);
        curEl.value = prevEl.value;
        if (fieldName === 'coil_dia[]') onRmRowCalc(curEl, 'dia');
        else if (fieldName === 'coil_bl_kgf[]') onRmRowCalc(curEl, 'bl');
        else if (fieldName === 'coil_uts_kgf[]') onRmRowCalc(curEl, 'utsk');
        else if (fieldName === 'coil_uts_mpa[]') onRmRowCalc(curEl, 'utsm');
        else if (fieldName === 'coil_decision[]') onDecisionChange(curEl);
        else checkCoilRow(curTr, true);
        recalcRmSummary();
    }

    function attachRmCellCopyIcons(scope) {
        var root = scope || document.getElementById('rmCoilBody');
        if (!root) return;
        var rows = root.classList && root.classList.contains('rm-coil-row') ? [root] : root.querySelectorAll('tr.rm-coil-row');
        rows.forEach(function(tr){
            RM_COPY_FIELDS.forEach(function(fn){
                var inp = tr.querySelector('[name="' + fn + '"]');
                if (!inp) return;
                var td = inp.closest('td');
                if (!td) return;
                td.classList.add('rm-cp-td');
                if (!td.querySelector('.rmqc-cell-cp')) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'rmqc-cell-cp';
                    b.tabIndex = -1;
                    b.innerHTML = '&#8595;';
                    b.title = 'Copy ONLY from upper cell into this cell (Ctrl+D)';
                    b.addEventListener('mousedown', function(ev){ ev.preventDefault(); });
                    b.addEventListener('click', function(ev){
                        ev.preventDefault();
                        ev.stopPropagation();
                        applySingleCellCopy(tr, fn);
                    });
                    td.appendChild(b);
                }
            });
        });
    }

    // Copy ENTIRE row from the row immediately above (all columns EXCEPT Coil No.) with Undo snapshot
    window.copyRmRowFromAbove = function(btn) {
        var curRow = btn.closest('tr.rm-coil-row');
        if (!curRow) return;
        var prevRow = curRow.previousElementSibling;
        if (!prevRow || !prevRow.classList.contains('rm-coil-row')) return;
        saveRmRowSnapshot(curRow);
        RM_COPY_FIELDS.forEach(function(fn){
            var pEl = prevRow.querySelector('[name="' + fn + '"]');
            var cEl = curRow.querySelector('[name="' + fn + '"]');
            if (pEl && cEl) {
                cEl.value = pEl.value;
                if (fn === 'coil_decision[]') onDecisionChange(cEl);
            }
        });
        checkCoilRow(curRow, false);
        recalcRmSummary();
    };

    // Undo last row/cell copy and restore the row's exact original values
    window.undoRmRowCopy = function(btn) {
        var curRow = btn.closest('tr.rm-coil-row');
        if (!curRow || !curRow._rmPrevSnap) return;
        var snap = curRow._rmPrevSnap;
        RM_COPY_FIELDS.forEach(function(fn){
            var cEl = curRow.querySelector('[name="' + fn + '"]');
            if (cEl && Object.prototype.hasOwnProperty.call(snap, fn)) {
                cEl.value = snap[fn];
                if (fn === 'coil_decision[]') onDecisionChange(cEl);
            }
        });
        delete curRow._rmPrevSnap;
        btn.style.display = 'none';
        checkCoilRow(curRow, false);
        recalcRmSummary();
    };

    // Keyboard shortcut: Ctrl+D in any cell (except Coil No.) copies ONLY from the exact cell right above it!
    var rmTbl = document.getElementById('rmCoilTable');
    if (rmTbl) {
        rmTbl.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 'd' || e.key === 'D')) {
                var target = e.target;
                if (!target || !target.name || target.name === 'coil_no[]') return;
                var curTr = target.closest('tr.rm-coil-row');
                if (!curTr || !curTr.previousElementSibling) return;
                e.preventDefault();
                applySingleCellCopy(curTr, target.name);
            }
        });
    }
    attachRmCellCopyIcons();

    window.copyHeatToCoils = function() {
        var h = document.getElementById('rmqc_heat_no').value.trim();
        document.querySelectorAll('#rmCoilBody .rm-heat').forEach(function(el){ el.value = h; });
    };

    window.copyFirstRmCoilReadingsToAll = function() {
        var rows = document.querySelectorAll('#rmCoilBody tr.rm-coil-row');
        if (rows.length < 2) return;
        var r1 = rows[0];
        var getV = function(sel) { var el = r1.querySelector(sel); return el ? el.value : ''; };
        var fields = [
            { sel: '.rm-dia',  val: getV('.rm-dia') },
            { sel: 'input[name="coil_ovality[]"]', val: getV('input[name="coil_ovality[]"]') },
            { sel: '.rm-bl',   val: getV('.rm-bl') },
            { sel: '.rm-utsk', val: getV('.rm-utsk') },
            { sel: '.rm-utsm', val: getV('.rm-utsm') },
            { sel: '.rm-tor',  val: getV('.rm-tor') },
            { sel: '.rm-ra',   val: getV('.rm-ra') },
            { sel: '.rm-zn',   val: getV('.rm-zn') },
            { sel: '.rm-bend', val: getV('.rm-bend') },
            { sel: '.rm-el',   val: getV('.rm-el') },
            { sel: '.rm-wrap', val: getV('.rm-wrap') },
            { sel: '.rm-surf', val: getV('.rm-surf') }
        ];
        var heat1 = getV('.rm-heat');
        var wt1   = getV('.rm-wt');
        for (var i = 1; i < rows.length; i++) {
            var tr = rows[i];
            var hEl = tr.querySelector('.rm-heat');
            if (hEl && !hEl.value && heat1) hEl.value = heat1;
            var wEl = tr.querySelector('.rm-wt');
            if (wEl && !wEl.value && wt1) wEl.value = wt1;
            fields.forEach(function(f) {
                if (f.val !== '') {
                    var el = tr.querySelector(f.sel);
                    if (el) el.value = f.val;
                }
            });
            checkCoilRow(tr, true);
        }
        recalcRmSummary();
    };

    window.splitInvoicedWeight = function() {
        var invWt = parseFloat(document.getElementById('rmqc_invoiced_qty_val').value || 0);
        var rows = document.querySelectorAll('#rmCoilBody tr.rm-coil-row');
        if (invWt <= 0 || rows.length === 0) return;
        var each = Math.floor((invWt / rows.length) * 100) / 100;
        var rem = +(invWt - each * (rows.length - 1)).toFixed(2);
        rows.forEach(function(tr, idx){
            var inp = tr.querySelector('.rm-wt');
            if (inp) inp.value = (idx === rows.length - 1) ? rem.toFixed(2) : each.toFixed(2);
        });
        recalcRmSummary();
    };

    // 2-Way Live Formula: Dia + BL (kgf) <-> UTS (kgf/mm²) <-> UTS (MPa)
    window.onRmRowCalc = function(inp, src) {
        var tr = inp.closest('tr');
        var dEl = tr.querySelector('.rm-dia');
        var bEl = tr.querySelector('.rm-bl');
        var kEl = tr.querySelector('.rm-utsk');
        var mEl = tr.querySelector('.rm-utsm');

        var d = parseFloat(dEl.value || 0);
        var area = (d > 0) ? (Math.PI * d * d / 4.0) : 0;

        if (src === 'bl') {
            var bl = parseFloat(bEl.value || 0);
            if (bl > 0 && area > 0) {
                var uk = bl / area;
                kEl.value = uk.toFixed(2);
                mEl.value = (uk * 9.80665).toFixed(1);
            }
        } else if (src === 'utsk') {
            var uk2 = parseFloat(kEl.value || 0);
            if (uk2 > 0) {
                mEl.value = (uk2 * 9.80665).toFixed(1);
                if (area > 0) bEl.value = (uk2 * area).toFixed(2);
            }
        } else if (src === 'utsm') {
            var um = parseFloat(mEl.value || 0);
            if (um > 0) {
                var uk3 = um / 9.80665;
                kEl.value = uk3.toFixed(2);
                if (area > 0) bEl.value = (uk3 * area).toFixed(2);
            }
        } else if (src === 'dia') {
            var bl2 = parseFloat(bEl.value || 0);
            var uk4 = parseFloat(kEl.value || 0);
            if (bl2 > 0 && area > 0) {
                var ukNew = bl2 / area;
                kEl.value = ukNew.toFixed(2);
                mEl.value = (ukNew * 9.80665).toFixed(1);
            } else if (uk4 > 0 && area > 0) {
                bEl.value = (uk4 * area).toFixed(2);
            }
        }
        checkCoilRow(tr, true);
    };

    window.checkChem = function(autoSetStatus) {
        var els = ['c','mn','si','p','s','cr','ni'];
        var anyBad = false, anyObs = false;
        els.forEach(function(k){
            var obsEl = document.getElementById(k + '_obs');
            if (!obsEl) return;
            obsEl.classList.remove('rmqc-cell-ok', 'rmqc-cell-bad');
            obsEl.title = '';
            if (obsEl.value === '') return;
            var v = parseFloat(obsEl.value);
            if (isNaN(v)) return;
            anyObs = true;
            var mn = numVal(k + '_min');
            var mx = numVal(k + '_max');
            if (mn === null && mx === null) return;
            var ok = true;
            if (mn !== null && v < mn) ok = false;
            if (mx !== null && mx > 0 && v > mx) ok = false;
            obsEl.classList.add(ok ? 'rmqc-cell-ok' : 'rmqc-cell-bad');
            obsEl.title = ok
                ? ('Within TC Spec (' + (mn !== null ? mn : '0') + ' – ' + (mx !== null ? mx : '∞') + '%)')
                : ('OUT OF SPEC! Allowed: ' + (mn !== null ? mn : '0') + ' – ' + (mx !== null ? mx : '∞') + '%');
            if (!ok) anyBad = true;
        });
        var sel = document.getElementById('rmqc_chem_status');
        if (sel && anyObs && autoSetStatus !== false) {
            sel.value = anyBad ? 'Fail' : 'Pass';
        }
    };

    window.checkCoilRow = function(tr, autoDecision) {
        if (!tr) return false;
        var hasFail = false;
        var chkRange = function(sel, mn, mx, unitLabel) {
            var el = tr.querySelector(sel);
            if (!el) return;
            el.classList.remove('rmqc-cell-ok', 'rmqc-cell-bad');
            el.title = '';
            if (el.value === '') return;
            var v = parseFloat(el.value);
            if (isNaN(v)) return;
            var ok = true;
            if (mn !== null && mn > 0 && v < mn) ok = false;
            if (mx !== null && mx > 0 && v > mx) ok = false;
            if ((mn !== null && mn > 0) || (mx !== null && mx > 0)) {
                el.classList.add(ok ? 'rmqc-cell-ok' : 'rmqc-cell-bad');
                var rng = ((mn !== null && mn > 0) ? mn : '0') + ' – ' + ((mx !== null && mx > 0) ? mx : '∞') + (unitLabel ? (' ' + unitLabel) : '');
                el.title = ok ? ('Within Spec (' + rng + ')') : ('OUT OF SPEC! Allowed: ' + rng);
                if (!ok) hasFail = true;
            }
        };

        var utsMinK = numVal('uts_min_kgf');
        var utsMaxK = numVal('uts_max_kgf');
        var utsMinM = (utsMinK !== null && utsMinK > 0) ? +(utsMinK * 9.80665).toFixed(1) : null;
        var utsMaxM = (utsMaxK !== null && utsMaxK > 0) ? +(utsMaxK * 9.80665).toFixed(1) : null;

        chkRange('.rm-dia',  numVal('dia_min'),     numVal('dia_max'),     'mm');
        chkRange('.rm-oval', null,                  numVal('ovality_max') || 0.005, 'mm');
        chkRange('.rm-utsk', utsMinK,               utsMaxK,               'kgf/mm²');
        chkRange('.rm-utsm', utsMinM,               utsMaxM,               'MPa');
        chkRange('.rm-tor',  numVal('torsion_min'), null,                  'Turns');
        chkRange('.rm-ra',   numVal('ra_min'),      null,                  '%');
        var znMin = numVal('zinc_min');
        if (znMin !== null && znMin > 0) chkRange('.rm-zn', znMin, null, 'g/m²');
        else {
            var znEl = tr.querySelector('.rm-zn');
            if (znEl) { znEl.classList.remove('rmqc-cell-ok', 'rmqc-cell-bad'); znEl.title = ''; }
        }
        chkRange('.rm-bend', numVal('bend_min'),    null,                  'Bends');
        chkRange('.rm-el',   numVal('elong_min'),   null,                  '%');

        // Visual / Wrap test checks
        var wrapEl = tr.querySelector('.rm-wrap');
        if (wrapEl) {
            wrapEl.classList.remove('rmqc-cell-ok', 'rmqc-cell-bad');
            if (wrapEl.value === 'Crack/Peel') {
                wrapEl.classList.add('rmqc-cell-bad');
                wrapEl.title = 'Wrap test failed (Crack/Peel)';
                hasFail = true;
            } else if (wrapEl.value === 'OK') {
                wrapEl.classList.add('rmqc-cell-ok');
            }
        }
        var surfEl = tr.querySelector('.rm-surf');
        if (surfEl) {
            surfEl.classList.remove('rmqc-cell-ok', 'rmqc-cell-bad');
            if (surfEl.value === 'Minor Rust' || surfEl.value === 'Scratches' || surfEl.value === 'Flaking/Dull') {
                surfEl.classList.add('rmqc-cell-bad');
                surfEl.title = 'Surface defect: ' + surfEl.value;
                hasFail = true;
            } else if (surfEl.value === 'Bright OK' || surfEl.value === 'Smooth GI OK') {
                surfEl.classList.add('rmqc-cell-ok');
            }
        }

        // Auto-select Pass / Reject in this row whenever user edits a value
        if (autoDecision === true) {
            var decSel = tr.querySelector('.rm-dec');
            if (decSel) {
                var targetDec = hasFail ? 'Reject' : 'Pass';
                if (decSel.value !== targetDec) {
                    decSel.value = targetDec;
                    onDecisionChange(decSel);
                }
            }
        }
        return hasFail;
    };

    window.updateUtsMpaSpecBadge = function() {
        var el = document.getElementById('rmqc_uts_mpa_spec');
        if (!el) return;
        var mn = numVal('uts_min_kgf');
        var mx = numVal('uts_max_kgf');
        var mnM = (mn !== null && mn > 0) ? Math.round(mn * 9.80665) : null;
        var mxM = (mx !== null && mx > 0) ? Math.round(mx * 9.80665) : null;
        if (mnM !== null && mxM !== null) el.textContent = mnM + '-' + mxM;
        else if (mnM !== null) el.textContent = '≥ ' + mnM;
        else if (mxM !== null) el.textContent = '≤ ' + mxM;
        else el.textContent = '—';
    };

    window.recheckAllCoils = function(autoDecision) {
        updateUtsMpaSpecBadge();
        var doAuto = (autoDecision === undefined) ? true : autoDecision;
        document.querySelectorAll('#rmCoilBody tr.rm-coil-row').forEach(function(tr){ checkCoilRow(tr, doAuto); });
    };

    window.autoEvalAllCoils = function() {
        recheckAllCoils(true);
    };

    window.onDecisionChange = function(sel) {
        sel.classList.remove('rmqc-dec-pass', 'rmqc-dec-dev', 'rmqc-dec-rej');
        if (sel.value === 'Pass') sel.classList.add('rmqc-dec-pass');
        else if (sel.value === 'Deviation') sel.classList.add('rmqc-dec-dev');
        else sel.classList.add('rmqc-dec-rej');
        recalcRmSummary();
    };

    window.recalcRmSummary = function() {
        var pw = 0, pc = 0, dw = 0, dc = 0, rw = 0, rc = 0;
        document.querySelectorAll('#rmCoilBody tr.rm-coil-row').forEach(function(tr){
            var w = parseFloat((tr.querySelector('.rm-wt') || {}).value || 0) || 0;
            var d = (tr.querySelector('.rm-dec') || {}).value || 'Pass';
            if (d === 'Pass') { pw += w; pc++; }
            else if (d === 'Deviation') { dw += w; dc++; }
            else { rw += w; rc++; }
        });
        var st = pw + dw;
        var tot = pw + dw + rw;
        var inv = parseFloat(document.getElementById('rmqc_invoiced_qty_val').value || 0);

        document.getElementById('sum_pass_wt').textContent  = pw.toFixed(2) + ' Kg';
        document.getElementById('sum_pass_cnt').textContent = pc + ' Coil(s) Accepted';
        document.getElementById('sum_dev_wt').textContent   = dw.toFixed(2) + ' Kg';
        document.getElementById('sum_dev_cnt').textContent  = dc + ' Coil(s) Under Watch';
        document.getElementById('sum_rej_wt').textContent   = rw.toFixed(2) + ' Kg';
        document.getElementById('sum_rej_cnt').textContent  = rc + ' Coil(s) Held for Return';
        document.getElementById('sum_store_wt').textContent = st.toFixed(2) + ' Kg';
        var totWtEl = document.getElementById('sum_total_wt');
        var totBoxEl = document.getElementById('sum_total_box');
        if (totWtEl) totWtEl.textContent = tot.toFixed(2) + ' Kg';

        var diffEl = document.getElementById('sum_vs_inv');
        var diffTxt = 'Invoiced: ' + inv.toFixed(2) + ' Kg';
        var isMismatch = false;
        if (inv > 0) {
            var diff = +(tot - inv).toFixed(2);
            if (diff > 0) {
                isMismatch = true;
                diffTxt = 'Invoiced: ' + inv.toFixed(2) + ' Kg • Over by +' + diff.toFixed(2) + ' Kg!';
            } else if (diff < 0) {
                isMismatch = true;
                diffTxt = 'Invoiced: ' + inv.toFixed(2) + ' Kg • Short by ' + diff.toFixed(2) + ' Kg!';
            } else {
                diffTxt = 'Invoiced: ' + inv.toFixed(2) + ' Kg • Exact Match ✓';
            }
        }
        if (diffEl) {
            diffEl.innerHTML = diffTxt + (isMismatch ? ' <button type="button" onclick="splitInvoicedWeight()" style="margin-left:4px;padding:1px 6px;font-size:10px;font-weight:800;border-radius:4px;border:1px solid #dc2626;background:#fee2e2;color:#b91c1c;cursor:pointer;">Re-Split Wt</button>' : '');
            diffEl.style.color = isMismatch ? '#dc2626' : '#16a34a';
            diffEl.style.fontWeight = '800';
        }
        if (totWtEl) totWtEl.style.color = isMismatch ? '#dc2626' : '#16a34a';
        if (totBoxEl) totBoxEl.style.borderLeftColor = isMismatch ? '#dc2626' : '#16a34a';
    };

    window.saveRmQcForm = function(e) {
        e.preventDefault();
        var invWt = parseFloat(document.getElementById('rmqc_invoiced_qty_val').value || 0);
        var totWt = 0;
        document.querySelectorAll('#rmCoilBody tr.rm-coil-row .rm-wt').forEach(function(el){
            totWt += (parseFloat(el.value || 0) || 0);
        });
        if (invWt > 0 && Math.abs(+(totWt - invWt).toFixed(2)) > 0) {
            var df = +(totWt - invWt).toFixed(2);
            alert('Total Inspected Qty (Pass + Deviation + Reject = ' + totWt.toFixed(2) + ' Kg) MUST exactly equal Invoiced Net Wt (' + invWt.toFixed(2) + ' Kg).\n\nCurrent Difference: ' + (df > 0 ? '+' : '') + df.toFixed(2) + ' Kg.\nNeither less nor more can be saved. Please add/adjust coils or click "Re-Split Wt".');
            return false;
        }
        var btn = document.getElementById('rmqcSaveBtn');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Saving & Syncing Store...';
        $.ajax({
            url: RM_URL_SAVE,
            type: 'POST',
            data: $('#rmQcForm').serialize(),
            dataType: 'json',
            success: function(res) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                if (res && res.status === 'success') {
                    if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                    alert(res.message);
                    showPage('Qc/rm_qc_list');
                } else {
                    alert((res && res.message) ? res.message : 'Failed to save Incoming RM QC.');
                }
            },
            error: function(xhr) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
                alert('Server error while saving Incoming RM QC.');
            }
        });
        return false;
    };

    // Init (auto-select if only 1 pending RM invoice line exists!)
    if (!IS_EDIT_MODE) {
        var invSel = document.getElementById('rmqc_inv_det_id');
        var validInvOpts = invSel ? Array.prototype.filter.call(invSel.options, function(o){ return o.value !== ''; }) : [];
        if (PREFILL_DET > 0) {
            onRmInvoiceSelect(PREFILL_DET);
        } else if (validInvOpts.length === 1) {
            invSel.value = validInvOpts[0].value;
            onRmInvoiceSelect(validInvOpts[0].value);
        } else if (document.querySelectorAll('#rmCoilBody tr.rm-coil-row').length === 0) {
            addRmCoilRow();
        }
    } else {
        var matNow = document.getElementById('rmqc_material_type').value;
        document.querySelectorAll('.rmqc-ss-col').forEach(function(el){
            if (matNow === 'SS') el.classList.remove('rmqc-ss-dim');
            else el.classList.add('rmqc-ss-dim');
        });
        checkChem(false);
        recheckAllCoils(false);
    }
    recalcRmSummary();
})();
</script>
