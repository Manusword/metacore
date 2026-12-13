<?php
$kpi_total = count($transports);
$kpi_active = 0;
$kpi_deactive = 0;
$kpi_vehicles = 0;
foreach ($transports as $tr) {
    if ($tr['status'] === 'Active') $kpi_active++; else $kpi_deactive++;
    $kpi_vehicles += count($tr['vehicles']);
}
?>

<style>
    .tr-wrap { color: var(--erp-text); }
    .tr-head {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
        gap: 12px; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .tr-title { margin: 0; font-size: 20px; font-weight: 700; color: var(--erp-text-strong); display: flex; align-items: center; gap: 10px; }
    .tr-pill {
        display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700;
        background: var(--erp-accent-soft); color: var(--erp-accent-text); border: 1px solid rgba(227,114,9,0.4);
    }
    .tr-sub { font-size: 12px; color: var(--erp-text-muted); margin-top: 2px; }
    .tr-kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(150px, 1fr)); gap: 12px; margin-bottom: 14px; }
    @media (max-width: 900px) { .tr-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .tr-kpi {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 12px 15px; box-shadow: var(--erp-shadow);
    }
    .tr-kpi-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); }
    .tr-kpi-val { font-size: 22px; font-weight: 800; color: var(--erp-text-strong); margin-top: 2px; }

    .tr-layout { display: grid; grid-template-columns: minmax(360px, 1.05fr) minmax(420px, 1.45fr); gap: 16px; align-items: start; }
    @media (max-width: 1150px) { .tr-layout { grid-template-columns: 1fr; } }

    .tr-card {
        background: var(--erp-surface); border: 1px solid var(--erp-border); border-radius: 10px;
        padding: 15px 17px; box-shadow: var(--erp-shadow);
    }
    .tr-sec-title {
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;
        font-size: 12.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;
        color: var(--erp-accent-text); padding-bottom: 8px; margin-bottom: 12px; border-bottom: 1px solid var(--erp-border);
    }
    .tr-lbl { display: block; font-size: 11px; font-weight: 600; color: var(--erp-text-label); margin-bottom: 4px; }
    .tr-lbl .req { color: var(--erp-red); }
    .tr-wrap .form-control {
        background-color: var(--erp-input-bg) !important; border: 1px solid var(--erp-border-strong) !important;
        color: var(--erp-text-strong) !important; border-radius: 6px !important; height: 34px; font-size: 12.5px;
    }
    .tr-wrap textarea.form-control { height: auto !important; }

    .tr-btn {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 6px;
        font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none !important;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong) !important;
    }
    .tr-btn:hover { background: var(--erp-row-hover); border-color: #e37209; }
    .tr-btn.primary { background: #e37209; border-color: #e37209; color: #ffffff !important; }
    .tr-btn.primary:hover { background: #cf6506; }

    .tr-veh-row {
        display: grid; grid-template-columns: 1.2fr 0.9fr 1.1fr 1fr 78px 32px; gap: 6px; align-items: end;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border); border-radius: 7px;
        padding: 8px 9px; margin-bottom: 7px;
    }
    @media (max-width: 720px) { .tr-veh-row { grid-template-columns: repeat(2, 1fr); } }
    .tr-flbl { display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: var(--erp-text-muted); margin-bottom: 2px; }
    .tr-rm-btn {
        width: 32px; height: 34px; border-radius: 6px; border: 1px solid rgba(239,68,68,0.45);
        background: var(--erp-red-soft); color: var(--erp-red); font-size: 16px; font-weight: 700; cursor: pointer;
    }

    .tr-tbl { width: 100%; border-collapse: collapse; font-size: 12px; }
    .tr-tbl thead th {
        background: var(--erp-table-head-bg); color: var(--erp-text-muted); font-size: 10.5px;
        text-transform: uppercase; padding: 8px 9px; border-bottom: 1px solid var(--erp-border); white-space: nowrap;
    }
    .tr-tbl tbody td { padding: 9px; border-bottom: 1px solid var(--erp-border-soft); vertical-align: top; color: var(--erp-text); }
    .tr-tbl tbody tr:hover { background: var(--erp-row-hover); }

    .tr-badge {
        display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700;
    }
    .tr-badge.active { background: var(--erp-green-soft); color: var(--erp-green); }
    .tr-badge.deactive { background: var(--erp-red-soft); color: var(--erp-red); }
    .tr-vchip {
        display: inline-flex; flex-wrap: wrap; align-items: center; gap: 5px;
        padding: 3px 8px; margin: 2px 4px 2px 0; border-radius: 6px; font-size: 11px;
        background: var(--erp-surface-2); border: 1px solid var(--erp-border);
    }
    .tr-vchip.inactive { opacity: 0.55; text-decoration: line-through; }
    .tr-act-btn {
        padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 700; cursor: pointer;
        border: 1px solid var(--erp-border-strong); background: var(--erp-surface-raised); color: var(--erp-text-strong);
    }
    .tr-act-btn:hover { border-color: #e37209; }
    .tr-act-btn.deact { color: var(--erp-red); border-color: rgba(239,68,68,0.4); }
    .tr-act-btn.actv { color: var(--erp-green); border-color: rgba(16,185,129,0.4); }
</style>

<div class="tr-wrap">
    <div class="tr-head">
        <div>
            <h4 class="tr-title">
                Transport Master
                <span class="tr-pill">Vehicles &amp; Drivers Registry</span>
            </h4>
            <div class="tr-sub">Add, update, activate/deactivate transporters along with their registered Vehicle No. &amp; Driver details — synced live with Dispatch Entry.</div>
        </div>
        <div class="d-flex flex-wrap" style="gap:8px;">
            <a class="tr-btn primary" href="<?php echo base_url() . 'index.php/Welcome/home?Dispatch/add_dispatch'; ?>">&larr; Back to Add Dispatch</a>
            <button type="button" class="tr-btn" onclick="resetTrForm();">+ New Transporter</button>
        </div>
    </div>

    <!-- KPI Strip -->
    <div class="tr-kpi-grid">
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">Total Transporters</div>
            <div class="tr-kpi-val" id="tr_kpi_total"><?php echo $kpi_total; ?></div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">Active</div>
            <div class="tr-kpi-val" style="color:var(--erp-green);" id="tr_kpi_active"><?php echo $kpi_active; ?></div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">Deactive</div>
            <div class="tr-kpi-val" style="color:var(--erp-red);" id="tr_kpi_deactive"><?php echo $kpi_deactive; ?></div>
        </div>
        <div class="tr-kpi">
            <div class="tr-kpi-lbl">Registered Vehicles</div>
            <div class="tr-kpi-val" style="color:var(--erp-cyan);" id="tr_kpi_vehicles"><?php echo $kpi_vehicles; ?></div>
        </div>
    </div>

    <div class="tr-layout">
        <!-- LEFT: Add / Edit Transporter Form -->
        <div class="tr-card">
            <div class="tr-sec-title">
                <span id="tr_form_heading">Add New Transporter</span>
                <button type="button" class="tr-btn" style="padding:3px 9px; font-size:11px;" onclick="resetTrForm();">Reset Form</button>
            </div>

            <input type="hidden" id="tr_id" value="0">

            <div class="row">
                <div class="col-md-8 mb-2">
                    <label class="tr-lbl">Transporter / Logistics Name <span class="req">*</span></label>
                    <input type="text" id="tr_name" class="form-control" placeholder="e.g. VRL Logistics / Shree Shyam Transport">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="tr-lbl">Status</label>
                    <select id="tr_status" class="form-control">
                        <option value="Active">Active</option>
                        <option value="Deactive">Deactive</option>
                    </select>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">Contact Person</label>
                    <input type="text" id="tr_contact" class="form-control" placeholder="Manager / Booking Agent">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">Office / Booking Phone</label>
                    <input type="text" id="tr_phone" class="form-control" placeholder="10-digit mobile / office no.">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">GSTIN / Transporter ID</label>
                    <input type="text" id="tr_gst" class="form-control" style="text-transform:uppercase;" placeholder="e.g. 08AAACP1234A1Z5">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">Default Freight Terms</label>
                    <select id="tr_freight" class="form-control">
                        <option value="To Pay">To Pay (Buyer Pays)</option>
                        <option value="Paid">Paid (Factory Pays)</option>
                        <option value="Included">Included in Rate</option>
                    </select>
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">City</label>
                    <input type="text" id="tr_city" class="form-control" placeholder="e.g. Jaipur">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="tr-lbl">State</label>
                    <input type="text" id="tr_state" class="form-control" placeholder="e.g. Rajasthan">
                </div>
                <div class="col-md-12 mb-2">
                    <label class="tr-lbl">Address / Remarks</label>
                    <input type="text" id="tr_address" class="form-control" placeholder="Transport Nagar / Hub Address">
                </div>
            </div>

            <!-- Registered Vehicles & Drivers -->
            <div class="tr-sec-title mt-3" style="margin-bottom:8px;">
                <span>Registered Vehicles &amp; Drivers</span>
                <button type="button" class="tr-btn primary" style="padding:3px 10px; font-size:11px;" onclick="addTrVehicleRow();">+ Add Vehicle</button>
            </div>
            <div id="tr_veh_wrap"></div>

            <div class="d-flex justify-content-end align-items-center mt-3" style="gap:8px;">
                <span id="tr_saving" style="display:none; font-size:12px; font-weight:700; color:var(--erp-accent-text);">Saving...</span>
                <button type="button" class="tr-btn primary" id="tr_save_btn" onclick="saveTrMaster();">Save Transporter</button>
            </div>
        </div>

        <!-- RIGHT: Transporters Directory -->
        <div class="tr-card">
            <div class="tr-sec-title">
                <span>Transporters Directory</span>
                <div class="d-flex align-items-center" style="gap:6px;">
                    <select id="tr_filter_status" class="form-control" style="width:115px; height:30px; font-size:11.5px;" onchange="filterTrTable();">
                        <option value="ALL">All Status</option>
                        <option value="Active">Active Only</option>
                        <option value="Deactive">Deactive Only</option>
                    </select>
                    <input type="text" id="tr_search" class="form-control" style="width:190px; height:30px; font-size:11.5px;" placeholder="Search name, vehicle, driver..." oninput="filterTrTable();">
                </div>
            </div>

            <div class="table-responsive" style="max-height:560px; overflow-y:auto;">
                <table class="tr-tbl">
                    <thead>
                        <tr>
                            <th>Transporter Details</th>
                            <th>Registered Vehicles &amp; Drivers</th>
                            <th>Status</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody id="tr_list_tbody">
                        <?php if (empty($transports)) { ?>
                            <tr><td colspan="4" class="text-center" style="padding:24px; color:var(--erp-text-muted);">No transporters added yet. Use the form on the left to add your first transporter &amp; vehicles.</td></tr>
                        <?php } else { foreach ($transports as $t) { ?>
                            <tr data-status="<?php echo htmlspecialchars($t['status']); ?>">
                                <td>
                                    <strong style="color:var(--erp-text-strong);"><?php echo htmlspecialchars($t['transporter_name']); ?></strong>
                                    <?php if (!empty($t['gst_no'])) { ?><div style="font-size:10.5px; color:var(--erp-cyan);">GST: <?php echo htmlspecialchars($t['gst_no']); ?></div><?php } ?>
                                    <div style="font-size:11px; color:var(--erp-text-muted);">
                                        <?php echo htmlspecialchars(trim($t['contact_person'] . ($t['phone'] ? ' • ' . $t['phone'] : ''))); ?>
                                    </div>
                                    <?php if (!empty($t['city']) || !empty($t['state'])) { ?>
                                        <div style="font-size:10.5px; color:var(--erp-text-muted);"><?php echo htmlspecialchars(trim($t['city'] . ($t['state'] ? ', ' . $t['state'] : ''), ', ')); ?> &bull; <?php echo htmlspecialchars($t['default_freight_type']); ?></div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (empty($t['vehicles'])) { ?>
                                        <span style="font-size:11px; color:var(--erp-text-muted);">No vehicles registered</span>
                                    <?php } else { foreach ($t['vehicles'] as $v) { ?>
                                        <div class="tr-vchip <?php echo ($v['status'] !== 'Active') ? 'inactive' : ''; ?>">
                                            <strong style="color:var(--erp-accent-text);"><?php echo htmlspecialchars($v['vehicle_no']); ?></strong>
                                            <?php if (!empty($v['vehicle_type'])) { ?><span style="color:var(--erp-text-muted);">(<?php echo htmlspecialchars($v['vehicle_type']); ?>)</span><?php } ?>
                                            <?php if (!empty($v['driver_name']) || !empty($v['driver_phone'])) { ?>
                                                <span>&bull; <?php echo htmlspecialchars($v['driver_name']); ?><?php echo !empty($v['driver_phone']) ? ' [' . htmlspecialchars($v['driver_phone']) . ']' : ''; ?></span>
                                            <?php } ?>
                                        </div>
                                    <?php } } ?>
                                </td>
                                <td>
                                    <span class="tr-badge <?php echo ($t['status'] === 'Active') ? 'active' : 'deactive'; ?>"><?php echo htmlspecialchars($t['status']); ?></span>
                                </td>
                                <td class="text-right" style="white-space:nowrap;">
                                    <button type="button" class="tr-act-btn" onclick="editTrMaster(<?php echo intval($t['id']); ?>);">Edit</button>
                                    <button type="button" class="tr-act-btn <?php echo ($t['status'] === 'Active') ? 'deact' : 'actv'; ?>" onclick="toggleTrStatus(<?php echo intval($t['id']); ?>);">
                                        <?php echo ($t['status'] === 'Active') ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </td>
                            </tr>
                        <?php } } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    function escHtml(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function addTrVehicleRow(v) {
        v = v || {};
        var html = '<div class="tr-veh-row">'
            + '<input type="hidden" class="tv-id" value="' + (v.id ? parseInt(v.id, 10) : 0) + '">'
            + '<div><label class="tr-flbl">Vehicle No. *</label><input type="text" class="form-control tv-no" style="text-transform:uppercase;" placeholder="RJ14GA1234" value="' + escHtml(v.vehicle_no) + '"></div>'
            + '<div><label class="tr-flbl">Type</label><input type="text" class="form-control tv-type" placeholder="Truck / Pickup" value="' + escHtml(v.vehicle_type) + '"></div>'
            + '<div><label class="tr-flbl">Driver Name</label><input type="text" class="form-control tv-dname" placeholder="Driver name" value="' + escHtml(v.driver_name) + '"></div>'
            + '<div><label class="tr-flbl">Driver Phone</label><input type="text" class="form-control tv-dphone" placeholder="Mobile no." value="' + escHtml(v.driver_phone) + '"></div>'
            + '<div><label class="tr-flbl">Status</label><select class="form-control tv-status">'
                + '<option value="Active"' + ((v.status || 'Active') === 'Active' ? ' selected' : '') + '>Active</option>'
                + '<option value="Deactive"' + (v.status === 'Deactive' ? ' selected' : '') + '>Off</option>'
            + '</select></div>'
            + '<div><button type="button" class="tr-rm-btn" onclick="$(this).closest(\'.tr-veh-row\').remove();" title="Remove">&times;</button></div>'
            + '</div>';
        $('#tr_veh_wrap').append(html);
    }

    function resetTrForm() {
        $('#tr_id').val(0);
        $('#tr_form_heading').text('Add New Transporter');
        $('#tr_save_btn').text('Save Transporter');
        $('#tr_name, #tr_contact, #tr_phone, #tr_gst, #tr_city, #tr_state, #tr_address').val('');
        $('#tr_status').val('Active');
        $('#tr_freight').val('To Pay');
        $('#tr_veh_wrap').empty();
        addTrVehicleRow();
    }

    function editTrMaster(id) {
        jQuery.post("<?php echo base_url() . 'index.php/Transport/get_transport'; ?>", { id: id }, function(res) {
            if (!res || res.status !== 'success') {
                alert((res && res.message) ? res.message : 'Unable to load transporter');
                return;
            }
            var t = res.transport;
            $('#tr_id').val(t.id);
            $('#tr_form_heading').text('Edit Transporter: ' + t.transporter_name);
            $('#tr_save_btn').text('Update Transporter');
            $('#tr_name').val(t.transporter_name || '');
            $('#tr_status').val(t.status || 'Active');
            $('#tr_contact').val(t.contact_person || '');
            $('#tr_phone').val(t.phone || '');
            $('#tr_gst').val(t.gst_no || '');
            $('#tr_freight').val(t.default_freight_type || 'To Pay');
            $('#tr_city').val(t.city || '');
            $('#tr_state').val(t.state || '');
            $('#tr_address').val(t.address || '');

            $('#tr_veh_wrap').empty();
            if (res.vehicles && res.vehicles.length > 0) {
                for (var i = 0; i < res.vehicles.length; i++) {
                    addTrVehicleRow(res.vehicles[i]);
                }
            } else {
                addTrVehicleRow();
            }
            $('#tr_name').focus();
        }, 'json');
    }

    function saveTrMaster() {
        var name = $.trim($('#tr_name').val() || '');
        if (!name) { alert('Enter Transporter Name'); $('#tr_name').focus(); return; }

        var vehs = [];
        $('#tr_veh_wrap .tr-veh-row').each(function() {
            var vno = $.trim($(this).find('.tv-no').val() || '');
            if (vno !== '') {
                vehs.push({
                    id: parseInt($(this).find('.tv-id').val(), 10) || 0,
                    vehicle_no: vno.toUpperCase(),
                    vehicle_type: $.trim($(this).find('.tv-type').val() || ''),
                    driver_name: $.trim($(this).find('.tv-dname').val() || ''),
                    driver_phone: $.trim($(this).find('.tv-dphone').val() || ''),
                    status: $(this).find('.tv-status').val() || 'Active'
                });
            }
        });

        $('#tr_saving').show();
        $('#tr_save_btn').prop('disabled', true);

        jQuery.post("<?php echo base_url() . 'index.php/Transport/save'; ?>", {
            id: $('#tr_id').val(),
            transporter_name: name,
            status: $('#tr_status').val(),
            contact_person: $('#tr_contact').val(),
            phone: $('#tr_phone').val(),
            gst_no: $('#tr_gst').val(),
            default_freight_type: $('#tr_freight').val(),
            city: $('#tr_city').val(),
            state: $('#tr_state').val(),
            address: $('#tr_address').val(),
            vehicles_json: JSON.stringify(vehs)
        }, function(res) {
            $('#tr_saving').hide();
            $('#tr_save_btn').prop('disabled', false);
            if (res && res.status === 'success') {
                if (typeof fun_message === 'function') {
                    fun_message('success', res.action, 'Transporter ' + res.action + ' Successfully', 'toast-bottom-right');
                }
                resetTrForm();
                reloadTrList();
            } else {
                alert((res && res.message) ? res.message : 'Save failed');
            }
        }, 'json');
    }

    function toggleTrStatus(id) {
        jQuery.post("<?php echo base_url() . 'index.php/Transport/toggle_status'; ?>", { id: id }, function(res) {
            if (res && res.status === 'success') {
                if (typeof fun_message === 'function') {
                    fun_message('info', 'Status Changed', 'Transporter is now ' + res.new_status, 'toast-bottom-right');
                }
                reloadTrList();
            } else {
                alert('Failed to update status');
            }
        }, 'json');
    }

    function reloadTrList() {
        jQuery.getJSON("<?php echo base_url() . 'index.php/Transport/list_json'; ?>", function(res) {
            if (!res || res.status !== 'success') return;
            $('#tr_kpi_total').text(res.kpi.total);
            $('#tr_kpi_active').text(res.kpi.active);
            $('#tr_kpi_deactive').text(res.kpi.deactive);
            $('#tr_kpi_vehicles').text(res.kpi.vehicles);

            var rows = res.transports || [];
            if (rows.length === 0) {
                $('#tr_list_tbody').html('<tr><td colspan="4" class="text-center" style="padding:24px; color:var(--erp-text-muted);">No transporters added yet.</td></tr>');
                return;
            }
            var html = '';
            for (var i = 0; i < rows.length; i++) {
                var t = rows[i];
                var isAct = (t.status === 'Active');
                var vhtml = '';
                if (!t.vehicles || t.vehicles.length === 0) {
                    vhtml = '<span style="font-size:11px; color:var(--erp-text-muted);">No vehicles registered</span>';
                } else {
                    for (var j = 0; j < t.vehicles.length; j++) {
                        var v = t.vehicles[j];
                        vhtml += '<div class="tr-vchip' + (v.status !== 'Active' ? ' inactive' : '') + '">'
                            + '<strong style="color:var(--erp-accent-text);">' + escHtml(v.vehicle_no) + '</strong>'
                            + (v.vehicle_type ? ' <span style="color:var(--erp-text-muted);">(' + escHtml(v.vehicle_type) + ')</span>' : '')
                            + ((v.driver_name || v.driver_phone) ? ' <span>&bull; ' + escHtml(v.driver_name) + (v.driver_phone ? ' [' + escHtml(v.driver_phone) + ']' : '') + '</span>' : '')
                            + '</div>';
                    }
                }
                var subLine = (t.contact_person || '') + (t.phone ? ((t.contact_person ? ' • ' : '') + t.phone) : '');
                var locLine = (t.city || '') + (t.state ? ((t.city ? ', ' : '') + t.state) : '');

                html += '<tr data-status="' + escHtml(t.status) + '">'
                    + '<td>'
                        + '<strong style="color:var(--erp-text-strong);">' + escHtml(t.transporter_name) + '</strong>'
                        + (t.gst_no ? '<div style="font-size:10.5px; color:var(--erp-cyan);">GST: ' + escHtml(t.gst_no) + '</div>' : '')
                        + (subLine ? '<div style="font-size:11px; color:var(--erp-text-muted);">' + escHtml(subLine) + '</div>' : '')
                        + (locLine ? '<div style="font-size:10.5px; color:var(--erp-text-muted);">' + escHtml(locLine) + ' &bull; ' + escHtml(t.default_freight_type) + '</div>' : '')
                    + '</td>'
                    + '<td>' + vhtml + '</td>'
                    + '<td><span class="tr-badge ' + (isAct ? 'active' : 'deactive') + '">' + escHtml(t.status) + '</span></td>'
                    + '<td class="text-right" style="white-space:nowrap;">'
                        + '<button type="button" class="tr-act-btn" onclick="editTrMaster(' + t.id + ');">Edit</button> '
                        + '<button type="button" class="tr-act-btn ' + (isAct ? 'deact' : 'actv') + '" onclick="toggleTrStatus(' + t.id + ');">' + (isAct ? 'Deactivate' : 'Activate') + '</button>'
                    + '</td>'
                    + '</tr>';
            }
            $('#tr_list_tbody').html(html);
            filterTrTable();
        });
    }

    function filterTrTable() {
        var st = $('#tr_filter_status').val();
        var q = $.trim($('#tr_search').val() || '').toLowerCase();
        $('#tr_list_tbody tr').each(function() {
            var rSt = $(this).attr('data-status');
            if (!rSt) return;
            var txt = $(this).text().toLowerCase();
            var matchSt = (st === 'ALL' || rSt === st);
            var matchQ = (!q || txt.indexOf(q) !== -1);
            $(this).toggle(matchSt && matchQ);
        });
    }

    $(document).ready(function() {
        addTrVehicleRow();
    });
</script>
