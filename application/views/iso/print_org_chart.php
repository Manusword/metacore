<?php
$comp = isset($company) && is_array($company) ? $company : array();
$comp_name = strtoupper(trim((string)($comp['full_name'] ?? ($comp['name'] ?? 'METALCORE INDUSTRIES'))));
$comp_logo = !empty($comp['logo_url']) ? $comp['logo_url'] : '';
$doc_no = !empty($doc['doc_no']) ? $doc['doc_no'] : 'MCI-QMS-ORG-01';
$rev_no = !empty($rev_no) ? $rev_no : (isset($doc['rev_no']) && $doc['rev_no'] !== '' ? $doc['rev_no'] : '00');
$emps   = isset($employees) && is_array($employees) ? $employees : array();
$hist   = isset($history) && is_array($history) ? $history : array();
$cur_id = intval($loaded_id ?? 0);

// Build default initial chart from live employees if no saved chart exists
$dept_buckets = array(
    array('key'=>'Production', 'title'=>'PRODUCTION',       'color'=>'#e37209', 'resp'=>'Planning, Stranding, Closing & OEE', 'people'=>array()),
    array('key'=>'Quality',    'title'=>'QUALITY (QC)',     'color'=>'#0284c7', 'resp'=>'RM QC, Spool Test, TC & PDIR',      'people'=>array()),
    array('key'=>'Store',      'title'=>'STORE & PURCHASE', 'color'=>'#0d9488', 'resp'=>'RM Receipt, FIFO Stock & POs',      'people'=>array()),
    array('key'=>'Dispatch',   'title'=>'SALES & DISPATCH', 'color'=>'#16a34a', 'resp'=>'Orders, Packing & On-Time Dispatch','people'=>array()),
    array('key'=>'Maint',      'title'=>'MAINTENANCE',      'color'=>'#d97706', 'resp'=>'Breakdowns, TPM, PM & Utilities',   'people'=>array()),
    array('key'=>'Admin',      'title'=>'HR & ACCOUNTS',    'color'=>'#7c3aed', 'resp'=>'Attendance, Payroll, GST & Billing','people'=>array()),
);
$idx_map = array('Production'=>0,'Quality'=>1,'Store'=>2,'Dispatch'=>3,'Maint'=>4,'Admin'=>5);
foreach ($emps as $em) {
    $nm = trim((string)($em['full_name'] ?? ''));
    if ($nm === '' || strcasecmp($nm, 'Admin') === 0 || stripos($nm, 'Manu Sharma') !== false) continue;
    $d = strtolower(trim(($em['dept'] ?? '') . ' ' . ($em['role'] ?? '')));
    $b = 'Production';
    if (strpos($d, 'qc') !== false || strpos($d, 'qual') !== false) $b = 'Quality';
    elseif (strpos($d, 'store') !== false || strpos($d, 'purch') !== false) $b = 'Store';
    elseif (strpos($d, 'disp') !== false || strpos($d, 'sale') !== false || strpos($d, 'pack') !== false) $b = 'Dispatch';
    elseif (strpos($d, 'maint') !== false || strpos($d, 'elect') !== false) $b = 'Maint';
    elseif (strpos($d, 'hr') !== false || strpos($d, 'acc') !== false || strpos($d, 'office') !== false) $b = 'Admin';
    $dept_buckets[$idx_map[$b]]['people'][] = array('name' => $nm, 'role' => trim((string)($em['role'] ?: 'Staff')));
}

$default_roles = array(
    array('pos'=>'Managing Director / Admin (Manu Sharma)', 'rep'=>'— (Top Mgmt)', 'resp'=>'Overall business management, Quality Policy & Objectives approval, Management Review Meetings (MRM), PO approval, resource allocation & QMS authority.'),
    array('pos'=>'Production / QMS Manager',                'rep'=>'MD / Director','resp'=>'Production planning, machine allocation, OEE / Takt / Cycle / Lead Time monitoring, scrap control, rewinding check sheets & ISO 9001 QMS implementation.'),
    array('pos'=>'Quality Inspector (QC)',                  'rep'=>'MD / QMS Mgr', 'resp'=>'Incoming RM QC inspection (SS/GI wire), in-process checks, final spool testing (UTM / Micrometer / Zinc), Test Certificate (TC), PDIR release, NC & calibration tracking.'),
    array('pos'=>'Store & Purchase In-Charge',              'rep'=>'MD / Director','resp'=>'Raw material receipt & weighment, FIFO stock management, daily wire issue to stranding, RGP/NRGP gate pass register, PO indents & supplier evaluation.'),
    array('pos'=>'Sales & Dispatch In-Charge',              'rep'=>'MD / Director','resp'=>'Customer order schedule coordination, quotations & PI, packing/reel labeling, on-time dispatch (OTD), invoice/e-way bill & customer feedback collection.'),
    array('pos'=>'Maintenance & Electrical',                'rep'=>'MD / Prod Mgr','resp'=>'Machine breakdown repair, TPM & preventive maintenance (PM), daily meter / EB bill reading, AMC vendor coordination & plant safety/utility upkeep.'),
    array('pos'=>'Operators & Helpers',                     'rep'=>'Prod Supv.',   'resp'=>'Safe machine operation per Work Instructions (WI), daily machine check sheets (Shift A & B), spool/die changeovers, housekeeping (5S) & PPE compliance.'),
    array('pos'=>'HR & Accounts',                           'rep'=>'MD / Director','resp'=>'Employee onboarding, attendance & payroll, training records, GST/accounting vouchers, AR/AP ageing, bank reconciliation & audit trail.'),
);

