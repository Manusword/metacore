<?php
$sum = isset($summary) ? $summary : array('total_cnt'=>0,'fg_cnt'=>0,'rm_cnt'=>0,'internal_cnt'=>0,'external_cnt'=>0,'ss_cnt'=>0,'gi_cnt'=>0,'customer_cnt'=>0,'supplier_cnt'=>0);
$suppliers = isset($suppliers) ? $suppliers : array();
?>
<style>
    .qcl-wrap { color: var(--erp-text); padding-bottom: 24px; }
    .qcl-hero {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 13px;
        padding: 15px 20px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
        border-left: 4px solid #e37209;
    }
    .qcl-hero h3 { margin: 0; font-size: 19px; font-weight: 800; color: var(--erp-text-strong); display: flex; align-items: center; gap: 9px; }
    .qcl-hero p  { margin: 3px 0 0; font-size: 12px; color: var(--erp-text-muted); }
    .qcl-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 13px; border-radius: 8px;
        font-size: 12px; font-weight: 700; border: 1px solid var(--erp-border-strong);
        background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer;
    }
    .qcl-btn:hover { border-color: #e37209; color: var(--erp-accent-text); background: var(--erp-row-hover); }
    .qcl-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff; }
    .qcl-btn.primary:hover { background: #c96205; color: #ffffff; }

    .qcl-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
    @media (max-width: 1150px) { .qcl-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 650px)  { .qcl-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .qcl-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 11px;
        padding: 12px 15px; box-shadow: var(--erp-shadow); border-left: 3px solid #e37209;
    }
    .qcl-kpi.cyan  { border-left-color: #38bdf8; }
    .qcl-kpi.green { border-left-color: #4ade80; }
    .qcl-kpi.amber { border-left-color: #fbbf24; }
    .qcl-kpi.purple{ border-left-color: #c084fc; }
    .qcl-kpi .kl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .45px; color: var(--erp-text-muted); }
    .qcl-kpi .kv { font-size: 21px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }
    .qcl-kpi .ks { font-size: 11px; color: var(--erp-text-muted); }

    .qcl-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 12px;
        padding: 15px 17px; margin-bottom: 16px; box-shadow: var(--erp-shadow);
    }
    .qcl-wrap label { font-size: 11px; font-weight: 700; color: var(--erp-text-label); margin-bottom: 3px; display: block; }
    .qcl-wrap .form-control {
        height: 34px; font-size: 12px; border-radius: 7px;
        background: var(--erp-input-bg) !important; color: var(--erp-text-strong) !important;
        border: 1px solid var(--erp-border-strong) !important;
    }

    .qcl-tbl { width: 100%; border-collapse: collapse; font-size: 12px; color: var(--erp-text); }
    .qcl-tbl thead th {
        background: var(--erp-thead-bg); color: var(--erp-text-muted); font-size: 10.5px;
        font-weight: 700; text-transform: uppercase; letter-spacing: .4px;
        padding: 9px 10px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .qcl-tbl tbody td {
        padding: 9px 10px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: middle; color: var(--erp-text);
    }
    .qcl-tbl tbody tr:hover td { background: var(--erp-row-hover); }

    .qcl-b { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; white-space: nowrap; }
    .qcl-b.int { background: rgba(71,85,105,0.12); color: var(--erp-text-strong); border: 1px solid var(--erp-border-strong); }
    .qcl-b.ext { background: var(--erp-accent-soft); color: var(--erp-accent-text); }
    .qcl-b.fg  { background: rgba(227,114,9,0.13); color: #c25e00; }
    .qcl-b.rm  { background: rgba(22,163,74,0.13); color: #15803d; }
    html[data-theme="dark"] .qcl-b.fg { color: #fb923c; }
    html[data-theme="dark"] .qcl-b.rm { color: #4ade80; }
    .qcl-b.ss  { background: rgba(71,85,105,0.14); color: var(--erp-text-strong); }
    .qcl-b.gi  { background: var(--erp-green-soft);  color: var(--erp-green); }
    .qcl-b.off { background: var(--erp-red-soft);    color: var(--erp-red); }
    .qcl-tab-btn { padding: 6px 13px; border-radius: 8px; font-size: 12px; font-weight: 800; border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2); color: var(--erp-text-strong); cursor: pointer; }
    .qcl-tab-btn.active { background: #e37209; border-color: #e37209; color: #fff; }

    .qcl-act {
        display: inline-flex; align-items: center; justify-content: center;
        padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 700;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-2);
        color: var(--erp-text-strong); cursor: pointer;
    }
    .qcl-act:hover { border-color: #e37209; color: var(--erp-accent-text); }
    .qcl-act.del:hover { border-color: #ef4444; color: var(--erp-red); background: var(--erp-red-soft); }

    .qcl-vgrid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 760px) { .qcl-vgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .qcl-vitem { background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 8px; padding: 8px 11px; }
    .qcl-vitem small { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
    .qcl-vitem strong { display: block; font-size: 13px; color: var(--erp-text-strong); margin-top: 2px; }
</style>

<div class="main-content qcl-wrap">
    <div class="qcl-hero">
        <div>
            <h3><i class="i-Check text-primary"></i> QC Specification Standards — FG (Rope/Strand) &amp; RM (Incoming Wire)</h3>
            <p>Master library of Internal Factory Standards + External Customer &amp; Supplier Standards (Dia, Chemical TC, UTS, Breaking Load, Torsion, %RA &amp; Zinc)</p>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <button type="button" class="qcl-btn" onclick="exportQcSpecExcel()"><i class="i-File-Excel"></i> Export Excel</button>
            <button type="button" class="qcl-btn primary" onclick="qclGo('Qc/spec1_add')"><i class="i-Add"></i> + Add Specification Standard</button>
        </div>
    </div>

    <!-- 5 KPI Summary Cards -->
    <div class="qcl-kpis">
        <div class="qcl-kpi">
            <div class="kl">Total Active Specs</div>
            <div class="kv"><?php echo intval($sum['total_cnt']); ?></div>
            <div class="ks"><?php echo intval($sum['fg_cnt']); ?> FG &bull; <?php echo intval($sum['rm_cnt']); ?> RM Wire</div>
        </div>
        <div class="qcl-kpi" style="border-left-color:#e37209;">
            <div class="kl">FG Rope / Strand Specs</div>
            <div class="kv" style="color:#e37209;"><?php echo intval($sum['fg_cnt']); ?></div>
            <div class="ks">Finished Goods Production &amp; QC</div>
        </div>
        <div class="qcl-kpi green">
            <div class="kl">RM Incoming Wire Specs</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo intval($sum['rm_cnt']); ?></div>
            <div class="ks">0.30–0.60mm TC Chem + Mech</div>
        </div>
        <div class="qcl-kpi amber">
            <div class="kl">External Overrides</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo intval($sum['external_cnt']); ?></div>
            <div class="ks"><?php echo intval($sum['customer_cnt']); ?> Cust. &bull; <?php echo intval($sum['supplier_cnt']); ?> Supp.</div>
        </div>
        <div class="qcl-kpi" style="border-left-color:#64748b;">
            <div class="kl">SS vs GI Standards</div>
            <div class="kv"><?php echo intval($sum['ss_cnt']); ?> / <?php echo intval($sum['gi_cnt']); ?></div>
            <div class="ks">SS G304 &bull; GI 38B–62B</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="qcl-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3" style="gap:8px; padding-bottom:10px; border-bottom:1px solid var(--erp-border);">
            <div class="d-flex flex-wrap" style="gap:6px;">
                <button type="button" class="qcl-tab-btn active" id="tab_pt_all" onclick="setSpecProductType('')">All Specs (<?php echo intval($sum['total_cnt']); ?>)</button>
                <button type="button" class="qcl-tab-btn" id="tab_pt_fg" onclick="setSpecProductType('FG')">FG Wire Rope / Strand (<?php echo intval($sum['fg_cnt']); ?>)</button>
                <button type="button" class="qcl-tab-btn" id="tab_pt_rm" onclick="setSpecProductType('RM')">RM Incoming Wire (<?php echo intval($sum['rm_cnt']); ?>)</button>
            </div>
            <input type="hidden" id="f_product_type" value="">
        </div>
        <div class="row align-items-end">
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Standard Scope</label>
                <select class="form-control" id="f_std_type" onchange="reloadQcSpecList()">
                    <option value="">All (Internal + Ext.)</option>
                    <option value="External">With External Overrides</option>
                    <option value="InternalOnly">Internal Only</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Customer / Supplier</label>
                <select class="form-control" id="f_customer_id" onchange="reloadQcSpecList()">
                    <option value="0">All Customers</option>
                    <?php foreach ($customers as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>RM Supplier</label>
                <select class="form-control" id="f_supplier_id" onchange="reloadQcSpecList()">
                    <option value="0">All Suppliers</option>
                    <?php foreach ($suppliers as $s) { ?>
                        <option value="<?php echo intval($s['id']); ?>"><?php echo htmlspecialchars($s['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Product</label>
                <select class="form-control" id="f_product_id" onchange="reloadQcSpecList()">
                    <option value="0">All Products</option>
                    <?php foreach ($fg_products as $p) { ?>
                        <option value="<?php echo intval($p['product_id']); ?>">[<?php echo htmlspecialchars($p['product_type']); ?>] <?php echo htmlspecialchars($p['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-1 col-md-3 mb-2">
                <label>Mat.</label>
                <select class="form-control" id="f_material_type" onchange="reloadQcSpecList()">
                    <option value="">All</option>
                    <option value="GI">GI</option>
                    <option value="SS">SS</option>
                </select>
            </div>
            <div class="col-lg-1 col-md-3 mb-2">
                <label>Grade</label>
                <select class="form-control" id="f_product_grade" onchange="reloadQcSpecList()">
                    <option value="0">All</option>
                    <?php foreach ($grade as $g) { ?>
                        <option value="<?php echo intval($g['id']); ?>"><?php echo htmlspecialchars($g['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2 d-flex" style="gap:5px;">
                <input type="text" class="form-control" id="f_q" placeholder="Search..." onkeyup="if(event.keyCode===13) reloadQcSpecList();">
                <button type="button" class="qcl-btn primary" onclick="reloadQcSpecList()">Go</button>
                <button type="button" class="qcl-btn" onclick="resetQcSpecFilters()">&times;</button>
            </div>
        </div>
    </div>

    <!-- Table Container -->
    <div class="qcl-card">
        <div id="qc_spec_table_wrap">
            <?php $this->load->view('qc/show_table', array('res2' => $res2)); ?>
        </div>
    </div>
</div>

<!-- View Spec Details Modal -->
<div class="modal fade" id="qcSpecViewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="qcSpecModalTitle" style="font-weight:800;">Specification Standard Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body" id="qcSpecModalBody">Loading...</div>
            <div class="modal-footer">
                <button type="button" class="qcl-btn" data-dismiss="modal">Close</button>
                <button type="button" class="qcl-btn primary" id="qcSpecModalEditBtn">Edit / Manage Customers</button>
            </div>
        </div>
    </div>
</div>

<script>
    function qclGo(route) {
        if (typeof showPage === 'function') showPage(route);
        else window.location.href = '<?php echo base_url(); ?>index.php/Welcome/home?' + route;
    }

    function setSpecProductType(pt) {
        $('#f_product_type').val(pt);
        $('#tab_pt_all').toggleClass('active', pt === '');
        $('#tab_pt_fg').toggleClass('active', pt === 'FG');
        $('#tab_pt_rm').toggleClass('active', pt === 'RM');
        reloadQcSpecList();
    }

    function reloadQcSpecList() {
        $.post('<?php echo base_url() . "index.php/Qc/list_spec1"; ?>', {
            search1: 1,
            product_type: $('#f_product_type').val(),
            standard_type: $('#f_std_type').val(),
            customer_id: $('#f_customer_id').val(),
            supplier_id: $('#f_supplier_id').val(),
            product_id: $('#f_product_id').val(),
            material_type: $('#f_material_type').val(),
            product_grade: $('#f_product_grade').val(),
            status: 'All',
            q: $('#f_q').val()
        }, function(html) {
            $('#qc_spec_table_wrap').html(html);
        });
    }

    function resetQcSpecFilters() {
        $('#f_product_type').val('');
        $('#tab_pt_all').addClass('active');
        $('#tab_pt_fg, #tab_pt_rm').removeClass('active');
        $('#f_std_type').val('');
        $('#f_customer_id').val('0');
        $('#f_supplier_id').val('0');
        $('#f_product_id').val('0');
        $('#f_material_type').val('');
        $('#f_product_grade').val('0');
        $('#f_q').val('');
        reloadQcSpecList();
    }

    function viewQcSpec(id) {
        $('#qcSpecModalTitle').text('Loading Specification...');
        $('#qcSpecModalBody').html('<div class="text-center p-4">Loading...</div>');
        $('#qcSpecViewModal').modal('show');
        $.getJSON('<?php echo base_url() . "index.php/Qc/spec1_view_json/"; ?>' + id, function(res) {
            if (!res || res.status !== 'success') {
                $('#qcSpecModalBody').html('<div class="alert alert-danger">Could not load specification details.</div>');
                return;
            }
            var d = res.data;
            var custs = res.customers || [];
            var isRm = (d.product_type === 'RM' || d.product_type === 'Raw Material');
            $('#qcSpecModalTitle').html(d.spec_code + ' &bull; ' + (d.fg_product_name || d.product_name) + ' (' + (d.grade_name || '-') + ')');
            var h = '<div class="mb-3 d-flex flex-wrap" style="gap:8px;">' +
                '<span class="qcl-b ' + (isRm ? 'rm' : 'fg') + '">' + (isRm ? 'RM INCOMING WIRE' : 'FG ROPE / STRAND') + '</span>' +
                '<span class="qcl-b int">INTERNAL + ' + custs.length + ' EXTERNAL STANDARD(S)</span>' +
                '<span class="qcl-b ' + (d.material_type === 'SS' ? 'ss' : 'gi') + '">' + d.material_type + ' &bull; Grade: ' + (d.grade_name || '-') + '</span>' +
                '<span class="qcl-b int">' + (d.construction || '-') + ' &bull; A = ' + parseFloat(d.metallic_area).toFixed(4) + ' mm&sup2;</span>' +
                '</div>';

            if (isRm && (d.c_max !== null || d.mn_max !== null)) {
                h += '<div class="table-responsive mb-3"><table class="qcl-tbl">' +
                    '<thead><tr><th>RM Chemical (TC)</th><th>C%</th><th>Mn%</th><th>Si%</th><th>P%</th><th>S%</th>' + (d.material_type === 'SS' ? '<th>Cr%</th><th>Ni%</th>' : '') + '</tr></thead><tbody>' +
                    '<tr><td><strong>Grade Min – Max</strong></td>' +
                    '<td>' + (d.c_min || '0') + '–' + (d.c_max || '-') + '</td>' +
                    '<td>' + (d.mn_min || '0') + '–' + (d.mn_max || '-') + '</td>' +
                    '<td>' + (d.si_min || '0') + '–' + (d.si_max || '-') + '</td>' +
                    '<td>' + (d.p_min || '0') + '–' + (d.p_max || '-') + '</td>' +
                    '<td>' + (d.s_min || '0') + '–' + (d.s_max || '-') + '</td>' +
                    (d.material_type === 'SS' ? ('<td>' + (d.cr_min || '-') + '–' + (d.cr_max || '-') + '</td><td>' + (d.ni_min || '-') + '–' + (d.ni_max || '-') + '</td>') : '') +
                    '</tr></tbody></table></div>';
            }

            h += '<div class="table-responsive mb-3"><table class="qcl-tbl">' +
                '<thead><tr><th>Standard / Party</th><th>Dia Range (mm)</th><th>' + (isRm ? 'Tor / Bend / %RA' : 'Lay &amp; Dir') + '</th><th class="text-right">UTS (MPa / kgf/mm²)</th><th class="text-right">BL (kN / kgf)</th><th>Zinc / Ref</th></tr></thead><tbody>' +
                '<tr style="background:var(--erp-surface-2);">' +
                    '<td><strong>INTERNAL FACTORY</strong></td>' +
                    '<td>' + parseFloat(d.min_size).toFixed(3) + ' – ' + parseFloat(d.max_size).toFixed(3) + '</td>' +
                    '<td>' + (isRm ? ('T:' + d.torsion_min + ' • B:' + d.bend_min + ' • RA≥' + parseFloat(d.ra_min || 0).toFixed(0) + '%') : (parseFloat(d.lay_length_min).toFixed(1) + '–' + parseFloat(d.lay_length_max).toFixed(1) + ' (' + (d.lay_direction || 'RH') + ')')) + '</td>' +
                    '<td class="text-right"><strong>' + parseFloat(d.uts_min).toFixed(0) + (parseFloat(d.uts_max) > 0 ? '–' + parseFloat(d.uts_max).toFixed(0) : '+') + '</strong> <small>(' + (parseFloat(d.uts_min)/9.80665).toFixed(0) + (parseFloat(d.uts_max) > 0 ? '–' + (parseFloat(d.uts_max)/9.80665).toFixed(0) : '+') + ')</small></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-accent-text);">' + parseFloat(d.bl_min_kn).toFixed(3) + ' kN</strong> / <strong style="color:var(--erp-green);">' + parseFloat(d.bl_min_kgf).toFixed(1) + ' kgf</strong></td>' +
                    '<td style="font-size:11px;">' + (d.material_type === 'GI' ? 'Zn&ge;' + parseFloat(d.zinc_coating_min).toFixed(0) + ' ' : '') + (d.ref_standard || '') + '</td>' +
                '</tr>';

            for (var i = 0; i < custs.length; i++) {
                var c = custs[i];
                var ptTag = (c.party_type === 'Supplier') ? '<span class="qcl-b rm" style="font-size:9.5px;margin-right:4px;">SUPPLIER</span>' : '<span class="qcl-b ext" style="font-size:9.5px;margin-right:4px;">CUSTOMER</span>';
                h += '<tr>' +
                    '<td>' + ptTag + '<strong style="color:var(--erp-text-strong);">' + (c.party_name || c.customer_name || c.supplier_name || '-') + '</strong>' + (c.remarks ? '<div style="font-size:10.5px; color:var(--erp-text-muted);">' + c.remarks + '</div>' : '') + '</td>' +
                    '<td>' + parseFloat(c.min_size).toFixed(3) + ' – ' + parseFloat(c.max_size).toFixed(3) + '</td>' +
                    '<td>' + (isRm ? ('T:' + (c.torsion_min || d.torsion_min) + ' • B:' + (c.bend_min || d.bend_min) + ' • RA≥' + parseFloat(c.ra_min || d.ra_min || 0).toFixed(0) + '%') : (parseFloat(c.lay_length_min).toFixed(1) + '–' + parseFloat(c.lay_length_max).toFixed(1) + ' (' + (c.lay_direction || 'RH') + ')')) + '</td>' +
                    '<td class="text-right"><strong>' + parseFloat(c.uts_min).toFixed(0) + (parseFloat(c.uts_max) > 0 ? '–' + parseFloat(c.uts_max).toFixed(0) : '+') + '</strong> <small>(' + (parseFloat(c.uts_min)/9.80665).toFixed(0) + (parseFloat(c.uts_max) > 0 ? '–' + (parseFloat(c.uts_max)/9.80665).toFixed(0) : '+') + ')</small></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-accent-text);">' + parseFloat(c.bl_min_kn).toFixed(3) + ' kN</strong> / <strong style="color:var(--erp-green);">' + parseFloat(c.bl_min_kgf).toFixed(1) + ' kgf</strong></td>' +
                    '<td style="font-size:11px;">' + (d.material_type === 'GI' && parseFloat(c.zinc_coating_min) > 0 ? 'Zn&ge;' + parseFloat(c.zinc_coating_min).toFixed(0) + ' ' : '') + (c.ref_standard || '-') + '</td>' +
                '</tr>';
            }
            if (!custs.length) {
                h += '<tr><td colspan="6" class="text-center" style="color:var(--erp-text-muted); font-size:11.5px;">No external Customer/Supplier overrides configured yet. Click <b>Edit</b> below to add.</td></tr>';
            }
            h += '</tbody></table></div>';

            h += '<div class="qcl-vgrid">' +
                '<div class="qcl-vitem"><small>Nominal Dia &amp; Unit Wt</small><strong>' + parseFloat(d.size).toFixed(3) + ' mm &bull; ' + parseFloat(d.wt_per_mtr).toFixed(2) + ' g/m</strong></div>' +
                '<div class="qcl-vitem"><small>Elongation / Torsion / Bend</small><strong>' + parseFloat(d.elongation_min).toFixed(1) + '–' + parseFloat(d.elongation_max).toFixed(1) + '% &bull; T:' + d.torsion_min + ' &bull; B:' + d.bend_min + '</strong></div>' +
                '<div class="qcl-vitem"><small>Surface / Lubrication</small><strong>' + (d.surface_finish || '-') + ' / ' + (d.lubrication || '-') + '</strong></div>' +
                '</div>';
            if (d.remarks) {
                h += '<div class="mt-2 p-2" style="background:var(--erp-surface-2); border-radius:8px; border:1px solid var(--erp-border); font-size:12px;"><strong>Internal Remarks:</strong> ' + d.remarks + '</div>';
            }
            $('#qcSpecModalBody').html(h);
            $('#qcSpecModalEditBtn').off('click').on('click', function() {
                $('#qcSpecViewModal').modal('hide');
                setTimeout(function() { qclGo('Qc/spec1_add/' + d.id); }, 200);
            });
        });
    }

    function deleteQcSpec(id, code) {
        if (!confirm('Delete QC Specification Standard "' + code + '"? This action cannot be undone.')) return;
        $.post('<?php echo base_url() . "index.php/Qc/spec1_delete"; ?>', { id: id }, function(res) {
            if (res && res.status === 'success') {
                if (typeof fun_message === 'function') fun_message('success', 'Deleted', res.message, 'toast-bottom-right');
                reloadQcSpecList();
            } else {
                alert((res && res.message) ? res.message : 'Unable to delete.');
            }
        }, 'json');
    }

    function exportQcSpecExcel() {
        var tbl = document.getElementById('qc_spec_export_table');
        if (!tbl) return;
        if (typeof XLSX !== 'undefined') {
            var wb = XLSX.utils.table_to_book(tbl, { sheet: 'QC_Spec_Standards' });
            XLSX.writeFile(wb, 'Wire_Rope_QC_Spec_Standards.xlsx');
        } else {
            window.print();
        }
    }
</script>
