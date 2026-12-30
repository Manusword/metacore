<?php
$hdr        = !empty($gp['header']) ? $gp['header'] : array();
$edit_items = !empty($gp['items']) ? $gp['items'] : array();
$is_edit    = !empty($hdr['id']);
$ptype      = $is_edit ? $hdr['pass_type'] : (isset($default_type) && $default_type === 'NRGP' ? 'NRGP' : 'RGP');
$v_party_tp = $is_edit ? $hdr['party_type'] : 'Supplier';
$v_sup_id   = $is_edit ? intval($hdr['supplier_id']) : 0;
$v_cust_id  = $is_edit ? intval($hdr['customer_id']) : 0;
$v_is_mc    = $is_edit ? intval($hdr['is_machine_related']) : 0;
$v_mc_id    = $is_edit ? intval($hdr['machine_id']) : 0;
$v_bd_id    = $is_edit ? intval($hdr['breakdown_id']) : 0;
$v_exp_ret  = ($is_edit && !empty($hdr['expected_return_date']) && $hdr['expected_return_date'] !== '0000-00-00')
    ? $hdr['expected_return_date']
    : date('Y-m-d', strtotime('+7 days'));

$sup_map = array();
foreach ($suppliers as $s) {
    $addr = trim(implode(', ', array_filter(array($s['address'], $s['city'], $s['state']))));
    $sup_map[intval($s['id'])] = array(
        'name' => $s['name'], 'address' => $addr, 'gst' => $s['gst_no'],
        'contact' => $s['con_name1'], 'mobile' => $s['con_mob1']
    );
}
$cust_map = array();
foreach ($customers as $c) {
    $addr = trim(implode(', ', array_filter(array($c['address'], $c['city'], $c['state']))));
    $cust_map[intval($c['id'])] = array(
        'name' => $c['name'], 'address' => $addr, 'gst' => $c['gst_no'],
        'contact' => $c['name'], 'mobile' => $c['telphone']
    );
}
$emp_list  = isset($active_employees) && is_array($active_employees) ? $active_employees : array();
$unit_rows = isset($units) && is_array($units) ? $units : array();
$unit_id_to_name = array();
$unit_names = array();
foreach ($unit_rows as $_u) {
    $un = trim((string)($_u['name'] ?? ''));
    if ($un !== '') {
        $unit_id_to_name[intval($_u['unit_id'])] = $un;
        $unit_names[] = $un;
    }
}
if (empty($unit_names)) $unit_names = array('Nos','Kgs','Set','Pcs','Mtr','Roll','Box','Pair');

