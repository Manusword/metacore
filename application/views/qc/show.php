<?php
$sum = isset($summary) ? $summary : array('total_cnt'=>0,'internal_cnt'=>0,'external_cnt'=>0,'ss_cnt'=>0,'gi_cnt'=>0,'customer_cnt'=>0);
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
    .qcl-b.int { background: var(--erp-cyan-soft);   color: var(--erp-cyan); }
    .qcl-b.ext { background: var(--erp-accent-soft); color: var(--erp-accent-text); }
    .qcl-b.ss  { background: var(--erp-purple-soft); color: var(--erp-purple); }
    .qcl-b.gi  { background: var(--erp-green-soft);  color: var(--erp-green); }
    .qcl-b.off { background: var(--erp-red-soft);    color: var(--erp-red); }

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
            <h3><i class="i-Check text-primary"></i> Wire Rope &amp; Strand — QC Specification Standards</h3>
            <p>Master library of Internal Factory Standards &amp; Customer-Specific External Standards (Dia, Construction, UTS &amp; Breaking Load)</p>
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
            <div class="ks">Internal + External combined</div>
        </div>
        <div class="qcl-kpi cyan">
            <div class="kl">Internal Standards</div>
            <div class="kv" style="color:var(--erp-cyan);"><?php echo intval($sum['internal_cnt']); ?></div>
            <div class="ks">Default company / IS specs</div>
        </div>
        <div class="qcl-kpi amber">
            <div class="kl">External (Customer)</div>
            <div class="kv" style="color:var(--erp-accent-text);"><?php echo intval($sum['external_cnt']); ?></div>
            <div class="ks">Across <?php echo intval($sum['customer_cnt']); ?> customer(s)</div>
        </div>
        <div class="qcl-kpi purple">
            <div class="kl">SS Grade Standards</div>
            <div class="kv" style="color:var(--erp-purple);"><?php echo intval($sum['ss_cnt']); ?></div>
            <div class="ks">Stainless Steel (G304)</div>
        </div>
        <div class="qcl-kpi green">
            <div class="kl">GI Grade Standards</div>
            <div class="kv" style="color:var(--erp-green);"><?php echo intval($sum['gi_cnt']); ?></div>
            <div class="ks">GI (38B / 51A / 52A / 62A / 62B)</div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="qcl-card">
        <div class="row align-items-end">
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Customer Filter</label>
                <select class="form-control" id="f_std_type" onchange="reloadQcSpecList()">
                    <option value="">All Product Specs</option>
                    <option value="External">With Customer Overrides</option>
                    <option value="InternalOnly">Internal Only (No Cust.)</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Customer</label>
                <select class="form-control" id="f_customer_id" onchange="reloadQcSpecList()">
                    <option value="0">All Customers</option>
                    <?php foreach ($customers as $c) { ?>
                        <option value="<?php echo intval($c['id']); ?>"><?php echo htmlspecialchars($c['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Product</label>
                <select class="form-control" id="f_product_id" onchange="reloadQcSpecList()">
                    <option value="0">All Products</option>
                    <?php foreach ($fg_products as $p) { ?>
                        <option value="<?php echo intval($p['product_id']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="col-lg-1 col-md-3 mb-2">
                <label>Material</label>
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
            <div class="col-lg-2 col-md-4 mb-2">
                <label>Search Spec / Construction</label>
                <input type="text" class="form-control" id="f_q" placeholder="Code, 7x7, 1x19, IS..." onkeyup="if(event.keyCode===13) reloadQcSpecList();">
            </div>
            <div class="col-lg-2 col-md-4 mb-2 d-flex" style="gap:6px;">
                <button type="button" class="qcl-btn primary" style="flex:1; justify-content:center;" onclick="reloadQcSpecList()">Filter</button>
                <button type="button" class="qcl-btn" onclick="resetQcSpecFilters()">Reset</button>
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

    function reloadQcSpecList() {
        $.post('<?php echo base_url() . "index.php/Qc/list_spec1"; ?>', {
            search1: 1,
            standard_type: $('#f_std_type').val(),
            customer_id: $('#f_customer_id').val(),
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
        $('#f_std_type').val('');
        $('#f_customer_id').val('0');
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
            $('#qcSpecModalTitle').html(d.spec_code + ' &bull; ' + (d.fg_product_name || d.product_name) + ' (' + (d.grade_name || '-') + ')');
            var h = '<div class="mb-3 d-flex flex-wrap" style="gap:8px;">' +
                '<span class="qcl-b int">INTERNAL + ' + custs.length + ' CUSTOMER STANDARD(S)</span>' +
                '<span class="qcl-b ' + (d.material_type === 'SS' ? 'ss' : 'gi') + '">' + d.material_type + ' &bull; Grade: ' + (d.grade_name || '-') + '</span>' +
                '<span class="qcl-b int">' + (d.construction || '-') + ' &bull; A = ' + parseFloat(d.metallic_area).toFixed(4) + ' mm&sup2;</span>' +
                '</div>';

            h += '<div class="table-responsive mb-3"><table class="qcl-tbl">' +
                '<thead><tr><th>Standard / Customer</th><th>Dia Range (mm)</th><th>Lay &amp; Dir</th><th class="text-right">UTS (MPa)</th><th class="text-right">BL (kN)</th><th class="text-right">BL (kgf)</th><th>Zinc / Ref</th></tr></thead><tbody>' +
                '<tr style="background:var(--erp-cyan-soft);">' +
                    '<td><strong style="color:var(--erp-cyan);">INTERNAL FACTORY</strong></td>' +
                    '<td>' + parseFloat(d.min_size).toFixed(3) + ' – ' + parseFloat(d.max_size).toFixed(3) + '</td>' +
                    '<td>' + parseFloat(d.lay_length_min).toFixed(1) + '–' + parseFloat(d.lay_length_max).toFixed(1) + ' (' + (d.lay_direction || 'RH') + ')</td>' +
                    '<td class="text-right"><strong>' + parseFloat(d.uts_min).toFixed(0) + (parseFloat(d.uts_max) > 0 ? '–' + parseFloat(d.uts_max).toFixed(0) : '+') + '</strong></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-accent-text);">' + parseFloat(d.bl_min_kn).toFixed(3) + '</strong></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-green);">' + parseFloat(d.bl_min_kgf).toFixed(1) + '</strong></td>' +
                    '<td style="font-size:11px;">' + (d.material_type === 'GI' ? 'Zn&ge;' + parseFloat(d.zinc_coating_min).toFixed(0) + ' ' : '') + (d.ref_standard || '') + '</td>' +
                '</tr>';

            for (var i = 0; i < custs.length; i++) {
                var c = custs[i];
                h += '<tr>' +
                    '<td><strong style="color:var(--erp-accent-text);">' + (c.customer_name || ('Cust #' + c.customer_id)) + '</strong>' + (c.remarks ? '<div style="font-size:10.5px; color:var(--erp-text-muted);">' + c.remarks + '</div>' : '') + '</td>' +
                    '<td>' + parseFloat(c.min_size).toFixed(3) + ' – ' + parseFloat(c.max_size).toFixed(3) + '</td>' +
                    '<td>' + parseFloat(c.lay_length_min).toFixed(1) + '–' + parseFloat(c.lay_length_max).toFixed(1) + ' (' + (c.lay_direction || 'RH') + ')</td>' +
                    '<td class="text-right"><strong>' + parseFloat(c.uts_min).toFixed(0) + (parseFloat(c.uts_max) > 0 ? '–' + parseFloat(c.uts_max).toFixed(0) : '+') + '</strong></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-accent-text);">' + parseFloat(c.bl_min_kn).toFixed(3) + '</strong></td>' +
                    '<td class="text-right"><strong style="color:var(--erp-green);">' + parseFloat(c.bl_min_kgf).toFixed(1) + '</strong></td>' +
                    '<td style="font-size:11px;">' + (d.material_type === 'GI' && parseFloat(c.zinc_coating_min) > 0 ? 'Zn&ge;' + parseFloat(c.zinc_coating_min).toFixed(0) + ' ' : '') + (c.ref_standard || '-') + '</td>' +
                '</tr>';
            }
            if (!custs.length) {
                h += '<tr><td colspan="7" class="text-center" style="color:var(--erp-text-muted); font-size:11.5px;">No customer overrides configured yet. Click <b>Edit / Manage Customers</b> below to add customers.</td></tr>';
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