$default_chart = array(
    'md' => array(
        'role' => 'Managing Director (MD) / Admin',
        'name' => 'MANU SHARMA',
        'sub'  => 'Top Management • Policy, Strategy & QMS Authority',
    ),
    'branches' => $dept_buckets,
    'roles'    => $default_roles,
);

$init_chart = (!empty($saved_chart) && !empty($saved_chart['branches'])) ? $saved_chart : $default_chart;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title><?php echo htmlspecialchars($doc_no . ' — Interactive Organization Chart'); ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; padding: 0; background: #cbd5e1; font-family: 'Segoe UI', Arial, sans-serif; color: #0f172a; }
    .toolbar { background: #0f172a; color: #fff; padding: 8px 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; position: sticky; top: 0; z-index: 200; }
    .toolbar input { padding: 4px 8px; border-radius: 4px; border: 1px solid #475569; background: #1e293b; color: #fff; font-size: 11px; }
    .toolbar button { background: #e37209; color: #fff; border: none; border-radius: 5px; padding: 5px 11px; font-weight: 700; cursor: pointer; font-size: 11.5px; }
    .page {
        width: 297mm; min-height: 200mm; margin: 12px auto; background: #fff; padding: 9mm 10mm;
        box-shadow: 0 4px 18px rgba(0,0,0,0.22);
        display: flex; flex-direction: column;
        page-break-after: always;
    }
    .page:last-of-type { page-break-after: auto; }
    .top-hdr { display: flex; align-items: center; gap: 12px; border-bottom: 2.5px solid #0f172a; padding-bottom: 7px; margin-bottom: 14px; }

    .org-canvas { text-align: center; padding: 4px 0 10px; flex: 1; }
    .md-box {
        display: inline-block; background: #fff7ed; color: #0f172a;
        border: 2.5px solid #e37209; border-radius: 8px;
        padding: 10px 30px; min-width: 270px; cursor: pointer;
        box-shadow: 0 3px 10px rgba(227,114,9,0.14); transition: transform .12s;
    }
    .md-box:hover { transform: translateY(-1px); box-shadow: 0 5px 14px rgba(227,114,9,0.26); }
    .md-box .role { font-size: 10px; letter-spacing: 1px; color: #c2410c; font-weight: 800; text-transform: uppercase; }
    .md-box .name { font-size: 18px; font-weight: 900; margin: 2px 0; color: #0f172a; }
    .md-box .sub  { font-size: 9.5px; color: #475569; }

    .stem-down { width: 2.5px; height: 22px; background: #334155; margin: 0 auto; }
    .branches-wrap { position: relative; padding-top: 20px; }
    .branches-wrap::before {
        content: ''; position: absolute; top: 0; left: 8%; right: 8%;
        height: 2.5px; background: #334155;
    }
    .branches-grid { display: grid; gap: 10px; align-items: start; }
    .branch { position: relative; padding-top: 0; }
    .branch::before {
        content: ''; position: absolute; top: -20px; left: 50%; transform: translateX(-50%);
        width: 2.5px; height: 20px; background: #334155;
    }
    .dept-box {
        border: 2px solid #334155; border-radius: 7px; overflow: hidden;
        background: #ffffff; text-align: center; transition: border-color .15s, box-shadow .15s;
    }
    .dept-box.drag-over { border-color: #e37209 !important; box-shadow: 0 0 0 3px rgba(227,114,9,0.28); background: #fff7ed; }
    .dept-hdr {
        color: #fff; font-size: 10px; font-weight: 800; padding: 6px 5px;
        letter-spacing: 0.4px; cursor: grab; position: relative;
    }
    .dept-hdr .dept-actions {
        position: absolute; right: 3px; top: 3px; display: none; gap: 2px;
    }
    .dept-box:hover .dept-hdr .dept-actions { display: inline-flex; }
    .mini-ic {
        border: none; background: rgba(0,0,0,0.35); color: #fff; border-radius: 3px;
        font-size: 9px; padding: 1px 4px; cursor: pointer; font-weight: 800;
    }
    .mini-ic:hover { background: #000; }
    .dept-resp {
        font-size: 8.5px; color: #475569; padding: 4px 6px; cursor: pointer;
        background: #f8fafc; border-bottom: 1px solid #cbd5e1; line-height: 1.25; min-height: 26px;
    }
    .emp-stack { padding: 6px 5px; display: flex; flex-direction: column; gap: 5px; min-height: 46px; }
    .emp-box {
        border: 1.2px solid #94a3b8; border-radius: 4px; padding: 4px 16px 4px 5px;
        background: #fff; font-size: 9.2px; line-height: 1.25;
        position: relative; cursor: grab; transition: border-color .12s, background .12s;
    }
    .emp-box:hover { border-color: #e37209; background: #fffbeb; }
    .emp-box.dragging { opacity: 0.4; }
    .emp-box strong { display: block; color: #0f172a; font-size: 9.5px; }
    .emp-box small { color: #0369a1; font-weight: 700; font-size: 8.2px; }
    .emp-del {
        display: none; position: absolute; right: 2px; top: 2px;
        border: none; background: #fee2e2; color: #b91c1c; border-radius: 3px;
        width: 14px; height: 14px; line-height: 12px; font-size: 10px; font-weight: 900;
        cursor: pointer; padding: 0;
    }
    .emp-box:hover .emp-del { display: block; }
    .emp-empty { font-size: 8.5px; color: #94a3b8; font-style: italic; padding: 6px 2px; }
    .add-emp-btn {
        margin: 0 5px 5px; padding: 3px 6px; border-radius: 4px;
        border: 1px dashed #94a3b8; background: #f8fafc; color: #334155;
        font-size: 9px; font-weight: 800; cursor: pointer;
    }
    .add-emp-btn:hover { border-color: #e37209; color: #e37209; background: #fff7ed; }

    .sig-row { margin-top: auto; padding-top: 22px; display: flex; justify-content: space-between; font-size: 10px; font-weight: 700; }
    .sig-box { width: 28%; border-top: 1.2px solid #0f172a; padding-top: 4px; text-align: center; }
    table.roles-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-top: 6px; }
    table.roles-tbl th, table.roles-tbl td { border: 1px solid #334155; padding: 6px 8px; vertical-align: top; }
    table.roles-tbl th { background: #f1f5f9; text-align: left; font-weight: 800; }
    .rt-inp { width: 100%; border: none; background: transparent; font: inherit; color: #0f172a; outline: none; resize: vertical; }
    .rt-inp:focus { background: #fffbeb; outline: 1px dashed #e37209; }

    /* Modal */
    .org-modal-bg {
        display: none; position: fixed; inset: 0; z-index: 9999;
        background: rgba(15,23,42,0.55); align-items: center; justify-content: center;
    }
    .org-modal {
        background: #fff; border-radius: 10px; width: 94%; max-width: 430px; padding: 16px 18px;
        box-shadow: 0 18px 40px rgba(0,0,0,0.35);
    }
    .org-modal h4 { margin: 0 0 12px; font-size: 15px; color: #0f172a; }
    .org-modal label { display: block; font-size: 11px; font-weight: 700; color: #475569; margin: 8px 0 3px; text-transform: uppercase; }
    .org-modal input, .org-modal select {
        width: 100%; height: 34px; padding: 4px 9px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12.5px;
    }

    .hist-box { width: 297mm; margin: 0 auto 28px; background: #fff; border-radius: 8px; padding: 12px 15px; box-shadow: 0 3px 14px rgba(0,0,0,0.16); }
    .hist-tbl { width: 100%; border-collapse: collapse; font-size: 10.5px; margin-top: 8px; }
    .hist-tbl th, .hist-tbl td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; }
    .hist-tbl th { background: #f1f5f9; font-weight: 800; }
    .hist-tbl tr.cur td { background: #fff7ed; font-weight: 700; }

    @page { size: A4 landscape; margin: 5mm; }
    @media print {
        body { background: #fff; }
        .toolbar, .hist-box, .org-modal-bg, .no-print, .add-emp-btn, .emp-del, .dept-actions { display: none !important; }
        .page { margin: 0; box-shadow: none; width: 100%; padding: 3mm; }
        .emp-box { padding-right: 5px; }
    }
</style>
</head>
<body>
<div class="toolbar">
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
        <strong><?php echo htmlspecialchars($doc_no); ?> — Interactive Organization Chart</strong>
        <span style="font-size:11px;color:#cbd5e1;">💡 Drag &amp; Drop cards between departments • Click any card to edit</span>
        <span id="orgStatus" style="font-size:11px;color:#4ade80;font-weight:700;"></span>
    </div>
    <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
        <input id="org_note" placeholder="Change note (optional)..." style="width:165px;">
        <button type="button" style="background:#0284c7;" onclick="openPersonModal(-1, -1)">+ Add Person / Role</button>
        <button type="button" style="background:#0d9488;" onclick="openDeptModal(-1)">+ Add Dept</button>
        <button type="button" style="background:#16a34a;" id="orgSaveBtn" onclick="saveOrgChart()">💾 Save Org Chart</button>
        <button type="button" style="background:#334155;" onclick="document.getElementById('orgHistoryBox').scrollIntoView({behavior:'smooth'})">History (<?php echo count($hist); ?>)</button>
        <button type="button" onclick="window.print()">🖨 Print A4</button>
        <button type="button" style="background:#475569;" onclick="window.close()">Close</button>
    </div>
</div>

<!-- Add/Edit Person Modal -->
<div class="org-modal-bg" id="personModal">
    <div class="org-modal">
        <h4 id="pmTitle">Add / Edit Person &amp; Role</h4>
        <input type="hidden" id="pm_b_idx" value="0">
        <input type="hidden" id="pm_p_idx" value="-1">
        <label>Department</label>
        <select id="pm_dept_sel"></select>
        <label>Quick Pick Active Employee (Optional)</label>
        <select id="pm_emp_pick" onchange="onEmpQuickPick(this)">
            <option value="">-- Or type custom name below --</option>
            <?php foreach ($emps as $e): if (trim((string)$e['full_name']) === '') continue; ?>
                <option value="<?php echo htmlspecialchars($e['full_name']); ?>" data-role="<?php echo htmlspecialchars($e['role']); ?>">
                    <?php echo htmlspecialchars($e['full_name'] . ($e['role'] ? ' — ' . $e['role'] : '')); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label>Person Full Name *</label>
        <input type="text" id="pm_name" placeholder="e.g. Rajesh Kumar">
        <label>Role / Designation *</label>
        <input type="text" id="pm_role" placeholder="e.g. Production Supervisor">
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
            <button type="button" onclick="closePersonModal()" style="padding:6px 13px;border:1px solid #cbd5e1;background:#f8fafc;border-radius:6px;cursor:pointer;font-weight:700;">Cancel</button>
            <button type="button" onclick="savePersonModal()" style="padding:6px 15px;border:none;background:#e37209;color:#fff;border-radius:6px;cursor:pointer;font-weight:700;">Apply</button>
        </div>
    </div>
</div>

<!-- Add/Edit Dept or Top MD Modal -->
<div class="org-modal-bg" id="deptModal">
    <div class="org-modal">
        <h4 id="dmTitle">Edit Department</h4>
        <input type="hidden" id="dm_mode" value="dept">
        <input type="hidden" id="dm_idx" value="-1">
        <label id="dmLbl1">Department Title *</label>
        <input type="text" id="dm_val1">
        <label id="dmLbl2">Key Responsibilities / Subtitle *</label>
        <input type="text" id="dm_val2">
        <div id="dmColorWrap">
            <label>Header Color</label>
            <input type="color" id="dm_color" value="#e37209" style="height:36px;padding:2px;">
        </div>
        <div id="dmSubWrap" style="display:none;">
            <label>Authority Line</label>
            <input type="text" id="dm_val3">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
            <button type="button" onclick="document.getElementById('deptModal').style.display='none'" style="padding:6px 13px;border:1px solid #cbd5e1;background:#f8fafc;border-radius:6px;cursor:pointer;font-weight:700;">Cancel</button>
            <button type="button" onclick="saveDeptModal()" style="padding:6px 15px;border:none;background:#e37209;color:#fff;border-radius:6px;cursor:pointer;font-weight:700;">Apply</button>
        </div>
    </div>
</div>

<!-- PAGE 1: DRAWN ORG CHART -->
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div>
            <div style="font-size:9.5px;color:#475569;">ORGANIZATION CHART &amp; REPORTING STRUCTURE (ISO 9001:2015 Clause 5.3)</div>
        </div>
        <div style="text-align:right;font-size:9.2px;line-height:1.4;">
            <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?><br>
            <strong>Rev. No.:</strong> <span class="org-rev-lbl"><?php echo htmlspecialchars($rev_no); ?></span> &nbsp;|&nbsp; <strong>Date:</strong> <?php echo date('d-m-Y'); ?>
        </div>
    </div>

    <div class="org-canvas">
        <div class="md-box" onclick="openMdModal()" title="Click to edit Top Management card">
            <div class="role" id="mdRoleDisp"></div>
            <div class="name" id="mdNameDisp"></div>
            <div class="sub" id="mdSubDisp"></div>
        </div>

        <div class="stem-down"></div>

        <div class="branches-wrap">
            <div class="branches-grid" id="branchesGrid"></div>
        </div>
    </div>

    <div class="sig-row">
        <div class="sig-box">Prepared By<br>(QMS Coordinator)</div>
        <div class="sig-box">Reviewed By<br>(Operations Head)</div>
        <div class="sig-box">Approved By<br><span id="mdSigDisp">Managing Director</span></div>
    </div>
</div>

<!-- PAGE 2: ROLES & RESPONSIBILITIES MATRIX -->
<div class="page">
    <div class="top-hdr">
        <?php if ($comp_logo !== ''): ?><img src="<?php echo htmlspecialchars($comp_logo); ?>" alt="Logo" style="max-height:42px;max-width:74px;object-fit:contain;" onerror="this.style.display='none'"><?php endif; ?>
        <div style="flex:1;">
            <div style="font-size:15px;font-weight:900;"><?php echo htmlspecialchars($comp_name); ?></div>
            <div style="font-size:9.5px;color:#475569;">ROLES, RESPONSIBILITIES &amp; AUTHORITIES MATRIX (Page 2 of 2)</div>
        </div>
        <div style="text-align:right;font-size:9.2px;line-height:1.4;">
            <button type="button" class="no-print" onclick="addRoleMatrixRow()" style="background:#0284c7;color:#fff;border:none;border-radius:4px;padding:3px 8px;font-size:10px;font-weight:700;cursor:pointer;margin-bottom:3px;">+ Add Role Row</button><br>
            <strong>Doc No.:</strong> <?php echo htmlspecialchars($doc_no); ?> &nbsp;|&nbsp; <strong>Rev. No.:</strong> <span class="org-rev-lbl"><?php echo htmlspecialchars($rev_no); ?></span>
        </div>
    </div>

    <table class="roles-tbl">
        <thead>
            <tr>
                <th style="width:5%;">S.No.</th>
                <th style="width:24%;">Position / Department</th>
                <th style="width:18%;">Reports To</th>
                <th style="width:48%;">Key Responsibilities &amp; Authorities</th>
                <th class="no-print" style="width:5%;">Act</th>
            </tr>
        </thead>
        <tbody id="rolesMatrixBody"></tbody>
    </table>

    <div class="sig-row">
        <div class="sig-box">Prepared By<br>(QMS Coordinator)</div>
        <div class="sig-box">Reviewed By<br>(Operations Head)</div>
        <div class="sig-box">Approved By<br>(MD / Director)</div>
    </div>
</div>

<!-- Change History Log -->
<div class="hist-box" id="orgHistoryBox">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h4 style="margin:0;font-size:13.5px;color:#0f172a;">📜 Organization Chart Change &amp; Revision History</h4>
        <span style="font-size:11px;color:#64748b;">Drag &amp; drop, additions &amp; edits are versioned on every save</span>
    </div>
    <?php if (empty($hist)): ?>
        <div style="padding:12px 0;font-size:11.5px;color:#64748b;">No saved revisions yet — add/edit/drag cards and click <strong>💾 Save Org Chart</strong> to create Rev 01.</div>
    <?php else: ?>
        <table class="hist-tbl">
            <thead>
                <tr>
                    <th style="width:75px;">Rev No.</th>
                    <th style="width:155px;">Saved Date &amp; Time</th>
                    <th style="width:140px;">Saved By</th>
                    <th>Changes / Revision Summary</th>
                    <th style="width:115px;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($hist as $h): $is_c = (intval($h['id']) === $cur_id); ?>
                    <tr class="<?php echo $is_c ? 'cur' : ''; ?>">
                        <td><strong>Rev <?php echo htmlspecialchars($h['rev_no']); ?></strong></td>
                        <td><?php echo date('d-m-Y h:i A', strtotime($h['saved_at'])); ?></td>
                        <td><?php echo htmlspecialchars($h['saved_by']); ?></td>
                        <td><?php echo htmlspecialchars($h['change_summary']); ?></td>
                        <td>
                            <?php if ($is_c): ?>
                                <span style="color:#16a34a;font-weight:800;">✓ Active View</span>
                            <?php else: ?>
                                <a href="<?php echo site_url('Iso/qms_org_chart?version_id=' . intval($h['id'])); ?>" style="color:#0284c7;font-weight:800;text-decoration:none;">↺ Load Version</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<script>
(function(){
    var CHART = <?php echo json_encode($init_chart); ?>;
    var actionLogs = [];
    var dragPayload = null; // { type: 'person'|'dept', bIdx, pIdx }

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function syncRolesFromDom() {
        var rows = document.querySelectorAll('#rolesMatrixBody tr.rm-row');
        if (!rows.length) return;
        var out = [];
        rows.forEach(function(tr) {
            out.push({
                pos: tr.querySelector('.f-pos').value,
                rep: tr.querySelector('.f-rep').value,
                resp: tr.querySelector('.f-resp').value
            });
        });
        CHART.roles = out;
    }

    window.renderOrgChart = function() {
        document.getElementById('mdRoleDisp').textContent = CHART.md.role || '';
        document.getElementById('mdNameDisp').textContent = CHART.md.name || '';
        document.getElementById('mdSubDisp').textContent  = CHART.md.sub || '';
        document.getElementById('mdSigDisp').textContent  = (CHART.md.name || 'MD') + ' (MD / Director)';

        var grid = document.getElementById('branchesGrid');
        var cnt = Math.max(1, CHART.branches.length);
        grid.style.gridTemplateColumns = 'repeat(' + cnt + ', minmax(0, 1fr))';

        var h = '';
        CHART.branches.forEach(function(bk, bi) {
            var ppl = bk.people || [];
            h += '<div class="branch">';
            h += '  <div class="dept-box" data-bidx="' + bi + '" ondragover="onDeptDragOver(event,this)" ondragleave="onDeptDragLeave(this)" ondrop="onDeptDrop(event,' + bi + ',this)">';
            h += '    <div class="dept-hdr" style="background:' + esc(bk.color || '#334155') + ';" draggable="true" ondragstart="onDeptDragStart(event,' + bi + ')" title="Drag header to reorder department, or click pencil to edit">';
            h += '      <span>' + esc(bk.title) + '</span>';
            h += '      <span class="dept-actions no-print">';
            h += '        <button type="button" class="mini-ic" title="Edit Dept" onclick="event.stopPropagation();openDeptModal(' + bi + ')">&#9998;</button>';
            h += '        <button type="button" class="mini-ic" title="Delete Dept" onclick="event.stopPropagation();deleteDept(' + bi + ')">&times;</button>';
            h += '      </span>';
            h += '    </div>';
            h += '    <div class="dept-resp" onclick="openDeptModal(' + bi + ')" title="Click to edit department scope">' + esc(bk.resp) + '</div>';
            h += '    <div class="emp-stack">';
            if (!ppl.length) {
                h += '<div class="emp-empty">Drop person here or click + Add</div>';
            } else {
                ppl.forEach(function(ep, pi) {
                    h += '<div class="emp-box" draggable="true" ondragstart="onPersonDragStart(event,' + bi + ',' + pi + ')" ondrop="onPersonDropOnCard(event,' + bi + ',' + pi + ')" onclick="openPersonModal(' + bi + ',' + pi + ')" title="Drag to move department, or click to edit">';
                    h += '  <strong>' + esc(ep.name) + '</strong>';
                    h += '  <small>' + esc(ep.role || 'Staff') + '</small>';
                    h += '  <button type="button" class="emp-del no-print" title="Remove" onclick="event.stopPropagation();removePerson(' + bi + ',' + pi + ')">&times;</button>';
                    h += '</div>';
                });
            }
            h += '    </div>';
            h += '    <button type="button" class="add-emp-btn no-print" onclick="openPersonModal(' + bi + ',-1)">+ Add Person</button>';
            h += '  </div>';
            h += '</div>';
        });
        grid.innerHTML = h;

        // Render Page 2 Roles Matrix
        var rb = document.getElementById('rolesMatrixBody');
        var rh = '';
        (CHART.roles || []).forEach(function(r, ri) {
            rh += '<tr class="rm-row">';
            rh += '  <td style="text-align:center;font-weight:800;">' + (ri + 1) + '</td>';
            rh += '  <td><input class="rt-inp f-pos" style="font-weight:700;" value="' + esc(r.pos) + '"></td>';
            rh += '  <td><input class="rt-inp f-rep" value="' + esc(r.rep) + '"></td>';
            rh += '  <td><textarea rows="2" class="rt-inp f-resp">' + esc(r.resp) + '</textarea></td>';
            rh += '  <td class="no-print" style="text-align:center;"><button type="button" onclick="removeRoleMatrixRow(' + ri + ')" style="border:none;background:#fee2e2;color:#b91c1c;border-radius:4px;padding:2px 6px;cursor:pointer;font-weight:800;">&times;</button></td>';
            rh += '</tr>';
        });
        rb.innerHTML = rh;
    };

    /* ---- Drag & Drop ---- */
    window.onPersonDragStart = function(ev, bIdx, pIdx) {
        ev.stopPropagation();
        dragPayload = { type: 'person', bIdx: bIdx, pIdx: pIdx };
        ev.dataTransfer.effectAllowed = 'move';
        ev.currentTarget.classList.add('dragging');
    };
    window.onDeptDragStart = function(ev, bIdx) {
        dragPayload = { type: 'dept', bIdx: bIdx };
        ev.dataTransfer.effectAllowed = 'move';
    };
    window.onDeptDragOver = function(ev, box) {
        if (!dragPayload) return;
        ev.preventDefault();
        box.classList.add('drag-over');
    };
    window.onDeptDragLeave = function(box) {
        box.classList.remove('drag-over');
    };
    window.onPersonDropOnCard = function(ev, targetB, targetP) {
        if (!dragPayload || dragPayload.type !== 'person') return;
        ev.preventDefault();
        ev.stopPropagation();
        syncRolesFromDom();
        var item = CHART.branches[dragPayload.bIdx].people.splice(dragPayload.pIdx, 1)[0];
        CHART.branches[targetB].people.splice(targetP, 0, item);
        actionLogs.push('Moved ' + item.name + ' → ' + CHART.branches[targetB].title);
        dragPayload = null;
        renderOrgChart();
    };
    window.onDeptDrop = function(ev, targetB, box) {
        box.classList.remove('drag-over');
        if (!dragPayload) return;
        ev.preventDefault();
        syncRolesFromDom();
        if (dragPayload.type === 'person') {
            var item = CHART.branches[dragPayload.bIdx].people.splice(dragPayload.pIdx, 1)[0];
            CHART.branches[targetB].people.push(item);
            actionLogs.push('Moved ' + item.name + ' → ' + CHART.branches[targetB].title);
        } else if (dragPayload.type === 'dept' && dragPayload.bIdx !== targetB) {
            var br = CHART.branches.splice(dragPayload.bIdx, 1)[0];
            CHART.branches.splice(targetB, 0, br);
            actionLogs.push('Reordered dept ' + br.title);
        }
        dragPayload = null;
        renderOrgChart();
    };

    /* ---- Person Add / Edit / Delete ---- */
    window.openPersonModal = function(bIdx, pIdx) {
        syncRolesFromDom();
        var sel = document.getElementById('pm_dept_sel');
        sel.innerHTML = CHART.branches.map(function(b, i){
            return '<option value="' + i + '">' + esc(b.title) + '</option>';
        }).join('');
        var targetB = (bIdx >= 0) ? bIdx : 0;
        sel.value = String(targetB);
        document.getElementById('pm_b_idx').value = String(bIdx);
        document.getElementById('pm_p_idx').value = String(pIdx);
        document.getElementById('pm_emp_pick').value = '';
        if (bIdx >= 0 && pIdx >= 0 && CHART.branches[bIdx].people[pIdx]) {
            var p = CHART.branches[bIdx].people[pIdx];
            document.getElementById('pmTitle').textContent = 'Edit Person / Role';
            document.getElementById('pm_name').value = p.name || '';
            document.getElementById('pm_role').value = p.role || '';
        } else {
            document.getElementById('pmTitle').textContent = 'Add Person / Role to Org Chart';
            document.getElementById('pm_name').value = '';
            document.getElementById('pm_role').value = '';
        }
        document.getElementById('personModal').style.display = 'flex';
    };
    window.closePersonModal = function() {
        document.getElementById('personModal').style.display = 'none';
    };
    window.onEmpQuickPick = function(sel) {
        var opt = sel.options[sel.selectedIndex];
        if (!sel.value) return;
        document.getElementById('pm_name').value = sel.value;
        document.getElementById('pm_role').value = opt.getAttribute('data-role') || 'Staff';
    };
    window.savePersonModal = function() {
        var nm = document.getElementById('pm_name').value.trim();
        var rl = document.getElementById('pm_role').value.trim() || 'Staff';
        if (!nm) { alert('Please enter Person Name.'); return; }
        var origB = parseInt(document.getElementById('pm_b_idx').value, 10);
        var origP = parseInt(document.getElementById('pm_p_idx').value, 10);
        var newB  = parseInt(document.getElementById('pm_dept_sel').value, 10) || 0;
        if (origB >= 0 && origP >= 0) {
            CHART.branches[origB].people.splice(origP, 1);
            if (origB === newB) CHART.branches[newB].people.splice(origP, 0, { name: nm, role: rl });
            else CHART.branches[newB].people.push({ name: nm, role: rl });
            actionLogs.push('Updated ' + nm + ' (' + rl + ')');
        } else {
            CHART.branches[newB].people.push({ name: nm, role: rl });
            actionLogs.push('Added ' + nm + ' to ' + CHART.branches[newB].title);
        }
        closePersonModal();
        renderOrgChart();
    };
    window.removePerson = function(bIdx, pIdx) {
        var p = CHART.branches[bIdx].people[pIdx];
        if (!p || !confirm('Remove ' + p.name + ' from ' + CHART.branches[bIdx].title + '?')) return;
        syncRolesFromDom();
        CHART.branches[bIdx].people.splice(pIdx, 1);
        actionLogs.push('Removed ' + p.name + ' from ' + CHART.branches[bIdx].title);
        renderOrgChart();
    };

    /* ---- Top MD & Department Add / Edit / Delete ---- */
    window.openMdModal = function() {
        syncRolesFromDom();
        document.getElementById('dm_mode').value = 'md';
        document.getElementById('dmTitle').textContent = 'Edit Top Management Box';
        document.getElementById('dmLbl1').textContent = 'Top Role / Title *';
        document.getElementById('dmLbl2').textContent = 'Full Name *';
        document.getElementById('dm_val1').value = CHART.md.role || '';
        document.getElementById('dm_val2').value = CHART.md.name || '';
        document.getElementById('dm_val3').value = CHART.md.sub || '';
        document.getElementById('dmColorWrap').style.display = 'none';
        document.getElementById('dmSubWrap').style.display = 'block';
        document.getElementById('deptModal').style.display = 'flex';
    };
    window.openDeptModal = function(bIdx) {
        syncRolesFromDom();
        document.getElementById('dm_mode').value = 'dept';
        document.getElementById('dm_idx').value = String(bIdx);
        document.getElementById('dmLbl1').textContent = 'Department Title *';
        document.getElementById('dmLbl2').textContent = 'Responsibilities Summary *';
        document.getElementById('dmColorWrap').style.display = 'block';
        document.getElementById('dmSubWrap').style.display = 'none';
        if (bIdx >= 0 && CHART.branches[bIdx]) {
            document.getElementById('dmTitle').textContent = 'Edit Department';
            document.getElementById('dm_val1').value = CHART.branches[bIdx].title || '';
            document.getElementById('dm_val2').value = CHART.branches[bIdx].resp || '';
            document.getElementById('dm_color').value = CHART.branches[bIdx].color || '#e37209';
        } else {
            document.getElementById('dmTitle').textContent = 'Add New Department Column';
            document.getElementById('dm_val1').value = '';
            document.getElementById('dm_val2').value = '';
            document.getElementById('dm_color').value = '#0284c7';
        }
        document.getElementById('deptModal').style.display = 'flex';
    };
    window.saveDeptModal = function() {
        var mode = document.getElementById('dm_mode').value;
        var v1 = document.getElementById('dm_val1').value.trim();
        var v2 = document.getElementById('dm_val2').value.trim();
        if (!v1) { alert('Title is required.'); return; }
        if (mode === 'md') {
            CHART.md.role = v1;
            CHART.md.name = v2 || CHART.md.name;
            CHART.md.sub  = document.getElementById('dm_val3').value.trim();
            actionLogs.push('Updated Top Management (' + CHART.md.name + ')');
        } else {
            var idx = parseInt(document.getElementById('dm_idx').value, 10);
            var col = document.getElementById('dm_color').value || '#334155';
            if (idx >= 0 && CHART.branches[idx]) {
                CHART.branches[idx].title = v1;
                CHART.branches[idx].resp  = v2;
                CHART.branches[idx].color = col;
                actionLogs.push('Edited dept ' + v1);
            } else {
                CHART.branches.push({ key: v1, title: v1.toUpperCase(), color: col, resp: v2, people: [] });
                actionLogs.push('Added dept ' + v1.toUpperCase());
            }
        }
        document.getElementById('deptModal').style.display = 'none';
        renderOrgChart();
    };
    window.deleteDept = function(bIdx) {
        if (CHART.branches.length <= 1) { alert('At least one department is required.'); return; }
        if (!confirm('Delete department "' + CHART.branches[bIdx].title + '" and its cards?')) return;
        syncRolesFromDom();
        var rm = CHART.branches.splice(bIdx, 1)[0];
        actionLogs.push('Deleted dept ' + rm.title);
        renderOrgChart();
    };

    window.addRoleMatrixRow = function() {
        syncRolesFromDom();
        CHART.roles.push({ pos: 'New Role / Position', rep: 'MD / Director', resp: 'Enter responsibilities...' });
        actionLogs.push('Added Role Matrix row');
        renderOrgChart();
    };
    window.removeRoleMatrixRow = function(idx) {
        syncRolesFromDom();
        CHART.roles.splice(idx, 1);
        actionLogs.push('Removed Role Matrix row');
        renderOrgChart();
    };

    window.saveOrgChart = function() {
        syncRolesFromDom();
        var userNote = document.getElementById('org_note').value.trim();
        var autoTxt  = actionLogs.slice(0, 5).join('; ');
        var summary  = userNote && autoTxt ? (userNote + ' (' + autoTxt + ')') : (userNote || autoTxt || 'Saved Organization Chart snapshot');

        var btn = document.getElementById('orgSaveBtn');
        var st  = document.getElementById('orgStatus');
        btn.disabled = true;
        st.textContent = 'Saving...';

        var fd = new URLSearchParams();
        fd.append('chart_json', JSON.stringify(CHART));
        fd.append('change_summary', summary);

        fetch('<?php echo site_url("Iso/org_chart_save"); ?>', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: fd.toString()
        }).then(function(r){ return r.json(); }).then(function(res){
            btn.disabled = false;
            if (res && res.status === 'success') {
                st.textContent = '✓ Saved Rev ' + res.rev_no;
                window.location.href = '<?php echo site_url("Iso/qms_org_chart"); ?>';
            } else {
                st.textContent = '';
                alert((res && res.message) ? res.message : 'Unable to save Org Chart.');
            }
        }).catch(function(){
            btn.disabled = false;
            st.textContent = '';
            alert('Network error while saving Org Chart.');
        });
    };

    renderOrgChart();
})();
</script>
<?php $this->load->view('main/print_zoom_bar'); ?>
</body>
</html>