$prod_map = array();
$prod_list = array();
foreach ($products as $pr) {
    $u_name = isset($unit_id_to_name[intval($pr['unit_id'] ?? 0)]) ? $unit_id_to_name[intval($pr['unit_id'])] : '';
    $prod_map[strtolower(trim($pr['name']))] = array(
        'id' => intval($pr['product_id']), 'hsn' => $pr['hsn_code'], 'type' => $pr['product_type'], 'unit' => $u_name
    );
    $prod_list[] = array(
        'id'   => intval($pr['product_id']),
        'name' => (string)$pr['name'],
        'type' => (string)($pr['product_type'] ?: 'Other'),
        'hsn'  => (string)($pr['hsn_code'] ?: ''),
        'unit' => $u_name,
    );
}
?>
<style>
.gp-wrap { padding: 14px 16px 38px; color: var(--erp-text, #1e293b); }
.gp-top {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
    padding: 14px 18px; border-radius: 12px; margin-bottom: 14px;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
}
.gp-title { font-size: 19px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin: 0; display: flex; align-items: center; flex-wrap: wrap; gap: 9px; }
.gp-sub { font-size: 12px; color: var(--erp-text-muted, #64748b); margin: 3px 0 0; }
.gp-btn {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
    font-size: 12px; font-weight: 700; cursor: pointer; border: 1px solid var(--erp-border-strong, #cbd5e1);
    background: var(--erp-surface-2, #f8fafc); color: var(--erp-text-strong, #1e293b);
}
.gp-btn:hover { border-color: #e37209; color: #e37209; }
.gp-btn-primary { background: #e37209; border-color: #e37209; color: #fff !important; }
.gp-btn-primary:hover { background: #c25e00; }

.gp-mode-bar { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
.gp-mode-card {
    padding: 12px 15px; border-radius: 11px; cursor: pointer;
    background: var(--erp-surface, #fff); border: 2px solid var(--erp-border-strong, #cbd5e1);
    transition: all 0.14s ease;
}
.gp-mode-card.active-rgp  { border-color: #e37209; background: rgba(227,114,9,0.08); }
.gp-mode-card.active-nrgp { border-color: #2563eb; background: rgba(37,99,235,0.08); }
.gp-mode-card .mt { font-size: 14px; font-weight: 900; color: var(--erp-text-strong, #0f172a); }
.gp-mode-card .ms { font-size: 11.5px; color: var(--erp-text-muted, #64748b); margin-top: 2px; }

.gp-card {
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border, #e2e8f0);
    border-radius: 12px; padding: 15px 17px; margin-bottom: 14px;
}
.gp-hd {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
    padding-bottom: 9px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border, #e2e8f0);
}
.gp-hd h4 { margin: 0; font-size: 14px; font-weight: 800; color: var(--erp-text-strong, #0f172a); display: flex; align-items: center; gap: 8px; }
.gp-step { width: 22px; height: 22px; border-radius: 6px; background: #e37209; color: #fff; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
.gp-lbl { font-size: 10.5px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #475569); display: block; margin-bottom: 4px; }
.gp-inp {
    width: 100%; height: 34px; padding: 4px 9px; font-size: 12.5px; border-radius: 7px;
    background: var(--erp-input-bg, #f8fafc); color: var(--erp-text-strong, #0f172a);
    border: 1px solid var(--erp-border-strong, #cbd5e1);
}
html[data-theme="dark"] .gp-inp {
    background: var(--erp-surface-2, #1e293b);
    color: var(--erp-text-strong, #f8fafc);
}
.gp-inp:focus { border-color: #e37209; outline: none; box-shadow: 0 0 0 2px rgba(227,114,9,0.18); }
.gp-mode-badge {
    display: inline-block; float: right; font-size: 10px; font-weight: 800; padding: 2px 8px;
    border-radius: 999px; background: rgba(22,163,74,0.15); color: #15803d;
}
html[data-theme="dark"] .gp-mode-badge { color: #4ade80; }
.gp-mode-card:not(.active-rgp):not(.active-nrgp) .gp-mode-badge { display: none; }
.gp-ewb-warn {
    display: none; font-size: 10px; font-weight: 800; color: #b45309;
    background: rgba(245,158,11,0.16); padding: 1px 6px; border-radius: 4px; margin-left: 5px;
}
html[data-theme="dark"] .gp-ewb-warn { color: #fbbf24; }

.gp-tbl-wrap { overflow-x: auto; border: 1px solid var(--erp-border, #e2e8f0); border-radius: 9px; }
.gp-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
.gp-tbl th {
    background: var(--erp-surface-2, #f1f5f9); color: var(--erp-text-strong, #1e293b);
    font-size: 10px; font-weight: 800; text-transform: uppercase; padding: 8px 6px;
    border-bottom: 1px solid var(--erp-border-strong, #cbd5e1); text-align: left; white-space: nowrap;
}
.gp-tbl td { padding: 6px 5px; border-bottom: 1px solid var(--erp-border, #e2e8f0); vertical-align: top; }
.gp-sum-strip { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-bottom: 12px; }
.gp-sum-box { padding: 10px 13px; border-radius: 9px; background: var(--erp-surface-2, #f8fafc); border: 1px solid var(--erp-border, #e2e8f0); }
.gp-sum-box .k { font-size: 10px; font-weight: 800; text-transform: uppercase; color: var(--erp-text-muted, #64748b); }
.gp-sum-box .v { font-size: 18px; font-weight: 900; color: var(--erp-text-strong, #0f172a); margin-top: 2px; }

.gp-ac-menu {
    display: none; position: fixed; z-index: 10050; max-height: 250px; overflow-y: auto;
    background: var(--erp-surface, #fff); border: 1px solid var(--erp-border-strong, #cbd5e1);
    border-radius: 8px; box-shadow: 0 12px 28px rgba(0,0,0,0.22); min-width: 260px;
}
.gp-ac-item {
    padding: 7px 10px; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 8px;
    border-bottom: 1px solid var(--erp-border, #e2e8f0); font-size: 12px; color: var(--erp-text-strong, #0f172a);
}
.gp-ac-item:last-child { border-bottom: none; }
.gp-ac-item:hover, .gp-ac-item.active { background: rgba(227,114,9,0.13); }
.gp-ac-tag { font-size: 10px; font-weight: 800; padding: 1px 6px; border-radius: 99px; background: var(--erp-surface-2, #f1f5f9); color: #e37209; white-space: nowrap; }
.gp-ac-hint { padding: 6px 10px; font-size: 11px; color: var(--erp-text-muted, #64748b); background: var(--erp-surface-2, #f8fafc); }
</style>

<div class="main-content gp-wrap">
    <div class="gp-top">
        <div>
            <h2 class="gp-title">
                <i class="i-Receipt-4" style="color:#e37209;"></i>
                <span id="gp_page_heading"><?php echo $ptype === 'NRGP' ? 'Non-Returnable Gate Pass (NRGP)' : 'Returnable Gate Pass (RGP)'; ?></span>
                <?php if ($is_edit): ?>
                    <span style="font-size:12px;font-weight:800;padding:3px 10px;border-radius:99px;background:rgba(227,114,9,0.14);color:#e37209;border:1px solid rgba(227,114,9,0.35);">
                        Editing: <?php echo htmlspecialchars($hdr['pass_no']); ?>
                    </span>
                <?php endif; ?>
            </h2>
            <p class="gp-sub">Outward Gate Movement Control &bull; Link Machine &amp; Breakdown &bull; Track RGP Return, Parts Changed &amp; Repair Invoice / Warranty</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="gp-btn gp-btn-primary" onclick="showPage('Gatepass/list_all')">RGP &amp; NRGP Register</button>
            <button type="button" class="gp-btn" onclick="showPage('Welcome/returns_dashboard')">Returns Dashboard</button>
        </div>
    </div>

    <form id="gpForm" onsubmit="return saveGatePass(event);">
        <input type="hidden" name="id" id="gp_id" value="<?php echo $is_edit ? intval($hdr['id']) : 0; ?>">
        <input type="hidden" name="pass_type" id="gp_pass_type" value="<?php echo htmlspecialchars($ptype); ?>">

        <!-- RGP / NRGP Mode Selector -->
        <div class="gp-mode-bar">
            <div class="gp-mode-card <?php echo $ptype === 'RGP' ? 'active-rgp' : ''; ?>" id="mode_card_RGP" onclick="setGpMode('RGP')">
                <span class="gp-mode-badge">✓ Active</span>
                <div class="mt">RGP &mdash; Returnable Gate Pass</div>
                <div class="ms">Item bahar bhej rahe hain aur <strong>wapas aayega</strong> (Machine Repair, Motor Rewinding, Calibration, Job Work, Warranty Repair). Returns Dashboard par live track hoga.</div>
            </div>
            <div class="gp-mode-card <?php echo $ptype === 'NRGP' ? 'active-nrgp' : ''; ?>" id="mode_card_NRGP" onclick="setGpMode('NRGP')">
                <span class="gp-mode-badge">✓ Active</span>
                <div class="mt">NRGP &mdash; Non-Returnable Gate Pass</div>
                <div class="ms">Item bahar ja raha hai aur <strong>wapas nahi aayega</strong> (Scrap Disposal, Sample, Free Replacement, Empty Spools/Drums, Old Dead Asset).</div>
            </div>
        </div>

        <!-- SECTION 1: Pass Header & Party Details -->
        <div class="gp-card">
            <div class="gp-hd">
                <h4><span class="gp-step">1</span> Gate Pass Details &amp; Party (Supplier / Customer / Workshop)</h4>
            </div>
            <div class="row" style="row-gap:10px;">
                <div class="col-md-3 col-6">
                    <label class="gp-lbl">Gate Pass No.</label>
                    <input type="text" name="pass_no" id="gp_pass_no" class="gp-inp" value="<?php echo $is_edit ? htmlspecialchars($hdr['pass_no']) : htmlspecialchars($ptype === 'NRGP' ? $next_nrgp_no : $next_rgp_no); ?>">
                </div>
                <div class="col-md-3 col-6">
                    <label class="gp-lbl">Out Date *</label>
                    <input type="date" name="pass_date" id="gp_pass_date" class="gp-inp" value="<?php echo $is_edit ? htmlspecialchars($hdr['pass_date']) : date('Y-m-d'); ?>" required>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Out Time</label>
                    <input type="time" name="out_time" class="gp-inp" value="<?php echo $is_edit && !empty($hdr['out_time']) ? htmlspecialchars($hdr['out_time']) : date('H:i'); ?>">
                </div>
                <div class="col-md-4 col-12">
                    <label class="gp-lbl">Purpose / Reason Category *</label>
                    <select name="purpose_category" id="gp_purpose" class="gp-inp"></select>
                </div>

                <div class="col-md-3">
                    <label class="gp-lbl">Send To (Party Type) *</label>
                    <select name="party_type" id="gp_party_type" class="gp-inp" onchange="onGpPartyTypeChange()">
                        <option value="Supplier" <?php echo $v_party_tp === 'Supplier' ? 'selected' : ''; ?>>Supplier / Repair Vendor</option>
                        <option value="Customer" <?php echo $v_party_tp === 'Customer' ? 'selected' : ''; ?>>Customer</option>
                        <option value="Vendor / Other" <?php echo $v_party_tp === 'Vendor / Other' ? 'selected' : ''; ?>>Local Workshop / Other Party</option>
                    </select>
                </div>
                <div class="col-md-4" id="gp_sup_wrap" style="<?php echo $v_party_tp === 'Supplier' ? '' : 'display:none;'; ?>">
                    <label class="gp-lbl">Select Supplier *</label>
                    <select name="supplier_id" id="gp_supplier_id" class="gp-inp" onchange="fillPartyFromSelect('Supplier', this.value)">
                        <option value="0">-- Select Supplier --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?php echo intval($s['id']); ?>" <?php echo intval($s['id']) === $v_sup_id ? 'selected' : ''; ?>><?php echo htmlspecialchars($s['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4" id="gp_cust_wrap" style="<?php echo $v_party_tp === 'Customer' ? '' : 'display:none;'; ?>">
                    <label class="gp-lbl">Select Customer *</label>
                    <select name="customer_id" id="gp_customer_id" class="gp-inp" onchange="fillPartyFromSelect('Customer', this.value)">
                        <option value="0">-- Select Customer --</option>
                        <?php foreach ($customers as $c): ?>
                            <option value="<?php echo intval($c['id']); ?>" <?php echo intval($c['id']) === $v_cust_id ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="gp-lbl">Party / Workshop Name *</label>
                    <input type="text" name="party_name" id="gp_party_name" class="gp-inp" placeholder="Auto-filled or enter workshop/vendor name" value="<?php echo $is_edit ? htmlspecialchars($hdr['party_name']) : ''; ?>" required>
                </div>
                <div class="col-md-5">
                    <label class="gp-lbl">Party Address</label>
                    <input type="text" name="party_address" id="gp_party_addr" class="gp-inp" placeholder="Full address" value="<?php echo $is_edit ? htmlspecialchars($hdr['party_address']) : ''; ?>">
                </div>
                <div class="col-md-3">
                    <label class="gp-lbl">Party GSTIN</label>
                    <input type="text" name="party_gst" id="gp_party_gst" class="gp-inp" style="text-transform:uppercase;" placeholder="GSTIN (Optional)" value="<?php echo $is_edit ? htmlspecialchars($hdr['party_gst']) : ''; ?>">
                </div>
                <div class="col-md-2">
                    <label class="gp-lbl">Contact Person</label>
                    <input type="text" name="party_contact" id="gp_party_contact" class="gp-inp" placeholder="Name" value="<?php echo $is_edit ? htmlspecialchars($hdr['party_contact']) : ''; ?>">
                </div>
                <div class="col-md-2">
                    <label class="gp-lbl">Mobile No.</label>
                    <input type="text" name="party_mobile" id="gp_party_mob" class="gp-inp" placeholder="Phone" value="<?php echo $is_edit ? htmlspecialchars($hdr['party_mobile']) : ''; ?>">
                </div>
            </div>
        </div>

        <!-- SECTION 2: Machine & Breakdown Linkage -->
        <div class="gp-card">
            <div class="gp-hd">
                <h4><span class="gp-step">2</span> Machine &amp; Breakdown Connection (Optional)</h4>
                <label style="display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:800;cursor:pointer;margin:0;color:#e37209;">
                    <input type="checkbox" name="is_machine_related" id="gp_is_mc" value="1" <?php echo $v_is_mc ? 'checked' : ''; ?> onchange="toggleMachinePanel()" style="width:16px;height:16px;accent-color:#e37209;">
                    Yeh item kisi Factory Machine / Breakdown se related hai?
                </label>
            </div>
            <div id="gp_mc_panel" style="<?php echo $v_is_mc ? '' : 'display:none;'; ?>">
                <div class="row" style="row-gap:10px;">
                    <div class="col-md-4">
                        <label class="gp-lbl">Select Machine *</label>
                        <select name="machine_id" id="gp_machine_id" class="gp-inp" onchange="loadMachineBreakdowns(this.value, 0)">
                            <option value="0">-- Select Factory Machine --</option>
                            <?php foreach ($machines as $m): ?>
                                <option value="<?php echo intval($m['mc_id']); ?>" <?php echo intval($m['mc_id']) === $v_mc_id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($m['name'] . ($m['machine_code'] ? ' [' . $m['machine_code'] . ']' : '') . ' • ' . $m['status']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="gp-lbl">Link to Machine Breakdown Entry (maint_problem)</label>
                        <select name="breakdown_id" id="gp_breakdown_id" class="gp-inp" onchange="onBreakdownPicked()">
                            <option value="0">-- No Breakdown Linked (General / Preventive Maintenance) --</option>
                        </select>
                        <div id="gp_bd_hint" style="font-size:11px;color:var(--erp-text-muted,#64748b);margin-top:3px;">
                            Agar is machine ka breakdown open ya recent hai to yahan auto-load ho jayega. RGP return hone par repair / part change summary breakdown me bhi update ho jayegi.
                        </div>
                    </div>
                </div>
            </div>
            <div id="gp_mc_off_hint" style="font-size:12px;color:var(--erp-text-muted,#64748b);<?php echo $v_is_mc ? 'display:none;' : ''; ?>">
                Check box tick karein agar bheja ja raha motor, gearbox, bearing housing, die, ya spare part kisi specific machine / breakdown ka hai.
            </div>
        </div>

        <!-- SECTION 3: Outgoing Items Table -->
        <div class="gp-card">
            <div class="gp-hd">
                <h4><span class="gp-step">3</span> Outgoing Items, Fault &amp; Work Scope</h4>
                <button type="button" class="gp-btn gp-btn-primary" onclick="addGpItemRow()">+ Add Item Row</button>
            </div>

            <datalist id="gp_products_dl">
                <?php foreach ($products as $pr): ?>
                    <option value="<?php echo htmlspecialchars($pr['name']); ?>"></option>
                <?php endforeach; ?>
            </datalist>

            <div class="gp-tbl-wrap">
                <table class="gp-tbl">
                    <thead>
                        <tr>
                            <th style="width:28px;">#</th>
                            <th style="min-width:115px;">Source</th>
                            <th style="min-width:190px;">Item / Part Description *</th>
                            <th style="min-width:110px;">Serial / Asset No.</th>
                            <th style="width:72px;">Qty *</th>
                            <th style="width:74px;">Unit</th>
                            <th style="width:78px;">Wt (Kg)</th>
                            <th style="width:92px;">Est. Val (₹)</th>
                            <th class="rgp-only-col" style="min-width:155px;<?php echo $ptype === 'NRGP' ? 'display:none;' : ''; ?>">Kya Kharab Hai (Fault)</th>
                            <th class="rgp-only-col" style="min-width:155px;<?php echo $ptype === 'NRGP' ? 'display:none;' : ''; ?>">Kya Work Hona Hai</th>
                            <th class="rgp-only-col" style="min-width:145px;<?php echo $ptype === 'NRGP' ? 'display:none;' : ''; ?>">Expected Part Change</th>
                            <th class="nrgp-only-col" style="min-width:95px;<?php echo $ptype === 'NRGP' ? '' : 'display:none;'; ?>">Deduct Store?</th>
                            <th style="min-width:120px;">Remarks</th>
                            <th style="width:32px;"></th>
                        </tr>
                    </thead>
                    <tbody id="gpItemsBody"></tbody>
                </table>
            </div>
        </div>

        <!-- SECTION 4: Transport, Security Gate, Authorization & Save -->
        <div class="gp-card">
            <div class="gp-hd">
                <h4><span class="gp-step">4</span> Transport, Security Gate &amp; Authorization</h4>
            </div>
            <div class="row" style="row-gap:10px;margin-bottom:14px;">
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Department</label>
                    <select name="department" id="gp_department" class="gp-inp">
                        <?php
                        $v_dept = $is_edit ? trim((string)$hdr['department']) : 'Maintenance';
                        $dept_names = array();
                        if (!empty($departments) && is_array($departments)) {
                            foreach ($departments as $_dp) {
                                $dn = trim((string)($_dp['name'] ?? ''));
                                if ($dn !== '') $dept_names[$dn] = $dn;
                            }
                        }
                        foreach (array('Maintenance','Production','Store','QC Lab','Dispatch','Admin / Utility') as $_fdp) {
                            $dept_names[$_fdp] = $_fdp;
                        }
                        if ($v_dept !== '' && !isset($dept_names[$v_dept])) $dept_names[$v_dept] = $v_dept;
                        foreach ($dept_names as $dp): ?>
                            <option value="<?php echo htmlspecialchars($dp); ?>" <?php echo $v_dept === $dp ? 'selected' : ''; ?>><?php echo htmlspecialchars($dp); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Requested By</label>
                    <?php $v_req_by = $is_edit ? trim((string)$hdr['requested_by']) : ''; ?>
                    <select name="requested_by" id="gp_requested_by" class="gp-inp">
                        <option value="">-- Select Employee --</option>
                        <?php
                        $req_matched = false;
                        foreach ($emp_list as $em):
                            $en = trim((string)($em['emp_name'] ?? ''));
                            $ec = trim((string)($em['emp_code'] ?? ''));
                            if ($en === '' && $ec === '') continue;
                            $el = $en . ($ec !== '' ? ' (' . $ec . ')' : '');
                            $sel = ($v_req_by !== '' && ($v_req_by === $el || $v_req_by === $en || $v_req_by === $ec)) ? 'selected' : '';
                            if ($sel) $req_matched = true;
                        ?>
                            <option value="<?php echo htmlspecialchars($el); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($el); ?></option>
                        <?php endforeach; ?>
                        <?php if ($v_req_by !== '' && !$req_matched): ?>
                            <option value="<?php echo htmlspecialchars($v_req_by); ?>" selected><?php echo htmlspecialchars($v_req_by); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Authorized By (HOD)</label>
                    <?php $v_auth_by = ($is_edit && trim((string)$hdr['authorized_by']) !== '') ? trim((string)$hdr['authorized_by']) : (isset($default_authorized_by) ? trim((string)$default_authorized_by) : ''); ?>
                    <select name="authorized_by" id="gp_authorized_by" class="gp-inp">
                        <option value="">-- Select HOD / Owner --</option>
                        <?php
                        $auth_matched = false;
                        foreach ($emp_list as $em):
                            $en = trim((string)($em['emp_name'] ?? ''));
                            $ec = trim((string)($em['emp_code'] ?? ''));
                            if ($en === '' && $ec === '') continue;
                            $el = $en . ($ec !== '' ? ' (' . $ec . ')' : '');
                            $sel = ($v_auth_by !== '' && ($v_auth_by === $el || $v_auth_by === $en || $v_auth_by === $ec)) ? 'selected' : '';
                            if ($sel) $auth_matched = true;
                        ?>
                            <option value="<?php echo htmlspecialchars($el); ?>" <?php echo $sel; ?>><?php echo htmlspecialchars($el); ?></option>
                        <?php endforeach; ?>
                        <?php if ($v_auth_by !== '' && !$auth_matched): ?>
                            <option value="<?php echo htmlspecialchars($v_auth_by); ?>" selected><?php echo htmlspecialchars($v_auth_by); ?></option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Security Gate Officer</label>
                    <input type="text" name="security_officer" id="gp_security_officer" class="gp-inp" placeholder="Main Gate Guard" value="<?php echo $is_edit ? htmlspecialchars($hdr['security_officer']) : ''; ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Transport Mode</label>
                    <select name="transport_mode" id="gp_transport_mode" class="gp-inp">
                        <?php $v_tm = $is_edit ? $hdr['transport_mode'] : 'Party Vehicle';
                        foreach (array('Party Vehicle','Own Vehicle','Hand Carry / Staff','Local Tempo / Auto','Transport / Courier') as $tm): ?>
                            <option value="<?php echo $tm; ?>" <?php echo $v_tm === $tm ? 'selected' : ''; ?>><?php echo $tm; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Vehicle No.</label>
                    <input type="text" name="vehicle_no" id="gp_vehicle_no" class="gp-inp" style="text-transform:uppercase;" placeholder="RJ14AB1234" value="<?php echo $is_edit ? htmlspecialchars($hdr['vehicle_no']) : ''; ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Driver / Carrier Name</label>
                    <input type="text" name="driver_name" id="gp_driver_name" class="gp-inp" placeholder="Name" value="<?php echo $is_edit ? htmlspecialchars($hdr['driver_name']) : ''; ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">Driver Mobile</label>
                    <input type="text" name="driver_mobile" id="gp_driver_mobile" class="gp-inp" placeholder="Phone" value="<?php echo $is_edit ? htmlspecialchars($hdr['driver_mobile']) : ''; ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">LR / Courier No.</label>
                    <input type="text" name="lr_no" id="gp_lr_no" class="gp-inp" placeholder="Optional" value="<?php echo $is_edit ? htmlspecialchars($hdr['lr_no']) : ''; ?>">
                </div>
                <div class="col-md-2 col-6">
                    <label class="gp-lbl">E-Way Bill Ref <span id="gp_ewb_warn" class="gp-ewb-warn">Required &ge; ₹50k</span></label>
                    <input type="text" name="eway_bill_no" id="gp_eway_bill_no" class="gp-inp" placeholder="If > ₹50k" oninput="recalcGpTotals()" value="<?php echo $is_edit ? htmlspecialchars($hdr['eway_bill_no']) : ''; ?>">
                </div>
                <div class="col-md-4 col-12">
                    <label class="gp-lbl">Overall Remarks / Instructions</label>
                    <input type="text" name="remarks" id="gp_remarks" class="gp-inp" placeholder="Special handling / urgency / warranty note" value="<?php echo $is_edit ? htmlspecialchars($hdr['remarks']) : ''; ?>">
                </div>
                <div class="col-md-3 col-6 rgp-only-fld" style="<?php echo $ptype === 'NRGP' ? 'display:none;' : ''; ?>">
                    <label class="gp-lbl" style="color:#c25e00;">Approx / Expected Return Date (RGP) <span style="color:#dc2626;">*</span></label>
                    <input type="date" name="expected_return_date" id="gp_exp_ret" class="gp-inp" style="border-color:#e37209;font-weight:700;" value="<?php echo htmlspecialchars($v_exp_ret); ?>" <?php echo $ptype === 'RGP' ? 'required' : ''; ?>>
                </div>
            </div>

            <div class="gp-sum-strip">
                <div class="gp-sum-box" style="border-left:4px solid #e37209;"><div class="k">Total Line Items</div><div class="v" id="gp_sum_items">0</div></div>
                <div class="gp-sum-box" style="border-left:4px solid #2563eb;"><div class="k">Total Outgoing Qty</div><div class="v" id="gp_sum_qty">0.00</div></div>
                <div class="gp-sum-box" style="border-left:4px solid #0284c7;"><div class="k">Total Weight (Kg)</div><div class="v" id="gp_sum_wt">0.00 Kg</div></div>
                <div class="gp-sum-box" style="border-left:4px solid #16a34a;"><div class="k">Total Approx Value</div><div class="v" id="gp_sum_val">₹0.00</div></div>
            </div>

            <div style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;">
                <button type="button" class="gp-btn" onclick="showPage('Gatepass/list_all')">Cancel</button>
                <button type="submit" class="gp-btn gp-btn-primary" id="gpSaveBtn" style="height:38px;padding:0 22px;font-size:13px;">
                    <i class="i-Yes"></i> <?php echo $is_edit ? 'Update Gate Pass' : 'Save & Issue Gate Pass'; ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
    var URL_SAVE   = "<?php echo site_url('Gatepass/save'); ?>";
    var URL_BD     = "<?php echo site_url('Gatepass/get_machine_breakdowns'); ?>";
    var URL_PRINT  = "<?php echo site_url('Gatepass/print_pass'); ?>";
    var IS_EDIT    = <?php echo $is_edit ? 'true' : 'false'; ?>;
    var NEXT_RGP   = "<?php echo htmlspecialchars($next_rgp_no, ENT_QUOTES); ?>";
    var NEXT_NRGP  = "<?php echo htmlspecialchars($next_nrgp_no, ENT_QUOTES); ?>";
    var SUP_MAP    = <?php echo json_encode($sup_map); ?>;
    var CUST_MAP   = <?php echo json_encode($cust_map); ?>;
    var PROD_MAP   = <?php echo json_encode($prod_map); ?>;
    var PROD_LIST  = <?php echo json_encode($prod_list); ?>;
    var UNIT_LIST  = <?php echo json_encode($unit_names); ?>;
    var EDIT_ITEMS = <?php echo json_encode($edit_items); ?>;
    var SAVED_PURP = "<?php echo $is_edit ? htmlspecialchars($hdr['purpose_category'], ENT_QUOTES) : ''; ?>";
    var SAVED_BD   = <?php echo intval($v_bd_id); ?>;
    var BD_CACHE   = [];

    var PURPOSES_RGP = [
        'Machine Repair / Overhaul',
        'Motor Rewinding / Electrical Repair',
        'Calibration / Lab Testing',
        'Job Work / Machining / Die Polishing',
        'Warranty / Guarantee Repair',
        'Sample / Trial Testing',
        'Returnable Spools / Bobbins / Drums',
        'Other Returnable'
    ];
    var PURPOSES_NRGP = [
        'Scrap / Waste Disposal',
        'Customer / Lab Sample (Free)',
        'Empty Bobbins / Spools / Packaging',
        'Free Replacement / FOC',
        'Rejected Material (Non-Returnable)',
        'Old / Condemned Asset Disposal',
        'Inter-Plant Transfer',
        'Other Non-Returnable'
    ];

    function populatePurposes(mode) {
        var sel = document.getElementById('gp_purpose');
        var list = (mode === 'NRGP') ? PURPOSES_NRGP : PURPOSES_RGP;
        var cur = sel.value || SAVED_PURP;
        var html = '';
        list.forEach(function(p){
            html += '<option value="' + p + '"' + (p === cur ? ' selected' : '') + '>' + p + '</option>';
        });
        if (cur && list.indexOf(cur) === -1) {
            html = '<option value="' + cur + '" selected>' + cur + '</option>' + html;
        }
        sel.innerHTML = html;
    }

    window.setGpMode = function(mode) {
        document.getElementById('gp_pass_type').value = mode;
        document.getElementById('mode_card_RGP').className  = 'gp-mode-card' + (mode === 'RGP' ? ' active-rgp' : '');
        document.getElementById('mode_card_NRGP').className = 'gp-mode-card' + (mode === 'NRGP' ? ' active-nrgp' : '');
        document.getElementById('gp_page_heading').textContent = (mode === 'NRGP') ? 'Non-Returnable Gate Pass (NRGP)' : 'Returnable Gate Pass (RGP)';
        if (!IS_EDIT) {
            document.getElementById('gp_pass_no').value = (mode === 'NRGP') ? NEXT_NRGP : NEXT_RGP;
        }
        document.querySelectorAll('.rgp-only-fld').forEach(function(el){ el.style.display = (mode === 'RGP') ? '' : 'none'; });
        document.querySelectorAll('.rgp-only-col').forEach(function(el){ el.style.display = (mode === 'RGP') ? '' : 'none'; });
        document.querySelectorAll('.nrgp-only-col').forEach(function(el){ el.style.display = (mode === 'NRGP') ? '' : 'none'; });
        var expEl = document.getElementById('gp_exp_ret');
        if (expEl) expEl.required = (mode === 'RGP');
        populatePurposes(mode);
    };

    window.onGpPartyTypeChange = function() {
        var pt = document.getElementById('gp_party_type').value;
        document.getElementById('gp_sup_wrap').style.display  = (pt === 'Supplier') ? '' : 'none';
        document.getElementById('gp_cust_wrap').style.display = (pt === 'Customer') ? '' : 'none';
    };

    window.fillPartyFromSelect = function(ptype, id) {
        var m = (ptype === 'Supplier') ? SUP_MAP[id] : CUST_MAP[id];
        if (!m) return;
        document.getElementById('gp_party_name').value    = m.name || '';
        document.getElementById('gp_party_addr').value    = m.address || '';
        document.getElementById('gp_party_gst').value     = m.gst || '';
        document.getElementById('gp_party_contact').value = m.contact || '';
        document.getElementById('gp_party_mob').value     = m.mobile || '';
    };

    window.toggleMachinePanel = function() {
        var on = document.getElementById('gp_is_mc').checked;
        document.getElementById('gp_mc_panel').style.display    = on ? '' : 'none';
        document.getElementById('gp_mc_off_hint').style.display = on ? 'none' : '';
    };

    window.loadMachineBreakdowns = function(mcId, preselectBdId) {
        var sel = document.getElementById('gp_breakdown_id');
        if (!mcId || parseInt(mcId) <= 0) {
            sel.innerHTML = '<option value="0">-- No Breakdown Linked (General / Preventive Maintenance) --</option>';
            BD_CACHE = [];
            return;
        }
        sel.innerHTML = '<option value="0">Loading machine breakdowns...</option>';
        $.getJSON(URL_BD, { mc_id: mcId }, function(res) {
            BD_CACHE = (res && res.rows) ? res.rows : [];
            var html = '<option value="0">-- No Breakdown Linked (General / Preventive Maintenance) --</option>';
            BD_CACHE.forEach(function(b){
                var lbl = 'BD #' + b.maint_problem_id + ' [' + (b.active || 'Open') + '] • ' + (b.break_down_date || '') + ' — ' + String(b.problem || '').substring(0, 80);
                var s = (parseInt(preselectBdId || 0) === parseInt(b.maint_problem_id)) ? ' selected' : '';
                html += '<option value="' + b.maint_problem_id + '"' + s + '>' + $('<div>').text(lbl).html() + '</option>';
            });
            sel.innerHTML = html;
            if (!BD_CACHE.length) {
                document.getElementById('gp_bd_hint').innerHTML = 'Is machine par koi breakdown record nahi mila — general maintenance RGP ke roop me save hoga.';
            } else {
                document.getElementById('gp_bd_hint').innerHTML = '<strong style="color:#e37209;">' + BD_CACHE.length + ' breakdown record(s) found!</strong> Select karne par RGP sidha breakdown se link ho jayega.';
            }
        });
    };

    window.onBreakdownPicked = function() {
        var bdId = parseInt(document.getElementById('gp_breakdown_id').value || 0);
        if (!bdId) return;
        var found = BD_CACHE.find(function(b){ return parseInt(b.maint_problem_id) === bdId; });
        if (found && found.problem) {
            var firstFault = document.querySelector('#gpItemsBody input[name="item_fault[]"]');
            if (firstFault && !firstFault.value) {
                firstFault.value = String(found.problem).substring(0, 200);
            }
        }
    };

    function esc(v) { return $('<div>').text(v == null ? '' : String(v)).html().replace(/"/g, '&quot;'); }

    // Floating Type-to-Search Dropdown (never clipped by table horizontal scroll)
    var acMenu = document.getElementById('gpFloatingAcMenu');
    if (!acMenu) {
        acMenu = document.createElement('div');
        acMenu.id = 'gpFloatingAcMenu';
        acMenu.className = 'gp-ac-menu';
        document.body.appendChild(acMenu);
    }
    var acActiveInput = null;
    var acActiveIdx = -1;
    var acMatches = [];

    function hideGpAc() {
        acMenu.style.display = 'none';
        acActiveIdx = -1;
    }

    function positionGpAc(inp) {
        var r = inp.getBoundingClientRect();
        acMenu.style.left  = r.left + 'px';
        acMenu.style.top   = (r.bottom + 2) + 'px';
        acMenu.style.width = Math.max(r.width, 280) + 'px';
    }

    function selectGpAcItem(item) {
        if (!acActiveInput || !item) return;
        acActiveInput.value = item.name;
        var tr = acActiveInput.closest('tr');
        if (tr) {
            tr.querySelector('.gp-pid').value = item.id || 0;
            if (item.hsn) tr.querySelector('.gp-hsn').value = item.hsn;
            if (item.unit) {
                var uSel = tr.querySelector('select[name="item_unit[]"]');
                if (uSel) {
                    for (var ui = 0; ui < uSel.options.length; ui++) {
                        if (uSel.options[ui].value.toLowerCase() === String(item.unit).toLowerCase()) {
                            uSel.selectedIndex = ui;
                            break;
                        }
                    }
                }
            }
        }
        hideGpAc();
    }

    function renderGpAc(inp) {
        acActiveInput = inp;
        var q = String(inp.value || '').trim().toLowerCase();
        acMatches = PROD_LIST.filter(function(p) {
            if (!q) return true;
            return p.name.toLowerCase().indexOf(q) !== -1
                || p.type.toLowerCase().indexOf(q) !== -1
                || p.hsn.toLowerCase().indexOf(q) !== -1;
        }).slice(0, 18);

        var html = '';
        acMatches.forEach(function(p, i) {
            html += '<div class="gp-ac-item" data-ac-i="' + i + '">' +
                '<div><strong>' + $('<div>').text(p.name).html() + '</strong>' +
                (p.hsn ? ' <span style="font-size:10.5px;color:var(--erp-text-muted);">HSN ' + $('<div>').text(p.hsn).html() + '</span>' : '') +
                '</div><span class="gp-ac-tag">' + $('<div>').text(p.type).html() + '</span></div>';
        });
        if (!acMatches.length) {
            html = '<div class="gp-ac-hint">No master product match &mdash; custom part/item description will be saved as typed.</div>';
        } else {
            html += '<div class="gp-ac-hint">Click to pick product, or keep typing any custom machine part / sample name.</div>';
        }
        acMenu.innerHTML = html;
        positionGpAc(inp);
        acMenu.style.display = 'block';
        acActiveIdx = -1;

        acMenu.querySelectorAll('.gp-ac-item').forEach(function(el){
            el.onmousedown = function(ev) {
                ev.preventDefault();
                var idx = parseInt(this.getAttribute('data-ac-i'));
                selectGpAcItem(acMatches[idx]);
            };
        });
    }

    window.onGpItemFocus = function(inp) {
        renderGpAc(inp);
    };

    window.onGpItemKeydown = function(ev, inp) {
        if (acMenu.style.display !== 'block') return;
        var items = acMenu.querySelectorAll('.gp-ac-item');
        if (ev.key === 'ArrowDown') {
            ev.preventDefault();
            acActiveIdx = Math.min(items.length - 1, acActiveIdx + 1);
            items.forEach(function(el, i){ el.classList.toggle('active', i === acActiveIdx); });
        } else if (ev.key === 'ArrowUp') {
            ev.preventDefault();
            acActiveIdx = Math.max(0, acActiveIdx - 1);
            items.forEach(function(el, i){ el.classList.toggle('active', i === acActiveIdx); });
        } else if (ev.key === 'Enter' && acActiveIdx >= 0 && acMatches[acActiveIdx]) {
            ev.preventDefault();
            selectGpAcItem(acMatches[acActiveIdx]);
        } else if (ev.key === 'Escape') {
            hideGpAc();
        }
    };

    document.addEventListener('click', function(ev) {
        if (!acMenu.contains(ev.target) && (!acActiveInput || ev.target !== acActiveInput)) {
            hideGpAc();
        }
    });

    window.addGpItemRow = function(data) {
        var d = data || {};
        var mode = document.getElementById('gp_pass_type').value;
        var tbody = document.getElementById('gpItemsBody');
        var idx = tbody.querySelectorAll('tr').length + 1;
        var srcOpts = ['Machine Part','Store Item','Tool / Die','Spool / Bobbin','Equipment / Asset','Sample','Scrap / Other'];
        var srcHtml = srcOpts.map(function(o){ return '<option value="' + o + '"' + (o === (d.item_source || 'Machine Part') ? ' selected' : '') + '>' + o + '</option>'; }).join('');
        var unitOpts = (UNIT_LIST && UNIT_LIST.length) ? UNIT_LIST.slice() : ['Nos','Kgs','Set','Pcs','Mtr','Roll','Box','Pair'];
        var defUnit = d.unit || unitOpts[0] || 'Nos';
        if (unitOpts.indexOf(defUnit) === -1) unitOpts.unshift(defUnit);
        var uHtml = unitOpts.map(function(o){ return '<option value="' + esc(o) + '"' + (o === defUnit ? ' selected' : '') + '>' + esc(o) + '</option>'; }).join('');

        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td style="font-weight:800;padding-top:10px;" class="gp-rno">' + idx +
                '<input type="hidden" name="item_row_id[]" value="' + (d.id || 0) + '">' +
                '<input type="hidden" name="item_product_id[]" class="gp-pid" value="' + (d.product_id || 0) + '">' +
                '<input type="hidden" name="item_hsn[]" class="gp-hsn" value="' + esc(d.hsn_code || '') + '">' +
            '</td>' +
            '<td><select name="item_source[]" class="gp-inp" style="height:31px;font-size:11.5px;">' + srcHtml + '</select></td>' +
            '<td><input type="text" name="item_name[]" autocomplete="off" class="gp-inp" style="height:31px;font-size:12px;font-weight:700;" placeholder="Type to search product or enter part..." value="' + esc(d.item_name || '') + '" onfocus="onGpItemFocus(this)" oninput="onGpItemNameInput(this)" onkeydown="onGpItemKeydown(event,this)" required></td>' +
            '<td><input type="text" name="item_serial[]" class="gp-inp" style="height:31px;font-size:11.5px;" placeholder="Sr / Tag No." value="' + esc(d.part_serial_no || '') + '"></td>' +
            '<td><input type="number" step="0.01" min="0.01" name="item_qty[]" class="gp-inp gp-qty" style="height:31px;font-weight:800;" value="' + (d.qty != null ? d.qty : '1') + '" oninput="recalcGpTotals()" required></td>' +
            '<td><select name="item_unit[]" class="gp-inp" style="height:31px;font-size:11.5px;">' + uHtml + '</select></td>' +
            '<td><input type="number" step="0.01" min="0" name="item_weight[]" class="gp-inp gp-wt" style="height:31px;" placeholder="0" value="' + (d.weight_kg && parseFloat(d.weight_kg) > 0 ? d.weight_kg : '') + '" oninput="recalcGpTotals()"></td>' +
            '<td><input type="number" step="0.01" min="0" name="item_value[]" class="gp-inp gp-val" style="height:31px;" placeholder="0" value="' + (d.approx_value && parseFloat(d.approx_value) > 0 ? d.approx_value : '') + '" oninput="recalcGpTotals()"></td>' +
            '<td class="rgp-only-col" style="' + (mode === 'NRGP' ? 'display:none;' : '') + '"><input type="text" name="item_fault[]" class="gp-inp" style="height:31px;font-size:11.5px;" placeholder="Bearing jam / Winding burnt" value="' + esc(d.fault_description || '') + '"></td>' +
            '<td class="rgp-only-col" style="' + (mode === 'NRGP' ? 'display:none;' : '') + '"><input type="text" name="item_work[]" class="gp-inp" style="height:31px;font-size:11.5px;" placeholder="Rewinding / Shaft machining" value="' + esc(d.work_to_be_done || '') + '"></td>' +
            '<td class="rgp-only-col" style="' + (mode === 'NRGP' ? 'display:none;' : '') + '"><input type="text" name="item_expected_part[]" class="gp-inp" style="height:31px;font-size:11.5px;" placeholder="6208 Bearing / Oil Seal" value="' + esc(d.expected_part_change || '') + '"></td>' +
            '<td class="nrgp-only-col" style="text-align:center;padding-top:8px;' + (mode === 'NRGP' ? '' : 'display:none;') + '">' +
                '<select name="item_deduct_stock[]" class="gp-inp" style="height:30px;font-size:11px;">' +
                    '<option value="0"' + (parseInt(d.stock_deducted || 0) === 0 ? ' selected' : '') + '>No</option>' +
                    '<option value="1"' + (parseInt(d.stock_deducted || 0) === 1 ? ' selected' : '') + '>Yes (Store)</option>' +
                '</select>' +
            '</td>' +
            '<td><input type="text" name="item_remarks[]" class="gp-inp" style="height:31px;font-size:11.5px;" placeholder="Note" value="' + esc(d.remarks || '') + '"></td>' +
            '<td style="text-align:center;padding-top:6px;"><button type="button" onclick="removeGpRow(this)" style="border:none;background:none;color:#dc2626;font-size:18px;font-weight:900;cursor:pointer;" title="Remove">&times;</button></td>';
        tbody.appendChild(tr);
        recalcGpTotals();
    };

    window.onGpItemNameInput = function(inp) {
        var k = String(inp.value || '').trim().toLowerCase();
        var tr = inp.closest('tr');
        if (tr) {
            var p = PROD_MAP[k];
            tr.querySelector('.gp-pid').value = p ? p.id : 0;
            if (p && p.hsn) tr.querySelector('.gp-hsn').value = p.hsn;
        }
        renderGpAc(inp);
    };

    window.removeGpRow = function(btn) {
        var tbody = document.getElementById('gpItemsBody');
        if (tbody.querySelectorAll('tr').length <= 1) { alert('At least one item row is required.'); return; }
        btn.closest('tr').remove();
        tbody.querySelectorAll('tr .gp-rno').forEach(function(td, i){
            td.childNodes[0].nodeValue = (i + 1);
        });
        recalcGpTotals();
    };

    window.recalcGpTotals = function() {
        var rows = document.querySelectorAll('#gpItemsBody tr');
        var q = 0, w = 0, v = 0;
        rows.forEach(function(tr){
            q += parseFloat((tr.querySelector('.gp-qty') || {}).value || 0) || 0;
            w += parseFloat((tr.querySelector('.gp-wt') || {}).value || 0) || 0;
            v += parseFloat((tr.querySelector('.gp-val') || {}).value || 0) || 0;
        });
        document.getElementById('gp_sum_items').textContent = rows.length;
        document.getElementById('gp_sum_qty').textContent   = q.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
        var wtEl = document.getElementById('gp_sum_wt');
        if (wtEl) wtEl.textContent = w.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}) + ' Kg';
        document.getElementById('gp_sum_val').textContent   = '₹' + v.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
        var ewbWarn = document.getElementById('gp_ewb_warn');
        var ewbInp  = document.getElementById('gp_eway_bill_no');
        if (ewbWarn) {
            ewbWarn.style.display = (v >= 50000 && (!ewbInp || !ewbInp.value.trim())) ? 'inline-block' : 'none';
        }
    };

    window.saveGatePass = function(e) {
        e.preventDefault();
        var curMode = document.getElementById('gp_pass_type').value;
        var expInp = document.getElementById('gp_exp_ret');
        if (curMode === 'RGP' && (!expInp || !expInp.value.trim())) {
            alert('Please select Approx / Expected Return Date — Returnable Gate Pass (RGP) cannot be saved without a return date.');
            if (expInp) expInp.focus();
            return false;
        }
        var btn = document.getElementById('gpSaveBtn');
        var orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Saving Gate Pass...';
        $.ajax({
            url: URL_SAVE,
            type: 'POST',
            data: $('#gpForm').serialize(),
            dataType: 'json',
            success: function(res) {
                btn.disabled = false;
                btn.innerHTML = orig;
                if (res && res.status === 'success') {
                    if (typeof window.erpClearFormDraft === 'function') window.erpClearFormDraft();
                    if (confirm(res.message + '\n\nPrint Gate Pass Challan now?')) {
                        window.open(URL_PRINT + '/' + res.id, '_blank');
                    }
                    showPage('Gatepass/list_all');
                } else {
                    alert((res && res.message) ? res.message : 'Unable to save Gate Pass.');
                }
            },
            error: function() {
                btn.disabled = false;
                btn.innerHTML = orig;
                alert('Server error while saving Gate Pass.');
            }
        });
        return false;
    };

    // Init
    setGpMode(document.getElementById('gp_pass_type').value);
    if (EDIT_ITEMS && EDIT_ITEMS.length) {
        EDIT_ITEMS.forEach(function(it){ addGpItemRow(it); });
    } else {
        addGpItemRow();
    }
    if (document.getElementById('gp_is_mc').checked && parseInt(document.getElementById('gp_machine_id').value || 0) > 0) {
        loadMachineBreakdowns(document.getElementById('gp_machine_id').value, SAVED_BD);
    }
})();
</script>
